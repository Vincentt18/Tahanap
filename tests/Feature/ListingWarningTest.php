<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\Photo;
use App\Models\Room;
use App\Models\User;
use App\Services\ListingPhotoStorage;
use App\Services\ListingWarnings;
use GdImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ListingWarningTest extends TestCase
{
    use RefreshDatabase;

    public function test_rent_far_below_similar_rooms_nearby_is_a_warning(): void
    {
        $this->similarListings([3000, 4000, 5000]);
        $listing = $this->pendingListing(rent: 1999);

        $result = $this->check($listing);

        $this->assertSame(['Very low rent'], array_column($result['warnings'], 'title'));
        $this->assertStringContainsString('₱1,999', $result['warnings'][0]['text']);
        $this->assertStringContainsString('within 2 km usually cost about ₱4,000 (3 listings compared)', $result['warnings'][0]['text']);

        $listing->rooms()->update(['monthly_rent' => 2000]);
        $result = $this->check($listing);
        $this->assertSame([], $result['warnings']);
        $this->assertTrue($result['isRentCompared']);
    }

    public function test_rent_is_compared_only_with_enough_similar_public_rooms_of_other_landlords(): void
    {
        $this->similarListings([4000, 4000]);
        $listing = $this->pendingListing(rent: 600);
        $this->similarListings([4000], ['user_id' => $listing->user_id]);
        $this->similarListings([4000], ['status' => 'pending']);
        $this->similarListings([4000], roomType: 'shared');
        $this->similarListings([4000], ['latitude' => 14.9]);

        $this->assertSame(['warnings' => [], 'isRentCompared' => false], $this->check($listing));

        $this->similarListings([4000], ['latitude' => 14.64]);
        $this->assertStringContainsString('within 10 km', $this->check($listing)['warnings'][0]['text']);
    }

    public function test_photo_of_another_landlord_is_found_even_when_it_was_resized_and_compressed(): void
    {
        Storage::fake('public');
        $original = Listing::factory()->create(['title' => 'Real house', 'status' => 'rejected']);
        $this->addPhoto($original, $this->picture(1));
        $listing = $this->pendingListing();
        $this->addPhoto($listing, $this->compressedCopy($this->picture(1)));
        $this->addPhoto($listing, $this->picture(2));

        $warnings = $this->check($listing)['warnings'];

        $this->assertCount(1, $warnings);
        $this->assertTrue($original->is($warnings[0]['listing']));
        $this->assertCount(1, $warnings[0]['photoPairs']);
        $this->assertStringContainsString('1 photo looks the same', $warnings[0]['text']);
    }

    public function test_own_photos_different_photos_and_plain_photos_are_not_a_warning(): void
    {
        Storage::fake('public');
        $listing = $this->pendingListing();
        $ownOther = Listing::factory()->create(['user_id' => $listing->user_id]);
        $stranger = Listing::factory()->create();
        $plain = imagecreatetruecolor(400, 300);
        $this->addPhoto($listing, $this->picture(1));
        $this->addPhoto($listing, $plain);
        $this->addPhoto($ownOther, $this->picture(1));
        $this->addPhoto($stranger, $this->picture(2));
        $this->addPhoto($stranger, $plain);

        $this->assertSame([], $this->check($listing)['warnings']);
    }

    #[TestWith(['Pay the reservation fee via GCash before you can visit.'])]
    #[TestWith(['Deposit first, then I will send the address.'])]
    #[TestWith(['Before viewing, please send 1,000 to my number.'])]
    #[TestWith(['Magbayad muna ng 1,000 bago bumisita.'])]
    #[TestWith(['Kailangan ng deposito bago makita ang kuwarto.'])]
    #[TestWith(['Bayad po muna bago ibigay ang susi.'])]
    #[TestWith(['Sorry, no viewing for now.'])]
    public function test_text_that_asks_for_money_before_a_visit_is_a_warning(string $sentence): void
    {
        $listing = $this->pendingListing(['description' => "Clean and quiet place.\n{$sentence} Near the school."]);

        $warnings = $this->check($listing)['warnings'];

        $this->assertSame(['May ask for money before a visit'], array_column($warnings, 'title'));
        $this->assertStringContainsString($sentence, $warnings[0]['text']);
    }

    #[TestWith(['One month advance and one month deposit. Visitors are allowed until 9 PM.'])]
    #[TestWith(['Please visit the room before you pay anything.'])]
    #[TestWith(['Don’t pay any deposit before you visit.'])]
    #[TestWith(['Huwag magbayad bago bumisita.'])]
    #[TestWith(['No reservation fee and no viewing fee.'])]
    #[TestWith(['One month deposit, please text me before you visit.'])]
    #[TestWith(['Pay the reservation fee only after the visit.'])]
    #[TestWith(['Bisitahin muna ang kuwarto bago magbayad.'])]
    #[TestWith(['Walang bisita pagkatapos ng 10 PM. Free Wi-Fi with a city view.'])]
    public function test_normal_payment_terms_are_not_a_warning(string $description): void
    {
        $this->assertSame([], $this->check($this->pendingListing(['description' => $description]))['warnings']);
    }

    public function test_admin_sees_warnings_and_confirms_before_approving_but_can_still_approve(): void
    {
        Storage::fake('public');
        $this->addPhoto(Listing::factory()->create(['title' => 'Real house']), $this->picture(1));
        $listing = $this->pendingListing(['description' => 'Pay first <b>now</b>.']);
        $this->addPhoto($listing, $this->picture(1));
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->get(route('admin.listings.index'))->assertOk()
            ->assertSee('2 warning signs to check')
            ->assertSee('Real house')
            ->assertSee('Pay first <b>now</b>.')
            ->assertDontSee('<b>now</b>', false)
            ->assertSee('Approve it anyway?');
        $this->post(route('admin.listings.approve', $listing))->assertRedirect();

        $this->assertSame('approved', $listing->refresh()->status);
    }

    public function test_admin_sees_when_nothing_was_found_and_the_queue_works_when_empty(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.listings.index'))->assertOk()->assertSee('The approval queue is clear.');
        $this->pendingListing();

        $this->get(route('admin.listings.index'))->assertOk()
            ->assertSee('found no warning signs')
            ->assertSee('The rent was not compared')
            ->assertDontSee('Approve it anyway?');
    }

    public function test_landlord_never_sees_the_warnings(): void
    {
        $listing = $this->pendingListing(['description' => 'Pay first before viewing.']);

        $this->actingAs($listing->landlord)->get(route('listings.show', $listing->slug))->assertOk()->assertDontSee('warning sign');
        $this->get(route('landlord.listings.edit', $listing))->assertOk()->assertDontSee('warning sign');
        $this->get(route('admin.listings.index'))->assertForbidden();
    }

    public function test_room_edit_with_a_new_warning_sends_a_public_listing_back_to_an_admin(): void
    {
        $this->similarListings([4000, 4000, 4000]);
        $listing = $this->publicListing();
        $room = $listing->rooms()->sole();

        $this->actingAs($listing->landlord)
            ->put(route('landlord.listings.rooms.update', [$listing, $room]), $this->roomDetails(['monthly_rent' => 900]))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', fn (string $status): bool => str_contains($status, 'An admin needs to check'));

        $this->assertSame('pending', $listing->refresh()->status);
        $this->assertSame(900, $room->refresh()->monthly_rent);
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.listings.index'))->assertSee('Very low rent');
    }

    public function test_new_or_renamed_room_that_asks_for_money_first_needs_a_check(): void
    {
        $renamed = $this->publicListing();
        $this->actingAs($renamed->landlord)
            ->put(route('landlord.listings.rooms.update', [$renamed, $renamed->rooms()->sole()]), $this->roomDetails(['name' => 'Solo room, pay first']));
        $added = $this->publicListing();
        $this->actingAs($added->landlord)
            ->post(route('landlord.listings.rooms.store', $added), $this->roomDetails(['name' => 'Magbayad muna sa GCash']))
            ->assertSessionHas('status', fn (string $status): bool => str_contains($status, 'An admin needs to check'));

        $this->assertSame('pending', $renamed->refresh()->status);
        $this->assertSame('pending', $added->refresh()->status);
        $this->assertSame(2, $added->rooms()->count());
    }

    public function test_ordinary_room_edits_stay_public(): void
    {
        $this->similarListings([4000, 4000, 4000]);
        $listing = $this->publicListing();
        $this->actingAs($listing->landlord);

        $this->put(route('landlord.listings.rooms.update', [$listing, $listing->rooms()->sole()]), $this->roomDetails(['monthly_rent' => 3500, 'name' => 'Sunny room']))
            ->assertSessionHas('status', 'Room updated.');
        $this->post(route('landlord.listings.rooms.store', $listing), $this->roomDetails(['monthly_rent' => 2000]))
            ->assertSessionHas('status', 'Room added.');

        $this->assertSame('approved', $listing->refresh()->status);
        $this->assertNotNull($listing->approved_at);
    }

    public function test_warning_an_admin_already_accepted_needs_a_new_check_only_when_the_rent_drops_further(): void
    {
        $this->similarListings([4000, 4000, 4000]);
        $listing = $this->publicListing(rent: 1500);
        $room = $listing->rooms()->sole();
        $this->actingAs($listing->landlord);

        foreach ([1500, 1600] as $rent) {
            $this->put(route('landlord.listings.rooms.update', [$listing, $room]), $this->roomDetails(['monthly_rent' => $rent, 'name' => 'New name']));
            $this->assertSame('approved', $listing->refresh()->status);
        }

        $this->put(route('landlord.listings.rooms.update', [$listing, $room]), $this->roomDetails(['monthly_rent' => 1599]));
        $this->assertSame('pending', $listing->refresh()->status);
    }

    public function test_older_photos_are_prepared_once_even_when_their_file_is_missing(): void
    {
        Storage::fake('public');
        $listing = Listing::factory()->create();
        $photo = $this->addPhoto($listing, $this->picture(1));
        $expected = $photo->fingerprint;
        $photo->update(['fingerprint' => null]);
        $missing = $listing->photos()->create(['path' => 'listings/0/gone.webp', 'kind' => 'image']);

        $this->artisan('photos:fingerprint')->expectsOutput('Prepared 2 photos.')->assertSuccessful();
        $this->artisan('photos:fingerprint')->expectsOutput('Prepared 0 photos.')->assertSuccessful();

        $this->assertSame(64, strlen($expected));
        $this->assertSame(64, strlen((string) $photo->refresh()->fingerprint));
        $this->assertSame('', $missing->refresh()->fingerprint);
    }

    /**
     * @return array{warnings: list<array<string, mixed>>, isRentCompared: bool}
     */
    private function check(Listing $listing): array
    {
        return app(ListingWarnings::class)->for($listing->fresh(['rooms', 'photos']));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function pendingListing(array $attributes = [], int $rent = 4000): Listing
    {
        $listing = Listing::factory()->create(['status' => 'pending', 'description' => 'A quiet place.', 'latitude' => 14.6, 'longitude' => 121.0, ...$attributes]);
        Room::factory()->for($listing)->create(['room_type' => 'private', 'monthly_rent' => $rent]);

        return $listing;
    }

    private function publicListing(int $rent = 4000): Listing
    {
        return $this->pendingListing(['status' => 'approved'], $rent);
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function roomDetails(array $changes): array
    {
        return [
            'name' => 'Solo room', 'room_type' => 'private', 'monthly_rent' => 4000, 'deposit' => 1000,
            'gender_policy' => 'any', 'is_available' => '1', 'capacity' => 1, ...$changes,
        ];
    }

    /**
     * @param  list<int>  $rents
     * @param  array<string, mixed>  $attributes
     */
    private function similarListings(array $rents, array $attributes = [], string $roomType = 'private'): void
    {
        foreach ($rents as $rent) {
            $listing = Listing::factory()->create(['latitude' => 14.601, 'longitude' => 121.001, ...$attributes]);
            Room::factory()->for($listing)->create(['room_type' => $roomType, 'monthly_rent' => $rent]);
            Room::factory()->for($listing)->create(['room_type' => $roomType, 'monthly_rent' => $rent + 9000]);
        }
    }

    private function addPhoto(Listing $listing, GdImage $image): Photo
    {
        ob_start();
        imagejpeg($image, null, 90);
        $file = UploadedFile::fake()->createWithContent('room.jpg', (string) ob_get_clean());

        return $listing->photos()->create([...app(ListingPhotoStorage::class)->store($file, $listing), 'kind' => 'image']);
    }

    /**
     * A made-up picture of colored blocks. The same number always gives the same picture.
     */
    private function picture(int $number): GdImage
    {
        $image = imagecreatetruecolor(1000, 750);
        for ($block = 0; $block < 80; $block++) {
            $digits = hexdec(substr(md5("{$number}-{$block}"), 0, 12));
            $x = ($block % 10) * 100;
            $y = intdiv($block, 10) * 94;
            imagefilledrectangle($image, $x, $y, $x + 100, $y + 94, imagecolorallocate($image, $digits & 255, $digits >> 8 & 255, $digits >> 16 & 255));
        }

        return $image;
    }

    private function compressedCopy(GdImage $image): GdImage
    {
        ob_start();
        imagejpeg(imagescale($image, 500), null, 40);

        return imagecreatefromstring((string) ob_get_clean());
    }
}
