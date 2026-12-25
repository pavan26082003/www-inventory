<?php

namespace Api\V1\HRMS\Employees;

use App\Services\HRMS\Employees\EmployeeAssignmentService;
use App\Services\HRMS\Employees\PositionService;
use App\Services\HRMS\Employees\WorkforceAuthorityService;
use App\Services\HRMS\Employees\WorkforceDemandService;
use App\Services\HRMS\Employees\WorkforceReconciliationService;
use App\Services\HRMS\Employees\WorkforceService;

/**
 * Positions, Seats & Assignments V1 API + Workforce Reconciliation & Authority V1.
 * Never delegates to Recruitment HiringJobsApiController.
 * Gate order: Permission → Brand → Scope → Relationships → Business Rules.
 * PHP 7.4 compatible.
 */
class PositionsWorkforceApiController extends EmployeeBaseApiController
{
    /** @var WorkforceService */
    protected $workforceService;

    /** @var PositionService */
    protected $positionService;

    /** @var EmployeeAssignmentService */
    protected $assignmentService;

    /** @var WorkforceReconciliationService */
    protected $reconciliationService;

    /** @var WorkforceAuthorityService */
    protected $authorityService;

    /** @var WorkforceDemandService */
    protected $demandService;

    public function __construct()
    {
        parent::__construct();
        $this->positionService = new PositionService(null, null, $this->identityResolver);
        $this->assignmentService = new EmployeeAssignmentService(null, null, null, $this->identityResolver);
        $this->reconciliationService = new WorkforceReconciliationService(
            $this->employeeModel,
            $this->positionService,
            $this->assignmentService,
            null,
            null,
            $this->identityResolver
        );
        $this->authorityService = new WorkforceAuthorityService(null, $this->reconciliationService);
        $this->demandService = new WorkforceDemandService();
        $this->workforceService = new WorkforceService(
            $this->employeeModel,
            null,
            $this->positionService,
            $this->assignmentService,
            null,
            $this->authorityService,
            $this->reconciliationService,
            $this->demandService
        );
    }

    public function page()
    {
        $guard = $this->guardEmployeeIntent('workforce.view');
        if ($guard) {
            return $guard;
        }

        $data = $this->workforceService->getWorkspaceData($this->requireBrandId());
        $viewData = $this->getHrmsBaseViewData(array_merge($data, array(
            'page_title' => 'Positions & Workforce',
            'active_page' => 'employee-positions-workforce',
            'module_key' => 'employees',
        )));
        return $this->renderHrmsPartial('employees/positions-workforce', $viewData);
    }

    public function data()
    {
        $guard = $this->guardEmployeeIntent('workforce.view');
        if ($guard) {
            return $guard;
        }
        return $this->hrmsJsonSuccess(
            $this->workforceService->getWorkspaceData($this->requireBrandId()),
            'Positions & workforce data loaded.'
        );
    }

    public function positions()
    {
        $guard = $this->guardEmployeeIntent('workforce.view');
        if ($guard) {
            return $guard;
        }
        return $this->hrmsJsonSuccess(
            $this->positionService->listPositions($this->requireBrandId(), $this->filtersFromRequest()),
            'Positions loaded.'
        );
    }

    public function positionDetails($positionId = 0)
    {
        $guard = $this->guardEmployeeIntent('workforce.view');
        if ($guard) {
            return $guard;
        }
        $positionId = (int) $positionId;
        $result = $this->positionService->getPositionDetails($this->requireBrandId(), $positionId);
        if (empty($result['found'])) {
            return $this->hrmsJsonError((string) ($result['message'] ?? 'Not found.'), 404);
        }
        return $this->hrmsJsonSuccess($result, 'Position loaded.');
    }

    public function storePosition()
    {
        $guard = $this->guardEmployeeIntent('workforce.manage');
        if ($guard) {
            return $guard;
        }
        $data = $this->getRequestData();
        unset($data['brand_id']);
        $result = $this->positionService->createPosition($this->requireBrandId(), $data, (int) $this->getHrmsUserId());
        if (empty($result['success'])) {
            return $this->hrmsJsonError((string) ($result['message'] ?? 'Create failed.'), 422, $result);
        }
        return $this->hrmsJsonSuccess($result, (string) $result['message']);
    }

    public function updatePosition($positionId = 0)
    {
        $guard = $this->guardEmployeeIntent('workforce.manage');
        if ($guard) {
            return $guard;
        }
        $data = $this->getRequestData();
        $positionId = (int) $positionId > 0 ? (int) $positionId : $this->postedId($data, array('position_id', 'id'));
        unset($data['brand_id']);
        $result = $this->positionService->updatePosition($this->requireBrandId(), $positionId, $data, (int) $this->getHrmsUserId());
        if (empty($result['success'])) {
            return $this->hrmsJsonError((string) ($result['message'] ?? 'Update failed.'), 422, $result);
        }
        return $this->hrmsJsonSuccess($result, (string) $result['message']);
    }

