<?php
/**
 * Shared screen for Sales, CRM, and Home.
 * CRM and Home include this file.
 */
$asset_base = rtrim((string) ($asset_base ?? base_url('crm-sales-ui/assets')), '/') . '/';
$api_base = rtrim((string) ($api_base ?? site_url('api/v1/sales')), '/') . '/';
$crm_api_base = rtrim((string) ($crm_api_base ?? site_url('api/v1/crm')), '/') . '/';
$context = $sales_context ?? array();
$display = (string) ($appusername ?? ($context['display_name'] ?? 'User'));
$parts = preg_split('/\s+/', trim($display));
$initials = strtoupper(substr($parts[0] ?? 'U', 0, 1) . substr($parts[1] ?? '', 0, 1));
$assignedRoles = array();
if (!empty($context['roles']) && is_array($context['roles'])) {
    foreach ($context['roles'] as $r) {
        if (is_array($r)) {
            $label = (string) ($r['role_name'] ?? ($r['name'] ?? ($r['role_key'] ?? '')));
            $key = (string) ($r['role_key'] ?? ($r['key'] ?? ''));
        } else {
            $label = (string) $r;
            $key = '';
        }
        if ($label !== '') {
            $assignedRoles[] = array('role_name' => $label, 'role_key' => $key);
        }
    }
}
if (!$assignedRoles && !empty($role_name)) {
    $assignedRoles[] = array(
        'role_name' => (string) $role_name,
        'role_key' => (string) ($context['role_key'] ?? ''),
    );
}

$brandTitle = trim((string) ($context['brand_name'] ?? ''));
$brandCode = strtoupper(trim((string) ($context['factor_brand_id'] ?? ($context['brand_code'] ?? ''))));
if ($brandTitle !== '' && $brandCode !== '' && strtoupper($brandTitle) === $brandCode) {
    $brandTitle = '';
}
$companyDefaults = array(
    'name' => $brandTitle,
    'legal_name' => '',
    'brand' => $brandTitle,
    'email' => '',
    'phone' => '',
    'website' => '',
    'address' => '',
    'gstin' => '',
    'pan' => '',
    'tax_id' => '',
    'city' => '',
    'state' => '',
    'pincode' => '',
    'country' => '',
    'logo' => (string) ($context['brand_logo_url'] ?? ''),
);

$bootstrap = array(
    'apiBase' => $api_base,
    'crmApiBase' => $crm_api_base,
    'homeApiBase' => rtrim((string) ($home_api_base ?? site_url('api/v1/home')), '/') . '/',
    'context' => $context,
    'permissions' => array_values(array_unique(array_map('strval', (array) ($context['permissions'] ?? array())))),
    'role_keys' => array_values(array_unique(array_map('strval', (array) ($context['role_keys'] ?? array())))),
    'role_name' => (string) ($role_name ?? ($context['role_name'] ?? '')),
    'role_key' => (string) ($context['role_key'] ?? ''),
    'assigned_roles' => $assignedRoles,
    'access_scope' => (string) ($context['access_scope'] ?? 'own'),
    'modules' => array(
        'home' => !empty($context['modules']['home']),
        'crm' => !empty($context['modules']['crm']),
        'sales' => !empty($context['modules']['sales']),
    ),
    'is_admin' => !empty($context['is_admin']),
    'can_preview' => !empty($context['can_preview']),
    'preview_active' => !empty($context['preview_active']),
    'preview_role_key' => (string) ($context['preview_role_key'] ?? ''),
    'actual_role_key' => (string) ($context['actual_role_key'] ?? ($context['role_key'] ?? '')),
    'demo_mode' => !empty($context['demo_mode']),
    'csrf_header' => function_exists('csrf_header') ? (string) csrf_header() : 'X-CSRF-TOKEN',
    'csrf_hash' => function_exists('csrf_hash') ? (string) csrf_hash() : '',
    'instagram_diagnostics' => \Config\SalesInstagramConfig::DIAGNOSTICS_ENABLED === true,
    'company' => $companyDefaults,
    'user' => array(
        'id' => (int) ($user_id ?? ($context['user_id'] ?? 0)),
        'name' => $display,
        'email' => (string) ($context['email'] ?? ''),
        'role' => (string) ($role_name ?? ($context['role_name'] ?? 'Sales User')),
        'role_key' => (string) ($context['role_key'] ?? ''),
        'initials' => $initials !== '' ? $initials : 'U',
        'photo' => (string) ($user_photo_url ?? ''),
    ),
);
$v = '20261127c';
$companyNameEsc = htmlspecialchars((string) $companyDefaults['name'], ENT_QUOTES, 'UTF-8');

