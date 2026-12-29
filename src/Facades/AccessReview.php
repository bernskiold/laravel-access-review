<?php

namespace Bernskiold\LaravelAccessReview\Facades;

use Bernskiold\LaravelAccessReview\AccessReviewManager;
use Bernskiold\LaravelAccessReview\Contracts\Driver;
use Bernskiold\LaravelAccessReview\Review;
use Closure;
use Illuminate\Support\Facades\Facade;

/**
 * @method static Review review()
 * @method static Review send()
 * @method static Driver driver(string|null $driver = null)
 * @method static AccessReviewManager extend(string $driver, Closure $callback)
 *
 * @see AccessReviewManager
 */
class AccessReview extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return AccessReviewManager::class;
    }
}
