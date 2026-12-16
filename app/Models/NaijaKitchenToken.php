<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NaijaKitchenToken extends Model
{
    protected $fillable = ['naija_kitchen_user_id', 'token_hash', 'expires_at'];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(NaijaKitchenUser::class, 'naija_kitchen_user_id');
    }

    public static function findActive(?string $token): ?self
    {
        if (blank($token)) {
            return null;
        }

        return self::query()
            ->with('user')
            ->where('token_hash', hash('sha256', $token))
            ->where('expires_at', '>', now())
            ->first();
    }
}
