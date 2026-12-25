<?php
require dirname(__DIR__)."/tests/appraisals/e2e/bootstrap.php";
$f=new mysqli("127.0.0.1","root","mysql","factor_db2",3306);
$e=new mysqli("127.0.0.1","root","mysql","erp_db",3306);
$h=Config\HRMS_Database::connect();
$email="exit_ui_bridge_probe2@example.test";
$pass="ProbePass!23"; $hash=password_hash($pass,PASSWORD_BCRYPT);
$f->query("DELETE FROM users WHERE email='$email'");
$f->query("INSERT INTO users (first_name,last_name,user_type,user_type_1,email,password,status,disable_login,deleted,phone,created_at) VALUES ('Probe','User','User','staff','$email','$hash','active',0,0,'1',NOW())");
$fid=(int)$f->insert_id;
$e->query("DELETE FROM erp_user_module_access WHERE user_id=$fid");
$e->query("DELETE FROM erp_users WHERE id=$fid OR email='$email'");
$e->query("INSERT INTO erp_users (id,external_user_id,identity_source,display_name,first_name,last_name,email,user_type,status,created_at) VALUES ($fid,$fid,'probe','Probe','P','U','$email','employee','active',NOW())");
$e->query("INSERT INTO erp_user_module_access (user_id,brand_id,module_key,access_status,access_level,created_at) VALUES ($fid,1,'hrms','active','admin',NOW())");
$h->query("DELETE FROM hrms_users WHERE external_user_id=$fid OR work_email='$email'");
$h->query("INSERT INTO hrms_users (brand_id,external_user_id,employee_code,first_name,last_name,display_name,work_email,personal_email,user_type,can_login,joining_date,employment_type,employment_stage,status,created_at) VALUES (1,$fid,'PROBE2','Probe','User','Probe','$email','$email','employee',1,CURDATE(),'full_time','confirmed','active',NOW())");
$model=new App\Models\HRMS\HRMSBaseModel();
$ctx=$model->buildHrmsErpContext($fid,$email,1);
echo "erp_ctx=".json_encode($ctx)."\n\n";
$scope=$model->resolveHrmsBrandIdForScope($ctx,1,1);
echo "scope=$scope\n";
$user=$model->getHrmsUserByExternalId((int)($ctx["erp_user_id"]?:$fid),$email,$scope);
echo "user=".json_encode($user)."\n";
// show brand access raw
$erp=new App\Models\ERP\ERPBaseModel();
echo "brand_access=".json_encode($erp->getUserBrandAccess($fid))."\n";
echo "module=".json_encode($erp->getModuleAccess($fid,1,0,"hrms"))."\n";
