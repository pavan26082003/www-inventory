<?php
$ccIsAdmin = !empty($ccIsAdmin);
$summary = isset($summary) && is_array($summary) ? $summary : array();
$snapshot = isset($snapshot) && is_array($snapshot) ? $snapshot : array();
$brands = isset($brands) && is_array($brands) ? $brands : array();
$planStats = isset($planStats) && is_array($planStats) ? $planStats : array();
$subStats = isset($snapshot['subscription_stats']) && is_array($snapshot['subscription_stats']) ? $snapshot['subscription_stats'] : array();
$subTotals = isset($subStats['totals']) && is_array($subStats['totals']) ? $subStats['totals'] : array();
$byModule = isset($subStats['by_module']) && is_array($subStats['by_module']) ? $subStats['by_module'] : array();
$byStatus = isset($subStats['by_status']) && is_array($subStats['by_status']) ? $subStats['by_status'] : array();
$topModules = isset($snapshot['top_modules']) && is_array($snapshot['top_modules']) ? $snapshot['top_modules'] : array();
$activity = isset($snapshot['recent_activity']) && is_array($snapshot['recent_activity']) ? $snapshot['recent_activity'] : array();
$requests = isset($snapshot['recent_requests']) && is_array($snapshot['recent_requests']) ? $snapshot['recent_requests'] : array();

$activeBrands = (int) ($summary['active_brands'] ?? 0);
if ($activeBrands === 0 && !empty($brands)) {
    foreach ($brands as $b) {
        if (strtolower((string) ($b['status'] ?? '')) === 'active') {
            $activeBrands++;
        }
    }
}

$plans = function_exists('control_center_subscription_plans') ? control_center_subscription_plans() : array();
$planRows = array();
foreach ($plans as $plan) {
    $code = strtolower((string) ($plan['code'] ?? ''));
    if ($code === '') {
        continue;
    }
    $planRows[] = array(
        'label' => (string) ($plan['label'] ?? $code),
        'total' => (int) ($planStats[$code] ?? 0),
    );
}
foreach ($planStats as $code => $total) {
    $found = false;
    foreach ($plans as $plan) {
        if (strtolower((string) ($plan['code'] ?? '')) === strtolower((string) $code)) {
            $found = true;
            break;
        }
    }
    if (!$found) {
        $planRows[] = array(
            'label' => function_exists('control_center_plan_label') ? control_center_plan_label($code) : (string) $code,
            'total' => (int) $total,
        );
    }
}

ob_start();
echo modal_anchor(
    get_uri('control-center/modal-form-brand'),
    "<i data-feather='plus' class='icon-14'></i> Create Brand",
    array('class' => 'cc-btn cc-btn-primary', 'title' => 'Add Brand', 'data-modal-lg' => '1')
);
echo modal_anchor(
    get_uri('control-center/modal-form-branch'),
    "<i data-feather='git-branch' class='icon-14'></i> Add Branch",
    array('class' => 'cc-btn', 'title' => 'Add Branch', 'data-post-brand_id' => '', 'data-modal-lg' => '1')
);
$ccActionsHtml = ob_get_clean();

