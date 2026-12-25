<?php
$user_id = $login_user->id ?? 0;
$appusername = $appusername ?? '';
$safe_user_id = urlencode((string) $user_id);
$encoded_username = urlencode((string) $appusername);

$ef_applications = [
    [
        'id' => 'grid',
        'order' => 1,
        'title' => 'GRID',
        'description' => 'Manage your QR codes and smart links',
        'url' => 'https://efactor.tech/efactor_visiting_profile.php?user_id=' . $safe_user_id,
        'icon' => 'fa-grip',
        'tone' => 'blue',
        'category' => 'operations',
        'pinned' => true,
        'external' => true,
    ],
    [
        'id' => 'visiting-card',
        'order' => 2,
        'title' => 'Visiting Card Studio',
        'description' => 'Create and manage digital visiting cards',
        'url' => 'https://efactor.tech/visiting_card_studio.php?user_id=' . $safe_user_id,
        'icon' => 'fa-id-card',
        'tone' => 'purple',
        'category' => 'sales',
        'pinned' => true,
        'external' => true,
    ],
    [
        'id' => 'restaurant',
        'order' => 3,
        'title' => 'Restaurant',
        'description' => 'Manage menu, orders, and restaurant settings',
        'url' => base_url('restaurant-system/main') . '?user_id=' . $safe_user_id . '&appuser=' . $encoded_username,
        'icon' => 'fa-utensils',
        'tone' => 'orange',
        'category' => 'operations',
        'pinned' => true,
    ],
    [
        'id' => 'hrms',
        'order' => 4,
        'title' => 'HRMS',
        'description' => 'Launch HRMS, employee management, leave tracking and payroll dashboard',
        'url' => site_url('hrms/admin') . '?user_id=' . $safe_user_id . '&appuser=' . $encoded_username,
        'icon' => 'fa-users-gear',
        'tone' => 'green',
        'category' => 'people',
        'pinned' => true,
    ],
    [
        'id' => 'inventory',
        'order' => 5,
        'title' => 'Inventory Management',
        'description' => 'Manage stock, warehouses, transfers, and inventory reports',
        'url' => site_url('inventory') . '?user_id=' . $safe_user_id . '&appuser=' . $encoded_username,
        'icon' => 'fa-warehouse',
        'tone' => 'blue',
        'category' => 'operations',
        'pinned' => true,
    ],
    [
        'id' => 'procurement',
        'order' => 6,
        'title' => 'Procurement',
        'description' => 'Launch requisitions, approvals, vendors, RFQ, purchase orders and invoices',
        'url' => site_url('procurement/admin') . '?user_id=' . $safe_user_id . '&appuser=' . $encoded_username,
        'icon' => 'fa-cart-shopping',
        'tone' => 'purple',
        'category' => 'operations',
        'pinned' => false,
    ],
    [
        'id' => 'sales',
        'order' => 7,
        'title' => 'Sales',
        'description' => 'Manage inquiries, opportunities, quotations, orders and collections',
        'url' => site_url('sales/admin') . '?user_id=' . $safe_user_id . '&appuser=' . $encoded_username,
        'icon' => 'fa-chart-line',
        'tone' => 'orange',
        'category' => 'sales',
        'pinned' => false,
    ],
    [
        'id' => 'asset-management',
        'order' => 8,
        'title' => 'Asset Management',
        'description' => 'Manage asset requests, registration, assignments, transfers, maintenance and audits',
        'url' => site_url('asset-management/admin') . '?user_id=' . $safe_user_id . '&appuser=' . $encoded_username,
        'icon' => 'fa-boxes-stacked',
        'tone' => 'teal',
        'category' => 'operations',
        'pinned' => false,
    ],
    [
        'id' => 'finance',
        'order' => 9,
        'title' => 'Accounting & Finance',
        'description' => 'Manage vouchers, ledgers, reports, requests, and finance approvals',
        'url' => site_url('finance/main') . '?user_id=' . $safe_user_id . '&appuser=' . $encoded_username,
        'icon' => 'fa-calculator',
        'tone' => 'blue',
        'category' => 'management',
        'pinned' => true,
    ],
    [
        'id' => 'dms',
        'order' => 10,
        'title' => 'Document Management System',
        'description' => 'Manage documents, versions, approvals, e-signatures, sharing, and audit logs',
        'url' => site_url('dms') . '?user_id=' . $safe_user_id . '&appuser=' . $encoded_username,
        'icon' => 'fa-folder-open',
        'tone' => 'purple',
        'category' => 'management',
        'pinned' => true,
    ],
    [
        'id' => 'project-management',
        'order' => 10,
        'title' => 'Project Management',
        'description' => 'Plan projects, tasks, milestones, and work progress',
        'url' => site_url('project-management/admin') . '?user_id=' . $safe_user_id . '&appuser=' . $encoded_username,
        'icon' => 'fa-diagram-project',
        'tone' => 'teal',
        'category' => 'management',
        'pinned' => false,
    ],
    [
        'id' => 'production',
        'order' => 11,
        'title' => 'Production Management',
        'description' => 'Manage brands, products, models, versions, batches and item tracking',
        'url' => base_url('production-management/production'),
        'icon' => 'fa-industry',
        'tone' => 'blue',
        'category' => 'operations',
        'pinned' => false,
    ],
    [
        'id' => 'manufacturing',
        'order' => 12,
        'title' => 'Manufacturing',
        'description' => 'Planning, BOM, MRP, production orders, shop floor, quality and costing',
        'url' => site_url('manufacturing') . '?user_id=' . $safe_user_id . '&appuser=' . $encoded_username,
        'icon' => 'fa-gears',
        'tone' => 'green',
        'category' => 'operations',
        'pinned' => true,
    ],
    [
        'id' => 'workhive',
        'order' => 13,
        'title' => 'WorkHive',
        'description' => 'Attendance, work management, tasks, projects and employee productivity',
        'url' => base_url('work-hive/access'),
        'icon' => 'fa-briefcase',
        'tone' => 'green',
        'category' => 'people',
        'pinned' => false,
        'external' => true,
    ],
    [
        'id' => 'attendance',
        'order' => 14,
        'title' => 'Attendance',
        'description' => 'Launch attendance, face logs, employees and payroll dashboard',
        'url' => site_url('attendance/admin'),
        'icon' => 'fa-user-check',
        'tone' => 'blue',
        'category' => 'people',
        'pinned' => false,
    ],
    [
        'id' => 'efactor-id',
        'order' => 15,
        'title' => 'Efactor ID Assignment',
        'description' => 'Assign and manage Efactor IDs for users and modules',
        'url' => site_url('items/efactor_phase1'),
        'icon' => 'fa-id-badge',
        'tone' => 'purple',
        'category' => 'management',
        'pinned' => false,
    ],
    [
        'id' => 'efactor-testing',
        'order' => 16,
        'title' => 'Efactor Testing',
        'description' => 'Open Efactor testing configuration and validation tools',
        'url' => site_url('items/modal_config'),
        'icon' => 'fa-vial',
        'tone' => 'blue',
        'category' => 'management',
        'pinned' => false,
    ],
    [
        'id' => 'taglink',
        'order' => 17,
        'title' => 'TagLink',
        'description' => 'Manage smart tags, linked items, QR mapping and tracking connections',
        'url' => base_url('taglink'),
        'icon' => 'fa-tags',
        'tone' => 'purple',
        'category' => 'utilities',
        'pinned' => false,
    ],
    [
        'id' => 'e-label',
        'order' => 18,
        'title' => 'e-label',
        'description' => 'Design and manage electronic display labels',
        'url' => site_url('e-label'),
        'icon' => 'fa-display',
        'tone' => 'orange',
        'category' => 'utilities',
        'pinned' => false,
    ],
    [
        'id' => 'control-center',
        'order' => 19,
        'title' => 'Control Center',
        'description' => 'Manage brands, branches, subscriptions, and module access',
        'url' => site_url('control-center'),
        'icon' => 'fa-sliders',
        'tone' => 'teal',
        'category' => 'management',
        'pinned' => true,
        'external' => true,
    ],
    [
        'id' => 'api-guide',
        'order' => 20,
        'title' => 'API Guide',
        'description' => 'Open the E-Factor Developer Portal and API documentation',
        'url' => site_url('api-guide'),
        'icon' => 'fa-code',
        'tone' => 'teal',
        'category' => 'management',
        'pinned' => true,
        'external' => true,
    ],
];

