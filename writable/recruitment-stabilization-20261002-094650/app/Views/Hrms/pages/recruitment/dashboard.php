<?php
/**
 * Recruitment Overview — Design 03 (Minimal Analytics)
 * V1 workflow, data-focused overview, no internal page navigation strip.
 * PHP 7.4 compatible.
 */
if (!function_exists('rd_e')) {
    function rd_e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('rd_shell_url')) {
    function rd_shell_url($slug, $tab = '')
    {
        $slug = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) $slug);
        $query = array();
        if ($tab !== '') {
            $query['tab'] = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) $tab);
        }

        return site_url('hrms/admin')
            . (!empty($query) ? ('?' . http_build_query($query)) : '')
            . '#'
            . $slug;
    }
}

$rdAccess = isset($recruitment_dashboard_access) && is_array($recruitment_dashboard_access)
    ? $recruitment_dashboard_access
    : array();
?>
<section
    class="erp-page rd3-page"
    data-recruitment-dashboard
    data-endpoint="<?= rd_e(site_url('hrms/admin/recruitment/dashboard/data')) ?>"
    data-request-url="<?= rd_e(rd_shell_url('recruitment-hiring-jobs', 'board')) ?>"
    data-jobs-url="<?= rd_e(rd_shell_url('recruitment-hiring-jobs', 'board')) ?>"
    data-candidates-url="<?= rd_e(rd_shell_url('recruitment-candidate-pipeline')) ?>"
    data-selection-url="<?= rd_e(rd_shell_url('recruitment-selection-offers')) ?>"
>
<style>
.rd3-page {
    --rd3-surface: var(--ems-surface);
    --rd3-soft: var(--ems-surface-soft);
    --rd3-control: var(--ems-control-bg);
    --rd3-hover: var(--ems-control-hover-bg);
    --rd3-text: var(--ems-text);
    --rd3-deep: var(--ems-text-deep);
    --rd3-muted: var(--ems-muted);
    --rd3-border: var(--ems-border-card);
    --rd3-border-soft: var(--ems-border-soft);
    --rd3-accent: var(--ems-purple);
    --rd3-accent-soft: var(--ems-purple-soft);
    --rd3-green: var(--ems-green);
    --rd3-green-soft: var(--ems-green-soft);
    --rd3-orange: var(--ems-orange);
    --rd3-orange-soft: var(--ems-orange-soft);
    --rd3-red: var(--ems-red);
    --rd3-red-soft: var(--ems-red-soft);
    --rd3-blue: var(--ems-blue);
    --rd3-blue-soft: var(--ems-blue-soft);
    --rd3-shadow: var(--ems-shadow-card);
    width: 100%;
    max-width: none;
    min-width: 0;
    margin: 0;
    display: grid;
    gap: 14px;
    color: var(--rd3-text);
    font-family: var(--ems-font-family, Outfit, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif);
}
.rd3-page *, .rd3-page *::before, .rd3-page *::after { box-sizing: border-box; min-width: 0; }
.rd3-page a { color: inherit; text-decoration: none; }
.rd3-page button { font: inherit; color: inherit; }
.rd3-page svg, .rd3-page i[data-lucide] { width: 16px; height: 16px; stroke-width: 2; flex: 0 0 auto; }

