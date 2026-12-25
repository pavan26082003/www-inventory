<?php

namespace Api\V1\HRMS\EmployeeRelationsV2;

use App\Models\HRMS\EmployeeRelationsV2\EmployeeRelationsV2Model;
use App\Services\HRMS\EmployeeRelationsV2\EmployeeRelationsWorkflowService;
use App\Services\HRMS\EmployeeRelationsV2\EmployeeRelationsInvestigationService;
use App\Services\HRMS\EmployeeRelationsV2\EmployeeRelationsResolutionService;
use App\Services\HRMS\EmployeeRelationsV2\EmployeeRelationsActionService;
use App\Services\HRMS\EmployeeRelationsV2\EmployeeRelationsRequestIntakeService;

/** Employee Relations V2 API — Open -> Resolved -> Closed. */
class EmployeeRelationsV2ApiController extends EmployeeRelationsV2BaseApiController
{
    /** @var EmployeeRelationsV2Model */
    private $model;
    /** @var EmployeeRelationsWorkflowService */
    private $workflow;
    /** @var EmployeeRelationsInvestigationService */
    private $investigation;
    /** @var EmployeeRelationsResolutionService */
    private $resolution;
    /** @var EmployeeRelationsActionService */
    private $actions;
    /** @var EmployeeRelationsRequestIntakeService */
    private $requestIntake;

    public function __construct()
    {
        parent::__construct();
        $this->model = new EmployeeRelationsV2Model();
        $this->workflow = new EmployeeRelationsWorkflowService($this->model);
        $this->investigation = new EmployeeRelationsInvestigationService($this->model);
        $this->resolution = new EmployeeRelationsResolutionService($this->model);
        $this->actions = new EmployeeRelationsActionService($this->model);
        $this->requestIntake = new EmployeeRelationsRequestIntakeService($this->model);
    }

    public function cases()
    {
        $guard = $this->guardIntent('view'); if ($guard) { return $guard; }
        return $this->safeJson(function () {
            return array('rows' => $this->model->listCases($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->scopeMode(), (array) $this->request->getGet()));
        }, 'Employee Relations V2 cases loaded.');
    }

    public function caseDetail($caseId)
    {
        $guard = $this->guardIntent('view'); if ($guard) { return $guard; }
        return $this->safeJson(function () use ($caseId) {
            $case = $this->model->getCase($this->getHrmsBrandId(), (int) $caseId, $this->getHrmsUserId(), $this->scopeMode());
            if (empty($case)) { throw new \InvalidArgumentException('Employee Relations case was not found.'); }
            return array('case' => $case);
        }, 'Employee Relations V2 case loaded.');
    }

    public function people()
    {
        $guard = $this->guardIntent('view'); if ($guard) { return $guard; }
        return $this->safeJson(function () {
            return array('rows' => $this->model->peopleLookups($this->getHrmsBrandId(), trim((string) $this->request->getGet('q'))));
        }, 'People loaded.');
    }

    public function requests()
    {
        $guard = $this->guardIntent('intake'); if ($guard) { return $guard; }
        return $this->safeJson(function () {
            return array('rows' => $this->requestIntake->listOpen($this->getHrmsBrandId(), 100));
        }, 'Employee Relations requests loaded.');
    }

    public function requestDetail($requestId)
    {
        $guard = $this->guardIntent('intake'); if ($guard) { return $guard; }
        return $this->safeJson(function () use ($requestId) {
            $row = $this->requestIntake->getRequest($this->getHrmsBrandId(), (int) $requestId);
            if (empty($row)) { throw new \InvalidArgumentException('Employee Relations request was not found.'); }
            return array('request' => $row);
        }, 'Employee Relations request loaded.');
    }

    public function takeRequest($requestId)
    {
        $guard = $this->guardIntent('intake'); if ($guard) { return $guard; }
        return $this->safeJson(function () use ($requestId) {
            $payload = $this->inputData();
            return $this->requestIntake->takeIntoEmployeeRelations($this->getHrmsContext(), (int) $requestId, (string) ($payload['note'] ?? ''));
        }, 'Request taken into Employee Relations V2.');
    }

    public function returnRequest($requestId)
    {
        $guard = $this->guardIntent('intake'); if ($guard) { return $guard; }
        return $this->safeJson(function () use ($requestId) {
            $payload = $this->inputData();
            return array('request' => $this->requestIntake->returnForInformation($this->getHrmsContext(), (int) $requestId, (string) ($payload['reason'] ?? ($payload['note'] ?? ''))));
        }, 'Request returned for information.');
    }

    public function rejectRequest($requestId)
    {
        $guard = $this->guardIntent('intake'); if ($guard) { return $guard; }
        return $this->safeJson(function () use ($requestId) {
            $payload = $this->inputData();
            return array('request' => $this->requestIntake->rejectRequest($this->getHrmsContext(), (int) $requestId, (string) ($payload['reason'] ?? ($payload['note'] ?? ''))));
        }, 'Employee Relations request closed.');
    }

