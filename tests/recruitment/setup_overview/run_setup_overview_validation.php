<?php

/**
 * Recruitment Setup overview validation against the running AMPPS application.
 *
 * Creates two uniquely prefixed, bcrypt-protected authentication fixtures and
 * one cross-brand source decoy, then removes them in referential reverse order.
 * No Recruitment business record is modified.
 * PHP 7.4 compatible.
 */

$root = require dirname(__DIR__, 2) . '/appraisals/e2e/bootstrap.php';

use App\Models\HRMS\Recruitment\RecruitmentSetupModel;

$baseUrl = getenv('HRMS_BASE') ?: 'http://localhost/index.php';
$prefix = 'rs-setup-' . date('Ymd-His') . '-' . substr(bin2hex(random_bytes(4)), 0, 8);
$password = 'RsSetup!' . substr(bin2hex(random_bytes(8)), 0, 12);
$cloneName = 'codex_hrms_recruitment_setup_' . date('Ymd_His') . '_' . substr(bin2hex(random_bytes(3)), 0, 6);
$results = array();
$factorIds = array();
$hrmsIds = array();
$cookieFiles = array();
$decoySourceId = 0;
$cloneCreated = false;

function rs_record(array &$results, string $name, bool $passed, array $detail = array()): void
{
    $results[] = array(
        'name' => $name,
        'status' => $passed ? 'PASS' : 'FAIL',
        'detail' => $detail,
    );
    echo ($passed ? 'PASS' : 'FAIL') . ' ' . $name . PHP_EOL;
}

function rs_db(string $database): mysqli
{
    $db = new mysqli('127.0.0.1', 'root', 'mysql', $database, 3306);
    if ($db->connect_errno) {
        throw new RuntimeException($database . ': ' . $db->connect_error);
    }
    $db->set_charset('utf8mb4');
    return $db;
}

function rs_query(mysqli $db, string $sql)
{
    $result = $db->query($sql);
    if ($result === false) {
        throw new RuntimeException($db->error . ' SQL=' . $sql);
    }
    return $result;
}

function rs_one(mysqli $db, string $sql): array
{
    $result = rs_query($db, $sql);
    if ($result === true) {
        return array();
    }
    $row = $result->fetch_assoc();
    $result->free();
    return is_array($row) ? $row : array();
}

function rs_escape(mysqli $db, $value): string
{
    return $db->real_escape_string((string) $value);
}

function rs_http(string $method, string $url, string $cookieFile = '', $body = null, array $headers = array(), bool $follow = false): array
{
    $handle = curl_init($url);
    $requestHeaders = array_merge(array('Accept: application/json, text/html, */*'), $headers);
    $options = array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $requestHeaders,
        CURLOPT_TIMEOUT => 45,
        CURLOPT_FOLLOWLOCATION => $follow,
        CURLOPT_MAXREDIRS => 5,
    );
    if ($cookieFile !== '') {
        $options[CURLOPT_COOKIEJAR] = $cookieFile;
        $options[CURLOPT_COOKIEFILE] = $cookieFile;
    }
    if ($body !== null) {
        $options[CURLOPT_POSTFIELDS] = $body;
    }
    curl_setopt_array($handle, $options);
    $raw = curl_exec($handle);
    $code = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
    $headerSize = (int) curl_getinfo($handle, CURLINFO_HEADER_SIZE);
    $error = curl_error($handle);
    curl_close($handle);
    return array(
        'code' => $code,
        'headers' => substr((string) $raw, 0, $headerSize),
        'body' => substr((string) $raw, $headerSize),
        'error' => $error,
    );
}

function rs_login(string $baseUrl, string $email, string $password, string $cookieFile): array
{
    return rs_http(
        'POST',
        rtrim($baseUrl, '/') . '/signin/authenticate',
        $cookieFile,
        http_build_query(array('email' => $email, 'password' => $password, 'user_type' => 'User')),
        array('Content-Type: application/x-www-form-urlencoded'),
        true
    );
}

