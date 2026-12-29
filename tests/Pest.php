<?php

use Bernskiold\LaravelAccessReview\Tests\Fixtures\User;
use Bernskiold\LaravelAccessReview\Tests\TestCase;
use Spatie\Permission\Models\Role;

uses(TestCase::class)->in(__DIR__);

/**
 * @param  array<string, mixed>  $attributes
 */
function user(string $name, ?string $role = null, array $attributes = []): User
{
    $user = User::query()->create([
        'name' => $name,
        'email' => str($name)->slug('.').'@example.com',
        ...$attributes,
    ]);

    if ($role !== null) {
        $user->assignRole(Role::findOrCreate($role));
    }

    return $user;
}
