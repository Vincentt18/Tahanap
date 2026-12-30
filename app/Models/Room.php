<?php

namespace App\Models;

use Database\Factories\RoomFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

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
    'occupied_beds',
])]
class Room extends Model
{
    /** @use HasFactory<RoomFactory> */
    use HasFactory;

    /**
     * How late a reminder may still be sent, for example after the server was off.
     */
    public const int OPENING_REMINDER_DAYS = 7;

    protected function casts(): array
    {
        return [
            'monthly_rent' => 'integer',
            'deposit' => 'integer',
            'monthly_utilities' => 'integer',
            'is_available' => 'boolean',
            'available_from' => 'date',
            'capacity' => 'integer',
            'occupied_beds' => 'integer',
        ];
    }

    /**
     * Rooms a tenant can move into now: open for rent and not full.
     *
     * @param  Builder<Room>  $query
     */
    #[Scope]
    protected function available(Builder $query): void
    {
        $query->where('rooms.is_available', true)
            ->whereColumn('rooms.occupied_beds', '<', 'rooms.capacity');
    }

    /**
     * Rooms with an opening date in the future.
     *
     * @param  Builder<Room>  $query
     */
    #[Scope]
    protected function openingSoon(Builder $query): void
    {
        $query->whereDate('rooms.available_from', '>', today());
    }

    /**
     * Closed rooms whose opening date arrived in the last few days, once for each date.
     *
     * @param  Builder<Room>  $query
     */
    #[Scope]
    protected function dueForOpeningReminder(Builder $query): void
    {
        $query->where('rooms.is_available', false)
            ->whereDate('rooms.available_from', '<=', today())
            ->whereDate('rooms.available_from', '>=', today()->subDays(self::OPENING_REMINDER_DAYS))
            ->where(fn (Builder $reminderQuery) => $reminderQuery
                ->whereNull('rooms.opening_reminded_for')
                ->orWhereColumn('rooms.opening_reminded_for', '!=', 'rooms.available_from'));
    }

    public function isAvailable(): bool
    {
        return $this->is_available && ! $this->isFull();
    }

    public function isFull(): bool
    {
        return $this->occupied_beds >= $this->capacity;
    }

    /**
     * Beds left in a shared room. Private rooms and studios are rented as a whole.
     */
    public function freeBeds(): ?int
    {
        return $this->room_type === 'shared' ? max(0, $this->capacity - $this->occupied_beds) : null;
    }

    /**
     * The day the room opens, or null when no future date is set.
     */
    public function opensOn(): ?Carbon
    {
        return $this->available_from?->isAfter(today()) ? $this->available_from : null;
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
