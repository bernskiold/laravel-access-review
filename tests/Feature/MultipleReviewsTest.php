<?php

use Bernskiold\LaravelAccessReview\Facades\AccessReview;
use Bernskiold\LaravelAccessReview\Tests\Fixtures\FailingFullReviewNotification;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Exceptions;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    config([
        'access-review.columns' => ['Active' => 'is_active'],
        'access-review.reviews' => [
            'shop' => [
                'name' => 'Shop',
                'roles' => ['shop-*'],
                'direct_permissions' => ['shop.*', '!shop.view'],
                'recipients' => ['mail' => 'shop@example.com'],
                'url' => 'https://app.example.com/shop/users',
                'csv_separator' => ';',
                'frequency' => 'monthly',
            ],
            'warehouse' => ['roles' => ['warehouse-*'], 'direct_permissions' => false, 'columns' => []],
        ],
    ]);

    Permission::findOrCreate('shop.refund');
    Permission::findOrCreate('shop.view');
    Permission::findOrCreate('warehouse.count');

    user('Ada Lovelace', 'shop-admin')->givePermissionTo('shop.view');
    user('Grace Hopper', 'warehouse-admin')->givePermissionTo('shop.refund', 'warehouse.count');
    user('Joan Clarke')->givePermissionTo('warehouse.count');
});

it('makes each review with its own settings', function () {
    $this->travelTo('2027-04-01 08:00:00');

    $shop = AccessReview::review('shop');
    $warehouse = AccessReview::review('warehouse');

    expect($shop->title())->toBe('Access review April 2027: Shop')
        ->and($shop->roles)->toBe(['shop-admin'])
        ->and($shop->excludedRoles)->toBe(['warehouse-admin'])
        ->and(array_column($shop->users, 'permissions', 'name'))->toBe(['Ada Lovelace' => [], 'Grace Hopper' => ['shop.refund']])
        ->and($shop->columns)->toBe(['Active'])
        ->and($shop->toCsv())->toContain('Role;shop-admin;');

    expect($warehouse->title())->toBe('Access review Q2 2027: Acme')
        ->and(array_column($warehouse->users, 'permissions', 'name'))->toBe(['Grace Hopper' => []])
        ->and($warehouse->columns)->toBe([])
        ->and($warehouse->toCsv())->toContain('Role,warehouse-admin,');
});

it('sends all the reviews, or one review', function () {
    $this->travelTo('2027-04-01 08:00:00');

    $this->artisan('access-review:send')->assertSuccessful();

    $emails = emailsByRecipient();

    expect(array_keys($emails))->toBe(['shop@example.com', 'security@example.com,cto@example.com'])
        ->and($emails['shop@example.com']->getHtmlBody())->toContain('https://app.example.com/shop/users', 'Ada Lovelace')
        ->and($emails['security@example.com,cto@example.com']->getHtmlBody())->not->toContain('/shop/users', 'Ada Lovelace')
        ->and($emails['shop@example.com']->getAttachments()[0]->getFilename())->toBe('access-review-shop-2027-04-01.csv');

    $this->artisan('access-review:send', ['review' => 'shop'])->assertSuccessful();

    expect(sentMessages())->toHaveCount(3);
});

it('sends the other reviews if one review fails', function () {
    Exceptions::fake();
    config(['access-review.reviews.shop.recipients' => []]);

    $this->artisan('access-review:send')->expectsOutputToContain('Add a recipient to "access-review.reviews.shop.recipients"')->assertFailed();

    expect(array_keys(emailsByRecipient()))->toBe(['security@example.com,cto@example.com'])
        ->and(Exceptions::reported())->toHaveCount(1);
});

it('sends the other messages of a review if one message fails', function () {
    config([
        'access-review.reviews.shop.notification' => FailingFullReviewNotification::class,
        'access-review.reviews.shop.roles' => ['shop-*' => 'owner@example.com'],
    ]);

    expect(fn () => AccessReview::send('shop'))->toThrow(RuntimeException::class, 'does not answer')
        ->and(array_keys(emailsByRecipient()))->toBe(['owner@example.com']);
});

it('needs the name of a review that exists', function (?string $name) {
    AccessReview::review($name);
})->with([null, 'office'])->throws(InvalidArgumentException::class, 'Use one of these: shop, warehouse.');

it('schedules each review, and skips a review with a mistake', function () {
    config(['access-review.reviews.office' => ['frequency' => 'quaterly'], 'access-review.reviews.archive' => ['frequency' => null]]);

    $events = array_map(
        fn (Event $event) => [str($event->command)->after('access-review:send')->trim(" '\"")->toString(), $event->expression],
        array_values(array_filter(app(Schedule::class)->events(), fn (Event $event) => $event->command !== null)),
    );

    expect($events)->toBe([['shop', '0 8 1 * *'], ['warehouse', '0 8 1 1,4,7,10 *']])
        ->and(app(Schedule::class)->events())->toHaveCount(3);
});
