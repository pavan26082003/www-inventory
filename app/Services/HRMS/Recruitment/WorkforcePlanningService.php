<?php

namespace App\Services\HRMS\Recruitment;

use App\Models\HRMS\Recruitment\RecruitmentBaseModel;

/**
 * Workforce plan capacity + hiring-need context.
 * Canonical plan field: planned_headcount.
 * Capacity buckets are mutually exclusive (joining vs remaining recruiting).
 * PHP 7.4 compatible.
 */
class WorkforcePlanningService extends RecruitmentBaseModel
{
    public function scopeKey($branchId, $departmentId, $designationId, $employmentType): string
    {
        return \App\Services\HRMS\FactorOrganizationKey::id($branchId) . '|' . (int) $departmentId . '|' . (int) $designationId . '|' . $this->normalizeEmploymentType((string) $employmentType);
    }

    public function getWorkforceCoverage($brandId): array
    {
        $plans = $this->fetchActivePlans($brandId);
        $activeMap = $this->activeEmployeeMap($brandId);
        $jobCapacity = $this->jobCapacityByScope($brandId);
        $pendingMap = $this->pendingRequestMap($brandId);

        $rows = array();
        $seenKeys = array();

        foreach ($plans as $plan) {
            $key = $this->scopeKey($plan['branch_id'] ?? 0, $plan['department_id'] ?? 0, $plan['designation_id'] ?? 0, $plan['employment_type'] ?? 'full_time');
            $seenKeys[$key] = true;
            $cap = isset($jobCapacity[$key]) ? $jobCapacity[$key] : array('joining' => 0, 'recruiting' => 0, 'joined' => 0);
            $rows[] = $this->buildRow($plan, (int) ($activeMap[$key] ?? 0), (int) ($cap['joining'] ?? 0), (int) ($cap['recruiting'] ?? 0), (int) ($pendingMap[$key] ?? 0), true);
        }

        $extraKeys = array_unique(array_merge(array_keys($activeMap), array_keys($jobCapacity), array_keys($pendingMap)));
        foreach ($extraKeys as $key) {
            if (isset($seenKeys[$key])) {
                continue;
            }
            $parts = explode('|', $key);
            // Branch segment is a Factor BH… string (or empty for company-wide) — never (int).
            $plan = $this->syntheticPlan(
                $brandId,
                (string) ($parts[0] ?? ''),
                (int) ($parts[1] ?? 0),
                (int) ($parts[2] ?? 0),
                (string) ($parts[3] ?? 'full_time')
            );
            $cap = isset($jobCapacity[$key]) ? $jobCapacity[$key] : array('joining' => 0, 'recruiting' => 0, 'joined' => 0);
            $rows[] = $this->buildRow($plan, (int) ($activeMap[$key] ?? 0), (int) ($cap['joining'] ?? 0), (int) ($cap['recruiting'] ?? 0), (int) ($pendingMap[$key] ?? 0), false);
        }

        usort($rows, function ($a, $b) {
            $gapA = (int) ($a['unallocated_hiring_need'] ?? 0);
            $gapB = (int) ($b['unallocated_hiring_need'] ?? 0);
            if ($gapA !== $gapB) {
                return $gapB <=> $gapA;
            }
            return strcasecmp((string) ($a['department_name'] ?? ''), (string) ($b['department_name'] ?? ''));
        });

        $summary = array(
            'approved_headcount' => 0,
            'planned_headcount' => 0,
            'active_employees' => 0,
            'joining_soon' => 0,
            'remaining_recruiting' => 0,
            'open_jobs' => 0,
            'pending_requests' => 0,
            'unallocated_hiring_need' => 0,
            'remaining_gap' => 0,
            'overstaffed_roles' => 0,
            'unplanned_roles' => 0,
            'planned_roles' => 0,
        );

        foreach ($rows as $row) {
            $summary['approved_headcount'] += (int) ($row['planned_headcount'] ?? 0);
            $summary['planned_headcount'] += (int) ($row['planned_headcount'] ?? 0);
            $summary['active_employees'] += (int) ($row['active_employees'] ?? 0);
            $summary['joining_soon'] += (int) ($row['joining_soon'] ?? 0);
            $summary['remaining_recruiting'] += (int) ($row['remaining_recruiting'] ?? 0);
            $summary['open_jobs'] += (int) ($row['remaining_recruiting'] ?? 0);
            $summary['pending_requests'] += (int) ($row['pending_requests'] ?? 0);
            $need = max(0, (int) ($row['unallocated_hiring_need'] ?? 0));
            $summary['unallocated_hiring_need'] += $need;
            $summary['remaining_gap'] += $need;
            $summary['overstaffed_roles'] += ((int) ($row['overstaffed'] ?? 0)) > 0 ? 1 : 0;
            $summary['unplanned_roles'] += empty($row['has_plan']) ? 1 : 0;
            $summary['planned_roles'] += !empty($row['has_plan']) ? 1 : 0;
        }

        return array(
            'summary' => $summary,
            'rows' => $rows,
            'formulas' => $this->formulaDocumentation(),
        );
    }

