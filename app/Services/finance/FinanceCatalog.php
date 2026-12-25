<?php

namespace App\Services\Finance;

/**
 * Screens that have a real API. The shell does not list anything else.
 */
class FinanceCatalog
{
    public static function navigation(array $modules)
    {
        $home = array(
            array('id' => 'dashboard', 'label' => 'Combined Dashboard'),
            array('id' => 'activity', 'label' => 'Recent Activities'),
            array('id' => 'approvals', 'label' => 'Pending Approvals'),
            array('id' => 'notifications', 'label' => 'Notifications'),
        );
        $finance = array(
            array('id' => 'dashboard', 'label' => 'Dashboard'),
            array('id' => 'items', 'label' => 'Items'),
            array('id' => 'customers', 'label' => 'Customers'),
            array('id' => 'quotes', 'label' => 'Quotes'),
            array('id' => 'sales-orders', 'label' => 'Sales Orders'),
            array('id' => 'invoices', 'label' => 'Invoices'),
            array('id' => 'credit-notes', 'label' => 'Credit Notes'),
            array('id' => 'payments-received', 'label' => 'Payments Received'),
            array('id' => 'vendors', 'label' => 'Vendors'),
            array('id' => 'purchase-orders', 'label' => 'Purchase Orders'),
            array('id' => 'bills', 'label' => 'Bills'),
            array('id' => 'payments-made', 'label' => 'Payments Made'),
            array('id' => 'expenses', 'label' => 'Expenses'),
            array('id' => 'banking', 'label' => 'Banking and Cash'),
            array('id' => 'profit-loss', 'label' => 'Profit and Loss'),
            array('id' => 'cash-flow', 'label' => 'Cash Flow Management'),
            array('id' => 'gst', 'label' => 'GST and Tax Overview'),
            array('id' => 'budgets', 'label' => 'Budget Management'),
            array('id' => 'approvals', 'label' => 'Financial Approvals'),
            array('id' => 'projects', 'label' => 'Projects and Time Tracking'),
            array('id' => 'reports', 'label' => 'Financial Reports'),
            array('id' => 'documents', 'label' => 'Documents'),
            array('id' => 'planning', 'label' => 'Financial Planning'),
            array('id' => 'settings', 'label' => 'Finance Settings'),
        );
        $accounting = array(
            array('id' => 'gateway', 'label' => 'Accounting Gateway'),
            array('id' => 'groups', 'label' => 'Groups'),
            array('id' => 'ledgers', 'label' => 'Ledgers'),
            array('id' => 'voucher-types', 'label' => 'Voucher Types'),
            array('id' => 'stock-items', 'label' => 'Inventory Masters'),
            array('id' => 'fixed-assets', 'label' => 'Fixed Assets'),
            array('id' => 'vouchers', 'label' => 'Vouchers'),
            array('id' => 'posting-requests', 'label' => 'Posting Requests'),
            array('id' => 'purchase-register', 'label' => 'Purchase Register'),
            array('id' => 'sales-register', 'label' => 'Sales Register'),
            array('id' => 'receivables', 'label' => 'Receivables'),
            array('id' => 'payables', 'label' => 'Payables'),
            array('id' => 'cash-book', 'label' => 'Banking and Cash'),
            array('id' => 'gst', 'label' => 'GST and Tax Management'),
            array('id' => 'day-book', 'label' => 'Day Book'),
            array('id' => 'trial-balance', 'label' => 'Trial Balance'),
            array('id' => 'profit-loss', 'label' => 'Profit and Loss'),
            array('id' => 'balance-sheet', 'label' => 'Balance Sheet'),
            array('id' => 'cash-flow', 'label' => 'Cash Flow'),
            array('id' => 'outstanding', 'label' => 'Outstanding'),
            array('id' => 'closing', 'label' => 'Financial Closing'),
            array('id' => 'settings', 'label' => 'Accounting Settings'),
        );
        $common = array(
            array('id' => 'appearance', 'label' => 'Appearance'),
            array('id' => 'theme', 'label' => 'Custom Theme Builder'),
            array('id' => 'language', 'label' => 'Language'),
            array('id' => 'timezone', 'label' => 'Timezone and Date Format'),
            array('id' => 'notifications', 'label' => 'Notifications'),
            array('id' => 'employees', 'label' => 'Employee Directory'),
            array('id' => 'roles', 'label' => 'Roles and Permissions'),
        );
        $nav = array('common' => $common);
        if (!empty($modules['home'])) {
            $nav['home'] = $home;
        }
        if (!empty($modules['finance'])) {
            $nav['finance'] = $finance;
        }
        if (!empty($modules['accounting'])) {
            $nav['accounting'] = $accounting;
        }
        return $nav;
    }

    public static function allows($workspace, $page, array $modules)
    {
        $nav = self::navigation($modules);
        if (empty($nav[$workspace])) {
            return false;
        }
        foreach ($nav[$workspace] as $item) {
            if ($item['id'] === $page) {
                return true;
            }
        }
        return false;
    }
}
