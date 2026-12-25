<section class="finance-page fincore-payroll-page" data-payroll-page>
    <style>
        .fincore-payroll-page{--pay-card:var(--finance-surface,#fff);--pay-card-soft:var(--finance-surface-2,#f8fafc);--pay-text:var(--finance-text,#162033);--pay-muted:var(--finance-muted,#6b7280);--pay-line:var(--finance-line,#e5eaf2);--pay-blue:var(--finance-blue,#2563eb);--pay-blue-soft:var(--finance-blue-soft,#eff6ff);--pay-blue-line:var(--finance-blue-line,#bfdbfe);--pay-green:var(--finance-green,#059669);--pay-orange:var(--finance-orange,#d97706);--pay-red:var(--finance-red,#dc2626);--pay-purple:#7c3aed;--pay-radius-lg:var(--finance-radius-lg,24px);width:100%;min-width:0;color:var(--pay-text)}
        .fincore-payroll-page *{box-sizing:border-box}.fincore-payroll-page button,.fincore-payroll-page input,.fincore-payroll-page select,.fincore-payroll-page textarea{font:inherit}.fincore-payroll-page button{cursor:pointer}.pay-card{background:var(--pay-card);border:1px solid var(--pay-line);border-radius:var(--pay-radius-lg);box-shadow:0 10px 28px rgba(15,23,42,.055)}
        .pay-toolbar{display:flex;justify-content:flex-end;gap:8px;flex-wrap:wrap;margin-bottom:12px}.pay-actions{display:flex;align-items:center;justify-content:flex-end;flex-wrap:wrap;gap:8px}.pay-btn,.pay-primary-btn,.pay-icon-btn{border:1px solid var(--pay-line);background:#fff;color:var(--pay-text);border-radius:11px;min-height:36px;padding:8px 11px;font-size:11px;font-weight:650;display:inline-flex;align-items:center;justify-content:center;gap:7px;white-space:nowrap;transition:.18s ease}.pay-btn:hover,.pay-icon-btn:hover{background:var(--pay-blue-soft);border-color:var(--pay-blue-line);color:var(--pay-blue)}.pay-primary-btn{background:var(--pay-blue);border-color:var(--pay-blue);color:#fff;box-shadow:0 10px 22px rgba(37,99,235,.20)}.pay-icon-btn{width:34px;height:34px;padding:0;border-radius:10px}.pay-btn svg,.pay-primary-btn svg,.pay-icon-btn svg{width:15px;height:15px}
        .pay-filters{display:grid;grid-template-columns:minmax(230px,1.25fr) repeat(6,minmax(118px,.72fr));gap:8px;align-items:center;margin-bottom:12px;padding:10px;background:linear-gradient(180deg,#fff 0%,#f8fbff 100%)}.pay-search,.pay-select,.pay-input,.pay-textarea{width:100%;min-height:36px;border:1px solid var(--pay-line);border-radius:11px;background:#fff;color:var(--pay-text);outline:none;padding:8px 10px;font-size:11px;font-weight:600}.pay-search-wrap{position:relative}.pay-search-wrap i{position:absolute;left:10px;top:50%;width:15px;height:15px;transform:translateY(-50%);color:var(--pay-muted)}.pay-search-wrap .pay-search{padding-left:32px}.pay-custom-dates{display:none;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.pay-custom-dates.is-visible{display:grid;grid-column:1/-1}
        .pay-kpi-row{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:8px;margin-bottom:12px}.pay-kpi{min-height:78px;border:1px solid var(--pay-line);background:linear-gradient(180deg,#fff 0%,#f8fbff 100%);border-radius:14px;padding:9px;display:grid;grid-template-columns:30px minmax(0,1fr);gap:8px;align-items:center;text-align:left;box-shadow:0 6px 16px rgba(15,23,42,.05)}.pay-kpi:hover{transform:translateY(-1px);border-color:var(--pay-blue-line)}.pay-kpi-icon{width:30px;height:30px;border-radius:10px;display:inline-flex;align-items:center;justify-content:center}.pay-kpi-icon svg{width:15px;height:15px}.pay-kpi-icon.blue{background:var(--pay-blue-soft);color:var(--pay-blue)}.pay-kpi-icon.green{background:rgba(5,150,105,.10);color:var(--pay-green)}.pay-kpi-icon.orange{background:rgba(217,119,6,.12);color:var(--pay-orange)}.pay-kpi-icon.red{background:rgba(220,38,38,.10);color:var(--pay-red)}.pay-kpi-icon.purple{background:rgba(124,58,237,.10);color:var(--pay-purple)}.pay-kpi small{display:block;color:#475569;font-size:9px;font-weight:650;line-height:1.1;margin-bottom:4px}.pay-kpi strong{display:block;color:#061329;font-size:13px;font-weight:650;line-height:1.08;letter-spacing:-.02em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.pay-kpi .note,.pay-kpi span.note{display:block;margin-top:4px;color:var(--pay-muted);font-size:8px;line-height:1.1;font-weight:650}
        .pay-main-panel{min-width:0;overflow:hidden}.pay-panel-head{padding:12px 14px 0;display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-start;gap:10px}.pay-section-title strong,.pay-chart-title strong{display:block;color:#061329;font-size:13px;font-weight:650}.pay-section-title span,.pay-chart-title span{display:block;margin-top:3px;color:var(--pay-muted);font-size:11px;font-weight:550;line-height:1.3}.pay-tabs{display:flex;gap:7px;padding:12px 14px 0;overflow-x:auto}.pay-tab{flex:0 0 auto;border:1px solid var(--pay-line);background:#fff;color:#334155;border-radius:999px;padding:8px 11px;font-size:10.5px;font-weight:650;white-space:nowrap}.pay-tab:hover,.pay-tab.is-active{background:var(--pay-blue-soft);border-color:var(--pay-blue-line);color:var(--pay-blue)}.pay-table-wrap{width:100%;overflow-x:auto;padding:12px 14px 0}.pay-table{width:100%;min-width:1080px;border-collapse:separate;border-spacing:0}.pay-table th,.pay-table td{border-bottom:1px solid var(--pay-line);padding:11px 9px;text-align:left;font-size:12px;font-weight:550;white-space:nowrap;vertical-align:middle}.pay-table th{position:sticky;top:0;z-index:1;color:#475569;background:var(--pay-card-soft);font-weight:650}.pay-table-actions{display:inline-flex;align-items:center;gap:6px}.pay-badge{display:inline-flex;align-items:center;justify-content:center;border-radius:999px;padding:4px 9px;font-size:10.5px;font-weight:650;background:var(--pay-blue-soft);color:var(--pay-blue)}.pay-badge.is-green{background:#ecfdf5;color:var(--pay-green)}.pay-badge.is-orange{background:#fff7ed;color:var(--pay-orange)}.pay-badge.is-red{background:#fef2f2;color:var(--pay-red)}.pay-badge.is-purple{background:rgba(124,58,237,.10);color:var(--pay-purple)}.pay-badge.is-muted{background:#f1f5f9;color:#64748b}.pay-pagination{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:12px 14px 14px;color:var(--pay-muted);font-size:11px;font-weight:600}.pay-empty{padding:28px 16px;text-align:center;color:var(--pay-muted);font-size:12px;font-weight:600}
        .pay-detail{display:none;margin:12px 0}.pay-detail.is-visible{display:block}.pay-detail-inner{padding:14px}.pay-charts{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-top:12px}.pay-chart-card{padding:14px}.pay-chart-bars{display:grid;gap:9px;margin-top:13px}.pay-chart-row{display:grid;grid-template-columns:82px minmax(0,1fr) 80px;gap:8px;align-items:center;color:#334155;font-size:10.5px;font-weight:650}.pay-bar-track{height:9px;border-radius:999px;background:#edf2f7;overflow:hidden}.pay-bar-fill{display:block;height:100%;width:0;max-width:100%;border-radius:inherit;background:linear-gradient(90deg,#60a5fa,#2563eb)}.pay-bar-fill.green{background:linear-gradient(90deg,#34d399,#059669)}.pay-bar-fill.orange{background:linear-gradient(90deg,#fbbf24,#d97706)}.pay-bar-fill.red{background:linear-gradient(90deg,#f87171,#dc2626)}.pay-mini-list{display:grid;gap:8px;margin-top:12px}.pay-mini-row{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:8px;border-bottom:1px solid #e8eef7;padding-bottom:8px;color:#334155;font-size:11px;font-weight:600}.pay-mini-row:last-child{border-bottom:0}.pay-mini-row strong{color:#061329;font-weight:650;white-space:nowrap}
        .pay-modal-backdrop{position:fixed;inset:0;z-index:70;display:grid;place-items:center;padding:20px;background:rgba(15,23,42,.38)}.pay-modal-backdrop[hidden]{display:none!important}.pay-modal{width:min(920px,96vw);max-height:90vh;overflow:hidden;background:#fff;border:1px solid var(--pay-line);border-radius:24px;box-shadow:0 28px 80px rgba(15,23,42,.22);display:flex;flex-direction:column}.pay-modal-head{padding:15px 16px;border-bottom:1px solid var(--pay-line);display:flex;justify-content:space-between;gap:12px;align-items:center}.pay-modal-head strong{display:block;color:#061329;font-size:14px;font-weight:650}.pay-modal-head span{display:block;margin-top:3px;color:var(--pay-muted);font-size:11px;font-weight:550}.pay-modal-body{padding:16px;overflow:auto}.pay-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.pay-field{display:flex;flex-direction:column;gap:6px;min-width:0}.pay-field label{color:var(--pay-muted);font-size:11px;font-weight:650}.pay-form-actions{display:flex;justify-content:flex-end;gap:8px;margin-top:14px}.pay-import-help{border:1px dashed var(--pay-blue-line);background:var(--pay-blue-soft);color:#1e3a8a;border-radius:14px;padding:10px;font-size:11px;font-weight:600;line-height:1.45;margin-bottom:12px}.pay-toast{position:fixed;right:22px;bottom:22px;z-index:90;display:none;max-width:min(360px,calc(100vw - 44px));border:1px solid var(--pay-blue-line);background:#fff;color:var(--pay-text);border-radius:16px;box-shadow:0 18px 50px rgba(15,23,42,.16);padding:11px 13px;font-size:12px;font-weight:650}.pay-toast.is-visible{display:block}
        @media(max-width:1320px){.pay-kpi-row{grid-template-columns:repeat(3,minmax(0,1fr))}.pay-charts{grid-template-columns:1fr}}@media(max-width:980px){.pay-filters{grid-template-columns:repeat(2,minmax(0,1fr))}.pay-search-wrap{grid-column:1/-1}}@media(max-width:620px){.pay-kpi-row,.pay-filters,.pay-form-grid{grid-template-columns:1fr}.pay-pagination{align-items:flex-start;flex-direction:column}}
    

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



/* FINAL FILTER BAR STANDARD: search + month + period + status */
.pay-filters { display: flex !important; align-items: center !important; gap: 8px !important; flex-wrap: nowrap !important; padding: 10px !important; margin: 0 0 14px !important; background: var(--erp-surface) !important; border: 1px solid var(--erp-line) !important; border-radius: var(--erp-radius-md) !important; box-shadow: var(--erp-shadow-sm) !important; }
.pay-search-wrap { flex: 1 1 360px !important; min-width: 260px !important; }
.pay-filters .pay-select { flex: 0 0 160px !important; }
.pay-custom-dates { flex: 0 0 320px !important; }
.pay-filters .pay-search, .pay-filters .pay-select, .pay-filters .pay-input { min-height: 38px !important; border-radius: var(--erp-radius-sm) !important; border: 1px solid var(--erp-control-border) !important; background: var(--erp-surface) !important; color: var(--erp-text) !important; font-weight: 600 !important; }
@media (max-width: 980px) { .pay-filters { flex-wrap: wrap !important; } .pay-search-wrap, .pay-filters .pay-select, .pay-custom-dates { flex: 1 1 100% !important; min-width: 0 !important; } }
</style>
    <div class="pay-toast" data-pay-toast></div>
    

    <div class="pay-head">
        <div class="pay-title">
            <h1>Payroll Finance</h1>
            <p>Salary payable, payroll journal, disbursement and HRMS sync.</p>
        </div>
        <div class="pay-toolbar"><button class="pay-btn" type="button" data-pay-action="import"><i data-lucide="upload"></i>Import</button><button class="pay-btn" type="button" data-pay-action="export"><i data-lucide="download"></i>Export</button><button class="pay-primary-btn" type="button" data-pay-action="create"><i data-lucide="plus"></i>Add Record</button></div>
    </div>

<div class="pay-filters pay-card">
        <div class="pay-search-wrap"><i data-lucide="search"></i><input class="pay-search" type="search" placeholder="Search employee, payroll run, journal, payment, status..." data-pay-search></div>
        <select class="pay-select" data-pay-filter="month"></select>
        <select class="pay-select" data-pay-filter="period"><option value="all">All Periods</option><option value="today">Today</option><option value="week">This Week</option><option value="month">This Month</option><option value="quarter">This Quarter</option><option value="year">This Year</option><option value="custom">Custom Date</option></select>
        <select class="pay-select" data-pay-filter="status"></select>
        <div class="pay-custom-dates" data-pay-custom-dates><input class="pay-input" type="date" data-pay-filter="from_date"><input class="pay-input" type="date" data-pay-filter="to_date"></div>
    </div>
    <div class="pay-kpi-row" data-pay-kpis></div>
    <section class="pay-detail pay-card" data-pay-detail></section>
    <article class="pay-card pay-main-panel"><div class="pay-panel-head"><div class="pay-section-title"><strong data-pay-active-title>Salary Payable</strong><span data-pay-active-subtitle>Employee-wise payable salary after allowances, deductions and statutory impact.</span></div><button class="pay-btn" type="button" data-pay-action="refresh"><i data-lucide="refresh-cw"></i>Refresh</button></div><div class="pay-tabs" data-pay-tabs></div><div data-pay-table></div></article>
    <section class="pay-charts"><article class="pay-card pay-chart-card"><div class="pay-chart-title"><strong>Payroll Calculation</strong><span>Gross, deductions and net payable formulas.</span></div><div class="pay-mini-list"><div class="pay-mini-row"><span>Gross Salary</span><strong>Basic + Earnings</strong></div><div class="pay-mini-row"><span>Total Deductions</span><strong>PF + ESI + TDS + LOP</strong></div><div class="pay-mini-row"><span>Net Payable</span><strong>Gross - Deductions</strong></div></div></article><article class="pay-card pay-chart-card"><div class="pay-chart-title"><strong>Cost Mix</strong><span>Gross, deductions and net salary comparison.</span></div><div class="pay-chart-bars" data-pay-cost-chart></div></article><article class="pay-card pay-chart-card"><div class="pay-chart-title"><strong>ERP / HRMS Sync Summary</strong><span>Sync status from DB records.</span></div><div class="pay-mini-list" data-pay-sync-summary></div></article></section>
    <div class="pay-modal-backdrop" hidden data-pay-modal><div class="pay-modal" role="dialog" aria-modal="true"><div class="pay-modal-head"><div><strong data-pay-modal-title>Add Payroll Record</strong><span data-pay-modal-subtitle>Records are saved into finance_db.</span></div><button class="pay-icon-btn" type="button" data-pay-action="close-modal"><i data-lucide="x"></i></button></div><div class="pay-modal-body"><form data-pay-form><div class="pay-form-grid" data-pay-form-grid></div><div class="pay-form-actions"><button class="pay-btn" type="button" data-pay-action="close-modal">Cancel</button><button class="pay-primary-btn" type="submit">Save Record</button></div></form><div hidden data-pay-import-box><div class="pay-import-help">Paste CSV data with first row as column names. Fields must match the current tab column names.</div><textarea class="pay-textarea" data-pay-csv placeholder="Payroll ID,Employee Name,Month,Basic Salary,Allowances,Status"></textarea><div class="pay-form-actions"><button class="pay-btn" type="button" data-pay-action="close-modal">Cancel</button><button class="pay-primary-btn" type="button" data-pay-action="save-import">Import CSV</button></div></div></div></div></div>
    <script>
    (function(){'use strict';var root=document.currentScript?document.currentScript.closest('[data-payroll-page]'):document.querySelector('[data-payroll-page]');if(!root||root.getAttribute('data-pay-ready')==='1'){return;}root.setAttribute('data-pay-ready','1');
    var state={tab:'salary',search:'',company_id:'1',branch:'all',month:'all',period:'all',status:'all',from_date:'',to_date:'',page:1,per_page:10,detail_key:''};var pageData={tabs:[],rows:[],kpis:[],charts:{},active_config:{columns:{},fields:[]}};
    function apiBase(){return (window.FINANCE_BASE_URL||('/index.php/finance')).replace(/\/$/,'')+'/payroll-finance';}function qs(o){var p=[];Object.keys(o).forEach(function(k){if(o[k]!==undefined&&o[k]!==null&&String(o[k])!==''){p.push(encodeURIComponent(k)+'='+encodeURIComponent(o[k]));}});return p.join('&');}
    function load(){var url=apiBase()+'/data?'+qs(state);fetch(url,{headers:{'X-Requested-With':'XMLHttpRequest'}}).then(function(r){return r.json();}).then(function(res){if(!res.success){throw new Error(res.message||'Unable to load');}pageData=res.data||{};render();}).catch(function(e){toast(e.message||'Unable to load Payroll Finance data.');});}
    function escapeHtml(v){return String(v==null?'':v).replace(/[&<>"']/g,function(s){return({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]);});}function numeric(v){return Number(String(v==null?0:v).replace(/[^0-9.\-]/g,''))||0;}function money(v){if(window.FinERP&&typeof FinERP.formatMoney==='function'){return FinERP.formatMoney(v,{maximumFractionDigits:0,minimumFractionDigits:0});}return '₹'+numeric(v).toLocaleString('en-IN');}function fmt(item){if(!item){return '';}if(item.format==='money'){return money(item.value);}if(item.format==='percent'){return numeric(item.value).toFixed(1)+'%';}return String(item.value==null?'':item.value);}function badgeClass(v){v=String(v||'').toLowerCase();if(/paid|posted|approved|synced|released|accepted/.test(v)){return'is-green';}if(/prepared|pending|draft|sent/.test(v)){return'is-orange';}if(/failed|rejected/.test(v)){return'is-red';}if(/not sent/.test(v)){return'is-purple';}return'is-muted';}
    function render(){renderFilters();renderTabs();renderKpis();renderTable();renderDetail();renderCharts();var cfg=pageData.active_config||{};root.querySelector('[data-pay-active-title]').textContent=cfg.title||'Salary Payable';root.querySelector('[data-pay-active-subtitle]').textContent=cfg.subtitle||'';if(window.lucide){window.lucide.createIcons();}}
    function renderFilters(){var c=root.querySelector('[data-pay-filter="company_id"]');if(c&&!c.getAttribute('data-ready')){var html='';(pageData.companies||[]).forEach(function(x){html+='<option value="'+x.id+'">'+escapeHtml(x.company_name||('Company '+x.id))+'</option>';});c.innerHTML=html||'<option value="1">Company 1</option>';c.value=state.company_id;c.setAttribute('data-ready','1');}var b=root.querySelector('[data-pay-filter="branch"]');if(b){b.innerHTML='<option value="all">All Branches</option>'+(pageData.branches||[]).map(function(x){return'<option value="'+escapeHtml(x)+'">'+escapeHtml(x)+'</option>';}).join('');b.value=state.branch;}var m=root.querySelector('[data-pay-filter="month"]');if(m){m.innerHTML='<option value="all">All Months</option>'+(pageData.months||[]).map(function(x){return'<option value="'+escapeHtml(x)+'">'+escapeHtml(formatMonth(x))+'</option>';}).join('');m.value=state.month;}var s=root.querySelector('[data-pay-filter="status"]');if(s){s.innerHTML='<option value="all">All Status</option>'+(pageData.statuses||[]).map(function(x){return'<option value="'+escapeHtml(x)+'">'+escapeHtml(x)+'</option>';}).join('');s.value=state.status;}var cd=root.querySelector('[data-pay-custom-dates]');if(cd){cd.classList.toggle('is-visible',state.period==='custom');}}
    function formatMonth(v){var p=String(v).split('-');if(p.length!==2){return v;}var d=new Date(Number(p[0]),Number(p[1])-1,1);return d.toLocaleString('en-US',{month:'long',year:'numeric'});}
    function renderTabs(){root.querySelector('[data-pay-tabs]').innerHTML=(pageData.tabs||[]).map(function(t){return'<button class="pay-tab '+(state.tab===t.key?'is-active':'')+'" type="button" data-pay-tab="'+t.key+'">'+escapeHtml(t.title)+'</button>';}).join('');}
    function renderKpis(){var rows=(pageData.kpis||[]);if(window.FinCoreKpi){FinCoreKpi.renderRow(root.querySelector('[data-pay-kpis]'),rows,{cardClass:'pay-kpi fc-kpi-card',isActive:function(k){return state.detail_key===k.key;},detail:(pageData.detail&&state.detail_key)?pageData.detail:null,attrs:function(k){return 'data-pay-action="kpi-focus" data-key="'+escapeHtml(k.key)+'"';},valueHtml:function(k){return escapeHtml(fmt(k));},emptyHtml:'<div class="fc-kpi-empty">No KPI data found.</div>',afterRender:function(){if(window.lucide){window.lucide.createIcons();}}});return;}root.querySelector('[data-pay-kpis]').innerHTML=rows.map(function(k){return'<button class="pay-kpi fc-kpi-card" type="button" data-pay-action="kpi-focus" data-key="'+escapeHtml(k.key)+'"><span class="pay-kpi-icon fc-kpi-icon '+escapeHtml(k.color||'blue')+'"><i data-lucide="'+escapeHtml(k.icon||'activity')+'"></i></span><span class="fc-kpi-copy"><small>'+escapeHtml(k.label)+'</small><strong>'+escapeHtml(fmt(k))+'</strong><span class="note">'+escapeHtml(k.note||'')+'</span></span></button>';}).join('');}
    function isMoneyKey(key,label){var k=String(key||'').toLowerCase(); var lab=String(label||'').toLowerCase(); if(/(_no|_id|_code|_count)$/.test(k)||/(month|branch|name|status|date|type|utr|ifsc|employee|account|reference|journal|dr_cr|result|erp)/.test(k)){return false;} if(/\bid\b/.test(lab)&&!/amount|payable|salary/.test(lab)){return false;} return /salary|allowance|overtime|bonus|deduction|payable|amount|pf_|esi_|tds_|tax|lop|gross|net|insurance|professional|verified|variance|credited/.test(k)||/payable|amount|salary|gross|net|\bpf\b|\besi\b|\btds\b|insurance|professional tax/i.test(lab);}
    function cell(key,label,v){if(/status|result/i.test(label)||label==='ERP Status'||/_status$/.test(String(key||''))){return'<span class="pay-badge '+badgeClass(v)+'">'+escapeHtml(v)+'</span>';}if(isMoneyKey(key,label)){return escapeHtml(money(v));}return escapeHtml(v==null||v===''?'-':v);}
    function renderTable(){var cfg=pageData.active_config||{};var cols=cfg.columns||{};var keys=Object.keys(cols);var rows=pageData.rows||[];var html='<div class="pay-table-wrap"><table class="pay-table"><thead><tr>';keys.forEach(function(k){html+='<th>'+escapeHtml(cols[k])+'</th>';});html+='<th>Action</th></tr></thead><tbody>';if(!rows.length){html+='<tr><td colspan="'+(keys.length+1)+'"><div class="pay-empty">No payroll records found for the selected filters.</div></td></tr>';}else{rows.forEach(function(r){html+='<tr>';keys.forEach(function(k){html+='<td>'+cell(k,cols[k],r[k])+'</td>';});html+='<td><span class="pay-table-actions"><button class="pay-icon-btn" type="button" data-pay-action="edit" data-id="'+r.id+'"><i data-lucide="pencil"></i></button>'+(window.FinCoreSubLedgerGl?FinCoreSubLedgerGl.renderActionButton('payroll-finance',state.tab,r.id,r.gl_posting_status,r.status):'')+'<button class="pay-icon-btn" type="button" data-pay-action="duplicate" data-id="'+r.id+'"><i data-lucide="copy"></i></button><button class="pay-icon-btn" type="button" data-pay-action="delete" data-id="'+r.id+'"><i data-lucide="trash-2"></i></button></span></td></tr>';});}html+='</tbody></table></div><div class="pay-pagination"><span>Showing '+rows.length+' of '+(pageData.total||0)+' records • Page '+(pageData.page||1)+' of '+(pageData.total_pages||1)+'</span><div class="pay-actions"><button class="pay-btn" type="button" data-pay-action="prev">Previous</button><button class="pay-btn" type="button" data-pay-action="next">Next</button></div></div>';root.querySelector('[data-pay-table]').innerHTML=html;}
    function renderDetail(){var el=root.querySelector('[data-pay-detail]');if(el){el.classList.remove('is-visible');el.innerHTML='';}}
    function chartRows(items, moneyFlag){var max=1;(items||[]).forEach(function(x){max=Math.max(max,numeric(x.value));});return(items||[]).map(function(x,i){var pct=Math.max(4,(numeric(x.value)/max)*100);var cls=i===1?'orange':(i===2?'green':'');return'<div class="pay-chart-row"><span>'+escapeHtml(x.label)+'</span><span class="pay-bar-track"><i class="pay-bar-fill '+cls+'" style="width:'+pct.toFixed(1)+'%"></i></span><strong>'+escapeHtml(moneyFlag?money(x.value):x.value)+'</strong></div>';}).join('')||'<div class="pay-empty">No chart data.</div>';}function renderCharts(){root.querySelector('[data-pay-cost-chart]').innerHTML=chartRows((pageData.charts||{}).cost_mix||[],true);root.querySelector('[data-pay-sync-summary]').innerHTML=((pageData.charts||{}).sync_summary||[]).map(function(x){return'<div class="pay-mini-row"><span>'+escapeHtml(x.label)+'</span><strong>'+escapeHtml(x.value)+'</strong></div>';}).join('')||'<div class="pay-empty">No sync data.</div>';}
    function openModal(row){var cfg=pageData.active_config||{};var fields=cfg.fields||[];root.querySelector('[data-pay-modal-title]').textContent=(row?'Edit ':'Add ')+(cfg.title||'Payroll Record');root.querySelector('[data-pay-form]').hidden=false;root.querySelector('[data-pay-import-box]').hidden=true;root.querySelector('[data-pay-form-grid]').innerHTML=fields.map(function(f){var val=row?(row[f.key]||''):'';var html='<div class="pay-field"><label>'+escapeHtml(f.name)+'</label>';if(f.type==='select'){html+='<select class="pay-select" name="'+escapeHtml(f.key)+'">'+(f.options||[]).map(function(o){return'<option value="'+escapeHtml(o)+'" '+(String(val)===o?'selected':'')+'>'+escapeHtml(o)+'</option>';}).join('')+'</select>';}else{html+='<input class="pay-input" name="'+escapeHtml(f.key)+'" type="'+escapeHtml(f.type||'text')+'" value="'+escapeHtml(val)+'" placeholder="'+escapeHtml(f.placeholder||'')+'">';}html+='</div>';return html;}).join('')+'<input type="hidden" name="id" value="'+(row?row.id:0)+'">';root.querySelector('[data-pay-modal]').hidden=false;if(window.lucide){window.lucide.createIcons();}}
    function closeModal(){root.querySelector('[data-pay-modal]').hidden=true;}function saveForm(form){var payload={company_id:state.company_id};form.querySelectorAll('[name]').forEach(function(i){payload[i.name]=i.value;});fetch(apiBase()+'/save/'+state.tab,{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},body:JSON.stringify(payload)}).then(function(r){return r.json();}).then(function(res){if(!res.success){throw new Error(res.message||'Save failed');}closeModal();toast('Payroll Finance record saved.');load();}).catch(function(e){toast(e.message);});}
    function postAction(action,id){fetch(apiBase()+'/'+action+'/'+state.tab+'/'+id,{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},body:JSON.stringify({company_id:state.company_id})}).then(function(r){return r.json();}).then(function(res){if(!res.success){throw new Error(res.message||'Action failed');}toast('Action completed.');load();}).catch(function(e){toast(e.message);});}
    function openImport(){root.querySelector('[data-pay-form]').hidden=true;root.querySelector('[data-pay-import-box]').hidden=false;root.querySelector('[data-pay-modal-title]').textContent='Import '+((pageData.active_config||{}).title||'Payroll');root.querySelector('[data-pay-csv]').value='';root.querySelector('[data-pay-modal]').hidden=false;}function parseCsv(text){var lines=String(text||'').trim().split(/\r?\n/).filter(Boolean);if(lines.length<2){return [];}var heads=lines.shift().split(',').map(function(h){return h.trim();});return lines.map(function(line){var vals=line.split(',');var row={};heads.forEach(function(h,i){row[h]=(vals[i]||'').trim();});return row;});}function saveImport(){var rows=parseCsv(root.querySelector('[data-pay-csv]').value);if(!rows.length){toast('CSV needs header and rows.');return;}fetch(apiBase()+'/import/'+state.tab,{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},body:JSON.stringify({company_id:state.company_id,rows:rows})}).then(function(r){return r.json();}).then(function(res){if(!res.success){throw new Error(res.message||'Import failed');}closeModal();toast('Imported '+((res.data||{}).imported||rows.length)+' record(s).');load();}).catch(function(e){toast(e.message);});}
    function exportCsv(){var cfg=pageData.active_config||{};var cols=cfg.columns||{};var keys=Object.keys(cols);var csv=[keys.map(function(k){return cols[k];}).join(',')].concat((pageData.rows||[]).map(function(r){return keys.map(function(k){return '"'+String(r[k]==null?'':r[k]).replace(/"/g,'""')+'"';}).join(',');})).join('\n');var blob=new Blob([csv],{type:'text/csv'});var a=document.createElement('a');a.href=URL.createObjectURL(blob);a.download='payroll-finance-'+state.tab+'.csv';document.body.appendChild(a);a.click();a.remove();}
    function toast(msg){var el=root.querySelector('[data-pay-toast]');el.textContent=msg;el.classList.add('is-visible');clearTimeout(toast.t);toast.t=setTimeout(function(){el.classList.remove('is-visible');},2500);}if(window.FinCoreSubLedgerGl){FinCoreSubLedgerGl.bind(root,'payroll-finance',function(){return state.tab;},load);}root.addEventListener('click',function(e){var btn=e.target.closest('[data-pay-action],[data-pay-tab]');if(!btn||!root.contains(btn)){return;}var tab=btn.getAttribute('data-pay-tab');if(tab){state.tab=tab;state.page=1;state.detail_key='';load();return;}var a=btn.getAttribute('data-pay-action');if(a==='refresh'){load();}if(a==='create'){openModal(null);}if(a==='edit'){var id=btn.getAttribute('data-id');var row=(pageData.rows||[]).filter(function(r){return String(r.id)===String(id);})[0];openModal(row);}if(a==='duplicate'){postAction('duplicate',btn.getAttribute('data-id'));}if(a==='delete'){if(confirm('Delete this Payroll Finance record?')){postAction('delete',btn.getAttribute('data-id'));}}if(a==='prev'){state.page=Math.max(1,state.page-1);load();}if(a==='next'){state.page=(pageData.page||1)+1;load();}if(a==='close-modal'){closeModal();}if(a==='import'){openImport();}if(a==='save-import'){saveImport();}if(a==='export'){exportCsv();}if(a==='kpi-focus'){var key=btn.getAttribute('data-key')||'';state.detail_key=state.detail_key===key?'':key;state.page=1;load();}});
    root.addEventListener('change',function(e){var f=e.target.getAttribute('data-pay-filter');if(!f){return;}state[f]=e.target.value;state.page=1;if(f==='period'){var cd=root.querySelector('[data-pay-custom-dates]');if(cd){cd.classList.toggle('is-visible',state.period==='custom');}}load();});var si=root.querySelector('[data-pay-search]');if(si){si.addEventListener('input',function(){state.search=si.value||'';state.page=1;clearTimeout(si.t);si.t=setTimeout(load,250);});}var form=root.querySelector('[data-pay-form]');if(form){form.addEventListener('submit',function(e){e.preventDefault();saveForm(form);});}load();})();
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

