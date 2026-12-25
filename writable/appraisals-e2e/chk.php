<?php
$m=new mysqli('127.0.0.1','root','mysql','hrms_db');
$r=$m->query('SELECT id,designation_name FROM hrms_designations WHERE brand_id=1 ORDER BY id LIMIT 10');
while($row=$r->fetch_assoc()) echo json_encode($row)."\n";
$c=$m->query('SELECT COUNT(*) c FROM hrms_appraisal_cycles')->fetch_assoc();
$a=$m->query('SELECT COUNT(*) c FROM hrms_appraisal_assignments')->fetch_assoc();
$t=$m->query('SELECT COUNT(*) c FROM hrms_appraisal_templates')->fetch_assoc();
echo "cycles={$c['c']} assignments={$a['c']} templates={$t['c']}\n";
