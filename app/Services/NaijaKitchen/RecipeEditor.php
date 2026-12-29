<?php

namespace App\Services\NaijaKitchen;

use App\Models\NaijaKitchenIngredient;
use App\Models\NaijaKitchenRecipe;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RecipeEditor
{
    /**
     * Create a recipe, or update the one given, from validated admin input.
     *
     * @param  array<string, mixed>  $input
     */
    public function save(array $input, ?NaijaKitchenRecipe $recipe = null): NaijaKitchenRecipe
    {
        return DB::transaction(function () use ($input, $recipe): NaijaKitchenRecipe {
            $recipe ??= $this->newRecipe();

            $recipe->fill([
                ...Arr::except($input, ['steps', 'items', 'video', 'notify']),
                ...(array_key_exists('video', $input) ? ['video' => NaijaKitchenRecipe::videoId($input['video'])] : []),
                'minutes' => $input['minutes'] ?? 0,
                'steps' => array_map(fn (array $step): array => [(string) ($step['title'] ?? ''), $step['text']], array_values($input['steps'])),
                'items' => $this->items(array_values($input['items'])),
            ])->save();

            return $recipe;
        });
    }

    private function newRecipe(): NaijaKitchenRecipe
    {
        $lastNumber = (int) NaijaKitchenRecipe::query()->lockForUpdate()->max('number');

        $recipe = new NaijaKitchenRecipe;
        $recipe->number = max(NaijaKitchenRecipe::FIRST_NEW_NUMBER, $lastNumber + 1);
        $recipe->recipe_id = 'r'.$recipe->number;

        return $recipe;
    }

    /**
     * @param  array<int, array{name: string, kind: string, swaps?: array<int, string>|null}>  $items
     * @return array<int, array<string, mixed>>
     */
    private function items(array $items): array
    {
        $names = $this->properNames(collect($items)->flatMap(fn (array $item): array => [$item['name'], ...($item['swaps'] ?? [])])->all());

        return array_map(function (array $item) use ($names): array {
            $name = $names[Str::lower(trim($item['name']))];
            $swaps = collect($item['swaps'] ?? [])->map(fn (string $swap): string => $names[Str::lower(trim($swap))])
                ->unique()->reject(fn (string $swap): bool => $swap === $name)->values()->all();

            return ['n' => $name, 'k' => $item['kind'], ...($swaps ? ['s' => $swaps] : [])];
        }, $items);
    }

    /**
     * Match names to known ingredients whatever the capitals, and add the ones that are new.
     *
     * @param  array<int, string>  $names
     * @return array<string, string>
     */
    private function properNames(array $names): array
    {
        $known = NaijaKitchenIngredient::query()->pluck('name')->mapWithKeys(fn (string $name): array => [Str::lower($name) => $name])->all();

        foreach ($names as $name) {
            $key = Str::lower(trim($name));
            $known[$key] ??= NaijaKitchenIngredient::create(['name' => Str::ucfirst(trim($name)), 'group' => 'Other'])->name;
        }

        return $known;
    }
}
