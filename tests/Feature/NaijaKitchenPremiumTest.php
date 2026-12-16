<?php

use App\Models\NaijaKitchenCoupon;
use App\Models\NaijaKitchenPayment;
use App\Models\NaijaKitchenPlan;
use App\Models\NaijaKitchenSubscription;
use App\Models\NaijaKitchenUser;
use App\Models\User;
use App\Services\NaijaKitchen\KitchenSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

if (getenv('DB_CONNECTION') !== 'sqlite' || getenv('DB_DATABASE') !== ':memory:') {
    throw new RuntimeException('Naija Kitchen tests require sqlite :memory: before Laravel boots.');
}

uses(RefreshDatabase::class);

const PREMIUM_API = '/api/naija-kitchen/v1';

beforeEach(function () {
    $this->withoutVite();
    Cache::flush();
    Http::preventStrayRequests();
    config(['services.paystack.secret_key' => 'sk_test_kitchen']);
    $this->travelTo('2026-12-16 10:00:00');
    $this->kitchenUser = NaijaKitchenUser::factory()->create(['name' => 'Ada Obi']);
});

function asKitchen(NaijaKitchenUser $user): \Illuminate\Foundation\Testing\TestCase
{
    return test()->withToken($user->issueToken());
}

function paystackAnswers(string $status = 'success', int $kobo = 150000, string $currency = 'NGN'): void
{
    Http::fake([
        'api.paystack.co/transaction/initialize' => fn ($request) => Http::response(['status' => true, 'data' => ['authorization_url' => 'https://checkout.paystack.com/abc', 'access_code' => 'abc', 'reference' => $request['reference']]]),
        'api.paystack.co/transaction/verify/*' => Http::response(['status' => true, 'data' => ['status' => $status, 'amount' => $kobo, 'currency' => $currency, 'reference' => 'x', 'channel' => 'card']]),
    ]);
}

