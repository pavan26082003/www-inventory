<?php

namespace App\Models\HRMS;

/**
 * HRMSTalentModel
 *
 * Phase 1 dynamic data layer for Talent Management.
 * PHP 7.4 compatible.
 */
class HRMSTalentModel extends HRMSBaseModel
{
    public function getOverviewSummary(int $brandId): array
    {
        $cards = array(
            'hiring_pending' => $this->countSql(
                "SELECT COUNT(*) AS total FROM hrms_hiring_requests WHERE brand_id = ? AND status IN ('submitted','under_review')",
                array($brandId)
            ),
            'open_jobs' => $this->countSql(
                "SELECT COUNT(*) AS total FROM hrms_recruitment_jobs WHERE brand_id = ? AND status = 'open'",
                array($brandId)
            ),
            'active_candidates' => $this->countSql(
                "SELECT COUNT(*) AS total FROM hrms_recruitment_candidates WHERE brand_id = ? AND candidate_status NOT IN ('hired','rejected','withdrawn')",
                array($brandId)
            ),
            'onboarding_pending' => $this->countSql(
                "SELECT COUNT(*) AS total FROM hrms_onboarding_records WHERE brand_id = ? AND onboarding_status NOT IN ('completed','cancelled')",
                array($brandId)
            ),
            'employee_sync_pending' => $this->countSql(
                "SELECT COUNT(*) AS total FROM hrms_users WHERE brand_id = ? AND (external_user_id IS NULL OR external_user_id = 0 OR main_user_sync_status IN ('pending','failed','duplicate'))",
                array($brandId)
            ),
            'exit_in_process' => $this->countSql(
                "SELECT COUNT(*) AS total FROM hrms_exit_records WHERE brand_id = ? AND status NOT IN ('completed','rejected','cancelled')",
                array($brandId)
            ),
            'rehire_candidates' => $this->countSql(
                "SELECT COUNT(*) AS total FROM hrms_recruitment_candidates WHERE brand_id = ? AND is_former_employee = 1",
                array($brandId)
            ),
        );

        return array(
            'cards' => $cards,
            'action_needed' => $this->getOverviewActionNeeded($brandId, $cards),
            'upcoming' => $this->getOverviewUpcoming($brandId),
            'hiring_progress' => $this->getOverviewHiringProgress($brandId),
            'bottlenecks' => $this->getOverviewBottlenecks($brandId),
            'recent_activity' => $this->getRecentActivity($brandId, 8),
            'recent_items' => $this->getOverviewRecentItems($brandId),
        );
    }

    public function getHiringRequests(int $brandId, array $filters = array()): array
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
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql = "SELECT hr.*, d.department_name AS department_name, des.designation_name AS designation_name,
                       b.branch_name AS branch_name, u.display_name AS requested_by_name,
                       (
                         SELECT j.id
                         FROM hrms_recruitment_jobs j
                         WHERE j.brand_id = hr.brand_id AND j.hiring_request_id = hr.id
                         ORDER BY j.id DESC
                         LIMIT 1
                       ) AS converted_job_id
                FROM hrms_hiring_requests hr
                LEFT JOIN hrms_branches b ON b.id = hr.branch_id
                LEFT JOIN hrms_departments d ON d.id = hr.department_id
                LEFT JOIN hrms_designations des ON des.id = hr.designation_id
                LEFT JOIN hrms_users u ON u.id = hr.requested_by_user_id
                WHERE {$where}
                ORDER BY FIELD(hr.status, 'submitted','under_review','approved','converted_to_job','rejected','cancelled','draft'), hr.created_at DESC
                LIMIT {$limit}";

