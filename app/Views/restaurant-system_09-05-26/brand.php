<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| app/Views/restaurant-system/brand.php
|--------------------------------------------------------------------------
| Ultra-premium Brand / Owner Dashboard View
| Uses: RestaurantAssets/css/global.css
| Expects: RestaurantAssets/css/brand.css, RestaurantAssets/js/brand.js
|--------------------------------------------------------------------------
*/

$brandId  = (string)($brandId ?? '00000000-0000-0000-0000-000000000001');
$branchId = (string)($branchId ?? '00000000-0000-0000-0000-000000000101');
$userId   = (string)($userId ?? '00000000-0000-0000-0000-000000001001');

$brand    = is_array($brand ?? null) ? $brand : [];
$snapshot = is_array($snapshot ?? null) ? $snapshot : [];

/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
*/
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

if (!function_exists('brand_e')) {
    function brand_e($value): string
    {
        return rs_html_escape($value);
    }
}

if (!function_exists('brand_array')) {
    function brand_array($value): array
    {
        return is_array($value) ? $value : [];
    }
}

if (!function_exists('brand_money')) {
    function brand_money($amount, string $currency = 'INR'): string
    {
        $value = (float)($amount ?? 0);
        $symbol = strtoupper($currency) === 'INR' ? '₹' : ($currency . ' ');
        return $symbol . number_format($value, 2);
    }
}

if (!function_exists('brand_initials')) {
    function brand_initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name));
        $parts = is_array($parts) ? $parts : [];
        $out = '';

        foreach ($parts as $part) {
            if ($part !== '') {
                $out .= strtoupper(substr($part, 0, 1));
            }
            if (strlen($out) >= 2) {
                break;
            }
        }

        return $out !== '' ? $out : 'BR';
    }
}

if (!function_exists('brand_badge_class')) {
    function brand_badge_class(string $status): string
    {
        $status = strtolower(trim($status));

        if (in_array($status, ['active', 'ready', 'paid', 'completed', 'resolved', 'accepted', 'available', 'open', 'generated', 'served', 'in_stock'], true)) {
            return 'is-success';
        }

        if (in_array($status, ['pending', 'new', 'preparing', 'processing', 'occupied', 'unpaid', 'partial', 'warning'], true)) {
            return 'is-warning';
        }

        if (in_array($status, ['cancelled', 'rejected', 'failed', 'blocked', 'inactive', 'out_of_stock', 'out_of_service'], true)) {
            return 'is-danger';
        }

        return 'is-neutral';
    }
}

if (!function_exists('brand_field')) {
    function brand_field(array $row, array $keys, $default = '')
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $row) && $row[$key] !== null && $row[$key] !== '') {
                return $row[$key];
            }
        }

        return $default;
    }
}

