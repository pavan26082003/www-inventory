<?php
require_once __DIR__ . '/pages/_helpers.php';
$userName = trim((string) ($module_user['full_name'] ?? 'User'));
$userRole = trim((string) ($module_user['role'] ?? 'viewer'));
$userInitial = strtoupper(substr($userName !== '' ? $userName : 'U', 0, 1));
$workspaceLabel = $is_staff ? 'Staff Workspace' : 'Admin Workspace';
$brandLabel = trim((string) ($module_user['brand_name'] ?? ''));
if ($brandLabel === '') { $brandLabel = 'Brand ' . (int) $brand_id; }
$userEmail = trim((string) ($module_user['email'] ?? ''));
$userDepartment = trim((string) ($module_user['department_name'] ?? ''));
$userBranch = trim((string) ($module_user['branch_name'] ?? ''));

$amsBranding = is_array($ams_branding ?? null) ? $ams_branding : array();
$companyName = trim((string) ($amsBranding['company_name'] ?? ''));
if ($companyName === '') { $companyName = $brandLabel; }
$logoUrl = trim((string) ($amsBranding['logo_url'] ?? ''));
$productTitle = trim((string) ($amsBranding['product_title'] ?? 'Asset Management System'));
if ($productTitle === '') { $productTitle = 'Asset Management System'; }

