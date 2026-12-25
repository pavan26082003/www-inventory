<?php

namespace App\Services\HRMS\Recruitment;

use App\Models\HRMS\Recruitment\RecruitmentBaseModel;

/**
 * HiringRequestWorkflowService
 *
 * Centralized state machine for `hrms_hiring_requests`. This service is the single
 * source of truth for every status transition on a hiring request. Controllers /
 * legacy model wrappers should call into this service instead of mutating
 * `hrms_hiring_requests` directly.
 *
 * State machine:
 *   draft       --submit-->        submitted
 *   submitted   --start_review-->  under_review
 *   under_review --return-->       draft        (Returned for Changes; history preserved)
 *   under_review --reject-->       rejected
 *   under_review --approve-->      approved     (never mutates the Workforce Plan)
 *   rejected    --reopen-->        submitted    (reason required)
 *   cancelled   --restoreCancelled--> draft      (privileged; reason + workforce revalidation)
 *   approved    --saveIntake/completeIntake-->  approved (intake fields only)
 *   approved    --requestChange-->  submitted    (reopens locked core fields; reason required)
 *
 * `converted_to_job` is a terminal status set by JobOpeningService::convertFromRequest(),
 * not by this service.
 *
 * Extends RecruitmentBaseModel to reuse Recruitment-scoped data-access helpers
 * (fetchOne/fetchAll/insertRow/updateRows/now/createTimeline/nullIfEmpty/valueOrFallback)
 * inherited from HRMSBaseModel, plus the public getHiringRequestById()/createTimeline().
 * A few historical mixed-model helpers we need (pickValue, positiveIntOrNull, dateOrNull,
 * decimalOrNull, requireHiringRequest) were private on the retired model, so they
 * are duplicated here as protected methods rather than calling the private parent
 * versions (which PHP would not allow from a child class scope).
 *
 * PHP 7.4 compatible: no union types, no named arguments, no typed properties beyond
 * what the HRMS base layer already uses.
 */
class HiringRequestWorkflowService extends RecruitmentBaseModel
{
    const HIRING_TYPES = array('new_position', 'replacement', 'temporary', 'internship');
    const EMPLOYMENT_TYPES = array('full_time', 'part_time', 'contract', 'intern', 'consultant');
    const EXCEPTION_TYPES = array('hiring_exception', 'plan_increase');

    /** @var WorkforcePlanningService|null */
    protected $workforcePlanningService;

    // -----------------------------------------------------------------
    // Create
    // -----------------------------------------------------------------

