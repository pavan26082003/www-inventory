<?php
$h = new mysqli('127.0.0.1', 'root', 'mysql', 'hrms_db');
$r = $h->query('SELECT id, designation_name, status FROM hrms_designations WHERE brand_id=1 ORDER BY id');
while ($row = $r->fetch_assoc()) echo json_encode($row) . PHP_EOL;
echo "---\n";
$r = $h->query("SHOW CREATE TABLE hrms_org_units");
$row = $r->fetch_row();
if (preg_match('/FOREIGN KEY.*?head_employee/i', $row[1], $m)) echo $m[0] . PHP_EOL;
echo substr($row[1], strpos($row[1], 'CONSTRAINT') ?: 0, 800) . PHP_EOL;
