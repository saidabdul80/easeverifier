<?php

use App\Models\NaijaKitchenBoard;
use App\Models\NaijaKitchenDevice;
use App\Models\NaijaKitchenPlan;
use App\Models\NaijaKitchenRecipe;
use App\Models\NaijaKitchenSubscription;
use App\Models\NaijaKitchenUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;

if (getenv('DB_CONNECTION') !== 'sqlite' || getenv('DB_DATABASE') !== ':memory:') {
    throw new RuntimeException('Naija Kitchen tests require sqlite :memory: before Laravel boots.');
}

uses(RefreshDatabase::class);

const PUSH_API = '/api/naija-kitchen/v1';
const FCM_SEND = 'https://fcm.test/v1/projects/naijakitchen-test/messages:send';

/** A made-up Firebase key, so no request ever reaches Google. */
function fakeFirebase(mixed $send = null, string $setting = 'firebase_credentials'): void
{
    Http::fake(['https://oauth.test/token' => Http::response(['access_token' => 'fcm-access', 'expires_in' => 3600]), FCM_SEND => $send ?? Http::response(['name' => 'projects/x/messages/1'])]);
    $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($key, $pem);
    $path = tempnam(sys_get_temp_dir(), 'nk-fcm');
    file_put_contents($path, json_encode(['project_id' => 'naijakitchen-test', 'client_email' => 'push@naijakitchen-test.iam.gserviceaccount.com', 'private_key' => $pem, 'token_uri' => 'https://oauth.test/token']));
    config(["services.naija_kitchen.{$setting}" => $path, 'services.naija_kitchen.firebase_project' => 'naijakitchen-test', 'services.naija_kitchen.fcm_api' => 'https://fcm.test/v1/projects']);
}

/** @return array<int, array<string, mixed>> what was sent to Firebase */
function sentPushes(): array
{
    return Http::recorded(fn (Request $request) => $request->url() === FCM_SEND)->map(fn (array $pair) => $pair[0]->data()['message'])->values()->all();
}

beforeEach(function () {
    $this->withoutVite();
    Cache::flush();
    $this->travelTo('2026-12-29 10:00:00');
    Http::preventStrayRequests();
    Role::findOrCreate('admin');
    $this->admin = tap(User::factory()->create(['name' => 'Kitchen Admin']))->assignRole('admin');
    $this->ada = NaijaKitchenUser::factory()->create(['name' => 'Ada Obi', 'email' => 'ada@example.com']);
    $this->tunde = NaijaKitchenUser::factory()->create(['name' => 'Tunde Bello', 'email' => 'tunde@example.com']);
    $this->adaToken = $this->ada->issueToken();
    $this->tundeToken = $this->tunde->issueToken();
});

function dodo(): NaijaKitchenRecipe
{
    return NaijaKitchenRecipe::query()->where('recipe_id', 'r145')->firstOrFail();
}

/** The admin form's input for a recipe as it is now, with changes. */
function formFor(NaijaKitchenRecipe $recipe, array $changes = []): array
{
    return [
        'title' => $recipe->title, 'local_name' => $recipe->local_name, 'category' => $recipe->category, 'origin' => $recipe->origin, 'region' => $recipe->region,
        'minutes' => $recipe->minutes, 'serves_amount' => $recipe->serves_amount, 'serves_label' => $recipe->serves_label, 'about' => $recipe->about, 'storage' => $recipe->storage,
        'ingredients' => $recipe->ingredients, 'steps' => array_map(fn (array $step) => ['title' => $step[0], 'text' => $step[1]], $recipe->steps),
        'serve_with' => $recipe->serve_with, 'tips' => $recipe->tips, 'roles' => $recipe->roles,
        'items' => array_map(fn (array $item) => ['name' => $item['n'], 'kind' => $item['k'], 'swaps' => $item['s'] ?? null], $recipe->items),
        'status' => $recipe->status, 'video' => $recipe->video ? "https://youtu.be/{$recipe->video}" : null,
        ...$changes,
    ];
}

