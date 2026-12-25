<?php

/** Read-only evidence for the requested 177 -> 240 Messaging QA pair. */
$root = dirname(__DIR__, 2);
if (!defined('FCPATH')) { define('FCPATH', $root . DIRECTORY_SEPARATOR); }
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

$ids = array(177, 240);
$factor = \Config\Database::connect('default', false);
$hrms = \Config\HRMS_Database::ci();
$messaging = \Config\Messaging\Database::ci();
$erp = \Config\ERP_Database::ci();

foreach ($ids as $factorUserId) {
    $factorRow = $factor->query(
        'SELECT id,status,deleted,disable_login FROM users WHERE id=? LIMIT 1',
        array($factorUserId)
    )->getRowArray();
    $hrmsRows = $hrms->query(
        "SELECT brand_id,id AS employee_id,factor_user_id,status,can_login FROM hrms_users
         WHERE factor_user_id=? AND user_type='employee' ORDER BY brand_id,id",
        array($factorUserId)
    )->getResultArray();
    $directoryRows = $messaging->query(
        'SELECT brand_id,factor_user_id,status,can_message FROM msg_directory_profiles WHERE factor_user_id=? ORDER BY brand_id',
        array($factorUserId)
    )->getResultArray();
    $erpRows = $erp->query(
        "SELECT eu.id AS erp_user_id,eu.external_user_id,bm.brand_id,bm.membership_status
         FROM erp_users eu
         INNER JOIN erp_brand_members bm ON bm.user_id=eu.id
         WHERE eu.external_user_id=? ORDER BY bm.brand_id,eu.id",
        array($factorUserId)
    )->getResultArray();

    echo json_encode(array(
        'factor_user_id' => $factorUserId,
        'factor' => $factorRow ?: null,
        'hrms' => $hrmsRows,
        'erp_brand_membership' => $erpRows,
        'messaging_directory' => $directoryRows,
    ), JSON_UNESCAPED_SLASHES) . PHP_EOL;
}
