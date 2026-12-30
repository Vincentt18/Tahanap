<?php

namespace Tests\Feature;

use App\Models\LandlordVerification;
use App\Models\User;
use App\Notifications\LandlordVerificationReviewed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LandlordVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(LandlordVerification::DISK);
        Storage::fake('public');
    }

    public function test_landlord_sends_a_private_document_and_an_admin_approves_it(): void
    {
        Notification::fake();
        $landlord = User::factory()->create(['role' => 'landlord']);
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Checking Admin']);

        $this->actingAs($landlord)->get(route('landlord.verification.show'))->assertOk()->assertSee('Send document');
        $this->post(route('landlord.verification.store'), $this->document())->assertSessionHasNoErrors();
        $this->post(route('landlord.verification.store'), $this->document())->assertConflict();

        $verification = LandlordVerification::query()->sole();
        Storage::disk(LandlordVerification::DISK)->assertExists($verification->document_path);
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertFalse($landlord->fresh()->isVerifiedLandlord());

        $this->actingAs($admin)->get(route('admin.verifications.index'))->assertOk()->assertSee($landlord->email);
        $response = $this->get(route('admin.verifications.document', $verification))->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->post(route('admin.verifications.approve', $verification))->assertSessionHasNoErrors();
        $this->post(route('admin.verifications.approve', $verification))->assertConflict();

        $this->assertTrue($landlord->fresh()->isVerifiedLandlord());
        $this->assertSame($admin->id, $verification->fresh()->reviewed_by);
        $this->assertNotNull($verification->fresh()->reviewed_at);
        Notification::assertSentToTimes($landlord, LandlordVerificationReviewed::class, 1);
        $this->get(route('admin.users.index', ['q' => $landlord->email]))->assertSee('by Checking Admin')->assertSee('Open document');
        $this->actingAs($landlord->fresh())->get(route('landlord.verification.show'))->assertDontSee('Send document');
    }

    public function test_rejection_deletes_the_document_and_allows_another_try(): void
    {
        Notification::fake();
        $landlord = User::factory()->create(['role' => 'landlord']);
        $this->actingAs($landlord)->post(route('landlord.verification.store'), $this->document());
        $verification = LandlordVerification::query()->sole();
        $url = route('admin.verifications.reject', $verification);

        $this->actingAs(User::factory()->create(['role' => 'admin']))->post($url)->assertSessionHasErrors('rejection_reason');
        $this->post($url, ['rejection_reason' => 'The photo is too blurry.'])->assertSessionHasNoErrors();

        $this->assertSame([], Storage::disk(LandlordVerification::DISK)->allFiles());
        $this->assertSame(['rejected', null], [$verification->fresh()->status, $verification->fresh()->document_path]);
        $this->get(route('admin.verifications.document', $verification))->assertNotFound();
        $this->actingAs($landlord)->get(route('landlord.verification.show'))->assertSee('The photo is too blurry.')->assertSee('Send document');
        Notification::assertSentTo($landlord, fn (LandlordVerificationReviewed $notification): bool => $notification->status === 'rejected');
    }

    public function test_only_admins_can_open_documents_and_only_landlords_can_send_them(): void
    {
        $verification = LandlordVerification::factory()->create();
        Storage::disk(LandlordVerification::DISK)->put($verification->document_path, 'private');
        $url = route('admin.verifications.document', $verification);

        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($verification->landlord)->get($url)->assertForbidden();
        $this->post(route('admin.verifications.approve', $verification))->assertForbidden();
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->post(route('landlord.verification.store'), $this->document())->assertForbidden();
    }

    public function test_invalid_documents_are_rejected(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'landlord']));

        $invalid = [
            'document_type' => ['document_type' => 'selfie'],
            'document_consent' => ['document_consent' => null],
            'document' => ['document' => UploadedFile::fake()->create('id.html', 10, 'text/html')],
        ];
        foreach ($invalid as $field => $change) {
            $this->post(route('landlord.verification.store'), [...$this->document(), ...$change])->assertSessionHasErrors($field);
        }
        $this->post(route('landlord.verification.store'), [...$this->document(), 'document' => UploadedFile::fake()->create('id.pdf', 5121, 'application/pdf')])
            ->assertSessionHasErrors('document');

        $this->assertDatabaseCount('landlord_verifications', 0);
    }

    public function test_removing_verification_keeps_a_record_of_who_did_it(): void
    {
        $verification = LandlordVerification::factory()->create(['status' => 'approved', 'reviewed_at' => now()]);
        $verification->landlord->update(['landlord_verified_at' => now()]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->delete(route('admin.users.unverify', $verification->landlord))->assertRedirect();

        $this->assertFalse($verification->landlord->fresh()->isVerifiedLandlord());
        $this->assertSame(['revoked', $admin->id], [$verification->fresh()->status, $verification->fresh()->revoked_by]);
        $this->actingAs($verification->landlord->fresh())->get(route('landlord.verification.show'))->assertSee('Send document');
    }

    public function test_deleting_the_account_deletes_its_documents(): void
    {
        $landlord = User::factory()->create(['role' => 'landlord']);
        $this->actingAs($landlord)->post(route('landlord.verification.store'), $this->document());
        Storage::disk(LandlordVerification::DISK)->put('verifications/9999/other.jpg', 'other');

        $this->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasNoErrors();

        $this->assertSame(['verifications/9999/other.jpg'], Storage::disk(LandlordVerification::DISK)->allFiles());
    }

    /**
     * @return array<string, mixed>
     */
    private function document(): array
    {
        return [
            'document_type' => 'government_id',
            'document' => UploadedFile::fake()->image('id.jpg', 600, 400),
            'document_consent' => '1',
        ];
    }
}
