<x-guest-layout>
    <x-slot name="title">{{ __('Terms of Use') }}</x-slot>
    <div class="mb-7">
        <p class="text-sm font-semibold uppercase tracking-[0.16em] text-[#b66b1e]">{{ __('Using Tahanap') }}</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-[#123f42]">{{ __('Terms of Use') }}</h1>
        <p class="mt-2 text-sm leading-6 text-[#52676a]">{{ __('By creating an account or using Tahanap, you agree to these terms.') }}</p>
        <p class="mt-1 text-xs text-[#52676a]">{{ __('Last updated: :date', ['date' => 'Dec 30, 2026']) }}</p>
    </div>

    <div class="space-y-5 text-sm leading-6 text-[#40575a]">
        <section>
            <h2 class="font-semibold text-[#123f42]">{{ __('What Tahanap does') }}</h2>
            <p class="mt-1">{{ __('Tahanap helps people find rooms and contact landlords. We are not the landlord, a broker, or a party to any rental agreement, and we do not collect rent or deposits.') }}</p>
        </section>
        <section>
            <h2 class="font-semibold text-[#123f42]">{{ __('Your account') }}</h2>
            <p class="mt-1">{{ __('Give true information, keep your password private, and use one account for yourself. You are responsible for what is done with your account. If you are under 18, ask a parent or guardian before you visit or rent a room.') }}</p>
        </section>
        <section>
            <h2 class="font-semibold text-[#123f42]">{{ __('For tenants') }}</h2>
            <p class="mt-1">{{ __('Send inquiries and visit requests only when you are really interested, and cancel visits you cannot attend. Visit the place and check the landlord before you pay anything. Write reviews that are honest and based on your own visit.') }}</p>
        </section>
        <section>
            <h2 class="font-semibold text-[#123f42]">{{ __('For landlords') }}</h2>
            <p class="mt-1">{{ __('List only places you own or may rent out. Keep the rent, photos, house rules, and availability correct. Use the contact details of tenants only to answer them. You are responsible for following the laws and permits that apply to your place.') }}</p>
        </section>
        <section>
            <h2 class="font-semibold text-[#123f42]">{{ __('What is not allowed') }}</h2>
            <p class="mt-1">{{ __('Do not post false, harmful, or discriminating content, copy photos without permission, ask for payment to view a room, collect other people’s information, or try to break or misuse the site.') }}</p>
        </section>
        <section>
            <h2 class="font-semibold text-[#123f42]">{{ __('What we can do') }}</h2>
            <p class="mt-1">{{ __('Admins review listings before they are public. We may reject or remove listings, reviews, and replies, and suspend accounts that break these terms or put people at risk.') }}</p>
        </section>
        <section>
            <h2 class="font-semibold text-[#123f42]">{{ __('No guarantees') }}</h2>
            <p class="mt-1">{{ __('We check listings and documents with care, but we cannot promise that every detail is correct, that a room is still free, or that the site always works. A verified badge means an admin checked a document. It does not guarantee the landlord or the place. Walking times are only a guide.') }}</p>
        </section>
        <section>
            <h2 class="font-semibold text-[#123f42]">{{ __('Changes and ending your account') }}</h2>
            <p class="mt-1">{{ __('We may update these terms. The date on this page shows the latest version. You can stop using Tahanap and delete your account at any time in Account settings.') }}</p>
        </section>
        <section>
            <h2 class="font-semibold text-[#123f42]">{{ __('Questions') }}</h2>
            <p class="mt-1"><a href="{{ route('contact') }}" class="font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-2">{{ __('Contact us') }}</a> {{ __('if anything here is unclear.') }}</p>
        </section>
    </div>

    @include('layouts.information-links')
</x-guest-layout>
