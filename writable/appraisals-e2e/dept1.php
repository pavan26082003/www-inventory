<?php
$m=new mysqli('127.0.0.1','root','mysql','hrms_db');
$r=$m->query("SELECT id,employee_code,display_name,employment_stage,employment_type FROM hrms_users WHERE brand_id=1 AND department_id=1 AND status='active' AND user_type='employee'");
while($row=$r->fetch_assoc()) echo json_encode($row)."\n";
