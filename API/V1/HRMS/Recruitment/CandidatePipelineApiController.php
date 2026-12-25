<?php

namespace Api\V1\HRMS\Recruitment;

use App\Models\HRMS\Recruitment\ApplicationModel;
use App\Models\HRMS\Recruitment\CandidateModel;
use App\Services\HRMS\Recruitment\CandidateApplicationService;
use App\Services\HRMS\Recruitment\CandidateDuplicateService;
use App\Services\HRMS\Recruitment\RecruitmentPermissionResolver;
use App\Services\HRMS\Recruitment\RecruitmentCommunicationOutboxService;
use App\Services\HRMS\Recruitment\RecruitmentScopeResolver;
use App\Services\HRMS\Recruitment\CandidatePoolService;

/** Recruitment — Candidate Pipeline API. */
class CandidatePipelineApiController extends RecruitmentBaseApiController
{
    /** @var CandidateModel */
    private $candidates;
    /** @var ApplicationModel */
    private $applications;

    public function __construct()
    {
        parent::__construct();
        $this->candidates=new CandidateModel();
        $this->applications=new ApplicationModel();
    }

    public function summary()
    {
        $guard=$this->guardIntent('applications.view'); if($guard){return $guard;}
        return $this->safeJson(function(){
            $scope=$this->scopeMode();
            $counts=$this->applications->summary($this->getHrmsBrandId(),$scope,$this->getHrmsUserId());
            $pending=$this->applications->countPendingPublicSubmissions($this->getHrmsBrandId(),$scope,$this->getHrmsUserId());
            $counts['pending_public_submissions']=$pending;
            $counts['total']=(int)($counts['total'] ?? 0)+$pending;
            $counts['applied']=(int)($counts['applied'] ?? 0)+$pending;
            return array(
                'counts'=>$counts,
                'capabilities'=>$this->capabilities(),
                'scope_mode'=>$scope,
            );
        },'Candidate Pipeline summary loaded.');
    }

    public function lookups()
    {
        $guard=$this->guardIntent('applications.view'); if($guard){return $guard;}
        return $this->safeJson(function(){
            $scope=$this->scopeMode();
            return array(
                'jobs'=>$this->candidates->getOpenJobs($this->getHrmsBrandId(),$scope,$this->getHrmsUserId()),
                'capabilities'=>$this->capabilities(),
                'scope_mode'=>$scope,
                'stages'=>array('applied','shortlisted','interview_scheduled','interview_completed','selected','on_hold','rejected','withdrawn'),
            );
        },'Candidate Pipeline lookups loaded.');
    }

    public function inbox()
    {
        $guard=$this->guardIntent('applications.view'); if($guard){return $guard;}
        return $this->safeJson(function(){
            $scope=$this->scopeMode();
            return array('rows'=>$this->applications->listInbox($this->getHrmsBrandId(),$this->request->getGet(),$scope,$this->getHrmsUserId()),'scope_mode'=>$scope,'capabilities'=>$this->capabilities());
        },'Application Inbox loaded.');
    }

    public function applications()
    {
        $guard=$this->guardIntent('applications.view'); if($guard){return $guard;}
        return $this->safeJson(function(){
            $scope=$this->scopeMode();
            return array('rows'=>$this->applications->listApplications($this->getHrmsBrandId(),$this->request->getGet(),$scope,$this->getHrmsUserId(),false),'scope_mode'=>$scope,'capabilities'=>$this->capabilities());
        },'Applications loaded.');
    }

    public function candidates()
    {
        $guard=$this->guardIntent('candidates.view'); if($guard){return $guard;}
        return $this->safeJson(function(){
            $scope=$this->scopeMode();
            return array('rows'=>$this->candidates->listDirectory($this->getHrmsBrandId(),$this->request->getGet(),$scope,$this->getHrmsUserId()),'scope_mode'=>$scope,'capabilities'=>$this->capabilities());
        },'Candidate Directory loaded.');
    }