    /**
     * Role-wise operational hiring pipeline for the Hiring > Capacity workspace.
     *
     * Employee Master headcount remains authoritative. This read model only
     * combines that capacity with active Recruitment job/application activity;
     * it never mutates hrms_headcount_plans.
     */
    public function getHiringRolePipeline($brandId, array $coverage = array()): array
    {
        if (!isset($coverage['rows']) || !is_array($coverage['rows'])) {
            $coverage = $this->getWorkforceCoverage($brandId);
        }
        $coverageRows = isset($coverage['rows']) && is_array($coverage['rows']) ? $coverage['rows'] : array();
        $groups = array();

        foreach ($coverageRows as $row) {
            // The operational role list is designation-led. Legacy jobs without a
            // designation are added individually below so they do not collapse.
            if ((int) ($row['designation_id'] ?? 0) <= 0) {
                continue;
            }
            $key = $this->scopeKey(
                $row['branch_id'] ?? 0,
                $row['department_id'] ?? 0,
                $row['designation_id'] ?? 0,
                $row['employment_type'] ?? 'full_time'
            );
            $groups[$key] = $this->pipelineRoleFromCoverage($key, $row);
        }

        if ($this->tableExists('hrms_recruitment_jobs')) {
            $hasApplications = $this->tableExists('hrms_recruitment_applications');
            $applicationJoin = '';
            $applicationSelect = ",\n                    0 AS applications_total, 0 AS applied, 0 AS screening, 0 AS shortlisted,\n                    0 AS interview_stage, 0 AS selected, 0 AS offered, 0 AS joining_stage, 0 AS hired";

            if ($hasApplications) {
                $applicationJoin = "\n                LEFT JOIN (\n                    SELECT job_id,\n                           COUNT(*) AS applications_total,\n                           SUM(application_status='applied') AS applied,\n                           SUM(application_status IN ('screening','assessment')) AS screening,\n                           SUM(application_status='shortlisted') AS shortlisted,\n                           SUM(application_status IN ('interview_scheduled','interview_completed','final_review')) AS interview_stage,\n                           SUM(application_status='selected') AS selected,\n                           SUM(application_status='offered') AS offered,\n                           SUM(application_status IN ('offer_accepted','onboarding')) AS joining_stage,\n                           SUM(application_status='hired') AS hired\n                    FROM hrms_recruitment_applications\n                    WHERE brand_id = ?\n                    GROUP BY job_id\n                ) aps ON aps.job_id = j.id";
                $applicationSelect = ",\n                    COALESCE(aps.applications_total,0) AS applications_total,\n                    COALESCE(aps.applied,0) AS applied,\n                    COALESCE(aps.screening,0) AS screening,\n                    COALESCE(aps.shortlisted,0) AS shortlisted,\n                    COALESCE(aps.interview_stage,0) AS interview_stage,\n                    COALESCE(aps.selected,0) AS selected,\n                    COALESCE(aps.offered,0) AS offered,\n                    COALESCE(aps.joining_stage,0) AS joining_stage,\n                    COALESCE(aps.hired,0) AS hired";
            }

            $params = $hasApplications ? array($brandId, $brandId) : array($brandId);
            $jobs = $this->fetchAll(
                "SELECT j.id, j.job_title, j.job_code, j.status, j.openings, j.hired_count, j.target_hire_date,\n                        COALESCE(j.branch_id,0) AS branch_id, COALESCE(j.department_id,0) AS department_id,\n                        COALESCE(j.designation_id,0) AS designation_id, COALESCE(j.employment_type,'full_time') AS employment_type,\n                        b.branch_name, d.department_name, des.designation_name\n                        {$applicationSelect}\n                 FROM hrms_recruitment_jobs j\n                 LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id=j.branch_id AND b.brand_id=j.brand_id\n                 LEFT JOIN hrms_departments d ON d.id=j.department_id AND d.brand_id=j.brand_id\n                 LEFT JOIN hrms_designations des ON des.id=j.designation_id AND des.brand_id=j.brand_id\n                 {$applicationJoin}\n                 WHERE j.brand_id=? AND j.status IN ('open','paused')\n                 ORDER BY d.department_name, des.designation_name, j.created_at DESC, j.id DESC",
                $params
            );

            foreach ($jobs as $job) {
                $designationId = (int) ($job['designation_id'] ?? 0);
                $scopeKey = $this->scopeKey(
                    $job['branch_id'] ?? 0,
                    $job['department_id'] ?? 0,
                    $designationId,
                    $job['employment_type'] ?? 'full_time'
                );
                // Unassigned/legacy jobs must not collapse into one artificial role.
                $key = $designationId > 0 ? $scopeKey : ('job:' . (int) ($job['id'] ?? 0));

                if (!isset($groups[$key])) {
                    $groups[$key] = $this->emptyPipelineRole($key, $job);
                }

                $role =& $groups[$key];
                if ((string) ($role['role_name'] ?? '') === 'Not assigned' || (string) ($role['role_name'] ?? '') === '') {
                    $role['role_name'] = $this->valueOrFallback($job['designation_name'] ?? null, $job['job_title'] ?? 'Hiring role');
                }
                if ((string) ($role['department_name'] ?? '') === 'Not assigned') {
                    $role['department_name'] = $this->valueOrFallback($job['department_name'] ?? null, 'Not assigned');
                }
                if ((string) ($role['branch_name'] ?? '') === 'Company-wide' && !empty($job['branch_name'])) {
                    $role['branch_name'] = (string) $job['branch_name'];
                }

                $jobId = (int) ($job['id'] ?? 0);
                if ($jobId > 0) {
                    $role['job_ids'][] = $jobId;
                }
                $jobTitle = trim((string) ($job['job_title'] ?? ''));
                if ($jobTitle !== '' && !in_array($jobTitle, $role['job_titles'], true)) {
                    $role['job_titles'][] = $jobTitle;
                }
                $jobCode = trim((string) ($job['job_code'] ?? ''));
                if ($jobCode !== '' && !in_array($jobCode, $role['job_codes'], true)) {
                    $role['job_codes'][] = $jobCode;
                }

                $openings = max(0, (int) ($job['openings'] ?? 0));
                $hired = max((int) ($job['hired_count'] ?? 0), (int) ($job['hired'] ?? 0));
                $hired = min($hired, $openings);
                $joining = min(max(0, (int) ($job['joining_stage'] ?? 0)), max(0, $openings - $hired));

                $role['active_jobs']++;
                $role['openings'] += $openings;
                $role['to_fill'] += max(0, $openings - $hired - $joining);
                $role['applications_total'] += (int) ($job['applications_total'] ?? 0);
                $role['applied'] += (int) ($job['applied'] ?? 0);
                $role['screening'] += (int) ($job['screening'] ?? 0);
                $role['shortlisted'] += (int) ($job['shortlisted'] ?? 0);
                $role['interview'] += (int) ($job['interview_stage'] ?? 0);
                $role['selected'] += (int) ($job['selected'] ?? 0);
                $role['offer'] += (int) ($job['offered'] ?? 0);
                $role['joining'] += (int) ($job['joining_stage'] ?? 0);
                $role['hired'] += (int) ($job['hired'] ?? 0);
                unset($role);
            }
        }

        $rows = array();
        foreach ($groups as $role) {
            $hasActiveJob = (int) ($role['active_jobs'] ?? 0) > 0;
            $hasApprovedNeed = (int) ($role['available_vacancy'] ?? 0) > 0;
            $hasJoining = (int) ($role['joining'] ?? 0) > 0 || (int) ($role['capacity_joining'] ?? 0) > 0;
            if (!$hasActiveJob && !$hasApprovedNeed && !$hasJoining) {
                continue;
            }

            if ($hasActiveJob && (int) ($role['to_fill'] ?? 0) > 0) {
                $role['hiring_state'] = 'recruiting';
                $role['hiring_state_label'] = 'Recruiting';
            } elseif ($hasApprovedNeed) {
                $role['hiring_state'] = 'needs_opening';
                $role['hiring_state_label'] = 'Needs Opening';
            } elseif ($hasJoining) {
                $role['hiring_state'] = 'joining';
                $role['hiring_state_label'] = 'Joining';
            } else {
                $role['hiring_state'] = 'covered';
                $role['hiring_state_label'] = 'Covered';
            }
            $rows[] = $role;
        }

        usort($rows, function ($a, $b) {
            $rank = array('recruiting' => 0, 'needs_opening' => 1, 'joining' => 2, 'covered' => 3);
            $ra = $rank[$a['hiring_state'] ?? 'covered'] ?? 9;
            $rb = $rank[$b['hiring_state'] ?? 'covered'] ?? 9;
            if ($ra !== $rb) { return $ra <=> $rb; }
            $appsA = (int) ($a['applications_total'] ?? 0);
            $appsB = (int) ($b['applications_total'] ?? 0);
            if ($appsA !== $appsB) { return $appsB <=> $appsA; }
            return strcasecmp((string) ($a['role_name'] ?? ''), (string) ($b['role_name'] ?? ''));
        });

        $summary = array(
            'open_roles' => 0,
            'total_openings' => 0,
            'applicants' => 0,
            'shortlisted' => 0,
            'interviews' => 0,
            'selected' => 0,
            'offers' => 0,
            'joining_soon' => 0,
            'hired' => 0,
            'available_vacancies' => 0,
        );
        foreach ($rows as $role) {
            $summary['open_roles'] += (int) ($role['active_jobs'] ?? 0) > 0 ? 1 : 0;
            $summary['total_openings'] += (int) ($role['openings'] ?? 0);
            $summary['applicants'] += (int) ($role['applications_total'] ?? 0);
            $summary['shortlisted'] += (int) ($role['shortlisted'] ?? 0);
            $summary['interviews'] += (int) ($role['interview'] ?? 0);
            $summary['selected'] += (int) ($role['selected'] ?? 0);
            $summary['offers'] += (int) ($role['offer'] ?? 0);
            $summary['joining_soon'] += max((int) ($role['joining'] ?? 0), (int) ($role['capacity_joining'] ?? 0));
            $summary['hired'] += (int) ($role['hired'] ?? 0);
            $summary['available_vacancies'] += (int) ($role['available_vacancy'] ?? 0);
        }

        return array(
            'summary' => $summary,
            'rows' => $rows,
            'generated_at' => $this->now(),
        );
    }

