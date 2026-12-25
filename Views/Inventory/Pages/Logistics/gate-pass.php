<?php
$listUrl = site_url('api/v1/inventory/logistics/gate-pass');
$saveUrl = site_url('api/v1/inventory/logistics/gate-pass/save');
$statusUrl = site_url('api/v1/inventory/logistics/gate-pass/status');
?>
<section class="lgp-page" id="logisticsGatePassPage" data-page="gate-pass">
  <style>
    .lgp-page,.lgp-page *{box-sizing:border-box;}
    .lgp-page{width:100%;max-width:100%;min-width:0;overflow-x:hidden;display:grid;gap:14px;color:var(--inv-text);}
    .lgp-head{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;flex-wrap:wrap;}
    .lgp-head-copy{min-width:0;flex:1 1 560px;}
    .lgp-kicker{display:inline-flex;align-items:center;gap:7px;min-height:25px;padding:4px 9px;border:1px solid var(--inv-border);border-radius:var(--inv-radius-sm);background:var(--inv-surface);color:var(--inv-muted);font-size:11px;font-weight:650;text-transform:uppercase;letter-spacing:.035em;}
    .lgp-kicker svg{width:14px;height:14px;}
    .lgp-title{margin:8px 0 5px;font-size:24px;line-height:1.1;font-weight:650;letter-spacing:-.025em;color:var(--inv-text);}
    .lgp-subtitle{margin:0;max-width:940px;color:var(--inv-muted);font-size:13px;font-weight:500;line-height:1.55;}
    .lgp-actions{display:flex;align-items:center;justify-content:flex-end;gap:8px;flex-wrap:wrap;}
    .lgp-btn{min-height:36px;border:1px solid var(--inv-border);border-radius:var(--inv-radius-sm);background:var(--inv-surface);color:var(--inv-text);font-size:12px;font-weight:650;padding:8px 11px;display:inline-flex;align-items:center;justify-content:center;gap:7px;cursor:pointer;text-decoration:none;white-space:nowrap;transition:background .16s ease,border-color .16s ease,transform .16s ease;}
    .lgp-btn:hover{background:var(--inv-surface-soft);border-color:var(--inv-border-strong);}
    .lgp-btn:disabled{opacity:.52;cursor:not-allowed;}
    .lgp-btn svg{width:14px;height:14px;stroke-width:2;}
    .lgp-btn-primary{background:var(--inv-primary);border-color:var(--inv-primary);color:var(--inv-surface);box-shadow:var(--inv-shadow-sm);}
    .lgp-btn-primary:hover{background:var(--inv-primary-hover);border-color:var(--inv-primary-hover);}
    .lgp-btn-soft{background:var(--inv-primary-soft);color:var(--inv-text-soft);}
    .lgp-btn-danger{background:var(--inv-red-soft);border-color:var(--inv-red-soft);color:var(--inv-red);}
    .lgp-icon-btn{width:34px;height:34px;padding:0;}
    .lgp-kpis{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px;}
    .lgp-kpi{min-width:0;border:1px solid var(--inv-border);background:var(--inv-surface);border-radius:var(--inv-radius-md);box-shadow:var(--inv-shadow-sm);padding:14px;display:flex;align-items:center;justify-content:space-between;gap:12px;overflow:hidden;}
    .lgp-kpi small{display:block;margin-bottom:8px;color:var(--inv-muted);font-size:11px;line-height:1.1;font-weight:650;text-transform:uppercase;letter-spacing:.035em;white-space:nowrap;}
    .lgp-kpi strong{display:block;color:var(--inv-text);font-size:23px;line-height:1;font-weight:650;letter-spacing:-.025em;}
    .lgp-iconbox{width:38px;height:38px;border-radius:var(--inv-radius-md);display:grid;place-items:center;flex:0 0 auto;background:var(--inv-slate-soft);color:var(--inv-slate);}
    .lgp-iconbox svg{width:18px;height:18px;}
    .lgp-iconbox.blue{background:var(--inv-blue-soft);color:var(--inv-blue);}.lgp-iconbox.emerald{background:var(--inv-emerald-soft);color:var(--inv-emerald);}.lgp-iconbox.amber{background:var(--inv-amber-soft);color:var(--inv-amber);}.lgp-iconbox.red{background:var(--inv-red-soft);color:var(--inv-red);}.lgp-iconbox.violet{background:var(--inv-violet-soft);color:var(--inv-violet);}.lgp-iconbox.cyan{background:var(--inv-cyan-soft);color:var(--inv-cyan);}
    .lgp-flow-card,.lgp-card{min-width:0;border:1px solid var(--inv-border);background:var(--inv-surface);border-radius:var(--inv-radius-md);box-shadow:var(--inv-shadow-sm);overflow:hidden;}
    .lgp-flow-card{padding:14px;display:grid;gap:12px;}
    .lgp-flow-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap;}
    .lgp-flow-title{margin:0;color:var(--inv-text);font-size:14px;font-weight:650;}
    .lgp-flow-subtitle{margin:4px 0 0;color:var(--inv-muted);font-size:12px;line-height:1.45;font-weight:500;}
    .lgp-flow{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:8px;}
    .lgp-flow-step{min-width:0;border:1px solid var(--inv-border);border-radius:var(--inv-radius-md);background:var(--inv-surface-soft);padding:10px;display:grid;gap:6px;}
    .lgp-flow-step span{width:26px;height:26px;border-radius:var(--inv-radius-sm);display:grid;place-items:center;background:var(--inv-surface);border:1px solid var(--inv-border);color:var(--inv-muted);}
    .lgp-flow-step span svg{width:14px;height:14px;}
    .lgp-flow-step strong{font-size:12px;color:var(--inv-text);font-weight:650;line-height:1.2;}
    .lgp-flow-step small{font-size:11px;color:var(--inv-muted);font-weight:500;line-height:1.35;}
    .lgp-flow-step.is-active{border-color:var(--inv-border-strong);background:var(--inv-primary-soft);}
    .lgp-flow-step.is-active span{background:var(--inv-primary);border-color:var(--inv-primary);color:var(--inv-surface);}
    .lgp-board{display:grid;grid-template-columns:minmax(360px,.92fr) minmax(0,1.35fr);gap:14px;align-items:stretch;min-width:0;}
    .lgp-card-head{min-height:62px;padding:13px 15px;border-bottom:1px solid var(--inv-border);display:flex;align-items:flex-start;justify-content:space-between;gap:12px;}
    .lgp-card-title{margin:0;color:var(--inv-text);font-size:15px;font-weight:650;letter-spacing:-.01em;}
    .lgp-card-subtitle{margin:4px 0 0;color:var(--inv-muted);font-size:12px;font-weight:500;line-height:1.45;}
    .lgp-filter{padding:12px 15px;border-bottom:1px solid var(--inv-border);background:var(--inv-surface-soft);display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px;min-width:0;}
    .lgp-filter .wide{grid-column:1/-1;}
    .lgp-input,.lgp-select{width:100%;min-width:0;border:1px solid var(--inv-control-border);background:var(--inv-surface);color:var(--inv-text);border-radius:var(--inv-radius-sm);min-height:36px;padding:8px 10px;font-size:12px;font-weight:550;outline:none;}
    .lgp-input:focus,.lgp-select:focus{border-color:var(--inv-blue);box-shadow:0 0 0 3px var(--inv-blue-soft);}
    .lgp-queue-card,.lgp-control-card{height:720px;display:flex;flex-direction:column;min-height:0;}
    .lgp-queue{flex:1;min-height:0;overflow-y:auto;overflow-x:hidden;padding:12px;display:flex;flex-direction:column;gap:10px;}
    .lgp-queue::-webkit-scrollbar,.lgp-scroll::-webkit-scrollbar{width:8px;}.lgp-queue::-webkit-scrollbar-thumb,.lgp-scroll::-webkit-scrollbar-thumb{background:var(--inv-border-strong);border-radius:999px;}
    .lgp-pass-row{width:100%;min-width:0;border:1px solid var(--inv-border);background:var(--inv-surface);border-radius:var(--inv-radius-md);padding:12px;cursor:pointer;transition:border-color .16s ease,background .16s ease,box-shadow .16s ease,transform .16s ease;}
    .lgp-pass-row:hover{background:var(--inv-surface-soft);border-color:var(--inv-border-strong);transform:translateY(-1px);}
    .lgp-pass-row.active{border-color:var(--inv-primary);box-shadow:0 0 0 3px var(--inv-primary-soft);}
    .lgp-row-top{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;min-width:0;}.lgp-row-main{min-width:0;flex:1;}
    .lgp-row-no{margin:0;color:var(--inv-text);font-size:13px;font-weight:650;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
    .lgp-row-meta{margin-top:4px;color:var(--inv-muted);font-size:11px;font-weight:550;display:flex;gap:7px;flex-wrap:wrap;}
    .lgp-row-grid{margin-top:11px;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;}
    .lgp-mini-stat{min-width:0;border:1px solid var(--inv-border);background:var(--inv-surface-soft);border-radius:var(--inv-radius-sm);padding:8px;}
    .lgp-mini-stat small{display:block;color:var(--inv-muted);font-size:10px;text-transform:uppercase;font-weight:650;letter-spacing:.035em;margin-bottom:4px;}
    .lgp-mini-stat strong{display:block;color:var(--inv-text);font-size:12px;font-weight:650;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
    .lgp-progress{height:7px;background:var(--inv-border);border-radius:999px;overflow:hidden;margin-top:11px;}.lgp-progress>span{display:block;height:100%;background:var(--inv-blue);border-radius:999px;transition:width .2s ease;}
    .lgp-pill{display:inline-flex;align-items:center;justify-content:center;gap:6px;min-height:25px;padding:4px 8px;border-radius:var(--inv-radius-sm);border:1px solid var(--inv-border);background:var(--inv-surface-soft);color:var(--inv-muted);font-size:11px;font-weight:650;white-space:nowrap;text-transform:capitalize;}
    .lgp-pill-created{background:var(--inv-blue-soft);border-color:var(--inv-blue-soft);color:var(--inv-blue);}.lgp-pill-checked_out{background:var(--inv-amber-soft);border-color:var(--inv-amber-soft);color:var(--inv-amber);}.lgp-pill-checked_in{background:var(--inv-emerald-soft);border-color:var(--inv-emerald-soft);color:var(--inv-emerald);}.lgp-pill-cancelled{background:var(--inv-red-soft);border-color:var(--inv-red-soft);color:var(--inv-red);}.lgp-pill-inward{background:var(--inv-emerald-soft);border-color:var(--inv-emerald-soft);color:var(--inv-emerald);}.lgp-pill-outward{background:var(--inv-cyan-soft);border-color:var(--inv-cyan-soft);color:var(--inv-cyan);}.lgp-pill-returnable{background:var(--inv-violet-soft);border-color:var(--inv-violet-soft);color:var(--inv-violet);}.lgp-pill-non_returnable{background:var(--inv-slate-soft);border-color:var(--inv-slate-soft);color:var(--inv-slate);}
    .lgp-control-body{flex:1;min-height:0;overflow-y:auto;overflow-x:hidden;padding:14px;display:grid;gap:12px;}
    .lgp-alert{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;border:1px solid var(--inv-border);background:var(--inv-surface-soft);border-radius:var(--inv-radius-md);padding:12px;}
    .lgp-alert strong{display:block;color:var(--inv-text);font-size:13px;font-weight:650;margin-bottom:4px;}.lgp-alert span{display:block;color:var(--inv-muted);font-size:12px;font-weight:500;line-height:1.45;}
    .lgp-stage-track{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:8px;}
    .lgp-stage{min-width:0;border:1px solid var(--inv-border);background:var(--inv-surface-soft);border-radius:var(--inv-radius-md);padding:10px;display:grid;gap:6px;}
    .lgp-stage i{width:24px;height:24px;border-radius:var(--inv-radius-sm);display:grid;place-items:center;background:var(--inv-surface);border:1px solid var(--inv-border);color:var(--inv-muted);font-style:normal;}
    .lgp-stage i svg{width:13px;height:13px;}.lgp-stage strong{font-size:12px;font-weight:650;color:var(--inv-text);line-height:1.25;}.lgp-stage small{font-size:10.5px;font-weight:500;color:var(--inv-muted);line-height:1.35;}
    .lgp-stage.done{background:var(--inv-emerald-soft);border-color:var(--inv-emerald-soft);}.lgp-stage.done i{background:var(--inv-emerald);border-color:var(--inv-emerald);color:var(--inv-surface);}.lgp-stage.active{background:var(--inv-blue-soft);border-color:var(--inv-blue-soft);}.lgp-stage.active i{background:var(--inv-blue);border-color:var(--inv-blue);color:var(--inv-surface);}.lgp-stage.hold{background:var(--inv-red-soft);border-color:var(--inv-red-soft);}.lgp-stage.hold i{background:var(--inv-red);border-color:var(--inv-red);color:var(--inv-surface);}
    .lgp-info-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:9px;}
    .lgp-info{min-width:0;border:1px solid var(--inv-border);background:var(--inv-surface-soft);border-radius:var(--inv-radius-md);padding:10px;}
    .lgp-info small{display:block;color:var(--inv-muted);font-size:10px;text-transform:uppercase;font-weight:650;letter-spacing:.035em;margin-bottom:5px;}.lgp-info strong{display:block;color:var(--inv-text);font-size:12px;font-weight:650;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
    .lgp-action-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:9px;}.lgp-action-grid .wide{grid-column:1/-1;}
    .lgp-action-tile{min-width:0;border:1px solid var(--inv-border);background:var(--inv-surface);border-radius:var(--inv-radius-md);padding:12px;display:grid;gap:10px;align-content:space-between;min-height:118px;}
    .lgp-action-tile strong{display:flex;align-items:center;gap:7px;color:var(--inv-text);font-size:13px;font-weight:650;}.lgp-action-tile strong svg{width:15px;height:15px;}.lgp-action-tile p{margin:0;min-height:34px;color:var(--inv-muted);font-size:11.5px;line-height:1.45;font-weight:500;}
    .lgp-timeline{display:grid;gap:9px;}.lgp-step{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:10px;align-items:start;border:1px solid var(--inv-border);border-radius:var(--inv-radius-md);background:var(--inv-surface-soft);padding:10px;}.lgp-step-dot{width:26px;height:26px;border-radius:var(--inv-radius-sm);display:grid;place-items:center;background:var(--inv-surface);border:1px solid var(--inv-border);color:var(--inv-muted);}.lgp-step-dot svg{width:13px;height:13px;}.lgp-step.done .lgp-step-dot{background:var(--inv-emerald);border-color:var(--inv-emerald);color:var(--inv-surface);}.lgp-step.active .lgp-step-dot{background:var(--inv-blue);border-color:var(--inv-blue);color:var(--inv-surface);}.lgp-step.hold .lgp-step-dot{background:var(--inv-red);border-color:var(--inv-red);color:var(--inv-surface);}.lgp-step strong{display:block;color:var(--inv-text);font-size:12.5px;font-weight:650;}.lgp-step span{display:block;margin-top:2px;color:var(--inv-muted);font-size:11px;font-weight:500;}
    .lgp-table-wrap{width:100%;overflow-x:auto;border:1px solid var(--inv-border);border-radius:var(--inv-radius-md);}.lgp-table{width:100%;min-width:640px;border-collapse:collapse;background:var(--inv-surface);}.lgp-table th,.lgp-table td{padding:11px 12px;border-bottom:1px solid var(--inv-border);text-align:left;font-size:12px;vertical-align:middle;}.lgp-table th{background:var(--inv-surface-soft);color:var(--inv-muted);font-size:10.5px;font-weight:650;text-transform:uppercase;letter-spacing:.045em;}.lgp-table td{color:var(--inv-text-soft);font-weight:500;}.lgp-table tr:last-child td{border-bottom:0;}.lgp-table strong{font-weight:650;color:var(--inv-text);}.lgp-num{text-align:right;font-variant-numeric:tabular-nums;}
    .lgp-empty{padding:18px;border:1px dashed var(--inv-border-strong);border-radius:var(--inv-radius-md);background:var(--inv-surface-soft);text-align:center;color:var(--inv-muted);font-size:12px;font-weight:550;line-height:1.5;}
    .lgp-modal-backdrop{position:fixed;inset:0;z-index:1800;background:rgba(15,23,42,.48);display:none;align-items:center;justify-content:center;padding:18px;}.lgp-modal-backdrop.show{display:flex;}.lgp-modal{width:min(760px,100%);max-height:min(780px,calc(100vh - 28px));border:1px solid var(--inv-border);border-radius:var(--inv-radius-md);background:var(--inv-surface);box-shadow:var(--inv-shadow-md);display:flex;flex-direction:column;overflow:hidden;}.lgp-modal-head{padding:15px;border-bottom:1px solid var(--inv-border);display:flex;align-items:flex-start;justify-content:space-between;gap:12px;}.lgp-modal-title{margin:0;color:var(--inv-text);font-size:17px;font-weight:650;}.lgp-modal-body{padding:15px;overflow:auto;}.lgp-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:11px;}.lgp-field{display:grid;gap:6px;min-width:0;}.lgp-field-wide{grid-column:1/-1;}.lgp-label{font-size:12px;font-weight:650;color:var(--inv-text-soft);}.lgp-help{display:block;color:var(--inv-muted);font-size:11px;line-height:1.4;font-weight:500;}
    .lgp-toast{position:fixed;right:18px;bottom:18px;z-index:2200;max-width:min(420px,calc(100vw - 36px));padding:11px 13px;border-radius:var(--inv-radius-md);background:var(--inv-text);color:var(--inv-surface);box-shadow:var(--inv-shadow-md);font-size:12px;font-weight:650;opacity:0;transform:translateY(10px);pointer-events:none;transition:opacity .18s ease,transform .18s ease;}.lgp-toast.show{opacity:1;transform:translateY(0);}.lgp-toast.bad{background:var(--inv-red);}.lgp-toast.warn{background:var(--inv-amber);}
    @media (max-width:1280px){.lgp-kpis{grid-template-columns:repeat(3,minmax(0,1fr));}.lgp-board{grid-template-columns:1fr;}.lgp-queue-card,.lgp-control-card{height:auto;min-height:560px;}.lgp-queue{max-height:520px;}.lgp-info-grid{grid-template-columns:repeat(2,minmax(0,1fr));}.lgp-flow{grid-template-columns:repeat(3,minmax(0,1fr));}.lgp-action-grid{grid-template-columns:repeat(2,minmax(0,1fr));}}
    @media (max-width:760px){.lgp-kpis{grid-template-columns:1fr;}.lgp-filter{grid-template-columns:1fr;}.lgp-row-grid,.lgp-info-grid,.lgp-action-grid,.lgp-stage-track,.lgp-flow,.lgp-form-grid{grid-template-columns:1fr;}.lgp-modal-backdrop{padding:10px;align-items:flex-start;}.lgp-modal{max-height:calc(100vh - 20px);}.lgp-head{align-items:stretch;}.lgp-actions{justify-content:flex-start;}.lgp-title{font-size:21px;}}
  </style>

  <header class="lgp-head">
    <div class="lgp-head-copy">
      <span class="lgp-kicker"><i data-lucide="badge-check"></i> Logistics / Gate Pass</span>
      <h1 class="lgp-title">Gate pass control</h1>
      <p class="lgp-subtitle">Security-focused movement control for inward entries, outward dispatch exits, returnable movements and non-returnable material movement. Gate Pass updates the source workflow status, but does not change stock quantity directly.</p>
    </div>
    <div class="lgp-actions">
      <button class="lgp-btn" type="button" data-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
      <button class="lgp-btn" type="button" data-export><i data-lucide="download"></i> Export</button>
      <button class="lgp-btn lgp-btn-primary" type="button" data-open-gate-modal><i data-lucide="plus"></i> New Gate Pass</button>
    </div>
  </header>

  <section class="lgp-kpis" aria-label="Gate pass status summary">
    <article class="lgp-kpi"><div><small>Total passes</small><strong data-kpi-total>0</strong></div><span class="lgp-iconbox"><i data-lucide="clipboard-list"></i></span></article>
    <article class="lgp-kpi"><div><small>Awaiting security</small><strong data-kpi-waiting>0</strong></div><span class="lgp-iconbox blue"><i data-lucide="shield-question"></i></span></article>
    <article class="lgp-kpi"><div><small>Gate out</small><strong data-kpi-out>0</strong></div><span class="lgp-iconbox amber"><i data-lucide="log-out"></i></span></article>
    <article class="lgp-kpi"><div><small>Gate in / closed</small><strong data-kpi-in>0</strong></div><span class="lgp-iconbox emerald"><i data-lucide="log-in"></i></span></article>
    <article class="lgp-kpi"><div><small>Returnable</small><strong data-kpi-returnable>0</strong></div><span class="lgp-iconbox violet"><i data-lucide="repeat-2"></i></span></article>
  </section>

  <section class="lgp-flow-card">
    <div class="lgp-flow-head">
      <div>
        <h2 class="lgp-flow-title">Gate workflow</h2>
        <p class="lgp-flow-subtitle">The page connects outbound dispatch and inbound delivery with gate security actions. Live tracking and POD remain separate linked pages.</p>
      </div>
      <span class="lgp-pill" data-scope-label>Current branch</span>
    </div>
    <div class="lgp-flow" data-global-flow>
      <div class="lgp-flow-step"><span><i data-lucide="file-plus-2"></i></span><strong>Pass Created</strong><small>Linked to dispatch, inbound delivery or manual movement.</small></div>
      <div class="lgp-flow-step"><span><i data-lucide="shield-check"></i></span><strong>Security Check</strong><small>Vehicle, driver, material and document verification.</small></div>
      <div class="lgp-flow-step"><span><i data-lucide="log-out"></i></span><strong>Gate Out</strong><small>Outbound dispatch exits warehouse gate.</small></div>
      <div class="lgp-flow-step"><span><i data-lucide="log-in"></i></span><strong>Gate In</strong><small>Inbound delivery or returnable material enters gate.</small></div>
      <div class="lgp-flow-step"><span><i data-lucide="route"></i></span><strong>Tracking / Source</strong><small>Open live tracking, inbound or outbound source page.</small></div>
      <div class="lgp-flow-step"><span><i data-lucide="archive"></i></span><strong>Closure</strong><small>Security cycle completed and source status updated.</small></div>
    </div>
  </section>

  <section class="lgp-board">
    <article class="lgp-card lgp-queue-card">
      <div class="lgp-card-head">
        <div>
          <h2 class="lgp-card-title">Gate pass queue</h2>
          <p class="lgp-card-subtitle">Filter inward, outward and returnable movement. Select a pass to update gate status.</p>
        </div>
      </div>
      <div class="lgp-filter">
        <select class="lgp-select" data-filter-branch><option value="0">All branches</option></select>
        <select class="lgp-select" data-filter-type><option value="all">All movement types</option></select>
        <select class="lgp-select" data-filter-status><option value="all">All status</option></select>
        <input class="lgp-input" data-filter-search placeholder="Search gate pass, vehicle, driver, dispatch, inbound...">
      </div>
      <div class="lgp-queue" data-gate-list>
        <div class="lgp-empty">Loading gate passes...</div>
      </div>
    </article>

    <article class="lgp-card lgp-control-card">
      <div class="lgp-card-head">
        <div>
          <h2 class="lgp-card-title">Security control room</h2>
          <p class="lgp-card-subtitle">Gate actions are stage based and update the linked inbound/outbound workflow.</p>
        </div>
        <span class="lgp-pill lgp-pill-created" data-active-status>Created</span>
      </div>
      <div class="lgp-control-body lgp-scroll">
        <div class="lgp-alert">
          <div>
            <strong data-flow-message>Choose a gate pass</strong>
            <span data-flow-note>Gate Pass validates movement. Stock In, POD and live tracking stay on their own pages.</span>
          </div>
          <span class="lgp-pill" data-active-type>Movement</span>
        </div>

        <div class="lgp-stage-track" data-stage-track>
          <div class="lgp-stage"><i><i data-lucide="file-check-2"></i></i><strong>Issued</strong><small>Pass generated</small></div>
          <div class="lgp-stage"><i><i data-lucide="shield-check"></i></i><strong>Verified</strong><small>Security check</small></div>
          <div class="lgp-stage"><i><i data-lucide="truck"></i></i><strong>Movement</strong><small>Gate in/out</small></div>
          <div class="lgp-stage"><i><i data-lucide="route"></i></i><strong>Source</strong><small>Linked workflow</small></div>
          <div class="lgp-stage"><i><i data-lucide="archive"></i></i><strong>Closed</strong><small>Gate cycle done</small></div>
        </div>

        <div class="lgp-info-grid" data-active-info></div>

        <div class="lgp-action-grid" data-action-grid></div>

        <div>
          <h3 class="lgp-card-title">Movement timeline</h3>
          <div class="lgp-timeline" data-timeline>
            <div class="lgp-empty">No timeline selected.</div>
          </div>
        </div>

        <div>
          <h3 class="lgp-card-title">Linked item preview</h3>
          <div class="lgp-table-wrap" data-items-wrap>
            <table class="lgp-table">
              <thead><tr><th>Item</th><th>Trace</th><th class="lgp-num">Qty</th></tr></thead>
              <tbody data-items-body><tr><td colspan="3">Select a gate pass.</td></tr></tbody>
            </table>
          </div>
        </div>
      </div>
    </article>
  </section>

  <div class="lgp-modal-backdrop" data-modal>
    <div class="lgp-modal" role="dialog" aria-modal="true" aria-labelledby="lgpModalTitle">
      <div class="lgp-modal-head">
        <div>
          <h2 class="lgp-modal-title" id="lgpModalTitle">Create gate pass</h2>
          <p class="lgp-card-subtitle">Use a source reference when possible so status updates remain connected across Logistics pages.</p>
        </div>
        <button class="lgp-btn lgp-icon-btn" type="button" data-close-modal aria-label="Close"><i data-lucide="x"></i></button>
      </div>
      <div class="lgp-modal-body">
        <div class="lgp-form-grid">
          <div class="lgp-field lgp-field-wide">
            <label class="lgp-label">Auto-fill from recent source</label>
            <select class="lgp-select" data-ref-helper><option value="">Select recent dispatch / inbound delivery</option></select>
            <span class="lgp-help">Outbound dispatch creates outward gate movement. Inbound delivery creates inward gate movement.</span>
          </div>
          <div class="lgp-field">
            <label class="lgp-label">Movement type</label>
            <select class="lgp-select" data-form-type>
              <option value="outward">Outward Gate Pass</option>
              <option value="inward">Inward Gate Pass</option>
              <option value="returnable">Returnable Gate Pass</option>
              <option value="non_returnable">Non-returnable Gate Pass</option>
            </select>
          </div>
          <div class="lgp-field">
            <label class="lgp-label">Initial status</label>
            <select class="lgp-select" data-form-status>
              <option value="created">Created / Awaiting Security</option>
              <option value="checked_out">Checked Out</option>
              <option value="checked_in">Checked In / Closed</option>
            </select>
          </div>
          <div class="lgp-field">
            <label class="lgp-label">Reference type</label>
            <select class="lgp-select" data-form-ref-type>
              <option value="manual_gate_pass">Manual / Walk-in</option>
              <option value="outbound_dispatch">Outbound Dispatch</option>
              <option value="inbound_delivery">Inbound Delivery</option>
            </select>
          </div>
          <div class="lgp-field">
            <label class="lgp-label">Reference ID</label>
            <input class="lgp-input" data-form-ref-id placeholder="Source record ID">
          </div>
          <div class="lgp-field">
            <label class="lgp-label">Branch</label>
            <select class="lgp-select" data-form-branch><option value="">Current branch</option></select>
          </div>
          <div class="lgp-field">
            <label class="lgp-label">Vehicle number</label>
            <input class="lgp-input" data-form-vehicle placeholder="TS09AB1234">
          </div>
          <div class="lgp-field">
            <label class="lgp-label">Driver name</label>
            <input class="lgp-input" data-form-driver placeholder="Driver name">
          </div>
          <div class="lgp-field">
            <label class="lgp-label">Driver phone</label>
            <input class="lgp-input" data-form-phone placeholder="Phone number">
          </div>
        </div>
      </div>
      <div class="lgp-modal-head">
        <button class="lgp-btn" type="button" data-close-modal>Cancel</button>
        <button class="lgp-btn lgp-btn-primary" type="button" data-save>Save Gate Pass</button>
      </div>
    </div>
  </div>
  <div class="lgp-toast" data-toast></div>

  <script>
  (function(){
    var root=document.getElementById('logisticsGatePassPage');
    if(!root||root.dataset.ready==='1'){return;}
    root.dataset.ready='1';

    var listUrl=<?= json_encode($listUrl) ?>;
    var saveUrl=<?= json_encode($saveUrl) ?>;
    var statusUrl=<?= json_encode($statusUrl) ?>;
    var state={
      rows:[],active:null,
      filters:{logistics_branch_id:'0',gate_pass_type:'all',status:'all',search:''},
      dropdowns:{branches:[],statuses:['all','created','checked_out','checked_in','cancelled'],gate_types:[{value:'inward',label:'Inward Gate Pass'},{value:'outward',label:'Outward Gate Pass'},{value:'returnable',label:'Returnable Gate Pass'},{value:'non_returnable',label:'Non-returnable Gate Pass'}],outbound_dispatches:[],inbound_deliveries:[]}
    };

    function qs(s,c){return (c||root).querySelector(s);} 
    function qsa(s,c){return Array.prototype.slice.call((c||root).querySelectorAll(s));}
    function esc(v){return String(v===null||v===undefined?'':v).replace(/[&<>"']/g,function(m){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m];});}
    function clean(v,f){v=(v===null||v===undefined?'':String(v));return v!==''?v:(f||'—');}
    function qty(v){v=parseInt(v,10);return isNaN(v)?0:v;}
    function label(v){return clean(v,'').replace(/_/g,' ').replace(/\b\w/g,function(c){return c.toUpperCase();});}
    function iconRefresh(){if(window.lucide&&typeof window.lucide.createIcons==='function'){window.lucide.createIcons();}}
    function withContext(url){var params=new URLSearchParams(window.location.search||'');params.delete('page');var query=params.toString();return url+(query?(url.indexOf('?')===-1?'?':'&')+query:'');}
    function buildQuery(url){var params=new URLSearchParams(window.location.search||'');params.delete('page');params.set('logistics_branch_id',state.filters.logistics_branch_id||'0');params.set('gate_pass_type',state.filters.gate_pass_type||'all');params.set('status',state.filters.status||'all');params.set('search',state.filters.search||'');return url+(url.indexOf('?')===-1?'?':'&')+params.toString();}
    function requestJson(url,opt){return fetch(url,Object.assign({headers:{'X-Requested-With':'XMLHttpRequest'},credentials:'same-origin'},opt||{})).then(function(res){return res.json().catch(function(){return {};}).then(function(json){if(!res.ok||json.success===false){throw new Error(json.message||'Request failed');}return json;});});}
    function toast(msg,tone){var el=qs('[data-toast]');if(!el){return;}el.className='lgp-toast show '+(tone||'');el.textContent=msg;clearTimeout(toast.t);toast.t=setTimeout(function(){el.className='lgp-toast';},3200);}
    function openShellPage(page,extra){var target=document.querySelector('[data-page="'+page+'"]');if(target&&target!==root){target.click();return;}var params=new URLSearchParams(window.location.search||'');params.set('page',page);if(extra){Object.keys(extra).forEach(function(k){if(extra[k]!==undefined&&extra[k]!==null&&extra[k]!==''){params.set(k,extra[k]);}});}window.location.href=window.location.pathname+'?'+params.toString();}
    function addOption(el,val,txt,selected){if(!el){return;}var o=document.createElement('option');o.value=String(val);o.textContent=txt;if(String(selected)===String(val)){o.selected=true;}el.appendChild(o);}
    function statusClass(s){return 'lgp-pill-'+String(s||'created');}
    function typeClass(s){return 'lgp-pill-'+String(s||'outward');}
    function statusPill(s){return '<span class="lgp-pill '+statusClass(s)+'">'+esc(label(s||'created'))+'</span>';}
    function typePill(t){return '<span class="lgp-pill '+typeClass(t)+'">'+esc(label(t||'outward'))+'</span>';}
    function sourcePage(r){if(!r){return '';}if(r.reference_type==='outbound_dispatch'){return 'outbound-dispatch';}if(r.reference_type==='inbound_delivery'){return 'inbound-deliveries';}return '';}
    function canTrack(r){return r&&r.reference_type==='outbound_dispatch'&&String(r.gate_status)==='checked_out';}
    function currentSummaryFromRows(){var s={total_gate_passes:state.rows.length,waiting:0,gate_out:0,gate_in:0,returnable_count:0};state.rows.forEach(function(r){if(r.gate_status==='created'){s.waiting++;}if(r.gate_status==='checked_out'){s.gate_out++;}if(r.gate_status==='checked_in'){s.gate_in++;}if(r.gate_pass_type==='returnable'){s.returnable_count++;}});return s;}

    function fillDropdowns(){
      var b=qs('[data-filter-branch]');if(b){b.innerHTML='';(state.dropdowns.branches||[]).forEach(function(x){addOption(b,x.id,x.branch_name,state.filters.logistics_branch_id);});if(!b.options.length){addOption(b,'0','All branches','0');}}
      var t=qs('[data-filter-type]');if(t){t.innerHTML='';addOption(t,'all','All movement types',state.filters.gate_pass_type);(state.dropdowns.gate_types||[]).forEach(function(x){addOption(t,x.value,x.label,state.filters.gate_pass_type);});}
      var st=qs('[data-filter-status]');if(st){st.innerHTML='';(state.dropdowns.statuses||[]).forEach(function(x){addOption(st,x,label(x),state.filters.status);});}
      var fb=qs('[data-form-branch]');if(fb){fb.innerHTML='';addOption(fb,'','Current branch','');(state.dropdowns.branches||[]).forEach(function(x){if(Number(x.id)>0){addOption(fb,x.id,x.branch_name,'');}});}
      var helper=qs('[data-ref-helper]');if(helper){helper.innerHTML='';addOption(helper,'','Select recent dispatch / inbound delivery','');(state.dropdowns.outbound_dispatches||[]).forEach(function(x){addOption(helper,'outbound_dispatch:'+x.id,'Outbound · '+x.dispatch_no+' · '+label(x.dispatch_status),'');});(state.dropdowns.inbound_deliveries||[]).forEach(function(x){addOption(helper,'inbound_delivery:'+x.id,'Inbound · '+x.delivery_no+' · '+label(x.inbound_status),'');});}
    }

    function updateKpis(summary){summary=summary||currentSummaryFromRows();qs('[data-kpi-total]').textContent=qty(summary.total_gate_passes);qs('[data-kpi-waiting]').textContent=qty(summary.waiting);qs('[data-kpi-out]').textContent=qty(summary.gate_out);qs('[data-kpi-in]').textContent=qty(summary.gate_in);qs('[data-kpi-returnable]').textContent=qty(summary.returnable_count);}
    function updateScope(meta){var el=qs('[data-scope-label]');if(el&&meta){el.textContent=meta.scope_label||'Current branch';}}
    function renderList(){var list=qs('[data-gate-list]');if(!list){return;}if(!state.rows.length){list.innerHTML='<div class="lgp-empty">No gate passes found. Create one from an outbound dispatch, inbound delivery or manual gate movement.</div>';return;}list.innerHTML=state.rows.map(function(r){var active=state.active&&String(state.active.id)===String(r.id)?' active':'';return '<article class="lgp-pass-row'+active+'" data-id="'+esc(r.id)+'">'+
        '<div class="lgp-row-top"><div class="lgp-row-main"><h3 class="lgp-row-no">'+esc(r.gate_pass_no||'Gate Pass')+'</h3><div class="lgp-row-meta"><span>'+esc(clean(r.reference_label,'Manual'))+'</span><span>'+esc(clean(r.reference_no,''))+'</span></div></div><div>'+statusPill(r.gate_status)+'</div></div>'+
        '<div class="lgp-row-grid"><div class="lgp-mini-stat"><small>Movement</small><strong>'+esc(label(r.gate_pass_type||'outward'))+'</strong></div><div class="lgp-mini-stat"><small>Vehicle</small><strong>'+esc(clean(r.vehicle_no))+'</strong></div><div class="lgp-mini-stat"><small>Driver</small><strong>'+esc(clean(r.driver_name))+'</strong></div></div>'+
        '<div class="lgp-row-meta" style="margin-top:10px">'+typePill(r.gate_pass_type)+'<span class="lgp-pill">'+esc(clean(r.stage,'Waiting'))+'</span></div><div class="lgp-progress"><span style="width:'+qty(r.progress)+'%"></span></div></article>';}).join('');iconRefresh();}

    function stageClass(done,active,hold){if(hold){return 'hold';}if(done){return 'done';}if(active){return 'active';}return '';}
    function renderStages(r){var box=qs('[data-stage-track]');if(!box){return;}if(!r){return;}var s=String(r.gate_status||'created');var type=String(r.gate_pass_type||'outward');var cancelled=s==='cancelled';var moved=s==='checked_out'||s==='checked_in';var closed=s==='checked_in';var sourceDone=sourcePage(r)!=='';var movementLabel=type==='inward'?'Gate In':'Gate Out';var html='';
      html+='<div class="lgp-stage '+stageClass(true,false,false)+'"><i><i data-lucide="file-check-2"></i></i><strong>Issued</strong><small>Pass generated</small></div>';
      html+='<div class="lgp-stage '+stageClass(moved||closed,s==='created',cancelled)+'"><i><i data-lucide="shield-check"></i></i><strong>Security</strong><small>Driver / vehicle check</small></div>';
      html+='<div class="lgp-stage '+stageClass(moved,false,cancelled)+'"><i><i data-lucide="truck"></i></i><strong>'+esc(movementLabel)+'</strong><small>Movement recorded</small></div>';
      html+='<div class="lgp-stage '+stageClass(sourceDone&&moved,sourceDone&&!moved,false)+'"><i><i data-lucide="route"></i></i><strong>Source</strong><small>Dispatch / inbound linked</small></div>';
      html+='<div class="lgp-stage '+stageClass(closed,false,cancelled)+'"><i><i data-lucide="archive"></i></i><strong>Closure</strong><small>Gate cycle complete</small></div>';
      box.innerHTML=html;iconRefresh();}

    function renderInfo(r){var box=qs('[data-active-info]');if(!box){return;}if(!r){box.innerHTML='<div class="lgp-empty">Select a gate pass to view security details.</div>';return;}box.innerHTML=[
        ['Gate pass',r.gate_pass_no],['Reference',clean(r.reference_no,'Manual / Walk-in')],['Source status',label(clean(r.source_status,''))],['Vehicle',r.vehicle_no],['Driver',r.driver_name],['Phone',r.driver_phone],['Direction',r.direction_label],['Warehouse',r.warehouse_name||r.warehouse_code||'—'],['Created',r.created_at]
      ].map(function(x){return '<div class="lgp-info"><small>'+esc(x[0])+'</small><strong>'+esc(clean(x[1]))+'</strong></div>';}).join('');}

    function renderActions(r){var box=qs('[data-action-grid]');if(!box){return;}if(!r){box.innerHTML='';return;}var s=String(r.gate_status||'created');var type=String(r.gate_pass_type||'outward');var src=sourcePage(r);var actions=[];
      if(s==='created'){
        if(type==='inward') actions.push(['Gate In','Vehicle has entered warehouse security gate.','log-in','checked_in','primary']);
        else actions.push(['Gate Out','Vehicle has exited warehouse security gate.','log-out','checked_out','primary']);
        actions.push(['Cancel Pass','Cancel this gate pass if movement will not happen.','x-circle','cancelled','danger']);
      } else if(s==='checked_out') {
        if(type==='returnable'||type==='outward') actions.push(['Close / Gate In','Close the pass when vehicle or returnable material comes back.','log-in','checked_in','primary']);
        actions.push(['Track Live','Open live tracking for active outbound movement.','map-pinned','nav:live-tracking','soft']);
      } else if(s==='checked_in') {
        actions.push(['View Source','Open linked inbound or outbound source page.','external-link','nav:'+src,'soft']);
      } else if(s==='cancelled') {
        actions.push(['Re-create Pass','Create a fresh gate pass from the same source if required.','plus','modal','soft']);
      }
      if(src){actions.push([src==='outbound-dispatch'?'Open Dispatch':'Open Inbound','Go to the linked operational page for this movement.','arrow-up-right','nav:'+src,'soft']);}
      if(r.reference_type==='outbound_dispatch'){actions.push(['Open POD','Go to Proof of Delivery after dispatch reaches customer.','file-check-2','nav:proof-of-delivery','soft']);}
      box.innerHTML=actions.map(function(a){var cls='lgp-btn';if(a[4]==='primary')cls+=' lgp-btn-primary';if(a[4]==='danger')cls+=' lgp-btn-danger';if(a[4]==='soft')cls+=' lgp-btn-soft';return '<div class="lgp-action-tile"><div><strong><i data-lucide="'+esc(a[2])+'"></i> '+esc(a[0])+'</strong><p>'+esc(a[1])+'</p></div><button class="'+cls+'" type="button" data-action="'+esc(a[3])+'">'+esc(a[0])+'</button></div>';}).join('');iconRefresh();}

    function renderTimeline(r){var box=qs('[data-timeline]');if(!box){return;}if(!r||!Array.isArray(r.timeline)||!r.timeline.length){box.innerHTML='<div class="lgp-empty">No timeline available.</div>';return;}box.innerHTML=r.timeline.map(function(x){var st=x.state||'pending';return '<div class="lgp-step '+esc(st)+'"><span class="lgp-step-dot"><i data-lucide="'+(st==='hold'?'x':'check')+'"></i></span><div><strong>'+esc(x.label||'Step')+'</strong><span>'+esc(clean(x.time,''))+'</span></div><span class="lgp-pill">'+esc(label(st))+'</span></div>';}).join('');iconRefresh();}
    function renderItems(r){var body=qs('[data-items-body]');if(!body){return;}var items=(r&&Array.isArray(r.items_preview))?r.items_preview:[];if(!items.length){body.innerHTML='<tr><td colspan="3">No linked item preview yet.</td></tr>';return;}body.innerHTML=items.slice(0,8).map(function(x){return '<tr><td><strong>'+esc(clean(x.item_name,'Item'))+'</strong><br><span>'+esc(clean(x.item_code||x.sku,''))+'</span></td><td>'+esc(clean(x.batch_no||x.serial_no||x.trace_no,''))+'</td><td class="lgp-num">'+esc(clean(x.quantity||x.qty,''))+'</td></tr>';}).join('');}

    function renderPreview(){var r=state.active;var status=qs('[data-active-status]');var type=qs('[data-active-type]');var msg=qs('[data-flow-message]');var note=qs('[data-flow-note]');if(!r){if(status){status.className='lgp-pill';status.textContent='No pass';}if(type){type.className='lgp-pill';type.textContent='Movement';}if(msg){msg.textContent='Choose a gate pass';}if(note){note.textContent='Create or select a gate pass to update the security workflow.';}renderInfo(null);renderActions(null);renderTimeline(null);renderItems(null);return;}if(status){status.className='lgp-pill '+statusClass(r.gate_status);status.textContent=label(r.gate_status||'created');}if(type){type.className='lgp-pill '+typeClass(r.gate_pass_type);type.textContent=label(r.gate_pass_type||'outward');}if(msg){msg.textContent=r.gate_pass_no+' · '+label(r.gate_status||'created');}if(note){note.textContent=(r.stage||'Gate movement')+' · '+clean(r.reference_label,'Manual')+' · '+clean(r.reference_no,'');}renderStages(r);renderInfo(r);renderActions(r);renderTimeline(r);renderItems(r);}

    function loadData(){return requestJson(buildQuery(listUrl)).then(function(json){var data=json.data||{};state.rows=Array.isArray(data.rows)?data.rows:[];state.dropdowns=data.dropdowns||state.dropdowns;if(state.active){var keep=state.rows.filter(function(x){return String(x.id)===String(state.active.id);})[0];state.active=keep||state.rows[0]||null;}else{state.active=state.rows[0]||null;}fillDropdowns();updateKpis(data.summary||currentSummaryFromRows());updateScope(data.meta||{});renderList();renderPreview();return data;}).catch(function(err){console.error(err);toast(err.message||'Unable to load gate passes.','bad');});}
    function setStatus(id,status){if(!id){return;}return requestJson(withContext(statusUrl),{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},body:JSON.stringify({id:id,status:status})}).then(function(){toast('Gate pass status updated.','');return loadData();}).catch(function(err){toast(err.message||'Unable to update status.','bad');});}
    function saveGatePass(){var payload={gate_pass_type:qs('[data-form-type]').value,gate_status:qs('[data-form-status]').value,reference_type:qs('[data-form-ref-type]').value,reference_id:qs('[data-form-ref-id]').value,branch_id:qs('[data-form-branch]').value,vehicle_no:qs('[data-form-vehicle]').value,driver_name:qs('[data-form-driver]').value,driver_phone:qs('[data-form-phone]').value};requestJson(withContext(saveUrl),{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},body:JSON.stringify(payload)}).then(function(json){toast((json.data&&json.data.already_exists)?'Gate pass already exists for this source.':'Gate pass saved.','');var modal=qs('[data-modal]');if(modal){modal.classList.remove('show');}return loadData();}).catch(function(err){toast(err.message||'Unable to save gate pass.','bad');});}
    function exportCsv(){var lines=[['Gate Pass','Type','Status','Reference','Vehicle','Driver','Phone','Created']];state.rows.forEach(function(r){lines.push([r.gate_pass_no,r.gate_pass_type,r.gate_status,r.reference_no,r.vehicle_no,r.driver_name,r.driver_phone,r.created_at]);});var csv=lines.map(function(row){return row.map(function(c){return '"'+String(c==null?'':c).replace(/"/g,'""')+'"';}).join(',');}).join('\n');var a=document.createElement('a');a.href=URL.createObjectURL(new Blob([csv],{type:'text/csv'}));a.download='gate-pass.csv';a.click();setTimeout(function(){URL.revokeObjectURL(a.href);},500);}
    function applyReferenceHelper(value){if(!value){return;}var p=value.split(':');var type=p[0]||'';var id=p[1]||'';qs('[data-form-ref-type]').value=type;qs('[data-form-ref-id]').value=id;if(type==='outbound_dispatch'){qs('[data-form-type]').value='outward';(state.dropdowns.outbound_dispatches||[]).forEach(function(x){if(String(x.id)===String(id)){qs('[data-form-vehicle]').value=x.vehicle_no||'';qs('[data-form-driver]').value=x.driver_name||'';}});}if(type==='inbound_delivery'){qs('[data-form-type]').value='inward';(state.dropdowns.inbound_deliveries||[]).forEach(function(x){if(String(x.id)===String(id)){qs('[data-form-vehicle]').value=x.vehicle_no||'';qs('[data-form-driver]').value=x.driver_name||'';}});}}

    root.addEventListener('click',function(e){var btn=e.target.closest('button');var row=e.target.closest('[data-id]');if(row&&!btn){state.active=state.rows.filter(function(x){return String(x.id)===String(row.getAttribute('data-id'));})[0]||state.active;renderList();renderPreview();return;}if(!btn){return;}if(btn.matches('[data-refresh]')){loadData();return;}if(btn.matches('[data-export]')){exportCsv();return;}if(btn.matches('[data-open-gate-modal]')){qs('[data-modal]').classList.add('show');iconRefresh();return;}if(btn.matches('[data-close-modal]')){qs('[data-modal]').classList.remove('show');return;}if(btn.matches('[data-save]')){saveGatePass();return;}if(btn.hasAttribute('data-action')){var action=btn.getAttribute('data-action');if(action==='modal'){qs('[data-modal]').classList.add('show');return;}if(action.indexOf('nav:')===0){var page=action.substring(4);if(page){openShellPage(page,state.active?{source_gate_pass_id:state.active.id,source_reference_id:state.active.reference_id}:null);}return;}if(state.active&&state.active.id){setStatus(state.active.id,action);}return;}});
    root.addEventListener('change',function(e){var t=e.target;if(t.matches('[data-filter-branch]')){state.filters.logistics_branch_id=t.value||'0';loadData();return;}if(t.matches('[data-filter-type]')){state.filters.gate_pass_type=t.value||'all';loadData();return;}if(t.matches('[data-filter-status]')){state.filters.status=t.value||'all';loadData();return;}if(t.matches('[data-ref-helper]')){applyReferenceHelper(t.value);return;}if(t.matches('[data-form-ref-type]')){if(t.value==='inbound_delivery'){qs('[data-form-type]').value='inward';}if(t.value==='outbound_dispatch'){qs('[data-form-type]').value='outward';}}});
    root.addEventListener('input',function(e){if(e.target.matches('[data-filter-search]')){state.filters.search=e.target.value||'';clearTimeout(root._searchTimer);root._searchTimer=setTimeout(loadData,260);}});
    var modal=qs('[data-modal]');if(modal){modal.addEventListener('click',function(e){if(e.target===modal){modal.classList.remove('show');}});}document.addEventListener('keydown',function(e){if(e.key==='Escape'){var m=qs('[data-modal]');if(m){m.classList.remove('show');}}});
    loadData();iconRefresh();
  })();
  </script>
</section>
