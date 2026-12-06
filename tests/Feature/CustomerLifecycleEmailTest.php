<?php

use App\Jobs\SendCustomerLifecycleEmail;
use App\Models\Customer;
use App\Models\CustomerLifecycleEmail;
use App\Models\ResultPinProduct;
use App\Models\User;
use App\Models\VerificationService;
use App\Notifications\CustomerLifecycleNotification;
use App\Services\CustomerLifecycleService;
use App\Support\KycQuestionnaire;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    expect(config('database.default'))->toBe('sqlite')
        ->and(config('database.connections.sqlite.database'))->toBe(':memory:');
    $this->artisan('migrate', ['--force' => true])->assertSuccessful();
    $this->withoutVite();
    Http::preventStrayRequests();
    Notification::fake();
});

function lifecycleCustomer(int $ageInDays = 0): User
{
    Role::findOrCreate('customer');
    $user = User::factory()->create(['is_active' => true, 'created_at' => now()->subDays($ageInDays)]);
    $user->assignRole('customer');
    Customer::create(['user_id' => $user->id, 'account_type' => 'individual']);

    return $user->fresh('customer');
}

function lifecycleAdmin(): User
{
    Role::findOrCreate('admin');
    $user = User::factory()->create();
    $user->assignRole('admin');

    return $user;
}

function lifecyclePaidVerification(User $user, float $amount = 100): void
{
    $service = VerificationService::query()->firstOrCreate(['slug' => 'nin'], ['name' => 'NIN', 'default_price' => 100, 'cost_price' => 50]);
    $user->verificationRequests()->create([
        'verification_service_id' => $service->id,
        'reference' => 'VER-'.fake()->uuid(),
        'search_parameter' => '11111111111',
        'status' => 'completed', 'source' => 'web', 'amount_charged' => $amount, 'completed_at' => now(),
    ]);
}

it('automatically welcomes a registered customer once without requiring email verification', function () {
    $this->post('/register', [
        'name' => 'New Customer', 'email' => 'new@example.test', 'account_type' => 'individual',
        'password' => 'Password123!', 'password_confirmation' => 'Password123!',
    ])->assertSessionHasNoErrors()->assertRedirect('/dashboard');

    $user = User::query()->sole();
    app(CustomerLifecycleService::class)->record($user, 'welcome');
    (new SendCustomerLifecycleEmail(CustomerLifecycleEmail::query()->sole()->id))->handle(app(CustomerLifecycleService::class));
    Notification::assertSentTo($user, CustomerLifecycleNotification::class, fn ($mail) => $mail->kind === 'welcome');
    Notification::assertSentToTimes($user, CustomerLifecycleNotification::class, 1);
    expect(CustomerLifecycleEmail::query()->sole()->sent_at)->not->toBeNull()
        ->and($user->email_verification_otp)->toBeNull();
});

it('welcomes customers created by an administrator', function () {
    $this->actingAs(lifecycleAdmin())->post('/admin/customers', [
        'name' => 'Assisted Customer', 'email' => 'assisted@example.test', 'account_type' => 'individual', 'password' => 'Password123!',
    ])->assertSessionHasNoErrors()->assertRedirect('/admin/customers');

    Notification::assertSentTo(User::where('email', 'assisted@example.test')->firstOrFail(), CustomerLifecycleNotification::class, fn ($mail) => $mail->kind === 'welcome');
});

it('queues email only after a successful transaction commit', function () {
    Bus::fake();
    $user = lifecycleCustomer();
    DB::transaction(function () use ($user) {
        app(CustomerLifecycleService::class)->record($user, 'welcome');
        Bus::assertNotDispatched(SendCustomerLifecycleEmail::class);
    });
    Bus::assertDispatched(SendCustomerLifecycleEmail::class);
});

it('does not retain or dispatch email for a rolled back transaction', function () {
    Bus::fake();
    $user = lifecycleCustomer();
    try {
        DB::transaction(function () use ($user) {
            app(CustomerLifecycleService::class)->record($user, 'welcome');
            throw new RuntimeException('Rollback');
        });
    } catch (RuntimeException) {
    }

    Bus::assertNotDispatched(SendCustomerLifecycleEmail::class);
    expect(CustomerLifecycleEmail::count())->toBe(0);
});

