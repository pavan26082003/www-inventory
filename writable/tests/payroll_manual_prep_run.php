<?php
/**
 * Reset June payroll + prepare month for manual HRMS → Finance test.
 * Run: php writable/tests/payroll_manual_prep_run.php
 *
 * - Removes June 2026 payroll runs and related HRMS/Finance rows
 * - Seeds June monthly attendance (copy May → June, defaults for gaps)
 * - Does NOT generate payroll draft (leave that for manual UI test)
 */
define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
require FCPATH . 'system/Test/bootstrap.php';

$payrollMonth = '2026-06-01';
$payrollMonthKey = '2026-06';
$sourceMonth = '2026-05-01';
$brands = [1, 2];
$log = [];

function step(string $name, callable $fn): void
{
    global $log;
    try {
        $detail = $fn();
        $log[] = ['step' => $name, 'ok' => true, 'detail' => (string) $detail];
        echo "[OK] {$name}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    } catch (Throwable $e) {
        $log[] = ['step' => $name, 'ok' => false, 'detail' => $e->getMessage()];
        echo "[FAIL] {$name} — " . $e->getMessage() . "\n";
        throw $e;
    }
}

echo "Payroll manual prep — month {$payrollMonth}\n";
echo str_repeat('=', 55) . "\n";

$hrms = Config\HRMS_Database::connect();
$finance = Config\Finance_Database::connect();
$model = new App\Models\HRMS\HRMSPayrollModel();
$model->ensureFinanceExportTable();
$runIds = [];

step('Find June payroll runs', function () use ($hrms, $payrollMonth, &$runIds) {
    $runIds = [];
    $res = $hrms->query("SELECT id, brand_id, payroll_code FROM hrms_payroll_runs WHERE payroll_month = '" . $hrms->real_escape_string($payrollMonth) . "'");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $runIds[(int) $row['id']] = $row;
        }
    }
    if (empty($runIds)) {
        return 'no June runs found (already clean)';
    }
    return count($runIds) . ' run(s): ' . implode(', ', array_map(function ($r) {
        return $r['payroll_code'] . ' (id=' . $r['id'] . ')';
    }, $runIds));
});

step('Delete HRMS payroll child rows for June runs', function () use ($hrms, &$runIds) {
    if (empty($runIds)) {
        return 'skipped';
    }
    $deleted = [];
    foreach (array_keys($runIds) as $runId) {
        $runId = (int) $runId;
        $brandRes = $hrms->query("SELECT brand_id FROM hrms_payroll_runs WHERE id = {$runId} LIMIT 1");
        $brandId = $brandRes ? (int) ($brandRes->fetch_assoc()['brand_id'] ?? 0) : 0;

        $exportIds = [];
        $expRes = $hrms->query("SELECT id FROM hrms_payroll_erp_exports WHERE payroll_run_id = {$runId}");
        if ($expRes) {
            while ($er = $expRes->fetch_assoc()) {
                $exportIds[] = (int) $er['id'];
            }
        }

        foreach ($exportIds as $exportId) {
            $hrms->query("DELETE FROM hrms_payroll_erp_export_items WHERE erp_export_id = {$exportId}");
        }

        $tables = [
            "DELETE FROM hrms_payroll_run_item_components WHERE payroll_run_id = {$runId}" . ($brandId ? " AND brand_id = {$brandId}" : ''),
            "DELETE FROM hrms_payroll_run_items WHERE payroll_run_id = {$runId}" . ($brandId ? " AND brand_id = {$brandId}" : ''),
            "DELETE FROM hrms_payslips WHERE payroll_run_id = {$runId}" . ($brandId ? " AND brand_id = {$brandId}" : ''),
            "DELETE FROM hrms_payroll_erp_exports WHERE payroll_run_id = {$runId}" . ($brandId ? " AND brand_id = {$brandId}" : ''),
            "DELETE FROM hrms_payroll_audit_logs WHERE payroll_run_id = {$runId}" . ($brandId ? " AND brand_id = {$brandId}" : ''),
            "DELETE FROM hrms_payroll_finance_exports WHERE payroll_run_id = {$runId}" . ($brandId ? " AND brand_id = {$brandId}" : ''),
            "DELETE FROM hrms_payroll_runs WHERE id = {$runId}",
        ];

        foreach ($tables as $sql) {
            $hrms->query($sql);
        }
        $deleted[] = $runId;
    }

    return 'removed runs: ' . implode(', ', $deleted);
});

