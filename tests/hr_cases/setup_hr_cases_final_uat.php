<?php
/**
 * HR Cases FINAL disposable UAT fixtures.
 * Prefix: HRCASE-FINAL-UAT-20260808-<RUNID>-
 * PHP 7.4 compatible. MUST be cleaned after browser UAT.
 *
 * Creates personas + seed cases for browser workflows. Never reuse MANUAL prefix.
 */
$root = dirname(__DIR__, 2);
require $root . '/tests/appraisals/e2e/bootstrap.php';

use App\Models\HRMS\HrCases\HrCaseModel;
use App\Services\HRMS\HrCases\HrCaseDecisionService;
use App\Services\HRMS\HrCases\HrCaseInvestigationService;
use App\Services\HRMS\HrCases\HrCaseStateMachineService;
use Config\ERP_Database;
use Config\HRMS_Database;

$RUNID = getenv('HRCASE_FINAL_RUNID') ?: substr(md5(uniqid((string) mt_rand(), true)), 0, 6);
$PREFIX = 'HRCASE-FINAL-UAT-20260808-' . $RUNID . '-';
$BRAND = 1;
$OUT = $root . '/writable/hr-cases-final-uat';
$BASE = getenv('HRMS_BASE') ?: 'http://localhost/index.php';
$PASSWORD = 'FinalUat!Hr08';
// employee_code column is short; keep display_name on full PREFIX for cleanup scoping.
$CODE_PREFIX = 'FU' . $RUNID . '-';

if (!is_dir($OUT)) {
    mkdir($OUT, 0770, true);
}

$hrms = HRMS_Database::connect();
$erp = ERP_Database::connect();
$factor = new mysqli('127.0.0.1', 'root', 'mysql', 'factor_db2', 3306);
if ($factor->connect_errno) {
    fwrite(STDERR, "SETUP BLOCKED: Factor DB connect failed\n");
    exit(2);
}

$created = array(
    'factor_users' => array(),
    'erp_users' => array(),
    'erp_access' => array(),
    'erp_brand_access' => array(),
    'hrms_users' => array(),
    'permission_overrides' => array(),
    'departments' => array(),
    'cases' => array(),
    'password' => $PASSWORD,
);

function mdb(mysqli $db, $sql, array $p = array())
{
    $st = $db->prepare($sql);
    if (!$st) {
        throw new RuntimeException($db->error . ' :: ' . $sql);
    }
    if ($p) {
        $t = '';
        foreach ($p as $v) {
            $t .= is_int($v) ? 'i' : (is_float($v) ? 'd' : 's');
        }
        $st->bind_param($t, ...$p);
    }
    if (!$st->execute()) {
        $m = $st->error;
        $st->close();
        throw new RuntimeException($m);
    }
    return $st;
}

function mone(mysqli $db, $sql, array $p = array())
{
    $st = mdb($db, $sql, $p);
    $r = $st->get_result();
    $row = $r ? ($r->fetch_assoc() ?: array()) : array();
    $st->close();
    return $row;
}

function mall(mysqli $db, $sql, array $p = array())
{
    $st = mdb($db, $sql, $p);
    $r = $st->get_result();
    $rows = array();
    if ($r) {
        while ($row = $r->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    $st->close();
    return $rows;
}

function mins(mysqli $db, $sql, array $p = array())
{
    $st = mdb($db, $sql, $p);
    $id = (int) $db->insert_id;
    $st->close();
    return $id;
}

function mrollback_setup(mysqli $hrms, mysqli $erp, mysqli $factor, array $created, string $PREFIX)
{
    echo "Rolling back incomplete setup...\n";
    foreach (($created['cases'] ?? array()) as $caseId) {
        $caseId = (int) $caseId;
        if ($caseId <= 0) {
            continue;
        }
        foreach (array(
            'hrms_hr_case_notifications', 'hrms_hr_case_contact_attempts', 'hrms_hr_case_escalations',
            'hrms_hr_case_links', 'hrms_hr_case_approvals', 'hrms_hr_case_actions', 'hrms_hr_case_decisions',
            'hrms_hr_case_findings', 'hrms_hr_case_statements', 'hrms_hr_case_evidence', 'hrms_hr_case_events',
            'hrms_hr_case_participants',
        ) as $t) {
            $hrms->query('DELETE FROM ' . $t . ' WHERE case_id=' . $caseId);
        }
        mdb($hrms, 'DELETE FROM hrms_hr_cases WHERE id=?', array($caseId));
    }
    $left = mall($hrms, 'SELECT id FROM hrms_hr_cases WHERE title LIKE ?', array($PREFIX . '%'));
    foreach ($left as $row) {
        $cid = (int) $row['id'];
        foreach (array(
            'hrms_hr_case_notifications', 'hrms_hr_case_contact_attempts', 'hrms_hr_case_escalations',
            'hrms_hr_case_links', 'hrms_hr_case_approvals', 'hrms_hr_case_actions', 'hrms_hr_case_decisions',
            'hrms_hr_case_findings', 'hrms_hr_case_statements', 'hrms_hr_case_evidence', 'hrms_hr_case_events',
            'hrms_hr_case_participants',
        ) as $t) {
            $hrms->query('DELETE FROM ' . $t . ' WHERE case_id=' . $cid);
        }
        mdb($hrms, 'DELETE FROM hrms_hr_cases WHERE id=?', array($cid));
    }
    if (!empty($created['permission_overrides'])) {
        foreach ($created['permission_overrides'] as $oid) {
            mdb($hrms, 'DELETE FROM hrms_user_permission_overrides WHERE id=?', array((int) $oid));
        }
    }
    $users = mall($hrms, 'SELECT id FROM hrms_users WHERE display_name LIKE ?', array($PREFIX . '%'));
    foreach ($users as $u) {
        mdb($hrms, 'DELETE FROM hrms_user_permission_overrides WHERE user_id=?', array((int) $u['id']));
        mdb($hrms, 'DELETE FROM hrms_users WHERE id=?', array((int) $u['id']));
    }
    foreach (($created['departments'] ?? array()) as $did) {
        mdb($hrms, 'DELETE FROM hrms_departments WHERE id=? AND department_code LIKE ?', array((int) $did, $PREFIX . '%'));
    }
    foreach (($created['erp_access'] ?? array()) as $aid) {
        if ($aid > 0) {
            mdb($erp, 'DELETE FROM erp_user_module_access WHERE id=?', array((int) $aid));
        }
    }
    foreach (($created['erp_brand_access'] ?? array()) as $bid) {
        if ($bid > 0) {
            mdb($erp, 'DELETE FROM erp_user_brand_access WHERE id=?', array((int) $bid));
        }
    }
    foreach (($created['erp_users'] ?? array()) as $eid) {
        if ($eid > 0) {
            mdb($erp, "DELETE FROM erp_users WHERE id=? AND identity_source='test_fixture'", array((int) $eid));
        }
    }
    foreach (($created['factor_users'] ?? array()) as $fid) {
        if ($fid > 0) {
            mdb($factor, 'DELETE FROM users WHERE id=? AND email LIKE ?', array((int) $fid, strtolower(str_replace('-', '_', $PREFIX)) . '%'));
        }
    }
}

function ensurePerm(mysqli $hrms, $key, $module = 'hr_cases')
{
    $row = mone($hrms, 'SELECT id FROM hrms_permissions WHERE permission_key=? LIMIT 1', array($key));
    if (!empty($row['id'])) {
        return (int) $row['id'];
    }
    return mins(
        $hrms,
        'INSERT INTO hrms_permissions (permission_key,permission_name,module_key,description,status,created_at) VALUES (?,?,?,?,\'active\',NOW())',
        array($key, $key, $module, $key)
    );
}

function grantPerms(mysqli $hrms, int $userId, array $permIds, string $reason, array &$created)
{
    foreach ($permIds as $pid) {
        $pid = (int) $pid;
        if ($pid <= 0) {
            continue;
        }
        $exists = mone($hrms, 'SELECT id FROM hrms_user_permission_overrides WHERE brand_id=1 AND user_id=? AND permission_id=? LIMIT 1', array($userId, $pid));
        if (!empty($exists['id'])) {
            $created['permission_overrides'][] = (int) $exists['id'];
            continue;
        }
        $oid = mins(
            $hrms,
            'INSERT INTO hrms_user_permission_overrides (brand_id,user_id,permission_id,allowed,reason,created_at) VALUES (1,?,?,1,?,NOW())',
            array($userId, $pid, $reason)
        );
        if ($oid > 0) {
            $created['permission_overrides'][] = $oid;
        }
    }
}

function http_req($method, $url, $cookie, $body = null, array $headers = array())
{
    $ch = curl_init($url);
    $hdrs = array_merge(array('Accept: application/json, text/html, */*', 'X-Requested-With: XMLHttpRequest'), $headers);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 8,
        CURLOPT_COOKIEJAR => $cookie,
        CURLOPT_COOKIEFILE => $cookie,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $hdrs,
        CURLOPT_HEADER => true,
        CURLOPT_TIMEOUT => 45,
    ));
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $final = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    $hs = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    return array(
        'code' => $code,
        'url' => $final,
        'body' => substr((string) $raw, $hs),
    );
}

