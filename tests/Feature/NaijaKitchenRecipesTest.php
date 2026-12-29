<?php

use App\Models\NaijaKitchenEvent;
use App\Models\NaijaKitchenIngredient;
use App\Models\NaijaKitchenRecipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

if (getenv('DB_CONNECTION') !== 'sqlite' || getenv('DB_DATABASE') !== ':memory:') {
    throw new RuntimeException('Naija Kitchen tests require sqlite :memory: before Laravel boots.');
}

uses(RefreshDatabase::class);

const CATALOGUE = '/api/naija-kitchen/v1/catalogue';

function recipeInput(array $changes = []): array
{
    return [
        'title' => 'Ofe Nsala (White Soup)', 'local_name' => null, 'category' => 'Soups', 'origin' => 'Igbo', 'region' => 'South East',
        'minutes' => 50, 'serves_amount' => '4–6', 'serves_label' => 'Serves', 'about' => 'A light soup.', 'storage' => null,
        'ingredients' => ['1 medium catfish', '4 slices of yam', 'Utazi leaves (optional)'],
        'steps' => [['title' => 'Boil', 'text' => 'Boil the yam until soft.'], ['title' => null, 'text' => 'Add the fish.']],
        'serve_with' => ['Pounded yam'], 'tips' => [], 'roles' => ['soup'],
        'items' => [
            ['name' => 'catfish', 'kind' => 'main', 'swaps' => ['Chicken', 'CATFISH', 'chicken']],
            ['name' => 'Yam', 'kind' => 'need', 'swaps' => null],
            ['name' => 'nsala spice', 'kind' => 'opt', 'swaps' => []],
        ],
        'status' => 'published',
        ...$changes,
    ];
}

beforeEach(function () {
    $this->withoutVite();
    Cache::flush();
    Role::findOrCreate('admin');
    $this->admin = tap(User::factory()->create())->assignRole('admin');
});

it('starts with the recipes that ship in the app, unchanged', function () {
    $read = fn (string $file): array => json_decode(file_get_contents(database_path("data/{$file}.json")), true);
    [$first, $more] = [$read('naija-kitchen-recipes'), $read('naija-kitchen-more-recipes')];
    $shipped = [...$more, 'ingredients' => [...$first['ingredients'], ...$more['ingredients']], 'recipes' => [...$first['recipes'], ...$more['recipes']]];
    $sent = $this->getJson(CATALOGUE)->assertSuccessful()->assertJsonPath('data.changed', true)->json('data');

    expect($sent['schema'])->toBe($shipped['schema'])
        ->and($sent['cats'])->toBe($shipped['cats'])
        ->and($sent['ingredients'])->toBe($shipped['ingredients'])
        ->and(count($sent['recipes']))->toBe(459)
        ->and(collect($sent['recipes'])->where('hidden', true)->pluck('id')->all())->toBe(['r275', 'r329', 'r388', 'r390', 'r394', 'r400', 'r423', 'r460']);

    // Dodo is the one recipe with more than the files: its video, added later
    foreach ($shipped['recipes'] as $index => $recipe) {
        expect($sent['recipes'][$index])->toEqual(['hidden' => false, ...$recipe, ...($recipe['id'] === 'r145' ? ['video' => 'X3WIyXLU11I'] : [])]);
    }
});

it('sends recipes only when something has changed', function () {
    $version = $this->getJson(CATALOGUE)->json('data.version');
    $this->getJson(CATALOGUE.'?version='.$version)->assertExactJson(['success' => true, 'data' => ['oldest_app' => null, 'changed' => false, 'version' => $version]]);

    NaijaKitchenRecipe::query()->firstWhere('recipe_id', 'r128')->update(['minutes' => 91]);

    $this->getJson(CATALOGUE.'?version='.$version)->assertJsonPath('data.changed', true);
});

it('lets an admin add a food that reaches the app', function () {
    $this->actingAs($this->admin)->post('/admin/naija-kitchen/recipes', recipeInput())
        ->assertSessionHasNoErrors()->assertRedirect('/admin/naija-kitchen?tab=recipes');

    $sent = collect($this->getJson(CATALOGUE)->json('data.recipes'))->last();

    expect($sent)->id->toBe('r1000')->n->toBe(1000)->title->toBe('Ofe Nsala (White Soup)')->hidden->toBeFalse()->local->toBe('')
        ->steps->toBe([['Boil', 'Boil the yam until soft.'], ['', 'Add the fish.']])
        ->items->toBe([['n' => 'Catfish', 'k' => 'main', 's' => ['Chicken']], ['n' => 'Yam', 'k' => 'need'], ['n' => 'Nsala spice', 'k' => 'opt']])
        ->and(NaijaKitchenIngredient::query()->where('name', 'Nsala spice')->value('group'))->toBe('Other')
        ->and(NaijaKitchenIngredient::query()->where('name', 'like', 'catfish')->count())->toBe(1);

    $this->post('/admin/naija-kitchen/recipes', recipeInput(['title' => 'Second']));
    expect(NaijaKitchenRecipe::query()->firstWhere('title', 'Second')->recipe_id)->toBe('r1001');
});

