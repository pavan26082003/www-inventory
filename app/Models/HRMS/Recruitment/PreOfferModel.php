<?php

namespace App\Models\HRMS\Recruitment;

/** Persistence for Selected -> LOI -> secure candidate document upload. */
class PreOfferModel extends RecruitmentBaseModel
{
    public function schemaReady(): bool
    {
        return $this->tableExists('hrms_recruitment_pre_offer_cases')
            && $this->tableExists('hrms_recruitment_pre_offer_documents');
    }

    public function phase2SchemaReady(): bool
    {
        return $this->schemaReady()
            && $this->tableExists('hrms_recruitment_pre_offer_tokens')
            && $this->hasColumn('hrms_recruitment_pre_offer_documents', 'candidate_storage_path')
            && $this->hasColumn('hrms_recruitment_pre_offer_cases', 'loi_sent_at');
    }

    public function phase3SchemaReady(): bool
    {
        return $this->phase2SchemaReady()
            && $this->hasColumn('hrms_recruitment_pre_offer_documents', 'review_note')
            && $this->hasColumn('hrms_recruitment_pre_offer_documents', 'reviewed_at')
            && $this->hasColumn('hrms_recruitment_pre_offer_cases', 'verified_at');
    }

    public function applicationContext($brandId, int $applicationId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $applicationId <= 0) { return array(); }