.rd3-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    padding: 4px 2px 2px;
}
.rd3-heading h1 {
    margin: 0;
    color: var(--rd3-deep);
    font-size: 22px;
    line-height: 1.15;
    font-weight: 650;
    letter-spacing: -.025em;
}
.rd3-heading p {
    margin: 5px 0 0;
    color: var(--rd3-muted);
    font-size: 12px;
    line-height: 1.45;
}
.rd3-header-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; justify-content: flex-end; }
.rd3-updated { display: inline-flex; align-items: center; gap: 5px; color: var(--rd3-muted); font-size: 10.5px; white-space: nowrap; }
.rd3-icon-btn, .rd3-btn {
    border: 1px solid var(--ems-border-control);
    border-radius: 6px;
    background: var(--rd3-surface);
    cursor: pointer;
    transition: .15s ease;
}
.rd3-icon-btn { width: 34px; height: 34px; display: grid; place-items: center; }
.rd3-btn { min-height: 36px; display: inline-flex; align-items: center; justify-content: center; gap: 7px; padding: 0 12px; font-size: 11.5px; font-weight: 600; }
.rd3-icon-btn:hover, .rd3-btn:hover { background: var(--rd3-hover); }
.rd3-btn.primary { color: #fff; background: var(--rd3-accent); border-color: var(--rd3-accent); }
html[data-theme="dark"] .rd3-btn.primary, body[data-theme="dark"] .rd3-btn.primary { color: var(--ems-text-deep); }
.rd3-icon-btn[disabled] { opacity: .55; cursor: wait; }

.rd3-kpis {
    display: grid;
    grid-template-columns: repeat(6, minmax(0, 1fr));
    gap: 10px;
}
.rd3-kpi {
    --tone: var(--rd3-accent);
    width: 100%;
    min-height: 86px;
    display: grid;
    grid-template-columns: minmax(0, 1fr) 30px;
    gap: 8px;
    padding: 12px;
    border: 1px solid var(--rd3-border);
    border-radius: 8px;
    background: var(--rd3-surface);
    text-align: left;
    cursor: pointer;
    box-shadow: var(--rd3-shadow);
    transition: transform .15s ease, background .15s ease;
}
.rd3-kpi:hover { transform: translateY(-1px); background: var(--rd3-soft); }
.rd3-kpi.tone-warning { --tone: var(--rd3-orange); }
.rd3-kpi.tone-info { --tone: var(--rd3-blue); }
.rd3-kpi.tone-success { --tone: var(--rd3-green); }
.rd3-kpi.tone-purple, .rd3-kpi.tone-primary { --tone: var(--rd3-accent); }
.rd3-kpi-label { display: block; color: var(--rd3-muted); font-size: 9.5px; font-weight: 650; text-transform: uppercase; letter-spacing: .04em; }
.rd3-kpi-value { display: block; margin-top: 7px; color: var(--rd3-deep); font-size: 23px; line-height: 1; font-weight: 650; letter-spacing: -.035em; }
.rd3-kpi-note { grid-column: 1 / -1; color: var(--rd3-muted); font-size: 9.75px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.rd3-kpi-icon { width: 30px; height: 30px; display: grid; place-items: center; border-radius: 7px; color: var(--tone); background: var(--rd3-soft); border: 1px solid var(--rd3-border-soft); }

.rd3-analytics { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; align-items: stretch; }
.rd3-operations { display: grid; grid-template-columns: 1.05fr .95fr 1fr; gap: 14px; align-items: stretch; }
.rd3-panel {
    display: flex;
    flex-direction: column;
    overflow: hidden;
    border: 1px solid var(--rd3-border);
    border-radius: 8px;
    background: var(--rd3-surface);
    box-shadow: var(--rd3-shadow);
}
.rd3-panel-head {
    min-height: 52px;
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 10px;
    padding: 11px 12px;
    border-bottom: 1px solid var(--rd3-border-soft);
}
.rd3-panel-title h2 { margin: 0; display: flex; align-items: center; gap: 7px; color: var(--rd3-deep); font-size: 12.5px; font-weight: 650; }
.rd3-panel-title p { margin: 3px 0 0; color: var(--rd3-muted); font-size: 10px; line-height: 1.35; }
.rd3-panel-link { display: inline-flex; align-items: center; gap: 4px; color: var(--rd3-accent); font-size: 10.25px; font-weight: 600; white-space: nowrap; }
.rd3-panel-body { flex: 1; padding: 12px; }

.rd3-funnel {
    height: 250px;
    display: grid;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    align-items: end;
    gap: 10px;
    padding: 8px 4px 0;
}
.rd3-funnel-item { height: 100%; display: grid; grid-template-rows: 1fr auto auto; align-items: end; gap: 6px; text-align: center; }
.rd3-funnel-bar-wrap { height: 100%; display: flex; align-items: end; justify-content: center; }
.rd3-funnel-bar {
    width: min(44px, 72%);
    min-height: 8px;
    border-radius: 7px 7px 3px 3px;
    background: linear-gradient(180deg, color-mix(in srgb, var(--rd3-accent) 72%, white), var(--rd3-accent));
    box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--rd3-accent) 25%, transparent);
}
.rd3-funnel-count { color: var(--rd3-deep); font-size: 11px; font-weight: 650; }
.rd3-funnel-label { color: var(--rd3-muted); font-size: 9.25px; line-height: 1.2; }

