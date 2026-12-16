<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Add the rest of the cookbook. Anything already in the tables, including changes made by an admin, is left alone,
     * except that fried yam gets its plain English name first when its title is still the original one.
     */
    public function up(): void
    {
        $more = json_decode(file_get_contents(database_path('data/naija-kitchen-more-recipes.json')), true, flags: JSON_THROW_ON_ERROR);
        $timestamps = ['created_at' => now(), 'updated_at' => now()];
        $encode = fn (array $value): string => json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        $knownIngredients = DB::table('naija_kitchen_ingredients')->pluck('name')->mapWithKeys(fn (string $name): array => [mb_strtolower($name) => true]);
        $knownRecipes = DB::table('naija_kitchen_recipes')->pluck('recipe_id')->flip();

        $ingredients = collect($more['ingredients'])
            ->reject(fn (array $ingredient): bool => $knownIngredients->has(mb_strtolower($ingredient['name'])))
            ->map(fn (array $ingredient): array => [
                'name' => $ingredient['name'],
                'group' => $ingredient['group'],
                'keeps_days' => $ingredient['days'],
                'is_basic' => $ingredient['basic'],
                ...$timestamps,
            ]);

        $recipes = collect($more['recipes'])
            ->reject(fn (array $recipe): bool => $knownRecipes->has($recipe['id']))
            ->map(fn (array $recipe): array => [
                'recipe_id' => $recipe['id'],
                'number' => $recipe['n'],
                'title' => $recipe['title'],
                'local_name' => $recipe['local'],
                'category' => $recipe['cat'],
                'origin' => $recipe['origin'],
                'region' => $recipe['region'],
                'minutes' => $recipe['time'],
                'serves_amount' => $recipe['serves'][0],
                'serves_label' => $recipe['serves'][1],
                'about' => $recipe['about'],
                'storage' => $recipe['storage'],
                'ingredients' => $encode($recipe['ings']),
                'steps' => $encode($recipe['steps']),
                'serve_with' => $encode($recipe['serve']),
                'tips' => $encode($recipe['tips']),
                'roles' => $encode($recipe['role']),
                'items' => $encode($recipe['items']),
                'status' => ($recipe['hidden'] ?? false) ? 'hidden' : 'published',
                ...$timestamps,
            ]);

        DB::transaction(function () use ($ingredients, $recipes): void {
            $ingredients->chunk(50)->each(fn ($chunk) => DB::table('naija_kitchen_ingredients')->insert($chunk->values()->all()));
            $recipes->chunk(25)->each(fn ($chunk) => DB::table('naija_kitchen_recipes')->insert($chunk->values()->all()));

            DB::table('naija_kitchen_recipes')
                ->where('recipe_id', 'r150')
                ->where('title', 'Dundun (Fried Yam — Street Style)')
                ->update(['title' => 'Fried Yam (Dundun — Street Style)', 'updated_at' => now()]);
        });

        Cache::forget('naija-kitchen:catalogue');
    }

    /**
     * The recipes stay: phones already hold them, and people's likes and timetables point to them.
     */
    public function down(): void {}
};
