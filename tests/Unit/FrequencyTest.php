<?php

use Bernskiold\LaravelAccessReview\Enums\Frequency;
use Carbon\CarbonImmutable;

it('changes a frequency to a cron expression', function (string $frequency, string $cron) {
    expect(Frequency::toCron($frequency, '07:30'))->toBe($cron);
})->with([
    ['monthly', '30 7 1 * *'],
    ['quarterly', '30 7 1 1,4,7,10 *'],
    ['half-yearly', '30 7 1 1,7 *'],
    ['yearly', '30 7 1 1 *'],
    ['0 9 15 2 *', '0 9 15 2 *'],
]);

it('does not accept an unknown frequency', function () {
    Frequency::toCron('quaterly', '08:00');
})->throws(InvalidArgumentException::class, 'quaterly');

it('does not accept a time that does not exist', function () {
    Frequency::toCron('quarterly', '25:00');
})->throws(InvalidArgumentException::class, '25:00');

it('names the period of a date', function (Frequency $frequency, string $date, string $period) {
    expect($frequency->period(CarbonImmutable::parse($date)))->toBe($period);
})->with([
    [Frequency::Monthly, '2027-02-01', 'February 2027'],
    [Frequency::Quarterly, '2027-03-31', 'Q1 2027'],
    [Frequency::Quarterly, '2027-04-01', 'Q2 2027'],
    [Frequency::HalfYearly, '2027-06-30', 'H1 2027'],
    [Frequency::HalfYearly, '2027-07-01', 'H2 2027'],
    [Frequency::Yearly, '2027-07-01', '2027'],
]);
