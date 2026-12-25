<?php
$m=new mysqli('127.0.0.1','root','mysql','hrms_db');
$cols=$m->query('SHOW COLUMNS FROM hrms_appraisal_final_results');
echo "final_results columns:\n";
while($c=$cols->fetch_assoc()) echo " - ".$c['Field']."\n";
echo "\nack table columns:\n";
$cols=$m->query('SHOW COLUMNS FROM hrms_appraisal_acknowledgements');
while($c=$cols->fetch_assoc()) echo " - ".$c['Field']."\n";

echo "\nBalaji results (user 41):\n";
$rs=$m->query("SELECT fr.id,fr.assignment_id,fr.cycle_id,fr.status,fr.final_score,fr.final_grade,fr.final_rating,fr.published_at,fr.locked_at,c.cycle_name
FROM hrms_appraisal_final_results fr
LEFT JOIN hrms_appraisal_cycles c ON c.id=fr.cycle_id
WHERE fr.employee_user_id=41
ORDER BY fr.id");
while($r=$rs->fetch_assoc()) echo json_encode($r)."\n";

echo "\nack rows for Balaji results:\n";
$acks=$m->query("SELECT * FROM hrms_appraisal_acknowledgements WHERE employee_user_id=41 OR final_result_id IN (SELECT id FROM hrms_appraisal_final_results WHERE employee_user_id=41) ORDER BY id");
if($acks){ while($a=$acks->fetch_assoc()) echo json_encode($a)."\n"; }
else echo $m->error."\n";

echo "\nall acks:\n";
$all=$m->query("SELECT id,brand_id,final_result_id,assignment_id,employee_user_id,acknowledgement_status,acknowledgement_note,acknowledged_at FROM hrms_appraisal_acknowledgements ORDER BY id DESC LIMIT 20");
while($a=$all->fetch_assoc()) echo json_encode($a)."\n";
