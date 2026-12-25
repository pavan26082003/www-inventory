<?php

namespace App\Models\HRMS;

use RuntimeException;

/**
 * HRMSRecruitmentModel
 * Recruitment + onboarding + training/probation helper model.
 * PHP 7.4 compatible.
 */
class HRMSRecruitmentModel extends HRMSBaseModel
{
    protected array $recruitmentTables = array(
        'jobs'                 => 'hrms_recruitment_jobs',
        'candidates'           => 'hrms_recruitment_candidates',
        'interviews'           => 'hrms_recruitment_interviews',
        'offers'               => 'hrms_recruitment_offers',
        'onboarding_templates' => 'hrms_onboarding_templates',
        'onboarding_items'     => 'hrms_onboarding_template_items',
        'onboarding_tasks'     => 'hrms_onboarding_tasks',
        'documents'            => 'hrms_onboarding_documents',
        'lifecycle_events'     => 'hrms_employee_lifecycle_events',
        'probation_reviews'    => 'hrms_employee_probation_reviews',
        'audit_logs'           => 'hrms_recruitment_audit_logs',
        'salary_templates'     => 'hrms_salary_templates',
        'salary_structures'    => 'hrms_employee_salary_structures',
    );

    protected array $columnCache = array();
    protected array $tableExistsCache = array();

    protected function recTable(string $key): string
    {
        if (!isset($this->recruitmentTables[$key])) {
            throw new RuntimeException('Unknown recruitment table key: ' . $key);
        }

        return $this->recruitmentTables[$key];
    }

    public function getDashboardData($brandId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);

