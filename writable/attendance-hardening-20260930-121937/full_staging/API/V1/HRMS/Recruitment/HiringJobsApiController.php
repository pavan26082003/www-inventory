<?php

namespace Api\V1\HRMS\Recruitment;

use App\Models\HRMS\Recruitment\HiringRequestModel;
use App\Models\HRMS\Recruitment\JobOpeningModel;
use App\Models\HRMS\Recruitment\WorkforcePlanModel;
use App\Services\HRMS\Recruitment\HiringRequestWorkflowService;
use App\Services\HRMS\Recruitment\JobOpeningService;
use App\Services\HRMS\Recruitment\RecruitmentPermissionResolver;
use App\Services\HRMS\Recruitment\WorkforcePlanningService;

/**
 * Recruitment — Hiring & Jobs API controller.
 * Owns Workforce Plan context, Hiring Requests, Hiring Intake, Job Openings and Sourcing.
 */
class HiringJobsApiController extends RecruitmentBaseApiController
{
    /** @var HiringRequestModel */
    protected $requests;
    /** @var JobOpeningModel */
    protected $jobsModel;
    /** @var WorkforcePlanModel */
    protected $workforcePlans;

    public function __construct()
    {
        parent::__construct();
        $this->requests = $this->hiringRequestModel;
        $this->jobsModel = new JobOpeningModel();
        $this->workforcePlans = new WorkforcePlanModel();
    }



    public function lookups()
    {
        $guard = $this->guardIntent('hiring_requests.view');
        if ($guard) { return $guard; }
        return $this->safeJson(function () {
            return $this->workforcePlans->getLookups($this->getHrmsBrandId());
        }, 'Recruitment lookups loaded.');
    }

    public function workforcePlanData()
    {
        $guard = $this->guardIntent('workforce.view'); if ($guard) { return $guard; }
        return $this->safeJson(function () { return $this->workforcePlans->getPageData($this->getHrmsBrandId()); }, 'Workforce Plan loaded.');
    }

    public function saveWorkforcePlan()
    {
        $guard = $this->guardIntent('workforce.manage'); if ($guard) { return $guard; }
        return $this->safeJson(function () { return array('row' => $this->workforcePlans->save($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->inputData())); }, 'Workforce Plan saved.');
    }

    public function updateWorkforcePlanStatus()
    {
        $guard = $this->guardIntent('workforce.manage'); if ($guard) { return $guard; }
        return $this->safeJson(function () {
            $payload = $this->inputData();
            return array('row' => $this->workforcePlans->updateStatus($this->getHrmsBrandId(), $this->payloadId($payload, array('id','plan_id')), (string)($payload['status'] ?? 'inactive'), $this->getHrmsUserId()));
        }, 'Workforce Plan status updated.');
    }

