<?php

namespace Bernskiold\LaravelAccessReview\Enums;

use Carbon\CarbonInterface;
use Cron\CronExpression;
use InvalidArgumentException;

enum Frequency: string
{
    case Monthly = 'monthly';
    case Quarterly = 'quarterly';
    case HalfYearly = 'half-yearly';
    case Yearly = 'yearly';

    /**
     * The cron expression for the "frequency" setting. The setting is the
     * value of a case, or a cron expression.
     */
    public static function toCron(string $frequency, string $time): string
    {
        $case = self::tryFrom($frequency);
        $cron = $case?->cron($time) ?? $frequency;

        if (! CronExpression::isValidExpression($cron)) {
            throw new InvalidArgumentException($case
                ? sprintf('The access review time "%s" is not correct. Set "access-review.time" to a time such as "08:00".', $time)
                : sprintf(
                    'The access review frequency "%s" is not correct. Set "access-review.frequency" to %s, or a cron expression.',
                    $frequency,
                    implode(', ', array_column(self::cases(), 'value')),
                ));
        }

        return $cron;
    }

    /**
     * The first day of each period at the given time, for example "08:00".
     */
    public function cron(string $time): string
    {
        [$hour, $minute] = [...explode(':', $time), 0];

        return sprintf('%d %d 1 %s *', $minute, $hour, match ($this) {
            self::Monthly => '*',
            self::Quarterly => '1,4,7,10',
            self::HalfYearly => '1,7',
            self::Yearly => '1',
        });
    }

    /**
     * The name of the period that has the date, for example "Q1 2027".
     */
    public function period(CarbonInterface $date): string
    {
        return match ($this) {
            self::Monthly => $date->translatedFormat('F Y'),
            self::Quarterly => "Q{$date->quarter} {$date->year}",
            self::HalfYearly => ($date->month <= 6 ? 'H1' : 'H2')." {$date->year}",
            self::Yearly => (string) $date->year,
        };
    }
}
