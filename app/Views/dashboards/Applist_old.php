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
        'url' => site_url('items/display_lable'),
        'icon' => 'fa-display',
        'tone' => 'orange',
        'category' => 'utilities',
        'pinned' => false,
    ],
];



$ef_apps_json = json_encode($ef_applications, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES);
$initial_visible_count = 8;
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<div id="page-content" class="page-wrapper clearfix ef-apps-page">
    <div class="ef-apps-shell">
        <header class="ef-apps-header">
            <div class="ef-apps-header-copy">
                <h1>Applications</h1>
                <p>Access and manage all your business applications from one place.</p>
            </div>
            <div class="ef-apps-header-actions">
                <button type="button" class="ef-apps-btn ef-apps-btn-light" id="efAppsManageBtn" aria-pressed="false">
                    <i class="fa-solid fa-gear"></i> Manage Apps
                </button>
                <div class="ef-apps-view-toggle" role="group" aria-label="View mode">
                    <button type="button" class="is-active" data-view="grid" aria-label="Grid view">
                        <i class="fa-solid fa-grip"></i>
                    </button>
                    <button type="button" data-view="list" aria-label="List view">
                        <i class="fa-solid fa-list"></i>
                    </button>
                </div>
            </div>
        </header>

        <div class="ef-apps-manage-banner is-hidden" id="efAppsManageBanner">
            <i class="fa-solid fa-thumbtack"></i>
            <span>Manage mode is on. Click an app to pin or unpin it.</span>
            <button type="button" id="efAppsManageDoneBtn">Done</button>
        </div>

        <section class="ef-apps-pinned" aria-label="Pinned applications">
            <div class="ef-apps-section-label">
                <i class="fa-solid fa-thumbtack"></i> Pinned
            </div>
            <div class="ef-apps-pinned-row" id="efAppsPinnedRow"></div>
        </section>

        <section class="ef-apps-toolbar" aria-label="Search and filters">
            <div class="ef-apps-toolbar-primary">
                <div class="ef-apps-search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="search" id="efAppsSearch" placeholder="Search applications..." autocomplete="off">
                </div>
                <label class="ef-apps-select-wrap">
                    <select id="efAppsSort" aria-label="Sort applications">
                        <option value="default">Default order</option>
                        <option value="title-asc">Name A-Z</option>
                        <option value="title-desc">Name Z-A</option>
                    </select>
                    <i class="fa-solid fa-chevron-down"></i>
                </label>
            </div>
            <div class="ef-apps-filters" id="efAppsFilters">
                <button type="button" class="is-active" data-category="all">All</button>
                <button type="button" data-category="operations">Operations</button>
                <button type="button" data-category="people">People</button>
                <button type="button" data-category="sales">Sales</button>
                <button type="button" data-category="management">Management</button>
                <button type="button" data-category="utilities">Utilities</button>
            </div>
        </section>

        <section class="ef-apps-grid-section" aria-label="Applications">
            <div class="ef-apps-grid" id="efAppsMainGrid"></div>
            <div class="ef-apps-toggle-wrap">
                <button type="button" class="ef-apps-toggle-btn" id="efAppsToggleBtn" aria-expanded="false">
                    Discover more
                </button>
            </div>
            <div class="ef-apps-more-wrap is-hidden" id="efAppsMoreWrap">
                <div class="ef-apps-grid" id="efAppsMoreGrid"></div>
            </div>
        </section>
    </div>
</div>

