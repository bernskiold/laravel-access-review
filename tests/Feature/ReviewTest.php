<?php

use Bernskiold\LaravelAccessReview\Facades\AccessReview;
use Bernskiold\LaravelAccessReview\ReviewedUser;
use Bernskiold\LaravelAccessReview\Tests\Fixtures\ArrayDriver;
use Bernskiold\LaravelAccessReview\Tests\Fixtures\FilteredUser;
use Bernskiold\LaravelAccessReview\Tests\Fixtures\User;
use Bernskiold\LaravelAccessReview\Tests\Fixtures\UserWithDeleted;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * @param  list<ReviewedUser>  $users
 * @return list<string>
 */
function names(array $users): array
{
    return array_map(fn (ReviewedUser $user) => $user->name, $users);
}

it('shows who has each role', function () {
    user('Grace Hopper', 'Editor');
    user('Ada Lovelace', 'Editor')->assignRole(Role::findOrCreate('Administrator'));
    user('No Access');
    Role::findOrCreate('Viewer');

    $review = AccessReview::review();

    expect($review->roles)->toBe(['Administrator', 'Editor', 'Viewer'])
        ->and(names($review->usersWithRole('Administrator')))->toBe(['Ada Lovelace'])
        ->and(names($review->usersWithRole('Editor')))->toBe(['Ada Lovelace', 'Grace Hopper'])
        ->and($review->usersWithRole('Viewer'))->toBe([])
        ->and($review->users)->toHaveCount(2);
});

it('reviews only the roles in the configuration, and names the others', function () {
    config(['access-review.roles' => ['admin*', 'Editor', 'Auditor']]);

    user('Ada Lovelace', 'admin-global')->assignRole(Role::findOrCreate('Customer'));
    user('Grace Hopper', 'Editor');
    user('Customer Person', 'Customer');

    $review = AccessReview::review();

    expect($review->roles)->toBe(['admin-global', 'Editor'])
        ->and(names($review->users))->toBe(['Ada Lovelace', 'Grace Hopper'])
        ->and($review->users[0]->roles)->toBe(['admin-global'])
        ->and($review->unknownRoles)->toBe(['Auditor'])
        ->and($review->excludedRoles)->toBe(['Customer']);
});

it('leaves out the roles with an exclamation mark', function () {
    config(['access-review.roles' => ['!User', '*', '!guest-*', '!Ghost']]);

    user('Ada Lovelace', 'Administrator')->assignRole(Role::findOrCreate('User'));
    user('Grace Hopper', 'User');
    user('Joan Clarke', 'guest-reader');

    $review = AccessReview::review();

    expect($review->roles)->toBe(['Administrator'])
        ->and(names($review->users))->toBe(['Ada Lovelace'])
        ->and($review->users[0]->roles)->toBe(['Administrator'])
        ->and($review->excludedRoles)->toBe(['guest-reader', 'User'])
        ->and($review->unknownRoles)->toBe(['!Ghost']);
});

it('shows the permissions that users have directly', function () {
    config(['access-review.roles' => ['Administrator']]);

    Permission::findOrCreate('publish posts');
    Permission::findOrCreate('delete posts');
    Role::findOrCreate('Administrator')->givePermissionTo('publish posts');

    user('Ada Lovelace', 'Administrator');
    user('Grace Hopper')->givePermissionTo('publish posts', 'delete posts');

    $review = AccessReview::review();

    expect(names($review->usersWithDirectPermissions()))->toBe(['Grace Hopper'])
        ->and($review->usersWithDirectPermissions()[0]->permissions)->toBe(['delete posts', 'publish posts']);

    config(['access-review.direct_permissions' => false]);

    expect(names(AccessReview::review()->users))->toBe(['Ada Lovelace']);
});

it('does not show deleted users or other models with the same key', function () {
    $user = user('Ada Lovelace', 'Editor');
    user('Deleted Person', 'Editor')->delete();
    $other = user('No Access');

    DB::table('model_has_roles')->insert([
        'role_id' => Role::findByName('Editor')->getKey(),
        'model_type' => 'App\\Models\\Team',
        'model_id' => $other->getKey(),
    ]);

    expect(array_column(AccessReview::review()->users, 'id'))->toBe([$user->getKey()]);
});

it('counts the deleted users that have a role, but not the users that do not exist', function () {
    user('Ada Lovelace', 'Editor');
    user('Deleted Person', 'Editor')->delete();
    user('Deleted Without Access')->delete();
    user('Customer Person', 'Customer')->delete();
    DB::table('model_has_roles')->insert([
        'role_id' => Role::findByName('Editor')->getKey(),
        'model_type' => User::class,
        'model_id' => 999,
    ]);
    config(['access-review.roles' => ['Editor']]);

    $review = AccessReview::review();

    expect($review->deletedUsers)->toBe(1)
        ->and($review->hiddenUsers)->toBe(0);
});

