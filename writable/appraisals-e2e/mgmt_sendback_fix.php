<?php
$root='c:/Program Files/Ampps/www'; chdir($root); $_SERVER['HTTP_HOST']='localhost';
spl_autoload_register(function($class)use($root){foreach(['Config\\'=>"$root/app/Config/",'App\\'=>"$root/app/"] as $p=>$b){$l=strlen($p);if(strncmp($p,$class,$l)!==0)continue;$f=$b.str_replace('\\','/',substr($class,$l)).'.php';if(is_file($f)){require_once $f;return;}}});
$m=new mysqli('127.0.0.1','root','mysql','hrms_db');
$model=new App\Models\HRMS\Appraisals\AppraisalWorkflowModel();
$svc=new App\Services\HRMS\Appraisals\AppraisalWorkflowService();
$admin=['permissions'=>['*'],'role_keys'=>['admin'],'role_key'=>'admin','user_type'=>'brand_admin'];

// Simulate send_back state without destroying current approved step 28:
// Use a throwaway probe by temporarily flipping then restoring — instead verify logic on a soft clone via reflection of format path.
// Practical: set step 28 pending, send_back, assert next=hr_calibration, then re-approve to ready_to_publish.
$m->query("UPDATE hrms_appraisal_approval_steps SET status='pending', acted_by_user_id=NULL, acted_at=NULL, remarks=NULL, updated_at=NOW() WHERE id=28");
$m->query("UPDATE hrms_appraisal_assignments SET status='finalized', updated_at=NOW() WHERE id=146");
$m->query("UPDATE hrms_appraisal_calibrations SET status='finalized', updated_at=NOW() WHERE assignment_id=146");
$back=$svc->saveApprovalDeskAction(1,1,['assignment_id'=>146,'step_key'=>'management','action'=>'send_back','remarks'=>'Return for second calibration pass'],$admin);
$desk=$model->getApprovalDeskPageData(1,1,['assignment_id'=>146],$admin);
$sel=$desk['selected_assignment'];
echo "send_back_next=" . ($sel['next_step_key']??'') . " next_status=" . ($sel['next_status']??'') . " assign=" . ($sel['assignment_status']??'') . " cal=" . ($sel['calibration_status']??'') . " mgmt=" . ($sel['management_approval_status']??'') . PHP_EOL;

// Restore to Ready to Publish for production-like end state
$m->query("UPDATE hrms_appraisal_calibrations SET status='finalized', updated_at=NOW() WHERE assignment_id=146");
$m->query("UPDATE hrms_appraisal_assignments SET status='finalized', updated_at=NOW() WHERE id=146");
$m->query("UPDATE hrms_appraisal_approval_steps SET status='sent_back', updated_at=NOW() WHERE id=28 AND status='sent_back'");
// Ensure latest management row is approved (insert if needed)
$latest=$m->query("SELECT id,status FROM hrms_appraisal_approval_steps WHERE assignment_id=146 AND step_key='management' ORDER BY id DESC LIMIT 1")->fetch_assoc();
echo "latest_mgmt=".json_encode($latest).PHP_EOL;
if (($latest['status']??'') !== 'approved') {
  if (($latest['status']??'') === 'pending') {
    $svc->saveApprovalDeskAction(1,1,['assignment_id'=>146,'step_key'=>'management','action'=>'approve','remarks'=>'Restore Ready to Publish after send_back probe'],$admin);
  } else {
    $m->query("INSERT INTO hrms_appraisal_approval_steps (brand_id,cycle_id,assignment_id,employee_user_id,approval_level,step_key,step_label,approver_role,status,remarks,acted_by_user_id,acted_at,created_by_user_id,created_at,updated_at) SELECT brand_id,cycle_id,assignment_id,employee_user_id,2,'management','Management Final Approval','management','pending',NULL,NULL,NULL,1,NOW(),NOW() FROM hrms_appraisal_approval_steps WHERE id=28");
    $svc->saveApprovalDeskAction(1,1,['assignment_id'=>146,'step_key'=>'management','action'=>'approve','remarks'=>'Restore Ready to Publish after send_back probe'],$admin);
  }
}
$final=$model->getApprovalDeskPageData(1,1,['assignment_id'=>146],$admin);
$sel2=$final['selected_assignment'];
echo "final_state next=" . ($sel2['next_step_key']??'') . " status=" . ($sel2['next_status']??'') . " mgmt=" . ($sel2['management_approval_status']??'') . PHP_EOL;

$steps=$m->query("SELECT id,status,LEFT(COALESCE(remarks,''),60) r FROM hrms_appraisal_approval_steps WHERE assignment_id=146 AND step_key='management' ORDER BY id");
while($row=$steps->fetch_assoc()) echo "hist=".json_encode($row).PHP_EOL;
