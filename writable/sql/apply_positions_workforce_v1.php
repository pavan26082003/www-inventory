<?php
$sqlFile = __DIR__ . '/employee_positions_workforce_v1.sql';
$sql = file_get_contents($sqlFile);
$h = new mysqli('127.0.0.1', 'root', 'mysql', 'hrms_db');
if ($h->connect_errno) {
    fwrite(STDERR, $h->connect_error . "\n");
    exit(1);
}
if (!$h->multi_query($sql)) {
    fwrite(STDERR, $h->error . "\n");
    exit(1);
}
do {
    if ($r = $h->store_result()) {
        $r->free();
    }
} while ($h->more_results() && $h->next_result());
foreach (array('hrms_positions', 'hrms_position_seats', 'hrms_employee_position_assignments', 'hrms_position_bootstrap_reviews') as $t) {
    $r = $h->query("SHOW TABLES LIKE '{$t}'");
    echo $t . '=' . (($r && $r->num_rows) ? 'OK' : 'MISSING') . "\n";
}