    protected function pipelineRoleFromCoverage(string $key, array $row): array
    {
        return array(
            'key' => $key,
            'branch_id' => \App\Services\HRMS\FactorOrganizationKey::id($row['branch_id'] ?? ''),
            'department_id' => (int) ($row['department_id'] ?? 0),
            'designation_id' => (int) ($row['designation_id'] ?? 0),
            'branch_name' => $this->valueOrFallback($row['branch_name'] ?? null, 'Company-wide'),
            'department_name' => $this->valueOrFallback($row['department_name'] ?? null, 'Not assigned'),
            'role_name' => $this->valueOrFallback($row['designation_name'] ?? null, 'Not assigned'),
            'employment_type' => $this->normalizeEmploymentType((string) ($row['employment_type'] ?? 'full_time')),
            'employment_type_label' => $this->labelEmploymentType((string) ($row['employment_type'] ?? 'full_time')),
            'approved_headcount' => (int) ($row['planned_headcount'] ?? 0),
            'current_employees' => (int) ($row['active_employees'] ?? 0),
            'capacity_joining' => (int) ($row['joining_soon'] ?? 0),
            'available_vacancy' => max(0, (int) ($row['unallocated_hiring_need'] ?? 0)),
            'pending_requests' => (int) ($row['pending_requests'] ?? 0),
            'active_jobs' => 0,
            'openings' => 0,
            'to_fill' => 0,
            'applications_total' => 0,
            'applied' => 0,
            'screening' => 0,
            'shortlisted' => 0,
            'interview' => 0,
            'selected' => 0,
            'offer' => 0,
            'joining' => 0,
            'hired' => 0,
            'job_ids' => array(),
            'job_titles' => array(),
            'job_codes' => array(),
        );
    }

