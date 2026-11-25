<?php

namespace App\Domain\Pharmacies\Services;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Validation\ValidationException;

class WeeklyPharmacyHours
{
    public const TIMEZONE = 'Africa/Cairo';

    private const DAY_MINUTES = 1440;

    private const WEEK_MINUTES = 10080;

    public function validate(array $hours): void
    {
        $intervals = $this->intervals($hours);
        sort($intervals);
        $previousEnd = 0;
        foreach ($intervals as [$start, $end]) {
            if ($start < $previousEnd || $start === $end) {
                throw ValidationException::withMessages(['operating_hours' => 'Opening windows must be nonzero and cannot overlap.']);
            }
            $previousEnd = $end;
        }
    }

    public function isOpen(array $hours, DateTimeInterface $instant): bool
    {
        $local = CarbonImmutable::instance($instant)->setTimezone(self::TIMEZONE);
        $minute = ($local->dayOfWeekIso - 1) * self::DAY_MINUTES + $local->hour * 60 + $local->minute;

        foreach ($this->intervals($hours) as [$start, $end]) {
            if ($start <= $minute && $minute < $end) {
                return true;
            }
        }

        return false;
    }

    /** @return list<array{int, int}> */
    private function intervals(array $hours): array
    {
        $intervals = [];
        foreach ($hours as $window) {
            $day = ($window['weekday'] - 1) * self::DAY_MINUTES;
            $start = $day + $this->minutes($window['opens_at']);
            $end = $day + $this->minutes($window['closes_at']);
            if ($end < $start) {
                $end += self::DAY_MINUTES;
            }

            // Split Sunday overnight at the week boundary to detect Monday overlaps.
            $intervals[] = [$start, min($end, self::WEEK_MINUTES)];
            if ($end > self::WEEK_MINUTES) {
                $intervals[] = [0, $end - self::WEEK_MINUTES];
            }
        }

        return $intervals;
    }

    private function minutes(string $time): int
    {
        [$hour, $minute] = explode(':', $time);

        return 60 * (int) $hour + (int) $minute;
    }
}
