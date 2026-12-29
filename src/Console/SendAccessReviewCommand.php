<?php

namespace Bernskiold\LaravelAccessReview\Console;

use Bernskiold\LaravelAccessReview\AccessReviewManager;
use Bernskiold\LaravelAccessReview\Exceptions\MissingRecipients;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Formatter\OutputFormatter;

#[AsCommand(name: 'access-review:send')]
class SendAccessReviewCommand extends Command
{
    protected $signature = 'access-review:send
        {--dry-run : Show the review here, and do not send it}';

    protected $description = 'Send the access review to its recipients.';

    public function handle(AccessReviewManager $manager): int
    {
        $review = $this->option('dry-run') ? $manager->review() : $manager->send();

        if ($this->option('dry-run')) {
            $this->table($review->headers(), array_map(
                fn (array $row) => array_map(OutputFormatter::escape(...), $row),
                $review->rows(),
            ));

            $deliveries = $manager->deliveries($review);

            if ($deliveries === []) {
                $this->components->warn(MissingRecipients::make()->getMessage());
            }

            foreach ($deliveries as $delivery) {
                $this->components->twoColumnDetail(
                    implode(', ', Arr::flatten($delivery['notifiable']->routes)),
                    $delivery['review']->partial ? implode(', ', $delivery['review']->roles) : __('access-review::access-review.command.full_review'),
                );
            }
        }

        if ($review->unknownRoles !== []) {
            $this->components->warn(__('access-review::access-review.unknown_roles', ['roles' => implode(', ', $review->unknownRoles)]));
        }

        if ($review->hiddenUsers > 0) {
            $this->components->warn(trans_choice('access-review::access-review.hidden_users', $review->hiddenUsers));
        }

        if ($review->excludedRoles !== []) {
            $this->components->info(__('access-review::access-review.excluded_roles', ['roles' => implode(', ', $review->excludedRoles)]));
        }

        $this->components->info(trans_choice(
            'access-review::access-review.command.'.($this->option('dry-run') ? 'not_sent' : 'sent'),
            count($review->users),
            ['title' => $review->title()],
        ));

        return self::SUCCESS;
    }
}