step('Delete Finance HRMS payroll bridge rows for June', function () use ($finance, $brands, $payrollMonthKey, &$runIds) {
    $parts = [];
    foreach ($brands as $brandId) {
        $configId = 'HRMS-CFG-' . $brandId . '-' . $payrollMonthKey;
        $finance->query("DELETE FROM finance_hrms_payroll_config_snapshots WHERE config_snapshot_id = '" . $finance->real_escape_string($configId) . "'");
        $parts[] = 'cfg ' . $configId;
    }

    foreach (array_keys($runIds) as $runId) {
        $runId = (int) $runId;
        $brandId = (int) ($runIds[$runId]['brand_id'] ?? 0);
        $requestNo = 'HRMS-PAY-' . $brandId . '-' . $runId;
        $finance->query("DELETE FROM finance_hrms_payroll_payment_requests WHERE request_no = '" . $finance->real_escape_string($requestNo) . "'");
        $parts[] = 'pay ' . $requestNo;
    }

    // Any leftover June config snapshots
    $finance->query("DELETE FROM finance_hrms_payroll_config_snapshots WHERE payroll_month = '" . $finance->real_escape_string($payrollMonthKey) . "' OR config_snapshot_id LIKE '%-" . $finance->real_escape_string($payrollMonthKey) . "'");

    return implode('; ', $parts);
});

step('Remove orphan HRMS finance exports for June month runs', function () use ($hrms, $payrollMonth) {
    $hrms->query("DELETE e FROM hrms_payroll_finance_exports e LEFT JOIN hrms_payroll_runs r ON r.id = e.payroll_run_id WHERE r.id IS NULL");
    return 'orphans cleared';
});

step('Seed June attendance from May (brand 1 & 2)', function () use ($hrms, $brands, $payrollMonth, $sourceMonth) {
    $now = date('Y-m-d H:i:s');
    $inserted = 0;

    foreach ($brands as $brandId) {
        $brandId = (int) $brandId;
        $sql = "INSERT INTO hrms_monthly_attendance_summaries (
            brand_id, branch_id, user_id, department_id, designation_id,
            attendance_month, calendar_days, working_days, present_days, late_days, absent_days,
            leave_days, week_off_days, holiday_days, half_days, payable_days,
            total_work_minutes, total_late_minutes, total_overtime_minutes, attendance_percentage,
            status, calculated_at, created_at, updated_at
        )
        SELECT
            m.brand_id, m.branch_id, m.user_id, m.department_id, m.designation_id,
            '{$payrollMonth}', m.calendar_days, m.working_days, m.present_days, m.late_days, m.absent_days,
            m.leave_days, m.week_off_days, m.holiday_days, m.half_days, m.payable_days,
            m.total_work_minutes, m.total_late_minutes, m.total_overtime_minutes, m.attendance_percentage,
            'calculated', '{$now}', '{$now}', '{$now}'
        FROM hrms_monthly_attendance_summaries m
        INNER JOIN hrms_employee_salary_structures s
            ON s.brand_id = m.brand_id AND s.user_id = m.user_id AND s.status = 'active'
        LEFT JOIN hrms_monthly_attendance_summaries j
            ON j.brand_id = m.brand_id AND j.user_id = m.user_id AND j.attendance_month = '{$payrollMonth}'
        WHERE m.brand_id = {$brandId}
          AND m.attendance_month = '{$sourceMonth}'
          AND j.id IS NULL";

        $hrms->query($sql);
        $inserted += (int) $hrms->affected_rows;
    }

    return $inserted . ' attendance row(s) copied May → June';
});