it('keeps drafts out of the app and lets them be unfinished', function () {
    $empty = ['ingredients' => [], 'steps' => [], 'items' => [], 'minutes' => null, 'status' => 'draft'];
    $this->actingAs($this->admin)->post('/admin/naija-kitchen/recipes', recipeInput($empty))->assertSessionHasNoErrors();

    $draft = NaijaKitchenRecipe::query()->firstWhere('status', 'draft');
    expect($this->getJson(CATALOGUE)->json('data.recipes'))->toHaveCount(459);

    $this->put("/admin/naija-kitchen/recipes/{$draft->id}", recipeInput([...$empty, 'status' => 'published']))
        ->assertSessionHasErrors(['ingredients', 'steps', 'items', 'minutes']);

    $this->delete("/admin/naija-kitchen/recipes/{$draft->id}")->assertRedirect();
    expect($draft->fresh())->toBeNull();
});

it('hides a published recipe without removing it from phones', function () {
    $recipe = NaijaKitchenRecipe::query()->firstWhere('recipe_id', 'r128');
    $this->actingAs($this->admin);

    $this->put("/admin/naija-kitchen/recipes/{$recipe->id}", recipeInput(['status' => 'hidden']))->assertSessionHasNoErrors();
    expect(collect($this->getJson(CATALOGUE)->json('data.recipes'))->firstWhere('id', 'r128')['hidden'])->toBeTrue();

    $this->put("/admin/naija-kitchen/recipes/{$recipe->id}", recipeInput(['status' => 'draft']))->assertSessionHasErrors('status');
    $this->delete("/admin/naija-kitchen/recipes/{$recipe->id}")->assertSessionHas('error');
    expect($recipe->fresh()->status)->toBe('hidden');
});

it('refuses recipes the app could not use', function (array $changes, string $error) {
    $this->actingAs($this->admin)->post('/admin/naija-kitchen/recipes', recipeInput($changes))->assertSessionHasErrors($error);
})->with([
    'no main ingredient' => [['items' => [['name' => 'Yam', 'kind' => 'need', 'swaps' => []]]], 'items'],
    'same item twice' => [['items' => [['name' => 'Yam', 'kind' => 'main', 'swaps' => []], ['name' => 'yam', 'kind' => 'need', 'swaps' => []]]], 'items.0.name'],
    'unknown category' => [['category' => 'Pizza'], 'category'],
    'unknown role' => [['roles' => ['dessert']], 'roles.0'],
    'empty step' => [['steps' => [['title' => 'Boil', 'text' => '']]], 'steps.0.text'],
    'items that are not a list' => [['items' => ['Yam']], 'items.0'],
    'no cooking time' => [['minutes' => 0], 'minutes'],
]);

it('updates ingredient details used by the app', function () {
    $salt = NaijaKitchenIngredient::query()->firstWhere('name', 'Salt');

    $this->actingAs($this->admin)->put("/admin/naija-kitchen/ingredients/{$salt->id}", ['group' => 'Other', 'keeps_days' => 9, 'is_basic' => false])->assertSessionHasNoErrors();
    expect(collect($this->getJson(CATALOGUE)->json('data.ingredients'))->firstWhere('name', 'Salt'))->toBe(['name' => 'Salt', 'group' => 'Other', 'days' => 9, 'basic' => false]);

    $this->put("/admin/naija-kitchen/ingredients/{$salt->id}", ['group' => 'Nope', 'keeps_days' => 0, 'is_basic' => 'x'])->assertSessionHasErrors(['group', 'keeps_days', 'is_basic']);
});

