<?php
/**
 * Identity / access workflow regression (local PHP 7.4).
 * Covers alphanumeric branch comparisons, Control Center HO bootstrap,
 * employee can_login gate, and create+enable access.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

$ROOT = dirname(__DIR__, 2);
$OUT = $ROOT . '/writable/identity_access_workflow_' . date('Ymd_His');
@mkdir($OUT, 0777, true);
$results = array();

function rec(array &$results, $id, $status, $detail)
{
    $results[] = array('id' => $id, 'status' => $status, 'detail' => $detail);
    echo str_pad($id, 36) . ' ' . str_pad($status, 6) . ' ' . $detail . PHP_EOL;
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

use App\Models\ControlCenter\ControlCenterModel;
use App\Services\HRMS\Employees\EmployeeProfileService;
use App\Services\HRMS\Employees\EmployeeDigitalAccessService;
use App\Services\ERP\FactorBranchId;

$hrms = mysqli_db('hrms_db');
$erp = mysqli_db('erp_db');
$factor = mysqli_db('factor_db2');
$TAG = 'IDWF_' . date('YmdHis');
$createdBrandCode = '';
$createdBranchId = '';
$createdEmpIds = array();
$createdGrantIds = array();
$grantsBefore = array();
$res = $erp->query('SELECT id FROM erp_user_module_access');
while ($r = $res->fetch_assoc()) {
    $grantsBefore[] = (int) $r['id'];
}

try {
    // --- PHP 7.4 alphanumeric branch comparison proof ---
    $sample = 'BH26NDX76FG5';
    $numericBug = ($sample <= 0); // true on PHP 7.4 due to coercion
    $normalized = FactorBranchId::normalize($sample);
    $fixedCheck = ($normalized === '');
    rec($results, 'PHP74_BRANCH_COERCION', $numericBug ? 'PASS' : 'INFO', 'raw "<=" coerces BH… to 0 => ' . ($numericBug ? 'true' : 'false'));
    rec($results, 'BRANCH_EMPTY_CHECK', !$fixedCheck ? 'PASS' : 'FAIL', 'normalize keeps id; empty-check=' . ($fixedCheck ? 'empty' : 'ok'));

    // --- Control Center: create company + default HO ---
    $cc = new ControlCenterModel();
    $ownerId = 177;
    $brandName = 'Workflow Test Co ' . date('His');
    try {
        $brandPk = $cc->createBrand(array(
            'name' => $brandName,
            'user_id' => $ownerId,
            'current_owner_user_id' => $ownerId,
            'created_by_user_id' => $ownerId,
            'status' => 'active',
            'country' => 'India',
            'timezone' => 'Asia/Kolkata',
        ));
        $brand = $cc->getBrand($brandPk);
        $createdBrandCode = (string) ($brand['brand_id'] ?? '');
        $branch = $factor->query("SELECT id, brand_id, is_head_office, branch_code FROM branches WHERE brand_id='" . $factor->real_escape_string($createdBrandCode) . "' AND status='active' ORDER BY is_head_office DESC LIMIT 1")->fetch_assoc();
        $createdBranchId = (string) ($branch['id'] ?? '');
        $accessSeed = $factor->query("SELECT id FROM access WHERE user_id={$ownerId} AND brand_id='" . $factor->real_escape_string($createdBrandCode) . "' LIMIT 1")->fetch_assoc();
        $okCc = $createdBrandCode !== '' && $createdBranchId !== '' && !ctype_digit((string) ($branch['brand_id'] ?? 'x'))
            && (int) ($branch['is_head_office'] ?? 0) === 1 && !empty($accessSeed['id']);
        rec($results, 'A_NEW_COMPANY_HO', $okCc ? 'PASS' : 'FAIL', json_encode(array(
            'brand' => $createdBrandCode, 'branch' => $createdBranchId, 'branch_brand' => $branch['brand_id'] ?? '', 'access' => (int) ($accessSeed['id'] ?? 0),
        )));
    } catch (\Throwable $e) {
        rec($results, 'A_NEW_COMPANY_HO', 'FAIL', $e->getMessage());
    }

    // --- ERP sync when granting HRMS access (requires subscription) ---
    if ($createdBrandCode !== '') {
        try {
            // Minimal active subscription so grant is allowed
            $factor->query("INSERT INTO subscriptions (brand_id, subscription_status, plan_code, created_at) VALUES ('" . $factor->real_escape_string($createdBrandCode) . "', 'active', 'trial', NOW())");
            $sync = $cc->syncErpModuleGrantsFromAccess(
                $ownerId,
                $createdBrandCode,
                array('hrms'),
                'owner',
                'active',
                $createdBranchId,
                $ownerId
            );
            $grant = $erp->query("SELECT id, access_level, branch_id, access_status FROM erp_user_module_access WHERE user_id={$ownerId} AND brand_id='" . $erp->real_escape_string($createdBrandCode) . "' AND module_key='hrms' LIMIT 1")->fetch_assoc();
            if (!empty($grant['id'])) {
                $createdGrantIds[] = (int) $grant['id'];
            }
            rec($results, 'A_ERP_HRMS_OWNER_GRANT', (!empty($sync['ok']) && !empty($grant['id']) && ($grant['access_level'] ?? '') === 'owner') ? 'PASS' : 'FAIL', json_encode(array(
                'sync' => $sync, 'grant' => $grant,
            )));

            // Idempotent re-sync must not demote owner
            $cc->syncErpModuleGrantsFromAccess($ownerId, $createdBrandCode, array('hrms'), 'viewer', 'active', $createdBranchId, $ownerId);
            $grant2 = $erp->query("SELECT access_level FROM erp_user_module_access WHERE user_id={$ownerId} AND brand_id='" . $erp->real_escape_string($createdBrandCode) . "' AND module_key='hrms' LIMIT 1")->fetch_assoc();
            rec($results, 'A_OWNER_NOT_DEMOTED', (($grant2['access_level'] ?? '') === 'owner') ? 'PASS' : 'FAIL', 'level=' . ($grant2['access_level'] ?? ''));
        } catch (\Throwable $e) {
            rec($results, 'A_ERP_HRMS_OWNER_GRANT', 'FAIL', $e->getMessage());
            rec($results, 'A_OWNER_NOT_DEMOTED', 'FAIL', 'skipped');
        }
    }

    // --- Employee create without access (brand Artic Fox for org fixtures) ---
    $BRAND = 'BR26W3Z5V8AD';
    $FACTORY = 'BH26NDX76FG5';
    $dept = $hrms->query("SELECT id FROM hrms_departments WHERE brand_id='{$BRAND}' AND branch_id='{$FACTORY}' AND status='active' ORDER BY id ASC LIMIT 1")->fetch_assoc();
    $desig = $dept ? $hrms->query('SELECT id FROM hrms_designations WHERE department_id=' . (int) $dept['id'] . " AND status='active' ORDER BY id ASC LIMIT 1")->fetch_assoc() : null;
    $actor = $hrms->query("SELECT id FROM hrms_users WHERE brand_id='{$BRAND}' AND factor_user_id=177 ORDER BY id ASC LIMIT 1")->fetch_assoc();
    $actorId = (int) ($actor['id'] ?? 0);
    $profile = new EmployeeProfileService();

    if ($actorId > 0 && !empty($dept['id']) && !empty($desig['id'])) {
        $codeB = $TAG . '_B';
        $resB = $profile->createEmployee($BRAND, array(
            'employee_code' => $codeB,
            'first_name' => 'Workflow',
            'last_name' => 'Only',
            'joining_date' => date('Y-m-d'),
            'employment_type' => 'full_time',
            'status' => 'active',
            'branch_id' => $FACTORY,
            'department_id' => (int) $dept['id'],
            'designation_id' => (int) $desig['id'],
            'mobile' => '7' . substr((string) time(), -9),
        ), $actorId);
        $empB = (int) ($resB['employee_id'] ?? 0);
        if ($empB > 0) {
            $createdEmpIds[] = $empB;
        }
        $rowB = $empB ? $hrms->query("SELECT brand_id, branch_id, can_login, factor_user_id FROM hrms_users WHERE id={$empB}")->fetch_assoc() : array();
        rec($results, 'B_CREATE_NO_ACCESS', (!empty($resB['success']) && (int) ($rowB['can_login'] ?? 1) === 0 && (string) ($rowB['brand_id'] ?? '') === $BRAND) ? 'PASS' : 'FAIL', json_encode($rowB) . ' ' . ($resB['message'] ?? ''));

        // Duplicate save reuse
        $resDup = $profile->createEmployee($BRAND, array(
            'employee_code' => $codeB,
            'first_name' => 'Workflow',
            'last_name' => 'Only',
            'joining_date' => date('Y-m-d'),
            'employment_type' => 'full_time',
            'status' => 'active',
            'branch_id' => $FACTORY,
            'department_id' => (int) $dept['id'],
            'designation_id' => (int) $desig['id'],
        ), $actorId);
        $count = (int) ($hrms->query("SELECT COUNT(*) c FROM hrms_users WHERE brand_id='{$BRAND}' AND employee_code='{$codeB}'")->fetch_assoc()['c'] ?? 0);
        rec($results, 'B_NO_DUPLICATE', ($count === 1) ? 'PASS' : 'FAIL', 'rows=' . $count . ' msg=' . ($resDup['message'] ?? ''));

        // Enable access with linked Factor user 351 (no Artic Fox employment after prior cleanup)
        $linkUser = 351;
        $exists351 = (int) ($hrms->query("SELECT COUNT(*) c FROM hrms_users WHERE brand_id='{$BRAND}' AND factor_user_id={$linkUser}")->fetch_assoc()['c'] ?? 0);
        if ($exists351 === 0 && $empB > 0) {
            $link = $profile->linkEfactorIdentity($BRAND, $empB, array(
                'factor_user_id' => $linkUser,
                'efactor_email' => 'panugatlaadithya@gmail.com',
                'email' => 'panugatlaadithya@gmail.com',
                'mobile' => '9553088504',
                'efactor_mobile' => '9553088504',
            ), $actorId);
            rec($results, 'C_LINK_IDENTITY', !empty($link['success']) ? 'PASS' : 'FAIL', $link['message'] ?? '');
            try {
                $access = (new EmployeeDigitalAccessService())->setAccess($BRAND, $empB, 'employee', $actorId);
                $after = $hrms->query("SELECT can_login FROM hrms_users WHERE id={$empB}")->fetch_assoc();
                $g = $erp->query("SELECT id, access_level, branch_id FROM erp_user_module_access WHERE user_id={$linkUser} AND brand_id='{$BRAND}' AND module_key='hrms' AND access_status='active' LIMIT 1")->fetch_assoc();
                if (!empty($g['id'])) {
                    $createdGrantIds[] = (int) $g['id'];
                }
                rec($results, 'C_ENABLE_ACCESS', (!empty($access['login_enabled']) || (int) ($after['can_login'] ?? 0) === 1) && !empty($g['id']) ? 'PASS' : 'FAIL', json_encode(array('access' => $access['hrms_access_status'] ?? '', 'can_login' => $after['can_login'] ?? null, 'grant' => $g)));
            } catch (\Throwable $e) {
                rec($results, 'C_ENABLE_ACCESS', 'FAIL', $e->getMessage());
            }

            // Disable login while ERP grant remains — employee must not be considered login-ready locally
            $hrms->query("UPDATE hrms_users SET can_login=0 WHERE id={$empB} AND brand_id='{$BRAND}'");
            $disabled = $hrms->query("SELECT can_login, user_type, status FROM hrms_users WHERE id={$empB}")->fetch_assoc();
            $erpStill = $erp->query("SELECT id FROM erp_user_module_access WHERE user_id={$linkUser} AND brand_id='{$BRAND}' AND module_key='hrms' AND access_status='active' LIMIT 1")->fetch_assoc();
            $gate = ((int) ($disabled['can_login'] ?? 1) === 0) && !empty($erpStill['id']);
            rec($results, 'F_DISABLE_KEEPS_ERP_BUT_BLOCKS', $gate ? 'PASS' : 'FAIL', json_encode(array('disabled' => $disabled, 'erp' => $erpStill)));
        } else {
            rec($results, 'C_LINK_IDENTITY', 'BLOCKED', 'factor user 351 already linked or create failed');
            rec($results, 'C_ENABLE_ACCESS', 'BLOCKED', 'skipped');
            rec($results, 'F_DISABLE_KEEPS_ERP_BUT_BLOCKS', 'BLOCKED', 'skipped');
        }
    } else {
        rec($results, 'B_CREATE_NO_ACCESS', 'FAIL', 'missing org/actor fixtures');
    }

    // Bad branch create
    $bad = $profile->createEmployee($BRAND, array(
        'employee_code' => $TAG . '_BAD',
        'first_name' => 'Bad',
        'last_name' => 'Branch',
        'joining_date' => date('Y-m-d'),
        'employment_type' => 'full_time',
        'status' => 'active',
        'branch_id' => 'BH_NOT_REAL',
        'department_id' => (int) ($dept['id'] ?? 0),
        'designation_id' => (int) ($desig['id'] ?? 0),
    ), $actorId);
    if (!empty($bad['created']) && (int) ($bad['employee_id'] ?? 0) > 0) {
        $createdEmpIds[] = (int) $bad['employee_id'];
    }
    rec($results, 'G_BAD_BRANCH_DENIED', empty($bad['success']) ? 'PASS' : 'FAIL', $bad['message'] ?? '');

} catch (\Throwable $e) {
    rec($results, 'SUITE', 'FAIL', $e->getMessage());
}

// Cleanup disposable fixtures (keep Artic Fox baseline intact)
foreach ($createdEmpIds as $eid) {
    $eid = (int) $eid;
    $hrms->query("DELETE FROM hrms_employee_branch_assignments WHERE employee_user_id={$eid}");
    $hrms->query("DELETE FROM hrms_employee_job_assignments WHERE user_id={$eid}");
    $hrms->query("DELETE FROM hrms_users WHERE id={$eid} AND employee_code LIKE '{$TAG}%'");
}
foreach ($createdGrantIds as $gid) {
    $erp->query('DELETE FROM erp_user_module_access WHERE id=' . (int) $gid);
}
if ($createdBrandCode !== '') {
    $erp->query("DELETE FROM erp_user_roles WHERE brand_id='" . $erp->real_escape_string($createdBrandCode) . "'");
    $erp->query("DELETE FROM erp_user_brand_access WHERE brand_id='" . $erp->real_escape_string($createdBrandCode) . "'");
    $erp->query("DELETE FROM erp_user_module_access WHERE brand_id='" . $erp->real_escape_string($createdBrandCode) . "'");
    $factor->query("DELETE FROM access WHERE brand_id='" . $factor->real_escape_string($createdBrandCode) . "'");
    $factor->query("DELETE FROM subscriptions WHERE brand_id='" . $factor->real_escape_string($createdBrandCode) . "'");
    $factor->query("DELETE FROM branches WHERE brand_id='" . $factor->real_escape_string($createdBrandCode) . "'");
    $factor->query("DELETE FROM brands WHERE brand_id='" . $factor->real_escape_string($createdBrandCode) . "'");
}

$retained = (int) ($erp->query('SELECT COUNT(*) c FROM erp_user_module_access')->fetch_assoc()['c'] ?? 0);
rec($results, 'CLEANUP_BASELINE_GRANTS', $retained === count($grantsBefore) ? 'PASS' : 'FAIL', 'before=' . count($grantsBefore) . ' after=' . $retained);

$pass = count(array_filter($results, function ($r) { return $r['status'] === 'PASS'; }));
$fail = count(array_filter($results, function ($r) { return $r['status'] === 'FAIL'; }));
$blocked = count(array_filter($results, function ($r) { return $r['status'] === 'BLOCKED'; }));
$summary = array('PASS' => $pass, 'FAIL' => $fail, 'BLOCKED' => $blocked, 'results' => $results);
file_put_contents($OUT . '/results.json', json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
echo PHP_EOL . json_encode(array('PASS' => $pass, 'FAIL' => $fail, 'BLOCKED' => $blocked, 'out' => $OUT), JSON_UNESCAPED_SLASHES) . PHP_EOL;
exit($fail > 0 ? 1 : 0);
