<?php
$m=new mysqli('127.0.0.1','root','mysql','hrms_db');
$a=$m->query('SELECT id,status,finalized_at,published_at,updated_at FROM hrms_appraisal_assignments WHERE id=146')->fetch_assoc();
$f=$m->query('SELECT id,status,final_score,final_grade,published_at,updated_at FROM hrms_appraisal_final_results WHERE assignment_id=146 ORDER BY id DESC LIMIT 1')->fetch_assoc();
echo "assignment=".json_encode($a,JSON_PRETTY_PRINT).PHP_EOL;
echo "result=".json_encode($f,JSON_PRETTY_PRINT).PHP_EOL;
