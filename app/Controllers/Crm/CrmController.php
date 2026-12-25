<?php

namespace App\Controllers\Crm;

/**
 * CRM HTML entry — Views/Crm/standalone.php, which loads the Sales screen.
 */
class CrmController extends CrmBaseController
{
    public function index()
    {
        return $this->renderCrmShell(
            $this->getSalesBaseViewData(array(
                'page_title' => 'CRM',
                'active_module' => 'crm',
                'default_hash' => '#crm/dashboard',
            ))
        );
    }

    public function admin()
    {
        return $this->index();
    }

    public function context()
    {
        $ctx = $this->getSalesContext();
        $ctx['module'] = 'crm';
        return $this->crmJsonSuccess($ctx, 'CRM context loaded.');
    }

    public function page($page = 'dashboard')
    {
        $page = $this->normalizeSalesPageKey($page);
        $allowed = array(
            'dashboard', 'leads', 'contacts', 'accounts', 'activities',
            'communications', 'campaigns', 'sources', 'customer-360',
            'opportunities', 'handoffs', 'reports', 'integrations', 'settings',
            'users',
        );
        if (!in_array($page, $allowed, true)) {
            return $this->salesHtmlError('CRM page not found: ' . $page, 404);
        }
        return $this->renderCrmShell(
            $this->getSalesBaseViewData(array(
                'page_title' => 'CRM · ' . ucwords(str_replace('-', ' ', $page)),
                'active_module' => 'crm',
                'active_page' => $page,
                'default_hash' => '#crm/' . $page,
            ))
        );
    }
}
