<?php
$pageEndpoint  = site_url('finance/page');
$assetBase     = base_url('finance_assest');
$initialModule = isset($initial_module) && $initial_module !== '' ? $initial_module : 'dashboard';

$pageTitle     = isset($page_title) && $page_title !== '' ? $page_title : 'ERP System';
$companyName   = isset($company_name) && $company_name !== '' ? $company_name : 'ERP System';
$userInitials  = isset($user_initials) && $user_initials !== '' ? $user_initials : 'U';
$userName      = isset($user_name) && $user_name !== '' ? $user_name : 'User';
$userRole      = isset($user_role) && $user_role !== '' ? $user_role : 'Admin';
$sidebarItems  = isset($sidebar_modules) && is_array($sidebar_modules) ? $sidebar_modules : array();
$financePermissions = isset($permissions) && is_array($permissions) ? $permissions : array();
$financeRoleKeys = isset($role_keys) && is_array($role_keys) ? $role_keys : array();

if (!function_exists('fincore_can_view_module')) {
    function fincore_can_view_module($slug, array $permissions, array $roleKeys)
    {
        if (in_array('*', $permissions, true) || in_array('admin', $roleKeys, true)) {
            return true;
        }

        $slug = (string) $slug;
        $keys = array(
            $slug . '.view',
            str_replace('-', '_', $slug) . '.view',
            str_replace('_', '-', $slug) . '.view',
        );

        foreach ($keys as $key) {
            if (in_array($key, $permissions, true)) {
                return true;
            }
        }

        return false;
    }
}

/*
 * Safe sidebar normalization.
 * Keep controller-provided modules intact, remove duplicates,
 * place Vouchers immediately after General Ledger,
 * and place Requests immediately after Financial Reports.
 * PHP 7.4.33 compatible.
 */
$forcedSidebarModules = array(
    'vouchers' => array(
        'slug'  => 'vouchers',
        'label' => 'Vouchers',
        'icon'  => 'receipt-text'
    ),
    'requests' => array(
        'slug'  => 'requests',
        'label' => 'Requests',
        'icon'  => 'inbox'
    ),
    'vendor-return-settlements' => array(
        'slug'  => 'vendor-return-settlements',
        'label' => 'Vendor Return Settlements',
        'icon'  => 'undo-2'
    )
);

$normalizedSidebarItems = array();
$insertedSidebarModules = array(
    'vouchers' => false,
    'requests' => false,
    'vendor-return-settlements' => false
);

foreach ($sidebarItems as $existingModule) {
    if (!is_array($existingModule)) {
        continue;
    }

    $moduleSlug = isset($existingModule['slug']) ? (string) $existingModule['slug'] : '';

    if ($moduleSlug === 'vouchers' || $moduleSlug === 'requests' || $moduleSlug === 'vendor-return-settlements') {
        continue;
    }

    $normalizedSidebarItems[] = $existingModule;

    if ($moduleSlug === 'general-ledger' && fincore_can_view_module('vouchers', $financePermissions, $financeRoleKeys)) {
        $normalizedSidebarItems[] = $forcedSidebarModules['vouchers'];
        $insertedSidebarModules['vouchers'] = true;
    }

    if ($moduleSlug === 'accounts-payable' && fincore_can_view_module('vendor-return-settlements', $financePermissions, $financeRoleKeys)) {
        $normalizedSidebarItems[] = $forcedSidebarModules['vendor-return-settlements'];
        $insertedSidebarModules['vendor-return-settlements'] = true;
    }

    if ($moduleSlug === 'financial-reports' && fincore_can_view_module('requests', $financePermissions, $financeRoleKeys)) {
        $normalizedSidebarItems[] = $forcedSidebarModules['requests'];
        $insertedSidebarModules['requests'] = true;
    }
}

if (!$insertedSidebarModules['vouchers'] && fincore_can_view_module('vouchers', $financePermissions, $financeRoleKeys)) {
    $normalizedSidebarItems[] = $forcedSidebarModules['vouchers'];
}

if (!$insertedSidebarModules['requests'] && fincore_can_view_module('requests', $financePermissions, $financeRoleKeys)) {
    $normalizedSidebarItems[] = $forcedSidebarModules['requests'];
}

if (!$insertedSidebarModules['vendor-return-settlements'] && fincore_can_view_module('vendor-return-settlements', $financePermissions, $financeRoleKeys)) {
    $normalizedSidebarItems[] = $forcedSidebarModules['vendor-return-settlements'];
}

$sidebarItems = array_values(array_filter($normalizedSidebarItems, function ($module) use ($financePermissions, $financeRoleKeys) {
    if (!is_array($module)) {
        return false;
    }

    $slug = isset($module['slug']) ? (string) $module['slug'] : '';
    return $slug === '' || fincore_can_view_module($slug, $financePermissions, $financeRoleKeys);
}));

/* =========================================================
   Shell context defaults for company switcher, fiscal year,
   branch selector and user profile dropdown.
   Controller-provided arrays are used when available; safe
   fallback data keeps the UI usable in demo mode.
========================================================= */
$financeCompanyId      = isset($company_id) ? (int) $company_id : 1;
$financeCompanyBrand   = isset($company_brand) && $company_brand !== '' ? (string) $company_brand : 'Primary';
$financeCompanyEmail   = isset($company_email) && $company_email !== '' ? (string) $company_email : 'finance@example.com';
$financeCompanyPhone   = isset($company_phone) && $company_phone !== '' ? (string) $company_phone : '+91 00000 00000';
$financeCompanyWebsite = isset($company_website) && $company_website !== '' ? (string) $company_website : 'www.example.com';
$financeCompanyAddress = isset($company_address) && $company_address !== '' ? (string) $company_address : 'Registered office address';
$financeCompanyTaxId   = isset($company_tax_id) && $company_tax_id !== '' ? (string) $company_tax_id : 'Not configured';
$userEmail             = isset($user_email) && $user_email !== '' ? (string) $user_email : (isset($appuser) && $appuser !== '' ? (string) $appuser : 'user@example.com');
$userPhone             = isset($user_phone) && $user_phone !== '' ? (string) $user_phone : '+91 98765 43210';

$financeCompanyProfile = array(
    'id'      => $financeCompanyId,
    'name'    => $companyName,
    'subtitle'=> 'Finance & Accounting',
    'brand'   => $financeCompanyBrand,
    'email'   => $financeCompanyEmail,
    'phone'   => $financeCompanyPhone,
    'website' => $financeCompanyWebsite,
    'address' => $financeCompanyAddress,
    'tax_id'  => $financeCompanyTaxId,
    'logo'    => isset($company_logo) ? (string) $company_logo : ''
);

$financeCompanyOptions = isset($available_companies) && is_array($available_companies) && !empty($available_companies)
    ? $available_companies
    : array(
        $financeCompanyProfile,
        array(
            'id' => 2,
            'name' => 'BluePeak Solutions Pvt. Ltd.',
            'subtitle' => 'Consulting & Services',
            'brand' => 'BluePeak',
            'email' => 'finance@bluepeak.example',
            'phone' => '+91 90000 00002',
            'website' => 'www.bluepeak.example',
            'address' => 'Branch office address',
            'tax_id' => 'Not configured',
            'logo' => ''
        ),
        array(
            'id' => 3,
            'name' => 'Nexora Technologies Ltd.',
            'subtitle' => 'Technology & Software',
            'brand' => 'Nexora',
            'email' => 'finance@nexora.example',
            'phone' => '+91 90000 00003',
            'website' => 'www.nexora.example',
            'address' => 'Technology park address',
            'tax_id' => 'Not configured',
            'logo' => ''
        ),
        array(
            'id' => 4,
            'name' => 'Harbor Industries Pvt. Ltd.',
            'subtitle' => 'Manufacturing',
            'brand' => 'Harbor',
            'email' => 'finance@harbor.example',
            'phone' => '+91 90000 00004',
            'website' => 'www.harbor.example',
            'address' => 'Industrial estate address',
            'tax_id' => 'Not configured',
            'logo' => ''
        )
    );

$financeFiscalYears = isset($fiscal_years) && is_array($fiscal_years) && !empty($fiscal_years)
    ? $fiscal_years
    : array('FY 2024-25', 'FY 2025-26', 'FY 2026-27');
$activeFiscalYear = isset($active_fiscal_year) && $active_fiscal_year !== '' ? (string) $active_fiscal_year : (isset($_GET['fiscal_year']) && $_GET['fiscal_year'] !== '' ? (string) $_GET['fiscal_year'] : (string) $financeFiscalYears[0]);

$financeBranches = isset($branches) && is_array($branches) && !empty($branches)
    ? $branches
    : array(
        array('id' => 1, 'name' => 'Head Office'),
        array('id' => 2, 'name' => 'Branch 2'),
        array('id' => 3, 'name' => 'Branch 3')
    );
$activeBranchId = isset($active_branch_id) ? (int) $active_branch_id : (isset($_GET['branch_id']) ? (int) $_GET['branch_id'] : 1);

$financeShellContext = array(
    'company' => $financeCompanyProfile,
    'companies' => $financeCompanyOptions,
    'fiscal_years' => $financeFiscalYears,
    'active_fiscal_year' => $activeFiscalYear,
    'branches' => $financeBranches,
    'active_branch_id' => $activeBranchId,
    'user' => array(
        'name' => $userName,
        'role' => $userRole,
        'email' => $userEmail,
        'phone' => $userPhone,
        'initials' => $userInitials
    ),
    'settings' => isset($finance_shell_settings) && is_array($finance_shell_settings) ? $finance_shell_settings : array()
);

