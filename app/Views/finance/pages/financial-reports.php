<?php
$endpoints = isset($endpoints) && is_array($endpoints) ? $endpoints : array();
$dataEndpoint = isset($endpoints['data']) ? $endpoints['data'] : site_url('finance/financial-reports/data');
$kpiEndpoint = isset($endpoints['kpi']) ? $endpoints['kpi'] : site_url('finance/financial-reports/kpi');
$rowEndpoint = isset($endpoints['row']) ? $endpoints['row'] : site_url('finance/financial-reports/row');
?>

<section class="finance-page fin-reports-page" id="finReportsPage"
    data-data-url="<?= esc($dataEndpoint); ?>"
    data-kpi-url="<?= esc($kpiEndpoint); ?>"
    data-row-url="<?= esc($rowEndpoint); ?>"
    data-fixed-version="2026-06-09-financial-reports-module-style">

    <style>
        .fin-reports-page,
        .fin-reports-page * { box-sizing: border-box; }

        .fin-reports-page {
            --fr-bg: var(--finance-page-bg, var(--erp-bg, #f4f3fb));
            --fr-card: var(--finance-card-bg, var(--erp-card-bg, #ffffff));
            --fr-card-2: var(--finance-card-bg, #ffffff);
            --fr-border: var(--finance-border, rgba(17, 24, 39, .09));
            --fr-text: var(--finance-text, #111827);
            --fr-muted: var(--finance-muted, #667085);
            --fr-soft: var(--finance-soft-bg, rgba(124, 58, 237, .075));
            --fr-primary: var(--finance-primary, #7c3aed);
            --fr-primary-2: var(--finance-primary-dark, #2563eb);
            --fr-primary-soft: var(--finance-primary-soft, rgba(124, 58, 237, .12));
            --fr-success: var(--finance-success, #16a34a);
            --fr-warning: var(--finance-warning, #f59e0b);
            --fr-danger: var(--finance-danger, #dc2626);
            --fr-info: var(--finance-info, #2563eb);
            --fr-shadow: 0 14px 34px rgba(15, 23, 42, .065);
            width: 100%;
            min-height: 100%;
            display: flex;
            flex-direction: column;
            gap: 12px;
            padding: 2px 2px 22px;
            color: var(--fr-text);
            overflow-x: hidden;
        }

        .fin-reports-page .dash-kpi-card span.note.dash-up { color: var(--fr-success) !important; }
        .fin-reports-page .dash-kpi-card span.note.dash-down { color: var(--fr-danger) !important; }
        .fin-reports-page .dash-kpi-card span.note.dash-neutral { color: var(--fr-muted) !important; }
        .fin-reports-page .dash-kpi-card strong.is-loss { color: var(--fr-danger); }

        .fin-reports-hero {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            border: 1px solid var(--fr-border);
            border-radius: 18px;
            background: var(--fr-card);
            box-shadow: var(--fr-shadow);
            padding: 18px 20px;
        }

        .fin-reports-title h1 {
            margin: 0 0 6px;
            font-size: clamp(22px, 2vw, 28px);
            font-weight: 950;
            letter-spacing: -.03em;
            line-height: 1.05;
        }

        .fin-reports-title p {
            margin: 0;
            color: var(--fr-muted);
            font-size: 12px;
            line-height: 1.45;
            max-width: 720px;
        }

        .fin-reports-hero-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .fr-top-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
            min-height: 34px;
        }

        .fr-btn {
            min-height: 32px;
            border: 1px solid var(--fr-border);
            background: var(--fr-card);
            color: var(--fr-text);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            border-radius: 10px;
            padding: 7px 11px;
            font-size: 12px;
            font-weight: 850;
            cursor: pointer;
            box-shadow: 0 6px 18px rgba(15, 23, 42, .045);
            transition: transform .16s ease, border-color .16s ease, background .16s ease;
            white-space: nowrap;
        }

        .fr-btn:hover { transform: translateY(-1px); border-color: rgba(124, 58, 237, .34); }
        .fr-btn i { width: 15px; height: 15px; }
        .fr-btn.primary { background: linear-gradient(135deg, var(--fr-primary), var(--fr-primary-2)); color: #fff; border-color: transparent; }

        .fr-filter-card {
            border: 1px solid var(--fr-border);
            border-radius: 18px;
            background: var(--fr-card);
            box-shadow: var(--fr-shadow);
            padding: 12px;
        }

        .fr-filter-card--embedded {
            margin: 0 14px 12px;
            border-radius: 14px;
            box-shadow: none;
            background: var(--fr-card-2);
        }

        .fr-filter-grid {
            display: grid;
            grid-template-columns: minmax(220px, 1.6fr) repeat(4, minmax(130px, .65fr));
            gap: 9px;
            align-items: center;
        }

        .fr-field,
        .fr-select {
            width: 100%;
            min-height: 36px;
            border: 1px solid var(--fr-border);
            border-radius: 12px;
            background: var(--fr-card-2);
            color: var(--fr-text);
            font-size: 12px;
            font-weight: 750;
            outline: none;
        }

        .fr-field { padding: 8px 12px 8px 34px; }
        .fr-select { padding: 8px 10px; }

        .fr-search-wrap { position: relative; }
        .fr-search-wrap i {
            width: 16px;
            height: 16px;
            position: absolute;
            left: 11px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--fr-muted);
            pointer-events: none;
        }

        .fin-reports-page .dash-empty {
            grid-column: 1 / -1;
            border: 1px dashed var(--fr-border);
            border-radius: 12px;
            padding: 18px;
            color: var(--fr-muted);
            font-size: 13px;
            background: var(--fr-card);
        }

        .fr-card {
            border: 1px solid var(--fr-border);
            border-radius: 18px;
            background: var(--fr-card);
            box-shadow: var(--fr-shadow);
            overflow: hidden;
        }

        .fr-card-head,
        .fin-report-section-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            padding: 13px 15px 10px;
            border-bottom: 1px solid rgba(148, 163, 184, .16);
        }

        .fr-card-head h3,
        .fin-report-section-head h3 {
            margin: 0;
            font-size: 13px;
            font-weight: 950;
            letter-spacing: -.01em;
        }

        .fr-card-head p,
        .fin-report-section-head p {
            margin: 3px 0 0;
            color: var(--fr-muted);
            font-size: 11px;
            line-height: 1.45;
        }

        .fr-chip {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            min-height: 24px;
            border-radius: 999px;
            padding: 4px 8px;
            font-size: 10px;
            font-weight: 900;
            background: var(--fr-primary-soft);
            color: var(--fr-primary);
            white-space: nowrap;
        }

        .fin-report-review { display: none; }
        .fin-report-review.is-visible { display: block; }
        .fin-report-review-grid {
            display: grid;
            grid-template-columns: minmax(0, .8fr) minmax(0, 1.4fr);
            gap: 14px;
            padding: 14px;
        }

        .fr-review-summary {
            border: 1px solid rgba(148, 163, 184, .16);
            border-radius: 16px;
            background: linear-gradient(135deg, rgba(124, 58, 237, .07), rgba(255, 255, 255, 0));
            padding: 14px;
        }

        .fr-review-summary strong {
            display: block;
            font-size: 22px;
            line-height: 1;
            letter-spacing: -.04em;
            margin: 8px 0 6px;
        }

        .fr-review-summary p { margin: 0; color: var(--fr-muted); font-size: 12px; line-height: 1.55; }

        .fin-reports-page .fin-report-main-table tbody tr.fin-report-row-clickable {
            cursor: pointer;
            transition: background .15s ease;
        }

        .fin-reports-page .fin-report-main-table tbody tr.fin-report-row-clickable.is-active td,
        .fin-reports-page .fin-report-main-table tbody tr.fin-report-row-clickable:hover td {
            background: rgba(124, 58, 237, .06);
        }

        .fin-report-detail-section {
            padding: 0 14px 14px;
        }

        .fin-report-detail-section + .fin-report-detail-section {
            padding-top: 4px;
        }

        .fin-report-detail-section h4 {
            margin: 0 0 8px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: var(--fr-muted);
        }

        .fin-report-check-list {
            display: grid;
            gap: 8px;
            margin: 0 0 12px;
            padding: 0;
            list-style: none;
        }

        .fin-report-check-list li {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            padding: 10px 12px;
            border: 1px solid var(--fr-border);
            border-radius: 12px;
            background: var(--fr-card);
            font-size: 12px;
            line-height: 1.45;
        }

        .fin-report-check-list li.pass { border-color: rgba(22, 163, 74, .25); background: rgba(22, 163, 74, .06); }
        .fin-report-check-list li.fail { border-color: rgba(220, 38, 38, .25); background: rgba(220, 38, 38, .06); }
        .fin-report-check-list li.warn { border-color: rgba(245, 158, 11, .28); background: rgba(245, 158, 11, .08); }

        .fin-report-check-badge {
            flex: 0 0 auto;
            min-width: 52px;
            text-align: center;
            border-radius: 999px;
            padding: 2px 8px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .fin-report-check-badge.pass { background: rgba(22, 163, 74, .12); color: #15803d; }
        .fin-report-check-badge.fail { background: rgba(220, 38, 38, .12); color: #b91c1c; }
        .fin-report-check-badge.warn { background: rgba(245, 158, 11, .14); color: #b45309; }

        .fin-report-detail-metrics {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 12px;
        }

        .fin-report-detail-metric {
            border: 1px solid var(--fr-border);
            border-radius: 12px;
            padding: 10px 12px;
            background: var(--fr-card);
        }

        .fin-report-detail-metric span {
            display: block;
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: var(--fr-muted);
            margin-bottom: 4px;
        }

        .fin-report-detail-metric strong {
            display: block;
            font-size: 15px;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: var(--fr-text);
        }

        @media (max-width: 900px) {
            .fin-report-detail-metrics { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        .fin-report-table-wrap {
            width: 100%;
            overflow: auto;
            padding: 0 14px 14px;
            border: 0;
            background: transparent;
        }

        .fin-reports-page .fin-report-main-table,
        .fin-reports-page .fin-report-mini-table {
            width: 100%;
            min-width: 720px;
            border-collapse: collapse;
            border-spacing: 0;
            background: var(--fr-card);
            font-size: 13px;
        }

        .fin-reports-page .fin-report-main-table th,
        .fin-reports-page .fin-report-mini-table th {
            background: transparent;
            color: var(--fr-muted);
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            text-align: left;
            padding: 11px 16px;
            border-bottom: 1px solid var(--fr-border);
            white-space: nowrap;
            vertical-align: middle;
        }

        .fin-reports-page .fin-report-main-table th:nth-child(n+2):nth-child(-n+4),
        .fin-reports-page .fin-report-mini-table th:nth-child(n+2):nth-child(-n+4) {
            text-align: right;
        }

        .fin-reports-page .fin-report-main-table td,
        .fin-reports-page .fin-report-mini-table td {
            padding: 13px 16px;
            border-bottom: 1px solid var(--fr-border);
            font-size: 13px;
            font-weight: 500;
            color: var(--fr-text);
            vertical-align: middle;
            background: transparent;
        }

        .fin-reports-page .fin-report-main-table tbody tr:hover td,
        .fin-reports-page .fin-report-mini-table tbody tr:hover td {
            background: rgba(124, 58, 237, .035);
        }

        .fin-reports-page .fin-report-main-table tr:last-child td,
        .fin-reports-page .fin-report-mini-table tr:last-child td {
            border-bottom: 0;
        }

        .fin-reports-page .fin-report-money,
        .fin-reports-page .fin-report-number {
            text-align: right;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
            font-weight: 600;
        }

        .fin-reports-page .fin-report-status {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 58px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 600;
            text-transform: capitalize;
            background: rgba(124, 58, 237, .10);
            color: var(--fr-primary);
            border: 0;
        }

        .fin-report-row-note {
            color: var(--fr-muted);
            font-size: 11px;
            margin-top: 3px;
            font-weight: 500;
            line-height: 1.35;
        }

        .fr-table-tabs {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
            padding: 0 14px 10px;
        }

        .fr-tab {
            border: 1px solid var(--fr-border);
            border-radius: 999px;
            background: var(--fr-card);
            color: var(--fr-muted);
            min-height: 32px;
            padding: 6px 12px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: border-color .15s ease, background .15s ease, color .15s ease;
        }

        .fr-tab.is-active {
            border-color: rgba(124, 58, 237, .35);
            background: rgba(124, 58, 237, .08);
            color: var(--fr-primary);
        }

        .fin-report-charts {
            display: grid;
            grid-template-columns: 1.1fr .9fr;
            gap: 12px;
        }

        .fin-report-charts-wrap {
            display: grid;
            gap: 12px;
        }

        .fin-report-charts-head {
            grid-column: 1 / -1;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            border: 1px solid var(--fr-border);
            border-radius: 18px;
            background: var(--fr-card);
            box-shadow: var(--fr-shadow);
            padding: 14px 16px;
        }

        .fin-report-charts-head h3 {
            margin: 0 0 4px;
            font-size: 15px;
            font-weight: 900;
        }

        .fin-report-charts-head p {
            margin: 0;
            color: var(--fr-muted);
            font-size: 12px;
        }

        .fin-report-chart-card.is-wide { grid-column: span 2; }
        .fin-report-chart-body { padding: 5px 14px 14px; min-height: 238px; }
        .fin-report-svg { width: 100%; height: 220px; overflow: visible; }
        .fin-report-svg text { fill: var(--fr-muted); font-size: 10px; font-weight: 800; }
        .fin-report-gridline { stroke: rgba(148, 163, 184, .24); stroke-width: 1; }
        .fin-report-line-one { fill: none; stroke: var(--fr-primary); stroke-width: 3; stroke-linecap: round; stroke-linejoin: round; }
        .fin-report-line-two { fill: none; stroke: var(--fr-warning); stroke-width: 3; stroke-linecap: round; stroke-linejoin: round; }
        .fin-report-line-three { fill: none; stroke: var(--fr-success); stroke-width: 3; stroke-linecap: round; stroke-linejoin: round; }
        .fin-report-bar-one { fill: var(--fr-primary); opacity: .92; }
        .fin-report-bar-two { fill: var(--fr-warning); opacity: .88; }
        .fin-report-bar-three { fill: var(--fr-success); opacity: .88; }

        .fin-report-legend {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 6px;
            color: var(--fr-muted);
            font-size: 11px;
            font-weight: 850;
        }

        .fin-report-legend span { display: inline-flex; align-items: center; gap: 6px; }
        .fin-report-legend i { width: 8px; height: 8px; border-radius: 999px; background: var(--fr-primary); display: inline-block; }
        .fin-report-legend .two i { background: var(--fr-warning); }
        .fin-report-legend .three i { background: var(--fr-success); }

        .fin-report-state {
            min-height: 132px;
            display: grid;
            place-items: center;
            text-align: center;
            border: 1px dashed var(--fr-border);
            border-radius: 18px;
            background: rgba(148, 163, 184, .055);
            padding: 20px;
            color: var(--fr-muted);
        }

        .fin-report-state strong { display: block; color: var(--fr-text); margin-bottom: 5px; font-size: 13px; }
        .fin-report-state span { font-size: 12px; }

        .fin-report-loader {
            display: inline-block;
            width: 26px;
            height: 26px;
            border: 3px solid rgba(148, 163, 184, .25);
            border-top-color: var(--fr-primary);
            border-radius: 999px;
            animation: finReportSpin .8s linear infinite;
            margin-bottom: 10px;
        }

        @keyframes finReportSpin { to { transform: rotate(360deg); } }

        @media (max-width: 1320px) {
            .fr-filter-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .fin-report-charts { grid-template-columns: 1fr; }
            .fin-report-chart-card.is-wide { grid-column: span 1; }
        }

        @media (max-width: 900px) {
            .fin-report-review-grid { grid-template-columns: 1fr; }
            .fin-reports-hero { flex-direction: column; }
        }

        @media (max-width: 620px) {
            .fr-filter-grid { grid-template-columns: 1fr; }
        }
    </style>

    <div class="fin-reports-hero">
        <div class="fin-reports-title">
            <h1>Financial Reports</h1>
            <p>P&amp;L, balance sheet, cash flow and management KPIs from live finance database.</p>
        </div>
        <div class="fin-reports-hero-actions">
            <button type="button" class="fr-btn" id="finReportsRefreshBtn"><i data-lucide="refresh-cw"></i> Refresh</button>
            <button type="button" class="fr-btn" id="finReportsExportBtn"><i data-lucide="download"></i> Export</button>
            <button type="button" class="fr-btn primary" id="finReportsGenerateBtn"><i data-lucide="sparkles"></i> Generate Report</button>
        </div>
    </div>

    <div class="dash-kpi-row" id="finReportsKpis">
        <div class="fin-report-state" style="grid-column:1/-1;"><div><span class="fin-report-loader"></span><strong>Loading financial KPIs</strong><span>Fetching report data from database.</span></div></div>
    </div>

    <article class="fr-card" id="finReportsTableCard">
        <div class="fr-card-head">
            <div>
                <h3>Financial Tables</h3>
                <p>Income statement, balance sheet, cash-flow rows and audit logs. Click any row to see GL debit/credit breakdown.</p>
            </div>
            <span class="fr-chip" id="finReportsTableCount">0 rows</span>
        </div>

        <div class="fr-filter-card fr-filter-card--embedded">
            <div class="fr-filter-grid">
                <label class="fr-search-wrap" aria-label="Search financial reports">
                    <i data-lucide="search"></i>
                    <input type="search" class="fr-field" id="finReportsSearch" placeholder="Search KPI, table row, note...">
                </label>
                <select class="fr-select" id="finReportsReportType">
                    <option value="all">All Reports</option>
                </select>
                <select class="fr-select" id="finReportsPeriod">
                    <option value="all">All Periods</option>
                </select>
                <select class="fr-select" id="finReportsStatus">
                    <option value="all">All Status</option>
                    <option value="good">Good</option>
                    <option value="normal">Normal</option>
                    <option value="watch">Watch</option>
                    <option value="risk">Risk</option>
                </select>
                <select class="fr-select" id="finReportsChartType">
                    <option value="all">All Graphs</option>
                    <option value="line">Line Graphs</option>
                    <option value="bar">Bar Graphs</option>
                </select>
            </div>
        </div>

        <div class="fr-card fin-report-review" id="finReportReview"></div>
        <div class="fr-table-tabs" id="finReportsTableTabs"></div>
        <div id="finReportsTables"></div>
    </article>

    <div class="fin-report-charts-wrap">
        <div class="fin-report-charts-head">
            <div>
                <h3>Financial Graphs</h3>
                <p>Line and bar charts from finance_report_chart_points.</p>
            </div>
            <span class="fr-chip" id="finReportsChartCount">0 graphs</span>
        </div>
        <div class="fin-report-charts" id="finReportsCharts"></div>
    </div>
</section>

<script>
(function () {
    'use strict';

    var page = document.getElementById('finReportsPage');
    if (!page) { return; }

    var dataUrl = page.getAttribute('data-data-url') || '';
    var kpiUrl = page.getAttribute('data-kpi-url') || '';
    var rowUrl = page.getAttribute('data-row-url') || '';
    var kpiHost = document.getElementById('finReportsKpis');
    var reviewHost = document.getElementById('finReportReview');
    var tableHost = document.getElementById('finReportsTables');
    var tableTabsHost = document.getElementById('finReportsTableTabs');
    var tableCount = document.getElementById('finReportsTableCount');
    var chartHost = document.getElementById('finReportsCharts');
    var chartCount = document.getElementById('finReportsChartCount');
    var searchInput = document.getElementById('finReportsSearch');
    var reportTypeSelect = document.getElementById('finReportsReportType');
    var periodSelect = document.getElementById('finReportsPeriod');
    var statusSelect = document.getElementById('finReportsStatus');
    var chartTypeSelect = document.getElementById('finReportsChartType');
    var refreshBtn = document.getElementById('finReportsRefreshBtn');
    var exportBtn = document.getElementById('finReportsExportBtn');
    var generateBtn = document.getElementById('finReportsGenerateBtn');

    var state = {
        kpis: [],
        tables: [],
        charts: [],
        activeKpi: '',
        activeRowId: 0,
        activeTable: 'all',
        filters: { search: '', reportType: 'all', period: 'all', status: 'all', chartType: 'all' }
    };

    function esc(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function money(value) {
        value = Number(value || 0);
        var abs = Math.abs(value);
        var formatted;

        if (window.FinERP && typeof FinERP.formatMoney === 'function') {
            formatted = FinERP.formatMoney(abs, { compact: true, maximumFractionDigits: 2, minimumFractionDigits: 0 });
        } else if (abs >= 10000000) {
            formatted = '₹' + (abs / 10000000).toFixed(2) + ' Cr';
        } else if (abs >= 100000) {
            formatted = '₹' + (abs / 100000).toFixed(2) + ' L';
        } else {
            formatted = '₹' + abs.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        if (value < 0) {
            return '(' + formatted + ')';
        }

        return formatted;
    }

    function kpiIcon(key) {
        var icons = {
            revenue: 'trending-up',
            total_revenue: 'trending-up',
            expenses: 'trending-down',
            total_expenses: 'trending-down',
            net_profit: 'wallet',
            cash_balance: 'landmark',
            cash_bank: 'landmark',
            receivables: 'arrow-down-left',
            payables: 'arrow-up-right'
        };
        return icons[key] || 'bar-chart-3';
    }

    function kpiNote(kpi) {
        var key = String(kpi.kpi_key || '');
        var amount = Number(kpi.amount || 0);
        var previous = Number(kpi.previous_amount || 0);
        var change = Number(kpi.change_percent || 0);

        if (key === 'cash_balance' || key === 'cash_bank') {
            return 'Posted GL cash/bank balance';
        }
        if (key === 'receivables') {
            return 'Open AR balance';
        }
        if (key === 'payables') {
            return 'Open AP balance';
        }
        if (key === 'total_assets' || key === 'total_liabilities' || key === 'total_equity') {
            if (kpi.detail_summary) {
                return String(kpi.detail_summary);
            }
            if (kpi.period_label) {
                return String(kpi.period_label);
            }
            return amount > 0 ? 'Live balance sheet position' : 'Awaiting balance sheet data';
        }
        if (key === 'total_expenses' && amount > 0 && previous <= 0) {
            return '▲ Activity recorded this period';
        }
        if (Math.abs(previous) < 0.005) {
            if (Math.abs(amount) < 0.005) {
                return 'No activity this period';
            }
            return amount > 0 ? '▲ New activity' : '▼ Net loss this period';
        }
        if (previous < 0) {
            if (amount >= 0) {
                return '▲ Recovered vs prior period';
            }
            var lossChange = ((amount - previous) / Math.abs(previous)) * 100;
            if (lossChange >= 0) {
                return '▲ ' + Math.abs(lossChange).toFixed(1) + '% vs prior period';
            }
            return '▼ ' + Math.abs(lossChange).toFixed(1) + '% vs prior period';
        }
        if (change >= 0) {
            return '▲ ' + Math.abs(change).toFixed(1) + '% vs prior period';
        }
        return '▼ ' + Math.abs(change).toFixed(1) + '% vs prior period';
    }

    function kpiNoteClass(kpi) {
        var key = String(kpi.kpi_key || '');
        var amount = Number(kpi.amount || 0);
        var previous = Number(kpi.previous_amount || 0);
        var change = Number(kpi.change_percent || 0);
        var trend = String(kpi.trend || '');

        if (key === 'net_profit' && amount < 0) {
            return 'dash-down';
        }
        if (key === 'total_assets' || key === 'total_liabilities' || key === 'total_equity') {
            return amount > 0 ? 'dash-up' : 'dash-neutral';
        }
        if (key === 'total_expenses') {
            return amount > 0 ? 'dash-up' : 'dash-neutral';
        }
        if (key === 'cash_balance' || key === 'cash_bank' || key === 'receivables' || key === 'payables') {
            return 'dash-up';
        }
        if (previous <= 0 && amount <= 0) {
            return 'dash-neutral';
        }
        if (change < 0 || trend === 'down') {
            return 'dash-down';
        }
        return 'dash-up';
    }

    function pct(value) {
        var n = Number(value || 0);
        return (n > 0 ? '+' : '') + n.toFixed(2) + '%';
    }

    function titleText(value) {
        return String(value || '')
            .replace(/[_\-]+/g, ' ')
            .replace(/\s+/g, ' ')
            .replace(/^\w/, function (s) { return s.toUpperCase(); });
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
        el.className = 'finance-toast' + ((type === 'error' || type === 'danger') ? ' finance-toast-danger' : (type === 'success' ? ' finance-toast-success' : ''));
        el.textContent = String(message || '');
        host.appendChild(el);
        setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 2800);
    }

    function refreshIcons() {
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    }

    function showEmpty(message) {
        kpiHost.innerHTML = '<div class="fin-report-state" style="grid-column:1/-1;"><div><strong>No financial report KPIs found</strong><span>' + esc(message || 'Run the SQL sample data or add report rows in database.') + '</span></div></div>';
        reviewHost.classList.remove('is-visible');
        reviewHost.innerHTML = '';
        tableHost.innerHTML = '<div class="fin-report-state" style="margin:12px;"><div><strong>No table data</strong><span>' + esc(message || '') + '</span></div></div>';
        tableTabsHost.innerHTML = '';
        chartHost.innerHTML = '<div class="fr-card fin-report-state"><div><strong>No graph data</strong><span>' + esc(message || '') + '</span></div></div>';
        if (tableCount) { tableCount.textContent = '0 rows'; }
    }

    function showKpiEmpty(message) {
        kpiHost.innerHTML = '<div class="dash-empty">' + esc(message || 'Add rows in finance_report_kpis.') + '</div>';
    }

    function addCacheBuster(url) {
        var cleanUrl = String(url || '').trim();
        var hash = '';
        var hashIndex;

        if (!cleanUrl) { return ''; }

        hashIndex = cleanUrl.indexOf('#');
        if (hashIndex !== -1) {
            hash = cleanUrl.substring(hashIndex);
            cleanUrl = cleanUrl.substring(0, hashIndex);
        }

        return cleanUrl + (cleanUrl.indexOf('?') === -1 ? '?' : '&') + '_fr_ts=' + Date.now() + hash;
    }

    function buildDefaultDataUrl() {
        var origin = window.location.origin || '';
        var path = window.location.pathname || '';
        var marker = '/index.php/';
        var markerIndex = path.indexOf(marker);
        var base = dataUrl;

        if (markerIndex !== -1) {
            base = origin + path.substring(0, markerIndex + marker.length) + 'finance/financial-reports/data';
        } else if (path.indexOf('/finance') !== -1) {
            base = origin + path.replace(/\/finance.*$/, '/finance/financial-reports/data');
        }

        return appendCompanyQuery(base);
    }

    function appendCompanyQuery(url) {
        url = String(url || '').trim();
        if (!url) { return url; }

        var companyId = '';
        if (document.body) {
            companyId = document.body.getAttribute('data-finance-company-id') || '';
        }
        if (!companyId) {
            try {
                var params = new URLSearchParams(window.location.search || '');
                companyId = params.get('company_id') || '';
            } catch (e) {
                companyId = '';
            }
        }
        if (!companyId) {
            companyId = '1';
        }

        return url + (url.indexOf('?') === -1 ? '?' : '&') + 'company_id=' + encodeURIComponent(companyId);
    }

    function buildDefaultKpiUrl() {
        var origin = window.location.origin || '';
        var path = window.location.pathname || '';
        var marker = '/index.php/';
        var markerIndex = path.indexOf(marker);
        var base = kpiUrl;

        if (markerIndex !== -1) {
            base = origin + path.substring(0, markerIndex + marker.length) + 'finance/financial-reports/kpi';
        } else if (path.indexOf('/finance') !== -1) {
            base = origin + path.replace(/\/finance.*$/, '/finance/financial-reports/kpi');
        }

        return appendCompanyQuery(base);
    }

    function buildDefaultRowUrl() {
        var origin = window.location.origin || '';
        var path = window.location.pathname || '';
        var marker = '/index.php/';
        var markerIndex = path.indexOf(marker);
        var base = rowUrl;

        if (markerIndex !== -1) {
            base = origin + path.substring(0, markerIndex + marker.length) + 'finance/financial-reports/row';
        } else if (path.indexOf('/finance') !== -1) {
            base = origin + path.replace(/\/finance.*$/, '/finance/financial-reports/row');
        }

        return appendCompanyQuery(base);
    }

    function hasReportData(payload) {
        payload = payload || {};
        return !!(
            (payload.kpis && payload.kpis.length) ||
            (payload.tables && payload.tables.length) ||
            (payload.charts && payload.charts.length)
        );
    }

    function normalizeReportPayload(json) {
        var payload = json && json.data ? json.data : {};

        if (payload && payload.data) {
            payload = payload.data;
        }

        return {
            company_id_used: payload.company_id_used || json.company_id_used || 0,
            kpis: payload.kpis || [],
            tables: payload.tables || [],
            charts: payload.charts || [],
            generated_at: payload.generated_at || '',
            debug: payload.debug || json.debug || {},
            raw: payload
        };
    }

    function uniqueUrls(urls) {
        var seen = {};
        var out = [];

        urls.forEach(function (url) {
            url = String(url || '').trim();
            if (url && !seen[url]) {
                seen[url] = true;
                out.push(url);
            }
        });

        return out;
    }

    function fetchJson(url) {
        return fetch(addCacheBuster(url), {
            method: 'GET',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Cache-Control': 'no-cache'
            }
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('HTTP ' + response.status + ' from ' + url);
            }
            return response.json();
        });
    }

    function fetchFirstReportData(urls, index, lastEmptyPayload) {
        index = index || 0;

        if (index >= urls.length) {
            return Promise.resolve(lastEmptyPayload || { kpis: [], tables: [], charts: [], debug: {} });
        }

        return fetchJson(urls[index])
            .then(function (json) {
                if (!json || !json.status) {
                    throw new Error(json && json.message ? json.message : 'Unable to load reports.');
                }

                var payload = normalizeReportPayload(json);

                if (window.console && typeof window.console.log === 'function') {
                    window.console.log('Financial Reports API:', {
                        url: urls[index],
                        kpis: payload.kpis.length,
                        tables: payload.tables.length,
                        charts: payload.charts.length,
                        company_id_used: payload.company_id_used,
                        debug_marker: json.debug_marker || ''
                    });
                }

                if (hasReportData(payload)) {
                    return payload;
                }

                return fetchFirstReportData(urls, index + 1, payload);
            })
            .catch(function (error) {
                if (index + 1 < urls.length) {
                    return fetchFirstReportData(urls, index + 1, lastEmptyPayload);
                }
                throw error;
            });
    }

    function updateFilterState() {
        state.filters.search = searchInput ? String(searchInput.value || '').toLowerCase().trim() : '';
        state.filters.reportType = reportTypeSelect ? reportTypeSelect.value : 'all';
        state.filters.period = periodSelect ? periodSelect.value : 'all';
        state.filters.status = statusSelect ? statusSelect.value : 'all';
        state.filters.chartType = chartTypeSelect ? chartTypeSelect.value : 'all';
    }

    function fillSelectOptions(select, values, firstLabel) {
        var current = select ? select.value : 'all';
        var html = '<option value="all">' + esc(firstLabel || 'All') + '</option>';
        var seen = {};

        values.forEach(function (value) {
            value = String(value || '').trim();
            if (value && !seen[value]) {
                seen[value] = true;
                html += '<option value="' + esc(value) + '">' + esc(titleText(value)) + '</option>';
            }
        });

        if (select) {
            select.innerHTML = html;
            select.value = current && select.querySelector('option[value="' + CSS.escape(current) + '"]') ? current : 'all';
        }
    }

    function setupFilters() {
        var reportTypes = [];
        var periods = [];

        state.tables.forEach(function (table) {
            reportTypes.push(table.report_type || table.title || '');
            (table.rows || []).forEach(function (row) {
                if (row.period_label) { periods.push(row.period_label); }
            });
        });
        state.kpis.forEach(function (kpi) {
            if (kpi.period_label) { periods.push(kpi.period_label); }
        });

        fillSelectOptions(reportTypeSelect, reportTypes, 'All Reports');
        fillSelectOptions(periodSelect, periods, 'All Periods');
    }

    function rowMatches(row, table) {
        var f = state.filters;
        var haystack = [
            row.row_label,
            row.note,
            row.section_name,
            row.status,
            row.event_time,
            row.user_name,
            row.user_role,
            row.module_name,
            row.action_type,
            row.reference_no,
            row.description,
            row.ip_address,
            table.title,
            table.report_type
        ].join(' ').toLowerCase();

        if (f.search && haystack.indexOf(f.search) === -1) { return false; }
        if (f.status !== 'all' && String(row.status || 'normal') !== f.status) { return false; }
        if (f.reportType !== 'all' && String(table.report_type || table.title || '') !== f.reportType) { return false; }
        if (f.period !== 'all' && String(row.period_label || '') !== f.period) { return false; }
        if (state.activeTable !== 'all' && String(table.report_type || table.title || '') !== state.activeTable) { return false; }
        return true;
    }

    function getFilteredTables() {
        var out = [];

        state.tables.forEach(function (table) {
            var rows = [];
            (table.rows || []).forEach(function (row) {
                if (rowMatches(row, table)) { rows.push(row); }
            });
            if (rows.length) {
                var clone = {};
                Object.keys(table).forEach(function (key) { clone[key] = table[key]; });
                clone.rows = rows;
                out.push(clone);
            }
        });

        return out;
    }

    function getFilteredCharts() {
        if (state.filters.chartType === 'all') { return state.charts; }
        return state.charts.filter(function (chart) {
            return String(chart.chart_type || '') === state.filters.chartType;
        });
    }

    function renderKpis() {
        if (!state.kpis.length) {
            showKpiEmpty('No KPI records were returned from finance_report_kpis.');
            reviewHost.classList.remove('is-visible');
            reviewHost.innerHTML = '';
            return;
        }

        var html = '';
        state.kpis.forEach(function (kpi, index) {
            var key = kpi.kpi_key || '';
            var active = state.activeKpi === key || (!state.activeKpi && index === 0);
            var amount = Number(kpi.amount || 0);
            var noteClass = kpiNoteClass(kpi);
            var valueClass = (key === 'net_profit' && amount < 0) ? ' is-loss' : '';
            html += '' +
                '<button type="button" class="dash-kpi-card' + (active ? ' is-active' : '') + '" data-kpi-key="' + esc(key) + '">' +
                    '<span class="dash-kpi-icon fc-kpi-icon purple"><i data-lucide="' + esc(kpi.card_icon || kpiIcon(key)) + '"></i></span>' +
                    '<span class="dash-kpi-copy fc-kpi-copy">' +
                        '<small>' + esc(kpi.kpi_label || titleText(key)) + '</small>' +
                        '<strong' + (valueClass ? ' class="' + valueClass.trim() + '"' : '') + '>' + esc(money(kpi.amount)) + '</strong>' +
                        '<span class="note ' + noteClass + '">' + esc(kpiNote(kpi)) + '</span>' +
                    '</span>' +
                '</button>';
        });

        kpiHost.innerHTML = html;
        if (!state.activeKpi && state.kpis[0]) {
            state.activeKpi = state.kpis[0].kpi_key;
        }

        bindKpiClicks();
        if (state.activeKpi) {
            loadKpiReview(state.activeKpi);
        }
        refreshIcons();
    }

    function bindKpiClicks() {
        var cards = kpiHost.querySelectorAll('[data-kpi-key]');
        Array.prototype.forEach.call(cards, function (card) {
            card.addEventListener('click', function () {
                var key = card.getAttribute('data-kpi-key') || '';
                state.activeKpi = key;
                state.activeRowId = 0;
                Array.prototype.forEach.call(cards, function (item) { item.classList.remove('is-active'); });
                card.classList.add('is-active');
                loadKpiReview(key);
            });
        });
    }

    function loadKpiReview(key) {
        if (!key) { return; }

        reviewHost.classList.add('is-visible');
        reviewHost.innerHTML = '<div class="fin-report-state" style="border:0;border-radius:0;"><div><span class="fin-report-loader"></span><strong>Loading review</strong><span>Getting KPI details from database.</span></div></div>';

        fetchJson((kpiUrl || buildDefaultKpiUrl()).replace(/\/+$/, '') + '/' + encodeURIComponent(key))
            .then(function (json) {
                if (!json || !json.status) {
                    throw new Error(json && json.message ? json.message : 'Unable to load KPI review.');
                }

                var payload = json.data || {};
                if (payload && payload.data) {
                    payload = payload.data;
                }

                renderKpiReview(payload);
            })
            .catch(function (error) {
                reviewHost.innerHTML = '<div class="fin-report-state" style="border:0;border-radius:0;"><div><strong>Review unavailable</strong><span>' + esc(error.message || 'Unable to load KPI details.') + '</span></div></div>';
            });
    }

    function renderKpiReview(data) {
        var kpi = data.kpi || {};
        var rows = data.rows || [];
        var trendDown = Number(kpi.change_percent || 0) < 0;
        var html = '';

        html += '' +
            '<div class="fr-card-head">' +
                '<div><h3>' + esc(kpi.detail_title || ((kpi.kpi_label || 'KPI') + ' review')) + '</h3><p>' + esc(kpi.detail_summary || 'No summary added for this KPI yet.') + '</p></div>' +
                '<span class="fr-chip"><i data-lucide="' + (trendDown ? 'trending-down' : 'trending-up') + '"></i>' + esc(pct(kpi.change_percent)) + '</span>' +
            '</div>' +
            '<div class="fin-report-review-grid">' +
                '<div class="fr-review-summary">' +
                    '<span class="fr-chip">' + esc(kpi.period_label || 'Current') + '</span>' +
                    '<strong>' + money(kpi.amount || 0) + '</strong>' +
                    '<p>Previous period: <b>' + money(kpi.previous_amount || 0) + '</b></p>' +
                    '<p>' + esc(kpi.detail_summary || 'Click any KPI card to review related report rows and movement.') + '</p>' +
                '</div>' +
                '<div class="fin-report-table-wrap">';

        if (!rows.length) {
            html += '<div class="fin-report-state"><div><strong>No related detail rows</strong><span>Add rows in finance_report_rows with kpi_key = ' + esc(kpi.kpi_key || '') + '.</span></div></div>';
        } else {
            html += '' +
                '<table class="fin-report-mini-table">' +
                    '<thead><tr><th>Particular</th><th>Current</th><th>Previous</th><th>Variance</th><th>Status</th></tr></thead><tbody>';
            rows.forEach(function (row) {
                var rowId = Number(row.id || 0);
                html += '' +
                    '<tr class="fin-report-row-clickable" data-row-id="' + esc(String(rowId)) + '" tabindex="0" role="button">' +
                        '<td>' + esc(row.row_label) + (row.note || row.section_name ? '<div class="fin-report-row-note">' + esc(row.note || row.section_name || '') + '</div>' : '') + '</td>' +
                        '<td class="fin-report-money">' + money(row.amount_current) + '</td>' +
                        '<td class="fin-report-money">' + money(row.amount_previous) + '</td>' +
                        '<td class="fin-report-number">' + esc(pct(row.variance_percent)) + '</td>' +
                        '<td><span class="fin-report-status ' + esc(row.status || 'normal') + '">' + esc(row.status || 'normal') + '</span></td>' +
                    '</tr>';
            });
            html += '</tbody></table>';
        }

        html += '</div></div>';
        reviewHost.innerHTML = html;
        refreshIcons();

        var reviewRows = reviewHost.querySelectorAll('[data-row-id]');
        Array.prototype.forEach.call(reviewRows, function (tr) {
            tr.addEventListener('click', function () {
                var id = Number(tr.getAttribute('data-row-id') || 0);
                if (id) { loadRowDetail(id); }
            });
        });
    }

    function loadRowDetail(rowId) {
        rowId = Number(rowId || 0);
        if (!rowId) { return; }

        state.activeRowId = rowId;
        var tableRows = tableHost.querySelectorAll('[data-row-id]');
        Array.prototype.forEach.call(tableRows, function (tr) {
            tr.classList.toggle('is-active', Number(tr.getAttribute('data-row-id') || 0) === rowId);
        });

        reviewHost.classList.add('is-visible');
        reviewHost.innerHTML = '<div class="fin-report-state" style="border:0;border-radius:0;"><div><span class="fin-report-loader"></span><strong>Loading row detail</strong><span>Fetching GL debit/credit breakdown from database.</span></div></div>';

        fetchJson((rowUrl || buildDefaultRowUrl()).replace(/\/+$/, '') + '/' + encodeURIComponent(String(rowId)))
            .then(function (json) {
                if (!json || !json.status) {
                    throw new Error(json && json.message ? json.message : 'Unable to load row detail.');
                }

                var payload = json.data || {};
                if (payload && payload.data) {
                    payload = payload.data;
                }

                renderRowDetail(payload);
            })
            .catch(function (error) {
                reviewHost.innerHTML = '<div class="fin-report-state" style="border:0;border-radius:0;"><div><strong>Row detail unavailable</strong><span>' + esc(error.message || 'Unable to load row breakdown.') + '</span></div></div>';
            });
    }

    function renderRowDetail(payload) {
        var row = payload.row || {};
        var detail = payload.detail || {};
        var summary = detail.summary || {};
        var checks = detail.checks || [];
        var accounts = detail.accounts || [];
        var vouchers = detail.vouchers || [];
        var entries = detail.entries || [];
        var html = '';

        html += '' +
            '<div class="fr-card-head">' +
                '<div><h3>' + esc(detail.title || ((row.row_label || 'Row') + ' detail')) + '</h3><p>' + esc(detail.subtitle || row.note || 'Live GL breakdown and balance checks.') + '</p></div>' +
                '<span class="fr-chip">' + esc(titleText(row.report_type || 'report')) + '</span>' +
            '</div>' +
            '<div class="fin-report-detail-section">' +
                '<div class="fin-report-detail-metrics">' +
                    '<div class="fin-report-detail-metric"><span>Reported</span><strong>' + money(summary.reported_amount || row.amount_current || 0) + '</strong></div>' +
                    '<div class="fin-report-detail-metric"><span>GL Computed</span><strong>' + money(summary.computed_amount || 0) + '</strong></div>' +
                    '<div class="fin-report-detail-metric"><span>Difference</span><strong>' + money(summary.difference || 0) + '</strong></div>' +
                    '<div class="fin-report-detail-metric"><span>Net Balance</span><strong>' + money(summary.net_balance || 0) + '</strong></div>' +
                '</div>' +
                '<p style="margin:0 0 12px;color:var(--fr-muted);font-size:12px;line-height:1.5;">' + esc(summary.balance_message || '') + '</p>';

        if (checks.length) {
            html += '<ul class="fin-report-check-list">';
            checks.forEach(function (check) {
                var status = String(check.status || 'warn');
                html += '<li class="' + esc(status) + '"><span class="fin-report-check-badge ' + esc(status) + '">' + esc(status) + '</span><span><strong>' + esc(check.label || 'Check') + '</strong><br>' + esc(check.detail || '') + '</span></li>';
            });
            html += '</ul>';
        }

        html += '</div>';

        if (accounts.length) {
            html += '<div class="fin-report-detail-section"><h4>Account Breakdown</h4><div class="fin-report-table-wrap"><table class="fin-report-mini-table"><thead><tr><th>Account</th><th>Type</th><th>Debit</th><th>Credit</th><th>Net Balance</th></tr></thead><tbody>';
            accounts.forEach(function (account) {
                html += '' +
                    '<tr>' +
                        '<td>' + esc(account.account_name || '') + (account.account_code ? '<div class="fin-report-row-note">' + esc(account.account_code) + '</div>' : '') + '</td>' +
                        '<td>' + esc(account.account_type || '') + '</td>' +
                        '<td class="fin-report-money">' + money(account.debit || 0) + '</td>' +
                        '<td class="fin-report-money">' + money(account.credit || 0) + '</td>' +
                        '<td class="fin-report-money">' + money(account.net_balance || 0) + '</td>' +
                    '</tr>';
            });
            html += '</tbody></table></div></div>';
        }

        if (vouchers.length) {
            html += '<div class="fin-report-detail-section"><h4>Voucher Debit / Credit Balance</h4><div class="fin-report-table-wrap"><table class="fin-report-mini-table"><thead><tr><th>Voucher</th><th>Date</th><th>Debit</th><th>Credit</th><th>Difference</th><th>Status</th></tr></thead><tbody>';
            vouchers.forEach(function (voucher) {
                var balanced = !!voucher.is_balanced;
                html += '' +
                    '<tr>' +
                        '<td>' + esc(voucher.voucher_no || '') + '</td>' +
                        '<td>' + esc(voucher.ledger_date || '') + '</td>' +
                        '<td class="fin-report-money">' + money(voucher.total_debit || 0) + '</td>' +
                        '<td class="fin-report-money">' + money(voucher.total_credit || 0) + '</td>' +
                        '<td class="fin-report-money">' + money(voucher.difference || 0) + '</td>' +
                        '<td><span class="fin-report-status">' + esc(balanced ? 'Balanced' : 'Mismatch') + '</span></td>' +
                    '</tr>';
            });
            html += '</tbody></table></div></div>';
        }

        if (entries.length) {
            html += '<div class="fin-report-detail-section"><h4>Recent Ledger Entries</h4><div class="fin-report-table-wrap"><table class="fin-report-mini-table"><thead><tr><th>Date</th><th>Voucher</th><th>Account</th><th>Particulars</th><th>Debit</th><th>Credit</th></tr></thead><tbody>';
            entries.forEach(function (entry) {
                html += '' +
                    '<tr>' +
                        '<td>' + esc(entry.ledger_date || '') + '</td>' +
                        '<td>' + esc(entry.voucher_no || '') + '</td>' +
                        '<td>' + esc(entry.account_name || '') + '</td>' +
                        '<td>' + esc(entry.particulars || '') + '</td>' +
                        '<td class="fin-report-money">' + money(entry.debit || 0) + '</td>' +
                        '<td class="fin-report-money">' + money(entry.credit || 0) + '</td>' +
                    '</tr>';
            });
            html += '</tbody></table></div></div>';
        }

        if (!accounts.length && !vouchers.length && !entries.length) {
            html += '<div class="fin-report-detail-section"><div class="fin-report-state"><div><strong>No GL movement found</strong><span>There are no ledger entries matching this report line yet.</span></div></div></div>';
        }

        reviewHost.innerHTML = html;
        refreshIcons();
    }

    function bindRowClicks() {
        var rows = tableHost.querySelectorAll('[data-row-id]');
        Array.prototype.forEach.call(rows, function (tr) {
            tr.addEventListener('click', function () {
                var rowId = Number(tr.getAttribute('data-row-id') || 0);
                if (!rowId) { return; }

                Array.prototype.forEach.call(rows, function (item) { item.classList.remove('is-active'); });
                tr.classList.add('is-active');
                loadRowDetail(rowId);
            });

            tr.addEventListener('keydown', function (event) {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    tr.click();
                }
            });
        });
    }


    function renderAuditLogTable(table) {
        var rows = table.rows || [];
        var html = '';

        html += '' +
            '<div class="fin-report-table-wrap">' +
                '<table class="fin-report-main-table">' +
                    '<thead>' +
                        '<tr>' +
                            '<th>Date & Time</th>' +
                            '<th>User</th>' +
                            '<th>Module</th>' +
                            '<th>Action</th>' +
                            '<th>Reference</th>' +
                            '<th>Description</th>' +
                            '<th>Status</th>' +
                            '<th>IP</th>' +
                        '</tr>' +
                    '</thead><tbody>';

        rows.forEach(function (row) {
            html += '' +
                '<tr>' +
                    '<td>' + esc(row.event_time || row.created_at || '') + '</td>' +
                    '<td>' + esc(row.user_name || '') + (row.user_role ? '<div class="fin-report-row-note">' + esc(row.user_role || '') + '</div>' : '') + '</td>' +
                    '<td>' + esc(row.module_name || '') + '</td>' +
                    '<td>' + esc(row.action_type || '') + '</td>' +
                    '<td>' + esc(row.reference_no || '-') + '</td>' +
                    '<td>' + esc(row.description || '') + '</td>' +
                    '<td><span class="fin-report-status ' + esc(row.status || 'normal') + '">' + esc(row.status || 'normal') + '</span></td>' +
                    '<td>' + esc(row.ip_address || '') + '</td>' +
                '</tr>';
        });

        html += '</tbody></table></div>';
        return html;
    }

    function renderTableTabs() {
        var html = '';
        var seen = {};
        var keys = [];

        state.tables.forEach(function (table) {
            var key = String(table.report_type || table.title || 'report');
            if (!seen[key]) {
                seen[key] = true;
                keys.push(key);
            }
        });

        if (!state.activeTable || state.activeTable === 'all' || keys.indexOf(state.activeTable) === -1) {
            state.activeTable = keys.length ? keys[0] : '';
        }

        state.tables.forEach(function (table) {
            var key = String(table.report_type || table.title || 'report');
            if (seen[key] === true) {
                seen[key] = 'rendered';
                html += '<button type="button" class="fr-tab' + (state.activeTable === key ? ' is-active' : '') + '" data-table-key="' + esc(key) + '">' + esc(table.title || titleText(key)) + '</button>';
            }
        });

        tableTabsHost.innerHTML = html;
        Array.prototype.forEach.call(tableTabsHost.querySelectorAll('[data-table-key]'), function (btn) {
            btn.addEventListener('click', function () {
                state.activeTable = btn.getAttribute('data-table-key') || '';
                renderTableTabs();
                renderTables();
            });
        });
    }

    function renderTables() {
        var tables = getFilteredTables();
        var html = '';
        var totalRows = 0;

        if (!state.tables.length) {
            tableHost.innerHTML = '<div class="fin-report-state" style="margin:12px;"><div><strong>No table rows found</strong><span>Add report rows in finance_report_rows.</span></div></div>';
            if (tableCount) { tableCount.textContent = '0 rows'; }
            return;
        }

        if (!tables.length) {
            tableHost.innerHTML = '<div class="fin-report-state" style="margin:12px;"><div><strong>No matching table rows</strong><span>Try changing search or filters.</span></div></div>';
            if (tableCount) { tableCount.textContent = '0 rows'; }
            return;
        }

        tables.forEach(function (table) {
            totalRows += (table.rows || []).length;

            if (String(table.report_type || '') === 'audit_logs') {
                html += renderAuditLogTable(table);
                return;
            }

            html += '' +
                '<div class="fin-report-table-wrap">' +
                    '<table class="fin-report-main-table">' +
                        '<thead><tr><th>Particular</th><th>Current</th><th>Previous</th><th>Variance</th><th>Status</th></tr></thead><tbody>';

            (table.rows || []).forEach(function (row) {
                var rowId = Number(row.id || 0);
                var active = state.activeRowId === rowId;
                html += '' +
                    '<tr class="fin-report-row-clickable' + (active ? ' is-active' : '') + '" data-row-id="' + esc(String(rowId)) + '" tabindex="0" role="button" aria-label="View breakdown for ' + esc(row.row_label || 'row') + '">' +
                        '<td>' + esc(row.row_label) + (row.note ? '<div class="fin-report-row-note">' + esc(row.note || '') + '</div>' : '') + '</td>' +
                        '<td class="fin-report-money">' + money(row.amount_current) + '</td>' +
                        '<td class="fin-report-money">' + money(row.amount_previous) + '</td>' +
                        '<td class="fin-report-number">' + esc(pct(row.variance_percent)) + '</td>' +
                        '<td><span class="fin-report-status ' + esc(row.status || 'normal') + '">' + esc(row.status || 'normal') + '</span></td>' +
                    '</tr>';
            });

            html += '</tbody></table></div>';
        });

        tableHost.innerHTML = html;
        if (tableCount) { tableCount.textContent = totalRows + ' rows'; }
        bindRowClicks();
    }

    function maxForChart(points) {
        var max = 0;
        (points || []).forEach(function (p) {
            max = Math.max(max, Number(p.value_one || 0), Number(p.value_two || 0), Number(p.value_three || 0));
        });
        return max > 0 ? max : 1;
    }

    function linePath(points, key, max, width, height, pad) {
        var count = points.length;
        var path = '';
        points.forEach(function (p, index) {
            var x = count <= 1 ? pad : pad + (index * ((width - (pad * 2)) / (count - 1)));
            var y = height - pad - ((Number(p[key] || 0) / max) * (height - (pad * 2)));
            path += (index === 0 ? 'M' : 'L') + x.toFixed(2) + ' ' + y.toFixed(2) + ' ';
        });
        return path;
    }

    function renderLineSvg(chart) {
        var points = chart.points || [];
        var width = 760;
        var height = 220;
        var pad = 32;
        var max = maxForChart(points);
        var html = '<svg class="fin-report-svg" viewBox="0 0 ' + width + ' ' + height + '" role="img">';
        var i;

        for (i = 0; i < 4; i += 1) {
            var y = pad + i * ((height - (pad * 2)) / 3);
            html += '<line class="fin-report-gridline" x1="' + pad + '" x2="' + (width - pad) + '" y1="' + y + '" y2="' + y + '"></line>';
        }

        html += '<path class="fin-report-line-one" d="' + linePath(points, 'value_one', max, width, height, pad) + '"></path>';
        if (chart.series_two_label) { html += '<path class="fin-report-line-two" d="' + linePath(points, 'value_two', max, width, height, pad) + '"></path>'; }
        if (chart.series_three_label) { html += '<path class="fin-report-line-three" d="' + linePath(points, 'value_three', max, width, height, pad) + '"></path>'; }

        points.forEach(function (p, index) {
            var x = points.length <= 1 ? pad : pad + (index * ((width - (pad * 2)) / (points.length - 1)));
            html += '<text x="' + x.toFixed(2) + '" y="' + (height - 8) + '" text-anchor="middle">' + esc(p.label) + '</text>';
        });

        html += '</svg>';
        return html;
    }

    function renderBarSvg(chart) {
        var points = chart.points || [];
        var width = 760;
        var height = 220;
        var pad = 32;
        var max = maxForChart(points);
        var groupWidth = (width - (pad * 2)) / Math.max(points.length, 1);
        var bars = chart.series_two_label ? 2 : 1;
        if (chart.series_three_label) { bars = 3; }
        var barWidth = Math.max(8, (groupWidth - 16) / bars);
        var html = '<svg class="fin-report-svg" viewBox="0 0 ' + width + ' ' + height + '" role="img">';
        var i;

        for (i = 0; i < 4; i += 1) {
            var y = pad + i * ((height - (pad * 2)) / 3);
            html += '<line class="fin-report-gridline" x1="' + pad + '" x2="' + (width - pad) + '" y1="' + y + '" y2="' + y + '"></line>';
        }

        points.forEach(function (p, index) {
            var baseX = pad + index * groupWidth + 8;
            var values = ['value_one'];
            if (chart.series_two_label) { values.push('value_two'); }
            if (chart.series_three_label) { values.push('value_three'); }

            values.forEach(function (key, offset) {
                var value = Number(p[key] || 0);
                var h = (value / max) * (height - (pad * 2));
                var x = baseX + offset * barWidth;
                var y = height - pad - h;
                var className = offset === 0 ? 'fin-report-bar-one' : (offset === 1 ? 'fin-report-bar-two' : 'fin-report-bar-three');
                html += '<rect class="' + className + '" x="' + x.toFixed(2) + '" y="' + y.toFixed(2) + '" width="' + Math.max(5, barWidth - 3).toFixed(2) + '" height="' + Math.max(0, h).toFixed(2) + '" rx="7"></rect>';
            });

            html += '<text x="' + (pad + index * groupWidth + groupWidth / 2).toFixed(2) + '" y="' + (height - 8) + '" text-anchor="middle">' + esc(p.label) + '</text>';
        });

        html += '</svg>';
        return html;
    }

    function renderCharts() {
        var charts = getFilteredCharts();

        if (!state.charts.length) {
            chartHost.innerHTML = '<div class="fr-card fin-report-state"><div><strong>No graph data found</strong><span>Add chart points in finance_report_chart_points.</span></div></div>';
            if (chartCount) { chartCount.textContent = '0 graphs'; }
            return;
        }

        if (!charts.length) {
            chartHost.innerHTML = '<div class="fr-card fin-report-state"><div><strong>No matching graphs</strong><span>Try changing graph filter.</span></div></div>';
            if (chartCount) { chartCount.textContent = '0 graphs'; }
            return;
        }

        var html = '';
        charts.forEach(function (chart, index) {
            var isWide = index === 0 ? ' is-wide' : '';
            var svg = chart.chart_type === 'line' ? renderLineSvg(chart) : renderBarSvg(chart);
            html += '' +
                '<article class="fr-card fin-report-chart-card' + isWide + '">' +
                    '<div class="fin-report-section-head">' +
                        '<div><h3>' + esc(chart.title || titleText(chart.chart_key)) + '</h3><p>Graph generated from database chart points.</p></div>' +
                        '<span class="fr-chip">' + esc(titleText(chart.chart_type || 'graph')) + '</span>' +
                    '</div>' +
                    '<div class="fin-report-chart-body">' + svg +
                        '<div class="fin-report-legend">' +
                            '<span><i></i>' + esc(chart.series_one_label || 'Value') + '</span>' +
                            (chart.series_two_label ? '<span class="two"><i></i>' + esc(chart.series_two_label) + '</span>' : '') +
                            (chart.series_three_label ? '<span class="three"><i></i>' + esc(chart.series_three_label) + '</span>' : '') +
                        '</div>' +
                    '</div>' +
                '</article>';
        });

        chartHost.innerHTML = html;
        if (chartCount) {
            chartCount.textContent = charts.length + ' graph' + (charts.length === 1 ? '' : 's');
        }
    }

    function renderAllFiltered() {
        updateFilterState();
        renderTableTabs();
        renderTables();
        renderCharts();
        refreshIcons();
    }

    function exportCsv() {
        var rows = [['Report', 'Date & Time / Particular', 'User / Current', 'Module / Previous', 'Action / Variance %', 'Reference / Status', 'Description / Note', 'IP']];
        getFilteredTables().forEach(function (table) {
            (table.rows || []).forEach(function (row) {
                if (String(table.report_type || '') === 'audit_logs') {
                    rows.push([
                        table.title || 'Audit Logs',
                        row.event_time || '',
                        row.user_name || '',
                        row.module_name || '',
                        row.action_type || '',
                        row.reference_no || row.status || '',
                        row.description || '',
                        row.ip_address || ''
                    ]);
                } else {
                    rows.push([
                        table.title || table.report_type || '',
                        row.row_label || '',
                        row.amount_current || 0,
                        row.amount_previous || 0,
                        row.variance_percent || 0,
                        row.status || '',
                        row.note || '',
                        ''
                    ]);
                }
            });
        });

        var csv = rows.map(function (row) {
            return row.map(function (cell) {
                return '"' + String(cell).replace(/"/g, '""') + '"';
            }).join(',');
        }).join('\n');

        var blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = 'financial-reports.csv';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
        toast('Financial reports exported.', 'success');
    }

    function bindEvents() {
        [searchInput, reportTypeSelect, periodSelect, statusSelect, chartTypeSelect].forEach(function (el) {
            if (!el) { return; }
            el.addEventListener(el.tagName === 'INPUT' ? 'input' : 'change', renderAllFiltered);
        });

        if (refreshBtn) {
            refreshBtn.addEventListener('click', function () { loadReports(); });
        }
        if (exportBtn) {
            exportBtn.addEventListener('click', exportCsv);
        }
        if (generateBtn) {
            generateBtn.addEventListener('click', function () { loadReports(); });
        }
    }

    function loadReports() {
        var urls = uniqueUrls([appendCompanyQuery(dataUrl), buildDefaultDataUrl()]);

        kpiHost.innerHTML = '<div class="fin-report-state" style="grid-column:1/-1;"><div><span class="fin-report-loader"></span><strong>Loading financial KPIs</strong><span>Fetching report data from database.</span></div></div>';
        reviewHost.classList.remove('is-visible');
        reviewHost.innerHTML = '';
        tableHost.innerHTML = '';
        tableTabsHost.innerHTML = '';
        chartHost.innerHTML = '';

        fetchFirstReportData(urls, 0, null)
            .then(function (payload) {
                state.kpis = payload.kpis || [];
                state.tables = payload.tables || [];
                state.charts = payload.charts || [];
                state.activeKpi = '';
                state.activeRowId = 0;
                state.activeTable = state.activeTable && state.activeTable !== 'all' ? state.activeTable : '';

                if (!state.kpis.length && !state.tables.length && !state.charts.length) {
                    showEmpty('The API responded, but returned 0 rows. Check company_id and table data. Endpoint used: ' + (urls[0] || 'not found'));
                    return;
                }

                setupFilters();
                updateFilterState();
                renderKpis();
                renderTableTabs();
                renderTables();
                renderCharts();
                refreshIcons();
            })
            .catch(function (error) {
                showEmpty(error.message || 'Unable to load financial reports.');
            });
    }

    bindEvents();
    loadReports();
}());
</script>