    public function createCase()
    {
        $guard = $this->guardIntent('intake'); if ($guard) { return $guard; }
        return $this->safeJson(function () {
            return array('case' => $this->workflow->create($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->inputData()));
        }, 'Employee Relations case opened.');
    }

    public function addPerson($caseId)
    {
        $guard = $this->guardIntent('investigate'); if ($guard) { return $guard; }
        return $this->safeJson(function () use ($caseId) {
            return array('person' => $this->investigation->addPerson($this->getHrmsBrandId(), (int) $caseId, $this->getHrmsUserId(), $this->inputData()));
        }, 'Person added to Employee Relations case.');
    }

    public function addEntry($caseId)
    {
        $guard = $this->guardIntent('investigate'); if ($guard) { return $guard; }
        return $this->safeJson(function () use ($caseId) {
            return array('entry' => $this->investigation->addEntry($this->getHrmsBrandId(), (int) $caseId, $this->getHrmsUserId(), $this->inputData()));
        }, 'Investigation entry recorded.');
    }

    public function saveResolution($caseId)
    {
        $guard = $this->guardIntent('decide'); if ($guard) { return $guard; }
        return $this->safeJson(function () use ($caseId) {
            return array('resolution' => $this->resolution->save($this->getHrmsBrandId(), (int) $caseId, $this->getHrmsUserId(), $this->inputData()));
        }, 'Resolution saved.');
    }

    public function addAction($caseId)
    {
        $guard = $this->guardIntent('actions'); if ($guard) { return $guard; }
        return $this->safeJson(function () use ($caseId) {
            return array('action' => $this->actions->add($this->getHrmsBrandId(), (int) $caseId, $this->getHrmsUserId(), $this->inputData()));
        }, 'Follow-up action added.');
    }

    public function updateAction($actionId)
    {
        $guard = $this->guardIntent('actions'); if ($guard) { return $guard; }
        return $this->safeJson(function () use ($actionId) {
            return array('action' => $this->actions->update($this->getHrmsBrandId(), (int) $actionId, $this->getHrmsUserId(), $this->inputData()));
        }, 'Follow-up action updated.');
    }

    public function resolveCase($caseId)
    {
        $guard = $this->guardIntent('decide'); if ($guard) { return $guard; }
        return $this->safeJson(function () use ($caseId) {
            return array('case' => $this->resolution->resolve($this->getHrmsBrandId(), (int) $caseId, $this->getHrmsUserId()));
        }, 'Employee Relations case resolved.');
    }

    public function closeCase($caseId)
    {
        $guard = $this->guardIntent('decide'); if ($guard) { return $guard; }
        return $this->safeJson(function () use ($caseId) {
            return array('case' => $this->resolution->close($this->getHrmsBrandId(), (int) $caseId, $this->getHrmsUserId()));
        }, 'Employee Relations case closed.');
    }

    public function holdCase($caseId)
    {
        $guard = $this->guardIntent('investigate'); if ($guard) { return $guard; }
        return $this->safeJson(function () use ($caseId) {
            $p = $this->inputData();
            return array('case' => $this->workflow->hold($this->getHrmsBrandId(), (int) $caseId, $this->getHrmsUserId(), (string) ($p['reason'] ?? '')));
        }, 'Employee Relations case put on hold.');
    }

    public function resumeCase($caseId)
    {
        $guard = $this->guardIntent('investigate'); if ($guard) { return $guard; }
        return $this->safeJson(function () use ($caseId) {
            return array('case' => $this->workflow->resume($this->getHrmsBrandId(), (int) $caseId, $this->getHrmsUserId()));
        }, 'Employee Relations case resumed.');
    }

    public function cancelCase($caseId)
    {
        $guard = $this->guardIntent('intake'); if ($guard) { return $guard; }
        return $this->safeJson(function () use ($caseId) {
            $p = $this->inputData();
            return array('case' => $this->workflow->cancel($this->getHrmsBrandId(), (int) $caseId, $this->getHrmsUserId(), (string) ($p['reason'] ?? '')));
        }, 'Employee Relations case cancelled.');
    }

    /**
     * Start / link Exit Management V2 from an ER resolution outcome of exit_process.
     */
    public function startExitProcess($caseId)
    {
        $guard = $this->guardIntent('decide');
        if ($guard) {
            return $guard;
        }

        $permissions = $this->getHrmsPermissions();
        $canCreateExit = \App\Services\HRMS\ExitManagement\ExitPermissionResolver::can($permissions, 'exit.cases.create')
            || \App\Services\HRMS\ExitManagement\ExitPermissionResolver::can($permissions, 'exit.manage')
            || in_array('*', $permissions, true);
        if (!$canCreateExit) {
            return $this->hrmsJsonError('You do not have permission to create Exit Management cases.', 403);
        }

        return $this->safeJson(function () use ($caseId) {
            $result = $this->model->startExitProcess(
                $this->getHrmsBrandId(),
                (int) $caseId,
                $this->getHrmsUserId(),
                $this->inputData()
            );
            return $result;
        }, 'Exit Management V2 case linked from Employee Relations.');
    }
}
