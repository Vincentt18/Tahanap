<?php

namespace App\Models;

use Database\Factories\ListingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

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

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'is_featured' => 'boolean',
            'approved_at' => 'datetime',
        ];
    }

    public function landlord(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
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
        return $this->hasMany(Photo::class)->orderBy('sort_order');
    }

    public function tourPhoto(): HasOne
    {
        return $this->hasOne(Photo::class)->where('kind', 'panorama');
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

    public function visitRequests(): HasMany
    {
        return $this->hasMany(VisitRequest::class);
    }
}