$tone_palette = [
    'blue' => ['#1478ea', '#0754c8'],
    'purple' => ['#9333ea', '#6b21a8'],
    'orange' => ['#f28a35', '#cc571d'],
    'green' => ['#21a875', '#087653'],
    'teal' => ['#14b8a6', '#0f766e'],
];

$category_labels = [
    'operations' => 'Operations',
    'people' => 'People',
    'sales' => 'Sales',
    'management' => 'Management',
    'utilities' => 'Utilities',
];

helper(array('dude_hub', 'control_center'));
$ef_show_control_center = isset($login_user) && is_object($login_user) && (int) ($login_user->id ?? 0) === 177;
if (!$ef_show_control_center) {
    $ef_applications = array_values(array_filter($ef_applications, static function ($app) {
        $appId = strtolower(trim((string) ($app['id'] ?? '')));
        $appUrl = strtolower((string) ($app['url'] ?? ''));
        $appTitle = strtolower(trim((string) ($app['title'] ?? '')));
        return $appId !== 'control-center'
            && $appId !== 'control_center'
            && $appTitle !== 'control center'
            && strpos($appUrl, 'control-center') === false;
    }));
}
$ef_api_guide = null;
foreach ($ef_applications as $ef_app_row) {
    if (strtolower(trim((string) ($ef_app_row['id'] ?? ''))) === 'api-guide') {
        $ef_api_guide = $ef_app_row;
        break;
    }
}
$ef_applications = dude_hub_filter_visible_apps($ef_applications, $login_user ?? null);
$ef_has_api_guide = false;
foreach ($ef_applications as $ef_app_row) {
    if (strtolower(trim((string) ($ef_app_row['id'] ?? ''))) === 'api-guide') {
        $ef_has_api_guide = true;
        break;
    }
}
if (!$ef_has_api_guide && is_array($ef_api_guide)) {
    $ef_applications[] = $ef_api_guide;
}
$ef_apps_json = json_encode($ef_applications, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES);
$tone_palette_json = json_encode($tone_palette, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
$category_labels_json = json_encode($category_labels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" media="print" onload="this.media='all'">

<div id="page-content" class="page-wrapper clearfix ef-apps-page">
    <main class="ef-apps-shell">
        <header class="ef-apps-top">
            <div class="ef-apps-top-copy">
                <p class="ef-apps-kicker">Workspace</p>
                <h1>Applications</h1>
                <p>Open the tools your team already uses. Pin the ones you need every day.</p>
            </div>
            <div class="ef-apps-top-tools">
                <label class="ef-apps-search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input id="efAppsSearch" type="search" placeholder="Search applications..." autocomplete="off">
                </label>
                <label class="ef-apps-category">
                    <select id="efAppsFilters" aria-label="Filter by category">
                        <option value="all">All categories</option>
                        <option value="operations">Operations</option>
                        <option value="people">People</option>
                        <option value="sales">Sales</option>
                        <option value="management">Management</option>
                        <option value="utilities">Utilities</option>
                    </select>
                </label>
                <button type="button" class="ef-apps-manage" id="efAppsManageBtn" aria-pressed="false">
                    <i class="fa-regular fa-star"></i> Manage
                </button>
                <div class="ef-apps-view-toggle" role="group" aria-label="View mode">
                    <button type="button" class="is-active" data-view="grid" aria-label="Grid view"><i class="fa-solid fa-grip"></i></button>
                    <button type="button" data-view="list" aria-label="List view"><i class="fa-solid fa-list"></i></button>
                </div>
            </div>
        </header>

        <div class="ef-apps-notice is-hidden" id="efAppsManageBanner">
            <span>Pinning is on. Click an app to pin or unpin it.</span>
            <button type="button" id="efAppsManageDoneBtn">Done</button>
        </div>

        <section class="ef-apps-dock" aria-labelledby="efAppsPinnedTitle">
            <div class="ef-apps-dock-head">
                <h2 id="efAppsPinnedTitle">Favorites</h2>
                <span>Pinned for quick launch</span>
            </div>
            <div class="ef-apps-dock-row" id="efAppsPinnedRow"></div>
        </section>

        <section class="ef-apps-workspace" id="efAppsCatalog">
            <div class="ef-apps-main">
                <div class="ef-apps-main-head">
                    <h2>Library</h2>
                    <span id="efAppsCount"><?php echo count($ef_applications); ?> applications</span>
                    <label class="ef-apps-sort">
                        <span>Sort</span>
                        <select id="efAppsSort" aria-label="Sort applications">
                            <option value="default">Recommended</option>
                            <option value="title-asc">Name A-Z</option>
                            <option value="title-desc">Name Z-A</option>
                        </select>
                    </label>
                </div>
                <div class="ef-apps-mosaic" id="efAppsMainGrid"></div>
                <div class="ef-apps-empty is-hidden" id="efAppsEmptyState">No applications match your search or filters.</div>
            </div>
        </section>
    </main>
</div>

<style>
    .ef-apps-page {
        --ef-ink: #1e1b4b;
        --ef-muted: #64748b;
        --ef-faint: #94a3b8;
        --ef-line: #e0e7ff;
        --ef-accent: #6366f1;
        --ef-accent-deep: #4f46e5;
        --ef-paper: var(--ef-card-soft-bg, #F5F6FF);
        min-height: calc(100vh - var(--ki-topbar-height, 60px)) !important;
        padding: clamp(16px, 2vw, 28px) clamp(14px, 2vw, 24px) 36px !important;
        background:
            radial-gradient(circle at 8% -8%, var(--ef-page-tint, rgba(165, 180, 252, 0.42)), transparent 34%),
            radial-gradient(circle at 96% 0%, var(--ef-page-tint-2, rgba(196, 181, 253, 0.28)), transparent 30%),
            var(--ef-bg, #eef2ff) !important;
        font-family: 'Plus Jakarta Sans', 'Segoe UI', sans-serif;
        color: var(--ef-ink);
        overflow: visible !important;
    }

    .ef-apps-page *,
    .ef-apps-page *::before,
    .ef-apps-page *::after {
        box-sizing: border-box;
    }

    .ef-apps-shell {
        max-width: 1180px;
        margin: 0 auto;
    }

    .ef-apps-top {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 18px 24px;
        align-items: end;
        margin-bottom: 22px;
    }

    .ef-apps-kicker {
        margin: 0 0 6px;
        color: var(--ef-accent);
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 0.16em;
        text-transform: uppercase;
    }

    .ef-apps-top h1 {
        margin: 0;
        font-size: clamp(26px, 2.4vw, 34px);
        font-weight: 800;
        letter-spacing: -0.04em;
        line-height: 1.1;
    }

    .ef-apps-top-copy > p:last-child {
        margin: 8px 0 0;
        max-width: 46ch;
        color: var(--ef-muted);
        font-size: 14px;
        line-height: 1.5;
    }

    .ef-apps-top-tools {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        justify-content: flex-end;
    }

    .ef-apps-search {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: min(100%, 280px);
        height: 42px;
        padding: 0 14px;
        border: 1px solid var(--ef-line);
        border-radius: 14px;
        background: var(--ef-paper);
        color: var(--ef-faint);
        box-shadow: none;
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
    }

    .ef-apps-search input {
        width: 100%;
        border: 0;
        outline: 0;
        background: transparent;
        color: var(--ef-ink);
        font: inherit;
        font-size: 13px;
    }

    .ef-apps-category {
        display: inline-flex;
        align-items: center;
        height: 42px;
        padding: 0 12px;
        border: 1px solid var(--ef-line);
        border-radius: 14px;
        background: var(--ef-paper);
        box-shadow: none;
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
    }

    .ef-apps-category select {
        height: 40px;
        border: 0;
        background: transparent;
        color: var(--ef-ink);
        font: inherit;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
    }

    .ef-apps-manage,
    .ef-apps-notice button {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        height: 42px;
        padding: 0 14px;
        border: 1px solid var(--ef-line);
        border-radius: 14px;
        background: var(--ef-paper);
        color: var(--ef-ink);
        font: inherit;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
    }

    .ef-apps-manage.is-active,
    .ef-apps-notice button {
        border-color: transparent;
        background: linear-gradient(180deg, #7c7bff, var(--ef-accent));
        color: #fff;
        box-shadow: 0 10px 20px rgba(99, 102, 241, 0.22);
    }

    .ef-apps-view-toggle {
        display: inline-flex;
        padding: 4px;
        border: 1px solid var(--ef-line);
        border-radius: 14px;
        background: var(--ef-paper);
    }

    .ef-apps-view-toggle button {
        width: 34px;
        height: 32px;
        border: 0;
        border-radius: 10px;
        background: transparent;
        color: var(--ef-muted);
        cursor: pointer;
    }

    .ef-apps-view-toggle button.is-active {
        background: var(--ef-primary-soft, #eef2ff);
        color: var(--ef-accent-deep);
    }

    .ef-apps-notice {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 16px;
        padding: 10px 14px;
        border-radius: 14px;
        background: rgba(99, 102, 241, 0.08);
        color: #4338ca;
        font-size: 13px;
        font-weight: 600;
    }

    .ef-apps-notice.is-hidden,
    .ef-apps-empty.is-hidden {
        display: none;
    }

    .ef-apps-notice button {
        margin-left: auto;
        height: 34px;
    }

    .ef-apps-dock {
        margin-bottom: 22px;
        padding: 16px 16px 14px;
        border: 0;
        border-radius: 22px;
        background: var(--ef-card-soft-bg, rgba(255, 255, 255, 0.72));
        box-shadow: none;
    }

    .ef-apps-dock-head {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 12px;
    }

    .ef-apps-dock-head h2,
    .ef-apps-main-head h2 {
        margin: 0;
        font-size: 15px;
        font-weight: 800;
        letter-spacing: -0.02em;
    }

    .ef-apps-dock-head span,
    .ef-apps-main-head span {
        color: var(--ef-faint);
        font-size: 12px;
        font-weight: 600;
    }

    .ef-apps-dock-row {
        display: flex;
        gap: 10px;
        overflow-x: auto;
        padding-top: 8px;
        padding-bottom: 12px;
    }

    .ef-apps-dock-item {
        flex: 0 0 92px;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 6px;
        padding: 10px 8px 8px;
        text-decoration: none;
        color: inherit;
        border-radius: 16px;
        transform: translate3d(0, 0, 0) scale(1);
        transition: transform .28s cubic-bezier(0.22, 1, 0.36, 1), background .18s ease;
    }

    .ef-apps-dock-item:hover,
    .ef-apps-dock-item:focus-visible {
        background: var(--ef-primary-soft, #eef2ff);
        transform: translate3d(0, -6px, 0) scale(1.06);
    }

    .ef-apps-dock-link {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 8px;
        text-decoration: none;
        color: inherit;
        min-width: 0;
        width: 100%;
    }

    .ef-apps-dock-item:hover .ef-apps-dock-icon,
    .ef-apps-dock-item:focus-visible .ef-apps-dock-icon {
        transform: scale(1.1);
    }

    .ef-apps-dock-icon,
    .ef-tile-icon {
        display: grid;
        place-items: center;
        color: #fff;
        box-shadow: none;
    }

    .ef-apps-dock-icon {
        width: 46px;
        height: 46px;
        border-radius: 16px;
        font-size: 16px;
        transition: transform .28s cubic-bezier(0.22, 1, 0.36, 1);
    }

    .ef-apps-dock-item span {
        display: block;
        max-width: 84px;
        overflow: hidden;
        color: var(--ef-ink);
        font-size: 11px;
        font-weight: 700;
        text-align: center;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .ef-apps-workspace {
        display: block;
    }

    .ef-apps-main-head {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 14px;
        flex-wrap: wrap;
    }

    .ef-apps-sort {
        margin-left: auto;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: var(--ef-faint);
        font-size: 12px;
        font-weight: 700;
    }

    .ef-apps-sort select {
        height: 36px;
        padding: 0 10px;
        border: 0;
        background: transparent;
        color: var(--ef-ink);
        font: inherit;
        font-weight: 700;
        cursor: pointer;
    }

    .ef-apps-mosaic {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 14px;
        overflow: visible;
        padding: 8px 2px 12px;
        isolation: isolate;
    }

    .ef-apps-mosaic.is-list {
        grid-template-columns: 1fr;
    }

    .ef-tile {
        position: relative;
        z-index: 1;
        display: block;
        height: 112px;
        min-height: 112px;
        padding: 0;
        overflow: visible;
        border-radius: 18px;
        background: transparent;
        box-shadow: none;
        text-decoration: none;
        color: inherit;
        transform: translate3d(0, 0, 0) scale(1);
        transform-origin: center center;
        transition: transform .28s cubic-bezier(0.22, 1, 0.36, 1);
    }

    .ef-tile-face {
        display: flex;
        flex-direction: row;
        align-items: center;
        gap: 14px;
        height: 112px;
        min-height: 112px;
        padding: 16px;
        overflow: hidden;
        border: 0 !important;
        border-radius: 18px;
        background: var(--ef-card-bg, #F8F9FF);
        box-shadow: none !important;
        backdrop-filter: none;
        -webkit-backdrop-filter: none;
        transition: background .22s ease, transform .28s cubic-bezier(0.22, 1, 0.36, 1);
    }

    .ef-tile-copy {
        flex: 1;
        min-width: 0;
        display: flex;
        flex-direction: column;
        justify-content: center;
        gap: 4px;
    }

    .ef-tile-copy-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        min-width: 0;
    }

    .ef-tile-copy-top .ef-tile-cat {
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .ef-tile.is-pinned .ef-tile-face {
        background: var(--ef-card-soft-bg, #F5F6FF);
    }

    .ef-tile:hover,
    .ef-tile:focus-within {
        z-index: 8;
        transform: translate3d(0, -8px, 0) scale(1.035);
    }

    .ef-tile:hover .ef-tile-face,
    .ef-tile:focus-within .ef-tile-face {
        background: var(--ef-surface-hover, #FFFFFF);
        box-shadow: none !important;
    }

    .ef-tile-icon {
        width: 52px;
        height: 52px;
        flex: 0 0 52px;
        border-radius: 16px;
        font-size: 18px;
        transition: transform .28s cubic-bezier(0.22, 1, 0.36, 1);
    }

    .ef-tile:hover .ef-tile-icon,
    .ef-tile:focus-within .ef-tile-icon {
        transform: scale(1.1);
    }

    .ef-tile-face h3 {
        margin: 0;
        overflow: hidden;
        font-size: 14px;
        font-weight: 800;
        letter-spacing: -0.02em;
        line-height: 1.3;
        white-space: nowrap;
        text-overflow: ellipsis;
    }

    .ef-tile-face p {
        display: -webkit-box;
        margin: 0;
        overflow: hidden;
        color: var(--ef-muted);
        font-size: 12px;
        line-height: 1.45;
        -webkit-box-orient: vertical;
        -webkit-line-clamp: 2;
    }

    .ef-tile-cat {
        color: var(--ef-accent);
        font-size: 10px;
        font-weight: 800;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }

    .ef-apps-mosaic.is-list .ef-tile,
    .ef-apps-mosaic.is-list .ef-tile-face {
        height: 88px;
        min-height: 88px;
    }

    .ef-apps-mosaic.is-list .ef-tile-face p {
        -webkit-line-clamp: 1;
    }

    .ef-apps-pin-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 22px;
        width: 22px;
        height: 22px;
        padding: 0;
        border: 0;
        border-radius: 6px;
        background: transparent;
        color: var(--ef-faint);
        font-size: 13px;
        line-height: 1;
        cursor: pointer;
        position: static;
        z-index: 1;
    }

    .ef-apps-pin-btn:hover,
    .ef-apps-pin-btn:focus-visible {
        color: var(--ef-accent);
        background: var(--ef-primary-soft, #eef2ff);
        outline: none;
    }

    .ef-apps-pin-btn.is-pinned {
        color: #eab308;
    }

    .ef-apps-empty {
        padding: 36px 16px;
        border: 1px dashed var(--ef-line);
        border-radius: 18px;
        color: var(--ef-muted);
        text-align: center;
        background: var(--ef-paper);
    }

    @media (max-width: 900px) {
        .ef-apps-top,
        .ef-apps-workspace {
            grid-template-columns: 1fr;
        }

        .ef-apps-top-tools,
        .ef-apps-search,
        .ef-apps-category {
            width: 100%;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .ef-tile,
        .ef-tile-face,
        .ef-tile-icon,
        .ef-apps-dock-item,
        .ef-apps-dock-icon {
            transition: none;
        }

        .ef-tile:hover,
        .ef-tile:focus-within,
        .ef-apps-dock-item:hover,
        .ef-apps-dock-item:focus-visible,
        .ef-tile:hover .ef-tile-icon,
        .ef-tile:focus-within .ef-tile-icon,
        .ef-apps-dock-item:hover .ef-apps-dock-icon,
        .ef-apps-dock-item:focus-visible .ef-apps-dock-icon {
            transform: none;
        }
    }
</style>

<script>
    (function() {
        const STORAGE_KEY = 'efactor_pinned_apps_v1';
        const apps = <?php echo $ef_apps_json; ?>;
        const tonePalette = <?php echo $tone_palette_json; ?>;
        const categoryLabels = <?php echo $category_labels_json; ?>;

        const state = {
            category: 'all',
            search: '',
            sort: 'default',
            view: 'grid',
            manageMode: false,
            pinnedIds: []
        };

        let els = {};

        function initElements() {
            els = {
                shell: document.querySelector('.ef-apps-shell'),
                pinnedRow: document.getElementById('efAppsPinnedRow'),
                mainGrid: document.getElementById('efAppsMainGrid'),
                manageBtn: document.getElementById('efAppsManageBtn'),
                manageBanner: document.getElementById('efAppsManageBanner'),
                manageDoneBtn: document.getElementById('efAppsManageDoneBtn'),
                searchInput: document.getElementById('efAppsSearch'),
                sortSelect: document.getElementById('efAppsSort'),
                filtersWrap: document.getElementById('efAppsFilters'),
                empty: document.getElementById('efAppsEmptyState'),
                count: document.getElementById('efAppsCount')
            };
        }

        function escapeHtml(value) {
            return String(value || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function toneColors(tone) {
            return tonePalette[tone] || tonePalette.blue;
        }

        function loadPinnedIds() {
            try {
                const saved = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');
                if (Array.isArray(saved) && saved.length) {
                    state.pinnedIds = saved.filter(function(id) {
                        return apps.some(function(app) { return app.id === id; });
                    });
                    return;
                }
            } catch (error) {
                console.warn('Pinned apps restore failed', error);
            }

            state.pinnedIds = apps.filter(function(app) { return app.pinned; }).map(function(app) { return app.id; });
        }

        function savePinnedIds() {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(state.pinnedIds));
        }

        function getAppById(id) {
            return apps.find(function(app) { return app.id === id; });
        }

        function sortApps(list) {
            const sorted = list.slice();
            if (state.sort === 'title-asc') {
                sorted.sort(function(a, b) { return a.title.localeCompare(b.title); });
            } else if (state.sort === 'title-desc') {
                sorted.sort(function(a, b) { return b.title.localeCompare(a.title); });
            } else {
                sorted.sort(function(a, b) { return a.order - b.order; });
            }
            return sorted;
        }

        function getFilteredApps() {
            let list = apps.slice();
            if (state.category !== 'all') {
                list = list.filter(function(app) { return app.category === state.category; });
            }
            if (state.search) {
                const query = state.search.toLowerCase();
                list = list.filter(function(app) {
                    return (app.title + ' ' + app.description).toLowerCase().indexOf(query) !== -1;
                });
            }
            return sortApps(list);
        }

        function renderPinButton(app) {
            const isPinned = state.pinnedIds.indexOf(app.id) !== -1;
            const label = isPinned ? 'Unpin ' + app.title : 'Pin ' + app.title;
            const icon = isPinned ? 'fa-solid fa-star' : 'fa-regular fa-star';
            return '<button type="button" class="ef-apps-pin-btn' + (isPinned ? ' is-pinned' : '') + '" data-pin-toggle="' + escapeHtml(app.id) + '" aria-label="' + escapeHtml(label) + '" title="' + escapeHtml(label) + '"><i class="' + icon + '"></i></button>';
        }

        function renderIcon(app, className) {
            const colors = toneColors(app.tone);
            return '<div class="' + className + '" style="background:linear-gradient(145deg,' + colors[0] + ',' + colors[1] + ')"><i class="fa-solid ' + escapeHtml(app.icon) + '"></i></div>';
        }

        function renderAppCard(app) {
            const isPinned = state.pinnedIds.indexOf(app.id) !== -1;
            const categoryLabel = categoryLabels[app.category] || app.category;
            const target = app.external ? ' target="_blank" rel="noopener noreferrer"' : '';
            const tag = state.manageMode ? 'article' : 'a';
            const href = state.manageMode ? '' : ' href="' + escapeHtml(app.url) + '"' + target;

            return '<' + tag + ' class="ef-tile' + (isPinned ? ' is-pinned' : '') + (state.manageMode ? ' is-manage-mode' : '') + '"' + href +
                ' data-app-id="' + escapeHtml(app.id) + '"' +
                (state.manageMode ? ' role="button" tabindex="0"' : '') + '>' +
                '<div class="ef-tile-face">' +
                renderIcon(app, 'ef-tile-icon') +
                '<div class="ef-tile-copy">' +
                '<div class="ef-tile-copy-top">' +
                '<span class="ef-tile-cat">' + escapeHtml(categoryLabel) + '</span>' +
                renderPinButton(app) +
                '</div>' +
                '<h3>' + escapeHtml(app.title) + '</h3>' +
                '<p>' + escapeHtml(app.description) + '</p>' +
                '</div>' +
                '</div>' +
                '</' + tag + '>';
        }

        function togglePin(appId) {
            if (!appId) return;
            const index = state.pinnedIds.indexOf(appId);
            if (index === -1) state.pinnedIds.push(appId);
            else state.pinnedIds.splice(index, 1);
            savePinnedIds();
            render();
        }

        function renderPinned() {
            const pinnedApps = state.pinnedIds.map(getAppById).filter(Boolean);
            if (!pinnedApps.length) {
                els.pinnedRow.innerHTML = '<div class="ef-apps-empty" style="display:block;width:100%;">No favorites yet.</div>';
                return;
            }

            els.pinnedRow.innerHTML = pinnedApps.map(function(app) {
                const target = app.external ? ' target="_blank" rel="noopener noreferrer"' : '';
                return '<div class="ef-apps-dock-item">' +
                    '<a class="ef-apps-dock-link" href="' + escapeHtml(app.url) + '"' + target + '>' +
                    renderIcon(app, 'ef-apps-dock-icon') +
                    '<span>' + escapeHtml(app.title) + '</span>' +
                    '</a>' +
                    '</div>';
            }).join('');
        }

        function renderGrids() {
            const filteredApps = getFilteredApps();
            const gridClass = 'ef-apps-mosaic' + (state.view === 'list' ? ' is-list' : '');

            if (els.count) {
                els.count.textContent = filteredApps.length + ' application' + (filteredApps.length === 1 ? '' : 's');
            }

            if (!filteredApps.length) {
                els.mainGrid.className = gridClass;
                els.mainGrid.innerHTML = '';
                els.empty.classList.remove('is-hidden');
                return;
            }

            els.empty.classList.add('is-hidden');
            els.mainGrid.className = gridClass;
            els.mainGrid.innerHTML = filteredApps.map(renderAppCard).join('');
        }

        function setManageMode(enabled) {
            state.manageMode = enabled;
            els.manageBtn.classList.toggle('is-active', enabled);
            els.manageBtn.setAttribute('aria-pressed', enabled ? 'true' : 'false');
            els.manageBanner.classList.toggle('is-hidden', !enabled);
            render();
        }

        function render() {
            renderPinned();
            renderGrids();
        }

        function bindEvents() {
            els.searchInput.addEventListener('input', function(event) {
                state.search = event.target.value.trim();
                render();
            });

            els.sortSelect.addEventListener('change', function(event) {
                state.sort = event.target.value;
                render();
            });

            els.filtersWrap.addEventListener('change', function(event) {
                state.category = event.target.value || 'all';
                render();
            });

            document.querySelectorAll('.ef-apps-view-toggle button').forEach(function(button) {
                button.addEventListener('click', function() {
                    state.view = button.getAttribute('data-view');
                    document.querySelectorAll('.ef-apps-view-toggle button').forEach(function(item) {
                        item.classList.toggle('is-active', item === button);
                    });
                    render();
                });
            });

            els.manageBtn.addEventListener('click', function() { setManageMode(!state.manageMode); });
            els.manageDoneBtn.addEventListener('click', function() { setManageMode(false); });

            els.shell.addEventListener('click', function(event) {
                const pinButton = event.target.closest('[data-pin-toggle]');
                if (pinButton) {
                    event.preventDefault();
                    event.stopPropagation();
                    togglePin(pinButton.getAttribute('data-pin-toggle'));
                    return;
                }
                if (!state.manageMode) return;
                const card = event.target.closest('[data-app-id].ef-tile');
                if (!card) return;
                event.preventDefault();
                togglePin(card.getAttribute('data-app-id'));
            });

            els.shell.addEventListener('keydown', function(event) {
                if (!state.manageMode || (event.key !== 'Enter' && event.key !== ' ')) return;
                const card = event.target.closest('[data-app-id].ef-tile');
                if (!card) return;
                event.preventDefault();
                togglePin(card.getAttribute('data-app-id'));
            });
        }

        function boot() {
            initElements();
            if (!els.shell) return;
            loadPinnedIds();
            bindEvents();
            render();
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', boot);
        } else {
            boot();
        }
    })();
</script>
