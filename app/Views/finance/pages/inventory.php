<section class="finance-page fincore-inv-page" data-inv-page>
    <style>
        .fincore-inv-page{--inv-bg:var(--finance-bg,#f6f8fb);--inv-card:var(--finance-surface,#fff);--inv-soft:var(--finance-surface-2,#f8fafc);--inv-text:var(--finance-text,#162033);--inv-muted:var(--finance-muted,#6b7280);--inv-line:var(--finance-line,#e5eaf2);--inv-blue:var(--finance-blue,#2563eb);--inv-blue-soft:var(--finance-blue-soft,#eff6ff);--inv-green:var(--finance-green,#059669);--inv-orange:var(--finance-orange,#d97706);--inv-red:var(--finance-red,#dc2626);--inv-purple:#7c3aed;width:100%;min-width:0;color:var(--inv-text)}
        .fincore-inv-page *{box-sizing:border-box}.fincore-inv-page button,.fincore-inv-page input,.fincore-inv-page select,.fincore-inv-page textarea{font:inherit}.fincore-inv-page button{cursor:pointer}
        .inv-card{background:var(--inv-card);border:1px solid var(--inv-line);border-radius:22px;box-shadow:0 10px 28px rgba(15,23,42,.055)}
        .inv-toolbar{display:flex;justify-content:flex-end;gap:8px;margin-bottom:12px;flex-wrap:wrap}.inv-btn,.inv-primary-btn,.inv-icon-btn{border:1px solid var(--inv-line);background:#fff;color:var(--inv-text);border-radius:11px;min-height:36px;padding:8px 11px;font-size:11px;font-weight:650;display:inline-flex;align-items:center;justify-content:center;gap:7px;white-space:nowrap;transition:.18s ease}.inv-btn:hover,.inv-icon-btn:hover{background:var(--inv-blue-soft);color:var(--inv-blue);border-color:#bfdbfe}.inv-primary-btn{background:var(--inv-blue);border-color:var(--inv-blue);color:#fff;box-shadow:0 10px 22px rgba(37,99,235,.2)}.inv-icon-btn{width:34px;height:34px;padding:0}.inv-btn svg,.inv-primary-btn svg,.inv-icon-btn svg{width:15px;height:15px}
        .inv-filters{display:grid;grid-template-columns:minmax(220px,1.25fr) repeat(6,minmax(116px,.72fr));gap:8px;align-items:center;margin-bottom:8px;padding:10px;background:linear-gradient(180deg,#fff 0%,#f8fbff 100%)}.inv-custom-dates{display:none;grid-template-columns:repeat(2,minmax(110px,1fr));gap:8px;margin-bottom:12px}.inv-custom-dates.is-visible{display:grid}.inv-search,.inv-select,.inv-input,.inv-textarea{width:100%;min-height:36px;border:1px solid var(--inv-line);border-radius:11px;background:#fff;color:var(--inv-text);outline:none;padding:8px 10px;font-size:11px;font-weight:600}.inv-search-wrap{position:relative}.inv-search-wrap i{position:absolute;left:10px;top:50%;width:15px;height:15px;transform:translateY(-50%);color:var(--inv-muted)}.inv-search-wrap .inv-search{padding-left:32px}
        .inv-status-strip{height:8px;border-radius:999px;background:#eef2f7;margin-bottom:12px;overflow:hidden}.inv-status-strip span{display:block;height:100%;width:20%;background:linear-gradient(90deg,#60a5fa,#2563eb);transition:.25s ease}
        .inv-kpi-row{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:8px;margin-bottom:12px}.inv-kpi{min-height:78px;border:1px solid var(--inv-line);background:linear-gradient(180deg,#fff 0%,#f8fbff 100%);border-radius:14px;padding:9px;display:grid;grid-template-columns:30px minmax(0,1fr);gap:8px;align-items:center;text-align:left;box-shadow:0 6px 16px rgba(15,23,42,.05)}.inv-kpi:hover{border-color:#bfdbfe;transform:translateY(-1px)}.inv-kpi-icon{width:30px;height:30px;border-radius:10px;display:inline-flex;align-items:center;justify-content:center}.inv-kpi-icon svg{width:15px;height:15px}.inv-kpi-icon.blue{background:var(--inv-blue-soft);color:var(--inv-blue)}.inv-kpi-icon.green{background:rgba(5,150,105,.1);color:var(--inv-green)}.inv-kpi-icon.orange{background:rgba(217,119,6,.1);color:var(--inv-orange)}.inv-kpi-icon.red{background:rgba(220,38,38,.1);color:var(--inv-red)}.inv-kpi-title{display:block;font-size:10px;font-weight:700;color:var(--inv-muted)}.inv-kpi-value{display:block;margin-top:4px;font-size:17px;line-height:1;font-weight:750;color:var(--inv-text);letter-spacing:-.03em}.inv-kpi-note{display:block;margin-top:4px;font-size:10px;font-weight:600;color:var(--inv-muted)}
        .inv-main-card{padding:10px;margin-bottom:12px}.inv-section-head{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:8px}.inv-section-head strong{display:block;font-size:13px;font-weight:720;letter-spacing:-.02em}.inv-section-head span{display:block;margin-top:2px;font-size:10px;font-weight:600;color:var(--inv-muted)}.inv-tabs{display:flex;flex-wrap:wrap;gap:7px;margin:8px 0 10px}.inv-tab{border:1px solid var(--inv-line);background:#fff;color:#183153;border-radius:999px;padding:8px 11px;font-size:11px;font-weight:650}.inv-tab.is-active{background:var(--inv-blue-soft);border-color:#bfdbfe;color:var(--inv-blue)}
        .inv-table-wrap{width:100%;overflow:auto;border:1px solid var(--inv-line);border-radius:14px}.inv-table{width:100%;border-collapse:collapse;min-width:920px;background:#fff}.inv-table th,.inv-table td{padding:10px 9px;border-bottom:1px solid var(--inv-line);font-size:11px;text-align:left;vertical-align:middle;white-space:nowrap}.inv-table th{background:#f8fafc;color:#334155;font-weight:720}.inv-table td{font-weight:600;color:#243047}.inv-table tr:last-child td{border-bottom:0}.inv-table-actions{display:flex;gap:6px}.inv-empty{padding:30px;text-align:center;color:var(--inv-muted);font-size:12px;font-weight:650}.inv-pager{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:9px 2px 0;color:var(--inv-muted);font-size:10px;font-weight:650}.inv-pill{display:inline-flex;align-items:center;border-radius:999px;padding:4px 8px;font-size:10px;font-weight:750;background:#f1f5f9;color:#334155}.inv-pill.Available,.inv-pill.Posted,.inv-pill.Approved{background:rgba(5,150,105,.1);color:var(--inv-green)}.inv-pill.Reserved,.inv-pill.Review,.inv-pill.Draft,.inv-pill.In,.inv-pill.Transit{background:rgba(217,119,6,.1);color:var(--inv-orange)}.inv-pill.Low,.inv-pill.Cancelled{background:rgba(220,38,38,.1);color:var(--inv-red)}
        .inv-detail{display:none;margin-bottom:12px;padding:10px}.inv-detail.is-visible{display:block}.inv-detail-top{display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:8px}.inv-detail-title{font-size:13px;font-weight:750}.inv-charts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.inv-chart{padding:12px}.inv-chart-title{font-size:12px;font-weight:750;margin-bottom:10px}.inv-bars{display:grid;gap:8px}.inv-bar-row{display:grid;grid-template-columns:145px minmax(0,1fr) 92px;gap:8px;align-items:center;font-size:10px;font-weight:650;color:#334155}.inv-bar-track{height:9px;background:#eef2f7;border-radius:999px;overflow:hidden}.inv-bar-fill{height:100%;background:linear-gradient(90deg,#93c5fd,#2563eb);border-radius:999px}.inv-balance-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.inv-balance-item{border:1px solid var(--inv-line);border-radius:12px;background:#f8fafc;padding:10px}.inv-balance-item span{display:block;font-size:10px;font-weight:700;color:var(--inv-muted)}.inv-balance-item strong{display:block;margin-top:6px;font-size:13px;font-weight:800;color:var(--inv-text)}
        .inv-modal-backdrop{position:fixed;inset:0;background:rgba(15,23,42,.45);z-index:1000;display:flex;align-items:center;justify-content:center;padding:20px}.inv-modal-backdrop[hidden]{display:none}.inv-modal{width:min(900px,100%);max-height:88vh;overflow:auto;background:#fff;border-radius:24px;box-shadow:0 24px 70px rgba(15,23,42,.24);border:1px solid rgba(255,255,255,.6)}.inv-modal-head{display:flex;justify-content:space-between;gap:12px;padding:16px 18px;border-bottom:1px solid var(--inv-line)}.inv-modal-head strong{font-size:15px;font-weight:750}.inv-modal-head span{display:block;margin-top:2px;font-size:11px;font-weight:600;color:var(--inv-muted)}.inv-modal-body{padding:16px 18px}.inv-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.inv-field label{display:block;margin-bottom:5px;font-size:10px;font-weight:750;color:#334155}.inv-form-actions{display:flex;justify-content:flex-end;gap:8px;margin-top:14px}.inv-toast{position:fixed;right:22px;bottom:22px;background:#0f172a;color:#fff;border-radius:13px;padding:10px 12px;font-size:12px;font-weight:650;box-shadow:0 14px 36px rgba(15,23,42,.24);opacity:0;transform:translateY(10px);pointer-events:none;transition:.2s;z-index:1100}.inv-toast.show{opacity:1;transform:translateY(0)}
        @media(max-width:1180px){.inv-filters{grid-template-columns:1fr 1fr}.inv-kpi-row{grid-template-columns:repeat(3,minmax(0,1fr))}.inv-charts{grid-template-columns:1fr}}@media(max-width:680px){.inv-kpi-row,.inv-filters,.inv-form-grid,.inv-balance-grid{grid-template-columns:1fr}.inv-toolbar{justify-content:flex-start}.inv-bar-row{grid-template-columns:1fr}.inv-modal-backdrop{align-items:flex-start}}
    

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
.ap-kpi span,
.ar-kpi span,
.bc-kpi-note,
.as-kpi-note,
.inv-kpi-note,
.tx-kpi-note,
.pay-kpi span {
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



/* FINAL FILTER BAR STANDARD: search + warehouse + category + period + status */
.inv-filters { display: flex !important; align-items: center !important; gap: 8px !important; flex-wrap: nowrap !important; padding: 10px !important; margin: 0 0 14px !important; background: var(--erp-surface) !important; border: 1px solid var(--erp-line) !important; border-radius: var(--erp-radius-md) !important; box-shadow: var(--erp-shadow-sm) !important; }
.inv-search-wrap { flex: 1 1 340px !important; min-width: 250px !important; }
.inv-filters .inv-select { flex: 0 0 150px !important; }
.inv-filters .inv-search, .inv-filters .inv-select, .inv-filters .inv-input { min-height: 38px !important; border-radius: var(--erp-radius-sm) !important; border: 1px solid var(--erp-control-border) !important; background: var(--erp-surface) !important; color: var(--erp-text) !important; font-weight: 600 !important; }
@media (max-width: 1060px) { .inv-filters { flex-wrap: wrap !important; } .inv-search-wrap, .inv-filters .inv-select { flex: 1 1 100% !important; min-width: 0 !important; } }
</style>

    <div class="inv-toast" data-inv-toast></div>

    

    <div class="inv-head">
        <div class="inv-title">
            <h1>Inventory Finance</h1>
            <p>Stock valuation, movement, warehouse stock and item costing.</p>
        </div>
        <div class="inv-toolbar">
        <button class="inv-btn" type="button" data-inv-action="import"><i data-lucide="upload"></i> Import</button>
        <button class="inv-btn" type="button" data-inv-action="export"><i data-lucide="download"></i> Export</button>
        <button class="inv-primary-btn" type="button" data-inv-action="create"><i data-lucide="plus"></i> Add Record</button>
    </div>
    </div>

    <div class="inv-kpi-row" data-inv-kpis></div>

<div class="inv-card inv-filters">
        <div class="inv-search-wrap"><i data-lucide="search"></i><input class="inv-search" type="search" placeholder="Search item, warehouse, movement, status..." data-inv-search></div>
        <select class="inv-select" data-inv-filter="company_id" hidden aria-hidden="true"></select>
        <select class="inv-select" data-inv-filter="branch_id" hidden aria-hidden="true"></select>
        <select class="inv-select" data-inv-filter="warehouse"><option value="all">All Warehouses</option></select>
        <select class="inv-select" data-inv-filter="category"><option value="all">All Categories</option></select>
        <select class="inv-select" data-inv-filter="period">
            <option value="all">All Periods</option><option value="today">Today</option><option value="week">This Week</option><option value="month">This Month</option><option value="year">This Year</option><option value="custom">Custom Date</option>
        </select>
        <select class="inv-select" data-inv-filter="status"><option value="all">All Status</option></select>
    </div>
    <div class="inv-custom-dates" data-inv-custom-dates>
        <input class="inv-input" type="date" data-inv-filter="from_date" aria-label="From date">
        <input class="inv-input" type="date" data-inv-filter="to_date" aria-label="To date">
    </div>

    <div class="inv-status-strip"><span data-inv-strip></span></div>
    <div class="inv-detail inv-card" data-inv-detail></div>

    <article class="inv-card inv-main-card">
        <div class="inv-section-head">
            <div><strong data-inv-active-title>Stock Valuation</strong><span data-inv-active-subtitle>Finance value of available stock by item and warehouse.</span></div>
            <button class="inv-btn" type="button" data-inv-action="refresh"><i data-lucide="refresh-cw"></i> Refresh</button>
        </div>
        <div class="inv-tabs" data-inv-tabs></div>
        <div data-inv-table></div>
    </article>

    <section class="inv-charts">
        <article class="inv-card inv-chart"><div class="inv-chart-title">Category Value Mix</div><div data-inv-chart="category_value"></div></article>
        <article class="inv-card inv-chart"><div class="inv-chart-title">Warehouse Value Mix</div><div data-inv-chart="warehouse_value"></div></article>
        <article class="inv-card inv-chart"><div class="inv-chart-title">Movement Type Value</div><div data-inv-chart="movement_type"></div></article>
        <article class="inv-card inv-chart"><div class="inv-chart-title">Status Mix</div><div data-inv-chart="status_mix"></div></article>
    </section>

    <div class="inv-modal-backdrop" hidden data-inv-modal>
        <div class="inv-modal" role="dialog" aria-modal="true">
            <div class="inv-modal-head"><div><strong data-inv-modal-title>Add Record</strong><span data-inv-modal-subtitle>Records are saved into finance_db.</span></div><button class="inv-icon-btn" type="button" data-inv-action="close-modal" aria-label="Close"><i data-lucide="x"></i></button></div>
            <div class="inv-modal-body">
                <form data-inv-form><div class="inv-form-grid" data-inv-form-grid></div><div class="inv-form-actions"><button class="inv-btn" type="button" data-inv-action="close-modal">Cancel</button><button class="inv-primary-btn" type="submit">Save Record</button></div></form>
                <div hidden data-inv-import-box><div class="inv-empty">Paste CSV data. First row must contain column names like Item Code,Date,Item Name,Category,Warehouse,Quantity,Unit Cost,Stock Value,Status.</div><textarea class="inv-textarea" rows="8" data-inv-csv></textarea><div class="inv-form-actions"><button class="inv-btn" type="button" data-inv-action="close-modal">Cancel</button><button class="inv-primary-btn" type="button" data-inv-action="save-import">Import CSV</button></div></div>
            </div>
        </div>
    </div>

    <script>
        (function(){
            'use strict';
            var root=document.currentScript?document.currentScript.closest('[data-inv-page]'):document.querySelector('[data-inv-page]');
            if(!root||root.getAttribute('data-inv-ready')==='1'){return;} root.setAttribute('data-inv-ready','1');
            var API='<?php echo site_url('finance/inventory/data'); ?>';
            var SAVE='<?php echo site_url('finance/inventory/save'); ?>';
            var DEL='<?php echo site_url('finance/inventory/delete'); ?>';
            var DUP='<?php echo site_url('finance/inventory/duplicate'); ?>';
            var IMP='<?php echo site_url('finance/inventory/import'); ?>';
            var state={tab:'valuation',search:'',company_id:1,branch_id:0,warehouse:'all',category:'all',period:'all',status:'all',from_date:'',to_date:'',page:1,per_page:10,detail_key:''};
            var data={};
            function qs(s){return root.querySelector(s);} function qsa(s){return Array.prototype.slice.call(root.querySelectorAll(s));}
            function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(s){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s];});}
            function money(v){if(window.FinERP&&typeof FinERP.formatMoney==='function'){return FinERP.formatMoney(v,{maximumFractionDigits:0,minimumFractionDigits:0});}return '₹'+(Number(v||0)).toLocaleString('en-IN',{maximumFractionDigits:0});}
            function qty(v){return (Number(v||0)).toLocaleString('en-IN',{maximumFractionDigits:2}).replace(/\.00$/,'');}
            function value(v,f){if(f==='money'){return money(v);} if(f==='qty'){return qty(v);} return qty(v);}
            function iconRefresh(){if(window.lucide&&window.lucide.createIcons){window.lucide.createIcons();}}
            function params(){var p=new URLSearchParams();Object.keys(state).forEach(function(k){if(state[k]!==undefined&&state[k]!==null){p.append(k,state[k]);}});return p.toString();}
            function setLoading(on){var strip=qs('[data-inv-strip]');if(strip){strip.style.width=on?'75%':'20%';}}
            function toast(msg){var el=qs('[data-inv-toast]');el.textContent=msg;el.classList.add('show');clearTimeout(toast.t);toast.t=setTimeout(function(){el.classList.remove('show');},2600);}
            function json(r){return r.text().then(function(t){try{return JSON.parse(t);}catch(e){throw new Error('Invalid JSON response. Check route/controller.');}});}
            function load(){setLoading(true);fetch(API+'?'+params(),{headers:{'Accept':'application/json'}}).then(json).then(function(res){if(!res.success){throw new Error(res.message||'Request failed');}data=res.data||{};syncFilters();render();}).catch(function(e){toast(e.message);qs('[data-inv-table]').innerHTML='<div class="inv-empty">'+esc(e.message)+'</div>';}).finally(function(){setLoading(false);});}
            function syncFilters(){var companies=data.companies||[];var branches=data.branches||[];fillSelect('[data-inv-filter="company_id"]',companies.map(function(c){return {value:c.id,label:(c.company_name||'Company')+(c.company_code?' ('+c.company_code+')':'')};}),'Select Company',state.company_id);fillSelect('[data-inv-filter="branch_id"]',[{value:0,label:'All Branches'}].concat(branches.map(function(b){return {value:b.id,label:b.branch_name||'Branch'};})),null,state.branch_id);fillSimple('[data-inv-filter="warehouse"]','All Warehouses',data.warehouses||[],state.warehouse);fillSimple('[data-inv-filter="category"]','All Categories',data.categories||[],state.category);fillSimple('[data-inv-filter="status"]','All Status',data.statuses||[],state.status);var periodEl=qs('[data-inv-filter="period"]'); if(periodEl){periodEl.value=state.period;}var fromEl=qs('[data-inv-filter="from_date"]'); if(fromEl){fromEl.value=state.from_date||'';}var toEl=qs('[data-inv-filter="to_date"]'); if(toEl){toEl.value=state.to_date||'';}var customDates=qs('[data-inv-custom-dates]'); if(customDates){customDates.classList.toggle('is-visible',state.period==='custom');}}
            function fillSelect(sel,items,emptyLabel,val){var el=qs(sel);if(!el){return;}var html='';if(emptyLabel){html+='<option value="">'+esc(emptyLabel)+'</option>';}items.forEach(function(i){html+='<option value="'+esc(i.value)+'" '+(String(i.value)===String(val)?'selected':'')+'>'+esc(i.label)+'</option>';});el.innerHTML=html;if(el.value===''){el.value=String(val||'');}}
            function fillSimple(sel,label,items,val){var el=qs(sel);if(!el){return;}var html='<option value="all">'+esc(label)+'</option>';items.forEach(function(v){html+='<option value="'+esc(v)+'" '+(String(v)===String(val)?'selected':'')+'>'+esc(v)+'</option>';});el.innerHTML=html;el.value=val||'all';}
            function render(){renderTitle();renderTabs();renderKpis();renderTable();renderDetail();renderCharts();iconRefresh();}
            function renderTitle(){var cfg=data.active_config||{};qs('[data-inv-active-title]').textContent=cfg.title||'Inventory Finance';qs('[data-inv-active-subtitle]').textContent=cfg.subtitle||'';}
            function renderTabs(){var tabs=data.tabs||{};var html='';Object.keys(tabs).forEach(function(k){html+='<button class="inv-tab '+(state.tab===k?'is-active':'')+'" type="button" data-inv-tab="'+esc(k)+'">'+esc(tabs[k].title)+'</button>';});qs('[data-inv-tabs]').innerHTML=html;}
            function renderKpis(){var box=qs('[data-inv-kpis]');var rows=(data.kpis||[]);if(window.FinCoreKpi&&box){FinCoreKpi.renderRow(box,rows,{cardClass:'inv-kpi fc-kpi-card',isActive:function(k){return state.detail_key===k.key;},detail:(data.detail&&state.detail_key)?data.detail:null,attrs:function(k){return 'data-inv-action="kpi" data-key="'+esc(k.key)+'"';},valueHtml:function(k){return esc(value(k.value,k.format));},emptyHtml:'<div class="fc-kpi-empty">No KPI data found.</div>',afterRender:iconRefresh});return;}var html='';rows.forEach(function(k){html+='<button class="inv-kpi fc-kpi-card" type="button" data-inv-action="kpi" data-key="'+esc(k.key)+'"><span class="inv-kpi-icon fc-kpi-icon '+esc(k.color||'blue')+'"><i data-lucide="'+esc(k.icon||'circle')+'"></i></span><span class="fc-kpi-copy"><small>'+esc(k.label)+'</small><strong>'+value(k.value,k.format)+'</strong><span class="note">'+esc(k.note||'Click for details')+'</span></span></button>';});box.innerHTML=html;}
            function renderTable(){var cfg=data.active_config||{columns:[]};var cols=cfg.columns||[];var rows=data.rows||[];var html='<div class="inv-table-wrap"><table class="inv-table"><thead><tr>';cols.forEach(function(c){html+='<th>'+esc(c)+'</th>';});html+='<th>Action</th></tr></thead><tbody>';if(!rows.length){html+='<tr><td colspan="'+(cols.length+1)+'"><div class="inv-empty">No inventory records found for selected filters.</div></td></tr>';}else{rows.forEach(function(r){html+='<tr>';cols.forEach(function(c){var v=r[c];if(['Unit Cost','Stock Value','Value','Material Cost','Landed Cost','Average Cost','Value Change'].indexOf(c)>=0){v=money(v);}else if(['Quantity','Available Qty','Reserved Qty','Reorder Level','Qty Change'].indexOf(c)>=0){v=qty(v);}else if(c==='Status'||c==='Approval Status'){v='<span class="inv-pill '+esc(String(r[c]).replace(/\s+/g,'.'))+'">'+esc(r[c])+'</span>';}else{v=esc(v);}html+='<td>'+v+'</td>';});html+='<td><span class="inv-table-actions"><button class="inv-icon-btn" type="button" data-inv-action="edit" data-id="'+esc(r.id)+'"><i data-lucide="pencil"></i></button>'+(window.FinCoreSubLedgerGl?FinCoreSubLedgerGl.renderActionButton('inventory',state.tab,r.id,r.gl_posting_status,r.status||r.Status):'')+'<button class="inv-icon-btn" type="button" data-inv-action="duplicate" data-id="'+esc(r.id)+'"><i data-lucide="copy"></i></button><button class="inv-icon-btn" type="button" data-inv-action="delete" data-id="'+esc(r.id)+'"><i data-lucide="trash-2"></i></button></span></td></tr>';});}html+='</tbody></table></div>';var p=data.pagination||{page:1,total_pages:1,total:0};html+='<div class="inv-pager"><span>Showing '+rows.length+' of '+(p.total||0)+' records • Page '+(p.page||1)+' of '+(p.total_pages||1)+'</span><span><button class="inv-btn" type="button" data-inv-action="prev">Previous</button> <button class="inv-btn" type="button" data-inv-action="next">Next</button></span></div>';qs('[data-inv-table]').innerHTML=html;}
            function renderDetail(){var box=qs('[data-inv-detail]');if(box){box.classList.remove('is-visible');box.innerHTML='';}}
            function smallTable(cols,rows){var html='<div class="inv-table-wrap"><table class="inv-table"><thead><tr>';cols.forEach(function(c){html+='<th>'+esc(c)+'</th>';});html+='</tr></thead><tbody>';if(!rows.length){html+='<tr><td colspan="'+(cols.length||1)+'"><div class="inv-empty">No detail records found.</div></td></tr>';}else{rows.forEach(function(r){html+='<tr>';cols.forEach(function(c){var v=r[c];if(['Unit Cost','Stock Value','Value','Material Cost','Landed Cost','Average Cost','Value Change'].indexOf(c)>=0){v=money(v);}else if(['Quantity','Available Qty','Reserved Qty','Reorder Level','Qty Change'].indexOf(c)>=0){v=qty(v);}else{v=esc(v);}html+='<td>'+v+'</td>';});html+='</tr>';});}return html+'</tbody></table></div>';}
            function renderCharts(){['category_value','warehouse_value','movement_type','status_mix'].forEach(function(key){var el=qs('[data-inv-chart="'+key+'"]');var rows=(data.charts&&data.charts[key])?data.charts[key]:[];if(el){el.innerHTML=bars(rows,key==='status_mix'?'number':'money');}});}
            function bars(rows,fmt){if(!rows.length){return '<div class="inv-empty">No chart data available.</div>';}var max=1;rows.forEach(function(r){max=Math.max(max,Number(r.value||0));});var html='<div class="inv-bars">';rows.forEach(function(r){var w=Math.max(4,Math.round((Number(r.value||0)/max)*100));html+='<div class="inv-bar-row"><span>'+esc(r.label||'Other')+'</span><span class="inv-bar-track"><span class="inv-bar-fill" style="width:'+w+'%"></span></span><strong>'+(fmt==='number'?qty(r.value||0):money(r.value||0))+'</strong></div>';});return html+'</div>';}
            function openModal(mode,id){var row=null;if(id){(data.rows||[]).forEach(function(r){if(String(r.id)===String(id)){row=r;}});}qs('[data-inv-modal-title]').textContent=(row?'Edit ':'Add ')+((data.active_config&&data.active_config.title)||'Record');qs('[data-inv-modal-subtitle]').textContent='Records are saved into finance_db.';qs('[data-inv-form]').hidden=false;qs('[data-inv-import-box]').hidden=true;renderForm(row);qs('[data-inv-modal]').hidden=false;iconRefresh();}
            function renderForm(row){var cfg=data.active_config||{fields:[]};var html='<input type="hidden" name="id" value="'+esc(row?row.id:0)+'">';(cfg.fields||[]).forEach(function(f){var val=row?(row[f.key]!==undefined?row[f.key]:row[f.name]):'';html+='<div class="inv-field"><label>'+esc(f.name)+'</label>';if(f.type==='select'){html+='<select class="inv-select" name="'+esc(f.key)+'">';(f.options||[]).forEach(function(o){html+='<option value="'+esc(o)+'" '+(String(val)===String(o)?'selected':'')+'>'+esc(o)+'</option>';});html+='</select>';}else{html+='<input class="inv-input" name="'+esc(f.key)+'" type="'+esc(f.type||'text')+'" value="'+esc(val)+'" placeholder="'+esc(f.placeholder||'')+'">';}html+='</div>';});qs('[data-inv-form-grid]').innerHTML=html;}
            function closeModal(){qs('[data-inv-modal]').hidden=true;}
            function submitForm(ev){ev.preventDefault();var form=new FormData(ev.target);var payload={company_id:state.company_id,branch_id:state.branch_id};form.forEach(function(v,k){payload[k]=v;});fetch(SAVE+'/'+encodeURIComponent(state.tab),{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify(payload)}).then(json).then(function(res){if(!res.success){throw new Error(res.message||'Save failed');}toast(res.message||'Saved');closeModal();load();}).catch(function(e){toast(e.message);});}
            function doDelete(id){if(!confirm('Delete this inventory record?')){return;}fetch(DEL+'/'+encodeURIComponent(state.tab)+'/'+encodeURIComponent(id),{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify({company_id:state.company_id})}).then(json).then(function(res){if(!res.success){throw new Error(res.message||'Delete failed');}toast('Deleted');load();}).catch(function(e){toast(e.message);});}
            function duplicate(id){fetch(DUP+'/'+encodeURIComponent(state.tab)+'/'+encodeURIComponent(id),{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify({company_id:state.company_id})}).then(json).then(function(res){if(!res.success){throw new Error(res.message||'Duplicate failed');}toast('Duplicated');load();}).catch(function(e){toast(e.message);});}
            function openImport(){qs('[data-inv-modal-title]').textContent='Import '+((data.active_config&&data.active_config.title)||'Records');qs('[data-inv-modal-subtitle]').textContent='Paste CSV. First row must contain column names.';qs('[data-inv-form]').hidden=true;qs('[data-inv-import-box]').hidden=false;qs('[data-inv-csv]').value='';qs('[data-inv-modal]').hidden=false;}
            function parseCsv(text){var lines=String(text||'').split(/\r?\n/).filter(function(l){return l.trim()!=='';});if(lines.length<2){return [];}var heads=lines.shift().split(',').map(function(h){return h.trim();});return lines.map(function(l){var vals=l.split(',');var row={};heads.forEach(function(h,i){row[h]=vals[i]!==undefined?vals[i].trim():'';});return row;});}
            function saveImport(){var rows=parseCsv(qs('[data-inv-csv]').value);if(!rows.length){toast('CSV import needs header row and data rows.');return;}fetch(IMP+'/'+encodeURIComponent(state.tab),{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify({company_id:state.company_id,branch_id:state.branch_id,rows:rows})}).then(json).then(function(res){if(!res.success){throw new Error(res.message||'Import failed');}toast('Imported '+((res.data&&res.data.imported)||rows.length)+' rows');closeModal();load();}).catch(function(e){toast(e.message);});}
            function exportCsv(){var cols=(data.active_config&&data.active_config.columns)||[];var rows=data.rows||[];var csv=[cols.join(',')].concat(rows.map(function(r){return cols.map(function(c){return '"'+String(r[c]==null?'':r[c]).replace(/"/g,'""')+'"';}).join(',');})).join('\n');var a=document.createElement('a');a.href=URL.createObjectURL(new Blob([csv],{type:'text/csv'}));a.download='inventory-'+state.tab+'.csv';a.click();URL.revokeObjectURL(a.href);}
            root.addEventListener('click',function(ev){var b=ev.target.closest('[data-inv-action],[data-inv-tab]');if(!b){return;}var tab=b.getAttribute('data-inv-tab');if(tab){state.tab=tab;state.page=1;state.detail_key='';load();return;}var a=b.getAttribute('data-inv-action');if(a==='create'){openModal('create');}if(a==='edit'){openModal('edit',b.getAttribute('data-id'));}if(a==='delete'){doDelete(b.getAttribute('data-id'));}if(a==='duplicate'){duplicate(b.getAttribute('data-id'));}if(a==='refresh'){load();}if(a==='close-modal'){closeModal();}if(a==='import'){openImport();}if(a==='save-import'){saveImport();}if(a==='export'){exportCsv();}if(a==='prev'){state.page=Math.max(1,state.page-1);load();}if(a==='next'){var tp=(data.pagination&&data.pagination.total_pages)||1;state.page=Math.min(tp,state.page+1);load();}if(a==='kpi'){var key=b.getAttribute('data-key')||'';state.detail_key=state.detail_key===key?'':key;load();}if(a==='clear-detail'){state.detail_key='';load();}});
            root.addEventListener('change',function(ev){var k=ev.target.getAttribute('data-inv-filter');if(!k){return;}state[k]=ev.target.value;state.page=1;if(k==='company_id'){state.branch_id=0;}var customDates=qs('[data-inv-custom-dates]'); if(customDates){customDates.classList.toggle('is-visible',state.period==='custom');}load();});
            var timer=null;qs('[data-inv-search]').addEventListener('input',function(ev){clearTimeout(timer);timer=setTimeout(function(){state.search=ev.target.value||'';state.page=1;load();},250);});
            qs('[data-inv-form]').addEventListener('submit',submitForm);
            if(window.FinCoreSubLedgerGl){FinCoreSubLedgerGl.bind(root,'inventory',function(){return state.tab;},load);}
            load();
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

