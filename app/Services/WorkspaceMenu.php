<?php

namespace App\Services;

use App\Models\User;

class WorkspaceMenu
{
    public function __construct(private DashboardSummary $dashboardSummary) {}

    /**
     * The pages in a person's menu, with how many things wait for them on each page.
     *
     * @return list<array{label: string, icon: string, route: string, patterns: list<string>, count: int}>
     */
    public function for(User $user): array
    {
        $counts = $this->dashboardSummary->waitingCounts($user);
        $items = [
            [__('Dashboard'), 'home', 'dashboard', ['dashboard', '*.dashboard'], 0],
            ...match ($user->role) {
                'landlord' => [
                    [__('Listings'), 'list', 'landlord.listings.index', ['landlord.listings.*'], 0],
                    [__('Inquiries'), 'message', 'landlord.inquiries.index', ['landlord.inquiries.*', 'inquiries.*'], $counts['inquiriesToOpenCount'] + $counts['visitsToConfirmCount']],
                    [__('Statistics'), 'chart', 'landlord.statistics', ['landlord.statistics'], 0],
                    [__('Verification'), 'shield', 'landlord.verification.show', ['landlord.verification.*'], 0],
                ],
                'tenant' => [
                    [__('Find a room'), 'search', 'listings.search', [], 0],
                    [__('Favorites'), 'heart', 'tenant.favorites.index', ['tenant.favorites.*'], 0],
                    [__('Messages'), 'message', 'tenant.inquiries.index', ['tenant.inquiries.*', 'inquiries.*'], $counts['newReplyCount']],
                    [__('Saved searches'), 'bell', 'tenant.saved-searches.index', ['tenant.saved-searches.*'], 0],
                ],
                'admin' => [
                    [__('Approval queue'), 'list', 'admin.listings.index', ['admin.listings.*'], $counts['pendingListingCount']],
                    [__('Reports'), 'flag', 'admin.reports.index', ['admin.reports.*'], $counts['openReportCount']],
                    [__('Verifications'), 'shield', 'admin.verifications.index', ['admin.verifications.*'], $counts['pendingVerificationCount']],
                    [__('Visits'), 'calendar', 'admin.visits.index', ['admin.visits.*'], $counts['visitDisagreementCount']],
                    [__('Users'), 'users', 'admin.users.index', ['admin.users.*'], 0],
                    [__('Featured'), 'star', 'admin.featured.index', ['admin.featured.*'], 0],
                    [__('Reference points'), 'pin', 'admin.reference-points.index', ['admin.reference-points.*'], $counts['openSuggestionCount']],
                    [__('History'), 'clock', 'admin.history', ['admin.history'], 0],
                    [__('Backup'), 'download', 'admin.backup.show', ['admin.backup.*'], 0],
                ],
                default => [],
            },
        ];

        return array_map(fn (array $item): array => array_combine(['label', 'icon', 'route', 'patterns', 'count'], $item), $items);
    }
}
