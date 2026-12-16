<?php

use App\Models\NaijaKitchenEvent;
use App\Models\NaijaKitchenFeedback;
use App\Models\NaijaKitchenReaction;
use App\Models\NaijaKitchenToken;
use App\Models\NaijaKitchenUser;
use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

if (getenv('DB_CONNECTION') !== 'sqlite' || getenv('DB_DATABASE') !== ':memory:') {
    throw new RuntimeException('Naija Kitchen tests require sqlite :memory: before Laravel boots.');
}

uses(RefreshDatabase::class);

const KITCHEN_API = '/api/naija-kitchen/v1';

function kitchenKey(string $name = 'google'): OpenSSLAsymmetricKey
{
    static $keys = [];

    return $keys[$name] ??= openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
}

function fakeGoogleKeys(): void
{
    $rsa = openssl_pkey_get_details(kitchenKey())['rsa'];

    Http::fake(['www.googleapis.com/oauth2/v3/certs' => Http::response(['keys' => [[
        'kid' => 'test-key', 'kty' => 'RSA', 'alg' => 'RS256', 'use' => 'sig',
        'n' => JWT::urlsafeB64Encode($rsa['n']), 'e' => JWT::urlsafeB64Encode($rsa['e']),
    ]]])]);
}

function googleToken(array $claims = [], string $signedBy = 'google'): string
{
    openssl_pkey_export(kitchenKey($signedBy), $privateKey);

    return JWT::encode([
        'iss' => 'https://accounts.google.com', 'aud' => 'kitchen-client', 'sub' => '1001',
        'email' => 'Ada@gmail.com', 'email_verified' => true, 'name' => 'Ada Obi',
        'picture' => 'https://lh3.googleusercontent.com/a/ada', 'iat' => time(), 'exp' => time() + 3600,
        ...$claims,
    ], $privateKey, 'RS256', 'test-key');
}

function kitchenAdmin(): User
{
    Role::findOrCreate('admin');

    return tap(User::factory()->create())->assignRole('admin');
}

beforeEach(function () {
    $this->withoutVite();
    Cache::flush();
    Http::preventStrayRequests();
    config(['services.naija_kitchen.google_client_ids' => ['kitchen-client']]);
});

it('signs a Google user in without creating an EaseVerifier account', function () {
    fakeGoogleKeys();

    $response = $this->postJson(KITCHEN_API.'/auth/google', ['id_token' => googleToken(), 'app_version' => '1.1'])
        ->assertSuccessful()
        ->assertJsonPath('data.user.name', 'Ada Obi')
        ->assertJsonPath('data.user.email', 'ada@gmail.com');

    $token = $response->json('data.token');
    expect(User::query()->count())->toBe(0)
        ->and(NaijaKitchenUser::query()->count())->toBe(1)
        ->and(NaijaKitchenToken::query()->sole()->token_hash)->toBe(hash('sha256', $token))->not->toBe($token);

    $this->withToken($token)->getJson(KITCHEN_API.'/me')->assertSuccessful()->assertJsonPath('data.user.email', 'ada@gmail.com');
});

it('recognises a returning user by Google id even when their email changes', function () {
    fakeGoogleKeys();

    $this->postJson(KITCHEN_API.'/auth/google', ['id_token' => googleToken()])->assertSuccessful();
    $this->postJson(KITCHEN_API.'/auth/google', ['id_token' => googleToken(['email' => 'ada.new@gmail.com'])])->assertSuccessful();

    expect(NaijaKitchenUser::query()->sole()->email)->toBe('ada.new@gmail.com');
});

it('rejects Google tokens that are not valid for this app', function (array $claims, string $signedBy) {
    fakeGoogleKeys();

    $this->postJson(KITCHEN_API.'/auth/google', ['id_token' => googleToken($claims, $signedBy)])
        ->assertUnauthorized()
        ->assertJsonPath('error_code', 'INVALID_GOOGLE_TOKEN');

    expect(NaijaKitchenUser::query()->count())->toBe(0);
})->with([
    'signed by someone else' => [[], 'attacker'],
    'made for another app' => [['aud' => 'another-app'], 'google'],
    'wrong issuer' => [['iss' => 'https://evil.example'], 'google'],
    'expired' => [['iat' => time() - 7200, 'exp' => time() - 3600], 'google'],
    'unverified email' => [['email_verified' => false], 'google'],
]);

it('rejects every sign-in while no Google client id is configured', function () {
    fakeGoogleKeys();
    config(['services.naija_kitchen.google_client_ids' => []]);

    $this->postJson(KITCHEN_API.'/auth/google', ['id_token' => googleToken()])->assertUnauthorized();
});

