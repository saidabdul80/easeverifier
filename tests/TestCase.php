<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\ConfigurationUrlParser;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Checks the database as soon as the application boots. Traits such as RefreshDatabase wipe it later in
     * parent::setUp(), so a check placed after that call comes too late.
     */
    protected function refreshApplication(): void
    {
        parent::refreshApplication();

        $name = $this->app['config']->get('database.default');
        $connection = (new ConfigurationUrlParser)->parseConfiguration($this->app['config']->get("database.connections.{$name}") ?? []);

        if (($connection['driver'] ?? null) !== 'sqlite' || ($connection['database'] ?? null) !== ':memory:') {
            throw new RuntimeException(
                'Tests are blocked because they are not using the sqlite :memory: database. '
                .'This prevents test runs from modifying or clearing a local/development database. '
                .'A cached config ignores the test settings, so run "php artisan config:clear" first if there is one.'
            );
        }
    }
}