    public function adjustHeadcount($positionId = 0)
    {
        $guard = $this->guardEmployeeIntent('workforce.manage');
        if ($guard) {
            return $guard;
        }
        $data = $this->getRequestData();
        $positionId = (int) $positionId > 0 ? (int) $positionId : $this->postedId($data, array('position_id', 'id'));
        $approved = (int) ($data['approved_headcount'] ?? -1);
        $result = $this->positionService->adjustApprovedHeadcount(
            $this->requireBrandId(),
            $positionId,
            $approved,
            (int) $this->getHrmsUserId(),
            trim((string) ($data['reason'] ?? ''))
        );
        if (empty($result['success'])) {
            return $this->hrmsJsonError((string) ($result['message'] ?? 'Headcount adjust failed.'), 422, $result);
        }
        return $this->hrmsJsonSuccess($result, (string) $result['message']);
    }

    public function freezePosition($positionId = 0)
    {
        return $this->setPositionStatus($positionId, 'frozen');
    }

    public function activatePosition($positionId = 0)
    {
        return $this->setPositionStatus($positionId, 'active');
    }

    public function deactivatePosition($positionId = 0)
    {
        return $this->setPositionStatus($positionId, 'inactive');
    }

    public function seats()
    {
        $guard = $this->guardEmployeeIntent('workforce.view');
        if ($guard) {
            return $guard;
        }
        $filters = $this->filtersFromRequest();
        $seats = $this->positionService->seats()->listSeats($this->requireBrandId(), $filters);
        return $this->hrmsJsonSuccess(array('seats' => $seats, 'filters' => $filters), 'Seats loaded.');
    }

    public function seatDetails($seatId = 0)
    {
        $guard = $this->guardEmployeeIntent('workforce.view');
        if ($guard) {
            return $guard;
        }
        $seat = $this->positionService->seats()->getSeat($this->requireBrandId(), (int) $seatId);
        if (empty($seat['id'])) {
            return $this->hrmsJsonError('Seat not found in the current brand.', 404);
        }
        return $this->hrmsJsonSuccess(array('seat' => $seat), 'Seat loaded.');
    }

    public function setSeatStatus($seatId = 0)
    {
        $guard = $this->guardEmployeeIntent('workforce.manage');
        if ($guard) {
            return $guard;
        }
        $data = $this->getRequestData();
        $seatId = (int) $seatId > 0 ? (int) $seatId : $this->postedId($data, array('seat_id', 'id'));
        $result = $this->positionService->setSeatControlStatus(
            $this->requireBrandId(),
            $seatId,
            (string) ($data['control_status'] ?? ''),
            (int) $this->getHrmsUserId(),
            trim((string) ($data['reason'] ?? ''))
        );
        if (empty($result['success'])) {
            return $this->hrmsJsonError((string) ($result['message'] ?? 'Seat status failed.'), 422, $result);
        }
        return $this->hrmsJsonSuccess($result, (string) $result['message']);
    }

    public function vacancies()
    {
        $guard = $this->guardEmployeeIntent('workforce.view');
        if ($guard) {
            return $guard;
        }
        return $this->hrmsJsonSuccess(
            $this->positionService->listVacancies($this->requireBrandId(), $this->filtersFromRequest()),
            'Vacancies loaded.'
        );
    }

    public function assign()
    {
        $guard = $this->guardEmployeeIntent('workforce.manage');
        if ($guard) {
            return $guard;
        }
        $data = $this->getRequestData();
        unset($data['brand_id']);
        $result = $this->assignmentService->assignPrimary($this->requireBrandId(), $data, (int) $this->getHrmsUserId());
        if (empty($result['success'])) {
            return $this->hrmsJsonError((string) ($result['message'] ?? 'Assign failed.'), 422, $result);
        }
        return $this->hrmsJsonSuccess($result, (string) $result['message']);
    }

    public function correctAssignment()
    {
        $guard = $this->guardEmployeeIntent('workforce.manage');
        if ($guard) {
            return $guard;
        }
        $data = $this->getRequestData();
        unset($data['brand_id']);
        $result = $this->assignmentService->correctPrimaryAssignment($this->requireBrandId(), $data, (int) $this->getHrmsUserId());
        if (empty($result['success'])) {
            return $this->hrmsJsonError((string) ($result['message'] ?? 'Correction failed.'), 422, $result);
        }
        return $this->hrmsJsonSuccess($result, (string) $result['message']);
    }

