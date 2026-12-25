<?php
/** PRN disputes — working Open + detail panel */
?>
<section class="wf-page" data-page="prn-disputes" id="procDisputeRoot">
    <header class="wf-hero">
        <div>
            <div class="wf-eyebrow">Returns &amp; Replacement</div>
            <h2>PRN Disputes</h2>
            <p>Vendor rejections need evidence. Clarify, dispute, escalate, classify — ratings are proposed only, never auto-applied.</p>
        </div>
        <div class="wf-hero-actions">
            <button type="button" class="wf-btn" id="procDisputeRefresh">Refresh</button>
        </div>
    </header>
    <div id="procDisputeAlert" class="wf-alert" style="display:none;"></div>
    <div class="wf-kpis" id="procDisputeKpis">
        <div class="wf-kpi"><span>Open disputes</span><strong data-k="total">0</strong></div>
        <div class="wf-kpi"><span>Need review</span><strong data-k="review">0</strong></div>
        <div class="wf-kpi"><span>Clarification</span><strong data-k="clarify">0</strong></div>
        <div class="wf-kpi"><span>Escalated</span><strong data-k="esc">0</strong></div>
    </div>
    <div class="wf-layout">
        <div class="wf-card">
            <div class="wf-toolbar">
                <input type="search" id="procDisputeSearch" placeholder="Search PRN, PO, vendor…">
                <select id="procDisputeFilter">
                    <option value="">All dispute statuses</option>
                    <option value="procurement_review_required">Review required</option>
                    <option value="clarification_requested">Clarification</option>
                    <option value="disputed">Disputed</option>
                    <option value="escalated">Escalated</option>
                    <option value="vendor_rejection_accepted">Accepted</option>
                </select>
            </div>
            <div class="wf-table-wrap"><table class="wf-table" id="procDisputeTable"><thead><tr>
                <th>PRN</th><th>PO</th><th>Vendor</th><th>Return</th><th>Dispute</th><th>Class</th><th>SLA</th><th></th>
            </tr></thead><tbody><tr><td colspan="8" class="muted">Loading…</td></tr></tbody></table></div>
        </div>
        <aside class="wf-card wf-detail" id="procDisputeDetail">
            <div id="procDisputeDetailEmpty" class="wf-empty"><strong>Select a dispute</strong><p>Click <b>Open</b> to review evidence and take action.</p></div>
            <div id="procDisputeDetailContent" style="display:none;">
                <div class="wf-card-head">
                    <div><h3 id="procDisputeDetailTitle">Dispute</h3><p class="muted" id="procDisputeDetailSummary"></p></div>
                    <button type="button" class="wf-btn ghost" id="procDisputeCloseDetail">Close</button>
                </div>
                <div class="wf-status-row"><span class="wf-chip" id="procDisputeStatusChip">—</span></div>
                <div class="wf-fields" id="procDisputeFields"></div>
                <div class="wf-actions" id="procDisputeActions">
                    <button type="button" class="wf-btn" data-act="accept">Accept rejection</button>
                    <button type="button" class="wf-btn" data-act="clarify">Request clarification</button>
                    <button type="button" class="wf-btn primary" data-act="dispute">Dispute</button>
                    <button type="button" class="wf-btn" data-act="escalate">Escalate</button>
                    <button type="button" class="wf-btn" data-act="classify">Classify</button>
                </div>
                <div id="procDisputeExtras"></div>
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
    var root = document.getElementById('procDisputeRoot');
    if (!root || root.getAttribute('data-bound') === '1') return;
    root.setAttribute('data-bound', '1');
    var selectedId = 0, currentReturn = null, allRows = [];

    function apiUrl(path) {
    var base = (window.PROCUREMENT_BASE || (window.location.origin + '/index.php/procurement')).replace(/\/$/, '');
        var q = (typeof window.procCurrentQueryString === 'function') ? window.procCurrentQueryString() : '';
        if (!q && window.location.search) q = window.location.search;
        return base + path + (q || '');
    }
    function alertBox(msg, err) {
        var el = document.getElementById('procDisputeAlert');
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
        if (s.indexOf('accept') >= 0 || s === 'closed' || s === 'resolved') return 'green';
        if (s.indexOf('escalat') >= 0 || s.indexOf('reject') >= 0 || s === 'disputed') return 'red';
        return 'amber';
    }
    function formatMessageBody(body) {
        var raw = String(body == null ? '' : body).trim();
        if (!raw) return '—';
        if (raw.charAt(0) === '{' || raw.charAt(0) === '[') {
            try {
                var o = JSON.parse(raw);
                if (o && typeof o === 'object' && !Array.isArray(o)) {
                    var lines = [];
                    if (o.rejection_reason) lines.push('Reason: ' + o.rejection_reason);
                    if (o.rejection_explanation) lines.push('Explanation: ' + o.rejection_explanation);
                    if (o.disputed_item) lines.push('Item: ' + o.disputed_item);
                    if (o.disputed_qty != null && o.disputed_qty !== '') lines.push('Qty: ' + o.disputed_qty);
                    if (o.vendor_contact_person) lines.push('Contact: ' + o.vendor_contact_person);
                    if (o.evidence_document_id) lines.push('Evidence doc #' + o.evidence_document_id);
                    if (o.vendor_remarks) lines.push('Remarks: ' + o.vendor_remarks);
                    if (lines.length) return lines.join('\n');
                }
            } catch (e) {}
        }
        return raw;
    }
    function field(l, v) { return '<div class="wf-field"><span>' + esc(l) + '</span><strong>' + esc(v) + '</strong></div>'; }

    function renderDetail(ret, thread) {
        currentReturn = ret || null;
        var empty = document.getElementById('procDisputeDetailEmpty');
        var content = document.getElementById('procDisputeDetailContent');
        if (!ret) { empty.style.display = 'block'; content.style.display = 'none'; return; }
        empty.style.display = 'none'; content.style.display = 'block';
        var ds = String(ret.dispute_status || '');
        document.getElementById('procDisputeDetailTitle').textContent = (ret.return_no || ('PRN #' + (ret.id || '')));
        document.getElementById('procDisputeDetailSummary').textContent = (ret.vendor_name || ('Vendor #' + (ret.vendor_id || ''))) + ' · PO ' + dash(ret.po_no || ret.po_id);
        var chip = document.getElementById('procDisputeStatusChip');
        chip.className = 'wf-chip ' + tone(ds || ret.return_status);
        chip.textContent = (ds || ret.return_status || '—').replace(/_/g, ' ');
        document.getElementById('procDisputeFields').innerHTML = [
            field('PRN', dash(ret.return_no || ret.id)),
            field('PO', dash(ret.po_no || ret.po_id)),
            field('Vendor', dash(ret.vendor_name || ret.vendor_id)),
            field('Return status', dash(ret.return_status)),
            field('Dispute status', dash(ret.dispute_status)),
            field('Classification', dash(ret.rejection_classification)),
            field('SLA due', dash(ret.sla_due_at)),
            field('Vendor accept', dash(ret.vendor_accept_status))
        ].join('');
        var extras = '';
        var messages = (thread && thread.messages) || [];
        var actions = (thread && thread.actions) || [];
        if (messages.length) {
            extras += '<div class="wf-sub"><h4>Message thread</h4>' + messages.map(function (m) {
                return '<div class="wf-sub-item"><strong>' + esc(dash(m.sent_by_role || m.message_type)) + '</strong> · ' + esc(dash(m.created_at)) + '<div style="white-space:pre-wrap;margin-top:4px">' + esc(formatMessageBody(m.message_body)) + '</div></div>';
            }).join('') + '</div>';
        } else {
            extras += '<div class="wf-sub"><h4>Message thread</h4><div class="muted">No messages yet.</div></div>';
        }
        if (actions.length) {
            extras += '<div class="wf-sub"><h4>Actions</h4>' + actions.map(function (a) {
                return '<div class="wf-sub-item">' + esc(dash(a.action_key)) + ' · ' + esc(dash(a.created_at)) + '<div class="muted">' + esc(dash(a.remarks)) + '</div></div>';
            }).join('') + '</div>';
        }
        document.getElementById('procDisputeExtras').innerHTML = extras;
    }

    function updateKpis(rows) {
        var review = 0, clarify = 0, esc = 0;
        rows.forEach(function (r) {
            var s = String(r.dispute_status || '');
            if (s === 'procurement_review_required' || !s) review++;
            if (s === 'clarification_requested') clarify++;
            if (s === 'escalated') esc++;
        });
        var box = document.getElementById('procDisputeKpis');
        box.querySelector('[data-k="total"]').textContent = rows.length;
        box.querySelector('[data-k="review"]').textContent = review;
        box.querySelector('[data-k="clarify"]').textContent = clarify;
        box.querySelector('[data-k="esc"]').textContent = esc;
    }
    function filtered() {
        var q = ((document.getElementById('procDisputeSearch')||{}).value||'').toLowerCase().trim();
        var st = ((document.getElementById('procDisputeFilter')||{}).value||'');
        return allRows.filter(function (r) {
            if (st && String(r.dispute_status||'') !== st) return false;
            if (!q) return true;
            return [r.return_no,r.po_no,r.po_id,r.vendor_name,r.dispute_status,r.id].join(' ').toLowerCase().indexOf(q) >= 0;
        });
    }
    function renderTable() {
        var tbody = document.querySelector('#procDisputeTable tbody');
        updateKpis(allRows);
        var rows = filtered();
        if (!allRows.length) { tbody.innerHTML = '<tr><td colspan="8" class="muted">No open PRN disputes.</td></tr>'; return; }
        if (!rows.length) { tbody.innerHTML = '<tr><td colspan="8" class="muted">No rows match this filter.</td></tr>'; return; }
        tbody.innerHTML = rows.map(function (r) {
            var active = String(r.id) === String(selectedId) ? ' is-active' : '';
            return '<tr class="' + active + '"><td><strong>' + esc(r.return_no || r.id) + '</strong></td><td>' + esc(dash(r.po_no || r.po_id)) + '</td>' +
                '<td>' + esc(dash(r.vendor_name || r.vendor_id)) + '</td><td>' + esc(dash(r.return_status)) + '</td>' +
                '<td><span class="wf-chip ' + tone(r.dispute_status) + '">' + esc(dash(r.dispute_status).replace(/_/g,' ')) + '</span></td>' +
                '<td>' + esc(dash(r.rejection_classification)) + '</td><td>' + esc(dash(r.sla_due_at)) + '</td>' +
                '<td><button type="button" class="wf-btn" onclick="window.procDisputeOpen(' + Number(r.id) + ');return false;">Open</button></td></tr>';
        }).join('');
    }
    function openThread(id) {
        selectedId = parseInt(id, 10) || 0;
        if (!selectedId) return;
        alertBox('', false);
        var row = null;
        for (var i = 0; i < allRows.length; i++) if (String(allRows[i].id) === String(selectedId)) { row = allRows[i]; break; }
        renderDetail(row || { id: selectedId }, { messages: [], actions: [] });
        renderTable();
        fetch(apiUrl('/returns/dispute/thread/' + selectedId), { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (json) {
                if (!json || !json.success) { alertBox((json && json.message) || 'Unable to load dispute thread', true); return; }
                var data = json.data || {};
                var ret = data.return && Object.keys(data.return).length ? data.return : (row || { id: selectedId });
                renderDetail(ret, data);
                var panel = document.getElementById('procDisputeDetail');
                if (panel && window.matchMedia && window.matchMedia('(max-width:1100px)').matches) panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
            })
            .catch(function (e) { alertBox(String(e), true); });
    }
    window.procDisputeOpen = openThread;

    function loadList() {
        fetch(apiUrl('/returns/dispute/list'), { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (json) {
                if (!json || !json.success) {
                    allRows = [];
                    var msg = (json && json.message) || 'Unable to load disputes.';
                    if (/disabled/i.test(msg)) msg += ' Enable in Settings → Workflows.';
                    document.querySelector('#procDisputeTable tbody').innerHTML = '<tr><td colspan="8">' + esc(msg) + '</td></tr>';
                    return;
                }
                allRows = json.data || [];
                renderTable();
            })
            .catch(function () { alertBox('Network error loading disputes.', true); });
    }

    root.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-act]');
        if (!btn || !selectedId) return;
        var act = btn.getAttribute('data-act');
        if (act === 'accept') {
            ask('Remarks (required) to accept vendor rejection:', '').then(function (remarks) {
                if (!remarks) return;
                post('/returns/dispute/accept-rejection/' + selectedId, { remarks: remarks }).then(function (j) {
                    alertBox(j.message || (j.success ? 'Accepted' : 'Failed'), !j.success); loadList(); openThread(selectedId);
                });
            });
        } else if (act === 'clarify') {
            ask('Clarification message:', '').then(function (message) {
                if (!message) return;
                post('/returns/dispute/request-clarification/' + selectedId, { message: message }).then(function (j) {
                    var msg = j.message || (j.success ? 'Sent' : 'Failed');
                    if (j.success && j.data && j.data.clarify_url) {
                        msg += ' · Vendor reply link ready.';
                    }
                    alertBox(msg, !j.success);
                    loadList();
                    openThread(selectedId);
        });
    });
        } else if (act === 'dispute') {
            ask('Dispute message:', '').then(function (message) {
        if (!message) return;
                post('/returns/dispute/dispute-rejection/' + selectedId, { message: message }).then(function (j) {
                    alertBox(j.message || (j.success ? 'Disputed' : 'Failed'), !j.success); loadList(); openThread(selectedId);
        });
    });
        } else if (act === 'escalate') {
            post('/returns/dispute/escalate/' + selectedId, { escalate_to: 'procurement_manager', remarks: 'Escalated from UI' }).then(function (j) {
                alertBox(j.message || (j.success ? 'Escalated' : 'Failed'), !j.success); openThread(selectedId); loadList();
            });
        } else if (act === 'classify') {
            ask('Classification (justified / partially_justified / unjustified / insufficient_evidence / contractual_dispute / pending_review):', 'pending_review').then(function (cls) {
                if (!cls) return;
                post('/returns/dispute/classify/' + selectedId, { rejection_classification: cls, propose_rating: '0', remarks: 'UI classify' }).then(function (j) {
                    alertBox(j.message || (j.success ? 'Classified' : 'Failed'), !j.success); openThread(selectedId); loadList();
        });
    });
        }
    });
    document.getElementById('procDisputeRefresh').onclick = function () { loadList(); if (selectedId) openThread(selectedId); };
    document.getElementById('procDisputeCloseDetail').onclick = function () { selectedId = 0; renderDetail(null); renderTable(); };
    document.getElementById('procDisputeSearch').oninput = renderTable;
    document.getElementById('procDisputeFilter').onchange = renderTable;
    renderDetail(null);
    loadList();
})();
</script>
