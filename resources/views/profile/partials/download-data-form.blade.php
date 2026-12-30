<section id="download-data">
    <h2 class="text-lg font-bold text-brand">{{ __('Download my data') }}</h2>
    <p class="mt-1 text-sm leading-6 text-muted">{{ __('Get a file with your account details, listings, messages, visits, reviews, and saved rooms. It opens in any browser. Keep it private, because it can include messages from other people.') }}</p>
    <form method="POST" action="{{ route('profile.download') }}" class="mt-4 space-y-4">
        @csrf
        <div>
            <x-input-label for="download_password" :value="__('Your password, to confirm it is you')" />
            <x-password-input id="download_password" name="download_password" class="mt-1" autocomplete="current-password" required />
            <x-input-error :messages="$errors->dataDownload->get('download_password')" class="mt-2" />
        </div>
        <button type="submit" class="btn btn-secondary">{{ __('Download my data') }}</button>
    </form>
</section>
