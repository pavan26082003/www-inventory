<?php
/**
 * Verify active HRMS/Factor DB authority and compare temp HRMS databases.
 * PHP 7.4. Does not drop databases.
 */
mysqli_report(MYSQLI_REPORT_OFF);

$host = '127.0.0.1';
$user = 'root';
$pass = 'mysql';
$port = 3306;

function connectDb($host, $user, $pass, $db, $port) {
    $m = @new mysqli($host, $user, $pass, $db, $port);
    if ($m->connect_errno) {
        return null;
    }
    $m->set_charset('utf8mb4');
    return $m;
}

$passN = 0;
$failN = 0;
function expect($ok, $label) {
    global $passN, $failN;
    if ($ok) {
        echo "PASS  $label\n";
        $passN++;
    } else {
        echo "FAIL  $label\n";
        $failN++;
    }
}

echo "=== ENV / CONFIG ===\n";
echo 'getenv(HRMS_DB_DATABASE)=' . var_export(getenv('HRMS_DB_DATABASE'), true) . "\n";
echo 'getenv(FACTOR_DB_DATABASE)=' . var_export(getenv('FACTOR_DB_DATABASE'), true) . "\n";

require dirname(__DIR__, 2) . '/app/Config/HRMS_Database.php';
// Can't easily call without CI; parse defaults from file already known: hrms_db

$admin = connectDb($host, $user, $pass, null, $port);
if (!$admin) {
    // connect without db
    $admin = @new mysqli($host, $user, $pass, '', $port);
}
expect($admin && !$admin->connect_errno, 'mysql admin connect');

$dbs = array();
$r = $admin->query('SHOW DATABASES');
while ($row = $r->fetch_row()) {
    $dbs[$row[0]] = true;
}
expect(!empty($dbs['hrms_db']), 'hrms_db exists');
expect(!empty($dbs['hrms_db_local_ref']), 'hrms_db_local_ref exists (temp)');
expect(!empty($dbs['hrms_db_server_stage']), 'hrms_db_server_stage exists (temp)');
expect(!empty($dbs['factor_db2']), 'factor_db2 exists');

$hrms = connectDb($host, $user, $pass, 'hrms_db', $port);
$ref = connectDb($host, $user, $pass, 'hrms_db_local_ref', $port);
$stage = connectDb($host, $user, $pass, 'hrms_db_server_stage', $port);
$factor = connectDb($host, $user, $pass, 'factor_db2', $port);

expect($hrms !== null, 'connect hrms_db');
expect($ref !== null, 'connect hrms_db_local_ref');
expect($stage !== null, 'connect hrms_db_server_stage');
expect($factor !== null, 'connect factor_db2');

echo 'hrms_db SELECT DATABASE()=' . $hrms->query('SELECT DATABASE() d')->fetch_assoc()['d'] . "\n";
echo 'factor_db2 SELECT DATABASE()=' . $factor->query('SELECT DATABASE() d')->fetch_assoc()['d'] . "\n";

function tableList(mysqli $db) {
    $out = array();
    $r = $db->query('SHOW TABLES');
    while ($row = $r->fetch_row()) {
        $out[$row[0]] = true;
    }
    ksort($out);
    return $out;
}

function requiredTablesPresent(mysqli $db, array $need) {
    $have = tableList($db);
    $missing = array();
    foreach ($need as $t) {
        if (empty($have[$t])) {
            $missing[] = $t;
        }
    }
    return $missing;
}

$need = array(
    'hrms_users',
    'hrms_roles',
    'hrms_user_roles',
    'hrms_permissions',
    'hrms_role_permissions',
    'hrms_user_permission_overrides',
    'hrms_permission_audit_logs',
    'hrms_employee_statutory_profiles',
    'hrms_employee_statutory_audit',
    'hrms_employee_salary_structures',
    'hrms_company_documents',
    'hrms_company_document_files',
    'hrms_company_document_acknowledgements',
);
// company docs table name variants
$altCompany = array('hrms_company_documents', 'hrms_company_policies');