if (!function_exists('brand_resolve_asset_url')) {
    function brand_resolve_asset_url(?string $path, string $fallback): string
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

if (!function_exists('brand_time_ago')) {
    function brand_time_ago(?string $datetime, string $fallback = 'Now'): string
    {
        $datetime = trim((string)$datetime);
        if ($datetime === '') {
            return $fallback;
        }

        $timestamp = strtotime($datetime);
        if ($timestamp === false) {
            return $fallback;
        }

        $diff = max(0, time() - $timestamp);

        if ($diff < 60) {
            return 'Now';
        }

        if ($diff < 3600) {
            return floor($diff / 60) . ' min';
        }

        if ($diff < 86400) {
            return floor($diff / 3600) . ' hr';
        }

        return floor($diff / 86400) . ' day';
    }
}

if (!function_exists('brand_graph_labels')) {
    function brand_graph_labels(string $mode): array
    {
        if ($mode === 'week') {
            return ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
        }

        if ($mode === 'month') {
            return ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        }

        return ['09 AM', '11 AM', '01 PM', '03 PM', '05 PM', '07 PM', '09 PM', '11 PM'];
    }
}

if (!function_exists('brand_graph_values')) {
    function brand_graph_values(array $source, string $mode): array
    {
        if (!empty($source)) {
            return array_values(array_map(static function ($v) {
                return (float)$v;
            }, $source));
        }

        if ($mode === 'week') {
            return [0, 0, 0, 0, 0, 0, 0];
        }

        if ($mode === 'month') {
            return array_fill(0, 12, 0);
        }

        return array_fill(0, 8, 0);
    }
}

/*
|--------------------------------------------------------------------------
| Snapshot defaults
|--------------------------------------------------------------------------
*/
if (empty($snapshot)) {
    $snapshot = [
        'context' => [
            'brand_name'           => (string)($brand['name'] ?? 'Hotel Delight'),
            'brand_logo'           => (string)($brand['logo'] ?? ''),
            'brand_favicon'        => (string)($brand['favicon'] ?? ''),
            'legal_name'           => (string)($brand['legal_name'] ?? ''),
            'subscription_plan'    => (string)($brand['subscription_plan'] ?? 'starter'),
            'currency'             => (string)($brand['currency'] ?? 'INR'),
            'timezone'             => (string)($brand['timezone'] ?? 'Asia/Kolkata'),
            'status'               => (string)($brand['status'] ?? 'active'),
            'mail_id'              => (string)($brand['mail_id'] ?? ''),
            'mobile'               => (string)($brand['mobile'] ?? ''),
            'owner_name'           => 'Brand Owner',
            'owner_email'          => (string)($brand['mail_id'] ?? ''),
            'owner_phone'          => (string)($brand['mobile'] ?? ''),
        ],
        'summary' => [
            'today_revenue'          => 0,
            'today_orders'           => 0,
            'live_orders'            => 0,
            'open_bills'             => 0,
            'pending_requests'       => 0,
            'total_tables'           => 0,
            'active_tables'          => 0,
            'staff_count'            => 0,
            'manager_count'          => 0,
            'waiter_count'           => 0,
            'kitchen_count'          => 0,
            'menu_items_count'       => 0,
            'categories_count'       => 0,
            'branches_count'         => 0,
            'avg_order_value'        => 0,
            'occupancy_rate'         => 0,
            'collection_pending'     => 0,
            'today_payments'         => 0,
        ],
        'branches'                => [],
        'live_orders'             => [],
        'open_bills'              => [],
        'staff'                   => [],
        'managers'                => [],
        'waiters'                 => [],
        'kitchen_staff'           => [],
        'tables'                  => [],
        'menu_items'              => [],
        'menu_categories'         => [],
        'service_requests'        => [],
        'alerts'                  => [],
        'recent_activity'         => [],
        'top_items'               => [],
        'branch_performance'      => [],
        'revenue_chart'           => ['day' => [], 'week' => [], 'month' => []],
        'orders_chart'            => ['day' => [], 'week' => [], 'month' => []],
        'category_revenue_chart'  => [],
    ];
}

$ctx               = brand_array($snapshot['context'] ?? []);
$summary           = brand_array($snapshot['summary'] ?? []);
$branches          = brand_array($snapshot['branches'] ?? []);
$liveOrders        = brand_array($snapshot['live_orders'] ?? []);
$openBills         = brand_array($snapshot['open_bills'] ?? []);
$staff             = brand_array($snapshot['staff'] ?? []);
$managers          = brand_array($snapshot['managers'] ?? []);
$waiters           = brand_array($snapshot['waiters'] ?? []);
$kitchenStaff      = brand_array($snapshot['kitchen_staff'] ?? []);
$tables            = brand_array($snapshot['tables'] ?? []);
$menuItems         = brand_array($snapshot['menu_items'] ?? []);
$menuCategories    = brand_array($snapshot['menu_categories'] ?? []);
$serviceRequests   = brand_array($snapshot['service_requests'] ?? []);
$alerts            = brand_array($snapshot['alerts'] ?? []);
$recentActivity    = brand_array($snapshot['recent_activity'] ?? []);
$topItems          = brand_array($snapshot['top_items'] ?? []);
$branchPerformance = brand_array($snapshot['branch_performance'] ?? []);

$brandName        = (string)($ctx['brand_name'] ?? ($brand['name'] ?? 'Restaurant Brand'));
$brandLogo        = brand_resolve_asset_url($ctx['brand_logo'] ?? ($brand['logo'] ?? null), 'RestaurantAssets/images/default-logo.svg');
$brandFavicon     = brand_resolve_asset_url($ctx['brand_favicon'] ?? ($brand['favicon'] ?? null), 'RestaurantAssets/images/default_favicon.svg');
$brandStatus      = strtolower((string)($ctx['status'] ?? ($brand['status'] ?? 'active')));
$legalName        = (string)($ctx['legal_name'] ?? ($brand['legal_name'] ?? ''));
$currency         = (string)($ctx['currency'] ?? ($brand['currency'] ?? 'INR'));
$timezone         = (string)($ctx['timezone'] ?? ($brand['timezone'] ?? 'Asia/Kolkata'));
$subscriptionPlan = (string)($ctx['subscription_plan'] ?? ($brand['subscription_plan'] ?? 'starter'));
$mailId           = (string)($ctx['mail_id'] ?? ($brand['mail_id'] ?? ''));
$mobile           = (string)($ctx['mobile'] ?? ($brand['mobile'] ?? ''));

$ownerName        = (string)($ctx['owner_name'] ?? 'Brand Owner');
$ownerEmail       = (string)($ctx['owner_email'] ?? $mailId);
$ownerPhone       = (string)($ctx['owner_phone'] ?? $mobile);
$ownerInitials    = brand_initials($ownerName);

$todayRevenue      = (float)($summary['today_revenue'] ?? 0);
$todayOrders       = (int)($summary['today_orders'] ?? count($liveOrders));
$liveOrdersCount   = (int)($summary['live_orders'] ?? count($liveOrders));
$openBillsCount    = (int)($summary['open_bills'] ?? count($openBills));
$pendingRequests   = (int)($summary['pending_requests'] ?? count($serviceRequests));
$totalTables       = (int)($summary['total_tables'] ?? count($tables));
$activeTables      = (int)($summary['active_tables'] ?? count($tables));
$staffCount        = (int)($summary['staff_count'] ?? count($staff));
$managerCount      = (int)($summary['manager_count'] ?? count($managers));
$waiterCount       = (int)($summary['waiter_count'] ?? count($waiters));
$kitchenCount      = (int)($summary['kitchen_count'] ?? count($kitchenStaff));
$menuItemsCount    = (int)($summary['menu_items_count'] ?? count($menuItems));
$categoriesCount   = (int)($summary['categories_count'] ?? count($menuCategories));
$branchesCount     = (int)($summary['branches_count'] ?? count($branches));
$avgOrderValue     = (float)($summary['avg_order_value'] ?? 0);
$occupancyRate     = (float)($summary['occupancy_rate'] ?? 0);
$collectionPending = (float)($summary['collection_pending'] ?? 0);
$todayPayments     = (float)($summary['today_payments'] ?? 0);

$notificationItems = array_values(array_merge($alerts, $serviceRequests));
$notificationCount = count($notificationItems);

$graphSource         = brand_array($snapshot['revenue_chart'] ?? []);
$ordersChart         = brand_array($snapshot['orders_chart'] ?? []);
$categoryRevenueChart = brand_array($snapshot['category_revenue_chart'] ?? []);

$brandPayload = [
    'apiBase' => rs_base_url('brand/api'),
    'brandId' => $brandId,
    'branchId' => $branchId,
    'userId' => $userId,
    'currency' => $currency,
    'snapshot' => $snapshot,
    'graph' => [
        'day' => [
            'labels' => brand_graph_labels('day'),
            'values' => brand_graph_values(brand_array($graphSource['day'] ?? []), 'day'),
        ],
        'week' => [
            'labels' => brand_graph_labels('week'),
            'values' => brand_graph_values(brand_array($graphSource['week'] ?? []), 'week'),
        ],
        'month' => [
            'labels' => brand_graph_labels('month'),
            'values' => brand_graph_values(brand_array($graphSource['month'] ?? []), 'month'),
        ],
    ],
    'ordersGraph' => [
        'day' => [
            'labels' => brand_graph_labels('day'),
            'values' => brand_graph_values(brand_array($ordersChart['day'] ?? []), 'day'),
        ],
        'week' => [
            'labels' => brand_graph_labels('week'),
            'values' => brand_graph_values(brand_array($ordersChart['week'] ?? []), 'week'),
        ],
        'month' => [
            'labels' => brand_graph_labels('month'),
            'values' => brand_graph_values(brand_array($ordersChart['month'] ?? []), 'month'),
        ],
    ],
    'categoryRevenueChart' => $categoryRevenueChart,
];

$navItems = [
    ['key' => 'overview',   'icon' => 'fa-chart-line',          'label' => 'Overview'],
    ['key' => 'branches',   'icon' => 'fa-code-branch',         'label' => 'Branches'],
    ['key' => 'analytics',  'icon' => 'fa-chart-pie',           'label' => 'Analytics'],
    ['key' => 'orders',     'icon' => 'fa-receipt',             'label' => 'Orders'],
    ['key' => 'bills',      'icon' => 'fa-file-invoice-dollar', 'label' => 'Bills'],
    ['key' => 'staff',      'icon' => 'fa-users',               'label' => 'Staff'],
    ['key' => 'menu',       'icon' => 'fa-bowl-food',           'label' => 'Menu'],
    ['key' => 'tables',     'icon' => 'fa-table-cells-large',   'label' => 'Tables'],
    ['key' => 'requests',   'icon' => 'fa-bell-concierge',      'label' => 'Requests'],
    ['key' => 'activity',   'icon' => 'fa-wave-square',         'label' => 'Activity'],
    ['key' => 'settings',   'icon' => 'fa-sliders',             'label' => 'Settings'],
];

$orderTabs   = ['all' => 'All', 'new' => 'New', 'accepted' => 'Accepted', 'preparing' => 'Preparing', 'ready' => 'Ready', 'served' => 'Served'];
$requestTabs = ['all' => 'All', 'pending' => 'Pending', 'accepted' => 'Accepted', 'resolved' => 'Resolved'];

$pageTitle = 'Brand Dashboard - ' . $brandName;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= brand_e($pageTitle) ?></title>

    <link rel="icon" href="<?= brand_e($brandFavicon) ?>">
    <link rel="stylesheet" href="<?= brand_e(rs_base_url('RestaurantAssets/css/global.css')) ?>">
    <link rel="stylesheet" href="<?= brand_e(rs_base_url('RestaurantAssets/css/brand.css')) ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>

<body
    class="brand-page theme-owner"
    data-brand-id="<?= brand_e($brandId) ?>"
    data-branch-id="<?= brand_e($branchId) ?>"
    data-user-id="<?= brand_e($userId) ?>">

    <div class="brand-shell">
        <aside class="brand-sidebar">
            <div class="brand-sidebar__inner">

                <button class="brand-brand-card" type="button" data-open-modal="brandProfileModal">
                    <div class="brand-brand-card__head">
                        <div class="brand-brand-card__logo">
                            <?php if ($brandLogo !== ''): ?>
                                <img src="<?= brand_e($brandLogo) ?>" alt="<?= brand_e($brandName) ?>">
                            <?php else: ?>
                                <span><?= brand_e(brand_initials($brandName)) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="brand-brand-card__content">
                            <h1><?= brand_e($brandName) ?></h1>
                            <p><?= brand_e($legalName !== '' ? $legalName : 'Enterprise Restaurant Brand') ?></p>
                        </div>
                    </div>

                    <div class="brand-brand-card__meta">
                        <span class="brand-chip">
                            <i class="fa-solid fa-circle"></i>
                            <?= brand_e(ucfirst($brandStatus)) ?>
                        </span>
                        <span class="brand-chip">
                            <i class="fa-solid fa-crown"></i>
                            <?= brand_e(ucfirst($subscriptionPlan)) ?>
                        </span>
                    </div>
                </button>

                <div class="brand-sidebar__scroll">
                    <nav class="brand-sidebar-nav" aria-label="Brand navigation">
                        <?php foreach ($navItems as $index => $item): ?>
                            <button
                                class="brand-sidebar-nav__link <?= $index === 0 ? 'active' : '' ?>"
                                type="button"
                                data-section-target="<?= brand_e($item['key']) ?>">
                                <i class="fa-solid <?= brand_e($item['icon']) ?>"></i>
                                <span><?= brand_e($item['label']) ?></span>
                            </button>
                        <?php endforeach; ?>
                    </nav>

                    <div class="brand-sidebar-stats">
                        <div class="brand-sidebar-mini-card">
                            <span>Today Revenue</span>
                            <strong><?= brand_e(brand_money($todayRevenue, $currency)) ?></strong>
                        </div>
                        <div class="brand-sidebar-mini-card">
                            <span>Branches</span>
                            <strong><?= brand_e((string)$branchesCount) ?></strong>
                        </div>
                        <div class="brand-sidebar-mini-card">
                            <span>Staff Network</span>
                            <strong><?= brand_e((string)$staffCount) ?></strong>
                        </div>
                        <div class="brand-sidebar-mini-card">
                            <span>Menu Items</span>
                            <strong><?= brand_e((string)$menuItemsCount) ?></strong>
                        </div>
                    </div>
                </div>

                <div class="brand-sidebar-footer">
                    <button class="btn-app btn-primary-app brand-sidebar-refresh" type="button" id="brandRefreshBtn">
                        <i class="fa-solid fa-rotate"></i>
                        <span>Refresh live</span>
                    </button>
                </div>
            </div>
        </aside>

        <main class="brand-main">
            <section class="brand-top-shell">
                <div class="app-container">
                    <header class="brand-topbar">
                        <div class="brand-topbar__left">
                            <div class="brand-page-heading">
                                <span class="brand-page-heading__eyebrow">Owner control center</span>
                                <h2 id="brandSectionTitle">Overview</h2>
                                <p>
                                    <?= brand_e($brandName) ?> ·
                                    <?= brand_e(strtoupper($currency)) ?> ·
                                    <?= brand_e($timezone) ?> ·
                                    Full enterprise brand operations
                                </p>
                            </div>
                        </div>

                        <div class="brand-topbar__center">
                            <button class="brand-top-tab active" type="button" data-section-target="analytics">
                                <i class="fa-solid fa-chart-line"></i>
                                <span>Analytics</span>
                            </button>
                            <button class="brand-top-tab" type="button" data-section-target="branches">
                                <i class="fa-solid fa-code-branch"></i>
                                <span>Branches</span>
                            </button>
                            <button class="brand-top-tab" type="button" data-section-target="orders">
                                <i class="fa-solid fa-receipt"></i>
                                <span>Orders</span>
                            </button>
                        </div>

                        <div class="brand-topbar__right">
                            <button class="brand-notification-btn" type="button" data-open-modal="notificationsModal" aria-label="Open notifications">
                                <i class="fa-solid fa-bell"></i>
                                <?php if ($notificationCount > 0): ?>
                                    <span class="brand-notification-btn__count"><?= brand_e((string)$notificationCount) ?></span>
                                <?php endif; ?>
                            </button>

                            <button class="brand-profile-trigger" type="button" data-open-modal="ownerProfileModal">
                                <span class="brand-avatar"><?= brand_e($ownerInitials) ?></span>
                                <span class="brand-profile-trigger__copy">
                                    <strong><?= brand_e($ownerName) ?></strong>
                                    <small>Brand Owner</small>
                                </span>
                            </button>
                        </div>
                    </header>
                </div>
            </section>

            <section class="brand-content-area">
                <div class="app-container">

                    <div class="brand-hero-card">
                        <div class="brand-hero-card__copy">
                            <span class="app-eyebrow">Multi-branch command</span>
                            <h3>Own every branch, menu, team, order flow, and revenue pulse from one premium console.</h3>
                            <p>
                                Built for real restaurant SaaS ownership with live brand analytics, branch growth insights,
                                category revenue movement, operational alerts, central menu control, team oversight,
                                and instant management actions.
                            </p>

                            <div class="brand-hero-card__actions">
                                <button class="btn-app btn-primary-app" type="button" data-open-modal="branchModal">
                                    <i class="fa-solid fa-plus"></i>
                                    <span>Add Branch</span>
                                </button>
                                <button class="btn-app btn-outline-app" type="button" data-open-modal="menuModal">
                                    <i class="fa-solid fa-bowl-food"></i>
                                    <span>Add Menu Item</span>
                                </button>
                                <button class="btn-app btn-outline-app" type="button" data-open-modal="staffModal">
                                    <i class="fa-solid fa-user-plus"></i>
                                    <span>Add Staff</span>
                                </button>
                            </div>
                        </div>

                        <div class="brand-hero-card__stats">
                            <div class="brand-hero-stat is-red">
                                <span>Revenue Today</span>
                                <strong><?= brand_e(brand_money($todayRevenue, $currency)) ?></strong>
                                <small>Brand-wide income pulse</small>
                            </div>
                            <div class="brand-hero-stat is-blue">
                                <span>Orders Today</span>
                                <strong><?= brand_e((string)$todayOrders) ?></strong>
                                <small>Active transactional volume</small>
                            </div>
                            <div class="brand-hero-stat is-green">
                                <span>Open Bills</span>
                                <strong><?= brand_e((string)$openBillsCount) ?></strong>
                                <small>Pending collections</small>
                            </div>
                            <div class="brand-hero-stat is-gold">
                                <span>Occupancy</span>
                                <strong><?= brand_e(number_format($occupancyRate, 1)) ?>%</strong>
                                <small>Current table utilization</small>
                            </div>
                        </div>
                    </div>

                    <div class="brand-count-strip" aria-label="Brand metrics">
                        <button class="brand-count-card brand-count-card--red" type="button" data-section-target="branches">
                            <span class="brand-count-card__label">Branches</span>
                            <strong class="brand-count-card__value"><?= brand_e((string)$branchesCount) ?></strong>
                            <small>Total mapped branches</small>
                        </button>

                        <button class="brand-count-card brand-count-card--blue" type="button" data-section-target="staff">
                            <span class="brand-count-card__label">Staff</span>
                            <strong class="brand-count-card__value"><?= brand_e((string)$staffCount) ?></strong>
                            <small>All branch users</small>
                        </button>

                        <button class="brand-count-card brand-count-card--green" type="button" data-section-target="menu">
                            <span class="brand-count-card__label">Menu Items</span>
                            <strong class="brand-count-card__value"><?= brand_e((string)$menuItemsCount) ?></strong>
                            <small>Items under control</small>
                        </button>

                        <button class="brand-count-card brand-count-card--violet" type="button" data-section-target="tables">
                            <span class="brand-count-card__label">Tables</span>
                            <strong class="brand-count-card__value"><?= brand_e((string)$totalTables) ?></strong>
                            <small>Dining inventory</small>
                        </button>

                        <button class="brand-count-card brand-count-card--gold" type="button" data-section-target="requests">
                            <span class="brand-count-card__label">Requests</span>
                            <strong class="brand-count-card__value"><?= brand_e((string)$pendingRequests) ?></strong>
                            <small>Action-needed requests</small>
                        </button>

                        <button class="brand-count-card brand-count-card--dark" type="button" data-section-target="analytics">
                            <span class="brand-count-card__label">Avg Order Value</span>
                            <strong class="brand-count-card__value"><?= brand_e(brand_money($avgOrderValue, $currency)) ?></strong>
                            <small>Brand average order ticket</small>
                        </button>
                    </div>

                    <section class="brand-section is-visible" data-brand-section="overview">
                        <div class="brand-grid brand-grid--overview">
                            <article class="app-card brand-panel-card">
                                <div class="app-card-head">
                                    <div class="brand-panel-head">
                                        <div>
                                            <span class="app-eyebrow">Realtime business graph</span>
                                            <h3 class="app-title">Revenue and order analytics</h3>
                                            <p class="app-subtitle">Switch graph modes and category revenue view from one place.</p>
                                        </div>

                                        <div class="brand-filter-stack">
                                            <div class="brand-filter-group">
                                                <button class="brand-filter-pill active" type="button" data-graph-filter="day">Day</button>
                                                <button class="brand-filter-pill" type="button" data-graph-filter="week">Week</button>
                                                <button class="brand-filter-pill" type="button" data-graph-filter="month">Month</button>
                                            </div>

                                            <div class="brand-filter-group">
                                                <button class="brand-filter-pill active" type="button" data-graph-mode="revenue">Revenue</button>
                                                <button class="brand-filter-pill" type="button" data-graph-mode="orders">Orders</button>
                                            </div>

                                            <div class="brand-select-wrap">
                                                <select id="brandCategoryGraphSelect" class="select-app brand-select-app">
                                                    <option value="all">All Categories</option>
                                                    <?php foreach ($menuCategories as $category): ?>
                                                        <?php
                                                        $categoryId   = (string)brand_field($category, ['id', 'category_id'], '');
                                                        $categoryName = (string)brand_field($category, ['name', 'category_name'], 'Category');
                                                        ?>
                                                        <option value="<?= brand_e($categoryId !== '' ? $categoryId : strtolower((string)preg_replace('/[^a-z0-9]+/i', '-', $categoryName))) ?>">
                                                            <?= brand_e($categoryName) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <i class="fa-solid fa-chevron-down"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="app-card-body">
                                    <div class="brand-chart-wrap">
                                        <canvas id="brandRevenueChart" class="brand-chart-canvas" width="960" height="300"></canvas>
                                    </div>
                                </div>
                            </article>

                            <article class="app-card brand-panel-card">
                                <div class="app-card-head">
                                    <span class="app-eyebrow">Top movers</span>
                                    <h3 class="app-title">Top selling items</h3>
                                    <p class="app-subtitle">Best-performing menu movement across the brand.</p>
                                </div>

                                <div class="app-card-body">
                                    <div class="brand-top-item-list">
                                        <?php if (!empty($topItems)): ?>
                                            <?php foreach ($topItems as $index => $item): ?>
                                                <div class="brand-top-item">
                                                    <div class="brand-top-item__left">
                                                        <div class="brand-top-item__rank"><?= brand_e((string)($index + 1)) ?></div>
                                                        <div>
                                                            <strong><?= brand_e((string)brand_field($item, ['name', 'item_name'], 'Item')) ?></strong>
                                                            <small>Qty <?= brand_e((string)brand_field($item, ['qty', 'quantity'], '0')) ?></small>
                                                        </div>
                                                    </div>
                                                    <strong><?= brand_e(brand_money((float)brand_field($item, ['amount', 'line_total'], 0), $currency)) ?></strong>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <div class="brand-empty-state">
                                                <i class="fa-solid fa-bowl-food"></i>
                                                <h4>No top item records</h4>
                                                <p>Performance highlights will appear here automatically.</p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </article>
                        </div>

                        <div class="brand-grid brand-grid--two">
                            <article class="app-card brand-panel-card">
                                <div class="app-card-head">
                                    <span class="app-eyebrow">Branch performance</span>
                                    <h3 class="app-title">Live branch cards</h3>
                                    <p class="app-subtitle">Quick visibility into each branch performance and status.</p>
                                </div>

                                <div class="app-card-body">
                                    <div class="brand-branch-card-grid">
                                        <?php if (!empty($branches)): ?>
                                            <?php foreach ($branches as $branchRow): ?>
                                                <?php
                                                $bName       = (string)brand_field($branchRow, ['name', 'branch_name'], 'Branch');
                                                $bCode       = (string)brand_field($branchRow, ['code', 'branch_code'], '-');
                                                $bCity       = (string)brand_field($branchRow, ['city', 'branch_city'], '-');
                                                $bStatus     = strtolower((string)brand_field($branchRow, ['status', 'branch_status'], 'active'));
                                                $bRevenue    = (float)brand_field($branchRow, ['today_revenue', 'revenue'], 0);
                                                $bOrders     = (int)brand_field($branchRow, ['today_orders', 'orders_count'], 0);
                                                $bTables     = (int)brand_field($branchRow, ['tables_count', 'table_count'], 0);
                                                $bManagers   = (int)brand_field($branchRow, ['manager_count'], 0);
                                                ?>
                                                <button class="brand-branch-mini-card" type="button" data-open-modal="branchModal">
                                                    <div class="brand-branch-mini-card__top">
                                                        <strong><?= brand_e($bName) ?></strong>
                                                        <span class="brand-badge <?= brand_e(brand_badge_class($bStatus)) ?>">
                                                            <?= brand_e(ucfirst($bStatus)) ?>
                                                        </span>
                                                    </div>
                                                    <p><?= brand_e($bCode) ?> · <?= brand_e($bCity) ?></p>
                                                    <div class="brand-branch-mini-card__stats">
                                                        <span><?= brand_e(brand_money($bRevenue, $currency)) ?></span>
                                                        <span><?= brand_e((string)$bOrders) ?> orders</span>
                                                        <span><?= brand_e((string)$bTables) ?> tables</span>
                                                        <span><?= brand_e((string)$bManagers) ?> managers</span>
                                                    </div>
                                                </button>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <div class="brand-empty-state">
                                                <i class="fa-solid fa-code-branch"></i>
                                                <h4>No branch records loaded</h4>
                                                <p>Brand branches will appear here when available.</p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </article>

                            <article class="app-card brand-panel-card">
                                <div class="app-card-head">
                                    <span class="app-eyebrow">Quick actions</span>
                                    <h3 class="app-title">Owner action center</h3>
                                    <p class="app-subtitle">Fast access to create, assign, update and control workflows.</p>
                                </div>

                                <div class="app-card-body">
                                    <div class="brand-quick-actions-grid">
                                        <button class="brand-quick-action" type="button" data-open-modal="branchModal">
                                            <i class="fa-solid fa-code-branch"></i>
                                            <span>Add branch</span>
                                        </button>
                                        <button class="brand-quick-action" type="button" data-open-modal="staffModal">
                                            <i class="fa-solid fa-user-plus"></i>
                                            <span>Add user</span>
                                        </button>
                                        <button class="brand-quick-action" type="button" data-open-modal="managerModal">
                                            <i class="fa-solid fa-user-tie"></i>
                                            <span>Add manager</span>
                                        </button>
                                        <button class="brand-quick-action" type="button" data-open-modal="menuModal">
                                            <i class="fa-solid fa-bowl-food"></i>
                                            <span>Add menu item</span>
                                        </button>
                                        <button class="brand-quick-action" type="button" data-open-modal="tableModal">
                                            <i class="fa-solid fa-table-cells-large"></i>
                                            <span>Add table</span>
                                        </button>
                                        <button class="brand-quick-action" type="button" data-open-modal="brandProfileModal">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                            <span>Edit brand</span>
                                        </button>
                                    </div>
                                </div>
                            </article>
                        </div>

                        <article class="app-card brand-panel-card">
                            <div class="app-card-head">
                                <div class="brand-panel-head">
                                    <div>
                                        <span class="app-eyebrow">Priority desk</span>
                                        <h3 class="app-title">Alerts & requests</h3>
                                        <p class="app-subtitle">Central operational attention panel for the owner.</p>
                                    </div>

                                    <div class="brand-filter-group">
                                        <?php foreach ($requestTabs as $key => $label): ?>
                                            <button class="brand-filter-pill <?= $key === 'all' ? 'active' : '' ?>" type="button" data-request-filter="<?= brand_e($key) ?>">
                                                <?= brand_e($label) ?>
                                            </button>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="app-card-body">
                                <div class="brand-request-list">
                                    <?php if (!empty($notificationItems)): ?>
                                        <?php foreach ($notificationItems as $item): ?>
                                            <?php
                                            $reqId    = (string)brand_field($item, ['id', 'request_id'], '');
                                            $reqTitle = (string)brand_field($item, ['title', 'request_type', 'type'], 'Request');
                                            $reqTable = (string)brand_field($item, ['table_code', 'table_name'], '-');
                                            $reqState = strtolower((string)brand_field($item, ['status'], 'pending'));
                                            $reqMsg   = (string)brand_field($item, ['message', 'description', 'note'], '-');
                                            ?>
                                            <div class="brand-request-card" data-request-status="<?= brand_e($reqState) ?>">
                                                <div class="brand-request-card__top">
                                                    <strong><?= brand_e(ucfirst(str_replace('_', ' ', $reqTitle))) ?></strong>
                                                    <span class="brand-badge <?= brand_e(brand_badge_class($reqState)) ?>">
                                                        <?= brand_e(ucfirst($reqState)) ?>
                                                    </span>
                                                </div>
                                                <p><?= brand_e($reqMsg) ?></p>
                                                <div class="brand-request-card__meta">
                                                    <div class="brand-request-meta-box">
                                                        <span>Table</span>
                                                        <strong><?= brand_e($reqTable) ?></strong>
                                                    </div>
                                                    <div class="brand-request-meta-box">
                                                        <span>Reference</span>
                                                        <strong>#<?= brand_e($reqId !== '' ? $reqId : '---') ?></strong>
                                                    </div>
                                                    <div class="brand-request-meta-box">
                                                        <span>Status</span>
                                                        <strong><?= brand_e(ucfirst($reqState)) ?></strong>
                                                    </div>
                                                </div>
                                                <div class="brand-request-card__actions">
                                                    <button class="brand-btn-sm brand-btn-primary" type="button" data-open-modal="requestModal">Open</button>
                                                    <button class="brand-btn-sm brand-btn-outline" type="button" data-action="resolve-request" data-request-id="<?= brand_e($reqId) ?>">Resolve</button>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="brand-empty-state">
                                            <i class="fa-solid fa-bell"></i>
                                            <h4>No active alerts</h4>
                                            <p>Brand-level requests and alerts will appear here.</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    </section>

                    <section class="brand-section" data-brand-section="branches">
                        <article class="app-card brand-panel-card">
                            <div class="app-card-head">
                                <div class="brand-panel-head">
                                    <div>
                                        <span class="app-eyebrow">Branches</span>
                                        <h3 class="app-title">Branch management</h3>
                                        <p class="app-subtitle">Create, update, monitor and compare every branch under the brand.</p>
                                    </div>

                                    <button class="btn-app btn-primary-app" type="button" data-open-modal="branchModal">
                                        <i class="fa-solid fa-plus"></i>
                                        <span>Add branch</span>
                                    </button>
                                </div>
                            </div>

                            <div class="app-card-body">
                                <div class="brand-table-wrap">
                                    <table class="brand-data-table">
                                        <thead>
                                            <tr>
                                                <th>Branch</th>
                                                <th>Code</th>
                                                <th>City</th>
                                                <th>Status</th>
                                                <th>Revenue</th>
                                                <th>Orders</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (!empty($branches)): ?>
                                                <?php foreach ($branches as $row): ?>
                                                    <?php
                                                    $bId      = (string)brand_field($row, ['id', 'branch_id'], '');
                                                    $bName    = (string)brand_field($row, ['name', 'branch_name'], 'Branch');
                                                    $bCode    = (string)brand_field($row, ['code', 'branch_code'], '-');
                                                    $bCity    = (string)brand_field($row, ['city', 'branch_city'], '-');
                                                    $bStatus  = strtolower((string)brand_field($row, ['status', 'branch_status'], 'active'));
                                                    $bRevenue = (float)brand_field($row, ['today_revenue', 'revenue'], 0);
                                                    $bOrders  = (int)brand_field($row, ['today_orders', 'orders_count'], 0);
                                                    ?>
                                                    <tr data-branch-id="<?= brand_e($bId) ?>">
                                                        <td><?= brand_e($bName) ?></td>
                                                        <td><?= brand_e($bCode) ?></td>
                                                        <td><?= brand_e($bCity) ?></td>
                                                        <td><span class="brand-badge <?= brand_e(brand_badge_class($bStatus)) ?>"><?= brand_e(ucfirst($bStatus)) ?></span></td>
                                                        <td><?= brand_e(brand_money($bRevenue, $currency)) ?></td>
                                                        <td><?= brand_e((string)$bOrders) ?></td>
                                                        <td><button class="brand-table-action" type="button" data-open-modal="branchModal">Manage</button></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="7">
                                                        <div class="brand-empty-inline">
                                                            <i class="fa-solid fa-code-branch"></i>
                                                            <span>No branch records found.</span>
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

                    <section class="brand-section" data-brand-section="analytics">
                        <div class="brand-grid brand-grid--two">
                            <article class="app-card brand-panel-card">
                                <div class="app-card-head">
                                    <span class="app-eyebrow">Payments</span>
                                    <h3 class="app-title">Collections overview</h3>
                                    <p class="app-subtitle">Track revenue, realized payments, and pending collections.</p>
                                </div>

                                <div class="app-card-body">
                                    <div class="brand-analytics-metric-list">
                                        <div class="brand-analytics-metric">
                                            <span>Today Revenue</span>
                                            <strong><?= brand_e(brand_money($todayRevenue, $currency)) ?></strong>
                                        </div>
                                        <div class="brand-analytics-metric">
                                            <span>Today Payments</span>
                                            <strong><?= brand_e(brand_money($todayPayments, $currency)) ?></strong>
                                        </div>
                                        <div class="brand-analytics-metric">
                                            <span>Collection Pending</span>
                                            <strong><?= brand_e(brand_money($collectionPending, $currency)) ?></strong>
                                        </div>
                                        <div class="brand-analytics-metric">
                                            <span>Average Order Value</span>
                                            <strong><?= brand_e(brand_money($avgOrderValue, $currency)) ?></strong>
                                        </div>
                                    </div>
                                </div>
                            </article>

                            <article class="app-card brand-panel-card">
                                <div class="app-card-head">
                                    <span class="app-eyebrow">Category analytics</span>
                                    <h3 class="app-title">Category performance blocks</h3>
                                    <p class="app-subtitle">Revenue split by menu category.</p>
                                </div>

                                <div class="app-card-body">
                                    <div class="brand-category-performance-grid">
                                        <?php if (!empty($categoryRevenueChart)): ?>
                                            <?php foreach ($categoryRevenueChart as $row): ?>
                                                <?php
                                                $catName = (string)brand_field($row, ['category_name', 'name', 'label'], 'Category');
                                                $catVal  = (float)brand_field($row, ['value', 'revenue', 'amount'], 0);
                                                ?>
                                                <div class="brand-category-performance-card">
                                                    <span><?= brand_e($catName) ?></span>
                                                    <strong><?= brand_e(brand_money($catVal, $currency)) ?></strong>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <div class="brand-empty-state">
                                                <i class="fa-solid fa-chart-pie"></i>
                                                <h4>No category analytics</h4>
                                                <p>Category performance will appear here once data is available.</p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </article>
                        </div>
                    </section>

                    <section class="brand-section" data-brand-section="orders">
                        <article class="app-card brand-panel-card">
                            <div class="app-card-head">
                                <div class="brand-panel-head">
                                    <div>
                                        <span class="app-eyebrow">Orders</span>
                                        <h3 class="app-title">Brand live orders</h3>
                                        <p class="app-subtitle">Cross-branch visibility into all active orders.</p>
                                    </div>

                                    <div class="brand-filter-group">
                                        <?php foreach ($orderTabs as $key => $label): ?>
                                            <button class="brand-filter-pill <?= $key === 'all' ? 'active' : '' ?>" type="button" data-order-filter="<?= brand_e($key) ?>">
                                                <?= brand_e($label) ?>
                                            </button>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="app-card-body">
                                <div class="brand-table-wrap">
                                    <table class="brand-data-table">
                                        <thead>
                                            <tr>
                                                <th>Order</th>
                                                <th>Branch</th>
                                                <th>Table</th>
                                                <th>Status</th>
                                                <th>Items</th>
                                                <th>Amount</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (!empty($liveOrders)): ?>
                                                <?php foreach ($liveOrders as $order): ?>
                                                    <?php
                                                    $orderId   = (string)brand_field($order, ['order_id', 'id'], '');
                                                    $orderNo   = (string)brand_field($order, ['order_number', 'code'], 'ORD');
                                                    $branchNm  = (string)brand_field($order, ['branch_name'], 'Branch');
                                                    $tableCode = (string)brand_field($order, ['table_code', 'table_name'], 'Table');
                                                    $status    = strtolower((string)brand_field($order, ['status'], 'new'));
                                                    $itemsCnt  = (int)brand_field($order, ['items_count'], 0);
                                                    $amount    = (float)brand_field($order, ['grand_total', 'total_amount'], 0);
                                                    ?>
                                                    <tr data-order-status="<?= brand_e($status) ?>" data-order-id="<?= brand_e($orderId) ?>">
                                                        <td>#<?= brand_e($orderNo) ?></td>
                                                        <td><?= brand_e($branchNm) ?></td>
                                                        <td><?= brand_e($tableCode) ?></td>
                                                        <td><span class="brand-badge <?= brand_e(brand_badge_class($status)) ?>"><?= brand_e(ucfirst($status)) ?></span></td>
                                                        <td><?= brand_e((string)$itemsCnt) ?></td>
                                                        <td><?= brand_e(brand_money($amount, $currency)) ?></td>
                                                        <td><button class="brand-table-action" type="button" data-open-modal="orderModal">Manage</button></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="7">
                                                        <div class="brand-empty-inline">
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

                    <section class="brand-section" data-brand-section="bills">
                        <article class="app-card brand-panel-card">
                            <div class="app-card-head">
                                <span class="app-eyebrow">Bills</span>
                                <h3 class="app-title">Open bills & collection control</h3>
                                <p class="app-subtitle">Track generated, unpaid and partially paid bills brand-wide.</p>
                            </div>

                            <div class="app-card-body">
                                <div class="brand-table-wrap">
                                    <table class="brand-data-table">
                                        <thead>
                                            <tr>
                                                <th>Bill</th>
                                                <th>Order</th>
                                                <th>Table</th>
                                                <th>Status</th>
                                                <th>Payment</th>
                                                <th>Total</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (!empty($openBills)): ?>
                                                <?php foreach ($openBills as $bill): ?>
                                                    <?php
                                                    $billId   = (string)brand_field($bill, ['bill_id', 'id'], '');
                                                    $billNo   = (string)brand_field($bill, ['bill_number'], 'BILL');
                                                    $orderNo  = (string)brand_field($bill, ['order_code', 'order_id'], '-');
                                                    $tableCd  = (string)brand_field($bill, ['table_code'], '-');
                                                    $bStatus  = strtolower((string)brand_field($bill, ['bill_status', 'status'], 'generated'));
                                                    $pStatus  = strtolower((string)brand_field($bill, ['payment_status'], 'unpaid'));
                                                    $bTotal   = (float)brand_field($bill, ['grand_total', 'total_amount', 'payable_amount'], 0);
                                                    ?>
                                                    <tr data-bill-id="<?= brand_e($billId) ?>">
                                                        <td>#<?= brand_e($billNo) ?></td>
                                                        <td><?= brand_e($orderNo) ?></td>
                                                        <td><?= brand_e($tableCd) ?></td>
                                                        <td><span class="brand-badge <?= brand_e(brand_badge_class($bStatus)) ?>"><?= brand_e(ucfirst($bStatus)) ?></span></td>
                                                        <td><span class="brand-badge <?= brand_e(brand_badge_class($pStatus)) ?>"><?= brand_e(ucfirst($pStatus)) ?></span></td>
                                                        <td><?= brand_e(brand_money($bTotal, $currency)) ?></td>
                                                        <td><button class="brand-table-action" type="button" data-open-modal="billModal">Open</button></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="7">
                                                        <div class="brand-empty-inline">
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

                    <section class="brand-section" data-brand-section="staff">
                        <div class="brand-grid brand-grid--three">
                            <article class="app-card brand-panel-card">
                                <div class="app-card-head">
                                    <span class="app-eyebrow">Managers</span>
                                    <h3 class="app-title">Manager network</h3>
                                    <p class="app-subtitle">Branch managers across the brand.</p>
                                </div>

                                <div class="app-card-body">
                                    <div class="brand-card-list">
                                        <?php if (!empty($managers)): ?>
                                            <?php foreach ($managers as $row): ?>
                                                <?php
                                                $name = (string)brand_field($row, ['full_name', 'name'], 'Manager');
                                                $mail = (string)brand_field($row, ['email'], '-');
                                                $role = (string)brand_field($row, ['role_at_branch', 'designation'], 'manager');
                                                ?>
                                                <div class="brand-info-card">
                                                    <div class="brand-info-card__top">
                                                        <strong><?= brand_e($name) ?></strong>
                                                        <span class="brand-badge is-success"><?= brand_e(ucfirst($role)) ?></span>
                                                    </div>
                                                    <p><?= brand_e($mail) ?></p>
                                                    <button class="brand-btn-sm brand-btn-primary" type="button" data-open-modal="managerModal">Edit</button>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <div class="brand-empty-state">
                                                <i class="fa-solid fa-user-tie"></i>
                                                <h4>No manager records</h4>
                                                <p>Managers will appear here once loaded.</p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </article>

                            <article class="app-card brand-panel-card">
                                <div class="app-card-head">
                                    <span class="app-eyebrow">Waiters</span>
                                    <h3 class="app-title">Waiter network</h3>
                                    <p class="app-subtitle">Service team visibility brand-wide.</p>
                                </div>

                                <div class="app-card-body">
                                    <div class="brand-card-list">
                                        <?php if (!empty($waiters)): ?>
                                            <?php foreach ($waiters as $row): ?>
                                                <?php
                                                $name = (string)brand_field($row, ['waiter_name', 'full_name', 'name'], 'Waiter');
                                                $code = (string)brand_field($row, ['employee_code', 'code'], '-');
                                                $status = strtolower((string)brand_field($row, ['status'], 'active'));
                                                ?>
                                                <div class="brand-info-card">
                                                    <div class="brand-info-card__top">
                                                        <strong><?= brand_e($name) ?></strong>
                                                        <span class="brand-badge <?= brand_e(brand_badge_class($status)) ?>"><?= brand_e(ucfirst($status)) ?></span>
                                                    </div>
                                                    <p>Code: <?= brand_e($code) ?></p>
                                                    <button class="brand-btn-sm brand-btn-primary" type="button" data-open-modal="staffModal">Edit</button>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <div class="brand-empty-state">
                                                <i class="fa-solid fa-bell-concierge"></i>
                                                <h4>No waiter records</h4>
                                                <p>Waiters will appear here once loaded.</p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </article>

                            <article class="app-card brand-panel-card">
                                <div class="app-card-head">
                                    <span class="app-eyebrow">Kitchen Team</span>
                                    <h3 class="app-title">Kitchen network</h3>
                                    <p class="app-subtitle">Kitchen staff across all branches.</p>
                                </div>

                                <div class="app-card-body">
                                    <div class="brand-card-list">
                                        <?php if (!empty($kitchenStaff)): ?>
                                            <?php foreach ($kitchenStaff as $row): ?>
                                                <?php
                                                $name = (string)brand_field($row, ['full_name', 'name'], 'Kitchen Staff');
                                                $role = (string)brand_field($row, ['role_at_branch', 'designation'], 'kitchen');
                                                ?>
                                                <div class="brand-info-card">
                                                    <div class="brand-info-card__top">
                                                        <strong><?= brand_e($name) ?></strong>
                                                        <span class="brand-badge is-success"><?= brand_e(ucfirst($role)) ?></span>
                                                    </div>
                                                    <p>Production team member</p>
                                                    <button class="brand-btn-sm brand-btn-primary" type="button" data-open-modal="staffModal">Edit</button>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <div class="brand-empty-state">
                                                <i class="fa-solid fa-fire-burner"></i>
                                                <h4>No kitchen records</h4>
                                                <p>Kitchen staff will appear here once loaded.</p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </article>
                        </div>
                    </section>

                    <section class="brand-section" data-brand-section="menu">
                        <article class="app-card brand-panel-card">
                            <div class="app-card-head">
                                <div class="brand-panel-head">
                                    <div>
                                        <span class="app-eyebrow">Menu</span>
                                        <h3 class="app-title">Menu management</h3>
                                        <p class="app-subtitle">Categories, pricing, availability, media and stock management.</p>
                                    </div>

                                    <button class="btn-app btn-primary-app" type="button" data-open-modal="menuModal">
                                        <i class="fa-solid fa-plus"></i>
                                        <span>Add item</span>
                                    </button>
                                </div>
                            </div>

                            <div class="app-card-body">
                                <div class="brand-table-wrap">
                                    <table class="brand-data-table">
                                        <thead>
                                            <tr>
                                                <th>Item</th>
                                                <th>Category</th>
                                                <th>Type</th>
                                                <th>Price</th>
                                                <th>Status</th>
                                                <th>Stock</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (!empty($menuItems)): ?>
                                                <?php foreach ($menuItems as $item): ?>
                                                    <?php
                                                    $itemId   = (string)brand_field($item, ['id', 'menu_id'], '');
                                                    $itemName = (string)brand_field($item, ['name', 'item_name'], 'Menu Item');
                                                    $catName  = (string)brand_field($item, ['category_name'], 'General');
                                                    $itemType = (string)brand_field($item, ['item_type', 'food_type'], 'food');
                                                    $price    = (float)brand_field($item, ['selling_price', 'price', 'base_price'], 0);
                                                    $itemStat = ((string)brand_field($item, ['is_available', 'is_active'], '1') === '1') ? 'active' : 'inactive';
                                                    $stock    = (string)brand_field($item, ['stock_status'], 'in_stock');
                                                    ?>
                                                    <tr data-menu-id="<?= brand_e($itemId) ?>">
                                                        <td><?= brand_e($itemName) ?></td>
                                                        <td><?= brand_e($catName) ?></td>
                                                        <td><?= brand_e(ucfirst($itemType)) ?></td>
                                                        <td><?= brand_e(brand_money($price, $currency)) ?></td>
                                                        <td><span class="brand-badge <?= brand_e(brand_badge_class($itemStat)) ?>"><?= brand_e(ucfirst($itemStat)) ?></span></td>
                                                        <td><span class="brand-badge <?= brand_e(brand_badge_class($stock)) ?>"><?= brand_e(ucfirst(str_replace('_', ' ', $stock))) ?></span></td>
                                                        <td><button class="brand-table-action" type="button" data-open-modal="menuModal">Manage</button></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="7">
                                                        <div class="brand-empty-inline">
                                                            <i class="fa-solid fa-bowl-food"></i>
                                                            <span>No menu items loaded.</span>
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

                    <section class="brand-section" data-brand-section="tables">
                        <article class="app-card brand-panel-card">
                            <div class="app-card-head">
                                <div class="brand-panel-head">
                                    <div>
                                        <span class="app-eyebrow">Tables</span>
                                        <h3 class="app-title">Dining inventory</h3>
                                        <p class="app-subtitle">Brand-level visibility for branch table setup and state.</p>
                                    </div>

                                    <button class="btn-app btn-primary-app" type="button" data-open-modal="tableModal">
                                        <i class="fa-solid fa-plus"></i>
                                        <span>Add table</span>
                                    </button>
                                </div>
                            </div>

                            <div class="app-card-body">
                                <div class="brand-table-card-grid">
                                    <?php if (!empty($tables)): ?>
                                        <?php foreach ($tables as $table): ?>
                                            <?php
                                            $tableCode   = (string)brand_field($table, ['table_code', 'table_name'], 'Table');
                                            $tableStatus = strtolower((string)brand_field($table, ['status', 'occupancy_status'], 'available'));
                                            $tableSeats  = (string)brand_field($table, ['capacity'], '0');
                                            $tableZone   = (string)brand_field($table, ['zone', 'area_name', 'section_name'], '-');
                                            ?>
                                            <div class="brand-info-card">
                                                <div class="brand-info-card__top">
                                                    <strong><?= brand_e($tableCode) ?></strong>
                                                    <span class="brand-badge <?= brand_e(brand_badge_class($tableStatus)) ?>">
                                                        <?= brand_e(ucfirst($tableStatus)) ?>
                                                    </span>
                                                </div>
                                                <p>Capacity: <?= brand_e($tableSeats) ?></p>
                                                <p>Zone: <?= brand_e($tableZone) ?></p>
                                                <button class="brand-btn-sm brand-btn-primary" type="button" data-open-modal="tableModal">Manage table</button>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="brand-empty-state">
                                            <i class="fa-solid fa-table-cells-large"></i>
                                            <h4>No tables loaded</h4>
                                            <p>Brand table setup will appear here.</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    </section>

                    <section class="brand-section" data-brand-section="requests">
                        <article class="app-card brand-panel-card">
                            <div class="app-card-head">
                                <span class="app-eyebrow">Requests</span>
                                <h3 class="app-title">Service request queue</h3>
                                <p class="app-subtitle">Cross-branch request flow for owner-level intervention.</p>
                            </div>

                            <div class="app-card-body">
                                <div class="brand-request-list">
                                    <?php if (!empty($serviceRequests)): ?>
                                        <?php foreach ($serviceRequests as $request): ?>
                                            <?php
                                            $reqId    = (string)brand_field($request, ['id', 'request_id'], '');
                                            $reqTitle = (string)brand_field($request, ['title', 'request_type'], 'Request');
                                            $reqTable = (string)brand_field($request, ['table_code'], '-');
                                            $reqState = strtolower((string)brand_field($request, ['status'], 'pending'));
                                            $reqMsg   = (string)brand_field($request, ['message'], '-');
                                            ?>
                                            <div class="brand-request-card" data-request-status="<?= brand_e($reqState) ?>">
                                                <div class="brand-request-card__top">
                                                    <strong><?= brand_e(ucfirst(str_replace('_', ' ', $reqTitle))) ?></strong>
                                                    <span class="brand-badge <?= brand_e(brand_badge_class($reqState)) ?>">
                                                        <?= brand_e(ucfirst($reqState)) ?>
                                                    </span>
                                                </div>
                                                <p><?= brand_e($reqMsg) ?></p>
                                                <div class="brand-request-card__meta">
                                                    <div class="brand-request-meta-box">
                                                        <span>Table</span>
                                                        <strong><?= brand_e($reqTable) ?></strong>
                                                    </div>
                                                    <div class="brand-request-meta-box">
                                                        <span>Request</span>
                                                        <strong>#<?= brand_e($reqId !== '' ? $reqId : '---') ?></strong>
                                                    </div>
                                                    <div class="brand-request-meta-box">
                                                        <span>Time</span>
                                                        <strong><?= brand_e((string)brand_field($request, ['created_at_label', 'elapsed'], 'Now')) ?></strong>
                                                    </div>
                                                </div>
                                                <div class="brand-request-card__actions">
                                                    <button class="brand-btn-sm brand-btn-primary" type="button" data-open-modal="requestModal">Open</button>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="brand-empty-state">
                                            <i class="fa-solid fa-bell-concierge"></i>
                                            <h4>No service requests</h4>
                                            <p>New requests will appear here when branches raise them.</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    </section>

                    <section class="brand-section" data-brand-section="activity">
                        <article class="app-card brand-panel-card">
                            <div class="app-card-head">
                                <span class="app-eyebrow">Activity</span>
                                <h3 class="app-title">Brand activity feed</h3>
                                <p class="app-subtitle">Complete brand operational timeline across modules.</p>
                            </div>

                            <div class="app-card-body">
                                <div class="brand-activity-list">
                                    <?php if (!empty($recentActivity)): ?>
                                        <?php foreach ($recentActivity as $activity): ?>
                                            <div class="brand-activity-item">
                                                <div class="brand-activity-item__dot"></div>
                                                <div>
                                                    <strong><?= brand_e((string)brand_field($activity, ['title', 'action'], 'Activity')) ?></strong>
                                                    <p><?= brand_e((string)brand_field($activity, ['description', 'note', 'message'], '-')) ?></p>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="brand-empty-state">
                                            <i class="fa-solid fa-clock-rotate-left"></i>
                                            <h4>No activity records</h4>
                                            <p>System events and brand actions will appear here.</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    </section>

                    <section class="brand-section" data-brand-section="settings">
                        <div class="brand-grid brand-grid--two">
                            <article class="app-card brand-panel-card">
                                <div class="app-card-head">
                                    <span class="app-eyebrow">Brand profile</span>
                                    <h3 class="app-title">Identity & owner settings</h3>
                                    <p class="app-subtitle">Central brand identity and contact control.</p>
                                </div>

                                <div class="app-card-body">
                                    <div class="brand-settings-list">
                                        <div class="brand-settings-row">
                                            <span>Brand Name</span>
                                            <strong><?= brand_e($brandName) ?></strong>
                                        </div>
                                        <div class="brand-settings-row">
                                            <span>Legal Name</span>
                                            <strong><?= brand_e($legalName !== '' ? $legalName : '-') ?></strong>
                                        </div>
                                        <div class="brand-settings-row">
                                            <span>Email</span>
                                            <strong><?= brand_e($mailId !== '' ? $mailId : '-') ?></strong>
                                        </div>
                                        <div class="brand-settings-row">
                                            <span>Phone</span>
                                            <strong><?= brand_e($mobile !== '' ? $mobile : '-') ?></strong>
                                        </div>
                                        <div class="brand-settings-row">
                                            <span>Currency</span>
                                            <strong><?= brand_e($currency) ?></strong>
                                        </div>
                                        <div class="brand-settings-row">
                                            <span>Timezone</span>
                                            <strong><?= brand_e($timezone) ?></strong>
                                        </div>
                                    </div>
                                </div>
                            </article>

                            <article class="app-card brand-panel-card">
                                <div class="app-card-head">
                                    <span class="app-eyebrow">Platform controls</span>
                                    <h3 class="app-title">Enterprise controls</h3>
                                    <p class="app-subtitle">Feature toggles and high-level controls for brand ownership.</p>
                                </div>

                                <div class="app-card-body">
                                    <div class="brand-control-switch-list">
                                        <label class="brand-control-switch">
                                            <span>Realtime refresh</span>
                                            <input type="checkbox" checked id="brandRealtimeToggle">
                                            <span class="brand-control-switch__slider"></span>
                                        </label>

                                        <label class="brand-control-switch">
                                            <span>Sound alerts</span>
                                            <input type="checkbox" checked id="brandSoundToggle">
                                            <span class="brand-control-switch__slider"></span>
                                        </label>

                                        <label class="brand-control-switch">
                                            <span>Auto graph animate</span>
                                            <input type="checkbox" checked id="brandGraphAnimateToggle">
                                            <span class="brand-control-switch__slider"></span>
                                        </label>
                                    </div>
                                </div>
                            </article>
                        </div>
                    </section>

                </div>
            </section>

            <footer class="brand-page-footer">
                <div class="app-container">
                    <div class="brand-page-footer__inner">
                        <div class="brand-page-footer__left">
                            <span class="brand-page-footer__eyebrow">Brand ownership console</span>
                            <h3><?= brand_e($brandName) ?></h3>
                            <p>
                                Centralized premium control for branches, analytics, revenue, live operations,
                                staff network, tables, menu, alerts, and enterprise brand settings.
                            </p>
                        </div>

                        <div class="brand-page-footer__right">
                            <div class="brand-footer-card">
                                <span>Plan</span>
                                <strong><?= brand_e(ucfirst($subscriptionPlan)) ?></strong>
                            </div>
                            <div class="brand-footer-card">
                                <span>Status</span>
                                <strong><?= brand_e(ucfirst($brandStatus)) ?></strong>
                            </div>
                            <div class="brand-footer-card">
                                <span>Email</span>
                                <strong><?= brand_e($mailId !== '' ? $mailId : '-') ?></strong>
                            </div>
                        </div>
                    </div>
                </div>
            </footer>
        </main>
    </div>

    <div class="brand-modal-backdrop" id="brandModalBackdrop"></div>

    <section class="brand-modal" id="brandProfileModal" aria-hidden="true">
        <div class="brand-modal__dialog brand-modal__dialog--lg">
            <div class="brand-modal__head">
                <div>
                    <span class="app-eyebrow">Brand profile</span>
                    <h3 class="app-title">Edit brand identity</h3>
                </div>
                <button type="button" class="brand-modal__close" data-close-modal="brandProfileModal"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="brand-modal__body">
                <form class="brand-form-grid" id="brandProfileForm">
                    <div class="brand-form-field">
                        <label class="form-label-app" for="brandNameInput">Brand Name</label>
                        <input class="input-app" id="brandNameInput" name="brand_name" type="text" value="<?= brand_e($brandName) ?>">
                    </div>
                    <div class="brand-form-field">
                        <label class="form-label-app" for="legalNameInput">Legal Name</label>
                        <input class="input-app" id="legalNameInput" name="legal_name" type="text" value="<?= brand_e($legalName) ?>">
                    </div>
                    <div class="brand-form-field">
                        <label class="form-label-app" for="brandEmailInput">Email</label>
                        <input class="input-app" id="brandEmailInput" name="mail_id" type="email" value="<?= brand_e($mailId) ?>">
                    </div>
                    <div class="brand-form-field">
                        <label class="form-label-app" for="brandPhoneInput">Phone</label>
                        <input class="input-app" id="brandPhoneInput" name="mobile" type="text" value="<?= brand_e($mobile) ?>">
                    </div>
                    <div class="brand-form-field">
                        <label class="form-label-app" for="brandCurrencyInput">Currency</label>
                        <input class="input-app" id="brandCurrencyInput" name="currency" type="text" value="<?= brand_e($currency) ?>">
                    </div>
                    <div class="brand-form-field">
                        <label class="form-label-app" for="brandTimezoneInput">Timezone</label>
                        <input class="input-app" id="brandTimezoneInput" name="timezone" type="text" value="<?= brand_e($timezone) ?>">
                    </div>
                    <div class="brand-form-field brand-form-field--full">
                        <label class="form-label-app" for="brandLogoInput">Logo URL</label>
                        <input class="input-app" id="brandLogoInput" name="logo" type="text" value="<?= brand_e((string)($ctx['brand_logo'] ?? '')) ?>">
                    </div>
                    <div class="brand-form-field brand-form-field--full">
                        <label class="form-label-app" for="brandFaviconInput">Favicon URL</label>
                        <input class="input-app" id="brandFaviconInput" name="favicon" type="text" value="<?= brand_e((string)($ctx['brand_favicon'] ?? '')) ?>">
                    </div>
                </form>
            </div>
            <div class="brand-modal__foot">
                <button class="btn-app btn-outline-app" type="button" data-close-modal="brandProfileModal">Cancel</button>
                <button class="btn-app btn-primary-app" type="button" data-save-form="brandProfileForm">Save Brand</button>
            </div>
        </div>
    </section>

    <section class="brand-modal" id="ownerProfileModal" aria-hidden="true">
        <div class="brand-modal__dialog">
            <div class="brand-modal__head">
                <div>
                    <span class="app-eyebrow">Owner profile</span>
                    <h3 class="app-title"><?= brand_e($ownerName) ?></h3>
                </div>
                <button type="button" class="brand-modal__close" data-close-modal="ownerProfileModal"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="brand-modal__body">
                <div class="brand-profile-card">
                    <div class="brand-profile-card__avatar"><?= brand_e($ownerInitials) ?></div>
                    <div class="brand-profile-card__meta">
                        <div><span>Name</span><strong><?= brand_e($ownerName) ?></strong></div>
                        <div><span>Email</span><strong><?= brand_e($ownerEmail !== '' ? $ownerEmail : '-') ?></strong></div>
                        <div><span>Phone</span><strong><?= brand_e($ownerPhone !== '' ? $ownerPhone : '-') ?></strong></div>
                        <div><span>Role</span><strong>Brand Owner</strong></div>
                    </div>
                </div>
            </div>
            <div class="brand-modal__foot">
                <button class="btn-app btn-primary-app" type="button" data-close-modal="ownerProfileModal">Close</button>
            </div>
        </div>
    </section>

    <section class="brand-modal" id="branchModal" aria-hidden="true">
        <div class="brand-modal__dialog brand-modal__dialog--lg">
            <div class="brand-modal__head">
                <div>
                    <span class="app-eyebrow">Branch management</span>
                    <h3 class="app-title">Create / Update Branch</h3>
                </div>
                <button type="button" class="brand-modal__close" data-close-modal="branchModal"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="brand-modal__body">
                <form class="brand-form-grid" id="branchForm">
                    <div class="brand-form-field">
                        <label class="form-label-app">Branch Name</label>
                        <input class="input-app" name="name" type="text" placeholder="Main Branch">
                    </div>
                    <div class="brand-form-field">
                        <label class="form-label-app">Code</label>
                        <input class="input-app" name="code" type="text" placeholder="BR-001">
                    </div>
                    <div class="brand-form-field">
                        <label class="form-label-app">Phone</label>
                        <input class="input-app" name="phone" type="text" placeholder="9876543210">
                    </div>
                    <div class="brand-form-field">
                        <label class="form-label-app">Email</label>
                        <input class="input-app" name="email" type="email" placeholder="branch@example.com">
                    </div>
                    <div class="brand-form-field">
                        <label class="form-label-app">City</label>
                        <input class="input-app" name="city" type="text" placeholder="Hyderabad">
                    </div>
                    <div class="brand-form-field">
                        <label class="form-label-app">Status</label>
                        <select class="select-app" name="status">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="blocked">Blocked</option>
                        </select>
                    </div>
                    <div class="brand-form-field brand-form-field--full">
                        <label class="form-label-app">Address</label>
                        <textarea class="textarea-app" name="address" placeholder="Branch address"></textarea>
                    </div>
                </form>
            </div>
            <div class="brand-modal__foot">
                <button class="btn-app btn-outline-app" type="button" data-close-modal="branchModal">Cancel</button>
                <button class="btn-app btn-primary-app" type="button" data-save-form="branchForm">Save Branch</button>
            </div>
        </div>
    </section>

    <section class="brand-modal" id="staffModal" aria-hidden="true">
        <div class="brand-modal__dialog brand-modal__dialog--lg">
            <div class="brand-modal__head">
                <div>
                    <span class="app-eyebrow">Staff management</span>
                    <h3 class="app-title">Create / Update Staff</h3>
                </div>
                <button type="button" class="brand-modal__close" data-close-modal="staffModal"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="brand-modal__body">
                <form class="brand-form-grid" id="staffForm">
                    <div class="brand-form-field">
                        <label class="form-label-app">Full Name</label>
                        <input class="input-app" name="full_name" type="text" placeholder="Full name">
                    </div>
                    <div class="brand-form-field">
                        <label class="form-label-app">Email</label>
                        <input class="input-app" name="email" type="email" placeholder="staff@example.com">
                    </div>
                    <div class="brand-form-field">
                        <label class="form-label-app">Phone</label>
                        <input class="input-app" name="phone" type="text" placeholder="Phone number">
                    </div>
                    <div class="brand-form-field">
                        <label class="form-label-app">Employee Code</label>
                        <input class="input-app" name="employee_code" type="text" placeholder="EMP-001">
                    </div>
                    <div class="brand-form-field">
                        <label class="form-label-app">Role</label>
                        <select class="select-app" name="role_at_branch">
                            <option value="manager">Manager</option>
                            <option value="waiter">Waiter</option>
                            <option value="kitchen">Kitchen</option>
                            <option value="cashier">Cashier</option>
                            <option value="staff">Staff</option>
                        </select>
                    </div>
                    <div class="brand-form-field">
                        <label class="form-label-app">Status</label>
                        <select class="select-app" name="is_active">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                    <div class="brand-form-field">
                        <label class="form-label-app">Shift Start</label>
                        <input class="input-app" name="shift_start_time" type="time">
                    </div>
                    <div class="brand-form-field">
                        <label class="form-label-app">Shift End</label>
                        <input class="input-app" name="shift_end_time" type="time">
                    </div>
                    <div class="brand-form-field brand-form-field--full">
                        <label class="form-label-app">Assigned Tables (comma separated)</label>
                        <input class="input-app" name="assigned_table_codes" type="text" placeholder="T01, T02, T03">
                    </div>
                </form>
            </div>
            <div class="brand-modal__foot">
                <button class="btn-app btn-outline-app" type="button" data-close-modal="staffModal">Cancel</button>
                <button class="btn-app btn-primary-app" type="button" data-save-form="staffForm">Save Staff</button>
            </div>
        </div>
    </section>

    <section class="brand-modal" id="managerModal" aria-hidden="true">
        <div class="brand-modal__dialog">
            <div class="brand-modal__head">
                <div>
                    <span class="app-eyebrow">Manager assignment</span>
                    <h3 class="app-title">Assign Branch Manager</h3>
                </div>
                <button type="button" class="brand-modal__close" data-close-modal="managerModal"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="brand-modal__body">
                <form class="brand-form-grid" id="managerForm">
                    <div class="brand-form-field brand-form-field--full">
                        <label class="form-label-app">Select Staff</label>
                        <select class="select-app" name="user_id">
                            <option value="">Choose manager</option>
                            <?php foreach ($staff as $member): ?>
                                <?php
                                $memberId   = (string)brand_field($member, ['id', 'user_id'], '');
                                $memberName = (string)brand_field($member, ['full_name', 'name'], 'Staff');
                                ?>
                                <option value="<?= brand_e($memberId) ?>"><?= brand_e($memberName) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="brand-form-field brand-form-field--full">
                        <label class="form-label-app">Branch</label>
                        <select class="select-app" name="branch_id">
                            <option value="">Choose branch</option>
                            <?php foreach ($branches as $row): ?>
                                <?php
                                $bId   = (string)brand_field($row, ['id', 'branch_id'], '');
                                $bName = (string)brand_field($row, ['name', 'branch_name'], 'Branch');
                                ?>
                                <option value="<?= brand_e($bId) ?>"><?= brand_e($bName) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>
            </div>
            <div class="brand-modal__foot">
                <button class="btn-app btn-outline-app" type="button" data-close-modal="managerModal">Cancel</button>
                <button class="btn-app btn-primary-app" type="button" data-save-form="managerForm">Save Assignment</button>
            </div>
        </div>
    </section>

    <section class="brand-modal" id="menuModal" aria-hidden="true">
        <div class="brand-modal__dialog brand-modal__dialog--lg">
            <div class="brand-modal__head">
                <div>
                    <span class="app-eyebrow">Menu management</span>
                    <h3 class="app-title">Create / Update Menu Item</h3>
                </div>
                <button type="button" class="brand-modal__close" data-close-modal="menuModal"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="brand-modal__body">
                <form class="brand-form-grid" id="menuForm">
                    <div class="brand-form-field">
                        <label class="form-label-app">Item Name</label>
                        <input class="input-app" name="name" type="text" placeholder="Menu item name">
                    </div>
                    <div class="brand-form-field">
                        <label class="form-label-app">SKU</label>
                        <input class="input-app" name="sku" type="text" placeholder="SKU-001">
                    </div>
                    <div class="brand-form-field">
                        <label class="form-label-app">Category</label>
                        <input class="input-app" name="category_name" type="text" placeholder="Main Course">
                    </div>
                    <div class="brand-form-field">
                        <label class="form-label-app">Type</label>
                        <select class="select-app" name="item_type">
                            <option value="food">Food</option>
                            <option value="drink">Drink</option>
                            <option value="dessert">Dessert</option>
                            <option value="beverage">Beverage</option>
                            <option value="addon">Addon</option>
                        </select>
                    </div>
                    <div class="brand-form-field">
                        <label class="form-label-app">Base Price</label>
                        <input class="input-app" name="base_price" type="number" step="0.01" placeholder="0.00">
                    </div>
                    <div class="brand-form-field">
                        <label class="form-label-app">Selling Price</label>
                        <input class="input-app" name="selling_price" type="number" step="0.01" placeholder="0.00">
                    </div>
                    <div class="brand-form-field">
                        <label class="form-label-app">Tax Rate</label>
                        <input class="input-app" name="tax_rate" type="number" step="0.01" placeholder="5">
                    </div>
                    <div class="brand-form-field">
                        <label class="form-label-app">Prep Time</label>
                        <input class="input-app" name="preparation_time_mins" type="number" placeholder="20">
                    </div>
                    <div class="brand-form-field brand-form-field--full">
                        <label class="form-label-app">Description</label>
                        <textarea class="textarea-app" name="description" placeholder="Item description"></textarea>
                    </div>
                    <div class="brand-form-field brand-form-field--full">
                        <label class="form-label-app">Image URL</label>
                        <input class="input-app" name="image_url" type="text" placeholder="https://...">
                    </div>
                </form>
            </div>
            <div class="brand-modal__foot">
                <button class="btn-app btn-outline-app" type="button" data-close-modal="menuModal">Cancel</button>
                <button class="btn-app btn-primary-app" type="button" data-save-form="menuForm">Save Item</button>
            </div>
        </div>
    </section>

    <section class="brand-modal" id="tableModal" aria-hidden="true">
        <div class="brand-modal__dialog">
            <div class="brand-modal__head">
                <div>
                    <span class="app-eyebrow">Table management</span>
                    <h3 class="app-title">Create / Update Table</h3>
                </div>
                <button type="button" class="brand-modal__close" data-close-modal="tableModal"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="brand-modal__body">
                <form class="brand-form-grid" id="tableForm">
                    <div class="brand-form-field">
                        <label class="form-label-app">Table Code</label>
                        <input class="input-app" name="table_code" type="text" placeholder="T01">
                    </div>
                    <div class="brand-form-field">
                        <label class="form-label-app">Capacity</label>
                        <input class="input-app" name="capacity" type="number" placeholder="4">
                    </div>
                    <div class="brand-form-field">
                        <label class="form-label-app">Zone</label>
                        <input class="input-app" name="zone" type="text" placeholder="Indoor">
                    </div>
                    <div class="brand-form-field">
                        <label class="form-label-app">Status</label>
                        <select class="select-app" name="status">
                            <option value="available">Available</option>
                            <option value="occupied">Occupied</option>
                            <option value="reserved">Reserved</option>
                            <option value="payment">Payment</option>
                            <option value="blocked">Blocked</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="brand-modal__foot">
                <button class="btn-app btn-outline-app" type="button" data-close-modal="tableModal">Cancel</button>
                <button class="btn-app btn-primary-app" type="button" data-save-form="tableForm">Save Table</button>
            </div>
        </div>
    </section>

    <section class="brand-modal" id="orderModal" aria-hidden="true">
        <div class="brand-modal__dialog brand-modal__dialog--xl">
            <div class="brand-modal__head">
                <div>
                    <span class="app-eyebrow">Order detail</span>
                    <h3 class="app-title">Live order management</h3>
                </div>
                <button type="button" class="brand-modal__close" data-close-modal="orderModal"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="brand-modal__body" id="brandOrderModalBody">
                <div class="brand-empty-inline">
                    <i class="fa-solid fa-receipt"></i>
                    <span>Select an order to load detail.</span>
                </div>
            </div>
            <div class="brand-modal__foot">
                <button class="btn-app btn-outline-app" type="button" data-close-modal="orderModal">Close</button>
            </div>
        </div>
    </section>

    <section class="brand-modal" id="billModal" aria-hidden="true">
        <div class="brand-modal__dialog brand-modal__dialog--lg">
            <div class="brand-modal__head">
                <div>
                    <span class="app-eyebrow">Bill detail</span>
                    <h3 class="app-title">Billing insight</h3>
                </div>
                <button type="button" class="brand-modal__close" data-close-modal="billModal"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="brand-modal__body" id="brandBillModalBody">
                <div class="brand-empty-inline">
                    <i class="fa-solid fa-file-invoice-dollar"></i>
                    <span>Select a bill to load detail.</span>
                </div>
            </div>
            <div class="brand-modal__foot">
                <button class="btn-app btn-outline-app" type="button" data-close-modal="billModal">Close</button>
            </div>
        </div>
    </section>

    <section class="brand-modal" id="requestModal" aria-hidden="true">
        <div class="brand-modal__dialog">
            <div class="brand-modal__head">
                <div>
                    <span class="app-eyebrow">Request detail</span>
                    <h3 class="app-title">Request workflow</h3>
                </div>
                <button type="button" class="brand-modal__close" data-close-modal="requestModal"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="brand-modal__body" id="brandRequestModalBody">
                <div class="brand-empty-inline">
                    <i class="fa-solid fa-bell-concierge"></i>
                    <span>Select a request to load detail.</span>
                </div>
            </div>
            <div class="brand-modal__foot">
                <button class="btn-app btn-outline-app" type="button" data-close-modal="requestModal">Close</button>
            </div>
        </div>
    </section>

    <section class="brand-modal" id="notificationsModal" aria-hidden="true">
        <div class="brand-modal__dialog brand-modal__dialog--lg">
            <div class="brand-modal__head">
                <div>
                    <span class="app-eyebrow">Notifications</span>
                    <h3 class="app-title">Brand alert center</h3>
                </div>
                <button type="button" class="brand-modal__close" data-close-modal="notificationsModal"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="brand-modal__body">
                <div class="brand-notification-list">
                    <?php if (!empty($notificationItems)): ?>
                        <?php foreach ($notificationItems as $item): ?>
                            <?php
                            $title = (string)brand_field($item, ['title', 'request_type', 'type'], 'Notification');
                            $msg   = (string)brand_field($item, ['message', 'description', 'note'], '-');
                            $stat  = strtolower((string)brand_field($item, ['status'], 'pending'));
                            $time  = (string)brand_field($item, ['created_at_label', 'elapsed'], 'Now');
                            ?>
                            <div class="brand-notification-card">
                                <div class="brand-notification-card__top">
                                    <strong><?= brand_e(ucfirst(str_replace('_', ' ', $title))) ?></strong>
                                    <span class="brand-badge <?= brand_e(brand_badge_class($stat)) ?>"><?= brand_e(ucfirst($stat)) ?></span>
                                </div>
                                <p><?= brand_e($msg) ?></p>
                                <small><?= brand_e($time) ?></small>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="brand-empty-state">
                            <i class="fa-solid fa-bell"></i>
                            <h4>No notifications</h4>
                            <p>New alerts will appear here.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="brand-modal__foot">
                <button class="btn-app btn-primary-app" type="button" data-close-modal="notificationsModal">Close</button>
            </div>
        </div>
    </section>

    <script>
        window.BRAND_DASHBOARD = <?= json_encode($brandPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    </script>
    <script src="<?= brand_e(rs_base_url('RestaurantAssets/js/brand.js')) ?>"></script>
</body>
</html>