<?php
/**
 * Employee Master scoped audit harness.
 *
 * Creates uniquely prefixed Factor/ERP/HRMS personas and removes every row it
 * owns. Product data is read but never normalized or rewritten.
 *
 * Usage:
 *   php tests/employees/run_employee_master_audit.php
 *   php tests/employees/run_employee_master_audit.php --keep-fixtures
 *   php tests/employees/run_employee_master_audit.php --cleanup=path/to/state.json
 *
 * PHP 7.4 compatible.
 */

$root = require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';

use App\Models\HRMS\HRMSEmployeeModel;
use App\Models\HRMS\HRMSSelfAttendanceModel;
use App\Models\HRMS\Employees\EmployeeAssignmentModel;
use App\Models\HRMS\Employees\OrgUnitModel;
use App\Models\HRMS\Employees\PositionModel;
use App\Models\HRMS\Employees\PositionSeatModel;
use App\Services\HRMS\Employees\EmployeeAssignmentService;
use App\Services\HRMS\Employees\EmployeeFactorAssetAccessService;
use App\Services\HRMS\Employees\EmployeePermissionResolver;
use App\Services\HRMS\Employees\OrganizationService;
use App\Services\HRMS\Employees\PositionService;
use Config\ERP_Database;
use Config\HRMS_Database;

final class EmployeeAuditSession
{
    private $values = array();

    public function get($key)
    {
        return $this->values[$key] ?? null;
    }

    public function set($key, $value): void
    {
        $this->values[$key] = $value;
    }

    public function remove($key): void
    {
        unset($this->values[$key]);
    }
}

function em_audit_query(mysqli $db, $sql)
{
    $result = $db->query($sql);
    if ($result === false) {
        throw new RuntimeException($db->error . ' SQL=' . $sql);
    }
    return $result;
}

function em_audit_one(mysqli $db, $sql)
{
    $result = em_audit_query($db, $sql);
    if ($result === true) {
        return array();
    }
    $row = $result->fetch_assoc();
    $result->free();
    return is_array($row) ? $row : array();
}

function em_audit_escape(mysqli $db, $value)
{
    return $db->real_escape_string((string) $value);
}

function em_audit_fixture_code_prefix($prefix)
{
    return 'EMA' . strtoupper(substr(hash('sha256', (string) $prefix), 0, 12)) . '-';
}

function em_audit_record(array &$report, $area, $name, $passed, $detail = array(), $status = '')
{
    if ($status === '') {
        $status = $passed ? 'PASS' : 'FAIL';
    }
    $report['tests'][] = array(
        'area' => (string) $area,
        'name' => (string) $name,
        'status' => $status,
        'detail' => $detail,
    );
    if ($status === 'PASS') {
        $report['pass']++;
    } elseif ($status === 'FAIL') {
        $report['fail']++;
    } else {
        $report['not_tested']++;
    }
    echo '[' . $status . '] ' . $area . ' | ' . $name . PHP_EOL;
}

function em_audit_http($method, $url, $cookieFile, $body = null, array $headers = array())
{
    $ch = curl_init($url);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 6,
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => array_merge(array('Accept: application/json, text/html, */*'), $headers),
        CURLOPT_HEADER => true,
        CURLOPT_TIMEOUT => 60,
    ));
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $error = curl_error($ch);
    curl_close($ch);
    return array(
        'code' => $code,
        'headers' => substr((string) $raw, 0, $headerSize),
        'body' => substr((string) $raw, $headerSize),
        'error' => $error,
    );
}

function em_audit_login($baseUrl, array $persona, $cookieFile)
{
    return em_audit_http(
        'POST',
        rtrim($baseUrl, '/') . '/signin/authenticate',
        $cookieFile,
        http_build_query(array(
            'email' => $persona['email'],
            'password' => $persona['password'],
            'user_type' => 'User',
        )),
        array('Content-Type: application/x-www-form-urlencoded')
    );
}

function em_audit_json(array $response)
{
    $decoded = json_decode((string) ($response['body'] ?? ''), true);
    return is_array($decoded) ? $decoded : array();
}

