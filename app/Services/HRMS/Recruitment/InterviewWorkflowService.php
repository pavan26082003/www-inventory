<?php

namespace App\Services\HRMS\Recruitment;

use App\Models\HRMS\Recruitment\InterviewModel;
use App\Models\HRMS\Recruitment\RecruitmentBaseModel;

/** Structured interview workflow. */
class InterviewWorkflowService extends RecruitmentBaseModel
{
    private $interviews;
    public function __construct(){parent::__construct();$this->interviews=new InterviewModel($this->db);}
    public function schedule($brandId,int $actorUserId,array $payload): array
    {
        $this->requireInterviewSchema();
        $payload=$this->normalizeSchedulePayload($payload);
        $applicationId=(int)($payload['application_id'] ?? 0);$app=$this->interviews->application($brandId,$applicationId);if(empty($app)){throw new \InvalidArgumentException('Select a valid candidate application.');}
        $stage=(string)($app['application_status'] ?? '');
        if(!in_array($stage,array('shortlisted','interview_scheduled','interview_completed'),true)){throw new \InvalidArgumentException('Shortlist the candidate before scheduling an interview.');}
        $panel=$this->panelIds($payload);
        $this->validateSchedule($brandId,$app,$panel,$payload);
        $outbox=new RecruitmentCommunicationOutboxService($this->db);
        $this->beginTransaction();
        try{
        $this->lockSchedulingBrand($brandId);
        $this->assertNoScheduleConflict($brandId, (int)$app['candidate_id'], $panel, $payload);
        $row=$this->interviews->createInterview($brandId,$actorUserId,$app,$payload,$panel);
        $this->interviews->setApplicationStage($brandId,$applicationId,'interview_scheduled',$actorUserId);
        $this->createTimeline($brandId,'application',$applicationId,'interview.scheduled','Interview scheduled',(string)($row['round_name'] ?? 'Interview').' scheduled for '.(string)($row['interview_at'] ?? '').'.',$actorUserId);
        $version=$this->interviewVersion($row,'scheduled');
        $summaries=array($outbox->enqueueEvent($brandId,'interview_scheduled','interview',(int)$row['id'],$version,$this->interviewPayload($row),$actorUserId));
        $summaries=array_merge($summaries,$this->enqueueReminders($outbox,$brandId,$row,$actorUserId));
        $communication=$this->combineSummaries($summaries);
        $this->commitTransaction();
        }catch(\Throwable $e){$this->rollbackTransaction();throw $e;}
        $row['notification_summary']=$communication;
        $row['communication_delivery']=$this->dispatchAfterCommit($outbox,$communication);
        return $row;
    }
    public function reschedule($brandId,int $interviewId,int $actorUserId,array $payload): array
    {
        $this->requireInterviewSchema();
        $payload=$this->normalizeSchedulePayload($payload);
        $old=$this->interviews->getById($brandId,$interviewId);if(empty($old)){throw new \InvalidArgumentException('Interview was not found.');}if(!in_array((string)$old['status'],array('scheduled','rescheduled'),true)){throw new \InvalidArgumentException('Only pending interviews can be rescheduled.');}if($this->interviews->submittedScorecardCount($brandId,$interviewId)>0){throw new \InvalidArgumentException('This interview already has submitted scorecards and can no longer be rescheduled.');}
        $panel=$this->panelIds($payload);
        $this->validateSchedule($brandId,$old,$panel,$payload);
        $outbox=new RecruitmentCommunicationOutboxService($this->db);
        $this->beginTransaction();
        try{$this->lockSchedulingBrand($brandId);$this->assertNoScheduleConflict($brandId,(int)$old['candidate_id'],$panel,$payload,$interviewId);$payload['actor_user_id']=$actorUserId;$row=$this->interviews->reschedule($brandId,$interviewId,$payload,$panel);$this->createTimeline($brandId,'application',(int)$row['application_id'],'interview.rescheduled','Interview rescheduled',(string)$row['round_name'].' was rescheduled.',$actorUserId);
        $outbox->cancelPendingForEntityEvent($brandId,'interview',$interviewId,'interview_reminder','Cancelled because the interview was rescheduled.');
        $eventPayload=$this->interviewPayload($row);$eventPayload['previous_interview_schedule']=(string)($old['interview_at'] ?? '');
        $summaries=array($outbox->enqueueEvent($brandId,'interview_rescheduled','interview',$interviewId,$this->interviewVersion($row,'rescheduled'),$eventPayload,$actorUserId));
        $summaries=array_merge($summaries,$this->enqueueReminders($outbox,$brandId,$row,$actorUserId));
        $communication=$this->combineSummaries($summaries);$this->commitTransaction();}catch(\Throwable $e){$this->rollbackTransaction();throw $e;}
        $row['notification_summary']=$communication;$row['communication_delivery']=$this->dispatchAfterCommit($outbox,$communication);return $row;
    }
    public function cancel($brandId,int $interviewId,int $actorUserId,array $payload): array
    { $old=$this->interviews->getById($brandId,$interviewId);if(empty($old)){throw new \InvalidArgumentException('Interview was not found.');}if(in_array((string)$old['status'],array('completed','cancelled'),true)){throw new \InvalidArgumentException('Completed or cancelled interviews cannot be cancelled again.');}if($this->interviews->submittedScorecardCount($brandId,$interviewId)>0){throw new \InvalidArgumentException('This interview already has submitted scorecards and cannot be cancelled.');}$reason=trim((string)($payload['reason'] ?? $payload['cancel_reason'] ?? ''));if($reason===''){throw new \InvalidArgumentException('A cancellation reason is required.');}
      $outbox=new RecruitmentCommunicationOutboxService($this->db);$this->beginTransaction();try{$row=$this->interviews->cancel($brandId,$interviewId,$reason);$this->interviews->refreshApplicationInterviewStage($brandId,(int)$row['application_id'],$actorUserId);$this->createTimeline($brandId,'application',(int)$row['application_id'],'interview.cancelled','Interview cancelled',$reason,$actorUserId);$outbox->cancelPendingForEntityEvent($brandId,'interview',$interviewId,'interview_reminder','Cancelled because the interview was cancelled.');$communication=$outbox->enqueueEvent($brandId,'interview_cancelled','interview',$interviewId,$this->interviewVersion($row,'cancelled'),$this->interviewPayload($row),$actorUserId);$this->commitTransaction();}catch(\Throwable $e){$this->rollbackTransaction();throw $e;}$row['notification_summary']=$communication;$row['communication_delivery']=$this->dispatchAfterCommit($outbox,$communication);return $row; }
    /** An authorized HR manager can complete an interview without panel scorecards. */
    public function completeByHr($brandId,int $interviewId,int $actorUserId,array $payload): array
    {
        $summary=trim((string)($payload['feedback'] ?? $payload['summary'] ?? ''));
        $result=strtolower(trim((string)($payload['result'] ?? 'hold')));
        if ($summary==='' || mb_strlen($summary)>5000) { throw new \InvalidArgumentException('Enter an interview summary (maximum 5,000 characters).'); }
        if (!in_array($result,array('selected','rejected','hold','next_round'),true)) { throw new \InvalidArgumentException('Choose a valid interview outcome.'); }
        $this->beginTransaction();
        try {
            $row=$this->interviews->lockForCompletion($brandId,$interviewId);
            if (empty($row)) { throw new \InvalidArgumentException('Interview was not found.'); }
            if (!in_array((string)$row['status'],array('scheduled','rescheduled'),true)) {
                throw new \InvalidArgumentException('Only scheduled interviews can be completed by HR.');
            }
            $this->interviews->completeByHr($brandId,$interviewId,$summary,$result);
            $this->interviews->refreshApplicationInterviewStage($brandId,(int)$row['application_id'],$actorUserId);
            (new RecruitmentCommunicationOutboxService($this->db))->cancelPendingForEntityEvent(
                $brandId,'interview',$interviewId,'interview_reminder','Cancelled because HR completed the interview.');
            $this->createTimeline($brandId,'application',(int)$row['application_id'],
                'interview.hr_completed','Interview completed by HR',
                'Outcome: '.str_replace('_',' ',$result).'. The confidential HR summary is saved on the interview record.',$actorUserId);
            $this->commitTransaction();
        } catch (\Throwable $e) { $this->rollbackTransaction(); throw $e; }
        return $this->interviews->getById($brandId,$interviewId);
    }

