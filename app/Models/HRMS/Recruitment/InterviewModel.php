<?php

namespace App\Models\HRMS\Recruitment;

use App\Services\HRMS\Recruitment\InterviewScheduleClock;

/** Structured interview, panel and scorecard persistence. */
class InterviewModel extends RecruitmentBaseModel
{
    public function listInterviews($brandId, array $filters, string $scopeMode, int $actorUserId): array
    {
        $limit=$this->safeLimit($filters['limit'] ?? 120,120,300);
        $q=$this->safeString($filters['q'] ?? '');
        $status=$this->safeString($filters['status'] ?? '');
        $jobId=(int)($filters['job_id'] ?? 0);
        $where='i.brand_id=?'; $params=array($brandId);
        if($status!=='' && $status!=='all'){ $where.=' AND i.status=?'; $params[]=$status; }
        if($jobId>0){ $where.=' AND i.job_id=?'; $params[]=$jobId; }
        if($q!==''){ $like='%'.$q.'%'; $where.=' AND (c.display_name LIKE ? OR c.email LIKE ? OR j.job_title LIKE ? OR i.round_name LIKE ?)'; array_push($params,$like,$like,$like,$like); }
        $where.=$this->scopeSql($scopeMode,$actorUserId,$params);
        $panelCount=$this->tableExists('hrms_recruitment_interview_panelists')?'(SELECT COUNT(*) FROM hrms_recruitment_interview_panelists p WHERE p.brand_id=i.brand_id AND p.interview_id=i.id AND p.status<>\'removed\')':'CASE WHEN i.interviewer_user_id IS NULL THEN 0 ELSE 1 END';
        $scoreCount=$this->tableExists('hrms_recruitment_interview_scorecards')?'(SELECT COUNT(*) FROM hrms_recruitment_interview_scorecards s WHERE s.brand_id=i.brand_id AND s.interview_id=i.id AND s.status=\'submitted\')':'CASE WHEN i.feedback IS NULL THEN 0 ELSE 1 END';
        $averageRating=$this->tableExists('hrms_recruitment_interview_scorecards')?'(SELECT ROUND(AVG(s.overall_rating),1) FROM hrms_recruitment_interview_scorecards s WHERE s.brand_id=i.brand_id AND s.interview_id=i.id AND s.status=\'submitted\')':'NULL';
        return $this->fetchAll(
            "SELECT i.*, a.application_status, c.display_name candidate_name,c.email candidate_email,c.mobile candidate_mobile,
                    j.job_title,j.job_code,d.department_name, rec.display_name recruiter_name,hm.display_name hiring_manager_name,
                    {$panelCount} panel_count, {$scoreCount} scorecard_count, {$averageRating} average_rating
             FROM hrms_recruitment_interviews i
             INNER JOIN hrms_recruitment_applications a ON a.id=i.application_id AND a.brand_id=i.brand_id
             INNER JOIN hrms_recruitment_candidates c ON c.id=i.candidate_id AND c.brand_id=i.brand_id
             INNER JOIN hrms_recruitment_jobs j ON j.id=i.job_id AND j.brand_id=i.brand_id
             LEFT JOIN hrms_departments d ON d.id=j.department_id AND d.brand_id=j.brand_id
             LEFT JOIN hrms_users rec ON rec.id=j.recruiter_user_id AND rec.brand_id=j.brand_id
             LEFT JOIN hrms_users hm ON hm.id=j.hiring_manager_user_id AND hm.brand_id=j.brand_id
             WHERE {$where}
             ORDER BY CASE WHEN i.status IN ('scheduled','rescheduled') THEN 0 ELSE 1 END, i.interview_at ASC, i.id DESC
             LIMIT {$limit}", $params);
    }

    public function getById($brandId,int $interviewId): array
    {
        if($interviewId<=0){return array();}
        $row=$this->fetchOne(
            "SELECT i.*,a.application_status,c.display_name candidate_name,c.email candidate_email,c.mobile candidate_mobile,
                    j.job_title,j.job_code,j.department_id,j.recruiter_user_id,j.hiring_manager_user_id,d.department_name
             FROM hrms_recruitment_interviews i
             INNER JOIN hrms_recruitment_applications a ON a.id=i.application_id AND a.brand_id=i.brand_id
             INNER JOIN hrms_recruitment_candidates c ON c.id=i.candidate_id AND c.brand_id=i.brand_id
             INNER JOIN hrms_recruitment_jobs j ON j.id=i.job_id AND j.brand_id=i.brand_id
             LEFT JOIN hrms_departments d ON d.id=j.department_id AND d.brand_id=j.brand_id
             WHERE i.brand_id=? AND i.id=? LIMIT 1",array($brandId,$interviewId));
        if(empty($row)){return array();}
        $row['panelists']=$this->getPanelists($brandId,$interviewId);
        $row['scorecards']=$this->getScorecards($brandId,$interviewId);
        $row['communication_attempts']=$this->communicationAttempts($brandId,$interviewId);
        return $row;
    }

    /** Check only a candidate and assigned panel's active interviews, converting each local time to an instant. */
    public function findSchedulingConflict(
        $brandId, int $candidateId, array $panelUserIds,
        string $start, string $end, string $timezone, int $excludeInterviewId = 0
    ): array {
        $ids = array_values(array_unique(array_filter(array_map('intval', $panelUserIds), function ($id) { return $id > 0; })));
        $startTs = InterviewScheduleClock::timestamp($start, $timezone);
        $endTs = InterviewScheduleClock::timestamp($end, $timezone);
        $params = array($brandId, $excludeInterviewId, $candidateId);
        $conditions = array('i.candidate_id=?');
        if (!empty($ids)) {
            $slots = implode(',', array_fill(0, count($ids), '?'));
            $conditions[] = 'i.interviewer_user_id IN (' . $slots . ')';
            $params = array_merge($params, $ids);
            if ($this->tableExists('hrms_recruitment_interview_panelists')) {
                $conditions[] = 'EXISTS (SELECT 1 FROM hrms_recruitment_interview_panelists p
                    WHERE p.brand_id=i.brand_id AND p.interview_id=i.id
                      AND p.status<>\'removed\' AND p.user_id IN (' . $slots . '))';
                $params = array_merge($params, $ids);
            }
        }
        $rows = $this->fetchAll(
            'SELECT i.id,i.candidate_id,i.interviewer_user_id,i.interview_at,i.interview_end_at,i.timezone
             FROM hrms_recruitment_interviews i
             WHERE i.brand_id=? AND i.id<>? AND i.status IN (\'scheduled\',\'rescheduled\')
               AND (' . implode(' OR ', $conditions) . ')',
            $params
        );
        foreach ($rows as $row) {
            try {
                $otherTimezone = trim((string)($row['timezone'] ?? '')) ?: 'Asia/Kolkata';
                $otherStart = InterviewScheduleClock::timestamp((string)$row['interview_at'], $otherTimezone);
                $otherEnd = !empty($row['interview_end_at'])
                    ? InterviewScheduleClock::timestamp((string)$row['interview_end_at'], $otherTimezone)
                    : $otherStart + 3600; // Legacy appointments without an end are presumed 60 minutes.
            } catch (\Throwable $e) {
                // A broken existing interview must be corrected before safely scheduling around it.
                throw new \RuntimeException('An existing interview has an invalid time zone or schedule (round #'
                    . (int)$row['id'] . '). Correct that interview first.');
            }
            if (!InterviewScheduleClock::overlaps($startTs, $endTs, $otherStart, $otherEnd)) {
                continue;
            }
            return array(
                'interview_id' => (int)$row['id'],
                'type' => (int)$row['candidate_id'] === $candidateId ? 'candidate' : 'interviewer',
            );
        }
        return array();
    }

    public function eligibleApplications($brandId,string $scopeMode,int $actorUserId,int $limit=160): array
    {
        $limit=$this->safeLimit($limit,160,300); $params=array($brandId);
        $where="a.brand_id=? AND a.application_status IN ('shortlisted','interview_scheduled','interview_completed')".$this->applicationScopeSql($scopeMode,$actorUserId,$params);
        return $this->fetchAll(
            "SELECT a.id application_id,a.application_status,a.candidate_id,a.job_id,c.display_name candidate_name,c.email candidate_email,
                    j.job_title,j.job_code,d.department_name
             FROM hrms_recruitment_applications a
             INNER JOIN hrms_recruitment_candidates c ON c.id=a.candidate_id AND c.brand_id=a.brand_id
             INNER JOIN hrms_recruitment_jobs j ON j.id=a.job_id AND j.brand_id=a.brand_id
             LEFT JOIN hrms_departments d ON d.id=j.department_id AND d.brand_id=j.brand_id
             WHERE {$where} ORDER BY a.updated_at DESC,a.id DESC LIMIT {$limit}",$params);
    }

    public function activeUsers($brandId,int $limit=300): array
    {
        $limit=$this->safeLimit($limit,300,500);
        return $this->fetchAll("SELECT u.id,u.display_name,u.employee_code,u.work_email,u.department_id,u.designation_id,\n                    d.department_name,g.designation_name\n             FROM hrms_users u\n             LEFT JOIN hrms_departments d ON d.id=u.department_id AND d.brand_id=u.brand_id\n             LEFT JOIN hrms_designations g ON g.id=u.designation_id AND g.brand_id=u.brand_id\n             WHERE u.brand_id=? AND u.status='active' ORDER BY u.display_name ASC LIMIT {$limit}",array($brandId));
    }

    public function createInterview($brandId,int $actorUserId,array $app,array $payload,array $panelUserIds): array
    {
        $round=trim((string)($payload['round_name'] ?? 'Interview')) ?: 'Interview';
        $at=$this->dateTimeOrNull($payload['interview_at'] ?? null);
        if($at===null){throw new \InvalidArgumentException('Select a valid interview date and time.');}
        $id=$this->insertRow('hrms_recruitment_interviews',array(
            'brand_id'=>$brandId,'application_id'=>(int)$app['id'],'candidate_id'=>(int)$app['candidate_id'],'job_id'=>(int)$app['job_id'],
            'round_name'=>$round,'round_order'=>$this->nextRoundOrder($brandId,(int)$app['id']),'interview_at'=>$at,
            'interview_end_at'=>$this->dateTimeOrNull($payload['interview_end_at'] ?? null),
            'timezone'=>trim((string)($payload['timezone'] ?? 'Asia/Calcutta')),
            'interviewer_user_id'=>!empty($panelUserIds)?(int)$panelUserIds[0]:null,
            'mode'=>$this->pickValue($payload['mode'] ?? 'online',array('phone','online','offline'),'online'),
            'meeting_link'=>$this->nullIfEmpty($payload['meeting_link'] ?? ''),'location'=>$this->nullIfEmpty($payload['location'] ?? ''),
            'scorecard_due_at'=>$this->dateTimeOrNull($payload['scorecard_due_at'] ?? null),'status'=>'scheduled','result'=>'pending',
            'created_by_user_id'=>$actorUserId>0?$actorUserId:null,'created_at'=>$this->now(),'updated_at'=>$this->now()
        ));
        if($id<=0){throw new \RuntimeException('Unable to schedule interview.');}
        $this->syncPanelists($brandId,$id,$panelUserIds,$actorUserId);
        return $this->getById($brandId,$id);
    }

    public function reschedule($brandId,int $interviewId,array $payload,array $panelUserIds): array
    {
        $existing=$this->getById($brandId,$interviewId); if(empty($existing)){throw new \InvalidArgumentException('Interview was not found.');}
        $at=$this->dateTimeOrNull($payload['interview_at'] ?? $existing['interview_at']); if($at===null){throw new \InvalidArgumentException('Select a valid interview date and time.');}
        $data=array('round_name'=>trim((string)($payload['round_name'] ?? $existing['round_name'])) ?: 'Interview','round_order'=>max(1,(int)($payload['round_order'] ?? $existing['round_order'] ?? 1)),
            'interview_at'=>$at,'mode'=>$this->pickValue($payload['mode'] ?? $existing['mode'],array('phone','online','offline'),'online'),
            'interview_end_at'=>$this->dateTimeOrNull($payload['interview_end_at'] ?? $existing['interview_end_at'] ?? null),
            'timezone'=>trim((string)($payload['timezone'] ?? $existing['timezone'] ?? 'Asia/Calcutta')),
            'meeting_link'=>$this->nullIfEmpty($payload['meeting_link'] ?? $existing['meeting_link'] ?? ''),'location'=>$this->nullIfEmpty($payload['location'] ?? $existing['location'] ?? ''),
            'scorecard_due_at'=>$this->dateTimeOrNull($payload['scorecard_due_at'] ?? $existing['scorecard_due_at'] ?? null),'status'=>'rescheduled','updated_at'=>$this->now());
        if(!$this->updateRows('hrms_recruitment_interviews',$data,array('brand_id'=>$brandId,'id'=>$interviewId))){throw new \RuntimeException('Unable to reschedule interview.');}
        $this->syncPanelists($brandId,$interviewId,$panelUserIds,(int)($payload['actor_user_id'] ?? 0));
        return $this->getById($brandId,$interviewId);
    }

    public function cancel($brandId,int $interviewId,string $reason): array
    {
        if(trim($reason)===''){throw new \InvalidArgumentException('Cancellation reason is required.');}
        if(!$this->updateRows('hrms_recruitment_interviews',array('status'=>'cancelled','cancel_reason'=>$reason,'updated_at'=>$this->now()),array('brand_id'=>$brandId,'id'=>$interviewId))){throw new \RuntimeException('Unable to cancel interview.');}
        return $this->getById($brandId,$interviewId);
    }

    public function saveScorecard($brandId,int $interviewId,int $panelistUserId,array $payload): array
    {
        if(!$this->tableExists('hrms_recruitment_interview_scorecards')){throw new \RuntimeException('Interview scorecard tables are not installed.');}
        $rating=$this->decimalOrNull($payload['overall_rating'] ?? null); if($rating===null || $rating<1 || $rating>5){throw new \InvalidArgumentException('Overall rating must be between 1 and 5.');}
        $recommend=$this->pickValue($payload['recommendation'] ?? 'hold',array('strong_yes','yes','hold','no','strong_no'),'hold');
        $existing=$this->fetchOne('SELECT id,status FROM hrms_recruitment_interview_scorecards WHERE brand_id=? AND interview_id=? AND panelist_user_id=? LIMIT 1',array($brandId,$interviewId,$panelistUserId));
        if(!empty($existing) && (string)($existing['status'] ?? '')==='submitted'){throw new \InvalidArgumentException('This scorecard has already been submitted and is locked.');}
        $data=array('overall_rating'=>$rating,'recommendation'=>$recommend,'strengths'=>$this->nullIfEmpty($payload['strengths'] ?? ''),'concerns'=>$this->nullIfEmpty($payload['concerns'] ?? ''),
            'comments'=>$this->nullIfEmpty($payload['comments'] ?? ''),'competency_scores_json'=>json_encode(is_array($payload['competency_scores'] ?? null)?$payload['competency_scores']:array()),'status'=>'submitted','submitted_at'=>$this->now(),'updated_at'=>$this->now());
        if(!empty($existing)){$this->updateRows('hrms_recruitment_interview_scorecards',$data,array('id'=>(int)$existing['id'],'brand_id'=>$brandId));$id=(int)$existing['id'];}
        else{$data['brand_id']=$brandId;$data['interview_id']=$interviewId;$data['panelist_user_id']=$panelistUserId;$data['created_at']=$this->now();$id=$this->insertRow('hrms_recruitment_interview_scorecards',$data);}
        $this->updateRows('hrms_recruitment_interview_panelists',array('status'=>'submitted','submitted_at'=>$this->now(),'updated_at'=>$this->now()),array('brand_id'=>$brandId,'interview_id'=>$interviewId,'user_id'=>$panelistUserId));
        return $this->fetchOne('SELECT * FROM hrms_recruitment_interview_scorecards WHERE brand_id=? AND id=? LIMIT 1',array($brandId,$id));
    }

    public function hasSubmittedScorecard($brandId,int $interviewId,int $userId): bool
    {
        if(!$this->tableExists('hrms_recruitment_interview_scorecards')){return false;}
        $row=$this->fetchOne("SELECT id FROM hrms_recruitment_interview_scorecards WHERE brand_id=? AND interview_id=? AND panelist_user_id=? AND status='submitted' LIMIT 1",array($brandId,$interviewId,$userId));
        return !empty($row);
    }

    public function submittedScorecardCount($brandId,int $interviewId): int
    {
        if(!$this->tableExists('hrms_recruitment_interview_scorecards')){return 0;}
        $row=$this->fetchOne("SELECT COUNT(*) cnt FROM hrms_recruitment_interview_scorecards WHERE brand_id=? AND interview_id=? AND status='submitted'",array($brandId,$interviewId));
        return (int)($row['cnt'] ?? 0);
    }

    public function allScorecardsSubmitted($brandId,int $interviewId): bool
    {
        if(!$this->tableExists('hrms_recruitment_interview_panelists')){return false;}
        $row=$this->fetchOne("SELECT COUNT(*) total,SUM(status='submitted') submitted FROM hrms_recruitment_interview_panelists WHERE brand_id=? AND interview_id=? AND status<>'removed'",array($brandId,$interviewId));
        return (int)($row['total'] ?? 0)>0 && (int)($row['total'] ?? 0)===(int)($row['submitted'] ?? 0);
    }

    public function lockForCompletion($brandId,int $interviewId): array
    {
        return $this->fetchOne('SELECT id,application_id,status FROM hrms_recruitment_interviews WHERE brand_id=? AND id=? FOR UPDATE',array($brandId,$interviewId));
    }

    public function completeByHr($brandId,int $interviewId,string $summary,string $result): void
    {
        if (!$this->updateRows('hrms_recruitment_interviews',array(
            'status'=>'completed','result'=>$result,'feedback'=>$summary,
            'completed_at'=>$this->now(),'updated_at'=>$this->now()
        ),array('brand_id'=>$brandId,'id'=>$interviewId))) {
            throw new \RuntimeException('Unable to complete interview.');
        }
    }

    public function markCompleted($brandId,int $interviewId): void
    {
        $this->updateRows('hrms_recruitment_interviews',array('status'=>'completed','completed_at'=>$this->now(),'updated_at'=>$this->now()),array('brand_id'=>$brandId,'id'=>$interviewId));
    }

    public function canAccess($brandId,int $interviewId,string $scopeMode,int $actorUserId): bool
    {
        $params=array($brandId,$interviewId); $where='i.brand_id=? AND i.id=?'.$this->scopeSql($scopeMode,$actorUserId,$params);
        $row=$this->fetchOne("SELECT i.id FROM hrms_recruitment_interviews i INNER JOIN hrms_recruitment_jobs j ON j.id=i.job_id AND j.brand_id=i.brand_id WHERE {$where} LIMIT 1",$params); return !empty($row);
    }

    public function isPanelist($brandId,int $interviewId,int $userId): bool
    {
        if(!$this->tableExists('hrms_recruitment_interview_panelists')){ $row=$this->fetchOne('SELECT id FROM hrms_recruitment_interviews WHERE brand_id=? AND id=? AND interviewer_user_id=? LIMIT 1',array($brandId,$interviewId,$userId)); return !empty($row); }
        $row=$this->fetchOne("SELECT id FROM hrms_recruitment_interview_panelists WHERE brand_id=? AND interview_id=? AND user_id=? AND status<>'removed' LIMIT 1",array($brandId,$interviewId,$userId)); return !empty($row);
    }

    /** True when the employee is currently assigned as an interviewer on at least one interview. */
    public function isAnyPanelist($brandId,int $userId): bool
    {
        if($userId<=0 || !$this->tableExists('hrms_recruitment_interview_panelists')){return false;}
        $row=$this->fetchOne("SELECT id FROM hrms_recruitment_interview_panelists WHERE brand_id=? AND user_id=? AND status<>'removed' LIMIT 1",array($brandId,$userId));
        return !empty($row);
    }

    /** Interviews assigned to one employee (employee self-service "My Interviews"). No contact details are returned. */
    public function listForPanelist($brandId,int $userId): array
    {
        if($userId<=0 || !$this->tableExists('hrms_recruitment_interview_panelists')){return array();}
        $scores=$this->tableExists('hrms_recruitment_interview_scorecards');
        $mine=$scores?"(SELECT COUNT(*) FROM hrms_recruitment_interview_scorecards s WHERE s.brand_id=i.brand_id AND s.interview_id=i.id AND s.panelist_user_id=p.user_id AND s.status='submitted')":'0';
        $done=$scores?"(SELECT COUNT(*) FROM hrms_recruitment_interview_scorecards s WHERE s.brand_id=i.brand_id AND s.interview_id=i.id AND s.status='submitted')":'0';
        return $this->fetchAll(
            "SELECT i.id,i.round_name,i.interview_at,i.interview_end_at,i.timezone,i.mode,i.meeting_link,i.location,i.status,i.scorecard_due_at,
                    c.display_name candidate_name,j.job_title,d.department_name,p.panel_role,
                    {$mine} my_scorecard_submitted,{$done} submitted_count,
                    (SELECT COUNT(*) FROM hrms_recruitment_interview_panelists px WHERE px.brand_id=i.brand_id AND px.interview_id=i.id AND px.status<>'removed') panel_count
             FROM hrms_recruitment_interview_panelists p
             INNER JOIN hrms_recruitment_interviews i ON i.id=p.interview_id AND i.brand_id=p.brand_id
             INNER JOIN hrms_recruitment_candidates c ON c.id=i.candidate_id AND c.brand_id=i.brand_id
             INNER JOIN hrms_recruitment_jobs j ON j.id=i.job_id AND j.brand_id=i.brand_id
             LEFT JOIN hrms_departments d ON d.id=j.department_id AND d.brand_id=j.brand_id
             WHERE p.brand_id=? AND p.user_id=? AND p.status<>'removed'
             ORDER BY CASE WHEN i.status IN ('scheduled','rescheduled') THEN 0 ELSE 1 END,
                      CASE WHEN i.status IN ('scheduled','rescheduled') THEN i.interview_at END ASC,
                      i.interview_at DESC
             LIMIT 300",array($brandId,$userId));
    }

    /** Interviewer-safe detail: interview, role, candidate summary (no contact or pay details), own scorecard. */
    public function detailForPanelist($brandId,int $interviewId,int $userId): array
    {
        if($interviewId<=0 || !$this->isPanelist($brandId,$interviewId,$userId)){return array();}
        $row=$this->fetchOne(
            "SELECT i.id,i.application_id,i.round_name,i.interview_at,i.interview_end_at,i.timezone,i.mode,i.meeting_link,i.location,i.status,i.scorecard_due_at,
                    c.display_name candidate_name,c.city candidate_city,c.current_company,c.current_designation,c.total_experience_years,c.notice_period_days,
                    COALESCE(a.resume_document_id,c.resume_document_id) resume_document_id,
                    j.job_title,j.job_code,j.employment_type,j.job_description,j.requirements,d.department_name
             FROM hrms_recruitment_interviews i
             INNER JOIN hrms_recruitment_applications a ON a.id=i.application_id AND a.brand_id=i.brand_id
             INNER JOIN hrms_recruitment_candidates c ON c.id=i.candidate_id AND c.brand_id=i.brand_id
             INNER JOIN hrms_recruitment_jobs j ON j.id=i.job_id AND j.brand_id=i.brand_id
             LEFT JOIN hrms_departments d ON d.id=j.department_id AND d.brand_id=j.brand_id
             WHERE i.brand_id=? AND i.id=? LIMIT 1",array($brandId,$interviewId));
        if(empty($row)){return array();}
        $panel=array();
        foreach($this->getPanelists($brandId,$interviewId) as $p){
            $panel[]=array('display_name'=>(string)($p['display_name'] ?? ''),'designation_name'=>(string)($p['designation_name'] ?? ''),'panel_role'=>(string)($p['panel_role'] ?? 'member'),'status'=>(string)($p['status'] ?? 'assigned'),'is_me'=>((int)($p['user_id'] ?? 0)===$userId));
        }
        $row['panel']=$panel;
        $row['my_scorecard']=array();
        if($this->tableExists('hrms_recruitment_interview_scorecards')){
            $row['my_scorecard']=$this->fetchOne("SELECT overall_rating,recommendation,strengths,concerns,comments,competency_scores_json,status,submitted_at FROM hrms_recruitment_interview_scorecards WHERE brand_id=? AND interview_id=? AND panelist_user_id=? LIMIT 1",array($brandId,$interviewId,$userId));
        }
        $row['can_submit']=in_array((string)$row['status'],array('scheduled','rescheduled'),true)&&(empty($row['my_scorecard']) || (string)($row['my_scorecard']['status'] ?? '')!=='submitted');
        return $row;
    }

    /** Resume file row for an interviewer, only when the document belongs to the candidate of an interview they are assigned to. */
    public function resumeForPanelist($brandId,int $interviewId,int $userId): array
    {
        $row=$this->detailForPanelist($brandId,$interviewId,$userId);
        $docId=(int)($row['resume_document_id'] ?? 0);
        if($docId<=0 || !$this->tableExists('hrms_documents')){return array();}
        return $this->fetchOne("SELECT id,brand_id,owner_id AS candidate_id,file_name,file_path,mime_type,size_bytes,status FROM hrms_documents WHERE id=? AND brand_id=? AND owner_type='candidate' AND document_type='resume' AND status <> 'deleted' LIMIT 1",array($docId,$brandId));
    }

    public function canAccessApplication($brandId,int $applicationId,string $scopeMode,int $actorUserId): bool
    {
        $params=array($brandId,$applicationId);$where='a.brand_id=? AND a.id=?'.$this->applicationScopeSql($scopeMode,$actorUserId,$params);
        $row=$this->fetchOne("SELECT a.id FROM hrms_recruitment_applications a INNER JOIN hrms_recruitment_jobs j ON j.id=a.job_id AND j.brand_id=a.brand_id WHERE {$where} LIMIT 1",$params);
        return !empty($row);
    }

    public function application($brandId,int $applicationId): array
    {
        return $this->fetchOne("SELECT a.*,c.display_name candidate_name,c.email candidate_email,j.job_title,j.job_code,j.department_id,j.recruiter_user_id,j.hiring_manager_user_id FROM hrms_recruitment_applications a INNER JOIN hrms_recruitment_candidates c ON c.id=a.candidate_id AND c.brand_id=a.brand_id INNER JOIN hrms_recruitment_jobs j ON j.id=a.job_id AND j.brand_id=a.brand_id WHERE a.brand_id=? AND a.id=? LIMIT 1",array($brandId,$applicationId));
    }

    public function panelNotificationRecipients($brandId,array $userIds): array
    {
        $ids=array();foreach($userIds as $value){$id=(int)$value;if($id>0)$ids[$id]=true;}
        if(empty($ids)){return array();}
        $placeholders=implode(',',array_fill(0,count($ids),'?'));
        $params=array_merge(array($brandId),array_keys($ids));
        return $this->fetchAll(
            "SELECT id,display_name,work_email,status FROM hrms_users
             WHERE brand_id=? AND id IN ({$placeholders}) ORDER BY id",
            $params
        );
    }

    public function communicationAttempts($brandId,int $interviewId): array
    {
        if(!$this->tableExists('hrms_talent_email_logs')){return array();}
        return $this->fetchAll(
            "SELECT id,recipient_email,email_subject,send_status,send_message,context_json,created_at
             FROM hrms_talent_email_logs
             WHERE brand_id=? AND reference_type='recruitment_interview' AND reference_id=?
             ORDER BY id DESC LIMIT 100",
            array($brandId,$interviewId)
        );
    }

    public function refreshApplicationInterviewStage($brandId, int $applicationId, int $actorUserId): string
    {
        $app = $this->application($brandId, $applicationId);
        $current = (string) ($app['application_status'] ?? '');
        // Never pull a candidate backward out of decision / offer / hire milestones.
        $protected = array('selected', 'rejected', 'withdrawn', 'offered', 'offer_accepted', 'onboarding', 'hired', 'final_review');
        if (in_array($current, $protected, true)) {
            return $current;
        }

        $counts = $this->fetchOne(
            "SELECT SUM(status IN ('scheduled','rescheduled')) pending_count, SUM(status='completed') completed_count
             FROM hrms_recruitment_interviews WHERE brand_id=? AND application_id=?",
            array($brandId, $applicationId)
        );
        if ((int) ($counts['pending_count'] ?? 0) > 0) {
            $stage = 'interview_scheduled';
        } elseif ((int) ($counts['completed_count'] ?? 0) > 0) {
            $stage = 'interview_completed';
        } else {
            $stage = in_array($current, array('shortlisted', 'assessment', 'interview_scheduled', 'interview_completed'), true)
                ? 'shortlisted'
                : ($current !== '' ? $current : 'shortlisted');
        }
        if ($stage !== $current) {
            $this->setApplicationStage($brandId, $applicationId, $stage, $actorUserId);
        }
        return $stage;
    }

    public function setApplicationStage($brandId,int $applicationId,string $stage,int $actorUserId): void
    {
        $data=array('application_status'=>$stage,'updated_at'=>$this->now());
        if($this->hasColumn('hrms_recruitment_applications','stage_changed_at')){$data['stage_changed_at']=$this->now();}
        if($this->hasColumn('hrms_recruitment_applications','stage_changed_by_user_id')){$data['stage_changed_by_user_id']=$actorUserId>0?$actorUserId:null;}
        $this->updateRows('hrms_recruitment_applications',$data,array('brand_id'=>$brandId,'id'=>$applicationId));
        $this->syncCandidateLifecycleForApplication($brandId, $applicationId);
    }

    private function syncPanelists($brandId,int $interviewId,array $userIds,int $actorUserId): void
    {
        if(!$this->tableExists('hrms_recruitment_interview_panelists')){return;}
        $unique=array(); foreach($userIds as $id){$id=(int)$id;if($id>0)$unique[$id]=true;} $ids=array_keys($unique);
        $this->executeStatement("UPDATE hrms_recruitment_interview_panelists SET status='removed',updated_at=? WHERE brand_id=? AND interview_id=?",array($this->now(),$brandId,$interviewId));
        foreach($ids as $idx=>$uid){
            $u=$this->fetchOne("SELECT id FROM hrms_users WHERE brand_id=? AND id=? AND status='active' LIMIT 1",array($brandId,$uid)); if(empty($u)){continue;}
            $existing=$this->fetchOne('SELECT id FROM hrms_recruitment_interview_panelists WHERE brand_id=? AND interview_id=? AND user_id=? LIMIT 1',array($brandId,$interviewId,$uid));
            $submitted=$this->fetchOne("SELECT submitted_at FROM hrms_recruitment_interview_scorecards WHERE brand_id=? AND interview_id=? AND panelist_user_id=? AND status='submitted' LIMIT 1",array($brandId,$interviewId,$uid));
            $data=array('panel_role'=>$idx===0?'lead':'member','status'=>!empty($submitted)?'submitted':'assigned','assigned_by_user_id'=>$actorUserId>0?$actorUserId:null,'submitted_at'=>!empty($submitted)?($submitted['submitted_at'] ?? $this->now()):null,'updated_at'=>$this->now());
            if(!empty($existing)){$this->updateRows('hrms_recruitment_interview_panelists',$data,array('id'=>(int)$existing['id'],'brand_id'=>$brandId));}
            else{$data['brand_id']=$brandId;$data['interview_id']=$interviewId;$data['user_id']=$uid;$data['created_at']=$this->now();$this->insertRow('hrms_recruitment_interview_panelists',$data);}
        }
        $this->updateRows('hrms_recruitment_interviews',array('interviewer_user_id'=>!empty($ids)?(int)$ids[0]:null,'updated_at'=>$this->now()),array('brand_id'=>$brandId,'id'=>$interviewId));
    }

    private function getPanelists($brandId,int $interviewId): array
    {
        if(!$this->tableExists('hrms_recruitment_interview_panelists')){return array();}
        return $this->fetchAll("SELECT p.*,u.display_name,u.employee_code,u.work_email,d.department_name,g.designation_name
            FROM hrms_recruitment_interview_panelists p
            INNER JOIN hrms_users u ON u.id=p.user_id AND u.brand_id=p.brand_id
            LEFT JOIN hrms_departments d ON d.id=u.department_id AND d.brand_id=u.brand_id
            LEFT JOIN hrms_designations g ON g.id=u.designation_id AND g.brand_id=u.brand_id
            WHERE p.brand_id=? AND p.interview_id=? AND p.status<>'removed'
            ORDER BY FIELD(p.panel_role,'lead','member'),u.display_name",array($brandId,$interviewId));
    }

    private function getScorecards($brandId,int $interviewId): array
    {
        if(!$this->tableExists('hrms_recruitment_interview_scorecards')){return array();}
        return $this->fetchAll("SELECT s.*,u.display_name panelist_name FROM hrms_recruitment_interview_scorecards s INNER JOIN hrms_users u ON u.id=s.panelist_user_id AND u.brand_id=s.brand_id INNER JOIN hrms_recruitment_interview_panelists p ON p.brand_id=s.brand_id AND p.interview_id=s.interview_id AND p.user_id=s.panelist_user_id AND p.status<>'removed' WHERE s.brand_id=? AND s.interview_id=? ORDER BY s.submitted_at ASC,s.id ASC",array($brandId,$interviewId));
    }

    private function scopeSql(string $scopeMode,int $actorUserId,array &$params): string
    {
        if($scopeMode==='all'){return '';}
        if($actorUserId<=0){return ' AND 1=0';}
        if($scopeMode==='department'){$params[]=$actorUserId;return " AND j.department_id=(SELECT hu.department_id FROM hrms_users hu WHERE hu.id=? AND hu.brand_id=j.brand_id LIMIT 1)";}
        $params[]=$actorUserId;$params[]=$actorUserId;$params[]=$actorUserId;
        return " AND (j.recruiter_user_id=? OR j.hiring_manager_user_id=? OR EXISTS(SELECT 1 FROM hrms_recruitment_interview_panelists px WHERE px.brand_id=i.brand_id AND px.interview_id=i.id AND px.user_id=? AND px.status<>'removed'))";
    }

    private function applicationScopeSql(string $scopeMode,int $actorUserId,array &$params): string
    {
        if($scopeMode==='all'){return '';}
        if($actorUserId<=0){return ' AND 1=0';}
        if($scopeMode==='department'){$params[]=$actorUserId;return " AND j.department_id=(SELECT hu.department_id FROM hrms_users hu WHERE hu.id=? AND hu.brand_id=j.brand_id LIMIT 1)";}
        $params[]=$actorUserId;$params[]=$actorUserId;return ' AND (j.recruiter_user_id=? OR j.hiring_manager_user_id=?)';
    }


    private function nextRoundOrder($brandId,int $applicationId): int
    {
        $row=$this->fetchOne("SELECT COALESCE(MAX(round_order),0) max_round FROM hrms_recruitment_interviews WHERE brand_id=? AND application_id=?",array($brandId,$applicationId));
        return max(1,(int)($row['max_round'] ?? 0)+1);
    }

    /** @param mixed $value */
    private function dateTimeOrNull($value): ?string
    {
        $value=trim((string)$value);
        if($value===''){return null;}
        $timestamp=strtotime($value);
        return $timestamp===false?null:date('Y-m-d H:i:s',$timestamp);
    }

    /** @param mixed $value */
    private function decimalOrNull($value): ?float
    {
        if($value===null || trim((string)$value)==='' || !is_numeric($value)){return null;}
        return round((float)$value,2);
    }
}
