<?php

namespace App\Http\Controllers\Api\NaijaKitchen;

use App\Http\Controllers\Controller;
use App\Http\Requests\NaijaKitchen\SaveReactionRequest;
use App\Models\NaijaKitchenReaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class RecipeController extends Controller
{
    /**
     * Likes and average ratings for every recipe. Public, and holds no personal data.
     */
    public function index(): JsonResponse
    {
        $recipes = Cache::remember('naija-kitchen:recipe-ratings', now()->addMinutes(5), fn (): array => NaijaKitchenReaction::query()
            ->selectRaw('recipe_id, SUM(CASE WHEN liked THEN 1 ELSE 0 END) as likes, AVG(rating) as average, COUNT(rating) as ratings')
            ->groupBy('recipe_id')
            ->get()
            ->mapWithKeys(fn (NaijaKitchenReaction $row): array => [$row->recipe_id => [
                'likes' => (int) $row->likes,
                'average' => $row->average === null ? null : round((float) $row->average, 1),
                'ratings' => (int) $row->ratings,
            ]])
            ->all());

        return response()->json(['success' => true, 'data' => (object) $recipes]);
    }

    public function react(SaveReactionRequest $request, string $recipeId): JsonResponse
    {
        $reactions = $request->attributes->get('naijaKitchenUser')->reactions();
        $isLiked = $request->boolean('liked');
        $rating = $request->input('rating');

        if (! $isLiked && $rating === null) {
            $reactions->where('recipe_id', $recipeId)->delete();
        } else {
            $reactions->updateOrCreate(['recipe_id' => $recipeId], [
                'recipe_title' => $request->input('title'),
                'liked' => $isLiked,
                'rating' => $rating,
            ]);
        }

        return response()->json(['success' => true]);
    }
}
