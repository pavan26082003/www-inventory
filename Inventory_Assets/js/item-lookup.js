(function () {
    'use strict';

    var root = document.getElementById('inventoryItemLookup');
    if (!root || root.dataset.initialized === '1') {
        return;
    }
    root.dataset.initialized = '1';

    var state = {
        summary: {},
        dropdowns: {},
        rows: [],
        result: null,
        exactCode: '',
        search: '',
        branchId: '0',
        type: 'all',
        history: [],
        busy: false,
        searchTimer: null,
        toastTimer: null
    };

    function qs(selector, context) {
        return (context || root).querySelector(selector);
    }

    function qsa(selector, context) {
        return Array.prototype.slice.call((context || root).querySelectorAll(selector));
    }

    function icons() {
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    }

    function esc(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function nice(value) {
        return String(value || '')
            .replace(/_/g, ' ')
            .replace(/\b\w/g, function (letter) { return letter.toUpperCase(); });
    }

    function number(value) {
        var parsed = Number(value);
        return Number.isFinite(parsed) ? parsed : 0;
    }

    function formatNumber(value) {
        return number(value).toLocaleString(undefined, { maximumFractionDigits: 4 });
    }

    function formatMoney(value) {
        return number(value).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function queryUrl(url, params) {
        var query = new URLSearchParams();
        Object.keys(params || {}).forEach(function (key) {
            var value = params[key];
            if (value !== '' && value !== null && value !== undefined) {
                query.set(key, String(value));
            }
        });
        return query.toString() ? url + (url.indexOf('?') >= 0 ? '&' : '?') + query.toString() : url;
    }

    function request(params) {
        return fetch(queryUrl(root.dataset.lookupUrl, params), {
            method: 'GET',
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (response) {
            return response.json().catch(function () { return {}; }).then(function (json) {
                if (!response.ok || json.success === false) {
                    throw new Error(json.message || ('Lookup failed with status ' + response.status));
                }
                return json.data !== undefined ? json.data : json;
            });
        });
    }

    function setBusy(value) {
        state.busy = value;
        qsa('button, input, select').forEach(function (control) {
            if (value) {
                control.dataset.disabledBeforeBusy = control.disabled ? '1' : '0';
                control.disabled = true;
                return;
            }
            control.disabled = control.dataset.disabledBeforeBusy === '1';
            delete control.dataset.disabledBeforeBusy;
        });
    }

    function showAlert(message) {
        var alert = qs('[data-alert]');
        if (!alert) return;
        alert.textContent = message || '';
        alert.className = 'ilu-alert' + (message ? ' is-error' : '');
        alert.hidden = !message;
    }

    function toast(message, type) {
        var element = qs('[data-toast]');
        if (!element) return;
        window.clearTimeout(state.toastTimer);
        element.textContent = message || '';
        element.className = 'ilu-toast is-visible' + (type ? ' is-' + type : '');
        state.toastTimer = window.setTimeout(function () {
            element.className = 'ilu-toast';
        }, 3200);
    }

    function statusTone(value) {
        value = String(value || '').toLowerCase();
        if (['active', 'available', 'completed', 'received', 'found'].indexOf(value) >= 0) return 'success';
        if (['pending', 'reserved', 'warning', 'blocked', 'quarantine', 'expired'].indexOf(value) >= 0) return 'warning';
        if (['inactive', 'failed', 'rejected', 'not_found', 'archived'].indexOf(value) >= 0) return 'error';
        return 'info';
    }

    function chip(value, label) {
        return '<span class="ilu-chip is-' + statusTone(value) + '">' + esc(label || nice(value)) + '</span>';
    }

    function empty(title, message, icon) {
        return '<div class="ilu-empty"><i data-lucide="' + esc(icon || 'search') + '"></i><strong>' + esc(title) + '</strong><span>' + esc(message || '') + '</span></div>';
    }

    function renderKpis() {
        var host = qs('[data-kpis]');
        if (!host) return;
        var summary = state.summary || {};
        var cards = [
            ['Searchable records', summary.total_searchable || 0, summary.scope_label || 'Current brand'],
            ['Items / SKUs', summary.item_count || 0, 'Manual or exact lookup'],
            ['Barcodes', summary.barcode_count || 0, 'Exact scan identifiers'],
            ['RFID tags', summary.rfid_count || 0, 'Exact EPC/tag values'],
            ['Serials + batches', number(summary.serial_count) + number(summary.batch_count), (summary.serial_count || 0) + ' serials · ' + (summary.batch_count || 0) + ' batches']
        ];
        host.innerHTML = cards.map(function (card) {
            return '<article class="ilu-kpi"><span>' + esc(card[0]) + '</span><strong>' + esc(card[1]) + '</strong><small>' + esc(card[2]) + '</small></article>';
        }).join('');
    }

    function fillBranches() {
        var select = qs('[data-branch-filter]');
        if (!select) return;
        var selected = state.branchId;
        var branches = state.dropdowns && Array.isArray(state.dropdowns.branches) ? state.dropdowns.branches : [];
        select.innerHTML = '<option value="0">All accessible branches</option>' + branches.map(function (branch) {
            return '<option value="' + esc(branch.id) + '">' + esc(branch.branch_name || ('Branch #' + branch.id)) + '</option>';
        }).join('');
        select.value = selected;
        if (select.value !== selected) {
            select.value = '0';
            state.branchId = '0';
        }
    }

    function renderMatches() {
        var host = qs('[data-match-list]');
        var count = qs('[data-match-count]');
        if (count) count.textContent = String(state.rows.length);
        if (!host) return;
        if (!state.rows.length) {
            host.innerHTML = empty(
                state.search ? 'No matching records' : 'Start typing to search',
                state.search ? 'Try another SKU, item name, serial, batch, barcode, or RFID value.' : 'Recent records will appear here when no search text is entered.',
                'package-search'
            );
            icons();
            return;
        }
        host.innerHTML = state.rows.map(function (row) {
            return '<button class="ilu-match-row" type="button" data-code="' + esc(row.code) + '">' +
                '<span class="ilu-row-copy"><strong>' + esc(row.title || row.code) + '</strong><span>' + esc(row.code) + '</span><small>' + esc(row.subtitle || nice(row.source)) + '</small></span>' +
                chip(row.status || 'active', row.source || row.tag_type || 'record') +
                '</button>';
        }).join('');
        icons();
    }

    function detail(label, value) {
        return '<div class="ilu-detail"><span>' + esc(label) + '</span><strong title="' + esc(value || '-') + '">' + esc(value || '-') + '</strong></div>';
    }

    function renderResult() {
        var host = qs('[data-result-body]');
        var status = qs('[data-result-state]');
        if (!host || !status) return;
        var row = state.result;
        if (!row) {
            status.textContent = 'Awaiting lookup';
            status.className = 'ilu-status is-info';
            host.innerHTML = empty('No value resolved yet', 'Scan an identifier or enter an exact SKU, item code, serial, or batch number.', 'scan-search');
            icons();
            return;
        }
        if (!row.found) {
            status.textContent = 'Not found';
            status.className = 'ilu-status is-error';
            host.innerHTML = empty('No exact match', row.display_subtitle || 'No matching identifier or inventory record was found.', 'circle-x');
            icons();
            return;
        }

        var stock = row.stock || {};
        status.textContent = row.status_label || nice(row.status || 'found');
        status.className = 'ilu-status is-' + statusTone(row.status || 'found');
        var details = [
            detail('Match type', nice(row.match_type)),
            detail('Item', row.item_name || row.display_title),
            detail('Item code / SKU', [row.item_code, row.sku].filter(Boolean).join(' · ')),
            detail('Batch', row.batch_no),
            detail('Serial', row.serial_no),
            detail('Warehouse', [row.warehouse_code, row.warehouse_name].filter(Boolean).join(' · ')),
            detail('Location', [row.location_code, row.location_name].filter(Boolean).join(' · ')),
            detail('On hand', formatNumber(stock.quantity_on_hand)),
            detail('Available', formatNumber(stock.available_quantity)),
            detail('Reserved', formatNumber(stock.reserved_quantity)),
            detail('Inventory value', formatMoney(stock.total_value)),
            detail('Branch scope', stock.branch_scope || '-'),
            detail('Expiry date', row.expiry_date),
            detail('Warranty end', row.warranty_end_date)
        ].join('');

        var movements = Array.isArray(row.movement) ? row.movement : [];
        var movementHtml = movements.length ? movements.map(function (movement) {
            var quantityIn = number(movement.quantity_in);
            var quantityOut = number(movement.quantity_out);
            var quantity = quantityIn > 0 ? '+' + formatNumber(quantityIn) : '-' + formatNumber(quantityOut);
            var context = [movement.warehouse_name, movement.location_name, movement.remarks].filter(Boolean).join(' · ');
            return '<div class="ilu-movement-row"><strong>' + esc(nice(movement.movement_type || 'movement')) + '</strong><span>' + esc(context || '-') + '</span><em>' + esc(quantity) + '</em></div>';
        }).join('') : empty('No movement found', 'No ledger movement is linked to this resolved value.', 'history');

        host.innerHTML = '<div class="ilu-resolved-head"><div><h3>' + esc(row.display_title || row.item_name || row.code) + '</h3><p>' + esc(row.display_subtitle || 'Inventory traceability record') + '</p></div>' + chip(row.status || 'active', row.status_label || nice(row.status)) + '</div>' +
            '<div class="ilu-code-row"><code>' + esc(row.code || '') + '</code>' + chip(row.match_type || 'record') + '</div>' +
            '<div class="ilu-detail-grid">' + details + '</div>' +
            '<div><h3 class="ilu-section-title">Recent movement</h3><div class="ilu-movement">' + movementHtml + '</div></div>';
        icons();
    }

    function loadHistory() {
        try {
            var parsed = JSON.parse(sessionStorage.getItem('inventory_item_lookup_history') || '[]');
            state.history = Array.isArray(parsed) ? parsed : [];
        } catch (error) {
            state.history = [];
        }
        renderHistory();
    }

    function addHistory(code, result) {
        if (!code) return;
        state.history = state.history.filter(function (entry) { return entry.code !== code; });
        state.history.unshift({
            code: code,
            type: result && result.match_type ? result.match_type : 'unknown',
            found: result && result.found ? 1 : 0,
            time: new Date().toLocaleTimeString()
        });
        state.history = state.history.slice(0, 12);
        sessionStorage.setItem('inventory_item_lookup_history', JSON.stringify(state.history));
        renderHistory();
    }

    function renderHistory() {
        var host = qs('[data-history-list]');
        if (!host) return;
        if (!state.history.length) {
            host.innerHTML = empty('No lookups yet', 'Exact lookups from this session will appear here.', 'history');
            icons();
            return;
        }
        host.innerHTML = state.history.map(function (entry) {
            return '<button class="ilu-match-row" type="button" data-code="' + esc(entry.code) + '">' +
                '<span class="ilu-row-copy"><strong>' + esc(entry.code) + '</strong><small>' + esc(nice(entry.type) + ' · ' + (entry.found ? 'Found' : 'Not found')) + '</small></span>' +
                '<span class="ilu-row-time">' + esc(entry.time) + '</span>' +
                '</button>';
        }).join('');
    }

    function load(options) {
        options = options || {};
        var params = {
            stock_branch_id: state.branchId,
            type: state.type
        };
        if (state.exactCode) {
            params.code = state.exactCode;
        } else if (state.search) {
            params.search = state.search;
        }
        showAlert('');
        return request(params).then(function (data) {
            state.summary = data.summary || {};
            state.dropdowns = data.dropdowns || {};
            state.rows = Array.isArray(data.rows) ? data.rows : [];
            state.result = data.result || null;
            renderKpis();
            fillBranches();
            renderMatches();
            renderResult();
            if (options.addHistory && state.exactCode) {
                addHistory(state.exactCode, state.result);
                if (state.result && state.result.found === false) {
                    toast('No exact match was found in the selected brand and branch scope.', 'error');
                }
            }
            icons();
            return data;
        }).catch(function (error) {
            showAlert(error.message);
            toast(error.message, 'error');
            throw error;
        });
    }

    function exactLookup(code) {
        var input = qs('[data-lookup-input]');
        var value = String(code !== undefined ? code : (input ? input.value : '')).trim();
        if (!value) {
            toast('Scan or enter an exact value first.', 'error');
            if (input) input.focus();
            return;
        }
        state.exactCode = value;
        state.search = '';
        if (input) input.value = value;
        setBusy(true);
        load({ addHistory: true }).finally(function () {
            setBusy(false);
            if (input) input.focus();
        });
    }

    function clearLookup() {
        var input = qs('[data-lookup-input]');
        state.exactCode = '';
        state.search = '';
        state.result = null;
        if (input) {
            input.value = '';
            input.focus();
        }
        renderResult();
        load();
    }

    function exportMatches() {
        if (!state.rows.length) {
            toast('There are no matching records to export.', 'error');
            return;
        }
        var lines = [['Code', 'Type', 'Title', 'Details', 'Status']];
        state.rows.forEach(function (row) {
            lines.push([row.code, row.source || row.tag_type, row.title, row.subtitle, row.status]);
        });
        var csv = lines.map(function (line) {
            return line.map(function (cell) {
                return '"' + String(cell === null || cell === undefined ? '' : cell).replace(/"/g, '""') + '"';
            }).join(',');
        }).join('\n');
        var url = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
        var anchor = document.createElement('a');
        anchor.href = url;
        anchor.download = 'inventory-item-lookup-matches.csv';
        document.body.appendChild(anchor);
        anchor.click();
        anchor.remove();
        window.setTimeout(function () { URL.revokeObjectURL(url); }, 0);
    }

    root.addEventListener('click', function (event) {
        var button = event.target.closest('button');
        if (!button || !root.contains(button)) return;
        if (button.dataset.code) {
            exactLookup(button.dataset.code);
            return;
        }
        if (button.dataset.action === 'focus') {
            var input = qs('[data-lookup-input]');
            if (input) input.focus();
            return;
        }
        if (button.dataset.action === 'refresh') {
            setBusy(true);
            load().then(function () { toast('Item Lookup refreshed.', 'success'); }).finally(function () { setBusy(false); });
            return;
        }
        if (button.dataset.action === 'export') {
            exportMatches();
            return;
        }
        if (button.dataset.action === 'lookup') {
            exactLookup();
            return;
        }
        if (button.dataset.action === 'clear') {
            clearLookup();
            return;
        }
        if (button.dataset.action === 'clear-history') {
            state.history = [];
            sessionStorage.removeItem('inventory_item_lookup_history');
            renderHistory();
        }
    });

    var input = qs('[data-lookup-input]');
    if (input) {
        input.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                exactLookup();
            }
        });
        input.addEventListener('input', function () {
            state.exactCode = '';
            state.search = input.value.trim();
            window.clearTimeout(state.searchTimer);
            state.searchTimer = window.setTimeout(function () {
                load();
            }, 280);
        });
    }

    var branch = qs('[data-branch-filter]');
    if (branch) branch.addEventListener('change', function () {
        state.branchId = branch.value || '0';
        load();
    });
    var type = qs('[data-type-filter]');
    if (type) type.addEventListener('change', function () {
        state.type = type.value || 'all';
        load();
    });

    loadHistory();
    load().then(function () {
        if (input) input.focus();
    });
}());
