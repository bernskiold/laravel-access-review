<?php

namespace Bernskiold\LaravelAccessReview;

use BackedEnum;
use Bernskiold\LaravelAccessReview\Contracts\Driver;
use Bernskiold\LaravelAccessReview\Contracts\FiltersAccessReview;
use Bernskiold\LaravelAccessReview\Drivers\SpatiePermissionDriver;
use Bernskiold\LaravelAccessReview\Enums\Frequency;
use Bernskiold\LaravelAccessReview\Exceptions\MissingRecipients;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Manager;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Spatie\Permission\PermissionRegistrar;
use Stringable;
use Throwable;
use UnitEnum;

/**
 * Makes and sends the review. The AccessReview facade gives this class.
 *
 * @method Driver driver(string|null $driver = null)
 */
class AccessReviewManager extends Manager
{
    public function getDefaultDriver(): string
    {
        return (string) $this->config->get('access-review.driver');
    }

    /**
     * The names in the "reviews" setting. Without this setting there is one
     * review, and its name is null.
     *
     * @return non-empty-list<string|null>
     */
    public function reviews(): array
    {
        return $this->keys((array) $this->config->get('access-review.reviews')) ?: [null];
    }

    /**
     * The settings of a review. A review uses the general settings, and
     * replaces the settings that it has itself. If there is only one review,
     * the name is not necessary.
     *
     * @return array<string, mixed>
     */
    public function settings(?string $name = null): array
    {
        $names = $this->reviews();
        $name ??= count($names) === 1 ? $names[0] : null;

        if (! in_array($name, $names, true)) {
            throw new InvalidArgumentException($names === [null]
                ? sprintf('There is no access review "%s". The "access-review.reviews" setting is empty.', $name)
                : sprintf('There is no access review "%s". Use one of these: %s.', $name, implode(', ', $names)));
        }

        return array_replace(
            $this->config->get('access-review'),
            $name === null ? [] : (array) $this->config->get('access-review.reviews')[$name],
        );
    }

    /**
     * Read who has access now.
     */
    public function review(?string $name = null): Review
    {
        $settings = $this->settings($name);
        $driver = $this->driver($settings['driver']);
        $userModel = $settings['user_model'] ?? $this->config->get('auth.providers.users.model');
        $patterns = $this->keys($this->roleRecipients($settings));

        $allRoles = $driver->roles($userModel);
        $roles = $this->matching($allRoles, $patterns);

        $permissions = $settings['direct_permissions'] === false
            ? []
            : $this->matching(
                $driver->directPermissions($userModel),
                $settings['direct_permissions'] === true ? ['*'] : (array) $settings['direct_permissions'],
            );

        $date = now($settings['timezone']);
        $users = $this->users($userModel, $roles, $permissions, $settings);
        [$hiddenUsers, $deletedUsers] = $this->missingUsers($userModel, $roles, $permissions, $users);

        return new Review(
            app: (string) ($settings['name'] ?? $this->config->get('app.name')),
            environment: (string) $this->config->get('app.env'),
            period: Frequency::tryFrom((string) $settings['frequency'])?->period($date)
                ?? $date->translatedFormat('j F Y'),
            date: $date,
            roles: $this->keys($roles),
            users: $users,
            columns: array_keys($settings['columns']),
            unknownRoles: array_values(array_filter(
                $patterns,
                fn (string $pattern) => $this->matching($allRoles, [Str::chopStart($pattern, '!')]) === [],
            )),
            excludedRoles: $this->keys($this->sorted(array_diff_key($allRoles, $roles))),
            hiddenUsers: $hiddenUsers,
            deletedUsers: $deletedUsers,
            settings: $settings,
            name: $name,
        );
    }

    /**
     * Send a review to the recipients in the configuration.
     *
     * If one message fails, the package still sends the other messages. Then
     * it throws the first exception.
     *
     * The package does not queue the notification. It has the details of all
     * the users, which can be too large for a queue.
     *
     * @throws MissingRecipients
     */
    public function send(?string $name = null): Review
    {
        $review = $this->review($name);
        $deliveries = $this->deliveries($review);

        if ($deliveries === []) {
            throw MissingRecipients::make($name);
        }

        $failures = [];

        foreach ($deliveries as $delivery) {
            try {
                $delivery['notifiable']->notifyNow(new ($review->settings['notification'])($delivery['review']));
            } catch (Throwable $exception) {
                $failures[] = $exception;
            }
        }

        foreach (array_slice($failures, 1) as $exception) {
            report($exception);
        }

        if ($failures !== []) {
            throw $failures[0];
        }

        return $review;
    }

