<?php
/**
 * Two-layer HRMS access decisions.
 * Does not update Factor membership, subscription, brand, or branch rows.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

define('FCPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
$app = require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';
$app->initialize();

use App\Models\HRMS\HRMSBaseModel;
use App\Services\HRMS\Authorization\FactorApiV1Client;
use App\Services\HRMS\Authorization\FactorAuthorizationService;
use App\Services\HRMS\Authorization\HrmsAccessDecision;

function ha(&$rows, $id, $ok, $detail)
{
    $status = $ok ? 'PASS' : 'FAIL';
    $rows[] = array('id' => $id, 'status' => $status, 'detail' => $detail);
    echo str_pad($status, 6) . ' | ' . $id . ' | ' . $detail . PHP_EOL;
}

function haDecision($session, $factorAllowed, $factorReason, array $local)
{
    $input = array(
        'session_authenticated' => $session,
        'session_cookie' => !empty($local['session_cookie']),
        'factor_allowed' => $factorAllowed,
        'factor_reason' => $factorReason,
        'local_allowed' => !empty($local['allowed']),
        'local_stage' => (string) ($local['stage'] ?? ''),
        'local_user_found' => !empty($local['user_found']),
        'user_type' => (string) ($local['user_type'] ?? 'employee'),
        'user_status' => (string) ($local['user_status'] ?? 'active'),
        'hrms_can_login' => !empty($local['can_login']),
        'branch_assigned' => !isset($local['branch_assigned']) || !empty($local['branch_assigned']),
        'owner_provision_failed' => !empty($local['owner_provision_failed']),
    );
    return HrmsAccessDecision::build($input);
}

$rows = array();
$auth = new FactorAuthorizationService();
$api = new FactorApiV1Client($auth);
$model = new HRMSBaseModel();

$portalSource = file_get_contents(FCPATH . 'app/Models/HRMS/HRMSPortalModel.php');
$entrySource = file_get_contents(FCPATH . 'app/Models/HRMS/HRMSBaseModel.php');
ha(
    $rows,
    'entry-does-not-query-factor-access',
    strpos($portalSource, "table('access')") === false
        && strpos($portalSource, 'FROM access') === false
        && strpos($entrySource, 'storedBrandGrants') === false,
    'portal and entry source'
);

$context = $model->buildHrmsErpContext(177, '', 'BR26W3Z5V8AD', '');
$owner = $model->findHrmsUserForAuthorizedIdentity(177, 177, 'BR26W3Z5V8AD');
$ownerType = (string) ($owner['user_type'] ?? '');
$ownerCanEnter = !empty($context['erp_can_access']) && HrmsAccessDecision::localLoginAllowed($owner);
$ownerDecision = haDecision(true, !empty($context['erp_can_access']), 'ACCESS_GRANTED', array(
    'allowed' => $ownerCanEnter,
    'user_found' => (int) ($owner['hrms_user_id'] ?? 0) > 0,
    'user_type' => $ownerType,
    'user_status' => (string) ($owner['status'] ?? ''),
    'can_login' => (int) ($owner['can_login'] ?? 0) === 1 || in_array($ownerType, array('system', 'brand_admin'), true),
));
ha(
    $rows,
    'valid-factor-and-local-owner',
    !empty($ownerDecision['allowed'])
        && ($context['brand_id'] ?? '') === 'BR26W3Z5V8AD'
        && ($context['branch_id'] ?? '') === 'BH26NDX76FG5'
        && ($ownerDecision['factor']['reason_code'] ?? '') === 'ACCESS_GRANTED'
        && ($ownerDecision['local']['reason_code'] ?? '') === 'HRMS_LOCAL_GRANTED',
    'brand=' . ($context['brand_id'] ?? '') . ' local=' . ($ownerDecision['local']['reason_code'] ?? '')
);

$again = $model->provisionAuthorizedErpActor($context, 177);
ha(
    $rows,
    'owner-provision-idempotent',
    (int) ($again['hrms_user_id'] ?? 0) === (int) ($owner['hrms_user_id'] ?? 0) && (int) ($owner['hrms_user_id'] ?? 0) > 0,
    'id=' . (int) ($again['hrms_user_id'] ?? 0)
);

$wrongBrandContext = $model->buildHrmsErpContext(177, '', 'BR26HHW7TBA5', '');
ha(
    $rows,
    'signed-in-owner-wrong-company',
    empty($wrongBrandContext['erp_can_access'])
        && ($wrongBrandContext['authorization_failure_reason_code'] ?? '') === 'BRAND_ACCESS_DENIED',
    (string) ($wrongBrandContext['authorization_failure_reason_code'] ?? '')
);

$wrongBrand = $api->authorize(177, 'BR26HHW7TBA5', 'BH26NDX76FG5', 'hrms');
$brandDecision = haDecision(true, false, (string) ($wrongBrand['reason_code'] ?? ''), array('allowed' => false));
$brandCopy = HrmsAccessDecision::presentation($brandDecision['reason_code']);
ha(
    $rows,
    'invalid-brand',
    ($brandDecision['failure_layer'] ?? '') === 'factor'
        && ($brandDecision['reason_code'] ?? '') === 'BRAND_ACCESS_DENIED'
        && ($brandDecision['factor']['reason_code'] ?? '') === 'BRAND_ACCESS_DENIED'
        && ($brandCopy['title'] ?? '') === "You don't have access to this company",
    (string) ($brandDecision['reason_code'] ?? '')
);

$wrongBranch = $api->authorize(177, 'BR26W3Z5V8AD', 'BH26DOESNOTEXIST', 'hrms');
$branchDecision = haDecision(true, false, (string) ($wrongBranch['reason_code'] ?? ''), array('allowed' => false));
ha(
    $rows,
    'invalid-branch',
    ($branchDecision['failure_layer'] ?? '') === 'factor'
        && ($branchDecision['reason_code'] ?? '') === 'BRANCH_ACCESS_DENIED'
        && ($branchDecision['local']['reason_code'] ?? '') === 'NOT_REACHED',
    (string) ($wrongBranch['reason_code'] ?? '')
);

$missing = $api->authorize(6, 'BR26W3Z5V8AD', 'BH26NDX76FG5', 'hrms');
$missingContext = $model->buildHrmsErpContext(6, '', 'BR26W3Z5V8AD', '');
ha(
    $rows,
    'missing-module-entry-context',
    empty($missingContext['erp_can_access'])
        && ($missingContext['authorization_failure_reason_code'] ?? '') === 'MODULE_NOT_ASSIGNED',
    (string) ($missingContext['authorization_failure_reason_code'] ?? '')
);
$moduleDecision = haDecision(true, false, (string) ($missing['reason_code'] ?? ''), array('allowed' => false));
$moduleCopy = HrmsAccessDecision::presentation($moduleDecision['reason_code']);
ha(
    $rows,
    'module-not-assigned',
    ($moduleDecision['reason_code'] ?? '') === 'MODULE_NOT_ASSIGNED'
        && ($moduleCopy['title'] ?? '') === "HRMS isn't enabled for your account"
        && ($moduleDecision['failure_layer'] ?? '') === 'factor',
    (string) ($missing['reason_code'] ?? '')
);

$expired = haDecision(true, false, 'SUBSCRIPTION_EXPIRED', array('allowed' => false));
$expiredCopy = HrmsAccessDecision::presentation($expired['reason_code']);
ha(
    $rows,
    'subscription-expired',
    ($expired['failure_layer'] ?? '') === 'factor'
        && ($expired['reason_code'] ?? '') === 'SUBSCRIPTION_EXPIRED'
        && ($expired['factor']['reason_code'] ?? '') === 'SUBSCRIPTION_EXPIRED'
        && strpos((string) ($expiredCopy['title'] ?? ''), 'expired') !== false,
    (string) ($expiredCopy['title'] ?? '')
);

$suspended = haDecision(true, false, 'MEMBERSHIP_REQUIRED', array('allowed' => false));
ha(
    $rows,
    'membership-suspended-keeps-factor-code',
    ($suspended['reason_code'] ?? '') === 'MEMBERSHIP_SUSPENDED'
        && ($suspended['factor']['reason_code'] ?? '') === 'MEMBERSHIP_REQUIRED'
        && ($suspended['failure_layer'] ?? '') === 'factor',
    (string) ($suspended['factor']['reason_code'] ?? '')
);

$loginOff = haDecision(true, true, 'ACCESS_GRANTED', array(
    'allowed' => false,
    'user_found' => true,
    'user_type' => 'employee',
    'user_status' => 'active',
    'can_login' => false,
));
$loginCopy = HrmsAccessDecision::presentation($loginOff['reason_code']);
ha(
    $rows,
    'can-login-disabled',
    ($loginOff['failure_layer'] ?? '') === 'hrms'
        && ($loginOff['reason_code'] ?? '') === 'HRMS_LOGIN_DISABLED'
        && ($loginOff['factor']['allowed'] ?? false) === true
        && ($loginOff['factor']['reason_code'] ?? '') === 'ACCESS_GRANTED'
        && ($loginCopy['title'] ?? '') === 'Your HRMS login has been disabled',
    (string) ($loginOff['reason_code'] ?? '')
);

$unlinked = haDecision(true, true, 'ACCESS_GRANTED', array(
    'allowed' => false,
    'user_found' => false,
    'user_type' => 'employee',
));
$unlinkedCopy = HrmsAccessDecision::presentation($unlinked['reason_code']);
ha(
    $rows,
    'employee-not-linked',
    ($unlinked['reason_code'] ?? '') === 'HRMS_EMPLOYEE_NOT_LINKED'
        && ($unlinked['factor']['reason_code'] ?? '') === 'ACCESS_GRANTED'
        && ($unlinkedCopy['title'] ?? '') === "Your HRMS account isn't set up yet",
    (string) ($unlinked['reason_code'] ?? '')
);

$inactive = haDecision(true, true, 'ACCESS_GRANTED', array(
    'allowed' => false,
    'user_found' => true,
    'user_type' => 'employee',
    'user_status' => 'inactive',
    'can_login' => true,
));
ha(
    $rows,
    'employee-inactive',
    ($inactive['failure_layer'] ?? '') === 'hrms' && ($inactive['reason_code'] ?? '') === 'HRMS_EMPLOYEE_INACTIVE',
    (string) ($inactive['reason_code'] ?? '')
);

$role = haDecision(true, true, 'ACCESS_GRANTED', array(
    'allowed' => false,
    'stage' => 'permission',
    'user_found' => true,
    'user_type' => 'employee',
    'user_status' => 'active',
    'can_login' => true,
));
$roleCopy = HrmsAccessDecision::presentation($role['reason_code']);
ha(
    $rows,
    'page-permission',
    ($role['reason_code'] ?? '') === 'HRMS_ROLE_RESTRICTED'
        && ($role['factor']['allowed'] ?? false) === true
        && strpos((string) ($roleCopy['title'] ?? ''), 'HRMS page') !== false,
    (string) ($roleCopy['title'] ?? '')
);

$session = haDecision(false, true, 'ACCESS_GRANTED', array('allowed' => true, 'session_cookie' => true, 'user_found' => true, 'can_login' => true));
$sessionCopy = HrmsAccessDecision::presentation($session['reason_code']);
ha(
    $rows,
    'session-expired',
    ($session['failure_layer'] ?? '') === 'authentication'
        && ($session['reason_code'] ?? '') === 'SESSION_EXPIRED'
        && ($session['local']['reason_code'] ?? '') === 'NOT_REACHED'
        && ($sessionCopy['action_label'] ?? '') === 'Sign In',
    (string) ($session['reason_code'] ?? '')
);

$signIn = haDecision(false, false, 'AUTHENTICATION_REQUIRED', array('allowed' => false));
ha(
    $rows,
    'authentication-required',
    ($signIn['reason_code'] ?? '') === 'AUTHENTICATION_REQUIRED' && ($signIn['failure_layer'] ?? '') === 'authentication',
    (string) ($signIn['reason_code'] ?? '')
);

$down = haDecision(true, false, 'FACTOR_UNAVAILABLE', array('allowed' => false));
$downCopy = HrmsAccessDecision::presentation($down['reason_code']);
ha(
    $rows,
    'factor-unavailable',
    empty($down['allowed'])
        && ($down['failure_layer'] ?? '') === 'system'
        && ($down['reason_code'] ?? '') === 'AUTHORIZATION_SERVICE_UNAVAILABLE'
        && ($downCopy['action_label'] ?? '') === 'Try Again'
        && strpos((string) ($downCopy['title'] ?? ''), 'company') === false,
    (string) ($downCopy['title'] ?? '')
);

ha(
    $rows,
    'legacy-owner-provision-is-not-employee-block',
    HrmsAccessDecision::localLoginAllowed(array(
        'hrms_user_id' => 1,
        'user_type' => 'system',
        'status' => 'active',
        'can_login' => 0,
    )) === true
        && HrmsAccessDecision::localLoginAllowed(array(
            'hrms_user_id' => 2,
            'user_type' => 'brand_admin',
            'status' => 'active',
            'can_login' => 0,
        )) === false
        && HrmsAccessDecision::localLoginAllowed(array(
            'hrms_user_id' => 3,
            'user_type' => 'system',
            'status' => 'blocked',
            'can_login' => 0,
        )) === false,
    'system default allowed; admin can_login 0 and blocked status denied'
);

$localDb = haDecision(true, true, 'ACCESS_GRANTED', array(
    'allowed' => false,
    'stage' => 'lookup_failed',
    'user_found' => false,
));
ha(
    $rows,
    'hrms-db-unavailable',
    ($localDb['failure_layer'] ?? '') === 'hrms'
        && ($localDb['reason_code'] ?? '') === 'HRMS_AUTHORIZATION_ERROR'
        && ($localDb['factor']['reason_code'] ?? '') === 'ACCESS_GRANTED'
        && ($localDb['reason_code'] ?? '') !== 'BRAND_ACCESS_DENIED',
    (string) ($localDb['reason_code'] ?? '')
);

$unknown = haDecision(true, false, 'FACTOR_ACCOUNT_INVALID', array('allowed' => false));
$unknownCopy = HrmsAccessDecision::presentation($unknown['reason_code']);
ha(
    $rows,
    'unknown-factor-not-labeled-hr',
    ($unknown['failure_layer'] ?? '') === 'factor'
        && ($unknown['reason_code'] ?? '') === 'FACTOR_ACCOUNT_INVALID'
        && strpos((string) ($unknownCopy['title'] ?? ''), 'HRMS login') === false
        && strpos((string) ($unknownCopy['description'] ?? ''), 'not an HRMS employee restriction') !== false,
    (string) ($unknownCopy['title'] ?? '')
);

$hrms = \Config\HRMS_Database::connect();
$factor = \Config\Database::connect();
$employeeRow = $hrms->query("SELECT id, user_type, status, can_login FROM hrms_users WHERE factor_user_id = 280 AND brand_id = 'BR26W3Z5V8AD' ORDER BY id ASC LIMIT 1")->fetch_assoc();
$employeeId = (int) ($employeeRow['id'] ?? 0);
$modulesBefore = '';
$modulesAfter = '';
$beforeAccess = $factor->query("SELECT module_access FROM access WHERE user_id = 280 AND brand_id = 'BR26W3Z5V8AD' LIMIT 1")->getRowArray();
$modulesBefore = (string) ($beforeAccess['module_access'] ?? '');
if ($employeeId > 0) {
    $original = (int) ($employeeRow['can_login'] ?? 0);
    $blockedOk = false;
    try {
        $hrms->query('UPDATE hrms_users SET can_login = 0 WHERE id = ' . $employeeId);
        $blocked = $hrms->query('SELECT user_type, status, can_login FROM hrms_users WHERE id = ' . $employeeId)->fetch_assoc();
        $blockedDecision = haDecision(true, true, 'ACCESS_GRANTED', array(
            'allowed' => (string) ($blocked['status'] ?? '') === 'active'
                && ((string) ($blocked['user_type'] ?? '') === 'employee' ? (int) ($blocked['can_login'] ?? 0) === 1 : true),
            'user_found' => true,
            'user_type' => (string) ($blocked['user_type'] ?? 'employee'),
            'user_status' => (string) ($blocked['status'] ?? ''),
            'can_login' => (int) ($blocked['can_login'] ?? 0) === 1,
        ));
        $blockedOk = ($blockedDecision['reason_code'] ?? '') === 'HRMS_LOGIN_DISABLED';
    } finally {
        $hrms->query('UPDATE hrms_users SET can_login = ' . $original . ' WHERE id = ' . $employeeId);
    }
    $back = $hrms->query('SELECT can_login FROM hrms_users WHERE id = ' . $employeeId)->fetch_assoc();
    ha(
        $rows,
        'live-employee-can-login-block',
        !empty($blockedOk) && (int) ($back['can_login'] ?? -1) === $original,
        'restored=' . (int) ($back['can_login'] ?? -1)
    );
} else {
    ha($rows, 'live-employee-can-login-block', false, 'employee factor 280 not found');
}
$afterAccess = $factor->query("SELECT module_access FROM access WHERE user_id = 280 AND brand_id = 'BR26W3Z5V8AD' LIMIT 1")->getRowArray();
$modulesAfter = (string) ($afterAccess['module_access'] ?? '');
ha(
    $rows,
    'local-block-does-not-change-other-modules',
    $modulesBefore !== '' && $modulesBefore === $modulesAfter && strpos($modulesAfter, 'hrms') !== false,
    $modulesAfter
);

$erpUsers = $hrms->query("SELECT COUNT(*) AS c FROM information_schema.TABLES WHERE TABLE_SCHEMA = 'erp_db' AND TABLE_NAME IN ('erp_users','erp_user_module_access')")->fetch_assoc();
ha($rows, 'no-erp-identity-requirement', (int) ($erpUsers['c'] ?? 1) === 0, 'tables=' . (int) ($erpUsers['c'] ?? -1));

$html = view('Hrms/pages/access_denied', array(
    'presentation' => $loginCopy,
    'reference' => 'HA-example',
    'show_companies' => false,
    'sign_in_url' => '/index.php/signin',
    'home_url' => '/index.php/',
    'retry_url' => '/index.php/hrms/admin',
    'companies_url' => '/index.php/hrms/admin/companies',
));
ha(
    $rows,
    'denial-page-is-specific',
    strpos($html, 'Your HRMS login has been disabled') !== false
        && strpos($html, 'HA-example') !== false
        && strpos($html, 'HRMS access denied') === false
        && strpos($html, '/index.php/') !== false,
    'bytes=' . strlen($html)
);

$brandHtml = view('Hrms/pages/access_denied', array(
    'presentation' => $brandCopy,
    'reference' => 'HA-brand',
    'show_companies' => false,
    'sign_in_url' => '/index.php/signin',
    'home_url' => '/index.php/',
    'retry_url' => '/index.php/hrms/admin',
    'companies_url' => '/index.php/hrms/admin/companies',
));
ha(
    $rows,
    'change-company-hidden-without-route-target',
    strpos($brandHtml, 'Change Company') === false && strpos($brandHtml, 'Back to E-Factor') !== false,
    'hidden'
);

$failed = 0;
foreach ($rows as $row) {
    if ($row['status'] !== 'PASS') {
        $failed++;
    }
}
echo 'TOTAL ' . count($rows) . ' FAIL ' . $failed . PHP_EOL;
exit($failed > 0 ? 1 : 0);
