<?php

namespace App\Models;

use Database\Factories\ReviewFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['listing_id', 'user_id', 'rating', 'comment', 'landlord_reply', 'landlord_replied_at'])]
class Review extends Model
{
    /** @use HasFactory<ReviewFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['rating' => 'integer', 'landlord_replied_at' => 'datetime'];
    }

    /**
     * Save or remove the public answer without changing the date shown on the review.
     */
    public function setLandlordReply(?string $reply): void
    {
        self::withoutTimestamps(fn (): bool => $this->update([
            'landlord_reply' => $reply,
            'landlord_replied_at' => $reply === null ? null : now(),
        ]));
    }

    /**
     * What the admin history keeps after this review is deleted.
     */
    public function historyDetails(): string
    {
        return trim($this->author->historyName()." · {$this->rating}/5\n".$this->comment);
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
