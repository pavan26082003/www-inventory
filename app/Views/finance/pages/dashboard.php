<?php
$dashApiBase = function_exists('site_url') ? site_url('finance/dashboard') : '/index.php/finance/dashboard';
$dashApiPath = parse_url($dashApiBase, PHP_URL_PATH);
if (is_string($dashApiPath) && $dashApiPath !== '') {
    $dashApiBase = $dashApiPath;
}
$dashAuthQuery = isset($finance_auth_query) ? (string) $finance_auth_query : '';
?>
<section class="finance-page fincore-dashboard-page" data-finance-dashboard-page>
    <style>
        .fincore-dashboard-page {
            --dash-card: var(--erp-surface, #ffffff);
            --dash-soft: var(--erp-surface-soft, #f8f9fa);
            --dash-text: var(--erp-text, #202124);
            --dash-muted: var(--erp-muted, #5f6368);
            --dash-line: var(--erp-line, #e0e0e0);
            --dash-blue: var(--erp-info, #68baea);
            --dash-blue-soft: var(--erp-info-soft, #e8f0fe);
            --dash-blue-line: var(--erp-primary-border, #a8c7fa);
            --dash-green: var(--erp-success, #137333);
            --dash-orange: var(--erp-warning, #8d6605);
            --dash-red: var(--erp-danger, #b3261e);
            --dash-purple: var(--erp-primary, #537D96);
            width: 100%;
            max-width: none;
            min-width: 0;
            color: var(--dash-text);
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
            border-radius: 18px;
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.055);
            min-width: 0;
        }
        .dash-toolbar {
            display: grid;
            grid-template-columns: minmax(220px, 1.1fr) repeat(5, minmax(126px, .68fr)) auto;
            gap: 8px;
            align-items: center;
            margin-bottom: 12px;
            padding: 10px;
            background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
        }
        .dash-toolbar.is-custom {
            grid-template-columns: minmax(220px, 1.1fr) repeat(5, minmax(126px, .68fr)) repeat(2, minmax(126px, .6fr)) auto;
        }
        .dash-select,
        .dash-input {
            width: 100%;
            min-height: 36px;
            border: 1px solid var(--dash-line);
            border-radius: 11px;
            background: #fff;
            color: var(--dash-text);
            outline: none;
            padding: 8px 10px;
            font-size: 11px;
            font-weight: 650;
        }
        .dash-btn,
        .dash-mini-btn {
            min-height: 36px;
            border: 1px solid var(--dash-line);
            background: #fff;
            color: var(--dash-text);
            border-radius: 11px;
            padding: 8px 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            font-size: 11px;
            font-weight: 750;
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
            grid-template-columns: repeat(7, minmax(0, 1fr));
            gap: 8px;
            margin-bottom: 12px;
        }
        .dash-kpi-card {
            min-height: 82px;
            border: 1px solid var(--dash-line);
            background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
            border-radius: 15px;
            padding: 10px;
            display: grid;
            grid-template-columns: 32px minmax(0, 1fr);
            gap: 8px;
            align-items: center;
            text-align: left;
            box-shadow: 0 6px 16px rgba(15, 23, 42, 0.05);
            transition: .18s ease;
        }
        .dash-kpi-card:hover,
        .dash-kpi-card.is-active {
            transform: translateY(-1px);
            border-color: var(--dash-blue-line);
            box-shadow: 0 12px 28px rgba(37, 99, 235, .10);
        }
        .dash-kpi-icon {
            width: 32px;
            height: 32px;
            border-radius: 11px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .dash-kpi-icon svg { width: 16px; height: 16px; }
        .dash-kpi-icon.blue { background: var(--dash-blue-soft); color: var(--dash-blue); }
        .dash-kpi-icon.green { background: rgba(5, 150, 105, .10); color: var(--dash-green); }
        .dash-kpi-icon.orange { background: rgba(217, 119, 6, .12); color: var(--dash-orange); }
        .dash-kpi-icon.red { background: rgba(220, 38, 38, .10); color: var(--dash-red); }
        .dash-kpi-icon.purple { background: rgba(83, 125, 150, .10); color: var(--dash-purple); }
        .dash-kpi-card small {
            display: block;
            color: #475569;
            font-size: 9px;
            font-weight: 750;
            line-height: 1.1;
            margin-bottom: 4px;
        }
        .dash-kpi-card strong {
            display: block;
            color: #061329;
            font-size: 13px;
            font-weight: 750;
            line-height: 1.08;
            letter-spacing: -.02em;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .dash-kpi-card span.note {
            display: block;
            margin-top: 4px;
            color: var(--dash-muted);
            font-size: 8.5px;
            line-height: 1.1;
            font-weight: 700;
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
            color: #061329;
            font-size: 13px;
            font-weight: 750;
        }
        .dash-card-head span {
            display: block;
            margin-top: 4px;
            color: var(--dash-muted);
            font-size: 11px;
            font-weight: 600;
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
            font-weight: 650;
            white-space: nowrap;
        }
        .dash-table th {
            background: var(--dash-soft);
            color: #475569;
            font-weight: 800;
        }
        .dash-badge {
            display: inline-flex;
            align-items: center;
            border-radius: 999px;
            padding: 4px 9px;
            font-size: 10.5px;
            font-weight: 750;
            background: var(--dash-blue-soft);
            color: var(--dash-blue);
        }
        .dash-badge.green { background: #ecfdf5; color: var(--dash-green); }
        .dash-badge.orange { background: #fff7ed; color: var(--dash-orange); }
        .dash-badge.red { background: #fef2f2; color: var(--dash-red); }
        .dash-graphs-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 12px;
        }
        .dash-chart-area { padding: 12px 15px 15px; min-height: 188px; }
        .dash-line-chart { height: 142px; border-bottom: 1px solid var(--dash-line); }
        .dash-line-chart svg { width: 100%; height: 100%; display: block; }
        .dash-chart-labels {
            display: grid;
            grid-auto-flow: column;
            justify-content: space-between;
            color: var(--dash-muted);
            font-size: 10px;
            font-weight: 700;
            margin-top: 8px;
        }
        .dash-cash-bars {
            height: 142px;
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
            border-radius: 999px 999px 0 0;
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
            border-radius: 10px 10px 4px 4px;
            min-height: 12px;
        }

        .dash-single-bar.revenue { background: #537D96; }
        .dash-single-bar.expense { background: #a8c7fa; }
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
            background: #fff;
        }
        .dash-donut span {
            position: relative;
            z-index: 1;
            color: #061329;
            text-align: center;
            font-size: 12px;
            font-weight: 800;
            line-height: 1.25;
        }
        .dash-list { display: grid; gap: 9px; }
        .dash-row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 10px;
            color: #334155;
            font-size: 11px;
            font-weight: 650;
        }
        .dash-row strong { color: #061329; font-weight: 800; }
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
            background: #fff;
            border-radius: 18px;
            padding: 15px;
            text-align: left;
            box-shadow: 0 10px 28px rgba(15, 23, 42, .055);
            transition: .18s ease;
        }
        .dash-module-card:hover {
            transform: translateY(-1px);
            border-color: var(--dash-blue-line);
            box-shadow: 0 14px 32px rgba(37, 99, 235, .10);
        }
        .dash-module-card h3 {
            margin: 0 0 12px;
            color: #061329;
            font-size: 13px;
            font-weight: 800;
        }
        .dash-empty {
            padding: 22px 14px;
            text-align: center;
            color: var(--dash-muted);
            font-size: 12px;
            font-weight: 650;
        }
        .dash-toast {
            position: fixed;
            right: 22px;
            bottom: 22px;
            z-index: 100;
            display: none;
            max-width: min(360px, calc(100vw - 44px));
            border: 1px solid var(--dash-blue-line);
            background: #fff;
            color: var(--dash-text);
            border-radius: 15px;
            box-shadow: 0 18px 50px rgba(15, 23, 42, .16);
            padding: 11px 13px;
            font-size: 12px;
            font-weight: 750;
        }
        .dash-toast.is-visible { display: block; }
        @media (max-width: 1320px) {
            .dash-kpi-row { grid-template-columns: repeat(4, minmax(0, 1fr)); }
            .dash-module-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 980px) {
            .dash-toolbar,
            .dash-toolbar.is-custom { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .dash-graphs-grid { grid-template-columns: 1fr; }
            .dash-kpi-row { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 620px) {
            .dash-toolbar,
            .dash-toolbar.is-custom,
            .dash-kpi-row,
            .dash-module-grid,
            .dash-aging-layout { grid-template-columns: 1fr; }
            .dash-kpi-card strong { white-space: normal; }
        }
    

/* =========================================================
   THEMEFORGE FINANCE PAGE OVERRIDES
   Match ThemeForge UI. Colors must come from global.css tokens.
========================================================= */
.finance-page,
.fin-reports-page,
.fin-requests-page {
    color: var(--erp-text) !important;
    font-family: "Outfit", ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif !important;
}
.finance-page *, .fin-reports-page *, .fin-requests-page * { box-sizing: border-box; }
.finance-page h1, .finance-page h2, .finance-page h3,
.fin-reports-page h1, .fin-reports-page h2, .fin-reports-page h3,
.fin-requests-page h1, .fin-requests-page h2, .fin-requests-page h3 { font-weight: 600 !important; letter-spacing: -0.01em !important; color: var(--erp-text) !important; }

/* Header/title cards */
.dash-hero,
.fc-company-top,
.gl-page-head,
.vc-head,
.ap-head,
.ar-head,
.bc-head,
.as-head,
.inv-head,
.tx-head,
.pay-head,
.fr-hero,
.set-hero,
.rp-hero,
.fin-reports-hero,
.fin-reports-head {
    background: var(--erp-surface) !important;
    border: 1px solid var(--erp-line) !important;
    border-radius: var(--erp-radius-md) !important;
    box-shadow: var(--erp-shadow-sm) !important;
    padding: 20px 22px !important;
    display: flex !important;
    align-items: flex-start !important;
    justify-content: space-between !important;
    gap: 16px !important;
    margin-bottom: 14px !important;
}
.dash-hero h1,
.fc-company-title h1,
.gl-page-head h1,
.vc-title h1,
.ap-title h1,
.ar-title h1,
.bc-title h1,
.as-title h1,
.inv-title h1,
.tx-title h1,
.pay-title h1,
.fr-hero h1,
.set-title h1,
.rp-title h1,
.fin-reports-hero h1,
.fin-reports-head h1,
.fin-reports-title h1 {
    margin: 8px 0 4px !important;
    font-size: 26px !important;
    line-height: 1.1 !important;
    font-weight: 600 !important;
    color: var(--erp-text) !important;
}
.dash-hero p,
.fc-company-title p,
.gl-page-head p,
.vc-title p,
.ap-title p,
.ar-title p,
.bc-title p,
.as-title p,
.inv-title p,
.tx-title p,
.pay-title p,
.fr-hero p,
.set-title p,
.rp-title p,
.fin-reports-hero p,
.fin-reports-title p {
    margin: 0 !important;
    font-size: 13.5px !important;
    color: var(--erp-muted) !important;
    font-weight: 400 !important;
}

/* Badges/pills */
.dash-pill, .fc-company-pill, .gl-badge, .vc-badge, .ap-badge, .ar-badge,
.bc-badge, .as-badge, .inv-badge, .tx-badge, .pay-badge, .fr-badge,
.set-badge, .rp-badge, .fin-reports-badge, .fin-report-badge,
[class*="badge"], [class*="pill"] {
    border-radius: 999px !important;
    font-size: 11px !important;
    font-weight: 550 !important;
    padding: 2px 8px !important;
    border: 1px solid var(--erp-primary-border) !important;
    background: var(--erp-primary-soft) !important;
    color: var(--erp-primary) !important;
}

/* Action buttons */
.dash-btn, .dash-primary-btn,
.fc-company-btn,
.gl-btn, .gl-primary-btn,
.vc-btn, .vc-primary,
.ap-btn, .ap-primary,
.ar-btn, .ar-primary,
.bc-btn, .bc-primary,
.as-btn, .as-primary,
.inv-btn, .inv-primary,
.tx-btn, .tx-primary,
.pay-btn, .pay-primary,
.fr-btn, .fr-primary,
.set-btn, .set-primary,
.rp-btn, .rp-primary,
.fin-report-btn,
button[class*="btn"], a[class*="btn"] {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 6px !important;
    min-height: 34px !important;
    padding: 7px 12px !important;
    border-radius: var(--erp-radius-sm) !important;
    border: 1px solid var(--erp-control-border) !important;
    background: var(--erp-surface) !important;
    color: var(--erp-text) !important;
    font-size: 13px !important;
    font-weight: 550 !important;
    box-shadow: none !important;
}
.dash-primary-btn, .gl-primary-btn, .vc-primary, .ap-primary, .ar-primary, .bc-primary,
.as-primary, .inv-primary, .tx-primary, .pay-primary, .fr-primary, .set-primary, .rp-primary,
button[class*="primary"], a[class*="primary"] {
    background: var(--erp-primary) !important;
    color: var(--erp-primary-foreground) !important;
    border-color: var(--erp-primary) !important;
}
button[class*="btn"]:hover, a[class*="btn"]:hover { background: var(--erp-surface-hover) !important; }
button[class*="primary"]:hover, a[class*="primary"]:hover { background: var(--erp-primary-hover) !important; border-color: var(--erp-primary-hover) !important; }
button svg, a svg { width: 16px !important; height: 16px !important; }

/* KPI cards: ThemeForge style, one row desktop, max five visible. */
.dash-kpi-row,
.gl-kpi-row,
.vc-kpi-row,
.ap-kpi-row,
.ar-kpi-row,
.bc-kpi-row,
.as-kpi-row,
.inv-kpi-row,
.tx-kpi-row,
.pay-kpi-row,
.fin-reports-kpis {
    display: grid !important;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 188px), 1fr)) !important;
    gap: 12px !important;
    margin: 0 0 14px !important;
    width: 100% !important;
}
.dash-kpi-row > *:nth-child(n+6),
.gl-kpi-row > *:nth-child(n+6),
.vc-kpi-row > *:nth-child(n+6),
.ap-kpi-row > *:nth-child(n+6),
.ar-kpi-row > *:nth-child(n+6),
.bc-kpi-row > *:nth-child(n+6),
.as-kpi-row > *:nth-child(n+6),
.inv-kpi-row > *:nth-child(n+6),
.tx-kpi-row > *:nth-child(n+6),
.pay-kpi-row > *:nth-child(n+6),
.fin-reports-kpis > *:nth-child(n+6) { display: flex !important; }
.dash-kpi-card,
.gl-kpi,
.vc-kpi,
.ap-kpi,
.ar-kpi,
.bc-kpi,
.as-kpi,
.inv-kpi,
.tx-kpi,
.pay-kpi,
.fin-report-kpi-card {
    display: flex !important;
    flex-direction: column !important;
    align-items: flex-start !important;
    gap: 0 !important;
    min-height: 108px !important;
    padding: 16px 18px 14px !important;
    overflow: hidden !important;
    text-align: left !important;
    grid-template-columns: none !important;
    background: var(--erp-surface) !important;
    border: 1px solid var(--erp-line) !important;
    border-radius: 12px !important;
    box-shadow: none !important;
}
.vc-kpi::after, .fin-report-kpi-card::after { display: none !important; }
.dash-kpi-icon, .gl-kpi-icon, .vc-kpi span i, .ap-kpi-icon, .ar-kpi-icon,
.bc-kpi-icon, .as-kpi-icon, .inv-kpi-icon, .tx-kpi-icon, .pay-kpi-icon, .fin-report-kpi-icon {
    display: none !important;
}
.dash-kpi-icon svg, .gl-kpi-icon svg, .ap-kpi-icon svg, .ar-kpi-icon svg,
.bc-kpi-icon svg, .as-kpi-icon svg, .inv-kpi-icon svg, .tx-kpi-icon svg, .pay-kpi-icon svg, .fin-report-kpi-icon svg { width: 18px !important; height: 18px !important; }
.dash-kpi-card small, .gl-kpi small, .vc-kpi span, .ap-kpi small, .ar-kpi small,
.bc-kpi-title, .as-kpi-title, .inv-kpi-title, .tx-kpi-title, .pay-kpi small, .fin-report-kpi-label {
    display: block !important;
    color: var(--erp-muted) !important;
    font-size: 11px !important;
    line-height: 1.2 !important;
    font-weight: 600 !important;
    text-transform: uppercase !important;
    letter-spacing: .04em !important;
    margin: 0 0 4px !important;
}
.dash-kpi-card strong, .gl-kpi strong, .vc-kpi strong, .ap-kpi strong, .ar-kpi strong,
.bc-kpi-value, .as-kpi-value, .inv-kpi-value, .tx-kpi-value, .pay-kpi strong, .fin-report-kpi-value {
    display: block !important;
    color: var(--erp-text) !important;
    font-size: clamp(18px, max(14cqi, calc(var(--kpi-cw, 200px) * 0.145)), 36px) !important;
    line-height: 1.05 !important;
    font-weight: 700 !important;
    letter-spacing: -0.02em !important;
    white-space: nowrap !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
    margin: 0 !important;
}
.dash-kpi-card span.note, .gl-kpi span span, .vc-kpi small, .ap-kpi span, .ar-kpi span,
.bc-kpi-note, .as-kpi-note, .inv-kpi-note, .tx-kpi-note, .pay-kpi span, .fin-report-kpi-change {
    display: block !important;
    color: var(--erp-muted) !important;
    font-size: 12px !important;
    font-weight: 400 !important;
    line-height: 1.3 !important;
    margin-top: 2px !important;
    background: transparent !important;
    border: 0 !important;
    padding: 0 !important;
}

/* Cards / sections / charts */
.dash-card, .fc-company-table-card, .gl-card, .gl-detail-card, .gl-side-card,
.vc-card, .ap-card, .ar-card, .ar-analytics-card, .bc-card, .bc-main-card,
.as-card, .as-main-card, .inv-card, .inv-main-card, .tx-card, .tx-main-card,
.pay-card, .pay-chart-card, .fr-card, .fr-table-card, .fin-report-chart-card,
.fin-report-card, .set-card, .set-notification-card, .rp-card, .rp-tabs-card {
    background: var(--erp-surface) !important;
    border: 1px solid var(--erp-line) !important;
    border-radius: var(--erp-radius-md) !important;
    box-shadow: var(--erp-shadow-sm) !important;
    overflow: hidden !important;
}
.dash-card-head, .fc-company-table-head, .gl-panel-head, .ap-panel-head, .ar-panel-head,
.bc-section-head, .as-section-head, .inv-section-head, .tx-section-head, .pay-panel-head,
.fr-table-head, .fin-report-section-head, .set-section-head, .rp-panel-head, .rp-role-head {
    border-bottom: 1px solid var(--erp-line) !important;
    background: var(--erp-surface) !important;
    padding: 14px 16px !important;
}
.dash-card-head strong, .fc-company-table-title strong, .gl-panel-head strong,
.ap-panel-head strong, .ar-panel-head strong, .bc-section-head strong, .as-section-head strong,
.inv-section-head strong, .tx-section-head strong, .pay-panel-head strong, .fr-table-head strong,
.fin-report-section-head strong, .set-section-head strong, .rp-panel-head strong {
    color: var(--erp-text) !important;
    font-size: 15px !important;
    font-weight: 600 !important;
}

/* Tabs */
.fc-company-tabs, .gl-tabs, .vc-tabs, .ap-tabs, .ar-tabs, .bc-tabs, .as-tabs,
.inv-tabs, .tx-tabs, .pay-tabs, .fr-tabs, .fr-table-tabs, .rp-tabs, .set-tabs {
    background: var(--erp-surface) !important;
    border: 1px solid var(--erp-line) !important;
    border-radius: var(--erp-radius-md) !important;
    box-shadow: var(--erp-shadow-sm) !important;
    padding: 6px !important;
    display: flex !important;
    align-items: center !important;
    gap: 4px !important;
    overflow-x: auto !important;
    margin-bottom: 12px !important;
}
.fc-company-tabs button, .gl-tab, .vc-tab, .ap-tab, .ar-tab, .bc-tab, .as-tab,
.inv-tab, .tx-tab, .pay-tab, .fr-tab, .rp-tab, .set-tab,
button[class*="tab"] {
    padding: 6px 12px !important;
    border-radius: var(--erp-radius-sm) !important;
    border: 1px solid transparent !important;
    background: transparent !important;
    color: var(--erp-muted) !important;
    font-size: 13px !important;
    font-weight: 550 !important;
    white-space: nowrap !important;
    box-shadow: none !important;
}
.fc-company-tabs button.is-active, .gl-tab.is-active, .vc-tab.is-active, .ap-tab.is-active, .ar-tab.is-active,
.bc-tab.is-active, .as-tab.is-active, .inv-tab.is-active, .tx-tab.is-active, .pay-tab.is-active,
.fr-tab.is-active, .rp-tab.is-active, .set-tab.is-active,
button[class*="tab"].is-active,
button[class*="tab"][aria-selected="true"] {
    background: var(--erp-primary-soft) !important;
    color: var(--erp-primary) !important;
    border-color: var(--erp-primary-border) !important;
}

/* Filter/search bars */
.dash-toolbar, .fc-company-toolbar, .gl-filters, .vc-filters, .ap-filters, .ar-filters,
.bc-filters, .bc-toolbar, .as-filters, .as-toolbar, .inv-filters, .inv-toolbar,
.tx-filters, .tx-toolbar, .pay-filters, .pay-toolbar, .fr-filter-card, .set-toolbar {
    background: var(--erp-surface) !important;
    border: 1px solid var(--erp-line) !important;
    border-radius: var(--erp-radius-md) !important;
    box-shadow: var(--erp-shadow-sm) !important;
    padding: 12px !important;
    margin-bottom: 12px !important;
    display: flex !important;
    flex-wrap: wrap !important;
    align-items: center !important;
    gap: 8px !important;
}
input, select, textarea,
.fc-company-input, .fc-company-select, .gl-field, .vc-field, .ap-field, .ar-field,
.bc-field, .as-field, .inv-field, .tx-field, .pay-field, .fr-field, .set-input, .set-select {
    background: var(--erp-surface) !important;
    border: 1px solid var(--erp-control-border) !important;
    border-radius: var(--erp-radius-sm) !important;
    color: var(--erp-text) !important;
    font-size: 13px !important;
    min-height: 34px !important;
    padding: 7px 10px !important;
    outline: none !important;
}
input:focus, select:focus, textarea:focus { border-color: var(--erp-primary) !important; box-shadow: 0 0 0 3px var(--erp-primary-soft) !important; }

/* Tables */
.dash-table-wrap, .fc-company-table-wrap, .gl-table-wrap, .vc-table-wrap, .ap-table-wrap,
.ar-table-wrap, .bc-table-wrap, .as-table-wrap, .inv-table-wrap, .tx-table-wrap,
.pay-table-wrap, .fr-table-wrap, .fin-report-table-wrap, .rp-table-wrap, .set-table-wrap {
    width: 100% !important;
    overflow-x: auto !important;
    border: 0 !important;
    padding: 0 !important;
}
.dash-table, .fc-company-table, .gl-table, .vc-table, .ap-table, .ar-table,
.bc-table, .as-table, .inv-table, .tx-table, .pay-table, .fr-table,
.fin-report-main-table, .fin-report-mini-table, .rp-table, .set-table,
table[class*="table"] {
    width: 100% !important;
    border-collapse: separate !important;
    border-spacing: 0 !important;
    font-size: 13px !important;
}
.dash-table th, .fc-company-table th, .gl-table th, .vc-table th, .ap-table th, .ar-table th,
.bc-table th, .as-table th, .inv-table th, .tx-table th, .pay-table th, .fr-table th,
.fin-report-main-table th, .fin-report-mini-table th, .rp-table th, .set-table th,
table[class*="table"] th {
    background: var(--erp-surface-soft) !important;
    color: var(--erp-muted) !important;
    font-size: 11px !important;
    font-weight: 550 !important;
    text-transform: uppercase !important;
    letter-spacing: .04em !important;
    text-align: left !important;
    padding: 10px 14px !important;
    border-bottom: 1px solid var(--erp-line) !important;
    white-space: nowrap !important;
}
.dash-table td, .fc-company-table td, .gl-table td, .vc-table td, .ap-table td, .ar-table td,
.bc-table td, .as-table td, .inv-table td, .tx-table td, .pay-table td, .fr-table td,
.fin-report-main-table td, .fin-report-mini-table td, .rp-table td, .set-table td,
table[class*="table"] td {
    color: var(--erp-text) !important;
    font-size: 13px !important;
    font-weight: 400 !important;
    padding: 12px 14px !important;
    border-bottom: 1px solid var(--erp-line) !important;
    background: transparent !important;
}
table[class*="table"] tr:hover td { background: var(--erp-surface-hover) !important; }

/* Status chips */
[class*="chip"], [class*="status"], [class*="badge"] {
    border-radius: 999px !important;
    font-weight: 550 !important;
}

/* Charts should be optional, compact and theme-driven. */
.dash-chart-area, .bc-chart, .as-chart, .inv-chart, .tx-chart, .pay-chart-bars,
.fin-report-chart-body {
    background: var(--erp-surface) !important;
    border-color: var(--erp-line) !important;
    color: var(--erp-text) !important;
}
.dash-chart-area *, .bc-chart *, .as-chart *, .inv-chart *, .tx-chart *, .pay-chart-bars *, .fin-report-chart-body * { color: inherit; }

/* No KPI/dashboard cards on config/setup-only pages. */
.fincore-settings-page .set-kpi-row,
.fincore-rp-page .rp-kpis,
.fc-company-page .fc-company-summary { display: none !important; }

@media (max-width: 1280px) {
  .dash-kpi-row, .gl-kpi-row, .vc-kpi-row, .ap-kpi-row, .ar-kpi-row, .bc-kpi-row,
  .as-kpi-row, .inv-kpi-row, .tx-kpi-row, .pay-kpi-row, .fin-reports-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)) !important; }
}
@media (max-width: 760px) {
  .dash-hero, .fc-company-top, .gl-page-head, .vc-head, .ap-head, .ar-head, .bc-head,
  .as-head, .inv-head, .tx-head, .pay-head, .fr-hero, .set-hero, .rp-hero,
  .fin-reports-hero, .fin-reports-head { flex-direction: column !important; align-items: stretch !important; padding: 16px !important; }
  .dash-kpi-row, .gl-kpi-row, .vc-kpi-row, .ap-kpi-row, .ar-kpi-row, .bc-kpi-row,
  .as-kpi-row, .inv-kpi-row, .tx-kpi-row, .pay-kpi-row, .fin-reports-kpis { grid-template-columns: 1fr !important; }
  .dash-hero h1, .fc-company-title h1, .gl-page-head h1, .vc-title h1, .ap-title h1,
  .ar-title h1, .bc-title h1, .as-title h1, .inv-title h1, .tx-title h1, .pay-title h1,
  .fr-hero h1, .set-title h1, .rp-title h1, .fin-reports-hero h1 { font-size: 22px !important; }
  button[class*="btn"], a[class*="btn"] { width: 100%; }
}



/* FINAL FILTER BAR STANDARD: dashboard = company + branch + period only */
.dash-toolbar,
.dash-toolbar.is-custom {
    display: grid !important;
    grid-template-columns: repeat(3, minmax(160px, 1fr)) !important;
    align-items: center !important;
    gap: 8px !important;
    padding: 10px !important;
    margin: 0 0 14px !important;
    background: var(--erp-surface) !important;
    border: 1px solid var(--erp-line) !important;
    border-radius: var(--erp-radius-md) !important;
    box-shadow: var(--erp-shadow-sm) !important;
}
.dash-toolbar .dash-select,
.dash-toolbar .dash-input {
    min-height: 38px !important;
    border-radius: var(--erp-radius-sm) !important;
    border: 1px solid var(--erp-control-border) !important;
    background: var(--erp-surface) !important;
    color: var(--erp-text) !important;
    font-weight: 600 !important;
}
.dash-toolbar .dash-custom-date[hidden] { display: none !important; }
@media (max-width: 900px) {
    .dash-toolbar,
    .dash-toolbar.is-custom { grid-template-columns: 1fr !important; }
}


/* FINAL DASHBOARD APPROVED UI: period-only body filter, smooth KPI cards, dynamic click cards. */
.dash-dashboard-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 18px;
    margin: 0 0 16px;
}
.dash-dashboard-title h1 {
    margin: 0 0 6px !important;
    color: var(--erp-text, #111827) !important;
    font-size: 24px !important;
    line-height: 1.1 !important;
    font-weight: 650 !important;
    letter-spacing: -0.02em !important;
}
.dash-dashboard-title p {
    margin: 0 !important;
    color: var(--erp-muted, #64748b) !important;
    font-size: 13px !important;
    font-weight: 500 !important;
}
.dash-period-card {
    min-width: 244px;
    padding: 10px 12px !important;
    display: grid !important;
    gap: 6px !important;
    margin: 0 !important;
    border-radius: 18px !important;
}
.dash-period-card label {
    color: var(--erp-muted, #64748b);
    font-size: 11px;
    font-weight: 750;
}
.dash-period-card .dash-select { min-height: 38px !important; font-weight: 700 !important; }
.dash-period-card.is-custom { min-width: 420px; }
.dash-custom-date-wrap { display: none; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
.dash-period-card.is-custom .dash-custom-date-wrap { display: grid; }
.dash-custom-date-field { display: grid; gap: 4px; }
.dash-custom-date-field label {
    color: var(--erp-muted, #64748b);
    font-size: 10px;
    font-weight: 750;
}
.fincore-dashboard-page .dash-toolbar,
.fincore-dashboard-page .dash-toolbar.is-custom {
    display: grid !important;
    grid-template-columns: 1fr !important;
    background: var(--erp-surface, #fff) !important;
}
.fincore-dashboard-page .dash-dashboard-head {
    display: flex !important;
    align-items: flex-start !important;
    justify-content: space-between !important;
}
.fincore-dashboard-page .dash-kpi-row {
    display: grid !important;
    grid-template-columns: repeat(6, minmax(0, 1fr)) !important;
    gap: 12px !important;
    margin-bottom: 16px !important;
}
.fincore-dashboard-page .dash-kpi-row > * { display: grid !important; }
.fincore-dashboard-page .dash-kpi-row > *:nth-child(n+7) { display: none !important; }
.fincore-dashboard-page .dash-kpi-card {
    min-height: 132px !important;
    position: relative !important;
    overflow: hidden !important;
    display: grid !important;
    grid-template-columns: 42px minmax(0, 1fr) !important;
    grid-template-rows: auto 34px !important;
    align-items: start !important;
    column-gap: 12px !important;
    row-gap: 8px !important;
    padding: 18px 16px 13px !important;
    border-radius: 22px !important;
    border: 1px solid rgba(83, 125, 150, .10) !important;
    background: linear-gradient(180deg, rgba(255,255,255,.98) 0%, rgba(250,248,255,.88) 100%) !important;
    box-shadow: 0 16px 38px rgba(61, 48, 122, .075) !important;
    text-align: left !important;
}
.fincore-dashboard-page .dash-kpi-card:hover,
.fincore-dashboard-page .dash-kpi-card.is-active {
    transform: translateY(-2px) !important;
    border-color: rgba(83, 125, 150, .28) !important;
    box-shadow: 0 22px 48px rgba(83, 125, 150, .14) !important;
}
.fincore-dashboard-page .dash-kpi-icon {
    width: 42px !important;
    height: 42px !important;
    border-radius: 16px !important;
    background: linear-gradient(135deg, rgba(83,125,150,.13), rgba(83,125,150,.055)) !important;
    color: var(--erp-primary, #537D96) !important;
}
.fincore-dashboard-page .dash-kpi-icon svg { width: 21px !important; height: 21px !important; }
.fincore-dashboard-page .dash-kpi-copy { min-width: 0 !important; }
.fincore-dashboard-page .dash-kpi-card small {
    color: #34405d !important;
    font-size: 11px !important;
    font-weight: 800 !important;
    letter-spacing: .04em !important;
    text-transform: uppercase !important;
    margin: 0 0 8px !important;
}
.fincore-dashboard-page .dash-kpi-card strong {
    color: #08132c !important;
    font-size: 22px !important;
    font-weight: 760 !important;
    letter-spacing: -.035em !important;
    line-height: 1.1 !important;
}
.fincore-dashboard-page .dash-kpi-card span.note {
    margin-top: 9px !important;
    font-size: 11px !important;
    font-weight: 750 !important;
    color: var(--dash-green, #059669) !important;
}
.fincore-dashboard-page .dash-kpi-card span.note.dash-down { color: var(--dash-red, #dc2626) !important; }
.dash-kpi-spark {
    grid-column: 2 / 3;
    align-self: end;
    justify-self: stretch;
    height: 32px;
    color: var(--erp-primary, #537D96);
    opacity: .92;
}
.dash-kpi-spark svg { width: 100%; height: 32px; display: block; filter: drop-shadow(0 4px 8px rgba(83,125,150,.15)); }
.fincore-dashboard-page .dash-graphs-grid { gap: 14px !important; }
.fincore-dashboard-page .dash-card { border-radius: 20px !important; box-shadow: 0 14px 34px rgba(61, 48, 122, .065) !important; }
.fincore-dashboard-page .dash-card-head { padding: 16px 17px !important; }
.fincore-dashboard-page .dash-chart-area { min-height: 206px !important; padding: 14px 17px 17px !important; }
.fincore-dashboard-page .dash-line-chart, .fincore-dashboard-page .dash-cash-bars { height: 158px !important; }
@media (max-width: 1440px) {
    .fincore-dashboard-page .dash-kpi-row { grid-template-columns: repeat(3, minmax(0, 1fr)) !important; }
}
@media (max-width: 1100px) {
    .fincore-dashboard-page .dash-kpi-row { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; }
}
@media (max-width: 900px) {
    .dash-dashboard-head { flex-direction: column; }
    .dash-period-card, .dash-period-card.is-custom { width: 100%; min-width: 0; }
    .fincore-dashboard-page .dash-kpi-row { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; }
}
@media (max-width: 620px) {
    .fincore-dashboard-page .dash-kpi-row { grid-template-columns: 1fr !important; }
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
        <div class="dash-skeleton" aria-hidden="true"></div>
        <div class="dash-skeleton" aria-hidden="true"></div>
        <div class="dash-skeleton" aria-hidden="true"></div>
        <div class="dash-skeleton" aria-hidden="true"></div>
        <div class="dash-skeleton" aria-hidden="true"></div>
        <div class="dash-skeleton" aria-hidden="true"></div>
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
                <div class="dash-line-chart" data-dash-profit-chart><div class="dash-skeleton" style="min-height:112px"></div></div>
                <div class="dash-chart-labels" data-dash-profit-labels></div>
            </div>
        </article>

        <article class="dash-card">
            <div class="dash-card-head">
                <div><strong>Cash Flow Trend</strong><span>Inflow, outflow and net movement.</span></div>
                <button class="dash-mini-btn" type="button" data-finance-route="banking-cash">Open</button>
            </div>
            <div class="dash-chart-area">
                <div class="dash-cash-bars" data-dash-cash-chart><div class="dash-skeleton" style="min-height:112px"></div></div>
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

            var root = document.querySelector('#financeMainContent [data-finance-dashboard-page]')
                || document.querySelector('[data-finance-dashboard-page]');
            if (!root && document.currentScript && document.currentScript.closest) {
                root = document.currentScript.closest('[data-finance-dashboard-page]');
            }
            if (!root || root.getAttribute('data-dash-ready') === '1') { return; }
            root.setAttribute('data-dash-ready', '1');

            function toSameOrigin(url) {
                try {
                    var parsed = new URL(String(url || ''), window.location.href);
                    parsed.protocol = window.location.protocol;
                    parsed.host = window.location.host;
                    return parsed.toString().replace(/\/$/, '');
                } catch (e) {
                    return String(url || '').replace(/\/$/, '');
                }
            }

            var apiBase = toSameOrigin(<?php echo json_encode($dashApiBase); ?>);
            var authQuery = <?php echo json_encode($dashAuthQuery); ?>;
            if (!authQuery) {
                authQuery = document.body ? String(document.body.getAttribute('data-finance-auth-query') || '') : '';
            }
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
                var summary = state.data.summary || {};
                var gl = summary.gl_reconciliation || null;
                if (summary.period_fallback) {
                    label.textContent = 'Period (latest available)';
                    return;
                }
                if (gl && (Number(gl.total_debit || 0) > 0 || Number(gl.total_credit || 0) > 0)) {
                    var diff = Math.abs(Number(gl.difference || 0));
                    var diffText = diff > 0.004 ? (' · Diff ' + money(diff)) : ' · Balanced';
                    label.textContent = 'Period · GL Dr ' + money(gl.total_debit || 0) + ' / Cr ' + money(gl.total_credit || 0) + diffText;
                    return;
                }
                label.textContent = 'Period';
            }

            function withAuth(url) {
                var query = String(authQuery || '').replace(/^\?/, '');
                if (!query && window.location && window.location.search) {
                    query = String(window.location.search || '').replace(/^\?/, '');
                }
                var joined = query ? (url + (url.indexOf('?') === -1 ? '?' : '&') + query) : url;
                return toSameOrigin(joined);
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
                    credentials: 'same-origin',
                    cache: 'no-store',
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
                    formatted = '₹' + (abs / 10000000).toFixed(2) + ' Cr';
                } else if (abs >= 100000) {
                    formatted = '₹' + (abs / 100000).toFixed(2) + ' L';
                } else {
                    formatted = '₹' + abs.toLocaleString('en-IN');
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
                chart.innerHTML = '<svg viewBox="0 0 520 130" preserveAspectRatio="none"><polyline points="' + primary + '" fill="none" stroke="#537D96" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/><polyline points="' + secondary + '" fill="none" stroke="#a8c7fa" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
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
                if (action === 'kpi-detail') {
                    var metricKey = btn.getAttribute('data-metric-key') || '';
                    var route = btn.getAttribute('data-route') || '';
                    if (route) {
                        try {
                            sessionStorage.setItem('finance_deep_link', JSON.stringify({
                                module: route,
                                metric: metricKey,
                                tab: metricKey === 'total_expenses' ? 'overview' : '',
                                detail_key: metricKey === 'total_expenses' ? 'gl_expenses' : (metricKey === 'payables' ? 'open' : ''),
                                period: state.period || 'month',
                                from_date: state.custom_from || '',
                                to_date: state.custom_to || '',
                                company_id: state.company_id || '',
                                branch_id: state.branch_id || ''
                            }));
                        } catch (e) {}
                        if (window.FinERP && typeof window.FinERP.loadPage === 'function') {
                            window.FinERP.loadPage(route);
                        } else {
                            var jump = document.createElement('button');
                            jump.type = 'button';
                            jump.setAttribute('data-finance-route', route);
                            jump.style.display = 'none';
                            document.body.appendChild(jump);
                            jump.click();
                            jump.remove();
                        }
                    } else {
                        showDetail(metricKey);
                    }
                }
            });

            loadData();
        }());
    </script>
</section>

<style>
/* =========================================================
   FINAL NON-DESTRUCTIVE FINANCE UI SKIN
   Reference UI styling only. No JS hooks/IDs/data-attrs removed.
   All visible colors use global.css variables.
========================================================= */
.finance-page,
.fin-reports-page,
.fin-requests-page {
    color: var(--erp-text) !important;
    font-family: var(--inv-font, system-ui, sans-serif) !important;
}
.finance-page *,
.fin-reports-page *,
.fin-requests-page * { box-sizing: border-box; }
.finance-page :where(h1,h2,h3),
.fin-reports-page :where(h1,h2,h3),
.fin-requests-page :where(h1,h2,h3),
.finance-page :where(.gl-section-title strong,.vc-section-title strong,.ap-section-title strong,.ar-section-title strong,.bc-section-head strong,.inv-section-head strong,.as-section-head strong,.tx-section-head strong,.pay-section-head strong,.fr-card-title,.dash-card-head strong) {
    color: var(--erp-text) !important;
    font-weight: 600 !important;
    letter-spacing: -0.01em !important;
}
.finance-page :where(.dash-hero,.fc-company-top,.gl-page-head,.vc-head,.ap-head,.ar-head,.bc-head,.inv-head,.as-head,.tx-head,.pay-head,.fr-hero,.set-hero,.rp-hero,.fin-reports-hero,.fin-reports-head,.fin-requests-head),
.fin-reports-page :where(.fr-hero,.fin-reports-hero,.fin-reports-head),
.fin-requests-page :where(.fr-hero,.fin-requests-head) {
    background: var(--erp-surface) !important;
    border: 1px solid var(--erp-line) !important;
    border-radius: var(--erp-radius-md) !important;
    box-shadow: var(--erp-shadow-sm) !important;
    padding: 18px 20px !important;
    display: flex !important;
    align-items: flex-start !important;
    justify-content: space-between !important;
    gap: 16px !important;
    margin-bottom: 14px !important;
}
.finance-page :where(.dash-hero h1,.fc-company-title h1,.gl-page-head h1,.vc-title h1,.ap-title h1,.ar-title h1,.bc-title h1,.inv-title h1,.as-title h1,.tx-title h1,.pay-title h1,.fr-title h1,.set-title h1,.rp-title h1,.fin-reports-title h1,.fin-requests-title h1),
.fin-reports-page :where(h1),
.fin-requests-page :where(h1) {
    margin: 6px 0 4px !important;
    font-size: 25px !important;
    line-height: 1.12 !important;
    font-weight: 600 !important;
    color: var(--erp-text) !important;
}
.finance-page :where(.dash-hero p,.fc-company-title p,.gl-page-head p,.vc-title p,.ap-title p,.ar-title p,.bc-title p,.inv-title p,.as-title p,.tx-title p,.pay-title p,.fr-title p,.set-title p,.rp-title p,.fin-reports-title p,.fin-requests-title p),
.fin-reports-page :where(p),
.fin-requests-page :where(p) {
    color: var(--erp-muted) !important;
    font-weight: 450 !important;
}
.finance-page :where(.gl-card,.vc-card,.ap-card,.ar-card,.bc-card,.inv-card,.as-card,.tx-card,.pay-card,.dash-card,.fr-card,.set-card,.rp-card,.fc-company-summary-card,.fc-company-toolbar,.fc-company-tabs,.fc-company-table-card,.bc-main-card,.inv-main-card,.as-main-card,.tx-main-card,.pay-main-card),
.fin-reports-page :where(.fr-card,.fr-filter-card,.fin-report-card),
.fin-requests-page :where(.fr-card,.fin-request-card) {
    background: var(--erp-surface) !important;
    border: 1px solid var(--erp-line) !important;
    border-radius: var(--erp-radius-md) !important;
    box-shadow: var(--erp-shadow-sm) !important;
    color: var(--erp-text) !important;
}
.finance-page :where(.gl-btn,.vc-btn,.ap-btn,.ar-btn,.bc-btn,.inv-btn,.as-btn,.tx-btn,.pay-btn,.dash-btn,.fr-btn,.set-btn,.rp-btn,.fc-company-btn,.gl-icon-btn,.vc-icon-btn,.ap-icon-btn,.ar-icon-btn,.bc-icon-btn,.inv-icon-btn,.as-icon-btn,.tx-icon-btn,.pay-icon-btn),
.fin-reports-page :where(button,a,.fr-btn),
.fin-requests-page :where(button,a,.fr-btn) {
    background: var(--erp-action-secondary-bg, var(--erp-surface)) !important;
    color: var(--erp-action-secondary-text, var(--erp-text)) !important;
    border: 1px solid var(--erp-action-secondary-border, var(--erp-control-border)) !important;
    border-radius: var(--erp-radius-sm) !important;
    box-shadow: none !important;
    font-weight: 600 !important;
}
.finance-page :where(.gl-primary-btn,.vc-primary-btn,.ap-primary-btn,.ar-primary-btn,.bc-primary-btn,.inv-primary-btn,.as-primary-btn,.tx-primary-btn,.pay-primary-btn,.dash-primary-btn,.fr-btn.primary,.fr-btn-primary,.set-primary-btn,.rp-primary,.fc-company-btn.primary),
.fin-reports-page :where(.primary,.fr-btn-primary),
.fin-requests-page :where(.primary,.fr-btn-primary) {
    background: var(--erp-action-primary-bg, var(--erp-primary-dark)) !important;
    color: var(--erp-action-primary-text, var(--erp-white)) !important;
    border-color: var(--erp-action-primary-border, var(--erp-primary-dark)) !important;
    box-shadow: none !important;
}
.finance-page :where(.gl-primary-btn,.vc-primary-btn,.ap-primary-btn,.ar-primary-btn,.bc-primary-btn,.inv-primary-btn,.as-primary-btn,.tx-primary-btn,.pay-primary-btn,.dash-primary-btn,.fr-btn.primary,.fr-btn-primary,.set-primary-btn,.rp-primary,.fc-company-btn.primary) :where(svg,i),
.fin-reports-page :where(.primary,.fr-btn-primary) :where(svg,i),
.fin-requests-page :where(.primary,.fr-btn-primary) :where(svg,i) {
    color: var(--erp-action-primary-text, var(--erp-white)) !important;
    stroke: var(--erp-action-primary-text, var(--erp-white)) !important;
}
.finance-page :where(.gl-btn,.vc-btn,.ap-btn,.ar-btn,.bc-btn,.inv-btn,.as-btn,.tx-btn,.pay-btn,.dash-btn,.fr-btn,.set-btn,.rp-btn,.fc-company-btn):hover,
.fin-reports-page :where(button,a,.fr-btn):hover,
.fin-requests-page :where(button,a,.fr-btn):hover {
    background: var(--erp-action-hover-bg, var(--erp-surface-soft)) !important;
    color: var(--erp-text) !important;
    border-color: var(--erp-line-strong) !important;
    transform: none !important;
}
.finance-page :where(.gl-filters,.vc-filters,.ap-filters,.ar-filters,.bc-filters,.inv-filters,.as-filters,.tx-filters,.pay-filters,.dash-toolbar,.fc-company-toolbar),
.fin-reports-page :where(.fr-filter-card,.fin-reports-toolbar),
.fin-requests-page :where(.fr-filter-card,.fin-requests-toolbar) {
    background: var(--erp-surface) !important;
    border: 1px solid var(--erp-line) !important;
    border-radius: var(--erp-radius-md) !important;
    box-shadow: var(--erp-shadow-sm) !important;
    padding: 10px !important;
    gap: 8px !important;
    margin-bottom: 12px !important;
}
.finance-page :where(.gl-filters,.vc-filters,.ap-filters,.ar-filters,.bc-filters,.inv-filters,.as-filters,.tx-filters,.pay-filters) {
    display: flex !important;
    align-items: center !important;
    gap: 8px !important;
    flex-wrap: nowrap !important;
}
.finance-page :where(.gl-search-wrap,.vc-search-wrap,.ap-search-wrap,.ar-search-wrap,.bc-search-wrap,.inv-search-wrap,.as-search-wrap,.tx-search-wrap,.pay-search-wrap) {
    flex: 1 1 320px !important;
    min-width: 240px !important;
}
.finance-page :where(.gl-select,.vc-select,.ap-select,.ar-select,.bc-select,.inv-select,.as-select,.tx-select,.pay-select) {
    flex: 0 0 138px !important;
}
.finance-page :where(input,select,textarea,.gl-search,.gl-select,.gl-input,.vc-search,.vc-select,.vc-input,.vc-textarea,.ap-search,.ap-select,.ap-input,.ar-search,.ar-select,.ar-input,.bc-search,.bc-select,.bc-input,.bc-textarea,.inv-search,.inv-select,.inv-input,.inv-textarea,.as-search,.as-select,.as-input,.tx-search,.tx-select,.tx-input,.pay-search,.pay-select,.pay-input,.dash-select,.dash-input,.fr-select,.fr-input,.fc-company-input,.fc-company-select,.fc-company-textarea),
.fin-reports-page :where(input,select,textarea),
.fin-requests-page :where(input,select,textarea) {
    background: var(--erp-surface) !important;
    color: var(--erp-text) !important;
    border: 1px solid var(--erp-control-border) !important;
    border-radius: var(--erp-radius-sm) !important;
    box-shadow: none !important;
    font-weight: 550 !important;
}
.finance-page :where(.gl-kpi-row,.vc-kpi-row,.ap-kpi-row,.ar-kpi-row,.bc-kpi-row,.inv-kpi-row,.as-kpi-row,.tx-kpi-row,.pay-kpi-row,.dash-kpi-row,.fc-company-summary),
.fin-reports-page :where(.fin-reports-kpis,.fr-kpis),
.fin-requests-page :where(.fr-kpis,.fin-requests-kpis) {
    display: grid !important;
    grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
    gap: 12px !important;
    margin-bottom: 12px !important;
}
.finance-page :where(.gl-kpi,.vc-kpi,.ap-kpi,.ar-kpi,.bc-kpi,.inv-kpi,.as-kpi,.tx-kpi,.pay-kpi,.dash-kpi-card,.fc-company-summary-card),
.fin-reports-page :where(.fin-report-kpi-card,.fr-kpi),
.fin-requests-page :where(.fr-kpi,.fin-request-kpi) {
    background: var(--erp-surface) !important;
    border: 1px solid var(--erp-line) !important;
    border-radius: var(--erp-radius-md) !important;
    box-shadow: var(--erp-shadow-sm) !important;
    color: var(--erp-text) !important;
}
.finance-page :where(.gl-kpi::after,.vc-kpi::after,.ap-kpi::after,.ar-kpi::after,.bc-kpi::after,.inv-kpi::after,.as-kpi::after,.tx-kpi::after,.pay-kpi::after) { display: none !important; }
.finance-page :where(.gl-kpi strong,.vc-kpi strong,.ap-kpi-value,.ar-kpi-value,.bc-kpi-value,.inv-kpi-value,.as-kpi-value,.tx-kpi-value,.pay-kpi-value,.dash-kpi-card strong),
.fin-reports-page :where(.fin-report-kpi-value,.fr-kpi strong),
.fin-requests-page :where(.fr-kpi strong) {
    color: var(--erp-text) !important;
    font-weight: 600 !important;
}
.finance-page :where(.gl-tabs,.vc-tabs,.ap-tabs,.ar-tabs,.bc-tabs,.inv-tabs,.as-tabs,.tx-tabs,.pay-tabs,.fr-tabs,.fc-company-tabs),
.fin-reports-page :where(.fr-tabs),
.fin-requests-page :where(.fr-tabs) {
    background: var(--erp-surface) !important;
    border: 1px solid var(--erp-line) !important;
    border-radius: var(--erp-radius-md) !important;
    padding: 6px !important;
    gap: 6px !important;
}
.finance-page :where(.gl-tab,.vc-tab,.ap-tab,.ar-tab,.bc-tab,.inv-tab,.as-tab,.tx-tab,.pay-tab,.fr-tab,.fc-company-tab),
.fin-reports-page :where(.fr-tab),
.fin-requests-page :where(.fr-tab) {
    background: transparent !important;
    color: var(--erp-muted) !important;
    border: 1px solid transparent !important;
    border-radius: var(--erp-radius-sm) !important;
    font-weight: 600 !important;
}
.finance-page :where(.gl-tab.is-active,.vc-tab.is-active,.ap-tab.is-active,.ar-tab.is-active,.bc-tab.is-active,.inv-tab.is-active,.as-tab.is-active,.tx-tab.is-active,.pay-tab.is-active,.fr-tab.is-active,.fc-company-tab.is-active),
.fin-reports-page :where(.fr-tab.is-active),
.fin-requests-page :where(.fr-tab.is-active) {
    background: var(--erp-primary-dark) !important;
    color: var(--erp-white) !important;
    border-color: var(--erp-primary-dark) !important;
}
html[data-theme="dark"] .finance-page :where(.gl-tab.is-active,.vc-tab.is-active,.ap-tab.is-active,.ar-tab.is-active,.bc-tab.is-active,.inv-tab.is-active,.as-tab.is-active,.tx-tab.is-active,.pay-tab.is-active,.fr-tab.is-active,.fc-company-tab.is-active),
html[data-theme="dark"] .fin-reports-page :where(.fr-tab.is-active),
html[data-theme="dark"] .fin-requests-page :where(.fr-tab.is-active) {
    background: var(--erp-white) !important;
    color: var(--erp-black) !important;
    border-color: var(--erp-white) !important;
}
.finance-page :where(.gl-table-wrap,.vc-table-wrap,.ap-table-wrap,.ar-table-wrap,.bc-table-wrap,.inv-table-wrap,.as-table-wrap,.tx-table-wrap,.pay-table-wrap,.fr-table-wrap,.fc-company-table-wrap),
.fin-reports-page :where(.fr-table-wrap),
.fin-requests-page :where(.fr-table-wrap) {
    background: var(--erp-surface) !important;
    border: 1px solid var(--erp-line) !important;
    border-radius: var(--erp-radius-md) !important;
    overflow: auto !important;
}
.finance-page :where(table,.gl-table,.vc-table,.ap-table,.ar-table,.bc-table,.inv-table,.as-table,.tx-table,.pay-table,.fr-table,.fc-company-table),
.fin-reports-page :where(table),
.fin-requests-page :where(table) {
    background: var(--erp-surface) !important;
    color: var(--erp-text) !important;
    border-collapse: collapse !important;
}
.finance-page :where(th,.gl-table th,.vc-table th,.ap-table th,.ar-table th,.bc-table th,.inv-table th,.as-table th,.tx-table th,.pay-table th,.fr-table th,.fc-company-table th),
.fin-reports-page :where(th),
.fin-requests-page :where(th) {
    background: var(--erp-surface-soft) !important;
    color: var(--erp-muted) !important;
    border-bottom: 1px solid var(--erp-line) !important;
    font-weight: 600 !important;
}
.finance-page :where(td,.gl-table td,.vc-table td,.ap-table td,.ar-table td,.bc-table td,.inv-table td,.as-table td,.tx-table td,.pay-table td,.fr-table td,.fc-company-table td),
.fin-reports-page :where(td),
.fin-requests-page :where(td) {
    color: var(--erp-text-soft) !important;
    border-bottom: 1px solid var(--erp-line) !important;
    font-weight: 450 !important;
}
.finance-page :where(.bc-status-strip,.inv-status-strip) {
    height: 0 !important;
    min-height: 0 !important;
    opacity: 0 !important;
    margin: 0 !important;
    padding: 0 !important;
    overflow: hidden !important;
}
.finance-page :where(.vc-detail-panel) {
    display: none !important;
}
@media (max-width: 1100px) {
    .finance-page :where(.gl-kpi-row,.vc-kpi-row,.ap-kpi-row,.ar-kpi-row,.bc-kpi-row,.inv-kpi-row,.as-kpi-row,.tx-kpi-row,.pay-kpi-row,.dash-kpi-row),
    .fin-reports-page :where(.fin-reports-kpis,.fr-kpis),
    .fin-requests-page :where(.fr-kpis,.fin-requests-kpis) { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; }
    .finance-page :where(.gl-filters,.vc-filters,.ap-filters,.ar-filters,.bc-filters,.inv-filters,.as-filters,.tx-filters,.pay-filters) { flex-wrap: wrap !important; }
    .finance-page :where(.gl-search-wrap,.vc-search-wrap,.ap-search-wrap,.ar-search-wrap,.bc-search-wrap,.inv-search-wrap,.as-search-wrap,.tx-search-wrap,.pay-search-wrap,.gl-select,.vc-select,.ap-select,.ar-select,.bc-select,.inv-select,.as-select,.tx-select,.pay-select) { flex: 1 1 180px !important; }
}
@media (max-width: 640px) {
    .finance-page :where(.dash-hero,.fc-company-top,.gl-page-head,.vc-head,.ap-head,.ar-head,.bc-head,.inv-head,.as-head,.tx-head,.pay-head,.fr-hero,.set-hero,.rp-hero,.fin-reports-hero,.fin-reports-head,.fin-requests-head),
    .fin-reports-page :where(.fr-hero,.fin-reports-hero,.fin-reports-head),
    .fin-requests-page :where(.fr-hero,.fin-requests-head) { flex-direction: column !important; align-items: stretch !important; }
    .finance-page :where(.gl-kpi-row,.vc-kpi-row,.ap-kpi-row,.ar-kpi-row,.bc-kpi-row,.inv-kpi-row,.as-kpi-row,.tx-kpi-row,.pay-kpi-row,.dash-kpi-row),
    .fin-reports-page :where(.fin-reports-kpis,.fr-kpis),
    .fin-requests-page :where(.fr-kpis,.fin-requests-kpis) { grid-template-columns: 1fr !important; }
}
</style>



<style>
/* APPROVED DASHBOARD FINAL OVERRIDES - loaded last so global page skins cannot override it. */
.fincore-dashboard-page .dash-dashboard-head {
    display: flex !important;
    align-items: flex-start !important;
    justify-content: space-between !important;
    gap: 18px !important;
    margin: 0 0 16px !important;
}
.fincore-dashboard-page .dash-dashboard-title h1 {
    margin: 0 0 6px !important;
    font-size: 24px !important;
    font-weight: 650 !important;
    letter-spacing: -.02em !important;
}
.fincore-dashboard-page .dash-dashboard-title p {
    margin: 0 !important;
    color: var(--erp-muted, #64748b) !important;
    font-size: 13px !important;
    font-weight: 500 !important;
}
.fincore-dashboard-page .dash-period-card,
.fincore-dashboard-page .dash-period-card.dash-card,
.fincore-dashboard-page .dash-toolbar,
.fincore-dashboard-page .dash-toolbar.is-custom {
    width: auto !important;
    min-width: 244px !important;
    max-width: 480px !important;
    display: grid !important;
    grid-template-columns: 1fr !important;
    gap: 6px !important;
    padding: 10px 12px !important;
    margin: 0 !important;
    border-radius: 18px !important;
    background: var(--erp-surface, #fff) !important;
    border: 1px solid var(--erp-line, #e5e7eb) !important;
    box-shadow: 0 12px 28px rgba(61, 48, 122, .06) !important;
}
.fincore-dashboard-page .dash-period-card label {
    color: var(--erp-muted, #64748b) !important;
    font-size: 11px !important;
    font-weight: 750 !important;
}
.fincore-dashboard-page .dash-custom-date-wrap { display: none !important; grid-template-columns: repeat(2, minmax(0, 1fr)) !important; gap: 8px !important; }
.fincore-dashboard-page .dash-period-card.is-custom .dash-custom-date-wrap { display: grid !important; }
.fincore-dashboard-page .dash-dashboard-head {
    display: flex !important;
    align-items: flex-start !important;
    justify-content: space-between !important;
}
.fincore-dashboard-page .dash-kpi-row {
    display: grid !important;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 188px), 1fr)) !important;
    gap: 12px !important;
    margin-bottom: 16px !important;
}
.fincore-dashboard-page .dash-kpi-row > * { display: flex !important; }
.fincore-dashboard-page .dash-kpi-row > *:nth-child(n+7) { display: flex !important; }
.fincore-dashboard-page .dash-kpi-card {
    min-height: 108px !important;
    position: relative !important;
    overflow: hidden !important;
    display: flex !important;
    flex-direction: column !important;
    align-items: flex-start !important;
    padding: 16px 18px 14px !important;
    border-radius: 12px !important;
    border: 1px solid var(--erp-line, #e0e0e0) !important;
    background: #fff !important;
    box-shadow: none !important;
    text-align: left !important;
    grid-template-columns: none !important;
    grid-template-rows: none !important;
}
.fincore-dashboard-page .dash-kpi-card:hover,
.fincore-dashboard-page .dash-kpi-card.is-active {
    transform: none !important;
    border-color: var(--erp-line-strong, #bdc1c6) !important;
    box-shadow: none !important;
}
.fincore-dashboard-page .dash-kpi-icon { display: none !important; }
.fincore-dashboard-page .dash-kpi-card small {
    color: var(--erp-muted, #5f6368) !important;
    font-size: clamp(10px, 7cqi, 13px) !important;
    font-weight: 500 !important;
    letter-spacing: 0 !important;
    text-transform: none !important;
    margin: 0 0 8px !important;
}
.fincore-dashboard-page .dash-kpi-card strong {
    color: var(--erp-text, #202124) !important;
    font-size: clamp(18px, 16cqi, 36px) !important;
    font-weight: 700 !important;
    letter-spacing: -.03em !important;
    line-height: 1.08 !important;
}
.fincore-dashboard-page .dash-kpi-card span.note {
    margin-top: 8px !important;
    font-size: clamp(10px, 6.4cqi, 13px) !important;
    font-weight: 500 !important;
    color: var(--erp-success, #137333) !important;
}
.fincore-dashboard-page .dash-kpi-card span.note.dash-down { color: var(--erp-danger, #b3261e) !important; }
.fincore-dashboard-page .dash-kpi-spark {
    display: block !important;
    grid-column: auto !important;
    height: clamp(18px, 10cqi, 28px) !important;
    width: 100% !important;
    color: var(--erp-primary, #537D96) !important;
    opacity: .92 !important;
    margin-top: 8px !important;
}
.fincore-dashboard-page .dash-kpi-spark svg { width: 100% !important; height: 32px !important; display: block !important; }
.fincore-dashboard-page .dash-card { border-radius: 20px !important; box-shadow: 0 14px 34px rgba(61, 48, 122, .065) !important; }
.fincore-dashboard-page .dash-card-head { padding: 16px 17px !important; }
.fincore-dashboard-page .dash-chart-area { min-height: 206px !important; padding: 14px 17px 17px !important; }
.fincore-dashboard-page .dash-line-chart,
.fincore-dashboard-page .dash-cash-bars { height: 158px !important; }
.fincore-dashboard-page .dash-aging-values { display: grid !important; grid-template-columns: auto 54px !important; gap: 14px !important; align-items: center !important; text-align: right !important; }
@media (max-width: 1180px) {
    .fincore-dashboard-page .dash-kpi-row { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; }
}
@media (max-width: 760px) {
    .fincore-dashboard-page .dash-dashboard-head { flex-direction: column !important; }
    .fincore-dashboard-page .dash-period-card { width: 100% !important; max-width: none !important; }
    .fincore-dashboard-page .dash-kpi-row { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; }
}
@media (max-width: 520px) {
    .fincore-dashboard-page .dash-kpi-row { grid-template-columns: 1fr !important; }
}


/* FINAL APPROVED DASHBOARD MATCH: dashboard content only, 5 smooth KPI cards, no body company/branch selectors. */
.fincore-dashboard-page {
    padding: 0 !important;
}
.fincore-dashboard-page .dash-dashboard-head {
    display: flex !important;
    align-items: flex-start !important;
    justify-content: space-between !important;
    gap: 16px !important;
    margin: 0 0 14px !important;
}
.fincore-dashboard-page .dash-dashboard-title h1 {
    margin: 0 0 5px !important;
    font-size: 21px !important;
    font-weight: 700 !important;
    letter-spacing: -.025em !important;
    color: #111827 !important;
}
.fincore-dashboard-page .dash-dashboard-title p {
    margin: 0 !important;
    color: #64748b !important;
    font-size: 12px !important;
    font-weight: 500 !important;
}
.fincore-dashboard-page .dash-period-card,
.fincore-dashboard-page .dash-period-card.dash-card,
.fincore-dashboard-page .dash-toolbar,
.fincore-dashboard-page .dash-toolbar.is-custom {
    width: 100% !important;
    max-width: 260px !important;
    min-width: 220px !important;
    display: grid !important;
    grid-template-columns: 1fr !important;
    gap: 6px !important;
    padding: 10px 12px !important;
    margin: 0 !important;
    background: rgba(255,255,255,.96) !important;
    border: 1px solid rgba(83, 125, 150, .16) !important;
    border-radius: 18px !important;
    box-shadow: 0 14px 34px rgba(61, 48, 122, .07) !important;
}
.fincore-dashboard-page .dash-period-card label {
    color: #475569 !important;
    font-size: 10px !important;
    font-weight: 800 !important;
    letter-spacing: .02em !important;
}
.fincore-dashboard-page .dash-period-card .dash-select,
.fincore-dashboard-page .dash-period-card .dash-input {
    min-height: 34px !important;
    border-radius: 12px !important;
    font-size: 11px !important;
    font-weight: 750 !important;
}
.fincore-dashboard-page .dash-custom-date-wrap { display: none !important; grid-template-columns: repeat(2, minmax(0, 1fr)) !important; gap: 8px !important; }
.fincore-dashboard-page .dash-period-card.is-custom .dash-custom-date-wrap { display: grid !important; }

.fincore-dashboard-page .dash-kpi-row {
    display: grid !important;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 188px), 1fr)) !important;
    gap: 12px !important;
    margin: 0 0 14px !important;
}
.fincore-dashboard-page .dash-kpi-row > *:nth-child(n+7) { display: flex !important; }
.fincore-dashboard-page .dash-kpi-card {
    container-type: inline-size !important;
    min-height: 108px !important;
    border-radius: 12px !important;
    padding: 16px 18px 14px !important;
    display: flex !important;
    flex-direction: column !important;
    align-items: flex-start !important;
    gap: 0 !important;
    background: #fff !important;
    border: 1px solid var(--erp-line, #e0e0e0) !important;
    box-shadow: none !important;
    overflow: hidden !important;
    text-align: left !important;
    grid-template-columns: none !important;
    grid-template-rows: none !important;
}
.fincore-dashboard-page .dash-kpi-card:hover,
.fincore-dashboard-page .dash-kpi-card.is-active {
    transform: none !important;
    border-color: var(--erp-line-strong, #bdc1c6) !important;
    box-shadow: none !important;
}
.fincore-dashboard-page .dash-kpi-icon { display: none !important; }
.fincore-dashboard-page .dash-kpi-copy { min-width: 0 !important; width: 100% !important; }
.fincore-dashboard-page .dash-kpi-card small {
    font-size: clamp(10px, 7cqi, 13px) !important;
    line-height: 1.25 !important;
    font-weight: 500 !important;
    color: var(--erp-muted, #5f6368) !important;
    letter-spacing: 0 !important;
    text-transform: none !important;
    margin: 0 0 8px !important;
    max-width: 100% !important;
    white-space: nowrap !important;
}
.fincore-dashboard-page .dash-kpi-card strong {
    color: var(--erp-text, #202124) !important;
    font-size: clamp(18px, 16cqi, 36px) !important;
    line-height: 1.08 !important;
    font-weight: 700 !important;
    letter-spacing: -.03em !important;
    white-space: nowrap !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
}
.fincore-dashboard-page .dash-kpi-card span.note {
    margin-top: 8px !important;
    color: var(--erp-success, #137333) !important;
    font-size: clamp(10px, 6.4cqi, 13px) !important;
    font-weight: 500 !important;
    line-height: 1.25 !important;
}
.fincore-dashboard-page .dash-kpi-card span.note.dash-down { color: var(--erp-danger, #b3261e) !important; }
.fincore-dashboard-page .dash-kpi-spark {
    display: block !important;
    grid-column: auto !important;
    width: 100% !important;
    height: clamp(18px, 10cqi, 28px) !important;
    align-self: stretch !important;
    color: var(--erp-primary, #537D96) !important;
    opacity: .95 !important;
    margin-top: 8px !important;
}
.fincore-dashboard-page .dash-kpi-spark svg {
    width: 100% !important;
    height: 31px !important;
    display: block !important;
    filter: drop-shadow(0 5px 9px rgba(83,125,150,.16)) !important;
}

.fincore-dashboard-page .dash-graphs-grid {
    display: grid !important;
    grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
    gap: 13px !important;
    margin-bottom: 13px !important;
}
.fincore-dashboard-page .dash-card {
    background: rgba(255,255,255,.97) !important;
    border: 1px solid rgba(83,125,150,.11) !important;
    border-radius: 19px !important;
    box-shadow: 0 14px 34px rgba(32, 33, 36, .062) !important;
}
.fincore-dashboard-page .dash-card-head {
    padding: 14px 16px !important;
    border-bottom: 1px solid rgba(83,125,150,.10) !important;
}
.fincore-dashboard-page .dash-card-head strong { font-size: 13px !important; font-weight: 800 !important; color: #07142e !important; }
.fincore-dashboard-page .dash-card-head span { font-size: 10.5px !important; color: #64748b !important; }
.fincore-dashboard-page .dash-mini-btn {
    border: 0 !important;
    background: transparent !important;
    min-height: 24px !important;
    padding: 0 !important;
    color: #07142e !important;
    font-weight: 800 !important;
}
.fincore-dashboard-page .dash-chart-area { min-height: 176px !important; padding: 13px 16px 14px !important; }
.fincore-dashboard-page .dash-line-chart,
.fincore-dashboard-page .dash-cash-bars { height: 132px !important; border-bottom: 1px solid rgba(15,23,42,.12) !important; }
.fincore-dashboard-page .dash-line-chart svg polyline:first-child { stroke: #2563eb !important; stroke-width: 4 !important; }
.fincore-dashboard-page .dash-line-chart svg polyline:nth-child(2) { stroke: #9bc4ff !important; stroke-width: 3 !important; }
.fincore-dashboard-page .dash-cash-bars { gap: 18px !important; }
.fincore-dashboard-page .dash-cash-bar { min-width: 40px !important; gap: 5px !important; }
.fincore-dashboard-page .dash-cash-bar span { width: 9px !important; border-radius: 999px 999px 0 0 !important; }
.fincore-dashboard-page .dash-cash-bar .inflow { background: #059669 !important; }
.fincore-dashboard-page .dash-cash-bar .outflow { background: #dc2626 !important; }
.fincore-dashboard-page .dash-cash-bar .net { background: #2563eb !important; }
.fincore-dashboard-page .dash-chart-labels { font-size: 9.5px !important; color: #0f172a !important; font-weight: 800 !important; }
.fincore-dashboard-page .dash-aging-layout { padding: 15px 16px !important; grid-template-columns: 144px minmax(0, 1fr) !important; gap: 16px !important; min-height: 174px !important; }
.fincore-dashboard-page .dash-donut { width: 132px !important; height: 132px !important; }
.fincore-dashboard-page .dash-donut::after { inset: 23px !important; }
.fincore-dashboard-page .dash-list { gap: 9px !important; }
.fincore-dashboard-page .dash-row { font-size: 10.5px !important; font-weight: 750 !important; }
.fincore-dashboard-page .dash-row strong { font-weight: 850 !important; }
.fincore-dashboard-page .dash-module-grid { grid-template-columns: repeat(4, minmax(0, 1fr)) !important; gap: 13px !important; }
.fincore-dashboard-page .dash-module-card {
    border-radius: 18px !important;
    padding: 15px !important;
    background: rgba(255,255,255,.97) !important;
    border: 1px solid rgba(83,125,150,.10) !important;
    box-shadow: 0 12px 28px rgba(32, 33, 36, .055) !important;
}
.fincore-dashboard-page .dash-module-card h3 { font-size: 13px !important; font-weight: 850 !important; }
@media (max-width: 1250px) {
    .fincore-dashboard-page .dash-kpi-row { grid-template-columns: repeat(3, minmax(0, 1fr)) !important; }
}
@media (max-width: 900px) {
    .fincore-dashboard-page .dash-dashboard-head { flex-direction: column !important; }
    .fincore-dashboard-page .dash-period-card { width: 100% !important; max-width: none !important; }
    .fincore-dashboard-page .dash-graphs-grid { grid-template-columns: 1fr !important; }
    .fincore-dashboard-page .dash-kpi-row { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; }
    .fincore-dashboard-page .dash-module-grid { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; }
}
@media (max-width: 560px) {
    .fincore-dashboard-page .dash-kpi-row,
    .fincore-dashboard-page .dash-module-grid { grid-template-columns: 1fr !important; }
}

/* KPI rectangle refinement — clean layout, balanced typography */
.fincore-dashboard-page .dash-kpi-row {
    gap: 10px !important;
    margin-bottom: 14px !important;
}
.fincore-dashboard-page .dash-kpi-card {
    min-height: 86px !important;
    border-radius: 10px !important;
    padding: 12px 14px !important;
    display: grid !important;
    grid-template-columns: 34px minmax(0, 1fr) !important;
    grid-template-rows: 1fr !important;
    align-items: center !important;
    gap: 10px !important;
    background: #ffffff !important;
    border: 1px solid #e5e7eb !important;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04) !important;
    overflow: hidden !important;
    transition: border-color 0.15s ease, box-shadow 0.15s ease !important;
}
.fincore-dashboard-page .dash-kpi-card:hover,
.fincore-dashboard-page .dash-kpi-card.is-active {
    transform: none !important;
    border-color: rgba(83, 125, 150, 0.2) !important;
    box-shadow: 0 3px 10px rgba(83, 125, 150, 0.07) !important;
}
.fincore-dashboard-page .dash-kpi-icon {
    width: 34px !important;
    height: 34px !important;
    border-radius: 8px !important;
    background: rgba(83, 125, 150, 0.07) !important;
    color: #537D96 !important;
    align-self: center !important;
}
.fincore-dashboard-page .dash-kpi-icon svg {
    width: 16px !important;
    height: 16px !important;
    stroke-width: 2 !important;
}
.fincore-dashboard-page .dash-kpi-copy {
    min-width: 0 !important;
    display: flex !important;
    flex-direction: column !important;
    gap: 2px !important;
    justify-content: center !important;
}
.fincore-dashboard-page .dash-kpi-card small {
    font-size: 10px !important;
    font-weight: 500 !important;
    letter-spacing: 0.05em !important;
    text-transform: uppercase !important;
    color: #64748b !important;
    margin: 0 !important;
    line-height: 1.3 !important;
}
.fincore-dashboard-page .dash-kpi-card strong {
    font-size: clamp(15px, 1vw, 18px) !important;
    font-weight: 600 !important;
    letter-spacing: -0.02em !important;
    color: #111827 !important;
    line-height: 1.2 !important;
    white-space: nowrap !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
}
.fincore-dashboard-page .dash-kpi-card span.note {
    font-size: 10px !important;
    font-weight: 500 !important;
    margin-top: 0 !important;
    line-height: 1.2 !important;
    color: #059669 !important;
}
.fincore-dashboard-page .dash-kpi-card span.note.dash-down {
    color: #dc2626 !important;
}
.fincore-dashboard-page .dash-kpi-spark {
    display: none !important;
}
@media (max-width: 1280px) {
    .fincore-dashboard-page .dash-kpi-card {
        grid-template-columns: 32px minmax(0, 1fr) !important;
        min-height: 82px !important;
        padding: 11px 12px !important;
    }
}
@media (max-width: 900px) {
    .fincore-dashboard-page .dash-kpi-card strong {
        font-size: 16px !important;
    }
}

/* Compact period filter + chart polish */
.fincore-dashboard-page .dash-dashboard-head {
    align-items: center !important;
    gap: 12px !important;
    margin-bottom: 12px !important;
}
.fincore-dashboard-page .dash-period-card,
.fincore-dashboard-page .dash-period-card.dash-card {
    width: auto !important;
    max-width: 148px !important;
    min-width: 0 !important;
    flex: 0 0 auto !important;
    padding: 7px 9px !important;
    border-radius: 10px !important;
    border: 1px solid #e5e7eb !important;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04) !important;
    gap: 4px !important;
}
.fincore-dashboard-page .dash-period-card.is-custom {
    max-width: 248px !important;
}
.fincore-dashboard-page .dash-period-card label {
    font-size: 9px !important;
    font-weight: 500 !important;
    letter-spacing: 0.04em !important;
    text-transform: uppercase !important;
    color: #64748b !important;
    margin: 0 !important;
}
.fincore-dashboard-page .dash-period-card .dash-select,
.fincore-dashboard-page .dash-period-card .dash-input {
    min-height: 28px !important;
    height: 28px !important;
    padding: 4px 8px !important;
    font-size: 11px !important;
    font-weight: 500 !important;
    border-radius: 7px !important;
    border-color: #e5e7eb !important;
}
.fincore-dashboard-page .dash-custom-date-wrap {
    gap: 6px !important;
}
.fincore-dashboard-page .dash-custom-date-field label {
    font-size: 9px !important;
    font-weight: 500 !important;
    color: #64748b !important;
}
.fincore-dashboard-page .dash-graphs-grid {
    gap: 12px !important;
    margin-bottom: 12px !important;
}
.fincore-dashboard-page .dash-card {
    border-radius: var(--erp-radius-card, 8px) !important;
    border: 1px solid var(--erp-line, #e0e0e0) !important;
    box-shadow: none !important;
    background: var(--erp-surface, #ffffff) !important;
    overflow: hidden !important;
}
.fincore-dashboard-page .dash-kpi-row {
    gap: 1px !important;
    border: 1px solid var(--erp-line, #e0e0e0) !important;
    border-radius: 8px !important;
    background: var(--erp-line, #e0e0e0) !important;
    overflow: hidden !important;
}
.fincore-dashboard-page .dash-kpi-card {
    min-height: 88px !important;
    border: 0 !important;
    border-radius: 0 !important;
    box-shadow: none !important;
    background: var(--erp-surface, #ffffff) !important;
    padding: 13px 14px !important;
    grid-template-columns: 32px minmax(0, 1fr) !important;
    align-items: center !important;
}
.fincore-dashboard-page .dash-kpi-card:hover,
.fincore-dashboard-page .dash-kpi-card.is-active {
    transform: none !important;
    box-shadow: none !important;
    background: var(--erp-surface-hover, #f1f3f4) !important;
}
.fincore-dashboard-page .dash-kpi-icon {
    width: 32px !important;
    height: 32px !important;
    border-radius: 6px !important;
    box-shadow: none !important;
    background-image: none !important;
}
.fincore-dashboard-page .dash-kpi-icon.blue { background: var(--erp-info-soft, #e8f0fe) !important; color: var(--erp-info, #68baea) !important; }
.fincore-dashboard-page .dash-kpi-icon.green { background: var(--erp-success-soft, #e6f4ea) !important; color: var(--erp-success, #137333) !important; }
.fincore-dashboard-page .dash-kpi-icon.orange { background: var(--erp-warning-soft, #fef7e0) !important; color: var(--erp-warning, #8d6605) !important; }
.fincore-dashboard-page .dash-kpi-icon.red { background: var(--erp-danger-soft, #fce8e6) !important; color: var(--erp-danger, #b3261e) !important; }
.fincore-dashboard-page .dash-kpi-icon.purple { background: var(--erp-primary-soft, #e8f0fe) !important; color: var(--erp-primary, #537D96) !important; }
.fincore-dashboard-page .dash-kpi-card small {
    font-size: 10px !important;
    font-weight: 650 !important;
    letter-spacing: 0.055em !important;
    text-transform: uppercase !important;
    color: var(--erp-muted, #5f6368) !important;
    margin: 0 !important;
}
.fincore-dashboard-page .dash-kpi-card strong {
    font-size: 25px !important;
    font-weight: 650 !important;
    letter-spacing: -0.035em !important;
    color: var(--erp-text, #202124) !important;
    margin: 3px 0 0 !important;
}
.fincore-dashboard-page .dash-kpi-card span.note {
    margin-top: 5px !important;
    font-size: 11px !important;
    font-weight: 500 !important;
    color: var(--erp-muted, #5f6368) !important;
}
.fincore-dashboard-page .dash-mini-btn {
    color: var(--erp-primary, #537D96) !important;
    font-weight: 600 !important;
}
.fincore-dashboard-page .dash-line-chart svg polyline:first-child {
    stroke: var(--erp-primary, #537D96) !important;
}
.fincore-dashboard-page .dash-module-card {
    border-radius: var(--erp-radius-card, 8px) !important;
    border: 1px solid var(--erp-line, #e0e0e0) !important;
    box-shadow: none !important;
}

@media (max-width: 900px) {
    .fincore-dashboard-page .dash-period-card,
    .fincore-dashboard-page .dash-period-card.is-custom {
        max-width: none !important;
        width: 100% !important;
    }
    .fincore-dashboard-page .dash-graphs-grid {
        grid-template-columns: 1fr !important;
    }
}

.fincore-dashboard-page,
.finance-main-content > .fincore-dashboard-page {
    display: block !important;
    visibility: visible !important;
    opacity: 1 !important;
    width: 100% !important;
    max-width: none !important;
    min-width: 0 !important;
    color: var(--erp-text, #202124) !important;
}
.fincore-dashboard-page .dash-dashboard-head {
    display: flex !important;
    visibility: visible !important;
    opacity: 1 !important;
}
.fincore-dashboard-page .dash-kpi-row,
.fincore-dashboard-page .dash-graphs-grid {
    display: grid !important;
    visibility: visible !important;
    opacity: 1 !important;
}
.fincore-dashboard-page .dash-card,
.fincore-dashboard-page .dash-kpi-card,
.fincore-dashboard-page .dash-dashboard-title {
    visibility: visible !important;
    opacity: 1 !important;
}
.fincore-dashboard-page .dash-dashboard-title h1,
.fincore-dashboard-page .dash-kpi-card,
.fincore-dashboard-page .dash-kpi-card strong,
.fincore-dashboard-page .dash-card-head strong {
    color: var(--erp-text, #202124) !important;
}

</style>