    public function endAssignment($assignmentId = 0)
    {
        $guard = $this->guardEmployeeIntent('workforce.manage');
        if ($guard) {
            return $guard;
        }
        $data = $this->getRequestData();
        $assignmentId = (int) $assignmentId > 0 ? (int) $assignmentId : $this->postedId($data, array('assignment_id', 'id'));
        $result = $this->assignmentService->endAssignment(
            $this->requireBrandId(),
            $assignmentId,
            (int) $this->getHrmsUserId(),
            trim((string) ($data['reason'] ?? ''))
        );
        if (empty($result['success'])) {
            return $this->hrmsJsonError((string) ($result['message'] ?? 'End failed.'), 422, $result);
        }
        return $this->hrmsJsonSuccess($result, (string) $result['message']);
    }

    public function migrationReview()
    {
        $guard = $this->guardEmployeeIntent('workforce.view');
        if ($guard) {
            return $guard;
        }
        return $this->hrmsJsonSuccess(
            $this->workforceService->getMigrationReview($this->requireBrandId()),
            'Migration review loaded.'
        );
    }

    public function bootstrap()
    {
        $guard = $this->guardEmployeeIntent('workforce.manage');
        if ($guard) {
            return $guard;
        }
        $result = $this->workforceService->bootstrapFromLegacy($this->requireBrandId(), (int) $this->getHrmsUserId());
        if (empty($result['success'])) {
            return $this->hrmsJsonError((string) ($result['message'] ?? 'Bootstrap failed.'), 422, $result);
        }
        return $this->hrmsJsonSuccess($result, (string) $result['message']);
    }

    public function reconciliation()
    {
        $guard = $this->guardEmployeeIntent('workforce.view');
        if ($guard) {
            return $guard;
        }
        return $this->hrmsJsonSuccess(
            $this->reconciliationService->reconcile($this->requireBrandId()),
            'Workforce reconciliation loaded.'
        );
    }

    public function readiness()
    {
        $guard = $this->guardEmployeeIntent('workforce.view');
        if ($guard) {
            return $guard;
        }
        return $this->hrmsJsonSuccess(
            $this->reconciliationService->assessReadiness($this->requireBrandId()),
            'Workforce readiness assessed.'
        );
    }

    public function authorityStatus()
    {
        $guard = $this->guardEmployeeIntent('workforce.view');
        if ($guard) {
            return $guard;
        }
        return $this->hrmsJsonSuccess(
            $this->authorityService->getStatus($this->requireBrandId()),
            'Workforce authority status loaded.'
        );
    }

    public function activateAuthority()
    {
        $guard = $this->guardEmployeeIntent('workforce.authority.manage');
        if ($guard) {
            return $guard;
        }
        $data = $this->getRequestData();
        // Posted brand_id is ignored; authority brand comes from session only.
        unset($data['brand_id']);
        $confirmed = !empty($data['confirmed']) && (
            $data['confirmed'] === true
            || $data['confirmed'] === 1
            || $data['confirmed'] === '1'
            || strtolower((string) $data['confirmed']) === 'true'
            || strtolower((string) $data['confirmed']) === 'yes'
        );
        $result = $this->authorityService->activatePositions(
            $this->requireBrandId(),
            (int) $this->getHrmsUserId(),
            trim((string) ($data['reason'] ?? '')),
            $confirmed
        );
        if (empty($result['success'])) {
            return $this->hrmsJsonError((string) ($result['message'] ?? 'Activation failed.'), 422, $result);
        }
        return $this->hrmsJsonSuccess($result, (string) $result['message']);
    }

    public function rollbackAuthority()
    {
        $guard = $this->guardEmployeeIntent('workforce.authority.manage');
        if ($guard) {
            return $guard;
        }
        $data = $this->getRequestData();
        unset($data['brand_id']);
        $confirmed = !empty($data['confirmed']) && (
            $data['confirmed'] === true
            || $data['confirmed'] === 1
            || $data['confirmed'] === '1'
            || strtolower((string) $data['confirmed']) === 'true'
            || strtolower((string) $data['confirmed']) === 'yes'
        );
        $result = $this->authorityService->rollbackToLegacy(
            $this->requireBrandId(),
            (int) $this->getHrmsUserId(),
            trim((string) ($data['reason'] ?? '')),
            $confirmed
        );
        if (empty($result['success'])) {
            return $this->hrmsJsonError((string) ($result['message'] ?? 'Rollback failed.'), 422, $result);
        }
        return $this->hrmsJsonSuccess($result, (string) $result['message']);
    }

