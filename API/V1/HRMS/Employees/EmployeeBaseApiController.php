<?php

namespace Api\V1\HRMS\Employees;

use App\Controllers\HRMS\HRMSBaseController;
use App\Models\HRMS\HRMSEmployeeModel;
use App\Services\HRMS\Employees\EmployeeIdentityResolver;
use App\Services\HRMS\Employees\EmployeePermissionResolver;
use App\Services\HRMS\Employees\EmployeeScopeResolver;

/**
 * Shared HTTP helpers for Employees domain controllers.
 * Gate order: Permission → Brand → Scope → Business Rule.
 * Does not alter HRMSBaseController login/session identity.
 * PHP 7.4 compatible.
 */
abstract class EmployeeBaseApiController extends HRMSBaseController
{
    /** @var HRMSEmployeeModel */
    protected $employeeModel;

    /** @var EmployeeIdentityResolver */
    protected $identityResolver;

    public function __construct()
    {
        parent::__construct();
        $this->employeeModel = new HRMSEmployeeModel();
        $this->identityResolver = new EmployeeIdentityResolver();
    }

    /**
     * @param string $intent
     * @return mixed null on success, response on failure
     */
    protected function guardEmployeeIntent(string $intent)
    {
        if (method_exists($this, 'requireHrmsLogin')) {
            $loginError = $this->requireHrmsLogin();
        } else {
            $loginError = $this->requireHrmsAjaxLogin();
        }
        if ($loginError && $loginError !== true) {
            return $loginError;
        }

        $perms = method_exists($this, 'getHrmsPermissions') ? (array) $this->getHrmsPermissions() : array();
        if (!EmployeePermissionResolver::can($perms, $intent)) {
            // Fall back to legacy module/action map for compatibility with existing role keys.
            $legacy = $this->legacyModuleActionForIntent($intent);
            if ($legacy !== null) {
                $permissionError = $this->requireHrmsPermission($legacy[0], $legacy[1]);
                if ($permissionError) {
                    return $permissionError;
                }
                return null;
            }
            return $this->hrmsJsonError('You do not have permission for this employee action.', 403);
        }

        return null;
    }

    /**
     * Canonical Factor brand from authenticated server context only.
     */
    protected function requireBrandId(): string
    {
        return \App\Services\HRMS\FactorOrganizationKey::id($this->getHrmsBrandId());
    }

    /**
     * Fail closed if employee is not in current brand.
     *
     * @return array|mixed employee pack or error response
     */
    protected function requireEmployeeInBrand(int $employeeId)
    {
        $brandId = $this->requireBrandId();
        $pack = $this->identityResolver->assertEmployeeInBrand($brandId, $employeeId);
        if (empty($pack['found'])) {
            return $this->hrmsJsonError((string) ($pack['message'] ?? 'Employee not found in the current brand.'), 404);
        }
        return $pack;
    }

    /**
     * @param array $extra
     * @return array
     */
    protected function directoryFilters(array $extra = array()): array
    {
        $get = $this->request->getGet();
        $payload = is_array($get) ? $get : array();
        if (!empty($extra)) {
            $payload = array_merge($payload, $extra);
        }
        return EmployeeScopeResolver::directoryFilters($payload, array());
    }

    /**
     * @return array|null [module, action]
     */
    private function legacyModuleActionForIntent(string $intent): ?array
    {
        $map = array(
            'directory.view' => array('users', 'view'),
            'directory.create' => array('users', 'create'),
            'directory.update' => array('users', 'edit'),
            'directory.deactivate' => array('users', 'delete'),
            'lifecycle.update' => array('users', 'edit'),
            'movements.manage' => array('users', 'edit'),
            'organization.view' => array('departments', 'view'),
            'organization.manage' => array('departments', 'manage'),
            'setup.departments.manage' => array('departments', 'manage'),
            'setup.designations.manage' => array('designations', 'manage'),
            'setup.branches.view' => array('departments', 'view'),
            'workforce.view' => array('departments', 'view'),
            'workforce.manage' => array('departments', 'manage'),
            'workforce.reconcile' => array('departments', 'manage'),
            'workforce.authority.manage' => array('users', 'manage'),
            'identity.relink' => array('users', 'manage'),
        );
        return isset($map[$intent]) ? $map[$intent] : null;
    }

    protected function wantsJsonResponse(): bool
    {
        $accept = strtolower((string) ($this->request->getHeaderLine('Accept') ?? ''));
        $contentType = strtolower((string) ($this->request->getHeaderLine('Content-Type') ?? ''));
        return $this->request->isAJAX()
            || strpos($accept, 'application/json') !== false
            || strpos($contentType, 'application/json') !== false;
    }

    /**
     * @param array $data
     */
    protected function respondEmployeeSuccess(array $data, string $message, string $page = 'employee-list')
    {
        if ($this->wantsJsonResponse()) {
            return $this->hrmsJsonSuccess($data, $message);
        }
        if (function_exists('session')) {
            session()->setFlashdata('success', $message);
        }
        return redirect()->to(function_exists('site_url') ? site_url('hrms/admin/page/' . $page) : '/hrms/admin/page/' . $page);
    }

    protected function respondEmployeeFailure(string $message, int $statusCode = 422, string $page = 'employee-list')
    {
        if ($this->wantsJsonResponse()) {
            return $this->hrmsJsonError($message, $statusCode);
        }
        if (function_exists('session')) {
            session()->setFlashdata('error', $message);
        }
        return redirect()->back()->withInput();
    }

    /**
     * @param array $data
     * @param array $keys
     */
    protected function postedId(array $data, array $keys): int
    {
        foreach ($keys as $key) {
            if (isset($data[$key]) && (int) $data[$key] > 0) {
                return (int) $data[$key];
            }
        }
        return 0;
    }

    /**
     * Parse POST form fields or JSON body (AJAX clients often send application/json).
     *
     * @return array
     */
    protected function getRequestData(): array
    {
        $data = $this->request->getPost();
        if (is_array($data) && !empty($data)) {
            return $data;
        }

        $json = $this->request->getJSON(true);
        if (is_array($json)) {
            return $json;
        }

        $raw = (string) $this->request->getBody();
        if ($raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return array();
    }
}
