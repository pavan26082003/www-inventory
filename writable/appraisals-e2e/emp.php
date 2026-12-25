<?php
$m=new mysqli('127.0.0.1','root','mysql','hrms_db');
foreach([41,4,8] as $id){
  $u=$m->query("SELECT id,employee_code,display_name,department_id,employment_stage,employment_type,user_type,status FROM hrms_users WHERE id=$id")->fetch_assoc();
  echo json_encode($u)."\n";
}
