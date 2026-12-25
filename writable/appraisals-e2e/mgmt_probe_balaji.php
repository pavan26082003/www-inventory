<?php
$m = new mysqli('127.0.0.1', 'root', 'mysql', 'hrms_db');
// Find Balaji assignment at management
$r = $m->query("SELECT a.id, a.status, a.employee_user_id, u.display_name, u.employee_code
FROM hrms_appraisal_assignments a
JOIN hrms_users u ON u.id=a.employee_user_id
WHERE u.display_name LIKE '%Balaji%' OR u.employee_code='EMP0077'
ORDER BY a.id DESC LIMIT 10");
while ($row=$r->fetch_assoc()) echo "ASSIGN ".json_encode($row), PHP_EOL;

echo "---- approval steps ----\n";
$r = $m->query("SHOW COLUMNS FROM hrms_appraisal_approval_steps");
while ($c=$r->fetch_assoc()) echo $c['Field'], "\t", $c['Type'], PHP_EOL;

echo "---- recent steps for Balaji assignments ----\n";
$r = $m->query("SELECT s.* FROM hrms_appraisal_approval_steps s
JOIN hrms_appraisal_assignments a ON a.id=s.assignment_id
JOIN hrms_users u ON u.id=a.employee_user_id
WHERE u.employee_code='EMP0077' OR u.display_name LIKE '%Balaji%'
ORDER BY s.id DESC LIMIT 20");
if ($r) while ($row=$r->fetch_assoc()) echo json_encode($row), PHP_EOL; else echo $m->error, PHP_EOL;

echo "---- calibrations ----\n";
$r = $m->query("SELECT c.id,c.assignment_id,c.status,c.hr_final_rating,c.final_grade FROM hrms_appraisal_calibrations c
JOIN hrms_appraisal_assignments a ON a.id=c.assignment_id
JOIN hrms_users u ON u.id=a.employee_user_id
WHERE u.employee_code='EMP0077' ORDER BY c.id DESC LIMIT 5");
while ($row=$r->fetch_assoc()) echo json_encode($row), PHP_EOL;

echo "---- final results ----\n";
$r = $m->query("SELECT fr.id,fr.assignment_id,fr.status,fr.final_score,fr.final_grade FROM hrms_appraisal_final_results fr
JOIN hrms_users u ON u.id=fr.employee_user_id
WHERE u.employee_code='EMP0077' ORDER BY fr.id DESC LIMIT 5");
while ($row=$r->fetch_assoc()) echo json_encode($row), PHP_EOL;
