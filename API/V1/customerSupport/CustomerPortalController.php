<?php

namespace Api\V1\customerSupport;

use App\Services\CustomerSupport\TicketService;

/**
 * CustomerPortalController
 *
 * Build 10B customer-facing portal pages and ticket creation.
 *
 * PHP 7.4.33 compatible.
 */
class CustomerPortalController extends CustomerPortalBaseController
{
    public function index()
    {
        return $this->dashboard();
    }

    public function dashboardPayload()
    {
        $context = $this->requirePortalContext();

        return array(
            'portalContext' => $context,
            'portalDashboard' => (new TicketService())->getPortalDashboard($context),
            'portalWelcome' => (new \App\Services\CustomerSupport\SettingsService())->get('portal', 'welcome', '')
        );
    }

    public function dashboard()
    {
        try {
            return $this->renderPortal('dashboard', 'Support Home', $this->dashboardPayload());
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === 'Choose a customer account before opening Customer Support.') {
                return redirect()->to(site_url('customer-support/portal/select-account'));
            }

            return $this->response
                ->setStatusCode(403)
                ->setBody($e->getMessage());
        }
    }

    public function tickets()
    {
        try {
            $context = $this->requirePortalContext();
            $ticketService = new TicketService();

            $page = max(1, (int) $this->request->getGet('page'));
            $perPage = (int) $this->request->getGet('per_page');
            if (!in_array($perPage, array(10, 25, 50, 100), true)) {
                $perPage = 25;
            }

            $view = strtolower(trim((string) $this->request->getGet('view')));
            if (!in_array($view, array('mine', 'company', 'branch'), true)) {
                $view = 'mine';
            }

            $filters = array(
                'search' => trim((string) $this->request->getGet('search')),
                'status' => trim((string) $this->request->getGet('status')),
                'product_id' => (int) $this->request->getGet('product_id')
            );

            return $this->renderPortal('tickets', 'My Tickets', $this->ticketsPayload());
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === 'Choose a customer account before opening Customer Support.') {
                return redirect()->to(site_url('customer-support/portal/select-account'));
            }

            return redirect()->to(site_url('customer-support/portal'))
                ->with('customer_portal_error', $e->getMessage());
        }
    }

    public function ticketsPayload()
    {
        $context = $this->requirePortalContext();
        $ticketService = new TicketService();
        $page = max(1, (int) $this->request->getGet('page'));
        $perPage = (int) $this->request->getGet('per_page');
        if (!in_array($perPage, array(10, 25, 50, 100), true)) {
            $perPage = 25;
        }
        $view = strtolower(trim((string) $this->request->getGet('view')));
        if (!in_array($view, array('mine', 'company', 'branch'), true)) {
            $view = 'mine';
        }
        $filters = array(
            'search' => trim((string) $this->request->getGet('search')),
            'status' => trim((string) $this->request->getGet('status')),
            'product_id' => (int) $this->request->getGet('product_id')
        );

        return array(
            'portalContext' => $context,
            'portalTickets' => $ticketService->getPortalTickets($context, $filters, $page, $perPage, $view),
            'portalFilters' => $filters,
            'portalCreateOptions' => $ticketService->getPortalCreateOptions($context)
        );
    }

    public function createTicketForm()
    {
        try {
            $context = $this->requirePortalContext();
            $ticketService = new TicketService();

            return $this->renderPortal('create-ticket', 'Create Ticket', $this->createTicketPayload());
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === 'Choose a customer account before opening Customer Support.') {
                return redirect()->to(site_url('customer-support/portal/select-account'));
            }

            return redirect()->to(site_url('customer-support/portal'))
                ->with('customer_portal_error', $e->getMessage());
        }
    }

    /**
     * Customer branch/site choices for the create form.
     * Stored portal scope only. Shared-ticket visibility is not applied.
     * Display labels never include brand or database identifiers.
     *
     * @param array $context
     * @return array
     */
    public function createTicketPayload()
    {
        $context = $this->requirePortalContext();

        return array(
            'portalContext' => $context,
            'portalCreateOptions' => (new TicketService())->getPortalCreateOptions($context),
            'portalBranchChoices' => $this->portalCreateBranchChoices($context)
        );
    }

    protected function portalCreateBranchChoices(array $context)
    {
        $companyId = isset($context['customer_company_id'])
            ? (int) $context['customer_company_id']
            : 0;
        $identityFactorBrandId = isset($context['factor_brand_id'])
            ? (int) $context['factor_brand_id']
            : 0;
        $supportBrandId = isset($context['support_brand_id'])
            ? (int) $context['support_brand_id']
            : 0;
        $identityId = isset($context['identity_mapping_id'])
            ? (int) $context['identity_mapping_id']
            : 0;

        if ($companyId <= 0 || $identityFactorBrandId <= 0 || $identityId <= 0) {
            return array();
        }

        $company = \Api\V1\customerSupport\PortalApiController::tenantCompany($companyId);
        $companyFactorBrandId = ($company && isset($company['factor_brand_id']))
            ? (int) $company['factor_brand_id']
            : 0;

        if ($companyFactorBrandId <= 0 || $companyFactorBrandId !== $identityFactorBrandId) {
            return array();
        }

        $rows = (new \App\Services\CustomerSupport\CustomerPortalAccessService())
            ->listSelectableCustomerBranches(
                isset($context['access_scope']) ? $context['access_scope'] : 'OWN',
                $supportBrandId,
                $identityId,
                $companyFactorBrandId
            );

        $choices = array();
        foreach ($rows as $row) {
            $id = isset($row['id']) ? (int) $row['id'] : 0;
            if ($id <= 0) {
                continue;
            }
            $name = isset($row['name']) ? trim((string) $row['name']) : '';
            $code = isset($row['branch_code']) ? trim((string) $row['branch_code']) : '';
            if ($name === '') {
                $name = 'Branch / site';
            }
            $choices[] = array(
                'id' => $id,
                'label' => $code !== '' ? $name . ' (' . $code . ')' : $name
            );
        }

        return $choices;
    }


    public function ticketDetail($ticketId)
    {
        try {
            $context = $this->requirePortalContext();
            $ticketService = new TicketService();
            $ticket = $ticketService->getPortalTicketDetail($ticketId, $context);

            if (!$ticket) {
                return $this->response
                    ->setStatusCode(404)
                    ->setBody('Ticket not found.');
            }

            $csatState = array(
                'can_rate' => false,
                'submitted' => false,
                'survey' => null,
                'response' => null
            );

            try {
                $csatService = new \App\Services\CustomerSupport\CsatService();
                $customerId = isset($context['customer_id']) ? (int) $context['customer_id'] : 0;
                $csatState = $csatService->getPortalSurveyState(
                    isset($ticket['id']) ? $ticket['id'] : $ticketId,
                    $customerId
                );
            } catch (\Throwable $e) {
                log_message('error', 'Customer Portal CSAT load error: ' . $e->getMessage());
            }

            return $this->renderPortal(
                'ticket-detail',
                $ticket['id'],
                $this->ticketDetailPayload($ticketId)
            );
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === 'Choose a customer account before opening Customer Support.') {
                return redirect()->to(site_url('customer-support/portal/select-account'));
            }

            return $this->response
                ->setStatusCode(403)
                ->setBody($e->getMessage());
        }
    }

    /**
     * Existing JSON Build 10A endpoint.
     */


    public function ticketDetailPayload($ticketId)
    {
        $context = $this->requirePortalContext();
        $ticket = (new TicketService())->getPortalTicketDetail($ticketId, $context);
        if (!$ticket) {
            return null;
        }
        $csatState = array(
            'can_rate' => false,
            'submitted' => false,
            'survey' => null,
            'response' => null
        );
        try {
            $customerId = isset($context['customer_id']) ? (int) $context['customer_id'] : 0;
            $csatState = (new \App\Services\CustomerSupport\CsatService())->getPortalSurveyState(
                isset($ticket['id']) ? $ticket['id'] : $ticketId,
                $customerId
            );
        } catch (\Throwable $e) {
            log_message('error', 'Customer Portal CSAT load error: ' . $e->getMessage());
        }

        return array(
            'portalContext' => $context,
            'portalTicket' => $ticket,
            'csatState' => $csatState
        );
    }

    public function accountChooser()
    {
        try {
            $accountData = $this->portalContextService->listAccounts(
                $this->currentPortalIdentity()
            );

            $accounts = isset($accountData['accounts'])
                ? $accountData['accounts']
                : array();

            if (count($accounts) === 1) {
                $this->portalContextService->selectAccount(
                    $this->currentPortalIdentity(),
                    (int) $accounts[0]['identity_id']
                );

                return redirect()->to(site_url('customer-support/portal'));
            }

            return view(
                'CustomerSupport/portal/account-select',
                array(
                    'accounts' => $accounts,
                    'workspaceName' => isset($accountData['workspace_name'])
                        ? $accountData['workspace_name']
                        : 'E-Factor Customer Support',
                    'portalError' => session()->getFlashdata('customer_portal_error')
                )
            );
        } catch (\Throwable $e) {
            return $this->response
                ->setStatusCode(403)
                ->setBody($e->getMessage());
        }
    }


    public function selectAccountPage()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return redirect()->to(site_url('customer-support/portal/select-account'));
        }

        try {
            $this->portalContextService->selectAccount(
                $this->currentPortalIdentity(),
                (int) $this->request->getPost('identity_id')
            );

            return redirect()->to(site_url('customer-support/portal'));
        } catch (\Throwable $e) {
            return redirect()->to(site_url('customer-support/portal/select-account'))
                ->with('customer_portal_error', $e->getMessage());
        }
    }

    public function companyUsersPayload()
    {
        $context = $this->requirePortalContext();
        $service = new \App\Services\CustomerSupport\CustomerPortalCompanyUserService();
        $page = $service->page($context);
        $roles = new \App\Services\CustomerSupport\CustomerPortalRoleService();
        if (!empty($page['users']) && is_array($page['users'])) {
            foreach ($page['users'] as $index => $user) {
                $effective = isset($user['effective_role']) ? $user['effective_role'] : 'CUSTOMER';
                $scope = isset($user['access_scope']) ? $user['access_scope'] : 'OWN';
                $page['users'][$index]['role_label'] = $roles->roleLabel($effective);
                $page['users'][$index]['scope_label'] = $roles->scopeLabel(
                    strtoupper((string) $effective) === 'COMPANY_OWNER' ? 'COMPANY' : $scope
                );
            }
        }
        $branches = array();
        if (strtoupper((string) $page['actor_role']) === 'COMPANY_OWNER') {
            $branches = $this->companyUserBranchChoices($context);
        }

        return array(
            'portalContext' => $context,
            'companyUsersPage' => $page,
            'companyUserBranches' => $branches
        );
    }

    public function companyUsers()
    {
        try {
            $context = $this->requirePortalContext();
            $service = new \App\Services\CustomerSupport\CustomerPortalCompanyUserService();
            $page = $service->page($context);
            $branches = $this->companyUserBranchChoices($context);

            return $this->renderPortal('company-users', 'Company Users', $this->companyUsersPayload());
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === 'Choose a customer account before opening Customer Support.') {
                return redirect()->to(site_url('customer-support/portal/select-account'));
            }

            return redirect()->to(site_url('customer-support/portal'))
                ->with('customer_portal_error', $e->getMessage());
        }
    }


    /**
     * @param array $context
     * @return array
     */
    protected function companyUserBranchChoices(array $context)
    {
        $factorBrandId = isset($context['factor_brand_id']) ? (int) $context['factor_brand_id'] : 0;
        if ($factorBrandId <= 0) {
            return array();
        }

        $choices = array();
        foreach ((new \App\Services\CustomerSupport\CustomerBranchResolver())->findByCustomerBrandId($factorBrandId) as $branch) {
            $id = isset($branch['id']) ? (int) $branch['id'] : 0;
            if ($id <= 0) {
                continue;
            }
            $name = isset($branch['name']) ? trim((string) $branch['name']) : '';
            $code = isset($branch['branch_code']) ? trim((string) $branch['branch_code']) : '';
            $choices[] = array(
                'id' => $id,
                'label' => ($name !== '' && $code !== '') ? $name . ' (' . $code . ')' : ($name !== '' ? $name : 'Branch / site')
            );
        }

        return $choices;
    }
}
