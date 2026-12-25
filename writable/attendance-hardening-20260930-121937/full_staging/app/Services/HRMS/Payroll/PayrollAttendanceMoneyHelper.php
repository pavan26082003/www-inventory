<?php

namespace App\Services\HRMS\Payroll;

/**
 * Shared Payroll monetary rates for Monthly Payroll and Exit Settlement.
 * PHP 7.4 compatible. Does not change LOP/OT unit classification.
 */
class PayrollAttendanceMoneyHelper
{
    /**
     * @return array{per_day: float, per_minute: float, working_days: float, monthly_gross: float}
     */
    public static function rates(float $monthlyGross, float $workingDays): array
    {
        $workingDays = max(1.0, (float) $workingDays);
        $monthlyGross = max(0.0, (float) $monthlyGross);
        $perDay = $monthlyGross > 0 ? ($monthlyGross / $workingDays) : 0.0;
        $perMinute = $perDay > 0 ? ($perDay / 480.0) : 0.0;
        return array(
            'monthly_gross' => round($monthlyGross, 2),
            'working_days' => $workingDays,
            'per_day' => round($perDay, 6),
            'per_minute' => round($perMinute, 8),
        );
    }

    public static function lopAmount(float $lopDays, float $perDay): float
    {
        return round(max(0.0, $lopDays) * max(0.0, $perDay), 2);
    }

    public static function hourlyOtAmount(float $weightedOvertimeMinutes, float $perMinute): float
    {
        return round(max(0.0, $weightedOvertimeMinutes) * max(0.0, $perMinute), 2);
    }

    public static function fullDayOtAmount(float $weightedFullDayDays, float $perDay): float
    {
        return round(max(0.0, $weightedFullDayDays) * max(0.0, $perDay), 2);
    }
}
