<?php
$pageEndpoint  = site_url('finance/page');
$assetBase     = base_url('finance_assest');
$initialModule = isset($initial_module) && $initial_module !== '' ? $initial_module : 'dashboard';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($page_title) ?></title>
    <link rel="stylesheet" href="<?= $assetBase; ?>/css/fincore.css">

    <style>
        /* =========================================================
           FinCore fixed shell layout - inline CSS
           PHP 7.4 safe view file. Keep external fincore.css loaded;
           this block only controls the website shell layout.
        ========================================================= */
        :root {
            --finance-shell-sidebar-width: 286px;
            --finance-shell-sidebar-closed: 82px;
            --finance-shell-topbar-height: 74px;
            --finance-shell-bg: var(--finance-bg, #f6f8fb);
            --finance-shell-surface: var(--finance-surface, #ffffff);
            --finance-shell-surface-2: var(--finance-surface-2, #f8fafc);
            --finance-shell-text: var(--finance-text, #162033);
            --finance-shell-muted: var(--finance-muted, #6b7280);
            --finance-shell-line: var(--finance-line, #e5eaf2);
            --finance-shell-blue: var(--finance-blue, #2563eb);
            --finance-shell-blue-soft: var(--finance-blue-soft, #eff6ff);
            --finance-shell-shadow: 0 18px 45px rgba(15, 23, 42, 0.08);
        }

        html,
        body {
            width: 100%;
            height: 100%;
            overflow: hidden;
        }

        body {
            margin: 0;
            background: var(--finance-shell-bg);
            color: var(--finance-shell-text);
        }

        body.finance-dark-mode {
            --finance-bg: #0f172a;
            --finance-surface: #111827;
            --finance-surface-2: #172033;
            --finance-text: #f8fafc;
            --finance-muted: #94a3b8;
            --finance-line: rgba(148, 163, 184, 0.22);
            --finance-blue-soft: rgba(37, 99, 235, 0.16);
            --finance-shell-bg: #0f172a;
            --finance-shell-surface: #111827;
            --finance-shell-surface-2: #172033;
            --finance-shell-text: #f8fafc;
            --finance-shell-muted: #94a3b8;
            --finance-shell-line: rgba(148, 163, 184, 0.22);
            --finance-shell-blue-soft: rgba(37, 99, 235, 0.16);
        }

        .finance-app-shell {
            width: 100vw;
            height: 100vh;
            max-width: none;
            display: flex;
            overflow: hidden;
            background: var(--finance-shell-bg);
        }

        .finance-sidebar {
            width: var(--finance-shell-sidebar-width);
            flex: 0 0 var(--finance-shell-sidebar-width);
            height: 100vh;
            min-height: 100vh;
            position: relative;
            z-index: 30;
            background: var(--finance-shell-surface);
            border-right: 1px solid var(--finance-shell-line);
            padding: 14px 12px;
            display: flex;
            flex-direction: column;
            gap: 12px;
            overflow: hidden;
            transition: width 220ms ease, flex-basis 220ms ease, transform 220ms ease;
        }

        .finance-brand {
            width: 100%;
            min-height: 56px;
            border: 0;
            background: transparent;
            border-radius: 16px;
            padding: 8px 10px;
            display: flex;
            align-items: center;
            gap: 11px;
            color: var(--finance-shell-text);
            text-align: left;
        }

        .finance-brand:hover,
        .finance-nav-link:hover,
        .finance-nav-link.is-active {
            background: var(--finance-shell-blue-soft);
            color: var(--finance-shell-blue);
        }

        .finance-brand-mark {
            width: 40px;
            height: 40px;
            flex: 0 0 40px;
            border-radius: 13px;
            display: inline-grid;
            place-items: center;
            color: #ffffff;
            font-weight: 750;
            overflow: hidden;
            background: linear-gradient(135deg, #1d4ed8, #38bdf8);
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
            margin-top: 3px;
            color: var(--finance-shell-muted);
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
            scrollbar-color: rgba(148, 163, 184, 0.5) transparent;
        }

        .finance-nav::-webkit-scrollbar {
            width: 7px;
        }

        .finance-nav::-webkit-scrollbar-thumb {
            background: rgba(148, 163, 184, 0.45);
            border-radius: 999px;
        }

        .finance-nav-link {
            width: 100%;
            height: 42px;
            min-height: 42px;
            border: 0;
            background: transparent;
            border-radius: 13px;
            padding: 0 11px;
            display: flex;
            align-items: center;
            gap: 10px;
            color: #334155;
            text-align: left;
            font-size: 12.5px;
            font-weight: 620;
            transition: background 160ms ease, color 160ms ease;
        }

        body.finance-dark-mode .finance-nav-link {
            color: #cbd5e1;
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
            border: 1px solid var(--finance-shell-line);
            border-radius: 14px;
            background: var(--finance-shell-surface-2);
            color: var(--finance-shell-blue);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 12px;
            font-weight: 650;
        }

        .finance-collapse-btn::after {
            content: "Collapse";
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
            background: var(--finance-shell-bg);
        }

        .finance-topbar {
            height: var(--finance-shell-topbar-height);
            min-height: var(--finance-shell-topbar-height);
            flex: 0 0 var(--finance-shell-topbar-height);
            position: sticky;
            top: 0;
            z-index: 20;
            background: rgba(255, 255, 255, 0.92);
            border-bottom: 1px solid var(--finance-shell-line);
            backdrop-filter: blur(16px);
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 0 18px;
            overflow: visible;
        }

        body.finance-dark-mode .finance-topbar {
            background: rgba(17, 24, 39, 0.92);
        }

        .finance-mobile-menu {
            display: none;
            width: 40px;
            height: 40px;
            border: 1px solid var(--finance-shell-line);
            background: var(--finance-shell-surface);
            color: var(--finance-shell-text);
            border-radius: 12px;
            align-items: center;
            justify-content: center;
            flex: 0 0 auto;
        }

        .finance-mobile-menu svg {
            width: 18px;
            height: 18px;
        }

        .finance-topbar-title {
            min-width: 180px;
            max-width: 280px;
        }

        .finance-topbar-title strong {
            display: block;
            color: var(--finance-shell-text);
            font-size: 15px;
            font-weight: 650;
            line-height: 1.1;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .finance-topbar-title span {
            display: block;
            margin-top: 3px;
            color: var(--finance-shell-muted);
            font-size: 11px;
            font-weight: 550;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .finance-topbar-search {
            margin-left: auto;
            width: min(420px, 34vw);
            height: 42px;
            border: 1px solid var(--finance-shell-line);
            border-radius: 999px;
            background: var(--finance-shell-surface-2);
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 0 13px;
            min-width: 190px;
        }

        .finance-topbar-search svg {
            width: 17px;
            height: 17px;
            color: var(--finance-shell-muted);
            flex: 0 0 auto;
        }

        .finance-topbar-search input {
            width: 100%;
            min-width: 0;
            border: 0;
            outline: 0;
            background: transparent;
            color: var(--finance-shell-text);
            font-size: 12.5px;
            font-weight: 550;
        }

        .finance-shell-tools {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            flex: 0 0 auto;
            position: relative;
        }

        .finance-top-icon-btn {
            position: relative;
            width: 40px;
            height: 40px;
            border: 1px solid var(--finance-shell-line);
            background: var(--finance-shell-surface);
            color: var(--finance-shell-text);
            border-radius: 13px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .finance-top-icon-btn:hover,
        .finance-profile:hover,
        .finance-collapse-btn:hover,
        .finance-mobile-menu:hover {
            border-color: rgba(37, 99, 235, 0.35);
            background: var(--finance-shell-blue-soft);
            color: var(--finance-shell-blue);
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
            background: #ef4444;
            color: #fff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0 5px;
            font-size: 10px;
            font-weight: 700;
            border: 2px solid var(--finance-shell-surface);
        }

        .finance-notification-panel {
            position: absolute;
            top: 54px;
            right: 0;
            width: 310px;
            border: 1px solid var(--finance-shell-line);
            border-radius: 18px;
            background: var(--finance-shell-surface);
            color: var(--finance-shell-text);
            box-shadow: var(--finance-shell-shadow);
            padding: 12px;
            display: none;
        }

        .finance-notification-panel.is-open {
            display: block;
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
            border-radius: 12px;
        }

        .finance-notification-row:hover {
            background: var(--finance-shell-surface-2);
        }

        .finance-notification-row i {
            width: 32px;
            height: 32px;
            border-radius: 10px;
            background: var(--finance-shell-blue-soft);
            color: var(--finance-shell-blue);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-style: normal;
            font-size: 11px;
            font-weight: 750;
        }

        .finance-notification-row span {
            display: block;
            color: var(--finance-shell-text);
            font-size: 12px;
            font-weight: 620;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .finance-notification-row small {
            display: block;
            color: var(--finance-shell-muted);
            font-size: 11px;
            margin-top: 2px;
        }

        .finance-profile {
            height: 42px;
            border: 1px solid var(--finance-shell-line);
            background: var(--finance-shell-surface);
            color: var(--finance-shell-text);
            border-radius: 999px;
            padding: 4px 10px 4px 5px;
            display: inline-flex;
            align-items: center;
            gap: 9px;
            flex: 0 0 auto;
        }

        .finance-profile-avatar {
            width: 33px;
            height: 33px;
            border-radius: 50%;
            display: inline-grid;
            place-items: center;
            background: var(--finance-shell-blue);
            color: #fff;
            font-size: 12px;
            font-weight: 750;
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
            color: var(--finance-shell-muted);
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
            color: var(--finance-shell-muted);
        }

        .finance-main-content {
            flex: 1;
            width: 100%;
            min-width: 0;
            height: calc(100vh - var(--finance-shell-topbar-height));
            max-width: none;
            overflow-y: auto;
            overflow-x: hidden;
            padding: 18px;
            scroll-behavior: smooth;
        }

        .finance-main-content > .finance-page {
            width: 100%;
            max-width: none;
            margin: 0;
        }

        .finance-modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: 999;
            background: rgba(15, 23, 42, 0.38);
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
            background: var(--finance-shell-surface);
            color: var(--finance-shell-text);
            border: 1px solid var(--finance-shell-line);
            border-radius: 22px;
            box-shadow: 0 26px 70px rgba(15, 23, 42, 0.22);
            display: flex;
            flex-direction: column;
        }

        .finance-modal-head {
            padding: 15px 16px;
            border-bottom: 1px solid var(--finance-shell-line);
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
            color: var(--finance-shell-muted);
            font-size: 12px;
            margin-top: 2px;
        }

        .finance-icon-btn {
            width: 38px;
            height: 38px;
            border: 1px solid var(--finance-shell-line);
            background: var(--finance-shell-surface-2);
            color: var(--finance-shell-text);
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .finance-modal-body {
            padding: 16px;
            overflow: auto;
        }

        @media (max-width: 1180px) {
            .finance-topbar-title span {
                display: none;
            }

            .finance-topbar-search {
                width: min(320px, 28vw);
            }
        }

        @media (max-width: 840px) {
            .finance-sidebar {
                position: fixed;
                inset: 0 auto 0 0;
                width: 282px;
                flex-basis: 282px;
                transform: translateX(-100%);
                box-shadow: var(--finance-shell-shadow);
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

            .finance-topbar-title {
                min-width: 0;
                flex: 1;
            }

            .finance-topbar-search {
                display: none;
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
            .finance-topbar-title {
                display: none;
            }

            .finance-shell-tools {
                margin-left: auto;
            }

            .finance-notification-panel {
                right: -54px;
                width: min(300px, calc(100vw - 24px));
            }
        }

        /* UPDATED: hide topbar title/search and keep tools + profile on the right */
        .finance-topbar-title {
            display: none !important;
        }

        .finance-topbar-search {
            display: none !important;
        }

        .finance-topbar {
            justify-content: flex-end;
        }

        .finance-mobile-menu {
            margin-right: auto;
        }

        .finance-shell-tools {
            margin-left: auto;
            display: inline-flex;
            align-items: center;
            justify-content: flex-end;
        }

        .finance-profile {
            margin-left: 0;
        }

    </style>
</head>
<body data-finance-page-endpoint="<?= esc($pageEndpoint); ?>" data-initial-module="<?= esc($initialModule); ?>">
<div class="finance-app-shell">
    <aside class="finance-sidebar" id="financeSidebar">
        <button class="finance-brand" type="button" id="financeCompanyLogoBtn" aria-label="Open company profile" title="Company profile">
            <span class="finance-brand-mark" id="financeBrandMark">F</span>
            <span class="finance-brand-copy">
                <strong id="financeBrandName"><?= esc($company_name); ?></strong>
                <small>Finance &amp; Accounting</small>
            </span>
        </button>

        <nav class="finance-nav" aria-label="Finance modules">
            <?php foreach ($sidebar_modules as $module): ?>
                <button
                    class="finance-nav-link<?= $module['slug'] === $initialModule ? ' is-active' : ''; ?>"
                    type="button"
                    data-finance-route="<?= esc($module['slug']); ?>"
                    title="<?= esc($module['label']); ?>"
                >
                    <i data-lucide="<?= esc($module['icon']); ?>"></i>
                    <span><?= esc($module['label']); ?></span>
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
                <span>Finance MVC shell with JS injected pages</span>
            </div>

            <div class="finance-topbar-search">
                <i data-lucide="search"></i>
                <input type="search" id="financeGlobalSearch" placeholder="Search current module...">
            </div>

            <div class="finance-shell-tools">
                <button class="finance-top-icon-btn" type="button" id="financeThemeToggle" aria-label="Toggle light dark" title="Toggle theme">
                    <i data-lucide="moon"></i>
                </button>

                <button class="finance-top-icon-btn" type="button" id="financeNotificationBtn" aria-label="Notifications" title="Notifications">
                    <i data-lucide="bell"></i>
                    <span class="finance-notification-dot">4</span>
                </button>

                <div class="finance-notification-panel" id="financeNotificationPanel" aria-live="polite">
                    <strong>Notifications</strong>
                    <div class="finance-notification-row">
                        <i>AP</i>
                        <div><span>Vendor payment pending</span><small>2 purchase invoices need review</small></div>
                    </div>
                    <div class="finance-notification-row">
                        <i>GL</i>
                        <div><span>Posting preview balanced</span><small>Journal entries are ready</small></div>
                    </div>
                    <div class="finance-notification-row">
                        <i>TX</i>
                        <div><span>GST filing reminder</span><small>Due date is approaching</small></div>
                    </div>
                </div>
            </div>

            <button class="finance-profile" type="button" id="financeUserProfileBtn" title="User profile">
                <span class="finance-profile-avatar" id="financeProfileAvatar"><?= esc($user_initials); ?></span>
                <span>
                    <strong id="financeProfileName"><?= esc($user_name); ?></strong>
                    <small id="financeProfileRole"><?= esc($user_role); ?></small>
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
<script src="<?= $assetBase; ?>/js/fincore.js"></script>

<script>
(function () {
    'use strict';

    var SIDEBAR_KEY = 'fincore_sidebar_collapsed';
    var THEME_KEY = 'fincore_theme_mode';

    function byId(id) {
        return document.getElementById(id);
    }

    function refreshIcons() {
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    }

    function applyInitialShellState() {
        var savedSidebar = localStorage.getItem(SIDEBAR_KEY);
        var savedTheme = localStorage.getItem(THEME_KEY);

        if (savedSidebar === '1') {
            document.body.classList.add('finance-sidebar-collapsed');
        }

        if (savedTheme === 'dark') {
            document.body.classList.add('finance-dark-mode');
        }

        updateShellIcons();
    }

    function updateShellIcons() {
        var collapseBtn = byId('financeSidebarCollapse');
        var themeBtn = byId('financeThemeToggle');

        if (collapseBtn) {
            collapseBtn.innerHTML = document.body.classList.contains('finance-sidebar-collapsed')
                ? '<i data-lucide="panel-left-open"></i>'
                : '<i data-lucide="panel-left-close"></i>';
        }

        if (themeBtn) {
            themeBtn.innerHTML = document.body.classList.contains('finance-dark-mode')
                ? '<i data-lucide="sun"></i>'
                : '<i data-lucide="moon"></i>';
        }

        refreshIcons();
    }

    function toggleSidebar() {
        document.body.classList.toggle('finance-sidebar-collapsed');
        localStorage.setItem(SIDEBAR_KEY, document.body.classList.contains('finance-sidebar-collapsed') ? '1' : '0');
        updateShellIcons();
    }

    function toggleTheme() {
        document.body.classList.toggle('finance-dark-mode');
        localStorage.setItem(THEME_KEY, document.body.classList.contains('finance-dark-mode') ? 'dark' : 'light');
        updateShellIcons();
    }

    function closeNotificationPanel() {
        var panel = byId('financeNotificationPanel');
        if (panel) {
            panel.classList.remove('is-open');
        }
    }

    function toggleNotificationPanel(event) {
        var panel = byId('financeNotificationPanel');
        if (!panel) {
            return;
        }
        event.preventDefault();
        event.stopPropagation();
        panel.classList.toggle('is-open');
    }

    function closeMobileSidebarOnNavigation(event) {
        var routeBtn = event.target.closest('[data-finance-route]');
        var sidebar = byId('financeSidebar');
        if (routeBtn && sidebar && window.innerWidth <= 840) {
            sidebar.classList.remove('is-open');
        }
    }

    function bindShellEvents() {
        var collapseBtn = byId('financeSidebarCollapse');
        var themeBtn = byId('financeThemeToggle');
        var notificationBtn = byId('financeNotificationBtn');
        var mobileMenu = byId('financeMobileMenu');
        var sidebar = byId('financeSidebar');

        if (collapseBtn) {
            collapseBtn.addEventListener('click', function (event) {
                event.preventDefault();
                event.stopPropagation();
                toggleSidebar();
            });
        }

        if (themeBtn) {
            themeBtn.addEventListener('click', function (event) {
                event.preventDefault();
                event.stopPropagation();
                toggleTheme();
            });
        }

        if (notificationBtn) {
            notificationBtn.addEventListener('click', toggleNotificationPanel);
        }

        if (mobileMenu && sidebar) {
            mobileMenu.addEventListener('click', function (event) {
                event.preventDefault();
                event.stopPropagation();
                sidebar.classList.toggle('is-open');
            });
        }

        document.addEventListener('click', function (event) {
            if (!event.target.closest('#financeNotificationPanel') && !event.target.closest('#financeNotificationBtn')) {
                closeNotificationPanel();
            }
            closeMobileSidebarOnNavigation(event);
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeNotificationPanel();
                if (sidebar) {
                    sidebar.classList.remove('is-open');
                }
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        applyInitialShellState();
        bindShellEvents();
        refreshIcons();
    });
}());
</script>
</body>
</html>