    public function submitScorecard($brandId,int $interviewId,int $actorUserId,array $payload): array
    {
        $row=$this->interviews->getById($brandId,$interviewId);if(empty($row)){throw new \InvalidArgumentException('Interview was not found.');}if(!in_array((string)$row['status'],array('scheduled','rescheduled'),true)){throw new \InvalidArgumentException('Scorecards can only be submitted while the interview round is awaiting completion.');}
        $panelistId=$actorUserId;
        if(!$this->interviews->isPanelist($brandId,$interviewId,$panelistId)){throw new \InvalidArgumentException('Only the assigned interviewer can submit their own scorecard.');}
        $score=$this->interviews->saveScorecard($brandId,$interviewId,$panelistId,$payload);
        if($this->interviews->allScorecardsSubmitted($brandId,$interviewId)){$this->interviews->markCompleted($brandId,$interviewId);$this->interviews->refreshApplicationInterviewStage($brandId,(int)$row['application_id'],$actorUserId);}
        $this->createTimeline($brandId,'application',(int)$row['application_id'],'interview.scorecard_submitted','Interview scorecard submitted','Independent interviewer scorecard submitted for '.(string)$row['round_name'].'.',$actorUserId);
        return array('scorecard'=>$score,'interview'=>$this->interviews->getById($brandId,$interviewId));
    }

