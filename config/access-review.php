<?php

use Bernskiold\LaravelAccessReview\Notifications\AccessReviewNotification;

return [

    /*
     * The name in the title of the review. If you set null, the package uses
     * the name of the application (config('app.name')).
     */
    'name' => null,

    /*
     * The user model. If you set null, the package uses the user model of
     * the application (config('auth.providers.users.model')).
     */
    'user_model' => null,

    /*
     * The roles to review. Use "*" as a wildcard. The default reviews all the
     * roles. Use "!" to leave a role out, for example ['*', '!User']. The
     * review names the roles that it does not include, and the roles in this
     * list that do not exist.
     *
     * A role can have its own recipients. They get a review with only their
     * roles. For example:
     *
     * '*',
     * 'Editor' => 'editors@example.com',
     * 'finance-*' => ['cfo@example.com', 'controller@example.com'],
     */
    'roles' => ['*'],

    /*
     * The recipients of the full review. "mail" is a comma-separated list of
     * addresses, or an array.
     *
     * The key is the notification channel. To use more channels, for example
     * Slack, extend the notification below and add the channel here.
     */
    'recipients' => [
        'mail' => env('ACCESS_REVIEW_MAIL_TO'),
    ],

    /*
     * How often the package sends the review: "monthly", "quarterly",
     * "half-yearly" or "yearly". The package sends it on the first day of the
     * period. You can also give a cron expression, for example
     * "0 8 15 1,4,7,10 *". If you set null, the package does not schedule the
     * review.
     */
    'frequency' => env('ACCESS_REVIEW_FREQUENCY', 'quarterly'),

    /*
     * The time of day and the time zone. If the time zone is null, the
     * package uses the time zone of the application. A cron expression has
     * its own time.
     */
    'time' => '08:00',

    'timezone' => null,

    /*
     * The driver that reads who has access. The package has the
     * "spatie-permission" driver. Add your own with AccessReview::extend().
     */
    'driver' => env('ACCESS_REVIEW_DRIVER', 'spatie-permission'),

    /*
     * If true, the review also shows the permissions that a user has directly,
     * and not through a role. It shows them for all users, also when "roles"
     * is a short list. To show only some permissions, give a list with the
     * same patterns as "roles", for example ['billing.*'].
     */
    'direct_permissions' => true,

    /*
     * The attributes of the user model that give the name and the e-mail
     * address.
     */
    'attributes' => [
        'name' => 'name',
        'email' => 'email',
    ],

    /*
     * More columns in the review. The key is the label. The value is an
     * attribute of the user model. For example:
     *
     * 'Last login' => 'last_login_at',
     * 'Active' => 'is_active',
     */
    'columns' => [],

    /*
     * The page where the reviewer changes the access, for example
     * "/admin/users". The review has a button to this page. If you set null,
     * the review has no button.
     */
    'url' => env('ACCESS_REVIEW_URL', null),

    /*
     * The number of users that the e-mail lists. Gmail cuts off an e-mail that
     * is larger than 102 kB. For the other roles, the e-mail only gives the
     * number of users. The CSV file always has all the users.
     */
    'users_in_mail' => 100,

    /*
     * The separator of the CSV file. Excel uses the separator of the regional
     * settings of the computer. In Sweden and in many other countries, this
     * is ";". With a different separator, Excel shows each row in one column.
     */
    'csv_separator' => env('ACCESS_REVIEW_CSV_SEPARATOR', ','),

    /*
     * The notification. To change the e-mail or to support more channels, for
     * example Slack, extend this class.
     */
    'notification' => AccessReviewNotification::class,

    /*
     * More than one review, for example if two applications use the same
     * users. The key is the name for the access-review:send command. Each
     * review uses the settings above, and replaces the settings that it has
     * here. For example:
     *
     * 'shop' => [
     *     'name' => 'Shop',
     *     'roles' => ['shop-*'],
     *     'direct_permissions' => ['shop.*'],
     *     'recipients' => ['mail' => 'shop@example.com'],
     * ],
     */
    'reviews' => [],

];