    protected function emptyPipelineRole(string $key, array $job): array
    {
        return array(
            'key' => $key,
            'branch_id' => \App\Services\HRMS\FactorOrganizationKey::id($job['branch_id'] ?? ''),
            'department_id' => (int) ($job['department_id'] ?? 0),
            'designation_id' => (int) ($job['designation_id'] ?? 0),
            'branch_name' => $this->valueOrFallback($job['branch_name'] ?? null, 'Company-wide'),
            'department_name' => $this->valueOrFallback($job['department_name'] ?? null, 'Not assigned'),
            'role_name' => $this->valueOrFallback($job['designation_name'] ?? null, $job['job_title'] ?? 'Hiring role'),
            'employment_type' => $this->normalizeEmploymentType((string) ($job['employment_type'] ?? 'full_time')),
            'employment_type_label' => $this->labelEmploymentType((string) ($job['employment_type'] ?? 'full_time')),
            'approved_headcount' => 0,
            'current_employees' => 0,
            'capacity_joining' => 0,
            'available_vacancy' => 0,
            'pending_requests' => 0,
            'active_jobs' => 0,
            'openings' => 0,
            'to_fill' => 0,
            'applications_total' => 0,
            'applied' => 0,
            'screening' => 0,
            'shortlisted' => 0,
            'interview' => 0,
            'selected' => 0,
            'offer' => 0,
            'joining' => 0,
            'hired' => 0,
            'job_ids' => array(),
            'job_titles' => array(),
            'job_codes' => array(),
        );
    }

