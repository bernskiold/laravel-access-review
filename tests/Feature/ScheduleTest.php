<?php

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;

/**
 * @return list<Event>
 */
function scheduledReviews(): array
{
    return array_values(array_filter(
        app(Schedule::class)->events(),
        fn (Event $event) => str_contains((string) $event->command, 'access-review:send'),
    ));
}

it('schedules a quarterly review by default', function () {
    expect(scheduledReviews())->toHaveCount(1)
        ->and(scheduledReviews()[0]->expression)->toBe('0 8 1 1,4,7,10 *')
        ->and(scheduledReviews()[0]->onOneServer)->toBeTrue();
});

it('uses the frequency, the time and the time zone in the configuration', function () {
    config(['access-review.frequency' => 'monthly', 'access-review.time' => '06:15', 'access-review.timezone' => 'Europe/Stockholm']);

    expect(scheduledReviews()[0]->expression)->toBe('15 6 1 * *')
        ->and(scheduledReviews()[0]->timezone)->toBe('Europe/Stockholm');
});

it('does not schedule a review without a frequency', function (?string $frequency) {
    config(['access-review.frequency' => $frequency]);

    expect(scheduledReviews())->toBe([]);
})->with([null, '']);
