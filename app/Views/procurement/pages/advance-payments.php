<?php
/** Advance payments — list + working detail panel */
?>
<section class="wf-page" data-page="advance-payments" id="procAdvanceRoot">
    <header class="wf-hero">
        <div>
            <div class="wf-eyebrow">Approval &amp; PO</div>
            <h2>Advance Payments</h2>
            <p>Proforma → Finance pays → proof → vendor receipt → final tax invoice. Proforma is never the final payable.</p>
        </div>
        <div class="wf-hero-actions">
            <button type="button" class="wf-btn primary" id="procAdvanceRequestBtn">Request advance for PO</button>
            <button type="button" class="wf-btn" id="procAdvanceRefresh">Refresh</button>
        </div>
    </header>
    <div id="procAdvanceAlert" class="wf-alert" style="display:none;"></div>
    <div class="wf-kpis" id="procAdvanceKpis">
        <div class="wf-kpi"><span>Open</span><strong data-k="open">0</strong></div>
        <div class="wf-kpi"><span>With Finance</span><strong data-k="finance">0</strong></div>
        <div class="wf-kpi"><span>Paid</span><strong data-k="paid">0</strong></div>
        <div class="wf-kpi"><span>Need final</span><strong data-k="final">0</strong></div>
    </div>
    <div class="wf-card" id="procAdvanceRequestPanel" style="display:none;">
        <div class="wf-card-head"><h3>Start advance for a PO</h3><button type="button" class="wf-btn ghost" id="procAdvanceCancelRequest">Close</button></div>
        <div class="wf-form-row">
            <label>PO ID<input type="number" id="procAdvancePoId" min="1" placeholder="35"></label>
            <label>Amount (₹)<input type="number" id="procAdvanceAmount" min="0.01" step="0.01" placeholder="100"></label>
            <label class="wf-grow">Note<input type="text" id="procAdvanceNote" placeholder="Vendor asked advance"></label>
            <button type="button" class="wf-btn primary" id="procAdvanceSubmitRequest">Submit to Finance</button>
        </div>
    </div>
    <div class="wf-layout">
        <div class="wf-card">
            <div class="wf-toolbar">
                <input type="search" id="procAdvanceSearch" placeholder="Search PO, vendor, proforma…">
                <select id="procAdvanceStatusFilter">
                    <option value="">All statuses</option>
                    <option value="requested">Requested</option>
                    <option value="proforma_received">Proforma received</option>
                    <option value="sent_to_finance">With Finance</option>
                    <option value="advance_paid">Paid</option>
                    <option value="vendor_ack_pending">Awaiting vendor ack</option>
                    <option value="final_invoice_pending">Awaiting final invoice</option>
                    <option value="final_invoice_received">Final invoice received</option>
                </select>
            </div>
            <div class="wf-table-wrap"><table class="wf-table" id="procAdvanceTable"><thead><tr>
                <th>PO</th><th>Vendor</th><th>Amount</th><th>Status</th><th>Proforma</th><th>Next step</th><th></th>
            </tr></thead><tbody><tr><td colspan="7" class="muted">Loading…</td></tr></tbody></table></div>
        </div>
        <aside class="wf-card wf-detail" id="procAdvanceDetail">
            <div id="procAdvanceDetailEmpty" class="wf-empty"><strong>Select an advance</strong><p>Click <b>Open</b> on a row to review and act.</p></div>
            <div id="procAdvanceDetailContent" style="display:none;">
                <div class="wf-card-head">
                    <div><h3 id="procAdvanceDetailTitle">Advance</h3><p class="muted" id="procAdvanceDetailSummary"></p></div>
                    <button type="button" class="wf-btn ghost" id="procAdvanceCloseDetail">Close</button>
                </div>
                <div class="wf-status-row"><span class="wf-chip" id="procAdvanceStatusChip">—</span><span class="muted" id="procAdvanceNextStep"></span></div>
                <div class="wf-fields" id="procAdvanceFields"></div>
                <div class="wf-actions" id="procAdvanceActions"></div>
                <div id="procAdvanceExtras"></div>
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
.wf-hero-actions,.wf-actions,.wf-form-row,.wf-toolbar,.wf-card-head,.wf-status-row{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.wf-card{padding:14px 16px}.wf-card-head{justify-content:space-between;align-items:flex-start;margin-bottom:10px}
.wf-card-head h3{margin:0 0 4px;font-size:16px}.muted{color:var(--m)}
.wf-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}.wf-kpi{padding:12px 14px}
.wf-kpi span{display:block;color:var(--m);font-size:12px;margin-bottom:4px}.wf-kpi strong{font-size:22px}
.wf-layout{display:grid;grid-template-columns:minmax(0,1.35fr) minmax(300px,.9fr);gap:14px;align-items:start}
.wf-detail{position:sticky;top:12px;min-height:260px}
.wf-empty{padding:32px 12px;text-align:center;color:var(--m)}.wf-empty strong{display:block;color:var(--t);margin-bottom:6px}
.wf-btn{appearance:none;border:1px solid var(--l);background:var(--c);color:var(--t);border-radius:8px;padding:8px 12px;font-size:13px;font-weight:600;cursor:pointer}
.wf-btn.primary{background:var(--b);border-color:var(--b);color:#fff}.wf-btn.ghost{background:transparent}
.wf-form-row{align-items:flex-end}.wf-form-row label{display:grid;gap:4px;font-size:12px;color:var(--m);font-weight:600}
.wf-form-row input,.wf-toolbar input,.wf-toolbar select{border:1px solid var(--l);border-radius:8px;padding:8px 10px;min-width:130px;background:var(--c);color:var(--t)}
.wf-grow{flex:1 1 200px}.wf-grow input{width:100%}.wf-toolbar{margin-bottom:12px}.wf-toolbar input{flex:1 1 200px}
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
    var root = document.getElementById('procAdvanceRoot');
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
        var el = document.getElementById('procAdvanceAlert');
        if (!el) return;
        el.style.display = msg ? 'block' : 'none';
        el.textContent = msg || '';
        el.className = 'wf-alert' + (err ? ' err' : (msg ? ' ok' : ''));
    }
    function money(v) {
        var n = Number(v || 0);
        return isFinite(n) ? ('₹' + n.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })) : '—';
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
        s = String(s || '');
        if (['advance_paid','vendor_acknowledged','financially_completed','advance_adjusted','closed','final_invoice_received'].indexOf(s) >= 0) return 'green';
        if (['final_invoice_pending','vendor_ack_pending','sent_to_finance','payment_processing'].indexOf(s) >= 0) return 'amber';
        if (s === 'rejected' || s === 'advance_rejected') return 'red';
        return 'amber';
    }
    function label(s) {
        var map = { requested:'Requested', proforma_received:'Proforma received', under_procurement_review:'Under review', sent_to_finance:'With Finance', advance_approved:'Approved', payment_processing:'Payment in progress', advance_paid:'Paid', vendor_ack_pending:'Awaiting vendor ack', vendor_acknowledged:'Vendor acknowledged', final_invoice_pending:'Awaiting final invoice', final_invoice_received:'Final invoice received', financially_completed:'Completed', advance_adjusted:'Adjusted' };
        return map[s] || String(s || '—').replace(/_/g, ' ');
    }
    function next(s) {
        var map = {
            requested:'1) Attach vendor proforma → 2) Send to Finance.',
            proforma_received:'Review proforma → Send to Finance.',
            sent_to_finance:'Finance pays in Banking & Cash. Refresh after paid.',
            payment_processing:'Wait for bank paid, then refresh.',
            advance_approved:'Record the bank payment (UTR).',
            advance_paid:'Email receipt to vendor — they click Acknowledge to auto-update.',
            vendor_ack_pending:'Waiting for vendor Acknowledge click (or record ack manually).',
            vendor_acknowledged:'Request final tax invoice (or link it), then Adjust advance. Shares with Finance + Inventory.',
            final_invoice_pending:'Vendor uploads final tax invoice → Finance + Inventory → then Adjust advance.',
            final_invoice_received:'Adjust advance against final. Finance pays balance; Inventory tracks delivery.',
            balance_pending:'Finance to pay remaining balance. Inventory continues delivery / GRN.',
            financially_completed:'Done.'
        };
        return map[s] || 'Open the row to continue.';
    }
    function field(l, v) { return '<div class="wf-field"><span>' + esc(l) + '</span><strong>' + esc(v) + '</strong></div>'; }
    function hasFinal(d) {
        d = d || {};
        return !!(d.final_invoice_id || (d.final_invoice_no && String(d.final_invoice_no).trim()));
    }
    function actionsHtml(s, d) {
        var b = [];
        function add(k, t, p) { b.push('<button type="button" class="wf-btn' + (p ? ' primary' : '') + '" data-act="' + k + '">' + esc(t) + '</button>'); }
        if (['requested','proforma_received','under_procurement_review'].indexOf(s) >= 0) { add('proforma','Attach / update proforma'); add('finance','Send to Finance', true); }
        else if (['sent_to_finance','advance_approved','payment_processing'].indexOf(s) >= 0) { add('finance','Refresh Finance send'); add('record','Record payment', true); }
        else if (s === 'advance_paid') { add('proof','Email receipt + Acknowledge link', true); add('print','Print / PDF receipt'); add('ack','Mark acknowledged manually'); }
        else if (s === 'vendor_ack_pending') { add('proof','Resend email (Acknowledge button)', true); add('print','Print / PDF receipt'); add('ack','Mark acknowledged manually'); }
        else if (['vendor_acknowledged','final_invoice_pending'].indexOf(s) >= 0) {
            if (hasFinal(d)) {
                add('adjust','Adjust advance against final', true);
                add('requestFinal','Resend final invoice request');
                add('print','Print / PDF receipt');
            } else {
                add('requestFinal','Request final tax invoice from vendor', true);
                add('final','Link final invoice manually');
                add('adjust','Adjust advance against final');
                add('print','Print / PDF receipt');
            }
        }
        else if (s === 'final_invoice_received' || s === 'balance_pending') {
            add('adjust','Adjust advance against final', true);
            add('print','Print / PDF receipt');
            add('requestFinal','Resend final invoice request');
        }
        else if (['financially_completed','advance_adjusted','closed'].indexOf(s) >= 0) { add('print','Print / PDF receipt'); add('proof','Resend receipt email'); }
        else { add('proforma','Attach proforma'); add('finance','Send to Finance', true); }
        return b.join('');
    }
    function renderDetail(d) {
        current = d || null;
        var empty = document.getElementById('procAdvanceDetailEmpty');
        var content = document.getElementById('procAdvanceDetailContent');
        if (!d) {
            if (empty) empty.style.display = 'block';
            if (content) content.style.display = 'none';
            return;
        }
        if (empty) empty.style.display = 'none';
        if (content) content.style.display = 'block';
        var s = String(d.status || '');
        document.getElementById('procAdvanceDetailTitle').textContent = (d.po_label || d.po_no || ('PO #' + (d.po_id || ''))) + ' · #' + (d.id || '');
        document.getElementById('procAdvanceDetailSummary').textContent = (d.vendor_label || d.vendor_name || 'Vendor') + ' · ' + money(d.advance_amount);
        var chip = document.getElementById('procAdvanceStatusChip');
        chip.className = 'wf-chip ' + (d.status_tone || tone(s));
        chip.textContent = d.status_label || label(s);
        document.getElementById('procAdvanceNextStep').textContent = d.next_step || next(s);
        document.getElementById('procAdvanceFields').innerHTML = [
            field('PO', dash(d.po_label || d.po_no || d.po_id)),
            field('Vendor', dash(d.vendor_label || d.vendor_name)),
            field('Amount', money(d.advance_amount)),
            field('Status', dash(d.status_label || label(s))),
            field('Proforma', dash(d.proforma_invoice_no)),
            field('Proforma date', dash(d.proforma_invoice_date)),
            field('Finance request', dash(d.finance_request_id)),
            field('Approval', dash(d.approval_status)),
            field('Vendor ack', dash(d.vendor_ack_status)),
            field('Receipt voucher', dash(d.receipt_voucher_no)),
            field('Receipt doc', d.payment_proof_document_id ? ('#' + d.payment_proof_document_id + ' (on PO)') : '—'),
            field('Final invoice', dash(d.final_invoice_no)),
            field('Final amount', d.final_invoice_amount ? money(d.final_invoice_amount) : '—'),
            field('Remarks', dash(d.remarks)),
            field('Updated', dash(d.updated_at || d.created_at))
        ].join('');
        document.getElementById('procAdvanceActions').innerHTML = actionsHtml(s, d);
        var extras = '';
        var txns = d.transactions || [];
        if (txns.length) {
            extras += '<div class="wf-sub"><h4>Payment transactions</h4>' + txns.map(function (t) {
                return '<div class="wf-sub-item">' + money(t.payment_amount) + ' · ' + esc(dash(t.payment_date)) + ' · ' + esc(dash(t.transaction_ref || t.bank_ref)) + '</div>';
            }).join('') + '</div>';
        }
        var adjs = d.adjustments || [];
        if (adjs.length) {
            extras += '<div class="wf-sub"><h4>Adjustments</h4>' + adjs.map(function (a) {
                return '<div class="wf-sub-item">' + money(a.adjusted_amount) + ' · ' + esc(dash(a.remarks || a.created_at)) + '</div>';
            }).join('') + '</div>';
        }
        document.getElementById('procAdvanceExtras').innerHTML = extras;
    }
    function updateKpis(rows) {
        var o=0,f=0,p=0,n=0;
        rows.forEach(function (r) {
            var s = String(r.status||'');
            if (['requested','proforma_received','under_procurement_review'].indexOf(s)>=0) o++;
            if (['sent_to_finance','payment_processing','advance_approved'].indexOf(s)>=0) f++;
            if (['advance_paid','vendor_ack_pending','vendor_acknowledged','financially_completed','advance_adjusted','closed'].indexOf(s)>=0) p++;
            if (['final_invoice_pending','final_invoice_received','vendor_acknowledged'].indexOf(s)>=0) n++;
        });
        var box = document.getElementById('procAdvanceKpis');
        box.querySelector('[data-k="open"]').textContent = o;
        box.querySelector('[data-k="finance"]').textContent = f;
        box.querySelector('[data-k="paid"]').textContent = p;
        box.querySelector('[data-k="final"]').textContent = n;
    }
    function filtered() {
        var q = ((document.getElementById('procAdvanceSearch')||{}).value||'').toLowerCase().trim();
        var st = ((document.getElementById('procAdvanceStatusFilter')||{}).value||'');
        return allRows.filter(function (r) {
            if (st && String(r.status||'') !== st) return false;
            if (!q) return true;
            return [r.po_label,r.po_no,r.vendor_label,r.vendor_name,r.proforma_invoice_no,r.status,r.id].join(' ').toLowerCase().indexOf(q) >= 0;
        });
    }
    function renderTable() {
        var tbody = document.querySelector('#procAdvanceTable tbody');
        updateKpis(allRows);
        var rows = filtered();
        if (!allRows.length) { tbody.innerHTML = '<tr><td colspan="7" class="muted">No advance payment records yet.</td></tr>'; return; }
        if (!rows.length) { tbody.innerHTML = '<tr><td colspan="7" class="muted">No rows match this filter.</td></tr>'; return; }
        tbody.innerHTML = rows.map(function (r) {
            var s = String(r.status||'');
            var active = String(r.id) === String(selectedId) ? ' is-active' : '';
            return '<tr class="' + active + '"><td><strong>' + esc(r.po_label||r.po_no||('#'+r.po_id)) + '</strong><div class="muted">#' + esc(r.id) + '</div></td>' +
                '<td>' + esc(r.vendor_label||r.vendor_name||'—') + '</td><td>' + money(r.advance_amount) + '</td>' +
                '<td><span class="wf-chip ' + esc(r.status_tone||tone(s)) + '">' + esc(r.status_label||label(s)) + '</span></td>' +
                '<td>' + esc(r.proforma_invoice_no||'—') + '</td><td class="muted">' + esc(r.next_step||next(s)) + '</td>' +
                '<td><button type="button" class="wf-btn" onclick="window.procAdvanceOpen(' + Number(r.id) + ');return false;">Open</button></td></tr>';
        }).join('');
    }
    function openDetail(id) {
        selectedId = parseInt(id, 10) || 0;
        if (!selectedId) return;
        alertBox('', false);
        var row = null;
        for (var i = 0; i < allRows.length; i++) if (String(allRows[i].id) === String(selectedId)) { row = allRows[i]; break; }
        if (row) renderDetail(row);
        else renderDetail({ id: selectedId, status: 'requested', advance_amount: 0 });
        renderTable();
        fetch(apiUrl('/advance/detail/' + selectedId), { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (json) {
                if (!json || !json.success) {
                    alertBox((json && json.message) || 'Unable to load advance detail.', true);
                    return;
                }
                renderDetail(json.data || {});
                var panel = document.getElementById('procAdvanceDetail');
                if (panel && window.matchMedia && window.matchMedia('(max-width:1100px)').matches) panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
            })
            .catch(function (e) { alertBox(String(e), true); });
    }
    window.procAdvanceOpen = openDetail;

    function runAct(act) {
        if (!selectedId) { alertBox('Open a row first.', true); return; }
        var d = current || {};
        if (act === 'proforma') {
            ask('Proforma invoice number:', d.proforma_invoice_no || '').then(function (no) {
                if (!no) return;
                post('/advance/proforma/' + selectedId, { proforma_invoice_no: no }).then(function (j) {
                    alertBox(j.message || (j.success ? 'Saved' : 'Failed'), !j.success); if (j.success) { loadList(); openDetail(selectedId); }
                });
            });
        } else if (act === 'finance') {
            post('/advance/submit/' + selectedId, { amount: d.advance_amount || 0 }).then(function (j) {
                alertBox(j.message || (j.success ? 'Sent' : 'Failed'), !j.success); if (j.success) { loadList(); openDetail(selectedId); }
            });
        } else if (act === 'record') {
            ask('Payment amount (₹):', String(d.advance_amount || '')).then(function (amt) {
                if (amt === null || amt === '') return;
                ask('UTR / bank reference:', '').then(function (ref) {
                    if (ref === null) return;
                    post('/advance/record-payment/' + selectedId, { payment_amount: amt, amount: amt, bank_ref: ref || '', transaction_ref: ref || '' }).then(function (j) {
                        alertBox(j.message || (j.success ? 'Recorded' : 'Failed'), !j.success); if (j.success) { loadList(); openDetail(selectedId); }
                    });
                });
            });
        } else if (act === 'proof') {
            post('/advance/send-proof/' + selectedId, { force: '1', resend: '1' }).then(function (j) {
                var msg = j.message || (j.success ? 'Receipt emailed with Acknowledge button' : 'Failed');
                if (j.success && j.data && j.data.mail && j.data.mail.ack_url) {
                    msg += ' · Vendor ack link ready.';
                }
                alertBox(msg, !j.success); if (j.success) { loadList(); openDetail(selectedId); }
            });
        } else if (act === 'print') {
            var url = (d.receipt_url || apiUrl('/advance/receipt/' + selectedId)) + (String(d.receipt_url || '').indexOf('?') >= 0 ? '&' : '?') + 'print=1';
            window.open(url, '_blank');
        } else if (act === 'ack') {
            ask('Vendor receipt voucher (optional):', d.receipt_voucher_no || '').then(function (v) {
                if (v === null) return;
                post('/advance/vendor-ack/' + selectedId, { receipt_voucher_no: v || '' }).then(function (j) {
                    alertBox(j.message || (j.success ? 'Acknowledged' : 'Failed'), !j.success); if (j.success) { loadList(); openDetail(selectedId); }
                });
            });
        } else if (act === 'requestFinal') {
            post('/advance/request-final-invoice/' + selectedId, { force: '1' }).then(function (j) {
                var msg = j.message || (j.success ? 'Final tax invoice upload link emailed to vendor' : 'Failed');
                if (j.success && j.data && j.data.upload_url) {
                    msg += ' · Upload link ready.';
                }
                alertBox(msg, !j.success); if (j.success) { loadList(); openDetail(selectedId); }
            });
        } else if (act === 'final') {
            ask('Final tax invoice number:', d.final_invoice_no || '').then(function (no) {
                if (!no) return;
                ask('Final invoice amount (₹):', String(d.final_invoice_amount || d.advance_amount || '')).then(function (amt) {
                    post('/advance/final-invoice/' + selectedId, { final_invoice_no: no, final_invoice_amount: amt || 0 }).then(function (j) {
                        alertBox(j.message || (j.success ? 'Attached' : 'Failed'), !j.success); if (j.success) { loadList(); openDetail(selectedId); }
                    });
                });
            });
        } else if (act === 'adjust') {
            var runAdjust = function (meta) {
                meta = meta || {};
                ask('Amount to adjust from advance (₹):', String(d.advance_amount || '')).then(function (adj) {
                    if (adj === null || adj === '') return;
                    post('/advance/adjust/' + selectedId, {
                        adjusted_amount: adj,
                        final_invoice_id: meta.final_invoice_id || d.final_invoice_id || 0,
                        final_invoice_no: meta.final_invoice_no || d.final_invoice_no || '',
                        final_invoice_amount: meta.final_invoice_amount || d.final_invoice_amount || 0
                    }).then(function (j) {
                        alertBox(j.message || (j.success ? 'Adjusted (Finance + Inventory notified)' : 'Failed'), !j.success);
                        if (j.success) { loadList(); openDetail(selectedId); }
                    });
                });
            };
            if (!hasFinal(d)) {
                ask('Final tax invoice number (required before adjust):', '').then(function (no) {
                    if (!no) { alertBox('Link or enter a final tax invoice before adjusting.', true); return; }
                    ask('Final invoice amount (₹):', String(d.advance_amount || '')).then(function (amt) {
                        post('/advance/final-invoice/' + selectedId, { final_invoice_no: no, final_invoice_amount: amt || 0 }).then(function (j) {
                            if (!j.success) { alertBox(j.message || 'Could not link final invoice', true); return; }
                            d.final_invoice_no = no;
                            d.final_invoice_amount = amt || 0;
                            runAdjust({ final_invoice_no: no, final_invoice_amount: amt || 0 });
                        });
                    });
                });
            } else {
                runAdjust({});
            }
        }
    }

    function loadList() {
        fetch(apiUrl('/advance/list'), { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (json) {
                if (!json || !json.success) {
                    allRows = [];
                    document.querySelector('#procAdvanceTable tbody').innerHTML = '<tr><td colspan="7">' + esc((json && json.message) || 'Unable to load') + '</td></tr>';
                    return;
                }
                allRows = json.data || [];
                renderTable();
            })
            .catch(function (e) { alertBox(String(e), true); });
    }

    root.addEventListener('click', function (e) {
        var act = e.target.closest('[data-act]');
        if (act) { e.preventDefault(); runAct(act.getAttribute('data-act')); }
    });
    document.getElementById('procAdvanceRequestBtn').onclick = function () {
        var p = document.getElementById('procAdvanceRequestPanel');
        p.style.display = p.style.display === 'none' ? 'block' : 'none';
    };
    document.getElementById('procAdvanceCancelRequest').onclick = function () { document.getElementById('procAdvanceRequestPanel').style.display = 'none'; };
    document.getElementById('procAdvanceCloseDetail').onclick = function () { selectedId = 0; renderDetail(null); renderTable(); };
    document.getElementById('procAdvanceRefresh').onclick = function () { loadList(); if (selectedId) openDetail(selectedId); };
    document.getElementById('procAdvanceSearch').oninput = renderTable;
    document.getElementById('procAdvanceStatusFilter').onchange = renderTable;
    document.getElementById('procAdvanceSubmitRequest').onclick = function () {
        var poId = parseInt(document.getElementById('procAdvancePoId').value || '0', 10);
        var amount = parseFloat(document.getElementById('procAdvanceAmount').value || '0');
        var note = (document.getElementById('procAdvanceNote').value || '').trim();
        if (!poId || !(amount > 0)) { alertBox('Enter PO ID and amount.', true); return; }
        post('/advance/request/' + poId, { amount: amount, advance_amount: amount, note: note }).then(function (j) {
            alertBox(j.message || (j.success ? 'Requested' : 'Failed'), !j.success);
            if (j.success) {
                document.getElementById('procAdvanceRequestPanel').style.display = 'none';
                loadList();
                if (j.data && j.data.advance_payment_id) openDetail(j.data.advance_payment_id);
            }
        });
    };
    renderDetail(null);
    loadList();
})();
</script>
