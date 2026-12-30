<x-guest-layout>
    <div class="mb-6">
        <p class="text-sm font-semibold uppercase tracking-[0.16em] text-[#b66b1e]">{{ __('One more step') }}</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-[#123f42]">{{ __('Verify your email') }}</h1>
        <p class="mt-3 text-sm leading-6 text-[#52676a] break-words">{{ __('We sent a link to :email. Open it to use your account. The link works for :minutes minutes; check your spam folder if you can’t find it.', ['email' => auth()->user()->email, 'minutes' => config('auth.verification.expire', 60)]) }}</p>
    </div>

    @if (session('status') === 'verification-link-sent')
        <div role="status" class="mb-6 rounded-2xl border border-[#bfd8cc] bg-[#edf7f0] px-4 py-3 text-sm text-[#24543e]">{{ __('A new verification link is on its way.') }}</div>
    @endif

    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <x-primary-button class="w-full">{{ __('Resend verification email') }}</x-primary-button>
    </form>

    <div class="mt-6 flex items-center justify-between gap-4 text-sm">
        <a href="{{ route('profile.edit') }}" class="font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-2">{{ __('Change email address') }}</a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-2">{{ __('Log out') }}</button>
        </form>
    </div>
</x-guest-layout>
