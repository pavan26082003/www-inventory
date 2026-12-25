<?php

/**
 * Disposable authenticated browser persona for Recruitment Setup UI checks.
 * Usage: php manage_browser_fixture.php create|cleanup
 * PHP 7.4 compatible.
 */

$root = dirname(__DIR__, 3);
$statePath = $root . '/writable/recruitment-setup-browser-fixture.json';
$action = isset($argv[1]) ? strtolower(trim((string) $argv[1])) : '';

function rsbf_db(string $database): mysqli
{
    $db = new mysqli('127.0.0.1', 'root', 'mysql', $database, 3306);
    if ($db->connect_errno) { throw new RuntimeException($db->connect_error); }
    $db->set_charset('utf8mb4');
    return $db;
}

function rsbf_query(mysqli $db, string $sql)
{
    $result = $db->query($sql);
    if ($result === false) { throw new RuntimeException($db->error . ' SQL=' . $sql); }
    return $result;
}

function rsbf_one(mysqli $db, string $sql): array
{
    $result = rsbf_query($db, $sql);
    if ($result === true) { return array(); }
    $row = $result->fetch_assoc();
    $result->free();
    return is_array($row) ? $row : array();
}

function rsbf_escape(mysqli $db, $value): string
{
    return $db->real_escape_string((string) $value);
}

function rsbf_save(string $path, array $state): void
{
    if (file_put_contents($path, json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) === false) {
        throw new RuntimeException('Unable to save browser fixture recovery state.');
    }
}

function rsbf_cleanup(string $statePath): array
{
    $raw = is_file($statePath) ? file_get_contents($statePath) : '';
    $state = is_string($raw) ? json_decode($raw, true) : array();
    if (!is_array($state)) { $state = array(); }
    $factorId = (int) ($state['factor_id'] ?? 0);
    $hrmsId = (int) ($state['hrms_id'] ?? 0);
    $email = (string) ($state['email'] ?? '');

    $factor = rsbf_db('factor_db2');
    $erp = rsbf_db('erp_db');
    $hrms = rsbf_db('hrms_db');
    if ($hrmsId > 0) {
        foreach (array(
            'DELETE FROM hrms_audit_logs WHERE user_id=' . $hrmsId,
            'DELETE FROM hrms_user_permission_overrides WHERE user_id=' . $hrmsId,
            'DELETE FROM hrms_user_roles WHERE user_id=' . $hrmsId,
            'DELETE FROM hrms_users WHERE id=' . $hrmsId,
        ) as $sql) { rsbf_query($hrms, $sql); }
    }
    if ($factorId > 0) {
        foreach (array(
            'DELETE FROM erp_user_permission_overrides WHERE user_id=' . $factorId,
            'DELETE FROM erp_user_roles WHERE user_id=' . $factorId,
            'DELETE FROM erp_user_module_access WHERE user_id=' . $factorId,
            'DELETE FROM erp_user_brand_access WHERE user_id=' . $factorId,
            'DELETE FROM erp_users WHERE id=' . $factorId,
        ) as $sql) { rsbf_query($erp, $sql); }
        foreach (array(
            'DELETE FROM user_asset_verification_logs WHERE user_id=' . $factorId,
            'DELETE p FROM user_bank_account_purposes p JOIN user_bank_accounts b ON b.id=p.bank_account_id WHERE b.user_id=' . $factorId,
            'DELETE f FROM user_document_files f JOIN user_documents d ON d.id=f.document_id WHERE d.user_id=' . $factorId,
            'DELETE FROM user_documents WHERE user_id=' . $factorId,
            'DELETE FROM user_bank_accounts WHERE user_id=' . $factorId,
            'DELETE FROM users WHERE id=' . $factorId,
        ) as $sql) { rsbf_query($factor, $sql); }
    }

    $remaining = array(
        'factor' => $email !== '' ? (int) (rsbf_one($factor, "SELECT COUNT(*) c FROM users WHERE email='" . rsbf_escape($factor, $email) . "'")['c'] ?? 0) : 0,
        'erp' => $factorId > 0 ? (int) (rsbf_one($erp, 'SELECT COUNT(*) c FROM erp_users WHERE id=' . $factorId)['c'] ?? 0) : 0,
        'hrms' => $hrmsId > 0 ? (int) (rsbf_one($hrms, 'SELECT COUNT(*) c FROM hrms_users WHERE id=' . $hrmsId)['c'] ?? 0) : 0,
    );
    $factor->close(); $erp->close(); $hrms->close();
    if (array_sum($remaining) === 0 && is_file($statePath)) { unlink($statePath); }
    return $remaining;
}

