<?php
$f=new mysqli("127.0.0.1","root","mysql","factor_db2",3306);
$e=new mysqli("127.0.0.1","root","mysql","erp_db",3306);
$h=new mysqli("127.0.0.1","root","mysql","hrms_db",3306);
$f->query("DELETE FROM users WHERE email LIKE 'exit_ui_%@example.test' OR email LIKE 'exit_ui_bridge%'");
$h->query("DELETE FROM hrms_user_permission_overrides WHERE reason LIKE 'EXIT-UI-UAT%'");
$h->query("DELETE FROM hrms_users WHERE employee_code LIKE 'EXIT-UI-UAT%' OR employee_code LIKE 'PROBE%'");
$e->query("DELETE FROM erp_user_module_access WHERE user_id>=9200 AND user_id<10000");
$e->query("DELETE FROM erp_user_brand_access WHERE user_id>=9200 AND user_id<10000");
$e->query("DELETE FROM erp_users WHERE id>=9200 AND id<10000 AND email LIKE '%example.test'");
echo "ok\n";
