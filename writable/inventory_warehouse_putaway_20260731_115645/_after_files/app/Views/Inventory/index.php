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
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($page_title ?? 'Inventory Dashboard') ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="<?= base_url('Inventory_Assets/css/inventory.css') ?>?v=20260728-3742fa-item-masters">

</head>
<body>
    <div
        class="inv-shell"
        id="inventoryApp"
        data-page-url="<?= site_url('inventory/page') ?>"
        data-home-url="<?= site_url('inventory') ?>"
        data-active-page="<?= esc($active_page ?? 'dashboard') ?>"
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

            <nav class="inv-nav" id="inventoryNav">
                <button data-permission="inventory.dashboard.view" type="button" class="inv-nav-link is-active" data-page="dashboard" data-title="Inventory Dashboard" data-subtitle="Inventory & Warehouse • Overview">
                    <span><i data-lucide="layout-dashboard"></i> Dashboard</span>
                </button>

                <button data-permission="inventory.requests.view" type="button" class="inv-nav-link" data-page="requests" data-title="Requests" data-subtitle="Inventory & Warehouse • Request Center">
                    <span><i data-lucide="clipboard-list"></i> Requests</span>
                </button>

                <div class="inv-nav-group is-open">
                    <button type="button" class="inv-nav-group-toggle">
                        <span><i data-lucide="sliders-horizontal"></i> Setup / Masters</span>
                        <i data-lucide="chevron-down"></i>
                    </button>
                    <div class="inv-nav-submenu">
                        <button data-permission="inventory.masters.view" type="button" class="inv-nav-sublink" data-page="item-masters" data-title="Item Masters" data-subtitle="Inventory & Warehouse • Configurable Item Catalogue">Item Masters</button>
                        <button data-permission="inventory.masters.view" type="button" class="inv-nav-sublink" data-page="warehouses" data-title="Warehouses" data-subtitle="Inventory & Warehouse • Setup / Masters">Warehouses</button>
                        <button data-permission="inventory.masters.view" type="button" class="inv-nav-sublink" data-page="locations" data-title="Warehouse Locations" data-subtitle="Inventory & Warehouse • Setup / Masters">Warehouse Locations</button>
                        <button data-permission="inventory.storage_profile.manage" type="button" class="inv-nav-sublink" data-page="storage-profiles" data-title="Item Storage Profiles" data-subtitle="Inventory & Warehouse • Setup / Masters">Storage Profiles</button>
                        <button data-permission="inventory.masters.manage" type="button" class="inv-nav-sublink" data-page="opening-stock" data-title="Opening Stock" data-subtitle="Inventory & Warehouse • Setup / Masters">Opening Stock</button>
                    </div>
                </div>

                <div class="inv-nav-group">
                    <button type="button" class="inv-nav-group-toggle">
                        <span><i data-lucide="activity"></i> Stock Control</span>
                        <i data-lucide="chevron-down"></i>
                    </button>
                    <div class="inv-nav-submenu">
                        <button data-permission="inventory.stock.view" type="button" class="inv-nav-sublink" data-page="warehouse-stock" data-title="Warehouse Stock" data-subtitle="Inventory & Warehouse • Stock Control">Warehouse Stock</button>
                        <button data-permission="inventory.stock.view" type="button" class="inv-nav-sublink" data-page="stock-ledger" data-title="Stock Ledger" data-subtitle="Inventory & Warehouse • Stock Control">Stock Ledger</button>
                        <button data-permission="inventory.stock.stock_in" type="button" class="inv-nav-sublink" data-page="stock-in" data-title="Stock In" data-subtitle="Inventory & Warehouse • Stock Control">Stock In</button>
                        <button data-permission="inventory.stock.stock_out" type="button" class="inv-nav-sublink" data-page="stock-out" data-title="Stock Out" data-subtitle="Inventory & Warehouse • Stock Control">Stock Out</button>
                        <button data-permission="inventory.stock.transfer" type="button" class="inv-nav-sublink" data-page="stock-transfer" data-title="Stock Transfer" data-subtitle="Inventory & Warehouse • Stock Control">Stock Transfer</button>
                        <button data-permission="inventory.stock.adjust" type="button" class="inv-nav-sublink" data-page="stock-adjustment" data-title="Stock Adjustment" data-subtitle="Inventory & Warehouse • Stock Control">Stock Adjustment</button>
                        <button data-permission="inventory.stock.count" type="button" class="inv-nav-sublink" data-page="physical-stock-count" data-title="Physical Stock Count" data-subtitle="Inventory & Warehouse • Stock Control">Physical Stock Count</button>
                    </div>
                </div>

                <div class="inv-nav-group">
                    <button type="button" class="inv-nav-group-toggle">
                        <span><i data-lucide="shopping-bag"></i> Planning / Reorder</span>
                        <i data-lucide="chevron-down"></i>
                    </button>
                    <div class="inv-nav-submenu">
                        <button data-permission="inventory.planning.view" type="button" class="inv-nav-sublink" data-page="low-stock" data-title="Low Stock" data-subtitle="Inventory & Warehouse • Planning / Reorder">Low Stock</button>
                        <button data-permission="inventory.planning.manage_rules" type="button" class="inv-nav-sublink" data-page="reorder-rules" data-title="Reorder Rules" data-subtitle="Inventory & Warehouse • Planning / Reorder">Reorder Rules</button>
                        <button data-permission="inventory.planning.send_suggestion" type="button" class="inv-nav-sublink" data-page="purchase-suggestions" data-title="Purchase Suggestions" data-subtitle="Inventory & Warehouse • Planning / Reorder">Purchase Suggestions</button>
                    </div>
                </div>

                <div class="inv-nav-group">
                    <button type="button" class="inv-nav-group-toggle">
                        <span><i data-lucide="scan-line"></i> Tracking</span>
                        <i data-lucide="chevron-down"></i>
                    </button>
                    <div class="inv-nav-submenu">
                        <button data-permission="inventory.tracking.view" type="button" class="inv-nav-sublink" data-page="batches" data-title="Batches" data-subtitle="Inventory & Warehouse • Tracking">Batches</button>
                        <button data-permission="inventory.tracking.view" type="button" class="inv-nav-sublink" data-page="serial-numbers" data-title="Serial Numbers" data-subtitle="Inventory & Warehouse • Tracking">Serial Numbers</button>
                        <button data-permission="inventory.tracking.view" type="button" class="inv-nav-sublink" data-page="expiry-warranty" data-title="Expiry / Warranty" data-subtitle="Inventory & Warehouse • Tracking">Expiry / Warranty</button>
                        <button data-permission="inventory.tracking.manage" type="button" class="inv-nav-sublink" data-page="barcode-labels" data-title="Barcode Labels" data-subtitle="Inventory & Warehouse • Tracking">Barcode Labels</button>
                        <button data-permission="inventory.tracking.manage" type="button" class="inv-nav-sublink" data-page="rfid-tags" data-title="RFID Tags" data-subtitle="Inventory & Warehouse • Tracking">RFID Tags</button>
                        <button data-permission="inventory.tracking.view" type="button" class="inv-nav-sublink" data-page="scan-lookup" data-title="Scan Lookup" data-subtitle="Inventory & Warehouse • Tracking">Scan Lookup</button>
                        <button data-permission="inventory.item_locator.view" type="button" class="inv-nav-sublink" data-page="item-locator" data-title="Item Locator" data-subtitle="Inventory & Warehouse • Tracking">Item Locator</button>
                    </div>
                </div>

                <div class="inv-nav-group">
                    <button type="button" class="inv-nav-group-toggle">
                        <span><i data-lucide="truck"></i> Logistics</span>
                        <i data-lucide="chevron-down"></i>
                    </button>
                    <div class="inv-nav-submenu">
                        <button data-permission="inventory.logistics.inbound" type="button" class="inv-nav-sublink" data-page="inbound-deliveries" data-title="Inbound Deliveries" data-subtitle="Inventory & Warehouse • Logistics">Inbound Deliveries</button>
                        <button data-permission="inventory.putaway.view" type="button" class="inv-nav-sublink" data-page="putaway" data-title="Inbound Putaway" data-subtitle="Inventory & Warehouse • Logistics">Inbound Putaway</button>
                        <button data-permission="inventory.logistics.dispatch" type="button" class="inv-nav-sublink" data-page="outbound-dispatch" data-title="Outbound Dispatch" data-subtitle="Inventory & Warehouse • Logistics">Outbound Dispatch</button>
                        <button data-permission="inventory.logistics.dispatch" type="button" class="inv-nav-sublink" data-page="live-tracking" data-title="Live Tracking" data-subtitle="Inventory & Warehouse • Logistics">Live Tracking</button>
                        <button data-permission="inventory.logistics.gatepass" type="button" class="inv-nav-sublink" data-page="gate-pass" data-title="Gate Pass" data-subtitle="Inventory & Warehouse • Logistics">Gate Pass</button>
                        <button data-permission="inventory.logistics.pod" type="button" class="inv-nav-sublink" data-page="proof-of-delivery" data-title="Proof of Delivery" data-subtitle="Inventory & Warehouse • Logistics">Proof of Delivery</button>
                    </div>
                </div>

                <div class="inv-nav-group">
                    <button type="button" class="inv-nav-group-toggle">
                        <span><i data-lucide="chart-column"></i> Reports</span>
                        <i data-lucide="chevron-down"></i>
                    </button>
                    <div class="inv-nav-submenu">
                        <button data-permission="inventory.reports.view" type="button" class="inv-nav-sublink" data-page="stock-summary-report" data-title="Stock Summary" data-subtitle="Inventory & Warehouse • Reports">Stock Summary</button>
                        <button data-permission="inventory.reports.view" type="button" class="inv-nav-sublink" data-page="stock-ledger-report" data-title="Stock Ledger Report" data-subtitle="Inventory & Warehouse • Reports">Stock Ledger Report</button>
                        <button data-permission="inventory.reports.view" type="button" class="inv-nav-sublink" data-page="warehouse-stock-report" data-title="Warehouse Stock Report" data-subtitle="Inventory & Warehouse • Reports">Warehouse Stock Report</button>
                        <button data-permission="inventory.reports.view" type="button" class="inv-nav-sublink" data-page="item-movement-report" data-title="Item Movement" data-subtitle="Inventory & Warehouse • Reports">Item Movement</button>
                        <button data-permission="inventory.reports.view" type="button" class="inv-nav-sublink" data-page="low-stock-report" data-title="Low Stock Report" data-subtitle="Inventory & Warehouse • Reports">Low Stock</button>
                        <button data-permission="inventory.reports.valuation" type="button" class="inv-nav-sublink" data-page="valuation-report" data-title="Valuation Report" data-subtitle="Inventory & Warehouse • Reports">Valuation Report</button>
                        <button data-permission="inventory.reports.view" type="button" class="inv-nav-sublink" data-page="transfer-report" data-title="Transfer Report" data-subtitle="Inventory & Warehouse • Reports">Transfer Report</button>
                        <button data-permission="inventory.reports.view" type="button" class="inv-nav-sublink" data-page="adjustment-report" data-title="Adjustment Report" data-subtitle="Inventory & Warehouse • Reports">Adjustment Report</button>
                    </div>
                </div>

                <div class="inv-nav-group">
                    <button type="button" class="inv-nav-group-toggle">
                        <span><i data-lucide="shield-check"></i> Rules & Policies</span>
                        <i data-lucide="chevron-down"></i>
                    </button>
                    <div class="inv-nav-submenu">
                        <button data-permission="inventory.settings.manage" type="button" class="inv-nav-sublink" data-page="inventory-settings" data-title="Inventory Settings" data-subtitle="Inventory & Warehouse • Rules & Policies">Inventory Settings</button>
                        <button data-permission="inventory.settings.manage" type="button" class="inv-nav-sublink" data-page="numbering-rules" data-title="Numbering Rules" data-subtitle="Inventory & Warehouse • Rules & Policies">Numbering Rules</button>
                        <button data-permission="inventory.settings.manage" type="button" class="inv-nav-sublink" data-page="approval-rules" data-title="Approval Rules" data-subtitle="Inventory & Warehouse • Rules & Policies">Approval Rules</button>
                        <button data-permission="inventory.settings.manage" type="button" class="inv-nav-sublink" data-page="valuation-method" data-title="Valuation Method" data-subtitle="Inventory & Warehouse • Rules & Policies">Valuation Method</button>
                    </div>
                </div>

                <div class="inv-nav-group">
                    <button type="button" class="inv-nav-group-toggle">
                        <span><i data-lucide="settings"></i> Settings</span>
                        <i data-lucide="chevron-down"></i>
                    </button>
                    <div class="inv-nav-submenu">
                        <button data-permission="inventory.access" type="button" class="inv-nav-sublink" data-page="my-profile" data-title="My Profile" data-subtitle="Inventory & Warehouse • Settings">My Profile</button>
                        <button data-permission="inventory.access" type="button" class="inv-nav-sublink" data-page="company-branches" data-title="Company Access" data-subtitle="Inventory & Warehouse • Settings">Company Access</button>
                        <?php if ($canManageAccess): ?>
                            <button data-permission="inventory.access_control.manage" type="button" class="inv-nav-sublink" data-page="roles-permissions" data-title="Users & Roles" data-subtitle="Inventory & Warehouse • Settings">Users & Roles</button>
                        <?php endif; ?>
                    </div>
                </div>
            </nav>

            <div class="inv-sidebar-footer">
                <span>v1.0</span>
                <span>Inventory Module</span>
            </div>
        </aside>

        <section class="inv-workspace">
            <header class="inv-topbar">
                <div class="inv-topbar-left">
                    <button type="button" class="inv-icon-btn inv-mobile-menu" id="inventoryMobileMenu" aria-label="Open menu">
                        <i data-lucide="menu"></i>
                    </button>
                    <div>
                        <h1 id="inventoryPageTitle"><?= esc($page_title ?? 'Inventory Dashboard') ?></h1>
                        <p id="inventoryPageSubtitle"><?= esc($page_subtitle ?? 'Inventory & Warehouse • Overview') ?></p>
                    </div>
                </div>

                <div class="inv-topbar-right">
                    <label class="inv-search-pill">
                        <i data-lucide="search"></i>
                        <input type="search" placeholder="Search items, SKU, ref...">
                    </label>


                    <div class="inv-date-pill" title="Current date and time">
                        <i data-lucide="calendar-clock"></i>
                        <span id="inventoryDateTime">--</span>
                    </div>

                    <button type="button" class="inv-mode-pill inv-theme-switch" id="inventoryThemeToggle" aria-label="Toggle dark and light mode" aria-pressed="false">
                        <span class="inv-theme-switch-track" aria-hidden="true">
                            <span class="inv-theme-switch-option inv-theme-switch-sun"><i data-lucide="sun"></i></span>
                            <span class="inv-theme-switch-option inv-theme-switch-moon"><i data-lucide="moon"></i></span>
                            <span class="inv-theme-switch-thumb"></span>
                        </span>
                        <span class="inv-sr-only" id="inventoryThemeText">Light mode</span>
                    </button>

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
                                <button type="button" class="inv-profile-menu-item" data-page="my-profile" data-title="My Profile" data-subtitle="Inventory & Warehouse • Settings" role="menuitem">
                                    <i data-lucide="user-round"></i>
                                    <span>My Profile</span>
                                </button>
                                <button type="button" class="inv-profile-menu-item" data-page="company-branches" data-title="Company Access" data-subtitle="Inventory & Warehouse • Settings" role="menuitem">
                                    <i data-lucide="building-2"></i>
                                    <span>Company Access</span>
                                </button>
                                <button type="button" class="inv-profile-menu-item" data-page="dashboard" data-title="Inventory Dashboard" data-subtitle="Inventory & Warehouse • Overview" role="menuitem">
                                    <i data-lucide="layout-dashboard"></i>
                                    <span>Dashboard</span>
                                </button>
                                <button type="button" class="inv-profile-menu-item" data-page="inventory-settings" data-title="Inventory Settings" data-subtitle="Inventory & Warehouse • Rules & Policies" role="menuitem">
                                    <i data-lucide="settings"></i>
                                    <span>Settings</span>
                                </button>
                                <?php if ($canManageAccess): ?>
                                    <div class="inv-profile-menu-divider"></div>
                                    <button type="button" class="inv-profile-menu-item inv-profile-menu-item-wide" data-page="roles-permissions" data-title="Users & Roles" data-subtitle="Inventory & Warehouse • Settings" role="menuitem">
                                        <i data-lucide="shield-check"></i>
                                        <span>Users & Roles</span>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <main class="inv-main" id="inventoryMain">
                <div class="inv-page-content" id="inventoryPageContent">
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
    <script src="<?= base_url('Inventory_Assets/js/inventory.js') ?>?v=20260729-item-masters-boms"></script>

</body>
</html>
