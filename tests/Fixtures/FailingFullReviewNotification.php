<?php

namespace Bernskiold\LaravelAccessReview\Tests\Fixtures;

use Bernskiold\LaravelAccessReview\Notifications\AccessReviewNotification;
use Illuminate\Notifications\Messages\MailMessage;
use RuntimeException;

class FailingFullReviewNotification extends AccessReviewNotification
{
    public function toMail(object $notifiable): MailMessage
    {
        if (! $this->review->partial) {
            throw new RuntimeException('The mail server does not answer.');
        }

        return parent::toMail($notifiable);
    }
}
