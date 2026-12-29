<?php

namespace App\Services\NaijaKitchen;

use App\Models\NaijaKitchenIngredient;
use App\Models\NaijaKitchenRecipe;
use Illuminate\Support\Facades\Cache;

/**
 * Everything the mobile app needs to show and match recipes, with a version that changes only when the content does.
 */
class RecipeCatalogue
{
    private const CACHE_KEY = 'naija-kitchen:catalogue:2';

    /**
     * Part of the version: raising it makes every phone download the recipes again even though nothing changed.
     * Needed once after an app release reads a field older apps dropped (2: videos, which app 1.1 saved without).
     */
    private const REVISION = 2;

    /** The app ignores a catalogue whose layout it does not know. */
    private const SCHEMA = 2;

    /**
     * @return array<string, mixed>
     */
    public function get(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addHour(), function (): array {
            $content = [
                'schema' => self::SCHEMA,
                'cats' => NaijaKitchenRecipe::CATEGORIES,
                'ingredients' => NaijaKitchenIngredient::query()->orderBy('id')->get()
                    ->map(fn (NaijaKitchenIngredient $ingredient): array => [
                        'name' => $ingredient->name,
                        'group' => $ingredient->group,
                        'days' => $ingredient->keeps_days,
                        'basic' => $ingredient->is_basic,
                    ])->all(),
                // Hidden recipes are included so timetables that already use them keep working
                'recipes' => NaijaKitchenRecipe::query()->where('status', '!=', NaijaKitchenRecipe::DRAFT)->orderBy('id')->get()
                    ->map(fn (NaijaKitchenRecipe $recipe): array => $recipe->toAppArray())->all(),
            ];

            return ['version' => md5(self::REVISION.json_encode($content)), ...$content];
        });
    }

    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
