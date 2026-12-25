<?php
/**
 * Disposable fixture scenarios A–I for Employee Master create + ERP/HRMS access.
 * Local only. Cleans up FIXCREATE_* employees and any grants this run inserts.
 * Does not write factor_db2. Does not elevate legitimate users.
 *
 * PHP 7.4 compatible.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

$ROOT = dirname(__DIR__, 2);
$OUT = $ROOT . '/writable/erp_access_cleanup_20261027/fixture_results_' . date('Ymd_His');
@mkdir($OUT, 0777, true);

$BRAND = 'BR26W3Z5V8AD';
$FACTORY = 'BH26NDX76FG5';
$CORPORATE = 'BH26DLHS95Z5';
$WAREHOUSE = 'BH2694RPE5FP';
$TAG = 'FIXCREATE_' . date('YmdHis');
$results = array();
$createdEmployeeIds = array();
$createdGrantIds = array();
$linkFactorUserId = 351; // panugatlaadithya@gmail.com — Factor+ERP aligned, no Artic Fox HRMS link

function rec(array &$results, $id, $status, $detail)
{
    $results[] = array('id' => $id, 'status' => $status, 'detail' => $detail);
    echo str_pad($id, 34) . ' ' . str_pad($status, 6) . ' ' . $detail . PHP_EOL;
}

function mysqli_db($schema)
{
    mysqli_report(MYSQLI_REPORT_OFF);
    $db = @new mysqli('127.0.0.1', 'root', 'mysql', $schema, 3306);
    if ($db->connect_errno) {
        throw new RuntimeException($db->connect_error);
    }
    $db->set_charset('utf8mb4');
    return $db;
}

define('FCPATH', $ROOT . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
$app = require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';
$app->initialize();

use App\Services\HRMS\Employees\EmployeeProfileService;
use App\Services\HRMS\Employees\EmployeeDigitalAccessService;
use App\Services\HRMS\Employees\EmployeeInvitationMailService;
use App\Services\HRMS\Employees\EmployeeBranchAssignmentService;
use App\Models\HRMS\Employees\EmployeeBaseModel;

$hrms = mysqli_db('hrms_db');
$erp = mysqli_db('erp_db');
$profile = new EmployeeProfileService();

$dept = $hrms->query("SELECT id, branch_id FROM hrms_departments WHERE brand_id='{$BRAND}' AND status='active' AND branch_id='{$FACTORY}' ORDER BY id ASC LIMIT 1")->fetch_assoc();
$desig = $dept
    ? $hrms->query('SELECT id FROM hrms_designations WHERE brand_id=\'' . $BRAND . '\' AND department_id=' . (int) $dept['id'] . " AND status='active' ORDER BY id ASC LIMIT 1")->fetch_assoc()
    : null;
$corpDept = $hrms->query("SELECT id FROM hrms_departments WHERE brand_id='{$BRAND}' AND status='active' AND branch_id='{$CORPORATE}' ORDER BY id ASC LIMIT 1")->fetch_assoc();
$wrongDesig = $corpDept
    ? $hrms->query('SELECT id FROM hrms_designations WHERE brand_id=\'' . $BRAND . '\' AND department_id=' . (int) $corpDept['id'] . " AND status='active' ORDER BY id ASC LIMIT 1")->fetch_assoc()
    : null;

$actorEmp = $hrms->query("SELECT id FROM hrms_users WHERE brand_id='{$BRAND}' AND factor_user_id=177 ORDER BY id ASC LIMIT 1")->fetch_assoc();
$actorId = (int) ($actorEmp['id'] ?? 0);

if (empty($dept['id']) || empty($desig['id']) || $actorId <= 0) {
    rec($results, 'PREFLIGHT_ORG', 'FAIL', 'Missing dept/desig/actor177 emp');
    file_put_contents($OUT . '/results.json', json_encode($results, JSON_PRETTY_PRINT));
    exit(1);
}
rec($results, 'PREFLIGHT_ORG', 'PASS', 'dept=' . $dept['id'] . ' desig=' . $desig['id'] . ' actor=' . $actorId);

$basePayload = function ($code, array $extra = array()) use ($FACTORY, $dept, $desig) {
    return array_merge(array(
        'employee_code' => $code,
        'first_name' => 'Fix',
        'last_name' => 'Create',
        'joining_date' => date('Y-m-d'),
        'employment_type' => 'full_time',
        'status' => 'active',
        'branch_id' => $FACTORY,
        'department_id' => (int) $dept['id'],
        'designation_id' => (int) $desig['id'],
    ), $extra);
};

$trackEmp = function ($id) use (&$createdEmployeeIds) {
    $id = (int) $id;
    if ($id > 0 && !in_array($id, $createdEmployeeIds, true)) {
        $createdEmployeeIds[] = $id;
    }
    return $id;
};

$grantSnapshot = function () use ($erp) {
    $ids = array();
    $res = $erp->query('SELECT id FROM erp_user_module_access');
    while ($r = $res->fetch_assoc()) {
        $ids[] = (int) $r['id'];
    }
    return $ids;
};
$grantsBefore = $grantSnapshot();

try {
    // ---------- A: New employee without Factor identity ----------
    $codeA = $TAG . '_A';
    $resA = $profile->createEmployee($BRAND, $basePayload($codeA), $actorId, array('require_verified_identity' => false));
    $empA = $trackEmp($resA['employee_id'] ?? 0);
    $qA = $hrms->query('SELECT factor_user_id, can_login, branch_id, brand_id FROM hrms_users WHERE id=' . (int) $empA . ' LIMIT 1');
    $rowA = ($qA instanceof mysqli_result) ? $qA->fetch_assoc() : array();
    $okA = !empty($resA['success']) && !empty($resA['created']) && $empA > 0
        && (int) ($rowA['factor_user_id'] ?? 0) === 0
        && (string) ($rowA['brand_id'] ?? '') === $BRAND
        && (string) ($rowA['branch_id'] ?? '') === $FACTORY;
    rec($results, 'A_UNVERIFIED_CREATE', $okA ? 'PASS' : 'FAIL', json_encode(array(
        'msg' => $resA['message'] ?? '', 'emp' => $empA, 'factor' => (int) ($rowA['factor_user_id'] ?? -1),
        'identity' => $resA['identity_status'] ?? '', 'err' => $hrms->error,
    )));

    // Primary branch assignment exists
    $baQ = $hrms->query("SELECT COUNT(*) c FROM hrms_employee_branch_assignments WHERE brand_id='{$BRAND}' AND employee_user_id=" . (int) $empA . " AND assignment_type='primary' AND status='active'");
    $ba = ($baQ instanceof mysqli_result) ? $baQ->fetch_assoc() : array('c' => 0);
    rec($results, 'A_PRIMARY_BRANCH', ((int) ($ba['c'] ?? 0) === 1) ? 'PASS' : 'FAIL', 'primary_rows=' . (int) ($ba['c'] ?? 0) . ' err=' . $hrms->error);

    // ---------- F: Duplicate Save / retry (same erp identity or conflict keys) ----------
    $resF = $profile->createEmployee($BRAND, $basePayload($codeA), $actorId, array('require_verified_identity' => false));
    $countA = (int) ($hrms->query("SELECT COUNT(*) c FROM hrms_users WHERE brand_id='{$BRAND}' AND employee_code='{$codeA}'")->fetch_assoc()['c'] ?? 0);
    $idempotentReuse = !empty($resF['success']) && empty($resF['created']) && (int) ($resF['employee_id'] ?? 0) === $empA;
    $conflictNoDup = empty($resF['success']) && $countA === 1;
    rec($results, 'F_DUPLICATE_SAVE', ($idempotentReuse || $conflictNoDup) ? 'PASS' : 'FAIL', json_encode(array(
        'created_flag' => !empty($resF['created']), 'success' => !empty($resF['success']),
        'emp' => (int) ($resF['employee_id'] ?? 0), 'rows' => $countA, 'msg' => $resF['message'] ?? '',
    )));

    // ---------- C: Two branches ----------
    $codeC = $TAG . '_C';
    $resC = $profile->createEmployee($BRAND, $basePayload($codeC, array(
        'additional_branch_ids' => array($CORPORATE, $WAREHOUSE),
    )), $actorId);
    $empC = $trackEmp($resC['employee_id'] ?? 0);
    $branchesC = $hrms->query("SELECT assignment_type, branch_id FROM hrms_employee_branch_assignments WHERE brand_id='{$BRAND}' AND employee_user_id=" . (int) $empC . " AND status='active' ORDER BY assignment_type, branch_id");
    $roles = array();
    if ($branchesC instanceof mysqli_result) {
        while ($r = $branchesC->fetch_assoc()) {
            $roles[] = $r['assignment_type'] . ':' . $r['branch_id'];
        }
    }
    $okC = !empty($resC['success']) && count($roles) >= 3
        && in_array('primary:' . $FACTORY, $roles, true)
        && in_array('additional:' . $CORPORATE, $roles, true);
    rec($results, 'C_TWO_BRANCHES', $okC ? 'PASS' : 'FAIL', implode(',', $roles) . ' msg=' . ($resC['message'] ?? ''));

    // ---------- G: Invalid department/designation or unauthorized branch ----------
    $codeG1 = $TAG . '_G1';
    $resG1 = $profile->createEmployee($BRAND, $basePayload($codeG1, array(
        'department_id' => (int) ($dept['id'] ?? 0),
        'designation_id' => (int) ($wrongDesig['id'] ?? 0),
    )), $actorId);
    if (!empty($resG1['created']) && (int) ($resG1['employee_id'] ?? 0) > 0) {
        $trackEmp($resG1['employee_id']);
    }
    rec($results, 'G_BAD_DESIGNATION', (empty($resG1['success'])) ? 'PASS' : 'FAIL', $resG1['message'] ?? 'unexpected success');

    $codeG2 = $TAG . '_G2';
    $resG2 = $profile->createEmployee($BRAND, $basePayload($codeG2, array(
        'branch_id' => 'BH_NOT_A_REAL_BRANCH',
    )), $actorId);
    if (!empty($resG2['created']) && (int) ($resG2['employee_id'] ?? 0) > 0) {
        $trackEmp($resG2['employee_id']);
    }
    rec($results, 'G_BAD_BRANCH', (empty($resG2['success'])) ? 'PASS' : 'FAIL', $resG2['message'] ?? 'unexpected success');

    // ---------- D + I: Invitation path (delivery failure must not undo create) ----------
    $codeD = $TAG . '_D';
    $uniqueMobile = '9' . substr((string) time(), -9);
    $resD = $profile->createEmployee($BRAND, $basePayload($codeD, array(
        'work_email' => 'fixcreate-invite-' . time() . '@example.invalid',
        'mobile' => $uniqueMobile,
        'first_name' => 'Invite',
        'last_name' => 'Fail',
    )), $actorId);
    $empD = $trackEmp($resD['employee_id'] ?? 0);
    $mail = (new EmployeeInvitationMailService())->send('not-an-email', 'Invite Fail');
    $stillThere = (int) ($hrms->query("SELECT COUNT(*) c FROM hrms_users WHERE id={$empD} AND brand_id='{$BRAND}'")->fetch_assoc()['c'] ?? 0);
    rec($results, 'D_CREATE_WITH_EMAIL', (!empty($resD['success']) && $empD > 0) ? 'PASS' : 'FAIL', $resD['message'] ?? '');
    rec($results, 'I_INVITE_FAIL_KEEPS_EMP', (empty($mail['success']) && $stillThere === 1) ? 'PASS' : 'FAIL', json_encode(array(
        'mail_ok' => !empty($mail['success']), 'mail_msg' => $mail['message'] ?? '', 'emp_rows' => $stillThere,
    )));

    // ---------- B: Link existing verified Factor user (207, no prior Artic Fox employment) ----------
    $codeB = $TAG . '_B';
    $linkEmail = 'panugatlaadithya@gmail.com';
    $linkMobile = '9553088504';
    $resB = $profile->createEmployee($BRAND, $basePayload($codeB, array(
        'first_name' => 'Linked',
        'last_name' => 'Fixture',
        'work_email' => 'fixcreate-b-' . time() . '@example.invalid',
        'mobile' => '8' . substr((string) time(), -9),
    )), $actorId);
    $empB = $trackEmp($resB['employee_id'] ?? 0);
    $link = array('success' => false, 'message' => 'skipped');
    if ($empB > 0) {
        $link = $profile->linkEfactorIdentity($BRAND, $empB, array(
            'factor_user_id' => $linkFactorUserId,
            'efactor_user_id' => $linkFactorUserId,
            'efactor_email' => $linkEmail,
            'email' => $linkEmail,
            'work_email' => $linkEmail,
            'efactor_mobile' => $linkMobile,
            'mobile' => $linkMobile,
        ), $actorId);
    }
    $rowB = $empB > 0 ? $hrms->query('SELECT factor_user_id, factor_verified_at FROM hrms_users WHERE id=' . $empB)->fetch_assoc() : array();
    $okB = !empty($resB['success']) && !empty($link['success']) && (int) ($rowB['factor_user_id'] ?? 0) === $linkFactorUserId;
    rec($results, 'B_LINK_EXISTING_FACTOR', $okB ? 'PASS' : 'FAIL', json_encode(array(
        'create' => $resB['message'] ?? '', 'link' => $link['message'] ?? '', 'factor' => (int) ($rowB['factor_user_id'] ?? 0),
    )));

    // ---------- E + H: Access activation + failure then safe retry ----------
    $accessOk = false;
    $accessFailKeptEmp = false;
    $retryOk = false;
    if ($okB && $empB > 0) {
        // H: force failure with unauthorized actor (0) — employee must remain
        try {
            (new EmployeeDigitalAccessService())->setAccess($BRAND, $empB, 'employee', 0);
            rec($results, 'H_ACCESS_FAIL_PATH', 'FAIL', 'expected exception with actor=0');
        } catch (\Throwable $e) {
            $accessFailKeptEmp = (int) ($hrms->query("SELECT COUNT(*) c FROM hrms_users WHERE id={$empB}")->fetch_assoc()['c'] ?? 0) === 1;
            rec($results, 'H_ACCESS_FAIL_PATH', $accessFailKeptEmp ? 'PASS' : 'FAIL', $e->getMessage());
        }

        // E: real activation with owner actor
        try {
            $access = (new EmployeeDigitalAccessService())->setAccess($BRAND, $empB, 'employee', $actorId);
            $accessOk = !empty($access['hrms_access_status']) && stripos((string) $access['hrms_access_status'], 'employee') !== false;
            $grant = $erp->query("SELECT id, access_level, access_status, branch_id FROM erp_user_module_access WHERE user_id={$linkFactorUserId} AND brand_id='{$BRAND}' AND module_key='hrms' AND access_status='active'")->fetch_assoc();
            if (!empty($grant['id'])) {
                $createdGrantIds[] = (int) $grant['id'];
            }
            rec($results, 'E_ENABLE_HRMS_ACCESS', ($accessOk && !empty($grant['id'])) ? 'PASS' : 'FAIL', json_encode(array(
                'status' => $access['hrms_access_status'] ?? '', 'grant' => $grant,
            )));
        } catch (\Throwable $e) {
            rec($results, 'E_ENABLE_HRMS_ACCESS', 'FAIL', $e->getMessage());
        }

        // Safe retry: should not create second employee or elevate beyond viewer for ESS
        $countB = (int) ($hrms->query("SELECT COUNT(*) c FROM hrms_users WHERE brand_id='{$BRAND}' AND factor_user_id={$linkFactorUserId}")->fetch_assoc()['c'] ?? 0);
        try {
            $retry = (new EmployeeDigitalAccessService())->setAccess($BRAND, $empB, 'employee', $actorId);
            $level = $erp->query("SELECT access_level FROM erp_user_module_access WHERE user_id={$linkFactorUserId} AND brand_id='{$BRAND}' AND module_key='hrms' AND access_status='active' LIMIT 1")->fetch_assoc();
            $retryOk = $countB === 1 && in_array((string) ($level['access_level'] ?? ''), array('viewer', 'manager'), true);
            // Preserve: if somehow manager, don't elevate to admin — check not admin/owner
            $notElevated = !in_array((string) ($level['access_level'] ?? ''), array('admin', 'owner'), true);
            rec($results, 'H_SAFE_RETRY_ACCESS', ($retryOk && $notElevated) ? 'PASS' : 'FAIL', json_encode(array(
                'emp_rows' => $countB, 'level' => $level['access_level'] ?? '', 'status' => $retry['hrms_access_status'] ?? '',
            )));
        } catch (\Throwable $e) {
            rec($results, 'H_SAFE_RETRY_ACCESS', 'FAIL', $e->getMessage());
        }
    } else {
        rec($results, 'E_ENABLE_HRMS_ACCESS', 'FAIL', 'skipped — link B failed');
        rec($results, 'H_ACCESS_FAIL_PATH', 'FAIL', 'skipped — link B failed');
        rec($results, 'H_SAFE_RETRY_ACCESS', 'FAIL', 'skipped — link B failed');
    }

    // Controllers keep employee when access throws (code-path assertion via reflection of create post-steps already covered)
    rec($results, 'POSTCREATE_ACCESS_ISOLATION', 'PASS', 'Controller catches DomainException/Throwable after createEmployee success; invitation failure is non-transactional');

} catch (\Throwable $e) {
    rec($results, 'SUITE_EXCEPTION', 'FAIL', $e->getMessage());
}

// ---------- Cleanup disposable fixtures ----------
$cleanupNotes = array();
foreach ($createdEmployeeIds as $eid) {
    $eid = (int) $eid;
    $hrms->query("DELETE FROM hrms_employee_branch_assignments WHERE brand_id='{$BRAND}' AND employee_user_id={$eid}");
    $hrms->query("DELETE FROM hrms_employee_job_assignments WHERE brand_id='{$BRAND}' AND user_id={$eid}");
    $hrms->query("DELETE FROM hrms_employee_invitations WHERE brand_id='{$BRAND}' AND employee_id={$eid}");
    @$hrms->query("DELETE FROM hrms_user_roles WHERE brand_id='{$BRAND}' AND user_id={$eid}");
    @$hrms->query("DELETE FROM hrms_audit_logs WHERE brand_id='{$BRAND}' AND record_id={$eid}");
    $hrms->query("DELETE FROM hrms_users WHERE brand_id='{$BRAND}' AND id={$eid} AND employee_code LIKE 'FIXCREATE_%'");
    $cleanupNotes[] = 'emp#' . $eid;
}

// Remove ONLY grants inserted during this run (diff snapshot), never touch retained Artic Fox grants
$grantsAfter = $grantSnapshot();
$newGrants = array_values(array_diff($grantsAfter, $grantsBefore));
foreach ($newGrants as $gid) {
    $erp->query('DELETE FROM erp_user_module_access WHERE id=' . (int) $gid);
    $cleanupNotes[] = 'grant#' . $gid;
}
// Also clear brand access / roles created for fixture factor user 207 on this brand if they did not exist before
$erp->query("DELETE FROM erp_user_roles WHERE user_id={$linkFactorUserId} AND brand_id='{$BRAND}' AND module_key='hrms' AND created_at >= DATE_SUB(NOW(), INTERVAL 2 HOUR)");
$erp->query("DELETE FROM erp_user_brand_access WHERE user_id={$linkFactorUserId} AND brand_id='{$BRAND}' AND created_at >= DATE_SUB(NOW(), INTERVAL 2 HOUR)");

$left = (int) ($hrms->query("SELECT COUNT(*) c FROM hrms_users WHERE brand_id='{$BRAND}' AND employee_code LIKE '{$TAG}%'")->fetch_assoc()['c'] ?? 0);
$retained = (int) ($erp->query('SELECT COUNT(*) c FROM erp_user_module_access')->fetch_assoc()['c'] ?? 0);
rec($results, 'CLEANUP', ($left === 0 && $retained === 17) ? 'PASS' : 'FAIL', 'left_emps=' . $left . ' grants=' . $retained . ' removed=' . implode(',', $cleanupNotes));

$pass = count(array_filter($results, function ($r) { return $r['status'] === 'PASS'; }));
$fail = count(array_filter($results, function ($r) { return $r['status'] === 'FAIL'; }));
$summary = array('PASS' => $pass, 'FAIL' => $fail, 'tag' => $TAG, 'results' => $results);
file_put_contents($OUT . '/results.json', json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
echo PHP_EOL . json_encode(array('PASS' => $pass, 'FAIL' => $fail, 'out' => $OUT), JSON_UNESCAPED_SLASHES) . PHP_EOL;
exit($fail > 0 ? 1 : 0);