$financeShellSettingsJson = json_encode(isset($finance_shell_settings) && is_array($finance_shell_settings) ? $finance_shell_settings : array(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

$financeSidebarSectionMap = array(
    'dashboard' => 'MAIN',
    'company-setup' => 'FINANCE OPERATIONS',
    'general-ledger' => 'FINANCE OPERATIONS',
    'vouchers' => 'FINANCE OPERATIONS',
    'accounts-payable' => 'FINANCE OPERATIONS',
    'vendor-return-settlements' => 'FINANCE OPERATIONS',
    'accounts-receivable' => 'FINANCE OPERATIONS',
    'banking-cash' => 'FINANCE OPERATIONS',
    'inventory' => 'FINANCE OPERATIONS',
    'assets' => 'FINANCE OPERATIONS',
    'budget-controls' => 'PLANNING & CONTROL',
    'tax-management' => 'PLANNING & CONTROL',
    'payroll-finance' => 'PLANNING & CONTROL',
    'financial-reports' => 'REPORTING',
    'requests' => 'ADMINISTRATION',
    'settings' => 'ADMINISTRATION',
    'roles-permissions' => 'ADMINISTRATION',
    'accounting-controls' => 'ADMINISTRATION'
);

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($pageTitle); ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Devanagari:wght@400;500;600;700&family=Noto+Sans+Telugu:wght@400;500;600;700&family=Noto+Sans+Tamil:wght@400;500;600;700&family=Outfit:wght@400;500;550;600;650;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="<?= $assetBase; ?>/css/fincore.css">
    <link rel="stylesheet" href="<?= $assetBase; ?>/css/fincore-modules.css">
    <link rel="stylesheet" href="<?= $assetBase; ?>/css/global.css">

    <style>
        /* =========================================================
           ERP full-width shell layout
           Colors must come only from global.css variables.
        ========================================================= */

        :root {
            --finance-shell-sidebar-width: 286px;
            --finance-shell-sidebar-closed: 56px;
            --finance-shell-topbar-height: 60px;
            --finance-shell-radius: var(--erp-radius-md, 8px);
            --finance-shell-radius-lg: var(--erp-radius-md, 8px);
            --finance-shell-transition: 300ms ease-in-out;
        }

        * {
            box-sizing: border-box;
        }

        body.finance-lang-hi,
        body.finance-lang-hi .finance-app-shell {
            font-family: "Noto Sans Devanagari", "Outfit", system-ui, sans-serif;
        }

        body.finance-lang-te,
        body.finance-lang-te .finance-app-shell {
            font-family: "Noto Sans Telugu", "Outfit", system-ui, sans-serif;
        }

        body.finance-lang-ta,
        body.finance-lang-ta .finance-app-shell {
            font-family: "Noto Sans Tamil", "Outfit", system-ui, sans-serif;
        }

        html,
        body {
            width: 100%;
            height: 100%;
            overflow: hidden;
        }

        body {
            margin: 0;
            font-family: var(--erp-font, "Outfit", system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif);
            background: var(--erp-page-bg);
            color: var(--erp-text);
        }

        button,
        input,
        select,
        textarea {
            font-family: inherit;
        }

        button {
            cursor: pointer;
        }

        .finance-app-shell {
            width: 100%;
            max-width: 100%;
            min-width: 0;
            height: 100vh;
            display: flex;
            overflow: hidden;
            background: var(--erp-app-bg);
        }

        .finance-sidebar {
            width: var(--finance-shell-sidebar-width);
            flex: 0 0 var(--finance-shell-sidebar-width);
            height: 100vh;
            min-height: 100vh;
            position: relative;
            z-index: 30;
            background: var(--erp-sidebar-glass);
            border-right: 1px solid var(--erp-line);
            padding: 14px 12px;
            display: flex;
            flex-direction: column;
            gap: 12px;
            overflow: hidden;
            transition: width var(--finance-shell-transition), flex-basis var(--finance-shell-transition), transform var(--finance-shell-transition);
        }

        .finance-brand {
            width: 100%;
            min-height: 58px;
            border: 1px solid transparent;
            background: transparent;
            border-radius: var(--finance-shell-radius-lg);
            padding: 8px 10px;
            display: flex;
            align-items: center;
            gap: 11px;
            color: var(--erp-text);
            text-align: left;
            transition: background var(--finance-shell-transition), border-color var(--finance-shell-transition), color var(--finance-shell-transition);
        }

        .finance-brand:hover,
        .finance-nav-link:hover,
        .finance-nav-link.is-active {
            background: var(--erp-primary-soft);
            color: var(--erp-primary-dark);
            border-color: var(--erp-primary-border);
        }

        body.finance-dark-mode .finance-brand:hover,
        body.finance-dark-mode .finance-nav-link:hover,
        body.finance-dark-mode .finance-nav-link.is-active {
            color: var(--erp-primary-hover);
        }

        .finance-brand-mark {
            width: 40px;
            height: 40px;
            flex: 0 0 40px;
            border-radius: var(--finance-shell-radius-lg);
            display: inline-grid;
            place-items: center;
            color: var(--erp-white);
            font-weight: 600;
            overflow: hidden;
            background: var(--erp-brand-gradient);
            box-shadow: var(--erp-shadow-sm);
        }

        .finance-brand-mark img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .finance-brand-copy {
            min-width: 0;
        }

        .finance-brand-copy strong {
            display: block;
            font-size: 14px;
            font-weight: 600;
            line-height: 1.1;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .finance-brand-copy small {
            display: block;
            margin-top: 4px;
            color: var(--erp-muted);
            font-size: 11px;
            font-weight: 500;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .finance-nav {
            flex: 1;
            overflow-y: auto;
            overflow-x: hidden;
            display: flex;
            flex-direction: column;
            gap: 5px;
            padding: 2px 2px 18px 0;
            scrollbar-width: thin;
            scrollbar-color: var(--erp-scrollbar) transparent;
        }

        .finance-nav-section-title {
            margin: 14px 8px 5px;
            color: var(--erp-muted);
            font-size: 10.5px;
            line-height: 1;
            font-weight: 600;
            letter-spacing: .12em;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .finance-nav-section-title:first-child {
            margin-top: 4px;
        }

        .finance-nav::-webkit-scrollbar,
        .finance-main-content::-webkit-scrollbar,
        .finance-modal-body::-webkit-scrollbar {
            width: 7px;
        }

        .finance-nav::-webkit-scrollbar-thumb,
        .finance-main-content::-webkit-scrollbar-thumb,
        .finance-modal-body::-webkit-scrollbar-thumb {
            background: var(--erp-scrollbar);
            border-radius: var(--erp-radius-xs);
        }

        .finance-nav::-webkit-scrollbar-thumb:hover,
        .finance-main-content::-webkit-scrollbar-thumb:hover,
        .finance-modal-body::-webkit-scrollbar-thumb:hover {
            background: var(--erp-scrollbar-hover);
        }

        .finance-nav-link {
            width: 100%;
            height: 42px;
            min-height: 42px;
            border: 1px solid transparent;
            background: transparent;
            border-radius: var(--finance-shell-radius-lg);
            padding: 0 11px;
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--erp-text-soft);
            text-align: left;
            font-size: 12.5px;
            font-weight: 600;
            transition: background var(--finance-shell-transition), border-color var(--finance-shell-transition), color var(--finance-shell-transition);
        }

        .finance-nav-link svg {
            width: 17px;
            height: 17px;
            flex: 0 0 17px;
        }

        .finance-nav-link span {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .finance-collapse-btn {
            position: absolute;
            left: 12px;
            right: 12px;
            bottom: 12px;
            height: 42px;
            border: 1px solid var(--erp-line);
            border-radius: var(--finance-shell-radius-lg);
            background: var(--erp-surface-soft);
            color: var(--erp-primary);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 12px;
            font-weight: 600;
            transition: background var(--finance-shell-transition), border-color var(--finance-shell-transition), color var(--finance-shell-transition);
        }

        .finance-collapse-btn::after {
            content: "Collapse";
        }

        .finance-collapse-btn:hover,
        .finance-mobile-menu:hover,
        .finance-top-icon-btn:hover,
        .finance-profile:hover,
        .finance-icon-btn:hover {
            background: var(--erp-primary-soft);
            border-color: var(--erp-primary-border);
            color: var(--erp-primary-dark);
        }

        .finance-collapse-btn svg {
            width: 18px;
            height: 18px;
        }

        body.finance-sidebar-collapsed .finance-sidebar {
            width: var(--finance-shell-sidebar-closed);
            flex-basis: var(--finance-shell-sidebar-closed);
        }

        body.finance-sidebar-collapsed .finance-brand {
            justify-content: center;
            padding-left: 0;
            padding-right: 0;
        }

        body.finance-sidebar-collapsed .finance-brand-copy,
        body.finance-sidebar-collapsed .finance-nav-link span {
            display: none;
        }

        body.finance-sidebar-collapsed .finance-nav-link {
            justify-content: center;
            padding-left: 0;
            padding-right: 0;
        }

        body.finance-sidebar-collapsed .finance-collapse-btn {
            left: 10px;
            right: 10px;
        }

        body.finance-sidebar-collapsed .finance-collapse-btn::after {
            content: "";
        }

        .finance-nav-wrap {
            position: relative;
            flex: 1;
            min-height: 0;
            display: flex;
            flex-direction: column;
        }

        body.finance-sidebar-collapsed .finance-nav-section-title {
            display: none;
        }

        .finance-workspace {
            flex: 1;
            min-width: 0;
            height: 100vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            background: var(--erp-app-bg);
        }

        .finance-topbar {
            height: var(--finance-shell-topbar-height);
            min-height: var(--finance-shell-topbar-height);
            flex: 0 0 var(--finance-shell-topbar-height);
            position: sticky;
            top: 0;
            z-index: 20;
            background: var(--erp-surface);
            border-bottom: 1px solid var(--erp-line);
            display: flex;
            align-items: center;
            justify-content: flex-start;
            gap: 12px;
            padding: 0 18px;
            overflow: visible;
        }

        .finance-mobile-menu {
            display: none;
            width: 40px;
            height: 40px;
            border: 1px solid var(--erp-line);
            background: var(--erp-surface);
            color: var(--erp-text);
            border-radius: var(--finance-shell-radius-lg);
            align-items: center;
            justify-content: center;
            flex: 0 0 auto;
            margin-right: auto;
        }

        .finance-mobile-menu svg {
            width: 18px;
            height: 18px;
        }

        .finance-topbar-left {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            flex: 0 0 auto;
            min-width: 0;
        }

        .finance-topbar-title {
            display: none !important;
            min-width: 0;
            font-size: 12px;
            font-weight: 500;
            color: var(--erp-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 120px;
        }

        .finance-topbar-title strong {
            color: var(--erp-text);
            font-weight: 600;
            font-size: 12px;
        }

        .finance-topbar-search {
            flex: 1 1 auto;
            min-width: 0;
            max-width: 460px;
            display: flex;
            align-items: center;
        }

        .finance-topbar-context {
            flex: 0 0 auto;
            display: inline-flex;
            align-items: center;
        }

        .finance-topbar-right {
            margin-left: auto;
            flex: 0 0 auto;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            min-width: 0;
        }

        .finance-shell-tools {
            display: inline-flex;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
            flex: 0 0 auto;
            position: relative;
        }

        .finance-top-icon-btn {
            position: relative;
            width: 40px;
            height: 40px;
            border: 1px solid var(--erp-line);
            background: var(--erp-surface);
            color: var(--erp-text);
            border-radius: var(--finance-shell-radius-lg);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: background var(--finance-shell-transition), border-color var(--finance-shell-transition), color var(--finance-shell-transition);
        }

        .finance-top-icon-btn svg,
        .finance-top-icon-btn .finance-top-icon-svg {
            width: 18px;
            height: 18px;
            flex: 0 0 18px;
            display: block;
        }

        .finance-notification-dot {
            position: absolute;
            top: -5px;
            right: -5px;
            min-width: 18px;
            height: 18px;
            border-radius: var(--erp-radius-xs);
            background: var(--erp-danger);
            color: var(--erp-white);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0 5px;
            font-size: 10px;
            font-weight: 600;
            border: 2px solid var(--erp-surface);
        }

        .finance-notification-dot.is-hidden {
            display: none !important;
        }

        .finance-top-icon-btn.is-muted,
        body.finance-notifications-disabled #financeNotificationBtn {
            background: var(--erp-surface-muted);
            color: var(--erp-muted);
            border-color: var(--erp-line);
            opacity: .72;
        }

        .finance-top-icon-btn.is-muted:hover,
        body.finance-notifications-disabled #financeNotificationBtn:hover {
            background: var(--erp-surface-muted);
            color: var(--erp-muted);
            border-color: var(--erp-line);
        }

        .finance-notification-panel {
            position: absolute;
            top: calc(var(--finance-shell-topbar-height) - 10px);
            right: 0;
            width: 310px;
            z-index: 1210;
            border: 1px solid var(--erp-line);
            border-radius: var(--erp-radius-md);
            background: var(--erp-surface);
            color: var(--erp-text);
            box-shadow: var(--erp-shadow-lg);
            padding: 12px;
            display: none;
        }

        .finance-notification-panel.is-open {
            display: block;
        }

        .finance-notification-panel.is-disabled,
        body.finance-notifications-disabled .finance-notification-panel {
            display: none !important;
        }

        .finance-notification-panel strong {
            display: block;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .finance-notification-row {
            display: grid;
            grid-template-columns: 32px minmax(0, 1fr);
            gap: 9px;
            padding: 9px 6px;
            border-radius: var(--finance-shell-radius-lg);
        }

        .finance-notification-row:hover {
            background: var(--erp-surface-hover);
        }

        .finance-notification-row i {
            width: 32px;
            height: 32px;
            border-radius: var(--finance-shell-radius);
            background: var(--erp-primary-soft);
            color: var(--erp-primary);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-style: normal;
            font-size: 11px;
            font-weight: 600;
        }

        .finance-notification-row span {
            display: block;
            color: var(--erp-text);
            font-size: 12px;
            font-weight: 500;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .finance-notification-row small {
            display: block;
            color: var(--erp-muted);
            font-size: 11px;
            margin-top: 2px;
        }


        .finance-notification-headline {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            min-width: 0;
        }

        .finance-notification-dismiss {
            width: 24px;
            height: 24px;
            flex: 0 0 24px;
            border: 0;
            border-radius: var(--erp-radius-xs);
            background: transparent;
            color: var(--erp-muted);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0;
            opacity: .78;
        }

        .finance-notification-dismiss:hover {
            background: var(--erp-surface-muted);
            color: var(--erp-danger);
            opacity: 1;
        }

        .finance-notification-dismiss svg,
        .finance-notification-dismiss i {
            width: 14px !important;
            height: 14px !important;
            border-radius: 0 !important;
            background: transparent !important;
            color: currentColor !important;
            font-size: 14px !important;
        }

        .finance-notification-empty {
            padding: 18px 10px;
            text-align: center;
            color: var(--erp-muted);
            font-size: 12px;
            line-height: 1.45;
        }

        .finance-profile {
            height: 40px;
            border: 1px solid var(--erp-line);
            background: var(--erp-surface);
            color: var(--erp-text);
            border-radius: var(--erp-radius-md);
            padding: 4px 10px 4px 5px;
            display: inline-flex;
            align-items: center;
            gap: 9px;
            flex: 0 0 auto;
            transition: background var(--finance-shell-transition), border-color var(--finance-shell-transition), color var(--finance-shell-transition);
        }

        .finance-profile-avatar {
            width: 32px;
            height: 32px;
            border-radius: var(--erp-radius-md);
            display: inline-grid;
            place-items: center;
            background: var(--erp-primary-gradient);
            color: var(--erp-white);
            font-size: 12px;
            font-weight: 600;
            overflow: hidden;
        }

        .finance-profile-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .finance-profile strong {
            display: block;
            font-size: 12px;
            font-weight: 600;
            line-height: 1.05;
            max-width: 130px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .finance-profile small {
            display: block;
            margin-top: 2px;
            color: var(--erp-muted);
            font-size: 10.5px;
            font-weight: 500;
            max-width: 130px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .finance-profile svg {
            width: 15px;
            height: 15px;
            color: var(--erp-muted);
        }

        .finance-main-content {
            flex: 1;
            width: 100%;
            min-width: 0;
            height: calc(100vh - var(--finance-shell-topbar-height));
            overflow-y: auto;
            overflow-x: hidden;
            padding: 18px;
            scroll-behavior: smooth;
            scrollbar-width: thin;
            scrollbar-color: var(--erp-scrollbar) transparent;
        }

        .finance-main-content > .finance-page {
            width: 100%;
            max-width: none;
            margin: 0;
        }

        .finance-global-state {
            min-height: calc(100vh - var(--finance-shell-topbar-height) - 36px);
            border: 1px solid var(--erp-line);
            background: var(--erp-surface);
            border-radius: var(--erp-radius-md);
            display: grid;
            place-items: center;
            align-content: center;
            text-align: center;
            padding: 34px 20px;
            color: var(--erp-text);
            box-shadow: var(--erp-shadow-sm);
        }

        .finance-global-state strong {
            display: block;
            margin-top: 12px;
            font-size: 15px;
            font-weight: 600;
        }

        .finance-global-state span {
            display: block;
            margin-top: 5px;
            color: var(--erp-muted);
            font-size: 12.5px;
            font-weight: 500;
        }

        .finance-loader-ring {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            border: 3px solid var(--erp-primary-soft-2);
            border-top-color: var(--erp-primary);
            animation: financeSpin 800ms linear infinite;
        }

        .finance-state-icon {
            width: 48px;
            height: 48px;
            border-radius: var(--erp-radius-md);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: var(--erp-primary-soft);
            color: var(--erp-primary);
        }

        .finance-error-state .finance-state-icon {
            background: var(--erp-danger-soft);
            color: var(--erp-danger);
        }

        .finance-state-icon svg {
            width: 23px;
            height: 23px;
        }

        .finance-state-action {
            margin-top: 16px;
            height: 38px;
            border: 1px solid var(--erp-primary-border);
            border-radius: var(--erp-radius-xs);
            background: var(--erp-primary);
            color: var(--erp-white);
            padding: 0 18px;
            font-size: 12px;
            font-weight: 600;
        }

        .finance-state-action:hover {
            background: var(--erp-primary-hover);
        }

        .finance-modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: 999;
            background: var(--erp-overlay);
            display: grid;
            place-items: center;
            padding: 20px;
        }

        [hidden],
        .finance-modal-backdrop[hidden] {
            display: none !important;
        }

        .finance-modal {
            width: min(860px, 96vw);
            max-height: 90vh;
            overflow: hidden;
            background: var(--erp-surface);
            color: var(--erp-text);
            border: 1px solid var(--erp-line);
            border-radius: var(--erp-radius-md);
            box-shadow: var(--erp-shadow-lg);
            display: flex;
            flex-direction: column;
        }

        .finance-modal-head {
            padding: 15px 16px;
            border-bottom: 1px solid var(--erp-line);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .finance-modal-head strong {
            display: block;
            font-weight: 600;
        }

        .finance-modal-head span {
            display: block;
            color: var(--erp-muted);
            font-size: 12px;
            margin-top: 2px;
        }

        .finance-icon-btn {
            width: 38px;
            height: 38px;
            border: 1px solid var(--erp-line);
            background: var(--erp-surface-soft);
            color: var(--erp-text);
            border-radius: var(--finance-shell-radius-lg);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: background var(--finance-shell-transition), border-color var(--finance-shell-transition), color var(--finance-shell-transition);
        }

        .finance-modal-body {
            padding: 16px;
            overflow: auto;
            scrollbar-width: thin;
            scrollbar-color: var(--erp-scrollbar) transparent;
        }

        .finance-toast-host {
            position: fixed;
            top: 18px;
            right: 18px;
            z-index: 1200;
            display: grid;
            gap: 10px;
            width: min(360px, calc(100vw - 28px));
        }

        .finance-toast {
            min-height: 44px;
            border: 1px solid var(--erp-line);
            border-radius: var(--erp-radius-sm);
            background: var(--erp-surface);
            color: var(--erp-text);
            box-shadow: var(--erp-shadow-md);
            display: grid;
            grid-template-columns: 20px minmax(0, 1fr);
            align-items: center;
            gap: 9px;
            padding: 10px 12px;
            font-size: 12.5px;
            font-weight: 600;
            animation: financeToastIn 180ms ease both;
        }

        .finance-toast svg {
            width: 18px;
            height: 18px;
            color: var(--erp-primary);
        }

        .finance-toast-success svg {
            color: var(--erp-success);
        }

        .finance-toast-danger svg {
            color: var(--erp-danger);
        }

        .finance-toast.is-hiding {
            animation: financeToastOut 220ms ease both;
        }

        @keyframes financeSpin {
            to {
                transform: rotate(360deg);
            }
        }

        @keyframes financeToastIn {
            from {
                opacity: 0;
                transform: translateY(-8px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes financeToastOut {
            to {
                opacity: 0;
                transform: translateY(-8px);
            }
        }



        /* =========================================================
           Finance index shell refinement: company profile, company
           switcher, fiscal year, branch and user menu.
        ========================================================= */
        .finance-sidebar {
            overflow: visible;
        }

        .finance-nav-wrap {
            position: relative;
            flex: 1;
            min-height: 0;
            display: flex;
            flex-direction: column;
        }

        .finance-sidebar-header-toggle {
            width: 40px;
            height: 40px;
            padding: 0;
            border: 1px solid var(--erp-line);
            border-radius: var(--erp-radius-md);
            background: var(--erp-surface);
            color: var(--erp-text);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 auto;
            transition: background var(--finance-shell-transition), border-color var(--finance-shell-transition), color var(--finance-shell-transition);
        }

        .finance-sidebar-header-toggle:hover {
            background: var(--erp-primary-soft);
            border-color: var(--erp-primary-border);
            color: var(--erp-primary);
        }

        .finance-sidebar-header-toggle svg {
            width: 18px;
            height: 18px;
        }

        .finance-company-card {
            width: 100%;
            min-height: 66px;
            border: 1px solid var(--erp-line);
            background: var(--erp-surface);
            border-radius: var(--finance-shell-radius-lg);
            padding: 8px;
            display: grid;
            grid-template-columns: auto minmax(0, 1fr);
            gap: 8px;
            align-items: center;
            position: relative;
            box-shadow: var(--erp-shadow-sm);
        }

        .finance-company-main {
            min-width: 0;
            border: 0;
            background: transparent;
            color: var(--erp-text);
            padding: 0;
            display: grid;
            grid-template-columns: 42px minmax(0, 1fr);
            align-items: center;
            gap: 10px;
            text-align: left;
        }

        .finance-company-main:hover .finance-brand-mark {
            transform: translateY(-1px);
        }

        body.finance-sidebar-collapsed .finance-company-card {
            grid-template-columns: 1fr;
            grid-template-rows: auto auto;
            justify-items: center;
            gap: 8px;
            padding: 8px 6px;
        }

        body.finance-sidebar-collapsed .finance-sidebar-header-toggle {
            justify-self: center;
        }

        body.finance-sidebar-collapsed .finance-company-main {
            width: 100%;
            justify-content: center;
        }

        .finance-brand-mark {
            transition: transform var(--finance-shell-transition);
        }

        .finance-shell-popover {
            position: absolute;
            top: 78px;
            left: calc(100% + 14px);
            z-index: 90;
            border: 1px solid var(--erp-line);
            border-radius: var(--erp-radius-md);
            background: var(--erp-surface);
            color: var(--erp-text);
            box-shadow: var(--erp-shadow-lg);
            padding: 14px;
            display: none;
        }

        .finance-shell-popover.is-open {
            display: block;
        }

        .finance-shell-popover::before {
            content: "";
            position: absolute;
            top: 22px;
            left: -8px;
            width: 14px;
            height: 14px;
            background: var(--erp-surface);
            border-left: 1px solid var(--erp-line);
            border-bottom: 1px solid var(--erp-line);
            transform: rotate(45deg);
        }

        .finance-company-details-popover {
            width: 330px;
        }

        .finance-company-switch-popover {
            width: 318px;
            left: calc(100% + 362px);
        }

        .finance-popover-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            font-size: 13px;
            font-weight: 600;
            margin: 0 0 12px;
        }

        .finance-popover-company-head {
            display: grid;
            grid-template-columns: 46px minmax(0, 1fr);
            gap: 11px;
            align-items: center;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--erp-line);
            margin-bottom: 10px;
        }

        .finance-popover-company-head .finance-brand-mark {
            width: 46px;
            height: 46px;
            flex-basis: 46px;
        }

        .finance-popover-company-head strong {
            display: block;
            font-size: 14px;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .finance-popover-company-head small {
            display: block;
            color: var(--erp-muted);
            font-size: 11.5px;
            margin-top: 3px;
            font-weight: 500;
        }

        .finance-company-detail-row {
            display: grid;
            grid-template-columns: 20px 74px minmax(0, 1fr);
            gap: 8px;
            align-items: start;
            min-height: 30px;
            padding: 5px 0;
            color: var(--erp-text-soft);
            font-size: 12px;
            font-weight: 560;
        }

        .finance-company-detail-row i {
            width: 16px;
            height: 16px;
            margin-top: 1px;
            color: var(--erp-muted);
        }

        .finance-company-detail-row span {
            color: var(--erp-muted);
        }

        .finance-company-detail-row strong {
            color: var(--erp-text);
            font-size: 12px;
            font-weight: 600;
            text-align: right;
            line-height: 1.35;
            overflow-wrap: anywhere;
        }

        .finance-company-switch-link {
            margin-top: 12px;
            width: 100%;
            height: 42px;
            border: 1px solid var(--erp-primary-border);
            border-radius: var(--finance-shell-radius-lg);
            background: var(--erp-primary-soft);
            color: var(--erp-primary-dark);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 0 12px;
            font-size: 12.5px;
            font-weight: 600;
        }

        .finance-company-option {
            width: 100%;
            border: 1px solid transparent;
            background: transparent;
            border-radius: var(--erp-radius-sm);
            min-height: 58px;
            padding: 8px;
            display: grid;
            grid-template-columns: 40px minmax(0, 1fr) 20px;
            gap: 10px;
            align-items: center;
            color: var(--erp-text);
            text-align: left;
            transition: background var(--finance-shell-transition), border-color var(--finance-shell-transition);
        }

        .finance-company-option:hover,
        .finance-company-option.is-active {
            background: var(--erp-primary-soft);
            border-color: var(--erp-primary-border);
        }

        .finance-company-option-mark {
            width: 40px;
            height: 40px;
            border-radius: var(--erp-radius-sm);
            display: inline-grid;
            place-items: center;
            background: var(--erp-brand-gradient);
            color: var(--erp-white);
            font-weight: 600;
            overflow: hidden;
        }

        .finance-company-option:nth-child(3) .finance-company-option-mark {
            background: linear-gradient(135deg, var(--erp-info), var(--erp-accent));
        }

        .finance-company-option:nth-child(4) .finance-company-option-mark {
            background: linear-gradient(135deg, var(--erp-success), var(--erp-success-soft));
        }

        .finance-company-option:nth-child(5) .finance-company-option-mark {
            background: linear-gradient(135deg, var(--erp-warning), var(--erp-danger));
        }

        .finance-company-option-mark img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .finance-company-option strong {
            display: block;
            font-size: 12.5px;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .finance-company-option small {
            display: block;
            margin-top: 3px;
            color: var(--erp-muted);
            font-size: 11px;
            font-weight: 500;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .finance-company-option-check {
            width: 18px;
            height: 18px;
            border-radius: 50%;
            border: 1px solid var(--erp-line);
            color: transparent;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .finance-company-option.is-active .finance-company-option-check {
            border-color: var(--erp-primary);
            background: var(--erp-primary);
            color: var(--erp-white);
        }

        .finance-company-option-check svg {
            width: 12px;
            height: 12px;
        }

        .finance-company-list-footer {
            margin-top: 8px;
            padding-top: 10px;
            border-top: 1px solid var(--erp-line);
            width: 100%;
            border-left: 0;
            border-right: 0;
            border-bottom: 0;
            border-radius: 0;
            background: transparent;
            color: var(--erp-primary);
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 12.5px;
            font-weight: 600;
        }

        .finance-context-controls {
            margin-right: auto;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }

        .finance-context-field {
            min-width: 168px;
            display: grid;
            gap: 4px;
        }

        .finance-context-field label {
            color: var(--erp-muted);
            font-size: 10.5px;
            font-weight: 600;
            letter-spacing: .03em;
        }

        .finance-context-select {
            height: 38px;
            border: 1px solid var(--erp-line);
            border-radius: var(--finance-shell-radius-lg);
            background: var(--erp-surface);
            color: var(--erp-text);
            padding: 0 36px 0 12px;
            font-size: 12px;
            font-weight: 500;
            outline: none;
        }

        .finance-context-select:focus,
        .finance-search-input:focus {
            border-color: var(--erp-primary-border);
            box-shadow: 0 0 0 3px var(--erp-primary-soft);
        }

        .finance-top-search-wrap {
            width: min(320px, 26vw);
            height: 40px;
            border: 1px solid var(--erp-line);
            background: var(--erp-surface);
            color: var(--erp-text);
            border-radius: var(--finance-shell-radius-lg);
            display: grid;
            grid-template-columns: 34px minmax(0, 1fr) 42px;
            align-items: center;
            padding: 0 8px;
        }

        .finance-top-search-wrap i {
            width: 17px;
            height: 17px;
            color: var(--erp-muted);
            justify-self: center;
        }

        .finance-search-input {
            min-width: 0;
            border: 0;
            outline: 0;
            background: transparent;
            color: var(--erp-text);
            font-size: 12.5px;
            font-weight: 560;
        }

        .finance-search-shortcut {
            height: 24px;
            border: 1px solid var(--erp-line);
            border-radius: 8px;
            color: var(--erp-muted);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 600;
        }

        .finance-profile-wrap {
            position: relative;
            flex: 0 0 auto;
        }

        .finance-user-dropdown {
            position: absolute;
            top: calc(var(--finance-shell-topbar-height) - 8px);
            right: 0;
            width: 310px;
            z-index: 1210;
            border: 1px solid var(--erp-line);
            border-radius: var(--erp-radius-md);
            background: var(--erp-surface);
            color: var(--erp-text);
            box-shadow: var(--erp-shadow-lg);
            padding: 14px;
            display: none;
        }

        .finance-user-dropdown.is-open {
            display: block;
        }

        .finance-user-dropdown::before {
            content: "";
            position: absolute;
            top: -7px;
            right: 28px;
            width: 14px;
            height: 14px;
            background: var(--erp-surface);
            border-left: 1px solid var(--erp-line);
            border-top: 1px solid var(--erp-line);
            transform: rotate(45deg);
        }

        .finance-user-head {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            padding-bottom: 14px;
            border-bottom: 1px solid var(--erp-line);
            margin-bottom: 10px;
        }

        .finance-user-head .finance-profile-avatar {
            width: 56px;
            height: 56px;
            font-size: 17px;
            margin-bottom: 10px;
        }

        .finance-user-head strong {
            display: block;
            font-size: 15px;
            font-weight: 600;
        }

        .finance-user-designation {
            display: block;
            color: var(--erp-muted);
            font-size: 12px;
            font-weight: 600;
            margin-top: 3px;
        }

        .finance-user-contact-list {
            display: grid;
            gap: 9px;
            padding: 2px 2px 12px;
            border-bottom: 1px solid var(--erp-line);
            margin-bottom: 8px;
        }

        .finance-user-contact {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 12px;
            color: var(--erp-text);
            font-weight: 500;
            min-width: 0;
        }

        .finance-user-contact span {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .finance-user-contact i,
        .finance-user-contact svg {
            width: 16px;
            height: 16px;
            color: var(--erp-muted);
            flex-shrink: 0;
        }

        .finance-user-pref {
            width: 100%;
            border: 0;
            border-radius: var(--erp-radius-sm);
            background: transparent;
            color: var(--erp-text);
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px;
            text-align: left;
            cursor: pointer;
        }

        .finance-user-pref:hover {
            background: var(--erp-surface-hover);
        }

        .finance-user-pref i,
        .finance-user-pref svg {
            width: 18px;
            height: 18px;
            color: var(--erp-muted);
            flex-shrink: 0;
        }

        .finance-user-pref-copy {
            min-width: 0;
        }

        .finance-user-pref-copy strong {
            display: block;
            font-size: 13px;
            font-weight: 600;
        }

        .finance-user-pref-copy small {
            display: block;
            color: var(--erp-muted);
            font-size: 11px;
            margin-top: 2px;
            font-weight: 500;
        }

        .finance-user-head span {
            display: block;
            color: var(--erp-primary);
            font-size: 12px;
            font-weight: 600;
            margin-top: 2px;
        }

        .finance-user-head small {
            display: block;
            color: var(--erp-muted);
            font-size: 11.5px;
            margin-top: 2px;
            overflow-wrap: anywhere;
        }

        .finance-user-action {
            width: 100%;
            height: 42px;
            border: 0;
            border-radius: var(--erp-radius-sm);
            background: transparent;
            color: var(--erp-text);
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 0 10px;
            font-size: 12.5px;
            font-weight: 500;
            text-align: left;
        }

        .finance-user-action:hover {
            background: var(--erp-surface-hover);
        }

        .finance-user-action i {
            width: 17px;
            height: 17px;
            color: var(--erp-muted);
        }

        .finance-user-action.is-danger {
            color: var(--erp-danger);
        }

        .finance-user-action.is-danger i {
            color: var(--erp-danger);
        }

        .finance-user-divider {
            height: 1px;
            background: var(--erp-line);
            margin: 8px 0;
        }

        body.finance-sidebar-collapsed .finance-company-card {
            grid-template-columns: 1fr;
            padding: 8px 6px;
        }

        body.finance-sidebar-collapsed .finance-company-main {
            grid-template-columns: 42px;
            justify-content: center;
        }

        body.finance-sidebar-collapsed .finance-company-card .finance-brand-copy {
            display: none;
        }

        body.finance-sidebar-collapsed .finance-shell-popover {
            left: calc(100% + 10px);
        }

        @media (max-width: 840px) {
            .finance-sidebar {
                position: fixed;
                inset: 0 auto 0 0;
                width: 282px;
                flex-basis: 282px;
                transform: translateX(-100%);
                box-shadow: var(--erp-shadow-lg);
            }

            .finance-sidebar.is-open {
                transform: translateX(0);
            }

            body.finance-sidebar-collapsed .finance-sidebar {
                width: 282px;
                flex-basis: 282px;
            }

            body.finance-sidebar-collapsed .finance-brand-copy,
            body.finance-sidebar-collapsed .finance-nav-link span {
                display: block;
            }

            body.finance-sidebar-collapsed .finance-nav-link {
                justify-content: flex-start;
                padding: 0 11px;
            }

            .finance-collapse-btn {
                display: none;
            }

            .finance-mobile-menu {
                display: inline-flex;
            }

            .finance-sidebar-header-toggle {
                display: none;
            }

            .finance-topbar {
                padding: 0 12px;
                gap: 8px;
            }

            .finance-profile span:not(.finance-profile-avatar) {
                display: none;
            }

            .finance-profile {
                padding-right: 7px;
            }

            .finance-main-content {
                padding: 14px;
            }
        }

        @media (max-width: 560px) {
            .finance-notification-panel {
                right: -54px;
                width: min(300px, calc(100vw - 24px));
            }
        }

        /* =========================================================
           Shell polish — unified sidebar, topbar, dropdowns
        ========================================================= */
        :root {
            --finance-shell-topbar-height: 60px;
        }

        .finance-sidebar {
            padding: 12px 10px;
            gap: 10px;
            background: var(--erp-surface);
            border-right: 1px solid var(--erp-line);
            box-shadow: none;
        }

        .finance-company-card {
            min-height: 0;
            padding: 8px;
            border-radius: var(--erp-radius-md);
            border: 1px solid var(--erp-line);
            box-shadow: var(--erp-shadow-sm);
            background: var(--erp-surface);
        }

        .finance-company-main {
            grid-template-columns: 36px minmax(0, 1fr);
            gap: 9px;
        }

        .finance-company-card .finance-brand-mark {
            width: 36px;
            height: 36px;
            flex-basis: 36px;
            border-radius: var(--erp-radius-md);
            box-shadow: none;
        }

        .finance-company-card .finance-brand-copy strong {
            font-size: 13px;
            font-weight: 600;
            color: var(--erp-text);
        }

        .finance-company-card .finance-brand-copy small {
            font-size: 10px;
            font-weight: 500;
            color: var(--erp-muted);
            margin-top: 2px;
        }

        .finance-shell-popover {
            z-index: 1220;
        }

        .finance-nav {
            gap: 4px;
            padding-bottom: 12px;
        }

        .finance-nav-section-title {
            margin: 12px 6px 4px;
            font-size: 9.5px;
            font-weight: 600;
            letter-spacing: 0.08em;
            color: var(--erp-muted);
        }

        .finance-nav-link {
            height: 42px;
            min-height: 42px;
            padding: 0 11px;
            border-radius: var(--erp-radius-md);
            font-size: 12.5px;
            font-weight: 600;
            color: var(--erp-text-soft);
        }

        .finance-nav-link svg {
            width: 17px;
            height: 17px;
            flex-basis: 17px;
            color: var(--erp-muted);
        }

        .finance-nav-link:hover {
            background: var(--erp-surface-soft);
            color: var(--erp-primary);
            border-color: transparent;
        }

        .finance-nav-link:hover svg {
            color: var(--erp-primary);
        }

        .finance-nav-link.is-active {
            background: var(--erp-primary-soft);
            color: var(--erp-primary);
            border-color: transparent;
            font-weight: 600;
            box-shadow: inset 3px 0 0 var(--erp-primary);
        }

        .finance-nav-link.is-active svg {
            color: var(--erp-primary);
        }

        .finance-topbar {
            height: var(--finance-shell-topbar-height);
            min-height: var(--finance-shell-topbar-height);
            flex-basis: var(--finance-shell-topbar-height);
            padding: 0 16px;
            gap: 12px;
            background: var(--erp-surface);
            border-bottom: 1px solid var(--erp-line);
            box-shadow: var(--erp-shadow-sm);
        }

        .finance-topbar-title {
            display: none !important;
        }

        .finance-topbar-search {
            flex: 1 1 220px;
            max-width: 460px;
        }

        .finance-topbar-context,
        .finance-context-controls {
            gap: 8px;
            flex-shrink: 0;
        }

        .finance-context-field {
            min-width: 0;
            width: auto;
            max-width: 132px;
            gap: 2px;
        }

        .finance-context-field-company {
            max-width: 160px;
        }

        .finance-context-field-company .finance-context-select {
            max-width: 160px;
        }

        .finance-context-select.is-highlight {
            border-color: var(--erp-primary-border);
            box-shadow: 0 0 0 3px var(--erp-primary-soft);
        }

        .finance-context-field label {
            font-size: 9px;
            font-weight: 500;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: var(--erp-muted);
        }

        .finance-context-select {
            height: 34px;
            min-height: 34px;
            padding: 0 26px 0 9px;
            font-size: 11px;
            font-weight: 500;
            border-radius: var(--erp-radius-md);
            border-color: var(--erp-line);
            background: var(--erp-surface);
            color: var(--erp-text);
        }

        .finance-shell-tools {
            gap: 6px;
        }

        .finance-top-search-wrap {
            width: 100%;
            height: 40px;
            border-radius: var(--erp-radius-md);
            border-color: var(--erp-line);
            background: var(--erp-surface-soft);
            grid-template-columns: 34px minmax(0, 1fr) 40px;
            padding: 0 8px;
        }

        .finance-top-search-wrap i {
            width: 16px;
            height: 16px;
            color: var(--erp-muted);
        }

        .finance-search-input {
            font-size: 12px;
            font-weight: 500;
            color: var(--erp-text);
        }

        .finance-search-input::placeholder {
            color: var(--erp-muted-2);
        }

        .finance-search-shortcut {
            height: 22px;
            font-size: 10px;
            font-weight: 500;
            border-radius: var(--erp-radius-sm);
            border-color: var(--erp-line);
            color: var(--erp-muted);
            background: var(--erp-surface);
        }

        .finance-top-icon-btn {
            width: 40px;
            height: 40px;
            border-radius: var(--erp-radius-md);
            border-color: var(--erp-line);
            background: var(--erp-surface);
            color: var(--erp-text-soft);
        }

        .finance-top-icon-btn svg {
            width: 18px;
            height: 18px;
        }

        .finance-top-icon-btn:hover {
            background: var(--erp-primary-soft);
            border-color: var(--erp-primary-border);
            color: var(--erp-primary);
        }

        .finance-profile {
            height: 40px;
            padding: 4px 10px 4px 5px;
            border-radius: var(--erp-radius-md);
            border-color: var(--erp-line);
            background: var(--erp-surface);
            gap: 8px;
        }

        .finance-profile-avatar {
            width: 32px;
            height: 32px;
            font-size: 11px;
            font-weight: 600;
            border-radius: var(--erp-radius-md);
        }

        .finance-profile strong {
            font-size: 12px;
            font-weight: 600;
            color: var(--erp-text);
            max-width: 110px;
        }

        .finance-profile small {
            font-size: 10px;
            font-weight: 500;
            color: var(--erp-muted);
            max-width: 110px;
        }

        .finance-profile svg {
            width: 14px;
            height: 14px;
        }

        .finance-user-dropdown,
        .finance-notification-panel {
            z-index: 1210;
            border-radius: var(--erp-radius-md);
            border-color: var(--erp-line);
            box-shadow: var(--erp-shadow-lg);
        }

        .finance-user-dropdown {
            width: 290px;
            padding: 12px;
        }

        .finance-main-content {
            padding: 18px 20px;
            background: var(--erp-app-bg);
            overflow-x: hidden;
        }

        body.finance-sidebar-collapsed .finance-nav-link.is-active {
            box-shadow: none;
            background: var(--erp-primary-soft);
        }

        @media (max-width: 1100px) {
            .finance-topbar-search {
                max-width: 280px;
            }

            .finance-context-field {
                max-width: 118px;
            }
        }

        @media (max-width: 840px) {
            :root {
                --finance-shell-topbar-height: 60px;
            }

            .finance-topbar-title {
                display: none;
            }

            .finance-topbar-context,
            .finance-context-controls {
                display: none;
            }

            .finance-topbar-search {
                flex: 1 1 auto;
                max-width: none;
            }

            .finance-top-search-wrap {
                height: 36px;
            }
        }

        body.finance-dark-mode .finance-sidebar,
        body.finance-dark-mode .finance-topbar,
        body.finance-dark-mode .finance-company-card,
        body.finance-dark-mode .finance-context-select,
        body.finance-dark-mode .finance-top-icon-btn,
        body.finance-dark-mode .finance-profile {
            background: var(--erp-surface);
            border-color: var(--erp-line);
        }

        body.finance-dark-mode .finance-top-search-wrap {
            background: var(--erp-surface-soft);
        }

        body.finance-dark-mode .finance-main-content {
            background: var(--erp-app-bg);
        }

        body.finance-dark-mode .finance-nav-link {
            color: var(--erp-text-soft);
        }

        .finance-nav-link.is-search-hidden,
        .finance-nav-section-title.is-search-hidden {
            display: none;
        }

        .finance-search-empty {
            display: none;
            padding: 10px 12px;
            font-size: 12px;
            font-weight: 500;
            color: var(--erp-muted);
            text-align: center;
        }

        .finance-search-empty.is-visible {
            display: block;
        }

        /* =========================================================
           HRMS-aligned Finance shell refinements
           UI-only: preserves all selectors, routes and JS hooks.
        ========================================================= */
        :root {
            --finance-shell-sidebar-width: 274px;
            --finance-shell-sidebar-closed: 56px;
            --finance-shell-topbar-height: 60px;
            --finance-shell-radius: var(--erp-radius-md);
            --finance-shell-radius-lg: var(--erp-radius-md);
        }

        .finance-app-shell {
            background: var(--erp-app-bg);
        }

        .finance-sidebar {
            padding: 12px 10px;
            gap: 10px;
            background: var(--erp-surface);
            border-right: 1px solid var(--erp-line);
            box-shadow: none;
        }

        .finance-company-card {
            min-height: 58px;
            padding: 8px;
            border-radius: var(--erp-radius-md);
            border: 1px solid var(--erp-line);
            background: var(--erp-surface);
            box-shadow: var(--erp-shadow-sm);
        }

        .finance-company-main {
            grid-template-columns: 36px minmax(0, 1fr);
            gap: 9px;
        }

        .finance-company-card .finance-brand-mark,
        .finance-company-option-mark,
        .finance-profile-avatar {
            border-radius: var(--erp-radius-md);
        }

        .finance-company-card .finance-brand-mark {
            width: 36px;
            height: 36px;
            flex-basis: 36px;
            box-shadow: none;
            background: var(--erp-brand-gradient);
        }

        .finance-company-card .finance-brand-copy strong,
        .finance-profile strong,
        .finance-user-head strong,
        .finance-user-pref-copy strong,
        .finance-popover-company-head strong,
        .finance-company-option strong {
            font-weight: 600;
        }

        .finance-company-card .finance-brand-copy strong {
            font-size: 13px;
            color: var(--erp-text);
        }

        .finance-company-card .finance-brand-copy small {
            margin-top: 2px;
            font-size: 10px;
            font-weight: 500;
            color: var(--erp-muted);
        }

        .finance-sidebar-header-toggle,
        .finance-top-icon-btn,
        .finance-mobile-menu,
        .finance-icon-btn {
            border-radius: var(--erp-radius-sm);
        }

        .finance-sidebar-header-toggle {
            width: 40px;
            height: 40px;
            background: var(--erp-surface);
            border-color: var(--erp-line);
            color: var(--erp-text-soft);
        }

        .finance-sidebar-header-toggle:hover {
            background: var(--erp-primary-soft);
            border-color: var(--erp-primary-border);
            color: var(--erp-primary);
        }

        .finance-nav {
            gap: 4px;
            padding: 2px 0 12px;
        }

        .finance-nav-section-title {
            margin: 12px 8px 5px;
            font-size: 9.5px;
            font-weight: 600;
            letter-spacing: 0.08em;
            color: var(--erp-muted);
        }

        .finance-nav-link {
            height: 40px;
            min-height: 40px;
            padding: 0 10px;
            border-radius: var(--erp-radius-sm);
            color: var(--erp-text-soft);
            font-size: 12.5px;
            font-weight: 500;
            border-color: transparent;
            background: transparent;
        }

        .finance-nav-link svg {
            width: 17px;
            height: 17px;
            flex-basis: 17px;
            color: var(--erp-muted);
        }

        .finance-nav-link:hover {
            background: var(--erp-surface-soft);
            border-color: transparent;
            color: var(--erp-text);
        }

        .finance-nav-link:hover svg {
            color: var(--erp-text-soft);
        }

        .finance-nav-link.is-active {
            background: var(--erp-sidebar-active-bg);
            border-color: var(--erp-sidebar-active-bg);
            color: var(--erp-sidebar-active-text);
            box-shadow: none;
            font-weight: 600;
        }

        .finance-nav-link.is-active svg {
            color: var(--erp-sidebar-active-text);
        }

        body.finance-sidebar-collapsed .finance-sidebar {
            width: var(--finance-shell-sidebar-closed);
            flex-basis: var(--finance-shell-sidebar-closed);
        }

        body.finance-sidebar-collapsed .finance-company-card {
            grid-template-columns: 1fr;
            grid-template-rows: auto auto;
            justify-items: center;
            gap: 8px;
            padding: 8px 6px;
            border-color: transparent;
            background: transparent;
            box-shadow: none;
        }

        body.finance-sidebar-collapsed .finance-sidebar-header-toggle {
            justify-self: center;
        }

        body.finance-sidebar-collapsed .finance-company-main {
            grid-template-columns: 36px;
            justify-content: center;
            width: 100%;
        }

        body.finance-sidebar-collapsed .finance-nav-link {
            justify-content: center;
            padding: 0;
        }

        body.finance-sidebar-collapsed .finance-nav-link.is-active {
            background: var(--erp-sidebar-active-bg);
            border-color: var(--erp-sidebar-active-bg);
        }

        .finance-topbar {
            height: var(--finance-shell-topbar-height);
            min-height: var(--finance-shell-topbar-height);
            flex-basis: var(--finance-shell-topbar-height);
            padding: 0 16px;
            gap: 12px;
            background: var(--erp-surface);
            border-bottom: 1px solid var(--erp-line);
            box-shadow: none;
        }

        .finance-topbar-left {
            flex: 0 0 auto;
        }

        .finance-topbar-title {
            display: none !important;
            max-width: 140px;
            color: var(--erp-muted);
            font-size: 11px;
            font-weight: 500;
        }

        .finance-topbar-title strong {
            font-size: 12px;
            font-weight: 600;
            color: var(--erp-text);
        }

        .finance-topbar-search {
            order: 1;
            flex: 1 1 320px;
            max-width: 440px;
        }

        .finance-topbar-context {
            order: 2;
            margin-left: auto;
        }

        .finance-topbar-right {
            order: 3;
            margin-left: 0;
        }

        .finance-top-search-wrap {
            width: 100%;
            height: 38px;
            border-radius: var(--erp-radius-sm);
            border-color: var(--erp-line);
            background: var(--erp-surface);
            grid-template-columns: 32px minmax(0, 1fr) 38px;
            padding: 0 7px;
        }

        .finance-top-search-wrap:focus-within {
            border-color: var(--erp-primary-border);
            box-shadow: 0 0 0 3px var(--erp-primary-soft);
        }

        .finance-search-input {
            font-size: 12px;
            font-weight: 500;
            color: var(--erp-text);
        }

        .finance-search-input::placeholder {
            color: var(--erp-muted-2);
        }

        .finance-search-shortcut {
            height: 22px;
            border-radius: var(--erp-radius-xs);
            border-color: var(--erp-line);
            background: var(--erp-surface-soft);
            color: var(--erp-muted);
            font-size: 10px;
            font-weight: 500;
        }

        .finance-context-controls {
            gap: 8px;
        }

        .finance-context-field {
            width: 130px;
            max-width: 130px;
            gap: 2px;
        }

        .finance-context-field label {
            font-size: 9px;
            font-weight: 500;
            letter-spacing: 0.05em;
            color: var(--erp-muted);
        }

        .finance-context-select {
            height: 34px;
            min-height: 34px;
            border-radius: var(--erp-radius-sm);
            border-color: var(--erp-line);
            background: var(--erp-surface);
            color: var(--erp-text);
            font-size: 11px;
            font-weight: 500;
            padding: 0 28px 0 9px;
        }

        .finance-top-icon-btn {
            width: 38px;
            height: 38px;
            border-color: var(--erp-line);
            background: var(--erp-surface);
            color: var(--erp-text-soft);
        }

        .finance-top-icon-btn:hover,
        .finance-profile:hover,
        .finance-mobile-menu:hover,
        .finance-icon-btn:hover {
            background: var(--erp-surface-soft);
            border-color: var(--erp-line-strong);
            color: var(--erp-text);
        }

        .finance-profile {
            height: 38px;
            padding: 3px 9px 3px 4px;
            border-radius: var(--erp-radius-md);
            border-color: var(--erp-line);
            background: var(--erp-surface);
            gap: 8px;
        }

        .finance-profile-avatar {
            width: 30px;
            height: 30px;
            font-size: 11px;
            font-weight: 600;
            background: var(--erp-brand-gradient);
        }

        .finance-profile strong {
            font-size: 12px;
            max-width: 112px;
        }

        .finance-profile small {
            font-size: 10px;
            font-weight: 500;
            max-width: 112px;
        }

        .finance-notification-dot {
            border-radius: var(--erp-radius-xs);
            background: var(--erp-danger);
            color: var(--erp-white);
            border-color: var(--erp-surface);
            font-weight: 600;
        }

        .finance-user-dropdown,
        .finance-notification-panel,
        .finance-shell-popover {
            border-radius: var(--erp-radius-md);
            border-color: var(--erp-line);
            background: var(--erp-surface);
            box-shadow: var(--erp-shadow-lg);
            z-index: 1210;
        }

        .finance-shell-popover {
            z-index: 1220;
        }

        .finance-company-option,
        .finance-user-pref,
        .finance-user-action,
        .finance-notification-row {
            border-radius: var(--erp-radius-sm);
        }

        .finance-company-option:hover,
        .finance-company-option.is-active,
        .finance-user-pref:hover,
        .finance-user-action:hover,
        .finance-notification-row:hover {
            background: var(--erp-surface-soft);
        }

        .finance-main-content {
            padding: 16px 18px;
            background: var(--erp-app-bg);
            overflow-x: hidden;
        }

        .finance-global-state,
        .finance-modal,
        .finance-toast {
            border-radius: var(--erp-radius-md);
            border-color: var(--erp-line);
            background: var(--erp-surface);
            box-shadow: var(--erp-shadow-sm);
        }

        .finance-state-action,
        .finance-user-pref,
        .finance-user-action,
        .finance-company-switch-link,
        .finance-company-list-footer {
            border-radius: var(--erp-radius-sm);
        }

        body.finance-dark-mode .finance-nav-link.is-active {
            background: var(--erp-sidebar-active-bg);
            border-color: transparent;
            color: var(--erp-sidebar-active-text);
        }

        body.finance-dark-mode .finance-nav-link.is-active svg {
            color: var(--erp-sidebar-active-text);
        }

        @media (max-width: 1180px) {
            .finance-topbar-search {
                max-width: 320px;
            }

            .finance-context-field {
                width: 116px;
                max-width: 116px;
            }
        }

        @media (max-width: 980px) {
            .finance-topbar-title,
            .finance-topbar-context,
            .finance-context-controls {
                display: none;
            }

            .finance-topbar-search {
                max-width: none;
                flex: 1 1 auto;
            }
        }

        @media (max-width: 840px) {
            :root {
                --finance-shell-topbar-height: 60px;
            }

            .finance-sidebar {
                width: 282px;
                flex-basis: 282px;
            }

            body.finance-sidebar-collapsed .finance-sidebar {
                width: 282px;
                flex-basis: 282px;
            }

            body.finance-sidebar-collapsed .finance-company-card {
                grid-template-columns: minmax(0, 1fr) 36px;
                padding: 8px;
                border-color: var(--erp-line);
                background: var(--erp-surface);
                box-shadow: var(--erp-shadow-sm);
            }

            body.finance-sidebar-collapsed .finance-company-main {
                grid-template-columns: 36px minmax(0, 1fr);
                justify-content: start;
            }

            body.finance-sidebar-collapsed .finance-company-card .finance-brand-copy,
            body.finance-sidebar-collapsed .finance-nav-link span {
                display: inline-flex;
            }

            body.finance-sidebar-collapsed .finance-nav-link {
                justify-content: flex-start;
                padding: 0 10px;
            }

            .finance-mobile-menu {
                display: inline-flex;
                width: 38px;
                height: 38px;
                margin-right: 0;
            }

            .finance-sidebar-header-toggle {
                display: none;
            }

            .finance-main-content {
                padding: 14px;
            }
        }

        /* =========================================================
           ChatGPT-style shell — final source of truth
        ========================================================= */
        :root {
            --finance-shell-sidebar-closed: 64px;
            --finance-shell-transition: 300ms ease-in-out;
        }

        .finance-sidebar {
            padding: 8px;
            gap: 4px;
            background: var(--erp-surface);
            border-right: 1px solid var(--erp-line);
            box-shadow: none;
            transition: width var(--finance-shell-transition), flex-basis var(--finance-shell-transition), transform var(--finance-shell-transition), padding var(--finance-shell-transition);
        }

        .finance-sidebar-backdrop {
            position: fixed;
            inset: 0;
            z-index: 25;
            border: 0;
            padding: 0;
            margin: 0;
            background: rgba(15, 23, 42, 0.42);
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            transition: opacity var(--finance-shell-transition), visibility var(--finance-shell-transition);
        }

        body.finance-dark-mode .finance-sidebar-backdrop {
            background: rgba(0, 0, 0, 0.58);
        }

        .finance-sidebar-backdrop.is-visible {
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
        }

        body.finance-mobile-sidebar-open {
            overflow: hidden;
        }

        .finance-topbar-sidebar-toggle {
            display: none;
            width: 34px;
            height: 34px;
            flex: 0 0 34px;
            border: 1px solid var(--erp-line);
            border-radius: var(--erp-radius-md);
            background: var(--erp-surface);
            color: var(--erp-text-soft);
            align-items: center;
            justify-content: center;
            padding: 0;
        }

        .finance-topbar-sidebar-toggle:hover {
            background: var(--erp-surface-soft);
            color: var(--erp-text);
        }

        .finance-topbar-sidebar-toggle svg {
            width: 18px;
            height: 18px;
        }

        .finance-topbar-sidebar-toggle {
            display: none !important;
        }

        .finance-sidebar-head.finance-company-card,
        .finance-company-card.finance-sidebar-head {
            display: flex;
            align-items: center;
            gap: 8px;
            min-height: 44px;
            padding: 4px 2px 8px;
            border: 0;
            border-radius: 0;
            background: transparent;
            box-shadow: none;
            grid-template-columns: unset;
            grid-template-rows: unset;
            position: relative;
        }

        .finance-sidebar-head-slot {
            display: flex;
            align-items: center;
            gap: 8px;
            flex: 1;
            min-width: 0;
        }

        .finance-company-main {
            flex: 1;
            min-width: 0;
            display: flex;
            align-items: center;
            gap: 8px;
            grid-template-columns: unset;
            padding: 0;
            border: 0;
            background: transparent;
            color: inherit;
            text-align: left;
        }

        .finance-sidebar-head .finance-brand-copy,
        .finance-company-card .finance-brand-copy {
            min-width: 0;
            flex: 1;
        }

        .finance-company-card .finance-brand-mark,
        .finance-sidebar-head .finance-brand-mark {
            width: 34px;
            height: 34px;
            flex: 0 0 34px;
            border-radius: 8px;
            box-shadow: none;
        }

        .finance-company-card .finance-brand-copy strong,
        .finance-sidebar-head .finance-brand-copy strong {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--erp-text);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .finance-company-card .finance-brand-copy small,
        .finance-sidebar-head .finance-brand-copy small {
            display: none;
        }

        .finance-sidebar-header-toggle {
            width: 36px;
            height: 36px;
            flex: 0 0 36px;
            margin-left: auto;
            border: 0;
            border-radius: 8px;
            background: transparent;
            color: var(--erp-text-soft);
        }

        .finance-sidebar-header-toggle:hover {
            background: var(--erp-surface-soft);
            border-color: transparent;
            color: var(--erp-text);
        }

        .finance-sidebar-header-toggle svg {
            width: 18px;
            height: 18px;
        }

        .finance-nav-wrap {
            flex: 1;
            min-height: 0;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .finance-nav {
            flex: 1;
            overflow-y: auto;
            overflow-x: hidden;
            gap: 2px;
            padding: 0 0 12px;
            scrollbar-width: thin;
            scrollbar-color: rgba(100, 116, 139, 0.22) transparent;
        }

        .finance-nav::-webkit-scrollbar {
            width: 4px;
        }

        .finance-nav::-webkit-scrollbar-track {
            background: transparent;
        }

        .finance-nav::-webkit-scrollbar-thumb {
            background: rgba(100, 116, 139, 0.22);
            border-radius: 999px;
        }

        .finance-nav:hover::-webkit-scrollbar-thumb {
            background: rgba(100, 116, 139, 0.34);
        }

        body.finance-dark-mode .finance-nav {
            scrollbar-color: rgba(148, 163, 184, 0.22) transparent;
        }

        body.finance-dark-mode .finance-nav::-webkit-scrollbar-thumb {
            background: rgba(148, 163, 184, 0.22);
        }

        body.finance-dark-mode .finance-nav:hover::-webkit-scrollbar-thumb {
            background: rgba(148, 163, 184, 0.34);
        }

        .finance-nav-section-title {
            margin: 12px 6px 4px;
            font-size: 9.5px;
            font-weight: 600;
            letter-spacing: 0.08em;
            color: var(--erp-muted);
        }

        .finance-nav-link {
            height: 38px;
            min-height: 38px;
            padding: 0 10px;
            border-radius: 8px;
            font-size: 12.5px;
            font-weight: 500;
            color: var(--erp-text-soft);
            border-color: transparent;
            background: transparent;
            box-shadow: none;
        }

        .finance-nav-link svg {
            width: 18px;
            height: 18px;
            flex-basis: 18px;
            color: var(--erp-muted);
        }

        .finance-nav-link:hover {
            background: var(--erp-surface-soft);
            color: var(--erp-text);
            border-color: transparent;
            box-shadow: none;
        }

        .finance-nav-link:hover svg {
            color: var(--erp-text-soft);
        }

        .finance-nav-link.is-active {
            background: var(--erp-sidebar-active-bg);
            color: var(--erp-sidebar-active-text);
            border-color: transparent;
            font-weight: 600;
            border-radius: 10px;
            box-shadow: none;
        }

        .finance-nav-link.is-active:hover {
            background: var(--erp-sidebar-active-bg);
            color: var(--erp-sidebar-active-text);
        }

        .finance-nav-link.is-active:hover svg {
            color: var(--erp-sidebar-active-text);
        }

        .finance-nav-link.is-active svg {
            color: var(--erp-sidebar-active-text);
        }

        body.finance-sidebar-collapsed .finance-sidebar {
            width: var(--finance-shell-sidebar-closed);
            flex-basis: var(--finance-shell-sidebar-closed);
        }

        body.finance-sidebar-collapsed .finance-sidebar-head.finance-company-card,
        body.finance-sidebar-collapsed .finance-company-card.finance-sidebar-head {
            justify-content: center;
            gap: 0;
            padding: 6px 3px 8px;
        }

        body.finance-sidebar-collapsed .finance-sidebar-head-slot {
            position: relative;
            width: 36px;
            height: 36px;
            flex: 0 0 36px;
            gap: 0;
        }

        body.finance-sidebar-collapsed .finance-sidebar-head-slot .finance-company-main,
        body.finance-sidebar-collapsed .finance-sidebar-head-slot .finance-sidebar-header-toggle {
            position: absolute;
            top: 0;
            left: 0;
            width: 36px;
            height: 36px;
            margin: 0;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: opacity 180ms ease, visibility 180ms ease;
        }

        body.finance-sidebar-collapsed .finance-sidebar-head-slot .finance-company-main {
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
            z-index: 2;
            flex: 0 0 auto;
            min-width: 0;
        }

        body.finance-sidebar-collapsed .finance-sidebar-head-slot .finance-sidebar-header-toggle {
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            z-index: 1;
            flex: 0 0 auto;
        }

        body.finance-sidebar-collapsed .finance-sidebar-head-slot:hover .finance-company-main {
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
        }

        body.finance-sidebar-collapsed .finance-sidebar-head-slot:hover .finance-sidebar-header-toggle {
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
            z-index: 3;
        }

        body.finance-sidebar-collapsed .finance-sidebar-head-slot .finance-sidebar-header-toggle svg {
            width: 18px;
            height: 18px;
        }

        body.finance-sidebar-collapsed .finance-company-card .finance-brand-mark,
        body.finance-sidebar-collapsed .finance-sidebar-head .finance-brand-mark {
            width: 28px;
            height: 28px;
            flex: 0 0 28px;
        }

        body.finance-sidebar-collapsed .finance-company-card .finance-brand-copy,
        body.finance-sidebar-collapsed .finance-sidebar-head .finance-brand-copy {
            display: none;
        }

        body.finance-sidebar-collapsed .finance-nav-section-title {
            display: none;
        }

        body.finance-sidebar-collapsed .finance-nav-link {
            justify-content: center;
            width: 38px;
            max-width: 38px;
            min-width: 38px;
            margin: 0 auto;
            padding: 0;
            box-sizing: border-box;
        }

        body.finance-sidebar-collapsed .finance-nav-link span {
            display: none;
        }

        body.finance-sidebar-collapsed .finance-nav-wrap {
            flex: 1;
            min-height: 0;
            overflow: hidden;
        }

        body.finance-sidebar-collapsed .finance-nav {
            overflow-x: hidden;
            overflow-y: auto;
            scrollbar-width: none;
            -ms-overflow-style: none;
        }

        body.finance-sidebar-collapsed .finance-nav::-webkit-scrollbar {
            display: none;
            width: 0;
            height: 0;
        }

        body.finance-sidebar-collapsed .finance-sidebar {
            overflow: hidden;
        }

        body.finance-sidebar-collapsed .finance-nav-link.is-active {
            width: 38px;
            height: 38px;
            min-height: 38px;
            margin: 0 auto;
            padding: 0;
            border-radius: 8px;
            background: var(--erp-sidebar-active-bg);
            border-color: transparent;
            box-shadow: none;
        }

        body.finance-sidebar-collapsed .finance-nav-link.is-active:hover {
            background: var(--erp-sidebar-active-bg);
            color: var(--erp-sidebar-active-text);
        }

        body.finance-sidebar-collapsed .finance-nav-link.is-active svg {
            color: var(--erp-sidebar-active-text);
        }

        .finance-sidebar-floating-tooltip {
            position: fixed;
            z-index: 60;
            padding: 6px 10px;
            border-radius: var(--erp-radius-md);
            background: var(--erp-text);
            color: var(--erp-surface);
            font-size: 12px;
            font-weight: 500;
            line-height: 1.2;
            white-space: nowrap;
            pointer-events: none;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-50%);
            box-shadow: var(--erp-shadow-md);
            transition: opacity 120ms ease, visibility 120ms ease;
        }

        .finance-sidebar-floating-tooltip.is-visible {
            opacity: 1;
            visibility: visible;
        }

        body.finance-dark-mode .finance-sidebar-floating-tooltip {
            background: var(--erp-surface);
            color: var(--erp-text);
            border: 1px solid var(--erp-line);
        }

        body.finance-sidebar-collapsed .finance-nav-link[data-sidebar-tooltip]::after,
        body.finance-sidebar-collapsed .finance-company-main[data-sidebar-tooltip]::after {
            display: none;
        }

        .finance-workspace {
            flex: 1 1 auto;
            min-width: 0;
            transition: width var(--finance-shell-transition), flex-basis var(--finance-shell-transition);
        }

        .finance-topbar {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px 18px 8px 14px;
            min-height: var(--finance-shell-topbar-height);
            height: auto;
            flex: 0 0 auto;
            flex-basis: auto;
            background: var(--erp-surface);
            border-bottom: 1px solid var(--erp-line);
            box-shadow: none;
        }

        .finance-topbar-left {
            flex: 0 0 auto;
            display: flex;
            align-items: center;
        }

        .finance-topbar-context,
        .finance-context-controls {
            display: flex;
            align-items: center;
            gap: 12px;
            flex: 1 1 auto;
            min-width: 0;
            order: unset;
            margin-left: 0;
        }

        .finance-context-bar {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            padding: 5px 10px;
            border: 1px solid var(--erp-line);
            border-radius: var(--erp-radius-md);
            background: var(--erp-surface-soft);
            min-width: 0;
        }

        .finance-topbar-right {
            margin-left: auto;
            display: flex;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
            order: unset;
            overflow: visible;
        }

        .finance-datetime-pill,
        .finance-theme-switch,
        .finance-notification-btn {
            height: 40px;
            border: 1px solid var(--erp-line);
            border-radius: var(--erp-radius-md);
            background: var(--erp-surface);
            color: var(--erp-text-soft);
            box-shadow: var(--erp-shadow-sm);
        }

        .finance-datetime-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 0 12px;
            min-width: 132px;
            font-size: 12.5px;
            font-weight: 600;
            white-space: nowrap;
        }

        .finance-datetime-pill svg {
            width: 18px;
            height: 18px;
            flex: 0 0 18px;
            color: var(--erp-muted);
        }

        .finance-theme-switch {
            width: 78px;
            min-width: 78px;
            padding: 3px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            overflow: hidden;
        }

        .finance-theme-switch:hover,
        .finance-datetime-pill:hover,
        .finance-notification-btn:hover {
            background: var(--erp-surface-soft);
            border-color: var(--erp-line-strong);
        }

        .finance-theme-switch-track {
            position: relative;
            width: 70px;
            height: 32px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            align-items: center;
            justify-items: center;
            border-radius: 999px;
            background: var(--erp-surface-soft);
            overflow: hidden;
        }

        .finance-theme-switch-thumb {
            position: absolute;
            top: 3px;
            left: 3px;
            width: 26px;
            height: 26px;
            border-radius: 999px;
            background: var(--erp-primary);
            box-shadow: 0 7px 16px rgba(75, 75, 75, 0.28);
            transform: translate3d(0, 0, 0);
            transition: transform 300ms cubic-bezier(0.22, 1, 0.36, 1), background 220ms ease, box-shadow 220ms ease;
            z-index: 1;
        }

        .finance-theme-switch.is-dark .finance-theme-switch-thumb {
            transform: translate3d(38px, 0, 0);
        }

        .finance-theme-switch-option {
            position: relative;
            z-index: 2;
            width: 26px;
            height: 26px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--erp-muted);
        }

        .finance-theme-switch-option svg {
            width: 15px;
            height: 15px;
        }

        .finance-theme-switch:not(.is-dark) .finance-theme-switch-sun,
        .finance-theme-switch.is-dark .finance-theme-switch-moon {
            color: #ffffff;
        }

        .finance-notification-wrap {
            position: relative;
            flex: 0 0 auto;
        }

        .finance-notification-btn {
            width: 42px;
            min-width: 42px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            position: relative;
            cursor: pointer;
        }

        .finance-notification-btn svg {
            width: 18px;
            height: 18px;
        }

        .finance-notification-wrap .finance-notification-dot {
            position: absolute;
            top: 7px;
            right: 8px;
            min-width: 16px;
            height: 16px;
            padding: 0 4px;
            border-radius: 999px;
            background: var(--erp-primary);
            color: #fff;
            font-size: 10px;
            font-weight: 600;
            line-height: 16px;
            text-align: center;
            border: 2px solid var(--erp-surface);
        }

        .finance-profile-wrap {
            position: relative;
            flex: 0 0 auto;
        }

        .finance-profile {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            min-width: 170px;
            height: 40px;
            padding: 4px 10px 4px 4px;
            border: 1px solid var(--erp-line);
            border-radius: var(--erp-radius-md);
            background: var(--erp-surface);
            box-shadow: var(--erp-shadow-sm);
            margin-left: 0;
        }

        .finance-profile-meta {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            min-width: 0;
            flex: 1;
        }

        .finance-profile-meta strong {
            display: block;
            font-size: 12.5px;
            font-weight: 600;
            line-height: 1.15;
            color: var(--erp-text);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 120px;
        }

        .finance-profile-meta small {
            display: block;
            margin-top: 2px;
            font-size: 10.5px;
            font-weight: 500;
            color: var(--erp-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 120px;
        }

        .finance-profile-chevron {
            width: 15px;
            height: 15px;
            flex: 0 0 15px;
            color: var(--erp-muted);
        }

        .finance-shell-tools {
            display: none;
        }

        .finance-notification-wrap .finance-notification-panel {
            top: calc(100% + 8px);
            right: 0;
            width: min(310px, calc(100vw - 24px));
        }

        .finance-context-field {
            min-width: 0;
            width: auto;
            max-width: none;
            gap: 4px;
        }

        .finance-context-field-company {
            min-width: 140px;
            max-width: 180px;
        }

        .finance-context-field-company .finance-context-select {
            min-width: 140px;
            max-width: 180px;
        }

        .finance-context-field:not(.finance-context-field-company) {
            min-width: 120px;
            max-width: 120px;
        }

        .finance-context-field:not(.finance-context-field-company) .finance-context-select {
            min-width: 120px;
            max-width: 120px;
        }

        .finance-context-field label {
            font-size: 9.5px;
            font-weight: 500;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: var(--erp-muted);
            line-height: 1.2;
            padding-left: 1px;
        }

        .finance-context-select {
            height: 32px;
            min-height: 32px;
            padding: 0 26px 0 9px;
            font-size: 11.5px;
            font-weight: 500;
            border-radius: var(--erp-radius-sm);
            border-color: var(--erp-line);
            background: var(--erp-surface);
            color: var(--erp-text);
            text-overflow: ellipsis;
        }

        .finance-top-icon-btn,
        .finance-mobile-menu {
            width: 34px;
            height: 34px;
            border-radius: var(--erp-radius-sm);
            border: 1px solid transparent;
            background: transparent;
            color: var(--erp-text-soft);
        }

        .finance-top-icon-btn:hover,
        .finance-mobile-menu:hover {
            background: var(--erp-surface);
            border-color: var(--erp-line);
            color: var(--erp-text);
        }

        .finance-profile {
            min-height: 36px;
            height: auto;
            padding: 4px 8px 4px 4px;
            border-radius: var(--erp-radius-md);
            border: 1px solid var(--erp-line);
            background: var(--erp-surface);
            gap: 7px;
        }

        .finance-profile-avatar {
            width: 28px;
            height: 28px;
            font-size: 10px;
            font-weight: 600;
        }

        .finance-topbar-search,
        .finance-top-search-wrap,
        .finance-search-input,
        .finance-search-shortcut,
        .finance-search-empty {
            display: none !important;
        }

        @media (max-width: 1100px) {
            .finance-context-bar {
                flex-wrap: wrap;
            }

            .finance-context-field-company {
                min-width: 120px;
                max-width: 160px;
            }
        }

        @media (max-width: 980px) {
            .finance-topbar-title {
                display: none !important;
            }

            .finance-datetime-pill {
                display: none;
            }

            .finance-topbar-context,
            .finance-context-controls {
                display: flex;
            }
        }

        @media (max-width: 840px) {
            :root {
                --finance-shell-topbar-height: 60px;
            }

            .finance-sidebar {
                position: fixed;
                inset: 0 auto 0 0;
                width: min(286px, 88vw);
                flex: 0 0 min(286px, 88vw);
                flex-basis: min(286px, 88vw);
                transform: translateX(-100%);
                z-index: 30;
                box-shadow: var(--erp-shadow-lg);
            }

            .finance-sidebar.is-open {
                transform: translateX(0);
            }

            body.finance-sidebar-collapsed .finance-sidebar {
                width: min(286px, 88vw);
                flex-basis: min(286px, 88vw);
            }

            .finance-topbar {
                padding: 8px 12px;
                gap: 8px;
            }

            .finance-context-field label {
                display: none;
            }

            .finance-context-bar {
                flex-wrap: nowrap;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
                scrollbar-width: none;
                padding: 4px 8px;
                gap: 6px;
            }

            .finance-context-bar::-webkit-scrollbar {
                display: none;
            }

            .finance-mobile-menu {
                display: inline-flex;
            }

            .finance-profile-meta {
                display: none;
            }

            .finance-profile {
                min-width: 0;
                width: 40px;
                padding: 4px;
                justify-content: center;
            }

            .finance-profile-chevron {
                display: none;
            }

            .finance-sidebar-header-toggle,
            .finance-topbar-sidebar-toggle {
                display: none !important;
            }

            body.finance-sidebar-collapsed .finance-sidebar-head-slot {
                width: auto;
                height: auto;
                flex: 1;
                min-width: 0;
            }

            body.finance-sidebar-collapsed .finance-sidebar-head-slot .finance-sidebar-header-toggle,
            body.finance-sidebar-collapsed .finance-sidebar-head-slot .finance-company-main {
                position: static;
                width: auto;
                height: auto;
                opacity: 1;
                visibility: visible;
                pointer-events: auto;
            }

            body.finance-sidebar-collapsed .finance-sidebar-head.finance-company-card,
            body.finance-sidebar-collapsed .finance-company-card.finance-sidebar-head {
                flex-direction: row;
                padding: 8px;
            }

            body.finance-sidebar-collapsed .finance-company-card .finance-brand-copy,
            body.finance-sidebar-collapsed .finance-sidebar-head .finance-brand-copy,
            body.finance-sidebar-collapsed .finance-nav-link span {
                display: inline-flex;
            }

            body.finance-sidebar-collapsed .finance-nav-section-title {
                display: block;
            }

            body.finance-sidebar-collapsed .finance-nav-link {
                justify-content: flex-start;
                padding: 0 10px;
                width: 100%;
                margin: 0;
            }

            body.finance-sidebar-collapsed .finance-nav-link.is-active {
                width: 100%;
                margin: 0;
            }

            body.finance-sidebar-collapsed .finance-nav-link[data-sidebar-tooltip]::after,
            body.finance-sidebar-collapsed .finance-company-main[data-sidebar-tooltip]::after {
                display: none;
            }
        }

    </style>
</head>

<body data-finance-page-endpoint="<?= esc($pageEndpoint); ?>" data-initial-module="<?= esc($initialModule); ?>" data-finance-asset-base="<?= esc($assetBase); ?>">
<div class="finance-app-shell">
    <aside class="finance-sidebar" id="financeSidebar">
        <div class="finance-sidebar-head finance-company-card" id="financeCompanyCard">
            <div class="finance-sidebar-head-slot">
            <button class="finance-company-main" type="button" id="financeCompanyLogoBtn" aria-label="Open company details" title="Company details" data-sidebar-tooltip="<?= esc($companyName); ?>">
                <span class="finance-brand-mark" id="financeBrandMark">
                    <?php if (!empty($financeCompanyProfile['logo'])): ?>
                        <img src="<?= esc($financeCompanyProfile['logo']); ?>" alt="">
                    <?php else: ?>
                        <i data-lucide="landmark"></i>
                    <?php endif; ?>
                </span>
                <span class="finance-brand-copy">
                    <strong id="financeBrandName"><?= esc($companyName); ?></strong>
                    <small id="financeBrandSubtitle" data-i18n="ui.Finance & Accounting">Finance &amp; Accounting</small>
                </span>
            </button>
            <button class="finance-sidebar-header-toggle" type="button" id="financeSidebarCollapse" aria-label="Collapse sidebar" aria-expanded="true" title="Collapse sidebar">
                <i data-lucide="panel-left"></i>
            </button>
            </div>

            <section class="finance-shell-popover finance-company-details-popover" id="financeCompanyDetailsPanel" aria-label="Company details">
                <div class="finance-popover-title" data-i18n="ui.Company Details">Company Details</div>
                <div class="finance-popover-company-head">
                    <span class="finance-brand-mark" id="financeCompanyDetailsLogo">
                        <?php if (!empty($financeCompanyProfile['logo'])): ?>
                            <img src="<?= esc($financeCompanyProfile['logo']); ?>" alt="">
                        <?php else: ?>
                            <i data-lucide="landmark"></i>
                        <?php endif; ?>
                    </span>
                    <span>
                        <strong id="financeCompanyDetailsName"><?= esc($financeCompanyProfile['name']); ?></strong>
                        <small id="financeCompanyDetailsSubtitle"><?= esc($financeCompanyProfile['subtitle']); ?></small>
                    </span>
                </div>

                <div class="finance-company-detail-row">
                    <i data-lucide="badge-check"></i><span data-i18n="ui.Brand">Brand</span><strong id="financeCompanyDetailsBrand"><?= esc($financeCompanyProfile['brand']); ?></strong>
                </div>
                <div class="finance-company-detail-row">
                    <i data-lucide="mail"></i><span data-i18n="ui.Email">Email</span><strong id="financeCompanyDetailsEmail"><?= esc($financeCompanyProfile['email']); ?></strong>
                </div>
                <div class="finance-company-detail-row">
                    <i data-lucide="phone"></i><span data-i18n="ui.Phone">Phone</span><strong id="financeCompanyDetailsPhone"><?= esc($financeCompanyProfile['phone']); ?></strong>
                </div>
                <div class="finance-company-detail-row">
                    <i data-lucide="globe-2"></i><span data-i18n="ui.Website">Website</span><strong id="financeCompanyDetailsWebsite"><?= esc($financeCompanyProfile['website']); ?></strong>
                </div>
                <div class="finance-company-detail-row">
                    <i data-lucide="map-pin"></i><span data-i18n="ui.Address">Address</span><strong id="financeCompanyDetailsAddress"><?= nl2br(esc($financeCompanyProfile['address'])); ?></strong>
                </div>
                <div class="finance-company-detail-row">
                    <i data-lucide="percent"></i><span data-i18n="ui.GST / Tax">GST / Tax</span><strong id="financeCompanyDetailsTax"><?= esc($financeCompanyProfile['tax_id']); ?></strong>
                </div>
                <button class="finance-company-switch-link" type="button" id="financeCompanyDetailsSwitchBtn">
                    <span><i data-lucide="repeat-2"></i> <span data-i18n="ui.Switch Company">Switch Company</span></span>
                    <i data-lucide="chevron-right"></i>
                </button>
            </section>
        </div>

        <div class="finance-nav-wrap">
            <nav class="finance-nav" id="financeSidebarNav" aria-label="Finance modules">
            <?php $currentSidebarSection = ''; ?>
            <?php foreach ($sidebarItems as $module): ?>
                <?php
                    $moduleSlug  = isset($module['slug']) ? $module['slug'] : '';
                    $moduleLabel = isset($module['label']) ? $module['label'] : 'Module';
                    $moduleIcon  = isset($module['icon']) ? $module['icon'] : 'circle';
                    $moduleSection = isset($financeSidebarSectionMap[$moduleSlug]) ? $financeSidebarSectionMap[$moduleSlug] : 'OTHER';
                ?>
                <?php if ($moduleSection !== $currentSidebarSection): ?>
                    <div class="finance-nav-section-title" data-i18n="section.<?= esc($moduleSection); ?>"><?= esc($moduleSection); ?></div>
                    <?php $currentSidebarSection = $moduleSection; ?>
                <?php endif; ?>
                <button
                    class="finance-nav-link<?= $moduleSlug === $initialModule ? ' is-active' : ''; ?>"
                    type="button"
                    data-finance-route="<?= esc($moduleSlug); ?>"
                    data-sidebar-tooltip="<?= esc($moduleLabel); ?>"
                    aria-label="<?= esc($moduleLabel); ?>"
                >
                    <i data-lucide="<?= esc($moduleIcon); ?>"></i>
                    <span data-i18n="nav.<?= esc($moduleSlug); ?>"><?= esc($moduleLabel); ?></span>
                </button>
            <?php endforeach; ?>
            </nav>
        </div>
    </aside>

    <button type="button" class="finance-sidebar-backdrop" id="financeSidebarBackdrop" aria-label="Close navigation menu" aria-hidden="true"></button>

    <div class="finance-sidebar-floating-tooltip" id="financeSidebarTooltip" role="tooltip" hidden></div>

    <section class="finance-workspace">
        <header class="finance-topbar">
            <div class="finance-topbar-left">
                <button class="finance-topbar-sidebar-toggle" type="button" id="financeTopbarSidebarToggle" aria-label="Expand sidebar" title="Expand sidebar" hidden>
                    <i data-lucide="panel-left"></i>
                </button>
                <button class="finance-mobile-menu" type="button" id="financeMobileMenu" aria-label="Open menu">
                    <i data-lucide="menu"></i>
                </button>
                <div class="finance-topbar-title">
                    <strong id="financeCurrentModule" data-i18n="nav.<?= esc($initialModule); ?>">Dashboard</strong>
                </div>
            </div>

            <div class="finance-topbar-context finance-context-controls" aria-label="Finance context selectors">
                <div class="finance-context-bar">
                <div class="finance-context-field finance-context-field-company">
                    <label for="financeCompanySelect" data-i18n="ui.Company">Company</label>
                    <select class="finance-context-select" id="financeCompanySelect" aria-label="Company">
                        <?php foreach ($financeCompanyOptions as $option): ?>
                            <?php
                                $optionId = isset($option['id']) ? (int) $option['id'] : 0;
                                $optionName = isset($option['name']) ? (string) $option['name'] : 'Company';
                                $optionSubtitle = isset($option['subtitle']) ? (string) $option['subtitle'] : 'Finance & Accounting';
                                $optionBrand = isset($option['brand']) ? (string) $option['brand'] : '';
                                $optionEmail = isset($option['email']) ? (string) $option['email'] : '';
                                $optionPhone = isset($option['phone']) ? (string) $option['phone'] : '';
                                $optionWebsite = isset($option['website']) ? (string) $option['website'] : '';
                                $optionAddress = isset($option['address']) ? (string) $option['address'] : '';
                                $optionTaxId = isset($option['tax_id']) ? (string) $option['tax_id'] : '';
                                $optionLogo = isset($option['logo']) ? (string) $option['logo'] : '';
                            ?>
                            <option
                                value="<?= esc((string) $optionId); ?>"
                                <?= $optionId === $financeCompanyId ? ' selected' : ''; ?>
                                data-company-id="<?= esc((string) $optionId); ?>"
                                data-company-name="<?= esc($optionName); ?>"
                                data-company-subtitle="<?= esc($optionSubtitle); ?>"
                                data-company-brand="<?= esc($optionBrand); ?>"
                                data-company-email="<?= esc($optionEmail); ?>"
                                data-company-phone="<?= esc($optionPhone); ?>"
                                data-company-website="<?= esc($optionWebsite); ?>"
                                data-company-address="<?= esc($optionAddress); ?>"
                                data-company-tax="<?= esc($optionTaxId); ?>"
                                data-company-logo="<?= esc($optionLogo); ?>"
                            ><?= esc($optionName); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="finance-context-field">
                    <label for="financeFiscalYearSelect" data-i18n="ui.Fiscal Year">Fiscal Year</label>
                    <select class="finance-context-select" id="financeFiscalYearSelect" aria-label="Fiscal year">
                        <?php foreach ($financeFiscalYears as $fy): ?>
                            <option value="<?= esc((string) $fy); ?>"<?= (string) $fy === (string) $activeFiscalYear ? ' selected' : ''; ?>><?= esc((string) $fy); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="finance-context-field">
                    <label for="financeBranchSelect" data-i18n="ui.Branch">Branch</label>
                    <select class="finance-context-select" id="financeBranchSelect" aria-label="Branch">
                        <?php foreach ($financeBranches as $branch): ?>
                            <?php
                                $branchId = is_array($branch) && isset($branch['id']) ? (int) $branch['id'] : 0;
                                $branchName = is_array($branch) && isset($branch['name']) ? (string) $branch['name'] : (is_string($branch) ? $branch : 'Branch');
                            ?>
                            <option value="<?= esc((string) $branchId); ?>"<?= $branchId === $activeBranchId ? ' selected' : ''; ?>><?= esc($branchName); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                </div>
            </div>

            <div class="finance-topbar-right">
                <div class="finance-datetime-pill" title="Current date and time">
                    <i data-lucide="calendar-clock"></i>
                    <span id="financeDateTime">--</span>
                </div>

                <button type="button" class="finance-theme-switch" id="financeThemeToggle" aria-label="Toggle dark and light mode" aria-pressed="false" title="Toggle theme">
                    <span class="finance-theme-switch-track" aria-hidden="true">
                        <span class="finance-theme-switch-option finance-theme-switch-sun"><i data-lucide="sun"></i></span>
                        <span class="finance-theme-switch-option finance-theme-switch-moon"><i data-lucide="moon"></i></span>
                        <span class="finance-theme-switch-thumb"></span>
                    </span>
                </button>

                <div class="finance-notification-wrap">
                    <button class="finance-notification-btn" type="button" id="financeNotificationBtn" data-finance-notification-button aria-label="Notifications" title="Notifications">
                        <i data-lucide="bell"></i>
                        <span class="finance-notification-dot is-hidden" id="financeNotificationDot" data-finance-notification-dot hidden>0</span>
                    </button>

                    <div class="finance-notification-panel" id="financeNotificationPanel" aria-live="polite">
                        <strong data-i18n="ui.Notifications">Notifications</strong>
                        <div id="financeNotificationList">
                            <div class="finance-notification-empty">Loading finance requests...</div>
                        </div>
                    </div>
                </div>

                <div class="finance-profile-wrap">
                    <button class="finance-profile" type="button" id="financeUserProfileBtn" title="User profile" aria-label="Open user profile">
                        <span class="finance-profile-avatar" id="financeProfileAvatar"><?= esc($userInitials); ?></span>
                        <span class="finance-profile-meta">
                            <strong id="financeProfileName"><?= esc($userName); ?></strong>
                            <small id="financeProfileRole"><?= esc($userRole); ?></small>
                        </span>
                        <i data-lucide="chevron-down" class="finance-profile-chevron"></i>
                    </button>

                    <section class="finance-user-dropdown" id="financeUserDropdown" aria-label="User profile menu">
                        <div class="finance-user-head">
                            <span class="finance-profile-avatar" id="financeDropdownAvatar"><?= esc($userInitials); ?></span>
                            <strong id="financeDropdownName"><?= esc($userName); ?></strong>
                            <span class="finance-user-designation" id="financeDropdownRole"><?= esc($userRole); ?></span>
                        </div>
                        <div class="finance-user-contact-list">
                            <div class="finance-user-contact">
                                <i data-lucide="mail"></i>
                                <span id="financeDropdownEmail"><?= esc($userEmail); ?></span>
                            </div>
                            <div class="finance-user-contact">
                                <i data-lucide="phone"></i>
                                <span id="financeDropdownPhone"><?= esc($userPhone); ?></span>
                            </div>
                        </div>
                        <button class="finance-user-pref" type="button" data-finance-route="settings" aria-label="Open settings">
                            <i data-lucide="settings"></i>
                            <span class="finance-user-pref-copy">
                                <strong data-i18n="ui.Preferences">Preferences</strong>
                                <small data-i18n="ui.Go to Settings">Go to Settings</small>
                            </span>
                        </button>
                    </section>
                </div>
            </div>
        </header>

        <main class="finance-main-content" id="financeMainContent" aria-live="polite"></main>
    </section>
</div>

<div class="finance-modal-backdrop" id="financeModalBackdrop" hidden style="display:none;">
    <section class="finance-modal" role="dialog" aria-modal="true" aria-labelledby="financeModalTitle">
        <header class="finance-modal-head">
            <div>
                <strong id="financeModalTitle">Modal</strong>
                <span id="financeModalSubTitle">Update details</span>
            </div>
            <button type="button" class="finance-icon-btn" id="financeModalClose" aria-label="Close modal">
                <i data-lucide="x"></i>
            </button>
        </header>
        <div class="finance-modal-body" id="financeModalBody"></div>
    </section>
</div>

<script src="https://unpkg.com/lucide@latest"></script>
<script src="<?= $assetBase; ?>/js/fincore-permissions.js?v=20250618"></script>
<script src="<?= $assetBase; ?>/js/fincore-i18n.js?v=20250619"></script>
<script>window.financeSubLedgerPostBase = <?= json_encode(site_url('finance/sub-ledger/post')); ?>;</script>
<script>window.financeStatutoryTaxApplyUrl = <?= json_encode(site_url('finance/tax-rules/apply')); ?>;</script>
<script src="<?= $assetBase; ?>/js/fincore-subledger-gl.js?v=20250619"></script>
<script src="<?= $assetBase; ?>/js/fincore-statutory-tax.js?v=20250620"></script>
<script src="<?= $assetBase; ?>/js/global.js?v=20250621"></script>
<script src="<?= $assetBase; ?>/js/fincore-kpi.js?v=20250618"></script>

<script>
(function () {
    'use strict';

    if (window.FinCorePermissions && typeof window.FinCorePermissions.init === 'function') {
        window.FinCorePermissions.init({
            permissions: <?= json_encode($financePermissions, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
            role_keys: <?= json_encode($financeRoleKeys, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>
        });
    }
})();
</script>

<script>
(function () {
    'use strict';

    var financeShellContext = <?= json_encode($financeShellContext, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    window.__FINANCE_INITIAL_SETTINGS__ = <?= $financeShellSettingsJson ?: '{}'; ?>;
    var shellBody = document.body;
    var basePageEndpoint = shellBody ? (shellBody.getAttribute('data-finance-page-endpoint') || '') : '';

    function qs(selector) {
        return document.querySelector(selector);
    }

    function qsa(selector) {
        return Array.prototype.slice.call(document.querySelectorAll(selector));
    }

    function closeCompanyPanels(exceptId) {
        var details = qs('#financeCompanyDetailsPanel');
        if (details && exceptId !== 'financeCompanyDetailsPanel') {
            details.classList.remove('is-open');
        }
    }

    function focusCompanySelect() {
        var companySelect = qs('#financeCompanySelect');
        if (!companySelect) {
            return;
        }

        companySelect.classList.add('is-highlight');
        companySelect.focus();

        if (typeof companySelect.showPicker === 'function') {
            try {
                companySelect.showPicker();
            } catch (e) {}
        }

        window.setTimeout(function () {
            companySelect.classList.remove('is-highlight');
        }, 1600);
    }

    function closeUserMenu() {
        var menu = qs('#financeUserDropdown');
        if (menu) {
            menu.classList.remove('is-open');
        }
    }

    function htmlForLogo(logoUrl) {
        if (logoUrl && String(logoUrl).trim() !== '') {
            return '<img src="' + String(logoUrl).replace(/"/g, '&quot;') + '" alt="">';
        }
        return '<i data-lucide="landmark"></i>';
    }

    function setText(id, value) {
        var el = qs('#' + id);
        if (el) {
            el.textContent = value || '';
        }
    }

    function setHtml(id, value) {
        var el = qs('#' + id);
        if (el) {
            el.innerHTML = value || '';
        }
    }

    function currentBranchId() {
        var branchSelect = qs('#financeBranchSelect');
        return branchSelect ? branchSelect.value : String(financeShellContext.active_branch_id || 1);
    }

    function currentFiscalYear() {
        var fySelect = qs('#financeFiscalYearSelect');
        return fySelect ? fySelect.value : String(financeShellContext.active_fiscal_year || '');
    }

    function updateEndpointContext() {
        if (!shellBody || !basePageEndpoint) {
            return;
        }

        var cleanEndpoint = String(basePageEndpoint).split('?')[0].replace(/\/+$/, '');
        shellBody.setAttribute('data-finance-page-endpoint', cleanEndpoint);
        shellBody.setAttribute('data-finance-company-id', String(financeShellContext.company && financeShellContext.company.id ? financeShellContext.company.id : 1));
        shellBody.setAttribute('data-finance-branch-id', currentBranchId());
        shellBody.setAttribute('data-finance-fiscal-year', currentFiscalYear());
    }

    function addFinanceContextToUrl(rawUrl) {
        if (!rawUrl) {
            return rawUrl;
        }

        try {
            var url = new URL(rawUrl, window.location.origin);
            var path = url.pathname || '';

            if (path.indexOf('/finance/') === -1) {
                return rawUrl;
            }

            if (path.indexOf('/finance/main') !== -1) {
                return rawUrl;
            }

            url.searchParams.set('company_id', String(financeShellContext.company && financeShellContext.company.id ? financeShellContext.company.id : 1));
            if (!url.searchParams.has('branch_id')) {
                url.searchParams.set('branch_id', currentBranchId());
            }
            if (currentFiscalYear()) {
                url.searchParams.set('fiscal_year', currentFiscalYear());
            }

            return url.toString();
        } catch (e) {
            return rawUrl;
        }
    }

    function installFinanceContextFetchPatch() {
        if (window.__financeContextFetchPatched || typeof window.fetch !== 'function') {
            return;
        }

        var nativeFetch = window.fetch;
        window.__financeContextFetchPatched = true;

        window.fetch = function (input, init) {
            var nextInput = input;

            try {
                if (typeof input === 'string') {
                    nextInput = addFinanceContextToUrl(input);
                } else if (input && input.url) {
                    var nextUrl = addFinanceContextToUrl(input.url);
                    if (nextUrl !== input.url && typeof Request !== 'undefined') {
                        nextInput = new Request(nextUrl, input);
                    }
                }
            } catch (e) {
                nextInput = input;
            }

            return nativeFetch.call(this, nextInput, init);
        };
    }

    function updateBrowserContextQuery() {
        try {
            var current = new URL(window.location.href);
            current.searchParams.set('company_id', String(financeShellContext.company && financeShellContext.company.id ? financeShellContext.company.id : 1));
            current.searchParams.set('branch_id', currentBranchId());
            if (currentFiscalYear()) {
                current.searchParams.set('fiscal_year', currentFiscalYear());
            }
            window.history.replaceState({}, '', current.toString());
        } catch (e) {}
    }

    function currentActiveModule() {
        var active = qs('.finance-nav-link.is-active');
        return active ? (active.getAttribute('data-finance-route') || 'dashboard') : 'dashboard';
    }

    function reloadCurrentFinancePage() {
        updateEndpointContext();
        updateBrowserContextQuery();

        var active = qs('.finance-nav-link.is-active');
        if (active) {
            active.click();
        }
    }

    function reloadFinanceShellWithContext() {
        updateEndpointContext();

        try {
            var current = new URL(window.location.href);
            current.searchParams.set('company_id', String(financeShellContext.company && financeShellContext.company.id ? financeShellContext.company.id : 1));
            current.searchParams.set('branch_id', currentBranchId());
            if (currentFiscalYear()) {
                current.searchParams.set('fiscal_year', currentFiscalYear());
            }
            current.searchParams.set('module', currentActiveModule());
            window.location.href = current.toString();
        } catch (e) {
            reloadCurrentFinancePage();
        }
    }

    function sanitizeCompanyDisplayName(name) {
        return String(name || '').replace(/\s*\(Default\)\s*$/i, '').trim();
    }

    function applyCompanyFromNode(node, shouldReload) {
        if (!node) {
            return;
        }

        var company = {
            id: parseInt(node.getAttribute('data-company-id') || node.value || '1', 10),
            name: sanitizeCompanyDisplayName(node.getAttribute('data-company-name') || 'Company'),
            subtitle: node.getAttribute('data-company-subtitle') || 'Finance & Accounting',
            brand: node.getAttribute('data-company-brand') || '',
            email: node.getAttribute('data-company-email') || '',
            phone: node.getAttribute('data-company-phone') || '',
            website: node.getAttribute('data-company-website') || '',
            address: node.getAttribute('data-company-address') || '',
            tax_id: node.getAttribute('data-company-tax') || '',
            logo: node.getAttribute('data-company-logo') || ''
        };

        financeShellContext.company = company;
        shellBody.setAttribute('data-finance-company-id', String(company.id));
        shellBody.setAttribute('data-finance-company-name', company.name);

        setText('financeBrandName', company.name);
        setText('financeBrandSubtitle', company.subtitle);
        setText('financeCompanyDetailsName', company.name);
        setText('financeCompanyDetailsSubtitle', company.subtitle);
        setText('financeCompanyDetailsBrand', company.brand || 'Primary');
        setText('financeCompanyDetailsEmail', company.email || 'Not configured');
        setText('financeCompanyDetailsPhone', company.phone || 'Not configured');
        setText('financeCompanyDetailsWebsite', company.website || 'Not configured');
        setText('financeCompanyDetailsAddress', company.address || 'Not configured');
        setText('financeCompanyDetailsTax', company.tax_id || 'Not configured');
        setHtml('financeBrandMark', htmlForLogo(company.logo));
        setHtml('financeCompanyDetailsLogo', htmlForLogo(company.logo));

        var companySelect = qs('#financeCompanySelect');
        if (companySelect) {
            companySelect.value = String(company.id);
        }

        try {
            window.localStorage.setItem('finance_active_company_id', String(company.id));
        } catch (e) {}

        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }

        if (shouldReload) {
            reloadFinanceShellWithContext();
        }
    }

    function applyCompanyFromButton(button, shouldReload) {
        applyCompanyFromNode(button, shouldReload);
    }

    function initCompanyMenus() {
        var logoBtn = qs('#financeCompanyLogoBtn');
        var detailsPanel = qs('#financeCompanyDetailsPanel');
        var detailsSwitchBtn = qs('#financeCompanyDetailsSwitchBtn');
        var companySelect = qs('#financeCompanySelect');

        if (logoBtn && detailsPanel) {
            logoBtn.addEventListener('click', function (event) {
                event.stopPropagation();
                var isOpen = detailsPanel.classList.contains('is-open');
                closeCompanyPanels(isOpen ? null : 'financeCompanyDetailsPanel');
                closeUserMenu();
                detailsPanel.classList.toggle('is-open', !isOpen);
            });
        }

        if (detailsSwitchBtn) {
            detailsSwitchBtn.addEventListener('click', function (event) {
                event.stopPropagation();
                closeCompanyPanels(null);
                focusCompanySelect();
            });
        }

        if (companySelect) {
            companySelect.addEventListener('change', function () {
                var selectedOption = companySelect.options[companySelect.selectedIndex];
                applyCompanyFromNode(selectedOption, true);
                closeCompanyPanels(null);
            });
        }

        var storedId = null;
        try {
            storedId = window.localStorage.getItem('finance_active_company_id');
        } catch (e) {}
        if (storedId && companySelect) {
            var storedOption = companySelect.querySelector('option[value="' + storedId.replace(/"/g, '') + '"]');
            if (storedOption) {
                companySelect.value = storedOption.value;
                applyCompanyFromNode(storedOption, false);
            }
        }
    }

    function initUserMenu() {
        var profileBtn = qs('#financeUserProfileBtn');
        var dropdown = qs('#financeUserDropdown');

        if (profileBtn && dropdown) {
            profileBtn.addEventListener('click', function (event) {
                event.stopPropagation();
                closeCompanyPanels(null);
                dropdown.classList.toggle('is-open');
            });
        }

        qsa('[data-user-action]').forEach(function (button) {
            button.addEventListener('click', function () {
                var action = button.getAttribute('data-user-action');
                if (action === 'signout') {
                    window.location.href = '<?= site_url('finance/logout'); ?>';
                }
            });
        });
    }

    function initContextSelectors() {
        var fiscal = qs('#financeFiscalYearSelect');
        var branch = qs('#financeBranchSelect');

        if (fiscal) {
            fiscal.addEventListener('change', function () {
                financeShellContext.active_fiscal_year = fiscal.value;
                updateEndpointContext();
                window.dispatchEvent(new CustomEvent('finance:context-changed'));
                reloadCurrentFinancePage();
            });
        }

        if (branch) {
            branch.addEventListener('change', function () {
                financeShellContext.active_branch_id = branch.value;
                updateEndpointContext();
                window.dispatchEvent(new CustomEvent('finance:context-changed'));
                reloadCurrentFinancePage();
            });
        }
    }


    installFinanceContextFetchPatch();

    document.addEventListener('click', function () {
        closeCompanyPanels(null);
        closeUserMenu();
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeCompanyPanels(null);
            closeUserMenu();
        }
    });

    function initCollapsedSidebarTooltips() {
        var tooltip = document.getElementById('financeSidebarTooltip');
        var sidebar = document.getElementById('financeSidebar');

        if (!tooltip || !sidebar) {
            return;
        }

        function isCollapsed() {
            return document.body.classList.contains('finance-sidebar-collapsed');
        }

        function hideTooltip() {
            tooltip.hidden = true;
            tooltip.classList.remove('is-visible');
            tooltip.textContent = '';
        }

        function showTooltip(target) {
            var label = target.getAttribute('data-sidebar-tooltip');

            if (!label || !isCollapsed()) {
                hideTooltip();
                return;
            }

            var rect = target.getBoundingClientRect();

            tooltip.textContent = label;
            tooltip.style.left = Math.round(rect.right + 10) + 'px';
            tooltip.style.top = Math.round(rect.top + (rect.height / 2)) + 'px';
            tooltip.hidden = false;
            tooltip.classList.add('is-visible');
        }

        sidebar.addEventListener('mouseover', function (event) {
            if (!isCollapsed()) {
                hideTooltip();
                return;
            }

            var target = event.target.closest('.finance-nav-link[data-sidebar-tooltip]');

            if (target && sidebar.contains(target)) {
                showTooltip(target);
            }
        });

        sidebar.addEventListener('mouseleave', hideTooltip);

        document.addEventListener('click', function (event) {
            if (event.target.closest('#financeSidebarCollapse')) {
                hideTooltip();
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        installFinanceContextFetchPatch();
        initCompanyMenus();
        initUserMenu();
        initContextSelectors();
        initCollapsedSidebarTooltips();
        updateEndpointContext();
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    });
})();
</script>

</body>
</html>