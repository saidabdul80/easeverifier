<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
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

    protected $fillable = ['google_id', 'name', 'email', 'avatar_url', 'app_version', 'last_seen_at'];

    protected $hidden = ['google_id'];

    protected function casts(): array
    {
        return ['last_seen_at' => 'datetime'];
    }

    public function tokens(): HasMany
    {
        return $this->hasMany(NaijaKitchenToken::class);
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
}