it('acknowledges a submitted kyc without emailing private answers', function () {
    $user = lifecycleCustomer();
    $answers = [];
    foreach (KycQuestionnaire::sections(false) as $section) {
        foreach ($section['fields'] as $field) {
            $answers[$field['key']] = match ($field['type']) {
                'boolean' => false, 'email' => 'private@example.test', 'url' => 'https://example.test', 'select' => 'Technology', default => 'Private details',
            };
        }
    }
    $this->actingAs($user)->post('/customer/kyc', ['answers' => $answers, 'declaration' => true])->assertSessionHasNoErrors();

    Notification::assertSentTo($user, CustomerLifecycleNotification::class, function ($notification) use ($user) {
        expect(implode(' ', $notification->toMail($user)->introLines))->not->toContain('Private details');

        return $notification->kind === 'kyc_submitted';
    });
    expect(CustomerLifecycleEmail::query()->sole()->sent_at)->not->toBeNull();
});

it('emails kyc decisions once and keeps rejection details inside the account', function (string $decision, string $kind) {
    $user = lifecycleCustomer();
    $submission = $user->customer->kycSubmissions()->create(['questions' => [], 'answers' => [], 'documents' => [], 'submitted_at' => now()]);
    $this->actingAs(lifecycleAdmin())->post('/admin/kyc/'.$submission->id.'/review', [
        'decision' => $decision, 'rejection_reason' => 'Sensitive review feedback',
    ])->assertSessionHasNoErrors();
    $this->post('/admin/kyc/'.$submission->id.'/review', ['decision' => $decision, 'rejection_reason' => 'Sensitive review feedback'])->assertSessionHasErrors('decision');

    Notification::assertSentTo($user, CustomerLifecycleNotification::class, function ($notification) use ($user, $kind) {
        expect(implode(' ', $notification->toMail($user)->introLines))->not->toContain('Sensitive review feedback');

        return $notification->kind === $kind;
    });
    Notification::assertSentToTimes($user, CustomerLifecycleNotification::class, 1);
})->with([['approve', 'kyc_approved'], ['reject', 'kyc_rejected']]);

it('cancels a stale kyc acknowledgement after approval', function () {
    Bus::fake();
    $user = lifecycleCustomer();
    $submission = $user->customer->kycSubmissions()->create(['questions' => [], 'answers' => [], 'documents' => [], 'submitted_at' => now()]);
    $lifecycle = app(CustomerLifecycleService::class);
    $lifecycle->record($user, 'kyc_submitted', $submission);
    $submission->update(['reviewed_at' => now()]);
    $user->customer->forceFill(['kyc_approved' => now()])->save();
    (new SendCustomerLifecycleEmail(CustomerLifecycleEmail::query()->sole()->id))->handle($lifecycle);

    Notification::assertNothingSent();
    expect(CustomerLifecycleEmail::query()->sole()->cancelled_at)->not->toBeNull();
});

it('sends at most one reminder per stage and ignores very new and old accounts', function (int $age, ?string $kind) {
    $user = lifecycleCustomer($age);
    $this->artisan('customers:send-onboarding-reminders')->assertSuccessful();
    $this->artisan('customers:send-onboarding-reminders')->assertSuccessful();

    if ($kind === null) {
        Notification::assertNothingSent();
        expect(CustomerLifecycleEmail::count())->toBe(0);
    } else {
        Notification::assertSentTo($user, CustomerLifecycleNotification::class, fn ($mail) => $mail->kind === $kind);
        Notification::assertSentToTimes($user, CustomerLifecycleNotification::class, 1);
    }
})->with([[0, null], [2, 'onboarding_day_1'], [8, 'onboarding_day_7'], [15, null]]);

it('stops onboarding reminders after paid use but allows sandbox-only users to receive help', function (float $amount, int $expected) {
    $user = lifecycleCustomer(2);
    lifecyclePaidVerification($user, $amount);
    $this->artisan('customers:send-onboarding-reminders')->assertSuccessful();
    Notification::assertSentToTimes($user, CustomerLifecycleNotification::class, $expected);
})->with([[100, 0], [0, 1]]);

it('does not nudge inactive customers or those waiting for a kyc decision', function (bool $inactive) {
    $user = lifecycleCustomer(2);
    if ($inactive) {
        $user->update(['is_active' => false]);
    } else {
        $user->customer->kycSubmissions()->create(['questions' => [], 'answers' => [], 'documents' => [], 'submitted_at' => now()]);
    }
    $this->artisan('customers:send-onboarding-reminders')->assertSuccessful();
    Notification::assertNothingSent();
})->with([true, false]);

