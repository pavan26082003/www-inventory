<?php
$listUrl = site_url('api/v1/inventory/logistics/outbound-dispatch');
$saveUrl = site_url('api/v1/inventory/logistics/outbound-dispatch/save');
$statusUrl = site_url('api/v1/inventory/logistics/outbound-dispatch/status');
$gatePassUrl = site_url('api/v1/inventory/logistics/outbound-dispatch/gate-pass');
$podUrl = site_url('api/v1/inventory/logistics/outbound-dispatch/pod');
$postStockUrl = site_url('api/v1/inventory/logistics/outbound-dispatch/post-stock');
?>
<section class="logx-page outbound-dispatch-page" id="outboundDispatchLogisticsPage" data-page="outbound-dispatch">
  <style>
    .logx-page, .logx-page * { box-sizing:border-box; }
    .logx-page { width:100%; max-width:100%; overflow-x:hidden; display:flex; flex-direction:column; gap:14px; color:var(--inv-text,#0f172a); }
    .logx-head { display:flex; align-items:flex-start; justify-content:space-between; gap:14px; flex-wrap:wrap; }
    .logx-head-copy { min-width:0; flex:1 1 520px; }
    .logx-kicker { display:inline-flex; align-items:center; gap:7px; width:max-content; max-width:100%; min-height:25px; padding:4px 9px; border:1px solid var(--inv-border,#d8e0ea); border-radius:7px; background:var(--inv-surface,#f8fafc); color:var(--inv-muted,#64748b); font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.03em; }
    .logx-kicker svg { width:14px; height:14px; }
    .logx-title { margin:8px 0 5px; color:var(--inv-text,#0f172a); font-size:24px; line-height:1.1; font-weight:750; letter-spacing:-.04em; }
    .logx-subtitle { margin:0; max-width:850px; color:var(--inv-muted,#64748b); font-size:13px; font-weight:500; line-height:1.5; }
    .logx-actions { display:flex; align-items:center; justify-content:flex-end; gap:8px; flex-wrap:wrap; }
    .logx-btn { height:36px; border:1px solid var(--inv-border,#d8e0ea); border-radius:7px; background:var(--inv-card,#fff); color:var(--inv-text,#0f172a); font-size:12px; font-weight:700; padding:0 11px; display:inline-flex; align-items:center; justify-content:center; gap:7px; cursor:pointer; text-decoration:none; white-space:nowrap; transition:background .16s ease,border-color .16s ease,transform .16s ease; }
    .logx-btn:hover { background:var(--inv-surface,#f8fafc); border-color:var(--inv-border-strong,#bfcbda); }
    .logx-btn svg { width:14px; height:14px; flex:0 0 auto; }
    .logx-btn-primary { background:var(--inv-primary,#334155); border-color:var(--inv-primary,#334155); color:#fff; box-shadow:0 8px 18px rgba(15,23,42,.12); }
    .logx-btn-primary:hover { background:var(--inv-primary-strong,#1f2937); border-color:var(--inv-primary-strong,#1f2937); }
    .logx-icon-btn { width:32px; height:32px; padding:0; border-radius:7px; }
    .logx-icon-btn svg { width:14px; height:14px; }
    .logx-kpis { display:grid; grid-template-columns:repeat(6,minmax(0,1fr)); gap:12px; }
    .logx-kpi { min-width:0; border:1px solid var(--inv-border,#d8e0ea); background:var(--inv-card,#fff); border-radius:8px; box-shadow:0 8px 24px rgba(15,23,42,.04); padding:14px; display:flex; align-items:center; justify-content:space-between; gap:12px; }
    .logx-kpi small { display:block; text-transform:uppercase; font-size:11px; letter-spacing:.03em; line-height:1.1; font-weight:750; color:var(--inv-muted,#64748b); margin-bottom:8px; white-space:nowrap; }
    .logx-kpi strong { display:block; color:var(--inv-text,#0f172a); font-size:24px; line-height:1; letter-spacing:-.04em; font-weight:750; }
    .logx-iconbox { width:40px; height:40px; border-radius:8px; display:grid; place-items:center; flex:0 0 auto; background:rgba(59,130,246,.11); color:#1d4ed8; border:1px solid rgba(59,130,246,.24); }
    .logx-iconbox svg { width:19px; height:19px; }
    .logx-icon-emerald { background:rgba(16,185,129,.12); color:#047857; border-color:rgba(16,185,129,.26); }
    .logx-icon-amber { background:rgba(245,158,11,.12); color:#b45309; border-color:rgba(245,158,11,.28); }
    .logx-icon-violet { background:rgba(139,92,246,.12); color:#6d28d9; border-color:rgba(139,92,246,.26); }
    .logx-icon-red { background:rgba(239,68,68,.12); color:#b91c1c; border-color:rgba(239,68,68,.26); }
    .logx-icon-cyan { background:rgba(8,145,178,.12); color:#0e7490; border-color:rgba(8,145,178,.26); }
    .logx-btn:disabled { opacity:.52; cursor:not-allowed; transform:none !important; }
    .logx-btn:disabled:hover { background:var(--inv-card,#fff); border-color:var(--inv-border,#d8e0ea); }
    .logx-btn-soft { background:var(--inv-surface,#f8fafc); color:var(--inv-text,#0f172a); }
    .logx-flow-panel { border:1px solid var(--inv-border,#d8e0ea); background:var(--inv-card,#fff); border-radius:8px; box-shadow:0 8px 24px rgba(15,23,42,.04); padding:14px 15px; display:grid; gap:12px; overflow:hidden; }
    .logx-flow-head { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; flex-wrap:wrap; }
    .logx-flow-title { margin:0; color:var(--inv-text,#0f172a); font-size:14px; font-weight:800; letter-spacing:-.02em; }
    .logx-flow-note { margin:4px 0 0; color:var(--inv-muted,#64748b); font-size:12px; font-weight:600; line-height:1.45; }
    .logx-flow-steps { display:grid; grid-template-columns:repeat(7,minmax(0,1fr)); gap:8px; }
    .logx-flow-step { min-width:0; border:1px solid var(--inv-border,#d8e0ea); background:var(--inv-surface,#f8fafc); border-radius:8px; padding:10px; display:flex; align-items:center; gap:9px; }
    .logx-flow-dot { width:24px; height:24px; flex:0 0 24px; border-radius:99px; display:grid; place-items:center; border:1px solid var(--inv-border,#d8e0ea); background:var(--inv-card,#fff); color:var(--inv-muted,#64748b); }
    .logx-flow-dot svg { width:13px; height:13px; }
    .logx-flow-step strong { display:block; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; color:var(--inv-text,#0f172a); font-size:11px; font-weight:800; }
    .logx-flow-step span { display:block; margin-top:2px; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; color:var(--inv-muted,#64748b); font-size:10px; font-weight:700; }
    .logx-flow-step.done { background:rgba(16,185,129,.08); border-color:rgba(16,185,129,.26); }
    .logx-flow-step.done .logx-flow-dot { background:var(--inv-emerald,#059669); border-color:var(--inv-emerald,#059669); color:#fff; }
    .logx-flow-step.active { background:rgba(59,130,246,.08); border-color:rgba(59,130,246,.30); }
    .logx-flow-step.active .logx-flow-dot { background:var(--inv-blue,#2563eb); border-color:var(--inv-blue,#2563eb); color:#fff; }
    .logx-flow-step.blocked { background:rgba(239,68,68,.08); border-color:rgba(239,68,68,.28); }
    .logx-flow-step.blocked .logx-flow-dot { background:var(--inv-red,#dc2626); border-color:var(--inv-red,#dc2626); color:#fff; }
    .logx-board { display:grid; grid-template-columns:minmax(0,1fr) minmax(0,1fr); gap:14px; align-items:stretch; min-width:0; }
    .logx-card { min-width:0; border:1px solid var(--inv-border,#d8e0ea); background:var(--inv-card,#fff); border-radius:8px; box-shadow:0 8px 24px rgba(15,23,42,.04); overflow:hidden; }
    .logx-card-head { min-height:62px; padding:13px 15px; border-bottom:1px solid var(--inv-border,#d8e0ea); display:flex; align-items:flex-start; justify-content:space-between; gap:12px; }
    .logx-card-title { margin:0; color:var(--inv-text,#0f172a); font-size:15px; font-weight:750; letter-spacing:-.02em; }
    .logx-card-subtitle { margin:4px 0 0; color:var(--inv-muted,#64748b); font-size:12px; font-weight:500; line-height:1.4; }
    .logx-filter { padding:12px 15px; border-bottom:1px solid var(--inv-border,#d8e0ea); background:var(--inv-surface,#f8fafc); display:grid; grid-template-columns:minmax(120px,.8fr) minmax(120px,.8fr) minmax(120px,.8fr) minmax(180px,1.2fr); gap:9px; min-width:0; }
    .logx-input, .logx-select, .logx-textarea { width:100%; min-width:0; border:1px solid var(--inv-border,#d8e0ea); background:var(--inv-card,#fff); color:var(--inv-text,#0f172a); border-radius:7px; min-height:36px; padding:8px 10px; font-size:12px; font-weight:650; outline:none; }
    .logx-textarea { min-height:80px; resize:vertical; }
    .logx-input:focus, .logx-select:focus, .logx-textarea:focus { border-color:var(--inv-primary,#334155); box-shadow:0 0 0 3px var(--inv-primary-soft,rgba(51,65,85,.12)); }
    .logx-queue-card, .logx-live-card { height:620px; display:flex; flex-direction:column; min-height:0; }
    .logx-queue { flex:1; min-height:0; overflow-y:auto; overflow-x:hidden; padding:12px; display:flex; flex-direction:column; gap:10px; }
    .logx-trip-card { width:100%; min-width:0; border:1px solid var(--inv-border,#d8e0ea); background:var(--inv-card,#fff); border-radius:8px; padding:12px; cursor:pointer; transition:border-color .16s ease,background .16s ease,box-shadow .16s ease; }
    .logx-trip-card:hover { background:var(--inv-surface,#f8fafc); border-color:var(--inv-border-strong,#bfcbda); }
    .logx-trip-card.active { border-color:rgba(51,65,85,.48); box-shadow:0 0 0 3px var(--inv-primary-soft,rgba(51,65,85,.10)); }
    .logx-trip-top { display:flex; align-items:flex-start; justify-content:space-between; gap:10px; min-width:0; }
    .logx-trip-main { min-width:0; flex:1; }
    .logx-trip-no { margin:0; color:var(--inv-text,#0f172a); font-size:13px; font-weight:800; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .logx-trip-meta { margin-top:4px; color:var(--inv-muted,#64748b); font-size:11px; font-weight:650; display:flex; gap:7px; flex-wrap:wrap; }
    .logx-trip-grid { margin-top:11px; display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:8px; }
    .logx-mini-stat { min-width:0; border:1px solid var(--inv-border,#d8e0ea); background:var(--inv-surface,#f8fafc); border-radius:7px; padding:8px; }
    .logx-mini-stat small { display:block; color:var(--inv-muted,#64748b); font-size:10px; text-transform:uppercase; font-weight:800; letter-spacing:.03em; margin-bottom:4px; }
    .logx-mini-stat strong { display:block; color:var(--inv-text,#0f172a); font-size:12px; font-weight:800; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .logx-progress { height:7px; background:var(--inv-border,#d8e0ea); border-radius:999px; overflow:hidden; margin-top:11px; }
    .logx-progress > span { display:block; height:100%; background:linear-gradient(90deg,var(--inv-primary,#334155),#2563eb); border-radius:999px; }
    .logx-pill { display:inline-flex; align-items:center; justify-content:center; gap:6px; min-height:25px; padding:4px 8px; border-radius:7px; border:1px solid var(--inv-border,#d8e0ea); background:var(--inv-surface,#f8fafc); color:var(--inv-muted,#64748b); font-size:11px; font-weight:750; white-space:nowrap; }
    .logx-pill-draft { background:rgba(100,116,139,.10); border-color:rgba(100,116,139,.24); color:#475569; }
    .logx-pill-packed { background:rgba(245,158,11,.12); border-color:rgba(245,158,11,.28); color:#b45309; }
    .logx-pill-dispatched, .logx-pill-in_transit { background:rgba(59,130,246,.12); border-color:rgba(59,130,246,.28); color:#1d4ed8; }
    .logx-pill-delivered { background:rgba(16,185,129,.12); border-color:rgba(16,185,129,.28); color:#047857; }
    .logx-pill-failed, .logx-pill-cancelled { background:rgba(239,68,68,.12); border-color:rgba(239,68,68,.28); color:#b91c1c; }
    .logx-live-body { flex:1; min-height:0; overflow-y:auto; overflow-x:hidden; padding:14px; display:flex; flex-direction:column; gap:12px; }
    .logx-map { position:relative; min-height:190px; border:1px solid var(--inv-border,#d8e0ea); border-radius:8px; overflow:hidden; background:radial-gradient(circle at 20% 22%, rgba(59,130,246,.16), transparent 22%), radial-gradient(circle at 85% 75%, rgba(16,185,129,.16), transparent 24%), linear-gradient(135deg, var(--inv-surface,#f8fafc), var(--inv-card,#fff)); }
    .logx-map::before { content:""; position:absolute; inset:24px 28px; border-top:2px dashed rgba(51,65,85,.25); border-right:2px dashed rgba(51,65,85,.22); border-radius:40px; transform:skew(-10deg); }
    .logx-map-pin { position:absolute; width:30px; height:30px; border-radius:10px; display:grid; place-items:center; color:#fff; background:#2563eb; box-shadow:0 10px 24px rgba(37,99,235,.32); transform:translate(-50%,-50%); left:50%; top:50%; }
    .logx-map-pin svg { width:15px; height:15px; }
    .logx-map-point { position:absolute; width:12px; height:12px; border-radius:99px; background:#10b981; border:2px solid #fff; box-shadow:0 4px 10px rgba(15,23,42,.16); }
    .logx-map-point.start { left:30px; top:35px; }
    .logx-map-point.end { right:38px; bottom:34px; background:#ef4444; }
    .logx-map-label { position:absolute; left:14px; bottom:12px; right:14px; min-height:36px; display:flex; align-items:center; justify-content:space-between; gap:10px; padding:9px 10px; border:1px solid var(--inv-border,#d8e0ea); border-radius:8px; background:rgba(255,255,255,.86); backdrop-filter:blur(10px); }
    [data-theme="dark"] .logx-map-label, .dark .logx-map-label { background:rgba(15,23,42,.78); }
    .logx-map-label strong { font-size:12px; color:var(--inv-text,#0f172a); }
    .logx-map-label span { font-size:11px; color:var(--inv-muted,#64748b); font-weight:650; }
    .logx-driver-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px; }
    .logx-info-card { min-width:0; border:1px solid var(--inv-border,#d8e0ea); background:var(--inv-surface,#f8fafc); border-radius:8px; padding:11px; display:flex; align-items:flex-start; gap:10px; }
    .logx-info-icon { width:32px; height:32px; display:grid; place-items:center; flex:0 0 32px; border-radius:7px; background:var(--inv-card,#fff); border:1px solid var(--inv-border,#d8e0ea); color:var(--inv-primary,#334155); }
    .logx-info-icon svg { width:15px; height:15px; }
    .logx-info-card small { display:block; color:var(--inv-muted,#64748b); font-size:10px; font-weight:800; text-transform:uppercase; letter-spacing:.03em; margin-bottom:4px; }
    .logx-info-card strong { display:block; color:var(--inv-text,#0f172a); font-size:13px; font-weight:800; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .logx-info-card span { display:block; color:var(--inv-muted,#64748b); font-size:11px; font-weight:650; margin-top:2px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .logx-timeline { border:1px solid var(--inv-border,#d8e0ea); border-radius:8px; overflow:hidden; }
    .logx-step { display:flex; gap:10px; padding:10px 12px; border-bottom:1px solid var(--inv-border,#d8e0ea); background:var(--inv-card,#fff); }
    .logx-step:last-child { border-bottom:0; }
    .logx-step-dot { margin-top:1px; width:18px; height:18px; border-radius:99px; display:grid; place-items:center; flex:0 0 18px; border:1px solid var(--inv-border,#d8e0ea); background:var(--inv-surface,#f8fafc); color:var(--inv-muted,#64748b); }
    .logx-step-dot.done { background:#10b981; border-color:#10b981; color:#fff; }
    .logx-step-dot.active { background:#2563eb; border-color:#2563eb; color:#fff; }
    .logx-step-dot svg { width:11px; height:11px; }
    .logx-step strong { display:block; color:var(--inv-text,#0f172a); font-size:12px; font-weight:800; }
    .logx-step span { display:block; color:var(--inv-muted,#64748b); font-size:11px; font-weight:600; margin-top:3px; }
    .logx-control-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:10px; }
    .logx-control { min-width:0; border:1px solid var(--inv-border,#d8e0ea); border-radius:8px; background:var(--inv-card,#fff); padding:12px; }
    .logx-control strong { display:block; color:var(--inv-text,#0f172a); font-size:13px; font-weight:800; margin-bottom:4px; }
    .logx-control p { margin:0 0 10px; color:var(--inv-muted,#64748b); font-size:11px; font-weight:600; line-height:1.4; }
    .logx-item-table-wrap { max-height:180px; overflow:auto; border:1px solid var(--inv-border,#d8e0ea); border-radius:8px; }
    .logx-table { width:100%; border-collapse:collapse; table-layout:fixed; min-width:560px; }
    .logx-table th, .logx-table td { padding:9px 10px; border-bottom:1px solid var(--inv-border,#d8e0ea); text-align:left; vertical-align:middle; }
    .logx-table th { background:var(--inv-surface,#f8fafc); color:var(--inv-muted,#64748b); font-size:10px; font-weight:800; text-transform:uppercase; letter-spacing:.03em; }
    .logx-table td { font-size:12px; color:var(--inv-text,#0f172a); font-weight:650; }
    .logx-num { text-align:right !important; font-variant-numeric:tabular-nums; }
    .logx-empty { padding:28px 14px; text-align:center; color:var(--inv-muted,#64748b); font-size:13px; font-weight:650; }
    .logx-modal-backdrop { position:fixed; inset:0; background:rgba(15,23,42,.42); z-index:9990; display:none; align-items:center; justify-content:center; padding:18px; }
    .logx-modal-backdrop.show { display:flex; }
    .logx-modal { width:min(760px,100%); max-height:90vh; overflow:auto; border:1px solid var(--inv-border,#d8e0ea); background:var(--inv-card,#fff); border-radius:10px; box-shadow:0 24px 70px rgba(15,23,42,.24); }
    .logx-modal-head { padding:14px 16px; border-bottom:1px solid var(--inv-border,#d8e0ea); display:flex; justify-content:space-between; align-items:flex-start; gap:10px; }
    .logx-modal-title { margin:0; color:var(--inv-text,#0f172a); font-size:16px; font-weight:800; }
    .logx-modal-body { padding:16px; }
    .logx-form-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; }
    .logx-field { display:flex; flex-direction:column; gap:6px; min-width:0; }
    .logx-label { color:var(--inv-muted,#64748b); font-size:10px; font-weight:800; text-transform:uppercase; letter-spacing:.03em; }
    .logx-span-2 { grid-column:1 / -1; }
    .logx-toast { position:fixed; right:20px; bottom:20px; min-width:260px; max-width:420px; z-index:9999; border-radius:8px; padding:12px 14px; border:1px solid var(--inv-border,#d8e0ea); background:var(--inv-card,#fff); box-shadow:0 16px 40px rgba(15,23,42,.18); color:var(--inv-text,#0f172a); font-size:13px; font-weight:650; opacity:0; transform:translateY(8px); pointer-events:none; transition:all .18s ease; }
    .logx-toast.show { opacity:1; transform:translateY(0); }
    .logx-toast.ok { border-color:rgba(16,185,129,.35); }
    .logx-toast.bad { border-color:rgba(239,68,68,.35); }
    .logx-toast.warn { border-color:rgba(245,158,11,.35); }
    @media (max-width:1180px){ .logx-board{grid-template-columns:1fr;} .logx-queue-card,.logx-live-card{height:auto; max-height:none;} .logx-queue{max-height:430px;} .logx-kpis{grid-template-columns:repeat(3,minmax(0,1fr));} .logx-flow-steps{grid-template-columns:repeat(4,minmax(160px,1fr));} }
    @media (max-width:760px){ .logx-filter,.logx-driver-grid,.logx-control-grid,.logx-form-grid{grid-template-columns:1fr;} .logx-span-2{grid-column:auto;} .logx-head{flex-direction:column;} .logx-actions{justify-content:flex-start;width:100%;} .logx-kpis{grid-template-columns:1fr;} .logx-flow-steps{grid-template-columns:1fr;} }
  </style>

  <header class="logx-head">
    <div class="logx-head-copy">
      <span class="logx-kicker"><i data-lucide="truck" width="14" height="14"></i> Logistics / Vehicle Tracking</span>
      <h1 class="logx-title">Outbound Dispatch</h1>
      <p class="logx-subtitle">Control customer dispatch movement from packing to gate-out, live tracking, delivery confirmation and POD closure. The current page is DB/API driven, while the tracking handoff is kept ready for the future live GPS API.</p>
    </div>
    <div class="logx-actions">
      <button class="logx-btn" type="button" data-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
      <button class="logx-btn" type="button" data-export><i data-lucide="download"></i> Export</button>
      <button class="logx-btn logx-btn-soft" type="button" data-open-live-tracking><i data-lucide="map"></i> Track Live</button>
      <button class="logx-btn logx-btn-primary" type="button" data-open-dispatch-modal><i data-lucide="plus"></i> New Dispatch</button>
    </div>
  </header>

  <section class="logx-kpis">
    <article class="logx-kpi"><div><small>Total Dispatch</small><strong data-kpi-total>0</strong></div><span class="logx-iconbox"><i data-lucide="send"></i></span></article>
    <article class="logx-kpi"><div><small>Ready / Packing</small><strong data-kpi-preparing>0</strong></div><span class="logx-iconbox logx-icon-amber"><i data-lucide="package-check"></i></span></article>
    <article class="logx-kpi"><div><small>Gate Pending</small><strong data-kpi-gate-pending>0</strong></div><span class="logx-iconbox logx-icon-cyan"><i data-lucide="shield-alert"></i></span></article>
    <article class="logx-kpi"><div><small>In Transit</small><strong data-kpi-transit>0</strong></div><span class="logx-iconbox logx-icon-violet"><i data-lucide="navigation"></i></span></article>
    <article class="logx-kpi"><div><small>POD Pending</small><strong data-kpi-pod-pending>0</strong></div><span class="logx-iconbox logx-icon-red"><i data-lucide="file-warning"></i></span></article>
    <article class="logx-kpi"><div><small>Closed</small><strong data-kpi-closed>0</strong></div><span class="logx-iconbox logx-icon-emerald"><i data-lucide="badge-check"></i></span></article>
  </section>

  <section class="logx-flow-panel">
    <div class="logx-flow-head">
      <div>
        <h2 class="logx-flow-title">Outbound delivery workflow</h2>
        <p class="logx-flow-note">The selected dispatch moves from draft to packing, gate-out, in-transit tracking, delivery, POD and closure. Counts and action states change after each interaction.</p>
      </div>
      <span class="logx-pill" data-flow-current>Waiting for dispatch selection</span>
    </div>
    <div class="logx-flow-steps" data-flow-steps></div>
  </section>

  <section class="logx-board">
    <article class="logx-card logx-queue-card">
      <div class="logx-card-head">
        <div><h2 class="logx-card-title">Dispatch queue</h2><p class="logx-card-subtitle">Select a dispatch to see vehicle, route and delivery process tracking.</p></div>
        <span class="logx-pill" data-scope-label>Current branch</span>
      </div>
      <div class="logx-filter">
        <select class="logx-select" data-filter-branch><option value="0">All branches</option></select>
        <select class="logx-select" data-filter-status><option value="all">All status</option></select>
        <select class="logx-select" data-filter-warehouse><option value="0">All warehouses</option></select>
        <input class="logx-input" data-filter-search placeholder="Search dispatch, vehicle, driver...">
      </div>
      <div class="logx-queue" data-dispatch-list>
        <div class="logx-empty">Loading dispatch tracking...</div>
      </div>
    </article>

    <article class="logx-card logx-live-card">
      <div class="logx-card-head">
        <div><h2 class="logx-card-title">Live trip preview</h2><p class="logx-card-subtitle">Driver and vehicle movement preview for the selected dispatch.</p></div>
        <span class="logx-pill logx-pill-in_transit" data-active-status>--</span>
      </div>
      <div class="logx-live-body">
        <div class="logx-map" data-map>
          <span class="logx-map-point start"></span>
          <span class="logx-map-point end"></span>
          <span class="logx-map-pin" data-map-pin><i data-lucide="truck"></i></span>
          <div class="logx-map-label">
            <div><strong data-current-location>Warehouse dock</strong><span data-current-coordinates>Lat/Lng pending</span></div>
            <span class="logx-pill" data-active-eta>ETA</span>
          </div>
        </div>

        <div class="logx-driver-grid">
          <div class="logx-info-card"><span class="logx-info-icon"><i data-lucide="hash"></i></span><div><small>Dispatch</small><strong data-active-no>--</strong><span data-active-type>--</span></div></div>
          <div class="logx-info-card"><span class="logx-info-icon"><i data-lucide="truck"></i></span><div><small>Vehicle</small><strong data-active-vehicle>--</strong><span data-active-driver>--</span></div></div>
          <div class="logx-info-card"><span class="logx-info-icon"><i data-lucide="map-pin"></i></span><div><small>Pickup</small><strong data-active-pickup>--</strong><span data-active-warehouse>--</span></div></div>
          <div class="logx-info-card"><span class="logx-info-icon"><i data-lucide="flag"></i></span><div><small>Drop</small><strong data-active-drop>--</strong><span data-active-last-ping>--</span></div></div>
        </div>

        <div class="logx-progress"><span data-active-progress style="width:0%"></span></div>

        <div class="logx-timeline" data-timeline>
          <div class="logx-empty">Select a dispatch to view timeline.</div>
        </div>

        <div class="logx-control-grid">
          <div class="logx-control">
            <strong>1. Packing / Stock Issue</strong>
            <p data-stock-issue-text>Stock voucher link will appear here.</p>
            <div class="logx-actions" style="justify-content:flex-start;gap:7px;flex-wrap:wrap;">
              <button class="logx-btn" type="button" data-mark-packed><i data-lucide="package-check"></i> Mark Packed</button>
              <button class="logx-btn logx-btn-primary" type="button" data-post-stock-out><i data-lucide="package-minus"></i> Post Stock Out</button>
            </div>
          </div>
          <div class="logx-control">
            <strong>2. Outward Gate Pass</strong>
            <p data-gate-pass-text>Generate outward gate pass after packing.</p>
            <div class="logx-actions" style="justify-content:flex-start;gap:7px;">
              <button class="logx-btn" type="button" data-create-gate-pass><i data-lucide="shield-check"></i> Gate Out</button>
              <button class="logx-btn" type="button" data-open-gate-pass><i data-lucide="external-link"></i> Page</button>
            </div>
          </div>
          <div class="logx-control">
            <strong>3. Live Tracking</strong>
            <p data-live-track-text>Start the trip and open the live tracking monitor.</p>
            <div class="logx-actions" style="justify-content:flex-start;gap:7px;">
              <button class="logx-btn" type="button" data-start-dispatch><i data-lucide="navigation"></i> Start Trip</button>
              <button class="logx-btn" type="button" data-open-live-tracking><i data-lucide="map"></i> Track</button>
            </div>
          </div>
          <div class="logx-control">
            <strong>4. Delivery Confirmation</strong>
            <p data-delivery-text>Mark delivered only after the driver reaches the destination.</p>
            <button class="logx-btn" type="button" data-mark-delivered><i data-lucide="map-pin-check"></i> Mark Delivered</button>
          </div>
          <div class="logx-control">
            <strong>5. Proof of Delivery</strong>
            <p data-pod-text>Capture receiver note / OTP / signature.</p>
            <div class="logx-actions" style="justify-content:flex-start;gap:7px;">
              <button class="logx-btn" type="button" data-open-pod-modal><i data-lucide="badge-check"></i> Add POD</button>
              <button class="logx-btn" type="button" data-open-pod-page><i data-lucide="external-link"></i> Page</button>
            </div>
          </div>
          <div class="logx-control">
            <strong>6. Closure</strong>
            <p data-close-text>Dispatch closes when delivery is completed and POD is submitted.</p>
            <span class="logx-pill" data-close-pill>Open</span>
          </div>
        </div>

        <div class="logx-item-table-wrap">
          <table class="logx-table">
            <colgroup><col style="width:38%"><col style="width:18%"><col style="width:16%"><col style="width:28%"></colgroup>
            <thead><tr><th>Item</th><th class="logx-num">Qty</th><th class="logx-num">Value</th><th>Trace</th></tr></thead>
            <tbody data-items-body><tr><td colspan="4" class="logx-empty">No item preview.</td></tr></tbody>
          </table>
        </div>
      </div>
    </article>
  </section>

  <div class="logx-modal-backdrop" data-dispatch-modal>
    <div class="logx-modal">
      <div class="logx-modal-head">
        <div><h3 class="logx-modal-title">Create / Update Dispatch</h3><p class="logx-card-subtitle">Assign warehouse, vehicle and driver for outbound delivery tracking.</p></div>
        <button class="logx-btn logx-icon-btn" type="button" data-close-modal><i data-lucide="x"></i></button>
      </div>
      <div class="logx-modal-body">
        <div class="logx-form-grid">
          <label class="logx-field"><span class="logx-label">Dispatch Date</span><input class="logx-input" type="date" data-form-dispatch-date></label>
          <label class="logx-field"><span class="logx-label">Dispatch Type</span><select class="logx-select" data-form-reference-type></select></label>
          <label class="logx-field"><span class="logx-label">Branch</span><select class="logx-select" data-form-branch></select></label>
          <label class="logx-field"><span class="logx-label">Warehouse</span><select class="logx-select" data-form-warehouse></select></label>
          <label class="logx-field"><span class="logx-label">Vehicle No</span><input class="logx-input" data-form-vehicle placeholder="TS09AB1234"></label>
          <label class="logx-field"><span class="logx-label">Driver Name</span><input class="logx-input" data-form-driver placeholder="Driver name"></label>
          <label class="logx-field"><span class="logx-label">Driver Phone</span><input class="logx-input" data-form-phone placeholder="Mobile number"></label>
          <label class="logx-field"><span class="logx-label">Status</span><select class="logx-select" data-form-status></select></label>
          <label class="logx-field logx-span-2"><span class="logx-label">Reference ID / Request ID</span><input class="logx-input" data-form-reference-id placeholder="Optional request / return / transfer id"></label>
        </div>
        <div class="logx-actions" style="margin-top:14px;justify-content:flex-end;">
          <button class="logx-btn" type="button" data-close-modal>Cancel</button>
          <button class="logx-btn logx-btn-primary" type="button" data-save-dispatch><i data-lucide="save"></i> Save Dispatch</button>
        </div>
      </div>
    </div>
  </div>

  <div class="logx-modal-backdrop" data-pod-modal>
    <div class="logx-modal" style="width:min(560px,100%);">
      <div class="logx-modal-head">
        <div><h3 class="logx-modal-title">Proof of Delivery</h3><p class="logx-card-subtitle">Save OTP/remarks/signature note. File upload can be added later.</p></div>
        <button class="logx-btn logx-icon-btn" type="button" data-close-pod><i data-lucide="x"></i></button>
      </div>
      <div class="logx-modal-body">
        <div class="logx-form-grid">
          <label class="logx-field"><span class="logx-label">Proof Type</span><select class="logx-select" data-pod-type><option value="remarks">Remarks</option><option value="otp">OTP</option><option value="signature">Signature</option><option value="document">Document Ref</option><option value="photo">Photo Ref</option></select></label>
          <label class="logx-field"><span class="logx-label">Receiver / Ref</span><input class="logx-input" data-pod-value placeholder="Receiver name / OTP / document note"></label>
          <label class="logx-field logx-span-2"><span class="logx-label">Delivery Remarks</span><textarea class="logx-textarea" data-pod-remarks placeholder="Delivered to receiver, quantity verified..."></textarea></label>
        </div>
        <div class="logx-actions" style="margin-top:14px;justify-content:flex-end;">
          <button class="logx-btn" type="button" data-close-pod>Cancel</button>
          <button class="logx-btn logx-btn-primary" type="button" data-save-pod><i data-lucide="badge-check"></i> Save POD</button>
        </div>
      </div>
    </div>
  </div>

  <div class="logx-toast" data-toast></div>

  <script>
    (function(){
      var root = document.getElementById('outboundDispatchLogisticsPage');
      if (!root || root.dataset.ready === '1') return;
      root.dataset.ready = '1';

      var urls = {
        list: <?= json_encode($listUrl); ?>,
        save: <?= json_encode($saveUrl); ?>,
        status: <?= json_encode($statusUrl); ?>,
        gate: <?= json_encode($gatePassUrl); ?>,
        pod: <?= json_encode($podUrl); ?>,
        postStock: <?= json_encode($postStockUrl); ?>
      };
      var state = { rows: [], active: null, dropdowns: { branches: [], warehouses: [], statuses: [], dispatch_types: [] }, filters: { logistics_branch_id: '', status: 'all', warehouse_id: '0', search: '' } };

      function qs(sel){ return root.querySelector(sel); }
      function qsa(sel){ return Array.prototype.slice.call(root.querySelectorAll(sel)); }
      function esc(v){ return String(v == null ? '' : v).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c];}); }
      function qty(v){ return Number(v || 0).toLocaleString(undefined,{maximumFractionDigits:2}); }
      function money(v){ return '₹' + Number(v || 0).toLocaleString(undefined,{maximumFractionDigits:0}); }
      function today(){ return new Date().toISOString().slice(0,10); }
      function titleStatus(s){ return String(s || '').replace(/_/g,' ').replace(/\b\w/g,function(m){return m.toUpperCase();}); }
      function withContext(url, extra){ var p = new URLSearchParams(window.location.search || ''); p.set('page','outbound-dispatch'); if(extra){ Object.keys(extra).forEach(function(k){ if(extra[k] !== undefined && extra[k] !== null && extra[k] !== '') p.set(k, extra[k]); }); } return url + '?' + p.toString(); }
      function requestJson(url, options){ return fetch(url, Object.assign({headers:{'X-Requested-With':'XMLHttpRequest'}}, options || {})).then(function(res){ return res.json().catch(function(){ return {}; }).then(function(json){ if(!res.ok || json.success === false) throw new Error(json.message || 'Request failed'); return json; }); }); }
      function toast(msg,tone){ var el=qs('[data-toast]'); if(!el) return; el.className='logx-toast show '+(tone||'ok'); el.textContent=msg; clearTimeout(toast.t); toast.t=setTimeout(function(){ el.className='logx-toast'; },4200); }
      function setOptions(select, rows, valueKey, labelFn, selected, includeAll){ if(!select) return; while(select.firstChild) select.removeChild(select.firstChild); if(includeAll){ var o=document.createElement('option'); o.value=includeAll.value; o.textContent=includeAll.label; select.appendChild(o); } rows.forEach(function(row){ var o=document.createElement('option'); o.value=String(row[valueKey]); o.textContent=labelFn(row); if(String(selected)===String(o.value)) o.selected=true; select.appendChild(o); }); }
      function statusClass(s){ return 'logx-pill logx-pill-' + String(s || 'draft'); }
      function getActiveId(){ return state.active ? Number(state.active.id || 0) : 0; }
      function setText(sel, value){ var el=qs(sel); if(el) el.textContent = value; }
      function hasGatePass(row){ return !!(row && (row.gate_pass_no || row.gate_pass_id || (row.gate_pass_status && row.gate_pass_status !== 'not_created'))); }
      function hasPod(row){ return !!(row && (((row.pod_status || '') === 'submitted') || Number(row.proof_count || 0) > 0)); }
      function isClosed(row){ return !!(row && (String(row.dispatch_status || '') === 'delivered') && hasPod(row)); }
      function canTrack(row){ var s=String((row || {}).dispatch_status || ''); return ['dispatched','in_transit','delivered'].indexOf(s) !== -1; }
      function canDeliver(row){ var s=String((row || {}).dispatch_status || ''); return ['dispatched','in_transit'].indexOf(s) !== -1; }
      function flowState(row){
        var s=String((row || {}).dispatch_status || 'draft');
        if(s === 'cancelled' || s === 'failed') return 'blocked';
        if(isClosed(row)) return 'closed';
        if(s === 'delivered') return 'pod';
        if(s === 'in_transit') return 'tracking';
        if(s === 'dispatched') return 'gateout';
        if(s === 'packed') return hasGatePass(row) ? 'gateout' : 'gate';
        return 'draft';
      }
      function navigateToPage(page, extra){
        var params = new URLSearchParams(window.location.search || '');
        params.set('page', page);
        if(extra){ Object.keys(extra).forEach(function(k){ if(extra[k] !== undefined && extra[k] !== null && extra[k] !== '') params.set(k, extra[k]); }); }
        window.location.href = window.location.pathname + '?' + params.toString();
      }

      function fillDropdowns(){
        setOptions(qs('[data-filter-branch]'), state.dropdowns.branches || [], 'id', function(r){ return r.branch_name || ('Branch #' + r.id); }, state.filters.logistics_branch_id || '', null);
        setOptions(qs('[data-filter-warehouse]'), state.dropdowns.warehouses || [], 'id', function(w){ return (w.warehouse_code ? w.warehouse_code + ' · ' : '') + (w.warehouse_name || 'Warehouse'); }, state.filters.warehouse_id || '0', {value:'0', label:'All warehouses'});
        var statusSelect = qs('[data-filter-status]');
        if(statusSelect){ while(statusSelect.firstChild) statusSelect.removeChild(statusSelect.firstChild); (state.dropdowns.statuses || ['all']).forEach(function(s){ var o=document.createElement('option'); o.value=s; o.textContent=s === 'all' ? 'All status' : titleStatus(s); if(s === state.filters.status) o.selected=true; statusSelect.appendChild(o); }); }
        setOptions(qs('[data-form-branch]'), state.dropdowns.branches || [], 'id', function(r){ return r.branch_name || ('Branch #' + r.id); }, '', null);
        setOptions(qs('[data-form-warehouse]'), state.dropdowns.warehouses || [], 'id', function(w){ return (w.warehouse_code ? w.warehouse_code + ' · ' : '') + (w.warehouse_name || 'Warehouse'); }, '', {value:'', label:'Select warehouse'});
        setOptions(qs('[data-form-reference-type]'), state.dropdowns.dispatch_types || [], 'value', function(t){ return t.label || t.value; }, 'manual_dispatch', null);
        var fs = qs('[data-form-status]');
        if(fs){ while(fs.firstChild) fs.removeChild(fs.firstChild); ['draft','packed','dispatched','in_transit','delivered','failed','cancelled'].forEach(function(s){ var o=document.createElement('option'); o.value=s; o.textContent=titleStatus(s); fs.appendChild(o); }); }
      }

      function updateKpis(summary){
        summary=summary||{};
        var rows = state.rows || [];
        var gatePending = rows.filter(function(r){ return String(r.dispatch_status || '') === 'packed' && !hasGatePass(r); }).length;
        var podPending = rows.filter(function(r){ return String(r.dispatch_status || '') === 'delivered' && !hasPod(r); }).length;
        var closed = rows.filter(function(r){ return isClosed(r); }).length;
        setText('[data-kpi-total]', qty(summary.total_dispatches || rows.length));
        setText('[data-kpi-preparing]', qty(summary.preparing));
        setText('[data-kpi-gate-pending]', qty(gatePending));
        setText('[data-kpi-transit]', qty(summary.in_transit));
        setText('[data-kpi-pod-pending]', qty(podPending));
        setText('[data-kpi-closed]', qty(closed));
        setText('[data-scope-label]', summary.scope_branch_id === 0 ? 'All branches' : ('Branch #' + summary.scope_branch_id));
      }

      function renderList(){
        var box=qs('[data-dispatch-list]'); if(!box) return;
        if(!state.rows.length){ box.innerHTML='<div class="logx-empty">No outbound dispatch records found. Create one to preview vehicle tracking.</div>'; return; }
        var activeId = getActiveId();
        box.innerHTML = state.rows.map(function(r){
          var t = r.tracking || {}, cls = Number(r.id) === activeId ? ' active' : '';
          var podLabel = hasPod(r) ? 'POD submitted' : (String(r.dispatch_status || '') === 'delivered' ? 'POD pending' : 'POD later');
          var gateLabel = hasGatePass(r) ? (r.gate_pass_no || 'Gate issued') : 'Gate pending';
          var stageLabel = isClosed(r) ? 'Closed' : titleStatus(flowState(r));
          return '<article class="logx-trip-card'+cls+'" data-dispatch-card data-id="'+esc(r.id)+'">'
            + '<div class="logx-trip-top"><div class="logx-trip-main"><h3 class="logx-trip-no">'+esc(r.dispatch_no || '--')+'</h3><div class="logx-trip-meta"><span>'+esc(r.dispatch_date || '--')+'</span><span>•</span><span>'+esc(r.reference_type || 'manual')+'</span><span>•</span><span>'+esc(stageLabel)+'</span></div></div><span class="'+statusClass(r.dispatch_status)+'">'+esc(titleStatus(r.dispatch_status))+'</span></div>'
            + '<div class="logx-trip-grid"><div class="logx-mini-stat"><small>Vehicle</small><strong>'+esc(r.vehicle_no || 'Not assigned')+'</strong></div><div class="logx-mini-stat"><small>Gate</small><strong>'+esc(gateLabel)+'</strong></div><div class="logx-mini-stat"><small>POD</small><strong>'+esc(podLabel)+'</strong></div></div>'
            + '<div class="logx-progress"><span style="width:'+esc(t.progress || 0)+'%"></span></div>'
            + '</article>';
        }).join('');
      }

      function renderWorkflow(row){
        var current = flowState(row || {});
        var sequence = [
          {key:'draft', label:'Draft', note:'Created', icon:'file-plus-2'},
          {key:'packed', label:'Packed', note:'Stock ready', icon:'package-check'},
          {key:'gate', label:'Gate Pass', note:'Outward check', icon:'shield-check'},
          {key:'gateout', label:'Gate Out', note:'Vehicle exits', icon:'log-out'},
          {key:'tracking', label:'In Transit', note:'Track vehicle', icon:'navigation'},
          {key:'pod', label:'POD', note:'Proof pending', icon:'file-check-2'},
          {key:'closed', label:'Closed', note:'Done', icon:'badge-check'}
        ];
        var order = {blocked:-1,draft:0,packed:1,gate:2,gateout:3,tracking:4,pod:5,closed:6};
        var html = sequence.map(function(step){
          var cls = '';
          if(current === 'blocked') cls = 'blocked';
          else if(order[step.key] < order[current]) cls = 'done';
          else if(step.key === current) cls = 'active';
          return '<div class="logx-flow-step '+cls+'"><span class="logx-flow-dot"><i data-lucide="'+step.icon+'"></i></span><div><strong>'+esc(step.label)+'</strong><span>'+esc(step.note)+'</span></div></div>';
        }).join('');
        var box = qs('[data-flow-steps]'); if(box) box.innerHTML = html;
        setText('[data-flow-current]', current === 'blocked' ? 'Blocked / cancelled' : 'Current: ' + titleStatus(current));
      }

      function updateActionButtons(row){
        row = row || {};
        var s = String(row.dispatch_status || 'draft');
        var packedOrMore = ['packed','dispatched','in_transit','delivered'].indexOf(s) !== -1;
        var delivered = s === 'delivered';
        var gateReady = s === 'packed' && !hasGatePass(row);
        var startReady = hasGatePass(row) && ['dispatched','packed'].indexOf(s) !== -1;
        var btnPacked = qs('[data-mark-packed]'); if(btnPacked) btnPacked.disabled = !getActiveId() || packedOrMore || s === 'failed' || s === 'cancelled';
        var btnPostStock = qs('[data-post-stock-out]'); if(btnPostStock) btnPostStock.disabled = !getActiveId() || row.stock_issue_status === 'posted' || s === 'failed' || s === 'cancelled';
        var btnGate = qs('[data-create-gate-pass]'); if(btnGate) btnGate.disabled = !getActiveId() || !gateReady;
        var btnStart = qs('[data-start-dispatch]'); if(btnStart) btnStart.disabled = !getActiveId() || !startReady;
        var btnTrack = qs('[data-open-live-tracking]'); if(btnTrack) btnTrack.disabled = !getActiveId() || !canTrack(row);
        var btnDelivered = qs('[data-mark-delivered]'); if(btnDelivered) btnDelivered.disabled = !getActiveId() || !canDeliver(row);
        var btnPod = qs('[data-open-pod-modal]'); if(btnPod) btnPod.disabled = !getActiveId() || !delivered || hasPod(row);
        setText('[data-live-track-text]', canTrack(row) ? 'Open vehicle monitoring for this dispatch.' : (hasGatePass(row) ? 'Start trip to begin live tracking.' : 'Gate pass must be issued before tracking.'));
        setText('[data-delivery-text]', delivered ? 'Delivery already marked. Capture POD to close.' : 'Mark delivered after route completion.');
        setText('[data-close-text]', isClosed(row) ? 'Dispatch is closed with POD on record.' : (delivered ? 'Waiting for proof of delivery.' : 'Closure happens after delivery and POD.'));
        var closePill = qs('[data-close-pill]'); if(closePill){ closePill.textContent = isClosed(row) ? 'Closed' : (delivered ? 'POD pending' : 'Open'); closePill.className = 'logx-pill ' + (isClosed(row) ? 'logx-pill-delivered' : (delivered ? 'logx-pill-packed' : '')); }
      }

      function renderActive(){
        var r=state.active || {}; var t=r.tracking || {};
        qs('[data-active-no]').textContent = r.dispatch_no || '--';
        qs('[data-active-type]').textContent = titleStatus(r.reference_type || 'manual_dispatch');
        qs('[data-active-vehicle]').textContent = r.vehicle_no || 'Not assigned';
        qs('[data-active-driver]').textContent = (r.driver_name || 'Not assigned') + (r.driver_phone ? ' · ' + r.driver_phone : '');
        qs('[data-active-pickup]').textContent = t.pickup_point || 'Warehouse pickup';
        qs('[data-active-warehouse]').textContent = (r.warehouse_code ? r.warehouse_code + ' · ' : '') + (r.warehouse_name || '--');
        qs('[data-active-drop]').textContent = t.drop_point || 'Delivery location';
        qs('[data-active-last-ping]').textContent = 'Last ping: ' + (t.last_ping_at || '--');
        qs('[data-current-location]').textContent = t.current_location || '--';
        qs('[data-current-coordinates]').textContent = (t.lat != null && t.lng != null) ? (t.lat + ', ' + t.lng) : 'GPS not connected';
        qs('[data-active-eta]').textContent = 'ETA ' + (t.eta || '--');
        qs('[data-active-status]').textContent = titleStatus(r.dispatch_status || 'draft');
        qs('[data-active-status]').className = statusClass(r.dispatch_status || 'draft');
        qs('[data-active-progress]').style.width = (t.progress || 0) + '%';
        var pin=qs('[data-map-pin]'); if(pin){ pin.style.left = Math.max(12, Math.min(88, Number(t.progress || 0))) + '%'; pin.style.top = (78 - (Number(t.progress || 0) * 0.55)) + '%'; }
        qs('[data-stock-issue-text]').textContent = r.stock_issue_status === 'posted' ? 'Stock out voucher is posted for this dispatch.' : (r.stock_issue_status === 'pending' ? 'Stock out posting is pending. Post after packing confirmation.' : (r.stock_issue_status === 'hold' ? 'Stock issue is on hold.' : 'Review stock issue status.'));
        qs('[data-gate-pass-text]').textContent = r.gate_pass_no ? (r.gate_pass_no + ' · ' + titleStatus(r.gate_pass_status)) : 'Gate pass not generated.';
        qs('[data-pod-text]').textContent = r.pod_status === 'submitted' ? 'POD submitted (' + (r.proof_count || 0) + ' proof).' : (String(r.dispatch_status || '') === 'delivered' ? 'POD pending. Capture proof to close dispatch.' : 'POD available after delivery.');
        renderTimeline(r.timeline || []); renderItems(r.items_preview || []); renderWorkflow(r); updateActionButtons(r); renderList(); if(window.lucide&&window.lucide.createIcons) window.lucide.createIcons();
      }

      function renderTimeline(rows){
        var box=qs('[data-timeline]'); if(!box) return;
        if(!rows.length){ box.innerHTML='<div class="logx-empty">No timeline available.</div>'; return; }
        box.innerHTML=rows.map(function(s){ var dot=s.state === 'done' ? 'done' : (s.state === 'active' ? 'active' : ''); var icon=s.state === 'done' ? 'check' : (s.state === 'active' ? 'navigation' : 'circle'); return '<div class="logx-step"><span class="logx-step-dot '+dot+'"><i data-lucide="'+icon+'"></i></span><div><strong>'+esc(s.label)+'</strong><span>'+esc(s.time || (s.state === 'pending' ? 'Pending' : 'In progress'))+'</span></div></div>'; }).join('');
      }

      function renderItems(rows){
        var body=qs('[data-items-body]'); if(!body) return;
        if(!rows.length){ body.innerHTML='<tr><td colspan="4" class="logx-empty">No linked item rows yet.</td></tr>'; return; }
        body.innerHTML=rows.map(function(x){ var trace=[]; if(x.batch_no) trace.push('Batch '+x.batch_no); if(x.serial_no) trace.push('Serial '+x.serial_no); if(x.location_code) trace.push(x.location_code); return '<tr><td>'+esc(x.item_name || 'Item')+'<br><span style="color:var(--inv-muted,#64748b);font-size:11px;">'+esc(x.item_code || x.sku || '')+'</span></td><td class="logx-num">'+qty(x.quantity)+'</td><td class="logx-num">'+money(x.total_value)+'</td><td>'+esc(trace.join(' · ') || 'Warehouse stock')+'</td></tr>'; }).join('');
      }

      function loadData(){
        return requestJson(withContext(urls.list, state.filters)).then(function(json){ var data=json.data||{}; state.rows=Array.isArray(data.rows)?data.rows:[]; state.dropdowns=data.dropdowns || {}; updateKpis(data.summary || {}); fillDropdowns(); var keepId=getActiveId(); state.active=state.rows.filter(function(r){ return Number(r.id)===keepId; })[0] || data.active_trip || state.rows[0] || null; renderList(); renderActive(); return data; }).catch(function(err){ console.error('Outbound dispatch load failed:',err); toast(err.message || 'Unable to load outbound dispatch.','bad'); });
      }

      function openDispatchModal(){ var m=qs('[data-dispatch-modal]'); if(m) m.classList.add('show'); var d=qs('[data-form-dispatch-date]'); if(d && !d.value) d.value=today(); }
      function closeDispatchModal(){ var m=qs('[data-dispatch-modal]'); if(m) m.classList.remove('show'); }
      function openPodModal(){ if(!getActiveId()){ toast('Please select a saved dispatch first.','warn'); return; } var m=qs('[data-pod-modal]'); if(m) m.classList.add('show'); }
      function closePodModal(){ var m=qs('[data-pod-modal]'); if(m) m.classList.remove('show'); }
      function payloadFromForm(){ return { dispatch_date:(qs('[data-form-dispatch-date]')||{}).value || today(), reference_type:(qs('[data-form-reference-type]')||{}).value || 'manual_dispatch', branch_id:Number((qs('[data-form-branch]')||{}).value || 0), warehouse_id:Number((qs('[data-form-warehouse]')||{}).value || 0), vehicle_no:(qs('[data-form-vehicle]')||{}).value || '', driver_name:(qs('[data-form-driver]')||{}).value || '', driver_phone:(qs('[data-form-phone]')||{}).value || '', dispatch_status:(qs('[data-form-status]')||{}).value || 'draft', reference_id:Number((qs('[data-form-reference-id]')||{}).value || 0) || null, source_module:'inventory' }; }
      function postJson(url,payload){ return requestJson(withContext(url), { method:'POST', headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'}, body:JSON.stringify(payload) }); }
      function saveDispatch(){ var payload=payloadFromForm(); if(!payload.warehouse_id){ toast('Please select warehouse.','bad'); return; } postJson(urls.save,payload).then(function(json){ toast(json.message || 'Dispatch saved.','ok'); closeDispatchModal(); return loadData(); }).catch(function(err){ toast(err.message || 'Unable to save dispatch.','bad'); }); }
      function updateStatus(status){ var id=getActiveId(); if(!id){ toast('Please select a saved dispatch first.','warn'); return; } postJson(urls.status,{id:id,status:status}).then(function(json){ toast(json.message || 'Status updated.','ok'); return loadData(); }).catch(function(err){ toast(err.message || 'Unable to update status.','bad'); }); }
      function createGatePass(){ var id=getActiveId(); if(!id){ toast('Please select a saved dispatch first.','warn'); return; } postJson(urls.gate,{dispatch_id:id}).then(function(json){ toast(json.message || 'Gate pass generated.','ok'); return loadData(); }).catch(function(err){ toast(err.message || 'Unable to create gate pass.','bad'); }); }
      function savePod(){ var id=getActiveId(); if(!id){ toast('Please select a saved dispatch first.','warn'); return; } var value=((qs('[data-pod-value]')||{}).value || '') + ' ' + ((qs('[data-pod-remarks]')||{}).value || ''); postJson(urls.pod,{dispatch_id:id, proof_type:(qs('[data-pod-type]')||{}).value || 'remarks', proof_value:value.trim() || 'Delivery proof captured.'}).then(function(json){ toast(json.message || 'POD saved.','ok'); closePodModal(); return loadData(); }).catch(function(err){ toast(err.message || 'Unable to save POD.','bad'); }); }
      function buildPostStockPayload(row){ var items=(row.items_preview||[]).map(function(x){ return { item_id:Number(x.item_id||0), quantity:Number(x.quantity||0) }; }).filter(function(x){ return x.item_id>0 && x.quantity>0; }); return { dispatch_id:Number(row.id||0), warehouse_id:Number(row.warehouse_id||0), items:items }; }
      function postStockOut(){ var row=state.active||{}; var id=getActiveId(); if(!id){ toast('Please select a saved dispatch first.','warn'); return; } var payload=buildPostStockPayload(row); if(!payload.items.length){ toast('No item lines available to post stock out.','warn'); return; } postJson(urls.postStock,payload).then(function(json){ toast(json.message || 'Stock out posted.','ok'); return loadData(); }).catch(function(err){ toast(err.message || 'Unable to post stock out.','bad'); }); }
      function exportCsv(){ var lines=[['Dispatch','Date','Type','Status','Vehicle','Driver','Warehouse','Gate Pass','POD']]; state.rows.forEach(function(r){ lines.push([r.dispatch_no,r.dispatch_date,r.reference_type,r.dispatch_status,r.vehicle_no,r.driver_name,r.warehouse_name,r.gate_pass_no || '',r.pod_status || '']); }); var csv=lines.map(function(row){ return row.map(function(c){ return '"'+String(c==null?'':c).replace(/"/g,'""')+'"'; }).join(','); }).join('\n'); var a=document.createElement('a'); a.href=URL.createObjectURL(new Blob([csv],{type:'text/csv'})); a.download='outbound-dispatch-tracking.csv'; a.click(); URL.revokeObjectURL(a.href); }

      root.addEventListener('click', function(e){ var btn=e.target.closest('button'); var card=e.target.closest('[data-dispatch-card]'); if(card){ var id=Number(card.getAttribute('data-id')||0); state.active=state.rows.filter(function(r){ return Number(r.id)===id; })[0] || state.active; renderActive(); return; } if(!btn) return; if(btn.disabled) return; if(btn.matches('[data-refresh]')){ loadData(); return; } if(btn.matches('[data-export]')){ exportCsv(); return; } if(btn.matches('[data-open-live-tracking]')){ navigateToPage('live-tracking',{tracking_dispatch_id:getActiveId()}); return; } if(btn.matches('[data-open-gate-pass]')){ navigateToPage('gate-pass',{reference_type:'outbound_dispatch',reference_id:getActiveId()}); return; } if(btn.matches('[data-open-pod-page]')){ navigateToPage('proof-of-delivery',{dispatch_id:getActiveId()}); return; } if(btn.matches('[data-open-dispatch-modal]')){ openDispatchModal(); return; } if(btn.matches('[data-close-modal]')){ closeDispatchModal(); return; } if(btn.matches('[data-save-dispatch]')){ saveDispatch(); return; } if(btn.matches('[data-mark-packed]')){ updateStatus('packed'); return; } if(btn.matches('[data-post-stock-out]')){ postStockOut(); return; } if(btn.matches('[data-create-gate-pass]')){ createGatePass(); return; } if(btn.matches('[data-start-dispatch]')){ updateStatus('in_transit'); return; } if(btn.matches('[data-mark-delivered]')){ updateStatus('delivered'); return; } if(btn.matches('[data-open-pod-modal]')){ openPodModal(); return; } if(btn.matches('[data-close-pod]')){ closePodModal(); return; } if(btn.matches('[data-save-pod]')){ savePod(); return; } });
      root.addEventListener('change', function(e){ var t=e.target; if(t.matches('[data-filter-branch]')){ state.filters.logistics_branch_id=t.value; loadData(); } if(t.matches('[data-filter-status]')){ state.filters.status=t.value || 'all'; loadData(); } if(t.matches('[data-filter-warehouse]')){ state.filters.warehouse_id=t.value || '0'; loadData(); } });
      root.addEventListener('input', function(e){ var t=e.target; if(t.matches('[data-filter-search]')){ state.filters.search=t.value || ''; clearTimeout(root._logxSearch); root._logxSearch=setTimeout(loadData,220); } });
      qsa('[data-dispatch-modal],[data-pod-modal]').forEach(function(m){ m.addEventListener('click', function(e){ if(e.target === m) m.classList.remove('show'); }); });
      loadData();
    })();
  </script>
</section>
