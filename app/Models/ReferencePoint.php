<?php

namespace App\Models;

use Database\Factories\ReferencePointFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name', 'slug', 'type', 'address', 'latitude', 'longitude', 'is_active'])]
class ReferencePoint extends Model
{
    /** @use HasFactory<ReferencePointFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::updated(function (ReferencePoint $referencePoint): void {
            if ($referencePoint->wasChanged(['latitude', 'longitude'])) {
                $referencePoint->walkingRoutes()->detach();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Listings with a known walking distance from this place.
     */
    public function walkingRoutes(): BelongsToMany
    {
        return $this->belongsToMany(Listing::class, 'walking_routes')->withPivot('meters');
    }
}
