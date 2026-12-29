<?php

namespace Bernskiold\LaravelAccessReview\Contracts;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * For a user model that leaves users out of the review, for example inactive
 * users.
 */
interface FiltersAccessReview
{
    /**
     * Add conditions to the query for the users to keep in the review.
     *
     * @param  Builder<Model>  $query
     */
    public function filterAccessReview(Builder $query): void;
}
