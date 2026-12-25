<?php

namespace App\Models\HRMS\Recruitment;

/**
 * RecruitmentReferralModel
 * Persistence for employee referral share links and application-level referral attribution.
 * PHP 7.4 compatible.
 */
class RecruitmentReferralModel extends RecruitmentBaseModel
{
    public function getPolicy($brandId): array
    {
        $defaults = array(
            'enabled' => true,
            'eligibility' => 'all_active_employees',
            'eligible_department_ids' => array(),
            'allow_self_referral' => false,
            'duplicate_window_days' => 180,
            'reward_enabled' => false,
            'reward_note' => '',
            'terms' => '',
        );
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || !$this->tableExists('hrms_recruitment_settings')) {
            return $defaults;
        }
        $row = $this->fetchOne(
            "SELECT value_json FROM hrms_recruitment_settings
             WHERE brand_id=? AND setting_group='referrals' AND setting_key='policy' AND status='active'
             LIMIT 1",
            array($brandId)
        );
        $saved = json_decode((string) ($row['value_json'] ?? '{}'), true);
        if (!is_array($saved)) { $saved = array(); }
        return array_merge($defaults, $saved);
    }

    public function getCareersSettings($brandId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || !$this->tableExists('hrms_recruitment_settings')) { return array(); }
        $row = $this->fetchOne(
            "SELECT value_json FROM hrms_recruitment_settings
             WHERE brand_id=? AND setting_group='careers' AND setting_key='page' AND status='active'
             LIMIT 1",
            array($brandId)
        );
        $value = json_decode((string) ($row['value_json'] ?? '{}'), true);
        return is_array($value) ? $value : array();
    }

    public function getEmployee($brandId, int $userId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $userId <= 0) { return array(); }
        return $this->fetchOne(
            "SELECT hu.id,hu.brand_id,hu.branch_id,hu.department_id,hu.designation_id,hu.employee_code,
                    hu.display_name,hu.work_email,hu.personal_email,hu.mobile,hu.user_type,hu.status,hu.employment_stage,
                    d.department_name,des.designation_name
             FROM hrms_users hu
             LEFT JOIN hrms_departments d ON d.id=hu.department_id AND d.brand_id=hu.brand_id
             LEFT JOIN hrms_designations des ON des.id=hu.designation_id AND des.brand_id=hu.brand_id
             WHERE hu.brand_id=? AND hu.id=? LIMIT 1",
            array($brandId, $userId)
        );
    }

    public function userCanManageReferrals($brandId, int $userId): bool
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $userId <= 0) { return false; }
        $row = $this->fetchOne(
            "SELECT ur.id
             FROM hrms_user_roles ur
             INNER JOIN hrms_roles ro ON ro.id=ur.role_id AND ro.status='active'
             LEFT JOIN hrms_role_permissions rp ON rp.role_id=ro.id
             LEFT JOIN hrms_permissions p ON p.id=rp.permission_id AND p.status='active'
             WHERE ur.brand_id=? AND ur.user_id=? AND ur.status='active'
               AND (ro.role_key IN ('admin','hr') OR p.permission_key IN ('recruitment.referrals.manage','recruitment.setup.manage','recruitment.manage'))
             LIMIT 1",
            array($brandId, $userId)
        );
        return !empty($row);
    }

    public function publicJobs($brandId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') { return array(); }
        return $this->fetchAll(
            "SELECT j.id,j.job_title,j.job_code,j.openings,j.employment_type,j.department_id,j.branch_id,
                    j.created_at,d.department_name,b.branch_name,des.designation_name,
                    sl.source_token,pfl.token AS form_token
             FROM hrms_recruitment_jobs j
             LEFT JOIN hrms_departments d ON d.id=j.department_id AND d.brand_id=j.brand_id
             LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id=j.branch_id AND b.brand_id=j.brand_id
             LEFT JOIN hrms_designations des ON des.id=j.designation_id AND des.brand_id=j.brand_id
             LEFT JOIN hrms_talent_job_source_links sl
               ON sl.brand_id=j.brand_id AND sl.job_id=j.id AND sl.source_channel='careers' AND sl.status='active'
             LEFT JOIN hrms_public_form_links pfl
               ON pfl.brand_id=j.brand_id AND pfl.id=sl.form_link_id AND pfl.status='active'
             WHERE j.brand_id=? AND j.status='open' AND j.is_public=1
             ORDER BY j.created_at DESC,j.id DESC",
            array($brandId)
        );
    }

    public function findShareLink($brandId, int $referrerUserId, string $linkKey): array
    {
        if (!$this->tableExists('hrms_recruitment_referral_links')) { return array(); }
        return $this->fetchOne(
            "SELECT * FROM hrms_recruitment_referral_links
             WHERE brand_id=? AND referrer_user_id=? AND link_key=? AND status='active' LIMIT 1",
            array($brandId, $referrerUserId, $linkKey)
        );
    }

    public function createShareLink($brandId, int $referrerUserId, ?string $employeeCode, ?int $jobId, string $linkType, string $linkKey, string $token): array
    {
        if (!$this->tableExists('hrms_recruitment_referral_links')) {
            throw new \InvalidArgumentException('Referral tables are missing. Run recruitment_referrals_v1.sql.');
        }
        $now = $this->now();
        $id = $this->insertRow('hrms_recruitment_referral_links', array(
            'brand_id' => $brandId,
            'referrer_user_id' => $referrerUserId,
            'referrer_employee_code' => $employeeCode !== '' ? $employeeCode : null,
            'job_id' => $jobId && $jobId > 0 ? $jobId : null,
            'link_type' => $linkType,
            'link_key' => $linkKey,
            'token' => $token,
            'status' => 'active',
            'click_count' => 0,
            'conversion_count' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        if ($id <= 0) { throw new \RuntimeException('Unable to create referral share link.'); }
        return $this->fetchOne('SELECT * FROM hrms_recruitment_referral_links WHERE id=? LIMIT 1', array($id));
    }

    public function getActiveLinkByToken(string $token): array
    {
        $token = trim($token);
        if ($token === '' || !$this->tableExists('hrms_recruitment_referral_links')) { return array(); }
        return $this->fetchOne(
            "SELECT rl.*,hu.display_name AS referrer_name,hu.status AS referrer_status,hu.department_id AS referrer_department_id,
                    hu.work_email AS referrer_work_email,hu.personal_email AS referrer_personal_email,
                    j.status AS job_status,j.is_public AS job_is_public
             FROM hrms_recruitment_referral_links rl
             INNER JOIN hrms_users hu ON hu.id=rl.referrer_user_id AND hu.brand_id=rl.brand_id
             LEFT JOIN hrms_recruitment_jobs j ON j.id=rl.job_id AND j.brand_id=rl.brand_id
             WHERE rl.token=? AND rl.status='active'
               AND (rl.expires_at IS NULL OR rl.expires_at>=NOW())
             LIMIT 1",
            array($token)
        );
    }

    public function trackClick(int $linkId): void
    {
        if ($linkId <= 0 || !$this->tableExists('hrms_recruitment_referral_links')) { return; }
        $this->executeStatement(
            "UPDATE hrms_recruitment_referral_links
             SET click_count=click_count+1,last_clicked_at=NOW(),updated_at=NOW()
             WHERE id=?",
            array($linkId)
        );
    }

    public function getReferralBySubmission($brandId, int $submissionId): array
    {
        if ($submissionId <= 0 || !$this->tableExists('hrms_recruitment_referrals')) { return array(); }
        return $this->fetchOne(
            'SELECT * FROM hrms_recruitment_referrals WHERE brand_id=? AND public_submission_id=? LIMIT 1',
            array($brandId, $submissionId)
        );
    }

    public function getReferralByApplication($brandId, int $applicationId): array
    {
        if ($applicationId <= 0 || !$this->tableExists('hrms_recruitment_referrals')) { return array(); }
        return $this->fetchOne(
            'SELECT * FROM hrms_recruitment_referrals WHERE brand_id=? AND application_id=? LIMIT 1',
            array($brandId, $applicationId)
        );
    }

    public function createSubmittedReferral($brandId, int $linkId, int $referrerUserId, ?string $employeeCode, int $submissionId, int $jobId, array $candidateSnapshot, string $eligibilityStatus = 'review_required', ?string $eligibilityReason = null): array
    {
        if (!$this->tableExists('hrms_recruitment_referrals')) {
            throw new \InvalidArgumentException('Referral tables are missing. Run recruitment_referrals_v1.sql.');
        }
        $existing = $this->getReferralBySubmission($brandId, $submissionId);
        if (!empty($existing)) { return $existing; }
        $now = $this->now();
        $id = $this->insertRow('hrms_recruitment_referrals', array(
            'brand_id' => $brandId,
            'referral_link_id' => $linkId,
            'referrer_user_id' => $referrerUserId,
            'referrer_employee_code' => $employeeCode !== '' ? $employeeCode : null,
            'public_submission_id' => $submissionId,
            'candidate_id' => null,
            'application_id' => null,
            'job_id' => $jobId > 0 ? $jobId : null,
            'candidate_name_snapshot' => $candidateSnapshot['name'] ?? null,
            'candidate_email_snapshot' => $candidateSnapshot['email'] ?? null,
            'candidate_mobile_snapshot' => $candidateSnapshot['mobile'] ?? null,
            'referral_status' => 'application_received',
            'eligibility_status' => $eligibilityStatus,
            'eligibility_reason' => $eligibilityReason,
            'reward_status' => 'not_applicable',
            'referred_at' => $now,
            'application_submitted_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        if ($id <= 0) { throw new \RuntimeException('Unable to record employee referral.'); }
        return $this->fetchOne('SELECT * FROM hrms_recruitment_referrals WHERE id=? LIMIT 1', array($id));
    }

    public function updateReferralConversion($brandId, int $referralId, int $candidateId, int $applicationId, string $status, string $eligibilityStatus, ?string $eligibilityReason): array
    {
        if ($referralId <= 0) { return array(); }
        $this->updateRows('hrms_recruitment_referrals', array(
            'candidate_id' => $candidateId > 0 ? $candidateId : null,
            'application_id' => $applicationId > 0 ? $applicationId : null,
            'referral_status' => $status,
            'eligibility_status' => $eligibilityStatus,
            'eligibility_reason' => $eligibilityReason,
            'updated_at' => $this->now(),
        ), array('brand_id' => $brandId, 'id' => $referralId));
        return $this->fetchOne('SELECT * FROM hrms_recruitment_referrals WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $referralId));
    }

    public function incrementConversion(int $linkId): void
    {
        if ($linkId <= 0 || !$this->tableExists('hrms_recruitment_referral_links')) { return; }
        $this->executeStatement(
            "UPDATE hrms_recruitment_referral_links
             SET conversion_count=conversion_count+1,last_converted_at=NOW(),updated_at=NOW()
             WHERE id=?",
            array($linkId)
        );
    }

    public function findPriorEligibleReferral($brandId, int $candidateId, int $windowDays, int $excludeReferralId = 0): array
    {
        if ($candidateId <= 0 || !$this->tableExists('hrms_recruitment_referrals')) { return array(); }
        $windowDays = max(0, $windowDays);
        $params = array($brandId, $candidateId);
        $where = "brand_id=? AND candidate_id=? AND eligibility_status='eligible'";
        if ($excludeReferralId > 0) { $where .= ' AND id<>?'; $params[] = $excludeReferralId; }
        if ($windowDays > 0) { $where .= ' AND referred_at>=DATE_SUB(NOW(), INTERVAL ' . (int) $windowDays . ' DAY)'; }
        return $this->fetchOne(
            "SELECT * FROM hrms_recruitment_referrals WHERE {$where} ORDER BY referred_at ASC,id ASC LIMIT 1",
            $params
        );
    }

    public function myReferrals($brandId, int $referrerUserId, int $limit = 100): array
    {
        if (!$this->tableExists('hrms_recruitment_referrals')) { return array(); }
        $limit = max(1, min(250, $limit));
        return $this->fetchAll(
            "SELECT r.id,r.job_id,r.candidate_id,r.application_id,r.public_submission_id,
                    COALESCE(c.display_name,r.candidate_name_snapshot,'Candidate') AS candidate_name,
                    COALESCE(c.email,r.candidate_email_snapshot) AS candidate_email,
                    j.job_title,j.job_code,r.referral_status,r.eligibility_status,r.eligibility_reason,r.reward_status,
                    r.referred_at,r.application_submitted_at,r.created_at,
                    a.application_status,
                    CASE
                      WHEN a.application_status IN ('hired','onboarding') THEN 'hired'
                      WHEN a.application_status IN ('offered','offer_accepted','selected') THEN 'offer_stage'
                      WHEN a.application_status IN ('rejected','withdrawn') THEN 'closed'
                      WHEN a.id IS NOT NULL THEN 'in_process'
                      ELSE 'application_received'
                    END AS employee_safe_status
             FROM hrms_recruitment_referrals r
             LEFT JOIN hrms_recruitment_candidates c ON c.id=r.candidate_id AND c.brand_id=r.brand_id
             LEFT JOIN hrms_recruitment_applications a ON a.id=r.application_id AND a.brand_id=r.brand_id
             LEFT JOIN hrms_recruitment_jobs j ON j.id=r.job_id AND j.brand_id=r.brand_id
             WHERE r.brand_id=? AND r.referrer_user_id=?
             ORDER BY r.created_at DESC,r.id DESC LIMIT {$limit}",
            array($brandId, $referrerUserId)
        );
    }

    public function linkStats($brandId, int $referrerUserId): array
    {
        if (!$this->tableExists('hrms_recruitment_referral_links')) { return array('clicks'=>0,'conversions'=>0); }
        $row = $this->fetchOne(
            "SELECT COALESCE(SUM(click_count),0) AS clicks,COALESCE(SUM(conversion_count),0) AS conversions
             FROM hrms_recruitment_referral_links WHERE brand_id=? AND referrer_user_id=? AND status='active'",
            array($brandId, $referrerUserId)
        );
        return $row ?: array('clicks'=>0,'conversions'=>0);
    }
}
