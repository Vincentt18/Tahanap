@if ($emailWarning)
    <section role="alert" class="mb-6 rounded-2xl border border-danger-line bg-danger-soft p-5 text-sm text-danger" aria-labelledby="email-warning-heading">
        <h2 id="email-warning-heading" class="text-base font-bold">{{ $canCheckEmail ? __('Emails are not being sent') : __('Emails are turned off') }}</h2>
        <p class="mt-1 leading-6">{{ $emailWarning }}</p>
        @if ($canCheckEmail)
            <form method="POST" action="{{ route('admin.email-check') }}" class="mt-4">
                @csrf
                <button type="submit" class="btn btn-secondary btn-small">{{ __('Send me a test email') }}</button>
            </form>
            <x-input-error :messages="$errors->get('email_check')" class="mt-2" />
        @endif
        @if ($failedEmailCount > 0)
            <p class="mt-3 leading-6">{{ trans_choice(':count recent email was not sent. You can send it again after this is fixed.|:count recent emails were not sent. You can send them again after this is fixed.', $failedEmailCount) }}</p>
        @endif
    </section>
@elseif ($failedEmailCount > 0)
    <div role="status" class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-warn-line bg-warn-soft px-5 py-4 text-sm text-warn">
        <p class="min-w-0 max-w-prose leading-6">{{ trans_choice(':count email from the last :days days was not sent. It is skipped if it is outdated by now.|:count emails from the last :days days were not sent. Outdated ones are skipped.', $failedEmailCount, ['days' => \App\Services\FailedEmails::RESEND_WITHIN_DAYS]) }}</p>
        <form method="POST" action="{{ route('admin.failed-emails.resend') }}">
            @csrf
            <button type="submit" class="btn btn-secondary btn-small">{{ __('Send again') }}</button>
        </form>
    </div>
@endif

@if ($isBackupOverdue)
    <div role="status" class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-warn-line bg-warn-soft px-5 py-4 text-sm text-warn">
        <p>{{ __('No backup has been made in the last :count days.', ['count' => \App\Services\SiteBackup::REMIND_AFTER_DAYS]) }}</p>
        <a href="{{ route('admin.backup.show') }}" class="btn btn-secondary btn-small">{{ __('Make a backup') }}</a>
    </div>
@endif

<div class="grid grid-cols-2 gap-2 sm:gap-4 xl:grid-cols-4">
    <x-stat-tile :href="route('admin.listings.index')" icon="list" :value="$pendingListingCount" :label="trans_choice('listing to review|listings to review', $pendingListingCount)" :is-urgent="$pendingListingCount > 0" />
    <x-stat-tile :href="route('admin.reports.index')" icon="flag" :value="$openReportCount" :label="trans_choice('open report|open reports', $openReportCount)" :is-urgent="$openReportCount > 0" />
    <x-stat-tile :href="route('admin.verifications.index')" icon="shield" :value="$pendingVerificationCount" :label="trans_choice('landlord to verify|landlords to verify', $pendingVerificationCount)" :is-urgent="$pendingVerificationCount > 0" />
    <x-stat-tile :href="route('admin.visits.index')" icon="calendar" :value="$visitDisagreementCount" :label="trans_choice('visit disagreement|visit disagreements', $visitDisagreementCount)" :is-urgent="$visitDisagreementCount > 0" />
</div>

<p class="mt-4 text-sm text-muted">{{ trans_choice(':count tenant has moved in through Tahanap, as marked by landlords.|:count tenants have moved in through Tahanap, as marked by landlords.', $moveInCount) }}</p>

<div class="mt-8 grid grid-cols-1 items-start gap-6 xl:grid-cols-2">
    <section class="rounded-2xl border border-line bg-white p-5 sm:p-6" aria-labelledby="waiting-heading">
        <h2 id="waiting-heading" class="text-lg font-bold text-brand">{{ __('Waiting the longest') }}</h2>
        @if ($waitingItems->isNotEmpty())
            <ul class="mt-3 divide-y divide-line-soft">
                @foreach ($waitingItems as $item)
                    <li>
                        <a href="{{ $item['url'] }}" class="flex items-center gap-4 rounded-xl px-2 py-3 hover:bg-cream focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold">
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-soft text-brand"><x-icon :name="$item['icon']" /></span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate font-semibold text-brand">{{ $item['title'] }}</span>
                                <span class="block text-sm text-muted">{{ $item['label'] }} · {{ $item['since']->diffForHumans() }}</span>
                            </span>
                            <x-icon name="arrow-right" class="text-muted" />
                        </a>
                    </li>
                @endforeach
            </ul>
        @else
            <x-empty-state class="mt-3" compact icon="check" heading="h3" :title="__('Nothing is waiting for you.')" />
        @endif
    </section>

    <section class="rounded-2xl border border-line bg-white p-5 sm:p-6" aria-labelledby="recent-actions-heading">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 id="recent-actions-heading" class="text-lg font-bold text-brand">{{ __('Recent admin actions') }}</h2>
            <a href="{{ route('admin.history') }}" class="link">{{ __('See all history') }}</a>
        </div>
        @if ($recentActions->isNotEmpty())
            <ul class="mt-3 divide-y divide-line-soft">
                @foreach ($recentActions as $action)
                    <li class="flex items-start gap-3 px-2 py-3">
                        <x-initials :name="$action->admin_name" />
                        <div class="min-w-0 flex-1 text-sm">
                            <p class="font-semibold text-brand">{{ __(\App\Models\AdminAction::LABELS[$action->action] ?? $action->action) }}</p>
                            <p class="truncate text-body">{{ $action->subject }}</p>
                            <p class="text-xs text-muted">{{ __('By :name', ['name' => $action->admin_name]) }} · {{ $action->created_at->diffForHumans() }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        @else
            <x-empty-state class="mt-3" compact icon="clock" heading="h3" :title="__('No admin actions yet.')" />
        @endif
    </section>
</div>
