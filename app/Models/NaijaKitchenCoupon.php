<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Money off a plan, or free days of Premium. With an owner, only that person can use it.
 */
class NaijaKitchenCoupon extends Model
{
    /** @use HasFactory<\Database\Factories\NaijaKitchenCouponFactory> */
    use HasFactory;

    public const PERCENT = 'percent';

    public const AMOUNT = 'amount';

    public const DAYS = 'days';

    public const KINDS = [self::PERCENT, self::AMOUNT, self::DAYS];

    protected $fillable = [
        'code', 'kind', 'value', 'naija_kitchen_plan_id', 'naija_kitchen_user_id', 'source', 'max_uses', 'expires_at', 'is_active', 'note',
    ];

    protected function casts(): array
    {
        return ['value' => 'integer', 'max_uses' => 'integer', 'expires_at' => 'datetime', 'is_active' => 'boolean'];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(NaijaKitchenPlan::class, 'naija_kitchen_plan_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(NaijaKitchenUser::class, 'naija_kitchen_user_id');
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(NaijaKitchenRedemption::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(NaijaKitchenPayment::class);
    }

    public function scopeUsable(Builder $query): void
    {
        $query->where('is_active', true)->where(fn (Builder $time) => $time->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    /**
     * "20% off", "₦500 off" or "7 free days".
     */
    public static function describe(string $kind, int $value): string
    {
        return match ($kind) {
            self::PERCENT => "{$value}% off",
            self::AMOUNT => '₦'.number_format($value).' off',
            default => $value.' free '.($value === 1 ? 'day' : 'days'),
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function toAppArray(): array
    {
        return [
            ...$this->only(['code', 'kind', 'value']),
            'label' => self::describe($this->kind, $this->value),
            'plan_id' => $this->naija_kitchen_plan_id,
            'expires_at' => $this->expires_at?->toIso8601String(),
        ];
    }
}
