<?php
/** Employee Master V1 Remediation Phase 1 synthetic/static checks. PHP 7.4 compatible. */
$root = dirname(__DIR__, 2);
require_once $root . '/system/Config/DotEnv.php';
(new CodeIgniter\Config\DotEnv($root))->load();
if (!class_exists('CodeIgniter\\Controller')) {
    eval('namespace CodeIgniter; class Controller {}');
}

spl_autoload_register(function ($class) use ($root) {
    foreach (array('App\\' => '/app/', 'Config\\' => '/app/Config/', 'Api\\' => '/API/') as $prefix => $path) {
        if (strpos($class, $prefix) !== 0) {
            continue;
        }
        $file = $root . $path . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) {
            require_once $file;
        }
    }
});

$testLogs = array();
function log_message($level, $message) { $GLOBALS['testLogs'][] = array('level' => $level, 'message' => $message); }
function site_url($path = '') { return 'http://localhost/index.php/' . ltrim($path, '/'); }
function base_url($path = '') { return 'http://localhost/' . ltrim($path, '/'); }
function esc($value, $context = 'html') { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function phase1_render($file, array $data) { extract($data); ob_start(); try { include $file; return (string) ob_get_contents(); } finally { ob_end_clean(); } }
function phase1_hidden($object, $method, array $args = array()) { $r = new ReflectionMethod($object, $method); $r->setAccessible(true); return $r->invokeArgs($object, $args); }

$results = array();
$counts = array('PASS' => 0, 'FAIL' => 0, 'NOT_RUN' => 0);
$record = function ($id, $pass, $detail) use (&$results, &$counts) {
    $status = $pass === null ? 'NOT_RUN' : ($pass ? 'PASS' : 'FAIL');
    $counts[$status]++;
    $results[] = array('id' => $id, 'status' => $status, 'detail' => $detail);
};

$view = $root . '/app/Views/Hrms/pages/employees/details.php';
$sentinelEmployee = array(
    'id' => 900001,
    'display_name' => 'Phase One Employee',
    'employee_code' => 'P1-EMP',
    'work_email' => 'phase1.employee@example.test',
    'status' => 'active',
    'factor_user_id' => 812345,
    'external_user_id' => 823456,
    'external_email' => 'PHASE1_IDENTITY_SECRET@example.test',
    'factor_verified_at' => '2026-09-11 10:00:00',
    'identity_status' => 'verified',
    'can_login' => 1,
    'last_login_at' => '2026-09-11 09:00:00',
    'role_names' => array('PHASE1_ACCESS_SECRET'),
);

$restrictedHtml = phase1_render($view, array(
    'employeeDetails' => $sentinelEmployee,
    'bankAccountsSnapshot' => array(array('bank_name' => 'PHASE1_BANK_SECRET')),
    'documentsSnapshot' => array(array('document_type_name' => 'PHASE1_DOCUMENT_SECRET', 'files' => array(array('file_url' => 'files/users/812345/hrms/employee-master/employment-documents/secret.pdf')))),
    'auditSnapshot' => array(array('action_key' => 'PHASE1_ACTIVITY_SECRET', 'module_key' => 'employees', 'created_at' => '2026-09-11 10:00:00')),
    'employeeProfilePermissions' => array(
        'can_view_identity_status' => false,
        'can_view_identity' => false,
        'can_view_access' => false,
        'can_view_audit' => false,
        'can_view_bank' => false,
        'can_view_documents' => false,
    ),
    'canAccessDirectory' => false,
    'isOwnProfile' => false,
    'factorIdentityLinked' => true,
));
$record('VIEW_RESTRICTED_REDACTION',
    strpos($restrictedHtml, 'PHASE1_IDENTITY_SECRET') === false
    && strpos($restrictedHtml, 'PHASE1_ACCESS_SECRET') === false
    && strpos($restrictedHtml, 'PHASE1_ACTIVITY_SECRET') === false
    && strpos($restrictedHtml, 'PHASE1_BANK_SECRET') === false
    && strpos($restrictedHtml, 'PHASE1_DOCUMENT_SECRET') === false,
    'Denied identity, access, activity, bank, and document sentinels are absent from rendered HTML.');
$record('VIEW_RESTRICTED_STATES',
    strpos($restrictedHtml, 'Identity information is restricted') !== false
    && strpos($restrictedHtml, 'Access information is restricted') !== false
    && strpos($restrictedHtml, 'Activity is restricted') !== false
    && strpos($restrictedHtml, 'Bank details are restricted') !== false
    && strpos($restrictedHtml, 'Documents are restricted') !== false,
    'Each denied section renders a clean restricted state.');

$ownPermissions = array(
    'can_view_identity_status' => true,
    'can_view_identity' => false,
    'can_view_access' => true,
    'can_view_audit' => false,
    'can_view_bank' => true,
    'can_change_bank' => true,
    'can_manage_factor_assets' => false,
    'can_view_documents' => true,
    'can_upload_documents' => true,
);
$ownHtml = phase1_render($view, array(
    'employeeDetails' => $sentinelEmployee,
    'employeeProfilePermissions' => $ownPermissions,
    'canAccessDirectory' => false,
    'isOwnProfile' => true,
    'factorIdentityLinked' => true,
    'selfBankSaveUrl' => 'http://localhost/index.php/hrms/admin/employees/my-profile/bank-accounts/save',
    'selfDocumentSaveUrl' => 'http://localhost/index.php/hrms/admin/employees/my-profile/documents/save',
));
$record('SELF_PROFILE_NO_DIRECTORY', strpos($ownHtml, 'data-er-action="directory"') === false, 'Own profile without directory.view has no Directory control in the DOM.');
$record('SELF_PROFILE_ALLOWED_DATA',
    strpos($ownHtml, 'Phase One Employee') !== false
    && strpos($ownHtml, 'Login Enabled') !== false
    && strpos($ownHtml, '812345') === false,
    'Own basic/access state remains available while raw Factor identity ID is withheld.');

$hrHtml = phase1_render($view, array(
    'employeeDetails' => $sentinelEmployee,
    'employeeProfilePermissions' => array(
        'can_view_identity_status' => true,
        'can_view_identity' => true,
        'can_view_access' => true,
        'can_view_audit' => true,
        'can_view_bank' => true,
        'can_manage_factor_assets' => true,
        'can_view_documents' => true,
    ),
    'canAccessDirectory' => true,
    'isOwnProfile' => false,
    'factorIdentityLinked' => true,
));
$record('HR_RECORD_ACCESS',
    strpos($hrHtml, 'data-er-action="directory"') !== false
    && strpos($hrHtml, '812345') !== false
    && strpos($hrHtml, 'PHASE1_ACCESS_SECRET') !== false,
    'Authorized HR rendering retains Directory navigation and permitted identity/access data.');

$employeeController = (new ReflectionClass(Api\V1\HRMS\HRMSEmployeesApiController::class))->newInstanceWithoutConstructor();
$selfScopeAllowed = phase1_hidden($employeeController, 'canViewEmployeeDetailsRecord', array(array('id' => 1, 'department_id' => 10), array('hrms_user_id' => 1, 'department_id' => 10), 'self'));
$otherScopeDenied = phase1_hidden($employeeController, 'canViewEmployeeDetailsRecord', array(array('id' => 2, 'department_id' => 10), array('hrms_user_id' => 1, 'department_id' => 10), 'self'));
$departmentAllowed = phase1_hidden($employeeController, 'canViewEmployeeDetailsRecord', array(array('id' => 2, 'department_id' => 10), array('hrms_user_id' => 1, 'department_id' => 10), 'department'));
$departmentDenied = phase1_hidden($employeeController, 'canViewEmployeeDetailsRecord', array(array('id' => 2, 'department_id' => 20), array('hrms_user_id' => 1, 'department_id' => 10), 'department'));
$record('RECORD_SCOPE_ENFORCEMENT', $selfScopeAllowed && !$otherScopeDenied && $departmentAllowed && !$departmentDenied, 'Self and department record scope decisions reject other employees outside the resolved scope.');

$redactedRecord = phase1_hidden($employeeController, 'redactEmployeeRecordForPermissions', array($sentinelEmployee, array(
    'can_view_identity' => false,
    'can_view_identity_status' => false,
    'can_view_access' => false,
)));
$record('SERVER_RECORD_REDACTION',
    !array_key_exists('factor_user_id', $redactedRecord)
    && !array_key_exists('external_email', $redactedRecord)
    && !array_key_exists('identity_status', $redactedRecord)
    && !array_key_exists('can_login', $redactedRecord)
    && !array_key_exists('role_names', $redactedRecord),
    'Server payload redaction removes denied identity and access fields.');

$record('DOCUMENT_PATH_OWNERSHIP',
    phase1_hidden($employeeController, 'isEmployeeDocumentStorageKeyAllowed', array('users/812345/hrms/employee-master/employment-documents/doc/file.pdf', 812345))
    && !phase1_hidden($employeeController, 'isEmployeeDocumentStorageKeyAllowed', array('users/999999/hrms/employee-master/employment-documents/doc/file.pdf', 812345))
    && !phase1_hidden($employeeController, 'isEmployeeDocumentStorageKeyAllowed', array('users/812345/hrms/attendance/evidence/file.pdf', 812345))
    && !phase1_hidden($employeeController, 'isEmployeeDocumentStorageKeyAllowed', array('users/812345/hrms/employee-master/employment-documents/../secret.pdf', 812345)),
    'Only the authorized Factor identity Employee Master document path is accepted; cross-user, cross-module, and traversal keys fail.');

$model = (new ReflectionClass(App\Models\HRMS\HRMSEmployeeModel::class))->newInstanceWithoutConstructor();
$rawMetadata = phase1_hidden($model, 'collectFactorDocumentTextDetails', array(array(
    'document_number' => 'DOC-1234567890',
    'aadhaar_number' => '123412341234',
    'account_number' => '009988776655',
    'name_on_document' => 'Phase One Employee',
    'document_fields' => array('nested' => array('passport_number' => 'P1234567', 'nationality' => 'IN')),
)));
$safeMetadata = phase1_hidden($model, 'sanitizeFactorDocumentTextDetails', array($rawMetadata));
$safeJson = json_encode($safeMetadata);
$record('DOCUMENT_METADATA_REDACTION',
    strpos((string) $safeJson, 'DOC-1234567890') === false
    && strpos((string) $safeJson, '123412341234') === false
    && strpos((string) $safeJson, '009988776655') === false
    && strpos((string) $safeJson, 'P1234567') === false
    && strpos((string) $safeJson, 'Phase One Employee') !== false,
    'Full document/account identifiers are removed recursively while non-number metadata is retained.');

$envNames = array('HRMS_BANK_ENCRYPTION_KEY', 'hrms.bankEncryptionKey', 'app.encryptionKey', 'encryption.key', 'CI_ENCRYPTION_KEY');
$savedEnv = array();
foreach ($envNames as $name) { $savedEnv[$name] = getenv($name); putenv($name); }
putenv('HRMS_BANK_ENCRYPTION_KEY=hrms_factor_bank_key_v1_change_in_production');
$blockedCipher = phase1_hidden($model, 'encryptSensitiveValue', array('009988776655'));
putenv('HRMS_BANK_ENCRYPTION_KEY=phase1-test-key-32-bytes-minimum-value');
$secureCipher = phase1_hidden($model, 'encryptSensitiveValue', array('009988776655'));
foreach ($savedEnv as $name => $value) { $value === false ? putenv($name) : putenv($name . '=' . $value); }
$record('BANK_ENCRYPTION_FAIL_CLOSED', $blockedCipher === null, 'Known fallback encryption key is rejected.');
$record('BANK_ENCRYPTION_CONFIGURED', is_string($secureCipher) && strlen($secureCipher) > 16, 'Configured secure key produces a non-plaintext encrypted value.');
$logText = json_encode($testLogs);
$record('BANK_LOG_REDACTION', strpos((string) $logText, '009988776655') === false, 'Encryption diagnostics do not contain the account number.');

$routes = file_get_contents($root . '/app/Config/HRMS_Routes.php');
$controller = file_get_contents($root . '/API/V1/HRMS/HRMSEmployeesApiController.php');
$selfController = file_get_contents($root . '/API/V1/HRMS/HRMSEmployeeSelfServiceApiController.php');
$filesHtaccess = file_get_contents($root . '/files/.htaccess');
$record('DEBUG_ROUTES_REMOVED',
    strpos($routes, "hrms/admin/debug-db'") === false
    && strpos($routes, "hrms/admin/debug-employees'") === false
    && strpos($routes, "hrms/admin/db-test'") === false,
    'Employee/HRMS debug routes are not registered.');
$record('DEBUG_AUTO_ROUTE_DEFENSE',
    substr_count($controller, "ENVIRONMENT !== 'development'") >= 1
    && strpos($controller, 'guardEmployeeDebugEndpoint') !== false,
    'Employee debug controller methods fail closed outside development despite global auto-routing.');
$record('DOCUMENT_AUTH_ROUTES',
    strpos($routes, 'viewEmployeeDocumentFile') !== false
    && strpos($routes, 'viewFactorDocumentFile') !== false
    && strpos($controller, 'can_view_documents') !== false
    && strpos($controller, 'getFactorUserDocumentFile') !== false,
    'Authenticated employee and HR Factor document routes include ownership and permission gates.');
$record('DOCUMENT_RAW_URL_DENY',
    strpos($filesHtaccess, 'employee-master/employment-documents') !== false
    && strpos($filesHtaccess, 'personal_docs') !== false
    && strpos($filesHtaccess, 'RewriteRule ^users/[0-9]+/hrms/') !== false
    && strpos($filesHtaccess, 'RewriteRule ^ - [F') === false,
    'Only Employee Master personal-document paths are denied; the shared files tree is not globally blocked.');
$record('DOCUMENT_RESPONSE_URLS',
    strpos($controller, "['file_url'] = \$secureUrl") !== false
    && strpos($selfController, "['file_url'] = \$secureUrl") !== false,
    'Employee Record, Factor asset, and self-upload responses replace raw file URLs with authenticated routes.');
$record('ACTIVITY_SERVER_GATE',
    strpos($controller, "if (!empty(\$profilePermissions['can_view_audit']))") !== false,
    'Simple Employee Record does not query activity without audit permission.');

$record('PHP_7_4_33_RUNTIME', PHP_VERSION === '7.4.33' ? true : null, PHP_VERSION === '7.4.33' ? 'Executed on PHP 7.4.33.' : ('Exact runtime unavailable; current CLI is ' . PHP_VERSION . '.'));

echo json_encode(array('summary' => $counts, 'results' => $results), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
exit($counts['FAIL'] > 0 ? 1 : 0);
