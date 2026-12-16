<?php

namespace App\Http\Middleware;

use App\Models\NaijaKitchenToken;
use App\Models\NaijaKitchenUser;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class NaijaKitchenAuthentication
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = NaijaKitchenToken::findActive($request->bearerToken());

        if (! $token) {
            return response()->json([
                'success' => false,
                'error' => 'Please sign in again.',
                'error_code' => 'UNAUTHENTICATED',
            ], 401);
        }

        if (! $token->user->last_seen_at?->gt(now()->subMinutes(5))) {
            $token->user->update(['last_seen_at' => now()]);
            $token->update(['expires_at' => now()->addDays(NaijaKitchenUser::TOKEN_LIFETIME_DAYS)]);
        }

        $request->attributes->set('naijaKitchenUser', $token->user);
        $request->attributes->set('naijaKitchenToken', $token);

        return $next($request);
    }
}