it('ships the Dodo video and sends it to phones', function () {
    expect(dodo()->video)->toBe('X3WIyXLU11I');
    $sent = collect($this->getJson(PUSH_API.'/catalogue')->json('data.recipes'))->firstWhere('id', 'r145');
    expect($sent['video'])->toBe('X3WIyXLU11I')
        ->and(collect($this->getJson(PUSH_API.'/catalogue')->json('data.recipes'))->firstWhere('id', 'r128'))->not->toHaveKey('video');
});

it('reads the YouTube links people paste', function (string $link, ?string $id) {
    expect(NaijaKitchenRecipe::videoId($link))->toBe($id);
})->with([
    ['https://youtu.be/X3WIyXLU11I', 'X3WIyXLU11I'],
    ['https://youtu.be/X3WIyXLU11I?si=abc123', 'X3WIyXLU11I'],
    ['https://www.youtube.com/watch?v=X3WIyXLU11I&t=30s', 'X3WIyXLU11I'],
    ['youtube.com/watch?feature=share&v=X3WIyXLU11I', 'X3WIyXLU11I'],
    ['https://m.youtube.com/shorts/X3WIyXLU11I', 'X3WIyXLU11I'],
    ['https://www.youtube.com/embed/X3WIyXLU11I', 'X3WIyXLU11I'],
    ['X3WIyXLU11I', 'X3WIyXLU11I'],
    ['', null],
    ['https://vimeo.com/123456', null],
    ['https://youtube.com.evil.test/watch?v=X3WIyXLU11I', null],
    ['https://youtu.be/short', null],
]);

it('lets the admin change the video, refuses a link that is not YouTube, and can take it off', function () {
    $recipe = dodo();
    $this->actingAs($this->admin)->put("/admin/naija-kitchen/recipes/{$recipe->id}", formFor($recipe, ['video' => 'https://vimeo.com/1']))->assertSessionHasErrors('video');

    $this->actingAs($this->admin)->put("/admin/naija-kitchen/recipes/{$recipe->id}", formFor($recipe, ['video' => 'https://www.youtube.com/watch?v=abcdefghijk']))->assertSessionHasNoErrors();
    expect($recipe->refresh()->video)->toBe('abcdefghijk');
    expect(collect($this->getJson(PUSH_API.'/catalogue')->json('data.recipes'))->firstWhere('id', 'r145')['video'])->toBe('abcdefghijk');

    $this->actingAs($this->admin)->put("/admin/naija-kitchen/recipes/{$recipe->id}", formFor($recipe, ['video' => null]))->assertSessionHasNoErrors();
    expect($recipe->refresh()->video)->toBeNull()->and(sentPushes())->toBe([]);
});

it('keeps phones for whoever signed in on them last, and forgets one on signing out', function () {
    $token = str_repeat('f', 152);
    $this->withToken($this->adaToken)->putJson(PUSH_API.'/devices', ['token' => $token, 'platform' => 'android'])->assertOk();
    $this->withToken($this->adaToken)->putJson(PUSH_API.'/devices', ['token' => $token])->assertOk();
    expect($this->ada->devices()->count())->toBe(1);

    $this->withToken($this->tundeToken)->putJson(PUSH_API.'/devices', ['token' => $token])->assertOk();
    expect($this->ada->devices()->count())->toBe(0)->and($this->tunde->devices()->count())->toBe(1);

    $this->withoutToken()->putJson(PUSH_API.'/devices', ['token' => $token])->assertUnauthorized();
    $this->withToken($this->tundeToken)->putJson(PUSH_API.'/devices', ['token' => 'short'])->assertUnprocessable();

    $this->withoutToken()->deleteJson(PUSH_API.'/devices', ['token' => $token])->assertOk(); // signed out already
    expect(NaijaKitchenDevice::query()->count())->toBe(0);
});

