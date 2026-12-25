<?php
$h = new mysqli('127.0.0.1', 'root', 'mysql', 'hrms_db');
if ($h->connect_errno) { fwrite(STDERR, $h->connect_error . "\n"); exit(1); }
$r = $h->query("SHOW TABLES LIKE 'bk_ldr_%'");
while ($row = $r->fetch_row()) {
    echo $row[0] . "\n";
}