function rs_create_persona(mysqli $factor, mysqli $erp, mysqli $hrms, string $prefix, string $label, string $password, bool $allowSetup): array
{
    $email = strtolower($prefix . '-' . $label . '@example.test');
    $phone = '9' . str_pad((string) (hexdec(substr(hash('sha256', $email), 0, 8)) % 1000000000), 9, '0', STR_PAD_LEFT);
    $hash = password_hash($password, PASSWORD_BCRYPT);
    rs_query(
        $factor,
        "INSERT INTO users (first_name,last_name,user_type,user_type_1,email,password,status,disable_login,deleted,phone,created_at)
         VALUES ('RSSetup','" . rs_escape($factor, ucfirst($label)) . "','User','staff','" . rs_escape($factor, $email)
        . "','" . rs_escape($factor, $hash) . "','active',0,0,'" . rs_escape($factor, $phone) . "',NOW())"
    );
    $factorId = (int) $factor->insert_id;
    if ($factorId <= 0 || !empty(rs_one($erp, 'SELECT id FROM erp_users WHERE id=' . $factorId))) {
        throw new RuntimeException('Disposable Factor/ERP identity collision.');
    }

    $display = 'Recruitment Setup ' . ucfirst($label);
    rs_query(
        $erp,
        "INSERT INTO erp_users
         (id,external_user_id,identity_source,external_email,display_name,first_name,last_name,email,phone,user_type,status,last_synced_at,created_at)
         VALUES ({$factorId},{$factorId},'efactor','" . rs_escape($erp, $email) . "','" . rs_escape($erp, $display)
        . "','RSSetup','" . rs_escape($erp, ucfirst($label)) . "','" . rs_escape($erp, $email) . "','"
        . rs_escape($erp, $phone) . "','employee','active',NOW(),NOW())"
    );
    rs_query($erp, "INSERT INTO erp_user_brand_access (user_id,brand_id,access_status,is_default,created_at) VALUES ({$factorId},1,'active',1,NOW())");
    rs_query($erp, "INSERT INTO erp_user_module_access (user_id,brand_id,module_key,access_status,access_level,created_at) VALUES ({$factorId},1,'hrms','active','manager',NOW())");

    $org = rs_one(
        $hrms,
        "SELECT b.id branch_id,d.id department_id,g.id designation_id
         FROM hrms_branches b
         JOIN hrms_departments d ON d.brand_id=b.brand_id AND d.status='active'
         JOIN hrms_designations g ON g.brand_id=d.brand_id AND g.department_id=d.id AND g.status='active'
         WHERE b.brand_id=1 AND b.status='active' ORDER BY b.id,d.id,g.id LIMIT 1"
    );
    if (empty($org['branch_id']) || empty($org['department_id']) || empty($org['designation_id'])) {
        throw new RuntimeException('Brand 1 organization references are unavailable for the authentication fixture.');
    }
    $employeeCode = strtoupper(str_replace('-', '', substr($prefix, -18))) . strtoupper(substr($label, 0, 3));
    rs_query(
        $hrms,
        "INSERT INTO hrms_users
         (brand_id,branch_id,department_id,designation_id,external_user_id,factor_user_id,external_email,employee_code,
          first_name,last_name,display_name,work_email,mobile,user_type,can_login,joining_date,employment_type,
          employment_stage,main_user_sync_status,main_user_synced_at,factor_verified_at,status,created_at)
         VALUES (1," . (int) $org['branch_id'] . ',' . (int) $org['department_id'] . ',' . (int) $org['designation_id']
        . ",{$factorId},{$factorId},'" . rs_escape($hrms, $email) . "','" . rs_escape($hrms, $employeeCode)
        . "','RSSetup','" . rs_escape($hrms, ucfirst($label)) . "','" . rs_escape($hrms, $display) . "','"
        . rs_escape($hrms, $email) . "','" . rs_escape($hrms, $phone)
        . "','employee',1,CURDATE(),'full_time','confirmed','synced',NOW(),NOW(),'active',NOW())"
    );
    $hrmsId = (int) $hrms->insert_id;
    $role = rs_one($hrms, "SELECT id FROM hrms_roles WHERE role_key='employee' AND status='active' ORDER BY id LIMIT 1");
    if (empty($role['id'])) {
        throw new RuntimeException('Employee role is unavailable.');
    }
    rs_query(
        $hrms,
        "INSERT INTO hrms_user_roles (brand_id,branch_id,user_id,role_id,is_primary,status,created_at)
         VALUES (1," . (int) $org['branch_id'] . ",{$hrmsId}," . (int) $role['id'] . ",1,'active',NOW())"
    );
    if ($allowSetup) {
        $permission = rs_one($hrms, "SELECT id FROM hrms_permissions WHERE permission_key='recruitment.setup.view' AND status='active' LIMIT 1");
        if (empty($permission['id'])) {
            throw new RuntimeException('recruitment.setup.view permission is unavailable.');
        }
        rs_query(
            $hrms,
            "INSERT INTO hrms_user_permission_overrides (brand_id,user_id,permission_id,allowed,reason,created_at)
             VALUES (1,{$hrmsId}," . (int) $permission['id'] . ",1,'Recruitment Setup overview validation',NOW())"
        );
    }

    return array('factor_id' => $factorId, 'hrms_id' => $hrmsId, 'email' => $email);
}

function rs_warning_sections(array $warnings): array
{
    $sections = array();
    foreach ($warnings as $warning) {
        if (is_array($warning) && !empty($warning['section'])) {
            $sections[] = (string) $warning['section'];
        }
    }
    return $sections;
}

$factor = null;
$erp = null;
$hrms = null;
$server = null;

try {
    $factor = rs_db('factor_db2');
    $erp = rs_db('erp_db');
    $hrms = rs_db('hrms_db');
    $server = new mysqli('127.0.0.1', 'root', 'mysql', '', 3306);
    if ($server->connect_errno) {
        throw new RuntimeException($server->connect_error);
    }

    rs_record($results, 'class_load', class_exists(RecruitmentSetupModel::class));
    $setupView = file_get_contents($root . '/app/Views/Hrms/pages/recruitment/setup.php');
    rs_record(
        $results,
        'view_only_actions_hidden',
        is_string($setupView)
            && strpos($setupView, "<?php if (!empty(\$can_manage_recruitment_forms) || !empty(\$can_manage_recruitment_setup)): ?>") !== false
            && strpos($setupView, "<?php if (!empty(\$can_manage_recruitment_interview_kits) || !empty(\$can_manage_recruitment_setup)): ?>") !== false
            && strpos($setupView, "can('forms')?") !== false
            && strpos($setupView, "can('scorecards')?") !== false
    );

    $productionModel = new RecruitmentSetupModel($hrms);
    $production = $productionModel->overview(1);
    $requiredModelKeys = array(
        'careers', 'workflows', 'interview_kits', 'offer_templates', 'communications',
        'onboarding_ack_templates', 'referral_policy', 'sources', 'sla_rules', '_warnings',
    );
    $missingModelKeys = array_values(array_diff($requiredModelKeys, array_keys($production)));
    rs_record($results, 'real_database_overview', empty($missingModelKeys), array(
        'missing_keys' => $missingModelKeys,
        'source_count' => count($production['sources'] ?? array()),
        'sla_count' => count($production['sla_rules'] ?? array()),
        'warnings' => $production['_warnings'] ?? array(),
    ));

    $empty = $productionModel->overview(999999);
    rs_record(
        $results,
        'empty_brand_state',
        is_array($empty['careers'] ?? null)
            && empty($empty['workflows'])
            && empty($empty['interview_kits'])
            && empty($empty['offer_templates'])
            && empty($empty['communications'])
            && empty($empty['sources'])
            && empty($empty['sla_rules'])
    );
    rs_record($results, 'json_encoding', json_encode($production) !== false, array('json_error' => json_last_error_msg()));

    rs_query($server, 'CREATE DATABASE `' . $cloneName . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $cloneCreated = true;
    $clone = rs_db($cloneName);
    rs_query($clone, 'CREATE TABLE hrms_recruitment_sources (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, source_label VARCHAR(140), PRIMARY KEY(id)) ENGINE=InnoDB');
    $isolatedModel = new RecruitmentSetupModel($clone);
    $isolated = $isolatedModel->overview(1);
    $warningSections = rs_warning_sections($isolated['_warnings'] ?? array());
    rs_record(
        $results,
        'optional_section_isolation',
        is_array($isolated['careers'] ?? null)
            && is_array($isolated['offer_templates'] ?? null)
            && in_array('recruitment sources', $warningSections, true)
            && in_array('referral departments', $warningSections, true),
        array('warning_sections' => $warningSections)
    );
    $clone->close();

    $admin = rs_create_persona($factor, $erp, $hrms, $prefix, 'admin', $password, true);
    $viewer = rs_create_persona($factor, $erp, $hrms, $prefix, 'viewer', $password, false);
    $factorIds = array($admin['factor_id'], $viewer['factor_id']);
    $hrmsIds = array($admin['hrms_id'], $viewer['hrms_id']);

    $decoyKey = strtolower(str_replace('-', '_', $prefix)) . '_brand2';
    rs_query(
        $hrms,
        "INSERT INTO hrms_recruitment_sources (brand_id,source_key,source_label,source_type,status,created_at)
         VALUES (2,'" . rs_escape($hrms, $decoyKey) . "','" . rs_escape($hrms, $prefix . ' BRAND2 DECOY') . "','other','active',NOW())"
    );
    $decoySourceId = (int) $hrms->insert_id;

    $adminCookie = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $prefix . '-admin-cookie.txt';
    $viewerCookie = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $prefix . '-viewer-cookie.txt';
    $cookieFiles = array($adminCookie, $viewerCookie);

    $unauthenticated = rs_http('GET', $baseUrl . '/hrms/admin/recruitment/setup/overview');
    rs_record($results, 'unauthenticated_request', $unauthenticated['code'] === 302, array('code' => $unauthenticated['code']));

    $adminLogin = rs_login($baseUrl, $admin['email'], $password, $adminCookie);
    rs_http('GET', $baseUrl . '/dashboard/view', $adminCookie, null, array(), true);
    $adminShell = rs_http('GET', $baseUrl . '/hrms/admin', $adminCookie, null, array(), true);
    $adminOverview = rs_http(
        'GET',
        $baseUrl . '/hrms/admin/recruitment/setup/overview',
        $adminCookie,
        null,
        array('Accept: application/json', 'X-Requested-With: XMLHttpRequest')
    );
    $adminJson = json_decode((string) $adminOverview['body'], true);
    $apiData = is_array($adminJson['data'] ?? null) ? $adminJson['data'] : array();
    $requiredApiKeys = array(
        'careers', 'application_forms', 'workflows', 'interview_kits', 'offer_templates',
        'onboarding_ack_templates', 'communications', 'referral_policy', 'sources', 'sla_rules',
    );
    $missingApiKeys = array_values(array_diff($requiredApiKeys, array_keys($apiData)));
    rs_record($results, 'authenticated_overview_http_200', $adminLogin['code'] === 200 && $adminShell['code'] === 200 && $adminOverview['code'] === 200 && !empty($adminJson['success']), array(
        'login_code' => $adminLogin['code'],
        'shell_code' => $adminShell['code'],
        'overview_code' => $adminOverview['code'],
        'missing_keys' => $missingApiKeys,
    ));
    rs_record($results, 'api_contract', empty($missingApiKeys), array('keys' => array_keys($apiData)));
    rs_record($results, 'real_setup_data', count($apiData['sources'] ?? array()) > 0 && count($apiData['sla_rules'] ?? array()) > 0, array(
        'sources' => count($apiData['sources'] ?? array()),
        'sla_rules' => count($apiData['sla_rules'] ?? array()),
        'application_form_templates' => count($apiData['application_forms']['templates'] ?? array()),
    ));

    $repeat = rs_http(
        'GET',
        $baseUrl . '/hrms/admin/recruitment/setup/overview',
        $adminCookie,
        null,
        array('Accept: application/json', 'X-Requested-With: XMLHttpRequest')
    );
    $repeatJson = json_decode((string) $repeat['body'], true);
    rs_record($results, 'repeated_overview', $repeat['code'] === 200 && !empty($repeatJson['success']));

    $brandProbe = rs_http(
        'GET',
        $baseUrl . '/hrms/admin/recruitment/setup/overview?hrms_brand_id=2',
        $adminCookie,
        null,
        array('Accept: application/json', 'X-Requested-With: XMLHttpRequest')
    );
    $brandJson = json_decode((string) $brandProbe['body'], true);
    rs_record(
        $results,
        'unauthorized_brand_isolation',
        $brandProbe['code'] === 200
            && !empty($brandJson['success'])
            && strpos((string) $brandProbe['body'], $prefix . ' BRAND2 DECOY') === false,
        array('code' => $brandProbe['code'], 'decoy_exposed' => strpos((string) $brandProbe['body'], $prefix . ' BRAND2 DECOY') !== false)
    );

    $viewerLogin = rs_login($baseUrl, $viewer['email'], $password, $viewerCookie);
    rs_http('GET', $baseUrl . '/dashboard/view', $viewerCookie, null, array(), true);
    rs_http('GET', $baseUrl . '/hrms/admin', $viewerCookie, null, array(), true);
    $denied = rs_http(
        'GET',
        $baseUrl . '/hrms/admin/recruitment/setup/overview',
        $viewerCookie,
        null,
        array('Accept: application/json', 'X-Requested-With: XMLHttpRequest')
    );
    $deniedJson = json_decode((string) $denied['body'], true);
    rs_record($results, 'unauthorized_permission_403', $viewerLogin['code'] === 200 && $denied['code'] === 403 && empty($deniedJson['success']), array('code' => $denied['code']));
} catch (Throwable $exception) {
    rs_record($results, 'harness_exception', false, array(
        'class' => get_class($exception),
        'message' => $exception->getMessage(),
        'file' => $exception->getFile(),
        'line' => $exception->getLine(),
    ));
} finally {
    if ($hrms instanceof mysqli) {
        if ($decoySourceId > 0) {
            rs_query($hrms, 'DELETE FROM hrms_recruitment_sources WHERE id=' . $decoySourceId . " AND source_label='" . rs_escape($hrms, $prefix . ' BRAND2 DECOY') . "'");
        }
        if (!empty($hrmsIds)) {
            $list = implode(',', array_map('intval', $hrmsIds));
            foreach (array(
                "DELETE FROM hrms_audit_logs WHERE user_id IN ({$list})",
                "DELETE FROM hrms_user_permission_overrides WHERE user_id IN ({$list})",
                "DELETE FROM hrms_user_roles WHERE user_id IN ({$list})",
                "DELETE FROM hrms_users WHERE id IN ({$list})",
            ) as $sql) {
                rs_query($hrms, $sql);
            }
        }
    }
    if ($erp instanceof mysqli && !empty($factorIds)) {
        $list = implode(',', array_map('intval', $factorIds));
        foreach (array(
            "DELETE FROM erp_user_permission_overrides WHERE user_id IN ({$list})",
            "DELETE FROM erp_user_roles WHERE user_id IN ({$list})",
            "DELETE FROM erp_user_module_access WHERE user_id IN ({$list})",
            "DELETE FROM erp_user_brand_access WHERE user_id IN ({$list})",
            "DELETE FROM erp_users WHERE id IN ({$list})",
        ) as $sql) {
            rs_query($erp, $sql);
        }
    }
    if ($factor instanceof mysqli && !empty($factorIds)) {
        $list = implode(',', array_map('intval', $factorIds));
        foreach (array(
            "DELETE FROM user_asset_verification_logs WHERE user_id IN ({$list})",
            "DELETE p FROM user_bank_account_purposes p JOIN user_bank_accounts b ON b.id=p.bank_account_id WHERE b.user_id IN ({$list})",
            "DELETE f FROM user_document_files f JOIN user_documents d ON d.id=f.document_id WHERE d.user_id IN ({$list})",
            "DELETE FROM user_documents WHERE user_id IN ({$list})",
            "DELETE FROM user_bank_accounts WHERE user_id IN ({$list})",
            "DELETE FROM users WHERE id IN ({$list})",
        ) as $sql) {
            rs_query($factor, $sql);
        }
    }
    if ($server instanceof mysqli && $cloneCreated) {
        rs_query($server, 'DROP DATABASE IF EXISTS `' . $cloneName . '`');
    }
    foreach ($cookieFiles as $cookieFile) {
        if (is_string($cookieFile) && strpos($cookieFile, sys_get_temp_dir() . DIRECTORY_SEPARATOR . $prefix) === 0 && is_file($cookieFile)) {
            unlink($cookieFile);
        }
    }
    if ($factor instanceof mysqli) { $factor->close(); }
    if ($erp instanceof mysqli) { $erp->close(); }
    if ($hrms instanceof mysqli) { $hrms->close(); }
    if ($server instanceof mysqli) { $server->close(); }
}

$pass = 0;
$fail = 0;
foreach ($results as $result) {
    if ($result['status'] === 'PASS') { $pass++; } else { $fail++; }
}
echo 'SUMMARY ' . json_encode(array('PASS' => $pass, 'FAIL' => $fail, 'results' => $results), JSON_UNESCAPED_SLASHES) . PHP_EOL;
exit($fail > 0 ? 1 : 0);