echo "=== REQUIRED TABLES ON hrms_db ===\n";
$missingMain = requiredTablesPresent($hrms, array(
    'hrms_users','hrms_roles','hrms_user_roles','hrms_permissions','hrms_role_permissions',
    'hrms_user_permission_overrides','hrms_permission_audit_logs',
    'hrms_employee_statutory_profiles','hrms_employee_statutory_audit',
    'hrms_employee_salary_structures',
));
expect(empty($missingMain), 'core required tables on hrms_db' . (empty($missingMain) ? '' : (' missing=' . implode(',', $missingMain))));

$companyOk = false;
foreach (array('hrms_company_documents', 'hrms_company_policies', 'hrms_company_document_policies') as $t) {
    $r = $hrms->query("SHOW TABLES LIKE '" . $hrms->real_escape_string($t) . "'");
    if ($r && $r->num_rows) {
        echo "company_docs_table=$t\n";
        $companyOk = true;
        break;
    }
}
// broader search
if (!$companyOk) {
    $r = $hrms->query("SHOW TABLES LIKE '%company%document%'");
    while ($r && $row = $r->fetch_row()) {
        echo "company_like_table={$row[0]}\n";
        $companyOk = true;
    }
    $r = $hrms->query("SHOW TABLES LIKE '%document%polic%'");
    while ($r && $row = $r->fetch_row()) {
        echo "policy_like_table={$row[0]}\n";
        $companyOk = true;
    }
}
expect($companyOk, 'company documents/policies table present on hrms_db');

$payslipOk = false;
foreach (array('hrms_payslips', 'hrms_payroll_payslips', 'hrms_payslip_runs', 'hrms_payroll_runs') as $t) {
    $r = $hrms->query("SHOW TABLES LIKE '" . $hrms->real_escape_string($t) . "'");
    if ($r && $r->num_rows) {
        echo "payslip_related=$t\n";
        $payslipOk = true;
    }
}
if (!$payslipOk) {
    $r = $hrms->query("SHOW TABLES LIKE '%payslip%'");
    while ($r && $row = $r->fetch_row()) {
        echo "payslip_like={$row[0]}\n";
        $payslipOk = true;
    }
}
expect($payslipOk, 'payslip/payroll related tables on hrms_db');

echo "=== SCHEMA DIFF (tables only) ===\n";
$tMain = tableList($hrms);
$tRef = tableList($ref);
$tStage = tableList($stage);
$onlyRef = array_diff_key($tRef, $tMain);
$onlyStage = array_diff_key($tStage, $tMain);
$onlyMainVsRef = array_diff_key($tMain, $tRef);
$onlyMainVsStage = array_diff_key($tMain, $tStage);
echo 'hrms_db tables=' . count($tMain) . "\n";
echo 'local_ref tables=' . count($tRef) . "\n";
echo 'server_stage tables=' . count($tStage) . "\n";
echo 'only_in_local_ref=' . count($onlyRef) . "\n";
foreach (array_slice(array_keys($onlyRef), 0, 40) as $t) {
    echo "  REF_ONLY $t\n";
}
echo 'only_in_server_stage=' . count($onlyStage) . "\n";
foreach (array_slice(array_keys($onlyStage), 0, 40) as $t) {
    echo "  STAGE_ONLY $t\n";
}
echo 'in_main_not_ref=' . count($onlyMainVsRef) . "\n";
foreach (array_slice(array_keys($onlyMainVsRef), 0, 40) as $t) {
    echo "  MAIN_NOT_REF $t\n";
}
echo 'in_main_not_stage=' . count($onlyMainVsStage) . "\n";
foreach (array_slice(array_keys($onlyMainVsStage), 0, 40) as $t) {
    echo "  MAIN_NOT_STAGE $t\n";
}

function countSafe(mysqli $db, $table) {
    $r = @$db->query('SELECT COUNT(*) c FROM `' . str_replace('`', '``', $table) . '`');
    if (!$r) {
        return -1;
    }
    return (int) $r->fetch_assoc()['c'];
}

