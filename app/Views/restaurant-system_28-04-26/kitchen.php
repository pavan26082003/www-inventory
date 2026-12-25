<?php
declare(strict_types=1);

$brandId = (string)($brandId ?? '00000000-0000-0000-0000-000000000001');
$branchId = (string)($branchId ?? '00000000-0000-0000-0000-000000000101');
$userId = (string)($userId ?? '00000000-0000-0000-0000-000000001001');

$brand = is_array($brand ?? null) ? $brand : [];
$branch = is_array($branch ?? null) ? $branch : [];
$snapshot = is_array($snapshot ?? null) ? $snapshot : [];
$summary = is_array($summary ?? null) ? $summary : [];
$stations = is_array($stations ?? null) ? $stations : [];
$orders = is_array($orders ?? null) ? $orders : [];
$selectedOrder = is_array($selectedOrder ?? null) ? $selectedOrder : null;
$context = is_array($context ?? null) ? $context : [];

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

        $scriptName = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
        $baseDir = rtrim(str_replace('/index.php', '', $scriptName), '/');

        if ($baseDir === '') {
            $baseDir = '';
        }

        return $baseDir . ($path !== '' ? '/' . $path : '');
    }
}

if (!function_exists('kitchen_resolve_asset_url')) {
    function kitchen_resolve_asset_url(?string $path, string $fallback): string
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

if (!function_exists('kitchen_e')) {
    function kitchen_e($value): string
    {
        return rs_html_escape($value);
    }
}

if (!function_exists('kitchen_safe_status')) {
    function kitchen_safe_status(string $status): string
    {
        $allowed = array('new', 'accepted', 'preparing', 'ready', 'delayed');
        return in_array($status, $allowed, true) ? $status : 'new';
    }
}

if (!function_exists('kitchen_status_class')) {
    function kitchen_status_class(string $status): string
    {
        switch (kitchen_safe_status($status)) {
            case 'accepted':
                return 'kitchen-status-accepted';
            case 'preparing':
                return 'kitchen-status-preparing';
            case 'ready':
                return 'kitchen-status-ready';
            case 'delayed':
                return 'kitchen-status-delayed';
            case 'new':
            default:
                return 'kitchen-status-new';
        }
    }
}

if (!function_exists('kitchen_priority_class')) {
    function kitchen_priority_class(string $priority): string
    {
        $allowed = array('normal', 'high', 'urgent');
        return in_array($priority, $allowed, true) ? $priority : 'normal';
    }
}

if (!function_exists('kitchen_money')) {
    function kitchen_money($amount): string
    {
        return '₹' . number_format((float)$amount, 0);
    }
}

/*
|--------------------------------------------------------------------------
| View-safe values
|--------------------------------------------------------------------------
*/
$brandName = (string)($brand['name'] ?? 'Restaurant');
$brandFavicon = kitchen_resolve_asset_url($brand['favicon'] ?? null, 'RestaurantAssets/images/default_favicon.svg');

$ctx = array_merge(array(
    'kitchen_name' => 'Central Kitchen',
    'branch_name' => (string)($branch['name'] ?? 'Branch'),
    'shift_name' => 'Live Queue',
), $context);

$summary = array_merge(array(
    'new_orders' => 0,
    'accepted' => 0,
    'preparing' => 0,
    'ready_to_serve' => 0,
    'delayed' => 0,
), $summary);

$selectedOrder = is_array($selectedOrder) ? $selectedOrder : (!empty($orders) && is_array($orders[0]) ? $orders[0] : null);
$selectedOrderId = (string)($selectedOrder['order_id'] ?? '');
$selectedStatus = kitchen_safe_status((string)($selectedOrder['status'] ?? 'new'));

$pageTitle = 'Kitchen Dashboard - ' . (string)($ctx['branch_name'] ?? 'Branch');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= kitchen_e($pageTitle) ?></title>

    <link rel="icon" type="image/png" href="<?= $brandFavicon ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <link rel="stylesheet" href="<?= kitchen_e(rs_base_url('RestaurantAssets/css/global.css')) ?>">
    <link rel="stylesheet" href="<?= kitchen_e(rs_base_url('RestaurantAssets/css/kitchen.css')) ?>">
</head>
<body
    class="theme-kitchen"
    data-brand-id="<?= kitchen_e($brandId) ?>"
    data-branch-id="<?= kitchen_e($branchId) ?>"
    data-user-id="<?= kitchen_e($userId) ?>">

    <header class="app-header kitchen-premium-header">
        <div class="app-container">
            <div class="app-header-inner kitchen-header-inner">
                <div class="app-brand">
                    <div class="app-brand-badge kitchen-brand-badge" aria-hidden="true">
                        <i class="fa-solid fa-fire-burner"></i>
                    </div>
                    <div>
                        <h1 class="app-brand-title">Kitchen Command Center</h1>
                        <p class="app-brand-subtitle">High-speed KOT control, live prep visibility, waiter pickup sync</p>
                    </div>
                </div>

                <div class="kitchen-header-actions">
                    <div class="kitchen-glass-chip">
                        <span class="kitchen-chip-label">Kitchen</span>
                        <strong id="kitchenNameValue"><?= kitchen_e((string)($ctx['kitchen_name'] ?? 'Central Kitchen')) ?></strong>
                    </div>

                    <div class="kitchen-glass-chip">
                        <span class="kitchen-chip-label">Branch</span>
                        <strong id="kitchenBranchValue"><?= kitchen_e((string)($ctx['branch_name'] ?? 'Branch')) ?></strong>
                    </div>

                    <div class="kitchen-glass-chip">
                        <span class="kitchen-chip-label">Shift</span>
                        <strong id="kitchenShiftValue"><?= kitchen_e((string)($ctx['shift_name'] ?? 'Shift Not Set')) ?></strong>
                    </div>

                    <div class="kitchen-clock-pill" aria-live="polite">
                        <i class="fa-regular fa-clock" aria-hidden="true"></i>
                        <strong id="kitchenClockValue"><?= kitchen_e(date('h:i A')) ?></strong>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <main class="kitchen-page section-gap">
        <div class="app-container">

            <section class="app-section">
                <div class="kitchen-hero-shell">
                    <div class="kitchen-hero-left">
                        <span class="app-eyebrow kitchen-eyebrow">Live production flow</span>
                        <h2 class="kitchen-hero-title">Accept fast. Cook clearly. Ready on time. Notify waiter instantly.</h2>
                        <p class="kitchen-hero-text">
                            A real kitchen board for live order control, item notes, stage progression,
                            and waiter-ready handoff with zero confusion.
                        </p>

                        <div class="kitchen-hero-actions">
                            <button class="btn-app btn-primary-app" type="button" id="refreshKitchenDashboardBtn">
                                <i class="fa-solid fa-rotate" aria-hidden="true"></i>
                                <span>Refresh Queue</span>
                            </button>

                            <button
                                class="btn-app btn-outline-app kitchen-outline-light"
                                type="button"
                                id="kitchenSoundToggleBtn"
                                aria-pressed="true"
                                aria-label="Toggle sound alerts">
                                <i class="fa-solid fa-volume-high" aria-hidden="true"></i>
                                <span>Sound Alerts</span>
                            </button>
                        </div>
                    </div>

                    <div class="kitchen-hero-right">
                        <div class="kitchen-top-stats kitchen-top-stats-five" aria-label="Kitchen summary">
                            <div class="kitchen-top-stat blue">
                                <div class="kitchen-top-stat-icon" aria-hidden="true"><i class="fa-solid fa-bolt"></i></div>
                                <div>
                                    <div class="kitchen-top-stat-value" id="kitchenStatNew"><?= (int)($summary['new_orders'] ?? 0) ?></div>
                                    <div class="kitchen-top-stat-label">New</div>
                                </div>
                            </div>

                            <div class="kitchen-top-stat indigo">
                                <div class="kitchen-top-stat-icon" aria-hidden="true"><i class="fa-solid fa-clipboard-check"></i></div>
                                <div>
                                    <div class="kitchen-top-stat-value" id="kitchenStatAccepted"><?= (int)($summary['accepted'] ?? 0) ?></div>
                                    <div class="kitchen-top-stat-label">Accepted</div>
                                </div>
                            </div>

                            <div class="kitchen-top-stat cyan">
                                <div class="kitchen-top-stat-icon" aria-hidden="true"><i class="fa-solid fa-utensils"></i></div>
                                <div>
                                    <div class="kitchen-top-stat-value" id="kitchenStatPreparing"><?= (int)($summary['preparing'] ?? 0) ?></div>
                                    <div class="kitchen-top-stat-label">Preparing</div>
                                </div>
                            </div>

                            <div class="kitchen-top-stat green">
                                <div class="kitchen-top-stat-icon" aria-hidden="true"><i class="fa-solid fa-check"></i></div>
                                <div>
                                    <div class="kitchen-top-stat-value" id="kitchenStatReady"><?= (int)($summary['ready_to_serve'] ?? 0) ?></div>
                                    <div class="kitchen-top-stat-label">Ready</div>
                                </div>
                            </div>

                            <div class="kitchen-top-stat red">
                                <div class="kitchen-top-stat-icon" aria-hidden="true"><i class="fa-solid fa-triangle-exclamation"></i></div>
                                <div>
                                    <div class="kitchen-top-stat-value" id="kitchenStatDelayed"><?= (int)($summary['delayed'] ?? 0) ?></div>
                                    <div class="kitchen-top-stat-label">Delayed</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="app-section">
                <div class="app-card kitchen-station-panel">
                    <div class="app-card-head kitchen-panel-head">
                        <div>
                            <h3 class="app-title">Station Load Overview</h3>
                            <p class="app-subtitle">Instant visibility into active kitchen sections</p>
                        </div>
                    </div>

                    <div class="app-card-body">
                        <div class="kitchen-station-grid" id="kitchenStationGrid">
                            <?php if (!empty($stations)): ?>
                                <?php foreach ($stations as $station): ?>
                                    <?php
                                    $stationClass = (string)($station['class'] ?? 'low');
                                    $stationClass = in_array($stationClass, array('low', 'normal', 'busy', 'high'), true) ? $stationClass : 'low';
                                    ?>
                                    <div class="kitchen-station-card <?= kitchen_e($stationClass) ?>">
                                        <div class="kitchen-station-name"><?= kitchen_e((string)($station['name'] ?? 'Station')) ?></div>
                                        <div class="kitchen-station-count"><?= (int)($station['count'] ?? 0) ?></div>
                                        <div class="kitchen-station-load"><?= kitchen_e((string)($station['load'] ?? 'Low')) ?> Load</div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="kitchen-empty-inline" role="status">
                                    <div class="kitchen-empty-inline-title">No kitchen stations configured.</div>
                                    <div class="kitchen-empty-inline-text">Station load will appear here once stations are available.</div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </section>

            <section class="app-section">
                <div class="kitchen-workspace-shell">

                    <aside class="kitchen-queue-panel" aria-labelledby="kitchenQueueTitle">
                        <div class="kitchen-board-topbar">
                            <div>
                                <h3 class="app-title" id="kitchenQueueTitle">Live KOT Queue</h3>
                                <p class="app-subtitle">Priority-sorted kitchen orders</p>
                            </div>

                            <div class="kitchen-filter-row" role="toolbar" aria-label="Kitchen order filters">
                                <button class="kitchen-filter-btn active" data-filter="all" type="button" aria-pressed="true">All</button>
                                <button class="kitchen-filter-btn" data-filter="new" type="button" aria-pressed="false">New</button>
                                <button class="kitchen-filter-btn" data-filter="accepted" type="button" aria-pressed="false">Accepted</button>
                                <button class="kitchen-filter-btn" data-filter="preparing" type="button" aria-pressed="false">Preparing</button>
                                <button class="kitchen-filter-btn" data-filter="ready" type="button" aria-pressed="false">Ready</button>
                                <button class="kitchen-filter-btn" data-filter="delayed" type="button" aria-pressed="false">Delayed</button>
                            </div>
                        </div>

                        <div class="kitchen-live-queue" id="kitchenBoardGrid">
                            <?php if (!empty($orders)): ?>
                                <?php foreach ($orders as $order): ?>
                                    <?php
                                    $orderId = (string)($order['order_id'] ?? '');
                                    $status = kitchen_safe_status((string)($order['status'] ?? 'new'));
                                    $priority = kitchen_priority_class((string)($order['priority'] ?? 'normal'));
                                    $isSelected = $selectedOrderId !== '' && $selectedOrderId === $orderId;
                                    $items = is_array($order['items'] ?? null) ? $order['items'] : array();
                                    ?>
                                    <article
                                        class="kitchen-order-card premium-kitchen-card <?= kitchen_e(kitchen_status_class($status)) ?> <?= $isSelected ? 'is-selected' : '' ?>"
                                        data-status="<?= kitchen_e($status) ?>"
                                        data-order-id="<?= kitchen_e($orderId) ?>"
                                        aria-label="<?= kitchen_e((string)($order['kot'] ?? '#ORDER')) ?> for table <?= kitchen_e((string)($order['table'] ?? 'Table')) ?>">

                                        <div class="kitchen-priority-rail <?= kitchen_e($priority) ?>" aria-hidden="true"></div>

                                        <div class="card-head kitchen-order-head">
                                            <div class="kitchen-order-head-left">
                                                <div class="kitchen-kot"><?= kitchen_e((string)($order['kot'] ?? '#ORDER')) ?></div>
                                                <div class="kitchen-table-ref">Table <?= kitchen_e((string)($order['table'] ?? 'Table')) ?></div>
                                            </div>

                                            <div class="kitchen-order-head-right">
                                                <span class="kitchen-priority-pill <?= kitchen_e($priority) ?>">
                                                    <?= kitchen_e(ucfirst($priority)) ?>
                                                </span>
                                                <span class="kitchen-time-pill"><?= kitchen_e((string)($order['elapsed'] ?? 'Now')) ?></span>
                                            </div>
                                        </div>

                                        <div class="card-body kitchen-order-body">
                                            <div class="kitchen-order-meta">
                                                <span class="kitchen-stage-label"><?= kitchen_e((string)($order['status_label'] ?? 'New Order')) ?></span>
                                                <span class="kitchen-items-count"><?= (int)($order['items_count'] ?? 0) ?> items</span>
                                            </div>

                                            <div class="kitchen-items-list">
                                                <?php foreach ($items as $item): ?>
                                                    <div class="kitchen-item-row">
                                                        <div class="kitchen-item-main">
                                                            <span class="kitchen-item-qty"><?= (int)($item['qty'] ?? 0) ?>x</span>
                                                            <span class="kitchen-item-name"><?= kitchen_e((string)($item['name'] ?? 'Item')) ?></span>
                                                        </div>
                                                        <?php if (!empty($item['note'])): ?>
                                                            <div class="kitchen-item-note"><?= kitchen_e((string)$item['note']) ?></div>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>

                                            <div class="kitchen-order-mini-actions">
                                                <button
                                                    class="kitchen-ghost-mini-btn js-select-order"
                                                    type="button"
                                                    data-order-id="<?= kitchen_e($orderId) ?>"
                                                    aria-label="Open <?= kitchen_e((string)($order['kot'] ?? 'order')) ?>">
                                                    <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                                    <span>Open</span>
                                                </button>
                                            </div>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="kitchen-empty-inline" role="status">
                                    <div class="kitchen-empty-inline-title">No kitchen orders right now.</div>
                                    <div class="kitchen-empty-inline-text">New KOT items will appear here automatically.</div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </aside>

                    <section class="kitchen-detail-panel" id="kitchenDetailPanel" aria-live="polite">
                        <?php if (!empty($selectedOrder)): ?>
                            <div class="kitchen-detail-shell">
                                <div class="kitchen-detail-top">
                                    <div>
                                        <span class="app-eyebrow">Selected KOT</span>
                                        <h3 class="kitchen-detail-title">
                                            <?= kitchen_e((string)($selectedOrder['kot'] ?? '#ORDER')) ?>
                                            <span class="kitchen-detail-table">· Table <?= kitchen_e((string)($selectedOrder['table'] ?? 'Table')) ?></span>
                                        </h3>
                                    </div>

                                    <div class="kitchen-detail-status-wrap">
                                        <span class="kitchen-detail-status-pill <?= kitchen_e($selectedStatus) ?>">
                                            <?= kitchen_e((string)($selectedOrder['status_label'] ?? 'New Order')) ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="kitchen-detail-meta-grid">
                                    <div class="kitchen-detail-meta-card">
                                        <span>Items</span>
                                        <strong><?= (int)($selectedOrder['items_count'] ?? 0) ?></strong>
                                    </div>
                                    <div class="kitchen-detail-meta-card">
                                        <span>Priority</span>
                                        <strong><?= kitchen_e(ucfirst(kitchen_priority_class((string)($selectedOrder['priority'] ?? 'normal')))) ?></strong>
                                    </div>
                                    <div class="kitchen-detail-meta-card">
                                        <span>Elapsed</span>
                                        <strong><?= kitchen_e((string)($selectedOrder['elapsed'] ?? 'Now')) ?></strong>
                                    </div>
                                    <div class="kitchen-detail-meta-card">
                                        <span>Total</span>
                                        <strong><?= kitchen_e(kitchen_money((float)($selectedOrder['grand_total'] ?? 0))) ?></strong>
                                    </div>
                                </div>

                                <div class="kitchen-progress-strip">
                                    <div class="kitchen-progress-step <?= $selectedStatus === 'new' ? 'active' : (in_array($selectedStatus, array('accepted', 'preparing', 'ready', 'delayed'), true) ? 'done' : '') ?>">
                                        <span>Accept</span>
                                    </div>
                                    <div class="kitchen-progress-step <?= $selectedStatus === 'accepted' ? 'active' : (in_array($selectedStatus, array('preparing', 'ready', 'delayed'), true) ? 'done' : '') ?>">
                                        <span>Preparing</span>
                                    </div>
                                    <div class="kitchen-progress-step <?= in_array($selectedStatus, array('preparing', 'delayed'), true) ? 'active' : ($selectedStatus === 'ready' ? 'done' : '') ?>">
                                        <span>Ready</span>
                                    </div>
                                    <div class="kitchen-progress-step <?= !empty($selectedOrder['waiter_called']) ? 'done' : ($selectedStatus === 'ready' ? 'active' : '') ?>">
                                        <span>Call Waiter</span>
                                    </div>
                                </div>

                                <div class="kitchen-detail-items-panel">
                                    <div class="kitchen-detail-panel-head">
                                        <h4>Order Items</h4>
                                        <span><?= (int)($selectedOrder['items_count'] ?? 0) ?> items</span>
                                    </div>

                                    <div class="kitchen-detail-items-list">
                                        <?php foreach ((is_array($selectedOrder['items'] ?? null) ? $selectedOrder['items'] : array()) as $item): ?>
                                            <div class="kitchen-detail-item-card">
                                                <div class="kitchen-detail-item-main">
                                                    <div class="kitchen-detail-item-title-row">
                                                        <span class="kitchen-detail-item-qty"><?= (int)($item['qty'] ?? 0) ?>x</span>
                                                        <strong><?= kitchen_e((string)($item['name'] ?? 'Item')) ?></strong>
                                                    </div>
                                                    <div class="kitchen-detail-item-sub">
                                                        <?= kitchen_e((string)($item['station'] ?? 'Kitchen')) ?>
                                                        ·
                                                        <?= kitchen_e((string)($item['status'] ?? 'placed')) ?>
                                                    </div>
                                                </div>

                                                <?php if (!empty($item['note'])): ?>
                                                    <div class="kitchen-detail-item-note">
                                                        <i class="fa-solid fa-note-sticky" aria-hidden="true"></i>
                                                        <?= kitchen_e((string)$item['note']) ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>

                                <div class="kitchen-action-workbench" id="kitchenActionWorkbench">
                                    <?php if ($selectedStatus === 'new'): ?>
                                        <button class="kitchen-workbench-btn primary js-accept-order" type="button" data-order-id="<?= kitchen_e($selectedOrderId) ?>">
                                            <i class="fa-solid fa-clipboard-check" aria-hidden="true"></i>
                                            <span>Accept Order</span>
                                        </button>
                                    <?php elseif ($selectedStatus === 'accepted'): ?>
                                        <button class="kitchen-workbench-btn primary js-start-preparing" type="button" data-order-id="<?= kitchen_e($selectedOrderId) ?>">
                                            <i class="fa-solid fa-play" aria-hidden="true"></i>
                                            <span>Start Preparing</span>
                                        </button>
                                    <?php elseif ($selectedStatus === 'preparing' || $selectedStatus === 'delayed'): ?>
                                        <button class="kitchen-workbench-btn success js-mark-ready" type="button" data-order-id="<?= kitchen_e($selectedOrderId) ?>">
                                            <i class="fa-solid fa-check" aria-hidden="true"></i>
                                            <span>Mark Ready</span>
                                        </button>
                                    <?php elseif ($selectedStatus === 'ready'): ?>
                                        <button class="kitchen-workbench-btn info js-call-waiter" type="button" data-order-id="<?= kitchen_e($selectedOrderId) ?>">
                                            <i class="fa-solid fa-bell-concierge" aria-hidden="true"></i>
                                            <span>Call Waiter</span>
                                        </button>
                                    <?php endif; ?>

                                    <button class="kitchen-workbench-btn ghost js-view-order-modal" type="button" data-order-id="<?= kitchen_e($selectedOrderId) ?>">
                                        <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                        <span>Full Detail</span>
                                    </button>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="kitchen-empty-workspace">
                                <div class="kitchen-empty-icon" aria-hidden="true"><i class="fa-solid fa-fire-burner"></i></div>
                                <div>
                                    <h3>No active KOT selected</h3>
                                    <p>Select an order from the live queue to manage its status and notes.</p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </section>

                </div>
            </section>

        </div>
    </main>

    <div class="app-modal" id="kitchenOrderModal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="kitchenOrderModalTitle">
        <div class="app-modal-overlay" data-close="modal"></div>
        <div class="app-modal-content premium-modal-lg">
            <div class="app-modal-header">
                <h3 id="kitchenOrderModalTitle">KOT Detail</h3>
                <button class="modal-close" type="button" data-close="modal" aria-label="Close modal">&times;</button>
            </div>
            <div class="app-modal-body" id="kitchenOrderModalBody">Loading...</div>
        </div>
    </div>

    <script>
        window.KitchenPageData = {
            apiBase: <?= json_encode('/restaurant-system/kitchen/api', JSON_UNESCAPED_SLASHES) ?>,
            brandId: <?= json_encode($brandId, JSON_UNESCAPED_SLASHES) ?>,
            branchId: <?= json_encode($branchId, JSON_UNESCAPED_SLASHES) ?>,
            userId: <?= json_encode($userId, JSON_UNESCAPED_SLASHES) ?>,
            selectedOrderId: <?= json_encode($selectedOrderId, JSON_UNESCAPED_SLASHES) ?>
        };
    </script>
    <script src="<?= kitchen_e(rs_base_url('RestaurantAssets/js/kitchen.js')) ?>"></script>
</body>
</html>