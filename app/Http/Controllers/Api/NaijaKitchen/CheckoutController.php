<?php

namespace App\Http\Controllers\Api\NaijaKitchen;

use App\Http\Controllers\Controller;
use App\Models\NaijaKitchenCoupon;
use App\Models\NaijaKitchenPayment;
use App\Models\NaijaKitchenPlan;
use App\Models\NaijaKitchenUser;
use App\Services\NaijaKitchen\CouponBook;
use App\Services\NaijaKitchen\CouponCodes;
use App\Services\NaijaKitchen\KitchenCheckout;
use App\Services\NaijaKitchen\KitchenRefusal;
use App\Services\NaijaKitchen\PremiumAccess;
use App\Services\NaijaKitchen\ReferralProgramme;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    public function __construct(
        private KitchenCheckout $checkout,
        private CouponBook $coupons,
        private PremiumAccess $premium,
    ) {}

    /**
     * One box takes every kind of code: an invite code, free days, or money off.
     */
    public function useCode(Request $request, ReferralProgramme $referrals): JsonResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:40']]);
        $user = $this->user($request);
        $code = CouponCodes::clean($request->input('code'));
        $coupon = $this->coupons->find($code);

        if (! $coupon && $referrer = $referrals->findReferrer($code)) {
            $gift = $referrals->join($user, $referrer);

            if ($gift?->kind === NaijaKitchenCoupon::DAYS) {
                $this->coupons->redeemDays($gift, $user);
            }

            return $this->done($user, $gift
                ? 'Welcome! You have '.NaijaKitchenCoupon::describe($gift->kind, $gift->value).'.'
                : 'Welcome! Your friend will be glad you joined.', $gift?->kind === NaijaKitchenCoupon::DAYS ? null : $gift);
        }

        $this->coupons->assertUsable($coupon, $user);

        if ($coupon->kind === NaijaKitchenCoupon::DAYS) {
            $this->coupons->redeemDays($coupon, $user);

            return $this->done($user, 'Done. You have '.NaijaKitchenCoupon::describe($coupon->kind, $coupon->value).' of Premium.');
        }

        return $this->done($user, NaijaKitchenCoupon::describe($coupon->kind, $coupon->value).' is ready to use.', $coupon);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'plan_id' => ['required', 'integer', Rule::exists('naija_kitchen_plans', 'id')->where('is_active', true)],
            'code' => ['nullable', 'string', 'max:40'],
        ]);
        $user = $this->user($request);
        $coupon = null;

        if (filled($data['code'] ?? null)) {
            $coupon = $this->coupons->find(CouponCodes::clean($data['code']));
            $this->coupons->assertUsable($coupon, $user);

            if ($coupon->kind === NaijaKitchenCoupon::DAYS) {
                throw new KitchenRefusal('That code gives free days. Use it without paying.', 'NOT_A_DISCOUNT');
            }
        }

        $result = $this->checkout->start($user, NaijaKitchenPlan::query()->findOrFail($data['plan_id']), $coupon);

        return response()->json(['success' => true, 'data' => [...$result, 'access' => $this->premium->state($user)]]);
    }

    /**
     * The app asks here after paying. Other people's payments look as if they don't exist.
     */
    public function show(Request $request, NaijaKitchenPayment $payment): JsonResponse
    {
        $user = $this->user($request);
        abort_unless($payment->naija_kitchen_user_id === $user->id, 404);

        return response()->json(['success' => true, 'data' => [
            'status' => $this->checkout->confirm($payment)->status,
            'access' => $this->premium->state($user),
        ]]);
    }

    private function user(Request $request): NaijaKitchenUser
    {
        return $request->attributes->get('naijaKitchenUser');
    }

    private function done(NaijaKitchenUser $user, string $message, ?NaijaKitchenCoupon $coupon = null): JsonResponse
    {
        return response()->json(['success' => true, 'data' => [
            'message' => $message,
            'coupon' => $coupon?->toAppArray(),
            'access' => $this->premium->state($user->refresh()),
        ]]);
    }
}