    public function retryNotification($brandId,int $interviewId,int $actorUserId,string $recipient): array
    {
        $row=$this->interviews->getById($brandId,$interviewId);
        if(empty($row)){throw new \InvalidArgumentException('Interview was not found.');}
        $recipient=strtolower(trim($recipient));
        if($recipient==='' || !filter_var($recipient,FILTER_VALIDATE_EMAIL)){
            throw new \InvalidArgumentException('Choose a valid failed notification recipient.');
        }
        $allowed=array();
        $candidateEmail=strtolower(trim((string)($row['candidate_email'] ?? '')));
        if($candidateEmail!==''){$allowed[$candidateEmail]=true;}
        foreach((array)($row['panelists'] ?? array()) as $panelist){
            $email=strtolower(trim((string)($panelist['work_email'] ?? '')));
            if($email!==''){$allowed[$email]=true;}
        }
        if(empty($allowed[$recipient])){
            throw new \InvalidArgumentException('The notification recipient does not belong to this interview.');
        }
        $outbox=new RecruitmentCommunicationOutboxService($this->db);
        $original=$outbox->latestForEntityRecipient($brandId,'interview',$interviewId,$recipient);
        if(empty($original)){throw new \InvalidArgumentException('No communication history was found for this interview recipient.');}
        $summary=$outbox->retry($brandId,(int)$original['id'],$actorUserId);
        $delivery=$this->dispatchAfterCommit($outbox,$summary);
        return array('notification_summary'=>$summary,'communication_delivery'=>$delivery,'interview'=>$this->interviews->getById($brandId,$interviewId));
    }

