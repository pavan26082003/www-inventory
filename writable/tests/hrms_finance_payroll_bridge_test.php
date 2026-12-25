<?php
/**
 * HRMS → Finance payroll bridge smoke tests.
 * Run: php writable/tests/hrms_finance_payroll_bridge_test.php
 */

define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);

require FCPATH . 'system/Test/bootstrap.php';

$results = [];
$pass = 0;
$fail = 0;

function test_assert(string $name, bool $ok, string $detail = ''): void
{
    global $results, $pass, $fail;
    $results[] = ['name' => $name, 'ok' => $ok, 'detail' => $detail];
    if ($ok) {
        $pass++;
        echo "[PASS] {$name}\n";
    } else {
        $fail++;
        echo "[FAIL] {$name}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
}

try {
    $config = config('HrmsFinance');
    test_assert('HrmsFinance config loads', $config instanceof \Config\HrmsFinance);
    test_assert('Finance base URL configured', trim((string) $config->financeBaseUrl) !== '');

    $bridge = new \App\Services\HRMS\HrmsFinancePayrollBridgeService();
    test_assert('Bridge service instantiates', $bridge instanceof \App\Services\HRMS\HrmsFinancePayrollBridgeService);

    $payloadShape = [
        'request_type' => 'payroll_payment_request',
        'source_module' => 'hrms',
        'target_module' => 'finance',
        'payroll_run' => [],
        'payroll_summary' => [],
        'accounting_instruction' => [],
        'callback' => [],
    ];
    $parsed = $bridge->parseFinanceCallback([
        'event' => 'bank_payment_paid',
        'callback_reference' => 'HRMS-PAY-1-99',
        'status' => 'paid',
    ]);
    test_assert('Callback parser extracts paid status', ($parsed['status'] ?? '') === 'paid');
    test_assert('Callback parser extracts reference', ($parsed['callback_reference'] ?? '') === 'HRMS-PAY-1-99');

    $erpPollShape = [
        'found' => true,
        'request_status' => 'completed',
        'approval_status' => 'paid',
        'response_json' => [
            'payload' => [
                'event' => 'bank_payment_paid',
                'status' => 'paid',
                'paid_at' => '2026-06-27 06:56:27',
                'voucher_no' => 'PAY-20260627-0001',
            ],
        ],
    ];
    $normalized = $bridge->normalizeFinanceStatusPayload($erpPollShape);
    test_assert('ERP poll shape resolves paid status', ($normalized['status'] ?? '') === 'paid');
    test_assert('ERP poll shape extracts voucher reference', ($normalized['bank_reference_no'] ?? '') === 'PAY-20260627-0001');
    test_assert('ERP poll shape extracts paid_at', ($normalized['paid_at'] ?? '') === '2026-06-27 06:56:27');

    $model = new \App\Models\HRMS\HRMSPayrollModel();
    $model->ensureFinanceExportTable();
    test_assert('Finance export table ensure runs', method_exists($model, 'getPayrollFinanceExport'));

    $routesFile = FCPATH . 'app/Config/HRMS_Routes.php';
    $routesContent = is_file($routesFile) ? (string) file_get_contents($routesFile) : '';
    test_assert('Route send-finance registered', strpos($routesContent, 'send-finance') !== false);
    test_assert('Route finance-callback registered', strpos($routesContent, 'finance-callback') !== false);
    test_assert('Route finance-status registered', strpos($routesContent, 'finance-status') !== false);
    test_assert('Route payslip-details registered', strpos($routesContent, 'payslip-details') !== false);

    $viewFile = FCPATH . 'app/Views/Hrms/pages/payroll-review.php';
    test_assert('Payroll Review view exists', is_file($viewFile));

    $serviceFile = FCPATH . 'app/Services/finance/HrmsPayrollApiService.php';
    test_assert('Finance HrmsPayrollApiService reused', is_file($serviceFile));
} catch (Throwable $e) {
    test_assert('Test bootstrap', false, $e->getMessage());
}

$auditDir = FCPATH . 'writable/logs';
if (!is_dir($auditDir)) {
    @mkdir($auditDir, 0775, true);
}
$auditFile = $auditDir . '/hrms_finance_payroll_bridge_audit_' . date('Ymd_His') . '.md';
$lines = [
    '# HRMS Finance Payroll Bridge Audit',
    '',
    'Generated: ' . date('Y-m-d H:i:s'),
    '',
    '## Results',
    '',
    '| Test | Result | Detail |',
    '|------|--------|--------|',
];
foreach ($results as $row) {
    $lines[] = '| ' . $row['name'] . ' | ' . ($row['ok'] ? 'PASS' : 'FAIL') . ' | ' . str_replace('|', '/', $row['detail']) . ' |';
}
$lines[] = '';
$lines[] = '**Summary:** ' . $pass . ' passed, ' . $fail . ' failed.';
file_put_contents($auditFile, implode("\n", $lines));

echo "\nSummary: {$pass} passed, {$fail} failed.\n";
echo "Audit: {$auditFile}\n";

exit($fail > 0 ? 1 : 0);
