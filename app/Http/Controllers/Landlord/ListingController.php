<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreListingRequest;
use App\Http\Requests\UpdateListingRequest;
use App\Models\Amenity;
use App\Models\Listing;
use App\Services\ListingPhotoStorage;
use App\Services\VisitCancellation;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ListingController extends Controller
{
    public function __construct(private ListingPhotoStorage $photoStorage) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Listing::class);

        return view('landlord.listings.index', [
            'listings' => $request->user()->listings()
                ->with(['landlord:id,role,suspended_at', 'coverPhoto', 'rooms'])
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
                'coverPhoto',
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

    public function destroy(Listing $listing, VisitCancellation $visitCancellation): RedirectResponse
    {
        Gate::authorize('delete', $listing);

        DB::transaction(function () use ($listing, $visitCancellation): void {
            $visitCancellation->cancelForListing($listing);
            $listing->delete();
        });
        $this->photoStorage->deleteAllFor($listing->id);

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
        $lastPosition = (int) $listing->photos()->max('sort_order');

        foreach ($photos as $photo) {
            $listing->photos()->create([
                ...$this->photoStorage->store($photo, $listing),
                'alt_text' => $listing->title,
                'kind' => 'image',
                'sort_order' => ++$lastPosition,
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

        $paths = $this->photoStorage->store($tourImage, $listing, ListingPhotoStorage::PANORAMA_MAX_SIDE);
        $tourPhoto = $listing->tourPhoto()->first();

        if ($tourPhoto === null) {
            $listing->tourPhoto()->create([
                ...$paths,
                'alt_text' => $listing->title,
                'kind' => 'panorama',
                'is_cover' => false,
            ]);

            return;
        }

        $oldPaths = [$tourPhoto->path, $tourPhoto->thumbnail_path];
        $tourPhoto->update([...$paths, 'alt_text' => $listing->title]);
        $this->photoStorage->deleteFiles($oldPaths);
    }
}
