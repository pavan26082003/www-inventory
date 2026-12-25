<?php

namespace App\Models\HRMS\Recruitment;

/**
 * Hiring Request read/persistence model.
 * Workflow transitions remain in HiringRequestWorkflowService.
 */
class HiringRequestModel extends RecruitmentBaseModel
{
    public function getHiringRequests($brandId, array $filters = array()): array
    {
        $limit = $this->safeLimit($filters['limit'] ?? 50, 50, 150);
        $status = $this->safeString($filters['status'] ?? '');
        $q = $this->safeString($filters['q'] ?? '');

        $where = 'hr.brand_id = ?';
        $params = array($brandId);

        if ($status !== '') {
            $where .= ' AND hr.status = ?';
            $params[] = $status;
        }

        if ($q !== '') {
            $where .= " AND (hr.request_title LIKE ? OR d.department_name LIKE ? OR des.designation_name LIKE ? OR u.display_name LIKE ?)";
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like, $like);
        }

        return $this->fetchAll(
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
             WHERE {$where}
             ORDER BY FIELD(hr.status,'submitted','under_review','approved','converted_to_job','rejected','cancelled','draft'), hr.created_at DESC
             LIMIT {$limit}",
            $params
        );
    }

    public function getTimeline($brandId, int $requestId, int $limit = 25): array
    {
        $limit = $this->safeLimit($limit, 25, 100);
        if (!$this->tableExists('hrms_talent_activity_timeline')) { return array(); }
        return $this->fetchAll(
            "SELECT t.*, u.display_name AS created_by_name
             FROM hrms_talent_activity_timeline t
             LEFT JOIN hrms_users u ON u.id = t.created_by_user_id AND u.brand_id = t.brand_id
             WHERE t.brand_id = ? AND t.entity_type = 'hiring_request' AND t.entity_id = ?
             ORDER BY t.created_at DESC, t.id DESC LIMIT {$limit}",
            array($brandId, $requestId)
        );
    }

    public function hasLinkedJob($brandId, int $requestId): bool
    {
        $row = $this->fetchOne(
            'SELECT id FROM hrms_recruitment_jobs WHERE brand_id = ? AND hiring_request_id = ? LIMIT 1',
            array($brandId, $requestId)
        );
        return !empty($row);
    }
}
