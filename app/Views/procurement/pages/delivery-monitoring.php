<?php
/** Delivery monitoring — working Open + detail panel */
?>
<section class="wf-page" data-page="delivery-monitoring" id="procDeliveryRoot">
    <header class="wf-hero">
        <div>
            <div class="wf-eyebrow">Approval &amp; PO</div>
            <h2>Delivery Monitoring</h2>
            <p>Track accepted PO delivery dates, vendor responses, and revised-date approvals. Vendor rating is never auto-reduced.</p>
        </div>
        <div class="wf-hero-actions">
            <button type="button" class="wf-btn" id="procDeliveryRefresh">Refresh</button>
            <button type="button" class="wf-btn primary" id="procDeliveryRunReminders">Run reminders now</button>
        </div>
    </header>
    <div id="procDeliveryAlert" class="wf-alert" style="display:none;"></div>
    <div class="wf-kpis" id="procDeliveryKpis">
        <div class="wf-kpi"><span>Total cases</span><strong data-k="total">0</strong></div>
        <div class="wf-kpi"><span>Needs review</span><strong data-k="review">0</strong></div>
        <div class="wf-kpi"><span>Revised</span><strong data-k="revised">0</strong></div>
        <div class="wf-kpi"><span>Delayed</span><strong data-k="delayed">0</strong></div>
    </div>
    <div class="wf-layout">
        <div class="wf-card">
            <div class="wf-toolbar">
                <input type="search" id="procDeliverySearch" placeholder="Search PO, vendor, status…">
                <select id="procDeliveryFilter">
                    <option value="">All statuses</option>
                    <option value="scheduled">Scheduled</option>
                    <option value="revised_date_approved">Revised approved</option>
                    <option value="revised_date_rejected">Revised rejected</option>
                    <option value="delayed">Delayed</option>
                    <option value="review">Needs review</option>
                </select>
            </div>
            <div class="wf-table-wrap"><table class="wf-table" id="procDeliveryTable"><thead><tr>
                <th>PO</th><th>Vendor</th><th>Original</th><th>Current</th><th>Status</th><th>Review</th><th></th>
            </tr></thead><tbody><tr><td colspan="7" class="muted">Loading…</td></tr></tbody></table></div>
        </div>
        <aside class="wf-card wf-detail" id="procDeliveryDetail">
            <div id="procDeliveryDetailEmpty" class="wf-empty"><strong>Select a delivery case</strong><p>Click <b>Open</b> to review dates, responses, and revisions.</p></div>
            <div id="procDeliveryDetailContent" style="display:none;">
                <div class="wf-card-head">
                    <div><h3 id="procDeliveryDetailTitle">Case</h3><p class="muted" id="procDeliveryDetailSummary"></p></div>
                    <button type="button" class="wf-btn ghost" id="procDeliveryCloseDetail">Close</button>
                </div>
                <div class="wf-status-row"><span class="wf-chip" id="procDeliveryStatusChip">—</span></div>
                <div class="wf-fields" id="procDeliveryFields"></div>
                <div class="wf-actions" id="procDeliveryActions"></div>
                <div id="procDeliveryExtras"></div>
            </div>
        </aside>
    </div>
