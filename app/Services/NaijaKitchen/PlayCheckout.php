<?php

namespace App\Services\NaijaKitchen;

use App\Models\NaijaKitchenPayment;
use App\Models\NaijaKitchenPlan;
use App\Models\NaijaKitchenSubscription;
use App\Models\NaijaKitchenUser;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Gives Premium for purchases made with Google Play billing. Each plan is a one-time Play product that is used up
 * once its time is added, so nothing renews by itself, just as with Paystack.
 */
class PlayCheckout
{
    public const PAID = 'paid';

    public const PENDING = 'pending';

    public function __construct(
        private GooglePlayPurchases $play,
        private PremiumAccess $premium,
        private ReferralProgramme $referrals,
    ) {}

    /**
     * Check a purchase with Google and add its time. Safe to call again for the same purchase: the app reports it
     * after buying and again whenever it finds one that hasn't been used up.
     *
     * @return self::PAID|self::PENDING
     */
    public function settle(NaijaKitchenUser $user, string $productId, string $token): string
    {
        $hash = hash('sha256', $token);

        if ($this->alreadyHas($user, $hash)) {
            return self::PAID;
        }

        $plan = NaijaKitchenPlan::query()->where('play_product_id', $productId)->first()
            ?? throw new KitchenRefusal("That plan isn't sold any more. Send us feedback and we'll sort it out.", 'UNKNOWN_PRODUCT');

        if (! $this->play->ready()) {
            throw new KitchenRefusal("Google Play payments aren't set up yet.", 'PLAY_UNAVAILABLE', 503);
        }

        try {
            $purchase = $this->play->find($productId, $token);
        } catch (ConnectionException|RequestException $e) {
            report($e);

            throw new KitchenRefusal("Couldn't check your payment with Google Play. We'll try again shortly.", 'PLAY_UNAVAILABLE', 503);
        }

        $this->assertUsable($user, $purchase);

        if ((int) ($purchase['purchaseState'] ?? -1) === GooglePlayPurchases::PENDING) {
            return self::PENDING;
        }

        try {
            $this->grant($user, $plan, $purchase, $hash);
        } catch (UniqueConstraintViolationException $e) {
            if (! $this->alreadyHas($user, $hash)) {
                throw $e;
            }

            return self::PAID;
        }

        $this->play->consume($productId, $token);

        return self::PAID;
    }

    private function alreadyHas(NaijaKitchenUser $user, string $hash): bool
    {
        $payment = NaijaKitchenPayment::query()->where('play_token_hash', $hash)->first();

        if ($payment && $payment->naija_kitchen_user_id !== $user->id) {
            throw $this->notYours();
        }

        return (bool) $payment;
    }

    /**
     * @param  array<string, mixed>|null  $purchase
     */
    private function assertUsable(NaijaKitchenUser $user, ?array $purchase): void
    {
        if (! $purchase) {
            throw new KitchenRefusal("Google Play doesn't know that purchase.", 'PURCHASE_NOT_FOUND');
        }

        $state = (int) ($purchase['purchaseState'] ?? -1);

        if ($state === GooglePlayPurchases::CANCELLED) {
            throw new KitchenRefusal('That payment was cancelled.', 'PURCHASE_CANCELLED');
        }

        if (! in_array($state, [GooglePlayPurchases::PURCHASED, GooglePlayPurchases::PENDING], true)) {
            throw new KitchenRefusal("Google Play doesn't know that purchase.", 'PURCHASE_NOT_FOUND');
        }

        $account = $purchase['obfuscatedExternalAccountId'] ?? null;

        if (filled($account) && ! hash_equals($user->playAccount(), (string) $account)) {
            throw $this->notYours();
        }
    }

    /**
     * @param  array<string, mixed>  $purchase
     */
    private function grant(NaijaKitchenUser $user, NaijaKitchenPlan $plan, array $purchase, string $hash): void
    {
        DB::transaction(function () use ($user, $plan, $purchase, $hash): void {
            $isFree = in_array($purchase['purchaseType'] ?? null, GooglePlayPurchases::FREE_TYPES, true);
            $orderId = (string) ($purchase['orderId'] ?? '');
            $payment = NaijaKitchenPayment::create([
                'naija_kitchen_user_id' => $user->id,
                'naija_kitchen_plan_id' => $plan->id,
                'reference' => NaijaKitchenPayment::PLAY_PREFIX.Str::limit($orderId !== '' ? $orderId : Str::upper(Str::random(20)), 50, ''),
                'plan_name' => $plan->name,
                'interval' => $plan->interval,
                'length' => $plan->length,
                'price' => $plan->price,
                'discount' => $isFree ? $plan->price : 0,
                'amount' => $isFree ? 0 : $plan->price,
                'status' => NaijaKitchenPayment::PAID,
                'channel' => $isFree ? NaijaKitchenPayment::PLAY_FREE : NaijaKitchenPayment::PLAY,
                'paid_at' => now(),
                'play_token_hash' => $hash,
            ]);

            $this->premium->extend(
                $user,
                $isFree ? NaijaKitchenSubscription::COUPON : NaijaKitchenSubscription::PAID,
                $plan->name,
                fn (CarbonInterface $start) => NaijaKitchenPlan::endOf($start, $plan->interval, $plan->length),
                $payment,
            );

            if (! $isFree) {
                $this->referrals->rewardFor($user);
            }
        });
    }

    private function notYours(): KitchenRefusal
    {
        return new KitchenRefusal('This purchase was made on another Naija Kitchen account. Sign in with that account to use it.', 'NOT_YOURS', 409);
    }
}
