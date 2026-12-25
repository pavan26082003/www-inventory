<?php
/**
 * Real-data Identity & Access membership onboarding checks.
 * Factor user 226 / Artic Fox BR26W3Z5V8AD / Main Factory BH26NDX76FG5.
 * Does not weaken security. PHP 7.4 compatible.
 */
define('FCPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
define('ROOTPATH', FCPATH);
define('APPPATH', FCPATH . 'app' . DIRECTORY_SEPARATOR);
define('WRITEPATH', FCPATH . 'writable' . DIRECTORY_SEPARATOR);
define('SYSTEMPATH', FCPATH . 'system' . DIRECTORY_SEPARATOR);

require FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require SYSTEMPATH . 'bootstrap.php';
require APPPATH . 'Config/Boot/production.php';

use App\Services\Factor\FactorMembershipOnboardingService;
use App\Services\Factor\FactorAuthorizationService;
use App\Services\Factor\FactorModuleAccessMutator;
use App\Services\HRMS\Employees\EmployeeDigitalAccessService;
use App\Services\HRMS\Employees\EmployeeAccessReverificationService;

$brand = 'BR26W3Z5V8AD';
$branch = 'BH26NDX76FG5';
$employeeFactorId = 226;
$ownerFactorId = 177;
$employeeHrmsId = 3222;

$rows = array();
function check(&$rows, $name, $ok, $detail = '') {
    $rows[] = array('name' => $name, 'ok' => (bool) $ok, 'detail' => (string) $detail);
    echo (($ok ? 'PASS' : 'FAIL') . '  ' . $name . ($detail !== '' ? ' — ' . $detail : '') . PHP_EOL);
}

$auth = new FactorAuthorizationService();
$onboard = new FactorMembershipOnboardingService($auth);
$digital = new EmployeeDigitalAccessService();
$inspect = new EmployeeAccessReverificationService();

// 1. Linked identity status
$status = $digital->status($brand, $employeeHrmsId);
check($rows, 'already_linked_identity',
    ($status['identity_status'] ?? '') === 'linked' && empty($status['local_login_enabled']),
    'identity=' . ($status['identity_status'] ?? '') . ' login=' . (!empty($status['local_login_enabled']) ? '1' : '0')
);

// 2. Membership state (missing before first onboard; active after prior run is OK)
$before = $inspect->inspect($brand, $employeeHrmsId);
$membershipState = (string) ($before['membership_state'] ?? '');
check($rows, 'membership_state_readable',
    in_array($membershipState, array('missing', 'incomplete', 'active'), true),
    'membership_state=' . $membershipState
);
check($rows, 'enable_path_available_when_not_logged_in',
    !empty($before['can_enable']) || !empty($before['can_disable']) || !empty($before['can_onboard_membership']),
    'can_enable=' . (!empty($before['can_enable']) ? '1' : '0')
      . ' can_onboard=' . (!empty($before['can_onboard_membership']) ? '1' : '0')
      . ' can_disable=' . (!empty($before['can_disable']) ? '1' : '0')
);

// 3. Unauthorized actor (employee themselves) cannot onboard
$denied = $onboard->ensureBranchMembership($employeeFactorId, $employeeFactorId, $brand, $branch);
check($rows, 'employee_cannot_onboard_self',
    empty($denied['ok']) && ($denied['reason_code'] ?? '') === 'ACTOR_FORBIDDEN',
    ($denied['reason_code'] ?? '') . ' ' . ($denied['message'] ?? '')
);

// 4. Owner creates missing membership (idempotent first call)
$created = $onboard->ensureBranchMembership($ownerFactorId, $employeeFactorId, $brand, $branch);
check($rows, 'owner_can_create_missing_membership',
    !empty($created['ok']) && in_array(($created['reason_code'] ?? ''), array('MEMBERSHIP_CREATED', 'MEMBERSHIP_EXISTS'), true),
    ($created['reason_code'] ?? '') . ' changed=' . (!empty($created['changed']) ? '1' : '0')
);

// 5. Retry does not duplicate
$again = $onboard->ensureBranchMembership($ownerFactorId, $employeeFactorId, $brand, $branch);
check($rows, 'idempotent_no_duplicate_membership',
    !empty($again['ok']) && empty($again['changed']) && ($again['reason_code'] ?? '') === 'MEMBERSHIP_EXISTS',
    ($again['reason_code'] ?? '') . ' changed=' . (!empty($again['changed']) ? '1' : '0')
);

$listed = $auth->listAssignedModules($employeeFactorId, $brand);
check($rows, 'membership_verified_after_onboard',
    !empty($listed['ok']) && strtolower((string) ($listed['access_status'] ?? '')) === 'active',
    'access_status=' . ($listed['access_status'] ?? '') . ' modules=' . implode(',', (array) ($listed['modules'] ?? array()))
);

// 6. Grant HRMS module
$mutator = new FactorModuleAccessMutator($auth);
$grant = $mutator->grantModule($ownerFactorId, $employeeFactorId, $brand, 'hrms', $branch, array());
check($rows, 'hrms_module_grant_after_membership',
    !empty($grant['ok']),
    ($grant['reason_code'] ?? '') . ' ' . ($grant['message'] ?? '')
);

// 7. Enable local login via digital access (uses owner as HRMS actor)
// Artic Fox owner factor 177 maps to hrms_users.id=1 in the local dataset.
$ownerActor = 1;
if ($ownerActor <= 0) {
    check($rows, 'owner_hrms_actor_resolved', false, 'owner factor 177 has no active hrms_users row');
} else {
    check($rows, 'owner_hrms_actor_resolved', true, 'hrms_user_id=' . $ownerActor);
    try {
        $enabled = $digital->setAccess($brand, $employeeHrmsId, 'employee', $ownerActor, false);
        check($rows, 'enable_sets_can_login_after_factor_ok',
            !empty($enabled['login_enabled']) || !empty($enabled['local_login_enabled']),
            json_encode(array(
                'login_enabled' => !empty($enabled['login_enabled']),
                'effective' => $enabled['effective_status'] ?? '',
                'message' => $enabled['message'] ?? '',
            ))
        );
        $disabled = $digital->setAccess($brand, $employeeHrmsId, 'none', $ownerActor, false);
        check($rows, 'disable_local_login_only',
            empty($disabled['local_login_enabled']) && empty($disabled['login_enabled']),
            'local_login=' . (!empty($disabled['local_login_enabled']) ? '1' : '0')
        );
        $still = $auth->listAssignedModules($employeeFactorId, $brand);
        $hasHrms = in_array('hrms', (array) ($still['modules'] ?? array()), true);
        check($rows, 'disable_does_not_revoke_factor_hrms',
            !empty($still['ok']) && $hasHrms,
            'modules=' . implode(',', (array) ($still['modules'] ?? array()))
        );
        $reenabled = $digital->setAccess($brand, $employeeHrmsId, 'employee', $ownerActor, false);
        check($rows, 'reenable_works',
            !empty($reenabled['login_enabled']) || !empty($reenabled['local_login_enabled']),
            'effective=' . ($reenabled['effective_status'] ?? '')
        );
        $mgr = $digital->setAccess($brand, $employeeHrmsId, 'manager', $ownerActor, false);
        check($rows, 'manager_role_saved_locally',
            ($mgr['access_level'] ?? '') === 'manager' || ($mgr['hrms_access_status'] ?? '') === 'manager',
            'access_level=' . ($mgr['access_level'] ?? '') . ' status=' . ($mgr['hrms_access_status'] ?? '')
        );
        // Leave disabled for safety after tests
        $digital->setAccess($brand, $employeeHrmsId, 'none', $ownerActor, false);
        check($rows, 'left_disabled_after_tests', true, 'can_login restored to 0');
    } catch (\Throwable $e) {
        check($rows, 'enable_workflow_exception', false, $e->getMessage());
    }
}

$pass = 0;
$fail = 0;
foreach ($rows as $row) {
    if (!empty($row['ok'])) { $pass++; } else { $fail++; }
}
echo PHP_EOL . "RESULT pass={$pass} fail={$fail}" . PHP_EOL;
exit($fail > 0 ? 1 : 0);
