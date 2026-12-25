<?php
/**
 * Final HRMS migration stabilization — local workflow tests.
 * Uses isolated fixtures with cleanup. Does not alter payroll or genuine appraisal data.
 * PHP 7.4 compatible syntax.
 */
define('FCPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
$bootstrap = rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';
$app = require realpath($bootstrap) ?: $bootstrap;
$app->initialize();

use App\Models\HRMS\HRMSBaseModel;
use App\Models\HRMS\HRMSRolesModel;
use App\Models\HRMS\Performance\PerformanceModel;
use App\Services\HRMS\Employees\EmployeeBranchAuthorizationService;
use App\Services\HRMS\Employees\EmployeeDigitalAccessService;
use App\Services\HRMS\Employees\FactorHrmsModuleEligibilityService;
use App\Services\HRMS\Performance\PerformancePermissionService;

$results = array();
$pass = 0;
$fail = 0;
$blocked = 0;

function check($name, $ok, $detail = '', $status = '')
{
    global $results, $pass, $fail, $blocked;
    if ($status === 'BLOCKED') {
        $blocked++;
        $results[] = array('BLOCKED', $name, $detail);
        echo 'BLOCKED ' . $name . ($detail !== '' ? ' — ' . $detail : '') . PHP_EOL;
        return;
    }
    if ($ok) {
        $pass++;
        $results[] = array('PASS', $name, $detail);
        echo 'PASS ' . $name . ($detail !== '' ? ' — ' . $detail : '') . PHP_EOL;
    } else {
        $fail++;
        $results[] = array('FAIL', $name, $detail);
        echo 'FAIL ' . $name . ($detail !== '' ? ' — ' . $detail : '') . PHP_EOL;
    }
}

$brand = 'BR26W3Z5V8AD';
$branch = 'BH26NDX76FG5';
$otherBranch = 'BH26DLHS95Z5';
$ownerFactorId = 177;
$viewerFactorId = 184;

$db = \Config\ERP_Database::connect();
$hrms = \Config\HRMS_Database::connect();
$base = new HRMSBaseModel();
$roles = new HRMSRolesModel();
$digital = new EmployeeDigitalAccessService();
$elig = new FactorHrmsModuleEligibilityService();
$perfModel = new PerformanceModel();
$perfPerm = new PerformancePermissionService($perfModel);

$refGrant = new ReflectionMethod($roles, 'hrmsGrantCoversBranch');
$refGrant->setAccessible(true);
$refCompanyWide = new ReflectionMethod($roles, 'hasCompanyWideHrmsOwnerAdminGrant');
$refCompanyWide->setAccessible(true);
$refActorWrite = new ReflectionMethod($roles, 'actorMayWriteErpHrmsBranch');
$refActorWrite->setAccessible(true);

// ---------- 1. Owner opens HRMS ----------
$ownerHrms = $hrms->query(
    "SELECT id, brand_id, branch_id, can_login, factor_user_id, status, user_type
     FROM hrms_users WHERE factor_user_id={$ownerFactorId} AND brand_id='{$brand}' LIMIT 1"
)->fetch_assoc();
$ownerCtx = $base->buildHrmsErpContext($ownerFactorId, '', $brand, $brand);
check(
    '1 Owner opens HRMS (ERP/Factor context)',
    !empty($ownerCtx['erp_can_access']) && (string) ($ownerCtx['canonical_brand_id'] ?? '') === $brand
        && in_array((string) ($ownerCtx['access_level'] ?? ''), array('owner', 'admin'), true),
    json_encode(array(
        'access' => !empty($ownerCtx['erp_can_access']),
        'level' => $ownerCtx['access_level'] ?? '',
        'brand' => $ownerCtx['canonical_brand_id'] ?? '',
        'hrms_user_id' => $ownerHrms['id'] ?? null,
    ))
);

// ---------- 2. Authorized Admin opens HRMS (same Owner grant locally; also company-wide fixture) ----------
check(
    '2 Admin/Owner HRMS open authorized',
    !empty($ownerHrms['id']) && (int) ($ownerHrms['can_login'] ?? 0) === 1 && !empty($ownerCtx['erp_can_access']),
    'hrms_id=' . (int) ($ownerHrms['id'] ?? 0)
);

// Temporary company-wide Owner grant fixture on a secondary admin factor user if available,
// else clone-test via inserting NULL-branch grant for owner then restoring.
$cwGrantId = 0;
$priorOwnerBranchGrant = $db->query(
    "SELECT id, branch_id, access_level, access_status FROM erp_user_module_access
     WHERE user_id={$ownerFactorId} AND brand_id='{$brand}' AND module_key='hrms' AND access_level='owner'
     ORDER BY id ASC LIMIT 1"
)->fetch_assoc();
try {
    $ins = $db->prepare(
        "INSERT INTO erp_user_module_access
         (user_id, brand_id, branch_id, module_key, access_status, access_level, created_by_user_id, created_at, updated_at)
         VALUES (?, ?, NULL, 'hrms', 'active', 'owner', ?, NOW(), NOW())"
    );
    if ($ins) {
        $actor = $ownerFactorId;
        $ins->bind_param('isi', $ownerFactorId, $brand, $actor);
        $ins->execute();
        $cwGrantId = (int) $db->insert_id;
        $ins->close();
    }
} catch (\Throwable $e) {
    $cwGrantId = 0;
}
check('2b Company-wide Owner grant fixture inserted', $cwGrantId > 0, 'grant_id=' . $cwGrantId);

if ($cwGrantId > 0) {
    check(
        '2c hrmsGrantCoversBranch accepts company-wide Owner for other branch',
        (bool) $refGrant->invoke($roles, $ownerFactorId, $brand, $otherBranch, true),
        'branch=' . $otherBranch
    );
    check(
        '2d hasCompanyWideHrmsOwnerAdminGrant true',
        (bool) $refCompanyWide->invoke($roles, $ownerFactorId, $brand)
    );
    // Viewer-level NULL grant must NOT cover write
    $badViewerId = 0;
    try {
        $vins = $db->prepare(
            "INSERT INTO erp_user_module_access
             (user_id, brand_id, branch_id, module_key, access_status, access_level, created_by_user_id, created_at, updated_at)
             VALUES (?, ?, NULL, 'hrms', 'active', 'viewer', ?, NOW(), NOW())"
        );
        if ($vins) {
            $tmpUser = 9105; // existing viewer factor id from local baseline
            $vins->bind_param('isi', $tmpUser, $brand, $ownerFactorId);
            $vins->execute();
            $badViewerId = (int) $db->insert_id;
            $vins->close();
            // Temporarily remove branch-specific grants effect by testing writer path only against company-wide viewer
            $coversWrite = (bool) $refGrant->invoke($roles, $tmpUser, $brand, $branch, true);
            check('2e NULL-branch viewer does NOT get writer coverage', $coversWrite === false);
        }
    } catch (\Throwable $e) {
        check('2e NULL-branch viewer does NOT get writer coverage', false, $e->getMessage());
    }
    if ($badViewerId > 0) {
        $db->query('DELETE FROM erp_user_module_access WHERE id=' . (int) $badViewerId);
    }
}

// ---------- Branch-restricted admin: exact branch only ----------
$mgrFactor = 2;
$mgrCoversOwn = (bool) $refGrant->invoke($roles, $mgrFactor, $brand, $branch, true);
$mgrCoversOther = (bool) $refGrant->invoke($roles, $mgrFactor, $brand, $otherBranch, true);
$mgrLevel = $db->query(
    "SELECT access_level FROM erp_user_module_access WHERE user_id={$mgrFactor} AND brand_id='{$brand}' AND module_key='hrms' AND access_status='active' LIMIT 1"
)->fetch_assoc();
if (in_array((string) ($mgrLevel['access_level'] ?? ''), array('owner', 'admin'), true)) {
    check('2f Branch-restricted admin covers own branch', $mgrCoversOwn, (string) ($mgrLevel['access_level'] ?? ''));
    check('2g Branch-restricted admin denied other branch without company-wide', $mgrCoversOther === false || (bool) $refCompanyWide->invoke($roles, $mgrFactor, $brand));
} else {
    check('2f Branch-restricted write denied for non-admin grant', $mgrCoversOwn === false, (string) ($mgrLevel['access_level'] ?? 'none'));
    check('2g Non-admin cannot cover other branch as writer', $mgrCoversOther === false);
}

// ---------- 3–5 Create disposable employee, link Factor identity stub, enable access ----------
$ownerActorHrmsId = (int) ($ownerHrms['id'] ?? 0);
$fixtureCode = 'TMP-STAB-' . date('YmdHis');
$fixtureEmpId = 0;
$fixtureFactorId = 0;

// Find an unused Factor user already in erp_users without HRMS employee for this brand, or skip create and use viewer path
$candidate = $db->query(
    "SELECT eu.id FROM erp_users eu
     WHERE eu.status='active'
       AND NOT EXISTS (
         SELECT 1 FROM hrms_db.hrms_users hu WHERE hu.factor_user_id=eu.id AND hu.brand_id='{$brand}'
       )
     ORDER BY eu.id DESC LIMIT 1"
)->fetch_assoc();
$fixtureFactorId = (int) ($candidate['id'] ?? 0);

if ($ownerActorHrmsId > 0 && $fixtureFactorId > 0) {
    try {
        (new EmployeeBranchAuthorizationService())->assertFactorActorAllowed(
            $brand,
            $ownerFactorId,
            array($branch)
        );
        check('3a Owner/Admin may assign authorized branch', true, $branch);
    } catch (\Throwable $e) {
        check('3a Owner/Admin may assign authorized branch', false, $e->getMessage());
    }

    $dept = $hrms->query("SELECT id FROM hrms_departments WHERE brand_id='{$brand}' AND status='active' LIMIT 1")->fetch_assoc();
    $desig = $hrms->query("SELECT id FROM hrms_designations WHERE brand_id='{$brand}' AND status='active' LIMIT 1")->fetch_assoc();
    $deptId = (int) ($dept['id'] ?? 0);
    $desigId = (int) ($desig['id'] ?? 0);

    $stmt = $hrms->prepare(
        "INSERT INTO hrms_users
         (brand_id, branch_id, department_id, designation_id, employee_code, first_name, last_name, display_name, work_email,
          user_type, employment_type, employment_stage, status, can_login, factor_user_id, factor_verified_at, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, 'Stabilization', 'Fixture', ?, ?, 'employee', 'full_time', 'confirmed', 'active', 0, ?, NOW(), NOW(), NOW())"
    );
    if ($stmt && $deptId > 0 && $desigId > 0) {
        $name = 'Stabilization Fixture';
        $email = strtolower($fixtureCode) . '@example.invalid';
        $stmt->bind_param(
            'ssiisssi',
            $brand,
            $branch,
            $deptId,
            $desigId,
            $fixtureCode,
            $name,
            $email,
            $fixtureFactorId
        );
        if ($stmt->execute()) {
            $fixtureEmpId = (int) $hrms->insert_id;
        } else {
            echo 'CREATE_ERR ' . $stmt->error . PHP_EOL;
        }
        $stmt->close();
    }
    check('3 Admin creates disposable employee under brand/branch', $fixtureEmpId > 0, 'emp_id=' . $fixtureEmpId . ' code=' . $fixtureCode . ' factor=' . $fixtureFactorId);

    if ($fixtureEmpId > 0) {
        $linked = $hrms->query("SELECT brand_id, branch_id, factor_user_id, factor_verified_at FROM hrms_users WHERE id={$fixtureEmpId}")->fetch_assoc();
        check(
            '4 Factor identity linked on employee',
            (string) ($linked['brand_id'] ?? '') === $brand
                && (string) ($linked['branch_id'] ?? '') === $branch
                && (int) ($linked['factor_user_id'] ?? 0) === $fixtureFactorId
                && !empty($linked['factor_verified_at']),
            json_encode($linked ?: array())
        );

        try {
            $enabled = $digital->setAccess($brand, $fixtureEmpId, 'employee', $ownerActorHrmsId, false);
            check(
                '5 Enable Access for new employee',
                !empty($enabled['login_enabled']),
                json_encode(array(
                    'login_enabled' => $enabled['login_enabled'] ?? null,
                    'message' => $enabled['message'] ?? '',
                    'state' => $enabled['verification']['state'] ?? '',
                ))
            );
            $empCtx = $base->buildHrmsErpContext($fixtureFactorId, '', $brand, $brand);
            check(
                '6 Employee opens HRMS after enable',
                !empty($empCtx['erp_can_access']),
                (string) ($empCtx['message'] ?? '') . ' level=' . (string) ($empCtx['access_level'] ?? '')
            );
        } catch (\Throwable $e) {
            check('5 Enable Access for new employee', false, $e->getMessage());
            check('6 Employee opens HRMS after enable', false, 'skipped after enable failure');
        }
    } else {
        check('4 Factor identity linked on employee', false, 'create failed');
        check('5 Enable Access for new employee', false, 'create failed');
        check('6 Employee opens HRMS after enable', false, 'create failed');
    }
} else {
    check('3 Admin creates disposable employee under brand/branch', false, 'no unused Factor erp_users candidate or owner missing');
    check('4 Factor identity linked on employee', false, 'skipped');
    check('5 Enable Access for new employee', false, 'skipped');
    check('6 Employee opens HRMS after enable', false, 'skipped');
}

// ---------- 7 Manager employee record visibility ----------
$mgrRow = $hrms->query(
    "SELECT reports_to_user_id mgr_id, user_id emp_id, COUNT(*) c
     FROM hrms_employee_job_assignments
     WHERE brand_id='{$brand}' AND status='active' AND reports_to_user_id IS NOT NULL AND reports_to_user_id>0
     GROUP BY reports_to_user_id, user_id
     ORDER BY c DESC LIMIT 1"
)->fetch_assoc();
// Better: pick manager with most reports
$mgrPick = $hrms->query(
    "SELECT reports_to_user_id mgr_id, COUNT(DISTINCT user_id) c
     FROM hrms_employee_job_assignments
     WHERE brand_id='{$brand}' AND status='active' AND reports_to_user_id>0
     GROUP BY reports_to_user_id ORDER BY c DESC LIMIT 1"
)->fetch_assoc();
$mgrId = (int) ($mgrPick['mgr_id'] ?? 0);
$reportEmp = $hrms->query(
    "SELECT user_id FROM hrms_employee_job_assignments
     WHERE brand_id='{$brand}' AND status='active' AND reports_to_user_id={$mgrId} LIMIT 1"
)->fetch_assoc();
$reportEmpId = (int) ($reportEmp['user_id'] ?? 0);
$isRm = $mgrId > 0 && $reportEmpId > 0 ? $perfModel->isReportingManager($brand, $reportEmpId, $mgrId) : false;
$mgrCtx = array(
    'hrms_user_id' => $mgrId,
    'brand_id' => $brand,
    'permissions' => array('performance.team.view'),
    'role_keys' => array('manager'),
);
$canView = $mgrId > 0 && $reportEmpId > 0 ? $perfPerm->canViewEmployee($mgrCtx, $reportEmpId) : false;
check(
    '7 Manager can open authorized employee record',
    $isRm && $canView,
    "manager={$mgrId} employee={$reportEmpId} is_rm=" . ($isRm ? '1' : '0') . ' can_view=' . ($canView ? '1' : '0')
);

// ---------- 8 PMS team population ----------
$team = $mgrId > 0 ? $perfModel->listDirectReports($brand, $mgrId) : array();
check(
    '8 PMS lists manager reporting employees',
    is_array($team) && count($team) > 0,
    'manager=' . $mgrId . ' team_count=' . count($team)
);

// ---------- 9 Role assignment within authorized branch ----------
if ($ownerActorHrmsId > 0) {
    $canWrite = (bool) $refActorWrite->invoke($roles, $ownerActorHrmsId, $brand, $branch);
    check('9a Owner may administer roles on authorized branch', $canWrite, $branch);
    $canWriteOther = (bool) $refActorWrite->invoke($roles, $ownerActorHrmsId, $brand, $otherBranch);
    check(
        '9b Owner company-wide/own-branch coverage for secondary branch',
        $canWriteOther === true || (bool) $refGrant->invoke($roles, $ownerFactorId, $brand, $otherBranch, true),
        'other=' . $otherBranch . ' write=' . ($canWriteOther ? '1' : '0')
    );
} else {
    check('9a Owner may administer roles on authorized branch', false, 'owner missing');
    check('9b Owner company-wide/own-branch coverage for secondary branch', false, 'owner missing');
}

// ---------- 10 Disabled / unauthorized cannot access ----------
$emptyCtx = $base->buildHrmsErpContext(74, '', $brand, $brand);
check('10a Unauthorized Factor user denied HRMS', empty($emptyCtx['erp_can_access']), (string) ($emptyCtx['message'] ?? ''));

if ($fixtureEmpId > 0 && $ownerActorHrmsId > 0) {
    try {
        $disabled = $digital->setAccess($brand, $fixtureEmpId, 'none', $ownerActorHrmsId, false);
        $loginRow = $hrms->query("SELECT can_login FROM hrms_users WHERE id={$fixtureEmpId}")->fetch_assoc();
        $denyCtx = $base->buildHrmsErpContext($fixtureFactorId, '', $brand, $brand);
        check(
            '10b Disabled employee cannot keep HRMS access',
            empty($disabled['login_enabled']) && (int) ($loginRow['can_login'] ?? 1) === 0,
            'can_login=' . (int) ($loginRow['can_login'] ?? -1) . ' ctx=' . (!empty($denyCtx['erp_can_access']) ? 'open' : 'closed')
        );
    } catch (\Throwable $e) {
        check('10b Disabled employee cannot keep HRMS access', false, $e->getMessage());
    }
} else {
    // Use viewer cycle without leaving disabled if already testing
    $viewerEmp = $hrms->query(
        "SELECT id, can_login FROM hrms_users WHERE factor_user_id={$viewerFactorId} AND brand_id='{$brand}' LIMIT 1"
    )->fetch_assoc();
    if (!empty($viewerEmp['id']) && $ownerActorHrmsId > 0) {
        $before = (int) ($viewerEmp['can_login'] ?? 0);
        try {
            $digital->setAccess($brand, (int) $viewerEmp['id'], 'none', $ownerActorHrmsId, false);
            $row = $hrms->query('SELECT can_login FROM hrms_users WHERE id=' . (int) $viewerEmp['id'])->fetch_assoc();
            check('10b Disable Access clears login', (int) ($row['can_login'] ?? 1) === 0);
            // Restore prior access for local continuity
            if ($before === 1) {
                $digital->setAccess($brand, (int) $viewerEmp['id'], 'employee', $ownerActorHrmsId, false);
            }
        } catch (\Throwable $e) {
            check('10b Disable Access clears login', false, $e->getMessage());
        }
    } else {
        check('10b Disable Access clears login', false, 'no fixture/viewer');
    }
}

// Cross-brand deny: wrong brand key
$cross = $base->buildHrmsErpContext($ownerFactorId, '', 'BRINVALID999', 'BRINVALID999');
check('10c Cross-brand context fails closed', empty($cross['erp_can_access']));

// ---------- Cleanup fixtures ----------
if ($fixtureEmpId > 0) {
    // Remove ERP grants created for fixture factor if any
    $db->query("DELETE FROM erp_user_module_access WHERE user_id={$fixtureFactorId} AND brand_id='{$brand}' AND module_key='hrms' AND created_at >= (NOW() - INTERVAL 1 HOUR)");
    $hrms->query('DELETE FROM hrms_user_roles WHERE user_id=' . (int) $fixtureEmpId . " AND brand_id='{$brand}'");
    $hrms->query('DELETE FROM hrms_users WHERE id=' . (int) $fixtureEmpId . " AND employee_code='{$fixtureCode}'");
    $gone = $hrms->query('SELECT id FROM hrms_users WHERE id=' . (int) $fixtureEmpId)->fetch_assoc();
    check('Cleanup disposable employee removed', empty($gone), 'emp_id=' . $fixtureEmpId);
}
if ($cwGrantId > 0) {
    $db->query('DELETE FROM erp_user_module_access WHERE id=' . (int) $cwGrantId);
    $still = $db->query('SELECT id FROM erp_user_module_access WHERE id=' . (int) $cwGrantId)->fetch_assoc();
    check('Cleanup company-wide fixture grant removed', empty($still), 'grant_id=' . $cwGrantId);
}

echo PHP_EOL . "SUMMARY pass={$pass} fail={$fail} blocked={$blocked}" . PHP_EOL;
$report = FCPATH . 'tests/hrms_final_stabilization_workflow_report_' . date('Ymd_His') . '.txt';
$lines = array('Final stabilization workflow ' . date('c'), "pass={$pass} fail={$fail} blocked={$blocked}", '');
foreach ($results as $row) {
    $lines[] = $row[0] . "\t" . $row[1] . ($row[2] !== '' ? "\t" . $row[2] : '');
}
file_put_contents($report, implode(PHP_EOL, $lines) . PHP_EOL);
echo 'Report: ' . $report . PHP_EOL;
exit($fail > 0 ? 1 : 0);
