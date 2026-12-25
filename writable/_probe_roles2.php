<?php
require dirname(__DIR__)."/tests/appraisals/e2e/bootstrap.php";
$h=Config\HRMS_Database::connect();
$r=$h->query("SELECT COUNT(*) c FROM hrms_role_permissions rp INNER JOIN hrms_roles r ON r.id=rp.role_id WHERE r.role_key='admin'");
echo "admin perms count=".$r->fetch_assoc()["c"]."\n";
$r=$h->query("SELECT p.permission_key FROM hrms_role_permissions rp INNER JOIN hrms_roles r ON r.id=rp.role_id INNER JOIN hrms_permissions p ON p.id=rp.permission_id WHERE r.role_key='admin' AND p.permission_key LIKE 'exit%'");
echo "admin exit:\n"; while($row=$r->fetch_assoc()) echo $row["permission_key"]."\n";
$r=$h->query("SELECT p.permission_key FROM hrms_role_permissions rp INNER JOIN hrms_roles r ON r.id=rp.role_id INNER JOIN hrms_permissions p ON p.id=rp.permission_id WHERE r.role_key='hr' AND p.permission_key LIKE 'exit%'");
echo "hr exit:\n"; while($row=$r->fetch_assoc()) echo $row["permission_key"]."\n";
$r=$h->query("SELECT p.permission_key FROM hrms_role_permissions rp INNER JOIN hrms_roles r ON r.id=rp.role_id INNER JOIN hrms_permissions p ON p.id=rp.permission_id WHERE r.role_key='manager' AND p.permission_key LIKE 'exit%'");
echo "manager exit:\n"; while($row=$r->fetch_assoc()) echo $row["permission_key"]."\n";
$r=$h->query("SELECT permission_key FROM hrms_permissions WHERE permission_key IN ('*','exit.manage','exit.view','exit.cases.approve')");
while($row=$r->fetch_assoc()) echo "key ".$row["permission_key"]."\n";
