<?php

namespace Api\V1\customerSupport;

use App\Services\CustomerSupport\AutomationService;
use App\Services\CustomerSupport\MacroService;
use App\Services\CustomerSupport\SavedViewService;
use App\Services\CustomerSupport\TeamService;

/**
 * Build 12 Automation / Macros / Saved Views controller.
 * PHP 7.4.33 compatible.
 */
class AutomationController extends CustomerSupportBaseController
{
    protected function actorId()
    {
        if (isset($this->login_user) && isset($this->login_user->id)) {
            return (string) $this->login_user->id;
        }
        return null;
    }

    protected function personId()
    {
        $actor = $this->actorId();
        return $actor !== null && ctype_digit((string) $actor) ? (int) $actor : null;
    }

    public function index()
    {
        if (!$this->canCustomerSupport('automation.view')
            && !$this->canCustomerSupport('macro.view')
            && !$this->canCustomerSupport('saved_view.view')
        ) {
            return redirect()->to(site_url('customer-support/dashboard'))
                ->with('customer_support_error', 'Access denied.');
        }

        $this->requireCustomerSupportBrandId();
        $pageData = $this->pagePayload();

        return $this->customerSupportUiResponse( array_merge($pageData, array(
            'page' => 'automation',
            'pageTitle' => 'Automation',
            'authorization' => $this->getCustomerSupportAuthorizationContext(),
            'customer_support_success' => session()->getFlashdata('customer_support_success'),
            'customer_support_error' => session()->getFlashdata('customer_support_error')
        )));
    }

    /**
     * Rules, macros, saved views, and editor catalog for the selected tab.
     *
     * @return array
     */
    public function pagePayload()
    {
        $tab = trim((string) $this->request->getGet('tab'));
        if (!in_array($tab, array('rules', 'macros', 'history', 'views'), true)) {
            if ($this->canCustomerSupport('automation.view')) {
                $tab = 'rules';
            } elseif ($this->canCustomerSupport('macro.view')) {
                $tab = 'macros';
            } elseif ($this->canCustomerSupport('saved_view.view')) {
                $tab = 'views';
            } else {
                $tab = 'history';
            }
        }

        $automation = new AutomationService();
        $macros = new MacroService();
        $views = new SavedViewService();
        $teams = array();

        try {
            $teams = (new TeamService())->getManagedTeams();
        } catch (\Throwable $e) {
            $teams = array();
        }

        $ruleRows = $this->canCustomerSupport('automation.view') ? $automation->getPageData()['automationRules'] : array();
        $catalog = array();
        $details = array();
        if ($tab === 'rules' && $this->canCustomerSupport('automation.view')) {
            $catalog = $automation->getBuilderCatalog();
            $details = $this->automationRuleDetails($automation, $ruleRows);
        }

        $pageData = array(
            'ready' => $automation->isReady() && $macros->isReady() && $views->isReady(),
            'automationTab' => $tab,
            'automationRules' => $ruleRows,
            'automationRuns' => $this->canCustomerSupport('automation.view') ? $automation->listRuns(75) : array(),
            'automationEvents' => $automation->supportedEvents(),
            'automationFields' => $automation->supportedFields(),
            'automationOperators' => $automation->supportedOperators(),
            'automationActionTypes' => $automation->supportedActionTypes(),
            'macros' => $this->canCustomerSupport('macro.view') ? $macros->listMacros(false) : array(),
            'savedViews' => $this->canCustomerSupport('saved_view.view') ? $views->listTicketViews($this->personId()) : array(),
            'automationTeams' => is_array($teams) ? $teams : array(),
            'automationCatalog' => $catalog,
            'automationRuleDetails' => $details
        );

        return $pageData;
    }


    /**
     * @param AutomationService $automation
     * @param array $rules
     * @return array
     */
    protected function automationRuleDetails(AutomationService $automation, array $rules)
    {
        $details = array();
        foreach ($rules as $rule) {
            if (empty($rule['id'])) {
                continue;
            }
            $detail = $automation->getRuleDetail((int) $rule['id']);
            if ($detail) {
                $details[] = $detail;
            }
        }
        return $details;
    }


}
