<?php

namespace App\Services\HRMS\Recruitment;

use App\Models\HRMS\Recruitment\ApplicationModel;
use App\Models\HRMS\Recruitment\CandidateModel;
use App\Models\HRMS\Recruitment\RecruitmentBaseModel;

/** Application-centric Recruitment workflow service. */
class CandidateApplicationService extends RecruitmentBaseModel
{
    /** @var CandidateModel */
    private $candidates;
    /** @var ApplicationModel */
    private $applications;
    /** @var CandidateDuplicateService */
    private $duplicates;
    /** @var RecruitmentReferralService */
    private $referrals;

    public function __construct()
    {
        parent::__construct();
        $this->candidates=new CandidateModel($this->db);
        $this->applications=new ApplicationModel($this->db);
        $this->duplicates=new CandidateDuplicateService();
        $this->referrals=new RecruitmentReferralService($this->db);
    }

    public function createApplication(int $brandId,int $actorUserId,array $payload,bool $allowDuplicateOverride=false): array
    {
        $jobId=(int)($payload['job_id'] ?? 0);
        if ($jobId<=0) { throw new \InvalidArgumentException('Select a Job Opening for the application.'); }
        $job=$this->applications->getJob($brandId,$jobId);
        if (empty($job)) { throw new \InvalidArgumentException('Job Opening was not found.'); }
        if ((string)($job['status'] ?? '') !== 'open') { throw new \InvalidArgumentException('New applications can only be added to an Open Job Opening.'); }

        $candidateId=(int)($payload['candidate_id'] ?? 0);
        $createdCandidate=false;
        $duplicateAudit=array();

        $this->db->begin_transaction();
        try {
        if ($candidateId<=0) {
            $inspection=$this->duplicates->inspect($brandId,$payload);
            $matches=$inspection['candidate_matches'] ?? array();
            $resolution=strtolower(trim((string)($payload['duplicate_resolution'] ?? '')));
            if (!empty($matches)) {
                if ($resolution==='use_existing') {
                    $candidateId=(int)($payload['existing_candidate_id'] ?? 0);
                    $valid=false;
                    foreach ($matches as $match) { if ((int)($match['id'] ?? 0)===$candidateId) { $valid=true; break; } }
                    if (!$valid) { throw new \InvalidArgumentException('Select a valid existing candidate from the duplicate matches.'); }
                } elseif ($resolution==='create_separate') {
                    if (!$allowDuplicateOverride) { throw new \InvalidArgumentException('You do not have permission to create a separate duplicate candidate profile.'); }
                    $reason=trim((string)($payload['duplicate_reason'] ?? ''));
                    if ($reason==='') { throw new \InvalidArgumentException('A reason is required to create a separate candidate profile.'); }
                    $payload['duplicate_of_candidate_id']=(int)($matches[0]['id'] ?? 0);
                    $payload['duplicate_resolution_note']=$reason;
                    $duplicateAudit=array('duplicate_of'=>(int)($matches[0]['id'] ?? 0),'reason'=>$reason);
                } else {
                    throw new \InvalidArgumentException('Possible duplicate candidate found. Choose Use Existing Candidate or Create Separate with an approved reason.');
                }
            }

            if ($candidateId<=0) {
                $former=$inspection['former_employee_match'] ?? array();
                $candidate=$this->candidates->createProfile($brandId,$actorUserId,$payload,is_array($former)?$former:array());
                $candidateId=(int)($candidate['id'] ?? 0);
                $createdCandidate=true;
                $this->createTimeline($brandId,'candidate',$candidateId,'candidate.created','Candidate profile created','Candidate profile created in Recruitment.',$actorUserId);
                if (!empty($former)) {
                    $this->createTimeline($brandId,'candidate',$candidateId,'candidate.former_employee_match','Former employee match detected','Recruitment detected a possible former employee match.',$actorUserId);
                }
                if (!empty($duplicateAudit)) {
                    $this->createTimeline($brandId,'candidate',$candidateId,'candidate.duplicate_override','Separate duplicate profile created','A separate candidate profile was created with an approved duplicate override reason.',$actorUserId);
                }
            }
        }

        $candidate=$this->candidates->getById($brandId,$candidateId);
        if (empty($candidate)) { throw new \InvalidArgumentException('Candidate profile was not found for this company.'); }
        $application=$this->applications->createApplication($brandId,$candidateId,$jobId,$payload);
        $applicationId=(int)($application['id'] ?? 0);
        $this->syncLegacyCandidateSummary($brandId,$candidateId,'applied');
        $this->createTimeline($brandId,'application',$applicationId,'application.created','Application created','Candidate applied for ' . (string)($application['job_title'] ?? 'a Job Opening') . '.',$actorUserId);
        $outbox=new RecruitmentCommunicationOutboxService($this->db);
        $communication=$outbox->enqueueEvent($brandId,'application_received','application',$applicationId,
            'created:' . (string)($application['created_at'] ?? $applicationId),
            array_merge($application,array('candidate_id'=>$candidateId,'candidate_email'=>$candidate['email'] ?? '','candidate_name'=>$candidate['display_name'] ?? 'Candidate')),
            $actorUserId);
        $result=array('candidate'=>$this->candidates->getById($brandId,$candidateId),'application'=>$application,'created_candidate'=>$createdCandidate,'communication_summary'=>$communication);
        $this->db->commit();
        $result['communication_delivery']=$this->deliverAfterCommit($outbox,$communication);
        return $result;
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /**
     * Convert a job-specific public candidate form submission into the canonical
     * Candidate + Application records. The submission itself is the Inbox intake
     * record until identity/duplicate resolution is completed.
     */
    public function convertPublicSubmission(int $brandId,int $submissionId,int $actorUserId,array $payload,bool $allowDuplicateOverride=false): array
    {
        $submission=$this->applications->getPublicSubmission($brandId,$submissionId);
        if (empty($submission)) { throw new \InvalidArgumentException('Candidate form submission was not found.'); }
        $formType=(string)($submission['form_type'] ?? $submission['link_form_type'] ?? '');
        if ($formType!=='candidate_application') { throw new \InvalidArgumentException('Only candidate application submissions can enter Candidate Pipeline.'); }
        if ((string)($submission['status'] ?? '')==='rejected' || (string)($submission['conversion_status'] ?? '')==='rejected') {
            throw new \InvalidArgumentException('Rejected submissions cannot be converted into applications.');
        }
        $answers=json_decode((string)($submission['submission_json'] ?? ''),true);
        if (!is_array($answers)) { $answers=array(); }
        if ((string)($submission['status'] ?? '')==='converted' || (string)($submission['conversion_status'] ?? '')==='converted') {
            $applicationId=(int)($answers['_converted_application_id'] ?? 0);
            $candidateId=(int)($answers['_converted_candidate_id'] ?? 0);
            $resolvedJobId=(int)($submission['resolved_job_id'] ?? ($answers['job_id'] ?? 0));
            $application=$applicationId>0?$this->applications->getById($brandId,$applicationId):array();
            if(empty($application) && $candidateId>0 && $resolvedJobId>0){$application=$this->applications->getForCandidateJob($brandId,$candidateId,$resolvedJobId);}
            return array(
                'already_converted'=>true,
                'submission_id'=>$submissionId,
                'candidate'=>$candidateId>0?$this->candidates->getById($brandId,$candidateId):array(),
                'application'=>$application,
            );
        }

        $jobId=(int)($submission['resolved_job_id'] ?? ($answers['job_id'] ?? 0));
        if ($jobId<=0) { throw new \InvalidArgumentException('This submission is not linked to a Job Opening. Link it to a job before creating an application.'); }
        $job=$this->applications->getJob($brandId,$jobId);
        if (empty($job)) { throw new \InvalidArgumentException('The linked Job Opening was not found.'); }

        $candidatePayload=$this->publicSubmissionCandidatePayload($submission,$answers);
        $inspection=$this->duplicates->inspect($brandId,$candidatePayload);
        $matches=is_array($inspection['candidate_matches'] ?? null)?$inspection['candidate_matches']:array();
        $resolution=strtolower(trim((string)($payload['duplicate_resolution'] ?? '')));
        $candidateId=(int)($payload['existing_candidate_id'] ?? 0);
        $createdCandidate=false;

        // A single exact identity match is safely reused by default. Ambiguous matches
        // require an explicit recruiter decision; no duplicate profile is created silently.
        if (!empty($matches)) {
            if ($resolution==='use_existing' || ($resolution==='' && count($matches)===1)) {
                if ($candidateId<=0 && count($matches)===1) { $candidateId=(int)($matches[0]['id'] ?? 0); }
                $valid=false;
                foreach($matches as $match){ if((int)($match['id'] ?? 0)===$candidateId){$valid=true;break;} }
                if (!$valid) { throw new \InvalidArgumentException('Select a valid existing candidate from the duplicate matches.'); }
            } elseif ($resolution==='create_separate') {
                if (!$allowDuplicateOverride) { throw new \InvalidArgumentException('You do not have permission to create a separate duplicate candidate profile.'); }
                $reason=trim((string)($payload['duplicate_reason'] ?? ''));
                if ($reason==='') { throw new \InvalidArgumentException('A duplicate override reason is required.'); }
                $candidatePayload['duplicate_of_candidate_id']=(int)($matches[0]['id'] ?? 0);
                $candidatePayload['duplicate_resolution_note']=$reason;
                $candidateId=0;
            } else {
                throw new \InvalidArgumentException('Multiple candidate matches were found. Choose the existing candidate or use an approved duplicate override.');
            }
        }

        $this->db->begin_transaction();
        try {
            if ($candidateId<=0) {
                $former=is_array($inspection['former_employee_match'] ?? null)?$inspection['former_employee_match']:array();
                $candidate=$this->candidates->createProfile($brandId,$actorUserId,$candidatePayload,$former);
                $candidateId=(int)($candidate['id'] ?? 0);
                $createdCandidate=true;
                $this->createTimeline($brandId,'candidate',$candidateId,'candidate.created','Candidate profile created','Candidate profile created from a submitted Recruitment application form.',$actorUserId);
                if (!empty($former)) {
                    $this->createTimeline($brandId,'candidate',$candidateId,'candidate.former_employee_match','Former employee match detected','Recruitment detected a possible former employee match during application intake.',$actorUserId);
                }
                if (!empty($candidatePayload['duplicate_of_candidate_id'])) {
                    $this->createTimeline($brandId,'candidate',$candidateId,'candidate.duplicate_override','Separate duplicate profile created','A separate candidate profile was created from a public submission with an approved duplicate override reason.',$actorUserId);
                }
            }
            $candidate=$this->candidates->getById($brandId,$candidateId);
            if (empty($candidate)) { throw new \InvalidArgumentException('Candidate profile was not found for this company.'); }

            $resumeDocumentId=$this->ensurePublicSubmissionResume($brandId,$candidateId,$actorUserId,$answers);
            if ($resumeDocumentId>0) {
                $candidatePayload['resume_document_id']=$resumeDocumentId;
                $this->updateRows('hrms_recruitment_candidates',array('resume_document_id'=>$resumeDocumentId,'updated_at'=>$this->now()),array('id'=>$candidateId,'brand_id'=>$brandId));
            }

            $application=$this->applications->getForCandidateJob($brandId,$candidateId,$jobId);
            $existingApplication=!empty($application);
            if (!$existingApplication) {
                $hasReferral=!empty($answers['_referral']) && is_array($answers['_referral']);
                $applicationPayload=array_merge($candidatePayload,array(
                    'source'=>$hasReferral?'referral':'public_form',
                    'source_channel'=>$hasReferral?'employee_referral':($submission['source_channel'] ?? ($answers['_source']['source_channel'] ?? 'public_form')),
                    'source_link_id'=>$submission['source_link_id'] ?? ($answers['_source']['source_link_id'] ?? null),
                    'source_campaign'=>$hasReferral?'employee_referral':($submission['source_campaign'] ?? ($answers['_source']['source_campaign'] ?? null)),
                    'resume_document_id'=>$resumeDocumentId>0?$resumeDocumentId:null,
                ));
                // Existing submitted applications are preserved even if the job was closed
                // after the candidate applied; only new manual intake requires an Open job.
                $application=$this->applications->createApplication($brandId,$candidateId,$jobId,$applicationPayload);
                $this->createTimeline($brandId,'application',(int)$application['id'],'application.created','Application received','Application entered Recruitment through a public candidate form and is awaiting Inbox review.',$actorUserId);
            } elseif ($resumeDocumentId>0 && $this->hasColumn('hrms_recruitment_applications','resume_document_id')) {
                $this->updateRows('hrms_recruitment_applications',array('resume_document_id'=>$resumeDocumentId,'updated_at'=>$this->now()),array('id'=>(int)$application['id'],'brand_id'=>$brandId));
                $application=$this->applications->getById($brandId,(int)$application['id']);
            }

            $this->syncLegacyCandidateSummary($brandId,$candidateId,(string)($application['application_status'] ?? 'applied'));
            $answers['_converted_candidate_id']=$candidateId;
            $answers['_converted_application_id']=(int)($application['id'] ?? 0);
            $update=array(
                'status'=>'converted',
                'reviewed_by_user_id'=>$actorUserId>0?$actorUserId:null,
                'reviewed_at'=>$this->now(),
                'review_note'=>$existingApplication?'Linked to existing candidate application.':'Converted into Candidate Pipeline application.',
                'submission_json'=>json_encode($answers),
                'updated_at'=>$this->now(),
            );
            if ($this->hasColumn('hrms_public_form_submissions','conversion_status')) { $update['conversion_status']='converted'; }
            if ($this->hasColumn('hrms_public_form_submissions','converted_by_user_id')) { $update['converted_by_user_id']=$actorUserId>0?$actorUserId:null; }
            if ($this->hasColumn('hrms_public_form_submissions','converted_at')) { $update['converted_at']=$this->now(); }
            $this->updateRows('hrms_public_form_submissions',$update,array('id'=>$submissionId,'brand_id'=>$brandId));
            if (!empty($answers['_referral']) && is_array($answers['_referral'])) {
                $this->referrals->finalizeSubmissionAttribution($brandId,$submission,$candidateId,$application,$answers,$existingApplication,$actorUserId);
            }
            $this->createTimeline($brandId,'candidate',$candidateId,'public_form.application_intake','Public application processed','Public candidate submission #' . $submissionId . ' was linked to Candidate Pipeline application #' . (int)($application['id'] ?? 0) . '.',$actorUserId);

            $communication=array();
            $outbox=new RecruitmentCommunicationOutboxService($this->db);
            if(!$existingApplication){
                $communication=$outbox->enqueueEvent($brandId,'application_received','application',(int)$application['id'],
                    'created:' . (string)($application['created_at'] ?? $application['id']),
                    array_merge($application,array('candidate_id'=>$candidateId,'candidate_email'=>$candidate['email'] ?? '','candidate_name'=>$candidate['display_name'] ?? 'Candidate')),
                    $actorUserId);
            }
            $this->db->commit();
            $result=array(
                'already_converted'=>false,
                'submission_id'=>$submissionId,
                'created_candidate'=>$createdCandidate,
                'existing_application'=>$existingApplication,
                'candidate'=>$this->candidates->getById($brandId,$candidateId),
                'application'=>$this->applications->getById($brandId,(int)($application['id'] ?? 0)),
                'communication_summary'=>$communication,
            );
            $result['communication_delivery']=$this->deliverAfterCommit($outbox,$communication);
            return $result;
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function createCandidateOnly(int $brandId,int $actorUserId,array $payload,bool $allowDuplicateOverride=false): array
    {
        $inspection=$this->duplicates->inspect($brandId,$payload);
        $matches=is_array($inspection['candidate_matches'] ?? null)?$inspection['candidate_matches']:array();
        if (!empty($matches)) {
            $resolution=strtolower(trim((string)($payload['duplicate_resolution'] ?? '')));
            if ($resolution==='use_existing') {
                $candidateId=(int)($payload['existing_candidate_id'] ?? 0);
                foreach($matches as $match){if((int)($match['id'] ?? 0)===$candidateId){return $this->candidates->getById($brandId,$candidateId);}}
                throw new \InvalidArgumentException('Select a valid existing candidate profile.');
            }
            if ($resolution!=='create_separate') { throw new \InvalidArgumentException('Possible duplicate candidate found. Choose the existing profile or request a duplicate override.'); }
            if (!$allowDuplicateOverride) { throw new \InvalidArgumentException('You do not have permission to create a separate duplicate candidate profile.'); }
            $reason=trim((string)($payload['duplicate_reason'] ?? ''));
            if ($reason==='') { throw new \InvalidArgumentException('A duplicate override reason is required.'); }
            $payload['duplicate_of_candidate_id']=(int)($matches[0]['id'] ?? 0);
            $payload['duplicate_resolution_note']=$reason;
        }
        $candidate=$this->candidates->createProfile($brandId,$actorUserId,$payload,$inspection['former_employee_match'] ?? array());
        $this->createTimeline($brandId,'candidate',(int)$candidate['id'],'candidate.created','Candidate profile created','Candidate profile created in Recruitment.',$actorUserId);
        if (!empty($payload['duplicate_of_candidate_id'])) {
            $this->createTimeline($brandId,'candidate',(int)$candidate['id'],'candidate.duplicate_override','Separate duplicate profile created','A separate candidate profile was created with an approved duplicate override reason.',$actorUserId);
        }
        return $candidate;
    }

    public function moveStage(int $brandId,int $applicationId,string $toStage,int $actorUserId,array $payload,bool $canSkip=false): array
    {
        $app=$this->applications->getById($brandId,$applicationId);
        if (empty($app)) { throw new \InvalidArgumentException('Application was not found.'); }
        $from=(string)($app['application_status'] ?? 'applied');
        $toStage=strtolower(trim($toStage));
        $allowedStages=array('applied','screening','shortlisted','assessment','interview_scheduled','interview_completed','final_review','selected','on_hold','rejected','withdrawn');
        if (!in_array($toStage,$allowedStages,true)) { throw new \InvalidArgumentException('Invalid application stage.'); }
        if (in_array($from,array('rejected','withdrawn','offered','offer_accepted','onboarding','hired'),true)) { throw new \InvalidArgumentException('This application is in a terminal or downstream stage and cannot be moved from Candidate Pipeline.'); }
        if ($toStage==='rejected') { throw new \InvalidArgumentException('Use Reject Application so a disposition reason is recorded.'); }
        if ($toStage==='on_hold') { throw new \InvalidArgumentException('Use Put on Hold so a hold reason is recorded.'); }
        $configured=$this->workflowAllowsStage($app,$toStage);
        $isSkip=!$this->isDirectTransition($from,$toStage) || !$configured;
        $reason=trim((string)($payload['reason'] ?? $payload['skip_reason'] ?? $payload['override_reason'] ?? ''));
        $recoveryFlag=!empty($payload['workflow_recovery']) || !empty($payload['recovery_override']) || !empty($payload['stage_recovery']);
        $canSelectOverride=!empty($payload['allow_select_override']) && !empty($payload['can_select_override']);

        // Selected is owned by the Selection Decision action path. Direct stage jumps are blocked
        // unless the candidate is already at interview_completed/final_review, or an explicit
        // administrative recovery override is supplied.
        if ($toStage==='selected') {
            $readyForSelect=in_array($from,array('interview_completed','final_review'),true) && $this->isDirectTransition($from,'selected') && $configured;
            if (!$readyForSelect) {
                if (!$canSkip || !$canSelectOverride || !$recoveryFlag || $reason==='') {
                    throw new \InvalidArgumentException(
                        'Moving to Selected requires interview completion (or Decision Review). Use Select Candidate after scorecards, or provide administrative recovery (skip permission + decisions override + workflow_recovery=1 + reason).'
                    );
                }
                $isSkip=true;
            } elseif ($isSkip) {
                if (!$canSkip || !$recoveryFlag || $reason==='') {
                    throw new \InvalidArgumentException('This Selected move skips configured workflow steps. Skip Stage permission, workflow_recovery=1, and a business reason are required.');
                }
            }
        } elseif ($isSkip) {
            if (!$canSkip || !$recoveryFlag || $reason==='') {
                throw new \InvalidArgumentException('This move skips the configured hiring workflow. Skip Stage permission, an explicit workflow_recovery flag, and a business reason are required.');
            }
        }
        $outbox=new RecruitmentCommunicationOutboxService($this->db);
        $this->db->begin_transaction();
        try {
            $row=$this->applications->updateStage($brandId,$applicationId,$toStage,$actorUserId,array('disposition_reason'=>$reason !== '' ? $reason : ($payload['reason'] ?? null)));
            $this->syncLegacyCandidateSummary($brandId,(int)$row['candidate_id'],$toStage);
            $title='Application moved to ' . ucwords(str_replace('_',' ',$toStage));
            $desc='Stage changed from ' . ucwords(str_replace('_',' ',$from)) . ' to ' . ucwords(str_replace('_',' ',$toStage)) . '.';
            if ($isSkip) { $desc.=' Administrative recovery reason: ' . $reason; }
            $this->createTimeline($brandId,'application',$applicationId,$isSkip ? 'application.stage_recovery' : 'application.stage_changed',$title,$desc,$actorUserId);
            $version=(string)($row['stage_changed_at'] ?? $row['updated_at'] ?? $this->now()) . '|' . $from . '|' . $toStage;
            $eventPayload=array_merge($row,array('previous_stage'=>$from,'application_stage'=>$toStage));
            // Candidate communication is milestone-driven, not emitted for every internal pipeline move.
            // Shortlisted is the only pipeline stage transition that currently emails the candidate.
            $summaries=array();
            if($toStage==='shortlisted'){
                $summaries[]=$outbox->enqueueEvent($brandId,'shortlisted','application',$applicationId,$version,$eventPayload,$actorUserId);
            }
            $communication=$this->combineCommunicationSummaries($summaries);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        $row['communication_summary']=$communication;
        $row['communication_delivery']=$this->deliverAfterCommit($outbox,$communication);
        return $row;
    }

    public function reject(int $brandId,int $applicationId,int $actorUserId,array $payload): array
    {
        $reason=trim((string)($payload['reason'] ?? $payload['rejection_reason'] ?? ''));
        if ($reason==='') { throw new \InvalidArgumentException('Rejection reason is required.'); }
        $app=$this->applications->getById($brandId,$applicationId);
        if (empty($app)) { throw new \InvalidArgumentException('Application was not found.'); }
        $outbox=new RecruitmentCommunicationOutboxService($this->db);
        $this->db->begin_transaction();
        try {
        $row=$this->applications->reject($brandId,$applicationId,$reason,$actorUserId);
        $this->syncLegacyCandidateSummary($brandId,(int)$row['candidate_id'],'rejected');
        $this->createTimeline($brandId,'application',$applicationId,'application.rejected','Application rejected',$reason,$actorUserId);
        $version=(string)($row['stage_changed_at'] ?? $row['updated_at'] ?? $this->now()) . '|' . (string)($app['application_status'] ?? '') . '|rejected';
        $eventPayload=array_merge($row,array('previous_stage'=>$app['application_status'] ?? '','application_stage'=>'rejected','rejection_reason'=>$reason));
        $communication=$this->combineCommunicationSummaries(array(
            $outbox->enqueueEvent($brandId,'rejected','application',$applicationId,$version,$eventPayload,$actorUserId),
        ));
        $this->db->commit();
        } catch (\Throwable $e) {$this->db->rollback();throw $e;}
        $row['communication_summary']=$communication;
        $row['communication_delivery']=$this->deliverAfterCommit($outbox,$communication);
        return $row;
    }

    public function hold(int $brandId,int $applicationId,int $actorUserId,array $payload): array
    {
        $reason=trim((string)($payload['reason'] ?? $payload['hold_reason'] ?? ''));
        if ($reason==='') { throw new \InvalidArgumentException('Hold reason is required.'); }
        $row=$this->applications->hold($brandId,$applicationId,$reason,$actorUserId);
        $this->createTimeline($brandId,'application',$applicationId,'application.held','Application put on hold',$reason,$actorUserId);
        return $row;
    }

    private function combineCommunicationSummaries(array $summaries): array
    {
        $result=array('queued'=>0,'sent'=>0,'failed'=>0,'retrying'=>0,'skipped'=>0,'suppressed'=>0,'disabled'=>0,'duplicates'=>0,'outbox_ids'=>array(),'process_now_ids'=>array());
        foreach($summaries as $summary){
            if(!is_array($summary)){continue;}
            foreach(array('queued','sent','failed','retrying','skipped','suppressed','disabled','duplicates') as $key){$result[$key]+=(int)($summary[$key] ?? 0);}
            $result['outbox_ids']=array_merge($result['outbox_ids'],(array)($summary['outbox_ids'] ?? array()));
            $result['process_now_ids']=array_merge($result['process_now_ids'],(array)($summary['process_now_ids'] ?? array()));
        }
        $result['outbox_ids']=array_values(array_unique(array_map('intval',$result['outbox_ids'])));
        $result['process_now_ids']=array_values(array_unique(array_map('intval',$result['process_now_ids'])));
        return $result;
    }

    private function deliverAfterCommit(RecruitmentCommunicationOutboxService $outbox,array $summary): array
    {
        try{return $outbox->processOutboxIds((array)($summary['process_now_ids'] ?? array()));}
        catch(\Throwable $e){log_message('error','Post-commit Recruitment communication dispatch failed: '.$e->getMessage());return array('processed'=>0,'sent'=>0,'failed'=>0,'retrying'=>0,'error'=>'Communication remains queued for retry.');}
    }

    private function publicSubmissionCandidatePayload(array $submission,array $answers): array
    {
        $displayName=trim((string)($answers['full_name'] ?? $answers['name'] ?? $submission['submitted_name'] ?? ''));
        if ($displayName==='') {
            $displayName=trim((string)($answers['first_name'] ?? '') . ' ' . (string)($answers['last_name'] ?? ''));
        }
        $parts=preg_split('/\\s+/',trim($displayName),2);
        return array(
            'first_name'=>trim((string)($answers['first_name'] ?? ($parts[0] ?? ''))),
            'last_name'=>trim((string)($answers['last_name'] ?? ($parts[1] ?? ''))),
            'display_name'=>$displayName,
            'email'=>trim((string)($answers['email'] ?? $submission['submitted_email'] ?? '')),
            'mobile'=>trim((string)($answers['mobile'] ?? $answers['phone'] ?? $submission['submitted_mobile'] ?? '')),
            'city'=>$answers['city'] ?? '',
            'current_company'=>$answers['current_company'] ?? '',
            'current_designation'=>$answers['current_designation'] ?? '',
            'total_experience_years'=>$answers['total_experience_years'] ?? $answers['experience_years'] ?? null,
            'current_ctc'=>$answers['current_ctc'] ?? null,
            'expected_ctc'=>$answers['expected_ctc'] ?? null,
            'notice_period_days'=>$answers['notice_period_days'] ?? $answers['notice_period'] ?? null,
            'source'=>!empty($answers['_referral'])?'referral':'public_form',
            'source_channel'=>!empty($answers['_referral'])?'employee_referral':($submission['source_channel'] ?? ($answers['_source']['source_channel'] ?? 'public_form')),
            'source_link_id'=>$submission['source_link_id'] ?? ($answers['_source']['source_link_id'] ?? null),
            'source_campaign'=>!empty($answers['_referral'])?'employee_referral':($submission['source_campaign'] ?? ($answers['_source']['source_campaign'] ?? null)),
            'notes'=>'Received from public candidate application submission #' . (int)($submission['id'] ?? 0) . '.',
        );
    }

    private function ensurePublicSubmissionResume(int $brandId,int $candidateId,int $actorUserId,array $answers): int
    {
        if (!$this->tableExists('hrms_documents')) { return 0; }
        $files=is_array($answers['_files'] ?? null)?$answers['_files']:array();
        $resume=is_array($files['resume'] ?? null)?$files['resume']:array();
        if (empty($resume)) {
            foreach($files as $key=>$file){ if(is_array($file) && (stripos((string)$key,'resume')!==false || stripos((string)($file['original_name'] ?? ''),'resume')!==false)){ $resume=$file; break; } }
        }
        $path=trim((string)($resume['file_path'] ?? ''));
        if ($path==='') { return 0; }
        $existing=$this->fetchOne(
            "SELECT id FROM hrms_documents WHERE brand_id=? AND owner_type='candidate' AND owner_id=? AND document_type='resume' AND file_path=? AND status<>'deleted' LIMIT 1",
            array($brandId,$candidateId,$path)
        );
        if (!empty($existing)) { return (int)($existing['id'] ?? 0); }
        $fileName=trim((string)($resume['original_name'] ?? $resume['file_name'] ?? basename($path)));
        if ($fileName==='') { $fileName=basename($path); }
        return $this->insertRow('hrms_documents',array(
            'brand_id'=>$brandId,
            'owner_type'=>'candidate',
            'owner_id'=>$candidateId,
            'document_type'=>'resume',
            'file_name'=>$fileName,
            'file_path'=>$path,
            'mime_type'=>trim((string)($resume['mime_type'] ?? '')) ?: null,
            'size_bytes'=>isset($resume['size_bytes']) && is_numeric($resume['size_bytes'])?(int)$resume['size_bytes']:null,
            'status'=>'active',
            'uploaded_by_user_id'=>$actorUserId>0?$actorUserId:null,
            'created_at'=>$this->now(),
            'updated_at'=>$this->now(),
        ));
    }

    private function workflowAllowsStage(array $application,string $stage): bool
    {
        $raw=$application['hiring_intake_json'] ?? null;
        if ($raw===null || $raw==='') { return true; }
        $intake=is_array($raw)?$raw:json_decode((string)$raw,true);
        if (!is_array($intake) || empty($intake['stages'])) { return true; }
        $configured=array_map('strval',(array)$intake['stages']);
        $map=array(
            'screening'=>array('screening'),
            'assessment'=>array('assessment'),
            'interview_scheduled'=>array('functional_interview','hiring_manager_interview','hr_discussion'),
            'interview_completed'=>array('functional_interview','hiring_manager_interview','hr_discussion'),
            'final_review'=>array('final_decision'),
            'selected'=>array('final_decision'),
            'applied'=>array(),
            // Shortlisting is now a direct recruiter action. Legacy job stage configuration must not block it.
            'shortlisted'=>array(),
            'withdrawn'=>array(),
        );
        $needed=$map[$stage] ?? array();
        if (empty($needed)) { return true; }
        foreach ($needed as $key) { if (in_array($key,$configured,true)) { return true; } }
        return false;
    }

    private function isDirectTransition(string $from,string $to): bool
    {
        $map=array(
            // Normal recruiter workflow is action-driven: review -> shortlist -> schedule interview.
            // Legacy screening / assessment rows remain readable but are folded back into the same review action.
            'applied'=>array('shortlisted','withdrawn'),
            'screening'=>array('shortlisted','withdrawn'),
            'shortlisted'=>array('interview_scheduled','withdrawn'),
            'assessment'=>array('shortlisted','interview_scheduled','withdrawn'),
            'interview_scheduled'=>array('interview_completed','withdrawn'),
            'interview_completed'=>array('final_review','selected','withdrawn'),
            'final_review'=>array('selected','withdrawn'),
            'on_hold'=>array('shortlisted','withdrawn'),
            'selected'=>array(),
        );
        return in_array($to,$map[$from] ?? array(),true);
    }

    private function syncLegacyCandidateSummary(int $brandId,int $candidateId,string $applicationStage=''): void
    {
        // candidate_status is compatibility-only. Never let one application overwrite the
        // person's lifecycle when another application is still active.
        $rows=$this->fetchAll(
            "SELECT application_status FROM hrms_recruitment_applications WHERE brand_id=? AND candidate_id=? ORDER BY id DESC",
            array($brandId,$candidateId)
        );
        $rank=array(
            'hired'=>100,
            'onboarding'=>90,
            'offer_accepted'=>80,
            'offered'=>70,
            'selected'=>60,
            'final_review'=>55,
            'interview_completed'=>50,
            'interview_scheduled'=>45,
            'assessment'=>40,
            'shortlisted'=>35,
            'screening'=>30,
            'on_hold'=>25,
            'applied'=>20,
        );
        $bestStatus='new'; $bestRank=-1; $hasRejected=false; $hasWithdrawn=false;
        foreach($rows as $row){
            $s=(string)($row['application_status'] ?? '');
            if($s==='rejected'){$hasRejected=true;continue;}
            if($s==='withdrawn'){$hasWithdrawn=true;continue;}
            $r=$rank[$s] ?? -1;
            if($r>$bestRank){$bestRank=$r;$bestStatus=$s;}
        }
        if($bestRank<0){$bestStatus=$hasRejected?'rejected':($hasWithdrawn?'withdrawn':'new');}
        $map=array(
            'applied'=>'new','screening'=>'screening','on_hold'=>'screening','shortlisted'=>'shortlisted','assessment'=>'shortlisted',
            'interview_scheduled'=>'interview','interview_completed'=>'interview','final_review'=>'interview',
            'selected'=>'selected','offered'=>'offered','offer_accepted'=>'offer_accepted','onboarding'=>'onboarding','hired'=>'hired',
            'rejected'=>'rejected','withdrawn'=>'withdrawn'
        );
        $legacy=$map[$bestStatus] ?? 'new';
        $this->updateRows('hrms_recruitment_candidates',array('candidate_status'=>$legacy,'updated_at'=>$this->now()),array('id'=>$candidateId,'brand_id'=>$brandId));
    }
}
