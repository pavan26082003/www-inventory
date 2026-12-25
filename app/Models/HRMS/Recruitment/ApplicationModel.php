<?php

namespace App\Models\HRMS\Recruitment;

/** Application-centric recruitment pipeline persistence. */
class ApplicationModel extends RecruitmentBaseModel
{
    public function getById($brandId, int $applicationId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $applicationId <= 0) { return array(); }
        $inbox = $this->hasColumn('hrms_recruitment_applications', 'inbox_status') ? 'a.inbox_status' : "CASE WHEN a.application_status='applied' THEN 'new' ELSE 'accepted' END";
        $outcome = $this->hasColumn('hrms_recruitment_applications', 'outcome_classification') ? 'a.outcome_classification' : "'none'";
        $hasReferrals = $this->tableExists('hrms_recruitment_referrals');
        $referralSelect = $hasReferrals
            ? "r.id AS referral_id,r.eligibility_status AS referral_eligibility_status,r.eligibility_reason AS referral_eligibility_reason,ref.display_name AS referrer_name,ref.employee_code AS referrer_employee_code,"
            : "NULL AS referral_id,NULL AS referral_eligibility_status,NULL AS referral_eligibility_reason,NULL AS referrer_name,NULL AS referrer_employee_code,";
        $referralJoin = $hasReferrals
            ? " LEFT JOIN hrms_recruitment_referrals r ON r.brand_id=a.brand_id AND r.application_id=a.id LEFT JOIN hrms_users ref ON ref.id=r.referrer_user_id AND ref.brand_id=r.brand_id "
            : '';
        $deliverySelect = $this->tableExists('hrms_talent_email_logs')
            ? ", (SELECT l.send_status FROM hrms_talent_email_logs l WHERE l.brand_id=a.brand_id AND l.reference_type='recruitment_application' AND l.reference_id=a.id ORDER BY l.id DESC LIMIT 1) latest_delivery_status,
                 (SELECT l.send_message FROM hrms_talent_email_logs l WHERE l.brand_id=a.brand_id AND l.reference_type='recruitment_application' AND l.reference_id=a.id ORDER BY l.id DESC LIMIT 1) latest_delivery_message,
                 (SELECT l.created_at FROM hrms_talent_email_logs l WHERE l.brand_id=a.brand_id AND l.reference_type='recruitment_application' AND l.reference_id=a.id ORDER BY l.id DESC LIMIT 1) latest_delivery_at"
            : ', NULL latest_delivery_status,NULL latest_delivery_message,NULL latest_delivery_at';
        return $this->fetchOne(
            "SELECT a.*, {$inbox} AS inbox_status_resolved, {$outcome} AS outcome_classification_resolved,
                    c.display_name AS candidate_name, c.email, c.mobile, c.city, c.current_company, c.current_designation,
                    c.total_experience_years, c.expected_ctc, c.is_former_employee, c.rehire_eligibility,
                    c.resume_document_id AS candidate_resume_document_id,
                    j.job_title, j.job_code, j.status AS job_status, j.branch_id, j.department_id, j.designation_id,
                    hr.intake_json AS hiring_intake_json,
                    d.department_name, des.designation_name,
                    rec.display_name AS recruiter_name, hm.display_name AS hiring_manager_name,
                    {$referralSelect} 1 AS referral_select_guard {$deliverySelect}
             FROM hrms_recruitment_applications a
             INNER JOIN hrms_recruitment_candidates c ON c.id=a.candidate_id AND c.brand_id=a.brand_id
             INNER JOIN hrms_recruitment_jobs j ON j.id=a.job_id AND j.brand_id=a.brand_id
             LEFT JOIN hrms_hiring_requests hr ON hr.id=j.hiring_request_id AND hr.brand_id=j.brand_id
             LEFT JOIN hrms_departments d ON d.id=j.department_id AND d.brand_id=j.brand_id
             LEFT JOIN hrms_designations des ON des.id=j.designation_id AND des.brand_id=j.brand_id
             LEFT JOIN hrms_users rec ON rec.id=j.recruiter_user_id AND rec.brand_id=j.brand_id
             LEFT JOIN hrms_users hm ON hm.id=j.hiring_manager_user_id AND hm.brand_id=j.brand_id
             {$referralJoin}
             WHERE a.brand_id=? AND a.id=? LIMIT 1",
            array($brandId, $applicationId)
        );
    }

    public function listApplications($brandId, array $filters, string $scopeMode, int $actorUserId, bool $inboxOnly = false): array
    {
        $limit = $this->safeLimit($filters['limit'] ?? 120, 120, 300);
        $q = $this->safeString($filters['q'] ?? '');
        $jobId = (int) ($filters['job_id'] ?? 0);
        $status = $this->safeString($filters['status'] ?? '');
        $source = $this->safeString($filters['source'] ?? '');
        $where = 'a.brand_id=?'; $params = array($brandId);
        if ($inboxOnly) {
            if ($this->hasColumn('hrms_recruitment_applications', 'inbox_status')) { $where .= " AND a.inbox_status IN ('new','held')"; }
            else { $where .= " AND a.application_status='applied'"; }
        }
        if ($jobId > 0) { $where .= ' AND a.job_id=?'; $params[] = $jobId; }
        if ($status !== '' && $status !== 'all') { $where .= ' AND a.application_status=?'; $params[] = $status; }
        if ($source !== '' && $source !== 'all') { $where .= ' AND COALESCE(a.source_channel,c.source_channel,c.source)=?'; $params[] = $source; }
        if ($q !== '') {
            $like = '%' . $q . '%';
            $where .= ' AND (c.display_name LIKE ? OR c.email LIKE ? OR c.mobile LIKE ? OR j.job_title LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }
        $where .= $this->scopeSql($scopeMode, $actorUserId, $params);
        $inbox = $this->hasColumn('hrms_recruitment_applications', 'inbox_status') ? 'a.inbox_status' : "CASE WHEN a.application_status='applied' THEN 'new' ELSE 'accepted' END";
        $outcome = $this->hasColumn('hrms_recruitment_applications', 'outcome_classification') ? 'a.outcome_classification' : "'none'";
        $stageChanged = $this->hasColumn('hrms_recruitment_applications', 'stage_changed_at') ? 'a.stage_changed_at' : 'a.updated_at';
        $resume = $this->hasColumn('hrms_recruitment_applications', 'resume_document_id') ? 'a.resume_document_id' : 'c.resume_document_id';
        $hasReferrals = $this->tableExists('hrms_recruitment_referrals');
        $referralSelect = $hasReferrals
            ? "r.id AS referral_id,r.eligibility_status AS referral_eligibility_status,r.eligibility_reason AS referral_eligibility_reason,ref.display_name AS referrer_name,ref.employee_code AS referrer_employee_code,"
            : "NULL AS referral_id,NULL AS referral_eligibility_status,NULL AS referral_eligibility_reason,NULL AS referrer_name,NULL AS referrer_employee_code,";
        $referralJoin = $hasReferrals
            ? " LEFT JOIN hrms_recruitment_referrals r ON r.brand_id=a.brand_id AND r.application_id=a.id LEFT JOIN hrms_users ref ON ref.id=r.referrer_user_id AND ref.brand_id=r.brand_id "
            : '';
        $deliverySelect = $this->tableExists('hrms_talent_email_logs')
            ? ", (SELECT l.send_status FROM hrms_talent_email_logs l WHERE l.brand_id=a.brand_id AND l.reference_type='recruitment_application' AND l.reference_id=a.id ORDER BY l.id DESC LIMIT 1) latest_delivery_status,
                 (SELECT l.send_message FROM hrms_talent_email_logs l WHERE l.brand_id=a.brand_id AND l.reference_type='recruitment_application' AND l.reference_id=a.id ORDER BY l.id DESC LIMIT 1) latest_delivery_message,
                 (SELECT l.created_at FROM hrms_talent_email_logs l WHERE l.brand_id=a.brand_id AND l.reference_type='recruitment_application' AND l.reference_id=a.id ORDER BY l.id DESC LIMIT 1) latest_delivery_at"
            : ', NULL latest_delivery_status,NULL latest_delivery_message,NULL latest_delivery_at';

        return $this->fetchAll(
            "SELECT a.*, {$inbox} AS inbox_status_resolved, {$outcome} AS outcome_classification_resolved,
                    {$stageChanged} AS stage_changed_at_resolved, {$resume} AS resume_document_id_resolved,
                    c.display_name AS candidate_name, c.email, c.mobile, c.current_company, c.current_designation,
                    c.total_experience_years, c.is_former_employee, c.rehire_eligibility,
                    j.job_title, j.job_code, j.status AS job_status, d.department_name,
                    hr.intake_json AS hiring_intake_json,
                    rec.display_name AS recruiter_name, hm.display_name AS hiring_manager_name,
                    {$referralSelect} TIMESTAMPDIFF(DAY, COALESCE({$stageChanged},a.applied_at), NOW()) AS stage_age_days
                    {$deliverySelect}
             FROM hrms_recruitment_applications a
             INNER JOIN hrms_recruitment_candidates c ON c.id=a.candidate_id AND c.brand_id=a.brand_id
             INNER JOIN hrms_recruitment_jobs j ON j.id=a.job_id AND j.brand_id=a.brand_id
             LEFT JOIN hrms_hiring_requests hr ON hr.id=j.hiring_request_id AND hr.brand_id=j.brand_id
             LEFT JOIN hrms_departments d ON d.id=j.department_id AND d.brand_id=j.brand_id
             LEFT JOIN hrms_users rec ON rec.id=j.recruiter_user_id AND rec.brand_id=j.brand_id
             LEFT JOIN hrms_users hm ON hm.id=j.hiring_manager_user_id AND hm.brand_id=j.brand_id
             {$referralJoin}
             WHERE {$where}
             ORDER BY " . ($inboxOnly ? 'a.applied_at ASC' : "FIELD(a.application_status,'applied','screening','shortlisted','assessment','interview_scheduled','interview_completed','final_review','selected','on_hold','rejected','withdrawn','offered','offer_accepted','onboarding','hired'), COALESCE({$stageChanged},a.applied_at) ASC") . "
             LIMIT {$limit}",
            $params
        );
    }

    /**
     * Application Inbox combines canonical applications with pending job-specific
     * public candidate submissions. Pending submissions remain identity-resolution
     * records until Recruitment converts them into a candidate + application.
     */
    public function listInbox($brandId, array $filters, string $scopeMode, int $actorUserId): array
    {
        $rows = $this->listApplications($brandId, $filters, $scopeMode, $actorUserId, true);
        $pending = $this->listPendingPublicSubmissions($brandId, $filters, $scopeMode, $actorUserId);
        $rows = array_merge($rows, $pending);
        usort($rows, static function (array $a, array $b): int {
            $left = strtotime((string) ($a['applied_at'] ?? $a['created_at'] ?? '')) ?: 0;
            $right = strtotime((string) ($b['applied_at'] ?? $b['created_at'] ?? '')) ?: 0;
            return $left <=> $right;
        });
        $limit = $this->safeLimit($filters['limit'] ?? 120, 120, 300);
        return array_slice($rows, 0, $limit);
    }

    public function countPendingPublicSubmissions($brandId, string $scopeMode, int $actorUserId): int
    {
        if (!$this->tableExists('hrms_public_form_submissions') || !$this->tableExists('hrms_public_form_links')) { return 0; }
        $params=array($brandId);
        $where="pfs.brand_id=? AND COALESCE(pfs.form_type,pfl.form_type)='candidate_application' AND pfs.status NOT IN ('rejected','converted')";
        if ($this->hasColumn('hrms_public_form_submissions','conversion_status')) { $where.=" AND COALESCE(pfs.conversion_status,'submitted') NOT IN ('rejected','converted')"; }
        $where.=$this->scopeSql($scopeMode,$actorUserId,$params);
        $row=$this->fetchOne(
            "SELECT COUNT(*) AS total
             FROM hrms_public_form_submissions pfs
             LEFT JOIN hrms_public_form_links pfl ON pfl.id=pfs.form_link_id AND pfl.brand_id=pfs.brand_id
             INNER JOIN hrms_recruitment_jobs j ON j.brand_id=pfs.brand_id AND j.id=COALESCE(
                CASE WHEN pfs.reference_type IN ('job','recruitment_job') THEN pfs.reference_id END,
                CASE WHEN pfl.reference_type IN ('job','recruitment_job') THEN pfl.reference_id END,
                CAST(JSON_UNQUOTE(JSON_EXTRACT(pfs.submission_json,'$.job_id')) AS UNSIGNED)
             )
             WHERE {$where}",
            $params
        );
        return (int)($row['total'] ?? 0);
    }

    public function latestCommunicationAttempt($brandId, int $applicationId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $applicationId <= 0 || !$this->tableExists('hrms_talent_email_logs')) {
            return array();
        }
        return $this->fetchOne(
            "SELECT id,recipient_email,send_status,send_message,context_json,created_at
             FROM hrms_talent_email_logs
             WHERE brand_id=? AND reference_type='recruitment_application' AND reference_id=?
             ORDER BY id DESC LIMIT 1",
            array($brandId, $applicationId)
        );
    }

    public function getPublicSubmission($brandId, int $submissionId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $submissionId <= 0 || !$this->tableExists('hrms_public_form_submissions')) { return array(); }
        return $this->fetchOne(
            "SELECT pfs.*, pfl.reference_type AS link_reference_type, pfl.reference_id AS link_reference_id,
                    pfl.form_type AS link_form_type, pfl.form_schema_json AS link_form_schema_json,
                    COALESCE(
                        CASE WHEN pfs.reference_type IN ('job','recruitment_job') THEN pfs.reference_id END,
                        CASE WHEN pfl.reference_type IN ('job','recruitment_job') THEN pfl.reference_id END,
                        CAST(JSON_UNQUOTE(JSON_EXTRACT(pfs.submission_json,'$.job_id')) AS UNSIGNED)
                    ) AS resolved_job_id
             FROM hrms_public_form_submissions pfs
             LEFT JOIN hrms_public_form_links pfl ON pfl.id=pfs.form_link_id AND pfl.brand_id=pfs.brand_id
             WHERE pfs.brand_id=? AND pfs.id=? LIMIT 1",
            array($brandId, $submissionId)
        );
    }

    public function canAccessPublicSubmission($brandId, int $submissionId, string $scopeMode, int $actorUserId): bool
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $submissionId <= 0 || !$this->tableExists('hrms_public_form_submissions')) { return false; }
        $params = array($brandId, $submissionId);
        $where = "pfs.brand_id=? AND pfs.id=? AND COALESCE(pfs.form_type,pfl.form_type)='candidate_application'";
        $where .= $this->scopeSql($scopeMode, $actorUserId, $params);
        $row = $this->fetchOne(
            "SELECT pfs.id
             FROM hrms_public_form_submissions pfs
             LEFT JOIN hrms_public_form_links pfl ON pfl.id=pfs.form_link_id AND pfl.brand_id=pfs.brand_id
             INNER JOIN hrms_recruitment_jobs j ON j.brand_id=pfs.brand_id AND j.id=COALESCE(
                CASE WHEN pfs.reference_type IN ('job','recruitment_job') THEN pfs.reference_id END,
                CASE WHEN pfl.reference_type IN ('job','recruitment_job') THEN pfl.reference_id END,
                CAST(JSON_UNQUOTE(JSON_EXTRACT(pfs.submission_json,'$.job_id')) AS UNSIGNED)
             )
             WHERE {$where} LIMIT 1",
            $params
        );
        return !empty($row);
    }

    public function getForCandidateJob($brandId, int $candidateId, int $jobId): array
    {
        return $this->fetchOne(
            'SELECT * FROM hrms_recruitment_applications WHERE brand_id=? AND candidate_id=? AND job_id=? LIMIT 1',
            array($brandId, $candidateId, $jobId)
        );
    }

    private function listPendingPublicSubmissions($brandId, array $filters, string $scopeMode, int $actorUserId): array
    {
        if (!$this->tableExists('hrms_public_form_submissions') || !$this->tableExists('hrms_public_form_links')) { return array(); }
        $q = $this->safeString($filters['q'] ?? '');
        $jobId = (int) ($filters['job_id'] ?? 0);
        $status = $this->safeString($filters['status'] ?? '');
        $source = $this->safeString($filters['source'] ?? '');
        if ($status !== '' && $status !== 'all' && $status !== 'applied') { return array(); }
        $where = "pfs.brand_id=? AND COALESCE(pfs.form_type,pfl.form_type)='candidate_application' AND pfs.status NOT IN ('rejected','converted')";
        if ($this->hasColumn('hrms_public_form_submissions','conversion_status')) { $where .= " AND COALESCE(pfs.conversion_status,'submitted') NOT IN ('rejected','converted')"; }
        $params = array($brandId);
        if ($jobId > 0) { $where .= ' AND j.id=?'; $params[] = $jobId; }
        if ($source !== '' && $source !== 'all') { $where .= ' AND COALESCE(pfs.source_channel,\'public_form\')=?'; $params[] = $source; }
        if ($q !== '') {
            $like = '%' . $q . '%';
            $where .= ' AND (pfs.submitted_name LIKE ? OR pfs.submitted_email LIKE ? OR pfs.submitted_mobile LIKE ? OR j.job_title LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }
        $where .= $this->scopeSql($scopeMode, $actorUserId, $params);
        $hasReferrals = $this->tableExists('hrms_recruitment_referrals');
        $referralSelect = $hasReferrals
            ? "r.id AS referral_id,r.eligibility_status AS referral_eligibility_status,r.eligibility_reason AS referral_eligibility_reason,ref.display_name AS referrer_name,ref.employee_code AS referrer_employee_code,"
            : "NULL AS referral_id,NULL AS referral_eligibility_status,NULL AS referral_eligibility_reason,NULL AS referrer_name,NULL AS referrer_employee_code,";
        $referralJoin = $hasReferrals
            ? " LEFT JOIN hrms_recruitment_referrals r ON r.brand_id=pfs.brand_id AND r.public_submission_id=pfs.id LEFT JOIN hrms_users ref ON ref.id=r.referrer_user_id AND ref.brand_id=r.brand_id "
            : '';
        return $this->fetchAll(
            "SELECT CONCAT('submission-',pfs.id) AS id, 'public_submission' AS record_type,
                    pfs.id AS submission_id, NULL AS candidate_id,
                    COALESCE(NULLIF(pfs.submitted_name,''),'Candidate submission') AS candidate_name,
                    pfs.submitted_email AS email, pfs.submitted_mobile AS mobile,
                    NULL AS current_company, NULL AS current_designation, NULL AS total_experience_years,
                    0 AS is_former_employee, 'unknown' AS rehire_eligibility,
                    j.id AS job_id, j.job_title, j.job_code, j.status AS job_status,
                    d.department_name, hr.intake_json AS hiring_intake_json,
                    COALESCE(pfs.source_channel,'public_form') AS source_channel,
                    pfs.source_link_id, pfs.source_campaign,
                    'applied' AS application_status, 'new' AS inbox_status_resolved,
                    pfs.created_at AS applied_at, pfs.created_at AS stage_changed_at_resolved,
                    TIMESTAMPDIFF(DAY,pfs.created_at,NOW()) AS stage_age_days,
                    rec.display_name AS recruiter_name, hm.display_name AS hiring_manager_name,
                    {$referralSelect} pfs.submission_json, pfs.status AS submission_status,
                    " . ($this->hasColumn('hrms_public_form_submissions','conversion_status') ? 'pfs.conversion_status' : "'submitted'") . " AS conversion_status
             FROM hrms_public_form_submissions pfs
             LEFT JOIN hrms_public_form_links pfl ON pfl.id=pfs.form_link_id AND pfl.brand_id=pfs.brand_id
             INNER JOIN hrms_recruitment_jobs j ON j.brand_id=pfs.brand_id AND j.id=COALESCE(
                CASE WHEN pfs.reference_type IN ('job','recruitment_job') THEN pfs.reference_id END,
                CASE WHEN pfl.reference_type IN ('job','recruitment_job') THEN pfl.reference_id END,
                CAST(JSON_UNQUOTE(JSON_EXTRACT(pfs.submission_json,'$.job_id')) AS UNSIGNED)
             )
             LEFT JOIN hrms_hiring_requests hr ON hr.id=j.hiring_request_id AND hr.brand_id=j.brand_id
             LEFT JOIN hrms_departments d ON d.id=j.department_id AND d.brand_id=j.brand_id
             LEFT JOIN hrms_users rec ON rec.id=j.recruiter_user_id AND rec.brand_id=j.brand_id
             LEFT JOIN hrms_users hm ON hm.id=j.hiring_manager_user_id AND hm.brand_id=j.brand_id
             {$referralJoin}
             WHERE {$where}
             ORDER BY pfs.created_at ASC, pfs.id ASC",
            $params
        );
    }

    public function createApplication($brandId, int $candidateId, int $jobId, array $payload): array
    {
        $existing = $this->fetchOne('SELECT id FROM hrms_recruitment_applications WHERE brand_id=? AND candidate_id=? AND job_id=? LIMIT 1', array($brandId,$candidateId,$jobId));
        if (!empty($existing)) { throw new \InvalidArgumentException('This candidate already has an application for the selected job.'); }
        $data = array(
            'brand_id'=>$brandId, 'job_id'=>$jobId, 'candidate_id'=>$candidateId,
            'application_status'=>'applied',
            'source_channel'=>$this->nullIfEmpty($payload['source_channel'] ?? $payload['source'] ?? 'manual'),
            'source_link_id'=>$this->positiveIntOrNullLocal($payload['source_link_id'] ?? null),
            'source_campaign'=>$this->nullIfEmpty($payload['source_campaign'] ?? ''),
            'applied_at'=>$this->now(), 'created_at'=>$this->now(), 'updated_at'=>$this->now(),
        );
        if ($this->hasColumn('hrms_recruitment_applications','inbox_status')) { $data['inbox_status']='new'; }
        if ($this->hasColumn('hrms_recruitment_applications','resume_document_id')) { $data['resume_document_id']=$this->positiveIntOrNullLocal($payload['resume_document_id'] ?? null); }
        if ($this->hasColumn('hrms_recruitment_applications','assigned_recruiter_user_id')) { $data['assigned_recruiter_user_id']=$this->positiveIntOrNullLocal($payload['assigned_recruiter_user_id'] ?? null); }
        if ($this->hasColumn('hrms_recruitment_applications','stage_changed_at')) { $data['stage_changed_at']=$this->now(); }
        $id = $this->insertRow('hrms_recruitment_applications',$data);
        if ($id<=0) { throw new \RuntimeException('Unable to create candidate application.'); }
        $this->syncCandidateLifecycleStatus($brandId, $candidateId);
        return $this->getById($brandId,$id);
    }

    public function updateStage($brandId, int $applicationId, string $status, int $actorUserId, array $extra = array()): array
    {
        $data = array('application_status'=>$status,'updated_at'=>$this->now());
        if ($status==='selected') { $data['selected_at']=$this->now(); }
        if ($this->hasColumn('hrms_recruitment_applications','stage_changed_at')) { $data['stage_changed_at']=$this->now(); }
        if ($this->hasColumn('hrms_recruitment_applications','stage_changed_by_user_id')) { $data['stage_changed_by_user_id']=$actorUserId>0?$actorUserId:null; }
        if ($this->hasColumn('hrms_recruitment_applications','inbox_status') && !in_array($status,array('applied','on_hold'),true)) { $data['inbox_status']='accepted'; }
        if (!empty($extra['disposition_reason']) && $this->hasColumn('hrms_recruitment_applications','disposition_reason')) { $data['disposition_reason']=$extra['disposition_reason']; }
        if (!$this->updateRows('hrms_recruitment_applications',$data,array('id'=>$applicationId,'brand_id'=>$brandId))) { throw new \RuntimeException('Unable to update application stage.'); }
        $this->syncCandidateLifecycleForApplication($brandId, $applicationId);
        return $this->getById($brandId,$applicationId);
    }

    public function reject($brandId, int $applicationId, string $reason, int $actorUserId): array
    {
        $data=array('application_status'=>'rejected','rejected_at'=>$this->now(),'rejection_reason'=>$reason,'updated_at'=>$this->now());
        if ($this->hasColumn('hrms_recruitment_applications','inbox_status')) { $data['inbox_status']='rejected'; }
        if ($this->hasColumn('hrms_recruitment_applications','stage_changed_at')) { $data['stage_changed_at']=$this->now(); }
        if ($this->hasColumn('hrms_recruitment_applications','stage_changed_by_user_id')) { $data['stage_changed_by_user_id']=$actorUserId>0?$actorUserId:null; }
        if ($this->hasColumn('hrms_recruitment_applications','disposition_reason')) { $data['disposition_reason']=$reason; }
        if ($this->hasColumn('hrms_recruitment_applications','outcome_classification')) { $data['outcome_classification']='not_proceeding'; }
        if (!$this->updateRows('hrms_recruitment_applications',$data,array('id'=>$applicationId,'brand_id'=>$brandId))) { throw new \RuntimeException('Unable to reject application.'); }
        $this->syncCandidateLifecycleForApplication($brandId, $applicationId);
        return $this->getById($brandId,$applicationId);
    }

    public function hold($brandId, int $applicationId, string $reason, int $actorUserId): array
    {
        $data=array('application_status'=>'on_hold','updated_at'=>$this->now());
        if ($this->hasColumn('hrms_recruitment_applications','inbox_status')) { $data['inbox_status']='held'; }
        if ($this->hasColumn('hrms_recruitment_applications','hold_reason')) { $data['hold_reason']=$reason; }
        if ($this->hasColumn('hrms_recruitment_applications','stage_changed_at')) { $data['stage_changed_at']=$this->now(); }
        if ($this->hasColumn('hrms_recruitment_applications','stage_changed_by_user_id')) { $data['stage_changed_by_user_id']=$actorUserId>0?$actorUserId:null; }
        if (!$this->updateRows('hrms_recruitment_applications',$data,array('id'=>$applicationId,'brand_id'=>$brandId))) { throw new \RuntimeException('Unable to place application on hold.'); }
        $this->syncCandidateLifecycleForApplication($brandId, $applicationId);
        return $this->getById($brandId,$applicationId);
    }

    public function canAccessApplication($brandId, int $applicationId, string $scopeMode, int $actorUserId): bool
    {
        $params=array($brandId,$applicationId);
        $where='a.brand_id=? AND a.id=?'.$this->scopeSql($scopeMode,$actorUserId,$params);
        $row=$this->fetchOne("SELECT a.id FROM hrms_recruitment_applications a INNER JOIN hrms_recruitment_jobs j ON j.id=a.job_id AND j.brand_id=a.brand_id WHERE {$where} LIMIT 1",$params);
        return !empty($row);
    }

    public function canAccessJob($brandId, int $jobId, string $scopeMode, int $actorUserId): bool
    {
        $params=array($brandId,$jobId);
        $where='j.brand_id=? AND j.id=?'.$this->scopeSql($scopeMode,$actorUserId,$params);
        $row=$this->fetchOne("SELECT j.id FROM hrms_recruitment_jobs j WHERE {$where} LIMIT 1",$params);
        return !empty($row);
    }

    public function getLatestForCandidate($brandId, int $candidateId): array
    {
        return $this->fetchOne('SELECT * FROM hrms_recruitment_applications WHERE brand_id=? AND candidate_id=? ORDER BY id DESC LIMIT 1',array($brandId,$candidateId));
    }

    public function getJob($brandId, int $jobId): array
    {
        return $this->fetchOne('SELECT * FROM hrms_recruitment_jobs WHERE brand_id=? AND id=? LIMIT 1',array($brandId,$jobId));
    }

    public function summary($brandId, string $scopeMode, int $actorUserId): array
    {
        $params=array($brandId); $where='a.brand_id=?'.$this->scopeSql($scopeMode,$actorUserId,$params);
        $row=$this->fetchOne(
            "SELECT COUNT(*) total,
                    SUM(a.application_status='applied') applied,
                    SUM(a.application_status IN ('screening','assessment')) screening,
                    SUM(a.application_status='shortlisted') shortlisted,
                    SUM(a.application_status IN ('interview_scheduled','interview_completed','final_review')) interview,
                    SUM(a.application_status IN ('assessment','interview_scheduled','interview_completed','final_review')) selection,
                    SUM(a.application_status IN ('final_review','selected')) decision,
                    SUM(a.application_status='selected') selected,
                    SUM(a.application_status IN ('offered','offer_accepted')) offered,
                    SUM(a.application_status IN ('onboarding','hired')) joining,
                    SUM(a.application_status='hired') hired,
                    SUM(a.application_status='on_hold') on_hold,
                    SUM(a.application_status='rejected') rejected
             FROM hrms_recruitment_applications a
             INNER JOIN hrms_recruitment_jobs j ON j.id=a.job_id AND j.brand_id=a.brand_id WHERE {$where}",
            $params
        );
        return $row ?: array();
    }

    private function scopeSql(string $scopeMode, int $actorUserId, array &$params): string
    {
        if ($scopeMode==='all') { return ''; }
        if ($actorUserId<=0) { return ' AND 1=0'; }
        if ($scopeMode==='department') { $params[]=$actorUserId; return " AND j.department_id=(SELECT hu.department_id FROM hrms_users hu WHERE hu.id=? AND hu.brand_id=j.brand_id LIMIT 1)"; }
        $params[]=$actorUserId; $params[]=$actorUserId;
        return ' AND (j.recruiter_user_id=? OR j.hiring_manager_user_id=?)';
    }

    private function positiveIntOrNullLocal($value)
    {
        if ($value===null || $value==='' || !is_numeric($value)) { return null; }
        $value=(int)$value; return $value>0?$value:null;
    }
}
