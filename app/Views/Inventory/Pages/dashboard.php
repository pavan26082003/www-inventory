<?php
/**
 * Inventory dashboard. Role actions come from the overview API.
 * PHP 7.4 compatible.
 */
$dashboardApiUrl = site_url('api/v1/inventory/dashboard/overview');
?>
<section class="idb-page" id="inventoryDashboardPage" data-dashboard-api="<?= esc($dashboardApiUrl); ?>">
    <style>
        .idb-page, .idb-page * { box-sizing: border-box; }
        .idb-page { display: grid; gap: 14px; min-width: 0; color: var(--inv-text); font-size: 13px; }
        .idb-page button { font-family: inherit; }
        .idb-page button:focus-visible { outline: 2px solid var(--inv-primary); outline-offset: 2px; }
        .idb-hero, .idb-metric, .idb-panel { background: var(--inv-surface); border: 1px solid var(--inv-border); border-radius: 8px; box-shadow: var(--inv-shadow-sm); }
        .idb-hero { min-height: 106px; padding: 20px 22px; display: flex; align-items: center; justify-content: space-between; gap: 18px; }
        .idb-hero-copy { display: flex; align-items: center; gap: 14px; min-width: 0; }
        .idb-hero-icon, .idb-metric-icon, .idb-panel-icon { display: inline-flex; align-items: center; justify-content: center; line-height: 0; flex: none; }
        .idb-hero-icon { width: 54px; height: 54px; border-radius: 10px; background: var(--inv-primary-soft); color: var(--inv-primary); }
        .idb-hero-icon svg, .idb-metric-icon svg, .idb-panel-icon svg, .idb-btn svg { display: block; }
        .idb-hero-icon svg { width: 26px; height: 26px; }
        .idb-kicker { color: var(--inv-muted); font-size: 11px; font-weight: 650; letter-spacing: .08em; text-transform: uppercase; }
        .idb-hero h1 { margin: 2px 0 0; font-size: 24px; line-height: 1.15; font-weight: 650; }
        .idb-hero p { margin: 6px 0 0; max-width: 640px; color: var(--inv-muted); font-size: 12.5px; line-height: 1.45; }
        .idb-hero-actions { display: flex; align-items: center; justify-content: flex-end; flex-wrap: wrap; gap: 8px; }
        .idb-btn { min-height: 39px; border: 1px solid var(--inv-control-border); border-radius: 8px; background: var(--inv-surface); color: var(--inv-text); padding: 0 12px; display: inline-flex; align-items: center; gap: 7px; font-size: 13px; font-weight: 600; }
        .idb-btn svg { width: 16px; height: 16px; }
        .idb-btn.primary { background: var(--inv-primary); border-color: var(--inv-primary); color: #fff; }
        .idb-btn.primary svg { color: #fff; stroke: #fff; }
        .idb-metrics { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
        .idb-metric { min-height: 92px; padding: 14px 16px; display: grid; grid-template-columns: 42px minmax(0, 1fr) auto; gap: 12px; align-items: center; }
        .idb-metric-icon { width: 42px; height: 42px; border-radius: 10px; }
        .idb-metric-icon svg { width: 20px; height: 20px; }
        .idb-metric-icon.purple { background: var(--inv-primary-soft); color: var(--inv-primary); }
        .idb-metric-icon.blue { background: var(--inv-blue-soft); color: var(--inv-blue); }
        .idb-metric-icon.amber { background: var(--inv-amber-soft); color: var(--inv-amber); }
        .idb-metric-icon.violet { background: var(--inv-violet-soft); color: var(--inv-violet); }
        .idb-metric-icon.red { background: var(--inv-red-soft); color: var(--inv-red); }
        .idb-metric > div > span { display: block; color: var(--inv-muted); font-size: 12px; font-weight: 500; }
        .idb-metric strong { display: block; margin-top: 3px; font-size: 22px; line-height: 1.1; font-weight: 650; letter-spacing: -0.02em; }
        .idb-metric small { display: block; margin-top: 5px; color: var(--inv-muted); font-size: 11px; }
        .idb-mini-bars { display: inline-flex; align-items: flex-end; gap: 3px; height: 28px; }
        .idb-mini-bars i { display: block; width: 4px; border-radius: 3px; background: currentColor; opacity: .85; }
        .idb-mini-bars.purple { color: var(--inv-primary); }
        .idb-mini-bars.blue { color: var(--inv-blue); }
        .idb-mini-bars.amber { color: var(--inv-amber); }
        .idb-mini-bars.violet { color: var(--inv-violet); }
        .idb-mini-bars.red { color: var(--inv-red); }
        .idb-mini-bars i:nth-child(1) { height: 8px; } .idb-mini-bars i:nth-child(2) { height: 14px; } .idb-mini-bars i:nth-child(3) { height: 20px; } .idb-mini-bars i:nth-child(4) { height: 12px; } .idb-mini-bars i:nth-child(5) { height: 24px; }
        .idb-plan { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
        .idb-plan-card { min-height: 92px; width: 100%; padding: 14px 16px; display: grid; grid-template-columns: 42px minmax(0, 1fr); gap: 12px; align-items: center; text-align: left; border: 1px solid var(--inv-border); border-radius: 8px; background: var(--inv-surface); box-shadow: var(--inv-shadow-sm); color: var(--inv-text); cursor: pointer; }
        .idb-plan-card:hover { border-color: var(--inv-primary); }
        .idb-plan-card span { display: block; color: var(--inv-muted); font-size: 12px; font-weight: 500; }
        .idb-plan-card strong { display: block; margin-top: 3px; font-size: 22px; line-height: 1.1; font-weight: 650; letter-spacing: -0.02em; }
        .idb-plan-card small { display: block; margin-top: 5px; color: var(--inv-muted); font-size: 11px; }
        .idb-trio { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; align-items: stretch; }
        .idb-trio > .idb-panel { min-height: 280px; }
        .idb-panel { display: flex; flex-direction: column; min-height: 0; overflow: hidden; }
        .idb-panel-body { flex: 1; min-height: 0; overflow: auto; }
        .idb-panel-head { flex: none; padding: 14px 16px; border-bottom: 1px solid var(--inv-border); display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; }
        .idb-panel-title { display: flex; align-items: flex-start; gap: 10px; min-width: 0; }
        .idb-panel-icon { width: 34px; height: 34px; border-radius: 8px; background: var(--inv-primary-soft); color: var(--inv-primary); }
        .idb-panel-icon svg { width: 16px; height: 16px; }
        .idb-panel-title h2 { margin: 0; font-size: 15px; font-weight: 650; }
        .idb-panel-title p { margin: 3px 0 0; color: var(--inv-muted); font-size: 12px; }
        .idb-ranges { display: inline-flex; gap: 4px; background: var(--inv-surface-soft); border-radius: 8px; padding: 3px; }
        .idb-range { min-height: 28px; border: 0; border-radius: 6px; background: transparent; color: var(--inv-muted); padding: 0 10px; font-size: 12px; font-weight: 650; }
        .idb-range.is-active { background: var(--inv-primary); color: #fff; }
        .idb-legend { display: flex; gap: 12px; flex-wrap: wrap; color: var(--inv-muted); font-size: 12px; padding: 0 16px; }
        .idb-legend span { display: inline-flex; align-items: center; gap: 6px; }
        .idb-legend i { width: 8px; height: 8px; border-radius: 99px; display: inline-block; }
        .idb-chart { height: 250px; padding: 8px 12px 12px; }
        .idb-chart svg { width: 100%; height: 100%; display: block; }
        .idb-health { padding: 14px 16px; display: grid; grid-template-columns: 112px minmax(0, 1fr); gap: 12px; align-items: center; }
        .idb-donut { width: 112px; height: 112px; }
        .idb-health-list { width: 100%; display: grid; gap: 8px; }
        .idb-health-list div { display: grid; grid-template-columns: 10px minmax(0, 1fr) auto auto; gap: 8px; align-items: center; font-size: 12.5px; }
        .idb-health-list b { width: 8px; height: 8px; border-radius: 99px; }
        .idb-health-list strong, .idb-health-list em { font-style: normal; font-weight: 650; }
        .idb-health-list em { color: var(--inv-muted); }
        .idb-cats { padding: 8px 16px 16px; display: grid; gap: 12px; }
        .idb-cat { display: grid; grid-template-columns: 28px minmax(0, 1fr) auto; gap: 10px; align-items: center; }
        .idb-cat-icon { width: 28px; height: 28px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; background: var(--inv-primary-soft); color: var(--inv-primary); }
        .idb-cat-icon svg { width: 14px; height: 14px; display: block; }
        .idb-cat strong { display: block; font-size: 12.5px; }
        .idb-cat small { color: var(--inv-muted); }
        .idb-bar { margin-top: 6px; height: 6px; border-radius: 99px; background: var(--inv-surface-soft); overflow: hidden; }
        .idb-bar span { display: block; height: 100%; border-radius: 99px; background: var(--inv-primary); }
        .idb-link { border: 0; background: transparent; color: var(--inv-primary); font-size: 12px; font-weight: 650; }
        .idb-reports { display: grid; }
        .idb-reports button { width: 100%; border: 0; border-bottom: 1px solid var(--inv-border); background: transparent; color: var(--inv-text); min-height: 48px; padding: 0 16px; display: flex; align-items: center; gap: 10px; text-align: left; font-weight: 600; }
        .idb-reports button:last-child { border-bottom: 0; }
        .idb-reports button:hover { background: var(--inv-surface-soft); }
        .idb-reports svg { width: 16px; height: 16px; color: var(--inv-primary); }
        .idb-reports span { flex: 1; }
        .idb-table-wrap { overflow-x: auto; }
        .idb-table { width: 100%; border-collapse: collapse; }
        .idb-table th { text-align: left; font-size: 11px; letter-spacing: .04em; text-transform: uppercase; color: var(--inv-muted); font-weight: 650; padding: 10px 14px; border-bottom: 1px solid var(--inv-border); white-space: nowrap; }
        .idb-table td { padding: 12px 14px; border-bottom: 1px solid var(--inv-border); vertical-align: middle; }
        .idb-table tr:last-child td { border-bottom: 0; }
        .idb-table tbody tr:hover td { background: var(--inv-primary-soft); }
        .idb-item small { display: block; color: var(--inv-muted); }
        .idb-pill { display: inline-flex; align-items: center; min-height: 22px; padding: 0 8px; border-radius: 99px; font-size: 11px; font-weight: 650; }
        .idb-pill.in { background: var(--inv-emerald-soft); color: var(--inv-emerald); }
        .idb-pill.out { background: var(--inv-red-soft); color: var(--inv-red); }
        .idb-qty.in { color: var(--inv-emerald); font-weight: 700; }
        .idb-qty.out { color: var(--inv-red); font-weight: 700; }
        .idb-empty { padding: 28px 16px; text-align: center; color: var(--inv-muted); }
        @media (max-width: 1100px) { .idb-metrics, .idb-plan, .idb-trio { grid-template-columns: 1fr; } .idb-hero { flex-direction: column; align-items: stretch; } }
        @media (max-width: 720px) { .idb-metrics, .idb-plan { grid-template-columns: 1fr; } .idb-health { grid-template-columns: 1fr; justify-items: center; } .idb-hero h1 { font-size: 20px; } }
    </style>

    <header class="idb-hero">
        <div class="idb-hero-copy">
            <span class="idb-hero-icon" aria-hidden="true"><i data-lucide="layout-dashboard"></i></span>
            <div>
                <div class="idb-kicker">Inventory / Dashboard</div>
                <h1 id="idbTitle">Welcome back</h1>
                <p id="idbSubtitle">Loading your inventory overview.</p>
            </div>
        </div>
        <div class="idb-hero-actions" id="idbActions">
            <button type="button" class="idb-btn" data-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
        </div>
    </header>

    <div class="idb-metrics" id="idbMetrics" aria-label="Inventory summary">
        <article class="idb-metric"><span class="idb-metric-icon purple"><i data-lucide="package"></i></span><div><span>Total Products</span><strong>—</strong><small>Loading</small></div></article>
        <article class="idb-metric"><span class="idb-metric-icon blue"><i data-lucide="warehouse"></i></span><div><span>Inventory Value</span><strong>—</strong><small>Loading</small></div></article>
        <article class="idb-metric"><span class="idb-metric-icon amber"><i data-lucide="triangle-alert"></i></span><div><span>Low-Stock Items</span><strong>—</strong><small>Loading</small></div></article>
        <article class="idb-metric"><span class="idb-metric-icon violet"><i data-lucide="clipboard-check"></i></span><div><span>Pending Actions</span><strong>—</strong><small>Loading</small></div></article>
    </div>

    <div class="idb-plan" id="idbPlanning" hidden></div>

    <section class="idb-panel" id="idbStockRow">
        <div class="idb-panel-head">
            <div class="idb-panel-title">
                <span class="idb-panel-icon"><i data-lucide="chart-column"></i></span>
                <div><h2>Inventory Performance</h2><p>Stock in, stock out, and closing stock.</p></div>
            </div>
            <div class="idb-ranges" id="idbRanges">
                <button type="button" class="idb-range is-active" data-days="7">Last 7 Days</button>
                <button type="button" class="idb-range" data-days="30">Last 30 Days</button>
                <button type="button" class="idb-range" data-days="90">Last 90 Days</button>
            </div>
        </div>
        <div class="idb-legend"><span><i style="background:var(--inv-primary)"></i> Stock In</span><span><i style="background:var(--inv-violet)"></i> Stock Out</span><span><i style="background:var(--inv-blue)"></i> Closing Stock</span></div>
        <div class="idb-chart" id="idbChart"></div>
    </section>

    <div class="idb-trio" id="idbLower">
            <section class="idb-panel" id="idbHealthCard">
                <div class="idb-panel-head">
                    <div class="idb-panel-title">
                        <span class="idb-panel-icon"><i data-lucide="pie-chart"></i></span>
                        <div><h2>Stock Health</h2><p>Same rules as Low Stock.</p></div>
                    </div>
                </div>
                <div class="idb-panel-body"><div class="idb-health" id="idbHealth"></div></div>
            </section>
            <section class="idb-panel" id="idbCategoryCard">
                <div class="idb-panel-head">
                    <div class="idb-panel-title">
                        <span class="idb-panel-icon"><i data-lucide="layers"></i></span>
                        <div><h2>Category Distribution</h2><p>Items currently on hand.</p></div>
                    </div>
                    <button type="button" class="idb-link" id="idbCategoryAll">View all</button>
                </div>
                <div class="idb-panel-body"><div class="idb-cats" id="idbCategories"></div></div>
            </section>
            <section class="idb-panel" id="idbSideCard">
                <div class="idb-panel-head">
                    <div class="idb-panel-title">
                        <span class="idb-panel-icon"><i data-lucide="file-bar-chart"></i></span>
                        <div><h2 id="idbSideTitle">Quick Reports</h2><p id="idbSideHint">Reports for this branch.</p></div>
                    </div>
                </div>
                <div class="idb-panel-body"><div class="idb-reports" id="idbSideLinks"></div></div>
            </section>
    </div>

    <section class="idb-panel">
        <div class="idb-panel-head">
            <div class="idb-panel-title">
                <span class="idb-panel-icon"><i data-lucide="history"></i></span>
                <div><h2>Recent Activity</h2><p id="idbActivityHint">Latest inventory movements.</p></div>
            </div>
            <button type="button" class="idb-link" id="idbActivityAll">View all</button>
        </div>
        <div class="idb-panel-body" id="idbActivity"></div>
    </section>
</section>
<script>
(function () {
    var root = document.getElementById('inventoryDashboardPage');
    if (!root || root.getAttribute('data-bound') === '1') return;
    root.setAttribute('data-bound', '1');
    var state = { data: null, days: 7 };
    var tones = { purple: 'purple', blue: 'blue', amber: 'amber', violet: 'violet', red: 'red' };

    function icons() {
        if (window.lucide && window.lucide.createIcons) window.lucide.createIcons();
    }
    function esc(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (m) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
        });
    }
    function openPage(page) {
        if (!page) return;
        if (typeof window.InventoryNavigate === 'function') {
            window.InventoryNavigate(page);
            return;
        }
        var params = new URLSearchParams(window.location.search || '');
        params.set('page', page);
        window.location.search = params.toString();
    }
    function firstName(name) {
        name = String(name || '').trim();
        if (!name) return 'there';
        return name.split(' ')[0];
    }
    function subtitle(variant) {
        var map = {
            inv_admin: "Here's what's happening with your inventory today.",
            admin: "Here's what's happening with your inventory today.",
            inv_wh_manager: 'Masters, planning, stock, and reports for this branch.',
            warehouse_manager: 'Masters, planning, stock, and reports for this branch.',
            inv_operator: 'Floor work for receiving, issues, and stock movement.',
            operator: 'Floor work for receiving, issues, and stock movement.',
            requester: 'Your inventory requests for this branch.',
            inv_viewer: 'A read-only view of stock and requests.',
            auditor: 'A read-only view of stock and requests.',
            inv_logistics: 'Inbound, dispatch, and live tracking.',
            inv_planner: 'Stock and requests. Planning changes stay with the manager.'
        };
        return map[variant] || map.inv_admin;
    }
    function bars(tone) {
        return '<span class="idb-mini-bars ' + tone + '" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>';
    }
    function renderMetrics(kpis) {
        var host = document.getElementById('idbMetrics');
        var rows = Array.isArray(kpis) ? kpis : [];
        if (!rows.length) {
            host.innerHTML = '<article class="idb-metric"><div><span>Overview</span><strong>—</strong><small>No figures for this role.</small></div></article>';
            return;
        }
        host.innerHTML = rows.map(function (kpi) {
            var tone = tones[kpi.tone] || 'purple';
            return '<article class="idb-metric"><span class="idb-metric-icon ' + tone + '"><i data-lucide="' + esc(kpi.icon || 'activity') + '"></i></span><div><span>' + esc(kpi.label) + '</span><strong>' + esc(kpi.value) + '</strong><small>' + esc(kpi.hint || '') + '</small></div>' + bars(tone) + '</article>';
        }).join('');
    }
    function renderActions(actions) {
        var host = document.getElementById('idbActions');
        var html = (Array.isArray(actions) ? actions : []).map(function (action) {
            return '<button type="button" class="idb-btn' + (action.primary ? ' primary' : '') + '" data-page="' + esc(action.page) + '"><i data-lucide="' + esc(action.icon || 'arrow-up-right') + '"></i> ' + esc(action.label) + '</button>';
        }).join('');
        host.innerHTML = html + '<button type="button" class="idb-btn" data-refresh><i data-lucide="refresh-cw"></i> Refresh</button>';
    }
    function series(days) {
        var rows = ((state.data && state.data.movement) || []).slice(-days);
        var onHand = Number((state.data && state.data.stock_on_hand) || 0);
        var net = 0;
        rows.forEach(function (row) { net += Number(row.in || 0) - Number(row.out || 0); });
        var level = onHand - net;
        return rows.map(function (row) {
            level += Number(row.in || 0) - Number(row.out || 0);
            var label = days > 14 ? String(row.date || '').slice(5) : row.day;
            return { day: label, inn: Number(row.in || 0), out: Number(row.out || 0), close: level };
        });
    }
    function renderChart() {
        var host = document.getElementById('idbChart');
        var rows = series(state.days);
        if (!rows.length) {
            host.innerHTML = '<div class="idb-empty">No movement in this range.</div>';
            return;
        }
        var maxBar = 0;
        var maxClose = 0;
        var moved = false;
        rows.forEach(function (row) {
            maxBar = Math.max(maxBar, row.inn, row.out);
            maxClose = Math.max(maxClose, row.close);
            if (row.inn > 0 || row.out > 0) moved = true;
        });
        var maxLine = maxClose > 0 ? maxClose * 1.2 : 1;
        if (maxBar <= 0) maxBar = 1;
        var w = 640, h = 210, padL = 44, padR = 16, padT = 18, padB = 28;
        var innerW = w - padL - padR, innerH = h - padT - padB, baseline = padT + innerH;
        var step = innerW / rows.length;
        var bars = '';
        var line = '';
        rows.forEach(function (row, index) {
            var cx = padL + (index * step) + (step / 2);
            if (row.inn > 0) {
                var inH = (row.inn / maxBar) * innerH;
                bars += '<rect x="' + (cx - 13) + '" y="' + (baseline - inH) + '" width="10" height="' + inH + '" rx="2" fill="var(--inv-primary)"></rect>';
            }
            if (row.out > 0) {
                var outH = (row.out / maxBar) * innerH;
                bars += '<rect x="' + (cx + 3) + '" y="' + (baseline - outH) + '" width="10" height="' + outH + '" rx="2" fill="var(--inv-violet)"></rect>';
            }
            var y = baseline - ((Math.max(0, row.close) / maxLine) * innerH);
            line += (index ? 'L' : 'M') + cx + ' ' + y + ' ';
        });
        var labels = rows.map(function (row, index) {
            if (rows.length > 12 && index % Math.ceil(rows.length / 7) !== 0) return '';
            var cx = padL + (index * step) + (step / 2);
            return '<text x="' + cx + '" y="' + (h - 8) + '" text-anchor="middle" font-size="11" fill="var(--inv-muted)">' + esc(row.day) + '</text>';
        }).join('');
        var last = rows[rows.length - 1];
        var lastY = baseline - ((Math.max(0, last.close) / maxLine) * innerH);
        var closeLabel = '<text x="' + (padL - 8) + '" y="' + (lastY + 4) + '" text-anchor="end" font-size="11" fill="var(--inv-blue)">' + esc(Number(last.close || 0).toLocaleString(undefined, { maximumFractionDigits: 0 })) + '</text>';
        var note = moved ? '' : '<text x="' + (padL + innerW / 2) + '" y="' + (baseline - 36) + '" text-anchor="middle" font-size="12" fill="var(--inv-muted)">No stock in or out in this range</text>';
        var axis = '<line x1="' + padL + '" y1="' + baseline + '" x2="' + (w - padR) + '" y2="' + baseline + '" stroke="var(--inv-border)"></line>';
        host.innerHTML = '<svg viewBox="0 0 ' + w + ' ' + h + '" role="img" aria-label="Inventory performance">' + note + axis + bars + '<path d="' + line + '" fill="none" stroke="var(--inv-blue)" stroke-width="2"></path>' + closeLabel + labels + '</svg>';
    }
    function renderPlanning(cards, show) {
        var host = document.getElementById('idbPlanning');
        cards = Array.isArray(cards) ? cards : [];
        host.hidden = !show || !cards.length;
        if (!cards.length) {
            host.innerHTML = '';
            return;
        }
        host.innerHTML = cards.map(function (card) {
            var tone = tones[card.tone] || 'blue';
            return '<button type="button" class="idb-plan-card" data-page="' + esc(card.page) + '"><span class="idb-metric-icon ' + tone + '"><i data-lucide="' + esc(card.icon || 'arrow-up-right') + '"></i></span><span><span>' + esc(card.label) + '</span><strong>' + esc(card.value) + '</strong><small>' + esc(card.hint || '') + '</small></span></button>';
        }).join('');
    }
    function renderHealth(health) {
        health = health || {};
        var healthy = Number(health.healthy || 0);
        var low = Number(health.low || 0);
        var critical = Number(health.critical || 0);
        var out = Number(health.out || 0);
        var missing = Number(health.rule_missing || 0);
        var total = healthy + low + critical + out + missing;
        var radius = 58, c = 2 * Math.PI * radius, offset = 0;
        var parts = [
            { value: healthy, color: 'var(--inv-emerald)' },
            { value: low, color: 'var(--inv-amber)' },
            { value: critical, color: 'var(--inv-violet)' },
            { value: out, color: 'var(--inv-red)' },
            { value: missing, color: 'var(--inv-muted)' }
        ];
        var arcs = '';
        if (!total) {
            arcs = '<circle cx="84" cy="84" r="' + radius + '" fill="none" stroke="var(--inv-border)" stroke-width="14"></circle>';
        } else {
            parts.forEach(function (part) {
                if (!part.value) return;
                var len = (part.value / total) * c;
                arcs += '<circle cx="84" cy="84" r="' + radius + '" fill="none" stroke="' + part.color + '" stroke-width="14" stroke-dasharray="' + len + ' ' + (c - len) + '" stroke-dashoffset="' + (-offset) + '" stroke-linecap="butt"></circle>';
                offset += len;
            });
        }
        function pct(value) { return total ? ((value / total) * 100).toFixed(1) + '%' : '0%'; }
        document.getElementById('idbHealth').innerHTML =
            '<svg class="idb-donut" viewBox="0 0 168 168">' + arcs + '<text x="84" y="80" text-anchor="middle" font-size="22" font-weight="650" fill="var(--inv-text)">' + total + '</text><text x="84" y="100" text-anchor="middle" font-size="11" fill="var(--inv-muted)">Items</text></svg>' +
            '<div class="idb-health-list">' +
            '<div><b style="background:var(--inv-emerald)"></b><span>In Stock</span><strong>' + healthy + '</strong><em>' + pct(healthy) + '</em></div>' +
            '<div><b style="background:var(--inv-amber)"></b><span>Low</span><strong>' + low + '</strong><em>' + pct(low) + '</em></div>' +
            '<div><b style="background:var(--inv-violet)"></b><span>Critical</span><strong>' + critical + '</strong><em>' + pct(critical) + '</em></div>' +
            '<div><b style="background:var(--inv-red)"></b><span>Out of Stock</span><strong>' + out + '</strong><em>' + pct(out) + '</em></div>' +
            '<div><b style="background:var(--inv-muted)"></b><span>Rule Missing</span><strong>' + missing + '</strong><em>' + pct(missing) + '</em></div>' +
            '</div>';
    }
    function renderCategories(rows, canMasters) {
        var host = document.getElementById('idbCategories');
        var card = document.getElementById('idbCategoryCard');
        rows = Array.isArray(rows) ? rows : [];
        card.hidden = !rows.length && !(state.data && state.data.capabilities && state.data.capabilities.stock);
        if (!rows.length) {
            host.innerHTML = '<div class="idb-empty">No category stock yet.</div>';
        } else {
            var max = rows.reduce(function (carry, row) { return Math.max(carry, Number(row.count || 0)); }, 1);
            var sum = rows.reduce(function (carry, row) { return carry + Number(row.count || 0); }, 0);
            host.innerHTML = rows.map(function (row) {
                var count = Number(row.count || 0);
                var width = Math.max(6, (count / max) * 100);
                var share = sum ? Math.round((count / sum) * 1000) / 10 : 0;
                return '<div class="idb-cat"><span class="idb-cat-icon"><i data-lucide="boxes"></i></span><div><strong>' + esc(row.name) + '</strong><small>' + count + ' items</small><div class="idb-bar"><span style="width:' + width + '%"></span></div></div><strong>' + share + '%</strong></div>';
            }).join('');
        }
        document.getElementById('idbCategoryAll').onclick = function () {
            openPage(canMasters ? 'item-masters' : 'warehouse-stock');
        };
    }
    function renderSide(data) {
        var reports = Array.isArray(data.quick_reports) ? data.quick_reports : [];
        var links = reports.length ? reports : (Array.isArray(data.work_links) ? data.work_links : []);
        var title = document.getElementById('idbSideTitle');
        var hint = document.getElementById('idbSideHint');
        if (reports.length) {
            title.textContent = 'Quick Reports';
            hint.textContent = 'Reports for this branch.';
        } else {
            title.textContent = 'Your Work';
            hint.textContent = 'Pages this role can open.';
        }
        var host = document.getElementById('idbSideLinks');
        if (!links.length) {
            host.innerHTML = '<div class="idb-empty">No extra shortcuts for this role.</div>';
            return;
        }
        host.innerHTML = links.map(function (link) {
            return '<button type="button" data-page="' + esc(link.page) + '"><i data-lucide="' + esc(link.icon || 'arrow-up-right') + '"></i><span>' + esc(link.label) + '</span><i data-lucide="chevron-right"></i></button>';
        }).join('');
    }
    function renderActivity(data) {
        var host = document.getElementById('idbActivity');
        var rows = Array.isArray(data.activity_rows) ? data.activity_rows : [];
        var stock = data.capabilities && data.capabilities.stock;
        document.getElementById('idbActivityAll').onclick = function () { openPage(stock ? 'stock-ledger' : 'requests'); };
        document.getElementById('idbActivityHint').textContent = stock ? 'Latest inventory movements.' : 'Latest request activity.';
        if (rows.length) {
            host.innerHTML = '<div class="idb-table-wrap"><table class="idb-table"><thead><tr><th>Date & Time</th><th>Reference</th><th>Type</th><th>Item</th><th>Quantity</th><th>Warehouse / Location</th><th>User</th></tr></thead><tbody>' +
                rows.map(function (row) {
                    var dir = row.direction === 'in' ? 'in' : 'out';
                    return '<tr><td>' + esc(row.when) + '</td><td>' + esc(row.reference) + '</td><td><span class="idb-pill ' + dir + '">' + esc(row.type) + '</span></td><td class="idb-item">' + esc(row.item) + '<small>' + esc(row.code) + '</small></td><td class="idb-qty ' + dir + '">' + esc(row.quantity) + '</td><td>' + esc(row.place) + '</td><td>' + esc(row.user) + '</td></tr>';
                }).join('') + '</tbody></table></div>';
            return;
        }
        var events = Array.isArray(data.activities) ? data.activities : [];
        if (!events.length) {
            host.innerHTML = '<div class="idb-empty">No recent activity in this branch.</div>';
            return;
        }
        host.innerHTML = '<div class="idb-table-wrap"><table class="idb-table"><thead><tr><th>When</th><th>Activity</th><th>User</th></tr></thead><tbody>' +
            events.map(function (row) {
                return '<tr><td>' + esc(row.at || '') + '</td><td>' + esc(row.action || row.title || '') + '</td><td>' + esc(row.who || '') + '</td></tr>';
            }).join('') + '</tbody></table></div>';
    }
    function paint(data) {
        state.data = data || {};
        var meta = state.data.meta || {};
        var caps = state.data.capabilities || {};
        document.getElementById('idbTitle').textContent = 'Welcome back, ' + firstName(meta.display_name);
        document.getElementById('idbSubtitle').textContent = subtitle(meta.dashboard_variant) + (meta.role_name ? ' · ' + meta.role_name : '');
        renderActions(state.data.header_actions);
        renderMetrics(state.data.kpis);
        document.getElementById('idbStockRow').hidden = !caps.stock;
        document.getElementById('idbHealthCard').hidden = !caps.stock;
        document.getElementById('idbCategoryCard').hidden = !caps.stock;
        renderPlanning(state.data.planning, !!caps.stock);
        if (caps.stock) {
            renderChart();
            renderHealth(state.data.health);
            renderCategories(state.data.categories, !!caps.masters);
        }
        renderSide(state.data);
        renderActivity(state.data);
        icons();
    }
    function load() {
        var params = new URLSearchParams(window.location.search || '');
        params.delete('page');
        var query = params.toString();
        var url = root.getAttribute('data-dashboard-api') + (query ? '?' + query : '');
        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            .then(function (response) { return response.json(); })
            .then(function (payload) {
                var data = payload && payload.data ? payload.data : payload;
                if (!data || data.success === false) throw new Error((data && data.message) || 'Unable to load the dashboard.');
                paint(data);
            })
            .catch(function (error) {
                document.getElementById('idbSubtitle').textContent = error.message || 'Unable to load the dashboard.';
            });
    }
    root.addEventListener('click', function (event) {
        var refresh = event.target.closest('[data-refresh]');
        if (refresh) { load(); return; }
        var range = event.target.closest('[data-days]');
        if (range) {
            state.days = Number(range.getAttribute('data-days')) || 7;
            root.querySelectorAll('.idb-range').forEach(function (button) { button.classList.toggle('is-active', button === range); });
            renderChart();
            return;
        }
        var page = event.target.closest('[data-page]');
        if (page) openPage(page.getAttribute('data-page'));
    });
    load();
    icons();
})();
</script>
