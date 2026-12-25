<?php

namespace App\Models\HRMS\Recruitment;

/** Selection debrief and final-decision persistence. */
class SelectionDecisionModel extends RecruitmentBaseModel
{
    public function listApplications($brandId,array $filters,string $scopeMode,int $actorUserId): array
    {
        $limit=$this->safeLimit($filters['limit'] ?? 120,120,300); $q=$this->safeString($filters['q'] ?? ''); $jobId=(int)($filters['job_id'] ?? 0); $decision=$this->safeString($filters['decision'] ?? '');
        $params=array($brandId); $where="a.brand_id=? AND a.application_status IN ('shortlisted','interview_scheduled','interview_completed','final_review','selected','on_hold','rejected','offered','offer_accepted')";
        if($jobId>0){$where.=' AND a.job_id=?';$params[]=$jobId;}
        if($q!==''){$like='%'.$q.'%';$where.=' AND (c.display_name LIKE ? OR c.email LIKE ? OR j.job_title LIKE ?)';array_push($params,$like,$like,$like);}
        if($decision!=='' && $decision!=='all'){$where.=' AND COALESCE(sd.decision_status,\'pending\')=?';$params[]=$decision;}
        $where.=$this->scopeSql($scopeMode,$actorUserId,$params);
        return $this->fetchAll(
            "SELECT a.id application_id,a.application_status,a.outcome_classification,c.id candidate_id,c.display_name candidate_name,c.email candidate_email,
                    j.id job_id,j.job_title,j.job_code,d.department_name,sd.id decision_id,COALESCE(sd.decision_status,'pending') decision_status,
                    sd.outcome_classification decision_outcome,sd.decision_reason,sd.debrief_notes,sd.decided_at,decider.display_name decided_by_name,
                    (SELECT COUNT(*) FROM hrms_recruitment_interviews i WHERE i.brand_id=a.brand_id AND i.application_id=a.id AND i.status<>'cancelled') interview_count,
                    (SELECT COUNT(*) FROM hrms_recruitment_interview_panelists pa INNER JOIN hrms_recruitment_interviews ia ON ia.id=pa.interview_id AND ia.brand_id=pa.brand_id WHERE ia.brand_id=a.brand_id AND ia.application_id=a.id AND ia.status<>'cancelled' AND pa.status<>'removed') assigned_scorecard_count,
                    (SELECT COUNT(*) FROM hrms_recruitment_interview_scorecards sc INNER JOIN hrms_recruitment_interviews ix ON ix.id=sc.interview_id AND ix.brand_id=sc.brand_id INNER JOIN hrms_recruitment_interview_panelists px ON px.brand_id=sc.brand_id AND px.interview_id=sc.interview_id AND px.user_id=sc.panelist_user_id AND px.status<>'removed' WHERE ix.brand_id=a.brand_id AND ix.application_id=a.id AND ix.status<>'cancelled' AND sc.status='submitted') scorecard_count,
                    (SELECT ROUND(AVG(sc.overall_rating),2) FROM hrms_recruitment_interview_scorecards sc INNER JOIN hrms_recruitment_interviews ix ON ix.id=sc.interview_id AND ix.brand_id=sc.brand_id INNER JOIN hrms_recruitment_interview_panelists px ON px.brand_id=sc.brand_id AND px.interview_id=sc.interview_id AND px.user_id=sc.panelist_user_id AND px.status<>'removed' WHERE ix.brand_id=a.brand_id AND ix.application_id=a.id AND ix.status<>'cancelled' AND sc.status='submitted') average_rating,
                    (SELECT COUNT(*) FROM hrms_recruitment_interview_scorecards sc INNER JOIN hrms_recruitment_interviews ix ON ix.id=sc.interview_id AND ix.brand_id=sc.brand_id INNER JOIN hrms_recruitment_interview_panelists px ON px.brand_id=sc.brand_id AND px.interview_id=sc.interview_id AND px.user_id=sc.panelist_user_id AND px.status<>'removed' WHERE ix.brand_id=a.brand_id AND ix.application_id=a.id AND ix.status<>'cancelled' AND sc.status='submitted' AND sc.recommendation='strong_yes') strong_recommend_count,
                    (SELECT COUNT(*) FROM hrms_recruitment_interview_scorecards sc INNER JOIN hrms_recruitment_interviews ix ON ix.id=sc.interview_id AND ix.brand_id=sc.brand_id INNER JOIN hrms_recruitment_interview_panelists px ON px.brand_id=sc.brand_id AND px.interview_id=sc.interview_id AND px.user_id=sc.panelist_user_id AND px.status<>'removed' WHERE ix.brand_id=a.brand_id AND ix.application_id=a.id AND ix.status<>'cancelled' AND sc.status='submitted' AND sc.recommendation='yes') recommend_count,
                    (SELECT COUNT(*) FROM hrms_recruitment_interview_scorecards sc INNER JOIN hrms_recruitment_interviews ix ON ix.id=sc.interview_id AND ix.brand_id=sc.brand_id INNER JOIN hrms_recruitment_interview_panelists px ON px.brand_id=sc.brand_id AND px.interview_id=sc.interview_id AND px.user_id=sc.panelist_user_id AND px.status<>'removed' WHERE ix.brand_id=a.brand_id AND ix.application_id=a.id AND ix.status<>'cancelled' AND sc.status='submitted' AND sc.recommendation='hold') mixed_recommend_count,
                    (SELECT COUNT(*) FROM hrms_recruitment_interview_scorecards sc INNER JOIN hrms_recruitment_interviews ix ON ix.id=sc.interview_id AND ix.brand_id=sc.brand_id INNER JOIN hrms_recruitment_interview_panelists px ON px.brand_id=sc.brand_id AND px.interview_id=sc.interview_id AND px.user_id=sc.panelist_user_id AND px.status<>'removed' WHERE ix.brand_id=a.brand_id AND ix.application_id=a.id AND ix.status<>'cancelled' AND sc.status='submitted' AND sc.recommendation IN ('no','strong_no')) negative_recommend_count,
                    (SELECT COUNT(*) FROM hrms_recruitment_offers ox WHERE ox.brand_id=a.brand_id AND ox.application_id=a.id AND ox.offer_status IN ('draft','sent','accepted')) active_offer_count
             FROM hrms_recruitment_applications a
             INNER JOIN hrms_recruitment_candidates c ON c.id=a.candidate_id AND c.brand_id=a.brand_id
             INNER JOIN hrms_recruitment_jobs j ON j.id=a.job_id AND j.brand_id=a.brand_id
             LEFT JOIN hrms_departments d ON d.id=j.department_id AND d.brand_id=j.brand_id
             LEFT JOIN hrms_recruitment_selection_decisions sd ON sd.brand_id=a.brand_id AND sd.application_id=a.id
             LEFT JOIN hrms_users decider ON decider.id=sd.decided_by_user_id AND decider.brand_id=sd.brand_id
             WHERE {$where} ORDER BY COALESCE(sd.updated_at,a.updated_at) DESC,a.id DESC LIMIT {$limit}",$params);
    }

    public function decisionEvidence($brandId,int $applicationId): array
    {
        $app=$this->application($brandId,$applicationId);
        if(empty($app)){return array();}
        $decision=$this->getByApplication($brandId,$applicationId);
        $summary=$this->scorecardSummary($brandId,$applicationId);
        $interviews=$this->fetchAll(
            "SELECT i.id,i.round_name,i.round_order,i.interview_at,i.completed_at,i.mode,i.status,
                    COUNT(DISTINCT CASE WHEN p.status<>'removed' THEN p.id END) assigned_count,
                    COUNT(DISTINCT CASE WHEN s.status='submitted' THEN s.id END) submitted_count,
                    ROUND(AVG(CASE WHEN s.status='submitted' THEN s.overall_rating END),2) average_rating
             FROM hrms_recruitment_interviews i
             LEFT JOIN hrms_recruitment_interview_panelists p ON p.brand_id=i.brand_id AND p.interview_id=i.id
             LEFT JOIN hrms_recruitment_interview_scorecards s ON s.brand_id=i.brand_id AND s.interview_id=i.id
             WHERE i.brand_id=? AND i.application_id=? AND i.status<>'cancelled'
             GROUP BY i.id,i.round_name,i.round_order,i.interview_at,i.completed_at,i.mode,i.status
             ORDER BY i.round_order ASC,i.interview_at ASC,i.id ASC",array($brandId,$applicationId));
        $scorecards=$this->fetchAll(
            "SELECT s.id,s.interview_id,s.panelist_user_id,s.overall_rating,s.recommendation,s.strengths,s.concerns,s.comments,
                    s.competency_scores_json,s.submitted_at,u.display_name panelist_name,u.employee_code,
                    d.department_name,g.designation_name,i.round_name,i.round_order
             FROM hrms_recruitment_interview_scorecards s
             INNER JOIN hrms_recruitment_interviews i ON i.id=s.interview_id AND i.brand_id=s.brand_id
             INNER JOIN hrms_recruitment_interview_panelists p ON p.brand_id=s.brand_id AND p.interview_id=s.interview_id AND p.user_id=s.panelist_user_id AND p.status<>'removed'
             INNER JOIN hrms_users u ON u.id=s.panelist_user_id AND u.brand_id=s.brand_id
             LEFT JOIN hrms_departments d ON d.id=u.department_id AND d.brand_id=u.brand_id
             LEFT JOIN hrms_designations g ON g.id=u.designation_id AND g.brand_id=u.brand_id
             WHERE s.brand_id=? AND i.application_id=? AND i.status<>'cancelled' AND s.status='submitted'
             ORDER BY i.round_order ASC,s.submitted_at ASC,s.id ASC",array($brandId,$applicationId));
        $candidateSelect='c.id,c.display_name,c.email,c.mobile';
        if($this->hasColumn('hrms_recruitment_candidates','talent_priority')){$candidateSelect.=',c.talent_priority';}else{$candidateSelect.=",'none' talent_priority";}
        if($this->hasColumn('hrms_recruitment_candidates','candidate_lifecycle_status')){$candidateSelect.=',c.candidate_lifecycle_status';}else{$candidateSelect.=",'active' candidate_lifecycle_status";}
        $candidate=$this->fetchOne("SELECT {$candidateSelect} FROM hrms_recruitment_candidates c WHERE c.brand_id=? AND c.id=? LIMIT 1",array($brandId,(int)$app['candidate_id']));
        return array('application'=>$app,'decision'=>$decision,'summary'=>$summary,'interviews'=>$interviews,'scorecards'=>$scorecards,'candidate'=>$candidate);
    }

    public function getByApplication($brandId,int $applicationId): array
    {
        return $this->fetchOne("SELECT sd.*,u.display_name decided_by_name FROM hrms_recruitment_selection_decisions sd LEFT JOIN hrms_users u ON u.id=sd.decided_by_user_id AND u.brand_id=sd.brand_id WHERE sd.brand_id=? AND sd.application_id=? LIMIT 1",array($brandId,$applicationId));
    }

    public function application($brandId,int $applicationId): array
    {
        return $this->fetchOne("SELECT a.*,c.display_name candidate_name,c.email candidate_email,j.job_title,j.job_code,j.department_id,j.recruiter_user_id,j.hiring_manager_user_id FROM hrms_recruitment_applications a INNER JOIN hrms_recruitment_candidates c ON c.id=a.candidate_id AND c.brand_id=a.brand_id INNER JOIN hrms_recruitment_jobs j ON j.id=a.job_id AND j.brand_id=a.brand_id WHERE a.brand_id=? AND a.id=? LIMIT 1",array($brandId,$applicationId));
    }

    public function scorecardSummary($brandId,int $applicationId): array
    {
        return $this->fetchOne("SELECT
            (SELECT COUNT(*) FROM hrms_recruitment_interview_panelists p INNER JOIN hrms_recruitment_interviews ip ON ip.id=p.interview_id AND ip.brand_id=p.brand_id WHERE ip.brand_id=? AND ip.application_id=? AND ip.status<>'cancelled' AND p.status<>'removed') assigned_count,
            COUNT(sc.id) submitted_count,
            ROUND(AVG(sc.overall_rating),2) average_rating,
            COALESCE(SUM(sc.recommendation IN ('strong_yes','yes')),0) positive_count,
            COALESCE(SUM(sc.recommendation IN ('no','strong_no')),0) negative_count
            FROM hrms_recruitment_interview_scorecards sc
            INNER JOIN hrms_recruitment_interviews i ON i.id=sc.interview_id AND i.brand_id=sc.brand_id
            INNER JOIN hrms_recruitment_interview_panelists p ON p.brand_id=sc.brand_id AND p.interview_id=sc.interview_id AND p.user_id=sc.panelist_user_id AND p.status<>'removed'
            WHERE i.brand_id=? AND i.application_id=? AND i.status<>'cancelled' AND sc.status='submitted'",array($brandId,$applicationId,$brandId,$applicationId));
    }

    public function save($brandId,int $applicationId,int $actorUserId,array $payload): array
    {
        $status=$this->pickValue($payload['decision_status'] ?? 'pending',array('pending','select','reject','hold'),'pending');
        $outcome=$this->pickValue($payload['outcome_classification'] ?? 'none',array('selected','strong_finalist','finalist','potential_fit','not_proceeding','none'),'none');
        $reason=trim((string)($payload['decision_reason'] ?? ''));
        if($status!=='pending' && $reason===''){throw new \InvalidArgumentException('Decision reason is required.');}
        $existing=$this->getByApplication($brandId,$applicationId);
        $data=array('decision_status'=>$status,'outcome_classification'=>$outcome,'decision_reason'=>$this->nullIfEmpty($reason),'debrief_notes'=>$this->nullIfEmpty($payload['debrief_notes'] ?? ''),'compensation_notes'=>$this->nullIfEmpty($payload['compensation_notes'] ?? ''),'decided_by_user_id'=>$status==='pending'?null:($actorUserId>0?$actorUserId:null),'decided_at'=>$status==='pending'?null:$this->now(),'updated_at'=>$this->now());
        if(!empty($existing)){$this->updateRows('hrms_recruitment_selection_decisions',$data,array('id'=>(int)$existing['id'],'brand_id'=>$brandId));}
        else{$data['brand_id']=$brandId;$data['application_id']=$applicationId;$data['candidate_id']=(int)($payload['candidate_id'] ?? 0);$data['job_id']=(int)($payload['job_id'] ?? 0);$data['created_at']=$this->now();$this->insertRow('hrms_recruitment_selection_decisions',$data);}
        return $this->getByApplication($brandId,$applicationId);
    }

    public function canAccessApplication($brandId,int $applicationId,string $scopeMode,int $actorUserId): bool
    {
        $params=array($brandId,$applicationId);$where='a.brand_id=? AND a.id=?'.$this->scopeSql($scopeMode,$actorUserId,$params);$row=$this->fetchOne("SELECT a.id FROM hrms_recruitment_applications a INNER JOIN hrms_recruitment_jobs j ON j.id=a.job_id AND j.brand_id=a.brand_id WHERE {$where} LIMIT 1",$params);return !empty($row);
    }

    public function hasActiveOffer($brandId,int $applicationId): bool
    {
        $row=$this->fetchOne("SELECT id FROM hrms_recruitment_offers WHERE brand_id=? AND application_id=? AND offer_status IN ('draft','sent','accepted') LIMIT 1",array($brandId,$applicationId));
        return !empty($row);
    }

    public function updateApplicationDecision($brandId,int $applicationId,string $decision,string $outcome,string $reason,int $actorUserId): void
    {
        $stage=$decision==='select'?'selected':($decision==='reject'?'rejected':'on_hold');
        $data=array('application_status'=>$stage,'updated_at'=>$this->now());
        if($stage==='selected'){$data['selected_at']=$this->now();}
        if($stage==='rejected'){$data['rejected_at']=$this->now();$data['rejection_reason']=$reason;}
        if($this->hasColumn('hrms_recruitment_applications','outcome_classification')){$data['outcome_classification']=$outcome;}
        if($this->hasColumn('hrms_recruitment_applications','disposition_reason')){$data['disposition_reason']=$reason;}
        if($this->hasColumn('hrms_recruitment_applications','stage_changed_at')){$data['stage_changed_at']=$this->now();}
        if($this->hasColumn('hrms_recruitment_applications','stage_changed_by_user_id')){$data['stage_changed_by_user_id']=$actorUserId>0?$actorUserId:null;}
        $this->updateRows('hrms_recruitment_applications',$data,array('brand_id'=>$brandId,'id'=>$applicationId));
        $this->syncCandidateLifecycleForApplication($brandId, $applicationId);
    }

    private function scopeSql(string $scopeMode,int $actorUserId,array &$params): string
    {
        if($scopeMode==='all'){return '';}
        if($actorUserId<=0){return ' AND 1=0';}
        if($scopeMode==='department'){$params[]=$actorUserId;return " AND j.department_id=(SELECT hu.department_id FROM hrms_users hu WHERE hu.id=? AND hu.brand_id=j.brand_id LIMIT 1)";}
        $params[]=$actorUserId;$params[]=$actorUserId;return ' AND (j.recruiter_user_id=? OR j.hiring_manager_user_id=?)';
    }
}
