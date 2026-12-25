<?php

namespace App\Services\HRMS\ExitManagementV2;

use App\Models\HRMS\HRMSBaseModel;

/**
 * Coordinates Exit V2 side-effects on Monthly Payroll runs (non-destructive).
 * PHP 7.4 compatible.
 */
class ExitPayrollBridgeService extends HRMSBaseModel
{
    /**
     * Assert the payroll month for LWD is not in a protected status.
     * @throws \LogicException
     */
    public function assertPayrollMutableForLwd(int $brandId, string $lwd, string $actionLabel = 'this Exit change'): void
    {
        if ($brandId <= 0 || trim($lwd) === '') {
            return;
        }
        if (!$this->tableExists('hrms_payroll_runs')) {
            return;
        }
        $monthStart = date('Y-m-01', strtotime($lwd));
        $run = $this->fetchOne(
            'SELECT id, status, recalculation_required FROM hrms_payroll_runs WHERE brand_id=? AND payroll_month=? LIMIT 1',
            array($brandId, $monthStart)
        );
        if (empty($run['id'])) {
            return;
        }
        $status = (string) ($run['status'] ?? '');
        if (ExitPayrollEligibility::isProtectedPayrollStatus($status)) {
            throw new \LogicException(
                'Payroll is already finalized (' . $status . ') for ' . date('M Y', strtotime($monthStart))
                . '. Reopen/recalculate the payroll period before applying ' . $actionLabel . '.'
            );
        }
    }

    public function markRecalculationRequired(int $brandId, string $lwd, string $reason): void
    {
        if ($brandId <= 0 || trim($lwd) === '' || !$this->tableExists('hrms_payroll_runs')) {
            return;
        }
        $monthStart = date('Y-m-01', strtotime($lwd));
        $run = $this->fetchOne(
            'SELECT id, status FROM hrms_payroll_runs WHERE brand_id=? AND payroll_month=? LIMIT 1',
            array($brandId, $monthStart)
        );
        if (empty($run['id'])) {
            return;
        }
        $status = (string) ($run['status'] ?? '');
        if (ExitPayrollEligibility::isProtectedPayrollStatus($status)) {
            return;
        }
        if (!$this->columnExists('hrms_payroll_runs', 'recalculation_required')) {
            return;
        }
        $this->updateRows('hrms_payroll_runs', array(
            'recalculation_required' => 1,
            'recalculation_reason' => substr(trim($reason), 0, 500),
            'updated_at' => $this->now(),
        ), array('id' => (int) $run['id'], 'brand_id' => $brandId));
    }

    public function clearRecalculationFlag(int $brandId, int $runId): void
    {
        if (!$this->columnExists('hrms_payroll_runs', 'recalculation_required')) {
            return;
        }
        $this->updateRows('hrms_payroll_runs', array(
            'recalculation_required' => 0,
            'recalculation_reason' => null,
            'updated_at' => $this->now(),
        ), array('id' => $runId, 'brand_id' => $brandId));
    }

    /**
     * Employees excluded from normal payroll for a month (for UI).
     */
    public function listExitExclusions(int $brandId, string $monthStart): array
    {
        if ($brandId <= 0 || !$this->tableExists('hrms_exit_v2_cases')) {
            return array();
        }
        $statuses = "'" . implode("','", ExitPayrollEligibility::excludingStatuses()) . "'";
        $monthEnd = date('Y-m-t', strtotime($monthStart));
        $rows = $this->fetchAll(
            "SELECT c.id AS exit_case_id, c.employee_id, c.status AS exit_status, c.confirmed_last_working_date,
                    c.case_number, u.display_name, u.employee_code,
                    s.id AS settlement_id, s.status AS settlement_status, s.net_settlement
             FROM hrms_exit_v2_cases c
             INNER JOIN hrms_users u ON u.id=c.employee_id AND u.brand_id=c.brand_id
             LEFT JOIN hrms_exit_v2_settlements s ON s.brand_id=c.brand_id AND s.exit_case_id=c.id
             WHERE c.brand_id=?
               AND (
                    c.status IN ({$statuses})
                 OR (c.status='on_hold' AND c.approved_at IS NOT NULL)
               )
               AND (
                    c.confirmed_last_working_date IS NULL
                 OR (c.confirmed_last_working_date >= ? AND c.confirmed_last_working_date <= ?)
                 OR c.status='completed'
               )
             ORDER BY u.display_name ASC",
            array($brandId, $monthStart, $monthEnd)
        );
        $out = array();
        foreach ($rows as $row) {
            $out[] = array(
                'employee_id' => (int) ($row['employee_id'] ?? 0),
                'display_name' => (string) ($row['display_name'] ?? ''),
                'employee_code' => (string) ($row['employee_code'] ?? ''),
                'exit_case_id' => (int) ($row['exit_case_id'] ?? 0),
                'case_number' => (string) ($row['case_number'] ?? ''),
                'exit_status' => (string) ($row['exit_status'] ?? ''),
                'confirmed_last_working_date' => (string) ($row['confirmed_last_working_date'] ?? ''),
                'reason' => 'Approved Exit',
                'settlement_id' => !empty($row['settlement_id']) ? (int) $row['settlement_id'] : null,
                'settlement_status' => (string) ($row['settlement_status'] ?? ''),
                'net_settlement' => isset($row['net_settlement']) ? (float) $row['net_settlement'] : null,
            );
        }
        return $out;
    }

    private function tableExists(string $table): bool
    {
        try {
            $row = $this->fetchOne(
                'SELECT TABLE_NAME AS t FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? LIMIT 1',
                array($table)
            );
            return !empty($row['t']);
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function columnExists(string $table, string $column): bool
    {
        try {
            $row = $this->fetchOne(
                'SELECT COLUMN_NAME AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=? LIMIT 1',
                array($table, $column)
            );
            return !empty($row['c']);
        } catch (\Throwable $e) {
            return false;
        }
    }
}
