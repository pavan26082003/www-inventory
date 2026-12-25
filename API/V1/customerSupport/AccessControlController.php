<?php

namespace Api\V1\customerSupport;

use App\Services\CustomerSupport\AccessControlService;

/**
 * Customer Support Access Control Controller.
 *
 * Roles, permissions and data scope management.
 * PHP 7.4.33 compatible.
 */
class AccessControlController extends CustomerSupportBaseController
{
    protected function service()
    {
        return new AccessControlService(
            $this->authorizationService
        );
    }


    protected function peopleFiltersFromRequest()
    {
        $roleState = strtolower(trim((string) $this->request->getGet('people_role_state')));

        if (!in_array($roleState, array('all', 'with_role', 'without_role'), true)) {
            $roleState = 'all';
        }

        $perPage = (int) $this->request->getGet('people_per_page');

        if (!in_array($perPage, array(10, 25, 50, 100), true)) {
            $perPage = 25;
        }

        return array(
            'q' => trim((string) $this->request->getGet('people_q')),
            'role_id' => max(0, (int) $this->request->getGet('people_role_id')),
            'team_id' => max(0, (int) $this->request->getGet('people_team_id')),
            'role_state' => $roleState,
            'page' => max(1, (int) $this->request->getGet('people_page')),
            'per_page' => $perPage
        );
    }

    protected function employeeFiltersFromRequest()
    {
        $access = strtolower(trim((string) $this->request->getGet('emp_access')));
        if (!in_array($access, array('all', 'not_granted', 'active', 'inactive', 'provisioned'), true)) {
            $access = 'all';
        }

        $perPage = (int) $this->request->getGet('emp_per_page');
        if (!in_array($perPage, array(10, 25, 50, 100), true)) {
            $perPage = 25;
        }

        return array(
            'q' => trim((string) $this->request->getGet('emp_q')),
            'access' => $access,
            'role_id' => max(0, (int) $this->request->getGet('emp_role_id')),
            'team_id' => max(0, (int) $this->request->getGet('emp_team_id')),
            'page' => max(1, (int) $this->request->getGet('emp_page')),
            'per_page' => $perPage
        );
    }

    protected function accessControlReturnUrl($anchor = '')
    {
        $roleState = strtolower(trim((string) $this->request->getPost('people_role_state')));

        if (!in_array($roleState, array('all', 'with_role', 'without_role'), true)) {
            $roleState = 'all';
        }

        $perPage = (int) $this->request->getPost('people_per_page');

        if (!in_array($perPage, array(10, 25, 50, 100), true)) {
            $perPage = 25;
        }

        $empAccess = strtolower(trim((string) $this->request->getPost('emp_access')));
        if (!in_array($empAccess, array('all', 'not_granted', 'active', 'inactive', 'provisioned'), true)) {
            $empAccess = 'all';
        }

        $empPerPage = (int) $this->request->getPost('emp_per_page');
        if (!in_array($empPerPage, array(10, 25, 50, 100), true)) {
            $empPerPage = 25;
        }

        $params = array(
            'people_q' => trim((string) $this->request->getPost('people_q')),
            'people_role_id' => max(0, (int) $this->request->getPost('people_role_id')),
            'people_team_id' => max(0, (int) $this->request->getPost('people_team_id')),
            'people_role_state' => $roleState,
            'people_page' => max(1, (int) $this->request->getPost('people_page')),
            'people_per_page' => $perPage,
            'emp_q' => trim((string) $this->request->getPost('emp_q')),
            'emp_access' => $empAccess,
            'emp_role_id' => max(0, (int) $this->request->getPost('emp_role_id')),
            'emp_team_id' => max(0, (int) $this->request->getPost('emp_team_id')),
            'emp_page' => max(1, (int) $this->request->getPost('emp_page')),
            'emp_per_page' => $empPerPage
        );

        if ($params['people_q'] === '') {
            unset($params['people_q']);
        }

        if ($params['people_role_id'] <= 0) {
            unset($params['people_role_id']);
        }

        if ($params['people_team_id'] <= 0) {
            unset($params['people_team_id']);
        }

        if ($params['people_role_state'] === 'all') {
            unset($params['people_role_state']);
        }

        if ($params['people_page'] <= 1) {
            unset($params['people_page']);
        }

        if ($params['people_per_page'] === 25) {
            unset($params['people_per_page']);
        }

        if ($params['emp_q'] === '') {
            unset($params['emp_q']);
        }

        if ($params['emp_access'] === 'all') {
            unset($params['emp_access']);
        }

        if ($params['emp_role_id'] <= 0) {
            unset($params['emp_role_id']);
        }

        if ($params['emp_team_id'] <= 0) {
            unset($params['emp_team_id']);
        }

        if ($params['emp_page'] <= 1) {
            unset($params['emp_page']);
        }

        if ($params['emp_per_page'] === 25) {
            unset($params['emp_per_page']);
        }

        $url = site_url('customer-support/access-control/support-users');

        if (!empty($params)) {
            $url .= '?' . http_build_query($params);
        }

        $anchor = trim((string) $anchor);

        if ($anchor !== '') {
            $url .= '#' . ltrim($anchor, '#');
        }

        return $url;
    }

    public function index()
    {
        $target = site_url('customer-support/access-control/support-users');
        $query = $this->request->getServer('QUERY_STRING');

        if (is_string($query) && $query !== '') {
            $target .= '?' . $query;
        }

        return redirect()->to($target);
    }

    public function supportUsers()
    {
        return $this->renderAccessControl('support-users');
    }

    public function roleMatrix()
    {
        return $this->renderAccessControl('role-matrix');
    }

    /**
     * Access Control datasets for the selected section.
     *
     * @param string $section
     * @return array
     */
    public function pagePayload($section)
    {
        $this->requireCustomerSupportBrandId();

        if ($this->authorizationService->isEnforcementActive()) {
            $this->requireCustomerSupportPermission('role.view');
        }

        $data = $this->service()->getPageData(
            $this->peopleFiltersFromRequest(),
            $this->employeeFiltersFromRequest()
        );
        $data['section'] = $section === 'role-matrix' ? 'role-matrix' : 'support-users';
        $data['selected_role_id'] = max(0, (int) $this->request->getGet('role_id'));

        return array(
            'accessControl' => $data,
            'customer_support_success' => session()->getFlashdata('customer_support_success'),
            'customer_support_error' => session()->getFlashdata('customer_support_error')
        );
    }

    protected function roleMatrixUrl($roleId = 0)
    {
        $url = site_url('customer-support/access-control/role-matrix');
        $roleId = (int) $roleId;

        if ($roleId > 0) {
            $url .= '?role_id=' . $roleId;
        }

        return $url;
    }

    protected function renderAccessControl($section)
    {
        try {
            $this->requireCustomerSupportBrandId();

            if ($this->authorizationService->isEnforcementActive()) {
                $this->requireCustomerSupportPermission('role.view');
            }

            return $this->customerSupportUiResponse(array_merge(
                array(
                    'page' => 'access-control',
                    'pageTitle' => 'Access Control'
                ),
                $this->pagePayload($section)
            ));

        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support Access Control Page Error: '
                . $e->getMessage()
                . ' | File: '
                . $e->getFile()
                . ' | Line: '
                . $e->getLine()
            );

            return redirect()
                ->to(site_url('customer-support/dashboard'))
                ->with('customer_support_error', $e->getMessage());
        }
    }


}