.rd3-trend-wrap { display: grid; gap: 8px; }
.rd3-trend-legend { display: flex; align-items: center; justify-content: flex-end; gap: 12px; color: var(--rd3-muted); font-size: 9.5px; }
.rd3-legend-item { display: inline-flex; align-items: center; gap: 5px; }
.rd3-legend-dot { width: 8px; height: 8px; border-radius: 50%; background: var(--rd3-accent); }
.rd3-legend-dot.hired { background: var(--rd3-green); }
.rd3-trend-chart { width: 100%; min-height: 220px; }
.rd3-trend-chart svg { width: 100%; height: 220px; display: block; overflow: visible; }
.rd3-trend-grid { stroke: var(--rd3-border-soft); stroke-width: 1; }
.rd3-trend-line-app { fill: none; stroke: var(--rd3-accent); stroke-width: 3; stroke-linecap: round; stroke-linejoin: round; }
.rd3-trend-line-hired { fill: none; stroke: var(--rd3-green); stroke-width: 2.4; stroke-linecap: round; stroke-linejoin: round; }
.rd3-trend-point-app { fill: var(--rd3-surface); stroke: var(--rd3-accent); stroke-width: 2; }
.rd3-trend-point-hired { fill: var(--rd3-surface); stroke: var(--rd3-green); stroke-width: 2; }
.rd3-trend-label { fill: var(--rd3-muted); font-size: 10px; font-family: inherit; }

.rd3-attention { display: grid; gap: 7px; }
.rd3-attention-item {
    --tone: var(--rd3-blue);
    width: 100%;
    display: grid;
    grid-template-columns: 30px minmax(0,1fr) auto;
    gap: 9px;
    align-items: center;
    padding: 8px;
    border: 1px solid var(--rd3-border-soft);
    border-left: 3px solid var(--tone);
    border-radius: 6px;
    background: var(--rd3-surface);
    text-align: left;
    cursor: pointer;
}
.rd3-attention-item:hover { background: var(--rd3-hover); }
.rd3-attention-item.tone-danger { --tone: var(--rd3-red); }
.rd3-attention-item.tone-warning { --tone: var(--rd3-orange); }
.rd3-attention-item.tone-info { --tone: var(--rd3-blue); }
.rd3-attention-icon { width: 30px; height: 30px; display: grid; place-items: center; border-radius: 6px; color: var(--tone); background: var(--rd3-soft); }
.rd3-attention-item strong { display: block; color: var(--rd3-deep); font-size: 10.75px; font-weight: 600; }
.rd3-attention-item small { display: block; margin-top: 2px; color: var(--rd3-muted); font-size: 9.25px; line-height: 1.3; }
.rd3-count { min-width: 24px; height: 22px; display: grid; place-items: center; padding: 0 6px; border-radius: 5px; background: var(--rd3-soft); color: var(--tone); font-size: 10px; font-weight: 650; }

.rd3-list { display: grid; }
.rd3-row {
    width: 100%;
    display: grid;
    grid-template-columns: minmax(0,1fr) auto;
    gap: 9px;
    align-items: center;
    padding: 9px 0;
    border: 0;
    border-bottom: 1px solid var(--rd3-border-soft);
    background: transparent;
    text-align: left;
    cursor: pointer;
}
.rd3-row:last-child { border-bottom: 0; }
.rd3-row:hover .rd3-row-main strong { color: var(--rd3-accent); }
.rd3-row-main strong { display: block; color: var(--rd3-deep); font-size: 10.75px; font-weight: 600; line-height: 1.3; }
.rd3-row-main span { display: block; margin-top: 3px; color: var(--rd3-muted); font-size: 9.5px; line-height: 1.3; }
.rd3-row-side { display: grid; justify-items: end; gap: 4px; }
.rd3-chip { min-height: 21px; display: inline-flex; align-items: center; padding: 0 7px; border-radius: 5px; background: var(--rd3-soft); color: var(--rd3-muted); font-size: 9px; font-weight: 600; white-space: nowrap; }
.rd3-chip.success { color: var(--rd3-green); background: var(--rd3-green-soft); }
.rd3-chip.warning { color: var(--rd3-orange); background: var(--rd3-orange-soft); }
.rd3-chip.purple { color: var(--rd3-accent); background: var(--rd3-accent-soft); }
.rd3-meta { color: var(--rd3-muted); font-size: 9px; white-space: nowrap; }

