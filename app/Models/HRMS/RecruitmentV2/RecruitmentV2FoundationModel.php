<?php

namespace App\Models\HRMS\RecruitmentV2;

use App\Models\HRMS\HRMSBaseModel;

/**
 * Recruitment V2 foundation.
 *
 * This is intentionally isolated from the current Recruitment tables. Employee
 * Master is the only headcount authority; V2 owns only job cards, sourcing,
 * candidates/applications, referrals and its own communication audit.
 *
 * PHP 7.4 compatible.
 */
class RecruitmentV2FoundationModel extends HRMSBaseModel
{
    private $tables = array(
        'hrms_rec_v2_settings',
        'hrms_rec_v2_jobs',
        'hrms_rec_v2_candidates',
        'hrms_rec_v2_applications',
        'hrms_rec_v2_referral_links',
        'hrms_rec_v2_referrals',
        'hrms_rec_v2_communications',
        'hrms_rec_v2_activity_log',
    );

    public function installSchema($brandId): array
    {
        $candidates = array(
            (defined('APPPATH') ? APPPATH : '') . 'Databases/hrms_recruitment_v2_foundation_20261002.sql',
            dirname(__DIR__, 3) . '/Databases/hrms_recruitment_v2_foundation_20261002.sql',
            dirname(__DIR__, 4) . '/Databases/hrms_recruitment_v2_foundation_20261002.sql'
        );
        $path = '';
        foreach ($candidates as $candidate) {
            if ($candidate !== '' && is_file($candidate)) { $path = $candidate; break; }
        }
        if ($path === '') { throw new \RuntimeException('Recruitment V2 foundation SQL is missing from the deployment package.'); }
        $sql = (string)file_get_contents($path);
        $clean = preg_replace('/^\s*--.*$/m', '', $sql);
        $statements = preg_split('/;\s*(?:\r?\n|$)/', (string)$clean);
        foreach ($statements as $statement) {
            $statement = trim((string)$statement);
            if ($statement === '') { continue; }
            if (!$this->db->query($statement)) {
                throw new \RuntimeException('Recruitment V2 schema installation failed: ' . $this->db->error);
            }
        }
        $status = $this->schemaStatus();
        if (empty($status['ready'])) {
            throw new \RuntimeException('Recruitment V2 foundation installation is incomplete.');
        }
        $this->settings($brandId);
        return $status;
    }

    public function schemaStatus(): array
    {
        $missing = array();
        foreach ($this->tables as $table) {
            if (!$this->tableExists($table)) {
                $missing[] = $table;
            }
        }
        return array('ready' => empty($missing), 'missing_tables' => $missing);
    }

    public function overview($brandId): array
    {
        $this->assertReady();
        $vacancies = $this->vacancyCatalog($brandId);
        $jobs = $this->jobs($brandId, array('limit' => 8));
        $available = 0;
        foreach ($vacancies as $row) {
            $available += max(0, (int)($row['available_vacancy'] ?? 0));
        }

        $pipeline = array('new' => 0, 'under_review' => 0, 'shortlisted' => 0, 'interview' => 0, 'selected' => 0, 'pre_offer' => 0, 'offer' => 0, 'joining' => 0, 'hired' => 0);
        $rows = $this->fetchAll(
            "SELECT stage_key, COUNT(*) total FROM hrms_rec_v2_applications WHERE brand_id=? AND status='active' GROUP BY stage_key",
            array($brandId)
        );
        foreach ($rows as $row) {
            $key = (string)($row['stage_key'] ?? '');
            if (array_key_exists($key, $pipeline)) {
                $pipeline[$key] = (int)$row['total'];
            }
        }

        $attention = array(
            'new_applications' => (int)$pipeline['new'],
            'interviews' => (int)$pipeline['interview'],
            'selected' => (int)$pipeline['selected'],
            'joining' => (int)$pipeline['joining'],
        );

        $activity = $this->fetchAll(
            "SELECT l.*, u.display_name actor_name
             FROM hrms_rec_v2_activity_log l
             LEFT JOIN hrms_users u ON u.id=l.actor_user_id AND u.brand_id=l.brand_id
             WHERE l.brand_id=? ORDER BY l.created_at DESC, l.id DESC LIMIT 8",
            array($brandId)
        );

        return array(
            'metrics' => array(
                'available_vacancies' => $available,
                'active_jobs' => $this->countValue("SELECT COUNT(*) total FROM hrms_rec_v2_jobs WHERE brand_id=? AND status IN ('draft','open','paused')", array($brandId)),
                'open_positions' => $this->countValue("SELECT COALESCE(SUM(openings),0) total FROM hrms_rec_v2_jobs WHERE brand_id=? AND status IN ('draft','open','paused')", array($brandId)),
                'active_candidates' => $this->countValue("SELECT COUNT(*) total FROM hrms_rec_v2_applications WHERE brand_id=? AND status='active'", array($brandId)),
            ),
            'attention' => $attention,
            'pipeline' => $pipeline,
            'jobs' => $jobs,
            'activity' => $activity,
            'public_careers' => $this->settings($brandId),
        );
    }