it('rechecks customer progress when a queued reminder is delivered', function () {
    Bus::fake();
    $user = lifecycleCustomer(2);
    $lifecycle = app(CustomerLifecycleService::class);
    $lifecycle->scheduleReminders();
    lifecyclePaidVerification($user);
    (new SendCustomerLifecycleEmail(CustomerLifecycleEmail::query()->sole()->id))->handle($lifecycle);
    Notification::assertNothingSent();
    expect(CustomerLifecycleEmail::query()->sole()->cancelled_at)->not->toBeNull();
});

it('keeps signup successful when email fails and recovers the pending delivery', function () {
    Notification::shouldReceive('sendNow')->once()->andThrow(new RuntimeException('Mail unavailable'));
    $this->post('/register', [
        'name' => 'New Customer', 'email' => 'retry@example.test', 'account_type' => 'individual',
        'password' => 'Password123!', 'password_confirmation' => 'Password123!',
    ])->assertSessionHasNoErrors()->assertRedirect('/dashboard');
    expect(CustomerLifecycleEmail::query()->sole()->sent_at)->toBeNull()
        ->and(CustomerLifecycleEmail::query()->sole()->queued_at)->toBeNull();

    Notification::fake();
    app(CustomerLifecycleService::class)->dispatchPending();
    expect(CustomerLifecycleEmail::query()->sole()->sent_at)->not->toBeNull();
    Notification::assertSentToTimes(User::query()->sole(), CustomerLifecycleNotification::class, 1);
});

it('sends the second reminder only after seven days and cancels an outdated first reminder', function () {
    Bus::fake();
    $user = lifecycleCustomer(2);
    $lifecycle = app(CustomerLifecycleService::class);
    $lifecycle->scheduleReminders();
    $first = CustomerLifecycleEmail::query()->sole();
    $this->travel(6)->days();
    (new SendCustomerLifecycleEmail($first->id))->handle($lifecycle);
    expect($first->fresh()->cancelled_at)->not->toBeNull();
    $lifecycle->scheduleReminders();
    $second = CustomerLifecycleEmail::where('kind', 'onboarding_day_7')->sole();
    (new SendCustomerLifecycleEmail($second->id))->handle($lifecycle);
    Notification::assertSentToTimes($user, CustomerLifecycleNotification::class, 1);
});

it('does not send activation reminders after a completed result pin purchase', function () {
    $user = lifecycleCustomer(2);
    $product = ResultPinProduct::query()->create(['name' => 'WAEC', 'slug' => 'test-waec', 'board' => 'waec', 'provider_card_type_id' => 'test', 'price' => 100, 'cost_price' => 50]);
    $user->resultPinOrders()->create([
        'result_pin_product_id' => $product->id, 'reference' => 'PIN-TEST', 'channel' => 'customer',
        'quantity' => 1, 'unit_price' => 100, 'total_amount' => 100, 'status' => 'completed',
    ]);
    $this->artisan('customers:send-onboarding-reminders')->assertSuccessful();
    Notification::assertNothingSent();
});

it('bounds retries for a permanently failing mail transport', function () {
    Notification::shouldReceive('sendNow')->times(CustomerLifecycleEmail::MAX_ATTEMPTS)->andThrow(new RuntimeException('Mail unavailable'));
    $user = lifecycleCustomer();
    $lifecycle = app(CustomerLifecycleService::class);
    $lifecycle->record($user, 'welcome');
    for ($attempt = 0; $attempt < CustomerLifecycleEmail::MAX_ATTEMPTS; $attempt++) {
        $lifecycle->dispatchPending();
    }
    $email = CustomerLifecycleEmail::query()->sole();
    expect($email->attempts)->toBe(CustomerLifecycleEmail::MAX_ATTEMPTS)
        ->and($email->sent_at)->toBeNull()->and($email->failed_at)->not->toBeNull();
});

it('renders each lifecycle email with a working account action', function (string $kind) {
    $user = lifecycleCustomer();
    $mail = (new CustomerLifecycleNotification($kind))->toMail($user);
    expect($mail->subject)->not->toBeEmpty()->and($mail->actionUrl)->not->toBeEmpty()
        ->and((string) $mail->render())->toContain('EaseVerifier');
})->with(CustomerLifecycleEmail::KINDS);
