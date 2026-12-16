<?php

namespace App\Http\Controllers\Api\NaijaKitchen;

use App\Http\Controllers\Controller;
use App\Http\Requests\NaijaKitchen\GoogleSignInRequest;
use App\Models\NaijaKitchenReaction;
use App\Models\NaijaKitchenUser;
use App\Services\NaijaKitchen\GoogleIdTokenVerifier;
use App\Services\NaijaKitchen\PremiumAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

class AuthController extends Controller
{
    public function __construct(private PremiumAccess $premium) {}

    public function google(GoogleSignInRequest $request, GoogleIdTokenVerifier $verifier): JsonResponse
    {
        try {
            $profile = $verifier->verify($request->string('id_token')->toString());
        } catch (Throwable $exception) {
            report($exception);

            return $this->failed('Google sign-in is unavailable right now. Try again shortly.', 'GOOGLE_UNAVAILABLE', 503);
        }

        if (! $profile) {
            return $this->failed('We could not confirm your Google account. Try again.', 'INVALID_GOOGLE_TOKEN', 401);
        }

        $user = NaijaKitchenUser::updateOrCreate(['google_id' => $profile['google_id']], [
            'name' => Str::limit($profile['name'], 250, ''),
            'email' => Str::lower($profile['email']),
            'avatar_url' => Str::startsWith((string) $profile['avatar_url'], 'https://') ? Str::limit($profile['avatar_url'], 500, '') : null,
            'app_version' => $request->input('app_version'),
            'last_seen_at' => now(),
        ]);

        $user->tokens()->where('expires_at', '<=', now())->delete();

        return response()->json(['success' => true, 'data' => [
            'token' => $user->issueToken(),
            ...$this->account($user),
        ]]);
    }

    public function show(Request $request): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $this->account($request->attributes->get('naijaKitchenUser'))]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->attributes->get('naijaKitchenToken')->delete();

        return response()->json(['success' => true]);
    }

    /**
     * Permanently delete the account with its likes, ratings, usage and feedback.
     */
    public function destroy(Request $request): JsonResponse
    {
        $request->attributes->get('naijaKitchenUser')->delete();

        return response()->json(['success' => true]);
    }

    /**
     * @return array{user: array<string, string|null>, reactions: array<int, array<string, mixed>>, access: array<string, mixed>}
     */
    private function account(NaijaKitchenUser $user): array
    {
        return [
            'user' => $user->only(['name', 'email', 'avatar_url']),
            'reactions' => $user->reactions()->get()
                ->map(fn (NaijaKitchenReaction $reaction): array => $reaction->only(['recipe_id', 'liked', 'rating']))
                ->all(),
            'access' => $this->premium->state($user),
        ];
    }

    private function failed(string $message, string $code, int $status): JsonResponse
    {
        return response()->json(['success' => false, 'error' => $message, 'error_code' => $code], $status);
    }
}