    public function candidateDetail()
    {
        $guard=$this->guardIntent('candidates.view'); if($guard){return $guard;}
        $candidateId=(int)($this->request->getGet('id') ?? $this->request->getGet('candidate_id') ?? 0);
        if($candidateId<=0){return $this->hrmsJsonError('Candidate ID is required.',422);}
        if(!$this->candidates->canAccessCandidate($this->getHrmsBrandId(),$candidateId,$this->scopeMode(),$this->getHrmsUserId())){return $this->hrmsJsonError('You do not have access to this candidate.',403);}
        return $this->safeJson(function() use($candidateId){
            $candidate=$this->candidates->getById($this->getHrmsBrandId(),$candidateId);
            if(empty($candidate)){throw new \InvalidArgumentException('Candidate was not found.');}
            return array(
                'candidate'=>$candidate,
                'applications'=>$this->candidates->getApplications($this->getHrmsBrandId(),$candidateId,$this->scopeMode(),$this->getHrmsUserId()),
                'resumes'=>$this->candidates->getResumeVersions($this->getHrmsBrandId(),$candidateId),
                'timeline'=>$this->candidates->getTimeline($this->getHrmsBrandId(),$candidateId,60,$this->scopeMode(),$this->getHrmsUserId()),
                'capabilities'=>$this->capabilities(),
            );
        },'Candidate detail loaded.');
    }

    /** Application-scoped candidate workspace. Never resolve by a global candidate ID alone. */
    public function workspace()
    {
        $guard=$this->guardIntent('applications.view'); if($guard){return $guard;}
        $applicationId=(int)($this->request->getGet('application_id') ?? 0);
        if($applicationId<=0){return $this->hrmsJsonError('Application ID is required.',422);}
        $brandId=$this->getHrmsBrandId();
        $scope=$this->scopeMode();
        $actor=$this->getHrmsUserId();
        if(!$this->applications->canAccessApplication($brandId,$applicationId,$scope,$actor)){
            return $this->hrmsJsonError('You do not have access to this application.',403);
        }
        return $this->safeJson(function()use($applicationId,$brandId,$scope,$actor){
            $application=$this->applications->getById($brandId,$applicationId);
            if(empty($application)){throw new \InvalidArgumentException('Application was not found.');}
            $candidateId=(int)($application['candidate_id'] ?? 0);
            return array(
                'application'=>$application,
                'candidate'=>$this->candidates->getById($brandId,$candidateId),
                'applications'=>$this->candidates->getApplications($brandId,$candidateId,$scope,$actor),
                'resumes'=>RecruitmentPermissionResolver::can($this->getHrmsPermissions(),'candidates.view')
                    ? $this->candidates->getResumeVersions($brandId,$candidateId) : array(),
                'timeline'=>$this->candidates->getTimeline($brandId,$candidateId,35,$scope,$actor),
                'capabilities'=>$this->capabilities(),
            );
        },'Candidate workspace loaded.');
    }

    public function downloadCandidateDocument($documentId = 0)
    {
        $guard=$this->guardIntent('candidates.view'); if($guard){return $guard;}
        $row=$this->candidates->getResumeDocument($this->getHrmsBrandId(),(int)$documentId);
        if(empty($row)){return $this->hrmsJsonError('Candidate document was not found.',404);}
        $candidateId=(int)($row['candidate_id'] ?? 0);
        if(!$this->candidates->canAccessCandidate($this->getHrmsBrandId(),$candidateId,$this->scopeMode(),$this->getHrmsUserId())){
            return $this->hrmsJsonError('You do not have access to this candidate document.',403);
        }
        return $this->streamRecruitmentFile($row);
    }

