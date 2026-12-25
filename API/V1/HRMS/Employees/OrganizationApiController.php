<?php

namespace Api\V1\HRMS\Employees;

use App\Services\HRMS\Employees\OrganizationService;

/**
 * Organization Management V1 API (org units tree CRUD).
 * Gate order: Permission → Brand → Scope → Business Rule.
 * Never authorizes via posted brand_id.
 * PHP 7.4 compatible.
 */
class OrganizationApiController extends EmployeeBaseApiController
{
    /** @var OrganizationService */
    protected $organizationService;

    public function __construct()
    {
        parent::__construct();
        $this->organizationService = new OrganizationService(null, null, $this->identityResolver, $this->employeeModel);
    }

    public function page()
    {
        $guard = $this->guardEmployeeIntent('organization.view');
        if ($guard) {
            return $guard;
        }

        $brandId = $this->requireBrandId();
        $data = $this->organizationService->getWorkspaceData($brandId);
        $viewData = $this->getHrmsBaseViewData(array_merge($data, array(
            'page_title' => 'Organization',
            'active_page' => 'employee-organization',
            'module_key' => 'employees',
            'api_base' => function_exists('site_url') ? site_url('hrms/admin/employees/organization') : '/hrms/admin/employees/organization',
        )));
        return $this->renderHrmsPartial('employees/organization', $viewData);
    }

    public function data()
    {
        $guard = $this->guardEmployeeIntent('organization.view');
        if ($guard) {
            return $guard;
        }
        return $this->hrmsJsonSuccess(
            $this->organizationService->getWorkspaceData($this->requireBrandId()),
            'Organization workspace loaded.'
        );
    }

    public function summary()
    {
        $guard = $this->guardEmployeeIntent('organization.view');
        if ($guard) {
            return $guard;
        }
        return $this->hrmsJsonSuccess(
            $this->organizationService->getSummary($this->requireBrandId()),
            'Organization summary loaded.'
        );
    }

    public function tree()
    {
        $guard = $this->guardEmployeeIntent('organization.view');
        if ($guard) {
            return $guard;
        }
        $filters = $this->orgFiltersFromRequest();
        return $this->hrmsJsonSuccess(
            $this->organizationService->getTree($this->requireBrandId(), $filters),
            'Organization tree loaded.'
        );
    }

    public function units()
    {
        $guard = $this->guardEmployeeIntent('organization.view');
        if ($guard) {
            return $guard;
        }
        $filters = $this->orgFiltersFromRequest();
        return $this->hrmsJsonSuccess(
            $this->organizationService->listUnits($this->requireBrandId(), $filters),
            'Organization units loaded.'
        );
    }

    public function unitDetails($unitId = 0)
    {
        $guard = $this->guardEmployeeIntent('organization.view');
        if ($guard) {
            return $guard;
        }
        $unitId = (int) $unitId;
        if ($unitId <= 0) {
            $data = $this->getRequestData();
            $unitId = $this->postedId($data, array('unit_id', 'id'));
        }
        $result = $this->organizationService->getUnitDetails($this->requireBrandId(), $unitId);
        if (empty($result['found'])) {
            return $this->hrmsJsonError((string) ($result['message'] ?? 'Unit not found.'), 404);
        }
        return $this->hrmsJsonSuccess($result, 'Organization unit loaded.');
    }

    public function store()
    {
        $guard = $this->guardEmployeeIntent('organization.manage');
        if ($guard) {
            return $guard;
        }
        $data = $this->getRequestData();
        unset($data['brand_id']);
        $result = $this->organizationService->createUnit(
            $this->requireBrandId(),
            $data,
            (int) $this->getHrmsUserId()
        );
        if (empty($result['success'])) {
            return $this->hrmsJsonError((string) ($result['message'] ?? 'Create failed.'), 422, $result);
        }
        return $this->hrmsJsonSuccess($result, (string) $result['message']);
    }

    public function update($unitId = 0)
    {
        $guard = $this->guardEmployeeIntent('organization.manage');
        if ($guard) {
            return $guard;
        }
        $data = $this->getRequestData();
        $unitId = (int) $unitId > 0 ? (int) $unitId : $this->postedId($data, array('unit_id', 'id'));
        unset($data['brand_id'], $data['parent_id']);
        $result = $this->organizationService->updateUnit(
            $this->requireBrandId(),
            $unitId,
            $data,
            (int) $this->getHrmsUserId()
        );
        if (empty($result['success'])) {
            return $this->hrmsJsonError((string) ($result['message'] ?? 'Update failed.'), 422, $result);
        }
        return $this->hrmsJsonSuccess($result, (string) $result['message']);
    }