function login_ok($base, $email, $password, $cookie)
{
    if (is_file($cookie)) {
        @unlink($cookie);
    }
    http_req('GET', $base . '/signin', $cookie);
    $resp = http_req('POST', $base . '/signin/authenticate', $cookie, http_build_query(array(
        'email' => $email,
        'password' => $password,
        'user_type' => 'User',
    )), array('Content-Type: application/x-www-form-urlencoded'));
    return $resp['code'] >= 200 && $resp['code'] < 400 && strpos($resp['url'], '/signin') === false;
}

echo "=== HR Cases Manual UAT Setup ({$PREFIX}) ===" . PHP_EOL;

// Idempotent guard: if fully set up for THIS prefix, refresh manifests from state.
$stateFile = $OUT . '/state.json';
$existingAlice = mone($hrms, 'SELECT id FROM hrms_users WHERE display_name=? LIMIT 1', array($PREFIX . 'Alice'));
if (!empty($existingAlice['id']) && is_file($stateFile)) {
    echo "Existing FINAL UAT dataset detected for this prefix. Refreshing manifests from state.json (no recreate).\n";
    $state = json_decode(file_get_contents($stateFile), true);
    if (!is_array($state) || empty($state['personas'])) {
        fwrite(STDERR, "SETUP REQUIRES FIXES: state.json incomplete. Run cleanup_hr_cases_final_uat.php then re-run setup.\n");
        exit(1);
    }
    file_put_contents($OUT . '/FINAL_UAT_START_HERE.md', buildStartHere($state, $BASE));
    echo "FINAL UAT DATA READY — disposable (existing)\n";
    exit(0);
}
if (!empty($existingAlice['id']) && !is_file($stateFile)) {
    fwrite(STDERR, "SETUP REQUIRES FIXES: prefix users exist without state.json. Run cleanup_hr_cases_final_uat.php then re-run setup.\n");
    exit(1);
}

