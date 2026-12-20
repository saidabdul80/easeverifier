<?php

namespace App\Http\Controllers\Api\AshMirror;

use App\Http\Controllers\Controller;
use App\Services\AshMirror\MirrorAds;
use Illuminate\Http\JsonResponse;

class ConfigController extends Controller
{
    /**
     * What the app may show. It has no accounts, so this is the same for everyone and holds nothing private.
     */
    public function __invoke(MirrorAds $ads): JsonResponse
    {
        return response()->json(['success' => true, 'data' => ['ads' => $ads->forApp()]]);
    }
}
