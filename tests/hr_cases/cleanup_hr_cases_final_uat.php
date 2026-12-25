<?php
/**
 * Cleanup ONLY the current FINAL-UAT run prefix (from state.json or --prefix=).
 * PHP 7.4 compatible. Never deletes MANUAL or unrelated prefixes.
 *
 * Usage:
 *   php tests/hr_cases/cleanup_hr_cases_final_uat.php --preview
 *   php tests/hr_cases/cleanup_hr_cases_final_uat.php
 *   php tests/hr_cases/cleanup_hr_cases_final_uat.php --prefix=HRCASE-FINAL-UAT-20260808-HHMMSSXXXXXX-
 */
$root = dirname(__DIR__, 2);
require $root . '/tests/appraisals/e2e/bootstrap.php';

use Config\ERP_Database;
use Config\HRMS_Database;

$preview = in_array('--preview', $argv ?? array(), true);
$OUT = $root . '/writable/hr-cases-final-uat';
$stateFile = $OUT . '/state.json';
$PREFIX = '';
foreach ($argv ?? array() as $arg) {
    if (strpos($arg, '--prefix=') === 0) {
        $PREFIX = substr($arg, 9);
    }
}
if ($PREFIX === '' && is_file($stateFile)) {
    $st = json_decode((string) file_get_contents($stateFile), true);
    if (is_array($st) && !empty($st['prefix'])) {
        $PREFIX = (string) $st['prefix'];
    }
}
if ($PREFIX === '' || strpos($PREFIX, 'HRCASE-FINAL-UAT-') !== 0) {
    fwrite(STDERR, "CLEANUP BLOCKED: FINAL-UAT prefix required (state.json or --prefix=HRCASE-FINAL-UAT-...)\n");
    exit(2);
}
if (strpos($PREFIX, 'HRCASE-MANUAL-UAT-') === 0) {
    fwrite(STDERR, "CLEANUP BLOCKED: refusing MANUAL prefix\n");
    exit(2);
}

$hrms = HRMS_Database::connect();
$erp = ERP_Database::connect();
$factor = new mysqli('127.0.0.1', 'root', 'mysql', 'factor_db2', 3306);
if ($factor->connect_errno) {
    fwrite(STDERR, "Factor DB connect failed\n");
    exit(2);
}

function cdb(mysqli $db, $sql, array $p = array())
{
    $st = $db->prepare($sql);
    if (!$st) {
        throw new RuntimeException($db->error);
    }
    if ($p) {
        $t = '';
        foreach ($p as $v) {
            $t .= is_int($v) ? 'i' : 's';
        }
        $st->bind_param($t, ...$p);
    }
    if (!$st->execute()) {
        $m = $st->error;
        $st->close();
        throw new RuntimeException($m);
    }
    return $st;
}

function cone(mysqli $db, $sql, array $p = array())
{
    $st = cdb($db, $sql, $p);
    $r = $st->get_result();
    $row = $r ? ($r->fetch_assoc() ?: array()) : array();
    $st->close();
    return $row;
}

