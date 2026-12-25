<?php
require dirname(dirname(__DIR__)) . '/tests/appraisals/e2e/bootstrap.php';
use Config\HRMS_Database;
$db = HRMS_Database::connect();
$c = $db->query("SHOW COLUMNS FROM hrms_employee_position_assignments");
while ($r = $c->fetch_assoc()) {
    if (stripos($r['Field'], 'manager') !== false || stripos($r['Field'], 'report') !== false) {
        echo $r['Field'] . "\n";
    }
}
echo "---acks---\n";
$c = $db->query('SHOW COLUMNS FROM hrms_exit_acknowledgements');
while ($r = $c->fetch_assoc()) {
    echo $r['Field'] . "\n";
}
