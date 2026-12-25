<?php
/**
 * Arctic Fox IoT organization cutover CLI.
 * Usage:
 *   php writable/scripts/run_arctic_fox_org_cutover.php --dry-run
 *   php writable/scripts/run_arctic_fox_org_cutover.php --apply
 *   php writable/scripts/run_arctic_fox_org_cutover.php --reconcile
 */
$root = require dirname(__DIR__, 2) . '/tests/appraisals/e2e/bootstrap.php';

use App\Services\HRMS\Employees\ArcticFoxOrgCutoverService;

$args = array_slice($argv, 1);
$mode = 'dry-run';
foreach ($args as $arg) {
    if ($arg === '--apply') {
        $mode = 'apply';
    } elseif ($arg === '--reconcile') {
        $mode = 'reconcile';
    } elseif ($arg === '--dry-run') {
        $mode = 'dry-run';
    }
}

$svc = new ArcticFoxOrgCutoverService();
if ($mode === 'reconcile') {
    $out = array(
        'success' => true,
        'mode' => 'reconcile',
        'totals' => $svc->reconcileTotals(),
        'levi' => $svc->leviFieldSnapshot(),
        'praful' => $svc->companyHeadSnapshot(),
    );
    echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
    exit(0);
}

$result = $svc->run($mode !== 'apply', 1);
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
exit(!empty($result['success']) ? 0 : 1);
