<?php

namespace App\Services\NaijaKitchen;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * A request the app should explain to the person, such as a coupon that has expired.
 */
class KitchenRefusal extends RuntimeException
{
    public function __construct(string $message, public string $errorCode = 'REFUSED', public int $status = 422)
    {
        parent::__construct($message);
    }

    public function report(): bool
    {
        return true;
    }

    public function render(): JsonResponse
    {
        return response()->json(['success' => false, 'error' => $this->getMessage(), 'error_code' => $this->errorCode], $this->status);
    }
}
