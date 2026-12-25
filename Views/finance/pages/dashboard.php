<?php
$dashApiBase = function_exists('site_url') ? site_url('finance/dashboard') : '/index.php/finance/dashboard';
$dashAuthQuery = isset($finance_auth_query) ? (string) $finance_auth_query : '';
?>
<section class="finance-page fincore-dashboard-page" data-finance-dashboard-page>
    <style>
        .fincore-dashboard-page {
            --dash-card: var(--erp-surface);
            --dash-soft: var(--erp-surface-soft);
            --dash-text: var(--erp-text);
            --dash-muted: var(--erp-muted);
            --dash-line: var(--erp-line);
            --dash-blue: var(--erp-info);
            --dash-blue-soft: var(--erp-info-soft);
            --dash-blue-line: var(--erp-primary-border);
            --dash-green: var(--erp-success);
            --dash-orange: var(--erp-warning);
            --dash-red: var(--erp-danger);
            --dash-purple: var(--erp-primary);
            width: 100%;
            max-width: none;
            min-width: 0;
            overflow-x: hidden;
            container-type: inline-size;
            color: var(--dash-text);
            font-family: var(--erp-font);
        }
        .fincore-dashboard-page *,
        .fincore-dashboard-page *::before,
        .fincore-dashboard-page *::after { box-sizing: border-box; }
        .fincore-dashboard-page button,
        .fincore-dashboard-page input,
        .fincore-dashboard-page select { font: inherit; }
        .fincore-dashboard-page button { cursor: pointer; }
        .dash-card {
            background: var(--dash-card);
            border: 1px solid var(--dash-line);
            border-radius: var(--erp-radius-md);
            box-shadow: var(--erp-shadow-sm);
            min-width: 0;
        }
        .dash-toolbar {
            display: grid;
            grid-template-columns: minmax(220px, 1.1fr) repeat(5, minmax(126px, .68fr)) auto;
            gap: 8px;
            align-items: center;
            margin-bottom: 12px;
            padding: 10px;
            background: linear-gradient(180deg, var(--dash-card) 0%, var(--dash-soft) 100%);
        }
        .dash-toolbar.is-custom {
            grid-template-columns: minmax(220px, 1.1fr) repeat(5, minmax(126px, .68fr)) repeat(2, minmax(126px, .6fr)) auto;
        }
        .dash-select,
        .dash-input {
            width: 100%;
            min-height: 36px;
            border: 1px solid var(--dash-line);
            border-radius: var(--erp-radius-sm);
            background: var(--dash-card);
            color: var(--dash-text);
            outline: none;
            padding: 8px 10px;
            font-size: 11px;
            font-weight: 500;
        }
        .dash-btn,
        .dash-mini-btn {
            min-height: 36px;
            border: 1px solid var(--dash-line);
            background: var(--dash-card);
            color: var(--dash-text);
            border-radius: var(--erp-radius-sm);
            padding: 8px 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
            transition: .18s ease;
        }
        .dash-btn:hover,
        .dash-mini-btn:hover {
            color: var(--dash-blue);
            border-color: var(--dash-blue-line);
            background: var(--dash-blue-soft);
        }
        .dash-btn svg,
        .dash-mini-btn svg { width: 14px; height: 14px; }
        .dash-custom-date { display: none; }
        .dash-toolbar.is-custom .dash-custom-date { display: block; }
        .dash-kpi-row {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 14px;
        }
        .dash-kpi-card {
            min-height: 118px;
            border: 1px solid var(--dash-line);
            background: var(--dash-card);
            border-radius: var(--erp-radius-md);
            padding: 12px;
            display: grid;
            grid-template-columns: 36px minmax(0, 1fr);
            gap: 10px;
            align-items: start;
            text-align: left;
            box-shadow: var(--erp-shadow-sm);
            transition: .18s ease;
        }
        .dash-kpi-card:hover,
        .dash-kpi-card.is-active {
            transform: translateY(-1px);
            border-color: var(--erp-primary-border);
            box-shadow: var(--erp-shadow-md);
        }
        .dash-kpi-icon {
            width: 36px;
            height: 36px;
            border-radius: var(--erp-radius-sm);
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .dash-kpi-icon svg { width: 16px; height: 16px; }
        .dash-kpi-icon.blue { background: var(--dash-blue-soft); color: var(--dash-blue); }
        .dash-kpi-icon.green { background: var(--erp-success-soft); color: var(--dash-green); }
        .dash-kpi-icon.orange { background: var(--erp-warning-soft); color: var(--dash-orange); }
        .dash-kpi-icon.red { background: var(--erp-danger-soft); color: var(--dash-red); }
        .dash-kpi-icon.purple { background: var(--erp-primary-soft); color: var(--dash-purple); }
        .dash-kpi-card small {
            display: block;
            color: var(--dash-muted);
            font-size: 11px;
            font-weight: 500;
            line-height: 1.2;
            margin-bottom: 4px;
        }
        .dash-kpi-card strong {
            display: block;
            color: var(--dash-text);
            font-size: 18px;
            font-weight: 600;
            line-height: 1.12;
            letter-spacing: -.02em;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .dash-kpi-card span.note {
            display: block;
            margin-top: 4px;
            color: var(--dash-muted);
            font-size: 11px;
            line-height: 1.2;
            font-weight: 500;
        }
        .dash-up { color: var(--dash-green); }
        .dash-down { color: var(--dash-red); }
        .dash-detail-panel {
            margin-bottom: 12px;
            overflow: hidden;
        }
        .dash-detail-panel[hidden] { display: none !important; }
        .dash-card-head {
            padding: 14px 15px;
            border-bottom: 1px solid var(--dash-line);
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
        }
        .dash-card-head strong {
            display: block;
            color: var(--dash-text);
            font-size: 14px;
            font-weight: 600;
        }
        .dash-card-head span {
            display: block;
            margin-top: 4px;
            color: var(--dash-muted);
            font-size: 12px;
            font-weight: 400;
        }
        .dash-table-wrap {
            width: 100%;
            overflow-x: auto;
            padding: 12px 15px 15px;
        }
        .dash-table {
            width: 100%;
            min-width: 860px;
            border-collapse: separate;
            border-spacing: 0;
        }
        .dash-table th,
        .dash-table td {
            border-bottom: 1px solid var(--dash-line);
            padding: 10px 9px;
            text-align: left;
            font-size: 11.5px;
            font-weight: 500;
            white-space: nowrap;
        }
        .dash-table th {
            background: var(--dash-soft);
            color: var(--dash-muted);
            font-weight: 600;
        }
        .dash-badge {
            display: inline-flex;
            align-items: center;
            border-radius: var(--erp-radius-xs);
            padding: 4px 9px;
            font-size: 10.5px;
            font-weight: 600;
            background: var(--dash-blue-soft);
            color: var(--dash-blue);
        }
        .dash-badge.green { background: var(--erp-success-soft); color: var(--dash-green); }
        .dash-badge.orange { background: var(--erp-warning-soft); color: var(--dash-orange); }
        .dash-badge.red { background: var(--erp-danger-soft); color: var(--dash-red); }
        .dash-graphs-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 12px;
        }
        .dash-chart-area { padding: 12px 16px 16px; min-height: 188px; }
        .dash-line-chart { height: 148px; border-bottom: 1px solid var(--dash-line); }
        .dash-line-chart svg { width: 100%; height: 100%; display: block; }
        .dash-chart-labels {
            display: grid;
            grid-auto-flow: column;
            justify-content: space-between;
            color: var(--dash-muted);
            font-size: 10px;
            font-weight: 500;
            margin-top: 8px;
        }
        .dash-cash-bars {
            height: 148px;
            display: flex;
            gap: 16px;
            align-items: flex-end;
            justify-content: space-around;
            border-bottom: 1px solid var(--dash-line);
        }
        .dash-cash-bar {
            min-width: 38px;
            display: inline-flex;
            align-items: flex-end;
            justify-content: center;
            gap: 4px;
        }
        .dash-cash-bar span {
            width: 9px;
            min-height: 8px;
            border-radius: var(--erp-radius-xs) var(--erp-radius-xs) 0 0;
        }
        .dash-cash-bar .inflow { background: var(--dash-green); }
        .dash-cash-bar .outflow { background: var(--dash-red); }
        .dash-cash-bar .net { background: var(--dash-blue); }

        .dash-single-chart {
            height: 112px;
            display: flex;
            align-items: flex-end;
            justify-content: center;
            gap: 18px;
            padding: 0 12px 8px;
        }

        .dash-single-bar {
            width: 42px;
            border-radius: var(--erp-radius-sm) var(--erp-radius-sm) var(--erp-radius-xs) var(--erp-radius-xs);
            min-height: 12px;
        }

        .dash-single-bar.revenue { background: var(--dash-purple); }
        .dash-single-bar.expense { background: var(--erp-muted-2); }
        .dash-aging-layout {
            display: grid;
            grid-template-columns: 138px minmax(0, 1fr);
            gap: 16px;
            padding: 16px 15px;
            align-items: center;
        }
        .dash-donut {
            width: 132px;
            height: 132px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            background: conic-gradient(var(--dash-green) 0 40%, var(--dash-blue) 40% 67%, var(--dash-orange) 67% 84%, var(--dash-red) 84% 100%);
            position: relative;
        }
        .dash-donut::after {
            content: '';
            position: absolute;
            inset: 21px;
            border-radius: 50%;
            background: var(--dash-card);
        }
        .dash-donut span {
            position: relative;
            z-index: 1;
            color: var(--dash-text);
            text-align: center;
            font-size: 12px;
            font-weight: 600;
            line-height: 1.25;
        }
        .dash-list { display: grid; gap: 9px; }
        .dash-row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 10px;
            color: var(--dash-muted);
            font-size: 11px;
            font-weight: 500;
        }
        .dash-row strong { color: var(--dash-text); font-weight: 600; }
        .dash-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 6px;
        }
        .dash-dot.green { background: var(--dash-green); }
        .dash-dot.blue { background: var(--dash-blue); }
        .dash-dot.orange { background: var(--dash-orange); }
        .dash-dot.red { background: var(--dash-red); }
        .dash-module-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
        }
        .dash-module-card {
            border: 1px solid var(--dash-line);
            background: var(--dash-card);
            border-radius: var(--erp-radius-md);
            padding: 15px;
            min-height: 120px;
            text-align: left;
            box-shadow: var(--erp-shadow-sm);
            transition: .18s ease;
        }
        .dash-module-card:hover {
            transform: translateY(-1px);
            border-color: var(--erp-primary-border);
            box-shadow: var(--erp-shadow-md);
        }
        .dash-module-card h3 {
            margin: 0 0 12px;
            color: var(--dash-text);
            font-size: 13px;
            font-weight: 600;
        }
        .dash-empty {
            padding: 22px 14px;
            text-align: center;
            color: var(--dash-muted);
            font-size: 12px;
            font-weight: 500;
        }
        .dash-toast {
            position: fixed;
            right: 22px;
            bottom: 22px;
            z-index: 100;
            display: none;
            max-width: min(360px, calc(100vw - 44px));
            border: 1px solid var(--dash-line);
            background: var(--dash-card);
            color: var(--dash-text);
            border-radius: var(--erp-radius-md);
            box-shadow: var(--erp-shadow-lg);
            padding: 11px 13px;
            font-size: 12px;
            font-weight: 500;
        }
        .dash-toast.is-visible { display: block; }

        .dash-dashboard-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            margin: 0 0 14px;
            min-width: 0;
            padding: 18px 20px;
            border: 1px solid var(--dash-line);
            border-radius: var(--erp-radius-md);
            background: var(--dash-card);
            box-shadow: var(--erp-shadow-sm);
            position: relative;
            overflow: hidden;
        }
        .dash-dashboard-head::before {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, var(--erp-primary-soft), transparent 48%);
            opacity: 0.35;
            pointer-events: none;
        }
        .dash-dashboard-title,
        .dash-period-card {
            position: relative;
            z-index: 1;
        }
        .dash-dashboard-title h1 {
            margin: 0 0 6px;
            color: var(--dash-text);
            font-size: clamp(22px, 2vw, 28px);
            line-height: 1.12;
            font-weight: 600;
            letter-spacing: -0.02em;
        }
        .dash-dashboard-title p {
            margin: 0;
            color: var(--dash-muted);
            font-size: 13px;
            font-weight: 400;
            max-width: 56ch;
        }
        .dash-period-card {
            min-width: 220px;
            padding: 10px 12px;
            display: grid;
            gap: 6px;
            margin: 0;
        }
        .dash-period-card label {
            color: var(--dash-muted);
            font-size: 11px;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: .03em;
        }
        .dash-custom-date-wrap { display: none; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
        .dash-period-card.is-custom .dash-custom-date-wrap { display: grid; }
        .dash-period-card.is-custom { min-width: min(420px, 100%); }
        .dash-custom-date-field { display: grid; gap: 4px; }
        .dash-custom-date-field label {
            color: var(--dash-muted);
            font-size: 10px;
            font-weight: 500;
        }
        .fincore-dashboard-page .dash-toolbar,
        .fincore-dashboard-page .dash-toolbar.is-custom { display: none; }
        .fincore-dashboard-page .dash-kpi-row > *:nth-child(n+7) { display: none; }
        .fincore-dashboard-page .dash-kpi-spark { display: none; }

        /* ERP layout: balanced panels, internal scroll only */
        .fincore-dashboard-page .dash-graphs-grid {
            align-items: stretch;
        }
        .fincore-dashboard-page .dash-graphs-grid > .dash-card {
            display: flex;
            flex-direction: column;
            min-height: 300px;
            height: 100%;
        }
        .fincore-dashboard-page .dash-chart-area {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 0;
        }
        .fincore-dashboard-page .dash-aging-layout {
            min-height: 200px;
        }
        .fincore-dashboard-page .dash-list {
            max-height: 9.5rem;
            overflow-y: auto;
            padding-right: 4px;
            scrollbar-width: thin;
        }
        .fincore-dashboard-page [data-dash-detail-body] {
            max-height: min(52vh, 420px);
            overflow: auto;
        }
        .fincore-dashboard-page .dash-module-grid {
            align-items: stretch;
        }
        .fincore-dashboard-page .dash-module-card {
            display: flex;
            flex-direction: column;
            min-height: 148px;
            height: 100%;
        }
        .fincore-dashboard-page .dash-module-card .dash-row:last-child {
            margin-top: auto;
        }
        .fincore-dashboard-page .dash-kpi-row {
            align-items: stretch;
        }
        .fincore-dashboard-page .dash-kpi-card {
            height: 100%;
        }
        .fincore-dashboard-page .dash-empty {
            font-weight: 500;
            min-height: 88px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .fincore-dashboard-page .dash-dot {
            border-radius: var(--erp-radius-xs);
        }

        @media (max-width: 980px) {
            .dash-graphs-grid { grid-template-columns: 1fr; }
            .dash-module-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 900px) {
            .dash-dashboard-head { flex-direction: column; }
            .dash-period-card, .dash-period-card.is-custom { width: 100%; min-width: 0; }
        }
        @media (max-width: 620px) {
            .dash-kpi-row,
            .dash-module-grid,
            .dash-aging-layout { grid-template-columns: 1fr; }
            .dash-kpi-card strong { white-space: normal; }
        }
    

        /* =========================================================
           HRMS-aligned Finance dashboard refinements
           UI-only: keeps all data hooks and dashboard JS intact.
        ========================================================= */
        .finance-main-content .finance-page.fincore-dashboard-page {
            display: flex;
            flex-direction: column;
            gap: 12px;
            color: var(--erp-text);
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-card {
            background: var(--erp-surface) !important;
            border: 1px solid var(--erp-line) !important;
            border-radius: var(--erp-radius-md) !important;
            box-shadow: var(--erp-shadow-sm) !important;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-dashboard-head {
            min-height: 150px;
            margin: 0;
            padding: 20px;
            border: 1px solid var(--erp-line);
            border-radius: var(--erp-radius-md);
            background: var(--erp-surface);
            box-shadow: var(--erp-shadow-sm);
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(190px, 250px);
            align-items: start;
            overflow: hidden;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-dashboard-head::before {
            background: linear-gradient(135deg, var(--erp-primary-soft), transparent 58%);
            opacity: 1;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-dashboard-title {
            display: grid;
            gap: 7px;
            align-content: start;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-dashboard-title::before {
            content: "Finance workspace";
            width: max-content;
            max-width: 100%;
            display: inline-flex;
            align-items: center;
            border: 1px solid var(--erp-line);
            border-radius: var(--erp-radius-xs);
            background: var(--erp-surface-soft);
            color: var(--erp-text-soft);
            padding: 4px 8px;
            font-size: 10.5px;
            font-weight: 500;
            letter-spacing: 0.02em;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-dashboard-title h1 {
            margin: 0;
            color: var(--erp-text);
            font-size: clamp(22px, 2vw, 27px);
            font-weight: 600;
            letter-spacing: -0.02em;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-dashboard-title p {
            color: var(--erp-muted);
            font-size: 13px;
            font-weight: 500;
            line-height: 1.45;
            max-width: 62ch;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-period-card {
            min-width: 0;
            width: 100%;
            padding: 12px;
            border-radius: var(--erp-radius-md) !important;
            background: var(--erp-surface) !important;
            align-self: start;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-period-card label,
        .finance-main-content .finance-page.fincore-dashboard-page .dash-custom-date-field label {
            color: var(--erp-muted);
            font-size: 10px;
            font-weight: 500;
            letter-spacing: 0.05em;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-select,
        .finance-main-content .finance-page.fincore-dashboard-page .dash-input {
            min-height: 36px;
            border-radius: var(--erp-radius-sm);
            border: 1px solid var(--erp-line);
            background: var(--erp-surface);
            color: var(--erp-text);
            font-size: 12px;
            font-weight: 500;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-select:focus,
        .finance-main-content .finance-page.fincore-dashboard-page .dash-input:focus {
            border-color: var(--erp-primary-border);
            box-shadow: 0 0 0 3px var(--erp-primary-soft);
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-kpi-row {
            display: grid !important;
            grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
            gap: 10px !important;
            margin: 0 !important;
            align-items: stretch !important;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-kpi-card {
            min-height: 96px !important;
            height: 100% !important;
            padding: 14px !important;
            grid-template-columns: 38px minmax(0, 1fr) !important;
            gap: 10px !important;
            align-items: center !important;
            background: var(--erp-surface) !important;
            border: 1px solid var(--erp-line) !important;
            border-radius: var(--erp-radius-md) !important;
            box-shadow: var(--erp-shadow-sm) !important;
            color: var(--erp-text) !important;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-kpi-card:hover,
        .finance-main-content .finance-page.fincore-dashboard-page .dash-kpi-card.is-active {
            transform: translateY(-1px) !important;
            border-color: var(--erp-line-strong) !important;
            box-shadow: var(--erp-shadow-md) !important;
            background: var(--erp-surface-soft) !important;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-kpi-icon {
            width: 38px !important;
            height: 38px !important;
            border-radius: var(--erp-radius-sm) !important;
            background: var(--erp-primary-soft) !important;
            color: var(--erp-primary) !important;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-kpi-icon.green {
            background: var(--erp-success-soft) !important;
            color: var(--erp-success) !important;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-kpi-icon.orange {
            background: var(--erp-warning-soft) !important;
            color: var(--erp-warning) !important;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-kpi-icon.red {
            background: var(--erp-danger-soft) !important;
            color: var(--erp-danger) !important;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-kpi-copy {
            min-width: 0 !important;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-kpi-card small {
            margin: 0 0 6px !important;
            color: var(--erp-muted) !important;
            font-size: 10.5px !important;
            font-weight: 500 !important;
            letter-spacing: 0.03em !important;
            text-transform: uppercase !important;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-kpi-card strong {
            color: var(--erp-text) !important;
            font-size: clamp(17px, 1.45vw, 21px) !important;
            font-weight: 600 !important;
            letter-spacing: -0.02em !important;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-kpi-card span.note {
            margin-top: 6px !important;
            color: var(--erp-muted) !important;
            font-size: 10.5px !important;
            font-weight: 500 !important;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-kpi-card span.note.dash-up {
            color: var(--erp-success) !important;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-kpi-card span.note.dash-down {
            color: var(--erp-danger) !important;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-graphs-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            margin: 0;
            align-items: stretch;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-graphs-grid > .dash-card {
            min-height: 284px;
            display: flex;
            flex-direction: column;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-card-head {
            padding: 13px 14px;
            border-bottom: 1px solid var(--erp-line);
            align-items: flex-start;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-card-head strong {
            color: var(--erp-text);
            font-size: 13px;
            font-weight: 600;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-card-head span {
            color: var(--erp-muted);
            font-size: 11.5px;
            font-weight: 500;
            line-height: 1.35;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-mini-btn,
        .finance-main-content .finance-page.fincore-dashboard-page .dash-btn {
            min-height: 32px;
            border-radius: var(--erp-radius-sm);
            border: 1px solid var(--erp-line);
            background: var(--erp-surface);
            color: var(--erp-text-soft);
            font-size: 11px;
            font-weight: 500;
            box-shadow: none;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-mini-btn:hover,
        .finance-main-content .finance-page.fincore-dashboard-page .dash-btn:hover {
            background: var(--erp-surface-soft);
            border-color: var(--erp-line-strong);
            color: var(--erp-text);
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-chart-area {
            padding: 12px 14px 14px;
            min-height: 178px;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-line-chart,
        .finance-main-content .finance-page.fincore-dashboard-page .dash-cash-bars {
            height: 140px;
            border-bottom: 1px solid var(--erp-line);
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-chart-labels {
            color: var(--erp-muted);
            font-size: 10px;
            font-weight: 500;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-aging-layout {
            grid-template-columns: 128px minmax(0, 1fr);
            gap: 14px;
            padding: 14px;
            min-height: 198px;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-donut {
            width: 124px;
            height: 124px;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-donut::after {
            inset: 20px;
            background: var(--erp-surface);
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-donut span {
            color: var(--erp-text);
            font-size: 11px;
            font-weight: 600;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-list {
            max-height: 9.25rem;
            overflow-y: auto;
            padding-right: 4px;
            scrollbar-width: thin;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-row {
            color: var(--erp-muted);
            font-size: 11px;
            font-weight: 500;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-row strong {
            color: var(--erp-text);
            font-weight: 600;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-dot,
        .finance-main-content .finance-page.fincore-dashboard-page .dash-badge {
            border-radius: var(--erp-radius-xs);
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-module-grid {
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
            margin: 0;
            align-items: stretch;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-module-card {
            min-height: 116px;
            padding: 13px;
            border-radius: var(--erp-radius-md);
            border: 1px solid var(--erp-line);
            background: var(--erp-surface);
            box-shadow: var(--erp-shadow-sm);
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-module-card:hover {
            transform: translateY(-1px);
            border-color: var(--erp-line-strong);
            box-shadow: var(--erp-shadow-md);
            background: var(--erp-surface-soft);
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-module-card h3 {
            color: var(--erp-text);
            font-size: 12.5px;
            font-weight: 600;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-detail-panel {
            margin: 0;
            overflow: hidden;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-table-wrap {
            overflow-x: auto;
            padding: 12px 14px 14px;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-table th,
        .finance-main-content .finance-page.fincore-dashboard-page .dash-table td {
            border-bottom: 1px solid var(--erp-line);
            font-size: 11.5px;
            font-weight: 500;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-table th {
            background: var(--erp-surface-soft);
            color: var(--erp-muted);
            font-weight: 600;
        }

        .finance-main-content .finance-page.fincore-dashboard-page .dash-empty {
            color: var(--erp-muted);
            font-size: 12px;
            font-weight: 500;
            min-height: 88px;
        }

        @media (max-width: 1100px) {
            .finance-main-content .finance-page.fincore-dashboard-page .dash-dashboard-head {
                grid-template-columns: 1fr;
            }

            .finance-main-content .finance-page.fincore-dashboard-page .dash-period-card {
                max-width: none;
            }

            .finance-main-content .finance-page.fincore-dashboard-page .dash-graphs-grid,
            .finance-main-content .finance-page.fincore-dashboard-page .dash-module-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 700px) {
            .finance-main-content .finance-page.fincore-dashboard-page .dash-kpi-row,
            .finance-main-content .finance-page.fincore-dashboard-page .dash-graphs-grid,
            .finance-main-content .finance-page.fincore-dashboard-page .dash-module-grid,
            .finance-main-content .finance-page.fincore-dashboard-page .dash-aging-layout {
                grid-template-columns: 1fr !important;
            }

            .finance-main-content .finance-page.fincore-dashboard-page .dash-dashboard-head {
                padding: 16px;
            }
        }

</style>

    <div class="dash-toast" data-dash-toast></div>

    <header class="dash-dashboard-head">
        <div class="dash-dashboard-title">
            <h1>Finance Dashboard</h1>
            <p>Real-time overview of financial performance and key metrics.</p>
        </div>
        <div class="dash-period-card dash-card" data-dash-toolbar>
            <label for="dashPeriodSelect">Period</label>
            <select id="dashPeriodSelect" class="dash-select" data-dash-filter="period">
                <option value="today">Today</option>
                <option value="week">This Week</option>
                <option value="month" selected>This Month</option>
                <option value="year">This Year</option>
                <option value="custom">Custom Date</option>
            </select>
            <div class="dash-custom-date-wrap">
                <div class="dash-custom-date-field">
                    <label for="dashCustomFrom">From</label>
                    <input id="dashCustomFrom" class="dash-input" type="date" data-dash-filter="custom_from">
                </div>
                <div class="dash-custom-date-field">
                    <label for="dashCustomTo">To</label>
                    <input id="dashCustomTo" class="dash-input" type="date" data-dash-filter="custom_to">
                </div>
            </div>
        </div>
    </header>

    <div class="dash-kpi-row" data-dash-kpis>
        <div class="dash-empty dash-card">Loading dashboard KPIs...</div>
    </div>

    <article class="dash-card dash-detail-panel" hidden data-dash-detail-panel>
        <div class="dash-card-head">
            <div>
                <strong data-dash-detail-title>Details</strong>
                <span data-dash-detail-subtitle>Rows behind the selected KPI.</span>
            </div>
            <div class="dash-actions">
                <button class="dash-mini-btn" type="button" data-dash-action="close-detail">Close</button>
            </div>
        </div>
        <div data-dash-detail-body></div>
    </article>

    <div class="dash-graphs-grid">
        <article class="dash-card">
            <div class="dash-card-head">
                <div><strong>Profit Trend</strong><span>Net profit movement across active period.</span></div>
                <button class="dash-mini-btn" type="button" data-finance-route="financial-reports">Open</button>
            </div>
            <div class="dash-chart-area">
                <div class="dash-line-chart" data-dash-profit-chart></div>
                <div class="dash-chart-labels" data-dash-profit-labels></div>
            </div>
        </article>

        <article class="dash-card">
            <div class="dash-card-head">
                <div><strong>Cash Flow Trend</strong><span>Inflow, outflow and net movement.</span></div>
                <button class="dash-mini-btn" type="button" data-finance-route="banking-cash">Open</button>
            </div>
            <div class="dash-chart-area">
                <div class="dash-cash-bars" data-dash-cash-chart></div>
                <div class="dash-chart-labels" data-dash-cash-labels></div>
            </div>
        </article>

        <article class="dash-card">
            <div class="dash-card-head">
                <div><strong>Receivables Aging</strong><span data-dash-receivables-subtitle>Total outstanding.</span></div>
                <button class="dash-mini-btn" type="button" data-finance-route="accounts-receivable">View</button>
            </div>
            <div class="dash-aging-layout" data-dash-aging="receivables"></div>
        </article>

        <article class="dash-card">
            <div class="dash-card-head">
                <div><strong>Payables Aging</strong><span data-dash-payables-subtitle>Total payable.</span></div>
                <button class="dash-mini-btn" type="button" data-finance-route="accounts-payable">View</button>
            </div>
            <div class="dash-aging-layout" data-dash-aging="payables"></div>
        </article>
    </div>

    <div class="dash-module-grid" data-dash-modules></div>

    <script>
        (function () {
            'use strict';

            var root = document.currentScript ? document.currentScript.closest('[data-finance-dashboard-page]') : document.querySelector('[data-finance-dashboard-page]');
            if (!root || root.getAttribute('data-dash-ready') === '1') { return; }
            root.setAttribute('data-dash-ready', '1');

            var apiBase = <?php echo json_encode($dashApiBase); ?>;
            var authQuery = <?php echo json_encode($dashAuthQuery); ?>;

            function dashCssVar(name, fallback) {
                var styles = getComputedStyle(root);
                var value = (styles.getPropertyValue(name) || '').trim();
                return value || fallback;
            }

            var chartStrokePrimary = dashCssVar('--dash-purple', dashCssVar('--erp-primary', ''));
            var chartStrokeSecondary = dashCssVar('--erp-muted-2', dashCssVar('--erp-muted', ''));
            function getQueryValue(name, fallback) {
                try {
                    var params = new URLSearchParams(window.location.search || '');
                    return params.get(name) || fallback;
                } catch (e) {
                    return fallback;
                }
            }

            function shellAttr(name, fallback) {
                var body = document.body;
                if (!body) { return fallback; }
                var value = body.getAttribute(name);
                return value !== null && value !== '' ? value : fallback;
            }

            var state = {
                company_id: shellAttr('data-finance-company-id', getQueryValue('company_id', '1')),
                branch_id: shellAttr('data-finance-branch-id', getQueryValue('branch_id', '0')),
                period: getQueryValue('period', 'month'),
                custom_from: getQueryValue('custom_from', ''),
                custom_to: getQueryValue('custom_to', ''),
                active_metric: '',
                data: { companies: [], branches: [], kpis: [], charts: {}, aging: {}, modules: [] }
            };

            function syncShellContext() {
                state.company_id = shellAttr('data-finance-company-id', state.company_id || '1');
                state.branch_id = shellAttr('data-finance-branch-id', state.branch_id || '0');
            }

            function customRangeReady() {
                return state.period !== 'custom' || (state.custom_from !== '' && state.custom_to !== '');
            }

            function updatePeriodCard() {
                var toolbar = root.querySelector('[data-dash-toolbar]');
                if (toolbar) {
                    toolbar.classList.toggle('is-custom', state.period === 'custom');
                }
            }

            function renderPeriodHint() {
                var label = root.querySelector('[data-dash-toolbar] label');
                if (!label) {
                    return;
                }
                label.textContent = (state.data.summary && state.data.summary.period_fallback)
                    ? 'Period (latest available)'
                    : 'Period';
            }

            function withAuth(url) {
                if (!authQuery) { return url; }
                return url + (url.indexOf('?') === -1 ? '?' : '&') + authQuery;
            }

            function qs() {
                syncShellContext();
                var params = new URLSearchParams();
                params.set('company_id', state.company_id || '1');
                params.set('branch_id', state.branch_id || '0');
                params.set('period', state.period || 'month');
                if (state.period === 'custom') {
                    params.set('custom_from', state.custom_from || '');
                    params.set('custom_to', state.custom_to || '');
                }
                var fiscalYear = shellAttr('data-finance-fiscal-year', '');
                if (fiscalYear) {
                    params.set('fiscal_year', fiscalYear);
                }
                return params.toString();
            }

            function request(url) {
                var finalUrl = withAuth(url);

                return fetch(finalUrl, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                }).then(function (response) {
                    return response.text().then(function (text) {
                        var json = null;
                        var cleanText = String(text || '').trim();

                        if (!cleanText) {
                            throw new Error('Empty API response from ' + finalUrl + '. Check route/controller and Apache error log.');
                        }

                        try {
                            json = JSON.parse(cleanText);
                        } catch (e) {
                            throw new Error('API did not return JSON from ' + finalUrl + '. Response starts with: ' + cleanText.slice(0, 180));
                        }

                        if (!response.ok || !json.success) {
                            throw new Error(json.message || ('Request failed with HTTP ' + response.status));
                        }

                        return json;
                    });
                });
            }

            function loadData() {
                if (!customRangeReady()) {
                    renderFilters();
                    return;
                }

                root.querySelector('[data-dash-kpis]').setAttribute('aria-busy', 'true');

                request(apiBase + '/data?' + qs()).then(function (json) {
                    state.data = json.data || state.data;
                    if (!state.company_id && state.data.companies && state.data.companies[0]) {
                        state.company_id = String(state.data.companies[0].id);
                    }
                    render();
                }).catch(function (error) {
                    var message = error.message || 'Dashboard data failed to load.';
                    toast(message);
                    root.querySelector('[data-dash-kpis]').innerHTML = '<div class="dash-empty dash-card">' + escapeHtml(message) + '</div>';
                    root.querySelector('[data-dash-modules]').innerHTML = '<div class="dash-empty dash-card">Open this API directly to debug: ' + escapeHtml(apiBase + '/ping') + '</div>';
                });
            }

            function escapeHtml(value) {
                return String(value == null ? '' : value).replace(/[&<>"']/g, function (s) {
                    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[s]);
                });
            }

            function money(value, options) {
                options = options || {};
                value = Number(value || 0);
                var abs = Math.abs(value);
                var formatted;

                if (window.FinERP && typeof FinERP.formatMoney === 'function') {
                    formatted = FinERP.formatMoney(abs, Object.assign({ compact: true }, options));
                } else if (abs >= 10000000) {
                    formatted = 'â‚¹' + (abs / 10000000).toFixed(2) + ' Cr';
                } else if (abs >= 100000) {
                    formatted = 'â‚¹' + (abs / 100000).toFixed(2) + ' L';
                } else {
                    formatted = 'â‚¹' + abs.toLocaleString('en-IN');
                }

                if (value < 0) {
                    return '(' + formatted + ')';
                }

                return formatted;
            }

            function formatValue(value, type, metricKey) {
                if (type === 'money') {
                    return money(value);
                }
                if (type === 'percent') {
                    return Number(value || 0).toFixed(1) + '%';
                }
                return Number(value || 0).toLocaleString('en-IN');
            }

            function render() {
                renderFilters();
                renderPeriodHint();
                renderKpis();
                renderProfitChart();
                renderCashChart();
                renderAging('receivables');
                renderAging('payables');
                renderModules();
                initIcons();
            }

            function renderFilters() {
                var periodSelect = root.querySelector('[data-dash-filter="period"]');
                var customFrom = root.querySelector('[data-dash-filter="custom_from"]');
                var customTo = root.querySelector('[data-dash-filter="custom_to"]');

                if (periodSelect) { periodSelect.value = state.period || 'month'; }
                if (customFrom) { customFrom.value = state.custom_from || ''; }
                if (customTo) { customTo.value = state.custom_to || ''; }
                updatePeriodCard();
            }

            function renderKpis() {
                var host = root.querySelector('[data-dash-kpis]');
                if (host) {
                    host.removeAttribute('aria-busy');
                }

                var rows = (state.data.kpis || []).slice(0, 6);
                if (!rows.length) {
                    host.innerHTML = '<div class="dash-empty dash-card">No dashboard KPI data found for selected filters.</div>';
                    return;
                }

                host.innerHTML = rows.map(function (row) {
                    var cls = row.delta_direction === 'down' ? 'dash-down' : 'dash-up';
                    if (row.metric_key === 'net_profit' && Number(row.value) < 0) {
                        cls = 'dash-down';
                    }
                    return '<button class="dash-kpi-card ' + (state.active_metric === row.metric_key ? 'is-active' : '') + '" type="button" data-dash-action="kpi-detail" data-metric-key="' + escapeHtml(row.metric_key) + '" data-route="' + escapeHtml(row.route || '') + '">' +
                        '<span class="dash-kpi-icon ' + escapeHtml(row.color || 'purple') + '"><i data-lucide="' + escapeHtml(row.icon || 'bar-chart-3') + '"></i></span>' +
                        '<span class="dash-kpi-copy"><small>' + escapeHtml(row.label) + '</small><strong>' + escapeHtml(formatValue(row.value, row.type, row.metric_key)) + '</strong><span class="note ' + cls + '">' + escapeHtml(row.delta || row.note || '') + '</span></span>' +
                    '</button>';
                }).join('');
            }

            function renderProfitChart() {
                var points = (state.data.charts && state.data.charts.profit_trend) ? state.data.charts.profit_trend : [];
                var chart = root.querySelector('[data-dash-profit-chart]');
                var labels = root.querySelector('[data-dash-profit-labels]');
                if (!points.length) { chart.innerHTML = '<div class="dash-empty">No profit trend data.</div>'; labels.innerHTML = ''; return; }

                var max = Math.max.apply(null, points.map(function (p) { return Math.max(Number(p.primary || 0), Number(p.secondary || 0)); })) || 1;
                var w = 520;
                var h = 112;

                if (points.length === 1) {
                    var single = points[0];
                    var revHeight = Math.max(12, Math.round((Number(single.primary || 0) / max) * (h - 16)));
                    var expHeight = Math.max(12, Math.round((Number(single.secondary || 0) / max) * (h - 16)));
                    chart.innerHTML = '<div class="dash-single-chart">' +
                        '<span class="dash-single-bar revenue" style="height:' + revHeight + 'px" title="Revenue"></span>' +
                        '<span class="dash-single-bar expense" style="height:' + expHeight + 'px" title="Expenses"></span>' +
                    '</div>';
                    labels.innerHTML = points.map(function (p) { return '<span>' + escapeHtml(p.label) + '</span>'; }).join('');
                    return;
                }

                var primary = points.map(function (p, i) {
                    var x = points.length === 1 ? 0 : Math.round((i / (points.length - 1)) * w);
                    var y = Math.max(8, h - Math.round((Number(p.primary || 0) / max) * (h - 16)));
                    return x + ',' + y;
                }).join(' ');
                var secondary = points.map(function (p, i) {
                    var x = points.length === 1 ? 0 : Math.round((i / (points.length - 1)) * w);
                    var y = Math.max(8, h - Math.round((Number(p.secondary || 0) / max) * (h - 16)));
                    return x + ',' + y;
                }).join(' ');
                chart.innerHTML = '<svg viewBox="0 0 520 130" preserveAspectRatio="none"><polyline points="' + primary + '" fill="none" stroke="' + chartStrokePrimary + '" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/><polyline points="' + secondary + '" fill="none" stroke="' + chartStrokeSecondary + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
                labels.innerHTML = points.map(function (p) { return '<span>' + escapeHtml(p.label) + '</span>'; }).join('');
            }

            function renderCashChart() {
                var points = (state.data.charts && state.data.charts.cash_flow) ? state.data.charts.cash_flow : [];
                var chart = root.querySelector('[data-dash-cash-chart]');
                var labels = root.querySelector('[data-dash-cash-labels]');
                if (!points.length) { chart.innerHTML = '<div class="dash-empty">No cash flow data.</div>'; labels.innerHTML = ''; return; }

                var max = Math.max.apply(null, points.map(function (p) { return Math.max(Number(p.primary || 0), Number(p.secondary || 0), Math.abs(Number(p.tertiary || 0))); })) || 1;
                chart.innerHTML = points.map(function (p) {
                    return '<div class="dash-cash-bar">' +
                        '<span class="inflow" style="height:' + barHeight(p.primary, max) + 'px"></span>' +
                        '<span class="outflow" style="height:' + barHeight(p.secondary, max) + 'px"></span>' +
                        '<span class="net" style="height:' + barHeight(Math.abs(Number(p.tertiary || 0)), max) + 'px"></span>' +
                    '</div>';
                }).join('');
                labels.innerHTML = points.map(function (p) { return '<span>' + escapeHtml(p.label) + '</span>'; }).join('');
            }

            function barHeight(value, max) {
                return Math.max(8, Math.round((Number(value || 0) / max) * 96));
            }

            function renderAging(key) {
                var item = state.data.aging && state.data.aging[key] ? state.data.aging[key] : { total: 0, buckets: [] };
                var el = root.querySelector('[data-dash-aging="' + key + '"]');
                var subtitle = root.querySelector(key === 'receivables' ? '[data-dash-receivables-subtitle]' : '[data-dash-payables-subtitle]');
                subtitle.textContent = (key === 'receivables' ? 'Total outstanding ' : 'Total payable ') + money(item.total || 0) + '.';

                if (!item.buckets || !item.buckets.length) {
                    el.innerHTML = '<div class="dash-empty">No aging data.</div>';
                    return;
                }

                el.innerHTML = '<div class="dash-donut"><span>' + escapeHtml(money(item.total || 0)) + '<br>Total</span></div>' +
                    '<div class="dash-list">' + item.buckets.map(function (bucket) {
                        return '<div class="dash-row"><span><i class="dash-dot ' + escapeHtml(bucket.color || 'blue') + '"></i>' + escapeHtml(bucket.label) + '</span><span class="dash-aging-values"><strong>' + escapeHtml(money(bucket.amount || 0)) + '</strong><strong>' + Number(bucket.percentage || 0).toFixed(1) + '%</strong></span></div>';
                    }).join('') + '</div>';
            }

            function renderModules() {
                var modules = state.data.modules || [];
                if (!modules.length) {
                    root.querySelector('[data-dash-modules]').innerHTML = '<div class="dash-empty dash-card">No module cards found.</div>';
                    return;
                }

                root.querySelector('[data-dash-modules]').innerHTML = modules.map(function (card) {
                    return '<button class="dash-module-card" type="button" data-finance-route="' + escapeHtml(card.route || '') + '">' +
                        '<h3>' + escapeHtml(card.title) + '</h3>' +
                        (card.metrics || []).map(function (m) {
                            return '<div class="dash-row"><span>' + escapeHtml(m.label || '') + '</span><strong>' + escapeHtml(formatValue(m.value, m.type)) + '</strong></div>';
                        }).join('') +
                    '</button>';
                }).join('');
            }

            function showDetail(metricKey) {
                state.active_metric = metricKey;
                renderKpis();
                request(apiBase + '/details?' + qs() + '&metric=' + encodeURIComponent(metricKey)).then(function (json) {
                    var detail = json.data || { rows: [] };
                    var panel = root.querySelector('[data-dash-detail-panel]');
                    root.querySelector('[data-dash-detail-title]').textContent = detail.title || 'Dashboard Details';
                    root.querySelector('[data-dash-detail-subtitle]').textContent = 'DB rows used for this KPI card.';
                    renderDetailRows(detail.rows || []);
                    panel.hidden = false;
                    panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    initIcons();
                }).catch(function (error) { toast(error.message); });
            }

            function renderDetailRows(rows) {
                var body = root.querySelector('[data-dash-detail-body]');
                if (!rows.length) { body.innerHTML = '<div class="dash-empty">No detail rows found for this KPI.</div>'; return; }
                body.innerHTML = '<div class="dash-table-wrap"><table class="dash-table"><thead><tr><th>Date</th><th>Reference</th><th>Title</th><th>Source</th><th>Party</th><th>Amount</th><th>Status</th><th>Action</th></tr></thead><tbody>' + rows.map(function (row) {
                    return '<tr>' +
                        '<td>' + escapeHtml(row.record_date || '-') + '</td>' +
                        '<td>' + escapeHtml(row.reference_no || '-') + '</td>' +
                        '<td><strong>' + escapeHtml(row.title || '-') + '</strong></td>' +
                        '<td>' + escapeHtml(row.source_module || '-') + '</td>' +
                        '<td>' + escapeHtml(row.party_name || '-') + '</td>' +
                        '<td>' + escapeHtml(money(row.amount || 0)) + '</td>' +
                        '<td><span class="dash-badge ' + statusClass(row.status) + '">' + escapeHtml(row.status || '-') + '</span></td>' +
                        '<td><button class="dash-mini-btn" type="button" data-finance-route="' + escapeHtml(row.route_key || '') + '">Open</button></td>' +
                    '</tr>';
                }).join('') + '</tbody></table></div>';
            }

            function statusClass(value) {
                value = String(value || '').toLowerCase();
                if (/paid|posted|approved|received|active|closed/.test(value)) { return 'green'; }
                if (/pending|review|draft|open/.test(value)) { return 'orange'; }
                if (/overdue|failed|overrun|rejected/.test(value)) { return 'red'; }
                return '';
            }

            function exportCsv() {
                var rows = state.data.kpis || [];
                var csv = 'Metric,Value,Type,Delta,Route\n' + rows.map(function (r) {
                    return [r.label, r.value, r.type, r.delta, r.route].map(function (v) {
                        return '"' + String(v == null ? '' : v).replace(/"/g, '""') + '"';
                    }).join(',');
                }).join('\n');
                var blob = new Blob([csv], { type: 'text/csv' });
                var a = document.createElement('a');
                a.href = URL.createObjectURL(blob);
                a.download = 'finance-dashboard-kpis.csv';
                document.body.appendChild(a);
                a.click();
                a.remove();
                toast('Dashboard KPI CSV exported.');
            }

            function toast(message) {
                var el = root.querySelector('[data-dash-toast]');
                el.textContent = message;
                el.classList.add('is-visible');
                window.clearTimeout(toast._timer);
                toast._timer = window.setTimeout(function () { el.classList.remove('is-visible'); }, 2600);
            }

            function initIcons() {
                if (window.lucide) { window.lucide.createIcons(); }
            }

            root.addEventListener('change', function (event) {
                var field = event.target.getAttribute('data-dash-filter');
                if (!field) { return; }
                state[field] = event.target.value || '';
                updatePeriodCard();
                if (!customRangeReady()) {
                    renderFilters();
                    return;
                }
                loadData();
            });

            window.addEventListener('finance:context-changed', function () {
                syncShellContext();
                loadData();
            });

            root.addEventListener('click', function (event) {
                var btn = event.target.closest('[data-dash-action]');
                if (!btn || !root.contains(btn)) { return; }
                var action = btn.getAttribute('data-dash-action');
                if (action === 'refresh') { loadData(); }
                if (action === 'export') { exportCsv(); }
                if (action === 'close-detail') {
                    state.active_metric = '';
                    root.querySelector('[data-dash-detail-panel]').hidden = true;
                    renderKpis();
                    initIcons();
                }
                if (action === 'kpi-detail') { showDetail(btn.getAttribute('data-metric-key')); }
            });

            loadData();
        }());
    </script>
</section>
