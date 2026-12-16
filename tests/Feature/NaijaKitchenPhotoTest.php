<?php

use App\Models\NaijaKitchenRecipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

if (getenv('DB_CONNECTION') !== 'sqlite' || getenv('DB_DATABASE') !== ':memory:') {
    throw new RuntimeException('Naija Kitchen tests require sqlite :memory: before Laravel boots.');
}

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    Cache::flush();
    Storage::fake('local');
    Role::findOrCreate('admin');
    $this->admin = tap(User::factory()->create())->assignRole('admin');
    $this->jollof = NaijaKitchenRecipe::query()->firstWhere('recipe_id', 'r128');
});

function appRecipe(string $id): array
{
    return collect(test()->getJson('/api/naija-kitchen/v1/catalogue')->json('data.recipes'))->firstWhere('id', $id);
}

it('saves an uploaded photo in both sizes and sends it to phones', function () {
    expect(appRecipe('r128'))->not->toHaveKey('photo');
    $before = $this->getJson('/api/naija-kitchen/v1/catalogue')->json('data.version');

    $this->actingAs($this->admin)->post("/admin/naija-kitchen/recipes/{$this->jollof->id}/photo", [
        'photo' => UploadedFile::fake()->image('jollof.jpg', 1600, 900),
        'credit' => 'Ada Obi, CC BY-SA 4.0',
    ])->assertSessionHasNoErrors()->assertSessionHas('success');

    $name = $this->jollof->refresh()->photo;
    expect($name)->toMatch('/^r128-[a-z0-9]{8}$/');
    expect(getimagesizefromstring(Storage::disk('local')->get("naija-kitchen/photos/{$name}.webp"))[0])->toBe(720)
        ->and(getimagesizefromstring(Storage::disk('local')->get("naija-kitchen/photos/{$name}-s.webp"))[1])->toBe(240);

    $sent = appRecipe('r128');
    expect($sent['photo'])->toEndWith("/api/naija-kitchen/v1/photos/{$name}.webp")->and($sent['credit'])->toBe('Ada Obi, CC BY-SA 4.0')
        ->and($this->getJson('/api/naija-kitchen/v1/catalogue')->json('data.version'))->not->toBe($before);

    $this->get("/api/naija-kitchen/v1/photos/{$name}-s.webp")->assertOk()
        ->assertHeader('Content-Type', 'image/webp')
        ->assertHeader('Cache-Control', 'immutable, max-age=31536000, public');
});

it('replaces and removes photos without leaving old files behind', function () {
    $this->actingAs($this->admin);
    $this->post("/admin/naija-kitchen/recipes/{$this->jollof->id}/photo", ['photo' => UploadedFile::fake()->image('a.png', 900, 900)]);
    $first = $this->jollof->refresh()->photo;

    $this->post("/admin/naija-kitchen/recipes/{$this->jollof->id}/photo", ['photo' => UploadedFile::fake()->image('b.jpg', 900, 700)]);
    $second = $this->jollof->refresh()->photo;
    expect($second)->not->toBe($first)->and(Storage::disk('local')->exists("naija-kitchen/photos/{$first}.webp"))->toBeFalse();
    $this->get("/api/naija-kitchen/v1/photos/{$first}.webp")->assertNotFound();

    $this->delete("/admin/naija-kitchen/recipes/{$this->jollof->id}/photo")->assertSessionHas('success');
    expect($this->jollof->refresh()->photo)->toBeNull()->and(Storage::disk('local')->files('naija-kitchen/photos'))->toBe([])
        ->and(appRecipe('r128'))->not->toHaveKey('photo');
});

it('refuses files that are not photos, or too small to look sharp', function (UploadedFile $file, string $error) {
    $this->actingAs($this->admin)->post("/admin/naija-kitchen/recipes/{$this->jollof->id}/photo", ['photo' => $file])
        ->assertSessionHasErrors(['photo' => $error]);
    expect($this->jollof->refresh()->photo)->toBeNull();
})->with([
    'a document' => fn () => [UploadedFile::fake()->create('menu.pdf', 100, 'application/pdf'), 'Use a JPG, PNG or WebP photo.'],
    'a tiny photo' => fn () => [UploadedFile::fake()->image('small.jpg', 300, 200), 'Use a photo at least 480 by 320 pixels, so it stays sharp.'],
]);

it('keeps photo changes to admins and serves only photo file names', function () {
    $this->post("/admin/naija-kitchen/recipes/{$this->jollof->id}/photo", ['photo' => UploadedFile::fake()->image('a.jpg', 900, 600)])->assertRedirect('/login');

    Role::findOrCreate('customer');
    $this->actingAs(tap(User::factory()->create())->assignRole('customer'));
    $this->post("/admin/naija-kitchen/recipes/{$this->jollof->id}/photo", ['photo' => UploadedFile::fake()->image('a.jpg', 900, 600)])->assertForbidden();
    $this->delete("/admin/naija-kitchen/recipes/{$this->jollof->id}/photo")->assertForbidden();

    $this->get('/api/naija-kitchen/v1/photos/..%2F..%2F.env')->assertNotFound();
    $this->get('/api/naija-kitchen/v1/photos/r128-abcdefgh.webp')->assertNotFound();
});

it('shows the photo on the admin form', function () {
    $this->actingAs($this->admin)->post("/admin/naija-kitchen/recipes/{$this->jollof->id}/photo", ['photo' => UploadedFile::fake()->image('a.jpg', 900, 600), 'credit' => 'Me']);

    $this->get("/admin/naija-kitchen/recipes/{$this->jollof->id}/edit")->assertOk()
        ->assertInertia(fn ($page) => $page->component('Admin/NaijaKitchen/RecipeForm')
            ->where('photoUrl', fn (string $url) => str_ends_with($url, $this->jollof->refresh()->photo.'.webp'))
            ->where('recipe.photo_credit', 'Me'));
});
