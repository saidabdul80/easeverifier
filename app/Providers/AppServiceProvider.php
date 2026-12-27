<?php

namespace App\Providers;

use App\Models\User;
use App\Services\CustomerLifecycleService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        if ($this->app->runningUnitTests()) {
            $this->guardTestingDatabase();
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(Registered::class, function (Registered $event): void {
            if ($event->user instanceof User && $event->user->isCustomer()) {
                app(CustomerLifecycleService::class)->record($event->user, 'welcome');
            }
        });

        // The IP limit is generous because phones on one mobile network can share an address
        RateLimiter::for('naija-kitchen', fn (Request $request): array => array_filter([
            Limit::perMinute(300)->by('naija-kitchen-ip:'.$request->ip()),
            $request->bearerToken() ? Limit::perMinute(60)->by('naija-kitchen-token:'.hash('sha256', $request->bearerToken())) : null,
        ]));

        RateLimiter::for('public-blog', fn (Request $request): Limit => Limit::perMinute(60)->by('public-blog:'.$request->ip()));

        RateLimiter::for('ash-mirror', fn (Request $request): Limit => Limit::perMinute(300)->by('ash-mirror:'.$request->ip()));

        // Stops someone guessing coupon codes
        RateLimiter::for('naija-kitchen-codes', fn (Request $request): Limit => Limit::perMinute(12)->by('naija-kitchen-codes:'.hash('sha256', (string) $request->bearerToken())));

        Passport::tokensCan([
            'mcp:use' => 'Use the EaseVerifier MCP connector',
        ]);

        Passport::authorizationView(function (array $parameters) {
            /** @var User $user */
            $user = $parameters['user'];

            abort_unless(
                $user->is_active && $user->isCustomer() && $user->customer?->api_enabled,
                403,
                'This account is not permitted to connect EaseVerifier to an AI client.',
            );

            return view('mcp.authorize', $parameters);
        });

        Passport::tokensExpireIn(now()->addHour());
        Passport::refreshTokensExpireIn(now()->addDays(30));
    }

    private function guardTestingDatabase(): void
    {
        $connection = config('database.default');
        $database = config("database.connections.{$connection}.database");

        if ($connection === 'sqlite' && $database === ':memory:') {
            return;
        }

        throw new RuntimeException(
            'Refusing to run tests because the configured database is not sqlite :memory:. '
            .'This protects local, staging, and production databases from RefreshDatabase or migration cleanup. '
            .'Clear cached config and run tests with DB_CONNECTION=sqlite DB_DATABASE=:memory:.'
        );
    }
}
