# Changelog

This file records all the important changes to `laravel-access-review`.

## 1.0.0 - 2026-12-29

- First version.
- The package sends an access review each quarter. `frequency` changes this to monthly, half-yearly, yearly or a cron expression.
- The review shows the users of each role, and the permissions that users have directly.
- `roles` selects the roles, with wildcards. `!` leaves a role out. The review names the roles that it does not include and the roles that do not exist.
- `columns` adds attributes of the user, for example the last login.
- The e-mail has all the users in a CSV file, with empty columns for the decisions. `csv_separator` changes the separator.
- The e-mail lists the users of the smallest roles first, up to `users_in_mail`. So Gmail does not cut it off.
- The review goes out by e-mail. To use other channels, for example Slack, extend `AccessReviewNotification`.
- The `spatie-permission` driver reads the roles of `spatie/laravel-permission` 6, 7 and 8. `AccessReview::extend()` adds a driver.
- `FiltersAccessReview` on the user model changes which users are in the review, for example to leave out inactive users or to include deleted users. The command shows the number of users that the review leaves out, and the number of deleted users.
- A role in `roles` can have its own recipients. They get a review with only their roles.
- `reviews` makes more than one review in one application, each with its own settings.
- `direct_permissions` can be a list of permissions.
- If one message fails, the package still sends the other messages.
- The texts are in English and Swedish.
- `php artisan access-review:send` sends the review. `--dry-run` shows it and does not send it.

## Unreleased

- First version.
- The package sends an access review each quarter. `frequency` changes this to monthly, half-yearly, yearly or a cron expression.
- The review shows the users of each role, and the permissions that users have directly.
- `roles` selects the roles, with wildcards. `!` leaves a role out. The review names the roles that it does not include and the roles that do not exist.
- `columns` adds attributes of the user, for example the last login.
- The e-mail has all the users in a CSV file, with empty columns for the decisions. `csv_separator` changes the separator.
- The e-mail lists the users of the smallest roles first, up to `users_in_mail`. So Gmail does not cut it off.
- The review goes out by e-mail. To use other channels, for example Slack, extend `AccessReviewNotification`.
- The `spatie-permission` driver reads the roles of `spatie/laravel-permission` 6, 7 and 8. `AccessReview::extend()` adds a driver.
- `FiltersAccessReview` on the user model changes which users are in the review, for example to leave out inactive users or to include deleted users. The command shows the number of users that the review leaves out, and the number of deleted users.
- A role in `roles` can have its own recipients. They get a review with only their roles.
- `reviews` makes more than one review in one application, each with its own settings.
- `direct_permissions` can be a list of permissions.
- If one message fails, the package still sends the other messages.
- The texts are in English and Swedish.
- `php artisan access-review:send` sends the review. `--dry-run` shows it and does not send it.