echo "=== KEY COUNTS ===\n";
$keyTables = array(
    'hrms_users',
    'hrms_user_roles',
    'hrms_roles',
    'hrms_employee_statutory_profiles',
    'hrms_employee_statutory_audit',
    'hrms_employee_salary_structures',
    'hrms_permission_audit_logs',
);
foreach ($keyTables as $t) {
    $a = isset($tMain[$t]) ? countSafe($hrms, $t) : -1;
    $b = isset($tRef[$t]) ? countSafe($ref, $t) : -1;
    $c = isset($tStage[$t]) ? countSafe($stage, $t) : -1;
    echo "$t main=$a ref=$b stage=$c\n";
}

echo "=== ROLE CONFLICTS ON hrms_db ===\n";
$r = $hrms->query("SELECT brand_id, user_id, COUNT(*) c,
 GROUP_CONCAT(CONCAT(id,':',role_id,':',IFNULL(branch_id,'NULL'),':p',is_primary) ORDER BY id SEPARATOR ' | ') d
 FROM hrms_user_roles WHERE status='active' AND is_primary=1
 GROUP BY brand_id, user_id HAVING c>1");
$conf = 0;
while ($r && $row = $r->fetch_assoc()) {
    echo json_encode($row) . "\n";
    $conf++;
}
expect($conf === 0, "no multi-primary conflicts on hrms_db (found=$conf)");

$mh = (int) $hrms->query('SELECT COUNT(*) c FROM hrms_users WHERE id IN (3396,3397,3398)')->fetch_assoc()['c'];
echo "mh_users_3396_3398_on_hrms_db=$mh\n";
expect($mh === 0, 'MH Enterprise conflict users not on local hrms_db');

$brands = (int) $hrms->query('SELECT COUNT(DISTINCT brand_id) c FROM hrms_users')->fetch_assoc()['c'];
echo "brands_on_hrms_db=$brands\n";

echo "=== FACTOR STATUTORY / BANK ===\n";
$r = $factor->query("SHOW TABLES LIKE 'user_statutory_identifiers'");
expect($r && $r->num_rows > 0, 'factor_db2.user_statutory_identifiers exists');
$r = $factor->query("SHOW TABLES LIKE 'user_bank_accounts'");
expect($r && $r->num_rows > 0, 'factor_db2.user_bank_accounts exists');
$r = $factor->query("SHOW TABLES LIKE 'user_documents'");
expect($r && $r->num_rows > 0, 'factor_db2.user_documents exists');

echo "=== CODE REFS TO TEMP DBS (scoped) ===\n";
$root = dirname(__DIR__, 2);
$scanRoots = array(
    $root . DIRECTORY_SEPARATOR . 'API',
    $root . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Config',
    $root . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Models' . DIRECTORY_SEPARATOR . 'HRMS',
    $root . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Services' . DIRECTORY_SEPARATOR . 'HRMS',
    $root . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR . 'tests',
    $root . DIRECTORY_SEPARATOR . 'docs' . DIRECTORY_SEPARATOR . 'reports',
);
$hits = array();
foreach ($scanRoots as $scanRoot) {
    if (!is_dir($scanRoot)) {
        continue;
    }
    $rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($scanRoot, FilesystemIterator::SKIP_DOTS));
    foreach ($rii as $file) {
        if (!$file->isFile() || strtolower($file->getExtension()) !== 'php' && strtolower($file->getExtension()) !== 'md') {
            continue;
        }
        $path = $file->getPathname();
        $txt = @file_get_contents($path);
        if ($txt === false) {
            continue;
        }
        if (strpos($txt, 'hrms_db_local_ref') !== false || strpos($txt, 'hrms_db_server_stage') !== false) {
            $hits[] = str_replace('\\', '/', substr($path, strlen($root) + 1));
        }
    }
}
echo 'temp_db_reference_files=' . count($hits) . "\n";
foreach ($hits as $h) {
    echo "  REF $h\n";
}
$runtimeHits = array();
foreach ($hits as $h) {
    if (strpos($h, 'app/') === 0 || strpos($h, 'API/') === 0) {
        $runtimeHits[] = $h;
    }
}
expect(empty($runtimeHits), 'no app/API runtime refs to temp DBs');

echo "STATS pass=$passN fail=$failN\n";
echo ($failN === 0 ? "VERIFY_OK\n" : "VERIFY_FAIL\n");
exit($failN === 0 ? 0 : 1);
