<?php

declare(strict_types=1);

$brandId  = (string)($brandId ?? '00000000-0000-0000-0000-000000000001');
$branchId = (string)($branchId ?? '00000000-0000-0000-0000-000000000101');
$userId   = (string)($userId ?? '00000000-0000-0000-0000-000000001003');

$snapshot = is_array($snapshot ?? null) ? $snapshot : array();
$brand    = is_array($brand ?? null) ? $brand : array();
$branch   = is_array($branch ?? null) ? $branch : array();

if (!function_exists('rs_html_escape')) {
    function rs_html_escape($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('rs_base_url')) {
    function rs_base_url(string $path = ''): string
    {
        $path = ltrim($path, '/');

        $requestUri = str_replace('\\', '/', (string)($_SERVER['REQUEST_URI'] ?? ''));
        $scriptName = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));

        $baseDir = rtrim(dirname($scriptName), '/');
        if ($baseDir === '/' || $baseDir === '\\') {
            $baseDir = '';
        }

        if ($baseDir !== '' && strpos($requestUri, $baseDir . '/restaurant-system/') !== false) {
            $baseDir .= '/restaurant-system';
        }

        return rtrim($baseDir, '/') . ($path !== '' ? '/' . $path : '');
    }
}

if (!function_exists('manager_e')) {
    function manager_e($value): string
    {
        return rs_html_escape($value);
    }
}

if (!function_exists('manager_array')) {
    function manager_array($value): array
    {
        return is_array($value) ? $value : array();
    }
}

if (!function_exists('manager_money')) {
    function manager_money($amount, string $currency = 'INR'): string
    {
        $value = (float)($amount ?? 0);
        $symbol = strtoupper($currency) === 'INR' ? '₹' : ($currency . ' ');
        return $symbol . number_format($value, 2);
    }
}

if (!function_exists('manager_initials')) {
    function manager_initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name));
        if (!is_array($parts)) {
            $parts = array();
        }

        $out = '';
        foreach ($parts as $part) {
            if ($part !== '') {
                $out .= strtoupper(substr($part, 0, 1));
            }
            if (strlen($out) >= 2) {
                break;
            }
        }

        return $out !== '' ? $out : 'MG';
    }
}

if (!function_exists('manager_badge_class')) {
    function manager_badge_class(string $status): string
    {
        $status = strtolower(trim($status));

        if (in_array($status, array('active', 'ready', 'paid', 'completed', 'resolved', 'accepted', 'open', 'available', 'served', 'generated'), true)) {
            return 'is-success';
        }

        if (in_array($status, array('new', 'pending', 'preparing', 'processing', 'occupied', 'unpaid'), true)) {
            return 'is-warning';
        }

        if (in_array($status, array('cancelled', 'rejected', 'failed', 'inactive', 'blocked', 'out_of_service'), true)) {
            return 'is-danger';
        }

        return 'is-neutral';
    }
}

if (!function_exists('manager_field')) {
    function manager_field(array $row, array $keys, $default = '')
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $row) && $row[$key] !== null && $row[$key] !== '') {
                return $row[$key];
            }
        }

        return $default;
    }
}

if (!function_exists('manager_graph_labels')) {
    function manager_graph_labels(string $mode): array
    {
        if ($mode === 'week') {
            return array('Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun');
        }

        if ($mode === 'month') {
            return array('Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec');
        }

        return array('09 AM', '11 AM', '01 PM', '03 PM', '05 PM', '07 PM', '09 PM', '11 PM');
    }
}

if (!function_exists('manager_graph_values')) {
    function manager_graph_values(array $source, string $mode): array
    {
        if (!empty($source)) {
            return array_values(array_map(static function ($v) {
                return (float)$v;
            }, $source));
        }

        if ($mode === 'week') {
            return array(0, 0, 0, 0, 0, 0, 0);
        }

        if ($mode === 'month') {
            return array_fill(0, 12, 0);
        }

        return array_fill(0, 8, 0);
    }
}

if (!function_exists('manager_resolve_asset_url')) {
    function manager_resolve_asset_url(?string $path, string $fallback): string
    {
        $path = trim((string)$path);

        if ($path === '') {
            return rs_html_escape(rs_base_url($fallback));
        }

        if (
            strpos($path, 'http://') === 0 ||
            strpos($path, 'https://') === 0 ||
            strpos($path, '//') === 0 ||
            strpos($path, 'data:') === 0
        ) {
            return rs_html_escape($path);
        }

        return rs_html_escape(rs_base_url(ltrim($path, '/')));
    }
}

if (empty($snapshot)) {
    $snapshot = array(
        'context' => array(
            'brand_name'      => 'Hotel Delight',
            'brand_logo'      => '',
            'brand_favicon'   => '',
            'branch_name'     => 'Hotel Delight Main Branch',
            'branch_code'     => 'DELIGHT1',
            'branch_city'     => 'Hyderabad',
            'branch_address'  => 'Main Road Tarnaka',
            'branch_status'   => 'active',
            'branch_phone'    => '9876543210',
            'branch_email'    => 'branch1@hoteldelight.com',
            'manager_name'    => 'Branch Manager',
            'manager_role'    => 'Manager',
            'manager_email'   => 'manager@hoteldelight.local',
            'manager_phone'   => '9000000090',
            'currency'        => 'INR',
        ),
        'summary' => array(
            'today_revenue'     => 0,
            'today_orders'      => 0,
            'live_orders'       => 0,
            'pending_requests'  => 0,
            'open_bills'        => 0,
            'staff_count'       => 0,
            'active_menu_items' => 0,
            'active_tables'     => 0,
            'active_waiters'    => 0,
            'kitchen_queue'     => 0,
        ),
        'live_orders'      => array(),
        'open_bills'       => array(),
        'staff'            => array(),
        'menu_items'       => array(),
        'tables'           => array(),
        'service_requests' => array(),
        'alerts'           => array(),
        'kitchen_board'    => array(),
        'waiter_board'     => array(),
        'recent_activity'  => array(),
        'top_items'        => array(),
        'revenue_chart'    => array(
            'day'   => array(),
            'week'  => array(),
            'month' => array(),
        ),
    );
}

$ctx             = manager_array($snapshot['context'] ?? array());
$summary         = manager_array($snapshot['summary'] ?? array());
$liveOrders      = manager_array($snapshot['live_orders'] ?? array());
$openBills       = manager_array($snapshot['open_bills'] ?? array());
$staff           = manager_array($snapshot['staff'] ?? array());
$menuItems       = manager_array($snapshot['menu_items'] ?? array());
$tables          = manager_array($snapshot['tables'] ?? array());
$serviceRequests = manager_array($snapshot['service_requests'] ?? array());
$alerts          = manager_array($snapshot['alerts'] ?? array());
$kitchenBoard    = manager_array($snapshot['kitchen_board'] ?? array());
$waiterBoard     = manager_array($snapshot['waiter_board'] ?? array());
$recentActivity  = manager_array($snapshot['recent_activity'] ?? array());
$topItems        = manager_array($snapshot['top_items'] ?? array());

$brandName       = (string)($ctx['brand_name'] ?? ($brand['name'] ?? 'Hotel Delight'));
$brandLogo       = manager_resolve_asset_url(
    $ctx['brand_logo'] ?? ($brand['logo'] ?? null),
    'RestaurantAssets/images/default-logo.svg'
);
$brandFavicon    = manager_resolve_asset_url(
    $ctx['brand_favicon'] ?? ($brand['favicon'] ?? null),
    'RestaurantAssets/images/default_favicon.svg'
);
$branchName      = (string)($ctx['branch_name'] ?? ($branch['name'] ?? 'Main Branch'));
$branchCode      = (string)($ctx['branch_code'] ?? 'BR-001');
$branchStatus    = strtolower((string)($ctx['branch_status'] ?? 'active'));
$branchCity      = (string)($ctx['branch_city'] ?? 'Hyderabad');
$branchAddress   = (string)($ctx['branch_address'] ?? '-');
$branchPhone     = (string)($ctx['branch_phone'] ?? '-');
$branchEmail     = (string)($ctx['branch_email'] ?? '-');
$currency        = (string)($ctx['currency'] ?? 'INR');

