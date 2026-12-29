<?php

namespace Bernskiold\LaravelAccessReview\Exceptions;

use RuntimeException;

class MissingRecipients extends RuntimeException
{
    public static function make(?string $review = null): self
    {
        return new self($review === null
            ? __('access-review::access-review.missing_recipients')
            : __('access-review::access-review.missing_recipients_of_review', ['name' => $review]));
    }
}