it('lists recipes with usage and ingredients with use counts', function () {
    NaijaKitchenEvent::factory()->create(['type' => 'recipe_cooked', 'recipe_id' => 'r128', 'recipe_title' => 'Jollof Rice']);
    $this->actingAs($this->admin);

    $this->get('/admin/naija-kitchen?tab=recipes')->assertInertia(fn (Assert $page) => $page
        ->has('recipes', 459)
        ->where('recipes', fn ($recipes) => collect($recipes)->firstWhere('recipe_id', 'r128')['cooked'] === 1));
    $this->get('/admin/naija-kitchen?tab=ingredients')->assertInertia(fn (Assert $page) => $page
        ->where('ingredients', fn ($ingredients) => collect($ingredients)->firstWhere('name', 'Egusi (melon seeds)')['recipes'] === 19));
    $this->get('/admin/naija-kitchen/recipes/create')->assertInertia(fn (Assert $page) => $page->component('Admin/NaijaKitchen/RecipeForm')->where('recipe', null)->has('categories', 13));
    $recipe = NaijaKitchenRecipe::query()->firstOrFail();
    $this->get("/admin/naija-kitchen/recipes/{$recipe->id}/edit")->assertInertia(fn (Assert $page) => $page->where('recipe.title', $recipe->title));
});

it('keeps recipe editing away from everyone but admins', function () {
    $recipe = NaijaKitchenRecipe::query()->firstOrFail();
    $this->post('/admin/naija-kitchen/recipes', recipeInput())->assertRedirect('/login');

    Role::findOrCreate('customer');
    $this->actingAs(tap(User::factory()->create())->assignRole('customer'));
    $this->get('/admin/naija-kitchen/recipes/create')->assertForbidden();
    $this->post('/admin/naija-kitchen/recipes', recipeInput())->assertForbidden();
    $this->put("/admin/naija-kitchen/recipes/{$recipe->id}", recipeInput())->assertForbidden();
    $this->delete("/admin/naija-kitchen/recipes/{$recipe->id}")->assertForbidden();
    expect(NaijaKitchenRecipe::query()->count())->toBe(459);
});

it('adds the rest of the cookbook without touching what an admin has changed', function () {
    NaijaKitchenRecipe::query()->firstWhere('recipe_id', 'r128')->update(['title' => 'My Jollof']);
    NaijaKitchenRecipe::query()->firstWhere('recipe_id', 'r5')->update(['title' => 'My Suya']);
    NaijaKitchenRecipe::query()->firstWhere('recipe_id', 'r6')->delete();
    NaijaKitchenIngredient::query()->firstWhere('name', 'Snails')->update(['name' => 'SNAILS', 'keeps_days' => 9]);

    $migration = require database_path('migrations/2026_12_16_000004_add_more_naija_kitchen_recipes.php');
    $migration->up();

    expect(NaijaKitchenRecipe::query()->count())->toBe(459)
        ->and(NaijaKitchenRecipe::query()->whereIn('recipe_id', ['r128', 'r5', 'r6'])->orderBy('number')->pluck('title')->all())->toBe(['My Suya', 'Asun (Spicy Smoked Goat Meat)', 'My Jollof'])
        ->and(NaijaKitchenIngredient::query()->where('name', 'like', 'snails')->pluck('keeps_days')->all())->toBe([9]);
});

it('hides pork and alcoholic dishes and cleans the rest, leaving what an admin rewrote', function () {
    $recipe = fn (string $id): NaijaKitchenRecipe => NaijaKitchenRecipe::query()->firstWhere('recipe_id', $id);
    $recipe('r275')->update(['status' => 'published']);
    $recipe('r388')->update(['status' => 'draft']);
    $ribs = $recipe('r187');
    $ribs->update(['ingredients' => ['1 big rack of pork or beef ribs, cut into individual pieces', ...array_slice($ribs->ingredients, 1)], 'items' => [['n' => 'Pork', 'k' => 'main'], ...array_slice($ribs->items, 1)]]);
    $chapman = $recipe('r250');
    $chapman->update([
        'ingredients' => [...$chapman->ingredients, '3 dashes of Angostura bitters — essential for authentic Chapman flavour'],
        'steps' => [...$chapman->steps, ['Adding the Bitters', 'Add 1 to 2 dashes of Angostura Bitters to each glass.']],
        'items' => [...$chapman->items, ['n' => 'Bitters', 'k' => 'opt']],
        'serve_with' => ['Its refreshing sweetness and slight bitterness cut through the spice.'],
    ]);
    $recipe('r28')->update(['serve_with' => ['Recommended pairing: Palm Wine — the quintessential Igbo pairing']]);
    $recipe('r21')->update(['serve_with' => ['My own pairing note']]);

    $migration = require database_path('migrations/2026_12_17_000008_make_naija_kitchen_recipes_halal.php');
    $migration->up();
    $migration->up();

    expect($recipe('r275')->status)->toBe('hidden')
        ->and($recipe('r388')->status)->toBe('draft')
        ->and($recipe('r187')->ingredients[0])->toBe('1 big rack of beef ribs, cut into individual pieces')
        ->and($recipe('r187')->items[0])->toBe(['n' => 'Beef', 'k' => 'main'])
        ->and(json_encode($recipe('r250')->toAppArray()))->not->toContain('Angostura bitters —')->not->toContain('Adding the Bitters')->not->toContain('"Bitters"')
        ->and($recipe('r250')->serve_with)->toBe(['Its refreshing sweetness and slight tartness cut through the spice.'])
        ->and($recipe('r28')->serve_with)->toBe(['Recommended pairing: Chilled Zobo or Kunu'])
        ->and($recipe('r21')->serve_with)->toBe(['My own pairing note']);
});

