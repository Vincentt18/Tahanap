<x-guest-layout>
    <div class="mb-6">
        <p class="text-sm font-semibold uppercase tracking-[0.16em] text-[#b66b1e]">One more step</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-[#123f42]">Verify your email</h1>
        <p class="mt-3 text-sm leading-6 text-[#52676a]">We sent a link to <span class="break-all font-semibold text-[#123f42]">{{ auth()->user()->email }}</span>. Open it to use your account. The link works for {{ config('auth.verification.expire', 60) }} minutes; check your spam folder if you can’t find it.</p>
    </div>

    @if (session('status') === 'verification-link-sent')
        <div role="status" class="mb-6 rounded-2xl border border-[#bfd8cc] bg-[#edf7f0] px-4 py-3 text-sm text-[#24543e]">A new verification link is on its way.</div>
    @endif

    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <x-primary-button class="w-full">Resend verification email</x-primary-button>
    </form>

    <div class="mt-6 flex items-center justify-between gap-4 text-sm">
        <a href="{{ route('profile.edit') }}" class="font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-2">Change email address</a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-2">Log out</button>
        </form>
    </div>
</x-guest-layout>
