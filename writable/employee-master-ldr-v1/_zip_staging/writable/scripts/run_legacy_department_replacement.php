<?php
/**
 * Employee Master — Legacy Department Replacement & Employee Reassignment V1 runner.
 *
 * Usage:
 *   php writable/scripts/run_legacy_department_replacement.php --dry-run
 *   php writable/scripts/run_legacy_department_replacement.php --apply --actor=1
 *
 * Idempotent: reruns reuse existing units, compatibility masters and exceptions.
 */
error_reporting(E_ALL & ~E_DEPRECATED);
require dirname(dirname(__DIR__)) . '/tests/appraisals/e2e/bootstrap.php';

use App\Services\HRMS\Employees\LegacyDepartmentReplacementService;

$args = array_slice($argv, 1);
$apply = in_array('--apply', $args, true);
$actor = 0;
foreach ($args as $arg) {
    if (strpos($arg, '--actor=') === 0) {
        $actor = (int) substr($arg, 8);
    }
}
if (!$apply && !in_array('--dry-run', $args, true)) {
    fwrite(STDERR, "Specify --dry-run or --apply.\n");
    exit(2);
}

$service = new LegacyDepartmentReplacementService();
$result = $service->run(array('dry_run' => !$apply, 'actor_user_id' => $actor));

echo "MODE: " . $result['mode'] . "\n";
echo "SUCCESS: " . ($result['success'] ? 'yes' : 'no') . "\n";
if ($result['aborted']) {
    echo "ABORTED: " . $result['abort_reason'] . "\n";
}

echo "\n--- PREFLIGHT ---\n" . json_encode($result['preflight'], JSON_PRETTY_PRINT) . "\n";

echo "\n--- CLASSIFICATION ---\n";
foreach ($result['classification'] as $bucket => $rows) {
    echo strtoupper($bucket) . ' (' . count($rows) . ")\n";
    foreach ($rows as $row) {
        echo '  #' . $row['employee_id'] . ' ' . $row['display_name'] . ' [' . $row['employee_code'] . ']';
        if (!empty($row['reasons'])) {
            echo "\n      - " . implode("\n      - ", $row['reasons']);
        }
        echo "\n";
    }
}

echo "\n--- PLAN ---\n" . json_encode($result['planned'], JSON_PRETTY_PRINT) . "\n";
if (!empty($result['applied'])) {
    echo "\n--- APPLIED ---\n" . json_encode($result['applied'], JSON_PRETTY_PRINT) . "\n";
}
echo "\n--- LOG ---\n" . implode("\n", $result['log']) . "\n";
echo "\n--- RECONCILIATION BEFORE ---\n" . json_encode($result['before'], JSON_PRETTY_PRINT) . "\n";
echo "\n--- RECONCILIATION AFTER ---\n" . json_encode($result['after'], JSON_PRETTY_PRINT) . "\n";

exit($result['success'] ? 0 : 1);
