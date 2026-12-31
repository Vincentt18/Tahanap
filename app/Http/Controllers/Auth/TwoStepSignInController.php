<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Models\User;
use App\Services\TwoStepSignIn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TwoStepSignInController extends Controller
{
    private const string PENDING_SECRET = 'two_step_pending_secret';

    private const int MAX_ATTEMPTS = 5;

    private const int WAIT_SECONDS = 300;

    public function __construct(private TwoStepSignIn $twoStepSignIn) {}

    public function challenge(Request $request): View|RedirectResponse
    {
        $user = $this->admin($request);

        if (! $user->hasTwoStepSignIn()) {
            return redirect()->route('two-step.setup');
        }

        return $this->twoStepSignIn->hasPassed($request->session(), $user)
            ? redirect()->route('dashboard')
            : view('auth.two-step-challenge');
    }

    public function verify(Request $request): RedirectResponse
    {
        $user = $this->admin($request);
        $code = $request->validate(['code' => ['required', 'string', 'max:20']])['code'];

        if (! $user->hasTwoStepSignIn()) {
            return redirect()->route('two-step.setup');
        }

        $this->limitAttempts($user, fn (): bool => $this->twoStepSignIn->accepts($user, $code));
        $this->twoStepSignIn->markPassed($request->session(), $user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    public function setup(Request $request): View|RedirectResponse
    {
        $user = $this->admin($request);

        if ($this->mustEnterCodeFirst($request, $user)) {
            return redirect()->route('two-step.challenge');
        }

        if (! $request->session()->has(self::PENDING_SECRET)) {
            $request->session()->put(self::PENDING_SECRET, Crypt::encryptString($this->twoStepSignIn->generateSecret()));
        }
        $secret = Crypt::decryptString($request->session()->get(self::PENDING_SECRET));

        return view('auth.two-step-setup', [
            'secret' => $secret,
            'setupUrl' => $this->twoStepSignIn->setupUrl($user, $secret),
            'isReplacing' => $user->hasTwoStepSignIn(),
        ]);
    }

    public function enable(Request $request): RedirectResponse
    {
        $user = $this->admin($request);

        if ($this->mustEnterCodeFirst($request, $user)) {
            return redirect()->route('two-step.challenge');
        }

        if (! $request->session()->has(self::PENDING_SECRET)) {
            return redirect()->route('two-step.setup');
        }

        $code = $request->validate([
            'code' => ['required', 'string', 'max:20'],
            'current_password' => [Rule::requiredIf($user->hasTwoStepSignIn()), Rule::when($user->hasTwoStepSignIn(), ['current_password'])],
        ])['code'];
        $secret = Crypt::decryptString($request->session()->get(self::PENDING_SECRET));
        $wasOn = $user->hasTwoStepSignIn();
        $recoveryCodes = $this->limitAttempts($user, fn (): ?array => $this->twoStepSignIn->enable($user, $secret, $code));

        if (! $wasOn) {
            AdminAction::record($user, 'two_step_turned_on', $user->historyName());
        }

        $request->session()->forget(self::PENDING_SECRET);
        $this->twoStepSignIn->markPassed($request->session(), $user);
        $request->session()->regenerate();

        return redirect()->route('two-step.recovery-codes')->with('recovery_codes', $recoveryCodes);
    }

    /**
     * Also used on the first visit by an admin who does not want to set it up.
     */
    public function turnOff(Request $request): RedirectResponse
    {
        $user = $this->admin($request);

        if ($this->mustEnterCodeFirst($request, $user)) {
            return redirect()->route('two-step.challenge');
        }

        $wasOn = $user->hasTwoStepSignIn();
        if ($wasOn) {
            $request->validateWithBag('twoStepOff', ['current_password' => ['required', 'current_password']]);
        }

        if (! $user->hasTurnedOffTwoStepSignIn()) {
            DB::transaction(function () use ($user): void {
                $this->twoStepSignIn->turnOff($user);
                AdminAction::record($user, 'two_step_turned_off', $user->historyName());
            });
        }
        $request->session()->forget(self::PENDING_SECRET);

        return $wasOn
            ? redirect()->route('profile.edit')->with('status', 'two-step-turned-off')
            : redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * The codes are shown once, right after they are made.
     */
    public function recoveryCodes(Request $request): View|RedirectResponse
    {
        $this->admin($request);

        return $request->session()->has('recovery_codes')
            ? view('auth.two-step-recovery-codes', ['recoveryCodes' => $request->session()->get('recovery_codes')])
            : redirect()->route('dashboard');
    }

    public function replaceRecoveryCodes(Request $request): RedirectResponse
    {
        $user = $this->admin($request);

        if (! $this->twoStepSignIn->hasPassed($request->session(), $user)) {
            return redirect()->route('two-step.challenge');
        }

        $request->validateWithBag('twoStep', ['current_password' => ['required', 'current_password']]);

        return redirect()->route('two-step.recovery-codes')->with('recovery_codes', $this->twoStepSignIn->replaceRecoveryCodes($user));
    }

    private function admin(Request $request): User
    {
        $user = $request->user();
        abort_unless($user->role === 'admin', 404);

        return $user;
    }

    private function mustEnterCodeFirst(Request $request, User $user): bool
    {
        return $user->hasTwoStepSignIn() && ! $this->twoStepSignIn->hasPassed($request->session(), $user);
    }

    /**
     * Stop code guessing: a few wrong codes block the account's code form for some minutes.
     *
     * @template TResult
     *
     * @param  callable(): TResult  $check
     * @return TResult
     *
     * @throws ValidationException
     */
    private function limitAttempts(User $user, callable $check): mixed
    {
        $key = 'two-step:'.$user->getKey();

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'code' => __('Too many wrong codes. Try again in :count minutes.', ['count' => (int) ceil(RateLimiter::availableIn($key) / 60)]),
            ]);
        }

        RateLimiter::hit($key, self::WAIT_SECONDS);
        $result = $check();

        if (! $result) {
            throw ValidationException::withMessages(['code' => __('That code is not correct. Wait for a new code in your app and try again.')]);
        }

        RateLimiter::clear($key);

        return $result;
    }
}
