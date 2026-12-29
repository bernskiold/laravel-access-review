<?php

namespace Bernskiold\LaravelAccessReview\Tests\Fixtures;

use Bernskiold\LaravelAccessReview\Contracts\FiltersAccessReview;
use Illuminate\Database\Eloquent\Builder;

class FilteredUser extends User implements FiltersAccessReview
{
    protected $table = 'users';

    public function getMorphClass(): string
    {
        return User::class;
    }

    public function scopeForAccessReview(Builder $query): void
    {
        $query->where('is_active', true)->orWhere('email', 'always@example.com');
    }
}
