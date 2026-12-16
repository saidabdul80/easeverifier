<?php

namespace App\Http\Controllers\Api\NaijaKitchen;

use App\Http\Controllers\Controller;
use App\Http\Requests\NaijaKitchen\SendFeedbackRequest;
use Illuminate\Http\JsonResponse;

class FeedbackController extends Controller
{
    public function store(SendFeedbackRequest $request): JsonResponse
    {
        $feedback = $request->attributes->get('naijaKitchenUser')->feedback()->firstOrCreate(
            ['uuid' => $request->input('uuid')],
            $request->safe()->only(['category', 'message', 'app_version']),
        );

        return response()->json(['success' => true], $feedback->wasRecentlyCreated ? 201 : 200);
    }
}
