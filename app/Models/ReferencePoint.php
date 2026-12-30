<?php

namespace App\Models;

use Database\Factories\ReferencePointFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'slug', 'type', 'address', 'latitude', 'longitude', 'is_active'])]
class ReferencePoint extends Model
{
    /** @use HasFactory<ReferencePointFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'is_active' => 'boolean',
        ];
    }
}
