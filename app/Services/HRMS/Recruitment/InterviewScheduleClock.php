<?php

namespace App\Services\HRMS\Recruitment;

/** Time-zone-aware calendar operations. Database interview timestamps remain local to row.timezone. */
final class InterviewScheduleClock
{
    public static function timestamp(string $localDateTime, string $timezone): int
    {
        return (new \DateTimeImmutable($localDateTime, new \DateTimeZone($timezone)))->getTimestamp();
    }

    public static function overlaps(int $startA, int $endA, int $startB, int $endB): bool
    {
        // Adjacent appointments (end == start) are allowed.
        return $startA < $endB && $startB < $endA;
    }

    public static function reminderScheduledAt(string $localInterviewAt, string $interviewTimezone, int $minutesBefore, string $schedulerTimezone = ''): string
    {
        $source = new \DateTimeImmutable($localInterviewAt, new \DateTimeZone($interviewTimezone));
        $workerZone = new \DateTimeZone($schedulerTimezone !== '' ? $schedulerTimezone : date_default_timezone_get());
        return $source->modify('-' . max(0, $minutesBefore) . ' minutes')
            ->setTimezone($workerZone)->format('Y-m-d H:i:s');
    }
}