ob_start();
$homeKpis = array(
    array('label' => 'Brands', 'value' => (int) ($summary['brands'] ?? count($brands)), 'icon' => 'briefcase', 'tone' => 'amber', 'meta' => $ccIsAdmin ? 'companies' : 'yours', 'href' => get_uri('control-center/brands')),
    array('label' => 'Branches', 'value' => (int) ($summary['branches'] ?? 0), 'icon' => 'git-branch', 'tone' => 'sky', 'meta' => 'locations', 'href' => get_uri('control-center/branches')),
    array('label' => 'Active brands', 'value' => $activeBrands, 'icon' => 'check-circle', 'tone' => 'emerald', 'meta' => 'live', 'href' => get_uri('control-center/brands') . '?status=active'),
);
if ($ccIsAdmin) {
    $homeKpis[] = array('label' => 'Applications', 'value' => (int) ($summary['applications'] ?? 0), 'icon' => 'grid', 'tone' => 'violet', 'meta' => 'catalogue', 'href' => get_uri('control-center/modules'));
    $homeKpis[] = array('label' => 'Access', 'value' => (int) ($summary['access_assignments'] ?? 0), 'icon' => 'key', 'tone' => 'sky', 'meta' => (int) ($snapshot['users_with_access'] ?? 0) . ' users', 'href' => get_uri('control-center/access'));
    $homeKpis[] = array('label' => 'Active plans', 'value' => (int) ($snapshot['subscriptions_active'] ?? ($subTotals['active'] ?? 0)), 'icon' => 'package', 'tone' => 'emerald', 'meta' => (int) ($subTotals['all'] ?? 0) . ' subscriptions', 'href' => get_uri('control-center/subscriptions') . '?status=active');
    $homeKpis[] = array('label' => 'Open requests', 'value' => (int) ($snapshot['requests_open'] ?? 0), 'icon' => 'inbox', 'tone' => 'amber', 'meta' => (int) ($snapshot['requests_total'] ?? 0) . ' total', 'href' => get_uri('control-center/activity'));
    $homeKpis[] = array('label' => 'Activity', 'value' => (int) ($snapshot['audit_total'] ?? 0), 'icon' => 'activity', 'tone' => 'violet', 'meta' => 'audit events', 'href' => get_uri('control-center/activity'));
}
?>
<div class="cc-kpi-strip cols-auto cc-bento cc-motion-step" data-step="1">
    <?php foreach ($homeKpis as $card) {
        $href = !empty($card['href']) ? $card['href'] : get_uri('control-center');
        $kpiVal = (int) $card['value'];
        ?>
        <a class="cc-kpi-card tone-<?php echo htmlspecialchars($card['tone'], ENT_QUOTES, 'UTF-8'); ?>" href="<?php echo htmlspecialchars($href, ENT_QUOTES, 'UTF-8'); ?>">
            <div class="cc-kpi-card-top">
                <span class="cc-kpi-icon"><i data-feather="<?php echo htmlspecialchars($card['icon'], ENT_QUOTES, 'UTF-8'); ?>"></i></span>
                <span class="cc-kpi-label"><?php echo htmlspecialchars($card['label'], ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="cc-kpi-value cc-count" data-cc-count="<?php echo $kpiVal; ?>">0</div>
            <div class="cc-kpi-meta"><?php echo htmlspecialchars((string) $card['meta'], ENT_QUOTES, 'UTF-8'); ?></div>
        </a>
    <?php } ?>
</div>

<?php if ($ccIsAdmin) {
    $statusLabels = array();
    $statusValues = array();
    foreach ($byStatus as $row) {
        $statusLabels[] = (string) ($row['status_key'] ?? '—');
        $statusValues[] = (int) ($row['total'] ?? 0);
    }
    $moduleLabels = array();
    $moduleActive = array();
    $moduleTotal = array();
    $moduleLimit = 0;
    foreach ($byModule as $row) {
        if ($moduleLimit >= 8) {
            break;
        }
        $moduleLabels[] = (string) ($row['module_code'] ?? '—');
        $moduleActive[] = (int) ($row['active_total'] ?? 0);
        $moduleTotal[] = (int) ($row['total'] ?? 0);
        $moduleLimit++;
    }
    $planLabels = array();
    $planValues = array();
    foreach ($planRows as $row) {
        if ((int) $row['total'] < 1) {
            continue;
        }
        $planLabels[] = (string) $row['label'];
        $planValues[] = (int) $row['total'];
    }
    // Prefer plan mix rows when module series is empty so the chart never blanks while tables have data.
    if (empty($moduleLabels) && !empty($planLabels)) {
        $moduleLabels = $planLabels;
        $moduleActive = $planValues;
        $moduleTotal = $planValues;
    }
    if (empty($statusLabels) && !empty($subTotals)) {
        foreach ($subTotals as $statusKey => $statusTotal) {
            if ($statusKey === 'all' || (int) $statusTotal < 1) {
                continue;
            }
            $statusLabels[] = (string) $statusKey;
            $statusValues[] = (int) $statusTotal;
        }
    }
    $ccChartPayload = array(
        'status' => array('labels' => $statusLabels, 'values' => $statusValues),
        'modules' => array('labels' => $moduleLabels, 'active' => $moduleActive, 'total' => $moduleTotal),
        'plans' => array('labels' => $planLabels, 'values' => $planValues),
    );
    $ctxBrands = (int) ($summary['brands'] ?? count($brands));
    $ctxBranches = (int) ($summary['branches'] ?? 0);
    $ctxActiveSubs = (int) ($snapshot['subscriptions_active'] ?? ($subTotals['active'] ?? 0));
    $ctxAllSubs = (int) ($subTotals['all'] ?? 0);
    $ctxAccess = (int) ($summary['access_assignments'] ?? 0);
    $ctxScore = (int) round(min(100, (
        ($ctxBrands > 0 ? ($activeBrands / max(1, $ctxBrands)) : 0) * 35
        + ($ctxAllSubs > 0 ? ($ctxActiveSubs / max(1, $ctxAllSubs)) : 0) * 40
        + min(1, $ctxAccess / max(1, $ctxBrands * 2)) * 25
    )));
    $barBrand = $ctxBrands > 0 ? (int) round(($activeBrands / max(1, $ctxBrands)) * 100) : 0;
    $barSub = $ctxAllSubs > 0 ? (int) round(($ctxActiveSubs / max(1, $ctxAllSubs)) * 100) : 0;
    $barAccess = (int) round(min(100, ($ctxAccess / max(1, $ctxBrands * 3)) * 100));
    $barReq = (int) round(min(100, ((int) ($snapshot['requests_open'] ?? 0) / max(1, (int) ($snapshot['requests_total'] ?? 1))) * 100));
    ?>
<nav class="cc-stepper cc-motion-step" data-step="2" aria-label="Control Center flow">
    <div class="cc-stepper-item is-done">
        <span class="cc-stepper-dot">1</span>
        <div class="cc-stepper-copy"><strong>Brands</strong><span><?php echo (int) $ctxBrands; ?> registered</span></div>
    </div>
    <div class="cc-stepper-item is-done">
        <span class="cc-stepper-dot">2</span>
        <div class="cc-stepper-copy"><strong>Branches</strong><span><?php echo (int) $ctxBranches; ?> locations</span></div>
    </div>
    <div class="cc-stepper-item <?php echo $ctxAccess > 0 ? 'is-done' : 'is-active'; ?>">
        <span class="cc-stepper-dot">3</span>
        <div class="cc-stepper-copy"><strong>Access</strong><span><?php echo (int) $ctxAccess; ?> grants</span></div>
    </div>
    <div class="cc-stepper-item <?php echo $ctxActiveSubs > 0 ? 'is-active' : ''; ?>">
        <span class="cc-stepper-dot">4</span>
        <div class="cc-stepper-copy"><strong>Live</strong><span><?php echo (int) $ctxActiveSubs; ?> active plans</span></div>
    </div>
</nav>
<div class="cc-context-meter cc-motion-step" data-step="3" data-cc-meter="<?php echo (int) $ctxScore; ?>">
    <div class="cc-context-ring" style="--cc-meter-pct: 0"><strong><span class="cc-count" data-cc-count="<?php echo (int) $ctxScore; ?>">0</span>%</strong></div>
    <div class="cc-context-head">
        <h3>Platform pulse</h3>
        <p><span class="cc-count" data-cc-count="<?php echo (int) $ctxActiveSubs; ?>">0</span> active of <?php echo (int) $ctxAllSubs; ?> subscriptions</p>
    </div>
    <div class="cc-context-bars">
        <div class="cc-context-row" data-tone="ok">
            <span class="cc-context-swatch"></span>
            <span>Active brands</span>
            <div class="cc-context-track"><div class="cc-context-fill" data-width="<?php echo (int) $barBrand; ?>"></div></div>
            <span class="cc-count" data-cc-count="<?php echo (int) $activeBrands; ?>">0</span>
        </div>
        <div class="cc-context-row" data-tone="teal">
            <span class="cc-context-swatch"></span>
            <span>Subscriptions</span>
            <div class="cc-context-track"><div class="cc-context-fill" data-width="<?php echo (int) $barSub; ?>"></div></div>
            <span class="cc-count" data-cc-count="<?php echo (int) $ctxActiveSubs; ?>">0</span>
        </div>
        <div class="cc-context-row" data-tone="violet">
            <span class="cc-context-swatch"></span>
            <span>Access</span>
            <div class="cc-context-track"><div class="cc-context-fill" data-width="<?php echo (int) $barAccess; ?>"></div></div>
            <span class="cc-count" data-cc-count="<?php echo (int) $ctxAccess; ?>">0</span>
        </div>
        <div class="cc-context-row" data-tone="amber">
            <span class="cc-context-swatch"></span>
            <span>Open requests</span>
            <div class="cc-context-track"><div class="cc-context-fill" data-width="<?php echo (int) $barReq; ?>"></div></div>
            <span class="cc-count" data-cc-count="<?php echo (int) ($snapshot['requests_open'] ?? 0); ?>">0</span>
        </div>
    </div>
    <div class="cc-context-foot">
        <span>Coverage</span>
        <span><?php echo (int) $ctxScore; ?>% healthy</span>
    </div>
</div>
<div class="cc-chart-stage cc-motion-step" data-step="4">
    <div class="cc-chart-panel">
        <div class="cc-panel-head">
            <div>
                <h2>Subscription mix</h2>
                <p class="cc-muted-note">Active vs total by plan</p>
            </div>
            <a class="cc-link" href="<?php echo get_uri('control-center/subscriptions'); ?>">Manage</a>
        </div>
        <?php if (empty($moduleLabels)) { ?>
            <div class="cc-chart-empty">No subscription series yet.</div>
        <?php } else { ?>
            <div class="cc-chart-body">
                <div class="cc-chart-canvas-wrap">
                    <canvas id="ccChartModules" aria-label="Subscriptions by application"></canvas>
                </div>
            </div>
        <?php } ?>
    </div>
    <div class="cc-chart-panel">
        <div class="cc-panel-head">
            <div>
                <h2>Status distribution</h2>
                <p class="cc-muted-note">Live subscription health</p>
            </div>
        </div>
        <?php if (empty($statusLabels)) { ?>
            <div class="cc-chart-empty">No status data yet.</div>
        <?php } else { ?>
            <div class="cc-chart-body is-donut">
                <div class="cc-chart-canvas-wrap">
                    <canvas id="ccChartStatus" aria-label="Subscription status chart"></canvas>
                </div>
            </div>
        <?php } ?>
    </div>
</div>
<script type="application/json" id="ccOverviewChartData"><?php echo json_encode($ccChartPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?></script>
<script>
(function () {
    function cssVar(name, fallback) {
        var v = getComputedStyle(document.documentElement).getPropertyValue(name).trim();
        return v || fallback;
    }
    var chartRegistry = [];
    function destroyCharts() {
        chartRegistry.forEach(function (c) {
            try { c.destroy(); } catch (e) {}
        });
        chartRegistry = [];
    }
    function chartVersion() {
        if (typeof Chart === 'undefined' || !Chart.defaults) { return 0; }
        if (Chart.defaults.font && !Chart.defaults.global) { return 4; }
        if (Chart.defaults.global) { return 2; }
        return 0;
    }
    function bootCharts() {
        var version = chartVersion();
        if (!version) { return; }
        var node = document.getElementById('ccOverviewChartData');
        if (!node) { return; }
        var data = {};
        try { data = JSON.parse(node.textContent || '{}'); } catch (e) { data = {}; }
        destroyCharts();
        var grid = cssVar('--cc-chart-grid', 'rgba(102,117,143,0.22)');
        var ink = cssVar('--cc-muted', '#66758f');
        var c1 = cssVar('--cc-chart-1', '#059669');
        var c2 = cssVar('--cc-chart-2', '#10b981');
        var c3 = cssVar('--cc-chart-3', '#14b8a6');
        var c4 = cssVar('--cc-chart-4', '#ea580c');
        var c5 = cssVar('--cc-chart-5', '#6366f1');
        var palette = [c1, c2, c3, c4, c5, c1, c2, c3];
        var font = cssVar('--cc-font', 'Outfit');
        try {
            if (version === 4) {
                Chart.defaults.font.family = font;
                Chart.defaults.color = ink;
            } else if (Chart.defaults.global) {
                Chart.defaults.global.defaultFontFamily = font;
                Chart.defaults.global.defaultFontColor = ink;
            }
        } catch (e) {}

        var modEl = document.getElementById('ccChartModules');
        if (modEl && data.modules && data.modules.labels && data.modules.labels.length) {
            try {
                var barData = {
                    labels: data.modules.labels,
                    datasets: [
                        { label: 'Active', data: data.modules.active || [], backgroundColor: c1, maxBarThickness: 22 },
                        { label: 'Total', data: data.modules.total || [], backgroundColor: c2, maxBarThickness: 22 }
                    ]
                };
                var barOptions = version === 4 ? {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: 720, easing: 'easeOutQuart' },
                    plugins: { legend: { position: 'bottom', labels: { boxWidth: 8, usePointStyle: true, pointStyle: 'circle', padding: 16 } } },
                    scales: {
                        x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkip: true } },
                        y: { beginAtZero: true, grid: { color: grid, borderDash: [3, 6] }, border: { display: false } }
                    }
                } : {
                    responsive: true,
                    maintainAspectRatio: false,
                    legend: { position: 'bottom', labels: { boxWidth: 8, padding: 16 } },
                    scales: {
                        xAxes: [{ gridLines: { display: false }, ticks: { maxRotation: 0, autoSkip: true } }],
                        yAxes: [{ ticks: { beginAtZero: true }, gridLines: { color: grid, zeroLineColor: grid } }]
                    }
                };
                if (version === 4) {
                    barData.datasets[0].borderRadius = 8;
                    barData.datasets[0].borderSkipped = false;
                    barData.datasets[1].borderRadius = 8;
                    barData.datasets[1].borderSkipped = false;
                }
                chartRegistry.push(new Chart(version === 4 ? modEl : modEl.getContext('2d'), {
                    type: 'bar',
                    data: barData,
                    options: barOptions
                }));
            } catch (err) {
                console.warn('CC overview bar chart failed', err);
            }
        }
        var stEl = document.getElementById('ccChartStatus');
        if (stEl && data.status && data.status.labels && data.status.labels.length) {
            try {
                var donutData = {
                    labels: data.status.labels,
                    datasets: [{
                        data: data.status.values || [],
                        backgroundColor: palette.slice(0, data.status.labels.length),
                        borderWidth: 0
                    }]
                };
                var donutOptions = version === 4 ? {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '68%',
                    plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, usePointStyle: true } } }
                } : {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutoutPercentage: 68,
                    legend: { position: 'bottom', labels: { boxWidth: 10 } }
                };
                chartRegistry.push(new Chart(version === 4 ? stEl : stEl.getContext('2d'), {
                    type: 'doughnut',
                    data: donutData,
                    options: donutOptions
                }));
            } catch (err) {
                console.warn('CC overview doughnut chart failed', err);
            }
        }
    }
    function scheduleCharts() {
        if (chartVersion()) {
            bootCharts();
        }
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', scheduleCharts);
    } else {
        scheduleCharts();
    }
    document.addEventListener('cc:palette-changed', bootCharts);
    document.addEventListener('cc:theme-changed', bootCharts);
})();
</script>
<div class="cc-overview-cols cc-motion-step" data-step="5">
<div class="cc-overview-col">
    <div class="cc-panel">
        <div class="cc-panel-head">
            <h2>Subscriptions</h2>
            <a class="cc-link" href="<?php echo get_uri('control-center/subscriptions'); ?>">Open</a>
        </div>
        <?php if (empty($byModule)) { ?>
            <div class="cc-empty">No subscriptions yet.</div>
        <?php } else { ?>
            <div class="table-responsive cc-glide-list">
                <table class="cc-table cc-anim-list">
                    <thead><tr><th>Plan</th><th>Active</th><th>Total</th></tr></thead>
                    <tbody>
                    <?php foreach ($byModule as $row) { ?>
                        <tr>
                            <td><?php echo htmlspecialchars((string) ($row['module_code'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><span class="cc-count" data-cc-count="<?php echo (int) ($row['active_total'] ?? 0); ?>">0</span></td>
                            <td><span class="cc-count" data-cc-count="<?php echo (int) ($row['total'] ?? 0); ?>">0</span></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>
    </div>
    <div class="cc-panel">
        <div class="cc-panel-head"><h2>Subscription status</h2></div>
        <?php if (empty($byStatus)) { ?>
            <div class="cc-empty">No subscription status to show.</div>
        <?php } else { ?>
            <div class="table-responsive cc-glide-list">
                <table class="cc-table cc-anim-list">
                    <thead><tr><th>Status</th><th>Count</th></tr></thead>
                    <tbody>
                    <?php foreach ($byStatus as $row) { ?>
                        <tr>
                            <td><span class="<?php echo control_center_status_chip_class($row['status_key'] ?? ''); ?>"><?php echo htmlspecialchars((string) ($row['status_key'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></span></td>
                            <td><span class="cc-count" data-cc-count="<?php echo (int) ($row['total'] ?? 0); ?>">0</span></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>
    </div>
    <div class="cc-panel">
        <div class="cc-panel-head">
            <h2>Latest activity</h2>
            <a class="cc-link" href="<?php echo get_uri('control-center/activity'); ?>">All</a>
        </div>
        <?php if (empty($activity)) { ?>
            <div class="cc-empty">No recent events.</div>
        <?php } else { ?>
            <div class="table-responsive cc-glide-list">
                <table class="cc-table cc-anim-list">
                    <thead><tr><th>When</th><th>Action</th><th>Brand</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($activity as $row) {
                        $brandName = function_exists('control_center_clean_label')
                            ? control_center_clean_label($row['brand_name'] ?? '')
                            : (string) ($row['brand_name'] ?? '');
                        ?>
                        <tr>
                            <td><?php echo !empty($row['created_at']) ? htmlspecialchars(date('d M H:i', strtotime($row['created_at'])), ENT_QUOTES, 'UTF-8') : '—'; ?></td>
                            <td>
                                <div class="cc-brand-cell">
                                    <strong><?php echo htmlspecialchars((string) ($row['action_key'] ?: '—'), ENT_QUOTES, 'UTF-8'); ?></strong>
                                    <span><?php echo htmlspecialchars((string) ($row['module_key'] ?: 'erp'), ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($brandName !== '' ? $brandName : 'Platform', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="cc-col-actions">
                                <?php echo modal_anchor(
                                    get_uri('control-center/modal-form-activity-monitor'),
                                    'View',
                                    array(
                                        'class' => 'cc-link',
                                        'title' => 'Event',
                                        'data-post-type' => 'audit',
                                        'data-post-id' => (int) ($row['id'] ?? 0),
                                    )
                                ); ?>
                            </td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>
    </div>
</div>
<div class="cc-overview-col">
    <div class="cc-panel">
        <div class="cc-panel-head">
            <h2>Plans in use</h2>
            <a class="cc-link" href="<?php echo get_uri('control-center/subscriptions'); ?>">Plans</a>
        </div>
        <?php if (empty($planRows)) { ?>
            <div class="cc-empty">No plans configured.</div>
        <?php } else { ?>
            <div class="table-responsive cc-glide-list">
                <table class="cc-table cc-anim-list">
                    <thead><tr><th>Plan</th><th>Active brands</th></tr></thead>
                    <tbody>
                    <?php foreach ($planRows as $row) {
                        if ((int) $row['total'] < 1) {
                            continue;
                        } ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['label'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><span class="cc-count" data-cc-count="<?php echo (int) $row['total']; ?>">0</span></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>
    </div>
    <div class="cc-panel">
        <div class="cc-panel-head">
            <h2>Requests by application</h2>
            <a class="cc-link" href="<?php echo get_uri('control-center/activity'); ?>">Activity</a>
        </div>
        <?php if (empty($topModules)) { ?>
            <div class="cc-empty">No requests yet.</div>
        <?php } else { ?>
            <div class="table-responsive cc-glide-list">
                <table class="cc-table cc-anim-list">
                    <thead><tr><th>Application</th><th>Requests</th></tr></thead>
                    <tbody>
                    <?php foreach ($topModules as $row) { ?>
                        <tr>
                            <td><?php echo htmlspecialchars((string) ($row['module_key'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><span class="cc-count" data-cc-count="<?php echo (int) ($row['total'] ?? 0); ?>">0</span></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>
    </div>
    <div class="cc-panel">
        <div class="cc-panel-head">
            <h2>Latest requests</h2>
            <a class="cc-link" href="<?php echo get_uri('control-center/activity'); ?>">All</a>
        </div>
        <?php if (empty($requests)) { ?>
            <div class="cc-empty">No recent requests.</div>
        <?php } else { ?>
            <div class="table-responsive cc-glide-list">
                <table class="cc-table cc-anim-list">
                    <thead><tr><th>When</th><th>Request</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($requests as $req) {
                        $brandName = function_exists('control_center_clean_label')
                            ? control_center_clean_label($req['brand_name'] ?? '')
                            : (string) ($req['brand_name'] ?? '');
                        ?>
                        <tr>
                            <td><?php echo !empty($req['created_at']) ? htmlspecialchars(date('d M H:i', strtotime($req['created_at'])), ENT_QUOTES, 'UTF-8') : '—'; ?></td>
                            <td>
                                <div class="cc-brand-cell">
                                    <strong><?php echo htmlspecialchars((string) (($req['request_title'] ?? '') !== '' ? $req['request_title'] : ($req['request_no'] ?? '—')), ENT_QUOTES, 'UTF-8'); ?></strong>
                                    <span><?php echo htmlspecialchars($brandName !== '' ? $brandName : '—', ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                            </td>
                            <td><span class="<?php echo control_center_status_chip_class($req['request_status'] ?? ''); ?>"><?php echo htmlspecialchars((string) ($req['request_status'] ?: '—'), ENT_QUOTES, 'UTF-8'); ?></span></td>
                            <td class="cc-col-actions">
                                <?php echo modal_anchor(
                                    get_uri('control-center/modal-form-activity-monitor'),
                                    'View',
                                    array(
                                        'class' => 'cc-link',
                                        'title' => 'Request',
                                        'data-post-type' => 'request',
                                        'data-post-id' => (int) ($req['id'] ?? 0),
                                    )
                                ); ?>
                            </td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>
    </div>
</div>
</div>
<?php } else { ?>
<div class="cc-panel cc-motion-step" data-step="2">
    <div class="cc-panel-head">
        <h2>My brands</h2>
        <a class="cc-link" href="<?php echo get_uri('control-center/brands'); ?>">All brands</a>
    </div>
    <?php if (empty($brands)) { ?>
        <div class="cc-empty">No brands yet.</div>
    <?php } else { ?>
        <div class="table-responsive cc-glide-list">
            <table class="cc-table cc-anim-list">
                <thead><tr><th>Brand</th><th>Branches</th><th>Apps</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($brands as $brand) {
                    $name = function_exists('control_center_clean_label')
                        ? control_center_clean_label($brand['brand_name'] ?? '')
                        : (string) ($brand['brand_name'] ?? '');
                    ?>
                    <tr class="cc-brand-open-row cc-row-open" tabindex="0" role="button" aria-label="<?php echo htmlspecialchars('Open ' . $name, ENT_QUOTES, 'UTF-8'); ?>">
                        <td>
                            <div class="cc-brand-cell">
                                <strong><?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?></strong>
                                <span><?php echo htmlspecialchars((string) (($brand['brand_code'] ?? '') !== '' ? $brand['brand_code'] : '—'), ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                        </td>
                        <td><span class="cc-count" data-cc-count="<?php echo (int) ($brand['branch_count'] ?? 0); ?>">0</span></td>
                        <td><span class="cc-count" data-cc-count="<?php echo (int) ($brand['app_count'] ?? 0); ?>">0</span></td>
                        <td>
                            <span class="<?php echo control_center_status_chip_class($brand['status'] ?? ''); ?>"><?php echo htmlspecialchars((string) ($brand['status'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></span>
                            <span class="cc-brand-open-trigger cc-row-open-trigger">
                                <?php echo modal_anchor(
                                    get_uri('control-center/modal-form-brand-detail'),
                                    'Details',
                                    array('title' => $name, 'data-post-id' => (string) $brand['id'], 'data-modal-lg' => '1')
                                ); ?>
                            </span>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    <?php } ?>
</div>
<?php } ?>
<?php
$ccBodyHtml = ob_get_clean();

echo view('ControlCenter/_shell', array(
    'ccActiveNav' => 'overview',
    'ccTitle' => 'Overview',
    'ccSubtitle' => $ccIsAdmin
        ? 'Brands, subscriptions, requests, and recent activity.'
        : 'Your brands and locations.',
    'ccActionsHtml' => $ccActionsHtml,
    'ccBodyHtml' => $ccBodyHtml,
    'ccIsAdmin' => $ccIsAdmin,
));
