<?php

namespace App\Models\HRMS\Recruitment;

use App\Services\HRMS\Recruitment\JobOpeningService;

/**
 * Job Opening read model.
 * Recruitment owns sourcing while historical hrms_talent_* table names remain data-only compatibility.
 */
class JobOpeningModel extends RecruitmentBaseModel
{
    public function getJobs(int $brandId, array $filters = array()): array
    {
        $limit = $this->safeLimit($filters['limit'] ?? 60, 60, 200);
        $status = $this->safeString($filters['status'] ?? '');
        $q = $this->safeString($filters['q'] ?? ($filters['search'] ?? ''));

        $where = 'j.brand_id = ?';
        $params = array($brandId);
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
                       COALESCE(app_stats.total_applications,0) AS applications_count,
                       COALESCE(app_stats.active_applications,0) AS active_applications_count,
                       COALESCE(app_stats.interview_count,0) AS interview_count,
                       COALESCE(app_stats.offered_count,0) AS offered_count,
                       COALESCE(app_stats.hired_applications,0) AS hired_applications
                FROM hrms_recruitment_jobs j
                LEFT JOIN hrms_branches b ON b.id = j.branch_id AND b.brand_id = j.brand_id
                LEFT JOIN hrms_departments d ON d.id = j.department_id AND d.brand_id = j.brand_id
                LEFT JOIN hrms_designations des ON des.id = j.designation_id AND des.brand_id = j.brand_id
                LEFT JOIN hrms_hiring_requests hr ON hr.id = j.hiring_request_id AND hr.brand_id = j.brand_id
                LEFT JOIN (
                    SELECT job_id,
                           COUNT(*) total_applications,
                           SUM(CASE WHEN application_status NOT IN ('hired','rejected','withdrawn') THEN 1 ELSE 0 END) active_applications,
                           SUM(CASE WHEN application_status IN ('interview_scheduled','interview_completed') THEN 1 ELSE 0 END) interview_count,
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

        $capacityService = new JobOpeningService();
        foreach ($rows as &$row) {
            $jobId = (int) ($row['id'] ?? 0);
            $capacity = $capacityService->getJobCapacitySummary($brandId, $jobId);
            $row = array_merge($row, $capacity);
            $row['remaining_count'] = (int) ($capacity['remaining_recruiting'] ?? 0);
            $row['source_links_count'] = (int) ($sourceCounts[$jobId] ?? 0);
            $row['job_origin'] = !empty($row['hiring_request_id']) ? 'approved_request' : (!empty($row['is_unplanned']) ? 'unplanned' : 'legacy_direct');
        }
        unset($row);

        return $rows;
    }

    public function getJobSourceLinks(int $brandId, int $jobId): array
    {
        return (new RecruitmentSourcingModel())->getJobSourceLinks($brandId, $jobId);
    }

    public function getOrCreateJobSourceLinks(int $brandId, int $jobId, int $actorUserId, array $payload = array()): array
    {
        return (new RecruitmentSourcingModel())->getOrCreateJobSourceLinks($brandId, $jobId, $actorUserId, $payload);
    }
}