try {
    $passwordHash = password_hash($PASSWORD, PASSWORD_BCRYPT);

    $personaDefs = array(
        'alice' => array(
            'display' => $PREFIX . 'Alice',
            'tag' => 'Alice',
            'label' => 'Employee / complainant',
            'access' => 'viewer',
            'perms' => array(
                'requests.create', 'requests.view',
                'hr_cases.self.create', 'hr_cases.self.view',
                'exit.self.view',
            ),
            'purpose' => 'Grievance intake, resignation intake, toxic-colleague complainant, employee-visible checks',
        ),
        'bob' => array(
            'display' => $PREFIX . 'Bob',
            'tag' => 'Bob',
            'label' => 'Employee / subject',
            'access' => 'viewer',
            'perms' => array('hr_cases.self.view', 'requests.view'),
            'purpose' => 'Workplace conflict / misconduct subject; response testing',
        ),
        'manager' => array(
            'display' => $PREFIX . 'Manager',
            'tag' => 'Manager',
            'label' => 'Reporting Manager',
            'access' => 'manager',
            'perms' => array(
                'hr_cases.manager.create', 'hr_cases.manager.view',
                'requests.create', 'requests.view',
                'exit.manager.view', 'exit.manager.review', 'exit.self.view',
            ),
            'purpose' => 'Manager concerns, reporting scope, Exit manager review',
        ),
        'subject_manager' => array(
            'display' => $PREFIX . 'SubjectManager',
            'tag' => 'SubjectManager',
            'label' => 'Manager-as-subject',
            'access' => 'manager',
            'perms' => array(
                'hr_cases.manager.create', 'hr_cases.manager.view',
                'requests.create', 'requests.view',
                'exit.manager.view', 'exit.manager.review',
            ),
            'purpose' => 'Complaint against manager; must NOT see own subject case via hierarchy',
        ),
        'hr_ops' => array(
            'display' => $PREFIX . 'HROps',
            'tag' => 'HROps',
            'label' => 'HR Ops',
            'access' => 'manager',
            'perms' => array(
                'requests.manage', 'requests.view',
                'hr_cases.view', 'hr_cases.triage', 'hr_cases.assign',
                'hr_cases.investigate', 'hr_cases.evidence.manage', 'hr_cases.findings.manage',
                'hr_cases.decide', 'hr_cases.exit_referral', 'hr_cases.pip_referral',
                'exit.intake.convert', 'exit.cases.create', 'exit.cases.view', 'exit.cases.approve', 'exit.workbench.view',
            ),
            'purpose' => 'Intake, triage, assignment, operational handling (no HC permission)',
        ),
        'investigator' => array(
            'display' => $PREFIX . 'Investigator',
            'tag' => 'Investigator',
            'label' => 'HR Investigator',
            'access' => 'manager',
            'perms' => array(
                'hr_cases.view', 'hr_cases.investigate',
                'hr_cases.evidence.manage', 'hr_cases.findings.manage',
                'hr_cases.decide',
            ),
            'purpose' => 'Assigned investigation, evidence, statements, findings, recommendation',
        ),
        'normal_hr' => array(
            'display' => $PREFIX . 'NormalHR',
            'tag' => 'NormalHR',
            'label' => 'Normal HR (no confidential)',
            'access' => 'manager',
            'perms' => array(
                'hr_cases.view', 'hr_cases.triage', 'hr_cases.investigate', 'hr_cases.decide',
            ),
            'purpose' => 'Verify highly confidential cases are hidden/denied',
        ),
        'confidential_hr' => array(
            'display' => $PREFIX . 'ConfidentialHR',
            'tag' => 'ConfidentialHR',
            'label' => 'Confidential HR',
            'access' => 'manager',
            'perms' => array(
                'hr_cases.view', 'hr_cases.triage', 'hr_cases.assign', 'hr_cases.investigate',
                'hr_cases.confidential.view', 'hr_cases.evidence.manage', 'hr_cases.findings.manage',
                'hr_cases.decide',
            ),
            'purpose' => 'Restricted / highly confidential case access',
        ),
        'approver1' => array(
            'display' => $PREFIX . 'Approver1',
            'tag' => 'Approver1',
            'label' => 'HR Approver Level 1',
            'access' => 'manager',
            'perms' => array('hr_cases.view', 'hr_cases.approve', 'hr_cases.confidential.view'),
            'purpose' => 'Sequential approval Level 1',
        ),
        'approver2' => array(
            'display' => $PREFIX . 'Approver2',
            'tag' => 'Approver2',
            'label' => 'HR Approver Level 2',
            'access' => 'manager',
            'perms' => array('hr_cases.view', 'hr_cases.approve', 'hr_cases.confidential.view'),
            'purpose' => 'Sequential approval Level 2',
        ),
        'approver3' => array(
            'display' => $PREFIX . 'Approver3',
            'tag' => 'Approver3',
            'label' => 'HR Approver Level 3',
            'access' => 'manager',
            'perms' => array('hr_cases.view', 'hr_cases.approve', 'hr_cases.confidential.view'),
            'purpose' => 'Sequential approval Level 3',
        ),
        'hr_admin' => array(
            'display' => $PREFIX . 'HRAdmin',
            'tag' => 'HRAdmin',
            'label' => 'HR Admin',
            'access' => 'admin',
            'perms' => array(
                'hr_cases.manage',
                'requests.manage',
                'exit.manage', 'exit.intake.convert',
            ),
            'purpose' => 'Administrative visibility, settings/insights/audit',
        ),
        'no_access' => array(
            'display' => $PREFIX . 'NoAccess',
            'tag' => 'NoAccess',
            'label' => 'No-access user',
            'access' => 'viewer',
            'perms' => array(),
            'purpose' => 'HR Cases nav absent; direct URL/API denied',
        ),
        'absconding' => array(
            'display' => $PREFIX . 'AbscondingEmployee',
            'tag' => 'AbscondingEmployee',
            'label' => 'Absconding subject (no login required)',
            'access' => 'viewer',
            'perms' => array(),
            'purpose' => 'Subject of absconding investigation',
            'login' => false,
        ),
        'multi_a' => array(
            'display' => $PREFIX . 'MultiSubjectA',
            'tag' => 'MultiSubjectA',
            'label' => 'Multi-subject A',
            'access' => 'viewer',
            'perms' => array(),
            'purpose' => 'KNOWN_LIMITATION_DEMO subject A',
            'login' => false,
        ),
        'multi_b' => array(
            'display' => $PREFIX . 'MultiSubjectB',
            'tag' => 'MultiSubjectB',
            'label' => 'Multi-subject B',
            'access' => 'viewer',
            'perms' => array(),
            'purpose' => 'KNOWN_LIMITATION_DEMO subject B',
            'login' => false,
        ),
        'hc_subject' => array(
            'display' => $PREFIX . 'HCSubject',
            'tag' => 'HCSubject',
            'label' => 'Highly confidential subject',
            'access' => 'viewer',
            'perms' => array(),
            'purpose' => 'Subject of harassment HC case',
            'login' => false,
        ),
    );

    // Ensure permissions exist
    $permIds = array();
    $allKeys = array();
    foreach ($personaDefs as $def) {
        foreach ($def['perms'] as $k) {
            $allKeys[$k] = true;
        }
    }
    foreach (array_keys($allKeys) as $key) {
        $module = (strpos($key, 'exit.') === 0) ? 'exit' : ((strpos($key, 'requests.') === 0) ? 'requests' : 'hr_cases');
        $permIds[$key] = ensurePerm($hrms, $key, $module);
    }

    $personas = array();
    foreach ($personaDefs as $key => $def) {
        $email = strtolower(str_replace('-', '_', $PREFIX)) . $key . '@example.test';
        $needsLogin = !isset($def['login']) || $def['login'] !== false;

        $factorId = 0;
        $erpId = 0;
        $externalId = null;
        if ($needsLogin) {
            mins($factor, "INSERT INTO users (first_name,last_name,user_type,user_type_1,email,password,status,disable_login,deleted,phone,created_at)
                VALUES (?,?, 'User','staff',?,?, 'active',0,0,'9000000000',NOW())",
                array('ManualUat', $def['tag'], $email, $passwordHash));
            $factorId = (int) (mone($factor, 'SELECT id FROM users WHERE email=? ORDER BY id DESC LIMIT 1', array($email))['id'] ?? 0);
            if ($factorId <= 0) {
                throw new RuntimeException('Factor user create failed for ' . $key);
            }
            $created['factor_users'][] = $factorId;
            $erpId = $factorId;
            $existingErp = mone($erp, 'SELECT id FROM erp_users WHERE id=? LIMIT 1', array($erpId));
            if (empty($existingErp['id'])) {
                mins($erp, "INSERT INTO erp_users (id,external_user_id,identity_source,display_name,first_name,last_name,email,user_type,status,created_at)
                    VALUES (?,?, 'test_fixture',?,?,?,?, 'employee','active',NOW())",
                    array($erpId, $factorId, $def['display'], 'ManualUat', $def['tag'], $email));
            }
            $created['erp_users'][] = $erpId;

            $existingAccess = mone($erp, "SELECT id FROM erp_user_module_access WHERE user_id=? AND brand_id=1 AND module_key='hrms' LIMIT 1", array($erpId));
            if (empty($existingAccess['id'])) {
                $aid = mins($erp, "INSERT INTO erp_user_module_access (user_id,brand_id,module_key,access_status,access_level,created_at) VALUES (?,1,'hrms','active',?,NOW())", array($erpId, $def['access']));
                $created['erp_access'][] = $aid;
            } else {
                mdb($erp, "UPDATE erp_user_module_access SET access_status='active', access_level=? WHERE id=?", array($def['access'], (int) $existingAccess['id']));
                $created['erp_access'][] = (int) $existingAccess['id'];
            }
            $existingBrand = mone($erp, 'SELECT id FROM erp_user_brand_access WHERE user_id=? AND brand_id=1 LIMIT 1', array($erpId));
            if (empty($existingBrand['id'])) {
                $bid = mins($erp, "INSERT INTO erp_user_brand_access (user_id,brand_id,branch_id,access_status,is_default,created_at) VALUES (?,1,1,'active',1,NOW())", array($erpId));
                $created['erp_brand_access'][] = $bid;
            } else {
                $created['erp_brand_access'][] = (int) $existingBrand['id'];
            }
            $externalId = $factorId;
        }

        $code = $CODE_PREFIX . strtoupper($key);
        if (strlen($code) > 40) {
            $code = substr($code, 0, 40);
        }
        $canLogin = $needsLogin ? 1 : 0;
        $hrmsUserId = mins(
            $hrms,
            "INSERT INTO hrms_users (brand_id,external_user_id,employee_code,first_name,last_name,display_name,work_email,personal_email,user_type,can_login,joining_date,employment_type,employment_stage,status,created_at)
             VALUES (?,?,?,?,?,?,?,?, 'employee',?,?, 'full_time','confirmed','active',NOW())",
            array(
                $BRAND,
                $externalId,
                $code,
                'ManualUat',
                $def['tag'],
                $def['display'],
                $email,
                $email,
                $canLogin,
                date('Y-m-d', strtotime('-300 days')),
            )
        );
        if ($hrmsUserId <= 0) {
            $hrmsUserId = (int) (mone($hrms, 'SELECT id FROM hrms_users WHERE employee_code=? LIMIT 1', array($code))['id'] ?? 0);
        }
        if ($hrmsUserId <= 0) {
            throw new RuntimeException('HRMS user create failed for ' . $key);
        }
        $created['hrms_users'][] = $hrmsUserId;

        $pids = array();
        foreach ($def['perms'] as $pk) {
            $pids[] = $permIds[$pk];
        }
        grantPerms($hrms, $hrmsUserId, $pids, $PREFIX . 'grant', $created);

        $personas[$key] = array(
            'key' => $key,
            'display_name' => $def['display'],
            'label' => $def['label'],
            'email' => $email,
            'password' => $needsLogin ? $PASSWORD : null,
            'login_enabled' => $needsLogin,
            'factor_user_id' => $factorId,
            'erp_user_id' => $erpId,
            'hrms_user_id' => $hrmsUserId,
            'external_user_id' => $externalId,
            'brand_id' => $BRAND,
            'perms' => $def['perms'],
            'purpose' => $def['purpose'],
            'access_level' => $def['access'],
        );
        echo "Persona {$key}: hrms={$hrmsUserId} factor={$factorId}\n";
    }

    // Temporary department — no real manager override
    $deptId = mins(
        $hrms,
        "INSERT INTO hrms_departments (brand_id, branch_id, department_name, department_code, manager_user_id, description, status, created_at)
         VALUES (?, 1, ?, ?, ?, ?, 'active', NOW())",
        array(
            $BRAND,
            $PREFIX . 'Test Department',
            $PREFIX . 'DEPT',
            (int) $personas['manager']['hrms_user_id'],
            $PREFIX . 'Temporary department for Manual UAT reporting (Alice/Bob → Manager)',
        )
    );
    if ($deptId <= 0) {
        throw new RuntimeException('Unable to create temporary department');
    }
    $created['departments'][] = $deptId;
    mdb($hrms, 'UPDATE hrms_users SET department_id=? WHERE id IN (?,?,?)', array(
        $deptId,
        (int) $personas['alice']['hrms_user_id'],
        (int) $personas['bob']['hrms_user_id'],
        (int) $personas['manager']['hrms_user_id'],
    ));
    // SubjectManager in same brand but NOT Alice's reporting manager (separate for complaint-against-manager scenario)
    echo "Temp department id={$deptId} manager=Manager; Alice/Bob assigned.\n";

    $caseModel = new HrCaseModel();
    $sm = new HrCaseStateMachineService();
    $invest = new HrCaseInvestigationService();
    $decisionSvc = new HrCaseDecisionService();
    $hrOpsId = (int) $personas['hr_ops']['hrms_user_id'];
    $invId = (int) $personas['investigator']['hrms_user_id'];
    $confId = (int) $personas['confidential_hr']['hrms_user_id'];
    $aliceId = (int) $personas['alice']['hrms_user_id'];
    $bobId = (int) $personas['bob']['hrms_user_id'];
    $mgrSubId = (int) $personas['subject_manager']['hrms_user_id'];
    $mgrId = (int) $personas['manager']['hrms_user_id'];

    $cases = array();

    // MANUAL CASE 1 — intake only (no case)
    $cases['manual_1'] = array(
        'manual_case' => 1,
        'manifest_state' => 'READY_FOR_EMPLOYEE_INTAKE',
        'case_number' => null,
        'case_id' => null,
        'case_type' => 'grievance (via Requests)',
        'title' => '(not created — Alice will submit via Requests)',
        'reporter' => $PREFIX . 'Alice',
        'subject' => $PREFIX . 'Manager (suggested)',
        'severity' => '—',
        'confidentiality' => '—',
        'status' => 'NOT_CREATED',
        'next_persona' => 'alice',
        'next_action' => 'Login as Alice → Requests → create Grievance / HR Concern',
        'must_not_exist' => array('HR Case for this grievance', 'Exit for Alice'),
    );

    // MANUAL CASE 2 — dual intake
    $cases['manual_2'] = array(
        'manual_case' => 2,
        'manifest_state' => 'READY_FOR_DUAL_INTAKE',
        'case_number' => null,
        'case_id' => null,
        'case_type' => 'resignation Request + workplace conflict HR Case (manual)',
        'title' => '(not created — Alice resignation + Bob ER case to be created manually)',
        'reporter' => $PREFIX . 'Alice',
        'subject' => $PREFIX . 'Bob (for HR Case)',
        'severity' => '—',
        'confidentiality' => '—',
        'status' => 'NOT_CREATED',
        'next_persona' => 'alice',
        'next_action' => 'Login as Alice → Requests → Resignation (toxic colleague). Then HROps: Take into Exit + create/convert HR Case (subject Bob).',
        'must_not_exist' => array('Alice Exit', 'Alice resignation Request', 'Bob Exit', 'Bob HR Case from this flow'),
    );

    // MANUAL CASE 3 — manager conduct submitted/triage
    $c3 = $caseModel->createCase($BRAND, $hrOpsId, array(
        'case_type_key' => 'manager_conduct',
        'title' => $PREFIX . 'MC3 Complaint against SubjectManager',
        'allegation' => $PREFIX . 'MC3 Alice alleges unfair treatment and retaliation risk by her manager-as-subject. Restricted notes for HR only.',
        'summary' => $PREFIX . 'MC3 Manager conduct complaint for triage',
        'severity' => 'high',
        'confidentiality' => 'restricted',
        'reporter_user_id' => $aliceId,
        'primary_subject_user_id' => $mgrSubId,
        'primary_affected_user_id' => $aliceId,
        'case_owner_user_id' => $hrOpsId,
        'status' => 'submitted',
    ));
    $c3Id = (int) ($c3['id'] ?? 0);
    $created['cases'][] = $c3Id;
    $sm->transition($BRAND, $c3Id, $hrOpsId, 'triage', $PREFIX . 'MC3 ready for triage', array('actor_role' => 'hr'));
    $c3Row = mone($hrms, 'SELECT * FROM hrms_hr_cases WHERE id=?', array($c3Id));
    $cases['manual_3'] = array(
        'manual_case' => 3,
        'manifest_state' => 'READY_FOR_TRIAGE',
        'case_number' => (string) ($c3Row['case_number'] ?? ''),
        'case_id' => $c3Id,
        'case_type' => 'manager_conduct',
        'title' => (string) ($c3Row['title'] ?? ''),
        'reporter' => $PREFIX . 'Alice',
        'subject' => $PREFIX . 'SubjectManager',
        'owner' => $PREFIX . 'HROps',
        'investigator' => null,
        'severity' => 'high',
        'confidentiality' => 'restricted',
        'status' => (string) ($c3Row['status'] ?? ''),
        'next_action_hint' => (string) ($c3Row['next_action'] ?? ''),
        'next_persona' => 'hr_ops',
        'next_action' => 'Login as HROps → Employee Relations → HR Case Inbox → open case → assign Investigator; verify SubjectManager denied',
        'must_not_exist' => array('Final finding', 'Approvals finalized', 'Exit'),
    );

    // MANUAL CASE 4 — Bob misconduct investigation, no finding
    $c4 = $caseModel->createCase($BRAND, $hrOpsId, array(
        'case_type_key' => 'misconduct',
        'title' => $PREFIX . 'MC4 Serious misconduct Bob',
        'allegation' => $PREFIX . 'MC4 Repeated serious policy violation alleged by Manager against Bob. Investigation in progress.',
        'summary' => $PREFIX . 'MC4 Ready for finding',
        'severity' => 'high',
        'confidentiality' => 'restricted',
        'reporter_user_id' => $mgrId,
        'primary_subject_user_id' => $bobId,
        'case_owner_user_id' => $hrOpsId,
        'investigator_user_id' => $invId,
        'status' => 'submitted',
    ));
    $c4Id = (int) ($c4['id'] ?? 0);
    $created['cases'][] = $c4Id;
    $caseModel->triageCase($BRAND, $c4Id, $hrOpsId, array(
        'reason' => $PREFIX . 'MC4 triage',
        'investigator_user_id' => $invId,
        'case_owner_user_id' => $hrOpsId,
        'severity' => 'high',
    ));
    $st4 = (string) (mone($hrms, 'SELECT status FROM hrms_hr_cases WHERE id=?', array($c4Id))['status'] ?? '');
    if ($st4 === 'triage') {
        $sm->transition($BRAND, $c4Id, $hrOpsId, 'assigned', $PREFIX . 'MC4 assign', array('actor_role' => 'hr'));
    }
    $st4 = (string) (mone($hrms, 'SELECT status FROM hrms_hr_cases WHERE id=?', array($c4Id))['status'] ?? '');
    if ($st4 === 'assigned') {
        $sm->transition($BRAND, $c4Id, $hrOpsId, 'investigation', $PREFIX . 'MC4 investigate', array('actor_role' => 'hr'));
    }
    $invest->addEvidence($BRAND, $c4Id, $invId, array(
        'title' => $PREFIX . 'MC4 Evidence — policy acknowledgement log',
        'evidence_type' => 'document',
        'description' => $PREFIX . 'MC4 metadata only; no binary file',
        'reference_code' => $PREFIX . 'EV-MC4-1',
        'content_hash' => hash('sha256', $PREFIX . 'mc4-ev1'),
        'confidentiality' => 'restricted',
    ));
    $invest->addEvidence($BRAND, $c4Id, $invId, array(
        'title' => $PREFIX . 'MC4 Evidence — manager incident note',
        'evidence_type' => 'note',
        'description' => $PREFIX . 'MC4 manager contemporaneous note',
        'reference_code' => $PREFIX . 'EV-MC4-2',
        'confidentiality' => 'restricted',
    ));
    $stmtReq = $invest->requestStatement($BRAND, $c4Id, $invId, array(
        'statement_type' => 'subject',
        'participant_user_id' => $bobId,
        'due_at' => date('Y-m-d H:i:s', strtotime('+5 days')),
        'confidentiality' => 'restricted',
    ));
    $invest->submitStatement($BRAND, $c4Id, $bobId, array(
        'statement_id' => (int) ($stmtReq['id'] ?? 0),
        'body_text' => $PREFIX . 'MC4 Bob response: disputes severity; acknowledges prior coaching.',
        'summary' => $PREFIX . 'MC4 subject response on file',
    ));
    $c4Row = mone($hrms, 'SELECT * FROM hrms_hr_cases WHERE id=?', array($c4Id));
    $findCount = (int) (mone($hrms, 'SELECT COUNT(*) AS c FROM hrms_hr_case_findings WHERE case_id=?', array($c4Id))['c'] ?? 0);
    $exitLink = (int) (mone($hrms, "SELECT COUNT(*) AS c FROM hrms_hr_case_links WHERE case_id=? AND linked_entity_type='exit'", array($c4Id))['c'] ?? 0);
    if ($findCount > 0 || $exitLink > 0) {
        throw new RuntimeException('MC4 unexpectedly has finding or exit link');
    }
    $cases['manual_4'] = array(
        'manual_case' => 4,
        'manifest_state' => 'READY_FOR_FINDING',
        'case_number' => (string) ($c4Row['case_number'] ?? ''),
        'case_id' => $c4Id,
        'case_type' => 'misconduct',
        'title' => (string) ($c4Row['title'] ?? ''),
        'reporter' => $PREFIX . 'Manager',
        'subject' => $PREFIX . 'Bob',
        'owner' => $PREFIX . 'HROps',
        'investigator' => $PREFIX . 'Investigator',
        'severity' => 'high',
        'confidentiality' => 'restricted',
        'status' => (string) ($c4Row['status'] ?? ''),
        'next_persona' => 'investigator',
        'next_action' => 'Login as Investigator → open case → Record finding (substantiated) → separation recommendation → Approvers → Refer to Exit',
        'must_not_exist' => array('Final finding', 'Finalized decision', 'Bob Exit'),
    );

    // MANUAL CASE 5 — absconding investigation + 1 contact
    $absId = (int) $personas['absconding']['hrms_user_id'];
    $c5 = $caseModel->createCase($BRAND, $hrOpsId, array(
        'case_type_key' => 'absconding_investigation',
        'title' => $PREFIX . 'MC5 Absconding investigation',
        'allegation' => $PREFIX . 'MC5 Employee unreachable after unexplained absence. Contact attempts in progress.',
        'summary' => $PREFIX . 'MC5 Absconding — ready for further contact attempts',
        'severity' => 'high',
        'confidentiality' => 'restricted',
        'reporter_user_id' => $hrOpsId,
        'primary_subject_user_id' => $absId,
        'case_owner_user_id' => $hrOpsId,
        'investigator_user_id' => $invId,
        'status' => 'submitted',
    ));
    $c5Id = (int) ($c5['id'] ?? 0);
    $created['cases'][] = $c5Id;
    $caseModel->triageCase($BRAND, $c5Id, $hrOpsId, array(
        'reason' => $PREFIX . 'MC5 triage',
        'investigator_user_id' => $invId,
        'case_owner_user_id' => $hrOpsId,
    ));
    $st5 = (string) (mone($hrms, 'SELECT status FROM hrms_hr_cases WHERE id=?', array($c5Id))['status'] ?? '');
    if ($st5 === 'triage') {
        $sm->transition($BRAND, $c5Id, $hrOpsId, 'assigned', $PREFIX . 'MC5 assign', array('actor_role' => 'hr'));
    }
    $st5 = (string) (mone($hrms, 'SELECT status FROM hrms_hr_cases WHERE id=?', array($c5Id))['status'] ?? '');
    if ($st5 === 'assigned') {
        $sm->transition($BRAND, $c5Id, $hrOpsId, 'investigation', $PREFIX . 'MC5 investigate', array('actor_role' => 'hr'));
    }
    $invest->addContactAttempt($BRAND, $c5Id, $hrOpsId, array(
        'method' => 'phone',
        'result_code' => 'no_response',
        'recipient_label' => $PREFIX . 'AbscondingEmployee mobile',
        'notes' => $PREFIX . 'MC5 initial contact attempt 1 of N — no answer',
        'attempted_at' => date('Y-m-d H:i:s', strtotime('-1 day')),
    ));
    $c5Row = mone($hrms, 'SELECT * FROM hrms_hr_cases WHERE id=?', array($c5Id));
    $contactCount = (int) (mone($hrms, 'SELECT COUNT(*) AS c FROM hrms_hr_case_contact_attempts WHERE case_id=?', array($c5Id))['c'] ?? 0);
    $cases['manual_5'] = array(
        'manual_case' => 5,
        'manifest_state' => 'READY_FOR_CONTACT_ATTEMPTS',
        'case_number' => (string) ($c5Row['case_number'] ?? ''),
        'case_id' => $c5Id,
        'case_type' => 'absconding_investigation',
        'title' => (string) ($c5Row['title'] ?? ''),
        'reporter' => $PREFIX . 'HROps',
        'subject' => $PREFIX . 'AbscondingEmployee',
        'owner' => $PREFIX . 'HROps',
        'investigator' => $PREFIX . 'Investigator',
        'severity' => 'high',
        'confidentiality' => 'restricted',
        'status' => (string) ($c5Row['status'] ?? ''),
        'contact_attempts_preloaded' => $contactCount,
        'next_persona' => 'hr_ops',
        'next_action' => 'Add contact attempts 2–3 → finding → approval → absconding action → Exit referral',
        'must_not_exist' => array('Exit for AbscondingEmployee', 'Finalized absconding decision'),
    );

    // MANUAL CASE 6 — highly confidential
    $hcSub = (int) $personas['hc_subject']['hrms_user_id'];
    $c6 = $caseModel->createCase($BRAND, $confId, array(
        'case_type_key' => 'harassment',
        'title' => $PREFIX . 'MC6 Highly confidential harassment',
        'allegation' => $PREFIX . 'MC6 SENSITIVE_ALLEGATION_FOR_CONFIDENTIAL_ACTORS_ONLY — synthetic harassment detail for access testing.',
        'summary' => $PREFIX . 'MC6 HC confidentiality test case',
        'severity' => 'critical',
        'confidentiality' => 'highly_confidential',
        'reporter_user_id' => $aliceId,
        'primary_subject_user_id' => $hcSub,
        'primary_affected_user_id' => $aliceId,
        'case_owner_user_id' => $confId,
        'investigator_user_id' => $confId,
        'status' => 'submitted',
    ));
    $c6Id = (int) ($c6['id'] ?? 0);
    $created['cases'][] = $c6Id;
    $sm->transition($BRAND, $c6Id, $confId, 'triage', $PREFIX . 'MC6 triage', array('actor_role' => 'hr'));
    $caseModel->updateAssignment($BRAND, $c6Id, $confId, array(
        'investigator_user_id' => $confId,
        'case_owner_user_id' => $confId,
    ));
    $invest->addEvidence($BRAND, $c6Id, $confId, array(
        'title' => $PREFIX . 'MC6 HC evidence metadata',
        'evidence_type' => 'note',
        'description' => $PREFIX . 'MC6 confidential evidence note metadata only',
        'confidentiality' => 'highly_confidential',
        'reference_code' => $PREFIX . 'EV-MC6-1',
    ));
    $c6Row = mone($hrms, 'SELECT * FROM hrms_hr_cases WHERE id=?', array($c6Id));
    $cases['manual_6'] = array(
        'manual_case' => 6,
        'manifest_state' => 'READY_FOR_CONFIDENTIALITY_TEST',
        'case_number' => (string) ($c6Row['case_number'] ?? ''),
        'case_id' => $c6Id,
        'case_type' => 'harassment',
        'title' => (string) ($c6Row['title'] ?? ''),
        'reporter' => $PREFIX . 'Alice',
        'subject' => $PREFIX . 'HCSubject',
        'owner' => $PREFIX . 'ConfidentialHR',
        'investigator' => $PREFIX . 'ConfidentialHR',
        'severity' => 'critical',
        'confidentiality' => 'highly_confidential',
        'status' => (string) ($c6Row['status'] ?? ''),
        'next_persona' => 'confidential_hr',
        'next_action' => 'Compare access: Alice, Manager, NormalHR, HROps, ConfidentialHR, Investigator, NoAccess',
        'must_not_exist' => array('Sensitive payload for NormalHR / Manager / NoAccess'),
    );

    // MANUAL CASE 7 — critical decision_pending with 3 pending approvals
    $c7 = $caseModel->createCase($BRAND, $hrOpsId, array(
        'case_type_key' => 'disciplinary',
        'title' => $PREFIX . 'MC7 Critical multi-level approval',
        'allegation' => $PREFIX . 'MC7 Critical disciplinary recommendation awaiting sequential approvals.',
        'summary' => $PREFIX . 'MC7 Ready for Approver1',
        'severity' => 'critical',
        'confidentiality' => 'restricted',
        'reporter_user_id' => $mgrId,
        'primary_subject_user_id' => $bobId,
        'case_owner_user_id' => $hrOpsId,
        'investigator_user_id' => $invId,
        'status' => 'submitted',
    ));
    $c7Id = (int) ($c7['id'] ?? 0);
    $created['cases'][] = $c7Id;
    $caseModel->triageCase($BRAND, $c7Id, $hrOpsId, array(
        'reason' => $PREFIX . 'MC7 triage',
        'investigator_user_id' => $invId,
        'case_owner_user_id' => $hrOpsId,
        'severity' => 'critical',
    ));
    $st7 = (string) (mone($hrms, 'SELECT status FROM hrms_hr_cases WHERE id=?', array($c7Id))['status'] ?? '');
    if ($st7 === 'triage') {
        $sm->transition($BRAND, $c7Id, $hrOpsId, 'assigned', $PREFIX . 'MC7 assign', array('actor_role' => 'hr'));
    }
    $st7 = (string) (mone($hrms, 'SELECT status FROM hrms_hr_cases WHERE id=?', array($c7Id))['status'] ?? '');
    if ($st7 === 'assigned') {
        $sm->transition($BRAND, $c7Id, $hrOpsId, 'investigation', $PREFIX . 'MC7 investigate', array('actor_role' => 'hr'));
    }
    $invest->addEvidence($BRAND, $c7Id, $invId, array(
        'title' => $PREFIX . 'MC7 investigation pack metadata',
        'evidence_type' => 'document',
        'reference_code' => $PREFIX . 'EV-MC7-1',
        'confidentiality' => 'restricted',
    ));
    $invest->recordFinding($BRAND, $c7Id, $invId, array(
        'finding_code' => 'substantiated',
        'finding_summary' => $PREFIX . 'MC7 substantiated — recommendation pending approvals',
        'details' => $PREFIX . 'MC7 finding details restricted',
    ));
    $rec7 = $decisionSvc->saveRecommendation($BRAND, $c7Id, $hrOpsId, array(
        'decision_code' => 'final_warning',
        'decision_summary' => $PREFIX . 'MC7 final warning recommendation awaiting 3-level approval',
        'approver_user_ids' => array(
            (int) $personas['approver1']['hrms_user_id'],
            (int) $personas['approver2']['hrms_user_id'],
            (int) $personas['approver3']['hrms_user_id'],
        ),
    ));
    $approvals7 = mall($hrms, "SELECT id, approval_level, status, approver_user_id FROM hrms_hr_case_approvals WHERE case_id=? ORDER BY approval_level ASC", array($c7Id));
    $pendingCount = 0;
    foreach ($approvals7 as $ap) {
        if ((string) ($ap['status'] ?? '') === 'pending') {
            $pendingCount++;
        }
    }
    $c7Row = mone($hrms, 'SELECT * FROM hrms_hr_cases WHERE id=?', array($c7Id));
    if ((string) ($c7Row['status'] ?? '') !== 'decision_pending' || $pendingCount !== 3) {
        throw new RuntimeException('MC7 not in decision_pending with 3 pending approvals: status=' . ($c7Row['status'] ?? '') . ' pending=' . $pendingCount);
    }
    $cases['manual_7'] = array(
        'manual_case' => 7,
        'manifest_state' => 'READY_FOR_APPROVAL_LEVEL_1',
        'case_number' => (string) ($c7Row['case_number'] ?? ''),
        'case_id' => $c7Id,
        'case_type' => 'disciplinary',
        'title' => (string) ($c7Row['title'] ?? ''),
        'reporter' => $PREFIX . 'Manager',
        'subject' => $PREFIX . 'Bob',
        'owner' => $PREFIX . 'HROps',
        'investigator' => $PREFIX . 'Investigator',
        'severity' => 'critical',
        'confidentiality' => 'restricted',
        'status' => (string) ($c7Row['status'] ?? ''),
        'decision_id' => (int) ($rec7['decision']['id'] ?? 0),
        'approvals' => $approvals7,
        'next_persona' => 'approver1',
        'next_action' => 'Try Approver2 first (expect block) → Approver1 → Approver2 → Approver3 → finalize',
        'must_not_exist' => array('Any approved approval row', 'Finalized decision', 'Exit'),
    );

    // MANUAL CASE 8 — policy violation investigation for unsubstantiated
    $c8 = $caseModel->createCase($BRAND, $hrOpsId, array(
        'case_type_key' => 'policy_violation',
        'title' => $PREFIX . 'MC8 Policy violation — ready for unsubstantiated',
        'allegation' => $PREFIX . 'MC8 Alleged minor policy breach; investigation suggests insufficient evidence.',
        'summary' => $PREFIX . 'MC8 Ready for unsubstantiated / no_action',
        'severity' => 'low',
        'confidentiality' => 'standard',
        'reporter_user_id' => $mgrId,
        'primary_subject_user_id' => $bobId,
        'case_owner_user_id' => $hrOpsId,
        'investigator_user_id' => $invId,
        'status' => 'submitted',
    ));
    $c8Id = (int) ($c8['id'] ?? 0);
    $created['cases'][] = $c8Id;
    $caseModel->triageCase($BRAND, $c8Id, $hrOpsId, array(
        'reason' => $PREFIX . 'MC8 triage',
        'investigator_user_id' => $invId,
        'case_owner_user_id' => $hrOpsId,
        'severity' => 'low',
    ));
    $st8 = (string) (mone($hrms, 'SELECT status FROM hrms_hr_cases WHERE id=?', array($c8Id))['status'] ?? '');
    if ($st8 === 'triage') {
        $sm->transition($BRAND, $c8Id, $hrOpsId, 'assigned', $PREFIX . 'MC8 assign', array('actor_role' => 'hr'));
    }
    $st8 = (string) (mone($hrms, 'SELECT status FROM hrms_hr_cases WHERE id=?', array($c8Id))['status'] ?? '');
    if ($st8 === 'assigned') {
        $sm->transition($BRAND, $c8Id, $hrOpsId, 'investigation', $PREFIX . 'MC8 investigate', array('actor_role' => 'hr'));
    }
    $invest->addEvidence($BRAND, $c8Id, $invId, array(
        'title' => $PREFIX . 'MC8 interview notes metadata',
        'evidence_type' => 'note',
        'reference_code' => $PREFIX . 'EV-MC8-1',
        'confidentiality' => 'standard',
    ));
    $c8Row = mone($hrms, 'SELECT * FROM hrms_hr_cases WHERE id=?', array($c8Id));
    $cases['manual_8'] = array(
        'manual_case' => 8,
        'manifest_state' => 'READY_FOR_FINDING',
        'case_number' => (string) ($c8Row['case_number'] ?? ''),
        'case_id' => $c8Id,
        'case_type' => 'policy_violation',
        'title' => (string) ($c8Row['title'] ?? ''),
        'reporter' => $PREFIX . 'Manager',
        'subject' => $PREFIX . 'Bob',
        'owner' => $PREFIX . 'HROps',
        'investigator' => $PREFIX . 'Investigator',
        'severity' => 'low',
        'confidentiality' => 'standard',
        'status' => (string) ($c8Row['status'] ?? ''),
        'next_persona' => 'investigator',
        'next_action' => 'Finding=unsubstantiated → Action=no_action → resolved → closed (no PIP/Exit)',
        'must_not_exist' => array('PIP link', 'Exit link', 'Disciplinary action'),
    );

    // OPTIONAL CASE 9 — multi subject
    $c9 = $caseModel->createCase($BRAND, $hrOpsId, array(
        'case_type_key' => 'misconduct',
        'title' => $PREFIX . 'MC9 Multi-subject KNOWN_LIMITATION_DEMO',
        'allegation' => $PREFIX . 'MC9 One complaint naming two subjects. Exit referral uses primary_subject only.',
        'summary' => $PREFIX . 'MC9 UI inspection for multiple subjects',
        'severity' => 'medium',
        'confidentiality' => 'restricted',
        'reporter_user_id' => $aliceId,
        'primary_subject_user_id' => (int) $personas['multi_a']['hrms_user_id'],
        'case_owner_user_id' => $hrOpsId,
        'status' => 'submitted',
    ));
    $c9Id = (int) ($c9['id'] ?? 0);
    $created['cases'][] = $c9Id;
    $caseModel->addParticipant($BRAND, $c9Id, $hrOpsId, array(
        'user_id' => (int) $personas['multi_b']['hrms_user_id'],
        'participant_role' => 'subject',
        'is_primary' => 0,
        'notes' => $PREFIX . 'MC9 secondary subject',
    ));
    $c9Row = mone($hrms, 'SELECT * FROM hrms_hr_cases WHERE id=?', array($c9Id));
    $cases['manual_9_optional'] = array(
        'manual_case' => '9 (optional)',
        'manifest_state' => 'KNOWN_LIMITATION_DEMO',
        'case_number' => (string) ($c9Row['case_number'] ?? ''),
        'case_id' => $c9Id,
        'case_type' => 'misconduct',
        'title' => (string) ($c9Row['title'] ?? ''),
        'reporter' => $PREFIX . 'Alice',
        'subject' => $PREFIX . 'MultiSubjectA (primary) + MultiSubjectB (participant)',
        'severity' => 'medium',
        'confidentiality' => 'restricted',
        'status' => (string) ($c9Row['status'] ?? ''),
        'next_persona' => 'hr_ops',
        'next_action' => 'Inspect UI participant list only. Do NOT Exit-refer unless testing primary_subject limitation.',
        'must_not_exist' => array('Exit (unless you intentionally test limitation)'),
    );

    // --- Validation ---
    $validation = array();
    $fail = 0;

    // Alice My Exit hidden (no exit case)
    $aliceExit = (int) (mone($hrms, 'SELECT COUNT(*) AS c FROM hrms_exit_records WHERE brand_id=? AND user_id=?', array($BRAND, $aliceId))['c'] ?? 0);
    $validation['alice_no_exit'] = ($aliceExit === 0);
    if (!$validation['alice_no_exit']) {
        $fail++;
    }

    $bobExit = (int) (mone($hrms, 'SELECT COUNT(*) AS c FROM hrms_exit_records WHERE brand_id=? AND user_id=? AND reason LIKE ?', array($BRAND, $bobId, $PREFIX . '%'))['c'] ?? 0);
    $validation['bob_no_prefix_exit'] = ($bobExit === 0);
    if (!$validation['bob_no_prefix_exit']) {
        $fail++;
    }

    $absExit = (int) (mone($hrms, 'SELECT COUNT(*) AS c FROM hrms_exit_records WHERE brand_id=? AND user_id=?', array($BRAND, $absId))['c'] ?? 0);
    $validation['absconding_no_exit'] = ($absExit === 0);
    if (!$validation['absconding_no_exit']) {
        $fail++;
    }

    $noAccessPerms = (int) (mone(
        $hrms,
        "SELECT COUNT(*) AS c FROM hrms_user_permission_overrides o
         INNER JOIN hrms_permissions p ON p.id=o.permission_id
         WHERE o.user_id=? AND o.allowed=1 AND p.permission_key LIKE 'hr_cases.%'",
        array((int) $personas['no_access']['hrms_user_id'])
    )['c'] ?? 0);
    $validation['no_access_no_hr_cases_perms'] = ($noAccessPerms === 0);
    if (!$validation['no_access_no_hr_cases_perms']) {
        $fail++;
    }

    $normalHasConf = (int) (mone(
        $hrms,
        "SELECT COUNT(*) AS c FROM hrms_user_permission_overrides o
         INNER JOIN hrms_permissions p ON p.id=o.permission_id
         WHERE o.user_id=? AND o.allowed=1 AND p.permission_key='hr_cases.confidential.view'",
        array((int) $personas['normal_hr']['hrms_user_id'])
    )['c'] ?? 0);
    $validation['normal_hr_no_confidential'] = ($normalHasConf === 0);
    if (!$validation['normal_hr_no_confidential']) {
        $fail++;
    }

    $opsHasConf = (int) (mone(
        $hrms,
        "SELECT COUNT(*) AS c FROM hrms_user_permission_overrides o
         INNER JOIN hrms_permissions p ON p.id=o.permission_id
         WHERE o.user_id=? AND o.allowed=1 AND p.permission_key='hr_cases.confidential.view'",
        array($hrOpsId)
    )['c'] ?? 0);
    $validation['hr_ops_no_confidential'] = ($opsHasConf === 0);
    if (!$validation['hr_ops_no_confidential']) {
        $fail++;
    }

    // Subject manager denied on CASE 3
    $subjDenied = false;
    try {
        $caseModel->assertAccess($BRAND, $c3Id, $mgrSubId, array('hr_cases.manager.view', 'hr_cases.manager.create'), 'manager');
    } catch (Throwable $e) {
        $subjDenied = true;
    }
    $validation['subject_manager_denied_case3'] = $subjDenied;
    if (!$subjDenied) {
        $fail++;
    }

    // Login smoke for key personas
    $cookieDir = $OUT . '/cookies';
    if (!is_dir($cookieDir)) {
        mkdir($cookieDir, 0770, true);
    }
    foreach (array('alice', 'hr_ops', 'investigator', 'approver1', 'confidential_hr', 'no_access', 'hr_admin') as $pkey) {
        $cookie = $cookieDir . '/' . $pkey . '.txt';
        $ok = login_ok($BASE, $personas[$pkey]['email'], $PASSWORD, $cookie);
        $validation['login_' . $pkey] = $ok;
        $personas[$pkey]['login_ok'] = $ok;
        if (!$ok) {
            $fail++;
        }
        if ($ok) {
            $page = http_req('GET', $BASE . '/hrms/admin?user_id=' . (int) $personas[$pkey]['external_user_id'] . '&appuser=' . rawurlencode($personas[$pkey]['display_name']) . '&hrms_brand_id=1', $cookie);
            $personas[$pkey]['nav_observed'] = array(
                'employee_relations' => (stripos($page['body'], 'Employee Relations') !== false || strpos($page['body'], 'data-group="hr-cases"') !== false),
                'hr_cases_overview' => (strpos($page['body'], 'data-route="hr-cases-overview"') !== false),
                'hr_cases_my' => (strpos($page['body'], 'data-route="hr-cases-my"') !== false),
                'hr_cases_manager' => (strpos($page['body'], 'data-route="hr-cases-manager"') !== false),
                'hr_cases_inbox' => (strpos($page['body'], 'data-route="hr-cases-inbox"') !== false),
                'hr_cases_investigations' => (strpos($page['body'], 'data-route="hr-cases-investigations"') !== false),
                'hr_cases_decisions' => (strpos($page['body'], 'data-route="hr-cases-decisions"') !== false),
                'hr_cases_settings' => (strpos($page['body'], 'data-route="hr-cases-settings"') !== false),
                'hr_cases_insights' => (strpos($page['body'], 'data-route="hr-cases-insights"') !== false),
                'hr_cases_audit' => (strpos($page['body'], 'data-route="hr-cases-audit"') !== false),
                'exit_my_exit' => (strpos($page['body'], 'data-route="exit-my-exit"') !== false || strpos($page['body'], '#exit-my-exit') !== false),
                'requests' => (stripos($page['body'], 'Requests') !== false || strpos($page['body'], 'data-route="requests') !== false),
            );
        }
    }
    // Alice My Exit should be hidden
    if (!empty($personas['alice']['nav_observed'])) {
        $validation['alice_my_exit_hidden'] = empty($personas['alice']['nav_observed']['exit_my_exit']);
        if (!$validation['alice_my_exit_hidden']) {
            $fail++;
        }
    }
    if (!empty($personas['no_access']['nav_observed'])) {
        $validation['no_access_no_er_nav'] = empty($personas['no_access']['nav_observed']['employee_relations'])
            && empty($personas['no_access']['nav_observed']['hr_cases_overview']);
        if (!$validation['no_access_no_er_nav']) {
            $fail++;
        }
    }

    $dupCases = (int) (mone($hrms, 'SELECT COUNT(*) AS c FROM hrms_hr_cases WHERE title LIKE ?', array($PREFIX . '%'))['c'] ?? 0);
    $validation['case_count_expected'] = ($dupCases === 7); // 3-9 = 7 pre-created
    if (!$validation['case_count_expected']) {
        $fail++;
        $validation['case_count_actual'] = $dupCases;
    }

    $state = array(
        'prefix' => $PREFIX,
        'brand_id' => $BRAND,
        'login_url' => $BASE . '/signin',
        'hrms_admin_url' => $BASE . '/hrms/admin',
        'password' => $PASSWORD,
        'department' => array(
            'id' => $deptId,
            'code' => $PREFIX . 'DEPT',
            'name' => $PREFIX . 'Test Department',
            'manager' => $PREFIX . 'Manager',
            'members' => array($PREFIX . 'Alice', $PREFIX . 'Bob', $PREFIX . 'Manager'),
            'override_of_real_department' => false,
        ),
        'personas' => $personas,
        'cases' => $cases,
        'validation' => $validation,
        'created_ids' => $created,
        'setup_at' => date('c'),
        'cleanup_executed' => false,
    );

    file_put_contents($stateFile, json_encode($state, JSON_PRETTY_PRINT));
    file_put_contents($OUT . '/FINAL_UAT_ACCESS.md', buildAccessMd($state, $BASE));
    file_put_contents($OUT . '/FINAL_UAT_CASES.md', buildCasesMd($state));
    file_put_contents($OUT . '/FINAL_UAT_NAVIGATION.md', buildNavMd($state));
    file_put_contents($OUT . '/FINAL_UAT_START_HERE.md', buildStartHere($state, $BASE));
    file_put_contents($OUT . '/runid.txt', $RUNID);

    if ($fail > 0) {
        throw new RuntimeException('Validation failed: ' . json_encode($validation));
    }

    echo PHP_EOL . "VALIDATION OK" . PHP_EOL;
    echo "Manifests written to {$OUT}" . PHP_EOL;
    echo "PREFIX={$PREFIX}" . PHP_EOL;
    echo "FINAL UAT DATA READY — disposable; cleanup after browser UAT" . PHP_EOL;
    echo "FINAL UAT DATA READY — disposable; cleanup after browser UAT" . PHP_EOL;
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, 'SETUP FAILED: ' . $e->getMessage() . PHP_EOL);
    try {
        mrollback_setup($hrms, $erp, $factor, $created, $PREFIX);
    } catch (Throwable $re) {
        fwrite(STDERR, 'Rollback error: ' . $re->getMessage() . PHP_EOL);
    }
    fwrite(STDERR, "SETUP BLOCKED / rolled back incomplete fixtures.\n");
    exit(2);
}

