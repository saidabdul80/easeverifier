<?php

namespace App\Services\NaijaKitchen;

use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Asks Google Play about purchases made in the app, signed in as the service account set in
 * NAIJA_KITCHEN_PLAY_CREDENTIALS (the path of its JSON key file).
 */
class GooglePlayPurchases
{
    private const SCOPE = 'https://www.googleapis.com/auth/androidpublisher';

    private const TOKEN_CACHE_KEY = 'naija-kitchen:play-access-token';

    /** Google's answers for a token it has never issued or no longer knows. */
    private const UNKNOWN = [400, 404, 410];

    /** Google Play's purchaseState values. */
    public const PURCHASED = 0;

    public const CANCELLED = 1;

    public const PENDING = 2;

    /** Google Play's purchaseType values: licence testers and promo codes. */
    public const FREE_TYPES = [0, 1];

    public function ready(): bool
    {
        return $this->credentials() !== null;
    }

    /**
     * The purchase as Google Play has it, or null if Google doesn't know this token for this product.
     *
     * @return array<string, mixed>|null
     *
     * @throws \Illuminate\Http\Client\ConnectionException
     * @throws \Illuminate\Http\Client\RequestException
     */
    public function find(string $productId, string $token): ?array
    {
        $response = Http::withToken($this->accessToken())->timeout(15)->get($this->url($productId, $token));

        if (in_array($response->status(), self::UNKNOWN, true)) {
            return null;
        }

        return $response->throw()->json();
    }

    /**
     * Mark the purchase as used, so it can be bought again and Google won't refund it after three days.
     */
    public function consume(string $productId, string $token): bool
    {
        try {
            return Http::withToken($this->accessToken())->timeout(15)->post($this->url($productId, $token).':consume')->successful();
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    private function url(string $productId, string $token): string
    {
        return rtrim((string) config('services.naija_kitchen.play_api'), '/').'/'.rawurlencode((string) config('services.naija_kitchen.play_package')).'/purchases/products/'.rawurlencode($productId).'/tokens/'.rawurlencode($token);
    }

    /**
     * @throws \Illuminate\Http\Client\ConnectionException
     * @throws \Illuminate\Http\Client\RequestException
     */
    private function accessToken(): string
    {
        $cached = Cache::get(self::TOKEN_CACHE_KEY);

        if (is_string($cached)) {
            return $cached;
        }

        $key = $this->credentials() ?? throw new KitchenRefusal("Google Play payments aren't set up yet.", 'PLAY_UNAVAILABLE', 503);
        $now = now()->getTimestamp();
        $assertion = JWT::encode([
            'iss' => $key['client_email'],
            'scope' => self::SCOPE,
            'aud' => $key['token_uri'],
            'iat' => $now,
            'exp' => $now + 3600,
        ], $key['private_key'], 'RS256');

        $answer = Http::asForm()->timeout(15)->post($key['token_uri'], [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $assertion,
        ])->throw()->json();

        Cache::put(self::TOKEN_CACHE_KEY, $answer['access_token'], max(60, (int) ($answer['expires_in'] ?? 3600) - 300));

        return $answer['access_token'];
    }

    /**
     * @return array{client_email: string, private_key: string, token_uri: string}|null
     */
    private function credentials(): ?array
    {
        $path = config('services.naija_kitchen.play_credentials');

        if (blank($path) || ! is_readable($path)) {
            return null;
        }

        $key = json_decode((string) file_get_contents($path), true);

        if (blank($key['client_email'] ?? null) || blank($key['private_key'] ?? null)) {
            return null;
        }

        return [
            'client_email' => $key['client_email'],
            'private_key' => $key['private_key'],
            'token_uri' => $key['token_uri'] ?? 'https://oauth2.googleapis.com/token',
        ];
    }
}
