<?php

namespace Api\V1\HRMS;

use App\Controllers\HRMS\HRMSBaseController;
use App\Services\HRMS\Administration\ErpHrStaffGrantService;

/** ERP-backed HR staff delegation; requires a signed-in company Owner/Admin. */
class HRMSCompanySetupApiController extends HRMSBaseController
{
    public function syncCompanyBranches()
    {
        return $this->hrmsJsonError('Branches are managed in Factor Control Center.', 403);
    }

    /** Legacy route: render the existing Settings page instead of a second branch screen. */
    public function branchesPage()
    {
        return (new HRMSSettingsApiController())->settings();
    }

    public function branchData()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) { return $loginError; }
        $denied = $this->requireBranchAdmin();
        if ($denied) { return $denied; }
        $context = $this->getHrmsContext();
        $factorUserId = (int) ($context['external_user_id'] ?? 0);
        $organization = new \App\Services\HRMS\Authorization\ErpOrganizationService();
        $companies = $organization->listCompanies($factorUserId);
        if (empty($companies['ok'])) {
            return $this->organizationError($companies);
        }
        $branches = array();
        foreach ((array) $companies['data'] as $company) {
            $listed = $organization->listBranches($factorUserId, $company['company_id'] ?? '');
            if (empty($listed['ok'])) {
                return $this->organizationError($listed);
            }
            foreach ((array) $listed['data'] as $branch) {
                $branch['branch_code'] = (string) ($branch['branch_id'] ?? '');
                $branch['location'] = trim((string) ($company['name'] ?? '') . ((($branch['location'] ?? '') !== '') ? ' · ' . $branch['location'] : ''));
                $branches[] = $branch;
            }
        }
        return $this->hrmsJsonSuccess(array(
            'branches' => $branches,
            'setup_notice' => 'Companies and branches come from Factor. ERP does not create or edit them.',
        ), 'Branches loaded.');
    }

    public function syncBranches()
    {
        return $this->hrmsJsonError('Branches are managed in Factor Control Center.', 403);
    }

    public function branchStatus()
    {
        return $this->hrmsJsonError('Branches are managed in Factor Control Center.', 403);
    }

    private function requireBranchAdmin()
    {
        $context = $this->getHrmsContext();
        if (empty($context['erp_can_access'])
            || !in_array((string) ($context['erp_access_level'] ?? ''), array('owner', 'admin'), true)) {
            return $this->hrmsJsonError('ERP HRMS Owner/Admin permission is required.', 403);
        }
        return null;
    }

    /**
     * @param array $result
     * @return mixed
     */
    private function organizationError(array $result)
    {
        $code = (string) ($result['error']['code'] ?? '');
        $message = (string) ($result['error']['message'] ?? 'Factor organization data is unavailable.');
        $status = 422;
        if ($code === 'organization_unavailable') {
            $status = 503;
        } elseif ($code === 'unauthenticated' || $code === 'unverified_user') {
            $status = 401;
        } elseif ($code === 'company_forbidden' || $code === 'branch_forbidden') {
            $status = 403;
        }
        return $this->hrmsJsonError($message, $status);
    }

    public function grantHrStaff()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) { return $loginError; }
        $context = $this->getHrmsContext();
        if (empty($context['erp_can_access'])
            || !in_array((string) ($context['erp_access_level'] ?? ''), array('owner','admin'), true)) {
            return $this->hrmsJsonError('An active ERP HRMS Owner/Admin grant is required.', 403);
        }
        $data = (array) $this->request->getPost();
        $targetFactorId = (int) ($data['factor_user_id'] ?? 0);
        $role = trim((string) ($data['staff_role'] ?? ''));
        try {
            $result = (new ErpHrStaffGrantService())->grant(
                (int) ($context['main_user_id'] ?? 0),
                (int) ($context['erp_user_id'] ?? 0),
                \App\Services\HRMS\FactorOrganizationKey::id($context['erp_brand_id'] ?? ''),
                \App\Services\HRMS\FactorOrganizationKey::id($context['hrms_brand_id'] ?? ''),
                $targetFactorId, $role
            );
            return $this->hrmsJsonSuccess($result,
                'ERP HRMS staff grant saved. The authorized user can now sign in and open this HRMS company.');
        } catch (\InvalidArgumentException $e) {
            return $this->hrmsJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            log_message('error', 'HRMS staff ERP delegation failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to complete the ERP HRMS grant. No membership was created or restored.', 500);
        }
    }
}
