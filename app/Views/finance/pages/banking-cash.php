<section class="finance-page fincore-bc-page" data-bc-page>
    <style>
        .fincore-bc-page{--bc-bg:var(--erp-page-bg,#f3f6fa);--bc-card:var(--erp-surface,#fff);--bc-soft:var(--erp-surface-soft,#f8fafc);--bc-text:var(--erp-text,#101828);--bc-muted:var(--erp-muted,#667085);--bc-line:var(--erp-line,#d9dee8);--bc-blue:var(--erp-info,#2563eb);--bc-blue-soft:var(--erp-info-soft,#eff6ff);--bc-green:var(--erp-success,#059669);--bc-orange:var(--erp-warning,#d97706);--bc-red:var(--erp-danger,#dc2626);--bc-shadow:var(--erp-shadow-md);width:100%;min-width:0;color:var(--bc-text)}
        .fincore-bc-page *{box-sizing:border-box}.fincore-bc-page button,.fincore-bc-page input,.fincore-bc-page select,.fincore-bc-page textarea{font:inherit}.fincore-bc-page button{cursor:pointer}
        .bc-card{background:var(--bc-card);border:1px solid var(--bc-line);border-radius:var(--erp-radius-md);box-shadow:var(--erp-shadow-sm)}
        .bc-toolbar{display:flex;justify-content:flex-end;gap:8px;margin-bottom:12px;flex-wrap:wrap}.bc-btn,.bc-primary-btn,.bc-icon-btn{border:1px solid var(--bc-line);background:var(--bc-card);color:var(--bc-text);border-radius:var(--erp-radius-sm);min-height:36px;padding:8px 11px;font-size:11px;font-weight:650;display:inline-flex;align-items:center;justify-content:center;gap:7px;white-space:nowrap;transition:.18s ease}.bc-btn:hover,.bc-icon-btn:hover{background:var(--bc-blue-soft);color:var(--bc-blue);border-color:var(--erp-primary-border)}.bc-primary-btn{background:var(--bc-blue);border-color:var(--bc-blue);color:var(--erp-white);box-shadow:var(--erp-shadow-sm)}.bc-icon-btn{width:34px;height:34px;padding:0}.bc-btn svg,.bc-primary-btn svg,.bc-icon-btn svg{width:15px;height:15px}
        /* filter layout: fincore-modules.css */.bc-custom-dates{display:none;grid-template-columns:repeat(2,minmax(110px,1fr));gap:8px;margin-bottom:12px}.bc-custom-dates.is-visible{display:grid}.bc-search,.bc-select,.bc-input,.bc-textarea{width:100%;min-height:36px;border:1px solid var(--bc-line);border-radius:var(--erp-radius-sm);background:var(--bc-card);color:var(--bc-text);outline:none;padding:8px 10px;font-size:11px;font-weight:600}.bc-search-wrap{position:relative}.bc-search-wrap i{position:absolute;left:10px;top:50%;width:15px;height:15px;transform:translateY(-50%);color:var(--bc-muted)}.bc-search-wrap .bc-search{padding-left:32px}
        .bc-status-strip{height:8px;border-radius:var(--erp-radius-xs);background:var(--bc-line);margin-bottom:12px;overflow:hidden}.bc-status-strip span{display:block;height:100%;width:20%;background:linear-gradient(90deg,var(--erp-accent),var(--bc-blue));transition:.25s ease}
        .bc-kpi-row{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin-bottom:12px}.bc-kpi{min-height:78px;border:1px solid var(--bc-line);background:linear-gradient(180deg,var(--bc-card) 0%,var(--bc-soft) 100%);border-radius:var(--erp-radius-sm);padding:9px;display:grid;grid-template-columns:30px minmax(0,1fr);gap:8px;align-items:center;text-align:left;box-shadow:0 6px 16px rgba(15,23,42,.05)}.bc-kpi:hover{border-color:var(--erp-primary-border);transform:translateY(-1px)}.bc-kpi-icon{width:30px;height:30px;border-radius:var(--erp-radius-xs);display:inline-flex;align-items:center;justify-content:center}.bc-kpi-icon svg{width:15px;height:15px}.bc-kpi-icon.blue{background:var(--bc-blue-soft);color:var(--bc-blue)}.bc-kpi-icon.green{background:var(--erp-success-soft);color:var(--bc-green)}.bc-kpi-icon.orange{background:var(--erp-warning-soft);color:var(--bc-orange)}.bc-kpi-icon.red{background:var(--erp-danger-soft);color:var(--bc-red)}.bc-kpi-title{display:block;font-size:10px;font-weight:650;color:var(--bc-muted)}.bc-kpi-value{display:block;margin-top:4px;font-size:17px;line-height:1;font-weight:650;color:var(--bc-text);letter-spacing:-.03em}.bc-kpi-note{display:block;margin-top:4px;font-size:10px;font-weight:600;color:var(--bc-muted)}
        .bc-main-card{padding:10px;margin-bottom:12px}.bc-section-head{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:8px}.bc-section-head strong{display:block;font-size:13px;font-weight:650;letter-spacing:-.02em}.bc-section-head span{display:block;margin-top:2px;font-size:10px;font-weight:600;color:var(--bc-muted)}.bc-tabs{display:flex;flex-wrap:wrap;gap:7px;margin:8px 0 10px}.bc-tab{border:1px solid var(--bc-line);background:var(--bc-card);color:var(--bc-text);border-radius:var(--erp-radius-sm);padding:8px 11px;font-size:11px;font-weight:650}.bc-tab.is-active{background:var(--bc-blue-soft);border-color:var(--erp-primary-border);color:var(--bc-blue)}
        .bc-table-wrap{width:100%;overflow:auto;border:1px solid var(--bc-line);border-radius:var(--erp-radius-sm)}.bc-table{width:100%;border-collapse:collapse;min-width:850px;background:var(--bc-card)}.bc-table th,.bc-table td{padding:10px 9px;border-bottom:1px solid var(--bc-line);font-size:11px;text-align:left;vertical-align:middle;white-space:nowrap}.bc-table th{background:var(--bc-soft);color:var(--bc-muted);font-weight:650}.bc-table td{font-weight:600;color:var(--bc-text)}.bc-table tr:last-child td{border-bottom:0}.bc-table-actions{display:flex;gap:6px}.bc-empty{padding:30px;text-align:center;color:var(--bc-muted);font-size:12px;font-weight:650}.bc-pager{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:9px 2px 0;color:var(--bc-muted);font-size:10px;font-weight:650}.bc-pill{display:inline-flex;align-items:center;border-radius:var(--erp-radius-xs);padding:4px 8px;font-size:10px;font-weight:650;background:var(--bc-soft);color:var(--bc-muted)}.bc-pill.Posted,.bc-pill.Cleared,.bc-pill.Reconciled,.bc-pill.Approved{background:var(--erp-success-soft);color:var(--bc-green)}.bc-pill.Pending,.bc-pill.Mismatch{background:var(--erp-warning-soft);color:var(--bc-orange)}.bc-pill.Draft{background:var(--bc-soft);color:var(--bc-muted)}
        .bc-bank-payment-queue{padding:14px 14px 12px;margin-bottom:14px;background:linear-gradient(180deg,var(--bc-card) 0%,var(--bc-soft) 100%);border-color:var(--erp-primary-border)}.bc-bank-queue-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px}.bc-bank-title-wrap{display:flex;align-items:center;gap:10px;min-width:0}.bc-bank-title-icon{width:38px;height:38px;border-radius:var(--erp-radius-sm);display:inline-flex;align-items:center;justify-content:center;background:var(--erp-accent-soft);color:var(--erp-accent);flex:0 0 auto}.bc-bank-title-icon svg{width:18px;height:18px}.bc-bank-queue-head strong{display:block;font-size:14px;font-weight:650;letter-spacing:-.02em;color:var(--bc-text)}.bc-bank-queue-head span{display:block;margin-top:3px;font-size:11px;line-height:1.35;font-weight:600;color:var(--bc-muted)}.bc-bank-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap;justify-content:flex-end}.bc-bank-table-wrap{border:1px solid var(--erp-primary-border);border-radius:var(--erp-radius-md);background:var(--bc-card);overflow:hidden}.bc-bank-list{display:grid;gap:10px;padding:10px}.bc-bank-row{border:1px solid var(--bc-line);border-radius:var(--erp-radius-md);background:linear-gradient(180deg,var(--bc-card) 0%,var(--bc-soft) 100%);padding:12px;display:grid;grid-template-columns:28px minmax(170px,1.05fr) minmax(150px,1fr) minmax(105px,.65fr) minmax(150px,.95fr) minmax(92px,.55fr) minmax(150px,.85fr);gap:12px;align-items:center;box-shadow:0 8px 22px rgba(15,23,42,.045)}.bc-bank-check-cell{display:flex;align-items:center;justify-content:center}.bc-bank-check-cell input{width:16px;height:16px;cursor:pointer}.bc-bank-bulk-bar{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:0 0 10px;padding:8px 10px;border:1px dashed var(--erp-primary-border);border-radius:var(--erp-radius-sm);background:var(--erp-accent-soft)}.bc-bank-bulk-count{font-size:11px;font-weight:650;color:var(--bc-text);margin-right:4px}.bc-bank-row:hover{border-color:var(--erp-primary-border);box-shadow:0 12px 30px rgba(15,23,42,.07)}.bc-bank-cell{min-width:0}.bc-bank-label{display:block;margin-bottom:4px;font-size:9px;line-height:1;letter-spacing:.08em;text-transform:uppercase;font-weight:650;color:var(--bc-muted)}.bc-bank-main{display:block;font-size:12px;font-weight:650;color:var(--bc-text);line-height:1.2;overflow:hidden;text-overflow:ellipsis}.bc-bank-sub{display:block;margin-top:4px;font-size:10px;font-weight:650;color:var(--bc-muted);line-height:1.25;overflow:hidden;text-overflow:ellipsis}.bc-bank-amount{font-size:14px;font-weight:650;letter-spacing:-.02em}.bc-bank-status{display:inline-flex;align-items:center;border-radius:var(--erp-radius-xs);padding:5px 9px;font-size:10px;font-weight:650;white-space:nowrap}.bc-bank-status-ready{background:var(--erp-info-soft);color:var(--erp-info)}.bc-bank-status-sent_to_bank{background:var(--erp-info-soft);color:var(--bc-blue)}.bc-bank-status-paid{background:var(--erp-success-soft);color:var(--bc-green)}.bc-bank-status-failed{background:var(--erp-danger-soft);color:var(--bc-red)}.bc-bank-status-cancelled{background:var(--bc-soft);color:var(--bc-muted)}.bc-bank-actions-cell{display:flex;gap:7px;flex-wrap:wrap;justify-content:flex-end}.bc-bank-action-btn{border:1px solid var(--erp-primary-border);border-radius:var(--erp-radius-xs);background:var(--bc-card);color:var(--bc-text);min-height:32px;padding:7px 10px;font-size:10px;font-weight:650;display:inline-flex;align-items:center;justify-content:center;gap:5px;white-space:nowrap}.bc-bank-action-btn:hover{background:var(--erp-accent-soft);color:var(--erp-accent)}.bc-bank-action-btn.primary{background:var(--erp-accent);border-color:var(--erp-accent);color:var(--erp-white)}.bc-bank-action-btn.danger:hover{background:var(--erp-danger-soft);border-color:var(--erp-danger);color:var(--bc-red)}.bc-bank-empty{padding:26px 18px;text-align:center;color:var(--bc-muted);font-size:12px;font-weight:650;background:var(--bc-card)}.bc-bank-empty strong{display:block;margin-bottom:4px;color:var(--bc-text);font-size:13px}.bc-bank-empty span{display:block;font-size:11px;color:var(--bc-muted)}
        @media(max-width:1280px){.bc-bank-row{grid-template-columns:repeat(3,minmax(0,1fr))}.bc-bank-actions-cell{justify-content:flex-start}}@media(max-width:760px){.bc-bank-queue-head{align-items:flex-start;flex-direction:column}.bc-bank-actions{width:100%;justify-content:flex-start}.bc-bank-row{grid-template-columns:1fr}.bc-bank-actions-cell{justify-content:flex-start}.bc-bank-actions .bc-select{width:100%!important;min-width:0!important}}
        .bc-bank-tab-panel[hidden]{display:none!important}.bc-bank-tab-panel{margin-top:0}.bc-main-card .bc-bank-payment-queue,.bc-main-card .bc-bank-payment-receipts{margin:0;box-shadow:none}.bc-main-card .bc-bank-payment-queue[hidden],.bc-main-card .bc-bank-payment-receipts[hidden]{display:none!important}
        .bc-bank-receipt-row{grid-template-columns:minmax(230px,1.2fr) minmax(220px,1.08fr) minmax(135px,.72fr) minmax(180px,1fr) minmax(155px,.85fr) minmax(170px,.82fr)!important}.bc-bank-receipt-row .bc-bank-main{white-space:normal;word-break:break-word;overflow:visible;text-overflow:clip}.bc-bank-receipt-row .bc-bank-sub{white-space:normal;word-break:break-word;overflow:visible;text-overflow:clip}.bc-bulk-badge{display:inline-flex;align-items:center;gap:5px;margin-top:5px;padding:4px 8px;border-radius:var(--erp-radius-xs);background:var(--erp-info-soft);color:var(--erp-info);font-size:10px;font-weight:650}.bc-bulk-note{margin:0 0 10px;border:1px dashed var(--erp-primary-border);border-radius:var(--erp-radius-sm);background:var(--erp-accent-soft);padding:9px 10px;font-size:11px;font-weight:650;color:var(--bc-text)}.bc-child-table{width:100%;border-collapse:collapse;margin-top:10px;border:1px solid var(--bc-line);border-radius:var(--erp-radius-sm);overflow:hidden}.bc-child-table th,.bc-child-table td{padding:9px 8px;border-bottom:1px solid var(--bc-line);font-size:11px;text-align:left;vertical-align:top}.bc-child-table th{background:var(--bc-soft);color:var(--bc-muted);font-weight:650}.bc-child-table tr:last-child td{border-bottom:0}.bc-child-table strong{font-weight:650}.bc-receipt-detail-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.bc-receipt-detail-item{border:1px solid var(--bc-line);border-radius:var(--erp-radius-sm);background:var(--bc-soft);padding:10px;min-width:0}.bc-receipt-detail-item span{display:block;margin-bottom:4px;font-size:9px;line-height:1;letter-spacing:.08em;text-transform:uppercase;font-weight:650;color:var(--bc-muted)}.bc-receipt-detail-item strong{display:block;font-size:12px;font-weight:650;color:var(--bc-text);word-break:break-word}.bc-receipt-detail-item.full{grid-column:1/-1}.bc-receipt-note{margin-top:10px;border:1px dashed var(--erp-primary-border);border-radius:var(--erp-radius-sm);background:var(--erp-accent-soft);padding:9px 10px;font-size:11px;font-weight:650;color:var(--bc-text)}



        /* v13: keep payment queue/receipt layout intact, but allow horizontal scroll and keep View/Open Batch actions reachable */
        .bc-bank-payment-queue .bc-bank-table-wrap,
        .bc-bank-payment-receipts .bc-bank-table-wrap{overflow-x:auto!important;overflow-y:visible!important;scrollbar-width:thin;scrollbar-color:var(--erp-accent) var(--bc-soft)}
        .bc-bank-payment-queue .bc-bank-table-wrap::-webkit-scrollbar,
        .bc-bank-payment-receipts .bc-bank-table-wrap::-webkit-scrollbar{height:10px}
        .bc-bank-payment-queue .bc-bank-table-wrap::-webkit-scrollbar-track,
        .bc-bank-payment-receipts .bc-bank-table-wrap::-webkit-scrollbar-track{background:var(--bc-soft);border-radius:var(--erp-radius-xs)}
        .bc-bank-payment-queue .bc-bank-table-wrap::-webkit-scrollbar-thumb,
        .bc-bank-payment-receipts .bc-bank-table-wrap::-webkit-scrollbar-thumb{background:var(--erp-accent);border-radius:var(--erp-radius-xs)}
        .bc-bank-payment-queue .bc-bank-list,
        .bc-bank-payment-receipts .bc-bank-list{min-width:1180px!important}
        .bc-bank-payment-queue .bc-bank-row,
        .bc-bank-payment-receipts .bc-bank-row{width:100%;min-width:1160px!important}
        .bc-bank-receipt-row{grid-template-columns:minmax(225px,1.15fr) minmax(230px,1.05fr) minmax(160px,.72fr) minmax(190px,.9fr) minmax(175px,.82fr) minmax(190px,.72fr)!important}
        .bc-bank-actions-cell{min-width:170px;justify-content:flex-start!important;align-items:center}.bc-bank-actions-cell .bc-bank-action-btn{min-width:110px}


        .bc-detail{display:none;margin-bottom:12px;padding:10px}.bc-detail.is-visible{display:block}.bc-detail-top{display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:8px}.bc-detail-title{font-size:13px;font-weight:650}.bc-charts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.bc-chart{padding:12px}.bc-chart-title{font-size:12px;font-weight:650;margin-bottom:10px}.bc-bars{display:grid;gap:8px}.bc-bar-row{display:grid;grid-template-columns:145px minmax(0,1fr) 92px;gap:8px;align-items:center;font-size:10px;font-weight:650;color:var(--bc-muted)}.bc-bar-track{height:9px;background:var(--bc-line);border-radius:var(--erp-radius-xs);overflow:hidden}.bc-bar-fill{height:100%;background:linear-gradient(90deg,var(--erp-accent-soft),var(--bc-blue));border-radius:var(--erp-radius-xs)}.bc-balance-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.bc-balance-item{border:1px solid var(--bc-line);border-radius:var(--erp-radius-sm);background:var(--bc-soft);padding:10px}.bc-balance-item span{display:block;font-size:10px;font-weight:650;color:var(--bc-muted)}.bc-balance-item strong{display:block;margin-top:6px;font-size:13px;font-weight:650;color:var(--bc-text)}
        .bc-modal-backdrop{position:fixed;inset:0;background:var(--erp-overlay);z-index:1000;display:flex;align-items:center;justify-content:center;padding:20px}.bc-modal-backdrop[hidden]{display:none}.bc-modal{width:min(860px,100%);max-height:88vh;overflow:auto;background:var(--bc-card);border-radius:var(--erp-radius-md);box-shadow:var(--erp-shadow-lg);border:1px solid var(--bc-line)}.bc-modal-head{display:flex;justify-content:space-between;gap:12px;padding:16px 18px;border-bottom:1px solid var(--bc-line)}.bc-modal-head strong{font-size:15px;font-weight:650}.bc-modal-head span{display:block;margin-top:2px;font-size:11px;font-weight:600;color:var(--bc-muted)}.bc-modal-body{padding:16px 18px}.bc-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.bc-field label{display:block;margin-bottom:5px;font-size:10px;font-weight:650;color:var(--bc-muted)}.bc-form-actions{display:flex;justify-content:flex-end;gap:8px;margin-top:14px}.bc-toast{position:fixed;right:22px;bottom:22px;background:var(--erp-text);color:var(--erp-white);border-radius:var(--erp-radius-sm);padding:10px 12px;font-size:12px;font-weight:650;box-shadow:var(--erp-shadow-lg);opacity:0;transform:translateY(10px);pointer-events:none;transition:.2s;z-index:1100}.bc-toast.show{opacity:1;transform:translateY(0)}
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
    border-radius: var(--erp-radius-xs) !important;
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
    border-radius: var(--erp-radius-xs) !important;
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
    
}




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
        <div class="bc-bank-tab-panel" data-bc-bank-tab-panel hidden></div>
    </div>

    <div class="bc-card bc-detail" data-bc-detail></div>


    <div class="bc-card bc-bank-payment-queue" data-bank-payment-queue hidden>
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
            <button class="bc-bank-action-btn" type="button" data-bank-pay-bulk="sent_to_bank" data-bc-requires="banking-cash.edit">Bulk Mark Sent</button>
            <button class="bc-bank-action-btn primary" type="button" data-bank-pay-bulk="paid" data-bc-requires="banking-cash.edit">Bulk Mark Paid</button>
        </div>
        <div class="bc-bank-table-wrap" data-bank-payment-table>
            <div class="bc-bank-empty">Loading bank payment queue...</div>
        </div>
    </div>




    <div class="bc-card bc-bank-payment-receipts" data-bank-payment-receipts hidden>
        <div class="bc-bank-queue-head">
            <div class="bc-bank-title-wrap">
                <span class="bc-bank-title-icon"><i data-lucide="receipt-text"></i></span>
                <div>
                    <strong>Payment Receipts / Bank Confirmations</strong>
                    <span>Receipts generated after bank success callback or manual paid confirmation.</span>
                </div>
            </div>
            <div class="bc-bank-actions">
                <input class="bc-input" type="search" data-bank-receipt-search placeholder="Search UTR, receipt, employee, vendor..." style="width:260px;max-width:100%;">
                <select class="bc-select" data-bank-receipt-type style="width:auto;min-width:120px;">
                    <option value="all">Payment Confirmations</option>
                    <option value="bulk">Batch / Single Payments</option>
                    <option value="individual">Employee Credits</option>
                </select>
                <button class="bc-btn" type="button" data-bank-receipt-refresh><i data-lucide="refresh-cw"></i> Refresh Receipts</button>
            </div>
        </div>
        <div class="bc-bank-table-wrap" data-bank-receipt-table>
            <div class="bc-bank-empty">Loading payment receipts...</div>
        </div>
    </div>

    <div class="bc-modal-backdrop" hidden data-bc-modal>
        <div class="bc-modal" role="dialog" aria-modal="true">
            <div class="bc-modal-head"><div><strong data-bc-modal-title>Add Record</strong><span data-bc-modal-subtitle>Records are saved into finance_db.</span></div><button class="bc-icon-btn" type="button" data-bc-action="close-modal"><i data-lucide="x"></i></button></div>
            <div class="bc-modal-body">
                <form data-bc-form><div class="bc-form-grid" data-bc-form-grid></div><div class="bc-form-actions"><button class="bc-btn" type="button" data-bc-action="close-modal">Cancel</button><button class="bc-primary-btn" type="submit">Save Record</button></div></form>
                <div hidden data-bc-import-box><textarea class="bc-textarea" rows="8" data-bc-csv placeholder="Paste CSV with first row as column names"></textarea><div class="bc-form-actions"><button class="bc-btn" type="button" data-bc-action="close-modal">Cancel</button><button class="bc-primary-btn" type="button" data-bc-action="save-import">Import CSV</button></div></div>
                <div hidden data-bc-receipt-detail></div>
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
            function canPerm(moduleKey, actionKey) {
                if (window.FinCorePermissions && typeof window.FinCorePermissions.can === 'function') {
                    return window.FinCorePermissions.can(moduleKey, actionKey);
                }
                return true;
            }
            function canEditBanking() { return canPerm('banking-cash', 'edit'); }
            function canCreateBanking() { return canPerm('banking-cash', 'create'); }
            function canDeleteBanking() { return canPerm('banking-cash', 'delete'); }
            function applyBankingPermissionUi() {
                root.querySelectorAll('[data-bank-pay-bulk]').forEach(function (btn) {
                    btn.hidden = !canEditBanking();
                });
                var createBtn = qs('[data-bc-action="create"]');
                if (createBtn) { createBtn.hidden = !canCreateBanking(); }
                var importBtn = qs('[data-bc-action="import"]');
                if (importBtn) { importBtn.hidden = !canCreateBanking(); }
            }
            function iconRefresh(){if(window.lucide&&window.lucide.createIcons){window.lucide.createIcons();}}
            function setLoading(on){loading=on;var bar=qs('[data-bc-loading-bar]');if(bar){bar.style.width=on?'70%':'100%';setTimeout(function(){if(!loading){bar.style.width='20%';}},300);}}
            function params(extra){var p=new URLSearchParams();Object.keys(state).forEach(function(k){if(['editRow','modalMode'].indexOf(k)===-1){p.set(k,state[k]||'');}});if(extra){Object.keys(extra).forEach(function(k){p.set(k,extra[k]);});}return p.toString();}
            function load(){setLoading(true);fetch(API+'?'+params(),{headers:{'Accept':'application/json'}}).then(function(r){return r.text();}).then(function(text){var res;try{res=JSON.parse(text);}catch(e){throw new Error('Invalid JSON response. Check route/controller.');}if(!res.success){throw new Error(res.message||'Request failed');}data=res.data||{};syncFilters();render();}).catch(function(e){toast(e.message);qs('[data-bc-table]').innerHTML='<div class="bc-empty">'+esc(e.message)+'</div>';}).finally(function(){setLoading(false);});}
            function syncFilters(){var company=qs('[data-bc-filter="company_id"]');var branch=qs('[data-bc-filter="branch_id"]');var status=qs('[data-bc-filter="status"]');
                if(company){var ch='';(data.companies||[]).forEach(function(c){ch+='<option value="'+esc(c.id)+'">'+esc(c.company_name||c.company_code)+'</option>';});company.innerHTML=ch||'<option value="1">Company #1</option>';if(!state.company_id&&data.filters){state.company_id=data.filters.company_id||1;}company.value=state.company_id;}
                if(branch){var bh='<option value="0">All Branches</option>';(data.branches||[]).forEach(function(b){bh+='<option value="'+esc(b.id)+'">'+esc(b.branch_name||b.branch_code)+'</option>';});branch.innerHTML=bh;branch.value=state.branch_id||0;}
                if(status){var options=['all','Draft','Approved','Posted','Cleared','Pending','Reconciled','Mismatch'];var html='';options.forEach(function(s){html+='<option value="'+esc(s)+'">'+(s==='all'?'All Status':esc(s))+'</option>';});status.innerHTML=html;status.value=state.status||'all';}
                qs('[data-bc-filter="period"]').value=state.period;qs('[data-bc-filter="from_date"]').value=state.from_date||'';qs('[data-bc-filter="to_date"]').value=state.to_date||'';qs('[data-bc-custom-dates]').classList.toggle('is-visible',state.period==='custom');}
            function render(){renderTitle();renderTabs();renderKpis();renderTable();renderDetail();applyBankingPermissionUi();iconRefresh();}
            function renderTitle(){var cfg=data.active_config||{};qs('[data-bc-active-title]').textContent=cfg.title||'Banking & Cash';qs('[data-bc-active-subtitle]').textContent=cfg.subtitle||'Database driven banking and cash records.';try{document.dispatchEvent(new CustomEvent('finance:page-title',{detail:{title:'Banking & Cash'}}));}catch(e){}}
            function renderTabs(){ensureFinanceBankTabs();var html='';Object.keys(data.tabs||{}).forEach(function(k){html+='<button class="bc-tab '+(state.tab===k?'is-active':'')+'" type="button" data-bc-tab="'+esc(k)+'">'+esc(data.tabs[k].title)+'</button>';});qs('[data-bc-tabs]').innerHTML=html;}
            function ensureFinanceBankTabs(){
                data.tabs=data.tabs||{};
                var hasQueue=false,hasReceipts=false;
                Object.keys(data.tabs).forEach(function(k){
                    var label=String((data.tabs[k]&&data.tabs[k].title)||k).toLowerCase();
                    var key=String(k).toLowerCase();
                    if((key.indexOf('payment')>=0&&key.indexOf('queue')>=0)||label.indexOf('payment queue')>=0){hasQueue=true;}
                    if(key.indexOf('receipt')>=0||label.indexOf('receipt')>=0||label.indexOf('confirmation')>=0){hasReceipts=true;}
                });
                if(!hasQueue){data.tabs.payment_queue={title:'Payment Queue'};}
                if(!hasReceipts){data.tabs.payment_receipts={title:'Receipts'};}
            }
            function currentBankInternalTabKind(){
                var key=String(state.tab||'').toLowerCase();
                var tab=(data.tabs||{})[state.tab]||{};
                var title=String(tab.title||'').toLowerCase();
                var hay=(key+' '+title).replace(/[^a-z0-9 ]/g,' ');
                if(hay.indexOf('receipt')>=0||hay.indexOf('confirmation')>=0){return 'receipts';}
                if(hay.indexOf('payment queue')>=0||hay.indexOf('paymentqueue')>=0||(hay.indexOf('payment')>=0&&hay.indexOf('queue')>=0)||hay.indexOf('bank payment')>=0){return 'queue';}
                return '';
            }
            function renderBankInternalTab(){
                var kind=currentBankInternalTabKind();
                var panel=qs('[data-bc-bank-tab-panel]');
                var table=qs('[data-bc-table]');
                var queue=qs('[data-bank-payment-queue]');
                var receipts=qs('[data-bank-payment-receipts]');
                if(!panel||!kind){
                    if(panel){panel.hidden=true;}
                    if(queue){queue.hidden=true;}
                    if(receipts){receipts.hidden=true;}
                    return false;
                }
                if(table){table.innerHTML='';}
                panel.hidden=false;
                if(kind==='queue'){
                    if(queue&&queue.parentNode!==panel){panel.appendChild(queue);}
                    if(queue){queue.hidden=false;}
                    if(receipts){receipts.hidden=true;}
                    setTimeout(function(){try{document.dispatchEvent(new Event('finance:bank-payment-refresh'));}catch(e){}},50);
                    return true;
                }
                if(kind==='receipts'){
                    if(receipts&&receipts.parentNode!==panel){panel.appendChild(receipts);}
                    if(receipts){receipts.hidden=false;}
                    if(queue){queue.hidden=true;}
                    setTimeout(function(){try{document.dispatchEvent(new Event('finance:payment-receipts-refresh'));}catch(e){}},50);
                    return true;
                }
                return false;
            }
            function renderKpis(){var html='';var rows=(data.kpis||[]);if(window.FinCoreKpi&&qs('[data-bc-kpis]')){FinCoreKpi.renderRow(qs('[data-bc-kpis]'),rows,{cardClass:'bc-kpi fc-kpi-card',isActive:function(k){return state.detail_key===k.key;},detail:(data.detail&&state.detail_key)?data.detail:null,attrs:function(k){return 'data-bc-action="kpi" data-key="'+esc(k.key)+'"';},valueHtml:function(k){return esc(value(k.value,k.format));},emptyHtml:'<div class="fc-kpi-empty">No KPI data found.</div>',afterRender:iconRefresh});return;}rows.forEach(function(k){html+='<button class="bc-kpi fc-kpi-card" type="button" data-bc-action="kpi" data-key="'+esc(k.key)+'"><span class="bc-kpi-icon fc-kpi-icon '+esc(k.color||'blue')+'"><i data-lucide="'+esc(k.icon||'circle')+'"></i></span><span class="fc-kpi-copy"><small>'+esc(k.label)+'</small><strong>'+value(k.value,k.format)+'</strong><span class="note">'+esc(k.note||'Click for details')+'</span></span></button>';});qs('[data-bc-kpis]').innerHTML=html;}
            function renderTable(){if(renderBankInternalTab()){return;}var cfg=data.active_config||{columns:[]};var rows=data.rows||[];var html='<div class="bc-table-wrap"><table class="bc-table"><thead><tr>';(cfg.columns||[]).forEach(function(c){html+='<th>'+esc(c)+'</th>';});html+='<th>Action</th></tr></thead><tbody>';if(!rows.length){html+='<tr><td colspan="'+((cfg.columns||[]).length+1)+'"><div class="bc-empty">No banking and cash records found for selected filters.</div></td></tr>';}else{rows.forEach(function(r){html+='<tr>';(cfg.columns||[]).forEach(function(c){var v=r[c];if(['Receipt','Payment','Balance','Deposit','Withdrawal','Amount','Book Balance','Bank Balance','Difference','Opening Balance'].indexOf(c)>=0){v=money(v);} if(c==='Status'){v='<span class="bc-pill '+esc(r[c])+'">'+esc(r[c])+'</span>';} else {v=esc(v);} html+='<td>'+v+'</td>';});html+='<td><span class="bc-table-actions">'+(canEditBanking()?'<button class="bc-icon-btn" type="button" data-bc-action="edit" data-id="'+esc(r.id)+'"><i data-lucide="pencil"></i></button>':'')+(canCreateBanking()?'<button class="bc-icon-btn" type="button" data-bc-action="duplicate" data-id="'+esc(r.id)+'"><i data-lucide="copy"></i></button>':'')+(canDeleteBanking()?'<button class="bc-icon-btn" type="button" data-bc-action="delete" data-id="'+esc(r.id)+'"><i data-lucide="trash-2"></i></button>':'')+'</span></td></tr>';});}html+='</tbody></table></div>';var p=data.pagination||{page:1,total_pages:1,total:0};html+='<div class="bc-pager"><span>Showing '+rows.length+' of '+(p.total||0)+' records • Page '+(p.page||1)+' of '+(p.total_pages||1)+'</span><span><button class="bc-btn" type="button" data-bc-action="prev">Previous</button> <button class="bc-btn" type="button" data-bc-action="next">Next</button></span></div>';qs('[data-bc-table]').innerHTML=html;}
            function renderDetail(){var box=qs('[data-bc-detail]');if(box){box.classList.remove('is-visible');box.innerHTML='';}}
            function smallTable(cols,rows){var html='<div class="bc-table-wrap"><table class="bc-table"><thead><tr>';cols.forEach(function(c){html+='<th>'+esc(c)+'</th>';});html+='</tr></thead><tbody>';if(!rows.length){html+='<tr><td colspan="'+(cols.length||1)+'"><div class="bc-empty">No detail records found.</div></td></tr>';}else{rows.forEach(function(r){html+='<tr>';cols.forEach(function(c){var v=r[c];if(['Receipt','Payment','Balance','Deposit','Withdrawal','Amount','Book Balance','Bank Balance','Difference','Opening Balance'].indexOf(c)>=0){v=money(v);}else{v=esc(v);}html+='<td>'+v+'</td>';});html+='</tr>';});}return html+'</tbody></table></div>';}
            function openModal(mode,id){state.modalMode=mode||'create';var row=null;if(id){(data.rows||[]).forEach(function(r){if(String(r.id)===String(id)){row=r;}});}state.editRow=row;qs('[data-bc-modal-title]').textContent=(row?'Edit ':'Add ')+(data.active_config.title||'Record');qs('[data-bc-modal-subtitle]').textContent='Records are saved into finance_db.';qs('[data-bc-form]').hidden=false;qs('[data-bc-import-box]').hidden=true;renderForm(row);qs('[data-bc-modal]').hidden=false;iconRefresh();}
            function renderForm(row){var cfg=data.active_config||{fields:[]};var html='';html+='<input type="hidden" name="id" value="'+esc(row?row.id:0)+'">';(cfg.fields||[]).forEach(function(f){var val=row?(row[f.key]!==undefined?row[f.key]:row[f.name]):'';html+='<div class="bc-field"><label>'+esc(f.name)+'</label>';if(f.type==='select'){html+='<select class="bc-select" name="'+esc(f.key)+'">';(f.options||[]).forEach(function(o){html+='<option value="'+esc(o)+'" '+(String(val)===String(o)?'selected':'')+'>'+esc(o)+'</option>';});html+='</select>';}else{html+='<input class="bc-input" name="'+esc(f.key)+'" type="'+esc(f.type||'text')+'" value="'+esc(val)+'" placeholder="'+esc(f.placeholder||'')+'">';}html+='</div>';});qs('[data-bc-form-grid]').innerHTML=html;}
            function closeModal(){qs('[data-bc-modal]').hidden=true;var rd=qs('[data-bc-receipt-detail]');if(rd){rd.hidden=true;rd.innerHTML='';}}
            function submitForm(ev){ev.preventDefault();var form=new FormData(ev.target);var payload={company_id:state.company_id,branch_id:state.branch_id};form.forEach(function(v,k){payload[k]=v;});fetch(SAVE+'/'+encodeURIComponent(state.tab),{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify(payload)}).then(json).then(function(res){if(!res.success){throw new Error(res.message||'Save failed');}toast(res.message||'Saved');closeModal();load();}).catch(function(e){toast(e.message);});}
            function json(r){return r.text().then(function(t){try{return JSON.parse(t);}catch(e){throw new Error('Invalid JSON response.');}});}
            function doDelete(id){
                var ask = (window.ErpDialog && ErpDialog.confirm)
                    ? ErpDialog.confirm('Delete this Banking & Cash record?', { danger: true, okLabel: 'Delete' })
                    : Promise.resolve(confirm('Delete this Banking & Cash record?'));
                ask.then(function(ok){
                    if(!ok){return;}
                    fetch(DEL+'/'+encodeURIComponent(state.tab)+'/'+encodeURIComponent(id),{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify({company_id:state.company_id})}).then(json).then(function(res){if(!res.success){throw new Error(res.message||'Delete failed');}toast('Deleted');load();}).catch(function(e){toast(e.message);});
                });
            }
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
            var paymentRowsById={};
            function qs(s){return root.querySelector(s)}
            function esc(s){return String(s==null?'':s).replace(/[&<>'"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#039;','"':'&quot;'}[c];});}
            function money(v){if(window.FinERP&&typeof FinERP.formatMoney==='function'){return FinERP.formatMoney(v);}var n=Number(v||0);return '₹'+n.toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});}
            function label(s){return String(s||'').replace(/_/g,' ').replace(/\b\w/g,function(m){return m.toUpperCase();});}
            function toast(msg){var el=qs('[data-bc-toast]'); if(el){el.textContent=msg;el.classList.add('show');setTimeout(function(){el.classList.remove('show');},2500);} }
            function canPerm(moduleKey, actionKey) {
                if (window.FinCorePermissions && typeof window.FinCorePermissions.can === 'function') {
                    return window.FinCorePermissions.can(moduleKey, actionKey);
                }
                return true;
            }
            function canEditBanking() { return canPerm('banking-cash', 'edit'); }
            function applyQueuePermissionUi() {
                root.querySelectorAll('[data-bank-pay-bulk]').forEach(function (btn) {
                    btn.hidden = !canEditBanking();
                });
            }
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
            function isHrmsPayrollData(r){
                r=r||{};
                var src=String(r.source_module||'').toLowerCase();
                var evt=String(r.event_type||r.payee_name||r.source_ref_no||r.callback_reference||'').toLowerCase();
                return src==='hrms' && (evt.indexOf('payroll')!==-1 || evt.indexOf('salary')!==-1 || evt.indexOf('hrms-pay')!==-1);
            }
            function isHrmsPayrollElement(el){
                if(!el){return false;}
                return String(el.getAttribute('data-pay-source')||'').toLowerCase()==='hrms' && String(el.getAttribute('data-pay-kind')||'').toLowerCase().indexOf('payroll')!==-1;
            }
            function selectedRows(){return selectedIdList().map(function(id){return paymentRowsById[String(id)]||null;}).filter(Boolean);}
            function selectedNeedsManualReference(){
                var rows=selectedRows();
                if(!rows.length){return false;}
                return rows.some(function(r){return !isHrmsPayrollData(r);});
            }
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
                paymentRowsById={};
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
                    if(r && r.id != null){paymentRowsById[String(r.id)] = r;}
                    var st=String(r.status||'ready').toLowerCase();
                    var stClass=st.replace(/[^a-z0-9_\-]/g,'');
                    var canSelect=isSelectableStatus(st);
                    html+='<div class="bc-bank-row" data-pay-source="'+esc(r.source_module||'')+'" data-pay-kind="'+esc((r.event_type||r.payee_name||r.source_ref_no||''))+'">';
                    html+='<div class="bc-bank-check-cell">'+(canSelect?'<input type="checkbox" data-bank-pay-select="'+esc(r.id)+'" aria-label="Select payment">':'')+'</div>';
                    html+='<div class="bc-bank-cell"><span class="bc-bank-label">Payment Request</span><span class="bc-bank-main">'+esc(r.payment_request_no||('#'+r.id))+'</span><span class="bc-bank-sub">'+esc(r.source_ref_no||'No reference')+'</span></div>';
                    html+='<div class="bc-bank-cell"><span class="bc-bank-label">Payee</span><span class="bc-bank-main">'+esc(r.payee_name||'-')+'</span><span class="bc-bank-sub">'+esc(sourceText(r))+'</span></div>';
                    html+='<div class="bc-bank-cell"><span class="bc-bank-label">Amount</span><span class="bc-bank-main bc-bank-amount">'+money(r.amount)+'</span><span class="bc-bank-sub">'+esc(r.payment_mode||'Payment mode')+'</span></div>';
                    html+='<div class="bc-bank-cell"><span class="bc-bank-label">Pay From</span><span class="bc-bank-main">'+esc(r.pay_from_account||'-')+'</span><span class="bc-bank-sub">'+(isHrmsPayrollData(r)?'Uses employee bank details from HRMS request':esc(r.bank_reference_no||'Bank ref pending'))+'</span></div>';
                    html+='<div class="bc-bank-cell"><span class="bc-bank-label">Status</span><span class="bc-bank-status bc-bank-status-'+esc(stClass)+'">'+esc(statusText(st))+'</span><span class="bc-bank-sub">Voucher: '+esc(r.voucher_no||'-')+'</span>'+(r.callback_status?'<span class="bc-bank-sub">Notify: '+esc(r.callback_status)+'</span>':'')+'</div>';
                    html+='<div class="bc-bank-cell bc-bank-actions-cell">';
                    if(canEditBanking() && st==='ready'){
                        html+='<button class="bc-bank-action-btn" type="button" data-bank-pay-status="sent_to_bank" data-id="'+esc(r.id)+'">Mark Sent</button>';
                        html+='<button class="bc-bank-action-btn primary" type="button" data-bank-pay-status="paid" data-id="'+esc(r.id)+'">'+(isHrmsPayrollData(r)?'Process Salary Batch':'Mark Paid')+'</button>';
                    } else if(canEditBanking() && st==='sent_to_bank'){
                        html+='<button class="bc-bank-action-btn primary" type="button" data-bank-pay-status="paid" data-id="'+esc(r.id)+'">'+(isHrmsPayrollData(r)?'Process Salary Batch':'Mark Paid')+'</button>';
                        html+='<button class="bc-bank-action-btn danger" type="button" data-bank-pay-status="failed" data-id="'+esc(r.id)+'">Failed</button>';
                    } else if(!canEditBanking()){
                        html+='<span class="bc-bank-sub">View only</span>';
                    } else {
                        html+='<span class="bc-bank-sub">No action required</span>';
                    }
                    html+='</div></div>';
                });
                html+='</div>';
                wrap.innerHTML=html;
            }
            function selectedIdList(){return Object.keys(selectedIds).filter(function(k){return selectedIds[k];}).map(function(v){return parseInt(v,10);}).filter(function(v){return v>0;});}
            function loadQueue(){var status=(qs('[data-bank-payment-filter="status"]')||{}).value||'all'; var url=LIST+'?status='+encodeURIComponent(status); fetch(url,{headers:{'Accept':'application/json'}}).then(parse).then(function(res){if(!res.success){throw new Error(res.message||'Queue load failed');} render((res.data&&res.data.rows)||[]); applyQueuePermissionUi();}).catch(function(e){var wrap=qs('[data-bank-payment-table]'); if(wrap){wrap.innerHTML='<div class="bc-bank-empty">'+esc(e.message)+'</div>';} });}
            function updateOneStatus(id,st,ref,opts){
                opts=opts||{};
                var body={status:st,bank_reference_no:ref||''};
                if(opts.useEmployeeBankDetails){body.use_employee_bank_details=true;body.auto_pay_from_source_request=true;}
                return fetch(STATUS+'/'+encodeURIComponent(id),{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify(body)}).then(parse).then(function(res){if(!res.success){throw new Error(res.message||'Status update failed');} return res;});
            }
            function updateBulkStatus(st,ids,ref,opts){
                opts=opts||{};
                var body={status:st,ids:ids,bank_reference_no:ref||''};
                if(opts.useEmployeeBankDetails){body.use_employee_bank_details=true;body.auto_pay_from_source_request=true;}
                return fetch(BULK,{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify(body)}).then(parse).then(function(res){if(!res.success){throw new Error(res.message||'Bulk update failed');} return res;});
            }
            root.addEventListener('click',function(ev){
                var r=ev.target.closest('[data-bank-payment-refresh]'); if(r){ev.preventDefault();loadQueue();return;}
                var bulkBtn=ev.target.closest('[data-bank-pay-bulk]');
                if(bulkBtn){
                    ev.preventDefault();
                    var st=bulkBtn.getAttribute('data-bank-pay-bulk');
                    var ids=selectedIdList();
                    if(!ids.length){toast('Select at least one payment.');return;}
                    var useEmployeeBankDetails=false;
                    var askRef = Promise.resolve('');
                    if(st==='paid'){
                        useEmployeeBankDetails=!selectedNeedsManualReference();
                        if(!useEmployeeBankDetails){
                            askRef = (window.ErpDialog && ErpDialog.prompt)
                                ? ErpDialog.prompt('Bank reference number / UTR for all selected non-payroll payments?', '', { title: 'Bank reference / UTR', okLabel: 'Mark Paid' })
                                : Promise.resolve(window.prompt('Bank reference number / UTR for all selected non-payroll payments?', ''));
                        }
                    }
                    askRef.then(function(ref){
                        if(st==='paid' && !useEmployeeBankDetails && ref === null){return;}
                        updateBulkStatus(st,ids,ref||'',{useEmployeeBankDetails:useEmployeeBankDetails}).then(function(res){
                            var summary=(res.data&&res.data.summary)||{};
                            toast('Bulk update: '+String(summary.succeeded||0)+' succeeded, '+String(summary.failed||0)+' failed.');
                            loadQueue();
                        }).catch(function(e){toast(e.message);});
                    });
                    return;
                }
                var b=ev.target.closest('[data-bank-pay-status]');
                if(b){
                    ev.preventDefault();
                    var id=b.getAttribute('data-id');
                    var st=b.getAttribute('data-bank-pay-status');
                    var rowEl=b.closest('.bc-bank-row');
                    var useEmployeeBankDetails=false;
                    var askRef = Promise.resolve('');
                    if(st==='paid'){
                        useEmployeeBankDetails=isHrmsPayrollElement(rowEl);
                        if(!useEmployeeBankDetails){
                            askRef = (window.ErpDialog && ErpDialog.prompt)
                                ? ErpDialog.prompt('Bank reference number / UTR?', '', { title: 'Bank reference / UTR', okLabel: 'Mark Paid' })
                                : Promise.resolve(window.prompt('Bank reference number / UTR?', ''));
                        }
                    }
                    askRef.then(function(ref){
                        if(st==='paid' && !useEmployeeBankDetails && ref === null){return;}
                        updateOneStatus(id,st,ref||'',{useEmployeeBankDetails:useEmployeeBankDetails}).then(function(res){
                            var msg=st==='paid'?'Payment marked paid and voucher posting started.':'Bank payment status updated.';
                            if(st==='paid'&&res.data&&res.data.callback){
                                if(res.data.callback.success){msg+=' Module notified.';}
                                else if(!res.data.callback.skipped){msg+=' Module notify failed.';}
                            }
                            toast(msg);
                            loadQueue();
                            try { document.dispatchEvent(new CustomEvent('finance:payment-receipts-refresh')); } catch(e) { document.dispatchEvent(new Event('finance:payment-receipts-refresh')); }
                        }).catch(function(e){toast(e.message);});
                    });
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


    <script>
        (function(){
            var root=document.querySelector('[data-bc-page]');
            if(!root||root.getAttribute('data-bank-receipts-ready')==='1'){return;}
            root.setAttribute('data-bank-receipts-ready','1');

            var RECEIPTS='<?php echo site_url('finance/bank-payments/receipts'); ?>';
            var SYNC='<?php echo site_url('finance/bank-payments/receipts/sync'); ?>';

            function qs(s){return root.querySelector(s);}
            function esc(s){return String(s==null?'':s).replace(/[&<>'"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#039;','"':'&quot;'}[c];});}
            function money(v){if(window.FinERP&&typeof FinERP.formatMoney==='function'){return FinERP.formatMoney(v);}var n=Number(v||0);return '₹'+n.toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});}
            function label(s){return String(s||'').replace(/_/g,' ').replace(/\b\w/g,function(m){return m.toUpperCase();});}
            function toast(msg){var el=qs('[data-bc-toast]'); if(el){el.textContent=msg;el.classList.add('show');setTimeout(function(){el.classList.remove('show');},2500);} }
            function parseJsonResponse(response, title){
                return response.text().then(function(text){
                    var raw = String(text || '').trim();
                    if (!response.ok) {
                        var short = raw.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').slice(0, 180);
                        throw new Error(title + ' failed (' + response.status + ')' + (short ? ': ' + short : '.'));
                    }
                    if (!raw) {
                        throw new Error(title + ' returned an empty response.');
                    }
                    try { return JSON.parse(raw); }
                    catch(e) {
                        throw new Error(title + ' returned non-JSON (HTTP ' + response.status + ').');
                    }
                });
            }
            function quietSync(){
                return fetch(SYNC,{method:'POST',credentials:'same-origin',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}})
                    .then(function(r){
                        return r.text().then(function(text){
                            if (!r.ok) {
                                return { success: false, skipped: true, status: r.status };
                            }
                            var raw = String(text || '').trim();
                            if (!raw) {
                                return { success: false, skipped: true, status: r.status };
                            }
                            try { return JSON.parse(raw); }
                            catch (e) { return { success: false, skipped: true, status: r.status }; }
                        });
                    })
                    .catch(function(){ return { success: false, skipped: true }; });
            }
            function buildReceiptUrl(){
                var p=new URLSearchParams();
                var search=(qs('[data-bank-receipt-search]')||{}).value||'';
                var type=(qs('[data-bank-receipt-type]')||{}).value||'all';
                p.set('status','all');
                p.set('source_module','all');
                p.set('type',type||'all');
                p.set('limit','500');
                if(search){p.set('search',search);}
                return RECEIPTS+'?'+p.toString();
            }
            var receiptRows=[];
            function rowMainName(row){
                return row.payee_name || row.payee || row.vendor_name || row.employee_name || '-';
            }
            function receiptValue(row, keys){
                for(var i=0;i<keys.length;i++){var v=row[keys[i]]; if(v!==undefined&&v!==null&&String(v)!==''){return v;}}
                return '-';
            }
            function addReceiptDetailItem(labelText, valueText, full){
                return '<div class="bc-receipt-detail-item '+(full?'full':'')+'"><span>'+esc(labelText)+'</span><strong>'+esc(valueText==null||valueText===''?'-':valueText)+'</strong></div>';
            }
            function normalizeReceiptType(row){
                return String((row&&row.receipt_type)||'bulk').toLowerCase();
            }
            function receiptNo(row){
                return String((row&&(row.receipt_no||row.receipt_number))||'');
            }
            function receiptAmount(row){
                return Number((row&&(row.amount||row.paid_amount))||0);
            }
            function parseReceiptMetadata(row){
                var raw=row&&(row.metadata_json||row.metadata||row.meta_json||null);
                if(!raw){return {};}
                if(typeof raw==='object'){return raw;}
                try{return JSON.parse(String(raw));}catch(e){return {};}
            }
            function payrollAudit(row){
                if(row&&row._payroll_audit&&typeof row._payroll_audit==='object'){return row._payroll_audit;}
                var meta=parseReceiptMetadata(row);
                var audit=meta.payroll_audit||meta.payrollAudit||{};
                return audit&&typeof audit==='object'?audit:{};
            }
            function auditNumber(audit,key){
                var n=Number((audit&&audit[key])||0);
                return isFinite(n)?n:0;
            }
            function noPaymentRows(row){
                var audit=payrollAudit(row);
                return Array.isArray(audit.no_payment_employees)?audit.no_payment_employees:[];
            }
            function noPaymentCount(row){
                var audit=payrollAudit(row);
                var rows=noPaymentRows(row);
                return auditNumber(audit,'no_payment_employee_count')||rows.length;
            }
            function getReceiptTypeFilter(){
                var el=qs('[data-bank-receipt-type]');
                return String((el&&el.value)||'all').toLowerCase();
            }
            function buildReceiptBatches(rows){
                rows=Array.isArray(rows)?rows:[];
                var byReceipt={}, childrenByParent={}, masters=[], individuals=[];
                rows.forEach(function(row){
                    var no=receiptNo(row);
                    if(no){byReceipt[no]=row;}
                });
                rows.forEach(function(row){
                    var type=normalizeReceiptType(row);
                    var parent=String(row.parent_receipt_no||'');
                    if(type==='individual'||parent){
                        individuals.push(row);
                        if(parent){
                            if(!childrenByParent[parent]){childrenByParent[parent]=[];}
                            childrenByParent[parent].push(row);
                        }
                    }else{
                        masters.push(row);
                    }
                });
                Object.keys(childrenByParent).forEach(function(parent){
                    if(!byReceipt[parent]){
                        var kids=childrenByParent[parent]||[];
                        var first=kids[0]||{};
                        var total=kids.reduce(function(sum,row){return sum+receiptAmount(row);},0);
                        masters.push({
                            receipt_no: parent,
                            receipt_type: 'bulk',
                            payment_request_no: first.payment_request_no||'',
                            source_module: first.source_module||'hrms',
                            erp_request_no: first.erp_request_no||'',
                            correlation_id: first.correlation_id||'',
                            payee_name: 'Payment Batch',
                            payee_code: first.source_module||'hrms',
                            amount: total,
                            payment_mode: first.payment_mode||'NEFT',
                            bank_reference_no: first.bank_reference_no||'',
                            utr_no: first.utr_no||'',
                            paid_at: first.paid_at||'',
                            voucher_no: first.voucher_no||'',
                            payment_status: first.payment_status||'paid',
                            _synthetic_batch: true
                        });
                    }
                });
                masters.forEach(function(master){
                    var no=receiptNo(master);
                    master._children=childrenByParent[no]||[];
                    master._child_count=master._children.length;
                    master._child_amount=master._children.reduce(function(sum,row){return sum+receiptAmount(row);},0);
                    master._payroll_audit=payrollAudit(master);
                    master._no_payment_count=noPaymentCount(master);
                });
                return {masters:masters, individuals:individuals, childrenByParent:childrenByParent};
            }
            function childRowsHtml(children){
                children=Array.isArray(children)?children:[];
                if(!children.length){
                    return '<div class="bc-bank-empty"><strong>No breakup transactions linked.</strong><span>This paid payment has no child transaction rows. Payroll batches will show employee-wise bank credits when available.</span></div>';
                }
                var html='<table class="bc-child-table"><thead><tr><th>Employee</th><th>Bank Account</th><th>IFSC</th><th>Amount</th><th>UTR / Bank Ref</th><th>Status</th></tr></thead><tbody>';
                children.forEach(function(child){
                    html+='<tr>';
                    html+='<td><strong>'+esc(rowMainName(child))+'</strong><br><span>'+esc(child.payee_code||child.employee_code||'-')+'</span></td>';
                    html+='<td>'+esc(child.beneficiary_account_no||child.bank_account_no||'-')+'</td>';
                    html+='<td>'+esc(child.beneficiary_ifsc||child.ifsc||'-')+'</td>';
                    html+='<td><strong>'+money(receiptAmount(child))+'</strong></td>';
                    html+='<td>'+esc(child.bank_reference_no||child.utr_no||'-')+'</td>';
                    html+='<td>'+esc(label(child.payment_status||child.status||'paid'))+'</td>';
                    html+='</tr>';
                });
                html+='</tbody></table>';
                return html;
            }
            function noPaymentRowsHtml(rows){
                rows=Array.isArray(rows)?rows:[];
                if(!rows.length){return '';}
                var html='<table class="bc-child-table"><thead><tr><th>Employee</th><th>Net Payable</th><th>Payment Amount</th><th>Bank Status</th><th>Reason</th></tr></thead><tbody>';
                rows.forEach(function(row){
                    html+='<tr>';
                    html+='<td><strong>'+esc(row.employee_name||row.payee_name||'-')+'</strong><br><span>'+esc(row.employee_code||row.item_code||'-')+'</span></td>';
                    html+='<td><strong>'+money(row.net_payable||0)+'</strong></td>';
                    html+='<td>'+money(row.payment_amount||0)+'</td>';
                    html+='<td>'+esc(label(row.bank_status||row.bank_verification_status||'-'))+'</td>';
                    html+='<td>'+esc(row.reason||'No bank payment required for this payroll line.')+'</td>';
                    html+='</tr>';
                });
                html+='</tbody></table>';
                return html;
            }
            function openReceiptDetails(row){
                row=row||{};
                var box=qs('[data-bc-receipt-detail]');
                if(!box){return;}
                var type=normalizeReceiptType(row);
                var children=Array.isArray(row._children)?row._children:[];
                var isBulk=(type!=='individual');
                var childCountForModal=children.length;
                var isPayrollBulk=isBulk && (childCountForModal>0 || String(row.source_module||'').toLowerCase()==='hrms' || String(row.payee_type||'').toLowerCase()==='payroll');
                var audit=payrollAudit(row);
                var noPayRows=noPaymentRows(row);
                var noPayCnt=noPaymentCount(row);
                var payrollTotalEmployees=auditNumber(audit,'payroll_employee_count') || (isPayrollBulk ? (childCountForModal + noPayCnt) : 0);
                var bankEmployeeCount=auditNumber(audit,'bank_payment_employee_count') || childCountForModal;
                qs('[data-bc-modal-title]').textContent=isBulk?'Payment Confirmation Details':'Employee Payment Receipt';
                qs('[data-bc-modal-subtitle]').textContent=isBulk?'Bank payment confirmation summary with payment and audit breakup where available.':'Single employee bank transaction confirmation.';
                qs('[data-bc-form]').hidden=true;
                qs('[data-bc-import-box]').hidden=true;
                box.hidden=false;
                var receiptNumber=receiptValue(row,['receipt_no','receipt_number']);
                var childAmount=children.reduce(function(sum,item){return sum+receiptAmount(item);},0);
                var html='<div class="bc-receipt-detail-grid">';
                html+=addReceiptDetailItem(isBulk?'Payment Receipt No':'Receipt No',receiptNumber,false);
                html+=addReceiptDetailItem('Receipt Type',isBulk?(isPayrollBulk?'Payroll payment batch':'Bank payment confirmation'):'Individual salary credit',false);
                html+=addReceiptDetailItem('Payment Request',receiptValue(row,['payment_request_no','payment_no']),false);
                html+=addReceiptDetailItem(isPayrollBulk?'Total Salary Amount':'Payment Amount',money(receiptAmount(row)),false);
                html+=addReceiptDetailItem(isPayrollBulk?'Bank Payment Employees':'Breakup Transactions',isBulk?String(bankEmployeeCount):'1',false);
                html+=addReceiptDetailItem(isPayrollBulk?'Bank Payment Total':'Breakup Total',isBulk?money(childAmount):money(receiptAmount(row)),false);
                if(isPayrollBulk && payrollTotalEmployees>0){
                    html+=addReceiptDetailItem('Payroll Employees',String(payrollTotalEmployees),false);
                    html+=addReceiptDetailItem('No Payment Required',String(noPayCnt),false);
                }
                html+=addReceiptDetailItem('Bank Reference',receiptValue(row,['bank_reference_no']),false);
                html+=addReceiptDetailItem('UTR No',receiptValue(row,['utr_no','callback_reference']),false);
                html+=addReceiptDetailItem('Paid At',receiptValue(row,['paid_at','payment_date']),false);
                html+=addReceiptDetailItem('Voucher No',receiptValue(row,['voucher_no']),false);
                html+=addReceiptDetailItem('ERP Request No',receiptValue(row,['erp_request_no','source_ref_no']),true);
                if(!isBulk){
                    html+=addReceiptDetailItem('Payee',rowMainName(row),false);
                    html+=addReceiptDetailItem('Payee Code',receiptValue(row,['payee_code','employee_code','vendor_code']),false);
                    html+=addReceiptDetailItem('Beneficiary Account',receiptValue(row,['beneficiary_account_no','bank_account_no']),false);
                    html+=addReceiptDetailItem('IFSC',receiptValue(row,['beneficiary_ifsc','ifsc']),false);
                }
                html+='</div>';
                if(isBulk){
                    if(children.length){
                        html+='<div class="bc-receipt-note">This is one bank payment confirmation. Bank payment rows below are transaction breakup rows and should not be added again to the main payment amount.</div>';
                        html+=childRowsHtml(children);
                        if(noPayRows.length){
                            html+='<div class="bc-receipt-note">No Payment Required: these payroll employees were part of the HRMS payroll run, but they are audit-only rows and were not sent for bank credit.</div>';
                            html+=noPaymentRowsHtml(noPayRows);
                        }
                    }else{
                        html+='<div class="bc-receipt-note">This is one paid bank payment confirmation. No child breakup rows are linked to this payment.</div>';
                        if(noPayRows.length){
                            html+='<div class="bc-receipt-note">No Payment Required: these payroll employees were part of the HRMS payroll run, but they are audit-only rows and were not sent for bank credit.</div>';
                            html+=noPaymentRowsHtml(noPayRows);
                        }
                    }
                }else{
                    html+='<div class="bc-receipt-note">This is a child transaction detail under a payment confirmation and should not be added again to the main payment amount.</div>';
                }
                html+='<div class="bc-form-actions"><button class="bc-btn" type="button" data-bc-action="close-modal">Close</button></div>';
                box.innerHTML=html;
                qs('[data-bc-modal]').hidden=false;
                iconRefresh();
            }
            function renderReceipts(rows, summary){
                var wrap=qs('[data-bank-receipt-table]');
                if(!wrap){return;}
                rows=Array.isArray(rows)?rows:[];
                var batches=buildReceiptBatches(rows);
                var selectedType=getReceiptTypeFilter();
                var displayRows=(selectedType==='individual')?batches.individuals:batches.masters;
                receiptRows=displayRows;
                if(!displayRows.length){
                    wrap.innerHTML='<div class="bc-bank-empty"><strong>No payment receipts found.</strong><span>Mark a payment Paid or click Refresh Receipts after bank callback.</span></div>';
                    return;
                }
                var html='';
                if(selectedType!=='individual'){
                    html+='<div class="bc-bulk-note">Showing bank payment confirmations for all paid payments. Open a payroll batch to see employee-wise bank credits. Child transaction rows are kept separate to avoid double counting.</div>';
                }else{
                    html+='<div class="bc-bulk-note">Showing child transaction rows. These are breakup details under a payment confirmation, not additional accounting payments.</div>';
                }
                html+='<div class="bc-bank-list bc-bank-receipt-list">';
                displayRows.forEach(function(r,i){
                    var type=normalizeReceiptType(r);
                    var isBulk=(type!=='individual');
                    var receiptNumber=receiptNo(r)||'-';
                    var parent=r.parent_receipt_no||'';
                    var status=String(r.payment_status||r.status||'paid').toLowerCase();
                    var statusClass=status.replace(/[^a-z0-9_\-]/g,'');
                    var childCount=Number(r._child_count||0);
                    var childAmount=Number(r._child_amount||0);
                    var noPayCnt=Number(r._no_payment_count||0);
                    var batchBadge='';
                    if(isBulk && (childCount || noPayCnt)){
                        batchBadge=esc(childCount)+' bank payments'+(noPayCnt?' · '+esc(noPayCnt)+' no-payment':'');
                    }
                    html+='<div class="bc-bank-row bc-bank-receipt-row">';
                    html+='<div class="bc-bank-cell"><span class="bc-bank-label">'+(isBulk?'Payment Receipt':'Receipt')+'</span><span class="bc-bank-main">'+esc(receiptNumber)+'</span><span class="bc-bank-sub">'+(isBulk?'Payment: '+esc(r.payment_request_no||'-'):'Parent: '+esc(parent||'-'))+'</span>'+(batchBadge?'<span class="bc-bulk-badge">'+batchBadge+'</span>':'')+'</div>';
                    html+='<div class="bc-bank-cell"><span class="bc-bank-label">'+(isBulk?'Batch / Payee':'Employee / Payee')+'</span><span class="bc-bank-main">'+esc(isBulk?(r.payee_name||'Payment Batch'):rowMainName(r))+'</span><span class="bc-bank-sub">'+esc(isBulk?((r.source_module||'finance')+(childCount?' / Bulk payment':' / Payment confirmation')):(r.payee_code||r.source_module||'-')+' / Child bank credit')+'</span></div>';
                    html+='<div class="bc-bank-cell"><span class="bc-bank-label">'+(isBulk?'Batch Amount':'Credit Amount')+'</span><span class="bc-bank-main bc-bank-amount">'+money(receiptAmount(r))+'</span><span class="bc-bank-sub">'+(isBulk?(childCount?('Breakup: '+money(childAmount)):'Open for breakup'):esc(r.payment_mode||'NEFT'))+'</span></div>';
                    html+='<div class="bc-bank-cell"><span class="bc-bank-label">Bank Ref / UTR</span><span class="bc-bank-main">'+esc(r.bank_reference_no||r.utr_no||'-')+'</span><span class="bc-bank-sub">'+esc(r.callback_reference||r.correlation_id||'-')+'</span></div>';
                    html+='<div class="bc-bank-cell"><span class="bc-bank-label">Paid Date</span><span class="bc-bank-main">'+esc(r.paid_at||r.payment_date||'-')+'</span><span class="bc-bank-sub">Voucher: '+esc(r.voucher_no||'-')+'</span></div>';
                    html+='<div class="bc-bank-cell bc-bank-actions-cell"><span class="bc-bank-status bc-bank-status-'+esc(statusClass)+'">'+esc(label(status))+'</span>';
                    html+='<button class="bc-bank-action-btn primary" type="button" data-bank-receipt-view="'+esc(i)+'">'+(isBulk?(childCount?'Open Batch':'View Receipt'):'View Receipt')+'</button>';
                    html+='</div></div>';
                });
                html+='</div>';
                wrap.innerHTML=html;
            }
            function loadReceipts(forceSync){
                var wrap=qs('[data-bank-receipt-table]');
                if(wrap){wrap.innerHTML='<div class="bc-bank-empty">Loading payment receipts...</div>';}
                var run = Promise.resolve();
                if(forceSync){
                    run = quietSync();
                }
                return run.then(function(){
                    return fetch(buildReceiptUrl(),{credentials:'same-origin',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}})
                        .then(function(r){return parseJsonResponse(r,'Payment Receipts');})
                        .then(function(res){
                            if(!res.success){throw new Error(res.message||'Payment receipts failed.');}
                            var data=res.data||{};
                            var rows=[];
                            if(Array.isArray(data.rows)){rows=data.rows;}
                            else if(Array.isArray(data)){rows=data;}
                            else if(Array.isArray(res.rows)){rows=res.rows;}
                            renderReceipts(rows,data.summary||res.summary||{});
                        });
                }).catch(function(e){
                    console.error(e);
                    var wrap=qs('[data-bank-receipt-table]');
                    if(wrap){wrap.innerHTML='<div class="bc-bank-empty"><strong>'+esc(e.message)+'</strong><span>Open Network tab and confirm the URL returns JSON, not a 404 HTML page.</span></div>';}
                });
            }
            var searchTimer=null;
            root.addEventListener('click',function(ev){
                var detailBtn=ev.target.closest('[data-bank-receipt-view]');
                if(detailBtn){ev.preventDefault();var idx=parseInt(detailBtn.getAttribute('data-bank-receipt-view')||'-1',10);openReceiptDetails(receiptRows[idx]||{});return;}
                var btn=ev.target.closest('[data-bank-receipt-refresh]');
                if(btn){ev.preventDefault();loadReceipts(true);return;}
            });
            root.addEventListener('change',function(ev){
                if(ev.target&&ev.target.matches('[data-bank-receipt-type]')){loadReceipts(false);}
            });
            root.addEventListener('input',function(ev){
                if(ev.target&&ev.target.matches('[data-bank-receipt-search]')){
                    clearTimeout(searchTimer);
                    searchTimer=setTimeout(function(){loadReceipts(false);},250);
                }
            });
            document.addEventListener('finance:payment-receipts-refresh',function(){loadReceipts(true);});
            document.addEventListener('finance:bank-payment-refresh',function(){loadReceipts(true);});
            setTimeout(function(){loadReceipts(true);},350);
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

