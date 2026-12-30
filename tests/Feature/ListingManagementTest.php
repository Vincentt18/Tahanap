<?php

namespace Tests\Feature;

use App\Models\Amenity;
use App\Models\Listing;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ListingManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_landlord_creates_a_pending_listing_with_a_safe_photo_upload(): void
    {
        Storage::fake('public');
        $landlord = User::factory()->create(['role' => 'landlord']);

        $response = $this->actingAs($landlord)->post(route('landlord.listings.store'), [
            'title' => 'Quiet Katipunan Home',
            'description' => 'A calm place near campus.',
            'address' => '12 Sample Street',
            'neighborhood' => 'Katipunan',
            'latitude' => '14.6400000',
            'longitude' => '121.0700000',
            'photos' => [UploadedFile::fake()->image('room.jpg')],
            'status' => 'approved',
            'user_id' => User::factory()->create(['role' => 'landlord'])->id,
        ]);

        $listing = Listing::where('title', 'Quiet Katipunan Home')->firstOrFail();
        $photo = $listing->photos()->firstOrFail();

        $response->assertRedirect(route('landlord.listings.edit', $listing));
        $this->assertSame($landlord->id, $listing->user_id);
        $this->assertSame('pending', $listing->status);
        $this->assertTrue($photo->is_cover);
        Storage::disk('public')->assertExists($photo->path);
        $this->assertDatabaseHas('listings', ['id' => $listing->id, 'status' => 'pending']);
        $this->assertDatabaseHas('photos', ['id' => $photo->id, 'kind' => 'image']);
    }

    public function test_landlord_cannot_upload_a_non_image_as_a_listing_photo(): void
    {
        Storage::fake('public');
        $landlord = User::factory()->create(['role' => 'landlord']);

        $response = $this->actingAs($landlord)
            ->from(route('landlord.listings.create'))
            ->post(route('landlord.listings.store'), [
                'title' => 'Quiet Katipunan Home',
                'description' => 'A calm place near campus.',
                'address' => '12 Sample Street',
                'neighborhood' => 'Katipunan',
                'latitude' => '14.6400000',
                'longitude' => '121.0700000',
                'photos' => [UploadedFile::fake()->create('payload.php', 20, 'text/plain')],
            ]);

        $response->assertRedirect(route('landlord.listings.create'));
        $response->assertSessionHasErrors('photos.0');
        $this->assertDatabaseMissing('listings', ['title' => 'Quiet Katipunan Home']);
        Storage::disk('public')->assertEmpty();
    }

    public function test_landlord_listing_form_includes_an_interactive_map_pin_picker(): void
    {
        $landlord = User::factory()->create(['role' => 'landlord']);

        $this->actingAs($landlord)
            ->get(route('landlord.listings.create'))
            ->assertOk()
            ->assertSee('data-map-picker', false)
            ->assertSeeText('Tap the map or drag the pin to mark where your place is.');
    }

    public function test_landlord_uploads_a_safe_equirectangular_tour_image(): void
    {
        Storage::fake('public');
        $landlord = User::factory()->create(['role' => 'landlord']);

        $response = $this->actingAs($landlord)->post(route('landlord.listings.store'), [
            'title' => 'Panorama-ready home',
            'description' => 'A calm place near campus.',
            'address' => '12 Sample Street',
            'neighborhood' => 'Katipunan',
            'latitude' => '14.6400000',
            'longitude' => '121.0700000',
            'tour_image' => UploadedFile::fake()->image('room-tour.jpg', 200, 100),
        ]);

        $listing = Listing::where('title', 'Panorama-ready home')->firstOrFail();
        $tourPhoto = $listing->photos()->where('kind', 'panorama')->firstOrFail();

        $response->assertRedirect(route('landlord.listings.edit', $listing));
        $this->assertDatabaseHas('photos', ['id' => $tourPhoto->id, 'kind' => 'panorama']);
        Storage::disk('public')->assertExists($tourPhoto->path);

        $listing->update(['status' => 'approved']);
        $this->get(route('listings.show', $listing->slug))
            ->assertOk()
            ->assertSeeText('360° room tour')
            ->assertSee('data-panorama=', false)
            ->assertSeeText('Photo gallery');
    }

    public function test_landlord_replaces_an_existing_tour_without_leaving_the_old_file(): void
    {
        Storage::fake('public');
        $landlord = User::factory()->create(['role' => 'landlord']);
        $listing = Listing::factory()->for($landlord, 'landlord')->create();
        $oldPath = UploadedFile::fake()
            ->image('old-tour.jpg', 200, 100)
            ->storePublicly("listings/{$listing->id}", 'public');
        $listing->photos()->create([
            'path' => $oldPath,
            'kind' => 'panorama',
            'alt_text' => $listing->title,
        ]);

        $response = $this->actingAs($landlord)->put(route('landlord.listings.update', $listing), [
            'title' => 'Updated panorama home',
            'description' => 'A calm place near campus.',
            'address' => '12 Sample Street',
            'neighborhood' => 'Katipunan',
            'latitude' => '14.6400000',
            'longitude' => '121.0700000',
            'tour_image' => UploadedFile::fake()->image('new-tour.jpg', 200, 100),
        ]);

        $tourPhoto = $listing->tourPhoto()->firstOrFail();
        $response->assertRedirect(route('landlord.listings.edit', $listing));
        $this->assertSame(1, $listing->photos()->where('kind', 'panorama')->count());
        $this->assertNotSame($oldPath, $tourPhoto->path);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($tourPhoto->path);
    }

    public function test_landlord_cannot_upload_a_non_image_as_a_tour(): void
    {
        Storage::fake('public');
        $landlord = User::factory()->create(['role' => 'landlord']);

        $response = $this->actingAs($landlord)
            ->from(route('landlord.listings.create'))
            ->post(route('landlord.listings.store'), [
                'title' => 'Invalid tour home',
                'description' => 'A calm place near campus.',
                'address' => '12 Sample Street',
                'neighborhood' => 'Katipunan',
                'latitude' => '14.6400000',
                'longitude' => '121.0700000',
                'tour_image' => UploadedFile::fake()->create('tour.jpg', 20, 'text/plain'),
            ]);

        $response->assertRedirect(route('landlord.listings.create'));
        $response->assertSessionHasErrors('tour_image');
        $this->assertDatabaseMissing('listings', ['title' => 'Invalid tour home']);
        Storage::disk('public')->assertEmpty();
    }

    public function test_landlord_cannot_upload_a_tour_image_with_the_wrong_aspect_ratio(): void
    {
        Storage::fake('public');
        $landlord = User::factory()->create(['role' => 'landlord']);

        $response = $this->actingAs($landlord)
            ->from(route('landlord.listings.create'))
            ->post(route('landlord.listings.store'), [
                'title' => 'Square tour home',
                'description' => 'A calm place near campus.',
                'address' => '12 Sample Street',
                'neighborhood' => 'Katipunan',
                'latitude' => '14.6400000',
                'longitude' => '121.0700000',
                'tour_image' => UploadedFile::fake()->image('square-tour.jpg', 200, 200),
            ]);

        $response->assertRedirect(route('landlord.listings.create'));
        $response->assertSessionHasErrors('tour_image');
        $this->assertDatabaseMissing('listings', ['title' => 'Square tour home']);
        Storage::disk('public')->assertEmpty();
    }

    public function test_landlord_cannot_upload_an_image_with_an_unapproved_extension(): void
    {
        Storage::fake('public');
        $landlord = User::factory()->create(['role' => 'landlord']);

        $response = $this->actingAs($landlord)
            ->from(route('landlord.listings.create'))
            ->post(route('landlord.listings.store'), [
                'title' => 'Quiet Katipunan Home',
                'description' => 'A calm place near campus.',
                'address' => '12 Sample Street',
                'neighborhood' => 'Katipunan',
                'latitude' => '14.6400000',
                'longitude' => '121.0700000',
                'photos' => [UploadedFile::fake()->image('payload.php')],
            ]);

        $response->assertRedirect(route('landlord.listings.create'));
        $response->assertSessionHasErrors('photos.0');
        $this->assertDatabaseMissing('listings', ['title' => 'Quiet Katipunan Home']);
        Storage::disk('public')->assertEmpty();
    }

    public function test_tenant_cannot_create_a_listing(): void
    {
        $tenant = User::factory()->create(['role' => 'tenant']);

        $this->actingAs($tenant)
            ->post(route('landlord.listings.store'), [])
            ->assertForbidden();

        $this->assertDatabaseCount('listings', 0);
    }

    public function test_guest_is_redirected_to_login_from_landlord_listing_routes(): void
    {
        $this->get(route('landlord.listings.index'))->assertRedirect(route('login'));
    }

    public function test_landlord_cannot_edit_another_landlords_listing(): void
    {
        $owner = User::factory()->create(['role' => 'landlord']);
        $otherLandlord = User::factory()->create(['role' => 'landlord']);
        $listing = Listing::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($otherLandlord)
            ->get(route('landlord.listings.edit', $listing))
            ->assertForbidden();
    }

    public function test_landlord_cannot_manage_a_room_through_another_listings_url(): void
    {
        $owner = User::factory()->create(['role' => 'landlord']);
        $firstListing = Listing::factory()->create(['user_id' => $owner->id]);
        $secondListing = Listing::factory()->create(['user_id' => $owner->id]);
        $room = Room::factory()->for($firstListing)->create();

        $this->actingAs($owner)
            ->get(route('landlord.listings.rooms.edit', [$secondListing, $room]))
            ->assertNotFound();
    }

    public function test_landlord_adds_a_room_with_valid_rent_and_availability(): void
    {
        $landlord = User::factory()->create(['role' => 'landlord']);
        $listing = Listing::factory()->create(['user_id' => $landlord->id]);

        $response = $this->actingAs($landlord)->post(route('landlord.listings.rooms.store', $listing), [
            'name' => 'Sunny private room',
            'room_type' => 'private',
            'monthly_rent' => 6500,
            'deposit' => 6500,
            'gender_policy' => 'any',
            'curfew' => null,
            'is_available' => '1',
            'available_from' => null,
            'capacity' => 1,
        ]);

        $room = $listing->rooms()->where('name', 'Sunny private room')->firstOrFail();
        $response->assertRedirect(route('landlord.listings.edit', $listing));
        $this->assertDatabaseHas('rooms', [
            'id' => $room->id,
            'monthly_rent' => 6500,
            'is_available' => true,
        ]);
    }

    public function test_room_changes_keep_an_approved_listing_public(): void
    {
        $landlord = User::factory()->create(['role' => 'landlord']);
        $listing = Listing::factory()->create(['user_id' => $landlord->id, 'status' => 'approved']);
        $room = Room::factory()->for($listing)->create();

        $response = $this->actingAs($landlord)->put(
            route('landlord.listings.rooms.update', [$listing, $room]),
            [
                'name' => 'Updated room',
                'room_type' => 'private',
                'monthly_rent' => 7200,
                'deposit' => 7200,
                'gender_policy' => 'any',
                'curfew' => null,
                'is_available' => '0',
                'available_from' => null,
                'capacity' => 1,
            ],
        );

        $response->assertRedirect(route('landlord.listings.edit', $listing));
        $this->assertDatabaseHas('rooms', ['id' => $room->id, 'name' => 'Updated room', 'monthly_rent' => 7200, 'is_available' => false]);
        $this->assertSame('approved', $listing->fresh()->status);
        $this->assertNotNull($listing->fresh()->approved_at);
    }

    public function test_admin_approval_requires_room_details_and_approves_pending_listings(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $listing = Listing::factory()->create(['status' => 'pending', 'approved_at' => null]);

        $this->actingAs($admin)
            ->post(route('admin.listings.approve', $listing))
            ->assertConflict();

        $this->assertDatabaseHas('listings', ['id' => $listing->id, 'status' => 'pending']);

        Room::factory()->for($listing)->create();

        $this->post(route('admin.listings.approve', $listing))
            ->assertRedirect(route('admin.listings.index'));

        $this->assertDatabaseHas('listings', [
            'id' => $listing->id,
            'status' => 'approved',
            'rejection_reason' => null,
        ]);
        $this->assertNotNull($listing->fresh()->approved_at);
    }

    public function test_admin_rejects_a_pending_listing_with_actionable_feedback(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $listing = Listing::factory()->create(['status' => 'pending']);

        $response = $this->actingAs($admin)->post(route('admin.listings.reject', $listing), [
            'rejection_reason' => 'Please add clear details about the shared facilities.',
        ]);

        $response->assertRedirect(route('admin.listings.index'));
        $this->assertDatabaseHas('listings', [
            'id' => $listing->id,
            'status' => 'rejected',
            'rejection_reason' => 'Please add clear details about the shared facilities.',
        ]);
    }

    public function test_admin_must_provide_feedback_to_reject_a_pending_listing(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $listing = Listing::factory()->create(['status' => 'pending']);

        $response = $this->actingAs($admin)
            ->from(route('admin.listings.index'))
            ->post(route('admin.listings.reject', $listing), ['rejection_reason' => '']);

        $response->assertRedirect(route('admin.listings.index'));
        $response->assertSessionHasErrors('rejection_reason');
        $this->assertDatabaseHas('listings', ['id' => $listing->id, 'status' => 'pending']);
    }

    public function test_tenant_cannot_access_the_admin_approval_queue(): void
    {
        $tenant = User::factory()->create(['role' => 'tenant']);

        $this->actingAs($tenant)
            ->get(route('admin.listings.index'))
            ->assertForbidden();
    }

    public function test_listing_policy_allows_only_landlords_to_create_and_owners_to_manage(): void
    {
        $owner = User::factory()->create(['role' => 'landlord']);
        $otherLandlord = User::factory()->create(['role' => 'landlord']);
        $tenant = User::factory()->create(['role' => 'tenant']);
        $admin = User::factory()->create(['role' => 'admin']);
        $listing = Listing::factory()->create(['user_id' => $owner->id]);

        $this->assertTrue(Gate::forUser($owner)->allows('create', Listing::class));
        $this->assertFalse(Gate::forUser($tenant)->allows('create', Listing::class));
        $this->assertTrue(Gate::forUser($owner)->allows('viewAny', Listing::class));
        $this->assertTrue(Gate::forUser($admin)->allows('viewAny', Listing::class));
        $this->assertFalse(Gate::forUser($tenant)->allows('viewAny', Listing::class));
        $this->assertTrue(Gate::forUser($owner)->allows('update', $listing));
        $this->assertFalse(Gate::forUser($otherLandlord)->allows('update', $listing));
        $this->assertFalse(Gate::forUser($admin)->allows('update', $listing));
        $this->assertTrue(Gate::forUser($admin)->allows('view', $listing));
        $this->assertFalse(Gate::forUser($otherLandlord)->allows('view', $listing));
        $this->assertTrue(Gate::forUser($owner)->allows('delete', $listing));
        $this->assertFalse(Gate::forUser($tenant)->allows('delete', $listing));
    }

    public function test_landlord_removes_a_photo_from_their_listing(): void
    {
        Storage::fake('public');
        $landlord = User::factory()->create(['role' => 'landlord']);
        $listing = Listing::factory()->create(['user_id' => $landlord->id]);
        $path = UploadedFile::fake()->image('room.jpg')->storePublicly("listings/{$listing->id}", 'public');
        $photo = $listing->photos()->create(['path' => $path, 'kind' => 'image', 'is_cover' => true]);
        $nextCoverPath = UploadedFile::fake()->image('room-2.jpg')->storePublicly("listings/{$listing->id}", 'public');
        $nextCover = $listing->photos()->create(['path' => $nextCoverPath, 'kind' => 'image']);

        $response = $this->actingAs($landlord)->delete(
            route('landlord.listings.photos.destroy', [$listing, $photo]),
        );

        $response->assertRedirect(route('landlord.listings.edit', $listing));
        $this->assertDatabaseMissing('photos', ['id' => $photo->id]);
        $this->assertDatabaseHas('photos', ['id' => $nextCover->id, 'is_cover' => true]);
        $this->assertDatabaseHas('listings', ['id' => $listing->id, 'status' => 'pending']);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_removing_the_last_room_sends_an_approved_listing_back_for_review(): void
    {
        $listing = Listing::factory()->create(['status' => 'approved']);
        $room = Room::factory()->for($listing)->create();

        $response = $this->actingAs($listing->landlord)->delete(
            route('landlord.listings.rooms.destroy', [$listing, $room]),
        );

        $response->assertRedirect(route('landlord.listings.edit', $listing));
        $this->assertModelMissing($room);
        $this->assertDatabaseHas('listings', ['id' => $listing->id, 'status' => 'pending', 'approved_at' => null]);
    }

    public function test_adding_a_room_to_a_rejected_listing_resubmits_it_for_review(): void
    {
        $listing = Listing::factory()->create([
            'status' => 'rejected',
            'approved_at' => null,
            'rejection_reason' => 'Please add a room.',
        ]);

        $this->actingAs($listing->landlord)->post(route('landlord.listings.rooms.store', $listing), [
            'name' => 'New room',
            'room_type' => 'private',
            'monthly_rent' => 5000,
            'deposit' => 0,
            'gender_policy' => 'any',
            'is_available' => '1',
            'capacity' => 1,
        ])->assertRedirect(route('landlord.listings.edit', $listing));

        $this->assertDatabaseHas('listings', ['id' => $listing->id, 'status' => 'pending', 'rejection_reason' => null]);
    }

    public function test_new_listing_with_selected_utilities_matches_the_utility_filter(): void
    {
        $landlord = User::factory()->create(['role' => 'landlord']);
        $water = Amenity::create(['name' => 'Water', 'slug' => 'water', 'category' => 'utility']);

        $this->actingAs($landlord)
            ->get(route('landlord.listings.create'))
            ->assertOk()
            ->assertSee('name="amenities[]"', false)
            ->assertSeeText('Water');
        $this->post(route('landlord.listings.store'), $this->listingPayload([
            'title' => 'Home with water',
            'amenities' => [$water->id],
        ]))->assertSessionHasNoErrors();

        $listing = Listing::where('title', 'Home with water')->firstOrFail();
        $listing->update(['status' => 'approved']);
        Room::factory()->for($listing)->create();
        $this->get(route('listings.search', ['utilities' => ['water']]))
            ->assertOk()
            ->assertSeeText('Home with water');
    }

    public function test_landlord_cannot_select_an_unknown_amenity(): void
    {
        $landlord = User::factory()->create(['role' => 'landlord']);

        $this->actingAs($landlord)
            ->post(route('landlord.listings.store'), $this->listingPayload(['amenities' => [999]]))
            ->assertSessionHasErrors('amenities.0');

        $this->assertDatabaseCount('listings', 0);
    }

    public function test_changing_only_amenities_keeps_an_approved_listing_public(): void
    {
        $listing = Listing::factory()->create([...$this->listingPayload(), 'status' => 'approved']);
        $water = Amenity::create(['name' => 'Water', 'slug' => 'water', 'category' => 'utility']);
        $wifi = Amenity::create(['name' => 'Wi-Fi', 'slug' => 'wi-fi', 'category' => 'utility']);
        $listing->amenities()->attach($water);

        $this->actingAs($listing->landlord)
            ->put(route('landlord.listings.update', $listing), $this->listingPayload(['amenities' => [$wifi->id]]))
            ->assertRedirect(route('landlord.listings.edit', $listing))
            ->assertSessionHas('status', 'Changes saved.');

        $this->assertSame([$wifi->id], $listing->amenities()->pluck('amenities.id')->all());
        $this->assertSame('approved', $listing->fresh()->status);
    }

    /**
     * @param  array<string, string>  $changes
     */
    #[DataProvider('majorListingChanges')]
    public function test_major_changes_send_an_approved_listing_back_for_review(array $changes): void
    {
        $listing = Listing::factory()->create([...$this->listingPayload(), 'status' => 'approved']);

        $this->actingAs($listing->landlord)
            ->put(route('landlord.listings.update', $listing), $this->listingPayload($changes))
            ->assertRedirect(route('landlord.listings.edit', $listing));

        $this->assertDatabaseHas('listings', [
            'id' => $listing->id,
            'status' => 'pending',
            'approved_at' => null,
            ...$changes,
        ]);
    }

    /**
     * @return array<string, array{array<string, string>}>
     */
    public static function majorListingChanges(): array
    {
        return [
            'title' => [['title' => 'A different name']],
            'description' => [['description' => 'A different description.']],
            'address' => [['address' => '99 Another Street']],
            'neighborhood' => [['neighborhood' => 'Cubao']],
        ];
    }

    #[TestWith(['photos'])]
    #[TestWith(['tour_image'])]
    public function test_new_images_send_an_approved_listing_back_for_review(string $field): void
    {
        Storage::fake('public');
        $listing = Listing::factory()->create([...$this->listingPayload(), 'status' => 'approved']);
        $image = UploadedFile::fake()->image('image.jpg', 200, 100);

        $this->actingAs($listing->landlord)
            ->put(route('landlord.listings.update', $listing), $this->listingPayload([
                $field => $field === 'photos' ? [$image] : $image,
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('photos', 1);
        $this->assertSame('pending', $listing->fresh()->status);
    }

    public function test_uploads_over_the_combined_size_limit_are_rejected(): void
    {
        Storage::fake('public');
        $landlord = User::factory()->create(['role' => 'landlord']);
        $photos = array_map(
            fn (int $number): UploadedFile => UploadedFile::fake()->image("room-{$number}.jpg")->size(5000),
            range(1, 4),
        );

        $this->actingAs($landlord)
            ->post(route('landlord.listings.store'), $this->listingPayload([
                'photos' => $photos,
                'tour_image' => UploadedFile::fake()->image('tour.jpg', 200, 100)->size(20000),
            ]))
            ->assertSessionHasErrors([
                'photos' => 'Photos and the 360° image can total up to 35 MB per save. Upload fewer files, then add the rest in another save.',
            ]);

        $this->assertDatabaseCount('listings', 0);
        Storage::disk('public')->assertEmpty();
    }

    public function test_request_larger_than_the_server_limit_shows_a_helpful_page(): void
    {
        $this->call('POST', route('landlord.listings.store'), server: ['CONTENT_LENGTH' => PHP_INT_MAX])
            ->assertStatus(413)
            ->assertSeeText('Upload too large');
    }

    public function test_removing_the_cover_never_makes_the_tour_image_the_cover(): void
    {
        Storage::fake('public');
        $listing = Listing::factory()->create();
        $tour = $listing->photos()->create(['path' => 'tour.jpg', 'kind' => 'panorama']);
        $cover = $listing->photos()->create(['path' => 'cover.jpg', 'kind' => 'image', 'is_cover' => true]);
        $nextPhoto = $listing->photos()->create(['path' => 'next.jpg', 'kind' => 'image']);

        $this->actingAs($listing->landlord)
            ->delete(route('landlord.listings.photos.destroy', [$listing, $cover]))
            ->assertRedirect(route('landlord.listings.edit', $listing));

        $this->assertFalse($tour->fresh()->is_cover);
        $this->assertTrue($nextPhoto->fresh()->is_cover);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function listingPayload(array $overrides = []): array
    {
        return [
            'title' => 'Quiet Katipunan Home',
            'description' => 'A calm place near campus.',
            'address' => '12 Sample Street',
            'neighborhood' => 'Katipunan',
            'latitude' => '14.64',
            'longitude' => '121.07',
            ...$overrides,
        ];
    }
}