step('Default June attendance for salaried employees still missing', function () use ($hrms, $brands, $payrollMonth) {
    $now = date('Y-m-d H:i:s');
    $calendarDays = (int) date('t', strtotime($payrollMonth));
    $inserted = 0;

    foreach ($brands as $brandId) {
        $brandId = (int) $brandId;
        $sql = "INSERT INTO hrms_monthly_attendance_summaries (
            brand_id, branch_id, user_id, department_id, designation_id,
            attendance_month, calendar_days, working_days, present_days, late_days, absent_days,
            leave_days, week_off_days, holiday_days, half_days, payable_days,
            total_work_minutes, total_late_minutes, total_overtime_minutes, attendance_percentage,
            status, calculated_at, created_at, updated_at
        )
        SELECT
            u.brand_id, u.branch_id, u.id, u.department_id, u.designation_id,
            '{$payrollMonth}', {$calendarDays}, 26, 24, 1, 1,
            0, 4, 0, 0, 26,
            12480, 30, 0, 92.31,
            'calculated', '{$now}', '{$now}', '{$now}'
        FROM hrms_users u
        INNER JOIN hrms_employee_salary_structures s
            ON s.brand_id = u.brand_id AND s.user_id = u.id AND s.status = 'active'
           AND s.effective_from <= '{$payrollMonth}'
           AND (s.effective_to IS NULL OR s.effective_to >= '{$payrollMonth}')
        LEFT JOIN hrms_monthly_attendance_summaries m
            ON m.brand_id = u.brand_id AND m.user_id = u.id AND m.attendance_month = '{$payrollMonth}'
        WHERE u.brand_id = {$brandId}
          AND u.user_type = 'employee'
          AND u.status = 'active'
          AND m.id IS NULL";

        $hrms->query($sql);
        $inserted += (int) $hrms->affected_rows;
    }

    return $inserted . ' default attendance row(s) added';
});

step('Retire duplicate active salary structures (keep latest per employee)', function () use ($hrms, $brands) {
    $now = date('Y-m-d H:i:s');
    $retired = 0;

    foreach ($brands as $brandId) {
        $brandId = (int) $brandId;
        $res = $hrms->query(
            "SELECT user_id, GROUP_CONCAT(id ORDER BY effective_from DESC, id DESC) AS ids, COUNT(*) AS c
             FROM hrms_employee_salary_structures
             WHERE brand_id = {$brandId} AND status = 'active'
             GROUP BY user_id
             HAVING c > 1"
        );
        if (!$res) {
            continue;
        }
        while ($row = $res->fetch_assoc()) {
            $ids = array_map('intval', explode(',', (string) ($row['ids'] ?? '')));
            array_shift($ids);
            foreach ($ids as $oldId) {
                if ($oldId <= 0) {
                    continue;
                }
                $hrms->query(
                    "UPDATE hrms_employee_salary_structures
                     SET status = 'inactive', effective_to = '2026-05-31', updated_at = '{$now}'
                     WHERE id = {$oldId} AND brand_id = {$brandId}"
                );
                $retired++;
            }
        }
    }

    return $retired . ' older duplicate salary row(s) retired';
});

step('Fix June attendance rows with zero payable days', function () use ($hrms, $brands, $payrollMonth) {
    $now = date('Y-m-d H:i:s');
    $fixed = 0;
    foreach ($brands as $brandId) {
        $brandId = (int) $brandId;
        $hrms->query(
            "UPDATE hrms_monthly_attendance_summaries
             SET payable_days = CASE WHEN working_days > 0 THEN working_days ELSE 26 END,
                 present_days = CASE WHEN present_days <= 0 AND working_days > 0 THEN GREATEST(working_days - absent_days, 0) ELSE present_days END,
                 updated_at = '{$now}'
             WHERE brand_id = {$brandId}
               AND attendance_month = '{$payrollMonth}'
               AND (payable_days IS NULL OR payable_days <= 0)"
        );
        $fixed += (int) $hrms->affected_rows;
    }

    return $fixed . ' attendance row(s) fixed';
});

