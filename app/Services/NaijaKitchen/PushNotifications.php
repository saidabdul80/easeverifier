<?php

namespace App\Services\NaijaKitchen;

use App\Models\NaijaKitchenUser;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

use function Illuminate\Support\defer;

/**
 * Notifications on people's phones through Firebase Cloud Messaging.
 * Every phone joins the "all" topic, so news for everyone is one message; a person's own news goes to each of their phones.
 * Nothing is sent, and nothing fails, until the Firebase key is set up.
 */
class PushNotifications
{
    public const EVERYONE = 'all';

    /** The app's notification channels, so people can mute one kind in Android's settings. */
    public const VIDEOS = 'videos';

    public const NEWS = 'news';

    public const SHARED = 'shared';

    public const ACCOUNT = 'account';

    private const TOKEN_CACHE_KEY = 'naija-kitchen:firebase-access-token';

    public function ready(): bool
    {
        return $this->credentials() !== null;
    }

    /**
     * @param  array<string, string>  $data  what the app does when the notification is tapped, such as ['open' => 'r145']
     */
    public function toEveryone(string $title, string $body, string $channel, array $data = []): bool
    {
        return $this->send(['topic' => self::EVERYONE], $title, $body, $channel, $data) === true;
    }

    /**
     * Sends to each of the person's phones. Phones Firebase no longer knows are forgotten.
     *
     * @param  array<string, string>  $data
     * @return int how many phones it reached
     */
    public function toUser(NaijaKitchenUser $user, string $title, string $body, string $channel, array $data = []): int
    {
        if (! $this->ready()) {
            return 0;
        }

        $reached = 0;
        foreach ($user->devices()->get() as $device) {
            $sent = $this->send(['token' => $device->token], $title, $body, $channel, $data);
            if ($sent === true) {
                $reached++;
            } elseif ($sent === 'gone') {
                $device->delete();
            }
        }

        return $reached;
    }

    /**
     * Runs once the answer has gone back to the phone, so nobody waits for Firebase.
     */
    public static function later(callable $send): void
    {
        defer(function () use ($send): void {
            try {
                $send(app(self::class));
            } catch (Throwable $exception) {
                Log::warning('Naija Kitchen notification failed: '.$exception->getMessage());
            }
        });
    }

    /**
     * @param  array<string, string>  $target
     * @param  array<string, string>  $data
     * @return true|false|'gone' 'gone' when the phone's token is no longer valid
     */
    private function send(array $target, string $title, string $body, string $channel, array $data): bool|string
    {
        $key = $this->credentials();
        if (! $key) {
            return false;
        }

        $response = Http::withToken($this->accessToken($key))->timeout(10)
            ->post(rtrim((string) config('services.naija_kitchen.fcm_api'), '/')."/{$key['project_id']}/messages:send", ['message' => [
                ...$target,
                'notification' => ['title' => mb_substr($title, 0, 65), 'body' => mb_substr($body, 0, 240)],
                'data' => array_map('strval', $data),
                'android' => [
                    'priority' => 'high',
                    'notification' => ['channel_id' => $channel, 'icon' => 'ic_stat_icon', 'color' => '#0B5D35'],
                ],
            ]]);

        if ($response->successful()) {
            return true;
        }

        $code = collect($response->json('error.details', []))->pluck('errorCode')->filter()->first();
        if (isset($target['token']) && ($response->status() === 404 || $code === 'UNREGISTERED' || $code === 'INVALID_ARGUMENT')) {
            return 'gone';
        }

        Log::warning('Naija Kitchen notification refused by Firebase', ['status' => $response->status(), 'error' => $response->json('error.message')]);

        return false;
    }

    /**
     * @param  array{client_email: string, private_key: string, token_uri: string, project_id: string}  $key
     */
    private function accessToken(array $key): string
    {
        $cached = Cache::get(self::TOKEN_CACHE_KEY);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $now = time();
        $assertion = JWT::encode([
            'iss' => $key['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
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
     * A service account allowed to send in the Firebase project: its own key if one is set,
     * otherwise the Google Play key the server already has, once that account is given the
     * "Firebase Cloud Messaging API Admin" role in the Firebase project.
     *
     * @return array{client_email: string, private_key: string, token_uri: string, project_id: string}|null
     */
    private function credentials(): ?array
    {
        $path = config('services.naija_kitchen.firebase_credentials') ?: config('services.naija_kitchen.play_credentials');
        $project = config('services.naija_kitchen.firebase_project');
        if (! $path || ! is_readable($path)) {
            return null;
        }

        $key = json_decode((string) file_get_contents($path), true);
        if (! is_array($key) || empty($key['client_email']) || empty($key['private_key']) || ! $project) {
            return null;
        }

        return [
            'client_email' => $key['client_email'],
            'private_key' => $key['private_key'],
            'token_uri' => $key['token_uri'] ?? 'https://oauth2.googleapis.com/token',
            'project_id' => $project, // the key may belong to another Google Cloud project, as the Play one does
        ];
    }
}
