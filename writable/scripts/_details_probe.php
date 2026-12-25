<?php
error_reporting(E_ALL & ~E_DEPRECATED);
require dirname(dirname(__DIR__)) . '/tests/appraisals/e2e/bootstrap.php';
$m = new \App\Models\HRMS\HRMSEmployeeModel();
$d = $m->getEmployeeDetailsRecord(1, 93);
echo "TOP LEVEL KEYS:\n" . implode(', ', array_keys($d)) . "\n\n";
foreach (array('org_unit_name', 'org_position_name', 'legacy_department_name', 'has_primary_assignment', 'department', 'designation') as $k) {
    echo str_pad($k, 26) . ' => ' . json_encode($d[$k] ?? '(absent)') . "\n";
}
foreach ($d as $k => $v) {
    if (is_array($v)) {
        echo "\nNESTED [{$k}]: " . json_encode($v, JSON_PRETTY_PRINT) . "\n";
    }
}
