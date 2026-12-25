<?php

namespace App\Controllers\Sales;

class SalesController extends SalesBaseController
{
    public function index()
    {
        $data = $this->getSalesBaseViewData(array(
            'page_title' => 'Sales Management',
            'active_module' => 'sales',
        ));
        $mods = $data['sales_context']['modules'] ?? array();
        // Prefer Home when both CRM + Sales are on; otherwise Sales dashboard.
        if (empty($data['default_hash'])) {
            $data['default_hash'] = !empty($mods['home']) ? '#home' : '#sales/dashboard';
        }
        return $this->renderSalesShell($data);
    }

    public function admin()
    {
        return $this->index();
    }

    public function legacy()
    {
        return $this->renderSalesLegacyShell(
            $this->getSalesBaseViewData(array(
                'page_title' => 'Sales (legacy pages)',
                'active_module' => 'dashboard',
            ))
        );
    }

    public function context()
    {
        return $this->salesJsonSuccess($this->getSalesContext(), 'Sales context loaded.');
    }

    public function page($page = 'dashboard')
    {
        $page = $this->normalizeSalesPageKey($page);

        $allowed = array(
            'dashboard',
            'leads',
            'contacts',
            'accounts',
            'deals',
            'forecasts',
            'documents',
            'campaigns',
            'activities',
            'tasks',
            'meetings',
            'calls',
            'follow-ups',
            'products',
            'price-books',
            'quotes',
            'orders',
            'purchase-orders',
            'invoices',
            'vendors',
            'cases',
            'solutions',
            'salesinbox',
            'social',
            'visits',
            'field-tracking',
            'projects',
            'reports',
            'analytics',
            'workflow',
            'integrations',
            'settings',
            'integ-zoho',
            'integ-google',
            'integ-microsoft',
            'integ-extension',
            'integ-facebook',
            'integ-linkedin',
            'integ-tiktok',
            'marketplace-all',
            'marketplace-installed',
            'marketplace-updates',
        );

        if (!in_array($page, $allowed, true)) {
            return $this->salesHtmlError('Sales page not found: ' . $page, 404);
        }

        try {
            return $this->renderSalesPartial($page, $this->getSalesBaseViewData(array(
                'page_title' => ucwords(str_replace('-', ' ', $page)),
                'active_page' => $page,
                'module_key' => $page,
            )));
        } catch (\Throwable $e) {
            log_message('error', 'Sales page ' . $page . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
            return $this->salesHtmlError('Sales page failed to load: ' . $e->getMessage(), 500);
        }
    }
}
