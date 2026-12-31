<?php

namespace App\Models;

use App\Notifications\VerifyEmailAddress;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'phone', 'privacy_accepted_at', 'landlord_verified_at', 'locale', 'suspended_at', 'suspension_reason', 'suspended_by'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable implements HasLocalePreference, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Accepts 7 to 15 digits with common phone number punctuation.
     */
    public const string PHONE_PATTERN = '/^(?=(?:\D*\d){7,15}\D*$)\+?[0-9() -]+$/';

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmailAddress);
    }

    public function preferredLocale(): ?string
    {
        return $this->locale;
    }

    public function isVerifiedLandlord(): bool
    {
        return $this->role === 'landlord' && $this->landlord_verified_at !== null;
    }

    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    /**
     * Only an active landlord can manage listings, so only their listings are public.
     */
    public function isActiveLandlord(): bool
    {
        return $this->role === 'landlord' && ! $this->isSuspended();
    }

    public function hasVisited(Listing $listing): bool
    {
        return $this->role === 'tenant' && $this->visitRequests()->whereBelongsTo($listing)->attended()->exists();
    }

    public function hasTwoStepSignIn(): bool
    {
        return $this->two_factor_confirmed_at !== null;
    }

    /**
     * This admin chose to sign in with only a password.
     */
    public function hasTurnedOffTwoStepSignIn(): bool
    {
        return ! $this->hasTwoStepSignIn() && $this->two_factor_turned_off_at !== null;
    }

    /**
     * Locks the admin accounts, so call it in the transaction that removes one.
     */
    public function isLastAdmin(): bool
    {
        return $this->role === 'admin'
            && self::query()->where('role', 'admin')->orderBy('id')->lockForUpdate()->pluck('id')->count() <= 1;
    }

    /**
     * How the admin history names this account. The number tells people with the same name apart.
     */
    public function historyName(): string
    {
        return "{$this->name} (#{$this->getKey()})";
    }

    public function verifications(): HasMany
    {
        return $this->hasMany(LandlordVerification::class);
    }

    public function approvedVerification(): HasOne
    {
        return $this->hasOne(LandlordVerification::class)->ofMany(['id' => 'max'], fn ($query) => $query->where('status', 'approved'));
    }

    public function suspendedBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'suspended_by');
    }

    public function savedSearches(): HasMany
    {
        return $this->hasMany(SavedSearch::class);
    }

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    public function favoriteListings(): BelongsToMany
    {
        return $this->belongsToMany(Listing::class, 'favorites')->withTimestamps();
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class);
    }

    public function visitRequests(): HasMany
    {
        return $this->hasMany(VisitRequest::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'landlord_verified_at' => 'datetime',
            'suspended_at' => 'datetime',
            'privacy_accepted_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'two_factor_last_step' => 'integer',
            'two_factor_turned_off_at' => 'datetime',
        ];
    }
}
