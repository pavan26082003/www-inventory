<?php

if (!function_exists('sales_e')) {
  function sales_e($value)
  {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
  }
}

$sales_context = (isset($sales_context) && is_array($sales_context)) ? $sales_context : array();
$appusername = $appusername ?? ($sales_context['display_name'] ?? ($login_user->first_name ?? 'Admin'));
$brand_name = trim((string) ($brand_name ?? ($sales_context['brand_name'] ?? 'Sales & CRM')));
$brand_code = trim((string) ($brand_code ?? ($sales_context['brand_code'] ?? 'CRM')));
$role_name = trim((string) ($role_name ?? ($sales_context['role_name'] ?? 'CRM Admin')));
$page_title = $page_title ?? ($brand_name !== '' ? $brand_name : 'Sales & CRM');
$user_photo_url = trim((string) ($user_photo_url ?? ($sales_context['profile_photo_url'] ?? '')));
$user_initial = strtoupper(substr(trim((string) $appusername) !== '' ? trim((string) $appusername) : 'A', 0, 1));
$asset_version = time();
$notifications = \App\Models\Sales\SalesDemoCatalog::notifications();
$unread = 0;
foreach ($notifications as $n) {
  if (!empty($n['unread'])) {
    $unread++;
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= sales_e($page_title); ?></title>
  <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
  <script>
    (function () {
      try {
        var m = localStorage.getItem('sales_theme_mode');
        m = (m === 'dark') ? 'dark' : 'light';
        document.documentElement.setAttribute('data-theme', m);
        document.documentElement.classList.toggle('dark', m === 'dark');
      } catch (e) {}
    })();
  </script>
  <link rel="stylesheet" href="<?= base_url('SALES_Assets/css/sales.css') . '?v=' . $asset_version; ?>">
  <link rel="stylesheet" href="<?= base_url('SALES_Assets/css/sales-modules.css') . '?v=' . $asset_version; ?>">
</head>
<body data-base-url="<?= sales_e(base_url()); ?>">
  <div class="sales-app" id="salesApp" data-space="crm">
    <nav class="sales-iconrail" aria-label="Workspaces">
      <a href="#dashboard" data-space="crm" data-route="dashboard" class="is-space is-crm is-active" title="CRM"><i data-lucide="house"></i></a>
      <a href="#integ-facebook" data-space="marketplace" data-route="integ-facebook" class="is-space is-market" title="Marketplace"><i data-lucide="shopping-bag"></i></a>
      <a href="#reports" data-space="analytics" data-route="reports" class="is-space is-analytics" title="Analytics"><i data-lucide="bar-chart-3"></i></a>
      <a href="#salesinbox" data-space="inbox" data-route="salesinbox" class="is-space is-inbox" title="SalesInbox"><i data-lucide="mail"></i></a>
      <a href="#social" data-space="social" data-route="social" class="is-space is-social" title="Social"><i data-lucide="share-2"></i></a>
      <a href="#projects" data-space="projects" data-route="projects" class="is-space is-projects" title="Projects"><i data-lucide="folder-kanban"></i></a>
      <div class="sales-iconrail-gap"></div>
      <a href="#settings" data-space="setup" data-route="settings" class="is-space is-setup" title="Setup"><i data-lucide="settings"></i></a>
      <button type="button" title="Account" data-sales-account><span class="sales-iconrail-avatar"><?= sales_e($user_initial); ?></span></button>
      <button type="button" title="Apps"><i data-lucide="layout-grid"></i></button>
    </nav>

    <aside class="sales-sidebar" id="salesSidebar" aria-label="Context navigation">
      <div data-space-panel="crm">
        <div class="sales-modules-head">
          <strong>Modules</strong>
          <i data-lucide="layers"></i>
        </div>
        <label class="sales-module-search">
          <i data-lucide="search"></i>
          <input type="search" placeholder="Search modules" data-module-search>
        </label>
        <nav class="sales-nav">
          <a href="#dashboard" class="sales-nav-link is-active" data-route="dashboard"><i data-lucide="house"></i><span>Home</span></a>
          <button type="button" class="sales-nav-parent is-open" data-group="sales" aria-expanded="true"><span>Sales</span><i data-lucide="chevron-down" class="chevron"></i></button>
          <div class="sales-nav-sub is-open" id="group-sales">
            <a href="#leads" data-route="leads">Leads</a>
            <a href="#contacts" data-route="contacts">Contacts</a>
            <a href="#accounts" data-route="accounts">Accounts</a>
            <a href="#deals" data-route="deals">Deals</a>
            <a href="#forecasts" data-route="forecasts">Forecasts</a>
            <a href="#documents" data-route="documents">Documents</a>
            <a href="#campaigns" data-route="campaigns">Campaigns</a>
          </div>
          <button type="button" class="sales-nav-parent" data-group="activities" aria-expanded="false"><span>Activities</span><i data-lucide="chevron-down" class="chevron"></i></button>
          <div class="sales-nav-sub" id="group-activities">
            <a href="#tasks" data-route="tasks">Tasks</a>
            <a href="#meetings" data-route="meetings">Meetings</a>
            <a href="#calls" data-route="calls">Calls</a>
            <a href="#follow-ups" data-route="follow-ups">Follow-ups</a>
          </div>
          <button type="button" class="sales-nav-parent" data-group="inventory" aria-expanded="false"><span>Inventory</span><i data-lucide="chevron-down" class="chevron"></i></button>
          <div class="sales-nav-sub" id="group-inventory">
            <a href="#products" data-route="products">Products</a>
            <a href="#price-books" data-route="price-books">Price Books</a>
            <a href="#quotes" data-route="quotes">Quotes</a>
            <a href="#orders" data-route="orders">Sales Orders</a>
            <a href="#purchase-orders" data-route="purchase-orders">Purchase Orders</a>
            <a href="#invoices" data-route="invoices">Invoices</a>
            <a href="#vendors" data-route="vendors">Vendors</a>
          </div>
          <button type="button" class="sales-nav-parent" data-group="support" aria-expanded="false"><span>Support</span><i data-lucide="chevron-down" class="chevron"></i></button>
          <div class="sales-nav-sub" id="group-support">
            <a href="#cases" data-route="cases">Cases</a>
            <a href="#solutions" data-route="solutions">Solutions</a>
          </div>
        </nav>
      </div>

      <div data-space-panel="marketplace" hidden>
        <div class="sales-modules-head">
          <strong>Marketplace</strong>
          <i data-lucide="store"></i>
        </div>
        <label class="sales-module-search">
          <i data-lucide="search"></i>
          <input type="search" placeholder="Search" data-module-search>
        </label>
        <nav class="sales-nav">
          <div class="sales-nav-label">Integrations</div>
          <a href="#integ-zoho" data-route="integ-zoho" class="sales-nav-link">Zoho</a>
          <a href="#integ-google" data-route="integ-google" class="sales-nav-link">Google</a>
          <a href="#integ-microsoft" data-route="integ-microsoft" class="sales-nav-link">Microsoft</a>
          <a href="#integ-extension" data-route="integ-extension" class="sales-nav-link">Extension Builder</a>
          <a href="#integ-facebook" data-route="integ-facebook" class="sales-nav-link">Facebook</a>
          <a href="#integ-linkedin" data-route="integ-linkedin" class="sales-nav-link">LinkedIn</a>
          <a href="#integ-tiktok" data-route="integ-tiktok" class="sales-nav-link">TikTok</a>
          <div class="sales-nav-label">Marketplace</div>
          <a href="#marketplace-all" data-route="marketplace-all" class="sales-nav-link">All</a>
          <a href="#marketplace-installed" data-route="marketplace-installed" class="sales-nav-link">Installed</a>
          <a href="#marketplace-updates" data-route="marketplace-updates" class="sales-nav-link">Updates</a>
        </nav>
      </div>

      <div data-space-panel="analytics" hidden>
        <div class="sales-modules-head"><strong>Analytics</strong></div>
        <nav class="sales-nav">
          <a href="#reports" data-route="reports" class="sales-nav-link">Reports</a>
          <a href="#analytics" data-route="analytics" class="sales-nav-link">Dashboards</a>
        </nav>
      </div>

      <div data-space-panel="inbox" hidden>
        <div class="sales-modules-head"><strong>SalesInbox</strong></div>
        <nav class="sales-nav">
          <a href="#salesinbox" data-route="salesinbox" class="sales-nav-link">Inbox</a>
          <a href="#visits" data-route="visits" class="sales-nav-link">Visits</a>
        </nav>
      </div>

      <div data-space-panel="social" hidden>
        <div class="sales-modules-head"><strong>Social</strong></div>
        <nav class="sales-nav">
          <a href="#social" data-route="social" class="sales-nav-link">Mentions</a>
        </nav>
      </div>

      <div data-space-panel="projects" hidden>
        <div class="sales-modules-head"><strong>Projects</strong></div>
        <nav class="sales-nav">
          <a href="#projects" data-route="projects" class="sales-nav-link">All projects</a>
        </nav>
      </div>

      <div data-space-panel="setup" hidden>
        <div class="sales-modules-head"><strong>Setup</strong></div>
        <nav class="sales-nav">
          <a href="#settings" data-route="settings" class="sales-nav-link">All setup</a>
          <a href="#workflow" data-route="workflow" class="sales-nav-link">Blueprint</a>
          <a href="#integrations" data-route="integrations" class="sales-nav-link">ERP connectors</a>
        </nav>
      </div>

      <div class="sales-sidebar-foot">
        <span>CRM Teamspace</span>
        <img src="<?= base_url('HRMS_Assets/images/EFactor-logo.svg') . '?v=' . $asset_version; ?>" alt="EFactor">
      </div>
    </aside>

    <div class="sales-backdrop" id="salesBackdrop"></div>

    <section class="sales-main">
      <header class="sales-topbar">
        <div class="sales-topbar-left">
          <button type="button" class="sales-menu-btn" id="salesMobileMenu" aria-label="Open menu"><i data-lucide="menu"></i></button>
        </div>

        <label class="sales-search" aria-label="Global search">
          <i data-lucide="search"></i>
          <input type="search" placeholder="Search leads, deals, accounts, quotes…" id="salesGlobalSearch">
        </label>

        <div class="sales-topbar-right">
          <button type="button" class="sales-theme-btn" id="salesThemeToggle" aria-pressed="false" aria-label="Toggle theme">
            <span data-theme-icon><i data-lucide="sun"></i></span>
            <span data-theme-label>Light</span>
          </button>

          <button type="button" class="sales-clock" aria-label="Current time">
            <i data-lucide="clock-3"></i>
            <span>
              <strong id="salesNowTime">—</strong>
              <small id="salesNowDate">—</small>
            </span>
          </button>

          <button type="button" class="sales-icon-btn" aria-label="Notifications" data-sales-notifications>
            <i data-lucide="bell"></i>
            <?php if ($unread > 0): ?><span class="dot"></span><?php endif; ?>
          </button>

          <button type="button" class="sales-userchip" data-sales-account aria-label="Account menu">
            <span class="sales-avatar">
              <?php if ($user_photo_url !== ''): ?>
                <img src="<?= sales_e($user_photo_url); ?>" alt="">
              <?php else: ?>
                <?= sales_e($user_initial); ?>
              <?php endif; ?>
            </span>
            <span class="sales-usercopy">
              <strong><?= sales_e($appusername); ?></strong>
              <small><?= sales_e($role_name); ?></small>
            </span>
            <i data-lucide="chevron-down"></i>
          </button>
        </div>
      </header>

      <div class="sales-container">
        <main class="sales-content" id="appContent"></main>
      </div>
    </section>
  </div>

  <div class="sales-popover" data-sales-notif-menu hidden>
    <div style="padding:14px 16px 8px;font-weight:760">Notifications</div>
    <?php foreach ($notifications as $note): ?>
      <div class="crm-feed-item" style="padding:12px 16px">
        <span class="crm-avatar t-<?= sales_e($note['tone']); ?>"><?= !empty($note['unread']) ? '•' : ''; ?></span>
        <div>
          <strong><?= sales_e($note['title']); ?></strong>
          <span><?= sales_e($note['body']); ?> · <?= sales_e($note['time']); ?></span>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="sales-popover" data-sales-account-menu hidden>
    <div class="crm-person" style="padding:16px">
      <span class="sales-avatar" style="width:46px;height:46px;border-radius:14px"><?= sales_e($user_initial); ?></span>
      <div>
        <strong><?= sales_e($appusername); ?></strong>
        <span><?= sales_e($role_name); ?></span>
      </div>
    </div>
        <a href="#settings" class="crm-list-item" style="margin:0 10px 10px">Setup</a>
  </div>

  <script>
    window.SALES_ADMIN = {
      baseUrl: "<?= sales_e(base_url()); ?>",
      endpoints: {
        page: "<?= sales_e(site_url('sales/admin/page')); ?>",
        context: "<?= sales_e(site_url('sales/admin/context')); ?>"
      },
      context: {
        userId: <?= (int) ($user_id ?? 0); ?>,
        brandId: <?= (int) ($brand_id ?? 0); ?>,
        appuser: "<?= sales_e($appusername); ?>",
        roleName: "<?= sales_e($role_name); ?>"
      }
    };
  </script>
  <script src="<?= base_url('SALES_Assets/js/sales.js') . '?v=' . $asset_version; ?>"></script>
</body>
</html>
