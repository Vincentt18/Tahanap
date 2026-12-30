<?php

namespace App\Models;

use Database\Factories\RoomFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'listing_id',
    'name',
    'room_type',
    'monthly_rent',
    'deposit',
    'monthly_utilities',
    'gender_policy',
    'curfew',
    'is_available',
    'available_from',
    'capacity',
])]
class Room extends Model
{
    /** @use HasFactory<RoomFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'monthly_rent' => 'integer',
            'deposit' => 'integer',
            'monthly_utilities' => 'integer',
            'is_available' => 'boolean',
            'available_from' => 'date',
        ];
    }

    /**
     * First month's rent, the deposit, and one month of utilities when known.
     */
    public function moveInCost(): int
    {
        return $this->monthly_rent + $this->deposit + ($this->monthly_utilities ?? 0);
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class);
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