step('Readiness summary', function () use ($hrms, $brands, $payrollMonth) {
    $lines = [];
    foreach ($brands as $brandId) {
        $brandId = (int) $brandId;
        $active = (int) ($hrms->query("SELECT COUNT(*) c FROM hrms_users WHERE brand_id={$brandId} AND user_type='employee' AND status='active'")->fetch_assoc()['c'] ?? 0);
        $salary = (int) ($hrms->query("SELECT COUNT(DISTINCT user_id) c FROM hrms_employee_salary_structures WHERE brand_id={$brandId} AND status='active' AND effective_from <= '{$payrollMonth}' AND (effective_to IS NULL OR effective_to >= '{$payrollMonth}')")->fetch_assoc()['c'] ?? 0);
        $att = (int) ($hrms->query("SELECT COUNT(*) c FROM hrms_monthly_attendance_summaries WHERE brand_id={$brandId} AND attendance_month='{$payrollMonth}'")->fetch_assoc()['c'] ?? 0);
        $runs = (int) ($hrms->query("SELECT COUNT(*) c FROM hrms_payroll_runs WHERE brand_id={$brandId} AND payroll_month='{$payrollMonth}'")->fetch_assoc()['c'] ?? 0);
        $missingSalary = (int) ($hrms->query("SELECT COUNT(*) c FROM hrms_users u LEFT JOIN hrms_employee_salary_structures s ON s.brand_id=u.brand_id AND s.user_id=u.id AND s.status='active' AND s.effective_from <= '{$payrollMonth}' AND (s.effective_to IS NULL OR s.effective_to >= '{$payrollMonth}') WHERE u.brand_id={$brandId} AND u.user_type='employee' AND u.status='active' AND s.id IS NULL")->fetch_assoc()['c'] ?? 0);

        $lines[] = "brand {$brandId}: employees={$active}, salary={$salary}, june_attendance={$att}, june_runs={$runs}, missing_salary={$missingSalary}";
    }

    return implode(' | ', $lines);
});

step('Mock generate payroll draft (brand 1, then delete for manual retry)', function () use ($payrollMonth) {
    $model = new App\Models\HRMS\HRMSPayrollModel();
    $brandId = 1;
    $runId = $model->generatePayrollDraft($brandId, $payrollMonth, 1);
    $run = $model->getPayrollRunById($brandId, $runId);
    $items = $model->getPayrollRunItems($brandId, $runId, 500);
    $employees = (int) ($run['total_employees'] ?? 0);
    $net = (float) ($run['net_payable_total'] ?? 0);

    if ($employees <= 0 || $net <= 0) {
        throw new RuntimeException('Mock generate produced empty payroll (employees=' . $employees . ', net=' . $net . ')');
    }

    // Clear again so user starts fresh in UI
    $hrms = Config\HRMS_Database::connect();
    $hrms->query('DELETE FROM hrms_payroll_run_item_components WHERE brand_id=' . $brandId . ' AND payroll_run_id=' . (int) $runId);
    $hrms->query('DELETE FROM hrms_payroll_run_items WHERE brand_id=' . $brandId . ' AND payroll_run_id=' . (int) $runId);
    $hrms->query('DELETE FROM hrms_payroll_audit_logs WHERE brand_id=' . $brandId . ' AND payroll_run_id=' . (int) $runId);
    $hrms->query('DELETE FROM hrms_payroll_runs WHERE brand_id=' . $brandId . ' AND id=' . (int) $runId);

    return 'mock OK (' . $employees . ' employees, net=' . number_format($net, 2) . ') then cleared for UI';
});

echo "\n" . str_repeat('=', 55) . "\n";
echo "Manual test steps (HRMS Admin, brand Efactor = 1):\n";
echo "1. Payroll Overview → select month June 2026\n";
echo "2. Process Payroll → Generate Draft → Submit → Approve\n";
echo "3. Payroll Review → Lock → Send to Finance → Refresh Status\n";
echo "4. Finance → Requests → complete payment\n";
echo "5. Payroll Records → Generate / Release Payslips\n";
echo "\nAudit: writable/logs/payroll_manual_prep_" . date('Ymd_His') . ".md\n";

$auditDir = FCPATH . 'writable/logs';
if (!is_dir($auditDir)) {
    @mkdir($auditDir, 0775, true);
}
$auditFile = $auditDir . '/payroll_manual_prep_' . date('Ymd_His') . '.md';
$lines = ["# Payroll Manual Prep", '', 'Month: ' . $payrollMonth, 'Generated: ' . date('Y-m-d H:i:s'), ''];
foreach ($log as $row) {
    $lines[] = '- [' . ($row['ok'] ? 'OK' : 'FAIL') . '] ' . $row['step'] . ': ' . $row['detail'];
}
file_put_contents($auditFile, implode("\n", $lines) . "\n");
