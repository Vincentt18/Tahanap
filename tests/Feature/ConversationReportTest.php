<?php

namespace Tests\Feature;

use App\Models\AdminAction;
use App\Models\ConversationReport;
use App\Models\Inquiry;
use App\Models\InquiryReply;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConversationReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_both_people_can_report_each_other_and_a_second_report_updates_the_first(): void
    {
        $inquiry = Inquiry::factory()->create();
        $landlord = $inquiry->listing->landlord;
        $url = route('inquiries.reports.store', $inquiry);

        $this->actingAs($inquiry->tenant)->get(route('inquiries.show', $inquiry))->assertSee("Report {$landlord->name}");
        $this->post($url, ['report_reason' => 'rude'])->assertRedirect(route('inquiries.show', $inquiry));
        ConversationReport::query()->sole()->update(['status' => 'dismissed']);
        $this->post($url, ['report_reason' => 'other', 'report_details' => 'Asked for my ID photo'])->assertSessionHasNoErrors();
        $this->get(route('inquiries.show', $inquiry))->assertSee('You already reported this conversation.');

        $report = ConversationReport::query()->sole();
        $this->assertSame([$landlord->id, 'other', 'Asked for my ID photo', 'open'], [$report->reported_user_id, $report->reason, $report->details, $report->status]);

        $this->actingAs($landlord)->post($url, ['report_reason' => 'spam'])->assertSessionHasNoErrors();
        $this->assertSame($inquiry->user_id, ConversationReport::query()->latest('id')->first()->reported_user_id);
        $this->get(route('inquiries.show', $inquiry))->assertDontSee('Asked for my ID photo');
    }

    public function test_report_keeps_the_messages_after_the_listing_is_deleted(): void
    {
        $inquiry = Inquiry::factory()->create(['message' => 'First question']);
        $landlord = $inquiry->listing->landlord;
        InquiryReply::factory()->count(ConversationReport::MAX_COPIED_MESSAGES)->for($inquiry)->for($landlord, 'author')->create(['message' => 'Old reply']);
        InquiryReply::factory()->for($inquiry)->for($landlord, 'author')->create(['message' => 'Send the money now']);
        $this->actingAs($inquiry->tenant)->post(route('inquiries.reports.store', $inquiry), ['report_reason' => 'payment'])->assertSessionHasNoErrors();

        $this->actingAs($landlord)->delete(route('landlord.listings.destroy', $inquiry->listing));

        $report = ConversationReport::query()->sole();
        $this->assertNull($report->inquiry_id);
        $this->assertCount(ConversationReport::MAX_COPIED_MESSAGES, $report->transcript);
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('admin.reports.index'))
            ->assertSeeInOrder([$landlord->name, 'First question', 'Send the money now']);
    }

    public function test_invalid_reports_and_outsiders_are_rejected(): void
    {
        $inquiry = Inquiry::factory()->create();
        $url = route('inquiries.reports.store', $inquiry);

        $this->post($url, ['report_reason' => 'rude'])->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->post($url, ['report_reason' => 'rude'])->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'landlord']))->post($url, ['report_reason' => 'rude'])->assertForbidden();
        $this->actingAs($inquiry->tenant)->post($url, ['report_reason' => 'boring'])->assertSessionHasErrors('report_reason');
        $this->post($url, ['report_reason' => 'other'])->assertSessionHasErrors('report_details');

        $this->assertDatabaseCount('conversation_reports', 0);
    }

    public function test_admin_can_dismiss_a_report_once(): void
    {
        $report = ConversationReport::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->patch(route('admin.conversation-reports.dismiss', $report))->assertRedirect(route('admin.reports.index'));
        $this->patch(route('admin.conversation-reports.dismiss', $report))->assertConflict();

        $this->assertSame('dismissed', $report->fresh()->status);
        $this->assertFalse($report->reportedUser->isSuspended());
        $this->assertSame('report_dismissed', AdminAction::query()->sole()->action);
    }

    public function test_suspending_from_a_report_closes_every_report_about_that_person(): void
    {
        $landlord = User::factory()->create(['role' => 'landlord']);
        $reports = ConversationReport::factory()->count(2)->for($landlord, 'reportedUser')->create();
        $other = ConversationReport::factory()->create();
        $url = route('admin.conversation-reports.suspend', $reports[0]);
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->from(route('admin.reports.index'))->followingRedirects()
            ->post($url, ['suspension_reason' => 'Bad', 'conversation_report_id' => $reports[0]->id])
            ->assertSee('at least 10 characters');
        $this->post($url, ['suspension_reason' => 'Threatened a tenant in messages.'])->assertSessionHasNoErrors();
        $this->post($url, ['suspension_reason' => 'Threatened a tenant in messages.'])->assertConflict();

        $this->assertTrue($landlord->fresh()->isSuspended());
        $this->assertSame(['resolved', 'resolved', 'open'], [$reports[0]->fresh()->status, $reports[1]->fresh()->status, $other->fresh()->status]);
    }

    public function test_an_admin_account_cannot_be_suspended_from_a_report(): void
    {
        $reported = User::factory()->create(['role' => 'admin']);
        $report = ConversationReport::factory()->for($reported, 'reportedUser')->create();

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.reports.index'))->assertDontSee(route('admin.conversation-reports.suspend', $report));
        $this->post(route('admin.conversation-reports.suspend', $report), ['suspension_reason' => 'A long enough reason'])->assertConflict();

        $this->assertFalse($reported->fresh()->isSuspended());
    }

    public function test_only_admins_can_handle_reports(): void
    {
        $report = ConversationReport::factory()->create();

        $this->actingAs($report->reportedUser)->patch(route('admin.conversation-reports.dismiss', $report))->assertForbidden();
        $this->post(route('admin.conversation-reports.suspend', $report), ['suspension_reason' => 'A long enough reason'])->assertForbidden();
    }

    public function test_reply_box_is_replaced_by_the_reason_when_replies_are_off(): void
    {
        $inquiry = Inquiry::factory()->create();
        $landlord = $inquiry->listing->landlord;
        $url = route('inquiries.show', $inquiry);

        $this->actingAs($inquiry->tenant)->get($url)->assertSee('name="message"', false);

        $landlord->update(['suspended_at' => now()]);
        $this->get($url)->assertSee('account is suspended, so replies are turned off')->assertDontSee('name="message"', false);

        $landlord->update(['suspended_at' => null, 'role' => 'tenant']);
        $this->get($url)->assertSee('no longer rents out rooms here')->assertDontSee('name="message"', false);

        $landlord->update(['role' => 'landlord']);
        $inquiry->tenant->update(['suspended_at' => now()]);
        $this->actingAs($landlord->fresh())->get($url)->assertSee('account is suspended, so replies are turned off')->assertDontSee('name="message"', false);
    }
}
