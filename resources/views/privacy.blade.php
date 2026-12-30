<x-guest-layout>
    <x-slot name="title">{{ __('Privacy Notice') }}</x-slot>
    <div class="mb-7">
        <p class="text-sm font-semibold uppercase tracking-[0.16em] text-[#b66b1e]">{{ __('Your information') }}</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-[#123f42]">{{ __('Privacy Notice') }}</h1>
        <p class="mt-2 text-sm leading-6 text-[#52676a]">{{ __('How Tahanap uses information to help people find and offer rooms.') }}</p>
    </div>

    <div class="space-y-5 text-sm leading-6 text-[#40575a]">
        <section>
            <h2 class="font-semibold text-[#123f42]">{{ __('Information we collect') }}</h2>
            <p class="mt-1">{{ __('When you create an account, we store your name, email address, account type, password hash, and the time you accepted this notice. Profile and contact details you later provide are stored with your account.') }}</p>
        </section>

        <section>
            <h2 class="font-semibold text-[#123f42]">{{ __('How it is used') }}</h2>
            <p class="mt-1">{{ __('Account information supports sign-in, account management, room inquiries, visit coordination, and listing administration. Details you submit with an inquiry or visit request are shared with the landlord responsible for that listing so they can respond. Reviews are public and show your first name. Reports are visible only to admins. If you save a search, we use its filters to email you about new matches.') }} {{ __('To work out walking times, we send a listing’s map position to a walking route service, without names or contact details.') }}</p>
        </section>

        <section>
            <h2 class="font-semibold text-[#123f42]">{{ __('Visibility and retention') }}</h2>
            <p class="mt-1">{{ __('Your account email and other private contact details are not intended for public listing pages. If you publish a listing, users with a verified email can see your name and any phone number you provide. We retain information while needed to provide the service and meet applicable obligations. You can update your profile or delete your account from Account settings.') }}</p>
        </section>

        <section>
            <h2 class="font-semibold text-[#123f42]">{{ __('Verification documents') }}</h2>
            <p class="mt-1">{{ __('Landlords may send an ID or permit to get a verified badge. Only admins can open it. We delete rejected documents right away and approved documents when the account is deleted. Backup copies are removed when the backups expire.') }}</p>
        </section>

        <section>
            <h2 class="font-semibold text-[#123f42]">{{ __('Record of admin decisions') }}</h2>
            <p class="mt-1">{{ __('We keep a record of what admins do, such as suspending an account or deleting a review. It can include your name and the deleted review. Only admins can see it, and entries are deleted after one year.') }}</p>
        </section>

        <section>
            <h2 class="font-semibold text-[#123f42]">{{ __('Keeping information safe') }}</h2>
            <p class="mt-1">{{ __('Tahanap applies account access controls and standard safeguards. Do not share your password. Contact us if you need help with an account data request.') }} <a href="{{ route('contact') }}" class="font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-2">{{ __('Contact us') }}</a></p>
        </section>
    </div>

    @include('layouts.information-links')
</x-guest-layout>