    public function hiringRequests()
    {
        $guard = $this->guardIntent('hiring_requests.view');
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $brandId = $this->getHrmsBrandId();
            $actorUserId = $this->getHrmsUserId();
            $scopeMode = RecruitmentPermissionResolver::hiringRequestScopeMode($this->getHrmsPermissions());
            $rows = $this->requests->getHiringRequests($brandId, $this->request->getGet());

            foreach ($rows as &$row) {
                $status = (string) ($row['status'] ?? '');
                $row['display_status'] = ($status === 'draft' && !empty($row['returned_at'])) ? 'returned_for_changes' : $status;
                $row['display_status_label'] = $row['display_status'] === 'returned_for_changes'
                    ? 'Returned for Changes'
                    : ucwords(str_replace('_', ' ', $status));
                $row['intake_completed'] = !empty($row['intake_completed_at']);
            }
            unset($row);

            if ($scopeMode === 'own') {
                $rows = array_values(array_filter($rows, function ($row) use ($actorUserId) {
                    return $actorUserId > 0 && (
                        (int) ($row['requested_by_user_id'] ?? 0) === $actorUserId
                        || (int) ($row['hiring_manager_user_id'] ?? 0) === $actorUserId
                    );
                }));
            }

            $permissions = $this->getHrmsPermissions();
            return array(
                'rows' => $rows,
                'capabilities' => array(
                    'can_create' => RecruitmentPermissionResolver::can($permissions, 'hiring_requests.create'),
                    'can_review' => RecruitmentPermissionResolver::can($permissions, 'hiring_requests.review'),
                    'can_approve' => RecruitmentPermissionResolver::can($permissions, 'hiring_requests.approve'),
                    'can_cancel' => RecruitmentPermissionResolver::can($permissions, 'hiring_requests.cancel'),
                    'can_restore' => RecruitmentPermissionResolver::can($permissions, 'hiring_requests.restore'),
                    'can_manage_jobs' => RecruitmentPermissionResolver::can($permissions, 'jobs.manage'),
                ),
                'scope_mode' => $scopeMode,
            );
        }, 'Hiring requests loaded.');
    }

    public function hiringRequestDetail()
    {
        $guard = $this->guardIntent('hiring_requests.view');
        if ($guard) { return $guard; }
        $id = (int) ($this->request->getGet('id') ?? $this->request->getGet('request_id') ?? 0);
        list($row, $error) = $this->loadHiringRequestWithAccess($id);
        if ($error) { return $error; }
        return $this->safeJson(function () use ($row, $id) {
            return array(
                'row' => $row,
                'timeline' => $this->requests->getTimeline($this->getHrmsBrandId(), $id, 30),
            );
        }, 'Hiring request detail loaded.');
    }

    public function createHiringRequest()
    {
        $guard = $this->guardIntent('hiring_requests.create');
        if ($guard) { return $guard; }
        return $this->safeJson(function () {
            $row = (new HiringRequestWorkflowService())->create($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->inputData());
            return array('row' => $row);
        }, 'Hiring request created.');
    }

    public function updateHiringRequestDraft()
    {
        $guard = $this->guardIntent('hiring_requests.create');
        if ($guard) { return $guard; }
        $payload = $this->inputData();
        $id = $this->payloadId($payload, array('id','request_id'));
        list(, $error) = $this->loadHiringRequestWithAccess($id);
        if ($error) { return $error; }
        return $this->safeJson(function () use ($payload, $id) {
            return array('row' => (new HiringRequestWorkflowService())->updateDraft(
                $this->getHrmsBrandId(), $id, $this->getHrmsUserId(), $payload
            ));
        }, 'Hiring request draft updated.');
    }

    public function submitHiringRequest()
    {
        $guard = $this->guardIntent('hiring_requests.create'); if ($guard) { return $guard; }
        $payload = $this->inputData(); $id = $this->payloadId($payload, array('id','request_id'));
        list(, $error) = $this->loadHiringRequestWithAccess($id); if ($error) { return $error; }
        return $this->safeJson(function () use ($payload,$id) {
            return array('row' => (new HiringRequestWorkflowService())->submit($this->getHrmsBrandId(), $id, $this->getHrmsUserId(), $payload));
        }, 'Hiring request submitted.');
    }

    public function startReviewHiringRequest()
    {
        $guard = $this->guardIntent('hiring_requests.review'); if ($guard) { return $guard; }
        $payload = $this->inputData(); $id = $this->payloadId($payload, array('id','request_id'));
        list(, $error) = $this->loadHiringRequestWithAccess($id); if ($error) { return $error; }
        return $this->safeJson(function () use ($payload,$id) {
            return array('row' => (new HiringRequestWorkflowService())->startReview($this->getHrmsBrandId(), $id, $this->getHrmsUserId(), $payload));
        }, 'Hiring request moved into review.');
    }

    public function returnHiringRequest()
    {
        $guard = $this->guardIntent('hiring_requests.review'); if ($guard) { return $guard; }
        $payload = $this->inputData(); $id = $this->payloadId($payload, array('id','request_id'));
        list(, $error) = $this->loadHiringRequestWithAccess($id); if ($error) { return $error; }
        return $this->safeJson(function () use ($payload,$id) {
            return array('row' => (new HiringRequestWorkflowService())->returnForChanges($this->getHrmsBrandId(), $id, $this->getHrmsUserId(), $payload));
        }, 'Hiring request returned for changes.');
    }

    public function approveHiringRequest()
    {
        $guard = $this->guardIntent('hiring_requests.approve'); if ($guard) { return $guard; }
        $payload = $this->inputData(); $id = $this->payloadId($payload, array('id','request_id'));
        list(, $error) = $this->loadHiringRequestWithAccess($id); if ($error) { return $error; }
        return $this->safeJson(function () use ($payload,$id) {
            return array('row' => (new HiringRequestWorkflowService())->approve($this->getHrmsBrandId(), $id, $this->getHrmsUserId(), $payload));
        }, 'Hiring request approved.');
    }

    public function rejectHiringRequest()
    {
        $guard = $this->guardIntent('hiring_requests.approve'); if ($guard) { return $guard; }
        $payload = $this->inputData(); $id = $this->payloadId($payload, array('id','request_id'));
        list(, $error) = $this->loadHiringRequestWithAccess($id); if ($error) { return $error; }
        return $this->safeJson(function () use ($payload,$id) {
            return array('row' => (new HiringRequestWorkflowService())->reject($this->getHrmsBrandId(), $id, $this->getHrmsUserId(), $payload));
        }, 'Hiring request rejected.');
    }

    public function cancelHiringRequest()
    {
        $guard = $this->guardIntent('hiring_requests.cancel'); if ($guard) { return $guard; }
        $payload = $this->inputData(); $id = $this->payloadId($payload, array('id','request_id'));
        list(, $error) = $this->loadHiringRequestWithAccess($id); if ($error) { return $error; }
        return $this->safeJson(function () use ($payload,$id) {
            return array('row' => (new HiringRequestWorkflowService())->cancel($this->getHrmsBrandId(), $id, $this->getHrmsUserId(), $payload));
        }, 'Hiring request cancelled.');
    }

    public function reopenHiringRequest()
    {
        $guard = $this->guardIntent('hiring_requests.review'); if ($guard) { return $guard; }
        $payload = $this->inputData(); $id = $this->payloadId($payload, array('id','request_id'));
        list(, $error) = $this->loadHiringRequestWithAccess($id); if ($error) { return $error; }
        return $this->safeJson(function () use ($payload,$id) {
            return array('row' => (new HiringRequestWorkflowService())->reopen($this->getHrmsBrandId(), $id, $this->getHrmsUserId(), $payload));
        }, 'Hiring request reopened.');
    }

    public function restoreCancelledHiringRequest()
    {
        $guard = $this->guardIntent('hiring_requests.restore'); if ($guard) { return $guard; }
        $payload = $this->inputData(); $id = $this->payloadId($payload, array('id','request_id'));
        return $this->safeJson(function () use ($payload,$id) {
            return array('row' => (new HiringRequestWorkflowService())->restoreCancelled($this->getHrmsBrandId(), $id, $this->getHrmsUserId(), $payload));
        }, 'Cancelled hiring request restored.');
    }

    public function requestChangeHiringRequest()
    {
        $guard = $this->guardIntent('hiring_requests.approve'); if ($guard) { return $guard; }
        $payload = $this->inputData(); $id = $this->payloadId($payload, array('id','request_id'));
        list(, $error) = $this->loadHiringRequestWithAccess($id); if ($error) { return $error; }
        return $this->safeJson(function () use ($payload,$id) {
            return array('row' => (new HiringRequestWorkflowService())->requestChange($this->getHrmsBrandId(), $id, $this->getHrmsUserId(), $payload));
        }, 'Change requested; hiring request reopened for review.');
    }

    public function saveHiringIntake()
    {
        $guard = $this->guardIntent('hiring_requests.review'); if ($guard) { return $guard; }
        $payload = $this->inputData(); $id = $this->payloadId($payload, array('id','request_id'));
        list(, $error) = $this->loadHiringRequestWithAccess($id); if ($error) { return $error; }
        return $this->safeJson(function () use ($payload,$id) {
            return array('row' => (new HiringRequestWorkflowService())->saveIntake($this->getHrmsBrandId(), $id, $this->getHrmsUserId(), $payload));
        }, 'Hiring intake saved.');
    }

    public function completeHiringIntake()
    {
        $guard = $this->guardIntent('hiring_requests.review'); if ($guard) { return $guard; }
        $payload = $this->inputData(); $id = $this->payloadId($payload, array('id','request_id'));
        list(, $error) = $this->loadHiringRequestWithAccess($id); if ($error) { return $error; }
        return $this->safeJson(function () use ($payload,$id) {
            return array('row' => (new HiringRequestWorkflowService())->completeIntake($this->getHrmsBrandId(), $id, $this->getHrmsUserId(), $payload));
        }, 'Hiring intake completed.');
    }

    public function convertHiringRequestToJob()
    {
        $guard = $this->guardIntent('jobs.manage'); if ($guard) { return $guard; }
        $payload = $this->inputData(); $id = $this->payloadId($payload, array('id','request_id'));
        list(, $error) = $this->loadHiringRequestWithAccess($id); if ($error) { return $error; }
        return $this->safeJson(function () use ($payload,$id) {
            return (new JobOpeningService())->convertFromRequest($this->getHrmsBrandId(), $id, $this->getHrmsUserId(), $payload);
        }, 'Hiring request converted to job opening.');
    }

    public function workforceContext()
    {
        $guard = $this->guardIntent('workforce.view'); if ($guard) { return $guard; }
        return $this->safeJson(function () {
            $get = $this->request->getGet(); $get = is_array($get) ? $get : array();
            return (new WorkforcePlanningService())->getWorkforceContextForScope($this->getHrmsBrandId(), array(
                'branch_id' => $get['branch_id'] ?? ($get['branch'] ?? 0),
                'department_id' => $get['department_id'] ?? ($get['dept'] ?? 0),
                'designation_id' => $get['designation_id'] ?? ($get['desig'] ?? 0),
                'employment_type' => $get['employment_type'] ?? ($get['employment'] ?? 'full_time'),
                'vacancies' => $get['vacancies'] ?? 1,
            ), $this->payloadId($get, array('exclude_request_id','request_id')));
        }, 'Workforce context loaded.');
    }

    public function applyWorkforcePlanIncrease()
    {
        $guard = $this->guardIntent('workforce.manage'); if ($guard) { return $guard; }
        return $this->safeJson(function () {
            return array('row' => (new WorkforcePlanningService())->applyPlanIncrease($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->inputData()));
        }, 'Workforce Plan increase applied.');
    }

    public function jobs()
    {
        $guard = $this->guardIntent('jobs.view'); if ($guard) { return $guard; }
        return $this->safeJson(function () {
            return array('rows' => $this->jobsModel->getJobs($this->getHrmsBrandId(), $this->request->getGet()));
        }, 'Job openings loaded.');
    }

    public function createJob()
    {
        $guard = $this->guardIntent('jobs.unplanned'); if ($guard) { return $guard; }
        return $this->safeJson(function () {
            $payload = $this->inputData();
            if (!empty($payload['hiring_request_id'])) {
                return (new JobOpeningService())->convertFromRequest($this->getHrmsBrandId(), (int) $payload['hiring_request_id'], $this->getHrmsUserId(), $payload);
            }
            return array('row' => (new JobOpeningService())->createUnplanned($this->getHrmsBrandId(), $this->getHrmsUserId(), $payload));
        }, 'Job opening created.');
    }

    public function createUnplannedJob()
    {
        $guard = $this->guardIntent('jobs.unplanned'); if ($guard) { return $guard; }
        return $this->safeJson(function () {
            return array('row' => (new JobOpeningService())->createUnplanned($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->inputData()));
        }, 'Unplanned job opening created.');
    }

    public function updateJob()
    {
        $guard = $this->guardIntent('jobs.manage'); if ($guard) { return $guard; }
        return $this->safeJson(function () {
            $payload = $this->inputData();
            return array('row' => (new JobOpeningService())->updateJobControlled($this->getHrmsBrandId(), (int) ($payload['id'] ?? $payload['job_id'] ?? 0), $this->getHrmsUserId(), $payload));
        }, 'Job opening updated.');
    }

    public function changeJobStatus()
    {
        $guard = $this->guardIntent('jobs.manage'); if ($guard) { return $guard; }
        return $this->safeJson(function () {
            $payload = $this->inputData();
            return array('row' => (new JobOpeningService())->changeStatusControlled($this->getHrmsBrandId(), (int) ($payload['id'] ?? $payload['job_id'] ?? 0), $this->getHrmsUserId(), (string) ($payload['status'] ?? ''), $payload));
        }, 'Job status updated.');
    }

    public function jobSourceLinksView()
    {
        $guard = $this->guardIntent('sourcing.view'); if ($guard) { return $guard; }
        return $this->safeJson(function () {
            $get = $this->request->getGet(); $get = is_array($get) ? $get : array();
            $jobId = $this->payloadId($get, array('job_id','id'));
            return array('job_id' => $jobId, 'links' => $this->jobsModel->getJobSourceLinks($this->getHrmsBrandId(), $jobId));
        }, 'External apply links loaded.');
    }

    public function jobSourceLinks()
    {
        $guard = $this->guardIntent('sourcing.manage'); if ($guard) { return $guard; }
        return $this->safeJson(function () {
            $payload = $this->inputData(); $jobId = $this->payloadId($payload, array('job_id','id'));
            return array('job_id' => $jobId, 'links' => $this->jobsModel->getOrCreateJobSourceLinks($this->getHrmsBrandId(), $jobId, $this->getHrmsUserId(), $payload));
        }, 'External apply links loaded.');
    }
}
