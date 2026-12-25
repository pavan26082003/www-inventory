<?php
$h = new mysqli('127.0.0.1', 'root', 'mysql', 'hrms_db');
$r = $h->query('SHOW COLUMNS FROM hrms_designations');
while ($row = $r->fetch_assoc()) {
    echo $row['Field'] . "\t" . $row['Type'] . "\t" . $row['Null'] . "\t" . ($row['Default'] ?? '') . PHP_EOL;
}
