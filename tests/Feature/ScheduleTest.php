<?php

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Exceptions;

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
        ->and(scheduledReviews()[0]->timezone->getName())->toBe('Europe/Stockholm');
});

it('does not schedule a review without a frequency', function (?string $frequency) {
    config(['access-review.frequency' => $frequency]);

    expect(scheduledReviews())->toBe([]);
})->with([null, '']);

it('reports a mistake in the schedule once a day, and keeps the other scheduled tasks', function (string $key, string $value) {
    Exceptions::fake();
    config(["access-review.{$key}" => $value]);

    app(Schedule::class)->call(fn () => null)->everyMinute();

    expect(app(Schedule::class)->events())->toHaveCount(2)
        ->and(scheduledReviews())->toBe([]);

    Exceptions::assertNothingReported();

    $this->travelTo('2027-01-02 00:01:00');
    $this->artisan('schedule:run');
    Exceptions::assertNothingReported();

    $this->travelTo('2027-01-03 00:00:00');
    $this->artisan('schedule:run');

    expect(Exceptions::reported())->toHaveCount(1)
        ->and(Exceptions::reported()[0]->getMessage())->toContain($value);
})->with([
    ['frequency', 'quaterly'],
    ['time', '25:00'],
    ['timezone', 'Europe/Stokholm'],
]);
