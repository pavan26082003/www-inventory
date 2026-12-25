<?php
/** Static safety verification for the Employee Master cleanup/demo seed package. */

declare(strict_types=1);

$root = dirname(__DIR__, 2);
$sqlPath = $root . '/Databases/performance_pms_v2/Performance_PMS_Demo_Organization_Cleanup_Seed.sql';
$backupPath = $root . '/Databases/performance_pms_v2/backups/PMS_Demo_Cleanup_Backup_20260926.sql';
$auditPath = $root . '/tests/hrms/performance_demo_organization_audit.php';
$generatorPath = $root . '/tests/hrms/generate_performance_demo_cleanup_backup.php';
$exitQaPath = $root . '/tests/exit_management_v2/run_exit_v2_full_qa.php';
$pmsV1Path = $root . '/tests/hrms/performance_v1_acceptance.php';
$pmsV2Path = $root . '/tests/hrms/performance_pms_v2_acceptance.php';
$demoE2ePath = $root . '/tests/hrms/performance_demo_appraisal_e2e.php';

$sql = is_file($sqlPath) ? (string) file_get_contents($sqlPath) : '';
$backup = is_file($backupPath) ? (string) file_get_contents($backupPath) : '';
$audit = is_file($auditPath) ? (string) file_get_contents($auditPath) : '';
$generator = is_file($generatorPath) ? (string) file_get_contents($generatorPath) : '';
$exitQa = is_file($exitQaPath) ? (string) file_get_contents($exitQaPath) : '';
$pmsV1 = is_file($pmsV1Path) ? (string) file_get_contents($pmsV1Path) : '';
$pmsV2 = is_file($pmsV2Path) ? (string) file_get_contents($pmsV2Path) : '';
$demoE2e = is_file($demoE2ePath) ? (string) file_get_contents($demoE2ePath) : '';

$pass = 0;
$fail = 0;
function pdocCheck(string $name, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    if ($ok) {
        $pass++;
    } else {
        $fail++;
    }
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . ($detail !== '' ? ' - ' . $detail : '') . PHP_EOL;
}

pdocCheck('single cleanup seed SQL exists', $sql !== '');
pdocCheck('cleanup disabled by default', strpos($sql, 'SET @PMS_DEMO_ORG_ENABLE := 0;') !== false);
pdocCheck('mutation guarded by enable flag', strpos($sql, 'IF COALESCE(@PMS_DEMO_ORG_ENABLE,0) <> 1 THEN') !== false);
pdocCheck('enabled seed is idempotent after exact cleanup', strpos($sql, 'v_fixture_count NOT IN (0,6)') !== false);
pdocCheck('exact six fixture natural identifiers', substr_count($sql, 'EXITV2_20260801102254_3727_') >= 6 && substr_count($sql, 'EXITV2_20260801103534_8546_') >= 6);
pdocCheck('no fixture employee IDs hardcoded in seed', !preg_match('/\b(429|430|431|444|445|446)\b/', $sql));
pdocCheck('no name-based employee delete', !preg_match('/DELETE\s+(?:\w+\s+FROM\s+)?hrms_users[\s\S]{0,250}(display_name|first_name|last_name)/i', $sql));
pdocCheck('dependency ordered cleanup present', strpos($sql, 'tmp_pms_fixture_exit_records') !== false && strpos($sql, 'tmp_pms_fixture_daily') !== false && strpos($sql, 'tmp_pms_fixture_payroll_items') !== false);
pdocCheck('professional organization roster present', strpos($sql, "'Priya','Nair','Priya Nair'") !== false && strpos($sql, "'Pooja','Shah','Pooja Shah'") !== false && strpos($sql, "'Meera','Kulkarni','Meera Kulkarni'") !== false);
pdocCheck('appraisal team natural identifiers present', strpos($sql, "'TM-DEMO-SYNC-001'") !== false && strpos($sql, "'PMS-DEMO-SEAT-PROD-SUBJECT'") !== false && strpos($sql, "'PMS-DEMO-SEAT-PROD-PEER3'") !== false);
pdocCheck('appraisal applicability uses subject ID resolved from code', strpos($sql, "employee_code='TM-DEMO-SYNC-001'") !== false && strpos($sql, "scope_type='selected_employee'") !== false);
pdocCheck('attendance uses normal source table', strpos($sql, 'INSERT INTO hrms_daily_attendance') !== false && strpos($sql, 'hrms_performance_appraisal_source_scores') === false);
pdocCheck('KRA and three KPIs seeded without results', strpos($sql, "'Production Delivery & Quality'") !== false && substr_count($sql, 'INSERT INTO hrms_performance_kpis') === 3 && strpos($sql, 'final_score') === false);
pdocCheck('backup artifact exists', $backup !== '');
pdocCheck('backup contains only explicit restoration statements', strpos($backup, 'INSERT INTO `hrms_users`') !== false && strpos($backup, 'DELETE FROM') === false && strpos($backup, 'TRUNCATE') === false);
pdocCheck('backup covers dependent domains', strpos($backup, '-- hrms_attendance_punches:') !== false && strpos($backup, '-- hrms_exit_records:') !== false && strpos($backup, '-- hrms_payroll_run_items:') !== false);
pdocCheck('backup generator requires exactly six fixtures', strpos($generator, 'count($fixtureIds) !== 6') !== false);
pdocCheck('audit is read-only and four-state', strpos($audit, "'read_only' => true") !== false && strpos($audit, 'CONFIRMED_AUTOMATED_FIXTURE') !== false && strpos($audit, 'CONFIRMED_DEMO_DATA') !== false && strpos($audit, 'REAL_OR_POSSIBLY_REAL') !== false && strpos($audit, 'UNKNOWN') !== false);
pdocCheck('Exit V2 teardown recovers marker users', strpos($exitQa, 'Recover fixture IDs from the unique marker') !== false && strpos($exitQa, "'remaining_dependencies'") !== false);
pdocCheck('PMS V1 teardown covers reviewer workflow tables', strpos($pmsV1, 'hrms_performance_appraisal_reviewer_answers') !== false && strpos($pmsV1, 'hrms_performance_appraisal_reviewer_assignments') !== false);
pdocCheck('PMS V2 teardown covers reviewer and framework tables', strpos($pmsV2, 'hrms_performance_appraisal_reviewer_answers') !== false && strpos($pmsV2, 'hrms_performance_appraisal_reviewer_policies') !== false && strpos($pmsV2, 'hrms_performance_framework_applicability') !== false);
pdocCheck('demo appraisal E2E uses real model and service workflow', strpos($demoE2e, 'submitAppraisalReviewerTask') !== false && strpos($demoE2e, 'verifyAppraisal') !== false && strpos($demoE2e, 'finalizeReview') !== false && strpos($demoE2e, 'markOutcomeComplete') !== false);

echo 'RESULT pass=' . $pass . ' fail=' . $fail . PHP_EOL;
exit($fail > 0 ? 1 : 0);
