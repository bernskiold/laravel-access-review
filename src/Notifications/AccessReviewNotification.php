<?php

namespace Bernskiold\LaravelAccessReview\Notifications;

use Bernskiold\LaravelAccessReview\Review;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The review, as an e-mail.
 *
 * To support a different channel, for example Slack, extend this class and
 * add the method of the channel. Then set your class in
 * "access-review.notification", and add the channel to
 * "access-review.recipients".
 */
class AccessReviewNotification extends Notification
{
    public function __construct(
        public readonly Review $review,
    ) {}

    /**
     * The channels that have a recipient.
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return $notifiable instanceof AnonymousNotifiable ? array_keys($notifiable->routes) : ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->review->title())
            ->markdown('access-review::mail.review', [
                'review' => $this->review,
                'url' => $this->url(),
                'limit' => (int) config('access-review.users_per_role'),
            ])
            ->attachData(
                $this->review->toCsv(),
                'access-review-'.$this->review->date->format('Y-m-d').'.csv',
                ['mime' => 'text/csv'],
            );
    }

    /**
     * The page where the reviewer changes the access.
     */
    protected function url(): ?string
    {
        $url = config('access-review.url');

        return filled($url) ? url($url) : null;
    }
}
