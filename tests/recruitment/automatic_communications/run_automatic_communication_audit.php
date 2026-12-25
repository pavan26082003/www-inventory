<?php
/**
 * Disposable live-local audit for Recruitment automatic communications.
 * Creates only RECRUIT-E2E-* / *.invalid fixtures and guarantees cleanup.
 * PHP 7.4 compatible.
 */

$root=dirname(__DIR__,3);if(!defined('FCPATH')){define('FCPATH',$root.DIRECTORY_SEPARATOR);}chdir(FCPATH);
require_once FCPATH.'app/Config/Paths.php';$paths=new Config\Paths();require rtrim($paths->systemDirectory,'\\/ ').DIRECTORY_SEPARATOR.'bootstrap.php';

use App\Services\HRMS\Recruitment\CandidateApplicationService;
use App\Services\HRMS\Recruitment\InterviewWorkflowService;
use App\Services\HRMS\Recruitment\RecruitmentCommunicationOutboxService;
use App\Services\HRMS\Recruitment\RecruitmentPermissionResolver;
use App\Services\HRMS\Recruitment\RecruitmentTemplateFieldRegistry;
use Config\HRMS_Database;

function rac_query(mysqli $db,string $sql,array $params=array()): array{$stmt=$db->prepare($sql);if(!$stmt){throw new RuntimeException($db->error);}if($params){$values=array_values($params);$types='';foreach($values as $v){$types.=is_int($v)?'i':'s';}$bind=array($types);foreach($values as $i=>$v){$bind[]=&$values[$i];}call_user_func_array(array($stmt,'bind_param'),$bind);}if(!$stmt->execute()){$e=$stmt->error;$stmt->close();throw new RuntimeException($e);}$res=$stmt->get_result();$rows=$res?$res->fetch_all(MYSQLI_ASSOC):array();$stmt->close();return $rows;}
function rac_exec(mysqli $db,string $sql,array $params=array()): int{$stmt=$db->prepare($sql);if(!$stmt){throw new RuntimeException($db->error);}if($params){$values=array_values($params);$types='';foreach($values as $v){$types.=is_int($v)?'i':'s';}$bind=array($types);foreach($values as $i=>$v){$bind[]=&$values[$i];}call_user_func_array(array($stmt,'bind_param'),$bind);}if(!$stmt->execute()){$e=$stmt->error;$stmt->close();throw new RuntimeException($e);}$n=$stmt->affected_rows;$stmt->close();return (int)$n;}
function rac_check(array &$results,string $name,bool $ok,string $detail=''): void{$results[]=array('test'=>$name,'status'=>$ok?'PASS':'FAIL','detail'=>$detail);echo '['.($ok?'PASS':'FAIL').'] '.$name.($detail!==''?': '.$detail:'').PHP_EOL;if(!$ok){throw new RuntimeException('Audit assertion failed: '.$name);}}

if(!in_array('--write',$argv,true)){fwrite(STDERR,"Refusing fixture writes without --write.\n");exit(2);}

