<?php
$pageType = isset($pageType) ? (string) $pageType : 'home';
$activeDoc = isset($activeDoc) ? (string) $activeDoc : '';

$platformModules = isset($platformModules) && is_array($platformModules)
    ? $platformModules
    : array();
$erpModules = isset($erpModules) && is_array($erpModules)
    ? $erpModules
    : array();

/*
 * Keep modules that contain APIs before modules with 0 APIs.
 * Preserve the existing order inside each group.
 *
 * This affects both the sidebar and the API Reference page because the same
 * $platformModules / $erpModules arrays are passed to the page view.
 */
if (!function_exists('ag_module_endpoint_count')) {
    function ag_module_endpoint_count($module)
    {
        if (!is_array($module)) {
            return 0;
        }

        if (
            isset($module['endpoints'])
            && is_array($module['endpoints'])
        ) {
            return count($module['endpoints']);
        }

        foreach (array('endpoint_count', 'api_count', 'apis_count') as $key) {
            if (isset($module[$key]) && is_numeric($module[$key])) {
                return max(0, (int) $module[$key]);
            }
        }

        return 0;
    }
}

if (!function_exists('ag_modules_nonzero_first')) {
    function ag_modules_nonzero_first(array $modules)
    {
        $withApis = array();
        $withoutApis = array();

        foreach ($modules as $module) {
            if (ag_module_endpoint_count($module) > 0) {
                $withApis[] = $module;
            } else {
                $withoutApis[] = $module;
            }
        }

        return array_merge($withApis, $withoutApis);
    }
}

$platformModules = ag_modules_nonzero_first($platformModules);
$erpModules = ag_modules_nonzero_first($erpModules);
$selectedModule = isset($selectedModule) && is_array($selectedModule)
    ? $selectedModule
    : array();
$selectedEndpoint = isset($selectedEndpoint) && is_array($selectedEndpoint)
    ? $selectedEndpoint
    : array();

$selectedModuleSlug = trim(
    (string) ($selectedModule['slug'] ?? '')
);
if ($selectedModuleSlug === '' && isset($catalogSelectedSlug)) {
    $selectedModuleSlug = trim((string) $catalogSelectedSlug);
}

/*
 * Sidebar groups are filled by the catalogue API. Do not group records here.
 */
$erpSoftwareGroups = isset($erpSoftwareGroups) && is_array($erpSoftwareGroups)
    ? $erpSoftwareGroups
    : array();

$erpSectionOpen = false;

if (
    $selectedModuleSlug !== ''
    && $selectedModuleSlug !== 'users'
    && in_array($pageType, array('module', 'software', 'endpoint'), true)
) {
    $erpSectionOpen = true;
}

$resourcesOpen =
    strpos($pageType, 'admin-') === 0
    || $pageType === 'history'
    || $pageType === 'roles-permissions';

/*
 * Route context sets the initial Getting Started state.
 * Dashboard and Getting Started docs start expanded.
 * Module catalogues and endpoint pages start collapsed.
 */
$gettingStartedOpen = $pageType === 'dashboard'
    || $pageType === 'home'
    || in_array(
        $activeDoc,
        array('introduction', 'quick-start', 'authentication', 'error-codes'),
        true
    );
$canManageAPIGuide = !empty($canManageAPIGuide);
$canViewAPIGuideHistory = !empty($canViewAPIGuideHistory);
$agSession = \Config\Services::session();
$agSuccess = (string) ($agSession->getFlashdata('ag_success') ?? '');
$agError = (string) ($agSession->getFlashdata('ag_error') ?? '');
$agSharedErrorRaw = $agSession->getFlashdata('error');
$agSharedError = is_string($agSharedErrorRaw) ? trim($agSharedErrorRaw) : '';
if ($agSharedError !== '' && $agSharedError === $agError) {
    $agSharedError = '';
}

$profileName = isset($profileName) && trim((string) $profileName) !== ''
    ? (string) $profileName
    : 'Profile';
$profileEmail = isset($profileEmail) ? (string) $profileEmail : '';
$profileCompany = isset($profileCompany) ? (string) $profileCompany : '';
$profilePhotoPath = isset($profilePhotoPath) ? (string) $profilePhotoPath : '';

$profileInitial = strtoupper(substr(trim($profileName), 0, 1));
if ($profileInitial === '') {
    $profileInitial = 'P';
}

