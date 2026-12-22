<?php

declare(strict_types=1);

namespace Genie\Authorization\Tests;

use Genie\Authorization\Tests\Fixtures\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Orchestra\Testbench\TestCase as OrchestraTestCase;

abstract class TestCase extends OrchestraTestCase
{
    use RefreshDatabase;

    protected function getPackageProviders($app): array
    {
        return [\Genie\Authorization\ServiceProvider::class];
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('authorization.user.model', User::class);
    }

    protected function defineDatabaseMigrations(): void
    {
        // Register package and test-host migrations together so Testbench
        // migrates and rolls them back in the same batch. This keeps the
        // authorization pivot tables ahead of the users table on rollback.
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
        $this->loadMigrationsFrom(__DIR__ . '/database/migrations');
    }
}
