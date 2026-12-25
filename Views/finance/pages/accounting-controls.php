<?php
$dataUrl = site_url('finance/accounting-controls/data');
$periodUrl = site_url('finance/accounting-controls/period');
$bankImportUrl = site_url('finance/accounting-controls/bank-import');
$bankMatchUrl = site_url('finance/accounting-controls/bank-import');
$financeAuthQuery = isset($finance_auth_query) ? (string) $finance_auth_query : '';
?>
<section class="finance-page fincore-ac-page" data-ac-page data-finance-auth-query="<?= esc($financeAuthQuery) ?>">
    <style>
        .fincore-ac-page { display: grid; gap: 12px; color: var(--erp-text, #0f172a); }
        .ac-card { background: var(--erp-surface, #fff); border: 1px solid var(--erp-line, #e2e8f0); border-radius: 16px; padding: 14px; box-shadow: var(--erp-shadow-sm, 0 8px 24px rgba(15,23,42,.06)); }
        .ac-kpi-row { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; }
        .ac-kpi { padding: 0; border: 0; background: transparent; box-shadow: none; }
        .ac-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 10px; }
        .ac-head strong { font-size: 16px; }
        .ac-table { width: 100%; border-collapse: collapse; font-size: 12px; }
        .ac-table th, .ac-table td { padding: 8px 10px; border-bottom: 1px solid #e2e8f0; text-align: left; }
        .ac-badge { display: inline-flex; padding: 2px 8px; border-radius: 999px; font-size: 10px; font-weight: 650; text-transform: capitalize; }
        .ac-badge.open { background: #dcfce7; color: #166534; }
        .ac-badge.closed { background: #fef3c7; color: #92400e; }
        .ac-badge.locked { background: #fee2e2; color: #991b1b; }
        .ac-btn { border: 1px solid #cbd5e1; background: #fff; border-radius: 10px; padding: 6px 10px; font-size: 11px; font-weight: 650; cursor: pointer; }
        .ac-btn.primary { background: #6d28d9; border-color: #6d28d9; color: #fff; }
        .ac-grid-2 { display: grid; grid-template-columns: 1.2fr .8fr; gap: 12px; }
        .ac-textarea { width: 100%; min-height: 120px; border: 1px solid #cbd5e1; border-radius: 12px; padding: 10px; font: inherit; }
        .ac-empty { padding: 20px; text-align: center; color: #64748b; font-size: 12px; }
        @media (max-width: 960px) { .ac-kpi-row, .ac-grid-2 { grid-template-columns: 1fr; } }
    </style>

    <article class="ac-card">
        <div class="ac-head">
            <div>
                <strong>Enterprise Accounting Controls</strong>
                <div style="font-size:11px;color:#64748b;margin-top:4px;">Posting rules, fiscal period locking, immutable audit trail, bank statement import and tax compliance.</div>
            </div>
            <button class="ac-btn" type="button" data-ac-action="refresh">Refresh</button>
        </div>
        <div class="ac-kpi-row" data-ac-kpis></div>
    </article>

    <div class="ac-grid-2">
        <article class="ac-card" data-ac-section="periods">
            <div class="ac-head"><strong>Fiscal Periods</strong></div>
            <div data-ac-periods><div class="ac-empty">Loading periods...</div></div>
        </article>
        <article class="ac-card" data-ac-section="tax">
            <div class="ac-head"><strong>Tax Compliance</strong></div>
            <div data-ac-tax><div class="ac-empty">Loading tax summary...</div></div>
        </article>
    </div>

    <div class="ac-grid-2">
        <article class="ac-card" data-ac-section="audit">
            <div class="ac-head"><strong>Immutable Audit Trail</strong><span style="font-size:10px;color:#64748b;">Append-only events</span></div>
            <div data-ac-audit><div class="ac-empty">Loading audit events...</div></div>
        </article>
        <article class="ac-card" data-ac-section="bank">
            <div class="ac-head"><strong>Bank Statement Import</strong></div>
            <form data-ac-bank-form>
                <textarea class="ac-textarea" name="csv_text" placeholder="Paste CSV with headers: Date, Description, Debit, Credit, Balance, Reference"></textarea>
                <div style="display:flex;gap:8px;margin-top:8px;">
                    <input type="file" name="statement_file" accept=".csv,text/csv">
                    <button class="ac-btn primary" type="submit">Import Statement</button>
                </div>
            </form>
            <div style="margin-top:12px;" data-ac-bank-imports></div>
        </article>
    </div>

    <script>
    (function () {
        var root = document.querySelector('[data-ac-page]');
        if (!root || root.dataset.acReady === '1') return;
        root.dataset.acReady = '1';

        var urls = {
            data: <?= json_encode($dataUrl) ?>,
            period: <?= json_encode($periodUrl) ?>,
            bankImport: <?= json_encode($bankImportUrl) ?>,
            bankMatch: <?= json_encode($bankMatchUrl) ?>
        };

        function esc(v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function (s) { return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]); }); }
        function apiUrl(base, params) {
            var url = new URL(base, window.location.origin);
            var auth = root.getAttribute('data-finance-auth-query') || '';
            if (auth) { new URLSearchParams(auth.charAt(0) === '?' ? auth.slice(1) : auth).forEach(function (v, k) { url.searchParams.set(k, v); }); }
            Object.keys(params || {}).forEach(function (k) { if (params[k] !== '' && params[k] != null) url.searchParams.set(k, params[k]); });
            return url.toString();
        }
        function fetchJson(url, options) {
            options = options || {};
            options.credentials = 'same-origin';
            options.headers = Object.assign({ 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }, options.headers || {});
            return fetch(apiUrl(url, {}), options).then(function (r) {
                return r.text().then(function (t) {
                    var j = null;
                    if (t && String(t).trim() !== '') {
                        try { j = JSON.parse(t); } catch (e) { throw new Error('Invalid JSON response (HTTP ' + r.status + ').'); }
                    }
                    if (!j) {
                        throw new Error('Empty server response (HTTP ' + r.status + '). Check accounting-controls routes.');
                    }
                    if (!r.ok || !(j.success === true || j.status === true)) {
                        throw new Error(j.message || 'Request failed');
                    }
                    return j;
                });
            });
        }

        function showError(message) {
            ['[data-ac-periods]', '[data-ac-tax]', '[data-ac-audit]', '[data-ac-bank-imports]'].forEach(function (selector) {
                var node = root.querySelector(selector);
                if (node) {
                    node.innerHTML = '<div class="ac-empty">' + esc(message) + '</div>';
                }
            });
        }

        function renderKpis(kpis) {
            var box = root.querySelector('[data-ac-kpis]');
            if (window.FinCoreKpi && box) {
                FinCoreKpi.renderRow(box, kpis || [], {
                    cardClass: 'ac-kpi fc-kpi-card',
                    limit: 6,
                    noteClass: 'note gl-kpi-note',
                    attrs: function (k, index) {
                        var sections = ['periods', 'periods', 'periods', 'audit', 'bank', 'tax'];
                        return 'data-ac-kpi-section="' + esc(sections[index] || 'periods') + '"';
                    },
                    valueHtml: function (k) { return esc(k.value); },
                    noteHtml: function (k) { return k.note ? '<span class="note gl-kpi-note">' + esc(k.note) + '</span>' : ''; },
                    emptyHtml: '<div class="fc-kpi-empty">No KPI data found.</div>',
                    afterRender: function () {
                        if (window.lucide && typeof window.lucide.createIcons === 'function') {
                            window.lucide.createIcons();
                        }
                    }
                });
                return;
            }
            box.innerHTML = (kpis || []).map(function (k) {
                return '<div class="ac-kpi"><small>' + esc(k.label) + '</small><strong>' + esc(k.value) + '</strong></div>';
            }).join('');
        }

        function renderPeriods(periods) {
            if (!periods || !periods.length) {
                root.querySelector('[data-ac-periods]').innerHTML = '<div class="ac-empty">No fiscal periods found.</div>';
                return;
            }
            root.querySelector('[data-ac-periods]').innerHTML = '<table class="ac-table"><thead><tr><th>Period</th><th>FY</th><th>Range</th><th>Status</th><th>Action</th></tr></thead><tbody>' +
                periods.map(function (p) {
                    var key = esc(p.period_key);
                    var status = esc(p.status || 'open');
                    var actions = status === 'open'
                        ? '<button class="ac-btn" type="button" data-ac-period-action="close" data-period="' + key + '">Close</button> <button class="ac-btn" type="button" data-ac-period-action="lock" data-period="' + key + '">Lock</button>'
                        : (status === 'closed'
                            ? '<button class="ac-btn" type="button" data-ac-period-action="lock" data-period="' + key + '">Lock</button> <button class="ac-btn" type="button" data-ac-period-action="reopen" data-period="' + key + '">Reopen</button>'
                            : '<button class="ac-btn" type="button" data-ac-period-action="reopen" data-period="' + key + '">Reopen</button>');
                    return '<tr><td>' + key + '</td><td>' + esc(p.fiscal_year) + '</td><td>' + esc(p.period_start) + ' → ' + esc(p.period_end) + '</td><td><span class="ac-badge ' + status + '">' + status + '</span></td><td>' + actions + '</td></tr>';
                }).join('') + '</tbody></table>';
        }

        function renderAudit(events) {
            if (!events || !events.length) {
                root.querySelector('[data-ac-audit]').innerHTML = '<div class="ac-empty">No audit events yet.</div>';
                return;
            }
            root.querySelector('[data-ac-audit]').innerHTML = '<table class="ac-table"><thead><tr><th>When</th><th>Entity</th><th>Action</th><th>User</th></tr></thead><tbody>' +
                events.map(function (e) {
                    return '<tr><td>' + esc(e.created_at) + '</td><td>' + esc(e.entity_type) + ' #' + esc(e.entity_id) + '</td><td>' + esc(e.action) + '</td><td>' + esc(e.user_id || '-') + '</td></tr>';
                }).join('') + '</tbody></table>';
        }

        function renderTax(tax) {
            tax = tax || {};
            root.querySelector('[data-ac-tax]').innerHTML = '' +
                '<div><strong>GSTIN:</strong> ' + esc(tax.gstin || 'Not configured') + '</div>' +
                '<div style="margin-top:6px;"><strong>Valid format:</strong> ' + (tax.gstin_valid ? 'Yes' : 'No') + '</div>' +
                '<div style="margin-top:6px;"><strong>Voucher tax lines:</strong> ' + esc(tax.voucher_tax_lines || 0) + '</div>' +
                '<div style="margin-top:6px;"><strong>Upcoming compliance:</strong> ' + esc(tax.upcoming_compliance_items || 0) + '</div>';
        }

        function renderBankImports(imports) {
            if (!imports || !imports.length) {
                root.querySelector('[data-ac-bank-imports]').innerHTML = '<div class="ac-empty">No bank imports yet.</div>';
                return;
            }
            root.querySelector('[data-ac-bank-imports]').innerHTML = '<table class="ac-table"><thead><tr><th>Import</th><th>Lines</th><th>Status</th><th>Match</th></tr></thead><tbody>' +
                imports.map(function (row) {
                    return '<tr><td>' + esc(row.import_code || row.id) + '</td><td>' + esc(row.line_count || 0) + '</td><td>' + esc(row.status || '-') + '</td><td><button class="ac-btn" type="button" data-ac-match="' + esc(row.id) + '">Auto-match</button></td></tr>';
                }).join('') + '</tbody></table>';
        }

        function loadData() {
            root.querySelector('[data-ac-periods]').innerHTML = '<div class="ac-empty">Loading periods...</div>';
            root.querySelector('[data-ac-tax]').innerHTML = '<div class="ac-empty">Loading tax summary...</div>';
            root.querySelector('[data-ac-audit]').innerHTML = '<div class="ac-empty">Loading audit events...</div>';
            root.querySelector('[data-ac-bank-imports]').innerHTML = '<div class="ac-empty">Loading bank imports...</div>';

            return fetchJson(urls.data).then(function (json) {
                var d = json.data || {};
                renderKpis(d.kpis || []);
                renderPeriods(d.periods || []);
                renderAudit(d.audit_events || []);
                renderTax(d.tax_summary || {});
                renderBankImports(d.bank_imports || []);
            }).catch(function (err) {
                showError(err.message);
            });
        }

        root.addEventListener('click', function (event) {
            var kpiBtn = event.target.closest('[data-ac-kpi-section]');
            if (kpiBtn) {
                var section = kpiBtn.getAttribute('data-ac-kpi-section') || 'periods';
                var target = root.querySelector('[data-ac-section="' + section + '"]');
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
                return;
            }
            var refresh = event.target.closest('[data-ac-action="refresh"]');
            if (refresh) { loadData(); return; }
            var periodBtn = event.target.closest('[data-ac-period-action]');
            if (periodBtn) {
                var action = periodBtn.getAttribute('data-ac-period-action');
                var period = periodBtn.getAttribute('data-period');
                fetchJson(urls.period + '/' + encodeURIComponent(action) + '/' + encodeURIComponent(period), { method: 'POST' })
                    .then(function () { loadData(); })
                    .catch(function (err) { alert(err.message); });
                return;
            }
            var matchBtn = event.target.closest('[data-ac-match]');
            if (matchBtn) {
                var importId = matchBtn.getAttribute('data-ac-match');
                fetchJson(urls.bankMatch + '/' + encodeURIComponent(importId) + '/match', { method: 'POST' })
                    .then(function (json) { alert((json.message || 'Matched') + ' (' + ((json.data && json.data.matched) || 0) + ' lines)'); loadData(); })
                    .catch(function (err) { alert(err.message); });
            }
        });

        root.querySelector('[data-ac-bank-form]').addEventListener('submit', function (event) {
            event.preventDefault();
            var form = event.target;
            var formData = new FormData(form);
            fetch(apiUrl(urls.bankImport, {}), {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: formData
            }).then(function (r) {
                return r.text().then(function (t) {
                    var json = null;
                    if (t && String(t).trim() !== '') {
                        try { json = JSON.parse(t); } catch (e) { throw new Error('Invalid JSON response from bank import.'); }
                    }
                    if (!json) { throw new Error('Empty response from bank import.'); }
                    if (!r.ok || !(json.success === true || json.status === true)) {
                        throw new Error(json.message || 'Import failed');
                    }
                    return json;
                });
            }).then(function (json) {
                alert(json.message || 'Imported');
                form.reset();
                loadData();
            }).catch(function (err) { alert(err.message); });
        });

        loadData();
    })();
    </script>
</section>
