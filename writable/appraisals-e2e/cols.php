<?php
$m=new mysqli('127.0.0.1','root','mysql','hrms_db');
$c=$m->query('SHOW COLUMNS FROM hrms_employee_lifecycle_events');
while($r=$c->fetch_assoc()) echo $r['Field']."\n";
