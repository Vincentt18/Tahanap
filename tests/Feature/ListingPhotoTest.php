<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\Room;
use App\Services\ListingPhotoStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ListingPhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_uploaded_photos_are_resized_and_get_a_thumbnail(): void
    {
        Storage::fake('public');
        $listing = Listing::factory()->create();

        $paths = app(ListingPhotoStorage::class)->store(UploadedFile::fake()->image('room.jpg', 3200, 2400), $listing);

        $photoSize = getimagesize(Storage::disk('public')->path($paths['path']));
        $thumbnailSize = getimagesize(Storage::disk('public')->path($paths['thumbnail_path']));
        $this->assertSame([1600, 1200, 'image/webp'], [$photoSize[0], $photoSize[1], $photoSize['mime']]);
        $this->assertSame([800, 600, 'image/webp'], [$thumbnailSize[0], $thumbnailSize[1], $thumbnailSize['mime']]);
    }

    public function test_small_photos_are_not_enlarged_and_rotated_photos_are_upright(): void
    {
        Storage::fake('public');
        $listing = Listing::factory()->create();
        $photoStorage = app(ListingPhotoStorage::class);

        $small = $photoStorage->store(UploadedFile::fake()->image('small.png', 300, 200), $listing);
        $rotated = $photoStorage->store($this->sidewaysPhoto(), $listing);

        $this->assertSame([300, 200], array_slice(getimagesize(Storage::disk('public')->path($small['path'])), 0, 2));
        $rotatedPath = Storage::disk('public')->path($rotated['path']);
        $this->assertSame([200, 300], array_slice(getimagesize($rotatedPath), 0, 2));
        $topPixel = imagecolorsforindex($image = imagecreatefromwebp($rotatedPath), imagecolorat($image, 100, 20));
        $this->assertGreaterThan(200, $topPixel['red'], 'The left edge of the stored photo should become its top.');
    }

    public function test_search_cards_use_thumbnails_and_old_photos_still_display(): void
    {
        $listing = Listing::factory()->create();
        Room::factory()->for($listing)->create();
        $photo = $listing->photos()->create([
            'path' => 'listings/1/full.webp', 'thumbnail_path' => 'listings/1/thumb.webp', 'kind' => 'image', 'is_cover' => true,
        ]);

        $this->get(route('listings.search'))->assertSee('listings/1/thumb.webp')->assertDontSee('listings/1/full.webp');
        $photo->update(['thumbnail_path' => null]);
        $this->get(route('listings.search'))->assertSee('listings/1/full.webp');
    }

    public function test_listing_photos_open_in_full_with_next_and_previous_only_when_needed(): void
    {
        $listing = Listing::factory()->create();
        $url = route('listings.show', $listing->slug);
        $this->get($url)->assertOk()->assertDontSee('View full photo');
        $listing->photos()->create(['path' => 'listings/1/photo-1.webp', 'kind' => 'image', 'is_cover' => true]);

        $this->get($url)->assertOk()->assertSee('listings/1/photo-1.webp')->assertSee('View full photo')->assertDontSee('Next photo');

        foreach (range(2, 7) as $number) {
            $listing->photos()->create(['path' => "listings/1/photo-{$number}.webp", 'kind' => 'image', 'sort_order' => $number]);
        }
        $this->get($url)->assertSee('Next photo')->assertSee('Photo 7 of 7')->assertSee('listings/1/photo-7.webp')->assertSee('+2 photos');
    }

    public function test_search_cards_show_the_cover_first_and_stop_at_the_card_limit(): void
    {
        $listings = Listing::factory()->count(2)->create();
        foreach ($listings as $listing) {
            Room::factory()->for($listing)->create();
            foreach (range(1, 7) as $number) {
                $listing->photos()->create([
                    'path' => "listings/{$listing->id}/photo-{$number}.webp", 'kind' => 'image', 'sort_order' => $number, 'is_cover' => $number === 7,
                ]);
            }
        }

        $response = $this->get(route('listings.search'))->assertOk();

        foreach ($listings as $listing) {
            $response->assertSeeInOrder(["listings/{$listing->id}/photo-7.webp", "listings/{$listing->id}/photo-1.webp", "listings/{$listing->id}/photo-4.webp"])
                ->assertDontSee("listings/{$listing->id}/photo-5.webp");
        }
    }

    public function test_listing_cannot_have_more_than_the_maximum_number_of_photos(): void
    {
        Storage::fake('public');
        $listing = Listing::factory()->create();
        for ($index = 1; $index < Listing::MAX_PHOTOS; $index++) {
            $listing->photos()->create(['path' => "listings/{$index}.webp", 'kind' => 'image']);
        }
        $payload = $listing->only(['title', 'description', 'address', 'neighborhood', 'latitude', 'longitude']);
        $url = route('landlord.listings.update', $listing);

        $this->actingAs($listing->landlord)
            ->put($url, [...$payload, 'photos' => [UploadedFile::fake()->image('1.jpg'), UploadedFile::fake()->image('2.jpg')]])
            ->assertSessionHasErrors('photos');
        $this->put($url, [...$payload, 'photos' => [UploadedFile::fake()->image('1.jpg')]])->assertSessionHasNoErrors();
        $this->put($url, $payload)->assertSessionHasNoErrors();

        $this->assertSame(Listing::MAX_PHOTOS, $listing->photos()->count());
    }

    public function test_deleting_a_photo_removes_both_files(): void
    {
        Storage::fake('public');
        $listing = Listing::factory()->create();
        $paths = app(ListingPhotoStorage::class)->store(UploadedFile::fake()->image('room.jpg'), $listing);
        $photo = $listing->photos()->create([...$paths, 'kind' => 'image']);

        $this->actingAs($listing->landlord)->delete(route('landlord.listings.photos.destroy', [$listing, $photo]));

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_deleting_an_account_removes_only_its_own_photos(): void
    {
        Storage::fake('public');
        $listing = Listing::factory()->create();
        $otherListing = Listing::factory()->create();
        Storage::disk('public')->put("listings/{$listing->id}/room.webp", 'photo');
        Storage::disk('public')->put("listings/{$otherListing->id}/room.webp", 'photo');

        $this->actingAs($listing->landlord)->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertSessionHasNoErrors();

        $this->assertSame(["listings/{$otherListing->id}/room.webp"], Storage::disk('public')->allFiles());
        $this->assertModelMissing($listing);
    }

    /**
     * A 300x200 JPEG with a red left edge and an EXIF note to turn it 90 degrees clockwise.
     */
    private function sidewaysPhoto(): UploadedFile
    {
        $image = imagecreatetruecolor(300, 200);
        imagefilledrectangle($image, 0, 0, 60, 199, imagecolorallocate($image, 255, 0, 0));
        ob_start();
        imagejpeg($image, null, 95);
        $jpeg = (string) ob_get_clean();
        $exif = "Exif\0\0MM\0*\0\0\0\x08\0\x01\x01\x12\0\x03\0\0\0\x01\0\x06\0\0\0\0\0\0";
        $segment = "\xFF\xE1".pack('n', strlen($exif) + 2).$exif;

        return UploadedFile::fake()->createWithContent('sideways.jpg', substr($jpeg, 0, 2).$segment.substr($jpeg, 2));
    }
}
