<?php

namespace Bernskiold\LaravelAccessReview;

use Carbon\CarbonInterface;

/**
 * Who has access to the application at one moment.
 */
final readonly class Review
{
    /**
     * @param  list<string>  $roles  The roles in the review.
     * @param  list<ReviewedUser>  $users  The users that have access, sorted by name.
     * @param  list<string>  $columns  The labels of the details of each user.
     * @param  list<string>  $unknownRoles  The roles in the configuration that do not exist.
     * @param  list<string>  $excludedRoles  The roles that exist but are not in the review.
     * @param  int  $hiddenUsers  The number of users with a role or a permission that the user model leaves out.
     * @param  int  $deletedUsers  The number of deleted users with a role or a permission that are not in the review.
     * @param  bool  $partial  True if the review has only the roles of one recipient.
     * @param  array<string, mixed>  $settings  The configuration of this review.
     * @param  string|null  $name  The name in the "reviews" setting.
     */
    public function __construct(
        public string $app,
        public string $environment,
        public string $period,
        public CarbonInterface $date,
        public array $roles,
        public array $users,
        public array $columns = [],
        public array $unknownRoles = [],
        public array $excludedRoles = [],
        public int $hiddenUsers = 0,
        public int $deletedUsers = 0,
        public bool $partial = false,
        public array $settings = [],
        public ?string $name = null,
    ) {}

    public function title(): string
    {
        return __('access-review::access-review.title', ['period' => $this->period, 'app' => $this->app]);
    }

    /**
     * The part of the review for the recipient of some roles. It does not have
     * the direct permissions or the warnings. The full review has them.
     *
     * @param  list<string>  $roles
     */
    public function onlyRoles(array $roles): self
    {
        $users = array_map(fn (ReviewedUser $user) => new ReviewedUser(
            id: $user->id,
            name: $user->name,
            email: $user->email,
            details: $user->details,
            roles: array_values(array_intersect($user->roles, $roles)),
        ), $this->users);

        return new self(
            app: $this->app,
            environment: $this->environment,
            period: $this->period,
            date: $this->date,
            roles: array_values(array_intersect($this->roles, $roles)),
            users: array_values(array_filter($users, fn (ReviewedUser $user) => $user->roles !== [])),
            columns: $this->columns,
            partial: true,
            settings: $this->settings,
            name: $this->name,
        );
    }

    /**
     * @return list<ReviewedUser>
     */
    public function usersWithRole(string $role): array
    {
        return array_values(array_filter($this->users, fn (ReviewedUser $user) => in_array($role, $user->roles, true)));
    }

    /**
     * @return list<ReviewedUser>
     */
    public function usersWithDirectPermissions(): array
    {
        return array_values(array_filter($this->users, fn (ReviewedUser $user) => $user->permissions !== []));
    }

    /**
     * @return list<string>
     */
    public function headers(): array
    {
        return [
            __('access-review::access-review.columns.type'),
            __('access-review::access-review.columns.access'),
            __('access-review::access-review.columns.user_id'),
            __('access-review::access-review.columns.name'),
            __('access-review::access-review.columns.email'),
            ...$this->columns,
        ];
    }

    /**
     * One row for each role and each direct permission of each user.
     *
     * @return list<list<string>>
     */
    public function rows(): array
    {
        $rows = [];

        foreach ($this->roles as $role) {
            foreach ($this->usersWithRole($role) as $user) {
                $rows[] = $this->row('role', $role, $user);
            }
        }

        foreach ($this->usersWithDirectPermissions() as $user) {
            foreach ($user->permissions as $permission) {
                $rows[] = $this->row('permission', $permission, $user);
            }
        }

        return $rows;
    }

    /**
     * The rows as a CSV file, with empty columns for the decisions of the
     * reviewer.
     */
    public function toCsv(): string
    {
        $stream = fopen('php://temp', 'r+');
        $separator = $this->settings['csv_separator'] ?? ',';

        // Excel needs the byte order mark to read the file as UTF-8.
        fwrite($stream, "\u{FEFF}");

        fputcsv($stream, [
            ...$this->headers(),
            __('access-review::access-review.columns.decision'),
            __('access-review::access-review.columns.comment'),
        ], $separator, escape: '');

        foreach ($this->rows() as $row) {
            fputcsv($stream, [...array_map($this->withoutFormula(...), $row), '', ''], $separator, escape: '');
        }

        $csv = stream_get_contents($stream, offset: 0);

        fclose($stream);

        return $csv;
    }

    /**
     * @return list<string>
     */
    private function row(string $type, string $access, ReviewedUser $user): array
    {
        return [
            __("access-review::access-review.types.{$type}"),
            $access,
            (string) $user->id,
            $user->name,
            $user->email,
            ...array_values($user->details),
        ];
    }

    /**
     * Users can often select their own name. A spreadsheet runs a value that
     * starts with one of these characters as a formula. If the spreadsheet
     * uses a different separator, the part after the separator is a value too.
     */
    private function withoutFormula(string $value): string
    {
        return (string) preg_replace('/(^|[,;\t])(?=[=+\-@\t\r])/', "$1'", $value);
    }
}
