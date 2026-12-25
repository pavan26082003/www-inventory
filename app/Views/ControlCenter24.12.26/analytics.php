<?php
$analytics = isset($analytics) && is_array($analytics) ? $analytics : array();
$days = isset($days) ? (int) $days : 30;
$byStatus = isset($analytics['requests_by_status']) && is_array($analytics['requests_by_status']) ? $analytics['requests_by_status'] : array();
$subsByModule = isset($analytics['subscriptions_by_module']) && is_array($analytics['subscriptions_by_module']) ? $analytics['subscriptions_by_module'] : array();

$activeByModule = array();
foreach ($subsByModule as $row) {
    if (strtolower((string) ($row['subscription_status'] ?? '')) !== 'active') {
        continue;
    }
    $key = (string) ($row['module_code'] ?? '');
    if ($key === '') {
        continue;
    }
    if (!isset($activeByModule[$key])) {
        $activeByModule[$key] = 0;
    }
    $activeByModule[$key] += (int) ($row['total'] ?? 0);
}
arsort($activeByModule);

$kpiCards = array(
    array('label' => 'Brands', 'value' => (int) ($analytics['summary']['brands'] ?? 0), 'meta' => 'companies', 'icon' => 'briefcase', 'tone' => 'amber'),
    array('label' => 'Active plans', 'value' => (int) ($analytics['subscriptions_active'] ?? 0), 'meta' => 'subscriptions', 'icon' => 'package', 'tone' => 'emerald'),
    array('label' => 'Requests', 'value' => (int) ($analytics['requests_total'] ?? 0), 'meta' => (int) ($analytics['requests_open'] ?? 0) . ' open', 'icon' => 'inbox', 'tone' => 'sky'),
    array('label' => 'Activity', 'value' => (int) ($analytics['audit_total'] ?? 0), 'meta' => 'events', 'icon' => 'activity', 'tone' => 'violet'),
);

$statusLabels = array();
$statusValues = array();
foreach ($byStatus as $row) {
    $statusLabels[] = (string) ($row['status_key'] ?? '—');
    $statusValues[] = (int) ($row['total'] ?? 0);
}
$moduleLabels = array_slice(array_keys($activeByModule), 0, 10);
$moduleValues = array();
foreach ($moduleLabels as $label) {
    $moduleValues[] = (int) $activeByModule[$label];
}
$ccChartPayload = array(
    'modules' => array('labels' => $moduleLabels, 'values' => $moduleValues),
    'status' => array('labels' => $statusLabels, 'values' => $statusValues),
);

ob_start();
?>
<div class="cc-range-switch" role="group" aria-label="Range">
    <?php foreach (array(7, 30, 90) as $d) { ?>
        <a class="cc-range-btn <?php echo $days === $d ? 'active' : ''; ?>" href="<?php echo get_uri('control-center/analytics?days=' . $d); ?>"><?php echo (int) $d; ?>d</a>
    <?php } ?>
</div>
<?php
$ccActionsHtml = ob_get_clean();

