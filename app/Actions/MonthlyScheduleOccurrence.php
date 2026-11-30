<?php

namespace App\Actions;

use App\Models\Schedule;
use Carbon\CarbonImmutable;

class MonthlyScheduleOccurrence
{
    public function nextAfter(Schedule $schedule, CarbonImmutable $reference): CarbonImmutable
    {
        $candidate = $this->inMonth($schedule, $reference);

        if ($candidate->lessThanOrEqualTo($reference) || $candidate->lessThan($this->anchor($schedule))) {
            $candidate = $this->inMonth($schedule, $reference->addMonthNoOverflow());
        }

        return $candidate;
    }

    public function nextWithUpcomingReminder(Schedule $schedule, CarbonImmutable $reference): CarbonImmutable
    {
        $candidate = $this->nextAfter($schedule, $reference);

        if ($candidate->subMinutes($schedule->reminder_minutes)->lessThanOrEqualTo($reference)) {
            return $this->inMonth($schedule, $candidate->addMonthNoOverflow());
        }

        return $candidate;
    }

    /** @return list<CarbonImmutable> */
    public function historyBefore(Schedule $schedule, CarbonImmutable $reference): array
    {
        $candidate = $this->nextAfter(
            $schedule,
            CarbonImmutable::instance($schedule->created_at)->setTimezone(config('app.timezone')),
        );
        $occurrences = [];

        while ($candidate->lessThanOrEqualTo($reference)) {
            $occurrences[] = $candidate;
            $candidate = $this->inMonth($schedule, $candidate->addMonthNoOverflow());
        }

        return $occurrences;
    }

    public function inMonth(Schedule $schedule, CarbonImmutable $month): CarbonImmutable
    {
        $anchor = $this->anchor($schedule);
        $day = min($anchor->day, $month->daysInMonth);

        return CarbonImmutable::create(
            $month->year,
            $month->month,
            $day,
            $anchor->hour,
            $anchor->minute,
            0,
            config('app.timezone'),
        );
    }

    private function anchor(Schedule $schedule): CarbonImmutable
    {
        return CarbonImmutable::instance($schedule->scheduled_for)
            ->setTimezone(config('app.timezone'));
    }
}
