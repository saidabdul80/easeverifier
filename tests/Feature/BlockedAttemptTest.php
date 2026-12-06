<?php

use App\Models\ApiKey;
use App\Models\ApiLog;
use App\Models\Customer;
use App\Models\ServiceProvider;
use App\Models\User;
use App\Models\VerificationRequest;
use App\Models\VerificationService;
use App\Services\BlockedAttemptLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    expect(config('database.default'))->toBe('sqlite')
        ->and(config('database.connections.sqlite.database'))->toBe(':memory:');
    $this->artisan('migrate', ['--force' => true])->assertSuccessful();
    $this->withoutVite();
    Http::preventStrayRequests();
    Notification::fake();
});

function blockedAttemptCustomer(): User
{
    Role::findOrCreate('customer');
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole('customer');
    Customer::create(['user_id' => $user->id, 'account_type' => 'individual']);

    return $user->fresh('customer');
}

it('records kyc-blocked requests without identifiers credentials charges or verification records', function (string $environment, bool $branchKey) {
    $user = blockedAttemptCustomer();
    $branch = $branchKey ? $user->branches()->create(['name' => 'Test Branch']) : null;
    $key = ApiKey::generate($user->id, 'Attempt', $environment, $branch?->id);
    $token = $key->getBearerToken();
    $this->withHeader('Authorization', 'Bearer '.$token)->postJson('/api/v1/verify/nin', [
        'nin' => '23456789012', 'consent' => true,
    ])->assertForbidden()->assertJsonPath('error_code', 'KYC_APPROVAL_REQUIRED');

    $log = ApiLog::query()->blocked()->sole();
    expect($log->user_id)->toBe($user->id)->and($log->branch_id)->toBe($branch?->id)
        ->and($log->response_status)->toBe(403)->and($log->response_body['code'])->toBe('KYC_APPROVAL_REQUIRED')
        ->and($log->response_body['source'])->toBe('api')
        ->and($log->toJson())->not->toContain($token, $key->secret_hash, '23456789012')
        ->and($key->fresh()->last_used_at)->not->toBeNull()
        ->and(VerificationRequest::count())->toBe(0)
        ->and((float) $user->wallet->fresh()->balance)->toBe(0.0);
    Http::assertNothingSent();
})->with([['live', false], ['test', false], ['live', true]]);

it('does not attribute unauthenticated attempts to a customer', function () {
    $this->withHeader('Authorization', 'Bearer invalid-secret')->postJson('/api/v1/verify/nin', ['nin' => '23456789012'])
        ->assertUnauthorized();
    expect(ApiLog::count())->toBe(0);
});

it('rate limits valid keys even when kyc is unapproved', function () {
    $user = blockedAttemptCustomer();
    $key = ApiKey::generate($user->id);
    $key->update(['rate_limit' => 2]);
    $this->withHeader('Authorization', 'Bearer '.$key->getBearerToken());
    $this->postJson('/api/v1/verify/nin', ['nin' => '23456789012'])->assertForbidden();
    $this->postJson('/api/v1/verify/nin', ['nin' => '23456789012'])->assertForbidden();
    $this->postJson('/api/v1/verify/nin', ['nin' => '23456789012'])->assertTooManyRequests();
    expect(ApiLog::query()->blocked()->count())->toBe(2);
});

it('records insufficient web wallets for identity results and branch requests without charging', function (string $slug, bool $branchWallet) {
    $user = blockedAttemptCustomer();
    $service = VerificationService::updateOrCreate(['slug' => $slug], ['name' => 'Test', 'is_active' => true, 'default_price' => 100, 'cost_price' => 50]);
    $branch = $branchWallet ? $user->branches()->create(['name' => 'Test Branch']) : null;
    $this->actingAs($user)->from('/customer/verify/'.$service->id)->post('/customer/verify/'.$service->id, [
        'search_parameter' => '23456789012', 'branch_id' => $branch?->id, 'token' => 'private-result-token',
    ])->assertRedirect()->assertSessionHasErrors($slug === 'nin' ? 'search_parameter' : 'result');

    $log = ApiLog::query()->blocked()->sole();
    expect($log->response_body['code'])->toBe('INSUFFICIENT_FUNDS')
        ->and($log->response_body['source'])->toBe('web')->and($log->branch_id)->toBe($branch?->id)
        ->and($log->toJson())->not->toContain('23456789012', 'private-result-token')
        ->and(VerificationRequest::count())->toBe(0)
        ->and((float) $user->wallet->fresh()->balance)->toBe(0.0);
    Http::assertNothingSent();
})->with([['nin', false], ['nin', true], ['waec-result-fetch', false], ['waec-result-fetch', true]]);

