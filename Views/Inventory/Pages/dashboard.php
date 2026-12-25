<?php
/**
 * Inventory Dashboard - Dynamic / role-aware
 * Replace: app/Views/Inventory/Pages/dashboard.php
 * Requires API: GET api/v1/inventory/dashboard/overview
 */
$dashboardApiUrl = site_url('api/v1/inventory/dashboard/overview');
?>

<div class="inv-dash-page" id="inventoryDashboardPage" data-dashboard-api="<?= esc($dashboardApiUrl); ?>">
    <style>
        .inv-dash-page,
        .inv-dash-page * { box-sizing: border-box; }

        .inv-dash-page {
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
            display: grid;
            gap: 16px;
            color: var(--inv-text);
        }

        .inv-dash-page svg { width: 17px; height: 17px; flex: 0 0 auto; }

        .dash-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 14px;
            min-width: 0;
        }

        .dash-title-block { min-width: 0; }
        .dash-title-row { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; min-width: 0; }
        .dash-title-row h2 { margin: 0; font-size: 22px; line-height: 1.18; font-weight: 600; letter-spacing: -0.02em; color: var(--inv-text); }
        .dash-title-block p { margin: 6px 0 0; max-width: 780px; font-size: 13px; line-height: 1.55; font-weight: 500; color: var(--inv-muted); }
        .dash-meta-row { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-top: 10px; }

        .dash-actions { display: flex; align-items: center; justify-content: flex-end; flex-wrap: wrap; gap: 8px; min-width: 0; }

        .dash-btn {
            min-height: 36px;
            border: 1px solid var(--inv-control-border);
            border-radius: var(--inv-radius-sm);
            padding: 8px 11px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            background: var(--inv-surface);
            color: var(--inv-text-soft);
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
            white-space: nowrap;
            transition: background var(--inv-transition), border-color var(--inv-transition), color var(--inv-transition), transform var(--inv-transition);
        }

        .dash-btn:hover { background: var(--inv-primary-soft); border-color: var(--inv-border-strong); color: var(--inv-text); transform: translateY(-1px); }
        .dash-btn.primary { background: var(--inv-primary); border-color: var(--inv-primary); color: var(--inv-surface); }
        html[data-theme="dark"] .dash-btn.primary { color: #111827; }

        .dash-chip {
            min-height: 26px;
            border-radius: var(--inv-radius-xs);
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 8px;
            border: 1px solid var(--inv-border);
            background: var(--inv-surface);
            color: var(--inv-muted);
            font-size: 12px;
            line-height: 1;
            font-weight: 500;
            white-space: nowrap;
        }
        .dash-chip.strong { color: var(--inv-text-soft); }

        .dash-kpis { width: 100%; min-width: 0; display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; align-items: stretch; }
        .dash-kpi {
            min-width: 0;
            min-height: 112px;
            height: 100%;
            background: var(--inv-surface);
            border: 1px solid var(--inv-border);
            border-radius: var(--inv-radius-md);
            box-shadow: var(--inv-shadow-sm);
            padding: 15px;
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 12px;
            overflow: hidden;
            position: relative;
        }
        .dash-kpi::before { content: ""; position: absolute; left: 0; top: 14px; bottom: 14px; width: 3px; border-radius: 0 var(--inv-radius-pill) var(--inv-radius-pill) 0; background: var(--dash-tone, var(--inv-slate)); }
        .dash-kpi-label { display: block; font-size: 11px; font-weight: 600; letter-spacing: 0.04em; text-transform: uppercase; color: var(--inv-muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .dash-kpi-value { display: block; margin-top: 12px; font-size: 27px; line-height: 1; font-weight: 600; letter-spacing: -0.03em; color: var(--inv-text); }
        .dash-kpi-hint { margin-top: 10px; display: flex; align-items: center; gap: 6px; min-width: 0; color: var(--inv-muted); font-size: 12px; font-weight: 500; }
        .dash-kpi-hint span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .dash-kpi-trend { margin-top: 8px; display: inline-flex; max-width: 100%; color: var(--dash-tone, var(--inv-slate)); background: var(--dash-soft, var(--inv-slate-soft)); border-radius: var(--inv-radius-xs); padding: 4px 7px; font-size: 11px; font-weight: 600; white-space: nowrap; }

        .dash-icon { width: 38px; height: 38px; border-radius: var(--inv-radius-sm); display: inline-flex; align-items: center; justify-content: center; color: var(--dash-tone, var(--inv-slate)); background: var(--dash-soft, var(--inv-slate-soft)); flex: 0 0 auto; }
        .tone-blue { --dash-tone: var(--inv-blue); --dash-soft: var(--inv-blue-soft); }
        .tone-emerald { --dash-tone: var(--inv-emerald); --dash-soft: var(--inv-emerald-soft); }
        .tone-amber { --dash-tone: var(--inv-amber); --dash-soft: var(--inv-amber-soft); }
        .tone-red { --dash-tone: var(--inv-red); --dash-soft: var(--inv-red-soft); }
        .tone-violet { --dash-tone: var(--inv-violet); --dash-soft: var(--inv-violet-soft); }
        .tone-cyan { --dash-tone: var(--inv-cyan); --dash-soft: var(--inv-cyan-soft); }
        .tone-orange { --dash-tone: var(--inv-orange, #ea580c); --dash-soft: var(--inv-orange-soft, #fff7ed); }
        .tone-slate { --dash-tone: var(--inv-slate); --dash-soft: var(--inv-slate-soft); }

        .dash-grid-main { display: grid; grid-template-columns: minmax(0, 1.7fr) minmax(300px, 0.8fr); gap: 14px; min-width: 0; }
        .dash-grid-bottom { display: grid; grid-template-columns: minmax(0, 1.35fr) minmax(300px, 0.9fr); gap: 14px; min-width: 0; }

        .dash-card { min-width: 0; background: var(--inv-surface); border: 1px solid var(--inv-border); border-radius: var(--inv-radius-md); box-shadow: var(--inv-shadow-sm); overflow: hidden; }
        .dash-card-head { min-width: 0; padding: 14px 16px; border-bottom: 1px solid var(--inv-border); display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; }
        .dash-card-title { min-width: 0; }
        .dash-card-title h3 { margin: 0; color: var(--inv-text); font-size: 15px; font-weight: 600; line-height: 1.25; }
        .dash-card-title p { margin: 4px 0 0; color: var(--inv-muted); font-size: 12.5px; font-weight: 500; line-height: 1.45; }
        .dash-card-actions { display: flex; align-items: center; justify-content: flex-end; gap: 8px; flex-wrap: wrap; flex: 0 0 auto; }
        .dash-card-body { padding: 16px; min-width: 0; }

        .dash-chart { height: 230px; display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); align-items: end; gap: 12px; padding: 8px 4px 0; min-width: 0; }
        .dash-chart-day { min-width: 0; height: 100%; display: grid; grid-template-rows: 1fr auto; gap: 8px; align-items: end; justify-items: center; }
        .dash-bars { height: 100%; display: flex; align-items: flex-end; justify-content: center; gap: 5px; width: 100%; }
        .dash-bar { width: min(15px, 35%); min-height: 8px; border-radius: var(--inv-radius-xs) var(--inv-radius-xs) 0 0; background: var(--inv-slate); }
        .dash-bar.in { background: var(--inv-emerald); }
        .dash-bar.out { background: var(--inv-red); }
        .dash-chart-day small { color: var(--inv-muted); font-size: 11px; font-weight: 600; }
        .dash-legend { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; color: var(--inv-muted); font-size: 12px; font-weight: 500; }
        .dash-legend span { display: inline-flex; align-items: center; gap: 6px; }
        .dash-dot { width: 9px; height: 9px; border-radius: var(--inv-radius-xs); display: inline-block; background: var(--dash-tone, var(--inv-slate)); }

        .dash-list { list-style: none; margin: 0; padding: 0; max-height: 336px; overflow-y: auto; overflow-x: hidden; }
        .dash-list-item { min-width: 0; padding: 12px 16px; display: grid; grid-template-columns: auto minmax(0, 1fr) auto; align-items: center; gap: 12px; border-bottom: 1px solid var(--inv-border); cursor: pointer; }
        .dash-list-item:hover { background: var(--inv-surface-soft); }
        .dash-list-item:last-child { border-bottom: 0; }
        .dash-list-main { min-width: 0; }
        .dash-list-title { color: var(--inv-text); font-size: 13px; font-weight: 600; line-height: 1.35; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .dash-list-meta { margin-top: 3px; color: var(--inv-muted); display: flex; align-items: center; flex-wrap: wrap; gap: 6px; font-size: 11.5px; font-weight: 500; }
        .dash-status { max-width: 120px; min-height: 24px; border-radius: var(--inv-radius-xs); display: inline-flex; align-items: center; justify-content: center; padding: 4px 8px; color: var(--dash-tone, var(--inv-slate)); background: var(--dash-soft, var(--inv-slate-soft)); font-size: 11.5px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

        .dash-activity-list { max-height: 360px; overflow-y: auto; overflow-x: hidden; }
        .dash-activity-item { display: flex; align-items: flex-start; gap: 12px; padding: 13px 16px; border-bottom: 1px solid var(--inv-border); min-width: 0; cursor: pointer; transition: background var(--inv-transition); }
        .dash-activity-item:hover { background: var(--inv-surface-soft); }
        .dash-activity-item:last-child { border-bottom: 0; }
        .dash-activity-copy { min-width: 0; flex: 1; }
        .dash-activity-copy p { margin: 0; color: var(--inv-text-soft); font-size: 13px; line-height: 1.45; font-weight: 500; }
        .dash-activity-copy p strong { color: var(--inv-text); font-weight: 600; }
        .dash-activity-copy small { display: block; margin-top: 4px; color: var(--inv-muted); font-size: 11.5px; font-weight: 500; }

        .dash-actions-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        .dash-action-card { min-width: 0; border: 1px solid var(--inv-border); border-radius: var(--inv-radius-md); background: var(--inv-surface); padding: 12px; text-align: left; display: grid; gap: 10px; color: var(--inv-text); text-decoration: none; transition: background var(--inv-transition), border-color var(--inv-transition), transform var(--inv-transition); }
        .dash-action-card:hover { background: var(--inv-primary-soft); border-color: var(--inv-border-strong); transform: translateY(-1px); }
        .dash-action-card span:last-child { min-width: 0; color: var(--inv-text); font-size: 12.5px; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

        .dash-health-note { margin-top: 12px; display: flex; align-items: flex-start; gap: 8px; border: 1px solid var(--inv-border); border-radius: var(--inv-radius-md); background: var(--inv-surface-soft); padding: 11px; color: var(--inv-muted); font-size: 12px; font-weight: 500; line-height: 1.45; }
        .dash-alert-list { display: grid; gap: 8px; margin-top: 12px; }
        .dash-alert { display: flex; align-items: flex-start; gap: 8px; border: 1px solid var(--inv-border); border-radius: var(--inv-radius-md); background: var(--inv-surface-soft); padding: 10px; min-width: 0; }
        .dash-alert strong { display: block; color: var(--inv-text); font-size: 12.5px; font-weight: 600; }
        .dash-alert span { display: block; color: var(--inv-muted); font-size: 11.5px; font-weight: 500; margin-top: 3px; line-height: 1.45; }

        .dash-task-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; align-items: stretch; }
        .dash-task { min-width: 0; min-height: 78px; height: 100%; border: 1px solid var(--inv-border); border-radius: var(--inv-radius-md); background: var(--inv-surface); padding: 12px; display: flex; align-items: center; justify-content: space-between; gap: 10px; cursor: pointer; }
        .dash-task:hover { background: var(--inv-surface-soft); }
        .dash-task strong { display: block; font-size: 20px; line-height: 1; font-weight: 600; letter-spacing: -0.02em; color: var(--inv-text); }
        .dash-task span { display: block; margin-top: 6px; color: var(--inv-muted); font-size: 12px; font-weight: 500; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

        .dash-warehouse-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); min-width: 0; }
        .dash-warehouse { min-width: 0; padding: 15px; border-right: 1px solid var(--inv-border); border-bottom: 1px solid var(--inv-border); }
        .dash-warehouse-top { min-width: 0; display: flex; align-items: center; gap: 9px; }
        .dash-warehouse-name { min-width: 0; }
        .dash-warehouse-name strong { display: block; color: var(--inv-text); font-size: 13px; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .dash-warehouse-name span { display: block; margin-top: 2px; color: var(--inv-muted); font-size: 11px; font-weight: 500; }
        .dash-warehouse-stats { display: grid; gap: 9px; margin-top: 13px; }
        .dash-warehouse-stat { display: flex; align-items: center; justify-content: space-between; gap: 8px; min-width: 0; color: var(--inv-muted); font-size: 11.5px; font-weight: 500; }
        .dash-warehouse-stat strong { color: var(--inv-text); font-weight: 600; white-space: nowrap; }

        .dash-empty { padding: 28px 16px; text-align: center; color: var(--inv-muted); font-size: 13px; font-weight: 500; display: grid; place-items: center; gap: 8px; }
        .dash-skeleton { min-height: 96px; border-radius: var(--inv-radius-md); background: linear-gradient(90deg, var(--inv-surface), var(--inv-surface-soft), var(--inv-surface)); border: 1px solid var(--inv-border); animation: dashPulse 1.2s infinite ease-in-out; }
        @keyframes dashPulse { 0%, 100% { opacity: .62; } 50% { opacity: 1; } }

        .dash-drawer-overlay { position: fixed; inset: 0; z-index: 6000; opacity: 0; pointer-events: none; background: rgba(16, 24, 40, 0.42); transition: opacity var(--inv-transition); }
        .dash-drawer-overlay.open { opacity: 1; pointer-events: auto; }
        .dash-drawer { position: fixed; top: 0; right: 0; bottom: 0; width: min(480px, 100vw); z-index: 6001; background: var(--inv-surface); border-left: 1px solid var(--inv-border); box-shadow: var(--inv-shadow-lg); transform: translateX(104%); transition: transform var(--inv-transition-slow); display: flex; flex-direction: column; overflow: hidden; }
        .dash-drawer.open { transform: translateX(0); }
        .dash-drawer-head { padding: 16px; border-bottom: 1px solid var(--inv-border); display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; }
        .dash-drawer-head h3 { margin: 0; color: var(--inv-text); font-size: 16px; font-weight: 600; }
        .dash-drawer-head p { margin: 4px 0 0; color: var(--inv-muted); font-size: 12px; font-weight: 500; }
        .dash-drawer-body { flex: 1; min-height: 0; overflow-y: auto; overflow-x: hidden; padding: 16px; display: grid; gap: 12px; align-content: start; }
        .dash-close { width: 34px; height: 34px; border: 1px solid var(--inv-control-border); border-radius: var(--inv-radius-sm); display: inline-flex; align-items: center; justify-content: center; background: var(--inv-surface); color: var(--inv-muted); }
        .dash-mini-card { border: 1px solid var(--inv-border); border-radius: var(--inv-radius-md); background: var(--inv-surface-soft); padding: 12px; min-width: 0; }
        .dash-mini-card strong { display: block; color: var(--inv-text); font-size: 13px; font-weight: 600; margin-bottom: 5px; }
        .dash-mini-card p { margin: 0; color: var(--inv-muted); font-size: 12px; font-weight: 500; line-height: 1.5; }

        .dash-toast-wrap { position: fixed; right: 18px; bottom: 18px; z-index: 7000; display: grid; gap: 8px; pointer-events: none; }
        .dash-toast { min-width: min(340px, calc(100vw - 28px)); border: 1px solid var(--inv-border); border-radius: var(--inv-radius-md); background: var(--inv-surface); box-shadow: var(--inv-shadow-md); color: var(--inv-text-soft); padding: 11px 12px; display: flex; align-items: center; gap: 9px; font-size: 13px; font-weight: 500; animation: dashToastIn 180ms ease; }
        @keyframes dashToastIn { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }

        @media (max-width: 1280px) { .dash-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } .dash-task-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 1040px) { .dash-head { flex-direction: column; } .dash-actions { justify-content: flex-start; width: 100%; } .dash-grid-main, .dash-grid-bottom { grid-template-columns: 1fr; } }
        @media (max-width: 680px) { .inv-dash-page { gap: 12px; } .dash-title-row h2 { font-size: 19px; } .dash-kpis, .dash-task-grid, .dash-warehouse-grid { grid-template-columns: 1fr; } .dash-actions-grid { grid-template-columns: 1fr; } .dash-card-head { flex-direction: column; align-items: stretch; } .dash-card-actions { justify-content: flex-start; } .dash-chart { height: 180px; gap: 8px; } .dash-list-item { grid-template-columns: auto minmax(0, 1fr); } .dash-list-item .dash-status { grid-column: 2; justify-self: start; } .dash-btn { width: 100%; } }
    </style>

    <div class="dash-head">
        <div class="dash-title-block">
            <div class="dash-title-row">
                <h2 id="dashTitle">Inventory Dashboard</h2>
                <span class="dash-chip strong" id="dashRoleChip"><i data-lucide="shield-check"></i> Loading role</span>
                <span class="dash-chip" id="dashUpdatedChip"><i data-lucide="clock"></i> Loading</span>
            </div>
            <p id="dashSubtitle">Loading your role-aware inventory overview.</p>
            <div class="dash-meta-row" id="dashMetaRow"></div>
        </div>

        <div class="dash-actions" id="dashHeaderActions">
            <button class="dash-btn" type="button" data-dash-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
        </div>
    </div>

    <div class="dash-kpis" id="dashKpis">
        <div class="dash-skeleton"></div><div class="dash-skeleton"></div><div class="dash-skeleton"></div><div class="dash-skeleton"></div>
    </div>

    <div class="dash-grid-main">
        <section class="dash-card" data-section="movement">
            <div class="dash-card-head">
                <div class="dash-card-title">
                    <h3>Stock movement — last 7 days</h3>
                    <p>Stock In vs Stock Out quantity trend in your permitted scope.</p>
                </div>
                <div class="dash-card-actions dash-legend">
                    <span class="tone-emerald"><i class="dash-dot"></i> Stock In</span>
                    <span class="tone-red"><i class="dash-dot"></i> Stock Out</span>
                </div>
            </div>
            <div class="dash-card-body">
                <div class="dash-chart" id="dashMovementChart" aria-label="Stock movement chart"></div>
            </div>
        </section>

        <section class="dash-card" data-section="approvals">
            <div class="dash-card-head">
                <div class="dash-card-title">
                    <h3 id="dashApprovalTitle">Approval queue</h3>
                    <p id="dashApprovalSubtitle">Items awaiting review before posting or fulfillment.</p>
                </div>
                <div class="dash-card-actions">
                    <button class="dash-btn" type="button" data-dash-page="requests"><i data-lucide="external-link"></i> View all</button>
                </div>
            </div>
            <ul class="dash-list" id="dashApprovalList"></ul>
        </section>
    </div>

    <div class="dash-task-grid" id="dashTaskGrid"></div>

    <div class="dash-grid-bottom">
        <section class="dash-card" data-section="activity">
            <div class="dash-card-head">
                <div class="dash-card-title">
                    <h3>Recent activity</h3>
                    <p>Latest operational events from stock control, requests, rules and logistics.</p>
                </div>
            </div>
            <div class="dash-activity-list" id="dashActivityList"></div>
        </section>

        <section class="dash-card" data-section="quick_actions">
            <div class="dash-card-head">
                <div class="dash-card-title">
                    <h3>Quick actions</h3>
                    <p>Shortcuts are shown based on the current user permissions.</p>
                </div>
            </div>
            <div class="dash-card-body">
                <div class="dash-actions-grid" id="dashQuickActions"></div>
                <div class="dash-alert-list" id="dashAlertList"></div>
            </div>
        </section>
    </div>

    <section class="dash-card" data-section="warehouse_pulse">
        <div class="dash-card-head">
            <div class="dash-card-title">
                <h3>Warehouse pulse</h3>
                <p>Stock health, availability and low-stock pressure across permitted warehouses.</p>
            </div>
            <div class="dash-card-actions">
                <button class="dash-btn" type="button" data-dash-page="warehouse-stock-report"><i data-lucide="warehouse"></i> Warehouse Report</button>
            </div>
        </div>
        <div class="dash-warehouse-grid" id="dashWarehouseGrid"></div>
    </section>

    <div class="dash-drawer-overlay" id="dashDrawerOverlay"></div>
    <aside class="dash-drawer" id="dashDrawer" aria-hidden="true">
        <div class="dash-drawer-head">
            <div>
                <h3 id="dashDrawerTitle">Dashboard detail</h3>
                <p id="dashDrawerSubtitle">Selected operational context</p>
            </div>
            <button type="button" class="dash-close" id="dashDrawerClose" aria-label="Close"><i data-lucide="x"></i></button>
        </div>
        <div class="dash-drawer-body" id="dashDrawerBody"></div>
    </aside>

    <div class="dash-toast-wrap" id="dashToastWrap"></div>

    <script>
        (function () {
            var root = document.getElementById('inventoryDashboardPage');
            if (!root || root.getAttribute('data-bound') === '1') return;
            root.setAttribute('data-bound', '1');

            var apiUrl = root.getAttribute('data-dashboard-api') || '';
            var state = { data: null };

            function icons() {
                if (window.lucide && typeof window.lucide.createIcons === 'function') {
                    window.lucide.createIcons();
                }
            }

            function escapeHtml(value) {
                return String(value == null ? '' : value).replace(/[&<>"']/g, function (m) {
                    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[m];
                });
            }

            function safeTone(tone) {
                tone = String(tone || 'slate').toLowerCase();
                return ['blue', 'emerald', 'amber', 'red', 'violet', 'cyan', 'orange', 'slate'].indexOf(tone) >= 0 ? tone : 'slate';
            }

            function byId(id) { return document.getElementById(id); }

            function toast(message, icon) {
                var wrap = byId('dashToastWrap');
                if (!wrap) return;
                var el = document.createElement('div');
                el.className = 'dash-toast';
                el.innerHTML = '<i data-lucide="' + escapeHtml(icon || 'check-circle-2') + '"></i><span>' + escapeHtml(message) + '</span>';
                wrap.appendChild(el);
                icons();
                window.setTimeout(function () { el.remove(); }, 2600);
            }

            function buildApiUrl() {
                var params = new URLSearchParams(window.location.search || '');
                params.delete('page');
                var query = params.toString();
                return apiUrl + (query ? '?' + query : '');
            }

            function navigateToPage(page) {
                if (!page) return;
                var params = new URLSearchParams(window.location.search || '');
                params.set('page', page);
                window.location.search = params.toString();
            }

            function renderEmpty(icon, text) {
                return '<div class="dash-empty"><i data-lucide="' + escapeHtml(icon || 'inbox') + '"></i><span>' + escapeHtml(text || 'No data found.') + '</span></div>';
            }

            function renderHeader(data) {
                var meta = data.meta || {};
                var variant = String(meta.dashboard_variant || 'admin').replace(/_/g, ' ');
                var title = byId('dashTitle');
                var subtitle = byId('dashSubtitle');
                var roleChip = byId('dashRoleChip');
                var updatedChip = byId('dashUpdatedChip');
                var metaRow = byId('dashMetaRow');

                if (title) title.textContent = 'Inventory Dashboard';
                if (subtitle) {
                    subtitle.textContent = roleSubtitle(meta.dashboard_variant || 'admin');
                }
                if (roleChip) {
                    roleChip.innerHTML = '<i data-lucide="shield-check"></i> ' + escapeHtml(meta.role_name || variant || 'Inventory User');
                }
                if (updatedChip) {
                    updatedChip.innerHTML = '<i data-lucide="clock"></i> Updated ' + escapeHtml(meta.generated_at || 'just now');
                }
                if (metaRow) {
                    metaRow.innerHTML = '' +
                        '<span class="dash-chip"><i data-lucide="building-2"></i> Brand #' + escapeHtml(meta.brand_id || 1) + '</span>' +
                        '<span class="dash-chip"><i data-lucide="git-branch"></i> ' + escapeHtml(meta.scope_label || 'Current branch') + '</span>' +
                        '<span class="dash-chip"><i data-lucide="user-cog"></i> ' + escapeHtml(meta.access_level || 'admin') + '</span>';
                }

                var actions = Array.isArray(data.quick_actions) ? data.quick_actions.slice(0, 4) : [];
                var headActions = byId('dashHeaderActions');
                if (headActions) {
                    var html = actions.map(function (action, index) {
                        return '<button class="dash-btn ' + (index === 0 ? 'primary' : '') + '" type="button" data-dash-page="' + escapeHtml(action.page || '') + '"><i data-lucide="' + escapeHtml(action.icon || 'external-link') + '"></i> ' + escapeHtml(action.label || 'Open') + '</button>';
                    }).join('');
                    html += '<button class="dash-btn" type="button" data-dash-refresh><i data-lucide="refresh-cw"></i> Refresh</button>';
                    headActions.innerHTML = html;
                }
            }

            function roleSubtitle(variant) {
                var map = {
                    admin: 'Full operational overview across stock value, requests, approvals, movement, rules and warehouse health.',
                    warehouse_manager: 'Warehouse-focused dashboard for stock availability, receiving, dispatch, approvals and exceptions.',
                    operator: 'Daily work dashboard for stock-in, stock-out, receiving, dispatch and physical count activity.',
                    requester: 'Request tracking dashboard showing your requests, approvals, reservations and fulfillment status.',
                    auditor: 'Read-only control dashboard for stock history, valuation, adjustments, reports and audit visibility.',
                    logistics: 'Logistics dashboard for inbound deliveries, outbound dispatch, gate passes and proof of delivery.'
                };
                return map[variant] || map.admin;
            }

            function renderKpis(kpis) {
                var el = byId('dashKpis');
                if (!el) return;
                if (!Array.isArray(kpis) || !kpis.length) {
                    el.innerHTML = '<div class="dash-card">' + renderEmpty('bar-chart-3', 'No KPI data available.') + '</div>';
                    return;
                }
                el.innerHTML = kpis.map(function (kpi) {
                    var tone = safeTone(kpi.tone);
                    return '<div class="dash-kpi tone-' + tone + '">' +
                        '<div><span class="dash-kpi-label">' + escapeHtml(kpi.label) + '</span>' +
                        '<strong class="dash-kpi-value">' + escapeHtml(kpi.value) + '</strong>' +
                        '<div class="dash-kpi-hint"><i data-lucide="info"></i><span>' + escapeHtml(kpi.hint) + '</span></div>' +
                        '<span class="dash-kpi-trend">' + escapeHtml(kpi.trend) + '</span></div>' +
                        '<span class="dash-icon"><i data-lucide="' + escapeHtml(kpi.icon || 'activity') + '"></i></span>' +
                        '</div>';
                }).join('');
            }

            function renderMovement(rows) {
                var el = byId('dashMovementChart');
                if (!el) return;
                rows = Array.isArray(rows) ? rows : [];
                if (!rows.length) {
                    el.innerHTML = renderEmpty('activity', 'No movement data available.');
                    return;
                }
                var max = rows.reduce(function (carry, row) {
                    return Math.max(carry, Number(row.in || 0), Number(row.out || 0));
                }, 1);
                el.innerHTML = rows.map(function (row) {
                    var inH = Math.max(8, Math.round((Number(row.in || 0) / max) * 100));
                    var outH = Math.max(8, Math.round((Number(row.out || 0) / max) * 100));
                    return '<div class="dash-chart-day">' +
                        '<div class="dash-bars">' +
                        '<span class="dash-bar in" style="height:' + inH + '%" title="Stock In ' + escapeHtml(row.in || 0) + '"></span>' +
                        '<span class="dash-bar out" style="height:' + outH + '%" title="Stock Out ' + escapeHtml(row.out || 0) + '"></span>' +
                        '</div><small>' + escapeHtml(row.day || '') + '</small></div>';
                }).join('');
            }

            function renderApprovals(rows) {
                var el = byId('dashApprovalList');
                if (!el) return;
                rows = Array.isArray(rows) ? rows : [];
                if (!rows.length) {
                    el.innerHTML = renderEmpty('check-circle-2', 'No pending approval items in your scope.');
                    return;
                }
                el.innerHTML = rows.map(function (row) {
                    var tone = safeTone(row.tone);
                    var priorityTone = String(row.priority || '').toLowerCase() === 'high' ? 'red' : 'amber';
                    return '<li class="dash-list-item" data-dash-drawer="' + escapeHtml(row.ref || '') + '" data-title="' + escapeHtml(row.title || '') + '" data-subtitle="' + escapeHtml(row.subtitle || row.type || '') + '">' +
                        '<span class="dash-icon tone-' + tone + '"><i data-lucide="' + escapeHtml(row.icon || 'clipboard-list') + '"></i></span>' +
                        '<div class="dash-list-main"><div class="dash-list-title">' + escapeHtml(row.title || '') + '</div>' +
                        '<div class="dash-list-meta"><span>' + escapeHtml(row.ref || '') + '</span><span>·</span><span>' + escapeHtml(row.type || '') + '</span><span>·</span><span>' + escapeHtml(row.value || '') + '</span></div></div>' +
                        '<span class="dash-status tone-' + priorityTone + '">' + escapeHtml(row.priority || 'Normal') + '</span></li>';
                }).join('');
            }

            function renderTasks(rows) {
                var el = byId('dashTaskGrid');
                if (!el) return;
                rows = Array.isArray(rows) ? rows : [];
                if (!rows.length) {
                    el.innerHTML = '<section class="dash-card">' + renderEmpty('clipboard-check', 'No dashboard tasks available.') + '</section>';
                    return;
                }
                el.innerHTML = rows.map(function (task) {
                    var tone = safeTone(task.tone);
                    return '<div class="dash-task" data-dash-page="' + escapeHtml(task.page || '') + '">' +
                        '<div style="min-width:0"><strong>' + escapeHtml(task.count || 0) + '</strong><span>' + escapeHtml(task.label || '') + ' · ' + escapeHtml(task.meta || '') + '</span></div>' +
                        '<span class="dash-icon tone-' + tone + '"><i data-lucide="' + escapeHtml(task.icon || 'clipboard-check') + '"></i></span>' +
                        '</div>';
                }).join('');
            }

            function renderActivity(rows) {
                var el = byId('dashActivityList');
                if (!el) return;
                rows = Array.isArray(rows) ? rows : [];
                if (!rows.length) {
                    el.innerHTML = renderEmpty('activity', 'No recent activity found.');
                    return;
                }
                el.innerHTML = rows.map(function (row) {
                    var tone = safeTone(row.tone);
                    return '<div class="dash-activity-item" data-dash-drawer="Activity" data-title="' + escapeHtml(row.title || row.who || '') + '" data-subtitle="' + escapeHtml(row.subtitle || row.action || '') + '">' +
                        '<span class="dash-icon tone-' + tone + '"><i data-lucide="' + escapeHtml(row.icon || 'activity') + '"></i></span>' +
                        '<div class="dash-activity-copy"><p><strong>' + escapeHtml(row.who || 'System') + '</strong> ' + escapeHtml(row.action || '') + '</p><small>' + escapeHtml(row.at || '') + '</small></div>' +
                        '</div>';
                }).join('');
            }

            function renderQuickActions(rows) {
                var el = byId('dashQuickActions');
                if (!el) return;
                rows = Array.isArray(rows) ? rows : [];
                if (!rows.length) {
                    el.innerHTML = renderEmpty('mouse-pointer-click', 'No permitted quick actions.');
                    return;
                }
                el.innerHTML = rows.map(function (action) {
                    var tone = safeTone(action.tone);
                    return '<button type="button" class="dash-action-card" data-dash-page="' + escapeHtml(action.page || '') + '"><span class="dash-icon tone-' + tone + '"><i data-lucide="' + escapeHtml(action.icon || 'external-link') + '"></i></span><span>' + escapeHtml(action.label || 'Open') + '</span></button>';
                }).join('');
            }

            function renderAlerts(rows) {
                var el = byId('dashAlertList');
                if (!el) return;
                rows = Array.isArray(rows) ? rows : [];
                if (!rows.length) {
                    el.innerHTML = '<div class="dash-health-note"><i data-lucide="check-circle-2" class="tone-emerald"></i><span>No critical dashboard alerts in your current scope.</span></div>';
                    return;
                }
                el.innerHTML = rows.map(function (alert) {
                    var tone = safeTone(alert.tone);
                    return '<div class="dash-alert tone-' + tone + '"><span class="dash-icon tone-' + tone + '" style="width:30px;height:30px"><i data-lucide="alert-circle"></i></span><div><strong>' + escapeHtml(alert.title || '') + '</strong><span>' + escapeHtml(alert.message || '') + '</span></div></div>';
                }).join('');
            }

            function renderWarehouses(rows) {
                var el = byId('dashWarehouseGrid');
                if (!el) return;
                rows = Array.isArray(rows) ? rows : [];
                if (!rows.length) {
                    el.innerHTML = renderEmpty('warehouse', 'No active warehouse stock found in your scope.');
                    return;
                }
                el.innerHTML = rows.map(function (warehouse) {
                    var tone = safeTone(warehouse.tone);
                    return '<div class="dash-warehouse" data-dash-drawer="Warehouse" data-title="' + escapeHtml(warehouse.name || '') + '" data-subtitle="' + escapeHtml(warehouse.code || '') + '">' +
                        '<div class="dash-warehouse-top"><span class="dash-icon tone-blue"><i data-lucide="boxes"></i></span>' +
                        '<div class="dash-warehouse-name"><strong>' + escapeHtml(warehouse.name || 'Warehouse') + '</strong><span>' + escapeHtml(warehouse.code || '') + '</span></div></div>' +
                        '<div class="dash-warehouse-stats">' +
                        '<div class="dash-warehouse-stat"><span>Health</span><strong class="tone-' + tone + '" style="color: var(--dash-tone);">' + escapeHtml(warehouse.health || 'Healthy') + '</strong></div>' +
                        '<div class="dash-warehouse-stat"><span>On-hand</span><strong>' + escapeHtml(warehouse.onhand || 0) + '</strong></div>' +
                        '<div class="dash-warehouse-stat"><span>Available</span><strong>' + escapeHtml(warehouse.available || 0) + '</strong></div>' +
                        '<div class="dash-warehouse-stat"><span>Value</span><strong>' + escapeHtml(warehouse.value || '₹ 0') + '</strong></div>' +
                        '</div></div>';
                }).join('');
            }

            var drawer = byId('dashDrawer');
            var overlay = byId('dashDrawerOverlay');
            var closeBtn = byId('dashDrawerClose');
            var drawerTitle = byId('dashDrawerTitle');
            var drawerSubtitle = byId('dashDrawerSubtitle');
            var drawerBody = byId('dashDrawerBody');

            function openDrawer(title, subtitle) {
                if (drawerTitle) drawerTitle.textContent = title || 'Dashboard detail';
                if (drawerSubtitle) drawerSubtitle.textContent = subtitle || 'Selected operational context';
                if (drawerBody) {
                    drawerBody.innerHTML = '<div class="dash-mini-card"><strong>Context</strong><p>' + escapeHtml(subtitle || 'Selected dashboard record') + '</p></div>' +
                        '<div class="dash-mini-card"><strong>Source</strong><p>This detail is loaded from the role-aware dashboard API and respects user, branch and permission context.</p></div>';
                }
                if (drawer && overlay) {
                    drawer.classList.add('open');
                    overlay.classList.add('open');
                    drawer.setAttribute('aria-hidden', 'false');
                }
                icons();
            }

            function closeDrawer() {
                if (drawer && overlay) {
                    drawer.classList.remove('open');
                    overlay.classList.remove('open');
                    drawer.setAttribute('aria-hidden', 'true');
                }
            }

            function bindDynamicActions() {
                root.querySelectorAll('[data-dash-drawer]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        openDrawer(btn.getAttribute('data-title') || btn.getAttribute('data-dash-drawer'), btn.getAttribute('data-subtitle') || 'Dashboard context');
                    });
                });

                root.querySelectorAll('[data-dash-page]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var page = btn.getAttribute('data-dash-page') || '';
                        if (page) {
                            toast('Opening ' + page.replace(/-/g, ' ') + '...');
                            window.setTimeout(function () { navigateToPage(page); }, 250);
                        }
                    });
                });

                root.querySelectorAll('[data-dash-refresh]').forEach(function (btn) {
                    btn.addEventListener('click', function () { loadDashboard(true); });
                });
            }

            function render(data) {
                state.data = data;
                renderHeader(data);
                renderKpis(data.kpis || []);
                renderMovement(data.movement || []);
                renderApprovals(data.approvals || []);
                renderTasks(data.tasks || []);
                renderActivity(data.activities || []);
                renderQuickActions(data.quick_actions || []);
                renderAlerts(data.alerts || []);
                renderWarehouses(data.warehouses || []);
                bindDynamicActions();
                icons();
            }

            function showLoadError(message) {
                byId('dashKpis').innerHTML = '<section class="dash-card">' + renderEmpty('alert-triangle', message || 'Unable to load dashboard.') + '</section>';
                byId('dashMovementChart').innerHTML = renderEmpty('alert-triangle', 'Dashboard API failed.');
                toast(message || 'Unable to load dashboard.', 'alert-triangle');
                icons();
            }

            function loadDashboard(silent) {
                fetch(buildApiUrl(), {
                    method: 'GET',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin'
                })
                    .then(function (response) { return response.json(); })
                    .then(function (payload) {
                        if (!payload || !payload.success) {
                            throw new Error(payload && payload.message ? payload.message : 'Dashboard request failed.');
                        }
                        render(payload.data || {});
                        if (silent) toast('Dashboard refreshed.');
                    })
                    .catch(function (error) {
                        showLoadError(error.message || 'Unable to load dashboard.');
                    });
            }

            if (overlay) overlay.addEventListener('click', closeDrawer);
            if (closeBtn) closeBtn.addEventListener('click', closeDrawer);
            document.addEventListener('keydown', function (event) { if (event.key === 'Escape') closeDrawer(); });

            loadDashboard(false);
            icons();
        }());
    </script>
</div>
