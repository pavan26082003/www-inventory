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

$hasVouchersModule = false;
foreach ($sidebarItems as $existingModule) {
    if (isset($existingModule['slug']) && $existingModule['slug'] === 'vouchers') {
        $hasVouchersModule = true;
        break;
    }
}

if (!$hasVouchersModule) {
    $sidebarItems[] = array(
        'slug'  => 'vouchers',
        'label' => 'Vouchers',
        'icon'  => 'receipt-text'
    );
}


?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($pageTitle); ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;550;600;650;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="<?= $assetBase; ?>/css/fincore.css">
    <link rel="stylesheet" href="<?= $assetBase; ?>/css/global.css">

    <style>
        /* =========================================================
           ERP fixed 1440px shell layout
           Colors must come only from global.css variables.
        ========================================================= */

        :root {
            --finance-shell-container-width: 1440px;
            --finance-shell-sidebar-width: 286px;
            --finance-shell-sidebar-closed: 82px;
            --finance-shell-topbar-height: 72px;
            --finance-shell-radius: 8px;
            --finance-shell-radius-lg: 14px;
            --finance-shell-transition: 220ms ease;
        }

        * {
            box-sizing: border-box;
        }

        html,
        body {
            width: 100%;
            height: 100%;
            overflow: hidden;
        }

        body {
            margin: 0;
            font-family: "Outfit", system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background: var(--erp-page-bg);
            color: var(--erp-text);
            display: flex;
            justify-content: center;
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
            max-width: var(--finance-shell-container-width);
            height: 100vh;
            display: flex;
            overflow: hidden;
            background: var(--erp-app-bg);
            box-shadow: var(--erp-shadow-frame);
            border-left: 1px solid var(--erp-line);
            border-right: 1px solid var(--erp-line);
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
            padding: 2px 2px 66px 0;
            scrollbar-width: thin;
            scrollbar-color: var(--erp-scrollbar) transparent;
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

        .finance-top-icon-btn svg {
            width: 18px;
            height: 18px;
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
            border-radius: 22px;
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

        @media (max-width: 1440px) {
            .finance-app-shell {
                max-width: 100%;
                border-left: 0;
                border-right: 0;
            }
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
    </style>
</head>

<body data-finance-page-endpoint="<?= esc($pageEndpoint); ?>" data-initial-module="<?= esc($initialModule); ?>">
<div class="finance-app-shell">
    <aside class="finance-sidebar" id="financeSidebar">
        <button class="finance-brand" type="button" id="financeCompanyLogoBtn" aria-label="Open company profile" title="Company profile">
            <span class="finance-brand-mark" id="financeBrandMark">F</span>
            <span class="finance-brand-copy">
                <strong id="financeBrandName"><?= esc($companyName); ?></strong>
                <small>Finance &amp; Accounting</small>
            </span>
        </button>

        <nav class="finance-nav" aria-label="Finance modules">
            <?php foreach ($sidebarItems as $module): ?>
                <?php
                    $moduleSlug  = isset($module['slug']) ? $module['slug'] : '';
                    $moduleLabel = isset($module['label']) ? $module['label'] : 'Module';
                    $moduleIcon  = isset($module['icon']) ? $module['icon'] : 'circle';
                ?>
                <button
                    class="finance-nav-link<?= $moduleSlug === $initialModule ? ' is-active' : ''; ?>"
                    type="button"
                    data-finance-route="<?= esc($moduleSlug); ?>"
                    title="<?= esc($moduleLabel); ?>"
                >
                    <i data-lucide="<?= esc($moduleIcon); ?>"></i>
                    <span><?= esc($moduleLabel); ?></span>
                </button>
            <?php endforeach; ?>
        </nav>

        <button class="finance-collapse-btn" type="button" id="financeSidebarCollapse" aria-label="Collapse sidebar" title="Collapse sidebar">
            <i data-lucide="panel-left-close"></i>
        </button>
    </aside>

    <section class="finance-workspace">
        <header class="finance-topbar">
            <button class="finance-mobile-menu" type="button" id="financeMobileMenu" aria-label="Open menu">
                <i data-lucide="menu"></i>
            </button>

            <div class="finance-topbar-title">
                <strong id="financeCurrentModule">Dashboard</strong>
                <span>ERP shell with JS injected pages</span>
            </div>

            <div class="finance-shell-tools">
                <button class="finance-top-icon-btn" type="button" id="financeThemeToggle" aria-label="Toggle light dark" title="Toggle theme">
                    <i data-lucide="moon"></i>
                </button>

                <button class="finance-top-icon-btn" type="button" id="financeNotificationBtn" data-finance-notification-button aria-label="Notifications" title="Notifications">
                    <i data-lucide="bell"></i>
                    <span class="finance-notification-dot" id="financeNotificationDot" data-finance-notification-dot>4</span>
                </button>

                <div class="finance-notification-panel" id="financeNotificationPanel" aria-live="polite">
                    <strong>Notifications</strong>

                    <div class="finance-notification-row">
                        <i>AP</i>
                        <div>
                            <span>Vendor payment pending</span>
                            <small>2 purchase invoices need review</small>
                        </div>
                    </div>

                    <div class="finance-notification-row">
                        <i>GL</i>
                        <div>
                            <span>Posting preview balanced</span>
                            <small>Journal entries are ready</small>
                        </div>
                    </div>

                    <div class="finance-notification-row">
                        <i>TX</i>
                        <div>
                            <span>GST filing reminder</span>
                            <small>Due date is approaching</small>
                        </div>
                    </div>
                </div>
            </div>

            <button class="finance-profile" type="button" id="financeUserProfileBtn" title="User profile">
                <span class="finance-profile-avatar" id="financeProfileAvatar"><?= esc($userInitials); ?></span>
                <span>
                    <strong id="financeProfileName"><?= esc($userName); ?></strong>
                    <small id="financeProfileRole"><?= esc($userRole); ?></small>
                </span>
                <i data-lucide="chevron-down"></i>
            </button>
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
<script src="<?= $assetBase; ?>/js/global.js"></script>
</body>
</html>