it('lets the user model include deleted users and add columns', function () {
    config(['access-review.user_model' => UserWithDeleted::class, 'access-review.columns' => ['Roles' => 'roles_count']]);

    user('Ada Lovelace', 'Editor')->assignRole(Role::findOrCreate('Administrator'));
    user('Deleted Person', 'Editor')->delete();

    $review = AccessReview::review();

    expect(array_column($review->users, 'details', 'name'))->toBe([
        'Ada Lovelace' => ['Roles' => '2'],
        'Deleted Person' => ['Roles' => '1'],
    ])->and($review->hiddenUsers)->toBe(0)
        ->and($review->deletedUsers)->toBe(0);
});

it('uses the morph map of the user model', function () {
    Relation::morphMap(['user' => config('auth.providers.users.model')]);

    user('Ada Lovelace', 'Editor');

    expect(names(AccessReview::review()->users))->toBe(['Ada Lovelace']);

    Relation::morphMap([], merge: false);
});

it('formats the columns in the configuration', function () {
    config(['access-review.columns' => ['Last login' => 'last_login_at', 'Active' => 'is_active']]);

    user('Ada Lovelace', 'Editor', ['last_login_at' => '2026-12-01 10:00:00']);
    user('Grace Hopper', 'Editor', ['is_active' => false]);

    expect(array_column(AccessReview::review()->users, 'details'))->toBe([
        ['Last login' => '2026-12-01', 'Active' => 'Yes'],
        ['Last login' => '–', 'Active' => 'No'],
    ]);
});

it('does not accept a column that the user model does not have', function () {
    config(['access-review.columns' => ['Last login' => 'last_logon_at']]);
    user('Ada Lovelace', 'Editor');

    AccessReview::review();
})->throws(InvalidArgumentException::class, 'last_logon_at');

it('names the period from the frequency, or gives the date', function () {
    $this->travelTo('2027-04-01 08:00:00');

    expect(AccessReview::review()->title())->toBe('Access review Q2 2027: Acme');

    config(['access-review.frequency' => '0 8 15 * *']);

    expect(AccessReview::review()->title())->toBe('Access review 1 April 2027: Acme');
});

it('uses a custom driver', function () {
    $user = user('Ada Lovelace');

    AccessReview::extend('array', fn () => new ArrayDriver(['Owner' => [$user->getKey()], '2027' => []]));
    config(['access-review.driver' => 'array']);

    $review = AccessReview::review();

    expect($review->roles)->toBe(['2027', 'Owner'])
        ->and(names($review->usersWithRole('Owner')))->toBe(['Ada Lovelace']);
});

it('leaves out the users that the user model filters', function () {
    config(['access-review.user_model' => FilteredUser::class]);

    Permission::findOrCreate('publish posts');
    user('Ada Lovelace', 'Editor');
    user('Inactive Editor', 'Editor', ['is_active' => false]);
    user('Inactive Person', attributes: ['is_active' => false])->givePermissionTo('publish posts');
    user('Deleted Editor', 'Editor')->delete();
    user('Deleted Inactive Editor', 'Editor', ['is_active' => false])->delete();
    user('Deleted Active Person', 'Editor')->delete();
    user('No Access', attributes: ['email' => 'always@example.com']);

    $review = AccessReview::review();

    expect(names($review->users))->toBe(['Ada Lovelace'])
        ->and(names($review->usersWithRole('Editor')))->toBe(['Ada Lovelace'])
        ->and($review->usersWithDirectPermissions())->toBe([])
        ->and($review->hiddenUsers)->toBe(2)
        ->and($review->deletedUsers)->toBe(3);
});

it('writes the CSV file with the separator in the configuration', function () {
    config(['access-review.csv_separator' => ';']);
    user('Lovelace; Ada', 'Editor', ['email' => 'ada@example.com']);

    expect(AccessReview::review()->toCsv())->toBe("\u{FEFF}Type;Access;\"User ID\";Name;E-mail;Decision;Comment\nRole;Editor;1;\"Lovelace; Ada\";ada@example.com;;\n");
});

it('does not let a name start a formula after a different separator', function () {
    user('Eve;=1+1', 'Editor');

    expect(AccessReview::review()->toCsv())->toContain("Eve;'=1+1");
});

it('writes a CSV file that a spreadsheet can open safely', function () {
    Permission::findOrCreate('publish posts');
    user('=HYPERLINK("https://evil.test")', 'Editor', ['email' => 'eve@example.com'])->givePermissionTo('publish posts');
    user('Åsa Öberg', 'Editor', ['email' => 'asa@example.com']);

    $csv = AccessReview::review()->toCsv();
    $rows = array_map(fn (string $line) => str_getcsv($line, escape: ''), explode("\n", trim($csv, "\u{FEFF}\n")));

    expect($csv)->toStartWith("\u{FEFF}")
        ->and($rows)->toBe([
            ['Type', 'Access', 'User ID', 'Name', 'E-mail', 'Decision', 'Comment'],
            ['Role', 'Editor', '1', '\'=HYPERLINK("https://evil.test")', 'eve@example.com', '', ''],
            ['Role', 'Editor', '2', 'Åsa Öberg', 'asa@example.com', '', ''],
            ['Permission', 'publish posts', '1', '\'=HYPERLINK("https://evil.test")', 'eve@example.com', '', ''],
        ]);
});
