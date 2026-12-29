<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Someone signed in to the Naija Kitchen mobile app. Deliberately separate from
 * User, so a recipe app sign-in never grants an EaseVerifier account.
 */
class NaijaKitchenUser extends Model
{
    /** @use HasFactory<\Database\Factories\NaijaKitchenUserFactory> */
    use HasFactory;

    public const TOKEN_LIFETIME_DAYS = 180;

    protected $fillable = ['google_id', 'name', 'email', 'avatar_url', 'app_version', 'last_seen_at', 'referred_by_id', 'referral_rewarded_at'];

    protected $hidden = ['google_id'];

    protected function casts(): array
    {
        return ['last_seen_at' => 'datetime', 'referral_rewarded_at' => 'datetime', 'premium_until' => 'datetime'];
    }

    public function tokens(): HasMany
    {
        return $this->hasMany(NaijaKitchenToken::class);
    }

    public function devices(): HasMany
    {
        return $this->hasMany(NaijaKitchenDevice::class);
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(NaijaKitchenReaction::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(NaijaKitchenEvent::class);
    }

    public function feedback(): HasMany
    {
        return $this->hasMany(NaijaKitchenFeedback::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(NaijaKitchenSubscription::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(NaijaKitchenPayment::class);
    }

    public function boards(): HasMany
    {
        return $this->hasMany(NaijaKitchenBoard::class);
    }

    public function sharedBoards(): BelongsToMany
    {
        return $this->belongsToMany(NaijaKitchenBoard::class, 'naija_kitchen_board_members')->withTimestamps();
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(self::class, 'referred_by_id');
    }

    /**
     * When Premium runs out, or null without Premium.
     */
    public function premiumUntil(): ?Carbon
    {
        $until = $this->subscriptions()->where('ends_at', '>', now())->max('ends_at');

        return $until ? Carbon::parse($until) : null;
    }

    /**
     * Create a sign-in token. Only its hash is stored, so it can't be read back.
     */
    public function issueToken(): string
    {
        $token = Str::random(64);

        $this->tokens()->create([
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addDays(self::TOKEN_LIFETIME_DAYS),
        ]);

        return $token;
    }

    /**
     * The ID the app hands Google Play with each purchase, so a purchase can only give time to the account that made
     * it. It doesn't reveal who the person is.
     */
    public function playAccount(): string
    {
        return hash_hmac('sha256', 'naija-kitchen-play:'.$this->id, (string) config('app.key'));
    }
}
