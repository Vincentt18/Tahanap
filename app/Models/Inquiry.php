<?php

namespace App\Models;

use Database\Factories\InquiryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'listing_id', 'room_id', 'message', 'status', 'consent_at'])]
class Inquiry extends Model
{
    /** @use HasFactory<InquiryFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['consent_at' => 'datetime'];
    }

    /**
     * Inquiries where the landlord replied after the tenant last opened the conversation.
     *
     * @param  Builder<Inquiry>  $query
     */
    #[Scope]
    protected function withNewReplyForTenant(Builder $query): void
    {
        $query->whereHas('replies', $this->newForTenant(...));
    }

    /**
     * Inquiries where the tenant replied after the landlord last opened the conversation.
     *
     * @param  Builder<Inquiry>  $query
     */
    #[Scope]
    protected function withNewReplyForLandlord(Builder $query): void
    {
        $query->whereHas('replies', $this->newForLandlord(...));
    }

    /**
     * @param  Builder<Inquiry>  $query
     */
    #[Scope]
    protected function newRepliesFirstForTenant(Builder $query): void
    {
        $query->withExists(['replies as has_new_reply' => $this->newForTenant(...)])
            ->orderByDesc('has_new_reply')
            ->latest()
            ->latest('id');
    }

    /**
     * @param  Builder<Inquiry>  $query
     */
    #[Scope]
    protected function markNewRepliesForLandlord(Builder $query): void
    {
        $query->withExists(['replies as has_new_reply' => $this->newForLandlord(...)]);
    }

    /**
     * Remember that the tenant or landlord has read up to the given reply.
     */
    public function markRepliesSeenBy(User $user, int $replyId): void
    {
        $column = $user->getKey() === $this->user_id ? 'tenant_seen_reply_id' : 'landlord_seen_reply_id';

        self::query()->whereKey($this->getKey())->where($column, '<', $replyId)->toBase()->update([$column => $replyId]);
    }

    /**
     * Why nobody can reply here, or null when replies are open.
     */
    public function replyProblem(): ?string
    {
        return match (true) {
            $this->status === 'closed' => __('This inquiry is closed, so new replies cannot be added.'),
            $this->tenant->isSuspended() || $this->listing->landlord->isSuspended() => __('The other person’s account is suspended, so replies are turned off.'),
            $this->listing->landlord->role !== 'landlord' => __('This person no longer rents out rooms here, so replies are turned off.'),
            default => null,
        };
    }

    /**
     * The first message and the latest replies, copied as plain data.
     *
     * @return list<array{name: string, sent_at: string, message: string}>
     */
    public function transcript(int $limit): array
    {
        return $this->replies()->with('author:id,name')->latest('id')->limit($limit - 1)->get()
            ->reverse()
            ->toBase()
            ->map(fn (InquiryReply $reply): array => ['name' => $reply->author->name, 'sent_at' => $reply->created_at->toIso8601String(), 'message' => $reply->message])
            ->prepend(['name' => $this->tenant->name, 'sent_at' => $this->created_at->toIso8601String(), 'message' => $this->message])
            ->values()
            ->all();
    }

    /**
     * @param  Builder<InquiryReply>  $query
     */
    private function newForTenant(Builder $query): void
    {
        $query->whereColumn('inquiry_replies.id', '>', 'inquiries.tenant_seen_reply_id')
            ->whereColumn('inquiry_replies.user_id', '!=', 'inquiries.user_id');
    }

    /**
     * @param  Builder<InquiryReply>  $query
     */
    private function newForLandlord(Builder $query): void
    {
        $query->whereColumn('inquiry_replies.id', '>', 'inquiries.landlord_seen_reply_id')
            ->whereColumn('inquiry_replies.user_id', 'inquiries.user_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(InquiryReply::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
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