it('tells everyone about a new video, or changes to a recipe, only when the admin asks', function () {
    fakeFirebase();
    $recipe = dodo();

    $this->actingAs($this->admin)->put("/admin/naija-kitchen/recipes/{$recipe->id}", formFor($recipe, ['minutes' => 25]))->assertSessionHasNoErrors();
    expect(sentPushes())->toBe([]); // a change nobody was told about

    $this->actingAs($this->admin)->put("/admin/naija-kitchen/recipes/{$recipe->id}", formFor($recipe, ['minutes' => 30, 'notify' => true]))->assertSessionHasNoErrors();
    expect(sentPushes())->toHaveCount(1)->and(sentPushes()[0]['notification'])->toBe(['title' => 'Updated recipe: Dodo', 'body' => 'We\'ve improved this recipe. Tap to see what\'s new.'])
        ->and(sentPushes()[0]['data'])->toBe(['open' => 'r145', 'refresh' => 'recipes'])
        ->and(sentPushes()[0]['android']['notification']['channel_id'])->toBe('news'); // same video as before, so not "New video"

    $this->actingAs($this->admin)->put("/admin/naija-kitchen/recipes/{$recipe->id}", formFor($recipe, ['video' => 'https://youtu.be/abcdefghijk', 'notify' => false]))->assertSessionHasNoErrors();
    expect(sentPushes())->toHaveCount(1);

    $this->actingAs($this->admin)->put("/admin/naija-kitchen/recipes/{$recipe->id}", formFor($recipe, ['video' => 'https://youtu.be/bcdefghijkl', 'notify' => true]))
        ->assertSessionHas('success', fn (string $message) => str_contains($message, 'Everyone with the app was sent a notification.'));

    expect(array_slice(sentPushes(), 1))->toBe([[
        'topic' => 'all',
        'notification' => ['title' => 'New video: Dodo', 'body' => 'Watch how it\'s made, step by step, in Naija Kitchen.'],
        'data' => ['open' => 'r145', 'refresh' => 'recipes'],
        'android' => ['priority' => 'high', 'notification' => ['channel_id' => 'videos', 'icon' => 'ic_stat_icon', 'color' => '#0B5D35']],
    ]]);
    Http::assertSent(fn (Request $request) => $request->url() === FCM_SEND && $request->hasHeader('Authorization', 'Bearer fcm-access'));
});

it('tells everyone about a recipe going into the app, and one shown again as updated', function () {
    fakeFirebase();
    $this->actingAs($this->admin)->post('/admin/naija-kitchen/recipes', [...formFor(dodo(), ['title' => 'Ofe Nsala (White Soup)', 'video' => null, 'status' => 'draft']), 'notify' => true])->assertSessionHasNoErrors();
    $draft = NaijaKitchenRecipe::query()->latest('id')->firstOrFail();
    expect(sentPushes())->toBe([]);

    $this->actingAs($this->admin)->put("/admin/naija-kitchen/recipes/{$draft->id}", formFor($draft, ['status' => 'published', 'notify' => true]))->assertSessionHasNoErrors();
    expect(sentPushes())->toHaveCount(1)->and(sentPushes()[0]['notification']['title'])->toBe('New recipe: Ofe Nsala')
        ->and(sentPushes()[0]['data'])->toBe(['open' => $draft->recipe_id, 'refresh' => 'recipes'])
        ->and(sentPushes()[0]['android']['notification']['channel_id'])->toBe('news');

    $this->actingAs($this->admin)->put("/admin/naija-kitchen/recipes/{$draft->id}", formFor($draft->refresh(), ['status' => 'hidden']))->assertSessionHasNoErrors();
    $this->actingAs($this->admin)->put("/admin/naija-kitchen/recipes/{$draft->id}", formFor($draft->refresh(), ['status' => 'published', 'notify' => true]))->assertSessionHasNoErrors();
    expect(sentPushes())->toHaveCount(2)->and(sentPushes()[1]['notification']['title'])->toBe('Updated recipe: Ofe Nsala');
});

it('sends with the Google Play key when Firebase has no key of its own', function () {
    config(['services.naija_kitchen.firebase_credentials' => null]);
    fakeFirebase(setting: 'play_credentials');
    $recipe = dodo();

    $this->actingAs($this->admin)->put("/admin/naija-kitchen/recipes/{$recipe->id}", formFor($recipe, ['video' => 'https://youtu.be/bcdefghijkl', 'notify' => true]))
        ->assertSessionHas('success', fn (string $message) => str_contains($message, 'Everyone with the app was sent a notification.'));
    expect(sentPushes())->toHaveCount(1); // to the Firebase project, not the key's own
});

