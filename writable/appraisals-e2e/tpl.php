<?php
$m=new mysqli('127.0.0.1','root','mysql','hrms_db');
$t=$m->query('SELECT id,applies_to_json FROM hrms_appraisal_templates WHERE id=13')->fetch_assoc();
echo $t['applies_to_json']."\n";
