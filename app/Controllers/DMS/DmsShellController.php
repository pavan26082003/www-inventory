<?php

namespace App\Controllers\Dms;

/**
 * DMS shell — loads the main layout only.
 * PHP 7.4.33 compatible.
 */
class DmsShellController extends DmsBaseController
{
    /**
     * @return string
     */
    public function index()
    {
        $denied = $this->requireDmsLogin();
        if ($denied !== null) { return $denied; }

        $demo = $this->contextualDemoData();

        return view('dms/index', array(
            'demo' => $demo,
            'shell' => $this->buildShellContext($demo),
            'dms_ui' => $this->dmsUiDataService(),
        ));
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function context()
    {
        $denied = $this->requireDmsLogin();
        if ($denied !== null) { return $denied; }

        $demo = $this->contextualDemoData();

        return $this->jsonSuccess($this->buildShellContext($demo), 200, 'Shell context loaded.');
    }

    /**
     * @param array $demo
     * @return array
     */
    protected function buildShellContext(array $demo)
    {
        $ctx = $this->userContext();
        $companies = is_array($ctx['companies'] ?? null) ? $ctx['companies'] : array();
        $branches = is_array($ctx['branches'] ?? null) ? $ctx['branches'] : array();
        $activeBrandId = (int) ($ctx['brand_id'] ?? 0);
        $activeBranchId = (int) ($ctx['branch_id'] ?? 0);
        $company = $this->resolveCompany($companies, $activeBrandId);
        $branch = $this->resolveBranch($branches, $activeBranchId);

        $name = (string) ($ctx['display_name'] ?? $ctx['name'] ?? 'Website User');
        $roleKey = (string) ($ctx['role_key'] ?? 'employee');
        $roleLabel = (string) ($ctx['role_name'] ?? $this->dmsRoleLabel($roleKey));
        $initials = $this->userInitials($name);

        $visibleNotifications = isset($demo['notifications']) && is_array($demo['notifications'])
            ? $demo['notifications'] : array();

        return array(
            'authenticated' => !empty($ctx['can_login']),
            'user' => array(
                'id' => (int) ($ctx['user_id'] ?? 0),
                'external_user_id' => (string) ($ctx['external_user_id'] ?? ''),
                'factor_user_id' => (int) ($ctx['factor_user_id'] ?? $ctx['external_user_id'] ?? $ctx['user_id'] ?? 0),
                'name' => $name,
                'display_name' => $name,
                'role' => $roleLabel,
                'role_key' => $roleKey,
                'role_name' => $roleLabel,
                'user_type' => (string) ($ctx['user_type'] ?? 'employee'),
                'email' => (string) ($ctx['email'] ?? ''),
                'phone' => (string) ($ctx['phone'] ?? ''),
                'initials' => $initials,
                'profile_photo_url' => (string) ($ctx['profile_photo_url'] ?? ''),
                'branch_name' => (string) ($ctx['branch_name'] ?? ''),
                'company_name' => (string) ($ctx['brand_name'] ?? ''),
                'department_name' => (string) ($ctx['department_name'] ?? ''),
                'designation' => (string) (($ctx['designation_name'] ?? '') ?: $roleLabel),
                'access_type' => (string) (($ctx['access_level'] ?? '') ?: $roleLabel),
                'dms_profile_id' => (string) ($ctx['external_user_id'] ?? ''),
                'status' => !empty($ctx['can_login']) ? 'Active' : 'Denied',
                'is_admin' => !empty($ctx['is_admin']),
            ),
            'company' => $company,
            'companies' => $companies,
            'branches' => $branches,
            'all_branches' => $branches,
            'active_brand_id' => $activeBrandId,
            'active_branch_id' => $activeBranchId,
            'permissions' => is_array($ctx['permissions'] ?? null) ? $ctx['permissions'] : array(),
            'allowed_pages' => is_array($ctx['allowed_pages'] ?? null) ? $ctx['allowed_pages'] : array(),
            'notifications' => $visibleNotifications,
            'ui_appearance' => $this->organizationUiAppearance(),
            'stats' => array(
                'documents' => count(isset($demo['documents']) && is_array($demo['documents']) ? $demo['documents'] : array()),
                'notifications_unread' => count(array_filter($visibleNotifications, function ($n) {
                    return !empty($n['unread']);
                })),
            ),
        );
    }

    /**
     * @param array $companies
     * @param int $brandId
     * @return array
     */
    protected function resolveCompany(array $companies, $brandId)
    {
        foreach ($companies as $company) {
            if (!is_array($company)) {
                continue;
            }
            if ((int) ($company['id'] ?? 0) === (int) $brandId) {
                return $company;
            }
        }

        return !empty($companies[0]) && is_array($companies[0]) ? $companies[0] : array(
            'id' => 0,
            'name' => 'Company',
            'brand' => 'Company',
        );
    }

    /**
     * @param array $branches
     * @param int $companyId
     * @return array
     */
    protected function filterBranches(array $branches, $companyId)
    {
        $filtered = array();
        foreach ($branches as $branch) {
            if (!is_array($branch)) {
                continue;
            }
            if ((int) ($branch['company_id'] ?? 0) === (int) $companyId) {
                $filtered[] = $branch;
            }
        }

        return $filtered;
    }

    /**
     * @param array $branches
     * @param int $branchId
     * @return array
     */
    protected function resolveBranch(array $branches, $branchId)
    {
        foreach ($branches as $branch) {
            if (!is_array($branch)) {
                continue;
            }
            if ((int) ($branch['id'] ?? 0) === (int) $branchId) {
                return $branch;
            }
        }

        return array();
    }

    /**
     * @param string $name
     * @param string $fallback
     * @return string
     */
    protected function userInitials($name, $fallback = '')
    {
        $name = trim((string) $name);
        if ($name === '') {
            return $fallback !== '' ? $fallback : 'U';
        }

        $parts = preg_split('/\s+/', $name);
        $first = isset($parts[0]) ? $parts[0] : '';
        $second = isset($parts[1]) ? $parts[1] : '';
        $initials = strtoupper(substr($first, 0, 1) . ($second !== '' ? substr($second, 0, 1) : substr($first, 1, 1)));

        return $initials !== '' ? $initials : ($fallback !== '' ? $fallback : 'U');
    }
}