        return $this->fetchOne(
            "SELECT a.*, a.id AS application_id,
                    c.id AS candidate_id, c.display_name AS candidate_name, c.first_name AS candidate_first_name,
                    c.email AS candidate_email, c.mobile AS candidate_mobile,
                    j.id AS job_id, j.job_title, j.job_code, j.branch_id, j.department_id, j.designation_id, j.employment_type,
                    br.name AS company_name,
                    b.branch_name, d.department_name, des.designation_name,
                    rec.display_name AS recruiter_name, rec.work_email AS recruiter_email
             FROM hrms_recruitment_applications a
             INNER JOIN hrms_recruitment_candidates c ON c.id=a.candidate_id AND c.brand_id=a.brand_id
             INNER JOIN hrms_recruitment_jobs j ON j.id=a.job_id AND j.brand_id=a.brand_id
             LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".brands br ON br.brand_id = a.brand_id
             LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id=j.branch_id AND b.brand_id=j.brand_id
             LEFT JOIN hrms_departments d ON d.id=j.department_id AND d.brand_id=j.brand_id
             LEFT JOIN hrms_designations des ON des.id=j.designation_id AND des.brand_id=j.brand_id
             LEFT JOIN hrms_users rec ON rec.id=j.recruiter_user_id AND rec.brand_id=j.brand_id
             WHERE a.brand_id=? AND a.id=? LIMIT 1",
            array($brandId, $applicationId)
        );
    }

    public function getCaseByApplication($brandId, int $applicationId): array
    {
        if (!$this->schemaReady() || \App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $applicationId <= 0) { return array(); }
        return $this->fetchOne(
            'SELECT * FROM hrms_recruitment_pre_offer_cases WHERE brand_id=? AND application_id=? LIMIT 1',
            array($brandId, $applicationId)
        );
    }

    public function getCaseById($brandId, int $caseId): array
    {
        if (!$this->schemaReady() || \App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $caseId <= 0) { return array(); }
        return $this->fetchOne(
            'SELECT * FROM hrms_recruitment_pre_offer_cases WHERE brand_id=? AND id=? LIMIT 1',
            array($brandId, $caseId)
        );
    }

    public function ensureCase(array $application, int $actorUserId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($application['brand_id'] ?? '');
        $applicationId = (int)($application['application_id'] ?? $application['id'] ?? 0);
        $existing = $this->getCaseByApplication($brandId, $applicationId);
        if (!empty($existing)) { return $existing; }

        $id = $this->insertRow('hrms_recruitment_pre_offer_cases', array(
            'brand_id' => $brandId,
            'application_id' => $applicationId,
            'candidate_id' => (int)($application['candidate_id'] ?? 0),
            'job_id' => (int)($application['job_id'] ?? 0),
            'status' => 'draft',
            'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ));
        if ($id <= 0) { throw new \RuntimeException('Unable to create the pre-offer preparation record.'); }
        return $this->getCaseById($brandId, $id);
    }

    public function updatePreparation($brandId, int $caseId, ?string $deadline, ?string $instructions): array
    {
        $ok = $this->updateRows('hrms_recruitment_pre_offer_cases', array(
            'submission_deadline' => $deadline,
            'instructions' => $instructions,
            'updated_at' => $this->now(),
        ), array('brand_id'=>$brandId, 'id'=>$caseId));
        if (!$ok) { throw new \RuntimeException('Unable to save the pre-offer preparation.'); }
        return $this->getCaseById($brandId, $caseId);
    }

    public function requirements($brandId, int $caseId): array
    {
        if (!$this->schemaReady() || $caseId <= 0) { return array(); }
        return $this->fetchAll(
            'SELECT * FROM hrms_recruitment_pre_offer_documents WHERE brand_id=? AND pre_offer_case_id=? ORDER BY sort_order,id',
            array($brandId, $caseId)
        );
    }

    public function getRequirementById($brandId, int $caseId, int $documentId): array
    {
        if (!$this->schemaReady() || \App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $caseId <= 0 || $documentId <= 0) { return array(); }
        return $this->fetchOne(
            'SELECT * FROM hrms_recruitment_pre_offer_documents WHERE brand_id=? AND pre_offer_case_id=? AND id=? LIMIT 1',
            array($brandId, $caseId, $documentId)
        );
    }

    public function replaceRequirements($brandId, int $caseId, array $requirements): array
    {
        if (empty($this->getCaseById($brandId, $caseId))) {
            throw new \InvalidArgumentException('Pre-offer preparation was not found.');
        }

        if (!$this->executeStatement(
            'DELETE FROM hrms_recruitment_pre_offer_documents WHERE brand_id=? AND pre_offer_case_id=?',
            array($brandId, $caseId)
        )) {
            throw new \RuntimeException('Unable to refresh the pre-offer document checklist.');
        }

        $sort = 10;
        foreach ($requirements as $row) {
            $key = trim((string)($row['key'] ?? ''));
            $label = trim((string)($row['label'] ?? ''));
            if ($key === '' || $label === '') { continue; }
            $id = $this->insertRow('hrms_recruitment_pre_offer_documents', array(
                'brand_id' => $brandId,
                'pre_offer_case_id' => $caseId,
                'document_key' => $key,
                'document_label' => $label,
                'is_required' => !empty($row['is_required']) ? 1 : 0,
                'sort_order' => $sort,
                'status' => 'missing',
                'created_at' => $this->now(),
                'updated_at' => $this->now(),
            ));
            if ($id <= 0) { throw new \RuntimeException('Unable to save a required document.'); }
            $sort += 10;
        }
        return $this->requirements($brandId, $caseId);
    }

    public function setLoi($brandId, int $caseId, array $file, int $actorUserId): array
    {
        $case = $this->getCaseById($brandId, $caseId);
        if (empty($case)) { throw new \InvalidArgumentException('Pre-offer preparation was not found.'); }

        $version = max(0, (int)($case['loi_version'] ?? 0)) + 1;
        $ok = $this->updateRows('hrms_recruitment_pre_offer_cases', array(
            'loi_storage_path' => $file['storage_path'] ?? null,
            'loi_original_name' => $file['original_name'] ?? null,
            'loi_mime_type' => $file['mime_type'] ?? 'application/pdf',
            'loi_size_bytes' => (int)($file['size_bytes'] ?? 0),
            'loi_sha256' => $file['sha256'] ?? null,
            'loi_version' => $version,
            'loi_uploaded_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'loi_uploaded_at' => $this->now(),
            'updated_at' => $this->now(),
        ), array('brand_id'=>$brandId, 'id'=>$caseId));
        if (!$ok) { throw new \RuntimeException('Unable to save the LOI metadata.'); }
        return $this->getCaseById($brandId, $caseId);
    }

    public function setStatus($brandId, int $caseId, string $status): array
    {
        $allowed = array('draft','prepared','sent','candidate_submitted','correction_requested','verified');
        $status = in_array($status, $allowed, true) ? $status : 'draft';
        $this->updateRows('hrms_recruitment_pre_offer_cases', array(
            'status'=>$status,
            'updated_at'=>$this->now(),
        ), array('brand_id'=>$brandId,'id'=>$caseId));
        return $this->getCaseById($brandId, $caseId);
    }

    public function markSent($brandId, int $caseId, int $actorUserId): array
    {
        $case = $this->getCaseById($brandId, $caseId);
        if (empty($case)) { throw new \InvalidArgumentException('Pre-offer preparation was not found.'); }
        $ok = $this->updateRows('hrms_recruitment_pre_offer_cases', array(
            'status'=>'sent',
            'loi_sent_at'=>$this->now(),
            'loi_sent_by_user_id'=>$actorUserId > 0 ? $actorUserId : null,
            'loi_send_count'=>max(0, (int)($case['loi_send_count'] ?? 0)) + 1,
            'updated_at'=>$this->now(),
        ), array('brand_id'=>$brandId,'id'=>$caseId));
        if (!$ok) { throw new \RuntimeException('Unable to mark the LOI as sent.'); }
        return $this->getCaseById($brandId, $caseId);
    }

    public function markCandidateDocumentUploaded($brandId, int $caseId, int $documentId, array $file): array
    {
        $row = $this->getRequirementById($brandId, $caseId, $documentId);
        if (empty($row)) { throw new \InvalidArgumentException('Requested document was not found.'); }
        $ok = $this->updateRows('hrms_recruitment_pre_offer_documents', array(
            'candidate_storage_path'=>$file['storage_path'] ?? null,
            'candidate_original_name'=>$file['original_name'] ?? null,
            'candidate_mime_type'=>$file['mime_type'] ?? null,
            'candidate_size_bytes'=>(int)($file['size_bytes'] ?? 0),
            'candidate_sha256'=>$file['sha256'] ?? null,
            'candidate_uploaded_at'=>$this->now(),
            'candidate_submitted_at'=>null,
            'status'=>'uploaded',
            'review_note'=>null,
            'reviewed_by_user_id'=>null,
            'reviewed_at'=>null,
            'updated_at'=>$this->now(),
        ), array('brand_id'=>$brandId,'pre_offer_case_id'=>$caseId,'id'=>$documentId));
        if (!$ok) { throw new \RuntimeException('Unable to save the uploaded candidate document.'); }
        return $this->getRequirementById($brandId, $caseId, $documentId);
    }

    public function markCandidateSubmitted($brandId, int $caseId): array
    {
        $now = $this->now();
        $this->executeStatement(
            "UPDATE hrms_recruitment_pre_offer_documents SET status='submitted',candidate_submitted_at=?,updated_at=?
             WHERE brand_id=? AND pre_offer_case_id=? AND candidate_storage_path IS NOT NULL AND candidate_storage_path<>''
               AND status NOT IN ('verified','not_applicable')",
            array($now,$now,$brandId,$caseId)
        );
        $ok = $this->updateRows('hrms_recruitment_pre_offer_cases', array(
            'status'=>'candidate_submitted','candidate_submitted_at'=>$now,'updated_at'=>$now,
        ), array('brand_id'=>$brandId,'id'=>$caseId));
        if (!$ok) { throw new \RuntimeException('Unable to submit candidate documents.'); }
        return $this->getCaseById($brandId, $caseId);
    }

    public function reviewDocument($brandId, int $caseId, int $documentId, string $status, string $note, int $actorUserId): array
    {
        if (!$this->phase3SchemaReady()) { throw new \RuntimeException('Pre-offer Phase 3 database migration is not installed.'); }
        $status = strtolower(trim($status));
        if (!in_array($status, array('verified','rejected','not_applicable'), true)) {
            throw new \InvalidArgumentException('Choose Verify, Reject, or Not Applicable.');
        }
        $row = $this->getRequirementById($brandId, $caseId, $documentId);
        if (empty($row)) { throw new \InvalidArgumentException('Requested document was not found.'); }
        if ($status === 'verified' && trim((string)($row['candidate_storage_path'] ?? '')) === '') {
            throw new \InvalidArgumentException('A document must be uploaded before it can be verified.');
        }
        if ($status === 'rejected' && trim((string)($row['candidate_storage_path'] ?? '')) === '') {
            throw new \InvalidArgumentException('There is no uploaded document to reject.');
        }
        if (in_array($status, array('rejected','not_applicable'), true) && trim($note) === '') {
            throw new \InvalidArgumentException($status === 'rejected' ? 'Enter the reason this document was rejected.' : 'Enter why this document is not applicable.');
        }
        $ok = $this->updateRows('hrms_recruitment_pre_offer_documents', array(
            'status'=>$status,
            'review_note'=>trim($note) !== '' ? trim($note) : null,
            'reviewed_by_user_id'=>$actorUserId > 0 ? $actorUserId : null,
            'reviewed_at'=>$this->now(),
            'updated_at'=>$this->now(),
        ), array('brand_id'=>$brandId,'pre_offer_case_id'=>$caseId,'id'=>$documentId));
        if (!$ok) { throw new \RuntimeException('Unable to save the document review.'); }
        return $this->getRequirementById($brandId, $caseId, $documentId);
    }

    public function requirementsReady($brandId, int $caseId): bool
    {
        if (!$this->phase3SchemaReady() || \App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $caseId <= 0) { return false; }
        $row = $this->fetchOne(
            "SELECT COUNT(*) total_required,
                    SUM(CASE WHEN status NOT IN ('verified','not_applicable') THEN 1 ELSE 0 END) pending_required
             FROM hrms_recruitment_pre_offer_documents
             WHERE brand_id=? AND pre_offer_case_id=? AND is_required=1",
            array($brandId,$caseId)
        );
        return (int)($row['total_required'] ?? 0) > 0 && (int)($row['pending_required'] ?? 0) === 0;
    }

    public function setCaseStatus($brandId, int $caseId, string $status, int $actorUserId = 0): array
    {
        $allowed = array('draft','prepared','sent','candidate_submitted','correction_requested','verified');
        if (!in_array($status, $allowed, true)) { throw new \InvalidArgumentException('Invalid pre-offer verification status.'); }
        $data = array('status'=>$status,'updated_at'=>$this->now());
        if ($status === 'verified') {
            $data['verified_at'] = $this->now();
            $data['verified_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
        } elseif ($this->phase3SchemaReady()) {
            $data['verified_at'] = null;
            $data['verified_by_user_id'] = null;
        }
        $ok = $this->updateRows('hrms_recruitment_pre_offer_cases', $data, array('brand_id'=>$brandId,'id'=>$caseId));
        if (!$ok) { throw new \RuntimeException('Unable to update pre-offer verification status.'); }
        return $this->getCaseById($brandId, $caseId);
    }

    public function offerReady($brandId, int $applicationId): bool
    {
        if (!$this->phase3SchemaReady()) { return false; }
        $case = $this->getCaseByApplication($brandId, $applicationId);
        if (empty($case) || (string)($case['status'] ?? '') !== 'verified') { return false; }
        return $this->requirementsReady($brandId, (int)$case['id']);
    }

    public function revokeActiveTokens($brandId, int $caseId): void
    {
        if (!$this->tableExists('hrms_recruitment_pre_offer_tokens')) { return; }
        $this->executeStatement(
            "UPDATE hrms_recruitment_pre_offer_tokens SET status='revoked',revoked_at=?,updated_at=?
             WHERE brand_id=? AND pre_offer_case_id=? AND status='active'",
            array($this->now(),$this->now(),$brandId,$caseId)
        );
    }

    public function createToken($brandId, int $caseId, array $application, array $case, string $tokenHash, string $expiresAt, int $actorUserId): int
    {
        if (!$this->phase2SchemaReady()) { throw new \RuntimeException('Pre-offer Phase 2 database migration is not installed.'); }
        return $this->insertRow('hrms_recruitment_pre_offer_tokens', array(
            'brand_id'=>$brandId,
            'pre_offer_case_id'=>$caseId,
            'application_id'=>(int)($application['application_id'] ?? 0),
            'candidate_id'=>(int)($application['candidate_id'] ?? 0),
            'token_hash'=>$tokenHash,
            'status'=>'active',
            'expires_at'=>$expiresAt,
            'loi_storage_path'=>(string)($case['loi_storage_path'] ?? ''),
            'loi_original_name'=>(string)($case['loi_original_name'] ?? 'Letter-of-Intent.pdf'),
            'loi_mime_type'=>(string)($case['loi_mime_type'] ?? 'application/pdf'),
            'loi_sha256'=>$case['loi_sha256'] ?? null,
            'loi_version'=>max(1,(int)($case['loi_version'] ?? 1)),
            'created_by_user_id'=>$actorUserId > 0 ? $actorUserId : null,
            'created_at'=>$this->now(),
            'updated_at'=>$this->now(),
        ));
    }

    public function setTokenOutboxId(int $tokenId, int $outboxId): void
    {
        if ($tokenId <= 0 || $outboxId <= 0) { return; }
        $this->updateRows('hrms_recruitment_pre_offer_tokens', array('outbox_id'=>$outboxId,'updated_at'=>$this->now()), array('id'=>$tokenId));
    }

    public function resolveToken(string $rawToken, bool $touch = true): array
    {
        if (!$this->phase2SchemaReady()) { return array(); }
        $rawToken = trim($rawToken);
        if ($rawToken === '' || strlen($rawToken) < 40) { return array(); }
        $hash = hash('sha256', $rawToken);
        $row = $this->fetchOne(
            "SELECT t.*, pc.status AS case_status, pc.submission_deadline, pc.instructions, pc.candidate_submitted_at,
                    a.application_status,
                    c.display_name AS candidate_name,c.first_name AS candidate_first_name,c.email AS candidate_email,
                    j.job_title,j.job_code,d.department_name,b.branch_name,br.name AS company_name
             FROM hrms_recruitment_pre_offer_tokens t
             INNER JOIN hrms_recruitment_pre_offer_cases pc ON pc.id=t.pre_offer_case_id AND pc.brand_id=t.brand_id
             INNER JOIN hrms_recruitment_applications a ON a.id=t.application_id AND a.brand_id=t.brand_id
             INNER JOIN hrms_recruitment_candidates c ON c.id=t.candidate_id AND c.brand_id=t.brand_id
             INNER JOIN hrms_recruitment_jobs j ON j.id=a.job_id AND j.brand_id=t.brand_id
             LEFT JOIN hrms_departments d ON d.id=j.department_id AND d.brand_id=j.brand_id
             LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id=j.branch_id AND b.brand_id=j.brand_id
             LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".brands br ON br.brand_id = t.brand_id
             WHERE t.token_hash=? AND t.status='active' AND t.expires_at>=? LIMIT 1",
            array($hash,$this->now())
        );
        if (!empty($row) && $touch) {
            $this->updateRows('hrms_recruitment_pre_offer_tokens', array(
                'access_count'=>max(0,(int)($row['access_count'] ?? 0))+1,
                'last_access_at'=>$this->now(),'updated_at'=>$this->now(),
            ), array('id'=>(int)$row['id']));
        }
        return $row;
    }

    public function tokenById(int $tokenId, bool $touch = false): array
    {
        if (!$this->phase2SchemaReady() || $tokenId <= 0) { return array(); }
        $row = $this->fetchOne(
            "SELECT t.*, pc.status AS case_status, pc.submission_deadline, pc.instructions, pc.candidate_submitted_at,
                    a.application_status,
                    c.display_name AS candidate_name,c.first_name AS candidate_first_name,c.email AS candidate_email,
                    j.job_title,j.job_code,d.department_name,b.branch_name,br.name AS company_name
             FROM hrms_recruitment_pre_offer_tokens t
             INNER JOIN hrms_recruitment_pre_offer_cases pc ON pc.id=t.pre_offer_case_id AND pc.brand_id=t.brand_id
             INNER JOIN hrms_recruitment_applications a ON a.id=t.application_id AND a.brand_id=t.brand_id
             INNER JOIN hrms_recruitment_candidates c ON c.id=t.candidate_id AND c.brand_id=t.brand_id
             INNER JOIN hrms_recruitment_jobs j ON j.id=a.job_id AND j.brand_id=t.brand_id
             LEFT JOIN hrms_departments d ON d.id=j.department_id AND d.brand_id=j.brand_id
             LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id=j.branch_id AND b.brand_id=j.brand_id
             LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".brands br ON br.brand_id = t.brand_id
             WHERE t.id=? AND t.status='active' AND t.expires_at>=? LIMIT 1",
            array($tokenId,$this->now())
        );
        if (!empty($row) && $touch) {
            $this->updateRows('hrms_recruitment_pre_offer_tokens', array(
                'access_count'=>max(0,(int)($row['access_count'] ?? 0))+1,
                'last_access_at'=>$this->now(),'updated_at'=>$this->now(),
            ), array('id'=>$tokenId));
        }
        return $row;
    }
}
