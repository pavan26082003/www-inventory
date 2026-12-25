<?php
$outboundApiUrl = site_url('api/v1/inventory/logistics/outbound-dispatch');
?>
<section class="ltx-page" id="inventoryLiveTrackingPage" data-page="live-tracking" data-api-url="<?= esc($outboundApiUrl) ?>">
  <style>
    .ltx-page, .ltx-page * { box-sizing: border-box; }
    .ltx-page { width:100%; max-width:100%; min-width:0; overflow-x:hidden; display:grid; gap:14px; color:var(--inv-text); }
    .ltx-head { display:flex; align-items:flex-start; justify-content:space-between; gap:14px; flex-wrap:wrap; }
    .ltx-head-copy { min-width:0; flex:1 1 560px; }
    .ltx-kicker { display:inline-flex; align-items:center; gap:7px; min-height:25px; padding:4px 9px; border:1px solid var(--inv-border); border-radius:var(--inv-radius-pill,999px); background:var(--inv-surface); color:var(--inv-muted); font-size:11px; font-weight:600; letter-spacing:.03em; text-transform:uppercase; }
    .ltx-kicker svg { width:14px; height:14px; }
    .ltx-title { margin:8px 0 5px; color:var(--inv-text); font-size:24px; line-height:1.12; font-weight:600; letter-spacing:-.03em; }
    .ltx-subtitle { margin:0; max-width:900px; color:var(--inv-muted); font-size:13px; font-weight:500; line-height:1.55; }
    .ltx-actions { display:flex; align-items:center; justify-content:flex-end; gap:8px; flex-wrap:wrap; }
    .ltx-btn { min-height:36px; border:1px solid var(--inv-control-border); border-radius:var(--inv-radius-sm); background:var(--inv-surface); color:var(--inv-text); font-size:12px; font-weight:600; padding:8px 11px; display:inline-flex; align-items:center; justify-content:center; gap:7px; cursor:pointer; text-decoration:none; white-space:nowrap; transition:background .18s ease,border-color .18s ease,transform .18s ease; }
    .ltx-btn:hover { background:var(--inv-surface-soft); border-color:var(--inv-border-strong); }
    .ltx-btn:active { transform:translateY(1px); }
    .ltx-btn svg { width:15px; height:15px; stroke-width:2; }
    .ltx-btn-primary { background:var(--inv-primary); color:var(--inv-surface); border-color:var(--inv-primary); }
    html[data-theme="dark"] .ltx-btn-primary { background:#ffffff; color:#111827; border-color:#ffffff; }
    .ltx-kpis { display:grid; grid-template-columns:repeat(5,minmax(0,1fr)); gap:12px; }
    .ltx-kpi { min-width:0; border:1px solid var(--inv-border); background:var(--inv-surface); border-radius:var(--inv-radius-md); box-shadow:var(--inv-shadow-sm); padding:14px; display:flex; align-items:center; justify-content:space-between; gap:12px; overflow:hidden; position:relative; }
    .ltx-kpi::before { content:""; position:absolute; left:0; top:14px; bottom:14px; width:3px; border-radius:0 99px 99px 0; background:var(--inv-slate); opacity:.75; }
    .ltx-kpi small { display:block; color:var(--inv-muted); font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:.035em; margin-bottom:8px; white-space:nowrap; }
    .ltx-kpi strong { display:block; color:var(--inv-text); font-size:25px; line-height:1; font-weight:600; letter-spacing:-.03em; }
    .ltx-kpi span { color:var(--inv-muted); font-size:11.5px; font-weight:500; }
    .ltx-kpi-icon { width:38px; height:38px; border-radius:var(--inv-radius-md); display:grid; place-items:center; flex:0 0 auto; background:var(--inv-slate-soft); color:var(--inv-slate); }
    .ltx-kpi-icon svg { width:18px; height:18px; }
    .ltx-kpi.blue::before { background:var(--inv-blue); } .ltx-kpi.blue .ltx-kpi-icon { background:var(--inv-blue-soft); color:var(--inv-blue); }
    .ltx-kpi.emerald::before { background:var(--inv-emerald); } .ltx-kpi.emerald .ltx-kpi-icon { background:var(--inv-emerald-soft); color:var(--inv-emerald); }
    .ltx-kpi.amber::before { background:var(--inv-amber); } .ltx-kpi.amber .ltx-kpi-icon { background:var(--inv-amber-soft); color:var(--inv-amber); }
    .ltx-kpi.red::before { background:var(--inv-red); } .ltx-kpi.red .ltx-kpi-icon { background:var(--inv-red-soft); color:var(--inv-red); }
    .ltx-kpi.cyan::before { background:var(--inv-cyan); } .ltx-kpi.cyan .ltx-kpi-icon { background:var(--inv-cyan-soft); color:var(--inv-cyan); }
    .ltx-board { display:grid; grid-template-columns:minmax(320px,.72fr) minmax(0,1.55fr); gap:14px; align-items:stretch; min-width:0; }
    .ltx-card { min-width:0; border:1px solid var(--inv-border); background:var(--inv-surface); border-radius:var(--inv-radius-md); box-shadow:var(--inv-shadow-sm); overflow:hidden; }
    .ltx-card-head { min-height:62px; padding:14px 15px; border-bottom:1px solid var(--inv-border); display:flex; align-items:flex-start; justify-content:space-between; gap:12px; background:var(--inv-surface); }
    .ltx-card-title { margin:0; color:var(--inv-text); font-size:15px; font-weight:600; letter-spacing:-.02em; }
    .ltx-card-subtitle { margin:4px 0 0; color:var(--inv-muted); font-size:12px; line-height:1.45; font-weight:500; }
    .ltx-toolbar { padding:12px; border-bottom:1px solid var(--inv-border); display:grid; grid-template-columns:1fr 128px; gap:8px; background:var(--inv-surface-soft); }
    .ltx-input, .ltx-select { width:100%; min-width:0; min-height:36px; border:1px solid var(--inv-control-border); background:var(--inv-surface); color:var(--inv-text); border-radius:var(--inv-radius-sm); padding:8px 10px; outline:0; font-size:12px; font-weight:500; }
    .ltx-input:focus, .ltx-select:focus { border-color:var(--inv-blue); box-shadow:0 0 0 3px var(--inv-blue-soft); }
    .ltx-trip-list { height:620px; max-height:calc(100vh - 300px); min-height:360px; overflow-y:auto; overflow-x:hidden; padding:12px; display:grid; align-content:start; gap:10px; }
    .ltx-trip-card { width:100%; min-width:0; border:1px solid var(--inv-border); background:var(--inv-surface); border-radius:var(--inv-radius-md); padding:12px; cursor:pointer; text-align:left; color:var(--inv-text); transition:border-color .18s ease,background .18s ease,box-shadow .18s ease,transform .18s ease; }
    .ltx-trip-card:hover { background:var(--inv-surface-soft); border-color:var(--inv-border-strong); }
    .ltx-trip-card.is-active { border-color:var(--inv-blue); box-shadow:0 0 0 3px var(--inv-blue-soft); }
    .ltx-trip-top { display:flex; align-items:flex-start; justify-content:space-between; gap:10px; min-width:0; }
    .ltx-trip-main { min-width:0; flex:1; }
    .ltx-trip-main strong { display:block; color:var(--inv-text); font-size:13px; font-weight:600; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .ltx-trip-main span { display:block; margin-top:4px; color:var(--inv-muted); font-size:11.5px; font-weight:500; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .ltx-trip-stats { margin-top:11px; display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:7px; }
    .ltx-mini { min-width:0; border:1px solid var(--inv-border); background:var(--inv-surface-soft); border-radius:var(--inv-radius-sm); padding:7px; }
    .ltx-mini small { display:block; color:var(--inv-muted); font-size:10px; font-weight:600; text-transform:uppercase; letter-spacing:.03em; margin-bottom:4px; }
    .ltx-mini b { display:block; color:var(--inv-text); font-size:12px; font-weight:600; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .ltx-progress { height:7px; margin-top:10px; border-radius:var(--inv-radius-pill,999px); background:var(--inv-border); overflow:hidden; }
    .ltx-progress span { display:block; height:100%; width:var(--pct,0%); border-radius:inherit; background:var(--inv-blue); transition:width .3s ease; }
    .ltx-status { display:inline-flex; align-items:center; gap:6px; min-height:24px; padding:4px 8px; border-radius:var(--inv-radius-sm); font-size:11px; font-weight:600; white-space:nowrap; background:var(--inv-slate-soft); color:var(--inv-slate); }
    .ltx-status::before { content:""; width:7px; height:7px; border-radius:99px; background:currentColor; }
    .ltx-status.in_transit, .ltx-status.dispatched { background:var(--inv-emerald-soft); color:var(--inv-emerald); }
    .ltx-status.draft, .ltx-status.packed { background:var(--inv-amber-soft); color:var(--inv-amber); }
    .ltx-status.failed, .ltx-status.cancelled { background:var(--inv-red-soft); color:var(--inv-red); }
    .ltx-status.delivered { background:var(--inv-blue-soft); color:var(--inv-blue); }
    .ltx-map-card { display:grid; grid-template-rows:auto auto; min-height:710px; }
    .ltx-map-shell { position:relative; min-width:0; min-height:220px; background:var(--inv-surface-soft); display:grid; place-items:center; padding:26px; text-align:center; }
    .ltx-map-shell strong { display:block; color:var(--inv-text); font-size:14px; font-weight:600; margin-bottom:6px; }
    .ltx-map-shell p { margin:0; max-width:480px; color:var(--inv-muted); font-size:12.5px; font-weight:500; line-height:1.5; }
    .ltx-map-shell .ltx-map-icon { width:44px; height:44px; margin:0 auto 12px; border-radius:var(--inv-radius-md); display:grid; place-items:center; background:var(--inv-slate-soft); color:var(--inv-slate); }
    .ltx-route-strip { display:flex; align-items:center; gap:10px; padding:12px 15px; border-top:1px solid var(--inv-border); background:var(--inv-surface); font-size:12px; font-weight:600; color:var(--inv-text); flex-wrap:wrap; }
    .ltx-route-strip svg { width:15px; height:15px; color:var(--inv-muted); }
    .ltx-live-pill { min-height:32px; border:1px solid var(--inv-border); background:var(--inv-surface-soft); color:var(--inv-muted); border-radius:var(--inv-radius-md); display:inline-flex; align-items:center; gap:8px; padding:6px 10px; font-size:11.5px; font-weight:600; }
    .ltx-live-dot { width:8px; height:8px; border-radius:99px; background:var(--inv-slate); }
    .ltx-live-dot.is-live { background:var(--inv-emerald); box-shadow:0 0 0 4px var(--inv-emerald-soft); }
    .ltx-details { display:grid; grid-template-columns:minmax(0,.95fr) minmax(0,1.05fr); gap:14px; }
    .ltx-detail-grid { padding:14px; display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px; }
    .ltx-info { border:1px solid var(--inv-border); background:var(--inv-surface-soft); border-radius:var(--inv-radius-md); padding:10px; min-width:0; }
    .ltx-info small { display:flex; align-items:center; gap:6px; color:var(--inv-muted); font-size:10px; font-weight:600; text-transform:uppercase; letter-spacing:.035em; margin-bottom:6px; }
    .ltx-info small svg { width:13px; height:13px; }
    .ltx-info strong { display:block; color:var(--inv-text); font-size:13px; font-weight:600; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .ltx-info span { display:block; margin-top:3px; color:var(--inv-muted); font-size:11.5px; font-weight:500; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .ltx-timeline { padding:14px; border-left:1px solid var(--inv-border); display:grid; gap:10px; align-content:start; }
    .ltx-step { display:grid; grid-template-columns:auto minmax(0,1fr) auto; gap:10px; align-items:start; padding:10px; border:1px solid var(--inv-border); border-radius:var(--inv-radius-md); background:var(--inv-surface-soft); }
    .ltx-step-dot { width:28px; height:28px; border-radius:var(--inv-radius-md); display:grid; place-items:center; background:var(--inv-slate-soft); color:var(--inv-slate); }
    .ltx-step.done .ltx-step-dot { background:var(--inv-emerald-soft); color:var(--inv-emerald); }
    .ltx-step.active .ltx-step-dot { background:var(--inv-blue-soft); color:var(--inv-blue); }
    .ltx-step strong { display:block; color:var(--inv-text); font-size:12.5px; font-weight:600; }
    .ltx-step span { display:block; margin-top:3px; color:var(--inv-muted); font-size:11.5px; font-weight:500; }
    .ltx-step time { color:var(--inv-muted); font-size:11px; font-weight:600; white-space:nowrap; }
    .ltx-empty { padding:24px 12px; color:var(--inv-muted); text-align:center; font-size:13px; font-weight:500; }
    @media (max-width:1280px) { .ltx-kpis { grid-template-columns:repeat(3,minmax(0,1fr)); } .ltx-board { grid-template-columns:1fr; } .ltx-trip-list { height:auto; max-height:360px; } .ltx-map-card { min-height:auto; } }
    @media (max-width:860px) { .ltx-kpis { grid-template-columns:repeat(2,minmax(0,1fr)); } .ltx-details { grid-template-columns:1fr; } .ltx-timeline { border-left:0; border-top:1px solid var(--inv-border); } }
    @media (max-width:620px) { .ltx-head { flex-direction:column; } .ltx-actions { justify-content:flex-start; width:100%; } .ltx-kpis { grid-template-columns:1fr; } .ltx-toolbar { grid-template-columns:1fr; } .ltx-trip-stats, .ltx-detail-grid { grid-template-columns:1fr; } }
  </style>

  <header class="ltx-head">
    <div class="ltx-head-copy">
      <span class="ltx-kicker"><i data-lucide="navigation"></i> Logistics tracking</span>
      <h1 class="ltx-title">Delivery Tracking</h1>
      <p class="ltx-subtitle">Status-based tracking for outbound dispatches. Vehicle and driver details are entered manually today; live GPS/map tracking will be added once a GPS or driver-app integration is connected.</p>
    </div>
    <div class="ltx-actions">
      <button class="ltx-btn ltx-btn-primary" type="button" data-ltx-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
    </div>
  </header>

  <section class="ltx-kpis" aria-label="Delivery tracking summary">
    <article class="ltx-kpi blue"><div><small>Total dispatches</small><strong data-ltx-kpi="total_dispatches">0</strong><span>All statuses</span></div><div class="ltx-kpi-icon"><i data-lucide="route"></i></div></article>
    <article class="ltx-kpi amber"><div><small>Preparing</small><strong data-ltx-kpi="preparing">0</strong><span>Draft / packed</span></div><div class="ltx-kpi-icon"><i data-lucide="clock-3"></i></div></article>
    <article class="ltx-kpi emerald"><div><small>In transit</small><strong data-ltx-kpi="in_transit">0</strong><span>Dispatched / in transit</span></div><div class="ltx-kpi-icon"><i data-lucide="truck"></i></div></article>
    <article class="ltx-kpi cyan"><div><small>Delivered</small><strong data-ltx-kpi="delivered">0</strong><span>Completed</span></div><div class="ltx-kpi-icon"><i data-lucide="badge-check"></i></div></article>
    <article class="ltx-kpi red"><div><small>Vehicles assigned</small><strong data-ltx-kpi="assigned_vehicles">0</strong><span>Have a vehicle number</span></div><div class="ltx-kpi-icon"><i data-lucide="alert-triangle"></i></div></article>
  </section>

  <section class="ltx-board">
    <article class="ltx-card">
      <div class="ltx-card-head">
        <div><h2 class="ltx-card-title">Tracked dispatches</h2><p class="ltx-card-subtitle">Click a dispatch to view its stage and timeline.</p></div>
        <span class="ltx-live-pill"><span class="ltx-live-dot" data-ltx-feed-dot></span><span data-ltx-feed-status>Loading...</span></span>
      </div>
      <div class="ltx-toolbar">
        <input class="ltx-input" type="search" placeholder="Search driver, vehicle, dispatch..." data-ltx-search>
        <select class="ltx-select" data-ltx-status-filter>
          <option value="all">All status</option>
          <option value="draft">Draft</option>
          <option value="packed">Packed</option>
          <option value="dispatched">Dispatched</option>
          <option value="in_transit">In transit</option>
          <option value="delivered">Delivered</option>
          <option value="failed">Failed</option>
          <option value="cancelled">Cancelled</option>
        </select>
      </div>
      <div class="ltx-trip-list" data-ltx-trip-list>
        <div class="ltx-empty">Loading dispatches...</div>
      </div>
    </article>

    <article class="ltx-card ltx-map-card">
      <div class="ltx-card-head">
        <div><h2 class="ltx-card-title">Dispatch detail</h2><p class="ltx-card-subtitle">Route and telemetry appear here once a dispatch is selected.</p></div>
        <span class="ltx-status" data-ltx-selected-status>--</span>
      </div>
      <div class="ltx-map-shell">
        <div>
          <div class="ltx-map-icon"><i data-lucide="map-pin-off"></i></div>
          <strong>Live map view not connected</strong>
          <p>GPS / driver-app tracking is not wired up yet. This panel will show a live map once that integration is added. Route and status below are real dispatch data.</p>
        </div>
      </div>
      <div class="ltx-route-strip">
        <i data-lucide="warehouse"></i><span data-ltx-info="pickup_point">--</span>
        <i data-lucide="arrow-right"></i>
        <i data-lucide="map-pin"></i><span data-ltx-info="drop_point">--</span>
      </div>
      <div class="ltx-details">
        <div class="ltx-detail-grid">
          <div class="ltx-info"><small><i data-lucide="hash"></i> Dispatch</small><strong data-ltx-info="dispatch_no">--</strong><span data-ltx-info="reference_type">--</span></div>
          <div class="ltx-info"><small><i data-lucide="truck"></i> Vehicle</small><strong data-ltx-info="vehicle_no">--</strong><span data-ltx-info="warehouse_name">--</span></div>
          <div class="ltx-info"><small><i data-lucide="user-round"></i> Driver</small><strong data-ltx-info="driver_name">--</strong><span data-ltx-info="driver_phone">--</span></div>
          <div class="ltx-info"><small><i data-lucide="activity"></i> Stage</small><strong data-ltx-info="stage">--</strong><span data-ltx-info="live_mode">--</span></div>
          <div class="ltx-info"><small><i data-lucide="map-pin"></i> Current location</small><strong data-ltx-info="location_name">--</strong><span data-ltx-info="coordinates">--</span></div>
          <div class="ltx-info"><small><i data-lucide="timer"></i> ETA</small><strong data-ltx-info="eta">--</strong><span data-ltx-info="last_updated">--</span></div>
        </div>
        <div class="ltx-timeline" data-ltx-timeline><div class="ltx-empty">Select a dispatch to view its timeline.</div></div>
      </div>
    </article>
  </section>

  <script>
  (function () {
    'use strict';

    if (window.InventoryLiveTrackingRuntime && typeof window.InventoryLiveTrackingRuntime.destroy === 'function') {
      window.InventoryLiveTrackingRuntime.destroy();
    }

    var page = document.getElementById('inventoryLiveTrackingPage');
    if (!page) { return; }

    var app = document.getElementById('inventoryApp');
    var context = {};
    try { context = app ? JSON.parse(app.getAttribute('data-inventory-context') || '{}') : {}; } catch (ignore) { context = {}; }

    var apiUrl = page.getAttribute('data-api-url') || '';
    var pollTimer = null;
    var selectedTripId = null;
    var trips = [];
    var summary = {};
    var loaded = false;
    var loadFailed = false;

    function escapeHtml(value) {
      return String(value == null ? '' : value)
        .replace(/&/g, '&amp;').replace(/</g, '&lt;')
        .replace(/>/g, '&gt;').replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
    }

    function statusLabel(status) {
      if (!status) { return 'Unknown'; }
      return status.split('_').map(function (part) {
        return part.charAt(0).toUpperCase() + part.slice(1);
      }).join(' ');
    }

    function refreshLucide() {
      if (window.lucide && typeof window.lucide.createIcons === 'function') { window.lucide.createIcons(); }
    }

    function mapRow(row) {
      var tracking = row.tracking || {};
      return {
        trip_id: row.id,
        dispatch_no: row.dispatch_no || ('#' + row.id),
        status: row.dispatch_status || 'draft',
        progress: tracking.progress || 0,
        driver_name: row.driver_name || '',
        driver_phone: row.driver_phone || '',
        vehicle_no: row.vehicle_no || '',
        warehouse_name: row.warehouse_name || '',
        reference_type: row.reference_type || '',
        stage: tracking.stage || '',
        eta: tracking.eta || '',
        location_name: tracking.current_location || '',
        lat: tracking.lat,
        lng: tracking.lng,
        pickup_point: tracking.pickup_point || '',
        drop_point: tracking.drop_point || '',
        last_ping_at: tracking.last_ping_at || '',
        live_mode: tracking.live_mode || 'manual',
        timeline: row.timeline || []
      };
    }

    function filteredTrips() {
      var searchEl = page.querySelector('[data-ltx-search]');
      var statusEl = page.querySelector('[data-ltx-status-filter]');
      var q = searchEl ? String(searchEl.value || '').toLowerCase().trim() : '';
      var status = statusEl ? statusEl.value : 'all';
      return trips.filter(function (trip) {
        var haystack = [trip.dispatch_no, trip.driver_name, trip.vehicle_no, trip.warehouse_name, trip.status].join(' ').toLowerCase();
        return (status === 'all' || trip.status === status) && (!q || haystack.indexOf(q) !== -1);
      });
    }

    function updateKpis() {
      var keys = ['total_dispatches', 'preparing', 'in_transit', 'delivered', 'assigned_vehicles'];
      keys.forEach(function (key) {
        var el = page.querySelector('[data-ltx-kpi="' + key + '"]');
        if (el) { el.textContent = summary[key] != null ? summary[key] : 0; }
      });
    }

    function renderTripList() {
      var list = page.querySelector('[data-ltx-trip-list]');
      if (!list) { return; }

      if (!loaded) {
        list.innerHTML = '<div class="ltx-empty">Loading dispatches...</div>';
        return;
      }

      if (loadFailed) {
        list.innerHTML = '<div class="ltx-empty">Could not load dispatch data. Try refresh.</div>';
        return;
      }

      var visible = filteredTrips();
      if (!visible.length) {
        list.innerHTML = '<div class="ltx-empty">' + (trips.length ? 'No dispatches match the current filter.' : 'No outbound dispatches yet.') + '</div>';
        return;
      }

      list.innerHTML = visible.map(function (trip) {
        return '<button type="button" class="ltx-trip-card ' + (trip.trip_id === selectedTripId ? 'is-active' : '') + '" data-trip-id="' + trip.trip_id + '">' +
          '<div class="ltx-trip-top"><div class="ltx-trip-main"><strong>' + escapeHtml(trip.dispatch_no + (trip.drop_point ? ' \u00b7 ' + trip.drop_point : '')) + '</strong><span>' + escapeHtml((trip.vehicle_no || 'No vehicle assigned') + (trip.driver_name ? ' \u00b7 ' + trip.driver_name : '')) + '</span></div><span class="ltx-status ' + escapeHtml(trip.status) + '">' + statusLabel(trip.status) + '</span></div>' +
          '<div class="ltx-trip-stats"><div class="ltx-mini"><small>Stage</small><b>' + escapeHtml(trip.stage || '--') + '</b></div><div class="ltx-mini"><small>ETA</small><b>' + escapeHtml(trip.eta || '--') + '</b></div><div class="ltx-mini"><small>Updated</small><b>' + escapeHtml(trip.last_ping_at || '--') + '</b></div></div>' +
          '<div class="ltx-progress" style="--pct:' + Math.max(0, Math.min(100, trip.progress || 0)) + '%"><span></span></div>' +
        '</button>';
      }).join('');

      Array.prototype.forEach.call(list.querySelectorAll('[data-trip-id]'), function (btn) {
        btn.addEventListener('click', function () { selectTrip(parseInt(btn.getAttribute('data-trip-id'), 10)); });
      });
    }

    function setText(selector, value) {
      var el = page.querySelector(selector);
      if (el) { el.textContent = value === null || value === undefined || value === '' ? '--' : String(value); }
    }

    function selectTrip(tripId) {
      selectedTripId = tripId;
      var trip = trips.find(function (t) { return t.trip_id === tripId; }) || trips[0];
      if (!trip) {
        setText('[data-ltx-info="dispatch_no"]', null);
        return;
      }
      var statusEl = page.querySelector('[data-ltx-selected-status]');
      if (statusEl) { statusEl.className = 'ltx-status ' + trip.status; statusEl.textContent = statusLabel(trip.status); }
      setText('[data-ltx-info="dispatch_no"]', trip.dispatch_no);
      setText('[data-ltx-info="reference_type"]', trip.reference_type ? statusLabel(trip.reference_type) : null);
      setText('[data-ltx-info="vehicle_no"]', trip.vehicle_no || 'Not assigned');
      setText('[data-ltx-info="warehouse_name"]', trip.warehouse_name);
      setText('[data-ltx-info="driver_name"]', trip.driver_name || 'Not assigned');
      setText('[data-ltx-info="driver_phone"]', trip.driver_phone);
      setText('[data-ltx-info="stage"]', trip.stage);
      setText('[data-ltx-info="live_mode"]', trip.live_mode === 'manual' ? 'Manually updated' : statusLabel(trip.live_mode));
      setText('[data-ltx-info="location_name"]', trip.location_name);
      setText('[data-ltx-info="coordinates"]', (trip.lat != null && trip.lng != null) ? (trip.lat + ', ' + trip.lng) : 'GPS not connected');
      setText('[data-ltx-info="eta"]', trip.eta);
      setText('[data-ltx-info="last_updated"]', trip.last_ping_at);
      setText('[data-ltx-info="pickup_point"]', trip.pickup_point || 'Warehouse');
      setText('[data-ltx-info="drop_point"]', trip.drop_point || 'Delivery location');
      renderTimeline(trip);
      renderTripList();
      refreshLucide();
    }

    function renderTimeline(trip) {
      var wrap = page.querySelector('[data-ltx-timeline]');
      if (!wrap) { return; }
      var steps = (trip.timeline || []).map(function (step) {
        return {
          state: step.state || 'pending',
          title: step.label || '',
          note: step.time ? '' : 'Pending',
          when: step.time || ''
        };
      });
      if (!steps.length) {
        wrap.innerHTML = '<div class="ltx-empty">No timeline events recorded yet.</div>';
        return;
      }
      wrap.innerHTML = steps.map(function (step) {
        var icon = step.state === 'done' ? 'check' : (step.state === 'active' ? 'navigation' : 'circle');
        return '<div class="ltx-step ' + escapeHtml(step.state) + '"><div class="ltx-step-dot"><i data-lucide="' + icon + '"></i></div><div><strong>' + escapeHtml(step.title) + '</strong><span>' + escapeHtml(step.note) + '</span></div><time>' + escapeHtml(step.when) + '</time></div>';
      }).join('');
    }

    function renderAll() {
      updateKpis();
      renderTripList();
      if (selectedTripId && trips.some(function (t) { return t.trip_id === selectedTripId; })) {
        selectTrip(selectedTripId);
      } else if (trips.length) {
        selectTrip(trips[0].trip_id);
      } else {
        selectTrip(null);
      }
      var feedStatus = page.querySelector('[data-ltx-feed-status]');
      var feedDot = page.querySelector('[data-ltx-feed-dot]');
      if (feedStatus) {
        feedStatus.textContent = loadFailed ? 'Feed unavailable' : ('Updated ' + new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }));
      }
      if (feedDot) {
        feedDot.className = 'ltx-live-dot' + (loadFailed ? '' : ' is-live');
      }
      refreshLucide();
    }

    function fetchDispatches() {
      if (!apiUrl) { loaded = true; loadFailed = true; renderAll(); return; }
      var params = new URLSearchParams();
      params.set('brand_id', context.brand_id || 0);
      params.set('branch_id', context.branch_id || 0);
      params.set('user_id', context.user_id || 0);
      fetch(apiUrl + '?' + params.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
        .then(function (res) { return res.json(); })
        .then(function (json) {
          loaded = true;
          if (json && json.success && json.data) {
            loadFailed = false;
            trips = (json.data.rows || []).map(mapRow);
            summary = json.data.summary || {};
          } else {
            loadFailed = true;
          }
          renderAll();
        })
        .catch(function () {
          loaded = true;
          loadFailed = true;
          renderAll();
        });
    }

    function initEvents() {
      var refresh = page.querySelector('[data-ltx-refresh]');
      var search = page.querySelector('[data-ltx-search]');
      var status = page.querySelector('[data-ltx-status-filter]');
      if (refresh) { refresh.addEventListener('click', fetchDispatches); }
      if (search) { search.addEventListener('input', renderTripList); }
      if (status) { status.addEventListener('change', renderTripList); }
    }

    window.InventoryLiveTrackingRuntime = {
      destroy: function () {
        if (pollTimer) { window.clearInterval(pollTimer); }
      }
    };

    initEvents();
    fetchDispatches();
    pollTimer = window.setInterval(fetchDispatches, 20000);
  }());
  </script>
</section>