function kitchenWebhook(string $reference, int $kobo, string $secret = 'sk_test_kitchen'): TestResponse
{
    $body = json_encode(['event' => 'charge.success', 'data' => ['reference' => $reference, 'amount' => $kobo, 'currency' => 'NGN', 'channel' => 'bank_transfer']]);

    return test()->call('POST', '/webhook/paystack', [], [], [], ['HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $body, $secret), 'CONTENT_TYPE' => 'application/json'], $body);
}

function premiumAdmin(): User
{
    Role::findOrCreate('admin');

    return tap(User::factory()->create())->assignRole('admin');
}

function referralOn(array $values = []): void
{
    app(KitchenSettings::class)->save(KitchenSettings::REFERRAL, ['enabled' => true, ...$values]);
}

it('locks nobody out until there is a plan to buy', function () {
    asKitchen($this->kitchenUser)->getJson(PREMIUM_API.'/me')->assertSuccessful()->assertJsonPath('data.access.locked', false);

    NaijaKitchenPlan::factory()->create();
    NaijaKitchenPlan::factory()->create(['name' => 'Old', 'is_active' => false]);
    asKitchen($this->kitchenUser)->getJson(PREMIUM_API.'/me')
        ->assertJsonPath('data.access.locked', true)
        ->assertJsonPath('data.access.until', null)
        ->assertJsonCount(1, 'data.access.plans')
        ->assertJsonPath('data.access.plans.0.price', 1500);

    app(KitchenSettings::class)->save(KitchenSettings::PREMIUM, ['locked' => false]);
    asKitchen($this->kitchenUser)->getJson(PREMIUM_API.'/me')->assertJsonPath('data.access.locked', false);
});

it('sells a month through Paystack and counts it once however often it is reported', function () {
    $plan = NaijaKitchenPlan::factory()->create();
    paystackAnswers();

    $reference = asKitchen($this->kitchenUser)->postJson(PREMIUM_API.'/checkout', ['plan_id' => $plan->id])
        ->assertSuccessful()
        ->assertJsonPath('data.activated', false)
        ->assertJsonPath('data.url', 'https://checkout.paystack.com/abc')
        ->json('data.reference');

    Http::assertSent(fn ($request) => $request['amount'] === 150000 && $request['callback_url'] === route('naija-kitchen.paid') && $request['currency'] === 'NGN');
    expect($this->kitchenUser->premiumUntil())->toBeNull();

    kitchenWebhook($reference, 150000)->assertSuccessful();
    kitchenWebhook($reference, 150000)->assertSuccessful();
    $this->get("/naija-kitchen/paid?reference={$reference}")->assertSuccessful()->assertSee('Payment received');
    asKitchen($this->kitchenUser)->getJson(PREMIUM_API."/payments/{$reference}")
        ->assertJsonPath('data.status', 'paid')
        ->assertJsonPath('data.access.locked', false);

    expect(NaijaKitchenSubscription::query()->count())->toBe(1)
        ->and($this->kitchenUser->premiumUntil()->toDateString())->toBe('2027-01-16');
});

it('confirms with Paystack when its message never arrives', function () {
    $payment = NaijaKitchenPayment::factory()->for($this->kitchenUser, 'user')->create();
    paystackAnswers();

    asKitchen($this->kitchenUser)->getJson(PREMIUM_API."/payments/{$payment->reference}")->assertJsonPath('data.status', 'paid');
    expect($this->kitchenUser->premiumUntil())->not->toBeNull();
});

it('gives nothing for an unfinished, wrong or forged payment', function () {
    $payment = NaijaKitchenPayment::factory()->for($this->kitchenUser, 'user')->create();
    paystackAnswers('abandoned');

    asKitchen($this->kitchenUser)->getJson(PREMIUM_API."/payments/{$payment->reference}")->assertJsonPath('data.status', 'pending');
    kitchenWebhook($payment->reference, 150000, 'wrong-secret')->assertStatus(400);
    expect($payment->fresh()->status)->toBe('pending');

    kitchenWebhook($payment->reference, 10000)->assertSuccessful();
    expect($payment->fresh()->status)->toBe('review')->and($this->kitchenUser->premiumUntil())->toBeNull();
});

it('hides a payment from everyone else', function () {
    $payment = NaijaKitchenPayment::factory()->create();

    asKitchen($this->kitchenUser)->getJson(PREMIUM_API."/payments/{$payment->reference}")->assertNotFound();
    $this->app['auth']->forgetGuards();
    $this->flushHeaders()->postJson(PREMIUM_API.'/checkout', ['plan_id' => 1])->assertUnauthorized();
});

it('adds new time after the time already paid for', function () {
    $this->kitchenUser->subscriptions()->create(['source' => 'paid', 'label' => 'Monthly', 'starts_at' => now(), 'ends_at' => '2027-01-31 10:00:00']);
    $payment = NaijaKitchenPayment::factory()->for($this->kitchenUser, 'user')->create();

    kitchenWebhook($payment->reference, 150000);
    expect($this->kitchenUser->premiumUntil()->toDateString())->toBe('2027-02-28');
});

it('tells the person when Paystack is down and keeps no open payment', function () {
    $plan = NaijaKitchenPlan::factory()->create();
    Http::fake(['api.paystack.co/*' => Http::response(['status' => false], 500)]);

    asKitchen($this->kitchenUser)->postJson(PREMIUM_API.'/checkout', ['plan_id' => $plan->id])->assertStatus(503)->assertJsonPath('error_code', 'PAYMENT_UNAVAILABLE');
    expect(NaijaKitchenPayment::query()->sole()->status)->toBe('failed');
});

it('takes money off with a coupon, once per person', function (string $kind, int $value, int $charged) {
    $plan = NaijaKitchenPlan::factory()->create();
    NaijaKitchenCoupon::factory()->create(['code' => 'DETTY26', 'kind' => $kind, 'value' => $value]);
    paystackAnswers();

    asKitchen($this->kitchenUser)->postJson(PREMIUM_API.'/codes', ['code' => ' detty26 '])->assertSuccessful()->assertJsonPath('data.coupon.code', 'DETTY26');
    $reference = asKitchen($this->kitchenUser)->postJson(PREMIUM_API.'/checkout', ['plan_id' => $plan->id, 'code' => 'detty26'])->assertSuccessful()->json('data.reference');
    Http::assertSent(fn ($request) => $request['amount'] === $charged * 100);

    kitchenWebhook($reference, $charged * 100);
    expect($this->kitchenUser->premiumUntil())->not->toBeNull();
    asKitchen($this->kitchenUser)->postJson(PREMIUM_API.'/checkout', ['plan_id' => $plan->id, 'code' => 'DETTY26'])->assertStatus(422)->assertJsonPath('error_code', 'USED_CODE');
})->with([
    'percent' => ['percent', 20, 1200],
    'amount' => ['amount', 500, 1000],
    'never below the smallest charge' => ['amount', 1450, 100],
]);

it('opens Premium at once when a coupon covers the whole price', function () {
    $plan = NaijaKitchenPlan::factory()->create();
    NaijaKitchenCoupon::factory()->create(['code' => 'ONTHEHOUSE', 'value' => 100]);

    asKitchen($this->kitchenUser)->postJson(PREMIUM_API.'/checkout', ['plan_id' => $plan->id, 'code' => 'ONTHEHOUSE'])
        ->assertSuccessful()->assertJsonPath('data.activated', true)->assertJsonPath('data.access.locked', false);
    Http::assertNothingSent();
});

it('turns a free days code into Premium, even for someone who rejoins', function () {
    NaijaKitchenCoupon::factory()->create(['code' => 'TRYIT', 'kind' => 'days', 'value' => 7]);

    asKitchen($this->kitchenUser)->postJson(PREMIUM_API.'/codes', ['code' => 'TRYIT'])->assertSuccessful()->assertJsonPath('data.coupon', null);
    expect($this->kitchenUser->premiumUntil()->toDateString())->toBe('2026-12-23');

    $googleId = $this->kitchenUser->google_id;
    $this->kitchenUser->delete();
    $again = NaijaKitchenUser::factory()->create(['google_id' => $googleId]);
    asKitchen($again)->postJson(PREMIUM_API.'/codes', ['code' => 'TRYIT'])->assertStatus(422)->assertJsonPath('error_code', 'USED_CODE');
});

it('refuses codes that cannot be used', function (array $coupon, string $errorCode) {
    NaijaKitchenCoupon::factory()->create(['code' => 'NOPE', ...array_map(fn ($value) => $value instanceof Closure ? $value() : $value, $coupon)]);

    asKitchen($this->kitchenUser)->postJson(PREMIUM_API.'/codes', ['code' => 'NOPE'])->assertStatus(422)->assertJsonPath('error_code', $errorCode);
})->with([
    'switched off' => [['is_active' => false], 'UNKNOWN_CODE'],
    'expired' => [['expires_at' => '2026-12-15'], 'EXPIRED_CODE'],
    'used up' => [['max_uses' => 0], 'CODE_USED_UP'],
    "someone else's" => [['naija_kitchen_user_id' => fn () => NaijaKitchenUser::factory()->create()->id], 'UNKNOWN_CODE'],
]);

it('holds a limited coupon for someone who is paying, then lets it go', function () {
    $plan = NaijaKitchenPlan::factory()->create();
    $coupon = NaijaKitchenCoupon::factory()->create(['code' => 'ONLYONE', 'max_uses' => 1]);
    paystackAnswers();
    asKitchen($this->kitchenUser)->postJson(PREMIUM_API.'/checkout', ['plan_id' => $plan->id, 'code' => 'ONLYONE'])->assertSuccessful();
    asKitchen($this->kitchenUser)->postJson(PREMIUM_API.'/checkout', ['plan_id' => $plan->id, 'code' => 'ONLYONE'])->assertSuccessful();

    $other = NaijaKitchenUser::factory()->create();
    asKitchen($other)->postJson(PREMIUM_API.'/codes', ['code' => 'ONLYONE'])->assertJsonPath('error_code', 'CODE_USED_UP');
    $this->travel(31)->minutes();
    asKitchen($other)->postJson(PREMIUM_API.'/codes', ['code' => 'ONLYONE'])->assertSuccessful();
    expect($coupon->redemptions()->count())->toBe(0);
});

it('keeps a plan coupon to its plan', function () {
    $month = NaijaKitchenPlan::factory()->create();
    $year = NaijaKitchenPlan::factory()->create(['name' => 'Yearly', 'interval' => 'year', 'price' => 15000]);
    NaijaKitchenCoupon::factory()->create(['code' => 'YEARLY', 'naija_kitchen_plan_id' => $year->id]);

    asKitchen($this->kitchenUser)->postJson(PREMIUM_API.'/checkout', ['plan_id' => $month->id, 'code' => 'YEARLY'])->assertJsonPath('error_code', 'WRONG_PLAN');
});

it('slows down anyone guessing codes', function () {
    $token = $this->kitchenUser->issueToken();
    foreach (range(1, 12) as $try) {
        $this->withToken($token)->postJson(PREMIUM_API.'/codes', ['code' => "GUESS{$try}"])->assertStatus(422);
    }
    $this->withToken($token)->postJson(PREMIUM_API.'/codes', ['code' => 'GUESS13'])->assertStatus(429);
});

it('thanks both sides of an invite, the inviter only after the friend pays', function () {
    referralOn();
    NaijaKitchenPlan::factory()->create();
    $code = asKitchen($this->kitchenUser)->getJson(PREMIUM_API.'/me')->assertJsonPath('data.access.referral.reward', '7 free days')->json('data.access.referral.code');
    $friend = NaijaKitchenUser::factory()->create();

    asKitchen($this->kitchenUser)->postJson(PREMIUM_API.'/codes', ['code' => $code])->assertJsonPath('error_code', 'OWN_CODE');
    asKitchen($friend)->postJson(PREMIUM_API.'/codes', ['code' => strtolower($code)])->assertSuccessful()
        ->assertJsonPath('data.coupon.label', '10% off')
        ->assertJsonPath('data.access.referral.can_enter', false);
    asKitchen($friend)->postJson(PREMIUM_API.'/codes', ['code' => $code])->assertJsonPath('error_code', 'NOT_NEW');
    asKitchen($this->kitchenUser)->getJson(PREMIUM_API.'/me')->assertJsonCount(0, 'data.access.coupons')->assertJsonPath('data.access.referral.joined', 1);

    foreach (range(1, 2) as $time) {
        $payment = NaijaKitchenPayment::factory()->for($friend, 'user')->create();
        kitchenWebhook($payment->reference, 150000);
    }
    $reward = asKitchen($this->kitchenUser)->getJson(PREMIUM_API.'/me')->assertJsonCount(1, 'data.access.coupons')->json('data.access.coupons.0');
    asKitchen($friend)->postJson(PREMIUM_API.'/codes', ['code' => $reward['code']])->assertJsonPath('error_code', 'UNKNOWN_CODE');
    asKitchen($this->kitchenUser)->postJson(PREMIUM_API.'/codes', ['code' => $reward['code']])->assertSuccessful()->assertJsonCount(0, 'data.access.coupons');
    expect($this->kitchenUser->premiumUntil()->toDateString())->toBe('2026-12-23');
});

it('can thank the inviter on joining, up to a limit', function () {
    referralOn(['reward_on' => 'joining', 'max_rewards' => 1, 'friend_value' => 3, 'friend_kind' => 'days']);
    $code = asKitchen($this->kitchenUser)->getJson(PREMIUM_API.'/me')->json('data.access.referral.code');

    foreach (NaijaKitchenUser::factory()->count(2)->create() as $friend) {
        asKitchen($friend)->postJson(PREMIUM_API.'/codes', ['code' => $code])->assertSuccessful()->assertJsonPath('data.coupon', null);
        expect($friend->premiumUntil()->toDateString())->toBe('2026-12-19');
    }
    asKitchen($this->kitchenUser)->getJson(PREMIUM_API.'/me')->assertJsonCount(1, 'data.access.coupons');
});

it('does not take invites from people who joined long ago or are rejoining', function () {
    referralOn();
    $code = asKitchen($this->kitchenUser)->getJson(PREMIUM_API.'/me')->json('data.access.referral.code');
    $old = NaijaKitchenUser::factory()->create(['created_at' => now()->subDays(15)]);
    asKitchen($old)->postJson(PREMIUM_API.'/codes', ['code' => $code])->assertJsonPath('error_code', 'NOT_NEW');

    $friend = NaijaKitchenUser::factory()->create();
    asKitchen($friend)->postJson(PREMIUM_API.'/codes', ['code' => $code])->assertSuccessful();
    $friend->delete();
    asKitchen(NaijaKitchenUser::factory()->create(['google_id' => $friend->google_id]))->postJson(PREMIUM_API.'/codes', ['code' => $code])->assertJsonPath('error_code', 'NOT_NEW');
});

it('sends advert settings only to people without Premium', function () {
    $save = fn (array $values) => app(KitchenSettings::class)->save(KitchenSettings::ADS, $values);
    $ads = fn () => asKitchen($this->kitchenUser)->getJson(PREMIUM_API.'/me')->json('data.access.ads');
    expect($ads())->toBeNull();

    $save(['enabled' => true]);
    expect($ads()['app_id'])->toBe('ca-app-pub-3940256099942544~3347511713')->and($ads()['every'])->toBe(5);

    $save(['test_mode' => false, 'app_id' => 'ca-app-pub-1111111111111111~2222222222', 'banner_id' => 'ca-app-pub-1111111111111111/3333333333', 'interstitial_id' => 'ca-app-pub-1111111111111111/4444444444', 'every' => 0]);
    expect($ads())->toMatchArray(['banner' => 'ca-app-pub-1111111111111111/3333333333', 'interstitial' => null]);

    NaijaKitchenSubscription::factory()->for($this->kitchenUser, 'user')->create();
    expect($ads())->toBeNull();
});

it('keeps the payment record but not the person when an account is deleted', function () {
    $payment = NaijaKitchenPayment::factory()->for($this->kitchenUser, 'user')->create();
    asKitchen($this->kitchenUser)->deleteJson(PREMIUM_API.'/me')->assertSuccessful();

    expect($payment->fresh()->naija_kitchen_user_id)->toBeNull();
    kitchenWebhook($payment->reference, 150000)->assertSuccessful();
    expect($payment->fresh()->status)->toBe('paid');
});

it('lets an admin set plans, coupons and settings', function () {
    $this->actingAs(premiumAdmin());
    $this->post('/admin/naija-kitchen/plans', ['name' => 'Yearly', 'interval' => 'year', 'length' => 1, 'price' => 15000, 'is_active' => true])->assertSessionHasNoErrors();
    $plan = NaijaKitchenPlan::query()->sole();
    $this->put("/admin/naija-kitchen/plans/{$plan->id}", ['name' => 'Yearly', 'interval' => 'year', 'length' => 1, 'price' => 12000, 'is_active' => true])->assertSessionHasNoErrors();
    $this->post('/admin/naija-kitchen/plans', ['name' => 'Weekly', 'interval' => 'week', 'length' => 1, 'price' => 50, 'is_active' => true])->assertSessionHasErrors(['interval', 'price']);
    expect($plan->fresh()->price)->toBe(12000);

    $coupon = ['kind' => 'percent', 'value' => 25, 'quantity' => 1];
    $this->post('/admin/naija-kitchen/coupons', [...$coupon, 'code' => 'xmas-25', 'expires_at' => '2026-12-31'])->assertSessionHasNoErrors()->assertSessionHas('kitchenCodes', ['XMAS-25']);
    expect(NaijaKitchenCoupon::query()->sole()->expires_at->toDateTimeString())->toBe('2026-12-31 22:59:59');
    $this->post('/admin/naija-kitchen/coupons', [...$coupon, 'code' => 'LATE', 'expires_at' => '2026-12-15'])->assertSessionHasErrors('expires_at');
    $this->post('/admin/naija-kitchen/coupons', [...$coupon, 'code' => 'XMAS-25'])->assertSessionHasErrors('code');
    $this->post('/admin/naija-kitchen/coupons', [...$coupon, 'code' => 'NEW1', 'quantity' => 5])->assertSessionHasErrors('quantity');
    $this->post('/admin/naija-kitchen/coupons', [...$coupon, 'value' => 101])->assertSessionHasErrors('value');
    $this->post('/admin/naija-kitchen/coupons', [...$coupon, 'quantity' => 50, 'max_uses' => 1, 'note' => 'Radio'])->assertSessionHasNoErrors();
    expect(NaijaKitchenCoupon::query()->where('note', 'Radio')->distinct()->count('code'))->toBe(50);

    $ads = ['enabled' => true, 'test_mode' => false, 'every' => 5, 'gap_minutes' => 5];
    $this->put('/admin/naija-kitchen/settings/ads', $ads)->assertSessionHasErrors(['app_id', 'banner_id']);
    $this->put('/admin/naija-kitchen/settings/ads', [...$ads, 'app_id' => 'ca-app-pub-1111111111111111/2222222222', 'banner_id' => 'x'])->assertSessionHasErrors(['app_id', 'banner_id']);
    $this->put('/admin/naija-kitchen/settings/ads', [...$ads, 'app_id' => 'ca-app-pub-1111111111111111~2222222222', 'banner_id' => 'ca-app-pub-1111111111111111/3333333333'])->assertSessionHasNoErrors();
    $this->put('/admin/naija-kitchen/settings/other', [])->assertNotFound();

    $this->post("/admin/naija-kitchen/users/{$this->kitchenUser->id}/premium", ['days' => 30])->assertSessionHasNoErrors();
    expect($this->kitchenUser->premiumUntil()->toDateString())->toBe('2027-01-15');
    $this->delete("/admin/naija-kitchen/users/{$this->kitchenUser->id}/premium");
    expect($this->kitchenUser->premiumUntil())->toBeNull();

    NaijaKitchenPayment::factory()->create(['status' => 'paid', 'paid_at' => now()]);
    $this->get('/admin/naija-kitchen?tab=premium')->assertInertia(fn (Assert $page) => $page->where('premium.income_this_month', 1500)->has('premium.plans', 1)->has('premium.payments.data', 1));
    $this->get('/admin/naija-kitchen?tab=coupons&search=XMAS')->assertInertia(fn (Assert $page) => $page->has('coupons.list.data', 1)->where('coupons.list.data.0.redemptions_count', 0));
    $this->get('/admin/naija-kitchen?tab=ads')->assertInertia(fn (Assert $page) => $page->where('ads.enabled', true));
    $this->get("/admin/naija-kitchen/users/{$this->kitchenUser->id}")->assertInertia(fn (Assert $page) => $page->has('subscriptions', 1));
});

it('keeps everyone else away from the money settings', function () {
    $customer = User::factory()->create();
    foreach ([['post', 'plans'], ['post', 'coupons'], ['put', 'settings/ads'], ['post', "users/{$this->kitchenUser->id}/premium"]] as [$method, $path]) {
        $this->actingAs($customer)->{$method}("/admin/naija-kitchen/{$path}", [])->assertForbidden();
    }
    expect(NaijaKitchenPlan::query()->count())->toBe(0);
});