    public function downloadSubmissionFile($submissionId = 0)
    {
        $guard=$this->guardIntent('applications.view'); if($guard){return $guard;}
        $submissionId=(int)$submissionId;
        if(!$this->applications->canAccessPublicSubmission($this->getHrmsBrandId(),$submissionId,$this->scopeMode(),$this->getHrmsUserId())){
            return $this->hrmsJsonError('You do not have access to this application attachment.',403);
        }
        $submission=$this->applications->getPublicSubmission($this->getHrmsBrandId(),$submissionId);
        $answers=json_decode((string)($submission['submission_json'] ?? ''),true);
        $files=is_array($answers['_files'] ?? null)?$answers['_files']:array();
        $field=preg_replace('/[^a-z0-9_\-]+/i','',trim((string)($this->request->getGet('field') ?? 'resume')));
        $file=is_array($files[$field] ?? null)?$files[$field]:array();
        if(empty($file) && $field==='resume'){
            foreach($files as $key=>$candidateFile){
                if(is_array($candidateFile) && (stripos((string)$key,'resume')!==false || stripos((string)$key,'cv')!==false)){$file=$candidateFile;break;}
            }
        }
        if(empty($file)){return $this->hrmsJsonError('Application attachment was not found.',404);}
        return $this->streamRecruitmentFile(array(
            'file_path'=>(string)($file['file_path'] ?? ''),
            'file_name'=>(string)($file['original_name'] ?? $file['file_name'] ?? 'candidate-document'),
            'mime_type'=>(string)($file['mime_type'] ?? 'application/octet-stream'),
        ));
    }

    public function duplicateCheck()
    {
        $guard=$this->guardIntent('candidates.view'); if($guard){return $guard;}
        return $this->safeJson(function(){
            $result=(new CandidateDuplicateService())->inspect($this->getHrmsBrandId(),$this->request->getGet(),(int)($this->request->getGet('exclude_candidate_id') ?? 0));
            $scope=$this->scopeMode();
            $actor=$this->getHrmsUserId();
            $result['candidate_matches']=array_values(array_filter((array)($result['candidate_matches'] ?? array()),function($match) use($scope,$actor){
                return $this->candidates->canAccessCandidate($this->getHrmsBrandId(),(int)($match['id'] ?? 0),$scope,$actor);
            }));
            // Former-employee matching is still enforced server-side during intake, but
            // detailed employee identity is not exposed through a scoped duplicate lookup.
            if($scope!=='all'){$result['former_employee_match']=array();}
            return $result;
        },'Duplicate check completed.');
    }

    public function ingestPublicSubmission()
    {
        $guard=$this->guardIntent('applications.manage'); if($guard){return $guard;}
        $payload=$this->inputData();
        $submissionId=$this->payloadId($payload,array('submission_id','id'));
        if($submissionId<=0){return $this->hrmsJsonError('Submission ID is required.',422);}
        if(!$this->applications->canAccessPublicSubmission($this->getHrmsBrandId(),$submissionId,$this->scopeMode(),$this->getHrmsUserId())){
            return $this->hrmsJsonError('You do not have access to this application submission.',403);
        }
        $allowOverride=RecruitmentPermissionResolver::can($this->getHrmsPermissions(),'candidates.override_duplicate');
        return $this->safeJson(function() use($payload,$submissionId,$allowOverride){
            return (new CandidateApplicationService())->convertPublicSubmission($this->getHrmsBrandId(),$submissionId,$this->getHrmsUserId(),$payload,$allowOverride);
        },'Candidate application submission processed.');
    }

    public function createApplication()
    {
        $guard=$this->guardIntent('applications.manage'); if($guard){return $guard;}
        $payload=$this->inputData();
        $jobId=$this->payloadId($payload,array('job_id'));
        if($jobId<=0){return $this->hrmsJsonError('Select a Job Opening.',422);}
        if(!$this->applications->canAccessJob($this->getHrmsBrandId(),$jobId,$this->scopeMode(),$this->getHrmsUserId())){return $this->hrmsJsonError('You do not have access to this Job Opening.',403);}
        $allowOverride=RecruitmentPermissionResolver::can($this->getHrmsPermissions(),'candidates.override_duplicate');
        return $this->safeJson(function() use($payload,$allowOverride){
            return (new CandidateApplicationService())->createApplication($this->getHrmsBrandId(),$this->getHrmsUserId(),$payload,$allowOverride);
        },'Application created.');
    }