    public function lookups($brandId): array
    {
        return array(
            'branches' => $this->fetchAll("SELECT id,branch_name name FROM " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches WHERE brand_id=? AND status='active' ORDER BY branch_name", array($brandId)),
            'departments' => $this->fetchAll("SELECT id,branch_id,department_name name FROM hrms_departments WHERE brand_id=? AND status='active' ORDER BY department_name", array($brandId)),
            'designations' => $this->fetchAll("SELECT id,department_id,designation_name name FROM hrms_designations WHERE brand_id=? AND status='active' ORDER BY designation_name", array($brandId)),
            'users' => $this->fetchAll("SELECT id,display_name name,work_email email,department_id,designation_id FROM hrms_users WHERE brand_id=? AND status='active' AND user_type='employee' ORDER BY display_name LIMIT 500", array($brandId)),
            'employment_types' => array('full_time','part_time','contract','intern','consultant'),
            'work_modes' => array('onsite','hybrid','remote'),
            'source_types' => array('public_careers','internal_careers','employee_referral','direct_link','linkedin','naukri','indeed','whatsapp','manual','agency','other'),
        );
    }

    /**
     * Vacancy catalog sourced only from Employee Master headcount.
     *
     * Formula: Approved - Current - Joining - Recruiting = Available.
     * Recruiting is the unfilled part of V2 draft/open/paused job cards. Joining
     * is accepted/joining V2 applications. Hired applications are excluded from
     * job reservation because the created employee is expected in Current.
     */
    public function vacancyCatalog($brandId): array
    {
        if (!$this->tableExists('hrms_headcount_plans')) {
            return array();
        }

        $plans = $this->fetchAll(
            "SELECT hp.id plan_id,hp.branch_id,hp.department_id,hp.designation_id,
                    COALESCE(NULLIF(hp.employment_type,''),'full_time') employment_type,
                    COALESCE(NULLIF(hp.planned_headcount,0),hp.required_headcount,0) approved_headcount,
                    b.branch_name,d.department_name,des.designation_name,des.designation_code
             FROM hrms_headcount_plans hp
             LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id=hp.branch_id AND b.brand_id=hp.brand_id
             LEFT JOIN hrms_departments d ON d.id=hp.department_id AND d.brand_id=hp.brand_id
             LEFT JOIN hrms_designations des ON des.id=hp.designation_id AND des.brand_id=hp.brand_id
             WHERE hp.brand_id=? AND hp.status='active'
             ORDER BY d.department_name,des.designation_name,b.branch_name,hp.id",
            array($brandId)
        );

        $currentMap = array();
        $current = $this->fetchAll(
            "SELECT COALESCE(branch_id,0) branch_id,COALESCE(department_id,0) department_id,
                    COALESCE(designation_id,0) designation_id,COALESCE(NULLIF(employment_type,''),'full_time') employment_type,
                    COUNT(*) total
             FROM hrms_users
             WHERE brand_id=? AND user_type='employee' AND status='active'
             GROUP BY COALESCE(branch_id,0),COALESCE(department_id,0),COALESCE(designation_id,0),COALESCE(NULLIF(employment_type,''),'full_time')",
            array($brandId)
        );
        foreach ($current as $row) {
            $currentMap[$this->scopeKey($row)] = (int)$row['total'];
        }

        $jobMap = $this->jobCapacityMap($brandId);
        $rows = array();
        foreach ($plans as $plan) {
            $key = $this->scopeKey($plan);
            $approved = max(0, (int)($plan['approved_headcount'] ?? 0));
            $currentEmployees = (int)($currentMap[$key] ?? 0);
            $joining = (int)($jobMap[$key]['joining'] ?? 0);
            $recruiting = (int)($jobMap[$key]['recruiting'] ?? 0);
            $available = max(0, $approved - $currentEmployees - $joining - $recruiting);
            $plan['current_employees'] = $currentEmployees;
            $plan['joining_soon'] = $joining;
            $plan['recruiting'] = $recruiting;
            $plan['available_vacancy'] = $available;
            $plan['covered'] = $currentEmployees + $joining + $recruiting;
            $rows[] = $plan;
        }

        usort($rows, function ($a, $b) {
            $av = (int)($a['available_vacancy'] ?? 0);
            $bv = (int)($b['available_vacancy'] ?? 0);
            if ($av !== $bv) { return $bv <=> $av; }
            return strcasecmp((string)($a['designation_name'] ?? ''), (string)($b['designation_name'] ?? ''));
        });
        return $rows;
    }

    public function jobs($brandId, array $filters = array()): array
    {
        $this->assertReady();
        $limit = max(1, min(200, (int)($filters['limit'] ?? 100)));
        $status = strtolower(trim((string)($filters['status'] ?? '')));
        $params = array($brandId, $brandId);
        $where = 'j.brand_id=?';
        if ($status !== '') {
            $where .= ' AND j.status=?';
            $params[] = $status;
        }
        $rows = $this->fetchAll(
            "SELECT j.*,b.branch_name,d.department_name,des.designation_name,
                    COALESCE(a.total,0) candidates_count,
                    COALESCE(a.new_count,0) new_count,
                    COALESCE(a.review_count,0) review_count,
                    COALESCE(a.shortlisted_count,0) shortlisted_count,
                    COALESCE(a.interview_count,0) interview_count,
                    COALESCE(a.selected_count,0) selected_count,
                    COALESCE(a.pre_offer_count,0) pre_offer_count,
                    COALESCE(a.offer_count,0) offer_count,
                    COALESCE(a.joining_count,0) joining_count,
                    COALESCE(a.hired_count,0) hired_count
             FROM hrms_rec_v2_jobs j
             LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id=j.branch_id AND b.brand_id=j.brand_id
             LEFT JOIN hrms_departments d ON d.id=j.department_id AND d.brand_id=j.brand_id
             LEFT JOIN hrms_designations des ON des.id=j.designation_id AND des.brand_id=j.brand_id
             LEFT JOIN (
                SELECT job_id,COUNT(*) total,
                    SUM(stage_key='new') new_count,
                    SUM(stage_key='under_review') review_count,
                    SUM(stage_key='shortlisted') shortlisted_count,
                    SUM(stage_key='interview') interview_count,
                    SUM(stage_key='selected') selected_count,
                    SUM(stage_key='pre_offer') pre_offer_count,
                    SUM(stage_key='offer') offer_count,
                    SUM(stage_key='joining') joining_count,
                    SUM(stage_key='hired') hired_count
                FROM hrms_rec_v2_applications WHERE brand_id=? GROUP BY job_id
             ) a ON a.job_id=j.id
             WHERE {$where}
             ORDER BY FIELD(j.status,'open','draft','paused','closed'),j.updated_at DESC,j.id DESC LIMIT {$limit}",
            $params
        );
        foreach ($rows as &$row) {
            $row['source_links'] = $this->sourceLinksForJob($row);
        }
        unset($row);
        return $rows;
    }

    public function jobDetail($brandId, int $jobId): array
    {
        $jobs = $this->jobs($brandId, array('limit' => 200));
        foreach ($jobs as $job) {
            if ((int)$job['id'] === $jobId) {
                return $job;
            }
        }
        return array();
    }

    public function createJobFromVacancy($brandId, int $actorUserId, array $data): array
    {
        $this->assertReady();
        $planId = (int)($data['plan_id'] ?? 0);
        $openings = max(0, (int)($data['openings'] ?? 0));
        if ($planId <= 0 || $openings <= 0) {
            throw new \InvalidArgumentException('Choose an Employee Master vacancy and the number of openings.');
        }

        $this->db->begin_transaction();
        try {
            $plan = $this->fetchOne(
                "SELECT hp.id plan_id,hp.brand_id,hp.branch_id,hp.department_id,hp.designation_id,
                        COALESCE(NULLIF(hp.employment_type,''),'full_time') employment_type,
                        COALESCE(NULLIF(hp.planned_headcount,0),hp.required_headcount,0) approved_headcount,
                        b.branch_name,d.department_name,des.designation_name
                 FROM hrms_headcount_plans hp
                 LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id=hp.branch_id AND b.brand_id=hp.brand_id
                 LEFT JOIN hrms_departments d ON d.id=hp.department_id AND d.brand_id=hp.brand_id
                 LEFT JOIN hrms_designations des ON des.id=hp.designation_id AND des.brand_id=hp.brand_id
                 WHERE hp.brand_id=? AND hp.id=? AND hp.status='active' FOR UPDATE",
                array($brandId, $planId)
            );
            if (empty($plan)) {
                throw new \InvalidArgumentException('The selected Employee Master vacancy is no longer available.');
            }
            $capacity = $this->capacityForPlan($brandId, $plan);
            if ($openings > (int)$capacity['available_vacancy']) {
                throw new \InvalidArgumentException('Only ' . (int)$capacity['available_vacancy'] . ' approved vacancy/vacancies are available for this role.');
            }

            $title = trim((string)($data['title'] ?? $plan['designation_name'] ?? ''));
            if ($title === '') { throw new \InvalidArgumentException('Job title is required.'); }
            $now = $this->now();
            $id = $this->insertRow('hrms_rec_v2_jobs', array(
                'brand_id' => $brandId,
                'headcount_plan_id' => $planId,
                'job_no' => $this->nextJobNumber($brandId),
                'public_token' => bin2hex(random_bytes(20)),
                'title' => substr($title, 0, 180),
                'branch_id' => \App\Services\HRMS\Authorization\FactorBranchId::normalize($plan['branch_id'] ?? '') ?: null,
                'department_id' => (int)$plan['department_id'] ?: null,
                'designation_id' => (int)$plan['designation_id'] ?: null,
                'employment_type' => $this->normalizeEmploymentType((string)$plan['employment_type']),
                'work_mode' => $this->normalizeWorkMode((string)($data['work_mode'] ?? 'onsite')),
                'openings' => $openings,
                'experience_min_years' => $this->decimalOrNull($data['experience_min_years'] ?? null),
                'experience_max_years' => $this->decimalOrNull($data['experience_max_years'] ?? null),
                'location_text' => $this->nullIfEmpty($data['location_text'] ?? ($plan['branch_name'] ?? '')),
                'summary' => $this->nullIfEmpty($data['summary'] ?? null),
                'responsibilities' => $this->nullIfEmpty($data['responsibilities'] ?? null),
                'requirements' => $this->nullIfEmpty($data['requirements'] ?? null),
                'target_hire_date' => $this->dateOrNull($data['target_hire_date'] ?? null),
                'hiring_manager_user_id' => $this->positiveIntOrNull($data['hiring_manager_user_id'] ?? null),
                'recruiter_user_id' => $this->positiveIntOrNull($data['recruiter_user_id'] ?? null),
                'status' => 'draft',
                'publish_internal' => !empty($data['publish_internal']) ? 1 : 0,
                'publish_public' => !empty($data['publish_public']) ? 1 : 0,
                'publish_referrals' => !empty($data['publish_referrals']) ? 1 : 0,
                'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'created_at' => $now,
                'updated_at' => $now,
            ));
            if ($id <= 0) { throw new \RuntimeException('Unable to create the job card.'); }
            $this->activity($brandId, 'job', $id, 'created', 'Job card created', $title, $actorUserId);
            $this->db->commit();
            return $this->jobDetail($brandId, $id);
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function updateJob($brandId, int $jobId, int $actorUserId, array $data): array
    {
        $this->assertReady();
        if ($jobId <= 0) { throw new \InvalidArgumentException('Job ID is required.'); }
        $this->db->begin_transaction();
        try {
            $job = $this->fetchOne("SELECT * FROM hrms_rec_v2_jobs WHERE brand_id=? AND id=? FOR UPDATE", array($brandId, $jobId));
            if (empty($job)) { throw new \InvalidArgumentException('Job card was not found.'); }
            if (in_array((string)$job['status'], array('closed','cancelled'), true)) {
                throw new \InvalidArgumentException('Closed job cards cannot be edited.');
            }

            $values = array();
            foreach (array('title','location_text','summary','responsibilities','requirements') as $field) {
                if (array_key_exists($field, $data)) {
                    $values[$field] = $field === 'title' ? substr(trim((string)$data[$field]), 0, 180) : $this->nullIfEmpty($data[$field]);
                }
            }
            if (isset($values['title']) && $values['title'] === '') { throw new \InvalidArgumentException('Job title is required.'); }
            if (array_key_exists('work_mode', $data)) { $values['work_mode'] = $this->normalizeWorkMode((string)$data['work_mode']); }
            if (array_key_exists('experience_min_years', $data)) { $values['experience_min_years'] = $this->decimalOrNull($data['experience_min_years']); }
            if (array_key_exists('experience_max_years', $data)) { $values['experience_max_years'] = $this->decimalOrNull($data['experience_max_years']); }
            if (array_key_exists('target_hire_date', $data)) { $values['target_hire_date'] = $this->dateOrNull($data['target_hire_date']); }
            if (array_key_exists('hiring_manager_user_id', $data)) { $values['hiring_manager_user_id'] = $this->positiveIntOrNull($data['hiring_manager_user_id']); }
            if (array_key_exists('recruiter_user_id', $data)) { $values['recruiter_user_id'] = $this->positiveIntOrNull($data['recruiter_user_id']); }
            foreach (array('publish_internal','publish_public','publish_referrals') as $flag) {
                if (array_key_exists($flag, $data)) { $values[$flag] = !empty($data[$flag]) ? 1 : 0; }
            }

            if (array_key_exists('openings', $data)) {
                $newOpenings = max(1, (int)$data['openings']);
                if ($newOpenings !== (int)$job['openings']) {
                    $plan = $this->fetchOne("SELECT * FROM hrms_headcount_plans WHERE brand_id=? AND id=? AND status='active' FOR UPDATE", array($brandId, (int)$job['headcount_plan_id']));
                    if (empty($plan)) { throw new \InvalidArgumentException('The Employee Master headcount plan for this job is unavailable.'); }
                    $capacity = $this->capacityForPlan($brandId, $plan, $jobId);
                    if ($newOpenings > (int)$capacity['available_vacancy']) {
                        throw new \InvalidArgumentException('Only ' . (int)$capacity['available_vacancy'] . ' positions can be reserved for this job after current commitments.');
                    }
                    $values['openings'] = $newOpenings;
                }
            }

            if (!empty($values)) {
                $values['updated_at'] = $this->now();
                $this->updateRows('hrms_rec_v2_jobs', $values, array('brand_id' => $brandId, 'id' => $jobId));
            }
            $this->activity($brandId, 'job', $jobId, 'updated', 'Job card updated', (string)($values['title'] ?? $job['title']), $actorUserId);
            $this->db->commit();
            return $this->jobDetail($brandId, $jobId);
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function jobAction($brandId, int $jobId, int $actorUserId, string $action): array
    {
        $this->assertReady();
        $action = strtolower(trim($action));
        $allowed = array('open' => 'open', 'pause' => 'paused', 'resume' => 'open', 'close' => 'closed');
        if (!isset($allowed[$action])) { throw new \InvalidArgumentException('Unsupported job action.'); }
        $this->db->begin_transaction();
        try {
            $job = $this->fetchOne("SELECT * FROM hrms_rec_v2_jobs WHERE brand_id=? AND id=? FOR UPDATE", array($brandId, $jobId));
            if (empty($job)) { throw new \InvalidArgumentException('Job card was not found.'); }
            if (in_array($action, array('open','resume'), true)) {
                foreach (array('summary','responsibilities','requirements','location_text') as $requiredField) {
                    if (trim((string)($job[$requiredField] ?? '')) === '') {
                        throw new \InvalidArgumentException('Complete the job summary, responsibilities, requirements and location before opening the job.');
                    }
                }
                if (empty($job['publish_internal']) && empty($job['publish_public']) && empty($job['publish_referrals'])) {
                    throw new \InvalidArgumentException('Choose at least one publishing source before opening the job.');
                }
                $plan = $this->fetchOne("SELECT * FROM hrms_headcount_plans WHERE brand_id=? AND id=? AND status='active' FOR UPDATE", array($brandId, (int)$job['headcount_plan_id']));
                if (empty($plan)) { throw new \InvalidArgumentException('The Employee Master headcount plan for this job is unavailable.'); }
                $capacity = $this->capacityForPlan($brandId, $plan, $jobId);
                if ((int)$job['openings'] > (int)$capacity['available_vacancy']) {
                    throw new \InvalidArgumentException('This job no longer fits the approved Employee Master capacity. Reduce openings or update headcount first.');
                }
            }
            $status = $allowed[$action];
            $update = array('status' => $status, 'updated_at' => $this->now());
            if ($status === 'open' && empty($job['published_at'])) { $update['published_at'] = $this->now(); }
            if ($status === 'closed') { $update['closed_at'] = $this->now(); }
            $this->updateRows('hrms_rec_v2_jobs', $update, array('brand_id' => $brandId, 'id' => $jobId));
            $this->activity($brandId, 'job', $jobId, $action, 'Job ' . ucfirst($status), (string)$job['title'], $actorUserId);
            $this->db->commit();
            return $this->jobDetail($brandId, $jobId);
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function settings($brandId): array
    {
        $this->assertReady();
        $row = $this->fetchOne("SELECT * FROM hrms_rec_v2_settings WHERE brand_id=? LIMIT 1", array($brandId));
        if (!empty($row)) { return $row; }
        $now = $this->now();
        $this->insertRow('hrms_rec_v2_settings', array(
            'brand_id' => $brandId,
            'careers_enabled' => 1,
            'careers_title' => 'Build your career with us',
            'careers_subtitle' => 'Explore open opportunities and join our team.',
            'careers_token' => bin2hex(random_bytes(18)),
            'referral_enabled' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        return $this->fetchOne("SELECT * FROM hrms_rec_v2_settings WHERE brand_id=? LIMIT 1", array($brandId));
    }

    public function employeeCareers($brandId, int $userId): array
    {
        $settings = $this->settings($brandId);
        $jobs = $this->fetchAll(
            "SELECT j.id,j.job_no,j.title,j.public_token,j.openings,j.location_text,j.employment_type,j.work_mode,j.summary,
                    j.publish_public,j.publish_referrals,b.branch_name,d.department_name,des.designation_name
             FROM hrms_rec_v2_jobs j
             LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id=j.branch_id AND b.brand_id=j.brand_id
             LEFT JOIN hrms_departments d ON d.id=j.department_id AND d.brand_id=j.brand_id
             LEFT JOIN hrms_designations des ON des.id=j.designation_id AND des.brand_id=j.brand_id
             WHERE j.brand_id=? AND j.status='open' AND (j.publish_internal=1 OR j.publish_referrals=1)
             ORDER BY j.published_at DESC,j.id DESC",
            array($brandId)
        );
        $referrals = $this->fetchAll(
            "SELECT r.id,r.created_at referred_at,c.full_name candidate_name,j.title job_title,a.stage_key,a.status application_status
             FROM hrms_rec_v2_referrals r
             JOIN hrms_rec_v2_candidates c ON c.id=r.candidate_id AND c.brand_id=r.brand_id
             JOIN hrms_rec_v2_jobs j ON j.id=r.job_id AND j.brand_id=r.brand_id
             JOIN hrms_rec_v2_applications a ON a.id=r.application_id AND a.brand_id=r.brand_id
             WHERE r.brand_id=? AND r.referrer_user_id=? ORDER BY r.created_at DESC,r.id DESC",
            array($brandId, $userId)
        );
        foreach ($referrals as &$ref) {
            $ref['employee_safe_status'] = $this->employeeSafeStatus((string)$ref['stage_key'], (string)$ref['application_status']);
        }
        unset($ref);
        return array('settings' => $settings, 'jobs' => $jobs, 'referrals' => $referrals);
    }

    public function employeeJobDetail($brandId, int $jobId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $jobId <= 0) { return array(); }
        return $this->fetchOne(
            "SELECT j.*,b.branch_name,d.department_name,des.designation_name
             FROM hrms_rec_v2_jobs j
             LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id=j.branch_id AND b.brand_id=j.brand_id
             LEFT JOIN hrms_departments d ON d.id=j.department_id AND d.brand_id=j.brand_id
             LEFT JOIN hrms_designations des ON des.id=j.designation_id AND des.brand_id=j.brand_id
             WHERE j.brand_id=? AND j.id=? AND j.status='open' AND j.publish_internal=1 LIMIT 1",
            array($brandId, $jobId)
        );
    }

    public function createReferralLink($brandId, int $userId, int $jobId): array
    {
        $settings = $this->settings($brandId);
        if (empty($settings['referral_enabled'])) { throw new \InvalidArgumentException('Employee referrals are disabled.'); }
        $job = $this->fetchOne("SELECT id,title,public_token,publish_referrals,status FROM hrms_rec_v2_jobs WHERE brand_id=? AND id=? LIMIT 1", array($brandId, $jobId));
        if (empty($job) || (string)$job['status'] !== 'open' || empty($job['publish_referrals'])) {
            throw new \InvalidArgumentException('This job is not accepting employee referrals.');
        }
        $raw = bin2hex(random_bytes(24));
        $now = $this->now();
        $this->insertRow('hrms_rec_v2_referral_links', array(
            'brand_id' => $brandId,
            'job_id' => $jobId,
            'referrer_user_id' => $userId,
            'token_hash' => hash('sha256', $raw),
            'status' => 'active',
            'expires_at' => date('Y-m-d H:i:s', time() + 60 * 60 * 24 * 90),
            'created_at' => $now,
            'updated_at' => $now,
        ));
        return array('token' => $raw, 'job_token' => (string)$job['public_token'], 'job_title' => (string)$job['title']);
    }

    public function resolveReferralLink($brandId, string $rawToken, int $jobId = 0): array
    {
        $rawToken = trim($rawToken);
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $rawToken === '') { return array(); }
        $params = array($brandId, hash('sha256', $rawToken));
        $where = 'brand_id=? AND token_hash=? AND status=\'active\' AND (expires_at IS NULL OR expires_at>NOW())';
        if ($jobId > 0) { $where .= ' AND job_id=?'; $params[] = $jobId; }
        return $this->fetchOne("SELECT * FROM hrms_rec_v2_referral_links WHERE {$where} ORDER BY id DESC LIMIT 1", $params);
    }

    public function publicCareersByToken(string $token): array
    {
        $token = trim($token);
        if ($token === '') { return array(); }
        return $this->fetchOne("SELECT * FROM hrms_rec_v2_settings WHERE careers_token=? AND careers_enabled=1 LIMIT 1", array($token));
    }

    public function publicJobs($brandId): array
    {
        return $this->fetchAll(
            "SELECT j.id,j.job_no,j.title,j.public_token,j.openings,j.location_text,j.employment_type,j.work_mode,j.experience_min_years,j.experience_max_years,
                    j.summary,j.published_at,b.branch_name,d.department_name,des.designation_name
             FROM hrms_rec_v2_jobs j
             LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id=j.branch_id AND b.brand_id=j.brand_id
             LEFT JOIN hrms_departments d ON d.id=j.department_id AND d.brand_id=j.brand_id
             LEFT JOIN hrms_designations des ON des.id=j.designation_id AND des.brand_id=j.brand_id
             WHERE j.brand_id=? AND j.status='open' AND j.publish_public=1
             ORDER BY j.published_at DESC,j.id DESC",
            array($brandId)
        );
    }

    public function publicJobByToken(string $token, string $referralToken = ''): array
    {
        $token = trim($token);
        if ($token === '') { return array(); }
        $job = $this->fetchOne(
            "SELECT j.*,b.branch_name,d.department_name,des.designation_name,s.careers_token,s.careers_enabled
             FROM hrms_rec_v2_jobs j
             LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id=j.branch_id AND b.brand_id=j.brand_id
             LEFT JOIN hrms_departments d ON d.id=j.department_id AND d.brand_id=j.brand_id
             LEFT JOIN hrms_designations des ON des.id=j.designation_id AND des.brand_id=j.brand_id
             LEFT JOIN hrms_rec_v2_settings s ON s.brand_id=j.brand_id
             WHERE j.public_token=? AND j.status='open' LIMIT 1",
            array($token)
        );
        if (empty($job)) { return array(); }
        if (!empty($job['publish_public']) && !empty($job['careers_enabled'])) { return $job; }
        if (!empty($job['publish_referrals']) && $referralToken !== '' && !empty($this->resolveReferralLink(\App\Services\HRMS\FactorOrganizationKey::id($job['brand_id'] ?? ''), $referralToken, (int)$job['id']))) {
            return $job;
        }
        return array();
    }

    public function createPublicApplication($brandId, int $jobId, array $data, array $resume, string $referralToken = '', string $sourceType = ''): array
    {
        $job = $this->fetchOne("SELECT * FROM hrms_rec_v2_jobs WHERE brand_id=? AND id=? AND status='open' LIMIT 1", array($brandId, $jobId));
        if (empty($job)) { throw new \InvalidArgumentException('This job is not accepting applications.'); }
        $fullName = trim((string)($data['full_name'] ?? ''));
        $email = strtolower(trim((string)($data['email'] ?? '')));
        if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Full name and a valid email address are required.');
        }
        $mobile = trim((string)($data['mobile'] ?? ''));
        $sourceType = $this->normalizeSourceType($sourceType !== '' ? $sourceType : (string)($data['source_type'] ?? 'public_careers'));
        $referral = $referralToken !== '' ? $this->resolveReferralLink($brandId, $referralToken, $jobId) : array();
        if (!empty($referral)) { $sourceType = 'employee_referral'; }

        $this->db->begin_transaction();
        try {
            $candidate = $this->fetchOne("SELECT * FROM hrms_rec_v2_candidates WHERE brand_id=? AND LOWER(email)=? ORDER BY id DESC LIMIT 1 FOR UPDATE", array($brandId, $email));
            $now = $this->now();
            if (empty($candidate)) {
                $candidateId = $this->insertRow('hrms_rec_v2_candidates', array(
                    'brand_id' => $brandId,
                    'full_name' => substr($fullName, 0, 180),
                    'email' => $email,
                    'mobile' => $this->nullIfEmpty($mobile),
                    'current_company' => $this->nullIfEmpty($data['current_company'] ?? null),
                    'current_designation' => $this->nullIfEmpty($data['current_designation'] ?? null),
                    'total_experience_years' => $this->decimalOrNull($data['total_experience_years'] ?? null),
                    'city' => $this->nullIfEmpty($data['location_text'] ?? null),
                    'created_at' => $now,
                    'updated_at' => $now,
                ));
            } else {
                $candidateId = (int)$candidate['id'];
                $update = array('updated_at' => $now);
                if (empty($candidate['mobile']) && $mobile !== '') { $update['mobile'] = $mobile; }
                if (empty($candidate['current_company']) && !empty($data['current_company'])) { $update['current_company'] = trim((string)$data['current_company']); }
                if (empty($candidate['current_designation']) && !empty($data['current_designation'])) { $update['current_designation'] = trim((string)$data['current_designation']); }
                $this->updateRows('hrms_rec_v2_candidates', $update, array('brand_id' => $brandId, 'id' => $candidateId));
            }

            $existing = $this->fetchOne("SELECT id FROM hrms_rec_v2_applications WHERE brand_id=? AND job_id=? AND candidate_id=? AND status='active' LIMIT 1", array($brandId, $jobId, $candidateId));
            if (!empty($existing)) { throw new \InvalidArgumentException('An active application for this job already exists for this email address.'); }

            $applicationId = $this->insertRow('hrms_rec_v2_applications', array(
                'brand_id' => $brandId,
                'job_id' => $jobId,
                'candidate_id' => $candidateId,
                'stage_key' => 'new',
                'status' => 'active',
                'source_type' => $sourceType,
                'source_name' => $this->nullIfEmpty($data['source_name'] ?? null),
                'source_reference' => $this->nullIfEmpty($data['source_reference'] ?? null),
                'referrer_user_id' => !empty($referral) ? (int)$referral['referrer_user_id'] : null,
                'cover_note' => $this->nullIfEmpty($data['cover_note'] ?? null),
                'resume_path' => $this->nullIfEmpty($resume['path'] ?? null),
                'resume_original_name' => $this->nullIfEmpty($resume['original_name'] ?? null),
                'resume_mime' => $this->nullIfEmpty($resume['mime'] ?? null),
                'resume_size' => isset($resume['size']) ? (int)$resume['size'] : null,
                'applied_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ));
            if ($applicationId <= 0) { throw new \RuntimeException('Unable to create the application.'); }

            if (!empty($referral)) {
                $this->insertRow('hrms_rec_v2_referrals', array(
                    'brand_id' => $brandId,
                    'job_id' => $jobId,
                    'candidate_id' => $candidateId,
                    'application_id' => $applicationId,
                    'referral_link_id' => (int)$referral['id'],
                    'referrer_user_id' => (int)$referral['referrer_user_id'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ));
            }

            $this->activity($brandId, 'application', $applicationId, 'applied', 'Application received', $fullName . ' · ' . (string)$job['title'], 0);
            $this->db->commit();
            return $this->applicationById($brandId, $applicationId);
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /**
     * Unified V2 application inbox. Every source lands here.
     */
    public function applications($brandId, array $filters = array()): array
    {
        $this->assertReady();
        $where = array('a.brand_id=?');
        $params = array($brandId);
        $jobId = max(0, (int)($filters['job_id'] ?? 0));
        $stage = strtolower(trim((string)($filters['stage'] ?? '')));
        $source = strtolower(trim((string)($filters['source'] ?? '')));
        $status = strtolower(trim((string)($filters['status'] ?? '')));
        $search = trim((string)($filters['search'] ?? ''));
        if ($jobId > 0) { $where[] = 'a.job_id=?'; $params[] = $jobId; }
        if ($stage !== '') { $where[] = 'a.stage_key=?'; $params[] = $stage; }
        if ($source !== '') { $where[] = 'a.source_type=?'; $params[] = $source; }
        if ($status !== '') { $where[] = 'a.status=?'; $params[] = $status; }
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(c.full_name LIKE ? OR c.email LIKE ? OR c.mobile LIKE ? OR j.title LIKE ? OR j.job_no LIKE ? OR a.source_name LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like, $like);
        }
        return $this->fetchAll(
            "SELECT a.id,a.job_id,a.candidate_id,a.stage_key,a.status,a.source_type,a.source_name,a.source_reference,
                    a.referrer_user_id,a.cover_note,a.resume_original_name,a.applied_at,a.closed_at,a.closed_reason,a.updated_at,
                    c.full_name candidate_name,c.email candidate_email,c.mobile candidate_mobile,c.current_company,
                    c.current_designation,c.total_experience_years,c.city candidate_city,
                    j.title job_title,j.job_no,j.department_id,j.designation_id,j.branch_id,j.status job_status,
                    d.department_name,des.designation_name,b.branch_name,
                    ru.display_name referrer_name
             FROM hrms_rec_v2_applications a
             JOIN hrms_rec_v2_candidates c ON c.id=a.candidate_id AND c.brand_id=a.brand_id
             JOIN hrms_rec_v2_jobs j ON j.id=a.job_id AND j.brand_id=a.brand_id
             LEFT JOIN hrms_departments d ON d.id=j.department_id AND d.brand_id=j.brand_id
             LEFT JOIN hrms_designations des ON des.id=j.designation_id AND des.brand_id=j.brand_id
             LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id=j.branch_id AND b.brand_id=j.brand_id
             LEFT JOIN hrms_users ru ON ru.id=a.referrer_user_id AND ru.brand_id=a.brand_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY FIELD(a.status,'active','on_hold','closed'), a.applied_at DESC, a.id DESC LIMIT 500",
            $params
        );
    }

    public function applicationDetail($brandId, int $applicationId): array
    {
        $application = $this->fetchOne(
            "SELECT a.*,c.full_name candidate_name,c.email candidate_email,c.mobile candidate_mobile,
                    c.current_company,c.current_designation,c.total_experience_years,c.city candidate_city,
                    j.title job_title,j.job_no,j.status job_status,j.department_id,j.designation_id,j.branch_id,
                    j.location_text,j.employment_type,j.work_mode,j.hiring_manager_user_id,j.recruiter_user_id,
                    d.department_name,des.designation_name,b.branch_name,
                    ru.display_name referrer_name
             FROM hrms_rec_v2_applications a
             JOIN hrms_rec_v2_candidates c ON c.id=a.candidate_id AND c.brand_id=a.brand_id
             JOIN hrms_rec_v2_jobs j ON j.id=a.job_id AND j.brand_id=a.brand_id
             LEFT JOIN hrms_departments d ON d.id=j.department_id AND d.brand_id=j.brand_id
             LEFT JOIN hrms_designations des ON des.id=j.designation_id AND des.brand_id=j.brand_id
             LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id=j.branch_id AND b.brand_id=j.brand_id
             LEFT JOIN hrms_users ru ON ru.id=a.referrer_user_id AND ru.brand_id=a.brand_id
             WHERE a.brand_id=? AND a.id=? LIMIT 1",
            array($brandId, $applicationId)
        );
        if (empty($application)) { return array(); }
        $application['activity'] = $this->fetchAll(
            "SELECT l.*,u.display_name actor_name
             FROM hrms_rec_v2_activity_log l
             LEFT JOIN hrms_users u ON u.id=l.actor_user_id AND u.brand_id=l.brand_id
             WHERE l.brand_id=? AND l.entity_type='application' AND l.entity_id=?
             ORDER BY l.created_at DESC,l.id DESC LIMIT 100",
            array($brandId, $applicationId)
        );
        $application['communications'] = $this->fetchAll(
            "SELECT id,event_key,recipient_email,subject_snapshot,status,attempt_count,last_error,sent_at,created_at
             FROM hrms_rec_v2_communications
             WHERE brand_id=? AND application_id=? ORDER BY created_at DESC,id DESC LIMIT 50",
            array($brandId, $applicationId)
        );
        return $application;
    }

    /** HR-created candidate/application. Uses the same Candidate -> Application model as public/referral intake. */
    public function createManualApplication($brandId, int $actorUserId, array $data, array $resume): array
    {
        $this->assertReady();
        $jobId = max(0, (int)($data['job_id'] ?? 0));
        $job = $this->fetchOne("SELECT * FROM hrms_rec_v2_jobs WHERE brand_id=? AND id=? AND status='open' LIMIT 1", array($brandId, $jobId));
        if (empty($job)) { throw new \InvalidArgumentException('Choose an open Job Card.'); }
        $fullName = trim((string)($data['full_name'] ?? ''));
        $email = strtolower(trim((string)($data['email'] ?? '')));
        $mobile = trim((string)($data['mobile'] ?? ''));
        if ($fullName === '') { throw new \InvalidArgumentException('Candidate name is required.'); }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { throw new \InvalidArgumentException('Enter a valid candidate email address.'); }
        if (empty($resume['path'])) { throw new \InvalidArgumentException('Resume is required.'); }
        $sourceType = $this->normalizeSourceType((string)($data['source_type'] ?? 'manual'));
        if ($sourceType === 'employee_referral') { throw new \InvalidArgumentException('Employee referrals must use a tracked referral link.'); }
        $this->db->begin_transaction();
        try {
            $candidate = $this->fetchOne("SELECT * FROM hrms_rec_v2_candidates WHERE brand_id=? AND LOWER(email)=? ORDER BY id DESC LIMIT 1 FOR UPDATE", array($brandId, $email));
            $now = $this->now();
            if (empty($candidate)) {
                $candidateId = $this->insertRow('hrms_rec_v2_candidates', array(
                    'brand_id' => $brandId,
                    'full_name' => substr($fullName, 0, 180),
                    'email' => $email,
                    'mobile' => $this->nullIfEmpty($mobile),
                    'current_company' => $this->nullIfEmpty($data['current_company'] ?? null),
                    'current_designation' => $this->nullIfEmpty($data['current_designation'] ?? null),
                    'total_experience_years' => $this->decimalOrNull($data['total_experience_years'] ?? null),
                    'city' => $this->nullIfEmpty($data['location_text'] ?? null),
                    'created_at' => $now,
                    'updated_at' => $now,
                ));
            } else {
                $candidateId = (int)$candidate['id'];
                $this->updateRows('hrms_rec_v2_candidates', array(
                    'full_name' => substr($fullName, 0, 180),
                    'mobile' => $this->nullIfEmpty($mobile) ?: ($candidate['mobile'] ?? null),
                    'current_company' => $this->nullIfEmpty($data['current_company'] ?? null) ?: ($candidate['current_company'] ?? null),
                    'current_designation' => $this->nullIfEmpty($data['current_designation'] ?? null) ?: ($candidate['current_designation'] ?? null),
                    'total_experience_years' => $this->decimalOrNull($data['total_experience_years'] ?? null) ?? ($candidate['total_experience_years'] ?? null),
                    'city' => $this->nullIfEmpty($data['location_text'] ?? null) ?: ($candidate['city'] ?? null),
                    'updated_at' => $now,
                ), array('brand_id' => $brandId, 'id' => $candidateId));
            }
            $existing = $this->fetchOne("SELECT id FROM hrms_rec_v2_applications WHERE brand_id=? AND job_id=? AND candidate_id=? AND status IN ('active','on_hold') LIMIT 1", array($brandId, $jobId, $candidateId));
            if (!empty($existing)) { throw new \InvalidArgumentException('This candidate already has an active application for the selected job.'); }
            $applicationId = $this->insertRow('hrms_rec_v2_applications', array(
                'brand_id' => $brandId,
                'job_id' => $jobId,
                'candidate_id' => $candidateId,
                'stage_key' => 'new',
                'status' => 'active',
                'source_type' => $sourceType,
                'source_name' => $this->nullIfEmpty($data['source_name'] ?? null),
                'source_reference' => $this->nullIfEmpty($data['source_reference'] ?? null),
                'referrer_user_id' => null,
                'cover_note' => $this->nullIfEmpty($data['cover_note'] ?? null),
                'resume_path' => $this->nullIfEmpty($resume['path'] ?? null),
                'resume_original_name' => $this->nullIfEmpty($resume['original_name'] ?? null),
                'resume_mime' => $this->nullIfEmpty($resume['mime'] ?? null),
                'resume_size' => isset($resume['size']) ? (int)$resume['size'] : null,
                'applied_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ));
            $this->activity($brandId, 'application', $applicationId, 'manual_add', 'Candidate added', $fullName . ' · ' . (string)$job['title'] . ' · ' . $sourceType, $actorUserId);
            $this->db->commit();
            return $this->applicationDetail($brandId, $applicationId);
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /** Action-driven early pipeline. Interview and later actions are intentionally separate phases. */
    public function applicationAction($brandId, int $applicationId, int $actorUserId, string $action, string $reason = ''): array
    {
        $this->assertReady();
        $app = $this->fetchOne("SELECT * FROM hrms_rec_v2_applications WHERE brand_id=? AND id=? LIMIT 1", array($brandId, $applicationId));
        if (empty($app)) { throw new \InvalidArgumentException('Application was not found.'); }
        $stage = (string)$app['stage_key'];
        $status = (string)$app['status'];
        $now = $this->now();
        $update = array('updated_at' => $now);
        $title = '';
        $description = trim($reason);
        switch (strtolower(trim($action))) {
            case 'start-review':
                if ($status !== 'active' || $stage !== 'new') { throw new \InvalidArgumentException('Only new applications can start review.'); }
                $update['stage_key'] = 'under_review';
                $title = 'Application moved to Under Review';
                break;
            case 'shortlist':
                if ($status !== 'active' || $stage !== 'under_review') { throw new \InvalidArgumentException('Complete the review before shortlisting this candidate.'); }
                $update['stage_key'] = 'shortlisted';
                $title = 'Candidate shortlisted';
                break;
            case 'hold':
                if ($status !== 'active' || in_array($stage, array('hired','rejected','withdrawn'), true)) { throw new \InvalidArgumentException('This application cannot be placed on hold.'); }
                $update['status'] = 'on_hold';
                $title = 'Application placed on hold';
                break;
            case 'resume':
                if ($status !== 'on_hold') { throw new \InvalidArgumentException('Only an on-hold application can be resumed.'); }
                $update['status'] = 'active';
                $title = 'Application resumed';
                break;
            case 'reject':
                if (!in_array($status, array('active','on_hold'), true)) { throw new \InvalidArgumentException('This application is already closed.'); }
                if ($description === '') { throw new \InvalidArgumentException('Add a rejection reason.'); }
                $update['status'] = 'closed';
                $update['stage_key'] = 'rejected';
                $update['closed_at'] = $now;
                $update['closed_reason'] = substr($description, 0, 500);
                $title = 'Candidate rejected';
                break;
            default:
                throw new \InvalidArgumentException('This candidate action is not available.');
        }
        $this->updateRows('hrms_rec_v2_applications', $update, array('brand_id' => $brandId, 'id' => $applicationId));
        $this->activity($brandId, 'application', $applicationId, str_replace('-', '_', $action), $title, $description, $actorUserId);
        return $this->applicationDetail($brandId, $applicationId);
    }

    public function applicationById($brandId, int $applicationId): array
    {
        return $this->fetchOne(
            "SELECT a.*,c.full_name candidate_name,c.email candidate_email,c.mobile candidate_mobile,j.title job_title,j.job_no
             FROM hrms_rec_v2_applications a
             JOIN hrms_rec_v2_candidates c ON c.id=a.candidate_id AND c.brand_id=a.brand_id
             JOIN hrms_rec_v2_jobs j ON j.id=a.job_id AND j.brand_id=a.brand_id
             WHERE a.brand_id=? AND a.id=? LIMIT 1",
            array($brandId, $applicationId)
        );
    }

    public function recordCommunication($brandId, int $applicationId, string $eventKey, string $recipient, string $subject, array $result): void
    {
        if (!$this->tableExists('hrms_rec_v2_communications')) { return; }
        $this->insertRow('hrms_rec_v2_communications', array(
            'brand_id' => $brandId,
            'application_id' => $applicationId,
            'event_key' => $eventKey,
            'recipient_email' => $recipient,
            'subject_snapshot' => $subject,
            'status' => !empty($result['success']) ? 'sent' : 'failed',
            'attempt_count' => 1,
            'last_error' => !empty($result['success']) ? null : substr((string)($result['message'] ?? 'Email send failed.'), 0, 700),
            'sent_at' => !empty($result['success']) ? $this->now() : null,
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ));
    }

    private function jobCapacityMap($brandId): array
    {
        $jobs = $this->fetchAll("SELECT id,branch_id,department_id,designation_id,employment_type,openings FROM hrms_rec_v2_jobs WHERE brand_id=? AND status IN ('draft','open','paused')", array($brandId));
        $stages = $this->fetchAll(
            "SELECT job_id,
                    SUM(stage_key IN ('offer_accepted','joining')) joining,
                    SUM(stage_key='hired') hired
             FROM hrms_rec_v2_applications WHERE brand_id=? AND status='active' GROUP BY job_id",
            array($brandId)
        );
        $byJob = array();
        foreach ($stages as $row) { $byJob[(int)$row['job_id']] = $row; }
        $map = array();
        foreach ($jobs as $job) {
            $key = $this->scopeKey($job);
            if (!isset($map[$key])) { $map[$key] = array('joining' => 0, 'recruiting' => 0); }
            $join = (int)($byJob[(int)$job['id']]['joining'] ?? 0);
            $hired = (int)($byJob[(int)$job['id']]['hired'] ?? 0);
            $remaining = max(0, (int)$job['openings'] - $join - $hired);
            $map[$key]['joining'] += $join;
            $map[$key]['recruiting'] += $remaining;
        }
        return $map;
    }

    private function capacityForPlan($brandId, array $plan, int $excludeJobId = 0): array
    {
        $approved = max(0, (int)($plan['approved_headcount'] ?? $plan['planned_headcount'] ?? $plan['required_headcount'] ?? 0));
        $type = $this->normalizeEmploymentType((string)($plan['employment_type'] ?? 'full_time'));
        $params = array($brandId, \App\Services\HRMS\FactorOrganizationKey::id($plan['branch_id'] ?? ''), (int)($plan['department_id'] ?? 0), (int)($plan['designation_id'] ?? 0), $type);
        $current = $this->fetchOne(
            "SELECT COUNT(*) total FROM hrms_users WHERE brand_id=? AND user_type='employee' AND status='active'
             AND COALESCE(branch_id,0)=? AND COALESCE(department_id,0)=? AND COALESCE(designation_id,0)=?
             AND COALESCE(NULLIF(employment_type,''),'full_time')=?",
            $params
        );
        $jobParams = $params;
        $exclude = '';
        if ($excludeJobId > 0) { $exclude = ' AND j.id<>?'; $jobParams[] = $excludeJobId; }
        $reserve = $this->fetchOne(
            "SELECT COALESCE(SUM(GREATEST(0,j.openings-COALESCE(x.joining,0)-COALESCE(x.hired,0))),0) recruiting,
                    COALESCE(SUM(COALESCE(x.joining,0)),0) joining
             FROM hrms_rec_v2_jobs j
             LEFT JOIN (
                SELECT job_id,SUM(stage_key IN ('offer_accepted','joining')) joining,SUM(stage_key='hired') hired
                FROM hrms_rec_v2_applications WHERE brand_id=? AND status='active' GROUP BY job_id
             ) x ON x.job_id=j.id
             WHERE j.brand_id=? AND COALESCE(j.branch_id,0)=? AND COALESCE(j.department_id,0)=? AND COALESCE(j.designation_id,0)=?
               AND COALESCE(NULLIF(j.employment_type,''),'full_time')=? AND j.status IN ('draft','open','paused'){$exclude}",
            array_merge(array($brandId), $jobParams)
        );
        $currentCount = (int)($current['total'] ?? 0);
        $joining = (int)($reserve['joining'] ?? 0);
        $recruiting = (int)($reserve['recruiting'] ?? 0);
        return array(
            'approved_headcount' => $approved,
            'current_employees' => $currentCount,
            'joining_soon' => $joining,
            'recruiting' => $recruiting,
            'available_vacancy' => max(0, $approved - $currentCount - $joining - $recruiting),
        );
    }

    private function sourceLinksForJob(array $job): array
    {
        $token = (string)($job['public_token'] ?? '');
        if ($token === '') { return array(); }
        return array(
            'public_careers' => array('enabled' => !empty($job['publish_public']), 'source' => 'public_careers'),
            'internal_careers' => array('enabled' => !empty($job['publish_internal']), 'source' => 'internal_careers'),
            'employee_referral' => array('enabled' => !empty($job['publish_referrals']), 'source' => 'employee_referral'),
            'direct_link' => array('enabled' => true, 'source' => 'direct_link'),
            'linkedin' => array('enabled' => true, 'source' => 'linkedin'),
            'naukri' => array('enabled' => true, 'source' => 'naukri'),
            'indeed' => array('enabled' => true, 'source' => 'indeed'),
            'whatsapp' => array('enabled' => true, 'source' => 'whatsapp'),
        );
    }

    private function nextJobNumber($brandId): string
    {
        $row = $this->fetchOne("SELECT COALESCE(MAX(id),0)+1 next_no FROM hrms_rec_v2_jobs WHERE brand_id=?", array($brandId));
        return 'JOB-' . date('Y') . '-' . str_pad((string)max(1, (int)($row['next_no'] ?? 1)), 4, '0', STR_PAD_LEFT);
    }

    private function employeeSafeStatus(string $stage, string $status): string
    {
        if ($status !== 'active' || in_array($stage, array('rejected','withdrawn','closed'), true)) { return 'closed'; }
        if ($stage === 'hired') { return 'hired'; }
        if (in_array($stage, array('selected','pre_offer','offer'), true)) { return 'selected'; }
        if ($stage === 'joining') { return 'joining'; }
        if (in_array($stage, array('shortlisted','interview'), true)) { return 'in_process'; }
        return 'under_review';
    }

    private function normalizeEmploymentType(string $value): string
    {
        $value = strtolower(trim($value));
        return in_array($value, array('full_time','part_time','contract','intern','consultant'), true) ? $value : 'full_time';
    }

    private function normalizeWorkMode(string $value): string
    {
        $value = strtolower(trim($value));
        return in_array($value, array('onsite','hybrid','remote'), true) ? $value : 'onsite';
    }

    private function normalizeSourceType(string $value): string
    {
        $value = strtolower(trim($value));
        $allowed = array('public_careers','internal_careers','employee_referral','direct_link','linkedin','naukri','indeed','whatsapp','manual','agency','other');
        return in_array($value, $allowed, true) ? $value : 'public_careers';
    }

    private function scopeKey(array $row): string
    {
        return \App\Services\HRMS\FactorOrganizationKey::id($row['branch_id'] ?? '') . '|' . (int)($row['department_id'] ?? 0) . '|' . (int)($row['designation_id'] ?? 0) . '|' . $this->normalizeEmploymentType((string)($row['employment_type'] ?? 'full_time'));
    }

    private function activity($brandId, string $entityType, int $entityId, string $actionKey, string $title, string $description, int $actorUserId): void
    {
        if (!$this->tableExists('hrms_rec_v2_activity_log')) { return; }
        $this->insertRow('hrms_rec_v2_activity_log', array(
            'brand_id' => $brandId,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'action_key' => $actionKey,
            'title' => substr($title, 0, 180),
            'description' => $this->nullIfEmpty($description),
            'actor_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'created_at' => $this->now(),
        ));
    }

    private function tableExists(string $table): bool
    {
        $row = $this->fetchOne("SELECT COUNT(*) total FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?", array($table));
        return (int)($row['total'] ?? 0) > 0;
    }

    private function assertReady(): void
    {
        $status = $this->schemaStatus();
        if (empty($status['ready'])) {
            throw new \RuntimeException('Recruitment V2 foundation schema is not installed. Missing: ' . implode(', ', $status['missing_tables']));
        }
    }

    private function countValue(string $sql, array $params): int
    {
        $row = $this->fetchOne($sql, $params);
        return (int)($row['total'] ?? 0);
    }

    private function positiveIntOrNull($value)
    {
        $value = (int)$value;
        return $value > 0 ? $value : null;
    }

    private function decimalOrNull($value)
    {
        if ($value === null || $value === '') { return null; }
        if (!is_numeric($value)) { throw new \InvalidArgumentException('Enter a valid numeric value.'); }
        return (float)$value;
    }

    private function dateOrNull($value)
    {
        $value = trim((string)$value);
        if ($value === '') { return null; }
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
            throw new \InvalidArgumentException('Enter a valid date.');
        }
        return $value;
    }

}