.rd3-empty, .rd3-error {
    min-height: 120px;
    display: grid;
    place-items: center;
    align-content: center;
    gap: 7px;
    padding: 16px;
    text-align: center;
    color: var(--rd3-muted);
    font-size: 10.5px;
    line-height: 1.45;
}
.rd3-error strong { color: var(--rd3-deep); }
.rd3-loading { min-height: 90px; border-radius: 7px; background: linear-gradient(90deg,var(--rd3-soft),var(--rd3-surface),var(--rd3-soft)); background-size: 220% 100%; animation: rd3shimmer 1.3s infinite linear; }
@keyframes rd3shimmer { to { background-position: -220% 0; } }

@media (max-width: 1180px) {
    .rd3-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .rd3-operations { grid-template-columns: 1fr 1fr; }
    .rd3-operations .rd3-panel:last-child { grid-column: 1 / -1; }
}
@media (max-width: 860px) {
    .rd3-analytics, .rd3-operations { grid-template-columns: 1fr; }
    .rd3-operations .rd3-panel:last-child { grid-column: auto; }
}
@media (max-width: 620px) {
    .rd3-header { align-items: flex-start; flex-direction: column; }
    .rd3-header-actions { width: 100%; justify-content: flex-start; }
    .rd3-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .rd3-funnel { gap: 5px; height: 220px; }
    .rd3-funnel-label { font-size: 8px; }
    .rd3-updated { width: 100%; }
}
@media (prefers-reduced-motion: reduce) {
    .rd3-page *, .rd3-page *::before, .rd3-page *::after { animation: none !important; transition: none !important; }
}
</style>

<header class="rd3-header">
    <div class="rd3-heading">
        <h1>Recruitment Overview</h1>
        <p>Real-time view of hiring activity, candidate movement and the work that needs attention.</p>
    </div>
    <div class="rd3-header-actions">
        <span class="rd3-updated" data-rd-generated><i data-lucide="clock-3"></i>Loading current data…</span>
        <button type="button" class="rd3-icon-btn" data-rd-reload aria-label="Refresh Recruitment overview" title="Refresh"><i data-lucide="refresh-cw"></i></button>
        <?php if (!empty($rdAccess['jobs'])): ?>
            <a class="rd3-btn primary" href="<?= rd_e(rd_shell_url('recruitment-hiring-jobs', 'board')) ?>"><i data-lucide="briefcase"></i>Hiring Board</a>
        <?php endif; ?>
    </div>
</header>

<section class="rd3-kpis" data-rd-kpis aria-label="Recruitment key metrics">
    <div class="rd3-loading"></div><div class="rd3-loading"></div><div class="rd3-loading"></div>
    <div class="rd3-loading"></div><div class="rd3-loading"></div><div class="rd3-loading"></div>
</section>

<div class="rd3-analytics">
    <section class="rd3-panel">
        <div class="rd3-panel-head">
            <div class="rd3-panel-title">
                <h2><i data-lucide="chart-no-axes-column"></i>Hiring Funnel</h2>
                <p>Current candidate distribution across the recruitment journey.</p>
            </div>
            <a class="rd3-panel-link" href="<?= rd_e(rd_shell_url('recruitment-candidate-pipeline')) ?>">View pipeline<i data-lucide="arrow-up-right"></i></a>
        </div>
        <div class="rd3-panel-body">
            <div data-rd-funnel><div class="rd3-loading"></div></div>
        </div>
    </section>

    <section class="rd3-panel">
        <div class="rd3-panel-head">
            <div class="rd3-panel-title">
                <h2><i data-lucide="chart-no-axes-combined"></i>Hiring Trends</h2>
                <p>Applications and hires across the last six months.</p>
            </div>
        </div>
        <div class="rd3-panel-body">
            <div data-rd-trend><div class="rd3-loading"></div></div>
        </div>
    </section>
