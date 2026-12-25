<?php
mysqli_report(MYSQLI_REPORT_OFF);
$db = $argv[1] ?? 'hrms_db';
$tables = array_slice($argv, 2);
$h = new mysqli('127.0.0.1', 'root', 'mysql', $db);
if ($h->connect_errno) { echo "ERR: " . $h->connect_error . "\n"; exit(1); }
foreach ($tables as $t) {
    $r = $h->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='{$db}' AND TABLE_NAME='{$t}' ORDER BY ORDINAL_POSITION");
    if (!$r) { echo "{$t}: ERR {$h->error}\n"; continue; }
    $c = array();
    while ($x = $r->fetch_assoc()) { $c[] = $x['COLUMN_NAME']; }
    echo $t . ": " . implode(', ', $c) . "\n\n";
}
