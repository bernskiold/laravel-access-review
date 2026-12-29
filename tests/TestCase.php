<?php

namespace Bernskiold\LaravelAccessReview\Tests;

use Bernskiold\LaravelAccessReview\LaravelAccessReviewServiceProvider;
use Bernskiold\LaravelAccessReview\Tests\Fixtures\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Orchestra\Testbench\TestCase as Orchestra;
use Spatie\Permission\PermissionServiceProvider;

abstract class TestCase extends Orchestra
{
    use RefreshDatabase;

    protected function getPackageProviders($app): array
    {
        return [
            PermissionServiceProvider::class,
            LaravelAccessReviewServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $config = $app['config'];

        $config->set('database.default', 'testing');
        $config->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);

        $config->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $config->set('app.name', 'Acme');
        $config->set('app.url', 'https://app.example.com');
        $config->set('auth.providers.users.model', User::class);
        $config->set('mail.default', 'array');
        $config->set('access-review.recipients.mail', 'security@example.com, cto@example.com');
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
    }
}
