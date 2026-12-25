<?php
$dataUrl = site_url('finance/accounting-controls/data');
$periodUrl = site_url('finance/accounting-controls/period');
$fyListUrl = site_url('finance/accounting-controls/financial-years');
$fyCreateUrl = site_url('finance/accounting-controls/financial-years/create');
$fyStatusUrl = site_url('finance/accounting-controls/financial-years/status');
$fyActivateUrl = site_url('finance/accounting-controls/financial-years/activate');
$bankImportUrl = site_url('finance/accounting-controls/bank-import');
$bankMatchUrl = site_url('finance/accounting-controls/bank-import');
$financeAuthQuery = isset($finance_auth_query) ? (string) $finance_auth_query : '';
?>
<section class="finance-page fincore-ac-page" data-ac-page data-finance-auth-query="<?= esc($financeAuthQuery) ?>">
    <style>
        .fincore-ac-page { display: grid; gap: 12px; color: var(--erp-text, #0f172a); }
        .ac-card { background: var(--erp-surface, #fff); border: 1px solid var(--erp-line, #e2e8f0); border-radius: 16px; padding: 14px; box-shadow: var(--erp-shadow-sm, 0 8px 24px rgba(15,23,42,.06)); }
        .ac-kpi-row { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 10px; }
        .ac-kpi { padding: 0; border: 0; background: transparent; box-shadow: none; }
        .ac-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 10px; }
        .ac-head strong { font-size: 16px; }
        .ac-table { width: 100%; border-collapse: collapse; font-size: 12px; }
        .ac-table th, .ac-table td { padding: 8px 10px; border-bottom: 1px solid #e2e8f0; text-align: left; vertical-align: middle; }
        .ac-badge { display: inline-flex; padding: 2px 8px; border-radius: 999px; font-size: 10px; font-weight: 650; text-transform: capitalize; }
        .ac-badge.open, .ac-badge.green { background: #dcfce7; color: #166534; }
        .ac-badge.closed, .ac-badge.orange { background: #fef3c7; color: #92400e; }
        .ac-badge.locked, .ac-badge.red { background: #fee2e2; color: #991b1b; }
        .ac-btn { border: 1px solid #cbd5e1; background: #fff; border-radius: 10px; padding: 6px 10px; font-size: 11px; font-weight: 650; cursor: pointer; }
        .ac-btn.primary { background: #0f766e; border-color: #0f766e; color: #fff; }
        .ac-grid-2 { display: grid; grid-template-columns: 1.2fr .8fr; gap: 12px; }
        .ac-textarea { width: 100%; min-height: 120px; border: 1px solid #cbd5e1; border-radius: 12px; padding: 10px; font: inherit; }
        .ac-empty { padding: 20px; text-align: center; color: #64748b; font-size: 12px; }
        .ac-muted { font-size: 11px; color: #64748b; margin-top: 4px; }
        .ac-fy-form { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)) auto; gap: 10px; align-items: end; margin: 10px 0 12px; }
        .ac-fy-form label { display: block; font-size: 11px; color: #64748b; margin-bottom: 4px; }
        .ac-fy-form input { width: 100%; border: 1px solid #cbd5e1; border-radius: 10px; padding: 8px 10px; font: inherit; }
        .ac-fy-summary { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 8px; }
        .ac-chip { display: inline-flex; gap: 6px; align-items: center; padding: 4px 10px; border-radius: 999px; background: #f1f5f9; font-size: 11px; font-weight: 650; }
        .ac-chip span { color: #64748b; font-weight: 500; }
        .ac-actions { display: inline-flex; flex-wrap: wrap; gap: 6px; }
        @media (max-width: 960px) { .ac-kpi-row, .ac-grid-2, .ac-fy-form { grid-template-columns: 1fr; } }
    </style>

    <article class="ac-card">
        <div class="ac-head">
            <div>
                <strong>Enterprise Accounting Controls</strong>
                <div class="ac-muted">Financial years, fiscal period locking, immutable audit trail, bank statement import and tax compliance.</div>
            </div>
            <button class="ac-btn" type="button" data-ac-action="refresh">Refresh</button>
        </div>
        <div class="ac-kpi-row" data-ac-kpis></div>
    </article>

    <article class="ac-card" data-ac-section="years">
        <div class="ac-head">
            <div>
                <strong>Financial Years</strong>
                <div class="ac-muted">Same register previously under Company Setup — create years, mark one active, open/close year status. Period-level locks stay below.</div>
            </div>
            <button class="ac-btn" type="button" data-ac-fy-action="reload">Reload Years</button>
        </div>
        <div class="ac-fy-summary" data-ac-fy-summary></div>
        <form class="ac-fy-form" data-ac-fy-form>
            <div>
                <label for="acFyLabel">Fiscal Year Label</label>
                <input id="acFyLabel" name="fiscal_year" placeholder="2026-2027" required>
            </div>
            <div>
                <label for="acFyStart">Start Date</label>
                <input id="acFyStart" type="date" name="start_date" required>
            </div>
            <div>
                <label for="acFyEnd">End Date</label>
                <input id="acFyEnd" type="date" name="end_date" required>
            </div>
            <button class="ac-btn primary" type="submit">Create Year</button>
        </form>
        <div data-ac-fy-table><div class="ac-empty">Loading financial years...</div></div>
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

    <article class="ac-card" data-ac-section="integration">
        <div class="ac-head">
            <div>
                <strong>Integration Center</strong>
                <div class="ac-muted">API/MIR failures and Inventory item references synced into Finance (identity / HSN / UOM). Vouchers post to default ledgers — item→ledger mapping is not used. When API-only is on, cross-module DB access is blocked.</div>
            </div>
            <span class="ac-chip" data-ac-api-only-flag><span>API-only</span> …</span>
        </div>
        <div class="ac-grid-2">
            <div>
                <div class="ac-head" style="margin-bottom:6px;"><strong style="font-size:13px;">Failures / Retry Pending</strong></div>
                <div data-ac-integ-failures><div class="ac-empty">Loading…</div></div>
            </div>
            <div>
                <div class="ac-head" style="margin-bottom:6px;"><strong style="font-size:13px;">Synced Item References</strong></div>
                <div data-ac-integ-mappings><div class="ac-empty">Loading…</div></div>
            </div>
        </div>
    </article>

    <script>
    (function () {
        var root = document.querySelector('[data-ac-page]');
        if (!root || root.dataset.acReady === '1') return;
        root.dataset.acReady = '1';

        var urls = {
            data: <?= json_encode($dataUrl) ?>,
            period: <?= json_encode($periodUrl) ?>,
            fyList: <?= json_encode($fyListUrl) ?>,
            fyCreate: <?= json_encode($fyCreateUrl) ?>,
            fyStatus: <?= json_encode($fyStatusUrl) ?>,
            fyActivate: <?= json_encode($fyActivateUrl) ?>,
            bankImport: <?= json_encode($bankImportUrl) ?>,
            bankMatch: <?= json_encode($bankMatchUrl) ?>
        };
        var fyState = { rows: [], active_fiscal_year: '', active: null };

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
            if (options.body && typeof options.body === 'string' && !options.headers['Content-Type']) {
                options.headers['Content-Type'] = 'application/json';
            }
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
            ['[data-ac-fy-table]', '[data-ac-periods]', '[data-ac-tax]', '[data-ac-audit]', '[data-ac-bank-imports]'].forEach(function (selector) {
                var node = root.querySelector(selector);
                if (node) {
                    node.innerHTML = '<div class="ac-empty">' + esc(message) + '</div>';
                }
            });
        }

        function toast(message, type) {
            if (window.FinERP && typeof window.FinERP.showToast === 'function') {
                window.FinERP.showToast(message, type || 'info');
                return;
            }
            var host = document.getElementById('financeSoftToastHost');
            if (!host) {
                host = document.createElement('div');
                host.id = 'financeSoftToastHost';
                host.className = 'finance-toast-host';
                document.body.appendChild(host);
            }
            var el = document.createElement('div');
            el.className = 'finance-toast' + (type === 'error' || type === 'danger' ? ' finance-toast-danger' : (type === 'success' ? ' finance-toast-success' : ''));
            el.textContent = String(message || '');
            host.appendChild(el);
            setTimeout(function () {
                el.classList.add('is-hiding');
                setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 220);
            }, 2800);
        }

        function renderKpis(kpis) {
            var box = root.querySelector('[data-ac-kpis]');
            if (window.FinCoreKpi && box) {
                FinCoreKpi.renderRow(box, kpis || [], {
                    cardClass: 'ac-kpi fc-kpi-card',
                    limit: 6,
                    noteClass: 'note gl-kpi-note',
                    attrs: function (k, index) {
                        var sections = ['years', 'periods', 'periods', 'periods', 'audit', 'tax'];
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

        function renderFySummary() {
            var target = root.querySelector('[data-ac-fy-summary]');
            if (!target) return;
            var rows = fyState.rows || [];
            var active = fyState.active_fiscal_year || (fyState.active && fyState.active.fiscal_year) || '—';
            var openCount = 0;
            var closedCount = 0;
            rows.forEach(function (row) {
                var status = String(row.status || 'open').toLowerCase();
                if (status === 'open') openCount += 1;
                else closedCount += 1;
            });
            target.innerHTML =
                '<span class="ac-chip"><span>Years</span><strong>' + rows.length + '</strong></span>' +
                '<span class="ac-chip"><span>Active</span><strong>' + esc(active) + '</strong></span>' +
                '<span class="ac-chip"><span>Open</span><strong>' + openCount + '</strong></span>' +
                '<span class="ac-chip"><span>Closed</span><strong>' + closedCount + '</strong></span>';
        }

        function renderFinancialYears(payload) {
            if (payload) {
                fyState = payload;
                fyState.rows = fyState.rows || [];
            }
            renderFySummary();
            var target = root.querySelector('[data-ac-fy-table]');
            if (!target) return;
            var rows = fyState.rows || [];
            if (!rows.length) {
                target.innerHTML = '<div class="ac-empty">No financial years found. Create one above.</div>';
                return;
            }
            target.innerHTML = '<table class="ac-table"><thead><tr><th>Fiscal Year</th><th>Start</th><th>End</th><th>Status</th><th>Periods</th><th>Action</th></tr></thead><tbody>' +
                rows.map(function (row) {
                    var fy = String(row.fiscal_year || '');
                    var status = String(row.status || 'open').toLowerCase();
                    var isActive = !!row.is_active;
                    var periods = (row.open_count || 0) + ' open / ' + (row.closed_count || 0) + ' closed / ' + (row.locked_count || 0) + ' locked';
                    var actions = '<span class="ac-actions">';
                    if (!isActive) {
                        actions += '<button class="ac-btn" type="button" data-ac-fy-action="activate" data-fy="' + esc(fy) + '">Mark Active</button>';
                    }
                    if (status === 'open') {
                        actions += '<button class="ac-btn" type="button" data-ac-fy-action="status" data-fy="' + esc(fy) + '" data-status="closed">Close Year</button>';
                    } else {
                        actions += '<button class="ac-btn" type="button" data-ac-fy-action="status" data-fy="' + esc(fy) + '" data-status="open">Open Year</button>';
                    }
                    actions += '</span>';
                    return '<tr>' +
                        '<td><strong>' + esc(fy) + '</strong>' + (isActive ? ' <span class="ac-badge open">Active</span>' : '') + '</td>' +
                        '<td>' + esc(row.start_date || '-') + '</td>' +
                        '<td>' + esc(row.end_date || '-') + '</td>' +
                        '<td><span class="ac-badge ' + esc(status) + '">' + esc(status) + '</span></td>' +
                        '<td>' + esc(periods) + '</td>' +
                        '<td>' + actions + '</td>' +
                        '</tr>';
                }).join('') + '</tbody></table>';
        }

        function loadFinancialYears() {
            return fetchJson(urls.fyList).then(function (json) {
                renderFinancialYears(json.data || {});
            });
        }

        function renderPeriods(periods) {
            if (!periods || !periods.length) {
                root.querySelector('[data-ac-periods]').innerHTML = '<div class="ac-empty">No fiscal periods found. Create a financial year first.</div>';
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

        function renderIntegrationCenter(ic) {
            ic = ic || {};
            var flag = root.querySelector('[data-ac-api-only-flag]');
            if (flag) {
                flag.innerHTML = '<span>API-only</span> ' + (ic.api_only ? 'ON' : 'OFF');
            }
            var failures = ic.failures || [];
            var mappings = ic.item_references || ic.mapping_required || [];
            var failBox = root.querySelector('[data-ac-integ-failures]');
            var mapBox = root.querySelector('[data-ac-integ-mappings]');
            if (failBox) {
                if (!failures.length) {
                    failBox.innerHTML = '<div class="ac-empty">No integration failures.</div>';
                } else {
                    failBox.innerHTML = '<table class="ac-table"><thead><tr><th>Key</th><th>Source</th><th>Status</th><th>Error</th></tr></thead><tbody>' +
                        failures.map(function (row) {
                            return '<tr><td>' + esc(row.request_key || '-') + '</td><td>' + esc(row.source_module || '-') + '</td><td><span class="ac-badge red">' + esc(row.failure_status || 'failed') + '</span></td><td>' + esc((row.error_message || '').substring(0, 120)) + '</td></tr>';
                        }).join('') + '</tbody></table>';
                }
            }
            if (mapBox) {
                if (!mappings.length) {
                    mapBox.innerHTML = '<div class="ac-empty">No Inventory item references synced yet.</div>';
                } else {
                    mapBox.innerHTML = '<table class="ac-table"><thead><tr><th>Code</th><th>Name</th><th>HSN</th><th>Status</th></tr></thead><tbody>' +
                        mappings.map(function (row) {
                            var st = row.mapping_status || 'synced';
                            if (st === 'mapping_required') st = 'synced';
                            return '<tr><td>' + esc(row.item_code || '-') + '</td><td>' + esc(row.item_name || '-') + '</td><td>' + esc(row.hsn_sac_code || '-') + '</td><td><span class="ac-badge">' + esc(st) + '</span></td></tr>';
                        }).join('') + '</tbody></table>';
                }
            }
        }

        function loadData() {
            root.querySelector('[data-ac-fy-table]').innerHTML = '<div class="ac-empty">Loading financial years...</div>';
            root.querySelector('[data-ac-periods]').innerHTML = '<div class="ac-empty">Loading periods...</div>';
            root.querySelector('[data-ac-tax]').innerHTML = '<div class="ac-empty">Loading tax summary...</div>';
            root.querySelector('[data-ac-audit]').innerHTML = '<div class="ac-empty">Loading audit events...</div>';
            root.querySelector('[data-ac-bank-imports]').innerHTML = '<div class="ac-empty">Loading bank imports...</div>';
            var failEl = root.querySelector('[data-ac-integ-failures]');
            var mapEl = root.querySelector('[data-ac-integ-mappings]');
            if (failEl) failEl.innerHTML = '<div class="ac-empty">Loading…</div>';
            if (mapEl) mapEl.innerHTML = '<div class="ac-empty">Loading…</div>';

            return fetchJson(urls.data).then(function (json) {
                var d = json.data || {};
                renderKpis(d.kpis || []);
                renderFinancialYears(d.financial_years || {});
                renderPeriods(d.periods || []);
                renderAudit(d.audit_events || []);
                renderTax(d.tax_summary || {});
                renderBankImports(d.bank_imports || []);
                renderIntegrationCenter(d.integration_center || {});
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

            var fyBtn = event.target.closest('[data-ac-fy-action]');
            if (fyBtn) {
                var fyAction = fyBtn.getAttribute('data-ac-fy-action');
                var fyValue = fyBtn.getAttribute('data-fy') || '';
                var fyStatus = fyBtn.getAttribute('data-status') || '';
                if (fyAction === 'reload') {
                    loadFinancialYears().catch(function (err) { toast(err.message || 'Unable to reload financial years.', 'error'); });
                    return;
                }
                if (fyAction === 'activate') {
                    fetchJson(urls.fyActivate, { method: 'POST', body: JSON.stringify({ fiscal_year: fyValue }) })
                        .then(function () { toast('Financial year activated.', 'success'); return loadData(); })
                        .catch(function (err) { toast(err.message || 'Unable to activate financial year.', 'error'); });
                    return;
                }
                if (fyAction === 'status') {
                    fetchJson(urls.fyStatus, { method: 'POST', body: JSON.stringify({ fiscal_year: fyValue, status: fyStatus }) })
                        .then(function () { toast('Financial year status updated.', 'success'); return loadData(); })
                        .catch(function (err) { toast(err.message || 'Unable to update financial year.', 'error'); });
                    return;
                }
            }

            var periodBtn = event.target.closest('[data-ac-period-action]');
            if (periodBtn) {
                var action = periodBtn.getAttribute('data-ac-period-action');
                var period = periodBtn.getAttribute('data-period');
                fetchJson(urls.period + '/' + encodeURIComponent(action) + '/' + encodeURIComponent(period), { method: 'POST' })
                    .then(function () { toast('Period updated successfully.', 'success'); loadData(); })
                    .catch(function (err) { toast(err.message || 'Unable to update period.', 'error'); });
                return;
            }
            var matchBtn = event.target.closest('[data-ac-match]');
            if (matchBtn) {
                var importId = matchBtn.getAttribute('data-ac-match');
                fetchJson(urls.bankMatch + '/' + encodeURIComponent(importId) + '/match', { method: 'POST' })
                    .then(function (json) { toast((json.message || 'Matched') + ' (' + ((json.data && json.data.matched) || 0) + ' lines)', 'success'); loadData(); })
                    .catch(function (err) { toast(err.message || 'Bank match failed.', 'error'); });
            }
        });

        var fyForm = root.querySelector('[data-ac-fy-form]');
        if (fyForm) {
            fyForm.addEventListener('submit', function (event) {
                event.preventDefault();
                var fd = new FormData(fyForm);
                fetchJson(urls.fyCreate, {
                    method: 'POST',
                    body: JSON.stringify({
                        fiscal_year: String(fd.get('fiscal_year') || '').trim(),
                        start_date: String(fd.get('start_date') || '').trim(),
                        end_date: String(fd.get('end_date') || '').trim()
                    })
                }).then(function () {
                    fyForm.reset();
                    toast('Financial year created.', 'success');
                    return loadData();
                }).catch(function (err) { toast(err.message || 'Unable to create financial year.', 'error'); });
            });
        }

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
                toast(json.message || 'Bank statement imported successfully.', 'success');
                form.reset();
                loadData();
            }).catch(function (err) { toast(err.message || 'Bank import failed.', 'error'); });
        });

        loadData();
    })();
    </script>
</section>