$portalAccessLevel = strtolower(
    trim((string) ($agContext['portal_access']['access_level'] ?? ''))
);

if (!isset($profileRealAccessType) || trim((string) $profileRealAccessType) === '') {
    $resolvedAccessType = strtolower(
        trim(
            (string) (
                $agContext['api_guide_access_type']
                ?? 'customer'
            )
        )
    );

    if (
        !in_array(
            $resolvedAccessType,
            array('customer', 'developer', 'admin'),
            true
        )
    ) {
        $resolvedAccessType = 'customer';
    }

    $profileRealAccessType = ucfirst($resolvedAccessType);
}

if (!isset($profileAccessType) || trim((string) $profileAccessType) === '') {
    $profileAccessType = $profileRealAccessType;
}

$profileRealAccessType = ucfirst(
    strtolower(trim((string) $profileRealAccessType))
);
$profileAccessType = ucfirst(
    strtolower(trim((string) $profileAccessType))
);

/*
 * Customer uses a dedicated static sidebar branch (no accordion markup).
 * Admin/Developer keep the existing accordion sidebar unchanged.
 */
$isCustomerSidebar = strtolower(trim((string) $profileRealAccessType)) === 'customer';

/*
 * + Add Customer is real-Admin only. Preview / Developer / Customer never see it.
 */
$canAddAPIGuideCustomer =
    strtolower(trim((string) $profileRealAccessType)) === 'admin'
    && !empty($realCanAdministerAPIGuide);

$agCsrfName = function_exists('csrf_token') ? (string) csrf_token() : 'rise_csrf_token';
$agCsrfHash = function_exists('csrf_hash') ? (string) csrf_hash() : '';
$agCsrfHeader = function_exists('csrf_header') ? (string) csrf_header() : 'X-CSRF-TOKEN';

$agThemeColor = isset($agThemeColor) ? strtolower(trim((string) $agThemeColor)) : '';
$agThemeTokens = isset($agThemeTokens) && is_array($agThemeTokens)
    ? $agThemeTokens
    : array();
$agThemePresets = isset($agThemePresets) && is_array($agThemePresets)
    ? $agThemePresets
    : array();
$agThemeDefault = isset($agThemeDefault) ? (string) $agThemeDefault : '#7c3aed';

if (!preg_match('/^#[0-9a-f]{6}$/', $agThemeColor)) {
    $agThemeColor = '';
    $agThemeTokens = array();
}

if (!preg_match('/^#[0-9a-f]{6}$/', strtolower($agThemeDefault))) {
    $agThemeDefault = '#7c3aed';
}

/*
 * The standalone User dashboard/access mode has been removed.
 * Users/common platform APIs remain visible to Customer, Developer and Admin.
 */
$isNormalUserView = false;

$agCssFile = FCPATH . 'assets/APIGuideAssets/css/api-guide.css';
$agJsFile = FCPATH . 'assets/APIGuideAssets/js/api-guide.js';
$agCatalogJsFile = FCPATH . 'assets/APIGuideAssets/js/catalog-shell.js';
$agAdminJsFile = FCPATH . 'assets/APIGuideAssets/js/admin-shell.js';
$agCssVersion = is_file($agCssFile) ? (string) filemtime($agCssFile) : '1';
$agJsVersion = is_file($agJsFile) ? (string) filemtime($agJsFile) : '1';
$agCatalogJsVersion = is_file($agCatalogJsFile) ? (string) filemtime($agCatalogJsFile) : '1';
$agAdminJsVersion = is_file($agAdminJsFile) ? (string) filemtime($agAdminJsFile) : '1';

if (!function_exists('ag_method_class')) {
    function ag_method_class($method)
    {
        return strtolower(trim((string) $method));
    }
}

