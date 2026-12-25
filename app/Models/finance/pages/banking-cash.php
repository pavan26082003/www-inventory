<section class="finance-page fincore-bc-page" data-bc-page>
    <style>
        .fincore-bc-page{--bc-bg:var(--finance-bg,#f6f8fb);--bc-card:var(--finance-surface,#fff);--bc-soft:var(--finance-surface-2,#f8fafc);--bc-text:var(--finance-text,#162033);--bc-muted:var(--finance-muted,#6b7280);--bc-line:var(--finance-line,#e5eaf2);--bc-blue:var(--finance-blue,#2563eb);--bc-blue-soft:var(--finance-blue-soft,#eff6ff);--bc-green:var(--finance-green,#059669);--bc-orange:var(--finance-orange,#d97706);--bc-red:var(--finance-red,#dc2626);--bc-shadow:0 18px 45px rgba(15,23,42,.08);width:100%;min-width:0;color:var(--bc-text)}
        .fincore-bc-page *{box-sizing:border-box}.fincore-bc-page button,.fincore-bc-page input,.fincore-bc-page select,.fincore-bc-page textarea{font:inherit}.fincore-bc-page button{cursor:pointer}
        .bc-card{background:var(--bc-card);border:1px solid var(--bc-line);border-radius:22px;box-shadow:0 10px 28px rgba(15,23,42,.055)}
        .bc-toolbar{display:flex;justify-content:flex-end;gap:8px;margin-bottom:12px;flex-wrap:wrap}.bc-btn,.bc-primary-btn,.bc-icon-btn{border:1px solid var(--bc-line);background:#fff;color:var(--bc-text);border-radius:11px;min-height:36px;padding:8px 11px;font-size:11px;font-weight:650;display:inline-flex;align-items:center;justify-content:center;gap:7px;white-space:nowrap;transition:.18s ease}.bc-btn:hover,.bc-icon-btn:hover{background:var(--bc-blue-soft);color:var(--bc-blue);border-color:#bfdbfe}.bc-primary-btn{background:var(--bc-blue);border-color:var(--bc-blue);color:#fff;box-shadow:0 10px 22px rgba(37,99,235,.2)}.bc-icon-btn{width:34px;height:34px;padding:0}.bc-btn svg,.bc-primary-btn svg,.bc-icon-btn svg{width:15px;height:15px}
        .bc-filters{display:grid;grid-template-columns:minmax(220px,1.25fr) repeat(4,minmax(120px,.72fr));gap:8px;align-items:center;margin-bottom:8px;padding:10px;background:linear-gradient(180deg,#fff 0%,#f8fbff 100%)}.bc-custom-dates{display:none;grid-template-columns:repeat(2,minmax(110px,1fr));gap:8px;margin-bottom:12px}.bc-custom-dates.is-visible{display:grid}.bc-search,.bc-select,.bc-input,.bc-textarea{width:100%;min-height:36px;border:1px solid var(--bc-line);border-radius:11px;background:#fff;color:var(--bc-text);outline:none;padding:8px 10px;font-size:11px;font-weight:600}.bc-search-wrap{position:relative}.bc-search-wrap i{position:absolute;left:10px;top:50%;width:15px;height:15px;transform:translateY(-50%);color:var(--bc-muted)}.bc-search-wrap .bc-search{padding-left:32px}
        .bc-status-strip{height:8px;border-radius:999px;background:#eef2f7;margin-bottom:12px;overflow:hidden}.bc-status-strip span{display:block;height:100%;width:20%;background:linear-gradient(90deg,#60a5fa,#2563eb);transition:.25s ease}
        .bc-kpi-row{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:8px;margin-bottom:12px}.bc-kpi{min-height:78px;border:1px solid var(--bc-line);background:linear-gradient(180deg,#fff 0%,#f8fbff 100%);border-radius:14px;padding:9px;display:grid;grid-template-columns:30px minmax(0,1fr);gap:8px;align-items:center;text-align:left;box-shadow:0 6px 16px rgba(15,23,42,.05)}.bc-kpi:hover{border-color:#bfdbfe;transform:translateY(-1px)}.bc-kpi-icon{width:30px;height:30px;border-radius:10px;display:inline-flex;align-items:center;justify-content:center}.bc-kpi-icon svg{width:15px;height:15px}.bc-kpi-icon.blue{background:var(--bc-blue-soft);color:var(--bc-blue)}.bc-kpi-icon.green{background:rgba(5,150,105,.1);color:var(--bc-green)}.bc-kpi-icon.orange{background:rgba(217,119,6,.1);color:var(--bc-orange)}.bc-kpi-icon.red{background:rgba(220,38,38,.1);color:var(--bc-red)}.bc-kpi-title{display:block;font-size:10px;font-weight:700;color:var(--bc-muted)}.bc-kpi-value{display:block;margin-top:4px;font-size:17px;line-height:1;font-weight:750;color:var(--bc-text);letter-spacing:-.03em}.bc-kpi-note{display:block;margin-top:4px;font-size:10px;font-weight:600;color:var(--bc-muted)}
        .bc-main-card{padding:10px;margin-bottom:12px}.bc-section-head{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:8px}.bc-section-head strong{display:block;font-size:13px;font-weight:720;letter-spacing:-.02em}.bc-section-head span{display:block;margin-top:2px;font-size:10px;font-weight:600;color:var(--bc-muted)}.bc-tabs{display:flex;flex-wrap:wrap;gap:7px;margin:8px 0 10px}.bc-tab{border:1px solid var(--bc-line);background:#fff;color:#183153;border-radius:999px;padding:8px 11px;font-size:11px;font-weight:650}.bc-tab.is-active{background:var(--bc-blue-soft);border-color:#bfdbfe;color:var(--bc-blue)}
        .bc-table-wrap{width:100%;overflow:auto;border:1px solid var(--bc-line);border-radius:14px}.bc-table{width:100%;border-collapse:collapse;min-width:850px;background:#fff}.bc-table th,.bc-table td{padding:10px 9px;border-bottom:1px solid var(--bc-line);font-size:11px;text-align:left;vertical-align:middle;white-space:nowrap}.bc-table th{background:#f8fafc;color:#334155;font-weight:720}.bc-table td{font-weight:600;color:#243047}.bc-table tr:last-child td{border-bottom:0}.bc-table-actions{display:flex;gap:6px}.bc-empty{padding:30px;text-align:center;color:var(--bc-muted);font-size:12px;font-weight:650}.bc-pager{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:9px 2px 0;color:var(--bc-muted);font-size:10px;font-weight:650}.bc-pill{display:inline-flex;align-items:center;border-radius:999px;padding:4px 8px;font-size:10px;font-weight:750;background:#f1f5f9;color:#334155}.bc-pill.Posted,.bc-pill.Cleared,.bc-pill.Reconciled,.bc-pill.Approved{background:rgba(5,150,105,.1);color:var(--bc-green)}.bc-pill.Pending,.bc-pill.Mismatch{background:rgba(217,119,6,.1);color:var(--bc-orange)}.bc-pill.Draft{background:#f1f5f9;color:#64748b}
        .bc-bank-payment-queue{padding:14px 14px 12px;margin-bottom:14px;background:linear-gradient(180deg,#ffffff 0%,#fbf8ff 100%);border-color:rgba(126,87,194,.18)}.bc-bank-queue-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px}.bc-bank-title-wrap{display:flex;align-items:center;gap:10px;min-width:0}.bc-bank-title-icon{width:38px;height:38px;border-radius:13px;display:inline-flex;align-items:center;justify-content:center;background:rgba(126,87,194,.11);color:var(--erp-accent,#7c3aed);flex:0 0 auto}.bc-bank-title-icon svg{width:18px;height:18px}.bc-bank-queue-head strong{display:block;font-size:14px;font-weight:750;letter-spacing:-.02em;color:var(--bc-text)}.bc-bank-queue-head span{display:block;margin-top:3px;font-size:11px;line-height:1.35;font-weight:600;color:var(--bc-muted)}.bc-bank-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap;justify-content:flex-end}.bc-bank-table-wrap{border:1px solid rgba(126,87,194,.16);border-radius:16px;background:#fff;overflow:hidden}.bc-bank-list{display:grid;gap:10px;padding:10px}.bc-bank-row{border:1px solid var(--bc-line);border-radius:16px;background:linear-gradient(180deg,#fff 0%,#fcfbff 100%);padding:12px;display:grid;grid-template-columns:28px minmax(170px,1.05fr) minmax(150px,1fr) minmax(105px,.65fr) minmax(150px,.95fr) minmax(92px,.55fr) minmax(150px,.85fr);gap:12px;align-items:center;box-shadow:0 8px 22px rgba(15,23,42,.045)}.bc-bank-check-cell{display:flex;align-items:center;justify-content:center}.bc-bank-check-cell input{width:16px;height:16px;cursor:pointer}.bc-bank-bulk-bar{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:0 0 10px;padding:8px 10px;border:1px dashed rgba(126,87,194,.28);border-radius:12px;background:rgba(126,87,194,.05)}.bc-bank-bulk-count{font-size:11px;font-weight:750;color:var(--bc-text);margin-right:4px}.bc-bank-row:hover{border-color:rgba(126,87,194,.34);box-shadow:0 12px 30px rgba(15,23,42,.07)}.bc-bank-cell{min-width:0}.bc-bank-label{display:block;margin-bottom:4px;font-size:9px;line-height:1;letter-spacing:.08em;text-transform:uppercase;font-weight:800;color:var(--bc-muted)}.bc-bank-main{display:block;font-size:12px;font-weight:760;color:var(--bc-text);line-height:1.2;overflow:hidden;text-overflow:ellipsis}.bc-bank-sub{display:block;margin-top:4px;font-size:10px;font-weight:650;color:var(--bc-muted);line-height:1.25;overflow:hidden;text-overflow:ellipsis}.bc-bank-amount{font-size:14px;font-weight:820;letter-spacing:-.02em}.bc-bank-status{display:inline-flex;align-items:center;border-radius:999px;padding:5px 9px;font-size:10px;font-weight:800;white-space:nowrap}.bc-bank-status-ready{background:rgba(124,58,237,.11);color:#6d28d9}.bc-bank-status-sent_to_bank{background:rgba(37,99,235,.10);color:#1d4ed8}.bc-bank-status-paid{background:rgba(5,150,105,.11);color:var(--bc-green)}.bc-bank-status-failed{background:rgba(220,38,38,.10);color:var(--bc-red)}.bc-bank-status-cancelled{background:#f1f5f9;color:#64748b}.bc-bank-actions-cell{display:flex;gap:7px;flex-wrap:wrap;justify-content:flex-end}.bc-bank-action-btn{border:1px solid rgba(126,87,194,.22);border-radius:10px;background:#fff;color:var(--bc-text);min-height:32px;padding:7px 10px;font-size:10px;font-weight:760;display:inline-flex;align-items:center;justify-content:center;gap:5px;white-space:nowrap}.bc-bank-action-btn:hover{background:rgba(126,87,194,.08);color:var(--erp-accent,#7c3aed)}.bc-bank-action-btn.primary{background:var(--erp-accent,#7c3aed);border-color:var(--erp-accent,#7c3aed);color:#fff}.bc-bank-action-btn.danger:hover{background:rgba(220,38,38,.08);border-color:rgba(220,38,38,.25);color:var(--bc-red)}.bc-bank-empty{padding:26px 18px;text-align:center;color:var(--bc-muted);font-size:12px;font-weight:650;background:#fff}.bc-bank-empty strong{display:block;margin-bottom:4px;color:var(--bc-text);font-size:13px}.bc-bank-empty span{display:block;font-size:11px;color:var(--bc-muted)}
        @media(max-width:1280px){.bc-bank-row{grid-template-columns:repeat(3,minmax(0,1fr))}.bc-bank-actions-cell{justify-content:flex-start}}@media(max-width:760px){.bc-bank-queue-head{align-items:flex-start;flex-direction:column}.bc-bank-actions{width:100%;justify-content:flex-start}.bc-bank-row{grid-template-columns:1fr}.bc-bank-actions-cell{justify-content:flex-start}.bc-bank-actions .bc-select{width:100%!important;min-width:0!important}}

        .bc-detail{display:none;margin-bottom:12px;padding:10px}.bc-detail.is-visible{display:block}.bc-detail-top{display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:8px}.bc-detail-title{font-size:13px;font-weight:750}.bc-charts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.bc-chart{padding:12px}.bc-chart-title{font-size:12px;font-weight:750;margin-bottom:10px}.bc-bars{display:grid;gap:8px}.bc-bar-row{display:grid;grid-template-columns:145px minmax(0,1fr) 92px;gap:8px;align-items:center;font-size:10px;font-weight:650;color:#334155}.bc-bar-track{height:9px;background:#eef2f7;border-radius:999px;overflow:hidden}.bc-bar-fill{height:100%;background:linear-gradient(90deg,#93c5fd,#2563eb);border-radius:999px}.bc-balance-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.bc-balance-item{border:1px solid var(--bc-line);border-radius:12px;background:#f8fafc;padding:10px}.bc-balance-item span{display:block;font-size:10px;font-weight:700;color:var(--bc-muted)}.bc-balance-item strong{display:block;margin-top:6px;font-size:13px;font-weight:800;color:var(--bc-text)}
        .bc-modal-backdrop{position:fixed;inset:0;background:rgba(15,23,42,.45);z-index:1000;display:flex;align-items:center;justify-content:center;padding:20px}.bc-modal-backdrop[hidden]{display:none}.bc-modal{width:min(860px,100%);max-height:88vh;overflow:auto;background:#fff;border-radius:24px;box-shadow:0 24px 70px rgba(15,23,42,.24);border:1px solid rgba(255,255,255,.6)}.bc-modal-head{display:flex;justify-content:space-between;gap:12px;padding:16px 18px;border-bottom:1px solid var(--bc-line)}.bc-modal-head strong{font-size:15px;font-weight:750}.bc-modal-head span{display:block;margin-top:2px;font-size:11px;font-weight:600;color:var(--bc-muted)}.bc-modal-body{padding:16px 18px}.bc-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.bc-field label{display:block;margin-bottom:5px;font-size:10px;font-weight:750;color:#334155}.bc-form-actions{display:flex;justify-content:flex-end;gap:8px;margin-top:14px}.bc-toast{position:fixed;right:22px;bottom:22px;background:#0f172a;color:#fff;border-radius:13px;padding:10px 12px;font-size:12px;font-weight:650;box-shadow:0 14px 36px rgba(15,23,42,.24);opacity:0;transform:translateY(10px);pointer-events:none;transition:.2s;z-index:1100}.bc-toast.show{opacity:1;transform:translateY(0)}
        @media(max-width:1100px){.bc-kpi-row{grid-template-columns:repeat(3,minmax(0,1fr))}.bc-filters{grid-template-columns:1fr 1fr}.bc-charts{grid-template-columns:1fr}}@media(max-width:680px){.bc-kpi-row,.bc-filters,.bc-form-grid,.bc-balance-grid{grid-template-columns:1fr}.bc-toolbar{justify-content:flex-start}.bc-bar-row{grid-template-columns:1fr}.bc-modal-backdrop{align-items:flex-start}}
    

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



/* FINAL FILTER BAR STANDARD: search + period + status */
.bc-filters { display: flex !important; align-items: center !important; gap: 8px !important; flex-wrap: nowrap !important; padding: 10px !important; margin: 0 0 14px !important; background: var(--erp-surface) !important; border: 1px solid var(--erp-line) !important; border-radius: var(--erp-radius-md) !important; box-shadow: var(--erp-shadow-sm) !important; }
.bc-search-wrap { flex: 1 1 360px !important; min-width: 260px !important; }
.bc-filters .bc-select { flex: 0 0 160px !important; }
.bc-filters .bc-search, .bc-filters .bc-select, .bc-filters .bc-input { min-height: 38px !important; border-radius: var(--erp-radius-sm) !important; border: 1px solid var(--erp-control-border) !important; background: var(--erp-surface) !important; color: var(--erp-text) !important; font-weight: 600 !important; }
@media (max-width: 900px) { .bc-filters { flex-wrap: wrap !important; } .bc-search-wrap, .bc-filters .bc-select { flex: 1 1 100% !important; min-width: 0 !important; } }

/* Bank Payment Queue is placed at the bottom after Banking & Cash tables. */
.bc-bank-payment-queue{margin-top:14px !important;margin-bottom:0 !important;}
</style>

    <div class="bc-toast" data-bc-toast></div>

    

    <div class="bc-head">
        <div class="bc-title">
            <h1>Banking & Cash</h1>
            <p>Cash book, bank book, transfers and reconciliation records.</p>
        </div>
        <div class="bc-toolbar">
        <button class="bc-btn" type="button" data-bc-action="import"><i data-lucide="upload"></i> Import</button>
        <button class="bc-btn" type="button" data-bc-action="export"><i data-lucide="download"></i> Export</button>
        <button class="bc-primary-btn" type="button" data-bc-action="create"><i data-lucide="plus"></i> Add Record</button>
    </div>
    </div>

    <div class="bc-kpi-row" data-bc-kpis></div>

<div class="bc-card bc-filters">
        <div class="bc-search-wrap"><i data-lucide="search"></i><input class="bc-search" type="search" placeholder="Search bank, voucher, account, reference, status..." data-bc-search></div>
        <select class="bc-select" data-bc-filter="period">
            <option value="all">All Periods</option><option value="today">Today</option><option value="week">This Week</option><option value="month">This Month</option><option value="year">This Year</option><option value="custom">Custom Date</option>
        </select>
        <select class="bc-select" data-bc-filter="status"><option value="all">All Status</option></select>
    </div>
    <div class="bc-custom-dates" data-bc-custom-dates>
        <input class="bc-input" type="date" data-bc-filter="from_date" aria-label="From date">
        <input class="bc-input" type="date" data-bc-filter="to_date" aria-label="To date">
    </div>
    <div class="bc-status-strip"><span data-bc-loading-bar></span></div>

    <div class="bc-card bc-main-card">
        <div class="bc-section-head">
            <div><strong data-bc-active-title>Cash Book</strong><span data-bc-active-subtitle>Database driven banking and cash workspace.</span></div>
            <button class="bc-btn" type="button" data-bc-action="refresh"><i data-lucide="refresh-cw"></i> Refresh</button>
        </div>
        <div class="bc-tabs" data-bc-tabs></div>
        <div data-bc-table></div>
    </div>

    <div class="bc-card bc-detail" data-bc-detail></div>


    <div class="bc-card bc-bank-payment-queue" data-bank-payment-queue>
        <div class="bc-bank-queue-head">
            <div class="bc-bank-title-wrap">
                <span class="bc-bank-title-icon"><i data-lucide="landmark"></i></span>
                <div>
                    <strong>Bank Payment Queue</strong>
                    <span>Auto-created payment instructions from Finance Requests and approved posting requests.</span>
                </div>
            </div>
            <div class="bc-bank-actions">
                <select class="bc-select" data-bank-payment-filter="status" style="width:auto;min-width:145px;">
                    <option value="all">All Status</option>
                    <option value="ready">Ready</option>
                    <option value="sent_to_bank">Sent to Bank</option>
                    <option value="paid">Paid</option>
                    <option value="failed">Failed</option>
                </select>
                <button class="bc-btn" type="button" data-bank-payment-refresh><i data-lucide="refresh-cw"></i> Refresh Queue</button>
            </div>
        </div>
        <div class="bc-bank-bulk-bar" data-bank-payment-bulk hidden>
            <span class="bc-bank-bulk-count" data-bank-payment-bulk-count>0 selected</span>
            <button class="bc-bank-action-btn" type="button" data-bank-pay-bulk="sent_to_bank">Bulk Mark Sent</button>
            <button class="bc-bank-action-btn primary" type="button" data-bank-pay-bulk="paid">Bulk Mark Paid</button>
        </div>
        <div class="bc-bank-table-wrap" data-bank-payment-table>
            <div class="bc-bank-empty">Loading bank payment queue...</div>
        </div>
    </div>


    <div class="bc-modal-backdrop" hidden data-bc-modal>
        <div class="bc-modal" role="dialog" aria-modal="true">
            <div class="bc-modal-head"><div><strong data-bc-modal-title>Add Record</strong><span data-bc-modal-subtitle>Records are saved into finance_db.</span></div><button class="bc-icon-btn" type="button" data-bc-action="close-modal"><i data-lucide="x"></i></button></div>
            <div class="bc-modal-body">
                <form data-bc-form><div class="bc-form-grid" data-bc-form-grid></div><div class="bc-form-actions"><button class="bc-btn" type="button" data-bc-action="close-modal">Cancel</button><button class="bc-primary-btn" type="submit">Save Record</button></div></form>
                <div hidden data-bc-import-box><textarea class="bc-textarea" rows="8" data-bc-csv placeholder="Paste CSV with first row as column names"></textarea><div class="bc-form-actions"><button class="bc-btn" type="button" data-bc-action="close-modal">Cancel</button><button class="bc-primary-btn" type="button" data-bc-action="save-import">Import CSV</button></div></div>
            </div>
        </div>
    </div>

    <script>
        (function(){
            var root=document.currentScript?document.currentScript.closest('[data-bc-page]'):document.querySelector('[data-bc-page]');
            if(!root||root.getAttribute('data-bc-ready')==='1'){return;} root.setAttribute('data-bc-ready','1');
            var API='<?php echo site_url('finance/banking-cash/data'); ?>';
            var SAVE='<?php echo site_url('finance/banking-cash/save'); ?>';
            var DEL='<?php echo site_url('finance/banking-cash/delete'); ?>';
            var DUP='<?php echo site_url('finance/banking-cash/duplicate'); ?>';
            var IMP='<?php echo site_url('finance/banking-cash/import'); ?>';
            var state={tab:'cash',search:'',company_id:1,branch_id:0,period:'all',status:'all',from_date:'',to_date:'',page:1,per_page:10,detail_key:'',editRow:null,modalMode:'create'};
            var data={tabs:{},active_config:{columns:[],fields:[]},companies:[],branches:[],rows:[],pagination:{page:1,total_pages:1,total:0},kpis:[],charts:{},detail:{}};
            var loading=false;
            function qs(sel){return root.querySelector(sel)} function qsa(sel){return Array.prototype.slice.call(root.querySelectorAll(sel))}
            function esc(s){return String(s==null?'':s).replace(/[&<>'"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#039;','"':'&quot;'}[c];});}
            function money(v){if(window.FinERP&&typeof FinERP.formatMoney==='function'){return FinERP.formatMoney(v);}var n=Number(v||0);return '₹'+n.toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});}
            function value(v,fmt){return fmt==='money'?money(v):(Number(v||0).toLocaleString('en-IN'));}
            function toast(msg){var el=qs('[data-bc-toast]');el.textContent=msg;el.classList.add('show');setTimeout(function(){el.classList.remove('show');},2500);}
            function iconRefresh(){if(window.lucide&&window.lucide.createIcons){window.lucide.createIcons();}}
            function setLoading(on){loading=on;var bar=qs('[data-bc-loading-bar]');if(bar){bar.style.width=on?'70%':'100%';setTimeout(function(){if(!loading){bar.style.width='20%';}},300);}}
            function params(extra){var p=new URLSearchParams();Object.keys(state).forEach(function(k){if(['editRow','modalMode'].indexOf(k)===-1){p.set(k,state[k]||'');}});if(extra){Object.keys(extra).forEach(function(k){p.set(k,extra[k]);});}return p.toString();}
            function load(){setLoading(true);fetch(API+'?'+params(),{headers:{'Accept':'application/json'}}).then(function(r){return r.text();}).then(function(text){var res;try{res=JSON.parse(text);}catch(e){throw new Error('Invalid JSON response. Check route/controller.');}if(!res.success){throw new Error(res.message||'Request failed');}data=res.data||{};syncFilters();render();}).catch(function(e){toast(e.message);qs('[data-bc-table]').innerHTML='<div class="bc-empty">'+esc(e.message)+'</div>';}).finally(function(){setLoading(false);});}
            function syncFilters(){var company=qs('[data-bc-filter="company_id"]');var branch=qs('[data-bc-filter="branch_id"]');var status=qs('[data-bc-filter="status"]');
                if(company){var ch='';(data.companies||[]).forEach(function(c){ch+='<option value="'+esc(c.id)+'">'+esc(c.company_name||c.company_code)+'</option>';});company.innerHTML=ch||'<option value="1">Company #1</option>';if(!state.company_id&&data.filters){state.company_id=data.filters.company_id||1;}company.value=state.company_id;}
                if(branch){var bh='<option value="0">All Branches</option>';(data.branches||[]).forEach(function(b){bh+='<option value="'+esc(b.id)+'">'+esc(b.branch_name||b.branch_code)+'</option>';});branch.innerHTML=bh;branch.value=state.branch_id||0;}
                if(status){var options=['all','Draft','Approved','Posted','Cleared','Pending','Reconciled','Mismatch'];var html='';options.forEach(function(s){html+='<option value="'+esc(s)+'">'+(s==='all'?'All Status':esc(s))+'</option>';});status.innerHTML=html;status.value=state.status||'all';}
                qs('[data-bc-filter="period"]').value=state.period;qs('[data-bc-filter="from_date"]').value=state.from_date||'';qs('[data-bc-filter="to_date"]').value=state.to_date||'';qs('[data-bc-custom-dates]').classList.toggle('is-visible',state.period==='custom');}
            function render(){renderTitle();renderTabs();renderKpis();renderTable();renderDetail();iconRefresh();}
            function renderTitle(){var cfg=data.active_config||{};qs('[data-bc-active-title]').textContent=cfg.title||'Banking & Cash';qs('[data-bc-active-subtitle]').textContent=cfg.subtitle||'Database driven banking and cash records.';try{document.dispatchEvent(new CustomEvent('finance:page-title',{detail:{title:'Banking & Cash'}}));}catch(e){}}
            function renderTabs(){var html='';Object.keys(data.tabs||{}).forEach(function(k){html+='<button class="bc-tab '+(state.tab===k?'is-active':'')+'" type="button" data-bc-tab="'+esc(k)+'">'+esc(data.tabs[k].title)+'</button>';});qs('[data-bc-tabs]').innerHTML=html;}
            function renderKpis(){var html='';var rows=(data.kpis||[]);if(window.FinCoreKpi&&qs('[data-bc-kpis]')){FinCoreKpi.renderRow(qs('[data-bc-kpis]'),rows,{cardClass:'bc-kpi fc-kpi-card',isActive:function(k){return state.detail_key===k.key;},detail:(data.detail&&state.detail_key)?data.detail:null,attrs:function(k){return 'data-bc-action="kpi" data-key="'+esc(k.key)+'"';},valueHtml:function(k){return esc(value(k.value,k.format));},emptyHtml:'<div class="fc-kpi-empty">No KPI data found.</div>',afterRender:iconRefresh});return;}rows.forEach(function(k){html+='<button class="bc-kpi fc-kpi-card" type="button" data-bc-action="kpi" data-key="'+esc(k.key)+'"><span class="bc-kpi-icon fc-kpi-icon '+esc(k.color||'blue')+'"><i data-lucide="'+esc(k.icon||'circle')+'"></i></span><span class="fc-kpi-copy"><small>'+esc(k.label)+'</small><strong>'+value(k.value,k.format)+'</strong><span class="note">'+esc(k.note||'Click for details')+'</span></span></button>';});qs('[data-bc-kpis]').innerHTML=html;}
            function renderTable(){var cfg=data.active_config||{columns:[]};var rows=data.rows||[];var html='<div class="bc-table-wrap"><table class="bc-table"><thead><tr>';(cfg.columns||[]).forEach(function(c){html+='<th>'+esc(c)+'</th>';});html+='<th>Action</th></tr></thead><tbody>';if(!rows.length){html+='<tr><td colspan="'+((cfg.columns||[]).length+1)+'"><div class="bc-empty">No banking and cash records found for selected filters.</div></td></tr>';}else{rows.forEach(function(r){html+='<tr>';(cfg.columns||[]).forEach(function(c){var v=r[c];if(['Receipt','Payment','Balance','Deposit','Withdrawal','Amount','Book Balance','Bank Balance','Difference'].indexOf(c)>=0){v=money(v);} if(c==='Status'){v='<span class="bc-pill '+esc(r[c])+'">'+esc(r[c])+'</span>';} else {v=esc(v);} html+='<td>'+v+'</td>';});html+='<td><span class="bc-table-actions"><button class="bc-icon-btn" type="button" data-bc-action="edit" data-id="'+esc(r.id)+'"><i data-lucide="pencil"></i></button><button class="bc-icon-btn" type="button" data-bc-action="duplicate" data-id="'+esc(r.id)+'"><i data-lucide="copy"></i></button><button class="bc-icon-btn" type="button" data-bc-action="delete" data-id="'+esc(r.id)+'"><i data-lucide="trash-2"></i></button></span></td></tr>';});}html+='</tbody></table></div>';var p=data.pagination||{page:1,total_pages:1,total:0};html+='<div class="bc-pager"><span>Showing '+rows.length+' of '+(p.total||0)+' records • Page '+(p.page||1)+' of '+(p.total_pages||1)+'</span><span><button class="bc-btn" type="button" data-bc-action="prev">Previous</button> <button class="bc-btn" type="button" data-bc-action="next">Next</button></span></div>';qs('[data-bc-table]').innerHTML=html;}
            function renderDetail(){var box=qs('[data-bc-detail]');if(box){box.classList.remove('is-visible');box.innerHTML='';}}
            function smallTable(cols,rows){var html='<div class="bc-table-wrap"><table class="bc-table"><thead><tr>';cols.forEach(function(c){html+='<th>'+esc(c)+'</th>';});html+='</tr></thead><tbody>';if(!rows.length){html+='<tr><td colspan="'+(cols.length||1)+'"><div class="bc-empty">No detail records found.</div></td></tr>';}else{rows.forEach(function(r){html+='<tr>';cols.forEach(function(c){var v=r[c];if(['Receipt','Payment','Balance','Deposit','Withdrawal','Amount','Book Balance','Bank Balance','Difference'].indexOf(c)>=0){v=money(v);}else{v=esc(v);}html+='<td>'+v+'</td>';});html+='</tr>';});}return html+'</tbody></table></div>';}
            function openModal(mode,id){state.modalMode=mode||'create';var row=null;if(id){(data.rows||[]).forEach(function(r){if(String(r.id)===String(id)){row=r;}});}state.editRow=row;qs('[data-bc-modal-title]').textContent=(row?'Edit ':'Add ')+(data.active_config.title||'Record');qs('[data-bc-modal-subtitle]').textContent='Records are saved into finance_db.';qs('[data-bc-form]').hidden=false;qs('[data-bc-import-box]').hidden=true;renderForm(row);qs('[data-bc-modal]').hidden=false;iconRefresh();}
            function renderForm(row){var cfg=data.active_config||{fields:[]};var html='';html+='<input type="hidden" name="id" value="'+esc(row?row.id:0)+'">';(cfg.fields||[]).forEach(function(f){var val=row?(row[f.key]!==undefined?row[f.key]:row[f.name]):'';html+='<div class="bc-field"><label>'+esc(f.name)+'</label>';if(f.type==='select'){html+='<select class="bc-select" name="'+esc(f.key)+'">';(f.options||[]).forEach(function(o){html+='<option value="'+esc(o)+'" '+(String(val)===String(o)?'selected':'')+'>'+esc(o)+'</option>';});html+='</select>';}else{html+='<input class="bc-input" name="'+esc(f.key)+'" type="'+esc(f.type||'text')+'" value="'+esc(val)+'" placeholder="'+esc(f.placeholder||'')+'">';}html+='</div>';});qs('[data-bc-form-grid]').innerHTML=html;}
            function closeModal(){qs('[data-bc-modal]').hidden=true;}
            function submitForm(ev){ev.preventDefault();var form=new FormData(ev.target);var payload={company_id:state.company_id,branch_id:state.branch_id};form.forEach(function(v,k){payload[k]=v;});fetch(SAVE+'/'+encodeURIComponent(state.tab),{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify(payload)}).then(json).then(function(res){if(!res.success){throw new Error(res.message||'Save failed');}toast(res.message||'Saved');closeModal();load();}).catch(function(e){toast(e.message);});}
            function json(r){return r.text().then(function(t){try{return JSON.parse(t);}catch(e){throw new Error('Invalid JSON response.');}});}
            function doDelete(id){if(!confirm('Delete this Banking & Cash record?')){return;}fetch(DEL+'/'+encodeURIComponent(state.tab)+'/'+encodeURIComponent(id),{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify({company_id:state.company_id})}).then(json).then(function(res){if(!res.success){throw new Error(res.message||'Delete failed');}toast('Deleted');load();}).catch(function(e){toast(e.message);});}
            function duplicate(id){fetch(DUP+'/'+encodeURIComponent(state.tab)+'/'+encodeURIComponent(id),{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify({company_id:state.company_id})}).then(json).then(function(res){if(!res.success){throw new Error(res.message||'Duplicate failed');}toast('Duplicated');load();}).catch(function(e){toast(e.message);});}
            function openImport(){qs('[data-bc-modal-title]').textContent='Import '+(data.active_config.title||'Records');qs('[data-bc-modal-subtitle]').textContent='Paste CSV. First row must contain column names.';qs('[data-bc-form]').hidden=true;qs('[data-bc-import-box]').hidden=false;qs('[data-bc-csv]').value='';qs('[data-bc-modal]').hidden=false;}
            function parseCsv(text){var lines=String(text||'').split(/\r?\n/).filter(function(l){return l.trim()!=='';});if(lines.length<2){return [];}var heads=lines.shift().split(',').map(function(h){return h.trim();});return lines.map(function(l){var vals=l.split(',');var row={};heads.forEach(function(h,i){row[h]=vals[i]!==undefined?vals[i].trim():'';});return row;});}
            function saveImport(){var rows=parseCsv(qs('[data-bc-csv]').value);if(!rows.length){toast('CSV import needs header row and data rows.');return;}fetch(IMP+'/'+encodeURIComponent(state.tab),{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify({company_id:state.company_id,branch_id:state.branch_id,rows:rows})}).then(json).then(function(res){if(!res.success){throw new Error(res.message||'Import failed');}toast('Imported '+((res.data&&res.data.imported)||rows.length)+' rows');closeModal();load();}).catch(function(e){toast(e.message);});}
            function exportCsv(){var cols=(data.active_config&&data.active_config.columns)||[];var rows=data.rows||[];var csv=[cols.join(',')].concat(rows.map(function(r){return cols.map(function(c){return '"'+String(r[c]==null?'':r[c]).replace(/"/g,'""')+'"';}).join(',');})).join('\n');var a=document.createElement('a');a.href=URL.createObjectURL(new Blob([csv],{type:'text/csv'}));a.download='banking-cash-'+state.tab+'.csv';a.click();URL.revokeObjectURL(a.href);}
            root.addEventListener('click',function(ev){var b=ev.target.closest('[data-bc-action],[data-bc-tab]');if(!b){return;}var tab=b.getAttribute('data-bc-tab');if(tab){state.tab=tab;state.page=1;state.detail_key='';load();return;}var a=b.getAttribute('data-bc-action');if(a==='create'){openModal('create');}if(a==='edit'){openModal('edit',b.getAttribute('data-id'));}if(a==='delete'){doDelete(b.getAttribute('data-id'));}if(a==='duplicate'){duplicate(b.getAttribute('data-id'));}if(a==='refresh'){load();}if(a==='close-modal'){closeModal();}if(a==='import'){openImport();}if(a==='save-import'){saveImport();}if(a==='export'){exportCsv();}if(a==='prev'){state.page=Math.max(1,state.page-1);load();}if(a==='next'){var tp=(data.pagination&&data.pagination.total_pages)||1;state.page=Math.min(tp,state.page+1);load();}if(a==='kpi'){var key=b.getAttribute('data-key')||'';state.detail_key=state.detail_key===key?'':key;load();}if(a==='clear-detail'){state.detail_key='';load();}});
            root.addEventListener('change',function(ev){var k=ev.target.getAttribute('data-bc-filter');if(!k){return;}state[k]=ev.target.value;state.page=1;if(k==='company_id'){state.branch_id=0;}qs('[data-bc-custom-dates]').classList.toggle('is-visible',state.period==='custom');load();});
            var timer=null;qs('[data-bc-search]').addEventListener('input',function(ev){clearTimeout(timer);timer=setTimeout(function(){state.search=ev.target.value||'';state.page=1;load();},250);});
            qs('[data-bc-form]').addEventListener('submit',submitForm);
            load();
        })();
    </script>
    <script>
        (function(){
            var root=document.querySelector('[data-bc-page]');
            if(!root||root.getAttribute('data-bank-payment-ready')==='1'){return;} root.setAttribute('data-bank-payment-ready','1');
            var LIST='<?php echo site_url('finance/bank-payments/list'); ?>';
            var STATUS='<?php echo site_url('finance/bank-payments/status'); ?>';
            var BULK='<?php echo site_url('finance/bank-payments/bulk-status'); ?>';
            var selectedIds={};
            function qs(s){return root.querySelector(s)}
            function esc(s){return String(s==null?'':s).replace(/[&<>'"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#039;','"':'&quot;'}[c];});}
            function money(v){if(window.FinERP&&typeof FinERP.formatMoney==='function'){return FinERP.formatMoney(v);}var n=Number(v||0);return '₹'+n.toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});}
            function label(s){return String(s||'').replace(/_/g,' ').replace(/\b\w/g,function(m){return m.toUpperCase();});}
            function toast(msg){var el=qs('[data-bc-toast]'); if(el){el.textContent=msg;el.classList.add('show');setTimeout(function(){el.classList.remove('show');},2500);} }
            function parse(r){return r.text().then(function(t){try{return JSON.parse(t);}catch(e){throw new Error('Invalid JSON response from Bank Payment Queue.');}});}
            function statusText(st){
                if(st==='sent_to_bank'){return 'Sent to Bank';}
                return label(st||'ready');
            }
            function sourceText(r){
                var mod=label(r.source_module||'Finance');
                var type=label(r.event_type||'');
                return type ? mod+' / '+type : mod;
            }
            function isSelectableStatus(st){return st==='ready'||st==='sent_to_bank';}
            function updateBulkBar(){
                var bar=qs('[data-bank-payment-bulk]');
                var countEl=qs('[data-bank-payment-bulk-count]');
                var ids=Object.keys(selectedIds).filter(function(k){return selectedIds[k];});
                if(bar){bar.hidden=ids.length===0;}
                if(countEl){countEl.textContent=ids.length+' selected';}
            }
            function render(rows){
                var wrap=qs('[data-bank-payment-table]');
                if(!wrap){return;}
                rows=Array.isArray(rows)?rows:[];
                selectedIds={};
                updateBulkBar();
                if(!rows.length){
                    wrap.innerHTML='<div class="bc-bank-empty"><strong>No bank payment requests yet.</strong><span>Create one from Finance → Requests after approving a payable request.</span></div>';
                    return;
                }
                var selectable=rows.filter(function(r){return isSelectableStatus(String(r.status||'ready').toLowerCase());});
                var html='<div class="bc-bank-list">';
                if(selectable.length){
                    html+='<div class="bc-bank-row bc-bank-row-head"><div class="bc-bank-check-cell"><input type="checkbox" data-bank-pay-select-all aria-label="Select all"></div><div class="bc-bank-cell" style="grid-column:span 6"><span class="bc-bank-sub">Select payable rows for bulk Mark Sent / Mark Paid</span></div></div>';
                }
                rows.forEach(function(r){
                    var st=String(r.status||'ready').toLowerCase();
                    var stClass=st.replace(/[^a-z0-9_\-]/g,'');
                    var canSelect=isSelectableStatus(st);
                    html+='<div class="bc-bank-row">';
                    html+='<div class="bc-bank-check-cell">'+(canSelect?'<input type="checkbox" data-bank-pay-select="'+esc(r.id)+'" aria-label="Select payment">':'')+'</div>';
                    html+='<div class="bc-bank-cell"><span class="bc-bank-label">Payment Request</span><span class="bc-bank-main">'+esc(r.payment_request_no||('#'+r.id))+'</span><span class="bc-bank-sub">'+esc(r.source_ref_no||'No reference')+'</span></div>';
                    html+='<div class="bc-bank-cell"><span class="bc-bank-label">Payee</span><span class="bc-bank-main">'+esc(r.payee_name||'-')+'</span><span class="bc-bank-sub">'+esc(sourceText(r))+'</span></div>';
                    html+='<div class="bc-bank-cell"><span class="bc-bank-label">Amount</span><span class="bc-bank-main bc-bank-amount">'+money(r.amount)+'</span><span class="bc-bank-sub">'+esc(r.payment_mode||'Payment mode')+'</span></div>';
                    html+='<div class="bc-bank-cell"><span class="bc-bank-label">Pay From</span><span class="bc-bank-main">'+esc(r.pay_from_account||'-')+'</span><span class="bc-bank-sub">'+esc(r.bank_reference_no||'Bank ref pending')+'</span></div>';
                    html+='<div class="bc-bank-cell"><span class="bc-bank-label">Status</span><span class="bc-bank-status bc-bank-status-'+esc(stClass)+'">'+esc(statusText(st))+'</span><span class="bc-bank-sub">Voucher: '+esc(r.voucher_no||'-')+'</span>'+(r.callback_status?'<span class="bc-bank-sub">Notify: '+esc(r.callback_status)+'</span>':'')+'</div>';
                    html+='<div class="bc-bank-cell bc-bank-actions-cell">';
                    if(st==='ready'){
                        html+='<button class="bc-bank-action-btn" type="button" data-bank-pay-status="sent_to_bank" data-id="'+esc(r.id)+'">Mark Sent</button>';
                        html+='<button class="bc-bank-action-btn primary" type="button" data-bank-pay-status="paid" data-id="'+esc(r.id)+'">Mark Paid</button>';
                    } else if(st==='sent_to_bank'){
                        html+='<button class="bc-bank-action-btn primary" type="button" data-bank-pay-status="paid" data-id="'+esc(r.id)+'">Mark Paid</button>';
                        html+='<button class="bc-bank-action-btn danger" type="button" data-bank-pay-status="failed" data-id="'+esc(r.id)+'">Failed</button>';
                    } else {
                        html+='<span class="bc-bank-sub">No action required</span>';
                    }
                    html+='</div></div>';
                });
                html+='</div>';
                wrap.innerHTML=html;
            }
            function selectedIdList(){return Object.keys(selectedIds).filter(function(k){return selectedIds[k];}).map(function(v){return parseInt(v,10);}).filter(function(v){return v>0;});}
            function loadQueue(){var status=(qs('[data-bank-payment-filter="status"]')||{}).value||'all'; var url=LIST+'?status='+encodeURIComponent(status); fetch(url,{headers:{'Accept':'application/json'}}).then(parse).then(function(res){if(!res.success){throw new Error(res.message||'Queue load failed');} render((res.data&&res.data.rows)||[]);}).catch(function(e){var wrap=qs('[data-bank-payment-table]'); if(wrap){wrap.innerHTML='<div class="bc-bank-empty">'+esc(e.message)+'</div>';} });}
            function updateOneStatus(id,st,ref){
                return fetch(STATUS+'/'+encodeURIComponent(id),{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify({status:st,bank_reference_no:ref||''})}).then(parse).then(function(res){if(!res.success){throw new Error(res.message||'Status update failed');} return res;});
            }
            function updateBulkStatus(st,ids,ref){
                return fetch(BULK,{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify({status:st,ids:ids,bank_reference_no:ref||''})}).then(parse).then(function(res){if(!res.success){throw new Error(res.message||'Bulk update failed');} return res;});
            }
            root.addEventListener('click',function(ev){
                var r=ev.target.closest('[data-bank-payment-refresh]'); if(r){ev.preventDefault();loadQueue();return;}
                var bulkBtn=ev.target.closest('[data-bank-pay-bulk]');
                if(bulkBtn){
                    ev.preventDefault();
                    var st=bulkBtn.getAttribute('data-bank-pay-bulk');
                    var ids=selectedIdList();
                    if(!ids.length){toast('Select at least one payment.');return;}
                    var ref='';
                    if(st==='paid'){ref=window.prompt('Bank reference number / UTR for all selected payments?', '')||'';}
                    updateBulkStatus(st,ids,ref).then(function(res){
                        var summary=(res.data&&res.data.summary)||{};
                        toast('Bulk update: '+String(summary.succeeded||0)+' succeeded, '+String(summary.failed||0)+' failed.');
                        loadQueue();
                    }).catch(function(e){toast(e.message);});
                    return;
                }
                var b=ev.target.closest('[data-bank-pay-status]');
                if(b){
                    ev.preventDefault();
                    var id=b.getAttribute('data-id');
                    var st=b.getAttribute('data-bank-pay-status');
                    var ref='';
                    if(st==='paid'){ref=window.prompt('Bank reference number / UTR?', '')||'';}
                    updateOneStatus(id,st,ref).then(function(res){
                        var msg=st==='paid'?'Payment marked paid and voucher posting started.':'Bank payment status updated.';
                        if(st==='paid'&&res.data&&res.data.callback){
                            if(res.data.callback.success){msg+=' Module notified.';}
                            else if(!res.data.callback.skipped){msg+=' Module notify failed.';}
                        }
                        toast(msg);
                        loadQueue();
                    }).catch(function(e){toast(e.message);});
                }
            });
            root.addEventListener('change',function(ev){
                if(ev.target&&ev.target.matches('[data-bank-payment-filter="status"]')){loadQueue();return;}
                if(ev.target&&ev.target.matches('[data-bank-pay-select-all]')){
                    var checked=!!ev.target.checked;
                    root.querySelectorAll('[data-bank-pay-select]').forEach(function(el){selectedIds[el.getAttribute('data-bank-pay-select')]=checked; el.checked=checked;});
                    updateBulkBar();
                    return;
                }
                if(ev.target&&ev.target.matches('[data-bank-pay-select]')){
                    var id=ev.target.getAttribute('data-bank-pay-select');
                    selectedIds[id]=!!ev.target.checked;
                    updateBulkBar();
                }
            });
            document.addEventListener('finance:bank-payment-refresh',loadQueue);
            loadQueue();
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

