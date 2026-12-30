<?php

namespace App\Models;

use Database\Factories\MoveInFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A tenant who found a room here and moved in, as recorded by the landlord.
 */
#[Fillable(['listing_id', 'user_id', 'room_id', 'moved_in_on', 'changed_room'])]
class MoveIn extends Model
{
    /** @use HasFactory<MoveInFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['moved_in_on' => 'date', 'changed_room' => 'boolean'];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}