if ($action === 'cleanup') {
    echo json_encode(array('cleanup' => rsbf_cleanup($statePath)), JSON_PRETTY_PRINT) . PHP_EOL;
    exit(0);
}

if ($action === 'grant-manage' || $action === 'grant-ui-audit') {
    $raw = is_file($statePath) ? file_get_contents($statePath) : '';
    $state = is_string($raw) ? json_decode($raw, true) : array();
    $hrmsId = is_array($state) ? (int) ($state['hrms_id'] ?? 0) : 0;
    if ($hrmsId <= 0) { throw new RuntimeException('Active browser fixture state is unavailable.'); }
    $hrms = rsbf_db('hrms_db');
    try {
        $where = $action === 'grant-ui-audit'
            ? "status='active' AND (permission_key LIKE 'recruitment.%' OR permission_key LIKE 'talent.%' OR permission_key='users.view')"
            : "status='active' AND permission_key='recruitment.setup.manage'";
        $permissions = rsbf_query($hrms, 'SELECT id FROM hrms_permissions WHERE ' . $where);
        $permissionIds = array();
        while ($permission = $permissions->fetch_assoc()) { $permissionIds[] = (int) $permission['id']; }
        $permissions->free();
        if (empty($permissionIds)) { throw new RuntimeException('Required browser-audit permissions are unavailable.'); }
        $reason = $action === 'grant-ui-audit' ? 'Recruitment UI acceptance validation' : 'Recruitment Setup browser dialog validation';
        foreach ($permissionIds as $permissionId) {
            rsbf_query(
                $hrms,
                "INSERT INTO hrms_user_permission_overrides (brand_id,user_id,permission_id,allowed,reason,created_at)
                 VALUES (1,{$hrmsId},{$permissionId},1,'" . rsbf_escape($hrms, $reason) . "',NOW())
                 ON DUPLICATE KEY UPDATE allowed=1,reason='" . rsbf_escape($hrms, $reason) . "'"
            );
        }
        echo json_encode(array('granted' => true, 'hrms_id' => $hrmsId, 'permission_count' => count($permissionIds)), JSON_UNESCAPED_SLASHES) . PHP_EOL;
    } finally {
        $hrms->close();
    }
    exit(0);
}

if ($action !== 'create') {
    fwrite(STDERR, 'Usage: php manage_browser_fixture.php create|grant-manage|grant-ui-audit|cleanup' . PHP_EOL);
    exit(2);
}

if (is_file($statePath)) {
    $left = rsbf_cleanup($statePath);
    if (array_sum($left) !== 0) { throw new RuntimeException('Previous browser fixture cleanup failed.'); }
}

