<?php

namespace Bernskiold\LaravelAccessReview\Contracts;

use Illuminate\Database\Eloquent\Model;

/**
 * Reads who has access from a permission system.
 */
interface Driver
{
    /**
     * All the roles, and the keys of the users that have each role. Include
     * the roles that no user has, with an empty list.
     *
     * @param  class-string<Model>  $userModel
     * @return array<string, list<int|string>> Role name => user keys.
     */
    public function roles(string $userModel): array;

    /**
     * The permissions that users have directly, and not through a role, with
     * the keys of the users that have each permission. If the permission
     * system does not have this, return an empty array.
     *
     * @param  class-string<Model>  $userModel
     * @return array<string, list<int|string>> Permission name => user keys.
     */
    public function directPermissions(string $userModel): array;
}
