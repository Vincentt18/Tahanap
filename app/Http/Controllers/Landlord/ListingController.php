<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreListingRequest;
use App\Http\Requests\UpdateListingRequest;
use App\Models\Amenity;
use App\Models\Listing;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class ListingController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Listing::class);

        return view('landlord.listings.index', [
            'listings' => $request->user()->listings()
                ->withCount(['rooms', 'photos'])
                ->latest()
                ->paginate(10),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Listing::class);

        return view('landlord.listings.create', [
            'amenities' => $this->amenities(),
        ]);
    }

    public function store(StoreListingRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $listing = $request->user()->listings()->create([
            'title' => $validated['title'],
            'slug' => Str::slug($validated['title']).'-'.Str::lower(Str::random(8)),
            'description' => $validated['description'],
            'address' => $validated['address'],
            'neighborhood' => $validated['neighborhood'],
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'status' => 'pending',
        ]);

        $listing->amenities()->sync($validated['amenities'] ?? []);
        $this->storePhotos($listing, $validated['photos'] ?? []);
        $this->storeTourPhoto($listing, $validated['tour_image'] ?? null);

        return redirect()
            ->route('landlord.listings.edit', $listing)
            ->with('status', 'Listing saved and sent for admin review.');
    }

    public function edit(Listing $listing): View
    {
        Gate::authorize('update', $listing);

        return view('landlord.listings.edit', [
            'amenities' => $this->amenities(),
            'listing' => $listing->load([
                'amenities',
                'photos',
                'tourPhoto',
                'rooms' => fn ($query) => $query->orderBy('name'),
            ]),
        ]);
    }

    public function update(UpdateListingRequest $request, Listing $listing): RedirectResponse
    {
        $validated = $request->validated();
        $listing->fill([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'address' => $validated['address'],
            'neighborhood' => $validated['neighborhood'],
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
        ]);
        $needsReview = $listing->status !== 'approved'
            || $listing->isDirty()
            || $request->hasFile('photos')
            || $request->hasFile('tour_image');

        if ($needsReview) {
            $listing->requestReview();
        }

        $listing->amenities()->sync($validated['amenities'] ?? []);
        $this->storePhotos($listing, $validated['photos'] ?? []);
        $this->storeTourPhoto($listing, $validated['tour_image'] ?? null);

        return redirect()
            ->route('landlord.listings.edit', $listing)
            ->with('status', $needsReview ? 'Changes saved and sent for admin review.' : 'Changes saved.');
    }

    public function destroy(Listing $listing): RedirectResponse
    {
        Gate::authorize('delete', $listing);

        $photoPaths = $listing->photos()->pluck('path')->all();
        if ($photoPaths !== [] && ! Storage::disk('public')->delete($photoPaths)) {
            throw new RuntimeException('Listing photos could not be deleted.');
        }

        $listing->delete();

        return redirect()
            ->route('landlord.listings.index')
            ->with('status', 'Listing deleted.');
    }

    /**
     * @return Collection<int, Amenity>
     */
    private function amenities(): Collection
    {
        return Amenity::query()->orderByDesc('category')->orderBy('name')->get();
    }

    /**
     * @param  list<UploadedFile>  $photos
     */
    private function storePhotos(Listing $listing, array $photos): void
    {
        $hasCover = $listing->photos()->where('is_cover', true)->exists();

        foreach ($photos as $photo) {
            $path = $photo->storePublicly("listings/{$listing->id}", 'public');
            if (! is_string($path)) {
                throw new RuntimeException('A listing photo could not be stored.');
            }

            $listing->photos()->create([
                'path' => $path,
                'alt_text' => $listing->title,
                'kind' => 'image',
                'is_cover' => ! $hasCover,
            ]);
            $hasCover = true;
        }
    }

    private function storeTourPhoto(Listing $listing, ?UploadedFile $tourImage): void
    {
        if ($tourImage === null) {
            return;
        }

        $path = $tourImage->storePublicly("listings/{$listing->id}", 'public');
        if (! is_string($path)) {
            throw new RuntimeException('The listing tour image could not be stored.');
        }

        $tourPhoto = $listing->tourPhoto()->first();
        $oldPath = $tourPhoto?->path;
        if ($tourPhoto !== null) {
            $tourPhoto->update(['path' => $path, 'alt_text' => $listing->title]);
        } else {
            $listing->tourPhoto()->create([
                'path' => $path,
                'alt_text' => $listing->title,
                'kind' => 'panorama',
                'is_cover' => false,
            ]);
        }

        if ($oldPath !== null && ! Storage::disk('public')->delete($oldPath)) {
            throw new RuntimeException('The previous listing tour image could not be deleted.');
        }
    }
}
