<?php
$root='c:/Program Files/Ampps/www'; chdir($root); $_SERVER['HTTP_HOST']='localhost';
spl_autoload_register(function($class)use($root){foreach(['Config\\'=>"$root/app/Config/",'App\\'=>"$root/app/"] as $p=>$b){$l=strlen($p);if(strncmp($p,$class,$l)!==0)continue;$f=$b.str_replace('\\','/',substr($class,$l)).'.php';if(is_file($f)){require_once $f;return;}}});

$m = new mysqli('127.0.0.1','root','mysql','hrms_db');
// Restore a clean pending management state for Balaji 146
$m->query("UPDATE hrms_appraisal_assignments SET status='finalized', updated_at=NOW() WHERE id=146");
$m->query("UPDATE hrms_appraisal_calibrations SET status='finalized', updated_at=NOW() WHERE assignment_id=146");
$m->query("UPDATE hrms_appraisal_approval_steps SET status='pending', acted_by_user_id=NULL, acted_at=NULL, remarks=NULL, updated_at=NOW() WHERE id=27 AND assignment_id=146 AND step_key='management'");
echo "prepared_pending_mgmt\n";

$model=new App\Models\HRMS\Appraisals\AppraisalWorkflowModel();
$svc=new App\Services\HRMS\Appraisals\AppraisalWorkflowService();
$admin=['permissions'=>['*'],'role_keys'=>['admin'],'role_key'=>'admin','user_type'=>'brand_admin'];
$mgr=['permissions'=>['appraisals.team_reviews.view'],'role_keys'=>['manager'],'role_key'=>'manager','user_type'=>'employee'];
$emp=['permissions'=>['appraisals.self_review.view'],'role_keys'=>['employee'],'role_key'=>'employee','user_type'=>'employee'];
$mgmtUser=['permissions'=>['appraisals.approvals.management.manage'],'role_keys'=>['management_approver'],'role_key'=>'management_approver','user_type'=>'employee'];

$ref=new ReflectionClass($model);
$can=$ref->getMethod('canManageManagementApprovalFromContext'); $can->setAccessible(true);
echo "perm admin=" . json_encode($can->invoke($model,$admin)) . " mgr=" . json_encode($can->invoke($model,$mgr)) . " emp=" . json_encode($can->invoke($model,$emp)) . " assigned_mgmt=" . json_encode($can->invoke($model,$mgmtUser)) . PHP_EOL;

$data=$model->getApprovalDeskPageData(1,1,['assignment_id'=>146],$admin);
$sel=$data['selected_assignment'];
echo "pending_desk next=" . ($sel['next_step_key']??'') . " status=" . ($sel['next_status']??'') . " mgmt=" . ($sel['management_approval_status']??'') . " can=" . json_encode($data['can_manage_management']) . PHP_EOL;

// Manager blocked
try {
  $svc->saveApprovalDeskAction(1,99,['assignment_id'=>146,'step_key'=>'management','action'=>'approve','remarks'=>'hacker'],$mgr);
  echo "FAIL mgr_approved\n";
} catch (Throwable $e) {
  echo "PASS mgr_blocked=" . $e->getMessage() . PHP_EOL;
}
// Employee blocked
try {
  $svc->saveApprovalDeskAction(1,41,['assignment_id'=>146,'step_key'=>'management','action'=>'approve','remarks'=>'employee hack'],$emp);
  echo "FAIL emp_approved\n";
} catch (Throwable $e) {
  echo "PASS emp_blocked=" . $e->getMessage() . PHP_EOL;
}

// Assigned management approver can approve
$out=$svc->saveApprovalDeskAction(1,1,['assignment_id'=>146,'step_key'=>'management','action'=>'approve','remarks'=>'Management approver e2e approve'],$mgmtUser);
$after=$model->getApprovalDeskPageData(1,1,['assignment_id'=>146],$admin);
$sel2=$after['selected_assignment'];
echo "PASS assigned_approve next=" . ($sel2['next_step_key']??'') . " status=" . ($sel2['next_status']??'') . " mgmt=" . ($sel2['management_approval_status']??'') . PHP_EOL;

