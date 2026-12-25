<?php
$listUrl = site_url('api/v1/inventory/logistics/proof-of-delivery');
$saveUrl = site_url('api/v1/inventory/logistics/proof-of-delivery/save');
$verifyUrl = site_url('api/v1/inventory/logistics/proof-of-delivery/verify');
$outboundStatusUrl = site_url('api/v1/inventory/logistics/outbound-dispatch/status');
?>
<section class="podx-page logistics-pod-page" id="logisticsProofOfDeliveryPage" data-page="proof-of-delivery">
  <style>
    .podx-page{display:grid;gap:16px;width:100%;max-width:100%;min-width:0;overflow-x:hidden;color:var(--inv-text);}
    .podx-page *{box-sizing:border-box;}
    .podx-head{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;flex-wrap:wrap;min-width:0;}
    .podx-kicker{display:inline-flex;align-items:center;gap:7px;min-height:26px;width:max-content;max-width:100%;padding:4px 9px;border:1px solid var(--inv-border);border-radius:var(--inv-radius-sm);background:var(--inv-surface);color:var(--inv-muted);font-size:12px;font-weight:600;margin-bottom:8px;}
    .podx-title{margin:0;color:var(--inv-text);font-size:24px;line-height:1.15;font-weight:600;letter-spacing:-.02em;}
    .podx-subtitle{margin:7px 0 0;max-width:820px;color:var(--inv-muted);font-size:13px;line-height:1.55;font-weight:500;}
    .podx-actions{display:flex;align-items:center;justify-content:flex-end;gap:8px;flex-wrap:wrap;}
    .podx-btn{min-height:36px;border:1px solid var(--inv-border);border-radius:var(--inv-radius-sm);background:var(--inv-surface);color:var(--inv-text);display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:8px 11px;font-size:12px;font-weight:600;line-height:1;cursor:pointer;text-decoration:none;transition:background .16s ease,border-color .16s ease,transform .16s ease,opacity .16s ease;white-space:nowrap;}
    .podx-btn:hover{background:var(--inv-surface-soft);border-color:var(--inv-border-strong);}
    .podx-btn:disabled{opacity:.55;cursor:not-allowed;transform:none;}
    .podx-btn svg{width:16px;height:16px;stroke-width:2;}
    .podx-btn-icon{width:34px;height:34px;min-height:34px;padding:0;}
    .podx-btn-primary{background:var(--inv-primary);border-color:var(--inv-primary);color:var(--inv-surface);}
    .podx-btn-primary:hover{background:var(--inv-primary-hover);border-color:var(--inv-primary-hover);}
    .podx-btn-soft{background:var(--inv-primary-soft);color:var(--inv-text-soft);}
    .podx-btn-blue{background:var(--inv-blue-soft);border-color:var(--inv-blue-soft);color:var(--inv-blue);}
    .podx-btn-green{background:var(--inv-emerald-soft);border-color:var(--inv-emerald-soft);color:var(--inv-emerald);}
    .podx-btn-amber{background:var(--inv-amber-soft);border-color:var(--inv-amber-soft);color:var(--inv-amber);}
    .podx-kpis{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px;min-width:0;}
    .podx-kpi{min-width:0;min-height:104px;padding:15px;border:1px solid var(--inv-border);border-radius:var(--inv-radius-md);background:var(--inv-surface);box-shadow:var(--inv-shadow-sm);display:flex;align-items:flex-start;justify-content:space-between;gap:12px;overflow:hidden;position:relative;}
    .podx-kpi:before{content:"";position:absolute;left:0;top:16px;bottom:16px;width:3px;border-radius:0 99px 99px 0;background:var(--inv-slate);opacity:.7;}
    .podx-kpi[data-tone="blue"]:before{background:var(--inv-blue);}.podx-kpi[data-tone="green"]:before{background:var(--inv-emerald);}.podx-kpi[data-tone="amber"]:before{background:var(--inv-amber);}.podx-kpi[data-tone="red"]:before{background:var(--inv-red);}.podx-kpi[data-tone="violet"]:before{background:var(--inv-violet);}
    .podx-kpi small{display:block;color:var(--inv-muted);font-size:11px;line-height:1.2;font-weight:600;text-transform:uppercase;letter-spacing:.04em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .podx-kpi strong{display:block;margin-top:12px;color:var(--inv-text);font-size:26px;line-height:1;font-weight:600;letter-spacing:-.03em;}
    .podx-kpi span{display:block;margin-top:9px;color:var(--inv-muted);font-size:12px;font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .podx-icon{width:38px;height:38px;border-radius:var(--inv-radius-md);display:grid;place-items:center;flex:0 0 auto;background:var(--inv-slate-soft);color:var(--inv-slate);}
    .podx-icon svg{width:18px;height:18px;stroke-width:2;}
    .podx-icon.blue{background:var(--inv-blue-soft);color:var(--inv-blue);}.podx-icon.green{background:var(--inv-emerald-soft);color:var(--inv-emerald);}.podx-icon.amber{background:var(--inv-amber-soft);color:var(--inv-amber);}.podx-icon.red{background:var(--inv-red-soft);color:var(--inv-red);}.podx-icon.violet{background:var(--inv-violet-soft);color:var(--inv-violet);}
    .podx-card{min-width:0;border:1px solid var(--inv-border);border-radius:var(--inv-radius-md);background:var(--inv-surface);box-shadow:var(--inv-shadow-sm);overflow:hidden;}
    .podx-card-head{padding:14px 15px;border-bottom:1px solid var(--inv-border);display:flex;align-items:flex-start;justify-content:space-between;gap:12px;min-width:0;}
    .podx-card-title{margin:0;color:var(--inv-text);font-size:15px;font-weight:600;letter-spacing:-.01em;}
    .podx-card-desc{margin:4px 0 0;color:var(--inv-muted);font-size:12px;line-height:1.45;font-weight:500;}
    .podx-workflow{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:8px;padding:12px;background:var(--inv-surface);}
    .podx-stage{min-width:0;border:1px solid var(--inv-border);border-radius:var(--inv-radius-md);background:var(--inv-surface-soft);padding:10px;display:flex;align-items:center;gap:9px;}
    .podx-stage-dot{width:24px;height:24px;border-radius:99px;border:1px solid var(--inv-border);background:var(--inv-surface);color:var(--inv-muted);display:grid;place-items:center;flex:0 0 auto;}
    .podx-stage.done .podx-stage-dot{border-color:var(--inv-emerald);background:var(--inv-emerald-soft);color:var(--inv-emerald);}
    .podx-stage.active .podx-stage-dot{border-color:var(--inv-blue);background:var(--inv-blue-soft);color:var(--inv-blue);}
    .podx-stage.blocked .podx-stage-dot{border-color:var(--inv-red);background:var(--inv-red-soft);color:var(--inv-red);}
    .podx-stage strong{display:block;color:var(--inv-text);font-size:12px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .podx-stage span{display:block;margin-top:2px;color:var(--inv-muted);font-size:11px;font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .podx-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,420px),1fr));gap:14px;align-items:start;min-width:0;max-width:100%;overflow:hidden;}
    .podx-queue,.podx-detail{height:auto;min-height:520px;display:flex;flex-direction:column;min-width:0;max-width:100%;overflow:hidden;}
    .podx-toolbar{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,138px),1fr));gap:8px;padding:12px;border-bottom:1px solid var(--inv-border);background:var(--inv-surface-soft);min-width:0;max-width:100%;}
    .podx-input,.podx-select,.podx-textarea{width:100%;min-height:36px;border:1px solid var(--inv-control-border);border-radius:var(--inv-radius-sm);background:var(--inv-surface);color:var(--inv-text);outline:0;padding:8px 10px;font-size:12px;font-weight:500;min-width:0;}
    .podx-textarea{min-height:90px;resize:vertical;}
    .podx-input:focus,.podx-select:focus,.podx-textarea:focus{border-color:var(--inv-blue);box-shadow:0 0 0 3px var(--inv-blue-soft);}
    .podx-list{flex:1;min-height:240px;max-height:560px;overflow:auto;padding:10px;display:grid;align-content:start;gap:9px;background:linear-gradient(180deg,var(--inv-surface),var(--inv-surface-soft));}
    .podx-row{width:100%;border:1px solid var(--inv-border);border-radius:var(--inv-radius-md);background:var(--inv-surface);padding:12px;text-align:left;color:var(--inv-text);display:grid;gap:10px;cursor:pointer;transition:border-color .16s ease,box-shadow .16s ease,transform .16s ease;}
    .podx-row:hover,.podx-row.is-active{border-color:var(--inv-border-strong);box-shadow:var(--inv-shadow-md);transform:translateY(-1px);}
    .podx-row.is-active{border-color:var(--inv-blue);}
    .podx-row-top{display:flex;align-items:center;justify-content:space-between;gap:10px;min-width:0;}
    .podx-row-no{min-width:0;color:var(--inv-text);font-size:13px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .podx-row-sub{margin-top:4px;color:var(--inv-muted);font-size:12px;font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .podx-mini-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:7px;}
    .podx-mini{border:1px solid var(--inv-border);border-radius:var(--inv-radius-sm);background:var(--inv-surface-soft);padding:7px;min-width:0;}
    .podx-mini small{display:block;color:var(--inv-muted);font-size:10px;font-weight:600;text-transform:uppercase;letter-spacing:.04em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .podx-mini strong{display:block;margin-top:4px;color:var(--inv-text);font-size:12px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .podx-detail-body{flex:1;min-height:240px;overflow:auto;padding:14px;display:grid;align-content:start;gap:12px;}
    .podx-hero{border:1px solid var(--inv-border);border-radius:var(--inv-radius-md);background:radial-gradient(circle at top right,var(--inv-blue-soft),transparent 42%),var(--inv-surface-soft);padding:14px;display:grid;gap:12px;min-width:0;}
    .podx-hero-top{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;min-width:0;}
    .podx-hero h3{margin:0;color:var(--inv-text);font-size:18px;font-weight:600;letter-spacing:-.02em;}
    .podx-hero p{margin:5px 0 0;color:var(--inv-muted);font-size:12px;line-height:1.45;font-weight:500;}
    .podx-progress{height:8px;border-radius:99px;background:var(--inv-border);overflow:hidden;}
    .podx-progress span{display:block;height:100%;width:0;border-radius:inherit;background:var(--inv-blue);transition:width .22s ease;}
    .podx-info-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:9px;}
    .podx-info{border:1px solid var(--inv-border);border-radius:var(--inv-radius-md);background:var(--inv-surface);padding:10px;min-width:0;}
    .podx-info small{display:block;color:var(--inv-muted);font-size:10px;font-weight:600;text-transform:uppercase;letter-spacing:.04em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .podx-info strong{display:block;margin-top:5px;color:var(--inv-text);font-size:13px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .podx-info span{display:block;margin-top:3px;color:var(--inv-muted);font-size:11px;font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .podx-split{display:grid;grid-template-columns:minmax(0,1fr) minmax(280px,.8fr);gap:12px;min-width:0;}
    .podx-timeline{display:grid;gap:9px;padding:12px;}
    .podx-step{display:grid;grid-template-columns:26px minmax(0,1fr);gap:9px;align-items:start;min-width:0;}
    .podx-step-dot{width:26px;height:26px;border-radius:99px;border:1px solid var(--inv-border);background:var(--inv-surface);color:var(--inv-muted);display:grid;place-items:center;}
    .podx-step.done .podx-step-dot{border-color:var(--inv-emerald);background:var(--inv-emerald-soft);color:var(--inv-emerald);}
    .podx-step.active .podx-step-dot{border-color:var(--inv-blue);background:var(--inv-blue-soft);color:var(--inv-blue);}
    .podx-step.blocked .podx-step-dot{border-color:var(--inv-red);background:var(--inv-red-soft);color:var(--inv-red);}
    .podx-step strong{display:block;color:var(--inv-text);font-size:12px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .podx-step span{display:block;margin-top:2px;color:var(--inv-muted);font-size:11px;font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .podx-proof-card{padding:12px;display:grid;gap:10px;}
    .podx-proof-box{border:1px dashed var(--inv-border-strong);border-radius:var(--inv-radius-md);background:var(--inv-surface-soft);padding:14px;display:grid;place-items:center;text-align:center;min-height:130px;}
    .podx-proof-box svg{width:30px;height:30px;color:var(--inv-muted);margin-bottom:8px;}
    .podx-proof-box strong{display:block;color:var(--inv-text);font-size:13px;font-weight:600;}
    .podx-proof-box span{display:block;margin-top:4px;color:var(--inv-muted);font-size:12px;font-weight:500;line-height:1.4;}
    .podx-items{display:grid;gap:7px;padding:12px;}
    .podx-item{display:flex;align-items:center;justify-content:space-between;gap:10px;border:1px solid var(--inv-border);border-radius:var(--inv-radius-sm);background:var(--inv-surface-soft);padding:9px;min-width:0;}
    .podx-item strong{display:block;color:var(--inv-text);font-size:12px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .podx-item span{display:block;margin-top:3px;color:var(--inv-muted);font-size:11px;font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .podx-badge{display:inline-flex;align-items:center;justify-content:center;gap:5px;min-height:24px;padding:4px 8px;border-radius:var(--inv-radius-sm);font-size:11px;font-weight:600;line-height:1;white-space:nowrap;border:1px solid var(--inv-border);background:var(--inv-surface-soft);color:var(--inv-muted);}
    .podx-badge.pending{background:var(--inv-amber-soft);border-color:var(--inv-amber-soft);color:var(--inv-amber);}.podx-badge.submitted{background:var(--inv-blue-soft);border-color:var(--inv-blue-soft);color:var(--inv-blue);}.podx-badge.verified{background:var(--inv-emerald-soft);border-color:var(--inv-emerald-soft);color:var(--inv-emerald);}.podx-badge.rejected{background:var(--inv-red-soft);border-color:var(--inv-red-soft);color:var(--inv-red);}.podx-badge.transit{background:var(--inv-cyan-soft);border-color:var(--inv-cyan-soft);color:var(--inv-cyan);}.podx-badge.slate{background:var(--inv-slate-soft);border-color:var(--inv-slate-soft);color:var(--inv-slate);}
    .podx-empty{min-height:180px;border:1px dashed var(--inv-border-strong);border-radius:var(--inv-radius-md);background:var(--inv-surface);display:grid;place-items:center;align-content:center;text-align:center;padding:24px;color:var(--inv-muted);}
    .podx-empty strong{display:block;color:var(--inv-text);font-size:14px;font-weight:600;margin-bottom:5px;}
    .podx-empty span{font-size:12px;font-weight:500;line-height:1.45;}
    .podx-toast{position:fixed;right:22px;bottom:22px;z-index:2500;min-width:240px;max-width:360px;padding:12px 14px;border-radius:var(--inv-radius-md);background:var(--inv-text);color:var(--inv-surface);box-shadow:var(--inv-shadow-md);font-size:13px;font-weight:600;opacity:0;pointer-events:none;transform:translateY(8px);transition:opacity .18s ease,transform .18s ease;}
    .podx-toast.show{opacity:1;transform:translateY(0);}
    .podx-toast.bad{background:var(--inv-red);color:#fff;}.podx-toast.ok{background:var(--inv-emerald);color:#fff;}
    .podx-modal{position:fixed;inset:0;z-index:2200;display:none;align-items:flex-start;justify-content:center;padding:18px;background:rgba(16,24,40,.48);overflow:auto;}
    .podx-modal.show{display:flex;}
    .podx-modal-card{width:min(720px,100%);background:var(--inv-surface);border:1px solid var(--inv-border);border-radius:var(--inv-radius-md);box-shadow:var(--inv-shadow-md);overflow:hidden;}
    .podx-modal-head{padding:15px;border-bottom:1px solid var(--inv-border);display:flex;align-items:flex-start;justify-content:space-between;gap:12px;}
    .podx-modal-body{padding:15px;display:grid;gap:12px;}
    .podx-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:11px;}
    .podx-field label{display:block;margin-bottom:6px;color:var(--inv-text-soft);font-size:12px;font-weight:600;}
    .podx-field-wide{grid-column:1/-1;}
    .podx-modal-foot{padding:13px 15px;border-top:1px solid var(--inv-border);display:flex;align-items:center;justify-content:flex-end;gap:8px;flex-wrap:wrap;background:var(--inv-surface-soft);}
    @media(max-width:1240px){.podx-kpis{grid-template-columns:repeat(3,minmax(0,1fr));}.podx-grid{grid-template-columns:1fr;}.podx-queue,.podx-detail{height:auto;min-height:420px;}.podx-list{max-height:460px;}.podx-info-grid{grid-template-columns:repeat(2,minmax(0,1fr));}}
    @media(max-width:760px){.podx-title{font-size:21px;}.podx-kpis{grid-template-columns:1fr;}.podx-toolbar{grid-template-columns:1fr;}.podx-mini-grid{grid-template-columns:1fr;}.podx-info-grid,.podx-split,.podx-form-grid{grid-template-columns:1fr;}.podx-workflow{grid-template-columns:1fr;}.podx-head{align-items:stretch;}.podx-actions{justify-content:flex-start;}.podx-queue,.podx-detail{min-height:auto;height:auto;}.podx-list,.podx-detail-body{max-height:none;}.podx-modal{padding:10px;}.podx-toast{left:12px;right:12px;bottom:12px;max-width:none;}}


    /* POD layout polish: equal queue/detail cards, internal scrolling, centered modal */
    .podx-grid{grid-template-columns:minmax(360px,.92fr) minmax(460px,1.08fr);align-items:stretch;overflow:visible;}
    .podx-queue,.podx-detail{height:min(560px,calc(100vh - 350px));min-height:430px;max-height:620px;display:flex;flex-direction:column;}
    .podx-queue .podx-card-head,.podx-detail .podx-card-head{flex:0 0 auto;}
    .podx-toolbar{flex:0 0 auto;}
    .podx-list{flex:1 1 auto;min-height:0;height:auto;max-height:none;overflow-y:auto;overflow-x:hidden;align-content:start;background:var(--inv-surface-soft);}
    .podx-detail-body{flex:1 1 auto;min-height:0;height:auto;max-height:none;overflow-y:auto;overflow-x:hidden;align-content:start;}
    .podx-row{min-height:auto;}
    .podx-card-head .podx-actions{flex:0 0 auto;}
    .podx-modal{align-items:center;justify-content:center;padding:24px;overflow:auto;}
    .podx-modal-card{width:min(640px,calc(100vw - 48px));max-height:calc(100vh - 48px);display:flex;flex-direction:column;margin:auto;}
    .podx-modal-head,.podx-modal-foot{flex:0 0 auto;}
    .podx-modal-body{flex:1 1 auto;min-height:0;overflow-y:auto;overflow-x:hidden;}
    .podx-proof-box{min-height:112px;}
    @media(max-width:1240px){.podx-grid{grid-template-columns:1fr;}.podx-queue,.podx-detail{height:520px;min-height:420px;max-height:none;}.podx-list,.podx-detail-body{max-height:none;}}
    @media(max-width:760px){.podx-queue,.podx-detail{height:auto;min-height:auto;}.podx-list{max-height:360px;}.podx-detail-body{max-height:none;}.podx-modal{align-items:flex-start;padding:10px;}.podx-modal-card{width:100%;max-height:calc(100vh - 20px);}.podx-modal-body{max-height:calc(100vh - 170px);}}
  </style>

  <div class="podx-head">
    <div>
      <div class="podx-kicker"><i data-lucide="badge-check"></i> Logistics control · Proof of Delivery</div>
      <h1 class="podx-title">Proof of Delivery</h1>
      <p class="podx-subtitle">Capture receiver confirmation, verify delivery closure, and keep outbound dispatch, gate pass, live tracking, and POD statuses aligned. POD confirms delivery only; it does not change stock quantity.</p>
    </div>
    <div class="podx-actions">
      <button class="podx-btn podx-btn-soft" type="button" data-open-page="outbound-dispatch"><i data-lucide="truck"></i> Outbound Dispatch</button>
      <button class="podx-btn podx-btn-soft" type="button" data-open-page="gate-pass"><i data-lucide="door-open"></i> Gate Pass</button>
      <button class="podx-btn podx-btn-blue" type="button" data-open-page="live-tracking"><i data-lucide="map-pin"></i> Live Tracking</button>
      <button class="podx-btn" type="button" data-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
    </div>
  </div>

  <div class="podx-kpis" aria-label="Proof of delivery summary">
    <div class="podx-kpi" data-tone="blue"><div><small>Total Dispatches</small><strong data-kpi="total">0</strong><span>Outbound records in scope</span></div><div class="podx-icon blue"><i data-lucide="boxes"></i></div></div>
    <div class="podx-kpi" data-tone="amber"><div><small>POD Pending</small><strong data-kpi="pending">0</strong><span>Delivered/proof not captured</span></div><div class="podx-icon amber"><i data-lucide="clock-3"></i></div></div>
    <div class="podx-kpi" data-tone="violet"><div><small>Proof Captured</small><strong data-kpi="submitted">0</strong><span>Waiting final verification</span></div><div class="podx-icon violet"><i data-lucide="file-check-2"></i></div></div>
    <div class="podx-kpi" data-tone="green"><div><small>Verified / Closed</small><strong data-kpi="verified">0</strong><span>Receiver confirmed</span></div><div class="podx-icon green"><i data-lucide="shield-check"></i></div></div>
    <div class="podx-kpi" data-tone="blue"><div><small>Gate Linked</small><strong data-kpi="gate">0</strong><span>Gate pass reference exists</span></div><div class="podx-icon blue"><i data-lucide="route"></i></div></div>
  </div>

  <div class="podx-card">
    <div class="podx-card-head">
      <div>
        <h2 class="podx-card-title">POD workflow sync</h2>
        <p class="podx-card-desc">Current selected dispatch moves through gate, route, proof capture, verification and closure.</p>
      </div>
      <span class="podx-badge" data-active-status>Waiting selection</span>
    </div>
    <div class="podx-workflow" data-workflow></div>
  </div>

  <div class="podx-grid">
    <div class="podx-card podx-queue">
      <div class="podx-card-head">
        <div>
          <h2 class="podx-card-title">Delivery confirmation queue</h2>
          <p class="podx-card-desc"><span data-count-label>0 records</span> · Filter by status, warehouse, branch, receiver, driver or dispatch number.</p>
        </div>
        <button class="podx-btn podx-btn-primary" type="button" data-capture-selected><i data-lucide="upload-cloud"></i> Capture POD</button>
      </div>
      <div class="podx-toolbar">
        <select class="podx-select" data-filter-branch></select>
        <select class="podx-select" data-filter-warehouse></select>
        <select class="podx-select" data-filter-status></select>
        <input class="podx-input" type="search" placeholder="Search dispatch, receiver, driver..." data-search>
      </div>
      <div class="podx-list" data-list></div>
    </div>

    <div class="podx-card podx-detail">
      <div class="podx-card-head">
        <div>
          <h2 class="podx-card-title">Selected delivery record</h2>
          <p class="podx-card-desc">Capture proof, verify receiver, or navigate back to related logistics pages.</p>
        </div>
        <div class="podx-actions">
          <button class="podx-btn podx-btn-blue" type="button" data-open-live><i data-lucide="map"></i> Track</button>
          <button class="podx-btn podx-btn-soft" type="button" data-open-gate><i data-lucide="door-open"></i> Gate</button>
          <button class="podx-btn podx-btn-green" type="button" data-verify-selected><i data-lucide="check-circle-2"></i> Verify</button>
        </div>
      </div>
      <div class="podx-detail-body" data-detail></div>
    </div>
  </div>

  <div class="podx-modal" data-modal aria-hidden="true">
    <div class="podx-modal-card" role="dialog" aria-modal="true" aria-labelledby="podxModalTitle">
      <div class="podx-modal-head">
        <div>
          <h2 class="podx-card-title" id="podxModalTitle">Capture proof of delivery</h2>
          <p class="podx-card-desc">This will save receiver proof and close the delivery confirmation stage for the selected dispatch.</p>
        </div>
        <button class="podx-btn podx-btn-icon" type="button" data-close-modal aria-label="Close"><i data-lucide="x"></i></button>
      </div>
      <div class="podx-modal-body">
        <input type="hidden" data-form-dispatch>
        <div class="podx-form-grid">
          <div class="podx-field">
            <label>Proof type</label>
            <select class="podx-select" data-form-proof-type>
              <option value="remarks">Remarks / manual confirmation</option>
              <option value="otp">OTP confirmation</option>
              <option value="signature">Receiver signature</option>
              <option value="photo">Delivery photo</option>
              <option value="document">Signed document</option>
            </select>
          </div>
          <div class="podx-field">
            <label>Receiver name</label>
            <input class="podx-input" type="text" data-form-receiver placeholder="Receiver name">
          </div>
          <div class="podx-field">
            <label>Receiver phone</label>
            <input class="podx-input" type="text" data-form-phone placeholder="Phone number">
          </div>
          <div class="podx-field">
            <label>Delivery location</label>
            <input class="podx-input" type="text" data-form-location placeholder="Customer location / site">
          </div>
          <div class="podx-field podx-field-wide">
            <label>Proof note / OTP / document reference</label>
            <textarea class="podx-textarea" data-form-remarks placeholder="Example: Delivered to security desk, OTP verified, cartons received in good condition."></textarea>
          </div>
        </div>
        <div class="podx-proof-box">
          <i data-lucide="image-up"></i>
          <strong>Attachment placeholder</strong>
          <span>Attachment upload is not wired up yet. This can later connect to document storage / photo / signature capture without changing the POD workflow.</span>
        </div>
      </div>
      <div class="podx-modal-foot">
        <button class="podx-btn" type="button" data-close-modal>Cancel</button>
        <button class="podx-btn podx-btn-primary" type="button" data-save-proof><i data-lucide="save"></i> Save & close delivery</button>
      </div>
    </div>
  </div>

  <div class="podx-toast" data-toast></div>

  <script>
    (function(){
      var root = document.getElementById('logisticsProofOfDeliveryPage');
      if (!root || root.dataset.ready === '1') return;
      root.dataset.ready = '1';

      var urls = {
        list: <?= json_encode($listUrl); ?>,
        save: <?= json_encode($saveUrl); ?>,
        verify: <?= json_encode($verifyUrl); ?>,
        status: <?= json_encode($outboundStatusUrl); ?>
      };
      var state = { rows: [], active: null, loadFailed: false, filters: { logistics_branch_id: '', warehouse_id: '0', status: 'all', search: '' }, dropdowns: {} };

      function qs(sel){ return root.querySelector(sel); }
      function esc(v){ return String(v == null ? '' : v).replace(/[&<>"']/g,function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]; }); }
      function titleStatus(s){ return String(s || '').replace(/_/g,' ').replace(/\b\w/g,function(m){ return m.toUpperCase(); }); }
      function refreshIcons(){ if(window.lucide && window.lucide.createIcons) window.lucide.createIcons(); }
      function toast(msg,tone){ var el=qs('[data-toast]'); if(!el) return; el.className='podx-toast show '+(tone||'ok'); el.textContent=msg; clearTimeout(toast.t); toast.t=setTimeout(function(){ el.className='podx-toast'; },3600); }
      function withContext(url, extra){ var p=new URLSearchParams(window.location.search||''); p.set('page','proof-of-delivery'); if(extra){ Object.keys(extra).forEach(function(k){ if(extra[k]!==undefined && extra[k]!==null && extra[k]!== '') p.set(k,extra[k]); }); } return url + '?' + p.toString(); }
      function requestJson(url, options){ return fetch(url,Object.assign({headers:{'X-Requested-With':'XMLHttpRequest'}},options||{})).then(function(res){ return res.json().catch(function(){return {};}).then(function(json){ if(!res.ok || json.success===false) throw new Error(json.message || 'Request failed'); return json; }); }); }
      function navigate(page, extra){ var p=new URLSearchParams(window.location.search||''); p.set('page',page); if(extra){ Object.keys(extra).forEach(function(k){ if(extra[k]!==undefined && extra[k]!==null && extra[k]!== '') p.set(k,extra[k]); }); } window.location.href = window.location.pathname + '?' + p.toString(); }
      function setText(sel,val){ var el=qs(sel); if(el) el.textContent=val; }
      function proofStatus(row){ return String((row||{}).pod_status || 'pending'); }
      function badge(status){ return '<span class="podx-badge '+esc(status)+'">'+esc(labelStatus(status))+'</span>'; }
      function labelStatus(status){ var map={pending:'Pending POD',submitted:'Proof Captured',verified:'Verified / Closed',rejected:'Rejected',transit:'In Transit'}; return map[status] || titleStatus(status); }
      function receiver(row){ return row && row.receiver ? row.receiver : {}; }
      function selectedId(){ return state.active ? Number(state.active.id||0) : 0; }
      function canOpenTracking(row){ var s=String((row||{}).dispatch_status||''); return ['dispatched','in_transit','delivered'].indexOf(s) !== -1; }

      function buildTimeline(row){
        var dispatch=String(row.dispatch_status||''); var pod=proofStatus(row);
        return [
          {label:'Dispatch created',state:'done',time:row.created_at||row.dispatch_date||'Created'},
          {label:'Gate out',state:row.checked_out_at || ['dispatched','in_transit','delivered'].indexOf(dispatch)!==-1 ? 'done':'pending',time:row.checked_out_at||''},
          {label:'In transit',state:['in_transit','delivered'].indexOf(dispatch)!==-1 ? 'done' : (dispatch==='dispatched'?'active':'pending'),time:row.route_updated_at||''},
          {label:'Proof captured',state:['submitted','verified'].indexOf(pod)!==-1 ? 'done':'pending',time:row.latest_uploaded_at||row.last_proof_at||''},
          {label:'Verified / closed',state:pod==='verified'?'done':(pod==='submitted'?'active':'pending'),time:row.delivered_at||''}
        ];
      }
      function workflowHtml(row){
        var steps = buildTimeline(row||{});
        return steps.map(function(s){ return '<div class="podx-stage '+esc(s.state)+'"><span class="podx-stage-dot"><i data-lucide="'+(s.state==='done'?'check':'circle')+'"></i></span><div><strong>'+esc(s.label)+'</strong><span>'+esc(s.time||'Waiting')+'</span></div></div>'; }).join('');
      }
      function setOptions(select, rows, valueKey, labelFn, selected, includeAll){ if(!select)return; select.innerHTML=''; if(includeAll){ var all=document.createElement('option'); all.value=includeAll.value; all.textContent=includeAll.label; select.appendChild(all); } rows.forEach(function(r){ var o=document.createElement('option'); o.value=String(r[valueKey]); o.textContent=labelFn(r); if(String(o.value)===String(selected)) o.selected=true; select.appendChild(o); }); }
      function fillDropdowns(){
        setOptions(qs('[data-filter-branch]'), state.dropdowns.branches||[], 'id', function(r){ return r.branch_name || ('Branch #'+r.id); }, state.filters.logistics_branch_id, {value:'',label:'Current branch'});
        setOptions(qs('[data-filter-warehouse]'), state.dropdowns.warehouses||[], 'id', function(w){ return (w.warehouse_code ? w.warehouse_code+' · ' : '')+(w.warehouse_name||'Warehouse'); }, state.filters.warehouse_id, {value:'0',label:'All warehouses'});
        var st=qs('[data-filter-status]'); if(st){ st.innerHTML=''; (state.dropdowns.pod_statuses||['all','pending','submitted','verified','rejected']).forEach(function(s){ var o=document.createElement('option'); o.value=s; o.textContent=s==='all'?'All POD status':labelStatus(s); if(s===state.filters.status)o.selected=true; st.appendChild(o); }); }
      }
      function updateKpis(summary){
        summary=summary||{}; var rows=state.rows||[];
        var total = summary.total_dispatches != null ? summary.total_dispatches : rows.length;
        var pending = summary.pending_pod != null ? summary.pending_pod : rows.filter(function(r){return proofStatus(r)==='pending';}).length;
        var submitted = summary.submitted_pod != null ? summary.submitted_pod : rows.filter(function(r){return proofStatus(r)==='submitted';}).length;
        var verified = summary.verified_pod != null ? summary.verified_pod : rows.filter(function(r){return proofStatus(r)==='verified';}).length;
        var gate = summary.with_gate_pass != null ? summary.with_gate_pass : rows.filter(function(r){return !!(r.gate_pass_no||r.gate_pass_id);}).length;
        setText('[data-kpi="total"]',total); setText('[data-kpi="pending"]',pending); setText('[data-kpi="submitted"]',submitted); setText('[data-kpi="verified"]',verified); setText('[data-kpi="gate"]',gate);
      }
      function rowHtml(row){
        var rec=receiver(row), status=proofStatus(row);
        return '<button type="button" class="podx-row '+(state.active&&String(state.active.id)===String(row.id)?'is-active':'')+'" data-row-id="'+esc(row.id)+'"><div class="podx-row-top"><div style="min-width:0"><div class="podx-row-no">'+esc(row.dispatch_no||'Dispatch')+'</div><div class="podx-row-sub">'+esc(row.stage||'Delivery status')+'</div></div>'+badge(status)+'</div><div class="podx-mini-grid"><div class="podx-mini"><small>Vehicle</small><strong>'+esc(row.vehicle_no||'Not assigned')+'</strong></div><div class="podx-mini"><small>Driver</small><strong>'+esc(row.driver_name||'Not assigned')+'</strong></div><div class="podx-mini"><small>Receiver</small><strong>'+esc(rec.name||rec.location||'Pending')+'</strong></div></div></button>';
      }
      function renderList(){
        var list=qs('[data-list]'); if(!list)return;
        setText('[data-count-label]', (state.rows||[]).length + ' records' + (state.loadFailed?' · feed unavailable':''));
        if(!state.rows.length){ list.innerHTML='<div class="podx-empty"><strong>'+(state.loadFailed?'Could not load POD records':'No POD records found')+'</strong><span>'+(state.loadFailed?'Try Refresh, or check your connection.':'Outbound dispatches will appear here when they are ready for delivery confirmation.')+'</span></div>'; return; }
        list.innerHTML=state.rows.map(rowHtml).join(''); refreshIcons();
      }
      function itemHtml(it){ return '<div class="podx-item"><div style="min-width:0"><strong>'+esc(it.item_name||'Item')+'</strong><span>'+esc(it.item_code||it.sku||'')+'</span></div><span class="podx-badge slate">'+esc(it.quantity||it.available_quantity||'')+'</span></div>'; }
      function timelineHtml(row){ return (row.timeline&&row.timeline.length?row.timeline:buildTimeline(row)).map(function(s){ return '<div class="podx-step '+esc(s.state||'pending')+'"><span class="podx-step-dot"><i data-lucide="'+((s.state||'')==='done'?'check':'circle')+'"></i></span><div><strong>'+esc(s.label)+'</strong><span>'+esc(s.time||'Waiting')+'</span></div></div>'; }).join(''); }
      function renderDetail(row){
        var box=qs('[data-detail]'), statusEl=qs('[data-active-status]'), wf=qs('[data-workflow]'); if(!box)return;
        if(!row){ box.innerHTML='<div class="podx-empty"><strong>Select a delivery</strong><span>Choose a dispatch from the queue to capture proof or verify closure.</span></div>'; if(wf)wf.innerHTML=workflowHtml({}); return; }
        var rec=receiver(row), status=proofStatus(row), items=row.items_preview||[];
        if(statusEl){ statusEl.className='podx-badge '+status; statusEl.textContent=labelStatus(status); }
        if(wf){ wf.innerHTML=workflowHtml(row); }
        box.innerHTML='<div class="podx-hero"><div class="podx-hero-top"><div style="min-width:0"><h3>'+esc(row.dispatch_no||'Dispatch')+'</h3><p>'+esc(row.stage||'Delivery progress')+'</p></div>'+badge(status)+'</div><div class="podx-progress"><span style="width:'+Number(row.progress||0)+'%"></span></div><div class="podx-actions"><button class="podx-btn podx-btn-primary" type="button" data-capture-selected><i data-lucide="upload-cloud"></i> Capture POD</button><button class="podx-btn podx-btn-green" type="button" data-verify-selected><i data-lucide="shield-check"></i> Verify & Close</button><button class="podx-btn podx-btn-soft" type="button" data-open-dispatch><i data-lucide="truck"></i> Dispatch</button><button class="podx-btn podx-btn-soft" type="button" data-open-gate><i data-lucide="door-open"></i> Gate</button><button class="podx-btn podx-btn-blue" type="button" data-open-live '+(!canOpenTracking(row)?'disabled':'')+'><i data-lucide="map-pin"></i> Track</button></div></div><div class="podx-info-grid"><div class="podx-info"><small>Receiver</small><strong>'+esc(rec.name||'Not captured')+'</strong><span>'+esc(rec.phone||'Phone pending')+'</span></div><div class="podx-info"><small>Delivery Location</small><strong>'+esc(rec.location||'Pending')+'</strong><span>'+esc(row.latest_uploaded_at||row.last_proof_at||'No proof time')+'</span></div><div class="podx-info"><small>Vehicle / Driver</small><strong>'+esc(row.vehicle_no||'Vehicle pending')+'</strong><span>'+esc(row.driver_name||'Driver pending')+'</span></div><div class="podx-info"><small>Gate Pass</small><strong>'+esc(row.gate_pass_no||'Not linked')+'</strong><span>'+esc(row.gate_pass_status||'pending')+'</span></div></div><div class="podx-split"><div class="podx-card"><div class="podx-card-head"><div><h2 class="podx-card-title">Delivery timeline</h2><p class="podx-card-desc">Outbound dispatch status, gate movement, route and proof confirmation.</p></div></div><div class="podx-timeline">'+timelineHtml(row)+'</div></div><div class="podx-card"><div class="podx-card-head"><div><h2 class="podx-card-title">Proof snapshot</h2><p class="podx-card-desc">Receiver proof and attachment placeholder.</p></div></div><div class="podx-proof-card"><div class="podx-proof-box"><i data-lucide="file-check-2"></i><strong>'+esc(status==='pending'?'No proof captured':labelStatus(status))+'</strong><span>'+esc(row.proof_preview||'Capture receiver name, phone, location and proof note to close this delivery.')+'</span></div></div></div></div><div class="podx-card"><div class="podx-card-head"><div><h2 class="podx-card-title">Items preview</h2><p class="podx-card-desc">Linked dispatch stock items for receiver validation.</p></div></div><div class="podx-items">'+(items.length?items.map(itemHtml).join(''):'<div class="podx-empty" style="min-height:100px"><strong>No item preview</strong><span>Items will appear when dispatch item rows are linked.</span></div>')+'</div></div>';
        refreshIcons();
      }
      function setActive(id){ state.active = (state.rows||[]).filter(function(r){ return String(r.id)===String(id); })[0] || state.rows[0] || null; renderList(); renderDetail(state.active); }
      function load(){
        return requestJson(withContext(urls.list,state.filters)).then(function(json){
          var data=json.data||{}; state.loadFailed=false; state.rows=Array.isArray(data.rows)?data.rows:[]; state.dropdowns=data.dropdowns||{};
          state.rows.forEach(function(r){ if(!r.timeline||!r.timeline.length) r.timeline=buildTimeline(r); });
          fillDropdowns(); updateKpis(data.summary||null); state.active = state.rows[0] || data.active_pod || null; renderList(); renderDetail(state.active);
        }).catch(function(err){ console.warn(err); state.loadFailed=true; state.rows=[]; state.active=null; fillDropdowns(); updateKpis(null); renderList(); renderDetail(null); toast(err.message||'Could not load proof of delivery data.','bad'); });
      }
      function openModal(row){ row=row||state.active; if(!row){ toast('Select a dispatch first.','bad'); return; } var modal=qs('[data-modal]'); if(!modal)return; var rec=receiver(row); qs('[data-form-dispatch]').value=row.id||''; qs('[data-form-receiver]').value=rec.name||''; qs('[data-form-phone]').value=rec.phone||''; qs('[data-form-location]').value=rec.location||''; qs('[data-form-remarks]').value=rec.remarks||''; qs('[data-form-proof-type]').value=row.latest_proof_type||'remarks'; modal.classList.add('show'); modal.setAttribute('aria-hidden','false'); setTimeout(function(){ var x=qs('[data-form-receiver]'); if(x)x.focus(); },70); }
      function closeModal(){ var modal=qs('[data-modal]'); if(modal){ modal.classList.remove('show'); modal.setAttribute('aria-hidden','true'); } }
      function proofPayload(){
        return {dispatch_id:qs('[data-form-dispatch]').value||selectedId(),proof_type:qs('[data-form-proof-type]').value||'remarks',proof_value:JSON.stringify({receiver_name:qs('[data-form-receiver]').value||'Receiver',receiver_phone:qs('[data-form-phone]').value||'',delivery_location:qs('[data-form-location]').value||'',remarks:qs('[data-form-remarks]').value||'Proof of delivery captured.'})};
      }
      function saveProof(){ var payload=proofPayload(); if(!payload.dispatch_id){ toast('Select dispatch before saving POD.','bad'); return; } return requestJson(withContext(urls.save),{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},body:JSON.stringify(payload)}).then(function(){ closeModal(); toast('POD saved and delivery marked delivered.','ok'); return load(); }).catch(function(err){ toast(err.message||'Unable to save POD.','bad'); }); }
      function verifySelected(){ var row=state.active; if(!row){ toast('Select a dispatch first.','bad'); return; } if(proofStatus(row)==='pending'){ openModal(row); toast('Capture receiver proof before final verification.','bad'); return; } var rec=receiver(row); var payload={dispatch_id:row.id,proof_type:'remarks',receiver_name:rec.name||'Receiver',receiver_phone:rec.phone||'',delivery_location:rec.location||'',remarks:rec.remarks||'Proof verified from POD page.'}; return requestJson(withContext(urls.verify),{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},body:JSON.stringify(payload)}).then(function(){ toast('Delivery verified and closed.','ok'); return load(); }).catch(function(err){ toast(err.message||'Unable to verify POD.','bad'); }); }
      function exportCsv(){ var lines=[['Dispatch','POD Status','Vehicle','Driver','Receiver','Phone','Location','Gate Pass','Proof At']]; (state.rows||[]).forEach(function(r){ var rec=receiver(r); lines.push([r.dispatch_no,proofStatus(r),r.vehicle_no,r.driver_name,rec.name,rec.phone,rec.location,r.gate_pass_no,r.latest_uploaded_at||r.last_proof_at||'']); }); var csv=lines.map(function(row){ return row.map(function(c){ return '"'+String(c==null?'':c).replace(/"/g,'""')+'"'; }).join(','); }).join('\n'); var a=document.createElement('a'); a.href=URL.createObjectURL(new Blob([csv],{type:'text/csv'})); a.download='proof-of-delivery.csv'; a.click(); URL.revokeObjectURL(a.href); }

      root.addEventListener('click',function(e){
        var rowBtn=e.target.closest('[data-row-id]'); var btn=e.target.closest('button');
        if(rowBtn && (!btn || rowBtn===btn)){ setActive(rowBtn.getAttribute('data-row-id')); return; }
        if(!btn || btn.disabled) return;
        if(btn.matches('[data-refresh]')){ load(); return; }
        if(btn.matches('[data-export]')){ exportCsv(); return; }
        if(btn.matches('[data-close-modal]')){ closeModal(); return; }
        if(btn.matches('[data-save-proof]')){ saveProof(); return; }
        if(btn.matches('[data-capture-selected]')){ openModal(state.active); return; }
        if(btn.matches('[data-verify-selected]')){ verifySelected(); return; }
        if(btn.matches('[data-open-page]')){ navigate(btn.getAttribute('data-open-page')); return; }
        if(btn.matches('[data-open-dispatch]')){ navigate('outbound-dispatch',{dispatch_id:selectedId()}); return; }
        if(btn.matches('[data-open-gate]')){ navigate('gate-pass',{reference_type:'outbound_dispatch',reference_id:selectedId()}); return; }
        if(btn.matches('[data-open-live]')){ navigate('live-tracking',{tracking_dispatch_id:selectedId()}); return; }
      });
      root.addEventListener('change',function(e){ var t=e.target; if(t.matches('[data-filter-branch]')){state.filters.logistics_branch_id=t.value||''; load();} if(t.matches('[data-filter-warehouse]')){state.filters.warehouse_id=t.value||'0'; load();} if(t.matches('[data-filter-status]')){state.filters.status=t.value||'all'; load();} });
      root.addEventListener('input',function(e){ var t=e.target; if(t.matches('[data-search]')){ state.filters.search=t.value||''; clearTimeout(root._podSearch); root._podSearch=setTimeout(load,220); } });
      document.addEventListener('keydown',function(e){ if(e.key==='Escape') closeModal(); });

      load(); refreshIcons();
    })();
  </script>
</section>
