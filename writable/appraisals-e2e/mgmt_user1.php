<?php
$m=new mysqli('127.0.0.1','root','mysql','hrms_db');
$u=$m->query('SELECT id,display_name,user_type FROM hrms_users WHERE id=1')->fetch_assoc();
echo json_encode($u, JSON_PRETTY_PRINT), PHP_EOL;
