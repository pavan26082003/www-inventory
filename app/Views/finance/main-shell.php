<?php
$pageEndpoint  = site_url('finance/page');
$assetBase     = base_url('finance_assest');
$erpDialogSrc  = base_url('assets/js/erp-dialog.js');
$initialModule = isset($initial_module) && $initial_module !== '' ? $initial_module : 'dashboard';

if (!function_exists('fincore_public_path')) {
    function fincore_public_path($absoluteUrl)
    {
        $absoluteUrl = (string) $absoluteUrl;
        $path = parse_url($absoluteUrl, PHP_URL_PATH);
        $query = parse_url($absoluteUrl, PHP_URL_QUERY);
        if (!is_string($path) || $path === '') {
            return $absoluteUrl;
        }
        return $query ? ($path . '?' . $query) : $path;
    }
}

$assetBase = rtrim(fincore_public_path($assetBase), '/');
if ($assetBase === '') {
    $assetBase = '/finance_assest';
}
$pageEndpoint = rtrim(fincore_public_path($pageEndpoint), '/');
if ($pageEndpoint === '') {
    $pageEndpoint = '/index.php/finance/page';
}
$erpDialogSrc = fincore_public_path($erpDialogSrc);
if ($erpDialogSrc === '') {
    $erpDialogSrc = '/assets/js/erp-dialog.js';
}

$financeAuthQuery = isset($finance_auth_query) ? (string) $finance_auth_query : '';
$financeCompanyIdAttr = isset($company_id) ? (int) $company_id : 1;
$financeBranchIdAttr = isset($active_branch_id) && $active_branch_id !== ''
    ? (string) $active_branch_id
    : (isset($branch_id) ? (string) $branch_id : '');
$financeFiscalYearAttr = isset($active_fiscal_year) ? (string) $active_fiscal_year : '';

$financeAssetDir = FCPATH . 'finance_assest';
$financeAssetVersion = '20260829fix';
$financeVersionFiles = array(
    $financeAssetDir . '/css/global.css',
    $financeAssetDir . '/css/fincore.css',
    $financeAssetDir . '/css/fincore-modules.css',
    $financeAssetDir . '/css/fincore-ams-theme.css',
    $financeAssetDir . '/css/fincore-kpi-unified.css',
    $financeAssetDir . '/css/fincore-ams-forms.css',
    $financeAssetDir . '/css/fincore-ui-uniform.css',
    $financeAssetDir . '/js/global.js',
    $financeAssetDir . '/js/fincore-vouchers.js',
    $financeAssetDir . '/js/lucide.min.js',
    APPPATH . 'Views/finance/main-shell.php',
);
$financeAssetMtime = 0;
foreach ($financeVersionFiles as $financeVersionFile) {
    if (is_file($financeVersionFile)) {
        $mtime = (int) @filemtime($financeVersionFile);
        if ($mtime > $financeAssetMtime) {
            $financeAssetMtime = $mtime;
        }
    }
}
if ($financeAssetMtime > 0) {
    $financeAssetVersion = '20260829fix.' . $financeAssetMtime;
}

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
        if ($slug === 'parties') {
            return fincore_can_view_module('company-setup', $permissions, $roleKeys)
                || fincore_can_view_module('accounts-receivable', $permissions, $roleKeys)
                || fincore_can_view_module('vouchers', $permissions, $roleKeys);
        }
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
        'label' => 'Accounting',
        'icon'  => 'receipt-text'
    ),
    'parties' => array(
        'slug'  => 'parties',
        'label' => 'Parties',
        'icon'  => 'users'
    ),
    'requests' => array(
        'slug'  => 'requests',
        'label' => 'Posting Engine',
        'icon'  => 'inbox'
    )
);

$normalizedSidebarItems = array();
$insertedSidebarModules = array(
    'vouchers' => false,
    'parties' => false,
    'requests' => false
);

foreach ($sidebarItems as $existingModule) {
    if (!is_array($existingModule)) {
        continue;
    }

    $moduleSlug = isset($existingModule['slug']) ? (string) $existingModule['slug'] : '';

    if ($moduleSlug === 'masters' || $moduleSlug === 'vouchers' || $moduleSlug === 'requests' || $moduleSlug === 'parties') {
        continue;
    }

    if ($moduleSlug === 'dashboard') {
        $normalizedSidebarItems[] = $existingModule;
        if (fincore_can_view_module('parties', $financePermissions, $financeRoleKeys)) {
            $normalizedSidebarItems[] = $forcedSidebarModules['parties'];
            $insertedSidebarModules['parties'] = true;
        }
        continue;
    }

    if ($moduleSlug === 'general-ledger') {
        if (fincore_can_view_module('vouchers', $financePermissions, $financeRoleKeys)) {
            $normalizedSidebarItems[] = $forcedSidebarModules['vouchers'];
            $insertedSidebarModules['vouchers'] = true;
        }
        $normalizedSidebarItems[] = $existingModule;
        if (fincore_can_view_module('requests', $financePermissions, $financeRoleKeys)) {
            $normalizedSidebarItems[] = $forcedSidebarModules['requests'];
            $insertedSidebarModules['requests'] = true;
        }
        continue;
    }

    $normalizedSidebarItems[] = $existingModule;
}

if (!$insertedSidebarModules['vouchers'] && fincore_can_view_module('vouchers', $financePermissions, $financeRoleKeys)) {
    $normalizedSidebarItems[] = $forcedSidebarModules['vouchers'];
}

if (!$insertedSidebarModules['parties'] && fincore_can_view_module('parties', $financePermissions, $financeRoleKeys)) {
    array_splice($normalizedSidebarItems, 1, 0, array($forcedSidebarModules['parties']));
}

if (!$insertedSidebarModules['requests'] && fincore_can_view_module('requests', $financePermissions, $financeRoleKeys)) {
    $normalizedSidebarItems[] = $forcedSidebarModules['requests'];
}

$financeSidebarChildren = array(
    'vouchers' => array(
        array('label' => 'Create Voucher', 'view' => 'entry'),
        array('label' => 'Voucher Register', 'view' => 'register'),
        array('label' => 'Day Book', 'view' => 'daybook'),
        array('label' => 'Pending Approvals', 'view' => 'approvals'),
        array('label' => 'Ledger Vouchers', 'view' => 'ledger'),
        array('label' => 'Bills Receivable / Payable', 'view' => 'bills'),
    ),
    'general-ledger' => array(
        array('label' => 'Groups', 'tab' => 'groups'),
        array('label' => 'Ledgers', 'tab' => 'chart'),
        array('label' => 'Sub-ledgers / Party Ledgers', 'tab' => 'parties'),
        array('label' => 'Opening Balances', 'tab' => 'openings'),
        array('label' => 'Ledger Register', 'tab' => 'ledger'),
        array('label' => 'GL Entries', 'tab' => 'voucher_status'),
        array('label' => 'Control Reconciliation', 'tab' => 'control_recon'),
        array('label' => 'Posting Verification', 'tab' => 'posting_check'),
    ),
    'requests' => array(
        array('label' => 'Integration Inbox', 'view' => 'inbox'),
        array('label' => 'Posting Requests', 'view' => 'requests'),
        array('label' => 'Validation Failed', 'view' => 'failed', 'lifecycle' => 'failed'),
        array('label' => 'Draft Voucher Created', 'view' => 'draft', 'lifecycle' => 'draft_voucher_created'),
        array('label' => 'Posted', 'view' => 'posted', 'lifecycle' => 'posted'),
        array('label' => 'Failed / Retry', 'view' => 'retry', 'lifecycle' => 'retry_required'),
    ),
    'settings' => array(
        array('label' => 'Appearance', 'view' => 'appearance'),
        array('label' => 'Finance Settings', 'view' => 'finance-settings'),
        array('label' => 'Print Themes', 'view' => 'templates'),
        array('label' => 'Transaction', 'view' => 'transaction'),
        array('label' => 'Transaction Message', 'view' => 'txn-message'),
        array('label' => 'Party', 'view' => 'party'),
        array('label' => 'Item', 'view' => 'item'),
        array('label' => 'Notifications', 'view' => 'notifications'),
        array('label' => 'Saved Summary', 'view' => 'saved-summary'),
    ),
);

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