    public function moveApplicationStage()
    {
        $guard=$this->guardIntent('applications.manage'); if($guard){return $guard;}
        $payload=$this->inputData();
        $id=$this->payloadId($payload,array('application_id','id'));
        if(!$this->applications->canAccessApplication($this->getHrmsBrandId(),$id,$this->scopeMode(),$this->getHrmsUserId())){return $this->hrmsJsonError('You do not have access to this application.',403);}
        $stage=(string)($payload['application_status'] ?? $payload['stage'] ?? $payload['status'] ?? '');
        $canSkip=RecruitmentPermissionResolver::can($this->getHrmsPermissions(),'applications.skip_stage');
        $payload['can_select_override']=RecruitmentPermissionResolver::can($this->getHrmsPermissions(),'decisions.override') ? 1 : 0;
        return $this->safeJson(function() use($payload,$id,$stage,$canSkip){
            return array('row'=>(new CandidateApplicationService())->moveStage($this->getHrmsBrandId(),$id,$stage,$this->getHrmsUserId(),$payload,$canSkip));
        },'Application stage updated.');
    }

    public function rejectApplication()
    {
        $guard=$this->guardIntent('applications.manage'); if($guard){return $guard;}
        $payload=$this->inputData(); $id=$this->payloadId($payload,array('application_id','id'));
        if(!$this->applications->canAccessApplication($this->getHrmsBrandId(),$id,$this->scopeMode(),$this->getHrmsUserId())){return $this->hrmsJsonError('You do not have access to this application.',403);}
        return $this->safeJson(function() use($payload,$id){
            return array('row'=>(new CandidateApplicationService())->reject($this->getHrmsBrandId(),$id,$this->getHrmsUserId(),$payload));
        },'Application rejected.');
    }

    public function holdApplication()
    {
        $guard=$this->guardIntent('applications.manage'); if($guard){return $guard;}
        $payload=$this->inputData(); $id=$this->payloadId($payload,array('application_id','id'));
        if(!$this->applications->canAccessApplication($this->getHrmsBrandId(),$id,$this->scopeMode(),$this->getHrmsUserId())){return $this->hrmsJsonError('You do not have access to this application.',403);}
        return $this->safeJson(function() use($payload,$id){
            return array('row'=>(new CandidateApplicationService())->hold($this->getHrmsBrandId(),$id,$this->getHrmsUserId(),$payload));
        },'Application placed on hold.');
    }

    public function communicateApplication()
    {
        $payload=$this->inputData(); $retry=!empty($payload['retry']);
        $guard=$this->guardIntent($retry?'communications.retry':'applications.manage'); if($guard){return $guard;}
        $id=$this->payloadId($payload,array('application_id','id'));
        if(!$this->applications->canAccessApplication($this->getHrmsBrandId(),$id,$this->scopeMode(),$this->getHrmsUserId())){return $this->hrmsJsonError('You do not have access to this application.',403);}
        return $this->safeJson(function() use($payload,$id,$retry){
            $outbox=new RecruitmentCommunicationOutboxService();
            if($retry){
                $outboxId=(int)($payload['outbox_id'] ?? 0);
                if($outboxId<=0){$history=$outbox->historyForApplication($this->getHrmsBrandId(),$id);$outboxId=(int)($history[0]['id'] ?? 0);}
                $original=$outbox->get($this->getHrmsBrandId(),$outboxId);
                if(empty($original) || (int)($original['application_id'] ?? 0)!==$id){throw new \InvalidArgumentException('Communication attempt was not found for this application.');}
                $summary=$outbox->retry($this->getHrmsBrandId(),$outboxId,$this->getHrmsUserId());
            }else{
                $eventLabel=trim((string)($payload['event_type'] ?? 'Recruitment update'));
                $subject=trim((string)($payload['subject'] ?? 'Recruitment update - '.(string)($this->applications->getById($this->getHrmsBrandId(),$id)['job_title'] ?? 'Application')));
                $summary=$outbox->enqueueCustomApplicationMessage($this->getHrmsBrandId(),$id,$this->getHrmsUserId(),array('subject'=>$subject,'message'=>(string)($payload['message'] ?? $payload['note'] ?? $eventLabel)));
            }
            return array('communication_summary'=>$summary,'delivery'=>array('processed'=>0,'sent'=>0,'failed'=>0,'retrying'=>0,'queued'=>(int)($summary['queued'] ?? 0),'delivery_deferred'=>true));
        },$retry?'Candidate communication resend queued.':'Custom candidate message queued.');
    }

