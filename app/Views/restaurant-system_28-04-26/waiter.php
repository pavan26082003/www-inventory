<?php

declare(strict_types=1);

$brandId   = (string)($brandId ?? '00000000-0000-0000-0000-000000000001');
$branchId  = (string)($branchId ?? '00000000-0000-0000-0000-000000000101');
$userId    = (string)($userId ?? '00000000-0000-0000-0000-000000001001');

$context         = is_array($context ?? null) ? $context : [];
$permissions     = is_array($permissions ?? null) ? $permissions : [];
$tables          = is_array($tables ?? null) ? $tables : [];
$serviceRequests = is_array($serviceRequests ?? null) ? $serviceRequests : [];
$pickupOrders    = is_array($pickupOrders ?? null) ? $pickupOrders : [];
$summary         = is_array($summary ?? null) ? $summary : [];
$quickActions    = is_array($quickActions ?? null) ? $quickActions : [];
$shiftMetrics    = is_array($shiftMetrics ?? null) ? $shiftMetrics : [];

/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
*/
if (!function_exists('waiter_resolve_asset_url')) {
    function waiter_resolve_asset_url(?string $path, string $fallback): string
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

        $scriptName = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
        $baseDir = rtrim(str_replace('/index.php', '', $scriptName), '/');

        if ($baseDir === '') {
            $baseDir = '';
        }

        return $baseDir . ($path !== '' ? '/' . $path : '');
    }
}

if (!function_exists('waiter_e')) {
    function waiter_e($value): string
    {
        return rs_html_escape($value);
    }
}

if (!function_exists('waiter_money')) {
    // Remove union type hint for PHP 7.4 compatibility
    function waiter_money($amount): string
    {
        return '₹' . number_format((float)$amount, 0);
    }
}

if (!function_exists('waiter_can')) {
    function waiter_can(array $permissions, string $key, bool $default = false): bool
    {
        if (!array_key_exists($key, $permissions)) {
            return $default;
        }

        return (bool)$permissions[$key];
    }
}

if (!function_exists('waiter_time_ago')) {
    function waiter_time_ago(?string $datetime, string $fallback = 'Now'): string
    {
        $datetime = trim((string)$datetime);
        if ($datetime === '') {
            return $fallback;
        }

        $timestamp = strtotime($datetime);
        if ($timestamp === false) {
            return $fallback;
        }

        $diff = time() - $timestamp;

        if ($diff < 60) {
            return 'Just now';
        }

        if ($diff < 3600) {
            return floor($diff / 60) . ' min ago';
        }

        if ($diff < 86400) {
            return floor($diff / 3600) . ' hr ago';
        }

        return floor($diff / 86400) . ' day ago';
    }
}

if (!function_exists('waiter_format_shift')) {
    function waiter_format_shift(?string $start, ?string $end): string
    {
        $start = trim((string)$start);
        $end   = trim((string)$end);

        if ($start === '' || $end === '') {
            return 'Shift Not Set';
        }

        $startTs = strtotime($start);
        $endTs   = strtotime($end);

        if ($startTs === false || $endTs === false) {
            return 'Shift Not Set';
        }

        return date('g:i A', $startTs) . ' - ' . date('g:i A', $endTs);
    }
}

if (!function_exists('waiter_get_table_state_class')) {
    function waiter_get_table_state_class(string $status): string
    {
        // Replace match with switch for PHP 7.4 compatibility
        switch (strtolower(trim($status))) {
            case 'available':
                return 'available';
            case 'occupied':
                return 'occupied';
            case 'waiting':
                return 'waiting';
            case 'payment':
                return 'payment';
            default:
                return 'available';
        }
    }
}

/*
|--------------------------------------------------------------------------
| View-safe values
|--------------------------------------------------------------------------
*/
$brand = is_array($brand ?? null) ? $brand : array();
$brandFavicon = waiter_resolve_asset_url($brand['favicon'] ?? null, 'RestaurantAssets/images/default_favicon.svg');
$waiterName = (string)($waiterName ?? $context['full_name'] ?? 'Waiter');
$branchName = (string)($branchName ?? $context['branch_name'] ?? 'Branch');
$shiftName  = (string)($shiftName ?? waiter_format_shift($context['shift_start_time'] ?? null, $context['shift_end_time'] ?? null));
$currentTime = date('h:i A');

$summary = array_merge([
    'active_tables' => 0,
    'waiting_calls' => 0,
    'ready_pickups' => 0,
    'pending_bills' => 0,
], $summary);

