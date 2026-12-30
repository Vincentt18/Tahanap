<?php

namespace App\Models;

use Database\Factories\VisitRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'listing_id', 'room_id', 'requested_at', 'message', 'status', 'consent_at', 'reminded_for', 'tenant_attended', 'landlord_attended', 'attendance_decision'])]
class VisitRequest extends Model
{
    /** @use HasFactory<VisitRequestFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
            'consent_at' => 'datetime',
            'reminded_for' => 'datetime',
            'tenant_attended' => 'boolean',
            'landlord_attended' => 'boolean',
            'attendance_decision' => 'boolean',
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

    /**
     * Confirmed visits in the next 24 hours whose current time has not been announced yet.
     *
     * @param  Builder<VisitRequest>  $query
     */
    #[Scope]
    protected function dueForReminder(Builder $query): void
    {
        $query->where('status', 'confirmed')
            ->where('requested_at', '>', now())
            ->where('requested_at', '<=', now()->addDay())
            ->where(fn (Builder $reminderQuery) => $reminderQuery
                ->whereNull('reminded_for')
                ->orWhereColumn('reminded_for', '!=', 'requested_at'));
    }

    /**
     * Visits the tenant says they went to, unless the landlord disagrees. An admin's decision comes first.
     *
     * @param  Builder<VisitRequest>  $query
     */
    #[Scope]
    protected function attended(Builder $query): void
    {
        $query->where('status', 'confirmed')
            ->where('requested_at', '<=', now())
            ->where(fn (Builder $answerQuery) => $answerQuery
                ->where('attendance_decision', true)
                ->orWhere(fn (Builder $tenantQuery) => $tenantQuery
                    ->whereNull('attendance_decision')
                    ->where('tenant_attended', true)
                    ->where(fn (Builder $landlordQuery) => $landlordQuery
                        ->whereNull('landlord_attended')
                        ->orWhere('landlord_attended', true))));
    }

    /**
     * Visits the tenant says took place and the landlord says did not, waiting for an admin.
     *
     * @param  Builder<VisitRequest>  $query
     */
    #[Scope]
    protected function disputed(Builder $query): void
    {
        $query->where('status', 'confirmed')
            ->whereNull('attendance_decision')
            ->where('tenant_attended', true)
            ->where('landlord_attended', false);
    }

    public function hasPassed(): bool
    {
        return $this->status === 'confirmed' && $this->requested_at->isPast();
    }

    public function canAnswerAttendance(): bool
    {
        return $this->hasPassed() && $this->attendance_decision === null;
    }

    public function tookPlace(): bool
    {
        return $this->hasPassed()
            && ($this->attendance_decision ?? ($this->tenant_attended === true && $this->landlord_attended !== false));
    }

    public function isDisputed(): bool
    {
        return $this->canAnswerAttendance() && $this->tenant_attended === true && $this->landlord_attended === false;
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