it('rejects nonsense tokens and reports when Google is unreachable', function () {
    fakeGoogleKeys();
    $this->postJson(KITCHEN_API.'/auth/google', ['id_token' => 'nonsense'])->assertUnauthorized();
    $this->postJson(KITCHEN_API.'/auth/google', [])->assertUnprocessable();
});

it('answers with service unavailable when Google keys cannot be fetched', function () {
    Http::fake(['*' => Http::response('', 500)]);

    $this->postJson(KITCHEN_API.'/auth/google', ['id_token' => googleToken()])
        ->assertServiceUnavailable()
        ->assertJsonPath('error_code', 'GOOGLE_UNAVAILABLE');
});

it('requires a current token for personal endpoints', function (string $method, string $path) {
    $user = NaijaKitchenUser::factory()->create();
    $expired = $user->issueToken();
    $user->tokens()->update(['expires_at' => now()->subMinute()]);

    $this->json($method, KITCHEN_API.$path)->assertUnauthorized();
    $this->withToken($expired)->json($method, KITCHEN_API.$path)->assertUnauthorized();
})->with([['GET', '/me'], ['DELETE', '/me'], ['POST', '/auth/logout'], ['PUT', '/recipes/r128/reaction'], ['POST', '/events'], ['POST', '/feedback']]);

it('signs out only the current phone', function () {
    $user = NaijaKitchenUser::factory()->create();
    [$first, $second] = [$user->issueToken(), $user->issueToken()];

    $this->withToken($first)->postJson(KITCHEN_API.'/auth/logout')->assertSuccessful();
    $this->withToken($first)->getJson(KITCHEN_API.'/me')->assertUnauthorized();
    $this->withToken($second)->getJson(KITCHEN_API.'/me')->assertSuccessful();
});

it('saves, changes and clears a like and rating', function () {
    $user = NaijaKitchenUser::factory()->create();
    $this->withToken($user->issueToken());
    $url = KITCHEN_API.'/recipes/r128/reaction';

    $this->putJson($url, ['liked' => true, 'rating' => null, 'title' => 'Jollof Rice'])->assertSuccessful();
    $this->putJson($url, ['liked' => true, 'rating' => 5, 'title' => 'Jollof Rice'])->assertSuccessful();
    expect($user->reactions()->sole())->liked->toBeTrue()->rating->toBe(5);

    $this->putJson($url, ['liked' => false, 'rating' => null, 'title' => 'Jollof Rice'])->assertSuccessful();
    expect($user->reactions()->count())->toBe(0);

    $this->putJson($url, ['liked' => true, 'rating' => 6, 'title' => 'Jollof Rice'])->assertUnprocessable();
    $this->putJson(KITCHEN_API.'/recipes/u-private/reaction', ['liked' => true, 'rating' => 1, 'title' => 'Mine'])->assertNotFound();
});

it('publishes recipe totals without personal data', function () {
    NaijaKitchenReaction::factory()->create(['rating' => 5]);
    NaijaKitchenReaction::factory()->create(['rating' => 4, 'liked' => false]);

    $this->getJson(KITCHEN_API.'/recipes')
        ->assertSuccessful()
        ->assertExactJson(['success' => true, 'data' => ['r128' => ['likes' => 1, 'average' => 4.5, 'ratings' => 2]]]);
});

it('records usage once, even when the phone resends it, and corrects wrong clocks', function () {
    $this->freezeSecond();
    $user = NaijaKitchenUser::factory()->create();
    $this->withToken($user->issueToken());
    $events = [
        ['uuid' => (string) Str::uuid(), 'type' => 'recipe_view', 'recipe_id' => 'r128', 'recipe_title' => 'Jollof Rice', 'occurred_at' => now()->subHour()->toISOString()],
        ['uuid' => (string) Str::uuid(), 'type' => 'app_open', 'occurred_at' => now()->addYear()->toISOString()],
    ];

    $this->postJson(KITCHEN_API.'/events', ['events' => $events])->assertSuccessful();
    $this->postJson(KITCHEN_API.'/events', ['events' => $events])->assertSuccessful();

    expect($user->events()->count())->toBe(2)
        ->and($user->events()->where('type', 'app_open')->sole()->occurred_at->equalTo(now()))->toBeTrue();

    $this->postJson(KITCHEN_API.'/events', ['events' => [['uuid' => (string) Str::uuid(), 'type' => 'spying', 'occurred_at' => now()->toISOString()]]])->assertUnprocessable();
});