$shiftMetrics = array_merge([
    'tables_handled'   => count($tables),
    'orders_closed'    => 0,
    'average_response' => '—',
    'pending_actions'  => 0,
], $shiftMetrics);

if ($quickActions === []) {
    $quickActions = [
        [
            'key' => 'take_order',
            'label' => 'Take Order',
            'icon' => 'fa-utensils',
            'class' => 'is-google',
            'enabled' => waiter_can($permissions, 'take_order', true),
        ],
        [
            'key' => 'generate_bill',
            'label' => 'Generate Bill',
            'icon' => 'fa-receipt',
            'class' => '',
            'enabled' => waiter_can($permissions, 'generate_bill', true),
        ],
        [
            'key' => 'collect_payment',
            'label' => 'Collect Payment',
            'icon' => 'fa-hand-holding-dollar',
            'class' => '',
            'enabled' => waiter_can($permissions, 'collect_payment', false),
        ],
        [
            'key' => 'manage_service_request',
            'label' => 'Call Support',
            'icon' => 'fa-bell-concierge',
            'class' => '',
            'enabled' => waiter_can($permissions, 'manage_service_request', true),
        ],
    ];
}

$pageTitle = 'Waiter Dashboard - ' . $branchName;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= waiter_e($pageTitle) ?></title>
    <link rel="icon" type="image/png" href="<?= $brandFavicon ?>">

    <link rel="stylesheet" href="<?= waiter_e(rs_base_url('RestaurantAssets/css/global.css')) ?>">
    <link rel="stylesheet" href="<?= waiter_e(rs_base_url('RestaurantAssets/css/waiter.css')) ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body
    class="theme-waiter"
    data-brand-id="<?= waiter_e($brandId) ?>"
    data-branch-id="<?= waiter_e($branchId) ?>"
    data-user-id="<?= waiter_e($userId) ?>">

    <header class="app-header waiter-header-premium">
        <div class="app-container">
            <div class="app-header-inner waiter-header-inner">
                <div class="app-brand">
                    <div class="app-brand-badge waiter-brand-badge">
                        <i class="fa-solid fa-bell-concierge"></i>
                    </div>
                    <div>
                        <h1 class="app-brand-title">Waiter Service Panel</h1>
                        <p class="app-brand-subtitle">
                            Smooth floor management, fast response, premium service flow
                        </p>
                    </div>
                </div>

                <div class="waiter-header-actions">
                    <div class="waiter-chip-glass">
                        <span class="waiter-chip-label">Branch</span>
                        <strong><?= waiter_e($branchName) ?></strong>
                    </div>

                    <div class="waiter-chip-glass">
                        <span class="waiter-chip-label">Shift</span>
                        <strong><?= waiter_e($shiftName) ?></strong>
                    </div>

                    <div class="waiter-profile-pill" id="waiterProfileBtn" style="cursor:pointer;">
                        <div class="waiter-avatar"><?= waiter_e(strtoupper(substr($waiterName, 0, 1))) ?></div>
                        <div>
                            <strong><?= waiter_e($waiterName) ?></strong>
                            <div class="text-muted-app"><?= waiter_e($currentTime) ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <main class="waiter-page section-gap">
        <div class="app-container">

            <section class="app-section">
                <div class="waiter-hero-card">
                    <div class="waiter-hero-content">
                        <div>
                            <span class="app-eyebrow">Live floor overview</span>
                            <h2 class="waiter-hero-title">Serve faster. Track every assigned table. Never miss a call.</h2>
                            <p class="waiter-hero-text">
                                A clean, high-clarity waiter dashboard with assigned table states, service requests,
                                kitchen pickups, and payment follow-ups.
                            </p>
                        </div>

                        <div class="waiter-hero-actions">
                            <button class="btn-app btn-primary-app" type="button" id="refreshWaiterDashboardBtn">
                                <i class="fa-solid fa-rotate"></i>
                                Refresh Floor
                            </button>
                            <button class="btn-app btn-outline-app" type="button">
                                <i class="fa-solid fa-volume-high"></i>
                                Alerts On
                            </button>
                        </div>
                    </div>

                    <div class="waiter-hero-stats">
                        <div class="waiter-stat-card premium-blue">
                            <div class="waiter-stat-icon">
                                <i class="fa-solid fa-table-cells-large"></i>
                            </div>
                            <div>
                                <div class="waiter-stat-value"><?= (int)$summary['active_tables'] ?></div>
                                <div class="waiter-stat-label">Active Tables</div>
                            </div>
                        </div>

                        <div class="waiter-stat-card premium-amber">
                            <div class="waiter-stat-icon">
                                <i class="fa-solid fa-hand"></i>
                            </div>
                            <div>
                                <div class="waiter-stat-value"><?= (int)$summary['waiting_calls'] ?></div>
                                <div class="waiter-stat-label">Service Calls</div>
                            </div>
                        </div>

                        <div class="waiter-stat-card premium-green">
                            <div class="waiter-stat-icon">
                                <i class="fa-solid fa-bell"></i>
                            </div>
                            <div>
                                <div class="waiter-stat-value"><?= (int)$summary['ready_pickups'] ?></div>
                                <div class="waiter-stat-label">Ready Pickups</div>
                            </div>
                        </div>

                        <div class="waiter-stat-card premium-red">
                            <div class="waiter-stat-icon">
                                <i class="fa-solid fa-file-invoice-dollar"></i>
                            </div>
                            <div>
                                <div class="waiter-stat-value"><?= (int)$summary['pending_bills'] ?></div>
                                <div class="waiter-stat-label">Pending Bills</div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="app-section waiter-main-grid">
                <div class="waiter-main-left">

                    <div class="app-card waiter-panel-card">
                        <div class="app-card-head waiter-panel-head">
                            <div>
                                <h3 class="app-title">Quick Actions</h3>
                                <p class="app-subtitle">Fast actions available for this waiter</p>
                            </div>
                        </div>
                        <div class="app-card-body">
                            <div class="waiter-actions-grid">
                                <?php foreach ($quickActions as $action): ?>
                                    <button
                                        class="waiter-action-btn <?= waiter_e((string)($action['class'] ?? '')) ?> <?= !((bool)($action['enabled'] ?? false)) ? 'is-disabled' : '' ?>"
                                        type="button"
                                        data-action="<?= waiter_e((string)($action['key'] ?? '')) ?>"
                                        <?= !empty($action['enabled']) ? '' : 'disabled' ?>>
                                        <span class="waiter-action-icon"><i class="fa-solid <?= waiter_e((string)($action['icon'] ?? 'fa-bolt')) ?>"></i></span>
                                        <span><?= waiter_e((string)($action['label'] ?? 'Action')) ?></span>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div class="app-card waiter-panel-card">
                        <div class="app-card-head waiter-panel-head waiter-panel-head-inline">
                            <div>
                                <h3 class="app-title">Live Tables</h3>
                                <p class="app-subtitle">Assigned tables only for focused service</p>
                            </div>

                            <div class="waiter-filter-bar">
                                <button class="waiter-filter-btn active" data-filter="all" type="button">All</button>
                                <button class="waiter-filter-btn" data-filter="available" type="button">Available</button>
                                <button class="waiter-filter-btn" data-filter="occupied" type="button">Occupied</button>
                                <button class="waiter-filter-btn" data-filter="waiting" type="button">Waiting</button>
                                <button class="waiter-filter-btn" data-filter="payment" type="button">Payment</button>
                            </div>
                        </div>

                        <div class="app-card-body">
                            <div class="waiter-tables-grid" id="waiterTablesGrid">
                                <?php if (!empty($tables)): ?>
                                    <?php foreach ($tables as $table): ?>
                                        <?php $stateClass = waiter_get_table_state_class((string)($table['status'] ?? 'available')); ?>
                                        <article
                                            class="waiter-table-card premium-table-card <?= waiter_e($stateClass) ?>"
                                            data-status="<?= waiter_e($stateClass) ?>"
                                            data-table-id="<?= waiter_e((string)($table['id'] ?? '')) ?>"
                                            data-table-code="<?= waiter_e((string)($table['code'] ?? '')) ?>">

                                            <div class="waiter-table-top">
                                                <div>
                                                    <div class="waiter-table-code"><?= waiter_e((string)($table['code'] ?? 'Table')) ?></div>
                                                    <div class="waiter-table-meta"><?= (int)($table['guests'] ?? 0) ?> Guests</div>
                                                </div>
                                                <span class="waiter-mini-badge"><?= waiter_e((string)($table['elapsed'] ?? 'Now')) ?></span>
                                            </div>

                                            <div class="waiter-table-middle">
                                                <div class="waiter-table-status"><?= waiter_e((string)($table['status_label'] ?? 'Available')) ?></div>
                                                <div class="waiter-table-amount">
                                                    <?= ((float)($table['amount'] ?? 0) > 0) ? waiter_e(waiter_money((float)($table['amount'] ?? 0))) : 'No active bill' ?>
                                                </div>
                                            </div>

                                            <div class="waiter-table-actions">
                                                <button
                                                    class="waiter-mini-btn js-open-table-modal"
                                                    type="button"
                                                    data-table-id="<?= waiter_e((string)($table['id'] ?? '')) ?>">
                                                    <i class="fa-solid fa-eye"></i>
                                                    Open
                                                </button>

                                                <button
                                                    class="waiter-mini-btn js-table-primary-action"
                                                    type="button"
                                                    data-table-id="<?= waiter_e((string)($table['id'] ?? '')) ?>"
                                                    data-order-id="<?= waiter_e((string)($table['current_order_id'] ?? '')) ?>"
                                                    data-request-id="<?= waiter_e((string)($table['request_id'] ?? '')) ?>"
                                                    data-status="<?= waiter_e((string)$stateClass) ?>">
                                                    <i class="fa-solid fa-bolt"></i>
                                                    Action
                                                </button>
                                            </div>
                                        </article>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="waiter-side-item">
                                        <div class="waiter-side-main">No tables assigned.</div>
                                        <div class="waiter-side-note">Manager can assign waiter tables from dashboard.</div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <aside class="waiter-main-right">

                    <div class="app-card waiter-panel-card">
                        <div class="app-card-head waiter-panel-head">
                            <div>
                                <h3 class="app-title">Service Requests</h3>
                                <p class="app-subtitle">Calls coming from assigned customer tables</p>
                            </div>
                        </div>
                        <div class="app-card-body waiter-stack-list">
                            <?php if (!empty($serviceRequests)): ?>
                                <?php foreach ($serviceRequests as $row): ?>
                                    <div class="waiter-side-item">
                                        <div class="waiter-side-top">
                                            <strong><?= waiter_e((string)($row['table'] ?? '')) ?></strong>
                                            <span class="waiter-side-time"><?= waiter_e((string)($row['time'] ?? 'Now')) ?></span>
                                        </div>
                                        <div class="waiter-side-main"><?= waiter_e((string)($row['type'] ?? 'Service Request')) ?></div>
                                        <?php if (!empty($row['message'])): ?>
                                            <div class="waiter-side-note"><?= waiter_e((string)$row['message']) ?></div>
                                        <?php endif; ?>
                                        <div class="waiter-side-bottom">
                                            <span class="waiter-priority <?= waiter_e((string)($row['priority'] ?? 'normal')) ?>">
                                                <?= waiter_e(ucfirst((string)($row['priority'] ?? 'normal'))) ?>
                                            </span>
                                            <button
                                                class="btn-app btn-outline-app btn-xs js-accept-request"
                                                type="button"
                                                data-request-id="<?= waiter_e((string)($row['id'] ?? '')) ?>"
                                                <?= waiter_can($permissions, 'manage_service_request', true) ? '' : 'disabled' ?>>
                                                Accept
                                            </button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="waiter-side-item">
                                    <div class="waiter-side-main">No open service requests.</div>
                                    <div class="waiter-side-note">Everything looks under control right now.</div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="app-card waiter-panel-card">
                        <div class="app-card-head waiter-panel-head">
                            <div>
                                <h3 class="app-title">Kitchen Pickups</h3>
                                <p class="app-subtitle">Orders ready to serve from kitchen pass</p>
                            </div>
                        </div>
                        <div class="app-card-body waiter-stack-list">
                            <?php if (!empty($pickupOrders)): ?>
                                <?php foreach ($pickupOrders as $row): ?>
                                    <div class="waiter-side-item pickup">
                                        <div class="waiter-side-top">
                                            <strong><?= waiter_e((string)($row['kot'] ?? '#ORDER')) ?></strong>
                                            <span class="waiter-side-time"><?= waiter_e((string)($row['time'] ?? 'Ready now')) ?></span>
                                        </div>
                                        <div class="waiter-side-main">
                                            Table <?= waiter_e((string)($row['table'] ?? '')) ?> · <?= (int)($row['items'] ?? 0) ?> items
                                        </div>
                                        <div class="waiter-side-note"><?= waiter_e((string)($row['chef_note'] ?? 'Ready to serve')) ?></div>
                                        <div class="waiter-side-bottom">
                                            <span class="waiter-ready-pill">
                                                <i class="fa-solid fa-check"></i>
                                                Ready
                                            </span>
                                            <button
                                                class="btn-app btn-primary-app btn-xs js-mark-served"
                                                type="button"
                                                data-order-id="<?= waiter_e((string)($row['id'] ?? $row['order_id'] ?? '')) ?>"
                                                <?= waiter_can($permissions, 'mark_served', true) ? '' : 'disabled' ?>>
                                                Mark Served
                                            </button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="waiter-side-item pickup">
                                    <div class="waiter-side-main">No ready pickups.</div>
                                    <div class="waiter-side-note">Kitchen-ready orders will appear here.</div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="app-card waiter-panel-card waiter-performance-card">
                        <div class="app-card-head waiter-panel-head">
                            <div>
                                <h3 class="app-title">Shift Snapshot</h3>
                                <p class="app-subtitle">Current shift metrics</p>
                            </div>
                        </div>
                        <div class="app-card-body">
                            <div class="waiter-metric-row">
                                <span>Tables handled</span>
                                <strong><?= (int)$shiftMetrics['tables_handled'] ?></strong>
                            </div>
                            <div class="waiter-metric-row">
                                <span>Orders closed</span>
                                <strong><?= (int)$shiftMetrics['orders_closed'] ?></strong>
                            </div>
                            <div class="waiter-metric-row">
                                <span>Average response</span>
                                <strong><?= waiter_e((string)$shiftMetrics['average_response']) ?></strong>
                            </div>
                            <div class="waiter-metric-row">
                                <span>Pending actions</span>
                                <strong><?= (int)$shiftMetrics['pending_actions'] ?></strong>
                            </div>
                        </div>
                    </div>

                </aside>
            </section>
        </div>
    </main>

    <div class="app-modal" id="userProfileModal">
        <div class="app-modal-overlay" data-close="modal"></div>

        <div class="app-modal-content premium-modal">
            <div class="app-modal-header">
                <h3>Waiter Profile</h3>
                <button class="modal-close" data-close="modal">&times;</button>
            </div>

            <div class="app-modal-body">
                <div class="waiter-profile-card">
                    <div class="waiter-avatar large"><?= waiter_e(strtoupper(substr($waiterName, 0, 1))) ?></div>

                    <div class="waiter-profile-details">
                        <h2><?= waiter_e($waiterName) ?></h2>
                        <p><?= waiter_e($branchName) ?></p>
                        <span class="shift-pill"><?= waiter_e($shiftName) ?></span>
                    </div>
                </div>

                <div class="waiter-profile-grid">
                    <div><strong>Email:</strong> <?= waiter_e((string)($context['email'] ?? '-')) ?></div>
                    <div><strong>Phone:</strong> <?= waiter_e((string)($context['phone'] ?? '-')) ?></div>
                    <div><strong>Employee Code:</strong> <?= waiter_e((string)($context['employee_code'] ?? '-')) ?></div>
                    <div><strong>Status:</strong> Active</div>
                </div>
            </div>
        </div>
    </div>

    <div class="app-modal" id="tableModal">
        <div class="app-modal-overlay" data-close="modal"></div>

        <div class="app-modal-content premium-modal-lg">
            <div class="app-modal-header">
                <h3 id="tableModalTitle">Table</h3>
                <button class="modal-close" data-close="modal">&times;</button>
            </div>

            <div class="app-modal-body" id="tableModalBody">
                Loading...
            </div>
        </div>
    </div>

    <script>
        window.WaiterPageData = {
            apiBase: <?= json_encode('/restaurant-system/waiter/api', JSON_UNESCAPED_SLASHES) ?>,
            brandId: <?= json_encode($brandId, JSON_UNESCAPED_SLASHES) ?>,
            branchId: <?= json_encode($branchId, JSON_UNESCAPED_SLASHES) ?>,
            userId: <?= json_encode($userId, JSON_UNESCAPED_SLASHES) ?>,
            waiterName: <?= json_encode($waiterName, JSON_UNESCAPED_SLASHES) ?>,
            branchName: <?= json_encode($branchName, JSON_UNESCAPED_SLASHES) ?>,
            shiftName: <?= json_encode($shiftName, JSON_UNESCAPED_SLASHES) ?>,
            permissions: <?= json_encode($permissions, JSON_UNESCAPED_SLASHES) ?>
        };
    </script>
    <script src="<?= waiter_e(rs_base_url('RestaurantAssets/js/waiter.js')) ?>"></script>
</body>

</html>
