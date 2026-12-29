# Changelog

This file records all the important changes to `laravel-access-review`.

## Unreleased

- First version.
- The package sends an access review each quarter. `frequency` changes this to monthly, half-yearly, yearly or a cron expression.
- The review shows the users of each role, and the permissions that users have directly.
- `roles` selects the roles, with wildcards. `!` leaves a role out. The review names the roles that it does not include and the roles that do not exist.
- `columns` adds attributes of the user, for example the last login.
- The e-mail has all the users in a CSV file, with empty columns for the decisions. `csv_separator` changes the separator.
- The review goes out by e-mail. To use other channels, for example Slack, extend `AccessReviewNotification`.
- The `spatie-permission` driver reads the roles of `spatie/laravel-permission` 6, 7 and 8. `AccessReview::extend()` adds a driver.
- `FiltersAccessReview` on the user model leaves users out of the review, for example inactive users.
- A role in `roles` can have its own recipients. They get a review with only their roles.
- The texts are in English and Swedish.
- `php artisan access-review:send` sends the review. `--dry-run` shows it and does not send it.