    private function validateSchedule($brandId,array $application,array $panel,array $payload): void
    {
        $timezone=trim((string)($payload['timezone'] ?? 'Asia/Kolkata'));
        if(!in_array($timezone,timezone_identifiers_list(),true)){
            throw new \InvalidArgumentException('Select a valid interview time zone.');
        }
        $start=trim((string)($payload['interview_at'] ?? ''));
        $end=trim((string)($payload['interview_end_at'] ?? ''));
        if($start==='' || $end===''){
            throw new \InvalidArgumentException('Interview start and end time are required.');
        }
        try{
            $zone=new \DateTimeZone($timezone);
            $startAt=new \DateTime($start,$zone);
            $endAt=new \DateTime($end,$zone);
        }catch(\Throwable $e){
            throw new \InvalidArgumentException('Select valid interview start and end times.');
        }
        if($endAt<=$startAt){throw new \InvalidArgumentException('Interview end time must be after its start time.');}
        if($startAt<=new \DateTime('now',$zone)){throw new \InvalidArgumentException('Interview start time must be in the future.');}
        $candidateEmail=trim((string)($application['candidate_email'] ?? ''));
        // Scheduling is independent of candidate email delivery; the outbox suppresses invalid recipients.
        $mode=(string)($payload['mode'] ?? 'online');
        $link=trim((string)($payload['meeting_link'] ?? ''));
        $location=trim((string)($payload['location'] ?? ''));
        if($mode==='online' && ($link==='' || !filter_var($link,FILTER_VALIDATE_URL) || !preg_match('#^https://#i',$link))){
            throw new \InvalidArgumentException('A valid HTTPS meeting link is required for an online interview.');
        }
        if($mode==='offline' && $location===''){
            throw new \InvalidArgumentException('Interview location is required for an offline interview.');
        }
        $users=$this->interviews->panelNotificationRecipients($brandId,$panel);
        if(count($users)!==count($panel)){
            throw new \InvalidArgumentException('One or more interview panel members are inactive or outside the current company.');
        }
        foreach($users as $user){
            if((string)($user['status'] ?? '')!=='active'){throw new \InvalidArgumentException('Every panel member must be active before scheduling.');}
            $email=trim((string)($user['work_email'] ?? ''));
            if($email==='' || !filter_var($email,FILTER_VALIDATE_EMAIL)){throw new \InvalidArgumentException('Every interview panel member must have a valid work email.');}
        }
    }


    /** Brand row lock serializes concurrent create/reschedule requests for the same interview calendar. */
    private function lockSchedulingBrand($brandId): void
    {
        $row = $this->fetchOne('SELECT id FROM ' . \App\Services\HRMS\Authorization\FactorSchema::name() . '.brands WHERE brand_id=? FOR UPDATE', array($brandId));
        if (empty($row)) {
            throw new \RuntimeException('Unable to lock the Recruitment scheduling calendar for the current company.');
        }
    }

    private function assertNoScheduleConflict($brandId, int $candidateId, array $panel, array $payload, int $excludeInterviewId = 0): void
    {
        $conflict = $this->interviews->findSchedulingConflict(
            $brandId, $candidateId, $panel,
            (string)$payload['interview_at'], (string)$payload['interview_end_at'],
            (string)$payload['timezone'], $excludeInterviewId
        );
        if (!empty($conflict)) {
            $who = ($conflict['type'] ?? '') === 'candidate' ? 'The candidate' : 'An assigned interviewer';
            throw new \InvalidArgumentException($who . ' already has an overlapping interview (round #'
                . (int)$conflict['interview_id'] . '). Choose a different schedule or panel member.');
        }
    }

