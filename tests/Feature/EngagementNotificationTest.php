<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use App\Models\Listing;
use App\Models\Room;
use App\Models\User;
use App\Models\VisitRequest;
use App\Notifications\NewInquiryReceived;
use App\Notifications\NewVisitRequestReceived;
use App\Notifications\VisitRequestAnswered;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class EngagementNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_inquiry_notifies_only_the_listing_landlord(): void
    {
        Notification::fake();
        $tenant = User::factory()->create(['role' => 'tenant']);
        $listing = Listing::factory()->create(['status' => 'approved']);

        $this->actingAs($tenant)->post(route('tenant.inquiries.store', $listing), [
            'inquiry_message' => 'Is the kitchen shared?',
            'inquiry_privacy_consent' => '1',
        ])->assertSessionHasNoErrors();

        Notification::assertCount(1);
        Notification::assertSentTo(
            $listing->landlord,
            fn (NewInquiryReceived $notification): bool => $notification instanceof ShouldQueue
                && $notification->inquiry->is(Inquiry::query()->sole()),
        );
    }

    public function test_new_visit_request_notifies_only_the_listing_landlord(): void
    {
        Notification::fake();
        $tenant = User::factory()->create(['role' => 'tenant']);
        $listing = Listing::factory()->create(['status' => 'approved']);

        $this->actingAs($tenant)->post(route('tenant.visit-requests.store', $listing), [
            'requested_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'visit_privacy_consent' => '1',
        ])->assertSessionHasNoErrors();

        Notification::assertCount(1);
        Notification::assertSentTo(
            $listing->landlord,
            fn (NewVisitRequestReceived $notification): bool => $notification instanceof ShouldQueue
                && $notification->visitRequest->is(VisitRequest::query()->sole()),
        );
    }

    public function test_invalid_contact_requests_do_not_notify_the_landlord(): void
    {
        Notification::fake();
        $tenant = User::factory()->create(['role' => 'tenant']);
        $listing = Listing::factory()->create(['status' => 'approved']);

        $this->actingAs($tenant)->post(route('tenant.inquiries.store', $listing))
            ->assertSessionHasErrors('inquiry_message');
        $this->post(route('tenant.visit-requests.store', $listing))
            ->assertSessionHasErrors('requested_at');

        Notification::assertNothingSent();
    }

    #[TestWith(['confirmed'])]
    #[TestWith(['declined'])]
    public function test_visit_response_notifies_the_tenant_once(string $status): void
    {
        Notification::fake();
        $visitRequest = VisitRequest::factory()->create();
        $url = route('landlord.visit-requests.update', $visitRequest);

        $this->actingAs($visitRequest->listing->landlord)
            ->patch($url, ['status' => $status])
            ->assertRedirect(route('landlord.inquiries.index'));
        $this->patch($url, ['status' => $status])
            ->assertRedirect(route('landlord.inquiries.index'));

        Notification::assertCount(1);
        Notification::assertSentTo(
            $visitRequest->tenant,
            fn (VisitRequestAnswered $notification): bool => $notification instanceof ShouldQueue
                && $notification->visitRequest->is($visitRequest)
                && $notification->status === $status,
        );
    }

    public function test_inquiry_email_links_to_the_inbox_without_exposing_the_message(): void
    {
        $listing = Listing::factory()->create(['title' => 'Katipunan Home']);
        $room = Room::factory()->for($listing)->create(['name' => 'Corner room']);
        $inquiry = Inquiry::factory()
            ->for(User::factory()->state(['name' => 'Ana Reyes']), 'tenant')
            ->for($listing)
            ->for($room)
            ->create(['message' => 'My private message']);

        $mail = (new NewInquiryReceived($inquiry))->toMail($listing->landlord);
        $html = (string) $mail->render();

        $this->assertSame('New inquiry for Katipunan Home', $mail->subject);
        $this->assertStringContainsString('Ana Reyes sent an inquiry about Katipunan Home.', $html);
        $this->assertStringContainsString('Room: Corner room', $html);
        $this->assertStringContainsString(route('landlord.inquiries.index'), $html);
        $this->assertStringNotContainsString('My private message', $html);
    }

    public function test_visit_emails_show_the_requested_philippine_time(): void
    {
        $listing = Listing::factory()->create(['title' => 'Katipunan Home']);
        $visitRequest = VisitRequest::factory()->for($listing)->create(['requested_at' => '2027-01-15 14:00:00']);

        $landlordHtml = (string) (new NewVisitRequestReceived($visitRequest))->toMail($listing->landlord)->render();
        $tenantHtml = (string) (new VisitRequestAnswered($visitRequest, 'declined'))->toMail($visitRequest->tenant)->render();

        $this->assertStringContainsString('Preferred time: Jan 15, 2027 2:00 PM', $landlordHtml);
        $this->assertStringContainsString('The landlord declined your visit to Katipunan Home on Jan 15, 2027 2:00 PM.', $tenantHtml);
        $this->assertStringContainsString(route('tenant.dashboard'), $tenantHtml);
    }

    public function test_tenant_name_cannot_add_a_link_to_the_landlord_email(): void
    {
        $tenant = User::factory()->create(['name' => '[Verify account](https://phishing.test)']);
        $inquiry = Inquiry::factory()->for($tenant, 'tenant')->create();

        $html = (string) (new NewInquiryReceived($inquiry))->toMail($inquiry->listing->landlord)->render();

        $this->assertStringNotContainsString('href="https://phishing.test"', $html);
    }
}
