<?php
$m = new mysqli('127.0.0.1', 'root', 'mysql', 'hrms_db');
$r = $m->query('SELECT id, status, acknowledged, published_at, locked_at, final_score, employee_user_id FROM hrms_appraisal_final_results WHERE id=2');
echo json_encode($r ? $r->fetch_assoc() : null, JSON_PRETTY_PRINT), PHP_EOL;
$r2 = $m->query("SELECT id, status, acknowledged, published_at, locked_at, final_score FROM hrms_appraisal_final_results WHERE status IN ('published','locked') ORDER BY id DESC LIMIT 5");
while ($row = $r2->fetch_assoc()) { echo json_encode($row), PHP_EOL; }
