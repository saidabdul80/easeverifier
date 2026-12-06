<?php

use App\Models\ApiLog;
use App\Models\Customer;
use App\Models\User;
use App\Services\BlockedAttemptLogger;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    expect(config('database.default'))->toBe('sqlite')
        ->and(config('database.connections.sqlite.database'))->toBe(':memory:');
    $this->artisan('migrate', ['--force' => true])->assertSuccessful();
    $this->withoutVite();
    Role::findOrCreate('customer');
    Role::findOrCreate('admin');
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $this->actingAs($admin);
});

function searchableCustomer(array $attributes = [], ?string $company = null): User
{
    $user = User::factory()->create(['is_active' => true, ...$attributes]);
    $user->assignRole('customer');
    Customer::create(['user_id' => $user->id, 'company_name' => $company]);

    return $user;
}

it('searches names emails and companies and normalizes whitespace', function (array $attributes, ?string $company) {
    $match = searchableCustomer($attributes, $company);
    searchableCustomer(['name' => 'Other Person', 'email' => 'other@example.test']);
    $this->get('/admin/customers?search=%20%20needle%20%20')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('filters.search', 'needle')->where('customers.total', 1)->where('customers.data.0.id', $match->id));
})->with([
    [['name' => 'Needle Person'], null],
    [['email' => 'needle@example.test'], null],
    [[], 'Needle Limited'],
]);

it('handles the zero search term and keeps the account status filter', function () {
    $match = searchableCustomer(['name' => 'Customer 0', 'email' => 'zero@example.test']);
    searchableCustomer(['name' => 'Another Person', 'email' => 'another@example.test']);
    searchableCustomer(['name' => 'Inactive 0', 'is_active' => false]);
    $this->get('/admin/customers?search=0&status=active')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('filters.search', '0')->where('filters.status', 'active')
        ->where('customers.total', 1)->where('customers.data.0.id', $match->id));
});

it('loads both activity statistics in one query restricted to the displayed page', function () {
    $users = collect(range(1, 21))->map(fn ($number) => searchableCustomer([
        'name' => 'Customer '.$number, 'created_at' => now()->subMinutes(22 - $number),
    ]));
    $oldest = $users->first();
    $newest = $users->last();
    $logger = app(BlockedAttemptLogger::class);
    $logger->record(Request::create('/customer/verify/1', 'POST'), $oldest, 'INSUFFICIENT_FUNDS', 'Insufficient funds.', 422, 'web');
    $logger->record(Request::create('/customer/verify/1', 'POST'), $oldest, 'INSUFFICIENT_FUNDS', 'Insufficient funds.', 422, 'web');
    $logger->record(Request::create('/api/v1/services'), $newest, 'KYC_APPROVAL_REQUIRED', 'KYC approval required.', 403, 'api');

    $queries = [];
    DB::listen(function (QueryExecuted $query) use (&$queries) {
        if (str_contains($query->sql, 'api_logs')) {
            $queries[] = $query;
        }
    });
    $this->get('/admin/customers?page=2')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('customers.total', 21)->has('customers.data', 6)
        ->where('customers.data.5.id', $oldest->id)
        ->where('customers.data.5.blocked_attempts_count', 2)
        ->where('customers.data.0.blocked_attempts_count', 0));

    expect($queries)->toHaveCount(1)
        ->and($queries[0]->sql)->toContain('COUNT(*)', 'MAX(created_at)', 'group by', '"user_id" in')
        ->and($queries[0]->bindings)->not->toContain($newest->id);
});

it('does not query attempt history when the customer search is empty', function () {
    $queries = [];
    DB::listen(function (QueryExecuted $query) use (&$queries) {
        if (str_contains($query->sql, 'api_logs')) {
            $queries[] = $query;
        }
    });
    $this->get('/admin/customers?search=no-match')->assertOk()->assertInertia(fn (Assert $page) => $page->where('customers.total', 0));
    expect($queries)->toBeEmpty();
});

it('uses an index to skip successful request history when looking up blocked attempts', function () {
    $user = searchableCustomer();
    $query = ApiLog::query()->where('user_id', $user->id)->blocked()
        ->selectRaw('COUNT(*) as total, MAX(created_at) as last_blocked_at');
    $plan = DB::select('EXPLAIN QUERY PLAN '.$query->toSql(), $query->getBindings());
    expect(implode(' ', array_column($plan, 'detail')))->toContain('api_logs_customer_blocked_lookup_idx');
});
