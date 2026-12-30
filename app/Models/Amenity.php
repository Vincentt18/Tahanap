<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name', 'slug', 'category'])]
class Amenity extends Model
{
    public function listings(): BelongsToMany
    {
        return $this->belongsToMany(Listing::class, 'listing_amenity')->withTimestamps();
    }
}
