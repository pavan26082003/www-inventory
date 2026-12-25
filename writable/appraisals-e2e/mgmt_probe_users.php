<?php
$m = new mysqli('127.0.0.1', 'root', 'mysql', 'hrms_db');
if ($m->connect_error) { fwrite(STDERR, $m->connect_error); exit(1); }
// Find users named Praful or Admin-like
$r = $m->query("SELECT id, display_name, user_type, work_email, status FROM hrms_users WHERE display_name LIKE '%Praful%' OR display_name LIKE '%Shah%' OR user_type IN ('brand_admin','admin') ORDER BY id LIMIT 20");
while ($row = $r->fetch_assoc()) echo json_encode($row), PHP_EOL;
echo "---- roles ----\n";
$r = $m->query("SHOW TABLES LIKE '%role%'");
while ($t = $r->fetch_array()) echo $t[0], PHP_EOL;
