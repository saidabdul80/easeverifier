<?php

namespace App\Http\Controllers\Api\NaijaKitchen;

use App\Http\Controllers\Controller;
use App\Http\Requests\NaijaKitchen\RecordEventsRequest;
use App\Models\NaijaKitchenEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

class EventController extends Controller
{
    private const OLDEST_DAYS = 60;

    /**
     * Save usage the phone collected, possibly while offline. Safe to resend.
     */
    public function store(RecordEventsRequest $request): JsonResponse
    {
        $userId = $request->attributes->get('naijaKitchenUser')->id;
        $now = now();

        $events = collect($request->validated('events'))->map(fn (array $event): array => [
            'naija_kitchen_user_id' => $userId,
            'uuid' => $event['uuid'],
            'type' => $event['type'],
            'recipe_id' => $event['recipe_id'] ?? null,
            'recipe_title' => $event['recipe_title'] ?? null,
            'occurred_at' => Carbon::parse($event['occurred_at'])
                ->setTimezone(config('app.timezone'))
                ->max($now->copy()->subDays(self::OLDEST_DAYS))
                ->min($now),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        NaijaKitchenEvent::query()->insertOrIgnore($events->all());

        return response()->json(['success' => true]);
    }
}
