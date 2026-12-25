<?php
require dirname(dirname(__DIR__)) . '/tests/appraisals/e2e/bootstrap.php';
use Config\HRMS_Database;
$db = HRMS_Database::connect();

function rows(mysqli $db, $sql) {
    $r = @$db->query($sql);
    $out = array();
    if ($r) while ($row = $r->fetch_assoc()) $out[] = $row;
    return $out;
}

echo "=== TABLES matching form/career/setup ===\n";
foreach (rows($db, "SHOW TABLES") as $t) {
    $n = implode('', $t);
    if (stripos($n, 'form') !== false || stripos($n, 'career') !== false || stripos($n, 'source') !== false || stripos($n, 'referral') !== false || stripos($n, 'setup') !== false) {
        echo $n . "\n";
    }
}

echo "\n=== CAREERS-like ===\n";
foreach (array('hrms_recruitment_careers','hrms_careers_settings','hrms_recruitment_settings','hrms_recruitment_brand_settings') as $t) {
    $c = rows($db, "SELECT COUNT(*) c FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='$t'");
    if (!empty($c[0]['c'])) {
        echo "$t exists\n";
        foreach (rows($db, "SELECT * FROM $t LIMIT 5") as $r) echo json_encode($r)."\n";
    }
}

echo "\n=== SOURCE LINKS ===\n";
foreach (rows($db, "SELECT id, job_id, source_channel, status, public_token FROM hrms_recruitment_job_source_links WHERE brand_id=1 ORDER BY id DESC LIMIT 15") as $r) {
    echo json_encode($r)."\n";
}

echo "\n=== PUBLIC FORMS tables ===\n";
foreach (rows($db, "SHOW TABLES LIKE '%form%'") as $t) echo implode('', $t)."\n";
