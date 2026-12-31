<x-app-layout>
    <x-slot name="header">
        <p class="eyebrow">{{ __('Admin workspace') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-brand">{{ __('Backup') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-3xl px-4 py-8 sm:px-6 lg:px-8">
        <section class="rounded-2xl border border-line bg-white p-5 shadow-sm sm:p-7" aria-labelledby="backup-heading">
            <h2 id="backup-heading" class="text-lg font-bold text-brand">{{ __('Download a backup') }}</h2>
            <p class="mt-2 rounded-2xl px-4 py-3 text-sm {{ $isOverdue ? 'bg-warn-soft text-warn' : 'bg-cream text-body' }}">
                {{ $lastMadeAt ? __('Last backup: :date', ['date' => $lastMadeAt->format('M j, Y g:i A')]) : __('No backup has been made yet.') }}
            </p>
            <p class="mt-4 text-sm leading-6 text-body">{{ __('Get one ZIP file with the database, listing photos, and verification documents. Download it once a week and keep it on your own computer or drive.') }}</p>
            <p class="mt-2 text-sm leading-6 text-body">{{ __('The file is not locked with a password and holds private information, including ID documents. Do not share it.') }}</p>
            <p class="mt-2 text-sm leading-6 text-body">{{ __('The .env settings file is not included because it holds passwords. Keep your own copy of it. RESTORE.txt in the ZIP file explains how to use the backup.') }}</p>

            <form method="POST" action="{{ route('admin.backup.download') }}" class="mt-5 space-y-4 border-t border-line-soft pt-5">
                @csrf
                <div>
                    <x-input-label for="backup_password" :value="__('Your password, to confirm it is you')" />
                    <x-password-input id="backup_password" name="backup_password" class="mt-1" autocomplete="current-password" required />
                    <x-input-error :messages="$errors->get('backup_password')" class="mt-2" />
                </div>
                <button type="submit" class="btn btn-main">{{ __('Download backup') }}</button>
                <p class="text-xs leading-5 text-muted">{{ __('With many photos, it can take a moment before the download starts. Open the ZIP file once afterwards to make sure that it is complete.') }}</p>
            </form>
        </section>
    </div>
</x-app-layout>
