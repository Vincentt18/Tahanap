<x-guest-layout>
    <x-slot name="title">{{ __('Contact us') }}</x-slot>
    <div class="mb-7">
        <p class="text-sm font-semibold uppercase tracking-[0.16em] text-[#b66b1e]">{{ __('Help') }}</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-[#123f42]">{{ __('Contact us') }}</h1>
        <p class="mt-2 text-sm leading-6 text-[#52676a]">{{ __('Ask us about your account, your personal information, or a problem with the site.') }}</p>
    </div>

    @if (filled(config('contact.email')) || filled(config('contact.phone')))
        <dl class="space-y-4 rounded-2xl bg-[#f7f5ef] p-5 text-sm text-[#40575a]">
            @if (filled(config('contact.email')))
                <div>
                    <dt class="font-semibold text-[#123f42]">{{ __('Email address') }}</dt>
                    <dd class="mt-1 break-words"><a href="mailto:{{ config('contact.email') }}" class="underline decoration-[#c57d2a] underline-offset-2">{{ config('contact.email') }}</a></dd>
                </div>
            @endif
            @if (filled(config('contact.phone')))
                <div>
                    <dt class="font-semibold text-[#123f42]">{{ __('Phone number') }}</dt>
                    <dd class="mt-1"><a href="tel:{{ preg_replace('/[^0-9+]/', '', config('contact.phone')) }}" class="underline decoration-[#c57d2a] underline-offset-2">{{ config('contact.phone') }}</a></dd>
                </div>
            @endif
            @if (filled(config('contact.hours')))
                <div>
                    <dt class="font-semibold text-[#123f42]">{{ __('When we answer') }}</dt>
                    <dd class="mt-1">{{ config('contact.hours') }}</dd>
                </div>
            @endif
        </dl>
    @else
        <p class="rounded-2xl bg-[#fbf4e8] p-5 text-sm leading-6 text-[#5b482e]">{{ __('Our contact details are not available yet. Please check this page again soon.') }}</p>
    @endif

    <div class="mt-6 space-y-5 text-sm leading-6 text-[#40575a]">
        <section>
            <h2 class="font-semibold text-[#123f42]">{{ __('Question about a room?') }}</h2>
            <p class="mt-1">{{ __('Open the listing and choose “Ask the landlord”. Landlords answer questions about rent, rules, and visits.') }}</p>
        </section>
        <section>
            <h2 class="font-semibold text-[#123f42]">{{ __('Something wrong with a listing?') }}</h2>
            <p class="mt-1">{{ __('Sign in, open the listing, and choose “Report this listing”. An admin will check it.') }}</p>
        </section>
        <section>
            <h2 class="font-semibold text-[#123f42]">{{ __('Writing about your account?') }}</h2>
            <p class="mt-1">{{ __('Use the email address of your account so we can find it. Never send us your password.') }}</p>
        </section>
    </div>

    @include('layouts.information-links')
</x-guest-layout>