    private function normalizeSchedulePayload(array $payload): array
    {
        $timezone=trim((string)($payload['timezone'] ?? 'Asia/Kolkata')) ?: 'Asia/Kolkata';
        $date=trim((string)($payload['interview_date'] ?? ''));
        $time=trim((string)($payload['start_time'] ?? ''));
        if(trim((string)($payload['interview_at'] ?? ''))==='' && $date!=='' && $time!==''){
            $payload['interview_at']=$date . ' ' . $time;
        }
        $duration=(int)($payload['duration_minutes'] ?? 0);
        if(trim((string)($payload['interview_end_at'] ?? ''))==='' && trim((string)($payload['interview_at'] ?? ''))!=='' && $duration>0){
            try{
                $zone=new \DateTimeZone($timezone);
                $end=new \DateTime((string)$payload['interview_at'],$zone);
                $end->modify('+' . max(15,min(240,$duration)) . ' minutes');
                $payload['interview_end_at']=$end->format('Y-m-d H:i:s');
            }catch(\Throwable $e){}
        }
        if((string)($payload['mode'] ?? '')==='phone' && trim((string)($payload['location'] ?? ''))==='' && !empty($payload['phone_instructions'])){
            $payload['location']=trim((string)$payload['phone_instructions']);
        }
        $payload['timezone']=$timezone;
        return $payload;
    }

    private function requireInterviewSchema(): void
    {
        if(!$this->hasColumn('hrms_recruitment_interviews','interview_end_at')
            || !$this->hasColumn('hrms_recruitment_interviews','timezone')){
            throw new \RuntimeException('Interview scheduling is unavailable until the reviewed Recruitment migration is applied.');
        }
    }
    private function panelIds(array $payload): array
    { $raw=$payload['panel_user_ids'] ?? $payload['interviewer_user_ids'] ?? array();if(!is_array($raw)){$raw=preg_split('/[,\s]+/',(string)$raw,-1,PREG_SPLIT_NO_EMPTY);}if(empty($raw)&&!empty($payload['interviewer_user_id'])){$raw=array($payload['interviewer_user_id']);}$out=array();foreach($raw as $v){$id=(int)$v;if($id>0)$out[$id]=true;}return array_keys($out); }

    private function interviewVersion(array $row,string $event): string{return $event.'|'.(string)($row['interview_at'] ?? '').'|'.(string)($row['interview_end_at'] ?? '').'|'.(string)($row['status'] ?? '');}
    private function interviewPayload(array $row): array{$row['scorecard_link']=function_exists('base_url')?base_url('hrms/admin#my-interviews'):'hrms/admin#my-interviews';return $row;}
    private function enqueueReminders(RecruitmentCommunicationOutboxService $outbox,$brandId,array $row,int $actorUserId): array{$interviewAt=trim((string)($row['interview_at'] ?? ''));if($interviewAt===''){return array();}$zone=trim((string)($row['timezone'] ?? 'Asia/Kolkata')) ?: 'Asia/Kolkata';$out=array();foreach(array(1440=>'24h',60=>'1h') as $minutes=>$label){$payload=$this->interviewPayload($row);$payload['_scheduled_at']=InterviewScheduleClock::reminderScheduledAt($interviewAt,$zone,$minutes);$out[]=$outbox->enqueueEvent($brandId,'interview_reminder','interview',(int)$row['id'],$this->interviewVersion($row,'reminder').'|'.$label,$payload,$actorUserId);}return $out;}
    private function combineSummaries(array $summaries): array{$r=array('queued'=>0,'sent'=>0,'failed'=>0,'retrying'=>0,'skipped'=>0,'suppressed'=>0,'disabled'=>0,'duplicates'=>0,'outbox_ids'=>array(),'process_now_ids'=>array());foreach($summaries as $s){foreach(array('queued','sent','failed','retrying','skipped','suppressed','disabled','duplicates') as $k){$r[$k]+=(int)($s[$k] ?? 0);}$r['outbox_ids']=array_merge($r['outbox_ids'],(array)($s['outbox_ids'] ?? array()));$r['process_now_ids']=array_merge($r['process_now_ids'],(array)($s['process_now_ids'] ?? array()));}return $r;}
    private function dispatchAfterCommit(RecruitmentCommunicationOutboxService $outbox,array $summary): array{try{return $outbox->processOutboxIds((array)($summary['process_now_ids'] ?? array()));}catch(\Throwable $e){log_message('error','Post-commit interview communication dispatch failed: '.$e->getMessage());return array('processed'=>0,'error'=>'Communication remains queued for retry.');}}
}
