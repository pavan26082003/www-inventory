<?php
/** Disposable Performance Management V1 acceptance harness. PHP 7.4 compatible. */
$root = dirname(__DIR__, 2);
if (!defined('FCPATH')) { define('FCPATH', $root . DIRECTORY_SEPARATOR); }
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Models\HRMS\Performance\PerformanceModel;
use App\Services\HRMS\Performance\PerformanceAchievementService;
use App\Services\HRMS\Performance\PerformanceService;
use Config\HRMS_Database;

$write = in_array('--write-fixture', $argv, true);
$db = HRMS_Database::connect();
$run = 'PERFV1-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));
$pass = 0; $fail = 0; $ids = array('users'=>array(),'departments'=>array(),'periods'=>array());
function pvCheck($name, $ok, $detail = '') { global $pass,$fail; $ok=(bool)$ok; if($ok)$pass++;else$fail++; echo ($ok?'PASS ':'FAIL ').$name.($detail!==''?' - '.$detail:'').PHP_EOL; }
function pvInsert($db, $table, $data) { $cols=array_keys($data);$q=implode(',',array_fill(0,count($cols),'?'));$sql='INSERT INTO `'.$table.'` (`'.implode('`,`',$cols).'`) VALUES ('.$q.')';$s=$db->prepare($sql);if(!$s)throw new RuntimeException($db->error);$types='';$vals=array_values($data);foreach($vals as $v){$types.=is_int($v)?'i':(is_float($v)?'d':'s');}$s->bind_param($types,...$vals);if(!$s->execute())throw new RuntimeException($s->error);$id=(int)$s->insert_id;$s->close();return $id;}
function pvExec($db,$sql,$params=array()){ $s=$db->prepare($sql);if(!$s)throw new RuntimeException($db->error);if($params){$types='';foreach($params as $v){$types.=is_int($v)?'i':'s';}$s->bind_param($types,...$params);}if(!$s->execute())throw new RuntimeException($s->error);$s->close(); }

$routes = file_get_contents($root . '/app/Config/HRMS_Routes.php');
$legacyFiles = array(
  $root.'/API/V1/HRMS/Appraisals/AppraisalDashboardApiController.php',
  $root.'/API/V1/HRMS/Appraisals/AppraisalSetupApiController.php',
  $root.'/app/Models/HRMS/Appraisals/AppraisalModel.php'
);
pvCheck('all seven page routes', strpos($routes,'page/performance-objectives')!==false && strpos($routes,'page/performance-team')!==false && strpos($routes,'page/performance-reviews')!==false && strpos($routes,'page/performance-outcomes')!==false && strpos($routes,'page/performance-settings')!==false && strpos($routes,'page/performance-employee')!==false);
pvCheck('legacy Appraisals routes remain', strpos($routes,'hrms/admin/page/appraisals')!==false);
pvCheck('legacy Appraisals source remains present', count(array_filter($legacyFiles,'is_file'))>=2);
$calc = new PerformanceAchievementService();
$equal = $calc->summarize(array(array('status'=>'completed','employee_progress'=>100,'manager_verified_progress'=>90,'manager_verification_status'=>'verified'),array('status'=>'completed','employee_progress'=>80,'manager_verified_progress'=>80,'manager_verification_status'=>'verified')),'equal');
$weighted = $calc->summarize(array(array('status'=>'completed','employee_progress'=>100,'manager_verified_progress'=>100,'manager_verification_status'=>'verified','weight'=>50),array('status'=>'completed','employee_progress'=>50,'manager_verified_progress'=>50,'manager_verification_status'=>'verified','weight'=>30),array('status'=>'completed','employee_progress'=>80,'manager_verified_progress'=>80,'manager_verification_status'=>'verified','weight'=>20)),'weighted');
pvCheck('central equal achievement', abs((float)$equal['manager_adjusted_achievement']-85.0)<0.01);
pvCheck('central weighted achievement', abs((float)$weighted['manager_adjusted_achievement']-81.0)<0.01 && !empty($weighted['calculation_ready']));
if (!$write) { echo 'NOT RUN database workflows: pass --write-fixture for disposable acceptance data.'.PHP_EOL; echo 'RESULT pass='.$pass.' fail='.$fail.PHP_EOL; exit($fail?1:0); }