        return $this->fetchAll($sql, $params);
    }

    public function getHiringRequestById(int $brandId, int $requestId): array
    {
        if ($brandId <= 0 || $requestId <= 0) {
            return array();
        }

        return $this->fetchOne(
            "SELECT hr.*, d.department_name AS department_name, des.designation_name AS designation_name,
                    b.branch_name AS branch_name, u.display_name AS requested_by_name,
                    (
                      SELECT j.id
                      FROM hrms_recruitment_jobs j
                      WHERE j.brand_id = hr.brand_id AND j.hiring_request_id = hr.id
                      ORDER BY j.id DESC
                      LIMIT 1
                    ) AS converted_job_id
             FROM hrms_hiring_requests hr
             LEFT JOIN hrms_branches b ON b.id = hr.branch_id
             LEFT JOIN hrms_departments d ON d.id = hr.department_id
             LEFT JOIN hrms_designations des ON des.id = hr.designation_id
             LEFT JOIN hrms_users u ON u.id = hr.requested_by_user_id
             WHERE hr.brand_id = ? AND hr.id = ?
             LIMIT 1",
            array($brandId, $requestId)
        );
    }

    public function createHiringRequest(int $brandId, int $actorUserId, array $payload): array
    {
        if ($brandId <= 0 || $actorUserId <= 0) {
            throw new \InvalidArgumentException('Invalid HRMS login context.');
        }

        $title = $this->valueOrFallback($payload['request_title'] ?? ($payload['title'] ?? ''), '');
        if ($title === '') {
            throw new \InvalidArgumentException('Request title is required.');
        }

        $vacancies = max(1, (int) ($payload['vacancies'] ?? 1));
        $hiringType = $this->pickValue($payload['hiring_type'] ?? 'new_position', array('new_position','replacement','temporary','internship'), 'new_position');
        $employmentType = $this->pickValue($payload['employment_type'] ?? 'full_time', array('full_time','part_time','contract','intern','consultant'), 'full_time');
        $now = $this->now();

        $data = array(
            'brand_id' => $brandId,
            'branch_id' => $this->positiveIntOrNull($payload['branch_id'] ?? null),
            'department_id' => $this->positiveIntOrNull($payload['department_id'] ?? null),
            'designation_id' => $this->positiveIntOrNull($payload['designation_id'] ?? null),
            'requested_by_user_id' => $actorUserId,
            'request_title' => $title,
            'vacancies' => $vacancies,
            'hiring_type' => $hiringType,
            'replacement_for_user_id' => $hiringType === 'replacement' ? $this->positiveIntOrNull($payload['replacement_for_user_id'] ?? null) : null,
            'employment_type' => $employmentType,
            'required_by_date' => $this->dateOrNull($payload['required_by_date'] ?? null),
            'reason' => $this->nullIfEmpty($payload['reason'] ?? ''),
            'skills_required' => $this->nullIfEmpty($payload['skills_required'] ?? ''),
            'experience_required' => $this->nullIfEmpty($payload['experience_required'] ?? ''),
            'salary_range_min' => $this->decimalOrNull($payload['salary_range_min'] ?? null),
            'salary_range_max' => $this->decimalOrNull($payload['salary_range_max'] ?? null),
            'status' => 'submitted',
            'created_at' => $now,
            'updated_at' => $now,
        );

        $id = $this->insertRow('hrms_hiring_requests', $data);
        if ($id <= 0) {
            throw new \RuntimeException('Unable to create hiring request.');
        }

        return $this->getHiringRequestById($brandId, $id);
    }

    public function approveHiringRequest(int $brandId, int $requestId, int $actorUserId, array $payload): array
    {
        $request = $this->requireHiringRequest($brandId, $requestId);

        if ((string) ($request['status'] ?? '') === 'converted_to_job') {
            throw new \InvalidArgumentException('This request is already converted to a job opening.');
        }

        $ok = $this->updateRows('hrms_hiring_requests', array(
            'status' => 'approved',
            'reviewed_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'reviewed_at' => $this->now(),
            'review_note' => $this->nullIfEmpty($payload['review_note'] ?? ''),
            'updated_at' => $this->now(),
        ), array('id' => $requestId, 'brand_id' => $brandId));

        if (!$ok) {
            throw new \RuntimeException('Unable to approve hiring request.');
        }

        return $this->getHiringRequestById($brandId, $requestId);
    }

    public function rejectHiringRequest(int $brandId, int $requestId, int $actorUserId, array $payload): array
    {
        $request = $this->requireHiringRequest($brandId, $requestId);

        if ((string) ($request['status'] ?? '') === 'converted_to_job') {
            throw new \InvalidArgumentException('Converted requests cannot be rejected.');
        }

        $ok = $this->updateRows('hrms_hiring_requests', array(
            'status' => 'rejected',
            'reviewed_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'reviewed_at' => $this->now(),
            'review_note' => $this->nullIfEmpty($payload['review_note'] ?? ''),
            'updated_at' => $this->now(),
        ), array('id' => $requestId, 'brand_id' => $brandId));

        if (!$ok) {
            throw new \RuntimeException('Unable to reject hiring request.');
        }

        return $this->getHiringRequestById($brandId, $requestId);
    }

    public function reopenHiringRequest(int $brandId, int $requestId, int $actorUserId, array $payload): array
    {
        $request = $this->requireHiringRequest($brandId, $requestId);

        if ((string) ($request['status'] ?? '') === 'converted_to_job') {
            throw new \InvalidArgumentException('Converted requests cannot be reopened.');
        }

        $ok = $this->updateRows('hrms_hiring_requests', array(
            'status' => 'submitted',
            'reviewed_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'reviewed_at' => $this->now(),
            'review_note' => $this->nullIfEmpty($payload['review_note'] ?? 'Reopened for review.'),
            'updated_at' => $this->now(),
        ), array('id' => $requestId, 'brand_id' => $brandId));

        if (!$ok) {
            throw new \RuntimeException('Unable to reopen hiring request.');
        }

        return $this->getHiringRequestById($brandId, $requestId);
    }

    public function convertHiringRequestToJob(int $brandId, int $requestId, int $actorUserId, array $payload): array
    {
        $request = $this->requireHiringRequest($brandId, $requestId);

        $existingJobId = (int) ($request['converted_job_id'] ?? 0);
        if ($existingJobId > 0) {
            return array(
                'job_id' => $existingJobId,
                'request' => $request,
                'already_converted' => true,
            );
        }

        if ((string) ($request['status'] ?? '') !== 'approved') {
            throw new \InvalidArgumentException('Approve the hiring request before converting it to a job opening.');
        }

        $now = $this->now();
        $jobTitle = $this->valueOrFallback($payload['job_title'] ?? '', (string) ($request['request_title'] ?? 'Job Opening'));
        $openings = max(1, (int) ($payload['openings'] ?? ($request['vacancies'] ?? 1)));

        $this->db->begin_transaction();

        try {
            $jobId = $this->insertRow('hrms_recruitment_jobs', array(
                'brand_id' => $brandId,
                'hiring_request_id' => $requestId,
                'branch_id' => $this->positiveIntOrNull($payload['branch_id'] ?? ($request['branch_id'] ?? null)),
                'department_id' => $this->positiveIntOrNull($payload['department_id'] ?? ($request['department_id'] ?? null)),
                'designation_id' => $this->positiveIntOrNull($payload['designation_id'] ?? ($request['designation_id'] ?? null)),
                'job_title' => $jobTitle,
                'job_code' => null,
                'openings' => $openings,
                'hired_count' => 0,
                'employment_type' => $this->pickValue($payload['employment_type'] ?? ($request['employment_type'] ?? 'full_time'), array('full_time','part_time','contract','intern','consultant'), 'full_time'),
                'min_salary' => $this->decimalOrNull($payload['min_salary'] ?? ($request['salary_range_min'] ?? null)),
                'max_salary' => $this->decimalOrNull($payload['max_salary'] ?? ($request['salary_range_max'] ?? null)),
                'job_description' => $this->nullIfEmpty($payload['job_description'] ?? ($request['reason'] ?? '')),
                'requirements' => $this->nullIfEmpty($payload['requirements'] ?? ($request['skills_required'] ?? '')),
                'is_public' => 0,
                'status' => 'open',
                'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'created_at' => $now,
                'updated_at' => $now,
            ));

            if ($jobId <= 0) {
                throw new \RuntimeException('Unable to create job opening.');
            }

            $this->updateRows('hrms_recruitment_jobs', array(
                'job_code' => 'JOB' . str_pad((string) $jobId, 5, '0', STR_PAD_LEFT),
                'updated_at' => $now,
            ), array('id' => $jobId, 'brand_id' => $brandId));

            $this->updateRows('hrms_hiring_requests', array(
                'status' => 'converted_to_job',
                'reviewed_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'reviewed_at' => $now,
                'review_note' => $this->nullIfEmpty($payload['review_note'] ?? 'Converted to job opening.'),
                'updated_at' => $now,
            ), array('id' => $requestId, 'brand_id' => $brandId));

            $this->db->commit();

            return array(
                'job_id' => $jobId,
                'request' => $this->getHiringRequestById($brandId, $requestId),
                'already_converted' => false,
            );
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function getJobs(int $brandId, array $filters = array()): array
    {
        $limit = $this->safeLimit($filters['limit'] ?? 60, 60, 150);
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
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql = "SELECT j.*, d.department_name AS department_name, des.designation_name AS designation_name,
                       b.branch_name AS branch_name,
                       hr.request_title AS source_request_title,
                       COALESCE(app_stats.total_applications, 0) AS applications_count,
                       COALESCE(app_stats.active_applications, 0) AS active_applications_count,
                       COALESCE(app_stats.interview_count, 0) AS interview_count,
                       COALESCE(app_stats.offered_count, 0) AS offered_count,
                       COALESCE(app_stats.hired_applications, 0) AS hired_applications,
                       COALESCE(form_stats.active_forms, 0) AS active_form_count,
                       COALESCE(form_stats.total_forms, 0) AS total_form_count,
                       COALESCE(form_stats.form_submissions, 0) AS form_submissions_count
                FROM hrms_recruitment_jobs j
                LEFT JOIN hrms_branches b ON b.id = j.branch_id
                LEFT JOIN hrms_departments d ON d.id = j.department_id
                LEFT JOIN hrms_designations des ON des.id = j.designation_id
                LEFT JOIN hrms_hiring_requests hr ON hr.id = j.hiring_request_id
                LEFT JOIN (
                    SELECT job_id,
                           COUNT(*) AS total_applications,
                           SUM(CASE WHEN application_status NOT IN ('hired','rejected','withdrawn') THEN 1 ELSE 0 END) AS active_applications,
                           SUM(CASE WHEN application_status IN ('interview_scheduled','interview_completed') THEN 1 ELSE 0 END) AS interview_count,
                           SUM(CASE WHEN application_status IN ('offered','offer_accepted') THEN 1 ELSE 0 END) AS offered_count,
                           SUM(CASE WHEN application_status = 'hired' THEN 1 ELSE 0 END) AS hired_applications
                    FROM hrms_recruitment_applications
                    WHERE brand_id = ?
                    GROUP BY job_id
                ) app_stats ON app_stats.job_id = j.id
                LEFT JOIN (
                    SELECT reference_id,
                           COUNT(*) AS total_forms,
                           SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active_forms,
                           SUM(COALESCE(submissions_count, 0)) AS form_submissions
                    FROM (
                        SELECT pfl.id, pfl.reference_id, pfl.status, COUNT(pfs.id) AS submissions_count
                        FROM hrms_public_form_links pfl
                        LEFT JOIN hrms_public_form_submissions pfs ON pfs.form_link_id = pfl.id AND pfs.brand_id = pfl.brand_id
                        WHERE pfl.brand_id = ? AND pfl.form_type = 'candidate_application' AND pfl.reference_type = 'job'
                        GROUP BY pfl.id, pfl.reference_id, pfl.status
                    ) form_rows
                    GROUP BY reference_id
                ) form_stats ON form_stats.reference_id = j.id
                WHERE {$where}
                ORDER BY FIELD(j.status, 'open','draft','paused','closed','cancelled'), j.created_at DESC
                LIMIT {$limit}";

        array_unshift($params, $brandId, $brandId);

        $rows = $this->fetchAll($sql, $params);
        foreach ($rows as &$row) {
            $openings = (int) ($row['openings'] ?? 0);
            $hired = (int) ($row['hired_count'] ?? 0);
            $row['remaining_count'] = max(0, $openings - $hired);
        }
        unset($row);

        return $rows;
    }

    public function getJobById(int $brandId, int $jobId): array
    {
        if ($brandId <= 0 || $jobId <= 0) {
            return array();
        }

        $rows = $this->getJobs($brandId, array('limit' => 150));
        foreach ($rows as $row) {
            if ((int) ($row['id'] ?? 0) === $jobId) {
                return $row;
            }
        }

        return array();
    }

    public function createJob(int $brandId, int $actorUserId, array $payload): array
    {
        if ($brandId <= 0) {
            throw new \InvalidArgumentException('Invalid brand context.');
        }

        $title = $this->valueOrFallback($payload['job_title'] ?? ($payload['title'] ?? ''), '');
        if ($title === '') {
            throw new \InvalidArgumentException('Job title is required.');
        }

        $now = $this->now();
        $status = $this->pickValue($payload['status'] ?? 'open', array('draft','open','paused','closed','cancelled'), 'open');
        $employmentType = $this->pickValue($payload['employment_type'] ?? 'full_time', array('full_time','part_time','contract','intern','consultant'), 'full_time');

        $data = array(
            'brand_id' => $brandId,
            'hiring_request_id' => $this->positiveIntOrNull($payload['hiring_request_id'] ?? null),
            'branch_id' => $this->positiveIntOrNull($payload['branch_id'] ?? null),
            'department_id' => $this->positiveIntOrNull($payload['department_id'] ?? null),
            'designation_id' => $this->positiveIntOrNull($payload['designation_id'] ?? null),
            'job_title' => $title,
            'job_code' => $this->nullIfEmpty($payload['job_code'] ?? ''),
            'openings' => max(1, (int) ($payload['openings'] ?? 1)),
            'hired_count' => max(0, (int) ($payload['hired_count'] ?? 0)),
            'employment_type' => $employmentType,
            'min_experience_years' => $this->decimalOrNull($payload['min_experience_years'] ?? null),
            'max_experience_years' => $this->decimalOrNull($payload['max_experience_years'] ?? null),
            'min_salary' => $this->decimalOrNull($payload['min_salary'] ?? null),
            'max_salary' => $this->decimalOrNull($payload['max_salary'] ?? null),
            'job_description' => $this->nullIfEmpty($payload['job_description'] ?? ''),
            'requirements' => $this->nullIfEmpty($payload['requirements'] ?? ''),
            'is_public' => 0,
            'status' => $status,
            'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'created_at' => $now,
            'updated_at' => $now,
        );

        $id = $this->insertRow('hrms_recruitment_jobs', $data);
        if ($id <= 0) {
            throw new \RuntimeException('Unable to create job opening.');
        }

        return $this->getJobById($brandId, $id);
    }

    public function updateJob(int $brandId, int $jobId, int $actorUserId, array $payload): array
    {
        $job = $this->requireJob($brandId, $jobId);

        $title = $this->valueOrFallback($payload['job_title'] ?? ($payload['title'] ?? ''), (string) ($job['job_title'] ?? ''));
        if ($title === '') {
            throw new \InvalidArgumentException('Job title is required.');
        }

        $status = $this->pickValue($payload['status'] ?? ($job['status'] ?? 'open'), array('draft','open','paused','closed','cancelled'), (string) ($job['status'] ?? 'open'));
        $employmentType = $this->pickValue($payload['employment_type'] ?? ($job['employment_type'] ?? 'full_time'), array('full_time','part_time','contract','intern','consultant'), (string) ($job['employment_type'] ?? 'full_time'));

        $ok = $this->updateRows('hrms_recruitment_jobs', array(
            'branch_id' => $this->positiveIntOrNull($payload['branch_id'] ?? null),
            'department_id' => $this->positiveIntOrNull($payload['department_id'] ?? null),
            'designation_id' => $this->positiveIntOrNull($payload['designation_id'] ?? null),
            'job_title' => $title,
            'job_code' => $this->nullIfEmpty($payload['job_code'] ?? ''),
            'openings' => max(1, (int) ($payload['openings'] ?? ($job['openings'] ?? 1))),
            'hired_count' => max(0, (int) ($payload['hired_count'] ?? ($job['hired_count'] ?? 0))),
            'employment_type' => $employmentType,
            'min_experience_years' => $this->decimalOrNull($payload['min_experience_years'] ?? null),
            'max_experience_years' => $this->decimalOrNull($payload['max_experience_years'] ?? null),
            'min_salary' => $this->decimalOrNull($payload['min_salary'] ?? null),
            'max_salary' => $this->decimalOrNull($payload['max_salary'] ?? null),
            'job_description' => $this->nullIfEmpty($payload['job_description'] ?? ''),
            'requirements' => $this->nullIfEmpty($payload['requirements'] ?? ''),
            'status' => $status,
            'updated_at' => $this->now(),
        ), array('id' => $jobId, 'brand_id' => $brandId));

        if (!$ok) {
            throw new \RuntimeException('Unable to update job opening.');
        }

        return $this->getJobById($brandId, $jobId);
    }

    public function changeJobStatus(int $brandId, int $jobId, string $status, int $actorUserId): array
    {
        $this->requireJob($brandId, $jobId);
        $status = $this->pickValue($status, array('draft','open','paused','closed','cancelled'), 'open');

        $ok = $this->updateRows('hrms_recruitment_jobs', array(
            'status' => $status,
            'updated_at' => $this->now(),
        ), array('id' => $jobId, 'brand_id' => $brandId));

        if (!$ok) {
            throw new \RuntimeException('Unable to update job status.');
        }

        return $this->getJobById($brandId, $jobId);
    }

    public function getExitRecords(int $brandId, array $filters = array()): array
    {
        $limit = $this->safeLimit($filters['limit'] ?? 80, 80, 200);
        $status = $this->safeString($filters['status'] ?? '');
        $search = $this->safeString($filters['q'] ?? ($filters['search'] ?? ''));

        $where = 'e.brand_id = ?';
        $params = array($brandId);

        if ($status !== '') {
            $where .= ' AND e.status = ?';
            $params[] = $status;
        }

        if ($search !== '') {
            $where .= " AND (u.display_name LIKE ? OR u.employee_code LIKE ? OR u.work_email LIKE ? OR e.exit_type LIKE ?)";
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql = "SELECT e.*, u.display_name AS employee_name, u.employee_code, u.work_email, u.mobile,
                       u.status AS employee_status, u.user_type,
                       d.department_name AS department_name, des.designation_name AS designation_name,
                       COALESCE(task_stats.total_items, 0) AS total_items,
                       COALESCE(task_stats.completed_items, 0) AS completed_items
                FROM hrms_exit_records e
                LEFT JOIN hrms_users u ON u.id = e.user_id AND u.brand_id = e.brand_id
                LEFT JOIN hrms_departments d ON d.id = u.department_id AND d.brand_id = e.brand_id
                LEFT JOIN hrms_designations des ON des.id = u.designation_id
                LEFT JOIN (
                    SELECT exit_record_id,
                           COUNT(*) AS total_items,
                           SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed_items
                    FROM hrms_exit_checklist_items
                    WHERE brand_id = ?
                    GROUP BY exit_record_id
                ) task_stats ON task_stats.exit_record_id = e.id
                WHERE {$where}
                ORDER BY FIELD(e.status, 'submitted','under_review','approved','notice_period','clearance_pending','final_settlement_pending','ready_to_exit','completed','rejected','cancelled'),
                         COALESCE(e.updated_at, e.created_at) DESC
                LIMIT {$limit}";

        array_unshift($params, $brandId);
        $rows = $this->fetchAll($sql, $params);

        foreach ($rows as &$row) {
            $exitId = (int) ($row['id'] ?? 0);
            $row['checklist'] = $exitId > 0 ? $this->getExitChecklist($brandId, $exitId) : array();
            $row['progress_percent'] = $this->exitProgressPercent($row);
        }
        unset($row);

        return $rows;
    }

    public function getExitById(int $brandId, int $exitId): array
    {
        if ($exitId <= 0) {
            return array();
        }

        $rows = $this->getExitRecords($brandId, array('limit' => 1));
        foreach ($rows as $row) {
            if ((int) ($row['id'] ?? 0) === $exitId) {
                return $row;
            }
        }

        return $this->fetchOne(
            "SELECT e.*, u.display_name AS employee_name, u.employee_code, u.work_email
             FROM hrms_exit_records e
             LEFT JOIN hrms_users u ON u.id = e.user_id AND u.brand_id = e.brand_id
             WHERE e.brand_id = ? AND e.id = ?
             LIMIT 1",
            array($brandId, $exitId)
        );
    }

    public function createExitRecord(int $brandId, int $actorUserId, array $payload): array
    {
        $userId = (int) ($payload['user_id'] ?? $payload['employee_id'] ?? 0);
        if ($userId <= 0) {
            throw new \InvalidArgumentException('Employee is required.');
        }

        $employee = $this->fetchOne(
            "SELECT id FROM hrms_users WHERE brand_id = ? AND id = ? LIMIT 1",
            array($brandId, $userId)
        );
        if (empty($employee)) {
            throw new \InvalidArgumentException('Employee was not found.');
        }

        $exitType = $this->pickValue($payload['exit_type'] ?? 'resignation', array('resignation','termination','contract_end','internship_end','retirement','absconding','mutual_separation','other'), 'resignation');
        $requestedLastWorkingDate = $this->nullIfEmpty($payload['requested_last_working_date'] ?? '');
        if ($requestedLastWorkingDate === null) {
            throw new \InvalidArgumentException('Requested last working date is required.');
        }

        $id = $this->insertRow('hrms_exit_records', array(
            'brand_id' => $brandId,
            'user_id' => $userId,
            'exit_type' => $exitType,
            'reason' => $this->nullIfEmpty($payload['reason'] ?? ''),
            'requested_last_working_date' => $requestedLastWorkingDate,
            'rehire_eligibility' => $this->pickValue($payload['rehire_eligibility'] ?? 'review_required', array('eligible','not_eligible','review_required'), 'review_required'),
            'rehire_note' => $this->nullIfEmpty($payload['rehire_note'] ?? ''),
            'replacement_required' => !empty($payload['replacement_required']) ? 1 : 0,
            'status' => 'submitted',
            'requested_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'created_at' => $this->now(),
        ));

        if ($id <= 0) {
            throw new \RuntimeException('Unable to create exit record.');
        }

        $this->createDefaultExitChecklist($brandId, $id);
        return $this->getExitRecordStrict($brandId, $id);
    }

    public function approveExitRecord(int $brandId, int $exitId, int $actorUserId, array $payload): array
    {
        $this->requireExitRecord($brandId, $exitId);
        $approvedLastWorkingDate = $this->nullIfEmpty($payload['approved_last_working_date'] ?? ($payload['requested_last_working_date'] ?? ''));
        if ($approvedLastWorkingDate === null) {
            throw new \InvalidArgumentException('Approved last working date is required.');
        }

        $now = $this->now();
        $this->updateRows('hrms_exit_records', array(
            'status' => 'notice_period',
            'approved_last_working_date' => $approvedLastWorkingDate,
            'notice_start_date' => $this->nullIfEmpty($payload['notice_start_date'] ?? date('Y-m-d')),
            'notice_end_date' => $approvedLastWorkingDate,
            'reviewed_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'reviewed_at' => $now,
            'rehire_eligibility' => $this->pickValue($payload['rehire_eligibility'] ?? 'review_required', array('eligible','not_eligible','review_required'), 'review_required'),
            'rehire_note' => $this->nullIfEmpty($payload['rehire_note'] ?? ''),
            'updated_at' => $now,
        ), array('id' => $exitId, 'brand_id' => $brandId));

        $this->createDefaultExitChecklist($brandId, $exitId);
        return $this->getExitRecordStrict($brandId, $exitId);
    }

    public function rejectExitRecord(int $brandId, int $exitId, int $actorUserId, array $payload): array
    {
        $this->requireExitRecord($brandId, $exitId);
        $now = $this->now();
        $this->updateRows('hrms_exit_records', array(
            'status' => 'rejected',
            'reviewed_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'reviewed_at' => $now,
            'reason' => $this->nullIfEmpty($payload['reason'] ?? ($payload['review_note'] ?? '')),
            'updated_at' => $now,
        ), array('id' => $exitId, 'brand_id' => $brandId));

        return $this->getExitRecordStrict($brandId, $exitId);
    }

    public function startExitClearance(int $brandId, int $exitId, int $actorUserId, array $payload): array
    {
        $this->requireExitRecord($brandId, $exitId);
        $this->createDefaultExitChecklist($brandId, $exitId);
        $this->updateRows('hrms_exit_records', array(
            'status' => 'clearance_pending',
            'updated_at' => $this->now(),
        ), array('id' => $exitId, 'brand_id' => $brandId));

        return $this->getExitRecordStrict($brandId, $exitId);
    }

    public function markExitSettlementPending(int $brandId, int $exitId, int $actorUserId, array $payload): array
    {
        $this->requireExitRecord($brandId, $exitId);
        $this->updateRows('hrms_exit_records', array(
            'status' => 'final_settlement_pending',
            'updated_at' => $this->now(),
        ), array('id' => $exitId, 'brand_id' => $brandId));

        return $this->getExitRecordStrict($brandId, $exitId);
    }

    public function completeExitRecord(int $brandId, int $exitId, int $actorUserId, array $payload): array
    {
        $exit = $this->requireExitRecord($brandId, $exitId);
        $now = $this->now();
        $lastWorkingDate = $this->nullIfEmpty($payload['approved_last_working_date'] ?? ($exit['approved_last_working_date'] ?? ($exit['requested_last_working_date'] ?? date('Y-m-d'))));
        $rehireEligibility = $this->pickValue($payload['rehire_eligibility'] ?? ($exit['rehire_eligibility'] ?? 'review_required'), array('eligible','not_eligible','review_required'), 'review_required');

        $this->updateRows('hrms_exit_records', array(
            'status' => 'completed',
            'approved_last_working_date' => $lastWorkingDate,
            'rehire_eligibility' => $rehireEligibility,
            'rehire_note' => $this->nullIfEmpty($payload['rehire_note'] ?? ($exit['rehire_note'] ?? '')),
            'completed_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'completed_at' => $now,
            'updated_at' => $now,
        ), array('id' => $exitId, 'brand_id' => $brandId));

        $userUpdate = array('status' => 'resigned', 'updated_at' => $now);
        if ($this->columnExists('hrms_users', 'exit_date')) {
            $userUpdate['exit_date'] = $lastWorkingDate;
        }
        if ($this->columnExists('hrms_users', 'employment_stage')) {
            $userUpdate['employment_stage'] = 'exited';
        }
        $this->updateRows('hrms_users', $userUpdate, array('id' => (int) ($exit['user_id'] ?? 0), 'brand_id' => $brandId));

        return $this->getExitRecordStrict($brandId, $exitId);
    }

    public function updateExitChecklistItem(int $brandId, int $itemId, int $actorUserId, array $payload): array
    {
        if ($itemId <= 0) {
            throw new \InvalidArgumentException('Checklist item is required.');
        }

        $item = $this->fetchOne(
            "SELECT * FROM hrms_exit_checklist_items WHERE brand_id = ? AND id = ? LIMIT 1",
            array($brandId, $itemId)
        );
        if (empty($item)) {
            throw new \InvalidArgumentException('Checklist item was not found.');
        }

        $status = $this->pickValue($payload['status'] ?? 'completed', array('pending','in_progress','completed','waived'), 'completed');
        $now = $this->now();
        $this->updateRows('hrms_exit_checklist_items', array(
            'status' => $status,
            'completed_by_user_id' => $status === 'completed' ? ($actorUserId > 0 ? $actorUserId : null) : null,
            'completed_at' => $status === 'completed' ? $now : null,
            'notes' => $this->nullIfEmpty($payload['notes'] ?? ($item['notes'] ?? '')),
            'updated_at' => $now,
        ), array('id' => $itemId, 'brand_id' => $brandId));

        return $this->getExitRecordStrict($brandId, (int) ($item['exit_record_id'] ?? 0));
    }

    public function getExitChecklist(int $brandId, int $exitId): array
    {
        if ($exitId <= 0) {
            return array();
        }

        return $this->fetchAll(
            "SELECT * FROM hrms_exit_checklist_items WHERE brand_id = ? AND exit_record_id = ? ORDER BY id ASC",
            array($brandId, $exitId)
        );
    }

    private function createDefaultExitChecklist(int $brandId, int $exitId): void
    {
        if ($exitId <= 0) {
            return;
        }

        $exitRecord = $this->fetchOne(
            'SELECT * FROM hrms_exit_records WHERE brand_id = ? AND id = ? LIMIT 1',
            array($brandId, $exitId)
        );

        $this->exitChecklistModel()->ensureChecklistRows($brandId, $exitId, $exitRecord ?: array('id' => $exitId, 'brand_id' => $brandId));
    }

    private function requireExitRecord(int $brandId, int $exitId): array
    {
        if ($exitId <= 0) {
            throw new \InvalidArgumentException('Exit record ID is missing.');
        }

        $row = $this->fetchOne(
            "SELECT * FROM hrms_exit_records WHERE brand_id = ? AND id = ? LIMIT 1",
            array($brandId, $exitId)
        );

        if (empty($row)) {
            throw new \InvalidArgumentException('Exit record was not found.');
        }

        return $row;
    }

    private function getExitRecordStrict(int $brandId, int $exitId): array
    {
        $rows = $this->getExitRecords($brandId, array('limit' => 200));
        foreach ($rows as $row) {
            if ((int) ($row['id'] ?? 0) === $exitId) {
                return $row;
            }
        }

        return $this->requireExitRecord($brandId, $exitId);
    }

    private function exitProgressPercent(array $row): int
    {
        $total = (int) ($row['total_items'] ?? 0);
        $completed = (int) ($row['completed_items'] ?? 0);
        if ($total <= 0) {
            return 0;
        }

        return (int) round(($completed / $total) * 100);
    }

    private function columnExists(string $table, string $column): bool
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND COLUMN_NAME = ?",
            array($table, $column)
        );

        return (int) ($row['total'] ?? 0) > 0;
    }

    public function getLookups(int $brandId): array
    {
        return array(
            'branches' => $this->fetchAll(
                "SELECT id, branch_name AS name FROM hrms_branches WHERE brand_id = ? ORDER BY branch_name ASC",
                array($brandId)
            ),
            'departments' => $this->fetchAll(
                "SELECT id, department_name AS name FROM hrms_departments WHERE brand_id = ? ORDER BY department_name ASC",
                array($brandId)
            ),
            'designations' => $this->fetchAll(
                "SELECT id, designation_name AS name FROM hrms_designations WHERE brand_id = ? ORDER BY designation_name ASC",
                array($brandId)
            ),
            'jobs' => $this->fetchAll(
                "SELECT id, job_title AS name, job_title, status, openings, hired_count FROM hrms_recruitment_jobs WHERE brand_id = ? ORDER BY FIELD(status, 'open','draft','paused','closed','cancelled'), job_title ASC",
                array($brandId)
            ),
            'candidates' => $this->fetchAll(
                "SELECT c.id, c.display_name AS name, c.display_name, c.email, c.mobile, c.candidate_status,
                        app.job_id, app.id AS application_id, j.job_title
                 FROM hrms_recruitment_candidates c
                 LEFT JOIN (
                    SELECT a1.*
                    FROM hrms_recruitment_applications a1
                    INNER JOIN (
                        SELECT brand_id, candidate_id, MAX(id) AS max_id
                        FROM hrms_recruitment_applications
                        WHERE brand_id = ?
                        GROUP BY brand_id, candidate_id
                    ) latest ON latest.max_id = a1.id
                 ) app ON app.candidate_id = c.id AND app.brand_id = c.brand_id
                 LEFT JOIN hrms_recruitment_jobs j ON j.id = app.job_id
                 WHERE c.brand_id = ? AND c.candidate_status NOT IN ('hired','rejected','withdrawn')
                 ORDER BY FIELD(c.candidate_status, 'new','screening','shortlisted','interview','selected','offered','offer_accepted','onboarding'), c.display_name ASC
                 LIMIT 250",
                array($brandId, $brandId)
            ),
            'offer_candidates' => $this->getOfferEligibleCandidates($brandId),
            'employees' => $this->fetchAll(
                "SELECT id, display_name AS name, employee_code, work_email FROM hrms_users WHERE brand_id = ? ORDER BY display_name ASC LIMIT 250",
                array($brandId)
            ),
        );
    }

    public function getCandidates(int $brandId, array $filters = array()): array
    {
        $limit = $this->safeLimit($filters['limit'] ?? 80, 80, 200);
        $status = $this->safeString($filters['status'] ?? '');
        $jobId = (int) ($filters['job_id'] ?? 0);
        $former = $this->safeString($filters['former'] ?? '');

        $where = 'c.brand_id = ?';
        $params = array($brandId);

        if ($status !== '') {
            $where .= ' AND c.candidate_status = ?';
            $params[] = $status;
        }

        if ($jobId > 0) {
            $where .= ' AND app.job_id = ?';
            $params[] = $jobId;
        }

        if ($former === '1' || $former === '0') {
            $where .= ' AND c.is_former_employee = ?';
            $params[] = (int) $former;
        }

        $sql = "SELECT c.*, app.job_id, app.application_status, app.id AS application_id, j.job_title
                FROM hrms_recruitment_candidates c
                LEFT JOIN (
                    SELECT a1.*
                    FROM hrms_recruitment_applications a1
                    INNER JOIN (
                        SELECT brand_id, candidate_id, MAX(id) AS max_id
                        FROM hrms_recruitment_applications
                        WHERE brand_id = ?
                        GROUP BY brand_id, candidate_id
                    ) latest ON latest.max_id = a1.id
                ) app ON app.candidate_id = c.id AND app.brand_id = c.brand_id
                LEFT JOIN hrms_recruitment_jobs j ON j.id = app.job_id
                WHERE {$where}
                ORDER BY FIELD(c.candidate_status, 'new','screening','shortlisted','interview','selected','offered','offer_accepted','onboarding','hired','rejected','withdrawn'),
                         COALESCE(c.updated_at, c.created_at) DESC
                LIMIT {$limit}";

        array_unshift($params, $brandId);

        return $this->fetchAll($sql, $params);
    }

    public function getOfferEligibleCandidates(int $brandId, int $limit = 150): array
    {
        $limit = $this->safeLimit($limit, 150, 200);
        $sql = "SELECT c.*, app.job_id, app.application_status, app.id AS application_id, j.job_title
                FROM hrms_recruitment_candidates c
                INNER JOIN (
                    SELECT a1.*
                    FROM hrms_recruitment_applications a1
                    INNER JOIN (
                        SELECT brand_id, candidate_id, MAX(id) AS max_id
                        FROM hrms_recruitment_applications
                        WHERE brand_id = ?
                        GROUP BY brand_id, candidate_id
                    ) latest ON latest.max_id = a1.id
                ) app ON app.candidate_id = c.id AND app.brand_id = c.brand_id
                LEFT JOIN hrms_recruitment_jobs j ON j.id = app.job_id
                WHERE c.brand_id = ?
                  AND app.job_id > 0
                  AND c.candidate_status IN ('shortlisted','interview','selected','offered','offer_accepted')
                ORDER BY FIELD(c.candidate_status, 'selected','interview','shortlisted','offered','offer_accepted'), c.display_name ASC
                LIMIT {$limit}";

        return $this->fetchAll($sql, array($brandId, $brandId));
    }

    public function getCandidatesAwaitingOfferRecord(int $brandId, int $limit = 40): array
    {
        $limit = $this->safeLimit($limit, 40, 80);

        $sql = "SELECT c.id, c.display_name, c.display_name AS candidate_name, c.email, c.candidate_status,
                       c.expected_ctc, app.job_id, app.id AS application_id, j.job_title
                FROM hrms_recruitment_candidates c
                LEFT JOIN (
                    SELECT a1.*
                    FROM hrms_recruitment_applications a1
                    INNER JOIN (
                        SELECT brand_id, candidate_id, MAX(id) AS max_id
                        FROM hrms_recruitment_applications
                        WHERE brand_id = ?
                        GROUP BY brand_id, candidate_id
                    ) latest ON latest.max_id = a1.id
                ) app ON app.candidate_id = c.id AND app.brand_id = c.brand_id
                LEFT JOIN hrms_recruitment_jobs j ON j.id = app.job_id
                WHERE c.brand_id = ?
                  AND c.candidate_status IN ('offered', 'selected')
                  AND NOT EXISTS (
                    SELECT 1
                    FROM hrms_recruitment_offers o
                    WHERE o.brand_id = c.brand_id
                      AND o.candidate_id = c.id
                      AND o.offer_status NOT IN ('cancelled', 'rejected', 'expired')
                  )
                ORDER BY FIELD(c.candidate_status, 'offered', 'selected'), c.updated_at DESC, c.display_name ASC
                LIMIT {$limit}";

        return $this->fetchAll($sql, array($brandId, $brandId));
    }

    public function getCandidateById(int $brandId, int $candidateId): array
    {
        if ($candidateId <= 0) {
            return array();
        }

        return $this->fetchOne(
            "SELECT c.*, app.job_id, app.application_status, app.id AS application_id, j.job_title
             FROM hrms_recruitment_candidates c
             LEFT JOIN (
                SELECT a1.*
                FROM hrms_recruitment_applications a1
                INNER JOIN (
                    SELECT brand_id, candidate_id, MAX(id) AS max_id
                    FROM hrms_recruitment_applications
                    WHERE brand_id = ?
                    GROUP BY brand_id, candidate_id
                ) latest ON latest.max_id = a1.id
             ) app ON app.candidate_id = c.id AND app.brand_id = c.brand_id
             LEFT JOIN hrms_recruitment_jobs j ON j.id = app.job_id
             WHERE c.brand_id = ? AND c.id = ?
             LIMIT 1",
            array($brandId, $brandId, $candidateId)
        );
    }

    public function createCandidate(int $brandId, int $actorUserId, array $payload): array
    {
        $firstName = $this->safeString($payload['first_name'] ?? '');
        $lastName = $this->safeString($payload['last_name'] ?? '');
        $displayName = $this->safeString($payload['display_name'] ?? trim($firstName . ' ' . $lastName));
        $email = $this->nullIfEmpty($payload['email'] ?? '');
        $mobile = $this->nullIfEmpty($payload['mobile'] ?? '');
        $jobId = (int) ($payload['job_id'] ?? 0);

        if ($displayName === '') {
            throw new \InvalidArgumentException('Candidate name is required.');
        }

        if ($email === null && $mobile === null) {
            throw new \InvalidArgumentException('Candidate email or mobile is required.');
        }

        $former = $this->detectFormerEmployee($brandId, $email, $mobile);
        $now = $this->now();

        $data = array(
            'brand_id' => $brandId,
            'first_name' => $firstName !== '' ? $firstName : $displayName,
            'last_name' => $lastName !== '' ? $lastName : null,
            'display_name' => $displayName,
            'email' => $email,
            'mobile' => $mobile,
            'current_company' => $this->nullIfEmpty($payload['current_company'] ?? ''),
            'current_designation' => $this->nullIfEmpty($payload['current_designation'] ?? ''),
            'total_experience_years' => $this->decimalOrNull($payload['total_experience_years'] ?? null),
            'current_ctc' => $this->decimalOrNull($payload['current_ctc'] ?? null),
            'expected_ctc' => $this->decimalOrNull($payload['expected_ctc'] ?? null),
            'notice_period_days' => $this->positiveIntOrNull($payload['notice_period_days'] ?? null),
            'source' => $this->pickValue($payload['source'] ?? 'manual', array('public_form','manual','import','referral','walk_in','consultancy','other'), 'manual'),
            'candidate_status' => 'new',
            'is_former_employee' => !empty($former) ? 1 : 0,
            'matched_hrms_user_id' => !empty($former) ? (int) ($former['user_id'] ?? 0) : null,
            'matched_exit_record_id' => !empty($former) ? (int) ($former['exit_record_id'] ?? 0) : null,
            'rehire_eligibility' => !empty($former) ? (string) ($former['rehire_eligibility'] ?? 'review_required') : 'unknown',
            'notes' => $this->nullIfEmpty($payload['notes'] ?? ''),
            'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'created_at' => $now,
            'updated_at' => $now,
        );

        $candidateId = $this->insertRow('hrms_recruitment_candidates', $data);
        if ($candidateId <= 0) {
            throw new \RuntimeException('Unable to create candidate.');
        }

        if ($jobId > 0) {
            $this->createOrUpdateCandidateApplication($brandId, $candidateId, $jobId, 'applied');
        }

        return $this->getCandidateById($brandId, $candidateId);
    }

    public function moveCandidateStage(int $brandId, int $candidateId, string $stage, int $actorUserId = 0, int $jobId = 0): array
    {
        $allowed = array('new','screening','shortlisted','interview','selected','offered','offer_accepted','onboarding','hired','withdrawn');
        $stage = $this->pickValue($stage, $allowed, 'new');

        if ($stage === 'offered') {
            throw new \InvalidArgumentException('Create an offer from Talent Offers instead of moving the candidate to Offered manually.');
        }
        if ($stage === 'offer_accepted') {
            throw new \InvalidArgumentException('Mark the offer as accepted on Talent Offers instead of moving the candidate stage manually.');
        }
        if ($stage === 'onboarding') {
            throw new \InvalidArgumentException('Start onboarding from an accepted offer on Talent Offers.');
        }
        if ($stage === 'hired') {
            throw new \InvalidArgumentException('Complete onboarding and employee conversion before marking the candidate as hired.');
        }

        $candidate = $this->requireCandidate($brandId, $candidateId);
        $now = $this->now();

        $ok = $this->updateRows('hrms_recruitment_candidates', array(
            'candidate_status' => $stage,
            'updated_at' => $now,
        ), array('id' => $candidateId, 'brand_id' => $brandId));

        if (!$ok) {
            throw new \RuntimeException('Unable to update candidate stage.');
        }

        $applicationJobId = $jobId > 0 ? $jobId : (int) ($candidate['job_id'] ?? 0);
        if ($applicationJobId > 0) {
            $applicationStatus = $this->mapCandidateStageToApplicationStatus($stage);
            $this->createOrUpdateCandidateApplication($brandId, $candidateId, $applicationJobId, $applicationStatus);
        }

        return $this->getCandidateById($brandId, $candidateId);
    }

    public function rejectCandidate(int $brandId, int $candidateId, int $actorUserId, array $payload): array
    {
        $candidate = $this->requireCandidate($brandId, $candidateId);
        $reason = $this->nullIfEmpty($payload['reason'] ?? $payload['rejection_reason'] ?? '');
        $now = $this->now();

        $ok = $this->updateRows('hrms_recruitment_candidates', array(
            'candidate_status' => 'rejected',
            'notes' => $reason !== null ? $reason : ($candidate['notes'] ?? null),
            'updated_at' => $now,
        ), array('id' => $candidateId, 'brand_id' => $brandId));

        if (!$ok) {
            throw new \RuntimeException('Unable to reject candidate.');
        }

        if (!empty($candidate['application_id'])) {
            $this->updateRows('hrms_recruitment_applications', array(
                'application_status' => 'rejected',
                'rejected_at' => $now,
                'rejection_reason' => $reason,
                'updated_at' => $now,
            ), array('id' => (int) $candidate['application_id'], 'brand_id' => $brandId));
        }

        return $this->getCandidateById($brandId, $candidateId);
    }

    public function getInterviews(int $brandId, array $filters = array()): array
    {
        $limit = $this->safeLimit($filters['limit'] ?? 40, 40, 120);

        $sql = "SELECT i.*, c.display_name AS candidate_name, c.email AS candidate_email, j.job_title, u.display_name AS interviewer_name
                FROM hrms_recruitment_interviews i
                LEFT JOIN hrms_recruitment_candidates c ON c.id = i.candidate_id
                LEFT JOIN hrms_recruitment_jobs j ON j.id = i.job_id
                LEFT JOIN hrms_users u ON u.id = i.interviewer_user_id
                WHERE i.brand_id = ?
                ORDER BY i.interview_at DESC
                LIMIT {$limit}";

        return $this->fetchAll($sql, array($brandId));
    }

    public function getCandidatesAwaitingInterviewSchedule(int $brandId, int $limit = 40): array
    {
        $limit = $this->safeLimit($limit, 40, 80);

        $sql = "SELECT c.id, c.display_name, c.display_name AS candidate_name, c.email, c.candidate_status,
                       app.job_id, app.id AS application_id, j.job_title
                FROM hrms_recruitment_candidates c
                LEFT JOIN (
                    SELECT a1.*
                    FROM hrms_recruitment_applications a1
                    INNER JOIN (
                        SELECT brand_id, candidate_id, MAX(id) AS max_id
                        FROM hrms_recruitment_applications
                        WHERE brand_id = ?
                        GROUP BY brand_id, candidate_id
                    ) latest ON latest.max_id = a1.id
                ) app ON app.candidate_id = c.id AND app.brand_id = c.brand_id
                LEFT JOIN hrms_recruitment_jobs j ON j.id = app.job_id
                WHERE c.brand_id = ?
                  AND c.candidate_status = 'interview'
                  AND NOT EXISTS (
                    SELECT 1
                    FROM hrms_recruitment_interviews i
                    WHERE i.brand_id = c.brand_id
                      AND i.candidate_id = c.id
                      AND i.status IN ('scheduled','rescheduled','completed')
                  )
                ORDER BY c.updated_at DESC, c.display_name ASC
                LIMIT {$limit}";

        return $this->fetchAll($sql, array($brandId, $brandId));
    }

    private function getInterviewById(int $brandId, int $interviewId): array
    {
        if ($brandId <= 0 || $interviewId <= 0) {
            return array();
        }
        $sql = "SELECT i.*, c.display_name AS candidate_name, c.email AS candidate_email, j.job_title, u.display_name AS interviewer_name
                FROM hrms_recruitment_interviews i
                LEFT JOIN hrms_recruitment_candidates c ON c.id = i.candidate_id
                LEFT JOIN hrms_recruitment_jobs j ON j.id = i.job_id
                LEFT JOIN hrms_users u ON u.id = i.interviewer_user_id
                WHERE i.brand_id = ? AND i.id = ?
                LIMIT 1";
        return $this->fetchOne($sql, array($brandId, $interviewId));
    }

    public function scheduleInterview(int $brandId, int $actorUserId, array $payload): array
    {
        $candidateId = (int) ($payload['candidate_id'] ?? 0);
        $jobId = (int) ($payload['job_id'] ?? 0);
        $roundName = $this->safeString($payload['round_name'] ?? 'Interview');
        $interviewAt = $this->dateTimeOrNull($payload['interview_at'] ?? null);

        if ($candidateId <= 0) {
            throw new \InvalidArgumentException('Select a candidate before scheduling the interview.');
        }
        if ($jobId <= 0) {
            throw new \InvalidArgumentException('Select a job opening before scheduling the interview.');
        }
        if ($interviewAt === null) {
            throw new \InvalidArgumentException('Select a valid interview date and time.');
        }
        if ($roundName === '') {
            $roundName = 'Interview';
        }

        $this->requireCandidate($brandId, $candidateId);
        $this->requireJob($brandId, $jobId);
        $applicationId = $this->ensureCandidateApplicationId($brandId, $candidateId, $jobId, 'interview');
        $now = $this->now();

        $interviewId = $this->insertRow('hrms_recruitment_interviews', array(
            'brand_id' => $brandId,
            'application_id' => $applicationId,
            'candidate_id' => $candidateId,
            'job_id' => $jobId,
            'round_name' => $roundName,
            'interview_at' => $interviewAt,
            'interviewer_user_id' => (int) ($payload['interviewer_user_id'] ?? 0) ?: null,
            'mode' => $this->pickValue($payload['mode'] ?? 'online', array('phone','online','offline'), 'online'),
            'meeting_link' => $this->nullIfEmpty($payload['meeting_link'] ?? ''),
            'location' => $this->nullIfEmpty($payload['location'] ?? ''),
            'status' => 'scheduled',
            'result' => 'pending',
            'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'created_at' => $now,
            'updated_at' => $now,
        ));

        if ($interviewId <= 0) {
            throw new \RuntimeException('Unable to schedule interview.');
        }

        $this->moveCandidateStage($brandId, $candidateId, 'interview', $actorUserId, $jobId);
        return $this->getInterviewById($brandId, $interviewId);
    }

    public function updateInterview(int $brandId, int $interviewId, int $actorUserId, array $payload): array
    {
        if ($interviewId <= 0) {
            throw new \InvalidArgumentException('Interview ID is missing.');
        }
        $existing = $this->getInterviewById($brandId, $interviewId);
        if (empty($existing)) {
            throw new \InvalidArgumentException('Interview was not found.');
        }

        $candidateId = (int) ($payload['candidate_id'] ?? ($existing['candidate_id'] ?? 0));
        $jobId = (int) ($payload['job_id'] ?? ($existing['job_id'] ?? 0));
        $interviewAt = $this->dateTimeOrNull($payload['interview_at'] ?? ($existing['interview_at'] ?? null));
        if ($candidateId <= 0 || $jobId <= 0 || $interviewAt === null) {
            throw new \InvalidArgumentException('Candidate, job and interview time are required.');
        }

        $applicationId = $this->ensureCandidateApplicationId($brandId, $candidateId, $jobId, 'interview');
        $now = $this->now();
        $ok = $this->updateRows('hrms_recruitment_interviews', array(
            'application_id' => $applicationId,
            'candidate_id' => $candidateId,
            'job_id' => $jobId,
            'round_name' => $this->safeString($payload['round_name'] ?? ($existing['round_name'] ?? 'Interview')) ?: 'Interview',
            'interview_at' => $interviewAt,
            'interviewer_user_id' => (int) ($payload['interviewer_user_id'] ?? 0) ?: null,
            'mode' => $this->pickValue($payload['mode'] ?? ($existing['mode'] ?? 'online'), array('phone','online','offline'), 'online'),
            'meeting_link' => $this->nullIfEmpty($payload['meeting_link'] ?? ''),
            'location' => $this->nullIfEmpty($payload['location'] ?? ''),
            'status' => 'rescheduled',
            'updated_at' => $now,
        ), array('id' => $interviewId, 'brand_id' => $brandId));

        if (!$ok) {
            throw new \RuntimeException('Unable to update interview.');
        }
        $this->moveCandidateStage($brandId, $candidateId, 'interview', $actorUserId, $jobId);
        return $this->getInterviewById($brandId, $interviewId);
    }

    public function saveInterviewFeedback(int $brandId, int $interviewId, int $actorUserId, array $payload): array
    {
        if ($interviewId <= 0) {
            throw new \InvalidArgumentException('Interview ID is missing.');
        }
        $existing = $this->getInterviewById($brandId, $interviewId);
        if (empty($existing)) {
            throw new \InvalidArgumentException('Interview was not found.');
        }

        $result = $this->pickValue($payload['result'] ?? 'pending', array('pending','selected','rejected','hold','next_round'), 'pending');
        $now = $this->now();
        $ok = $this->updateRows('hrms_recruitment_interviews', array(
            'status' => 'completed',
            'rating' => $this->decimalOrNull($payload['rating'] ?? null),
            'feedback' => $this->nullIfEmpty($payload['feedback'] ?? ''),
            'result' => $result,
            'updated_at' => $now,
        ), array('id' => $interviewId, 'brand_id' => $brandId));

        if (!$ok) {
            throw new \RuntimeException('Unable to save interview feedback.');
        }

        $candidateId = (int) ($existing['candidate_id'] ?? 0);
        $jobId = (int) ($existing['job_id'] ?? 0);
        if ($candidateId > 0 && $jobId > 0) {
            if ($result === 'selected') {
                $this->moveCandidateStage($brandId, $candidateId, 'selected', $actorUserId, $jobId);
            } elseif ($result === 'rejected') {
                $this->rejectCandidate($brandId, $candidateId, $actorUserId, array('reason' => 'Rejected from interview feedback.'));
            } elseif ($result === 'next_round' || $result === 'hold' || $result === 'pending') {
                $this->createOrUpdateCandidateApplication($brandId, $candidateId, $jobId, 'interview_completed');
            }
        }

        return $this->getInterviewById($brandId, $interviewId);
    }

    public function cancelInterview(int $brandId, int $interviewId, int $actorUserId): array
    {
        if ($interviewId <= 0) {
            throw new \InvalidArgumentException('Interview ID is missing.');
        }
        $existing = $this->getInterviewById($brandId, $interviewId);
        if (empty($existing)) {
            throw new \InvalidArgumentException('Interview was not found.');
        }
        $ok = $this->updateRows('hrms_recruitment_interviews', array(
            'status' => 'cancelled',
            'updated_at' => $this->now(),
        ), array('id' => $interviewId, 'brand_id' => $brandId));
        if (!$ok) {
            throw new \RuntimeException('Unable to cancel interview.');
        }
        return $this->getInterviewById($brandId, $interviewId);
    }

    public function getOffers(int $brandId, array $filters = array()): array
    {
        $limit = $this->safeLimit($filters['limit'] ?? 40, 40, 120);

        $templateNameSelect = $this->tableExists('hrms_offer_letter_templates') ? 'tpl.template_name AS template_name' : 'NULL AS template_name';
        $templateJoin = $this->tableExists('hrms_offer_letter_templates') ? 'LEFT JOIN hrms_offer_letter_templates tpl ON tpl.id = o.offer_template_id' : '';

        $sql = "SELECT o.*, c.display_name AS candidate_name, c.email AS candidate_email, j.job_title,
                       d.department_name AS department_name, des.designation_name AS designation_name,
                       {$templateNameSelect}
                FROM hrms_recruitment_offers o
                LEFT JOIN hrms_recruitment_candidates c ON c.id = o.candidate_id
                LEFT JOIN hrms_recruitment_jobs j ON j.id = o.job_id
                LEFT JOIN hrms_departments d ON d.id = o.offered_department_id
                LEFT JOIN hrms_designations des ON des.id = o.offered_designation_id
                {$templateJoin}
                WHERE o.brand_id = ?
                ORDER BY o.created_at DESC
                LIMIT {$limit}";

        return $this->fetchAll($sql, array($brandId));
    }

    public function getOfferLetterTemplates(int $brandId): array
    {
        if (!$this->tableExists('hrms_offer_letter_templates')) {
            return array();
        }

        return $this->fetchAll(
            "SELECT * FROM hrms_offer_letter_templates
             WHERE brand_id = ? AND status = 'active'
             ORDER BY is_default DESC, template_name ASC",
            array($brandId)
        );
    }

    public function getOfferById(int $brandId, int $offerId): array
    {
        if ($brandId <= 0 || $offerId <= 0) {
            return array();
        }

        $templateNameSelect = $this->tableExists('hrms_offer_letter_templates') ? 'tpl.template_name AS template_name' : 'NULL AS template_name';
        $templateJoin = $this->tableExists('hrms_offer_letter_templates') ? 'LEFT JOIN hrms_offer_letter_templates tpl ON tpl.id = o.offer_template_id' : '';

        $sql = "SELECT o.*, c.display_name AS candidate_name, c.email AS candidate_email, c.mobile AS candidate_mobile,
                       j.job_title,
                       b.branch_name AS branch_name,
                       d.department_name AS department_name,
                       des.designation_name AS designation_name,
                       {$templateNameSelect}
                FROM hrms_recruitment_offers o
                LEFT JOIN hrms_recruitment_candidates c ON c.id = o.candidate_id
                LEFT JOIN hrms_recruitment_jobs j ON j.id = o.job_id
                LEFT JOIN hrms_branches b ON b.id = o.offered_branch_id
                LEFT JOIN hrms_departments d ON d.id = o.offered_department_id
                LEFT JOIN hrms_designations des ON des.id = o.offered_designation_id
                {$templateJoin}
                WHERE o.brand_id = ? AND o.id = ?
                LIMIT 1";

        return $this->fetchOne($sql, array($brandId, $offerId));
    }

    public function createOffer(int $brandId, int $actorUserId, array $payload): array
    {
        $candidateId = (int) ($payload['candidate_id'] ?? 0);
        $jobId = (int) ($payload['job_id'] ?? 0);

        if ($candidateId <= 0) {
            throw new \InvalidArgumentException('Select a candidate for this offer.');
        }
        if ($jobId <= 0) {
            throw new \InvalidArgumentException('Select a job opening for this offer.');
        }

        $this->requireCandidate($brandId, $candidateId);
        $job = $this->requireJob($brandId, $jobId);
        $applicationId = $this->ensureCandidateApplicationId($brandId, $candidateId, $jobId, 'offered');
        $now = $this->now();

        $offerId = $this->insertRow('hrms_recruitment_offers', array(
            'brand_id' => $brandId,
            'application_id' => $applicationId,
            'candidate_id' => $candidateId,
            'job_id' => $jobId,
            'offered_branch_id' => \App\Services\HRMS\Authorization\FactorBranchId::normalize($payload['offered_branch_id'] ?? ($job['branch_id'] ?? '')) ?: null,
            'offered_department_id' => (int) ($payload['offered_department_id'] ?? ($job['department_id'] ?? 0)) ?: null,
            'offered_designation_id' => (int) ($payload['offered_designation_id'] ?? ($job['designation_id'] ?? 0)) ?: null,
            'offered_ctc' => $this->decimalOrNull($payload['offered_ctc'] ?? null),
            'joining_date' => $this->dateOrNull($payload['joining_date'] ?? null),
            'employment_type' => $this->pickValue($payload['employment_type'] ?? 'full_time', array('full_time','part_time','contract','intern','consultant'), 'full_time'),
            'initial_employment_stage' => $this->pickValue($payload['initial_employment_stage'] ?? 'probation', array('intern','trainee','probation','confirmed','contract_active'), 'probation'),
            'probation_months' => (int) ($payload['probation_months'] ?? 0) ?: null,
            'contract_months' => (int) ($payload['contract_months'] ?? 0) ?: null,
            'offer_status' => 'draft',
            'offer_template_id' => (int) ($payload['offer_template_id'] ?? 0) ?: null,
            'notes' => $this->nullIfEmpty($payload['notes'] ?? ''),
            'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'created_at' => $now,
            'updated_at' => $now,
        ));

        if ($offerId <= 0) {
            throw new \RuntimeException('Unable to create offer.');
        }

        $this->updateCandidateAndApplicationForOffer($brandId, $candidateId, $applicationId, 'offered', null);
        return $this->getOfferById($brandId, $offerId);
    }

    public function updateOffer(int $brandId, int $offerId, int $actorUserId, array $payload): array
    {
        $offer = $this->requireOffer($brandId, $offerId);
        $jobId = (int) ($payload['job_id'] ?? ($offer['job_id'] ?? 0));
        $candidateId = (int) ($payload['candidate_id'] ?? ($offer['candidate_id'] ?? 0));

        if ($candidateId <= 0 || $jobId <= 0) {
            throw new \InvalidArgumentException('Candidate and job opening are required.');
        }

        $this->requireCandidate($brandId, $candidateId);
        $job = $this->requireJob($brandId, $jobId);
        $applicationId = $this->ensureCandidateApplicationId($brandId, $candidateId, $jobId, (string) ($offer['offer_status'] ?? 'offered'));
        $now = $this->now();

        $ok = $this->updateRows('hrms_recruitment_offers', array(
            'application_id' => $applicationId,
            'candidate_id' => $candidateId,
            'job_id' => $jobId,
            'offered_branch_id' => \App\Services\HRMS\Authorization\FactorBranchId::normalize($payload['offered_branch_id'] ?? ($job['branch_id'] ?? ($offer['offered_branch_id'] ?? ''))) ?: null,
            'offered_department_id' => (int) ($payload['offered_department_id'] ?? ($job['department_id'] ?? 0)) ?: null,
            'offered_designation_id' => (int) ($payload['offered_designation_id'] ?? ($job['designation_id'] ?? 0)) ?: null,
            'offered_ctc' => $this->decimalOrNull($payload['offered_ctc'] ?? null),
            'joining_date' => $this->dateOrNull($payload['joining_date'] ?? null),
            'employment_type' => $this->pickValue($payload['employment_type'] ?? ($offer['employment_type'] ?? 'full_time'), array('full_time','part_time','contract','intern','consultant'), 'full_time'),
            'initial_employment_stage' => $this->pickValue($payload['initial_employment_stage'] ?? ($offer['initial_employment_stage'] ?? 'probation'), array('intern','trainee','probation','confirmed','contract_active'), 'probation'),
            'probation_months' => (int) ($payload['probation_months'] ?? 0) ?: null,
            'contract_months' => (int) ($payload['contract_months'] ?? 0) ?: null,
            'offer_template_id' => (int) ($payload['offer_template_id'] ?? 0) ?: null,
            'notes' => $this->nullIfEmpty($payload['notes'] ?? ''),
            'updated_at' => $now,
        ), array('id' => $offerId, 'brand_id' => $brandId));

        if (!$ok) {
            throw new \RuntimeException('Unable to update offer.');
        }

        return $this->getOfferById($brandId, $offerId);
    }

    public function changeOfferStatus(int $brandId, int $offerId, string $status, int $actorUserId): array
    {
        $offer = $this->requireOffer($brandId, $offerId);
        $status = $this->pickValue($status, array('draft','sent','accepted','rejected','expired','cancelled'), 'draft');
        $now = $this->now();

        $data = array('offer_status' => $status, 'updated_at' => $now);
        if ($status === 'sent') { $data['offer_sent_at'] = $now; }
        if ($status === 'accepted') { $data['accepted_at'] = $now; }
        if ($status === 'rejected') { $data['rejected_at'] = $now; }
        if ($status === 'cancelled') { $data['cancelled_at'] = $now; }

        $ok = $this->updateRows('hrms_recruitment_offers', $data, array('id' => $offerId, 'brand_id' => $brandId));
        if (!$ok) {
            throw new \RuntimeException('Unable to update offer status.');
        }

        $this->updateCandidateAndApplicationForOffer(
            $brandId,
            (int) ($offer['candidate_id'] ?? 0),
            (int) ($offer['application_id'] ?? 0),
            $status,
            $status === 'rejected' ? 'Offer rejected.' : null
        );

        $updated = $this->getOfferById($brandId, $offerId);
        // Issue moment: automatic optional DMS sync (invisible to UI).
        if (in_array($status, array('sent', 'accepted'), true)) {
            $this->syncOfferLetterToDmsQuietly($updated, $actorUserId, false);
            $updated = $this->getOfferById($brandId, $offerId);
        }

        return $updated;
    }

    public function generateOfferLetter(int $brandId, int $offerId, int $actorUserId): array
    {
        $offer = $this->requireOffer($brandId, $offerId);
        $template = $this->getOfferTemplateForOffer($brandId, (int) ($offer['offer_template_id'] ?? 0));
        $html = (string) ($template['template_html'] ?? $this->defaultOfferTemplateHtml());
        $html = $this->renderOfferTemplate($html, $offer);
        $now = $this->now();

        $ok = $this->updateRows('hrms_recruitment_offers', array(
            'offer_template_id' => !empty($template['id']) ? (int) $template['id'] : ((int) ($offer['offer_template_id'] ?? 0) ?: null),
            'offer_letter_html' => $html,
            'offer_letter_generated_at' => $now,
            'updated_at' => $now,
        ), array('id' => $offerId, 'brand_id' => $brandId));

        if (!$ok) {
            throw new \RuntimeException('Unable to generate offer letter.');
        }

        $updated = $this->getOfferById($brandId, $offerId);
        // If already issued, regenerating creates DMS Version N (same Document ID).
        // Draft generation stays local-only.
        $this->syncOfferLetterToDmsQuietly($updated, $actorUserId, true);
        return $this->getOfferById($brandId, $offerId);
    }

    /**
     * Optional, non-blocking DMS sync. Never throws; never blocks HRMS workflow.
     *
     * @param array $offer
     * @param int $actorUserId
     * @param bool $forceNewVersion
     * @return void
     */
    private function syncOfferLetterToDmsQuietly(array $offer, int $actorUserId, bool $forceNewVersion = false): void
    {
        try {
            $sync = new \App\Services\Hrms\HrmsOfferLetterDmsSync();
            $result = $sync->syncOfferLetter($offer, $actorUserId, $forceNewVersion);
            $syncStatus = (string) ($result['sync_status'] ?? '');
            if ($syncStatus === 'not_applicable') {
                return;
            }

            $offerId = (int) ($offer['id'] ?? 0);
            $brandId = (int) ($offer['brand_id'] ?? 0);
            if ($offerId <= 0 || $brandId <= 0) {
                return;
            }

            $patch = array('updated_at' => $this->now());
            if ($this->hasColumn('hrms_recruitment_offers', 'dms_sync_status')) {
                $patch['dms_sync_status'] = $syncStatus !== '' ? $syncStatus : 'pending';
            }
            if ($this->hasColumn('hrms_recruitment_offers', 'dms_last_sync_at')) {
                $patch['dms_last_sync_at'] = $this->now();
            }
            if ($this->hasColumn('hrms_recruitment_offers', 'dms_last_sync_error')) {
                $patch['dms_last_sync_error'] = ($syncStatus === 'stored')
                    ? null
                    : substr((string) ($result['message'] ?? ''), 0, 500);
            }

            if ($syncStatus === 'stored' && (int) ($result['document_id'] ?? 0) > 0) {
                if ($this->hasColumn('hrms_recruitment_offers', 'offer_letter_document_id')) {
                    $patch['offer_letter_document_id'] = (int) $result['document_id'];
                }
                if ($this->hasColumn('hrms_recruitment_offers', 'offer_letter_document_no')) {
                    $patch['offer_letter_document_no'] = (string) ($result['document_no'] ?? '');
                }
            }

            $this->updateRows('hrms_recruitment_offers', $patch, array('id' => $offerId, 'brand_id' => $brandId));
        } catch (\Throwable $e) {
            log_message('error', 'HRMS offer DMS sync quiet failure: ' . $e->getMessage());
            try {
                $offerId = (int) ($offer['id'] ?? 0);
                $brandId = (int) ($offer['brand_id'] ?? 0);
                if ($offerId > 0 && $brandId > 0 && $this->hasColumn('hrms_recruitment_offers', 'dms_sync_status')) {
                    $this->updateRows('hrms_recruitment_offers', array(
                        'dms_sync_status' => 'retry_pending',
                        'dms_last_sync_error' => substr($e->getMessage(), 0, 500),
                        'updated_at' => $this->now(),
                    ), array('id' => $offerId, 'brand_id' => $brandId));
                }
            } catch (\Throwable $ignored) {
                // never block
            }
        }
    }

    public function startOnboardingFromOffer(int $brandId, int $offerId, int $actorUserId): array
    {
        $offer = $this->requireOffer($brandId, $offerId);
        if (($offer['offer_status'] ?? '') !== 'accepted') {
            throw new \InvalidArgumentException('Only accepted offers can start onboarding.');
        }

        $existing = $this->fetchOne(
            "SELECT * FROM hrms_onboarding_records WHERE brand_id = ? AND offer_id = ? LIMIT 1",
            array($brandId, $offerId)
        );

        if (!empty($existing)) {
            $this->createDefaultOnboardingTasks($brandId, (int) $existing['id'], $actorUserId);
            $record = $this->getOnboardingRecordById($brandId, (int) $existing['id']);
            $this->onboardingDocumentsModel()->ensureChecklistRows(
                $brandId,
                (int) $existing['id'],
                (int) ($offer['candidate_id'] ?? 0),
                $record
            );
            return $record;
        }

        $now = $this->now();
        $onboardingId = $this->insertRow('hrms_onboarding_records', array(
            'brand_id' => $brandId,
            'candidate_id' => (int) ($offer['candidate_id'] ?? 0) ?: null,
            'application_id' => (int) ($offer['application_id'] ?? 0) ?: null,
            'offer_id' => $offerId,
            'user_id' => null,
            'onboarding_type' => 'candidate_joining',
            'onboarding_status' => 'in_progress',
            'joining_date' => $this->dateOrNull($offer['joining_date'] ?? null),
            'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'created_at' => $now,
            'updated_at' => $now,
        ));

        if ($onboardingId <= 0) {
            throw new \RuntimeException('Unable to start onboarding.');
        }

        $this->createDefaultOnboardingTasks($brandId, $onboardingId, $actorUserId);
        $record = $this->getOnboardingRecordById($brandId, $onboardingId);
        $this->onboardingDocumentsModel()->ensureChecklistRows(
            $brandId,
            $onboardingId,
            (int) ($offer['candidate_id'] ?? 0),
            $record
        );
        $this->updateCandidateAndApplicationForOffer($brandId, (int) ($offer['candidate_id'] ?? 0), (int) ($offer['application_id'] ?? 0), 'onboarding', null);
        return $record;
    }

    public function createOfferTemplate(int $brandId, int $actorUserId, array $payload): array
    {
        if (!$this->tableExists('hrms_offer_letter_templates')) {
            throw new \InvalidArgumentException('Offer template table is missing. Run the offer template migration first.');
        }

        $name = $this->safeString($payload['template_name'] ?? '');
        $html = trim((string) ($payload['template_html'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Template name is required.');
        }
        if ($html === '') {
            throw new \InvalidArgumentException('Template content is required.');
        }

        $now = $this->now();
        $id = $this->insertRow('hrms_offer_letter_templates', array(
            'brand_id' => $brandId,
            'template_name' => $name,
            'template_type' => $this->pickValue($payload['template_type'] ?? 'general', array('full_time','intern','contract','probation','consultant','general'), 'general'),
            'template_html' => $html,
            'status' => 'active',
            'is_default' => 0,
            'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'created_at' => $now,
            'updated_at' => $now,
        ));

        if ($id <= 0) {
            throw new \RuntimeException('Unable to save offer template.');
        }

        return $this->fetchOne('SELECT * FROM hrms_offer_letter_templates WHERE id = ? AND brand_id = ? LIMIT 1', array($id, $brandId));
    }

    public function getOnboardingRecords(int $brandId, array $filters = array()): array
    {
        $limit = $this->safeLimit($filters['limit'] ?? 40, 40, 120);

        $sql = "SELECT o.*, c.first_name AS candidate_first_name, c.last_name AS candidate_last_name,
                       c.display_name AS candidate_name, c.email AS candidate_email, c.mobile AS candidate_mobile,
                       c.city AS candidate_city, c.candidate_status,
                       u.display_name AS employee_name,
                       off.offered_branch_id, off.offered_department_id, off.offered_designation_id,
                       off.employment_type AS offer_employment_type, off.initial_employment_stage,
                       off.joining_date AS offer_joining_date, off.offer_status,
                       j.job_title, j.branch_id AS job_branch_id, j.department_id AS job_department_id, j.designation_id AS job_designation_id,
                       b.branch_name, d.department_name, des.designation_name,
                       task_stats.total_tasks, task_stats.completed_tasks,
                       non_account_stats.pending_non_account_tasks
                FROM hrms_onboarding_records o
                LEFT JOIN hrms_recruitment_candidates c ON c.id = o.candidate_id
                LEFT JOIN hrms_recruitment_offers off ON off.id = o.offer_id
                LEFT JOIN hrms_recruitment_jobs j ON j.id = off.job_id
                LEFT JOIN hrms_branches b ON b.id = COALESCE(off.offered_branch_id, j.branch_id)
                LEFT JOIN hrms_departments d ON d.id = COALESCE(off.offered_department_id, j.department_id)
                LEFT JOIN hrms_designations des ON des.id = COALESCE(off.offered_designation_id, j.designation_id)
                LEFT JOIN hrms_users u ON u.id = o.user_id
                LEFT JOIN (
                    SELECT onboarding_id,
                           COUNT(*) AS total_tasks,
                           SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed_tasks
                    FROM hrms_onboarding_tasks
                    WHERE brand_id = ?
                    GROUP BY onboarding_id
                ) task_stats ON task_stats.onboarding_id = o.id
                LEFT JOIN (
                    SELECT onboarding_id,
                           SUM(CASE WHEN task_type <> 'account' AND status NOT IN ('completed','skipped') THEN 1 ELSE 0 END) AS pending_non_account_tasks
                    FROM hrms_onboarding_tasks
                    WHERE brand_id = ?
                    GROUP BY onboarding_id
                ) non_account_stats ON non_account_stats.onboarding_id = o.id
                WHERE o.brand_id = ?
                ORDER BY o.updated_at DESC, o.created_at DESC
                LIMIT {$limit}";

        return $this->fetchAll($sql, array($brandId, $brandId, $brandId));
    }

    public function getOnboardingRecordById(int $brandId, int $onboardingId): array
    {
        if ($brandId <= 0 || $onboardingId <= 0) {
            return array();
        }

        $sql = "SELECT o.*, c.first_name AS candidate_first_name, c.last_name AS candidate_last_name,
                       c.display_name AS candidate_name, c.email AS candidate_email, c.mobile AS candidate_mobile,
                       c.city AS candidate_city, c.candidate_status,
                       u.display_name AS employee_name,
                       off.offered_branch_id, off.offered_department_id, off.offered_designation_id,
                       off.employment_type AS offer_employment_type, off.initial_employment_stage,
                       off.joining_date AS offer_joining_date, off.offer_status,
                       j.job_title, j.branch_id AS job_branch_id, j.department_id AS job_department_id, j.designation_id AS job_designation_id,
                       b.branch_name, d.department_name, des.designation_name,
                       task_stats.total_tasks, task_stats.completed_tasks,
                       non_account_stats.pending_non_account_tasks
                FROM hrms_onboarding_records o
                LEFT JOIN hrms_recruitment_candidates c ON c.id = o.candidate_id
                LEFT JOIN hrms_recruitment_offers off ON off.id = o.offer_id
                LEFT JOIN hrms_recruitment_jobs j ON j.id = off.job_id
                LEFT JOIN hrms_branches b ON b.id = COALESCE(off.offered_branch_id, j.branch_id)
                LEFT JOIN hrms_departments d ON d.id = COALESCE(off.offered_department_id, j.department_id)
                LEFT JOIN hrms_designations des ON des.id = COALESCE(off.offered_designation_id, j.designation_id)
                LEFT JOIN hrms_users u ON u.id = o.user_id
                LEFT JOIN (
                    SELECT onboarding_id,
                           COUNT(*) AS total_tasks,
                           SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed_tasks
                    FROM hrms_onboarding_tasks
                    WHERE brand_id = ?
                    GROUP BY onboarding_id
                ) task_stats ON task_stats.onboarding_id = o.id
                LEFT JOIN (
                    SELECT onboarding_id,
                           SUM(CASE WHEN task_type <> 'account' AND status NOT IN ('completed','skipped') THEN 1 ELSE 0 END) AS pending_non_account_tasks
                    FROM hrms_onboarding_tasks
                    WHERE brand_id = ?
                    GROUP BY onboarding_id
                ) non_account_stats ON non_account_stats.onboarding_id = o.id
                WHERE o.brand_id = ? AND o.id = ?
                LIMIT 1";
        return $this->fetchOne($sql, array($brandId, $brandId, $brandId, $onboardingId));
    }

    public function getOnboardingTasks(int $brandId, int $onboardingId, int $actorUserId = 0): array
    {
        $this->requireOnboardingRecord($brandId, $onboardingId);
        $this->createDefaultOnboardingTasks($brandId, $onboardingId, $actorUserId);
        return $this->fetchAll(
            "SELECT * FROM hrms_onboarding_tasks
             WHERE brand_id = ? AND onboarding_id = ?
             ORDER BY FIELD(task_type, 'document','verification','salary','shift','account','asset','training','other'), id ASC",
            array($brandId, $onboardingId)
        );
    }

    public function createDefaultOnboardingTasks(int $brandId, int $onboardingId, int $actorUserId = 0): void
    {
        if ($brandId <= 0 || $onboardingId <= 0) {
            return;
        }

        $record = $this->getOnboardingRecordById($brandId, $onboardingId);
        if (empty($record)) {
            $record = array('brand_id' => $brandId, 'id' => $onboardingId);
        }

        $this->onboardingChecklistModel()->ensureTaskRows($brandId, $onboardingId, $record, $actorUserId);
    }

    public function updateOnboardingTask(int $brandId, int $taskId, int $actorUserId, array $payload): array
    {
        if ($taskId <= 0) {
            throw new \InvalidArgumentException('Task ID is missing.');
        }
        $task = $this->fetchOne('SELECT * FROM hrms_onboarding_tasks WHERE id = ? AND brand_id = ? LIMIT 1', array($taskId, $brandId));
        if (empty($task)) {
            throw new \InvalidArgumentException('Onboarding task was not found.');
        }
        $status = $this->pickValue($payload['status'] ?? 'pending', array('pending','in_progress','completed','skipped'), 'pending');
        $now = $this->now();
        $data = array(
            'status' => $status,
            'notes' => array_key_exists('notes', $payload) ? $this->nullIfEmpty($payload['notes']) : ($task['notes'] ?? null),
            'updated_at' => $now,
        );
        if ($status === 'completed') {
            $data['completed_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
            $data['completed_at'] = $now;
        } else {
            $data['completed_by_user_id'] = null;
            $data['completed_at'] = null;
        }
        $ok = $this->updateRows('hrms_onboarding_tasks', $data, array('id' => $taskId, 'brand_id' => $brandId));
        if (!$ok) {
            throw new \RuntimeException('Unable to update onboarding task.');
        }
        return $this->fetchOne('SELECT * FROM hrms_onboarding_tasks WHERE id = ? AND brand_id = ? LIMIT 1', array($taskId, $brandId));
    }

    public function markOnboardingReady(int $brandId, int $onboardingId, int $actorUserId): array
    {
        $this->requireOnboardingRecord($brandId, $onboardingId);
        $ok = $this->updateRows('hrms_onboarding_records', array('onboarding_status' => 'ready_to_join', 'updated_at' => $this->now()), array('id' => $onboardingId, 'brand_id' => $brandId));
        if (!$ok) {
            throw new \RuntimeException('Unable to mark onboarding ready.');
        }
        return $this->getOnboardingRecordById($brandId, $onboardingId);
    }

    public function cancelOnboarding(int $brandId, int $onboardingId, int $actorUserId): array
    {
        $record = $this->requireOnboardingRecord($brandId, $onboardingId);
        $ok = $this->updateRows('hrms_onboarding_records', array('onboarding_status' => 'cancelled', 'updated_at' => $this->now()), array('id' => $onboardingId, 'brand_id' => $brandId));
        if (!$ok) {
            throw new \RuntimeException('Unable to cancel onboarding.');
        }
        if (!empty($record['candidate_id'])) {
            $this->updateRows('hrms_recruitment_candidates', array('candidate_status' => 'offer_accepted', 'updated_at' => $this->now()), array('id' => (int) $record['candidate_id'], 'brand_id' => $brandId));
        }
        return $this->getOnboardingRecordById($brandId, $onboardingId);
    }

    public function verifyOnboardingEfactorRegistration(int $brandId, int $onboardingId, int $actorUserId): array
    {
        $record = $this->requireOnboardingRecord($brandId, $onboardingId);
        if (!empty($record['converted_user_id']) || !empty($record['user_id'])) {
            throw new \InvalidArgumentException('This onboarding record is already converted to an employee.');
        }

        if (!$this->onboardingNonAccountTasksComplete($brandId, $onboardingId)) {
            throw new \InvalidArgumentException('Complete the document, verification, payroll, shift, asset and orientation checklist before eFactor verification.');
        }

        $email = trim((string) ($record['candidate_email'] ?? ''));
        $mobile = trim((string) ($record['candidate_mobile'] ?? ''));
        if ($email === '' && $mobile === '') {
            throw new \InvalidArgumentException('Candidate email or mobile is missing. Update candidate details before eFactor verification.');
        }

        $employeeModel = new HRMSEmployeeModel();
        $result = $employeeModel->verifyEfactorUser($brandId, array(
            'email' => $email,
            'mobile' => $mobile,
        ), 0);

        if (empty($result['found'])) {
            $this->updateRows('hrms_onboarding_records', array(
                'onboarding_status' => 'verification_pending',
                'updated_at' => $this->now(),
            ), array('id' => $onboardingId, 'brand_id' => $brandId));
            throw new \InvalidArgumentException('No active eFactor user was found for this candidate email/mobile. Ask the candidate to register in eFactor first.');
        }

        if (empty($result['usable'])) {
            throw new \InvalidArgumentException('The matched eFactor user is inactive, deleted, or login-disabled.');
        }

        if (!empty($result['duplicate'])) {
            throw new \InvalidArgumentException('This eFactor user is already linked to another HRMS employee.');
        }

        $factorUser = $result['user'] ?? array();
        $factorUserId = (int) ($factorUser['id'] ?? 0);
        if ($factorUserId <= 0) {
            throw new \InvalidArgumentException('Unable to read the matched eFactor user ID.');
        }

        $this->updateRows('hrms_onboarding_records', array(
            'main_user_id' => $factorUserId,
            'onboarding_status' => 'verification_pending',
            'updated_at' => $this->now(),
        ), array('id' => $onboardingId, 'brand_id' => $brandId));

        $this->completeOnboardingTaskByKey($brandId, $onboardingId, 'efactor_register', $actorUserId, 'Candidate registration was requested/confirmed before verification.');
        $this->completeOnboardingTaskByKey($brandId, $onboardingId, 'efactor_verify', $actorUserId, 'Verified active eFactor user #' . $factorUserId . '.');

        $this->createTimeline(
            $brandId,
            'onboarding',
            $onboardingId,
            'onboarding.efactor_verified',
            'eFactor registration verified',
            'Candidate eFactor registration was verified before employee conversion.',
            $actorUserId
        );

        $this->onboardingDocumentsModel()->syncSubjectUserId($brandId, $onboardingId, $factorUserId);

        return $this->getOnboardingRecordById($brandId, $onboardingId);
    }

    public function convertOnboardingToEmployee(int $brandId, int $onboardingId, int $actorUserId): array
    {
        $record = $this->requireOnboardingRecord($brandId, $onboardingId);
        if (!empty($record['converted_user_id']) || !empty($record['user_id'])) {
            throw new \InvalidArgumentException('This onboarding record is already converted to an employee.');
        }

        if (!$this->onboardingNonAccountTasksComplete($brandId, $onboardingId)) {
            throw new \InvalidArgumentException('Complete the onboarding checklist before creating the employee.');
        }

        $factorUserId = (int) ($record['main_user_id'] ?? 0);
        if ($factorUserId <= 0) {
            $record = $this->verifyOnboardingEfactorRegistration($brandId, $onboardingId, $actorUserId);
            $factorUserId = (int) ($record['main_user_id'] ?? 0);
        }
        if ($factorUserId <= 0) {
            throw new \InvalidArgumentException('Verify the candidate eFactor registration before creating the employee.');
        }

        $blockingDocs = $this->onboardingDocumentsModel()->assertRequiredDocumentsReady($brandId, $onboardingId);
        if (!empty($blockingDocs)) {
            $messages = array();
            foreach ($blockingDocs as $item) {
                $messages[] = ($item['document_name'] ?? 'Document') . ' (' . ($item['reason'] ?? 'incomplete') . ')';
            }
            throw new \InvalidArgumentException('Required onboarding documents are incomplete: ' . implode('; ', $messages));
        }

        $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($record['offered_branch_id'] ?? ($record['job_branch_id'] ?? ''));
        $departmentId = (int) ($record['offered_department_id'] ?? 0) ?: (int) ($record['job_department_id'] ?? 0);
        $designationId = (int) ($record['offered_designation_id'] ?? 0) ?: (int) ($record['job_designation_id'] ?? 0);
        if ($branchId === '' || $departmentId <= 0 || $designationId <= 0) {
            throw new \InvalidArgumentException('Offer work assignment is incomplete. Please set branch, department and designation before employee creation.');
        }

        $displayName = trim((string) ($record['candidate_name'] ?? ''));
        $firstName = trim((string) ($record['candidate_first_name'] ?? ''));
        $lastName = trim((string) ($record['candidate_last_name'] ?? ''));
        if ($firstName === '' && $displayName !== '') {
            $parts = preg_split('/\s+/', $displayName, 2);
            $firstName = trim((string) ($parts[0] ?? ''));
            $lastName = $lastName !== '' ? $lastName : trim((string) ($parts[1] ?? ''));
        }
        if ($firstName === '') {
            throw new \InvalidArgumentException('Candidate name is missing. Update candidate details before employee creation.');
        }

        $email = trim((string) ($record['candidate_email'] ?? ''));
        $mobile = trim((string) ($record['candidate_mobile'] ?? ''));
        $joiningDate = $this->dateOrNull($record['joining_date'] ?? ($record['offer_joining_date'] ?? null));

        $employeePayload = array(
            'factor_user_id' => $factorUserId,
            'efactor_user_id' => $factorUserId,
            'efactor_email' => $email,
            'efactor_mobile' => $mobile,
            'branch_id' => $branchId,
            'department_id' => $departmentId,
            'designation_id' => $designationId,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'display_name' => $displayName !== '' ? $displayName : trim($firstName . ' ' . $lastName),
            'work_email' => $email,
            'personal_email' => $email,
            'mobile' => $mobile,
            'joining_date' => $joiningDate,
            'employment_type' => $this->pickValue($record['offer_employment_type'] ?? 'full_time', array('full_time','part_time','contract','intern','consultant'), 'full_time'),
            'employment_stage' => $this->pickValue($record['initial_employment_stage'] ?? 'probation', array('onboarding','intern','trainee','probation','confirmed','contract_active','notice_period','exited'), 'probation'),
            'recruited_from_candidate_id' => (int) ($record['candidate_id'] ?? 0) ?: null,
            'status' => 'active',
            'can_login' => 1,
            'erp_access_required' => 1,
        );

        $employeeModel = new HRMSEmployeeModel();
        $identity = $employeeModel->prepareEfactorEmployeePayload($brandId, $employeePayload, 0, $actorUserId);
        if (empty($identity['success'])) {
            throw new \InvalidArgumentException((string) ($identity['message'] ?? 'Unable to verify eFactor user before employee creation.'));
        }
        if (!empty($identity['employee_payload']) && is_array($identity['employee_payload'])) {
            $employeePayload = array_merge($employeePayload, $identity['employee_payload']);
        }

        $employeeId = $employeeModel->createEmployee($brandId, $employeePayload, $actorUserId);
        if ($employeeId <= 0) {
            throw new \RuntimeException('Unable to create employee from onboarding record.');
        }

        $now = $this->now();
        $this->updateRows('hrms_onboarding_records', array(
            'user_id' => $employeeId,
            'converted_user_id' => $employeeId,
            'main_user_id' => $factorUserId,
            'onboarding_status' => 'completed',
            'completed_at' => $now,
            'updated_at' => $now,
        ), array('id' => $onboardingId, 'brand_id' => $brandId));

        if (!empty($record['candidate_id'])) {
            $this->updateRows('hrms_recruitment_candidates', array(
                'candidate_status' => 'hired',
                'matched_hrms_user_id' => $employeeId,
                'updated_at' => $now,
            ), array('id' => (int) $record['candidate_id'], 'brand_id' => $brandId));
        }
        if (!empty($record['application_id'])) {
            $this->updateRows('hrms_recruitment_applications', array(
                'application_status' => 'hired',
                'updated_at' => $now,
            ), array('id' => (int) $record['application_id'], 'brand_id' => $brandId));
        }

        $this->completeOnboardingTaskByKey($brandId, $onboardingId, 'efactor_register', $actorUserId, 'Candidate registration was completed before employee creation.');
        $this->completeOnboardingTaskByKey($brandId, $onboardingId, 'efactor_verify', $actorUserId, 'Verified active eFactor user #' . $factorUserId . '.');
        $this->completeOnboardingTaskByKey($brandId, $onboardingId, 'create_employee', $actorUserId, 'Created HRMS employee #' . $employeeId . ' and synced ERP user access.');

        $erpUserId = (int) ($identity['erp_user_id'] ?? $factorUserId);
        if ($erpUserId > 0) {
            $this->onboardingDocumentsModel()->syncSubjectUserId($brandId, $onboardingId, $erpUserId);
        }

        $this->createTimeline(
            $brandId,
            'onboarding',
            $onboardingId,
            'onboarding.employee_created',
            'Employee created from onboarding',
            'Accepted candidate onboarding was converted to HRMS employee and ERP access.',
            $actorUserId
        );

        return array(
            'onboarding' => $this->getOnboardingRecordById($brandId, $onboardingId),
            'employee_id' => $employeeId,
            'factor_user_id' => $factorUserId,
            'erp_user_id' => (int) ($identity['erp_user_id'] ?? 0),
        );
    }

    private function onboardingNonAccountTasksComplete(int $brandId, int $onboardingId): bool
    {
        $pending = $this->countSql(
            "SELECT COUNT(*) AS total FROM hrms_onboarding_tasks WHERE brand_id = ? AND onboarding_id = ? AND task_type <> 'account' AND status NOT IN ('completed','skipped')",
            array($brandId, $onboardingId)
        );
        return $pending <= 0;
    }

    private function completeOnboardingTaskByKey(int $brandId, int $onboardingId, string $taskKey, int $actorUserId, string $notes = ''): void
    {
        $task = array();
        if ($this->hasColumn('hrms_onboarding_tasks', 'task_key')) {
            $task = $this->fetchOne(
                "SELECT id FROM hrms_onboarding_tasks WHERE brand_id = ? AND onboarding_id = ? AND task_key = ? LIMIT 1",
                array($brandId, $onboardingId, $taskKey)
            );
        }

        if (empty($task['id'])) {
            $titleMap = array(
                'efactor_register' => 'Ask candidate to register in eFactor app',
                'efactor_verify' => 'Verify eFactor registration and ERP identity',
                'create_employee' => 'Create HRMS employee and ERP user access',
            );
            $title = $titleMap[$taskKey] ?? '';
            if ($title === '') {
                return;
            }
            $task = $this->fetchOne(
                "SELECT id FROM hrms_onboarding_tasks WHERE brand_id = ? AND onboarding_id = ? AND LOWER(task_title) = LOWER(?) LIMIT 1",
                array($brandId, $onboardingId, $title)
            );
        }

        if (empty($task['id'])) {
            return;
        }

        $data = array(
            'status' => 'completed',
            'completed_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'completed_at' => $this->now(),
            'updated_at' => $this->now(),
        );
        if ($notes !== '') {
            $data['notes'] = $notes;
        }
        $this->updateRows('hrms_onboarding_tasks', $data, array('id' => (int) $task['id'], 'brand_id' => $brandId));
    }

    public function getEmployeeSyncRows(int $brandId, array $filters = array()): array
    {
        $limit = $this->safeLimit($filters['limit'] ?? 50, 50, 150);

        $sql = "SELECT u.id, u.employee_code, u.display_name, u.work_email, u.mobile, u.external_user_id,
                       u.main_user_sync_status, u.main_user_sync_error, u.main_user_synced_at,
                       d.department_name AS department_name, des.designation_name AS designation_name
                FROM hrms_users u
                LEFT JOIN hrms_departments d ON d.id = u.department_id
                LEFT JOIN hrms_designations des ON des.id = u.designation_id
                WHERE u.brand_id = ?
                ORDER BY FIELD(u.main_user_sync_status, 'failed','duplicate','pending','synced'), u.display_name ASC
                LIMIT {$limit}";

        return $this->fetchAll($sql, array($brandId));
    }

    public function getPublicForms(int $brandId, array $filters = array()): array
    {
        $limit = $this->safeLimit($filters['limit'] ?? 50, 50, 150);
        $status = $this->safeString($filters['status'] ?? '');

        $where = 'pfl.brand_id = ?';
        $params = array($brandId);

        if ($status !== '') {
            $where .= ' AND pfl.status = ?';
            $params[] = $status;
        }

        $titleColumn = $this->hasColumn('hrms_public_form_links', 'form_title') ? 'pfl.form_title' : "NULL AS form_title";
        $descriptionColumn = $this->hasColumn('hrms_public_form_links', 'form_description') ? 'pfl.form_description' : "NULL AS form_description";
        $schemaColumn = $this->hasColumn('hrms_public_form_links', 'form_schema_json') ? 'pfl.form_schema_json' : "NULL AS form_schema_json";
        $reusableColumn = $this->hasColumn('hrms_public_form_links', 'is_reusable') ? 'pfl.is_reusable' : "1 AS is_reusable";
        $maxColumn = $this->hasColumn('hrms_public_form_links', 'max_submissions') ? 'pfl.max_submissions' : "NULL AS max_submissions";

        $sql = "SELECT pfl.*, {$titleColumn}, {$descriptionColumn}, {$schemaColumn}, {$reusableColumn}, {$maxColumn},
                       j.job_title,
                       u.display_name AS employee_name,
                       COALESCE(sub_stats.submissions_count, 0) AS submissions_count,
                       COALESCE(sub_stats.pending_submissions, 0) AS pending_submissions
                FROM hrms_public_form_links pfl
                LEFT JOIN hrms_recruitment_jobs j ON j.id = pfl.reference_id AND pfl.reference_type = 'job'
                LEFT JOIN hrms_users u ON u.id = pfl.reference_id AND pfl.reference_type = 'employee'
                LEFT JOIN (
                    SELECT form_link_id,
                           COUNT(*) AS submissions_count,
                           SUM(CASE WHEN status IN ('submitted','under_review') THEN 1 ELSE 0 END) AS pending_submissions
                    FROM hrms_public_form_submissions
                    WHERE brand_id = ?
                    GROUP BY form_link_id
                ) sub_stats ON sub_stats.form_link_id = pfl.id
                WHERE {$where}
                ORDER BY FIELD(pfl.status, 'active','submitted','expired','cancelled'), pfl.created_at DESC
                LIMIT {$limit}";

        array_unshift($params, $brandId);
        $rows = $this->fetchAll($sql, $params);

        foreach ($rows as &$row) {
            $row['schema_summary'] = $this->summarizeFormSchema((string) ($row['form_schema_json'] ?? ''));
        }
        unset($row);

        return $rows;
    }

    public function getPublicFormSubmissions(int $brandId, array $filters = array()): array
    {
        $limit = $this->safeLimit($filters['limit'] ?? 40, 40, 120);
        $status = $this->safeString($filters['status'] ?? '');

        $where = 'pfs.brand_id = ?';
        $params = array($brandId);

        if ($status !== '') {
            $where .= ' AND pfs.status = ?';
            $params[] = $status;
        }

        $titleColumn = $this->hasColumn('hrms_public_form_links', 'form_title') ? 'pfl.form_title' : "NULL AS form_title";

        $sql = "SELECT pfs.*, {$titleColumn}, pfl.form_type AS link_form_type, pfl.reference_type AS link_reference_type,
                       j.job_title,
                       u.display_name AS employee_name
                FROM hrms_public_form_submissions pfs
                LEFT JOIN hrms_public_form_links pfl ON pfl.id = pfs.form_link_id
                LEFT JOIN hrms_recruitment_jobs j ON j.id = COALESCE(pfs.reference_id, pfl.reference_id) AND COALESCE(pfs.reference_type, pfl.reference_type) = 'job'
                LEFT JOIN hrms_users u ON u.id = COALESCE(pfs.reference_id, pfl.reference_id) AND COALESCE(pfs.reference_type, pfl.reference_type) = 'employee'
                WHERE {$where}
                ORDER BY pfs.created_at DESC
                LIMIT {$limit}";

        return $this->fetchAll($sql, $params);
    }

    public function createPublicFormLink(int $brandId, int $actorUserId, array $payload): array
    {
        $formType = $this->pickValue($payload['form_type'] ?? 'candidate_application', array('candidate_application','employee_intake','employee_profile_sync','onboarding_details','exit_details'), 'candidate_application');
        $relationMode = $this->pickValue($payload['relation_mode'] ?? 'single_job', array('single_job','multi_job','general','employee'), 'single_job');
        $referenceType = $this->safeString($payload['reference_type'] ?? '');
        $referenceId = (int) ($payload['reference_id'] ?? 0);
        $jobIds = $this->normalizeIdList($payload['job_ids'] ?? array());

        if ($formType === 'candidate_application') {
            if ($relationMode === 'multi_job') {
                if (empty($jobIds)) {
                    throw new \InvalidArgumentException('Select at least one job opening for a multi-job candidate form.');
                }
                $referenceType = 'job_group';
                $referenceId = 0;
            } elseif ($relationMode === 'general') {
                $referenceType = 'general';
                $referenceId = 0;
            } else {
                $referenceType = 'job';
                if ($referenceId <= 0 && !empty($jobIds)) {
                    $referenceId = (int) $jobIds[0];
                }
                if ($referenceId <= 0) {
                    throw new \InvalidArgumentException('Select a job opening for this candidate form.');
                }
                $jobIds = array($referenceId);
            }
        } elseif ($formType === 'employee_profile_sync') {
            $referenceType = 'employee';
            if ($referenceId <= 0) {
                throw new \InvalidArgumentException('Select an employee for employee verification form.');
            }
        } elseif ($formType === 'employee_intake') {
            $referenceType = 'employee_intake';
            $referenceId = 0;
            $relationMode = 'general';

            $prefillEmail = trim((string) ($payload['prefill_email'] ?? ($payload['email'] ?? '')));
            $prefillMobile = trim((string) ($payload['prefill_mobile'] ?? ($payload['mobile'] ?? '')));
            $intendedBranchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($payload['intended_branch_id'] ?? '');
            $intendedDepartmentId = (int) ($payload['intended_department_id'] ?? 0);
            $intendedDesignationId = (int) ($payload['intended_designation_id'] ?? 0);
            $intendedJoiningDate = $this->dateOrNull($payload['intended_joining_date'] ?? null);

            if ($prefillEmail === '') {
                throw new \InvalidArgumentException('Enter the employee eFactor registered email before generating the intake link.');
            }
            if (!filter_var($prefillEmail, FILTER_VALIDATE_EMAIL)) {
                throw new \InvalidArgumentException('Enter a valid employee email.');
            }
            if ($intendedBranchId === '' || $intendedDepartmentId <= 0 || $intendedDesignationId <= 0 || $intendedJoiningDate === null) {
                throw new \InvalidArgumentException('Select branch, department, designation, and expected joining date before generating the intake link.');
            }

            $employeeModel = new HRMSEmployeeModel();
            $efactorCheck = $employeeModel->verifyEfactorUser($brandId, array(
                'email' => $prefillEmail,
                'mobile' => $prefillMobile,
                'factor_user_id' => (int) ($payload['factor_user_id'] ?? ($payload['efactor_user_id'] ?? 0)),
            ));

            if (empty($efactorCheck['found'])) {
                throw new \InvalidArgumentException('This person is not registered in eFactor yet. Register them in eFactor first, then generate the employee intake form link.');
            }
            if (empty($efactorCheck['usable'])) {
                throw new \InvalidArgumentException('The matched eFactor user is inactive, deleted, or login-disabled. Activate the eFactor user before creating an intake link.');
            }
            if (!empty($efactorCheck['duplicate'])) {
                throw new \InvalidArgumentException('This eFactor user is already linked to an HRMS employee. Use Employee List instead of creating a new intake link.');
            }

            $payload['verified_factor_user_id'] = (int) ($efactorCheck['user']['id'] ?? 0);
            $payload['verified_factor_email'] = (string) ($efactorCheck['user']['email'] ?? $prefillEmail);
            $payload['verified_factor_mobile'] = (string) ($efactorCheck['user']['phone'] ?? $prefillMobile);
        } else {
            $referenceType = $referenceType !== '' ? $referenceType : 'general';
        }

        $token = bin2hex(random_bytes(32));
        $now = $this->now();

        $schema = $payload['form_schema'] ?? null;
        if (!is_array($schema)) {
            $schema = $this->getDefaultFormSchema($formType);
        }

        if ($formType === 'candidate_application') {
            $schema['mode'] = $relationMode;
            $schema['job_ids'] = $jobIds;
            $schema['allow_candidate_job_selection'] = ($relationMode === 'multi_job');
            if ($relationMode === 'multi_job') {
                $schema['fields'] = $this->prependJobSelectionField($brandId, $jobIds, $schema['fields'] ?? array());
            }
        }

        if ($formType === 'employee_intake') {
            $schema['intake_context'] = array(
                'factor_user_id' => !empty($payload['verified_factor_user_id']) ? (int) $payload['verified_factor_user_id'] : null,
                'prefill_email' => $this->nullIfEmpty($payload['verified_factor_email'] ?? ($payload['prefill_email'] ?? '')),
                'prefill_mobile' => $this->nullIfEmpty($payload['verified_factor_mobile'] ?? ($payload['prefill_mobile'] ?? '')),
                'intended_branch_id' => \App\Services\HRMS\Authorization\FactorBranchId::normalize($payload['intended_branch_id'] ?? '') ?: null,
                'intended_department_id' => !empty($payload['intended_department_id']) ? (int) $payload['intended_department_id'] : null,
                'intended_designation_id' => !empty($payload['intended_designation_id']) ? (int) $payload['intended_designation_id'] : null,
                'intended_joining_date' => $this->dateOrNull($payload['intended_joining_date'] ?? null),
                'efactor_verified_before_link' => true,
            );
        }

        $expiresAt = $this->dateTimeOrNull($payload['expires_at'] ?? null);
        if ($expiresAt === null) {
            if ($formType === 'employee_intake') {
                throw new \InvalidArgumentException('Select an expiry date before generating the employee intake link.');
            }
            $expiresAt = date('Y-m-d H:i:s', strtotime('+30 days'));
        }

        $data = array(
            'brand_id' => $brandId,
            'form_type' => $formType,
            'reference_type' => $referenceType !== '' ? $referenceType : null,
            'reference_id' => $referenceId > 0 ? $referenceId : null,
            'token' => $token,
            'status' => 'active',
            'expires_at' => $expiresAt,
            'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'created_at' => $now,
            'updated_at' => $now,
        );

        if ($this->hasColumn('hrms_public_form_links', 'form_title')) {
            $data['form_title'] = $this->valueOrFallback($payload['form_title'] ?? '', $this->defaultFormTitle($formType));
        }
        if ($this->hasColumn('hrms_public_form_links', 'form_description')) {
            $data['form_description'] = $this->nullIfEmpty($payload['form_description'] ?? '');
        }
        if ($this->hasColumn('hrms_public_form_links', 'form_schema_json')) {
            $data['form_schema_json'] = json_encode($schema);
        }
        if ($this->hasColumn('hrms_public_form_links', 'is_reusable')) {
            $data['is_reusable'] = in_array($formType, array('employee_profile_sync', 'employee_intake'), true) ? 0 : (isset($payload['is_reusable']) ? (int) !empty($payload['is_reusable']) : 1);
        }
        if ($this->hasColumn('hrms_public_form_links', 'max_submissions')) {
            $data['max_submissions'] = !empty($payload['max_submissions']) ? (int) $payload['max_submissions'] : null;
        }

        $id = $this->insertRow('hrms_public_form_links', $data);
        if ($id <= 0) {
            throw new \RuntimeException('Unable to generate public form link.');
        }

        return array(
            'id' => $id,
            'token' => $token,
            'form_type' => $formType,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'job_ids' => $jobIds,
            'form_schema' => $schema,
        );
    }

    public function cancelPublicFormLink(int $brandId, int $formLinkId, int $actorUserId): array
    {
        if ($formLinkId <= 0) {
            throw new \InvalidArgumentException('Invalid form link.');
        }

        $ok = $this->updateRows('hrms_public_form_links', array(
            'status' => 'cancelled',
            'updated_at' => $this->now(),
        ), array('id' => $formLinkId, 'brand_id' => $brandId));

        if (!$ok) {
            throw new \RuntimeException('Unable to cancel public form link.');
        }

        $rows = $this->getPublicForms($brandId, array('limit' => 150));
        foreach ($rows as $row) {
            if ((int) ($row['id'] ?? 0) === $formLinkId) {
                return $row;
            }
        }

        return array('id' => $formLinkId, 'status' => 'cancelled');
    }

    public function getDefaultFormSchema(string $formType): array
    {
        if (in_array($formType, array('employee_profile_sync', 'employee_intake'), true)) {
            return array(
                'fields' => array(
                    array('key' => 'full_name', 'label' => 'Full Name', 'type' => 'text', 'required' => true),
                    array('key' => 'email', 'label' => 'Email Address', 'type' => 'email', 'required' => true),
                    array('key' => 'mobile', 'label' => 'Mobile Number', 'type' => 'text', 'required' => true),
                    array('key' => 'dob', 'label' => 'Date of Birth', 'type' => 'date', 'required' => false),
                    array('key' => 'current_address', 'label' => 'Current Address', 'type' => 'textarea', 'required' => false),
                    array('key' => 'emergency_contact', 'label' => 'Emergency Contact', 'type' => 'text', 'required' => false),
                    array('key' => 'education_details', 'label' => 'Education Details', 'type' => 'textarea', 'required' => false),
                    array('key' => 'experience_details', 'label' => 'Experience Details', 'type' => 'textarea', 'required' => false),
                    array('key' => 'bank_details', 'label' => 'Bank Details', 'type' => 'textarea', 'required' => false),
                    array('key' => 'id_proof', 'label' => 'ID Proof', 'type' => 'file', 'required' => false),
                ),
            );
        }

        return array(
            'fields' => array(
                array('key' => 'full_name', 'label' => 'Full Name', 'type' => 'text', 'required' => true),
                array('key' => 'email', 'label' => 'Email Address', 'type' => 'email', 'required' => true),
                array('key' => 'mobile', 'label' => 'Mobile Number', 'type' => 'text', 'required' => true),
                array('key' => 'resume', 'label' => 'Resume', 'type' => 'file', 'required' => true),
                array('key' => 'total_experience_years', 'label' => 'Total Experience', 'type' => 'number', 'required' => false),
                array('key' => 'current_company', 'label' => 'Current Company', 'type' => 'text', 'required' => false),
                array('key' => 'expected_ctc', 'label' => 'Expected CTC', 'type' => 'number', 'required' => false),
                array('key' => 'notice_period_days', 'label' => 'Notice Period Days', 'type' => 'number', 'required' => false),
            ),
        );
    }


    public function reviewPublicFormSubmission(int $brandId, int $submissionId, int $actorUserId, array $payload): array
    {
        if ($submissionId <= 0) {
            throw new \InvalidArgumentException('Invalid public form submission.');
        }

        $status = $this->pickValue($payload['status'] ?? 'under_review', array('submitted', 'under_review', 'approved', 'rejected', 'converted'), 'under_review');
        $now = $this->now();
        $data = array(
            'status' => $status,
            'reviewed_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'reviewed_at' => $now,
            'review_note' => $this->nullIfEmpty($payload['review_note'] ?? ($payload['note'] ?? '')),
            'updated_at' => $now,
        );

        $ok = $this->updateRows('hrms_public_form_submissions', $data, array('id' => $submissionId, 'brand_id' => $brandId));
        if (!$ok) {
            throw new \RuntimeException('Unable to review public form submission.');
        }

        $rows = $this->getPublicFormSubmissions($brandId, array('limit' => 120));
        foreach ($rows as $row) {
            if ((int) ($row['id'] ?? 0) === $submissionId) {
                return $row;
            }
        }

        return array('id' => $submissionId, 'status' => $status);
    }


    public function convertPublicFormSubmissionToCandidate(int $brandId, int $submissionId, int $actorUserId, array $payload = array()): array
    {
        if ($submissionId <= 0) {
            throw new \InvalidArgumentException('Invalid public form submission.');
        }

        $row = $this->fetchOne(
            "SELECT pfs.*, pfl.form_type AS link_form_type, pfl.reference_type AS link_reference_type, pfl.reference_id AS link_reference_id, pfl.form_schema_json AS link_form_schema_json
             FROM hrms_public_form_submissions pfs
             LEFT JOIN hrms_public_form_links pfl ON pfl.id = pfs.form_link_id
             WHERE pfs.id = ? AND pfs.brand_id = ?
             LIMIT 1",
            array($submissionId, $brandId)
        );

        if (empty($row)) {
            throw new \InvalidArgumentException('Public form submission was not found.');
        }

        $formType = (string) ($row['form_type'] ?? ($row['link_form_type'] ?? ''));
        if ($formType !== 'candidate_application') {
            throw new \InvalidArgumentException('Only candidate application submissions can be converted to candidates.');
        }

        $currentStatus = (string) ($row['status'] ?? 'submitted');
        if ($currentStatus === 'rejected') {
            throw new \InvalidArgumentException('Rejected submissions cannot be converted to candidates.');
        }
        if ($currentStatus === 'converted') {
            $candidateId = $this->resolveConvertedCandidateIdFromSubmission($brandId, $row, $answers);
            return array(
                'submission_id' => $submissionId,
                'already_converted' => true,
                'candidate_id' => $candidateId,
                'candidate' => $candidateId > 0 ? $this->getCandidateById($brandId, $candidateId) : array(),
                'row' => $row,
            );
        }

        $answers = json_decode((string) ($row['submission_json'] ?? ''), true);
        if (!is_array($answers)) {
            $answers = array();
        }

        $displayName = $this->valueOrFallback(
            $answers['full_name'] ?? ($answers['name'] ?? ($row['submitted_name'] ?? '')),
            ''
        );
        if ($displayName === '') {
            $first = $this->safeString($answers['first_name'] ?? '');
            $last = $this->safeString($answers['last_name'] ?? '');
            $displayName = trim($first . ' ' . $last);
        }
        if ($displayName === '') {
            throw new \InvalidArgumentException('Candidate name is required before conversion.');
        }

        $email = $this->nullIfEmpty($answers['email'] ?? ($row['submitted_email'] ?? ''));
        $mobile = $this->nullIfEmpty($answers['mobile'] ?? ($answers['phone'] ?? ($row['submitted_mobile'] ?? '')));
        if ($email === null && $mobile === null) {
            throw new \InvalidArgumentException('Candidate email or mobile is required before conversion.');
        }

        $jobId = $this->resolveJobIdFromPublicSubmissionRow($row, $answers);

        $existingCandidate = array();
        if ($email !== null) {
            $existingCandidate = $this->fetchOne(
                "SELECT * FROM hrms_recruitment_candidates WHERE brand_id = ? AND email = ? ORDER BY id DESC LIMIT 1",
                array($brandId, $email)
            );
        }
        if (empty($existingCandidate) && $mobile !== null) {
            $existingCandidate = $this->fetchOne(
                "SELECT * FROM hrms_recruitment_candidates WHERE brand_id = ? AND mobile = ? ORDER BY id DESC LIMIT 1",
                array($brandId, $mobile)
            );
        }

        $this->db->begin_transaction();

        try {
            if (!empty($existingCandidate)) {
                $candidateId = (int) ($existingCandidate['id'] ?? 0);
                $update = array(
                    'display_name' => $displayName,
                    'email' => $email,
                    'mobile' => $mobile,
                    'current_company' => $this->nullIfEmpty($answers['current_company'] ?? ($existingCandidate['current_company'] ?? '')),
                    'current_designation' => $this->nullIfEmpty($answers['current_designation'] ?? ($answers['portfolio_url'] ?? ($existingCandidate['current_designation'] ?? ''))),
                    'total_experience_years' => $this->decimalOrNull($answers['total_experience_years'] ?? ($existingCandidate['total_experience_years'] ?? null)),
                    'expected_ctc' => $this->decimalOrNull($answers['expected_ctc'] ?? ($existingCandidate['expected_ctc'] ?? null)),
                    'notice_period_days' => $this->positiveIntOrNull($answers['notice_period_days'] ?? ($answers['notice_period'] ?? ($existingCandidate['notice_period_days'] ?? null))),
                    'source' => 'public_form',
                    'candidate_status' => 'screening',
                    'updated_at' => $this->now(),
                );
                $this->updateRows('hrms_recruitment_candidates', $update, array('id' => $candidateId, 'brand_id' => $brandId));
                if ($jobId > 0) {
                    $this->createOrUpdateCandidateApplication($brandId, $candidateId, $jobId, 'screening');
                }
                $candidate = $this->getCandidateById($brandId, $candidateId);
                $alreadyExisting = true;
            } else {
                $parts = preg_split('/\s+/', trim($displayName));
                $firstName = (string) ($answers['first_name'] ?? ($parts[0] ?? $displayName));
                $lastName = (string) ($answers['last_name'] ?? (count($parts) > 1 ? implode(' ', array_slice($parts, 1)) : ''));

                $candidate = $this->createCandidate($brandId, $actorUserId, array(
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'display_name' => $displayName,
                    'email' => $email,
                    'mobile' => $mobile,
                    'job_id' => $jobId,
                    'source' => 'public_form',
                    'current_company' => $answers['current_company'] ?? '',
                    'current_designation' => $answers['current_designation'] ?? ($answers['portfolio_url'] ?? ''),
                    'total_experience_years' => $answers['total_experience_years'] ?? null,
                    'expected_ctc' => $answers['expected_ctc'] ?? null,
                    'notice_period_days' => $answers['notice_period_days'] ?? ($answers['notice_period'] ?? null),
                    'notes' => 'Created from public form submission #' . $submissionId . '.',
                ));
                $candidateId = (int) ($candidate['id'] ?? 0);
                if ($candidateId > 0) {
                    $candidate = $this->moveCandidateStage($brandId, $candidateId, 'screening', $actorUserId, $jobId);
                }
                $alreadyExisting = false;
            }

            $this->updateRows('hrms_public_form_submissions', array(
                'status' => 'converted',
                'reviewed_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'reviewed_at' => $this->now(),
                'review_note' => 'Converted into candidate record.',
                'submission_json' => json_encode(array_merge($answers, array(
                    '_converted_candidate_id' => (int) ($candidate['id'] ?? 0),
                ))),
                'updated_at' => $this->now(),
            ), array('id' => $submissionId, 'brand_id' => $brandId));

            $this->db->commit();

            return array(
                'submission_id' => $submissionId,
                'candidate_id' => (int) ($candidate['id'] ?? 0),
                'candidate' => $candidate,
                'job_id' => $jobId,
                'already_existing_candidate' => $alreadyExisting,
            );
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function convertPublicFormSubmissionToEmployeeVerification(int $brandId, int $submissionId, int $actorUserId, array $payload = array()): array
    {
        if ($submissionId <= 0) {
            throw new \InvalidArgumentException('Invalid public form submission.');
        }

        $row = $this->fetchOne(
            "SELECT pfs.*, pfl.form_type AS link_form_type, pfl.reference_type AS link_reference_type, pfl.reference_id AS link_reference_id, pfl.form_schema_json AS link_form_schema_json
             FROM hrms_public_form_submissions pfs
             LEFT JOIN hrms_public_form_links pfl ON pfl.id = pfs.form_link_id
             WHERE pfs.id = ? AND pfs.brand_id = ?
             LIMIT 1",
            array($submissionId, $brandId)
        );

        if (empty($row)) {
            throw new \InvalidArgumentException('Public form submission was not found.');
        }

        $formType = (string) ($row['form_type'] ?? ($row['link_form_type'] ?? ''));
        if (!in_array($formType, array('employee_intake', 'employee_profile_sync'), true)) {
            throw new \InvalidArgumentException('Only employee intake/profile submissions can be converted to employees.');
        }

        $answers = json_decode((string) ($row['submission_json'] ?? ''), true);
        if (!is_array($answers)) {
            $answers = array();
        }

        $linkSchema = json_decode((string) ($row['link_form_schema_json'] ?? ''), true);
        $intakeContext = is_array($linkSchema['intake_context'] ?? null) ? $linkSchema['intake_context'] : array();

        $fullName = trim((string) ($answers['full_name'] ?? $row['submitted_name'] ?? ''));
        $parts = preg_split('/\s+/', $fullName, 2);
        $firstName = trim((string) ($payload['first_name'] ?? ($parts[0] ?? '')));
        $lastName = trim((string) ($payload['last_name'] ?? ($parts[1] ?? '')));
        if ($firstName === '') {
            throw new \InvalidArgumentException('Submitted form does not have a valid employee name.');
        }

        $employeeData = array(
            'first_name' => $firstName,
            'last_name' => $lastName,
            'work_email' => trim((string) ($payload['work_email'] ?? ($answers['email'] ?? ($row['submitted_email'] ?? '')))),
            'personal_email' => trim((string) ($payload['personal_email'] ?? '')),
            'mobile' => trim((string) ($payload['mobile'] ?? ($answers['mobile'] ?? ($row['submitted_mobile'] ?? '')))),
            'branch_id' => \App\Services\HRMS\Authorization\FactorBranchId::normalize($payload['branch_id'] ?? ($intakeContext['intended_branch_id'] ?? '')) ?: null,
            'department_id' => (int) ($payload['department_id'] ?? ($intakeContext['intended_department_id'] ?? 0)),
            'designation_id' => (int) ($payload['designation_id'] ?? ($intakeContext['intended_designation_id'] ?? 0)),
            'joining_date' => $payload['joining_date'] ?? ($intakeContext['intended_joining_date'] ?? null),
            'employment_type' => $payload['employment_type'] ?? 'full_time',
            'status' => 'active',
            'can_login' => !empty($payload['can_login']) ? 1 : 0,
            'erp_access_required' => !empty($payload['erp_access_required']) || !empty($payload['can_login']) ? 1 : 0,
            'factor_user_id' => (int) ($payload['factor_user_id'] ?? ($payload['efactor_user_id'] ?? ($intakeContext['factor_user_id'] ?? 0))),
            'efactor_email' => trim((string) ($payload['efactor_email'] ?? ($intakeContext['prefill_email'] ?? ($answers['email'] ?? ($row['submitted_email'] ?? ''))))),
            'efactor_mobile' => trim((string) ($payload['efactor_mobile'] ?? ($intakeContext['prefill_mobile'] ?? ($answers['mobile'] ?? ($row['submitted_mobile'] ?? ''))))),
        );

        $employeeModel = new HRMSEmployeeModel();
        $identity = $employeeModel->prepareEfactorEmployeePayload($brandId, $employeeData, 0, $actorUserId);
        if (empty($identity['success'])) {
            $update = array('updated_at' => $this->now());
            if ($this->hasColumn('hrms_public_form_submissions', 'efactor_check_status')) {
                $msg = (string) ($identity['message'] ?? '');
                $update['efactor_check_status'] = stripos($msg, 'already linked') !== false ? 'failed' : 'registration_required';
            }
            if ($this->hasColumn('hrms_public_form_submissions', 'conversion_status')) {
                $update['conversion_status'] = 'submitted';
            }
            $this->updateRows('hrms_public_form_submissions', $update, array('id' => $submissionId, 'brand_id' => $brandId));
            throw new \InvalidArgumentException((string) ($identity['message'] ?? 'eFactor registration is required before conversion.'));
        }

        if (!empty($identity['employee_payload']) && is_array($identity['employee_payload'])) {
            $employeeData = array_merge($employeeData, $identity['employee_payload']);
        }

        $employeeId = $employeeModel->createEmployee($brandId, $employeeData, $actorUserId);
        if ($employeeId <= 0) {
            throw new \RuntimeException('Unable to create HRMS employee from submission.');
        }

        $now = $this->now();
        $submissionUpdate = array(
            'status' => 'converted',
            'reviewed_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'reviewed_at' => $now,
            'updated_at' => $now,
        );
        if ($this->hasColumn('hrms_public_form_submissions', 'employee_id')) {
            $submissionUpdate['employee_id'] = $employeeId;
        }
        if ($this->hasColumn('hrms_public_form_submissions', 'factor_user_id')) {
            $submissionUpdate['factor_user_id'] = (int) (($identity['factor_user']['id'] ?? 0));
        }
        if ($this->hasColumn('hrms_public_form_submissions', 'erp_user_id')) {
            $submissionUpdate['erp_user_id'] = (int) ($identity['erp_user_id'] ?? 0);
        }
        if ($this->hasColumn('hrms_public_form_submissions', 'efactor_check_status')) {
            $submissionUpdate['efactor_check_status'] = 'existing_found';
        }
        if ($this->hasColumn('hrms_public_form_submissions', 'conversion_status')) {
            $submissionUpdate['conversion_status'] = 'converted';
        }
        if ($this->hasColumn('hrms_public_form_submissions', 'converted_by_user_id')) {
            $submissionUpdate['converted_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
        }
        if ($this->hasColumn('hrms_public_form_submissions', 'converted_at')) {
            $submissionUpdate['converted_at'] = $now;
        }

        $this->updateRows('hrms_public_form_submissions', $submissionUpdate, array('id' => $submissionId, 'brand_id' => $brandId));

        return array(
            'employee_id' => $employeeId,
            'erp_user_id' => (int) ($identity['erp_user_id'] ?? 0),
            'factor_user_id' => (int) (($identity['factor_user']['id'] ?? 0)),
            'submission_id' => $submissionId,
        );
    }

    public function createTimeline(int $brandId, string $entityType, int $entityId, string $actionKey, string $title, string $description, int $actorUserId = 0): bool
    {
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

    private function getOverviewActionNeeded(int $brandId, array $cards): array
    {
        $upcoming = $this->getOverviewUpcoming($brandId);
        $bottlenecks = $this->getOverviewBottlenecks($brandId);

        return array(
            'hiring_approval' => (int) ($cards['hiring_pending'] ?? 0),
            'new_submissions' => (int) ($upcoming['form_submissions'] ?? 0),
            'offer_followups' => (int) ($upcoming['offers_waiting'] ?? 0),
            'delayed_onboarding' => (int) ($bottlenecks['onboarding_delayed'] ?? 0),
            'failed_sync' => (int) ($bottlenecks['employee_sync_failed'] ?? 0),
            'exit_clearance' => (int) ($bottlenecks['exit_clearance_pending'] ?? 0),
            'rehire_review' => (int) ($cards['rehire_candidates'] ?? 0),
        );
    }

    private function getOverviewUpcoming(int $brandId): array
    {
        return array(
            'interviews_today' => $this->countSql(
                "SELECT COUNT(*) AS total FROM hrms_recruitment_interviews WHERE brand_id = ? AND status = 'scheduled' AND DATE(interview_at) = CURDATE()",
                array($brandId)
            ),
            'interviews_next_7_days' => $this->countSql(
                "SELECT COUNT(*) AS total FROM hrms_recruitment_interviews WHERE brand_id = ? AND status = 'scheduled' AND DATE(interview_at) BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)",
                array($brandId)
            ),
            'joining_this_week' => $this->countSql(
                "SELECT COUNT(*) AS total FROM hrms_onboarding_records WHERE brand_id = ? AND onboarding_status NOT IN ('completed','cancelled') AND joining_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)",
                array($brandId)
            ),
            'offers_waiting' => $this->countSql(
                "SELECT COUNT(*) AS total FROM hrms_recruitment_offers WHERE brand_id = ? AND offer_status = 'sent'",
                array($brandId)
            ),
            'form_submissions' => $this->countSql(
                "SELECT COUNT(*) AS total FROM hrms_public_form_submissions WHERE brand_id = ? AND status IN ('submitted','under_review')",
                array($brandId)
            ),
            'exits_this_week' => $this->countSql(
                "SELECT COUNT(*) AS total FROM hrms_exit_records WHERE brand_id = ? AND status NOT IN ('completed','rejected','cancelled') AND approved_last_working_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)",
                array($brandId)
            ),
        );
    }

    private function getOverviewHiringProgress(int $brandId): array
    {
        $row = $this->fetchOne(
            "SELECT COALESCE(SUM(openings), 0) AS total_openings,
                    COALESCE(SUM(hired_count), 0) AS hired_count,
                    COALESCE(SUM(GREATEST(openings - hired_count, 0)), 0) AS remaining_openings
             FROM hrms_recruitment_jobs
             WHERE brand_id = ? AND status = 'open'",
            array($brandId)
        );

        $jobsAtRisk = $this->countSql(
            "SELECT COUNT(*) AS total
             FROM hrms_recruitment_jobs j
             LEFT JOIN (
                SELECT job_id, COUNT(*) AS active_candidates
                FROM hrms_recruitment_applications
                WHERE brand_id = ? AND application_status NOT IN ('hired','rejected','withdrawn')
                GROUP BY job_id
             ) app_stats ON app_stats.job_id = j.id
             WHERE j.brand_id = ?
               AND j.status = 'open'
               AND COALESCE(app_stats.active_candidates, 0) = 0",
            array($brandId, $brandId)
        );

        return array(
            'total_openings' => (int) ($row['total_openings'] ?? 0),
            'hired_count' => (int) ($row['hired_count'] ?? 0),
            'remaining_openings' => (int) ($row['remaining_openings'] ?? 0),
            'jobs_at_risk' => (int) $jobsAtRisk,
        );
    }

    private function getOverviewBottlenecks(int $brandId): array
    {
        return array(
            'screening_stale' => $this->countSql(
                "SELECT COUNT(*) AS total FROM hrms_recruitment_candidates WHERE brand_id = ? AND candidate_status IN ('new','screening','shortlisted') AND COALESCE(updated_at, created_at) < DATE_SUB(NOW(), INTERVAL 7 DAY)",
                array($brandId)
            ),
            'offer_followup_overdue' => $this->countSql(
                "SELECT COUNT(*) AS total FROM hrms_recruitment_offers WHERE brand_id = ? AND offer_status = 'sent' AND created_at < DATE_SUB(NOW(), INTERVAL 3 DAY)",
                array($brandId)
            ),
            'onboarding_delayed' => $this->countSql(
                "SELECT COUNT(*) AS total FROM hrms_onboarding_records WHERE brand_id = ? AND onboarding_status NOT IN ('completed','cancelled') AND joining_date IS NOT NULL AND joining_date < CURDATE()",
                array($brandId)
            ),
            'employee_sync_failed' => $this->countSql(
                "SELECT COUNT(*) AS total FROM hrms_users WHERE brand_id = ? AND main_user_sync_status IN ('failed','duplicate')",
                array($brandId)
            ),
            'exit_clearance_pending' => $this->countSql(
                "SELECT COUNT(*) AS total FROM hrms_exit_records WHERE brand_id = ? AND status IN ('clearance_pending','final_settlement_pending','ready_to_exit')",
                array($brandId)
            ),
        );
    }

    private function getCandidatePipelineCounts(int $brandId): array
    {
        $rows = $this->fetchAll(
            "SELECT candidate_status, COUNT(*) AS total
             FROM hrms_recruitment_candidates
             WHERE brand_id = ?
             GROUP BY candidate_status",
            array($brandId)
        );

        $result = array();
        foreach ($rows as $row) {
            $result[(string) $row['candidate_status']] = (int) $row['total'];
        }

        return $result;
    }

    private function getRecentActivity(int $brandId, int $limit): array
    {
        if (!$this->tableExists('hrms_talent_activity_timeline')) {
            return array();
        }

        $limit = $this->safeLimit($limit, 8, 30);

        return $this->fetchAll(
            "SELECT * FROM hrms_talent_activity_timeline WHERE brand_id = ? ORDER BY created_at DESC LIMIT {$limit}",
            array($brandId)
        );
    }

    private function requireOffer(int $brandId, int $offerId): array
    {
        $offer = $this->getOfferById($brandId, $offerId);
        if (empty($offer)) {
            throw new \InvalidArgumentException('Offer was not found.');
        }
        return $offer;
    }

    private function requireOnboardingRecord(int $brandId, int $onboardingId): array
    {
        $record = $this->getOnboardingRecordById($brandId, $onboardingId);
        if (empty($record)) {
            throw new \InvalidArgumentException('Onboarding record was not found.');
        }
        return $record;
    }

    private function ensureCandidateApplicationId(int $brandId, int $candidateId, int $jobId, string $status): int
    {
        $status = $this->mapCandidateStageToApplicationStatus($status);
        $existing = $this->fetchOne("SELECT id FROM hrms_recruitment_applications WHERE brand_id = ? AND candidate_id = ? AND job_id = ? LIMIT 1", array($brandId, $candidateId, $jobId));
        $now = $this->now();
        if (!empty($existing['id'])) {
            $this->updateRows('hrms_recruitment_applications', array('application_status' => $status, 'selected_at' => $status === 'selected' ? $now : null, 'updated_at' => $now), array('id' => (int) $existing['id'], 'brand_id' => $brandId));
            return (int) $existing['id'];
        }
        $id = $this->insertRow('hrms_recruitment_applications', array(
            'brand_id' => $brandId,
            'job_id' => $jobId,
            'candidate_id' => $candidateId,
            'application_status' => $status,
            'applied_at' => $now,
            'selected_at' => $status === 'selected' ? $now : null,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        if ($id <= 0) {
            throw new \RuntimeException('Unable to create candidate application for offer.');
        }
        return $id;
    }

    private function updateCandidateAndApplicationForOffer(int $brandId, int $candidateId, int $applicationId, string $offerStatus, ?string $reason): void
    {
        if ($candidateId <= 0) { return; }
        $now = $this->now();
        $candidateStatus = null;
        $applicationStatus = null;
        if ($offerStatus === 'sent' || $offerStatus === 'draft' || $offerStatus === 'offered') {
            $candidateStatus = 'offered'; $applicationStatus = 'offered';
        } elseif ($offerStatus === 'accepted' || $offerStatus === 'offer_accepted') {
            $candidateStatus = 'offer_accepted'; $applicationStatus = 'offer_accepted';
        } elseif ($offerStatus === 'onboarding') {
            $candidateStatus = 'onboarding'; $applicationStatus = 'onboarding';
        } elseif ($offerStatus === 'hired') {
            $candidateStatus = 'hired'; $applicationStatus = 'hired';
        } elseif ($offerStatus === 'rejected') {
            $candidateStatus = 'rejected'; $applicationStatus = 'rejected';
        }
        if ($candidateStatus !== null) {
            $candidateData = array('candidate_status' => $candidateStatus, 'updated_at' => $now);
            if ($reason !== null) { $candidateData['notes'] = $reason; }
            $this->updateRows('hrms_recruitment_candidates', $candidateData, array('id' => $candidateId, 'brand_id' => $brandId));
        }
        if ($applicationId > 0 && $applicationStatus !== null) {
            $applicationData = array('application_status' => $applicationStatus, 'updated_at' => $now);
            if ($applicationStatus === 'offer_accepted') { $applicationData['selected_at'] = $now; }
            if ($applicationStatus === 'rejected') { $applicationData['rejected_at'] = $now; $applicationData['rejection_reason'] = $reason; }
            $this->updateRows('hrms_recruitment_applications', $applicationData, array('id' => $applicationId, 'brand_id' => $brandId));
        }
    }

    private function getOfferTemplateForOffer(int $brandId, int $templateId): array
    {
        if (!$this->tableExists('hrms_offer_letter_templates')) {
            return array('template_html' => $this->defaultOfferTemplateHtml());
        }
        if ($templateId > 0) {
            $row = $this->fetchOne("SELECT * FROM hrms_offer_letter_templates WHERE brand_id = ? AND id = ? AND status = 'active' LIMIT 1", array($brandId, $templateId));
            if (!empty($row)) { return $row; }
        }
        $row = $this->fetchOne("SELECT * FROM hrms_offer_letter_templates WHERE brand_id = ? AND status = 'active' ORDER BY is_default DESC, id ASC LIMIT 1", array($brandId));
        return !empty($row) ? $row : array('template_html' => $this->defaultOfferTemplateHtml());
    }

    private function defaultOfferTemplateHtml(): string
    {
        return '<h2>Offer Letter</h2><p>Date: {{today}}</p><p>Dear {{candidate_name}},</p><p>We are pleased to offer you the position of <strong>{{job_title}}</strong> at <strong>{{company_name}}</strong>.</p><p>Your joining date will be <strong>{{joining_date}}</strong> and your annual CTC will be <strong>{{offered_ctc}}</strong>.</p><p>Your employment type will be <strong>{{employment_type}}</strong> and initial stage will be <strong>{{initial_employment_stage}}</strong>.</p><p>Regards,<br>{{hr_name}}<br>{{company_name}}</p>';
    }

    private function renderOfferTemplate(string $html, array $offer): string
    {
        $values = array(
            'today' => date('Y-m-d'),
            'candidate_name' => (string) ($offer['candidate_name'] ?? 'Candidate'),
            'candidate_email' => (string) ($offer['candidate_email'] ?? ''),
            'job_title' => (string) ($offer['job_title'] ?? 'Role'),
            'company_name' => 'Company',
            'department_name' => (string) ($offer['department_name'] ?? ''),
            'designation_name' => (string) ($offer['designation_name'] ?? ''),
            'joining_date' => (string) ($offer['joining_date'] ?? 'To be confirmed'),
            'offered_ctc' => (string) ($offer['offered_ctc'] ?? ''),
            'employment_type' => (string) ($offer['employment_type'] ?? ''),
            'initial_employment_stage' => (string) ($offer['initial_employment_stage'] ?? ''),
            'probation_months' => (string) ($offer['probation_months'] ?? ''),
            'contract_months' => (string) ($offer['contract_months'] ?? ''),
            'hr_name' => 'HR Team',
        );
        foreach ($values as $key => $value) {
            $html = str_replace('{{' . $key . '}}', htmlspecialchars($value, ENT_QUOTES, 'UTF-8'), $html);
        }
        return $html;
    }

    private function getOverviewRecentItems(int $brandId): array
    {
        $items = array();

        $hiring = $this->fetchAll(
            "SELECT 'hiring_request' AS item_type, request_title AS title, status, created_at
             FROM hrms_hiring_requests
             WHERE brand_id = ?
             ORDER BY created_at DESC
             LIMIT 4",
            array($brandId)
        );

        $candidates = $this->fetchAll(
            "SELECT 'candidate' AS item_type, display_name AS title, candidate_status AS status, created_at
             FROM hrms_recruitment_candidates
             WHERE brand_id = ?
             ORDER BY created_at DESC
             LIMIT 4",
            array($brandId)
        );

        return array_merge($hiring, $candidates);
    }

    private function requireJob(int $brandId, int $jobId): array
    {
        $job = $this->getJobById($brandId, $jobId);
        if (empty($job)) {
            throw new \InvalidArgumentException('Job opening was not found.');
        }

        return $job;
    }

    private function normalizeIdList($value): array
    {
        if (is_string($value)) {
            $value = explode(',', $value);
        }
        if (!is_array($value)) {
            return array();
        }

        $ids = array();
        foreach ($value as $item) {
            $id = (int) $item;
            if ($id > 0 && !in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    private function dateTimeOrNull($value): ?string
    {
        $value = $this->safeString($value);
        if ($value === '') {
            return null;
        }

        $timestamp = strtotime($value);
        if (!$timestamp) {
            return null;
        }

        return date('Y-m-d H:i:s', $timestamp);
    }

    private function prependJobSelectionField(int $brandId, array $jobIds, array $fields): array
    {
        $filtered = array();
        foreach ($fields as $field) {
            if (($field['key'] ?? '') !== 'job_id') {
                $filtered[] = $field;
            }
        }

        $options = array();
        if (!empty($jobIds)) {
            $placeholders = implode(',', array_fill(0, count($jobIds), '?'));
            $params = array_merge(array($brandId), $jobIds);
            $jobs = $this->fetchAll(
                "SELECT id, job_title FROM hrms_recruitment_jobs WHERE brand_id = ? AND id IN ({$placeholders}) ORDER BY job_title ASC",
                $params
            );
            foreach ($jobs as $job) {
                $options[] = array('value' => (string) $job['id'], 'label' => (string) $job['job_title']);
            }
        }

        array_unshift($filtered, array(
            'key' => 'job_id',
            'label' => 'Select Position',
            'type' => 'select',
            'required' => true,
            'options' => $options,
        ));

        return $filtered;
    }

    private function summarizeFormSchema(string $json): array
    {
        $summary = array('field_count' => 0, 'job_count' => 0, 'mode' => 'standard');
        if ($json === '') {
            return $summary;
        }

        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            return $summary;
        }

        $summary['field_count'] = is_array($decoded['fields'] ?? null) ? count($decoded['fields']) : 0;
        $summary['job_count'] = is_array($decoded['job_ids'] ?? null) ? count($decoded['job_ids']) : 0;
        $summary['mode'] = (string) ($decoded['mode'] ?? 'standard');

        return $summary;
    }

    private function requireCandidate(int $brandId, int $candidateId): array
    {
        $candidate = $this->getCandidateById($brandId, $candidateId);
        if (empty($candidate)) {
            throw new \InvalidArgumentException('Candidate was not found.');
        }

        return $candidate;
    }

    private function detectFormerEmployee(int $brandId, ?string $email, ?string $mobile): array
    {
        $conditions = array();
        $params = array($brandId);

        if ($email !== null && $email !== '') {
            $conditions[] = '(u.work_email = ? OR u.personal_email = ? OR u.external_email = ?)';
            $params[] = $email;
            $params[] = $email;
            $params[] = $email;
        }

        if ($mobile !== null && $mobile !== '') {
            $conditions[] = 'u.mobile = ?';
            $params[] = $mobile;
        }

        if (empty($conditions)) {
            return array();
        }

        $sql = "SELECT u.id AS user_id, u.employee_code, u.display_name, u.status, u.employment_stage, u.exit_date,
                       er.id AS exit_record_id,
                       COALESCE(er.rehire_eligibility, 'review_required') AS rehire_eligibility
                FROM hrms_users u
                LEFT JOIN hrms_exit_records er ON er.user_id = u.id AND er.brand_id = u.brand_id
                WHERE u.brand_id = ?
                  AND (" . implode(' OR ', $conditions) . ")
                  AND (u.employment_stage = 'exited' OR u.status IN ('resigned','inactive') OR u.exit_date IS NOT NULL OR er.status = 'completed')
                ORDER BY er.completed_at DESC, u.exit_date DESC, u.id DESC
                LIMIT 1";

        return $this->fetchOne($sql, $params);
    }

    private function createOrUpdateCandidateApplication(int $brandId, int $candidateId, int $jobId, string $status): void
    {
        if ($jobId <= 0) {
            return;
        }

        $status = $this->mapCandidateStageToApplicationStatus($status);
        $existing = $this->fetchOne(
            "SELECT id FROM hrms_recruitment_applications WHERE brand_id = ? AND candidate_id = ? AND job_id = ? LIMIT 1",
            array($brandId, $candidateId, $jobId)
        );

        $now = $this->now();
        if (!empty($existing)) {
            $data = array(
                'application_status' => $status,
                'updated_at' => $now,
            );

            if ($status === 'selected') {
                $data['selected_at'] = $now;
            }

            $this->updateRows('hrms_recruitment_applications', $data, array('id' => (int) $existing['id'], 'brand_id' => $brandId));
            return;
        }

        $this->insertRow('hrms_recruitment_applications', array(
            'brand_id' => $brandId,
            'job_id' => $jobId,
            'candidate_id' => $candidateId,
            'application_status' => $status,
            'applied_at' => $now,
            'selected_at' => $status === 'selected' ? $now : null,
            'created_at' => $now,
            'updated_at' => $now,
        ));
    }

    private function mapCandidateStageToApplicationStatus(string $stage): string
    {
        $map = array(
            'new' => 'applied',
            'screening' => 'screening',
            'shortlisted' => 'shortlisted',
            'interview' => 'interview_scheduled',
            'interview_scheduled' => 'interview_scheduled',
            'interview_completed' => 'interview_completed',
            'selected' => 'selected',
            'offered' => 'offered',
            'offer_accepted' => 'offer_accepted',
            'onboarding' => 'onboarding',
            'hired' => 'hired',
            'rejected' => 'rejected',
            'withdrawn' => 'withdrawn',
        );

        return $map[$stage] ?? (in_array($stage, $map, true) ? $stage : 'applied');
    }

    private function resolveJobIdFromPublicSubmissionRow(array $row, array $answers): int
    {
        $jobId = (int) ($answers['job_id'] ?? 0);
        if ($jobId > 0) {
            return $jobId;
        }

        foreach (array('reference_type', 'link_reference_type') as $typeKey) {
            $refType = (string) ($row[$typeKey] ?? '');
            $refIdKey = $typeKey === 'reference_type' ? 'reference_id' : 'link_reference_id';
            if ($jobId <= 0 && in_array($refType, array('job', 'recruitment_job'), true)) {
                $jobId = (int) ($row[$refIdKey] ?? 0);
            }
        }

        if ($jobId <= 0) {
            $schemaJson = (string) ($row['link_form_schema_json'] ?? ($row['form_schema_json'] ?? ''));
            if ($schemaJson !== '') {
                $schema = json_decode($schemaJson, true);
                if (is_array($schema) && !empty($schema['job_ids']) && is_array($schema['job_ids'])) {
                    $jobId = (int) ($schema['job_ids'][0] ?? 0);
                }
            }
        }

        return $jobId > 0 ? $jobId : 0;
    }

    private function resolveConvertedCandidateIdFromSubmission(int $brandId, array $row, array $answers): int
    {
        $stored = (int) ($answers['_converted_candidate_id'] ?? 0);
        if ($stored > 0) {
            $candidate = $this->getCandidateById($brandId, $stored);
            if (!empty($candidate)) {
                return $stored;
            }
        }

        $email = $this->nullIfEmpty($answers['email'] ?? ($row['submitted_email'] ?? ''));
        $mobile = $this->nullIfEmpty($answers['mobile'] ?? ($answers['phone'] ?? ($row['submitted_mobile'] ?? '')));

        if ($email !== null) {
            $candidate = $this->fetchOne(
                "SELECT id FROM hrms_recruitment_candidates WHERE brand_id = ? AND email = ? ORDER BY id DESC LIMIT 1",
                array($brandId, $email)
            );
            if (!empty($candidate['id'])) {
                return (int) $candidate['id'];
            }
        }

        if ($mobile !== null) {
            $candidate = $this->fetchOne(
                "SELECT id FROM hrms_recruitment_candidates WHERE brand_id = ? AND mobile = ? ORDER BY id DESC LIMIT 1",
                array($brandId, $mobile)
            );
            if (!empty($candidate['id'])) {
                return (int) $candidate['id'];
            }
        }

        return 0;
    }

    private function requireHiringRequest(int $brandId, int $requestId): array
    {
        if ($requestId <= 0) {
            throw new \InvalidArgumentException('Hiring request ID is missing. Please refresh and try again.');
        }

        $request = $this->getHiringRequestById($brandId, $requestId);
        if (empty($request)) {
            throw new \InvalidArgumentException('Hiring request was not found for this company. Please refresh and try again.');
        }

        return $request;
    }

    private function pickValue($value, array $allowed, string $fallback): string
    {
        $value = $this->safeString($value);
        return in_array($value, $allowed, true) ? $value : $fallback;
    }

    private function positiveIntOrNull($value): ?int
    {
        $value = (int) $value;
        return $value > 0 ? $value : null;
    }


    private function dateOrNull($value): ?string
    {
        $value = $this->safeString($value);
        if ($value === '') {
            return null;
        }

        $timestamp = strtotime($value);
        if (!$timestamp) {
            return null;
        }

        return date('Y-m-d', $timestamp);
    }

    private function decimalOrNull($value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return is_numeric($value) ? (float) $value : null;
    }

    private function countSql(string $sql, array $params): int
    {
        $row = $this->fetchOne($sql, $params);
        return (int) ($row['total'] ?? 0);
    }

    private function defaultFormTitle(string $formType): string
    {
        if ($formType === 'employee_intake') {
            return 'Employee Intake Form';
        }

        if ($formType === 'employee_profile_sync') {
            return 'Employee Details Verification';
        }

        if ($formType === 'onboarding_details') {
            return 'Onboarding Details Form';
        }

        return 'Candidate Application Form';
    }

    private function hasColumn(string $table, string $column): bool
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?",
            array($table, $column)
        );

        return (int) ($row['total'] ?? 0) > 0;
    }

    private function tableExists(string $table): bool
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?",
            array($table)
        );

        return (int) ($row['total'] ?? 0) > 0;
    }

    private function onboardingDocumentsModel(): HRMSOnboardingDocumentsModel
    {
        return new HRMSOnboardingDocumentsModel();
    }

    private function onboardingChecklistModel(): HRMSOnboardingChecklistModel
    {
        return new HRMSOnboardingChecklistModel();
    }

    private function exitChecklistModel(): HRMSExitChecklistModel
    {
        return new HRMSExitChecklistModel();
    }
}
