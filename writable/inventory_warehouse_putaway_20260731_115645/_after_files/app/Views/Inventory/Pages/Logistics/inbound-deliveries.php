<?php
$listUrl = site_url('api/v1/inventory/logistics/inbound-deliveries');
$detailUrl = site_url('api/v1/inventory/logistics/inbound-deliveries/detail');
$saveUrl = site_url('api/v1/inventory/logistics/inbound-deliveries/save');
$statusUrl = site_url('api/v1/inventory/logistics/inbound-deliveries/status');
$gatePassUrl = site_url('api/v1/inventory/logistics/inbound-deliveries/gate-pass');
$postStockUrl = site_url('api/v1/inventory/logistics/inbound-deliveries/post-stock');
$receivingLinesUrl = site_url('api/v1/inventory/logistics/inbound-deliveries/receiving-lines');
$putawayCreateUrl = site_url('api/v1/inventory/warehouse-putaway/tasks/create');
$prnPrefillUrl = site_url('api/v1/inventory/logistics/inbound-deliveries/purchase-return-prefill');
$prnCreateUrl = site_url('api/v1/inventory/logistics/inbound-deliveries/purchase-return');
$procurementPrnUrl = site_url('procurement?module=purchase-returns');
?>
<div class="inb-page" id="inboundDeliveriesLogisticsPage" data-page="inbound-deliveries">
  <style>
    .inb-page,.inb-page *{box-sizing:border-box;}
    .inb-page{width:100%;max-width:100%;min-width:0;overflow-x:hidden;display:grid;gap:14px;color:var(--inv-text);}
    .inb-head{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;flex-wrap:wrap;}
    .inb-head-copy{min-width:0;flex:1 1 480px;}
    .inb-kicker{display:inline-flex;align-items:center;gap:7px;min-height:25px;padding:4px 9px;border:1px solid var(--inv-border);border-radius:var(--inv-radius-sm);background:var(--inv-surface);color:var(--inv-muted);font-size:11px;font-weight:650;text-transform:uppercase;letter-spacing:.035em;}
    .inb-kicker svg{width:14px;height:14px;}
    .inb-title{margin:8px 0 5px;font-size:24px;line-height:1.1;font-weight:650;letter-spacing:-.025em;color:var(--inv-text);}
    .inb-subtitle{margin:0;max-width:920px;color:var(--inv-muted);font-size:13px;font-weight:500;line-height:1.55;}
    .inb-actions{display:flex;align-items:center;justify-content:flex-end;gap:8px;flex-wrap:wrap;}
    .inb-btn{min-height:36px;border:1px solid var(--inv-border);border-radius:var(--inv-radius-sm);background:var(--inv-surface);color:var(--inv-text);font-size:12px;font-weight:650;padding:8px 11px;display:inline-flex;align-items:center;justify-content:center;gap:7px;cursor:pointer;text-decoration:none;white-space:nowrap;transition:background .16s ease,border-color .16s ease;}
    .inb-btn:hover{background:var(--inv-surface-soft);border-color:var(--inv-border-strong);}
    .inb-btn:disabled{opacity:.52;cursor:not-allowed;}
    .inb-btn svg{width:14px;height:14px;stroke-width:2;}
    .inb-btn-primary{background:var(--inv-primary);border-color:var(--inv-primary);color:var(--inv-surface);}
    .inb-btn-primary:hover{background:var(--inv-primary-hover);border-color:var(--inv-primary-hover);}
    .inb-btn-soft{background:var(--inv-primary-soft);color:var(--inv-text-soft);}
    .inb-btn-danger{background:var(--inv-red-soft);border-color:var(--inv-red-soft);color:var(--inv-red);}
    .inb-btn-ghost{background:transparent;}
    .inb-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;}
    .inb-kpi{min-width:0;border:1px solid var(--inv-border);background:var(--inv-surface);border-radius:var(--inv-radius-md);box-shadow:var(--inv-shadow-sm);padding:12px;display:flex;align-items:center;justify-content:space-between;gap:10px;}
    .inb-kpi.is-filter-active{border-color:var(--inv-primary);box-shadow:0 0 0 3px var(--inv-primary-soft);}
    .inb-kpi[data-kpi-filter]{cursor:pointer;}
    .inb-kpi>div:first-child{flex:1 1 auto;min-width:0;}
    .inb-kpi small{display:block;margin-bottom:6px;color:var(--inv-muted);font-size:10px;line-height:1.1;font-weight:650;text-transform:uppercase;letter-spacing:.035em;}
    .inb-kpi strong{display:block;color:var(--inv-text);font-size:20px;line-height:1;font-weight:650;}
    .inb-iconbox{width:34px;height:34px;border-radius:var(--inv-radius-md);display:grid;place-items:center;flex:0 0 auto;background:var(--inv-slate-soft);color:var(--inv-slate);}
    .inb-iconbox svg{width:16px;height:16px;}
    .inb-iconbox.blue{background:var(--inv-blue-soft);color:var(--inv-blue);}.inb-iconbox.emerald{background:var(--inv-emerald-soft);color:var(--inv-emerald);}.inb-iconbox.amber{background:var(--inv-amber-soft);color:var(--inv-amber);}.inb-iconbox.red{background:var(--inv-red-soft);color:var(--inv-red);}.inb-iconbox.violet{background:var(--inv-violet-soft);color:var(--inv-violet);}.inb-iconbox.cyan{background:var(--inv-cyan-soft);color:var(--inv-cyan);}
    .inb-panel{border:1px solid var(--inv-border);background:var(--inv-surface);border-radius:var(--inv-radius-md);box-shadow:var(--inv-shadow-sm);overflow:hidden;min-width:0;}
    .inb-panel-head{padding:13px 15px;border-bottom:1px solid var(--inv-border);display:flex;align-items:flex-start;justify-content:space-between;gap:10px;}
    .inb-panel-title{margin:0;font-size:15px;font-weight:650;}
    .inb-panel-sub{margin:4px 0 0;color:var(--inv-muted);font-size:12px;line-height:1.45;}
    .inb-filters{padding:12px 15px;border-bottom:1px solid var(--inv-border);background:var(--inv-surface-soft);display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:8px;}
    .inb-filters .wide{grid-column:1/-1;}
    .inb-input,.inb-select,.inb-textarea{width:100%;min-width:0;border:1px solid var(--inv-control-border);background:var(--inv-surface);color:var(--inv-text);border-radius:var(--inv-radius-sm);min-height:36px;padding:8px 10px;font-size:12px;font-weight:550;outline:none;}
    .inb-textarea{min-height:72px;resize:vertical;}
    .inb-input:focus,.inb-select:focus,.inb-textarea:focus{border-color:var(--inv-blue);box-shadow:0 0 0 3px var(--inv-blue-soft);}
    .inb-list{display:grid;gap:10px;padding:12px;}
    .inb-pagination{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:12px 14px;border-top:1px solid var(--inv-border);color:var(--inv-muted);font-size:12px;font-weight:550;}
    .inb-pager-actions{display:flex;gap:8px;flex-wrap:wrap;}
    .inb-card{width:100%;min-width:0;border:1px solid var(--inv-border);background:var(--inv-surface);border-radius:var(--inv-radius-md);padding:12px;cursor:pointer;transition:border-color .16s ease,background .16s ease;}
    .inb-card:hover{background:var(--inv-surface-soft);border-color:var(--inv-border-strong);}
    .inb-card.is-selected{border-color:var(--inv-primary);box-shadow:0 0 0 3px var(--inv-primary-soft);}
    .inb-card-top{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;}
    .inb-card-main{min-width:0;flex:1;}
    .inb-card-no{margin:0;font-size:13px;font-weight:650;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
    .inb-card-meta{margin-top:4px;color:var(--inv-muted);font-size:11px;display:flex;flex-wrap:wrap;gap:8px;}
    .inb-card-grid{margin-top:10px;display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;}
    .inb-mini{border:1px solid var(--inv-border);background:var(--inv-surface-soft);border-radius:var(--inv-radius-sm);padding:7px 8px;min-width:0;}
    .inb-mini small{display:block;color:var(--inv-muted);font-size:10px;text-transform:uppercase;font-weight:650;margin-bottom:3px;}
    .inb-mini strong{display:block;font-size:11px;font-weight:650;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
    .inb-card-foot{margin-top:10px;display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;}
    .inb-pill{display:inline-flex;align-items:center;justify-content:center;gap:5px;min-height:24px;padding:3px 8px;border-radius:var(--inv-radius-sm);border:1px solid var(--inv-border);background:var(--inv-surface-soft);color:var(--inv-muted);font-size:10px;font-weight:650;white-space:nowrap;}
    .inb-pill-expected,.inb-pill-expected_today{background:var(--inv-blue-soft);border-color:var(--inv-blue-soft);color:var(--inv-blue);}
    .inb-pill-arrived,.inb-pill-gate_in{background:var(--inv-amber-soft);border-color:var(--inv-amber-soft);color:var(--inv-amber);}
    .inb-pill-checking,.inb-pill-partially_received{background:var(--inv-violet-soft);border-color:var(--inv-violet-soft);color:var(--inv-violet);}
    .inb-pill-received,.inb-pill-stock_in_completed,.inb-pill-paid{background:var(--inv-emerald-soft);border-color:var(--inv-emerald-soft);color:var(--inv-emerald);}
    .inb-pill-rejected,.inb-pill-cancelled,.inb-pill-exception,.inb-pill-receiving_exception{background:var(--inv-red-soft);border-color:var(--inv-red-soft);color:var(--inv-red);}
    .inb-pill-pending_finance,.inb-pill-not_requested,.inb-pill-sent_to_finance{background:var(--inv-slate-soft);border-color:var(--inv-slate-soft);color:var(--inv-slate);}
    .inb-empty{padding:18px;border:1px dashed var(--inv-border-strong);border-radius:var(--inv-radius-md);background:var(--inv-surface-soft);text-align:center;color:var(--inv-muted);font-size:12px;font-weight:550;line-height:1.5;}
    #inboundDeliveriesLogisticsPage .inb-drawer-backdrop{display:none!important;}
    #inboundDeliveriesLogisticsPage .inb-workspace{display:none;width:100%;min-width:0;border:1px solid var(--inv-border);border-radius:var(--inv-radius-md);background:var(--inv-surface);box-shadow:var(--inv-shadow-sm);overflow:hidden;grid-template-rows:auto auto 1fr;min-height:min(72vh,calc(100vh - 180px));}
    #inboundDeliveriesLogisticsPage.is-workspace-open .inb-workspace{display:grid;}
    #inboundDeliveriesLogisticsPage.is-workspace-open [data-inb-list-shell]{display:none;}
    #inboundDeliveriesLogisticsPage .inb-workspace .inb-drawer-head{padding:14px 16px;border-bottom:1px solid var(--inv-border);flex:0 0 auto;}
    #inboundDeliveriesLogisticsPage .inb-workspace .inb-drawer-title{margin-top:10px;}
    #inboundDeliveriesLogisticsPage .inb-workspace .inb-drawer-body{flex:1;min-height:0;overflow-y:auto;overflow-x:hidden;padding:14px 16px;}
    #inboundDeliveriesLogisticsPage .inb-workspace .inb-table{min-width:1080px;}
    #inboundDeliveriesLogisticsPage .inb-recv-combo{width:min(148px,100%);min-height:30px;}
    #inboundDeliveriesLogisticsPage .inb-drawer-head-top{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;}
    #inboundDeliveriesLogisticsPage .inb-drawer-title{margin:0;font-size:17px;font-weight:650;color:var(--inv-text);}
    #inboundDeliveriesLogisticsPage .inb-drawer-chips{margin-top:8px;display:flex;flex-wrap:wrap;gap:6px;}
    #inboundDeliveriesLogisticsPage .inb-drawer-next{margin-top:8px;padding:8px 10px;border:1px solid var(--inv-border);border-radius:var(--inv-radius-sm);background:var(--inv-primary-soft);font-size:11px;font-weight:650;color:var(--inv-text);}
    #inboundDeliveriesLogisticsPage .inb-tabs{display:flex;gap:4px;padding:8px 12px;border-bottom:1px solid var(--inv-border);overflow-x:auto;flex:0 0 auto;background:var(--inv-surface-soft);}
    #inboundDeliveriesLogisticsPage .inb-tabs::-webkit-scrollbar{height:4px;}
    #inboundDeliveriesLogisticsPage .inb-tab{min-height:32px;padding:6px 10px;border:1px solid var(--inv-border);border-radius:var(--inv-radius-sm);background:var(--inv-surface);color:var(--inv-muted);font-size:11px;font-weight:650;white-space:nowrap;cursor:pointer;}
    #inboundDeliveriesLogisticsPage .inb-tab.is-active{background:var(--inv-primary-soft);border-color:var(--inv-primary);color:var(--inv-text);}
    #inboundDeliveriesLogisticsPage .inb-drawer-sub{margin:4px 0 0;color:var(--inv-muted);font-size:12px;line-height:1.45;}
    #inboundDeliveriesLogisticsPage .inb-drawer-body{flex:1;min-height:0;overflow-y:auto;overflow-x:hidden;padding:14px 16px;}
    #inboundDeliveriesLogisticsPage .inb-tab-panel{display:none;}
    #inboundDeliveriesLogisticsPage .inb-tab-panel.is-active{display:block;}
    #inboundDeliveriesLogisticsPage .inb-kv{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;}
    #inboundDeliveriesLogisticsPage .inb-kv-item{min-width:0;border:1px solid var(--inv-border);border-radius:var(--inv-radius-sm);background:var(--inv-surface);padding:8px 9px;}
    #inboundDeliveriesLogisticsPage .inb-kv-item small{display:block;color:var(--inv-muted);font-size:10px;text-transform:uppercase;font-weight:650;margin-bottom:3px;}
    #inboundDeliveriesLogisticsPage .inb-kv-item strong{display:block;font-size:12px;font-weight:650;word-break:break-word;color:var(--inv-text);}
    #inboundDeliveriesLogisticsPage .inb-kv-item span{display:block;margin-top:2px;color:var(--inv-muted);font-size:11px;}
    #inboundDeliveriesLogisticsPage .inb-timeline{display:grid;gap:6px;}
    #inboundDeliveriesLogisticsPage .inb-tl-step{display:grid;grid-template-columns:auto 1fr auto;gap:8px;align-items:center;padding:7px 8px;border:1px solid var(--inv-border);border-radius:var(--inv-radius-sm);background:var(--inv-surface);font-size:11px;color:var(--inv-text);}
    #inboundDeliveriesLogisticsPage .inb-tl-dot{width:22px;height:22px;border-radius:var(--inv-radius-sm);display:grid;place-items:center;border:1px solid var(--inv-border);color:var(--inv-muted);font-size:10px;font-weight:650;}
    #inboundDeliveriesLogisticsPage .inb-tl-step.is-done .inb-tl-dot{background:var(--inv-emerald-soft);border-color:var(--inv-emerald-soft);color:var(--inv-emerald);}
    #inboundDeliveriesLogisticsPage .inb-tl-step.is-current .inb-tl-dot{background:var(--inv-blue-soft);border-color:var(--inv-blue-soft);color:var(--inv-blue);}
    #inboundDeliveriesLogisticsPage .inb-tl-step.is-blocked .inb-tl-dot{background:var(--inv-red-soft);border-color:var(--inv-red-soft);color:var(--inv-red);}
    #inboundDeliveriesLogisticsPage .inb-table-wrap{width:100%;overflow-x:auto;border:1px solid var(--inv-border);border-radius:var(--inv-radius-md);}
    #inboundDeliveriesLogisticsPage .inb-table{width:100%;min-width:0;border-collapse:collapse;background:var(--inv-surface);table-layout:auto;}
    #inboundDeliveriesLogisticsPage .inb-table th,#inboundDeliveriesLogisticsPage .inb-table td{padding:9px 10px;border-bottom:1px solid var(--inv-border);text-align:left;font-size:11px;vertical-align:middle;color:var(--inv-text);}
    #inboundDeliveriesLogisticsPage .inb-table th{background:var(--inv-surface-soft);color:var(--inv-muted);font-size:10px;font-weight:650;text-transform:uppercase;}
    #inboundDeliveriesLogisticsPage .inb-table tr:last-child td{border-bottom:0;}
    #inboundDeliveriesLogisticsPage .inb-num{text-align:right;font-variant-numeric:tabular-nums;}
    #inboundDeliveriesLogisticsPage .inb-recv-input{width:68px;min-height:30px;border:1px solid var(--inv-border);border-radius:var(--inv-radius-sm);padding:4px 6px;font-size:11px;background:var(--inv-surface);color:var(--inv-text);}
    #inboundDeliveriesLogisticsPage .inb-action-row{display:flex;flex-wrap:wrap;gap:7px;}
    #inboundDeliveriesLogisticsPage .inb-activity{display:grid;gap:6px;}
    #inboundDeliveriesLogisticsPage .inb-activity-item{display:flex;justify-content:space-between;gap:10px;padding:7px 8px;border:1px solid var(--inv-border);border-radius:var(--inv-radius-sm);background:var(--inv-surface);font-size:11px;color:var(--inv-text);}
    #inboundDeliveriesLogisticsPage .inb-modal-backdrop{position:fixed;inset:0;z-index:1800;background:color-mix(in srgb,var(--inv-text) 42%,transparent);display:none;align-items:center;justify-content:center;padding:18px;}
    #inboundDeliveriesLogisticsPage .inb-modal-backdrop.show{display:flex;}
    .inb-modal{width:min(760px,100%);max-height:min(780px,calc(100vh - 28px));border:1px solid var(--inv-border);border-radius:var(--inv-radius-md);background:var(--inv-surface);box-shadow:var(--inv-shadow-md);display:flex;flex-direction:column;overflow:hidden;}
    .inb-modal-head{padding:15px;border-bottom:1px solid var(--inv-border);display:flex;align-items:flex-start;justify-content:space-between;gap:12px;}
    .inb-modal-title{margin:0;font-size:17px;font-weight:650;}
    .inb-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:11px;}
    .inb-field{display:grid;gap:6px;min-width:0;}
    .inb-field-wide{grid-column:1/-1;}
    .inb-label{font-size:12px;font-weight:650;color:var(--inv-text-soft);}
    .inb-help{display:block;color:var(--inv-muted);font-size:11px;line-height:1.4;}
    .inb-modal-body{padding:15px;overflow:auto;}
    .inb-toast{position:fixed;right:18px;bottom:18px;z-index:2200;max-width:min(420px,calc(100vw - 36px));padding:11px 13px;border-radius:var(--inv-radius-md);background:var(--inv-text);color:var(--inv-surface);box-shadow:var(--inv-shadow-md);font-size:12px;font-weight:650;opacity:0;transform:translateY(10px);pointer-events:none;transition:opacity .18s ease,transform .18s ease;}
    .inb-toast.show{opacity:1;transform:translateY(0);}.inb-toast.bad{background:var(--inv-red);}.inb-toast.warn{background:var(--inv-amber);}

    .inb-file-link{display:inline-flex;align-items:center;justify-content:center;min-height:30px;padding:6px 9px;border:1px solid var(--inv-border);border-radius:var(--inv-radius-sm);background:var(--inv-surface);color:var(--inv-primary);font-size:11px;font-weight:650;text-decoration:none;}
    .inb-file-link:hover{background:var(--inv-primary-soft);}
    .inb-diagnostic{border:1px solid var(--inv-amber-soft);background:var(--inv-amber-soft);color:var(--inv-text);border-radius:var(--inv-radius-sm);padding:10px;font-size:12px;line-height:1.45;}
    #inboundDeliveriesLogisticsPage .inb-line-note{margin-top:4px;color:var(--inv-amber);font-size:10px;font-weight:650;line-height:1.35;}
    #inboundDeliveriesLogisticsPage .inb-mt{margin-top:10px;}
    #inboundDeliveriesLogisticsPage .inb-mb{margin-bottom:10px;}
    #inboundDeliveriesLogisticsPage .inb-recv-select{min-height:30px;font-size:10px;}
    #inboundDeliveriesLogisticsPage .inb-recv-text{width:72px;min-height:30px;border:1px solid var(--inv-control-border);border-radius:var(--inv-radius-sm);padding:4px 6px;font-size:11px;background:var(--inv-surface);color:var(--inv-text);}
    #inboundDeliveriesLogisticsPage .inb-recv-input.is-editable,#inboundDeliveriesLogisticsPage .inb-recv-text.is-editable{border-color:var(--inv-primary);background:var(--inv-primary-soft);}
    #inboundDeliveriesLogisticsPage .inb-recv-row-complete td{background:color-mix(in srgb,var(--inv-emerald-soft) 35%,var(--inv-surface));}
    #inboundDeliveriesLogisticsPage .inb-recv-row-complete .inb-recv-done-note{margin-top:4px;color:var(--inv-emerald);font-size:10px;font-weight:650;line-height:1.35;}
    #inboundDeliveriesLogisticsPage .inb-table th.inb-col-compact,#inboundDeliveriesLogisticsPage .inb-table td.inb-col-compact{white-space:nowrap;}
    #inboundDeliveriesLogisticsPage .inb-flow-steps{display:flex;flex-wrap:wrap;gap:6px;margin-top:10px;}
    #inboundDeliveriesLogisticsPage .inb-flow-step{display:inline-flex;align-items:center;gap:6px;min-height:28px;padding:4px 10px;border:1px solid var(--inv-border);border-radius:var(--inv-radius-sm);background:var(--inv-surface);font-size:10px;font-weight:650;color:var(--inv-muted);}
    #inboundDeliveriesLogisticsPage .inb-flow-step.is-done{border-color:var(--inv-emerald-soft);background:var(--inv-emerald-soft);color:var(--inv-emerald);}
    #inboundDeliveriesLogisticsPage .inb-flow-step.is-current{border-color:var(--inv-primary);background:var(--inv-primary-soft);color:var(--inv-text);}
    #inboundDeliveriesLogisticsPage .inb-flow-step a{color:inherit;text-decoration:none;}
    #inboundDeliveriesLogisticsPage .inb-prn-banner{margin-bottom:10px;padding:10px 12px;border:1px solid var(--inv-blue-soft);border-radius:var(--inv-radius-sm);background:var(--inv-blue-soft);font-size:11px;font-weight:550;line-height:1.45;color:var(--inv-text);}
    #inboundDeliveriesLogisticsPage .inb-action-primary{display:flex;flex-wrap:wrap;gap:8px;margin-top:10px;align-items:flex-start;}
    #inboundDeliveriesLogisticsPage .inb-more-actions{margin-top:10px;border:1px solid var(--inv-border);border-radius:var(--inv-radius-sm);background:var(--inv-surface-soft);padding:8px 10px;}
    #inboundDeliveriesLogisticsPage .inb-more-actions summary{cursor:pointer;font-size:11px;font-weight:650;color:var(--inv-muted);list-style:none;}
    #inboundDeliveriesLogisticsPage .inb-more-actions summary::-webkit-details-marker{display:none;}
    #inboundDeliveriesLogisticsPage .inb-more-actions .inb-action-row{margin-top:8px;}
    #inboundDeliveriesLogisticsPage .inb-drawer-feedback{margin-bottom:10px;padding:8px 10px;border:1px solid var(--inv-border);border-radius:var(--inv-radius-sm);background:var(--inv-surface-soft);font-size:11px;font-weight:650;color:var(--inv-text);}
    #inboundDeliveriesLogisticsPage .inb-drawer-feedback.is-warn{border-color:var(--inv-amber-soft);background:var(--inv-amber-soft);}
    #inboundDeliveriesLogisticsPage .inb-drawer-feedback.is-ok{border-color:var(--inv-emerald-soft);background:var(--inv-emerald-soft);}
    #inboundDeliveriesLogisticsPage .inb-drawer-feedback.is-busy{border-color:var(--inv-blue-soft);background:var(--inv-blue-soft);}
    #inboundDeliveriesLogisticsPage .inb-doc-grid{display:grid;gap:8px;}
    #inboundDeliveriesLogisticsPage .inb-doc-card{border:1px solid var(--inv-border);border-radius:var(--inv-radius-md);background:var(--inv-surface);padding:10px;display:grid;gap:6px;}
    #inboundDeliveriesLogisticsPage .inb-doc-card-head{display:flex;align-items:center;justify-content:space-between;gap:8px;}
    #inboundDeliveriesLogisticsPage .inb-doc-card-head strong{font-size:12px;font-weight:650;}
    #inboundDeliveriesLogisticsPage .inb-exc-card{border:1px solid var(--inv-border);border-radius:var(--inv-radius-md);background:var(--inv-surface);padding:10px;display:grid;gap:6px;}
    #inboundDeliveriesLogisticsPage .inb-action-hint{flex:1 1 100%;font-size:10px;color:var(--inv-muted);line-height:1.4;}
    #inboundDeliveriesLogisticsPage .inb-btn-wrap{display:flex;flex-direction:column;gap:3px;align-items:flex-start;}
    #inboundDeliveriesLogisticsPage .inb-btn-wrap small{font-size:10px;color:var(--inv-muted);line-height:1.3;max-width:220px;}
    #inboundDeliveriesLogisticsPage .inb-inv-card{border:1px solid var(--inv-border);border-radius:var(--inv-radius-md);background:var(--inv-surface);padding:10px;margin-bottom:8px;}

    @media (max-width:1280px){.inb-kpis{grid-template-columns:repeat(3,minmax(0,1fr));}.inb-filters{grid-template-columns:repeat(2,minmax(0,1fr));}.inb-card-grid{grid-template-columns:repeat(2,minmax(0,1fr));}}
    @media (max-width:760px){.inb-kpis{grid-template-columns:1fr 1fr;}.inb-filters,.inb-form-grid,#inboundDeliveriesLogisticsPage .inb-kv,.inb-card-grid{grid-template-columns:1fr;}.inb-head{align-items:stretch;}.inb-actions{justify-content:flex-start;}.inb-title{font-size:21px;}}


    /* Inbound deliveries redesign: full-width register + contextual drawer. */
    #inboundDeliveriesLogisticsPage [hidden]{display:none!important;}
    html.inb-drawer-lock,html.inb-drawer-lock body{overflow:hidden!important;}
    #inboundDeliveriesLogisticsPage{font-family:var(--inv-font);gap:12px;}
    #inboundDeliveriesLogisticsPage [data-inb-list-shell]{display:grid;gap:12px;min-width:0;}
    #inboundDeliveriesLogisticsPage .inb-hero{border:1px solid var(--inv-border);border-radius:var(--inv-radius-md);background:var(--inv-surface);box-shadow:var(--inv-shadow-sm);padding:16px 18px;min-width:0;}
    #inboundDeliveriesLogisticsPage .inb-kicker{border:0;background:var(--inv-primary-soft);color:var(--inv-primary);padding:4px 8px;}
    #inboundDeliveriesLogisticsPage .inb-title{font-size:22px;font-weight:650;margin:7px 0 4px;}
    #inboundDeliveriesLogisticsPage .inb-subtitle{max-width:820px;font-size:12px;line-height:1.5;}
    #inboundDeliveriesLogisticsPage .inb-actions{align-self:center;}
    #inboundDeliveriesLogisticsPage .inb-btn{font-weight:600;border-radius:var(--inv-radius-sm);}
    #inboundDeliveriesLogisticsPage .inb-icon-btn{width:32px;height:32px;min-height:32px;padding:0;}
    #inboundDeliveriesLogisticsPage .inb-kpis{grid-template-columns:repeat(5,minmax(0,1fr));gap:8px;}
    #inboundDeliveriesLogisticsPage .inb-kpi{padding:10px 11px;box-shadow:none;min-height:68px;}
    #inboundDeliveriesLogisticsPage .inb-kpi small{font-size:9px;font-weight:600;margin-bottom:5px;}
    #inboundDeliveriesLogisticsPage .inb-kpi strong{font-size:18px;font-weight:650;}
    #inboundDeliveriesLogisticsPage .inb-iconbox{width:30px;height:30px;border-radius:var(--inv-radius-sm);}
    #inboundDeliveriesLogisticsPage .inb-register-panel{min-height:clamp(520px,calc(100dvh - 300px),760px);display:grid;grid-template-rows:auto auto minmax(0,1fr) auto;}
    #inboundDeliveriesLogisticsPage .inb-panel-head{padding:12px 14px;align-items:center;}
    #inboundDeliveriesLogisticsPage .inb-panel-title{font-size:14px;font-weight:650;}
    #inboundDeliveriesLogisticsPage .inb-filters{padding:11px 14px;display:grid;grid-template-columns:1fr;gap:10px;background:var(--inv-surface-soft);}
    #inboundDeliveriesLogisticsPage .inb-filter-field{display:grid;gap:5px;min-width:0;}
    #inboundDeliveriesLogisticsPage .inb-filter-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;min-width:0;}
    #inboundDeliveriesLogisticsPage .inb-filter-grid-secondary{grid-template-columns:repeat(2,minmax(0,1fr));padding-top:8px;}
    #inboundDeliveriesLogisticsPage .inb-search-control{position:relative;display:block;min-width:0;}
    #inboundDeliveriesLogisticsPage .inb-search-control>svg{position:absolute;left:10px;top:50%;width:14px;height:14px;transform:translateY(-50%);color:var(--inv-muted);pointer-events:none;}
    #inboundDeliveriesLogisticsPage .inb-search-control .inb-input{padding-left:32px;}
    #inboundDeliveriesLogisticsPage .inb-label{font-size:10px;font-weight:600;color:var(--inv-muted);text-transform:uppercase;letter-spacing:.025em;}
    #inboundDeliveriesLogisticsPage .inb-input,#inboundDeliveriesLogisticsPage .inb-select,#inboundDeliveriesLogisticsPage .inb-textarea{font-size:12px;font-weight:500;border-radius:var(--inv-radius-sm);}
    #inboundDeliveriesLogisticsPage .inb-advanced-filters{border-top:1px solid var(--inv-border);padding-top:8px;}
    #inboundDeliveriesLogisticsPage .inb-advanced-filters summary{display:inline-flex;align-items:center;gap:6px;color:var(--inv-muted);font-size:11px;font-weight:600;cursor:pointer;list-style:none;}
    #inboundDeliveriesLogisticsPage .inb-advanced-filters summary::-webkit-details-marker{display:none;}
    #inboundDeliveriesLogisticsPage .inb-advanced-filters summary svg{width:13px;height:13px;}
    #inboundDeliveriesLogisticsPage .inb-list{padding:0;min-height:0;overflow:hidden;}
    #inboundDeliveriesLogisticsPage .inb-register-scroll{height:100%;max-height:clamp(360px,calc(100dvh - 430px),560px);overflow:auto;scrollbar-width:thin;scrollbar-color:var(--inv-border-strong) transparent;}
    #inboundDeliveriesLogisticsPage .inb-register-scroll::-webkit-scrollbar,#inboundDeliveriesLogisticsPage .inb-drawer-body::-webkit-scrollbar,#inboundDeliveriesLogisticsPage .inb-tabs::-webkit-scrollbar,#inboundDeliveriesLogisticsPage .inb-table-wrap::-webkit-scrollbar{width:6px;height:6px;}
    #inboundDeliveriesLogisticsPage .inb-register-scroll::-webkit-scrollbar-track,#inboundDeliveriesLogisticsPage .inb-drawer-body::-webkit-scrollbar-track,#inboundDeliveriesLogisticsPage .inb-tabs::-webkit-scrollbar-track,#inboundDeliveriesLogisticsPage .inb-table-wrap::-webkit-scrollbar-track{background:transparent;}
    #inboundDeliveriesLogisticsPage .inb-register-scroll::-webkit-scrollbar-thumb,#inboundDeliveriesLogisticsPage .inb-drawer-body::-webkit-scrollbar-thumb,#inboundDeliveriesLogisticsPage .inb-tabs::-webkit-scrollbar-thumb,#inboundDeliveriesLogisticsPage .inb-table-wrap::-webkit-scrollbar-thumb{background:var(--inv-border-strong);border-radius:var(--inv-radius-sm);}
    #inboundDeliveriesLogisticsPage .inb-register-table{width:100%;min-width:1020px;border-collapse:separate;border-spacing:0;background:var(--inv-surface);}
    #inboundDeliveriesLogisticsPage .inb-register-table th{position:sticky;top:0;z-index:2;padding:9px 11px;border-bottom:1px solid var(--inv-border);background:var(--inv-surface-soft);color:var(--inv-muted);font-size:9px;font-weight:600;text-align:left;text-transform:uppercase;letter-spacing:.025em;white-space:nowrap;}
    #inboundDeliveriesLogisticsPage .inb-register-table td{padding:10px 11px;border-bottom:1px solid var(--inv-border);font-size:11px;color:var(--inv-text);vertical-align:middle;}
    #inboundDeliveriesLogisticsPage .inb-register-row{cursor:pointer;outline:none;transition:background .16s ease;}
    #inboundDeliveriesLogisticsPage .inb-register-row:hover,#inboundDeliveriesLogisticsPage .inb-register-row:focus{background:var(--inv-surface-soft);}
    #inboundDeliveriesLogisticsPage .inb-register-row.is-selected{background:var(--inv-primary-soft);}
    #inboundDeliveriesLogisticsPage .inb-register-row:last-child td{border-bottom:0;}
    #inboundDeliveriesLogisticsPage .inb-primary-cell,#inboundDeliveriesLogisticsPage .inb-date-cell{display:grid;gap:3px;min-width:0;}
    #inboundDeliveriesLogisticsPage .inb-primary-cell strong,#inboundDeliveriesLogisticsPage .inb-date-cell strong{font-size:11px;font-weight:650;color:var(--inv-text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:220px;}
    #inboundDeliveriesLogisticsPage .inb-primary-cell span,#inboundDeliveriesLogisticsPage .inb-date-cell span{font-size:10px;color:var(--inv-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:240px;}
    #inboundDeliveriesLogisticsPage .inb-next-action{display:block;max-width:220px;font-size:10px;color:var(--inv-text-soft);line-height:1.35;}
    #inboundDeliveriesLogisticsPage .inb-row-action{text-align:right;width:46px;}
    #inboundDeliveriesLogisticsPage .inb-register-empty{margin:14px;min-height:280px;display:grid;place-items:center;align-content:center;gap:7px;}
    #inboundDeliveriesLogisticsPage .inb-register-empty svg{width:28px;height:28px;color:var(--inv-muted);}
    #inboundDeliveriesLogisticsPage .inb-register-empty strong{font-size:13px;font-weight:650;color:var(--inv-text);}
    #inboundDeliveriesLogisticsPage .inb-register-empty span{font-size:11px;color:var(--inv-muted);}
    #inboundDeliveriesLogisticsPage .inb-pagination{min-height:50px;}
    #inboundDeliveriesLogisticsPage .inb-drawer-backdrop{display:block!important;position:fixed;inset:0;z-index:1890;background:color-mix(in srgb,var(--inv-text) 35%,transparent);opacity:0;visibility:hidden;pointer-events:none;transition:opacity .18s ease,visibility .18s ease;}
    #inboundDeliveriesLogisticsPage.is-workspace-open .inb-drawer-backdrop{opacity:1;visibility:visible;pointer-events:auto;}
    #inboundDeliveriesLogisticsPage .inb-workspace{display:grid;position:fixed;top:0;right:0;bottom:0;z-index:1900;width:min(880px,calc(100vw - 48px));min-height:0;border:0;border-left:1px solid var(--inv-border);border-radius:0;background:var(--inv-surface);box-shadow:var(--inv-shadow-md);grid-template-rows:auto auto minmax(0,1fr);transform:translateX(100%);visibility:hidden;transition:transform .2s ease,visibility .2s ease;overflow:hidden;}
    #inboundDeliveriesLogisticsPage.is-workspace-open .inb-workspace{display:grid;transform:translateX(0);visibility:visible;}
    #inboundDeliveriesLogisticsPage.is-workspace-open [data-inb-list-shell]{display:grid;}
    #inboundDeliveriesLogisticsPage .inb-drawer-head{padding:15px 16px 12px;border-bottom:1px solid var(--inv-border);background:var(--inv-surface);}
    #inboundDeliveriesLogisticsPage .inb-drawer-head-top{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;}
    #inboundDeliveriesLogisticsPage .inb-drawer-copy{min-width:0;}
    #inboundDeliveriesLogisticsPage .inb-drawer-eyebrow{display:block;margin-bottom:4px;color:var(--inv-muted);font-size:9px;font-weight:600;text-transform:uppercase;letter-spacing:.04em;}
    #inboundDeliveriesLogisticsPage .inb-drawer-title{margin:0;font-size:18px;font-weight:650;color:var(--inv-text);}
    #inboundDeliveriesLogisticsPage .inb-drawer-sub{margin:4px 0 0;color:var(--inv-muted);font-size:11px;line-height:1.4;}
    #inboundDeliveriesLogisticsPage .inb-drawer-close{flex:0 0 auto;width:34px;height:34px;min-height:34px;padding:0;}
    #inboundDeliveriesLogisticsPage .inb-drawer-next{margin-top:9px;padding:8px 10px;border:1px solid var(--inv-border);border-radius:var(--inv-radius-sm);background:var(--inv-primary-soft);font-size:11px;font-weight:600;color:var(--inv-text);}
    #inboundDeliveriesLogisticsPage .inb-tabs{display:flex;gap:4px;padding:8px 12px;border-bottom:1px solid var(--inv-border);background:var(--inv-surface-soft);overflow-x:auto;scrollbar-width:thin;}
    #inboundDeliveriesLogisticsPage .inb-tab{min-height:32px;padding:6px 10px;border:1px solid transparent;border-radius:var(--inv-radius-sm);background:transparent;color:var(--inv-muted);font-size:10px;font-weight:600;white-space:nowrap;cursor:pointer;}
    #inboundDeliveriesLogisticsPage .inb-tab:hover{background:var(--inv-surface);color:var(--inv-text);}
    #inboundDeliveriesLogisticsPage .inb-tab.is-active{border-color:var(--inv-border);background:var(--inv-surface);color:var(--inv-primary);box-shadow:var(--inv-shadow-sm);}
    #inboundDeliveriesLogisticsPage .inb-drawer-body{min-height:0;overflow-y:auto;overflow-x:hidden;padding:14px 16px 24px;scrollbar-width:thin;scrollbar-color:var(--inv-border-strong) transparent;}
    #inboundDeliveriesLogisticsPage .inb-tab-panel{display:none;min-width:0;}
    #inboundDeliveriesLogisticsPage .inb-tab-panel.is-active{display:block;}
    #inboundDeliveriesLogisticsPage .inb-kv{grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;}
    #inboundDeliveriesLogisticsPage .inb-kv-item{padding:9px 10px;background:var(--inv-surface-soft);}
    #inboundDeliveriesLogisticsPage .inb-table-wrap{overflow:auto;scrollbar-width:thin;scrollbar-color:var(--inv-border-strong) transparent;}
    #inboundDeliveriesLogisticsPage .inb-action-primary{position:sticky;bottom:0;z-index:3;margin:12px -16px -24px;padding:10px 16px 14px;border-top:1px solid var(--inv-border);background:var(--inv-surface);box-shadow:var(--inv-shadow-sm);}
    #inboundDeliveriesLogisticsPage .inb-more-actions{margin-bottom:14px;}
    #inboundDeliveriesLogisticsPage .inb-diagnostic-open-prn{border-color:var(--inv-amber);}
    #inboundDeliveriesLogisticsPage .inb-flow-step{border-radius:var(--inv-radius-sm);font-weight:600;}
    #inboundDeliveriesLogisticsPage .inb-modal-backdrop{background:color-mix(in srgb,var(--inv-text) 42%,transparent);}
    #inboundDeliveriesLogisticsPage .inb-modal{border-radius:var(--inv-radius-md);}
    #inboundDeliveriesLogisticsPage .inb-sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0;}

    @media (max-width:1280px){
      #inboundDeliveriesLogisticsPage .inb-kpis{grid-template-columns:repeat(3,minmax(0,1fr));}
      #inboundDeliveriesLogisticsPage .inb-filter-grid{grid-template-columns:repeat(2,minmax(0,1fr));}
      #inboundDeliveriesLogisticsPage .inb-kv{grid-template-columns:repeat(2,minmax(0,1fr));}
    }
    @media (max-width:760px){
      #inboundDeliveriesLogisticsPage .inb-hero{padding:14px;}
      #inboundDeliveriesLogisticsPage .inb-head{align-items:stretch;}
      #inboundDeliveriesLogisticsPage .inb-actions{justify-content:flex-start;}
      #inboundDeliveriesLogisticsPage .inb-kpis{grid-template-columns:repeat(2,minmax(0,1fr));}
      #inboundDeliveriesLogisticsPage .inb-filter-grid,#inboundDeliveriesLogisticsPage .inb-filter-grid-secondary,#inboundDeliveriesLogisticsPage .inb-form-grid,#inboundDeliveriesLogisticsPage .inb-kv{grid-template-columns:1fr;}
      #inboundDeliveriesLogisticsPage .inb-workspace{width:100vw;}
      #inboundDeliveriesLogisticsPage .inb-drawer-body{padding:12px 12px 22px;}
      #inboundDeliveriesLogisticsPage .inb-action-primary{margin-left:-12px;margin-right:-12px;margin-bottom:-22px;padding-left:12px;padding-right:12px;}
    }

  </style>

  <div data-inb-list-shell>
    <section class="inb-hero" aria-labelledby="inboundPageTitle">
      <header class="inb-head">
        <div class="inb-head-copy">
          <span class="inb-kicker"><i data-lucide="package-plus"></i> Logistics</span>
          <h1 class="inb-title" id="inboundPageTitle">Inbound Deliveries</h1>
          <p class="inb-subtitle">Review expected deliveries, inspect quantities, record exceptions, and send accepted stock to controlled putaway destinations.</p>
        </div>
        <div class="inb-actions">
          <button class="inb-btn" type="button" data-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
          <button class="inb-btn" type="button" data-export><i data-lucide="download"></i> Export</button>
          <button class="inb-btn inb-btn-primary" type="button" data-open-inbound-modal><i data-lucide="plus"></i> Manual Inbound</button>
        </div>
      </header>
    </section>

    <div class="inb-kpis" aria-label="Inbound summary">
      <article class="inb-kpi" data-kpi-filter="all"><div><small>Total Deliveries</small><strong data-kpi-total>0</strong></div><span class="inb-iconbox"><i data-lucide="inbox"></i></span></article>
      <article class="inb-kpi" data-kpi-filter="today"><div><small>Expected Today</small><strong data-kpi-today>0</strong></div><span class="inb-iconbox blue"><i data-lucide="calendar-clock"></i></span></article>
      <article class="inb-kpi" data-kpi-filter="checking"><div><small>Receiving Now</small><strong data-kpi-checking>0</strong></div><span class="inb-iconbox violet"><i data-lucide="clipboard-check"></i></span></article>
      <article class="inb-kpi" data-kpi-filter="partial"><div><small>Partially Received</small><strong data-kpi-partial>0</strong></div><span class="inb-iconbox amber"><i data-lucide="package-minus"></i></span></article>
      <article class="inb-kpi" data-kpi-filter="exception"><div><small>Returns / Exceptions</small><strong data-kpi-exception>0</strong></div><span class="inb-iconbox red"><i data-lucide="undo-2"></i></span></article>
    </div>

    <article class="inb-panel inb-register-panel">
      <div class="inb-panel-head">
        <div>
          <h2 class="inb-panel-title">Delivery register</h2>
          <p class="inb-panel-sub">Open a delivery to inspect items, create putaway work, or handle rejected and damaged quantities.</p>
        </div>
        <span class="inb-pill" data-scope-label>All branches</span>
      </div>

      <div class="inb-filters">
        <label class="inb-filter-field inb-filter-search">
          <span class="inb-label">Search deliveries</span>
          <span class="inb-search-control"><i data-lucide="search"></i><input class="inb-input" data-filter-search placeholder="Inbound no, PO, request, vendor, vehicle, invoice or item"></span>
        </label>
        <div class="inb-filter-grid">
          <label class="inb-filter-field"><span class="inb-label">Status</span><select class="inb-select" data-filter-status><option value="all">All statuses</option></select></label>
          <label class="inb-filter-field"><span class="inb-label">Vendor</span><select class="inb-select" data-filter-vendor><option value="0">All vendors</option></select></label>
          <label class="inb-filter-field"><span class="inb-label">Branch</span><select class="inb-select" data-filter-branch><option value="0">All branches</option></select></label>
          <label class="inb-filter-field"><span class="inb-label">Delivery date</span><input class="inb-input" type="date" data-filter-date></label>
        </div>
        <details class="inb-advanced-filters">
          <summary><i data-lucide="sliders-horizontal"></i> More filters</summary>
          <div class="inb-filter-grid inb-filter-grid-secondary">
            <label class="inb-filter-field"><span class="inb-label">Invoice status</span><select class="inb-select" data-filter-invoice><option value="all">All invoice statuses</option></select></label>
            <label class="inb-filter-field"><span class="inb-label">Payment status</span><select class="inb-select" data-filter-payment><option value="all">All payment statuses</option></select></label>
          </div>
        </details>
      </div>

      <div class="inb-list" data-inbound-list>
        <div class="inb-empty">Loading inbound deliveries...</div>
      </div>
      <div class="inb-pagination" data-inbound-pagination hidden>
        <span data-inbound-page-note>Showing 0 inbound deliveries</span>
        <div class="inb-pager-actions">
          <button class="inb-btn inb-btn-soft" type="button" data-inbound-prev>Previous</button>
          <button class="inb-btn inb-btn-soft" type="button" data-inbound-next>Next</button>
        </div>
      </div>
    </article>
  </div>

  <div class="inb-drawer-backdrop" data-drawer-backdrop aria-hidden="true"></div>

  <aside class="inb-workspace" data-drawer aria-hidden="true" aria-labelledby="inboundDrawerTitle">
    <div class="inb-drawer-head">
      <div class="inb-drawer-head-top">
        <div class="inb-drawer-copy">
          <span class="inb-drawer-eyebrow">Inbound delivery</span>
          <h2 class="inb-drawer-title" id="inboundDrawerTitle" data-dr-title>Inbound detail</h2>
          <p class="inb-drawer-sub" data-dr-subtitle>Select an inbound delivery</p>
          <div class="inb-drawer-chips" data-dr-chips></div>
        </div>
        <button class="inb-btn inb-btn-ghost inb-drawer-close" type="button" data-close-drawer aria-label="Close inbound details"><i data-lucide="x"></i></button>
      </div>
      <div class="inb-drawer-next" data-dr-next-action hidden>Next action</div>
      <div class="inb-flow-steps" data-dr-flow-steps hidden></div>
    </div>

    <div class="inb-tabs" data-drawer-tabs role="tablist" aria-label="Inbound delivery sections">
      <button class="inb-tab is-active" type="button" data-tab="overview" role="tab">Overview</button>
      <button class="inb-tab" type="button" data-tab="items" role="tab">Items &amp; Receiving</button>
      <button class="inb-tab" type="button" data-tab="exceptions" role="tab">Returns &amp; Resolution</button>
      <button class="inb-tab" type="button" data-tab="documents" role="tab">Documents</button>
      <button class="inb-tab" type="button" data-tab="timeline" role="tab">Timeline</button>
      <button class="inb-tab" type="button" data-tab="invoice" role="tab">Invoice &amp; Payment</button>
    </div>

    <div class="inb-drawer-body" data-drawer-body>
      <div class="inb-drawer-feedback" data-drawer-feedback hidden></div>
      <div class="inb-tab-panel is-active" data-tab-panel="overview"><div class="inb-empty">Open an inbound delivery from the register.</div></div>
      <div class="inb-tab-panel" data-tab-panel="items"></div>
      <div class="inb-tab-panel" data-tab-panel="exceptions"></div>
      <div class="inb-tab-panel" data-tab-panel="documents"></div>
      <div class="inb-tab-panel" data-tab-panel="timeline"></div>
      <div class="inb-tab-panel" data-tab-panel="invoice"></div>
    </div>
  </aside>

  <div class="inb-modal-backdrop" data-inbound-modal>
    <div class="inb-modal">
      <div class="inb-modal-head">
        <div>
          <h2 class="inb-modal-title">Create inbound delivery</h2>
          <p class="inb-panel-sub">Choose vendor delivery when vendor brings goods. Choose company pickup when your vehicle collects from vendor.</p>
        </div>
        <button class="inb-btn inb-btn-ghost" type="button" data-close-modal><i data-lucide="x"></i></button>
      </div>
      <div class="inb-modal-body">
        <div class="inb-form-grid">
          <label class="inb-field"><span class="inb-label">Delivery Date</span><input class="inb-input" type="date" data-form-date></label>
          <label class="inb-field"><span class="inb-label">Mode</span><select class="inb-select" data-form-reference-type><option value="vendor_delivery">Vendor Delivery</option><option value="our_pickup">Company Pickup</option><option value="stock_transfer_in">Transfer Receiving</option><option value="replacement_receipt">Vendor Replacement</option><option value="return_receipt">Return Receiving</option></select></label>
          <label class="inb-field"><span class="inb-label">Branch</span><select class="inb-select" data-form-branch><option value="">Current branch</option></select></label>
          <label class="inb-field"><span class="inb-label">Warehouse</span><select class="inb-select" data-form-warehouse><option value="">Select warehouse</option></select></label>
          <label class="inb-field"><span class="inb-label">Receiving location</span><select class="inb-select" data-form-receiving-location><option value="">Select receiving staging</option></select></label>
          <label class="inb-field"><span class="inb-label">Source Module</span><select class="inb-select" data-form-source><option value="procurement">Procurement</option><option value="inventory">Inventory Transfer</option><option value="manual">Manual</option></select></label>
          <label class="inb-field"><span class="inb-label">Vendor / Source ID</span><input class="inb-input" data-form-vendor-id placeholder="Optional vendor id"></label>
          <label class="inb-field"><span class="inb-label">Reference ID</span><input class="inb-input" data-form-reference-id placeholder="PO / request / transfer id"></label>
          <label class="inb-field"><span class="inb-label">Vehicle No</span><input class="inb-input" data-form-vehicle placeholder="Vehicle number"></label>
          <label class="inb-field"><span class="inb-label">Driver Name</span><input class="inb-input" data-form-driver placeholder="Driver / courier"></label>
          <label class="inb-field"><span class="inb-label">Driver Phone</span><input class="inb-input" data-form-phone placeholder="Mobile no"></label>
          <label class="inb-field"><span class="inb-label">Initial Status</span><select class="inb-select" data-form-status><option value="expected">Expected</option><option value="arrived">Arrived at Gate</option><option value="checking">Checking</option></select></label>
          <div class="inb-field inb-field-wide"><button class="inb-btn inb-btn-primary" type="button" data-save-inbound><i data-lucide="save"></i> Save Inbound Delivery</button></div>
        </div>
      </div>
    </div>
  </div>

  <div class="inb-toast" data-toast></div>

  <script>
    (function(){
      'use strict';
      var root=document.getElementById('inboundDeliveriesLogisticsPage');
      if(!root||root.dataset.bound==='1')return;
      root.dataset.bound='1';
      var listUrl=<?= json_encode($listUrl) ?>;
      var detailUrl=<?= json_encode($detailUrl) ?>;
      var saveUrl=<?= json_encode($saveUrl) ?>;
      var statusUrl=<?= json_encode($statusUrl) ?>;
      var gatePassUrl=<?= json_encode($gatePassUrl) ?>;
      var postStockUrl=<?= json_encode($postStockUrl) ?>;
      var receivingLinesUrl=<?= json_encode($receivingLinesUrl) ?>;
      var putawayCreateUrl=<?= json_encode($putawayCreateUrl) ?>;
      var prnPrefillUrl=<?= json_encode($prnPrefillUrl) ?>;
      var prnCreateUrl=<?= json_encode($prnCreateUrl) ?>;
      var procurementPrnUrl=<?= json_encode($procurementPrnUrl) ?>;
      var state={rows:[],allRows:[],filteredRows:[],detail:null,selectedId:null,drawerOpen:false,activeTab:'overview',autoTabOnce:false,kpiFilter:'',busy:false,prnRouteReady:true,page:1,perPage:10,filters:{logistics_branch_id:'0',status:'all',payment:'all',invoice:'all',vendor_id:'0',delivery_date:'',search:''},dropdowns:{branches:[],statuses:['all','expected','arrived','checking','received','rejected','cancelled'],payment_statuses:['all','not_requested','pending_finance','paid','advance_paid','final_pending'],invoice_statuses:['all','not_received','final_received','sent_to_finance','paid'],vendors:[]}};
      function isPrnReplacementInbound(inbound){
        var rt=String((inbound&&inbound.reference_type)||'').toLowerCase();
        return rt==='prn_replacement'||rt==='replacement_receipt';
      }
      function resolveAutoTab(d){
        if(!d)return 'overview';
        var inbound=d.inbound||{};
        var na=String(inbound.next_action||'').toLowerCase();
        if(isPrnReplacementInbound(inbound))return 'items';
        if(na.indexOf('receive')!==-1||na.indexOf('stock-in')!==-1||na.indexOf('stock in')!==-1||na.indexOf('gate in')!==-1)return 'items';
        if(['checking','arrived'].indexOf(String(inbound.inbound_status||''))!==-1)return 'items';
        return state.activeTab||'overview';
      }
      function buildPrnFlowSteps(inbound,d){
        if(!isPrnReplacementInbound(inbound))return '';
        var st=String(inbound.inbound_status||'');
        var stock=stockDone(inbound);
        var hasGate=!!inbound.gate_pass_no||['arrived','checking','received'].indexOf(st)!==-1;
        var items=asArray((d&&d.items)||[]);
        var hasAccept=items.some(function(it){return Number(it.current_accepted_qty||0)>0;});
        var prnId=Number(inbound.reference_id||0);
        var prnLink=procurementPrnUrl+(prnId>0?('&return_id='+prnId):'');
        var steps=[
          {label:'1. Gate in',done:hasGate,current:!hasGate&&st==='expected'},
          {label:'2. Enter qty',done:hasAccept,current:hasGate&&!hasAccept&&!stock},
          {label:'3. Post stock-in',done:stock,current:hasAccept&&!stock},
          {label:'4. Close PRN',done:stock,current:stock,href:prnLink}
        ];
        return steps.map(function(s){
          var cls='inb-flow-step'+(s.done?' is-done':'')+(s.current&&!s.done?' is-current':'');
          if(s.href&&s.current)return '<a class="'+cls+'" href="'+esc(s.href)+'" target="_blank" rel="noopener">'+esc(s.label)+' →</a>';
          return '<span class="'+cls+'">'+esc(s.label)+'</span>';
        }).join('');
      }
      function qs(sel){return root.querySelector(sel);}
      function qsa(sel){return Array.prototype.slice.call(root.querySelectorAll(sel));}
      function drawerQsa(sel){var dr=qs('[data-drawer]');return dr?Array.prototype.slice.call(dr.querySelectorAll(sel)):[];}
      function asArray(v){if(Array.isArray(v))return v;if(v&&typeof v==='object')return Object.keys(v).sort(function(a,b){return Number(a)-Number(b);}).map(function(k){return v[k];});return [];}
      function pillClass(v){return String(v||'neutral').toLowerCase().replace(/[^a-z0-9_-]+/g,'_');}
      function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c];});}
      function nice(v){return String(v||'').replace(/_/g,' ').replace(/\b\w/g,function(c){return c.toUpperCase();});}
      function qty(v){return Number(v||0).toLocaleString('en-IN');}
      function money(v){return '₹'+Number(v||0).toLocaleString('en-IN',{maximumFractionDigits:0});}
      function today(){return new Date().toISOString().slice(0,10);}
      function withContext(url){var params=new URLSearchParams(window.location.search||'');params.delete('page');var query=params.toString();return url+(query?(url.indexOf('?')===-1?'?':'&')+query:'');}
      function buildQuery(url){var params=new URLSearchParams(window.location.search||'');params.delete('page');params.set('logistics_branch_id',state.filters.logistics_branch_id||'0');params.set('status',state.filters.status||'all');params.set('search',state.filters.search||'');return url+(url.indexOf('?')===-1?'?':'&')+params.toString();}
      function requestJson(url,opts){return fetch(url,opts||{}).then(function(r){return r.json().catch(function(){return {};}).then(function(j){if(!r.ok||j.success===false){throw new Error(j.message||('Request failed '+r.status));}return j;});});}
      function toast(msg,tone){var el=qs('[data-toast]');if(!el)return;el.className='inb-toast show '+(tone||'ok');el.textContent=msg;clearTimeout(toast.t);toast.t=setTimeout(function(){el.className='inb-toast';},4200);}
      function setOptions(sel,rows,valueKey,labelKey,firstLabel,selected){if(!sel)return;sel.innerHTML='';if(firstLabel!==null){var o0=document.createElement('option');o0.value=firstLabel==='All vendors'||firstLabel==='All branches'?'0':'all';o0.textContent=firstLabel;sel.appendChild(o0);}(rows||[]).forEach(function(r){var x=document.createElement('option');x.value=String(r[valueKey]);x.textContent=r[labelKey]||r.label||r[valueKey];if(String(selected)===String(x.value))x.selected=true;sel.appendChild(x);});}
      function pill(cls,text){return '<span class="inb-pill inb-pill-'+esc(pillClass(cls))+'">'+esc(text)+'</span>';}
      function fillDropdowns(){
        setOptions(qs('[data-filter-branch]'),(state.dropdowns.branches||[]).filter(function(b){return Number(b.id)>=0;}),'id','branch_name','All branches',state.filters.logistics_branch_id);
        setOptions(qs('[data-form-branch]'),(state.dropdowns.branches||[]).filter(function(b){return Number(b.id)>0;}),'id','branch_name','Current branch','');
        var st=qs('[data-filter-status]');if(st){st.innerHTML='';(state.dropdowns.statuses||[]).forEach(function(x){var o=document.createElement('option');o.value=x;o.textContent=x==='all'?'All statuses':nice(x);if(x===state.filters.status)o.selected=true;st.appendChild(o);});}
        var inv=qs('[data-filter-invoice]');if(inv){inv.innerHTML='';(state.dropdowns.invoice_statuses||['all']).forEach(function(x){var o=document.createElement('option');o.value=x;o.textContent=x==='all'?'All invoice status':nice(x);if(x===state.filters.invoice)o.selected=true;inv.appendChild(o);});}
        var pay=qs('[data-filter-payment]');if(pay){pay.innerHTML='';(state.dropdowns.payment_statuses||['all']).forEach(function(x){var o=document.createElement('option');o.value=x;o.textContent=x==='all'?'All payment status':nice(x);if(x===state.filters.payment)o.selected=true;pay.appendChild(o);});}
        var dte=qs('[data-filter-date]');if(dte&&state.filters.delivery_date)dte.value=state.filters.delivery_date;
        var ven=qs('[data-filter-vendor]');if(ven){ven.innerHTML='<option value="0">All vendors</option>';(state.dropdowns.vendors||[]).filter(function(v){return Number(v.id)>0;}).forEach(function(v){var o=document.createElement('option');o.value=String(v.id);o.textContent=v.vendor_name||('Vendor #'+v.id);if(String(state.filters.vendor_id)===o.value)o.selected=true;ven.appendChild(o);});}
        fillInboundAssignmentOptions();
      }
      function replaceOptions(select,rows,label,selected){if(!select)return;select.innerHTML='<option value="">'+esc(label)+'</option>';rows.forEach(function(row){var option=document.createElement('option');option.value=String(row.id);option.textContent=row.label;if(String(selected||'')===option.value)option.selected=true;select.appendChild(option);});}
      function fillInboundAssignmentOptions(){
        var branchId=Number((qs('[data-form-branch]')||{}).value||0);
        var warehouseSelect=qs('[data-form-warehouse]');var selectedWarehouse=warehouseSelect?warehouseSelect.value:'';
        var warehouses=(state.dropdowns.warehouses||[]).filter(function(w){return !branchId||Number(w.branch_id||0)===branchId;}).map(function(w){return {id:w.id,label:(w.warehouse_code?String(w.warehouse_code)+' · ':'')+String(w.warehouse_name||'Warehouse')};});
        replaceOptions(warehouseSelect,warehouses,'Select warehouse',selectedWarehouse);
        var warehouseId=Number((warehouseSelect||{}).value||0);var receivingSelect=qs('[data-form-receiving-location]');var selectedReceiving=receivingSelect?receivingSelect.value:'';
        var receiving=(state.dropdowns.receiving_locations||[]).filter(function(l){return warehouseId&&Number(l.warehouse_id||0)===warehouseId;}).map(function(l){return {id:l.id,label:(l.location_code?String(l.location_code)+' · ':'')+String(l.location_name||'Receiving staging')};});
        replaceOptions(receivingSelect,receiving,'Select receiving staging',selectedReceiving);
      }
      function cardOf(row){return row.list_card||{};}
      function matchesKpiFilter(r,kpi){
        if(!kpi||kpi==='all')return true;
        var c=cardOf(r);var st=String(r.inbound_status||'');
        if(kpi==='today')return String(r.delivery_date||c.expected_date||'')===today();
        if(kpi==='gate')return ['expected','arrived'].indexOf(st)!==-1&&!r.gate_pass_no;
        if(kpi==='checking')return st==='checking';
        if(kpi==='partial')return st==='checking';
        if(kpi==='stockin')return !!r.stock_in_posted||st==='received';
        if(kpi==='exception')return ['rejected','cancelled'].indexOf(st)!==-1;
        if(kpi==='payment'){var p=String(c.payment_status||'');return p!==''&&['paid','not_requested'].indexOf(p)===-1;}
        return true;
      }
      function applyClientFilters(rows){
        var vendor=state.filters.vendor_id||'0';var payment=state.filters.payment||'all';var invoice=state.filters.invoice||'all';var date=state.filters.delivery_date||'';
        return (rows||[]).filter(function(r){
          var c=cardOf(r);
          if(vendor!=='0'&&vendor!=='all'){if(String(c.vendor_id||r.vendor_id||'')!==String(vendor))return false;}
          if(payment!=='all'&&String(c.payment_status||'')!==payment)return false;
          if(invoice!=='all'&&String(c.invoice_status||'')!==invoice)return false;
          if(date&&(String(r.delivery_date||c.expected_date||'')!==date))return false;
          if(!matchesKpiFilter(r,state.kpiFilter))return false;
          var q=(state.filters.search||'').toLowerCase();
          if(q){var hay=[r.delivery_no,c.po_no,c.request_no,c.vendor_name,r.vehicle_no,c.invoice_status,c.challan_ref].join(' ').toLowerCase();if(hay.indexOf(q)===-1)return false;}
          return true;
        });
      }
      function updateKpis(summary){
        summary=summary||{};
        var setKpi=function(sel,val){var el=root.querySelector(sel);if(el)el.textContent=qty(val);};
        setKpi('[data-kpi-total]',summary.total_inbound||state.allRows.length);
        setKpi('[data-kpi-today]',summary.expected_today||0);
        setKpi('[data-kpi-gate]',summary.gate_in_pending||0);
        setKpi('[data-kpi-checking]',summary.checking_in_progress||summary.checking||0);
        setKpi('[data-kpi-partial]',summary.partially_received||0);
        setKpi('[data-kpi-stockin]',summary.stock_in_completed||summary.received||0);
        setKpi('[data-kpi-exception]',summary.exceptions_prn||0);
        setKpi('[data-kpi-payment]',summary.payment_pending||0);
        qsa('[data-kpi-filter]').forEach(function(el){el.classList.toggle('is-filter-active',state.kpiFilter&&el.getAttribute('data-kpi-filter')===state.kpiFilter);});
      }
      function applyInboundPagination(){
        var filtered=applyClientFilters(state.allRows);
        state.filteredRows=filtered;
        var totalPages=Math.max(1,Math.ceil(filtered.length/state.perPage));
        if(state.page>totalPages)state.page=totalPages;
        var start=(state.page-1)*state.perPage;
        state.rows=filtered.slice(start,start+state.perPage);
      }
      function updateInboundPaginationUi(){
        var filtered=state.filteredRows||[];
        var total=filtered.length;
        var totalPages=Math.max(1,Math.ceil(total/state.perPage));
        var start=total>0?((state.page-1)*state.perPage)+1:0;
        var end=total>0?Math.min(state.page*state.perPage,total):0;
        var note=qs('[data-inbound-page-note]');
        var bar=qs('[data-inbound-pagination]');
        var prev=qs('[data-inbound-prev]');
        var next=qs('[data-inbound-next]');
        if(note)note.textContent=total>0?('Showing '+start+'-'+end+' of '+total+' inbound deliveries · Page '+state.page+' of '+totalPages):'No inbound deliveries match the current filters';
        if(bar)bar.hidden=total<=0;
        if(prev)prev.disabled=state.page<=1;
        if(next)next.disabled=state.page>=totalPages;
      }
      function renderList(){
        var list=qs('[data-inbound-list]');if(!list)return;
        applyInboundPagination();
        var rows=state.rows;
        if(!rows.length){
          list.innerHTML='<div class="inb-empty inb-register-empty"><i data-lucide="package-search"></i><strong>No inbound deliveries found</strong><span>Adjust the filters or create an authorised manual inbound.</span></div>';
          updateInboundPaginationUi();
          if(window.lucide&&window.lucide.createIcons)window.lucide.createIcons();
          return;
        }
        var body=rows.map(function(r){
          var c=cardOf(r);var selected=String(state.selectedId)===String(r.id);
          var source=r.source_label||nice(r.reference_type||r.source_module||'Inbound');
          var destination=r.warehouse_name||r.branch_name||'—';
          var reference=[c.po_no||'',c.request_no||''].filter(Boolean).join(' · ')||'No source reference';
          var transport=c.vehicle_ref||c.challan_ref||r.vehicle_no||'—';
          var stockState=c.stock_status||((r.stock_in_posted)?'stock_in_completed':'not_posted');
          return '<tr class="inb-register-row '+(selected?'is-selected':'')+'" data-id="'+esc(r.id)+'" data-view-details tabindex="0">'
            +'<td><div class="inb-primary-cell"><strong>'+esc(c.inbound_no||r.delivery_no||'Inbound')+'</strong><span>'+esc(source)+'</span></div></td>'
            +'<td><div class="inb-primary-cell"><strong>'+esc(c.vendor_name||'Vendor not linked')+'</strong><span>'+esc(reference)+'</span></div></td>'
            +'<td><div class="inb-primary-cell"><strong>'+esc(destination)+'</strong><span>'+esc(transport)+'</span></div></td>'
            +'<td><div class="inb-date-cell"><strong>'+esc(c.expected_date||r.delivery_date||'—')+'</strong><span>Expected / delivery date</span></div></td>'
            +'<td>'+pill(c.receiving_status||r.inbound_status||'expected',nice(c.receiving_status||r.inbound_status||'expected'))+'</td>'
            +'<td>'+pill(stockState,nice(stockState))+'</td>'
            +'<td><span class="inb-next-action">'+esc(c.next_action||'View details')+'</span></td>'
            +'<td class="inb-row-action"><button class="inb-btn inb-btn-soft inb-icon-btn" type="button" data-view-details data-id="'+esc(r.id)+'" aria-label="Open '+esc(c.inbound_no||r.delivery_no||'inbound')+'"><i data-lucide="chevron-right"></i></button></td>'
            +'</tr>';
        }).join('');
        list.innerHTML='<div class="inb-register-scroll"><table class="inb-register-table"><thead><tr><th>Inbound</th><th>Vendor &amp; source</th><th>Destination &amp; transport</th><th>Date</th><th>Receiving</th><th>Stock</th><th>Next action</th><th><span class="inb-sr-only">Open</span></th></tr></thead><tbody>'+body+'</tbody></table></div>';
        updateInboundPaginationUi();
        if(window.lucide&&window.lucide.createIcons)window.lucide.createIcons();
      }
      function workspaceUrl(id){
        var url=new URL(window.location.href);
        if(id)url.searchParams.set('inbound_id',String(id));
        else url.searchParams.delete('inbound_id');
        var next=url.pathname+(url.search?'?'+url.searchParams.toString():'')+url.hash;
        window.history.replaceState({},'',next);
      }
      function openDrawer(id,tab){
        state.selectedId=id;state.drawerOpen=true;state.autoTabOnce=!tab;
        state.activeTab=tab||state.activeTab||'overview';
        if(root)root.classList.add('is-workspace-open');
        document.documentElement.classList.add('inb-drawer-lock');
        var backdrop=qs('[data-drawer-backdrop]');if(backdrop)backdrop.setAttribute('aria-hidden','false');
        workspaceUrl(id);
        var drawer=qs('[data-drawer]');
        if(drawer){drawer.setAttribute('aria-hidden','false');}
        switchTab(state.activeTab);
        renderList();
        loadDetail(id);
      }
      function closeDrawer(){
        state.drawerOpen=false;
        if(root)root.classList.remove('is-workspace-open');
        document.documentElement.classList.remove('inb-drawer-lock');
        var backdrop=qs('[data-drawer-backdrop]');if(backdrop)backdrop.setAttribute('aria-hidden','true');
        workspaceUrl(null);
        var drawer=qs('[data-drawer]');
        if(drawer){drawer.setAttribute('aria-hidden','true');}
      }
      function switchTab(tab){
        state.activeTab=tab||'overview';
        qsa('[data-tab]').forEach(function(el){el.classList.toggle('is-active',el.getAttribute('data-tab')===state.activeTab);});
        qsa('[data-tab-panel]').forEach(function(el){el.classList.toggle('is-active',el.getAttribute('data-tab-panel')===state.activeTab);});
      }
      function kv(label,value,sub){return '<div class="inb-kv-item"><small>'+esc(label)+'</small><strong>'+esc(value||'—')+'</strong>'+(sub?'<span>'+esc(sub)+'</span>':'')+'</div>';}
      function panelHtml(tab,html){var el=qs('[data-tab-panel="'+tab+'"]');if(el)el.innerHTML=html;}
      function drawerFeedback(msg,tone){var el=qs('[data-drawer-feedback]');if(!el)return;el.hidden=!msg;el.className='inb-drawer-feedback'+(tone?' is-'+tone:'');el.textContent=msg||'';}
      function setBusy(flag,msg){state.busy=!!flag;drawerFeedback(msg||(flag?'Working...':''),flag?'busy':'');drawerQsa('button').forEach(function(b){if(!b.matches('[data-tab]')&&!b.matches('[data-close-drawer]'))b.disabled=!!flag||b.hasAttribute('data-force-disabled');});}
      function excBlock(d){var ex=d.exceptions||{};return {has:!!ex.has_exception,lines:Array.isArray(ex.line_exceptions)?ex.line_exceptions:[],prn:!!ex.prn_available,guidance:ex.guidance||'',hold:!!ex.inbound_hold};}
      function stockDone(inbound){return !!(inbound.stock_in_posted)||String(inbound.stock_status||'')==='stock_in_completed';}
      function invoiceFileLink(x){
        var url=x.attachment_url||'';
        var st=String(x.attachment_status||'');
        if(st==='available'&&url)return '<a class="inb-file-link" href="'+esc(url)+'" target="_blank" rel="noopener">View Invoice File</a>';
        if(st==='stored_not_accessible')return '<span class="inb-help">'+esc(x.attachment_message||'Invoice file path exists but cannot be opened from browser.')+'</span>';
        if(x.attachment_path||x.invoice_no)return '<span class="inb-help">'+esc(x.attachment_message||'No invoice file uploaded.')+'</span>';
        return '<span class="inb-help">No invoice file uploaded.</span>';
      }
      function invoiceCard(x){
        var pay=nice(x.finance_payment_status||x.payment_status||'');
        return '<div class="inb-inv-card"><div class="inb-kv">'+kv('Invoice No',x.invoice_no)+kv('Invoice Type',nice(x.invoice_type))+kv('Invoice Date',x.invoice_date)+kv('Invoice Amount',money(x.invoice_amount))+kv('Tax Amount',money(x.tax_amount))+kv('Total Amount',money(x.total_amount||x.invoice_amount))+kv('Document Quality',nice(x.document_quality))+kv('Verification',nice(x.verification_status))+kv('Finance Send',nice(x.finance_send_status))+kv('Payment Status',pay)+(x.attachment_file_name?kv('File Name',x.attachment_file_name):'')+'</div>'+invoiceFileLink(x)+'</div>';
      }
      function docStatusPill(st){
        var map={available:'available',missing:'missing',not_enabled:'not enabled',stored_not_accessible:'stored not accessible'};
        return pill(st||'missing',map[st]||nice(st||'missing'));
      }
      function locationInput(it,editable,locations){
        var val=it.location_code||it.storage_location||'';
        var locId=Number(it.storage_location_id||0);
        if(!editable)return esc(val||'—');
        if(locations&&locations.length){
          var opts=locations.map(function(loc){
            var label=[loc.location_code,loc.location_name,loc.bin_name].filter(Boolean).join(' · ');
            return '<option value="'+esc(loc.id)+'" data-location-code="'+esc(loc.location_code||'')+'"'+(Number(loc.id)===locId?' selected':'')+'>'+esc(label||loc.location_code)+'</option>';
          }).join('');
          return '<select class="inb-select inb-recv-select is-editable inb-recv-combo" data-recv-field="storage_location_id"><option value="">Select storage destination</option>'+opts+'</select>';
        }
        var listId='loc-list-'+String(it.item_id||it.item_code||'row');
        return '<input class="inb-recv-text is-editable inb-recv-combo" type="text" data-recv-field="location_code" value="'+esc(val)+'" placeholder="Storage destination">';
      }
      function batchInput(it,editable,itemBatches){
        var val=it.batch_no||'';
        if(!editable)return esc(val||'—');
        var batches=(itemBatches&&(itemBatches[it.item_id]||itemBatches[String(it.item_id)]))||[];
        if(batches.length||it.batch_tracking_enabled){
          var listId='batch-list-'+String(it.item_id||it.item_code||'row');
          var opts=batches.map(function(b){
            var label=b.batch_no+(b.expiry_date?(' · exp '+b.expiry_date):'');
            return '<option value="'+esc(b.batch_no)+'">'+esc(label)+'</option>';
          }).join('');
          return '<input class="inb-recv-text is-editable inb-recv-combo" type="text" list="'+listId+'" data-recv-field="batch_no" value="'+esc(val)+'" placeholder="Select or type batch"><datalist id="'+listId+'">'+opts+'</datalist>';
        }
        return recvInput('batch_no',val,editable);
      }
      function updateReceivingActionButtons(){
        if(!state.detail||state.activeTab!=='items')return;
        var inbound=state.detail.inbound||{};var items=asArray(state.detail.items);
        var lines=collectReceivingLines();var err=validateReceivingLines(lines,false);
        var hasAccepted=lines.some(function(x){return Number(x.accepted_qty||0)>0;});
        var hasReject=lines.some(function(x){return Number(x.rejected_qty||0)+Number(x.damaged_qty||0)>0;});
        var allMapped=lines.filter(function(x){return Number(x.accepted_qty||0)>0;}).every(function(x){return Number(x.item_id||0)>0;});
        drawerQsa('[data-post-stock-in]').forEach(function(btn){var dis=!hasAccepted||!allMapped;btn.disabled=dis||state.busy;if(dis)btn.setAttribute('data-force-disabled','1');else btn.removeAttribute('data-force-disabled');});
        drawerQsa('[data-create-putaway]').forEach(function(btn){var dis=!hasAccepted||!allMapped;btn.disabled=dis||state.busy;if(dis)btn.setAttribute('data-force-disabled','1');else btn.removeAttribute('data-force-disabled');});
        drawerQsa('[data-raise-prn]').forEach(function(btn){var dis=!hasReject||!state.prnRouteReady;btn.disabled=dis||state.busy;if(dis)btn.setAttribute('data-force-disabled','1');else btn.removeAttribute('data-force-disabled');});
        if(err)drawerFeedback(err,'warn');else if(state.busy)drawerFeedback('Working...','busy');else drawerFeedback('','');
      }
      function renderTabOverview(d){
        var inbound=d.inbound||{};var po=d.po||{};var vendor=d.vendor||{};var req=d.request||{};var diag=d.diagnostics||d.po_resolution||{};
        var poLinked=!!(po&&po.po_id);
        var html='<div class="inb-kv">'+kv('Inbound No',inbound.delivery_no)+kv('PO No',po.po_number)+kv('Original Request No',req.request_no)+kv('Vendor Name',vendor.vendor_name)+kv('Vendor Contact',vendor.contact_person,vendor.phone)+kv('Branch',inbound.branch_name||po.branch_name)+kv('Warehouse',inbound.warehouse_name)+kv('Delivery Location',po.delivery_location||inbound.delivery_location)+kv('Expected Date',inbound.delivery_date||po.expected_delivery_date)+kv('Actual Gate-In Date',inbound.gate_in_date||inbound.arrived_at||inbound.checked_in_at)+kv('Receiving Status',nice(inbound.receiving_status_label||inbound.inbound_status))+kv('Stock-In Status',nice(inbound.stock_status_label||inbound.stock_status))+kv('Invoice Status',nice(inbound.invoice_status_label||inbound.invoice_status))+kv('Payment Status',nice(inbound.payment_status_label||(d.payment&&d.payment.payment_status)))+'</div>';
        if(!poLinked||!asArray(d.items).length){
          html+='<div class="inb-diagnostic inb-mt"><strong>'+(poLinked?'PO linked but item rows are missing.':'PO link not resolved.')+'</strong><br>'+esc(diag.message||'Check source_module, reference_type, reference_id, and procurement PO mapping.')+'</div>';
          html+='<details class="inb-mt"><summary class="inb-help">Technical diagnostics</summary><div class="inb-kv inb-mt">'+kv('Source Module',diag.source_module||inbound.source_module)+kv('Reference Type',diag.reference_type||inbound.reference_type)+kv('Reference ID',diag.reference_id||inbound.reference_id)+kv('ERP Request ID',diag.erp_request_id||req.request_id)+kv('PO ID',diag.po_id||po.po_id)+kv('Vendor ID',diag.vendor_id||inbound.vendor_id)+kv('Resolve Reason',diag.resolve_reason)+'</div></details>';
        }
        panelHtml('overview',html);
      }
      function recvRemainingQty(it){
        var ordered=Number(it.ordered_qty||0);
        var accepted=Number(it.current_accepted_qty||it.accepted_qty||0);
        var rejected=Number(it.rejected_qty||0);
        var damaged=Number(it.damaged_qty||0);
        if(it.pending_qty!=null&&it.pending_qty!==''&&!isNaN(Number(it.pending_qty)))return Math.max(0,Number(it.pending_qty));
        return Math.max(0,ordered-accepted-rejected-damaged);
      }
      function recvLineComplete(pending){return Number(pending||0)<=0.0001;}
      function recvInput(field,val,editable){var isQty=field.indexOf('qty')!==-1;var cls=isQty?'inb-recv-input':'inb-recv-text';return editable?('<input class="'+cls+' is-editable" type="'+(isQty?'number':'text')+'" data-recv-field="'+field+'" value="'+esc(String(val==null?'':val))+'"'+(isQty?' min="0" step="0.001"':'')+'>') : (isQty?qty(val):esc(val||'—'));}
      function actionBtn(def,disabled){
        return '<div class="inb-btn-wrap"><button class="inb-btn'+(def.primary?' inb-btn-primary':'')+(def.danger?' inb-btn-danger':'')+'" type="button" '+def.attr+(disabled?' disabled data-force-disabled':'')+' title="'+esc(def.reason||'')+'"><i data-lucide="'+def.icon+'"></i> '+esc(def.label)+'</button>'+(disabled&&def.reason?'<small>'+esc(def.reason)+'</small>':'')+'</div>';
      }
      function buildReceivingActions(inbound,items,d){
        var isPrn=isPrnReplacementInbound(inbound);
        var st=String(inbound.inbound_status||'');var stock=stockDone(inbound);var hasItems=items.length>0;
        var lines=collectReceivingLines();var hasAccepted=lines.some(function(x){return Number(x.accepted_qty||0)>0;});
        var hasReject=lines.some(function(x){return Number(x.rejected_qty||0)+Number(x.damaged_qty||0)>0;});
        var allMapped=lines.filter(function(x){return Number(x.accepted_qty||0)>0;}).every(function(x){return Number(x.item_id||0)>0;});
        var defs=[
          {attr:'data-create-gate-pass',label:'Mark Gate In',icon:'shield-check',tier:'primary',show:st==='expected'&&!inbound.gate_pass_no,reason:st!=='expected'?'Only for expected deliveries.':(inbound.gate_pass_no?'Gate pass already created.':'')},
          {attr:'data-mark-checking',label:'Start Receiving Check',icon:'clipboard-check',tier:'secondary',show:hasItems&&(st==='expected'||st==='arrived')&&!isPrn,reason:!hasItems?'No PO items loaded.':'Only after gate-in or for arrived deliveries.'},
          {attr:'data-save-receiving',label:'Save Receiving Lines',icon:'save',tier:isPrn?'secondary':'primary',show:hasItems&&!stock,reason:!hasItems?'No PO items to save.':(stock?'Stock-in already completed.':'')},
          {attr:'data-mark-partial',label:'Mark Partially Received',icon:'package-minus',tier:'secondary',show:hasItems&&(st==='checking'||st==='arrived')&&!isPrn,reason:'Save receiving lines first, then mark partial.'},
          {attr:'data-create-putaway',label:'Create Putaway Task',icon:'route',tier:'primary',show:hasItems&&!stock&&!isPrn,reason:!hasAccepted?'Enter accepted quantity first.':(!allMapped?'Item not mapped to Inventory item master.':'')},
          {attr:'data-post-stock-in',label:'Post Replacement Stock-In',icon:'package-plus',tier:'primary',show:hasItems&&!stock&&isPrn,reason:!hasAccepted?'Enter accept-now quantity first.':(!allMapped?'Item not mapped to Inventory item master.':'')},
          {attr:'data-raise-prn',label:'Raise PRN',icon:'undo-2',danger:true,tier:'secondary',show:hasItems&&hasReject&&!isPrn,reason:!hasReject?'No rejected/damaged quantity found.':(!state.prnRouteReady?'PRN API route not configured.':'')}
        ];
        if(isPrn){
          if(st==='expected'&&!inbound.gate_pass_no){defs.forEach(function(def){if(def.attr==='data-create-gate-pass')def.tier='primary';else if(def.tier==='primary'&&def.attr!=='data-post-stock-in')def.tier='secondary';});}
          else if(['arrived','checking'].indexOf(st)!==-1){defs.forEach(function(def){if(def.attr==='data-post-stock-in')def.tier='primary';else if(def.attr==='data-save-receiving')def.tier='secondary';});}
        }
        var primary=[],secondary=[];
        defs.forEach(function(def){
          if(!def.show)return;
          var disabled=false;
          if(def.attr==='data-post-stock-in')disabled=!hasAccepted||!allMapped;
          if(def.attr==='data-create-putaway')disabled=!hasAccepted||!allMapped;
          if(def.attr==='data-raise-prn')disabled=!state.prnRouteReady;
          var html=actionBtn(def,disabled);
          if(def.tier==='primary')primary.push(html);else secondary.push(html);
        });
        var html='';
        if(secondary.length)html+='<details class="inb-more-actions"><summary>More actions</summary><div class="inb-action-row">'+secondary.join('')+'</div></details>';
        if(primary.length)html+='<div class="inb-action-primary">'+primary.join('')+'</div>';
        return html;
      }
      function renderTabItems(d){
        var inbound=d.inbound||{};var items=asArray(d.items);var locations=asArray(d.storage_locations);var itemBatches=d.item_batches||{};var st=String(inbound.inbound_status||'');var editable=['arrived','checking','expected'].indexOf(st)!==-1&&!stockDone(inbound);var isPrn=isPrnReplacementInbound(inbound);
        if(!items.length){panelHtml('items','<div class="inb-empty">No PO item details found for this inbound delivery.</div><p class="inb-help inb-mt">Check that the inbound reference points to the correct Procurement PO.</p>');return;}
        var reasonOpts=['damage','quality_reject','wrong_item','short_supply','excess','other'];
        var locLabel='Storage destination';
        var rows=items.map(function(it){
          var mapped=Number(it.item_id||0)>0;
          var pending=recvRemainingQty(it);
          var lineComplete=recvLineComplete(pending);
          var acceptVal=Number(it.current_accepted_qty||0);
          var rejectVal=Number(it.rejected_qty||0);
          var damagedVal=Number(it.damaged_qty||0);
          if(isPrn&&editable&&acceptVal<=0&&pending>0)acceptVal=pending;
          var note=!mapped?'<div class="inb-line-note">Not mapped to Inventory item master — stock-in blocked.</div>':'';
          if(editable&&lineComplete)note+='<div class="inb-recv-done-note">Quantities fully accounted — adjust if needed.</div>';
          var reasonSel=editable?('<select class="inb-select inb-recv-select is-editable" data-recv-field="reject_reason"><option value="">Reason</option>'+reasonOpts.map(function(r){return '<option value="'+r+'"'+(String(it.reject_reason||it.notes||'')===r?' selected':'')+'>'+nice(r)+'</option>';}).join('')+'</select>'):esc(nice(it.reject_reason||it.notes||'—'));
          var rowCls=editable&&lineComplete?' inb-recv-row-complete':'';
          var rowCompleteAttr=editable&&lineComplete?' data-recv-complete="1"':'';
          return '<tr class="'+rowCls.trim()+'" data-recv-row'+rowCompleteAttr+' data-item-id="'+esc(it.item_id)+'" data-item-code="'+esc(it.item_code)+'" data-item-name="'+esc(it.item_name)+'" data-ordered-qty="'+Number(it.ordered_qty||0)+'" data-pending-qty="'+pending+'" data-unit-cost="'+Number(it.unit_cost||0)+'"><td><strong>'+esc(it.item_name)+'</strong><br><span class="inb-help">'+esc(it.item_code||'—')+'</span>'+note+'</td><td class="inb-col-compact">'+esc(it.uom||'EA')+'</td><td class="inb-num inb-col-compact">'+qty(it.ordered_qty)+'</td><td class="inb-num inb-col-compact">'+qty(it.already_received_qty||it.received_qty)+'</td><td class="inb-num inb-col-compact">'+qty(pending)+'</td><td class="inb-num">'+recvInput('accepted_qty',acceptVal,editable)+'</td><td class="inb-num inb-col-compact">'+recvInput('rejected_qty',rejectVal,editable)+'</td><td class="inb-num inb-col-compact">'+recvInput('damaged_qty',damagedVal,editable)+'</td><td>'+reasonSel+'</td><td class="inb-col-compact">'+batchInput(it,editable,itemBatches)+'</td><td>'+locationInput(it,editable,locations)+'</td><td>'+recvInput('remarks',it.receiving_remarks||it.notes||'',editable)+'</td><td class="inb-col-compact">'+pill(it.receiving_status||'pending',nice(it.receiving_status||'pending'))+'</td></tr>';
        }).join('');
        var banner=isPrn?('<div class="inb-prn-banner"><strong>PRN replacement inbound.</strong> Enter quantities for <em>this delivery only</em> (accept now + rejected + damaged cannot exceed still-to-receive). Then save and post stock-in. No Finance settlement — close the PRN in Procurement when done.</div>'):'';
        var help=isPrn?'<p class="inb-help inb-mb">Accept now = quantity receiving on this delivery. Still-to-receive is the maximum you can enter.</p>':'<p class="inb-help inb-mb">Accepted stock remains in receiving staging until a putaway task is allocated and confirmed. Rejected/damaged quantities remain unavailable. Save receiving lines before creating putaway.</p>';
        panelHtml('items',banner+help+'<div class="inb-table-wrap"><table class="inb-table"><thead><tr><th>Item</th><th>UOM</th><th class="inb-num">Ordered</th><th class="inb-num">Prev. received</th><th class="inb-num">Still to receive</th><th class="inb-num">Accept now</th><th class="inb-num">Rejected</th><th class="inb-num">Damaged</th><th>Reason</th><th>Batch/Lot</th><th>'+esc(locLabel)+'</th><th>Remarks</th><th>Status</th></tr></thead><tbody>'+rows+'</tbody></table></div>'+buildReceivingActions(inbound,items,d));
        updateReceivingActionButtons();
      }
      function renderTabInvoice(d){
        var invoices=asArray(d.invoices);var inv=d.invoice||{};var pay=d.payment||{};
        var invBody=invoices.length?invoices.map(invoiceCard).join(''):(inv.invoice_no?invoiceCard(inv):'<div class="inb-empty">No vendor invoice recorded yet.</div>');
        var payStatus=String(pay.payment_status||'').toLowerCase();var payMsg='';
        if(!pay||!Object.keys(pay).length||payStatus===''||payStatus==='not_requested')payMsg='<div class="inb-empty">Payment not requested yet.</div>';
        else if(payStatus==='paid')payMsg='<div class="inb-diagnostic inb-mb">Paid with reference: '+esc(pay.payment_reference_no||pay.bank_reference||'—')+'</div>';
        else if(['pending_finance','approved_awaiting_bank','sent_to_bank','final_pending','advance_pending','partially_paid'].indexOf(payStatus)!==-1)payMsg='<div class="inb-diagnostic inb-mb">Waiting for Finance payment.</div>';
        var payBody=pay&&Object.keys(pay).length?('<div class="inb-kv">'+kv('Finance Approval',nice(pay.finance_approval_status))+kv('Payment Status',nice(pay.payment_status))+kv('Advance Paid Amount',money(pay.advance_paid_amount))+kv('Final Paid Amount',money(pay.final_paid_amount))+kv('Balance Payable',money(pay.balance_payable))+kv('Payment Date',pay.payment_date)+kv('Payment Reference No',pay.payment_reference_no)+kv('Bank/Cash Reference',pay.bank_reference||pay.payment_reference)+kv('Payment Advice Status',nice(pay.payment_advice_status||'not_generated'))+kv('Vendor Payment Receipt Sent',pay.vendor_payment_receipt_sent==='yes'?'Yes':'No')+kv('Receipt Sent At',pay.vendor_payment_mail_sent_at||'—')+'</div>'):'';
        panelHtml('invoice','<p class="inb-help inb-mb">Inventory can view invoice and payment status only. Invoice verification and payment are handled by Procurement and Finance.</p>'+invBody+payMsg+payBody);
      }
      function renderTabDocuments(d){
        var docs=asArray(d.documents);var pod=d.proof_of_delivery||{};
        var html='<div class="inb-doc-grid">';
        if(!docs.length){panelHtml('documents','<div class="inb-empty">No delivery documents available yet.</div><p class="inb-help inb-mt">Proof upload is not enabled yet.</p>');return;}
        docs.forEach(function(doc){
          var url=doc.url||doc.view_url||'';
          var st=doc.status||'missing';
          html+='<div class="inb-doc-card"><div class="inb-doc-card-head"><strong>'+esc(doc.label||nice(doc.type||'Document'))+'</strong>'+docStatusPill(st)+'</div>';
          if(doc.reference)html+='<span class="inb-help">Ref: '+esc(doc.reference)+'</span>';
          if(doc.file_name)html+='<span class="inb-help">File: '+esc(doc.file_name)+'</span>';
          if(doc.uploaded_by||doc.uploaded_at)html+='<span class="inb-help">'+esc([doc.uploaded_by,doc.uploaded_at].filter(Boolean).join(' · '))+'</span>';
          if(st==='available'&&url)html+='<a class="inb-file-link" href="'+esc(url)+'" target="_blank" rel="noopener">View Document</a>';
          else if(st==='stored_not_accessible')html+='<span class="inb-help">'+esc(doc.message||'File stored but not publicly accessible.')+'</span>';
          else if(st==='not_enabled')html+='<span class="inb-help">'+esc(doc.message||'Proof upload is not enabled yet.')+'</span>';
          else html+='<span class="inb-help">'+esc(doc.message||'No file uploaded for this document type.')+'</span>';
          html+='</div>';
        });
        html+='</div>';
        if(pod&&!pod.can_upload)html+='<p class="inb-help inb-mt">Proof upload is not enabled yet.</p>';
        panelHtml('documents',html);
      }
      function renderTabTimeline(d){
        var timeline=asArray(d.timeline);
        if(!timeline.length){panelHtml('timeline','<div class="inb-empty">No activity events available yet.</div>');return;}
        var html=timeline.map(function(s){
          var cls=s.state==='done'?'is-done':(s.state==='current'?'is-current':(s.state==='blocked'?'is-blocked':''));
          var meta=[s.at,s.module,s.remarks].filter(Boolean).join(' · ');
          return '<div class="inb-tl-step '+cls+'"><span class="inb-tl-dot">'+(s.state==='done'?'✓':(s.state==='blocked'?'!':'·'))+'</span><span><strong>'+esc(s.label||s.event_type)+'</strong>'+(meta?'<br><span class="inb-help">'+esc(meta)+'</span>':'')+'</span><span class="inb-pill">'+esc(nice(s.state||'pending'))+'</span></div>';
        }).join('');
        panelHtml('timeline','<div class="inb-timeline">'+html+'</div>');
      }
      function renderTabExceptions(d){
        var ex=excBlock(d);var items=asArray(d.items);var inbound=d.inbound||{};
        var lineEx=ex.lines.length?ex.lines:items.filter(function(it){return Number(it.rejected_qty||0)+Number(it.damaged_qty||0)>0;}).map(function(it){return {item_id:it.item_id,item_name:it.item_name,item_code:it.item_code,rejected_qty:it.rejected_qty,damaged_qty:it.damaged_qty,reason:it.reject_reason||it.notes,type:'receiving_exception'};});
        var html='';
        if(!lineEx.length){
          html='<div class="inb-empty">No receiving exceptions found.<br>Rejected or damaged items will appear here after receiving lines are saved.</div>';
        }else{
          html+='<div class="inb-diagnostic inb-mb">'+esc(ex.guidance||'Rejected or damaged quantity detected. Raise PRN or request vendor replacement/refund.')+'</div>';
          if(ex.has_open_prn&&ex.open_prn){
            html+='<div class="inb-diagnostic inb-diagnostic-open-prn inb-mb">Open PRN: <strong>'+esc(ex.open_prn.request_no||'')+'</strong> · Status: '+esc(nice(ex.open_prn.request_status||'pending'))+'</div>';
          }
          lineEx.forEach(function(exl){
            html+='<div class="inb-exc-card" data-prn-line data-item-id="'+esc(exl.item_id||'')+'" data-item-code="'+esc(exl.item_code||'')+'"><strong>'+esc(exl.item_name||exl.item_code||'Item')+'</strong><div class="inb-kv"><div class="inb-kv-item"><small>Rejected Qty</small><strong>'+qty(exl.rejected_qty)+'</strong></div><div class="inb-kv-item"><small>Damaged Qty</small><strong>'+qty(exl.damaged_qty)+'</strong></div><div class="inb-kv-item"><small>Reason</small><strong>'+esc(nice(exl.reason||exl.type||'—'))+'</strong></div><label class="inb-field"><span>Line resolution</span><select class="inb-select" data-prn-line-resolution><option value="replacement">Replacement</option><option value="credit_note">Credit Note</option><option value="refund">Refund</option><option value="repair">Repair</option><option value="vendor_review">Vendor Review</option><option value="scrap">Scrap / Not Returnable</option></select></label></div></div>';
          });
        }
        var st=String(inbound.inbound_status||'');var canPrn=ex.prn&&state.prnRouteReady&&lineEx.length>0&&!ex.has_open_prn;
        html+='<div class="inb-action-row inb-mt">';
        if(canPrn){
          html+='<div class="inb-form-grid inb-mt"><label class="inb-field"><span>Return reason</span><select class="inb-select" data-prn-reason><option value="quality_rejected">Quality rejected</option><option value="damaged_goods">Damaged goods</option><option value="wrong_item">Wrong item</option><option value="short_received">Short received</option><option value="excess_received">Excess received</option><option value="defective_after_stockin">Defective after stock-in</option></select></label><label class="inb-field"><span>Default resolution</span><select class="inb-select" data-prn-resolution><option value="replacement">Replacement</option><option value="refund">Refund</option><option value="credit_note">Credit Note</option><option value="repair">Repair</option><option value="vendor_review">Vendor Review</option><option value="scrap">Scrap / Not Returnable</option></select><small class="inb-help">Used for lines not changed above.</small></label><label class="inb-field inb-field-full"><span>Remarks</span><input class="inb-recv-text" type="text" data-prn-remarks placeholder="Optional PRN remarks"></label></div>';
          html+='<div class="inb-btn-wrap"><button class="inb-btn inb-btn-danger" type="button" data-raise-prn><i data-lucide="undo-2"></i> Create PRN / Submit Return Request</button></div>';
        }
        else if(lineEx.length)html+='<div class="inb-action-hint">Raise PRN disabled: '+esc(state.prnRouteReady?'Save receiving lines with rejected/damaged qty first.':'PRN API route not configured.')+'</div>';
        if(['checking','arrived','received'].indexOf(st)!==-1)html+='<button class="inb-btn" type="button" data-mark-rejected><i data-lucide="octagon-alert"></i> Put On Hold</button>';
        if(st==='checking'||st==='arrived')html+='<button class="inb-btn" type="button" data-mark-partial><i data-lucide="check"></i> Accept Partial</button>';
        if(st!=='received'&&st!=='cancelled')html+='<button class="inb-btn inb-btn-danger" type="button" data-mark-cancelled><i data-lucide="x-circle"></i> Reject Delivery</button>';
        html+='</div>';
        panelHtml('exceptions',html);
      }
      function renderDrawer(d){
        if(!d)return;
        try{
          var inbound=d.inbound||{};var po=d.po||{};var vendor=d.vendor||{};var req=d.request||{};var pay=d.payment||{};
          var drTitle=qs('[data-dr-title]');var drSub=qs('[data-dr-subtitle]');var drChips=qs('[data-dr-chips]');var drNext=qs('[data-dr-next-action]');
          if(drTitle)drTitle.textContent=inbound.delivery_no||'Inbound';
          if(drSub)drSub.textContent=[po.po_number||'',vendor.vendor_name||'',req.request_no||''].filter(Boolean).join(' · ')||'Inbound receiving workspace';
          var isPrn=isPrnReplacementInbound(inbound);
          if(drChips){
            var chips=[pill(inbound.receiving_status_label||inbound.inbound_status||'expected',nice(inbound.receiving_status_label||inbound.inbound_status||'expected')),pill(inbound.stock_status_label||inbound.stock_status||'not_posted',nice(inbound.stock_status_label||inbound.stock_status||'not_posted'))];
            if(isPrn)chips.push(pill('prn_replacement','PRN Replacement'));
            else chips.push(pill(inbound.invoice_status_label||'not_received',nice(inbound.invoice_status_label||'not_received')),pill(inbound.payment_status_label||pay.payment_status||'not_requested',nice(inbound.payment_status_label||pay.payment_status||'not_requested')));
            drChips.innerHTML=chips.join('');
          }
          if(drNext){var na=inbound.next_action||'';if(na){drNext.textContent='Next action: '+na;drNext.hidden=false;}else drNext.hidden=true;}
          var drSteps=qs('[data-dr-flow-steps]');
          if(drSteps){var stepsHtml=buildPrnFlowSteps(inbound,d);if(stepsHtml){drSteps.innerHTML=stepsHtml;drSteps.hidden=false;}else drSteps.hidden=true;}
          renderTabOverview(d);renderTabItems(d);renderTabInvoice(d);renderTabDocuments(d);renderTabTimeline(d);renderTabExceptions(d);
          if(state.autoTabOnce){switchTab(resolveAutoTab(d));state.autoTabOnce=false;}
          drawerFeedback('','');
          if(window.lucide&&window.lucide.createIcons)window.lucide.createIcons();
        }catch(err){
          console.error('Inbound drawer render failed',err,d);
          panelHtml(state.activeTab||'overview','<div class="inb-empty">Unable to render inbound detail: '+esc(err.message||'Unknown error')+'</div>');
        }
      }
      function loadDetail(id){
        if(!id||Number(id)<=0)return;
        drawerFeedback('Loading inbound detail...','busy');
        return requestJson(withContext(detailUrl.replace(/\/$/,'')+'/'+encodeURIComponent(id))).then(function(json){state.detail=json.data||null;renderDrawer(state.detail);}).catch(function(e){drawerFeedback(e.message||'Unable to load detail','warn');panelHtml(state.activeTab||'overview','<div class="inb-empty">'+esc(e.message||'Unable to load detail')+'</div>');});
      }
      function load(){
        return requestJson(buildQuery(listUrl)).then(function(json){
          var data=json.data||{};
          state.allRows=data.rows||[];
          state.page=1;
          state.dropdowns=data.dropdowns||state.dropdowns;
          fillDropdowns();
          updateKpis(data.summary||{});
          if(qs('[data-scope-label]'))qs('[data-scope-label]').textContent=(data.meta&&data.meta.scope_label)||'All branches';
          var params=new URLSearchParams(window.location.search||'');var inboundId=params.get('inbound_id');
          if(inboundId&&!state.drawerOpen){openDrawer(inboundId);}else{renderList();}
          if(state.drawerOpen&&state.selectedId){loadDetail(state.selectedId);}
          if(window.lucide&&window.lucide.createIcons)window.lucide.createIcons();
        }).catch(function(e){console.error(e);toast(e.message||'Unable to load inbound list','bad');});
      }
      function post(url,payload,msg){setBusy(true,msg?'Saving...':'');return requestJson(withContext(url),{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},body:JSON.stringify(payload)}).then(function(){drawerFeedback(msg||'Saved successfully.','ok');toast(msg||'Saved.','ok');return load().then(function(){if(state.selectedId)return loadDetail(state.selectedId);});}).catch(function(e){drawerFeedback(e.message||'Action failed.','warn');toast(e.message||'Action failed.','bad');}).finally(function(){setBusy(false);});}
      function activeId(){return state.selectedId?Number(state.selectedId):0;}
      function collectReceivingLines(){
        var lines=[];
        drawerQsa('[data-recv-row]').forEach(function(row){
          var itemId=Number(row.getAttribute('data-item-id')||0);
          var pending=Number(row.getAttribute('data-pending-qty')||row.getAttribute('data-ordered-qty')||0);
          var line={
            item_id:itemId,
            item_code:row.getAttribute('data-item-code')||'',
            item_name:row.getAttribute('data-item-name')||'',
            ordered_qty:Number(row.getAttribute('data-ordered-qty')||0),
            pending_qty:pending,
            unit_cost:Number(row.getAttribute('data-unit-cost')||0)
          };
          Array.prototype.forEach.call(row.querySelectorAll('[data-recv-field]'),function(input){
            var f=input.getAttribute('data-recv-field');
            if(f==='remarks'||f==='receiving_remarks'){line.receiving_remarks=String(input.value||'');return;}
            if(f==='storage_location_id'){
              line.storage_location_id=Number(input.value||0);
              var opt=input.options&&input.selectedIndex>=0?input.options[input.selectedIndex]:null;
              line.storage_location=opt?(opt.getAttribute('data-location-code')||opt.textContent||''):'';
              line.location_code=line.storage_location;
              return;
            }
            if(f==='location_code'){
              line.location_code=String(input.value||'');
              line.storage_location=line.location_code;
              line.storage_location_id=0;
              return;
            }
            line[f]=input.tagName==='SELECT'?String(input.value||''):(f.indexOf('qty')!==-1?Number(input.value||0):String(input.value||''));
          });
          if(!line.notes&&line.reject_reason)line.notes=line.reject_reason;
          if(!line.storage_location&&line.location_code)line.storage_location=line.location_code;
          if(!line.receiving_remarks&&line.remarks)line.receiving_remarks=line.remarks;
          line.accepted_qty=Number(line.accepted_qty||0);
          line.rejected_qty=Number(line.rejected_qty||0);
          line.damaged_qty=Number(line.damaged_qty||0);
          line.received_qty=line.accepted_qty+line.rejected_qty+line.damaged_qty;
          lines.push(line);
        });
        return lines;
      }
      function validateReceivingLines(lines,forStock){
        if(!lines.length)return 'No receiving lines to save.';
        for(var i=0;i<lines.length;i++){
          var x=lines[i];var name=x.item_name||('line '+(i+1));
          var cap=Number(x.ordered_qty||0);
          if(x.accepted_qty<0||x.rejected_qty<0||x.damaged_qty<0)return 'Quantities cannot be negative for '+name+'.';
          if(cap>0&&(x.accepted_qty+x.rejected_qty+x.damaged_qty)>(cap+0.0001))return 'Accept now + rejected + damaged cannot exceed ordered quantity for '+name+'.';
          if((Number(x.rejected_qty||0)+Number(x.damaged_qty||0))>0&&!String(x.reject_reason||x.notes||'').trim())return 'Rejected/damaged quantity requires reason for '+name+'.';
          if(forStock&&x.accepted_qty>0&&Number(x.item_id||0)<=0)return 'Cannot post stock-in for '+name+' because it is not mapped to Inventory item master.';
        }
        if(forStock&&!lines.some(function(x){return Number(x.accepted_qty||0)>0;}))return 'Enter accepted quantities before posting stock in.';
        return '';
      }
      function saveReceivingLines(silent){
        var id=activeId();if(!id){drawerFeedback('Select an inbound delivery first.','warn');return Promise.reject(new Error('No inbound selected'));}
        var lines=collectReceivingLines();
        var err=validateReceivingLines(lines,false);if(err){drawerFeedback(err,'warn');toast(err,'warn');return Promise.reject(new Error(err));}
        setBusy(true,'Saving receiving lines...');
        return requestJson(withContext(receivingLinesUrl),{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},body:JSON.stringify({delivery_id:id,lines:lines})}).then(function(){drawerFeedback('Receiving lines saved successfully.','ok');toast('Receiving lines saved.','ok');return load().then(function(){if(state.selectedId)return loadDetail(state.selectedId);});}).catch(function(e){drawerFeedback(e.message||'Unable to save receiving lines','warn');toast(e.message||'Action failed.','bad');}).finally(function(){setBusy(false);});
      }
      function buildPostStockPayload(){
        var lines=collectReceivingLines();
        var payloadItems=lines.filter(function(x){return Number(x.accepted_qty||0)>0;}).map(function(x){return {item_id:Number(x.item_id||0),quantity:Number(x.accepted_qty||0),unit_cost:Number(x.unit_cost||0)};}).filter(function(x){return x.item_id>0&&x.quantity>0;});
        return {delivery_id:activeId(),warehouse_id:Number((state.detail&&state.detail.inbound&&state.detail.inbound.warehouse_id)||0),items:payloadItems};
      }
      function openModal(){qs('[data-inbound-modal]').classList.add('show');var d=qs('[data-form-date]');if(d&&!d.value)d.value=today();}
      function closeModal(){qs('[data-inbound-modal]').classList.remove('show');}
      function saveInbound(){var warehouseId=Number((qs('[data-form-warehouse]')||{}).value||0);var receivingId=Number((qs('[data-form-receiving-location]')||{}).value||0);if(!warehouseId||!receivingId){return toast('Select the inbound warehouse and receiving location.','warn');}post(saveUrl,{delivery_date:(qs('[data-form-date]')||{}).value||today(),reference_type:(qs('[data-form-reference-type]')||{}).value||'vendor_delivery',branch_id:(qs('[data-form-branch]')||{}).value||'',warehouse_id:warehouseId,receiving_location_id:receivingId,source_module:(qs('[data-form-source]')||{}).value||'procurement',vendor_id:(qs('[data-form-vendor-id]')||{}).value||'',reference_id:(qs('[data-form-reference-id]')||{}).value||'',vehicle_no:(qs('[data-form-vehicle]')||{}).value||'',driver_name:(qs('[data-form-driver]')||{}).value||'',driver_phone:(qs('[data-form-phone]')||{}).value||'',inbound_status:(qs('[data-form-status]')||{}).value||'expected'},'Inbound delivery saved.').then(closeModal);}
      function exportCsv(){var lines=[['Inbound No','PO No','Vendor','Vehicle','Expected Date','Receiving Status','Payment Status','Invoice Status','Next Action']];(state.filteredRows||state.rows||[]).forEach(function(r){var c=cardOf(r);lines.push([c.inbound_no||r.delivery_no,c.po_no,c.vendor_name,c.vehicle_ref,c.expected_date,c.receiving_status,c.payment_status,c.invoice_status,c.next_action]);});var csv=lines.map(function(row){return row.map(function(c){return '"'+String(c==null?'':c).replace(/"/g,'""')+'"';}).join(',');}).join('\n');var a=document.createElement('a');a.href=URL.createObjectURL(new Blob([csv],{type:'text/csv'}));a.download='inbound-deliveries.csv';a.click();URL.revokeObjectURL(a.href);}
      function prnAllowedStatus(st){return ['arrived','checking','rejected','received'].indexOf(String(st||''))!==-1;}
      function raisePurchaseReturn(){
        var id=activeId();
        if(!id)return drawerFeedback('Select an inbound delivery first.','warn');
        if(!state.prnRouteReady)return drawerFeedback('PRN API route not configured.','warn');
        var st=state.detail&&state.detail.inbound?state.detail.inbound.inbound_status:'';
        var ex=excBlock(state.detail||{});
        if(!prnAllowedStatus(st)&&!ex.lines.length)return drawerFeedback('PRN is available when rejected/damaged quantities exist or inbound is on hold.','warn');
        var reasonEl=drawerQsa('[data-prn-reason]')[0];
        var resEl=drawerQsa('[data-prn-resolution]')[0];
        var remEl=drawerQsa('[data-prn-remarks]')[0];
        var returnReason=reasonEl?reasonEl.value:'quality_rejected';
        var expectedResolution=resEl?resEl.value:'replacement';
        var remarks=remEl?remEl.value:'';
        if(!returnReason||!expectedResolution)return drawerFeedback('Reason and expected resolution are required.','warn');
        var resolutions={};
        drawerQsa('[data-prn-line]').forEach(function(line){
          var itemId=String(line.getAttribute('data-item-id')||'');
          var itemCode=String(line.getAttribute('data-item-code')||'');
          var select=line.querySelector('[data-prn-line-resolution]');
          resolutions[itemId||itemCode]=select&&select.value?select.value:expectedResolution;
        });
        setBusy(true,'Creating PRN...');
        requestJson(withContext(prnPrefillUrl.replace(/\/$/,'')+'/'+id)).then(function(json){
          var prefill=json.data||{};
          if(prefill.existing_request&&prefill.existing_request.request_no){
            drawerFeedback('PRN already exists: '+prefill.existing_request.request_no,'warn');
            return null;
          }
          var items=asArray(prefill.items).map(function(item){
            var key=String(item.item_reference_id||item.item_id||item.item_code||'');
            item.expected_resolution=resolutions[key]||expectedResolution;
            item.action_type=item.expected_resolution;
            return item;
          });
          return requestJson(withContext(prnCreateUrl.replace(/\/$/,'')+'/'+id),{
            method:'POST',
            headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},
            body:JSON.stringify({return_reason:returnReason,expected_resolution:expectedResolution,remarks:remarks,items:items})
          });
        }).then(function(json){
          if(!json)return;
          drawerFeedback('PRN created: '+(json.data&&json.data.request_no?json.data.request_no:'')+' · Sent to Procurement','ok');
          toast((json.message||'Purchase return created.')+(json.data&&json.data.request_no?' · '+json.data.request_no:''),'ok');
          if(state.selectedId)loadDetail(state.selectedId);
        }).catch(function(e){
          drawerFeedback(e.message||'Unable to raise PRN','warn');
          toast(e.message||'Unable to raise PRN','bad');
        }).finally(function(){setBusy(false);});
      }
      root.addEventListener('click',function(e){
        var btn=e.target.closest('button');var card=e.target.closest('[data-id]');
        var kpi=e.target.closest('[data-kpi-filter]');
        if(kpi){var f=kpi.getAttribute('data-kpi-filter');state.kpiFilter=(state.kpiFilter===f&&f!=='all')?'':(f==='all'?'':f);state.page=1;renderList();return;}
        if(e.target&&e.target.matches('[data-drawer-backdrop]')){closeDrawer();return;}
        if(btn&&btn.matches('[data-close-drawer]')){closeDrawer();return;}
        if(btn&&btn.matches('[data-tab]')){switchTab(btn.getAttribute('data-tab'));return;}
        if(btn&&btn.matches('[data-view-details]')){openDrawer(btn.getAttribute('data-id')||card.getAttribute('data-id'));return;}
        if(card&&card.matches('[data-view-details]')&&!btn){openDrawer(card.getAttribute('data-id'));return;}
        if(btn&&btn.matches('[data-close-modal]')){closeModal();return;}
        if(!btn)return;
        if(btn.matches('[data-refresh]')){load().then(function(){toast('Inbound list refreshed.','ok');});return;}
        if(btn.matches('[data-sync-inbound]')){toast('Procurement inbound sync API is not configured yet.','warn');return;}
        if(btn.matches('[data-export]')){exportCsv();return;}
        if(btn.matches('[data-open-inbound-modal]')){openModal();return;}
        if(btn.matches('[data-save-inbound]')){saveInbound();return;}
        if(btn.matches('[data-save-receiving]')){saveReceivingLines();return;}
        if(btn.matches('[data-create-gate-pass]')){var id1=activeId();if(!id1)return toast('Select an inbound delivery first.','warn');post(gatePassUrl,{delivery_id:id1},'Inward gate pass created.');return;}
        if(btn.matches('[data-mark-checking]')){var id2=activeId();if(!id2)return;post(statusUrl,{id:id2,status:'checking'},'Receiving check started.');return;}
        if(btn.matches('[data-mark-received]')){var id3=activeId();if(!id3)return;saveReceivingLines().then(function(){post(statusUrl,{id:id3,status:'received'},'Inbound marked received.');});return;}
        if(btn.matches('[data-mark-partial]')){var id3b=activeId();if(!id3b)return;saveReceivingLines().then(function(){post(statusUrl,{id:id3b,status:'checking'},'Inbound marked partially received.');});return;}
        if(btn.matches('[data-create-putaway]')){var putawayInboundId=activeId();if(!putawayInboundId)return;var putawayLines=collectReceivingLines();var putawayError=validateReceivingLines(putawayLines,true);if(putawayError){drawerFeedback(putawayError,'warn');return toast(putawayError,'warn');}setBusy(true,'Creating putaway task...');requestJson(withContext(receivingLinesUrl),{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},body:JSON.stringify({delivery_id:putawayInboundId,lines:putawayLines})}).then(function(){return requestJson(withContext(putawayCreateUrl),{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},body:JSON.stringify({inbound_delivery_id:putawayInboundId,idempotency_key:'putaway:inbound:'+putawayInboundId})});}).then(function(){drawerFeedback('Putaway task ready. Accepted stock is still unavailable until confirmation.','ok');toast('Putaway task created.','ok');var nav=document.querySelector('[data-page="putaway"]');if(nav&&typeof nav.click==='function')nav.click();}).catch(function(e){drawerFeedback(e.message||'Unable to create putaway task','warn');toast(e.message||'Unable to create putaway task','bad');}).finally(function(){setBusy(false);});return;}
        if(btn.matches('[data-post-stock-in]')){var id4=activeId();if(!id4)return;var lines=collectReceivingLines();var err=validateReceivingLines(lines,true);if(err){drawerFeedback(err,'warn');return toast(err,'warn');}var payload=buildPostStockPayload();setBusy(true,'Posting stock-in...');requestJson(withContext(receivingLinesUrl),{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},body:JSON.stringify({delivery_id:id4,lines:lines})}).then(function(){return requestJson(withContext(postStockUrl),{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},body:JSON.stringify(payload)});}).then(function(){drawerFeedback('Stock-in posted successfully.','ok');toast('Stock in posted.','ok');return load().then(function(){if(state.selectedId)return loadDetail(state.selectedId);});}).catch(function(e){drawerFeedback(e.message||'Unable to post stock-in','warn');toast(e.message||'Unable to post stock-in','bad');}).finally(function(){setBusy(false);});return;}
        if(btn.matches('[data-mark-rejected]')){var id5=activeId();if(!id5)return;post(statusUrl,{id:id5,status:'rejected'},'Inbound placed on exception hold.');return;}
        if(btn.matches('[data-mark-cancelled]')){var id6=activeId();if(!id6)return;post(statusUrl,{id:id6,status:'cancelled'},'Inbound cancelled.');return;}
        if(btn&&btn.matches('[data-raise-prn]')){raisePurchaseReturn();return;}
        if(btn.matches('[data-inbound-prev]')){state.page=Math.max(1,state.page-1);renderList();return;}
        if(btn.matches('[data-inbound-next]')){var totalPages=Math.max(1,Math.ceil((state.filteredRows||[]).length/state.perPage));state.page=Math.min(totalPages,state.page+1);renderList();return;}
      });
      root.addEventListener('change',function(e){var t=e.target;if(t.matches('[data-form-branch],[data-form-warehouse]')){fillInboundAssignmentOptions();return;}if(t.matches('[data-prn-line-resolution]')){t.setAttribute('data-resolution-changed','1');return;}if(t.matches('[data-prn-resolution]')){drawerQsa('[data-prn-line-resolution]').forEach(function(sel){if(sel.getAttribute('data-resolution-changed')!=='1')sel.value=t.value;});return;}if(t.matches('[data-filter-branch]')){state.filters.logistics_branch_id=t.value||'0';state.page=1;load();return;}if(t.matches('[data-filter-status]')){state.filters.status=t.value||'all';state.page=1;load();return;}if(t.matches('[data-filter-vendor]')){state.filters.vendor_id=t.value||'0';state.page=1;renderList();return;}if(t.matches('[data-filter-payment]')){state.filters.payment=t.value||'all';state.page=1;renderList();return;}if(t.matches('[data-filter-invoice]')){state.filters.invoice=t.value||'all';state.page=1;renderList();return;}if(t.matches('[data-filter-date]')){state.filters.delivery_date=t.value||'';state.page=1;renderList();return;}});
      root.addEventListener('input',function(e){var t=e.target;if(t.matches('[data-filter-search]')){state.filters.search=t.value||'';state.page=1;clearTimeout(root._searchTimer);root._searchTimer=setTimeout(function(){load();},280);}});
      var drawerBody=qs('[data-drawer-body]');
      if(drawerBody){drawerBody.addEventListener('input',function(e){if(e.target&&e.target.matches('[data-recv-field]'))updateReceivingActionButtons();});drawerBody.addEventListener('change',function(e){if(e.target&&e.target.matches('[data-recv-field]'))updateReceivingActionButtons();});}
      root.addEventListener('keydown',function(e){var row=e.target&&e.target.closest?e.target.closest('tr[data-view-details][data-id]'):null;if(row&&(e.key==='Enter'||e.key===' ')){e.preventDefault();openDrawer(row.getAttribute('data-id'));}});
      document.addEventListener('keydown',function(e){if(e.key==='Escape'&&state.drawerOpen)closeDrawer();});
      load();
    })();
  </script>
</div>