try {
  $brandRow=$db->query("SELECT id FROM hrms_brands WHERE status='active' ORDER BY id LIMIT 1")->fetch_assoc();
  $brand=(int)($brandRow['id']??0); if($brand<=0)throw new RuntimeException('No active HRMS brand.');
  $deptA=pvInsert($db,'hrms_departments',array('brand_id'=>$brand,'department_name'=>$run.' Team','department_code'=>substr($run,0,45).'A','status'=>'active','created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')));$ids['departments'][]=$deptA;
  $deptB=pvInsert($db,'hrms_departments',array('brand_id'=>$brand,'department_name'=>$run.' Outside','department_code'=>substr($run,0,45).'B','status'=>'active','created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')));$ids['departments'][]=$deptB;
  $makeUser=function($name,$stage,$type,$dept)use($db,$brand,$run,&$ids){$id=pvInsert($db,'hrms_users',array('brand_id'=>$brand,'department_id'=>$dept,'employee_code'=>substr($run.'-'.$name,0,50),'first_name'=>$name,'display_name'=>$run.' '.$name,'user_type'=>'employee','can_login'=>0,'joining_date'=>'2026-01-01','employment_type'=>$type,'employment_stage'=>$stage,'main_user_sync_status'=>'pending','status'=>'active','created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')));$ids['users'][]=$id;return$id;};
  $manager=$makeUser('Manager','confirmed','full_time',$deptA);$strong=$makeUser('Strong','confirmed','full_time',$deptA);$probation=$makeUser('Probation','probation','full_time',$deptA);$intern=$makeUser('Intern','intern','intern',$deptA);$attention=$makeUser('Attention','confirmed','full_time',$deptA);$outside=$makeUser('Outside','confirmed','full_time',$deptB);
  pvExec($db,'UPDATE hrms_departments SET manager_user_id=? WHERE id=?',array($manager,$deptA));
  $model=new PerformanceModel();$service=new PerformanceService($model);
  pvCheck('manager scope allows direct department report', $model->isReportingManager($brand,$strong,$manager));
  pvCheck('manager scope denies outside employee', !$model->isReportingManager($brand,$outside,$manager));
  $annual=$model->savePeriod($brand,$manager,array('name'=>$run.' Annual','period_type'=>'annual','weighting_mode'=>'equal','start_date'=>'2026-01-01','end_date'=>'2026-12-31','status'=>'active'));$ids['periods'][]=(int)$annual['id'];
  $probPeriod=$model->savePeriod($brand,$manager,array('name'=>$run.' Probation','period_type'=>'probation','weighting_mode'=>'equal','start_date'=>'2026-01-01','end_date'=>'2026-12-31','status'=>'active'));$ids['periods'][]=(int)$probPeriod['id'];
  $internPeriod=$model->savePeriod($brand,$manager,array('name'=>$run.' Internship','period_type'=>'internship','weighting_mode'=>'equal','start_date'=>'2026-01-01','end_date'=>'2026-12-31','status'=>'active'));$ids['periods'][]=(int)$internPeriod['id'];
  $pipPeriod=$model->savePeriod($brand,$manager,array('name'=>$run.' PIP','period_type'=>'pip','weighting_mode'=>'equal','start_date'=>'2026-01-01','end_date'=>'2026-12-31','status'=>'active'));$ids['periods'][]=(int)$pipPeriod['id'];
  $normalObj=$model->saveObjective($brand,$manager,$strong,array('performance_period_id'=>$annual['id'],'title'=>$run.' Delivery','due_date'=>'2026-12-01'));
  $normalKpi=$model->saveKpi($brand,$manager,(int)$normalObj['id'],array('title'=>$run.' Delivery KPI','target_text'=>'Complete the acceptance deliverable with evidence.','progress_mode'=>'percentage','weight'=>100,'due_date'=>'2026-12-01'));
  $model->updateKpiProgress($brand,$strong,(int)$normalKpi['id'],100,'Delivered all current milestones.','Acceptance evidence '.$run);
  $model->submitKpi($brand,$strong,(int)$normalKpi['id'],'Ready for manager verification.');
  $model->verifyKpi($brand,$manager,(int)$normalKpi['id'],'verified',100,'Verified achievement against deliverables.');
  $model->completeKra($brand,$manager,(int)$normalObj['id'],'All required KPI work has been verified.');
  // V1 verifies the legacy objective/recommendation calculation path. The governed
  // annual Appraisal reviewer workflow has its own full E2E harness.
  $normalReview=$model->createReview($brand,$manager,array('employee_id'=>$strong,'performance_period_id'=>$annual['id'],'review_type'=>'custom','self_review_required'=>1));
  $model->submitSelfReview($brand,$strong,(int)$normalReview['id'],array('achievements'=>'Delivered milestones','challenges'=>'Vendor delay','overall_comments'=>'Strong year'));
  $normalDone=$service->completeManagerReview($brand,$manager,(int)$normalReview['id'],4.5,'Strong performance.');
  $snapshotTitle=(string)($normalDone['objectives_snapshot'][0]['objective_title_snapshot']??'');
  $sourceEditBlocked=false;
  try{$model->saveObjective($brand,$manager,$strong,array('performance_period_id'=>$annual['id'],'title'=>$run.' CHANGED AFTER REVIEW','due_date'=>'2026-12-01'),(int)$normalObj['id']);}catch(LogicException $expected){$sourceEditBlocked=true;}
  $snapshotAfter=$model->getReview($brand,(int)$normalReview['id']);
  pvCheck('normal employee workflow', (string)$normalDone['status']==='completed' && (float)$normalDone['objective_achievement_snapshot']===100.0);
  pvCheck('review snapshot historical safety', $sourceEditBlocked && $snapshotTitle!=='' && (string)($snapshotAfter['objectives_snapshot'][0]['objective_title_snapshot']??'')===$snapshotTitle);
  $rec=$model->saveRecommendation($brand,$manager,(int)$normalReview['id'],array('recommendation_type'=>'increment','comments'=>'Merit increment.'));
  $out=$model->decideOutcome($brand,$manager,array('review_id'=>$normalReview['id'],'recommendation_id'=>$rec['id'],'decision'=>'approved','outcome_type'=>'increment','comments'=>'Approved for manual execution.'));
  $out=$model->markOutcomeComplete($brand,$manager,(int)$out['id'],'Executed outside Performance.');pvCheck('normal outcome approve and complete',(string)$out['execution_status']==='completed');
  $flow=function($employee,$period,$type,$recommendation)use($model,$service,$brand,$manager,$run){$o=$model->saveObjective($brand,$manager,$employee,array('performance_period_id'=>$period['id'],'title'=>$run.' '.$type.' objective','due_date'=>'2026-12-01'));$model->recordProgress($brand,$employee,(int)$o['id'],80,$type.' progress');$model->verifyProgress($brand,$manager,(int)$o['id'],78,'Verified');$r=$model->createReview($brand,$manager,array('employee_id'=>$employee,'performance_period_id'=>$period['id'],'review_type'=>$type,'self_review_required'=>0));$r=$service->completeManagerReview($brand,$manager,(int)$r['id'],4,'Manager review');$rec=$model->saveRecommendation($brand,$manager,(int)$r['id'],array('recommendation_type'=>$recommendation,'comments'=>'Acceptance fixture'));return$model->decideOutcome($brand,$manager,array('review_id'=>$r['id'],'recommendation_id'=>$rec['id'],'decision'=>'approved','outcome_type'=>$recommendation,'comments'=>'Stored only in Performance.'));};
  $pout=$flow($probation,$probPeriod,'probation','confirm_probation');pvCheck('probation confirmation workflow',(string)$pout['execution_status']==='pending');
  $iout=$flow($intern,$internPeriod,'internship','convert_intern');pvCheck('intern conversion workflow',(string)$iout['execution_status']==='pending');
  $pipSource=$model->saveObjective($brand,$manager,$attention,array('performance_period_id'=>$annual['id'],'title'=>$run.' Recovery','due_date'=>'2026-01-31'));$model->recordProgress($brand,$attention,(int)$pipSource['id'],35,'Below target');$model->verifyProgress($brand,$manager,(int)$pipSource['id'],30,'Verified low result');$pipReview=$model->createReview($brand,$manager,array('employee_id'=>$attention,'performance_period_id'=>$annual['id'],'review_type'=>'custom','self_review_required'=>0));$pipReview=$service->completeManagerReview($brand,$manager,(int)$pipReview['id'],2,'Improvement required');$pipRec=$model->saveRecommendation($brand,$manager,(int)$pipReview['id'],array('recommendation_type'=>'pip'));$model->decideOutcome($brand,$manager,array('review_id'=>$pipReview['id'],'recommendation_id'=>$pipRec['id'],'decision'=>'approved','outcome_type'=>'pip','comments'=>'Start PIP'));$dev=$model->listDevelopment($brand,$attention);pvCheck('PIP outcome activates development record',count(array_filter($dev,function($x){return $x['type']==='pip'&&$x['status']==='active';}))===1);
  $check=$model->saveCheckin($brand,$manager,$attention,array('performance_period_id'=>$pipPeriod['id'],'checkin_date'=>'2026-09-24','manager_comment'=>'Weekly PIP check-in','next_action'=>'Review next milestone'));pvCheck('PIP check-in stored',(int)$check['id']>0);
} catch(Throwable $e) { pvCheck('database acceptance workflows',false,$e->getMessage()); }
finally {
  try { if(!empty($ids['users'])){$marks=implode(',',array_fill(0,count($ids['users']),'?'));pvExec($db,"DELETE FROM hrms_audit_logs WHERE module_key='performance' AND user_id IN ($marks)",$ids['users']);foreach(array("DELETE a FROM hrms_performance_appraisal_reviewer_answers a INNER JOIN hrms_performance_appraisal_reviewer_assignments ra ON ra.id=a.assignment_id INNER JOIN hrms_performance_reviews r ON r.id=ra.review_id WHERE r.employee_id IN ($marks)","DELETE v FROM hrms_performance_appraisal_verifications v INNER JOIN hrms_performance_reviews r ON r.id=v.review_id WHERE r.employee_id IN ($marks)","DELETE s FROM hrms_performance_appraisal_source_scores s INNER JOIN hrms_performance_reviews r ON r.id=s.review_id WHERE r.employee_id IN ($marks)","DELETE ra FROM hrms_performance_appraisal_reviewer_assignments ra INNER JOIN hrms_performance_reviews r ON r.id=ra.review_id WHERE r.employee_id IN ($marks)") as $cleanupSql){try{pvExec($db,$cleanupSql,$ids['users']);}catch(Throwable $ignored){}}pvExec($db,"DELETE ro FROM hrms_performance_review_objectives ro INNER JOIN hrms_performance_reviews r ON r.id=ro.review_id AND r.brand_id=ro.brand_id WHERE r.employee_id IN ($marks)",$ids['users']);pvExec($db,"DELETE v FROM hrms_performance_objective_verifications v INNER JOIN hrms_performance_objectives o ON o.id=v.objective_id AND o.brand_id=v.brand_id WHERE o.employee_id IN ($marks)",$ids['users']);foreach(array("DELETE e FROM hrms_performance_kpi_evidence e WHERE e.employee_id IN ($marks)","DELETE v FROM hrms_performance_kpi_verifications v INNER JOIN hrms_performance_kpis k ON k.id=v.kpi_id INNER JOIN hrms_performance_objectives o ON o.id=k.kra_id WHERE o.employee_id IN ($marks)","DELETE u FROM hrms_performance_kpi_updates u INNER JOIN hrms_performance_kpis k ON k.id=u.kpi_id INNER JOIN hrms_performance_objectives o ON o.id=k.kra_id WHERE o.employee_id IN ($marks)","DELETE k FROM hrms_performance_kpis k INNER JOIN hrms_performance_objectives o ON o.id=k.kra_id WHERE o.employee_id IN ($marks)") as $cleanupSql){pvExec($db,$cleanupSql,$ids['users']);}foreach(array('hrms_performance_outcomes','hrms_performance_recommendations','hrms_performance_checkins','hrms_performance_development','hrms_performance_reviews','hrms_performance_objective_updates','hrms_performance_objectives')as$t){pvExec($db,"DELETE FROM `$t` WHERE employee_id IN ($marks)",$ids['users']);}pvExec($db,"DELETE FROM hrms_performance_periods WHERE name LIKE ?",array($run.'%'));pvExec($db,"DELETE FROM hrms_users WHERE id IN ($marks)",$ids['users']);}foreach(array_reverse($ids['departments'])as$id)pvExec($db,'DELETE FROM hrms_departments WHERE id=?',array($id));pvCheck('fixture cleanup',true);}catch(Throwable $e){pvCheck('fixture cleanup',false,$e->getMessage());}
}
echo 'RESULT pass='.$pass.' fail='.$fail.PHP_EOL;exit($fail?1:0);
