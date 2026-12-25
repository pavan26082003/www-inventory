<?php

namespace App\Models\HRMS\Recruitment;

/** Candidate-level reusable future-fit classification. */
class CandidatePoolModel extends RecruitmentBaseModel
{
    public function updateClassification($brandId, int $candidateId, string $priority, string $reason, int $actorUserId, int $applicationId = 0): array
    {
        $allowed=array('A','B','C','none','do_not_reengage');
        if (!in_array($priority,$allowed,true)) { throw new \InvalidArgumentException('Invalid candidate priority.'); }
        if ($priority==='do_not_reengage' && trim($reason)==='') { throw new \InvalidArgumentException('A reason is required for Do Not Re-engage.'); }
        $candidate=$this->fetchOne('SELECT id FROM hrms_recruitment_candidates WHERE brand_id=? AND id=? LIMIT 1',array($brandId,$candidateId));
        if (empty($candidate)) { throw new \InvalidArgumentException('Candidate was not found.'); }
        if (!$this->hasColumn('hrms_recruitment_candidates','talent_priority')) {
            throw new \RuntimeException('Talent Pool database patch is not installed.');
        }
        if ($applicationId > 0) {
            $application=$this->fetchOne('SELECT id FROM hrms_recruitment_applications WHERE brand_id=? AND id=? AND candidate_id=? LIMIT 1',array($brandId,$applicationId,$candidateId));
            if (empty($application)) { throw new \InvalidArgumentException('The selected application does not belong to this candidate.'); }
        }
        $data=array('updated_at'=>$this->now());
        $data['talent_priority']=$priority;
        if ($this->hasColumn('hrms_recruitment_candidates','candidate_lifecycle_status')) {
            $data['candidate_lifecycle_status']=$priority==='none'?'active':($priority==='do_not_reengage'?'do_not_reengage':'talent_pool');
        }
        $inPool=in_array($priority,array('A','B','C'),true);
        if ($this->hasColumn('hrms_recruitment_candidates','talent_pool_added_at')) { $data['talent_pool_added_at']=$inPool?$this->now():null; }
        if ($this->hasColumn('hrms_recruitment_candidates','talent_pool_added_by_user_id')) { $data['talent_pool_added_by_user_id']=$inPool&&$actorUserId>0?$actorUserId:null; }
        if ($this->hasColumn('hrms_recruitment_candidates','talent_pool_reason')) {
            if (!$inPool) { $data['talent_pool_reason']=null; }
            elseif ($reason !== '') { $data['talent_pool_reason']=$reason; }
        }
        if ($this->hasColumn('hrms_recruitment_candidates','talent_pool_application_id')) {
            if (!$inPool) { $data['talent_pool_application_id']=null; }
            elseif ($applicationId > 0) { $data['talent_pool_application_id']=$applicationId; }
        }
        if ($this->hasColumn('hrms_recruitment_candidates','do_not_reengage_reason')) { $data['do_not_reengage_reason']=$priority==='do_not_reengage'?$reason:null; }
        if (!$this->updateRows('hrms_recruitment_candidates',$data,array('id'=>$candidateId,'brand_id'=>$brandId))) { throw new \RuntimeException('Unable to update Candidate Pool classification.'); }
        return $this->fetchOne('SELECT * FROM hrms_recruitment_candidates WHERE brand_id=? AND id=? LIMIT 1',array($brandId,$candidateId));
    }
}
