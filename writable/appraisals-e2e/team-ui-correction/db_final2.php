<?php
$m = new mysqli('127.0.0.1', 'root', 'mysql', 'hrms_db');
$r = $m->query('DESCRIBE hrms_appraisal_final_results');
while ($row = $r->fetch_assoc()) { echo $row['Field'], "\t", $row['Type'], PHP_EOL; }
echo "----\n";
$r2 = $m->query('SELECT * FROM hrms_appraisal_final_results WHERE id=2 LIMIT 1');
$row = $r2 ? $r2->fetch_assoc() : null;
echo json_encode($row, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES), PHP_EOL;
