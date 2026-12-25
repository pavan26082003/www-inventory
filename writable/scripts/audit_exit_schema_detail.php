<?php
require dirname(dirname(__DIR__)) . '/tests/appraisals/e2e/bootstrap.php';
use Config\HRMS_Database;
$db = HRMS_Database::connect();
$tables = array(
    'hrms_exit_interviews',
    'hrms_exit_documents',
    'hrms_exit_notification_deliveries',
    'hrms_exit_acknowledgements',
    'hrms_exit_notice_details',
    'hrms_exit_records',
    'hrms_exit_case_reviews',
);
foreach ($tables as $t) {
    echo "=== {$t} ===\n";
    $c = $db->query("SHOW COLUMNS FROM {$t}");
    if (!$c) {
        echo "MISSING\n\n";
        continue;
    }
    while ($r = $c->fetch_assoc()) {
        echo $r['Field'] . ' | ' . $r['Type'] . "\n";
    }
    $n = $db->query("SELECT COUNT(*) AS c FROM {$t}");
    $row = $n ? $n->fetch_assoc() : array('c' => '?');
    echo 'rows=' . $row['c'] . "\n\n";
}
echo "=== exit_type values in use ===\n";
$r = $db->query('SELECT exit_type, COUNT(*) c FROM hrms_exit_records GROUP BY exit_type');
while ($row = $r->fetch_assoc()) {
    echo $row['exit_type'] . '=' . $row['c'] . "\n";
}
echo "\n=== sample interview row ===\n";
$r = @$db->query('SELECT * FROM hrms_exit_interviews LIMIT 1');
echo $r && ($row = $r->fetch_assoc()) ? json_encode($row) . "\n" : "none\n";
echo "\n=== sample notification row ===\n";
$r = @$db->query('SELECT * FROM hrms_exit_notification_deliveries LIMIT 1');
echo $r && ($row = $r->fetch_assoc()) ? json_encode($row) . "\n" : "none\n";
echo "\n=== sample document row ===\n";
$r = @$db->query('SELECT * FROM hrms_exit_documents LIMIT 1');
echo $r && ($row = $r->fetch_assoc()) ? json_encode($row) . "\n" : "none\n";