    public function communicationHistory()
    {
        $guard=$this->guardIntent('applications.view');if($guard){return $guard;}
        $id=(int)($this->request->getGet('application_id') ?? $this->request->getGet('id') ?? 0);
        if(!$this->applications->canAccessApplication($this->getHrmsBrandId(),$id,$this->scopeMode(),$this->getHrmsUserId())){return $this->hrmsJsonError('You do not have access to this application.',403);}
        return $this->safeJson(function()use($id){return array('rows'=>(new RecruitmentCommunicationOutboxService())->historyForApplication($this->getHrmsBrandId(),$id),'capabilities'=>$this->capabilities());},'Communication history loaded.');
    }

    public function retryCommunication()
    {
        $guard=$this->guardIntent('communications.retry');if($guard){return $guard;}
        $payload=$this->inputData();$id=$this->payloadId($payload,array('application_id'));$outboxId=$this->payloadId($payload,array('outbox_id','communication_id','id'));
        if(!$this->applications->canAccessApplication($this->getHrmsBrandId(),$id,$this->scopeMode(),$this->getHrmsUserId())){return $this->hrmsJsonError('You do not have access to this application.',403);}
        return $this->safeJson(function()use($id,$outboxId){$outbox=new RecruitmentCommunicationOutboxService();$original=$outbox->get($this->getHrmsBrandId(),$outboxId);if(empty($original)||(int)($original['application_id'] ?? 0)!==$id){throw new \InvalidArgumentException('Communication attempt was not found for this application.');}$summary=$outbox->retry($this->getHrmsBrandId(),$outboxId,$this->getHrmsUserId());return array('communication_summary'=>$summary,'delivery'=>array('processed'=>0,'sent'=>0,'failed'=>0,'retrying'=>0,'queued'=>(int)($summary['queued'] ?? 0),'delivery_deferred'=>true));},'Communication resend queued.');
    }

    public function customCommunication()
    {
        $guard=$this->guardIntent('applications.manage');if($guard){return $guard;}
        $payload=$this->inputData();$id=$this->payloadId($payload,array('application_id','id'));
        if(!$this->applications->canAccessApplication($this->getHrmsBrandId(),$id,$this->scopeMode(),$this->getHrmsUserId())){return $this->hrmsJsonError('You do not have access to this application.',403);}
        return $this->safeJson(function()use($id,$payload){$outbox=new RecruitmentCommunicationOutboxService();$summary=$outbox->enqueueCustomApplicationMessage($this->getHrmsBrandId(),$id,$this->getHrmsUserId(),$payload);return array('communication_summary'=>$summary,'delivery'=>array('processed'=>0,'sent'=>0,'failed'=>0,'retrying'=>0,'queued'=>(int)($summary['queued'] ?? 0),'delivery_deferred'=>true));},'Custom candidate message queued.');
    }

    public function updateCandidatePool()
    {
        $guard=$this->guardIntent('candidate_pool.manage'); if($guard){return $guard;}
        $payload=$this->inputData(); $candidateId=$this->payloadId($payload,array('candidate_id','id'));
        if(!$this->candidates->canAccessCandidate($this->getHrmsBrandId(),$candidateId,$this->scopeMode(),$this->getHrmsUserId())){return $this->hrmsJsonError('You do not have access to this candidate.',403);}
        return $this->safeJson(function() use($payload,$candidateId){
            return array('row'=>(new CandidatePoolService())->update($this->getHrmsBrandId(),$candidateId,$this->getHrmsUserId(),$payload));
        },'Candidate Pool classification updated.');
    }

