<?php
$apDataUrl = site_url('finance/accounts-payable/data');
$apSaveUrl = site_url('finance/accounts-payable/save');
$apDeleteUrl = site_url('finance/accounts-payable/delete');
$apDuplicateUrl = site_url('finance/accounts-payable/duplicate');
$apImportUrl = site_url('finance/accounts-payable/import');
$apAuthQuery = isset($finance_auth_query) ? (string) $finance_auth_query : '';
$apCompanyId = isset($company_id) ? (int) $company_id : 0;
?>
<section class="finance-page fincore-ap-page" data-ap-page>
    <style>
        .fincore-ap-page {
            --ap-card: var(--finance-surface, #ffffff);
            --ap-card-soft: var(--finance-surface-2, #f8fafc);
            --ap-text: var(--finance-text, #162033);
            --ap-muted: var(--finance-muted, #6b7280);
            --ap-line: var(--finance-line, #e5eaf2);
            --ap-blue: var(--finance-blue, #2563eb);
            --ap-blue-soft: var(--finance-blue-soft, #eff6ff);
            --ap-blue-line: var(--finance-blue-line, #bfdbfe);
            --ap-green: var(--finance-green, #059669);
            --ap-orange: var(--finance-orange, #d97706);
            --ap-red: var(--finance-red, #dc2626);
            --ap-shadow: var(--finance-shadow, 0 18px 45px rgba(15, 23, 42, 0.08));
            width: 100%;
            max-width: none;
            min-width: 0;
            color: var(--ap-text);
        }
        .fincore-ap-page *, .fincore-ap-page *::before, .fincore-ap-page *::after { box-sizing: border-box; }
        .fincore-ap-page button, .fincore-ap-page input, .fincore-ap-page select, .fincore-ap-page textarea { font: inherit; }
        .fincore-ap-page button { cursor: pointer; }
        .ap-card { background: var(--ap-card); border: 1px solid var(--ap-line); border-radius: 22px; box-shadow: 0 10px 28px rgba(15, 23, 42, 0.055); }
        .ap-top-actions { display:flex; align-items:center; justify-content:flex-end; gap:8px; flex-wrap:wrap; margin-bottom:12px; }
        .ap-btn, .ap-primary-btn, .ap-icon-btn { border:1px solid var(--ap-line); background:#fff; color:var(--ap-text); border-radius:11px; min-height:36px; padding:8px 11px; font-size:11px; font-weight:650; display:inline-flex; align-items:center; justify-content:center; gap:7px; white-space:nowrap; transition:.18s ease; }
        .ap-btn:hover, .ap-icon-btn:hover { background:var(--ap-blue-soft); border-color:var(--ap-blue-line); color:var(--ap-blue); }
        .ap-primary-btn { background:var(--ap-blue); border-color:var(--ap-blue); color:#fff; box-shadow:0 10px 22px rgba(37, 99, 235, .20); }
        .ap-primary-btn:hover { transform:translateY(-1px); }
        .ap-icon-btn { width:34px; height:34px; padding:0; }
        .ap-btn svg, .ap-primary-btn svg, .ap-icon-btn svg { width:15px; height:15px; }
        .ap-filters { display:grid; grid-template-columns:minmax(250px,1.35fr) repeat(5,minmax(130px,.7fr)); gap:8px; align-items:center; margin-bottom:12px; padding:10px; background:linear-gradient(180deg,#ffffff 0%,#f8fbff 100%); }
        .ap-date-range { display:none; grid-template-columns:repeat(2,minmax(120px,1fr)); gap:8px; grid-column:1 / -1; }
        .ap-date-range.is-visible { display:grid; }
        .ap-search, .ap-select, .ap-input, .ap-textarea { width:100%; min-height:36px; border:1px solid var(--ap-line); border-radius:11px; background:#fff; color:var(--ap-text); outline:none; padding:8px 10px; font-size:11px; font-weight:600; }
        .ap-search-wrap { position:relative; }
        .ap-search-wrap i { position:absolute; left:10px; top:50%; width:15px; height:15px; transform:translateY(-50%); color:var(--ap-muted); }
        .ap-search-wrap .ap-search { padding-left:32px; }
        .ap-kpi-row { display:grid; grid-template-columns:repeat(6,minmax(0,1fr)); gap:8px; margin-bottom:12px; width:100%; }
        .ap-kpi { min-height:78px; border:1px solid var(--ap-line); background:linear-gradient(180deg,#ffffff 0%,#f8fbff 100%); border-radius:14px; padding:9px; display:grid; grid-template-columns:30px minmax(0,1fr); gap:8px; align-items:center; text-align:left; box-shadow:0 6px 16px rgba(15,23,42,.05); }
        .ap-kpi:hover, .ap-kpi.is-active { border-color:rgba(37,99,235,.38); transform:translateY(-1px); background:var(--ap-blue-soft); }
        .ap-kpi-icon { width:30px; height:30px; border-radius:10px; display:inline-flex; align-items:center; justify-content:center; }
        .ap-kpi-icon svg { width:15px; height:15px; }
        .ap-kpi-icon.blue { background:var(--ap-blue-soft); color:var(--ap-blue); }
        .ap-kpi-icon.green { background:rgba(5,150,105,.10); color:var(--ap-green); }
        .ap-kpi-icon.orange { background:rgba(217,119,6,.12); color:var(--ap-orange); }
        .ap-kpi-icon.red { background:rgba(220,38,38,.10); color:var(--ap-red); }
        .ap-kpi small { display:block; color:#475569; font-size:9px; font-weight:650; line-height:1.1; margin-bottom:4px; }
        .ap-kpi strong { display:block; color:#061329; font-size:13px; font-weight:650; line-height:1.08; white-space:nowrap; }
        .ap-kpi span.note, .ap-kpi .note { display:block; margin-top:4px; color:var(--ap-muted); font-size:8.5px; line-height:1.1; font-weight:650; }
        .ap-main-panel { min-width:0; overflow:hidden; }
        .ap-panel-head { padding:12px 14px 0; display:flex; flex-wrap:wrap; justify-content:space-between; align-items:flex-start; gap:10px; }
        .ap-section-title strong { display:block; color:#061329; font-size:13px; font-weight:650; }
        .ap-section-title span { display:block; margin-top:3px; color:var(--ap-muted); font-size:11px; font-weight:550; line-height:1.3; }
        .ap-tabs { display:flex; gap:7px; padding:12px 14px 0; overflow-x:auto; scrollbar-width:thin; }
        .ap-tab { flex:0 0 auto; border:1px solid var(--ap-line); background:#fff; color:#334155; border-radius:999px; padding:8px 11px; font-size:10.5px; font-weight:650; white-space:nowrap; transition:.18s ease; }
        .ap-tab:hover, .ap-tab.is-active { background:var(--ap-blue-soft); border-color:var(--ap-blue-line); color:var(--ap-blue); }
        .ap-table-wrap { width:100%; overflow-x:auto; padding:12px 14px 0; }
        .ap-table { width:100%; min-width:1120px; border-collapse:separate; border-spacing:0; }
        .ap-table th, .ap-table td { border-bottom:1px solid var(--ap-line); padding:11px 9px; text-align:left; font-size:12px; font-weight:550; white-space:nowrap; vertical-align:middle; }
        .ap-table th { position:sticky; top:0; z-index:1; color:#475569; background:var(--ap-card-soft); font-weight:650; }
        .ap-table-actions { display:inline-flex; align-items:center; gap:6px; }
        .ap-badge { display:inline-flex; align-items:center; justify-content:center; border-radius:999px; padding:4px 9px; font-size:10.5px; font-weight:650; background:var(--ap-blue-soft); color:var(--ap-blue); }
        .ap-badge.is-green { background:#ecfdf5; color:var(--ap-green); }
        .ap-badge.is-orange { background:#fff7ed; color:var(--ap-orange); }
        .ap-badge.is-red { background:#fef2f2; color:var(--ap-red); }
        .ap-badge.is-muted { background:#f1f5f9; color:#64748b; }
        .ap-pagination { display:flex; justify-content:space-between; align-items:center; gap:12px; padding:12px 14px 14px; color:var(--ap-muted); font-size:11px; font-weight:600; }
        .ap-detail-panel { display:none; margin-bottom:12px; overflow:hidden; }
        .ap-detail-panel.is-visible { display:block; }
        .ap-detail-head { padding:12px 14px; display:flex; justify-content:space-between; gap:12px; align-items:center; border-bottom:1px solid var(--ap-line); }
        .ap-analytics-bottom { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:12px; margin-top:12px; }
        .ap-side-card { padding:14px; overflow:hidden; }
        .ap-side-title strong { display:block; color:#061329; font-size:13px; font-weight:650; }
        .ap-side-title span { display:block; margin-top:3px; color:var(--ap-muted); font-size:11px; font-weight:550; line-height:1.3; }
        .ap-mini-metrics { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:8px; margin-top:12px; }
        .ap-mini-metric { border:1px solid var(--ap-line); border-radius:14px; background:var(--ap-card-soft); padding:10px; min-width:0; }
        .ap-mini-metric small { display:block; color:var(--ap-muted); font-size:9px; font-weight:650; }
        .ap-mini-metric strong { display:block; margin-top:5px; color:#061329; font-size:12px; font-weight:650; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .ap-chart-list { display:grid; gap:9px; margin-top:14px; }
        .ap-chart-row { display:grid; grid-template-columns:80px minmax(0,1fr) auto; gap:8px; align-items:center; color:#334155; font-size:10.5px; font-weight:650; }
        .ap-chart-track { height:8px; background:#eef2f7; border-radius:999px; overflow:hidden; }
        .ap-chart-bar { height:100%; border-radius:inherit; background:linear-gradient(90deg,#60a5fa,#2563eb); min-width:2px; }
        .ap-vendor-list { display:grid; gap:8px; margin-top:12px; }
        .ap-vendor-row { border:1px solid var(--ap-line); border-radius:14px; background:#fff; padding:10px; display:grid; grid-template-columns:minmax(0,1fr) auto; gap:8px; }
        .ap-vendor-row span { color:#334155; font-size:11px; font-weight:650; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .ap-vendor-row strong { color:#061329; font-size:11px; font-weight:650; white-space:nowrap; }
        .ap-modal-backdrop { position:fixed; inset:0; z-index:70; display:grid; place-items:center; padding:20px; background:rgba(15,23,42,.38); }
        .ap-modal-backdrop[hidden] { display:none !important; }
        .ap-modal { width:min(900px,96vw); max-height:90vh; overflow:hidden; background:#fff; border:1px solid var(--ap-line); border-radius:24px; box-shadow:0 28px 80px rgba(15,23,42,.22); display:flex; flex-direction:column; }
        .ap-modal-head { padding:15px 16px; border-bottom:1px solid var(--ap-line); display:flex; justify-content:space-between; gap:12px; align-items:center; }
        .ap-modal-head strong { display:block; color:#061329; font-size:14px; font-weight:650; }
        .ap-modal-head span { display:block; margin-top:3px; color:var(--ap-muted); font-size:11px; font-weight:550; }
        .ap-modal-body { padding:16px; overflow:auto; }
        .ap-form-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; }
        .ap-field { display:flex; flex-direction:column; gap:6px; min-width:0; }
        .ap-field label { color:var(--ap-muted); font-size:11px; font-weight:650; }
        .ap-field.full { grid-column:1 / -1; }
        .ap-textarea { min-height:96px; resize:vertical; }
        .ap-form-actions { display:flex; justify-content:flex-end; gap:8px; margin-top:14px; }
        .ap-import-help { border:1px dashed var(--ap-blue-line); background:var(--ap-blue-soft); color:#1e3a8a; border-radius:14px; padding:10px; font-size:11px; font-weight:600; line-height:1.45; margin-bottom:12px; }
        .ap-toast { position:fixed; right:22px; bottom:22px; z-index:90; display:none; max-width:min(360px,calc(100vw - 44px)); border:1px solid var(--ap-blue-line); background:#fff; color:var(--ap-text); border-radius:16px; box-shadow:0 18px 50px rgba(15,23,42,.16); padding:11px 13px; font-size:12px; font-weight:650; }
        .ap-toast.is-visible { display:block; }
        .ap-empty { padding:28px 16px; text-align:center; color:var(--ap-muted); font-size:12px; font-weight:600; }
        @media(max-width:1320px){ .ap-kpi-row{grid-template-columns:repeat(3,minmax(0,1fr));} .ap-analytics-bottom{grid-template-columns:1fr;} }
        @media(max-width:1080px){ .ap-filters{grid-template-columns:repeat(2,minmax(0,1fr));} .ap-search-wrap{grid-column:1 / -1;} }
        @media(max-width:760px){ .ap-top-actions{justify-content:flex-start;} .ap-kpi-row,.ap-filters,.ap-form-grid,.ap-mini-metrics,.ap-date-range{grid-template-columns:1fr;} .ap-kpi strong{white-space:normal;} .ap-pagination{align-items:flex-start;flex-direction:column;} }
    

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
    grid-template-columns: repeat(5, minmax(0, 1fr)) !important;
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
.fin-reports-kpis > *:nth-child(n+6) { display: none !important; }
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
    background: var(--erp-surface) !important;
    border: 1px solid var(--erp-line) !important;
    border-radius: var(--erp-radius-md) !important;
    box-shadow: var(--erp-shadow-sm) !important;
    min-height: 96px !important;
    padding: 14px !important;
    display: grid !important;
    grid-template-columns: 36px minmax(0, 1fr) !important;
    gap: 12px !important;
    align-items: start !important;
    overflow: hidden !important;
    text-align: left !important;
}
.vc-kpi::after, .fin-report-kpi-card::after { display: none !important; }
.dash-kpi-icon, .gl-kpi-icon, .vc-kpi span i, .ap-kpi-icon, .ar-kpi-icon,
.bc-kpi-icon, .as-kpi-icon, .inv-kpi-icon, .tx-kpi-icon, .pay-kpi-icon, .fin-report-kpi-icon {
    width: 36px !important;
    height: 36px !important;
    border-radius: var(--erp-radius-sm) !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    background: var(--erp-primary-soft) !important;
    color: var(--erp-primary) !important;
    flex: 0 0 36px !important;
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
    font-size: 22px !important;
    line-height: 1.05 !important;
    font-weight: 600 !important;
    letter-spacing: -0.02em !important;
    white-space: nowrap !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
    margin: 0 !important;
}
.dash-kpi-card span.note, .gl-kpi span span, .vc-kpi small, .ap-kpi .note, .ap-kpi span.note, .ar-kpi .note, .ar-kpi span.note,
.bc-kpi-note, .as-kpi-note, .inv-kpi-note, .tx-kpi-note, .pay-kpi .note, .pay-kpi span.note, .fin-report-kpi-change {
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



/* =========================================================
   COMPANY SETUP PATTERN FIX
   Header -> KPI row -> search/action bar -> table -> charts.
   Visible colors come from global.css variables only.
========================================================= */
.fincore-gl-page,
.fincore-voucher-page,
.fincore-ap-page,
.fincore-ar-page,
.fincore-bc-page,
.fincore-assets-db-page,
.fincore-inv-page,
.fincore-budget-db-page,
.fincore-tax-page,
.fincore-payroll-page {
    display: flex !important;
    flex-direction: column !important;
    gap: 12px !important;
    color: var(--erp-text) !important;
    font-family: var(--inv-font, var(--erp-font, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif)) !important;
}

.gl-page-head,
.vc-head,
.ap-head,
.ar-head,
.bc-head,
.as-head,
.inv-head,
.tx-head,
.pay-head {
    order: 1 !important;
    margin: 0 !important;
    padding: 20px 18px !important;
    background: var(--erp-surface) !important;
    border: 1px solid var(--erp-line) !important;
    border-radius: var(--erp-radius-md, var(--inv-radius-md, 8px)) !important;
    box-shadow: var(--erp-shadow-sm, var(--inv-shadow-sm)) !important;
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    gap: 14px !important;
}

.gl-title,
.vc-title,
.ap-title,
.ar-title,
.bc-title,
.as-title,
.inv-title,
.tx-title,
.pay-title { min-width: 0 !important; }

.gl-title h1,
.vc-title h1,
.ap-title h1,
.ar-title h1,
.bc-title h1,
.as-title h1,
.inv-title h1,
.tx-title h1,
.pay-title h1 {
    margin: 0 !important;
    color: var(--erp-text) !important;
    font-size: 20px !important;
    line-height: 1.15 !important;
    font-weight: 600 !important;
    letter-spacing: -0.02em !important;
}

.gl-title p,
.vc-title p,
.ap-title p,
.ar-title p,
.bc-title p,
.as-title p,
.inv-title p,
.tx-title p,
.pay-title p {
    margin: 4px 0 0 !important;
    color: var(--erp-muted) !important;
    font-size: 11.5px !important;
    line-height: 1.35 !important;
    font-weight: 550 !important;
}

.gl-head-actions,
.vc-top-actions,
.ap-top-actions,
.ar-page-actions,
.bc-toolbar,
.as-toolbar,
.inv-toolbar,
.tx-toolbar,
.pay-toolbar {
    display: flex !important;
    align-items: center !important;
    justify-content: flex-end !important;
    flex-wrap: wrap !important;
    gap: 8px !important;
    margin: 0 !important;
}

.gl-btn, .gl-primary-btn,
.vc-btn, .vc-primary-btn,
.ap-btn, .ap-primary-btn,
.ar-btn, .ar-primary-btn,
.bc-btn, .bc-primary-btn,
.as-btn, .as-primary-btn,
.inv-btn, .inv-primary-btn,
.tx-btn, .tx-primary-btn,
.pay-btn, .pay-primary-btn,
.gl-icon-btn,
.vc-icon-btn,
.ap-icon-btn,
.ar-icon-btn,
.bc-icon-btn,
.as-icon-btn,
.inv-icon-btn,
.tx-icon-btn,
.pay-icon-btn {
    min-height: 34px !important;
    border-radius: var(--erp-radius-sm, var(--inv-radius-sm, 6px)) !important;
    border: 1px solid var(--erp-control-border) !important;
    background: var(--erp-surface) !important;
    color: var(--erp-text) !important;
    box-shadow: none !important;
    font-size: 11.5px !important;
    font-weight: 600 !important;
    padding: 0 11px !important;
}

.gl-primary-btn,
.vc-primary-btn,
.ap-primary-btn,
.ar-primary-btn,
.bc-primary-btn,
.as-primary-btn,
.inv-primary-btn,
.tx-primary-btn,
.pay-primary-btn {
    background: var(--erp-primary) !important;
    border-color: var(--erp-primary) !important;
    color: var(--erp-surface) !important;
}

.gl-btn:hover, .vc-btn:hover, .ap-btn:hover, .ar-btn:hover, .bc-btn:hover,
.as-btn:hover, .inv-btn:hover, .tx-btn:hover, .pay-btn:hover {
    background: var(--erp-surface-hover, var(--erp-primary-soft)) !important;
    border-color: var(--erp-line-strong) !important;
}

.gl-kpi-row,
.vc-kpi-row,
.ap-kpi-row,
.ar-kpi-row,
.bc-kpi-row,
.as-kpi-row,
.inv-kpi-row,
.tx-kpi-row,
.pay-kpi-row {
    order: 2 !important;
    display: grid !important;
    grid-template-columns: repeat(5, minmax(0, 1fr)) !important;
    gap: 10px !important;
    width: 100% !important;
    margin: 0 !important;
}
.gl-kpi-row > *:nth-child(n+6),
.vc-kpi-row > *:nth-child(n+6),
.ap-kpi-row > *:nth-child(n+6),
.ar-kpi-row > *:nth-child(n+6),
.bc-kpi-row > *:nth-child(n+6),
.as-kpi-row > *:nth-child(n+6),
.inv-kpi-row > *:nth-child(n+6),
.tx-kpi-row > *:nth-child(n+6),
.pay-kpi-row > *:nth-child(n+6) { display: none !important; }

.gl-kpi,
.vc-kpi,
.ap-kpi,
.ar-kpi,
.bc-kpi,
.as-kpi,
.inv-kpi,
.tx-kpi,
.pay-kpi {
    min-height: 88px !important;
    background: var(--erp-surface) !important;
    border: 1px solid var(--erp-line) !important;
    border-radius: var(--erp-radius-md, var(--inv-radius-md, 8px)) !important;
    box-shadow: var(--erp-shadow-sm, var(--inv-shadow-sm)) !important;
    padding: 12px !important;
    overflow: hidden !important;
}

.gl-kpi small,
.vc-kpi span,
.ap-kpi small,
.ar-kpi small,
.bc-kpi-title,
.as-kpi-title,
.inv-kpi-title,
.tx-kpi-title,
.pay-kpi small {
    color: var(--erp-muted) !important;
    font-size: 10px !important;
    font-weight: 600 !important;
    line-height: 1.15 !important;
    text-transform: uppercase !important;
    letter-spacing: .03em !important;
}

.gl-kpi strong,
.vc-kpi strong,
.ap-kpi strong,
.ar-kpi strong,
.bc-kpi-value,
.as-kpi-value,
.inv-kpi-value,
.tx-kpi-value,
.pay-kpi strong {
    color: var(--erp-text) !important;
    font-size: 19px !important;
    font-weight: 600 !important;
    line-height: 1.1 !important;
    white-space: nowrap !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
}

.gl-kpi span,
.vc-kpi small,
.ap-kpi .note,
.ap-kpi span.note,
.ar-kpi .note,
.ar-kpi span.note,
.bc-kpi-note,
.as-kpi-note,
.inv-kpi-note,
.tx-kpi-note,
.pay-kpi .note,
.pay-kpi span.note {
    color: var(--erp-muted) !important;
    font-size: 11px !important;
    font-weight: 550 !important;
    line-height: 1.25 !important;
}

.gl-kpi-icon,
.ap-kpi-icon,
.ar-kpi-icon,
.bc-kpi-icon,
.as-kpi-icon,
.inv-kpi-icon,
.tx-kpi-icon,
.pay-kpi-icon,
.vc-kpi span i {
    width: 32px !important;
    height: 32px !important;
    border-radius: var(--erp-radius-md, var(--inv-radius-md, 8px)) !important;
    background: var(--erp-primary-soft) !important;
    color: var(--erp-primary) !important;
}

.gl-filters,
.vc-filters,
.ap-filters,
.ar-filters,
.bc-filters,
.as-filters,
.inv-filters,
.tx-filters,
.pay-filters,
.gl-custom-dates,
.ap-date-range,
.ar-custom-dates,
.bc-custom-dates,
.as-custom-dates,
.inv-custom-dates,
.tx-custom-dates,
.pay-custom-dates {
    order: 3 !important;
    margin: 0 !important;
    padding: 12px !important;
    background: var(--erp-surface) !important;
    border: 1px solid var(--erp-line) !important;
    border-radius: var(--erp-radius-md, var(--inv-radius-md, 8px)) !important;
    box-shadow: var(--erp-shadow-sm, var(--inv-shadow-sm)) !important;
}

.gl-filters,
.vc-filters,
.ap-filters,
.ar-filters,
.bc-filters,
.as-filters,
.inv-filters,
.tx-filters,
.pay-filters {
    grid-template-columns: minmax(220px, 1.4fr) repeat(auto-fit, minmax(138px, 1fr)) !important;
    gap: 8px !important;
    align-items: end !important;
}

.gl-search,
.gl-select,
.gl-input,
.vc-search,
.vc-select,
.vc-input,
.ap-search,
.ap-select,
.ap-input,
.ar-search,
.ar-select,
.ar-input,
.bc-search,
.bc-select,
.bc-input,
.as-search,
.as-select,
.as-input,
.inv-search,
.inv-select,
.inv-input,
.tx-search,
.tx-select,
.tx-input,
.pay-search,
.pay-select,
.pay-input {
    min-height: 34px !important;
    background: var(--erp-surface) !important;
    color: var(--erp-text) !important;
    border: 1px solid var(--erp-control-border) !important;
    border-radius: var(--erp-radius-sm, var(--inv-radius-sm, 6px)) !important;
    font-size: 11.5px !important;
    font-weight: 550 !important;
}

.gl-card,
.vc-card,
.ap-card,
.ar-card,
.bc-card,
.as-card,
.inv-card,
.tx-card,
.pay-card {
    background: var(--erp-surface) !important;
    border: 1px solid var(--erp-line) !important;
    border-radius: var(--erp-radius-md, var(--inv-radius-md, 8px)) !important;
    box-shadow: var(--erp-shadow-sm, var(--inv-shadow-sm)) !important;
}

.gl-workspace-grid,
.vc-main-panel,
.ap-main-panel,
.ar-main-panel,
.bc-main-card,
.as-main-card,
.inv-main-card,
.bc-main-card,
.tx-main-card,
.pay-main-panel {
    order: 4 !important;
    margin: 0 !important;
}

.gl-bottom-analytics,
.ap-analytics-bottom,
.ar-bottom-grid,
.bc-charts,
.as-charts,
.inv-charts,
.tx-charts,
.pay-charts {
    order: 5 !important;
    margin-top: 0 !important;
}

.gl-panel-head,
.vc-panel-head,
.ap-panel-head,
.ar-panel-head,
.bc-section-head,
.as-section-head,
.inv-section-head,
.tx-section-head,
.pay-panel-head {
    padding: 14px 14px 10px !important;
    border-bottom: 1px solid var(--erp-line) !important;
}

.gl-section-title strong,
.vc-section-title strong,
.ap-section-title strong,
.ar-section-title strong,
.bc-section-head strong,
.as-section-head strong,
.inv-section-head strong,
.tx-section-head strong,
.pay-section-title strong,
.bc-chart-title,
.as-chart-title,
.inv-chart-title,
.tx-chart-title,
.pay-chart-title strong {
    color: var(--erp-text) !important;
    font-size: 14px !important;
    font-weight: 600 !important;
}

.gl-section-title span,
.vc-section-title span,
.ap-section-title span,
.ar-section-title span,
.bc-section-head span,
.as-section-head span,
.inv-section-head span,
.tx-section-head span,
.pay-section-title span,
.pay-chart-title span {
    color: var(--erp-muted) !important;
    font-size: 11px !important;
    font-weight: 550 !important;
}

.gl-tabs,
.vc-tabs,
.ap-tabs,
.ar-tabs,
.bc-tabs,
.as-tabs,
.inv-tabs,
.tx-tabs,
.pay-tabs {
    background: var(--erp-surface) !important;
    border-top: 0 !important;
    border-bottom: 1px solid var(--erp-line) !important;
    padding: 8px 12px !important;
    gap: 7px !important;
}

.gl-tab,
.vc-tab,
.ap-tab,
.ar-tab,
.bc-tab,
.as-tab,
.inv-tab,
.tx-tab,
.pay-tab {
    border-radius: var(--erp-radius-sm, var(--inv-radius-sm, 6px)) !important;
    border: 1px solid var(--erp-line) !important;
    background: var(--erp-surface) !important;
    color: var(--erp-text-soft) !important;
    font-size: 11px !important;
    font-weight: 600 !important;
    padding: 7px 10px !important;
}

.gl-tab.is-active,
.vc-tab.is-active,
.ap-tab.is-active,
.ar-tab.is-active,
.bc-tab.is-active,
.as-tab.is-active,
.inv-tab.is-active,
.tx-tab.is-active,
.pay-tab.is-active {
    background: var(--erp-primary-soft) !important;
    border-color: var(--erp-primary-border) !important;
    color: var(--erp-primary) !important;
}

.gl-table-wrap,
.vc-table-wrap,
.ap-table-wrap,
.ar-table-wrap,
.bc-table-wrap,
.as-table-wrap,
.inv-table-wrap,
.tx-table-wrap,
.pay-table-wrap {
    border: 1px solid var(--erp-line) !important;
    border-radius: var(--erp-radius-md, var(--inv-radius-md, 8px)) !important;
    overflow-x: auto !important;
}

.gl-table th, .vc-table th, .ap-table th, .ar-table th, .bc-table th, .as-table th, .inv-table th, .tx-table th, .pay-table th {
    background: var(--erp-surface-soft) !important;
    color: var(--erp-muted) !important;
    font-size: 10.5px !important;
    font-weight: 600 !important;
    text-transform: uppercase !important;
    letter-spacing: .03em !important;
}

.gl-table td, .vc-table td, .ap-table td, .ar-table td, .bc-table td, .as-table td, .inv-table td, .tx-table td, .pay-table td {
    color: var(--erp-text-soft) !important;
    font-size: 11.5px !important;
    font-weight: 550 !important;
    border-bottom: 1px solid var(--erp-line) !important;
}

.gl-empty,
.vc-empty,
.ap-empty,
.ar-empty,
.bc-empty,
.as-empty,
.inv-empty,
.tx-empty,
.pay-empty {
    color: var(--erp-muted) !important;
    background: var(--erp-surface) !important;
}

@media (max-width: 1280px) {
    .gl-kpi-row,
    .vc-kpi-row,
    .ap-kpi-row,
    .ar-kpi-row,
    .bc-kpi-row,
    .as-kpi-row,
    .inv-kpi-row,
    .tx-kpi-row,
    .pay-kpi-row { grid-template-columns: repeat(3, minmax(0, 1fr)) !important; }
}
@media (max-width: 760px) {
    .gl-page-head,
    .vc-head,
    .ap-head,
    .ar-head,
    .bc-head,
    .as-head,
    .inv-head,
    .tx-head,
    .pay-head { flex-direction: column !important; align-items: stretch !important; }
    .gl-head-actions,
    .vc-top-actions,
    .ap-top-actions,
    .ar-page-actions,
    .bc-toolbar,
    .as-toolbar,
    .inv-toolbar,
    .tx-toolbar,
    .pay-toolbar { justify-content: flex-start !important; }
    .gl-kpi-row,
    .vc-kpi-row,
    .ap-kpi-row,
    .ar-kpi-row,
    .bc-kpi-row,
    .as-kpi-row,
    .inv-kpi-row,
    .tx-kpi-row,
    .pay-kpi-row,
    .gl-filters,
    .vc-filters,
    .ap-filters,
    .ar-filters,
    .bc-filters,
    .as-filters,
    .inv-filters,
    .tx-filters,
    .pay-filters { grid-template-columns: 1fr !important; }
}



/* FINAL FILTER BAR STANDARD: search + period + status + priority */
.ap-filters { display: flex !important; align-items: center !important; gap: 8px !important; flex-wrap: nowrap !important; padding: 10px !important; margin: 0 0 14px !important; background: var(--erp-surface) !important; border: 1px solid var(--erp-line) !important; border-radius: var(--erp-radius-md) !important; box-shadow: var(--erp-shadow-sm) !important; }
.ap-search-wrap { flex: 1 1 360px !important; min-width: 260px !important; }
.ap-filters .ap-select { flex: 0 0 160px !important; }
.ap-date-range { flex: 0 0 320px !important; }
.ap-filters .ap-search, .ap-filters .ap-select, .ap-filters .ap-input { min-height: 38px !important; border-radius: var(--erp-radius-sm) !important; border: 1px solid var(--erp-control-border) !important; background: var(--erp-surface) !important; color: var(--erp-text) !important; font-weight: 600 !important; }
@media (max-width: 980px) { .ap-filters { flex-wrap: wrap !important; } .ap-search-wrap, .ap-filters .ap-select, .ap-date-range { flex: 1 1 100% !important; min-width: 0 !important; } }
</style>

    <div class="ap-toast" data-ap-toast></div>

    

    <div class="ap-head">
        <div class="ap-title">
            <h1>Accounts Payable</h1>
            <p>Vendor invoices, payments, purchase orders and payable ledger.</p>
        </div>
        <div class="ap-top-actions">
        <button class="ap-btn" type="button" data-ap-action="import"><i data-lucide="upload"></i> Import</button>
        <button class="ap-btn" type="button" data-ap-action="export"><i data-lucide="download"></i> Export</button>
        <button class="ap-primary-btn" type="button" data-ap-action="create"><i data-lucide="plus"></i> Add Record</button>
    </div>
    </div>

    <div class="ap-kpi-row" data-ap-kpis></div>

<div class="ap-filters ap-card">
        <div class="ap-search-wrap"><i data-lucide="search"></i><input class="ap-search" type="search" placeholder="Search vendor, PO, invoice, reference, status..." data-ap-search></div>
        <select class="ap-select" data-ap-filter="period">
            <option value="all" selected>All Periods</option>
            <option value="today">Today</option>
            <option value="week">This Week</option>
            <option value="month">This Month</option>
            <option value="year">This Year</option>
            <option value="custom">Custom Date</option>
        </select>
        <select class="ap-select" data-ap-filter="status">
            <option value="all">All Status</option><option value="Open">Open</option><option value="Partially Paid">Partially Paid</option><option value="Paid">Paid</option><option value="Pending Approval">Pending Approval</option><option value="Overdue">Overdue</option><option value="Draft">Draft</option><option value="Approved">Approved</option><option value="Closed">Closed</option>
        </select>
        <select class="ap-select" data-ap-filter="priority">
            <option value="all">All Priority</option><option value="Critical">Critical</option><option value="High">High</option><option value="Normal">Normal</option><option value="Low">Low</option>
        </select>
        <div class="ap-date-range" data-ap-date-range>
            <input class="ap-input" type="date" data-ap-filter="from_date" aria-label="From date">
            <input class="ap-input" type="date" data-ap-filter="to_date" aria-label="To date">
        </div>
    </div>

    <article class="ap-card ap-detail-panel" data-ap-detail-panel></article>

    <article class="ap-card ap-main-panel">
        <div class="ap-panel-head">
            <div class="ap-section-title"><strong data-ap-active-title>Purchase Orders</strong><span data-ap-active-subtitle>Loading from finance database...</span></div>
            <div class="ap-top-actions" style="margin:0;"><button class="ap-btn" type="button" data-ap-action="refresh"><i data-lucide="refresh-cw"></i> Refresh</button></div>
        </div>
        <div class="ap-tabs" data-ap-tabs></div>
        <div data-ap-table></div>
    </article>

    <section class="ap-analytics-bottom" data-ap-analytics></section>

    <div class="ap-modal-backdrop" data-ap-modal hidden>
        <form class="ap-modal" data-ap-form>
            <div class="ap-modal-head">
                <div><strong data-ap-modal-title>Add Record</strong><span data-ap-modal-subtitle>Saved directly into finance_db.</span></div>
                <button class="ap-icon-btn" type="button" data-ap-action="close-modal"><i data-lucide="x"></i></button>
            </div>
            <div class="ap-modal-body"><div class="ap-form-grid" data-ap-form-grid></div><div class="ap-form-actions"><button class="ap-btn" type="button" data-ap-action="close-modal">Cancel</button><button class="ap-primary-btn" type="submit">Save</button></div></div>
        </form>
    </div>

    <div class="ap-modal-backdrop" data-ap-import-modal hidden>
        <form class="ap-modal" data-ap-import-form>
            <div class="ap-modal-head">
                <div><strong>Import Accounts Payable Rows</strong><span>Paste CSV using DB column keys in the header row.</span></div>
                <button class="ap-icon-btn" type="button" data-ap-action="close-import"><i data-lucide="x"></i></button>
            </div>
            <div class="ap-modal-body">
                <div class="ap-import-help">Example for invoices: invoice_number,vendor_name,invoice_date,due_date,total_amount,paid_amount,balance_due,invoice_status,priority</div>
                <textarea class="ap-textarea" data-ap-import-text placeholder="Paste CSV here..."></textarea>
                <div class="ap-form-actions"><button class="ap-btn" type="button" data-ap-action="close-import">Cancel</button><button class="ap-primary-btn" type="submit">Import</button></div>
            </div>
        </form>
    </div>

    <script>
    (function () {
        var root = document.currentScript ? document.currentScript.closest('[data-ap-page]') : document.querySelector('[data-ap-page]');
        if (!root || root.dataset.apReady === '1') return;
        root.dataset.apReady = '1';

        var urls = {
            data: <?php echo json_encode($apDataUrl); ?>,
            save: <?php echo json_encode($apSaveUrl); ?>,
            del: <?php echo json_encode($apDeleteUrl); ?>,
            duplicate: <?php echo json_encode($apDuplicateUrl); ?>,
            importUrl: <?php echo json_encode($apImportUrl); ?>,
            auth: <?php echo json_encode($apAuthQuery); ?>,
            defaultCompanyId: <?php echo (int) $apCompanyId; ?>
        };
        var state = { tab: 'po', page: 1, per_page: 8, detail_key: '', data: null, editRow: null };
        var debounceTimer = null;

        function el(selector) { return root.querySelector(selector); }
        function els(selector) { return Array.prototype.slice.call(root.querySelectorAll(selector)); }
        function esc(value) { return String(value === null || value === undefined ? '' : value).replace(/[&<>'"]/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[c]; }); }
        function icon(name) { return '<i data-lucide="' + esc(name) + '"></i>'; }
        function toast(message) { var box = el('[data-ap-toast]'); if (!box) return; box.textContent = message; box.classList.add('is-visible'); window.setTimeout(function(){ box.classList.remove('is-visible'); }, 2600); }
        function refreshIcons() { if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons(); }
        function selected(name) { var node = el('[data-ap-filter="' + name + '"]'); return node ? node.value : ''; }
        function activeCompanyId() { return parseInt(selected('company'), 10) || urls.defaultCompanyId || 0; }
        function activeTabConfig() { var tabs = (state.data && state.data.tabs) ? state.data.tabs : []; for (var i = 0; i < tabs.length; i++) if (tabs[i].key === state.tab) return tabs[i]; return tabs[0] || null; }

        function buildUrl(base, extra) {
            var params = new URLSearchParams(urls.auth || '');
            Object.keys(extra || {}).forEach(function (key) { if (extra[key] !== undefined && extra[key] !== null && extra[key] !== '') params.set(key, extra[key]); });
            var query = params.toString();
            return base + (query ? (base.indexOf('?') >= 0 ? '&' : '?') + query : '');
        }

        function collectFilters() {
            return {
                tab: state.tab,
                page: state.page,
                per_page: state.per_page,
                company_id: activeCompanyId(),
                branch_id: selected('branch') || 0,
                period: selected('period') || 'all',
                status: selected('status') || 'all',
                priority: selected('priority') || 'all',
                from_date: selected('from_date'),
                to_date: selected('to_date'),
                search: (el('[data-ap-search]') || {}).value || '',
                detail_key: state.detail_key || ''
            };
        }

        function loadData() {
            var tableBox = el('[data-ap-table]');
            if (tableBox) tableBox.innerHTML = '<div class="ap-empty">Loading database records...</div>';
            fetch(buildUrl(urls.data, collectFilters()), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (res) { return res.json(); })
                .then(function (json) {
                    if (!json || !json.success) throw new Error((json && json.message) || 'Unable to load Accounts Payable data.');
                    state.data = json.data || {};
                    state.tab = state.data.active_tab || state.tab;
                    renderAll();
                })
                .catch(function (err) {
                    if (tableBox) tableBox.innerHTML = '<div class="ap-empty">' + esc(err.message || err) + '</div>';
                    toast(err.message || 'Accounts Payable request failed.');
                });
        }

        function renderAll() {
            renderOptions(); renderKpis(); renderTabs(); renderTable(); renderDetail(); renderAnalytics(); updateCustomDates(); refreshIcons();
        }

        function renderOptions() {
            var data = state.data || {};
            var company = el('[data-ap-filter="company"]');
            var currentCompany = activeCompanyId();
            if (company && data.companies) {
                company.innerHTML = data.companies.map(function (item) { return '<option value="' + esc(item.id) + '">' + esc(item.company_name || item.company_code || ('Company ' + item.id)) + '</option>'; }).join('');
                company.value = String(currentCompany || urls.defaultCompanyId || ((data.companies[0] || {}).id || 0));
            }
            var branch = el('[data-ap-filter="branch"]');
            var currentBranch = selected('branch') || '0';
            if (branch && data.branches) {
                branch.innerHTML = '<option value="0">All Branches</option>' + data.branches.map(function (item) { return '<option value="' + esc(item.id) + '">' + esc(item.branch_name || item.branch_code || ('Branch ' + item.id)) + '</option>'; }).join('');
                branch.value = currentBranch;
            }
        }

        function renderKpis() {
            var box = el('[data-ap-kpis]');
            var kpis = (state.data && state.data.kpis) ? state.data.kpis : [];
            if (!box) return;
            if (window.FinCoreKpi) {
                FinCoreKpi.renderRow(box, kpis, {
                    cardClass: 'ap-kpi fc-kpi-card',
                    isActive: function (k) { return state.detail_key === k.key; },
                    detail: (state.data && state.data.detail && state.detail_key) ? state.data.detail : null,
                    attrs: function (k) { return 'data-kpi-key="' + esc(k.key) + '"'; },
                    emptyHtml: '<div class="fc-kpi-empty">No KPI data found.</div>',
                    afterRender: refreshIcons
                });
                return;
            }
            box.innerHTML = kpis.map(function (kpi) {
                return '<button class="ap-kpi ' + (state.detail_key === kpi.key ? 'is-active' : '') + '" type="button" data-kpi-key="' + esc(kpi.key) + '">' +
                    '<span class="ap-kpi-icon ' + esc(kpi.color || 'blue') + '">' + icon(kpi.icon || 'bar-chart-3') + '</span>' +
                    '<span><small>' + esc(kpi.label) + '</small><strong>' + esc(kpi.value) + '</strong><span>' + esc(kpi.note || '') + '</span></span></button>';
            }).join('');
        }

        function renderTabs() {
            var tabsBox = el('[data-ap-tabs]');
            var tabs = (state.data && state.data.tabs) ? state.data.tabs : [];
            if (!tabsBox) return;
            tabsBox.innerHTML = tabs.map(function (tab) { return '<button class="ap-tab ' + (tab.key === state.tab ? 'is-active' : '') + '" type="button" data-tab="' + esc(tab.key) + '">' + esc(tab.title) + '</button>'; }).join('');
            var cfg = activeTabConfig();
            if (cfg) {
                var title = el('[data-ap-active-title]'); var subtitle = el('[data-ap-active-subtitle]');
                if (title) title.textContent = cfg.title;
                if (subtitle) subtitle.textContent = cfg.subtitle;
            }
        }

        function badgeClass(value) {
            value = String(value || '').toLowerCase();
            if (value.indexOf('paid') >= 0 || value.indexOf('approved') >= 0 || value.indexOf('closed') >= 0) return 'is-green';
            if (value.indexOf('overdue') >= 0 || value.indexOf('failed') >= 0 || value.indexOf('critical') >= 0 || value.indexOf('rejected') >= 0) return 'is-red';
            if (value.indexOf('pending') >= 0 || value.indexOf('partial') >= 0 || value.indexOf('high') >= 0 || value.indexOf('draft') >= 0) return 'is-orange';
            return 'is-muted';
        }

        function renderTable() {
            var box = el('[data-ap-table]');
            var cfg = activeTabConfig();
            var rows = (state.data && state.data.rows) ? state.data.rows : [];
            var page = (state.data && state.data.pagination) ? state.data.pagination : { page: 1, total: 0, total_pages: 1 };
            if (!box || !cfg) return;
            if (!rows.length) {
                box.innerHTML = '<div class="ap-empty">No database records found for the selected filters. Click Add Record or run the AP sample data SQL.</div><div class="ap-pagination"><span>Showing 0 records</span><span>Page 1 of 1</span></div>';
                return;
            }
            var head = '<thead><tr>' + cfg.columns.map(function (col) { return '<th>' + esc(col) + '</th>'; }).join('') + '</tr></thead>';
            var body = '<tbody>' + rows.map(function (row) {
                var cells = cfg.columns.filter(function (c) { return c !== 'Action'; }).map(function (col) {
                    var value = row.cells ? row.cells[col] : '';
                    if (col === 'Status' || col === 'Approval' || col === 'Priority') value = '<span class="ap-badge ' + badgeClass(value) + '">' + esc(value) + '</span>';
                    else value = esc(value);
                    return '<td>' + value + '</td>';
                }).join('');
                return '<tr data-row-id="' + esc(row.id) + '">' + cells + '<td><span class="ap-table-actions"><button class="ap-icon-btn" type="button" title="Edit" data-row-action="edit" data-row-id="' + esc(row.id) + '">' + icon('pencil') + '</button>' + (window.FinCoreSubLedgerGl ? FinCoreSubLedgerGl.renderActionButton('accounts-payable', state.tab, row.id, row.raw && row.raw.gl_posting_status) : '') + '<button class="ap-icon-btn" type="button" title="Duplicate" data-row-action="duplicate" data-row-id="' + esc(row.id) + '">' + icon('copy') + '</button><button class="ap-icon-btn" type="button" title="Delete" data-row-action="delete" data-row-id="' + esc(row.id) + '">' + icon('trash-2') + '</button></span></td></tr>';
            }).join('') + '</tbody>';
            box.innerHTML = '<div class="ap-table-wrap"><table class="ap-table">' + head + body + '</table></div><div class="ap-pagination"><span>Showing ' + esc(rows.length) + ' of ' + esc(page.total || 0) + ' records</span><span><button class="ap-btn" type="button" data-page="prev">Previous</button> Page ' + esc(page.page || 1) + ' of ' + esc(page.total_pages || 1) + ' <button class="ap-btn" type="button" data-page="next">Next</button></span></div>';
        }

        function renderDetail() {
            var box = el('[data-ap-detail-panel]');
            if (box) { box.classList.remove('is-visible'); box.innerHTML = ''; }
        }

        function renderAnalytics() {
            var box = el('[data-ap-analytics]');
            var analytics = (state.data && state.data.analytics) ? state.data.analytics : {};
            if (!box) return;
            box.innerHTML = renderHealth(analytics.payable_health || []) + renderBars('Ageing Buckets', 'Open balance grouped by due-day risk.', analytics.aging || []) + renderBars('Payment Flow', 'Invoice value, paid amount and outstanding exposure.', analytics.payment_flow || []) + renderVendors(analytics.top_vendors || []);
        }
        function renderHealth(items) { return '<article class="ap-card ap-side-card"><div class="ap-side-title"><strong>Payable Health</strong><span>Immediate control view for supplier exposure.</span></div><div class="ap-mini-metrics">' + items.map(function (x) { return '<div class="ap-mini-metric"><small>' + esc(x.label) + '</small><strong>' + esc(x.value) + '</strong></div>'; }).join('') + '</div></article>'; }
        function renderBars(title, subtitle, items) { return '<article class="ap-card ap-side-card"><div class="ap-side-title"><strong>' + esc(title) + '</strong><span>' + esc(subtitle) + '</span></div><div class="ap-chart-list">' + (items.length ? items.map(function (x) { return '<div class="ap-chart-row"><span>' + esc(x.label) + '</span><div class="ap-chart-track"><div class="ap-chart-bar" style="width:' + Math.max(2, parseFloat(x.percent || 0)) + '%"></div></div><strong>' + esc(x.value) + '</strong></div>'; }).join('') : '<div class="ap-empty">No chart data.</div>') + '</div></article>'; }
        function renderVendors(items) { return '<article class="ap-card ap-side-card"><div class="ap-side-title"><strong>Top Vendor Exposure</strong><span>Highest open supplier balances from database records.</span></div><div class="ap-vendor-list">' + (items.length ? items.map(function (x) { return '<div class="ap-vendor-row"><span>' + esc(x.label) + '</span><strong>' + esc(x.value) + '</strong></div>'; }).join('') : '<div class="ap-empty">No vendor balance data.</div>') + '</div></article>'; }

        function openModal(row) {
            var cfg = activeTabConfig(); if (!cfg) return;
            state.editRow = row || null;
            var modal = el('[data-ap-modal]'); var grid = el('[data-ap-form-grid]');
            el('[data-ap-modal-title]').textContent = row ? 'Edit ' + cfg.title : 'Add ' + cfg.title;
            grid.innerHTML = cfg.fields.map(function (field) {
                var value = row && row.raw ? (row.raw[field.key] || '') : '';
                var full = field.type === 'textarea' ? ' full' : '';
                return '<div class="ap-field' + full + '"><label>' + esc(field.label) + '</label>' + inputFor(field, value) + '</div>';
            }).join('');
            modal.hidden = false; refreshIcons();
        }
        function inputFor(field, value) {
            if (field.type === 'textarea') return '<textarea class="ap-textarea" data-field="' + esc(field.key) + '">' + esc(value) + '</textarea>';
            if (field.type === 'select') return '<select class="ap-select" data-field="' + esc(field.key) + '">' + (field.options || []).map(function (o) { return '<option value="' + esc(o) + '" ' + (String(value) === String(o) ? 'selected' : '') + '>' + esc(o) + '</option>'; }).join('') + '</select>';
            if (field.type === 'branch') { var branches = (state.data && state.data.branches) ? state.data.branches : []; return '<select class="ap-select" data-field="branch_id"><option value="">No Branch</option>' + branches.map(function (b) { return '<option value="' + esc(b.id) + '" ' + (String(value) === String(b.id) ? 'selected' : '') + '>' + esc(b.branch_name || b.branch_code) + '</option>'; }).join('') + '</select>'; }
            return '<input class="ap-input" data-field="' + esc(field.key) + '" type="' + esc(field.type || 'text') + '" value="' + esc(value) + '" placeholder="' + esc(field.placeholder || '') + '">';
        }
        function closeModal() { var modal = el('[data-ap-modal]'); if (modal) modal.hidden = true; state.editRow = null; }
        function closeImport() { var modal = el('[data-ap-import-modal]'); if (modal) modal.hidden = true; }

        function saveForm(evt) {
            evt.preventDefault();
            var payload = { company_id: activeCompanyId() };
            if (state.editRow && state.editRow.id) payload.id = state.editRow.id;
            els('[data-field]').forEach(function (input) { payload[input.dataset.field] = input.value; });
            fetch(buildUrl(urls.save + '/' + encodeURIComponent(state.tab), {}), { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: JSON.stringify(payload) })
                .then(function (res) { return res.json(); })
                .then(function (json) { if (!json.success) throw new Error(json.message || 'Save failed.'); closeModal(); toast(json.message || 'Saved'); loadData(); })
                .catch(function (err) { toast(err.message || 'Save failed.'); });
        }

        function deleteRow(id) {
            if (!confirm('Do you want to delete this Accounts Payable record?')) return;
            fetch(buildUrl(urls.del + '/' + encodeURIComponent(state.tab) + '/' + encodeURIComponent(id), { company_id: activeCompanyId() }), { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (res) { return res.json(); })
                .then(function (json) { if (!json.success) throw new Error(json.message || 'Delete failed.'); toast('Deleted'); loadData(); })
                .catch(function (err) { toast(err.message || 'Delete failed.'); });
        }
        function duplicateRow(id) {
            fetch(buildUrl(urls.duplicate + '/' + encodeURIComponent(state.tab) + '/' + encodeURIComponent(id), { company_id: activeCompanyId() }), { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (res) { return res.json(); })
                .then(function (json) { if (!json.success) throw new Error(json.message || 'Duplicate failed.'); toast('Duplicated'); loadData(); })
                .catch(function (err) { toast(err.message || 'Duplicate failed.'); });
        }
        function importForm(evt) {
            evt.preventDefault();
            var text = (el('[data-ap-import-text]') || {}).value || '';
            fetch(buildUrl(urls.importUrl + '/' + encodeURIComponent(state.tab), {}), { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: JSON.stringify({ company_id: activeCompanyId(), csv_text: text }) })
                .then(function (res) { return res.json(); })
                .then(function (json) { if (!json.success) throw new Error(json.message || 'Import failed.'); closeImport(); toast(json.message || 'Imported'); loadData(); })
                .catch(function (err) { toast(err.message || 'Import failed.'); });
        }
        function updateCustomDates() { var range = el('[data-ap-date-range]'); if (range) range.classList.toggle('is-visible', selected('period') === 'custom'); }
        function exportCsv() {
            var cfg = activeTabConfig(); var rows = (state.data && state.data.rows) ? state.data.rows : []; if (!cfg) return;
            var cols = cfg.columns.filter(function (c) { return c !== 'Action'; });
            var csv = [cols.join(',')].concat(rows.map(function (r) { return cols.map(function (c) { return '"' + String((r.cells || {})[c] || '').replace(/"/g, '""') + '"'; }).join(','); })).join('\n');
            var blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' }); var a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = 'accounts-payable-' + state.tab + '.csv'; a.click(); URL.revokeObjectURL(a.href);
        }

        root.addEventListener('click', function (evt) {
            var tab = evt.target.closest('[data-tab]'); if (tab) { state.tab = tab.dataset.tab; state.page = 1; state.detail_key = ''; loadData(); return; }
            var kpi = evt.target.closest('[data-kpi-key]'); if (kpi) { state.detail_key = state.detail_key === kpi.dataset.kpiKey ? '' : kpi.dataset.kpiKey; state.page = 1; loadData(); return; }
            var action = evt.target.closest('[data-ap-action]'); if (action) {
                var a = action.dataset.apAction;
                if (a === 'create') openModal(null); else if (a === 'refresh') loadData(); else if (a === 'export') exportCsv(); else if (a === 'import') { el('[data-ap-import-modal]').hidden = false; } else if (a === 'close-modal') closeModal(); else if (a === 'close-import') closeImport(); else if (a === 'clear-detail') { state.detail_key = ''; loadData(); }
                return;
            }
            var rowAction = evt.target.closest('[data-row-action]'); if (rowAction) {
                var id = parseInt(rowAction.dataset.rowId, 10); var rows = (state.data && state.data.rows) ? state.data.rows : []; var row = null; rows.forEach(function (r) { if (parseInt(r.id, 10) === id) row = r; });
                if (rowAction.dataset.rowAction === 'edit') openModal(row); else if (rowAction.dataset.rowAction === 'delete') deleteRow(id); else if (rowAction.dataset.rowAction === 'duplicate') duplicateRow(id);
                return;
            }
            var pageBtn = evt.target.closest('[data-page]'); if (pageBtn) { var p = state.data.pagination || { page: 1, total_pages: 1 }; if (pageBtn.dataset.page === 'prev' && state.page > 1) state.page--; if (pageBtn.dataset.page === 'next' && state.page < parseInt(p.total_pages || 1, 10)) state.page++; loadData(); }
        });
        root.addEventListener('change', function (evt) { if (evt.target.matches('[data-ap-filter]')) { state.page = 1; state.detail_key = ''; updateCustomDates(); loadData(); } });
        var search = el('[data-ap-search]'); if (search) search.addEventListener('input', function () { clearTimeout(debounceTimer); debounceTimer = setTimeout(function () { state.page = 1; loadData(); }, 280); });
        var form = el('[data-ap-form]'); if (form) form.addEventListener('submit', saveForm);
        var importFrm = el('[data-ap-import-form]'); if (importFrm) importFrm.addEventListener('submit', importForm);
        if (window.FinCoreSubLedgerGl) { FinCoreSubLedgerGl.bind(root, 'accounts-payable', function () { return state.tab; }, loadData); }

        if (window.FinCore && typeof window.FinCore.setTitle === 'function') window.FinCore.setTitle('Accounts Payable');
        loadData(); refreshIcons();
    })();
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

