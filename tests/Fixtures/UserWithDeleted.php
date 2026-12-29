<?php

namespace Bernskiold\LaravelAccessReview\Tests\Fixtures;

use Illuminate\Database\Eloquent\Builder;

class UserWithDeleted extends FilteredUser
{
    public function scopeForAccessReview(Builder $query): void
    {
        $query->withTrashed()->withCount('roles');
    }
}