<style>
    .ef-apps-page {
        background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%) !important;
        min-height: calc(100vh - var(--ki-topbar-height, 60px)) !important;
        padding: clamp(10px, 1.4vw, 18px) !important;
    }

    .ef-apps-shell {
        max-width: min(1280px, 100%);
        margin: 0 auto;
    }

    .ef-apps-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 18px;
    }

    .ef-apps-header h1 {
        margin: 0 0 4px;
        font-size: clamp(22px, 2vw, 28px);
        line-height: 1.15;
        font-weight: 700;
        color: #0f172a;
    }

    .ef-apps-header p {
        margin: 0;
        color: #64748b;
        font-size: 14px;
    }

    .ef-apps-header-actions {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .ef-apps-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        min-height: 36px;
        padding: 0 14px;
        border-radius: 10px;
        border: 1px solid #dbe3f0;
        background: #fff;
        color: #334155;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
    }

    .ef-apps-btn.is-active {
        background: #eff6ff;
        border-color: #93c5fd;
        color: #1d4ed8;
    }

    .ef-apps-view-toggle {
        display: inline-flex;
        padding: 4px;
        border-radius: 12px;
        background: #fff;
        border: 1px solid #e2e8f0;
        gap: 4px;
    }

    .ef-apps-view-toggle button {
        width: 32px;
        height: 32px;
        border: 0;
        border-radius: 10px;
        background: transparent;
        color: #64748b;
        cursor: pointer;
    }

    .ef-apps-view-toggle button.is-active {
        background: #2563eb;
        color: #fff;
    }

    .ef-apps-manage-banner {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 18px;
        padding: 12px 14px;
        border-radius: 12px;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1e40af;
        font-size: 13px;
        font-weight: 600;
    }

    .ef-apps-manage-banner.is-hidden {
        display: none;
    }

    .ef-apps-manage-banner button {
        margin-left: auto;
        border: 0;
        background: #2563eb;
        color: #fff;
        border-radius: 999px;
        padding: 6px 12px;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
    }

    .ef-apps-pinned {
        margin-bottom: 16px;
    }

    .ef-apps-section-label {
        display: flex;
        align-items: center;
        gap: 6px;
        margin-bottom: 10px;
        color: #475569;
        font-size: 13px;
        font-weight: 600;
    }

    .ef-apps-pinned-row {
        display: flex;
        gap: 10px;
        overflow-x: auto;
        padding-bottom: 2px;
    }

    .ef-apps-pinned-card {
        min-width: 104px;
        height: 82px;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        background: #fff;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 6px;
        position: relative;
    }

    .ef-apps-pinned-link {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 6px;
        width: 100%;
        height: 100%;
        padding: 10px 8px 8px;
        text-decoration: none;
        color: inherit;
    }

    .ef-apps-pinned-card .ef-apps-icon {
        width: 30px;
        height: 30px;
        border-radius: 8px;
        font-size: 13px;
    }

    .ef-apps-pinned-card span {
        font-size: 11px;
        font-weight: 600;
        color: #1e293b;
        text-align: center;
        padding: 0 8px;
    }

    .ef-apps-pin-badge,
    .ef-apps-pin-btn {
        position: absolute;
        top: 6px;
        right: 6px;
        width: 24px;
        height: 24px;
        border: 0;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.95);
        color: #94a3b8;
        font-size: 11px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        padding: 0;
        z-index: 2;
        transition: color 0.15s ease, background 0.15s ease;
    }

    .ef-apps-pin-btn:hover,
    .ef-apps-pin-badge:hover {
        color: #2563eb;
        background: #eff6ff;
    }

    .ef-apps-pin-btn.is-pinned,
    .ef-apps-pin-badge.is-pinned {
        color: #2563eb;
    }

    .ef-apps-toolbar {
        display: flex;
        flex-direction: column;
        gap: 10px;
        margin-bottom: 18px;
    }

    .ef-apps-toolbar-primary {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .ef-apps-search {
        display: flex;
        align-items: center;
        gap: 8px;
        flex: 1 1 280px;
        max-width: 420px;
        min-height: 38px;
        padding: 0 12px;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        background: #fff;
        color: #94a3b8;
    }

    .ef-apps-search input {
        width: 100%;
        border: 0;
        outline: 0;
        background: transparent;
        color: #0f172a;
        font-size: 13px;
    }

    .ef-apps-select-wrap {
        position: relative;
        display: inline-flex;
        align-items: center;
        flex: 0 0 auto;
    }

    .ef-apps-select-wrap select {
        appearance: none;
        min-height: 38px;
        min-width: 148px;
        padding: 0 30px 0 12px;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        background: #fff;
        color: #334155;
        font-size: 13px;
        font-weight: 500;
    }

    .ef-apps-select-wrap i {
        position: absolute;
        right: 10px;
        pointer-events: none;
        color: #94a3b8;
        font-size: 11px;
    }

    .ef-apps-filters {
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
        align-items: center;
    }

    .ef-apps-filters button {
        min-height: 34px;
        padding: 0 12px;
        border-radius: 999px;
        border: 1px solid #e2e8f0;
        background: #fff;
        color: #475569;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
    }

    .ef-apps-filters button.is-active {
        background: #2563eb;
        border-color: #2563eb;
        color: #fff;
    }

    .ef-apps-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(min(100%, 260px), 1fr));
        gap: clamp(10px, 1.2vw, 12px);
    }

    .ef-apps-grid.is-list {
        grid-template-columns: 1fr;
    }

    .ef-apps-card {
        display: flex;
        align-items: center;
        gap: 12px;
        min-height: 80px;
        padding: 14px 16px;
        border-radius: 14px;
        border: 1px solid #e8edf5;
        background: #fff;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
        text-decoration: none;
        color: inherit;
        transition: 0.2s ease;
        cursor: pointer;
        width: 100%;
        text-align: left;
        position: relative;
    }

    .ef-apps-card:hover {
        transform: translateY(-2px);
        border-color: #bfdbfe;
    }

    .ef-apps-card.is-manage-mode {
        cursor: pointer;
    }

    .ef-apps-card.is-pinned-target {
        border-color: #93c5fd;
        box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.12);
    }

    .ef-apps-icon {
        width: 40px;
        height: 40px;
        min-width: 40px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        font-size: 16px;
    }

    .ef-apps-icon.tone-blue {
        background: linear-gradient(135deg, #2563eb, #3b82f6);
    }

    .ef-apps-icon.tone-green {
        background: linear-gradient(135deg, #16a34a, #22c55e);
    }

    .ef-apps-icon.tone-orange {
        background: linear-gradient(135deg, #f97316, #fb923c);
    }

    .ef-apps-icon.tone-purple {
        background: linear-gradient(135deg, #7c3aed, #a855f7);
    }

    .ef-apps-icon.tone-teal {
        background: linear-gradient(145deg, #0f766e, #0891b2);
    }

    .ef-apps-card-copy {
        flex: 1;
        min-width: 0;
    }

    .ef-apps-card-copy h3 {
        margin: 0 0 4px;
        font-size: 14px;
        font-weight: 700;
        color: #0f172a;
    }

    .ef-apps-card-copy p {
        margin: 0;
        color: #64748b;
        font-size: 12px;
        line-height: 1.4;
    }

    .ef-apps-card-arrow {
        color: #94a3b8;
        font-size: 12px;
        flex-shrink: 0;
    }

    .ef-apps-card.is-pinned {
        border-color: #bfdbfe;
        background: #f8fbff;
    }

    .ef-apps-toggle-wrap {
        display: flex;
        justify-content: center;
        margin-top: 18px;
    }

    .ef-apps-toggle-btn {
        border: 0;
        background: transparent;
        color: #1a73e8;
        font-size: 13px;
        font-weight: 600;
        padding: 6px 10px;
        border-radius: 999px;
        cursor: pointer;
    }

    .ef-apps-toggle-btn.is-hidden {
        display: none;
    }

    .ef-apps-toggle-btn:hover {
        background: rgba(26, 115, 232, 0.08);
    }

    .ef-apps-more-wrap {
        margin-top: 10px;
        max-height: 52vh;
        overflow-y: auto;
        padding-right: 4px;
    }

    .ef-apps-more-wrap.is-hidden {
        display: none;
    }

    .ef-apps-more-wrap::-webkit-scrollbar {
        width: 8px;
    }

    .ef-apps-more-wrap::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 999px;
    }

    .ef-apps-empty {
        grid-column: 1 / -1;
        padding: 36px 20px;
        text-align: center;
        border: 1px dashed #dbe3f0;
        border-radius: 18px;
        color: #64748b;
        background: #fff;
    }

    @media (max-width: 767px) {
        .ef-apps-page {
            padding: 10px !important;
        }

        .ef-apps-header {
            flex-direction: column;
            gap: 10px;
        }

        .ef-apps-header-actions {
            width: 100%;
            justify-content: space-between;
        }

        .ef-apps-toolbar-primary {
            flex-direction: column;
            align-items: stretch;
        }

        .ef-apps-search {
            max-width: none;
            flex: 1 1 auto;
        }

        .ef-apps-select-wrap select {
            width: 100%;
        }

        .ef-apps-filters {
            gap: 5px;
        }

        .ef-apps-filters button {
            min-height: 32px;
            padding: 0 10px;
            font-size: 11px;
        }
    }

    @media (max-width: 359px) {
        .ef-apps-header h1 {
            font-size: 18px;
        }

        .ef-apps-pinned-card {
            min-width: 92px;
            height: 76px;
        }

        .ef-apps-card {
            min-height: 72px;
            padding: 11px 12px;
        }

        .ef-apps-icon {
            width: 36px;
            height: 36px;
            min-width: 36px;
            font-size: 14px;
        }
    }
</style>

<script>
    (function() {
        const STORAGE_KEY = 'efactor_pinned_apps_v1';
        const INITIAL_VISIBLE = <?php echo (int) $initial_visible_count; ?>;
        const apps = <?php echo $ef_apps_json; ?>;

        const state = {
            category: 'all',
            search: '',
            sort: 'default',
            view: 'grid',
            expanded: false,
            manageMode: false,
            pinnedIds: []
        };

        let els = {};

        function initElements() {
            els = {
                shell: document.querySelector('.ef-apps-shell'),
                pinnedRow: document.getElementById('efAppsPinnedRow'),
                mainGrid: document.getElementById('efAppsMainGrid'),
                moreGrid: document.getElementById('efAppsMoreGrid'),
                moreWrap: document.getElementById('efAppsMoreWrap'),
                toggleBtn: document.getElementById('efAppsToggleBtn'),
                manageBtn: document.getElementById('efAppsManageBtn'),
                manageBanner: document.getElementById('efAppsManageBanner'),
                manageDoneBtn: document.getElementById('efAppsManageDoneBtn'),
                searchInput: document.getElementById('efAppsSearch'),
                sortSelect: document.getElementById('efAppsSort'),
                filtersWrap: document.getElementById('efAppsFilters')
            };
        }

        function escapeHtml(value) {
            return String(value || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function loadPinnedIds() {
            try {
                const saved = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');
                if (Array.isArray(saved) && saved.length) {
                    state.pinnedIds = saved.filter(function(id) {
                        return apps.some(function(app) {
                            return app.id === id;
                        });
                    });
                    return;
                }
            } catch (error) {
                console.warn('Pinned apps restore failed', error);
            }

            state.pinnedIds = apps.filter(function(app) {
                return app.pinned;
            }).map(function(app) {
                return app.id;
            });
        }

        function savePinnedIds() {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(state.pinnedIds));
        }

        function getAppById(id) {
            return apps.find(function(app) {
                return app.id === id;
            });
        }

        function sortApps(list) {
            const sorted = list.slice();

            if (state.sort === 'title-asc') {
                sorted.sort(function(a, b) {
                    return a.title.localeCompare(b.title);
                });
            } else if (state.sort === 'title-desc') {
                sorted.sort(function(a, b) {
                    return b.title.localeCompare(a.title);
                });
            } else {
                sorted.sort(function(a, b) {
                    return a.order - b.order;
                });
            }

            return sorted;
        }

        function getFilteredApps() {
            let list = apps.slice();

            if (state.category !== 'all') {
                list = list.filter(function(app) {
                    return app.category === state.category;
                });
            }

            if (state.search) {
                const query = state.search.toLowerCase();
                list = list.filter(function(app) {
                    return (app.title + ' ' + app.description).toLowerCase().indexOf(query) !== -1;
                });
            }

            return sortApps(list);
        }

        function renderIcon(app) {
            return '<span class="ef-apps-icon tone-' + escapeHtml(app.tone) + '"><i class="fa-solid ' + escapeHtml(app.icon) + '"></i></span>';
        }

        function renderPinButton(app, extraClass) {
            const isPinned = state.pinnedIds.indexOf(app.id) !== -1;
            const label = isPinned ? 'Unpin ' + app.title : 'Pin ' + app.title;
            const pinnedClass = isPinned ? ' is-pinned' : '';

            return '<button type="button" class="ef-apps-pin-btn' + pinnedClass + (extraClass || '') + '" data-pin-toggle="' + escapeHtml(app.id) + '" aria-label="' + escapeHtml(label) + '" title="' + escapeHtml(label) + '">' +
                '<i class="fa-solid fa-thumbtack"></i>' +
                '</button>';
        }

        function renderAppCard(app) {
            const isPinned = state.pinnedIds.indexOf(app.id) !== -1;
            const manageClass = state.manageMode ? ' is-manage-mode' : '';
            const pinnedClass = isPinned ? ' is-pinned' : '';
            const pinBtn = renderPinButton(app);
            const arrow = '<i class="fa-solid fa-chevron-right ef-apps-card-arrow"></i>';

            if (state.manageMode) {
                return '<div class="ef-apps-card' + manageClass + pinnedClass + '" data-app-id="' + escapeHtml(app.id) + '" role="button" tabindex="0">' +
                    pinBtn +
                    renderIcon(app) +
                    '<div class="ef-apps-card-copy"><h3>' + escapeHtml(app.title) + '</h3><p>' + escapeHtml(app.description) + '</p></div>' +
                    arrow +
                    '</div>';
            }

            const target = app.external ? ' target="_blank" rel="noopener noreferrer"' : '';
            return '<a href="' + escapeHtml(app.url) + '" class="ef-apps-card' + pinnedClass + '"' + target + ' data-app-id="' + escapeHtml(app.id) + '">' +
                pinBtn +
                renderIcon(app) +
                '<div class="ef-apps-card-copy"><h3>' + escapeHtml(app.title) + '</h3><p>' + escapeHtml(app.description) + '</p></div>' +
                arrow +
                '</a>';
        }

        function togglePin(appId) {
            if (!appId) {
                return;
            }

            const index = state.pinnedIds.indexOf(appId);

            if (index === -1) {
                state.pinnedIds.push(appId);
            } else {
                state.pinnedIds.splice(index, 1);
            }

            savePinnedIds();
            render();
        }

        function renderPinned() {
            const pinnedApps = state.pinnedIds.map(getAppById).filter(Boolean);

            if (!pinnedApps.length) {
                els.pinnedRow.innerHTML = '<div class="ef-apps-empty" style="min-width:220px;padding:18px 14px;">No pinned apps yet.</div>';
                return;
            }

            els.pinnedRow.innerHTML = pinnedApps.map(function(app) {
                const target = app.external ? ' target="_blank" rel="noopener noreferrer"' : '';
                return '<div class="ef-apps-pinned-card">' +
                    renderPinButton(app, ' ef-apps-pin-badge') +
                    '<a href="' + escapeHtml(app.url) + '" class="ef-apps-pinned-link"' + target + '>' +
                    renderIcon(app) +
                    '<span>' + escapeHtml(app.title) + '</span>' +
                    '</a>' +
                    '</div>';
            }).join('');
        }

        function renderGrids() {
            const filteredApps = getFilteredApps();
            const gridClass = 'ef-apps-grid' + (state.view === 'list' ? ' is-list' : '');

            if (!filteredApps.length) {
                els.mainGrid.className = gridClass;
                els.mainGrid.innerHTML = '<div class="ef-apps-empty">No applications match your search or filters.</div>';
                els.moreWrap.classList.add('is-hidden');
                els.toggleBtn.classList.add('is-hidden');
                els.moreGrid.innerHTML = '';
                return;
            }

            const mainApps = filteredApps.slice(0, INITIAL_VISIBLE);
            const extraApps = filteredApps.slice(INITIAL_VISIBLE);

            els.mainGrid.className = gridClass;
            els.mainGrid.innerHTML = mainApps.map(renderAppCard).join('');

            if (extraApps.length > 0) {
                els.toggleBtn.classList.remove('is-hidden');
                els.toggleBtn.textContent = state.expanded ? 'Show less' : 'Discover more';
                els.toggleBtn.setAttribute('aria-expanded', state.expanded ? 'true' : 'false');

                if (state.expanded) {
                    els.moreWrap.classList.remove('is-hidden');
                    els.moreGrid.className = gridClass;
                    els.moreGrid.innerHTML = extraApps.map(renderAppCard).join('');
                } else {
                    els.moreWrap.classList.add('is-hidden');
                    els.moreGrid.innerHTML = '';
                }
            } else {
                els.toggleBtn.classList.add('is-hidden');
                els.moreWrap.classList.add('is-hidden');
                els.moreGrid.innerHTML = '';
            }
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

            els.filtersWrap.addEventListener('click', function(event) {
                const button = event.target.closest('button[data-category]');
                if (!button) {
                    return;
                }

                state.category = button.getAttribute('data-category');
                els.filtersWrap.querySelectorAll('button').forEach(function(item) {
                    item.classList.toggle('is-active', item === button);
                });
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

            els.manageBtn.addEventListener('click', function() {
                setManageMode(!state.manageMode);
            });

            els.manageDoneBtn.addEventListener('click', function() {
                setManageMode(false);
            });

            els.toggleBtn.addEventListener('click', function() {
                state.expanded = !state.expanded;
                render();

                if (state.expanded) {
                    els.moreWrap.scrollIntoView({
                        behavior: 'smooth',
                        block: 'nearest'
                    });
                }
            });

            els.shell.addEventListener('click', function(event) {
                const pinButton = event.target.closest('[data-pin-toggle]');
                if (pinButton) {
                    event.preventDefault();
                    event.stopPropagation();
                    togglePin(pinButton.getAttribute('data-pin-toggle'));
                    return;
                }

                if (!state.manageMode) {
                    return;
                }

                const card = event.target.closest('[data-app-id].ef-apps-card');
                if (!card || event.target.closest('[data-pin-toggle]')) {
                    return;
                }

                event.preventDefault();
                togglePin(card.getAttribute('data-app-id'));
            });

            els.shell.addEventListener('keydown', function(event) {
                if (!state.manageMode || (event.key !== 'Enter' && event.key !== ' ')) {
                    return;
                }

                const card = event.target.closest('[data-app-id].ef-apps-card');
                if (!card) {
                    return;
                }

                event.preventDefault();
                togglePin(card.getAttribute('data-app-id'));
            });
        }

        function boot() {
            initElements();
            if (!els.shell) {
                return;
            }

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