    public function getWorkforceContextForScope($brandId, array $scope, int $excludeRequestId = 0): array
    {
        $rawBranch = trim((string) ($scope['branch_id'] ?? ''));
        if ($rawBranch === '0' || preg_match('/^[0-9]+$/', $rawBranch)) {
            $rawBranch = '';
        }
        $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($rawBranch);
        $departmentId = (int) ($scope['department_id'] ?? 0);
        $designationId = (int) ($scope['designation_id'] ?? 0);
        $employmentType = $this->normalizeEmploymentType((string) ($scope['employment_type'] ?? 'full_time'));
        $key = $this->scopeKey($branchId, $departmentId, $designationId, $employmentType);

        $coverage = $this->getWorkforceCoverage($brandId);
        $row = null;
        foreach ($coverage['rows'] as $candidate) {
            $cKey = $this->scopeKey($candidate['branch_id'] ?? 0, $candidate['department_id'] ?? 0, $candidate['designation_id'] ?? 0, $candidate['employment_type'] ?? 'full_time');
            if ($cKey === $key) {
                $row = $candidate;
                break;
            }
        }

        if ($row === null) {
            $row = array(
                'planned_headcount' => 0,
                'minimum_headcount' => 0,
                'active_employees' => 0,
                'joining_soon' => 0,
                'remaining_recruiting' => 0,
                'pending_requests' => 0,
                'unallocated_hiring_need' => 0,
                'has_plan' => 0,
            );
        }

        if ($excludeRequestId > 0) {
            $pendingMap = $this->pendingRequestMap($brandId, $excludeRequestId);
            $row['pending_requests'] = (int) ($pendingMap[$key] ?? 0);
            $planned = (int) ($row['planned_headcount'] ?? 0);
            $row['unallocated_hiring_need'] = max(
                0,
                $planned
                - (int) ($row['active_employees'] ?? 0)
                - (int) ($row['joining_soon'] ?? 0)
                - (int) ($row['remaining_recruiting'] ?? 0)
            );
        }

        $requested = max(0, (int) ($scope['vacancies'] ?? 0));
        $available = (int) ($row['unallocated_hiring_need'] ?? 0);
        $withinPlan = $requested <= $available;
        $excess = max(0, $requested - $available);

        return array(
            'scope' => array(
                'branch_id' => $branchId,
                'department_id' => $departmentId,
                'designation_id' => $designationId,
                'employment_type' => $employmentType,
            ),
            'approved_plan' => (int) ($row['planned_headcount'] ?? 0),
            'planned_headcount' => (int) ($row['planned_headcount'] ?? 0),
            'minimum_headcount' => (int) ($row['minimum_headcount'] ?? 0),
            'active_employees' => (int) ($row['active_employees'] ?? 0),
            'joining_soon' => (int) ($row['joining_soon'] ?? 0),
            'already_hiring' => (int) ($row['remaining_recruiting'] ?? 0),
            'remaining_recruiting' => (int) ($row['remaining_recruiting'] ?? 0),
            'pending_requests' => (int) ($row['pending_requests'] ?? 0),
            'unallocated_hiring_need' => $available,
            'requested_vacancies' => $requested,
            'within_plan' => $withinPlan,
            'plan_status' => $withinPlan ? 'WITHIN_PLAN' : 'WORKFORCE_PLAN_EXCEPTION',
            'exception_vacancies' => $excess,
            'has_plan' => !empty($row['has_plan']),
            'formulas' => $this->formulaDocumentation(),
        );
    }

    public function getJobSeatBuckets(array $job, int $joinedFromOffers, int $joiningFromOffers): array
    {
        $openings = max(0, (int) ($job['openings'] ?? 0));
        $hiredCount = max(0, (int) ($job['hired_count'] ?? 0));
        $joinedSeats = max($hiredCount, max(0, $joinedFromOffers));
        $joinedSeats = min($joinedSeats, $openings);
        $joiningSeats = min(max(0, $joiningFromOffers), max(0, $openings - $joinedSeats));
        $recruitingSeats = max(0, $openings - $joinedSeats - $joiningSeats);

        return array(
            'openings' => $openings,
            'joined_or_hired_seats' => $joinedSeats,
            'confirmed_accepted_not_joined_seats' => $joiningSeats,
            'remaining_recruiting' => $recruitingSeats,
        );
    }

