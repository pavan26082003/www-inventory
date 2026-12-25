<section class="finance-page fincore-tax-page" data-tax-page>
    <style>
        .fincore-tax-page{--tx-bg:var(--finance-bg,#f6f8fb);--tx-card:var(--finance-surface,#fff);--tx-soft:var(--finance-surface-2,#f8fafc);--tx-text:var(--finance-text,#162033);--tx-muted:var(--finance-muted,#6b7280);--tx-line:var(--finance-line,#e5eaf2);--tx-blue:var(--finance-blue,#2563eb);--tx-blue-soft:var(--finance-blue-soft,#eff6ff);--tx-green:var(--finance-green,#059669);--tx-orange:var(--finance-orange,#d97706);--tx-red:var(--finance-red,#dc2626);width:100%;min-width:0;color:var(--tx-text)}
        .fincore-tax-page *{box-sizing:border-box}.fincore-tax-page button,.fincore-tax-page input,.fincore-tax-page select,.fincore-tax-page textarea{font:inherit}.fincore-tax-page button{cursor:pointer}
        .tx-card{background:var(--tx-card);border:1px solid var(--tx-line);border-radius:22px;box-shadow:0 10px 28px rgba(15,23,42,.055)}
        .tx-toolbar{display:flex;justify-content:flex-end;gap:8px;margin-bottom:12px;flex-wrap:wrap}.tx-btn,.tx-primary-btn,.tx-icon-btn{border:1px solid var(--tx-line);background:#fff;color:var(--tx-text);border-radius:11px;min-height:36px;padding:8px 11px;font-size:11px;font-weight:650;display:inline-flex;align-items:center;justify-content:center;gap:7px;white-space:nowrap;transition:.18s ease}.tx-btn:hover,.tx-icon-btn:hover{background:var(--tx-blue-soft);color:var(--tx-blue);border-color:#bfdbfe}.tx-primary-btn{background:var(--tx-blue);border-color:var(--tx-blue);color:#fff;box-shadow:0 10px 22px rgba(37,99,235,.2)}.tx-icon-btn{width:34px;height:34px;padding:0}.tx-btn svg,.tx-primary-btn svg,.tx-icon-btn svg{width:15px;height:15px}
        .tx-filters{display:grid;grid-template-columns:minmax(240px,1.45fr) repeat(5,minmax(120px,.78fr));gap:8px;align-items:center;margin-bottom:8px;padding:10px;background:linear-gradient(180deg,#fff 0%,#f8fbff 100%)}.tx-search,.tx-select,.tx-input,.tx-textarea{width:100%;min-height:36px;border:1px solid var(--tx-line);border-radius:11px;background:#fff;color:var(--tx-text);outline:none;padding:8px 10px;font-size:11px;font-weight:600}.tx-search-wrap{position:relative}.tx-search-wrap i{position:absolute;left:10px;top:50%;width:15px;height:15px;transform:translateY(-50%);color:var(--tx-muted)}.tx-search-wrap .tx-search{padding-left:32px}.tx-custom-dates{display:none;grid-template-columns:repeat(2,minmax(150px,220px));gap:8px;justify-content:end;margin:0 0 12px}.tx-custom-dates.is-visible{display:grid}
        .tx-status-strip{margin-bottom:10px;font-size:11px;font-weight:650;color:var(--tx-muted);display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap}.tx-kpi-row{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:8px;margin-bottom:12px}.tx-kpi{min-height:78px;border:1px solid var(--tx-line);background:linear-gradient(180deg,#fff 0%,#f8fbff 100%);border-radius:14px;padding:9px;display:grid;grid-template-columns:30px minmax(0,1fr);gap:8px;align-items:center;text-align:left;box-shadow:0 6px 16px rgba(15,23,42,.05)}.tx-kpi:hover{border-color:#bfdbfe;transform:translateY(-1px)}.tx-kpi-icon{width:30px;height:30px;border-radius:10px;display:inline-flex;align-items:center;justify-content:center}.tx-kpi-icon svg{width:15px;height:15px}.tx-kpi-icon.blue{background:var(--tx-blue-soft);color:var(--tx-blue)}.tx-kpi-icon.green{background:rgba(5,150,105,.1);color:var(--tx-green)}.tx-kpi-icon.orange{background:rgba(217,119,6,.1);color:var(--tx-orange)}.tx-kpi-icon.red{background:rgba(220,38,38,.1);color:var(--tx-red)}.tx-kpi-title{display:block;font-size:10px;font-weight:700;color:var(--tx-muted)}.tx-kpi-value{display:block;margin-top:4px;font-size:17px;line-height:1;font-weight:750;color:var(--tx-text);letter-spacing:-.03em}.tx-kpi-note{display:block;margin-top:4px;font-size:10px;font-weight:600;color:var(--tx-muted)}
        .tx-main-card{padding:10px;margin-bottom:12px}.tx-section-head{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:8px}.tx-section-head strong{display:block;font-size:13px;font-weight:720;letter-spacing:-.02em}.tx-section-head span{display:block;margin-top:2px;font-size:10px;font-weight:600;color:var(--tx-muted)}.tx-tabs{display:flex;flex-wrap:wrap;gap:7px;margin:8px 0 10px}.tx-tab{border:1px solid var(--tx-line);background:#fff;color:#183153;border-radius:999px;padding:8px 11px;font-size:11px;font-weight:650}.tx-tab.is-active{background:var(--tx-blue-soft);border-color:#bfdbfe;color:var(--tx-blue)}
        .tx-table-wrap{width:100%;overflow:auto;border:1px solid var(--tx-line);border-radius:14px}.tx-table{width:100%;border-collapse:collapse;min-width:940px;background:#fff}.tx-table th,.tx-table td{padding:10px 9px;border-bottom:1px solid var(--tx-line);font-size:11px;text-align:left;vertical-align:middle;white-space:nowrap}.tx-table th{background:#f8fafc;color:#334155;font-weight:720}.tx-table td{font-weight:600;color:#243047}.tx-table tr:last-child td{border-bottom:0}.tx-table-actions{display:flex;gap:6px}.tx-empty{padding:30px;text-align:center;color:var(--tx-muted);font-size:12px;font-weight:650}.tx-pager{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:9px 2px 0;color:var(--tx-muted);font-size:10px;font-weight:650}.tx-pill{display:inline-flex;align-items:center;border-radius:999px;padding:4px 8px;font-size:10px;font-weight:750;background:#f1f5f9;color:#334155}.tx-pill.Paid,.tx-pill.Filed,.tx-pill.Completed,.tx-pill.Matched,.tx-pill.Claimed,.tx-pill.Available,.tx-pill.Reconciled{background:rgba(5,150,105,.1);color:var(--tx-green)}.tx-pill.Pending,.tx-pill.Review,.tx-pill.Draft,.tx-pill.Payable{background:rgba(217,119,6,.1);color:var(--tx-orange)}.tx-pill.Overdue,.tx-pill.Rejected,.tx-pill.Failed,.tx-pill.Blocked,.tx-pill.Cancelled{background:rgba(220,38,38,.1);color:var(--tx-red)}
        .tx-detail{display:none;margin-bottom:12px;padding:10px}.tx-detail.is-visible{display:block}.tx-detail-top{display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:8px}.tx-detail-title{font-size:13px;font-weight:750}.tx-charts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.tx-chart{padding:12px}.tx-chart-title{font-size:12px;font-weight:750;margin-bottom:10px}.tx-bars{display:grid;gap:8px}.tx-bar-row{display:grid;grid-template-columns:145px minmax(0,1fr) 92px;gap:8px;align-items:center;font-size:10px;font-weight:650;color:#334155}.tx-bar-track{height:9px;background:#eef2f7;border-radius:999px;overflow:hidden}.tx-bar-fill{height:100%;background:linear-gradient(90deg,#93c5fd,#2563eb);border-radius:999px}.tx-summary-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.tx-summary-item{border:1px solid var(--tx-line);border-radius:12px;background:#f8fafc;padding:10px}.tx-summary-item span{display:block;font-size:10px;font-weight:700;color:var(--tx-muted)}.tx-summary-item strong{display:block;margin-top:6px;font-size:13px;font-weight:800;color:var(--tx-text)}
        .tx-modal-backdrop{position:fixed;inset:0;background:rgba(15,23,42,.45);z-index:1000;display:flex;align-items:center;justify-content:center;padding:20px}.tx-modal-backdrop[hidden]{display:none}.tx-modal{width:min(900px,100%);max-height:88vh;overflow:auto;background:#fff;border-radius:24px;box-shadow:0 24px 70px rgba(15,23,42,.24);border:1px solid rgba(255,255,255,.6)}.tx-modal-head{display:flex;justify-content:space-between;gap:12px;padding:16px 18px;border-bottom:1px solid var(--tx-line)}.tx-modal-head strong{font-size:15px;font-weight:750}.tx-modal-head span{display:block;margin-top:2px;font-size:11px;font-weight:600;color:var(--tx-muted)}.tx-modal-body{padding:16px 18px}.tx-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.tx-field label{display:block;margin-bottom:5px;font-size:10px;font-weight:750;color:#334155}.tx-form-actions{display:flex;justify-content:flex-end;gap:8px;margin-top:14px}        .tx-toast{position:fixed;right:22px;bottom:22px;background:#0f172a;color:#fff;border-radius:13px;padding:10px 12px;font-size:12px;font-weight:650;box-shadow:0 14px 36px rgba(15,23,42,.24);opacity:0;transform:translateY(10px);pointer-events:none;transition:.2s;z-index:1100}.tx-toast.show{opacity:1;transform:translateY(0)}
        .tx-govt-btn{border-color:rgba(124,58,237,.28);background:linear-gradient(180deg,#fff 0%,#faf8ff 100%);color:#6d28d9}.tx-govt-btn:hover{background:rgba(124,58,237,.08);color:#5b21b6;border-color:rgba(124,58,237,.42)}.tx-govt-notice{grid-column:1/-1;padding:12px 14px;border:1px dashed rgba(124,58,237,.28);border-radius:14px;background:rgba(124,58,237,.06);color:#475569;font-size:11px;line-height:1.45;font-weight:600}.tx-govt-notice strong{display:block;margin-bottom:4px;color:#312e81;font-size:12px}
        @media(max-width:1180px){.tx-filters{grid-template-columns:1fr 1fr}.tx-kpi-row{grid-template-columns:repeat(3,minmax(0,1fr))}.tx-charts{grid-template-columns:1fr}}@media(max-width:680px){.tx-kpi-row,.tx-filters,.tx-form-grid,.tx-summary-grid{grid-template-columns:1fr}.tx-toolbar{justify-content:flex-start}.tx-bar-row{grid-template-columns:1fr}.tx-modal-backdrop{align-items:flex-start}.tx-custom-dates{grid-template-columns:1fr}}
    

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



/* FINAL FILTER BAR STANDARD: search + tax type + period + status */
.tx-filters { display: flex !important; align-items: center !important; gap: 8px !important; flex-wrap: nowrap !important; padding: 10px !important; margin: 0 0 14px !important; background: var(--erp-surface) !important; border: 1px solid var(--erp-line) !important; border-radius: var(--erp-radius-md) !important; box-shadow: var(--erp-shadow-sm) !important; }
.tx-search-wrap { flex: 1 1 360px !important; min-width: 260px !important; }
.tx-filters .tx-select { flex: 0 0 160px !important; }
.tx-filters .tx-search, .tx-filters .tx-select, .tx-filters .tx-input { min-height: 38px !important; border-radius: var(--erp-radius-sm) !important; border: 1px solid var(--erp-control-border) !important; background: var(--erp-surface) !important; color: var(--erp-text) !important; font-weight: 600 !important; }
@media (max-width: 980px) { .tx-filters { flex-wrap: wrap !important; } .tx-search-wrap, .tx-filters .tx-select { flex: 1 1 100% !important; min-width: 0 !important; } }
</style>

    <div class="tx-toast" data-tax-toast></div>

    

    <div class="tx-head">
        <div class="tx-title">
            <h1>Tax Management</h1>
            <p>GST, TDS/TCS, tax payments and filing summary records.</p>
        </div>
        <div class="tx-toolbar">
        <button class="tx-btn tx-govt-btn" type="button" data-tax-action="file-govt" hidden data-tax-govt-toolbar><i data-lucide="external-link"></i> File on Govt Portal</button>
        <button class="tx-btn" type="button" data-tax-action="import"><i data-lucide="upload"></i> Import</button>
        <button class="tx-btn" type="button" data-tax-action="export"><i data-lucide="download"></i> Export</button>
        <button class="tx-primary-btn" type="button" data-tax-action="create"><i data-lucide="plus"></i> Add Record</button>
    </div>
    </div>

    <div class="tx-kpi-row" data-tax-kpis></div>

<div class="tx-card tx-filters">
        <div class="tx-search-wrap"><i data-lucide="search"></i><input class="tx-search" type="search" placeholder="Search GSTIN, invoice, party, challan, filing..." data-tax-search></div>
        <select class="tx-select" data-tax-filter="company_id"><option value="">Active company</option></select>
        <select class="tx-select" data-tax-filter="branch_id"><option value="0">All Branches</option></select>
        <select class="tx-select" data-tax-filter="tax_type"><option value="all">All Tax Types</option></select>
        <select class="tx-select" data-tax-filter="period">
            <option value="all">All Periods</option><option value="today">Today</option><option value="week">This Week</option><option value="month">This Month</option><option value="quarter">This Quarter</option><option value="year">This Year</option><option value="custom">Custom Date</option>
        </select>
        <select class="tx-select" data-tax-filter="status"><option value="all">All Status</option></select>
    </div>
    <div class="tx-custom-dates" data-tax-custom-dates>
        <input class="tx-input" type="date" data-tax-filter="from_date" aria-label="From date">
        <input class="tx-input" type="date" data-tax-filter="to_date" aria-label="To date">
    </div>

    <div class="tx-status-strip"><span data-tax-strip></span></div>
    <div class="tx-detail tx-card" data-tax-detail></div>

    <article class="tx-card tx-main-card">
        <div class="tx-section-head">
            <div><strong data-tax-active-title>GST Input / ITC</strong><span data-tax-active-subtitle>Purchase-side GST credits.</span></div>
            <button class="tx-btn" type="button" data-tax-action="refresh"><i data-lucide="refresh-cw"></i> Refresh</button>
        </div>
        <div class="tx-tabs" data-tax-tabs></div>
        <div data-tax-table></div>
    </article>

    <section class="tx-charts">
        <article class="tx-card tx-chart"><div class="tx-chart-title">Tax Type Amount Mix</div><div data-tax-chart="tax_type_mix"></div></article>
        <article class="tx-card tx-chart"><div class="tx-chart-title">Status Mix</div><div data-tax-chart="status_mix"></div></article>
        <article class="tx-card tx-chart"><div class="tx-chart-title">Liability Flow</div><div data-tax-chart="liability_flow"></div></article>
        <article class="tx-card tx-chart"><div class="tx-chart-title">Filing Due Status</div><div data-tax-chart="filing_due"></div></article>
    </section>

    <div class="tx-modal-backdrop" hidden data-tax-modal>
        <div class="tx-modal" role="dialog" aria-modal="true">
            <div class="tx-modal-head"><div><strong data-tax-modal-title>Add Record</strong><span data-tax-modal-subtitle>Records are saved into finance_db.</span></div><button class="tx-icon-btn" type="button" data-tax-action="close-modal" aria-label="Close"><i data-lucide="x"></i></button></div>
            <div class="tx-modal-body">
                <form data-tax-form><div class="tx-form-grid" data-tax-form-grid></div><div class="tx-form-actions"><button class="tx-btn" type="button" data-tax-action="close-modal">Cancel</button><button class="tx-btn tx-govt-btn" type="button" data-tax-action="file-govt-modal" hidden data-tax-govt-modal><i data-lucide="external-link"></i> Open Govt Portal</button><button class="tx-primary-btn" type="submit">Save Record</button></div></form>
                <div hidden data-tax-import-box><div class="tx-empty">Paste CSV data. First row must contain column names like GSTIN,Invoice No,Vendor,Date,Taxable Value,GST Amount,Status.</div><textarea class="tx-textarea" rows="8" data-tax-csv></textarea><div class="tx-form-actions"><button class="tx-btn" type="button" data-tax-action="close-modal">Cancel</button><button class="tx-primary-btn" type="button" data-tax-action="save-import">Import CSV</button></div></div>
            </div>
        </div>
    </div>

    <script>
        (function(){
            'use strict';
            var root=document.currentScript?document.currentScript.closest('[data-tax-page]'):document.querySelector('[data-tax-page]');
            if(!root||root.getAttribute('data-tax-ready')==='1'){return;} root.setAttribute('data-tax-ready','1');
            var API='<?php echo site_url('finance/tax-management/data'); ?>';
            var SAVE='<?php echo site_url('finance/tax-management/save'); ?>';
            var DEL='<?php echo site_url('finance/tax-management/delete'); ?>';
            var DUP='<?php echo site_url('finance/tax-management/duplicate'); ?>';
            var IMP='<?php echo site_url('finance/tax-management/import'); ?>';
            var state={tab:'gstInput',search:'',company_id:'',branch_id:'0',tax_type:'all',period:'all',status:'all',from_date:'',to_date:'',page:1,per_page:10,detail_key:''};
            var last={tabs:[],active_config:{columns:{},fields:[]},rows:[],companies:[],branches:[],tax_types:[],statuses:[],kpis:[],charts:{},detail:null,total:0,page:1,total_pages:1};
            function q(s){return root.querySelector(s)} function qa(s){return Array.prototype.slice.call(root.querySelectorAll(s))}
            function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
            function money(v){if(window.FinERP&&typeof FinERP.formatMoney==='function'){return FinERP.formatMoney(v,{maximumFractionDigits:0,minimumFractionDigits:0});}var n=Number(v||0);return '₹'+n.toLocaleString('en-IN',{maximumFractionDigits:0});}
            function fmt(v,f){if(f==='money')return money(v); if(f==='number')return Number(v||0).toLocaleString('en-IN'); return esc(v);}
            function toast(msg){var el=q('[data-tax-toast]'); if(!el)return; el.textContent=msg; el.classList.add('show'); setTimeout(function(){el.classList.remove('show');},2200)}
            function icons(){if(window.lucide&&window.lucide.createIcons){window.lucide.createIcons();}}
            function qs(){var p=new URLSearchParams(); Object.keys(state).forEach(function(k){if(state[k]!==''&&state[k]!=null)p.append(k,state[k]);}); return p.toString();}
            function load(){return fetch(API+'?'+qs(),{headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}}).then(function(r){return r.json();}).then(function(res){if(!res.success){throw new Error(res.message||'Unable to load tax data');} last=res.data||{}; syncState(); render();}).catch(function(e){renderError(e.message);});}
            function syncState(){if(!state.company_id&&last.filters&&last.filters.company_id){state.company_id=String(last.filters.company_id);} if(last.active_tab){state.tab=last.active_tab;} }
            var modalGovtRow={};
            function isGovtFilingTab(){return !!last.govt_filing_enabled;}
            function rowNeedsGovtFiling(row){var s=String((row&&row.status)||'').toLowerCase(); return ['pending','overdue','review','draft','payable'].indexOf(s)>=0;}
            function resolveGovtPortal(row){row=row||{}; var filing=String(row.filing_type||'').toUpperCase(); var tax=String(row.tax_type||'').toLowerCase(); var task=String(row.task_name||'').toLowerCase(); var portals=last.govt_portals||{}; if(filing.indexOf('GSTR')===0||(task.indexOf('gstr')>=0&&task.indexOf('gst')>=0)){return {url:portals.gst_login||portals.gst_home||last.tab_portal,label:'GST Portal'};} if(filing.indexOf('TDS')>=0||filing.indexOf('TCS')>=0||tax==='tds'||tax==='tcs'||task.indexOf('tds')>=0||task.indexOf('tcs')>=0){return {url:portals.tds_traces||last.tab_portal,label:'TRACES (TDS/TCS)'};} if(filing.indexOf('ITR')>=0||filing.indexOf('ADVANCE')>=0||tax.indexOf('income')>=0||task.indexOf('itr')>=0||task.indexOf('income tax')>=0){return {url:portals.income_tax||last.tab_portal,label:'Income Tax Portal'};} if(state.tab==='payments'&&tax==='gst'){return {url:portals.gst_payment||portals.gst_login||last.tab_portal,label:'GST Payment Portal'};} if(tax==='gst'){return {url:portals.gst_login||portals.gst_home||last.tab_portal,label:'GST Portal'};} return {url:last.tab_portal||(portals.gst_home||'https://www.gst.gov.in/'),label:'Government Portal'};}
            function openGovtPortal(row){var target=resolveGovtPortal(row||modalGovtRow||{}); if(!target.url){toast('Government portal link is not configured.'); return;} window.open(target.url,'_blank','noopener,noreferrer'); toast('Opening '+target.label+' in a new tab...');}
            function toggleGovtUi(){var enabled=isGovtFilingTab(); var toolbarBtn=q('[data-tax-govt-toolbar]'); var modalBtn=q('[data-tax-govt-modal]'); if(toolbarBtn){toolbarBtn.hidden=!enabled;} if(modalBtn){modalBtn.hidden=!enabled;}}
            function render(){renderOptions(); renderTabs(); renderKpis(); renderDetail(); renderTable(); renderCharts(); toggleGovtUi(); var t=q('[data-tax-active-title]'),s=q('[data-tax-active-subtitle]'); if(t)t.textContent=(last.active_config&&last.active_config.title)||''; if(s)s.textContent=(last.active_config&&last.active_config.subtitle)||''; var strip=q('[data-tax-strip]'); if(strip)strip.textContent='Showing '+(last.rows?last.rows.length:0)+' of '+(last.total||0)+' DB records • generated '+(last.generated_at||''); var cd=q('[data-tax-custom-dates]'); if(cd)cd.classList.toggle('is-visible',state.period==='custom'); icons(); }
            function renderOptions(){fillSelect('[data-tax-filter="company_id"]',last.companies||[],function(x){return x.id},function(x){return x.company_name||x.company_code},state.company_id); fillSelect('[data-tax-filter="branch_id"]',[{id:'0',branch_name:'All Branches'}].concat(last.branches||[]),function(x){return x.id},function(x){return x.branch_name},state.branch_id); fillSimple('[data-tax-filter="tax_type"]','All Tax Types',last.tax_types||[],state.tax_type); fillSimple('[data-tax-filter="status"]','All Status',last.statuses||[],state.status); setVal('[data-tax-filter="period"]',state.period); setVal('[data-tax-filter="from_date"]',state.from_date); setVal('[data-tax-filter="to_date"]',state.to_date); var search=q('[data-tax-search]'); if(search&&search.value!==state.search)search.value=state.search; }
            function setVal(sel,val){var el=q(sel); if(el)el.value=val;}
            function fillSelect(sel,arr,val,label,current){var el=q(sel); if(!el)return; var old=el.value||current; el.innerHTML=arr.map(function(x){return '<option value="'+esc(val(x))+'">'+esc(label(x))+'</option>';}).join(''); el.value=old||current||'';}
            function fillSimple(sel,all,arr,current){var el=q(sel); if(!el)return; var old=el.value||current; el.innerHTML='<option value="all">'+esc(all)+'</option>'+arr.map(function(v){return '<option value="'+esc(v)+'">'+esc(v)+'</option>';}).join(''); el.value=old||current||'all';}
            function renderTabs(){var box=q('[data-tax-tabs]'); if(!box)return; box.innerHTML=(last.tabs||[]).map(function(t){return '<button type="button" class="tx-tab '+(t.key===state.tab?'is-active':'')+'" data-tax-tab="'+esc(t.key)+'">'+esc(t.title)+'</button>';}).join('');}
            function renderKpis(){var box=q('[data-tax-kpis]'); if(!box)return; var rows=(last.kpis||[]); if(window.FinCoreKpi){FinCoreKpi.renderRow(box,rows,{cardClass:'tx-kpi fc-kpi-card',isActive:function(k){return state.detail_key===k.key;},detail:(last.detail&&state.detail_key)?last.detail:null,attrs:function(k){return 'data-tax-kpi="'+esc(k.key)+'"';},valueHtml:function(k){return esc(fmt(k.value,k.format));},emptyHtml:'<div class="fc-kpi-empty">No KPI data found.</div>',afterRender:icons});return;} box.innerHTML=rows.map(function(k){return '<button class="tx-kpi fc-kpi-card" type="button" data-tax-kpi="'+esc(k.key)+'"><span class="tx-kpi-icon fc-kpi-icon '+esc(k.color||'blue')+'"><i data-lucide="'+esc(k.icon||'circle')+'"></i></span><span class="fc-kpi-copy"><small>'+esc(k.label)+'</small><strong>'+fmt(k.value,k.format)+'</strong><span class="note">'+esc(k.note||'View details')+'</span></span></button>';}).join('');}
            function renderDetail(){var box=q('[data-tax-detail]'); if(!box)return; var detail=last.detail||{}; if(!state.detail_key||!detail.visible){box.classList.remove('is-visible'); box.innerHTML=''; return;} var cols=detail.columns||{}; var keys=Object.keys(cols); var rows=detail.rows||[]; box.classList.add('is-visible'); box.innerHTML='<div class="tx-detail-top"><div class="tx-detail-title">'+esc(detail.title||'KPI detail')+'</div><button class="tx-btn" type="button" data-tax-action="clear-detail">Close</button></div>'+(rows.length?tableHtml(keys,cols,rows,false):'<div class="tx-empty">No detail rows for this KPI.</div>');}
            function renderTable(){var box=q('[data-tax-table]'); if(!box)return; var cfg=last.active_config||{columns:{}}; var keys=Object.keys(cfg.columns||{}); box.innerHTML=tableHtml(keys,cfg.columns||{},last.rows||[],true)+'<div class="tx-pager"><span>Page '+(last.page||1)+' of '+(last.total_pages||1)+' • '+(last.total||0)+' records</span><span><button class="tx-btn" type="button" data-tax-page="prev">Prev</button> <button class="tx-btn" type="button" data-tax-page="next">Next</button></span></div>';}
            function tableHtml(keys,cols,rows,actions){if(!rows.length)return '<div class="tx-empty">No DB records found for the selected filters.</div>'; var h='<div class="tx-table-wrap"><table class="tx-table"><thead><tr>'; keys.forEach(function(k){h+='<th>'+esc(cols[k])+'</th>';}); if(actions)h+='<th>Actions</th>'; h+='</tr></thead><tbody>'; rows.forEach(function(r){h+='<tr>'; keys.forEach(function(k){var v=r[k]; h+='<td>'+cell(k,v)+'</td>';}); if(actions){h+='<td><div class="tx-table-actions">'; if(isGovtFilingTab()&&rowNeedsGovtFiling(r)){h+='<button class="tx-icon-btn" type="button" data-tax-file-govt="'+esc(r.id)+'" title="File on Govt Portal"><i data-lucide="external-link"></i></button>';} h+='<button class="tx-icon-btn" type="button" data-tax-edit="'+esc(r.id)+'"><i data-lucide="pencil"></i></button><button class="tx-icon-btn" type="button" data-tax-duplicate="'+esc(r.id)+'"><i data-lucide="copy"></i></button><button class="tx-icon-btn" type="button" data-tax-delete="'+esc(r.id)+'"><i data-lucide="trash-2"></i></button></div></td>';} h+='</tr>';}); return h+'</tbody></table></div>';}
            function cell(k,v){var lower=String(k||'').toLowerCase(); if(/(_no|_id|_code|gstin|pan|challan|invoice|party|section|period|status|type|name|date)$/.test(lower)||/^(status|tax_type|section|gstin|party_name|invoice_no|challan_no)$/.test(lower)){if(/status|priority|rate|type/.test(lower)&&!/_no$|_id$|_code$|gstin|section/.test(lower))return '<span class="tx-pill '+esc(String(v).replace(/\s+/g,'.'))+'">'+esc(v)+'</span>'; return esc(v==null||v===''?'-':v);} if(/amount|value|payable|paid|credit|debit|taxable|itc|gst|tds|tcs/.test(lower))return money(v); if(/status|priority|rate|type/.test(lower))return '<span class="tx-pill '+esc(String(v).replace(/\s+/g,'.'))+'">'+esc(v)+'</span>'; return esc(v==null||v===''?'-':v);}
            function renderCharts(){var charts=last.charts||{}; Object.keys(charts).forEach(function(key){var el=q('[data-tax-chart="'+key+'"]'); if(!el)return; el.innerHTML=barHtml(charts[key]||[]);});}
            function barHtml(items){if(!items.length)return '<div class="tx-empty">No chart data</div>'; var max=1; items.forEach(function(i){max=Math.max(max,Number(i.value||0));}); return '<div class="tx-bars">'+items.map(function(i){var val=Number(i.value||0); var pct=Math.max(4,Math.round((val/max)*100)); return '<div class="tx-bar-row"><span>'+esc(i.label)+'</span><span class="tx-bar-track"><span class="tx-bar-fill" style="width:'+pct+'%"></span></span><strong>'+moneyOrNumber(val)+'</strong></div>';}).join('')+'</div>';}
            function moneyOrNumber(v){return v>999?money(v):Number(v||0).toLocaleString('en-IN');}
            function renderError(msg){var box=q('[data-tax-table]'); if(box)box.innerHTML='<div class="tx-empty">'+esc(msg)+'</div>'; toast(msg);}
            function openForm(row){var modal=q('[data-tax-modal]'), form=q('[data-tax-form]'), imp=q('[data-tax-import-box]'), grid=q('[data-tax-form-grid]'); if(!modal||!form||!grid)return; form.hidden=false; if(imp)imp.hidden=true; row=row||{}; modalGovtRow=row; q('[data-tax-modal-title]').textContent=row.id?'Edit Record':'Add Record'; var notice=''; if(isGovtFilingTab()){notice='<div class="tx-govt-notice"><strong>File on the official government portal</strong>Statutory tax filing and payment must be completed on the government website. Use this screen only to track filing status after completion.</div>';} grid.innerHTML=notice+(last.active_config.fields||[]).map(function(f){var val=row[f.key]||''; var input=''; if(f.type==='select'){input='<select class="tx-select" name="'+esc(f.key)+'">'+(f.options||[]).map(function(o){return '<option value="'+esc(o)+'" '+(String(o)===String(val)?'selected':'')+'>'+esc(o)+'</option>';}).join('')+'</select>';} else {input='<input class="tx-input" type="'+esc(f.type||'text')+'" name="'+esc(f.key)+'" value="'+esc(val)+'" placeholder="'+esc(f.placeholder||'')+'">';} return '<div class="tx-field"><label>'+esc(f.name)+'</label>'+input+'</div>';}).join('')+'<input type="hidden" name="id" value="'+esc(row.id||0)+'">'; toggleGovtUi(); modal.hidden=false; icons();}
            function openImport(){var modal=q('[data-tax-modal]'), form=q('[data-tax-form]'), imp=q('[data-tax-import-box]'); if(!modal)return; q('[data-tax-modal-title]').textContent='Import Records'; if(form)form.hidden=true; if(imp)imp.hidden=false; modal.hidden=false;}
            function closeModal(){var modal=q('[data-tax-modal]'); if(modal)modal.hidden=true;}
            function formPayload(form){var out={company_id:state.company_id,branch_id:state.branch_id}; Array.prototype.slice.call(new FormData(form).entries()).forEach(function(pair){out[pair[0]]=pair[1];}); return out;}
            function post(url,payload){return fetch(url,{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-Requested-With':'XMLHttpRequest'},body:JSON.stringify(payload||{})}).then(function(r){return r.json();}).then(function(res){if(!res.success)throw new Error(res.message||'Request failed'); return res;});}
            function csvRows(text){var lines=String(text||'').trim().split(/\r?\n/).filter(Boolean); if(lines.length<2)return []; var heads=lines.shift().split(',').map(function(h){return h.trim();}); var map={}; (last.active_config.fields||[]).forEach(function(f){map[f.name]=f.key; map[f.key]=f.key;}); return lines.map(function(line){var vals=line.split(','); var row={}; heads.forEach(function(h,i){row[map[h]||h]=vals[i]||'';}); return row;});}
            root.addEventListener('change',function(e){var f=e.target.getAttribute('data-tax-filter'); if(!f)return; state[f]=e.target.value; if(f==='company_id'){state.branch_id='0';} state.page=1; load();});
            root.addEventListener('input',function(e){if(e.target.matches('[data-tax-search]')){clearTimeout(root._taxSearch); root._taxSearch=setTimeout(function(){state.search=e.target.value; state.page=1; load();},250);}});
            root.addEventListener('click',function(e){var b=e.target.closest('button'); if(!b)return; var tab=b.getAttribute('data-tax-tab'); if(tab){state.tab=tab; state.page=1; state.detail_key=''; load(); return;} var kpi=b.getAttribute('data-tax-kpi'); if(kpi){state.detail_key=state.detail_key===kpi?'':kpi; load(); return;} var page=b.getAttribute('data-tax-page'); if(page){if(page==='prev')state.page=Math.max(1,state.page-1); if(page==='next')state.page=Math.min(last.total_pages||1,state.page+1); load(); return;} var act=b.getAttribute('data-tax-action'); if(act==='refresh'){load();return;} if(act==='file-govt'||act==='file-govt-modal'){openGovtPortal(modalGovtRow);return;} if(act==='create'){openForm();return;} if(act==='import'){openImport();return;} if(act==='export'){exportCsv();return;} if(act==='close-modal'){closeModal();return;} if(act==='clear-detail'){state.detail_key=''; load();return;} if(act==='save-import'){var rows=csvRows(q('[data-tax-csv]').value); post(IMP+'/'+encodeURIComponent(state.tab),{company_id:state.company_id,branch_id:state.branch_id,rows:rows}).then(function(){toast('Imported '+rows.length+' rows'); closeModal(); load();}).catch(function(err){toast(err.message);}); return;} var fileGovt=b.getAttribute('data-tax-file-govt'); if(fileGovt){var fileRow=(last.rows||[]).filter(function(r){return String(r.id)===String(fileGovt);})[0]; openGovtPortal(fileRow); return;} var id=b.getAttribute('data-tax-edit'); if(id){var row=(last.rows||[]).filter(function(r){return String(r.id)===String(id);})[0]; openForm(row);return;} id=b.getAttribute('data-tax-delete'); if(id&&confirm('Delete this tax record?')){post(DEL+'/'+encodeURIComponent(state.tab)+'/'+encodeURIComponent(id),{company_id:state.company_id}).then(function(){toast('Deleted');load();}).catch(function(err){toast(err.message);});return;} id=b.getAttribute('data-tax-duplicate'); if(id){post(DUP+'/'+encodeURIComponent(state.tab)+'/'+encodeURIComponent(id),{company_id:state.company_id}).then(function(){toast('Duplicated');load();}).catch(function(err){toast(err.message);});return;}});
            var form=q('[data-tax-form]'); if(form){form.addEventListener('submit',function(e){e.preventDefault(); post(SAVE+'/'+encodeURIComponent(state.tab),formPayload(form)).then(function(){toast('Saved into DB'); closeModal(); load();}).catch(function(err){toast(err.message);});});}
            function exportCsv(){var cfg=last.active_config||{columns:{}}; var keys=Object.keys(cfg.columns||{}); var lines=[keys.map(function(k){return cfg.columns[k];}).join(',')].concat((last.rows||[]).map(function(r){return keys.map(function(k){return '"'+String(r[k] == null ? '' : r[k]).replace(/"/g,'""')+'"';}).join(',');})); var blob=new Blob([lines.join('\n')],{type:'text/csv'}); var a=document.createElement('a'); a.href=URL.createObjectURL(blob); a.download='tax-management-'+state.tab+'.csv'; a.click(); URL.revokeObjectURL(a.href);}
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