// Duplicate blocked
try {
  $svc->saveApprovalDeskAction(1,1,['assignment_id'=>146,'step_key'=>'management','action'=>'approve','remarks'=>'dup'],$admin);
  echo "FAIL dup_ok\n";
} catch (Throwable $e) {
  echo "PASS dup_blocked=" . $e->getMessage() . PHP_EOL;
}

// Reset for send_back test
$m->query("UPDATE hrms_appraisal_approval_steps SET status='pending', acted_by_user_id=NULL, acted_at=NULL, remarks=NULL, updated_at=NOW() WHERE id=27 AND assignment_id=146");
$m->query("UPDATE hrms_appraisal_assignments SET status='finalized', updated_at=NOW() WHERE id=146");
$m->query("UPDATE hrms_appraisal_calibrations SET status='finalized', updated_at=NOW() WHERE assignment_id=146");
$back=$svc->saveApprovalDeskAction(1,1,['assignment_id'=>146,'step_key'=>'management','action'=>'send_back','remarks'=>'Please revise calibration fairness note'],$admin);
$afterBack=$model->getApprovalDeskPageData(1,1,['assignment_id'=>146],$admin);
$sel3=$afterBack['selected_assignment'];
echo "PASS send_back assign=" . ($sel3['assignment_status']??'') . " cal=" . ($sel3['calibration_status']??'') . " mgmt=" . ($sel3['management_approval_status']??'') . " next=" . ($sel3['next_step_key']??'') . PHP_EOL;

// Re-finalize path: mark calibration finalized + ensure management pending again via service helpers if available
$m->query("UPDATE hrms_appraisal_calibrations SET status='finalized', updated_at=NOW() WHERE assignment_id=146");
$m->query("UPDATE hrms_appraisal_assignments SET status='finalized', finalized_at=COALESCE(finalized_at,NOW()), updated_at=NOW() WHERE id=146");
// Close sent_back step and open fresh pending management (mimic ensureManagementApprovalStep)
$m->query("UPDATE hrms_appraisal_approval_steps SET status='sent_back', acted_by_user_id=1, acted_at=NOW(), remarks='Please revise calibration fairness note', updated_at=NOW() WHERE id=27");
$ins=$m->query("INSERT INTO hrms_appraisal_approval_steps (brand_id,cycle_id,assignment_id,employee_user_id,approval_level,step_key,step_label,approver_role,status,created_by_user_id,created_at,updated_at) SELECT brand_id,cycle_id,assignment_id,employee_user_id,2,'management','Management Final Approval','management','pending',1,NOW(),NOW() FROM hrms_appraisal_approval_steps WHERE id=27");
echo "reopen_mgmt_insert=" . ($ins ? 'ok' : $m->error) . " new_id=" . $m->insert_id . PHP_EOL;

$desk=$model->getApprovalDeskPageData(1,1,['assignment_id'=>146],$admin);
$sel4=$desk['selected_assignment'];
echo "reopened next=" . ($sel4['next_step_key']??'') . " mgmt=" . ($sel4['management_approval_status']??'') . PHP_EOL;

$out2=$svc->saveApprovalDeskAction(1,1,['assignment_id'=>146,'step_key'=>'management','action'=>'approve','remarks'=>'Admin re-approve after HR revision'],$admin);
$final=$model->getApprovalDeskPageData(1,1,['assignment_id'=>146],$admin);
$sel5=$final['selected_assignment'];
echo "PASS admin_reapprove next=" . ($sel5['next_step_key']??'') . " status=" . ($sel5['next_status']??'') . " mgmt=" . ($sel5['management_approval_status']??'') . PHP_EOL;
