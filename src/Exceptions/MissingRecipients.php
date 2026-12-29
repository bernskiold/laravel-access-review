<?php

namespace Bernskiold\LaravelAccessReview\Exceptions;

use RuntimeException;

class MissingRecipients extends RuntimeException
{
    public static function make(?string $review = null): self
    {
        return new self(($review === null ? 'The access review' : "The access review \"{$review}\"").' has no recipients. Set ACCESS_REVIEW_MAIL_TO, or add a recipient to "access-review.recipients". To stop the scheduled review, set "access-review.frequency" to null.');
    }
}
