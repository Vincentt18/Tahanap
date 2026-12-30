<x-app-layout>
    <x-slot name="header">
        <p class="text-sm font-semibold uppercase tracking-[0.15em] text-[#b66b1e]">{{ __('Landlord workspace') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#123f42]">{{ __('Landlord verification') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-2xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-status class="mb-6" />

        <div class="rounded-3xl border border-[#e7e2d7] bg-white p-6 shadow-sm sm:p-8">
            @if ($user->isVerifiedLandlord())
                <x-verified-badge />
                <p class="mt-3 text-sm leading-6 text-[#52676a]">{{ __('Your account is verified. Tenants see this badge on your listings.') }}</p>
            @elseif ($latestVerification?->status === 'pending')
                <p class="font-semibold text-[#123f42]">{{ __('Your document is being checked.') }}</p>
                <p class="mt-2 text-sm leading-6 text-[#52676a]">{{ __('Sent :date. We will email you after an admin checks it.', ['date' => $latestVerification->created_at->format('M j, Y')]) }}</p>
            @elseif ($latestVerification?->status === 'rejected')
                <div role="alert" class="rounded-2xl border border-[#f1c8bd] bg-[#fff0ec] p-4 text-sm leading-6 text-[#77392c]">{{ __('Your last document was not accepted: :reason', ['reason' => $latestVerification->rejection_reason]) }}</div>
            @endif

            @if ($canSubmit)
                <form method="POST" action="{{ route('landlord.verification.store') }}" enctype="multipart/form-data" class="mt-6 space-y-5">
                    @csrf
                    <p class="text-sm leading-6 text-[#52676a]">{{ __('Send one clear document that shows your name. An admin compares it with your account before adding the badge.') }}</p>
                    <div>
                        <label for="document-type" class="block text-sm font-semibold text-[#123f42]">{{ __('Document type') }}</label>
                        <select id="document-type" name="document_type" required class="mt-1 block w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">
                            @foreach (\App\Models\LandlordVerification::DOCUMENT_TYPES as $value => $label)
                                <option value="{{ $value }}" @selected(old('document_type') === $value)>{{ __($label) }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('document_type')" class="mt-1" />
                    </div>
                    <div>
                        <label for="document" class="block text-sm font-semibold text-[#123f42]">{{ __('Photo or PDF (up to 5 MB)') }}</label>
                        <input id="document" name="document" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" required class="mt-2 block w-full text-sm text-[#52676a] file:mr-3 file:rounded-xl file:border-0 file:bg-[#eaf2ef] file:px-4 file:py-2 file:font-semibold file:text-[#123f42]">
                        <x-input-error :messages="$errors->get('document')" class="mt-1" />
                    </div>
                    <div>
                        <label class="flex items-start gap-2 text-sm leading-6 text-[#52676a]">
                            <input type="checkbox" name="document_consent" value="1" required class="mt-1 rounded border-[#b8c5c3] text-[#123f42] focus:ring-[#c57d2a]">
                            <span>{{ __('I agree that Tahanap admins may view and store this document to verify my account.') }}</span>
                        </label>
                        <x-input-error :messages="$errors->get('document_consent')" class="mt-1" />
                    </div>
                    <p class="text-xs leading-5 text-[#52676a]">{{ __('Only admins can open the file. It is deleted if it is rejected or when you delete your account.') }}</p>
                    <button type="submit" class="rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white hover:bg-[#0d3032] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Send document') }}</button>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>
