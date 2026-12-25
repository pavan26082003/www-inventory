<?php
$sqlFile = __DIR__ . '/employee_organization_v1_org_units.sql';
$sql = file_get_contents($sqlFile);
if ($sql === false) {
    fwrite(STDERR, "Cannot read SQL file\n");
    exit(1);
}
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
$r = $h->query("SHOW TABLES LIKE 'hrms_org_units'");
echo ($r && $r->num_rows) ? "TABLE_OK\n" : "TABLE_MISSING\n";
$r = $h->query('SHOW CREATE TABLE hrms_org_units');
$row = $r->fetch_array();
echo substr($row[1], 0, 120) . "...\n";