$managerName     = (string)($ctx['manager_name'] ?? 'Branch Manager');
$managerRole     = (string)($ctx['manager_role'] ?? 'Manager');
$managerEmail    = (string)($ctx['manager_email'] ?? '-');
$managerPhone    = (string)($ctx['manager_phone'] ?? '-');
$managerInitials = manager_initials($managerName);

$todayRevenue    = (float)($summary['today_revenue'] ?? 0);
$todayOrders     = (int)($summary['today_orders'] ?? count($liveOrders));
$liveOrdersCount = (int)($summary['live_orders'] ?? count($liveOrders));
$pendingRequests = (int)($summary['pending_requests'] ?? count($serviceRequests));
$openBillsCount  = (int)($summary['open_bills'] ?? count($openBills));
$staffCount      = (int)($summary['staff_count'] ?? count($staff));
$activeMenuItems = (int)($summary['active_menu_items'] ?? count($menuItems));
$activeTables    = (int)($summary['active_tables'] ?? count($tables));
$activeWaiters   = (int)($summary['active_waiters'] ?? count($waiterBoard));
$kitchenQueue    = (int)($summary['kitchen_queue'] ?? count($kitchenBoard));

$notificationItems = array_values(array_merge($alerts, $serviceRequests));
$notificationCount = count($notificationItems);

$graphSource = manager_array($snapshot['revenue_chart'] ?? array());
$graphPayload = array(
    'day' => array(
        'labels' => manager_graph_labels('day'),
        'values' => manager_graph_values(manager_array($graphSource['day'] ?? array()), 'day'),
    ),
    'week' => array(
        'labels' => manager_graph_labels('week'),
        'values' => manager_graph_values(manager_array($graphSource['week'] ?? array()), 'week'),
    ),
    'month' => array(
        'labels' => manager_graph_labels('month'),
        'values' => manager_graph_values(manager_array($graphSource['month'] ?? array()), 'month'),
    ),
);

$managerPayload = array(
    'apiBase'   => '/restaurant-system/manager/api',
    'brandId'   => $brandId,
    'branchId'  => $branchId,
    'userId'    => $userId,
    'snapshot'  => $snapshot,
    'graph'     => $graphPayload,
    'currency'  => $currency,
);

$navItems = array(
    array('key' => 'overview', 'icon' => 'fa-chart-line',          'label' => 'Overview'),
    array('key' => 'orders',   'icon' => 'fa-receipt',             'label' => 'Orders'),
    array('key' => 'requests', 'icon' => 'fa-bell-concierge',      'label' => 'Requests'),
    array('key' => 'bills',    'icon' => 'fa-file-invoice-dollar', 'label' => 'Bills'),
    array('key' => 'users',    'icon' => 'fa-users',               'label' => 'User'),
    array('key' => 'waiters',  'icon' => 'fa-user-tie',            'label' => 'Waiter'),
    array('key' => 'tables',   'icon' => 'fa-table-cells-large',   'label' => 'Tables'),
    array('key' => 'menu',     'icon' => 'fa-bowl-food',           'label' => 'Menu'),
    array('key' => 'kitchen',  'icon' => 'fa-fire-burner',         'label' => 'Kitchen'),
    array('key' => 'activity', 'icon' => 'fa-wave-square',         'label' => 'Activity'),
);

$orderStatusTabs = array('all' => 'All', 'new' => 'New', 'accepted' => 'Accepted', 'preparing' => 'Preparing', 'ready' => 'Ready', 'served' => 'Served');
$requestTabs     = array('all' => 'All', 'pending' => 'Pending', 'resolved' => 'Resolved');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= manager_e('Manager Dashboard - ' . $branchName) ?></title>

    <link rel="icon" href="<?= manager_e($brandFavicon) ?>">

    <link rel="stylesheet" href="<?= manager_e(rs_base_url('RestaurantAssets/css/global.css')) ?>">
    <link rel="stylesheet" href="<?= manager_e(rs_base_url('RestaurantAssets/css/manager.css')) ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>

