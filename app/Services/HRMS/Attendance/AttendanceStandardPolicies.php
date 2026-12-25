<?php
/**
 * HRMS attendance standard fallbacks v1.
 * These are code-level starting values, not seeded database rows. A saved,
 * effective company/branch/department rule still wins. Existing employee
 * schedules and saved values remain authoritative. PHP 7.4 compatible.
 *
 * NOTE: statutory leave and overtime entitlements vary by jurisdiction,
 * establishment and employment terms; HR must approve company overrides.
 */
namespace App\Services\HRMS\Attendance;

final class AttendanceStandardPolicies
{
    public const VERSION = 'v2';

    /** One eligibility calculation for raw detected minutes. */
    public static function eligibleOvertimeMinutes(int $raw, array $policy): int
    {
        $policy = array_replace(self::overtime(), $policy);
        if (empty($policy['overtime_enabled']) || $raw <= 0 || $raw < max(0, (int) $policy['minimum_overtime_minutes'])) { return 0; }
        $cap = max(0, (int) $policy['max_overtime_minutes_per_day']);
        $minutes = $cap > 0 ? min($raw, $cap) : $raw;
        $interval = max(0, (int) $policy['rounding_interval_minutes']);
        if ($interval > 0) {
            $units = $minutes / $interval;
            $method = $policy['rounding_method'];
            $minutes = (int) (($method === 'up' ? ceil($units) : ($method === 'nearest' ? round($units) : floor($units))) * $interval);
        }
        return max(0, $cap > 0 ? min($cap, $minutes) : $minutes);
    }

    /** Do not award OT for short work solely because checkout was late. */
    public static function rawOvertimeMinutes(int $work, int $afterShift, int $fullDay, array $policy, bool $nonWorking = false): int
    {
        if ($nonWorking) { return max(0, $work); }
        $threshold = (int) ($policy['overtime_after_minutes'] ?? 0);
        if ($threshold > 0) { return max(0, $work - $threshold); }
        return min(max(0, $afterShift), max(0, $work - max(1, $fullDay)));
    }

    /** Split exact daily units without inflating paid leave. */
    public static function allocateLeaveDay(float $unit, float $remainingPaid): array
    {
        $paid = round(min(max(0.0, $remainingPaid), $unit), 2);
        return ['paid' => $paid, 'unpaid' => round($unit - $paid, 2), 'treatment' => $paid <= 0 ? 'lop' : ($paid >= $unit ? 'paid' : 'mixed')];
    }

    public static function attendance(): array
    {
        // Code-level fallbacks when no saved attendance_policy exists; saved org rules win.
        return [
            'grace_minutes' => 15,
            'early_exit_grace_minutes' => 10,
            'minimum_full_day_minutes' => 480,
            'minimum_half_day_minutes' => 240,
            'auto_mark_absent' => 1,
        ];
    }

    public static function overtime(): array
    {
        return [
            'overtime_enabled' => 1,
            'minimum_overtime_minutes' => 60,
            'rounding_interval_minutes' => 30,
            'rounding_method' => 'down',
            'max_overtime_minutes_per_day' => 240,
            'hourly_multiplier' => 1.5,
            'full_day_min_minutes' => 420,
            'full_day_multiplier' => 1.5,
            'full_day_allow_week_off' => 1,
            'full_day_allow_holiday' => 1,
            'retroactive_requests_allowed' => 1,
            'requires_approval' => 1,
            'source' => 'default',
        ];
    }

    public static function leaves(): array
    {
        return [
            'casual_leave' => [
                'leave_type' => 'casual_leave', 'minimum_notice_days' => 0, 'maximum_retroactive_days' => 366, 'max_request_days' => 3.0, 'max_monthly_days' => 3.0, 'max_consecutive_days' => 3.0, 'label' => 'Casual Leave', 'enabled' => 1,
                'is_paid' => 1, 'balance_required' => 1, 'annual_entitlement' => 12.0,
                'monthly_accrual' => 1.0, 'carry_forward' => 1, 'max_carry_forward' => 12.0,
                'lop_after_exhaustion' => 0, 'allow_half_day' => 1, 'requires_approval' => 1, 'source' => 'default',
            ],
            'sick_leave' => [
                'leave_type' => 'sick_leave', 'minimum_notice_days' => 0, 'maximum_retroactive_days' => 366, 'max_request_days' => 5.0, 'max_monthly_days' => 5.0, 'max_consecutive_days' => 5.0, 'label' => 'Sick Leave', 'enabled' => 1,
                'is_paid' => 1, 'balance_required' => 1, 'annual_entitlement' => 12.0,
                'monthly_accrual' => 0.0, 'carry_forward' => 0, 'max_carry_forward' => 0.0,
                'lop_after_exhaustion' => 0, 'allow_half_day' => 1, 'requires_approval' => 1, 'source' => 'default',
            ],
            'earned_leave' => [
                'leave_type' => 'earned_leave', 'minimum_notice_days' => 0, 'maximum_retroactive_days' => 366, 'max_request_days' => 10.0, 'max_monthly_days' => 10.0, 'max_consecutive_days' => 10.0, 'label' => 'Earned Leave', 'enabled' => 1,
                'is_paid' => 1, 'balance_required' => 1, 'annual_entitlement' => 18.0,
                'monthly_accrual' => 1.5, 'carry_forward' => 1, 'max_carry_forward' => 45.0,
                'lop_after_exhaustion' => 0, 'allow_half_day' => 1, 'requires_approval' => 1, 'source' => 'default',
            ],
            'unpaid_leave' => [
                'leave_type' => 'unpaid_leave', 'minimum_notice_days' => 0, 'maximum_retroactive_days' => 366, 'max_request_days' => 5.0, 'max_monthly_days' => 5.0, 'max_consecutive_days' => 5.0, 'label' => 'Unpaid Leave', 'enabled' => 1,
                'is_paid' => 0, 'balance_required' => 0, 'annual_entitlement' => 0.0,
                'monthly_accrual' => 0.0, 'carry_forward' => 0, 'max_carry_forward' => 0.0,
                'lop_after_exhaustion' => 1, 'allow_half_day' => 1, 'requires_approval' => 1, 'source' => 'default',
            ],
        ];
    }
}
