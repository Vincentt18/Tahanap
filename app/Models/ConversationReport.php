<?php

namespace App\Models;

use Database\Factories\ConversationReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A report about the other person in a conversation. The messages are copied, so they stay
 * readable for an admin even when the listing is deleted.
 */
#[Fillable(['inquiry_id', 'user_id', 'reported_user_id', 'reason', 'details', 'transcript', 'status'])]
class ConversationReport extends Model
{
    /** @use HasFactory<ConversationReportFactory> */
    use HasFactory;

    public const int MAX_COPIED_MESSAGES = 50;

    /**
     * @var array<string, string>
     */
    public const array REASONS = [
        'rude' => 'Rude or threatening messages',
        'scam' => 'Possible scam',
        'payment' => 'Asks for money before a visit',
        'spam' => 'Spam or ads',
        'other' => 'Something else',
    ];

    protected function casts(): array
    {
        return ['transcript' => 'array'];
    }

    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reportedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_user_id');
    }
}
