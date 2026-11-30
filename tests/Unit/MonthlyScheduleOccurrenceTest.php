<?php

namespace Tests\Unit;

use App\Actions\MonthlyScheduleOccurrence;
use App\Models\Schedule;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class MonthlyScheduleOccurrenceTest extends TestCase
{
    public function test_day_is_clamped_to_last_day_of_shorter_month(): void
    {
        $schedule = new Schedule([
            'scheduled_for' => CarbonImmutable::parse('2027-01-31 10:00:00', 'Asia/Jakarta'),
        ]);

        $occurrence = (new MonthlyScheduleOccurrence)->nextAfter(
            $schedule,
            CarbonImmutable::parse('2027-02-01 00:00:00', 'Asia/Jakarta'),
        );

        $this->assertSame('2027-02-28 10:00', $occurrence->format('Y-m-d H:i'));
    }

    public function test_next_occurrence_skips_a_month_when_its_reminder_has_passed(): void
    {
        $schedule = new Schedule([
            'scheduled_for' => CarbonImmutable::parse('2026-11-26 09:57:00', 'Asia/Jakarta'),
            'reminder_minutes' => 4320,
        ]);

        $occurrence = (new MonthlyScheduleOccurrence)->nextWithUpcomingReminder(
            $schedule,
            CarbonImmutable::parse('2026-11-24 09:57:00', 'Asia/Jakarta'),
        );

        $this->assertSame('2026-12-26 09:57', $occurrence->format('Y-m-d H:i'));
    }
}
