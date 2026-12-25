<?php

namespace App\Services\HRMS\ExitManagementV2;

/**
 * Single source of truth for Exit V2 → Monthly Payroll exclusion.
 * PHP 7.4 compatible.
 */
class ExitPayrollEligibility
{
    /** Case statuses that exclude an employee from normal Monthly Payroll. */
    public static function excludingStatuses(): array
    {
        return array('offboarding', 'completed', 'withdrawal_pending');
    }

    /**
     * SQL fragment (AND ...) that excludes Exit-settlement employees.
     * Alias for hrms_users must be `u`. Brand already constrained on u.
     */
    public static function notExcludedSql(string $payrollMonthEnd): string
    {
        // A later exit must never remove an employee from an earlier payroll month.
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])-([0-2]\d|3[01])$/D', $payrollMonthEnd)
            || !checkdate((int) substr($payrollMonthEnd, 5, 2), (int) substr($payrollMonthEnd, 8, 2), (int) substr($payrollMonthEnd, 0, 4))) {
            throw new \InvalidArgumentException('Invalid payroll month end for Exit exclusion.');
        }
        $statuses = "'" . implode("','", self::excludingStatuses()) . "'";
        return " AND NOT EXISTS (
            SELECT 1 FROM hrms_exit_v2_cases ex
            WHERE ex.brand_id = u.brand_id
              AND ex.employee_id = u.id
              AND ex.confirmed_last_working_date IS NOT NULL
              AND ex.confirmed_last_working_date <= '{$payrollMonthEnd}'
              AND (
                    ex.status IN ({$statuses})
                 OR (ex.status = 'on_hold' AND ex.approved_at IS NOT NULL)
              )
        )";
    }

    public static function caseExcludesFromPayroll(array $case): bool
    {
        $status = strtolower(trim((string) ($case['status'] ?? '')));
        if (in_array($status, self::excludingStatuses(), true)) {
            return true;
        }
        if ($status === 'on_hold' && !empty($case['approved_at'])) {
            return true;
        }
        return false;
    }

    /** Payroll run statuses that must not be silently mutated. */
    public static function protectedPayrollStatuses(): array
    {
        return array(
            'approved',
            'locked',
            'sent_to_erp',
            'erp_processing',
            'erp_confirmed',
            'partially_paid',
            'paid',
            'completed',
            'pending_approval',
        );
    }

    public static function isProtectedPayrollStatus(string $status): bool
    {
        return in_array(strtolower(trim($status)), self::protectedPayrollStatuses(), true);
    }
}
