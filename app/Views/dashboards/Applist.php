<?php
$user_id = $login_user->id ?? 0;
$appusername = $appusername ?? '';
$safe_user_id = urlencode((string) $user_id);
$encoded_username = urlencode((string) $appusername);

helper(array('dude_hub', 'control_center'));
$ef_applications = function_exists('control_center_load_applist_applications')
    ? control_center_load_applist_applications((int) $user_id, (string) $appusername)
    : array();

$tone_palette = [
    'blue' => ['#1478ea', '#0754c8'],
    'purple' => ['#0d9488', '#0f766e'],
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

$ef_show_control_center = isset($login_user) && is_object($login_user) && function_exists('control_center_is_authorized')
    ? control_center_is_authorized($login_user)
    : (isset($login_user) && is_object($login_user) && (int) ($login_user->id ?? 0) === 177);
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
$ef_module_key_map = function_exists('dude_hub_app_module_key_map') ? dude_hub_app_module_key_map() : array();
$ef_module_access_api = site_url('api/v1/control-center/my-module-access');
$ef_my_brands_api = site_url('api/v1/control-center/my-brands');
$ef_my_brand_branches_api = site_url('api/v1/control-center/my-brand-branches');
$ef_module_launch_base = site_url('dashboard/launch');
$ef_apps_json = json_encode($ef_applications, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES);
$ef_module_key_map_json = json_encode($ef_module_key_map, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES);
$ef_module_access_api_json = json_encode($ef_module_access_api, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES);
$ef_my_brands_api_json = json_encode($ef_my_brands_api, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES);
$ef_my_brand_branches_api_json = json_encode($ef_my_brand_branches_api, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES);
$ef_module_launch_base_json = json_encode($ef_module_launch_base, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES);
$tone_palette_json = json_encode($tone_palette, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
$category_labels_json = json_encode($category_labels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Sora:wght@500;600;700;800&family=Manrope:wght@500;600;700;800&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" media="print" onload="this.media='all'">

<div id="page-content" class="page-wrapper clearfix ef-apps-page">
    <main class="ef-apps-shell">
        <header class="ef-apps-top">
            <div class="ef-apps-top-copy">
                <p class="ef-apps-kicker">Workspace</p>
                <h1>Applications</h1>
            </div>
            <div class="ef-apps-top-tools">
                <div class="ef-apps-scope" id="efAppsScopeWrap">
                    <label class="ef-apps-brand" id="efAppsBrandWrap">
                        <span>Brand</span>
                        <select id="efAppsBrand" aria-label="Filter by brand">
                            <option value="">Loading...</option>
                        </select>
                    </label>
                </div>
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
                    <span id="efAppsCount">Loading applications...</span>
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

    .ef-apps-scope {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .ef-apps-scope.is-hidden,
    .ef-apps-brand.is-hidden,
    .ef-apps-branch.is-hidden {
        display: none;
    }

    .ef-apps-category,
    .ef-apps-brand,
    .ef-apps-branch {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        height: 42px;
        padding: 0 12px;
        border: 1px solid var(--ef-line);
        border-radius: 14px;
        background: var(--ef-paper);
        box-shadow: none;
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
    }

    .ef-apps-brand > span,
    .ef-apps-branch > span {
        color: var(--ef-faint);
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .ef-apps-category select,
    .ef-apps-brand select,
    .ef-apps-branch select {
        max-width: min(240px, 52vw);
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
        overflow: hidden;
    }

    .ef-apps-dock-icon {
        width: 46px;
        height: 46px;
        border-radius: 16px;
        font-size: 16px;
        transition: transform .28s cubic-bezier(0.22, 1, 0.36, 1);
    }

    .ef-apps-dock-icon.has-logo {
        background: #f1f5f9;
        padding: 0;
    }

    .ef-apps-dock-icon.has-logo img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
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
        display: inline-flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        color: #fff;
        transition: transform .28s cubic-bezier(0.22, 1, 0.36, 1);
    }

    .ef-tile-icon.has-logo {
        background: #f1f5f9;
        padding: 0;
    }

    .ef-tile-icon.has-logo img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .ef-tile-initial {
        font-size: 1.05rem;
        font-weight: 800;
        line-height: 1;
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
        .ef-apps-category,
        .ef-apps-brand {
            width: 100%;
        }

        .ef-apps-brand select,
        .ef-apps-category select {
            max-width: none;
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
        const catalogueApps = <?php echo $ef_apps_json; ?>;
        const tonePalette = <?php echo $tone_palette_json; ?>;
        const categoryLabels = <?php echo $category_labels_json; ?>;
        const moduleKeyMap = <?php echo $ef_module_key_map_json; ?>;
        const moduleAccessApi = <?php echo $ef_module_access_api_json; ?>;
        const myBrandsApi = <?php echo $ef_my_brands_api_json; ?>;
        const myBrandBranchesApi = <?php echo $ef_my_brand_branches_api_json; ?>;
        const moduleLaunchBase = <?php echo $ef_module_launch_base_json; ?>;
        const LAUNCHABLE_APP_IDS = {
            'hrms': 1, 'hr': 1,
            'sales': 1, 'sales-crm': 1, 'sales_crm': 1, 'crm': 1,
            'finance': 1,
            'procurement': 1,
            'asset-management': 1, 'asset_management': 1,
            'documents': 1, 'dms': 1, 'document': 1,
            'inventory': 1,
            'api-guide': 1, 'api_guide': 1,
            'customer-support': 1, 'customersupport': 1, 'customer_support': 1
        };

        const state = {
            category: 'all',
            search: '',
            sort: 'default',
            view: 'grid',
            manageMode: false,
            pinnedIds: [],
            brandId: '',
            brands: [],
            branches: [],
            grants: [],
            controlCenter: true,
            fullAccess: false,
            accessReady: false,
            brandsReady: false,
            branchesReady: false,
            branchesPromise: null,
            branchesRequestId: 0
        };

        let apps = [];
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
                scopeWrap: document.getElementById('efAppsScopeWrap'),
                brandWrap: document.getElementById('efAppsBrandWrap'),
                brandSelect: document.getElementById('efAppsBrand'),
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
            return tonePalette[tone] || tonePalette.blue || ['#1478ea', '#0754c8'];
        }

        function normalizeModuleKey(key) {
            return String(key || '')
                .toLowerCase()
                .trim()
                .replace(/[- ]/g, '_')
                .replace(/[^a-z0-9_]/g, '');
        }

        function isAllBranchesValue(value) {
            const v = String(value || '').toLowerCase().replace(/\s+/g, ' ').trim();
            return !v || v === 'all' || v === '0' || v === 'all_branches' || v === 'all branches'
                || v === 'company' || v === 'company-wide' || v === 'company_wide';
        }

        /** Decode branch_id JSON array / single id / legacy keyword into id strings. */
        function decodeBranchIds(value) {
            if (Array.isArray(value)) {
                return value.map(function(item) { return String(item || '').trim().toUpperCase(); })
                    .filter(function(id) { return id && !isAllBranchesValue(id); });
            }
            const raw = String(value || '').trim();
            if (!raw || isAllBranchesValue(raw)) {
                return [];
            }
            if (raw.charAt(0) === '[') {
                try {
                    const parsed = JSON.parse(raw);
                    if (Array.isArray(parsed)) {
                        return decodeBranchIds(parsed);
                    }
                } catch (err) {}
                return [];
            }
            return [raw.toUpperCase()];
        }

        /**
         * Find a branch of the selected brand by id or code (grants and the branch list can
         * use either spelling).
         */
        function findBranchByToken(token) {
            const key = String(token || '').trim().toUpperCase();
            if (!key) {
                return null;
            }
            return (state.branches || []).find(function(branch) {
                return String(branch.branch_id || '').trim().toUpperCase() === key
                    || String(branch.branch_code || '').trim().toUpperCase() === key;
            }) || null;
        }

        function appModuleKeyCandidates(app) {
            const appId = String(app.id || '').toLowerCase();
            const candidates = Array.isArray(moduleKeyMap[appId]) ? moduleKeyMap[appId].slice() : [];
            candidates.push(appId);
            const out = {};
            candidates.forEach(function(candidate) {
                const normalized = normalizeModuleKey(candidate);
                if (normalized) {
                    out[normalized] = true;
                }
            });
            return out;
        }

        /**
         * Branches this user may open an app on, for the selected brand. Built only from the
         * user's own grants: a company-wide grant expands to every branch the API lists for
         * the brand; specific grants list just those branches.
         *
         * @return {Array<{branch_id:string,branch_name:string}>}
         */
        function branchChoicesForApp(app) {
            const wanted = appModuleKeyCandidates(app);
            const choices = {};
            let companyWide = false;
            state.grants.forEach(function(row) {
                if (state.brandId && !brandMatchesId(row.brand_id, state.brandId) && !brandMatchesId(row.brand_code, state.brandId)) {
                    return;
                }
                if (!wanted[normalizeModuleKey(row.module_key || '')]) {
                    return;
                }
                const ids = decodeBranchIds(row.branch_id);
                if (!ids.length && isAllBranchesValue(row.branch_id)) {
                    companyWide = true;
                    return;
                }
                ids.forEach(function(token) {
                    const known = findBranchByToken(token);
                    const id = String((known && known.branch_id) || token || '').trim();
                    if (id) {
                        choices[id.toUpperCase()] = {
                            branch_id: id,
                            branch_name: String((known && known.branch_name) || row.branch_name || id)
                        };
                    }
                });
            });
            if (companyWide) {
                (state.branches || []).forEach(function(branch) {
                    const id = String(branch.branch_id || '').trim();
                    if (id) {
                        choices[id.toUpperCase()] = {
                            branch_id: id,
                            branch_name: String(branch.branch_name || id)
                        };
                    }
                });
            }
            return Object.keys(choices).sort().map(function(key) { return choices[key]; });
        }

        function isControlCenterApp(app) {
            const appId = String(app.id || '').toLowerCase();
            const appUrl = String(app.url || '').toLowerCase();
            const appTitle = String(app.title || '').toLowerCase().trim();
            return appId === 'control-center'
                || appId === 'control_center'
                || appTitle === 'control center'
                || appUrl.indexOf('control-center') !== -1;
        }

        function isEmployeeDirectoryApp(app) {
            return String((app && (app.provisioning || app.access_provisioning)) || 'grant_only') === 'employee_directory';
        }

        function stripLaunchIdentityParams(url) {
            const raw = String(url || '');
            if (!raw || raw.indexOf('?') === -1) {
                return raw;
            }
            const drop = {
                user_id: 1, appuser: 1, app_user: 1, grid_id: 1,
                brand_id: 1, brand_code: 1, branch_id: 1, branch_code: 1,
                hrms_brand_id: 1, erp_brand_id: 1, company_id: 1
            };
            try {
                const parsed = new URL(raw, window.location.origin);
                Object.keys(drop).forEach(function(key) {
                    parsed.searchParams.delete(key);
                });
                if (/^https?:\/\//i.test(raw)) {
                    return parsed.toString();
                }
                return parsed.pathname + parsed.search + parsed.hash;
            } catch (error) {
                return raw;
            }
        }

        function appendQueryParams(url, params) {
            let next = String(url || '');
            if (!next) {
                return next;
            }
            Object.keys(params || {}).forEach(function(key) {
                const value = params[key];
                if (value === undefined || value === null || value === '') {
                    return;
                }
                next += (next.indexOf('?') === -1 ? '?' : '&')
                    + encodeURIComponent(key) + '=' + encodeURIComponent(String(value));
            });
            return next;
        }

        function publicBrandId(brandOrId) {
            if (brandOrId && typeof brandOrId === 'object') {
                const code = String(brandOrId.brand_code || brandOrId.brand_id || '').trim().toUpperCase();
                if (/^BR[A-Z0-9]+$/.test(code)) {
                    return code;
                }
                return code;
            }
            const raw = String(brandOrId || '').trim().toUpperCase();
            if (/^BR[A-Z0-9]+$/.test(raw)) {
                return raw;
            }
            const match = state.brands.find(function(brand) {
                return String(brand.brand_id || '').trim().toUpperCase() === raw
                    || String(brand.brand_code || '').trim().toUpperCase() === raw
                    || String(brand.brand_pk || '') === String(brandOrId || '');
            });
            if (match) {
                const code = String(match.brand_code || match.brand_id || '').trim().toUpperCase();
                if (/^BR[A-Z0-9]+$/.test(code)) {
                    return code;
                }
                return code;
            }
            return raw;
        }

        function selectedScopeParams(branchId) {
            const params = {};
            const brandId = publicBrandId(state.brandId);
            if (brandId && !/^\d+$/.test(brandId)) {
                params.brand_id = brandId;
            } else if (brandId && /^\d+$/.test(brandId)) {
                // Never launch with numeric brands.id — resolve via brand_code when present.
                const resolved = publicBrandId(state.brands.find(function(brand) {
                    return String(brand.brand_pk || brand.brand_id || '') === String(state.brandId);
                }) || state.brandId);
                if (resolved && !/^\d+$/.test(resolved)) {
                    params.brand_id = resolved;
                }
            }
            // A branch is only ever sent when the user picked one of their own branches.
            if (branchId && !isAllBranchesValue(branchId)) {
                params.branch_id = String(branchId).trim();
            }
            return params;
        }

        function isLaunchableApp(app) {
            if (!app || app.external || isControlCenterApp(app)) {
                return false;
            }
            const appId = String(app.id || '').toLowerCase().trim();
            return !!(appId && LAUNCHABLE_APP_IDS[appId]);
        }

        /**
         * Factor modules go through dashboard/launch with Applist brand/branch.
         * External / Control Center keep their own URL; still append scope when useful.
         */
        function buildLaunchUrl(app, branchId) {
            const passIds = isEmployeeDirectoryApp(app);
            const scope = passIds ? selectedScopeParams(branchId) : {};
            let url = '';
            if (isLaunchableApp(app) && moduleLaunchBase) {
                url = String(moduleLaunchBase).replace(/\/+$/, '')
                    + '/' + encodeURIComponent(String(app.id || '').toLowerCase().trim());
            } else {
                url = String((app && app.url) || '');
            }
            if (!passIds) {
                url = stripLaunchIdentityParams(url);
            }
            return appendQueryParams(url, scope);
        }

        function brandLabel(brand) {
            const name = String(brand.brand_name || '').trim();
            const code = String(brand.brand_code || '').trim();
            if (name && code) {
                return name + ' (' + code + ')';
            }
            return name || code || ('Brand ' + brand.brand_id);
        }

        function brandMatchesId(rowBrandId, selectedBrandId) {
            const left = String(rowBrandId || '').trim().toUpperCase();
            const right = String(selectedBrandId || '').trim().toUpperCase();
            if (!left || !right) {
                return false;
            }
            if (left === right) {
                return true;
            }
            const selected = state.brands.find(function(brand) {
                return String(brand.brand_id || '').trim().toUpperCase() === right
                    || String(brand.brand_code || '').trim().toUpperCase() === right
                    || String(brand.brand_pk || '').trim().toUpperCase() === right;
            });
            if (!selected) {
                return false;
            }
            const ids = [
                String(selected.brand_id || '').trim().toUpperCase(),
                String(selected.brand_code || '').trim().toUpperCase(),
                String(selected.brand_pk || '').trim().toUpperCase()
            ];
            return ids.indexOf(left) !== -1;
        }

        /** Modules the user holds on this brand, on any branch (branch is chosen when an app is opened). */
        function moduleKeysForBrand(brandId) {
            const keys = {};
            state.grants.forEach(function(row) {
                if (brandId && !brandMatchesId(row.brand_id, brandId) && !brandMatchesId(row.brand_code, brandId)) {
                    return;
                }
                const key = normalizeModuleKey(row.module_key || '');
                if (key) {
                    keys[key] = true;
                }
            });
            return keys;
        }

        function appMatchesModuleKeys(app, moduleKeys) {
            if (isControlCenterApp(app)) {
                return !!state.controlCenter;
            }
            const appId = String(app.id || '').toLowerCase();
            const candidates = Array.isArray(moduleKeyMap[appId]) ? moduleKeyMap[appId].slice() : [];
            candidates.push(appId);
            for (let i = 0; i < candidates.length; i += 1) {
                const normalized = normalizeModuleKey(candidates[i]);
                if (normalized && moduleKeys[normalized]) {
                    return true;
                }
            }
            return false;
        }

        function appsForSelectedBrand() {
            if (!state.accessReady) {
                return [];
            }
            if (!state.brands.length) {
                return state.controlCenter
                    ? catalogueApps.filter(isControlCenterApp)
                    : [];
            }
            // Super-admin: full catalogue (API sets full_access).
            if (state.fullAccess) {
                return catalogueApps.slice();
            }
            const moduleKeys = moduleKeysForBrand(state.brandId);
            return catalogueApps.filter(function(app) {
                return appMatchesModuleKeys(app, moduleKeys);
            });
        }

        function renderBrandDropdown() {
            if (!els.brandWrap || !els.brandSelect) {
                return;
            }
            if (els.scopeWrap) {
                els.scopeWrap.classList.remove('is-hidden');
            }
            els.brandWrap.classList.remove('is-hidden');
            if (!state.brandsReady) {
                els.brandSelect.innerHTML = '<option value="">Loading...</option>';
                return;
            }
            if (!state.brands.length) {
                state.brandId = '';
                state.branches = [];
                state.branchesReady = true;
                els.brandSelect.innerHTML = '<option value="">No brand</option>';
                return;
            }
            if (!state.brandId || !state.brands.some(function(brand) {
                return String(brand.brand_id) === String(state.brandId)
                    || String(brand.brand_code || '') === String(state.brandId)
                    || String(brand.brand_pk || '') === String(state.brandId);
            })) {
                state.brandId = String(state.brands[0].brand_id || '');
            } else {
                // Normalize stored/localStorage value onto canonical brand_id (prefer BR…).
                const matched = state.brands.find(function(brand) {
                    return String(brand.brand_id) === String(state.brandId)
                        || String(brand.brand_code || '') === String(state.brandId)
                        || String(brand.brand_pk || '') === String(state.brandId);
                });
                if (matched) {
                    state.brandId = String(matched.brand_id || '');
                }
            }
            els.brandSelect.innerHTML = state.brands.map(function(brand) {
                const selected = String(brand.brand_id) === String(state.brandId) ? ' selected' : '';
                return '<option value="' + escapeHtml(brand.brand_id) + '"' + selected + '>'
                    + escapeHtml(brandLabel(brand)) + '</option>';
            }).join('');
        }

        function apiGetJson(url) {
            return fetch(url, {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            }).then(function(response) {
                if (!response.ok) {
                    throw new Error('Request failed');
                }
                return response.json();
            });
        }

        function loadMyBrandBranches(brandId) {
            const requestId = ++state.branchesRequestId;
            state.branchesReady = false;
            state.branches = [];

            if (!brandId || !myBrandBranchesApi || !window.fetch) {
                state.branchesReady = true;
                state.branchesPromise = Promise.resolve();
                return state.branchesPromise;
            }

            const url = myBrandBranchesApi
                + (myBrandBranchesApi.indexOf('?') === -1 ? '?' : '&')
                + 'brand_id=' + encodeURIComponent(brandId);

            state.branchesPromise = apiGetJson(url).then(function(payload) {
                if (requestId !== state.branchesRequestId) {
                    return;
                }
                if (!payload || !payload.success) {
                    throw new Error((payload && payload.message) || 'Branches unavailable');
                }
                const data = payload.data || {};
                state.branches = Array.isArray(data.branches) ? data.branches : [];
                state.branchesReady = true;
            }).catch(function(error) {
                if (requestId !== state.branchesRequestId) {
                    return;
                }
                console.warn('Applications brand branches failed', error);
                state.branches = [];
                state.branchesReady = true;
            });
            return state.branchesPromise;
        }

        function loadMyBrands() {
            state.brandsReady = false;
            renderBrandDropdown();

            if (!myBrandsApi || !window.fetch) {
                state.brands = [];
                state.brandsReady = true;
                state.branchesReady = true;
                renderBrandDropdown();
                return Promise.resolve();
            }

            return apiGetJson(myBrandsApi).then(function(payload) {
                if (!payload || !payload.success) {
                    throw new Error((payload && payload.message) || 'Brands unavailable');
                }
                const data = payload.data || {};
                state.brands = Array.isArray(data.brands) ? data.brands : [];
                state.brandsReady = true;
                if (!state.brands.length) {
                    state.brandId = '';
                    state.branches = [];
                    state.branchesReady = true;
                    renderBrandDropdown();
                    if (state.accessReady) {
                        refreshVisibleApps();
                    }
                    return;
                }
                try {
                    const ctx = JSON.parse(localStorage.getItem('cc_workspace_context') || '{}');
                    if (ctx && ctx.brand_id) {
                        state.brandId = String(ctx.brand_id);
                    }
                } catch (err) {}
                if (!state.brandId || !state.brands.some(function(brand) {
                    return String(brand.brand_id) === String(state.brandId);
                })) {
                    state.brandId = String(state.brands[0].brand_id || '');
                }
                renderBrandDropdown();
                if (state.accessReady) {
                    refreshVisibleApps();
                }
                return loadMyBrandBranches(state.brandId);
            }).catch(function(error) {
                console.warn('Applications brands failed', error);
                state.brands = [];
                state.brandsReady = true;
                state.branches = [];
                state.branchesReady = true;
                state.brandId = '';
                renderBrandDropdown();
                if (state.accessReady) {
                    refreshVisibleApps();
                }
            });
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

        function refreshVisibleApps() {
            apps = appsForSelectedBrand();
            loadPinnedIds();
            render();
        }

        function applyModuleAccess(payload) {
            const data = payload && payload.data ? payload.data : {};
            state.grants = Array.isArray(data.modules) ? data.modules : [];
            state.controlCenter = data.control_center !== false;
            state.fullAccess = !!data.full_access;
            state.accessReady = true;
            if (state.brandsReady) {
                refreshVisibleApps();
            }
        }

        function loadModuleAccess() {
            if (!moduleAccessApi || !window.fetch) {
                state.accessReady = true;
                state.grants = [];
                apps = [];
                render();
                return Promise.resolve();
            }
            return apiGetJson(moduleAccessApi).then(function(payload) {
                if (!payload || !payload.success) {
                    throw new Error((payload && payload.message) || 'Module access unavailable');
                }
                applyModuleAccess(payload);
            }).catch(function(error) {
                console.warn('Applications module access failed', error);
                state.accessReady = true;
                state.grants = [];
                apps = state.controlCenter
                    ? catalogueApps.filter(isControlCenterApp)
                    : [];
                loadPinnedIds();
                render();
            });
        }

        function renderPinButton(app) {
            const isPinned = state.pinnedIds.indexOf(app.id) !== -1;
            const label = isPinned ? 'Unpin ' + app.title : 'Pin ' + app.title;
            const icon = isPinned ? 'fa-solid fa-star' : 'fa-regular fa-star';
            return '<button type="button" class="ef-apps-pin-btn' + (isPinned ? ' is-pinned' : '')
                + '" data-pin-toggle="' + escapeHtml(app.id) + '" aria-label="' + escapeHtml(label)
                + '" title="' + escapeHtml(label) + '"><i class="' + icon + '"></i></button>';
        }

        function renderIcon(app, className) {
            const colors = toneColors(app.tone);
            if (app.logo) {
                return '<div class="' + className + ' has-logo"><img src="' + escapeHtml(app.logo) + '" alt=""></div>';
            }
            const initial = String(app.title || '?').trim().charAt(0).toUpperCase() || '?';
            return '<div class="' + className + '" style="background:linear-gradient(145deg,' + colors[0] + ',' + colors[1]
                + ')"><span class="ef-tile-initial">' + escapeHtml(initial) + '</span></div>';
        }

        function renderAppCard(app) {
            const isPinned = state.pinnedIds.indexOf(app.id) !== -1;
            const categoryLabel = categoryLabels[app.category] || app.category;
            const target = app.external ? ' target="_blank" rel="noopener noreferrer"' : '';
            const tag = state.manageMode ? 'article' : 'a';
            const href = state.manageMode ? '' : ' href="' + escapeHtml(buildLaunchUrl(app)) + '"' + target;

            return '<' + tag + ' class="ef-tile' + (isPinned ? ' is-pinned' : '')
                + (state.manageMode ? ' is-manage-mode' : '') + '"' + href
                + ' data-app-id="' + escapeHtml(app.id) + '"'
                + (state.manageMode ? ' role="button" tabindex="0"' : '') + '>'
                + '<div class="ef-tile-face">'
                + renderIcon(app, 'ef-tile-icon')
                + '<div class="ef-tile-copy">'
                + '<div class="ef-tile-copy-top">'
                + '<span class="ef-tile-cat">' + escapeHtml(categoryLabel) + '</span>'
                + renderPinButton(app)
                + '</div>'
                + '<h3>' + escapeHtml(app.title) + '</h3>'
                + '<p>' + escapeHtml(app.description) + '</p>'
                + '</div>'
                + '</div>'
                + '</' + tag + '>';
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
                return '<div class="ef-apps-dock-item">'
                    + '<a class="ef-apps-dock-link" data-app-id="' + escapeHtml(app.id) + '" href="' + escapeHtml(buildLaunchUrl(app)) + '"' + target + '>'
                    + renderIcon(app, 'ef-apps-dock-icon')
                    + '<span>' + escapeHtml(app.title) + '</span>'
                    + '</a>'
                    + '</div>';
            }).join('');
        }

        function renderGrids() {
            const filteredApps = getFilteredApps();
            const gridClass = 'ef-apps-mosaic' + (state.view === 'list' ? ' is-list' : '');

            if (els.count) {
                if (!state.accessReady) {
                    els.count.textContent = 'Loading applications...';
                } else {
                els.count.textContent = filteredApps.length + ' application' + (filteredApps.length === 1 ? '' : 's');
                }
            }

            if (!filteredApps.length) {
                els.mainGrid.className = gridClass;
                els.mainGrid.innerHTML = '';
                if (state.accessReady) {
                els.empty.classList.remove('is-hidden');
                } else {
                    els.empty.classList.add('is-hidden');
                }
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

        function navigateToApp(app, branchId) {
            const url = buildLaunchUrl(app, branchId);
            if (app.external) {
                const opened = window.open(url, '_blank', 'noopener,noreferrer');
                if (opened) {
                    return;
                }
            }
            window.location.href = url;
        }

        function closeBranchChooser() {
            const modal = document.getElementById('efBranchModal');
            if (modal && modal.parentNode) {
                modal.parentNode.removeChild(modal);
            }
            document.removeEventListener('keydown', onBranchChooserKey, true);
        }

        function onBranchChooserKey(event) {
            if (event.key === 'Escape') {
                closeBranchChooser();
            }
        }

        function ensureBranchChooserStyles() {
            if (document.getElementById('efBranchModalCss')) {
                return;
            }
            const style = document.createElement('style');
            style.id = 'efBranchModalCss';
            style.textContent = ''
                + '.ef-branch-modal{position:fixed;inset:0;z-index:9999;display:flex;align-items:center;justify-content:center;background:rgba(15,23,42,.45);padding:16px}'
                + '.ef-branch-card{width:min(420px,100%);max-height:80vh;display:flex;flex-direction:column;background:#fff;color:#172033;border-radius:16px;box-shadow:0 24px 60px rgba(15,23,42,.28);overflow:hidden;font-family:inherit}'
                + '.ef-branch-head{padding:18px 20px 10px}'
                + '.ef-branch-head h3{margin:0 0 4px;font-size:17px;font-weight:800}'
                + '.ef-branch-head p{margin:0;font-size:13px;color:#64748b}'
                + '.ef-branch-list{padding:8px 12px 12px;overflow:auto;display:flex;flex-direction:column;gap:8px}'
                + '.ef-branch-opt{display:flex;flex-direction:column;align-items:flex-start;gap:2px;width:100%;padding:12px 14px;border:1px solid #dfe5ef;border-radius:12px;background:#fff;color:inherit;font:inherit;text-align:left;cursor:pointer}'
                + '.ef-branch-opt:hover,.ef-branch-opt:focus{border-color:#1478ea;background:#f4f8ff;outline:0}'
                + '.ef-branch-opt strong{font-size:14px}'
                + '.ef-branch-opt span{font-size:12px;color:#64748b}'
                + '.ef-branch-empty{padding:6px 20px 12px;font-size:13px;color:#475569}'
                + '.ef-branch-foot{padding:10px 12px 14px;display:flex;justify-content:flex-end}'
                + '.ef-branch-cancel{height:36px;padding:0 14px;border:1px solid #dfe5ef;border-radius:10px;background:#fff;color:inherit;font:inherit;font-weight:700;cursor:pointer}';
            document.head.appendChild(style);
        }

        /** Modal listing the branches the user can open this app on (0 = no branch access). */
        function showBranchChooser(app, choices) {
            closeBranchChooser();
            ensureBranchChooserStyles();
            const modal = document.createElement('div');
            modal.id = 'efBranchModal';
            modal.className = 'ef-branch-modal';
            modal.setAttribute('role', 'dialog');
            modal.setAttribute('aria-modal', 'true');
            let body;
            if (!choices.length) {
                body = '<div class="ef-branch-empty">You do not have access to any branch of this brand for '
                    + escapeHtml(app.title) + '. Ask an administrator to grant a branch, or make sure the brand has a branch.</div>';
            } else {
                body = '<div class="ef-branch-list">' + choices.map(function(choice) {
                    return '<button type="button" class="ef-branch-opt" data-branch-id="' + escapeHtml(choice.branch_id) + '">'
                        + '<strong>' + escapeHtml(choice.branch_name || choice.branch_id) + '</strong>'
                        + '<span>' + escapeHtml(choice.branch_id) + '</span></button>';
                }).join('') + '</div>';
            }
            modal.innerHTML = '<div class="ef-branch-card">'
                + '<div class="ef-branch-head"><h3>Select branch</h3><p>Choose the branch to open ' + escapeHtml(app.title) + ' for.</p></div>'
                + body
                + '<div class="ef-branch-foot"><button type="button" class="ef-branch-cancel" data-branch-cancel="1">Cancel</button></div>'
                + '</div>';
            modal.addEventListener('click', function(event) {
                if (event.target === modal || event.target.closest('[data-branch-cancel]')) {
                    closeBranchChooser();
                    return;
                }
                const option = event.target.closest('.ef-branch-opt');
                if (option) {
                    const branchId = option.getAttribute('data-branch-id') || '';
                    closeBranchChooser();
                    navigateToApp(app, branchId);
                }
            });
            document.body.appendChild(modal);
            document.addEventListener('keydown', onBranchChooserKey, true);
            const first = modal.querySelector('.ef-branch-opt') || modal.querySelector('[data-branch-cancel]');
            if (first) {
                first.focus();
            }
        }

        /**
         * Open an app: pick from the branches this user holds for the selected brand.
         * One branch opens straight away; several show the chooser; none is refused.
         */
        function openAppWithBranch(app) {
            if (!isEmployeeDirectoryApp(app)) {
                navigateToApp(app, '');
                return;
            }
            const proceed = function() {
                const choices = branchChoicesForApp(app);
                if (choices.length === 1) {
                    navigateToApp(app, choices[0].branch_id);
                    return;
                }
                showBranchChooser(app, choices);
            };
            if (state.branchesReady) {
                proceed();
            } else {
                Promise.resolve(state.branchesPromise).then(proceed);
            }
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

            if (els.brandSelect) {
                els.brandSelect.addEventListener('change', function(event) {
                    state.brandId = String(event.target.value || '');
                    refreshVisibleApps();
                    loadMyBrandBranches(state.brandId);
                });
            }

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
                const launchLink = event.target.closest('a[data-app-id]');
                if (launchLink && !state.manageMode && event.button === 0
                    && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey) {
                    const launchApp = getAppById(launchLink.getAttribute('data-app-id'));
                    if (launchApp && !isControlCenterApp(launchApp)) {
                        event.preventDefault();
                        openAppWithBranch(launchApp);
                        return;
                    }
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
            bindEvents();
            apps = [];
            render();
            loadMyBrands();
            loadModuleAccess();
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', boot);
        } else {
            boot();
        }
    })();
</script>