function em_audit_create_factor_user(mysqli $factor, $prefix, $label, $password)
{
    $email = strtolower($prefix . '-' . $label . '@example.test');
    $phoneSeed = hexdec(substr(hash('sha256', $prefix . $label), 0, 8)) % 1000000000;
    $phone = '9' . str_pad((string) $phoneSeed, 9, '0', STR_PAD_LEFT);
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $first = 'EMAudit';
    $last = ucfirst($label);
    em_audit_query($factor, "INSERT INTO users
        (first_name,last_name,user_type,user_type_1,email,password,status,disable_login,deleted,phone,created_at)
        VALUES ('" . em_audit_escape($factor, $first) . "','" . em_audit_escape($factor, $last) . "','User','staff','"
        . em_audit_escape($factor, $email) . "','" . em_audit_escape($factor, $hash) . "','active',0,0,'"
        . em_audit_escape($factor, $phone) . "',NOW())");
    return array(
        'factor_user_id' => (int) $factor->insert_id,
        'email' => $email,
        'phone' => $phone,
        'password' => $password,
        'label' => $label,
    );
}

function em_audit_create_erp_user(mysqli $erp, array $persona, $brandId, $accessLevel)
{
    $id = (int) $persona['factor_user_id'];
    $email = em_audit_escape($erp, $persona['email']);
    $display = em_audit_escape($erp, 'Employee Master Audit ' . ucfirst($persona['label']));
    $phone = em_audit_escape($erp, $persona['phone']);
    em_audit_query($erp, "INSERT INTO erp_users
        (id,external_user_id,identity_source,external_email,display_name,first_name,last_name,email,phone,user_type,status,last_synced_at,created_at)
        VALUES ({$id},{$id},'efactor','{$email}','{$display}','EMAudit','" . em_audit_escape($erp, ucfirst($persona['label'])) . "','{$email}','{$phone}','employee','active',NOW(),NOW())");
    em_audit_query($erp, "INSERT INTO erp_user_brand_access
        (user_id,brand_id,access_status,is_default,created_at)
        VALUES ({$id}," . (int) $brandId . ",'active',1,NOW())");
    em_audit_query($erp, "INSERT INTO erp_user_module_access
        (user_id,brand_id,module_key,access_status,access_level,created_at)
        VALUES ({$id}," . (int) $brandId . ",'hrms','active','" . em_audit_escape($erp, $accessLevel) . "',NOW())");
}

function em_audit_create_hrms_user(mysqli $hrms, array $persona, $brandId, array $org, $roleKey, array $allows)
{
    $factorId = (int) $persona['factor_user_id'];
    $employeeCode = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $persona['label']), 0, 8)) . '-' . $factorId;
    $display = 'Employee Master Audit ' . ucfirst($persona['label']);
    $branchSql = !empty($org['branch_id']) ? (string) (int) $org['branch_id'] : 'NULL';
    $departmentSql = !empty($org['department_id']) ? (string) (int) $org['department_id'] : 'NULL';
    $designationSql = !empty($org['designation_id']) ? (string) (int) $org['designation_id'] : 'NULL';
    em_audit_query($hrms, "INSERT INTO hrms_users
        (brand_id,branch_id,department_id,designation_id,external_user_id,factor_user_id,external_email,
         employee_code,first_name,last_name,display_name,work_email,mobile,user_type,can_login,joining_date,
         employment_type,employment_stage,main_user_sync_status,main_user_synced_at,factor_verified_at,status,created_at)
        VALUES (" . (int) $brandId . ",{$branchSql},{$departmentSql},{$designationSql},{$factorId},{$factorId},'"
        . em_audit_escape($hrms, $persona['email']) . "','" . em_audit_escape($hrms, $employeeCode)
        . "','EMAudit','" . em_audit_escape($hrms, ucfirst($persona['label'])) . "','" . em_audit_escape($hrms, $display)
        . "','" . em_audit_escape($hrms, $persona['email']) . "','" . em_audit_escape($hrms, $persona['phone'])
        . "','employee',1,CURDATE(),'full_time','confirmed','synced',NOW(),NOW(),'active',NOW())");
    $employeeId = (int) $hrms->insert_id;
    $role = em_audit_one($hrms, "SELECT id FROM hrms_roles WHERE role_key='" . em_audit_escape($hrms, $roleKey) . "' AND status='active' LIMIT 1");
    if (empty($role['id'])) {
        throw new RuntimeException('Required HRMS role is missing: ' . $roleKey);
    }
    em_audit_query($hrms, "INSERT INTO hrms_user_roles
        (brand_id,branch_id,user_id,role_id,is_primary,status,created_at)
        VALUES (" . (int) $brandId . ",{$branchSql},{$employeeId}," . (int) $role['id'] . ",1,'active',NOW())");

    foreach ($allows as $permissionKey) {
        $permission = em_audit_one($hrms, "SELECT id FROM hrms_permissions WHERE permission_key='"
            . em_audit_escape($hrms, $permissionKey) . "' AND status='active' LIMIT 1");
        if (empty($permission['id'])) {
            throw new RuntimeException('Required HRMS permission is missing: ' . $permissionKey);
        }
        em_audit_query($hrms, "INSERT INTO hrms_user_permission_overrides
            (brand_id,user_id,permission_id,allowed,reason,created_at)
            VALUES (" . (int) $brandId . ",{$employeeId}," . (int) $permission['id'] . ",1,'Employee Master audit fixture',NOW())");
    }

    return $employeeId;
}

function em_audit_setup($root, $outDir, $statePath)
{
    $factor = new mysqli('127.0.0.1', 'root', 'mysql', 'factor_db2', 3306);
    $erp = ERP_Database::connect();
    $hrms = HRMS_Database::connect();
    if ($factor->connect_errno) {
        throw new RuntimeException($factor->connect_error);
    }

    $prefix = 'em-audit-' . date('Ymd-His') . '-' . substr(bin2hex(random_bytes(4)), 0, 8);
    $password = 'EmAudit!' . substr(bin2hex(random_bytes(8)), 0, 12);
    $existing = em_audit_one($factor, "SELECT COUNT(*) c FROM users WHERE email LIKE '" . em_audit_escape($factor, $prefix) . "-%'");
    if ((int) ($existing['c'] ?? 0) !== 0) {
        throw new RuntimeException('Fixture prefix already exists; audit aborted.');
    }

    $org1 = array(
        'branch_id' => (int) (em_audit_one($hrms, "SELECT id FROM hrms_branches WHERE brand_id=1 AND status='active' ORDER BY id LIMIT 1")['id'] ?? 0),
        'department_id' => (int) (em_audit_one($hrms, "SELECT id FROM hrms_departments WHERE brand_id=1 AND status='active' ORDER BY id LIMIT 1")['id'] ?? 0),
        'designation_id' => (int) (em_audit_one($hrms, "SELECT id FROM hrms_designations WHERE brand_id=1 AND status='active' ORDER BY id LIMIT 1")['id'] ?? 0),
    );
    if (!$org1['branch_id'] || !$org1['department_id'] || !$org1['designation_id']) {
        throw new RuntimeException('Brand 1 organization references are not ready for disposable personas.');
    }
    $org2 = em_audit_one($hrms, "SELECT COALESCE(NULLIF(d.branch_id,0)," . (int) $org1['branch_id'] . ") branch_id,d.id department_id,g.id designation_id
        FROM hrms_departments d
        JOIN hrms_designations g ON g.brand_id=d.brand_id AND g.department_id=d.id AND g.status='active'
        WHERE d.brand_id=1 AND d.status='active' AND d.id<>" . (int) $org1['department_id'] . "
        ORDER BY d.id,g.id LIMIT 1");
    if (empty($org2['department_id']) || empty($org2['designation_id'])) {
        throw new RuntimeException('A second brand 1 department is required for manager scope fixtures.');
    }

    $personas = array();
    foreach (array('admin', 'manager', 'employee', 'other-dept', 'brand2-decoy', 'draft', 'inactive') as $label) {
        $personas[$label] = em_audit_create_factor_user($factor, $prefix, $label, $password);
    }
    em_audit_query($factor, 'UPDATE users SET status=\'inactive\' WHERE id=' . (int) $personas['inactive']['factor_user_id']);

    em_audit_create_erp_user($erp, $personas['admin'], 1, 'manager');
    em_audit_create_erp_user($erp, $personas['manager'], 1, 'viewer');
    em_audit_create_erp_user($erp, $personas['employee'], 1, 'viewer');
    em_audit_create_erp_user($erp, $personas['other-dept'], 1, 'viewer');
    em_audit_create_erp_user($erp, $personas['brand2-decoy'], 2, 'viewer');

    $personas['admin']['hrms_user_id'] = em_audit_create_hrms_user(
        $hrms,
        $personas['admin'],
        1,
        $org1,
        'employee',
        array('users.view', 'users.create', 'users.update', 'users.delete', 'branches.manage', 'departments.manage', 'designations.manage')
    );
    $personas['manager']['hrms_user_id'] = em_audit_create_hrms_user($hrms, $personas['manager'], 1, $org1, 'manager', array());
    $personas['employee']['hrms_user_id'] = em_audit_create_hrms_user($hrms, $personas['employee'], 1, $org1, 'employee', array());
    $personas['other-dept']['hrms_user_id'] = em_audit_create_hrms_user($hrms, $personas['other-dept'], 1, $org2, 'employee', array());
    $personas['brand2-decoy']['hrms_user_id'] = em_audit_create_hrms_user($hrms, $personas['brand2-decoy'], 2, array(), 'employee', array());

    $employeeId = (int) $personas['employee']['hrms_user_id'];
    $profileCode = strtoupper(str_replace('-', '_', $prefix)) . '_FIELD';
    $config = em_audit_escape($hrms, json_encode(array(
        'live_photo_required' => true,
        'check_in_photo_required' => true,
        'check_out_photo_required' => true,
        'maximum_accuracy_meters' => 100,
    )));
    em_audit_query($hrms, "INSERT INTO hrms_employee_attendance_profiles
        (brand_id,user_id,profile_code,profile_name,profile_type,calculation_mode,config_json,effective_from,status,notes,created_at)
        VALUES (1,{$employeeId},'" . em_audit_escape($hrms, $profileCode) . "','Employee Master Audit Field','field_work','location_evidence','{$config}',CURDATE(),'active','{$prefix}',NOW())");

    $state = array(
        'prefix' => $prefix,
        'fixture_code_prefix' => em_audit_fixture_code_prefix($prefix),
        'created_at' => date('c'),
        'root' => $root,
        'out_dir' => $outDir,
        'state_path' => $statePath,
        'personas' => $personas,
        'cookie_files' => array(),
    );
    file_put_contents($statePath, json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    $factor->close();
    return $state;
}

function em_audit_remove_fixture_tree($root, $factorUserId)
{
    $usersRoot = realpath($root . DIRECTORY_SEPARATOR . 'files' . DIRECTORY_SEPARATOR . 'users');
    $target = $root . DIRECTORY_SEPARATOR . 'files' . DIRECTORY_SEPARATOR . 'users' . DIRECTORY_SEPARATOR . (int) $factorUserId;
    $realTarget = realpath($target);
    if ($usersRoot === false || $realTarget === false || basename($realTarget) !== (string) (int) $factorUserId
        || strpos($realTarget, $usersRoot . DIRECTORY_SEPARATOR) !== 0) {
        return;
    }
    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($realTarget, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($items as $item) {
        if ($item->isDir()) {
            @rmdir($item->getPathname());
        } else {
            @unlink($item->getPathname());
        }
    }
    @rmdir($realTarget);
}

function em_audit_cleanup(array $state)
{
    $factor = new mysqli('127.0.0.1', 'root', 'mysql', 'factor_db2', 3306);
    $erp = ERP_Database::connect();
    $hrms = HRMS_Database::connect();
    $factorIds = array();
    $hrmsIds = array();
    foreach ((array) ($state['personas'] ?? array()) as $persona) {
        if (!empty($persona['factor_user_id'])) {
            $factorIds[] = (int) $persona['factor_user_id'];
        }
        if (!empty($persona['hrms_user_id'])) {
            $hrmsIds[] = (int) $persona['hrms_user_id'];
        }
    }
    $factorIds = array_values(array_unique(array_filter($factorIds)));
    $hrmsIds = array_values(array_unique(array_filter($hrmsIds)));
    $factorList = !empty($factorIds) ? implode(',', $factorIds) : '0';
    $hrmsList = !empty($hrmsIds) ? implode(',', $hrmsIds) : '0';

    $fixtureCodePrefix = (string) ($state['fixture_code_prefix'] ?? em_audit_fixture_code_prefix((string) ($state['prefix'] ?? '')));
    $escapedCodePrefix = em_audit_escape($hrms, $fixtureCodePrefix) . '%';
    foreach (array(
        "DELETE FROM hrms_employee_position_assignments WHERE employee_id IN ({$hrmsList})",
        "DELETE a FROM hrms_employee_position_assignments a JOIN hrms_positions p ON p.id=a.position_id AND p.brand_id=a.brand_id WHERE p.position_code LIKE '{$escapedCodePrefix}'",
        "DELETE s FROM hrms_position_seats s JOIN hrms_positions p ON p.id=s.position_id AND p.brand_id=s.brand_id WHERE p.position_code LIKE '{$escapedCodePrefix}'",
        "DELETE FROM hrms_positions WHERE position_code LIKE '{$escapedCodePrefix}'",
    ) as $sql) {
        em_audit_query($hrms, $sql);
    }
    $fixtureUnits = new OrgUnitModel();
    $fixtureUnits->deleteByCodePrefix(1, $fixtureCodePrefix);
    $fixtureUnits->deleteByCodePrefix(2, $fixtureCodePrefix);

    // Attendance test data first, then Employee persona links.
    foreach (array(
        "DELETE FROM hrms_location_attendance_events WHERE user_id IN ({$hrmsList})",
        "DELETE FROM hrms_attendance_punches WHERE user_id IN ({$hrmsList})",
        "DELETE FROM hrms_daily_attendance WHERE user_id IN ({$hrmsList})",
        "DELETE FROM hrms_employee_attendance_profiles WHERE user_id IN ({$hrmsList})",
        "DELETE FROM hrms_audit_logs WHERE user_id IN ({$hrmsList})",
        "DELETE FROM hrms_user_permission_overrides WHERE user_id IN ({$hrmsList})",
        "DELETE FROM hrms_user_roles WHERE user_id IN ({$hrmsList})",
        "DELETE FROM hrms_users WHERE id IN ({$hrmsList})",
    ) as $sql) {
        em_audit_query($hrms, $sql);
    }

    foreach (array(
        "DELETE FROM erp_user_permission_overrides WHERE user_id IN ({$factorList})",
        "DELETE FROM erp_user_roles WHERE user_id IN ({$factorList})",
        "DELETE FROM erp_user_module_access WHERE user_id IN ({$factorList})",
        "DELETE FROM erp_user_brand_access WHERE user_id IN ({$factorList})",
        "DELETE FROM erp_users WHERE id IN ({$factorList})",
    ) as $sql) {
        em_audit_query($erp, $sql);
    }

    foreach (array(
        "DELETE FROM user_asset_verification_logs WHERE user_id IN ({$factorList})",
        "DELETE p FROM user_bank_account_purposes p JOIN user_bank_accounts b ON b.id=p.bank_account_id WHERE b.user_id IN ({$factorList})",
        "DELETE f FROM user_document_files f JOIN user_documents d ON d.id=f.document_id WHERE d.user_id IN ({$factorList})",
        "DELETE FROM user_documents WHERE user_id IN ({$factorList})",
        "DELETE FROM user_bank_accounts WHERE user_id IN ({$factorList})",
        "DELETE FROM users WHERE id IN ({$factorList})",
    ) as $sql) {
        em_audit_query($factor, $sql);
    }

    foreach ($factorIds as $factorUserId) {
        em_audit_remove_fixture_tree((string) ($state['root'] ?? ''), $factorUserId);
    }
    foreach ((array) ($state['cookie_files'] ?? array()) as $cookieFile) {
        if (is_string($cookieFile) && strpos(realpath(dirname($cookieFile)) ?: '', realpath((string) ($state['out_dir'] ?? '')) ?: '__none__') === 0) {
            @unlink($cookieFile);
        }
    }
    $factor->close();

    $left = array(
        'hrms_users' => (int) (em_audit_one($hrms, "SELECT COUNT(*) c FROM hrms_users WHERE id IN ({$hrmsList})")['c'] ?? -1),
        'erp_users' => (int) (em_audit_one($erp, "SELECT COUNT(*) c FROM erp_users WHERE id IN ({$factorList})")['c'] ?? -1),
    );
    $checkFactor = new mysqli('127.0.0.1', 'root', 'mysql', 'factor_db2', 3306);
    $left['factor_users'] = (int) (em_audit_one($checkFactor, "SELECT COUNT(*) c FROM users WHERE id IN ({$factorList})")['c'] ?? -1);
    $checkFactor->close();
    return $left;
}

function em_audit_snapshot()
{
    $hrms = HRMS_Database::connect();
    $factor = new mysqli('127.0.0.1', 'root', 'mysql', 'factor_db2', 3306);
    if ($factor->connect_errno) {
        throw new RuntimeException($factor->connect_error);
    }
    $snapshot = array(
        'brand_1_active_employees' => (int) (em_audit_one($hrms, "SELECT COUNT(*) c FROM hrms_users WHERE brand_id=1 AND status='active'")['c'] ?? -1),
        'brand_2_active_employees' => (int) (em_audit_one($hrms, "SELECT COUNT(*) c FROM hrms_users WHERE brand_id=2 AND status='active'")['c'] ?? -1),
        'brand_1_active_positions' => (int) (em_audit_one($hrms, "SELECT COUNT(*) c FROM hrms_positions WHERE brand_id=1 AND status='active'")['c'] ?? -1),
        'brand_1_seats' => (int) (em_audit_one($hrms, 'SELECT COUNT(*) c FROM hrms_position_seats WHERE brand_id=1')['c'] ?? -1),
        'brand_1_primary_assignments' => (int) (em_audit_one($hrms, "SELECT COUNT(*) c FROM hrms_employee_position_assignments WHERE brand_id=1 AND status='active' AND is_primary=1")['c'] ?? -1),
        'factor_bank_accounts' => (int) (em_audit_one($factor, 'SELECT COUNT(*) c FROM user_bank_accounts')['c'] ?? -1),
        'factor_documents' => (int) (em_audit_one($factor, 'SELECT COUNT(*) c FROM user_documents')['c'] ?? -1),
        'multiple_primary_assignments' => (int) (em_audit_one($hrms, "SELECT COUNT(*) c FROM (SELECT brand_id,employee_id FROM hrms_employee_position_assignments WHERE status='active' AND is_primary=1 GROUP BY brand_id,employee_id HAVING COUNT(*)>1) x")['c'] ?? -1),
        'multiple_seat_occupants' => (int) (em_audit_one($hrms, "SELECT COUNT(*) c FROM (SELECT brand_id,seat_id FROM hrms_employee_position_assignments WHERE status='active' GROUP BY brand_id,seat_id HAVING COUNT(*)>1) x")['c'] ?? -1),
        'cross_brand_assignments' => (int) (em_audit_one($hrms, 'SELECT COUNT(*) c FROM hrms_employee_position_assignments a JOIN hrms_users u ON u.id=a.employee_id WHERE a.brand_id<>u.brand_id')['c'] ?? -1),
    );
    $factor->close();
    return $snapshot;
}

function em_audit_recovery_state($root, $prefix)
{
    $prefix = trim((string) $prefix);
    if ($prefix === '' || strpos($prefix, 'em-audit-') !== 0) {
        throw new InvalidArgumentException('Recovery prefix must start with em-audit-.');
    }
    $factor = new mysqli('127.0.0.1', 'root', 'mysql', 'factor_db2', 3306);
    $hrms = HRMS_Database::connect();
    $like = em_audit_escape($factor, $prefix) . '%';
    $result = em_audit_query($factor, "SELECT id,email FROM users WHERE email LIKE '{$like}' AND email LIKE '%@example.test' ORDER BY id");
    $personas = array();
    $factorIds = array();
    while ($row = $result->fetch_assoc()) {
        $factorId = (int) ($row['id'] ?? 0);
        if ($factorId <= 0) {
            continue;
        }
        $factorIds[] = $factorId;
        $personas['recovery-' . $factorId] = array('factor_user_id' => $factorId, 'email' => (string) ($row['email'] ?? ''));
    }
    $result->free();
    $factor->close();
    if (empty($factorIds)) {
        throw new RuntimeException('No disposable Factor identities matched the recovery prefix.');
    }
    $factorList = implode(',', $factorIds);
    $hrmsRows = em_audit_query($hrms, "SELECT id,factor_user_id FROM hrms_users WHERE factor_user_id IN ({$factorList})");
    while ($row = $hrmsRows->fetch_assoc()) {
        $key = 'recovery-' . (int) ($row['factor_user_id'] ?? 0);
        if (isset($personas[$key])) {
            $personas[$key]['hrms_user_id'] = (int) ($row['id'] ?? 0);
        }
    }
    $hrmsRows->free();
    return array(
        'prefix' => rtrim($prefix, '-'),
        'fixture_code_prefix' => em_audit_fixture_code_prefix(rtrim($prefix, '-')),
        'root' => $root,
        'out_dir' => $root . '/writable/employee-master-audit',
        'personas' => $personas,
        'cookie_files' => array(),
    );
}

function em_audit_make_png($path)
{
    if (!function_exists('gzcompress')) {
        return false;
    }
    $chunk = static function ($type, $data) {
        return pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
    };
    $width = 200;
    $height = 200;
    $pixel = chr(24) . chr(92) . chr(126);
    $scanline = chr(0) . str_repeat($pixel, $width);
    $raw = str_repeat($scanline, $height);
    $png = "\x89PNG\r\n\x1a\n"
        . $chunk('IHDR', pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0))
        . $chunk('IDAT', gzcompress($raw, 9))
        . $chunk('IEND', '');
    return file_put_contents($path, $png) !== false && is_file($path);
}

function em_audit_run(array &$state, $baseUrl, array &$report)
{
    $hrms = HRMS_Database::connect();
    $factor = new mysqli('127.0.0.1', 'root', 'mysql', 'factor_db2', 3306);
    $prefix = (string) $state['prefix'];
    $admin = $state['personas']['admin'];
    $manager = $state['personas']['manager'];
    $employee = $state['personas']['employee'];
    $otherDepartment = $state['personas']['other-dept'];
    $decoy = $state['personas']['brand2-decoy'];
    $draft = $state['personas']['draft'];
    $inactive = $state['personas']['inactive'];

    em_audit_record($report, 'Permissions', 'viewer_cannot_verify_identity', !EmployeePermissionResolver::can(array('users.view'), 'identity.verify'));
    em_audit_record($report, 'Permissions', 'creator_can_verify_identity', EmployeePermissionResolver::can(array('users.create'), 'identity.verify'));
    em_audit_record($report, 'Permissions', 'updater_can_manage_factor_assets', EmployeePermissionResolver::can(array('users.update'), 'factor_assets.manage'));

    $fakeSession = new EmployeeAuditSession();
    $access = new EmployeeFactorAssetAccessService($hrms, $fakeSession);
    $draftId = (int) $draft['factor_user_id'];
    $adminHrmsId = (int) $admin['hrms_user_id'];
    $grant = $access->grantVerifiedIdentity(1, $adminHrmsId, $draftId, 0);
    $sameActor = $access->authorize(1, $adminHrmsId, $draftId);
    $otherActor = $access->authorize(1, (int) $manager['hrms_user_id'], $draftId);
    $otherBrand = $access->authorize(2, $adminHrmsId, $draftId);
    em_audit_record($report, 'Brand isolation', 'verified_draft_bound_to_actor_and_brand', $grant && !empty($sameActor['allowed']) && empty($otherActor['allowed']) && empty($otherBrand['allowed']), array(
        'same_actor' => $sameActor,
        'other_actor' => $otherActor,
        'other_brand' => $otherBrand,
    ));
    $access->clearGrant(1, $adminHrmsId, $draftId);
    em_audit_record($report, 'Brand isolation', 'verification_grant_clears', empty($access->authorize(1, $adminHrmsId, $draftId)['allowed']));

    $access->grantVerifiedIdentity(1, $adminHrmsId, $draftId, 0);
    $expiredGrants = (array) $fakeSession->get('hrms_employee_factor_asset_grants');
    foreach ($expiredGrants as $grantKey => $expiredGrant) {
        $expiredGrants[$grantKey]['expires_at'] = time() - 1;
    }
    $fakeSession->set('hrms_employee_factor_asset_grants', $expiredGrants);
    em_audit_record($report, 'Brand isolation', 'verification_grant_expires', empty($access->authorize(1, $adminHrmsId, $draftId)['allowed']));

    $cross = $access->authorize(1, $adminHrmsId, (int) $decoy['factor_user_id']);
    $sameBrand2 = $access->authorize(2, (int) $decoy['hrms_user_id'], (int) $decoy['factor_user_id']);
    em_audit_record($report, 'Brand isolation', 'factor_assets_cross_brand_denied', empty($cross['allowed']) && !empty($sameBrand2['allowed']), array('brand1' => $cross, 'brand2' => $sameBrand2));

    $multiPrimary = (int) (em_audit_one($hrms, "SELECT COUNT(*) c FROM (SELECT brand_id,employee_id FROM hrms_employee_position_assignments WHERE status='active' AND is_primary=1 GROUP BY brand_id,employee_id HAVING COUNT(*)>1) x")['c'] ?? -1);
    $seatDup = (int) (em_audit_one($hrms, "SELECT COUNT(*) c FROM (SELECT brand_id,seat_id FROM hrms_employee_position_assignments WHERE status='active' GROUP BY brand_id,seat_id HAVING COUNT(*)>1) x")['c'] ?? -1);
    $crossAssignment = (int) (em_audit_one($hrms, "SELECT COUNT(*) c FROM hrms_employee_position_assignments a JOIN hrms_users u ON u.id=a.employee_id WHERE a.brand_id<>u.brand_id")['c'] ?? -1);
    em_audit_record($report, 'Positions and assignments', 'assignment_integrity_invariants', $multiPrimary === 0 && $seatDup === 0 && $crossAssignment === 0, compact('multiPrimary', 'seatDup', 'crossAssignment'));

    $rootCounts = em_audit_one($hrms, "SELECT SUM(parent_id IS NULL) roots, COUNT(*) total FROM hrms_org_units WHERE brand_id=1 AND status='active'");
    $positions = (int) (em_audit_one($hrms, "SELECT COUNT(*) c FROM hrms_positions WHERE brand_id=1 AND status='active'")['c'] ?? 0);
    $seats = (int) (em_audit_one($hrms, "SELECT COUNT(*) c FROM hrms_position_seats WHERE brand_id=1 AND control_status='active'")['c'] ?? 0);
    em_audit_record($report, 'Organization', 'organization_positions_seats_readiness', (int) ($rootCounts['roots'] ?? 0) === 1 && $positions > 0 && $seats >= $positions, array('roots' => (int) ($rootCounts['roots'] ?? 0), 'units' => (int) ($rootCounts['total'] ?? 0), 'positions' => $positions, 'seats' => $seats));

    $fixtureCode = (string) $state['fixture_code_prefix'];
    $fixtureOrgRefs = em_audit_one($hrms, 'SELECT branch_id,department_id,designation_id FROM hrms_users WHERE id=' . (int) $employee['hrms_user_id']);
    $organizationService = new OrganizationService();
    $orgUnitModel = new OrgUnitModel();
    $fixtureRoot = $organizationService->createUnit(1, array(
        'unit_type' => 'company',
        'code' => $fixtureCode . 'ROOT',
        'name' => 'Employee Master Audit Root',
        'branch_id' => (int) ($fixtureOrgRefs['branch_id'] ?? 0),
        'status' => 'active',
    ), $adminHrmsId);
    $fixtureRootId = (int) ($fixtureRoot['unit_id'] ?? 0);
    $fixtureTeam = $organizationService->createUnit(1, array(
        'unit_type' => 'team',
        'code' => $fixtureCode . 'TEAM',
        'name' => 'Employee Master Audit Team',
        'parent_id' => $fixtureRootId,
        'branch_id' => (int) ($fixtureOrgRefs['branch_id'] ?? 0),
        'status' => 'active',
    ), $adminHrmsId);
    $fixtureTeamId = (int) ($fixtureTeam['unit_id'] ?? 0);
    em_audit_record($report, 'Organization', 'fixture_hierarchy_create', !empty($fixtureRoot['success']) && !empty($fixtureTeam['success']) && $fixtureRootId > 0 && $fixtureTeamId > 0, array('root_id' => $fixtureRootId, 'team_id' => $fixtureTeamId));

    $orgCycle = $organizationService->moveUnit(1, $fixtureRootId, array('parent_id' => $fixtureTeamId, 'reason' => 'Employee Master audit cycle test'), $adminHrmsId);
    $orgSelf = $organizationService->moveUnit(1, $fixtureTeamId, array('parent_id' => $fixtureTeamId, 'reason' => 'Employee Master audit self-parent test'), $adminHrmsId);
    em_audit_record($report, 'Organization', 'parent_and_cycle_guards', empty($orgCycle['success']) && empty($orgSelf['success']), array('cycle' => $orgCycle['message'] ?? '', 'self' => $orgSelf['message'] ?? ''));

    $brand2Root = $organizationService->createUnit(2, array(
        'unit_type' => 'company',
        'code' => $fixtureCode . 'B2ROOT',
        'name' => 'Employee Master Audit Brand 2 Root',
        'status' => 'active',
    ), (int) $decoy['hrms_user_id']);
    $brand2RootId = (int) ($brand2Root['unit_id'] ?? 0);
    $crossBrandParent = $organizationService->moveUnit(1, $fixtureTeamId, array('parent_id' => $brand2RootId, 'reason' => 'Employee Master audit cross-brand parent test'), $adminHrmsId);
    em_audit_record($report, 'Organization', 'cross_brand_parent_rejected', $brand2RootId > 0 && empty($crossBrandParent['success']) && empty($organizationService->getUnitDetails(1, $brand2RootId)['found']), array('brand_2_root_id' => $brand2RootId));

    $orgOff = $organizationService->setStatus(1, $fixtureTeamId, 'inactive', $adminHrmsId, 'Employee Master audit lifecycle');
    $orgOn = $organizationService->setStatus(1, $fixtureTeamId, 'active', $adminHrmsId, 'Employee Master audit lifecycle');
    $fixtureTree = $organizationService->getTree(1, array());
    $fixtureInTree = false;
    foreach ((array) ($fixtureTree['flat'] ?? array()) as $fixtureUnit) {
        if ((int) ($fixtureUnit['id'] ?? 0) === $fixtureTeamId) {
            $fixtureInTree = true;
        }
    }
    em_audit_record($report, 'Organization', 'unit_lifecycle_and_tree_integrity', !empty($orgOff['success']) && !empty($orgOn['success']) && $fixtureInTree, array('tree_units' => count((array) ($fixtureTree['flat'] ?? array()))));

    $positionModel = new PositionModel();
    $seatModel = new PositionSeatModel();
    $assignmentModel = new EmployeeAssignmentModel();
    $positionService = new PositionService($positionModel, $seatModel);
    $assignmentService = new EmployeeAssignmentService($assignmentModel, $positionModel, $seatModel);
    $fixturePosition = $positionService->createPosition(1, array(
        'org_unit_id' => $fixtureTeamId,
        'position_code' => $fixtureCode . 'ROLE',
        'position_name' => 'Employee Master Audit Role',
        'designation_id' => (int) ($fixtureOrgRefs['designation_id'] ?? 0),
        'approved_headcount' => 2,
        'status' => 'active',
    ), $adminHrmsId);
    $fixturePositionId = (int) ($fixturePosition['position_id'] ?? 0);
    $targetPosition = $positionService->createPosition(1, array(
        'org_unit_id' => $fixtureTeamId,
        'position_code' => $fixtureCode . 'TARGET',
        'position_name' => 'Employee Master Audit Target Role',
        'designation_id' => (int) ($fixtureOrgRefs['designation_id'] ?? 0),
        'approved_headcount' => 1,
        'status' => 'active',
    ), $adminHrmsId);
    $targetPositionId = (int) ($targetPosition['position_id'] ?? 0);
    $positionDetails = $positionService->getPositionDetails(1, $fixturePositionId);
    em_audit_record($report, 'Positions and assignments', 'position_and_seat_fixture_lifecycle', !empty($fixturePosition['success']) && !empty($targetPosition['success']) && (int) ($positionDetails['position']['vacant_count'] ?? -1) === 2, array('position_id' => $fixturePositionId, 'target_position_id' => $targetPositionId));

    $positionUpdate = $positionService->updatePosition(1, $fixturePositionId, array(
        'org_unit_id' => $fixtureTeamId,
        'position_code' => $fixtureCode . 'ROLE',
        'position_name' => 'Employee Master Audit Role Updated',
        'designation_id' => (int) ($fixtureOrgRefs['designation_id'] ?? 0),
        'reports_to_position_id' => $targetPositionId,
    ), $adminHrmsId);
    $reportingCycle = $positionService->updatePosition(1, $targetPositionId, array(
        'org_unit_id' => $fixtureTeamId,
        'position_code' => $fixtureCode . 'TARGET',
        'position_name' => 'Employee Master Audit Target Role',
        'designation_id' => (int) ($fixtureOrgRefs['designation_id'] ?? 0),
        'reports_to_position_id' => $fixturePositionId,
    ), $adminHrmsId);
    $headcountIncrease = $positionService->adjustApprovedHeadcount(1, $fixturePositionId, 3, $adminHrmsId, 'Employee Master audit vacancy test');
    em_audit_record($report, 'Positions and assignments', 'position_update_reporting_cycle_and_vacancy', !empty($positionUpdate['success']) && empty($reportingCycle['success']) && !empty($headcountIncrease['success']) && $seatModel->countCountableSeats(1, $fixturePositionId) === 3, array('created_seats' => (int) ($headcountIncrease['created'] ?? 0)));

    $fixtureSeats = $seatModel->listVacantSeats(1, array('position_id' => $fixturePositionId));
    $fixtureSeatId = (int) ($fixtureSeats[0]['id'] ?? 0);
    $secondFixtureSeatId = (int) ($fixtureSeats[1]['id'] ?? 0);
    $primaryAssignment = $assignmentService->assignPrimary(1, array(
        'employee_id' => (int) $employee['hrms_user_id'],
        'position_id' => $fixturePositionId,
        'seat_id' => $fixtureSeatId,
        'assignment_type' => 'hire',
        'reason' => 'Employee Master audit assignment',
    ), $adminHrmsId);
    $duplicatePrimary = $assignmentService->assignPrimary(1, array(
        'employee_id' => (int) $employee['hrms_user_id'],
        'position_id' => $fixturePositionId,
        'seat_id' => $secondFixtureSeatId,
        'assignment_type' => 'hire',
        'reason' => 'Employee Master audit duplicate primary',
    ), $adminHrmsId);
    $duplicateSeat = $assignmentService->assignPrimary(1, array(
        'employee_id' => (int) $manager['hrms_user_id'],
        'position_id' => $fixturePositionId,
        'seat_id' => $fixtureSeatId,
        'assignment_type' => 'hire',
        'reason' => 'Employee Master audit duplicate seat',
    ), $adminHrmsId);
    $crossBrandAssignmentAttempt = $assignmentService->assignPrimary(1, array(
        'employee_id' => (int) $decoy['hrms_user_id'],
        'position_id' => $fixturePositionId,
        'seat_id' => $secondFixtureSeatId,
        'assignment_type' => 'hire',
        'reason' => 'Employee Master audit cross-brand assignment',
    ), $adminHrmsId);
    em_audit_record($report, 'Positions and assignments', 'single_primary_single_occupant_and_brand_guards', !empty($primaryAssignment['success']) && empty($duplicatePrimary['success']) && empty($duplicateSeat['success']) && empty($crossBrandAssignmentAttempt['success']), array('assignment_id' => (int) ($primaryAssignment['assignment_id'] ?? 0)));

    $targetSeats = $seatModel->listVacantSeats(1, array('position_id' => $targetPositionId));
    $targetSeatId = (int) ($targetSeats[0]['id'] ?? 0);
    $movement = $assignmentService->correctPrimaryAssignment(1, array(
        'employee_id' => (int) $employee['hrms_user_id'],
        'position_id' => $targetPositionId,
        'seat_id' => $targetSeatId,
        'assignment_type' => 'transfer',
        'reason' => 'Employee Master audit transfer',
    ), $adminHrmsId);
    $currentAssignment = $assignmentModel->findActivePrimaryForEmployee(1, (int) $employee['hrms_user_id']);
    $assignmentHistoryCount = (int) (em_audit_one($hrms, 'SELECT COUNT(*) c FROM hrms_employee_position_assignments WHERE brand_id=1 AND employee_id=' . (int) $employee['hrms_user_id'] . ' AND position_id IN (' . $fixturePositionId . ',' . $targetPositionId . ')')['c'] ?? 0);
    $positionOff = $positionService->setStatus(1, $fixturePositionId, 'inactive', $adminHrmsId, 'Employee Master audit lifecycle');
    $positionOn = $positionService->setStatus(1, $fixturePositionId, 'active', $adminHrmsId, 'Employee Master audit lifecycle');
    em_audit_record($report, 'Movements', 'transfer_preserves_history_and_position_lifecycle', !empty($movement['success']) && (int) ($currentAssignment['position_id'] ?? 0) === $targetPositionId && $assignmentHistoryCount === 2 && !empty($positionOff['success']) && !empty($positionOn['success']), array('history_count' => $assignmentHistoryCount, 'current_position_id' => (int) ($currentAssignment['position_id'] ?? 0)));

    foreach (array('admin' => $admin, 'manager' => $manager, 'employee' => $employee) as $key => $persona) {
        $cookie = $state['out_dir'] . DIRECTORY_SEPARATOR . $key . '.cookies.txt';
        $state['cookie_files'][] = $cookie;
        $login = em_audit_login($baseUrl, $persona, $cookie);
        $shell = em_audit_http('GET', rtrim($baseUrl, '/') . '/hrms/admin', $cookie);
        em_audit_record($report, 'Authentication', $key . '_persona_login', $login['code'] === 200 && $shell['code'] === 200 && strpos($shell['body'], 'Sign In') === false, array('login_code' => $login['code'], 'shell_code' => $shell['code']));
    }
    file_put_contents($state['state_path'], json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

    $adminCookie = $state['out_dir'] . DIRECTORY_SEPARATOR . 'admin.cookies.txt';
    foreach (array('employee-list', 'employee-details?employee_id=' . (int) $employee['hrms_user_id'], 'employee-organization', 'employee-positions-workforce', 'employee-movements') as $page) {
        $response = em_audit_http('GET', rtrim($baseUrl, '/') . '/hrms/admin/page/' . $page, $adminCookie);
        $pageOk = $response['code'] === 200 && strpos($response['body'], 'Sign In') === false && stripos($response['body'], 'Fatal error') === false;
        if (strpos($page, 'employee-details') === 0) {
            $pageOk = $pageOk && strpos($response['body'], 'Employee Master Audit Employee') !== false && strpos($response['body'], 'Employee details unavailable') === false;
        }
        em_audit_record($report, 'Employee UI', 'admin_page_' . preg_replace('/[^a-z0-9]+/i', '_', $page), $pageOk, array('code' => $response['code'], 'bytes' => strlen($response['body'])));
    }

    $managerCookie = $state['out_dir'] . DIRECTORY_SEPARATOR . 'manager.cookies.txt';
    $managerSameDepartment = em_audit_http('GET', rtrim($baseUrl, '/') . '/hrms/admin/page/employee-details?employee_id=' . (int) $employee['hrms_user_id'], $managerCookie);
    $managerOtherDepartment = em_audit_http('GET', rtrim($baseUrl, '/') . '/hrms/admin/page/employee-details?employee_id=' . (int) $otherDepartment['hrms_user_id'], $managerCookie);
    $managerSameAllowed = strpos($managerSameDepartment['body'], 'Employee Master Audit Employee') !== false
        && strpos($managerSameDepartment['body'], 'Employee details unavailable') === false;
    $managerOtherDenied = strpos($managerOtherDepartment['body'], 'Employee details unavailable') !== false
        && strpos($managerOtherDepartment['body'], $otherDepartment['email']) === false;
    em_audit_record($report, 'Permissions', 'manager_department_scope', $managerSameDepartment['code'] === 200 && $managerSameAllowed && $managerOtherDepartment['code'] === 200 && $managerOtherDenied, array('same_department_code' => $managerSameDepartment['code'], 'same_department_allowed' => $managerSameAllowed, 'other_department_code' => $managerOtherDepartment['code'], 'other_department_denied' => $managerOtherDenied));

    $decoyUrl = rtrim($baseUrl, '/') . '/hrms/admin/employees/factor-assets/' . (int) $decoy['factor_user_id'] . '/bank-accounts?brand_id=2&company_id=2';
    $decoyResponse = em_audit_http('GET', $decoyUrl, $adminCookie, null, array('X-Requested-With: XMLHttpRequest', 'Accept: application/json'));
    em_audit_record($report, 'Brand isolation', 'http_cross_brand_factor_bank_denied', $decoyResponse['code'] === 404, array('code' => $decoyResponse['code'], 'json' => em_audit_json($decoyResponse)));

    $verify = em_audit_http('POST', rtrim($baseUrl, '/') . '/hrms/admin/employees/verify-efactor', $adminCookie, http_build_query(array(
        'factor_user_id' => $draftId,
        'efactor_email' => $draft['email'],
        'efactor_mobile' => $draft['phone'],
    )), array('Content-Type: application/x-www-form-urlencoded', 'X-Requested-With: XMLHttpRequest', 'Accept: application/json'));
    $draftAssets = em_audit_http('GET', rtrim($baseUrl, '/') . '/hrms/admin/employees/factor-assets/' . $draftId . '/documents', $adminCookie, null, array('X-Requested-With: XMLHttpRequest', 'Accept: application/json'));
    em_audit_record($report, 'Identity', 'http_verify_grants_draft_asset_access', $verify['code'] === 200 && $draftAssets['code'] === 200, array('verify_code' => $verify['code'], 'assets_code' => $draftAssets['code']));

    $badVerify = em_audit_http('POST', rtrim($baseUrl, '/') . '/hrms/admin/employees/verify-efactor', $adminCookie, http_build_query(array(
        'factor_user_id' => $draftId,
        'efactor_email' => 'wrong-' . $draft['email'],
        'efactor_mobile' => $draft['phone'],
    )), array('Content-Type: application/x-www-form-urlencoded', 'X-Requested-With: XMLHttpRequest', 'Accept: application/json'));
    $badVerifyMobile = em_audit_http('POST', rtrim($baseUrl, '/') . '/hrms/admin/employees/verify-efactor', $adminCookie, http_build_query(array(
        'factor_user_id' => $draftId,
        'efactor_email' => $draft['email'],
        'efactor_mobile' => '8000000000',
    )), array('Content-Type: application/x-www-form-urlencoded', 'X-Requested-With: XMLHttpRequest', 'Accept: application/json'));
    $badVerifyId = em_audit_http('POST', rtrim($baseUrl, '/') . '/hrms/admin/employees/verify-efactor', $adminCookie, http_build_query(array(
        'factor_user_id' => (int) $decoy['factor_user_id'],
        'efactor_email' => $draft['email'],
        'efactor_mobile' => $draft['phone'],
    )), array('Content-Type: application/x-www-form-urlencoded', 'X-Requested-With: XMLHttpRequest', 'Accept: application/json'));
    em_audit_record($report, 'Identity', 'exact_factor_triple_required', $verify['code'] === 200 && $badVerify['code'] === 404 && $badVerifyMobile['code'] === 404 && $badVerifyId['code'] === 404, array(
        'good_code' => $verify['code'],
        'email_mismatch_code' => $badVerify['code'],
        'mobile_mismatch_code' => $badVerifyMobile['code'],
        'id_mismatch_code' => $badVerifyId['code'],
    ));
    $inactiveVerify = em_audit_http('POST', rtrim($baseUrl, '/') . '/hrms/admin/employees/verify-efactor', $adminCookie, http_build_query(array(
        'factor_user_id' => (int) $inactive['factor_user_id'],
        'efactor_email' => $inactive['email'],
        'efactor_mobile' => $inactive['phone'],
    )), array('Content-Type: application/x-www-form-urlencoded', 'X-Requested-With: XMLHttpRequest', 'Accept: application/json'));
    em_audit_record($report, 'Identity', 'inactive_factor_identity_rejected', $inactiveVerify['code'] === 422, array('code' => $inactiveVerify['code']));

    $bankNumber = 'AUDIT' . substr(hash('sha256', $prefix), 0, 10);
    $saveBank = em_audit_http('POST', rtrim($baseUrl, '/') . '/hrms/admin/employees/factor-assets/' . $draftId . '/bank-accounts/save', $adminCookie, http_build_query(array(
        'factor_user_id' => $draftId,
        'account_holder_name' => 'Employee Master Audit',
        'bank_name' => 'Audit Test Bank',
        'ifsc_code' => 'HDFC0001234',
        'account_type' => 'salary',
        'account_number' => $bankNumber,
        'confirm_account_number' => $bankNumber,
        'allow_payroll_credit' => 1,
        'is_primary_payroll' => 1,
    )), array('Content-Type: application/x-www-form-urlencoded', 'X-Requested-With: XMLHttpRequest', 'Accept: application/json'));
    $saveBankJson = em_audit_json($saveBank);
    $bankId = (int) ($saveBankJson['data']['bank_account_id'] ?? 0);
    $bankRow = $bankId > 0 ? em_audit_one($factor, 'SELECT account_number_hash,account_number_encrypted,account_number_last4,account_number_masked FROM user_bank_accounts WHERE id=' . $bankId) : array();
    $bankSafe = $saveBank['code'] === 200
        && !empty($bankRow['account_number_hash'])
        && !empty($bankRow['account_number_encrypted'])
        && strpos((string) ($bankRow['account_number_masked'] ?? ''), $bankNumber) === false;
    em_audit_record($report, 'Bank details', 'bank_number_hashed_encrypted_masked', $bankSafe, array('code' => $saveBank['code'], 'bank_account_id' => $bankId, 'last4' => $bankRow['account_number_last4'] ?? '', 'json' => $saveBankJson));

    $secondBankNumber = 'AUDIT' . substr(hash('sha256', $prefix . '-second-bank'), 0, 10);
    $secondBankPayload = array(
        'factor_user_id' => $draftId,
        'account_holder_name' => 'Employee Master Audit',
        'bank_name' => 'Audit Secondary Bank',
        'ifsc_code' => 'ICIC0004321',
        'account_type' => 'salary',
        'account_number' => $secondBankNumber,
        'confirm_account_number' => $secondBankNumber,
        'allow_payroll_credit' => 1,
        'is_primary_payroll' => 1,
    );
    $saveSecondBank = em_audit_http('POST', rtrim($baseUrl, '/') . '/hrms/admin/employees/factor-assets/' . $draftId . '/bank-accounts/save', $adminCookie, http_build_query($secondBankPayload), array('Content-Type: application/x-www-form-urlencoded', 'X-Requested-With: XMLHttpRequest', 'Accept: application/json'));
    $duplicateSecondBank = em_audit_http('POST', rtrim($baseUrl, '/') . '/hrms/admin/employees/factor-assets/' . $draftId . '/bank-accounts/save', $adminCookie, http_build_query($secondBankPayload), array('Content-Type: application/x-www-form-urlencoded', 'X-Requested-With: XMLHttpRequest', 'Accept: application/json'));
    $primaryBankCount = (int) (em_audit_one($factor, "SELECT COUNT(*) c FROM user_bank_account_purposes WHERE user_id={$draftId} AND purpose_code='payroll' AND is_enabled=1 AND is_primary=1")['c'] ?? -1);
    em_audit_record($report, 'Bank details', 'single_primary_and_duplicate_account_rejected', $saveSecondBank['code'] === 200 && $duplicateSecondBank['code'] === 422 && $primaryBankCount === 1, array('second_code' => $saveSecondBank['code'], 'duplicate_code' => $duplicateSecondBank['code'], 'primary_count' => $primaryBankCount));

    $foreignBank = em_audit_one($factor, 'SELECT id,user_id FROM user_bank_accounts WHERE user_id<>' . $draftId . ' ORDER BY id LIMIT 1');
    $foreignBankId = (int) ($foreignBank['id'] ?? 0);
    $foreignBankDelete = $foreignBankId > 0 ? em_audit_http('POST', rtrim($baseUrl, '/') . '/hrms/admin/employees/factor-assets/' . $draftId . '/bank-accounts/delete/' . $foreignBankId, $adminCookie, http_build_query(array(
        'factor_user_id' => $draftId,
        'bank_account_id' => $foreignBankId,
    )), array('Content-Type: application/x-www-form-urlencoded', 'X-Requested-With: XMLHttpRequest', 'Accept: application/json')) : array('code' => 422);
    $foreignBankStillExists = $foreignBankId > 0 ? (int) (em_audit_one($factor, 'SELECT COUNT(*) c FROM user_bank_accounts WHERE id=' . $foreignBankId)['c'] ?? 0) === 1 : true;
    em_audit_record($report, 'Bank details', 'arbitrary_bank_id_denied', $foreignBankDelete['code'] === 422 && $foreignBankStillExists, array('code' => $foreignBankDelete['code'], 'foreign_bank_available' => $foreignBankId > 0));

    $saveDocument = em_audit_http('POST', rtrim($baseUrl, '/') . '/hrms/admin/employees/factor-assets/' . $draftId . '/documents/save', $adminCookie, http_build_query(array(
        'factor_user_id' => $draftId,
        'document_type_code' => 'custom',
        'document_fields_json' => json_encode(array('custom_document_name' => 'Employee Master Audit Document', 'document_number' => 'EMAUDIT1234')),
        'document_number' => 'EMAUDIT1234',
        'source_reference_id' => $prefix,
    )), array('Content-Type: application/x-www-form-urlencoded', 'X-Requested-With: XMLHttpRequest', 'Accept: application/json'));
    $saveDocumentJson = em_audit_json($saveDocument);
    em_audit_record($report, 'Documents', 'custom_document_fixture_saved_with_owner', $saveDocument['code'] === 200 && (int) ($saveDocumentJson['data']['factor_user_id'] ?? 0) === $draftId, array('code' => $saveDocument['code'], 'document_id' => (int) ($saveDocumentJson['data']['document_id'] ?? 0), 'json' => $saveDocumentJson));

    $unsafeUploadPath = $state['out_dir'] . DIRECTORY_SEPARATOR . 'unsafe-upload.php';
    file_put_contents($unsafeUploadPath, '<?php echo "fixture";');
    $unsafeDocument = em_audit_http('POST', rtrim($baseUrl, '/') . '/hrms/admin/employees/factor-assets/' . $draftId . '/documents/save', $adminCookie, array(
        'factor_user_id' => $draftId,
        'document_type_code' => 'custom',
        'document_fields_json' => json_encode(array('custom_document_name' => 'Unsafe Upload', 'document_number' => 'EMAUDIT-UNSAFE')),
        'document_number' => 'EMAUDIT-UNSAFE',
        'document_files[single]' => new CURLFile($unsafeUploadPath, 'application/x-php', 'unsafe-upload.php'),
    ), array('X-Requested-With: XMLHttpRequest', 'Accept: application/json'));
    @unlink($unsafeUploadPath);
    em_audit_record($report, 'Documents', 'unsafe_document_upload_rejected', $unsafeDocument['code'] === 422, array('code' => $unsafeDocument['code']));

    $foreignDocument = em_audit_one($factor, 'SELECT id,user_id FROM user_documents WHERE user_id<>' . $draftId . ' ORDER BY id LIMIT 1');
    $foreignDocumentId = (int) ($foreignDocument['id'] ?? 0);
    $foreignDocumentUpdate = $foreignDocumentId > 0 ? em_audit_http('POST', rtrim($baseUrl, '/') . '/hrms/admin/employees/factor-assets/' . $draftId . '/documents/save', $adminCookie, http_build_query(array(
        'factor_user_id' => $draftId,
        'document_id' => $foreignDocumentId,
        'document_type_code' => 'custom',
        'document_fields_json' => json_encode(array('custom_document_name' => 'Foreign Update', 'document_number' => 'EMAUDIT-FOREIGN')),
        'document_number' => 'EMAUDIT-FOREIGN',
    )), array('Content-Type: application/x-www-form-urlencoded', 'X-Requested-With: XMLHttpRequest', 'Accept: application/json')) : array('code' => 422);
    $foreignDocumentStillOwned = $foreignDocumentId > 0 ? (int) (em_audit_one($factor, 'SELECT COUNT(*) c FROM user_documents WHERE id=' . $foreignDocumentId . ' AND user_id=' . (int) ($foreignDocument['user_id'] ?? 0))['c'] ?? 0) === 1 : true;
    em_audit_record($report, 'Documents', 'arbitrary_document_id_denied', $foreignDocumentUpdate['code'] === 422 && $foreignDocumentStillOwned, array('code' => $foreignDocumentUpdate['code'], 'foreign_document_available' => $foreignDocumentId > 0));

    $mismatch = em_audit_http('POST', rtrim($baseUrl, '/') . '/hrms/admin/employees/factor-assets/' . $draftId . '/bank-accounts/save', $adminCookie, http_build_query(array(
        'factor_user_id' => (int) $decoy['factor_user_id'],
        'account_holder_name' => 'Mismatch',
        'bank_name' => 'Mismatch',
        'ifsc_code' => 'HDFC0001234',
    )), array('Content-Type: application/x-www-form-urlencoded', 'X-Requested-With: XMLHttpRequest', 'Accept: application/json'));
    em_audit_record($report, 'Brand isolation', 'route_form_factor_id_mismatch_rejected', $mismatch['code'] === 422, array('code' => $mismatch['code']));

    $fixtureOrg = em_audit_one($hrms, 'SELECT branch_id,department_id,designation_id FROM hrms_users WHERE id=' . (int) $employee['hrms_user_id']);
    $draftPayload = array(
        'factor_user_id' => $draftId,
        'efactor_email' => $draft['email'],
        'efactor_mobile' => $draft['phone'],
        'first_name' => 'Employee Master Audit',
        'last_name' => 'Lifecycle',
        'work_email' => $draft['email'],
        'personal_email' => $prefix . '-lifecycle-personal@example.test',
        'mobile' => $draft['phone'],
        'branch_id' => (int) ($fixtureOrg['branch_id'] ?? 0),
        'department_id' => (int) ($fixtureOrg['department_id'] ?? 0),
        'designation_id' => (int) ($fixtureOrg['designation_id'] ?? 0),
        'joining_date' => date('Y-m-d'),
        'employment_type' => 'full_time',
        'status' => 'active',
        'can_login' => 1,
    );
    $createDraftEmployee = em_audit_http('POST', rtrim($baseUrl, '/') . '/hrms/admin/employees/store', $adminCookie, http_build_query($draftPayload), array('Content-Type: application/x-www-form-urlencoded', 'X-Requested-With: XMLHttpRequest', 'Accept: application/json'));
    $createDraftJson = em_audit_json($createDraftEmployee);
    $draftEmployeeId = (int) ($createDraftJson['data']['employee_id'] ?? 0);
    if ($draftEmployeeId > 0) {
        $state['personas']['draft']['hrms_user_id'] = $draftEmployeeId;
        file_put_contents($state['state_path'], json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
    $draftRow = $draftEmployeeId > 0 ? em_audit_one($hrms, 'SELECT id,brand_id,factor_user_id,status FROM hrms_users WHERE id=' . $draftEmployeeId) : array();
    em_audit_record($report, 'Directory and profile', 'create_fixture_employee_lifecycle', $createDraftEmployee['code'] === 200 && $draftEmployeeId > 0 && (int) ($draftRow['brand_id'] ?? 0) === 1 && (int) ($draftRow['factor_user_id'] ?? 0) === $draftId, array('code' => $createDraftEmployee['code'], 'employee_id' => $draftEmployeeId));

    $duplicateLink = em_audit_http('POST', rtrim($baseUrl, '/') . '/hrms/admin/employees/verify-efactor', $adminCookie, http_build_query(array(
        'employee_id' => (int) $admin['hrms_user_id'],
        'factor_user_id' => $draftId,
        'efactor_email' => $draft['email'],
        'efactor_mobile' => $draft['phone'],
    )), array('Content-Type: application/x-www-form-urlencoded', 'X-Requested-With: XMLHttpRequest', 'Accept: application/json'));
    em_audit_record($report, 'Identity', 'duplicate_factor_linkage_conflict', $duplicateLink['code'] === 409, array('code' => $duplicateLink['code']));

    $draftPayload['personal_email'] = $prefix . '-lifecycle-updated@example.test';
    $draftPayload['employee_id'] = $draftEmployeeId;
    $updateDraftEmployee = em_audit_http('POST', rtrim($baseUrl, '/') . '/hrms/admin/employees/update/' . $draftEmployeeId, $adminCookie, http_build_query($draftPayload), array('Content-Type: application/x-www-form-urlencoded', 'X-Requested-With: XMLHttpRequest', 'Accept: application/json'));
    $updatedDraftRow = $draftEmployeeId > 0 ? em_audit_one($hrms, 'SELECT factor_user_id,personal_email FROM hrms_users WHERE id=' . $draftEmployeeId . ' AND brand_id=1') : array();
    em_audit_record($report, 'Directory and profile', 'update_fixture_employee_stable_factor_mapping', $updateDraftEmployee['code'] === 200 && (int) ($updatedDraftRow['factor_user_id'] ?? 0) === $draftId && (string) ($updatedDraftRow['personal_email'] ?? '') === $draftPayload['personal_email'], array('code' => $updateDraftEmployee['code']));

    $deactivateDraft = em_audit_http('POST', rtrim($baseUrl, '/') . '/hrms/admin/employees/deactivate/' . $draftEmployeeId, $adminCookie, http_build_query(array('employee_id' => $draftEmployeeId)), array('Content-Type: application/x-www-form-urlencoded', 'X-Requested-With: XMLHttpRequest', 'Accept: application/json'));
    $deactivatedDraftRow = $draftEmployeeId > 0 ? em_audit_one($hrms, 'SELECT status,can_login FROM hrms_users WHERE id=' . $draftEmployeeId . ' AND brand_id=1') : array();
    em_audit_record($report, 'Directory and profile', 'deactivate_fixture_employee_lifecycle', $deactivateDraft['code'] === 200 && (string) ($deactivatedDraftRow['status'] ?? '') === 'inactive' && (int) ($deactivatedDraftRow['can_login'] ?? 1) === 0, array('code' => $deactivateDraft['code']));

    $managerVerify = em_audit_http('POST', rtrim($baseUrl, '/') . '/hrms/admin/employees/verify-efactor', $managerCookie, http_build_query(array(
        'factor_user_id' => $draftId,
        'efactor_email' => $draft['email'],
        'efactor_mobile' => $draft['phone'],
    )), array('Content-Type: application/x-www-form-urlencoded', 'X-Requested-With: XMLHttpRequest', 'Accept: application/json'));
    em_audit_record($report, 'Permissions', 'manager_viewer_cannot_verify_factor_identity', $managerVerify['code'] === 403, array('code' => $managerVerify['code']));

    $employeeCookie = $state['out_dir'] . DIRECTORY_SEPARATOR . 'employee.cookies.txt';
    $myProfile = em_audit_http('GET', rtrim($baseUrl, '/') . '/hrms/admin/page/employee-details?employee_id=' . (int) $employee['hrms_user_id'], $employeeCookie);
    $foreignProfile = em_audit_http('GET', rtrim($baseUrl, '/') . '/hrms/admin/page/employee-details?employee_id=' . (int) $admin['hrms_user_id'], $employeeCookie);
    $foreignDenied = strpos($foreignProfile['body'], 'You can open your own employee profile only') !== false
        && strpos($foreignProfile['body'], 'Employee Master Audit Admin') === false;
    em_audit_record($report, 'Permissions', 'employee_own_profile_only', $myProfile['code'] === 200 && $foreignProfile['code'] === 200 && $foreignDenied, array('own' => $myProfile['code'], 'foreign' => $foreignProfile['code'], 'foreign_denied_payload' => $foreignDenied));

    $attendanceContext = em_audit_http('GET', rtrim($baseUrl, '/') . '/hrms/admin/attendance/self/context', $employeeCookie, null, array('X-Requested-With: XMLHttpRequest', 'Accept: application/json'));
    $attendanceJson = em_audit_json($attendanceContext);
    $eligible = !empty($attendanceJson['data']['eligible']);
    em_audit_record($report, 'GPS/photo entry point', 'field_employee_context_eligible', $attendanceContext['code'] === 200 && $eligible && !empty($attendanceJson['data']['policy']['live_photo_required']), array('code' => $attendanceContext['code'], 'mode' => $attendanceJson['data']['mode'] ?? ''));

    $outOfRangeLocation = em_audit_http('POST', rtrim($baseUrl, '/') . '/hrms/admin/attendance/self/punch', $employeeCookie, http_build_query(array(
        'action' => 'check_in',
        'latitude' => '999',
        'longitude' => '72.8777',
        'accuracy_meters' => '10',
    )), array('Content-Type: application/x-www-form-urlencoded', 'X-Requested-With: XMLHttpRequest', 'Accept: application/json'));
    $inaccurateLocation = em_audit_http('POST', rtrim($baseUrl, '/') . '/hrms/admin/attendance/self/punch', $employeeCookie, http_build_query(array(
        'action' => 'check_in',
        'latitude' => '19.0760',
        'longitude' => '72.8777',
        'accuracy_meters' => '500',
    )), array('Content-Type: application/x-www-form-urlencoded', 'X-Requested-With: XMLHttpRequest', 'Accept: application/json'));
    em_audit_record($report, 'GPS/photo entry point', 'invalid_range_and_inaccurate_location_rejected', $outOfRangeLocation['code'] === 422 && $inaccurateLocation['code'] === 422, array('out_of_range_code' => $outOfRangeLocation['code'], 'inaccurate_code' => $inaccurateLocation['code']));

    $missingPhoto = em_audit_http('POST', rtrim($baseUrl, '/') . '/hrms/admin/attendance/self/punch', $employeeCookie, http_build_query(array(
        'action' => 'check_in',
        'employee_id' => (int) $admin['hrms_user_id'],
        'latitude' => '19.0760',
        'longitude' => '72.8777',
        'accuracy_meters' => '10',
    )), array('Content-Type: application/x-www-form-urlencoded', 'X-Requested-With: XMLHttpRequest', 'Accept: application/json'));
    em_audit_record($report, 'GPS/photo entry point', 'live_photo_required_and_posted_employee_ignored', $missingPhoto['code'] === 422, array('code' => $missingPhoto['code'], 'message' => em_audit_json($missingPhoto)['message'] ?? ''));

    $photoPath = $state['out_dir'] . DIRECTORY_SEPARATOR . 'attendance-fixture.png';
    if (em_audit_make_png($photoPath)) {
        foreach (array('check_in', 'check_out') as $action) {
            $payload = array(
                'action' => $action,
                'employee_id' => (int) $admin['hrms_user_id'],
                'latitude' => '19.0760',
                'longitude' => '72.8777',
                'accuracy_meters' => '10',
                'captured_at_device' => date('Y-m-d H:i:s'),
                'device_id' => $prefix,
                'live_photo' => new CURLFile($photoPath, 'image/png', 'live-camera.png'),
            );
            $punch = em_audit_http('POST', rtrim($baseUrl, '/') . '/hrms/admin/attendance/self/punch', $employeeCookie, $payload, array('X-Requested-With: XMLHttpRequest', 'Accept: application/json'));
            em_audit_record($report, 'GPS/photo entry point', $action . '_with_gps_photo_fixture', $punch['code'] === 200, array('code' => $punch['code'], 'json' => em_audit_json($punch)));
        }
    } else {
        em_audit_record($report, 'GPS/photo entry point', 'check_in_out_with_gps_photo_fixture', false, array('reason' => 'GD extension is unavailable for a synthetic 200x200 PNG.'), 'NOT TESTED');
    }

    $factor->close();
}

$options = getopt('', array('keep-fixtures', 'cleanup:', 'cleanup-prefix:', 'base-url:', 'snapshot'));
$cleanupPrefix = isset($options['cleanup-prefix']) ? (string) $options['cleanup-prefix'] : '';
if ($cleanupPrefix !== '') {
    $recoveryState = em_audit_recovery_state($root, $cleanupPrefix);
    $left = em_audit_cleanup($recoveryState);
    echo json_encode(array('cleanup' => $left), JSON_PRETTY_PRINT) . PHP_EOL;
    exit(array_sum($left) === 0 ? 0 : 1);
}
$snapshotOnly = array_key_exists('snapshot', $options);
if ($snapshotOnly) {
    echo json_encode(array('database_invariants' => em_audit_snapshot()), JSON_PRETTY_PRINT) . PHP_EOL;
    exit(0);
}
$cleanupPath = isset($options['cleanup']) ? (string) $options['cleanup'] : '';
if ($cleanupPath !== '') {
    $raw = is_file($cleanupPath) ? file_get_contents($cleanupPath) : '';
    $state = json_decode((string) $raw, true);
    if (!is_array($state)) {
        fwrite(STDERR, 'Invalid cleanup state file.' . PHP_EOL);
        exit(2);
    }
    $left = em_audit_cleanup($state);
    echo json_encode(array('cleanup' => $left), JSON_PRETTY_PRINT) . PHP_EOL;
    exit(array_sum($left) === 0 ? 0 : 1);
}

$runId = date('Ymd-His') . '-' . substr(bin2hex(random_bytes(4)), 0, 8);
$outDir = $root . '/writable/employee-master-audit/' . $runId;
if (!is_dir($outDir) && !mkdir($outDir, 0775, true) && !is_dir($outDir)) {
    throw new RuntimeException('Unable to create audit output directory.');
}
$statePath = $outDir . '/fixture-state.json';
$baseUrl = isset($options['base-url']) ? (string) $options['base-url'] : 'http://localhost/index.php';
$report = array(
    'started_at' => date('c'),
    'run_id' => $runId,
    'out_dir' => $outDir,
    'state_path' => $statePath,
    'base_url' => $baseUrl,
    'pass' => 0,
    'fail' => 0,
    'not_tested' => 0,
    'tests' => array(),
    'cleanup' => array(),
);
$state = array();

try {
    $state = em_audit_setup($root, $outDir, $statePath);
    em_audit_run($state, $baseUrl, $report);
} catch (Throwable $e) {
    em_audit_record($report, 'Harness', 'unhandled_exception', false, array('message' => $e->getMessage(), 'file' => $e->getFile(), 'line' => $e->getLine()));
} finally {
    if (!array_key_exists('keep-fixtures', $options) && !empty($state)) {
        try {
            $report['cleanup'] = em_audit_cleanup($state);
            em_audit_record($report, 'Cleanup', 'all_fixture_rows_removed', array_sum($report['cleanup']) === 0, $report['cleanup']);
        } catch (Throwable $cleanupError) {
            em_audit_record($report, 'Cleanup', 'cleanup_exception', false, array('message' => $cleanupError->getMessage()));
        }
    } elseif (!empty($state)) {
        $report['fixtures_kept_for_browser'] = true;
        $report['fixture_state_path'] = $statePath;
    }
}

$report['finished_at'] = date('c');
$report['ready'] = $report['fail'] === 0;
file_put_contents($outDir . '/audit-results.json', json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
echo 'RESULTS=' . $outDir . '/audit-results.json' . PHP_EOL;
echo 'STATE=' . $statePath . PHP_EOL;
echo 'PASS=' . $report['pass'] . ' FAIL=' . $report['fail'] . ' NOT_TESTED=' . $report['not_tested'] . PHP_EOL;
exit($report['fail'] === 0 ? 0 : 1);
