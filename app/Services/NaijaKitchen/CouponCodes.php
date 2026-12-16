<?php

namespace App\Services\NaijaKitchen;

use App\Models\NaijaKitchenCoupon;
use App\Models\NaijaKitchenUser;
use Illuminate\Support\Str;

/**
 * Codes that are easy to read out and type. Invite codes and coupons share one box in the app, so they never overlap.
 */
class CouponCodes
{
    /** No 0/O, 1/I/L, 5/S, 8/B, or vowels that could spell a word. */
    private const LETTERS = 'CDFGHJKMNPQRTVWXYZ234679';

    public function unique(int $length, string $prefix = ''): string
    {
        do {
            $code = $prefix;
            for ($index = 0; $index < $length; $index++) {
                $code .= self::LETTERS[random_int(0, strlen(self::LETTERS) - 1)];
            }
        } while ($this->taken($code));

        return $code;
    }

    public function taken(string $code): bool
    {
        return NaijaKitchenCoupon::query()->where('code', $code)->exists() || NaijaKitchenUser::query()->where('referral_code', $code)->exists();
    }

    public static function clean(?string $code): string
    {
        return Str::upper((string) preg_replace('/\s+/', '', (string) $code));
    }
}
