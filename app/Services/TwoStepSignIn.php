<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Six-digit codes from an authenticator app (RFC 6238), with one-time recovery codes.
 */
class TwoStepSignIn
{
    public const int RECOVERY_CODE_COUNT = 8;

    private const string SESSION_KEY = 'two_step_passed';

    private const string BASE32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    private const int SECONDS_PER_CODE = 30;

    public function generateSecret(): string
    {
        $bits = '';
        foreach (str_split(random_bytes(20)) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }

        return implode('', array_map(fn (string $chunk): string => self::BASE32[bindec($chunk)], str_split($bits, 5)));
    }

    public function setupUrl(User $user, string $secret): string
    {
        return 'otpauth://totp/'.rawurlencode('Tahanap:'.$user->email).'?'.http_build_query(['secret' => $secret, 'issuer' => 'Tahanap']);
    }

    /**
     * Turn on two-step sign-in, or move it to a new phone, when the code matches.
     *
     * @return list<string>|null New recovery codes, or null when the code is wrong.
     */
    public function enable(User $user, string $secret, string $code): ?array
    {
        $step = $this->matchingStep($secret, $code);
        if ($step === null) {
            return null;
        }

        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
            'two_factor_last_step' => $step,
            'two_factor_turned_off_at' => null,
        ]);

        return $this->replaceRecoveryCodes($user);
    }

    /**
     * @return list<string>
     */
    public function replaceRecoveryCodes(User $user): array
    {
        $codes = array_map(
            fn (): string => Str::lower(Str::random(5).'-'.Str::random(5)),
            range(1, self::RECOVERY_CODE_COUNT),
        );
        $user->forceFill(['two_factor_recovery_codes' => array_map($this->hash(...), $codes)])->save();

        return $codes;
    }

    /**
     * Accept a code from the app or a recovery code. Each one works only once.
     */
    public function accepts(User $user, string $code): bool
    {
        return DB::transaction(function () use ($user, $code): bool {
            $account = User::query()->lockForUpdate()->findOrFail($user->getKey());
            $step = $this->matchingStep((string) $account->two_factor_secret, $code);

            if ($step !== null && $step > $account->two_factor_last_step) {
                $account->forceFill(['two_factor_last_step' => $step])->save();

                return true;
            }

            $recoveryCodes = $account->two_factor_recovery_codes ?? [];
            $usedCode = $this->hash($code);
            if (! in_array($usedCode, $recoveryCodes, true)) {
                return false;
            }

            $account->forceFill(['two_factor_recovery_codes' => array_values(array_diff($recoveryCodes, [$usedCode]))])->save();

            return true;
        });
    }

    /**
     * Let an admin sign in with only a password until they turn two-step sign-in on again.
     */
    public function turnOff(User $user): void
    {
        $this->clear($user, now());
    }

    /**
     * The admin is asked to set up two-step sign-in again at the next sign-in.
     */
    public function reset(User $user): void
    {
        $this->clear($user, null);
    }

    /**
     * Written without the model, so it also works when the saved secret can no longer be decrypted.
     */
    private function clear(User $user, ?CarbonInterface $turnedOffAt): void
    {
        User::query()->whereKey($user->getKey())->toBase()->update([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_step' => 0,
            'two_factor_turned_off_at' => $turnedOffAt,
        ]);
    }

    public function markPassed(Session $session, User $user): void
    {
        $session->put(self::SESSION_KEY, $this->sessionMark($user));
    }

    public function hasPassed(Session $session, User $user): bool
    {
        return $user->hasTwoStepSignIn() && $session->get(self::SESSION_KEY) === $this->sessionMark($user);
    }

    public function codeAt(string $secret, int $step): string
    {
        $bits = implode('', array_map(
            fn (string $letter): string => str_pad(decbin((int) strpos(self::BASE32, $letter)), 5, '0', STR_PAD_LEFT),
            str_split($secret),
        ));
        $key = implode('', array_map(
            fn (string $byte): string => chr((int) bindec($byte)),
            array_filter(str_split($bits, 8), fn (string $byte): bool => strlen($byte) === 8),
        ));
        $hash = hash_hmac('sha1', pack('J', $step), $key, true);
        $offset = ord($hash[19]) & 0x0F;
        $number = unpack('N', substr($hash, $offset, 4))[1] & 0x7FFFFFFF;

        return str_pad((string) ($number % 1_000_000), 6, '0', STR_PAD_LEFT);
    }

    public function currentStep(): int
    {
        return intdiv(now()->getTimestamp(), self::SECONDS_PER_CODE);
    }

    /**
     * Allow one code before and after the current one, in case the phone's clock is slightly off.
     */
    private function matchingStep(string $secret, string $code): ?int
    {
        $code = preg_replace('/\s+/', '', $code);
        if ($secret === '' || preg_match('/^\d{6}$/', (string) $code) !== 1) {
            return null;
        }

        foreach ([0, -1, 1] as $offset) {
            $step = $this->currentStep() + $offset;
            if (hash_equals($this->codeAt($secret, $step), $code)) {
                return $step;
            }
        }

        return null;
    }

    private function hash(string $recoveryCode): string
    {
        return hash('sha256', Str::lower(trim($recoveryCode)));
    }

    /**
     * Setting up a new phone changes this, so other open sessions must enter a code again.
     */
    private function sessionMark(User $user): string
    {
        return $user->getKey().'|'.$user->two_factor_confirmed_at?->getTimestamp();
    }
}
