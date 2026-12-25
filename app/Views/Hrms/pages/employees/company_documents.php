<?php
/**
 * My Profile → Company Documents (employee self-service).
 * Presented with the Employee Record V2 components (erx-*), the same language as
 * Exit Management V2 and Employee Relations V2.
 * PHP 7.4 compatible.
 */
if (!function_exists('er1_esc')) {
    function er1_esc($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
?>
<section class="er-tab-panel" data-er-panel="company-docs" hidden>
    <div class="erx-stack">
        <div class="erx-kpis" data-cd-summary>
            <article class="erx-kpi is-static">
                <span class="erx-tile is-orange"><i data-lucide="bell-ring"></i></span>
                <span class="erx-kpi-copy"><small>Needs attention</small><strong data-cd-metric="attention">0</strong><em>Acknowledgment pending</em></span>
            </article>
            <article class="erx-kpi is-static">
                <span class="erx-tile is-blue"><i data-lucide="files"></i></span>
                <span class="erx-kpi-copy"><small>Available</small><strong data-cd-metric="available">0</strong><em>Documents that apply to you</em></span>
            </article>
            <article class="erx-kpi is-static">
                <span class="erx-tile is-green"><i data-lucide="check-circle-2"></i></span>
                <span class="erx-kpi-copy"><small>Acknowledged</small><strong data-cd-metric="acknowledged">0</strong><em>Policies you have confirmed</em></span>
            </article>
        </div>

        <article class="erx-section">
            <header class="erx-section-head">
                <span class="erx-tile"><i data-lucide="file-text"></i></span>
                <div class="erx-section-title">
                    <h3>Company Documents</h3>
                    <p>Policies, handbooks, and official company documents that apply to you.</p>
                </div>
                <button type="button" class="er-btn" data-cd-refresh>
                    <i data-lucide="refresh-cw"></i> Refresh
                </button>
            </header>
            <div class="erx-toolbar">
                <input type="search" class="er-input" data-cd-search placeholder="Search documents..." aria-label="Search company documents">
                <select class="er-input" data-cd-filter-status aria-label="Filter by status">
                    <option value="">All statuses</option>
                    <option value="attention">Needs attention</option>
                    <option value="available">Available</option>
                    <option value="acknowledged">Acknowledged</option>
                </select>
            </div>
            <div class="erx-section-body is-flush" data-cd-list>
                <div class="erx-empty">Loading company documents…</div>
            </div>
        </article>

        <article class="erx-detail" data-cd-detail hidden>
            <div class="erx-detail-head">
                <div>
                    <h4 data-cd-detail-title>Document</h4>
                    <p data-cd-detail-meta></p>
                </div>
                <button type="button" class="er-btn" data-cd-detail-close><i data-lucide="x"></i> Close</button>
            </div>
            <div class="erx-detail-body">
                <p data-cd-detail-summary></p>
                <p data-cd-detail-message class="erx-callout" hidden></p>
                <div class="erx-detail-actions">
                    <a class="er-btn is-primary" data-cd-preview target="_blank" rel="noopener"><i data-lucide="eye"></i> View / Preview</a>
                    <a class="er-btn" data-cd-download><i data-lucide="download"></i> Download</a>
                    <button type="button" class="er-btn is-primary" data-cd-acknowledge hidden>
                        <i data-lucide="check-circle-2"></i> I have read and acknowledge this policy
                    </button>
                </div>
                <p class="erx-callout is-success" data-cd-ack-note hidden></p>
            </div>
        </article>
    </div>
</section>

<style>
/* Company documents: layout lives in the shared erx-* block on the Employee Record page. */
[data-er-panel="company-docs"] .erx-kpi.is-static { cursor: default; }
[data-er-panel="company-docs"] .erx-kpi.is-static:hover { background: var(--ems-surface); border-color: var(--ems-border-card); }
[data-er-panel="company-docs"] [hidden] { display: none !important; }
html.hrms-phone-view .employee-record-v1 [data-er-panel="company-docs"] .erx-doc-row { display: grid; grid-template-columns: minmax(0, 1fr); gap: 8px; overflow-wrap: anywhere; }
html.hrms-phone-view .employee-record-v1 [data-er-panel="company-docs"] .erx-doc-row .er-btn,
html.hrms-phone-view .employee-record-v1 [data-er-panel="company-docs"] .erx-detail-actions .er-btn { width: 100%; min-height: 44px; }
html.hrms-phone-view .employee-record-v1 [data-er-panel="company-docs"] .erx-detail-actions { display: grid; grid-template-columns: minmax(0, 1fr); }
html.hrms-phone-view .employee-record-v1 [data-er-panel="company-docs"] .erx-detail-head { display: grid; grid-template-columns: minmax(0, 1fr); }
</style>

<script>
(function () {
    var root = document.querySelector('[data-er-root]') || document.querySelector('.er-panel');
    if (!root) return;
    var panel = root.querySelector('[data-er-panel="company-docs"]');
    if (!panel || panel.getAttribute('data-cd-bound') === '1') return;
    panel.setAttribute('data-cd-bound', '1');

    var listEl = panel.querySelector('[data-cd-list]');
    var detail = panel.querySelector('[data-cd-detail]');
    var items = [];
    var selectedId = 0;

    function baseUrl() {
        var base = (window.HRMS_ADMIN && window.HRMS_ADMIN.baseUrl) || (document.body && document.body.dataset.baseUrl) || '/';
        return String(base).replace(/\/+$/, '');
    }
    function api(path) {
        return baseUrl() + '/index.php/hrms/admin/employees/company-documents' + path;
    }
    function icons() {
        if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons();
    }
    function esc(v) {
        return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
        });
    }
    function attention(item) {
        return !!(item.acknowledgment_required && !item.acknowledged);
    }
    function statusKey(item) {
        if (attention(item)) return 'attention';
        if (item.acknowledged) return 'acknowledged';
        return 'available';
    }
    function chip(item) {
        if (attention(item)) return '<span class="erx-pill is-warning">' + esc(item.status_label || 'Acknowledgment Required') + '</span>';
        if (item.acknowledged) return '<span class="erx-pill is-success">Acknowledged</span>';
        if (item.viewed) return '<span class="erx-pill is-info">Viewed</span>';
        return '<span class="erx-pill">Not Viewed</span>';
    }

    function updateMetrics(rows) {
        var attentionCount = 0, ackCount = 0;
        rows.forEach(function (row) {
            if (attention(row)) attentionCount++;
            if (row.acknowledged) ackCount++;
        });
        panel.querySelector('[data-cd-metric="attention"]').textContent = String(attentionCount);
        panel.querySelector('[data-cd-metric="available"]').textContent = String(rows.length);
        panel.querySelector('[data-cd-metric="acknowledged"]').textContent = String(ackCount);
    }

    function filtered() {
        var q = String((panel.querySelector('[data-cd-search]') || {}).value || '').toLowerCase().trim();
        var status = String((panel.querySelector('[data-cd-filter-status]') || {}).value || '');
        return items.filter(function (item) {
            if (status && statusKey(item) !== status) return false;
            if (!q) return true;
            return (item.title + ' ' + item.category_label + ' ' + item.version_label).toLowerCase().indexOf(q) !== -1;
        });
    }

    function renderList() {
        var rows = filtered();
        if (!rows.length) {
            listEl.innerHTML = '<div class="erx-empty"><i data-lucide="files"></i><strong>No documents</strong><span>No company documents match this view.</span></div>';
            icons();
            return;
        }
        var html = '';
        rows.forEach(function (item) {
            html += '<article class="erx-doc-row" data-cd-open="' + esc(item.document_id) + '">';
            html += '<div class="erx-doc-main"><span class="erx-tile ' + (attention(item) ? 'is-orange' : (item.acknowledged ? 'is-green' : 'is-blue')) + '"><i data-lucide="file-text"></i></span>';
            html += '<div><h4>' + esc(item.title) + '</h4><p>' + esc(item.category_label || item.category || '') + ' · Version ' + esc(item.version_label || '') + (item.effective_date ? ' · Effective ' + esc(item.effective_date) : '') + '</p>';
            html += chip(item) + '</div></div>';
            html += '<button type="button" class="er-btn" data-cd-open="' + esc(item.document_id) + '"><i data-lucide="file-text"></i> Open</button>';
            html += '</article>';
        });
        listEl.innerHTML = html;
        icons();
    }

    function openDetail(id) {
        var item = null;
        items.forEach(function (row) { if (Number(row.document_id) === Number(id)) item = row; });
        if (!item) return;
        selectedId = Number(item.document_id);
        detail.hidden = false;
        detail.querySelector('[data-cd-detail-title]').textContent = item.title || 'Document';
        detail.querySelector('[data-cd-detail-meta]').textContent = (item.category_label || item.category || '') + ' · Version ' + (item.version_label || '') + (item.effective_date ? ' · Effective ' + item.effective_date : '');
        detail.querySelector('[data-cd-detail-summary]').textContent = item.change_summary || item.description || 'No summary provided.';
        var msg = detail.querySelector('[data-cd-detail-message]');
        if (item.employee_message) {
            msg.hidden = false;
            msg.textContent = item.employee_message;
        } else {
            msg.hidden = true;
            msg.textContent = '';
        }
        var fileUrl = api('/version/' + encodeURIComponent(item.version_id) + '/file');
        detail.querySelector('[data-cd-preview]').href = fileUrl;
        detail.querySelector('[data-cd-download]').href = fileUrl + (fileUrl.indexOf('?') >= 0 ? '&' : '?') + 'download=1';
        var ackBtn = detail.querySelector('[data-cd-acknowledge]');
        var ackNote = detail.querySelector('[data-cd-ack-note]');
        if (item.acknowledgment_required && !item.acknowledged) {
            ackBtn.hidden = false;
            ackNote.hidden = true;
        } else if (item.acknowledged) {
            ackBtn.hidden = true;
            ackNote.hidden = false;
            ackNote.textContent = 'Acknowledged on ' + (item.acknowledged_at || 'record');
        } else {
            ackBtn.hidden = true;
            ackNote.hidden = true;
        }
        fetch(api('/' + encodeURIComponent(item.document_id) + '/view'), { method: 'POST', credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } }).catch(function () {});
        detail.scrollIntoView({ block: 'nearest' });
        icons();
    }

    function load() {
        listEl.innerHTML = '<div class="erx-empty">Loading company documents…</div>';
        fetch(api('/list'), { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (payload) {
                var data = (payload && payload.data) ? payload.data : payload;
                items = (data && data.documents) ? data.documents : [];
                updateMetrics(items);
                renderList();
                var params = new URLSearchParams(window.location.hash.split('?')[1] || window.location.search.replace(/^\?/, ''));
                var deepId = Number(params.get('document_id') || 0);
                if (deepId > 0) openDetail(deepId);
            })
            .catch(function () {
                listEl.innerHTML = '<div class="erx-empty"><i data-lucide="triangle-alert"></i><strong>Unable to load</strong><span>Unable to load company documents.</span></div>';
                icons();
            });
    }

    panel.addEventListener('click', function (event) {
        var open = event.target.closest('[data-cd-open]');
        if (open) {
            openDetail(open.getAttribute('data-cd-open'));
            return;
        }
        if (event.target.closest('[data-cd-detail-close]')) {
            detail.hidden = true;
            selectedId = 0;
            return;
        }
        if (event.target.closest('[data-cd-refresh]')) {
            load();
            return;
        }
        var ack = event.target.closest('[data-cd-acknowledge]');
        if (ack && selectedId > 0) {
            ack.disabled = true;
            fetch(api('/' + encodeURIComponent(selectedId) + '/acknowledge'), {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function (r) { return r.json(); }).then(function (payload) {
                if (payload && payload.success === false) {
                    ack.disabled = false;
                    return;
                }
                load();
            }).catch(function () { ack.disabled = false; });
        }
    });
    panel.querySelector('[data-cd-search]').addEventListener('input', renderList);
    panel.querySelector('[data-cd-filter-status]').addEventListener('change', renderList);

    var observer = new MutationObserver(function () {
        if (!panel.hidden && !panel.getAttribute('data-cd-loaded')) {
            panel.setAttribute('data-cd-loaded', '1');
            load();
        }
    });
    observer.observe(panel, { attributes: true, attributeFilter: ['hidden'] });
    if (!panel.hidden) {
        panel.setAttribute('data-cd-loaded', '1');
        load();
    }

    window.HRMSCompanyDocuments = window.HRMSCompanyDocuments || {};
    window.HRMSCompanyDocuments.open = function (documentId) {
        var tab = root.querySelector('[data-er-tab="company-docs"]');
        if (tab) tab.click();
        if (documentId) {
            setTimeout(function () { openDetail(documentId); }, 250);
        }
    };
})();
</script>
