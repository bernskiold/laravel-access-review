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
use Illuminate\Support\Collection;
use Illuminate\Support\Manager;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Spatie\Permission\PermissionRegistrar;
use Stringable;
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
     * Read who has access now.
     */
    public function review(): Review
    {
        $userModel = $this->userModel();
        $patterns = $this->names($this->roleRecipients());

        $allRoles = $this->driver()->roles($userModel);
        ksort($allRoles, SORT_NATURAL | SORT_FLAG_CASE);

        $excluded = array_map(
            fn (string $pattern) => substr($pattern, 1),
            array_filter($patterns, fn (string $pattern) => str_starts_with($pattern, '!')),
        );

        $roles = array_filter(
            $allRoles,
            fn (int|string $role) => Str::is($patterns, (string) $role) && ! Str::is($excluded, (string) $role),
            ARRAY_FILTER_USE_KEY,
        );

        $permissions = $this->config->get('access-review.direct_permissions')
            ? $this->driver()->directPermissions($userModel)
            : [];
        ksort($permissions, SORT_NATURAL | SORT_FLAG_CASE);

        $date = now($this->config->get('access-review.timezone'));
        $columns = (array) $this->config->get('access-review.columns');
        $users = $this->users($userModel, $roles, $permissions, $columns);

        return new Review(
            app: (string) $this->config->get('app.name'),
            environment: (string) $this->config->get('app.env'),
            period: Frequency::tryFrom((string) $this->config->get('access-review.frequency'))?->period($date)
                ?? $date->translatedFormat('j F Y'),
            date: $date,
            roles: $this->names($roles),
            users: $users,
            columns: array_keys($columns),
            unknownRoles: array_values(array_filter(
                $patterns,
                fn (string $pattern) => ! array_any($allRoles, fn (array $keys, int|string $role) => Str::is(Str::chopStart($pattern, '!'), (string) $role)),
            )),
            excludedRoles: $this->names(array_diff_key($allRoles, $roles)),
            hiddenUsers: $this->existingUsers($userModel, $roles, $permissions) - count($users),
        );
    }

    /**
     * Send the review to the recipients in the configuration.
     *
     * The package does not queue the notification. It has the details of all
     * the users, which can be too large for a queue.
     *
     * @throws MissingRecipients
     */
    public function send(): Review
    {
        $review = $this->review();
        $deliveries = $this->deliveries($review);

        if ($deliveries === []) {
            throw MissingRecipients::make();
        }

        foreach ($deliveries as $delivery) {
            $delivery['notifiable']->notifyNow(new ($this->config->get('access-review.notification'))($delivery['review']));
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
        $main = $this->recipients($this->config->get('access-review.recipients'));

        if ($main === []) {
            return [];
        }

        $notifiable = new AnonymousNotifiable;

        foreach ($main as $channel => $recipients) {
            $notifiable->route($channel, $channel === 'mail' ? $recipients : $recipients[0]);
        }

        $deliveries = [['notifiable' => $notifiable, 'review' => $review]];
        $routes = [];

        foreach ($this->roleRecipients() as $pattern => $channels) {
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
     * @return array<string, array<string, mixed>>
     */
    protected function roleRecipients(): array
    {
        $roles = [];

        foreach ((array) $this->config->get('access-review.roles') as $role => $recipients) {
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
     * @return class-string<Model>
     */
    protected function userModel(): string
    {
        return $this->config->get('access-review.user_model') ?? $this->config->get('auth.providers.users.model');
    }

    /**
     * The users that have a role or a permission. A deleted user, or a user
     * that the user model leaves out, is not in the review.
     *
     * @param  class-string<Model>  $userModel
     * @param  array<string, list<int|string>>  $roles
     * @param  array<string, list<int|string>>  $permissions
     * @param  array<string, string>  $columns
     * @return list<ReviewedUser>
     */
    protected function users(string $userModel, array $roles, array $permissions, array $columns): array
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
            ->tap(fn (Collection $users) => $this->ensureAttributesExist($users->first(), $columns))
            ->map(fn (Model $user) => new ReviewedUser(
                id: $user->getKey(),
                name: $this->text(data_get($user, $this->config->get('access-review.attributes.name'))),
                email: $this->text(data_get($user, $this->config->get('access-review.attributes.email'))),
                details: array_map(fn (string $attribute) => $this->text(data_get($user, $attribute)), $columns),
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
     * @param  array<string, string>  $columns
     */
    protected function ensureAttributesExist(?Model $user, array $columns): void
    {
        foreach ([...array_values((array) $this->config->get('access-review.attributes')), ...array_values($columns)] as $path) {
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
     * The number of users in the database that have a role or a permission,
     * with the deleted users and the users that the user model leaves out.
     *
     * @param  class-string<Model>  $userModel
     * @param  array<string, list<int|string>>  $roles
     * @param  array<string, list<int|string>>  $permissions
     */
    protected function existingUsers(string $userModel, array $roles, array $permissions): int
    {
        return (int) collect(array_keys($this->byUser($roles) + $this->byUser($permissions)))
            ->chunk(1000)
            ->sum(fn ($keys) => $userModel::query()->withoutGlobalScopes()->whereKey($keys->values()->all())->count());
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
    protected function names(array $values): array
    {
        return array_map(strval(...), array_keys($values));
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
