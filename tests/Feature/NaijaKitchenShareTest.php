<?php

use App\Models\NaijaKitchenBoard;
use App\Models\NaijaKitchenPlan;
use App\Models\NaijaKitchenSubscription;
use App\Models\NaijaKitchenUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

if (getenv('DB_CONNECTION') !== 'sqlite' || getenv('DB_DATABASE') !== ':memory:') {
    throw new RuntimeException('Naija Kitchen tests require sqlite :memory: before Laravel boots.');
}

uses(RefreshDatabase::class);

const SHARE_API = '/api/naija-kitchen/v1/shares';

beforeEach(function () {
    Cache::flush();
    $this->travelTo('2026-12-16 10:00:00');
    NaijaKitchenPlan::factory()->create();
    $this->ada = NaijaKitchenUser::factory()->create(['name' => 'Ada Obi', 'email' => 'ada@example.com']);
    $this->tunde = NaijaKitchenUser::factory()->create(['name' => 'Tunde Bello', 'email' => 'Tunde@Example.com']);
    $this->adaToken = $this->ada->issueToken();
    $this->tundeToken = $this->tunde->issueToken();
});

function shareWeek(): array
{
    return ['slots' => ['0-lunch' => ['ids' => ['r128'], 'pinned' => true], '1-dinner' => ['ids' => ['r101', 'c-mine']]], 'foods' => [['id' => 'c-mine', 'title' => 'Mama Soup', 'cat' => 'Soups', 'time' => 40]]];
}

function sharedPlan(): NaijaKitchenBoard
{
    $board = test()->withToken(test()->adaToken)->postJson(SHARE_API.'/plan', ['data' => shareWeek()])->assertCreated()->json('data');

    return NaijaKitchenBoard::findOrFail($board['id']);
}

