<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\NaijaKitchen\CreateCouponsRequest;
use App\Http\Requests\NaijaKitchen\SavePlanRequest;
use App\Http\Requests\NaijaKitchen\SaveSettingsRequest;
use App\Models\NaijaKitchenCoupon;
use App\Models\NaijaKitchenPlan;
use App\Models\NaijaKitchenSubscription;
use App\Models\NaijaKitchenUser;
use App\Services\NaijaKitchen\CouponCodes;
use App\Services\NaijaKitchen\KitchenSettings;
use App\Services\NaijaKitchen\PremiumAccess;
use App\Services\NaijaKitchen\PushNotifications;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class NaijaKitchenPremiumController extends Controller
{
    public function updateSettings(SaveSettingsRequest $request, KitchenSettings $settings, string $section): RedirectResponse
    {
        $settings->save($section, $request->validated());

        return back()->with('success', 'Saved. Phones pick this up the next time the app opens online.');
    }

    public function storePlan(SavePlanRequest $request): RedirectResponse
    {
        $plan = NaijaKitchenPlan::create($request->validated());

        return back()->with('success', "{$plan->name} is saved.");
    }

    /**
     * Plans are switched off rather than deleted. People who already paid keep the time they bought.
     */
    public function updatePlan(SavePlanRequest $request, NaijaKitchenPlan $plan): RedirectResponse
    {
        $plan->update($request->validated());

        return back()->with('success', "{$plan->name} is saved.");
    }

    public function storeCoupons(CreateCouponsRequest $request, CouponCodes $codes): RedirectResponse
    {
        $data = $request->validated();
        $made = DB::transaction(fn (): array => array_map(fn (): string => NaijaKitchenCoupon::create([
            'code' => $data['code'] ?? $codes->unique(8),
            'kind' => $data['kind'],
            'value' => $data['value'],
            'naija_kitchen_plan_id' => $data['plan_id'] ?? null,
            'max_uses' => $data['max_uses'] ?? null,
            'expires_at' => isset($data['expires_at']) ? Carbon::parse($data['expires_at'], 'Africa/Lagos')->endOfDay()->utc() : null,
            'note' => $data['note'] ?? null,
        ])->code, range(1, (int) $data['quantity'])));

        return back()->with('success', count($made) === 1 ? "Coupon {$made[0]} is ready." : count($made).' coupons are ready.')->with('kitchenCodes', $made);
    }

    public function toggleCoupon(NaijaKitchenCoupon $coupon): RedirectResponse
    {
        $coupon->update(['is_active' => ! $coupon->is_active]);

        return back()->with('success', $coupon->is_active ? "{$coupon->code} works again." : "{$coupon->code} is switched off.");
    }

    public function givePremium(Request $request, NaijaKitchenUser $naijaKitchenUser, PremiumAccess $premium): RedirectResponse
    {
        $days = (int) $request->validate(['days' => ['required', 'integer', 'between:1,3650']])['days'];
        $premium->extend($naijaKitchenUser, NaijaKitchenSubscription::ADMIN, 'Given by '.$request->user()->name, fn (CarbonInterface $start) => $start->copy()->addDays($days));
        $until = $naijaKitchenUser->premiumUntil()->format('j M Y');
        PushNotifications::later(fn (PushNotifications $push) => $push->toUser($naijaKitchenUser, 'You have Premium', "Enjoy everything in Naija Kitchen until {$until}.", PushNotifications::ACCOUNT, ['open' => 'plan']));

        return back()->with('success', "{$naijaKitchenUser->name} has Premium until {$naijaKitchenUser->premiumUntil()->format('j M Y')}.");
    }

    public function endPremium(NaijaKitchenUser $naijaKitchenUser, PremiumAccess $premium): RedirectResponse
    {
        $premium->end($naijaKitchenUser);

        return back()->with('success', "Premium has ended for {$naijaKitchenUser->name}.");
    }
}
