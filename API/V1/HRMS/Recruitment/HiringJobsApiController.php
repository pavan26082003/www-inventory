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
        if ($this->isRecruitmentWorkforceWritePath()) {
            return $this->retiredRecruitmentMutation(
                'Recruitment no longer edits approved headcount. Update approved headcount in Employee Master (Designations) instead. Capacity remains readable on Hiring Board.'
            );
        }
        $guard = $this->guardIntent('workforce.manage');
        if ($guard) {
            return $guard;
        }
        return $this->safeJson(function () {
            return array('row' => $this->workforcePlans->save($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->inputData()));
        }, 'Workforce Plan saved.');
    }

    public function updateWorkforcePlanStatus()
    {
        if ($this->isRecruitmentWorkforceWritePath()) {
            return $this->retiredRecruitmentMutation(
                'Recruitment workforce-plan status changes are retired. Manage approved headcount in Employee Master.'
            );
        }
        $guard = $this->guardIntent('workforce.manage');
        if ($guard) {
            return $guard;
        }
        return $this->safeJson(function () {
            $payload = $this->inputData();
            return array('row' => $this->workforcePlans->updateStatus(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('id', 'plan_id')),
                (string) ($payload['status'] ?? 'inactive'),
                $this->getHrmsUserId()
            ));
        }, 'Workforce Plan status updated.');
    }

    /** Recruitment /workforce-plan/* writes are retired; Employee Master headcount-plan routes remain active. */
    private function isRecruitmentWorkforceWritePath(): bool
    {
        $path = '';
        try {
            $uri = $this->request->getUri();
            $path = $uri ? (string) $uri->getPath() : '';
        } catch (\Throwable $e) {
            $path = (string) ($this->request->getPath() ?? '');
        }
        $path = strtolower(str_replace('\\', '/', $path));
        return strpos($path, '/recruitment/workforce-plan') !== false;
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
                    // Mutating Hiring Request workflow is retired; keep read-only historical access.
                    'can_create' => false,
                    'can_review' => false,
                    'can_approve' => false,
                    'can_cancel' => false,
                    'can_restore' => false,
                    'can_manage_jobs' => RecruitmentPermissionResolver::can($permissions, 'jobs.manage'),
                    'historical_read_only' => true,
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
        return $this->retiredHiringRequestMutation();
    }

    public function updateHiringRequestDraft()
    {
        return $this->retiredHiringRequestMutation();
    }

    public function submitHiringRequest()
    {
        return $this->retiredHiringRequestMutation();
    }

    public function startReviewHiringRequest()
    {
        return $this->retiredHiringRequestMutation();
    }

    public function returnHiringRequest()
    {
        return $this->retiredHiringRequestMutation();
    }

    public function approveHiringRequest()
    {
        return $this->retiredHiringRequestMutation();
    }

    public function rejectHiringRequest()
    {
        return $this->retiredHiringRequestMutation();
    }

    public function cancelHiringRequest()
    {
        return $this->retiredHiringRequestMutation();
    }

    public function reopenHiringRequest()
    {
        return $this->retiredHiringRequestMutation();
    }

    public function restoreCancelledHiringRequest()
    {
        return $this->retiredHiringRequestMutation();
    }

    public function requestChangeHiringRequest()
    {
        return $this->retiredHiringRequestMutation();
    }

    public function saveHiringIntake()
    {
        return $this->retiredHiringRequestMutation();
    }

    public function completeHiringIntake()
    {
        return $this->retiredHiringRequestMutation();
    }

    public function convertHiringRequestToJob()
    {
        return $this->retiredRecruitmentMutation(
            'Converting Hiring Requests into jobs is retired. Open jobs from approved Employee Master capacity on the Hiring Board. Historical request-linked jobs remain readable.'
        );
    }

    private function retiredHiringRequestMutation()
    {
        return $this->retiredRecruitmentMutation(
            'Hiring Requests are retired from active Recruitment. Open jobs from approved Employee Master capacity on the Hiring Board. Historical request records remain available for audit.'
        );
    }

    public function workforceContext()
    {
        $guard = $this->guardIntent('workforce.view'); if ($guard) { return $guard; }
        return $this->safeJson(function () {
            $get = $this->request->getGet(); $get = is_array($get) ? $get : array();
            return (new WorkforcePlanningService())->getWorkforceContextForScope($this->getHrmsBrandId(), array(
                'branch_id' => $get['branch_id'] ?? ($get['branch'] ?? ''),
                'department_id' => $get['department_id'] ?? ($get['dept'] ?? 0),
                'designation_id' => $get['designation_id'] ?? ($get['desig'] ?? 0),
                'employment_type' => $get['employment_type'] ?? ($get['employment'] ?? 'full_time'),
                'vacancies' => $get['vacancies'] ?? 1,
            ), $this->payloadId($get, array('exclude_request_id','request_id')));
        }, 'Workforce context loaded.');
    }

    public function applyWorkforcePlanIncrease()
    {
        return $this->retiredRecruitmentMutation(
            'Recruitment plan-increase writes are retired. Update approved headcount in Employee Master before opening additional positions.'
        );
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
        return $this->retiredRecruitmentMutation(
            'Unplanned / exception job creation is retired. Use create-from-capacity (Hiring Board Open Job) so openings consume approved Employee Master capacity only.'
        );
    }

    public function createCapacityJob()
    {
        $guard = $this->guardIntent('jobs.manage'); if ($guard) { return $guard; }
        return $this->safeJson(function () {
            return array('row' => (new JobOpeningService())->createFromApprovedCapacity(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->inputData()
            ));
        }, 'Job opening created from approved capacity.');
    }

    public function createUnplannedJob()
    {
        return $this->retiredRecruitmentMutation(
            'Unplanned job creation is retired. Open jobs only from approved Employee Master capacity, or update approved headcount in Employee Master first.'
        );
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
