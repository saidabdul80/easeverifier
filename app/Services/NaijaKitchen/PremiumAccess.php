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
 * Who has Premium and until when, and everything the app needs to know about it.
 */
class PremiumAccess
{
    public function __construct(private KitchenSettings $settings, private ReferralProgramme $referrals) {}

    /**
     * Add time after whatever the person already has, so buying early loses nothing.
     *
     * @param  callable(CarbonInterface): CarbonInterface  $end
     */
    public function extend(NaijaKitchenUser $user, string $source, string $label, callable $end, ?NaijaKitchenPayment $payment = null): NaijaKitchenSubscription
    {
        return DB::transaction(function () use ($user, $source, $label, $end, $payment): NaijaKitchenSubscription {
            NaijaKitchenUser::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $start = $user->premiumUntil() ?? now();

            return $user->subscriptions()->create([
                'naija_kitchen_payment_id' => $payment?->id,
                'source' => $source,
                'label' => $label,
                'starts_at' => $start,
                'ends_at' => $end($start),
            ]);
        });
    }

    public function end(NaijaKitchenUser $user): void
    {
        $user->subscriptions()->where('ends_at', '>', now())->update(['ends_at' => now()]);
    }

    /**
     * @return array<string, mixed>
     */
    public function state(NaijaKitchenUser $user): array
    {
        $until = $user->premiumUntil();
        $plans = NaijaKitchenPlan::query()->where('is_active', true)->orderBy('price')->get();

        return [
            'locked' => ! $until && $plans->isNotEmpty() && $this->settings->get(KitchenSettings::PREMIUM)['locked'],
            'needs_premium' => $plans->isNotEmpty() && $this->settings->get(KitchenSettings::PREMIUM)['locked'],
            'until' => $until?->toIso8601String(),
            'now' => now()->toIso8601String(),
            'plans' => $plans->map(fn (NaijaKitchenPlan $plan): array => $plan->toAppArray())->all(),
            'coupons' => $this->ownCoupons($user),
            'referral' => $this->referrals->state($user),
            'ads' => $until ? null : $this->settings->adsForApp(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function ownCoupons(NaijaKitchenUser $user): array
    {
        $used = NaijaKitchenRedemption::query()->where('person', NaijaKitchenRedemption::personFor($user))->pluck('claim');

        return NaijaKitchenCoupon::query()->usable()->where('naija_kitchen_user_id', $user->id)->orderBy('expires_at')->get()
            ->reject(fn (NaijaKitchenCoupon $coupon): bool => $used->contains(NaijaKitchenRedemption::couponClaim($coupon)))
            ->map(fn (NaijaKitchenCoupon $coupon): array => $coupon->toAppArray())
            ->values()->all();
    }
}
