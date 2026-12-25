<?php

namespace App\Models\HRMS\Recruitment;

/**
 * Candidate person-profile model.
 * Application progression is intentionally owned by ApplicationModel.
 */
class CandidateModel extends RecruitmentBaseModel
{
    public function getById($brandId, int $candidateId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $candidateId <= 0) { return array(); }
        $lifecycle = $this->hasColumn('hrms_recruitment_candidates', 'candidate_lifecycle_status')
            ? 'c.candidate_lifecycle_status'
            : "CASE WHEN c.candidate_status='hired' THEN 'hired' WHEN c.candidate_status='withdrawn' THEN 'withdrawn' ELSE 'active' END";
        $priority = $this->hasColumn('hrms_recruitment_candidates', 'talent_priority') ? 'c.talent_priority' : "'none'";
        $duplicateOf = $this->hasColumn('hrms_recruitment_candidates', 'duplicate_of_candidate_id') ? 'c.duplicate_of_candidate_id' : 'NULL';

        return $this->fetchOne(
            "SELECT c.*, {$lifecycle} AS lifecycle_status_resolved, {$priority} AS talent_priority_resolved,
                    {$duplicateOf} AS duplicate_of_candidate_id_resolved,
                    u.display_name AS matched_employee_name, u.employee_code AS matched_employee_code,
                    d.department_name AS matched_employee_department,
                    des.designation_name AS matched_employee_designation,
                    er.exit_type AS matched_exit_type, er.status AS matched_exit_status,
                    er.approved_last_working_date AS matched_last_working_date,
                    er.rehire_eligibility AS matched_rehire_eligibility
             FROM hrms_recruitment_candidates c
             LEFT JOIN hrms_users u ON u.id = c.matched_hrms_user_id AND u.brand_id = c.brand_id
             LEFT JOIN hrms_departments d ON d.id = u.department_id
             LEFT JOIN hrms_designations des ON des.id = u.designation_id
             LEFT JOIN hrms_exit_records er ON er.id = c.matched_exit_record_id AND er.brand_id = c.brand_id
             WHERE c.brand_id = ? AND c.id = ? LIMIT 1",
            array($brandId, $candidateId)
        );
    }

    public function listDirectory($brandId, array $filters, string $scopeMode, int $actorUserId): array
    {
        $limit = $this->safeLimit($filters['limit'] ?? 100, 100, 250);
        $q = $this->safeString($filters['q'] ?? '');
        $priorityFilter = $this->safeString($filters['talent_priority'] ?? '');
        $talentPoolOnly = !empty($filters['talent_pool']);
        $former = $this->safeString($filters['former'] ?? '');
        $where = 'c.brand_id = ?';
        $params = array($brandId);

        if ($q !== '') {
            $like = '%' . $q . '%';
            $where .= ' AND (c.display_name LIKE ? OR c.email LIKE ? OR c.mobile LIKE ? OR c.current_company LIKE ? OR c.current_designation LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like);
        }
        if (($former === '0' || $former === '1')) {
            $where .= ' AND c.is_former_employee = ?';
            $params[] = (int) $former;
        }
        $hasTalentPriority = $this->hasColumn('hrms_recruitment_candidates', 'talent_priority');
        if ($talentPoolOnly) {
            if (!$hasTalentPriority) { return array(); }
            $where .= " AND c.talent_priority IN ('A','B','C')";
        }
        if ($priorityFilter !== '' && $hasTalentPriority) {
            $where .= ' AND c.talent_priority = ?';
            $params[] = $priorityFilter;
        }
        $scopeSql = $this->candidateScopeSql($scopeMode, $actorUserId, $params);
        $where .= $scopeSql;

        $lifecycle = $this->hasColumn('hrms_recruitment_candidates', 'candidate_lifecycle_status')
            ? 'c.candidate_lifecycle_status'
            : "CASE WHEN c.candidate_status='hired' THEN 'hired' WHEN c.candidate_status='withdrawn' THEN 'withdrawn' ELSE 'active' END";
        $priority = $hasTalentPriority ? 'c.talent_priority' : "'none'";
        $poolAddedAt = $this->hasColumn('hrms_recruitment_candidates', 'talent_pool_added_at') ? 'c.talent_pool_added_at' : 'NULL';
        $poolReason = $this->hasColumn('hrms_recruitment_candidates', 'talent_pool_reason') ? 'c.talent_pool_reason' : 'NULL';
        $poolApplicationId = $this->hasColumn('hrms_recruitment_candidates', 'talent_pool_application_id') ? 'c.talent_pool_application_id' : 'NULL';
        $poolJobTitle = $this->hasColumn('hrms_recruitment_candidates', 'talent_pool_application_id')
            ? "COALESCE((SELECT jtp.job_title FROM hrms_recruitment_applications atp INNER JOIN hrms_recruitment_jobs jtp ON jtp.id=atp.job_id AND jtp.brand_id=atp.brand_id WHERE atp.brand_id=c.brand_id AND atp.candidate_id=c.id AND atp.id=c.talent_pool_application_id LIMIT 1),(SELECT j2.job_title FROM hrms_recruitment_applications a3 LEFT JOIN hrms_recruitment_jobs j2 ON j2.id=a3.job_id AND j2.brand_id=a3.brand_id WHERE a3.brand_id=c.brand_id AND a3.candidate_id=c.id ORDER BY a3.id DESC LIMIT 1))"
            : "(SELECT j2.job_title FROM hrms_recruitment_applications a3 LEFT JOIN hrms_recruitment_jobs j2 ON j2.id=a3.job_id AND j2.brand_id=a3.brand_id WHERE a3.brand_id=c.brand_id AND a3.candidate_id=c.id ORDER BY a3.id DESC LIMIT 1)";
        $poolDepartmentName = $this->hasColumn('hrms_recruitment_candidates', 'talent_pool_application_id')
            ? "COALESCE((SELECT dtp.department_name FROM hrms_recruitment_applications atp INNER JOIN hrms_recruitment_jobs jtp ON jtp.id=atp.job_id AND jtp.brand_id=atp.brand_id LEFT JOIN hrms_departments dtp ON dtp.id=jtp.department_id AND dtp.brand_id=jtp.brand_id WHERE atp.brand_id=c.brand_id AND atp.candidate_id=c.id AND atp.id=c.talent_pool_application_id LIMIT 1),(SELECT d2.department_name FROM hrms_recruitment_applications a3 LEFT JOIN hrms_recruitment_jobs j2 ON j2.id=a3.job_id AND j2.brand_id=a3.brand_id LEFT JOIN hrms_departments d2 ON d2.id=j2.department_id AND d2.brand_id=j2.brand_id WHERE a3.brand_id=c.brand_id AND a3.candidate_id=c.id ORDER BY a3.id DESC LIMIT 1))"
            : "(SELECT d2.department_name FROM hrms_recruitment_applications a3 LEFT JOIN hrms_recruitment_jobs j2 ON j2.id=a3.job_id AND j2.brand_id=a3.brand_id LEFT JOIN hrms_departments d2 ON d2.id=j2.department_id AND d2.brand_id=j2.brand_id WHERE a3.brand_id=c.brand_id AND a3.candidate_id=c.id ORDER BY a3.id DESC LIMIT 1)";

        return $this->fetchAll(
            "SELECT c.id, c.display_name, c.first_name, c.last_name, c.email, c.mobile, c.city, c.candidate_status,
                    c.current_company, c.current_designation, c.total_experience_years,
                    c.is_former_employee, c.rehire_eligibility, c.resume_document_id,
                    {$lifecycle} AS candidate_lifecycle_status, {$priority} AS talent_priority,
                    {$poolAddedAt} AS talent_pool_added_at, {$poolReason} AS talent_pool_reason, {$poolApplicationId} AS talent_pool_application_id,
                    {$poolJobTitle} AS talent_pool_job_title, {$poolDepartmentName} AS talent_pool_department_name,
                    COUNT(DISTINCT a.id) AS application_count,
                    MAX(a.applied_at) AS last_applied_at,
                    (SELECT a2.id FROM hrms_recruitment_applications a2
                     WHERE a2.brand_id=c.brand_id AND a2.candidate_id=c.id ORDER BY a2.id DESC LIMIT 1) AS application_id,
                    (SELECT a2.job_id FROM hrms_recruitment_applications a2
                     WHERE a2.brand_id=c.brand_id AND a2.candidate_id=c.id ORDER BY a2.id DESC LIMIT 1) AS job_id,
                    (SELECT a2.application_status FROM hrms_recruitment_applications a2
                     WHERE a2.brand_id=c.brand_id AND a2.candidate_id=c.id ORDER BY a2.id DESC LIMIT 1) AS latest_application_status,
                    (SELECT j2.job_title FROM hrms_recruitment_applications a3
                     LEFT JOIN hrms_recruitment_jobs j2 ON j2.id=a3.job_id AND j2.brand_id=a3.brand_id
                     WHERE a3.brand_id=c.brand_id AND a3.candidate_id=c.id ORDER BY a3.id DESC LIMIT 1) AS latest_job_title
             FROM hrms_recruitment_candidates c
             LEFT JOIN hrms_recruitment_applications a ON a.brand_id=c.brand_id AND a.candidate_id=c.id
             WHERE {$where}
             GROUP BY c.id
             ORDER BY COALESCE(MAX(a.applied_at), c.updated_at, c.created_at) DESC, c.display_name ASC
             LIMIT {$limit}",
            $params
        );
    }

    public function createProfile($brandId, int $actorUserId, array $payload, array $formerMatch = array()): array
    {
        $displayName = $this->safeString($payload['display_name'] ?? '');
        $firstName = $this->safeString($payload['first_name'] ?? '');
        $lastName = $this->safeString($payload['last_name'] ?? '');
        if ($displayName === '') { $displayName = trim($firstName . ' ' . $lastName); }
        if ($displayName === '') { throw new \InvalidArgumentException('Candidate name is required.'); }
        $email = $this->nullIfEmpty($payload['email'] ?? '');
        $mobile = $this->nullIfEmpty($payload['mobile'] ?? '');
        if ($email === null && $mobile === null) { throw new \InvalidArgumentException('Candidate email or mobile is required.'); }

        $data = array(
            'brand_id' => $brandId,
            'first_name' => $firstName !== '' ? $firstName : $displayName,
            'last_name' => $lastName !== '' ? $lastName : null,
            'display_name' => $displayName,
            'email' => $email,
            'mobile' => $mobile,
            'city' => $this->nullIfEmpty($payload['city'] ?? ''),
            'current_company' => $this->nullIfEmpty($payload['current_company'] ?? ''),
            'current_designation' => $this->nullIfEmpty($payload['current_designation'] ?? ''),
            'total_experience_years' => $this->numericOrNull($payload['total_experience_years'] ?? null),
            'current_ctc' => $this->numericOrNull($payload['current_ctc'] ?? null),
            'expected_ctc' => $this->numericOrNull($payload['expected_ctc'] ?? null),
            'notice_period_days' => $this->positiveIntOrNullLocal($payload['notice_period_days'] ?? null),
            'source' => $this->normalizeSource($payload['source'] ?? 'manual'),
            'source_channel' => $this->nullIfEmpty($payload['source_channel'] ?? ''),
            'source_link_id' => $this->positiveIntOrNullLocal($payload['source_link_id'] ?? null),
            'source_campaign' => $this->nullIfEmpty($payload['source_campaign'] ?? ''),
            'candidate_status' => 'new',
            'is_former_employee' => !empty($formerMatch) ? 1 : 0,
            'matched_hrms_user_id' => !empty($formerMatch['user_id']) ? (int) $formerMatch['user_id'] : null,
            'matched_exit_record_id' => !empty($formerMatch['exit_record_id']) ? (int) $formerMatch['exit_record_id'] : null,
            'rehire_eligibility' => !empty($formerMatch['rehire_eligibility']) ? (string) $formerMatch['rehire_eligibility'] : 'unknown',
            'resume_document_id' => $this->positiveIntOrNullLocal($payload['resume_document_id'] ?? null),
            'notes' => $this->nullIfEmpty($payload['notes'] ?? ''),
            'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        );
        if ($this->hasColumn('hrms_recruitment_candidates', 'candidate_lifecycle_status')) { $data['candidate_lifecycle_status'] = 'active'; }
        if ($this->hasColumn('hrms_recruitment_candidates', 'talent_priority')) { $data['talent_priority'] = 'none'; }
        if ($this->hasColumn('hrms_recruitment_candidates', 'duplicate_of_candidate_id')) {
            $data['duplicate_of_candidate_id'] = $this->positiveIntOrNullLocal($payload['duplicate_of_candidate_id'] ?? null);
        }
        if ($this->hasColumn('hrms_recruitment_candidates', 'duplicate_resolution_note')) {
            $data['duplicate_resolution_note'] = $this->nullIfEmpty($payload['duplicate_resolution_note'] ?? '');
        }

        $id = $this->insertRow('hrms_recruitment_candidates', $data);
        if ($id <= 0) { throw new \RuntimeException('Unable to create candidate profile.'); }
        return $this->getById($brandId, $id);
    }

    public function findExactMatches($brandId, ?string $email, ?string $mobile, int $excludeId = 0): array
    {
        $conditions = array(); $params = array($brandId);
        if ($email !== null && trim($email) !== '') { $conditions[] = 'LOWER(TRIM(c.email)) = LOWER(TRIM(?))'; $params[] = trim($email); }
        if ($mobile !== null && trim($mobile) !== '') { $conditions[] = 'TRIM(c.mobile) = TRIM(?)'; $params[] = trim($mobile); }
        if (empty($conditions)) { return array(); }
        $where = '(' . implode(' OR ', $conditions) . ')';
        if ($excludeId > 0) { $where .= ' AND c.id <> ?'; $params[] = $excludeId; }
        return $this->fetchAll(
            "SELECT c.id, c.display_name, c.email, c.mobile, c.current_company, c.current_designation,
                    c.is_former_employee, c.rehire_eligibility, c.candidate_status,
                    (SELECT COUNT(*) FROM hrms_recruitment_applications a WHERE a.brand_id=c.brand_id AND a.candidate_id=c.id) AS application_count
             FROM hrms_recruitment_candidates c
             WHERE c.brand_id = ? AND {$where}
             ORDER BY c.updated_at DESC, c.id DESC LIMIT 20",
            $params
        );
    }

    public function findFormerEmployee($brandId, ?string $email, ?string $mobile): array
    {
        $conditions = array(); $params = array($brandId);
        if ($email !== null && trim($email) !== '') {
            $conditions[] = '(LOWER(TRIM(u.work_email))=LOWER(TRIM(?)) OR LOWER(TRIM(u.personal_email))=LOWER(TRIM(?)))';
            $params[] = trim($email); $params[] = trim($email);
        }
        if ($mobile !== null && trim($mobile) !== '') { $conditions[] = 'TRIM(u.mobile)=TRIM(?)'; $params[] = trim($mobile); }
        if (empty($conditions)) { return array(); }
        return $this->fetchOne(
            "SELECT u.id AS user_id, u.employee_code, u.display_name, u.work_email, u.personal_email, u.mobile,
                    u.department_id, u.designation_id, d.department_name, des.designation_name,
                    er.id AS exit_record_id, er.exit_type, er.approved_last_working_date,
                    COALESCE(er.rehire_eligibility,'review_required') AS rehire_eligibility,
                    er.status AS exit_status
             FROM hrms_users u
             LEFT JOIN hrms_departments d ON d.id=u.department_id
             LEFT JOIN hrms_designations des ON des.id=u.designation_id
             LEFT JOIN hrms_exit_records er ON er.id=(
                SELECT e2.id FROM hrms_exit_records e2 WHERE e2.brand_id=u.brand_id AND e2.user_id=u.id ORDER BY e2.id DESC LIMIT 1
             )
             WHERE u.brand_id = ? AND (" . implode(' OR ', $conditions) . ")
               AND (u.employment_stage='exited' OR u.status IN ('resigned','inactive') OR er.id IS NOT NULL)
             ORDER BY CASE WHEN u.employment_stage='exited' OR u.status IN ('resigned','inactive') THEN 0 ELSE 1 END, u.id DESC LIMIT 1",
            $params
        );
    }

    public function canAccessCandidate($brandId, int $candidateId, string $scopeMode, int $actorUserId): bool
    {
        if ($scopeMode==='all') { return !empty($this->getById($brandId,$candidateId)); }
        $params=array($brandId,$candidateId);
        $where='c.brand_id=? AND c.id=?'.$this->candidateScopeSql($scopeMode,$actorUserId,$params);
        $row=$this->fetchOne("SELECT c.id FROM hrms_recruitment_candidates c WHERE {$where} LIMIT 1",$params);
        return !empty($row);
    }

    public function getApplications($brandId, int $candidateId, string $scopeMode = 'all', int $actorUserId = 0): array
    {
        $params=array($brandId,$candidateId);
        $scope=$this->jobScopeSql($scopeMode,$actorUserId,$params);
        return $this->fetchAll(
            "SELECT a.*, j.job_title, j.status AS job_status, j.department_id, d.department_name,
                    rec.display_name AS recruiter_name, hm.display_name AS hiring_manager_name
             FROM hrms_recruitment_applications a
             INNER JOIN hrms_recruitment_jobs j ON j.id=a.job_id AND j.brand_id=a.brand_id
             LEFT JOIN hrms_departments d ON d.id=j.department_id AND d.brand_id=j.brand_id
             LEFT JOIN hrms_users rec ON rec.id=j.recruiter_user_id AND rec.brand_id=j.brand_id
             LEFT JOIN hrms_users hm ON hm.id=j.hiring_manager_user_id AND hm.brand_id=j.brand_id
             WHERE a.brand_id=? AND a.candidate_id=? {$scope}
             ORDER BY a.applied_at DESC, a.id DESC",
            $params
        );
    }

    public function getResumeVersions($brandId, int $candidateId): array
    {
        if (!$this->tableExists('hrms_documents')) { return array(); }
        $rows = $this->fetchAll(
            "SELECT id, file_name, file_path, mime_type, size_bytes, status, uploaded_by_user_id, created_at, updated_at
             FROM hrms_documents
             WHERE brand_id=? AND owner_type='candidate' AND owner_id=? AND document_type='resume' AND status <> 'deleted'
             ORDER BY created_at DESC, id DESC",
            array($brandId, $candidateId)
        );
        foreach ($rows as &$row) {
            $path = trim((string) ($row['file_path'] ?? ''));
            $row['file_url'] = $path !== '' && function_exists('site_url')
                ? site_url('hrms/admin/recruitment/candidates/documents/' . (int) $row['id'] . '/download')
                : '';
        }
        unset($row);
        return $rows;
    }

    public function getResumeDocument($brandId, int $documentId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $documentId <= 0 || !$this->tableExists('hrms_documents')) {
            return array();
        }
        return $this->fetchOne(
            "SELECT id, brand_id, owner_id AS candidate_id, file_name, file_path, mime_type, size_bytes, status
             FROM hrms_documents
             WHERE id=? AND brand_id=? AND owner_type='candidate' AND document_type='resume' AND status <> 'deleted'
             LIMIT 1",
            array($documentId, $brandId)
        );
    }

    public function getTimeline($brandId, int $candidateId, int $limit = 50, string $scopeMode = 'all', int $actorUserId = 0): array
    {
        if (!$this->tableExists('hrms_talent_activity_timeline')) { return array(); }
        $limit = $this->safeLimit($limit, 50, 100);
        $params=array($brandId,$candidateId,$brandId,$candidateId);
        $scope=$this->jobScopeSql($scopeMode,$actorUserId,$params);
        return $this->fetchAll(
            "SELECT t.*, u.display_name AS created_by_name
             FROM hrms_talent_activity_timeline t
             LEFT JOIN hrms_users u ON u.id=t.created_by_user_id AND u.brand_id=t.brand_id
             WHERE t.brand_id=? AND (
                (t.entity_type='candidate' AND t.entity_id=?) OR
                (t.entity_type='application' AND t.entity_id IN (
                    SELECT a.id FROM hrms_recruitment_applications a
                    INNER JOIN hrms_recruitment_jobs j ON j.id=a.job_id AND j.brand_id=a.brand_id
                    WHERE a.brand_id=? AND a.candidate_id=? {$scope}
                ))
             )
             ORDER BY t.created_at DESC, t.id DESC LIMIT {$limit}",
            $params
        );
    }

    public function getOpenJobs($brandId, string $scopeMode, int $actorUserId): array
    {
        $params = array($brandId);
        $where = "j.brand_id=? AND j.status='open'";
        $where .= $this->jobScopeSql($scopeMode, $actorUserId, $params);
        return $this->fetchAll(
            "SELECT j.id, j.job_title, j.job_code, j.status, j.openings, j.recruiter_user_id, j.hiring_manager_user_id,
                    d.department_name, des.designation_name, hr.intake_json AS hiring_intake_json
             FROM hrms_recruitment_jobs j
             LEFT JOIN hrms_hiring_requests hr ON hr.id=j.hiring_request_id AND hr.brand_id=j.brand_id
             LEFT JOIN hrms_departments d ON d.id=j.department_id
             LEFT JOIN hrms_designations des ON des.id=j.designation_id
             WHERE {$where} ORDER BY j.job_title ASC LIMIT 250",
            $params
        );
    }

    private function candidateScopeSql(string $scopeMode, int $actorUserId, array &$params): string
    {
        if ($scopeMode === 'all') { return ''; }
        if ($actorUserId <= 0) { return ' AND 1=0'; }
        if ($scopeMode === 'department') {
            $params[] = $actorUserId;
            return " AND EXISTS (SELECT 1 FROM hrms_recruitment_applications sa
                    INNER JOIN hrms_recruitment_jobs sj ON sj.id=sa.job_id AND sj.brand_id=sa.brand_id
                    WHERE sa.brand_id=c.brand_id AND sa.candidate_id=c.id
                      AND sj.department_id=(SELECT hu.department_id FROM hrms_users hu WHERE hu.id=? AND hu.brand_id=c.brand_id LIMIT 1))";
        }
        $params[] = $actorUserId; $params[] = $actorUserId;
        return " AND EXISTS (SELECT 1 FROM hrms_recruitment_applications sa
                INNER JOIN hrms_recruitment_jobs sj ON sj.id=sa.job_id AND sj.brand_id=sa.brand_id
                WHERE sa.brand_id=c.brand_id AND sa.candidate_id=c.id
                  AND (sj.recruiter_user_id=? OR sj.hiring_manager_user_id=?))";
    }

    private function jobScopeSql(string $scopeMode, int $actorUserId, array &$params): string
    {
        if ($scopeMode === 'all') { return ''; }
        if ($actorUserId <= 0) { return ' AND 1=0'; }
        if ($scopeMode === 'department') {
            $params[] = $actorUserId;
            return " AND j.department_id=(SELECT hu.department_id FROM hrms_users hu WHERE hu.id=? AND hu.brand_id=j.brand_id LIMIT 1)";
        }
        $params[] = $actorUserId; $params[] = $actorUserId;
        return ' AND (j.recruiter_user_id=? OR j.hiring_manager_user_id=?)';
    }

    private function normalizeSource($value): string
    {
        $value = strtolower(trim((string) $value));
        $allowed = array('public_form','manual','import','referral','walk_in','consultancy','other');
        return in_array($value, $allowed, true) ? $value : 'other';
    }

    private function numericOrNull($value)
    {
        if ($value === null || $value === '' || !is_numeric($value)) { return null; }
        return (float) $value;
    }

    private function positiveIntOrNullLocal($value)
    {
        if ($value === null || $value === '' || !is_numeric($value)) { return null; }
        $value = (int) $value; return $value > 0 ? $value : null;
    }
}
