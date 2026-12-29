<?php

namespace Bernskiold\LaravelAccessReview\Exceptions;

use RuntimeException;

class MissingRecipients extends RuntimeException
{
    public static function make(?string $review = null): self
    {
        return new self(__('access-review::access-review.missing_recipients', [
            'name' => $review === null ? '' : " \"{$review}\"",
        ]));
    }
}
