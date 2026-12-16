<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Remembers that a person used a one-time offer. "person" is a keyed hash of their Google ID, so
 * deleting an account and joining again doesn't reset free offers, and no personal data is kept.
 */
class NaijaKitchenRedemption extends Model
{
    public const REFERRAL = 'referral';

    protected $fillable = ['naija_kitchen_coupon_id', 'claim', 'person'];

    public static function personFor(NaijaKitchenUser $user): string
    {
        return hash_hmac('sha256', $user->google_id, (string) config('app.key'));
    }

    public static function couponClaim(NaijaKitchenCoupon $coupon): string
    {
        return "coupon:{$coupon->id}";
    }

    public static function has(string $claim, NaijaKitchenUser $user): bool
    {
        return self::query()->where('claim', $claim)->where('person', self::personFor($user))->exists();
    }

    /**
     * Returns false when this person had already used it.
     */
    public static function record(string $claim, NaijaKitchenUser $user, ?NaijaKitchenCoupon $coupon = null): bool
    {
        return self::query()->firstOrCreate(
            ['claim' => $claim, 'person' => self::personFor($user)],
            ['naija_kitchen_coupon_id' => $coupon?->id],
        )->wasRecentlyCreated;
    }
}