it('says so, and sends nothing, before Firebase is set up', function () {
    $recipe = dodo();
    $this->actingAs($this->admin)->put("/admin/naija-kitchen/recipes/{$recipe->id}", formFor($recipe, ['video' => 'https://youtu.be/bcdefghijkl', 'notify' => true]))
        ->assertSessionHas('success', fn (string $message) => str_contains($message, 'Firebase isn\'t set up'));
    expect(sentPushes())->toBe([]); // and nothing at all left the server: stray requests would have failed
});

it('tells people when something is shared with them, and others when it changes, at most every half hour', function () {
    fakeFirebase();
    NaijaKitchenPlan::factory()->create();
    NaijaKitchenSubscription::factory()->create(['naija_kitchen_user_id' => $this->tunde->id, 'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth()]);
    NaijaKitchenDevice::create(['naija_kitchen_user_id' => $this->ada->id, 'token' => str_repeat('a', 40)]);
    NaijaKitchenDevice::create(['naija_kitchen_user_id' => $this->tunde->id, 'token' => str_repeat('t', 40)]);

    $board = $this->withToken($this->adaToken)->postJson(PUSH_API.'/shares/list', ['data' => ['name' => 'Saturday market', 'items' => []]])->assertCreated()->json('data');
    $this->withToken($this->adaToken)->postJson(PUSH_API."/shares/{$board['id']}/members", ['email' => 'tunde@example.com'])->assertOk();
    expect(sentPushes())->toHaveCount(1)->and(sentPushes()[0])->toMatchArray([
        'token' => str_repeat('t', 40),
        'notification' => ['title' => 'Ada Obi shared the shopping list "Saturday market" with you', 'body' => 'Open Naija Kitchen to see it.'],
        'data' => ['open' => "shared:{$board['id']}", 'kind' => 'list'],
    ]);

    $this->withToken($this->adaToken)->postJson(PUSH_API."/shares/{$board['id']}/members", ['email' => 'tunde@example.com'])->assertOk(); // already in
    $this->withToken($this->tundeToken)->putJson(PUSH_API."/shares/{$board['id']}", ['data' => ['name' => 'Saturday market', 'items' => [['name' => 'Rice']]], 'version' => 1])->assertOk();
    $this->withToken($this->tundeToken)->putJson(PUSH_API."/shares/{$board['id']}", ['data' => ['name' => 'Saturday market', 'items' => [['name' => 'Beans']]], 'version' => 2])->assertOk();
    expect(sentPushes())->toHaveCount(2)->and(sentPushes()[1]['token'])->toBe(str_repeat('a', 40))
        ->and(sentPushes()[1]['notification']['title'])->toBe('Tunde Bello changed the shopping list "Saturday market"');

    $this->travel(31)->minutes();
    $this->withToken($this->tundeToken)->putJson(PUSH_API."/shares/{$board['id']}", ['data' => ['name' => 'Saturday market', 'items' => []], 'version' => 3])->assertOk();
    expect(sentPushes())->toHaveCount(3);
    expect(NaijaKitchenBoard::query()->count())->toBe(1);
});

it('tells someone given Premium, and forgets phones Firebase no longer knows', function () {
    fakeFirebase(Http::sequence()->push(['name' => 'ok'])->push(['error' => ['code' => 404, 'message' => 'Requested entity was not found.', 'details' => [['errorCode' => 'UNREGISTERED']]]], 404));
    NaijaKitchenDevice::create(['naija_kitchen_user_id' => $this->ada->id, 'token' => str_repeat('a', 40)]);
    NaijaKitchenDevice::create(['naija_kitchen_user_id' => $this->ada->id, 'token' => str_repeat('b', 40)]);

    $this->actingAs($this->admin)->post("/admin/naija-kitchen/users/{$this->ada->id}/premium", ['days' => 30])->assertSessionHasNoErrors();

    expect(sentPushes())->toHaveCount(2)->and(sentPushes()[0]['notification'])->toBe(['title' => 'You have Premium', 'body' => 'Enjoy everything in Naija Kitchen until 28 Jan 2027.'])
        ->and(sentPushes()[0]['android']['notification']['channel_id'])->toBe('account')
        ->and($this->ada->devices()->pluck('token')->all())->toBe([str_repeat('a', 40)]);
});
