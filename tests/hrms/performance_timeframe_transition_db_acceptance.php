<?php
$root=dirname(__DIR__,2);if(!defined('FCPATH'))define('FCPATH',$root.DIRECTORY_SEPARATOR);chdir(FCPATH);
require_once FCPATH.'app/Config/Paths.php';$paths=new Config\Paths();require rtrim($paths->systemDirectory,'\\/ ').DIRECTORY_SEPARATOR.'bootstrap.php';

use App\Models\HRMS\Performance\PerformanceModel;
use App\Services\HRMS\Performance\PerformanceService;
use Config\HRMS_Database;

$db=HRMS_Database::connect();$model=new PerformanceModel($db);$service=new PerformanceService($model);$pass=0;$fail=0;
function tfCheck($name,$ok){global $pass,$fail;$ok=(bool)$ok;$ok?$pass++:$fail++;echo($ok?'PASS ':'FAIL ').$name.PHP_EOL;}

$employee=$db->query("SELECT id,brand_id FROM hrms_users WHERE status='active' ORDER BY id LIMIT 1")->fetch_assoc();
if(!$employee){fwrite(STDERR,"No active employee fixture is available.\n");exit(2);}
$brand=(int)$employee['brand_id'];$employeeId=(int)$employee['id'];
$db->begin_transaction();
try{
    $kra=$model->saveObjective($brand,$employeeId,$employeeId,array('title'=>'TIMEFRAME-ACCEPTANCE-'.date('His'),'start_date'=>'2026-01-01','due_date'=>'2026-12-31'));
    tfCheck('periodless KRA is created',(int)($kra['id']??0)>0&&empty($kra['performance_period_id']));
    $listed=$model->listObjectives($brand,$employeeId,0,false);
    tfCheck('periodless KRA is visible',count(array_filter($listed,function($r)use($kra){return(int)$r['id']===(int)$kra['id'];}))===1);
    $db->query("UPDATE hrms_performance_objectives SET status='completed',manager_verified_progress=100,completed_at='2026-06-15 10:00:00' WHERE id=".(int)$kra['id']);
    $inside=$model->listCompletedObjectivesInTimeframe($brand,$employeeId,'2026-01-01','2026-12-31');
    $outside=$model->listCompletedObjectivesInTimeframe($brand,$employeeId,'2025-01-01','2025-12-31');
    tfCheck('completed KRA inside evaluation range is included',count(array_filter($inside,function($r)use($kra){return(int)$r['id']===(int)$kra['id'];}))===1);
    tfCheck('completed KRA outside evaluation range is excluded',count(array_filter($outside,function($r)use($kra){return(int)$r['id']===(int)$kra['id'];}))===0);
    $current=$service->currentAchievementSummary($brand,$employeeId);
    tfCheck('ongoing employee summary does not need a period',is_array($current)&&array_key_exists('objectives',$current));
    $framework=$model->saveFramework($brand,$employeeId,array('name'=>'TIMEFRAME-CYCLE-'.date('His'),'purpose'=>'appraisal','rating_scale_max'=>10,'review_frequency'=>'annual','annual_period_count'=>1,'evaluation_from'=>'2026-01-01','evaluation_to'=>'2026-12-31','review_start'=>'2027-01-01','review_deadline'=>'2027-01-31','kra_weighting_mode'=>'equal','status'=>'draft','components'=>array(array('component_key'=>'performance','name'=>'Performance','weight'=>100,'source_type'=>'kra_kpi'))));
    tfCheck('appraisal cycle persists its own dates',($framework['evaluation_from']??'')==='2026-01-01'&&($framework['review_deadline']??'')==='2027-01-31');
    $issues=$model->appraisalLaunchIssues($brand,$employeeId,(int)$framework['id'],0);
    tfCheck('launch readiness no longer reports missing period',count(array_filter($issues,function($x){return($x['code']??'')==='missing_period';}))===0);
    $legacy=$db->query("SELECT id FROM hrms_performance_objectives WHERE brand_id={$brand} AND performance_period_id IS NOT NULL LIMIT 1")->fetch_assoc();
    tfCheck('legacy period-linked KRA remains readable',!$legacy||!empty($model->getObjective($brand,(int)$legacy['id'])));
    $db->rollback();
}catch(Throwable $e){$db->rollback();fwrite(STDERR,'ERROR '.$e->getMessage().PHP_EOL);exit(1);}
echo 'RESULT pass='.$pass.' fail='.$fail.PHP_EOL;exit($fail?1:0);
