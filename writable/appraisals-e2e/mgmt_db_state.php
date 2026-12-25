<?php
$mysqli = new mysqli('127.0.0.1','root','mysql','hrms_db');
$r = $mysqli->query('SELECT id,status,finalized_at FROM hrms_appraisal_assignments WHERE id=146')->fetch_assoc();
echo "assignment=".json_encode($r).PHP_EOL;
$s = $mysqli->query("SELECT id,step_key,status,acted_by_user_id,acted_at,LEFT(COALESCE(remarks,''),80) remarks FROM hrms_appraisal_approval_steps WHERE assignment_id=146 ORDER BY id");
while ($row = $s->fetch_assoc()) echo "step=".json_encode($row).PHP_EOL;
$c = $mysqli->query('SELECT id,status FROM hrms_appraisal_calibrations WHERE assignment_id=146 ORDER BY id DESC LIMIT 1')->fetch_assoc();
echo "cal=".json_encode($c).PHP_EOL;
$fr = $mysqli->query('SELECT id,status,final_score,final_grade FROM hrms_appraisal_final_results WHERE assignment_id=146 ORDER BY id DESC LIMIT 1')->fetch_assoc();
echo "result=".json_encode($fr).PHP_EOL;
