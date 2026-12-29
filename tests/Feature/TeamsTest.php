<?php

use Bernskiold\LaravelAccessReview\Facades\AccessReview;
use Spatie\Permission\PermissionRegistrar;

it('shows the roles of all the teams', function () {
    // The permission tables only have the team columns if "teams" is on when the migration runs.
    $migration = require __DIR__.'/../database/migrations/0001_01_01_000001_create_permission_tables.php';
    $migration->down();
    config(['permission.teams' => true]);
    app(PermissionRegistrar::class)->teams = true;
    $migration->up();

    setPermissionsTeamId(1);
    user('Ada Lovelace', 'Editor');

    setPermissionsTeamId(2);
    user('Grace Hopper', 'Editor');

    setPermissionsTeamId(null);

    $review = AccessReview::review();

    expect($review->roles)->toBe(['Editor'])
        ->and(array_column($review->users, 'name'))->toBe(['Ada Lovelace', 'Grace Hopper']);
});
