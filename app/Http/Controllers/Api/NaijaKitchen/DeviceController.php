<?php

namespace App\Http\Controllers\Api\NaijaKitchen;

use App\Http\Controllers\Controller;
use App\Models\NaijaKitchenDevice;
use App\Models\NaijaKitchenUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The phones that may receive notifications. A phone belongs to whoever signed in on it last. */
class DeviceController extends Controller
{
    private const RULES = ['token' => ['required', 'string', 'min:20', 'max:400']];

    public function store(Request $request): JsonResponse
    {
        $input = $request->validate([...self::RULES, 'platform' => ['nullable', 'in:android']]);
        /** @var NaijaKitchenUser $user */
        $user = $request->attributes->get('naijaKitchenUser');

        NaijaKitchenDevice::query()->updateOrCreate(['token' => $input['token']], ['naija_kitchen_user_id' => $user->id, 'platform' => 'android'])->touch();

        return response()->json(['success' => true]);
    }

    /**
     * Called as someone signs out, when the app no longer has their sign-in, so knowing the phone's token is enough.
     */
    public function destroy(Request $request): JsonResponse
    {
        NaijaKitchenDevice::query()->where('token', $request->validate(self::RULES)['token'])->delete();

        return response()->json(['success' => true]);
    }
}
