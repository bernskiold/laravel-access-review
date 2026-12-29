<?php

namespace Bernskiold\LaravelAccessReview\Tests\Fixtures;

use Bernskiold\LaravelAccessReview\Contracts\Driver;

class ArrayDriver implements Driver
{
    /**
     * @param  array<string, list<int>>  $roles
     */
    public function __construct(
        protected array $roles,
    ) {}

    public function roles(string $userModel): array
    {
        return $this->roles;
    }

    public function directPermissions(string $userModel): array
    {
        return [];
    }
}
