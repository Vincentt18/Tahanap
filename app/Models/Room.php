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
    'visitor_rule',
    'pets_allowed',
    'smoking_allowed',
    'minimum_stay_months',
    'advance_months',
])]
class Room extends Model
{
    /** @use HasFactory<RoomFactory> */
    use HasFactory;

    /**
     * How late a reminder may still be sent, for example after the server was off.
     */
    public const int OPENING_REMINDER_DAYS = 7;

    /**
     * @var array<string, string>
     */
    public const array VISITOR_RULES = [
        'allowed' => 'Visitors allowed',
        'day_only' => 'Day visitors only',
        'not_allowed' => 'No visitors',
    ];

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
            'pets_allowed' => 'boolean',
            'smoking_allowed' => 'boolean',
            'minimum_stay_months' => 'integer',
            'advance_months' => 'integer',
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
     * Months of rent paid before moving in. The first month is always one of them.
     */
    public function monthsPaidFirst(): int
    {
        return max(1, $this->advance_months ?? 1);
    }

    /**
     * The rent paid first, the deposit, and one month of utilities when known.
     */
    public function moveInCost(): int
    {
        return $this->monthly_rent * $this->monthsPaidFirst() + $this->deposit + ($this->monthly_utilities ?? 0);
    }

    public function genderLabel(): string
    {
        return match ($this->gender_policy) {
            'women_only' => __('Women only'),
            'men_only' => __('Men only'),
            default => __('Any gender'),
        };
    }

    public function curfewLabel(): string
    {
        return $this->curfew ? __('Curfew :time', ['time' => Carbon::parse($this->curfew)->format('g:i A')]) : __('No curfew');
    }

    /**
     * Who can stay, the curfew, and the house rules.
     *
     * @return non-empty-list<string>
     */
    public function allRules(): array
    {
        return [$this->genderLabel(), $this->curfewLabel(), ...$this->houseRules()];
    }

    /**
     * Only the rules the landlord has stated, ready to show.
     *
     * @return list<string>
     */
    public function houseRules(): array
    {
        return array_values(array_filter([
            $this->visitor_rule === null ? null : __(self::VISITOR_RULES[$this->visitor_rule]),
            match ($this->pets_allowed) {
                true => __('Pets allowed'),
                false => __('No pets'),
                null => null,
            },
            match ($this->smoking_allowed) {
                true => __('Smoking allowed'),
                false => __('No smoking'),
                null => null,
            },
            $this->minimum_stay_months === null ? null : trans_choice('Minimum stay: :count month|Minimum stay: :count months', $this->minimum_stay_months),
            $this->advance_months === null ? null : trans_choice(':count month of advance rent|:count months of advance rent', $this->advance_months),
        ]));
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
