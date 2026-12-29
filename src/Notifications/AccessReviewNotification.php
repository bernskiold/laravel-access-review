<?php

namespace Bernskiold\LaravelAccessReview\Notifications;

use Bernskiold\LaravelAccessReview\Review;
use Bernskiold\LaravelAccessReview\ReviewedUser;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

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
        $groups = $this->groups();

        return (new MailMessage)
            ->subject($this->review->title())
            ->markdown('access-review::mail.review', [
                'review' => $this->review,
                'url' => $this->url(),
                'groups' => $groups,
                'unlisted' => array_column(array_filter($groups, fn (array $group) => ! $group['listed']), 'heading'),
                'emptyRoles' => array_values(array_filter(
                    $this->review->roles,
                    fn (string $role) => $this->review->usersWithRole($role) === [],
                )),
            ])
            ->attachData(
                $this->review->toCsv(),
                Str::slug("access-review {$this->review->name} {$this->review->date->format('Y-m-d')}").'.csv',
                ['mime' => 'text/csv'],
            );
    }

    /**
     * The roles that have users, and the direct permissions. Some mail services
     * cut off a large e-mail, so the e-mail only lists a number of users. The
     * groups with the fewest users come first, because an important role often
     * has few users.
     *
     * @return list<array{heading: string, users: list<ReviewedUser>, direct: bool, listed: bool}>
     */
    protected function groups(): array
    {
        $groups = array_map(
            fn (string $role) => ['name' => $role, 'users' => $this->review->usersWithRole($role), 'direct' => false],
            $this->review->roles,
        );

        $groups[] = [
            'name' => __('access-review::access-review.direct_permissions'),
            'users' => $this->review->usersWithDirectPermissions(),
            'direct' => true,
        ];

        $groups = array_values(array_filter($groups, fn (array $group) => $group['users'] !== []));
        $sizes = array_map(fn (array $group) => count($group['users']), $groups);
        asort($sizes);

        $space = (int) $this->review->settings['users_in_mail'];
        $listed = [];

        foreach ($sizes as $index => $size) {
            $space -= $size + 1; // The heading needs space too.
            $listed[$index] = $space >= 0;
        }

        return array_map(fn (array $group, int $index) => [
            'heading' => __('access-review::access-review.heading', ['name' => $group['name'], 'count' => $sizes[$index]]),
            'users' => $group['users'],
            'direct' => $group['direct'],
            'listed' => $listed[$index],
        ], $groups, array_keys($groups));
    }

    /**
     * The page where the reviewer changes the access.
     */
    protected function url(): ?string
    {
        $url = $this->review->settings['url'];

        return filled($url) ? url($url) : null;
    }
}
