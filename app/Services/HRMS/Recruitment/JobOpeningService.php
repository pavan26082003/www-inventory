<?php

namespace App\Services\HRMS\Recruitment;

use App\Models\HRMS\Recruitment\RecruitmentBaseModel;

/**
 * JobOpeningService
 *
 * Authority for `hrms_recruitment_jobs` creation and controlled updates.
 *
 * - convertFromRequest(): the ONLY way a hiring request becomes a job opening.
 *   Idempotent 1:1 — a request can never produce more than one job.
 * - createUnplanned(): jobs opened outside a hiring request, always flagged
 *   is_unplanned=1 with a mandatory unplanned_reason.
 * - updateJobControlled(): gate for material vs non-material job edits.
 * - changeStatusControlled(): controlled Draft/Open/Paused/Closed/Cancelled lifecycle.
 * - getJobCapacitySummary(): read-only seat accounting for a single job, reusing
 *   WorkforcePlanningService::getJobSeatBuckets().
 *
 * This service intentionally does NOT touch offer acceptance / offer status APIs.
 *
 * Extends RecruitmentBaseModel to reuse Recruitment-scoped data-access helpers
 * (fetchOne/fetchAll/insertRow/updateRows/now/createTimeline/nullIfEmpty/valueOrFallback)
 * inherited from HRMSBaseModel, plus the public getJobById()/getHiringRequestById()/
 * createTimeline(). A few historical mixed-model helpers we need (pickValue, positiveIntOrNull,
 * dateOrNull, decimalOrNull, requireJob, requireHiringRequest) are declared `private`
 * on the retired mixed model, so they are duplicated here as protected methods rather than calling
 * the private parent versions (which PHP would not allow from a child class scope).
 *
 * PHP 7.4 compatible: no union types, no named arguments, no typed properties beyond
 * what the HRMS base layer already uses.
 */
class JobOpeningService extends RecruitmentBaseModel
{
    const EMPLOYMENT_TYPES = array('full_time', 'part_time', 'contract', 'intern', 'consultant');
    const MATERIAL_FIELDS = array(
        'openings', 'department_id', 'designation_id', 'branch_id', 'employment_type',
        'min_experience_years', 'max_experience_years', 'min_salary', 'max_salary',
    );

    /** @var WorkforcePlanningService|null */
    protected $workforcePlanningService;

    // -----------------------------------------------------------------
    // Creation
    // -----------------------------------------------------------------