function buildAccessMd(array $state, $BASE)
{
    $p = $state['password'];
    $lines = array();
    $lines[] = '# HR Cases Manual UAT — Access Guide';
    $lines[] = '';
    $lines[] = '**Prefix:** `' . $state['prefix'] . '`';
    $lines[] = '**Login URL:** `' . $BASE . '/signin`';
    $lines[] = '**HRMS Admin:** `' . $BASE . '/hrms/admin`';
    $lines[] = '**Shared temporary password (all login-enabled personas):** `' . $p . '`';
    $lines[] = '';
    $lines[] = '> Local manual testing only. Do not use these credentials outside this environment.';
    $lines[] = '';
    $lines[] = '| Persona | Display name | Email | Factor ID | HRMS ID | Brand | Purpose |';
    $lines[] = '| ------- | ------------ | ----- | --------- | ------- | ----- | ------- |';
    foreach ($state['personas'] as $row) {
        if (empty($row['login_enabled'])) {
            $lines[] = '| ' . $row['label'] . ' | ' . $row['display_name'] . ' | _(no login)_ | — | ' . $row['hrms_user_id'] . ' | ' . $row['brand_id'] . ' | ' . $row['purpose'] . ' |';
            continue;
        }
        $lines[] = '| ' . $row['label'] . ' | ' . $row['display_name'] . ' | `' . $row['email'] . '` | ' . (int) $row['factor_user_id'] . ' | ' . (int) $row['hrms_user_id'] . ' | ' . $row['brand_id'] . ' | ' . $row['purpose'] . ' |';
    }
    $lines[] = '';
    $lines[] = '## Permission summary';
    $lines[] = '';
    foreach ($state['personas'] as $row) {
        if (empty($row['login_enabled'])) {
            continue;
        }
        $lines[] = '### ' . $row['display_name'];
        $lines[] = '- Perms: `' . (empty($row['perms']) ? '(none)' : implode('`, `', $row['perms'])) . '`';
        $lines[] = '- ERP HRMS access_level: `' . $row['access_level'] . '`';
        $lines[] = '';
    }
    $lines[] = '## Org';
    $lines[] = '- Temporary department: `' . $state['department']['name'] . '` (id ' . $state['department']['id'] . ')';
    $lines[] = '- Manager: ' . $state['department']['manager'];
    $lines[] = '- Members: Alice, Bob, Manager';
    $lines[] = '- Real department manager overrides: **none**';
    $lines[] = '';
    return implode(PHP_EOL, $lines);
}

