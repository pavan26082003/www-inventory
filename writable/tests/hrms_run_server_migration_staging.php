<?php
/**
 * Apply production migration SQL against hrms_db_server_stage (never production).
 */
$mysql = 'C:\\Program Files\\Ampps\\mysql\\bin\\mysql.exe';
$stageDb = 'hrms_db_server_stage';
$dir = dirname(__DIR__, 2) . '/docs/sql/server_migration_20261123';
$files = array(
    'preflight' => $dir . '/HRMS_Server_Preflight_Check.sql',
    'migration' => $dir . '/HRMS_Server_Final_Schema_Update.sql',
    'verify' => $dir . '/HRMS_Server_Post_Migration_Verification.sql',
);

function rewriteSql($sql, $stageDb)
{
    $sql = str_replace('USE `hrms_db`;', 'USE `' . $stageDb . '`;', $sql);
    $sql = str_replace("TABLE_SCHEMA = 'hrms_db'", "TABLE_SCHEMA = '" . $stageDb . "'", $sql);
    $sql = str_replace('`hrms_db`.`', '`' . $stageDb . '`.', $sql);
    return $sql;
}

function runSqlFile($mysql, $stageDb, $path, $label)
{
    $sql = file_get_contents($path);
    if ($sql === false) {
        throw new RuntimeException('Unable to read ' . $path);
    }
    $sql = rewriteSql($sql, $stageDb);
    $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'hrms_mig_' . $label . '_' . time() . '.sql';
    file_put_contents($tmp, $sql);
    $cmd = '"' . $mysql . '" -uroot -pmysql --force ' . escapeshellarg($stageDb) . ' < ' . escapeshellarg($tmp) . ' 2>&1';
    // PowerShell-friendly via Get-Content pipe alternative:
    $descriptors = array(
        0 => array('pipe', 'r'),
        1 => array('pipe', 'w'),
        2 => array('pipe', 'w'),
    );
    $proc = proc_open('"' . $mysql . '" -uroot -pmysql --force ' . $stageDb, $descriptors, $pipes);
    if (!is_resource($proc)) {
        throw new RuntimeException('Unable to start mysql for ' . $label);
    }
    fwrite($pipes[0], $sql);
    fclose($pipes[0]);
    $out = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $code = proc_close($proc);
    @unlink($tmp);
    echo "==== {$label} exit={$code} ====\n";
    if (trim($out) !== '') {
        echo $out . "\n";
    }
    if (trim($err) !== '') {
        echo $err . "\n";
    }
    return $code;
}

$mysqli = new mysqli('127.0.0.1', 'root', 'mysql', $stageDb);
$before = array(
    'users' => (int) $mysqli->query('SELECT COUNT(*) c FROM hrms_users')->fetch_assoc()['c'],
    'employees' => (int) $mysqli->query("SELECT COUNT(*) c FROM hrms_users WHERE user_type='employee'")->fetch_assoc()['c'],
    'salary' => (int) $mysqli->query('SELECT COUNT(*) c FROM hrms_employee_salary_structures')->fetch_assoc()['c'],
    'attendance' => (int) $mysqli->query('SELECT COUNT(*) c FROM hrms_daily_attendance')->fetch_assoc()['c'],
    'runs' => (int) $mysqli->query('SELECT COUNT(*) c FROM hrms_payroll_runs')->fetch_assoc()['c'],
    'items' => (int) $mysqli->query('SELECT COUNT(*) c FROM hrms_payroll_run_items')->fetch_assoc()['c'],
    'payslips' => (int) $mysqli->query('SELECT COUNT(*) c FROM hrms_payslips')->fetch_assoc()['c'],
);
echo "BEFORE " . json_encode($before) . PHP_EOL;

runSqlFile($mysql, $stageDb, $files['preflight'], 'preflight');
runSqlFile($mysql, $stageDb, $files['migration'], 'migration_1');
runSqlFile($mysql, $stageDb, $files['migration'], 'migration_2_idempotent');
runSqlFile($mysql, $stageDb, $files['verify'], 'verify');

$mysqli = new mysqli('127.0.0.1', 'root', 'mysql', $stageDb);
$after = array(
    'users' => (int) $mysqli->query('SELECT COUNT(*) c FROM hrms_users')->fetch_assoc()['c'],
    'employees' => (int) $mysqli->query("SELECT COUNT(*) c FROM hrms_users WHERE user_type='employee'")->fetch_assoc()['c'],
    'salary' => (int) $mysqli->query('SELECT COUNT(*) c FROM hrms_employee_salary_structures')->fetch_assoc()['c'],
    'attendance' => (int) $mysqli->query('SELECT COUNT(*) c FROM hrms_daily_attendance')->fetch_assoc()['c'],
    'runs' => (int) $mysqli->query('SELECT COUNT(*) c FROM hrms_payroll_runs')->fetch_assoc()['c'],
    'items' => (int) $mysqli->query('SELECT COUNT(*) c FROM hrms_payroll_run_items')->fetch_assoc()['c'],
    'payslips' => (int) $mysqli->query('SELECT COUNT(*) c FROM hrms_payslips')->fetch_assoc()['c'],
);
echo "AFTER  " . json_encode($after) . PHP_EOL;
echo ($before === $after) ? "COUNTS_UNCHANGED OK\n" : "COUNTS_CHANGED FAIL\n";

$missing = array();
foreach (array(
    'hrms_company_documents','hrms_company_document_versions','hrms_company_document_views',
    'hrms_company_document_acknowledgments','hrms_company_document_notifications',
    'hrms_company_document_publish_events','hrms_employee_statutory_profiles',
    'hrms_employee_statutory_audit','hrms_payroll_payslip_preferences'
) as $t) {
    $n = (int) $mysqli->query("SELECT COUNT(*) c FROM information_schema.tables WHERE table_schema='{$stageDb}' AND table_name='{$t}'")->fetch_assoc()['c'];
    if ($n !== 1) {
        $missing[] = $t;
    }
}
$cols = array(
    array('hrms_payroll_runs','payslip_template_key'),
    array('hrms_payslips','template_key'),
    array('hrms_payslips','template_version'),
    array('hrms_payslips','document_sha256'),
);
foreach ($cols as $pair) {
    $n = (int) $mysqli->query("SELECT COUNT(*) c FROM information_schema.columns WHERE table_schema='{$stageDb}' AND table_name='{$pair[0]}' AND column_name='{$pair[1]}'")->fetch_assoc()['c'];
    if ($n !== 1) {
        $missing[] = $pair[0] . '.' . $pair[1];
    }
}
$badCollation = $mysqli->query("SELECT table_name FROM information_schema.tables WHERE table_schema='{$stageDb}' AND table_name IN ('hrms_company_documents','hrms_employee_statutory_profiles','hrms_payroll_payslip_preferences') AND table_collation='utf8mb4_0900_ai_ci'");
$bad = array();
while ($row = $badCollation->fetch_assoc()) {
    $bad[] = $row['table_name'];
}

echo empty($missing) ? "SCHEMA_OBJECTS OK\n" : ("SCHEMA_OBJECTS FAIL " . implode(',', $missing) . "\n");
echo empty($bad) ? "COLLATION OK (no 0900)\n" : ("COLLATION FAIL " . implode(',', $bad) . "\n");

$prefs = (int) $mysqli->query('SELECT COUNT(*) c FROM hrms_payroll_payslip_preferences')->fetch_assoc()['c'];
echo "payslip_preferences_rows={$prefs}\n";
echo "STAGING_TEST_DONE\n";
