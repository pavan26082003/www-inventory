<?php
$m = new mysqli('127.0.0.1', 'root', 'mysql', 'hrms_db');
$uid = 1;
echo "USER_ROLES:\n";
$r = $m->query("SELECT ur.*, r.role_key, r.role_name FROM hrms_user_roles ur LEFT JOIN hrms_roles r ON r.id=ur.role_id WHERE ur.user_id=$uid");
if ($r) while ($row=$r->fetch_assoc()) echo json_encode($row), PHP_EOL; else echo $m->error, PHP_EOL;

echo "\nROLE PERMS for user roles:\n";
$sql = "SELECT DISTINCT p.permission_key
FROM hrms_user_roles ur
JOIN hrms_role_permissions rp ON rp.role_id = ur.role_id
JOIN hrms_permissions p ON p.id = rp.permission_id
WHERE ur.user_id = $uid
AND (p.permission_key LIKE 'appraisals%' OR p.permission_key = '*')
ORDER BY p.permission_key";
$r = $m->query($sql);
if ($r) { while ($row=$r->fetch_assoc()) echo $row['permission_key'], PHP_EOL; if ($r->num_rows===0) echo "(none)\n"; }
else echo $m->error, PHP_EOL;

echo "\nUSER OVERRIDES:\n";
$r = $m->query("SHOW TABLES LIKE 'hrms_user_permission%'");
while ($t=$r->fetch_array()) {
  echo "table ".$t[0]."\n";
  $q = $m->query("SELECT * FROM {$t[0]} WHERE user_id=$uid LIMIT 50");
  if ($q) while ($row=$q->fetch_assoc()) echo json_encode($row), PHP_EOL;
}

echo "\nALL ROLES:\n";
$r = $m->query("SELECT id, role_key, role_name, status FROM hrms_roles ORDER BY id");
while ($row=$r->fetch_assoc()) echo json_encode($row), PHP_EOL;
