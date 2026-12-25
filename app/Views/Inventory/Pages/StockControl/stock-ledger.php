<section class="inv-sc-page sc-ledger-page" id="scLedgerPage">

<style>
  .inv-sc-page, .inv-sc-page * { box-sizing: border-box; }
  .inv-sc-page { width: 100%; max-width: 100%; overflow-x: hidden; display: flex; flex-direction: column; gap: 14px; color: var(--inv-text); }
  .sc-page-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; flex-wrap: wrap; }
  .sc-head-copy { min-width: 0; flex: 1 1 420px; display: grid; grid-template-columns: 38px minmax(0, 1fr); column-gap: 12px; row-gap: 2px; align-items: start; }
  .sc-eyebrow { display: contents; color: var(--inv-muted); font-size: 11px; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; }
  .sc-eyebrow svg { grid-column: 1; grid-row: 1 / span 3; width: 38px; height: 38px; padding: 10px; box-sizing: border-box; border: 1px solid var(--inv-border); border-radius: 8px; background: var(--inv-primary-soft); color: var(--inv-primary); }
  .sc-page-title { grid-column: 2; grid-row: 2; margin: 0; font-size: 21px; line-height: 1.2; font-weight: 600; color: var(--inv-text); letter-spacing: -.02em; }
  .sc-page-subtitle { grid-column: 2; grid-row: 3; margin: 4px 0 0; max-width: 780px; color: var(--inv-muted); font-size: 13px; font-weight: 500; line-height: 1.5; }
  .sc-head-actions { display: flex; gap: 8px; align-items: center; justify-content: flex-end; flex-wrap: wrap; flex: 0 0 auto; }
  .sc-kpi-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; width: 100%; }
  .sc-kpi { min-width: 0; background: var(--inv-surface); border: 1px solid var(--inv-border); border-radius: var(--inv-radius-md); box-shadow: var(--inv-shadow-sm); padding: 14px; display: flex; align-items: center; gap: 12px; }
  .sc-kpi-icon { width: 38px; height: 38px; flex: 0 0 38px; display: grid; place-items: center; border-radius: var(--inv-radius-sm); background: var(--inv-slate-soft); color: var(--inv-slate); }
  .sc-kpi-icon svg { width: 18px; height: 18px; }
  .sc-kpi-icon.blue { background: var(--inv-blue-soft); color: var(--inv-blue); }
  .sc-kpi-icon.emerald { background: var(--inv-emerald-soft); color: var(--inv-emerald); }
  .sc-kpi-icon.amber { background: var(--inv-amber-soft); color: var(--inv-amber); }
  .sc-kpi-icon.red { background: var(--inv-red-soft); color: var(--inv-red); }
  .sc-kpi-icon.violet { background: var(--inv-violet-soft); color: var(--inv-violet); }
  .sc-kpi-icon.cyan { background: var(--inv-cyan-soft); color: var(--inv-cyan); }
  .sc-kpi-body { min-width: 0; }
  .sc-kpi-label { display: block; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .035em; color: var(--inv-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .sc-kpi-value { display: block; margin-top: 6px; font-size: 22px; line-height: 1; font-weight: 600; color: var(--inv-text); letter-spacing: -.02em; font-variant-numeric: tabular-nums; }
  .sc-kpi-hint { display: block; margin-top: 5px; font-size: 12px; color: var(--inv-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .sc-card { background: var(--inv-surface); border: 1px solid var(--inv-border); border-radius: var(--inv-radius-md); box-shadow: var(--inv-shadow-sm); overflow: hidden; max-width: 100%; }
  .sc-card-head { padding: 14px 16px; display: flex; align-items: center; justify-content: space-between; gap: 12px; border-bottom: 1px solid var(--inv-border); flex-wrap: wrap; }
  .sc-card-title { margin: 0; font-size: 15px; font-weight: 600; color: var(--inv-text); }
  .sc-card-subtitle { margin: 4px 0 0; font-size: 12px; font-weight: 500; color: var(--inv-muted); }
  .sc-card-body { padding: 16px; }
  .sc-toolbar { display: flex; align-items: end; gap: 10px; flex-wrap: wrap; padding: 12px; background: var(--inv-surface); border: 1px solid var(--inv-border); border-radius: var(--inv-radius-md); box-shadow: var(--inv-shadow-sm); max-width: 100%; }
  .sc-field { display: flex; flex-direction: column; gap: 5px; min-width: 0; }
  .sc-field label { font-size: 11px; font-weight: 600; color: var(--inv-muted); text-transform: uppercase; letter-spacing: .03em; }
  .sc-search { flex: 1 1 280px; min-width: 220px; }
  .sc-select-field { flex: 0 1 180px; }
  .sc-input, .sc-select, .sc-textarea { width: 100%; min-height: 38px; border: 1px solid var(--inv-control-border); background: var(--inv-surface); color: var(--inv-text); border-radius: var(--inv-radius-sm); padding: 8px 10px; font-size: 13px; font-weight: 500; outline: none; max-width: 100%; }
  .sc-textarea { min-height: 84px; resize: vertical; }
  .sc-input:focus, .sc-select:focus, .sc-textarea:focus { border-color: var(--inv-blue); box-shadow: 0 0 0 3px var(--inv-blue-soft); }
  .sc-btn { min-height: 36px; display: inline-flex; align-items: center; justify-content: center; gap: 6px; border: 1px solid var(--inv-control-border); border-radius: var(--inv-radius-sm); background: var(--inv-surface); color: var(--inv-text-soft); padding: 8px 11px; font-size: 12px; font-weight: 600; text-decoration: none; white-space: nowrap; cursor: pointer; transition: background .18s ease, border-color .18s ease, color .18s ease; }
  .sc-btn:hover { background: var(--inv-surface-soft); border-color: var(--inv-border-strong); color: var(--inv-text); }
  .sc-btn svg { width: 14px; height: 14px; }
  .sc-btn-primary { background: var(--inv-primary); border-color: var(--inv-primary); color: var(--inv-surface); }
  .sc-btn-primary:hover { background: var(--inv-primary-hover); border-color: var(--inv-primary-hover); color: var(--inv-surface); }
  .sc-btn-danger { background: var(--inv-red-soft); border-color: var(--inv-red-soft); color: var(--inv-red); }
  .sc-btn-soft { background: var(--inv-primary-soft); color: var(--inv-text-soft); }
  .sc-icon-btn { width: 34px; height: 34px; padding: 0; }
  .sc-badge { display: inline-flex; align-items: center; justify-content: center; gap: 4px; max-width: 128px; min-height: 23px; padding: 3px 8px; border-radius: var(--inv-radius-xs); font-size: 11px; font-weight: 600; line-height: 1.2; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; vertical-align: middle; }
  .sc-badge.blue { background: var(--inv-blue-soft); color: var(--inv-blue); }
  .sc-badge.emerald { background: var(--inv-emerald-soft); color: var(--inv-emerald); }
  .sc-badge.amber { background: var(--inv-amber-soft); color: var(--inv-amber); }
  .sc-badge.red { background: var(--inv-red-soft); color: var(--inv-red); }
  .sc-badge.violet { background: var(--inv-violet-soft); color: var(--inv-violet); }
  .sc-badge.cyan { background: var(--inv-cyan-soft); color: var(--inv-cyan); }
  .sc-badge.slate { background: var(--inv-slate-soft); color: var(--inv-slate); }
  .sc-table-wrap { width: 100%; max-width: 100%; overflow-x: auto; overflow-y: hidden; border-radius: var(--inv-radius-md); -webkit-overflow-scrolling: touch; }
  .sc-table { width: 100%; min-width: 980px; border-collapse: collapse; table-layout: fixed; }
  .sc-table th, .sc-table td { padding: 10px 12px; border-bottom: 1px solid var(--inv-border); text-align: left; vertical-align: middle; font-size: 12.5px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .sc-table th { background: var(--inv-surface-soft); color: var(--inv-muted); font-size: 11px; font-weight: 600; letter-spacing: .035em; text-transform: uppercase; }
  .sc-table td { color: var(--inv-text-soft); font-weight: 500; }
  .sc-table tr:last-child td { border-bottom: 0; }
  .sc-table tbody tr { cursor: pointer; }
  .sc-table tbody tr:hover { background: var(--inv-surface-soft); }
  .sc-main-title { display: block; color: var(--inv-text); font-size: 13px; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .sc-main-meta { display: block; margin-top: 3px; color: var(--inv-muted); font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 11px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .sc-num { text-align: right !important; font-variant-numeric: tabular-nums; font-feature-settings: 'tnum'; }
  .sc-actions-cell { text-align: right !important; overflow: visible !important; }
  .sc-row-actions { display: inline-flex; align-items: center; justify-content: flex-end; gap: 6px; max-width: 100%; }
  .sc-pagination { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 14px; border-top: 1px solid var(--inv-border); flex-wrap: wrap; }
  .sc-pagination span { color: var(--inv-muted); font-size: 12px; font-weight: 500; }
  .sc-mini-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
  .sc-mini-card { border: 1px solid var(--inv-border); background: var(--inv-surface-soft); border-radius: var(--inv-radius-md); padding: 12px; min-width: 0; }
  .sc-mini-card span { display: block; color: var(--inv-muted); font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .03em; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .sc-mini-card strong { display: block; margin-top: 6px; color: var(--inv-text); font-size: 15px; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .sc-form-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
  .sc-form-grid .wide-2 { grid-column: span 2; }
  .sc-form-grid .wide-4 { grid-column: 1 / -1; }
  .sc-work-grid { display: grid; grid-template-columns: minmax(0, 1fr) minmax(280px, 340px); gap: 14px; align-items: start; max-width: 100%; }
  .sc-stack { display: grid; gap: 12px; }
  .sc-info-list { display: grid; gap: 8px; }
  .sc-info-row { display: grid; grid-template-columns: minmax(120px, 160px) minmax(0, 1fr); gap: 10px; padding: 9px 10px; border: 1px solid var(--inv-border); background: var(--inv-surface-soft); border-radius: var(--inv-radius-sm); }
  .sc-info-row span { color: var(--inv-muted); font-size: 12px; font-weight: 500; }
  .sc-info-row strong { color: var(--inv-text); font-size: 12.5px; font-weight: 600; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .sc-line-grid { display: grid; gap: 8px; }
  .sc-line-head, .sc-line-row { display: grid; grid-template-columns: minmax(180px, 1.4fr) repeat(3, minmax(82px, .6fr)) minmax(120px, .8fr) 34px; gap: 8px; align-items: center; }
  .sc-line-head { color: var(--inv-muted); font-size: 11px; font-weight: 600; letter-spacing: .03em; text-transform: uppercase; padding: 0 2px; }
  .sc-line-row { padding: 8px; border: 1px solid var(--inv-border); border-radius: var(--inv-radius-sm); background: var(--inv-surface); }
  .sc-empty { display: none; padding: 34px 18px; text-align: center; color: var(--inv-muted); }
  .sc-empty svg { width: 42px; height: 42px; opacity: .55; margin-bottom: 10px; }
  .sc-empty strong { display:block; color:var(--inv-text); font-size:14px; font-weight:600; margin-bottom:4px; }
  .sc-empty p { margin:0; font-size:13px; }
  .sc-drawer-backdrop { position: fixed; inset: 0; z-index: 2600; background: color-mix(in srgb, var(--inv-text) 35%, transparent); opacity: 0; pointer-events: none; transition: opacity .2s ease; }
  .sc-drawer { position: fixed; top: 0; right: 0; bottom: 0; z-index: 2601; width: min(480px, 100vw); background: var(--inv-surface); border-left: 1px solid var(--inv-border); box-shadow: var(--inv-shadow-lg); transform: translateX(100%); transition: transform .24s ease; display: flex; flex-direction: column; overflow: hidden; }
  .sc-drawer-backdrop.open { opacity: 1; pointer-events: auto; }
  .sc-drawer.open { transform: translateX(0); }
  .sc-drawer-head { padding: 16px; border-bottom: 1px solid var(--inv-border); display: flex; justify-content: space-between; gap: 12px; align-items: flex-start; }
  .sc-drawer-head h3 { margin: 0; font-size: 16px; font-weight: 600; color: var(--inv-text); }
  .sc-drawer-head p { margin: 4px 0 0; color: var(--inv-muted); font-size: 12px; font-weight: 500; }
  .sc-drawer-body { flex: 1; min-height: 0; overflow-y: auto; overflow-x: hidden; padding: 16px; }
  .sc-toast { position: fixed; right: 18px; bottom: 18px; z-index: 2800; min-width: 220px; max-width: min(360px, calc(100vw - 36px)); padding: 10px 12px; border-radius: var(--inv-radius-sm); background: var(--inv-surface); border: 1px solid var(--inv-border); box-shadow: var(--inv-shadow-md); color: var(--inv-text); font-size: 13px; font-weight: 600; transform: translateY(12px); opacity: 0; pointer-events: none; transition: .2s ease; }
  .sc-toast.show { opacity: 1; transform: translateY(0); }
  @media (max-width: 1180px) { .sc-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } .sc-work-grid { grid-template-columns: 1fr; } .sc-form-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
  @media (max-width: 720px) { .inv-sc-page { gap: 12px; } .sc-page-title { font-size: 19px; } .sc-kpi-grid, .sc-mini-grid { grid-template-columns: 1fr; } .sc-toolbar { align-items: stretch; } .sc-search, .sc-select-field, .sc-field { flex-basis: 100%; min-width: 0; } .sc-form-grid { grid-template-columns: 1fr; } .sc-form-grid .wide-2, .sc-form-grid .wide-4 { grid-column: auto; } .sc-line-head { display: none; } .sc-line-row { grid-template-columns: 1fr; } .sc-drawer { width: 100vw; } .sc-info-row { grid-template-columns: 1fr; } }

  .sc-loading-row td { color: var(--inv-muted); text-align: center; padding: 20px 12px; }
  .sc-btn[disabled] { opacity: .55; cursor: not-allowed; }
  .sc-kpi-value.is-small { font-size: 18px; }
  .sc-ledger-page .sc-page-head { align-items: center; min-height: 106px; padding: 20px 22px; border: 1px solid var(--inv-border); border-radius: 8px; background: var(--inv-surface); box-shadow: var(--inv-shadow-sm); }
  .sc-ledger-page .sc-head-copy { display: flex; align-items: center; gap: 14px; grid-template-columns: none; }
  .sc-ledger-page .sc-hero-icon, .sc-ledger-page .sc-kpi-icon { display: inline-flex; align-items: center; justify-content: center; line-height: 0; flex: none; }
  .sc-ledger-page .sc-hero-icon { width: 54px; height: 54px; border-radius: 10px; background: var(--inv-primary-soft); color: var(--inv-primary); }
  .sc-ledger-page .sc-hero-icon svg, .sc-ledger-page .sc-kpi-icon svg, .sc-ledger-page .sc-btn svg, .sc-ledger-page .sc-kpi-bars i { display: block; }
  .sc-ledger-page .sc-hero-icon svg { width: 26px; height: 26px; }
  .sc-ledger-page .sc-eyebrow { display: block; margin: 0 0 4px; font-size: 11px; font-weight: 650; letter-spacing: .08em; }
  .sc-ledger-page .sc-page-title { margin: 0; font-size: 24px; font-weight: 650; letter-spacing: 0; }
  .sc-ledger-page .sc-page-subtitle { margin: 6px 0 0; font-size: 12.5px; }
  .sc-ledger-page .sc-btn { min-height: 39px; border-radius: 8px; font-weight: 650; }
  .sc-ledger-page .sc-kpi { min-height: 92px; padding: 14px 16px; border-radius: 8px; display: grid; grid-template-columns: 42px minmax(0, 1fr) auto; }
  .sc-ledger-page .sc-kpi-icon { width: 42px; height: 42px; border-radius: 10px; }
  .sc-ledger-page .sc-kpi-icon svg { width: 20px; height: 20px; }
  .sc-ledger-page .sc-kpi-label { font-size: 12px; font-weight: 500; letter-spacing: 0; text-transform: none; }
  .sc-ledger-page .sc-kpi-value { margin-top: 3px; font-size: 24px; font-weight: 650; }
  .sc-ledger-page .sc-kpi-bars { height: 38px; display: flex; align-items: flex-end; gap: 3px; }
  .sc-ledger-page .sc-kpi-bars i { width: 5px; border-radius: 4px; background: currentColor; }
  .sc-ledger-page .sc-kpi-bars i:nth-child(1) { height: 12px; } .sc-ledger-page .sc-kpi-bars i:nth-child(2) { height: 20px; } .sc-ledger-page .sc-kpi-bars i:nth-child(3) { height: 28px; } .sc-ledger-page .sc-kpi-bars i:nth-child(4) { height: 36px; } .sc-ledger-page .sc-kpi-bars i:nth-child(5) { height: 25px; }
  .sc-ledger-page .sc-kpi-bars.blue { color: var(--inv-blue); } .sc-ledger-page .sc-kpi-bars.emerald { color: var(--inv-emerald); } .sc-ledger-page .sc-kpi-bars.red { color: var(--inv-red); } .sc-ledger-page .sc-kpi-bars.amber { color: var(--inv-amber); }
  .sc-ledger-page .sc-toolbar, .sc-ledger-page .sc-card { border-radius: 8px; }
  .sc-ledger-page .sc-card-title { font-size: 16px; font-weight: 650; }
  .sc-ledger-page .sc-table tbody tr:hover { background: var(--inv-primary-soft); }
  .sc-ledger-page .sc-input, .sc-ledger-page .sc-select { min-height: 39px; border-radius: 8px; }
</style>

<header class="sc-page-head">
  <div class="sc-head-copy">
    <span class="sc-hero-icon"><i data-lucide="book-open"></i></span>
    <div>
      <div class="sc-eyebrow">Inventory / Stock Control</div>
      <h2 class="sc-page-title">Stock Ledger</h2>
      <p class="sc-page-subtitle">Read-only history of every stock change, with the item, location, quantity and resulting balance.</p>
    </div>
  </div>
  <div class="sc-head-actions">
    <button class="sc-btn" id="lgReload" type="button"><i data-lucide="refresh-cw"></i>Refresh</button>
    <button class="sc-btn" id="lgExport" type="button"><i data-lucide="download"></i>Export</button>
  </div>
</header>

<div class="sc-kpi-grid">
  <div class="sc-kpi"><span class="sc-kpi-icon blue"><i data-lucide="book-open"></i></span><div class="sc-kpi-body"><span class="sc-kpi-label">Total Movements</span><strong class="sc-kpi-value" id="lgKpiMovements">0</strong><small class="sc-kpi-hint">Recorded rows</small></div><span class="sc-kpi-bars blue"><i></i><i></i><i></i><i></i><i></i></span></div>
  <div class="sc-kpi"><span class="sc-kpi-icon emerald"><i data-lucide="arrow-down-to-line"></i></span><div class="sc-kpi-body"><span class="sc-kpi-label">Stock In Qty</span><strong class="sc-kpi-value" id="lgKpiIn">0</strong><small class="sc-kpi-hint">Quantity received</small></div><span class="sc-kpi-bars emerald"><i></i><i></i><i></i><i></i><i></i></span></div>
  <div class="sc-kpi"><span class="sc-kpi-icon red"><i data-lucide="arrow-up-from-line"></i></span><div class="sc-kpi-body"><span class="sc-kpi-label">Stock Out Qty</span><strong class="sc-kpi-value" id="lgKpiOut">0</strong><small class="sc-kpi-hint">Quantity issued</small></div><span class="sc-kpi-bars red"><i></i><i></i><i></i><i></i><i></i></span></div>
  <div class="sc-kpi"><span class="sc-kpi-icon amber"><i data-lucide="sliders-horizontal"></i></span><div class="sc-kpi-body"><span class="sc-kpi-label">Adjustments</span><strong class="sc-kpi-value" id="lgKpiAdjustments">0</strong><small class="sc-kpi-hint">Count and correction rows</small></div><span class="sc-kpi-bars amber"><i></i><i></i><i></i><i></i><i></i></span></div>
</div>

<div class="sc-toolbar">
  <div class="sc-field sc-search"><label>Search</label><input class="sc-input" id="lgSearch" placeholder="Search reference, item, warehouse or note"></div>
  <div class="sc-field sc-select-field"><label>Type</label><select class="sc-select" id="lgType"><option value="all">All types</option></select></div>
  <div class="sc-field sc-select-field"><label>Warehouse</label><select class="sc-select" id="lgWarehouse"><option value="all">All warehouses</option></select></div>
  <div class="sc-field sc-select-field"><label>Branches</label><select class="sc-select" id="lgBranchScope"><option value="">This branch</option><option value="authorized">All authorized branches</option></select></div>
  <div class="sc-field sc-select-field"><label>Item</label><select class="sc-select" id="lgItem"><option value="all">All items</option></select></div>
  <button class="sc-btn" id="lgClear" type="button"><i data-lucide="rotate-ccw"></i>Clear</button>
</div>

<div class="sc-card">
  <div class="sc-card-head"><div><h3 class="sc-card-title">Stock movement history</h3><p class="sc-card-subtitle">Read-only records. Stock changes are created through the operational stock workflows.</p></div><span class="sc-badge slate" id="lgCount">0 records</span></div>
  <div class="sc-table-wrap"><table class="sc-table"><colgroup><col style="width:11%"><col style="width:10%"><col style="width:18%"><col style="width:13%"><col style="width:7%"><col style="width:7%"><col style="width:8%"><col style="width:12%"><col style="width:9%"><col style="width:7%"></colgroup><thead><tr><th>Reference</th><th>Date / Time</th><th>Item</th><th>Movement</th><th class="sc-num">Stock In</th><th class="sc-num">Stock Out</th><th class="sc-num">Balance</th><th>Warehouse / Location</th><th>User</th><th>Details</th></tr></thead><tbody id="lgBody"><tr class="sc-loading-row"><td colspan="10">Loading ledger rows...</td></tr></tbody></table><div class="sc-empty" id="lgEmpty" style="display:none"><i data-lucide="inbox"></i><strong>No ledger rows found</strong><p>Try clearing the filters or post Stock In.</p></div></div>
  <div class="sc-pagination"><span id="lgPageInfo">Showing 0 records</span><div class="sc-row-actions"><button class="sc-btn" id="lgPrev" type="button"><i data-lucide="chevron-left"></i>Prev</button><button class="sc-btn" id="lgNext" type="button">Next<i data-lucide="chevron-right"></i></button></div></div>
</div>

<div class="sc-drawer-backdrop" data-sc-drawer-close></div><aside class="sc-drawer" aria-hidden="true"><div class="sc-drawer-head"><div><h3 id="scDrawerTitle">Details</h3><p id="scDrawerSub">Selected record</p></div><button class="sc-btn sc-icon-btn" type="button" data-sc-drawer-close><i data-lucide="x"></i></button></div><div class="sc-drawer-body" id="scDrawerBody"></div></aside><div class="sc-toast" id="scToast">Action completed</div>

<script>
(function(){
  var apiBase = '<?= function_exists('site_url') ? site_url('api/v1/inventory/stock-control') : '/index.php/api/v1/inventory/stock-control'; ?>';
  var rows = [], filtered = [], page = 1, pageSize = 10;
  var els = {body:document.getElementById('lgBody'), empty:document.getElementById('lgEmpty'), count:document.getElementById('lgCount'), info:document.getElementById('lgPageInfo'), search:document.getElementById('lgSearch'), type:document.getElementById('lgType'), warehouse:document.getElementById('lgWarehouse'), item:document.getElementById('lgItem'), branchScope:document.getElementById('lgBranchScope')};
  function escapeHtml(v){ return String(v == null ? '' : v).replace(/[&<>"']/g, function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]; }); }
  function fmt(n){ n = Number(n || 0); return n.toLocaleString(undefined, {maximumFractionDigits: 2}); }
  function money(n){ n = Number(n || 0); return n.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}); }
  function q(extra){ var p = new URLSearchParams(window.location.search || ''); p.set('page','stock-ledger'); Object.keys(extra || {}).forEach(function(k){ if(extra[k] !== undefined && extra[k] !== null && extra[k] !== '' && extra[k] !== 'all') p.set(k, extra[k]); }); return p.toString(); }
  function requestJson(endpoint, extra){ return fetch(apiBase + '/' + endpoint + '?' + q(extra || {}), {headers: {'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}}).then(function(r){ return r.json().then(function(j){ if(!r.ok || !j.success) throw new Error(j.message || 'Request failed'); return j.data || {}; }); }); }
  function fillSelect(select, list, valueKey, labelKey, first){ var current = select.value || 'all'; select.innerHTML = '<option value="all">'+first+'</option>' + (list || []).map(function(x){ return '<option value="'+escapeHtml(x[valueKey])+'">'+escapeHtml(x[labelKey] || x.label || '')+'</option>'; }).join(''); select.value = current; if(select.value !== current) select.value = 'all'; }
  function updateSummary(summary){ summary = summary || {}; document.getElementById('lgKpiMovements').textContent = fmt(summary.movement_count); document.getElementById('lgKpiIn').textContent = fmt(summary.total_stock_in); document.getElementById('lgKpiOut').textContent = fmt(summary.total_stock_out); document.getElementById('lgKpiAdjustments').textContent = fmt(summary.adjustment_count); }
  function load(){ els.body.innerHTML = '<tr class="sc-loading-row"><td colspan="10">Loading ledger rows...</td></tr>'; var scope=els.branchScope?els.branchScope.value:''; return requestJson('stock-ledger', scope?{branch_scope:scope}:{}).then(function(data){ rows = data.rows || []; filtered = rows.slice(); var dd = data.dropdowns || {}; fillSelect(els.type, dd.movement_types || [], 'key', 'label', 'All types'); fillSelect(els.warehouse, dd.warehouses || [], 'id', 'warehouse_name', 'All warehouses'); fillSelect(els.item, dd.items || [], 'id', 'item_name', 'All items'); updateSummary(data.summary || {}); applyFilters(); }).catch(function(err){ els.body.innerHTML = '<tr class="sc-loading-row"><td colspan="10">'+escapeHtml(err.message)+'</td></tr>'; showToast(err.message); }); }
  function applyFilters(){ var search=(els.search.value||'').toLowerCase(); var type=els.type.value; var wh=els.warehouse.value; var item=els.item.value; filtered=rows.filter(function(r){ var hay=[r.voucher_no,r.item_code,r.sku,r.item_name,r.movement_type_label,r.source_module,r.reference_type,r.reference_id,r.remarks,r.warehouse_name].join(' ').toLowerCase(); return (type==='all'||r.movement_type===type) && (wh==='all'||String(r.warehouse_id)===wh) && (item==='all'||String(r.item_id)===item) && hay.indexOf(search)!==-1; }); page=1; render(); }
  function render(){ var start=(page-1)*pageSize, slice=filtered.slice(start,start+pageSize); els.body.innerHTML=slice.map(function(r){ return '<tr data-id="'+r.id+'"><td><span class="sc-main-meta">'+escapeHtml(r.voucher_no)+'</span></td><td>'+escapeHtml(r.movement_date || '')+'</td><td><span class="sc-main-title">'+escapeHtml(r.item_name)+'</span><span class="sc-main-meta">'+escapeHtml(r.item_code || r.sku)+'</span></td><td><span class="sc-badge '+escapeHtml(r.movement_type_class)+'">'+escapeHtml(r.movement_type_label)+'</span></td><td class="sc-num">'+(Number(r.quantity_in)>0?('+'+fmt(r.quantity_in)):'—')+'</td><td class="sc-num">'+(Number(r.quantity_out)>0?('-'+fmt(r.quantity_out)):'—')+'</td><td class="sc-num"><strong>'+fmt(r.balance_after)+'</strong></td><td>'+escapeHtml(r.warehouse_name)+'<span class="sc-main-meta">'+escapeHtml((r.location_name||r.location_code||'')+(r.branch_id?' · '+r.branch_id:''))+'</span></td><td>'+escapeHtml(r.user_label||'System')+'</td><td><span class="sc-main-meta">'+escapeHtml((r.reference_type || '') + (r.reference_id ? (' #'+r.reference_id) : ''))+'</span></td></tr>'; }).join(''); els.empty.style.display=slice.length?'none':'block'; els.count.textContent=filtered.length+' records'; els.info.textContent=filtered.length?'Showing '+(start+1)+'-'+Math.min(start+pageSize,filtered.length)+' of '+filtered.length:'Showing 0 records'; document.getElementById('lgPrev').disabled=page===1; document.getElementById('lgNext').disabled=start+pageSize>=filtered.length; if(window.lucide) lucide.createIcons(); }
  function openRow(id){ var r=rows.find(function(x){ return String(x.id)===String(id); }); if(!r)return;var before=Number(r.balance_after||0)-Number(r.quantity_in||0)+Number(r.quantity_out||0),movement=Number(r.quantity_in||0)-Number(r.quantity_out||0); document.getElementById('scDrawerTitle').textContent=r.voucher_no || 'Ledger Row'; document.getElementById('scDrawerSub').textContent=(r.movement_type_label || '')+' · '+(r.warehouse_name || ''); document.getElementById('scDrawerBody').innerHTML='<div class="sc-info-list"><div class="sc-info-row"><span>Posting ID</span><strong>'+escapeHtml(r.id)+'</strong></div><div class="sc-info-row"><span>Movement reason</span><strong>'+escapeHtml(r.movement_type_label)+'</strong></div><div class="sc-info-row"><span>Warehouse / Location</span><strong>'+escapeHtml((r.warehouse_name||'')+' / '+(r.location_name||r.location_code||'Default'))+'</strong></div><div class="sc-info-row"><span>Before / Movement / After</span><strong>'+fmt(before)+' / '+(movement>=0?'+':'')+fmt(movement)+' / '+fmt(r.balance_after)+'</strong></div><div class="sc-info-row"><span>Batch / Expiry</span><strong>'+escapeHtml((r.batch_no||'—')+(r.expiry_date?' / '+r.expiry_date:''))+'</strong></div><div class="sc-info-row"><span>Serial</span><strong>'+escapeHtml(r.serial_no||'—')+'</strong></div><div class="sc-info-row"><span>Reference type / ID</span><strong>'+escapeHtml((r.reference_type||'—')+(r.reference_id?' #'+r.reference_id:''))+'</strong></div><div class="sc-info-row"><span>User / Timestamp</span><strong>'+escapeHtml((r.user_label||'System')+' / '+(r.movement_date||''))+'</strong></div><div class="sc-info-row"><span>Notes</span><strong>'+escapeHtml(r.remarks || '—')+'</strong></div></div>'; openDrawer(); }
  function openDrawer(){ document.querySelector('#scLedgerPage .sc-drawer-backdrop').classList.add('open'); document.querySelector('#scLedgerPage .sc-drawer').classList.add('open'); } function closeDrawer(){ document.querySelector('#scLedgerPage .sc-drawer-backdrop').classList.remove('open'); document.querySelector('#scLedgerPage .sc-drawer').classList.remove('open'); }
  function showToast(msg){ var t=document.getElementById('scToast'); t.textContent=msg; t.classList.add('show'); setTimeout(function(){t.classList.remove('show');},2600); }
  function exportCsv(){ var lines=[['Voucher','Date','Item Code','Item Name','Movement','In','Out','Balance','Warehouse','Source','Reference']]; filtered.forEach(function(r){ lines.push([r.voucher_no,r.movement_date,r.item_code,r.item_name,r.movement_type_label,r.quantity_in,r.quantity_out,r.balance_after,r.warehouse_name,r.source_module,(r.reference_type || '') + (r.reference_id ? (' #'+r.reference_id) : '')]); }); var csv=lines.map(function(r){ return r.map(function(v){ return '"'+String(v==null?'':v).replace(/"/g,'""')+'"'; }).join(','); }).join('\\n'); var a=document.createElement('a'); a.href=URL.createObjectURL(new Blob([csv],{type:'text/csv'})); a.download='stock-ledger.csv'; a.click(); }
  ['lgSearch','lgType','lgWarehouse','lgItem'].forEach(function(id){ document.getElementById(id).addEventListener(id==='lgSearch'?'input':'change',applyFilters); });
  document.getElementById('lgClear').onclick=function(){ els.search.value=''; els.type.value='all'; els.warehouse.value='all'; els.item.value='all'; if(els.branchScope && els.branchScope.value){ els.branchScope.value=''; load(); return; } applyFilters(); }; document.getElementById('lgBranchScope').addEventListener('change', load); document.getElementById('lgReload').onclick=load; document.getElementById('lgExport').onclick=exportCsv;
  document.getElementById('lgPrev').onclick=function(){ if(page>1){ page--; render(); } }; document.getElementById('lgNext').onclick=function(){ if(page*pageSize<filtered.length){ page++; render(); } }; els.body.addEventListener('click',function(e){ var tr=e.target.closest('tr'); if(tr) openRow(tr.dataset.id); }); document.querySelectorAll('#scLedgerPage [data-sc-drawer-close]').forEach(function(x){ x.addEventListener('click',closeDrawer); });
  load();
})();
</script>
</section>