it('splits section headings from the ingredient before them, leaving what an admin rewrote', function () {
    $recipe = fn (string $id): NaijaKitchenRecipe => NaijaKitchenRecipe::query()->firstWhere('recipe_id', $id);
    $shipped = $recipe('r146')->ingredients;
    $joined = [$shipped[0], $shipped[1].' '.$shipped[2], ...array_slice($shipped, 3, 7), $shipped[10].' '.$shipped[11], ...array_slice($shipped, 12)];
    $recipe('r146')->update(['ingredients' => $joined]);
    $recipe('r135')->update(['ingredients' => ['Water and a pinch of salt FOR THE TOMATO STEW:']]);

    $migration = require database_path('migrations/2026_12_19_000009_split_joined_naija_kitchen_ingredient_lines.php');
    $migration->up();
    $migration->up();

    expect($joined)->toContain('Charcoal or a gas grill for cooking FOR THE PEPPER SAUCE (ATA):', 'Salt to taste TO SERVE:')
        ->and($recipe('r146')->ingredients)->toBe($shipped)
        ->and($recipe('r135')->ingredients)->toBe(['Water and a pinch of salt FOR THE TOMATO STEW:']);
});

it('keeps every section heading on its own line', function () {
    $joined = NaijaKitchenRecipe::all()->flatMap(fn (NaijaKitchenRecipe $recipe): array => $recipe->ingredients)
        ->filter(fn (string $line): bool => preg_match('/[a-z)] (?:FOR|TO|THE|OPTIONAL) [A-Z]{2,}.*:$/', $line) === 1);

    expect($joined->values()->all())->toBe([]);
});

it('only uses listed ingredients, categories and roles in its recipes', function () {
    $names = NaijaKitchenIngredient::query()->pluck('name');

    foreach (NaijaKitchenRecipe::all() as $recipe) {
        $used = collect($recipe->items)->flatMap(fn (array $item): array => [$item['n'], ...($item['s'] ?? [])]);

        expect($used->diff($names)->all())->toBe([], $recipe->title)
            ->and(NaijaKitchenRecipe::CATEGORIES)->toContain($recipe->category)
            ->and(array_diff($recipe->roles, NaijaKitchenRecipe::ROLES))->toBe([])
            ->and(collect($recipe->items)->contains('k', 'main'))->toBeTrue($recipe->title)
            ->and($recipe->minutes)->toBeBetween(1, 43200);
    }
});

it('tells every phone the oldest app version that may still be used', function () {
    $version = $this->getJson(CATALOGUE)->assertOk()->assertJsonPath('data.oldest_app', null)->json('data.version');

    $this->actingAs($this->admin);
    $this->put('/admin/naija-kitchen/settings/updates', ['oldest' => '1.1'])->assertSessionHasErrors('oldest');
    $this->put('/admin/naija-kitchen/settings/updates', ['oldest' => 0])->assertSessionHasErrors('oldest');
    $this->put('/admin/naija-kitchen/settings/updates', [])->assertSessionHasErrors('oldest');
    $this->put('/admin/naija-kitchen/settings/updates', ['oldest' => 3])->assertSessionHasNoErrors();

    $this->getJson(CATALOGUE)->assertJsonPath('data.oldest_app', 3)->assertJsonPath('data.version', $version);
    $this->getJson(CATALOGUE.'?version='.$version)->assertJsonPath('data.changed', false)->assertJsonPath('data.oldest_app', 3);
    $this->get('/admin/naija-kitchen?tab=updates')->assertInertia(fn (Assert $page) => $page->where('updates.oldest', 3));

    $this->put('/admin/naija-kitchen/settings/updates', ['oldest' => null])->assertSessionHasNoErrors();
    $this->getJson(CATALOGUE)->assertJsonPath('data.oldest_app', null);
});

it('lets only admins decide who must update', function () {
    $this->actingAs(User::factory()->create())->put('/admin/naija-kitchen/settings/updates', ['oldest' => 3]);

    $this->getJson(CATALOGUE)->assertJsonPath('data.oldest_app', null);
});
