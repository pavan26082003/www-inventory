<?php
/** READ-ONLY: dump current EmployeeMasterReadinessService output for brand 1. */
error_reporting(E_ALL & ~E_DEPRECATED);
require dirname(dirname(__DIR__)) . '/tests/appraisals/e2e/bootstrap.php';

$svc = new \App\Services\HRMS\Employees\EmployeeMasterReadinessService();
$out = $svc->assess(1);
echo "SUMMARY:\n" . json_encode($out['summary'], JSON_PRETTY_PRINT) . "\n\n";
echo "STATUS: " . $out['status'] . " blockers=" . $out['blocker_count'] . "\n\n";
echo "EMPLOYEES:\n";
foreach ($out['employees'] as $r) {
    echo sprintf(
        "  #%-4s %-22s cls=%-30s ident=%-10s filter=%-18s workforce=%-3s assign=%-3s dept=%s(%s) desig=%s(%s)\n",
        $r['employee_id'], substr($r['employee_name'], 0, 22), $r['classification'], $r['identity_status'],
        $r['filter_group'], $r['in_active_workforce'] ? 'yes' : 'no', $r['assignment_id'],
        $r['legacy_department_id'], $r['legacy_department_status'],
        $r['legacy_designation_id'], $r['legacy_designation_status']
    );
}
echo "\nLEGACY_DEPTS:\n" . json_encode($out['legacy_departments'], JSON_PRETTY_PRINT) . "\n";