    public function formulaDocumentation(): array
    {
        return array(
            'planned_headcount' => 'Canonical Approved/Planned Workforce Headcount (required_headcount is legacy mirror).',
            'active_employees' => 'hrms_users employee + status=active in scope.',
            'joining_soon' => 'Per open/paused job: accepted offers not yet onboarding-completed, after allocating joined seats; never double-counted with recruiting.',
            'remaining_recruiting' => 'max(0, openings - joined_or_hired_seats - confirmed_accepted_not_joined_seats) for jobs status IN (draft,open,paused). Draft openings reserve capacity so create-from-capacity cannot oversubscribe.',
            'pending_requests' => 'Historical Hiring Request demand retained for audit reporting only; it no longer reserves active Recruitment capacity.',
            'unallocated_hiring_need' => 'max(0, planned - active - joining_soon - remaining_recruiting). Employee Master approved headcount is the only active authority.',
            'replacement_policy' => 'Replacement does not consume permanent planned headcount.',
            'temporary_internship_policy' => 'Temporary/internship do not consume permanent planned headcount.',
        );
    }

    public function applyPlanIncrease($brandId, int $actorUserId, array $payload): array
    {
        $departmentId = (int) ($payload['department_id'] ?? 0);
        $designationId = (int) ($payload['designation_id'] ?? 0);
        $employmentType = $this->normalizeEmploymentType((string) ($payload['employment_type'] ?? 'full_time'));
        $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($payload['branch_id'] ?? '');
        $newPlanned = max(0, (int) ($payload['planned_headcount'] ?? 0));
        $reason = trim((string) ($payload['reason'] ?? ''));

        if ($departmentId <= 0 || $designationId <= 0) {
            throw new \InvalidArgumentException('Department and designation are required for a plan increase.');
        }
        if ($reason === '') {
            throw new \InvalidArgumentException('A reason is required to apply a Workforce Plan increase.');
        }

        // Company-wide plans use NULL branch_id; never compare Factor branch strings with "= 0".
        $existing = $this->fetchOne(
            "SELECT * FROM hrms_headcount_plans
             WHERE brand_id = ? AND department_id = ? AND designation_id = ? AND employment_type = ?
               AND ((branch_id = ?) OR (branch_id IS NULL AND ? IS NULL))
             ORDER BY status = 'active' DESC, id DESC LIMIT 1",
            array(
                $brandId,
                $departmentId,
                $designationId,
                $employmentType,
                $branchId !== '' ? $branchId : null,
                $branchId !== '' ? $branchId : null,
            )
        );

        $before = (int) ($existing['planned_headcount'] ?? ($existing['required_headcount'] ?? 0));
        $data = array(
            'planned_headcount' => $newPlanned,
            'required_headcount' => $newPlanned,
            'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'updated_at' => $this->now(),
            'notes' => trim((string) (($existing['notes'] ?? '') . "\n[plan_increase] " . $reason)),
        );

        if (!empty($existing['id'])) {
            $this->updateRows('hrms_headcount_plans', $data, array('id' => (int) $existing['id'], 'brand_id' => $brandId));
            $id = (int) $existing['id'];
        } else {
            $id = $this->insertRow('hrms_headcount_plans', array_merge($data, array(
                'brand_id' => $brandId,
                'branch_id' => \App\Services\HRMS\FactorOrganizationKey::id($branchId) !== '' ? $branchId : null,
                'department_id' => $departmentId,
                'designation_id' => $designationId,
                'employment_type' => $employmentType,
                'minimum_headcount' => 0,
                'status' => 'active',
                'reason' => $reason,
                'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'created_at' => $this->now(),
            )));
        }

        return $this->fetchOne('SELECT * FROM hrms_headcount_plans WHERE id = ? AND brand_id = ? LIMIT 1', array($id, $brandId));
    }

    protected function buildRow(array $plan, int $active, int $joining, int $recruiting, int $pending, bool $hasPlan): array
    {
        $planned = (int) ($plan['planned_headcount'] ?? 0);
        if ($planned <= 0) {
            $planned = (int) ($plan['required_headcount'] ?? 0);
        }
        $minimum = (int) ($plan['minimum_headcount'] ?? 0);
        // Hiring Requests are retired from the active workflow. Historical request rows
        // remain reportable but must not reserve Employee Master approved capacity.
        $unallocated = max(0, $planned - $active - $joining - $recruiting);
        $overstaffed = max(0, $active - $planned);

        return array(
            'plan_id' => (int) ($plan['id'] ?? 0),
            'has_plan' => $hasPlan ? 1 : 0,
            'branch_id' => \App\Services\HRMS\FactorOrganizationKey::id($plan['branch_id'] ?? ''),
            'department_id' => (int) ($plan['department_id'] ?? 0),
            'designation_id' => (int) ($plan['designation_id'] ?? 0),
            'branch_name' => (string) ($plan['branch_name'] ?? 'Company-wide'),
            'department_name' => (string) ($plan['department_name'] ?? 'Not assigned'),
            'designation_name' => (string) ($plan['designation_name'] ?? 'Not assigned'),
            'employment_type' => $this->normalizeEmploymentType((string) ($plan['employment_type'] ?? 'full_time')),
            'employment_type_label' => $this->labelEmploymentType((string) ($plan['employment_type'] ?? 'full_time')),
            'required_headcount' => (int) ($plan['required_headcount'] ?? $planned),
            'minimum_headcount' => $minimum,
            'planned_headcount' => $planned,
            'active_employees' => $active,
            'joining_soon' => $joining,
            'remaining_recruiting' => $recruiting,
            'open_jobs' => $recruiting,
            'pending_requests' => $pending,
            'covered_headcount' => $active + $joining + $recruiting,
            'gap_after_pipeline' => $unallocated,
            'unallocated_hiring_need' => $unallocated,
            'overstaffed' => $overstaffed,
            'status' => $unallocated > 0 ? 'gap' : ($overstaffed > 0 && $planned > 0 ? 'overstaffed' : ($hasPlan ? 'covered' : 'unplanned')),
        );
    }

