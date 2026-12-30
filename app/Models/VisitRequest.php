<?php

namespace App\Models;

use Database\Factories\VisitRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'listing_id', 'room_id', 'requested_at', 'message', 'status', 'consent_at'])]
class VisitRequest extends Model
{
    /** @use HasFactory<VisitRequestFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
            'consent_at' => 'datetime',
        ];
    }

    /**
     * Visits that are still ahead and have not been declined or cancelled.
     *
     * @param  Builder<VisitRequest>  $query
     */
    #[Scope]
    protected function upcoming(Builder $query): void
    {
        $query->whereIn('status', ['pending', 'confirmed'])->where('requested_at', '>', now());
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, ['pending', 'confirmed'], true) && $this->requested_at->isFuture();
    }

    /**
     * An unanswered request can also be moved after its time has passed.
     */
    public function canBeRescheduled(): bool
    {
        return $this->status === 'pending' || $this->canBeCancelled();
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}
