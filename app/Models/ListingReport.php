<?php

namespace App\Models;

use Database\Factories\ListingReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['listing_id', 'user_id', 'reason', 'details', 'status'])]
class ListingReport extends Model
{
    /** @use HasFactory<ListingReportFactory> */
    use HasFactory;

    /**
     * @var array<string, string>
     */
    public const array REASONS = [
        'scam' => 'Possible scam',
        'wrong_details' => 'Wrong price or details',
        'unavailable' => 'No longer available',
        'offensive' => 'Offensive or unsafe content',
        'other' => 'Something else',
    ];

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
