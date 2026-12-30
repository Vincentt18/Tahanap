<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <x-stat-tile :href="route('admin.listings.index')" icon="list" :value="$pendingListingCount" :label="trans_choice('listing to review|listings to review', $pendingListingCount)" :is-urgent="$pendingListingCount > 0" />
    <x-stat-tile :href="route('admin.reports.index')" icon="flag" :value="$openReportCount" :label="trans_choice('open report|open reports', $openReportCount)" :is-urgent="$openReportCount > 0" />
    <x-stat-tile :href="route('admin.verifications.index')" icon="check" :value="$pendingVerificationCount" :label="trans_choice('landlord to verify|landlords to verify', $pendingVerificationCount)" :is-urgent="$pendingVerificationCount > 0" />
    <x-stat-tile :href="route('admin.visits.index')" icon="calendar" :value="$visitDisagreementCount" :label="trans_choice('visit disagreement|visit disagreements', $visitDisagreementCount)" :is-urgent="$visitDisagreementCount > 0" />
</div>

<div class="mt-5 flex flex-wrap gap-3">
    <a href="{{ route('admin.users.index') }}" class="inline-flex rounded-xl border border-[#d6d2c8] bg-white px-5 py-3 text-sm font-semibold text-[#123f42] hover:border-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Manage users') }}</a>
    <a href="{{ route('admin.featured.index') }}" class="inline-flex rounded-xl border border-[#d6d2c8] bg-white px-5 py-3 text-sm font-semibold text-[#123f42] hover:border-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Featured listings') }}</a>
    <a href="{{ route('admin.reference-points.index') }}" class="inline-flex rounded-xl border border-[#d6d2c8] bg-white px-5 py-3 text-sm font-semibold text-[#123f42] hover:border-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Manage reference points') }}</a>
    <a href="{{ route('admin.history') }}" class="inline-flex rounded-xl border border-[#d6d2c8] bg-white px-5 py-3 text-sm font-semibold text-[#123f42] hover:border-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Admin history') }}</a>
</div>
