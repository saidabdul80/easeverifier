<?php

use App\Models\NaijaKitchenPayment;
use App\Models\NaijaKitchenPlan;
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

const PLAY_API = '/api/naija-kitchen/v1';

beforeEach(function () {
    $this->withoutVite();
    Cache::flush();
    Http::preventStrayRequests();
    $this->travelTo('2026-12-17 10:00:00');
    $this->playFaked = false;
    $this->playAnswer = null;

    $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($key, $pem);
    $this->keyFile = tempnam(sys_get_temp_dir(), 'nk-play');
    file_put_contents($this->keyFile, json_encode(['client_email' => 'play@kitchen.iam.gserviceaccount.com', 'private_key' => $pem, 'token_uri' => 'https://oauth2.googleapis.com/token']));
    config(['services.naija_kitchen.play_credentials' => $this->keyFile, 'services.naija_kitchen.play_package' => 'ng.naijakitchen.app']);

    $this->user = NaijaKitchenUser::factory()->create();
    $this->plan = NaijaKitchenPlan::factory()->create(['play_product_id' => 'premium_1_month']);
});

afterEach(fn () => @unlink($this->keyFile));

/**
 * Google answers every purchase lookup with this purchase from now on.
 *
 * @param  array<string, mixed>  $purchase
 */
function playAnswers(array $purchase = [], int $status = 200): void
{
    test()->playAnswer = [$status, $status === 200 ? [
        'purchaseState' => 0,
        'consumptionState' => 0,
        'orderId' => 'GPA.3301-2207-1234-56789',
        'obfuscatedExternalAccountId' => test()->user->playAccount(),
        ...$purchase,
    ] : ['error' => ['code' => $status]]];

    if (test()->playFaked) {
        return;
    }

    test()->playFaked = true;
    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(['access_token' => 'ya29.kitchen', 'expires_in' => 3599]),
        'androidpublisher.googleapis.com/*:consume' => Http::response(null, 204),
        'androidpublisher.googleapis.com/*' => fn () => Http::response(test()->playAnswer[1], test()->playAnswer[0]),
    ]);
}

function reportPurchase(NaijaKitchenUser $user, string $token = 'play-token-1', string $product = 'premium_1_month'): Illuminate\Testing\TestResponse
{
    return test()->withToken($user->issueToken())->postJson(PLAY_API.'/play/purchases', ['product_id' => $product, 'token' => $token]);
}

it('gives Premium once for a Google Play purchase and uses the purchase up', function () {
    playAnswers();

    reportPurchase($this->user)->assertSuccessful()
        ->assertJsonPath('data.status', 'paid')
        ->assertJsonPath('data.access.until', '2027-01-17T10:00:00+00:00');

    $payment = NaijaKitchenPayment::query()->sole();
    expect($payment->reference)->toBe('GP-GPA.3301-2207-1234-56789')
        ->and($payment->channel)->toBe(NaijaKitchenPayment::PLAY)
        ->and($payment->amount)->toBe(1500)
        ->and($payment->status)->toBe(NaijaKitchenPayment::PAID)
        ->and($payment->play_token_hash)->toBe(hash('sha256', 'play-token-1'));

    Http::assertSent(fn (Request $request) => $request->url() === 'https://oauth2.googleapis.com/token'
        && $request['grant_type'] === 'urn:ietf:params:oauth:grant-type:jwt-bearer' && substr_count($request['assertion'], '.') === 2);
    Http::assertSent(fn (Request $request) => $request->method() === 'GET' && $request->hasHeader('Authorization', 'Bearer ya29.kitchen')
        && $request->url() === 'https://androidpublisher.googleapis.com/androidpublisher/v3/applications/ng.naijakitchen.app/purchases/products/premium_1_month/tokens/play-token-1');
    Http::assertSent(fn (Request $request) => $request->method() === 'POST' && str_ends_with($request->url(), '/tokens/play-token-1:consume'));

    reportPurchase($this->user)->assertSuccessful()->assertJsonPath('data.access.until', '2027-01-17T10:00:00+00:00');
    expect(NaijaKitchenPayment::query()->count())->toBe(1)->and($this->user->subscriptions()->count())->toBe(1);
});

it('adds a purchase on top of the Premium someone already has', function () {
    playAnswers();
    reportPurchase($this->user, 'play-token-1')->assertSuccessful();
    playAnswers(['orderId' => 'GPA.3301-2207-1234-99999']);
    reportPurchase($this->user, 'play-token-2')->assertSuccessful()->assertJsonPath('data.access.until', '2027-02-17T10:00:00+00:00');
});

