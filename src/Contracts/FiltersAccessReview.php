<?php

namespace Bernskiold\LaravelAccessReview\Contracts;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * For a user model that changes which users are in the review, for example to
 * leave out inactive users or to include deleted users.
 */
interface FiltersAccessReview
{
    /**
     * A query scope for the users in the review. The review only has the users
     * that have a role or a permission, so the scope cannot add other users.
     *
     * @param  Builder<Model>  $query
     */
    public function scopeForAccessReview(Builder $query): void;
}
