<?php

namespace App\Services\NaijaKitchen;

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;
use UnexpectedValueException;

class GoogleIdTokenVerifier
{
    private const KEYS_URL = 'https://www.googleapis.com/oauth2/v3/certs';

    private const KEYS_CACHE_KEY = 'naija-kitchen:google-keys';

    private const ISSUERS = ['accounts.google.com', 'https://accounts.google.com'];

    private const CLOCK_LEEWAY_SECONDS = 60;

    /**
     * Check the token was signed by Google, for our app, and is still valid.
     *
     * @return array{google_id: string, email: string, name: string, avatar_url: string|null}|null
     *
     * @throws \Illuminate\Http\Client\ConnectionException
     * @throws \Illuminate\Http\Client\RequestException
     */
    public function verify(string $idToken): ?array
    {
        $claims = $this->decode($idToken, $this->keys());

        if (! $claims || blank($claims['sub'] ?? null) || blank($claims['email'] ?? null)) {
            return null;
        }

        $isForOurApp = in_array($claims['aud'] ?? null, config('services.naija_kitchen.google_client_ids'), true);
        $isFromGoogle = in_array($claims['iss'] ?? null, self::ISSUERS, true);

        if (! $isForOurApp || ! $isFromGoogle || ($claims['email_verified'] ?? false) !== true) {
            return null;
        }

        return [
            'google_id' => (string) $claims['sub'],
            'email' => (string) $claims['email'],
            'name' => (string) ($claims['name'] ?? $claims['email']),
            'avatar_url' => $claims['picture'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $keys
     * @return array<string, mixed>|null
     */
    private function decode(string $idToken, array $keys): ?array
    {
        $previousLeeway = JWT::$leeway;
        JWT::$leeway = self::CLOCK_LEEWAY_SECONDS;

        try {
            return (array) JWT::decode($idToken, JWK::parseKeySet($keys, 'RS256'));
        } catch (Throwable) {
            return null;
        } finally {
            JWT::$leeway = $previousLeeway;
        }
    }

    /**
     * Google announces new keys well before using them, so an hour's cache is safe.
     *
     * @return array<string, mixed>
     */
    private function keys(): array
    {
        return Cache::remember(self::KEYS_CACHE_KEY, now()->addHour(), function (): array {
            $keys = Http::timeout(10)->get(self::KEYS_URL)->throw()->json();

            if (! is_array($keys) || empty($keys['keys'])) {
                throw new UnexpectedValueException('Google returned no signing keys.');
            }

            return $keys;
        });
    }
}
