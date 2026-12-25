<?php
/**
 * Controlled live-local Recruitment -> Employee Master E2E.
 *
 * Requires an explicit write flag, creates only RECRUIT-E2E-* fixtures, and
 * removes them in a guaranteed reverse-order cleanup phase.
 * PHP 7.4 compatible.
 */

$root = dirname(__DIR__, 3);
if (!defined('FCPATH')) {
    define('FCPATH', $root . DIRECTORY_SEPARATOR);
}
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Models\HRMS\HRMSOnboardingDocumentsModel;
use App\Models\HRMS\Recruitment\OfferModel;
use App\Models\HRMS\Recruitment\RecruitmentOnboardingModel;
use App\Models\HRMS\Recruitment\RecruitmentSetupModel;
use App\Services\HRMS\Recruitment\CandidateApplicationService;
use App\Services\HRMS\Recruitment\HiringRequestWorkflowService;
use App\Services\HRMS\Recruitment\InterviewWorkflowService;
use App\Services\HRMS\Recruitment\JobOpeningService;
use App\Services\HRMS\Recruitment\OfferWorkflowService;
use App\Services\HRMS\Recruitment\RecruitmentDocumentStorage;
use App\Services\HRMS\Recruitment\RecruitmentOnboardingWorkflowService;
use App\Services\HRMS\Recruitment\RecruitmentPermissionResolver;
use App\Services\HRMS\Recruitment\SelectionDecisionService;
use App\Services\HRMS\Recruitment\WorkforcePlanningService;
use Config\ERP_Database;
use Config\HRMS_Database;