if (!function_exists('ag_module_open')) {
    function ag_module_open($module, $selectedModule)
    {
        return !empty($selectedModule['slug'])
            && (string) $selectedModule['slug']
                === (string) ($module['slug'] ?? '');
    }
}
?>
<!doctype html>
<html lang="en"<?= $agThemeColor !== '' ? ' data-ag-accent="1"' : '' ?>>
<head>
    <meta charset="utf-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >
    <title><?= esc($pageTitle ?? 'E-Factor API Guide') ?></title>
    <meta name="csrf-token-name" content="<?= esc($agCsrfName) ?>">
    <meta name="csrf-token" content="<?= esc($agCsrfHash) ?>">
    <meta name="csrf-header" content="<?= esc($agCsrfHeader) ?>">
    <script>
    window.AG_CSRF = {
        name: <?= json_encode($agCsrfName) ?>,
        hash: <?= json_encode($agCsrfHash) ?>,
        header: <?= json_encode($agCsrfHeader) ?>
    };
    </script>
    <link
        rel="stylesheet"
        href="<?= esc(base_url('assets/APIGuideAssets/css/api-guide.css?v=' . $agCssVersion)) ?>"
    >
    <?php if ($agThemeColor !== '' && !empty($agThemeTokens['accent'])): ?>
        <style id="ag-user-accent">
            html[data-ag-accent]{
                --theme-primary:<?= esc($agThemeTokens['accent']) ?>;
                --theme-primary-rgb:<?= esc($agThemeTokens['rgb']) ?>;
                --theme-primary-hover:<?= esc($agThemeTokens['dark']) ?>;
                --theme-on-primary:<?= esc($agThemeTokens['text']) ?>;
                --ag-user-accent:var(--theme-primary);
                --ag-user-accent-dark:var(--theme-primary-hover);
                --ag-user-accent-ink:<?= esc($agThemeTokens['ink']) ?>;
                --ag-user-accent-on-dark:<?= esc($agThemeTokens['on_dark']) ?>;
                --ag-user-accent-text:var(--theme-on-primary);
                --ag-user-accent-soft:var(--theme-soft-bg-2);
                --ag-user-accent-soft-dark:var(--theme-soft-bg-2);
                --ag-user-accent-border:var(--theme-soft-border);
                --ag-user-accent-ring:var(--theme-focus-ring);
            }
        </style>
    <?php else: ?>
        <style id="ag-user-accent"></style>
    <?php endif; ?>
    <style>
        /*
         * API Reference sidebar:
         * show module names only.
         * Endpoints open in the center module page, never inside the sidebar.
         */
        .ag-reference-module-link {
            display: flex;
            align-items: center;
            gap: 10px;
            min-height: 38px;
            padding: 8px 12px;
            border-radius: 8px;
            color: inherit;
            text-decoration: none;
        }

        .ag-reference-module-link:hover,
        .ag-reference-module-link.active {
            background: var(--theme-soft-bg);
        }

        .ag-reference-module-link > span:last-child {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .ag-erp-children .ag-reference-module-link {
            padding-left: 20px;
        }

        .ag-erp-software-group {
            margin: 2px 0 6px;
        }

        .ag-erp-software-label {
            display: flex;
            align-items: center;
            gap: 10px;
            min-height: 34px;
            padding: 6px 12px 6px 20px;
            border-radius: 8px;
            color: inherit;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
        }

        .ag-erp-software-label:hover,
        .ag-erp-software-label.active {
            background: var(--theme-soft-bg);
        }

        .ag-erp-software-label > span:nth-child(2) {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .ag-erp-software-label small {
            margin-left: auto;
            color: #8a8f91;
            font-size: 10px;
            font-weight: 700;
        }

        .ag-erp-software-children .ag-reference-module-link {
            padding-left: 34px;
        }


        /*
         * Keep the Profile control fully inside the right edge of the header.
         * The search box is allowed to shrink before the profile is clipped.
         */
        .ag-top {
            box-sizing: border-box;
            width: 100%;
            padding-right: 16px;
            gap: 12px;
        }

        .ag-top .ag-spacer {
            min-width: 8px;
        }

        .ag-top .ag-search-host {
            flex: 0 1 360px !important;
            width: min(360px, 27vw) !important;
            max-width: 360px !important;
            min-width: 220px;
        }

        .ag-top .ag-global-search {
            width: 100% !important;
            min-width: 0;
        }

        .ag-top .ag-theme-toggle,
        .ag-top .ag-version {
            flex: 0 0 auto;
        }

        /*
         * v1 is currently a version label, not a dropdown.
         * Keep the existing visual box but make it non-interactive.
         */
        .ag-top .ag-version-static {
            cursor: default !important;
            user-select: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        /*
         * Profile is display-only. The logged-in E-Factor user's name
         * is shown; no Customer/Developer/Admin selector is exposed.
         */
        .ag-top .ag-profile-btn {
            cursor: pointer;
        }

        .ag-top .ag-profile-static .ag-profile-btn {
            pointer-events: auto;
        }

        .ag-top .ag-profile {
            flex: 0 0 220px;
            width: 220px;
            max-width: 220px;
            margin-right: 0;
        }

        .ag-top .ag-profile-btn {
            box-sizing: border-box;
            width: 100%;
            min-width: 0;
        }

        .ag-top .ag-profile-copy {
            min-width: 0;
            overflow: hidden;
        }

        .ag-top .ag-profile-copy strong,
        .ag-top .ag-profile-copy small {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        /*
         * Main content uses the center and former right column.
         * The old right-side tester panel is not rendered.
         */
        .ag-shell.ag-shell-wide .ag-main {
            grid-column: 2 / 4;
            width: auto;
            max-width: none;
        }

        @media (max-width: 1500px) {
            .ag-top .ag-search-host {
                flex-basis: 300px !important;
                width: min(300px, 24vw) !important;
            }

            .ag-top .ag-profile {
                flex-basis: 190px;
                width: 190px;
                max-width: 190px;
            }
        }
    </style>
</head>
<body
    data-catalog-shell="<?= esc(isset($catalogShellUrl) ? (string) $catalogShellUrl : '', 'attr') ?>"
    data-catalog-selected="<?= esc($selectedModuleSlug, 'attr') ?>"
    <?php if (!empty($isCustomerTeamMember)): ?>data-hide-platform="1"<?php endif; ?>
>
<!-- APIGUIDE_UI_BUILD_V9_CUSTOMER_PREVIEW -->
<header class="ag-top">
    <a class="ag-brand" href="<?= esc(site_url('api-guide')) ?>">
        <span class="ag-brand-mark">E</span>
        <span>
            <strong>E-Factor</strong>
        </span>
    </a>

    <div class="ag-spacer"></div>

    <input
        class="ag-global-search"
        type="search"
        placeholder="Search APIs, endpoints, or topics..."
    >

    <div class="ag-header-utils">
    <button
        class="ag-util-btn"
        id="agThemeButton"
        type="button"
        aria-label="Switch to dark mode"
        data-ag-tip="Switch to dark mode"
    >
        <svg class="ag-icon-moon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
            <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>
        </svg>
        <svg class="ag-icon-sun" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
            <circle cx="12" cy="12" r="4"/>
            <path d="M12 2v2"/>
            <path d="M12 20v2"/>
            <path d="m4.93 4.93 1.41 1.41"/>
            <path d="m17.66 17.66 1.41 1.41"/>
            <path d="M2 12h2"/>
            <path d="M20 12h2"/>
            <path d="m6.34 17.66-1.41 1.41"/>
            <path d="m19.07 4.93-1.41 1.41"/>
        </svg>
    </button>

    <?php if (!empty($showAdminNotifications)): ?>
        <?php
        $adminNotifications = isset($adminNotifications) && is_array($adminNotifications)
            ? $adminNotifications
            : array();
        $adminNotificationUnread = (int) ($adminNotificationUnread ?? 0);
        ?>
        <div class="ag-notify" id="agNotify">
            <button
                class="ag-util-btn"
                id="agNotifyButton"
                type="button"
                aria-label="Notifications"
                aria-expanded="false"
                aria-controls="agNotifyMenu"
                data-ag-tip="Notifications"
            >
                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                    <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/>
                    <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>
                </svg>
                <?php if ($adminNotificationUnread > 0): ?>
                    <span class="ag-notify-badge"><?= esc($adminNotificationUnread > 9 ? '9+' : (string) $adminNotificationUnread) ?></span>
                <?php endif; ?>
            </button>
            <div class="ag-notify-menu" id="agNotifyMenu" hidden>
                <div class="ag-notify-head">
                    <strong>Notifications</strong>
                </div>
                <?php if (empty($adminNotifications)): ?>
                    <p class="ag-notify-empty">No recent changes.</p>
                <?php else: ?>
                    <div class="ag-notify-list">
                        <?php foreach ($adminNotifications as $notice): ?>
                            <?php if (!is_array($notice)) { continue; } ?>
                            <a
                                class="ag-notify-item<?= !empty($notice['unread']) ? ' is-unread' : '' ?>"
                                href="<?= esc((string) ($notice['open_url'] ?? site_url('api-guide/history'))) ?>"
                            >
                                <span class="ag-notify-copy">
                                    <strong><?= esc((string) ($notice['title'] ?? 'API Guide change')) ?></strong>
                                    <?php if (!empty($notice['context'])): ?>
                                        <span><?= esc((string) $notice['context']) ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($notice['time'])): ?>
                                        <small><?= esc((string) $notice['time']) ?></small>
                                    <?php endif; ?>
                                </span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <div class="ag-notify-foot">
                    <form method="post" action="<?= esc(site_url('api-guide/admin/notifications/read-all')) ?>">
                        <?= function_exists('csrf_field') ? csrf_field() : '' ?>
                        <button type="submit">Mark all as read</button>
                    </form>
                    <a href="<?= esc(site_url('api-guide/history')) ?>">View all history</a>
                </div>
            </div>
        </div>
    <?php endif; ?>
    </div>

    <?php if (!empty($isCustomerTeamMember)): ?>
        <a class="ag-team-signout" href="<?= esc(site_url('api-guide/team/logout')) ?>">Sign out</a>
    <?php endif; ?>

    <div class="ag-profile ag-profile-static">
        <a
            class="ag-profile-btn"
            href="<?= esc(site_url('api-guide/profile')) ?>"
            aria-label="Open my API Guide profile"
            title="My Profile"
        >
            <span class="ag-avatar"><?= esc($profileInitial) ?></span>
            <span class="ag-profile-copy">
                <strong><?= esc($profileName) ?></strong>
                <small>Efactor</small>
            </span>
        </a>
    </div>
</header>

<div class="ag-shell ag-shell-wide">
    <aside class="ag-sidebar">
        <section class="ag-nav-group">
            <a
                class="<?= $pageType === 'dashboard' ? 'active' : '' ?>"
                href="<?= esc(site_url('api-guide')) ?>"
            >▦ Dashboard</a>
            <?php if ($isCustomerSidebar && !empty($canAddAPIGuideTeamUser)): ?>
            <a
                class="<?= in_array($pageType, array('customer-team', 'customer-team-form', 'customer-team-details'), true) ? 'active' : '' ?>"
                href="<?= esc(site_url('api-guide/team')) ?>"
            >👥 Employee Directory</a>
            <?php endif; ?>
            <a
                class="<?= $pageType === 'settings' ? 'active' : '' ?>"
                href="<?= esc(site_url('api-guide/settings')) ?>"
            >⚙ Settings</a>
        </section>

        <?php if ($isCustomerSidebar): ?>
            <?php
            /*
             * Customer static sidebar — no toggles, chevrons, accordion
             * classes, hidden wrappers, or JS-targeted IDs.
             */
            ?>
            <section class="ag-nav-group">
                <div class="ag-nav-heading-row">
                    <h3>DEVELOPER GUIDE</h3>
                </div>

                <a
                    class="<?= $activeDoc === 'introduction' ? 'active' : '' ?>"
                    href="<?= esc(site_url('api-guide/docs/introduction')) ?>"
                >⌂ Introduction</a>
                <a
                    class="<?= $activeDoc === 'quick-start' ? 'active' : '' ?>"
                    href="<?= esc(site_url('api-guide/docs/quick-start')) ?>"
                >ϟ Quick Start</a>
                <a
                    class="<?= $activeDoc === 'authentication' ? 'active' : '' ?>"
                    href="<?= esc(site_url('api-guide/docs/authentication')) ?>"
                >♢ Authentication</a>
                <a
                    class="<?= $activeDoc === 'error-codes' ? 'active' : '' ?>"
                    href="<?= esc(site_url('api-guide/docs/error-codes')) ?>"
                >! Error Codes</a>

                <?php if (empty($isCustomerTeamMember)): ?>
                <div data-ag-platform-nav></div>
                <?php endif; ?>
            </section>

            <section class="ag-nav-group" id="api-reference">
                <div class="ag-nav-heading-row">
                    <h3>API REFERENCE</h3>
                </div>

                <div class="ag-reference-module-link">
                    <span>▣</span>
                    <span>ERP</span>
                </div>

                <div class="ag-erp-children" data-ag-catalog-nav>
                    <div class="ag-empty-nav" data-ag-catalog-status>Loading catalogue…</div>
                </div>
            </section>
        <?php else: ?>
            <section class="ag-nav-group">
                <button
                    class="ag-section-toggle <?= $gettingStartedOpen ? 'open' : '' ?>"
                    type="button"
                    data-toggle-target="agGettingStarted"
                    aria-expanded="<?= $gettingStartedOpen ? 'true' : 'false' ?>"
                >
                    <span>DEVELOPER GUIDE</span>
                    <span class="ag-chevron">›</span>
                </button>

                <div
                    class="ag-section-body <?= $gettingStartedOpen ? 'open' : '' ?>"
                    id="agGettingStarted"
                >
                    <a
                        class="<?= $activeDoc === 'introduction' ? 'active' : '' ?>"
                        href="<?= esc(site_url('api-guide/docs/introduction')) ?>"
                    >⌂ Introduction</a>
                    <a
                        class="<?= $activeDoc === 'quick-start' ? 'active' : '' ?>"
                        href="<?= esc(site_url('api-guide/docs/quick-start')) ?>"
                    >ϟ Quick Start</a>
                    <a
                        class="<?= $activeDoc === 'authentication' ? 'active' : '' ?>"
                        href="<?= esc(site_url('api-guide/docs/authentication')) ?>"
                    >♢ Authentication</a>
                    <a
                        class="<?= $activeDoc === 'error-codes' ? 'active' : '' ?>"
                        href="<?= esc(site_url('api-guide/docs/error-codes')) ?>"
                    >! Error Codes</a>

                <?php if (empty($isCustomerTeamMember)): ?>
                <div data-ag-platform-nav></div>
                <?php endif; ?>
                </div>
            </section>

            <section class="ag-nav-group" id="api-reference">
                <div class="ag-nav-heading-row">
                    <h3>API REFERENCE</h3>
                </div>

                <?php if ($canManageAPIGuide): ?>
                    <a
                        class="<?= strpos($pageType, 'admin-') === 0 ? 'active' : '' ?>"
                        href="<?= esc(site_url('api-guide/admin')) ?>"
                    >✎ Manage Catalogue</a>
                <?php endif; ?>

                <?php if (!$isNormalUserView): ?>
                    <div class="ag-module ag-erp-parent <?= $erpSectionOpen ? 'open' : '' ?>">
                        <button
                            class="ag-module-toggle"
                            type="button"
                            aria-expanded="<?= $erpSectionOpen ? 'true' : 'false' ?>"
                        >
                            <span>▣</span>
                            <span>ERP</span>
                            <span class="ag-chevron">›</span>
                        </button>

                        <div class="ag-module-items ag-erp-children" data-ag-catalog-nav>
                            <div class="ag-empty-nav" data-ag-catalog-status>Loading catalogue…</div>
                        </div>
                    </div>
                <?php endif; ?>
            </section>

            <section class="ag-nav-group">
                <button
                    class="ag-section-toggle <?= $resourcesOpen ? 'open' : '' ?>"
                    type="button"
                    data-toggle-target="agResources"
                    aria-expanded="<?= $resourcesOpen ? 'true' : 'false' ?>"
                >
                    <span>ACCESS CONTROL</span>
                    <span class="ag-chevron">›</span>
                </button>

                <div
                    class="ag-section-body <?= $resourcesOpen ? 'open' : '' ?>"
                    id="agResources"
                >

                    <?php if ($canViewAPIGuideHistory): ?>
                        <a
                            class="<?= $pageType === 'history' ? 'active' : '' ?>"
                            href="<?= esc(site_url('api-guide/history')) ?>"
                        >◷ History</a>
                    <?php endif; ?>

                    <?php if (!empty($canAdministerAPIGuide)): ?>
                        <a
                            class="<?= $pageType === 'roles-permissions' ? 'active' : '' ?>"
                            href="<?= esc(site_url('api-guide/admin/roles-permissions')) ?>"
                        >⚙ Roles &amp; Permissions</a>
                    <?php endif; ?>

                    <?php if (!empty($canManageAdminTeam)): ?>
                        <a
                            class="<?= in_array($pageType, array('admin-team', 'admin-team-form', 'admin-team-details'), true) ? 'active' : '' ?>"
                            href="<?= esc(site_url('api-guide/admin/team')) ?>"
                        >👥 Employee Directory</a>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

        <section class="ag-support" id="support">
            <strong>Need Support?</strong>
            <p>
                Get help with authentication, integrations,
                endpoints or API errors.
            </p>
            <a href="mailto:support@efactor.tech">
                Contact Support →
            </a>
        </section>
    </aside>

    <main class="ag-main">
        <?php if ($agSuccess !== ''): ?>
            <div class="ag-flash success">
                <?= esc($agSuccess) ?>
            </div>
        <?php endif; ?>

        <?php if ($agError !== ''): ?>
            <div class="ag-flash error">
                <?= esc($agError) ?>
            </div>
        <?php endif; ?>

        <?php if ($agSharedError !== ''): ?>
            <div class="ag-flash error">
                <?= esc($agSharedError) ?>
            </div>
        <?php endif; ?>

        <?php
        $viewMap = array(
            'home' => 'APIGuide/pages/home',
            'dashboard' => 'APIGuide/pages/dashboard',
            'reference' => 'APIGuide/pages/reference',
            'doc' => 'APIGuide/pages/doc',
            'module' => 'APIGuide/pages/module',
            'software' => 'APIGuide/pages/software',
            'endpoint' => 'APIGuide/pages/endpoint',
            'history' => 'APIGuide/pages/history',
            'roles-permissions' => 'APIGuide/pages/roles-permissions',
            'profile' => 'APIGuide/pages/profile',
            'settings' => 'APIGuide/pages/settings',
            'admin-catalog' => 'APIGuide/pages/admin-catalog',
            'admin-module-form' => 'APIGuide/pages/admin-module-form',
            'admin-group-form' => 'APIGuide/pages/admin-group-form',
            'admin-endpoint-form' => 'APIGuide/pages/admin-endpoint-form',
            'admin-endpoint-edit' => 'APIGuide/pages/admin-endpoint-edit',
            'admin-import' => 'APIGuide/pages/admin-import',
            'customer-team' => 'APIGuide/pages/customer-team',
            'customer-team-form' => 'APIGuide/pages/customer-team-form',
            'customer-team-details' => 'APIGuide/pages/customer-team-details',
            'admin-team' => 'APIGuide/pages/admin-team',
            'admin-team-form' => 'APIGuide/pages/admin-team-form',
            'admin-team-details' => 'APIGuide/pages/admin-team-details',
            'access-denied' => 'APIGuide/pages/access-denied',
            'not-found' => 'APIGuide/pages/not-found',
        );

        $pageView = isset($viewMap[$pageType])
            ? $viewMap[$pageType]
            : $viewMap['home'];

        echo view(
            $pageView,
            get_defined_vars()
        );
        ?>
    </main>
</div>

<?php
$agZipSetupOpen = false;
try {
    if (function_exists('session') && session()->get('ag_zip_setup_help')) {
        $agZipSetupOpen = true;
        session()->remove('ag_zip_setup_help');
    }
} catch (\Throwable $e) {
    $agZipSetupOpen = false;
}
?>
<div
    class="ag-modal-backdrop"
    id="agZipSetupModal"
    hidden
    aria-hidden="true"
    data-ag-open="<?= $agZipSetupOpen ? '1' : '0' ?>"
    data-ag-zip-support-url="<?= esc(site_url('api-guide/api/import/zip-support'), 'attr') ?>"
>
    <div class="ag-modal" role="dialog" aria-modal="true" aria-labelledby="agZipSetupTitle">
        <div class="ag-modal-head">
            <h2 id="agZipSetupTitle">PHP ZIP Setup Help</h2>
            <button type="button" class="ag-modal-close" data-ag-zip-setup-close aria-label="Close">×</button>
        </div>
        <div class="ag-modal-body">
            <ol class="ag-zip-setup-steps">
                <li>Open AMPPS Control Panel.</li>
                <li>Open PHP Settings → Extensions.</li>
                <li>Find php_zip.dll.</li>
                <li>Enable the extension.</li>
                <li>Click Apply/Save.</li>
                <li>Restart Apache only.</li>
                <li>Retry ZIP upload.</li>
            </ol>
            <p class="ag-modal-lead">This help does not change AMPPS or PHP settings.</p>
        </div>
        <div class="ag-modal-foot">
            <button type="button" class="ag-button primary" data-ag-zip-setup-close>Close</button>
        </div>
    </div>
</div>
<style>
.ag-zip-setup-steps{margin:0 0 12px;padding-left:18px;font-size:13px;line-height:1.55}
.ag-zip-setup-steps li{margin:4px 0}
</style>
<?php if ($canAddAPIGuideCustomer): ?>
<div
    class="ag-modal-backdrop"
    id="agAddCustomerModal"
    hidden
    aria-hidden="true"
>
    <div
        class="ag-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="agAddCustomerTitle"
    >
        <div class="ag-modal-head">
            <h2 id="agAddCustomerTitle">Add Customer</h2>
            <button
                type="button"
                class="ag-modal-close"
                id="agAddCustomerClose"
                aria-label="Close"
            >×</button>
        </div>

        <div class="ag-modal-body">
            <p class="ag-modal-lead" id="agAddCustomerLead">Find E-Factor User</p>
            <div class="ag-modal-msg" id="agAddCustomerMsg" hidden></div>

            <div id="agAddCustomerStep1">
                <label class="ag-modal-label" for="agAddCustomerLookup">
                    Enter User ID or Email
                </label>
                <div class="ag-modal-row">
                    <input
                        id="agAddCustomerLookup"
                        class="ag-modal-input"
                        type="text"
                        autocomplete="off"
                        placeholder="User ID or exact email"
                    >
                    <button
                        type="button"
                        class="ag-button primary"
                        id="agAddCustomerFind"
                    >Find User</button>
                </div>
            </div>

            <div id="agAddCustomerStep2" hidden>
                <div class="ag-modal-user" id="agAddCustomerUserCard"></div>

                <div class="ag-modal-details">
                    <h3>Customer Details</h3>

                    <div class="ag-modal-field">
                        <label for="agAddCustomerBrand">Brand</label>
                        <select id="agAddCustomerBrand" class="ag-modal-select"></select>
                    </div>

                    <div class="ag-modal-field">
                        <label for="agAddCustomerBranch">Branch</label>
                        <select id="agAddCustomerBranch" class="ag-modal-select"></select>
                    </div>

                    <div class="ag-modal-field">
                        <span>Role</span>
                        <strong>Customer</strong>
                    </div>

                    <div class="ag-modal-field">
                        <span>Status</span>
                        <strong>Active</strong>
                    </div>
                </div>

                <input type="hidden" id="agAddCustomerEfactorId" value="">
                <input type="hidden" id="agAddCustomerLocalId" value="">
            </div>
        </div>

        <div class="ag-modal-foot" id="agAddCustomerFoot" hidden>
            <button
                type="button"
                class="ag-button"
                id="agAddCustomerCancel"
            >Cancel</button>
            <button
                type="button"
                class="ag-button primary"
                id="agAddCustomerSubmit"
            >Add Customer</button>
            <button
                type="button"
                class="ag-button primary"
                id="agAddCustomerReactivate"
                hidden
            >Reactivate Customer</button>
        </div>
    </div>
</div>

<script>
window.AG_ADD_CUSTOMER = {
    findUrl: <?= json_encode(site_url('api-guide/admin/customers/find-user')) ?>,
    branchesUrl: <?= json_encode(site_url('api-guide/admin/customers/branches')) ?>,
    createUrl: <?= json_encode(site_url('api-guide/admin/customers')) ?>,
    reactivateUrlBase: <?= json_encode(site_url('api-guide/admin/customers')) ?>,
    csrfName: <?= json_encode($agCsrfName) ?>,
    csrfHash: <?= json_encode($agCsrfHash) ?>,
    pageType: <?= json_encode((string) $pageType) ?>
};
</script>
<?php endif; ?>

<script src="<?= esc(base_url('assets/APIGuideAssets/js/api-guide.js?v=' . $agJsVersion)) ?>"></script>
<script src="<?= esc(base_url('assets/APIGuideAssets/js/catalog-shell.js?v=' . $agCatalogJsVersion)) ?>"></script>
<script src="<?= esc(base_url('assets/APIGuideAssets/js/admin-shell.js?v=' . $agAdminJsVersion)) ?>"></script>
</body>
</html>