    /**
     * Who gets which review. The main recipients get the full review. Each
     * recipient of a role gets one review, with all the roles of that
     * recipient. Without main recipients, the list is empty, because then
     * nobody would review the other roles.
     *
     * @return list<array{notifiable: AnonymousNotifiable, review: Review}>
     */
    public function deliveries(Review $review): array
    {
        $main = $this->recipients($review->settings['recipients']);

        if ($main === []) {
            return [];
        }

        $notifiable = new AnonymousNotifiable;

        foreach ($main as $channel => $recipients) {
            $notifiable->route($channel, $channel === 'mail' ? $recipients : $recipients[0]);
        }

        $deliveries = [['notifiable' => $notifiable, 'review' => $review]];
        $routes = [];

        foreach ($this->roleRecipients($review->settings) as $pattern => $channels) {
            $roles = array_filter($review->roles, fn (string $role) => Str::is((string) $pattern, $role));

            foreach ($this->recipients($channels) as $channel => $recipients) {
                foreach ($recipients as $recipient) {
                    if ($roles === [] || in_array($recipient, $main[$channel] ?? [], true)) {
                        continue;
                    }

                    $key = $channel.serialize($recipient);
                    $routes[$key] ??= ['channel' => $channel, 'recipient' => $recipient, 'roles' => []];
                    array_push($routes[$key]['roles'], ...$roles);
                }
            }
        }

        foreach ($routes as $route) {
            $deliveries[] = [
                'notifiable' => (new AnonymousNotifiable)->route($route['channel'], $route['recipient']),
                'review' => $review->onlyRoles($route['roles']),
            ];
        }

        return $deliveries;
    }

    /**
     * The roles in the configuration, with the recipients of each role. An
     * item is a role, or a role => recipients pair. The recipients are e-mail
     * addresses, or a channel => recipient array.
     *
     * @param  array<string, mixed>  $settings
     * @return array<string, array<string, mixed>>
     */
    protected function roleRecipients(array $settings): array
    {
        $roles = [];

        foreach ((array) $settings['roles'] as $role => $recipients) {
            if (is_int($role) && is_string($recipients)) {
                $roles[$recipients] ??= [];

                continue;
            }

            $roles[$role] = is_array($recipients) && ! array_is_list($recipients) ? $recipients : ['mail' => $recipients];
        }

        return $roles;
    }

    /**
     * The recipients of each channel that has one. Only "mail" can have more
     * than one recipient.
     *
     * @param  array<string, mixed>|null  $channels
     * @return array<string, non-empty-list<mixed>>
     */
    protected function recipients(?array $channels): array
    {
        $recipients = [];

        foreach ($channels ?? [] as $channel => $recipient) {
            $recipients[$channel] = array_values(array_filter(
                $channel === 'mail'
                    ? array_map('trim', is_array($recipient) ? $recipient : explode(',', (string) $recipient))
                    : [$recipient],
                filled(...),
            ));
        }

        return array_filter($recipients);
    }

    protected function createSpatiePermissionDriver(): Driver
    {
        if (! class_exists(PermissionRegistrar::class)) {
            throw new RuntimeException('The "spatie-permission" driver needs spatie/laravel-permission. Install it, or set "access-review.driver".');
        }

        return new SpatiePermissionDriver($this->container->make(PermissionRegistrar::class));
    }

    /**
     * The users that have a role or a permission. A deleted user, or a user
     * that the user model leaves out, is not in the review.
     *
     * @param  class-string<Model>  $userModel
     * @param  array<string, list<int|string>>  $roles
     * @param  array<string, list<int|string>>  $permissions
     * @param  array<string, mixed>  $settings
     * @return list<ReviewedUser>
     */
    protected function users(string $userModel, array $roles, array $permissions, array $settings): array
    {
        $filters = is_subclass_of($userModel, FiltersAccessReview::class);
        $rolesByUser = $this->byUser($roles);
        $permissionsByUser = $this->byUser($permissions);

        return collect(array_keys($rolesByUser + $permissionsByUser))
            ->chunk(1000)
            ->flatMap(fn ($keys) => $userModel::query()
                ->whereKey($keys->values()->all())
                ->when($filters, fn (Builder $query) => $query->scopes(['forAccessReview']))
                ->get())
            ->tap(fn (Collection $users) => $this->ensureAttributesExist($users->first(), [...$settings['attributes'], ...$settings['columns']]))
            ->map(fn (Model $user) => new ReviewedUser(
                id: $user->getKey(),
                name: $this->text(data_get($user, $settings['attributes']['name'])),
                email: $this->text(data_get($user, $settings['attributes']['email'])),
                details: array_map(fn (string $attribute) => $this->text(data_get($user, $attribute)), $settings['columns']),
                roles: $rolesByUser[$user->getKey()] ?? [],
                permissions: $permissionsByUser[$user->getKey()] ?? [],
            ))
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();
    }

