<?php

namespace Bernskiold\LaravelAccessReview;

/**
 * A user in a review, with the access that the user has.
 */
final readonly class ReviewedUser
{
    /**
     * @param  array<string, string>  $details  Label => value, from the "columns" setting.
     * @param  list<string>  $roles  The roles in the review that the user has.
     * @param  list<string>  $permissions  The permissions that the user has directly, and not through a role.
     */
    public function __construct(
        public int|string $id,
        public string $name,
        public string $email,
        public array $details = [],
        public array $roles = [],
        public array $permissions = [],
    ) {}
}