function buildCasesMd(array $state)
{
    $lines = array();
    $lines[] = '# HR Cases Manual UAT — Case Manifest';
    $lines[] = '';
    $lines[] = '**Prefix:** `' . $state['prefix'] . '`';
    $lines[] = '';
    foreach ($state['cases'] as $c) {
        $lines[] = '## MANUAL CASE ' . $c['manual_case'];
        $lines[] = '';
        $lines[] = '- **Manifest state:** `' . $c['manifest_state'] . '`';
        $lines[] = '- **Case number:** `' . ($c['case_number'] ?: '— (not created)') . '`';
        $lines[] = '- **Case id:** `' . ($c['case_id'] ?: '—') . '`';
        $lines[] = '- **Type:** ' . $c['case_type'];
        $lines[] = '- **Title:** ' . $c['title'];
        $lines[] = '- **Reporter:** ' . $c['reporter'];
        $lines[] = '- **Subject(s):** ' . $c['subject'];
        if (!empty($c['owner'])) {
            $lines[] = '- **Owner:** ' . $c['owner'];
        }
        if (!empty($c['investigator'])) {
            $lines[] = '- **Investigator:** ' . $c['investigator'];
        }
        $lines[] = '- **Severity:** ' . $c['severity'];
        $lines[] = '- **Confidentiality:** ' . $c['confidentiality'];
        $lines[] = '- **Current status:** `' . $c['status'] . '`';
        $lines[] = '- **Next persona:** `' . $c['next_persona'] . '`';
        $lines[] = '- **Expected next action:** ' . $c['next_action'];
        $lines[] = '- **Must NOT yet exist:**';
        foreach ($c['must_not_exist'] as $m) {
            $lines[] = '  - ' . $m;
        }
        if (!empty($c['approvals'])) {
            $lines[] = '- **Approvals (all pending):**';
            foreach ($c['approvals'] as $ap) {
                $lines[] = '  - Level ' . $ap['approval_level'] . ' id=' . $ap['id'] . ' status=' . $ap['status'] . ' approver_user_id=' . $ap['approver_user_id'];
            }
        }
        if (isset($c['contact_attempts_preloaded'])) {
            $lines[] = '- **Contact attempts preloaded:** ' . $c['contact_attempts_preloaded'];
        }
        $lines[] = '';
    }
    return implode(PHP_EOL, $lines);
}

