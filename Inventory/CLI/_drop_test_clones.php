<?php
$m = new mysqli('127.0.0.1', 'root', 'mysql');
$r = $m->query("SHOW DATABASES LIKE 'inventory_core_workflow_test_%'");
while ($row = $r->fetch_array()) {
    echo "Dropping {$row[0]}\n";
    $m->query('DROP DATABASE `' . $row[0] . '`');
}
echo "done\n";
