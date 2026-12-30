<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\Photo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhotoOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_landlord_can_reorder_photos_and_the_first_one_is_always_the_cover(): void
    {
        $listing = $this->listingWithPhotos(['a', 'b', 'c', 'd']);
        $this->actingAs($listing->landlord);

        $this->move($listing, 'c', 'cover');
        $this->assertSame(['c', 'a', 'b', 'd'], $this->order($listing));
        $this->move($listing, 'a', 'later');
        $this->assertSame(['c', 'b', 'a', 'd'], $this->order($listing));
        $this->move($listing, 'b', 'earlier');
        $this->assertSame(['b', 'c', 'a', 'd'], $this->order($listing));
        $this->move($listing, 'b', 'earlier');
        $this->move($listing, 'd', 'later');
        $this->assertSame(['b', 'c', 'a', 'd'], $this->order($listing));

        $this->assertSame('approved', $listing->fresh()->status);
        $this->get(route('listings.show', $listing->slug))->assertSeeInOrder(['photo-b.webp', 'photo-c.webp', 'photo-a.webp', 'photo-d.webp']);
    }

    public function test_new_photos_go_last_and_the_next_photo_becomes_cover_after_a_removal(): void
    {
        Storage::fake('public');
        $listing = $this->listingWithPhotos(['a', 'b']);
        $this->actingAs($listing->landlord);
        $this->move($listing, 'b', 'cover');

        $this->put(route('landlord.listings.update', $listing), [
            ...$listing->only(['title', 'description', 'address', 'neighborhood', 'latitude', 'longitude']),
            'photos' => [UploadedFile::fake()->image('new.jpg')],
        ])->assertSessionHasNoErrors();
        $this->assertSame(['b', 'a'], array_slice($this->order($listing), 0, 2));
        $this->assertCount(3, $this->order($listing));

        $this->delete(route('landlord.listings.photos.destroy', [$listing, $this->photo($listing, 'b')]));
        $this->assertTrue($this->photo($listing, 'a')->is_cover);
    }

    public function test_only_the_owner_can_reorder_and_only_ordinary_photos_of_that_listing(): void
    {
        $listing = $this->listingWithPhotos(['a', 'b']);
        $other = $this->listingWithPhotos(['x']);
        $tour = $listing->photos()->create(['path' => 'tour.webp', 'kind' => 'panorama']);
        $url = route('landlord.listings.photos.update', [$listing, $this->photo($listing, 'b')]);

        $this->actingAs($other->landlord)->patch($url, ['move' => 'cover'])->assertForbidden();
        $this->actingAs($listing->landlord)->patch($url, ['move' => 'sideways'])->assertSessionHasErrors('move');
        $this->patch(route('landlord.listings.photos.update', [$listing, $tour]), ['move' => 'cover'])->assertNotFound();
        $this->patch(route('landlord.listings.photos.update', [$listing, $this->photo($other, 'x')]), ['move' => 'cover'])->assertNotFound();

        $this->assertSame(['a', 'b'], $this->order($listing));
    }

    /**
     * @param  list<string>  $names
     */
    private function listingWithPhotos(array $names): Listing
    {
        $listing = Listing::factory()->create();
        foreach ($names as $index => $name) {
            $listing->photos()->create(['path' => "photo-{$name}.webp", 'kind' => 'image', 'is_cover' => $index === 0]);
        }

        return $listing;
    }

    private function photo(Listing $listing, string $name): Photo
    {
        return $listing->photos()->where('path', "photo-{$name}.webp")->sole();
    }

    private function move(Listing $listing, string $name, string $move): void
    {
        $this->patch(route('landlord.listings.photos.update', [$listing, $this->photo($listing, $name)]), ['move' => $move])
            ->assertRedirect(route('landlord.listings.edit', $listing).'#listing-photos')
            ->assertSessionHasNoErrors();
    }

    /**
     * @return list<string>
     */
    private function order(Listing $listing): array
    {
        $photos = $listing->photos()->where('kind', 'image')->get();
        $this->assertSame([$photos->first()->id], $photos->where('is_cover', true)->pluck('id')->all());

        return $photos->map(fn (Photo $photo): string => str_replace(['photo-', '.webp'], '', $photo->path))->all();
    }
}
