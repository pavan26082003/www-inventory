<?php

namespace App\Services\HRMS\Recruitment;

use App\Models\HRMS\Recruitment\CandidateModel;

/** Duplicate and former-employee detection for candidate intake. */
class CandidateDuplicateService
{
    /** @var CandidateModel */
    private $candidates;

    public function __construct()
    {
        $this->candidates=new CandidateModel();
    }

    public function inspect($brandId, array $payload, int $excludeCandidateId=0): array
    {
        $email=$this->normalizeEmail($payload['email'] ?? null);
        $mobile=$this->normalizeMobile($payload['mobile'] ?? null);
        return array(
            'normalized'=>array('email'=>$email,'mobile'=>$mobile),
            'candidate_matches'=>$this->candidates->findExactMatches($brandId,$email,$mobile,$excludeCandidateId),
            'former_employee_match'=>$this->candidates->findFormerEmployee($brandId,$email,$mobile),
        );
    }

    private function normalizeEmail($value): ?string
    {
        $value=strtolower(trim((string)$value));
        return $value!==''?$value:null;
    }

    private function normalizeMobile($value): ?string
    {
        $value=preg_replace('/[^0-9+]/','',trim((string)$value));
        return $value!==''?$value:null;
    }
}
