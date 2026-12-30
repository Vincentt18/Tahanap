<?php

namespace App\Models;

use Database\Factories\PlaceSuggestionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A school or workplace someone misses in the search. An admin adds it as a reference point.
 */
#[Fillable(['user_id', 'name', 'type', 'address', 'status'])]
class PlaceSuggestion extends Model
{
    /** @use HasFactory<PlaceSuggestionFactory> */
    use HasFactory;

    public const int MAX_OPEN_PER_USER = 5;

    public function suggestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