</section>
<style>
.wf-page{--c:var(--card,#fff);--t:var(--text,#0f172a);--m:var(--muted,#64748b);--l:var(--line,#e2e8f0);--b:var(--brand,#25346f);--g:#16a34a;--a:#d97706;--r:#dc2626;width:100%;max-width:1440px;margin:0 auto;display:grid;gap:14px;color:var(--t)}
.wf-hero,.wf-card,.wf-kpi{background:var(--c);border:1px solid var(--l);border-radius:10px}
.wf-hero{display:flex;justify-content:space-between;gap:12px;padding:16px 18px;align-items:flex-start}
.wf-eyebrow{font-size:10px;letter-spacing:.12em;text-transform:uppercase;font-weight:650;color:var(--b)}
.wf-hero h2{margin:4px 0 6px;font-size:22px}.wf-hero p{margin:0;color:var(--m);font-size:13px;max-width:720px;line-height:1.45}
.wf-hero-actions,.wf-actions,.wf-toolbar,.wf-card-head,.wf-status-row{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.wf-card{padding:14px 16px}.wf-card-head{justify-content:space-between;align-items:flex-start;margin-bottom:10px}
.wf-card-head h3{margin:0 0 4px;font-size:16px}.muted{color:var(--m)}
.wf-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}.wf-kpi{padding:12px 14px}
.wf-kpi span{display:block;color:var(--m);font-size:12px;margin-bottom:4px}.wf-kpi strong{font-size:22px}
.wf-layout{display:grid;grid-template-columns:minmax(0,1.35fr) minmax(300px,.9fr);gap:14px;align-items:start}
.wf-detail{position:sticky;top:12px;min-height:260px}
.wf-empty{padding:32px 12px;text-align:center;color:var(--m)}.wf-empty strong{display:block;color:var(--t);margin-bottom:6px}
.wf-btn{appearance:none;border:1px solid var(--l);background:var(--c);color:var(--t);border-radius:8px;padding:8px 12px;font-size:13px;font-weight:600;cursor:pointer}
.wf-btn.primary{background:var(--b);border-color:var(--b);color:#fff}.wf-btn.ghost{background:transparent}
.wf-toolbar{margin-bottom:12px}.wf-toolbar input,.wf-toolbar select{border:1px solid var(--l);border-radius:8px;padding:8px 10px;background:var(--c);color:var(--t)}
.wf-toolbar input{flex:1 1 200px}
.wf-table-wrap{overflow:auto;border:1px solid var(--l);border-radius:8px;max-height:62vh}
.wf-table{width:100%;border-collapse:collapse;font-size:13px}
.wf-table th{text-align:left;padding:10px 12px;background:color-mix(in srgb,var(--c) 88%,var(--b));color:var(--m);font-size:11px;text-transform:uppercase;letter-spacing:.04em;border-bottom:1px solid var(--l);position:sticky;top:0}
.wf-table td{padding:11px 12px;border-bottom:1px solid var(--l);vertical-align:top}
.wf-table tr.is-active td{background:color-mix(in srgb,var(--b) 8%,var(--c))}
.wf-chip{display:inline-flex;padding:3px 8px;border-radius:999px;font-size:11px;font-weight:650;border:1px solid var(--l)}
.wf-chip.green{color:var(--g);border-color:color-mix(in srgb,var(--g) 35%,var(--l));background:color-mix(in srgb,var(--g) 12%,var(--c))}
.wf-chip.amber{color:var(--a);border-color:color-mix(in srgb,var(--a) 35%,var(--l));background:color-mix(in srgb,var(--a) 12%,var(--c))}
.wf-chip.red{color:var(--r);border-color:color-mix(in srgb,var(--r) 35%,var(--l));background:color-mix(in srgb,var(--r) 12%,var(--c))}
.wf-fields{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:12px 0}
.wf-field{border:1px solid var(--l);border-radius:8px;padding:9px 11px;background:color-mix(in srgb,var(--c) 94%,var(--b))}
.wf-field span{display:block;font-size:11px;color:var(--m);margin-bottom:3px;text-transform:uppercase;letter-spacing:.04em}
.wf-field strong{font-size:13px;word-break:break-word}
.wf-alert{padding:10px 12px;border-radius:8px;border:1px solid var(--l);background:color-mix(in srgb,var(--b) 8%,var(--c));font-size:13px}
.wf-alert.err{border-color:color-mix(in srgb,var(--r) 40%,var(--l));background:color-mix(in srgb,var(--r) 10%,var(--c));color:var(--r)}
.wf-alert.ok{border-color:color-mix(in srgb,var(--g) 40%,var(--l));background:color-mix(in srgb,var(--g) 10%,var(--c));color:var(--g)}
.wf-sub{margin-top:12px;border-top:1px solid var(--l);padding-top:10px}.wf-sub h4{margin:0 0 8px;font-size:13px}
.wf-sub-item{border:1px solid var(--l);border-radius:8px;padding:8px 10px;font-size:12px;margin-bottom:6px}
@media(max-width:1100px){.wf-layout{grid-template-columns:1fr}.wf-detail{position:static}}
@media(max-width:900px){.wf-kpis{grid-template-columns:1fr 1fr}.wf-fields{grid-template-columns:1fr}}
</style>
<script>
(function () {
    var root = document.getElementById('procDeliveryRoot');
    if (!root || root.getAttribute('data-bound') === '1') return;
    root.setAttribute('data-bound', '1');
    var selectedId = 0, current = null, allRows = [];

    function apiUrl(path) {
        var base = (window.PROCUREMENT_BASE || (window.location.origin + '/index.php/procurement')).replace(/\/$/, '');
        var q = (typeof window.procCurrentQueryString === 'function') ? window.procCurrentQueryString() : '';
        if (!q && window.location.search) q = window.location.search;
        return base + path + (q || '');
    }
    function alertBox(msg, err) {
        var el = document.getElementById('procDeliveryAlert');
        if (!el) return;
        el.style.display = msg ? 'block' : 'none';
        el.textContent = msg || '';
        el.className = 'wf-alert' + (err ? ' err' : (msg ? ' ok' : ''));
    }
    function esc(s) { return String(s == null ? '' : s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
    function dash(v) { return (v == null || v === '') ? '—' : String(v); }
    function ask(label, def) {
        if (window.ErpDialog && ErpDialog.prompt) return ErpDialog.prompt(label, def || '');
        return Promise.resolve(window.prompt(label, def || ''));
    }
    function post(path, body) {
        var fd = new FormData();
        Object.keys(body || {}).forEach(function (k) { fd.append(k, body[k]); });
        return fetch(apiUrl(path), { method: 'POST', credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' }, body: fd }).then(function (r) { return r.json(); });
    }
    function tone(s) {
        s = String(s || '').toLowerCase();
        if (s.indexOf('approved') >= 0 || s === 'delivered' || s === 'closed') return 'green';
        if (s.indexOf('delay') >= 0 || s.indexOf('reject') >= 0) return 'red';
        return 'amber';
    }
    function field(l, v) { return '<div class="wf-field"><span>' + esc(l) + '</span><strong>' + esc(v) + '</strong></div>'; }
    function needsReview(r) { return r.backfill_review_pending == 1 || r.needs_procurement_review == 1; }

    function renderDetail(d) {
        current = d || null;
        var empty = document.getElementById('procDeliveryDetailEmpty');
        var content = document.getElementById('procDeliveryDetailContent');
        if (!d) { empty.style.display = 'block'; content.style.display = 'none'; return; }
        empty.style.display = 'none'; content.style.display = 'block';
        var st = String(d.case_status || '');
        document.getElementById('procDeliveryDetailTitle').textContent = (d.po_no || ('PO #' + (d.po_id || ''))) + ' · Case #' + (d.id || '');
        document.getElementById('procDeliveryDetailSummary').textContent = (d.vendor_name || 'Vendor') + ' · ' + dash(st);
        var chip = document.getElementById('procDeliveryStatusChip');
        chip.className = 'wf-chip ' + tone(st);
        chip.textContent = st.replace(/_/g, ' ') || '—';
        document.getElementById('procDeliveryFields').innerHTML = [
            field('PO', dash(d.po_no || d.po_id)),
            field('Vendor', dash(d.vendor_name)),
            field('Original date', dash(d.original_delivery_date)),
            field('Current date', dash(d.current_delivery_date)),
            field('Approved revised', dash(d.approved_revised_date)),
            field('Vendor confirmed', dash(d.vendor_confirmed_date)),
            field('Status', dash(st)),
            field('Needs review', needsReview(d) ? 'Yes' : 'No')
        ].join('');
        var acts = '';
        if (needsReview(d)) acts += '<button type="button" class="wf-btn" data-act="clear">Clear backfill review</button>';
        acts += '<button type="button" class="wf-btn" data-act="rating">Propose rating (review only)</button>';
        var pendingRev = null;
        (d.revisions || []).forEach(function (rev) {
            var ds = String(rev.decision_status || rev.status || '').toLowerCase();
            if (!pendingRev && (ds === '' || ds === 'pending' || ds === 'requested')) pendingRev = rev;
        });
        if (pendingRev) {
            acts += '<button type="button" class="wf-btn primary" data-act="approve" data-rev="' + pendingRev.id + '">Approve revision</button>';
            acts += '<button type="button" class="wf-btn" data-act="reject" data-rev="' + pendingRev.id + '">Reject revision</button>';
        }
        document.getElementById('procDeliveryActions').innerHTML = acts;
        var extras = '';
        var responses = d.responses || [];
        if (responses.length) {
            extras += '<div class="wf-sub"><h4>Vendor responses</h4>' + responses.map(function (x) {
                return '<div class="wf-sub-item">' + esc(dash(x.response_type || x.response_status)) + ' · ' + esc(dash(x.requested_revised_date || x.created_at)) + '<div class="muted">' + esc(dash(x.remarks || x.message)) + '</div></div>';
            }).join('') + '</div>';
        }
        var revisions = d.revisions || [];
        if (revisions.length) {
            extras += '<div class="wf-sub"><h4>Revisions</h4>' + revisions.map(function (x) {
                return '<div class="wf-sub-item">#' + esc(x.id) + ' · ' + esc(dash(x.requested_revised_date)) + ' · ' + esc(dash(x.decision_status || 'pending')) + '</div>';
            }).join('') + '</div>';
        }
        var items = d.items || [];
        if (items.length) {
            extras += '<div class="wf-sub"><h4>Line items</h4>' + items.map(function (x) {
                return '<div class="wf-sub-item">' + esc(dash(x.item_name || x.sku || x.po_item_id)) + ' · ' + esc(dash(x.item_status || x.status)) + '</div>';
            }).join('') + '</div>';
        }
        document.getElementById('procDeliveryExtras').innerHTML = extras;
    }

    function updateKpis(rows) {
        var review = 0, revised = 0, delayed = 0;
        rows.forEach(function (r) {
            if (needsReview(r)) review++;
            var s = String(r.case_status || '');
            if (s.indexOf('revised') >= 0) revised++;
            if (s.indexOf('delay') >= 0) delayed++;
        });
        var box = document.getElementById('procDeliveryKpis');
        box.querySelector('[data-k="total"]').textContent = rows.length;
        box.querySelector('[data-k="review"]').textContent = review;
        box.querySelector('[data-k="revised"]').textContent = revised;
        box.querySelector('[data-k="delayed"]').textContent = delayed;
    }
    function filtered() {
        var q = ((document.getElementById('procDeliverySearch')||{}).value||'').toLowerCase().trim();
        var st = ((document.getElementById('procDeliveryFilter')||{}).value||'');
        return allRows.filter(function (r) {
            if (st === 'review' && !needsReview(r)) return false;
            if (st && st !== 'review' && String(r.case_status||'') !== st) return false;
            if (!q) return true;
            return [r.po_no,r.vendor_name,r.case_status,r.id].join(' ').toLowerCase().indexOf(q) >= 0;
        });
    }
    function renderTable() {
        var tbody = document.querySelector('#procDeliveryTable tbody');
        updateKpis(allRows);
        var rows = filtered();
        if (!allRows.length) { tbody.innerHTML = '<tr><td colspan="7" class="muted">No delivery cases yet. Cases appear after a vendor accepts a PO.</td></tr>'; return; }
        if (!rows.length) { tbody.innerHTML = '<tr><td colspan="7" class="muted">No rows match this filter.</td></tr>'; return; }
        tbody.innerHTML = rows.map(function (r) {
            var active = String(r.id) === String(selectedId) ? ' is-active' : '';
            return '<tr class="' + active + '"><td><strong>' + esc(r.po_no || ('#' + r.po_id)) + '</strong></td><td>' + esc(r.vendor_name || '—') + '</td>' +
                '<td>' + esc(dash(r.original_delivery_date)) + '</td><td>' + esc(dash(r.current_delivery_date)) + '</td>' +
                '<td><span class="wf-chip ' + tone(r.case_status) + '">' + esc(String(r.case_status||'—').replace(/_/g,' ')) + '</span></td>' +
                '<td>' + (needsReview(r) ? 'Yes' : 'No') + '</td>' +
                '<td><button type="button" class="wf-btn" onclick="window.procDeliveryOpen(' + Number(r.id) + ');return false;">Open</button></td></tr>';
        }).join('');
    }
    function openCase(id) {
        selectedId = parseInt(id, 10) || 0;
        if (!selectedId) return;
        alertBox('', false);
        var row = null;
        for (var i = 0; i < allRows.length; i++) if (String(allRows[i].id) === String(selectedId)) { row = allRows[i]; break; }
        renderDetail(row || { id: selectedId, case_status: 'loading' });
        renderTable();
        fetch(apiUrl('/delivery/cases/' + selectedId), { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (json) {
                if (!json || !json.success) { alertBox((json && json.message) || 'Case not found', true); return; }
                renderDetail(json.data || {});
                var panel = document.getElementById('procDeliveryDetail');
                if (panel && window.matchMedia && window.matchMedia('(max-width:1100px)').matches) panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
            })
            .catch(function (e) { alertBox(String(e), true); });
    }
    window.procDeliveryOpen = openCase;

    function loadCases() {
        fetch(apiUrl('/delivery/cases'), { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (json) {
                if (!json || !json.success) {
                    allRows = [];
                    var msg = (json && json.message) || 'Unable to load cases.';
                    if (/disabled/i.test(msg)) msg += ' Enable in Settings → Workflows.';
                    document.querySelector('#procDeliveryTable tbody').innerHTML = '<tr><td colspan="7">' + esc(msg) + '</td></tr>';
                    return;
                }
                allRows = json.data || [];
                renderTable();
            })
            .catch(function () { alertBox('Failed to load delivery cases.', true); });
    }

    root.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-act]');
        if (!btn || !selectedId) return;
        var act = btn.getAttribute('data-act');
        if (act === 'clear') {
            post('/delivery/cases/' + selectedId + '/clear-backfill-review', {}).then(function (j) {
                alertBox(j.message || (j.success ? 'Review cleared' : 'Failed'), !j.success); loadCases(); openCase(selectedId);
            });
        } else if (act === 'rating') {
            post('/delivery/cases/' + selectedId + '/propose-rating', { responsibility: 'vendor', deduction: '0.25', reason: 'Proposed after delivery review (not auto-applied).' }).then(function (j) {
                alertBox(j.message || (j.success ? 'Rating proposed (not applied)' : 'Failed'), !j.success);
            });
        } else if (act === 'approve' || act === 'reject') {
            var revId = btn.getAttribute('data-rev');
            ask('Remarks (optional):', '').then(function (remarks) {
                if (remarks === null) return;
                post('/delivery/revisions/' + revId + '/decide', { decision: act === 'approve' ? 'approve' : 'reject', remarks: remarks || '' }).then(function (j) {
                    alertBox(j.message || (j.success ? 'Saved' : 'Failed'), !j.success); loadCases(); openCase(selectedId);
                });
            });
        }
    });
    document.getElementById('procDeliveryRefresh').onclick = function () { loadCases(); if (selectedId) openCase(selectedId); };
    document.getElementById('procDeliveryCloseDetail').onclick = function () { selectedId = 0; renderDetail(null); renderTable(); };
    document.getElementById('procDeliverySearch').oninput = renderTable;
    document.getElementById('procDeliveryFilter').onchange = renderTable;
    document.getElementById('procDeliveryRunReminders').onclick = function () {
        post('/delivery/run-reminders', {}).then(function (j) {
            alertBox(j.message || (j.success ? 'Reminders ran' : JSON.stringify(j)), !j.success);
            loadCases();
        });
    };
    renderDetail(null);
    loadCases();
})();
</script>
