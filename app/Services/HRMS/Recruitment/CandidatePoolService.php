<?php

namespace App\Services\HRMS\Recruitment;

use App\Models\HRMS\Recruitment\CandidatePoolModel;
use App\Models\HRMS\Recruitment\RecruitmentBaseModel;

class CandidatePoolService extends RecruitmentBaseModel
{
    /** @var CandidatePoolModel */
    private $pool;
    public function __construct(){ parent::__construct(); $this->pool=new CandidatePoolModel($this->db); }

    public function update($brandId,int $candidateId,int $actorUserId,array $payload): array
    {
        $priority=trim((string)($payload['candidate_priority'] ?? $payload['talent_priority'] ?? $payload['priority'] ?? 'none'));
        $reason=trim((string)($payload['reason'] ?? ''));
        $applicationId=(int)($payload['application_id'] ?? 0);
        $row=$this->pool->updateClassification($brandId,$candidateId,$priority,$reason,$actorUserId,$applicationId);
        $this->createTimeline($brandId,'candidate',$candidateId,'candidate.candidate_pool_updated','Candidate Pool classification updated','Future-fit priority set to ' . $priority . ($reason!==''?'. Reason: '.$reason:''),$actorUserId);
        return $row;
    }
}