    protected function fetchActivePlans($brandId): array
    {
        if (!$this->tableExists('hrms_headcount_plans')) {
            return array();
        }
        return $this->fetchAll(
            "SELECT hp.*, b.branch_name, d.department_name, des.designation_name
             FROM hrms_headcount_plans hp
             LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id = hp.branch_id AND b.brand_id = hp.brand_id
             LEFT JOIN hrms_departments d ON d.id = hp.department_id AND d.brand_id = hp.brand_id
             LEFT JOIN hrms_designations des ON des.id = hp.designation_id AND des.brand_id = hp.brand_id
             WHERE hp.brand_id = ? AND hp.status = 'active'
             ORDER BY d.department_name ASC, des.designation_name ASC",
            array($brandId)
        );
    }

    protected function activeEmployeeMap($brandId): array
    {
        $rows = $this->fetchAll(
            "SELECT COALESCE(branch_id, 0) AS branch_id, COALESCE(department_id, 0) AS department_id,
                    COALESCE(designation_id, 0) AS designation_id, COALESCE(employment_type, 'full_time') AS employment_type,
                    COUNT(*) AS total
             FROM hrms_users
             WHERE brand_id = ? AND user_type = 'employee' AND status = 'active'
             GROUP BY COALESCE(branch_id, 0), COALESCE(department_id, 0), COALESCE(designation_id, 0), COALESCE(employment_type, 'full_time')",
            array($brandId)
        );
        return $this->rowsToMap($rows);
    }

    protected function jobCapacityByScope($brandId): array
    {
        if (!$this->tableExists('hrms_recruitment_jobs')) {
            return array();
        }

        $jobs = $this->fetchAll(
            "SELECT id, COALESCE(branch_id,'') AS branch_id, COALESCE(department_id,0) AS department_id,
                    COALESCE(designation_id,0) AS designation_id, COALESCE(employment_type,'full_time') AS employment_type,
                    openings, hired_count, status
             FROM hrms_recruitment_jobs
             WHERE brand_id = ? AND status IN ('draft','open','paused')",
            array($brandId)
        );

        $offerRows = array();
        if ($this->tableExists('hrms_recruitment_offers')) {
            $offerRows = $this->fetchAll(
                "SELECT o.job_id,
                        SUM(CASE WHEN o.offer_status = 'accepted'
                                  AND ob.id IS NOT NULL AND ob.onboarding_status = 'completed' THEN 1 ELSE 0 END) AS joined_from_offers,
                        SUM(CASE WHEN o.offer_status = 'accepted'
                                  AND (ob.id IS NULL OR ob.onboarding_status <> 'completed') THEN 1 ELSE 0 END) AS joining_from_offers
                 FROM hrms_recruitment_offers o
                 LEFT JOIN hrms_onboarding_records ob ON ob.offer_id = o.id AND ob.brand_id = o.brand_id
                 WHERE o.brand_id = ?
                 GROUP BY o.job_id",
                array($brandId)
            );
        }
        $offersByJob = array();
        foreach ($offerRows as $row) {
            $offersByJob[(int) $row['job_id']] = $row;
        }

        $map = array();
        foreach ($jobs as $job) {
            $jobId = (int) ($job['id'] ?? 0);
            $offer = isset($offersByJob[$jobId]) ? $offersByJob[$jobId] : array();
            $buckets = $this->getJobSeatBuckets($job, (int) ($offer['joined_from_offers'] ?? 0), (int) ($offer['joining_from_offers'] ?? 0));
            $key = $this->scopeKey($job['branch_id'], $job['department_id'], $job['designation_id'], $job['employment_type']);
            if (!isset($map[$key])) {
                $map[$key] = array('joining' => 0, 'recruiting' => 0, 'joined' => 0);
            }
            $map[$key]['joining'] += (int) $buckets['confirmed_accepted_not_joined_seats'];
            $map[$key]['recruiting'] += (int) $buckets['remaining_recruiting'];
            $map[$key]['joined'] += (int) $buckets['joined_or_hired_seats'];
        }

        return $map;
    }