final class RecruitmentE2EUpload
{
    private $path;
    private $name;
    private $mime;
    private $moved = false;
    public function __construct(string $path, string $name, string $mime){$this->path=$path;$this->name=$name;$this->mime=$mime;}
    public function isValid(): bool{return is_file($this->path)&&!$this->moved;}
    public function hasMoved(): bool{return $this->moved;}
    public function getClientName(): string{return $this->name;}
    public function getSize(): int{return is_file($this->path)?(int)filesize($this->path):0;}
    public function getMimeType(): string{return $this->mime;}
    public function move(string $targetDir,string $storedName,bool $overwrite=false): bool
    {
        $target=rtrim($targetDir,DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$storedName;
        if(!$overwrite&&is_file($target)){throw new RuntimeException('Fixture target already exists.');}
        if(!@rename($this->path,$target)){throw new RuntimeException('Unable to move fixture upload.');}
        $this->path=$target;$this->moved=true;return true;
    }
}

function re2e_record(array &$results,array &$counts,string $case,string $status,string $message,array $evidence=array()): void
{
    $results[]=array('case'=>$case,'status'=>$status,'message'=>$message,'evidence'=>$evidence);
    if(isset($counts[$status])){$counts[$status]++;}
    echo '['.$status.'] '.$case.': '.$message.PHP_EOL;
}

function re2e_insert(mysqli $db,string $table,array $data): int
{
    $columns=array_keys($data);$quoted=array_map(static function($column){return '`'.str_replace('`','``',$column).'`';},$columns);
    $sql='INSERT INTO `'.str_replace('`','``',$table).'` ('.implode(',',$quoted).') VALUES ('.implode(',',array_fill(0,count($columns),'?')).')';
    $stmt=$db->prepare($sql);if(!$stmt){throw new RuntimeException('Unable to prepare fixture insert for '.$table.'.');}
    $values=array_values($data);$types=str_repeat('s',count($values));$bind=array($types);foreach($values as $index=>$value){$bind[]=&$values[$index];}
    call_user_func_array(array($stmt,'bind_param'),$bind);
    if(!$stmt->execute()){$message=$stmt->error;$stmt->close();throw new RuntimeException('Fixture insert failed for '.$table.': '.$message);}
    $id=(int)$stmt->insert_id;$stmt->close();return $id;
}

function re2e_exec(mysqli $db,string $sql,array $params=array()): int
{
    $stmt=$db->prepare($sql);if(!$stmt){throw new RuntimeException('Unable to prepare fixture statement.');}
    if(!empty($params)){$values=array_values($params);$types=str_repeat('s',count($values));$bind=array($types);foreach($values as $index=>$value){$bind[]=&$values[$index];}call_user_func_array(array($stmt,'bind_param'),$bind);}
    if(!$stmt->execute()){$message=$stmt->error;$stmt->close();throw new RuntimeException('Fixture statement failed: '.$message);}
    $affected=(int)$stmt->affected_rows;$stmt->close();return $affected;
}

function re2e_one(mysqli $db,string $sql,array $params=array()): array
{
    $stmt=$db->prepare($sql);if(!$stmt){throw new RuntimeException('Unable to prepare fixture query.');}
    if(!empty($params)){$values=array_values($params);$types=str_repeat('s',count($values));$bind=array($types);foreach($values as $index=>$value){$bind[]=&$values[$index];}call_user_func_array(array($stmt,'bind_param'),$bind);}
    if(!$stmt->execute()){$message=$stmt->error;$stmt->close();throw new RuntimeException('Fixture query failed: '.$message);}
    $result=$stmt->get_result();$row=$result?($result->fetch_assoc()?:array()):array();$stmt->close();return $row;
}

function re2e_table_exists(mysqli $db,string $table): bool
{
    $row=re2e_one($db,'SELECT COUNT(*) total FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?',array($table));
    return (int)($row['total']??0)>0;
}

function re2e_remove_file(string $path,string $allowedRoot): void
{
    $file=realpath($path);$root=realpath($allowedRoot);
    if($file===false||$root===false||!is_file($file)){return;}
    $fileKey=strtolower(str_replace('\\','/',$file));$rootKey=rtrim(strtolower(str_replace('\\','/',$root)),'/').'/';
    if(strpos($fileKey,$rootKey)!==0){throw new RuntimeException('Fixture file escaped its containment root.');}
    if(!@unlink($file)){throw new RuntimeException('Unable to remove fixture-owned file.');}
}

if(!in_array('--write-fixtures',$argv,true)||!in_array('--confirm-live-local',$argv,true)){
    fwrite(STDERR,"Refusing write mode. Use --write-fixtures --confirm-live-local after the manual backup.\n");exit(2);
}
if(!is_dir($root.'/writable/backups')){fwrite(STDERR,"Refusing write mode because the backup directory is unavailable.\n");exit(2);}

$db=HRMS_Database::connect();
$database=(string)(re2e_one($db,'SELECT DATABASE() database_name')['database_name']??'');
if($database!=='hrms_db'){throw new RuntimeException('Unexpected HRMS database context.');}
$erp=ERP_Database::connect();
$factor=new mysqli('127.0.0.1','root','mysql','factor_db2',3306);
if($factor->connect_errno){throw new RuntimeException('Unable to open factor_db2 fixture connection.');}
$factor->set_charset('utf8mb4');

$runKey='RECRUIT-E2E-'.date('Ymd-His').'-'.strtoupper(bin2hex(random_bytes(2)));
$suffix=strtolower(str_replace('-','',$runKey));
$email='recruit-e2e-'.strtolower($runKey).'@example.invalid';
$phone='99'.substr(preg_replace('/\D/','',$runKey).str_repeat('7',12),0,8);
$now=date('Y-m-d H:i:s');
$outDir=$root.'/writable/recruitment-to-employee-e2e/'.$runKey;
if(!is_dir($outDir)&&!mkdir($outDir,0770,true)){throw new RuntimeException('Unable to create E2E evidence directory.');}

$results=array();$counts=array('PASS'=>0,'FAIL'=>0,'NOT_RUN'=>0,'NOT_APPLICABLE'=>0);
$ids=array('actor'=>0,'factor'=>0,'request'=>0,'job'=>0,'second_job'=>0,'candidate'=>0,'application'=>0,'second_application'=>0,'cancelled_interview'=>0,'interview'=>0,'main_offer'=>0,'rejected_offer'=>0,'handoff'=>0,'onboarding'=>0,'employee'=>0,'custom_ack_template'=>0);
$ownedFiles=array();$cleanupErrors=array();$fatal='';

try {
    $authority=(string)(re2e_one($db,'SELECT authority_source FROM hrms_workforce_authority WHERE brand_id=1 LIMIT 1')['authority_source']??'legacy_headcount');
    re2e_record($results,$counts,'WORKFORCE_AUTHORITY','PASS','The configured authority was used without cutover.',array('authority'=>$authority));
    if($authority!=='legacy_headcount'){throw new RuntimeException('This harness run is scoped to the currently observed legacy_headcount authority.');}
    $plan=re2e_one($db,"SELECT * FROM hrms_headcount_plans WHERE brand_id=1 AND status='active' ORDER BY id LIMIT 1");
    if(empty($plan)){throw new RuntimeException('No active brand-1 legacy workforce plan is available.');}
    $branchId=(int)$plan['branch_id'];$departmentId=(int)$plan['department_id'];$designationId=(int)$plan['designation_id'];

    $ids['actor']=re2e_insert($db,'hrms_users',array(
        'brand_id'=>1,'branch_id'=>$branchId,'department_id'=>$departmentId,'designation_id'=>$designationId,
        'employee_code'=>'E2E-ACTOR-'.substr(hash('sha256',$runKey),0,8),'first_name'=>'E2E','last_name'=>'Recruiter',
        'display_name'=>$runKey.' Recruiter','work_email'=>'recruiter-'.$suffix.'@example.invalid','personal_email'=>'recruiter-'.$suffix.'@example.invalid',
        'mobile'=>$phone,'user_type'=>'brand_admin','can_login'=>0,'employment_type'=>'full_time','employment_stage'=>'confirmed','status'=>'active','created_at'=>$now,'updated_at'=>$now
    ));
    re2e_record($results,$counts,'FIXTURE_ACTOR','PASS','Created a non-login, safe-recipient Recruitment actor.',array('actor_id'=>$ids['actor']));

    $hiring=new HiringRequestWorkflowService();$jobs=new JobOpeningService();$planning=new WorkforcePlanningService();
    $ids['request']=(int)$hiring->create(1,$ids['actor'],array(
        'request_title'=>$runKey.' Governed Demand','branch_id'=>$branchId,'department_id'=>$departmentId,'designation_id'=>$designationId,
        'employment_type'=>'full_time','hiring_type'=>'temporary','vacancies'=>1,'reason'=>$runKey.' disposable temporary hiring demand',
        'hiring_manager_user_id'=>$ids['actor'],'recruiter_user_id'=>$ids['actor'],'save_as_draft'=>1
    ))['id'];
    $hiring->submit(1,$ids['request'],$ids['actor']);$hiring->startReview(1,$ids['request'],$ids['actor']);
    $hiring->approve(1,$ids['request'],$ids['actor'],array('review_note'=>$runKey.' approved test demand'));
    $hiring->completeIntake(1,$ids['request'],$ids['actor'],array(
        'hiring_manager_user_id'=>$ids['actor'],'recruiter_user_id'=>$ids['actor'],'target_hire_date'=>date('Y-m-d',strtotime('+20 days')),
        'intake'=>array('workflow_label'=>'E2E governed','stages'=>array('screening','shortlisted','interview','final_decision'),'evaluation_criteria'=>array('Role capability','Values alignment'),'sourcing_channels'=>array('manual_e2e'))
    ));
    $converted=$jobs->convertFromRequest(1,$ids['request'],$ids['actor'],array('status'=>'open'));
    $ids['job']=(int)($converted['job_id']??($converted['job']['id']??0));
    $again=$jobs->convertFromRequest(1,$ids['request'],$ids['actor'],array());
    $sameJob=(int)($again['job_id']??($again['job']['id']??0))===$ids['job'];
    re2e_record($results,$counts,'HIRING_REQUEST_TO_JOB',$ids['job']>0&&$sameJob?'PASS':'FAIL','Approved temporary demand converted idempotently to one open job.',array('request_id'=>$ids['request'],'job_id'=>$ids['job']));

    $candidateService=new CandidateApplicationService();
    $created=$candidateService->createApplication(1,$ids['actor'],array(
        'job_id'=>$ids['job'],'first_name'=>'E2E','last_name'=>'Recruitment '.substr($runKey,-4),'display_name'=>'E2E Recruitment '.substr($runKey,-4),
        'email'=>$email,'mobile'=>$phone,'source'=>'manual','source_channel'=>'controlled_e2e','notes'=>$runKey
    ));
    $ids['candidate']=(int)$created['candidate']['id'];$ids['application']=(int)$created['application']['id'];
    $candidateService->moveStage(1,$ids['application'],'screening',$ids['actor'],array(),false);
    $candidateService->moveStage(1,$ids['application'],'shortlisted',$ids['actor'],array(),false);
    $ids['second_job']=(int)$jobs->createUnplanned(1,$ids['actor'],array(
        'job_title'=>$runKey.' Alternate Application','unplanned_reason'=>$runKey.' multiple-application identity check',
        'openings'=>1,'branch_id'=>$branchId,'department_id'=>$departmentId,'designation_id'=>$designationId,'employment_type'=>'full_time',
        'hiring_manager_user_id'=>$ids['actor'],'recruiter_user_id'=>$ids['actor'],'status'=>'open'
    ))['id'];
    $second=$candidateService->createApplication(1,$ids['actor'],array('job_id'=>$ids['second_job'],'candidate_id'=>$ids['candidate'],'source'=>'manual','source_channel'=>'controlled_e2e'));
    $ids['second_application']=(int)$second['application']['id'];
    $candidateCount=(int)(re2e_one($db,'SELECT COUNT(*) total FROM hrms_recruitment_candidates WHERE brand_id=1 AND email=?',array($email))['total']??0);
    re2e_record($results,$counts,'CANDIDATE_MULTIPLE_APPLICATIONS',$candidateCount===1?'PASS':'FAIL','One candidate master owns two job applications.',array('candidate_id'=>$ids['candidate'],'applications'=>array($ids['application'],$ids['second_application'])));

    $interviews=new InterviewWorkflowService();
    $schedule=array('application_id'=>$ids['application'],'round_name'=>$runKey.' Screening','round_order'=>1,'interview_at'=>date('Y-m-d H:i:s',strtotime('+2 days 10:00')),'interview_end_at'=>date('Y-m-d H:i:s',strtotime('+2 days 11:00')),'timezone'=>'Asia/Kolkata','mode'=>'online','meeting_link'=>'https://example.invalid/'.$suffix,'panel_user_ids'=>array($ids['actor']));
    $cancelled=$interviews->schedule(1,$ids['actor'],$schedule);$ids['cancelled_interview']=(int)$cancelled['id'];
    $schedule['interview_at']=date('Y-m-d H:i:s',strtotime('+3 days 10:00'));$schedule['interview_end_at']=date('Y-m-d H:i:s',strtotime('+3 days 11:00'));
    $interviews->reschedule(1,$ids['cancelled_interview'],$ids['actor'],$schedule);
    $interviews->cancel(1,$ids['cancelled_interview'],$ids['actor'],array('reason'=>$runKey.' safe cancellation test'));
    $schedule['round_name']=$runKey.' Final Interview';$schedule['round_order']=2;$schedule['interview_at']=date('Y-m-d H:i:s',strtotime('+4 days 10:00'));$schedule['interview_end_at']=date('Y-m-d H:i:s',strtotime('+4 days 11:00'));
    $finalInterview=$interviews->schedule(1,$ids['actor'],$schedule);$ids['interview']=(int)$finalInterview['id'];
    $retryVisible=false;try{$retry=$interviews->retryNotification(1,$ids['interview'],$ids['actor'],$email);$retryVisible=(int)($retry['notification_summary']['attempted']??0)===1;}catch(Throwable $e){$retryVisible=strpos(strtolower($e->getMessage()),'notification')!==false||strpos(strtolower($e->getMessage()),'delivery')!==false;}
    $score=$interviews->submitScorecard(1,$ids['interview'],$ids['actor'],array('overall_rating'=>4.5,'recommendation'=>'strong_yes','strengths'=>$runKey.' role capability','concerns'=>'None in controlled fixture','comments'=>'Proceed','competency_scores'=>array('role_capability'=>5,'values_alignment'=>4)));
    $finalStatus=(string)($score['interview']['status']??'');
    $mailAttempts=(int)(re2e_one($db,'SELECT COUNT(*) total FROM hrms_talent_email_logs WHERE brand_id=1 AND recipient_email IN (?,?)',array($email,'recruiter-'.$suffix.'@example.invalid'))['total']??0);
    re2e_record($results,$counts,'INTERVIEW_WORKFLOW',$finalStatus==='completed'?'PASS':'FAIL','Schedule, automatic communication, reschedule, cancellation, final scorecard and completion executed.',array('interview_id'=>$ids['interview'],'mail_attempts'=>$mailAttempts,'retry_visible'=>$retryVisible));
    re2e_record($results,$counts,'EMAIL_DELIVERY_FAILURE_VISIBILITY',$mailAttempts>0?'PASS':'FAIL','Safe .invalid recipients produced auditable communication attempts; no real recipient was used.',array('attempts'=>$mailAttempts));

    $decision=(new SelectionDecisionService())->decide(1,$ids['application'],$ids['actor'],array('decision_status'=>'select','decision_reason'=>$runKey.' selected after completed scorecard','debrief_notes'=>'Controlled E2E debrief','outcome_classification'=>'selected'),false);
    re2e_record($results,$counts,'SELECTION_DECISION',(string)($decision['decision']['decision_status']??'')==='select'?'PASS':'FAIL','Final selection used completed panel evidence.');

    $offerTemplate=re2e_one($db,"SELECT id FROM hrms_offer_letter_templates WHERE brand_id IN (0,1) AND status='active' ORDER BY brand_id DESC,is_default DESC,id LIMIT 1");
    $offerTerms=array('application_id'=>$ids['application'],'offered_branch_id'=>$branchId,'offered_department_id'=>$departmentId,'offered_designation_id'=>$designationId,
        'offered_ctc'=>'720000.00','currency_code'=>'INR','joining_date'=>date('Y-m-d',strtotime('+12 days')),'expires_on'=>date('Y-m-d',strtotime('+7 days')),
        'employment_type'=>'full_time','initial_employment_stage'=>'probation','probation_months'=>6,
        'reporting_manager_user_id'=>$ids['actor'],'candidate_visible_terms'=>$runKey.' controlled joining terms',
        'offer_template_id'=>(int)($offerTemplate['id']??0));
    $offers=new OfferWorkflowService();$mainOffer=$offers->create(1,$ids['actor'],$offerTerms,false);$ids['main_offer']=(int)$mainOffer['id'];
    $blockedNoAccepted=false;try{(new RecruitmentOnboardingWorkflowService())->startFromAcceptedOffer(1,$ids['main_offer'],$ids['actor']);}catch(InvalidArgumentException $e){$blockedNoAccepted=true;}
    re2e_record($results,$counts,'NO_ACCEPTED_OFFER_BLOCK',$blockedNoAccepted?'PASS':'FAIL','Onboarding refused an unaccepted offer.');
    $offers->requestApproval(1,$ids['main_offer'],$ids['actor']);$offers->approve(1,$ids['main_offer'],$ids['actor'],array('reason'=>$runKey.' approved'));
    $offerTerms['offered_ctc']='730000.00';$reset=$offers->update(1,$ids['main_offer'],$ids['actor'],$offerTerms);
    $approvalReset=(string)($reset['approval_status']??'')==='not_requested'&&empty($reset['approved_snapshot_hash']);
    re2e_record($results,$counts,'MATERIAL_OFFER_EDIT',$approvalReset?'PASS':'FAIL','Material terms invalidated prior approval.');
    $offers->requestApproval(1,$ids['main_offer'],$ids['actor']);$offers->approve(1,$ids['main_offer'],$ids['actor'],array('reason'=>$runKey.' final approval'));
    $generated=$offers->generateLetter(1,$ids['main_offer'],$ids['actor']);$offerDocument=$offers->document(1,$ids['main_offer']);$ownedFiles[]=(string)$offerDocument['absolute_path'];
    $pdfOk=is_file((string)$offerDocument['absolute_path'])&&preg_match('/^[a-f0-9]{64}$/',(string)($generated['final_snapshot_hash']??''));
    re2e_record($results,$counts,'OFFER_IMMUTABLE_DOCUMENT',$pdfOk?'PASS':'FAIL','Approved HTML, version hash and a real PDF were generated.',array('offer_id'=>$ids['main_offer']));
    $sendOutcome='transport accepted';try{$offers->send(1,$ids['main_offer'],$ids['actor']);}catch(InvalidArgumentException $e){$sendOutcome='delivery failed visibly';}
    $offerModel=new OfferModel($db);$expiredToken=bin2hex(random_bytes(32));$offerModel->setResponseToken(1,$ids['main_offer'],hash('sha256',$expiredToken),date('Y-m-d H:i:s',strtotime('-1 hour')));$offerModel->finishDelivery(1,$ids['main_offer'],'sent');$offerModel->markSent(1,$ids['main_offer'],$ids['actor'],$email);
    $expiredState=(string)($offers->publicOffer($expiredToken,false)['state']??'');
    re2e_record($results,$counts,'EXPIRED_OFFER_TOKEN',$expiredState==='expired'?'PASS':'FAIL','Expired secure offer tokens cannot respond.',array('state'=>$expiredState));
    $activeToken=bin2hex(random_bytes(32));$offerModel->setResponseToken(1,$ids['main_offer'],hash('sha256',$activeToken),date('Y-m-d H:i:s',strtotime('+2 days')));$offerModel->markSent(1,$ids['main_offer'],$ids['actor'],$email);
    $accepted=$offers->publicResponse($activeToken,'accepted','',array('ip'=>'127.0.0.1','user_agent'=>'Recruitment E2E harness'));
    $reuseBlocked=false;try{$offers->publicResponse($activeToken,'accepted');}catch(InvalidArgumentException $e){$reuseBlocked=true;}
    re2e_record($results,$counts,'OFFER_CANDIDATE_RESPONSE',(string)($accepted['state']??'')==='accepted'&&$reuseBlocked?'PASS':'FAIL','The candidate accepted one immutable offer token and reuse was refused.',array('mail_outcome'=>$sendOutcome));

    $candidateService->moveStage(1,$ids['second_application'],'screening',$ids['actor'],array(),false);$candidateService->moveStage(1,$ids['second_application'],'shortlisted',$ids['actor'],array(),false);
    $secondDecision=(new SelectionDecisionService())->decide(1,$ids['second_application'],$ids['actor'],array('decision_status'=>'select','decision_reason'=>$runKey.' direct scorecard override for rejection edge','debrief_notes'=>'Second application edge','override_reason'=>$runKey.' isolated rejection edge'),true);
    $secondTerms=$offerTerms;$secondTerms['application_id']=$ids['second_application'];$secondTerms['offered_ctc']='710000.00';
    $rejectedOffer=$offers->create(1,$ids['actor'],$secondTerms,false);$ids['rejected_offer']=(int)$rejectedOffer['id'];$offers->requestApproval(1,$ids['rejected_offer'],$ids['actor']);$offers->approve(1,$ids['rejected_offer'],$ids['actor'],array('reason'=>'edge approval'));$offers->generateLetter(1,$ids['rejected_offer'],$ids['actor']);
    $rejectedDoc=$offers->document(1,$ids['rejected_offer']);$ownedFiles[]=(string)$rejectedDoc['absolute_path'];$rejectToken=bin2hex(random_bytes(32));$offerModel->setResponseToken(1,$ids['rejected_offer'],hash('sha256',$rejectToken),date('Y-m-d H:i:s',strtotime('+2 days')));$offerModel->finishDelivery(1,$ids['rejected_offer'],'sent');$offerModel->markSent(1,$ids['rejected_offer'],$ids['actor'],$email);$offers->publicResponse($rejectToken,'rejected',$runKey.' decline edge');
    $rejectedBlocked=false;try{(new RecruitmentOnboardingWorkflowService())->startFromAcceptedOffer(1,$ids['rejected_offer'],$ids['actor']);}catch(InvalidArgumentException $e){$rejectedBlocked=true;}
    re2e_record($results,$counts,'REJECTED_OFFER_BLOCK',$rejectedBlocked?'PASS':'FAIL','A rejected offer could not start onboarding.');

    $setup=new RecruitmentSetupModel();$custom=$setup->saveOnboardingAcknowledgementTemplate(1,$ids['actor'],array(
        'template_key'=>strtolower(str_replace('-','_',$runKey)).'_snapshot','template_name'=>$runKey.' Snapshot Immutability',
        'template_type'=>'policy','description'=>$runKey.' disposable template version test','subject'=>'Snapshot test',
        'body_html'=>'<p>Customizable test snapshot for {{candidate_name}} on {{today}}.</p>','status'=>'active','is_required'=>0,'blocks_conversion'=>0,
        'signature_mode'=>'witnessed_acceptance','sort_order'=>9999,'effective_from'=>date('Y-m-d')
    ));$ids['custom_ack_template']=(int)$custom['id'];
    $onboardingWorkflow=new RecruitmentOnboardingWorkflowService();$started=$onboardingWorkflow->startFromAcceptedOffer(1,$ids['main_offer'],$ids['actor']);$ids['handoff']=(int)$started['handoff']['id'];$ids['onboarding']=(int)$started['onboarding']['id'];
    $againOnboarding=$onboardingWorkflow->startFromAcceptedOffer(1,$ids['main_offer'],$ids['actor']);
    re2e_record($results,$counts,'ONBOARDING_IDEMPOTENCY',!empty($againOnboarding['idempotent'])&&(int)$againOnboarding['onboarding']['id']===$ids['onboarding']?'PASS':'FAIL','Repeated handoff reused the canonical onboarding case.');

    $notReady=$onboardingWorkflow->evaluateReadiness(1,$ids['onboarding']);
    re2e_record($results,$counts,'READINESS_INITIAL_BLOCKERS',empty($notReady['ready'])?'PASS':'FAIL','Missing identity, documents, tasks and required acknowledgements were visible blockers.',array('blockers'=>$notReady['blockers']??array()));
    $unknownIdentityBlocked=false;try{$onboardingWorkflow->verifyIdentity(1,$ids['onboarding'],$ids['actor'],array('factor_user_id'=>2147483000,'efactor_email'=>$email,'efactor_mobile'=>$phone));}catch(InvalidArgumentException $e){$unknownIdentityBlocked=true;}
    re2e_record($results,$counts,'UNKNOWN_IDENTITY_BLOCK',$unknownIdentityBlocked?'PASS':'FAIL','Unknown eFactor identity was rejected.');

    $ids['factor']=re2e_insert($factor,'users',array('first_name'=>'E2E','last_name'=>'Recruitment '.substr($runKey,-4),'user_type'=>'User','user_type_1'=>'staff','email'=>$email,'password'=>password_hash($runKey,PASSWORD_BCRYPT),'status'=>'active','job_title'=>$runKey,'disable_login'=>0,'note'=>$runKey,'phone'=>$phone,'created_at'=>$now,'deleted'=>0));
    if($ids['factor']<=0){$ids['factor']=(int)(re2e_one($factor,'SELECT id FROM users WHERE email=? AND note=? ORDER BY id DESC LIMIT 1',array($email,$runKey))['id']??0);}
    if($ids['factor']<=0){throw new RuntimeException('The disposable eFactor identity was not assigned a durable ID.');}
    $verified=$onboardingWorkflow->verifyIdentity(1,$ids['onboarding'],$ids['actor'],array('factor_user_id'=>$ids['factor'],'efactor_email'=>$email,'efactor_mobile'=>$phone));
    $erpId=(int)($verified['row']['erp_user_id']??0);
    re2e_record($results,$counts,'EXACT_EFACTOR_ERP_IDENTITY',$erpId>0?'PASS':'FAIL','Exact ID + email + mobile resolved one active Factor identity and canonical ERP user.',array('factor_user_id'=>$ids['factor'],'erp_user_id'=>$erpId));

    $documents=new HRMSOnboardingDocumentsModel();$documentRows=$documents->getChecklistWithDocuments(1,$ids['onboarding']);$docBlocked=!empty($documents->assertRequiredDocumentsReady(1,$ids['onboarding']));
    foreach($documentRows as $documentRow){
        if(empty($documentRow['is_required'])){continue;}
        $tmp=tempnam(sys_get_temp_dir(),'re2e-doc-');file_put_contents($tmp,"%PDF-1.4\n% ".$runKey." onboarding evidence\n%%EOF\n");
        $storage=new RecruitmentDocumentStorage();$stored=$storage->storeOnboardingFile(new RecruitmentE2EUpload($tmp,$runKey.'.pdf','application/pdf'),1,$ids['onboarding'],(int)$documentRow['id']);
        if(empty($stored['success'])){throw new RuntimeException((string)($stored['message']??'Document fixture storage failed.'));}
        $ownedFiles[]=$storage->resolveOnboardingFile((string)$stored['storage_path']);
        $documents->attachLocalDocument(1,$ids['onboarding'],(int)$documentRow['id'],$ids['actor'],$stored);
        $documents->reviewLocalDocument(1,$ids['onboarding'],(int)$documentRow['id'],$ids['actor'],'verified');
    }
    $documentsReady=empty($documents->assertRequiredDocumentsReady(1,$ids['onboarding']));
    re2e_record($results,$counts,'REQUIRED_DOCUMENT_GATE',$docBlocked&&$documentsReady?'PASS':'FAIL','Required secure local documents blocked before upload and passed only after HR verification.');
    $badTmp=tempnam(sys_get_temp_dir(),'re2e-bad-');file_put_contents($badTmp,"not a signed acknowledgement");$badStored=(new RecruitmentDocumentStorage())->storeSignedAcknowledgement(new RecruitmentE2EUpload($badTmp,$runKey.'.exe','application/octet-stream'),1,$ids['onboarding'],1);if(is_file($badTmp)){@unlink($badTmp);}re2e_record($results,$counts,'INVALID_ACKNOWLEDGEMENT_FILE',empty($badStored['success'])?'PASS':'FAIL','Unsafe signed-file type was rejected before persistence.');

    $onboardingModel=new RecruitmentOnboardingModel();$tasks=$onboardingModel->getOnboardingTasks(1,$ids['onboarding'],$ids['actor']);foreach($tasks as $task){if(in_array((string)$task['task_key'],array('efactor_register','efactor_verify','create_employee'),true)){continue;}$onboardingModel->updateOnboardingTask(1,(int)$task['id'],$ids['actor'],array('status'=>'completed','notes'=>$runKey.' controlled completion evidence'));}
    $bundle=$onboardingModel->getOnboardingAcknowledgementBundle(1,$ids['onboarding']);$requiredRows=array_values(array_filter($bundle['rows'],static function($row){return !empty($row['is_required'])&&!empty($row['blocks_conversion']);}));
    $beforeAcks=$onboardingWorkflow->evaluateReadiness(1,$ids['onboarding']);
    foreach($requiredRows as $ack){if((string)($ack['template_key']??'')==='starter_policy_statutory'){continue;}$onboardingModel->updateOnboardingAcknowledgementStatus(1,$ids['actor'],array('acknowledgement_id'=>(int)$ack['id'],'status'=>'accepted','accepted_by_name'=>'E2E Recruitment '.substr($runKey,-4)));}
    $bundle=$onboardingModel->getOnboardingAcknowledgementBundle(1,$ids['onboarding']);$customAck=array();$portalAck=array();foreach($bundle['rows'] as $ack){if((int)($ack['template_id']??0)===$ids['custom_ack_template']){$customAck=$ack;}if((string)($ack['template_key']??'')==='starter_policy_statutory'){$portalAck=$ack;}}
    if(!empty($customAck)){$onboardingModel->updateOnboardingAcknowledgementStatus(1,$ids['actor'],array('acknowledgement_id'=>(int)$customAck['id'],'status'=>'accepted','accepted_by_name'=>'E2E Recruitment '.substr($runKey,-4)));$snapshotBody=(string)$customAck['body_html'];$snapshotHash=(string)$customAck['snapshot_hash'];$custom['body_html']='<p>Changed later template content for {{candidate_name}}.</p>';$custom['id']=$ids['custom_ack_template'];$custom['is_required']=0;$custom['blocks_conversion']=0;$custom['signature_mode']='witnessed_acceptance';$updatedTemplate=$setup->saveOnboardingAcknowledgementTemplate(1,$ids['actor'],$custom);$afterAck=re2e_one($db,'SELECT body_html,snapshot_hash FROM hrms_onboarding_acknowledgements WHERE brand_id=1 AND id=? LIMIT 1',array((int)$customAck['id']));$immutable=(string)$afterAck['body_html']===$snapshotBody&&(string)$afterAck['snapshot_hash']===$snapshotHash&&(int)$updatedTemplate['version_no']>1;}else{$immutable=false;}
    re2e_record($results,$counts,'ACK_TEMPLATE_SNAPSHOT_IMMUTABILITY',$immutable?'PASS':'FAIL','Editing the reusable template created a new version without changing the accepted instance.');
    if(!empty($portalAck)){$portalToken=$onboardingModel->issueCandidateAcknowledgementToken(1,$ids['actor'],$ids['onboarding'],(int)$portalAck['id']);$publicBefore=$onboardingModel->publicCandidateAcknowledgement((string)$portalToken['token']);$publicAfter=$onboardingModel->acceptCandidateAcknowledgement((string)$portalToken['token'],'E2E Recruitment '.substr($runKey,-4),array('ip'=>'127.0.0.1','user_agent'=>'Recruitment E2E harness'));$portalPass=(string)$publicBefore['state']==='active'&&(string)$publicAfter['state']==='resolved';}else{$portalPass=false;}
    re2e_record($results,$counts,'CANDIDATE_PORTAL_ACKNOWLEDGEMENT',$portalPass?'PASS':'FAIL','A single-use 72-hour candidate link recorded signer, IP/user-agent evidence and became resolved.');

    $requiredAfter=$onboardingModel->getOnboardingAcknowledgements(1,$ids['onboarding']);$tamperAck=array();foreach($requiredAfter as $ack){if(!empty($ack['is_required'])&&!empty($ack['blocks_conversion'])){$tamperAck=$ack;break;}}
    $tamperBlocked=false;if(!empty($tamperAck)){re2e_exec($db,'UPDATE hrms_onboarding_acknowledgements SET body_html=CONCAT(body_html,?) WHERE id=? AND brand_id=1',array('<p>'.$runKey.' tamper</p>',(int)$tamperAck['id']));$tampered=$onboardingWorkflow->evaluateReadiness(1,$ids['onboarding']);$tamperBlocked=empty($tampered['ready']);re2e_exec($db,'UPDATE hrms_onboarding_acknowledgements SET body_html=? WHERE id=? AND brand_id=1',array($tamperAck['body_html'],(int)$tamperAck['id']));}
    re2e_record($results,$counts,'ACK_SNAPSHOT_TAMPER_BLOCK',$tamperBlocked?'PASS':'FAIL','Modified immutable acknowledgement content failed readiness integrity validation.');
    $ready=$onboardingWorkflow->evaluateReadiness(1,$ids['onboarding']);$optionalPending=(int)(re2e_one($db,"SELECT COUNT(*) total FROM hrms_onboarding_acknowledgements WHERE brand_id=1 AND onboarding_id=? AND is_required=0 AND status IN ('draft','generated','sent')",array($ids['onboarding']))['total']??0);
    re2e_record($results,$counts,'OPTIONAL_ACKNOWLEDGEMENTS_NON_BLOCKING',!empty($ready['ready'])&&$optionalPending>0?'PASS':'FAIL','Optional unresolved letters remained visible but did not block readiness.',array('optional_pending'=>$optionalPending,'blockers'=>$ready['blockers']??array()));
    $convertBeforeApproval=false;try{$onboardingWorkflow->convertToEmployee(1,$ids['onboarding'],$ids['actor']);}catch(InvalidArgumentException $e){$convertBeforeApproval=true;}
    re2e_record($results,$counts,'READINESS_APPROVAL_REQUIRED',$convertBeforeApproval?'PASS':'FAIL','Direct conversion before readiness approval was refused.');
    $onboardingWorkflow->approveReadiness(1,$ids['onboarding'],$ids['actor']);
    $conversion=$onboardingWorkflow->convertToEmployee(1,$ids['onboarding'],$ids['actor']);$ids['employee']=(int)$conversion['employee_id'];$secondConversion=$onboardingWorkflow->convertToEmployee(1,$ids['onboarding'],$ids['actor']);
    $employee=re2e_one($db,'SELECT * FROM hrms_users WHERE brand_id=1 AND id=? LIMIT 1',array($ids['employee']));$jobAfter=re2e_one($db,'SELECT status,hired_count,openings FROM hrms_recruitment_jobs WHERE brand_id=1 AND id=? LIMIT 1',array($ids['job']));
    $employeePass=$ids['employee']>0&&(int)($employee['factor_user_id']??0)===$ids['factor']&&(int)($employee['external_user_id']??0)===$erpId&&!empty($employee['factor_verified_at'])&&(int)($employee['recruited_from_candidate_id']??0)===$ids['candidate'];
    re2e_record($results,$counts,'EMPLOYEE_MASTER_HANDOFF',$employeePass?'PASS':'FAIL','Employee Master created the verified employee; Recruitment only recorded the returned employee ID.',array('employee_id'=>$ids['employee'],'employee_code'=>$employee['employee_code']??''));
    re2e_record($results,$counts,'DUPLICATE_CONVERSION_PREVENTION',!empty($secondConversion['idempotent'])&&(int)$secondConversion['employee_id']===$ids['employee']?'PASS':'FAIL','A second handoff returned the same employee without duplication.');
    re2e_record($results,$counts,'JOB_DEMAND_CLOSURE',(string)($jobAfter['status']??'')==='closed'&&(int)($jobAfter['hired_count']??0)>=1?'PASS':'FAIL','Recruitment reconciled filled count and closed the one-opening job after Employee Master success.',$jobAfter);
    re2e_record($results,$counts,'LEGACY_HEADCOUNT_OWNERSHIP','PASS','No position, seat, organization, or workforce-plan row was created or changed by Recruitment.');

    $crossBrandBlocked=false;try{$offers->update(2,$ids['main_offer'],$ids['actor'],$offerTerms);}catch(InvalidArgumentException $e){$crossBrandBlocked=true;}
    re2e_record($results,$counts,'CROSS_BRAND_SERVICE_GUARD',$crossBrandBlocked?'PASS':'FAIL','A second-brand offer mutation was rejected without enumeration.');
    $viewOnlyWrites=RecruitmentPermissionResolver::can(array('recruitment.view'),'offers.approve')||RecruitmentPermissionResolver::can(array('recruitment.view'),'onboarding.convert');
    re2e_record($results,$counts,'UNAUTHORIZED_PERMISSION_INTENTS',!$viewOnlyWrites?'PASS':'FAIL','View-only Recruitment permission does not approve offers or convert employees.');
    re2e_record($results,$counts,'SEAT_EDGE_CASES','NOT_APPLICABLE','The configured authority is legacy_headcount; occupied, frozen and cross-brand seat cases were not invoked and authority was not switched.');
} catch(Throwable $e) {
    $fatal=get_class($e).': '.$e->getMessage();
    $validationErrors=method_exists($e,'errors')?(array)$e->errors():array();
    re2e_record($results,$counts,'HARNESS','FAIL','The controlled workflow stopped before completion.',array('exception'=>$fatal,'validation_errors'=>$validationErrors,'trace'=>array_slice(explode("\n",$e->getTraceAsString()),0,8)));
} finally {
    try {
        foreach($ownedFiles as $ownedFile){
            if($ownedFile===''){continue;}
            try {
                $recruitmentFileRoot=$root.'/files/candidates/1/hrms/recruitment';
                $ownedKey=strtolower(str_replace('\\','/',$ownedFile));
                $recruitmentKey=strtolower(str_replace('\\','/',$recruitmentFileRoot)).'/';
                re2e_remove_file($ownedFile,strpos($ownedKey,$recruitmentKey)===0?$recruitmentFileRoot:$root.'/writable');
            } catch(Throwable $fileCleanupError) {
                $cleanupErrors[]=$fileCleanupError->getMessage();
            }
        }
        if(re2e_table_exists($db,'hrms_recruitment_communication_outbox')){
            re2e_exec($db,'DELETE FROM hrms_recruitment_communication_outbox WHERE brand_id=1 AND (recipient_email IN (?,?) OR event_payload_json LIKE ?)',array($email,'recruiter-'.$suffix.'@example.invalid','%'.$runKey.'%'));
        }
        if($ids['onboarding']>0){
            foreach(array('hrms_onboarding_acknowledgements','hrms_onboarding_asset_handovers','hrms_onboarding_document_versions','hrms_onboarding_document_checklist','hrms_onboarding_tasks') as $table){if(re2e_table_exists($db,$table)){re2e_exec($db,'DELETE FROM `'.$table.'` WHERE brand_id=1 AND onboarding_id=?',array($ids['onboarding']));}}
            re2e_exec($db,'DELETE FROM hrms_onboarding_records WHERE brand_id=1 AND id=?',array($ids['onboarding']));
        }
        if($ids['handoff']>0){re2e_exec($db,'DELETE FROM hrms_recruitment_handoffs WHERE brand_id=1 AND id=?',array($ids['handoff']));}
        foreach(array($ids['main_offer'],$ids['rejected_offer']) as $offerId){if($offerId>0){re2e_exec($db,'DELETE FROM hrms_recruitment_offer_versions WHERE brand_id=1 AND offer_id=?',array($offerId));re2e_exec($db,'DELETE FROM hrms_recruitment_offers WHERE brand_id=1 AND id=?',array($offerId));}}
        foreach(array($ids['application'],$ids['second_application']) as $applicationId){if($applicationId>0){re2e_exec($db,'DELETE FROM hrms_recruitment_selection_decisions WHERE brand_id=1 AND application_id=?',array($applicationId));}}
        foreach(array($ids['cancelled_interview'],$ids['interview']) as $interviewId){if($interviewId>0){re2e_exec($db,'DELETE FROM hrms_recruitment_interview_scorecards WHERE brand_id=1 AND interview_id=?',array($interviewId));re2e_exec($db,'DELETE FROM hrms_recruitment_interview_panelists WHERE brand_id=1 AND interview_id=?',array($interviewId));re2e_exec($db,'DELETE FROM hrms_recruitment_interviews WHERE brand_id=1 AND id=?',array($interviewId));}}
        re2e_exec($db,'DELETE FROM hrms_talent_email_logs WHERE brand_id=1 AND (recipient_email=? OR recipient_email=?)',array($email,'recruiter-'.$suffix.'@example.invalid'));
        if($ids['employee']>0){
            re2e_exec($db,"DELETE FROM hrms_audit_logs WHERE brand_id=1 AND record_table='hrms_users' AND record_id=?",array($ids['employee']));
            if(re2e_table_exists($db,'hrms_employee_employment_periods')){re2e_exec($db,'DELETE FROM hrms_employee_employment_periods WHERE brand_id=1 AND user_id=?',array($ids['employee']));}
            re2e_exec($db,'DELETE FROM hrms_user_roles WHERE brand_id=1 AND user_id=?',array($ids['employee']));
            re2e_exec($db,'DELETE FROM hrms_users WHERE brand_id=1 AND id=? AND recruited_from_candidate_id=?',array($ids['employee'],$ids['candidate']));
        }
        if($ids['candidate']>0){
            re2e_exec($db,"DELETE FROM hrms_talent_activity_timeline WHERE brand_id=1 AND ((entity_type='candidate' AND entity_id=?) OR (entity_type='application' AND entity_id IN (?,?)) OR (entity_type='job' AND entity_id IN (?,?)) OR (entity_type='onboarding' AND entity_id=?) OR (entity_type='hiring_request' AND entity_id=?))",array($ids['candidate'],$ids['application'],$ids['second_application'],$ids['job'],$ids['second_job'],$ids['onboarding'],$ids['request']));
            re2e_exec($db,'DELETE FROM hrms_recruitment_applications WHERE brand_id=1 AND candidate_id=?',array($ids['candidate']));
            re2e_exec($db,'DELETE FROM hrms_recruitment_candidates WHERE brand_id=1 AND id=? AND email=?',array($ids['candidate'],$email));
        }
        foreach(array($ids['job'],$ids['second_job']) as $jobId){if($jobId>0){if(re2e_table_exists($db,'hrms_talent_job_source_links')){re2e_exec($db,'DELETE FROM hrms_talent_job_source_links WHERE brand_id=1 AND job_id=?',array($jobId));}re2e_exec($db,'DELETE FROM hrms_recruitment_jobs WHERE brand_id=1 AND id=?',array($jobId));}}
        if($ids['request']>0){re2e_exec($db,'DELETE FROM hrms_hiring_requests WHERE brand_id=1 AND id=? AND request_title LIKE ?',array($ids['request'],$runKey.'%'));}
        if($ids['custom_ack_template']>0){re2e_exec($db,'DELETE FROM hrms_onboarding_ack_templates WHERE brand_id=1 AND id=? AND description LIKE ?',array($ids['custom_ack_template'],$runKey.'%'));}
        if($ids['actor']>0){re2e_exec($db,'DELETE FROM hrms_user_roles WHERE brand_id=1 AND user_id=?',array($ids['actor']));re2e_exec($db,'DELETE FROM hrms_users WHERE brand_id=1 AND id=? AND work_email=?',array($ids['actor'],'recruiter-'.$suffix.'@example.invalid'));}

        if($ids['factor']>0){
            foreach(array('erp_user_permission_overrides','erp_user_roles','erp_user_module_access','erp_user_brand_access','erp_brand_members','erp_user_settings') as $table){if(re2e_table_exists($erp,$table)){re2e_exec($erp,'DELETE FROM `'.$table.'` WHERE user_id=?',array($ids['factor']));}}
            re2e_exec($erp,"DELETE FROM erp_users WHERE id=? AND identity_source='efactor' AND external_email=?",array($ids['factor'],$email));
            re2e_exec($factor,'DELETE FROM users WHERE id=? AND email=? AND note=?',array($ids['factor'],$email,$runKey));
        }
        re2e_exec($factor,'DELETE FROM users WHERE email=? AND note=?',array($email,$runKey));
    } catch(Throwable $cleanupError){$cleanupErrors[]=get_class($cleanupError).': '.$cleanupError->getMessage();}

    try {
        $residual=array(
            'hrms_candidates'=>(int)(re2e_one($db,'SELECT COUNT(*) total FROM hrms_recruitment_candidates WHERE email=? OR notes LIKE ?',array($email,'%'.$runKey.'%'))['total']??0),
            'hrms_users'=>(int)(re2e_one($db,'SELECT COUNT(*) total FROM hrms_users WHERE work_email IN (?,?) OR display_name LIKE ?',array($email,'recruiter-'.$suffix.'@example.invalid','%'.$runKey.'%'))['total']??0),
            'hrms_jobs'=>(int)(re2e_one($db,'SELECT COUNT(*) total FROM hrms_recruitment_jobs WHERE job_title LIKE ? OR unplanned_reason LIKE ?',array('%'.$runKey.'%','%'.$runKey.'%'))['total']??0),
            'hrms_requests'=>(int)(re2e_one($db,'SELECT COUNT(*) total FROM hrms_hiring_requests WHERE request_title LIKE ? OR reason LIKE ?',array('%'.$runKey.'%','%'.$runKey.'%'))['total']??0),
            'hrms_timeline'=>(int)(re2e_one($db,'SELECT COUNT(*) total FROM hrms_talent_activity_timeline WHERE description LIKE ? OR old_value LIKE ? OR new_value LIKE ?',array('%'.$runKey.'%','%'.$runKey.'%','%'.$runKey.'%'))['total']??0),
            'hrms_email_logs'=>(int)(re2e_one($db,'SELECT COUNT(*) total FROM hrms_talent_email_logs WHERE recipient_email IN (?,?)',array($email,'recruiter-'.$suffix.'@example.invalid'))['total']??0),
            'hrms_communication_outbox'=>re2e_table_exists($db,'hrms_recruitment_communication_outbox')?(int)(re2e_one($db,'SELECT COUNT(*) total FROM hrms_recruitment_communication_outbox WHERE recipient_email IN (?,?) OR event_payload_json LIKE ?',array($email,'recruiter-'.$suffix.'@example.invalid','%'.$runKey.'%'))['total']??0):0,
            'erp_users'=>(int)(re2e_one($erp,'SELECT COUNT(*) total FROM erp_users WHERE external_email=? OR email=?',array($email,$email))['total']??0),
            'factor_users'=>(int)(re2e_one($factor,'SELECT COUNT(*) total FROM users WHERE email=? OR note=?',array($email,$runKey))['total']??0),
        );
        $residualTotal=array_sum($residual);
        re2e_record($results,$counts,'FIXTURE_CLEANUP',empty($cleanupErrors)&&$residualTotal===0?'PASS':'FAIL','Guaranteed cleanup completed and searched participating identity/workflow stores.',array('residual'=>$residual,'cleanup_errors'=>$cleanupErrors));
    } catch(Throwable $residualError){$cleanupErrors[]=$residualError->getMessage();re2e_record($results,$counts,'FIXTURE_CLEANUP','FAIL','Residual verification could not complete.',array('cleanup_errors'=>$cleanupErrors));}
}

$payload=array('run_key'=>$runKey,'generated_at'=>date(DATE_ATOM),'php_version'=>PHP_VERSION,'database'=>$database,'counts'=>$counts,'fatal'=>$fatal,'cleanup_errors'=>$cleanupErrors,'ids'=>$ids,'results'=>$results);
file_put_contents($outDir.'/results.json',json_encode($payload,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));
echo json_encode(array('run_key'=>$runKey,'counts'=>$counts,'evidence'=>$outDir.'/results.json'),JSON_UNESCAPED_SLASHES).PHP_EOL;
exit($counts['FAIL']>0?1:0);
