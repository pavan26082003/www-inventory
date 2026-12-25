<?php
/**
 * Recruitment Overview — hiring activity, candidate movement and the work that needs attention.
 * Styles: HRMS_Assets/css/recruitment-overview-v2.css. PHP 7.4 compatible.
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
    class="rd-page"
    data-recruitment-dashboard
    data-endpoint="<?= rd_e(site_url('hrms/admin/recruitment/dashboard/data')) ?>"
    data-request-url="<?= rd_e(rd_shell_url('recruitment-hiring-jobs', 'board')) ?>"
    data-jobs-url="<?= rd_e(rd_shell_url('recruitment-hiring-jobs', 'board')) ?>"
    data-candidates-url="<?= rd_e(rd_shell_url('recruitment-candidate-pipeline')) ?>"
    data-selection-url="<?= rd_e(rd_shell_url('recruitment-candidate-pipeline', 'interviews')) ?>"
>

<div class="rd-card rd-hero">
    <span class="rd-icon"><i data-lucide="users-round"></i></span>
    <div class="rd-grow">
        <span class="rd-kicker">HRMS / Recruitment</span>
        <h1>Recruitment Overview</h1>
        <p>Real-time view of hiring activity, candidate movement and the work that needs attention.</p>
    </div>
    <div class="rd-actions">
        <span class="rd-updated" data-rd-generated><i data-lucide="clock-3"></i>Loading current data…</span>
        <button type="button" class="rd-btn" data-rd-reload aria-label="Refresh Recruitment overview"><i data-lucide="refresh-cw"></i>Refresh</button>
        <?php if (!empty($rdAccess['jobs'])): ?>
            <a class="rd-btn primary" href="<?= rd_e(rd_shell_url('recruitment-hiring-jobs', 'board')) ?>"><i data-lucide="briefcase"></i>Hiring Board</a>
        <?php endif; ?>
    </div>
</div>

<section class="rd-kpis" data-rd-kpis aria-label="Recruitment key metrics"></section>

<div class="rd-analytics">
    <section class="rd-panel">
        <div class="rd-panel-head">
            <span class="rd-mini-icon rd-tone-info"><i data-lucide="chart-no-axes-column"></i></span>
            <div class="rd-grow"><h2>Hiring Funnel</h2><p>Current candidate distribution across the recruitment journey.</p></div>
            <a class="rd-panel-link" href="<?= rd_e(rd_shell_url('recruitment-candidate-pipeline')) ?>">View pipeline<i data-lucide="arrow-up-right"></i></a>
        </div>
        <div class="rd-panel-body"><div data-rd-funnel></div></div>
    </section>

    <section class="rd-panel">
        <div class="rd-panel-head">
            <span class="rd-mini-icon rd-tone-success"><i data-lucide="chart-no-axes-combined"></i></span>
            <div class="rd-grow"><h2>Hiring Trends</h2><p>Applications and hires across the last six months.</p></div>
        </div>
        <div class="rd-panel-body"><div data-rd-trend></div></div>
    </section>
</div>

<div class="rd-operations">
    <section class="rd-panel">
        <div class="rd-panel-head">
            <span class="rd-mini-icon rd-tone-warning"><i data-lucide="bell-ring"></i></span>
            <div class="rd-grow"><h2>Needs Attention</h2><p>Queues and blockers that require action next.</p></div>
        </div>
        <div class="rd-panel-body"><div class="rd-attention" data-rd-attention></div></div>
    </section>

    <section class="rd-panel">
        <div class="rd-panel-head">
            <span class="rd-mini-icon"><i data-lucide="calendar-days"></i></span>
            <div class="rd-grow"><h2>Today's Schedule</h2><p>Interviews today, with upcoming rounds as fallback.</p></div>
            <a class="rd-panel-link" href="<?= rd_e(rd_shell_url('recruitment-candidate-pipeline', 'interviews')) ?>">Interviews<i data-lucide="arrow-up-right"></i></a>
        </div>
        <div class="rd-panel-body"><div class="rd-list" data-rd-schedule></div></div>
    </section>

    <section class="rd-panel">
        <div class="rd-panel-head">
            <span class="rd-mini-icon rd-tone-info"><i data-lucide="briefcase-business"></i></span>
            <div class="rd-grow"><h2>Active Hiring</h2><p>Open roles currently carrying hiring activity.</p></div>
            <a class="rd-panel-link" href="<?= rd_e(rd_shell_url('recruitment-hiring-jobs', 'jobs')) ?>">View jobs<i data-lucide="arrow-up-right"></i></a>
        </div>
        <div class="rd-panel-body"><div class="rd-list" data-rd-jobs></div></div>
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
    var SLOTS = ['[data-rd-kpis]', '[data-rd-funnel]', '[data-rd-trend]', '[data-rd-attention]', '[data-rd-schedule]', '[data-rd-jobs]'];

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

    function icon(name) { return '<i data-lucide="' + esc(name) + '"></i>'; }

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

    function loaderHtml(label) {
        return (typeof window.hrmsLoadingHtml === 'function')
            ? window.hrmsLoadingHtml('inline', label)
            : '<div class="rd-empty"><span>' + esc(label) + '…</span></div>';
    }

    function emptyState(message, iconName) {
        return '<div class="rd-empty">' + icon(iconName || 'inbox') + '<span>' + esc(message) + '</span></div>';
    }

    function errorState(message) {
        return '<div class="rd-error">' + icon('circle-alert') + '<strong>Unable to load this section</strong><span>' + esc(message) + '</span></div>';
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
        button.innerHTML = (isLoading ? icon('loader-circle') : icon('refresh-cw')) + 'Refresh';
        icons();
    }

    function showLoaders() {
        SLOTS.forEach(function (selector, index) {
            var element = root.querySelector(selector);
            if (element) { element.innerHTML = loaderHtml(index === 0 ? 'Loading Recruitment overview' : 'Loading'); }
        });
    }

    function loadDashboard() {
        if (loading) { return; }
        setLoading(true);
        if (!Object.keys(dashboard).length) { showLoaders(); }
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
            target.innerHTML = icon('clock-3') + 'Updated ' + esc(meta.generated_at ? dateTime(meta.generated_at) : 'just now');
        }
    }

    function renderKpis() {
        var wrap = root.querySelector('[data-rd-kpis]');
        var list = Array.isArray(dashboard.kpis) ? dashboard.kpis : [];
        if (!wrap) { return; }
        if (!list.length) { wrap.innerHTML = '<div class="rd-card" style="grid-column:1/-1">' + emptyState('No Recruitment metrics are available for your current permissions.', 'chart-no-axes-column') + '</div>'; return; }
        wrap.innerHTML = list.map(function (item) {
            var tone = safeTone(item.tone || 'primary');
            return '<button type="button" class="rd-card rd-kpi" data-rd-go="' + esc(item.workspace || '') + '" data-rd-tab="' + esc(item.tab || '') + '">'
                + '<span class="rd-mini-icon rd-tone-' + tone + '">' + icon(item.icon || 'circle') + '</span>'
                + '<span><strong>' + numberValue(item.value) + '</strong><em title="' + esc(item.label || 'Metric') + '">' + esc(item.label || 'Metric') + '</em><small title="' + esc(item.note || '') + '">' + esc(item.note || ' ') + '</small></span>'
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
        wrap.innerHTML = '<div class="rd-funnel">' + list.map(function (item) {
            var count = numberValue(item.count);
            var pct = Math.max(count > 0 ? 8 : 3, Math.round((count / maximum) * 100));
            return '<div class="rd-funnel-item">'
                + '<div class="rd-funnel-bar-wrap"><div class="rd-funnel-bar" style="height:' + pct + '%" title="' + esc(item.label || 'Stage') + ': ' + count + '"></div></div>'
                + '<strong class="rd-funnel-count">' + count + '</strong>'
                + '<span class="rd-funnel-label">' + esc(item.label || 'Stage') + '</span>'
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
        var width = 600, height = 220, left = 28, right = 16, top = 12, bottom = 34;
        var innerW = width - left - right, innerH = height - top - bottom;
        var step = list.length > 1 ? innerW / (list.length - 1) : innerW;

        function y(value) { return top + innerH - ((numberValue(value) / max) * innerH); }
        function pointString(key) {
            return list.map(function (item, index) { return (left + (step * index)) + ',' + y(item[key]); }).join(' ');
        }

        var grid = '';
        for (var i = 0; i < 4; i++) {
            var gy = top + (innerH * i / 3);
            grid += '<line class="rd-trend-grid" x1="' + left + '" y1="' + gy + '" x2="' + (width - right) + '" y2="' + gy + '"></line>';
        }

        var labels = list.map(function (item, index) {
            var x = left + (step * index);
            return '<text class="rd-trend-label" x="' + x + '" y="' + (height - 8) + '" text-anchor="middle">' + esc(item.label || '') + '</text>';
        }).join('');

        var points = list.map(function (item, index) {
            var x = left + (step * index);
            return '<circle class="rd-trend-point-app" cx="' + x + '" cy="' + y(item.applications) + '" r="4"></circle>'
                + '<circle class="rd-trend-point-hired" cx="' + x + '" cy="' + y(item.hired) + '" r="3.5"></circle>';
        }).join('');

        wrap.innerHTML = '<div class="rd-trend-wrap">'
            + '<div class="rd-trend-legend"><span class="rd-legend-item"><span class="rd-legend-dot"></span>Applications</span><span class="rd-legend-item"><span class="rd-legend-dot hired"></span>Hired</span></div>'
            + '<div class="rd-trend-chart"><svg viewBox="0 0 ' + width + ' ' + height + '" role="img" aria-label="Applications and hires over six months">'
            + grid
            + '<polyline class="rd-trend-line-app" points="' + pointString('applications') + '"></polyline>'
            + '<polyline class="rd-trend-line-hired" points="' + pointString('hired') + '"></polyline>'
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
            return '<button type="button" class="rd-attention-row" data-rd-go="' + esc(item.workspace || '') + '" data-rd-tab="' + esc(item.tab || '') + '">'
                + '<span class="rd-mini-icon rd-tone-' + tone + '">' + icon(toneIcons[tone] || 'bell') + '</span>'
                + '<span class="rd-copy"><strong title="' + esc(item.label || 'Recruitment action') + '">' + esc(item.label || 'Recruitment action') + '</strong><small title="' + esc(item.note || '') + '">' + esc(item.note || ' ') + '</small></span>'
                + '<span class="rd-chip ' + (tone === 'danger' ? 'danger' : (tone === 'warning' ? 'warning' : 'info')) + '">' + numberValue(item.count) + '</span>'
                + '<span class="rd-chev">' + icon('chevron-right') + '</span>'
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
            var line = (item.candidate_name || 'Candidate') + ' · ' + (item.job_title || 'Job');
            return '<button type="button" class="rd-row" data-rd-go="recruitment-candidate-pipeline" data-rd-tab="interviews">'
                + '<span class="rd-mini-icon">' + icon('calendar-clock') + '</span>'
                + '<span class="rd-copy"><strong title="' + esc(item.round_name || 'Interview') + '">' + esc(item.round_name || 'Interview') + '</strong><small title="' + esc(line) + '">' + esc(line) + '</small></span>'
                + '<span class="rd-side"><span class="rd-chip ' + (feedbackPending ? 'warning' : 'purple') + '">' + esc(timeOnly(item.interview_at)) + '</span><small>' + esc(human(item.mode || 'scheduled')) + '</small></span>'
                + '<span class="rd-chev">' + icon('chevron-right') + '</span>'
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
            var line = (job.department_name || 'No department') + ' · ' + numberValue(job.applications) + ' applications';
            return '<button type="button" class="rd-row" data-rd-go="recruitment-hiring-jobs" data-rd-tab="jobs">'
                + '<span class="rd-mini-icon rd-tone-info">' + icon('briefcase-business') + '</span>'
                + '<span class="rd-copy"><strong title="' + esc(job.job_title || 'Job Opening') + '">' + esc(job.job_title || 'Job Opening') + '</strong><small title="' + esc(line) + '">' + esc(line) + '</small></span>'
                + '<span class="rd-side"><span class="rd-chip ' + (status === 'paused' ? 'warning' : 'success') + '">' + recruiting + ' opening' + (recruiting === 1 ? '' : 's') + '</span><small>' + esc(human(status)) + '</small></span>'
                + '<span class="rd-chev">' + icon('chevron-right') + '</span>'
                + '</button>';
        }).join('');
    }

    function renderError(message) {
        SLOTS.forEach(function (selector) {
            var element = root.querySelector(selector);
            if (element) { element.innerHTML = selector === '[data-rd-kpis]' ? '<div class="rd-card" style="grid-column:1/-1">' + errorState(message) + '</div>' : errorState(message); }
        });
        var generated = root.querySelector('[data-rd-generated]');
        if (generated) { generated.innerHTML = icon('wifi-off') + 'Unable to refresh'; }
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
