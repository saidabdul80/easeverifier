<?php

namespace App\Services\NaijaKitchen;

use App\Models\NaijaKitchenCoupon;
use App\Models\NaijaKitchenPayment;
use App\Models\NaijaKitchenPlan;
use App\Models\NaijaKitchenRedemption;
use App\Models\NaijaKitchenSubscription;
use App\Models\NaijaKitchenUser;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Whether a coupon may be used, and what it is worth.
 */
class CouponBook
{
    /** How long an unpaid checkout keeps its place in a limited coupon. */
    private const HOLD_MINUTES = 30;

    public function __construct(private PremiumAccess $premium) {}

    public function find(string $code): ?NaijaKitchenCoupon
    {
        return NaijaKitchenCoupon::query()->where('code', $code)->first();
    }

    /**
     * Throws a KitchenRefusal that says why when the person can't use this coupon.
     */
    public function assertUsable(?NaijaKitchenCoupon $coupon, NaijaKitchenUser $user, ?NaijaKitchenPlan $plan = null): void
    {
        if (! $coupon || ! $coupon->is_active || ($coupon->naija_kitchen_user_id && $coupon->naija_kitchen_user_id !== $user->id)) {
            throw new KitchenRefusal("We don't know that code. Check the letters and try again.", 'UNKNOWN_CODE');
        }

        if ($coupon->expires_at?->isPast()) {
            throw new KitchenRefusal('That code has expired.', 'EXPIRED_CODE');
        }

        if (NaijaKitchenRedemption::has(NaijaKitchenRedemption::couponClaim($coupon), $user)) {
            throw new KitchenRefusal('You have already used that code.', 'USED_CODE');
        }

        if ($coupon->max_uses !== null && $coupon->redemptions()->count() + $this->held($coupon, $user) >= $coupon->max_uses) {
            throw new KitchenRefusal('That code has been used up.', 'CODE_USED_UP');
        }

        if ($plan && $coupon->naija_kitchen_plan_id && $coupon->naija_kitchen_plan_id !== $plan->id) {
            throw new KitchenRefusal("That code doesn't work with this plan.", 'WRONG_PLAN');
        }
    }

    /**
     * @return array{price: int, discount: int, amount: int}
     */
    public function quote(NaijaKitchenPlan $plan, ?NaijaKitchenCoupon $coupon): array
    {
        $discount = match ($coupon?->kind) {
            NaijaKitchenCoupon::PERCENT => intdiv($plan->price * $coupon->value, 100),
            NaijaKitchenCoupon::AMOUNT => $coupon->value,
            default => 0,
        };
        $amount = max(0, $plan->price - $discount);

        if ($amount > 0) {
            $amount = max(NaijaKitchenPlan::SMALLEST_PRICE, $amount);
        }

        return ['price' => $plan->price, 'discount' => $plan->price - $amount, 'amount' => $amount];
    }

    /**
     * Turn a "free days" coupon into Premium time.
     */
    public function redeemDays(NaijaKitchenCoupon $coupon, NaijaKitchenUser $user): NaijaKitchenSubscription
    {
        return DB::transaction(function () use ($coupon, $user): NaijaKitchenSubscription {
            $locked = NaijaKitchenCoupon::query()->whereKey($coupon->id)->lockForUpdate()->first();
            $this->assertUsable($locked, $user);
            $this->spend($locked, $user);

            return $this->premium->extend($user, NaijaKitchenSubscription::COUPON, "Code {$locked->code}", fn (CarbonInterface $start) => $start->copy()->addDays($locked->value));
        });
    }

    public function spend(NaijaKitchenCoupon $coupon, NaijaKitchenUser $user): void
    {
        NaijaKitchenRedemption::record(NaijaKitchenRedemption::couponClaim($coupon), $user, $coupon);
    }

    private function held(NaijaKitchenCoupon $coupon, NaijaKitchenUser $user): int
    {
        return $coupon->payments()
            ->where('status', NaijaKitchenPayment::PENDING)
            ->where('naija_kitchen_user_id', '!=', $user->id)
            ->where('created_at', '>', now()->subMinutes(self::HOLD_MINUTES))
            ->distinct()->count('naija_kitchen_user_id');
    }
}
