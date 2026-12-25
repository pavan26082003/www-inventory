<?php

namespace App\Models\HRMS\Recruitment;

use App\Models\HRMS\HRMSBaseModel;

/**
 * Shared Recruitment persistence helpers.
 * PHP 7.4 compatible.
 */
class RecruitmentBaseModel extends HRMSBaseModel
{
    /** Allow focused Recruitment models/services to share one DB connection for transactions. */
    public function __construct(?\mysqli $connection = null)
    {
        if ($connection instanceof \mysqli) {
            $this->db = $connection;
            return;
        }
        parent::__construct();
    }

    public function getHiringRequestById($brandId, int $requestId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $requestId <= 0) {
            return array();
        }

        return $this->fetchOne(
            "SELECT hr.*, d.department_name, des.designation_name, b.branch_name,
                    u.display_name AS requested_by_name,
                    hm.display_name AS hiring_manager_name,
                    rec.display_name AS recruiter_name,
                    rep.display_name AS replacement_for_name,
                    rep.employee_code AS replacement_for_employee_code,
                    (SELECT j.id FROM hrms_recruitment_jobs j
                     WHERE j.brand_id = hr.brand_id AND j.hiring_request_id = hr.id
                     ORDER BY j.id DESC LIMIT 1) AS converted_job_id
             FROM hrms_hiring_requests hr
             LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id = hr.branch_id AND b.brand_id = hr.brand_id
             LEFT JOIN hrms_departments d ON d.id = hr.department_id AND d.brand_id = hr.brand_id
             LEFT JOIN hrms_designations des ON des.id = hr.designation_id AND des.brand_id = hr.brand_id
             LEFT JOIN hrms_users u ON u.id = hr.requested_by_user_id AND u.brand_id = hr.brand_id
             LEFT JOIN hrms_users hm ON hm.id = hr.hiring_manager_user_id AND hm.brand_id = hr.brand_id
             LEFT JOIN hrms_users rec ON rec.id = hr.recruiter_user_id AND rec.brand_id = hr.brand_id
             LEFT JOIN hrms_users rep ON rep.id = hr.replacement_for_user_id AND rep.brand_id = hr.brand_id
             WHERE hr.brand_id = ? AND hr.id = ? LIMIT 1",
            array($brandId, $requestId)
        );
    }

    public function getJobById($brandId, int $jobId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $jobId <= 0) {
            return array();
        }

        return $this->fetchOne(
            "SELECT j.*, d.department_name, des.designation_name, b.branch_name,
                    hr.request_title AS source_request_title,
                    hr.is_plan_exception AS source_is_plan_exception,
                    hr.exception_type AS source_exception_type
             FROM hrms_recruitment_jobs j
             LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id = j.branch_id AND b.brand_id = j.brand_id
             LEFT JOIN hrms_departments d ON d.id = j.department_id AND d.brand_id = j.brand_id
             LEFT JOIN hrms_designations des ON des.id = j.designation_id AND des.brand_id = j.brand_id
             LEFT JOIN hrms_hiring_requests hr ON hr.id = j.hiring_request_id AND hr.brand_id = j.brand_id
             WHERE j.brand_id = ? AND j.id = ? LIMIT 1",
            array($brandId, $jobId)
        );
    }

    public function createTimeline($brandId, string $entityType, int $entityId, string $actionKey, string $title, string $description, int $actorUserId = 0): bool
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $entityType === '' || $entityId <= 0 || $actionKey === '') {
            return false;
        }

        if (!$this->tableExists('hrms_talent_activity_timeline')) {
            return true;
        }

        return $this->insertRow('hrms_talent_activity_timeline', array(
            'brand_id' => $brandId,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'action_key' => $actionKey,
            'title' => $title,
            'description' => $description,
            'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'created_at' => $this->now(),
        )) > 0;
    }

    protected function tableExists(string $table): bool
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?",
            array($table)
        );
        return (int) ($row['total'] ?? 0) > 0;
    }

    protected function hasColumn(string $table, string $column): bool
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?",
            array($table, $column)
        );
        return (int) ($row['total'] ?? 0) > 0;
    }

    /**
     * @param mixed $value
     * @param array $allowed
     * @param mixed $fallback
     * @return mixed
     */
    protected function pickValue($value, array $allowed, $fallback)
    {
        if (is_string($value)) {
            $value = trim($value);
        }
        if (in_array($value, $allowed, true)) {
            return $value;
        }
        return $fallback;
    }

    /**
     * Keep hrms_recruitment_candidates.candidate_status as a compatibility
     * summary of the furthest active lifecycle reached across all applications.
     * Application status remains the authoritative workflow state.
     */
    protected function syncCandidateLifecycleStatus($brandId, int $candidateId): void
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $candidateId <= 0
            || !$this->tableExists('hrms_recruitment_applications')
            || !$this->tableExists('hrms_recruitment_candidates')) {
            return;
        }

        $rows = $this->fetchAll(
            'SELECT application_status FROM hrms_recruitment_applications WHERE brand_id=? AND candidate_id=? ORDER BY id DESC',
            array($brandId, $candidateId)
        );

        $rank = array(
            'hired' => 100,
            'onboarding' => 90,
            'offer_accepted' => 80,
            'offered' => 70,
            'selected' => 60,
            'final_review' => 55,
            'interview_completed' => 50,
            'interview_scheduled' => 45,
            'assessment' => 40,
            'shortlisted' => 35,
            'screening' => 30,
            'on_hold' => 25,
            'applied' => 20,
        );

        $bestStatus = 'new';
        $bestRank = -1;
        $hasRejected = false;
        $hasWithdrawn = false;
        foreach ($rows as $row) {
            $status = (string) ($row['application_status'] ?? '');
            if ($status === 'rejected') {
                $hasRejected = true;
                continue;
            }
            if ($status === 'withdrawn') {
                $hasWithdrawn = true;
                continue;
            }
            $value = $rank[$status] ?? -1;
            if ($value > $bestRank) {
                $bestRank = $value;
                $bestStatus = $status;
            }
        }
        if ($bestRank < 0) {
            $bestStatus = $hasRejected ? 'rejected' : ($hasWithdrawn ? 'withdrawn' : 'new');
        }

        $legacyMap = array(
            'applied' => 'new',
            'screening' => 'screening',
            'on_hold' => 'screening',
            'shortlisted' => 'shortlisted',
            'assessment' => 'shortlisted',
            'interview_scheduled' => 'interview',
            'interview_completed' => 'interview',
            'final_review' => 'interview',
            'selected' => 'selected',
            'offered' => 'offered',
            'offer_accepted' => 'offer_accepted',
            'onboarding' => 'onboarding',
            'hired' => 'hired',
            'rejected' => 'rejected',
            'withdrawn' => 'withdrawn',
            'new' => 'new',
        );

        $this->updateRows(
            'hrms_recruitment_candidates',
            array('candidate_status' => $legacyMap[$bestStatus] ?? 'new', 'updated_at' => $this->now()),
            array('brand_id' => $brandId, 'id' => $candidateId)
        );
    }

    /** Sync candidate compatibility state after a workflow component updates one application. */
    protected function syncCandidateLifecycleForApplication($brandId, int $applicationId): void
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $applicationId <= 0 || !$this->tableExists('hrms_recruitment_applications')) {
            return;
        }
        $row = $this->fetchOne(
            'SELECT candidate_id FROM hrms_recruitment_applications WHERE brand_id=? AND id=? LIMIT 1',
            array($brandId, $applicationId)
        );
        $candidateId = (int) ($row['candidate_id'] ?? 0);
        if ($candidateId > 0) {
            $this->syncCandidateLifecycleStatus($brandId, $candidateId);
        }
    }
}