it('only gives time to the account that made the purchase', function () {
    playAnswers(['obfuscatedExternalAccountId' => NaijaKitchenUser::factory()->create()->playAccount()]);
    reportPurchase($this->user)->assertStatus(409)->assertJsonPath('error_code', 'NOT_YOURS');
    expect(NaijaKitchenPayment::query()->count())->toBe(0);

    playAnswers();
    reportPurchase($this->user)->assertSuccessful();
    reportPurchase(NaijaKitchenUser::factory()->create())->assertStatus(409)->assertJsonPath('error_code', 'NOT_YOURS');
    expect(NaijaKitchenPayment::query()->count())->toBe(1);
});

it('waits for pending payments and refuses cancelled or unknown ones', function () {
    playAnswers(['purchaseState' => 2]);
    reportPurchase($this->user)->assertSuccessful()->assertJsonPath('data.status', 'pending')->assertJsonPath('data.access.until', null);

    playAnswers(['purchaseState' => 1]);
    reportPurchase($this->user)->assertStatus(422)->assertJsonPath('error_code', 'PURCHASE_CANCELLED');

    playAnswers(status: 400);
    reportPurchase($this->user)->assertStatus(422)->assertJsonPath('error_code', 'PURCHASE_NOT_FOUND');

    reportPurchase($this->user, product: 'premium_forever')->assertStatus(422)->assertJsonPath('error_code', 'UNKNOWN_PRODUCT');
    expect(NaijaKitchenPayment::query()->count())->toBe(0);
    Http::assertNotSent(fn (Request $request) => str_ends_with($request->url(), ':consume'));
});

it('counts licence testers and promo codes as free', function () {
    playAnswers(['purchaseType' => 0]);
    reportPurchase($this->user)->assertSuccessful()->assertJsonPath('data.status', 'paid');

    expect(NaijaKitchenPayment::query()->sole())->amount->toBe(0)->channel->toBe(NaijaKitchenPayment::PLAY_FREE);
});

it('says so when Google Play is not set up or cannot be reached', function () {
    config(['services.naija_kitchen.play_credentials' => null]);
    reportPurchase($this->user)->assertStatus(503)->assertJsonPath('error_code', 'PLAY_UNAVAILABLE');

    config(['services.naija_kitchen.play_credentials' => $this->keyFile]);
    playAnswers(status: 500);
    reportPurchase($this->user)->assertStatus(503)->assertJsonPath('error_code', 'PLAY_UNAVAILABLE');
    expect(NaijaKitchenPayment::query()->count())->toBe(0);
});

it('tells the app which Play product each plan is and whose purchases to expect', function () {
    $this->withToken($this->user->issueToken())->getJson(PLAY_API.'/me')->assertSuccessful()
        ->assertJsonPath('data.access.plans.0.play_product_id', 'premium_1_month')
        ->assertJsonPath('data.access.play_account', $this->user->playAccount());

    expect($this->user->playAccount())->toHaveLength(64)->not->toBe(NaijaKitchenUser::factory()->create()->playAccount());
});

it('lets admins set the Google Play product of a plan', function () {
    Role::findOrCreate('admin');
    $this->actingAs(tap(User::factory()->create())->assignRole('admin'));
    $plan = ['name' => 'Yearly', 'interval' => 'year', 'length' => 1, 'price' => 15000, 'is_active' => true];

    $this->post('/admin/naija-kitchen/plans', [...$plan, 'play_product_id' => 'premium_1_year'])->assertSessionHasNoErrors();
    expect(NaijaKitchenPlan::query()->where('play_product_id', 'premium_1_year')->exists())->toBeTrue();

    $this->post('/admin/naija-kitchen/plans', [...$plan, 'play_product_id' => 'premium_1_year'])->assertSessionHasErrors('play_product_id');
    $this->post('/admin/naija-kitchen/plans', [...$plan, 'play_product_id' => 'Premium Year'])->assertSessionHasErrors('play_product_id');
    $this->put("/admin/naija-kitchen/plans/{$this->plan->id}", [...$plan, 'name' => 'Monthly', 'interval' => 'month', 'price' => 1500, 'play_product_id' => 'premium_1_month'])->assertSessionHasNoErrors();
    $this->put("/admin/naija-kitchen/plans/{$this->plan->id}", [...$plan, 'play_product_id' => ''])->assertSessionHasNoErrors();
    expect($this->plan->refresh()->play_product_id)->toBeNull();
});
