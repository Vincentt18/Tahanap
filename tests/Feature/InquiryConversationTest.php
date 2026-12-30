<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use App\Models\User;
use App\Notifications\InquiryReplied;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class InquiryConversationTest extends TestCase
{
    use RefreshDatabase;

    public function test_landlord_and_tenant_can_reply_to_each_other(): void
    {
        Notification::fake();
        $inquiry = Inquiry::factory()->create(['message' => 'Is there parking?']);
        $landlord = $inquiry->listing->landlord;
        $url = route('inquiries.replies.store', $inquiry);

        $this->actingAs($landlord)->post($url, ['message' => 'Yes, one slot.'])
            ->assertRedirect(route('inquiries.show', $inquiry));
        $this->assertSame('contacted', $inquiry->refresh()->status);
        $this->actingAs($inquiry->tenant)->post($url, ['message' => '<b>Great</b>'])->assertSessionHasNoErrors();

        Notification::assertSentToTimes($inquiry->tenant, InquiryReplied::class, 1);
        Notification::assertSentToTimes($landlord, InquiryReplied::class, 1);
        $this->get(route('inquiries.show', $inquiry))
            ->assertOk()
            ->assertSeeInOrder(['Is there parking?', 'Yes, one slot.'])
            ->assertSee('<b>Great</b>')
            ->assertDontSee('<b>Great</b>', false);
        $this->get(route('tenant.dashboard'))->assertSee(route('inquiries.show', $inquiry));
        $this->actingAs($landlord)->get(route('landlord.inquiries.index'))->assertSee(route('inquiries.show', $inquiry));
    }

    public function test_other_users_cannot_read_or_reply_to_a_conversation(): void
    {
        $inquiry = Inquiry::factory()->create();

        foreach (['tenant', 'landlord', 'admin'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->get(route('inquiries.show', $inquiry))->assertForbidden();
            $this->post(route('inquiries.replies.store', $inquiry), ['message' => 'Hi'])->assertForbidden();
        }

        $this->assertDatabaseCount('inquiry_replies', 0);
    }

    public function test_closed_inquiries_and_empty_messages_are_rejected(): void
    {
        $inquiry = Inquiry::factory()->create();
        $url = route('inquiries.replies.store', $inquiry);

        $this->actingAs($inquiry->tenant)->post($url, ['message' => ' '])->assertSessionHasErrors('message');
        $inquiry->update(['status' => 'closed']);
        $this->post($url, ['message' => 'Still there?'])->assertSessionHasErrors('message');
        $this->get(route('inquiries.show', $inquiry))->assertOk()->assertDontSee('Send reply');

        $this->assertDatabaseCount('inquiry_replies', 0);
    }

    public function test_reply_email_links_to_the_conversation(): void
    {
        $inquiry = Inquiry::factory()->create();
        $reply = $inquiry->replies()->create(['user_id' => $inquiry->tenant->id, 'message' => 'Secret details']);

        $html = (string) (new InquiryReplied($reply))->toMail($inquiry->listing->landlord)->render();

        $this->assertStringContainsString(route('inquiries.show', $inquiry), $html);
        $this->assertStringNotContainsString('Secret details', $html);
    }
}
