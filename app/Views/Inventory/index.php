<?php
$inventory_roles = isset($inventory_roles) && is_array($inventory_roles) ? $inventory_roles : array('inv_viewer');
$inventory_permissions = isset($inventory_permissions) && is_array($inventory_permissions) ? $inventory_permissions : array('inventory.access');
$inventory_dashboard_variant = isset($inventory_dashboard_variant) ? (string) $inventory_dashboard_variant : 'inv_viewer';
$inventory_context = isset($inventory_context) && is_array($inventory_context) ? $inventory_context : array();
$inventory_context_options = isset($inventory_context_options) && is_array($inventory_context_options) ? $inventory_context_options : array();
$inventory_permissions_json = esc(json_encode(array_values($inventory_permissions)));
$inventory_roles_json = esc(json_encode(array_values($inventory_roles)));
$inventory_context_json = esc(json_encode($inventory_context));
$inventory_context_options_json = esc(json_encode($inventory_context_options));
$inventory_user_avatar = isset($inventory_user_avatar) ? trim((string) $inventory_user_avatar) : '';
$inventory_user_initials_source = isset($inventory_user_name) ? trim((string) $inventory_user_name) : 'Inventory User';
$inventory_user_initials_parts = preg_split('/\s+/', $inventory_user_initials_source);
$inventory_user_initials = '';
foreach ($inventory_user_initials_parts as $inventory_user_initials_part) {
    if ($inventory_user_initials_part !== '') {
        $inventory_user_initials .= strtoupper(substr($inventory_user_initials_part, 0, 1));
    }
    if (strlen($inventory_user_initials) >= 2) {
        break;
    }
}
if ($inventory_user_initials === '') {
    $inventory_user_initials = 'IU';
}


$inventory_brand_name = isset($inventory_context['brand_name']) && trim((string) $inventory_context['brand_name']) !== '' ? trim((string) $inventory_context['brand_name']) : 'ERP Inventory';
$inventory_brand_code = isset($inventory_context['brand_code']) ? trim((string) $inventory_context['brand_code']) : '';
$inventory_brand_logo = isset($inventory_context['brand_logo_url']) ? trim((string) $inventory_context['brand_logo_url']) : '';
$inventory_brand_initials_source = $inventory_brand_name !== '' ? $inventory_brand_name : 'Inventory';
$inventory_brand_initials = strtoupper(substr($inventory_brand_initials_source, 0, 1));
if ($inventory_brand_initials === '') {
    $inventory_brand_initials = 'I';
}

$inv_has_permission = function ($needles) use ($inventory_permissions, $inventory_context) {
    $needles = is_array($needles) ? $needles : array($needles);
    if (in_array('inventory.*', $inventory_permissions, true)) {
        return true;
    }
    foreach ($needles as $needle) {
        if (in_array($needle, $inventory_permissions, true)) {
            return true;
        }
    }
    $level = isset($inventory_context['access_level']) ? strtolower((string) $inventory_context['access_level']) : '';
    if (in_array($level, array('owner', 'admin'), true) && in_array('admin_or_owner', $needles, true)) {
        return true;
    }
    return false;
};

