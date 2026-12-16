<?php

namespace App\Services\NaijaKitchen;

use App\Models\NaijaKitchenCoupon;
use App\Models\NaijaKitchenPayment;
use App\Models\NaijaKitchenPlan;
use App\Models\NaijaKitchenSubscription;
use App\Models\NaijaKitchenUser;
use App\Services\PaystackService;
use Carbon\CarbonInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Sells Premium through Paystack. Each payment buys one period; nobody is charged again by themselves.
 */
class KitchenCheckout
{
    public function __construct(
        private PaystackService $paystack,
        private CouponBook $coupons,
        private PremiumAccess $premium,
        private ReferralProgramme $referrals,
    ) {}

    /**
     * @return array{activated: bool, reference?: string, url?: string}
     */
    public function start(NaijaKitchenUser $user, NaijaKitchenPlan $plan, ?NaijaKitchenCoupon $coupon): array
    {
        $payment = DB::transaction(function () use ($user, $plan, $coupon): NaijaKitchenPayment {
            if ($coupon) {
                $coupon = NaijaKitchenCoupon::query()->whereKey($coupon->id)->lockForUpdate()->first();
                $this->coupons->assertUsable($coupon, $user, $plan);
            }

            return NaijaKitchenPayment::create([
                'naija_kitchen_user_id' => $user->id,
                'naija_kitchen_plan_id' => $plan->id,
                'naija_kitchen_coupon_id' => $coupon?->id,
                'reference' => NaijaKitchenPayment::PREFIX.Str::upper(Str::random(20)),
                'plan_name' => $plan->name,
                'interval' => $plan->interval,
                'length' => $plan->length,
                'coupon_code' => $coupon?->code,
                ...$this->coupons->quote($plan, $coupon),
            ]);
        });

        if ($payment->amount === 0) {
            $this->complete($payment->reference, ['amount' => 0, 'currency' => 'NGN', 'channel' => 'coupon']);

            return ['activated' => true];
        }

        try {
            $result = $this->paystack->initializeTransaction(
                email: $user->email,
                amountInKobo: $payment->amount * 100,
                reference: $payment->reference,
                callbackUrl: route('naija-kitchen.paid'),
                options: ['metadata' => ['payment_context' => 'naija_kitchen', 'plan' => $plan->name]],
            );
        } catch (ConnectionException) {
            $result = ['success' => false];
        }

        if (! $result['success']) {
            $payment->update(['status' => NaijaKitchenPayment::FAILED]);

            throw new KitchenRefusal("Payment isn't available right now. Try again shortly.", 'PAYMENT_UNAVAILABLE', 503);
        }

        return ['activated' => false, 'reference' => $payment->reference, 'url' => $result['authorization_url']];
    }

    /**
     * Ask Paystack about a payment we haven't heard back about. Returns the payment as it now stands.
     */
    public function confirm(NaijaKitchenPayment $payment): NaijaKitchenPayment
    {
        if (in_array($payment->status, [NaijaKitchenPayment::PAID, NaijaKitchenPayment::REVIEW], true)) {
            return $payment;
        }

        try {
            $result = $this->paystack->verifyTransaction($payment->reference);
        } catch (ConnectionException) {
            return $payment;
        }

        if ($result['success'] && $result['status'] === 'success') {
            $this->complete($payment->reference, $result);
        }

        return $payment->refresh();
    }

    /**
     * Record a successful payment and add the Premium time. Safe to call again: Paystack's message, the
     * return page and the app can all report the same payment.
     *
     * @param  array{amount: int|float, currency?: string|null, channel?: string|null}  $paid
     */
    public function complete(string $reference, array $paid): void
    {
        DB::transaction(function () use ($reference, $paid): void {
            $payment = NaijaKitchenPayment::query()->where('reference', $reference)->lockForUpdate()->first();

            if (! $payment || in_array($payment->status, [NaijaKitchenPayment::PAID, NaijaKitchenPayment::REVIEW], true)) {
                return;
            }

            $isExact = (int) round($paid['amount'] * 100) === $payment->amount * 100 && ($paid['currency'] ?? null) === 'NGN';
            $payment->update([
                'status' => $isExact ? NaijaKitchenPayment::PAID : NaijaKitchenPayment::REVIEW,
                'channel' => $paid['channel'] ?? null,
                'paid_at' => now(),
            ]);

            if (! $isExact) {
                Log::critical('Naija Kitchen payment does not match what was asked for', ['reference' => $reference, 'expected' => $payment->amount, 'received' => $paid['amount'], 'currency' => $paid['currency'] ?? null]);

                return;
            }

            if (! $payment->user) {
                Log::warning('Naija Kitchen payment arrived after the account was deleted', ['reference' => $reference]);

                return;
            }

            $this->premium->extend(
                $payment->user,
                $payment->amount === 0 ? NaijaKitchenSubscription::COUPON : NaijaKitchenSubscription::PAID,
                $payment->plan_name,
                fn (CarbonInterface $start) => NaijaKitchenPlan::endOf($start, $payment->interval, $payment->length),
                $payment,
            );

            if ($payment->coupon) {
                $this->coupons->spend($payment->coupon, $payment->user);
            }

            if ($payment->amount > 0) {
                $this->referrals->rewardFor($payment->user);
            }
        });
    }
}
