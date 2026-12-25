<?php

namespace Api\V1\customerSupport;

use App\Controllers\Security_Controller;
use App\Services\CustomerSupport\CustomerPortalContextService;
use App\Services\CustomerSupport\FeatureFlagService;
use App\Services\CustomerSupport\SettingsService;

/**
 * CustomerPortalBaseController
 *
 * Authentication boundary for outside-company Customer Support users.
 * E-Factor authenticates the person; Customer Support resolves one explicit
 * portal-account mapping for that factor_user_id.
 *
 * PHP 7.4.33 compatible.
 */
class CustomerPortalBaseController extends Security_Controller
{
    /** @var CustomerPortalContextService */
    protected $portalContextService;

    /** @var array|null */
    protected $portalContext = null;

    public function __construct()
    {
        parent::__construct();
        $this->portalContextService = new CustomerPortalContextService();
    }

    protected function requirePortalContext()
    {
        if ($this->portalContext !== null) {
            return $this->portalContext;
        }

        $settings = new \App\Services\CustomerSupport\SettingsService();
        if (!$settings->get('portal', 'enabled', 1)) {
            throw new \RuntimeException('The customer portal is currently unavailable.');
        }

        $this->portalContext = $this->portalContextService->resolve(
            $this->currentPortalIdentity()
        );

        return $this->portalContext;
    }

    protected function currentPortalIdentity()
    {
        $identity = array(
            'factor_user_id' => '',
            'email' => '',
            'display_name' => '',
            'phone' => ''
        );

        if (isset($this->login_user) && isset($this->login_user->id)) {
            $identity['factor_user_id'] = (string) $this->login_user->id;
        }

        if (isset($this->login_user) && isset($this->login_user->email)) {
            $identity['email'] = (string) $this->login_user->email;
        }

        if (isset($this->login_user) && isset($this->login_user->name)) {
            $identity['display_name'] = (string) $this->login_user->name;
        } else {
            $parts = array();

            if (isset($this->login_user) && isset($this->login_user->first_name)) {
                $parts[] = trim((string) $this->login_user->first_name);
            }

            if (isset($this->login_user) && isset($this->login_user->last_name)) {
                $parts[] = trim((string) $this->login_user->last_name);
            }

            $identity['display_name'] = trim(implode(' ', $parts));
        }

        if (isset($this->login_user) && isset($this->login_user->phone)) {
            $identity['phone'] = (string) $this->login_user->phone;
        }

        return $identity;
    }

    protected function portalContextForResponse(array $context)
    {
        return array(
            'identity_mapping_id' => isset($context['identity_mapping_id'])
                ? (int) $context['identity_mapping_id']
                : null,
            'customer_id' => isset($context['customer_id'])
                ? (int) $context['customer_id']
                : null,
            'customer_company_id' => isset($context['customer_company_id'])
                ? (int) $context['customer_company_id']
                : null,
            'factor_brand_id' => isset($context['factor_brand_id'])
                ? (int) $context['factor_brand_id']
                : null,
            'access_scope' => isset($context['access_scope'])
                ? $context['access_scope']
                : 'OWN',
            'customer_name' => isset($context['customer']['name'])
                ? $context['customer']['name']
                : null,
            'customer_email' => isset($context['customer']['email'])
                ? $context['customer']['email']
                : null,
            'company_name' => isset($context['company']['name'])
                ? $context['company']['name']
                : null,
            'workspace_name' => isset($context['workspace']['workspace_name'])
                ? $context['workspace']['workspace_name']
                : null
        );
    }

    /**
     * Shared view payload used by all portal pages.
     */
    protected function portalPageData(array $context = null)
    {
        if ($context === null) {
            $context = $this->requirePortalContext();
        }

        $accounts = array();

        try {
            $accountData = $this->portalContextService->listAccounts(
                $this->currentPortalIdentity()
            );
            $accounts = isset($accountData['accounts'])
                && is_array($accountData['accounts'])
                    ? $accountData['accounts']
                    : array();
        } catch (\Throwable $e) {
            $accounts = array();
        }

        return array(
            'portalContext' => $context,
            'portalAccounts' => $accounts,
            'portalProfileMeta' => $this->buildPortalProfileMeta($context),
            'portalSuccess' => session()->getFlashdata('customer_portal_success'),
            'portalError' => session()->getFlashdata('customer_portal_error'),
            'portalWarning' => session()->getFlashdata('customer_portal_warning'),
            'portalHelpCenterEnabled' => FeatureFlagService::enabled('kb')
                && FeatureFlagService::enabled('help_center'),
            'portalCompanyTicketsEnabled' => (new SettingsService())->get('portal', 'company_tickets', 1),
            'portalSignOutUrl' => get_uri('signin/sign_out')
        );
    }

    /**
     * Presentation-only profile labels derived from effective server context.
     *
     * @param array $context
     * @return array
     */
    protected function buildPortalProfileMeta(array $context)
    {
        $roles = new \App\Services\CustomerSupport\CustomerPortalRoleService();
        $effectiveRole = isset($context['effective_role'])
            ? strtoupper((string) $context['effective_role'])
            : 'CUSTOMER';
        $effectiveScope = isset($context['effective_access_scope'])
            ? strtoupper((string) $context['effective_access_scope'])
            : (isset($context['access_scope']) ? strtoupper((string) $context['access_scope']) : 'OWN');

        $branchNames = array();
        if ($effectiveScope === 'BRANCH') {
            $supportBrandId = isset($context['support_brand_id']) ? (int) $context['support_brand_id'] : 0;
            $identityId = isset($context['identity_mapping_id']) ? (int) $context['identity_mapping_id'] : 0;
            $factorBrandId = isset($context['factor_brand_id']) ? (int) $context['factor_brand_id'] : 0;
            if ($supportBrandId > 0 && $identityId > 0) {
                $access = new \App\Services\CustomerSupport\CustomerPortalAccessService();
                $resolver = new \App\Services\CustomerSupport\CustomerBranchResolver();
                foreach ($access->getAllowedCustomerBranchIds($supportBrandId, $identityId) as $branchId) {
                    $branchId = (int) $branchId;
                    if ($branchId <= 0) {
                        continue;
                    }
                    if ($factorBrandId > 0 && !$resolver->isValidForCustomerBrand($branchId, $factorBrandId)) {
                        continue;
                    }
                    $branch = $resolver->findById($branchId);
                    if ($branch && !empty($branch['name'])) {
                        $branchNames[] = (string) $branch['name'];
                    }
                }
            }
        }

        return array(
            'role_label' => $roles->roleLabel($effectiveRole),
            'scope_label' => $roles->scopeLabel($effectiveScope),
            'branch_summary' => $roles->branchAccessSummary($effectiveScope, $branchNames),
            'effective_role' => $effectiveRole,
            'effective_scope' => $effectiveScope
        );
    }

    protected function renderPortal($page, $pageTitle, array $data = array())
    {
        $context = isset($data['portalContext'])
            && is_array($data['portalContext'])
                ? $data['portalContext']
                : $this->requirePortalContext();

        $payload = array_merge(
            $this->portalPageData($context),
            $data,
            array(
                'page' => (string) $page,
                'pageTitle' => (string) $pageTitle
            )
        );

        return view('CustomerSupport/portal/index', $payload);
    }
}
