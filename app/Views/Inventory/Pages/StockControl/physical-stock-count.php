<?php
$listUrl = site_url('api/v1/inventory/stock-control/physical-stock-count');
$saveUrl = site_url('api/v1/inventory/stock-control/physical-stock-count/save');
?>
<section class="pc-page physical-count-page" id="physicalStockCountPage" data-page="physical-stock-count">
  <style>
    .pc-page { display:flex; flex-direction:column; gap:16px; color:var(--inv-text,#0f172a); max-width:100%; overflow-x:hidden; }
    .pc-page * { box-sizing:border-box; }
    .pc-head { display:flex; align-items:flex-start; justify-content:space-between; gap:14px; min-width:0; }
    .pc-title-wrap { display:flex; flex-direction:column; gap:6px; min-width:0; }
    .pc-kicker { display:inline-flex; align-items:center; gap:7px; width:max-content; max-width:100%; padding:5px 9px; border:1px solid var(--inv-border,#d8e0ea); border-radius:7px; background:var(--inv-card,#fff); font-size:12px; font-weight:650; color:var(--inv-muted,#64748b); }
    .pc-title { margin:0; font-size:24px; line-height:1.1; font-weight:750; letter-spacing:-.04em; color:var(--inv-text,#0f172a); }
    .pc-subtitle { margin:0; font-size:13px; line-height:1.45; color:var(--inv-muted,#64748b); font-weight:500; }
    .pc-actions { display:flex; align-items:center; gap:8px; flex-wrap:wrap; justify-content:flex-end; flex:0 0 auto; }
    .pc-btn { height:38px; border:1px solid var(--inv-border,#d8e0ea); border-radius:7px; background:var(--inv-card,#fff); color:var(--inv-text,#0f172a); font-size:13px; font-weight:650; padding:0 12px; display:inline-flex; align-items:center; justify-content:center; gap:8px; cursor:pointer; transition:all .16s ease; white-space:nowrap; }
    .pc-btn:hover { background:var(--inv-surface,#f8fafc); border-color:var(--inv-border-strong,#bfcbda); }
    .pc-btn-primary { background:var(--inv-primary,#334155); border-color:var(--inv-primary,#334155); color:#fff; box-shadow:0 8px 20px rgba(15,23,42,.12); }
    .pc-btn-primary:hover { background:var(--inv-primary-strong,#1f2937); border-color:var(--inv-primary-strong,#1f2937); }
    .pc-btn:disabled { opacity:.55; cursor:not-allowed; box-shadow:none; }
    .pc-btn-icon { width:36px; padding:0; }

    .pc-kpis { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; min-width:0; }
    .pc-kpi { border:1px solid var(--inv-border,#d8e0ea); background:var(--inv-card,#fff); border-radius:8px; padding:14px 16px; display:flex; align-items:center; justify-content:space-between; gap:12px; min-width:0; box-shadow:0 8px 22px rgba(15,23,42,.04); }
    .pc-kpi small { display:block; text-transform:uppercase; font-size:11px; line-height:1.2; letter-spacing:.02em; font-weight:750; color:var(--inv-muted,#64748b); margin-bottom:8px; }
    .pc-kpi strong { display:block; font-size:24px; line-height:1; font-weight:750; letter-spacing:-.04em; color:var(--inv-text,#0f172a); }
    .pc-iconbox { width:42px; height:42px; border-radius:8px; display:grid; place-items:center; flex:0 0 auto; background:rgba(99,102,241,.12); color:#4f46e5; border:1px solid rgba(99,102,241,.26); }
    .pc-icon-amber { background:rgba(245,158,11,.12); color:#b45309; border-color:rgba(245,158,11,.28); }
    .pc-icon-green { background:rgba(16,185,129,.12); color:#047857; border-color:rgba(16,185,129,.28); }
    .pc-icon-red { background:rgba(239,68,68,.12); color:#b91c1c; border-color:rgba(239,68,68,.28); }

    .pc-grid { display:grid; grid-template-columns:minmax(320px,.78fr) minmax(0,1.22fr); gap:14px; align-items:stretch; min-width:0; }
    .pc-grid > * { min-width:0; }
    .pc-card { border:1px solid var(--inv-border,#d8e0ea); background:var(--inv-card,#fff); border-radius:8px; overflow:hidden; box-shadow:0 8px 24px rgba(15,23,42,.04); min-width:0; }
    .pc-card-head { padding:14px 16px; border-bottom:1px solid var(--inv-border,#d8e0ea); display:flex; align-items:flex-start; justify-content:space-between; gap:12px; min-width:0; }
    .pc-card-title { margin:0; font-size:15px; font-weight:750; letter-spacing:-.02em; color:var(--inv-text,#0f172a); }
    .pc-card-subtitle { margin:4px 0 0; font-size:12px; color:var(--inv-muted,#64748b); font-weight:500; line-height:1.4; }
    .pc-card-body { padding:14px 16px; }

    .pc-recent-card { height:100%; min-height:100%; display:flex; flex-direction:column; }
    .pc-recent-card .pc-table-wrap { flex:1; overflow-x:hidden; }
    .pc-recent-table { min-width:0 !important; table-layout:fixed; }
    .pc-recent-table th, .pc-recent-table td { padding:10px 10px; }
    .pc-recent-empty { min-height:268px; display:flex; flex-direction:column; align-items:center; justify-content:center; gap:6px; margin:10px; border:1px dashed var(--inv-border,#d8e0ea); border-radius:8px; background:var(--inv-surface,#f8fafc); color:var(--inv-muted,#64748b); text-align:center; }
    .pc-recent-empty strong { font-size:13px; font-weight:700; color:var(--inv-text,#0f172a); }
    .pc-recent-empty span { font-size:12px; font-weight:500; }

    .pc-form-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; }
    .pc-field { display:flex; flex-direction:column; gap:6px; min-width:0; }
    .pc-label { font-size:11px; text-transform:uppercase; letter-spacing:.03em; font-weight:750; color:var(--inv-muted,#64748b); }
    .pc-input, .pc-select, .pc-textarea { width:100%; max-width:100%; border:1px solid var(--inv-border,#d8e0ea); background:var(--inv-card,#fff); color:var(--inv-text,#0f172a); border-radius:7px; min-height:38px; padding:8px 10px; font-size:13px; font-weight:550; outline:none; }
    .pc-textarea { min-height:78px; resize:vertical; }
    .pc-input:focus, .pc-select:focus, .pc-textarea:focus { border-color:var(--inv-primary,#334155); box-shadow:0 0 0 3px var(--inv-primary-soft,rgba(51,65,85,.12)); }
    .pc-span-2 { grid-column:1 / -1; }
    .pc-review { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:10px; margin-top:12px; }
    .pc-review-box { border:1px solid var(--inv-border,#d8e0ea); border-radius:8px; padding:11px 12px; background:var(--inv-surface,#f8fafc); min-width:0; }
    .pc-review-box small { display:block; font-size:11px; font-weight:750; color:var(--inv-muted,#64748b); text-transform:uppercase; margin-bottom:6px; }
    .pc-review-box strong { display:block; font-size:18px; font-weight:750; color:var(--inv-text,#0f172a); }
    .pc-positive { color:#047857 !important; }
    .pc-negative { color:#b91c1c !important; }
    .pc-neutral { color:var(--inv-muted,#64748b) !important; }
    .pc-pill { display:inline-flex; align-items:center; gap:6px; border:1px solid var(--inv-border,#d8e0ea); border-radius:7px; padding:4px 8px; background:var(--inv-card,#fff); font-size:12px; font-weight:650; color:var(--inv-muted,#64748b); white-space:nowrap; }
    .pc-pill-green { border-color:rgba(16,185,129,.32); background:rgba(16,185,129,.10); color:#047857; }
    .pc-pill-red { border-color:rgba(239,68,68,.32); background:rgba(239,68,68,.10); color:#b91c1c; }
    .pc-pill-amber { border-color:rgba(245,158,11,.32); background:rgba(245,158,11,.10); color:#b45309; }
    .pc-pill-blue { border-color:rgba(59,130,246,.32); background:rgba(59,130,246,.10); color:#1d4ed8; }

    .pc-filter-row { display:grid; grid-template-columns:minmax(150px,.8fr) minmax(150px,.8fr) minmax(220px,1.4fr); gap:10px; padding:12px 16px; border-bottom:1px solid var(--inv-border,#d8e0ea); background:var(--inv-surface,#f8fafc); min-width:0; }
    .pc-table-wrap { width:100%; max-width:100%; overflow-x:auto; }
    .pc-table { width:100%; min-width:920px; border-collapse:collapse; table-layout:fixed; }
    .pc-table th, .pc-table td { border-top:1px solid var(--inv-border,#d8e0ea); padding:10px 12px; text-align:left; vertical-align:middle; }
    .pc-table th { background:var(--inv-surface,#f8fafc); color:var(--inv-muted,#64748b); font-size:11px; font-weight:750; text-transform:uppercase; letter-spacing:.03em; }
    .pc-item-main { font-size:13px; font-weight:700; color:var(--inv-text,#0f172a); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .pc-item-sub { margin-top:3px; font-size:11px; color:var(--inv-muted,#64748b); font-family:ui-monospace,SFMono-Regular,Menlo,monospace; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .pc-num { text-align:right; font-variant-numeric:tabular-nums; }
    .pc-row-input { height:34px; max-width:120px; text-align:right; }
    .pc-empty { padding:24px; text-align:center; color:var(--inv-muted,#64748b); font-size:13px; font-weight:550; }
    .pc-toast { position:fixed; right:20px; bottom:20px; min-width:260px; max-width:420px; z-index:9999; border-radius:8px; padding:12px 14px; border:1px solid var(--inv-border,#d8e0ea); background:var(--inv-card,#fff); box-shadow:0 16px 40px rgba(15,23,42,.18); color:var(--inv-text,#0f172a); font-size:13px; font-weight:650; opacity:0; transform:translateY(8px); pointer-events:none; transition:all .18s ease; }
    .pc-toast.show { opacity:1; transform:translateY(0); }
    .pc-toast.ok { border-color:rgba(16,185,129,.35); }
    .pc-toast.bad { border-color:rgba(239,68,68,.35); }
    .pc-toast.warn { border-color:rgba(245,158,11,.35); }
    @media (max-width:1100px){ .pc-grid{grid-template-columns:1fr;} .pc-kpis{grid-template-columns:repeat(2,minmax(0,1fr));} .pc-recent-card .pc-table-wrap{overflow-x:auto;} .pc-recent-table{min-width:760px !important;} }
    @media (max-width:720px){ .pc-head{flex-direction:column;} .pc-actions{width:100%;justify-content:flex-start;} .pc-kpis,.pc-form-grid,.pc-review,.pc-filter-row{grid-template-columns:1fr;} .pc-span-2{grid-column:auto;} .pc-table{min-width:760px;} }
  </style>

  <header class="pc-head">
    <div class="pc-title-wrap">
      <span class="pc-kicker"><i data-lucide="clipboard-check" width="14" height="14"></i> Stock Control</span>
      <h1 class="pc-title">Physical Stock Count</h1>
      <p class="pc-subtitle">Audit system stock, capture counted quantity, and post only the variance as a stock ledger correction.</p>
    </div>
    <div class="pc-actions">
      <button class="pc-btn" type="button" data-refresh><i data-lucide="refresh-cw" width="14" height="14"></i> Refresh</button>
      <button class="pc-btn" type="button" data-export><i data-lucide="download" width="14" height="14"></i> Export</button>
      <button class="pc-btn pc-btn-primary" type="button" data-post-form><i data-lucide="file-warning" width="14" height="14"></i> Post Count</button>
    </div>
  </header>

  <section class="pc-kpis">
    <article class="pc-kpi"><div><small>Stock Rows</small><strong data-kpi-stock-rows>0</strong></div><span class="pc-iconbox"><i data-lucide="boxes" width="20" height="20"></i></span></article>
    <article class="pc-kpi"><div><small>Count Sessions</small><strong data-kpi-sessions>0</strong></div><span class="pc-iconbox pc-icon-green"><i data-lucide="clipboard-check" width="20" height="20"></i></span></article>
    <article class="pc-kpi"><div><small>Variance Posted</small><strong data-kpi-variance>0</strong></div><span class="pc-iconbox pc-icon-amber"><i data-lucide="alert-triangle" width="20" height="20"></i></span></article>
    <article class="pc-kpi"><div><small>Net Qty Impact</small><strong data-kpi-net>0</strong></div><span class="pc-iconbox pc-icon-red"><i data-lucide="activity" width="20" height="20"></i></span></article>
  </section>

  <section class="pc-grid">
    <article class="pc-card">
      <div class="pc-card-head">
        <div><h2 class="pc-card-title">Count entry</h2><p class="pc-card-subtitle">Select a stock row and enter the physical quantity found.</p></div>
        <span class="pc-pill pc-pill-amber" data-form-status>Draft</span>
      </div>
      <div class="pc-card-body">
        <div class="pc-form-grid">
          <label class="pc-field"><span class="pc-label">Count Date</span><input class="pc-input" type="date" data-voucher-date></label>
          <label class="pc-field"><span class="pc-label">Warehouse</span><select class="pc-select" data-warehouse><option value="">Select warehouse</option></select></label>
          <label class="pc-field pc-span-2"><span class="pc-label">Item</span><select class="pc-select" data-item><option value="">Select item</option></select></label>
          <label class="pc-field"><span class="pc-label">Location / Bin</span><select class="pc-select" data-location><option value="">auto</option></select></label>
          <label class="pc-field"><span class="pc-label">Counted Qty</span><input class="pc-input" type="number" min="0" step="0.0001" data-counted-qty placeholder="0.0000"></label>
          <label class="pc-field"><span class="pc-label">Unit Cost</span><input class="pc-input" type="number" min="0" step="0.0001" data-unit-cost placeholder="Auto"></label>
          <label class="pc-field"><span class="pc-label">Reference</span><input class="pc-input" data-reference placeholder="CNT manual / session no"></label>
          <label class="pc-field pc-span-2"><span class="pc-label">Remarks</span><textarea class="pc-textarea" data-remarks placeholder="Count reason, team, shelf or audit notes"></textarea></label>
        </div>
        <div class="pc-review">
          <div class="pc-review-box"><small>System Qty</small><strong data-system-qty>0</strong></div>
          <div class="pc-review-box"><small>Variance</small><strong data-variance-qty>0</strong></div>
          <div class="pc-review-box"><small>Value Impact</small><strong data-value-impact>₹0</strong></div>
        </div>
      </div>
      <div class="pc-card-head" style="border-top:1px solid var(--inv-border,#d8e0ea);border-bottom:0;">
        <button class="pc-btn" type="button" data-clear-form>Clear</button>
        <button class="pc-btn pc-btn-primary" type="button" data-post-form-bottom><i data-lucide="check-circle" width="14" height="14"></i> Post Count Adjustment</button>
      </div>
    </article>

    <article class="pc-card pc-recent-card">
      <div class="pc-card-head">
        <div><h2 class="pc-card-title">Recent count vouchers</h2><p class="pc-card-subtitle">Posted variances from physical stock counts.</p></div>
        <span class="pc-pill pc-pill-blue" data-recent-count>0 records</span>
      </div>
      <div class="pc-table-wrap">
        <table class="pc-table pc-recent-table">
          <colgroup><col style="width:17%"><col style="width:24%"><col style="width:19%"><col style="width:12%"><col style="width:12%"><col style="width:16%"></colgroup>
          <thead><tr><th>Voucher</th><th>Item</th><th>Warehouse</th><th class="pc-num">System</th><th class="pc-num">Counted</th><th class="pc-num">Variance</th></tr></thead>
          <tbody data-recent-body>
            <tr><td colspan="6"><div class="pc-recent-empty"><strong>No count vouchers yet</strong><span>Posted physical count variances will appear here.</span></div></td></tr>
          </tbody>
        </table>
      </div>
    </article>
  </section>

  <article class="pc-card">
    <div class="pc-card-head">
      <div><h2 class="pc-card-title">Count sheet</h2><p class="pc-card-subtitle">Use this live system stock list to enter counted quantity row by row.</p></div>
      <span class="pc-pill" data-balance-count>0 rows</span>
    </div>
    <div class="pc-filter-row">
      <select class="pc-select" data-filter-warehouse><option value="0">All warehouses</option></select>
      <select class="pc-select" data-filter-location><option value="0">All locations</option></select>
      <input class="pc-input" data-search placeholder="Search item, SKU, warehouse, bin...">
    </div>
    <div class="pc-table-wrap">
      <table class="pc-table">
        <colgroup><col style="width:24%"><col style="width:18%"><col style="width:12%"><col style="width:12%"><col style="width:12%"><col style="width:10%"><col style="width:12%"></colgroup>
        <thead><tr><th>Item</th><th>Location</th><th class="pc-num">System</th><th class="pc-num">Counted</th><th class="pc-num">Variance</th><th>Status</th><th class="pc-num">Action</th></tr></thead>
        <tbody data-balance-body><tr><td colspan="7" class="pc-empty">Loading stock rows...</td></tr></tbody>
      </table>
    </div>
  </article>

  <div class="pc-toast" data-toast></div>

  <script>
    (function() {
      var root = document.getElementById('physicalStockCountPage');
      if (!root || root.dataset.ready === '1') return;
      root.dataset.ready = '1';

      var listUrl = <?= json_encode($listUrl); ?>;
      var saveUrl = <?= json_encode($saveUrl); ?>;
      var state = { dropdowns:{items:[],warehouses:[],locations:[]}, balances:[], rows:[], filters:{warehouse_id:'0',location_id:'0',search:''}, postingKeys:{} };

      function qs(sel){ return root.querySelector(sel); }
      function qsa(sel){ return Array.prototype.slice.call(root.querySelectorAll(sel)); }
      function esc(v){ return String(v == null ? '' : v).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c];}); }
      function qty(v){ return Number(v || 0).toLocaleString(undefined,{maximumFractionDigits:4}); }
      function money(v){ return '₹' + Number(v || 0).toLocaleString(undefined,{maximumFractionDigits:2}); }
      function today(){ return new Date().toISOString().slice(0,10); }
      function itemLabel(i){ return (i.item_code || i.sku || ('#'+i.id)) + ' - ' + (i.item_name || 'Item'); }
      function whLabel(w){ return (w.warehouse_code ? w.warehouse_code + ' · ' : '') + (w.warehouse_name || 'Warehouse'); }
      function locLabel(l){ return (l.location_code ? l.location_code + ' · ' : '') + (l.location_name || l.bin_name || l.zone_name || 'Location'); }
      function rowItemLabel(r){ return (r.item_code || r.sku || ('#'+r.item_id)) + ' - ' + (r.item_name || 'Item'); }
      function rowLocationLabel(r){ return (r.warehouse_name || 'Warehouse') + ' / ' + (r.location_name || r.location_code || 'Default'); }
      function withContext(url, extra){ var p = new URLSearchParams(window.location.search || ''); p.set('page','physical-stock-count'); if(extra){Object.keys(extra).forEach(function(k){ if(extra[k] !== undefined && extra[k] !== null && extra[k] !== '') p.set(k, extra[k]); });} return url + '?' + p.toString(); }
      function requestJson(url, options){ return fetch(url, Object.assign({headers:{'X-Requested-With':'XMLHttpRequest'}}, options || {})).then(function(res){ return res.json().catch(function(){return {};}).then(function(json){ if(!res.ok || json.success === false) throw new Error(json.message || 'Request failed'); return json; }); }); }
      function toast(msg,tone){ var el=qs('[data-toast]'); if(!el) return; el.className='pc-toast show '+(tone||'ok'); el.textContent=msg; clearTimeout(toast.t); toast.t=setTimeout(function(){el.className='pc-toast';},4200); }
      function resetSelect(select, label){ if(!select) return; while(select.firstChild) select.removeChild(select.firstChild); var o=document.createElement('option'); o.value=''; o.textContent=label || 'Select'; select.appendChild(o); }
      function addOption(select, value, label, selected){ if(!select) return; var o=document.createElement('option'); o.value=String(value); o.textContent=label; if(String(selected)===String(value)) o.selected=true; select.appendChild(o); }
      function findItem(id){ return state.dropdowns.items.find(function(x){ return String(x.id)===String(id); }) || null; }
      function findBalance(itemId, warehouseId, locationId){ var rows=state.balances.filter(function(r){ return String(r.item_id)===String(itemId) && String(r.warehouse_id)===String(warehouseId); }); if(locationId){ rows=rows.filter(function(r){ return String(r.location_id || '')===String(locationId); }); } rows.sort(function(a,b){ return Number(b.quantity_on_hand || 0) - Number(a.quantity_on_hand || 0); }); return rows[0] || null; }

      function fillDropdowns(){
        var itemSel=qs('[data-item]'), whSel=qs('[data-warehouse]'), fWh=qs('[data-filter-warehouse]');
        var oldItem=itemSel?itemSel.value:'', oldWh=whSel?whSel.value:'', oldFWh=fWh?fWh.value:'0';
        resetSelect(itemSel,'Select item'); state.dropdowns.items.forEach(function(i){ addOption(itemSel,i.id,itemLabel(i),oldItem); });
        resetSelect(whSel,'Select warehouse'); state.dropdowns.warehouses.forEach(function(w){ addOption(whSel,w.id,whLabel(w),oldWh); });
        if(fWh){ while(fWh.firstChild) fWh.removeChild(fWh.firstChild); addOption(fWh,'0','All warehouses',oldFWh); state.dropdowns.warehouses.forEach(function(w){ addOption(fWh,w.id,whLabel(w),oldFWh); }); }
        fillLocations();
      }

      function fillLocations(){
        var whSel=qs('[data-warehouse]'), locSel=qs('[data-location]'), fWh=qs('[data-filter-warehouse]'), fLoc=qs('[data-filter-location]');
        var whId=whSel?String(whSel.value||''):'', oldLoc=locSel?locSel.value:'';
        var locs=state.dropdowns.locations.filter(function(l){ return !whId || String(l.warehouse_id)===whId; });
        resetSelect(locSel,'auto'); locs.forEach(function(l){ addOption(locSel,l.id,locLabel(l),oldLoc); });
        var filterWhId=fWh?String(fWh.value||'0'):'0', oldFLoc=fLoc?fLoc.value:'0';
        var filterLocs=state.dropdowns.locations.filter(function(l){ return filterWhId==='0' || String(l.warehouse_id)===filterWhId; });
        if(fLoc){ while(fLoc.firstChild) fLoc.removeChild(fLoc.firstChild); addOption(fLoc,'0','All locations',oldFLoc); filterLocs.forEach(function(l){ addOption(fLoc,l.id,locLabel(l),oldFLoc); }); }
      }

      function updateKpis(summary){ summary=summary||{}; qs('[data-kpi-stock-rows]').textContent=qty(summary.stock_rows || state.balances.length); qs('[data-kpi-sessions]').textContent=qty(summary.session_count || state.rows.length); qs('[data-kpi-variance]').textContent=qty(summary.variance_count || 0); qs('[data-kpi-net]').textContent=qty(summary.net_qty || 0); }

      function recalcForm(){
        var itemSel=qs('[data-item]'), whSel=qs('[data-warehouse]'), locSel=qs('[data-location]'), cnt=qs('[data-counted-qty]'), cost=qs('[data-unit-cost]');
        var itemId=itemSel?itemSel.value:'', whId=whSel?whSel.value:'', locId=locSel?locSel.value:'';
        var counted=cnt?Number(cnt.value||0):0, item=findItem(itemId), bal=findBalance(itemId,whId,locId);
        var system=Number(bal?bal.quantity_on_hand:0), unitCost=cost&&cost.value!==''?Number(cost.value||0):Number(bal?bal.average_cost:(item?item.standard_cost:0));
        var variance=counted-system, impact=variance*unitCost;
        var systemQtyEl = qs('[data-system-qty]'); if(systemQtyEl) systemQtyEl.textContent=qty(system);
        var vEl=qs('[data-variance-qty]'); if(vEl){ vEl.textContent=(variance>0?'+':'')+qty(variance); vEl.className=variance>0?'pc-positive':(variance<0?'pc-negative':'pc-neutral'); }
        var iEl=qs('[data-value-impact]'); if(iEl){ iEl.textContent=(impact>0?'+':'')+money(impact); iEl.className=impact>0?'pc-positive':(impact<0?'pc-negative':'pc-neutral'); }
        var status=qs('[data-form-status]');
        if(status){
          if(!itemId){status.textContent='Select item';status.className='pc-pill pc-pill-amber';}
          else if(!whId){status.textContent='Select warehouse';status.className='pc-pill pc-pill-amber';}
          else if(!bal){status.textContent='No balance';status.className='pc-pill pc-pill-red';}
          else if(Math.abs(variance)<0.0001){status.textContent='No variance';status.className='pc-pill pc-pill-blue';}
          else {status.textContent=variance>0?'Positive variance':'Negative variance';status.className='pc-pill '+(variance>0?'pc-pill-green':'pc-pill-red');}
        }
        return {item:item,balance:bal,itemId:itemId,warehouseId:whId,locationId:locId,counted:counted,system:system,variance:variance,unitCost:unitCost};
      }

      function renderBalances(){
        var body=qs('[data-balance-body]'); if(!body) return;
        var rows=state.balances.slice();
        var fWh=String(state.filters.warehouse_id||'0'), fLoc=String(state.filters.location_id||'0'), search=String(state.filters.search||'').toLowerCase();
        if(fWh !== '0') rows=rows.filter(function(r){return String(r.warehouse_id)===fWh;});
        if(fLoc !== '0') rows=rows.filter(function(r){return String(r.location_id||'')===fLoc;});
        if(search) rows=rows.filter(function(r){return (rowItemLabel(r)+' '+rowLocationLabel(r)+' '+(r.sku||'')).toLowerCase().indexOf(search)>-1;});
        qs('[data-balance-count]').textContent=rows.length+' rows';
        if(!rows.length){ body.innerHTML='<tr><td colspan="7" class="pc-empty">No stock rows found for current filters.</td></tr>'; return; }
        body.innerHTML=rows.map(function(r){
          var rid=[r.item_id,r.warehouse_id,r.location_id||''].join('-');
          return '<tr data-balance-row="'+esc(rid)+'" data-item-id="'+esc(r.item_id)+'" data-warehouse-id="'+esc(r.warehouse_id)+'" data-location-id="'+esc(r.location_id||'')+'" data-system="'+esc(r.quantity_on_hand||0)+'" data-cost="'+esc(r.average_cost||0)+'">'
            + '<td><div class="pc-item-main">'+esc(r.item_name||'Item')+'</div><div class="pc-item-sub">'+esc(r.item_code||r.sku||('#'+r.item_id))+'</div></td>'
            + '<td><div class="pc-item-main">'+esc(r.warehouse_name||'Warehouse')+'</div><div class="pc-item-sub">'+esc(r.location_name||r.location_code||'Default')+'</div></td>'
            + '<td class="pc-num">'+qty(r.quantity_on_hand)+'</td>'
            + '<td class="pc-num"><input class="pc-input pc-row-input" type="number" min="0" step="0.0001" data-row-counted value="'+esc(r.quantity_on_hand||0)+'"></td>'
            + '<td class="pc-num" data-row-variance>0</td><td><span class="pc-pill pc-pill-blue" data-row-status>No variance</span></td>'
            + '<td class="pc-num"><button class="pc-btn" type="button" data-row-post>Post</button></td></tr>';
        }).join('');
      }

      function renderRecent(){
        var body=qs('[data-recent-body]'); if(!body) return;
        qs('[data-recent-count]').textContent=state.rows.length+' records';
        if(!state.rows.length){
          body.innerHTML='<tr><td colspan="6"><div class="pc-recent-empty"><strong>No count vouchers yet</strong><span>Posted physical count variances will appear here.</span></div></td></tr>';
          return;
        }
        body.innerHTML=state.rows.slice(0,10).map(function(r){ var cls=Number(r.variance_quantity||0)>0?'pc-positive':(Number(r.variance_quantity||0)<0?'pc-negative':'pc-neutral'); return '<tr><td><div class="pc-item-main">'+esc(r.voucher_no)+'</div><div class="pc-item-sub">'+esc(r.voucher_date)+'</div></td><td><div class="pc-item-main">'+esc(r.item_name)+'</div><div class="pc-item-sub">'+esc(r.item_code||r.sku)+'</div></td><td><div class="pc-item-main">'+esc(r.warehouse_name)+'</div><div class="pc-item-sub">'+esc(r.location_name||r.location_code||'Default')+'</div></td><td class="pc-num">'+qty(r.system_quantity)+'</td><td class="pc-num">'+qty(r.counted_quantity)+'</td><td class="pc-num '+cls+'">'+(Number(r.variance_quantity)>0?'+':'')+qty(r.variance_quantity)+'</td></tr>'; }).join('');
      }

      function refreshRow(row){ var system=Number(row.getAttribute('data-system')||0), counted=Number(row.querySelector('[data-row-counted]').value||0), variance=counted-system; var v=row.querySelector('[data-row-variance]'), st=row.querySelector('[data-row-status]'); v.textContent=(variance>0?'+':'')+qty(variance); v.className='pc-num '+(variance>0?'pc-positive':(variance<0?'pc-negative':'pc-neutral')); st.textContent=Math.abs(variance)<.0001?'No variance':(variance>0?'Positive':'Negative'); st.className='pc-pill '+(Math.abs(variance)<.0001?'pc-pill-blue':(variance>0?'pc-pill-green':'pc-pill-red')); }

      function loadData(){
        return requestJson(withContext(listUrl, state.filters)).then(function(json){ var data=json.data||{}; var dropdowns=data.dropdowns||{}; state.dropdowns.items=Array.isArray(dropdowns.items)?dropdowns.items:[]; state.dropdowns.warehouses=Array.isArray(dropdowns.warehouses)?dropdowns.warehouses:[]; state.dropdowns.locations=Array.isArray(dropdowns.locations)?dropdowns.locations:[]; state.balances=Array.isArray(data.balances)?data.balances:[]; state.rows=Array.isArray(data.rows)?data.rows:[]; fillDropdowns(); updateKpis(data.summary||{}); renderBalances(); renderRecent(); recalcForm(); if(window.lucide&&window.lucide.createIcons) window.lucide.createIcons(); return data; }).catch(function(err){ console.error('Physical count load failed:',err); toast(err.message||'Unable to load physical count data.','bad'); });
      }

      function postKey(payload){ var key=[payload.item_id,payload.warehouse_id,payload.location_id||0,payload.batch_id||0,payload.serial_id||0].join(':'); if(!state.postingKeys[key]) state.postingKeys[key]=(window.crypto&&typeof window.crypto.randomUUID==='function'?'physical-count:'+window.crypto.randomUUID():'physical-count:'+Date.now()+':'+Math.random().toString(36).slice(2,12)); return {dimension:key,value:state.postingKeys[key]}; }
      function postPayload(payload){
        var key=postKey(payload);
        return requestJson(withContext(saveUrl), {method:'POST', headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest','X-Idempotency-Key':key.value}, body:JSON.stringify(payload)}).then(function(json){ delete state.postingKeys[key.dimension]; toast(json.message||'Physical count posted.','ok'); return loadData(); }).catch(function(err){ toast(err.message||'Unable to post physical count.','bad'); });
      }

      function postForm(){ var r=recalcForm(); if(!r.itemId){toast('Please select an item.','bad');return;} if(!r.warehouseId){toast('Please select a warehouse.','bad');return;} if(!r.balance){toast('No system balance found for this selection.','bad');return;} if(Math.abs(r.variance)<.0001){toast('No variance found to post.','warn');return;} postPayload({item_id:r.itemId, warehouse_id:r.warehouseId, location_id:r.locationId, counted_quantity:r.counted, unit_cost:r.unitCost, voucher_date:(qs('[data-voucher-date]') ? qs('[data-voucher-date]').value : today())||today(), reference_type:'physical_count', reference_id:null, remarks:(qs('[data-remarks]') ? qs('[data-remarks]').value : '')||'Physical count variance posted.'}); }
      function clearForm(){ qsa('[data-item],[data-warehouse],[data-location]').forEach(function(x){x.value='';}); qsa('[data-counted-qty],[data-unit-cost],[data-reference],[data-remarks]').forEach(function(x){x.value='';}); fillLocations(); recalcForm(); }
      function exportCsv(){ var lines=[['Item','Warehouse','Location','System Qty','Available Qty','Average Cost']]; state.balances.forEach(function(r){ lines.push([r.item_name,r.warehouse_name,r.location_name||'',r.quantity_on_hand,r.available_quantity,r.average_cost]); }); var csv=lines.map(function(row){return row.map(function(c){return '"'+String(c==null?'':c).replace(/"/g,'""')+'"';}).join(',');}).join('\n'); var a=document.createElement('a'); a.href=URL.createObjectURL(new Blob([csv],{type:'text/csv'})); a.download='physical-stock-count.csv'; a.click(); URL.revokeObjectURL(a.href); }

      root.addEventListener('change', function(e){ var t=e.target; if(t.matches('[data-item],[data-warehouse],[data-location]')){ if(t.matches('[data-warehouse]')) fillLocations(); recalcForm(); return; } if(t.matches('[data-filter-warehouse]')){ state.filters.warehouse_id=t.value||'0'; fillLocations(); renderBalances(); return; } if(t.matches('[data-filter-location]')){ state.filters.location_id=t.value||'0'; renderBalances(); return; } });
      root.addEventListener('input', function(e){ var t=e.target; if(t.matches('[data-counted-qty],[data-unit-cost]')){ recalcForm(); return; } if(t.matches('[data-search]')){ state.filters.search=t.value||''; clearTimeout(root._pcSearchTimer); root._pcSearchTimer=setTimeout(renderBalances,180); return; } if(t.matches('[data-row-counted]')){ var row=t.closest('[data-balance-row]'); if(row) refreshRow(row); } });
      root.addEventListener('click', function(e){ var btn=e.target.closest('button'); if(!btn) return; if(btn.matches('[data-refresh]')){loadData();return;} if(btn.matches('[data-export]')){exportCsv();return;} if(btn.matches('[data-clear-form]')){clearForm();return;} if(btn.matches('[data-post-form],[data-post-form-bottom]')){postForm();return;} if(btn.matches('[data-row-post]')){ var row=btn.closest('[data-balance-row]'); if(!row) return; var counted=Number(row.querySelector('[data-row-counted]').value||0), system=Number(row.getAttribute('data-system')||0); if(Math.abs(counted-system)<.0001){toast('No variance found on this row.','warn');return;} postPayload({item_id:row.getAttribute('data-item-id'), warehouse_id:row.getAttribute('data-warehouse-id'), location_id:row.getAttribute('data-location-id'), counted_quantity:counted, unit_cost:Number(row.getAttribute('data-cost')||0), voucher_date:(qs('[data-voucher-date]') ? qs('[data-voucher-date]').value : today())||today(), reference_type:'physical_count', remarks:'Physical count variance posted from count sheet.'}); return; } });

      var dateInput=qs('[data-voucher-date]'); if(dateInput) dateInput.value=today();
      loadData();
    })();
  </script>
</section>