    public function demand()
    {
        $guard = $this->guardEmployeeIntent('workforce.view');
        if ($guard) {
            return $guard;
        }
        $force = $this->request->getGet('source');
        $forceSource = null;
        if ($force === 'legacy_headcount' || $force === 'positions') {
            $forceSource = (string) $force;
        }
        return $this->hrmsJsonSuccess(
            $this->demandService->getDemand($this->requireBrandId(), $forceSource),
            'Canonical workforce demand loaded.'
        );
    }

    public function mapEmployee()
    {
        $guard = $this->guardEmployeeIntent('workforce.reconcile');
        if ($guard) {
            return $guard;
        }
        $data = $this->getRequestData();
        unset($data['brand_id']);
        $result = $this->reconciliationService->mapEmployee($this->requireBrandId(), $data, (int) $this->getHrmsUserId());
        if (empty($result['success'])) {
            return $this->hrmsJsonError((string) ($result['message'] ?? 'Map failed.'), 422, $result);
        }
        return $this->hrmsJsonSuccess($result, (string) ($result['message'] ?? 'Mapped.'));
    }

    public function createMissingPosition()
    {
        $guard = $this->guardEmployeeIntent('workforce.reconcile');
        if ($guard) {
            return $guard;
        }
        $data = $this->getRequestData();
        unset($data['brand_id']);
        $result = $this->reconciliationService->createMissingPosition($this->requireBrandId(), $data, (int) $this->getHrmsUserId());
        if (empty($result['success'])) {
            return $this->hrmsJsonError((string) ($result['message'] ?? 'Create failed.'), 422, $result);
        }
        return $this->hrmsJsonSuccess($result, (string) ($result['message'] ?? 'Position created.'));
    }

    public function reconcileAdjustHeadcount()
    {
        $guard = $this->guardEmployeeIntent('workforce.reconcile');
        if ($guard) {
            return $guard;
        }
        $data = $this->getRequestData();
        unset($data['brand_id']);
        $result = $this->reconciliationService->adjustHeadcount(
            $this->requireBrandId(),
            (int) ($data['position_id'] ?? 0),
            (int) ($data['approved_headcount'] ?? -1),
            trim((string) ($data['reason'] ?? '')),
            (int) $this->getHrmsUserId()
        );
        if (empty($result['success'])) {
            return $this->hrmsJsonError((string) ($result['message'] ?? 'Adjust failed.'), 422, $result);
        }
        return $this->hrmsJsonSuccess($result, (string) ($result['message'] ?? 'Headcount adjusted.'));
    }

    public function acceptException()
    {
        $guard = $this->guardEmployeeIntent('workforce.reconcile');
        if ($guard) {
            return $guard;
        }
        $data = $this->getRequestData();
        unset($data['brand_id']);
        $result = $this->reconciliationService->acceptException(
            $this->requireBrandId(),
            (int) ($data['employee_id'] ?? 0),
            trim((string) ($data['reason'] ?? '')),
            (int) $this->getHrmsUserId(),
            trim((string) ($data['exception_type'] ?? 'unmapped_employee'))
        );
        if (empty($result['success'])) {
            return $this->hrmsJsonError((string) ($result['message'] ?? 'Exception failed.'), 422, $result);
        }
        return $this->hrmsJsonSuccess($result, (string) ($result['message'] ?? 'Exception accepted.'));
    }

    /**
     * @return mixed
     */
    private function setPositionStatus($positionId, string $status)
    {
        $guard = $this->guardEmployeeIntent('workforce.manage');
        if ($guard) {
            return $guard;
        }
        $data = $this->getRequestData();
        $positionId = (int) $positionId > 0 ? (int) $positionId : $this->postedId($data, array('position_id', 'id'));
        $result = $this->positionService->setStatus(
            $this->requireBrandId(),
            $positionId,
            $status,
            (int) $this->getHrmsUserId(),
            trim((string) ($data['reason'] ?? ''))
        );
        if (empty($result['success'])) {
            return $this->hrmsJsonError((string) ($result['message'] ?? 'Status failed.'), 422, $result);
        }
        return $this->hrmsJsonSuccess($result, (string) $result['message']);
    }

    /**
     * @return array
     */
    private function filtersFromRequest(): array
    {
        $get = $this->request->getGet();
        $payload = is_array($get) ? $get : array();
        $post = $this->getRequestData();
        if (is_array($post)) {
            $payload = array_merge($payload, $post);
        }
        $filters = array();
        foreach (array('q', 'status', 'control_status') as $k) {
            if (!empty($payload[$k])) {
                $filters[$k] = (string) $payload[$k];
            }
        }
        foreach (array('org_unit_id', 'position_id', 'branch_id') as $k) {
            if (!empty($payload[$k]) && (int) $payload[$k] > 0) {
                $filters[$k] = (int) $payload[$k];
            }
        }
        unset($payload['brand_id']);
        return $filters;
    }
}
