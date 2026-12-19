<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A timetable or shopping list its owner shares with other Naija Kitchen users.
 * Everyone it is shared with can see it; only people with Premium can change it.
 */
class NaijaKitchenBoard extends Model
{
    public const PLAN = 'plan';

    public const LIST = 'list';

    public const KINDS = [self::PLAN, self::LIST];

    public const MAX_MEMBERS = 10;

    public const MAX_LISTS = 30;

    public const CODE_HOURS = 24;

    protected $fillable = ['kind', 'ref', 'data', 'version', 'changed_by_id'];

    protected function casts(): array
    {
        return ['data' => 'array', 'version' => 'integer'];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(NaijaKitchenUser::class, 'naija_kitchen_user_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(NaijaKitchenUser::class, 'changed_by_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(NaijaKitchenUser::class, 'naija_kitchen_board_members')->withTimestamps();
    }

    public function codes(): HasMany
    {
        return $this->hasMany(NaijaKitchenBoardCode::class);
    }

    public function isOwnedBy(NaijaKitchenUser $user): bool
    {
        return $this->naija_kitchen_user_id === $user->id;
    }

    /**
     * A code that still works, or a new one. Codes are short so they can also be typed.
     */
    public function liveCode(): NaijaKitchenBoardCode
    {
        $code = $this->codes()->where('expires_at', '>', now()->addHour())->latest('id')->first();

        if ($code) {
            return $code;
        }

        do {
            $text = Str::upper(Str::random(8));
            $text = strtr($text, ['0' => 'X', 'O' => 'Y', '1' => 'Z', 'I' => 'W', 'L' => 'V']);
        } while (NaijaKitchenBoardCode::query()->where('code', $text)->exists());

        return $this->codes()->create(['code' => $text, 'expires_at' => now()->addHours(self::CODE_HOURS)]);
    }
}
