<?php

namespace App\Models;

/**
 * FinanceDemoModel
 * Supplies page metadata for the JS-driven demo shell.
 * PHP 7.4.33 compatible.
 */
class FinanceDemoModel extends FinanceBaseModel
{
    public function getSidebarModules()
    {
        return array(
            array('slug' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'layout-dashboard'),
            array('slug' => 'company-setup', 'label' => 'Company Setup', 'icon' => 'building-2'),
            array('slug' => 'general-ledger', 'label' => 'General Ledger', 'icon' => 'book-open'),
            array('slug' => 'accounts-payable', 'label' => 'Accounts Payable', 'icon' => 'receipt-text'),
            array('slug' => 'accounts-receivable', 'label' => 'Accounts Receivable', 'icon' => 'wallet-cards'),
            array('slug' => 'banking-cash', 'label' => 'Banking & Cash', 'icon' => 'landmark'),
            array('slug' => 'inventory', 'label' => 'Inventory', 'icon' => 'boxes'),
            array('slug' => 'assets', 'label' => 'Assets', 'icon' => 'factory'),
            array('slug' => 'budget-controls', 'label' => 'Budget & Controls', 'icon' => 'target'),
            array('slug' => 'tax-management', 'label' => 'Tax Management', 'icon' => 'badge-indian-rupee'),
            array('slug' => 'payroll-finance', 'label' => 'Payroll Finance', 'icon' => 'users-round'),
            array('slug' => 'financial-reports', 'label' => 'Financial Reports', 'icon' => 'file-bar-chart'),
            array('slug' => 'settings', 'label' => 'Settings', 'icon' => 'settings'),
            array('slug' => 'roles-permissions', 'label' => 'Roles & Permissions', 'icon' => 'shield-check')
        );
    }

    public function getPageMeta($slug)
    {
        $titles = array(
            'dashboard' => 'Dashboard',
            'company-setup' => 'Company Setup',
            'general-ledger' => 'General Ledger',
            'accounts-payable' => 'Accounts Payable',
            'accounts-receivable' => 'Accounts Receivable',
            'banking-cash' => 'Banking & Cash',
            'inventory' => 'Inventory',
            'assets' => 'Assets',
            'budget-controls' => 'Budget & Controls',
            'tax-management' => 'Tax Management',
            'payroll-finance' => 'Payroll Finance',
            'financial-reports' => 'Financial Reports',
            'settings' => 'Settings',
            'roles-permissions' => 'Roles & Permissions'
        );

        return array(
            'slug' => $slug,
            'title' => isset($titles[$slug]) ? $titles[$slug] : 'Dashboard',
        );
    }
}