    public function legacyConvertPublicFormSubmission()
    {
        $loginError=$this->requireHrmsAjaxLogin(); if($loginError){return $loginError;}
        $permissions=$this->getHrmsPermissions();
        $allowed=RecruitmentPermissionResolver::can($permissions,'applications.manage');
        if(!$allowed){return $this->hrmsJsonError('You do not have permission to convert candidate submissions.',403);}
        $payload=$this->inputData();
        $submissionId=$this->payloadId($payload,array('submission_id','id'));
        if($submissionId<=0){return $this->hrmsJsonError('Submission ID is required.',422);}
        $hasGlobalPublicFormManage=RecruitmentPermissionResolver::hasAny($permissions,array('recruitment.forms.manage','recruitment.manage'));
        if(!$hasGlobalPublicFormManage && !$this->applications->canAccessPublicSubmission($this->getHrmsBrandId(),$submissionId,$this->scopeMode(),$this->getHrmsUserId())){
            return $this->hrmsJsonError('You do not have access to this application submission.',403);
        }
        $allowOverride=RecruitmentPermissionResolver::can($permissions,'candidates.override_duplicate');
        return $this->safeJson(function() use($payload,$submissionId,$allowOverride){
            return (new CandidateApplicationService())->convertPublicSubmission($this->getHrmsBrandId(),$submissionId,$this->getHrmsUserId(),$payload,$allowOverride);
        },'Candidate application created from submitted form.');
    }

    /* Legacy compatibility aliases. No new Recruitment UI should call these. */
    public function legacyCreateCandidate()
    {
        $guard=$this->guardIntent('candidates.manage'); if($guard){return $guard;}
        $payload=$this->inputData();
        $allowOverride=RecruitmentPermissionResolver::can($this->getHrmsPermissions(),'candidates.override_duplicate');
        return $this->safeJson(function() use($payload,$allowOverride){
            $jobId=(int)($payload['job_id'] ?? 0);
            if($jobId>0){
                if(!$this->applications->canAccessJob($this->getHrmsBrandId(),$jobId,$this->scopeMode(),$this->getHrmsUserId())){throw new \InvalidArgumentException('You do not have access to this Job Opening.');}
                $result=(new CandidateApplicationService())->createApplication($this->getHrmsBrandId(),$this->getHrmsUserId(),$payload,$allowOverride);
                return array('row'=>$result['candidate'],'application'=>$result['application']);
            }
            if($this->scopeMode()!=='all'){throw new \InvalidArgumentException('A Job Opening is required when creating a candidate in assigned or department scope.');}
            return array('row'=>(new CandidateApplicationService())->createCandidateOnly($this->getHrmsBrandId(),$this->getHrmsUserId(),$payload,$allowOverride));
        },'Candidate created.');
    }

    public function legacyMoveCandidateStage()
    {
        $guard=$this->guardIntent('applications.manage'); if($guard){return $guard;}
        $payload=$this->inputData(); $candidateId=$this->payloadId($payload,array('candidate_id','id'));
        $app=$this->applications->getLatestForCandidate($this->getHrmsBrandId(),$candidateId);
        if(empty($app)){return $this->hrmsJsonError('Candidate does not have an application to move.',422);}
        if(!$this->applications->canAccessApplication($this->getHrmsBrandId(),(int)$app['id'],$this->scopeMode(),$this->getHrmsUserId())){return $this->hrmsJsonError('You do not have access to this application.',403);}
        $legacy=(string)($payload['candidate_status'] ?? $payload['status'] ?? '');
        $map=array('new'=>'applied','screening'=>'screening','shortlisted'=>'shortlisted','interview'=>'interview_scheduled','selected'=>'selected','withdrawn'=>'withdrawn');
        $stage=$map[$legacy] ?? $legacy;
        $canSkip=RecruitmentPermissionResolver::can($this->getHrmsPermissions(),'applications.skip_stage');
        $payload['can_select_override']=RecruitmentPermissionResolver::can($this->getHrmsPermissions(),'decisions.override') ? 1 : 0;
        return $this->safeJson(function() use($payload,$app,$stage,$canSkip){return array('row'=>(new CandidateApplicationService())->moveStage($this->getHrmsBrandId(),(int)$app['id'],$stage,$this->getHrmsUserId(),$payload,$canSkip));},'Candidate stage updated.');
    }