function call(mysqli $db, $sql, array $p = array())
{
    $st = cdb($db, $sql, $p);
    $r = $st->get_result();
    $rows = array();
    if ($r) {
        while ($row = $r->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    $st->close();
    return $rows;
}

function cleanupCase(mysqli $db, int $caseId)
{
    if ($caseId <= 0) {
        return;
    }
    foreach (array(
        'hrms_hr_case_notifications', 'hrms_hr_case_contact_attempts', 'hrms_hr_case_escalations',
        'hrms_hr_case_links', 'hrms_hr_case_approvals', 'hrms_hr_case_actions', 'hrms_hr_case_decisions',
        'hrms_hr_case_findings', 'hrms_hr_case_statements', 'hrms_hr_case_evidence', 'hrms_hr_case_events',
        'hrms_hr_case_participants',
    ) as $t) {
        $db->query('DELETE FROM ' . $t . ' WHERE case_id=' . $caseId);
    }
    cdb($db, 'DELETE FROM hrms_hr_cases WHERE id=?', array($caseId));
}

function cleanupExit(mysqli $db, int $exitId)
{
    if ($exitId <= 0) {
        return;
    }
    foreach (array(
        'hrms_exit_task_evidence', 'hrms_exit_task_dependencies', 'hrms_exit_task_waivers', 'hrms_exit_tasks',
        'hrms_exit_workstreams', 'hrms_exit_knowledge_transfer_items', 'hrms_exit_knowledge_transfer_plans',
        'hrms_exit_interviews', 'hrms_exit_integration_links', 'hrms_exit_access_actions', 'hrms_exit_acknowledgements',
        'hrms_exit_documents', 'hrms_exit_replacement_links', 'hrms_exit_notification_deliveries',
        'hrms_exit_case_approvals', 'hrms_exit_case_participants', 'hrms_exit_case_reviews', 'hrms_exit_notice_details',
        'hrms_exit_case_events', 'hrms_exit_checklist_items', 'hrms_exit_events',
    ) as $t) {
        $exists = cone($db, 'SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?', array($t));
        if ((int) ($exists['c'] ?? 0) > 0) {
            $db->query('DELETE FROM ' . $t . ' WHERE exit_record_id=' . $exitId);
        }
    }
    cdb($db, 'DELETE FROM hrms_exit_records WHERE id=?', array($exitId));
}

echo "=== HR Cases Manual UAT Cleanup ({$PREFIX}) ===" . PHP_EOL;
echo $preview ? "MODE: PREVIEW (no deletes)\n" : "MODE: EXECUTE\n";

$cases = call($hrms, 'SELECT id, case_number, title FROM hrms_hr_cases WHERE title LIKE ? OR allegation LIKE ?', array($PREFIX . '%', $PREFIX . '%'));
$users = call($hrms, 'SELECT id, display_name, external_user_id, work_email FROM hrms_users WHERE display_name LIKE ? OR employee_code LIKE ?', array($PREFIX . '%', $PREFIX . '%'));
$reqs = call($hrms, 'SELECT id, title FROM hrms_requests WHERE title LIKE ? OR description LIKE ?', array($PREFIX . '%', $PREFIX . '%'));
$exits = call($hrms, 'SELECT id, case_number, reason, user_id FROM hrms_exit_records WHERE reason LIKE ? OR source_reference LIKE ?', array($PREFIX . '%', $PREFIX . '%'));
// Also exits for prefix users created during manual testing
$userIds = array();
foreach ($users as $u) {
    $userIds[] = (int) $u['id'];
}
if ($userIds) {
    $ph = implode(',', array_fill(0, count($userIds), '?'));
    $extraExits = call($hrms, "SELECT id, case_number, reason, user_id FROM hrms_exit_records WHERE user_id IN ({$ph})", $userIds);
    $seen = array();
    foreach ($exits as $e) {
        $seen[(int) $e['id']] = true;
    }
    foreach ($extraExits as $e) {
        if (empty($seen[(int) $e['id']])) {
            $exits[] = $e;
        }
    }
}
$depts = call($hrms, 'SELECT id, department_code FROM hrms_departments WHERE department_code LIKE ? OR department_name LIKE ?', array($PREFIX . '%', $PREFIX . '%'));
$emailLike = strtolower(str_replace('-', '_', $PREFIX)) . '%';
$factorUsers = call($factor, 'SELECT id, email FROM users WHERE email LIKE ?', array($emailLike));

echo 'Cases: ' . count($cases) . PHP_EOL;
echo 'Users: ' . count($users) . PHP_EOL;
echo 'Requests: ' . count($reqs) . PHP_EOL;
echo 'Exits: ' . count($exits) . PHP_EOL;
echo 'Departments: ' . count($depts) . PHP_EOL;
echo 'Factor users: ' . count($factorUsers) . PHP_EOL;

if ($preview) {
    echo "Preview complete. Re-run without --preview to delete.\n";
    exit(0);
}

foreach ($cases as $row) {
    cleanupCase($hrms, (int) $row['id']);
}
foreach ($exits as $row) {
    cleanupExit($hrms, (int) $row['id']);
}
foreach ($reqs as $row) {
    $rid = (int) $row['id'];
    cdb($hrms, 'DELETE FROM hrms_request_notes WHERE request_id=?', array($rid));
    cdb($hrms, 'DELETE FROM hrms_requests WHERE id=?', array($rid));
}
foreach ($users as $row) {
    $uid = (int) $row['id'];
    cdb($hrms, 'DELETE FROM hrms_user_permission_overrides WHERE user_id=?', array($uid));
    cdb($hrms, 'DELETE FROM hrms_users WHERE id=? AND display_name LIKE ?', array($uid, $PREFIX . '%'));
}
foreach ($depts as $row) {
    cdb($hrms, 'DELETE FROM hrms_departments WHERE id=? AND department_code LIKE ?', array((int) $row['id'], $PREFIX . '%'));
}
foreach ($factorUsers as $row) {
    $fid = (int) $row['id'];
    $erpAcc = call($erp, "SELECT id FROM erp_user_module_access WHERE user_id=?", array($fid));
    foreach ($erpAcc as $a) {
        cdb($erp, 'DELETE FROM erp_user_module_access WHERE id=?', array((int) $a['id']));
    }
    $erpBrand = call($erp, 'SELECT id FROM erp_user_brand_access WHERE user_id=?', array($fid));
    foreach ($erpBrand as $a) {
        cdb($erp, 'DELETE FROM erp_user_brand_access WHERE id=?', array((int) $a['id']));
    }
    cdb($erp, "DELETE FROM erp_users WHERE id=? AND identity_source='test_fixture'", array($fid));
    cdb($factor, 'DELETE FROM users WHERE id=? AND email LIKE ?', array($fid, $emailLike));
}

// Sweep leftovers
$leftCases = (int) (cone($hrms, 'SELECT COUNT(*) AS c FROM hrms_hr_cases WHERE title LIKE ?', array($PREFIX . '%'))['c'] ?? 0);
$leftUsers = (int) (cone($hrms, 'SELECT COUNT(*) AS c FROM hrms_users WHERE display_name LIKE ?', array($PREFIX . '%'))['c'] ?? 0);
$leftReq = (int) (cone($hrms, 'SELECT COUNT(*) AS c FROM hrms_requests WHERE title LIKE ?', array($PREFIX . '%'))['c'] ?? 0);
$leftExit = (int) (cone($hrms, 'SELECT COUNT(*) AS c FROM hrms_exit_records WHERE reason LIKE ?', array($PREFIX . '%'))['c'] ?? 0);
$leftDept = (int) (cone($hrms, 'SELECT COUNT(*) AS c FROM hrms_departments WHERE department_code LIKE ?', array($PREFIX . '%'))['c'] ?? 0);
$leftFactor = (int) (cone($factor, 'SELECT COUNT(*) AS c FROM users WHERE email LIKE ?', array($emailLike))['c'] ?? 0);

echo PHP_EOL . 'Remaining: cases=' . $leftCases . ' users=' . $leftUsers . ' req=' . $leftReq . ' exits=' . $leftExit . ' depts=' . $leftDept . ' factor=' . $leftFactor . PHP_EOL;

if (is_file($stateFile)) {
    $state = json_decode(file_get_contents($stateFile), true);
    if (is_array($state)) {
        $state['cleanup_executed'] = true;
        $state['cleanup_at'] = date('c');
        file_put_contents($stateFile, json_encode($state, JSON_PRETTY_PRINT));
    }
}

$ok = ($leftCases + $leftUsers + $leftReq + $leftExit + $leftDept + $leftFactor) === 0;
echo $ok ? "CLEANUP OK\n" : "CLEANUP INCOMPLETE\n";
exit($ok ? 0 : 1);
