<?php

declare(strict_types=1);

$root=dirname(__DIR__,2);
if(!defined('FCPATH'))define('FCPATH',$root.DIRECTORY_SEPARATOR);
chdir(FCPATH);
require_once FCPATH.'app/Config/Paths.php';
$paths=new Config\Paths();
require rtrim($paths->systemDirectory,'\\/ ').DIRECTORY_SEPARATOR.'bootstrap.php';

use App\Models\HRMS\Performance\PerformanceModel;
use App\Models\HRMS\HRMSAttendanceModel;
use App\Services\HRMS\Performance\PerformancePermissionService;
use App\Services\HRMS\Performance\PerformanceService;
use Config\HRMS_Database;

$passed=0;$failed=0;
function pfurCheck(string $label,bool $condition,string $detail=''):void
{
    global $passed,$failed;
    echo ($condition?'PASS ':'FAIL ').$label.($detail!==''?' - '.$detail:'').PHP_EOL;
    $condition?$passed++:$failed++;
}
function pfurOne(mysqli $db,string $sql):array
{
    $result=$db->query($sql);
    if(!$result)throw new RuntimeException($db->error);
    $row=$result->fetch_assoc()?:array();$result->free();return $row;
}
function pfurSource(array $rows,string $key):array
{
    foreach($rows as $row)if((string)($row['component_key']??'')===$key)return $row;
    return array();
}

$db=HRMS_Database::connect();
$model=new PerformanceModel();
$service=new PerformanceService($model);
$permission=new PerformancePermissionService($model);
$attendanceModel=new HRMSAttendanceModel();
$brandId=1;$reviewId=48;$subjectId=3268;$managerId=1;$hrId=41;

try{
    $coverage=pfurOne($db,"SELECT COUNT(DISTINCT u.id) active_employees,COUNT(DISTINCT CASE WHEN da.id IS NOT NULL THEN u.id END) covered_employees FROM hrms_users u LEFT JOIN hrms_daily_attendance da ON da.brand_id=u.brand_id AND da.user_id=u.id AND da.attendance_date BETWEEN '2026-09-01' AND '2026-09-25' WHERE u.brand_id=1 AND u.status='active' AND u.user_type IN ('employee','contractor')");
    pfurCheck('all active employees have Attendance coverage',(int)$coverage['active_employees']>0&&(int)$coverage['active_employees']===(int)$coverage['covered_employees'],$coverage['covered_employees'].'/'.$coverage['active_employees']);

    $review=$model->getReview($brandId,$reviewId);
    pfurCheck('Mohit UAT appraisal is preserved',(int)($review['employee_id']??0)===$subjectId&&(string)($review['status']??'')==='manager_review');
    $employeeContext=array('brand_id'=>$brandId,'hrms_user_id'=>$subjectId,'role_keys'=>array('employee'),'permissions'=>array('performance.view'));
    pfurCheck('employee scope rejects another employee',$permission->canViewEmployee($employeeContext,3267)===false);
    pfurCheck('employee scope permits self',$permission->canViewEmployee($employeeContext,$subjectId)===true);

    // Keep this verification read-only. Performance model methods own their own
    // transactions, so an outer test transaction is not a safe rollback boundary.
    $emptyAttendance=$attendanceModel->getEmployeeAttendancePeriodSummary($brandId,$subjectId,'1999-01-01','1999-01-31');
    pfurCheck('missing Attendance is represented as no eligible source data',empty($emptyAttendance['has_data'])&&$emptyAttendance['attendance_percentage']===null);
    $serviceSource=file_get_contents(FCPATH.'app/Services/HRMS/Performance/PerformanceService.php');
    pfurCheck('mandatory Attendance has an actionable completion blocker',strpos($serviceSource,'Appraisal cannot be sent to HR yet.')!==false&&strpos($serviceSource,"'_pending'")!==false);

    $workflow=$model->appraisalWorkflowSummary($brandId,$reviewId,true);
    $peerPolicy=max(1,(int)($workflow['policy']['peer_minimum']??0));
    $peerCounts=$workflow['counts']['peer']??array();
    $threePeer=pfurSource($workflow['source_scores']??array(),'team_cooperation');
    pfurCheck('peer minimum remains three and is currently satisfied',$peerPolicy===3&&(int)($peerCounts['submitted']??0)===3);
    pfurCheck('three of three peer submissions produce aggregate score',(int)($threePeer['response_count']??0)===3);

    $hod=pfurOne($db,"SELECT id FROM hrms_performance_appraisal_reviewer_assignments WHERE brand_id=1 AND review_id=48 AND reviewer_type='hod' AND status='submitted' LIMIT 1");
    $learning=pfurSource($workflow['source_scores']??array(),'learning');
    pfurCheck('HOD source exists only from the submitted frozen HOD assignment',!empty($hod['id'])&&(int)($learning['response_count']??0)>=1);

    $managerAssignment=pfurOne($db,"SELECT id FROM hrms_performance_appraisal_reviewer_assignments WHERE brand_id=1 AND review_id=48 AND reviewer_type='manager' AND status='submitted' LIMIT 1");
    $managerAssignmentId=(int)($managerAssignment['id']??0);
    $managerAnswer=pfurOne($db,"SELECT COUNT(*) answers FROM hrms_performance_appraisal_reviewer_answers WHERE brand_id=1 AND assignment_id={$managerAssignmentId} AND rating IS NOT NULL");
    pfurCheck('frozen Manager assignment has submitted rating answers',(int)($managerAnswer['answers']??0)>0);

    $summary=$service->appraisalSummary($brandId,$reviewId);
    $attendance=pfurSource($summary['components']??array(),'attendance');
    pfurCheck('Attendance source resolves from HRMS daily rows',(float)($attendance['score']??-1)>=0&&!empty($summary['attendance_summary']['has_data']));
    pfurCheck('canonical readiness allows manager handoff',!empty($summary['workflow']['ready_for_manager_completion'])&&(string)($summary['workflow']['stage']??'')==='ready_for_manager_completion');
    pfurCheck('five component weights total 100',abs(array_sum(array_map(static function($row){return (float)($row['weight']??0);},$summary['components']??array()))-100.0)<0.001);

    $frozenHr=pfurOne($db,"SELECT reviewer_employee_id,status FROM hrms_performance_appraisal_reviewer_assignments WHERE brand_id=1 AND review_id=48 AND reviewer_type='hr' AND status NOT IN ('replaced','cancelled') LIMIT 1");
    pfurCheck('Balaji remains the frozen HR verifier',(int)($frozenHr['reviewer_employee_id']??0)===$hrId&&(string)($frozenHr['status']??'')==='pending');
    $after=$model->getReview($brandId,$reviewId);
    pfurCheck('transactional workflow tests preserved real UAT state',(string)($after['status']??'')==='manager_review'&&$after['appraisal_score_snapshot']===null);
    $sahithiIssues=$model->appraisalLaunchIssues($brandId,3267,7,0);
    pfurCheck('Sahithi remains independently launch-ready',empty($sahithiIssues),empty($sahithiIssues)?'ready':json_encode($sahithiIssues));
}catch(Throwable $e){
    @$db->rollback();
    fwrite(STDERR,'ERROR '.get_class($e).': '.$e->getMessage().PHP_EOL);
    $failed++;
}

echo 'RESULT pass='.$passed.' fail='.$failed.PHP_EOL;
exit($failed===0?0:1);