    /**
     * Create a hiring request. Always persisted first as `draft`; if the caller does
     * not explicitly ask to save as a draft, the request is immediately transitioned
     * through submit() so every validation rule (workforce / replacement) runs through
     * the single centralized transition instead of being duplicated here.
     *
     * payload:
     *   request_title|title (required), vacancies, hiring_type, employment_type,
     *   branch_id, department_id, designation_id, replacement_for_user_id,
     *   replacement_scope_justification, required_by_date, reason, skills_required,
     *   experience_required, salary_range_min, salary_range_max,
     *   save_as_draft (bool) — default false (=> submitted)
     */
    public function create($brandId, int $actorUserId, array $payload): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $actorUserId <= 0) {
            throw new \InvalidArgumentException('Invalid HRMS login context.');
        }

        $title = $this->valueOrFallback($payload['request_title'] ?? ($payload['title'] ?? ''), '');
        if ($title === '') {
            throw new \InvalidArgumentException('Request title is required.');
        }

        $hiringType = $this->pickValue($payload['hiring_type'] ?? 'new_position', self::HIRING_TYPES, 'new_position');
        $employmentType = $this->pickValue($payload['employment_type'] ?? 'full_time', self::EMPLOYMENT_TYPES, 'full_time');
        $vacancies = max(1, (int) ($payload['vacancies'] ?? 1));
        $saveAsDraft = !empty($payload['save_as_draft']);
        $now = $this->now();

        $data = array(
            'brand_id' => $brandId,
            'branch_id' => $this->factorBranchOrNull($brandId, $payload['branch_id'] ?? null),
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
            'replacement_scope_justification' => $this->nullIfEmpty($payload['replacement_scope_justification'] ?? ''),
            'status' => 'draft',
            'created_at' => $now,
            'updated_at' => $now,
        );

        $this->validateSalaryRange($data);
        $data = array_merge($data, $this->exceptionIntentForRequest($brandId, $data, $payload, 0, !$saveAsDraft));

        $id = $this->insertRow('hrms_hiring_requests', $data);
        if ($id <= 0) {
            throw new \RuntimeException('Unable to create hiring request.');
        }

        $this->createTimeline($brandId, 'hiring_request', $id, 'created', 'Hiring request created', 'Request "' . $title . '" created as draft.', $actorUserId);

        if ($saveAsDraft) {
            return $this->getHiringRequestById($brandId, $id);
        }

        return $this->submit($brandId, $id, $actorUserId, $payload);
    }

    // -----------------------------------------------------------------
    // Transitions
    // -----------------------------------------------------------------

    /**
     * draft -> submitted. Validates workforce context for new_position and
     * replacement rules for replacement requests. Does not block on being
     * over the Workforce Plan (that is only enforced at approve()).
     */
    public function submit($brandId, int $requestId, int $actorUserId, array $payload = array()): array
    {
        $request = $this->requireHiringRequest($brandId, $requestId);

        if ((string) ($request['status'] ?? '') !== 'draft') {
            throw new \InvalidArgumentException('Only draft (or returned for changes) hiring requests can be submitted.');
        }

        $hiringType = (string) ($request['hiring_type'] ?? 'new_position');
        $workforceContext = null;

        $submitData = array();
        if ($hiringType === 'new_position') {
            $workforceContext = $this->validateWorkforceForNewPosition($brandId, $request, $requestId);
            $submitData = $this->exceptionIntentForRequest($brandId, $request, $payload, $requestId, true);
        } elseif ($hiringType === 'replacement') {
            $this->validateReplacementRules($brandId, $request, $payload, $requestId);
        }

        $this->validateSubmissionCompleteness($request, $payload);
        $this->validateSalaryRange($request);
        $submitData['status'] = 'submitted';
        $submitData['updated_at'] = $this->now();

        $ok = $this->updateRows('hrms_hiring_requests', $submitData, array('id' => $requestId, 'brand_id' => $brandId));

        if (!$ok) {
            throw new \RuntimeException('Unable to submit hiring request.');
        }

        $this->createTimeline($brandId, 'hiring_request', $requestId, 'submit', 'Hiring request submitted', 'Submitted for review.', $actorUserId);

        $result = $this->getHiringRequestById($brandId, $requestId);
        if ($workforceContext !== null) {
            $result['workforce_context'] = $workforceContext;
        }

        return $result;
    }

    /**
     * submitted -> under_review.
     */
    public function startReview($brandId, int $requestId, int $actorUserId, array $payload = array()): array
    {
        $request = $this->requireHiringRequest($brandId, $requestId);

        if ((string) ($request['status'] ?? '') !== 'submitted') {
            throw new \InvalidArgumentException('Only submitted hiring requests can move into review.');
        }

        $ok = $this->updateRows('hrms_hiring_requests', array(
            'status' => 'under_review',
            'reviewed_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'updated_at' => $this->now(),
        ), array('id' => $requestId, 'brand_id' => $brandId));

        if (!$ok) {
            throw new \RuntimeException('Unable to start review for hiring request.');
        }

        $this->createTimeline($brandId, 'hiring_request', $requestId, 'start_review', 'Review started', 'Hiring request moved into review.', $actorUserId);

        return $this->getHiringRequestById($brandId, $requestId);
    }

    /**
     * under_review -> draft. UI label: "Returned for Changes". Appends to
     * return_history_json so the return history survives resubmission.
     */
    public function returnForChanges($brandId, int $requestId, int $actorUserId, array $payload): array
    {
        $request = $this->requireHiringRequest($brandId, $requestId);

        if ((string) ($request['status'] ?? '') !== 'under_review') {
            throw new \InvalidArgumentException('Only requests under review can be returned for changes.');
        }

        $reason = $this->nullIfEmpty($payload['reason'] ?? ($payload['return_reason'] ?? ''));
        if ($reason === null) {
            throw new \InvalidArgumentException('A reason is required to return a hiring request for changes.');
        }

        $now = $this->now();
        $history = $this->appendReturnHistory($request['return_history_json'] ?? null, array(
            'at' => $now,
            'by_user_id' => $actorUserId,
            'reason' => $reason,
        ));

        $ok = $this->updateRows('hrms_hiring_requests', array(
            'status' => 'draft',
            'returned_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'returned_at' => $now,
            'return_reason' => $reason,
            'return_history_json' => $history,
            'updated_at' => $now,
        ), array('id' => $requestId, 'brand_id' => $brandId));

        if (!$ok) {
            throw new \RuntimeException('Unable to return hiring request for changes.');
        }

        $this->createTimeline($brandId, 'hiring_request', $requestId, 'return', 'Returned for Changes', $reason, $actorUserId);

        return $this->getHiringRequestById($brandId, $requestId);
    }

    /**
     * under_review -> rejected.
     */
    public function reject($brandId, int $requestId, int $actorUserId, array $payload): array
    {
        $request = $this->requireHiringRequest($brandId, $requestId);

        if ((string) ($request['status'] ?? '') !== 'under_review') {
            throw new \InvalidArgumentException('Only requests under review can be rejected.');
        }

        $note = $this->nullIfEmpty($payload['review_note'] ?? ($payload['reason'] ?? ''));

        $ok = $this->updateRows('hrms_hiring_requests', array(
            'status' => 'rejected',
            'reviewed_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'reviewed_at' => $this->now(),
            'review_note' => $note,
            'updated_at' => $this->now(),
        ), array('id' => $requestId, 'brand_id' => $brandId));

        if (!$ok) {
            throw new \RuntimeException('Unable to reject hiring request.');
        }

        $this->createTimeline($brandId, 'hiring_request', $requestId, 'reject', 'Hiring request rejected', $note !== null ? $note : 'Rejected.', $actorUserId);

        return $this->getHiringRequestById($brandId, $requestId);
    }

    /**
     * under_review -> approved.
     *
     * If the request (new_position only) would push the scope over the Workforce
     * Plan, the caller MUST pass is_plan_exception (truthy) + exception_justification
     * + exception_type (hiring_exception|plan_increase). On success exception_approved
     * is set to 1. Approval NEVER mutates hrms_headcount_plans — a plan_increase
     * exception only records intent; actually applying it is a separate, explicit,
     * audited action via WorkforcePlanningService::applyPlanIncrease().
     */
    public function approve($brandId, int $requestId, int $actorUserId, array $payload): array
    {
        $request = $this->requireHiringRequest($brandId, $requestId);

        if ((string) ($request['status'] ?? '') !== 'under_review') {
            throw new \InvalidArgumentException('Only requests under review can be approved.');
        }

        $hiringType = (string) ($request['hiring_type'] ?? 'new_position');

        $isPlanException = 0;
        $exceptionVacancies = 0;
        $exceptionJustification = null;
        $exceptionType = null;
        $exceptionApproved = 0;

        if ($hiringType === 'new_position') {
            $context = $this->workforcePlanningService()->getWorkforceContextForScope($brandId, array(
                'branch_id' => $request['branch_id'] ?? 0,
                'department_id' => $request['department_id'] ?? 0,
                'designation_id' => $request['designation_id'] ?? 0,
                'employment_type' => $request['employment_type'] ?? 'full_time',
                'vacancies' => $request['vacancies'] ?? 1,
            ), $requestId);

            if (empty($context['within_plan'])) {
                $exceptionJustification = $this->nullIfEmpty(
                    $payload['exception_justification'] ?? ($request['exception_justification'] ?? '')
                );
                if ($exceptionJustification === null) {
                    throw new \InvalidArgumentException('This request exceeds the approved Workforce Plan. An exception justification is required before approval.');
                }

                $exceptionType = $this->pickValue(
                    $payload['exception_type'] ?? ($request['exception_type'] ?? ''),
                    self::EXCEPTION_TYPES,
                    ''
                );
                if ($exceptionType === '') {
                    throw new \InvalidArgumentException('Select whether this is a one-time hiring exception or a Workforce Plan increase request before approval.');
                }

                $isPlanException = 1;
                $exceptionApproved = 1;
                $exceptionVacancies = max(0, (int) ($context['exception_vacancies'] ?? 0));
            }
        }

        $ok = $this->updateRows('hrms_hiring_requests', array(
            'status' => 'approved',
            'reviewed_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'reviewed_at' => $this->now(),
            'review_note' => $this->nullIfEmpty($payload['review_note'] ?? ''),
            'is_plan_exception' => $isPlanException,
            'exception_vacancies' => $exceptionVacancies,
            'exception_justification' => $exceptionJustification,
            'exception_type' => $exceptionType,
            'exception_approved' => $exceptionApproved,
            'updated_at' => $this->now(),
        ), array('id' => $requestId, 'brand_id' => $brandId));

        if (!$ok) {
            throw new \RuntimeException('Unable to approve hiring request.');
        }

        $this->createTimeline(
            $brandId,
            'hiring_request',
            $requestId,
            'approve',
            'Hiring request approved',
            $isPlanException ? 'Approved as a Workforce Plan exception (' . $exceptionType . ').' : 'Approved within the Workforce Plan.',
            $actorUserId
        );

        return $this->getHiringRequestById($brandId, $requestId);
    }

    /**
     * Cancel a request before job conversion. Cancelled is terminal for normal
     * workflow and can only be restored by the privileged restoreCancelled action.
     */
    public function cancel($brandId, int $requestId, int $actorUserId, array $payload): array
    {
        $request = $this->requireHiringRequest($brandId, $requestId);
        $status = (string) ($request['status'] ?? '');
        if (!in_array($status, array('draft','submitted','under_review','approved'), true)) {
            throw new \InvalidArgumentException('Only draft, submitted, under-review, or approved requests can be cancelled before job conversion.');
        }
        $reason = $this->nullIfEmpty($payload['reason'] ?? ($payload['cancel_reason'] ?? ''));
        if ($reason === null) {
            throw new \InvalidArgumentException('A cancellation reason is required.');
        }
        $ok = $this->updateRows('hrms_hiring_requests', array(
            'status' => 'cancelled',
            'review_note' => $reason,
            'intake_completed_at' => null,
            'intake_completed_by_user_id' => null,
            'updated_at' => $this->now(),
        ), array('id' => $requestId, 'brand_id' => $brandId));
        if (!$ok) { throw new \RuntimeException('Unable to cancel hiring request.'); }
        $this->createTimeline($brandId, 'hiring_request', $requestId, 'cancel', 'Hiring request cancelled', $reason, $actorUserId);
        return $this->getHiringRequestById($brandId, $requestId);
    }

    /**
     * rejected -> submitted. Normal reopen. Cancelled requests are NOT eligible —
     * they require the privileged restoreCancelled() below.
     */
    public function reopen($brandId, int $requestId, int $actorUserId, array $payload): array
    {
        $request = $this->requireHiringRequest($brandId, $requestId);

        if ((string) ($request['status'] ?? '') !== 'rejected') {
            throw new \InvalidArgumentException('Only rejected hiring requests can be reopened. Cancelled requests require restoreCancelled.');
        }

        $reason = $this->nullIfEmpty($payload['reason'] ?? '');
        if ($reason === null) {
            throw new \InvalidArgumentException('A reason is required to reopen a rejected hiring request.');
        }

        $ok = $this->updateRows('hrms_hiring_requests', array(
            'status' => 'submitted',
            'reviewed_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'reviewed_at' => $this->now(),
            'review_note' => $reason,
            'updated_at' => $this->now(),
        ), array('id' => $requestId, 'brand_id' => $brandId));

        if (!$ok) {
            throw new \RuntimeException('Unable to reopen hiring request.');
        }

        $this->createTimeline($brandId, 'hiring_request', $requestId, 'reopen', 'Hiring request reopened', $reason, $actorUserId);

        return $this->getHiringRequestById($brandId, $requestId);
    }

    /**
     * cancelled -> draft. Privileged action (authorization is the caller's
     * responsibility, e.g. via RecruitmentPermissionResolver::can(..., 'hiring_requests.restore')).
     * Requires a reason and re-validates the current Workforce Plan context for
     * new_position requests (informational — restoring only reaches draft, so this
     * never blocks the restore itself, it just refreshes the plan snapshot the
     * requester will see before resubmitting).
     */
    public function restoreCancelled($brandId, int $requestId, int $actorUserId, array $payload): array
    {
        $request = $this->requireHiringRequest($brandId, $requestId);

        if ((string) ($request['status'] ?? '') !== 'cancelled') {
            throw new \InvalidArgumentException('Only cancelled hiring requests can be restored.');
        }

        $reason = $this->nullIfEmpty($payload['reason'] ?? '');
        if ($reason === null) {
            throw new \InvalidArgumentException('A reason is required to restore a cancelled hiring request.');
        }

        $hiringType = (string) ($request['hiring_type'] ?? 'new_position');
        $workforceContext = null;
        if ($hiringType === 'new_position') {
            $workforceContext = $this->validateWorkforceForNewPosition($brandId, $request, $requestId, false);
        }

        $ok = $this->updateRows('hrms_hiring_requests', array(
            'status' => 'draft',
            'review_note' => $reason,
            'updated_at' => $this->now(),
        ), array('id' => $requestId, 'brand_id' => $brandId));

        if (!$ok) {
            throw new \RuntimeException('Unable to restore cancelled hiring request.');
        }

        $this->createTimeline($brandId, 'hiring_request', $requestId, 'restore_cancelled', 'Cancelled request restored', $reason, $actorUserId);

        $result = $this->getHiringRequestById($brandId, $requestId);
        if ($workforceContext !== null) {
            $result['workforce_context'] = $workforceContext;
        }

        return $result;
    }

    // -----------------------------------------------------------------
    // Intake (first-class on the request; approved status only)
    // -----------------------------------------------------------------

    /**
     * Save intake fields without marking intake complete. Only allowed while
     * status = approved. Throws once the request has been converted to a job
     * (converted_to_job) — at that point intake is a historical snapshot.
     */
    public function saveIntake($brandId, int $requestId, int $actorUserId, array $payload): array
    {
        return $this->persistIntake($brandId, $requestId, $actorUserId, $payload, false);
    }

    /**
     * Save intake fields and mark intake_completed_at/intake_completed_by_user_id.
     * Required before JobOpeningService::convertFromRequest() will proceed.
     */
    public function completeIntake($brandId, int $requestId, int $actorUserId, array $payload): array
    {
        return $this->persistIntake($brandId, $requestId, $actorUserId, $payload, true);
    }

    protected function persistIntake($brandId, int $requestId, int $actorUserId, array $payload, bool $complete): array
    {
        $request = $this->requireHiringRequest($brandId, $requestId);
        $status = (string) ($request['status'] ?? '');

        if ($status === 'converted_to_job') {
            throw new \InvalidArgumentException('This hiring request has already been converted to a job opening; intake is now a historical snapshot and cannot be edited.');
        }

        if ($status !== 'approved') {
            throw new \InvalidArgumentException('Hiring intake can only be saved once the request is approved.');
        }

        $intake = isset($payload['intake']) && is_array($payload['intake'])
            ? $payload['intake']
            : $this->decodeIntakeJson($request['intake_json'] ?? null);
        $intake = $this->normalizeIntake($intake);

        $hiringManagerId = $this->positiveIntOrNull($payload['hiring_manager_user_id'] ?? ($request['hiring_manager_user_id'] ?? null));
        $recruiterId = $this->positiveIntOrNull($payload['recruiter_user_id'] ?? ($request['recruiter_user_id'] ?? null));
        $targetHireDate = $this->dateOrNull($payload['target_hire_date'] ?? ($request['target_hire_date'] ?? null));

        if ($hiringManagerId !== null) {
            $this->assertActiveHrmsUser($brandId, $hiringManagerId, 'Hiring manager');
        }
        if ($recruiterId !== null) {
            $this->assertActiveHrmsUser($brandId, $recruiterId, 'Recruiter');
        }

        if ($complete) {
            $this->validateIntakeCompletion($hiringManagerId, $recruiterId, $targetHireDate, $intake);
        }

        $data = array(
            'hiring_manager_user_id' => $hiringManagerId,
            'recruiter_user_id' => $recruiterId,
            'target_hire_date' => $targetHireDate,
            'intake_json' => json_encode($intake),
            'updated_at' => $this->now(),
        );

        if ($complete) {
            $data['intake_completed_at'] = $this->now();
            $data['intake_completed_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
        } else {
            $data['intake_completed_at'] = null;
            $data['intake_completed_by_user_id'] = null;
        }

        $ok = $this->updateRows('hrms_hiring_requests', $data, array('id' => $requestId, 'brand_id' => $brandId));
        if (!$ok) {
            throw new \RuntimeException('Unable to save hiring intake.');
        }

        $this->createTimeline(
            $brandId,
            'hiring_request',
            $requestId,
            $complete ? 'intake_completed' : 'intake_saved',
            $complete ? 'Hiring intake completed' : 'Hiring intake saved',
            $complete ? 'Intake marked complete and ready for job conversion.' : 'Intake draft saved.',
            $actorUserId
        );

        return $this->getHiringRequestById($brandId, $requestId);
    }

    protected function decodeIntakeJson($json): array
    {
        if (!is_string($json) || $json === '') {
            return array();
        }

        $decoded = json_decode($json, true);

        return is_array($decoded) ? $decoded : array();
    }

    // -----------------------------------------------------------------
    // Draft editing
    // -----------------------------------------------------------------

    /**
     * Edit a draft (including a returned-for-changes request, which is also stored
     * as status=draft). Approved requests have their core fields locked; callers must
     * use requestChange() instead.
     */
    public function updateDraft($brandId, int $requestId, int $actorUserId, array $payload): array
    {
        $request = $this->requireHiringRequest($brandId, $requestId);
        $status = (string) ($request['status'] ?? '');

        if ($status === 'approved') {
            throw new \InvalidArgumentException('Approved hiring requests have locked core fields (vacancies, department, designation, hiring_type, employment_type); use requestChange to reopen it for editing.');
        }

        if ($status !== 'draft') {
            throw new \InvalidArgumentException('Only draft (or returned for changes) hiring requests can be edited directly.');
        }

        $data = $this->buildEditableFields($request, $payload);
        $prospective = array_merge($request, $data);
        $this->validateSalaryRange($prospective);

        if ((string) ($prospective['hiring_type'] ?? '') === 'new_position') {
            $data = array_merge($data, $this->exceptionIntentForRequest($brandId, $prospective, $payload, $requestId, false));
        } elseif ((string) ($prospective['hiring_type'] ?? '') !== 'new_position') {
            $data['is_plan_exception'] = 0;
            $data['exception_vacancies'] = 0;
            $data['exception_justification'] = null;
            $data['exception_type'] = null;
            $data['exception_approved'] = 0;
        }

        if (empty($data)) {
            return $request;
        }

        $data['updated_at'] = $this->now();

        $ok = $this->updateRows('hrms_hiring_requests', $data, array('id' => $requestId, 'brand_id' => $brandId));
        if (!$ok) {
            throw new \RuntimeException('Unable to update hiring request draft.');
        }

        $this->createTimeline($brandId, 'hiring_request', $requestId, 'update_draft', 'Draft updated', 'Hiring request draft updated.', $actorUserId);

        return $this->getHiringRequestById($brandId, $requestId);
    }

    /**
     * approved -> submitted. The only way to change core (otherwise locked) fields
     * on an approved request: it reopens the request for a fresh review, with a
     * mandatory reason, and re-runs workforce/replacement validation against the
     * prospective (post-edit) values before persisting anything.
     */
    public function requestChange($brandId, int $requestId, int $actorUserId, array $payload): array
    {
        $request = $this->requireHiringRequest($brandId, $requestId);

        if ((string) ($request['status'] ?? '') !== 'approved') {
            throw new \InvalidArgumentException('requestChange can only be used on approved hiring requests.');
        }

        $reason = $this->nullIfEmpty($payload['change_reason'] ?? ($payload['reason'] ?? ''));
        if ($reason === null) {
            throw new \InvalidArgumentException('A reason is required to request a change to an approved hiring request.');
        }

        $data = $this->buildEditableFields($request, $payload);
        $prospective = array_merge($request, $data);
        $this->validateSalaryRange($prospective);
        $this->validateSubmissionCompleteness($prospective, $payload);

        $hiringType = (string) ($prospective['hiring_type'] ?? 'new_position');
        if ($hiringType === 'new_position') {
            $this->validateWorkforceForNewPosition($brandId, $prospective, $requestId);
            $data = array_merge($data, $this->exceptionIntentForRequest($brandId, $prospective, $payload, $requestId, true));
        } elseif ($hiringType === 'replacement') {
            $this->validateReplacementRules($brandId, $prospective, $payload, $requestId);
        }

        if ($hiringType !== 'new_position') {
            $data['is_plan_exception'] = 0;
            $data['exception_vacancies'] = 0;
            $data['exception_justification'] = null;
            $data['exception_type'] = null;
            $data['exception_approved'] = 0;
        }

        // An approved request changed materially; any prior intake belongs to the
        // previous approved snapshot and must be completed again after re-approval.
        $data['hiring_manager_user_id'] = null;
        $data['recruiter_user_id'] = null;
        $data['target_hire_date'] = null;
        $data['intake_json'] = null;
        $data['intake_completed_at'] = null;
        $data['intake_completed_by_user_id'] = null;
        $data['status'] = 'submitted';
        $data['review_note'] = $reason;
        $data['updated_at'] = $this->now();

        $ok = $this->updateRows('hrms_hiring_requests', $data, array('id' => $requestId, 'brand_id' => $brandId));
        if (!$ok) {
            throw new \RuntimeException('Unable to request changes to hiring request.');
        }

        $this->createTimeline($brandId, 'hiring_request', $requestId, 'request_change', 'Change requested; reopened for review', $reason, $actorUserId);

        return $this->getHiringRequestById($brandId, $requestId);
    }

    protected function buildEditableFields(array $request, array $payload): array
    {
        $data = array();

        if (array_key_exists('request_title', $payload) || array_key_exists('title', $payload)) {
            $title = $this->valueOrFallback($payload['request_title'] ?? ($payload['title'] ?? ''), (string) ($request['request_title'] ?? ''));
            if ($title !== '') {
                $data['request_title'] = $title;
            }
        }
        if (array_key_exists('vacancies', $payload)) {
            $data['vacancies'] = max(1, (int) $payload['vacancies']);
        }
        if (array_key_exists('hiring_type', $payload)) {
            $data['hiring_type'] = $this->pickValue($payload['hiring_type'], self::HIRING_TYPES, (string) ($request['hiring_type'] ?? 'new_position'));
        }
        if (array_key_exists('employment_type', $payload)) {
            $data['employment_type'] = $this->pickValue($payload['employment_type'], self::EMPLOYMENT_TYPES, (string) ($request['employment_type'] ?? 'full_time'));
        }
        if (array_key_exists('branch_id', $payload)) {
            $data['branch_id'] = $this->factorBranchOrNull($brandId, $payload['branch_id']);
        }
        if (array_key_exists('department_id', $payload)) {
            $data['department_id'] = $this->positiveIntOrNull($payload['department_id']);
        }
        if (array_key_exists('designation_id', $payload)) {
            $data['designation_id'] = $this->positiveIntOrNull($payload['designation_id']);
        }
        if (array_key_exists('replacement_for_user_id', $payload)) {
            $data['replacement_for_user_id'] = $this->positiveIntOrNull($payload['replacement_for_user_id']);
        }
        if (array_key_exists('replacement_scope_justification', $payload)) {
            $data['replacement_scope_justification'] = $this->nullIfEmpty($payload['replacement_scope_justification']);
        }
        if (array_key_exists('required_by_date', $payload)) {
            $data['required_by_date'] = $this->dateOrNull($payload['required_by_date']);
        }
        if (array_key_exists('reason', $payload)) {
            $data['reason'] = $this->nullIfEmpty($payload['reason']);
        }
        if (array_key_exists('skills_required', $payload)) {
            $data['skills_required'] = $this->nullIfEmpty($payload['skills_required']);
        }
        if (array_key_exists('experience_required', $payload)) {
            $data['experience_required'] = $this->nullIfEmpty($payload['experience_required']);
        }
        if (array_key_exists('salary_range_min', $payload)) {
            $data['salary_range_min'] = $this->decimalOrNull($payload['salary_range_min']);
        }
        if (array_key_exists('salary_range_max', $payload)) {
            $data['salary_range_max'] = $this->decimalOrNull($payload['salary_range_max']);
        }

        return $data;
    }

    protected function validateSubmissionCompleteness(array $request, array $payload = array()): void
    {
        if ($this->valueOrFallback($request['request_title'] ?? null, '') === '') {
            throw new \InvalidArgumentException('Request title is required before submission.');
        }
        if ((int) ($request['department_id'] ?? 0) <= 0 || (int) ($request['designation_id'] ?? 0) <= 0) {
            throw new \InvalidArgumentException('Department and designation are required before submitting a hiring request.');
        }
        if ((int) ($request['vacancies'] ?? 0) <= 0) {
            throw new \InvalidArgumentException('At least one vacancy is required.');
        }
        if ($this->nullIfEmpty($request['reason'] ?? '') === null) {
            throw new \InvalidArgumentException('Business reason is required before submitting a hiring request.');
        }
    }

    protected function validateSalaryRange(array $request): void
    {
        $min = $this->decimalOrNull($request['salary_range_min'] ?? null);
        $max = $this->decimalOrNull($request['salary_range_max'] ?? null);
        if ($min !== null && $max !== null && (float) $min > (float) $max) {
            throw new \InvalidArgumentException('Minimum salary cannot be greater than maximum salary.');
        }
    }

    /**
     * Persist exception intent without approving or mutating the Workforce Plan.
     * When $requireWhenOverPlan is true, an above-plan request must explain the
     * requested exception before it can be submitted/re-submitted.
     */
    protected function exceptionIntentForRequest($brandId, array $request, array $payload, int $excludeRequestId, bool $requireWhenOverPlan): array
    {
        if ((string) ($request['hiring_type'] ?? '') !== 'new_position') {
            return array(
                'is_plan_exception' => 0,
                'exception_vacancies' => 0,
                'exception_justification' => null,
                'exception_type' => null,
                'exception_approved' => 0,
            );
        }

        $context = $this->validateWorkforceForNewPosition($brandId, $request, $excludeRequestId, false);
        if ($context === null || !empty($context['within_plan'])) {
            return array(
                'is_plan_exception' => 0,
                'exception_vacancies' => 0,
                'exception_justification' => null,
                'exception_type' => null,
                'exception_approved' => 0,
            );
        }

        $type = $this->pickValue(
            $payload['exception_type'] ?? ($request['exception_type'] ?? ''),
            self::EXCEPTION_TYPES,
            ''
        );
        $justification = $this->nullIfEmpty(
            $payload['exception_justification'] ?? ($request['exception_justification'] ?? '')
        );

        if ($requireWhenOverPlan && ($type === '' || $justification === null)) {
            throw new \InvalidArgumentException('This request exceeds the approved Workforce Plan. Select an exception type and provide a business justification before submission.');
        }

        return array(
            'is_plan_exception' => 1,
            'exception_vacancies' => max(0, (int) ($context['exception_vacancies'] ?? 0)),
            'exception_justification' => $justification,
            'exception_type' => $type !== '' ? $type : null,
            'exception_approved' => 0,
        );
    }

    protected function normalizeIntake(array $intake): array
    {
        $allowedStages = array('screening','assessment','functional_interview','hiring_manager_interview','hr_discussion','final_decision');
        $stages = array();
        foreach ((array) ($intake['stages'] ?? array()) as $stage) {
            $stage = strtolower(trim((string) $stage));
            if ($stage !== '' && in_array($stage, $allowedStages, true) && !in_array($stage, $stages, true)) {
                $stages[] = $stage;
            }
        }

        $criteria = array();
        foreach ((array) ($intake['evaluation_criteria'] ?? array()) as $criterion) {
            $criterion = trim((string) $criterion);
            if ($criterion !== '' && !in_array($criterion, $criteria, true)) {
                $criteria[] = substr($criterion, 0, 180);
            }
            if (count($criteria) >= 12) { break; }
        }

        $allowedSources = array('careers','internal','referral','job_boards','agency','direct_sourcing','other');
        $sources = array();
        foreach ((array) ($intake['sourcing_channels'] ?? array()) as $source) {
            $source = strtolower(trim((string) $source));
            if ($source !== '' && in_array($source, $allowedSources, true) && !in_array($source, $sources, true)) {
                $sources[] = $source;
            }
        }

        return array(
            'version' => 1,
            'workflow_label' => $this->valueOrFallback($intake['workflow_label'] ?? null, 'Standard Hiring'),
            'stages' => $stages,
            'evaluation_criteria' => $criteria,
            'sourcing_channels' => $sources,
            'sourcing_notes' => $this->valueOrFallback($intake['sourcing_notes'] ?? null, ''),
            'interview_notes' => $this->valueOrFallback($intake['interview_notes'] ?? null, ''),
        );
    }

    protected function validateIntakeCompletion(?int $hiringManagerId, ?int $recruiterId, ?string $targetHireDate, array $intake): void
    {
        if ($hiringManagerId === null) {
            throw new \InvalidArgumentException('Hiring Manager is required to complete Hiring Intake.');
        }
        if ($recruiterId === null) {
            throw new \InvalidArgumentException('Recruiter is required to complete Hiring Intake.');
        }
        if ($targetHireDate === null) {
            throw new \InvalidArgumentException('Target hire date is required to complete Hiring Intake.');
        }
        if (empty($intake['stages'])) {
            throw new \InvalidArgumentException('Select at least one selection workflow stage before completing Hiring Intake.');
        }
        if (empty($intake['evaluation_criteria'])) {
            throw new \InvalidArgumentException('Add at least one evaluation criterion before completing Hiring Intake.');
        }
    }

    protected function assertActiveHrmsUser($brandId, int $userId, string $label): void
    {
        $row = $this->fetchOne(
            "SELECT id FROM hrms_users WHERE id = ? AND brand_id = ? AND status = 'active' LIMIT 1",
            array($userId, $brandId)
        );
        if (empty($row)) {
            throw new \InvalidArgumentException($label . ' must be an active HRMS user in the same company.');
        }
    }

    // -----------------------------------------------------------------
    // Scope enforcement
    // -----------------------------------------------------------------

    /**
     * @param array $request hiring request row (must include requested_by_user_id,
     *                        hiring_manager_user_id, department_id)
     * @param int $actorUserId
     * @param string $scopeMode all|department|own
     * @param int|null $actorDepartmentId required when $scopeMode === 'department'
     */
    public function assertCanAccessRequest(array $request, int $actorUserId, string $scopeMode, ?int $actorDepartmentId = null): void
    {
        $scopeMode = strtolower(trim($scopeMode));

        if ($scopeMode === 'all') {
            return;
        }

        $requestedBy = (int) ($request['requested_by_user_id'] ?? 0);
        $hiringManager = (int) ($request['hiring_manager_user_id'] ?? 0);
        $isOwner = $actorUserId > 0 && ($requestedBy === $actorUserId || ($hiringManager > 0 && $hiringManager === $actorUserId));

        if ($isOwner) {
            return;
        }

        if ($scopeMode === 'department') {
            $requestDepartmentId = (int) ($request['department_id'] ?? 0);
            if ($actorDepartmentId !== null && $actorDepartmentId > 0 && $requestDepartmentId > 0 && $requestDepartmentId === $actorDepartmentId) {
                return;
            }
        }

        // scopeMode === 'own', or 'department' without a matching department, or any
        // unrecognized scope mode: deny by default.
        throw new \RuntimeException('You do not have access to this hiring request.');
    }

    // -----------------------------------------------------------------
    // Validation helpers
    // -----------------------------------------------------------------

    /**
     * @return array|null Workforce context snapshot, or null when $strict is false
     *                     and department/designation are not yet set.
     */
    protected function validateWorkforceForNewPosition($brandId, array $request, int $excludeRequestId, bool $strict = true): ?array
    {
        $departmentId = (int) ($request['department_id'] ?? 0);
        $designationId = (int) ($request['designation_id'] ?? 0);

        if ($departmentId <= 0 || $designationId <= 0) {
            if ($strict) {
                throw new \InvalidArgumentException('Department and designation are required for new position hiring requests.');
            }

            return null;
        }

        return $this->workforcePlanningService()->getWorkforceContextForScope($brandId, array(
            'branch_id' => $request['branch_id'] ?? 0,
            'department_id' => $departmentId,
            'designation_id' => $designationId,
            'employment_type' => $request['employment_type'] ?? 'full_time',
            'vacancies' => $request['vacancies'] ?? 1,
        ), $excludeRequestId);
    }

    /**
     * Replacement validation rules:
     *  - replacement_for_user_id is required
     *  - the referenced hrms_users row must exist and belong to the same brand
     *    (preferably user_type=employee, but that alone does not block)
     *  - block a duplicate ACTIVE replacement request (status in draft, submitted,
     *    under_review, approved) for the same replacement_for_user_id, unless the
     *    caller passes override_duplicate_replacement (or override)
     *  - if the request's department/designation differs from the departing
     *    employee's, replacement_scope_justification is required
     */
    protected function validateReplacementRules($brandId, array $request, array $payload, int $excludeRequestId = 0): void
    {
        $replacementForUserId = $this->positiveIntOrNull($request['replacement_for_user_id'] ?? ($payload['replacement_for_user_id'] ?? null));
        if ($replacementForUserId === null) {
            throw new \InvalidArgumentException('Replacement hiring requests require replacement_for_user_id.');
        }

        $employee = $this->fetchOne(
            'SELECT id, brand_id, user_type, department_id, designation_id, status FROM hrms_users WHERE id = ? LIMIT 1',
            array($replacementForUserId)
        );

        if (empty($employee)) {
            throw new \InvalidArgumentException('The selected replacement_for_user_id was not found.');
        }

        if (\App\Services\HRMS\FactorOrganizationKey::id($employee['brand_id'] ?? '') !== $brandId) {
            throw new \InvalidArgumentException('The replacement_for_user_id must belong to the same company/brand.');
        }

        $override = !empty($payload['override_duplicate_replacement']) || !empty($payload['override']);
        if (!$override) {
            $dupSql = "SELECT id FROM hrms_hiring_requests
                        WHERE brand_id = ? AND hiring_type = 'replacement' AND replacement_for_user_id = ?
                          AND status IN ('draft','submitted','under_review','approved')";
            $dupParams = array($brandId, $replacementForUserId);

            if ($excludeRequestId > 0) {
                $dupSql .= ' AND id <> ?';
                $dupParams[] = $excludeRequestId;
            }

            $dupSql .= ' LIMIT 1';

            $duplicate = $this->fetchOne($dupSql, $dupParams);
            if (!empty($duplicate)) {
                throw new \InvalidArgumentException('An active replacement request already exists for this employee. Pass override_duplicate_replacement to proceed anyway.');
            }
        }

        $requestDepartmentId = (int) ($request['department_id'] ?? 0);
        $requestDesignationId = (int) ($request['designation_id'] ?? 0);
        $employeeDepartmentId = (int) ($employee['department_id'] ?? 0);
        $employeeDesignationId = (int) ($employee['designation_id'] ?? 0);

        $scopeDiffers = ($requestDepartmentId > 0 && $requestDepartmentId !== $employeeDepartmentId)
            || ($requestDesignationId > 0 && $requestDesignationId !== $employeeDesignationId);

        if ($scopeDiffers) {
            $justification = $this->nullIfEmpty($request['replacement_scope_justification'] ?? ($payload['replacement_scope_justification'] ?? ''));
            if ($justification === null) {
                throw new \InvalidArgumentException('replacement_scope_justification is required when the replacement department/designation differs from the departing employee.');
            }
        }
    }

    protected function appendReturnHistory($existingJson, array $entry): string
    {
        $history = array();

        if (is_string($existingJson) && $existingJson !== '') {
            $decoded = json_decode($existingJson, true);
            if (is_array($decoded)) {
                $history = $decoded;
            }
        }

        $history[] = $entry;

        return json_encode($history);
    }

    protected function workforcePlanningService(): WorkforcePlanningService
    {
        if ($this->workforcePlanningService === null) {
            $this->workforcePlanningService = new WorkforcePlanningService();
        }

        return $this->workforcePlanningService;
    }

    // -----------------------------------------------------------------
    // Duplicated minimal helpers (the retired mixed model declared these `private`, so a
    // child class cannot call the parent implementation directly).
    // -----------------------------------------------------------------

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

    protected function factorBranchOrNull($brandId, $value): ?string
    {
        if ($value === null || trim((string) $value) === '') { return null; }
        $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($value);
        if ($branchId === '') { throw new \InvalidArgumentException('Select a valid Factor branch.'); }
        $branch = $this->fetchOne(
            'SELECT id FROM ' . $this->tableName('branches') . " WHERE brand_id = ? AND id = ? AND status = 'active' LIMIT 1",
            array($brandId, $branchId)
        );
        if (empty($branch['id'])) { throw new \InvalidArgumentException('The selected branch does not belong to this company.'); }
        return $branchId;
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
