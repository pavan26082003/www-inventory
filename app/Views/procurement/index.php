<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Procurement Management System</title>

    <script>
        (function() {
            var t = localStorage.getItem('procurement_theme') || 'light';
            document.documentElement.setAttribute('data-proc-theme', t === 'dark' ? 'dark' : 'light');
        })();
    </script>

    <link rel="stylesheet" href="<?= base_url('ProcurementAssets/css/procurement.css'); ?>?v=<?= time(); ?>">

    <style>
        .proc-brand-shell {
            display: flex;
            align-items: center;
            gap: 11px;
            width: 100%;
            min-width: 0;
        }

        .proc-brand-logo {
            width: 40px;
            height: 40px;
            flex: 0 0 40px;
            border-radius: 12px;
            border: 1px solid var(--line);
            background:
                radial-gradient(circle at top left, color-mix(in srgb, var(--brand) 18%, transparent), transparent 45%),
                color-mix(in srgb, var(--card) 94%, var(--bg));
            color: var(--text);
            display: grid;
            place-items: center;
            overflow: hidden;
            box-shadow: 0 8px 20px rgba(15, 23, 42, .08);
            font-size: 12px;
            font-weight: 950;
            letter-spacing: -.02em;
            text-transform: uppercase;
        }

        .proc-brand-logo img {
            width: 100%;
            height: 100%;
            display: block;
            object-fit: cover;
        }

        .proc-brand-logo.is-empty {
            background:
                linear-gradient(135deg, color-mix(in srgb, var(--brand) 16%, var(--card)), color-mix(in srgb, var(--card) 92%, var(--bg)));
        }

        .proc-brand-meta {
            min-width: 0;
            display: grid;
            gap: 2px;
        }

        .proc-brand-meta strong {
            display: block;
            max-width: 172px;
            color: var(--text);
            font-size: 14px;
            line-height: 1.15;
            font-weight: 850;
            letter-spacing: -.025em;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .proc-brand-meta span {
            display: block;
            max-width: 172px;
            color: var(--muted);
            font-size: 11px;
            line-height: 1.25;
            font-weight: 650;
            letter-spacing: .02em;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

       

     

        .proc-notification-btn {
            position: relative;
            width: 38px;
            height: 38px;
            border-radius: 13px;
            border: 1px solid var(--line);
            background: var(--card);
            color: var(--text);
            display: inline-grid;
            place-items: center;
            cursor: pointer;
            transition: .15s ease;
        }

        .proc-notification-btn:hover {
            border-color: color-mix(in srgb, var(--brand) 28%, var(--line));
            background: color-mix(in srgb, var(--brand) 7%, var(--card));
            color: var(--brand);
        }

        .proc-notification-btn svg {
            width: 18px;
            height: 18px;
            fill: none;
            stroke: currentColor;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .proc-notification-dot {
            display: none;
        }

        .proc-notification-wrap {
            position: relative;
        }

        .proc-notification-badge {
            position: absolute;
            top: -4px;
            right: -4px;
            min-width: 18px;
            height: 18px;
            padding: 0 5px;
            border-radius: 999px;
            background: #ef4444;
            color: #fff;
            font-size: 10px;
            font-weight: 700;
            line-height: 18px;
            text-align: center;
            border: 2px solid var(--card);
            display: none;
        }

        .proc-notification-badge.show {
            display: inline-block;
        }

        .proc-notification-dropdown {
            position: absolute;
            top: calc(100% + 8px);
            right: 0;
            width: min(360px, calc(100vw - 24px));
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 16px;
            box-shadow: var(--shadow, 0 18px 40px rgba(15, 23, 42, 0.14));
            z-index: 120;
            display: none;
            overflow: hidden;
        }

        .proc-notification-dropdown.open {
            display: block;
        }

        .proc-notification-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 14px 16px 10px;
            border-bottom: 1px solid var(--line);
        }

        .proc-notification-head strong {
            font-size: 14px;
        }

        .proc-notification-head button {
            border: 0;
            background: transparent;
            color: var(--brand);
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }

        .proc-notification-list {
            max-height: 320px;
            overflow: auto;
            scrollbar-width: thin;
            scrollbar-color: color-mix(in srgb, var(--text) 28%, transparent) color-mix(in srgb, var(--card) 88%, var(--bg));
            scrollbar-gutter: stable;
        }

        .proc-notification-list::-webkit-scrollbar {
            width: 8px;
        }

        .proc-notification-list::-webkit-scrollbar-track {
            background: color-mix(in srgb, var(--card) 88%, var(--bg));
            border-radius: 999px;
        }

        .proc-notification-list::-webkit-scrollbar-thumb {
            background: color-mix(in srgb, var(--text) 24%, transparent);
            border-radius: 999px;
            border: 2px solid color-mix(in srgb, var(--card) 88%, var(--bg));
        }

        .proc-notification-list::-webkit-scrollbar-thumb:hover {
            background: color-mix(in srgb, var(--text) 36%, transparent);
        }

        .proc-notification-item {
            display: block;
            width: 100%;
            text-align: left;
            border: 0;
            background: transparent;
            padding: 12px 16px;
            border-bottom: 1px solid color-mix(in srgb, var(--line) 70%, transparent);
            cursor: pointer;
        }

        .proc-notification-item:hover {
            background: color-mix(in srgb, var(--brand) 6%, var(--card));
        }

        .proc-notification-item.unread strong {
            color: var(--text);
        }

        .proc-notification-item strong {
            display: block;
            font-size: 13px;
            margin-bottom: 4px;
            color: color-mix(in srgb, var(--text) 82%, transparent);
        }

        .proc-notification-item span {
            display: block;
            font-size: 12px;
            line-height: 1.45;
            color: color-mix(in srgb, var(--text) 68%, transparent);
        }

        .proc-notification-item small {
            display: block;
            margin-top: 6px;
            font-size: 11px;
            color: color-mix(in srgb, var(--text) 48%, transparent);
        }

        .proc-notification-empty {
            padding: 28px 16px;
            text-align: center;
            font-size: 13px;
            color: color-mix(in srgb, var(--text) 58%, transparent);
        }

        .proc-notification-footer {
            padding: 10px 16px 12px;
            border-top: 1px solid var(--line);
            text-align: center;
        }

        .proc-notification-footer button {
            border: 0;
            background: transparent;
            color: var(--brand);
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }

        .proc-company-context {
            display: none !important;
        }

        @media (max-width: 900px) {
            .proc-topbar-brand {
                max-width: calc(100vw - 180px);
                padding-right: 8px;
            }

            .proc-topbar-brand .proc-brand-meta strong {
                max-width: 180px;
            }

            .proc-topbar-brand .proc-brand-meta span {
                max-width: 180px;
            }
        }

        @media (max-width: 640px) {
            .proc-topbar-brand .proc-brand-meta {
                display: none;
            }

            .proc-topbar-brand {
                padding: 6px;
            }
        }
    </style>
</head>

<body>
    <?php
    require_once __DIR__ . '/pages/_helpers.php';

    if (!function_exists('proc_nav_active')) {
        function proc_nav_active($activePage, $page)
        {
            return $activePage === $page ? ' active' : '';
        }
    }

    if (!function_exists('proc_config_value')) {
        function proc_config_value($array, $keys, $default = '')
        {
            if (!is_array($array)) {
                return $default;
            }

            foreach ($keys as $key) {
                if (isset($array[$key]) && trim((string)$array[$key]) !== '') {
                    return trim((string)$array[$key]);
                }
            }

            return $default;
        }
    }

    if (!function_exists('proc_normalize_logo_url')) {
        function proc_normalize_logo_url($value)
        {
            $value = trim((string)$value);

            if ($value === '') {
                return '';
            }

            if (preg_match('/^(https?:)?\/\//i', $value) || strpos($value, 'data:image/') === 0 || strpos($value, 'blob:') === 0) {
                return $value;
            }

            return base_url(ltrim($value, '/'));
        }
    }

    if (!function_exists('proc_company_initials')) {
        function proc_company_initials($name)
        {
            $name = trim((string)$name);

            if ($name === '') {
                return 'PR';
            }

            $name = preg_replace('/[^A-Za-z0-9\s]/', ' ', $name);
            $parts = preg_split('/\s+/', trim($name));
            $initials = '';

            foreach ($parts as $part) {
                if ($part !== '') {
                    $initials .= strtoupper(substr($part, 0, 1));
                }

                if (strlen($initials) >= 2) {
                    break;
                }
            }

            if ($initials === '') {
                $initials = strtoupper(substr($name, 0, 2));
            }

            return substr($initials, 0, 2);
        }
    }

    $activePage = isset($active_page) ? (string)$active_page : 'dashboard';

    $loggedEmail = 'procurement.user@company.com';
    $loggedName  = 'Procurement User';
    $loggedRole  = 'Procurement';

    if (isset($procurement_user) && is_array($procurement_user)) {
        $loggedEmail = !empty($procurement_user['email']) ? $procurement_user['email'] : $loggedEmail;
        $loggedName  = !empty($procurement_user['full_name']) ? $procurement_user['full_name'] : $loggedEmail;
        $loggedRole  = !empty($procurement_user['access_level']) ? ucwords(str_replace('_', ' ', $procurement_user['access_level'])) : $loggedRole;
    }

    $brandId = 0;
    if (isset($procurement_user) && is_array($procurement_user) && isset($procurement_user['brand_id']) && (int)$procurement_user['brand_id'] > 0) {
        $brandId = (int)$procurement_user['brand_id'];
    } elseif (isset($company_settings) && is_array($company_settings) && isset($company_settings['brand_id']) && (int)$company_settings['brand_id'] > 0) {
        $brandId = (int)$company_settings['brand_id'];
    }

    $companySettings = isset($company_settings) && is_array($company_settings) ? $company_settings : array();

    if (empty($companySettings)) {
        try {
            $settingsModel = new \App\Models\ProcurementSettingsModel();
            $companySettings = $settingsModel->settings($brandId);
        } catch (\Throwable $e) {
            $companySettings = array();
        }
    }

    $companyName = proc_config_value(
        $companySettings,
        array('company_name', 'legal_name', 'procurement_email_from_name', 'sender_company_name'),
        'Procurement'
    );

    $companyLegalName = proc_config_value(
        $companySettings,
        array('legal_name', 'company_name'),
        $companyName
    );

    $companyLogoRaw = proc_config_value(
        $companySettings,
        array('company_logo_url', 'logo_url', 'company_logo', 'logo_path', 'brand_logo', 'brand_logo_url'),
        ''
    );

    $companyLogoUrl = proc_normalize_logo_url($companyLogoRaw);
    $companyInitials = proc_company_initials($companyName);

    $avatarSource = $loggedName !== '' ? $loggedName : $loggedEmail;
    $avatarLetter = strtoupper(substr($avatarSource, 0, 1));


    $notificationActive = true;
    if (isset($companySettings['notification_app_enabled'])) {
        $notificationActive = (int)$companySettings['notification_app_enabled'] === 1;
    }

    $companyContext = array(
        'brand_id' => $brandId,
        'company_name' => $companyName,
        'legal_name' => $companyLegalName,
        'logo_url' => $companyLogoUrl,
        'module' => 'procurement'
    );

    $authQuery = array();
    if (isset($main_user) && is_array($main_user)) {
        if (!empty($main_user['id'])) {
            $authQuery['user_id'] = (int) $main_user['id'];
        }
        if (!empty($main_user['email'])) {
            $authQuery['appuser'] = (string) $main_user['email'];
        }
    }
    if ($brandId > 0) {
        $authQuery['brand_id'] = $brandId;
    }

    $initialPage = $activePage;
    $hasInventory = !empty($has_inventory);
    $hasFinance = !empty($has_finance);

    // Prefer explicit subscription matrix (harder to accidentally look "connected").
    $moduleSubscriptions = isset($module_subscriptions) && is_array($module_subscriptions) ? $module_subscriptions : array();
    if (!empty($moduleSubscriptions)) {
        $invSub = isset($moduleSubscriptions['INVENTORY']) && is_array($moduleSubscriptions['INVENTORY']) ? $moduleSubscriptions['INVENTORY'] : array();
        $finSub = isset($moduleSubscriptions['FINANCE']) && is_array($moduleSubscriptions['FINANCE']) ? $moduleSubscriptions['FINANCE'] : array();
        $invMode = strtolower((string) ($invSub['integration_mode'] ?? 'manual'));
        $finMode = strtolower((string) ($finSub['integration_mode'] ?? 'manual'));
        $hasInventory = !empty($invSub['subscribed']) && in_array($invMode, array('internal_erp', 'external_api'), true);
        $hasFinance = !empty($finSub['subscribed']) && in_array($finMode, array('internal_erp', 'external_api'), true);
    } elseif (isset($integration_capabilities) && is_array($integration_capabilities)) {
        if (isset($integration_capabilities['inventory']['use_erp_bridge'])) {
            $hasInventory = !empty($integration_capabilities['inventory']['use_erp_bridge']);
        }
        if (isset($integration_capabilities['finance']['use_erp_bridge'])) {
            $hasFinance = !empty($integration_capabilities['finance']['use_erp_bridge']);
        }
    }

    $workspaceModeLabel = 'Procurement only';
    if ($hasInventory && $hasFinance) {
        $workspaceModeLabel = 'Proc + Inventory + Finance';
    } elseif ($hasInventory) {
        $workspaceModeLabel = 'Proc + Inventory';
    } elseif ($hasFinance) {
        $workspaceModeLabel = 'Proc + Finance';
    }

    if ($initialPage === '' || !in_array($initialPage, array(
        'dashboard', 'incoming-requests', 'sourcing', 'vendors', 'rfq', 'quotations',
        'finance-handoff', 'purchase-orders', 'prn-disputes', 'advance-payments',
        'goods-received', 'grn-register', 'vendor-invoices',
        'return-requests', 'prn-queue', 'purchase-returns', 'settings'
    ), true)) {
        $initialPage = 'dashboard';
    }
    // Legacy purchase-returns bookmarks open Return Requests.
    if ($initialPage === 'purchase-returns') {
        $initialPage = 'return-requests';
    }
    // Return pages stay available for all Procurement brands (workflow adapts by caps).
    if (!$hasFinance && $initialPage === 'finance-handoff') {
        $initialPage = 'quotations';
    }
    // Local GRN only when Inventory is not connected (Pro+Fin / Proc-only).
    if ($hasInventory && in_array($initialPage, array('goods-received', 'grn-register'), true)) {
        $initialPage = 'purchase-orders';
    }
    ?>

    <div class="proc-company-context"
         data-brand-id="<?= proc_safe($brandId); ?>"
         data-company-name="<?= proc_safe($companyName); ?>"
         data-logo-url="<?= proc_safe($companyLogoUrl); ?>"></div>

    <div class="proc-app">
        <div class="proc-mobile-overlay" id="procMobileOverlay"></div>

        <aside class="proc-sidebar" id="procSidebar">
            <div class="proc-sidebar-head">
                <div class="proc-brand-shell" aria-label="Company branding">
                    <div class="proc-brand-logo<?= $companyLogoUrl === '' ? ' is-empty' : ''; ?>">
                        <?php if ($companyLogoUrl !== ''): ?>
                            <img src="<?= proc_safe($companyLogoUrl); ?>" alt="<?= proc_safe($companyName); ?> logo">
                        <?php else: ?>
                            <?= proc_safe($companyInitials); ?>
                        <?php endif; ?>
                    </div>
                    <div class="proc-brand-meta">
                        <strong title="<?= proc_safe($companyName); ?>"><?= proc_safe($companyName); ?></strong>
                        <span>Procurement</span>
                    </div>
                </div>
            </div>

            <nav class="proc-sidebar-scroll">

                <div class="proc-nav-section">
                    <button
                        class="proc-nav-item<?= proc_nav_active($activePage, 'dashboard'); ?>"
                        data-page="dashboard"
                        data-title="Dashboard"
                        data-subtitle="Procurement command center"
                        type="button">
                        <span>⌂</span>
                        <b>Dashboard</b>
                    </button>
                </div>

                <div class="proc-nav-section">
                    <em>Intake</em>

                    <?php if ($hasInventory): ?>
                    <button
                        class="proc-nav-item<?= proc_nav_active($activePage, 'incoming-requests'); ?>"
                        data-page="incoming-requests"
                        data-title="Incoming Inventory Requests"
                        data-subtitle="Review approved inventory demand before sourcing"
                        type="button">
                        <span>◫</span>
                        <b>Incoming Requests</b>
                    </button>
                    <?php else: ?>
                    <button
                        class="proc-nav-item<?= proc_nav_active($activePage, 'incoming-requests'); ?>"
                        data-page="incoming-requests"
                        data-title="Create Purchase Request"
                        data-subtitle="Create and manage purchase requests inside Procurement"
                        type="button">
                        <span>＋</span>
                        <b>Create Request</b>
                    </button>
                    <?php endif; ?>

                    <button
                        class="proc-nav-item<?= proc_nav_active($activePage, 'sourcing'); ?>"
                        data-page="sourcing"
                        data-title="Sourcing Workspace"
                        data-subtitle="Accepted requests and sourcing stage tracking"
                        type="button">
                        <span>◎</span>
                        <b>Sourcing Workspace</b>
                    </button>
                </div>

                <div class="proc-nav-section">
                    <em>Sourcing</em>

                    <button
                        class="proc-nav-item<?= proc_nav_active($activePage, 'rfq'); ?>"
                        data-page="rfq"
                        data-title="RFQ Dispatch"
                        data-subtitle="Generate and send secure quotation portal links"
                        type="button">
                        <span>✉</span>
                        <b>RFQ</b>
                    </button>

                    <button
                        class="proc-nav-item<?= proc_nav_active($activePage, 'quotations'); ?>"
                        data-page="quotations"
                        data-title="Quotations"
                        data-subtitle="Compare and award quotation submissions"
                        type="button">
                        <span>≋</span>
                        <b>Quotations</b>
                    </button>
                </div>

                <div class="proc-nav-section">
                    <em>Vendor Management</em>

                    <button
                        class="proc-nav-item<?= proc_nav_active($activePage, 'vendors'); ?>"
                        data-page="vendors"
                        data-title="Manage Vendors"
                        data-subtitle="Add, edit, view and deactivate vendors"
                        type="button">
                        <span>★</span>
                        <b>Manage Vendors</b>
                    </button>

                    <button
                        class="proc-nav-item<?= proc_nav_active($activePage, 'vendor-activities'); ?>"
                        data-page="vendor-activities"
                        data-title="Vendor Activities"
                        data-subtitle="Recent vendor activity · POs · invoices · returns · documents"
                        type="button">
                        <span>◈</span>
                        <b>Vendor Activities</b>
                    </button>
                </div>

                <div class="proc-nav-section">
                    <em><?= $hasFinance ? 'Approval & PO' : 'Purchase Orders'; ?></em>

                    <?php if ($hasFinance): ?>
                    <button
                        class="proc-nav-item<?= proc_nav_active($activePage, 'finance-handoff'); ?>"
                        data-page="finance-handoff"
                        data-title="Finance Handoff"
                        data-subtitle="Forward selected quotation for finance approval"
                        type="button">
                        <span>⇥</span>
                        <b>Finance Handoff</b>
                    </button>
                    <?php endif; ?>

                    <button
                        class="proc-nav-item<?= proc_nav_active($activePage, 'purchase-orders'); ?>"
                        data-page="purchase-orders"
                        data-title="Purchase Orders"
                        data-subtitle="<?= $hasFinance ? 'Create and send approved purchase orders' : 'Create and manage purchase orders in Procurement'; ?>"
                        type="button">
                        <span>▤</span>
                        <b>Purchase Orders</b>
                    </button>

                    <button
                        class="proc-nav-item<?= proc_nav_active($activePage, 'advance-payments'); ?>"
                        data-page="advance-payments"
                        data-title="Advance Payments"
                        data-subtitle="Proforma, payment proof, voucher, final invoice adjustment"
                        type="button">
                        <span>₹</span>
                        <b>Advance Payments</b>
                    </button>

                    <button
                        class="proc-nav-item<?= proc_nav_active($activePage, 'vendor-invoices'); ?>"
                        data-page="vendor-invoices"
                        data-title="Vendor Invoices"
                        data-subtitle="<?= $hasFinance ? 'Collect vendor invoices and route payment to Finance' : 'Collect and store vendor invoices in Procurement'; ?>"
                        type="button">
                        <span>▣</span>
                        <b>Vendor Invoices</b>
                    </button>
                </div>

                <?php if (!$hasInventory): ?>
                <div class="proc-nav-section">
                    <em>Goods Received</em>

                    <button
                        class="proc-nav-item<?= proc_nav_active($activePage, 'goods-received'); ?>"
                        data-page="goods-received"
                        data-title="Goods Received · GRN"
                        data-subtitle="Create internal GRN when goods arrive"
                        type="button">
                        <span>⬇</span>
                        <b>GRN</b>
                    </button>

                    <button
                        class="proc-nav-item<?= proc_nav_active($activePage, 'grn-register'); ?>"
                        data-page="grn-register"
                        data-title="Goods Received · GRN Register"
                        data-subtitle="All stored GRNs (no Inventory)"
                        type="button">
                        <span>☰</span>
                        <b>GRN Register</b>
                    </button>
                </div>
                <?php endif; ?>

                <div class="proc-nav-section">
                    <em>Returns & Replacement</em>

                    <button
                        class="proc-nav-item<?= proc_nav_active($activePage, 'return-requests'); ?>"
                        data-page="return-requests"
                        data-title="Return Requests"
                        data-subtitle="<?= $hasInventory ? 'Review Inventory requests and Accept' : 'Create and accept return requests'; ?>"
                        type="button">
                        <span>↩</span>
                        <b>Return Requests</b>
                    </button>

                    <button
                        class="proc-nav-item<?= proc_nav_active($activePage, 'prn-queue'); ?>"
                        data-page="prn-queue"
                        data-title="PRN Queue"
                        data-subtitle="<?= $hasInventory && $hasFinance
                            ? 'Generated PRNs · vendor · Inventory · Finance'
                            : (!$hasInventory && !$hasFinance
                                ? 'Generated PRNs · vendor · local store'
                                : (!$hasInventory
                                    ? 'Generated PRNs · vendor · Finance · local store'
                                    : 'Generated PRNs · vendor · Inventory · local settle')); ?>"
                        type="button">
                        <span>⎘</span>
                        <b>PRN Queue</b>
                    </button>

                    <button
                        class="proc-nav-item<?= proc_nav_active($activePage, 'prn-disputes'); ?>"
                        data-page="prn-disputes"
                        data-title="PRN Disputes"
                        data-subtitle="Vendor rejections, clarification, dispute, classification"
                        type="button">
                        <span>⚠</span>
                        <b>PRN Disputes</b>
                    </button>
                </div>

                <div class="proc-nav-section">
                    <em>Configuration</em>

                    <button
                        class="proc-nav-item<?= proc_nav_active($activePage, 'settings'); ?>"
                        data-page="settings"
                        data-title="Procurement Settings"
                        data-subtitle="Company identity, RFQ email links and module connections"
                        type="button">
                        <span>⚙</span>
                        <b>Settings</b>
                    </button>
                </div>

            </nav>
        </aside>

        <main class="proc-main">
            <header class="proc-topbar" aria-label="Procurement top navigation">
                <button class="proc-menu-btn" type="button" id="procMenuBtn" aria-label="Open navigation">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>

                <div class="proc-topbar-fill"></div>

                <button class="proc-theme-btn" type="button" id="procThemeToggleBtn" title="Switch theme" aria-label="Switch theme">
                    <span class="proc-theme-glyph proc-theme-glyph-moon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" focusable="false">
                            <path d="M21 14.2A7.8 7.8 0 0 1 9.8 3 8.6 8.6 0 1 0 21 14.2Z"></path>
                        </svg>
                    </span>
                    <span class="proc-theme-glyph proc-theme-glyph-sun" aria-hidden="true">
                        <svg viewBox="0 0 24 24" focusable="false">
                            <circle cx="12" cy="12" r="4"></circle>
                            <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"></path>
                        </svg>
                    </span>
                    <i class="fa fa-moon" id="themeIcon" aria-hidden="true"></i>
                    <span id="themeText" class="proc-sr-only">Dark</span>
                </button>


                <div class="proc-notification-wrap" id="procNotificationWrap">
                    <button class="proc-notification-btn" type="button" id="procNotificationBtn" aria-label="Notifications" title="Notifications" aria-expanded="false" aria-haspopup="true">
                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"></path>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                        </svg>
                        <span class="proc-notification-badge" id="procNotificationBadge" aria-hidden="true">0</span>
                    </button>

                    <div class="proc-notification-dropdown" id="procNotificationDropdown" role="menu" aria-label="Recent notifications">
                        <div class="proc-notification-head">
                            <strong>Notifications</strong>
                            <button type="button" id="procNotificationMarkAll" data-proc-mark-all-notifications>Mark all read</button>
                        </div>
                        <div class="proc-notification-list" id="procNotificationList">
                            <div class="proc-notification-empty">Loading updates...</div>
                        </div>
                        <div class="proc-notification-footer">
                            <button type="button" data-proc-open-notification-settings>Notification settings</button>
                        </div>
                    </div>
                </div>

                <div class="proc-profile-wrap">
                    <button class="proc-profile-avatar-btn" type="button" id="procProfileBtn" aria-label="Open profile menu">
                        <?= proc_safe($avatarLetter); ?>
                    </button>

                    <div class="proc-profile-popover" id="procProfilePopover">
                        <strong><?= proc_safe($loggedName); ?></strong>
                        <span><?= proc_safe($loggedRole); ?></span>
                        <small><?= proc_safe($loggedEmail); ?></small>
                    </div>
                </div>
            </header>

            <section class="proc-content" id="procurementPageContent">
                <?= view('procurement/pages/' . $initialPage, get_defined_vars()); ?>
            </section>
        </main>
    </div>

    <script>
        window.PROCUREMENT_ADMIN_URL = "<?= site_url('procurement/admin'); ?>";
        window.PROCUREMENT_PAGE_URL = "<?= site_url('procurement/admin/page'); ?>";
        window.PROCUREMENT_BASE = "<?= rtrim(site_url('procurement'), '/'); ?>";
        window.PROCUREMENT_AUTH_QUERY = <?= json_encode($authQuery, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.PROCUREMENT_ACTIVE_PAGE = <?= json_encode($initialPage, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;

        window.PROCUREMENT_COMPANY_CONTEXT = <?= json_encode($companyContext, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.PROC_CAPS = <?= json_encode(array(
            'has_inventory' => (bool) $hasInventory,
            'has_finance' => (bool) $hasFinance,
        ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;

        window.PROC_INCOMING_ACCEPT_URL = "<?= site_url('procurement/incoming/accept'); ?>";
        window.PROC_INCOMING_REJECT_URL = "<?= site_url('procurement/incoming/reject'); ?>";
        window.PROC_SOURCING_CREATE_URL = "<?= site_url('procurement/sourcing/create'); ?>";

        window.PROC_VENDOR_SAVE_URL = "<?= site_url('procurement/vendors/save'); ?>";
        window.PROC_VENDOR_UPDATE_URL = "<?= site_url('procurement/vendors/update'); ?>";
        window.PROC_VENDOR_HISTORY_URL = "<?= site_url('procurement/vendors/purchase-history'); ?>";

        window.PROC_RFQ_CREATE_URL = "<?= site_url('procurement/rfq/create'); ?>";
        window.PROC_RFQ_RESEND_MAIL_URL = "<?= site_url('procurement/rfq/resend-vendor-mail'); ?>";
        window.PROC_SETTINGS_SAVE_URL = "<?= site_url('procurement/settings/save'); ?>";
        window.PROC_SETTINGS_TEST_EMAIL_URL = "<?= site_url('procurement/settings/test-email'); ?>";

        window.PROC_NOTIFICATION_FEED_URL = "<?= site_url('procurement/notifications/feed'); ?>";
        window.PROC_NOTIFICATION_MARK_READ_URL = "<?= site_url('procurement/notifications/mark-read'); ?>";
        window.PROC_NOTIFICATION_MARK_ALL_READ_URL = "<?= site_url('procurement/notifications/mark-all-read'); ?>";
        window.PROC_NOTIFICATION_APP_ENABLED = <?= $notificationActive ? 'true' : 'false'; ?>;

        window.PROC_QUOTE_RECOMMEND_URL = "<?= site_url('procurement/quotations/recommend'); ?>";
        window.PROC_QUOTE_CHOOSE_URL = "<?= site_url('procurement/quotations/choose'); ?>";
        window.PROC_QUOTE_SEND_FINANCE_URL = "<?= site_url('procurement/quotations/send-finance'); ?>";

        window.PROC_FINANCE_SYNC_URL = "<?= site_url('procurement/finance/sync'); ?>";
        window.PROC_FINANCE_APPROVE_URL = "<?= site_url('procurement/finance/approve'); ?>";
        window.PROC_FINANCE_REJECT_URL = "<?= site_url('procurement/finance/reject'); ?>";

        window.PROC_PO_CREATE_URL = "<?= site_url('procurement/purchase-orders/create'); ?>";
        window.PROC_PO_EMAIL_URL = "<?= site_url('procurement/purchase-orders/email'); ?>";

        window.PROC_INVOICE_REQUEST_ADVANCE_URL = "<?= site_url('procurement/invoices/request-advance'); ?>";
        window.PROC_INVOICE_REQUEST_FINAL_URL = "<?= site_url('procurement/invoices/request-final'); ?>";
        window.PROC_INVOICE_RECEIVE_URL = "<?= site_url('procurement/invoices/receive'); ?>";
        window.PROC_INVOICE_VERIFY_URL = "<?= site_url('procurement/invoices/verify'); ?>";
        window.PROC_INVOICE_SEND_FINANCE_URL = "<?= site_url('procurement/invoices/send-finance'); ?>";
        window.PROC_INVOICE_SYNC_FINANCE_URL = "<?= site_url('procurement/invoices/sync-finance'); ?>";
        window.PROC_INVOICE_CORRECTION_URL = "<?= site_url('procurement/invoices/request-correction'); ?>";
        window.PROC_PAYMENT_EMAIL_PREVIEW_URL = "<?= site_url('procurement/vendor-invoices/payment-email-preview'); ?>";
        window.PROC_PAYMENT_SEND_RECEIPT_URL = "<?= site_url('procurement/vendor-invoices/send-payment-receipt'); ?>";
        window.PROC_PAYMENT_RESEND_RECEIPT_URL = "<?= site_url('procurement/vendor-invoices/resend-payment-receipt'); ?>";
        window.PROC_PAYMENT_MAIL_LOG_URL = "<?= site_url('procurement/vendor-invoices/payment-mail-log'); ?>";
        window.PROC_PAYMENT_TOGGLE_AUTO_URL = "<?= site_url('procurement/vendor-invoices/toggle-auto-payment-advice'); ?>";

        window.PROC_RETURN_SYNC_URL = "<?= site_url('procurement/returns/sync'); ?>";
        window.PROC_RETURN_CREATE_FROM_INVENTORY_URL = "<?= site_url('procurement/returns/create-from-inventory'); ?>";
        window.PROC_RETURN_SEND_VENDOR_URL = "<?= site_url('procurement/returns/send-vendor'); ?>";
        window.PROC_RETURN_GENERATE_NOTE_URL = "<?= site_url('procurement/returns/generate-note'); ?>";
        window.PROC_RETURN_CLOSE_URL = "<?= site_url('procurement/returns/close'); ?>";
    </script>

    <script src="<?= base_url('assets/js/erp-dialog.js'); ?>?v=20260729"></script>
    <script src="<?= base_url('ProcurementAssets/js/procurement.js'); ?>?v=<?= time(); ?>"></script>
</body>

</html>