function givePremium(NaijaKitchenUser $user): void
{
    NaijaKitchenSubscription::factory()->create(['naija_kitchen_user_id' => $user->id, 'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth()]);
}

it('starts sharing with what the owner has and never overwrites a shared copy', function () {
    $board = sharedPlan();
    expect($board->data['slots']['0-lunch']['ids'])->toBe(['r128'])->and($board->version)->toBe(1);

    $this->withToken($this->adaToken)->postJson(SHARE_API.'/plan', ['data' => ['slots' => []]])->assertOk()->assertJsonPath('data.data.slots.0-lunch.ids', ['r128']);
    $this->withToken($this->adaToken)->postJson(SHARE_API.'/shop', ['data' => []])->assertNotFound();
});

it('adds people by email, whatever the case, and only real app users', function () {
    $board = sharedPlan();

    $this->withToken($this->adaToken)->postJson(SHARE_API."/{$board->id}/members", ['email' => ' tunde@example.COM '])
        ->assertOk()->assertJsonPath('data.members.0.name', 'Tunde Bello');
    $this->withToken($this->adaToken)->postJson(SHARE_API."/{$board->id}/members", ['email' => 'nobody@example.com'])
        ->assertUnprocessable()->assertJsonPath('message', fn (string $message) => str_contains($message, 'Nobody uses Naija Kitchen'));
    $this->withToken($this->adaToken)->postJson(SHARE_API."/{$board->id}/members", ['email' => 'ada@example.com'])->assertUnprocessable();
    $this->withToken($this->tundeToken)->postJson(SHARE_API."/{$board->id}/members", ['email' => 'ada@example.com'])->assertNotFound();

    expect($board->members()->count())->toBe(1);
});

it('lets people join with a code, typed any way, until it runs out', function () {
    $board = sharedPlan();
    $code = $this->withToken($this->adaToken)->postJson(SHARE_API."/{$board->id}/code")->assertOk()->json('data.code');
    expect($code)->toHaveLength(8)->and($this->withToken($this->adaToken)->postJson(SHARE_API."/{$board->id}/code")->json('data.code'))->toBe($code);

    $this->withToken($this->adaToken)->postJson(SHARE_API.'/join', ['code' => $code])->assertUnprocessable();
    $this->withToken($this->tundeToken)->postJson(SHARE_API.'/join', ['code' => 'naijakitchen:'.strtolower(substr($code, 0, 4).' '.substr($code, 4))])
        ->assertOk()->assertJsonPath('data.owner.name', 'Ada Obi')->assertJsonPath('data.can_edit', false);

    $this->travel(25)->hours();
    $late = NaijaKitchenUser::factory()->create();
    $this->withToken($late->issueToken())->postJson(SHARE_API.'/join', ['code' => $code])->assertUnprocessable();
    $this->withToken($this->tundeToken)->postJson(SHARE_API."/{$board->id}/code")->assertNotFound();
});

it('shows shared boards to everyone but lets only Premium change them', function () {
    $board = sharedPlan();
    $board->members()->attach($this->tunde->id);

    $this->withToken($this->tundeToken)->getJson(SHARE_API)->assertOk()
        ->assertJsonPath('data.shared.0.data.foods.0.title', 'Mama Soup')
        ->assertJsonPath('data.shared.0.can_edit', false)
        ->assertJsonPath('data.shared.0.members', null);
    $this->withToken($this->tundeToken)->putJson(SHARE_API."/{$board->id}", ['data' => ['slots' => []], 'version' => 1])
        ->assertForbidden()->assertJsonPath('message', 'Get Premium to make changes to a shared timetable.');

    givePremium($this->tunde);
    $this->withToken($this->tundeToken)->getJson(SHARE_API)->assertJsonPath('data.shared.0.can_edit', true);
    $this->withToken($this->tundeToken)->putJson(SHARE_API."/{$board->id}", ['data' => ['slots' => ['2-breakfast' => ['ids' => ['r1']]]], 'version' => 1])
        ->assertOk()->assertJsonPath('data.version', 2)->assertJsonPath('data.changed_by', 'Tunde Bello');

    $this->withToken($this->adaToken)->putJson(SHARE_API."/{$board->id}", ['data' => ['slots' => []], 'version' => 1])
        ->assertStatus(409)->assertJsonPath('data.version', 2)->assertJsonPath('data.data.slots.2-breakfast.ids', ['r1']);
    $this->withToken($this->adaToken)->putJson(SHARE_API."/{$board->id}", ['data' => ['slots' => []], 'version' => 2])->assertOk()->assertJsonPath('data.version', 3);
    $this->withToken($this->adaToken)->getJson(SHARE_API)->assertJsonPath('data.mine.0.members.0.email', 'Tunde@Example.com');
});

it('keeps strangers out of a board', function () {
    $board = sharedPlan();
    $stranger = NaijaKitchenUser::factory()->create();
    givePremium($stranger);

    $this->withToken($stranger->issueToken())->putJson(SHARE_API."/{$board->id}", ['data' => ['slots' => []]])->assertNotFound();
    $this->flushHeaders()->getJson(SHARE_API)->assertUnauthorized();
});

it('lets someone leave, the owner take people off, and the owner stop sharing', function () {
    $board = sharedPlan();
    $other = NaijaKitchenUser::factory()->create();
    $board->members()->attach([$this->tunde->id, $other->id]);

    $this->withToken($this->tundeToken)->deleteJson(SHARE_API."/{$board->id}/members/{$other->id}")->assertNotFound();
    $this->withToken($this->tundeToken)->deleteJson(SHARE_API."/{$board->id}/leave")->assertOk();
    $this->withToken($this->adaToken)->deleteJson(SHARE_API."/{$board->id}/members/{$other->id}")->assertOk();
    expect($board->members()->count())->toBe(0);

    $this->withToken($this->tundeToken)->deleteJson(SHARE_API."/{$board->id}")->assertNotFound();
    $this->withToken($this->adaToken)->deleteJson(SHARE_API."/{$board->id}")->assertOk();
    expect(NaijaKitchenBoard::count())->toBe(0);
});

it('shares a shopping list and refuses oversized or malformed data', function () {
    $this->withToken($this->adaToken)->postJson(SHARE_API.'/list', ['data' => ['items' => [['name' => 'Tomatoes', 'got' => true, 'price' => 1500], ['name' => 'Rice', 'got' => false, 'price' => 0]]]])
        ->assertCreated()->assertJsonPath('data.kind', 'list')->assertJsonPath('data.data.items.0.price', 1500);

    $this->withToken($this->adaToken)->postJson(SHARE_API.'/plan', ['data' => ['items' => [['name' => str_repeat('x', 81)]]]])->assertUnprocessable();
    $this->withToken($this->adaToken)->postJson(SHARE_API.'/plan', ['data' => ['foods' => collect(range(1, 50))->map(fn (int $n): array => ['id' => "c{$n}", 'title' => str_repeat('y', 120)])->all(), 'pad' => str_repeat('z', 60000)]])
        ->assertUnprocessable()->assertJsonValidationErrors(['data' => 'This is too big to share.']);
});

it('shares each shopping list on its own', function () {
    $share = fn (array $body) => $this->withToken($this->adaToken)->postJson(SHARE_API.'/list', $body);
    $market = $share(['ref' => 'l-market', 'data' => ['name' => 'Market', 'items' => [['name' => 'Rice', 'got' => false, 'price' => 2000]]]])
        ->assertCreated()->assertJsonPath('data.ref', 'l-market')->assertJsonPath('data.data.name', 'Market')->json('data.id');
    $party = $share(['ref' => 'l-party', 'data' => ['name' => 'Party', 'items' => []]])->assertCreated()->json('data.id');

    expect($party)->not->toBe($market);
    $share(['ref' => 'l-market', 'data' => ['name' => 'Other', 'items' => []]])->assertOk()->assertJsonPath('data.id', $market)->assertJsonPath('data.data.name', 'Market');

    NaijaKitchenBoard::findOrFail($party)->members()->attach($this->tunde->id);
    $this->withToken($this->tundeToken)->getJson(SHARE_API)->assertJsonCount(1, 'data.shared')->assertJsonPath('data.shared.0.data.name', 'Party');
    $this->withToken($this->adaToken)->deleteJson(SHARE_API."/{$party}")->assertOk();
    expect(NaijaKitchenBoard::pluck('id')->all())->toBe([$market]);
});

it('still gives the first version of the app its one list and everyone one timetable', function () {
    $start = fn (string $kind, array $body) => $this->withToken($this->adaToken)->postJson(SHARE_API."/{$kind}", $body);
    $old = $start('list', ['data' => ['items' => [['name' => 'Rice']]]])->assertCreated()->assertJsonPath('data.ref', '')->json('data.id');

    $start('list', ['data' => ['items' => []]])->assertOk()->assertJsonPath('data.id', $old);
    $plan = $start('plan', ['data' => shareWeek()])->assertCreated()->json('data.id');
    $start('plan', ['ref' => 'another', 'data' => ['slots' => []]])->assertOk()->assertJsonPath('data.id', $plan);
});

it('refuses a bad list ref and more shared lists than anyone needs', function () {
    $share = fn (string $ref) => $this->withToken($this->adaToken)->postJson(SHARE_API.'/list', ['ref' => $ref, 'data' => ['name' => 'List', 'items' => []]]);
    $share('no spaces')->assertUnprocessable();
    $share(str_repeat('a', 41))->assertUnprocessable();

    foreach (range(1, NaijaKitchenBoard::MAX_LISTS) as $n) {
        $this->ada->boards()->create(['kind' => 'list', 'ref' => "l{$n}", 'data' => ['items' => []], 'version' => 1]);
    }

    $share('one-more')->assertUnprocessable()->assertJsonPath('message', fn (string $message) => str_contains($message, 'up to 30 lists'));
    $share('l1')->assertOk();
});
