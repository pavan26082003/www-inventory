<?php
$m = new mysqli('127.0.0.1', 'root', 'mysql', 'hrms_db');
$r = $m->query('SELECT * FROM hrms_appraisal_acknowledgements WHERE final_result_id=2 OR employee_user_id=41 ORDER BY id DESC LIMIT 5');
if (!$r) { echo $m->error, PHP_EOL; exit; }
while ($row = $r->fetch_assoc()) echo json_encode($row), PHP_EOL;
if ($r->num_rows === 0) echo "no_ack_rows\n";
