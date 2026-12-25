<?php
$settingsApiBase = function_exists('site_url') ? site_url('finance/settings') : '/index.php/finance/settings';
$settingsAuthQuery = isset($finance_auth_query) ? (string) $finance_auth_query : '';
?>
<section class="finance-page fincore-settings-page" data-fincore-settings-page>
    <style>
        .fincore-settings-page{--set-card:var(--finance-surface,#fff);--set-soft:var(--finance-surface-2,#f8fafc);--set-text:var(--finance-text,#162033);--set-muted:var(--finance-muted,#6b7280);--set-line:var(--finance-line,#e5eaf2);--set-blue:var(--finance-blue,#2563eb);--set-blue-soft:var(--finance-blue-soft,#eff6ff);--set-blue-line:var(--finance-blue-line,#bfdbfe);--set-green:var(--finance-green,#059669);--set-orange:var(--finance-orange,#d97706);--set-red:var(--finance-red,#dc2626);--set-purple:#7c3aed;width:100%;min-width:0;color:var(--set-text)}
        .fincore-settings-page *{box-sizing:border-box}.fincore-settings-page button,.fincore-settings-page input,.fincore-settings-page select{font:inherit}.fincore-settings-page button{cursor:pointer}
        .set-card{background:var(--set-card);border:1px solid var(--set-line);border-radius:24px;box-shadow:0 10px 28px rgba(15,23,42,.055)}
        .set-head{display:flex;justify-content:flex-end;align-items:center;gap:8px;margin-bottom:12px}.set-actions{display:flex;gap:8px;flex-wrap:wrap}.set-btn,.set-primary-btn{border:1px solid var(--set-line);background:#fff;color:var(--set-text);border-radius:11px;min-height:38px;padding:8px 14px;font-size:11px;font-weight:650;display:inline-flex;align-items:center;justify-content:center;gap:7px;white-space:nowrap}.set-btn:hover{background:var(--set-blue-soft);border-color:var(--set-blue-line);color:var(--set-blue)}.set-primary-btn{background:var(--set-blue);border-color:var(--set-blue);color:#fff;box-shadow:0 10px 22px rgba(37,99,235,.20)}.set-btn svg,.set-primary-btn svg{width:15px;height:15px}
        .set-kpi-row{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin-bottom:12px}.set-kpi{min-height:78px;border:1px solid var(--set-line);background:linear-gradient(180deg,#fff 0%,#f8fbff 100%);border-radius:14px;padding:9px;display:grid;grid-template-columns:30px minmax(0,1fr);gap:8px;align-items:center;text-align:left;box-shadow:0 6px 16px rgba(15,23,42,.05)}.set-kpi:hover{transform:translateY(-1px);border-color:var(--set-blue-line)}.set-kpi-icon{width:30px;height:30px;border-radius:10px;display:inline-flex;align-items:center;justify-content:center}.set-kpi-icon svg{width:15px;height:15px}.set-kpi-icon.blue{background:var(--set-blue-soft);color:var(--set-blue)}.set-kpi-icon.green{background:#ecfdf5;color:var(--set-green)}.set-kpi-icon.orange{background:#fff7ed;color:var(--set-orange)}.set-kpi-icon.red{background:#fef2f2;color:var(--set-red)}.set-kpi-icon.purple{background:rgba(124,58,237,.10);color:var(--set-purple)}.set-kpi small{display:block;color:#475569;font-size:9px;font-weight:650;margin-bottom:4px}.set-kpi strong{display:block;color:#061329;font-size:13px;font-weight:650;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.set-kpi span span{display:block;margin-top:4px;color:var(--set-muted);font-size:8.5px;font-weight:650}
        body.finance-dark-mode .set-kpi strong,body.finance-dark-mode .set-panel-title strong,body.finance-dark-mode .set-chart-title strong,body.finance-dark-mode .set-mini-row strong{color:#f8fafc}body.finance-dark-mode .set-kpi small,body.finance-dark-mode .set-field label{color:#cbd5e1}
        .set-grid{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(340px,.62fr);gap:12px;align-items:start}.set-panel{padding:16px;min-width:0}.set-panel-title{margin-bottom:14px}.set-panel-title strong,.set-chart-title strong{display:block;color:#061329;font-size:13px;font-weight:650}.set-panel-title span,.set-chart-title span{display:block;margin-top:4px;color:var(--set-muted);font-size:11px;font-weight:550;line-height:1.35}.set-appearance{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-bottom:14px}.set-appearance-btn{height:40px;border:1px solid #dbe5f3;background:#fff;color:#061329;border-radius:12px;font-size:13px;font-weight:650}.set-appearance-btn.is-active{border-color:var(--set-blue);background:linear-gradient(180deg,#eef4ff 0%,#f8fbff 100%);color:var(--set-blue)}.set-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.set-field{display:flex;flex-direction:column;gap:6px}.set-field label{color:#53657f;font-size:11px;font-weight:650}.set-field.full{grid-column:1/-1}.set-select,.set-input{width:100%;min-height:38px;border:1px solid var(--set-line);border-radius:11px;background:#fff;color:var(--set-text);outline:none;padding:8px 10px;font-size:11px;font-weight:600}
        body.finance-dark-mode .set-select,body.finance-dark-mode .set-input,body.finance-dark-mode .set-appearance-btn,body.finance-dark-mode .set-notification-card{background:#111827;color:#f8fafc;border-color:rgba(148,163,184,.25)}
        .set-notification-list{display:grid;gap:10px}.set-notification-card{min-height:78px;border:1px solid #dbe5f3;background:#fff;border-radius:14px;padding:12px;display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:12px}.set-notification-card strong{display:block;color:var(--set-text);font-size:12px;font-weight:650}.set-notification-card span{display:block;margin-top:4px;color:var(--set-muted);font-size:10.5px;font-weight:600}.set-toggle{position:relative;width:38px;height:22px;border:0;border-radius:999px;background:#cbd5e1;flex:0 0 38px;padding:0}.set-toggle:after{content:"";position:absolute;top:3px;left:3px;width:16px;height:16px;border-radius:50%;background:#fff;box-shadow:0 2px 8px rgba(15,23,42,.24);transition:.18s ease}.set-toggle.is-on{background:var(--set-blue)}.set-toggle.is-on:after{left:19px}
        .set-detail{display:none;margin:12px 0}.set-detail.is-visible{display:block}.set-detail-inner{padding:14px}.set-table-wrap{width:100%;overflow-x:auto;padding-top:12px}.set-table{width:100%;min-width:760px;border-collapse:separate;border-spacing:0}.set-table th,.set-table td{border-bottom:1px solid var(--set-line);padding:10px 9px;text-align:left;font-size:12px;font-weight:550;white-space:nowrap}.set-table th{background:var(--set-soft);color:#475569;font-weight:650}.set-badge{display:inline-flex;align-items:center;justify-content:center;border-radius:999px;padding:4px 9px;font-size:10.5px;font-weight:650;background:var(--set-blue-soft);color:var(--set-blue)}.set-badge.green{background:#ecfdf5;color:var(--set-green)}.set-badge.orange{background:#fff7ed;color:var(--set-orange)}.set-badge.red{background:#fef2f2;color:var(--set-red)}.set-empty{padding:24px 16px;text-align:center;color:var(--set-muted);font-size:12px;font-weight:600}
        .set-charts{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-top:12px}.set-chart-card{padding:14px}.set-chart-bars{display:grid;gap:9px;margin-top:13px}.set-chart-row{display:grid;grid-template-columns:76px minmax(0,1fr) 52px;gap:8px;align-items:center;color:#334155;font-size:10.5px;font-weight:650}.set-bar-track{height:9px;border-radius:999px;background:#edf2f7;overflow:hidden}.set-bar-fill{display:block;height:100%;width:0;max-width:100%;border-radius:inherit;background:linear-gradient(90deg,#60a5fa,#2563eb)}.set-bar-fill.green{background:linear-gradient(90deg,#34d399,#059669)}.set-bar-fill.orange{background:linear-gradient(90deg,#fbbf24,#d97706)}.set-mini-list{display:grid;gap:8px;margin-top:12px}.set-mini-row{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:8px;border-bottom:1px solid #e8eef7;padding-bottom:8px;color:#334155;font-size:11px;font-weight:600}.set-mini-row:last-child{border-bottom:0}.set-mini-row strong{color:#061329;font-weight:650;white-space:nowrap}.set-toast{position:fixed;right:22px;bottom:22px;z-index:90;display:none;max-width:min(360px,calc(100vw - 44px));border:1px solid var(--set-blue-line);background:#fff;color:var(--set-text);border-radius:16px;box-shadow:0 18px 50px rgba(15,23,42,.16);padding:11px 13px;font-size:12px;font-weight:650}.set-toast.is-visible{display:block}
        @media(max-width:1320px){.set-kpi-row{grid-template-columns:repeat(3,minmax(0,1fr))}.set-charts{grid-template-columns:1fr}}@media(max-width:980px){.set-grid{grid-template-columns:1fr}.set-charts{grid-template-columns:1fr}}@media(max-width:620px){.set-kpi-row,.set-form,.set-appearance{grid-template-columns:1fr}}
    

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

</style>

    <div class="set-toast" data-settings-toast></div>
    <div class="set-head"><div class="set-actions"><button class="set-btn" type="button" data-settings-action="reset"><i data-lucide="rotate-ccw"></i>Reset</button><button class="set-primary-btn" type="button" data-settings-action="save"><i data-lucide="save"></i>Save Settings</button></div></div>
    <div class="set-kpi-row" data-settings-kpis></div>
    <div class="set-detail set-card" data-settings-detail></div>

    <div class="set-grid">
        <section class="set-card set-panel">
            <div class="set-panel-title"><strong>Appearance & Website Defaults</strong><span>These settings control the full Finance website shell, including the top theme button.</span></div>
            <div class="set-appearance"><button class="set-appearance-btn" type="button" data-appearance="light">Light</button><button class="set-appearance-btn" type="button" data-appearance="dark">Dark</button></div>
            <div class="set-form">
                <div class="set-field"><label>Language</label><select class="set-select" data-setting-field="language"><option>English (US)</option><option>English (India)</option><option>Hindi</option><option>Telugu</option><option>Tamil</option></select></div>
                <div class="set-field"><label>Timezone</label><select class="set-select" data-setting-field="timezone"><option>Asia/Kolkata</option><option>Asia/Dubai</option><option>Europe/London</option><option>America/New_York</option><option>UTC</option></select></div>
                <div class="set-field"><label>Date Format</label><select class="set-select" data-setting-field="date_format"><option>May 25, 2026</option><option>25 May 2026</option><option>25/05/2026</option><option>2026-05-25</option></select></div>
                <div class="set-field"><label>Base Currency</label><select class="set-select" data-setting-field="currency"><option>INR - Indian Rupee</option><option>USD - US Dollar</option><option>AED - UAE Dirham</option><option>GBP - British Pound</option></select></div>
                <div class="set-field"><label>Financial Year Start</label><select class="set-select" data-setting-field="financial_year_start"><option>April</option><option>January</option><option>July</option><option>October</option></select></div>
                <div class="set-field"><label>Posting Mode</label><select class="set-select" data-setting-field="posting_mode"><option>Approval first</option><option>Direct posting</option><option>Draft then approve</option></select></div>
            </div>
        </section>
        <section class="set-card set-panel">
            <div class="set-panel-title"><strong>Notifications</strong><span>The top bell icon follows these database settings only.</span></div>
            <div class="set-notification-list">
                <article class="set-notification-card"><div><strong>All Notifications</strong><span>Master switch for the Finance notification bell.</span></div><button class="set-toggle" type="button" data-toggle="all_notifications"></button></article>
                <article class="set-notification-card"><div><strong>Email Notifications</strong><span>Financial summaries, approvals and reports by email.</span></div><button class="set-toggle" type="button" data-toggle="email_notifications"></button></article>
                <article class="set-notification-card"><div><strong>System Notifications</strong><span>Controls the topbar notification bell and in-app alerts.</span></div><button class="set-toggle" type="button" data-toggle="system_notifications"></button></article>
                <article class="set-notification-card"><div><strong>Weekly Reports</strong><span>Automated weekly finance digest.</span></div><button class="set-toggle" type="button" data-toggle="weekly_reports"></button></article>
            </div>
        </section>
    </div>

    <div class="set-charts">
        <article class="set-card set-chart-card"><div class="set-chart-title"><strong>Notification Mix</strong><span>Enabled vs disabled channels.</span></div><div class="set-chart-bars" data-settings-notification-chart></div></article>
        <article class="set-card set-chart-card"><div class="set-chart-title"><strong>Alert Rule Health</strong><span>DB rules grouped by severity.</span></div><div class="set-chart-bars" data-settings-alert-chart></div></article>
        <article class="set-card set-chart-card"><div class="set-chart-title"><strong>Saved Summary</strong><span>Live settings currently stored in finance_db.</span></div><div class="set-mini-list" data-settings-summary></div></article>
    </div>

    <script>
    (function(){'use strict';
    var root=document.currentScript?document.currentScript.closest('[data-fincore-settings-page]'):document.querySelector('[data-fincore-settings-page]');if(!root||root.getAttribute('data-settings-ready')==='1'){return;}root.setAttribute('data-settings-ready','1');
    var apiBase=<?php echo json_encode($settingsApiBase); ?>;var authQuery=<?php echo json_encode($settingsAuthQuery); ?>;var state={detail_key:''};var pageData={settings:{}};
    function withAuth(url){return authQuery?url+(url.indexOf('?')===-1?'?':'&')+authQuery:url;}
    function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(s){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s];});}
    function bool(v){return v===true||v===1||v==='1'||v==='true'||v==='on';}
    function money(v){return String(v==null?'':v);}
    function req(url,opt){opt=opt||{};opt.headers=opt.headers||{};opt.headers['X-Requested-With']='XMLHttpRequest';if(opt.body&&!opt.headers['Content-Type']){opt.headers['Content-Type']='application/json';}return fetch(withAuth(url),opt).then(function(r){return r.text().then(function(t){var j;try{j=t?JSON.parse(t):null;}catch(e){throw new Error('API did not return JSON: '+t.slice(0,160));}if(!r.ok||!j||j.success===false){throw new Error(j&&j.message?j.message:'Request failed');}return j;});});}
    function initIcons(){if(window.lucide){window.lucide.createIcons();}}
    function getShellAppearance(){
        if(window.financeShellGetTheme){return window.financeShellGetTheme()==='dark'?'dark':'light';}
        if(document.body&&document.body.classList.contains('finance-dark-mode')){return 'dark';}
        try{return localStorage.getItem('fincore_theme_mode')==='dark'?'dark':'light';}catch(e){return 'light';}
    }
    function applyShellAppearanceToSettings(){
        pageData.settings=pageData.settings||{};
        pageData.settings.appearance=getShellAppearance();
    }
    function load(){req(apiBase+'/data?period=all').then(function(j){pageData=j.data||{};applyShellAppearanceToSettings();render();}).catch(function(e){toast(e.message);});}
    function render(){renderKpis();renderSettings();renderDetail();renderCharts();initIcons();}
    function notifyShell(){if(window.financeShellApplySettings){window.financeShellApplySettings(pageData.settings||{});}window.dispatchEvent(new CustomEvent('finance:settings-saved',{detail:{settings:pageData.settings||{}}}));}
    function renderKpis(){var rows=pageData.kpis||[];root.querySelector('[data-settings-kpis]').innerHTML=rows.map(function(k){return '<button class="set-kpi" type="button" data-settings-action="kpi-focus" data-key="'+esc(k.key)+'"><span class="set-kpi-icon '+esc(k.color||'blue')+'"><i data-lucide="'+esc(k.icon||'circle')+'"></i></span><span><small>'+esc(k.label)+'</small><strong>'+esc(k.value)+'</strong><span>'+esc(k.note||'')+'</span></span></button>';}).join('')||'<div class="set-empty">No settings KPI data.</div>';}
    function renderSettings(){applyShellAppearanceToSettings();var s=pageData.settings||{};root.querySelectorAll('[data-appearance]').forEach(function(b){b.classList.toggle('is-active',String(s.appearance||'light')===b.getAttribute('data-appearance'));});root.querySelectorAll('[data-setting-field]').forEach(function(el){var k=el.getAttribute('data-setting-field');if(s[k]!=null){el.value=s[k];}});root.querySelectorAll('[data-toggle]').forEach(function(el){var k=el.getAttribute('data-toggle');el.classList.toggle('is-on',bool(s[k]));el.setAttribute('aria-pressed',bool(s[k])?'true':'false');});}
    function renderDetail(){var d=pageData.detail||{};var box=root.querySelector('[data-settings-detail]');if(!d.visible){box.classList.remove('is-visible');box.innerHTML='';return;}var cols=d.columns||{};var keys=Object.keys(cols);var html='<div class="set-detail-inner"><div class="set-panel-title"><strong>'+esc(d.title||'Details')+'</strong><span>Database rows behind the selected KPI.</span></div><div class="set-table-wrap"><table class="set-table"><thead><tr>';keys.forEach(function(k){html+='<th>'+esc(cols[k])+'</th>';});html+='</tr></thead><tbody>';if(!d.rows||!d.rows.length){html+='<tr><td colspan="'+keys.length+'"><div class="set-empty">No detail rows found.</div></td></tr>';}else{d.rows.forEach(function(r){html+='<tr>';keys.forEach(function(k){html+='<td>'+cell(k,r[k])+'</td>';});html+='</tr>';});}html+='</tbody></table></div></div>';box.innerHTML=html;box.classList.add('is-visible');}
    function cell(k,v){if(/status|severity/i.test(k)){var c=String(v).toLowerCase();var cls=c==='active'||c==='on'||c==='low'?'green':(/high|critical|off/.test(c)?'red':'orange');return '<span class="set-badge '+cls+'">'+esc(v)+'</span>';}return esc(v);}
    function renderCharts(){barChart('[data-settings-notification-chart]',(pageData.charts&&pageData.charts.notification_mix)||[]);barChart('[data-settings-alert-chart]',(pageData.charts&&pageData.charts.alert_health)||[]);var s=pageData.settings||{};var last=(pageData.last_saved_by&&pageData.last_saved_by.created_at)||s.updated_at||'Not saved';root.querySelector('[data-settings-summary]').innerHTML=row('Theme',String(s.appearance||'light').toUpperCase())+row('Currency',s.currency||'INR')+row('Financial Year',s.financial_year_start||'April')+row('Notifications',bool(s.all_notifications)?'Enabled':'Disabled')+row('Last saved',last);}
    function barChart(sel,rows){rows=rows||[];var max=1;rows.forEach(function(r){max=Math.max(max,Number(r.value)||0);});root.querySelector(sel).innerHTML=rows.map(function(r,i){var p=Math.round(((Number(r.value)||0)/max)*100);var cls=i%3===0?'green':(i%3===1?'orange':'');return '<div class="set-chart-row"><span>'+esc(r.label)+'</span><span class="set-bar-track"><i class="set-bar-fill '+cls+'" style="width:'+p+'%"></i></span><strong>'+esc(r.value)+'</strong></div>';}).join('')||'<div class="set-empty">No chart data.</div>';}
    function row(a,b){return '<div class="set-mini-row"><span>'+esc(a)+'</span><strong>'+esc(b)+'</strong></div>';}
    function collect(){var s=pageData.settings||{};var p={company_id:pageData.company_id||s.company_id||0,appearance:s.appearance||'light'};root.querySelectorAll('[data-setting-field]').forEach(function(el){p[el.getAttribute('data-setting-field')]=el.value;});root.querySelectorAll('[data-toggle]').forEach(function(el){p[el.getAttribute('data-toggle')]=el.classList.contains('is-on')?1:0;});return p;}
    function save(){req(apiBase+'/save',{method:'POST',body:JSON.stringify(collect())}).then(function(res){if(res.data&&res.data.settings){pageData.settings=res.data.settings;}toast('Settings saved to finance_db.');notifyShell();load();}).catch(function(e){toast(e.message);});}
    function reset(){if(!confirm('Reset website settings to database defaults?')){return;}req(apiBase+'/reset',{method:'POST',body:JSON.stringify({company_id:pageData.company_id||0})}).then(function(res){if(res.data&&res.data.settings){pageData.settings=res.data.settings;}toast('Settings reset.');state.detail_key='';notifyShell();load();}).catch(function(e){toast(e.message);});}
    function toast(msg){var el=root.querySelector('[data-settings-toast]');el.textContent=msg;el.classList.add('is-visible');clearTimeout(toast.t);toast.t=setTimeout(function(){el.classList.remove('is-visible');},2500);}
    root.addEventListener('click',function(e){var ap=e.target.closest('[data-appearance]');var tg=e.target.closest('[data-toggle]');var ac=e.target.closest('[data-settings-action]');if(ap&&root.contains(ap)){pageData.settings=pageData.settings||{};pageData.settings.appearance=ap.getAttribute('data-appearance')||'light';if(window.financeShellApplyTheme){window.financeShellApplyTheme(pageData.settings.appearance);}else{notifyShell();}renderSettings();return;}if(tg&&root.contains(tg)){tg.classList.toggle('is-on');var k=tg.getAttribute('data-toggle');if(k==='all_notifications'){var on=tg.classList.contains('is-on');['email_notifications','system_notifications','weekly_reports'].forEach(function(x){var b=root.querySelector('[data-toggle="'+x+'"]');if(b){b.classList.toggle('is-on',on);}});}else{var all=Array.prototype.every.call(root.querySelectorAll('[data-toggle="email_notifications"],[data-toggle="system_notifications"],[data-toggle="weekly_reports"]'),function(b){return b.classList.contains('is-on');});var master=root.querySelector('[data-toggle="all_notifications"]');if(master){master.classList.toggle('is-on',all);}}pageData.settings=collect();notifyShell();return;}if(!ac||!root.contains(ac)){return;}var a=ac.getAttribute('data-settings-action');if(a==='save'){save();}if(a==='reset'){reset();}if(a==='kpi-focus'){state.detail_key=ac.getAttribute('data-key')||'';req(apiBase+'/data?period=all&detail_key='+encodeURIComponent(state.detail_key)).then(function(j){pageData=j.data||pageData;render();}).catch(function(e){toast(e.message);});}});
    root.addEventListener('change',function(e){if(e.target&&e.target.hasAttribute('data-setting-field')){pageData.settings=collect();notifyShell();}});
    window.addEventListener('finance:theme-changed',function(event){var d=event.detail||{};pageData.settings=pageData.settings||{};pageData.settings.appearance=d.appearance==='dark'?'dark':'light';renderSettings();renderCharts();});
    load();})();
    </script>
</section>