    public function move($unitId = 0)
    {
        $guard = $this->guardEmployeeIntent('organization.manage');
        if ($guard) {
            return $guard;
        }
        $data = $this->getRequestData();
        $unitId = (int) $unitId > 0 ? (int) $unitId : $this->postedId($data, array('unit_id', 'id'));
        unset($data['brand_id']);
        $result = $this->organizationService->moveUnit(
            $this->requireBrandId(),
            $unitId,
            $data,
            (int) $this->getHrmsUserId()
        );
        if (empty($result['success'])) {
            return $this->hrmsJsonError((string) ($result['message'] ?? 'Move failed.'), 422, $result);
        }
        return $this->hrmsJsonSuccess($result, (string) $result['message']);
    }

    public function assignHead($unitId = 0)
    {
        $guard = $this->guardEmployeeIntent('organization.manage');
        if ($guard) {
            return $guard;
        }
        $data = $this->getRequestData();
        $unitId = (int) $unitId > 0 ? (int) $unitId : $this->postedId($data, array('unit_id', 'id'));
        unset($data['brand_id']);
        $result = $this->organizationService->assignHead(
            $this->requireBrandId(),
            $unitId,
            $data,
            (int) $this->getHrmsUserId()
        );
        if (empty($result['success'])) {
            return $this->hrmsJsonError((string) ($result['message'] ?? 'Head assignment failed.'), 422, $result);
        }
        return $this->hrmsJsonSuccess($result, (string) $result['message']);
    }

    public function activate($unitId = 0)
    {
        return $this->setStatusAction($unitId, 'active');
    }

    public function deactivate($unitId = 0)
    {
        return $this->setStatusAction($unitId, 'inactive');
    }

    public function bootstrapStatus()
    {
        $guard = $this->guardEmployeeIntent('organization.view');
        if ($guard) {
            return $guard;
        }
        return $this->hrmsJsonSuccess(
            $this->organizationService->bootstrapStatus($this->requireBrandId()),
            'Department bootstrap status loaded.'
        );
    }

    public function bootstrapDepartments()
    {
        $guard = $this->guardEmployeeIntent('organization.manage');
        if ($guard) {
            return $guard;
        }
        $data = $this->getRequestData();
        $apply = !empty($data['confirm_apply']) || !empty($data['apply']);
        $result = $this->organizationService->bootstrapDepartments(
            $this->requireBrandId(),
            (int) $this->getHrmsUserId(),
            array('apply' => $apply)
        );
        if (empty($result['success']) && !empty($result['errors'])) {
            return $this->hrmsJsonError((string) ($result['message'] ?? 'Bootstrap completed with errors.'), 422, $result);
        }
        return $this->hrmsJsonSuccess($result, (string) ($result['message'] ?? 'Bootstrap complete.'));
    }

    public function reporting()
    {
        $guard = $this->guardEmployeeIntent('organization.view');
        if ($guard) {
            return $guard;
        }
        return $this->hrmsJsonSuccess(
            $this->organizationService->getReportingSummary($this->requireBrandId()),
            'Organization reporting summary loaded.'
        );
    }

    /**
     * @return mixed
     */
    private function setStatusAction($unitId, string $status)
    {
        $guard = $this->guardEmployeeIntent('organization.manage');
        if ($guard) {
            return $guard;
        }
        $data = $this->getRequestData();
        $unitId = (int) $unitId > 0 ? (int) $unitId : $this->postedId($data, array('unit_id', 'id'));
        $result = $this->organizationService->setStatus(
            $this->requireBrandId(),
            $unitId,
            $status,
            (int) $this->getHrmsUserId(),
            trim((string) ($data['reason'] ?? ''))
        );
        if (empty($result['success'])) {
            return $this->hrmsJsonError((string) ($result['message'] ?? 'Status update failed.'), 422, $result);
        }
        return $this->hrmsJsonSuccess($result, (string) $result['message']);
    }

    /**
     * @return array
     */
    private function orgFiltersFromRequest(): array
    {
        $get = $this->request->getGet();
        $payload = is_array($get) ? $get : array();
        $post = $this->getRequestData();
        if (is_array($post)) {
            $payload = array_merge($payload, $post);
        }
        $filters = array();
        if (!empty($payload['q'])) {
            $filters['q'] = trim((string) $payload['q']);
        }
        if (!empty($payload['status'])) {
            $filters['status'] = (string) $payload['status'];
        }
        if (!empty($payload['unit_type'])) {
            $filters['unit_type'] = (string) $payload['unit_type'];
        }
        if (isset($payload['branch_id']) && trim((string) $payload['branch_id']) !== '') {
            $filters['branch_id'] = (string) $payload['branch_id'];
        }
        // Never trust posted brand_id for filtering scope.
        unset($payload['brand_id']);
        return $filters;
    }
}