<body
    class="manager-page theme-owner"
    data-brand-id="<?= manager_e($brandId) ?>"
    data-branch-id="<?= manager_e($branchId) ?>"
    data-user-id="<?= manager_e($userId) ?>">

    <div class="manager-shell">
        <aside class="manager-sidebar">
            <div class="manager-sidebar__inner">
                <button class="manager-brand-card" type="button" data-open-modal="branchModal">
                    <div class="manager-brand-card__head">
                        <div class="manager-brand-card__logo">
                            <?php if ($brandLogo !== ''): ?>
                                <img src="<?= manager_e($brandLogo) ?>" alt="<?= manager_e($brandName) ?>">
                            <?php else: ?>
                                <i class="fa-solid fa-utensils"></i>
                            <?php endif; ?>
                        </div>

                        <div class="manager-brand-card__content">
                            <h1><?= manager_e($brandName) ?></h1>
                            <p><?= manager_e($branchName) ?></p>
                        </div>
                    </div>

                    <div class="manager-brand-card__meta">
                        <span class="manager-chip">
                            <i class="fa-solid fa-circle"></i>
                            <?= manager_e(ucfirst($branchStatus)) ?>
                        </span>
                        <span class="manager-chip">
                            <i class="fa-solid fa-code-branch"></i>
                            <?= manager_e($branchCode) ?>
                        </span>
                    </div>
                </button>

                <div class="manager-sidebar__scroll">
                    <nav class="manager-sidebar-nav" aria-label="Manager navigation">
                        <?php foreach ($navItems as $index => $item): ?>
                            <button
                                class="manager-sidebar-nav__link <?= $index === 0 ? 'active' : '' ?>"
                                type="button"
                                data-section-target="<?= manager_e($item['key']) ?>">
                                <i class="fa-solid <?= manager_e($item['icon']) ?>"></i>
                                <span><?= manager_e($item['label']) ?></span>
                            </button>
                        <?php endforeach; ?>
                    </nav>

                    <div class="manager-sidebar-stats">
                        <div class="manager-sidebar-mini-card">
                            <span>Today revenue</span>
                            <strong><?= manager_e(manager_money($todayRevenue, $currency)) ?></strong>
                        </div>
                        <div class="manager-sidebar-mini-card">
                            <span>Today orders</span>
                            <strong><?= manager_e((string)$todayOrders) ?></strong>
                        </div>
                        <div class="manager-sidebar-mini-card">
                            <span>Active menu items</span>
                            <strong><?= manager_e((string)$activeMenuItems) ?></strong>
                        </div>
                        <div class="manager-sidebar-mini-card">
                            <span>Active waiters</span>
                            <strong><?= manager_e((string)$activeWaiters) ?></strong>
                        </div>
                    </div>
                </div>

                <div class="manager-sidebar-footer">
                    <button class="btn-app btn-primary-app manager-sidebar-refresh" type="button" id="managerRefreshBtn">
                        <i class="fa-solid fa-rotate"></i>
                        <span>Refresh live</span>
                    </button>
                </div>
            </div>
        </aside>

        <main class="manager-main">
            <section class="manager-top-shell">
                <div class="app-container">
                    <header class="manager-topbar">
                        <div class="manager-topbar__left">
                            <div class="manager-page-heading">
                                <span class="manager-page-heading__eyebrow">Branch control center</span>
                                <h2 id="managerSectionTitle">Overview</h2>
                                <p><?= manager_e($branchName) ?> • <?= manager_e($branchCity) ?> • <?= manager_e($branchAddress) ?></p>
                            </div>
                        </div>

                        <div class="manager-topbar__center">
                            <button class="manager-top-tab active" type="button" data-section-target="orders">
                                <i class="fa-solid fa-receipt"></i>
                                <span>Orders</span>
                            </button>
                            <button class="manager-top-tab" type="button" data-section-target="requests">
                                <i class="fa-solid fa-bell-concierge"></i>
                                <span>Requests</span>
                            </button>
                            <button class="manager-top-tab" type="button" data-section-target="bills">
                                <i class="fa-solid fa-file-invoice-dollar"></i>
                                <span>Bills</span>
                            </button>
                        </div>

                        <div class="manager-topbar__right">
                            <button class="manager-notification-btn" type="button" data-open-modal="notificationsModal" aria-label="Open notifications">
                                <i class="fa-solid fa-bell"></i>
                                <?php if ($notificationCount > 0): ?>
                                    <span class="manager-notification-btn__count"><?= manager_e((string)$notificationCount) ?></span>
                                <?php endif; ?>
                            </button>

                            <button class="manager-profile-trigger" type="button" data-open-modal="profileModal">
                                <span class="manager-avatar"><?= manager_e($managerInitials) ?></span>
                                <span class="manager-profile-trigger__copy">
                                    <strong><?= manager_e($managerName) ?></strong>
                                    <small><?= manager_e($managerRole) ?></small>
                                </span>
                            </button>
                        </div>
                    </header>
                </div>
            </section>

            <section class="manager-content-area">
                <div class="app-container">

                    <div class="manager-count-strip" aria-label="Manager statistics">
                        <button class="manager-count-card manager-count-card--red" type="button" data-section-target="orders">
                            <span class="manager-count-card__label">Live Orders</span>
                            <strong class="manager-count-card__value"><?= manager_e((string)$liveOrdersCount) ?></strong>
                            <small>Open operational orders</small>
                        </button>

                        <button class="manager-count-card manager-count-card--blue" type="button" data-section-target="requests">
                            <span class="manager-count-card__label">Requests</span>
                            <strong class="manager-count-card__value"><?= manager_e((string)$pendingRequests) ?></strong>
                            <small>Pending branch requests</small>
                        </button>

                        <button class="manager-count-card manager-count-card--green" type="button" data-section-target="bills">
                            <span class="manager-count-card__label">Open Bills</span>
                            <strong class="manager-count-card__value"><?= manager_e((string)$openBillsCount) ?></strong>
                            <small>Payment attention needed</small>
                        </button>

                        <button class="manager-count-card manager-count-card--violet" type="button" data-section-target="users">
                            <span class="manager-count-card__label">Staff</span>
                            <strong class="manager-count-card__value"><?= manager_e((string)$staffCount) ?></strong>
                            <small>Branch team members</small>
                        </button>

                        <button class="manager-count-card manager-count-card--gold" type="button" data-section-target="tables">
                            <span class="manager-count-card__label">Tables</span>
                            <strong class="manager-count-card__value"><?= manager_e((string)$activeTables) ?></strong>
                            <small>Managed dining tables</small>
                        </button>

                        <button class="manager-count-card manager-count-card--dark" type="button" data-section-target="kitchen">
                            <span class="manager-count-card__label">Kitchen Queue</span>
                            <strong class="manager-count-card__value"><?= manager_e((string)$kitchenQueue) ?></strong>
                            <small>Active production load</small>
                        </button>
                    </div>

                    <section class="manager-section is-visible" data-manager-section="overview">
                        <article class="app-card manager-panel-card">
                            <div class="app-card-head">
                                <div class="manager-panel-head">
                                    <div>
                                        <span class="app-eyebrow">Realtime analytics</span>
                                        <h3 class="app-title">Revenue graph</h3>
                                        <p class="app-subtitle">Live revenue trend and sales movement for this branch.</p>
                                    </div>
                                    <div class="manager-filter-group">
                                        <button class="manager-filter-pill active" type="button" data-graph-filter="day">Day</button>
                                        <button class="manager-filter-pill" type="button" data-graph-filter="week">Week</button>
                                        <button class="manager-filter-pill" type="button" data-graph-filter="month">Month</button>
                                    </div>
                                </div>
                            </div>

                            <div class="app-card-body">
                                <div class="manager-overview-grid">
                                    <div class="manager-chart-wrap">
                                        <canvas id="managerRevenueChart" class="manager-chart-canvas" width="920" height="280"></canvas>
                                    </div>

                                    <div class="manager-side-panel-list">
                                        <?php if (!empty($topItems)): ?>
                                            <?php foreach ($topItems as $index => $item): ?>
                                                <div class="manager-top-item">
                                                    <div class="manager-top-item__left">
                                                        <div class="manager-top-item__rank"><?= manager_e((string)($index + 1)) ?></div>
                                                        <div>
                                                            <strong><?= manager_e((string)manager_field($item, ['name', 'item_name'], 'Item')) ?></strong>
                                                            <small>Qty <?= manager_e((string)manager_field($item, ['qty', 'quantity'], '0')) ?></small>
                                                        </div>
                                                    </div>
                                                    <strong><?= manager_e(manager_money((float)manager_field($item, ['amount', 'line_total'], 0), $currency)) ?></strong>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <div class="manager-empty-state">
                                                <i class="fa-solid fa-bowl-food"></i>
                                                <h4>No top item records</h4>
                                                <p>Ordered menu movement will appear here automatically.</p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </article>

                        <div class="manager-grid manager-grid--two">
                            <article class="app-card manager-panel-card">
                                <div class="app-card-head">
                                    <span class="app-eyebrow">Activity feed</span>
                                    <h3 class="app-title">Recent activity</h3>
                                    <p class="app-subtitle">Live manager, waiter, kitchen and billing flow updates.</p>
                                </div>

                                <div class="app-card-body">
                                    <div class="manager-activity-list">
                                        <?php if (!empty($recentActivity)): ?>
                                            <?php foreach ($recentActivity as $activity): ?>
                                                <div class="manager-activity-item">
                                                    <div class="manager-activity-item__dot"></div>
                                                    <div>
                                                        <strong><?= manager_e((string)manager_field($activity, ['title', 'action'], 'Activity')) ?></strong>
                                                        <p><?= manager_e((string)manager_field($activity, ['description', 'note', 'message'], '-')) ?></p>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <div class="manager-empty-state">
                                                <i class="fa-solid fa-wave-square"></i>
                                                <h4>No recent activity</h4>
                                                <p>Operational events will appear here.</p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </article>

                            <article class="app-card manager-panel-card">
                                <div class="app-card-head">
                                    <span class="app-eyebrow">Quick actions</span>
                                    <h3 class="app-title">Branch management</h3>
                                    <p class="app-subtitle">Fast access to major create and control operations.</p>
                                </div>

                                <div class="app-card-body">
                                    <div class="manager-quick-actions-grid">
                                        <button class="manager-quick-action" type="button" data-open-modal="userModal">
                                            <i class="fa-solid fa-user-plus"></i>
                                            <span>Add user</span>
                                        </button>
                                        <button class="manager-quick-action" type="button" data-open-modal="waiterModal">
                                            <i class="fa-solid fa-user-tie"></i>
                                            <span>Add waiter</span>
                                        </button>
                                        <button class="manager-quick-action" type="button" data-open-modal="tableModal">
                                            <i class="fa-solid fa-table-cells-large"></i>
                                            <span>Add table</span>
                                        </button>
                                        <button class="manager-quick-action" type="button" data-open-modal="menuModal">
                                            <i class="fa-solid fa-bowl-food"></i>
                                            <span>Add menu item</span>
                                        </button>
                                    </div>
                                </div>
                            </article>
                        </div>

                        <article class="app-card manager-panel-card">
                            <div class="app-card-head">
                                <div class="manager-panel-head">
                                    <div>
                                        <span class="app-eyebrow">Priority desk</span>
                                        <h3 class="app-title">Alerts & requests</h3>
                                        <p class="app-subtitle">Full operational visibility for alerts and service requests.</p>
                                    </div>

                                    <div class="manager-filter-group">
                                        <?php foreach ($requestTabs as $key => $label): ?>
                                            <button class="manager-filter-pill <?= $key === 'all' ? 'active' : '' ?>" type="button" data-request-filter="<?= manager_e($key) ?>">
                                                <?= manager_e($label) ?>
                                            </button>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="app-card-body">
                                <div class="manager-request-list">
                                    <?php if (!empty($notificationItems)): ?>
                                        <?php foreach ($notificationItems as $request): ?>
                                            <?php
                                            $requestId    = (string)manager_field($request, ['id', 'request_id'], '');
                                            $requestType  = (string)manager_field($request, ['request_type', 'type', 'title'], 'Service Request');
                                            $requestTable = (string)manager_field($request, ['table_code', 'table_name'], 'T01');
                                            $requestState = strtolower((string)manager_field($request, ['status'], 'pending'));
                                            $requestNote  = (string)manager_field($request, ['message', 'description', 'note'], '-');
                                            ?>
                                            <div class="manager-request-card" data-request-status="<?= manager_e($requestState) ?>">
                                                <div class="manager-request-card__top">
                                                    <strong><?= manager_e($requestType) ?></strong>
                                                    <span class="manager-badge <?= manager_e(manager_badge_class($requestState)) ?>">
                                                        <?= manager_e(ucfirst($requestState)) ?>
                                                    </span>
                                                </div>

                                                <p><?= manager_e($requestNote) ?></p>

                                                <div class="manager-request-card__meta">
                                                    <div class="manager-request-meta-box">
                                                        <span>Table</span>
                                                        <strong><?= manager_e($requestTable) ?></strong>
                                                    </div>
                                                    <div class="manager-request-meta-box">
                                                        <span>Reference</span>
                                                        <strong>#<?= manager_e($requestId !== '' ? $requestId : '---') ?></strong>
                                                    </div>
                                                    <div class="manager-request-meta-box">
                                                        <span>Status</span>
                                                        <strong><?= manager_e(ucfirst($requestState)) ?></strong>
                                                    </div>
                                                </div>

                                                <div class="manager-request-card__actions">
                                                    <button class="manager-btn-sm manager-btn-primary" type="button" data-open-modal="requestModal">Open</button>
                                                    <form method="post" action="<?= manager_e('/restaurant-system/manager/api') ?>">
                                                        <input type="hidden" name="action" value="resolve_request">
                                                        <input type="hidden" name="brand_id" value="<?= manager_e($brandId) ?>">
                                                        <input type="hidden" name="branch_id" value="<?= manager_e($branchId) ?>">
                                                        <input type="hidden" name="request_id" value="<?= manager_e($requestId) ?>">
                                                        <button class="manager-btn-sm manager-btn-outline" type="submit">Resolve</button>
                                                    </form>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="manager-empty-state">
                                            <i class="fa-solid fa-bell"></i>
                                            <h4>No active alerts</h4>
                                            <p>Requests and alerts will appear here when available.</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    </section>

                    <section class="manager-section" data-manager-section="orders">
                        <article class="app-card manager-panel-card">
                            <div class="app-card-head">
                                <div class="manager-panel-head">
                                    <div>
                                        <span class="app-eyebrow">Orders</span>
                                        <h3 class="app-title">Live order control</h3>
                                        <p class="app-subtitle">Manage every active branch order with clean real-time visibility.</p>
                                    </div>

                                    <div class="manager-filter-group">
                                        <?php foreach ($orderStatusTabs as $key => $label): ?>
                                            <button class="manager-filter-pill <?= $key === 'all' ? 'active' : '' ?>" type="button" data-order-filter="<?= manager_e($key) ?>">
                                                <?= manager_e($label) ?>
                                            </button>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="app-card-body">
                                <div class="manager-table-wrap">
                                    <table class="manager-data-table">
                                        <thead>
                                            <tr>
                                                <th>Order</th>
                                                <th>Table</th>
                                                <th>Waiter</th>
                                                <th>Time</th>
                                                <th>Status</th>
                                                <th>Amount</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (!empty($liveOrders)): ?>
                                                <?php foreach ($liveOrders as $order): ?>
                                                    <?php
                                                    $orderId     = (string)manager_field($order, ['id', 'order_id', 'code', 'order_code', 'order_number'], 'ORD');
                                                    $tableCode   = (string)manager_field($order, ['table_code', 'table_name'], 'T01');
                                                    $waiterName  = (string)manager_field($order, ['waiter_name', 'staff_name'], '-');
                                                    $status      = strtolower((string)manager_field($order, ['status'], 'new'));
                                                    $amount      = (float)manager_field($order, ['grand_total', 'total_amount'], 0);
                                                    $orderedTime = (string)manager_field($order, ['created_at', 'ordered_at', 'opened_at'], '-');
                                                    ?>
                                                    <tr data-order-status="<?= manager_e($status) ?>">
                                                        <td>#<?= manager_e($orderId) ?></td>
                                                        <td><?= manager_e($tableCode) ?></td>
                                                        <td><?= manager_e($waiterName) ?></td>
                                                        <td><?= manager_e($orderedTime) ?></td>
                                                        <td>
                                                            <span class="manager-badge <?= manager_e(manager_badge_class($status)) ?>">
                                                                <?= manager_e(ucfirst($status)) ?>
                                                            </span>
                                                        </td>
                                                        <td><?= manager_e(manager_money($amount, $currency)) ?></td>
                                                        <td>
                                                            <button class="manager-table-action" type="button" data-open-modal="orderModal">Manage</button>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="7">
                                                        <div class="manager-empty-inline">
                                                            <i class="fa-solid fa-receipt"></i>
                                                            <span>No live orders available.</span>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </article>
                    </section>

                    <section class="manager-section" data-manager-section="requests">
                        <article class="app-card manager-panel-card">
                            <div class="app-card-head">
                                <span class="app-eyebrow">Requests</span>
                                <h3 class="app-title">Service request queue</h3>
                                <p class="app-subtitle">Handle waiter, guest and urgent branch request workflow.</p>
                            </div>

                            <div class="app-card-body">
                                <div class="manager-request-list">
                                    <?php if (!empty($serviceRequests)): ?>
                                        <?php foreach ($serviceRequests as $request): ?>
                                            <?php
                                            $requestId    = (string)manager_field($request, ['id', 'request_id'], '');
                                            $requestType  = (string)manager_field($request, ['request_type', 'type', 'title'], 'Service Request');
                                            $requestTable = (string)manager_field($request, ['table_code', 'table_name'], 'T01');
                                            $requestState = strtolower((string)manager_field($request, ['status'], 'pending'));
                                            $requestNote  = (string)manager_field($request, ['message', 'description', 'note'], '-');
                                            ?>
                                            <div class="manager-request-card" data-request-status="<?= manager_e($requestState) ?>">
                                                <div class="manager-request-card__top">
                                                    <strong><?= manager_e($requestType) ?></strong>
                                                    <span class="manager-badge <?= manager_e(manager_badge_class($requestState)) ?>">
                                                        <?= manager_e(ucfirst($requestState)) ?>
                                                    </span>
                                                </div>
                                                <p><?= manager_e($requestNote) ?></p>
                                                <div class="manager-request-card__meta">
                                                    <div class="manager-request-meta-box">
                                                        <span>Table</span>
                                                        <strong><?= manager_e($requestTable) ?></strong>
                                                    </div>
                                                    <div class="manager-request-meta-box">
                                                        <span>Request</span>
                                                        <strong>#<?= manager_e($requestId !== '' ? $requestId : '---') ?></strong>
                                                    </div>
                                                    <div class="manager-request-meta-box">
                                                        <span>Status</span>
                                                        <strong><?= manager_e(ucfirst($requestState)) ?></strong>
                                                    </div>
                                                </div>
                                                <div class="manager-request-card__actions">
                                                    <button class="manager-btn-sm manager-btn-primary" type="button" data-open-modal="requestModal">Open</button>
                                                    <form method="post" action="<?= manager_e('/restaurant-system/manager/api') ?>">
                                                        <input type="hidden" name="action" value="resolve_request">
                                                        <input type="hidden" name="brand_id" value="<?= manager_e($brandId) ?>">
                                                        <input type="hidden" name="branch_id" value="<?= manager_e($branchId) ?>">
                                                        <input type="hidden" name="request_id" value="<?= manager_e($requestId) ?>">
                                                        <button class="manager-btn-sm manager-btn-outline" type="submit">Resolve</button>
                                                    </form>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="manager-empty-state">
                                            <i class="fa-solid fa-bell-concierge"></i>
                                            <h4>No request queue items</h4>
                                            <p>New service requests will appear here.</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    </section>

                    <section class="manager-section" data-manager-section="bills">
                        <article class="app-card manager-panel-card">
                            <div class="app-card-head">
                                <span class="app-eyebrow">Bills</span>
                                <h3 class="app-title">Billing queue</h3>
                                <p class="app-subtitle">Track generated, open and unpaid bills for this branch.</p>
                            </div>

                            <div class="app-card-body">
                                <div class="manager-table-wrap">
                                    <table class="manager-data-table">
                                        <thead>
                                            <tr>
                                                <th>Bill</th>
                                                <th>Table</th>
                                                <th>Order</th>
                                                <th>Status</th>
                                                <th>Amount</th>
                                                <th>Updated</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (!empty($openBills)): ?>
                                                <?php foreach ($openBills as $bill): ?>
                                                    <?php
                                                    $billId     = (string)manager_field($bill, ['id', 'bill_id', 'bill_number'], 'BILL');
                                                    $tableCode  = (string)manager_field($bill, ['table_code', 'table_name'], 'T01');
                                                    $orderCode  = (string)manager_field($bill, ['order_code', 'order_id', 'order_number'], '-');
                                                    $billStatus = strtolower((string)manager_field($bill, ['status'], 'unpaid'));
                                                    $billAmount = (float)manager_field($bill, ['grand_total', 'total_amount', 'payable_amount'], 0);
                                                    $updatedAt  = (string)manager_field($bill, ['updated_at', 'created_at', 'generated_at'], '-');
                                                    ?>
                                                    <tr>
                                                        <td>#<?= manager_e($billId) ?></td>
                                                        <td><?= manager_e($tableCode) ?></td>
                                                        <td><?= manager_e($orderCode) ?></td>
                                                        <td>
                                                            <span class="manager-badge <?= manager_e(manager_badge_class($billStatus)) ?>">
                                                                <?= manager_e(ucfirst($billStatus)) ?>
                                                            </span>
                                                        </td>
                                                        <td><?= manager_e(manager_money($billAmount, $currency)) ?></td>
                                                        <td><?= manager_e($updatedAt) ?></td>
                                                        <td>
                                                            <form method="post" action="<?= manager_e('/restaurant-system/manager/api') ?>">
                                                                <input type="hidden" name="action" value="open_bill">
                                                                <input type="hidden" name="brand_id" value="<?= manager_e($brandId) ?>">
                                                                <input type="hidden" name="branch_id" value="<?= manager_e($branchId) ?>">
                                                                <input type="hidden" name="bill_id" value="<?= manager_e($billId) ?>">
                                                                <button class="manager-table-action" type="submit">Open</button>
                                                            </form>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="7">
                                                        <div class="manager-empty-inline">
                                                            <i class="fa-solid fa-file-invoice-dollar"></i>
                                                            <span>No open bills found.</span>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </article>
                    </section>

                    <section class="manager-section" data-manager-section="users">
                        <article class="app-card manager-panel-card">
                            <div class="app-card-head">
                                <div class="manager-panel-head">
                                    <div>
                                        <span class="app-eyebrow">Users</span>
                                        <h3 class="app-title">User management</h3>
                                        <p class="app-subtitle">Manage branch staff, roles, contact and access state.</p>
                                    </div>
                                    <button class="btn-app btn-primary-app" type="button" data-open-modal="userModal">
                                        <i class="fa-solid fa-user-plus"></i>
                                        <span>Add user</span>
                                    </button>
                                </div>
                            </div>

                            <div class="app-card-body">
                                <div class="manager-table-wrap">
                                    <table class="manager-data-table">
                                        <thead>
                                            <tr>
                                                <th>User</th>
                                                <th>Role</th>
                                                <th>Phone</th>
                                                <th>Email</th>
                                                <th>Status</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (!empty($staff)): ?>
                                                <?php foreach ($staff as $member): ?>
                                                    <?php
                                                    $staffId    = (string)manager_field($member, ['id', 'user_id'], '');
                                                    $staffName  = (string)manager_field($member, ['full_name', 'name'], 'User');
                                                    $staffRole  = (string)manager_field($member, ['role_at_branch', 'role', 'designation'], '-');
                                                    $staffPhone = (string)manager_field($member, ['phone', 'mobile'], '-');
                                                    $staffEmail = (string)manager_field($member, ['email'], '-');
                                                    $staffState = strtolower((string)manager_field($member, ['status', 'access_status', 'is_active'], 'active'));
                                                    ?>
                                                    <tr>
                                                        <td><?= manager_e($staffName) ?></td>
                                                        <td><?= manager_e($staffRole) ?></td>
                                                        <td><?= manager_e($staffPhone) ?></td>
                                                        <td><?= manager_e($staffEmail) ?></td>
                                                        <td>
                                                            <span class="manager-badge <?= manager_e(manager_badge_class($staffState)) ?>">
                                                                <?= manager_e(ucfirst($staffState)) ?>
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <button class="manager-table-action" type="button" data-open-modal="userModal">Edit</button>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="6">
                                                        <div class="manager-empty-inline">
                                                            <i class="fa-solid fa-users"></i>
                                                            <span>No branch users found.</span>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </article>
                    </section>

                    <section class="manager-section" data-manager-section="waiters">
                        <article class="app-card manager-panel-card">
                            <div class="app-card-head">
                                <div class="manager-panel-head">
                                    <div>
                                        <span class="app-eyebrow">Waiters</span>
                                        <h3 class="app-title">Waiter management</h3>
                                        <p class="app-subtitle">Manage waiter assignments, shifts and active floor load.</p>
                                    </div>
                                    <button class="btn-app btn-primary-app" type="button" data-open-modal="waiterModal">
                                        <i class="fa-solid fa-user-tie"></i>
                                        <span>Add waiter</span>
                                    </button>
                                </div>
                            </div>

                            <div class="app-card-body">
                                <div class="manager-card-list">
                                    <?php if (!empty($waiterBoard)): ?>
                                        <?php foreach ($waiterBoard as $waiter): ?>
                                            <?php
                                            $waiterName   = (string)manager_field($waiter, ['waiter_name', 'full_name', 'name'], 'Waiter');
                                            $waiterCode   = (string)manager_field($waiter, ['code', 'employee_code'], 'WT');
                                            $waiterTables = (string)manager_field($waiter, ['assigned_tables', 'table_codes'], '-');
                                            $waiterState  = strtolower((string)manager_field($waiter, ['status'], 'active'));
                                            ?>
                                            <div class="manager-info-card">
                                                <div class="manager-info-card__top">
                                                    <strong><?= manager_e($waiterName) ?></strong>
                                                    <span class="manager-badge <?= manager_e(manager_badge_class($waiterState)) ?>">
                                                        <?= manager_e(ucfirst($waiterState)) ?>
                                                    </span>
                                                </div>
                                                <p>Code: <?= manager_e($waiterCode) ?></p>
                                                <p>Assigned tables: <?= manager_e($waiterTables) ?></p>
                                                <button class="manager-btn-sm manager-btn-primary" type="button" data-open-modal="waiterModal">Manage</button>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="manager-empty-state">
                                            <i class="fa-solid fa-user-tie"></i>
                                            <h4>No waiter board data</h4>
                                            <p>Waiter assignments will appear here.</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    </section>

                    <section class="manager-section" data-manager-section="tables">
                        <article class="app-card manager-panel-card">
                            <div class="app-card-head">
                                <div class="manager-panel-head">
                                    <div>
                                        <span class="app-eyebrow">Tables</span>
                                        <h3 class="app-title">Table management</h3>
                                        <p class="app-subtitle">Manage table codes, capacity, status and zones.</p>
                                    </div>
                                    <button class="btn-app btn-primary-app" type="button" data-open-modal="tableModal">
                                        <i class="fa-solid fa-plus"></i>
                                        <span>Add table</span>
                                    </button>
                                </div>
                            </div>

                            <div class="app-card-body">
                                <div class="manager-card-grid">
                                    <?php if (!empty($tables)): ?>
                                        <?php foreach ($tables as $table): ?>
                                            <?php
                                            $tableCode   = (string)manager_field($table, ['table_code', 'code', 'name'], 'T01');
                                            $tableSeats  = (string)manager_field($table, ['capacity', 'seat_count'], '0');
                                            $tableStatus = strtolower((string)manager_field($table, ['status'], 'available'));
                                            $tableZone   = (string)manager_field($table, ['zone', 'area_name'], '-');
                                            ?>
                                            <div class="manager-info-card">
                                                <div class="manager-info-card__top">
                                                    <strong><?= manager_e($tableCode) ?></strong>
                                                    <span class="manager-badge <?= manager_e(manager_badge_class($tableStatus)) ?>">
                                                        <?= manager_e(ucfirst($tableStatus)) ?>
                                                    </span>
                                                </div>
                                                <p>Capacity: <?= manager_e($tableSeats) ?></p>
                                                <p>Zone: <?= manager_e($tableZone) ?></p>
                                                <button class="manager-btn-sm manager-btn-primary" type="button" data-open-modal="tableModal">Manage table</button>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="manager-empty-state">
                                            <i class="fa-solid fa-table-cells-large"></i>
                                            <h4>No tables loaded</h4>
                                            <p>Branch table setup will appear here.</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    </section>

                    <section class="manager-section" data-manager-section="menu">
                        <article class="app-card manager-panel-card">
                            <div class="app-card-head">
                                <div class="manager-panel-head">
                                    <div>
                                        <span class="app-eyebrow">Menu</span>
                                        <h3 class="app-title">Menu management</h3>
                                        <p class="app-subtitle">Manage active items, pricing, type and availability.</p>
                                    </div>
                                    <button class="btn-app btn-primary-app" type="button" data-open-modal="menuModal">
                                        <i class="fa-solid fa-bowl-food"></i>
                                        <span>Add item</span>
                                    </button>
                                </div>
                            </div>

                            <div class="app-card-body">
                                <div class="manager-table-wrap">
                                    <table class="manager-data-table">
                                        <thead>
                                            <tr>
                                                <th>Item</th>
                                                <th>Category</th>
                                                <th>Type</th>
                                                <th>Price</th>
                                                <th>Status</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (!empty($menuItems)): ?>
                                                <?php foreach ($menuItems as $menu): ?>
                                                    <?php
                                                    $itemName     = (string)manager_field($menu, ['name', 'item_name'], 'Menu Item');
                                                    $itemCategory = (string)manager_field($menu, ['category_name', 'category'], '-');
                                                    $itemType     = (string)manager_field($menu, ['food_type', 'type'], '-');
                                                    $itemPrice    = (float)manager_field($menu, ['price', 'selling_price'], 0);
                                                    $itemStatus   = strtolower((string)manager_field($menu, ['status', 'availability'], 'active'));
                                                    ?>
                                                    <tr>
                                                        <td><?= manager_e($itemName) ?></td>
                                                        <td><?= manager_e($itemCategory) ?></td>
                                                        <td><?= manager_e($itemType) ?></td>
                                                        <td><?= manager_e(manager_money($itemPrice, $currency)) ?></td>
                                                        <td>
                                                            <span class="manager-badge <?= manager_e(manager_badge_class($itemStatus)) ?>">
                                                                <?= manager_e(ucfirst($itemStatus)) ?>
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <button class="manager-table-action" type="button" data-open-modal="menuModal">Edit</button>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="6">
                                                        <div class="manager-empty-inline">
                                                            <i class="fa-solid fa-bowl-food"></i>
                                                            <span>No menu items available.</span>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </article>
                    </section>

                    <section class="manager-section" data-manager-section="kitchen">
                        <article class="app-card manager-panel-card">
                            <div class="app-card-head">
                                <span class="app-eyebrow">Kitchen</span>
                                <h3 class="app-title">Kitchen queue board</h3>
                                <p class="app-subtitle">Watch preparation stage, urgency and branch handoff status.</p>
                            </div>

                            <div class="app-card-body">
                                <div class="manager-card-list">
                                    <?php if (!empty($kitchenBoard)): ?>
                                        <?php foreach ($kitchenBoard as $item): ?>
                                            <?php
                                            $kTitle  = (string)manager_field($item, ['title', 'name', 'item_name', 'order_code'], 'Kitchen item');
                                            $kState  = strtolower((string)manager_field($item, ['status'], 'new'));
                                            $kDetail = (string)manager_field($item, ['description', 'note', 'message'], '-');
                                            ?>
                                            <div class="manager-info-card">
                                                <div class="manager-info-card__top">
                                                    <strong><?= manager_e($kTitle) ?></strong>
                                                    <span class="manager-badge <?= manager_e(manager_badge_class($kState)) ?>">
                                                        <?= manager_e(ucfirst($kState)) ?>
                                                    </span>
                                                </div>
                                                <p><?= manager_e($kDetail) ?></p>
                                                <button class="manager-btn-sm manager-btn-primary" type="button" data-section-target="orders">View order</button>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="manager-empty-state">
                                            <i class="fa-solid fa-fire-burner"></i>
                                            <h4>Kitchen queue is clear</h4>
                                            <p>Kitchen items will appear here when active.</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    </section>

                    <section class="manager-section" data-manager-section="activity">
                        <article class="app-card manager-panel-card">
                            <div class="app-card-head">
                                <span class="app-eyebrow">Activity</span>
                                <h3 class="app-title">Operational feed</h3>
                                <p class="app-subtitle">Complete branch operational activity timeline.</p>
                            </div>

                            <div class="app-card-body">
                                <div class="manager-activity-list">
                                    <?php if (!empty($recentActivity)): ?>
                                        <?php foreach ($recentActivity as $activity): ?>
                                            <div class="manager-activity-item">
                                                <div class="manager-activity-item__dot"></div>
                                                <div>
                                                    <strong><?= manager_e((string)manager_field($activity, ['title', 'action'], 'Activity')) ?></strong>
                                                    <p><?= manager_e((string)manager_field($activity, ['description', 'note', 'message'], '-')) ?></p>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="manager-empty-state">
                                            <i class="fa-solid fa-clock-rotate-left"></i>
                                            <h4>No activity records</h4>
                                            <p>System actions and branch events will appear here.</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    </section>
                </div>
            </section>

            <footer class="manager-page-footer">
                <div class="app-container">
                    <div class="manager-page-footer__inner">
                        <div class="manager-page-footer__left">
                            <span class="manager-page-footer__eyebrow">Manager operations console</span>
                            <h3><?= manager_e($brandName) ?> • <?= manager_e($branchName) ?></h3>
                            <p>
                                Centralized professional control for orders, staff, waiter allocation, tables, menu updates,
                                billing flow, service alerts and kitchen movement.
                            </p>
                        </div>

                        <div class="manager-page-footer__right">
                            <div class="manager-footer-card">
                                <span>Branch code</span>
                                <strong><?= manager_e($branchCode) ?></strong>
                            </div>
                            <div class="manager-footer-card">
                                <span>Status</span>
                                <strong><?= manager_e(ucfirst($branchStatus)) ?></strong>
                            </div>
                            <div class="manager-footer-card">
                                <span>Phone</span>
                                <strong><?= manager_e($branchPhone) ?></strong>
                            </div>
                            <div class="manager-footer-card">
                                <span>Email</span>
                                <strong><?= manager_e($branchEmail) ?></strong>
                            </div>
                        </div>
                    </div>
                </div>
            </footer>
        </main>
    </div>

    <div class="manager-modal-backdrop" id="managerModalBackdrop"></div>

    <div class="manager-modal manager-modal--sm" id="notificationsModal" aria-hidden="true">
        <div class="manager-modal__dialog">
            <div class="manager-modal__head">
                <div>
                    <h3 class="manager-modal__title">Alerts & requests</h3>
                    <p class="manager-modal__sub">All active branch notifications, alerts and service requests.</p>
                </div>
                <button class="manager-modal__close" type="button" data-modal-close="notificationsModal">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="manager-modal__body">
                <div class="manager-notification-list">
                    <?php if (!empty($notificationItems)): ?>
                        <?php foreach ($notificationItems as $item): ?>
                            <?php
                            $nTitle = (string)manager_field($item, ['request_type', 'type', 'title'], 'Notification');
                            $nText  = (string)manager_field($item, ['message', 'description', 'note'], '-');
                            $nStat  = strtolower((string)manager_field($item, ['status'], 'pending'));
                            $nTbl   = (string)manager_field($item, ['table_code', 'table_name'], '-');
                            ?>
                            <div class="manager-notification-item">
                                <div class="manager-info-card__top">
                                    <strong><?= manager_e($nTitle) ?></strong>
                                    <span class="manager-badge <?= manager_e(manager_badge_class($nStat)) ?>">
                                        <?= manager_e(ucfirst($nStat)) ?>
                                    </span>
                                </div>
                                <p><?= manager_e($nText) ?></p>
                                <small>Table: <?= manager_e($nTbl) ?></small>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="manager-empty-state">
                            <i class="fa-solid fa-bell-slash"></i>
                            <h4>No notifications</h4>
                            <p>Branch notifications will appear here.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="manager-modal__foot">
                <button class="btn-app btn-outline-app" type="button" data-modal-close="notificationsModal">Close</button>
            </div>
        </div>
    </div>

    <div class="manager-modal manager-modal--sm" id="profileModal" aria-hidden="true">
        <div class="manager-modal__dialog">
            <div class="manager-modal__head">
                <div>
                    <h3 class="manager-modal__title">Manager profile</h3>
                    <p class="manager-modal__sub">Manager identity and branch contact details.</p>
                </div>
                <button class="manager-modal__close" type="button" data-modal-close="profileModal">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="manager-modal__body">
                <div class="manager-modal-detail-list">
                    <div class="manager-modal-detail-item">
                        <span>Name</span>
                        <strong><?= manager_e($managerName) ?></strong>
                    </div>
                    <div class="manager-modal-detail-item">
                        <span>Role</span>
                        <strong><?= manager_e($managerRole) ?></strong>
                    </div>
                    <div class="manager-modal-detail-item">
                        <span>Email</span>
                        <strong><?= manager_e($managerEmail) ?></strong>
                    </div>
                    <div class="manager-modal-detail-item">
                        <span>Phone</span>
                        <strong><?= manager_e($managerPhone) ?></strong>
                    </div>
                </div>
            </div>

            <div class="manager-modal__foot">
                <button class="btn-app btn-outline-app" type="button" data-modal-close="profileModal">Close</button>
            </div>
        </div>
    </div>

    <div class="manager-modal manager-modal--sm" id="branchModal" aria-hidden="true">
        <div class="manager-modal__dialog">
            <div class="manager-modal__head">
                <div>
                    <h3 class="manager-modal__title">Branch details</h3>
                    <p class="manager-modal__sub">Branch identity, contact and operational information.</p>
                </div>
                <button class="manager-modal__close" type="button" data-modal-close="branchModal">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="manager-modal__body">
                <div class="manager-modal-detail-list">
                    <div class="manager-modal-detail-item">
                        <span>Brand</span>
                        <strong><?= manager_e($brandName) ?></strong>
                    </div>
                    <div class="manager-modal-detail-item">
                        <span>Branch</span>
                        <strong><?= manager_e($branchName) ?></strong>
                    </div>
                    <div class="manager-modal-detail-item">
                        <span>Code</span>
                        <strong><?= manager_e($branchCode) ?></strong>
                    </div>
                    <div class="manager-modal-detail-item">
                        <span>Status</span>
                        <strong><?= manager_e(ucfirst($branchStatus)) ?></strong>
                    </div>
                    <div class="manager-modal-detail-item">
                        <span>Address</span>
                        <strong><?= manager_e($branchAddress) ?></strong>
                    </div>
                    <div class="manager-modal-detail-item">
                        <span>City</span>
                        <strong><?= manager_e($branchCity) ?></strong>
                    </div>
                    <div class="manager-modal-detail-item">
                        <span>Phone</span>
                        <strong><?= manager_e($branchPhone) ?></strong>
                    </div>
                    <div class="manager-modal-detail-item">
                        <span>Email</span>
                        <strong><?= manager_e($branchEmail) ?></strong>
                    </div>
                </div>
            </div>

            <div class="manager-modal__foot">
                <button class="btn-app btn-outline-app" type="button" data-modal-close="branchModal">Close</button>
            </div>
        </div>
    </div>

    <div class="manager-modal" id="orderModal" aria-hidden="true">
        <div class="manager-modal__dialog">
            <form method="post" action="<?= manager_e('/restaurant-system/manager/api') ?>">
                <div class="manager-modal__head">
                    <div>
                        <h3 class="manager-modal__title">Manage order</h3>
                        <p class="manager-modal__sub">Update order status and add internal manager notes.</p>
                    </div>
                    <button class="manager-modal__close" type="button" data-modal-close="orderModal">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div class="manager-modal__body">
                    <input type="hidden" name="action" value="update_order_status">
                    <input type="hidden" name="brand_id" value="<?= manager_e($brandId) ?>">
                    <input type="hidden" name="branch_id" value="<?= manager_e($branchId) ?>">

                    <div class="manager-form-grid">
                        <div class="manager-field">
                            <label class="form-label-app" for="order_id">Order ID</label>
                            <input class="input-app" id="order_id" name="order_id" type="text" placeholder="Enter order ID">
                        </div>

                        <div class="manager-field">
                            <label class="form-label-app" for="order_status">Status</label>
                            <select class="select-app" id="order_status" name="status">
                                <option value="new">New</option>
                                <option value="accepted">Accepted</option>
                                <option value="preparing">Preparing</option>
                                <option value="ready">Ready</option>
                                <option value="served">Served</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>

                        <div class="manager-field manager-field--full">
                            <label class="form-label-app" for="order_note">Manager note</label>
                            <textarea class="textarea-app" id="order_note" name="note" rows="4" placeholder="Add internal note"></textarea>
                        </div>
                    </div>
                </div>

                <div class="manager-modal__foot">
                    <button class="btn-app btn-outline-app" type="button" data-modal-close="orderModal">Cancel</button>
                    <button class="btn-app btn-primary-app" type="submit">Save order</button>
                </div>
            </form>
        </div>
    </div>

    <div class="manager-modal" id="requestModal" aria-hidden="true">
        <div class="manager-modal__dialog">
            <form method="post" action="<?= manager_e('/restaurant-system/manager/api') ?>">
                <div class="manager-modal__head">
                    <div>
                        <h3 class="manager-modal__title">Resolve request</h3>
                        <p class="manager-modal__sub">Resolve service requests and write handling notes.</p>
                    </div>
                    <button class="manager-modal__close" type="button" data-modal-close="requestModal">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div class="manager-modal__body">
                    <input type="hidden" name="action" value="resolve_request">
                    <input type="hidden" name="brand_id" value="<?= manager_e($brandId) ?>">
                    <input type="hidden" name="branch_id" value="<?= manager_e($branchId) ?>">

                    <div class="manager-form-grid">
                        <div class="manager-field">
                            <label class="form-label-app" for="request_id">Request ID</label>
                            <input class="input-app" id="request_id" name="request_id" type="text" placeholder="Enter request ID">
                        </div>

                        <div class="manager-field">
                            <label class="form-label-app" for="request_status">Status</label>
                            <select class="select-app" id="request_status" name="status">
                                <option value="pending">Pending</option>
                                <option value="resolved">Resolved</option>
                                <option value="rejected">Rejected</option>
                            </select>
                        </div>

                        <div class="manager-field manager-field--full">
                            <label class="form-label-app" for="request_note">Resolution note</label>
                            <textarea class="textarea-app" id="request_note" name="resolution_note" rows="4" placeholder="Add resolution note"></textarea>
                        </div>
                    </div>
                </div>

                <div class="manager-modal__foot">
                    <button class="btn-app btn-outline-app" type="button" data-modal-close="requestModal">Cancel</button>
                    <button class="btn-app btn-primary-app" type="submit">Update request</button>
                </div>
            </form>
        </div>
    </div>

    <div class="manager-modal" id="userModal" aria-hidden="true">
        <div class="manager-modal__dialog">
            <form method="post" action="<?= manager_e('/restaurant-system/manager/api') ?>">
                <div class="manager-modal__head">
                    <div>
                        <h3 class="manager-modal__title">User management</h3>
                        <p class="manager-modal__sub">Create or update branch staff profiles safely.</p>
                    </div>
                    <button class="manager-modal__close" type="button" data-modal-close="userModal">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div class="manager-modal__body">
                    <input type="hidden" name="action" value="save_user">
                    <input type="hidden" name="brand_id" value="<?= manager_e($brandId) ?>">
                    <input type="hidden" name="branch_id" value="<?= manager_e($branchId) ?>">

                    <div class="manager-form-grid">
                        <div class="manager-field">
                            <label class="form-label-app" for="user_name">Full name</label>
                            <input class="input-app" id="user_name" name="full_name" type="text" placeholder="Enter full name">
                        </div>

                        <div class="manager-field">
                            <label class="form-label-app" for="user_role">Role</label>
                            <select class="select-app" id="user_role" name="role">
                                <option value="manager">Manager</option>
                                <option value="cashier">Cashier</option>
                                <option value="waiter">Waiter</option>
                                <option value="kitchen">Kitchen</option>
                                <option value="staff">Staff</option>
                            </select>
                        </div>

                        <div class="manager-field">
                            <label class="form-label-app" for="user_phone">Phone</label>
                            <input class="input-app" id="user_phone" name="phone" type="text" placeholder="Enter phone number">
                        </div>

                        <div class="manager-field">
                            <label class="form-label-app" for="user_email">Email</label>
                            <input class="input-app" id="user_email" name="email" type="email" placeholder="Enter email address">
                        </div>

                        <div class="manager-field">
                            <label class="form-label-app" for="user_password">Password</label>
                            <input class="input-app" id="user_password" name="password" type="password" placeholder="Enter password">
                        </div>

                        <div class="manager-field">
                            <label class="form-label-app" for="user_status">Status</label>
                            <select class="select-app" id="user_status" name="status">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="blocked">Blocked</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="manager-modal__foot">
                    <button class="btn-app btn-outline-app" type="button" data-modal-close="userModal">Cancel</button>
                    <button class="btn-app btn-primary-app" type="submit">Save user</button>
                </div>
            </form>
        </div>
    </div>

    <div class="manager-modal" id="waiterModal" aria-hidden="true">
        <div class="manager-modal__dialog">
            <form method="post" action="<?= manager_e('/restaurant-system/manager/api') ?>">
                <div class="manager-modal__head">
                    <div>
                        <h3 class="manager-modal__title">Waiter management</h3>
                        <p class="manager-modal__sub">Assign tables, define shifts and update waiter status.</p>
                    </div>
                    <button class="manager-modal__close" type="button" data-modal-close="waiterModal">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div class="manager-modal__body">
                    <input type="hidden" name="action" value="save_waiter_assignment">
                    <input type="hidden" name="brand_id" value="<?= manager_e($brandId) ?>">
                    <input type="hidden" name="branch_id" value="<?= manager_e($branchId) ?>">

                    <div class="manager-form-grid">
                        <div class="manager-field">
                            <label class="form-label-app" for="waiter_user_id">Waiter/User ID</label>
                            <input class="input-app" id="waiter_user_id" name="user_id" type="text" placeholder="Enter waiter user ID">
                        </div>

                        <div class="manager-field">
                            <label class="form-label-app" for="waiter_tables">Assigned tables</label>
                            <input class="input-app" id="waiter_tables" name="assigned_tables" type="text" placeholder="T01,T02,T03">
                        </div>

                        <div class="manager-field">
                            <label class="form-label-app" for="waiter_shift_start">Shift start</label>
                            <input class="input-app" id="waiter_shift_start" name="shift_start" type="time">
                        </div>

                        <div class="manager-field">
                            <label class="form-label-app" for="waiter_shift_end">Shift end</label>
                            <input class="input-app" id="waiter_shift_end" name="shift_end" type="time">
                        </div>

                        <div class="manager-field manager-field--full">
                            <label class="form-label-app" for="waiter_status">Status</label>
                            <select class="select-app" id="waiter_status" name="status">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="break">Break</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="manager-modal__foot">
                    <button class="btn-app btn-outline-app" type="button" data-modal-close="waiterModal">Cancel</button>
                    <button class="btn-app btn-primary-app" type="submit">Save waiter</button>
                </div>
            </form>
        </div>
    </div>

    <div class="manager-modal" id="tableModal" aria-hidden="true">
        <div class="manager-modal__dialog">
            <form method="post" action="<?= manager_e('/restaurant-system/manager/api') ?>">
                <div class="manager-modal__head">
                    <div>
                        <h3 class="manager-modal__title">Table management</h3>
                        <p class="manager-modal__sub">Create or update table layout and service status.</p>
                    </div>
                    <button class="manager-modal__close" type="button" data-modal-close="tableModal">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div class="manager-modal__body">
                    <input type="hidden" name="action" value="save_table">
                    <input type="hidden" name="brand_id" value="<?= manager_e($brandId) ?>">
                    <input type="hidden" name="branch_id" value="<?= manager_e($branchId) ?>">

                    <div class="manager-form-grid">
                        <div class="manager-field">
                            <label class="form-label-app" for="table_code">Table code</label>
                            <input class="input-app" id="table_code" name="table_code" type="text" placeholder="Example: T01">
                        </div>

                        <div class="manager-field">
                            <label class="form-label-app" for="table_capacity">Capacity</label>
                            <input class="input-app" id="table_capacity" name="capacity" type="number" min="1" placeholder="Seats">
                        </div>

                        <div class="manager-field">
                            <label class="form-label-app" for="table_zone">Area / zone</label>
                            <input class="input-app" id="table_zone" name="zone" type="text" placeholder="Indoor / Outdoor / Family">
                        </div>

                        <div class="manager-field">
                            <label class="form-label-app" for="table_status">Status</label>
                            <select class="select-app" id="table_status" name="status">
                                <option value="available">Available</option>
                                <option value="occupied">Occupied</option>
                                <option value="cleaning">Cleaning</option>
                                <option value="out_of_service">Out of service</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="manager-modal__foot">
                    <button class="btn-app btn-outline-app" type="button" data-modal-close="tableModal">Cancel</button>
                    <button class="btn-app btn-primary-app" type="submit">Save table</button>
                </div>
            </form>
        </div>
    </div>

    <div class="manager-modal" id="menuModal" aria-hidden="true">
        <div class="manager-modal__dialog">
            <form method="post" action="<?= manager_e('/restaurant-system/manager/api') ?>">
                <div class="manager-modal__head">
                    <div>
                        <h3 class="manager-modal__title">Menu management</h3>
                        <p class="manager-modal__sub">Create or update branch menu items, category and price.</p>
                    </div>
                    <button class="manager-modal__close" type="button" data-modal-close="menuModal">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div class="manager-modal__body">
                    <input type="hidden" name="action" value="save_menu_item">
                    <input type="hidden" name="brand_id" value="<?= manager_e($brandId) ?>">
                    <input type="hidden" name="branch_id" value="<?= manager_e($branchId) ?>">

                    <div class="manager-form-grid">
                        <div class="manager-field">
                            <label class="form-label-app" for="menu_name">Item name</label>
                            <input class="input-app" id="menu_name" name="item_name" type="text" placeholder="Enter item name">
                        </div>

                        <div class="manager-field">
                            <label class="form-label-app" for="menu_category">Category</label>
                            <input class="input-app" id="menu_category" name="category" type="text" placeholder="Category name">
                        </div>

                        <div class="manager-field">
                            <label class="form-label-app" for="menu_food_type">Food type</label>
                            <select class="select-app" id="menu_food_type" name="food_type">
                                <option value="veg">Veg</option>
                                <option value="non_veg">Non Veg</option>
                                <option value="egg">Egg</option>
                                <option value="beverage">Beverage</option>
                            </select>
                        </div>

                        <div class="manager-field">
                            <label class="form-label-app" for="menu_price">Price</label>
                            <input class="input-app" id="menu_price" name="price" type="number" min="0" step="0.01" placeholder="Enter price">
                        </div>

                        <div class="manager-field manager-field--full">
                            <label class="form-label-app" for="menu_status">Status</label>
                            <select class="select-app" id="menu_status" name="status">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="out_of_stock">Out of stock</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="manager-modal__foot">
                    <button class="btn-app btn-outline-app" type="button" data-modal-close="menuModal">Cancel</button>
                    <button class="btn-app btn-primary-app" type="submit">Save item</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        window.ManagerPageData = <?= json_encode($managerPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    </script>
    <script src="<?= manager_e(rs_base_url('RestaurantAssets/js/manager.js')) ?>"></script>
</body>

</html>