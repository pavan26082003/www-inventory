<?php
// CLI-only audit of the uploaded server models against LOCAL databases.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__, 2);
require $root . '/app/Config/HRMS_Database.php';
require $root . '/app/Config/ERP_Database.php';
require __DIR__ . '/ERPBaseModel.php';
require __DIR__ . '/HRMSBaseModel.php';
require __DIR__ . '/HRMSEmployeeModel.php';
$auditLogCount = 0;
function log_message($level, $message) {
    global $auditLogCount;
    $auditLogCount++;
    echo 'LOG level=' . $level . ' (message omitted to avoid personal data)' . PHP_EOL;
}
$db = Config\HRMS_Database::connect();
$erp = Config\ERP_Database::connect();
$settings = $db->query('SELECT VERSION() AS version, @@SESSION.sql_mode AS sql_mode')->fetch_assoc();
echo 'PHP=' . PHP_VERSION . PHP_EOL;
echo 'DB=' . $settings['version'] . PHP_EOL;
echo 'SQL_MODE=' . $settings['sql_mode'] . PHP_EOL;
foreach (array($db, $erp) as $connection) {
    if (!$connection->query('START TRANSACTION READ ONLY')) { throw new RuntimeException('Cannot start read-only transaction'); }
}
try {
    // Run with mysqli strict reporting to ensure SQL errors cannot hide as [];
    // the second run also exercises the production-style report-off behavior.
    foreach (array('strict' => MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT, 'off' => MYSQLI_REPORT_OFF) as $label => $mode) {
        mysqli_report($mode);
        $model = new App\Models\HRMS\HRMSEmployeeModel();
        $payload = $model->getEmployeeListPageData(1);
        echo 'MODEL ' . $label . ' PASS stage=' . $model->getPayloadStage() . ' employees=' . count($payload['employees']) . PHP_EOL;
    }
    echo 'LOG_COUNT=' . $auditLogCount . PHP_EOL;
} catch (Throwable $e) {
    echo 'FAIL ' . get_class($e) . ' code=' . $e->getCode() . ' file=' . basename($e->getFile()) . ' line=' . $e->getLine() . PHP_EOL;
    exit(1);
} finally {
    $db->rollback();
    $erp->rollback();
}
