<?php

namespace App\Models\HRMS\Recruitment;

use App\Services\HRMS\Recruitment\JobOpeningService;
use App\Services\HRMS\Recruitment\WorkforcePlanningService;

/**
 * Job Opening read model.
 * Recruitment owns sourcing while Employee Master remains headcount authority.
 */
class JobOpeningModel extends RecruitmentBaseModel
{
    public function getJobs($brandId, array $filters = array()): array
    {
        $limit = $this->safeLimit($filters['limit'] ?? 60, 60, 200);
        $status = $this->safeString($filters['status'] ?? '');
        $q = $this->safeString($filters['q'] ?? ($filters['search'] ?? ''));
        $jobId = (int) ($filters['id'] ?? ($filters['job_id'] ?? 0));

        $where = 'j.brand_id = ?';
        $params = array($brandId);
        if ($jobId > 0) {
            $where .= ' AND j.id = ?';
            $params[] = $jobId;
        }
        if ($status !== '') {
            $where .= ' AND j.status = ?';
            $params[] = $status;
        }
        if ($q !== '') {
            $where .= ' AND (j.job_title LIKE ? OR j.job_code LIKE ? OR d.department_name LIKE ? OR des.designation_name LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like, $like);
        }

        $sql = "SELECT j.*, d.department_name, des.designation_name, b.branch_name,
                       hr.request_title AS source_request_title,
                       hm.display_name AS hiring_manager_name,
                       rec.display_name AS recruiter_name,
                       COALESCE(app_stats.total_applications,0) AS applications_count,
                       COALESCE(app_stats.active_applications,0) AS active_applications_count,
                       COALESCE(app_stats.applied_count,0) AS applied_count,
                       COALESCE(app_stats.screening_count,0) AS screening_count,
                       COALESCE(app_stats.shortlisted_count,0) AS shortlisted_count,
                       COALESCE(app_stats.interview_count,0) AS interview_count,
                       COALESCE(app_stats.selected_count,0) AS selected_count,
                       COALESCE(app_stats.offer_stage_count,0) AS offer_stage_count,
                       COALESCE(app_stats.joining_stage_count,0) AS joining_stage_count,
                       COALESCE(app_stats.offered_count,0) AS offered_count,
                       COALESCE(app_stats.hired_applications,0) AS hired_applications
                FROM hrms_recruitment_jobs j
                LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id = j.branch_id AND b.brand_id = j.brand_id
                LEFT JOIN hrms_departments d ON d.id = j.department_id AND d.brand_id = j.brand_id
                LEFT JOIN hrms_designations des ON des.id = j.designation_id AND des.brand_id = j.brand_id
                LEFT JOIN hrms_hiring_requests hr ON hr.id = j.hiring_request_id AND hr.brand_id = j.brand_id
                LEFT JOIN hrms_users hm ON hm.id = j.hiring_manager_user_id AND hm.brand_id = j.brand_id
                LEFT JOIN hrms_users rec ON rec.id = j.recruiter_user_id AND rec.brand_id = j.brand_id
                LEFT JOIN (
                    SELECT job_id,
                           COUNT(*) total_applications,
                           SUM(CASE WHEN application_status NOT IN ('hired','rejected','withdrawn') THEN 1 ELSE 0 END) active_applications,
                           SUM(CASE WHEN application_status='applied' THEN 1 ELSE 0 END) applied_count,
                           SUM(CASE WHEN application_status IN ('screening','assessment') THEN 1 ELSE 0 END) screening_count,
                           SUM(CASE WHEN application_status='shortlisted' THEN 1 ELSE 0 END) shortlisted_count,
                           SUM(CASE WHEN application_status IN ('interview_scheduled','interview_completed','final_review') THEN 1 ELSE 0 END) interview_count,
                           SUM(CASE WHEN application_status='selected' THEN 1 ELSE 0 END) selected_count,
                           SUM(CASE WHEN application_status='offered' THEN 1 ELSE 0 END) offer_stage_count,
                           SUM(CASE WHEN application_status IN ('offer_accepted','onboarding') THEN 1 ELSE 0 END) joining_stage_count,
                           SUM(CASE WHEN application_status IN ('offered','offer_accepted') THEN 1 ELSE 0 END) offered_count,
                           SUM(CASE WHEN application_status='hired' THEN 1 ELSE 0 END) hired_applications
                    FROM hrms_recruitment_applications WHERE brand_id = ? GROUP BY job_id
                ) app_stats ON app_stats.job_id = j.id
                WHERE {$where}
                ORDER BY FIELD(j.status,'open','draft','paused','closed','cancelled'), j.created_at DESC
                LIMIT {$limit}";

        array_unshift($params, $brandId);
        $rows = $this->fetchAll($sql, $params);

        $sourceCounts = array();
        if ($this->tableExists('hrms_talent_job_source_links')) {
            $countRows = $this->fetchAll(
                "SELECT job_id, COUNT(*) AS total FROM hrms_talent_job_source_links WHERE brand_id = ? AND status <> 'deleted' GROUP BY job_id",
                array($brandId)
            );
            foreach ($countRows as $countRow) {
                $sourceCounts[(int) ($countRow['job_id'] ?? 0)] = (int) ($countRow['total'] ?? 0);
            }
        }

        // Build one Employee Master capacity map for the whole result set instead
        // of recomputing company coverage once per job.
        $planning = new WorkforcePlanningService();
        $coverage = $planning->getWorkforceCoverage($brandId);
        $coverageMap = array();
        foreach ((array) ($coverage['rows'] ?? array()) as $capacityRow) {
            $coverageMap[$this->capacityScopeKey($capacityRow)] = $capacityRow;
        }

        $capacityService = new JobOpeningService();
        foreach ($rows as &$row) {
            $jobRowId = (int) ($row['id'] ?? 0);
            $jobCapacity = $capacityService->getJobCapacitySummary($brandId, $jobRowId);
            $row = array_merge($row, $jobCapacity);
            $row['remaining_count'] = (int) ($jobCapacity['remaining_recruiting'] ?? 0);
            $row['source_links_count'] = (int) ($sourceCounts[$jobRowId] ?? 0);

            $capacityRow = $coverageMap[$this->capacityScopeKey($row)] ?? array();
            $approved = (int) ($capacityRow['planned_headcount'] ?? ($capacityRow['required_headcount'] ?? 0));
            $row['approved_headcount'] = $approved;
            $row['current_employees'] = (int) ($capacityRow['active_employees'] ?? 0);
            $row['capacity_joining'] = (int) ($capacityRow['joining_soon'] ?? 0);
            $row['available_capacity'] = max(0, (int) ($capacityRow['unallocated_hiring_need'] ?? 0));
            $row['pending_requests'] = (int) ($capacityRow['pending_requests'] ?? 0);

            if (!empty($row['hiring_request_id'])) {
                $row['job_origin'] = 'approved_request';
            } elseif (!empty($row['is_unplanned'])) {
                $row['job_origin'] = 'unplanned';
            } else {
                $row['job_origin'] = 'approved_capacity';
            }
        }
        unset($row);

        return $rows;
    }

