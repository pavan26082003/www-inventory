<?php
/**
 * Prove EXIT-UI-UAT-20260807 fixtures are gone.
 */
$prefix = 'EXIT-UI-UAT-20260807';
$codeLike = $prefix . '%';
$reasonLike = $prefix . '%';
$factorEmailLike = 'exit_ui_uat_20260807%@example.test';
$erpEmailLike = $factorEmailLike;
$root = dirname(__DIR__, 2);
require $root . '/tests/appraisals/e2e/bootstrap.php';

/** @var mysqli $db */
$db = Config\HRMS_Database::connect();
/** @var mysqli $erp */
$erp = Config\ERP_Database::connect();
$factor = new mysqli('127.0.0.1', 'root', 'mysql', 'factor_db2', 3306);
if ($factor->connect_errno) {
    fwrite(STDERR, 'factor connect failed' . PHP_EOL);
    exit(2);
}

$checks = array();

$stmt = $db->prepare('SELECT COUNT(*) c FROM hrms_exit_records WHERE reason LIKE ?');
$stmt->bind_param('s', $reasonLike);
$stmt->execute();
$checks['hrms_exit_records'] = (int) ($stmt->get_result()->fetch_assoc()['c'] ?? 0);
$stmt->close();

$stmt = $db->prepare('SELECT COUNT(*) c FROM hrms_users WHERE employee_code LIKE ?');
$stmt->bind_param('s', $codeLike);
$stmt->execute();
$checks['hrms_users'] = (int) ($stmt->get_result()->fetch_assoc()['c'] ?? 0);
$stmt->close();

$stmt = $erp->prepare('SELECT COUNT(*) c FROM erp_users WHERE email LIKE ?');
$stmt->bind_param('s', $erpEmailLike);
$stmt->execute();
$checks['erp_users'] = (int) ($stmt->get_result()->fetch_assoc()['c'] ?? 0);
$stmt->close();

$stmt = $factor->prepare('SELECT COUNT(*) c FROM users WHERE email LIKE ?');
$stmt->bind_param('s', $factorEmailLike);
$stmt->execute();
$checks['factor_users'] = (int) ($stmt->get_result()->fetch_assoc()['c'] ?? 0);
$stmt->close();
$factor->close();

$ok = $checks['hrms_exit_records'] === 0
    && $checks['hrms_users'] === 0
    && $checks['erp_users'] === 0
    && $checks['factor_users'] === 0;

echo json_encode(array(
    'prefix' => $prefix,
    'ok' => $ok,
    'checks' => $checks,
), JSON_PRETTY_PRINT) . PHP_EOL;
exit($ok ? 0 : 1);