$state = array('created_at' => date(DATE_ATOM), 'factor_id' => 0, 'hrms_id' => 0, 'email' => '');
$factor = null; $erp = null; $hrms = null;
try {
    $factor = rsbf_db('factor_db2');
    $erp = rsbf_db('erp_db');
    $hrms = rsbf_db('hrms_db');
    $prefix = 'rs-browser-' . date('Ymd-His') . '-' . substr(bin2hex(random_bytes(4)), 0, 8);
    $email = strtolower($prefix . '@example.test');
    $password = 'RsBrowser!' . substr(bin2hex(random_bytes(8)), 0, 12);
    $phone = '9' . str_pad((string) (hexdec(substr(hash('sha256', $email), 0, 8)) % 1000000000), 9, '0', STR_PAD_LEFT);
    $hash = password_hash($password, PASSWORD_BCRYPT);
    rsbf_query($factor, "INSERT INTO users (first_name,last_name,user_type,user_type_1,email,password,status,disable_login,deleted,phone,created_at) VALUES ('RSBrowser','Setup','User','staff','" . rsbf_escape($factor, $email) . "','" . rsbf_escape($factor, $hash) . "','active',0,0,'" . rsbf_escape($factor, $phone) . "',NOW())");
    $factorId = (int) $factor->insert_id;
    $state['factor_id'] = $factorId;
    $state['email'] = $email;
    rsbf_save($statePath, $state);

    if (!empty(rsbf_one($erp, 'SELECT id FROM erp_users WHERE id=' . $factorId))) { throw new RuntimeException('Factor/ERP identity collision.'); }
    rsbf_query($erp, "INSERT INTO erp_users (id,external_user_id,identity_source,external_email,display_name,first_name,last_name,email,phone,user_type,status,last_synced_at,created_at) VALUES ({$factorId},{$factorId},'efactor','" . rsbf_escape($erp, $email) . "','Recruitment Setup Browser','RSBrowser','Setup','" . rsbf_escape($erp, $email) . "','" . rsbf_escape($erp, $phone) . "','employee','active',NOW(),NOW())");
    rsbf_query($erp, "INSERT INTO erp_user_brand_access (user_id,brand_id,access_status,is_default,created_at) VALUES ({$factorId},1,'active',1,NOW())");
    rsbf_query($erp, "INSERT INTO erp_user_module_access (user_id,brand_id,module_key,access_status,access_level,created_at) VALUES ({$factorId},1,'hrms','active','manager',NOW())");

    $org = rsbf_one($hrms, "SELECT b.id branch_id,d.id department_id,g.id designation_id FROM hrms_branches b JOIN hrms_departments d ON d.brand_id=b.brand_id AND d.status='active' JOIN hrms_designations g ON g.brand_id=d.brand_id AND g.department_id=d.id AND g.status='active' WHERE b.brand_id=1 AND b.status='active' ORDER BY b.id,d.id,g.id LIMIT 1");
    if (empty($org['branch_id']) || empty($org['department_id']) || empty($org['designation_id'])) { throw new RuntimeException('Brand organization references unavailable.'); }
    $employeeCode = 'RSB-' . $factorId;
    rsbf_query($hrms, "INSERT INTO hrms_users (brand_id,branch_id,department_id,designation_id,external_user_id,factor_user_id,external_email,employee_code,first_name,last_name,display_name,work_email,mobile,user_type,can_login,joining_date,employment_type,employment_stage,main_user_sync_status,main_user_synced_at,factor_verified_at,status,created_at) VALUES (1," . (int) $org['branch_id'] . ',' . (int) $org['department_id'] . ',' . (int) $org['designation_id'] . ",{$factorId},{$factorId},'" . rsbf_escape($hrms, $email) . "','" . rsbf_escape($hrms, $employeeCode) . "','RSBrowser','Setup','Recruitment Setup Browser','" . rsbf_escape($hrms, $email) . "','" . rsbf_escape($hrms, $phone) . "','employee',1,CURDATE(),'full_time','confirmed','synced',NOW(),NOW(),'active',NOW())");
    $hrmsId = (int) $hrms->insert_id;
    $state['hrms_id'] = $hrmsId;
    rsbf_save($statePath, $state);

    $role = rsbf_one($hrms, "SELECT id FROM hrms_roles WHERE role_key='employee' AND status='active' ORDER BY id LIMIT 1");
    $permission = rsbf_one($hrms, "SELECT id FROM hrms_permissions WHERE permission_key='recruitment.setup.view' AND status='active' LIMIT 1");
    if (empty($role['id']) || empty($permission['id'])) { throw new RuntimeException('Required HRMS role/permission unavailable.'); }
    rsbf_query($hrms, "INSERT INTO hrms_user_roles (brand_id,branch_id,user_id,role_id,is_primary,status,created_at) VALUES (1," . (int) $org['branch_id'] . ",{$hrmsId}," . (int) $role['id'] . ",1,'active',NOW())");
    rsbf_query($hrms, "INSERT INTO hrms_user_permission_overrides (brand_id,user_id,permission_id,allowed,reason,created_at) VALUES (1,{$hrmsId}," . (int) $permission['id'] . ",1,'Recruitment Setup browser validation',NOW())");

    echo json_encode(array('email' => $email, 'password' => $password, 'state' => $statePath), JSON_UNESCAPED_SLASHES) . PHP_EOL;
} catch (Throwable $exception) {
    try { rsbf_cleanup($statePath); } catch (Throwable $ignored) {}
    fwrite(STDERR, get_class($exception) . ': ' . $exception->getMessage() . PHP_EOL);
    exit(1);
} finally {
    if ($factor instanceof mysqli) { $factor->close(); }
    if ($erp instanceof mysqli) { $erp->close(); }
    if ($hrms instanceof mysqli) { $hrms->close(); }
}
