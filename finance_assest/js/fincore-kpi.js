/**
 * FinCore KPI — compact horizontal KPI cards for finance module pages.
 */
(function (global) {
    'use strict';

    function esc(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function isTrendDown(kpi, note) {
        if (kpi && kpi.noteDown) { return true; }
        if (kpi && kpi.trend === 'down') { return true; }
        var text = String(note || '').trim();
        return /^-/.test(text) || /▼|down|decrease|decline|drop/i.test(text);
    }

    function formatNoteHtml(kpi, noteClass) {
        var note = kpi && (kpi.note != null ? kpi.note : kpi.delta);
        if (note === null || note === undefined || note === '') {
            return '';
        }
        var down = isTrendDown(kpi, note);
        var cls = (noteClass || 'note') + (down ? ' is-down' : '');
        var text = String(note).trim();
        var hasArrow = /^[▲▼]/.test(text);
        var arrow = hasArrow ? '' : (down ? '▼ ' : '▲ ');
        return '<span class="' + esc(cls) + '">' + esc(arrow + text) + '</span>';
    }

    function resolveColumns(detail) {
        var cols = detail && detail.columns;
        if (Array.isArray(cols)) {
            return { keys: cols.slice(), headers: cols.slice() };
        }
        if (cols && typeof cols === 'object') {
            var keys = Object.keys(cols);
            return { keys: keys, headers: keys.map(function (k) { return cols[k]; }) };
        }
        return { keys: [], headers: [] };
    }

    function cellValue(row, key) {
        if (!row || key === '') { return '-'; }
        if (row[key] !== undefined && row[key] !== null && row[key] !== '') {
            return row[key];
        }
        if (row.values && row.values[key] !== undefined && row.values[key] !== null && row.values[key] !== '') {
            return row.values[key];
        }
        if (row.raw && row.raw[key] !== undefined && row.raw[key] !== null && row.raw[key] !== '') {
            return row.raw[key];
        }
        return '-';
    }

    function buildDetailTable(detail, options) {
        options = options || {};
        if (!detail) { return ''; }
        if (detail.visible === false) { return ''; }
        if (!detail.title && !(detail.rows && detail.rows.length) && !detail.key) { return ''; }

        var parsed = resolveColumns(detail);
        var keys = parsed.keys;
        var headers = parsed.headers;
        var rows = detail.rows || [];
        var maxRows = options.maxRows == null ? 8 : options.maxRows;
        var slice = rows.slice(0, maxRows);

        if (!headers.length && slice.length) {
            var firstRow = slice[0];
            keys = Object.keys(firstRow);
            headers = keys;
        }

        var html = '<div class="fc-kpi-detail" data-fc-kpi-detail>';
        html += '<div class="fc-kpi-detail-head">';
        html += '<strong>' + esc(detail.title || 'Details') + '</strong>';
        if (rows.length) {
            html += '<span>' + esc(String(rows.length)) + ' record' + (rows.length === 1 ? '' : 's') + '</span>';
        }
        html += '</div>';
        html += '<div class="fc-kpi-detail-table"><table><thead><tr>';
        if (headers.length) {
            headers.forEach(function (h) { html += '<th>' + esc(h) + '</th>'; });
        } else {
            html += '<th>Details</th>';
        }
        html += '</tr></thead><tbody>';
        if (!slice.length) {
            html += '<tr><td colspan="' + Math.max(headers.length, 1) + '">No detail rows found.</td></tr>';
        } else {
            slice.forEach(function (row) {
                html += '<tr>';
                if (keys.length) {
                    keys.forEach(function (key) { html += '<td>' + esc(cellValue(row, key)) + '</td>'; });
                } else {
                    html += '<td>' + esc(JSON.stringify(row)) + '</td>';
                }
                html += '</tr>';
            });
        }
        html += '</tbody></table></div></div>';
        return html;
    }

    function buildCard(kpi, options) {
        options = options || {};
        var cardClass = options.cardClass || 'fc-kpi-card';
        var active = options.active ? ' is-active' : '';
        var expanded = options.expanded ? ' is-expanded' : '';
        var attrs = options.attrs || '';
        var color = 'purple';
        var icon = kpi.icon || 'bar-chart-3';
        var label = kpi.label || kpi.kpi_label || '';
        var value = options.valueHtml != null
            ? options.valueHtml
            : esc(kpi.value != null ? kpi.value : (kpi.formatted != null ? kpi.formatted : ''));
        var noteClass = typeof options.noteClass === 'function'
            ? options.noteClass(kpi)
            : (options.noteClass || 'note');
        var noteHtml = options.noteHtml != null
            ? options.noteHtml
            : formatNoteHtml(kpi, noteClass);
        var detailHtml = '';

        if (options.expanded) {
            detailHtml = options.detailHtml != null
                ? options.detailHtml
                : buildDetailTable(options.detail, options);
        }

        return '' +
            '<button type="button" class="' + esc(cardClass) + active + expanded + '" ' + attrs + '>' +
                '<span class="fc-kpi-icon ' + esc(color) + '"><i data-lucide="' + esc(icon) + '"></i></span>' +
                '<span class="fc-kpi-copy">' +
                    '<small>' + esc(label) + '</small>' +
                    '<strong>' + value + '</strong>' +
                    noteHtml +
                '</span>' +
                detailHtml +
            '</button>';
    }

    function renderRow(container, kpis, options) {
        if (!container) {
            return;
        }

        options = options || {};
        var limit = options.limit == null ? 6 : options.limit;
        var rows = limit > 0 ? (kpis || []).slice(0, limit) : (kpis || []);
        var detail = options.detail || null;

        if (!rows.length) {
            container.innerHTML = options.emptyHtml || '<div class="fc-kpi-empty">No KPI data found.</div>';
            return;
        }

        container.innerHTML = rows.map(function (kpi, index) {
            var isActive = typeof options.isActive === 'function' ? options.isActive(kpi, index) : !!options.active;
            var itemOptions = {
                cardClass: options.cardClass || 'fc-kpi-card',
                active: isActive,
                expanded: isActive && !!detail,
                detail: detail,
                maxRows: options.maxRows,
                attrs: typeof options.attrs === 'function' ? options.attrs(kpi, index) : (options.attrs || ''),
                valueHtml: typeof options.valueHtml === 'function' ? options.valueHtml(kpi, index) : options.valueHtml,
                noteClass: typeof options.noteClass === 'function' ? options.noteClass(kpi, index) : options.noteClass,
                noteHtml: typeof options.noteHtml === 'function' ? options.noteHtml(kpi, index) : options.noteHtml,
                detailHtml: typeof options.detailHtml === 'function' ? options.detailHtml(kpi, index, detail) : options.detailHtml
            };
            return buildCard(kpi, itemOptions);
        }).join('');

        if (typeof options.afterRender === 'function') {
            options.afterRender(container);
        }

        bindFluidType(container);

        container.querySelectorAll('[data-fc-kpi-detail]').forEach(function (node) {
            node.addEventListener('click', function (event) { event.stopPropagation(); });
            node.addEventListener('mousedown', function (event) { event.stopPropagation(); });
        });

        var expanded = container.querySelector('.fc-kpi-card.is-expanded, .ap-kpi.is-expanded, .ar-kpi.is-expanded, .pay-kpi.is-expanded, .gl-kpi.is-expanded, .bc-kpi.is-expanded, .inv-kpi.is-expanded, .as-kpi.is-expanded, .tx-kpi.is-expanded, .ac-kpi.is-expanded');
        if (expanded) {
            expanded.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }

    var KPI_CARD_SELECTOR = [
        '.dash-kpi-card', '.fc-kpi-card', '.gl-kpi', '.vc-kpi', '.ap-kpi', '.ar-kpi',
        '.bc-kpi', '.inv-kpi', '.as-kpi', '.tx-kpi', '.pay-kpi', '.ac-kpi',
        '.req-kpi', '.set-kpi', '.rp-kpi', '.exp-kpi', '.fin-report-kpi-card'
    ].join(',');

    function syncCardSize(card) {
        if (!card || !card.getBoundingClientRect) { return; }
        var width = Math.max(1, Math.round(card.getBoundingClientRect().width));
        card.style.setProperty('--kpi-cw', width + 'px');
    }

    function bindFluidType(root) {
        var scope = root && root.querySelectorAll ? root : document;
        var cards = [];
        if (root && root.matches && root.matches(KPI_CARD_SELECTOR)) {
            cards.push(root);
        }
        if (scope.querySelectorAll) {
            scope.querySelectorAll(KPI_CARD_SELECTOR).forEach(function (card) { cards.push(card); });
        }
        if (!window.__fcKpiResizeObserver && typeof window.ResizeObserver === 'function') {
            window.__fcKpiResizeObserver = new ResizeObserver(function (entries) {
                entries.forEach(function (entry) { syncCardSize(entry.target); });
            });
        }
        cards.forEach(function (card) {
            syncCardSize(card);
            if (card.__fcKpiFluidBound) { return; }
            card.__fcKpiFluidBound = true;
            if (window.__fcKpiResizeObserver) {
                window.__fcKpiResizeObserver.observe(card);
            }
        });
    }

    function watchPageForKpis() {
        bindFluidType(document);
        if (window.__fcKpiMutationBound || typeof MutationObserver !== 'function') { return; }
        var host = document.querySelector('#financeMainContent, [data-finance-page], main, body');
        if (!host) { return; }
        window.__fcKpiMutationBound = true;
        var timer = null;
        var observer = new MutationObserver(function () {
            if (timer) { window.clearTimeout(timer); }
            timer = window.setTimeout(function () { bindFluidType(document); }, 60);
        });
        observer.observe(host, { childList: true, subtree: true });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', watchPageForKpis);
    } else {
        watchPageForKpis();
    }

    global.FinCoreKpi = {
        esc: esc,
        build: buildCard,
        renderRow: renderRow,
        buildDetailTable: buildDetailTable,
        formatNoteHtml: formatNoteHtml,
        bindFluidType: bindFluidType
    };
}(window));