it('shows separate blocked activity to admins without inflating verification statistics', function () {
    $user = blockedAttemptCustomer();
    app(BlockedAttemptLogger::class)->record(Request::create('/customer/verify/1', 'POST', ['nin' => '23456789012']), $user,
        'INSUFFICIENT_FUNDS', 'Insufficient wallet balance.', 422, 'web');
    Role::findOrCreate('admin');
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $this->actingAs($admin)->get('/admin/customers')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('customers.data.0.blocked_attempts_count', 1));
    $this->get('/admin/customers/'.$user->id)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('blockedAttemptsCount', 1)->where('verificationStats.total', 0)
        ->where('recentBlockedAttempts.0.code', 'INSUFFICIENT_FUNDS')
        ->where('recentBlockedAttempts.0.source', 'web')
        ->missing('recentBlockedAttempts.0.request_body')->missing('recentBlockedAttempts.0.request_headers'));
    $this->actingAs($user)->get('/admin/customers/'.$user->id)->assertForbidden();
});

it('keeps dashboard blocked attempts out of api rate limits', function () {
    $user = blockedAttemptCustomer();
    app(BlockedAttemptLogger::class)->record(Request::create('/customer/verify/1', 'POST'), $user, 'INSUFFICIENT_FUNDS', 'Insufficient wallet balance.', 422, 'web');
    $key = ApiKey::generate($user->id);
    $key->update(['rate_limit' => 1]);
    $this->withHeader('Authorization', 'Bearer '.$key->getBearerToken())->getJson('/api/v1/services')
        ->assertForbidden()->assertJsonPath('error_code', 'KYC_APPROVAL_REQUIRED');
    expect(ApiLog::query()->blocked()->count())->toBe(2);
});

it('preserves the kyc error response if attempt recording is unavailable', function () {
    $user = blockedAttemptCustomer();
    $key = ApiKey::generate($user->id);
    ApiLog::creating(fn () => throw new RuntimeException('Logging unavailable'));
    $this->withHeader('Authorization', 'Bearer '.$key->getBearerToken())->postJson('/api/v1/verify/nin', ['nin' => '23456789012'])
        ->assertForbidden()->assertJsonPath('error_code', 'KYC_APPROVAL_REQUIRED');
    expect(VerificationRequest::count())->toBe(0);
});

it('records an approved api request blocked by insufficient funds without duplicate logs', function () {
    $user = blockedAttemptCustomer();
    $user->customer->forceFill(['kyc_approved' => now()])->save();
    $service = VerificationService::create(['name' => 'NIN', 'slug' => 'nin', 'is_active' => true, 'default_price' => 100, 'cost_price' => 50]);
    ServiceProvider::create([
        'verification_service_id' => $service->id, 'name' => 'Test Provider', 'base_url' => 'https://provider.test',
        'endpoint' => '/nin', 'http_method' => 'POST', 'auth_type' => 'custom', 'auth_config' => [], 'environment' => 'live', 'is_active' => true,
    ]);
    $key = ApiKey::generate($user->id);
    $this->withHeader('Authorization', 'Bearer '.$key->getBearerToken())->postJson('/api/v1/verify/nin', ['nin' => '23456789012', 'consent' => true])
        ->assertJsonPath('error_code', 'INSUFFICIENT_FUNDS');
    expect(ApiLog::count())->toBe(1)
        ->and(ApiLog::query()->blocked()->sole()->response_body['code'])->toBe('INSUFFICIENT_FUNDS')
        ->and(VerificationRequest::count())->toBe(0);
    Http::assertNothingSent();
});