$db=HRMS_Database::connect();$run='RECRUIT-E2E-COMM-'.date('YmdHis').'-'.bin2hex(random_bytes(3));
$email=strtolower($run).'@example.invalid';$brandId=1;$candidateId=0;$applicationId=0;$interviewId=0;$outboxIds=array();$originalTemplates=array();$results=array();$exit=1;
try{
    $job=rac_query($db,"SELECT id,recruiter_user_id FROM hrms_recruitment_jobs WHERE brand_id=? AND status='open' ORDER BY id LIMIT 1",array($brandId))[0]??array();
    $actor=(int)($job['recruiter_user_id']??0);if($actor<=0){$actor=(int)(rac_query($db,"SELECT id FROM hrms_users WHERE brand_id=? AND status='active' ORDER BY id LIMIT 1",array($brandId))[0]['id']??0);}
    $panel=(int)(rac_query($db,"SELECT id FROM hrms_users WHERE brand_id=? AND status='active' ORDER BY id LIMIT 1",array($brandId))[0]['id']??0);
    if(empty($job)||$actor<=0||$panel<=0){throw new RuntimeException('An open job and active HRMS user are required for the disposable audit.');}

    $registry=new RecruitmentTemplateFieldRegistry();
    // The simplified workflow intentionally exposes only its 12 governed milestone
    // templates. LOI/document-request and correction emails use dedicated secure-link
    // outbox builders rather than generic editable template events.
    rac_check($results,'12 simplified milestone event types',count($registry->communicationEvents())===12,(string)count($registry->communicationEvents()));
    $configRows=rac_query($db,"SELECT * FROM hrms_recruitment_communication_templates WHERE brand_id=? AND event_key IN ('shortlisted','interview_scheduled','interview_rescheduled','interview_cancelled','interview_reminder','joining_reminder')",array($brandId));
    foreach($configRows as $row){$originalTemplates[(int)$row['id']]=$row;}
    rac_exec($db,"UPDATE hrms_recruitment_communication_templates SET send_immediately=0 WHERE brand_id=? AND event_key IN ('shortlisted','interview_scheduled','interview_rescheduled','interview_cancelled','interview_reminder')",array($brandId));

    $created=(new CandidateApplicationService())->createApplication($brandId,$actor,array('job_id'=>(int)$job['id'],'first_name'=>$run,'last_name'=>'Candidate','display_name'=>$run.' Candidate','email'=>$email,'mobile'=>'900'.substr((string)time(),-7),'source'=>'manual','notes'=>$run),true);
    $candidateId=(int)($created['candidate']['id']??0);$applicationId=(int)($created['application']['id']??0);
    $outboxIds=array_merge($outboxIds,(array)($created['communication_summary']['outbox_ids']??array()));
    rac_check($results,'application_received automatic event',$candidateId>0&&$applicationId>0&&!empty($created['communication_summary']['outbox_ids']),'application='.$applicationId);

    $moved=(new CandidateApplicationService())->moveStage($brandId,$applicationId,'screening',$actor,array(
        'reason'=>$run.' governed screening recovery transition',
        'workflow_recovery'=>1,
    ),true);
    $outboxIds=array_merge($outboxIds,(array)($moved['communication_summary']['outbox_ids']??array()));
    $internalRows=rac_query($db,"SELECT recipient_type,status FROM hrms_recruitment_communication_outbox WHERE brand_id=? AND application_id=? AND event_type='application_stage_changed' ORDER BY id DESC",array($brandId,$applicationId));
    rac_check($results,'internal stage has no candidate recipient',count(array_filter($internalRows,function($r){return($r['recipient_type']??'')==='candidate';}))===0);

    $shortlisted=(new CandidateApplicationService())->moveStage($brandId,$applicationId,'shortlisted',$actor,array('reason'=>$run.' shortlist transition'),true);
    $outboxIds=array_merge($outboxIds,(array)($shortlisted['communication_summary']['outbox_ids']??array()));
    rac_check($results,'shortlist automatic candidate event',(int)($shortlisted['communication_summary']['queued']??0)+(int)($shortlisted['communication_summary']['retrying']??0)+(int)($shortlisted['communication_summary']['sent']??0)>0);

    $future=date('Y-m-d H:i:s',time()+3*86400);$futureEnd=date('Y-m-d H:i:s',time()+3*86400+3600);
    $interview=(new InterviewWorkflowService())->schedule($brandId,$actor,array('application_id'=>$applicationId,'round_name'=>$run.' Technical','interview_at'=>$future,'interview_end_at'=>$futureEnd,'timezone'=>'Asia/Kolkata','mode'=>'online','meeting_link'=>'https://example.invalid/'.$run,'panel_user_ids'=>array($panel)));
    $interviewId=(int)($interview['id']??0);$outboxIds=array_merge($outboxIds,(array)($interview['notification_summary']['outbox_ids']??array()));
    rac_check($results,'interview schedule and reminders queued',$interviewId>0&&(int)($interview['notification_summary']['queued']??0)>=3,'queued='.(int)($interview['notification_summary']['queued']??0));
    $rescheduled=(new InterviewWorkflowService())->reschedule($brandId,$interviewId,$actor,array('round_name'=>$run.' Technical','interview_at'=>date('Y-m-d H:i:s',time()+4*86400),'interview_end_at'=>date('Y-m-d H:i:s',time()+4*86400+3600),'timezone'=>'Asia/Kolkata','mode'=>'online','meeting_link'=>'https://example.invalid/'.$run.'/changed','panel_user_ids'=>array($panel)));
    $outboxIds=array_merge($outboxIds,(array)($rescheduled['notification_summary']['outbox_ids']??array()));
    rac_check($results,'reschedule cancels obsolete reminders',!empty(rac_query($db,"SELECT id FROM hrms_recruitment_communication_outbox WHERE brand_id=? AND entity_type='interview' AND entity_id=? AND event_type='interview_reminder' AND status='cancelled' LIMIT 1",array($brandId,$interviewId))));
    $cancelled=(new InterviewWorkflowService())->cancel($brandId,$interviewId,$actor,array('reason'=>$run.' cancellation'));
    $outboxIds=array_merge($outboxIds,(array)($cancelled['notification_summary']['outbox_ids']??array()));
    rac_check($results,'interview cancellation automatic event',!empty($cancelled['notification_summary']['outbox_ids']));

    $outbox=new RecruitmentCommunicationOutboxService($db);$fakeId=900000000+random_int(1,999999);
    $payload=array('application_id'=>$fakeId,'candidate_id'=>$fakeId,'candidate_name'=>$run,'candidate_first_name'=>$run,'candidate_email'=>$email,'job_title'=>$run.' Role','company_name'=>'Fixture Company','recruiter_name'=>'Fixture Recruiter','recruiter_email'=>$email,'application_stage'=>'selected','previous_stage'=>'final_review','joining_date'=>date('Y-m-d',time()+10*86400),'employee_code'=>$run);
    $one=$outbox->enqueueEvent($brandId,'offer_sent','application',$fakeId,'duplicate-v1',$payload,$actor);$two=$outbox->enqueueEvent($brandId,'offer_sent','application',$fakeId,'duplicate-v1',$payload,$actor);$outboxIds=array_merge($outboxIds,$one['outbox_ids'],$two['outbox_ids']);
    rac_check($results,'idempotent duplicate prevention',(int)$two['duplicates']===count($two['outbox_ids']),'duplicates='.(int)$two['duplicates']);

    $interviewConfig=rac_query($db,"SELECT id FROM hrms_recruitment_communication_templates WHERE brand_id=? AND event_key='interview_scheduled' ORDER BY is_default DESC,id DESC LIMIT 1",array($brandId))[0]??array();
    if($interviewConfig){rac_exec($db,"UPDATE hrms_recruitment_communication_templates SET candidate_email_enabled=0,panel_email_enabled=1,recruiter_email_enabled=1 WHERE id=?",array((int)$interviewConfig['id']));$overlap=$payload;$overlap['panelists']=array(array('display_name'=>'Same mailbox','work_email'=>$email));$overlap['recruiter_email']=$email;$deduped=$outbox->enqueueEvent($brandId,'interview_scheduled','interview',$fakeId+10,'same-mailbox-v1',$overlap,$actor);$outboxIds=array_merge($outboxIds,$deduped['outbox_ids']);rac_check($results,'recipient role overlap deduplicated',count($deduped['outbox_ids'])===1,'queued='.count($deduped['outbox_ids']));}

    $missing=$payload;$missing['candidate_email']='not-an-email';$suppressed=$outbox->enqueueEvent($brandId,'shortlisted','application',$fakeId+1,'invalid-email-v1',$missing,$actor);$outboxIds=array_merge($outboxIds,$suppressed['outbox_ids']);
    rac_check($results,'invalid email suppressed',(int)$suppressed['suppressed']>0);

    $docConfig=rac_query($db,"SELECT id,status FROM hrms_recruitment_communication_templates WHERE brand_id=? AND event_key='joining_reminder' ORDER BY is_default DESC,id DESC LIMIT 1",array($brandId))[0]??array();
    if($docConfig){rac_exec($db,"UPDATE hrms_recruitment_communication_templates SET status='archived' WHERE id=?",array((int)$docConfig['id']));$skipped=$outbox->enqueueEvent($brandId,'joining_reminder','onboarding',$fakeId+2,'missing-template-v1',$payload,$actor);$outboxIds=array_merge($outboxIds,$skipped['outbox_ids']);rac_exec($db,"UPDATE hrms_recruitment_communication_templates SET status=? WHERE id=?",array((string)$docConfig['status'],(int)$docConfig['id']));rac_check($results,'missing template recorded as skipped',(int)$skipped['skipped']>0);}

    $stageConfig=rac_query($db,"SELECT id,status FROM hrms_recruitment_communication_templates WHERE brand_id=? AND event_key='shortlisted' ORDER BY is_default DESC,id DESC LIMIT 1",array($brandId))[0]??array();
    if($stageConfig){rac_exec($db,"UPDATE hrms_recruitment_communication_templates SET status='inactive' WHERE id=?",array((int)$stageConfig['id']));$disabled=$outbox->enqueueEvent($brandId,'shortlisted','application',$fakeId+3,'disabled-v1',$payload,$actor);$outboxIds=array_merge($outboxIds,$disabled['outbox_ids']);rac_exec($db,"UPDATE hrms_recruitment_communication_templates SET status=? WHERE id=?",array((string)$stageConfig['status'],(int)$stageConfig['id']));rac_check($results,'disabled event recorded',(int)$disabled['disabled']>0);}

    $custom=$outbox->enqueueCustomApplicationMessage($brandId,$applicationId,$actor,array('subject'=>$run.' custom message','message'=>'Fixture-only custom Recruitment message.'));$outboxIds=array_merge($outboxIds,$custom['outbox_ids']);$delivery=$outbox->processOutboxIds($custom['process_now_ids']);
    rac_check($results,'custom message retained and attempted',(int)$delivery['processed']===1);
    $customRow=$outbox->get($brandId,(int)$custom['outbox_ids'][0]);
    for($attempt=0;$attempt<3 && (string)($customRow['status']??'')==='retrying';$attempt++){rac_exec($db,"UPDATE hrms_recruitment_communication_outbox SET next_attempt_at=? WHERE id=?",array(date('Y-m-d H:i:s'),(int)$customRow['id']));$outbox->processOutboxIds(array((int)$customRow['id']));$customRow=$outbox->get($brandId,(int)$customRow['id']);}
    $retry=$outbox->retry($brandId,(int)$customRow['id'],$actor);$outboxIds=array_merge($outboxIds,$retry['outbox_ids']);
    rac_check($results,'explicit resend linked to original',!empty(rac_query($db,"SELECT id FROM hrms_recruitment_communication_outbox WHERE brand_id=? AND id=? AND resend_of_id=?",array($brandId,(int)$retry['outbox_ids'][0],(int)$customRow['id']))));

    $cross=$outbox->enqueueEvent(2,'offer_sent','application',$fakeId+4,'brand-two-v1',$payload,$actor);$outboxIds=array_merge($outboxIds,$cross['outbox_ids']);
    $leak=rac_query($db,"SELECT id FROM hrms_recruitment_communication_outbox WHERE brand_id=1 AND id IN (".implode(',',array_map('intval',$cross['outbox_ids'])).")");
    rac_check($results,'cross-brand history isolation',empty($leak));
    rac_check($results,'view-only permission cannot retry',!RecruitmentPermissionResolver::can(array('recruitment.applications.view'),'communications.retry'));
    rac_check($results,'manage permission maps canonically',RecruitmentPermissionResolver::can(array('recruitment.applications.manage'),'applications.manage'));
    rac_check($results,'legacy Talent read aliases remain read-only',RecruitmentPermissionResolver::can(array('talent.hiring_requests.view'),'hiring_requests.view')&&!RecruitmentPermissionResolver::can(array('talent.hiring_requests.view'),'hiring_requests.create'));
    rac_check($results,'legacy onboarding view alias cannot convert',RecruitmentPermissionResolver::can(array('talent.onboarding.view'),'onboarding.view')&&!RecruitmentPermissionResolver::can(array('talent.onboarding.view'),'onboarding.convert'));
    $exit=0;
}catch(Throwable $e){echo '[FAIL] '.$e->getMessage().PHP_EOL;$results[]=array('test'=>'unhandled','status'=>'FAIL','detail'=>$e->getMessage());}
finally{
    foreach($originalTemplates as $id=>$row){try{rac_exec($db,"UPDATE hrms_recruitment_communication_templates SET status=?,candidate_email_enabled=?,panel_email_enabled=?,recruiter_email_enabled=?,send_immediately=?,delay_minutes=?,stage_filter_json=?,job_filter_json=?,branch_filter_json=?,employment_type_filter_json=? WHERE id=?",array((string)$row['status'],(int)$row['candidate_email_enabled'],(int)$row['panel_email_enabled'],(int)$row['recruiter_email_enabled'],(int)$row['send_immediately'],(int)$row['delay_minutes'],$row['stage_filter_json'],$row['job_filter_json'],$row['branch_filter_json'],$row['employment_type_filter_json'],$id));}catch(Throwable $ignored){}}
    try{
        $ids=array_values(array_unique(array_filter(array_map('intval',$outboxIds))));
        foreach($ids as $id){rac_exec($db,"DELETE FROM hrms_talent_email_logs WHERE context_json LIKE ?",array('%\"outbox_id\":'.$id.'%'));}
        if($applicationId>0){rac_exec($db,"DELETE FROM hrms_talent_email_logs WHERE brand_id=? AND reference_type='recruitment_application' AND reference_id=?",array($brandId,$applicationId));}
        if($interviewId>0){rac_exec($db,"DELETE FROM hrms_talent_email_logs WHERE brand_id=? AND reference_type='recruitment_interview' AND reference_id=?",array($brandId,$interviewId));}
        if($ids){rac_exec($db,"DELETE FROM hrms_recruitment_communication_outbox WHERE id IN (".implode(',',$ids).")");}
        rac_exec($db,"DELETE FROM hrms_recruitment_communication_outbox WHERE event_payload_json LIKE ?",array('%'.$run.'%'));
        if($interviewId>0){rac_exec($db,'DELETE FROM hrms_recruitment_interview_scorecards WHERE brand_id=? AND interview_id=?',array($brandId,$interviewId));rac_exec($db,'DELETE FROM hrms_recruitment_interview_panelists WHERE brand_id=? AND interview_id=?',array($brandId,$interviewId));rac_exec($db,'DELETE FROM hrms_recruitment_interviews WHERE brand_id=? AND id=?',array($brandId,$interviewId));}
        if($applicationId>0){rac_exec($db,"DELETE FROM hrms_talent_activity_timeline WHERE brand_id=? AND entity_type='application' AND entity_id=?",array($brandId,$applicationId));rac_exec($db,'DELETE FROM hrms_recruitment_applications WHERE brand_id=? AND id=?',array($brandId,$applicationId));}
        if($candidateId>0){rac_exec($db,"DELETE FROM hrms_talent_activity_timeline WHERE brand_id=? AND entity_type='candidate' AND entity_id=?",array($brandId,$candidateId));rac_exec($db,'DELETE FROM hrms_recruitment_candidates WHERE brand_id=? AND id=?',array($brandId,$candidateId));}
        $residue=(int)(rac_query($db,"SELECT COUNT(*) total FROM hrms_recruitment_communication_outbox WHERE event_payload_json LIKE ?",array('%'.$run.'%'))[0]['total']??-1);
        echo '['.($residue===0?'PASS':'FAIL').'] zero outbox residue: '.$residue.PHP_EOL;if($residue!==0){$exit=1;}
    }catch(Throwable $cleanupError){echo '[FAIL] cleanup: '.$cleanupError->getMessage().PHP_EOL;$exit=1;}
}

echo json_encode(array('run_key'=>$run,'exit_code'=>$exit,'results'=>$results),JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL;
exit($exit);