</div>

<div class="rd3-operations">
    <section class="rd3-panel">
        <div class="rd3-panel-head">
            <div class="rd3-panel-title">
                <h2><i data-lucide="bell-ring"></i>Needs Attention</h2>
                <p>Queues and blockers that require action next.</p>
            </div>
        </div>
        <div class="rd3-panel-body">
            <div class="rd3-attention" data-rd-attention><div class="rd3-loading"></div></div>
        </div>
    </section>

    <section class="rd3-panel">
        <div class="rd3-panel-head">
            <div class="rd3-panel-title">
                <h2><i data-lucide="calendar-days"></i>Today's Schedule</h2>
                <p>Interviews scheduled for today, with upcoming rounds as fallback.</p>
            </div>
            <a class="rd3-panel-link" href="<?= rd_e(rd_shell_url('recruitment-selection-offers', 'interviews')) ?>">Interviews<i data-lucide="arrow-up-right"></i></a>
        </div>
        <div class="rd3-panel-body">
            <div class="rd3-list" data-rd-schedule><div class="rd3-loading"></div></div>
        </div>
    </section>

    <section class="rd3-panel">
        <div class="rd3-panel-head">
            <div class="rd3-panel-title">
                <h2><i data-lucide="briefcase-business"></i>Active Hiring</h2>
                <p>Open roles currently carrying hiring activity.</p>
            </div>
            <a class="rd3-panel-link" href="<?= rd_e(rd_shell_url('recruitment-hiring-jobs', 'jobs')) ?>">View jobs<i data-lucide="arrow-up-right"></i></a>
        </div>
        <div class="rd3-panel-body">
            <div class="rd3-list" data-rd-jobs><div class="rd3-loading"></div></div>
        </div>
    </section>
</div>

