<?php

use Illuminate\Support\Arr;

it('has all the texts in Swedish', function () {
    $keys = fn (string $locale) => array_keys(Arr::dot(require __DIR__."/../../lang/{$locale}/access-review.php"));

    expect($keys('sv'))->toBe($keys('en'));
});
