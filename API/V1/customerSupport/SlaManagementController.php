<?php

namespace Api\V1\customerSupport;


use App\Services\CustomerSupport\BrandContext;
use App\Models\CustomerSupport\BusinessCalendarModel;
use App\Models\CustomerSupport\CustomerCompanyModel;
use App\Models\CustomerSupport\CustomerModel;
use App\Models\CustomerSupport\SlaEscalationModel;
use App\Models\CustomerSupport\SlaMetricsModel;
use App\Models\CustomerSupport\SlaPolicyModel;
use App\Services\CustomerSupport\ProductService;
use App\Services\CustomerSupport\SlaEscalationService;
use App\Services\CustomerSupport\SlaPolicyService;
use App\Services\CustomerSupport\SlaReportService;
use App\Services\CustomerSupport\SlaWorkerService;
use App\Services\CustomerSupport\TeamService;
use App\Services\CustomerSupport\TicketLifecycleService;
use App\Services\CustomerSupport\TicketSlaService;

/**
 * Build 13 Advanced SLA & Escalation Management.
 *
 * Uses the existing Customer Support shell, tenant context and RBAC helpers.
 * Master data (products, teams, customers, companies) always comes from the
 * existing services and models; Build 13 never duplicates it.
 *
 * PHP 7.4.33 compatible.
 */
class SlaManagementController extends CustomerSupportBaseController
{
    const TABS = array(
        'overview',
        'policies',
        'business-hours',
        'holidays',
        'pause-rules',
        'escalations',
        'reports'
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
        return site_url('customer-support/sla?tab=' . $tab);
    }

    protected function canViewSla()
    {
        return $this->canCustomerSupport('sla.view')
            || $this->canCustomerSupport('sla.manage')
            || $this->canCustomerSupport('sla.report');
    }

    public function index()
    {
        if (!$this->canViewSla()) {
            return redirect()->to(site_url('customer-support/dashboard'))
                ->with('customer_support_error', 'Access denied.');
        }

        $this->requireCustomerSupportBrandId();
        $pageData = $this->pagePayload();

        return $this->customerSupportUiResponse( array_merge($pageData, array(
            'page' => 'sla-management',
            'pageTitle' => 'SLA Management',
            'authorization' => $this->getCustomerSupportAuthorizationContext(),
            'customer_support_success' => session()->getFlashdata('customer_support_success'),
            'customer_support_error' => session()->getFlashdata('customer_support_error')
        )));
    }

    /**
     * Policies, calendars, escalations and reports for the selected SLA tab.
     *
     * @return array
     */
    public function pagePayload()
    {
        $tab = trim((string) $this->request->getGet('tab'));

        if (!in_array($tab, self::TABS, true)) {
            $tab = 'overview';
        }

        if ($tab === 'reports' && !$this->canCustomerSupport('sla.report')) {
            $tab = 'overview';
        }

        $policyService = new SlaPolicyService();
        $escalationService = new SlaEscalationService();
        $reportService = new SlaReportService();
        $ready = $policyService->isReady()
            && \Api\V1\customerSupport\SlaApiController::calendarReady()
            && $escalationService->isReady()
            && $reportService->isReady();

        $policies = array();
        $policyScopeLabels = array();

        try {
            $policies = $policyService->listPolicies(false);

            foreach ($policies as $policy) {
                $policyScopeLabels[(int) $policy['id']] =
                    $policyService->describeScopes($policy);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support SLA policy list error: ' . $e->getMessage());
        }

        $calendars = array();
        $calendarDetails = array();

        try {
            $board = \Api\V1\customerSupport\SlaApiController::calendarBoard();
            $calendars = $board['calendars'];
            $calendarDetails = $board['details'];
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support SLA calendar list error: ' . $e->getMessage());
        }

        $reports = array();

        if ($tab === 'reports' && $this->canCustomerSupport('sla.report')) {
            $filters = $reportService->normalizeFilters($this->request->getGet() ?: array());
            $reports = $reportService->getReports(
                $filters,
                (int) $this->request->getGet('page')
            );
        }

        $overview = array();

        try {
            $overview = $reportService->getOverview();
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support SLA overview error: ' . $e->getMessage());
        }

        $pageData = array(
            'slaReady' => $ready,
            'slaTab' => $tab,
            'slaPolicies' => $policies,
            'slaPolicyScopeLabels' => $policyScopeLabels,
            'slaCalendars' => $calendars,
            'slaCalendarDetails' => $calendarDetails,
            'slaPauseRules' => $escalationService->listPauseRules(false),
            'slaEscalationRules' => $escalationService->listEscalationRules(false),
            'slaOverview' => $overview,
            'slaReports' => $reports,
            'slaMetrics' => SlaPolicyModel::metrics(),
            'slaScopeTypes' => SlaPolicyModel::scopeTypes(),
            'slaStates' => SlaMetricsModel::states(),
            'slaTriggerStates' => SlaEscalationModel::triggerStates(),
            'slaActionTypes' => SlaEscalationModel::actionTypes(),
            'slaTicketStatuses' => $this->lifecycleStatuses(),
            'slaTimeZones' => $this->timeZoneOptions(),
            'slaProducts' => $this->products(),
            'slaTeams' => $this->teams(),
            'slaCustomers' => $this->customers(),
            'slaCompanies' => $this->companies(),
            'slaCanManage' => $this->canCustomerSupport('sla.manage'),
            'slaCanManageEscalation' => $this->canCustomerSupport('sla.escalation_manage'),
            'slaCanReport' => $this->canCustomerSupport('sla.report')
        );

        return $pageData;
    }

    /* ------------------------------------------------------------------
     | Policies
     |------------------------------------------------------------------ */


    /* ------------------------------------------------------------------
     | Business calendars
     |------------------------------------------------------------------ */


    /* ------------------------------------------------------------------
     | Pause rules and escalations
     |------------------------------------------------------------------ */


    /* ------------------------------------------------------------------
     | Operations
     |------------------------------------------------------------------ */

    /**
     * Run one SLA worker pass from the UI.
     */

    /**
     * Explicit per-ticket recalculation. Existing tickets keep their current
     * deadlines until an administrator asks for this.
     */

    /* ------------------------------------------------------------------
     | Master data (existing services only)
     |------------------------------------------------------------------ */

    protected function lifecycleStatuses()
    {
        return array(
            TicketLifecycleService::STATUS_NEW,
            TicketLifecycleService::STATUS_OPEN,
            TicketLifecycleService::STATUS_IN_PROGRESS,
            TicketLifecycleService::STATUS_PENDING_CUSTOMER,
            TicketLifecycleService::STATUS_RESOLVED,
            TicketLifecycleService::STATUS_CLOSED
        );
    }

    protected function timeZoneOptions()
    {
        $preferred = array(
            'Asia/Kolkata',
            'Asia/Dubai',
            'Asia/Singapore',
            'Europe/London',
            'Europe/Berlin',
            'America/New_York',
            'America/Chicago',
            'America/Los_Angeles',
            'Australia/Sydney',
            'UTC'
        );

        $all = \DateTimeZone::listIdentifiers();
        $options = array();

        foreach ($preferred as $zone) {
            if (in_array($zone, $all, true)) {
                $options[] = $zone;
            }
        }

        foreach ($all as $zone) {
            if (!in_array($zone, $options, true)) {
                $options[] = $zone;
            }
        }

        return $options;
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

    protected function companies()
    {
        try {
            return \Api\V1\customerSupport\CompaniesApiController::tenantCompanies(300, 0);
        } catch (\Throwable $e) {
            return array();
        }
    }
}