ob_start();
?>
<div class="cc-kpi-strip cols-auto">
    <?php foreach ($kpiCards as $card) { ?>
        <div class="cc-kpi-card tone-<?php echo htmlspecialchars($card['tone'], ENT_QUOTES, 'UTF-8'); ?>">
            <div class="cc-kpi-card-top">
                <span class="cc-kpi-icon"><i data-feather="<?php echo htmlspecialchars($card['icon'], ENT_QUOTES, 'UTF-8'); ?>"></i></span>
                <span class="cc-kpi-label"><?php echo htmlspecialchars($card['label'], ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="cc-kpi-value"><?php echo (int) $card['value']; ?></div>
            <div class="cc-kpi-meta"><?php echo htmlspecialchars($card['meta'], ENT_QUOTES, 'UTF-8'); ?></div>
        </div>
    <?php } ?>
</div>

<div class="cc-chart-stage">
    <div class="cc-chart-panel">
        <div class="cc-panel-head">
            <div>
                <h2>Active subscriptions</h2>
                <p class="cc-muted-note">By application · last <?php echo (int) $days; ?> days</p>
            </div>
        </div>
        <?php if (empty($moduleLabels)) { ?>
            <div class="cc-chart-empty">No active subscriptions in this range.</div>
        <?php } else { ?>
            <div class="cc-chart-body">
                <div class="cc-chart-canvas-wrap">
                    <canvas id="ccAnalyticsModules" aria-label="Active subscriptions chart"></canvas>
                </div>
            </div>
        <?php } ?>
    </div>
    <div class="cc-chart-panel">
        <div class="cc-panel-head">
            <div>
                <h2>Request status</h2>
                <p class="cc-muted-note">Volume by status</p>
            </div>
        </div>
        <?php if (empty($statusLabels)) { ?>
            <div class="cc-chart-empty">No requests in this range.</div>
        <?php } else { ?>
            <div class="cc-chart-body is-donut">
                <div class="cc-chart-canvas-wrap">
                    <canvas id="ccAnalyticsStatus" aria-label="Request status chart"></canvas>
                </div>
            </div>
        <?php } ?>
    </div>
</div>

<div class="cc-grid-2">
    <div class="cc-panel">
        <div class="cc-panel-head"><h2>Active subscriptions</h2></div>
        <?php if (empty($activeByModule)) { ?>
            <div class="cc-empty">No active subscriptions in this range.</div>
        <?php } else { ?>
            <div class="table-responsive">
                <table class="cc-table">
                    <thead><tr><th>Plan</th><th>Active</th></tr></thead>
                    <tbody>
                    <?php foreach ($activeByModule as $module => $total) { ?>
                        <tr>
                            <td><?php echo htmlspecialchars($module, ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo (int) $total; ?></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>
    </div>
    <div class="cc-panel">
        <div class="cc-panel-head"><h2>Requests</h2></div>
        <?php if (empty($byStatus)) { ?>
            <div class="cc-empty">No requests in this range.</div>
        <?php } else { ?>
            <div class="table-responsive">
                <table class="cc-table">
                    <thead><tr><th>Status</th><th>Count</th></tr></thead>
                    <tbody>
                    <?php foreach ($byStatus as $row) { ?>
                        <tr>
                            <td><?php echo htmlspecialchars((string) ($row['status_key'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo (int) ($row['total'] ?? 0); ?></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>
    </div>
</div>
<script type="application/json" id="ccAnalyticsChartData"><?php echo json_encode($ccChartPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?></script>
<script>
(function () {
    function cssVar(name, fallback) {
        var v = getComputedStyle(document.documentElement).getPropertyValue(name).trim();
        return v || fallback;
    }
    var chartRegistry = [];
    function chartLibReady() {
        return typeof Chart !== 'undefined'
            && Chart.defaults
            && Chart.defaults.font
            && !Chart.defaults.global;
    }
    function loadChartJs(done) {
        if (chartLibReady()) {
            done();
            return;
        }
        if (window.__ccChartJsLoading) {
            window.__ccChartJsLoading.push(done);
            return;
        }
        window.__ccChartJsLoading = [done];
        var s = document.createElement('script');
        s.src = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js';
        s.async = true;
        s.onload = function () {
            var queue = window.__ccChartJsLoading || [];
            window.__ccChartJsLoading = null;
            queue.forEach(function (fn) { try { fn(); } catch (e) {} });
        };
        s.onerror = function () {
            var queue = window.__ccChartJsLoading || [];
            window.__ccChartJsLoading = null;
            queue.forEach(function (fn) { try { fn(); } catch (e) {} });
        };
        document.head.appendChild(s);
    }
    function bootCharts() {
        if (!chartLibReady()) return;
        var node = document.getElementById('ccAnalyticsChartData');
        if (!node) return;
        var data = {};
        try { data = JSON.parse(node.textContent || '{}'); } catch (e) { data = {}; }
        chartRegistry.forEach(function (c) { try { c.destroy(); } catch (e) {} });
        chartRegistry = [];
        var grid = cssVar('--cc-chart-grid', 'rgba(102,117,143,0.22)');
        var ink = cssVar('--cc-muted', '#66758f');
        var c1 = cssVar('--cc-chart-1', '#059669');
        var c2 = cssVar('--cc-chart-2', '#10b981');
        var c3 = cssVar('--cc-chart-3', '#14b8a6');
        var c4 = cssVar('--cc-chart-4', '#ea580c');
        var c5 = cssVar('--cc-chart-5', '#6366f1');
        Chart.defaults.font.family = cssVar('--cc-font', 'Outfit');
        Chart.defaults.color = ink;
        var modEl = document.getElementById('ccAnalyticsModules');
        if (modEl && data.modules && data.modules.labels && data.modules.labels.length) {
            chartRegistry.push(new Chart(modEl, {
                type: 'bar',
                data: {
                    labels: data.modules.labels,
                    datasets: [{
                        label: 'Active',
                        data: data.modules.values || [],
                        backgroundColor: c1,
                        borderRadius: 8,
                        borderSkipped: false,
                        maxBarThickness: 22
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: 720, easing: 'easeOutQuart' },
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { grid: { display: false } },
                        y: { beginAtZero: true, grid: { color: grid, borderDash: [3, 6] }, border: { display: false } }
                    }
                }
            }));
        }
        var stEl = document.getElementById('ccAnalyticsStatus');
        if (stEl && data.status && data.status.labels && data.status.labels.length) {
            chartRegistry.push(new Chart(stEl, {
                type: 'doughnut',
                data: {
                    labels: data.status.labels,
                    datasets: [{
                        data: data.status.values || [],
                        backgroundColor: [c1, c2, c3, c4, c5],
                        borderWidth: 3,
                        borderColor: cssVar('--cc-card', '#ffffff'),
                        spacing: 3,
                        hoverOffset: 8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '72%',
                    animation: { duration: 780, easing: 'easeOutQuart' },
                    plugins: { legend: { position: 'bottom', labels: { boxWidth: 8, usePointStyle: true, pointStyle: 'circle', padding: 16 } } }
                }
            }));
        }
    }
    function scheduleCharts() {
        var run = function () {
            loadChartJs(function () { setTimeout(bootCharts, 0); });
        };
        if (typeof requestIdleCallback === 'function') {
            requestIdleCallback(run, { timeout: 1200 });
        } else {
            setTimeout(run, 50);
        }
    }
    scheduleCharts();
    document.addEventListener('cc:palette-changed', function () { bootCharts(); });
    document.addEventListener('cc:theme-changed', function () { bootCharts(); });
})();
</script>
<?php
$ccBodyHtml = ob_get_clean();

echo view('ControlCenter/_shell', array(
    'ccActiveNav' => 'analytics',
    'ccTitle' => 'Analytics',
    'ccSubtitle' => 'Brands, active plans, requests, and activity for the selected range.',
    'ccActionsHtml' => $ccActionsHtml,
    'ccBodyHtml' => $ccBodyHtml,
    'ccIsAdmin' => true,
));
