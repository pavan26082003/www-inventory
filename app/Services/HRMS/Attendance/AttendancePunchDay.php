<?php

declare(strict_types=1);

namespace App\Services\HRMS\Attendance;

use App\Models\HRMS\HRMSOrganizationModel;
use DateTimeImmutable;
use DateTimeZone;

/** Attendance-day boundaries depend on schedule, never upload order. */
final class AttendancePunchDay
{
    private $shifts = array();

    public function dateFor(string $brand, int $employeeId, string $eventAt): string
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $eventAt, new DateTimeZone('Asia/Kolkata'));
        if (!$parsed || $parsed->format('Y-m-d H:i:s') !== $eventAt) { throw new \InvalidArgumentException('Invalid local attendance timestamp.'); }
        $date = $parsed->format('Y-m-d');
        $previous = (new DateTimeImmutable($date, new DateTimeZone('Asia/Kolkata')))->modify('-1 day')->format('Y-m-d');
        return self::resolve($eventAt, $this->shift($brand, $employeeId, $previous), $this->shift($brand, $employeeId, $date));
    }

    private function shift(string $brand, int $employeeId, string $date): array
    {
        $key = $brand . '|' . $employeeId . '|' . $date;
        if (!isset($this->shifts[$key])) {
            $this->shifts[$key] = (new HRMSOrganizationModel())->getResolvedShiftForEmployeeDate($brand, $employeeId, $date);
        }
        return $this->shifts[$key];
    }

    public static function resolve(string $eventAt, array $previousShift, array $currentShift): string
    {
        $zone = new DateTimeZone('Asia/Kolkata');
        $when = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $eventAt, $zone);
        if (!$when || $when->format('Y-m-d H:i:s') !== $eventAt) {
            throw new \InvalidArgumentException('Invalid local attendance timestamp.');
        }
        $date = $when->format('Y-m-d');
        $start = substr((string) ($previousShift['start_time'] ?? ''), 0, 5);
        $end = substr((string) ($previousShift['end_time'] ?? ''), 0, 5);
        if (!self::validTime($start) || !self::validTime($end) || ($end > $start && empty($previousShift['is_overnight']))) {
            return $date;
        }
        $previous = $when->modify('-1 day')->format('Y-m-d');
        // Keep post-midnight sessions together, including up to the existing
        // maximum 16-hour shift window; never cross a new assigned shift start.
        $cutoff = (new DateTimeImmutable($previous . ' ' . $start . ':00', $zone))->modify('+16 hours');
        $nextStart = substr((string) ($currentShift['start_time'] ?? ''), 0, 5);
        if (self::validTime($nextStart)) {
            $next = new DateTimeImmutable($date . ' ' . $nextStart . ':00', $zone);
            if ($next <= $cutoff && $when >= $next) {
                return $date;
            }
        }
        return $when <= $cutoff ? $previous : $date;
    }

    private static function validTime(string $time): bool
    {
        return (bool) preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $time);
    }
}