$modHome = !empty($bootstrap['modules']['home']);
$modCrm = !empty($bootstrap['modules']['crm']);
$modSales = !empty($bootstrap['modules']['sales']);
if (!$modHome && !$modCrm && !$modSales) {
    $modSales = true; // never leave the shell with zero modules when access was granted
}
$defaultHash = !empty($default_hash)
    ? (string) $default_hash
    : ($modHome ? '#home' : ($modSales ? '#sales/dashboard' : '#crm/dashboard'));

$searchPlaceholder = 'Search';
if ($modCrm && $modSales) {
    $searchPlaceholder = 'Search leads, deals, quotations, customers, orders…';
} elseif ($modCrm) {
    $searchPlaceholder = 'Search leads, accounts, contacts, opportunities…';
} else {
    $searchPlaceholder = 'Search opportunities, quotations, customers, orders, invoices…';
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= esc($page_title ?? 'EFACTOR · Workspace') ?></title>
  <script>
    (function () {
      var d = { theme: "light", accent: "blue", density: "comfortable", radius: "soft", motion: "full", header: "glass", contrast: "standard", accentHex: "#1a73e8" };
      try { var s = JSON.parse(localStorage.getItem("sc_appearance") || "null"); if (s) Object.assign(d, s); }
      catch (e) {}
      if (!localStorage.getItem("sc_appearance") && localStorage.getItem("sc_theme")) d.theme = localStorage.getItem("sc_theme");
      var theme = d.theme === "system"
        ? (window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light")
        : d.theme;
      var r = document.documentElement;
      r.setAttribute("data-theme", theme);
      r.setAttribute("data-theme-pref", d.theme);
      r.setAttribute("data-accent", d.accent || "blue");
      r.setAttribute("data-density", d.density || "comfortable");
      r.setAttribute("data-radius", d.radius || "soft");
      r.setAttribute("data-motion", d.motion || "full");
      r.setAttribute("data-header", d.header || "glass");
      r.setAttribute("data-contrast", d.contrast || "standard");
      r.style.setProperty("--brand-custom", d.accentHex || "#1a73e8");
    })();
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= esc($asset_base) ?>css/app.css?v=<?= esc($v) ?>">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
  <link rel="stylesheet" href="<?= esc(base_url('TrackingAssets/css/tracking-sales-ui.css')) ?>?v=<?= esc($v) ?>">
  <script src="https://unpkg.com/lucide@latest"></script>
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  <script src="<?= esc(base_url('TrackingAssets/js/tracking-map.js')) ?>?v=<?= esc($v) ?>"></script>
  <script src="<?= esc(base_url('TrackingAssets/js/tracking-sales-ui.js')) ?>?v=<?= esc($v) ?>"></script>
  <script src="<?= esc(base_url('TrackingAssets/js/tracking-offline-queue.js')) ?>?v=<?= esc($v) ?>"></script>
  <script src="<?= esc(base_url('TrackingAssets/js/tracking-client.js')) ?>?v=<?= esc($v) ?>"></script>
  <script src="<?= esc(base_url('TrackingAssets/js/tracking-proof.js')) ?>?v=<?= esc($v) ?>"></script>
  <script>window.SALES_BOOTSTRAP = <?= json_encode($bootstrap) ?>;</script>
</head>
<body>
  <div class="app">
    <aside class="sidebar" id="sidebar"></aside>

    <div class="workspace">
      <header class="topbar">
        <button type="button" class="top-brand" id="companyLogoBtn" title="Company details" data-action="open-company">
          <span class="mark">E</span>
          <span class="top-brand-text"><span id="topCompanyName"><?= $companyNameEsc ?></span> · <span id="topModuleLabel">Workspace</span></span>
        </button>
        <nav class="module-tabs" id="moduleTabs" aria-label="Modules">
          <?php if ($modHome): ?>
            <a class="module-tab" href="#home" data-module="home">Home</a>
          <?php endif; ?>
          <?php if ($modCrm): ?>
            <a class="module-tab" href="#crm/dashboard" data-module="crm">CRM</a>
          <?php endif; ?>
          <?php if ($modSales): ?>
            <a class="module-tab" href="#sales/dashboard" data-module="sales">Sales</a>
          <?php endif; ?>
        </nav>
        <div class="search-wrap">
          <i data-lucide="search" class="search-ico"></i>
          <input id="globalSearch" placeholder="<?= esc($searchPlaceholder) ?>">
          <div class="search-results" id="searchResults"></div>
        </div>
        <div class="top-actions">
          <div class="dropdown">
            <button class="btn btn-primary btn-sm" id="createBtn"><i data-lucide="plus"></i> <span class="create-label">Create</span></button>
            <div class="menu" id="createMenu"></div>
          </div>
          <div class="dropdown bell-wrap">
            <button class="icon-btn" id="bellBtn" title="Notifications" aria-label="Notifications">
              <i data-lucide="bell"></i>
              <span class="bell-badge" id="bellBadge">0</span>
            </button>
            <div class="menu notif-panel" id="notifMenu" role="menu" aria-label="Notifications"></div>
          </div>
          <a class="icon-btn" href="#settings/appearance" title="Appearance"><i data-lucide="palette"></i></a>
          <button class="icon-btn" id="themeBtn" data-action="theme" title="Switch theme"><i data-lucide="moon"></i></button>
          <a class="user-chip" id="userProfileBtn" href="#settings/profile" title="My Profile">
            <span class="avatar"><?= esc($initials) ?></span>
            <span class="user-chip-copy">
              <strong><?= esc($display) ?></strong>
            </span>
          </a>
        </div>
      </header>

      <div class="overlay-nav" id="navOverlay"></div>
      <main class="main">
        <div class="page" id="page"></div>
      </main>
    </div>
  </div>

  <div class="company-popover" id="companyPopover" hidden>
    <div class="company-popover-card" role="dialog" aria-label="Company details">
      <div class="company-popover-head">
        <div>
          <div class="page-sub">Company details</div>
          <strong id="companyPopName"><?= $companyNameEsc ?></strong>
        </div>
        <button type="button" class="icon-btn" data-action="close-company" title="Close"><i data-lucide="x"></i></button>
      </div>
      <div class="company-popover-body" id="companyPopBody"></div>
      <div class="company-popover-foot">
        <a class="btn btn-sm btn-primary" href="#settings/company"><i data-lucide="building-2"></i> Company details</a>
      </div>
    </div>
  </div>

  <div class="modal-back" id="modalBack"></div>
  <div class="drawer-back" id="drawerBack"></div>
  <aside class="drawer" id="drawer"></aside>
  <div class="toast-wrap" id="toasts"></div>

  <script src="<?= esc($asset_base) ?>js/data.js?v=<?= esc($v) ?>"></script>
  <script src="<?= esc($asset_base) ?>js/api-adapter.js?v=<?= esc($v) ?>"></script>
  <script src="<?= esc($asset_base) ?>js/ui.js?v=<?= esc($v) ?>"></script>
  <script src="<?= esc($asset_base) ?>js/journey.js?v=<?= esc($v) ?>"></script>
  <?php if ($modSales || $modHome): ?>
  <script src="<?= esc($asset_base) ?>js/sales.js?v=<?= esc($v) ?>"></script>
  <script src="<?= esc($asset_base) ?>js/sales-employee-directory.js?v=<?= esc($v) ?>"></script>
  <?php endif; ?>
  <?php if ($modCrm || $modHome): ?>
  <script src="<?= esc($asset_base) ?>js/crm.js?v=<?= esc($v) ?>"></script>
  <script src="<?= esc($asset_base) ?>js/crm-config.js?v=<?= esc($v) ?>"></script>
  <script src="<?= esc($asset_base) ?>js/crm-workspace.js?v=<?= esc($v) ?>"></script>
  <script src="<?= esc($asset_base) ?>js/crm-field-tracking.js?v=<?= esc($v) ?>"></script>
  <?php endif; ?>
  <?php if ($modHome): ?>
  <script src="<?= esc($asset_base) ?>js/home.js?v=<?= esc($v) ?>"></script>
  <?php endif; ?>
  <script src="<?= esc($asset_base) ?>js/reports.js?v=<?= esc($v) ?>"></script>
  <script src="<?= esc($asset_base) ?>js/app.js?v=<?= esc($v) ?>"></script>
  <script src="<?= esc($asset_base) ?>js/enterprise-ops.js?v=<?= esc($v) ?>"></script>
  <?php if ($modCrm || $modHome): ?>
  <?php if (\Config\SalesInstagramConfig::DIAGNOSTICS_ENABLED === true): ?>
  <script src="<?= esc($asset_base) ?>js/instagram-diagnostics.js?v=<?= esc($v) ?>"></script>
  <?php endif; ?>
  <script src="<?= esc($asset_base) ?>js/crm-workflows.js?v=<?= esc($v) ?>"></script>
  <script src="<?= esc($asset_base) ?>js/poster-studio.js?v=<?= esc($v) ?>"></script>
  <script src="<?= esc($asset_base) ?>js/campaigns.js?v=<?= esc($v) ?>"></script>
  <script src="<?= esc($asset_base) ?>js/instagram-posts.js?v=<?= esc($v) ?>"></script>
  <script src="<?= esc($asset_base) ?>js/social-integrations.js?v=<?= esc($v) ?>"></script>
  <?php endif; ?>
  <script src="<?= esc($asset_base) ?>js/table-columns.js?v=<?= esc($v) ?>"></script>
  <script src="<?= esc($asset_base) ?>js/calendar.js?v=<?= esc($v) ?>"></script>
  <script>
    // Live CRM/Sales APIs by default; demo seeds remain when bootstrap.demo_mode is true.
    window.SC_MOCK_JOURNEY = !!(window.SALES_BOOTSTRAP && SALES_BOOTSTRAP.demo_mode);
    window.SC_DEFAULT_HASH = <?= json_encode($defaultHash) ?>;
  </script>
  <script>
    document.getElementById("createBtn").addEventListener("click", function (e) {
      e.stopPropagation();
      SC.toggleMenu("createMenu");
    });
    document.getElementById("bellBtn").addEventListener("click", function (e) {
      e.stopPropagation();
      SC.openNotifications();
    });
    document.getElementById("navOverlay").addEventListener("click", function () {
      document.getElementById("sidebar").classList.remove("mobile-open");
      this.classList.remove("open");
    });
    document.getElementById("sidebar").addEventListener("click", function (e) {
      if (e.target.closest("#collapseSide")) {
        e.preventDefault();
        e.stopPropagation();
        SC.toggleSidebarCollapse();
      }
    });
    document.addEventListener("click", function (e) {
      var pop = document.getElementById("companyPopover");
      if (!pop || pop.hidden) return;
      if (e.target.closest("#companyPopover") || e.target.closest("#companyLogoBtn")) return;
      pop.hidden = true;
    });
  </script>
</body>
</html>