function buildNavMd(array $state)
{
    $lines = array();
    $lines[] = '# HR Cases Manual UAT — Navigation Manifest';
    $lines[] = '';
    $lines[] = 'Actual menu labels from `app/Views/Hrms/index.php` (Employee Relations group).';
    $lines[] = '';
    $lines[] = '## Menu structure (when permitted)';
    $lines[] = '';
    $lines[] = '- **Employee Relations** (`data-group="hr-cases"`)';
    $lines[] = '  - Overview → `#hr-cases-overview` / `hr-cases-overview`';
    $lines[] = '  - My Cases → `#hr-cases-my`';
    $lines[] = '  - Manager Concerns → `#hr-cases-manager`';
    $lines[] = '  - HR Case Inbox → `#hr-cases-inbox`';
    $lines[] = '  - Investigations → `#hr-cases-investigations`';
    $lines[] = '  - Decisions & Actions → `#hr-cases-decisions`';
    $lines[] = '  - Insights → `#hr-cases-insights`';
    $lines[] = '  - Settings → `#hr-cases-settings`';
    $lines[] = '  - Audit Log → `#hr-cases-audit`';
    $lines[] = '';
    $lines[] = 'Case detail work happens inside the HR Cases dashboard workspace (tabs for investigation / decision / approvals / related), not as separate top-level pages.';
    $lines[] = '';
    $lines[] = '## Observed shell navigation (login smoke)';
    $lines[] = '';
    foreach ($state['personas'] as $row) {
        if (empty($row['login_enabled'])) {
            continue;
        }
        $lines[] = '### ' . $row['display_name'];
        if (empty($row['nav_observed'])) {
            $lines[] = '- _(login smoke not captured)_';
            $lines[] = '';
            continue;
        }
        foreach ($row['nav_observed'] as $k => $v) {
            $lines[] = '- `' . $k . '`: ' . ($v ? 'YES' : 'no');
        }
        $lines[] = '';
    }
    $lines[] = '## Expected by role';
    $lines[] = '';
    $lines[] = '| Persona | Expected ER nav |';
    $lines[] = '| ------- | --------------- |';
    $lines[] = '| Alice | My Cases (self); Requests; My Exit **hidden** until Exit exists |';
    $lines[] = '| Bob | My Cases (self) limited; no ops pages |';
    $lines[] = '| Manager | Manager Concerns |';
    $lines[] = '| SubjectManager | Manager Concerns (but denied Case 3 as subject) |';
    $lines[] = '| Investigator | Investigations / case workspace for assigned |';
    $lines[] = '| HROps | Overview, Inbox, operational workspace; **no** confidential.view |';
    $lines[] = '| NormalHR | Overview/ops without HC |';
    $lines[] = '| ConfidentialHR | Ops + confidential cases |';
    $lines[] = '| Approvers | Decisions & Actions / case approvals |';
    $lines[] = '| HRAdmin | Broader ER including Settings / Insights / Audit |';
    $lines[] = '| NoAccess | Employee Relations **absent** |';
    $lines[] = '';
    return implode(PHP_EOL, $lines);
}

