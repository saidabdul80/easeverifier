<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('naija_kitchen_ingredients', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            $table->string('group', 40);
            $table->unsignedSmallInteger('keeps_days')->nullable();
            $table->boolean('is_basic')->default(false);
            $table->timestamps();
        });

        Schema::create('naija_kitchen_recipes', function (Blueprint $table) {
            $table->id();
            $table->string('recipe_id', 20)->unique();
            $table->unsignedInteger('number')->unique();
            $table->string('title', 150);
            $table->string('local_name', 150)->nullable();
            $table->string('category', 60)->index();
            $table->string('origin', 150)->nullable();
            $table->string('region', 150)->nullable();
            $table->unsignedSmallInteger('minutes')->default(0);
            $table->string('serves_amount', 20)->nullable();
            $table->string('serves_label', 20)->nullable();
            $table->text('about')->nullable();
            $table->text('storage')->nullable();
            $table->json('ingredients');
            $table->json('steps');
            $table->json('serve_with');
            $table->json('tips');
            $table->json('roles');
            $table->json('items');
            $table->string('status', 10)->default('draft')->index();
            $table->timestamps();
        });

        $this->addStartingRecipes();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('naija_kitchen_recipes');
        Schema::dropIfExists('naija_kitchen_ingredients');
    }

    /**
     * Start with the recipes that ship inside the mobile app, under the same ids, so likes and timetables keep working.
     */
    private function addStartingRecipes(): void
    {
        $catalogue = json_decode(file_get_contents(database_path('data/naija-kitchen-recipes.json')), true, flags: JSON_THROW_ON_ERROR);
        $timestamps = ['created_at' => now(), 'updated_at' => now()];
        $encode = fn (array $value): string => json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        DB::table('naija_kitchen_ingredients')->insert(array_map(fn (array $ingredient): array => [
            'name' => $ingredient['name'],
            'group' => $ingredient['group'],
            'keeps_days' => $ingredient['days'],
            'is_basic' => $ingredient['basic'],
            ...$timestamps,
        ], $catalogue['ingredients']));

        $recipes = array_map(fn (array $recipe): array => [
            'recipe_id' => $recipe['id'],
            'number' => $recipe['n'],
            'title' => $recipe['title'],
            'local_name' => $recipe['local'] ?? null,
            'category' => $recipe['cat'],
            'origin' => $recipe['origin'] ?? null,
            'region' => $recipe['region'] ?? null,
            'minutes' => $recipe['time'] ?? 0,
            'serves_amount' => $recipe['serves'][0] ?? null,
            'serves_label' => $recipe['serves'][1] ?? null,
            'about' => $recipe['about'] ?? null,
            'storage' => $recipe['storage'] ?? null,
            'ingredients' => $encode($recipe['ings'] ?? []),
            'steps' => $encode($recipe['steps'] ?? []),
            'serve_with' => $encode($recipe['serve'] ?? []),
            'tips' => $encode($recipe['tips'] ?? []),
            'roles' => $encode($recipe['role'] ?? []),
            'items' => $encode($recipe['items']),
            'status' => 'published',
            ...$timestamps,
        ], $catalogue['recipes']);

        foreach (array_chunk($recipes, 25) as $chunk) {
            DB::table('naija_kitchen_recipes')->insert($chunk);
        }
    }
};
