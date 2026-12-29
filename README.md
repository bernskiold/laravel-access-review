# Send a periodic access review

[![Latest Version on Packagist](https://img.shields.io/packagist/v/bernskiold/laravel-access-review.svg?style=flat-square)](https://packagist.org/packages/bernskiold/laravel-access-review)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/bernskiold/laravel-access-review/run-tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/bernskiold/laravel-access-review/actions?query=workflow%3Arun-tests+branch%3Amain)
[![GitHub Code Style Action Status](https://img.shields.io/github/actions/workflow/status/bernskiold/laravel-access-review/fix-php-code-style-issues.yml?branch=main&label=code%20style&style=flat-square)](https://github.com/bernskiold/laravel-access-review/actions?query=workflow%3A"Fix+PHP+code+style+issues"+branch%3Amain)

A security policy often says that you must review who has access to each application. This package sends that review each quarter. It shows who has each role, and it tells the reviewer what to do.

The review goes out by e-mail. The e-mail has a CSV file with all the users and with empty columns for the decisions. The reviewer fills in the file and keeps it as a record.

The package has no user interface and no database tables. It does not store the reviews or the decisions.

## Installation

The package needs PHP 8.4 and Laravel 12 or 13. Install it with Composer:

```bash
composer require bernskiold/laravel-access-review
```

Set the recipients in your `.env` file:

```dotenv
ACCESS_REVIEW_MAIL_TO=security@example.com,cto@example.com
```

Look at the review before you send it:

```bash
php artisan access-review:send --dry-run
```

The package adds the review to the scheduler of Laravel. So the scheduler must run on your server. By default, the review goes out at 08:00 on 1 January, 1 April, 1 July and 1 October.

To change more settings, publish the configuration:

```bash
php artisan vendor:publish --tag=access-review-config
```

The file only needs the settings that you change. The package uses its defaults for the other settings.

## What the review shows

- The users of each role, with the name and the e-mail address.
- The permissions that users have directly, and not through a role.
- The roles that the review does not include, so that a new role is not forgotten.
- The roles in the configuration that do not exist, for example after a role got a new name.
- The number of users that have a role or a permission but that your application leaves out.
- The number of deleted users that still have a role or a permission.

The review has the roles and the permissions of one permission system. If your application also gives access in a different way, for example through the members of a team, the review does not show that access. Then [write your own driver](#your-own-driver).

## Configuration

### The user model

The package uses the user model of your application, from `auth.providers.users.model`. To use a different model, set `user_model`:

```php
'user_model' => App\Models\Admin::class,
```

The package reads the `name` and `email` attributes. Change them in `attributes`.

### The roles

By default, the review has all the roles. Give a list to review only some roles. Use `*` as a wildcard:

```php
'roles' => ['Super Administrator', 'admin*'],
```

Use `!` to leave a role out, for example a role that each new account gets:

```php
'roles' => ['*', '!User'],
```

This is better than a list of the important roles, because the review then includes a new role automatically. The order of the list is not important: a role with `!` is never in the review.

The permissions that users have directly are always in the review, for all users. To leave them out, set `direct_permissions` to `false`. To show only some permissions, give a list: `'direct_permissions' => ['billing.*']`.

### Different recipients for different roles

A role in the list can have its own recipients, for example the person who is responsible for it:

```php
'roles' => [
    '*',
    'Editor' => 'editors@example.com',
    'finance-*' => ['cfo@example.com', 'controller@example.com'],
],
```

Keep `*` in the list to review the other roles too. Without it, the review has only the roles that you name.

For a different channel, give the channel as the key: `'Editor' => ['slack' => '#editors']`.

- Each recipient gets one e-mail with only their roles, also if they have more than one role to review. The CSV file has only these roles too.
- The addresses in `recipients` always get the full review. So a role without its own recipient is always in a review.
- Only the full review has the permissions that users have directly, and the warnings about the configuration.

`php artisan access-review:send --dry-run` shows who gets which roles.

### Change which users are in the review

By default, the review shows inactive users, and does not show users with a soft delete. To change this, implement `FiltersAccessReview` on your user model. The method is a normal query scope:

```php
use Bernskiold\LaravelAccessReview\Contracts\FiltersAccessReview;
use Illuminate\Database\Eloquent\Builder;

class User extends Authenticatable implements FiltersAccessReview
{
    public function scopeForAccessReview(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
```

**Only leave users out if they cannot get access.** Look at each way to sign in:

- API tokens, for example from Passport or Sanctum, can work after you make a user inactive.
- Single sign-on can restore a deleted user, and the user then has the same roles again.

If deleted users can sign in again, include them with `$query->withTrashed()`.

The review always gives the number of users that have a role or a permission but are not in the review. It warns about the users that you leave out. It gives the number of deleted users separately and without a warning, because a deleted user keeps their roles.

### More columns

Add attributes of the user model to the review. The last login is useful, because it shows who does not use their access:

```php
'columns' => [
    'Last login' => 'last_login_at',
    'Active' => 'is_active',
],
```

Each value is an attribute or a path through a relation, for example `team.name`. A user without a value shows `–`. If the user model does not have the attribute, the review fails with an exception.

For a relation or a count, add `with()` or `withCount()` in [`scopeForAccessReview()`](#change-which-users-are-in-the-review). Then the review does not run one query for each user. For a value that you calculate, add an accessor to the user model.

### The size of the e-mail

Gmail cuts off an e-mail that is larger than 102 kB. So the e-mail lists 100 users by default, and starts with the roles that have the fewest users. For the other roles, it only gives the number of users. The CSV file always has all the users. Change the number in `users_in_mail`.

### More than one review

One Laravel application can have more than one review, for example if two products use the same users. Give each review a name in `reviews`:

```php
'recipients' => ['mail' => 'security@example.com'],

'reviews' => [
    'shop' => [
        'name' => 'Shop',
        'roles' => ['shop-*'],
        'direct_permissions' => ['shop.*'],
        'recipients' => ['mail' => 'shop@example.com'],
        'url' => '/shop/users',
    ],
    'warehouse' => [
        'name' => 'Warehouse',
        'roles' => ['warehouse-*'],
        'direct_permissions' => ['warehouse.*'],
        'frequency' => 'yearly',
    ],
],
```

- A review can have each setting of the configuration file, except `reviews`. For the settings that it does not have, it uses the general settings. In this example, `warehouse` goes to `security@example.com`.
- A setting of a review replaces the general setting. The package does not add the two lists together.
- Each review has its own place in the scheduler.
- The name of the CSV file has the name of the review, for example `access-review-shop-2027-01-01.csv`.
- Each review names the roles that it does not include. So look at these lists to find a role that is in no review.

`php artisan access-review:send` sends all the reviews. To send one review, add its name: `php artisan access-review:send shop`.

### The frequency

Set `ACCESS_REVIEW_FREQUENCY` to `monthly`, `quarterly`, `half-yearly` or `yearly`. The review goes out on the first day of the period, at the time in `time`.

You can also give a cron expression. This example sends the review on the 15th day of each quarter:

```dotenv
ACCESS_REVIEW_FREQUENCY="0 8 15 1,4,7,10 *"
```

An empty value stops the scheduled review. Use this on a staging server. You can still send a review with `php artisan access-review:send`.

If the frequency, the time or the time zone is not correct, the package does not schedule the review. Your other scheduled tasks continue. The scheduler reports an exception once a day, at midnight. `php artisan schedule:list` shows the mistake immediately.

If the review has no recipients, the command fails and reports an exception. So you see that the review did not go out. If one message fails, the package still sends the other messages. Before you send the review again, remember that these recipients already have it.

The scheduler sends the review from one server only. If you have more than one server, they must share a cache store that supports locks, for example Redis or the database.

### The CSV file

Excel uses the separator of the regional settings of the computer. In Sweden and in many other countries, this is a semicolon. If Excel shows each row in one column, change the separator:

```dotenv
ACCESS_REVIEW_CSV_SEPARATOR=";"
```

### The link

Set `ACCESS_REVIEW_URL` to the page where the reviewer changes the access. The review then has a button to that page:

```dotenv
ACCESS_REVIEW_URL=/admin/users
```

## Slack and other channels

The package sends the review by e-mail. To use a different channel, extend the notification and add the method of the channel. The package sends the review to each channel in `recipients`.

This example adds Slack. Install the Slack channel of Laravel:

```bash
composer require laravel/slack-notification-channel
```

Extend the notification:

```php
namespace App\Notifications;

use Bernskiold\LaravelAccessReview\Notifications\AccessReviewNotification;
use Illuminate\Notifications\Slack\BlockKit\Blocks\SectionBlock;
use Illuminate\Notifications\Slack\SlackMessage;

class SlackAccessReviewNotification extends AccessReviewNotification
{
    public function toSlack(object $notifiable): SlackMessage
    {
        $roles = array_map(
            fn (string $role) => "• {$role}: ".count($this->review->usersWithRole($role)),
            $this->review->roles,
        );

        return (new SlackMessage)
            ->text($this->review->title())
            ->headerBlock($this->review->title())
            ->sectionBlock(fn (SectionBlock $block) => $block->text(
                implode("\n", ['The access review is in your e-mail. Users for each role:', ...$roles])
            ));
    }
}
```

Then set the notification and the recipient in the configuration:

```php
'notification' => App\Notifications\SlackAccessReviewNotification::class,

'recipients' => [
    'mail' => env('ACCESS_REVIEW_MAIL_TO'),
    'slack' => env('ACCESS_REVIEW_SLACK_TO'),
],
```

The recipient is a Slack channel, for example `#security`, or the URL of an incoming webhook. A Slack channel needs a bot token in `services.slack.notifications.bot_user_oauth_token`.

The package skips a channel without a recipient.

## Drivers

A driver reads who has access from a permission system. The package has one driver, `spatie-permission`, for [spatie/laravel-permission](https://github.com/spatie/laravel-permission) 6, 7 and 8.

With the teams feature of that package, the review has the roles of all the teams. It does not show in which team a user has the role.

### Your own driver

Implement `Driver`. Each method returns the names, and the keys of the users that have them:

```php
use Bernskiold\LaravelAccessReview\Contracts\Driver;

class ColumnDriver implements Driver
{
    public function roles(string $userModel): array
    {
        return [
            'Administrator' => $userModel::where('is_admin', true)->pluck('id')->all(),
        ];
    }

    public function directPermissions(string $userModel): array
    {
        return [];
    }
}
```

Add the driver in a service provider, and set `ACCESS_REVIEW_DRIVER=column`:

```php
use Bernskiold\LaravelAccessReview\Facades\AccessReview;

AccessReview::extend('column', fn () => new ColumnDriver);
```

## Use the review in your code

```php
use Bernskiold\LaravelAccessReview\Facades\AccessReview;

$review = AccessReview::review(); // Read who has access now.

$review->roles;
$review->usersWithRole('Administrator');
$review->usersWithDirectPermissions();
$review->toCsv();

AccessReview::send(); // Send the review now, and return it.

AccessReview::review('shop'); // If you have more than one review.
AccessReview::send('shop');
```

To keep a record when a review goes out, listen for the `NotificationSent` event of Laravel. The `notification` of the event has the `review`.

## Change the texts

The package has the texts in English and Swedish. It uses the language of the application.

```bash
php artisan vendor:publish --tag=access-review-views
php artisan vendor:publish --tag=access-review-translations
```

## Testing

```bash
composer test
```

## Changelog

See [CHANGELOG](CHANGELOG.md).

## Contributing

See [CONTRIBUTING](CONTRIBUTING.md).

## Security

See [our security policy](SECURITY.md).

## Credits

- [Bernskiold](https://github.com/bernskiold)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). See [License File](LICENSE.md).
