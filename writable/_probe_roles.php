<?php
require dirname(__DIR__)."/tests/appraisals/e2e/bootstrap.php";
$h=Config\HRMS_Database::connect();
$r=$h->query("SELECT r.role_key,p.permission_key FROM hrms_roles r INNER JOIN hrms_role_permissions rp ON rp.role_id=r.id INNER JOIN hrms_permissions p ON p.id=rp.permission_id WHERE r.role_key IN ('admin','hr','manager','employee') AND (p.permission_key LIKE 'exit.%' OR p.permission_key='*') ORDER BY r.role_key,p.permission_key");
while($row=$r->fetch_assoc()){ echo json_encode($row)."\n"; }
$r=$h->query("SELECT ur.user_id,u.display_name,r.role_key FROM hrms_user_roles ur INNER JOIN hrms_users u ON u.id=ur.user_id INNER JOIN hrms_roles r ON r.id=ur.role_id WHERE ur.user_id IN (1,41,3,4,5) ");
while($row=$r->fetch_assoc()){ echo "UR ".json_encode($row)."\n"; }