$canManageCompany = $inv_has_permission(array('inventory.company.manage', 'inventory.settings.manage', 'admin_or_owner'));
$canManageAccess = $inv_has_permission(array('inventory.access_control.manage', 'admin_or_owner'));
$canOpenMasters = $inv_has_permission(array('inventory.masters.manage', 'inventory.masters.items.manage'));
$canOpenWarehouses = $inv_has_permission(array('inventory.masters.manage', 'inventory.warehouse_location.manage'));
$canOpenBoms = $inv_has_permission(array('inventory.masters.manage', 'inventory.bom_readiness.manage'));
$canOpenPlanning = $inv_has_permission(array('inventory.planning.view', 'inventory.planning.manage_rules', 'inventory.planning.send_suggestion'));
$canOpenReports = $inv_has_permission(array('inventory.reports.view', 'inventory.reports.valuation'));
$canOpenStock = $inv_has_permission(array('inventory.stock.view', 'inventory.stock.stock_in', 'inventory.stock.stock_out'));
$ilgOperationalOnly = \App\Services\Inventory\InventoryLogisticsAccess::operationalOnly($inventory_roles);
$drOperationalOnly = !empty($inventory_roles) && !array_diff($inventory_roles, array('inventory_recovery_operator'));
$inventorySettingsLandingPage = 'inventory-settings';
?>
<!DOCTYPE html>
<html lang="en" data-theme="light" data-inventory-accent="royal">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($page_title ?? 'Inventory Dashboard') ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600&display=swap" rel="stylesheet">

    <script>
        (function(){
            try {
                var accent = localStorage.getItem('inventory_accent_theme') || 'royal';
                document.documentElement.setAttribute('data-inventory-accent', accent);
            } catch (ignore) {}
        }());
    </script>
    <link rel="stylesheet" href="<?= base_url('Inventory_Assets/css/inventory.css') ?>?v=20261106-global-loader">
    <link rel="stylesheet" href="<?= base_url('HRMS_Assets/css/erp-scrollbars.css') ?>?v=20261024-hrms-sidebar">
    <link rel="stylesheet" href="<?= base_url('Inventory_Assets/css/inventory-accent-themes.css') ?>?v=20261214-royal-default">
    <link rel="stylesheet" href="<?= base_url('Inventory_Assets/css/inventory-enterprise-ui.css') ?>?v=20261031-navbar-surface">
    <link rel="stylesheet" href="<?= base_url('Inventory_Assets/css/inventory-priority-pages-v2.css') ?>?v=20261028-enterprise-preferences">