    public function legacyRejectCandidate()
    {
        $guard=$this->guardIntent('applications.manage'); if($guard){return $guard;}
        $payload=$this->inputData(); $candidateId=$this->payloadId($payload,array('candidate_id','id'));
        $app=$this->applications->getLatestForCandidate($this->getHrmsBrandId(),$candidateId);
        if(empty($app)){return $this->hrmsJsonError('Candidate does not have an application to reject.',422);}
        if(!$this->applications->canAccessApplication($this->getHrmsBrandId(),(int)$app['id'],$this->scopeMode(),$this->getHrmsUserId())){return $this->hrmsJsonError('You do not have access to this application.',403);}
        return $this->safeJson(function() use($payload,$app){return array('row'=>(new CandidateApplicationService())->reject($this->getHrmsBrandId(),(int)$app['id'],$this->getHrmsUserId(),$payload));},'Application rejected.');
    }

    private function streamRecruitmentFile(array $file)
    {
        try{
            $storage=new \App\Services\HRMS\Recruitment\RecruitmentDocumentStorage();
            $absolute=$storage->resolvePublicFormFile((string)($file['file_path'] ?? ''),$this->getHrmsBrandId());
            if($absolute==='' || !is_file($absolute)){return $this->hrmsJsonError('Candidate document was not found.',404);}
            $binary=$storage->readAuthorizedBytes($absolute);
            if($binary===''){return $this->hrmsJsonError('Candidate document was not found.',404);}
            $name=preg_replace('/[^A-Za-z0-9._-]+/','_',basename((string)($file['file_name'] ?? 'candidate-document')));
            return $this->response
                ->setStatusCode(200)
                ->setHeader('Content-Type',(string)($file['mime_type'] ?? 'application/octet-stream'))
                ->setHeader('Content-Disposition','inline; filename="'.$name.'"')
                ->setHeader('X-Content-Type-Options','nosniff')
                ->setHeader('Cache-Control','private, no-store')
                ->setBody($binary);
        }catch(\Throwable $e){
            log_message('error','Secure candidate document stream failed: '.$e->getMessage());
            return $this->hrmsJsonError('Candidate document was not found.',404);
        }
    }

    private function scopeMode(): string
    {
        return RecruitmentScopeResolver::candidateScopeMode($this->getHrmsPermissions());
    }

    private function capabilities(): array
    {
        $p=$this->getHrmsPermissions();
        return array(
            'can_view_candidates'=>RecruitmentPermissionResolver::can($p,'candidates.view'),
            'can_manage_candidates'=>RecruitmentPermissionResolver::can($p,'candidates.manage'),
            'can_view_applications'=>RecruitmentPermissionResolver::can($p,'applications.view'),
            'can_manage_applications'=>RecruitmentPermissionResolver::can($p,'applications.manage'),
            'can_manage_interviews'=>RecruitmentPermissionResolver::can($p,'interviews.manage'),
            'can_manage_decisions'=>RecruitmentPermissionResolver::can($p,'decisions.manage'),
            'can_manage_offers'=>RecruitmentPermissionResolver::can($p,'offers.manage'),
            'can_send_offers'=>RecruitmentPermissionResolver::can($p,'offers.send'),
            'can_start_onboarding'=>RecruitmentPermissionResolver::can($p,'onboarding.manage'),
            'can_skip_stage'=>RecruitmentPermissionResolver::can($p,'applications.skip_stage'),
            'can_manage_candidate_pool'=>RecruitmentPermissionResolver::can($p,'candidate_pool.manage'),
            'can_override_duplicate'=>RecruitmentPermissionResolver::can($p,'candidates.override_duplicate'),
            'can_send_communications'=>RecruitmentPermissionResolver::can($p,'applications.manage'),
            'can_retry_communications'=>RecruitmentPermissionResolver::can($p,'communications.retry'),
            'can_view_communications'=>RecruitmentPermissionResolver::can($p,'applications.view'),
            'can_view_pre_offer'=>RecruitmentPermissionResolver::can($p,'offers.view') || RecruitmentPermissionResolver::can($p,'offers.manage') || RecruitmentPermissionResolver::can($p,'decisions.manage'),
            'can_manage_pre_offer'=>RecruitmentPermissionResolver::can($p,'offers.manage'),
        );
    }
}