    /**
     * Rich read model for the standalone Job Details page.
     */
    public function getJobDetail($brandId, int $jobId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $jobId <= 0) { return array(); }

        $jobs = $this->getJobs($brandId, array('id' => $jobId, 'limit' => 1));
        if (empty($jobs)) { return array(); }
        $job = $jobs[0];

        $candidates = $this->fetchAll(
            "SELECT a.id AS application_id, a.application_status, a.applied_at, a.updated_at,
                    c.id AS candidate_id, c.display_name AS candidate_name, c.email, c.mobile,
                    c.city, c.current_designation, c.total_experience_years
             FROM hrms_recruitment_applications a
             INNER JOIN hrms_recruitment_candidates c ON c.id = a.candidate_id AND c.brand_id = a.brand_id
             WHERE a.brand_id = ? AND a.job_id = ?
             ORDER BY FIELD(a.application_status,
                 'shortlisted','interview_scheduled','interview_completed','final_review','selected','offered',
                 'offer_accepted','onboarding','applied','screening','assessment','hired','rejected','withdrawn'),
                 a.updated_at DESC, a.id DESC
             LIMIT 12",
            array($brandId, $jobId)
        );

        $request = array();
        if ((int) ($job['hiring_request_id'] ?? 0) > 0) {
            $request = $this->fetchOne(
                "SELECT hr.*, requester.display_name AS requested_by_name
                 FROM hrms_hiring_requests hr
                 LEFT JOIN hrms_users requester ON requester.id = hr.requested_by_user_id AND requester.brand_id = hr.brand_id
                 WHERE hr.brand_id = ? AND hr.id = ? LIMIT 1",
                array($brandId, (int) $job['hiring_request_id'])
            );
        }

        $timeline = array();
        if ($this->tableExists('hrms_talent_activity_timeline')) {
            $timeline = $this->fetchAll(
                "SELECT t.*, u.display_name AS created_by_name
                 FROM hrms_talent_activity_timeline t
                 LEFT JOIN hrms_users u ON u.id = t.created_by_user_id AND u.brand_id = t.brand_id
                 WHERE t.brand_id = ? AND t.entity_type = 'job' AND t.entity_id = ?
                 ORDER BY t.created_at DESC, t.id DESC LIMIT 12",
                array($brandId, $jobId)
            );
        }

        return array(
            'job' => $job,
            'candidates' => $candidates,
            'request' => $request,
            'timeline' => $timeline,
            'stage_counts' => array(
                'applications' => (int) ($job['applications_count'] ?? 0),
                'applied' => (int) ($job['applied_count'] ?? 0),
                'screening' => (int) ($job['screening_count'] ?? 0),
                'shortlisted' => (int) ($job['shortlisted_count'] ?? 0),
                'interview' => (int) ($job['interview_count'] ?? 0),
                'selected' => (int) ($job['selected_count'] ?? 0),
                'offer' => (int) ($job['offer_stage_count'] ?? 0),
                'joining' => (int) ($job['joining_stage_count'] ?? 0),
                'hired' => (int) ($job['hired_applications'] ?? 0),
            ),
        );
    }

    public function getJobSourceLinks($brandId, int $jobId): array
    {
        return (new RecruitmentSourcingModel())->getJobSourceLinks($brandId, $jobId);
    }

    public function getOrCreateJobSourceLinks($brandId, int $jobId, int $actorUserId, array $payload = array()): array
    {
        return (new RecruitmentSourcingModel())->getOrCreateJobSourceLinks($brandId, $jobId, $actorUserId, $payload);
    }

    protected function capacityScopeKey(array $row): string
    {
        $employment = strtolower(trim((string) ($row['employment_type'] ?? 'full_time')));
        $employment = str_replace(array(' ', '-'), '_', $employment);
        return \App\Services\HRMS\FactorOrganizationKey::id($row['branch_id'] ?? '') . ':'
            . (int) ($row['department_id'] ?? 0) . ':'
            . (int) ($row['designation_id'] ?? 0) . ':'
            . $employment;
    }
}