</head>
<body class="inv-premium-ui">
    <div
        class="inv-shell"
        id="inventoryApp"
        data-page-url="<?= site_url('inventory/page') ?>"
        data-home-url="<?= site_url('inventory') ?>"
        data-csrf-name="<?= esc(function_exists('csrf_token') ? csrf_token() : 'rise_csrf_token') ?>"
        data-csrf-hash="<?= esc(function_exists('csrf_hash') ? csrf_hash() : '') ?>"
        data-csrf-header="<?= esc(function_exists('csrf_header') ? csrf_header() : 'X-CSRF-TOKEN') ?>"
        data-active-page="<?= esc($active_page ?? 'dashboard') ?>"
        data-page-title="<?= esc($page_title ?? 'Inventory Dashboard') ?>"
        data-page-subtitle="<?= esc($page_subtitle ?? 'Inventory & Warehouse') ?>"
        data-inventory-roles='<?= $inventory_roles_json ?>'
        data-inventory-permissions='<?= $inventory_permissions_json ?>'
        data-dashboard-variant="<?= esc($inventory_dashboard_variant) ?>"
        data-inventory-context='<?= $inventory_context_json ?>'
        data-inventory-context-options='<?= $inventory_context_options_json ?>'
        data-notifications-url="<?= site_url('api/v1/inventory/notifications') ?>"
        data-notification-read-url="<?= site_url('api/v1/inventory/notifications/read') ?>"
        data-notification-read-all-url="<?= site_url('api/v1/inventory/notifications/read-all') ?>"
    >
        <div class="inv-mobile-backdrop inv-sidebar-backdrop" id="inventoryBackdrop"></div>

        <aside class="inv-sidebar" id="inventorySidebar" aria-label="Inventory sidebar">
            <div class="inv-brand">
                <div class="inv-brand-icon inv-brand-logo" id="inventorySidebarBrandLogo">
                    <?php if ($inventory_brand_logo !== ''): ?>
                        <img src="<?= esc($inventory_brand_logo) ?>" alt="<?= esc($inventory_brand_name) ?> logo">
                    <?php else: ?>
                        <span><?= esc($inventory_brand_initials) ?></span>
                    <?php endif; ?>
                </div>
                <div class="inv-brand-text">
                    <strong id="inventorySidebarBrandName"><?= esc($inventory_brand_name) ?></strong>
                    <span><?= esc($inventory_brand_code !== '' ? $inventory_brand_code . ' • Inventory' : 'Inventory & Warehouse') ?></span>
                </div>
            </div>

            <nav class="inv-nav" id="inventoryNav" data-erp-scroll="sidebar">
                <?php if (!$drOperationalOnly && ($inv_has_permission(array('inventory.dashboard.view')) || (!$inv_has_permission(array('inventory.logistics.gate_exit','inventory.logistics.prepare')) && $inv_has_permission(array('inventory.access'))))): ?>
                <button data-permission="inventory.dashboard.view" type="button" class="inv-nav-link is-active" data-page="dashboard" data-title="Inventory Dashboard" data-subtitle="Inventory & Warehouse • Overview">
                    <span><i data-lucide="layout-dashboard"></i> Dashboard</span>
                </button>
                <?php endif; ?>

                <?php if ($canOpenMasters || $canOpenWarehouses || $canOpenBoms): ?>
                <div class="inv-nav-group">
                    <button type="button" class="inv-nav-group-toggle">
                        <span><i data-lucide="sliders-horizontal"></i> Setup / Masters</span>
                        <i data-lucide="chevron-down"></i>
                    </button>
                    <div class="inv-nav-submenu">
                        <?php if ($canOpenMasters): ?>
                        <button data-permission="inventory.masters.items.manage" type="button" class="inv-nav-sublink" data-page="item-masters" data-title="Item Masters" data-subtitle="Inventory & Warehouse • Items, Categories & Units">Item Masters</button>
                        <?php endif; ?>
                        <?php if ($canOpenWarehouses): ?>
                        <button data-permission="inventory.warehouse_location.manage" type="button" class="inv-nav-sublink" data-page="warehouse-setup" data-title="Warehouse Masters" data-subtitle="Inventory & Warehouse • Warehouses & Locations">Warehouse Masters</button>
                        <?php endif; ?>
                        <?php if ($canOpenBoms): ?>
                        <button data-permission="inventory.bom_readiness.manage" type="button" class="inv-nav-sublink" data-page="boms" data-title="BOM Masters" data-subtitle="Inventory & Warehouse • Production & Packaging BOM">BOM Masters</button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($inv_has_permission(array('inventory.identifier.view', 'inventory.identifier.manage'))): ?>
                <button data-permission="inventory.identifier.view" type="button" class="inv-nav-link" data-page="codes-labels" data-title="Codes &amp; Labels" data-subtitle="Inventory &amp; Warehouse • Identification">
                    <span><i data-lucide="barcode"></i> Codes &amp; Labels</span>
                </button>
                <?php endif; ?>

                <?php if ($inv_has_permission('inventory.inwards.view')): ?>
                <button data-permission="inventory.inwards.view" type="button" class="inv-nav-link" data-page="inwards" data-title="Inwards Management" data-subtitle="Inventory & Warehouse • Receiving">
                    <span><i data-lucide="package-plus"></i> Inwards</span>
                </button>
                <?php endif; ?>

                <?php if ($canOpenStock): ?>
                <div class="inv-nav-group">
                    <button type="button" class="inv-nav-group-toggle">
                        <span><i data-lucide="activity"></i> Stock Control</span>
                        <i data-lucide="chevron-down"></i>
                    </button>
                    <div class="inv-nav-submenu">
                        <?php if ($inv_has_permission('inventory.stock.view')): ?>
                        <button data-permission="inventory.stock.view" type="button" class="inv-nav-sublink" data-page="stock-control" data-title="Stock Overview" data-subtitle="Inventory • Stock Control">Overview</button>
                        <?php endif; ?>
                        <?php if ($inv_has_permission('inventory.stock.stock_in')): ?>
                        <button data-permission="inventory.stock.stock_in" type="button" class="inv-nav-sublink" data-page="stock-in" data-title="Stock In" data-subtitle="Inventory • Stock Control">Stock In</button>
                        <?php endif; ?>
                        <?php if ($inv_has_permission('inventory.stock.stock_out')): ?>
                        <button data-permission="inventory.stock.stock_out" type="button" class="inv-nav-sublink" data-page="stock-out" data-title="Stock Out" data-subtitle="Inventory • Stock Control">Stock Out</button>
                        <?php endif; ?>
                        <?php if ($inv_has_permission('inventory.stock.view')): ?>
                        <button data-permission="inventory.stock.view" type="button" class="inv-nav-sublink" data-page="warehouse-stock" data-title="Current Stock" data-subtitle="Inventory • Stock Control">Current Stock</button>
                        <button data-permission="inventory.stock.view" type="button" class="inv-nav-sublink" data-page="stock-ledger" data-title="Stock Ledger" data-subtitle="Inventory • Stock Control">Stock Ledger</button>
                        <?php endif; ?>
                        <?php if ($inv_has_permission('inventory.stock.count')): ?>
                        <button data-permission="inventory.stock.count" type="button" class="inv-nav-sublink" data-page="stock-audit" data-title="Stock Audit" data-subtitle="Inventory • Stock Control">Stock Audit</button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($canOpenPlanning): ?>
                <div class="inv-nav-group">
                    <button type="button" class="inv-nav-group-toggle">
                        <span><i data-lucide="shopping-bag"></i> Planning / Reorder</span>
                        <i data-lucide="chevron-down"></i>
                    </button>
                    <div class="inv-nav-submenu">
                        <?php if ($inv_has_permission('inventory.planning.view')): ?>
                        <button data-permission="inventory.planning.view" type="button" class="inv-nav-sublink" data-page="low-stock" data-title="Low Stock" data-subtitle="Inventory & Warehouse • Planning / Reorder">Low Stock</button>
                        <button data-permission="inventory.planning.view" type="button" class="inv-nav-sublink" data-page="no-movement" data-title="No Movement" data-subtitle="Inventory & Warehouse • Planning / Reorder">No Movement</button>
                        <?php endif; ?>
                        <?php if ($inv_has_permission('inventory.planning.manage_rules')): ?>
                        <button data-permission="inventory.planning.manage_rules" type="button" class="inv-nav-sublink" data-page="reorder-rules" data-title="Reorder Rules" data-subtitle="Inventory & Warehouse • Planning / Reorder">Reorder Rules</button>
                        <?php endif; ?>
                        <?php if ($inv_has_permission(array('inventory.planning.send_suggestion', 'inventory.planning.manage_rules'))): ?>
                        <button data-permission="inventory.planning.send_suggestion" type="button" class="inv-nav-sublink" data-page="purchase-suggestions" data-title="Purchase Suggestions" data-subtitle="Inventory & Warehouse • Planning / Reorder">Purchase Suggestions</button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($inv_has_permission(array('inventory.requests.view', 'inventory.requests.create'))): ?>
                <button data-permission="inventory.requests.view" type="button" class="inv-nav-link" data-page="requests" data-title="Requests" data-subtitle="Inventory & Warehouse • Request Center">
                    <span><i data-lucide="clipboard-list"></i> Requests</span>
                </button>
                <?php endif; ?>

                <?php if ($inv_has_permission('inventory.outwards.view')): ?>
                <button data-permission="inventory.outwards.view" type="button" class="inv-nav-link" data-page="outwards" data-title="Outwards Management" data-subtitle="Inventory & Warehouse • Outward Execution">
                    <span><i data-lucide="package-minus"></i> Outwards</span>
                </button>
                <?php endif; ?>

                <?php $ilgPolicy = \App\Services\Inventory\InventoryLogisticsAccess::class; $ilgGateOnly = $ilgPolicy::gateOnly($inventory_context); ?>
                <?php if ($inv_has_permission(array_merge($ilgPolicy::keys('overview'), $ilgPolicy::keys('passes'), $ilgPolicy::keys('returns')))): ?>
                <div class="inv-nav-group">
                    <button type="button" class="inv-nav-group-toggle">
                        <span><i data-lucide="truck"></i> Logistics</span>
                        <i data-lucide="chevron-down"></i>
                    </button>
                    <div class="inv-nav-submenu">
                        <?php if ($inv_has_permission($ilgPolicy::keys('overview'))): ?><button type="button" class="inv-nav-sublink" data-page="logistics-overview" data-title="Logistics Overview" data-subtitle="Inventory & Warehouse • Logistics">Overview</button><?php endif; ?>
                        <?php if ($inv_has_permission($ilgPolicy::keys('challans'))): ?><button type="button" class="inv-nav-sublink" data-page="logistics-challans" data-title="Challans" data-subtitle="Inventory & Warehouse • Logistics">Challans</button><?php endif; ?>
                        <?php if ($inv_has_permission($ilgPolicy::keys('passes'))): ?><button type="button" class="inv-nav-sublink" data-page="logistics-passes" data-title="Gate Passes" data-subtitle="Inventory & Warehouse • Logistics"><?= $ilgGateOnly ? 'Gate Verification' : 'Gate Passes' ?></button><?php endif; ?>
                        <?php if ($inv_has_permission($ilgPolicy::keys('returns'))): ?><button type="button" class="inv-nav-sublink" data-page="logistics-returns" data-title="Returns" data-subtitle="Inventory & Warehouse • Logistics">Returns</button><?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($inv_has_permission(array('inventory.stock.approve_adjustment','inventory.qc.inspect','inventory.recovery.repair')) && !$ilgOperationalOnly): ?>
                <button type="button" class="inv-nav-link" data-page="damage-register" data-title="Damage &amp; Recovery" data-subtitle="Inventory &amp; Warehouse • Damage &amp; Recovery">
                    <span><i data-lucide="wrench"></i> Damage &amp; Recovery</span>
                </button>
                <?php endif; ?>

                <?php if ($canOpenReports): ?>
                <div class="inv-nav-group">
                    <button type="button" class="inv-nav-group-toggle">
                        <span><i data-lucide="chart-column"></i> Reports</span>
                        <i data-lucide="chevron-down"></i>
                    </button>
                    <div class="inv-nav-submenu">
                        <?php if ($inv_has_permission('inventory.reports.view')): ?>
                        <button data-permission="inventory.reports.view" type="button" class="inv-nav-sublink" data-page="stock-summary-report" data-title="Stock Summary" data-subtitle="Inventory & Warehouse • Reports">Stock Summary</button>
                        <button data-permission="inventory.reports.view" type="button" class="inv-nav-sublink" data-page="stock-ledger-report" data-title="Stock Ledger Report" data-subtitle="Inventory & Warehouse • Reports">Stock Ledger Report</button>
                        <button data-permission="inventory.reports.view" type="button" class="inv-nav-sublink" data-page="warehouse-stock-report" data-title="Warehouse Stock Report" data-subtitle="Inventory & Warehouse • Reports">Warehouse Stock Report</button>
                        <button data-permission="inventory.reports.view" type="button" class="inv-nav-sublink" data-page="item-movement-report" data-title="Item Movement" data-subtitle="Inventory & Warehouse • Reports">Item Movement</button>
                        <button data-permission="inventory.reports.view" type="button" class="inv-nav-sublink" data-page="low-stock-report" data-title="Low Stock Report" data-subtitle="Inventory & Warehouse • Reports">Low Stock</button>
                        <button data-permission="inventory.reports.view" type="button" class="inv-nav-sublink" data-page="transfer-report" data-title="Transfer Report" data-subtitle="Inventory & Warehouse • Reports">Transfer Report</button>
                        <button data-permission="inventory.reports.view" type="button" class="inv-nav-sublink" data-page="adjustment-report" data-title="Adjustment Report" data-subtitle="Inventory & Warehouse • Reports">Adjustment Report</button>
                        <?php endif; ?>
                        <?php if ($inv_has_permission('inventory.reports.valuation')): ?>
                        <button data-permission="inventory.reports.valuation" type="button" class="inv-nav-sublink" data-page="valuation-report" data-title="Valuation Report" data-subtitle="Inventory & Warehouse • Reports">Valuation Report</button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($canManageAccess): ?>
                <div class="inv-nav-group">
                    <button type="button" class="inv-nav-group-toggle">
                        <span><i data-lucide="users-round"></i> Users &amp; Access</span>
                        <i data-lucide="chevron-down"></i>
                    </button>
                    <div class="inv-nav-submenu">
                        <button data-permission="inventory.access_control.manage" type="button" class="inv-nav-sublink" data-page="employees" data-title="User Directory" data-subtitle="Inventory & Warehouse • Users & Access">User Directory</button>
                        <button data-permission="inventory.access_control.manage" type="button" class="inv-nav-sublink" data-page="roles-permissions" data-title="Roles & Permissions" data-subtitle="Inventory & Warehouse • Users & Access">Roles & Permissions</button>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($ilgOperationalOnly || $drOperationalOnly): ?>
                <button type="button" class="inv-nav-link" data-page="my-profile" data-title="My Profile" data-subtitle="Inventory"><span><i data-lucide="user-round"></i> My Profile</span></button>
                <?php else: ?>
                <button data-permission="inventory.access" type="button" class="inv-nav-link" data-page="inventory-settings" data-title="Settings" data-subtitle="Inventory & Warehouse • Settings">
                    <span><i data-lucide="settings"></i> Settings</span>
                </button>
                <?php endif; ?>
            </nav>

            <div class="inv-sidebar-footer">
                <span>v1.0</span>
                <span>Inventory Module</span>
            </div>
        </aside>

        <section class="inv-workspace">
            <header class="inv-topbar">
                <h1 id="inventoryPageTitle" class="inv-sr-only"><?= esc($page_title ?? 'Inventory Dashboard') ?></h1>
                <p id="inventoryPageSubtitle" class="inv-sr-only"><?= esc($page_subtitle ?? 'Inventory & Warehouse • Overview') ?></p>

                <button type="button" class="inv-icon-btn inv-mobile-menu" id="inventoryMobileMenu" aria-label="Open menu">
                    <i data-lucide="menu"></i>
                </button>

                <?php if (!$ilgOperationalOnly && !$drOperationalOnly): ?><label class="inv-search-pill">
                    <i data-lucide="search"></i>
                    <input type="search" placeholder="Search items, SKU, reference, supplier, or request..." aria-label="Search inventory">
                    <kbd class="inv-search-kbd" aria-hidden="true">/</kbd>
                </label><?php endif; ?>

                <div class="inv-topbar-right">
                    <button
                        type="button"
                        class="inv-icon-btn inv-notification-btn"
                        id="inventoryNotificationToggle"
                        aria-label="Notifications"
                        aria-haspopup="true"
                        aria-expanded="false"
                        aria-controls="inventoryNotificationMenu"
                    >
                        <i data-lucide="bell"></i>
                        <span id="inventoryNotificationBadge" class="inv-notification-badge" hidden></span>
                    </button>

                    <?php if (!$ilgOperationalOnly && !$drOperationalOnly): ?><button
                        type="button"
                        class="inv-icon-btn"
                        data-page="<?= esc($inventorySettingsLandingPage) ?>"
                        data-title="Settings"
                        data-subtitle="Inventory & Warehouse • Settings"
                        aria-label="Settings"
                    >
                        <i data-lucide="settings"></i>
                    </button><?php endif; ?>

                    <button type="button" class="inv-mode-pill inv-theme-switch" id="inventoryThemeToggle" aria-label="Toggle dark and light mode" aria-pressed="false">
                        <span class="inv-theme-switch-track" aria-hidden="true">
                            <span class="inv-theme-switch-option inv-theme-switch-sun"><i data-lucide="sun"></i></span>
                            <span class="inv-theme-switch-option inv-theme-switch-moon"><i data-lucide="moon"></i></span>
                            <span class="inv-theme-switch-thumb"></span>
                        </span>
                        <span class="inv-sr-only" id="inventoryThemeText">Light mode</span>
                    </button>

                    <div class="inv-profile-wrap" id="inventoryProfileWrap">
                        <button type="button" class="inv-profile" id="inventoryProfileToggle" aria-haspopup="true" aria-expanded="false" aria-controls="inventoryProfileMenu">
                            <div class="inv-profile-avatar">
                                <?php if ($inventory_user_avatar !== ''): ?>
                                    <img src="<?= esc($inventory_user_avatar) ?>" alt="<?= esc($inventory_user_name ?? 'Inventory User') ?>">
                                <?php else: ?>
                                    <span><?= esc(substr($inventory_user_initials, 0, 2)) ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="inv-profile-meta">
                                <strong><?= esc($inventory_user_name ?? 'Inventory Admin') ?></strong>
                                <span><?= esc($inventory_user_role ?? 'Inventory Manager') ?></span>
                            </div>
                            <i data-lucide="chevron-down" class="inv-profile-chevron" aria-hidden="true"></i>
                        </button>

                        <div class="inv-profile-menu" id="inventoryProfileMenu" role="menu" aria-label="User profile menu">
                            <div class="inv-profile-menu-card">
                                <div class="inv-profile-menu-avatar">
                                    <?php if ($inventory_user_avatar !== ''): ?>
                                        <img src="<?= esc($inventory_user_avatar) ?>" alt="<?= esc($inventory_user_name ?? 'Inventory User') ?>">
                                    <?php else: ?>
                                        <span><?= esc(substr($inventory_user_initials, 0, 2)) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <strong><?= esc($inventory_user_name ?? 'Inventory User') ?></strong>
                                    <span><?= esc($inventory_user_role ?? 'Inventory User') ?></span>
                                </div>
                            </div>

                            <div class="inv-profile-menu-grid">
                                <?php if ($ilgOperationalOnly || $drOperationalOnly): ?>
                                <button type="button" class="inv-profile-menu-item" data-page="my-profile" data-title="My Profile" data-subtitle="Inventory" role="menuitem"><i data-lucide="user-round"></i><span>My Profile</span></button>
                                <?php else: ?>
                                <button type="button" class="inv-profile-menu-item" data-page="dashboard" data-title="Inventory Dashboard" data-subtitle="Inventory & Warehouse • Overview" role="menuitem">
                                    <i data-lucide="layout-dashboard"></i>
                                    <span>Dashboard</span>
                                </button>
                                <button type="button" class="inv-profile-menu-item" data-page="inventory-settings" data-title="Settings" data-subtitle="Inventory & Warehouse • Settings" role="menuitem">
                                    <i data-lucide="settings"></i>
                                    <span>Settings</span>
                                </button>
                                <?php endif; ?>
                                <?php if ($canManageAccess): ?>
                                    <div class="inv-profile-menu-divider"></div>
                                    <button type="button" class="inv-profile-menu-item inv-profile-menu-item-wide" data-page="employees" data-title="User Directory" data-subtitle="Inventory & Warehouse • Users & Access" role="menuitem">
                                        <i data-lucide="users"></i>
                                        <span>Users & Access</span>
                                    </button>
                                    <button type="button" class="inv-profile-menu-item inv-profile-menu-item-wide" data-page="roles-permissions" data-title="Roles & Permissions" data-subtitle="Inventory & Warehouse • Users & Access" role="menuitem">
                                        <i data-lucide="shield-check"></i>
                                        <span>Roles & Permissions</span>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <main class="inv-main" id="inventoryMain" data-erp-scroll="main" aria-busy="true">
                <div class="inv-page-loader is-active" id="inventoryPageLoader" role="status" aria-live="polite" aria-label="Loading Inventory page">
                    <div class="inv-page-loader-card">
                        <div class="inv-page-loader-spinner" aria-hidden="true">
                            <span></span>
                            <span></span>
                            <span></span>
                        </div>
                        <strong id="inventoryPageLoaderTitle">Loading Inventory</strong>
                        <span id="inventoryPageLoaderText">Preparing your workspace…</span>
                    </div>
                </div>
                <div class="inv-page-content" id="inventoryPageContent" aria-hidden="true">
                    <div class="inv-page-skeleton">
                        <div></div>
                        <div></div>
                        <div></div>
                    </div>
                </div>
            </main>
        </section>
    </div>

    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
    <script src="<?= base_url('HRMS_Assets/js/erp-scrollbars.js') ?>?v=20261024-hrms-sidebar"></script>
    <script src="<?= base_url('Inventory_Assets/js/inventory.js') ?>?v=20261217-csrf"></script>
    <script>
    // Display the user's initials when Factor's profile photo URL cannot be loaded.
    (function () {
        var initials = <?= json_encode(substr($inventory_user_initials, 0, 2), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        function applyInventoryAvatarFallback() {
            document.querySelectorAll('#inventoryProfileWrap .inv-profile-avatar img, #inventoryProfileWrap .inv-profile-menu-avatar img').forEach(function (img) {
                function showInitials() {
                    if (!img.parentNode) { return; }
                    var text = document.createElement('span');
                    text.textContent = initials || 'IU';
                    img.parentNode.replaceChild(text, img);
                }
                img.addEventListener('error', showInitials, { once: true });
                if (img.complete && img.naturalWidth === 0) { showInitials(); }
            });
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', applyInventoryAvatarFallback, { once: true });
        } else { applyInventoryAvatarFallback(); }
    }());
    </script>

</body>
</html>
