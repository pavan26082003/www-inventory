<?php
/** Employee Master V1 audit. No HTTP, email, fixtures, DDL or persistent writes. PHP 7.4. */
$root = dirname(__DIR__, 2);
require_once $root . '/system/Config/DotEnv.php';
(new CodeIgniter\Config\DotEnv($root))->load();
spl_autoload_register(function ($class) use ($root) {
    foreach (array('App\\' => '/app/', 'Config\\' => '/app/Config/') as $prefix => $path) {
        if (strpos($class, $prefix) === 0) {
            $file = $root . $path . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($file)) { require_once $file; }
        }
    }
});
$auditLogs = array();
function log_message($level, $message) { $GLOBALS['auditLogs'][] = array('level' => $level, 'message' => $message); }
function auditCall($callback) {
    try { return array('status' => 'PASS', 'result' => $callback()); }
    catch (Throwable $e) { return array('status' => 'FAIL', 'exception' => get_class($e), 'message' => $e->getMessage()); }
}
function invokeHidden($object, $method, array $args = array()) {
    $r = new ReflectionMethod($object, $method); $r->setAccessible(true); return $r->invokeArgs($object, $args);
}
function fingerprintTables($db, array $tables) {
    $out = array();
    foreach ($tables as $table) {
        $result = $db->query('SELECT * FROM `' . $table . '`');
        $digests = array();
        while ($row = $result->fetch_assoc()) { ksort($row); $digests[] = hash('sha256', json_encode($row)); }
        sort($digests);
        $out[$table] = array('rows' => count($digests), 'sha256' => hash('sha256', implode('', $digests)));
    }
    return $out;
}
$connections = array();
$out = array('php' => PHP_VERSION, 'mode' => 'loopback-only; read-only transactions; no HTTP/SMTP', 'checks' => array());
try {
    foreach (array('HRMS' => 'Config\\HRMS_Database', 'ERP' => 'Config\\ERP_Database') as $prefix => $class) {
        $reflection = new ReflectionClass($class);
        $host = getenv($prefix . '_DB_HOST');
        $host = $host === false || trim($host) === '' ? $reflection->getConstant('DEFAULT_HOST') : trim($host);
        if (!in_array($host, array('127.0.0.1', 'localhost', '::1'), true)) { throw new RuntimeException('Only local databases permitted.'); }
        $db = $class::connect();
        if (!$db->query('SET SESSION TRANSACTION READ ONLY') || !$db->query('START TRANSACTION READ ONLY')) {
            throw new RuntimeException('Read-only transaction not established.');
        }
        $connections[$prefix] = $db;
    }
    $db = $connections['HRMS'];
    $out['mysql'] = $db->server_info;
    $factorMetadata = $db->query("SELECT TABLE_SCHEMA,TABLE_NAME FROM information_schema.TABLES WHERE TABLE_NAME IN ('user_documents','user_document_files','user_document_types','user_bank_accounts','user_bank_account_purposes','user_asset_verification_logs') ORDER BY TABLE_SCHEMA,TABLE_NAME");
    while ($meta = $factorMetadata->fetch_assoc()) {
        $qualified = '`' . str_replace('`', '``', $meta['TABLE_SCHEMA']) . '`.`' . str_replace('`', '``', $meta['TABLE_NAME']) . '`';
        $cols = array(); $colResult = $db->query('SHOW COLUMNS FROM ' . $qualified);
        while ($col = $colResult->fetch_assoc()) { $cols[$col['Field']] = $col['Type']; }
        $out['factor_schema'][$meta['TABLE_SCHEMA'] . '.' . $meta['TABLE_NAME']] = array('rows' => (int) $db->query('SELECT COUNT(*) c FROM ' . $qualified)->fetch_assoc()['c'], 'columns' => $cols);
    }
    $tables = array('hrms_users', 'hrms_branches', 'hrms_departments', 'hrms_designations', 'hrms_org_units', 'hrms_positions', 'hrms_position_seats', 'hrms_employee_position_assignments', 'hrms_employee_job_assignments', 'hrms_headcount_plans', 'hrms_employee_attendance_profiles', 'hrms_audit_logs');
    $existing = array();
    foreach ($tables as $table) {
        $r = $db->query("SHOW TABLES LIKE '" . $db->real_escape_string($table) . "'");
        if (!$r || !$r->num_rows) { $out['schema'][$table] = array('missing' => true); continue; }
        $existing[] = $table;
        $r = $db->query('SHOW COLUMNS FROM `' . $table . '`');
        $cols = array(); while ($row = $r->fetch_assoc()) { $cols[$row['Field']] = $row['Type']; }
        $r = $db->query('SHOW INDEX FROM `' . $table . '`');
        $indexes = array(); while ($row = $r->fetch_assoc()) { $indexes[$row['Key_name']]['unique'] = !(int) $row['Non_unique']; $indexes[$row['Key_name']]['columns'][] = $row['Column_name']; }
        $out['schema'][$table] = array('columns' => $cols, 'indexes' => $indexes);
    }
    $before = fingerprintTables($db, $existing);
    $out['baseline'] = $before;
    $invariants = array(
        'duplicate_factor_links' => 'SELECT COUNT(*) c FROM (SELECT factor_user_id FROM hrms_users WHERE factor_user_id > 0 GROUP BY factor_user_id HAVING COUNT(*) > 1) x',
        'employees_missing_factor' => "SELECT COUNT(*) c FROM hrms_users WHERE user_type='employee' AND status='active' AND COALESCE(factor_user_id,0)=0",
        'duplicate_active_primary' => "SELECT COUNT(*) c FROM (SELECT brand_id,employee_id FROM hrms_employee_position_assignments WHERE status='active' AND is_primary=1 GROUP BY brand_id,employee_id HAVING COUNT(*)>1) x",
        'duplicate_seat_occupant' => "SELECT COUNT(*) c FROM (SELECT brand_id,seat_id FROM hrms_employee_position_assignments WHERE status='active' AND is_primary=1 GROUP BY brand_id,seat_id HAVING COUNT(*)>1) x",
        'org_invalid_parent' => 'SELECT COUNT(*) c FROM hrms_org_units o LEFT JOIN hrms_org_units p ON p.id=o.parent_id AND p.brand_id=o.brand_id WHERE o.parent_id>0 AND p.id IS NULL',
        'department_branch_mismatch' => 'SELECT COUNT(*) c FROM hrms_users u JOIN hrms_departments d ON d.id=u.department_id WHERE d.brand_id<>u.brand_id OR (d.branch_id>0 AND u.branch_id<>d.branch_id)',
        'designation_department_mismatch' => 'SELECT COUNT(*) c FROM hrms_users u JOIN hrms_designations d ON d.id=u.designation_id WHERE d.brand_id<>u.brand_id OR (d.department_id>0 AND u.department_id<>d.department_id)',
        'position_core_designation_conflict' => "SELECT COUNT(*) c FROM hrms_employee_position_assignments a JOIN hrms_users u ON u.id=a.employee_id JOIN hrms_positions p ON p.id=a.position_id WHERE a.status='active' AND a.is_primary=1 AND COALESCE(u.designation_id,0)<>COALESCE(p.designation_id,0)",
        'job_core_assignment_conflict' => "SELECT COUNT(*) c FROM hrms_employee_job_assignments a JOIN hrms_users u ON u.id=a.user_id WHERE a.status='active' AND (COALESCE(a.branch_id,0)<>COALESCE(u.branch_id,0) OR COALESCE(a.department_id,0)<>COALESCE(u.department_id,0) OR COALESCE(a.designation_id,0)<>COALESCE(u.designation_id,0))"
    );
    foreach ($invariants as $name => $sql) { $out['invariants'][$name] = auditCall(function () use ($db, $sql) { return (int) $db->query($sql)->fetch_assoc()['c']; }); }
    $parents = array(); $r = $db->query('SELECT id,parent_id FROM hrms_org_units');
    while ($row = $r->fetch_assoc()) { $parents[(int) $row['id']] = (int) $row['parent_id']; }
    $cyclic = 0;
    foreach ($parents as $id => $parent) { $seen = array($id => true); while ($parent > 0 && isset($parents[$parent])) { if (isset($seen[$parent])) { $cyclic++; break; } $seen[$parent] = true; $parent = $parents[$parent]; } }
    $out['invariants']['org_nodes_with_cycle_in_ancestry'] = array('result' => $cyclic);
    $brandRows = $db->query("SELECT DISTINCT brand_id FROM hrms_users WHERE user_type='employee' ORDER BY brand_id");
    $brands = array(); while ($row = $brandRows->fetch_assoc()) { $brands[] = (int) $row['brand_id']; }
    $employees = new App\Models\HRMS\HRMSEmployeeModel();
    $directory = new App\Models\HRMS\HRMSEmployeeDirectoryModel();
    $recordModel = new App\Models\HRMS\HRMSEmployeeRecordModel();
    foreach ($brands as $brand) {
        $out['checks']['directory_' . $brand] = auditCall(function () use ($directory, $brand) { $p = $directory->getDirectoryPageData($brand); return array('rows' => count($p['employees']), 'total' => $p['totalEmployees'], 'summary' => $p['summary'], 'model' => 'HRMSEmployeeDirectoryModel'); });
        $out['checks']['legacy_search_no_results_' . $brand] = auditCall(function () use ($employees, $brand) { return count($employees->getEmployeesForList($brand, array('search' => 'EMV1_NO_MATCH_93fcad.invalid'))); });
        $out['checks']['setup_' . $brand] = auditCall(function () use ($brand) { $p = (new App\Models\HRMS\HRMSEmployeeSetupModel())->getSetupPageData($brand); return array('keys' => array_keys($p), 'summary' => $p['summary'], 'warnings' => $p['configuration_warnings'] ?? array()); });
        $out['checks']['movements_' . $brand] = auditCall(function () use ($brand) { $p = (new App\Services\HRMS\Employees\SimpleEmployeeMovementService())->getWorkspaceData($brand); return array('employees' => count($p['employees']), 'history' => count($p['history']), 'capabilities' => $p['capabilities']); });
        $out['checks']['capacity_' . $brand] = auditCall(function () use ($brand) { return (new App\Services\HRMS\Recruitment\WorkforcePlanningService())->getWorkforceCoverage($brand)['summary']; });
        $idRow = $db->query("SELECT id FROM hrms_users WHERE user_type='employee' AND brand_id=" . $brand . ' ORDER BY id LIMIT 1')->fetch_assoc();
        if ($idRow) {
            $id = (int) $idRow['id'];
            $out['checks']['record_' . $brand] = auditCall(function () use ($recordModel, $brand, $id) { $p = $recordModel->getEmployeeRecord($brand, $id); return array('found' => !empty($p), 'keys' => array_keys($p)); });
            $out['checks']['record_wrong_brand_' . $brand] = auditCall(function () use ($recordModel, $id) { return empty($recordModel->getEmployeeRecord(2147483647, $id)); });
        }
    }
    $out['cleanup'] = array('fixture_rows_created' => 0, 'fixture_files_created' => 0, 'emails_sent' => 0, 'all_target_fingerprints_equal' => $before === fingerprintTables($db, $existing));
} catch (Throwable $e) { $out['fatal'] = array('class' => get_class($e), 'message' => $e->getMessage()); }
finally { foreach ($connections as $db) { $db->rollback(); } }
$planning = (new ReflectionClass(App\Services\HRMS\Recruitment\WorkforcePlanningService::class))->newInstanceWithoutConstructor();
$row = invokeHidden($planning, 'buildRow', array(array('planned_headcount' => 10), 5, 1, 2, 1, true));
$out['checks']['capacity_example_10_5_1_2_1'] = array('status' => $row['unallocated_hiring_need'] === 1 ? 'PASS' : 'FAIL', 'available' => $row['unallocated_hiring_need']);
$out['checks']['job_buckets'] = $planning->getJobSeatBuckets(array('openings' => 5, 'hired_count' => 1), 1, 2);
class Emv1PlanningExample extends App\Services\HRMS\Recruitment\WorkforcePlanningService {
    public function __construct() {}
    public function getWorkforceCoverage(int $brandId): array { return array('rows' => array($this->buildRow(array('branch_id' => 1, 'department_id' => 1, 'designation_id' => 1, 'employment_type' => 'full_time', 'planned_headcount' => 10), 5, 1, 2, 1, true))); }
}
foreach (array(1, 2) as $vacancies) { $context = (new Emv1PlanningExample())->getWorkforceContextForScope(1, array('branch_id' => 1, 'department_id' => 1, 'designation_id' => 1, 'employment_type' => 'full_time', 'vacancies' => $vacancies)); $out['checks']['request_example_' . $vacancies] = array('within_plan' => $context['within_plan'], 'plan_status' => $context['plan_status'], 'available' => $context['unallocated_hiring_need']); }
$permission = 'App\\Services\\HRMS\\Employees\\EmployeePermissionResolver';
foreach (array('viewer' => array('users.view'), 'creator' => array('users.create'), 'updater' => array('users.update'), 'employee' => array(), 'payroll' => array('payroll.view')) as $persona => $perms) {
    foreach (array('identity.verify', 'factor_assets.manage', 'movements.manage', 'organization.view') as $intent) { $out['permission_intents'][$persona][$intent] = $permission::can($perms, $intent); }
}
$mail = new App\Services\HRMS\Employees\EmployeeInvitationMailService();
$body = invokeHidden($mail, 'htmlBody', array('<EMV1>', 'emv1@example.test'));
$out['checks']['invitation_template'] = array('status' => strpos($body, 'https://efactor.tech/scanme/IoEautoApp.apk') !== false && strpos($body, '&lt;EMV1&gt;') !== false ? 'PASS' : 'FAIL', 'smtp' => 'NOT RUN');
function site_url($path = '') { return 'http://localhost/index.php/' . ltrim($path, '/'); }
function base_url($path = '') { return 'http://localhost/' . ltrim($path, '/'); }
function esc($value, $context = 'html') { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function renderAuditView($file, array $data) { extract($data); ob_start(); try { include $file; return ob_get_contents(); } finally { ob_end_clean(); } }
$renderData = array(
    'employeeDetails' => array('id' => 999999, 'display_name' => 'EMV1 Synthetic', 'factor_user_id' => 989898, 'external_email' => 'restricted-emv1@example.test', 'status' => 'active', 'can_login' => 1, 'role_names' => array('EMV1_RESTRICTED_ROLE')),
    'auditSnapshot' => array(array('action_key' => 'EMV1_RESTRICTED_ACTIVITY', 'module_key' => 'employees', 'created_at' => '2026-09-10 10:00:00')),
    'employeeProfilePermissions' => array('can_view_identity' => false, 'can_view_access' => false, 'can_view_audit' => false, 'can_view_bank' => false, 'can_view_documents' => false),
    'isOwnProfile' => false,
);
$out['checks']['record_restricted_render'] = auditCall(function () use ($root, $renderData) {
    $html = renderAuditView($root . '/app/Views/Hrms/pages/employees/details.php', $renderData);
    return array('identity_email_exposed' => strpos($html, 'restricted-emv1@example.test') !== false, 'role_exposed' => strpos($html, 'EMV1_RESTRICTED_ROLE') !== false, 'activity_exposed' => strpos($html, 'EMV1 RESTRICTED ACTIVITY') !== false, 'html_bytes' => strlen($html));
});
foreach (array('list', 'setup', 'movements') as $viewName) {
    $out['checks']['empty_render_' . $viewName] = auditCall(function () use ($root, $viewName) {
        set_error_handler(function ($severity, $message, $file, $line) { throw new ErrorException($message, 0, $severity, $file, $line); });
        try { return array('html_bytes' => strlen(renderAuditView($root . '/app/Views/Hrms/pages/employees/' . $viewName . '.php', array()))); }
        finally { restore_error_handler(); }
    });
}
$unconnectedEmployee = (new ReflectionClass(App\Models\HRMS\HRMSEmployeeModel::class))->newInstanceWithoutConstructor();
foreach (array('active' => array('id' => 1, 'status' => 'active'), 'inactive' => array('id' => 1, 'status' => 'inactive'), 'disabled' => array('id' => 1, 'status' => 'active', 'disable_login' => 1), 'deleted' => array('id' => 1, 'status' => 'active', 'deleted' => 1)) as $case => $user) { $out['identity_usable'][$case] = invokeHidden($unconnectedEmployee, 'isEfactorUserUsable', array($user)); }
foreach (array('equal' => array('2025550123', '2025550123'), 'country_prefix' => array('12025550123', '2025550123'), 'different' => array('2025550123', '2025550124'), 'different_country_same_suffix' => array('12025550123', '912025550123')) as $case => $phones) { $out['phone_comparison'][$case] = invokeHidden($unconnectedEmployee, 'phoneDigitsMatch', $phones); }
class Emv1MemorySession {
    public $data = array();
    public function get($key) { return $this->data[$key] ?? null; }
    public function set($key, $value) { $this->data[$key] = $value; }
    public function remove($key) { unset($this->data[$key]); }
}
$assetClass = new ReflectionClass(App\Services\HRMS\Employees\EmployeeFactorAssetAccessService::class);
$asset = $assetClass->newInstanceWithoutConstructor(); $session = new Emv1MemorySession();
$property = $assetClass->getProperty('session'); $property->setAccessible(true); $property->setValue($asset, $session);
$session->set('hrms_employee_factor_asset_grants', array('expired' => array('expires_at' => time() - 1), 'valid' => array('expires_at' => time() + 900)));
$activeGrants = invokeHidden($asset, 'activeGrants');
$out['grant_checks'] = array('expired_removed' => !isset($activeGrants['expired']), 'valid_retained' => isset($activeGrants['valid']), 'brand_actor_key_distinct' => invokeHidden($asset, 'grantKey', array(1, 1, 1)) !== invokeHidden($asset, 'grantKey', array(2, 1, 1)), 'other_employee_rejected' => !invokeHidden($asset, 'linksPermitCurrentBrand', array(array(array('id' => 2, 'brand_id' => 1)), 1, 1)), 'other_brand_allowed' => invokeHidden($asset, 'linksPermitCurrentBrand', array(array(array('id' => 1, 'brand_id' => 2)), 1, 1)));
$details = invokeHidden($unconnectedEmployee, 'collectFactorDocumentTextDetails', array(array('document_number' => 'EMV1_SYNTHETIC_NUMBER', 'account_number' => 'EMV1_SYNTHETIC_ACCOUNT')));
$out['checks']['document_text_sensitive_fields'] = array('retains_full_document_number' => ($details['document_number'] ?? '') === 'EMV1_SYNTHETIC_NUMBER', 'retains_full_account_number' => ($details['account_number'] ?? '') === 'EMV1_SYNTHETIC_ACCOUNT');
$attendance = (new ReflectionClass(App\Models\HRMS\HRMSSelfAttendanceModel::class))->newInstanceWithoutConstructor();
foreach (array('missing' => array(null, null, null, 150.0), 'out_of_range' => array(91.0, 181.0, 10.0, 150.0), 'inaccurate' => array(17.0, 78.0, 500.0, 150.0), 'valid' => array(17.0, 78.0, 10.0, 150.0)) as $case => $args) { $out['gps_validation'][$case] = invokeHidden($attendance, 'validateLocation', $args); }

class Emv1MemoryBase extends App\Models\HRMS\Employees\EmployeeBaseModel {
    public $writes = array(); public $failAudit = false; public $failBegin = false; public $rollbacks = 0;
    public function __construct() {}
    public function hasTable(string $table): bool { return true; }
    public function queryAll(string $sql, array $params = array()): array { return array(); }
    public function queryOne(string $sql, array $params = array()): array {
        if (strpos($sql, 'FROM hrms_employee_position_assignments') !== false) { return array('position_id' => 10, 'seat_id' => 10); }
        if (strpos($sql, 'FROM hrms_position_seats') !== false) { return array('id' => 20, 'seat_code' => 'EMV1'); }
        if (strpos($sql, 'FROM hrms_positions') !== false) { return array('id' => 20, 'position_name' => 'EMV1', 'designation_id' => 20, 'department_id' => 20, 'branch_id' => 2); }
        if (strpos($sql, 'FROM hrms_designations') !== false) { return array('id' => 20, 'department_id' => 20, 'status' => 'active'); }
        if (strpos($sql, 'FROM hrms_departments') !== false) { return array('id' => 20, 'branch_id' => 2, 'status' => 'active'); }
        if (strpos($sql, 'FROM hrms_employee_job_assignments') !== false) { return array('manager_user_id' => 2); }
        return array('id' => 1, 'brand_id' => 1, 'user_type' => 'employee', 'status' => 'active', 'branch_id' => 1, 'department_id' => 1, 'designation_id' => 1, 'display_name' => 'EMV1');
    }
    public function beginTransaction(): bool { return !$this->failBegin; }
    public function commitTransaction(): bool { return true; }
    public function rollbackTransaction(): bool { $this->rollbacks++; return true; }
    public function executeStatementPublic(string $sql, array $params = array()): bool { $this->writes[] = $sql; return true; }
    public function insertRowPublic(string $table, array $data): int { $this->writes[] = $table; if ($table === 'hrms_audit_logs' && $this->failAudit) { throw new RuntimeException('EMV1_SYNTHETIC_DB_EXCEPTION'); } return 99; }
}
class Emv1MemoryAssignments extends App\Services\HRMS\Employees\EmployeeAssignmentService {
    public $committed = false;
    public function __construct() {}
    public function correctPrimaryAssignment(int $brandId, array $data, int $actorEmployeeId = 0): array { $this->committed = true; return array('success' => true, 'assignment_id' => 99); }
}
foreach (array('promotion', 'position_designation_change', 'manager_change', 'transfer', 'department_change') as $type) {
    $memory = new Emv1MemoryBase(); $assignments = new Emv1MemoryAssignments();
    $service = new App\Services\HRMS\Employees\SimpleEmployeeMovementService($memory, new App\Services\HRMS\Employees\EmployeeIdentityResolver($memory), $assignments);
    $payload = array('effective_date' => date('Y-m-d'), 'reason' => 'EMV1', 'branch_id' => 2, 'department_id' => 20, 'designation_id' => 20, 'position_id' => 20, 'manager_user_id' => 1);
    $result = $service->apply(1, 1, $type, $payload, 9);
    $out['movement_memory'][$type] = array('success' => $result['success'], 'message' => $result['message'], 'writes' => count($memory->writes), 'assignment_service_used' => $assignments->committed);
}
foreach (array('promotion', 'position_designation_change') as $type) {
    $memory = new Emv1MemoryBase(); $memory->failAudit = true; $assignments = new Emv1MemoryAssignments();
    $service = new App\Services\HRMS\Employees\SimpleEmployeeMovementService($memory, new App\Services\HRMS\Employees\EmployeeIdentityResolver($memory), $assignments);
    $result = $service->apply(1, 1, $type, array('reason' => 'EMV1', 'designation_id' => 20, 'position_id' => 20), 9);
    $out['movement_memory'][$type . '_audit_failure'] = array('success' => $result['success'], 'exception_exposed' => strpos($result['message'], 'EMV1_SYNTHETIC_DB_EXCEPTION') !== false, 'rollback_called' => $memory->rollbacks, 'position_committed' => $assignments->committed);
}
$memory = new Emv1MemoryBase(); $memory->failBegin = true;
$service = new App\Services\HRMS\Employees\SimpleEmployeeMovementService($memory, new App\Services\HRMS\Employees\EmployeeIdentityResolver($memory), new Emv1MemoryAssignments());
$result = $service->apply(1, 1, 'promotion', array('reason' => 'EMV1', 'designation_id' => 20), 9);
$out['movement_memory']['begin_failure'] = array('success' => $result['success'], 'writes' => count($memory->writes));
$out['captured_log_count'] = count($auditLogs);
// Messages are retained only for SQL/source diagnostics; never print employee rows or config secrets.
$out['captured_logs'] = $auditLogs;
echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), PHP_EOL;