$roleKey = strtolower($userRole);
if ($roleKey === 'operator' || !empty($module_user['is_team_lead'])) {
    $roleShort = 'Lead';
} elseif (!empty($is_staff)) {
    $roleShort = 'Staff';
} else {
    $roleShort = 'Admin';
}
$deptDisplay = $userDepartment !== '' ? $userDepartment : 'No department';
$topbarContext = $deptDisplay . ' · ' . $roleShort;
$amsPageLabels = array(
    'dashboard' => 'Dashboard',
    'request-assets' => 'Request Assets',
    'team-requests' => 'Team Requests',
    'my-assets' => 'My Assets',
    'transfer-request' => 'Transfer Request',
    'return-request' => 'Return Request',
    'renewal-and-repairs' => 'Repairs & Renewals',
    'repairs' => 'Repairs & Renewals',
    'renewals' => 'Repairs & Renewals',
    'admin-repairs' => 'Repairs & Renewals',
    'maintenance-repair' => 'Repairs & Renewals',
    'damage-loss' => !empty($is_staff) ? 'Damage & Loss' : 'Incidents',
    'incidents' => 'Incidents',
    'exit-clearance' => 'Exit Clearance',
    'settings' => 'Settings',
    'asset-requests' => 'Asset Requests',
    'finance-requests' => 'Finance Requests',
    'procurement' => 'Procurement',
    'assignments' => 'Asset Assignment',
    'asset-registration' => 'Asset Registration',
    'tracking' => 'Asset Tracking',
    'transfers' => 'Transfers',
    'returns-recovery' => 'Returns & Recovery',
    'disposal' => 'Disposal',
    'audits' => 'Asset Audits',
    'maintenance' => 'Maintenance',
);
$initialPageKey = trim((string) ($active_page ?? 'dashboard'));
$initialPageLabel = $amsPageLabels[$initialPageKey] ?? ucwords(str_replace('-', ' ', $initialPageKey));
$financeCapability = is_array($finance_capability ?? null) ? $finance_capability : array(
    'state' => !empty($has_finance) ? 'available' : 'unknown',
    'available' => !empty($has_finance),
    'unavailable' => false,
    'unknown' => empty($has_finance),
    'ams_fallback_ok' => false,
    'message' => '',
);
$amsAssetV = static function ($rel) {
    $path = rtrim(str_replace('\\', '/', FCPATH), '/') . '/' . ltrim(str_replace('\\', '/', $rel), '/');
    return base_url($rel) . '?v=' . (is_file($path) ? (int) filemtime($path) : 1);
};
?>
<!doctype html>
<html lang="en" data-ams-theme="light" data-ams-ui="production-v2">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= ams_safe($productTitle) ?></title>
    <meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#000000" media="(prefers-color-scheme: dark)">
    <meta name="color-scheme" content="light dark">
    <script>(function(){document.documentElement.setAttribute('data-ams-theme',localStorage.getItem('ams_theme')==='dark'?'dark':'light')})();</script>
    <link rel="stylesheet" href="<?= $amsAssetV('AssetManagementAssets/css/asset-management.css') ?>">
    <link rel="stylesheet" href="<?= $amsAssetV('AssetManagementAssets/css/ams-motion.css') ?>">
    <link rel="stylesheet" href="<?= $amsAssetV('AssetManagementAssets/css/ams-procurement.css') ?>">
    <link rel="stylesheet" href="<?= $amsAssetV('AssetManagementAssets/css/ams-rr-workflow.css') ?>">
    <link rel="stylesheet" href="<?= $amsAssetV('AssetManagementAssets/css/pages/maintenance.css') ?>">
    <link rel="stylesheet" href="<?= $amsAssetV('AssetManagementAssets/css/pages/incidents.css') ?>">
    <link rel="stylesheet" href="<?= $amsAssetV('AssetManagementAssets/css/pages/disposal.css') ?>">
    <link rel="stylesheet" href="<?= $amsAssetV('AssetManagementAssets/css/pages/exit-clearance.css') ?>">
    <link rel="stylesheet" href="<?= $amsAssetV('AssetManagementAssets/css/pages/governance.css') ?>">
    <!-- Per-page stylesheets (page-scoped rules; shared design system stays in asset-management.css) -->
    <link rel="stylesheet" href="<?= $amsAssetV('AssetManagementAssets/css/pages/admin-dashboard.css') ?>">
    <link rel="stylesheet" href="<?= $amsAssetV('AssetManagementAssets/css/pages/staff-dashboard.css') ?>">
    <link rel="stylesheet" href="<?= $amsAssetV('AssetManagementAssets/css/pages/asset-requests.css') ?>">
    <link rel="stylesheet" href="<?= $amsAssetV('AssetManagementAssets/css/pages/my-assets.css') ?>">
    <!-- Visual refinement only: preserves every existing page composition and workflow hook. -->
    <link rel="stylesheet" href="<?= $amsAssetV('AssetManagementAssets/css/ams-ui-refinement.css') ?>">
    <!-- Final production theme authority. Unique filename also prevents stale legacy CSS caches. -->
    <link rel="stylesheet" href="<?= $amsAssetV('AssetManagementAssets/css/ams-production-theme.css') ?>">
    <style id="ams-production-critical">
        html[data-ams-ui="production-v2"]{--ams-critical-sidebar:#f8f9fa;--ams-critical-sidebar-text:#202124;--ams-critical-sidebar-muted:#5f6368;--ams-critical-sidebar-active:#fff;--ams-critical-border:#e0e0e0;--ams-critical-accent:#ff9900;--ams-critical-bg:#fff;--ams-critical-surface:#fff}
        html[data-ams-ui="production-v2"][data-ams-theme="dark"]{--ams-critical-sidebar:#050505;--ams-critical-sidebar-text:#f5f5f5;--ams-critical-sidebar-muted:#b3b3b3;--ams-critical-sidebar-active:#1b1b1b;--ams-critical-border:#2b2b2b;--ams-critical-accent:#ff9900;--ams-critical-bg:#090909;--ams-critical-surface:#050505}
        html[data-ams-ui="production-v2"] body,html[data-ams-ui="production-v2"] .ams-app,html[data-ams-ui="production-v2"] .ams-shell{background:var(--ams-critical-bg)!important}
        html[data-ams-ui="production-v2"] .ams-sidebar{background:var(--ams-critical-sidebar)!important;color:var(--ams-critical-sidebar-text)!important;border-radius:0!important}
        html[data-ams-ui="production-v2"] .ams-sidebar-head{background:var(--ams-critical-sidebar)!important}
        html[data-ams-ui="production-v2"] .ams-brand-copy strong{color:var(--ams-critical-sidebar-text)!important}
        html[data-ams-ui="production-v2"] .ams-brand-copy small,html[data-ams-ui="production-v2"] .ams-nav-section-label,html[data-ams-ui="production-v2"] .ams-nav button{color:var(--ams-critical-sidebar-muted)!important}
        html[data-ams-ui="production-v2"] .ams-nav button.active,html[data-ams-ui="production-v2"] .ams-nav button[aria-current="page"]{background:var(--ams-critical-sidebar-active)!important;color:var(--ams-critical-sidebar-text)!important}
        html[data-ams-ui="production-v2"] .ams-nav button.active:before,html[data-ams-ui="production-v2"] .ams-nav button[aria-current="page"]:before{background:var(--ams-critical-accent)!important}
        html[data-ams-ui="production-v2"] .ams-topbar{background:var(--ams-critical-surface)!important;border-bottom:1px solid var(--ams-critical-border)!important}
    </style>
    <!-- Final enterprise authority: shared shell, tokens, responsive tables, controls and status text. -->
    <link rel="stylesheet" href="<?= $amsAssetV('AssetManagementAssets/css/ams-enterprise-refactor.css') ?>">
</head>
<body>
<div class="ams-app">
    <aside class="ams-sidebar" id="ams-sidebar" aria-label="Asset Management navigation">
        <div class="ams-sidebar-head">
            <div class="ams-brand" aria-label="<?= ams_safe($companyName) ?>">
                <span class="ams-logo<?= $logoUrl !== '' ? ' has-image' : '' ?>" aria-hidden="true">
                    <?php if ($logoUrl !== ''): ?>
                        <img src="<?= ams_safe($logoUrl) ?>" alt="" id="ams-sidebar-logo-img">
                    <?php else: ?>
                        <span data-icon="boxes" id="ams-sidebar-logo-icon"></span>
                    <?php endif; ?>
                </span>
                <span class="ams-brand-copy">
                    <strong id="ams-sidebar-company"><?= ams_safe($companyName) ?></strong>
                    <small><span id="ams-sidebar-product"><?= ams_safe($productTitle) ?></span> · <span id="ams-sidebar-workspace"><?= ams_safe($workspaceLabel) ?></span></small>
                </span>
            </div>
            <button type="button" class="ams-sidebar-collapse" id="ams-sidebar-collapse" aria-label="Collapse navigation" aria-pressed="false" title="Collapse sidebar">
                <span data-icon="panel-left-close"></span>
            </button>
            <button type="button" class="ams-sidebar-close" id="ams-sidebar-close" aria-label="Close navigation">
                <span data-icon="x"></span>
            </button>
        </div>

        <nav class="ams-nav" aria-label="Primary navigation">
            <section class="ams-nav-section" aria-labelledby="ams-nav-overview">
                <div class="ams-nav-section-label" id="ams-nav-overview">Overview</div>
                <button type="button" data-page="dashboard">
                    <span class="ams-nav-icon" data-icon="layout-dashboard"></span>
                    <span class="ams-nav-text">Dashboard</span>
                </button>
            </section>

            <?php if ($is_staff): ?>
                <?php $is_team_lead = !empty($module_user['is_team_lead']) || strtolower((string) ($module_user['role'] ?? '')) === 'operator'; ?>
                <section class="ams-nav-section" aria-labelledby="ams-nav-self-service">
                    <div class="ams-nav-section-label" id="ams-nav-self-service">Self Service</div>
                    <button type="button" data-page="request-assets"><span class="ams-nav-icon" data-icon="package-plus"></span><span class="ams-nav-text">Request Assets</span></button>
                    <?php if ($is_team_lead): ?>
                    <button type="button" data-page="team-requests"><span class="ams-nav-icon" data-icon="users"></span><span class="ams-nav-text">Team Requests</span></button>
                    <?php endif; ?>
                    <button type="button" data-page="my-assets"><span class="ams-nav-icon" data-icon="laptop"></span><span class="ams-nav-text">My Assets</span></button>
                </section>

                <section class="ams-nav-section" aria-labelledby="ams-nav-services">
                    <div class="ams-nav-section-label" id="ams-nav-services">Asset Services</div>
                    <button type="button" data-page="transfer-request"><span class="ams-nav-icon" data-icon="arrow-left-right"></span><span class="ams-nav-text">Transfer Request</span></button>
                    <button type="button" data-page="return-request"><span class="ams-nav-icon" data-icon="package-minus"></span><span class="ams-nav-text">Return Request</span></button>
                    <button type="button" data-page="renewal-and-repairs"><span class="ams-nav-icon" data-icon="wrench"></span><span class="ams-nav-text">Repairs &amp; Renewals</span></button>
                    <button type="button" data-page="damage-loss"><span class="ams-nav-icon" data-icon="shield-alert"></span><span class="ams-nav-text">Damage &amp; Loss</span></button>
                    <?php if (!empty($module_user['can_manage_disposal'])): ?>
                    <button type="button" data-page="disposal"><span class="ams-nav-icon" data-icon="trash-2"></span><span class="ams-nav-text">Disposal</span></button>
                    <?php endif; ?>
                </section>

                <section class="ams-nav-section" aria-labelledby="ams-nav-account">
                    <div class="ams-nav-section-label" id="ams-nav-account">Account</div>
                    <button type="button" data-page="exit-clearance"><span class="ams-nav-icon" data-icon="door-open"></span><span class="ams-nav-text">Exit Clearance</span></button>
                    <button type="button" data-page="settings"><span class="ams-nav-icon" data-icon="settings"></span><span class="ams-nav-text">Settings</span></button>
                </section>
            <?php else: ?>
                <section class="ams-nav-section" aria-labelledby="ams-nav-custody">
                    <div class="ams-nav-section-label" id="ams-nav-custody">Requests &amp; Custody</div>
                    <button type="button" data-page="asset-requests"><span class="ams-nav-icon" data-icon="inbox"></span><span class="ams-nav-text">Asset Requests</span></button>
                    <button type="button" data-page="procurement"><span class="ams-nav-icon" data-icon="shopping-cart"></span><span class="ams-nav-text">Procurement</span></button>
                    <button type="button" data-page="asset-registration"><span class="ams-nav-icon" data-icon="barcode"></span><span class="ams-nav-text">Asset Registration</span></button>
                    <button type="button" data-page="assignments"><span class="ams-nav-icon" data-icon="user-check"></span><span class="ams-nav-text">Asset Assignment</span></button>
                    <button type="button" data-page="tracking"><span class="ams-nav-icon" data-icon="crosshair"></span><span class="ams-nav-text">Asset Tracking</span></button>
                </section>

                <section class="ams-nav-section" aria-labelledby="ams-nav-operations">
                    <div class="ams-nav-section-label" id="ams-nav-operations">Operations</div>
                    <button type="button" data-page="transfers"><span class="ams-nav-icon" data-icon="arrow-left-right"></span><span class="ams-nav-text">Transfers</span></button>
                    <button type="button" data-page="returns-recovery"><span class="ams-nav-icon" data-icon="package-minus"></span><span class="ams-nav-text">Returns &amp; Recovery</span></button>
                    <button type="button" data-page="renewal-and-repairs"><span class="ams-nav-icon" data-icon="wrench"></span><span class="ams-nav-text">Repairs &amp; Renewals</span></button>
                    <button type="button" data-page="maintenance"><span class="ams-nav-icon" data-icon="wrench"></span><span class="ams-nav-text">Maintenance</span></button>
                    <button type="button" data-page="incidents"><span class="ams-nav-icon" data-icon="shield-alert"></span><span class="ams-nav-text">Incidents</span></button>
                    <button type="button" data-page="disposal"><span class="ams-nav-icon" data-icon="trash-2"></span><span class="ams-nav-text">Disposal</span></button>
                    <button type="button" data-page="exit-clearance"><span class="ams-nav-icon" data-icon="door-open"></span><span class="ams-nav-text">Exit Clearance</span></button>
                </section>

                <section class="ams-nav-section" aria-labelledby="ams-nav-governance">
                    <div class="ams-nav-section-label" id="ams-nav-governance">Governance</div>
                    <button type="button" data-page="audits"><span class="ams-nav-icon" data-icon="clipboard-check"></span><span class="ams-nav-text">Asset Audits</span></button>
                    <button type="button" data-page="settings"><span class="ams-nav-icon" data-icon="settings"></span><span class="ams-nav-text">Settings</span></button>
                </section>
            <?php endif; ?>
        </nav>

    </aside>

    <button type="button" class="ams-sidebar-scrim" id="ams-sidebar-scrim" aria-label="Close navigation"></button>

    <section class="ams-shell">
        <header class="ams-topbar">
            <div class="ams-topbar-left">
                <button type="button" class="ams-icon-btn ams-menu" id="ams-menu" aria-label="Open navigation" aria-controls="ams-sidebar" aria-expanded="false">
                    <span data-icon="menu"></span>
                </button>
                <div class="ams-breadcrumb">
                    <strong id="ams-current-page"><?= ams_safe($initialPageLabel) ?></strong>
                </div>
            </div>
            <div class="ams-top-actions">
                <button type="button" class="ams-icon-btn" id="ams-theme" aria-label="Change theme" title="Toggle theme"><span data-icon="sun-moon"></span></button>

                <div class="ams-topbar-popover-wrap">
                    <button type="button" class="ams-icon-btn ams-notification-trigger" id="ams-notification-trigger" aria-label="Open notifications" aria-expanded="false" aria-controls="ams-notification-panel">
                        <span data-icon="bell"></span>
                        <span class="ams-notification-badge" id="ams-notification-badge" hidden>0</span>
                    </button>
                    <section class="ams-topbar-popover ams-notification-panel" id="ams-notification-panel" hidden aria-label="Notifications">
                        <header>
                            <div><strong>Notifications</strong><small id="ams-notification-summary">Operational updates</small></div>
                            <button type="button" class="ams-link-button" id="ams-notification-read-all">Mark all read</button>
                        </header>
                        <div class="ams-notification-list" id="ams-notification-list">
                            <div class="ams-notification-empty"><span data-icon="loader-circle"></span><p>Loading notifications…</p></div>
                        </div>
                        <footer><button type="button" data-page="settings" id="ams-notification-settings-link"><span data-icon="settings"></span>Notification settings</button></footer>
                    </section>
                </div>

                <div class="ams-topbar-popover-wrap ams-account-wrap">
                    <button type="button" class="ams-account-trigger" id="ams-account-trigger" aria-expanded="false" aria-controls="ams-account-panel">
                        <span class="ams-account-brand"><span data-icon="building-2"></span><strong id="ams-topbar-dept-role"><?= ams_safe($topbarContext) ?></strong></span>
                        <span class="ams-user-avatar"><?= ams_safe($userInitial) ?></span>
                        <span class="ams-account-user"><strong><?= ams_safe($userName !== '' ? $userName : 'User') ?></strong></span>
                        <span class="ams-account-chevron" data-icon="chevron-down"></span>
                    </button>
                    <section class="ams-topbar-popover ams-account-panel" id="ams-account-panel" hidden aria-label="Account and workspace">
                        <div class="ams-account-panel-head">
                            <span class="ams-user-avatar large"><?= ams_safe($userInitial) ?></span>
                            <div><strong><?= ams_safe($userName !== '' ? $userName : 'User') ?></strong><small><?= ams_safe($userEmail !== '' ? $userEmail : (string) ($module_user['role_label'] ?? 'Asset Management user')) ?></small></div>
                        </div>
                        <div class="ams-account-context">
                            <div><span data-icon="building-2"></span><span><small>Company</small><strong id="ams-account-company"><?= ams_safe($companyName) ?></strong></span></div>
                            <?php if ($userDepartment !== ''): ?><div><span data-icon="network"></span><span><small>Department</small><strong><?= ams_safe($userDepartment) ?></strong></span></div><?php endif; ?>
                            <?php if ($userBranch !== ''): ?><div><span data-icon="map-pin"></span><span><small>Branch</small><strong><?= ams_safe($userBranch) ?></strong></span></div><?php endif; ?>
                            <div><span data-icon="shield-check"></span><span><small>Access</small><strong><?= ams_safe($roleShort) ?></strong></span></div>
                        </div>
                        <footer><button type="button" data-page="settings" id="ams-account-settings"><span data-icon="settings"></span>Open settings</button></footer>
                    </section>
                </div>
            </div>
        </header>
        <main id="ams-content" data-active-page="<?= ams_safe($active_page) ?>" data-ams-bootstrapped="<?= !empty($initial_page_html) ? '1' : '0' ?>">
            <?php if (!empty($initial_page_html)): ?>
                <?= $initial_page_html ?>
            <?php else: ?>
                <div class="ams-loader" role="status" aria-live="polite"><span></span><strong>Loading workspace</strong><small>Preparing your asset operations view…</small></div>
            <?php endif; ?>
        </main>
    </section>
</div>
<div class="ams-toast-region" id="ams-toasts" aria-live="polite"></div>
<script>
window.AMS={
  brandId:<?= (int)$brand_id ?>,
  userId:<?= (int)($module_user['id']??0) ?>,
  role:<?= json_encode($module_user['role']??'viewer') ?>,
  isStaff:<?= $is_staff?'true':'false' ?>,
  isTeamLead:<?= (!empty($module_user['is_team_lead']) || strtolower((string)($module_user['role']??''))==='operator')?'true':'false' ?>,
  canManageDisposal:<?= !empty($module_user['can_manage_disposal'])?'true':'false' ?>,
  hasFinance:<?= !empty($has_finance)?'true':'false' ?>,
  financeState:<?= json_encode((string) ($financeCapability['state'] ?? 'unknown')) ?>,
  financeUnknown:<?= !empty($financeCapability['unknown']) ? 'true' : 'false' ?>,
  amsFinanceFallback:<?= !empty($financeCapability['ams_fallback_ok']) ? 'true' : 'false' ?>,
  financeMessage:<?= json_encode((string) ($financeCapability['message'] ?? '')) ?>,
  brandLabel:<?= json_encode($brandLabel) ?>,
  companyName:<?= json_encode($companyName) ?>,
  logoUrl:<?= json_encode($logoUrl) ?>,
  productTitle:<?= json_encode($productTitle) ?>,
  departmentName:<?= json_encode($userDepartment) ?>,
  roleShort:<?= json_encode($roleShort) ?>,
  userName:<?= json_encode($userName) ?>,
  adminUrl:<?= json_encode(site_url('asset-management/admin')) ?>,
  pageUrl:<?= json_encode(site_url('asset-management/admin/page')) ?>,
  api:<?= json_encode(ams_api_url()) ?>,
  csrfName:<?= json_encode(function_exists('csrf_token')?csrf_token():'') ?>,
  csrfHash:<?= json_encode(function_exists('csrf_hash')?csrf_hash():'') ?>
};
</script>
<script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"></script>
<script>
(function () {
  'use strict';

  var content = document.getElementById('ams-content');
  var page = content ? String(content.getAttribute('data-active-page') || 'dashboard') : 'dashboard';
  var navPage = page.indexOf('procurement') === 0 ? 'procurement' : page;
  document.querySelectorAll('.ams-nav [data-page]').forEach(function (button) {
    var active = button.getAttribute('data-page') === navPage;
    button.classList.toggle('active', active);
    if (active) button.setAttribute('aria-current', 'page');
    else button.removeAttribute('aria-current');
  });
  document.querySelectorAll('.ams-nav-section').forEach(function (section) {
    section.classList.toggle('has-active', !!section.querySelector('[aria-current="page"]'));
  });

  if (window.lucide) return;

  var icons = {
    'boxes':'<path d="m12 2 8 4.5v9L12 20l-8-4.5v-9L12 2Z"/><path d="m4.5 6.5 7.5 4 7.5-4M12 10.5V20"/>',
    'panel-left-close':'<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16m6-5-3-3 3-3"/>',
    'panel-left-open':'<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16m3-5 3-3-3-3"/>',
    'x':'<path d="m6 6 12 12M18 6 6 18"/>',
    'layout-dashboard':'<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
    'package-plus':'<path d="m12 2 8 4.5v9L12 20l-8-4.5v-9L12 2Z"/><path d="m4.5 6.5 7.5 4 7.5-4M12 10.5V20m5-1v-4m-2 2h4"/>',
    'users':'<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
    'laptop':'<rect x="4" y="5" width="16" height="11" rx="1"/><path d="M2 19h20"/>',
    'arrow-left-right':'<path d="M8 7h12m-3-3 3 3-3 3M16 17H4m3-3-3 3 3 3"/>',
    'package-minus':'<path d="m12 2 8 4.5v9L12 20l-8-4.5v-9L12 2Z"/><path d="m4.5 6.5 7.5 4 7.5-4M12 10.5V20m3-3h4"/>',
    'wrench':'<path d="M14.7 6.3a4 4 0 0 0-5-5L12 3.6 9.6 6 7.3 3.7a4 4 0 0 0 5 5L4 17l3 3 7.7-8.3a4 4 0 0 0 5-5L17.4 9 15 6.6l2.3-2.3"/>',
    'shield-alert':'<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="M12 8v4m0 4h.01"/>',
    'trash-2':'<path d="M3 6h18M8 6V4h8v2m-9 0 1 14h8l1-14M10 10v6m4-6v6"/>',
    'door-open':'<path d="M13 4h7v16h-7M4 4h9v16H4zM9 12h.01"/><path d="M20 12h2"/>',
    'settings':'<circle cx="12" cy="12" r="3"/><path d="M12 2v3m0 14v3M2 12h3m14 0h3M4.9 4.9 7 7m10 10 2.1 2.1M19.1 4.9 17 7M7 17l-2.1 2.1"/>',
    'inbox':'<path d="M4 5h16v14H4zM4 12h5l2 3h2l2-3h5"/>',
    'shopping-cart':'<circle cx="9" cy="20" r="1"/><circle cx="18" cy="20" r="1"/><path d="M3 4h2l2.5 11h10L20 8H6"/>',
    'barcode':'<path d="M3 5v14M7 5v14M10 5v14M14 5v14M17 5v14M21 5v14"/>',
    'user-check':'<path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><path d="m16 11 2 2 4-4"/>',
    'crosshair':'<circle cx="12" cy="12" r="7"/><path d="M12 2v4m0 12v4M2 12h4m12 0h4"/>',
    'clipboard-check':'<path d="M9 4h6l1 2h3v15H5V6h3l1-2Z"/><path d="m9 13 2 2 4-4"/>',
    'menu':'<path d="M4 7h16M4 12h16M4 17h16"/>',
    'sun-moon':'<circle cx="8" cy="8" r="3"/><path d="M8 2V1m0 14v-1M2 8H1m14 0h-1M3.8 3.8 3 3m9.2.8L13 3M3.8 12.2 3 13m14-1a6 6 0 1 0 6 6 5 5 0 0 1-6-6Z"/>',
    'sun':'<circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/>',
    'moon':'<path d="M21 12.8A8.5 8.5 0 1 1 11.2 3 6.5 6.5 0 0 0 21 12.8Z"/>',
    'bell':'<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/>',
    'building-2':'<path d="M3 21h18M6 21V4h9v17m3 0V9h3M9 8h2m-2 4h2m-2 4h2"/>',
    'network':'<rect x="9" y="2" width="6" height="5" rx="1"/><rect x="2" y="17" width="6" height="5" rx="1"/><rect x="16" y="17" width="6" height="5" rx="1"/><path d="M12 7v5m-7 5v-2h14v2"/>',
    'chevron-down':'<path d="m6 9 6 6 6-6"/>',
    'loader-circle':'<path d="M21 12a9 9 0 1 1-6.2-8.56"/>',
    'map-pin':'<path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2"/>',
    'shield-check':'<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/>',
    'refresh-cw':'<path d="M20 6v5h-5M4 18v-5h5"/><path d="M6.1 9a7 7 0 0 1 11.7-2.6L20 11M4 13l2.2 4.6A7 7 0 0 0 18 15"/>',
    'rotate-ccw':'<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/>',
    'search':'<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
    'cloud':'<path d="M17.5 19H7a5 5 0 1 1 1-9.9A7 7 0 0 1 21 12a4 4 0 0 1-3.5 7Z"/>',
    'box':'<path d="m12 2 8 4.5v9L12 20l-8-4.5v-9L12 2Z"/><path d="m4.5 6.5 7.5 4 7.5-4M12 10.5V20"/>'
  };

  function renderIcon(element) {
    var name = element && element.getAttribute ? element.getAttribute('data-icon') : '';
    if (!name || !icons[name]) return;
    element.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' + icons[name] + '</svg>';
  }

  function renderKnownIcons(scope) {
    if (scope && scope.nodeType === 1 && scope.matches && scope.matches('[data-icon]')) renderIcon(scope);
    (scope || document).querySelectorAll('[data-icon]').forEach(renderIcon);
  }

  renderKnownIcons(document);
  if (typeof MutationObserver === 'function') {
    new MutationObserver(function (changes) {
      changes.forEach(function (change) {
        if (change.type === 'attributes') renderIcon(change.target);
        change.addedNodes.forEach(function (node) {
          if (node.nodeType === 1) renderKnownIcons(node);
        });
      });
    }).observe(document.body, {subtree:true,childList:true,attributes:true,attributeFilter:['data-icon']});
  }
})();
</script>
<?php
$amsJsV = static function ($rel) {
    $path = rtrim(str_replace('\\', '/', FCPATH), '/') . '/' . ltrim(str_replace('\\', '/', $rel), '/');
    $mtime = is_file($path) ? (int) filemtime($path) : time();
    return base_url($rel) . '?v=' . $mtime;
};
$amsModuleUrl = static function ($file) use ($amsJsV) {
    return $amsJsV('AssetManagementAssets/js/' . ltrim($file, '/'));
};
?>
<script>
window.AMS = window.AMS || {};
window.AMS.pageModules = {
  dashboard: <?= json_encode(array($amsModuleUrl('admin-dashboard.js'), $amsModuleUrl('staff-dashboard.js'), $amsModuleUrl('ams-request-assets.js'))) ?>,
  'request-assets': <?= json_encode(array($amsModuleUrl('ams-request-assets.js'))) ?>,
  'team-requests': <?= json_encode(array($amsModuleUrl('ams-rr-workflow.js'), $amsModuleUrl('ams-team-requests.js'))) ?>,
  'my-assets': <?= json_encode(array($amsModuleUrl('ams-my-assets.js'))) ?>,
  'transfer-request': <?= json_encode(array($amsModuleUrl('ams-transfers.js'))) ?>,
  'return-request': <?= json_encode(array($amsModuleUrl('ams-returns.js'))) ?>,
  'returns-recovery': <?= json_encode(array($amsModuleUrl('ams-returns.js'))) ?>,
  'renewal-and-repairs': <?= json_encode(array($amsModuleUrl('ams-ops.js'), $amsModuleUrl('ams-lifecycle.js'), $amsModuleUrl('ams-rr-workflow.js'), $amsModuleUrl('ams-repairs-renewals.js'))) ?>,
  'damage-loss': <?= json_encode(array($amsModuleUrl('ams-incidents.js'))) ?>,
  incidents: <?= json_encode(array($amsModuleUrl('ams-incidents.js'))) ?>,
  'exit-clearance': <?= json_encode(array($amsModuleUrl('ams-ops.js'))) ?>,
  settings: <?= json_encode(array($amsModuleUrl('ams-settings.js'))) ?>,
  'asset-requests': <?= json_encode(array($amsModuleUrl('ams-asset-requests.js'), $amsModuleUrl('ams-request-assets.js'))) ?>,
  'finance-requests': <?= json_encode(array($amsModuleUrl('ams-request-tracking.js'))) ?>,
  procurement: <?= json_encode(array($amsModuleUrl('ams-procurement.js'))) ?>,
  'asset-registration': <?= json_encode(array($amsModuleUrl('ams-asset-registration.js'))) ?>,
  assignments: <?= json_encode(array($amsModuleUrl('ams-assignments.js'))) ?>,
  tracking: <?= json_encode(array($amsModuleUrl('ams-asset-tracking.js'))) ?>,
  transfers: <?= json_encode(array($amsModuleUrl('ams-transfers.js'))) ?>,
  maintenance: <?= json_encode(array($amsModuleUrl('ams-maint-cycles.js'), $amsModuleUrl('ams-lifecycle.js'))) ?>,
  disposal: <?= json_encode(array($amsModuleUrl('ams-disposal.js'))) ?>,
  audits: <?= json_encode(array($amsModuleUrl('ams-audits.js'))) ?>
};
</script>
<script src="<?= $amsJsV('AssetManagementAssets/js/ams-status.js') ?>"></script>
<script src="<?= $amsJsV('AssetManagementAssets/js/ams-notifications.js') ?>"></script>
<script src="<?= $amsJsV('AssetManagementAssets/js/asset-management.js') ?>"></script>
</body>
</html>