it('saves feedback once when resent', function () {
    $user = NaijaKitchenUser::factory()->create();
    $this->withToken($user->issueToken());
    $feedback = ['uuid' => (string) Str::uuid(), 'category' => 'idea', 'message' => 'Please add Ofe Nsala'];

    $this->postJson(KITCHEN_API.'/feedback', $feedback)->assertCreated();
    $this->postJson(KITCHEN_API.'/feedback', $feedback)->assertSuccessful();
    $this->postJson(KITCHEN_API.'/feedback', ['message' => ''])->assertUnprocessable();

    expect($user->feedback()->sole()->message)->toBe('Please add Ofe Nsala');
});

it('deletes everything about a user who deletes their account, and nobody else', function () {
    $user = NaijaKitchenUser::factory()->create();
    NaijaKitchenReaction::factory()->for($user, 'user')->create();
    NaijaKitchenEvent::factory()->for($user, 'user')->create();
    NaijaKitchenFeedback::factory()->for($user, 'user')->create();
    $kept = NaijaKitchenFeedback::factory()->create();

    $this->withToken($user->issueToken())->deleteJson(KITCHEN_API.'/me')->assertSuccessful();

    expect(NaijaKitchenUser::query()->sole()->id)->toBe($kept->naija_kitchen_user_id)
        ->and(NaijaKitchenReaction::query()->count() + NaijaKitchenEvent::query()->count() + NaijaKitchenToken::query()->count())->toBe(0)
        ->and(NaijaKitchenFeedback::query()->sole()->id)->toBe($kept->id);
});

it('shows users, recipes and feedback to admins', function () {
    $user = NaijaKitchenUser::factory()->create(['name' => 'Ada Obi']);
    NaijaKitchenUser::factory()->create(['name' => 'Bola Ade', 'last_seen_at' => now()->subDay()]);
    NaijaKitchenReaction::factory()->for($user, 'user')->create(['rating' => 4]);
    NaijaKitchenEvent::factory()->for($user, 'user')->create();
    NaijaKitchenEvent::factory()->for($user, 'user')->count(2)->create(['type' => 'recipe_view', 'recipe_id' => 'r128', 'recipe_title' => 'Jollof Rice']);
    $feedback = NaijaKitchenFeedback::factory()->for($user, 'user')->create();
    $this->actingAs(kitchenAdmin());

    $this->get('/admin/naija-kitchen')->assertInertia(fn (Assert $page) => $page
        ->component('Admin/NaijaKitchen/Index')
        ->where('stats.users', 2)->where('stats.likes', 1)->where('stats.average_rating', 4)->where('stats.new_feedback', 1)
        ->has('activity.values', 30)->where('activity.values.29', 1)
        ->has('users.data', 2)
        ->where('users.data.0.name', 'Ada Obi')->where('users.data.0.opens_count', 1)->where('users.data.0.views_count', 2)
        ->missing('users.data.0.google_id'));

    $this->get('/admin/naija-kitchen?search=bola')->assertInertia(fn (Assert $page) => $page->has('users.data', 1));
    $this->get('/admin/naija-kitchen?tab=recipes')->assertInertia(fn (Assert $page) => $page
        ->where('recipes.0.title', 'Jollof Rice (Nigerian Party Jollof)')->where('recipes.0.views', 2)->where('recipes.0.likes', 1)->where('recipes.0.average', 4));
    $this->get('/admin/naija-kitchen?tab=feedback&status=new')->assertInertia(fn (Assert $page) => $page
        ->has('feedback.data', 1)->where('feedback.data.0.user.name', 'Ada Obi'));
    $this->get("/admin/naija-kitchen/users/{$user->id}")->assertInertia(fn (Assert $page) => $page
        ->component('Admin/NaijaKitchen/Show')->has('reactions', 1)->has('events', 3)->has('feedback', 1));

    $this->post("/admin/naija-kitchen/feedback/{$feedback->id}/toggle")->assertRedirect();
    expect($feedback->fresh()->reviewed_at)->not->toBeNull();
});

it('keeps the admin pages away from customers and guests', function () {
    Role::findOrCreate('customer');
    $user = NaijaKitchenUser::factory()->create();

    $this->get('/admin/naija-kitchen')->assertRedirect('/login');

    $this->actingAs(tap(User::factory()->create())->assignRole('customer'));
    $this->get('/admin/naija-kitchen')->assertForbidden();
    $this->get("/admin/naija-kitchen/users/{$user->id}")->assertForbidden();
});
