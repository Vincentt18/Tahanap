<?php

namespace App\Models;

use Database\Factories\ListingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

#[Fillable([
    'user_id',
    'title',
    'slug',
    'description',
    'address',
    'neighborhood',
    'latitude',
    'longitude',
    'status',
    'rejection_reason',
    'is_featured',
    'approved_at',
    'view_count',
    'availability_confirmed_at',
    'availability_reminded_at',
    'paused_at',
])]
class Listing extends Model
{
    /** @use HasFactory<ListingFactory> */
    use HasFactory;

    /**
     * Combined upload limit per save; keep it below PHP's post_max_size.
     */
    public const int MAX_UPLOAD_MEGABYTES = 35;

    public const int MAX_PHOTOS = 20;

    public const int MAX_FEATURED = 3;

    public const int MAX_CARD_PHOTOS = 5;

    /**
     * Days before a landlord is asked if a listing is still available.
     */
    public const int AVAILABILITY_CHECK_DAYS = 30;

    /**
     * Days a landlord has to answer before the listing is hidden.
     */
    public const int AVAILABILITY_ANSWER_DAYS = 14;

    /**
     * Listings everyone can see: approved, not hidden, and from an active landlord.
     *
     * @param  Builder<Listing>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('listings.status', 'approved')
            ->whereNull('listings.paused_at')
            ->whereHas('landlord', fn (Builder $landlordQuery) => $landlordQuery->where('role', 'landlord')->whereNull('suspended_at'));
    }

    public function isPublished(): bool
    {
        return $this->status === 'approved'
            && $this->paused_at === null
            && $this->landlord->isActiveLandlord();
    }

    /**
     * Listings waiting for an admin, without those of people who are no longer landlords.
     *
     * @param  Builder<Listing>  $query
     */
    #[Scope]
    protected function awaitingReview(Builder $query): void
    {
        $query->where('listings.status', 'pending')
            ->whereHas('landlord', fn (Builder $landlordQuery) => $landlordQuery->where('role', 'landlord'));
    }

    /**
     * Beds left in the loaded shared rooms that are open for rent.
     */
    public function freeBedCount(): int
    {
        return (int) $this->rooms->filter(fn (Room $room): bool => $room->isAvailable())->sum(fn (Room $room): int => $room->freeBeds() ?? 0);
    }

    /**
     * The first day a loaded room opens, or null when a room is free now or no date is known.
     */
    public function nextOpening(): ?Carbon
    {
        if ($this->rooms->contains(fn (Room $room): bool => $room->isAvailable())) {
            return null;
        }

        return $this->rooms->map(fn (Room $room): ?Carbon => $room->opensOn())->filter()->min();
    }

    public function answerAvailability(bool $isAvailable): void
    {
        $this->update([
            'availability_confirmed_at' => now(),
            'availability_reminded_at' => null,
            'paused_at' => $isAvailable ? null : now(),
        ]);
    }

    public function reject(string $reason): void
    {
        $this->update([
            'status' => 'rejected',
            'is_featured' => false,
            'approved_at' => null,
            'rejection_reason' => $reason,
        ]);
    }

    public function requestReview(): void
    {
        $this->update([
            'status' => 'pending',
            'approved_at' => null,
            'rejection_reason' => null,
        ]);
    }

    protected static function booted(): void
    {
        static::updated(function (Listing $listing): void {
            if ($listing->wasChanged(['latitude', 'longitude'])) {
                $listing->walkingRoutes()->detach();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'is_featured' => 'boolean',
            'approved_at' => 'datetime',
            'availability_confirmed_at' => 'datetime',
            'availability_reminded_at' => 'datetime',
            'paused_at' => 'datetime',
        ];
    }

    public function landlord(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function visitingHours(): HasMany
    {
        return $this->hasMany(VisitingHour::class)->orderBy('weekday');
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(Amenity::class, 'listing_amenity')->withTimestamps();
    }

    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class)->orderBy('sort_order')->orderBy('id');
    }

    public function coverPhoto(): HasOne
    {
        return $this->hasOne(Photo::class)->where('is_cover', true);
    }

    /**
     * The photos a listing card shows, with the cover first.
     */
    public function cardPhotos(): HasMany
    {
        return $this->hasMany(Photo::class)
            ->where('kind', 'image')
            ->orderByDesc('is_cover')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->limit(self::MAX_CARD_PHOTOS);
    }

    public function tourPhoto(): HasOne
    {
        return $this->hasOne(Photo::class)->where('kind', 'panorama');
    }

    /**
     * Places with a known walking distance to this listing.
     */
    public function walkingRoutes(): BelongsToMany
    {
        return $this->belongsToMany(ReferencePoint::class, 'walking_routes')->withPivot('meters');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(ListingReport::class);
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class);
    }

    public function moveIns(): HasMany
    {
        return $this->hasMany(MoveIn::class);
    }

    public function visitRequests(): HasMany
    {
        return $this->hasMany(VisitRequest::class);
    }
}
