<?php

namespace App\Http\Controllers;

use App\Models\NaijaKitchenUser;
use App\Services\NaijaKitchen\GoogleIdTokenVerifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/**
 * Naija Kitchen's public pages. Google Play asks for a privacy policy and for a way to delete an account
 * without the app, which here is signing in with Google on the web.
 */
class NaijaKitchenPagesController extends Controller
{
    /** When the privacy policy and terms last changed. */
    public const UPDATED = '17 December 2026';

    public function privacy(): View
    {
        return view('naija-kitchen.privacy', $this->shared());
    }

    public function terms(): View
    {
        return view('naija-kitchen.terms', $this->shared());
    }

    public function deleteAccount(): View
    {
        return view('naija-kitchen.delete-account', [
            ...$this->shared(),
            'clientId' => config('services.naija_kitchen.google_client_ids')[0] ?? null,
        ]);
    }

    /**
     * Without "confirm" this only says which account the Google sign-in belongs to; with it, the account is deleted.
     */
    public function destroyAccount(Request $request, GoogleIdTokenVerifier $verifier): JsonResponse
    {
        $data = $request->validate([
            'id_token' => ['required', 'string', 'max:4096'],
            'confirm' => ['sometimes', 'boolean'],
        ]);

        try {
            $profile = $verifier->verify($data['id_token']);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json(['success' => false, 'error' => 'Google sign-in is unavailable right now. Try again shortly.'], 503);
        }

        if (! $profile) {
            return response()->json(['success' => false, 'error' => 'We could not confirm your Google account. Try again.'], 401);
        }

        $user = NaijaKitchenUser::query()->where('google_id', $profile['google_id'])->first();

        if (! $user) {
            return response()->json(['success' => true, 'data' => ['found' => false, 'email' => $profile['email']]]);
        }

        if (! $request->boolean('confirm')) {
            return response()->json(['success' => true, 'data' => ['found' => true, 'email' => $user->email, 'name' => $user->name]]);
        }

        $user->delete();

        return response()->json(['success' => true, 'data' => ['deleted' => true]]);
    }

    /**
     * @return array<string, string|null>
     */
    private function shared(): array
    {
        return [
            'publisher' => config('services.naija_kitchen.publisher'),
            'email' => config('services.naija_kitchen.support_email'),
            'updated' => self::UPDATED,
        ];
    }
}
