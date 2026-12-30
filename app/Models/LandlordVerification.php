<?php

namespace App\Models;

use Database\Factories\LandlordVerificationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'document_type',
    'document_path',
    'status',
    'rejection_reason',
    'reviewed_by',
    'reviewed_at',
    'revoked_by',
    'revoked_at',
])]
class LandlordVerification extends Model
{
    /** @use HasFactory<LandlordVerificationFactory> */
    use HasFactory;

    /**
     * Private disk; documents are only served to admins through a controller.
     */
    public const string DISK = 'local';

    /**
     * @var array<string, string>
     */
    public const array DOCUMENT_TYPES = [
        'government_id' => 'Government ID',
        'business_permit' => 'Business or barangay permit',
        'property_document' => 'Property title or lease',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public static function directoryFor(int $userId): string
    {
        return "verifications/{$userId}";
    }

    public function landlord(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