    /**
     * Without this check, a mistake in the name of an attribute gives an empty
     * column. The reviewer could then think that a user never signed in.
     *
     * @param  array<string, string>  $attributes
     */
    protected function ensureAttributesExist(?Model $user, array $attributes): void
    {
        foreach ($attributes as $path) {
            $attribute = Str::before($path, '.');

            if ($user !== null && ! $user->hasAttribute($attribute) && ! $user->isRelation($attribute)) {
                throw new InvalidArgumentException(sprintf(
                    'The user model has no "%s" attribute. Correct "access-review.columns" or "access-review.attributes".',
                    $attribute,
                ));
            }
        }
    }

    /**
     * The number of users that have a role or a permission but are not in the
     * review: first the users that the user model leaves out, then the deleted
     * users. A user that is not in the database does not count.
     *
     * @param  class-string<Model>  $userModel
     * @param  array<string, list<int|string>>  $roles
     * @param  array<string, list<int|string>>  $permissions
     * @param  list<ReviewedUser>  $users  The users in the review.
     * @return array{int, int}
     */
    protected function missingUsers(string $userModel, array $roles, array $permissions, array $users): array
    {
        $model = new $userModel;
        $missing = 0;
        $deleted = 0;

        $keys = array_diff(
            array_keys($this->byUser($roles) + $this->byUser($permissions)),
            array_column($users, 'id'),
        );

        foreach (array_chunk($keys, 1000) as $chunk) {
            $query = $userModel::query()->withoutGlobalScopes()->whereKey($chunk);
            $missing += $query->count();

            if (method_exists($model, 'getQualifiedDeletedAtColumn')) {
                $deleted += $query->whereNotNull($model->getQualifiedDeletedAtColumn())->count();
            }
        }

        return [$missing - $deleted, $deleted];
    }

    /**
     * @param  array<string, list<int|string>>  $holders  Name => user keys.
     * @return array<int|string, list<string>> User key => names.
     */
    protected function byUser(array $holders): array
    {
        $names = [];

        foreach ($holders as $name => $keys) {
            foreach ($keys as $key) {
                $names[$key][] = (string) $name;
            }
        }

        return $names;
    }

    /**
     * PHP changes an array key such as "2027" to a number.
     *
     * @param  array<string, mixed>  $values
     * @return list<string>
     */
    protected function keys(array $values): array
    {
        return array_map(strval(...), array_keys($values));
    }

    /**
     * The roles or the permissions that match the patterns, sorted by name. A
     * pattern with "!" leaves a name out.
     *
     * @param  array<string, list<int|string>>  $holders
     * @param  array<int, string>  $patterns
     * @return array<string, list<int|string>>
     */
    protected function matching(array $holders, array $patterns): array
    {
        [$excluded, $included] = array_map(array_values(...), Arr::partition(
            $patterns,
            fn (string $pattern) => str_starts_with($pattern, '!'),
        ));

        $excluded = array_map(fn (string $pattern) => substr($pattern, 1), $excluded);

        return $this->sorted(array_filter(
            $holders,
            fn (int|string $name) => Str::is($included, (string) $name) && ! Str::is($excluded, (string) $name),
            ARRAY_FILTER_USE_KEY,
        ));
    }

    /**
     * @param  array<string, list<int|string>>  $holders
     * @return array<string, list<int|string>>
     */
    protected function sorted(array $holders): array
    {
        ksort($holders, SORT_NATURAL | SORT_FLAG_CASE);

        return $holders;
    }

    protected function text(mixed $value): string
    {
        return match (true) {
            $value === null, $value === '' => __('access-review::access-review.empty'),
            is_bool($value) => __('access-review::access-review.'.($value ? 'yes' : 'no')),
            $value instanceof DateTimeInterface => $value->format('Y-m-d'),
            $value instanceof BackedEnum => (string) $value->value,
            $value instanceof UnitEnum => $value->name,
            is_scalar($value), $value instanceof Stringable => (string) $value,
            default => '',
        };
    }
}
