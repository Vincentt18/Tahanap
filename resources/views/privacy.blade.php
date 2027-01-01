<x-guest-layout>
    <x-slot name="title">{{ __('Privacy Notice') }}</x-slot>
    <div class="mb-7">
        <p class="eyebrow">{{ __('Your information') }}</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-brand">{{ __('Privacy Notice') }}</h1>
        <p class="mt-2 text-sm leading-6 text-muted">{{ __('How Tahanap uses information to help people find and offer rooms.') }}</p>
    </div>

    <div class="space-y-5 text-sm leading-6 text-body">
        <section>
            <h2 class="font-semibold text-brand">{{ __('Information we collect') }}</h2>
            <p class="mt-1">{{ __('When you create an account, we store your name, email address, account type, password hash, and the time you accepted this notice. Profile and contact details you later provide are stored with your account.') }}</p>
        </section>

        <section>
            <h2 class="font-semibold text-brand">{{ __('How it is used') }}</h2>
            <p class="mt-1">{{ __('Account information supports sign-in, account management, room inquiries, visit coordination, and listing administration. Details you submit with an inquiry or visit request are shared with the landlord responsible for that listing so they can respond. Reviews are public and show your first name. Reports are visible only to admins. If you save a search, we use its filters to email you about new matches.') }} {{ __('If someone reports a conversation, admins get a copy of its messages to decide what to do. Landlords can record that a tenant moved in.') }} {{ __('To work out walking times, we send a listing’s map position to a walking route service, without names or contact details.') }} {{ __('We automatically compare the photos, rent, and text of listings to help admins notice fake ones. An admin always makes the decision.') }}</p>
        </section>

        <section>
            <h2 class="font-semibold text-brand">{{ __('Visibility and retention') }}</h2>
            <p class="mt-1">{{ __('Your account email and other private contact details are not intended for public listing pages. If you publish a listing, users with a verified email can see your name and any phone number you provide. We retain information while needed to provide the service and meet applicable obligations. You can update your profile or delete your account from Account settings.') }} {{ __('You can also download a copy of your data there.') }}</p>
        </section>

        <section>
            <h2 class="font-semibold text-brand">{{ __('Verification documents') }}</h2>
            <p class="mt-1">{{ __('Landlords may send an ID or permit to get a verified badge. Only admins can open it. We delete rejected documents right away and approved documents when the account is deleted. Backup copies are removed when the backups expire.') }}</p>
        </section>

        <section>
            <h2 class="font-semibold text-brand">{{ __('Record of admin decisions') }}</h2>
            <p class="mt-1">{{ __('We keep a record of what admins do, such as suspending an account or deleting a review. It can include your name and the deleted review. Only admins can see it, and entries are deleted after one year.') }}</p>
        </section>

        <section>
            <h2 class="font-semibold text-brand">{{ __('Keeping information safe') }}</h2>
            <p class="mt-1">{{ __('Tahanap applies account access controls and standard safeguards. Do not share your password. Contact us if you need help with an account data request.') }} <a href="{{ route('contact') }}" class="link">{{ __('Contact us') }}</a></p>
        </section>
    </div>

    @include('layouts.information-links')
</x-guest-layout>
