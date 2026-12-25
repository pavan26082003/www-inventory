<?php

namespace Api\V1\customerSupport;


use App\Services\CustomerSupport\BrandContext;
use App\Models\CustomerSupport\CustomerCompanyModel;
use App\Models\CustomerSupport\CustomerModel;
use App\Services\CustomerSupport\CsatReportService;
use App\Services\CustomerSupport\CsatService;
use App\Services\CustomerSupport\CsatWorkerService;
use App\Services\CustomerSupport\ProductService;
use App\Services\CustomerSupport\TeamService;
use App\Services\CustomerSupport\TicketLifecycleService;

/**
 * Build 15 Customer Happiness / CSAT management.
 *
 * PHP 7.4.33 compatible.
 */
class CsatController extends CustomerSupportBaseController
{
    const TABS = array(
        'overview',
        'team',
        'agent',
        'feedback',
        'settings'
    );

    protected function actorId()
    {
        if (isset($this->login_user) && isset($this->login_user->id)) {
            return (string) $this->login_user->id;
        }

        return null;
    }

    protected function tabUrl($tab)
    {
        return site_url('customer-support/happiness?tab=' . $tab);
    }

    protected function canViewCsat()
    {
        return $this->canCustomerSupport('csat.view')
            || $this->canCustomerSupport('csat.manage')
            || $this->canCustomerSupport('csat.report')
            || $this->canCustomerSupport('csat.follow_up');
    }

    public function index()
    {
        if (!$this->canViewCsat()) {
            return redirect()->to(site_url('customer-support/dashboard'))
                ->with('customer_support_error', 'Access denied.');
        }

        $this->requireCustomerSupportBrandId();
        $pageData = $this->pagePayload();

        return $this->customerSupportUiResponse( array_merge($pageData, array(
            'page' => 'csat',
            'pageTitle' => 'Customer Satisfaction',
            'authorization' => $this->getCustomerSupportAuthorizationContext(),
            'customer_support_success' => session()->getFlashdata('customer_support_success'),
            'customer_support_error' => session()->getFlashdata('customer_support_error')
        )));
    }

    /**
     * CSAT overview, boards, feedback and settings for the selected tab.
     *
     * @return array
     */
    public function pagePayload()
    {
        $tab = trim((string) $this->request->getGet('tab'));
        if (!in_array($tab, self::TABS, true)) {
            $tab = 'overview';
        }

        if ($tab === 'reports') {
            $tab = 'team';
        }

        if ($tab === 'settings' && !$this->canCustomerSupport('csat.manage')) {
            $tab = 'overview';
        }

        $service = new CsatService();
        $reportService = new CsatReportService();
        $ready = $service->isReady();
        $filters = $reportService->normalizeFilters($this->request->getGet() ?: array());

        $overview = array();
        $feedback = array('rows' => array(), 'total' => 0, 'page' => 1, 'page_size' => 25, 'pages' => 0);
        $reports = array();

        try {
            if ($tab === 'feedback') {
                $feedback = $reportService->getFeedback(
                    $filters,
                    (int) $this->request->getGet('page')
                );
                $agentBoard = $reportService->getAgentBoard($filters);
                $overview = array('agents' => $agentBoard['agents']);
            } elseif ($tab === 'team') {
                $reports = $reportService->getTeamBoard($filters);
            } elseif ($tab === 'agent') {
                $reports = $reportService->getAgentBoard($filters);
            } elseif ($tab !== 'settings') {
                $overview = $reportService->getOverview($filters);
                $feedback = $reportService->getFeedback(
                    $filters,
                    (int) $this->request->getGet('page')
                );
            }
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support CSAT page error: ' . $e->getMessage());
        }

        $pageData = array(
            'csatReady' => $ready,
            'csatTab' => $tab,
            'csatSettings' => $service->getSettings(),
            'csatFilters' => $filters,
            'csatOverview' => $overview,
            'csatFeedback' => $feedback,
            'csatReports' => $reports,
            'csatProducts' => $this->products(),
            'csatTeams' => $this->teams(),
            'csatCustomers' => $this->customers(),
            'csatCompanies' => $this->companies(),
            'csatBranches' => $this->branches(),
            'csatTriggerRules' => array(
                'RESOLVED' => 'When ticket is ' . TicketLifecycleService::STATUS_RESOLVED,
                'CLOSED' => 'When ticket is ' . TicketLifecycleService::STATUS_CLOSED,
                'RESOLVED_OR_CLOSED' => 'When ticket is '
                    . TicketLifecycleService::STATUS_RESOLVED
                    . ' or '
                    . TicketLifecycleService::STATUS_CLOSED
            ),
            'csatCanManage' => $this->canCustomerSupport('csat.manage'),
            'csatCanReport' => $this->canCustomerSupport('csat.report'),
            'csatCanFollowUp' => $this->canCustomerSupport('csat.follow_up')
        );

        return $pageData;
    }


    protected function products()
    {
        try {
            $brandId = (int) BrandContext::current()->getBrandId();
            return (new ProductService())->getActiveProducts($brandId);
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function teams()
    {
        try {
            $teams = (new TeamService())->getManagedTeams();
            return is_array($teams) ? $teams : array();
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function customers()
    {
        try {
            return \Api\V1\customerSupport\CompaniesApiController::tenantCustomers(300, 0);
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function branches()
    {
        try {
            $brandId = (int) BrandContext::current()->getBrandId();
            $userId = 0;
            if (isset($this->login_user) && isset($this->login_user->id)) {
                $userId = (int) $this->login_user->id;
            }

            $access = new \App\Services\CustomerSupport\ErpBranchAccessService();
            $allowed = $access->listAuthorizedBranchIds($userId, $brandId);
            if (empty($allowed)) {
                return array();
            }

            $resolver = new \App\Services\CustomerSupport\BranchResolver();
            $rows = $resolver->findByBrandId($brandId, true);
            $allowedMap = array();
            foreach ($allowed as $id) {
                $allowedMap[(int) $id] = true;
            }

            $branches = array();
            foreach ($rows as $row) {
                $id = isset($row['id']) ? (int) $row['id'] : 0;
                if ($id > 0 && isset($allowedMap[$id])) {
                    $branches[] = array(
                        'id' => $id,
                        'name' => isset($row['name']) ? (string) $row['name'] : ('Branch ' . $id)
                    );
                }
            }

            return $branches;
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function companies()
    {
        try {
            return \Api\V1\customerSupport\CompaniesApiController::tenantCompanies(300, 0);
        } catch (\Throwable $e) {
            return array();
        }
    }
}
