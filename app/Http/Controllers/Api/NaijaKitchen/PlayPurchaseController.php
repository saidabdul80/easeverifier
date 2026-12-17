<?php

namespace App\Http\Controllers\Api\NaijaKitchen;

use App\Http\Controllers\Controller;
use App\Models\NaijaKitchenUser;
use App\Services\NaijaKitchen\PlayCheckout;
use App\Services\NaijaKitchen\PremiumAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlayPurchaseController extends Controller
{
    /**
     * The app reports a Google Play purchase here. Premium is given once Google confirms it.
     */
    public function store(Request $request, PlayCheckout $checkout, PremiumAccess $premium): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'string', 'max:100'],
            'token' => ['required', 'string', 'max:4096'],
        ]);
        /** @var NaijaKitchenUser $user */
        $user = $request->attributes->get('naijaKitchenUser');
        $status = $checkout->settle($user, $data['product_id'], $data['token']);

        return response()->json(['success' => true, 'data' => ['status' => $status, 'access' => $premium->state($user->refresh())]]);
    }
}