    /**
     * Historical compatibility: return an already-converted job for a hiring request.
     * New conversions are retired — use createFromApprovedCapacity instead.
     */
    public function convertFromRequest($brandId, int $requestId, int $actorUserId, array $payload = array()): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $requestId <= 0) {
            throw new \InvalidArgumentException('Invalid hiring request conversion context.');
        }

        $existingJob = $this->fetchOne(
            'SELECT * FROM hrms_recruitment_jobs WHERE brand_id = ? AND hiring_request_id = ? ORDER BY id ASC LIMIT 1',
            array($brandId, $requestId)
        );
        if (!empty($existingJob)) {
            return $this->requireJob($brandId, (int) $existingJob['id']);
        }

        throw new \InvalidArgumentException(
            'Converting Hiring Requests into jobs is retired. Open jobs from approved Employee Master capacity instead. Historical request records remain available for audit.'
        );
    }

    /**
     * Create a job directly from already-approved Employee Master capacity.
     *
     * This path is intentionally different from createUnplanned(): it never creates
     * headcount and never records an exception. It only consumes capacity that is
     * already available in the canonical headcount plan after current employees,
     * accepted joiners, active recruiting seats, and pending hiring requests have
     * been accounted for by WorkforcePlanningService.
     */
    public function createFromApprovedCapacity($brandId, int $actorUserId, array $payload): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $actorUserId <= 0) {
            throw new \InvalidArgumentException('Invalid HRMS login context.');
        }

        $branchId = $this->normalizeOptionalFactorBranch($payload['branch_id'] ?? null);
        $departmentId = $this->positiveIntOrNull($payload['department_id'] ?? null);
        $designationId = $this->positiveIntOrNull($payload['designation_id'] ?? null);
        $employmentType = $this->pickValue($payload['employment_type'] ?? 'full_time', self::EMPLOYMENT_TYPES, 'full_time');
        $openings = max(1, (int) ($payload['openings'] ?? 1));
        $status = $this->pickValue($payload['status'] ?? 'draft', array('draft', 'open'), 'draft');
        $targetHireDate = $this->futureDateOrNull($payload['target_hire_date'] ?? null);

        if ($departmentId === null || $designationId === null) {
            throw new \InvalidArgumentException('Department and designation are required to open a job from approved capacity.');
        }

        $this->db->begin_transaction();
        try {
            // Serialize direct-opening attempts against the same approved capacity
            // row so two HR users cannot consume the same vacancy concurrently.
            $lockedPlan = $this->fetchOne(
                "SELECT id, planned_headcount, required_headcount, branch_id
                 FROM hrms_headcount_plans
                 WHERE brand_id = ? AND department_id = ? AND designation_id = ? AND employment_type = ?
                   AND status = 'active'
                   AND ((branch_id = ?) OR (branch_id IS NULL AND ? IS NULL))
                 ORDER BY id DESC LIMIT 1 FOR UPDATE",
                array(
                    $brandId,
                    $departmentId,
                    $designationId,
                    $employmentType,
                    $branchId,
                    $branchId,
                )
            );

            if (empty($lockedPlan)) {
                throw new \InvalidArgumentException(
                    'No approved hiring capacity is currently available for this designation'
                    . ($branchId !== null ? ' and branch' : '')
                    . '. Update the approved headcount in Employee Master before opening additional positions.'
                );
            }

            $context = $this->workforcePlanningService()->getWorkforceContextForScope($brandId, array(
                'branch_id' => $branchId !== null ? $branchId : '',
                'department_id' => $departmentId,
                'designation_id' => $designationId,
                'employment_type' => $employmentType,
                'vacancies' => $openings,
            ));
            // Hiring Request demand no longer reserves capacity in the active workflow.
            $available = $this->availableCapacityIgnoringPendingRequests($context);

            if (empty($context['has_plan']) || $openings > $available) {
                throw new \InvalidArgumentException(
                    'Requested openings exceed available approved capacity for this designation.'
                    . ' Currently available: ' . max(0, $available) . '.'
                    . ' Update the approved headcount in Employee Master before opening additional positions.'
                );
            }

            $designation = $this->fetchOne(
                'SELECT designation_name FROM hrms_designations WHERE brand_id = ? AND id = ? LIMIT 1',
                array($brandId, $designationId)
            );
            $jobTitle = $this->valueOrFallback(
                $payload['job_title'] ?? '',
                (string) ($designation['designation_name'] ?? 'Job Opening')
            );

            $candidateJob = array(
                'job_title' => $jobTitle,
                'openings' => $openings,
                'branch_id' => $branchId,
                'department_id' => $departmentId,
                'designation_id' => $designationId,
                'min_experience_years' => $this->decimalOrNull($payload['min_experience_years'] ?? null),
                'max_experience_years' => $this->decimalOrNull($payload['max_experience_years'] ?? null),
                'min_salary' => $this->decimalOrNull($payload['min_salary'] ?? null),
                'max_salary' => $this->decimalOrNull($payload['max_salary'] ?? null),
            );
            $this->validateJobDefinition($brandId, $candidateJob, $status === 'open');

            $now = $this->now();
            $jobId = $this->insertRow('hrms_recruitment_jobs', array(
                'brand_id' => $brandId,
                'hiring_request_id' => null,
                'branch_id' => $branchId,
                'department_id' => $departmentId,
                'designation_id' => $designationId,
                'job_title' => $jobTitle,
                'job_code' => null,
                'openings' => $openings,
                'hired_count' => 0,
                'employment_type' => $employmentType,
                'min_experience_years' => $candidateJob['min_experience_years'],
                'max_experience_years' => $candidateJob['max_experience_years'],
                'min_salary' => $candidateJob['min_salary'],
                'max_salary' => $candidateJob['max_salary'],
                'job_description' => $this->nullIfEmpty($payload['job_description'] ?? ''),
                'requirements' => $this->nullIfEmpty($payload['requirements'] ?? ''),
                'is_public' => 0,
                'status' => $status,
                'created_by_user_id' => $actorUserId,
                'approved_by_user_id' => $actorUserId,
                'approved_at' => $now,
                'hiring_manager_user_id' => $this->positiveIntOrNull($payload['hiring_manager_user_id'] ?? null),
                'recruiter_user_id' => $this->positiveIntOrNull($payload['recruiter_user_id'] ?? null),
                'target_hire_date' => $targetHireDate,
                'is_unplanned' => 0,
                'unplanned_reason' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ));

            if ($jobId <= 0) {
                throw new \RuntimeException('Unable to create job opening from approved capacity.');
            }

            $this->updateRows('hrms_recruitment_jobs', array(
                'job_code' => 'JOB' . str_pad((string) $jobId, 5, '0', STR_PAD_LEFT),
                'updated_at' => $now,
            ), array('id' => $jobId, 'brand_id' => $brandId));

            $this->createTimeline(
                $brandId,
                'job',
                $jobId,
                'create_from_capacity',
                'Job opening created from approved capacity',
                'Opened ' . $openings . ' approved ' . ($openings === 1 ? 'vacancy' : 'vacancies') . ' without increasing headcount.',
                $actorUserId
            );

            $this->db->commit();
            return $this->requireJob($brandId, $jobId);
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /**
     * Unplanned / exception job creation is retired from the active Recruitment workflow.
     * Employee Master approved capacity is the only authority for new openings.
     */
    public function createUnplanned($brandId, int $actorUserId, array $payload): array
    {
        throw new \InvalidArgumentException(
            'Unplanned job creation is retired. Open jobs only from approved Employee Master capacity, or update approved headcount in Employee Master first.'
        );
    }

    /**
     * Controlled update. Increasing openings (or moving an open/paused job onto a new
     * scope) must re-check available Employee Master capacity before commit.
     */
    public function updateJobControlled($brandId, int $jobId, int $actorUserId, array $payload): array
    {
        $job = $this->requireJob($brandId, $jobId);
        $status = (string) ($job['status'] ?? 'draft');

        $data = array();
        $materialTouched = array();

        foreach (self::MATERIAL_FIELDS as $field) {
            if (!array_key_exists($field, $payload)) {
                continue;
            }

            $newValue = $this->normalizeJobField($field, $payload[$field]);
            $currentValue = $this->normalizeJobField($field, $job[$field] ?? null);

            if ($newValue !== $currentValue) {
                $materialTouched[$field] = $newValue;
            }
        }

        if (array_key_exists('job_description', $payload)) {
            $data['job_description'] = $this->nullIfEmpty($payload['job_description']);
        }
        if (array_key_exists('requirements', $payload)) {
            $data['requirements'] = $this->nullIfEmpty($payload['requirements']);
        }
        if (array_key_exists('job_title', $payload)) {
            $data['job_title'] = $this->valueOrFallback($payload['job_title'], (string) ($job['job_title'] ?? ''));
        }
        if (array_key_exists('recruiter_user_id', $payload)) {
            $data['recruiter_user_id'] = $this->positiveIntOrNull($payload['recruiter_user_id']);
        }
        if (array_key_exists('hiring_manager_user_id', $payload)) {
            $data['hiring_manager_user_id'] = $this->positiveIntOrNull($payload['hiring_manager_user_id']);
        }
        if (array_key_exists('target_hire_date', $payload)) {
            $data['target_hire_date'] = $this->futureDateOrNull($payload['target_hire_date']);
        }

        if (!empty($materialTouched)) {
            if (in_array($status, array('open', 'paused'), true)) {
                $overrideReason = $this->nullIfEmpty($payload['material_override_reason'] ?? '');

                $data = array_merge($data, $materialTouched);

                if ($overrideReason !== null) {
                    $data['material_change_note'] = $overrideReason;
                } else {
                    $data['status'] = 'draft';
                    $data['material_change_note'] = $this->valueOrFallback(
                        (string) ($payload['material_change_note'] ?? ''),
                        'Material change to an open/paused job - returned to draft for re-review.'
                    );
                }
            } else {
                $data = array_merge($data, $materialTouched);
            }
        }

        if (empty($data)) {
            return $job;
        }

        $scopeFields = array('branch_id', 'department_id', 'designation_id', 'employment_type');
        if (!empty(array_intersect(array_keys($materialTouched), $scopeFields))) {
            $applicationCount = $this->fetchOne(
                'SELECT COUNT(*) AS total FROM hrms_recruitment_applications WHERE brand_id=? AND job_id=?',
                array($brandId, $jobId)
            );
            if ((int) ($applicationCount['total'] ?? 0) > 0) {
                throw new \InvalidArgumentException(
                    'Branch, department, designation, or employment type cannot be changed after candidates have applied. Close this job when appropriate and open a new job for the new organizational scope.'
                );
            }
        }

        if (array_key_exists('openings', $materialTouched)) {
            $seatSummary = $this->getJobCapacitySummary($brandId, $jobId);
            $committedSeats = (int) ($seatSummary['joined_or_hired_seats'] ?? 0)
                + (int) ($seatSummary['confirmed_accepted_not_joined_seats'] ?? 0);
            if ((int) $materialTouched['openings'] < $committedSeats) {
                throw new \InvalidArgumentException(
                    'Openings cannot be reduced below already hired or accepted candidates. Current committed seats: ' . $committedSeats . '.'
                );
            }
        }

        $prospective = array_merge($job, $data);
        $this->validateJobDefinition($brandId, $prospective, (string) ($prospective['status'] ?? $status) === 'open');

        $this->db->begin_transaction();
        try {
            $effectiveStatus = (string) ($prospective['status'] ?? $status);
            if (in_array($effectiveStatus, array('open', 'paused'), true)) {
                $this->assertCapacityForProspectiveJob($brandId, $job, $prospective);
            }

            $data['updated_at'] = $this->now();

            $ok = $this->updateRows('hrms_recruitment_jobs', $data, array('id' => $jobId, 'brand_id' => $brandId));
            if (!$ok) {
                throw new \RuntimeException('Unable to update job opening.');
            }

            $this->createTimeline(
                $brandId,
                'job',
                $jobId,
                'update',
                !empty($materialTouched) ? 'Job opening updated (material change)' : 'Job opening updated',
                !empty($materialTouched) ? ('Material fields changed: ' . implode(', ', array_keys($materialTouched))) : 'Non-material fields updated.',
                $actorUserId
            );

            $this->db->commit();
            return $this->requireJob($brandId, $jobId);
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /**
     * Controlled job status lifecycle with capacity re-check when (re)opening.
     */
    public function changeStatusControlled($brandId, int $jobId, int $actorUserId, string $targetStatus, array $payload = array()): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $jobId <= 0 || $actorUserId <= 0) {
            throw new \InvalidArgumentException('Invalid job status context.');
        }

        $job = $this->requireJob($brandId, $jobId);
        $current = (string) ($job['status'] ?? 'draft');
        $target = $this->pickValue($targetStatus, array('draft', 'open', 'paused', 'closed', 'cancelled'), '');

        if ($target === '') {
            throw new \InvalidArgumentException('A valid target job status is required.');
        }
        if ($target === $current) {
            return $job;
        }

        $allowed = array(
            'draft' => array('open', 'cancelled'),
            'open' => array('paused', 'closed', 'cancelled'),
            'paused' => array('open', 'closed', 'cancelled'),
            'closed' => array('open'),
            'cancelled' => array(),
        );

        if (!isset($allowed[$current]) || !in_array($target, $allowed[$current], true)) {
            throw new \InvalidArgumentException('Job status cannot move from ' . $current . ' to ' . $target . '.');
        }

        $reason = $this->nullIfEmpty($payload['reason'] ?? ($payload['status_reason'] ?? ''));
        $requiresReason = $target === 'closed' || $target === 'cancelled' || ($current === 'closed' && $target === 'open');
        if ($requiresReason && $reason === null) {
            throw new \InvalidArgumentException('A reason is required for this job status change.');
        }
        if ($target === 'open') {
            $this->validateJobDefinition($brandId, $job, true);
        }
        if (in_array($target, array('closed', 'cancelled'), true)) {
            $seatCounts = $this->offerSeatCountsForJob($brandId, $jobId);
            if ((int) ($seatCounts['joining_from_offers'] ?? 0) > 0) {
                throw new \InvalidArgumentException(
                    'This job still has accepted candidates awaiting Employee Master conversion. Keep the job Open or Paused until onboarding is completed.'
                );
            }
        }

        $this->db->begin_transaction();
        try {
            if ($target === 'open' && !in_array($current, array('open', 'paused'), true)) {
                // Reopening / first open: this job is not currently in recruiting seats.
                $this->assertCapacityForProspectiveJob($brandId, $job, $job, true);
            } elseif ($target === 'open' && $current === 'paused') {
                // Paused seats already count as recruiting; no additional capacity needed.
            }

            $now = $this->now();
            $data = array(
                'status' => $target,
                'updated_at' => $now,
            );
            if ($reason !== null) {
                $data['material_change_note'] = $reason;
            }

            $ok = $this->updateRows('hrms_recruitment_jobs', $data, array('id' => $jobId, 'brand_id' => $brandId));
            if (!$ok) {
                throw new \RuntimeException('Unable to update job status.');
            }

            $title = 'Job status changed: ' . ucwords(str_replace('_', ' ', $target));
            $description = 'Status changed from ' . $current . ' to ' . $target . '.';
            if ($reason !== null) {
                $description .= ' Reason: ' . $reason;
            }
            $this->createTimeline($brandId, 'job', $jobId, 'status_' . $target, $title, $description, $actorUserId);

            $this->db->commit();
            return $this->requireJob($brandId, $jobId);
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /**
     * Lock plan row and ensure requested additional openings fit available capacity.
     *
     * @param bool $treatAsNewDemand When true, count full prospective openings (reopen/draft→open).
     *                               When false, only the delta above currently counted recruiting seats.
     */
    protected function assertCapacityForProspectiveJob($brandId, array $currentJob, array $prospectiveJob, bool $treatAsNewDemand = false): void
    {
        $branchId = $this->normalizeOptionalFactorBranch($prospectiveJob['branch_id'] ?? null);
        $departmentId = $this->positiveIntOrNull($prospectiveJob['department_id'] ?? null);
        $designationId = $this->positiveIntOrNull($prospectiveJob['designation_id'] ?? null);
        $employmentType = $this->pickValue($prospectiveJob['employment_type'] ?? 'full_time', self::EMPLOYMENT_TYPES, 'full_time');
        $newOpenings = max(0, (int) ($prospectiveJob['openings'] ?? 0));

        if ($departmentId === null || $designationId === null || $newOpenings <= 0) {
            throw new \InvalidArgumentException('Department, designation, and openings are required to consume hiring capacity.');
        }

        $lockedPlan = $this->fetchOne(
            "SELECT id, planned_headcount, required_headcount
             FROM hrms_headcount_plans
             WHERE brand_id = ? AND department_id = ? AND designation_id = ? AND employment_type = ?
               AND status = 'active'
               AND ((branch_id = ?) OR (branch_id IS NULL AND ? IS NULL))
             ORDER BY id DESC LIMIT 1 FOR UPDATE",
            array(
                $brandId,
                $departmentId,
                $designationId,
                $employmentType,
                $branchId,
                $branchId,
            )
        );
        if (empty($lockedPlan)) {
            throw new \InvalidArgumentException(
                'No approved hiring capacity is currently available for this designation. Update the approved headcount in Employee Master before opening additional positions.'
            );
        }

        $context = $this->workforcePlanningService()->getWorkforceContextForScope($brandId, array(
            'branch_id' => $branchId !== null ? $branchId : '',
            'department_id' => $departmentId,
            'designation_id' => $designationId,
            'employment_type' => $employmentType,
            'vacancies' => 0,
        ));
        $available = $this->availableCapacityIgnoringPendingRequests($context);

        $currentStatus = (string) ($currentJob['status'] ?? 'draft');
        $currentOpenings = max(0, (int) ($currentJob['openings'] ?? 0));
        $alreadyCounted = 0;
        // Draft openings now reserve capacity too — credit current seats for draft/open/paused.
        if (!$treatAsNewDemand && in_array($currentStatus, array('open', 'paused', 'draft'), true)) {
            // Current job seats already reduce available capacity; only the increase needs room.
            $scopeChanged = ((\App\Services\HRMS\Authorization\FactorBranchId::normalize($currentJob['branch_id'] ?? '') ?: null) !== $branchId)
                || ((int) ($currentJob['department_id'] ?? 0) !== (int) $departmentId)
                || ((int) ($currentJob['designation_id'] ?? 0) !== (int) $designationId)
                || (strtolower((string) ($currentJob['employment_type'] ?? 'full_time')) !== $employmentType);
            if ($scopeChanged) {
                // Moving scope: release old seats automatically via coverage recalc, demand full new openings.
                $alreadyCounted = 0;
                $needed = $newOpenings;
            } else {
                $alreadyCounted = $currentOpenings;
                $needed = max(0, $newOpenings - $alreadyCounted);
            }
        } else {
            $needed = $newOpenings;
        }

        if ($needed > $available) {
            throw new \InvalidArgumentException(
                'Requested openings exceed available approved capacity for this designation.'
                . ' Currently available: ' . max(0, $available) . '.'
                . ' Update the approved headcount in Employee Master before opening additional positions.'
            );
        }
    }

    protected function availableCapacityIgnoringPendingRequests(array $context): int
    {
        $planned = (int) ($context['planned_headcount'] ?? $context['approved_plan'] ?? 0);
        $active = (int) ($context['active_employees'] ?? 0);
        $joining = (int) ($context['joining_soon'] ?? 0);
        $recruiting = (int) ($context['remaining_recruiting'] ?? $context['already_hiring'] ?? 0);
        // Pending Hiring Requests no longer reserve active capacity.
        return max(0, $planned - $active - $joining - $recruiting);
    }

    protected function normalizeJobField(string $field, $value)
    {
        if ($field === 'employment_type') {
            return $this->pickValue($value, self::EMPLOYMENT_TYPES, 'full_time');
        }

        if ($field === 'openings') {
            $openings = (int) $value;
            if ($openings <= 0) {
                throw new \InvalidArgumentException('Job openings must be at least 1.');
            }
            return $openings;
        }

        if (in_array($field, array('min_experience_years', 'max_experience_years', 'min_salary', 'max_salary'), true)) {
            if ($value !== null && $value !== '' && !is_numeric($value)) {
                throw new \InvalidArgumentException('Experience and salary values must be numeric.');
            }
            return $this->decimalOrNull($value);
        }

        if ($field === 'branch_id') {
            return $this->normalizeOptionalFactorBranch($value);
        }

        // department_id / designation_id
        return $this->positiveIntOrNull($value);
    }

    /**
     * Accept Factor BH… branch ids. Empty = company-wide.
     * Reject numeric 0 / all-digit values that empty() would silently treat as company-wide.
     */
    protected function normalizeOptionalFactorBranch($value): ?string
    {
        if ($value === null) {
            return null;
        }
        $raw = trim((string) $value);
        if ($raw === '') {
            return null;
        }
        // PHP empty('0') is true — never collapse that to company-wide.
        if ($raw === '0' || preg_match('/^[0-9]+$/', $raw)) {
            throw new \InvalidArgumentException(
                'Invalid Factor branch selected for the job opening. Use a BH… branch id, or leave branch blank for company-wide capacity.'
            );
        }
        $normalized = \App\Services\HRMS\Authorization\FactorBranchId::normalize($raw);
        if ($normalized === '') {
            throw new \InvalidArgumentException('Invalid Factor branch selected for the job opening.');
        }
        return $normalized;
    }

    protected function futureDateOrNull($value): ?string
    {
        $date = $this->dateOrNull($value);
        if ($date === null) {
            return null;
        }
        if ($date < date('Y-m-d')) {
            throw new \InvalidArgumentException('Target hire date must be today or a future date.');
        }
        return $date;
    }

    protected function validateJobDefinition($brandId, array $job, bool $opening): void
    {
        $title = trim((string) ($job['job_title'] ?? ''));
        if ($opening && $title === '') {
            throw new \InvalidArgumentException('Add a job title before opening the job.');
        }
        if ((int) ($job['openings'] ?? 0) <= 0) {
            throw new \InvalidArgumentException('Job openings must be at least 1.');
        }

        foreach (array('min_experience_years', 'max_experience_years', 'min_salary', 'max_salary') as $field) {
            if (isset($job[$field]) && $job[$field] !== '' && (float) $job[$field] < 0) {
                throw new \InvalidArgumentException('Experience and salary values cannot be negative.');
            }
        }
        if ($this->rangeIsReversed($job, 'min_experience_years', 'max_experience_years')) {
            throw new \InvalidArgumentException('Maximum experience cannot be lower than minimum experience.');
        }
        if ($this->rangeIsReversed($job, 'min_salary', 'max_salary')) {
            throw new \InvalidArgumentException('Maximum salary cannot be lower than minimum salary.');
        }

        $branchId = $this->normalizeOptionalFactorBranch($job['branch_id'] ?? null);
        $departmentId = $this->positiveIntOrNull($job['department_id'] ?? null);
        $designationId = $this->positiveIntOrNull($job['designation_id'] ?? null);
        if ($branchId !== null && empty($this->fetchOne('SELECT id FROM ' . \App\Services\HRMS\Authorization\FactorSchema::name() . '.branches WHERE id = ? AND brand_id = ? LIMIT 1', array($branchId, $brandId)))) {
            throw new \InvalidArgumentException('Selected branch does not belong to the current company.');
        }
        $department = $departmentId !== null
            ? $this->fetchOne('SELECT id, branch_id FROM hrms_departments WHERE id = ? AND brand_id = ? LIMIT 1', array($departmentId, $brandId))
            : array();
        if ($departmentId !== null && empty($department)) {
            throw new \InvalidArgumentException('Selected department does not belong to the current company.');
        }
        if ($branchId !== null && !empty($department['branch_id']) && \App\Services\HRMS\Authorization\FactorBranchId::normalize($department['branch_id']) !== \App\Services\HRMS\Authorization\FactorBranchId::normalize($branchId)) {
            throw new \InvalidArgumentException('Selected department does not belong to the selected branch.');
        }
        $designation = $designationId !== null
            ? $this->fetchOne('SELECT id, department_id FROM hrms_designations WHERE id = ? AND brand_id = ? LIMIT 1', array($designationId, $brandId))
            : array();
        if ($designationId !== null && empty($designation)) {
            throw new \InvalidArgumentException('Selected designation does not belong to the current company.');
        }
        if ($departmentId !== null && !empty($designation['department_id']) && (int) $designation['department_id'] !== $departmentId) {
            throw new \InvalidArgumentException('Selected designation does not belong to the selected department.');
        }
    }

    protected function rangeIsReversed(array $job, string $minimumField, string $maximumField): bool
    {
        if (!isset($job[$minimumField]) || $job[$minimumField] === '' || !isset($job[$maximumField]) || $job[$maximumField] === '') {
            return false;
        }
        return (float) $job[$maximumField] < (float) $job[$minimumField];
    }

    // -----------------------------------------------------------------
    // Capacity summary
    // -----------------------------------------------------------------

    /**
     * Read-only seat accounting for one job: joined/hired seats, confirmed-accepted
     * seats, and remaining recruiting seats. Reuses
     * WorkforcePlanningService::getJobSeatBuckets(); only the offer/onboarding
     * lookup for a single job_id is duplicated here (WorkforcePlanningService only
     * exposes that aggregated across a whole brand).
     */
    public function getJobCapacitySummary($brandId, int $jobId): array
    {
        $job = $this->requireJob($brandId, $jobId);
        $offerCounts = $this->offerSeatCountsForJob($brandId, $jobId);

        $buckets = $this->workforcePlanningService()->getJobSeatBuckets(
            $job,
            (int) ($offerCounts['joined_from_offers'] ?? 0),
            (int) ($offerCounts['joining_from_offers'] ?? 0)
        );

        return array_merge($buckets, array(
            'job_id' => $jobId,
            'job_title' => (string) ($job['job_title'] ?? ''),
            'status' => (string) ($job['status'] ?? ''),
            'hired_count' => (int) ($job['hired_count'] ?? 0),
        ));
    }

    protected function offerSeatCountsForJob($brandId, int $jobId): array
    {
        if (!$this->tableExists('hrms_recruitment_offers')) {
            return array('joined_from_offers' => 0, 'joining_from_offers' => 0);
        }

        $row = $this->fetchOne(
            "SELECT
                    SUM(CASE WHEN o.offer_status = 'accepted'
                              AND ob.id IS NOT NULL AND ob.onboarding_status = 'completed' THEN 1 ELSE 0 END) AS joined_from_offers,
                    SUM(CASE WHEN o.offer_status = 'accepted'
                              AND (ob.id IS NULL OR ob.onboarding_status <> 'completed') THEN 1 ELSE 0 END) AS joining_from_offers
             FROM hrms_recruitment_offers o
             LEFT JOIN hrms_onboarding_records ob ON ob.offer_id = o.id AND ob.brand_id = o.brand_id
             WHERE o.brand_id = ? AND o.job_id = ?",
            array($brandId, $jobId)
        );

        return array(
            'joined_from_offers' => (int) ($row['joined_from_offers'] ?? 0),
            'joining_from_offers' => (int) ($row['joining_from_offers'] ?? 0),
        );
    }

    protected function workforcePlanningService(): WorkforcePlanningService
    {
        if ($this->workforcePlanningService === null) {
            $this->workforcePlanningService = new WorkforcePlanningService();
        }

        return $this->workforcePlanningService;
    }

    protected function tableExists(string $table): bool
    {
        $row = $this->fetchOne(
            'SELECT 1 AS ok FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1',
            array($table)
        );

        return !empty($row);
    }

    // -----------------------------------------------------------------
    // Duplicated minimal helpers (the retired mixed model declared these `private`, so a
    // child class cannot call the parent implementation directly).
    // -----------------------------------------------------------------

    protected function requireJob($brandId, int $jobId): array
    {
        $job = $this->getJobById($brandId, $jobId);
        if (empty($job)) {
            throw new \InvalidArgumentException('Job opening was not found.');
        }

        return $job;
    }

    protected function requireHiringRequest($brandId, int $requestId): array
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

    protected function positiveIntOrNull($value): ?int
    {
        $value = (int) $value;

        return $value > 0 ? $value : null;
    }

    protected function dateOrNull($value): ?string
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

    protected function decimalOrNull($value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return is_numeric($value) ? (float) $value : null;
    }
}