        return array(
            'stats' => $this->getStats($brandId),
            'jobs' => $this->getJobs($brandId, array('limit' => 6)),
            'candidates' => $this->getCandidates($brandId, array('limit' => 8)),
            'interviews' => $this->getInterviews($brandId, array('limit' => 8)),
            'offers' => $this->getOffers($brandId, array('limit' => 8)),
            'reviews' => $this->getProbationReviews($brandId, array('limit' => 8)),
            'lookups' => $this->getLookups($brandId),
        );
    }

    public function getJobsPageData($brandId): array
    {
        return array(
            'stats' => $this->getStats($brandId),
            'jobs' => $this->getJobs($brandId, array('limit' => 200)),
            'lookups' => $this->getLookups($brandId),
        );
    }

    public function getCandidatesPageData($brandId): array
    {
        return array(
            'stats' => $this->getStats($brandId),
            'jobs' => $this->getJobs($brandId, array('limit' => 200)),
            'candidates' => $this->getCandidates($brandId, array('limit' => 300)),
            'interviews' => $this->getInterviews($brandId, array('limit' => 100)),
            'offers' => $this->getOffers($brandId, array('limit' => 100)),
            'lookups' => $this->getLookups($brandId),
        );
    }

    public function getOnboardingPageData($brandId): array
    {
        return array(
            'stats' => $this->getStats($brandId),
            'candidates' => $this->getCandidates($brandId, array(
                'limit' => 300,
                'stages' => array('offer_accepted', 'onboarding', 'converted_to_employee'),
            )),
            'tasks' => $this->getOnboardingTasks($brandId, 300),
            'documents' => $this->getDocuments($brandId, 300),
            'reviews' => $this->getProbationReviews($brandId, array('limit' => 100)),
            'lookups' => $this->getLookups($brandId),
        );
    }

    public function getLookups($brandId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $branchesTable = $this->tableName('branches');
        $departmentsTable = $this->tableName('departments');
        $designationsTable = $this->tableName('designations');
        $usersTable = $this->tableName('users');
        $salaryTemplatesTable = $this->recTable('salary_templates');

        $salaryTemplates = array();
        if ($this->tableExists($salaryTemplatesTable)) {
            $salaryTemplates = $this->fetchAll(
                "SELECT id, template_name, template_code, monthly_gross, status FROM {$salaryTemplatesTable} WHERE brand_id = ? AND status = 'active' ORDER BY template_name ASC",
                array($brandId)
            );
        }

        return array(
            'branches' => $this->fetchAll(
                "SELECT id, branch_name, branch_code, status FROM {$branchesTable} WHERE brand_id = ? AND status = 'active' ORDER BY branch_name ASC",
                array($brandId)
            ),
            'departments' => $this->fetchAll(
                "SELECT id, branch_id, department_name, department_code, status FROM {$departmentsTable} WHERE brand_id = ? AND status = 'active' ORDER BY department_name ASC",
                array($brandId)
            ),
            'designations' => $this->fetchAll(
                "SELECT id, department_id, designation_name, designation_code, status FROM {$designationsTable} WHERE brand_id = ? AND status = 'active' ORDER BY designation_name ASC",
                array($brandId)
            ),
            'employees' => $this->fetchAll(
                "SELECT id, employee_code, display_name, work_email, branch_id, department_id, designation_id, status FROM {$usersTable} WHERE brand_id = ? AND status = 'active' ORDER BY display_name ASC LIMIT 500",
                array($brandId)
            ),
            'managers' => $this->fetchAll(
                "SELECT id, employee_code, display_name, work_email, user_type FROM {$usersTable} WHERE brand_id = ? AND status = 'active' AND (can_login = 1 OR user_type = 'brand_admin') ORDER BY display_name ASC LIMIT 300",
                array($brandId)
            ),
            'salary_templates' => $salaryTemplates,
        );
    }

    public function getStats($brandId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);

        $jobsTable = $this->recTable('jobs');
        $candidatesTable = $this->recTable('candidates');
        $interviewsTable = $this->recTable('interviews');
        $offersTable = $this->recTable('offers');
        $reviewsTable = $this->recTable('probation_reviews');

        $stats = array(
            'open_jobs' => 0,
            'total_candidates' => 0,
            'new_candidates' => 0,
            'interviews_today' => 0,
            'offers_pending' => 0,
            'onboarding_pending' => 0,
            'reviews_due' => 0,
        );

        if ($this->tableExists($jobsTable)) {
            $stats['open_jobs'] = (int) ($this->fetchOne("SELECT COUNT(*) AS total FROM {$jobsTable} WHERE brand_id = ? AND status = 'open'", array($brandId))['total'] ?? 0);
        }

        if ($this->tableExists($candidatesTable)) {
            $stats['total_candidates'] = (int) ($this->fetchOne("SELECT COUNT(*) AS total FROM {$candidatesTable} WHERE brand_id = ?", array($brandId))['total'] ?? 0);
            $stats['new_candidates'] = (int) ($this->fetchOne("SELECT COUNT(*) AS total FROM {$candidatesTable} WHERE brand_id = ? AND stage = 'new'", array($brandId))['total'] ?? 0);
            $stats['onboarding_pending'] = (int) ($this->fetchOne("SELECT COUNT(*) AS total FROM {$candidatesTable} WHERE brand_id = ? AND stage IN ('offer_accepted','onboarding')", array($brandId))['total'] ?? 0);
        }

        if ($this->tableExists($interviewsTable)) {
            $stats['interviews_today'] = (int) ($this->fetchOne("SELECT COUNT(*) AS total FROM {$interviewsTable} WHERE brand_id = ? AND DATE(scheduled_at) = CURDATE() AND status IN ('scheduled','pending')", array($brandId))['total'] ?? 0);
        }

        if ($this->tableExists($offersTable)) {
            $stats['offers_pending'] = (int) ($this->fetchOne("SELECT COUNT(*) AS total FROM {$offersTable} WHERE brand_id = ? AND status IN ('draft','sent')", array($brandId))['total'] ?? 0);
        }

        if ($this->tableExists($reviewsTable)) {
            $stats['reviews_due'] = (int) ($this->fetchOne("SELECT COUNT(*) AS total FROM {$reviewsTable} WHERE brand_id = ? AND review_due_date <= CURDATE() AND status IN ('pending','in_review')", array($brandId))['total'] ?? 0);
        }

        return $stats;
    }

    public function getJobs($brandId, array $filters = array()): array
    {
        $table = $this->recTable('jobs');
        if (!$this->tableExists($table)) {
            return array();
        }

        $branchesTable = $this->tableName('branches');
        $departmentsTable = $this->tableName('departments');
        $designationsTable = $this->tableName('designations');
        $usersTable = $this->tableName('users');
        $candidatesTable = $this->recTable('candidates');
        $candidateCountSql = '0';

        if ($this->tableExists($candidatesTable)) {
            $candidateCountSql = "(SELECT COUNT(*) FROM {$candidatesTable} c WHERE c.job_id = j.id AND c.brand_id = j.brand_id)";
        }

        $limit = $this->safeLimit($filters['limit'] ?? 50, 50, 500);

        // UPDATED: keep this query compatible with the current recruitment DB.
        // The migration creates `hiring_manager_user_id`; older drafts used `hiring_manager_id`.
        $jobColumns = $this->tableColumns($table);
        $hiringManagerColumn = null;
        if (isset($jobColumns['hiring_manager_user_id'])) {
            $hiringManagerColumn = 'hiring_manager_user_id';
        } elseif (isset($jobColumns['hiring_manager_id'])) {
            $hiringManagerColumn = 'hiring_manager_id';
        }

        $managerSelect = $hiringManagerColumn ? 'hm.display_name AS hiring_manager_name,' : 'NULL AS hiring_manager_name,';
        $managerJoin = $hiringManagerColumn ? "LEFT JOIN {$usersTable} hm ON hm.id = j.{$hiringManagerColumn}" : '';

        return $this->fetchAll(
            "
            SELECT
                j.*,
                b.branch_name,
                d.department_name,
                des.designation_name,
                {$managerSelect}
                {$candidateCountSql} AS candidate_count
            FROM {$table} j
            LEFT JOIN {$branchesTable} b ON b.id = j.branch_id
            LEFT JOIN {$departmentsTable} d ON d.id = j.department_id
            LEFT JOIN {$designationsTable} des ON des.id = j.designation_id
            {$managerJoin}
            WHERE j.brand_id = ?
            ORDER BY FIELD(j.status, 'open', 'draft', 'paused', 'closed', 'archived'), j.created_at DESC, j.id DESC
            LIMIT ?
            ",
            array($brandId, $limit)
        );
    }

    public function getCandidates($brandId, array $filters = array()): array
    {
        $table = $this->recTable('candidates');
        if (!$this->tableExists($table)) {
            return array();
        }

        $jobsTable = $this->recTable('jobs');
        $limit = $this->safeLimit($filters['limit'] ?? 100, 100, 500);
        $params = array($brandId);
        $where = ' c.brand_id = ? ';

        if (!empty($filters['stages']) && is_array($filters['stages'])) {
            $placeholders = array();
            foreach ($filters['stages'] as $stage) {
                $placeholders[] = '?';
                $params[] = (string) $stage;
            }
            $where .= ' AND c.stage IN (' . implode(',', $placeholders) . ') ';
        }

        $params[] = $limit;

        return $this->fetchAll(
            "
            SELECT
                c.*,
                j.job_title,
                j.job_code,
                j.department_id AS job_department_id,
                j.designation_id AS job_designation_id,
                j.branch_id AS job_branch_id
            FROM {$table} c
            LEFT JOIN {$jobsTable} j ON j.id = c.job_id
            WHERE {$where}
            ORDER BY FIELD(c.stage, 'new','screening','shortlisted','interview_scheduled','interviewed','selected','offer_sent','offer_accepted','onboarding','converted_to_employee','rejected'), c.created_at DESC, c.id DESC
            LIMIT ?
            ",
            $params
        );
    }

    public function getInterviews($brandId, array $filters = array()): array
    {
        $table = $this->recTable('interviews');
        if (!$this->tableExists($table)) {
            return array();
        }

        $candidatesTable = $this->recTable('candidates');
        $jobsTable = $this->recTable('jobs');
        $usersTable = $this->tableName('users');
        $limit = $this->safeLimit($filters['limit'] ?? 50, 50, 300);

        return $this->fetchAll(
            "
            SELECT
                i.*,
                c.full_name AS candidate_name,
                c.email AS candidate_email,
                j.job_title,
                u.display_name AS interviewer_name
            FROM {$table} i
            LEFT JOIN {$candidatesTable} c ON c.id = i.candidate_id
            LEFT JOIN {$jobsTable} j ON j.id = i.job_id
            LEFT JOIN {$usersTable} u ON u.id = i.interviewer_user_id
            WHERE i.brand_id = ?
            ORDER BY i.scheduled_at DESC, i.id DESC
            LIMIT ?
            ",
            array($brandId, $limit)
        );
    }

    public function getOffers($brandId, array $filters = array()): array
    {
        $table = $this->recTable('offers');
        if (!$this->tableExists($table)) {
            return array();
        }

        $candidatesTable = $this->recTable('candidates');
        $jobsTable = $this->recTable('jobs');
        $limit = $this->safeLimit($filters['limit'] ?? 50, 50, 300);

        return $this->fetchAll(
            "
            SELECT
                o.*,
                c.full_name AS candidate_name,
                c.email AS candidate_email,
                j.job_title
            FROM {$table} o
            LEFT JOIN {$candidatesTable} c ON c.id = o.candidate_id
            LEFT JOIN {$jobsTable} j ON j.id = o.job_id
            WHERE o.brand_id = ?
            ORDER BY o.created_at DESC, o.id DESC
            LIMIT ?
            ",
            array($brandId, $limit)
        );
    }

    public function getOnboardingTasks($brandId, int $limit = 200): array
    {
        $table = $this->recTable('onboarding_tasks');
        if (!$this->tableExists($table)) {
            return array();
        }

        $candidatesTable = $this->recTable('candidates');

        return $this->fetchAll(
            "
            SELECT t.*, c.full_name AS candidate_name, c.stage AS candidate_stage
            FROM {$table} t
            LEFT JOIN {$candidatesTable} c ON c.id = t.candidate_id
            WHERE t.brand_id = ?
            ORDER BY FIELD(t.status, 'pending','in_progress','rejected','completed','not_required'), t.due_date ASC, t.id ASC
            LIMIT ?
            ",
            array($brandId, $this->safeLimit($limit, 200, 500))
        );
    }

    public function getDocuments($brandId, int $limit = 200): array
    {
        $table = $this->recTable('documents');
        if (!$this->tableExists($table)) {
            return array();
        }

        $candidatesTable = $this->recTable('candidates');

        return $this->fetchAll(
            "
            SELECT d.*, c.full_name AS candidate_name
            FROM {$table} d
            LEFT JOIN {$candidatesTable} c ON c.id = d.candidate_id
            WHERE d.brand_id = ?
            ORDER BY d.created_at DESC, d.id DESC
            LIMIT ?
            ",
            array($brandId, $this->safeLimit($limit, 200, 500))
        );
    }

    public function getProbationReviews($brandId, array $filters = array()): array
    {
        $table = $this->recTable('probation_reviews');
        if (!$this->tableExists($table)) {
            return array();
        }

        $usersTable = $this->tableName('users');
        $limit = $this->safeLimit($filters['limit'] ?? 50, 50, 300);

        return $this->fetchAll(
            "
            SELECT r.*, u.display_name AS employee_name, u.employee_code
            FROM {$table} r
            LEFT JOIN {$usersTable} u ON u.id = r.user_id
            WHERE r.brand_id = ?
            ORDER BY r.review_due_date ASC, r.id DESC
            LIMIT ?
            ",
            array($brandId, $limit)
        );
    }

    public function storeJob($brandId, array $input, int $actorId): int
    {
        $table = $this->recTable('jobs');
        $id = $this->positiveInt($input['id'] ?? null);

        $jobTitle = $this->safeString($input['job_title'] ?? '');
        if ($jobTitle === '') {
            throw new RuntimeException('Job title is required.');
        }

        $payload = array(
            'brand_id' => $brandId,
            'branch_id' => \App\Services\HRMS\Authorization\FactorBranchId::normalize($input['branch_id'] ?? '') ?: null,
            'department_id' => $this->positiveInt($input['department_id'] ?? null) ?: null,
            'designation_id' => $this->positiveInt($input['designation_id'] ?? null) ?: null,
            'job_title' => $jobTitle,
            'job_code' => $this->valueOrFallback($input['job_code'] ?? '', 'JOB-' . date('ymd-His')),
            'employment_type' => $this->allowedValue($input['employment_type'] ?? 'full_time', array('full_time','part_time','contract','intern','consultant','temporary'), 'full_time'),
            'work_mode' => $this->allowedValue($input['work_mode'] ?? 'onsite', array('onsite','remote','hybrid'), 'onsite'),
            'vacancies' => max(1, (int) ($input['vacancies'] ?? 1)),
            'salary_min' => (float) ($input['salary_min'] ?? 0),
            'salary_max' => (float) ($input['salary_max'] ?? 0),
            'experience_min_years' => (float) ($input['experience_min_years'] ?? ($input['experience_min'] ?? 0)),
            'experience_max_years' => (float) ($input['experience_max_years'] ?? ($input['experience_max'] ?? 0)),
            'experience_min' => (float) ($input['experience_min'] ?? ($input['experience_min_years'] ?? 0)),
            'experience_max' => (float) ($input['experience_max'] ?? ($input['experience_max_years'] ?? 0)),
            'job_description' => $this->nullIfEmpty($input['job_description'] ?? null),
            'skills_json' => $this->skillsJson($input['skills'] ?? ''),
            'status' => $this->allowedValue($input['status'] ?? 'open', array('draft','open','paused','closed','archived'), 'open'),
            'hiring_manager_user_id' => $this->positiveInt($input['hiring_manager_user_id'] ?? ($input['hiring_manager_id'] ?? null)) ?: null,
            'hiring_manager_id' => $this->positiveInt($input['hiring_manager_id'] ?? ($input['hiring_manager_user_id'] ?? null)) ?: null,
            'updated_by_user_id' => $actorId ?: null,
            'updated_at' => $this->now(),
        );

        if ($id > 0) {
            $this->updateFlexible($table, $payload, array('id' => $id, 'brand_id' => $brandId));
            return $id;
        }

        $payload['created_by_user_id'] = $actorId ?: null;
        $payload['created_at'] = $this->now();

        return $this->insertFlexible($table, $payload);
    }

    public function updateJobStatus($brandId, int $id, string $status, int $actorId): bool
    {
        $table = $this->recTable('jobs');
        return $this->updateFlexible($table, array(
            'status' => $this->allowedValue($status, array('draft','open','paused','closed','archived'), 'open'),
            'updated_by_user_id' => $actorId ?: null,
            'updated_at' => $this->now(),
        ), array('id' => $id, 'brand_id' => $brandId));
    }

    public function storeCandidate($brandId, array $input, int $actorId): int
    {
        $table = $this->recTable('candidates');
        $id = $this->positiveInt($input['id'] ?? null);
        $fullName = $this->safeString($input['full_name'] ?? '');

        if ($fullName === '') {
            throw new RuntimeException('Candidate name is required.');
        }

        $jobId = $this->positiveInt($input['job_id'] ?? null) ?: null;

        $payload = array(
            'brand_id' => $brandId,
            'job_id' => $jobId,
            'candidate_code' => $this->valueOrFallback($input['candidate_code'] ?? '', 'CAN-' . date('ymd-His')),
            'full_name' => $fullName,
            'email' => $this->nullIfEmpty($input['email'] ?? null),
            'phone' => $this->nullIfEmpty($input['phone'] ?? null),
            'gender' => $this->nullIfEmpty($input['gender'] ?? null),
            'date_of_birth' => $this->normalDateOrNull($input['date_of_birth'] ?? null),
            'current_company' => $this->nullIfEmpty($input['current_company'] ?? null),
            'experience_years' => (float) ($input['experience_years'] ?? 0),
            'current_salary' => (float) ($input['current_salary'] ?? 0),
            'expected_salary' => (float) ($input['expected_salary'] ?? 0),
            'notice_period_days' => (int) ($input['notice_period_days'] ?? 0),
            'source' => $this->valueOrFallback($input['source'] ?? '', 'direct'),
            'resume_path' => $this->nullIfEmpty($input['resume_path'] ?? null),
            'stage' => $this->allowedCandidateStage($input['stage'] ?? 'new'),
            'status' => $this->allowedValue($input['status'] ?? 'active', array('active','inactive','rejected','archived'), 'active'),
            'updated_by_user_id' => $actorId ?: null,
            'updated_at' => $this->now(),
        );

        if ($id > 0) {
            $this->updateFlexible($table, $payload, array('id' => $id, 'brand_id' => $brandId));
            return $id;
        }

        $payload['created_by_user_id'] = $actorId ?: null;
        $payload['created_at'] = $this->now();

        return $this->insertFlexible($table, $payload);
    }

    public function moveCandidateStage($brandId, int $candidateId, string $stage, int $actorId): bool
    {
        $table = $this->recTable('candidates');
        return $this->updateFlexible($table, array(
            'stage' => $this->allowedCandidateStage($stage),
            'updated_by_user_id' => $actorId ?: null,
            'updated_at' => $this->now(),
        ), array('id' => $candidateId, 'brand_id' => $brandId));
    }

    public function scheduleInterview($brandId, array $input, int $actorId): int
    {
        $table = $this->recTable('interviews');
        $candidate = $this->getCandidate($brandId, $this->positiveInt($input['candidate_id'] ?? null));

        if (empty($candidate)) {
            throw new RuntimeException('Candidate not found.');
        }

        $payload = array(
            'brand_id' => $brandId,
            'candidate_id' => (int) $candidate['id'],
            'job_id' => $this->positiveInt($input['job_id'] ?? ($candidate['job_id'] ?? null)) ?: null,
            'round_name' => $this->valueOrFallback($input['round_name'] ?? '', 'Round 1'),
            'interview_type' => $this->allowedValue($input['interview_type'] ?? 'hr', array('hr','technical','manager','final','phone'), 'hr'),
            'interviewer_user_id' => $this->positiveInt($input['interviewer_user_id'] ?? null) ?: null,
            'scheduled_at' => $this->normalDateTime($input['scheduled_at'] ?? null),
            'duration_minutes' => max(15, (int) ($input['duration_minutes'] ?? 45)),
            'mode' => $this->allowedValue($input['mode'] ?? 'online', array('online','offline','phone'), 'online'),
            'location_or_link' => $this->nullIfEmpty($input['location_or_link'] ?? null),
            'rating' => (float) ($input['rating'] ?? 0),
            'feedback' => $this->nullIfEmpty($input['feedback'] ?? null),
            'result' => $this->allowedValue($input['result'] ?? 'pending', array('pending','selected','rejected','hold'), 'pending'),
            'status' => $this->allowedValue($input['status'] ?? 'scheduled', array('pending','scheduled','completed','cancelled'), 'scheduled'),
            'created_by_user_id' => $actorId ?: null,
            'updated_by_user_id' => $actorId ?: null,
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        );

        $id = $this->insertFlexible($table, $payload);
        $this->moveCandidateStage($brandId, (int) $candidate['id'], 'interview_scheduled', $actorId);
        return $id;
    }

    public function createOffer($brandId, array $input, int $actorId): int
    {
        $table = $this->recTable('offers');
        $candidate = $this->getCandidate($brandId, $this->positiveInt($input['candidate_id'] ?? null));

        if (empty($candidate)) {
            throw new RuntimeException('Candidate not found.');
        }

        $job = $this->getJob($brandId, $this->positiveInt($candidate['job_id'] ?? null));

        $joiningType = $this->allowedValue($input['joining_type'] ?? 'probation', array('trainee','probation','permanent','intern','contract','temporary'), 'probation');
        $joiningDate = $this->normalDateOrNull($input['joining_date'] ?? null) ?: date('Y-m-d');
        $trainingMonths = max(0, (int) ($input['training_months'] ?? 0));
        $probationMonths = max(0, (int) ($input['probation_months'] ?? 6));

        $payload = array(
            'brand_id' => $brandId,
            'candidate_id' => (int) $candidate['id'],
            'job_id' => $this->positiveInt($candidate['job_id'] ?? null) ?: null,
            'offer_code' => $this->valueOrFallback($input['offer_code'] ?? '', 'OFF-' . date('ymd-His')),
            'offered_department_id' => $this->positiveInt($input['offered_department_id'] ?? ($job['department_id'] ?? null)) ?: null,
            'offered_designation_id' => $this->positiveInt($input['offered_designation_id'] ?? ($job['designation_id'] ?? null)) ?: null,
            'offered_branch_id' => \App\Services\HRMS\Authorization\FactorBranchId::normalize($input['offered_branch_id'] ?? ($job['branch_id'] ?? '')) ?: null,
            'joining_date' => $joiningDate,
            'offered_salary' => (float) ($input['offered_salary'] ?? ($candidate['expected_salary'] ?? 0)),
            'salary_structure_json' => $this->offerSalaryJson($input),
            'offer_letter_path' => $this->nullIfEmpty($input['offer_letter_path'] ?? null),
            'joining_type' => $joiningType,
            'training_required' => (int) ($trainingMonths > 0),
            'training_months' => $trainingMonths,
            'probation_required' => (int) ($joiningType === 'probation' || $probationMonths > 0),
            'probation_months' => $probationMonths,
            'salary_during_training' => (float) ($input['salary_during_training'] ?? 0),
            'salary_during_probation' => (float) ($input['salary_during_probation'] ?? 0),
            'salary_after_confirmation' => (float) ($input['salary_after_confirmation'] ?? 0),
            'confirmation_due_date' => $this->calculateConfirmationDueDate($joiningDate, $trainingMonths, $probationMonths),
            'status' => $this->allowedValue($input['status'] ?? 'sent', array('draft','sent','accepted','declined','expired','withdrawn'), 'sent'),
            'approved_by_user_id' => $actorId ?: null,
            'approved_at' => $this->now(),
            'sent_at' => $this->now(),
            'created_by_user_id' => $actorId ?: null,
            'updated_by_user_id' => $actorId ?: null,
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        );

        $id = $this->insertFlexible($table, $payload);
        $this->moveCandidateStage($brandId, (int) $candidate['id'], 'offer_sent', $actorId);
        return $id;
    }

    public function updateOfferStatus($brandId, int $offerId, string $status, int $actorId): bool
    {
        $table = $this->recTable('offers');
        $status = $this->allowedValue($status, array('draft','sent','accepted','declined','expired','withdrawn'), 'sent');
        $extra = array();
        if ($status === 'accepted') {
            $extra['accepted_at'] = $this->now();
        }
        if ($status === 'declined') {
            $extra['declined_at'] = $this->now();
        }
        $payload = array_merge(array(
            'status' => $status,
            'updated_by_user_id' => $actorId ?: null,
            'updated_at' => $this->now(),
        ), $extra);

        $ok = $this->updateFlexible($table, $payload, array('id' => $offerId, 'brand_id' => $brandId));
        if ($ok && $status === 'accepted') {
            $offer = $this->getOffer($brandId, $offerId);
            if (!empty($offer['candidate_id'])) {
                $this->moveCandidateStage($brandId, (int) $offer['candidate_id'], 'offer_accepted', $actorId);
            }
        }
        return $ok;
    }

    public function startOnboarding($brandId, int $candidateId, int $actorId): int
    {
        $candidate = $this->getCandidate($brandId, $candidateId);
        if (empty($candidate)) {
            throw new RuntimeException('Candidate not found.');
        }

        $tasksTable = $this->recTable('onboarding_tasks');
        $itemsTable = $this->recTable('onboarding_items');
        $templatesTable = $this->recTable('onboarding_templates');

        $created = 0;
        if ($this->tableExists($tasksTable) && $this->tableExists($itemsTable) && $this->tableExists($templatesTable)) {
            // UPDATED: current template table does not require an `is_default` column.
            $templateColumns = $this->tableColumns($templatesTable);
            $templateOrder = isset($templateColumns['is_default']) ? 'is_default DESC, id ASC' : 'id ASC';
            $template = $this->fetchOne("SELECT id FROM {$templatesTable} WHERE brand_id = ? AND status = 'active' ORDER BY {$templateOrder} LIMIT 1", array($brandId));
            $items = array();
            if (!empty($template['id'])) {
                $items = $this->fetchAll("SELECT * FROM {$itemsTable} WHERE brand_id = ? AND template_id = ? AND status = 'active' ORDER BY sort_order ASC, id ASC", array($brandId, (int) $template['id']));
            }
            if (empty($items)) {
                $items = array(
                    array('item_title' => 'Collect ID proof', 'item_type' => 'document', 'sort_order' => 10),
                    array('item_title' => 'Collect bank details', 'item_type' => 'document', 'sort_order' => 20),
                    array('item_title' => 'Assign department and designation', 'item_type' => 'setup', 'sort_order' => 30),
                    array('item_title' => 'Create salary structure', 'item_type' => 'setup', 'sort_order' => 40),
                    array('item_title' => 'Confirm joining setup', 'item_type' => 'approval', 'sort_order' => 50),
                );
            }

            foreach ($items as $item) {
                // UPDATED: template items use task_title/task_type in the final DB.
                $taskTitle = (string) ($item['task_title'] ?? ($item['item_title'] ?? 'Task'));
                $taskType = (string) ($item['task_type'] ?? ($item['item_type'] ?? 'general'));
                $dueDays = isset($item['default_due_days']) ? max(0, (int) $item['default_due_days']) : 7;

                $exists = $this->fetchOne("SELECT id FROM {$tasksTable} WHERE brand_id = ? AND candidate_id = ? AND task_title = ? LIMIT 1", array($brandId, $candidateId, $taskTitle));
                if (!empty($exists['id'])) {
                    continue;
                }
                $taskId = $this->insertFlexible($tasksTable, array(
                    'brand_id' => $brandId,
                    'candidate_id' => $candidateId,
                    'template_item_id' => $this->positiveInt($item['id'] ?? null) ?: null,
                    'task_title' => $taskTitle,
                    'task_type' => $taskType,
                    'assigned_to_user_id' => $actorId ?: null,
                    'due_date' => date('Y-m-d', strtotime('+' . $dueDays . ' days')),
                    'status' => 'pending',
                    'remarks' => null,
                    'created_by_user_id' => $actorId ?: null,
                    'updated_by_user_id' => $actorId ?: null,
                    'created_at' => $this->now(),
                    'updated_at' => $this->now(),
                ));
                if ($taskId > 0) {
                    $created++;
                }
            }
        }

        $this->moveCandidateStage($brandId, $candidateId, 'onboarding', $actorId);
        return $created;
    }

    public function updateTaskStatus($brandId, int $taskId, string $status, int $actorId): bool
    {
        $table = $this->recTable('onboarding_tasks');
        $status = $this->allowedValue($status, array('pending','in_progress','completed','rejected','not_required'), 'pending');
        $payload = array(
            'status' => $status,
            'updated_by_user_id' => $actorId ?: null,
            'updated_at' => $this->now(),
        );

        if ($status === 'completed') {
            $payload['completed_by_user_id'] = $actorId ?: null;
            $payload['completed_at'] = $this->now();
        }

        return $this->updateFlexible($table, $payload, array('id' => $taskId, 'brand_id' => $brandId));
    }

    public function storeDocumentRecord($brandId, array $input, int $actorId): int
    {
        $table = $this->recTable('documents');
        $candidateId = $this->positiveInt($input['candidate_id'] ?? null);
        if ($candidateId <= 0) {
            throw new RuntimeException('Candidate is required for document record.');
        }

        return $this->insertFlexible($table, array(
            'brand_id' => $brandId,
            'candidate_id' => $candidateId,
            'document_type' => $this->valueOrFallback($input['document_type'] ?? '', 'other'),
            'document_name' => $this->valueOrFallback($input['document_name'] ?? '', 'Document'),
            'file_path' => $this->nullIfEmpty($input['file_path'] ?? null),
            'original_name' => $this->nullIfEmpty($input['original_name'] ?? null),
            'mime_type' => $this->nullIfEmpty($input['mime_type'] ?? null),
            'size_bytes' => (int) ($input['size_bytes'] ?? 0),
            'verification_status' => $this->allowedValue($input['verification_status'] ?? 'pending', array('pending','verified','rejected'), 'pending'),
            'remarks' => $this->nullIfEmpty($input['remarks'] ?? null),
            'created_by_user_id' => $actorId ?: null,
            'updated_by_user_id' => $actorId ?: null,
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ));
    }

    public function convertCandidateToEmployee($brandId, int $candidateId, array $input, int $actorId): int
    {
        $candidate = $this->getCandidate($brandId, $candidateId);
        if (empty($candidate)) {
            throw new RuntimeException('Candidate not found.');
        }

        $usersTable = $this->tableName('users');
        $candidatesTable = $this->recTable('candidates');
        $candidateEmail = trim((string) ($candidate['email'] ?? ''));

        /*
         * Idempotency guard:
         * Repeated clicks on "Convert to Employee" must NOT create duplicate employees.
         * The current HRMS user table stores email as work_email/personal_email, not email.
         */
        if (!empty($candidate['converted_user_id'])) {
            return (int) $candidate['converted_user_id'];
        }

        $userColumns = $this->tableColumns($usersTable);

        if (isset($userColumns['recruitment_candidate_id'])) {
            $existingByCandidate = $this->fetchOne(
                "SELECT id FROM {$usersTable} WHERE brand_id = ? AND recruitment_candidate_id = ? ORDER BY id ASC LIMIT 1",
                array($brandId, $candidateId)
            );

            if (!empty($existingByCandidate['id'])) {
                $existingUserId = (int) $existingByCandidate['id'];
                $this->updateFlexible($candidatesTable, array(
                    'stage' => 'converted_to_employee',
                    'converted_user_id' => $existingUserId,
                    'converted_at' => $this->now(),
                    'updated_by_user_id' => $actorId ?: null,
                    'updated_at' => $this->now(),
                ), array('id' => $candidateId, 'brand_id' => $brandId));

                return $existingUserId;
            }
        }

        if ($candidateEmail !== '' && isset($userColumns['work_email'])) {
            $existingByEmail = $this->fetchOne(
                "SELECT id FROM {$usersTable} WHERE brand_id = ? AND work_email = ? ORDER BY id ASC LIMIT 1",
                array($brandId, $candidateEmail)
            );

            if (!empty($existingByEmail['id'])) {
                $existingUserId = (int) $existingByEmail['id'];
                $this->updateFlexible($usersTable, array(
                    'recruitment_candidate_id' => $candidateId,
                    'updated_at' => $this->now(),
                ), array('id' => $existingUserId, 'brand_id' => $brandId));

                $this->updateFlexible($candidatesTable, array(
                    'stage' => 'converted_to_employee',
                    'converted_user_id' => $existingUserId,
                    'converted_at' => $this->now(),
                    'updated_by_user_id' => $actorId ?: null,
                    'updated_at' => $this->now(),
                ), array('id' => $candidateId, 'brand_id' => $brandId));

                return $existingUserId;
            }
        }

        $offer = $this->getLatestAcceptedOffer($brandId, $candidateId);
        $job = $this->getJob($brandId, $this->positiveInt($candidate['job_id'] ?? null));

        $joiningType = $this->allowedValue($input['joining_type'] ?? ($offer['joining_type'] ?? 'probation'), array('trainee','probation','permanent','intern','contract','temporary'), 'probation');
        $employmentType = $this->mapJoiningTypeToEmploymentType($joiningType);
        $employmentStage = $this->mapJoiningTypeToStage($joiningType);
        $joiningDate = $this->normalDateOrNull($input['joining_date'] ?? ($offer['joining_date'] ?? null)) ?: date('Y-m-d');
        $trainingMonths = max(0, (int) ($input['training_months'] ?? ($offer['training_months'] ?? 0)));
        $probationMonths = max(0, (int) ($input['probation_months'] ?? ($offer['probation_months'] ?? 0)));

        $nameParts = $this->splitName((string) ($candidate['full_name'] ?? 'Employee'));
        $employeeCode = $this->valueOrFallback($input['employee_code'] ?? '', $this->generateEmployeeCode($brandId));

        $userId = $this->insertFlexible($usersTable, array(
            'brand_id' => $brandId,
            'branch_id' => \App\Services\HRMS\Authorization\FactorBranchId::normalize($input['branch_id'] ?? ($offer['offered_branch_id'] ?? ($job['branch_id'] ?? ''))) ?: null,
            'department_id' => $this->positiveInt($input['department_id'] ?? ($offer['offered_department_id'] ?? ($job['department_id'] ?? null))) ?: null,
            'designation_id' => $this->positiveInt($input['designation_id'] ?? ($offer['offered_designation_id'] ?? ($job['designation_id'] ?? null))) ?: null,
            'external_email' => $this->nullIfEmpty($candidate['email'] ?? null),
            'employee_code' => $employeeCode,
            'biometric_code' => null,
            'first_name' => $nameParts['first_name'],
            'last_name' => $nameParts['last_name'],
            'display_name' => (string) ($candidate['full_name'] ?? $employeeCode),
            'work_email' => $this->nullIfEmpty($candidate['email'] ?? null),
            'personal_email' => $this->nullIfEmpty($candidate['email'] ?? null),
            'mobile' => $this->nullIfEmpty($candidate['phone'] ?? null),
            'user_type' => $joiningType === 'contract' ? 'contractor' : 'employee',
            'can_login' => 0,
            'joining_date' => $joiningDate,
            'employment_type' => $employmentType,
            'employment_stage' => $employmentStage,
            'training_start_date' => $trainingMonths > 0 ? $joiningDate : null,
            'training_end_date' => $trainingMonths > 0 ? $this->dateAddMonths($joiningDate, $trainingMonths, -1) : null,
            'probation_start_date' => $probationMonths > 0 ? $this->dateAddMonths($joiningDate, $trainingMonths, 0) : null,
            'probation_end_date' => $probationMonths > 0 ? $this->dateAddMonths($joiningDate, $trainingMonths + $probationMonths, -1) : null,
            'confirmation_due_date' => $this->calculateConfirmationDueDate($joiningDate, $trainingMonths, $probationMonths),
            'reporting_manager_id' => $this->positiveInt($input['reporting_manager_id'] ?? null) ?: null,
            'recruitment_candidate_id' => $candidateId,
            'status' => 'active',
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ));

        if ($userId <= 0) {
            throw new RuntimeException('Unable to create employee from candidate.');
        }

        $this->createInitialSalaryStructure($brandId, $userId, $employeeCode, (string) ($candidate['full_name'] ?? $employeeCode), $input, $offer, $joiningType, $employmentStage, $joiningDate, $actorId);
        $this->addLifecycleEvent($brandId, $userId, null, $employmentType, null, $employmentStage, 'converted_from_candidate', $joiningDate, $this->calculateConfirmationDueDate($joiningDate, $trainingMonths, $probationMonths), 'Created from recruitment candidate #' . $candidateId, $actorId);
        $this->createProbationReviewIfNeeded($brandId, $userId, $employmentStage, $this->calculateConfirmationDueDate($joiningDate, $trainingMonths, $probationMonths), $actorId);

        $candidatesTable = $this->recTable('candidates');
        $this->updateFlexible($candidatesTable, array(
            'stage' => 'converted_to_employee',
            'converted_user_id' => $userId,
            'converted_at' => $this->now(),
            'updated_by_user_id' => $actorId ?: null,
            'updated_at' => $this->now(),
        ), array('id' => $candidateId, 'brand_id' => $brandId));

        return $userId;
    }

    public function saveProbationReview($brandId, array $input, int $actorId): int
    {
        $table = $this->recTable('probation_reviews');
        $id = $this->positiveInt($input['id'] ?? null);
        $userId = $this->positiveInt($input['user_id'] ?? null);
        if ($userId <= 0) {
            throw new RuntimeException('Employee is required for review.');
        }

        $payload = array(
            'brand_id' => $brandId,
            'user_id' => $userId,
            'review_type' => $this->allowedValue($input['review_type'] ?? 'probation', array('training','probation','confirmation'), 'probation'),
            'review_date' => $this->normalDateOrNull($input['review_date'] ?? null) ?: date('Y-m-d'),
            'review_due_date' => $this->normalDateOrNull($input['review_due_date'] ?? null) ?: date('Y-m-d'),
            'reviewed_by_user_id' => $this->positiveInt($input['reviewed_by_user_id'] ?? null) ?: $actorId,
            'performance_rating' => (float) ($input['performance_rating'] ?? 0),
            'attendance_rating' => (float) ($input['attendance_rating'] ?? 0),
            'manager_feedback' => $this->nullIfEmpty($input['manager_feedback'] ?? null),
            'hr_notes' => $this->nullIfEmpty($input['hr_notes'] ?? null),
            'decision' => $this->allowedValue($input['decision'] ?? 'hold', array('confirm_permanent','extend_probation','continue_training','reject','terminate','hold'), 'hold'),
            'extended_until' => $this->normalDateOrNull($input['extended_until'] ?? null),
            'status' => $this->allowedValue($input['status'] ?? 'in_review', array('pending','in_review','completed','cancelled'), 'in_review'),
            'updated_by_user_id' => $actorId ?: null,
            'updated_at' => $this->now(),
        );

        if ($id > 0) {
            $this->updateFlexible($table, $payload, array('id' => $id, 'brand_id' => $brandId));
            return $id;
        }

        $payload['created_by_user_id'] = $actorId ?: null;
        $payload['created_at'] = $this->now();
        return $this->insertFlexible($table, $payload);
    }

    public function confirmEmployee($brandId, int $userId, int $actorId): bool
    {
        $usersTable = $this->tableName('users');
        $old = $this->fetchOne("SELECT * FROM {$usersTable} WHERE id = ? AND brand_id = ? LIMIT 1", array($userId, $brandId));

        $ok = $this->updateFlexible($usersTable, array(
            'employment_stage' => 'confirmed',
            'confirmed_at' => $this->now(),
            'confirmed_by_user_id' => $actorId ?: null,
            'updated_at' => $this->now(),
        ), array('id' => $userId, 'brand_id' => $brandId));

        if ($ok) {
            $this->addLifecycleEvent($brandId, $userId, $old['employment_type'] ?? null, $old['employment_type'] ?? null, $old['employment_stage'] ?? null, 'confirmed', 'confirmed_permanent', date('Y-m-d'), null, 'Employee confirmed as permanent.', $actorId);
        }

        return $ok;
    }

    private function getCandidate($brandId, int $candidateId): array
    {
        if ($candidateId <= 0) {
            return array();
        }
        $table = $this->recTable('candidates');
        if (!$this->tableExists($table)) {
            return array();
        }
        return $this->fetchOne("SELECT * FROM {$table} WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $candidateId));
    }

    private function getJob($brandId, int $jobId): array
    {
        if ($jobId <= 0) {
            return array();
        }
        $table = $this->recTable('jobs');
        if (!$this->tableExists($table)) {
            return array();
        }
        return $this->fetchOne("SELECT * FROM {$table} WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $jobId));
    }

    private function getOffer($brandId, int $offerId): array
    {
        if ($offerId <= 0) {
            return array();
        }
        $table = $this->recTable('offers');
        if (!$this->tableExists($table)) {
            return array();
        }
        return $this->fetchOne("SELECT * FROM {$table} WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $offerId));
    }

    private function getLatestAcceptedOffer($brandId, int $candidateId): array
    {
        $table = $this->recTable('offers');
        if (!$this->tableExists($table)) {
            return array();
        }
        return $this->fetchOne("SELECT * FROM {$table} WHERE brand_id = ? AND candidate_id = ? AND status = 'accepted' ORDER BY id DESC LIMIT 1", array($brandId, $candidateId));
    }

    private function createInitialSalaryStructure($brandId, int $userId, string $employeeCode, string $name, array $input, array $offer, string $joiningType, string $employmentStage, string $joiningDate, int $actorId): int
    {
        $table = $this->recTable('salary_structures');
        if (!$this->tableExists($table)) {
            return 0;
        }

        $salary = (float) ($input['monthly_gross'] ?? 0);
        if ($salary <= 0) {
            $salary = (float) ($offer['salary_during_training'] ?? 0);
        }
        if ($salary <= 0) {
            $salary = (float) ($offer['salary_during_probation'] ?? 0);
        }
        if ($salary <= 0) {
            $salary = (float) ($offer['offered_salary'] ?? 0);
        }
        if ($salary <= 0) {
            return 0;
        }

        $basic = round($salary * 0.50, 2);
        $hra = round($basic * 0.40, 2);
        $allowance = max(0, round($salary - $basic - $hra, 2));

        return $this->insertFlexible($table, array(
            'brand_id' => $brandId,
            'user_id' => $userId,
            'salary_template_id' => $this->positiveInt($input['salary_template_id'] ?? null) ?: null,
            'employee_code_snapshot' => $employeeCode,
            'employee_name_snapshot' => $name,
            'structure_name' => $name . ' ' . ucfirst(str_replace('_', ' ', $employmentStage)) . ' Salary',
            'monthly_ctc' => $salary,
            'monthly_gross' => $salary,
            'basic_amount' => $basic,
            'hra_amount' => $hra,
            'allowance_amount' => $allowance,
            'other_earnings_amount' => 0,
            'pf_enabled' => $joiningType === 'intern' || $joiningType === 'trainee' ? 0 : 1,
            'esi_enabled' => $salary <= 21000 ? 1 : 0,
            'professional_tax_enabled' => 1,
            'tds_enabled' => 0,
            'bonus_enabled' => 1,
            'overtime_enabled' => 1,
            'unused_cl_reward_enabled' => $joiningType === 'permanent' ? 1 : 0,
            'employment_type_applicable' => $this->mapJoiningTypeToEmploymentType($joiningType),
            'employment_stage_applicable' => $employmentStage,
            'is_stipend' => $joiningType === 'trainee' || $joiningType === 'intern' ? 1 : 0,
            'salary_revision_reason' => 'Created during recruitment conversion',
            'effective_from' => $joiningDate,
            'effective_to' => null,
            'status' => 'active',
            'created_by_user_id' => $actorId ?: null,
            'updated_by_user_id' => $actorId ?: null,
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ));
    }

    private function addLifecycleEvent($brandId, int $userId, $oldType, $newType, $oldStage, $newStage, string $eventType, string $effectiveDate, $reviewDueDate, $notes, int $actorId): int
    {
        $table = $this->recTable('lifecycle_events');
        if (!$this->tableExists($table)) {
            return 0;
        }

        return $this->insertFlexible($table, array(
            'brand_id' => $brandId,
            'user_id' => $userId,
            'event_type' => $eventType,
            'old_employment_type' => $oldType,
            'new_employment_type' => $newType,
            'old_employment_stage' => $oldStage,
            'new_employment_stage' => $newStage,
            'effective_date' => $effectiveDate,
            'review_due_date' => $reviewDueDate,
            'notes' => $notes,
            'created_by_user_id' => $actorId ?: null,
            'created_at' => $this->now(),
        ));
    }

    private function createProbationReviewIfNeeded($brandId, int $userId, string $stage, ?string $dueDate, int $actorId): int
    {
        if (!in_array($stage, array('training','probation'), true) || empty($dueDate)) {
            return 0;
        }

        $table = $this->recTable('probation_reviews');
        if (!$this->tableExists($table)) {
            return 0;
        }

        return $this->insertFlexible($table, array(
            'brand_id' => $brandId,
            'user_id' => $userId,
            'review_type' => $stage === 'training' ? 'training' : 'probation',
            'review_date' => null,
            'review_due_date' => $dueDate,
            'reviewed_by_user_id' => null,
            'performance_rating' => 0,
            'attendance_rating' => 0,
            'manager_feedback' => null,
            'hr_notes' => null,
            'decision' => 'hold',
            'extended_until' => null,
            'status' => 'pending',
            'created_by_user_id' => $actorId ?: null,
            'updated_by_user_id' => $actorId ?: null,
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ));
    }

    private function insertFlexible(string $table, array $data): int
    {
        if (!$this->tableExists($table)) {
            return 0;
        }
        $data = $this->filterExistingColumns($table, $data);
        if (empty($data)) {
            return 0;
        }
        return $this->insertRow($table, $data);
    }

    private function updateFlexible(string $table, array $data, array $where): bool
    {
        if (!$this->tableExists($table)) {
            return false;
        }
        $data = $this->filterExistingColumns($table, $data);
        $where = $this->filterExistingColumns($table, $where);
        if (empty($data) || empty($where)) {
            return false;
        }
        return $this->updateRows($table, $data, $where);
    }

    private function tableExists(string $table): bool
    {
        if (isset($this->tableExistsCache[$table])) {
            return $this->tableExistsCache[$table];
        }

        $safe = $this->db->real_escape_string($table);
        $result = $this->db->query("SHOW TABLES LIKE '{$safe}'");
        $exists = $result && $result->num_rows > 0;
        if ($result) {
            $result->free();
        }

        $this->tableExistsCache[$table] = $exists;
        return $exists;
    }

    private function tableColumns(string $table): array
    {
        if (isset($this->columnCache[$table])) {
            return $this->columnCache[$table];
        }

        $columns = array();
        if ($this->tableExists($table)) {
            $result = $this->db->query('SHOW COLUMNS FROM `' . $this->db->real_escape_string($table) . '`');
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    if (!empty($row['Field'])) {
                        $columns[$row['Field']] = true;
                    }
                }
                $result->free();
            }
        }

        $this->columnCache[$table] = $columns;
        return $columns;
    }

    private function filterExistingColumns(string $table, array $data): array
    {
        $columns = $this->tableColumns($table);
        if (empty($columns)) {
            return array();
        }

        $filtered = array();
        foreach ($data as $column => $value) {
            if (isset($columns[$column])) {
                $filtered[$column] = $value;
            }
        }
        return $filtered;
    }

    private function positiveInt($value): int
    {
        $value = (int) $value;
        return $value > 0 ? $value : 0;
    }

    private function allowedValue($value, array $allowed, string $fallback): string
    {
        $value = trim((string) $value);
        return in_array($value, $allowed, true) ? $value : $fallback;
    }

    private function allowedCandidateStage($value): string
    {
        return $this->allowedValue($value, array(
            'new', 'screening', 'shortlisted', 'interview_scheduled', 'interviewed',
            'selected', 'rejected', 'offer_sent', 'offer_accepted', 'offer_declined',
            'onboarding', 'converted_to_employee'
        ), 'new');
    }

    private function normalDateOrNull($value): ?string
    {
        $value = $this->nullIfEmpty($value);
        if ($value === null) {
            return null;
        }
        $ts = strtotime($value);
        return $ts ? date('Y-m-d', $ts) : null;
    }

    private function normalDateTime($value): ?string
    {
        $value = $this->nullIfEmpty($value);
        if ($value === null) {
            return null;
        }
        $ts = strtotime($value);
        return $ts ? date('Y-m-d H:i:s', $ts) : $this->now();
    }

    private function skillsJson($skills): ?string
    {
        $skills = trim((string) $skills);
        if ($skills === '') {
            return null;
        }
        $parts = array_values(array_filter(array_map('trim', explode(',', $skills))));
        return json_encode($parts);
    }

    private function offerSalaryJson(array $input): string
    {
        return json_encode(array(
            'salary_template_id' => $this->positiveInt($input['salary_template_id'] ?? null),
            'offered_salary' => (float) ($input['offered_salary'] ?? 0),
            'salary_during_training' => (float) ($input['salary_during_training'] ?? 0),
            'salary_during_probation' => (float) ($input['salary_during_probation'] ?? 0),
            'salary_after_confirmation' => (float) ($input['salary_after_confirmation'] ?? 0),
        ));
    }

    private function calculateConfirmationDueDate(string $joiningDate, int $trainingMonths, int $probationMonths): ?string
    {
        $months = max(0, $trainingMonths) + max(0, $probationMonths);
        if ($months <= 0) {
            return null;
        }
        return $this->dateAddMonths($joiningDate, $months, -1);
    }

    private function dateAddMonths(string $date, int $months, int $dayOffset): string
    {
        $ts = strtotime($date . ' +' . max(0, $months) . ' months ' . (int) $dayOffset . ' days');
        return $ts ? date('Y-m-d', $ts) : date('Y-m-d');
    }

    private function splitName(string $name): array
    {
        $name = trim($name);
        if ($name === '') {
            return array('first_name' => 'Employee', 'last_name' => null);
        }
        $parts = preg_split('/\s+/', $name);
        $first = array_shift($parts);
        return array(
            'first_name' => $first ?: $name,
            'last_name' => !empty($parts) ? implode(' ', $parts) : null,
        );
    }

    private function generateEmployeeCode($brandId): string
    {
        $usersTable = $this->tableName('users');
        $next = (int) ($this->fetchOne("SELECT COUNT(*) + 1 AS next_no FROM {$usersTable} WHERE brand_id = ?", array($brandId))['next_no'] ?? 1);
        return 'EMP' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    private function mapJoiningTypeToEmploymentType(string $joiningType): string
    {
        switch ($joiningType) {
            case 'intern':
                return 'intern';
            case 'contract':
                return 'contract';
            case 'temporary':
                return 'part_time';
            case 'trainee':
            case 'probation':
            case 'permanent':
            default:
                return 'full_time';
        }
    }

    private function mapJoiningTypeToStage(string $joiningType): string
    {
        switch ($joiningType) {
            case 'trainee':
                return 'training';
            case 'probation':
                return 'probation';
            case 'permanent':
                return 'confirmed';
            case 'intern':
                return 'training';
            case 'contract':
                return 'joined';
            case 'temporary':
                return 'joined';
            default:
                return 'probation';
        }
    }
}