$financeBranches = isset($branches) && is_array($branches) ? $branches : array();
$activeBranchId = isset($active_branch_id) && $active_branch_id !== ''
    ? (string) $active_branch_id
    : (isset($_GET['branch_id']) ? (string) $_GET['branch_id'] : '');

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
        'initials' => $userInitials,
        'id' => isset($external_user_id) ? (int) $external_user_id : (isset($main_user_id) ? (int) $main_user_id : 0),
        'external_user_id' => isset($external_user_id) ? (int) $external_user_id : (isset($main_user_id) ? (int) $main_user_id : 0),
    ),
    'settings' => isset($finance_shell_settings) && is_array($finance_shell_settings) ? $finance_shell_settings : array()
);

$financeShellSettingsJson = json_encode(isset($finance_shell_settings) && is_array($finance_shell_settings) ? $finance_shell_settings : array(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
$financeUiAppearance = isset($finance_shell_settings) && is_array($finance_shell_settings) ? $finance_shell_settings : array();
$financeUiThemePref = strtolower((string) ($financeUiAppearance['appearance'] ?? 'light'));
$financeUiAccent = strtolower((string) ($financeUiAppearance['accent_color'] ?? 'slate'));
$financeUiDensity = strtolower((string) ($financeUiAppearance['ui_density'] ?? 'comfortable'));
$financeUiRadius = strtolower((string) ($financeUiAppearance['ui_radius'] ?? 'soft'));
$financeUiMotion = strtolower((string) ($financeUiAppearance['ui_motion'] ?? 'full'));
$financeUiHeader = strtolower((string) ($financeUiAppearance['ui_header'] ?? 'solid'));
$financeUiContrast = strtolower((string) ($financeUiAppearance['ui_contrast'] ?? 'standard'));
$financeResolvedTheme = $financeUiThemePref === 'dark' ? 'dark' : 'light';

$financeSidebarSectionMap = array(
    'dashboard' => 'MAIN',
    'company-setup' => 'FINANCE OPERATIONS',
    'general-ledger' => 'FINANCE OPERATIONS',
    'vouchers' => 'FINANCE OPERATIONS',
    'accounts-payable' => 'FINANCE OPERATIONS',
    'accounts-receivable' => 'FINANCE OPERATIONS',
    'banking-cash' => 'FINANCE OPERATIONS',
    'expenses' => 'FINANCE OPERATIONS',
    'inventory' => 'FINANCE OPERATIONS',
    'assets' => 'FINANCE OPERATIONS',
    'budget-controls' => 'PLANNING & CONTROL',
    'tax-management' => 'PLANNING & CONTROL',
    'payroll-finance' => 'PLANNING & CONTROL',
    'financial-reports' => 'REPORTING',
    'requests' => 'FINANCE OPERATIONS',
    'settings' => 'ADMINISTRATION',
    'employee-directory' => 'ADMINISTRATION',
    'roles-permissions' => 'ADMINISTRATION',
    'accounting-controls' => 'ADMINISTRATION'
);

?>
<!doctype html>
<!-- FINCORE_AMS_SHELL_V3 20260827b -->
<html lang="en" data-theme="<?= esc($financeResolvedTheme); ?>" data-ams-theme="<?= esc($financeResolvedTheme); ?>" data-ams-ui="production-v3" data-theme-pref="<?= esc($financeUiThemePref); ?>" data-finance-accent="<?= esc($financeUiAccent); ?>" data-density="<?= esc($financeUiDensity); ?>" data-radius="<?= esc($financeUiRadius); ?>" data-motion="<?= esc($financeUiMotion); ?>" data-header="<?= esc($financeUiHeader); ?>" data-contrast="<?= esc($financeUiContrast); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($pageTitle); ?></title>
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#090909" media="(prefers-color-scheme: dark)">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+Devanagari:wght@400;500;600;700&family=Noto+Sans+Telugu:wght@400;500;600;700&family=Noto+Sans+Tamil:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="<?= $assetBase; ?>/css/fincore.css?v=<?= esc($financeAssetVersion); ?>">
    <link rel="stylesheet" href="<?= $assetBase; ?>/css/fincore-modules.css?v=<?= esc($financeAssetVersion); ?>">
    <link rel="stylesheet" href="<?= $assetBase; ?>/css/global.css?v=<?= esc($financeAssetVersion); ?>">
    <link rel="stylesheet" href="<?= $assetBase; ?>/css/fincore-ams-theme.css?v=<?= esc($financeAssetVersion); ?>">
    <link rel="stylesheet" href="<?= $assetBase; ?>/css/fincore-kpi-unified.css?v=<?= esc($financeAssetVersion); ?>">
    <link rel="stylesheet" href="<?= $assetBase; ?>/css/fincore-ams-forms.css?v=<?= esc($financeAssetVersion); ?>">
    <link rel="stylesheet" href="<?= $assetBase; ?>/css/fincore-ui-uniform.css?v=<?= esc($financeAssetVersion); ?>">

    <style>
        /* =========================================================
           Full-width shell — AMS production visual parity.
        ========================================================= */

        :root {
            --finance-shell-container-width: 100%;
            --finance-shell-sidebar-width: 256px;
            --finance-shell-sidebar-closed: 64px;
            --finance-shell-topbar-height: 56px;
            --finance-shell-radius: 3px;
            --finance-shell-radius-lg: 4px;
            --finance-shell-transition: 160ms ease-out;
        }

        * {
            box-sizing: border-box;
        }

        body.finance-lang-hi,
        body.finance-lang-hi .finance-app-shell {
            font-family: "Noto Sans Devanagari", "Segoe UI", system-ui, sans-serif;
        }

        body.finance-lang-te,
        body.finance-lang-te .finance-app-shell {
            font-family: "Noto Sans Telugu", "Segoe UI", system-ui, sans-serif;
        }

        body.finance-lang-ta,
        body.finance-lang-ta .finance-app-shell {
            font-family: "Noto Sans Tamil", "Segoe UI", system-ui, sans-serif;
        }

        html,
        body {
            width: 100%;
            height: 100%;
            margin: 0;
            overflow: hidden;
        }

        body {
            font-family: Inter, "Segoe UI", Roboto, Arial, sans-serif;
            background: var(--erp-page-bg);
            color: var(--erp-text);
            display: block;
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
            max-width: none;
            min-width: 0;
            height: 100vh;
            min-height: 100vh;
            display: flex;
            overflow: hidden;
            position: relative;
            background: var(--erp-app-bg);
            box-shadow: none;
            border: 0;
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
            overflow: visible;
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
            font-weight: 700;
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
            font-weight: 650;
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
            font-weight: 550;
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
            font-weight: 700;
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
            border-radius: 999px;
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

        .finance-nav-group {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        .finance-nav-children {
            display: none;
            flex-direction: column;
            gap: 1px;
            padding: 2px 0 6px 12px;
        }
        .finance-nav-group.is-open > .finance-nav-children {
            display: flex;
        }
        .finance-nav-child {
            height: 30px !important;
            min-height: 30px !important;
            padding-left: 28px !important;
            font-size: 12px !important;
            font-weight: 500 !important;
            color: #6b7280 !important;
        }
        .finance-nav-child.is-active {
            color: #1d4ed8 !important;
            background: #eef4ff !important;
        }
        body.finance-sidebar-collapsed .finance-nav-children {
            display: none !important;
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
            font-weight: 650;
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

        body.finance-sidebar-collapsed .finance-sidebar-edge-toggle {
            top: 46px;
            left: calc(var(--finance-shell-sidebar-closed, 64px) - 13px);
            right: auto;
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
            position: relative;
            z-index: 1;
            background: var(--erp-app-bg);
        }

        .finance-topbar {
            height: var(--finance-shell-topbar-height);
            min-height: var(--finance-shell-topbar-height);
            flex: 0 0 var(--finance-shell-topbar-height);
            position: sticky;
            top: 0;
            z-index: 20;
            background: var(--erp-topbar-glass);
            border-bottom: 1px solid var(--erp-line);
            backdrop-filter: blur(16px);
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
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

        .finance-topbar-title,
        .finance-topbar-search {
            display: none;
        }

        .finance-shell-tools {
            margin-left: auto;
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
            border-radius: 999px;
            background: var(--erp-danger);
            color: var(--erp-white);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0 5px;
            font-size: 10px;
            font-weight: 700;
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
            top: 54px;
            right: 0;
            width: 310px;
            border: 1px solid var(--erp-line);
            border-radius: 18px;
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
            font-weight: 650;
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
            font-weight: 700;
        }

        .finance-notification-row span {
            display: block;
            color: var(--erp-text);
            font-size: 12px;
            font-weight: 620;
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
            border-radius: 999px;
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
            height: 42px;
            border: 1px solid var(--erp-line);
            background: var(--erp-surface);
            color: var(--erp-text);
            border-radius: 999px;
            padding: 4px 10px 4px 5px;
            display: inline-flex;
            align-items: center;
            gap: 9px;
            flex: 0 0 auto;
            transition: background var(--finance-shell-transition), border-color var(--finance-shell-transition), color var(--finance-shell-transition);
        }

        .finance-profile-avatar {
            width: 33px;
            height: 33px;
            border-radius: 50%;
            display: inline-grid;
            place-items: center;
            background: var(--erp-primary-gradient);
            color: var(--erp-white);
            font-size: 12px;
            font-weight: 700;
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
            font-weight: 650;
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
            font-weight: 550;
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
            min-height: 240px;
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

        .finance-main-content,
        .finance-main-content .fincore-dashboard-page,
        .finance-main-content .dash-dashboard-head,
        .finance-main-content .dash-kpi-row,
        .finance-main-content .dash-graphs-grid {
            display: block;
            visibility: visible;
            opacity: 1;
        }

        .finance-main-content .dash-kpi-row,
        .finance-main-content .dash-graphs-grid {
            display: grid;
        }

        .finance-global-state {
            min-height: calc(100vh - var(--finance-shell-topbar-height) - 36px);
            border: 1px solid var(--erp-line);
            background: var(--erp-surface);
            border-radius: 18px;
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
            font-weight: 650;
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
            border-radius: 16px;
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
            border-radius: 999px;
            background: var(--erp-primary);
            color: var(--erp-white);
            padding: 0 18px;
            font-size: 12px;
            font-weight: 650;
        }

        .finance-state-action:hover {
            background: var(--erp-primary-hover);
        }

        .finance-modal-backdrop {
            position: fixed;
            top: var(--finance-shell-topbar-height);
            right: 0;
            bottom: 0;
            left: var(--finance-shell-sidebar-width);
            z-index: 999;
            background: var(--erp-overlay);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        body.finance-sidebar-collapsed .finance-modal-backdrop {
            left: var(--finance-shell-sidebar-closed);
        }

        [hidden],
        .finance-modal-backdrop[hidden] {
            display: none !important;
        }

        .finance-modal {
            width: min(860px, 100%);
            max-height: calc(100% - 8px);
            overflow: hidden;
            background: var(--erp-surface);
            color: var(--erp-text);
            border: 1px solid var(--erp-line);
            border-radius: 12px;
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
            font-weight: 650;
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
            border-radius: 14px;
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

        .finance-sidebar-edge-toggle {
            position: absolute;
            top: 46px;
            left: calc(var(--finance-shell-sidebar-width, 256px) - 13px);
            right: auto;
            width: 26px;
            height: 26px;
            padding: 0;
            border: 1px solid var(--erp-line);
            border-radius: 999px;
            background: var(--erp-surface);
            color: var(--erp-primary);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            z-index: 80;
            pointer-events: auto;
            transform: translateY(-50%);
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.12);
            transition: background var(--finance-shell-transition), border-color var(--finance-shell-transition), color var(--finance-shell-transition), left var(--finance-shell-transition), top var(--finance-shell-transition);
        }

        .finance-sidebar-edge-toggle:hover {
            background: var(--erp-primary-soft);
            border-color: var(--erp-primary-border);
            color: var(--erp-primary-dark);
        }

        .finance-sidebar-edge-toggle svg {
            width: 15px;
            height: 15px;
        }

        body.finance-sidebar-collapsed .finance-sidebar-edge-toggle {
            top: 46px;
            left: calc(var(--finance-shell-sidebar-closed, 64px) - 13px);
            right: auto;
        }

        .finance-company-card {
            width: 100%;
            min-height: 66px;
            border: 1px solid var(--erp-line);
            background: var(--erp-surface);
            border-radius: var(--finance-shell-radius-lg);
            padding: 8px;
            display: grid;
            grid-template-columns: minmax(0, 1fr) 36px;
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

        .finance-company-arrow {
            width: 36px;
            height: 36px;
            border: 1px solid var(--erp-line);
            border-radius: 12px;
            background: var(--erp-surface-soft);
            color: var(--erp-primary);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: background var(--finance-shell-transition), border-color var(--finance-shell-transition), color var(--finance-shell-transition);
        }

        .finance-company-arrow:hover,
        .finance-company-arrow.is-open {
            background: var(--erp-primary-soft);
            border-color: var(--erp-primary-border);
            color: var(--erp-primary-dark);
        }

        .finance-company-arrow svg {
            width: 16px;
            height: 16px;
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
            border-radius: 18px;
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
            font-weight: 650;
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
            font-weight: 650;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .finance-popover-company-head small {
            display: block;
            color: var(--erp-muted);
            font-size: 11.5px;
            margin-top: 3px;
            font-weight: 550;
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
            font-weight: 650;
        }

        .finance-company-option {
            width: 100%;
            border: 1px solid transparent;
            background: transparent;
            border-radius: 14px;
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
            border-radius: var(--erp-radius-control, 4px);
            display: inline-grid;
            place-items: center;
            background: var(--erp-primary, #537D96);
            color: var(--erp-on-primary, #ffffff);
            font-weight: 700;
            overflow: hidden;
        }

        .finance-company-option:nth-child(n+3) .finance-company-option-mark {
            background: var(--erp-primary, #537D96);
            color: var(--erp-on-primary, #ffffff);
        }

        .finance-company-option-mark img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .finance-company-option strong {
            display: block;
            font-size: 12.5px;
            font-weight: 650;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .finance-company-option small {
            display: block;
            margin-top: 3px;
            color: var(--erp-muted);
            font-size: 11px;
            font-weight: 550;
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
            font-weight: 650;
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
            font-weight: 650;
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
            font-weight: 620;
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
            font-weight: 650;
        }

        .finance-profile-wrap {
            position: relative;
            flex: 0 0 auto;
        }

        .finance-user-dropdown {
            position: absolute;
            top: 56px;
            right: 0;
            width: 310px;
            z-index: 95;
            border: 1px solid var(--erp-line);
            border-radius: 18px;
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
            font-weight: 700;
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
            font-weight: 550;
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
            border-radius: 13px;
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
            font-weight: 650;
        }

        .finance-user-pref-copy small {
            display: block;
            color: var(--erp-muted);
            font-size: 11px;
            margin-top: 2px;
            font-weight: 550;
        }

        .finance-user-head span {
            display: block;
            color: var(--erp-primary);
            font-size: 12px;
            font-weight: 650;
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
            border-radius: 13px;
            background: transparent;
            color: var(--erp-text);
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 0 10px;
            font-size: 12.5px;
            font-weight: 620;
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

        body.finance-sidebar-collapsed .finance-company-arrow,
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

            .finance-sidebar-edge-toggle {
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
           Shell polish — sidebar & topbar (matches dashboard cards)
        ========================================================= */
        :root {
            --finance-shell-topbar-height: 56px;
        }

        .finance-sidebar {
            padding: 12px 10px !important;
            gap: 10px !important;
            background: #ffffff !important;
            border-right: 1px solid #e5e7eb !important;
            box-shadow: none !important;
        }

        .finance-company-card {
            min-height: 0 !important;
            padding: 7px !important;
            border-radius: 4px !important;
            border: 1px solid #e0e0e0 !important;
            box-shadow: none !important;
            background: #ffffff !important;
        }

        .finance-company-main {
            grid-template-columns: 36px minmax(0, 1fr) !important;
            gap: 9px !important;
        }

        .finance-company-card .finance-brand-mark {
            width: 36px !important;
            height: 36px !important;
            flex-basis: 36px !important;
            border-radius: 4px !important;
            box-shadow: none !important;
            background: var(--erp-primary, #537D96) !important;
            color: #ffffff !important;
        }

        .finance-company-card .finance-brand-copy strong {
            font-size: 13px !important;
            font-weight: 600 !important;
            color: #111827 !important;
        }

        .finance-company-card .finance-brand-copy small {
            font-size: 10px !important;
            font-weight: 500 !important;
            color: #64748b !important;
            margin-top: 2px !important;
        }

        .finance-company-arrow {
            width: 30px !important;
            height: 30px !important;
            border-radius: 8px !important;
            border-color: #e5e7eb !important;
            background: #f8fafc !important;
        }

        .finance-sidebar-edge-toggle {
            top: 46px !important;
            left: calc(var(--finance-shell-sidebar-width, 256px) - 13px) !important;
            right: auto !important;
            width: 24px !important;
            height: 24px !important;
            z-index: 80 !important;
            pointer-events: auto !important;
            transform: translateY(-50%) !important;
            border-color: #e5e7eb !important;
            box-shadow: 0 1px 4px rgba(15, 23, 42, 0.08) !important;
        }

        body.finance-sidebar-collapsed .finance-sidebar-edge-toggle {
            top: 46px !important;
            left: calc(var(--finance-shell-sidebar-closed, 64px) - 13px) !important;
            right: auto !important;
        }

        .finance-nav-wrap {
            position: relative !important;
            flex: 1 !important;
            min-height: 0 !important;
            display: flex !important;
            flex-direction: column !important;
        }

        .finance-nav {
            gap: 3px !important;
            padding-bottom: 12px !important;
        }

        .finance-nav-section-title {
            margin: 12px 6px 4px !important;
            font-size: 9.5px !important;
            font-weight: 600 !important;
            letter-spacing: 0.08em !important;
            color: #94a3b8 !important;
        }

        .finance-nav-link {
            height: 36px !important;
            min-height: 36px !important;
            padding: 0 10px !important;
            border-radius: 2px !important;
            border: 1px solid transparent !important;
            border-left: 3px solid transparent !important;
            font-size: 12.5px !important;
            font-weight: 500 !important;
            color: #5f6368 !important;
            box-shadow: none !important;
        }

        .finance-nav-link svg {
            width: 16px !important;
            height: 16px !important;
            flex-basis: 16px !important;
            color: #5f6368 !important;
        }

        .finance-nav-link:hover {
            background: #f1f3f4 !important;
            color: #202124 !important;
            border-color: #e0e0e0 !important;
            border-left-color: #e0e0e0 !important;
        }

        .finance-nav-link:hover svg {
            color: #202124 !important;
        }

        .finance-nav-link.is-active {
            background: #e8f0fe !important;
            color: #202124 !important;
            border-color: #e0e0e0 !important;
            border-left-color: #c9e81a !important;
            font-weight: 700 !important;
            box-shadow: none !important;
        }

        .finance-nav-link.is-active svg {
            color: #202124 !important;
        }

        .finance-topbar {
            height: 56px !important;
            min-height: 56px !important;
            flex-basis: 56px !important;
            padding: 0 14px !important;
            gap: 10px !important;
            justify-content: flex-start !important;
            background: #ffffff !important;
            border-bottom: 1px solid #e0e0e0 !important;
            box-shadow: none !important;
            backdrop-filter: none !important;
        }

        .finance-context-controls {
            margin-right: 0 !important;
            gap: 8px !important;
            flex-shrink: 0 !important;
        }

        .finance-context-field {
            min-width: 0 !important;
            width: auto !important;
            max-width: 132px !important;
            gap: 2px !important;
        }

        .finance-context-field label {
            font-size: 9px !important;
            font-weight: 500 !important;
            letter-spacing: 0.05em !important;
            text-transform: uppercase !important;
            color: #64748b !important;
        }

        .finance-context-select {
            height: 30px !important;
            min-height: 30px !important;
            padding: 0 26px 0 9px !important;
            font-size: 11px !important;
            font-weight: 500 !important;
            border-radius: 8px !important;
            border-color: #e5e7eb !important;
            background: #ffffff !important;
            color: #111827 !important;
        }

        .finance-shell-tools {
            margin-left: auto !important;
            gap: 6px !important;
        }

        .finance-top-search-wrap {
            width: min(260px, 22vw) !important;
            height: 34px !important;
            border-radius: 8px !important;
            border-color: #e5e7eb !important;
            background: #f8fafc !important;
            grid-template-columns: 28px minmax(0, 1fr) 36px !important;
            padding: 0 6px !important;
        }

        .finance-top-search-wrap i {
            width: 14px !important;
            height: 14px !important;
            color: #94a3b8 !important;
        }

        .finance-search-input {
            font-size: 11.5px !important;
            font-weight: 500 !important;
            color: #334155 !important;
        }

        .finance-search-input::placeholder {
            color: #94a3b8 !important;
        }

        .finance-search-shortcut {
            height: 20px !important;
            font-size: 10px !important;
            font-weight: 500 !important;
            border-radius: 6px !important;
            border-color: #e5e7eb !important;
            color: #94a3b8 !important;
            background: #ffffff !important;
        }

        .finance-top-icon-btn {
            width: 34px !important;
            height: 34px !important;
            border-radius: 8px !important;
            border-color: #e5e7eb !important;
            background: #ffffff !important;
            color: #475569 !important;
        }

        .finance-top-icon-btn svg {
            width: 16px !important;
            height: 16px !important;
        }

        .finance-top-icon-btn:hover {
            background: var(--erp-primary-soft) !important;
            border-color: var(--erp-primary-border) !important;
            color: var(--erp-primary-dark) !important;
        }

        .finance-profile {
            height: 36px !important;
            padding: 3px 8px 3px 4px !important;
            border-radius: 999px !important;
            border-color: #e5e7eb !important;
            background: #ffffff !important;
            gap: 7px !important;
        }

        .finance-profile-avatar {
            width: 28px !important;
            height: 28px !important;
            font-size: 10px !important;
            font-weight: 600 !important;
        }

        .finance-profile strong {
            font-size: 11.5px !important;
            font-weight: 600 !important;
            color: #111827 !important;
            max-width: 110px !important;
        }

        .finance-profile small {
            font-size: 10px !important;
            font-weight: 500 !important;
            color: #64748b !important;
            max-width: 110px !important;
        }

        .finance-profile svg {
            width: 14px !important;
            height: 14px !important;
        }

        .finance-user-dropdown {
            border-radius: 12px !important;
            border-color: #e5e7eb !important;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.1) !important;
            padding: 12px !important;
            width: 280px !important;
        }

        .finance-notification-panel {
            border-radius: 12px !important;
            border-color: #e5e7eb !important;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.1) !important;
        }

        .finance-main-content {
            padding: 16px !important;
            background: var(--erp-page-bg) !important;
        }

        body.finance-sidebar-collapsed .finance-nav-link.is-active {
            box-shadow: none !important;
            background: var(--erp-primary-soft) !important;
        }

        @media (max-width: 1100px) {
            .finance-top-search-wrap {
                width: min(200px, 18vw) !important;
            }

            .finance-context-field {
                max-width: 118px !important;
            }
        }

        @media (max-width: 840px) {
            .finance-topbar {
                height: 52px !important;
                min-height: 52px !important;
                flex-basis: 52px !important;
            }

            .finance-context-controls {
                display: none !important;
            }

            .finance-top-search-wrap {
                width: min(160px, 36vw) !important;
            }
        }

        body.finance-dark-mode .finance-sidebar,
        body.finance-dark-mode .finance-topbar,
        body.finance-dark-mode .finance-company-card,
        body.finance-dark-mode .finance-context-select,
        body.finance-dark-mode .finance-top-icon-btn,
        body.finance-dark-mode .finance-profile {
            background: var(--erp-surface) !important;
            border-color: var(--erp-line) !important;
        }

        body.finance-dark-mode .finance-main-content {
            background: var(--erp-app-bg) !important;
        }

        body.finance-dark-mode .finance-top-search-wrap {
            background: var(--erp-surface-soft) !important;
        }

        body.finance-dark-mode .finance-company-card .finance-brand-copy strong,
        body.finance-dark-mode .finance-profile strong {
            color: var(--erp-text) !important;
        }

        body.finance-dark-mode .finance-nav-link {
            color: var(--erp-text-soft) !important;
        }

        /* Force AMS full-width shell over any leftover 1440px/Outfit CSS on the server. */
        html[data-ams-ui="production-v3"] body {
            display: block !important;
            justify-content: flex-start !important;
            align-items: stretch !important;
            margin: 0 !important;
            width: 100% !important;
            max-width: none !important;
            font-family: "Segoe UI", Arial, system-ui, sans-serif !important;
            background: var(--erp-page-bg, #f3f4f6) !important;
        }

        html[data-ams-ui="production-v3"] .finance-app-shell {
            width: 100% !important;
            max-width: none !important;
            min-width: 0 !important;
            height: 100vh !important;
            margin: 0 !important;
            border: 0 !important;
            border-radius: 0 !important;
            box-shadow: none !important;
        }

        html[data-ams-ui="production-v3"] .finance-sidebar {
            width: var(--finance-shell-sidebar-width, 256px) !important;
            flex-basis: var(--finance-shell-sidebar-width, 256px) !important;
            overflow: visible !important;
        }

        html[data-ams-ui="production-v3"] body.finance-sidebar-collapsed .finance-sidebar,
        body.finance-sidebar-collapsed .finance-sidebar {
            width: var(--finance-shell-sidebar-closed, 64px) !important;
            flex-basis: var(--finance-shell-sidebar-closed, 64px) !important;
            padding-left: 8px !important;
            padding-right: 8px !important;
        }

        html[data-ams-ui="production-v3"] body.finance-sidebar-collapsed .finance-brand-copy,
        html[data-ams-ui="production-v3"] body.finance-sidebar-collapsed .finance-nav-link span,
        html[data-ams-ui="production-v3"] body.finance-sidebar-collapsed .finance-nav-section-title,
        html[data-ams-ui="production-v3"] body.finance-sidebar-collapsed .finance-company-arrow,
        html[data-ams-ui="production-v3"] body.finance-sidebar-collapsed .finance-company-card .finance-brand-copy,
        body.finance-sidebar-collapsed .finance-brand-copy,
        body.finance-sidebar-collapsed .finance-nav-link span,
        body.finance-sidebar-collapsed .finance-nav-section-title,
        body.finance-sidebar-collapsed .finance-company-arrow,
        body.finance-sidebar-collapsed .finance-company-card .finance-brand-copy {
            display: none !important;
        }

        html[data-ams-ui="production-v3"] body.finance-sidebar-collapsed .finance-nav-link,
        body.finance-sidebar-collapsed .finance-nav-link {
            justify-content: center !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
        }

        html[data-ams-ui="production-v3"] body.finance-sidebar-collapsed .finance-company-card {
            grid-template-columns: 1fr !important;
            padding: 6px !important;
        }

        html[data-ams-ui="production-v3"] body.finance-sidebar-collapsed .finance-company-main {
            grid-template-columns: 36px !important;
            justify-content: center !important;
        }

        html[data-ams-ui="production-v3"] .finance-topbar {
            height: 56px !important;
            min-height: 56px !important;
        }

        @media (max-width: 840px) {
            html[data-ams-ui="production-v3"] body.finance-sidebar-collapsed .finance-sidebar,
            body.finance-sidebar-collapsed .finance-sidebar,
            html[data-ams-ui="production-v3"] .finance-sidebar {
                width: 282px !important;
                flex-basis: 282px !important;
                padding-left: 12px !important;
                padding-right: 12px !important;
            }

            html[data-ams-ui="production-v3"] body.finance-sidebar-collapsed .finance-brand-copy,
            html[data-ams-ui="production-v3"] body.finance-sidebar-collapsed .finance-nav-link span,
            html[data-ams-ui="production-v3"] body.finance-sidebar-collapsed .finance-nav-section-title,
            html[data-ams-ui="production-v3"] body.finance-sidebar-collapsed .finance-company-arrow,
            html[data-ams-ui="production-v3"] body.finance-sidebar-collapsed .finance-company-card .finance-brand-copy,
            body.finance-sidebar-collapsed .finance-brand-copy,
            body.finance-sidebar-collapsed .finance-nav-link span,
            body.finance-sidebar-collapsed .finance-nav-section-title,
            body.finance-sidebar-collapsed .finance-company-arrow,
            body.finance-sidebar-collapsed .finance-company-card .finance-brand-copy {
                display: revert !important;
            }

            html[data-ams-ui="production-v3"] body.finance-sidebar-collapsed .finance-nav-link,
            body.finance-sidebar-collapsed .finance-nav-link {
                justify-content: flex-start !important;
                padding: 0 11px !important;
            }

            html[data-ams-ui="production-v3"] body.finance-sidebar-collapsed .finance-company-card {
                grid-template-columns: minmax(0, 1fr) 36px !important;
            }

            html[data-ams-ui="production-v3"] body.finance-sidebar-collapsed .finance-company-main {
                grid-template-columns: 36px minmax(0, 1fr) !important;
                justify-content: stretch !important;
            }

            .finance-sidebar-edge-toggle {
                display: none !important;
            }
        }
    </style>
</head>

<body data-finance-shell="ams-v3" data-finance-page-endpoint="<?= esc($pageEndpoint); ?>" data-initial-module="<?= esc($initialModule); ?>" data-finance-asset-base="<?= esc($assetBase); ?>" data-finance-asset-version="<?= esc($financeAssetVersion); ?>" data-finance-auth-query="<?= esc($financeAuthQuery); ?>" data-finance-company-id="<?= esc((string) $financeCompanyIdAttr); ?>" data-finance-branch-id="<?= esc((string) $financeBranchIdAttr); ?>" data-finance-fiscal-year="<?= esc($financeFiscalYearAttr); ?>">
<div class="finance-app-shell">
    <aside class="finance-sidebar" id="financeSidebar">
        <div class="finance-company-card" id="financeCompanyCard">
            <button class="finance-company-main" type="button" id="financeCompanyLogoBtn" aria-label="Open company details" title="Company details">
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
            <button class="finance-company-arrow" type="button" id="financeCompanySwitchBtn" aria-label="Switch company" title="Switch company">
                <i data-lucide="chevron-down"></i>
            </button>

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

            <section class="finance-shell-popover finance-company-switch-popover" id="financeCompanySwitchPanel" aria-label="Switch company">
                <div class="finance-popover-title" data-i18n="ui.Switch Company">Switch Company</div>
                <div id="financeCompanyOptionsList">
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
                        <button
                            type="button"
                            class="finance-company-option<?= $optionId === $financeCompanyId ? ' is-active' : ''; ?>"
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
                        >
                            <span class="finance-company-option-mark">
                                <?php if ($optionLogo !== ''): ?>
                                    <img src="<?= esc($optionLogo); ?>" alt="">
                                <?php else: ?>
                                    <i data-lucide="landmark"></i>
                                <?php endif; ?>
                            </span>
                            <span>
                                <strong><?= esc($optionName); ?></strong>
                                <small><?= esc($optionSubtitle); ?></small>
                            </span>
                            <span class="finance-company-option-check"><i data-lucide="check"></i></span>
                        </button>
                    <?php endforeach; ?>
                </div>
                <button class="finance-company-list-footer" type="button" id="financeViewAllCompaniesBtn">
                    <span data-i18n="ui.View All Companies">View All Companies</span>
                    <i data-lucide="chevron-right"></i>
                </button>
            </section>
        </div>

        <div class="finance-nav-wrap">
            <nav class="finance-nav" aria-label="Finance modules">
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
                <?php
                    $moduleChildren = isset($financeSidebarChildren[$moduleSlug]) && is_array($financeSidebarChildren[$moduleSlug])
                        ? $financeSidebarChildren[$moduleSlug]
                        : array();
                    $firstChild = !empty($moduleChildren) ? $moduleChildren[0] : array();
                    $parentView = isset($firstChild['view']) ? (string) $firstChild['view'] : '';
                    $parentTab = isset($firstChild['tab']) ? (string) $firstChild['tab'] : '';
                    $parentLifecycle = isset($firstChild['lifecycle']) ? (string) $firstChild['lifecycle'] : '';
                    $isGroupOpen = $moduleSlug === $initialModule;
                ?>
                <?php if (!empty($moduleChildren)): ?>
                <div class="finance-nav-group<?= $isGroupOpen ? ' is-open' : ''; ?>" data-nav-group="<?= esc($moduleSlug); ?>">
                    <button
                        class="finance-nav-link finance-nav-parent<?= $moduleSlug === $initialModule ? ' is-active' : ''; ?>"
                        type="button"
                        data-finance-route="<?= esc($moduleSlug); ?>"
                        data-finance-view="<?= esc($parentView); ?>"
                        data-finance-tab="<?= esc($parentTab); ?>"
                        data-finance-lifecycle="<?= esc($parentLifecycle); ?>"
                        data-finance-nav-parent="1"
                        title="<?= esc($moduleLabel); ?>"
                    >
                        <i data-lucide="<?= esc($moduleIcon); ?>"></i>
                        <span data-i18n="nav.<?= esc($moduleSlug); ?>"><?= esc($moduleLabel); ?></span>
                    </button>
                    <div class="finance-nav-children">
                        <?php foreach ($moduleChildren as $child): ?>
                            <?php
                                $childLabel = isset($child['label']) ? (string) $child['label'] : 'Item';
                                $childView = isset($child['view']) ? (string) $child['view'] : '';
                                $childTab = isset($child['tab']) ? (string) $child['tab'] : '';
                                $childLifecycle = isset($child['lifecycle']) ? (string) $child['lifecycle'] : '';
                            ?>
                            <button
                                class="finance-nav-link finance-nav-child"
                                type="button"
                                data-finance-route="<?= esc($moduleSlug); ?>"
                                data-finance-view="<?= esc($childView); ?>"
                                data-finance-tab="<?= esc($childTab); ?>"
                                data-finance-lifecycle="<?= esc($childLifecycle); ?>"
                                title="<?= esc($childLabel); ?>"
                            >
                                <span><?= esc($childLabel); ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php else: ?>
                <button
                    class="finance-nav-link<?= $moduleSlug === $initialModule ? ' is-active' : ''; ?>"
                    type="button"
                    data-finance-route="<?= esc($moduleSlug); ?>"
                    title="<?= esc($moduleLabel); ?>"
                >
                    <i data-lucide="<?= esc($moduleIcon); ?>"></i>
                    <span data-i18n="nav.<?= esc($moduleSlug); ?>"><?= esc($moduleLabel); ?></span>
                </button>
                <?php endif; ?>
            <?php endforeach; ?>
            </nav>
        </div>
    </aside>
    <button class="finance-sidebar-edge-toggle" type="button" id="financeSidebarCollapse" aria-label="Collapse sidebar" title="Collapse sidebar">
        <i data-lucide="chevron-left"></i>
    </button>

    <section class="finance-workspace">
        <header class="finance-topbar">
            <button class="finance-mobile-menu" type="button" id="financeMobileMenu" aria-label="Open menu">
                <i data-lucide="menu"></i>
            </button>

            <div class="finance-topbar-title">
                <strong id="financeCurrentModule" data-i18n="nav.<?= esc($initialModule); ?>">Dashboard</strong>
            </div>

            <div class="finance-context-controls" aria-label="Finance context selectors">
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
                                $branchId = is_array($branch) && isset($branch['id']) ? (string) $branch['id'] : '';
                                $branchName = is_array($branch) && isset($branch['name'])
                                    ? (string) $branch['name']
                                    : (is_array($branch) && isset($branch['branch_name']) ? (string) $branch['branch_name'] : (is_string($branch) ? $branch : 'Branch'));
                            ?>
                            <option value="<?= esc($branchId); ?>"<?= $branchId !== '' && (string) $branchId === (string) $activeBranchId ? ' selected' : ''; ?>><?= esc($branchName); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="finance-shell-tools">
                <button class="finance-top-icon-btn" type="button" id="financeThemeToggle" aria-label="Toggle light dark" title="Toggle theme">
                    <svg class="finance-top-icon-svg" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
                </button>

                <button class="finance-top-icon-btn" type="button" id="financeNotificationBtn" data-finance-notification-button aria-label="Notifications" title="Notifications">
                    <svg class="finance-top-icon-svg" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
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
                    <span>
                        <strong id="financeProfileName"><?= esc($userName); ?></strong>
                        <small id="financeProfileRole"><?= esc($userRole); ?></small>
                    </span>
                    <i data-lucide="chevron-down"></i>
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

<script src="<?= $assetBase; ?>/js/lucide.min.js?v=<?= esc($financeAssetVersion); ?>" onerror="this.onerror=null;this.src='https://unpkg.com/lucide@0.469.0';"></script>
<script src="<?= $erpDialogSrc; ?>?v=<?= esc($financeAssetVersion); ?>"></script>
<script src="<?= $assetBase; ?>/js/fincore-permissions.js?v=<?= esc($financeAssetVersion); ?>"></script>
<script src="<?= $assetBase; ?>/js/fincore-i18n.js?v=<?= esc($financeAssetVersion); ?>"></script>
<script>window.financeSubLedgerPostBase = <?= json_encode(site_url('finance/sub-ledger/post')); ?>;</script>
<script>window.financeStatutoryTaxApplyUrl = <?= json_encode(site_url('finance/tax-rules/apply')); ?>;</script>
<script src="<?= $assetBase; ?>/js/fincore-subledger-gl.js?v=<?= esc($financeAssetVersion); ?>"></script>
<script src="<?= $assetBase; ?>/js/fincore-statutory-tax.js?v=<?= esc($financeAssetVersion); ?>"></script>
<script>window.FINANCE_STANDALONE_API_BASE = <?= json_encode(site_url('api/v1/finance/standalone')); ?>;</script>
<script src="<?= $assetBase; ?>/js/fincore-standalone-api.js?v=<?= esc($financeAssetVersion); ?>"></script>
<script src="<?= $assetBase; ?>/js/global.js?v=<?= esc($financeAssetVersion); ?>"></script>
<script src="<?= $assetBase; ?>/js/fincore-kpi.js?v=<?= esc($financeAssetVersion); ?>"></script>
<script>
(function () {
    'use strict';

    function applyFinanceAppearance(settings) {
        settings = settings || {};
        var root = document.documentElement;
        var body = document.body;
        if (!root || !body) {
            return;
        }

        var pref = String(settings.appearance || settings.theme || root.getAttribute('data-theme-pref') || 'light').toLowerCase();
        var theme = pref;
        if (pref === 'system') {
            theme = (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
        } else {
            theme = pref === 'dark' ? 'dark' : 'light';
        }

        var accent = String(settings.accent_color || settings.accent || root.getAttribute('data-finance-accent') || 'slate').toLowerCase();

        root.setAttribute('data-theme', theme);
        root.setAttribute('data-ams-theme', theme);
        root.setAttribute('data-theme-pref', pref === 'system' ? 'system' : theme);
        root.setAttribute('data-finance-accent', accent);
        root.setAttribute('data-density', String(settings.ui_density || settings.density || root.getAttribute('data-density') || 'comfortable').toLowerCase());
        root.setAttribute('data-radius', String(settings.ui_radius || settings.radius || root.getAttribute('data-radius') || 'soft').toLowerCase());
        root.setAttribute('data-motion', String(settings.ui_motion || settings.motion || root.getAttribute('data-motion') || 'full').toLowerCase());
        root.setAttribute('data-header', String(settings.ui_header || settings.header || root.getAttribute('data-header') || 'solid').toLowerCase());
        root.setAttribute('data-contrast', String(settings.ui_contrast || settings.contrast || root.getAttribute('data-contrast') || 'standard').toLowerCase());

        if (theme === 'dark') {
            body.classList.add('finance-dark-mode');
        } else {
            body.classList.remove('finance-dark-mode');
        }
    }

    var previousApplySettings = window.financeShellApplySettings;
    var previousApplyTheme = window.financeShellApplyTheme;

    window.financeShellApplySettings = function (settings, options) {
        applyFinanceAppearance(settings || {});
        if (typeof previousApplySettings === 'function') {
            return previousApplySettings(settings, options);
        }
        return settings;
    };

    window.financeShellApplyTheme = function (theme, options) {
        applyFinanceAppearance({
            appearance: theme,
            accent_color: document.documentElement.getAttribute('data-finance-accent'),
            ui_density: document.documentElement.getAttribute('data-density'),
            ui_radius: document.documentElement.getAttribute('data-radius'),
            ui_motion: document.documentElement.getAttribute('data-motion'),
            ui_header: document.documentElement.getAttribute('data-header'),
            ui_contrast: document.documentElement.getAttribute('data-contrast')
        });
        if (typeof previousApplyTheme === 'function') {
            return previousApplyTheme(theme, options);
        }
        return theme;
    };

    applyFinanceAppearance(window.__FINANCE_INITIAL_SETTINGS__ || {});
})();
</script>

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
        var switcher = qs('#financeCompanySwitchPanel');
        var arrow = qs('#financeCompanySwitchBtn');
        if (details && exceptId !== 'financeCompanyDetailsPanel') {
            details.classList.remove('is-open');
        }
        if (switcher && exceptId !== 'financeCompanySwitchPanel') {
            switcher.classList.remove('is-open');
        }
        if (arrow && exceptId !== 'financeCompanySwitchPanel') {
            arrow.classList.remove('is-open');
        }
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

    function canonicalFiscalYearParam(label) {
        var raw = String(label || '').trim();
        if (!raw || raw.toLowerCase() === 'all') {
            return '';
        }
        var cleaned = raw.replace(/[–—]/g, '-').replace(/^FY\s+/i, '').replace(/\s+/g, '');
        var shortMatch = cleaned.match(/^(\d{4})-(\d{2})$/);
        if (shortMatch) {
            var startYear = parseInt(shortMatch[1], 10);
            return startYear + '-' + (startYear + 1);
        }
        var fullMatch = cleaned.match(/^(\d{4})-(\d{4})$/);
        if (fullMatch) {
            return fullMatch[1] + '-' + fullMatch[2];
        }
        return raw;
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
            var url = new URL(rawUrl, window.location.href);
            var path = url.pathname || '';

            if (path.indexOf('/finance/') === -1) {
                return rawUrl;
            }

            if (url.protocol === 'http:' || url.protocol === 'https:') {
                url.protocol = window.location.protocol;
                url.host = window.location.host;
            }

            if (path.indexOf('/finance/main') !== -1
                || path.indexOf('/finance/settings') !== -1
                || path.indexOf('/finance/shell') !== -1) {
                return url.toString();
            }

            url.searchParams.set('company_id', String(financeShellContext.company && financeShellContext.company.id ? financeShellContext.company.id : 1));
            if (!url.searchParams.has('branch_id')) {
                url.searchParams.set('branch_id', currentBranchId());
            }
            var fyValue = canonicalFiscalYearParam(currentFiscalYear());
            if (fyValue && fyValue.indexOf(' ') === -1) {
                url.searchParams.set('fiscal_year', fyValue);
            }

            try {
                var current = new URL(window.location.href);
                // Bridge auth for Finance AJAX/API calls (rows, save, receipts, etc.).
                // Page fragments already need it; API endpoints also need it when session
                // bridge is URL-based (efactor.tech user_id/appuser), otherwise 403 flood.
                var needsAuthBridge = path.indexOf('/finance/') !== -1
                    && path.indexOf('/finance/main') === -1
                    && path.indexOf('/finance/logout') === -1;
                if (needsAuthBridge) {
                    var bridgeKeys = ['user_id', 'appuser', 'email'];
                    var shellUser = financeShellContext && financeShellContext.user ? financeShellContext.user : {};
                    var fallbackAuth = {
                        user_id: shellUser.external_user_id || shellUser.id || '',
                        appuser: shellUser.email || shellUser.name || '',
                        email: shellUser.email || ''
                    };
                    var b;
                    for (b = 0; b < bridgeKeys.length; b += 1) {
                        var bridgeVal = current.searchParams.get(bridgeKeys[b]) || fallbackAuth[bridgeKeys[b]];
                        if (bridgeVal && !url.searchParams.get(bridgeKeys[b])) {
                            url.searchParams.set(bridgeKeys[b], String(bridgeVal));
                        }
                    }
                    // Prefer email-shaped appuser over display name when both available.
                    var emailVal = url.searchParams.get('email') || fallbackAuth.email || '';
                    var appuserVal = url.searchParams.get('appuser') || '';
                    if (emailVal && emailVal.indexOf('@') !== -1 && appuserVal && appuserVal.indexOf('@') === -1) {
                        url.searchParams.set('appuser', emailVal);
                    }
                }
            } catch (bridgeErr) {}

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
            if (canonicalFiscalYearParam(currentFiscalYear())) {
                current.searchParams.set('fiscal_year', canonicalFiscalYearParam(currentFiscalYear()));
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
            if (canonicalFiscalYearParam(currentFiscalYear())) {
                current.searchParams.set('fiscal_year', canonicalFiscalYearParam(currentFiscalYear()));
            }
            current.searchParams.set('module', currentActiveModule());
            window.location.href = current.toString();
        } catch (e) {
            reloadCurrentFinancePage();
        }
    }

    function applyCompanyFromButton(button, shouldReload) {
        if (!button) {
            return;
        }

        var company = {
            id: parseInt(button.getAttribute('data-company-id') || '1', 10),
            name: button.getAttribute('data-company-name') || 'Company',
            subtitle: button.getAttribute('data-company-subtitle') || 'Finance & Accounting',
            brand: button.getAttribute('data-company-brand') || '',
            email: button.getAttribute('data-company-email') || '',
            phone: button.getAttribute('data-company-phone') || '',
            website: button.getAttribute('data-company-website') || '',
            address: button.getAttribute('data-company-address') || '',
            tax_id: button.getAttribute('data-company-tax') || '',
            logo: button.getAttribute('data-company-logo') || ''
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

        qsa('.finance-company-option').forEach(function (item) {
            item.classList.toggle('is-active', item === button);
        });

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

    function initCompanyMenus() {
        var logoBtn = qs('#financeCompanyLogoBtn');
        var arrowBtn = qs('#financeCompanySwitchBtn');
        var detailsPanel = qs('#financeCompanyDetailsPanel');
        var switchPanel = qs('#financeCompanySwitchPanel');
        var detailsSwitchBtn = qs('#financeCompanyDetailsSwitchBtn');

        if (logoBtn && detailsPanel) {
            logoBtn.addEventListener('click', function (event) {
                event.stopPropagation();
                var isOpen = detailsPanel.classList.contains('is-open');
                closeCompanyPanels(isOpen ? null : 'financeCompanyDetailsPanel');
                closeUserMenu();
                detailsPanel.classList.toggle('is-open', !isOpen);
            });
        }

        if (arrowBtn && switchPanel) {
            arrowBtn.addEventListener('click', function (event) {
                event.stopPropagation();
                var isOpen = switchPanel.classList.contains('is-open');
                closeCompanyPanels(isOpen ? null : 'financeCompanySwitchPanel');
                closeUserMenu();
                arrowBtn.classList.toggle('is-open', !isOpen);
                switchPanel.classList.toggle('is-open', !isOpen);
            });
        }

        if (detailsSwitchBtn && switchPanel && arrowBtn) {
            detailsSwitchBtn.addEventListener('click', function (event) {
                event.stopPropagation();
                closeCompanyPanels('financeCompanySwitchPanel');
                switchPanel.classList.add('is-open');
                arrowBtn.classList.add('is-open');
            });
        }

        qsa('.finance-company-option').forEach(function (button) {
            button.addEventListener('click', function (event) {
                event.stopPropagation();
                applyCompanyFromButton(button, true);
                closeCompanyPanels(null);
            });
        });

        // Trust server/URL company. Do not let a browser-wide localStorage value
        // (e.g. BluePeak from another login) overwrite Acme for this user.
        var serverCompanyId = String(
            (financeShellContext.company && financeShellContext.company.id)
                ? financeShellContext.company.id
                : 1
        );
        var urlCompanyId = null;
        try {
            urlCompanyId = new URLSearchParams(window.location.search).get('company_id');
        } catch (e) {}

        var preferredId = (urlCompanyId && String(urlCompanyId) !== '0')
            ? String(urlCompanyId)
            : serverCompanyId;
        var preferredBtn = qs('.finance-company-option[data-company-id="' + preferredId.replace(/"/g, '') + '"]');
        if (!preferredBtn) {
            preferredBtn = qs('.finance-company-option[data-company-id="' + serverCompanyId.replace(/"/g, '') + '"]');
            preferredId = serverCompanyId;
        }
        if (preferredBtn) {
            applyCompanyFromButton(preferredBtn, false);
        }
        try {
            window.localStorage.setItem('finance_active_company_id', preferredId);
            var userKey = String(
                (financeShellContext.user && (financeShellContext.user.external_user_id || financeShellContext.user.id))
                    ? (financeShellContext.user.external_user_id || financeShellContext.user.id)
                    : 'guest'
            );
            window.localStorage.setItem('finance_active_company_id_' + userKey, preferredId);
        } catch (e) {}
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

    document.addEventListener('click', function (event) {
        var btn = event.target && event.target.closest ? event.target.closest('#financeSidebarCollapse') : null;
        if (!btn) {
            return;
        }
        event.preventDefault();
        event.stopImmediatePropagation();
        document.body.classList.toggle('finance-sidebar-collapsed');
        try {
            window.localStorage.setItem('erp_sidebar_collapsed', document.body.classList.contains('finance-sidebar-collapsed') ? '1' : '0');
        } catch (e) {}
        var collapsed = document.body.classList.contains('finance-sidebar-collapsed');
        btn.setAttribute('aria-label', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
        btn.setAttribute('title', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
        btn.innerHTML = collapsed
            ? '<i data-lucide="chevron-right"></i>'
            : '<i data-lucide="chevron-left"></i>';
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    }, true);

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

    installFinanceContextFetchPatch();

    document.addEventListener('DOMContentLoaded', function () {
        initCompanyMenus();
        initUserMenu();
        initContextSelectors();
        updateEndpointContext();
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    });
})();
</script>

<script>
(function () {
    'use strict';
    if (window.FinERP && typeof window.FinERP.loadPage === 'function') {
        return;
    }
    window.addEventListener('load', function () {
        if (window.FinERP && typeof window.FinERP.loadPage === 'function') {
            return;
        }
        var main = document.getElementById('financeMainContent');
        if (!main || String(main.innerHTML || '').trim() !== '') {
            return;
        }
        var endpoint = (document.body.getAttribute('data-finance-page-endpoint') || '/index.php/finance/page').replace(/\/+$/, '');
        var slug = document.body.getAttribute('data-initial-module') || 'dashboard';
        var url = endpoint + '/' + encodeURIComponent(slug);
        try {
            var parsed = new URL(url, window.location.href);
            parsed.protocol = window.location.protocol;
            parsed.host = window.location.host;
            var current = new URL(window.location.href);
            var keys = ['user_id', 'appuser', 'company_id', 'branch_id'];
            var i;
            for (i = 0; i < keys.length; i += 1) {
                var value = current.searchParams.get(keys[i]);
                if (value && !parsed.searchParams.get(keys[i])) {
                    parsed.searchParams.set(keys[i], value);
                }
            }
            url = parsed.toString();
        } catch (error) {}
        fetch(url, {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (response) {
            return response.text();
        }).then(function (html) {
            if (main && !String(main.innerHTML || '').trim() && html) {
                main.innerHTML = html;
            }
        }).catch(function () {});
    });
})();
</script>

</body>
</html>