<script>
(function () {
    'use strict';

    var root = document.querySelector('[data-recruitment-dashboard]');
    if (!root || root.getAttribute('data-rd-ready') === '1') { return; }
    root.setAttribute('data-rd-ready', '1');

    var endpoint = root.getAttribute('data-endpoint');
    var urls = {
        requests: root.getAttribute('data-request-url'),
        jobs: root.getAttribute('data-jobs-url'),
        candidates: root.getAttribute('data-candidates-url'),
        selection: root.getAttribute('data-selection-url')
    };
    var dashboard = {};
    var loading = false;

    function icons() {
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    }

    function esc(value) {
        return String(value === null || value === undefined ? '' : value).replace(/[&<>'"]/g, function (character) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;' }[character];
        });
    }

    function numberValue(value) {
        var parsed = parseInt(value, 10);
        return isNaN(parsed) ? 0 : parsed;
    }

    function safeTone(value) {
        value = String(value || '').toLowerCase();
        return ['danger','warning','info','success','purple','primary'].indexOf(value) >= 0 ? value : 'info';
    }

    function human(value) {
        return String(value || '').replace(/_/g, ' ').replace(/\b\w/g, function (letter) { return letter.toUpperCase(); });
    }

    function dateTime(value) {
        if (!value) { return '—'; }
        var date = new Date(String(value).replace(' ', 'T'));
        if (isNaN(date.getTime())) { return String(value); }
        return date.toLocaleString([], { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
    }

    function timeOnly(value) {
        if (!value) { return '—'; }
        var date = new Date(String(value).replace(' ', 'T'));
        if (isNaN(date.getTime())) { return String(value); }
        return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    }

    function sameDay(value, now) {
        if (!value) { return false; }
        var date = new Date(String(value).replace(' ', 'T'));
        if (isNaN(date.getTime())) { return false; }
        return date.getFullYear() === now.getFullYear() && date.getMonth() === now.getMonth() && date.getDate() === now.getDate();
    }

    function emptyState(message, icon) {
        return '<div class="rd3-empty"><i data-lucide="' + esc(icon || 'inbox') + '"></i><span>' + esc(message) + '</span></div>';
    }

    function errorState(message) {
        return '<div class="rd3-error"><i data-lucide="circle-alert"></i><strong>Unable to load this section</strong><span>' + esc(message) + '</span></div>';
    }

    function workspaceUrl(workspace, tab) {
        var base = workspace === 'recruitment-candidate-pipeline' ? urls.candidates : (workspace === 'recruitment-selection-offers' ? urls.selection : urls.jobs);
        if (workspace === 'recruitment-hiring-jobs' && tab === 'requests') { base = urls.requests; }
        if (workspace === 'recruitment-hiring-jobs' && tab === 'jobs') { base = urls.jobs; }
        if (!tab) { return base; }
        try {
            var url = new URL(base, window.location.href);
            url.searchParams.set('tab', tab);
            return url.toString();
        } catch (error) {
            return base;
        }
    }

    function setLoading(isLoading) {
        loading = isLoading;
        var button = root.querySelector('[data-rd-reload]');
        if (!button) { return; }
        button.disabled = isLoading;
        button.innerHTML = isLoading ? '<i data-lucide="loader-circle"></i>' : '<i data-lucide="refresh-cw"></i>';
        icons();
    }

    function loadDashboard() {
        if (loading) { return; }
        setLoading(true);
        fetch(endpoint, {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        })
        .then(function (response) {
            return response.text().then(function (text) {
                var payload;
                try { payload = JSON.parse(text); }
                catch (error) { throw new Error('The Recruitment overview returned an invalid response.'); }
                return payload;
            });
        })
        .then(function (payload) {
            if (!payload.success) { throw new Error(payload.message || 'Unable to load Recruitment overview.'); }
            dashboard = payload.data || {};
            render();
        })
        .catch(function (error) { renderError(error && error.message ? error.message : 'Unable to load Recruitment overview.'); })
        .then(function () { setLoading(false); });
    }

    function render() {
        renderMeta();
        renderKpis();
        renderFunnel();
        renderTrend();
        renderAttention();
        renderSchedule();
        renderJobs();
        icons();
    }

    function renderMeta() {
        var meta = dashboard.meta || {};
        var target = root.querySelector('[data-rd-generated]');
        if (target) {
            target.innerHTML = '<i data-lucide="clock-3"></i>Updated ' + esc(meta.generated_at ? dateTime(meta.generated_at) : 'just now');
        }
    }

    function renderKpis() {
        var wrap = root.querySelector('[data-rd-kpis]');
        var list = Array.isArray(dashboard.kpis) ? dashboard.kpis : [];
        if (!wrap) { return; }
        if (!list.length) { wrap.innerHTML = emptyState('No Recruitment metrics are available for your current permissions.', 'chart-no-axes-column'); return; }
        wrap.innerHTML = list.map(function (item) {
            var tone = safeTone(item.tone || 'primary');
            return '<button type="button" class="rd3-kpi tone-' + tone + '" data-rd-go="' + esc(item.workspace || '') + '" data-rd-tab="' + esc(item.tab || '') + '">'
                + '<span><span class="rd3-kpi-label">' + esc(item.label || 'Metric') + '</span><strong class="rd3-kpi-value">' + numberValue(item.value) + '</strong></span>'
                + '<span class="rd3-kpi-icon"><i data-lucide="' + esc(item.icon || 'circle') + '"></i></span>'
                + '<span class="rd3-kpi-note">' + esc(item.note || '') + '</span>'
                + '</button>';
        }).join('');
    }

    function renderFunnel() {
        var wrap = root.querySelector('[data-rd-funnel]');
        var list = dashboard.pipeline && Array.isArray(dashboard.pipeline.funnel) ? dashboard.pipeline.funnel : [];
        if (!wrap) { return; }
        if (!list.length) { wrap.innerHTML = emptyState('No candidate pipeline data is available yet.', 'chart-no-axes-column'); return; }
        var maximum = 1;
        list.forEach(function (item) { maximum = Math.max(maximum, numberValue(item.count)); });
        wrap.innerHTML = '<div class="rd3-funnel">' + list.map(function (item) {
            var count = numberValue(item.count);
            var pct = Math.max(count > 0 ? 8 : 3, Math.round((count / maximum) * 100));
            return '<div class="rd3-funnel-item">'
                + '<div class="rd3-funnel-bar-wrap"><div class="rd3-funnel-bar" style="height:' + pct + '%" title="' + esc(item.label || 'Stage') + ': ' + count + '"></div></div>'
                + '<strong class="rd3-funnel-count">' + count + '</strong>'
                + '<span class="rd3-funnel-label">' + esc(item.label || 'Stage') + '</span>'
                + '</div>';
        }).join('') + '</div>';
    }

    function renderTrend() {
        var wrap = root.querySelector('[data-rd-trend]');
        var list = Array.isArray(dashboard.trend) ? dashboard.trend : [];
        if (!wrap) { return; }
        if (!list.length) { wrap.innerHTML = emptyState('Trend data will appear as Recruitment activity accumulates.', 'chart-no-axes-combined'); return; }

        var max = 1;
        list.forEach(function (item) { max = Math.max(max, numberValue(item.applications), numberValue(item.hired)); });
        var width = 600, height = 190, left = 28, right = 16, top = 12, bottom = 34;
        var innerW = width - left - right, innerH = height - top - bottom;
        var step = list.length > 1 ? innerW / (list.length - 1) : innerW;

        function y(value) { return top + innerH - ((numberValue(value) / max) * innerH); }
        function pointString(key) {
            return list.map(function (item, index) { return (left + (step * index)) + ',' + y(item[key]); }).join(' ');
        }

        var grid = '';
        for (var i = 0; i < 4; i++) {
            var gy = top + (innerH * i / 3);
            grid += '<line class="rd3-trend-grid" x1="' + left + '" y1="' + gy + '" x2="' + (width - right) + '" y2="' + gy + '"></line>';
        }

        var labels = list.map(function (item, index) {
            var x = left + (step * index);
            return '<text class="rd3-trend-label" x="' + x + '" y="' + (height - 8) + '" text-anchor="middle">' + esc(item.label || '') + '</text>';
        }).join('');

        var points = list.map(function (item, index) {
            var x = left + (step * index);
            return '<circle class="rd3-trend-point-app" cx="' + x + '" cy="' + y(item.applications) + '" r="4"></circle>'
                + '<circle class="rd3-trend-point-hired" cx="' + x + '" cy="' + y(item.hired) + '" r="3.5"></circle>';
        }).join('');

        wrap.innerHTML = '<div class="rd3-trend-wrap">'
            + '<div class="rd3-trend-legend"><span class="rd3-legend-item"><span class="rd3-legend-dot"></span>Applications</span><span class="rd3-legend-item"><span class="rd3-legend-dot hired"></span>Hired</span></div>'
            + '<div class="rd3-trend-chart"><svg viewBox="0 0 ' + width + ' ' + height + '" role="img" aria-label="Applications and hires over six months">'
            + grid
            + '<polyline class="rd3-trend-line-app" points="' + pointString('applications') + '"></polyline>'
            + '<polyline class="rd3-trend-line-hired" points="' + pointString('hired') + '"></polyline>'
            + points + labels + '</svg></div></div>';
    }

    function renderAttention() {
        var wrap = root.querySelector('[data-rd-attention]');
        var list = Array.isArray(dashboard.attention) ? dashboard.attention.slice(0, 5) : [];
        var toneIcons = { danger: 'circle-alert', warning: 'triangle-alert', info: 'bell' };
        if (!wrap) { return; }
        if (!list.length) { wrap.innerHTML = emptyState('Nothing urgent right now. Recruitment queues are clear.', 'badge-check'); return; }
        wrap.innerHTML = list.map(function (item) {
            var tone = safeTone(item.tone || 'info');
            return '<button type="button" class="rd3-attention-item tone-' + tone + '" data-rd-go="' + esc(item.workspace || '') + '" data-rd-tab="' + esc(item.tab || '') + '">'
                + '<span class="rd3-attention-icon"><i data-lucide="' + esc(toneIcons[tone] || 'bell') + '"></i></span>'
                + '<span><strong>' + esc(item.label || 'Recruitment action') + '</strong><small>' + esc(item.note || '') + '</small></span>'
                + '<span class="rd3-count">' + numberValue(item.count) + '</span>'
                + '</button>';
        }).join('');
    }

    function renderSchedule() {
        var wrap = root.querySelector('[data-rd-schedule]');
        var list = Array.isArray(dashboard.upcoming_interviews) ? dashboard.upcoming_interviews : [];
        if (!wrap) { return; }
        var now = new Date();
        var today = list.filter(function (item) { return sameDay(item.interview_at, now); });
        var chosen = (today.length ? today : list).slice(0, 4);
        if (!chosen.length) { wrap.innerHTML = emptyState('No interviews are scheduled right now.', 'calendar-check-2'); return; }
        wrap.innerHTML = chosen.map(function (item) {
            var feedbackPending = numberValue(item.panel_count) > numberValue(item.scorecard_count);
            return '<button type="button" class="rd3-row" data-rd-go="recruitment-selection-offers" data-rd-tab="interviews">'
                + '<span class="rd3-row-main"><strong>' + esc(item.round_name || 'Interview') + '</strong><span>' + esc(item.candidate_name || 'Candidate') + ' · ' + esc(item.job_title || 'Job') + '</span></span>'
                + '<span class="rd3-row-side"><span class="rd3-chip ' + (feedbackPending ? 'warning' : 'purple') + '">' + esc(timeOnly(item.interview_at)) + '</span><span class="rd3-meta">' + esc(human(item.mode || 'scheduled')) + '</span></span>'
                + '</button>';
        }).join('');
    }

    function renderJobs() {
        var wrap = root.querySelector('[data-rd-jobs]');
        var list = dashboard.jobs && Array.isArray(dashboard.jobs.items) ? dashboard.jobs.items.slice(0, 5) : [];
        if (!wrap) { return; }
        if (!list.length) { wrap.innerHTML = emptyState('No active job openings are visible in your current scope.', 'briefcase-business'); return; }
        wrap.innerHTML = list.map(function (job) {
            var recruiting = numberValue(job.recruiting_seats);
            var status = String(job.status || 'open').toLowerCase();
            return '<button type="button" class="rd3-row" data-rd-go="recruitment-hiring-jobs" data-rd-tab="jobs">'
                + '<span class="rd3-row-main"><strong>' + esc(job.job_title || 'Job Opening') + '</strong><span>' + esc(job.department_name || 'No department') + ' · ' + numberValue(job.applications) + ' applications</span></span>'
                + '<span class="rd3-row-side"><span class="rd3-chip ' + (status === 'paused' ? 'warning' : 'success') + '">' + recruiting + ' opening' + (recruiting === 1 ? '' : 's') + '</span><span class="rd3-meta">' + esc(human(status)) + '</span></span>'
                + '</button>';
        }).join('');
    }

    function renderError(message) {
        ['[data-rd-kpis]','[data-rd-funnel]','[data-rd-trend]','[data-rd-attention]','[data-rd-schedule]','[data-rd-jobs]'].forEach(function (selector) {
            var element = root.querySelector(selector);
            if (element) { element.innerHTML = errorState(message); }
        });
        var generated = root.querySelector('[data-rd-generated]');
        if (generated) { generated.innerHTML = '<i data-lucide="wifi-off"></i>Unable to refresh'; }
        icons();
    }

    root.addEventListener('click', function (event) {
        var reload = event.target.closest('[data-rd-reload]');
        if (reload) { loadDashboard(); return; }
        var navigation = event.target.closest('[data-rd-go]');
        if (navigation) {
            window.location.href = workspaceUrl(navigation.getAttribute('data-rd-go') || '', navigation.getAttribute('data-rd-tab') || '');
        }
    });

    loadDashboard();
})();
</script>
</section>
