<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\ListingReport;
use App\Models\User;
use App\Notifications\ListingReviewed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ListingReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_user_can_report_a_listing_once_and_update_the_report(): void
    {
        $listing = Listing::factory()->create();
        $tenant = User::factory()->create();
        $url = route('listings.reports.store', $listing->slug);

        $this->actingAs($tenant)->get(route('listings.show', $listing->slug))->assertSee('Report this listing');
        $this->post($url, ['report_reason' => 'scam'])->assertRedirect(route('listings.show', $listing->slug));
        ListingReport::query()->sole()->update(['status' => 'dismissed']);
        $this->post($url, ['report_reason' => 'other', 'report_details' => 'Fake photos'])->assertSessionHasNoErrors();

        $report = ListingReport::query()->sole();
        $this->assertSame(['other', 'Fake photos', 'open'], [$report->reason, $report->details, $report->status]);
    }

    public function test_invalid_reports_are_rejected(): void
    {
        $listing = Listing::factory()->create();
        $url = route('listings.reports.store', $listing->slug);

        $this->post($url, ['report_reason' => 'scam'])->assertRedirect(route('login'));
        $this->actingAs($listing->landlord)->post($url, ['report_reason' => 'scam'])->assertForbidden();
        $this->actingAs(User::factory()->create())->post($url, ['report_reason' => 'boring'])->assertSessionHasErrors('report_reason');
        $this->post($url, ['report_reason' => 'other'])->assertSessionHasErrors('report_details');
        $listing->update(['status' => 'pending']);
        $this->post($url, ['report_reason' => 'scam'])->assertNotFound();

        $this->assertDatabaseCount('listing_reports', 0);
    }

    public function test_admin_can_dismiss_a_report(): void
    {
        $report = ListingReport::factory()->create(['details' => 'Looks suspicious']);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.reports.index'))->assertOk()->assertSee('Looks suspicious');
        $this->patch(route('admin.reports.dismiss', $report))->assertRedirect(route('admin.reports.index'));

        $this->assertSame('dismissed', $report->refresh()->status);
        $this->assertSame('approved', $report->listing->status);
        $this->get(route('admin.reports.index'))->assertDontSee('Looks suspicious');
    }

    public function test_admin_take_down_hides_the_listing_resolves_reports_and_emails_the_landlord(): void
    {
        Notification::fake();
        $listing = Listing::factory()->create(['is_featured' => true]);
        $reports = ListingReport::factory()->count(2)->for($listing)->create();
        $url = route('admin.reports.take-down', $reports[0]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post($url)->assertSessionHasErrors('rejection_reason');
        $this->post($url, ['rejection_reason' => 'The photos are not of this place.'])->assertSessionHasNoErrors();

        $listing->refresh();
        $this->assertSame('rejected', $listing->status);
        $this->assertFalse($listing->is_featured);
        $this->assertSame(2, $listing->reports()->where('status', 'resolved')->count());
        Notification::assertSentTo(
            $listing->landlord,
            fn (ListingReviewed $notification): bool => $notification->reason === 'The photos are not of this place.',
        );
        $this->post($url, ['rejection_reason' => 'The photos are not of this place.'])->assertConflict();
    }

    public function test_only_admins_can_manage_reports(): void
    {
        $report = ListingReport::factory()->create();

        $this->actingAs($report->listing->landlord)->get(route('admin.reports.index'))->assertForbidden();
        $this->patch(route('admin.reports.dismiss', $report))->assertForbidden();
        $this->post(route('admin.reports.take-down', $report), ['rejection_reason' => 'No'])->assertForbidden();
    }
}
