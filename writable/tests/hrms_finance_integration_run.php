<?php
/**
 * End-to-end HRMS → Finance payroll integration test with real data.
 * Run: php writable/tests/hrms_finance_integration_run.php
 */
define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
require FCPATH . 'system/Test/bootstrap.php';

$log = [];
$pass = 0;
$fail = 0;
$brandId = 0;
$actorUserId = 1;
$runId = 0;

function step(string $name, callable $fn): void
{
    global $log, $pass, $fail;
    try {
        $detail = $fn();
        $log[] = ['step' => $name, 'ok' => true, 'detail' => (string) $detail];
        $pass++;
        echo "[PASS] {$name}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    } catch (Throwable $e) {
        $log[] = ['step' => $name, 'ok' => false, 'detail' => $e->getMessage()];
        $fail++;
        echo "[FAIL] {$name} — " . $e->getMessage() . "\n";
        throw $e;
    }
}

echo "HRMS → Finance integration test\n";
echo str_repeat('=', 50) . "\n";

try {
    step('Ensure HRMS finance export table', function () {
        $model = new App\Models\HRMS\HRMSPayrollModel();
        $model->ensureFinanceExportTable();
        return 'table ready';
    });

    step('Ensure Finance HRMS payroll tables', function () {
        $m = new App\Models\finance\FinanceHrmsPayrollApiModel();
        $m->ensureTables();
        return 'finance tables ready';
    });

    step('Pick payroll run candidate', function () use (&$runId, &$brandId) {
        $db = Config\HRMS_Database::connect();
        $sql = "SELECT r.id, r.brand_id, r.payroll_code, r.status,
                (SELECT COUNT(*) FROM hrms_payroll_run_items i WHERE i.payroll_run_id = r.id AND i.brand_id = r.brand_id) AS items
                FROM hrms_payroll_runs r
                ORDER BY r.id DESC LIMIT 30";
        $res = $db->query($sql);
        $candidates = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $candidates[] = $row;
            }
        }
        if (empty($candidates)) {
            throw new RuntimeException('No payroll runs found for brand ' . $brandId);
        }

        $chosen = null;
        foreach ($candidates as $row) {
            if ((int) ($row['items'] ?? 0) <= 0) {
                continue;
            }
            if (in_array($row['status'], ['approved', 'locked'], true)) {
                $chosen = $row;
                break;
            }
        }

        if (!$chosen) {
            foreach ($candidates as $row) {
                if ((int) ($row['items'] ?? 0) > 0 && !in_array($row['status'], ['paid', 'failed'], true)) {
                    $chosen = $row;
                    break;
                }
            }
        }

        if (!$chosen) {
            throw new RuntimeException('No payroll run with items found.');
        }

        $runId = (int) $chosen['id'];
        $brandId = (int) $chosen['brand_id'];
        return 'run_id=' . $runId . ' code=' . ($chosen['payroll_code'] ?? '') . ' status=' . ($chosen['status'] ?? '');
    });

    step('Prepare run (lock if needed)', function () use (&$runId, $brandId, $actorUserId) {
        $model = new App\Models\HRMS\HRMSPayrollModel();
        $run = $model->getPayrollRunById($brandId, $runId);
        $status = (string) ($run['status'] ?? '');
        if (in_array($status, ['approved', 'locked'], true)) {
            return 'already ' . $status;
        }
        if (in_array($status, ['calculated', 'draft'], true)) {
            $model->lockPayroll($brandId, $runId, $actorUserId);
            return 'locked run ' . $runId;
        }
        if (in_array($status, ['paid', 'sent_to_erp', 'failed'], true)) {
            $db = Config\HRMS_Database::connect();
            $now = date('Y-m-d H:i:s');
            $db->query("UPDATE hrms_payroll_runs SET status='locked', updated_at='{$now}' WHERE brand_id=" . (int) $brandId . ' AND id=' . (int) $runId);
            return 'reset ' . $status . ' → locked for retest';
        }
        throw new RuntimeException('Run status not suitable: ' . $status);
    });

    step('Clear conflicting finance export for test run', function () use ($runId, $brandId) {
        $db = Config\HRMS_Database::connect();
        $db->query('DELETE FROM hrms_payroll_finance_exports WHERE brand_id = ' . (int) $brandId . ' AND payroll_run_id = ' . (int) $runId);
        $requestNo = 'HRMS-PAY-' . $brandId . '-' . $runId;
        $model = new App\Models\HRMS\HRMSPayrollModel();
        $run = $model->getPayrollRunById($brandId, $runId);
        $month = substr($model->monthStart($run['payroll_month'] ?? null), 0, 7);
        $configId = 'HRMS-CFG-' . $brandId . '-' . $month;
        $finance = Config\Finance_Database::connect();
        $finance->query("DELETE FROM finance_hrms_payroll_payment_requests WHERE request_no = '" . $finance->real_escape_string($requestNo) . "'");
        $finance->query("DELETE FROM finance_hrms_payroll_config_snapshots WHERE config_snapshot_id = '" . $finance->real_escape_string($configId) . "'");
        return 'cleared export + finance rows for ' . $requestNo;
    });

    step('Reset run ERP/payment flags for clean send', function () use ($runId, $brandId) {
        $db = Config\HRMS_Database::connect();
        $now = date('Y-m-d H:i:s');
        $db->query("UPDATE hrms_payroll_runs SET status='locked', erp_status='not_sent', payment_status='pending', updated_at='{$now}' WHERE brand_id=" . (int) $brandId . ' AND id=' . (int) $runId);
        $db->query("UPDATE hrms_payroll_run_items SET erp_status='not_sent', payment_status='not_started', updated_at='{$now}' WHERE brand_id=" . (int) $brandId . ' AND payroll_run_id=' . (int) $runId);
        return 'run reset to locked/not_sent';
    });

    step('Build config snapshot payload', function () use ($runId, $brandId) {
        $bridge = new App\Services\HRMS\HrmsFinancePayrollBridgeService();
        $payload = $bridge->buildConfigSnapshotPayload($brandId, $runId);
        if (empty($payload['config_snapshot_id']) || empty($payload['earning_components'])) {
            throw new RuntimeException('Invalid config payload');
        }
        return (string) $payload['config_snapshot_id'];
    });

    step('Build payment request payload', function () use ($runId, $brandId, $actorUserId) {
        $bridge = new App\Services\HRMS\HrmsFinancePayrollBridgeService();
        $payload = $bridge->buildPaymentRequestPayload($brandId, $runId, $actorUserId);
        if (($payload['request_type'] ?? '') !== 'payroll_payment_request') {
            throw new RuntimeException('Invalid request_type');
        }
        return (string) ($payload['request_no'] ?? '');
    });

    step('HRMS sendPayrollToFinance (full bridge)', function () use ($runId, $brandId, $actorUserId) {
        $model = new App\Models\HRMS\HRMSPayrollModel();
        $result = $model->sendPayrollToFinance($brandId, $runId, $actorUserId);
        $export = $model->getPayrollFinanceExport($brandId, $runId);
        if (empty($export['request_no'])) {
            throw new RuntimeException('Export row not saved');
        }
        $financeId = $result['finance_request_id'] ?? ($export['finance_request_id'] ?? null);
        return 'request_no=' . $export['request_no'] . ' finance_request_id=' . ($financeId ?? 'n/a') . ' finance_status=' . ($export['finance_status'] ?? '');
    });

    step('Poll Finance status', function () use ($runId, $brandId) {
        $model = new App\Models\HRMS\HRMSPayrollModel();
        $export = $model->getPayrollFinanceExport($brandId, $runId);
        $bridge = new App\Services\HRMS\HrmsFinancePayrollBridgeService();
        $status = $bridge->pollFinanceStatus($brandId, (string) $export['request_no']);
        return 'remote_status=' . ($status['status'] ?? 'unknown');
    });

    step('Simulate Finance paid callback', function () use ($runId, $brandId) {
        $model = new App\Models\HRMS\HRMSPayrollModel();
        $export = $model->getPayrollFinanceExport($brandId, $runId);
        $result = $model->applyFinanceCallback([
            'event' => 'bank_payment_paid',
            'callback_reference' => (string) ($export['callback_reference'] ?? $export['request_no'] ?? ''),
            'status' => 'paid',
            'bank_reference_no' => 'TEST-BANK-' . date('YmdHis'),
            'paid_at' => date('Y-m-d H:i:s'),
        ]);
        $run = $model->getPayrollRunById($brandId, $runId);
        if (($run['payment_status'] ?? '') !== 'paid') {
            throw new RuntimeException('Run payment_status not paid after callback');
        }
        return 'run payment_status=paid';
    });

    step('Block duplicate send', function () use ($runId, $brandId, $actorUserId) {
        $model = new App\Models\HRMS\HRMSPayrollModel();
        try {
            $model->sendPayrollToFinance($brandId, $runId, $actorUserId);
            throw new RuntimeException('Duplicate send was not blocked');
        } catch (RuntimeException $e) {
            if (stripos($e->getMessage(), 'already sent') === false) {
                throw $e;
            }
        }
        return 'duplicate blocked as expected';
    });
} catch (Throwable $e) {
    // stop on first hard failure after logging
}

$audit = FCPATH . 'writable/logs/hrms_finance_integration_' . date('Ymd_His') . '.md';
$lines = ["# HRMS Finance Integration Run\n", 'Generated: ' . date('Y-m-d H:i:s') . "\n", "Run ID: {$runId}\n\n"];
foreach ($log as $row) {
    $lines[] = '- ' . ($row['ok'] ? 'PASS' : 'FAIL') . ' **' . $row['step'] . '**: ' . $row['detail'] . "\n";
}
$lines[] = "\n**Summary:** {$pass} passed, {$fail} failed.\n";
file_put_contents($audit, implode('', $lines));

echo "\n" . str_repeat('=', 50) . "\n";
echo "Summary: {$pass} passed, {$fail} failed\n";
echo "Audit: {$audit}\n";
exit($fail > 0 ? 1 : 0);