    protected function pendingRequestMap($brandId, int $excludeRequestId = 0): array
    {
        if (!$this->tableExists('hrms_hiring_requests')) {
            return array();
        }

        $params = array($brandId);
        $excludeSql = '';
        if ($excludeRequestId > 0) {
            $excludeSql = ' AND hr.id <> ?';
            $params[] = $excludeRequestId;
        }

        $rows = $this->fetchAll(
            "SELECT COALESCE(hr.branch_id,0) AS branch_id, COALESCE(hr.department_id,0) AS department_id,
                    COALESCE(hr.designation_id,0) AS designation_id, COALESCE(hr.employment_type,'full_time') AS employment_type,
                    SUM(hr.vacancies) AS total
             FROM hrms_hiring_requests hr
             WHERE hr.brand_id = ?
               AND hr.hiring_type = 'new_position'
               AND hr.status IN ('submitted','under_review','approved')
               AND hr.status <> 'converted_to_job'
               AND NOT EXISTS (
                    SELECT 1 FROM hrms_recruitment_jobs j
                    WHERE j.brand_id = hr.brand_id AND j.hiring_request_id = hr.id
               )
               {$excludeSql}
             GROUP BY COALESCE(hr.branch_id,0), COALESCE(hr.department_id,0), COALESCE(hr.designation_id,0), COALESCE(hr.employment_type,'full_time')",
            $params
        );

        return $this->rowsToMap($rows);
    }

    protected function rowsToMap(array $rows): array
    {
        $map = array();
        foreach ($rows as $row) {
            $key = $this->scopeKey($row['branch_id'] ?? 0, $row['department_id'] ?? 0, $row['designation_id'] ?? 0, $row['employment_type'] ?? 'full_time');
            $map[$key] = (int) ($row['total'] ?? 0);
        }
        return $map;
    }

    protected function syntheticPlan($brandId, $branchId, int $departmentId, int $designationId, string $employmentType): array
    {
        $branch = \App\Services\HRMS\FactorOrganizationKey::id($branchId) !== '' ? $this->fetchOne('SELECT branch_name FROM ' . \App\Services\HRMS\Authorization\FactorSchema::name() . '.branches WHERE id = ? AND brand_id = ? LIMIT 1', array($branchId, $brandId)) : array();
        $department = $departmentId > 0 ? $this->fetchOne('SELECT department_name FROM hrms_departments WHERE id = ? AND brand_id = ? LIMIT 1', array($departmentId, $brandId)) : array();
        $designation = $designationId > 0 ? $this->fetchOne('SELECT designation_name FROM hrms_designations WHERE id = ? AND brand_id = ? LIMIT 1', array($designationId, $brandId)) : array();

        return array(
            'id' => 0,
            'branch_id' => $branchId,
            'department_id' => $departmentId,
            'designation_id' => $designationId,
            'branch_name' => $this->valueOrFallback($branch['branch_name'] ?? null, 'Company-wide'),
            'department_name' => $this->valueOrFallback($department['department_name'] ?? null, 'Not assigned'),
            'designation_name' => $this->valueOrFallback($designation['designation_name'] ?? null, 'Not assigned'),
            'employment_type' => $this->normalizeEmploymentType($employmentType),
            'required_headcount' => 0,
            'minimum_headcount' => 0,
            'planned_headcount' => 0,
            'status' => 'unplanned',
        );
    }

    protected function normalizeEmploymentType(string $value): string
    {
        $value = strtolower(trim($value));
        $allowed = array('full_time', 'part_time', 'contract', 'intern', 'consultant');
        return in_array($value, $allowed, true) ? $value : 'full_time';
    }

    protected function labelEmploymentType(string $value): string
    {
        $map = array(
            'full_time' => 'Full Time',
            'part_time' => 'Part Time',
            'contract' => 'Contract',
            'intern' => 'Intern',
            'consultant' => 'Consultant',
        );
        $value = $this->normalizeEmploymentType($value);
        return isset($map[$value]) ? $map[$value] : $value;
    }

    protected function tableExists(string $table): bool
    {
        $row = $this->fetchOne(
            'SELECT 1 AS ok FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1',
            array($table)
        );
        return !empty($row);
    }
}
