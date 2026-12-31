<?php

namespace App\Models;

use Database\Factories\AdminActionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * One line in the admin history. Names are copied so the line still makes sense after a deletion.
 */
#[Fillable(['admin_id', 'admin_name', 'action', 'subject', 'details'])]
class AdminAction extends Model
{
    /** @use HasFactory<AdminActionFactory> */
    use HasFactory, MassPrunable;

    public const int KEEP_DAYS = 365;

    /**
     * @var array<string, string>
     */
    public const array LABELS = [
        'listing_approved' => 'Approved a listing',
        'listing_rejected' => 'Rejected a listing',
        'listing_taken_down' => 'Took down a listing',
        'listing_featured' => 'Added a listing to the home page',
        'listing_unfeatured' => 'Removed a listing from the home page',
        'report_dismissed' => 'Dismissed a report',
        'review_deleted' => 'Deleted a review',
        'review_reply_deleted' => 'Deleted a landlord reply',
        'visit_decided' => 'Settled a visit disagreement',
        'document_opened' => 'Opened a verification document',
        'landlord_verified' => 'Verified a landlord',
        'verification_rejected' => 'Rejected a verification',
        'verification_removed' => 'Removed a verification',
        'account_suspended' => 'Suspended an account',
        'account_restored' => 'Restored an account',
        'role_changed' => 'Changed a role',
        'reference_point_created' => 'Added a reference point',
        'reference_point_updated' => 'Updated a reference point',
        'reference_point_deleted' => 'Deleted a reference point',
        'place_suggestion_dismissed' => 'Dismissed a suggested place',
        'two_step_turned_on' => 'Turned on two-step sign-in',
        'two_step_turned_off' => 'Turned off two-step sign-in',
        'two_step_reset' => 'Reset two-step sign-in',
        'backup_downloaded' => 'Downloaded a backup',
    ];

    public static function record(?User $admin, string $action, string $subject, ?string $details = null): self
    {
        return self::query()->create([
            'admin_id' => $admin?->getKey(),
            'admin_name' => $admin?->name ?? 'Server command',
            'action' => $action,
            'subject' => Str::limit($subject, 250),
            'details' => $details,
        ]);
    }

    /**
     * @return Builder<AdminAction>
     */
    public function prunable(): Builder
    {
        return self::query()->where('created_at', '<', now()->subDays(self::KEEP_DAYS));
    }
}