function buildStartHere(array $state, $BASE)
{
    $c = $state['cases'];
    $p = $state['password'];
    $lines = array();
    $lines[] = '# Manual UAT — Start Here';
    $lines[] = '';
    $lines[] = 'Login: `' . $BASE . '/signin`  ';
    $lines[] = 'Password (all personas): `' . $p . '`';
    $lines[] = '';
    $lines[] = 'Guides: `MANUAL_UAT_ACCESS.md` · `MANUAL_UAT_CASES.md` · `MANUAL_UAT_NAVIGATION.md`';
    $lines[] = '';
    $lines[] = '**Do not delete this dataset until testing is explicitly complete.**';
    $lines[] = '';
    $lines[] = '## Recommended order';
    $lines[] = '';
    $lines[] = '### 0. Navigation / persona visibility';
    $lines[] = '- Login: `NoAccess`, `Alice`, `Manager`, `HROps`, `Investigator`, `ConfidentialHR`, `HRAdmin`';
    $lines[] = '- Page: HRMS Admin shell';
    $lines[] = '- Expect: NoAccess has no Employee Relations; Alice My Exit hidden; HRAdmin has broader ER menus';
    $lines[] = '';
    $lines[] = '### 1. Employee grievance';
    $lines[] = '- Login: **Alice** (`' . $state['personas']['alice']['email'] . '`)';
    $lines[] = '- Page: Requests';
    $lines[] = '- Case: _(none yet)_ — `READY_FOR_EMPLOYEE_INTAKE`';
    $lines[] = '- Next: Submit Grievance / HR Concern → then HROps convert to HR Case → triage → … → coaching → close';
    $lines[] = '';
    $lines[] = '### 2. Toxic colleague + resignation';
    $lines[] = '- Login: **Alice**';
    $lines[] = '- Page: Requests → Resignation (workplace conflict / toxic colleague)';
    $lines[] = '- Case: _(none yet)_ — `READY_FOR_DUAL_INTAKE`';
    $lines[] = '- Next: HROps Take into Exit (Alice resignation). Separately create/convert HR Case reporter Alice / subject Bob. Confirm no Bob Exit yet.';
    $lines[] = '';
    $lines[] = '### 3. Complaint against manager';
    $lines[] = '- Login: **HROps** (also try **SubjectManager** — expect deny)';
    $lines[] = '- Page: Employee Relations → HR Case Inbox';
    $lines[] = '- Case: `' . ($c['manual_3']['case_number'] ?? '') . '` — `READY_FOR_TRIAGE`';
    $lines[] = '- Next: Assign Investigator; confirm SubjectManager cannot open/approve';
    $lines[] = '';
    $lines[] = '### 4. Serious misconduct → termination';
    $lines[] = '- Login: **Investigator**';
    $lines[] = '- Page: Employee Relations → Investigations / open case';
    $lines[] = '- Case: `' . ($c['manual_4']['case_number'] ?? '') . '` — `READY_FOR_FINDING`';
    $lines[] = '- Next: Finding substantiated → separation → Approver chain → Refer to Exit (Bob termination). Confirm Exit did not exist before referral.';
    $lines[] = '';
    $lines[] = '### 5. Absconding';
    $lines[] = '- Login: **HROps** / **Investigator**';
    $lines[] = '- Page: open case';
    $lines[] = '- Case: `' . ($c['manual_5']['case_number'] ?? '') . '` — `READY_FOR_CONTACT_ATTEMPTS` (1 attempt preloaded)';
    $lines[] = '- Next: Add attempts → finding → approval → absconding action → Exit referral';
    $lines[] = '';
    $lines[] = '### 6. Highly confidential';
    $lines[] = '- Login: compare **Alice / Manager / NormalHR / HROps / ConfidentialHR / Investigator / NoAccess**';
    $lines[] = '- Page: Employee Relations → open case (or try list search)';
    $lines[] = '- Case: `' . ($c['manual_6']['case_number'] ?? '') . '` — `READY_FOR_CONFIDENTIALITY_TEST`';
    $lines[] = '- Next: Confirm only ConfidentialHR (and HRAdmin via manage) receive sensitive allegation content';
    $lines[] = '';
    $lines[] = '### 7. Critical multi-level approval';
    $lines[] = '- Login: **Approver2** first (expect block), then **Approver1** → **Approver2** → **Approver3**';
    $lines[] = '- Page: Employee Relations → Decisions & Actions / open case';
    $lines[] = '- Case: `' . ($c['manual_7']['case_number'] ?? '') . '` — `READY_FOR_APPROVAL_LEVEL_1`';
    $lines[] = '- Next: Sequential approvals only; do not finalize until Level 3 complete';
    $lines[] = '';
    $lines[] = '### 8. Unsubstantiated → no action';
    $lines[] = '- Login: **Investigator** / **HROps**';
    $lines[] = '- Page: open case';
    $lines[] = '- Case: `' . ($c['manual_8']['case_number'] ?? '') . '` — `READY_FOR_FINDING`';
    $lines[] = '- Next: Finding=unsubstantiated → Action=no_action → resolved → closed (no PIP/Exit)';
    $lines[] = '';
    $lines[] = '### Optional — Multi-subject UI';
    $lines[] = '- Case: `' . ($c['manual_9_optional']['case_number'] ?? '') . '` — `KNOWN_LIMITATION_DEMO`';
    $lines[] = '- Inspect participants only; Exit referral uses primary subject.';
    $lines[] = '';
    $lines[] = '---';
    $lines[] = '';
    $lines[] = 'Cleanup later (only when you say testing is complete):';
    $lines[] = '`php tests/hr_cases/cleanup_hr_cases_manual_uat.php`';
    $lines[] = '';
    return implode(PHP_EOL, $lines);
}
