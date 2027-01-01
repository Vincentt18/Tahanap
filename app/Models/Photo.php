<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['listing_id', 'room_id', 'path', 'thumbnail_path', 'fingerprint', 'alt_text', 'kind', 'sort_order', 'is_cover'])]
class Photo extends Model
{
    protected function casts(): array
    {
        return [
            'is_cover' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function url(): string
    {
        return asset('storage/'.$this->path);
    }

    public function thumbnailUrl(): string
    {
        return asset('storage/'.($this->thumbnail_path ?? $this->path));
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
