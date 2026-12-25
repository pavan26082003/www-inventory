<?php

namespace App\Models\HRMS\Recruitment;

/** Candidate-level reusable future-fit classification. */
class CandidatePoolModel extends RecruitmentBaseModel
{
    public function updateClassification(int $brandId, int $candidateId, string $priority, string $reason, int $actorUserId): array
    {
        $allowed=array('A','B','C','none','do_not_reengage');
        if (!in_array($priority,$allowed,true)) { throw new \InvalidArgumentException('Invalid candidate priority.'); }
        if ($priority==='do_not_reengage' && trim($reason)==='') { throw new \InvalidArgumentException('A reason is required for Do Not Re-engage.'); }
        $candidate=$this->fetchOne('SELECT id FROM hrms_recruitment_candidates WHERE brand_id=? AND id=? LIMIT 1',array($brandId,$candidateId));
        if (empty($candidate)) { throw new \InvalidArgumentException('Candidate was not found.'); }
        $data=array('updated_at'=>$this->now());
        if ($this->hasColumn('hrms_recruitment_candidates','talent_priority')) { $data['talent_priority']=$priority; }
        if ($this->hasColumn('hrms_recruitment_candidates','candidate_lifecycle_status')) {
            $data['candidate_lifecycle_status']=$priority==='none'?'active':($priority==='do_not_reengage'?'do_not_reengage':'talent_pool');
        }
        if ($this->hasColumn('hrms_recruitment_candidates','talent_pool_added_at')) { $data['talent_pool_added_at']=in_array($priority,array('A','B','C'),true)?$this->now():null; }
        if ($this->hasColumn('hrms_recruitment_candidates','talent_pool_added_by_user_id')) { $data['talent_pool_added_by_user_id']=in_array($priority,array('A','B','C'),true)&&$actorUserId>0?$actorUserId:null; }
        if ($this->hasColumn('hrms_recruitment_candidates','do_not_reengage_reason')) { $data['do_not_reengage_reason']=$priority==='do_not_reengage'?$reason:null; }
        if (!$this->updateRows('hrms_recruitment_candidates',$data,array('id'=>$candidateId,'brand_id'=>$brandId))) { throw new \RuntimeException('Unable to update Candidate Pool classification.'); }
        return $this->fetchOne('SELECT * FROM hrms_recruitment_candidates WHERE brand_id=? AND id=? LIMIT 1',array($brandId,$candidateId));
    }
}
