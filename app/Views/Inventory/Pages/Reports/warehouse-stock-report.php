<?php
$reportUrl = site_url('api/v1/inventory/reports/warehouse-stock-report');
?>
<section class="inv-lv-page inv-warehouse-stock-report" id="inventoryWarehouseStockReport" data-page="warehouse-stock-report">
  <style>
    .inv-warehouse-stock-report,
    .inv-warehouse-stock-report *{box-sizing:border-box;}
    .inv-warehouse-stock-report{width:100%;max-width:100%;overflow-x:hidden;display:flex;flex-direction:column;gap:14px;color:var(--inv-text);}
    .wsr-head{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;flex-wrap:wrap;min-width:0;}
    .wsr-title-wrap{min-width:0;flex:1 1 540px;}
    .wsr-eyebrow{display:inline-flex;align-items:center;gap:7px;width:max-content;max-width:100%;min-height:26px;padding:4px 9px;border:1px solid var(--inv-border);border-radius:7px;background:var(--inv-surface);color:var(--inv-muted);font-size:11px;font-weight:750;text-transform:uppercase;letter-spacing:.035em;margin-bottom:8px;}
    .wsr-eyebrow svg{width:14px;height:14px;}
    .wsr-title{margin:0;color:var(--inv-text);font-size:24px;line-height:1.12;font-weight:650;letter-spacing:-.035em;}
    .wsr-subtitle{margin:7px 0 0;max-width:850px;color:var(--inv-muted);font-size:13px;font-weight:500;line-height:1.55;}
    .wsr-actions{display:flex;align-items:center;justify-content:flex-end;gap:8px;flex-wrap:wrap;}
    .wsr-btn{height:36px;min-width:0;border:1px solid var(--inv-control-border);border-radius:7px;background:var(--inv-surface);color:var(--inv-text-soft);font-size:12px;font-weight:700;padding:0 11px;display:inline-flex;align-items:center;justify-content:center;gap:7px;cursor:pointer;text-decoration:none;white-space:nowrap;}
    .wsr-btn:hover{background:var(--inv-surface-soft);border-color:var(--inv-border-strong);}
    .wsr-btn-primary{background:var(--inv-primary);border-color:var(--inv-primary);color:var(--inv-surface);}
    .wsr-btn svg{width:14px;height:14px;}
    .wsr-kpis{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px;align-items:stretch;}
    .wsr-kpi{min-width:0;min-height:108px;height:100%;border:1px solid var(--inv-border);background:var(--inv-surface);border-radius:8px;box-shadow:var(--inv-shadow-sm);padding:14px;display:flex;align-items:flex-start;justify-content:space-between;gap:12px;overflow:hidden;}
    .wsr-kpi-copy{min-width:0;display:flex;flex-direction:column;height:100%;}
    .wsr-kpi span{display:block;color:var(--inv-muted);font-size:11px;font-weight:750;text-transform:uppercase;letter-spacing:.035em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .wsr-kpi strong{display:block;margin-top:10px;color:var(--inv-text);font-size:24px;line-height:1;font-weight:750;letter-spacing:-.035em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .wsr-kpi small{display:block;margin-top:auto;padding-top:10px;color:var(--inv-muted-2);font-size:11.5px;font-weight:550;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .wsr-icon{width:38px;height:38px;border-radius:8px;display:grid;place-items:center;flex:0 0 auto;background:var(--inv-slate-soft);color:var(--inv-slate);}
    .wsr-icon svg{width:18px;height:18px;}
    .wsr-icon.blue{background:var(--inv-blue-soft);color:var(--inv-blue)}.wsr-icon.emerald{background:var(--inv-emerald-soft);color:var(--inv-emerald)}.wsr-icon.amber{background:var(--inv-amber-soft);color:var(--inv-amber)}.wsr-icon.red{background:var(--inv-red-soft);color:var(--inv-red)}.wsr-icon.violet{background:var(--inv-violet-soft);color:var(--inv-violet)}
    .wsr-toolbar{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:9px;align-items:center;border:1px solid var(--inv-border);background:var(--inv-surface);border-radius:8px;box-shadow:var(--inv-shadow-sm);padding:12px;min-width:0;}
    .wsr-search{grid-column:span 2;height:38px;min-width:0;border:1px solid var(--inv-control-border);background:var(--inv-surface);border-radius:7px;display:flex;align-items:center;gap:8px;padding:0 10px;color:var(--inv-muted);}
    .wsr-search input{border:0;outline:0;background:transparent;color:var(--inv-text);width:100%;font-size:13px;font-weight:550;min-width:0;}
    .wsr-select{height:38px;min-width:0;width:100%;border:1px solid var(--inv-control-border);background:var(--inv-surface);color:var(--inv-text-soft);border-radius:7px;padding:0 9px;font-size:12px;font-weight:650;outline:0;}
    .wsr-select:focus,.wsr-search:focus-within{border-color:var(--inv-blue);box-shadow:0 0 0 3px var(--inv-blue-soft);}
    .wsr-card{width:100%;max-width:100%;min-width:0;border:1px solid var(--inv-border);background:var(--inv-surface);border-radius:8px;box-shadow:var(--inv-shadow-sm);overflow:hidden;}
    .wsr-card-head{min-height:62px;padding:13px 15px;border-bottom:1px solid var(--inv-border);display:flex;align-items:flex-start;justify-content:space-between;gap:12px;}
    .wsr-card-head strong{display:block;color:var(--inv-text);font-size:15px;font-weight:700;letter-spacing:-.015em;}
    .wsr-card-head span{display:block;margin-top:4px;color:var(--inv-muted);font-size:12px;font-weight:500;line-height:1.4;}
    .wsr-stock-card{height:620px;display:flex;flex-direction:column;min-height:0;}
    .wsr-stock-headrow{display:grid;grid-template-columns:minmax(0,1.55fr) minmax(0,1.35fr) minmax(0,.65fr) minmax(0,.65fr) minmax(0,.65fr) minmax(0,.8fr) minmax(0,.8fr) minmax(0,1fr) 78px;gap:10px;align-items:center;padding:10px 12px;border-bottom:1px solid var(--inv-border);background:var(--inv-surface-soft);color:var(--inv-muted);font-size:10.5px;font-weight:800;letter-spacing:.045em;text-transform:uppercase;}
    .wsr-stock-list{flex:1;min-height:0;overflow-y:auto;overflow-x:hidden;padding:10px;display:flex;flex-direction:column;gap:8px;}
    .wsr-stock-row{width:100%;min-width:0;border:1px solid var(--inv-border);background:var(--inv-surface);border-radius:8px;padding:11px 12px;display:grid;grid-template-columns:minmax(0,1.55fr) minmax(0,1.35fr) minmax(0,.65fr) minmax(0,.65fr) minmax(0,.65fr) minmax(0,.8fr) minmax(0,.8fr) minmax(0,1fr) 78px;gap:10px;align-items:center;transition:background .16s ease,border-color .16s ease;}
    .wsr-stock-row:hover{background:var(--inv-surface-soft);border-color:var(--inv-border-strong);}
    .wsr-cell{min-width:0;}
    .wsr-label{display:none;color:var(--inv-muted);font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.04em;margin-bottom:4px;}
    .wsr-item,.wsr-location{min-width:0;display:flex;flex-direction:column;gap:3px;}
    .wsr-item strong,.wsr-location strong{min-width:0;color:var(--inv-text);font-size:13px;font-weight:700;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
    .wsr-item span,.wsr-location span{min-width:0;color:var(--inv-muted);font-size:11.5px;font-weight:550;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
    .wsr-item span{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;}
    .wsr-number{color:var(--inv-text);font-size:13px;font-weight:750;text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .wsr-number.muted{color:var(--inv-muted);font-weight:650;}
    .wsr-badge{display:inline-flex;align-items:center;justify-content:center;gap:5px;max-width:100%;min-height:24px;padding:4px 8px;border-radius:7px;font-size:11.5px;font-weight:750;white-space:nowrap;}
    .wsr-badge.healthy{background:var(--inv-emerald-soft);color:var(--inv-emerald)}.wsr-badge.low{background:var(--inv-amber-soft);color:var(--inv-amber)}.wsr-badge.critical,.wsr-badge.out_of_stock{background:var(--inv-red-soft);color:var(--inv-red)}.wsr-badge.rule_missing{background:var(--inv-slate-soft);color:var(--inv-slate)}
    .wsr-empty{padding:32px;text-align:center;color:var(--inv-muted);font-weight:650;border:1px dashed var(--inv-border);border-radius:8px;background:var(--inv-surface-soft);}
    .wsr-footer{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;padding:12px 14px;border-top:1px solid var(--inv-border);background:var(--inv-surface);}
    .wsr-count{font-size:12px;font-weight:650;color:var(--inv-muted);}
    .wsr-insights-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;align-items:stretch;}
    .wsr-insight-card{height:360px;display:flex;flex-direction:column;min-height:0;}
    .wsr-list{flex:1;min-height:0;overflow-y:auto;overflow-x:hidden;padding:12px;display:flex;flex-direction:column;gap:10px;}
    .wsr-mini{width:100%;min-width:0;border:1px solid var(--inv-border);border-radius:8px;background:var(--inv-surface-soft);padding:11px;display:grid;gap:8px;}
    .wsr-mini-main{display:flex;align-items:center;justify-content:space-between;gap:10px;min-width:0;}
    .wsr-mini-main strong{min-width:0;color:var(--inv-text);font-size:13px;font-weight:700;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
    .wsr-mini-main span{color:var(--inv-muted);font-size:12px;font-weight:750;white-space:nowrap;}
    .wsr-mini-sub{display:flex;align-items:center;justify-content:space-between;gap:8px;color:var(--inv-muted);font-size:11.5px;font-weight:550;min-width:0;}
    .wsr-mini-sub span{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
    .wsr-progress{height:7px;border-radius:999px;background:var(--inv-border);overflow:hidden;}.wsr-progress i{display:block;height:100%;width:var(--pct,0%);border-radius:inherit;background:var(--inv-primary);}
    .wsr-toast{position:fixed;right:20px;bottom:20px;z-index:1700;min-width:260px;max-width:420px;opacity:0;transform:translateY(8px);pointer-events:none;transition:all .18s ease;background:var(--inv-surface);color:var(--inv-text);border:1px solid var(--inv-border);border-radius:8px;box-shadow:0 16px 42px rgba(15,23,42,.18);padding:12px 14px;font-size:13px;font-weight:650;}.wsr-toast.show{opacity:1;transform:translateY(0);}.wsr-toast.bad{border-color:rgba(239,68,68,.38);}
    .wsr-drawer-overlay{position:fixed;inset:0;background:rgba(16,24,40,.42);z-index:1600;opacity:0;pointer-events:none;transition:opacity .2s ease;}.wsr-drawer-overlay.open{opacity:1;pointer-events:auto;}
    .wsr-drawer{position:fixed;top:0;right:0;bottom:0;width:min(540px,100vw);background:var(--inv-surface);border-left:1px solid var(--inv-border);box-shadow:var(--inv-shadow-md);z-index:1601;display:flex;flex-direction:column;transform:translateX(102%);transition:transform .22s ease;overflow:hidden;}.wsr-drawer-overlay.open .wsr-drawer{transform:translateX(0);}
    .wsr-drawer-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:16px;border-bottom:1px solid var(--inv-border);}.wsr-drawer-head h3{margin:0;font-size:17px;font-weight:700;color:var(--inv-text);}.wsr-drawer-head p{margin:4px 0 0;font-size:12px;color:var(--inv-muted);font-weight:500;}
    .wsr-drawer-body{padding:16px;overflow-y:auto;overflow-x:hidden;display:grid;gap:12px;}.wsr-detail-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;}.wsr-detail{border:1px solid var(--inv-border);border-radius:8px;background:var(--inv-surface-soft);padding:11px;min-width:0;}.wsr-detail span{display:block;color:var(--inv-muted);font-size:11px;font-weight:750;text-transform:uppercase;letter-spacing:.03em}.wsr-detail strong{display:block;margin-top:5px;color:var(--inv-text);font-size:13px;font-weight:650;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
    @media(max-width:1280px){.wsr-kpis{grid-template-columns:repeat(3,minmax(0,1fr));}.wsr-toolbar{grid-template-columns:repeat(3,minmax(0,1fr));}.wsr-search{grid-column:span 3}.wsr-insights-grid{grid-template-columns:1fr;}.wsr-insight-card{height:320px;}}
    @media(max-width:1080px){.wsr-kpis{grid-template-columns:repeat(2,minmax(0,1fr));}.wsr-stock-card{height:680px;}.wsr-stock-headrow{display:none;}.wsr-stock-row{grid-template-columns:repeat(3,minmax(0,1fr));align-items:start;}.wsr-label{display:block}.wsr-number{text-align:left}.wsr-cell.item,.wsr-cell.location,.wsr-cell.last{grid-column:span 3}.wsr-cell.action{grid-column:span 3}.wsr-cell.action .wsr-btn{width:100%;}}
    @media(max-width:760px){.wsr-head{align-items:stretch}.wsr-actions{width:100%;justify-content:flex-start}.wsr-kpis,.wsr-toolbar{grid-template-columns:1fr}.wsr-search{grid-column:auto}.wsr-stock-card{height:640px}.wsr-stock-row{grid-template-columns:repeat(2,minmax(0,1fr));}.wsr-cell.item,.wsr-cell.location,.wsr-cell.last,.wsr-cell.action{grid-column:span 2}.wsr-detail-grid{grid-template-columns:1fr}.wsr-title{font-size:21px}.wsr-btn{flex:1 1 auto}}
  </style>

  <div class="wsr-head">
    <div class="wsr-title-wrap">
      <div class="wsr-eyebrow"><i data-lucide="warehouse"></i> Reports</div>
      <h2 class="wsr-title">Warehouse Stock Report</h2>
      <p class="wsr-subtitle">View stock by warehouse and location with available, reserved, value, reorder status, and last movement context.</p>
    </div>
    <div class="wsr-actions">
      <button class="wsr-btn" type="button" data-refresh><i data-lucide="refresh-cw"></i> Reload</button>
      <button class="wsr-btn" type="button" data-export><i data-lucide="download"></i> Export</button>
      <button class="wsr-btn wsr-btn-primary" type="button" data-print><i data-lucide="printer"></i> Print</button>
    </div>
  </div>

  <div class="wsr-kpis">
    <article class="wsr-kpi"><div class="wsr-kpi-copy"><span>Stock value</span><strong data-kpi-value>₹0.00</strong><small data-kpi-scope>Branch unavailable</small></div><div class="wsr-icon blue"><i data-lucide="indian-rupee"></i></div></article>
    <article class="wsr-kpi"><div class="wsr-kpi-copy"><span>Stocked items</span><strong data-kpi-items>0</strong><small data-kpi-rows>0 stock rows</small></div><div class="wsr-icon emerald"><i data-lucide="package-check"></i></div></article>
    <article class="wsr-kpi"><div class="wsr-kpi-copy"><span>Available qty</span><strong data-kpi-available>0</strong><small data-kpi-reserved>0 reserved</small></div><div class="wsr-icon violet"><i data-lucide="boxes"></i></div></article>
    <article class="wsr-kpi"><div class="wsr-kpi-copy"><span>Locations</span><strong data-kpi-locations>0</strong><small data-kpi-warehouses>0 warehouses</small></div><div class="wsr-icon amber"><i data-lucide="map-pin"></i></div></article>
    <article class="wsr-kpi"><div class="wsr-kpi-copy"><span>Alerts</span><strong data-kpi-alerts>0</strong><small data-kpi-alert-note>0 low · 0 critical</small></div><div class="wsr-icon red"><i data-lucide="triangle-alert"></i></div></article>
  </div>

  <div class="wsr-toolbar">
    <label class="wsr-search"><i data-lucide="search" width="16" height="16"></i><input type="search" placeholder="Search item, code, warehouse, location" data-search></label>
    <select class="wsr-select" data-branch></select>
    <select class="wsr-select" data-warehouse></select>
    <select class="wsr-select" data-location></select>
    <select class="wsr-select" data-category></select>
    <select class="wsr-select" data-status><option value="all">All stock status</option><option value="healthy">Healthy</option><option value="low">Low stock</option><option value="critical">Critical</option><option value="out_of_stock">Out of stock</option><option value="rule_missing">Rule missing</option></select>
  </div>

  <article class="wsr-card wsr-stock-card">
    <div class="wsr-card-head">
      <div><strong>Warehouse stock lines</strong><span>Full-width warehouse records with compact quantities, detail drawer, and clean vertical scrolling.</span></div>
      <span class="wsr-count" data-row-count>0 rows</span>
    </div>
    <div class="wsr-stock-headrow" aria-hidden="true">
      <span>Item</span><span>Warehouse / location</span><span>On hand</span><span>Available</span><span>Reserved</span><span>Value</span><span>Status</span><span>Last movement</span><span>Action</span>
    </div>
    <div class="wsr-stock-list" data-record-list>
      <div class="wsr-empty">Loading warehouse stock...</div>
    </div>
    <div class="wsr-footer"><span class="wsr-count" data-footer-count>0 warehouse stock rows</span><span class="wsr-count" data-generated>Generated now</span></div>
  </article>

  <div class="wsr-drawer-overlay" data-overlay>
    <aside class="wsr-drawer" role="dialog" aria-modal="true" aria-label="Warehouse stock details">
      <div class="wsr-drawer-head"><div><h3>Stock details</h3><p data-drawer-subtitle>Selected warehouse stock row</p></div><button class="wsr-btn" type="button" data-close><i data-lucide="x"></i></button></div>
      <div class="wsr-drawer-body" data-drawer-body></div>
    </aside>
  </div>
  <div class="wsr-toast" data-toast></div>

  <script>
  (function(){
    var root=document.getElementById('inventoryWarehouseStockReport'); if(!root || root.dataset.ready==='1') return; root.dataset.ready='1';
    var apiUrl=<?= json_encode($reportUrl) ?>;
    var state={meta:{},summary:{},dropdowns:{},rows:[],warehouseBreakdown:[],locationBreakdown:[],alerts:[],filters:{stock_branch_id:'0',warehouse_id:'0',location_id:'0',category_id:'0',status:'all',search:''}};
    function qs(s){return root.querySelector(s);} function qsa(s){return Array.prototype.slice.call(root.querySelectorAll(s));}
    function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c];});}
    function qty(v){var n=Number(v||0);return n.toLocaleString('en-IN',{maximumFractionDigits:2});}
    function money(v){var n=Number(v||0);return '₹'+n.toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});}
    function pct(v,total){var n=Number(v||0),t=Number(total||0);return t>0?Math.max(2,Math.min(100,(n/t)*100)):0;}
    function toast(msg,type){var el=qs('[data-toast]'); if(!el) return; el.textContent=msg; el.className='wsr-toast show '+(type==='bad'?'bad':''); clearTimeout(root._toast); root._toast=setTimeout(function(){el.className='wsr-toast';},2400);}
    function buildQuery(){var p=new URLSearchParams(window.location.search||''); Object.keys(state.filters).forEach(function(k){if(state.filters[k]!==''&&state.filters[k]!=null)p.set(k,state.filters[k]);}); return p.toString();}
    function requestJson(){return fetch(apiUrl+'?'+buildQuery(),{headers:{'X-Requested-With':'XMLHttpRequest'},credentials:'same-origin'}).then(function(r){return r.json().then(function(j){if(!r.ok||!j.success) throw new Error(j.message||('Request failed '+r.status)); return j;});});}
    function setOptions(sel,rows,first,valueKey,labelFn,selected){var el=qs(sel); if(!el) return; el.innerHTML='<option value="'+esc(first.value)+'">'+esc(first.label)+'</option>'; (rows||[]).forEach(function(r){var v=String(r[valueKey]); var o=document.createElement('option'); o.value=v; o.textContent=labelFn(r); if(String(selected)===v)o.selected=true; el.appendChild(o);});}
    function fillFilters(){var d=state.dropdowns||{}; setOptions('[data-branch]',d.branches||[],{value:'0',label:'Branch unavailable'},'id',function(r){return r.branch_name||('Branch #'+r.id);},state.filters.stock_branch_id); setOptions('[data-warehouse]',d.warehouses||[],{value:'0',label:'All warehouses'},'id',function(r){return (r.warehouse_code?r.warehouse_code+' · ':'')+(r.warehouse_name||'Warehouse');},state.filters.warehouse_id); setOptions('[data-location]',d.locations||[],{value:'0',label:'All locations'},'id',function(r){return (r.location_code?r.location_code+' · ':'')+(r.location_name||'Location');},state.filters.location_id); setOptions('[data-category]',d.categories||[],{value:'0',label:'All categories'},'id',function(r){return r.category_name||'Category';},state.filters.category_id); if(qs('[data-status]')) qs('[data-status]').value=state.filters.status||'all'; if(qs('[data-search]')) qs('[data-search]').value=state.filters.search||'';}
    function badge(status,label){var s=status||'healthy'; return '<span class="wsr-badge '+esc(s)+'">'+esc(label||s.replace(/_/g,' '))+'</span>';}
    function renderKpis(){var s=state.summary||{},m=state.meta||{}; qs('[data-kpi-value]').textContent=money(s.total_value||0); qs('[data-kpi-scope]').textContent=m.scope_label||'Branch unavailable'; qs('[data-kpi-items]').textContent=qty(s.item_count||0); qs('[data-kpi-rows]').textContent=qty(s.stock_rows||0)+' stock rows'; qs('[data-kpi-available]').textContent=qty(s.available_quantity||0); qs('[data-kpi-reserved]').textContent=qty(s.reserved_quantity||0)+' reserved'; qs('[data-kpi-locations]').textContent=qty(s.location_count||0); qs('[data-kpi-warehouses]').textContent=qty(s.warehouse_count||0)+' warehouses'; qs('[data-kpi-alerts]').textContent=qty(s.alert_count||0); qs('[data-kpi-alert-note]').textContent=qty(s.low_stock_count||0)+' low · '+qty(s.critical_count||0)+' critical'; qs('[data-generated]').textContent='Generated '+(m.generated_at||'now');}
    function renderRows(){var box=qs('[data-record-list]'); if(!box) return; qs('[data-row-count]').textContent=state.rows.length+' rows'; qs('[data-footer-count]').textContent=state.rows.length+' warehouse stock rows'; if(!state.rows.length){box.innerHTML='<div class="wsr-empty">No warehouse stock found for the selected filters.</div>'; return;} box.innerHTML=state.rows.map(function(r,i){var cap=r.location_capacity_qty||0; return '<div class="wsr-stock-row" data-row-index="'+i+'">'
      + '<div class="wsr-cell item"><span class="wsr-label">Item</span><div class="wsr-item"><strong>'+esc(r.item_name||'Item')+'</strong><span>'+esc(r.item_code||r.sku||('#'+r.item_id))+'</span></div></div>'
      + '<div class="wsr-cell location"><span class="wsr-label">Warehouse / location</span><div class="wsr-location"><strong>'+esc(r.warehouse_name||'Warehouse')+'</strong><span>'+esc((r.location_name||r.location_code||'Default')+(r.zone_name?' · '+r.zone_name:''))+'</span></div></div>'
      + '<div class="wsr-cell"><span class="wsr-label">On hand</span><div class="wsr-number">'+qty(r.quantity_on_hand)+'</div></div>'
      + '<div class="wsr-cell"><span class="wsr-label">Available</span><div class="wsr-number">'+qty(r.available_quantity)+'</div></div>'
      + '<div class="wsr-cell"><span class="wsr-label">Reserved</span><div class="wsr-number muted">'+qty(r.reserved_quantity)+'</div></div>'
      + '<div class="wsr-cell"><span class="wsr-label">Value</span><div class="wsr-number">'+money(r.total_value)+'</div></div>'
      + '<div class="wsr-cell"><span class="wsr-label">Status</span>'+badge(r.stock_status,r.stock_status_label)+'</div>'
      + '<div class="wsr-cell last"><span class="wsr-label">Last movement</span><div class="wsr-location"><strong>'+esc(r.last_movement_label||'No movement')+'</strong><span>'+esc(cap>0?('Capacity '+qty(cap)+' · '+qty(r.capacity_utilization_percent)+'% used'):'Capacity not set')+'</span></div></div>'
      + '<div class="wsr-cell action"><button class="wsr-btn" type="button" data-view><i data-lucide="eye"></i> View</button></div>'
      + '</div>';}).join(''); if(window.lucide&&window.lucide.createIcons) window.lucide.createIcons();}
    function renderWarehouseList(){var el=qs('[data-warehouse-list]'), total=Number((state.summary||{}).total_value||0); if(!el) return; if(!state.warehouseBreakdown.length){el.innerHTML='<div class="wsr-empty">No warehouse value found.</div>'; return;} el.innerHTML=state.warehouseBreakdown.slice(0,12).map(function(r){return '<div class="wsr-mini"><div class="wsr-mini-main"><strong>'+esc(r.warehouse_name||'Warehouse')+'</strong><span>'+money(r.total_value)+'</span></div><div class="wsr-mini-sub"><span>'+esc(r.warehouse_code||r.warehouse_type||'')+'</span><span>'+qty(r.item_count)+' items</span></div><div class="wsr-progress" style="--pct:'+pct(r.total_value,total)+'%"><i></i></div></div>';}).join('');}
    function renderLocationList(){var el=qs('[data-location-list]'); if(!el) return; if(!state.locationBreakdown.length){el.innerHTML='<div class="wsr-empty">No location stock found.</div>'; return;} el.innerHTML=state.locationBreakdown.slice(0,12).map(function(r){var used=Number(r.capacity_utilization_percent||0); return '<div class="wsr-mini"><div class="wsr-mini-main"><strong>'+esc(r.location_name||'Location')+'</strong><span>'+money(r.total_value)+'</span></div><div class="wsr-mini-sub"><span>'+esc(r.warehouse_name||'Warehouse')+'</span><span>'+qty(used)+'% used</span></div><div class="wsr-progress" style="--pct:'+used+'%"><i></i></div></div>';}).join('');}
    function renderAlerts(){var el=qs('[data-alert-list]'); if(!el) return; if(!state.alerts.length){el.innerHTML='<div class="wsr-empty">No stock alerts for the selected filters.</div>'; return;} el.innerHTML=state.alerts.slice(0,12).map(function(r){return '<div class="wsr-mini"><div class="wsr-mini-main"><strong>'+esc(r.item_name||'Item')+'</strong>'+badge(r.stock_status,r.stock_status_label)+'</div><div class="wsr-mini-sub"><span>'+esc(r.warehouse_name||'Warehouse')+' · '+esc(r.location_name||r.location_code||'Default')+'</span><span>Avail '+qty(r.available_quantity)+'</span></div></div>';}).join('');}
    function renderAll(){renderKpis(); renderRows(); if(window.lucide&&window.lucide.createIcons) window.lucide.createIcons();}
    function load(){requestJson().then(function(json){var d=json.data||{}; state.meta=d.meta||{}; state.summary=d.summary||{}; state.dropdowns=d.dropdowns||{}; state.rows=Array.isArray(d.rows)?d.rows:[]; state.warehouseBreakdown=Array.isArray(d.warehouse_breakdown)?d.warehouse_breakdown:[]; state.locationBreakdown=Array.isArray(d.location_breakdown)?d.location_breakdown:[]; state.alerts=Array.isArray(d.alert_rows)?d.alert_rows:[]; fillFilters(); renderAll();}).catch(function(err){console.error('Warehouse stock report failed:',err); toast(err.message||'Unable to load warehouse stock report.','bad'); var box=qs('[data-record-list]'); if(box) box.innerHTML='<div class="wsr-empty">Unable to load warehouse stock report.</div>';});}
    function applyFilters(){state.filters.stock_branch_id=qs('[data-branch]').value||'0'; state.filters.warehouse_id=qs('[data-warehouse]').value||'0'; state.filters.location_id=qs('[data-location]').value||'0'; state.filters.category_id=qs('[data-category]').value||'0'; state.filters.status=qs('[data-status]').value||'all'; load();}
    function showDrawer(row){var overlay=qs('[data-overlay]'), body=qs('[data-drawer-body]'); if(!overlay||!body) return; qs('[data-drawer-subtitle]').textContent=(row.item_code||row.sku||'Item')+' · '+(row.warehouse_name||'Warehouse'); var loc=(row.location_name||row.location_code||'Default location'); var fields=[['Item',row.item_name],['Item code',row.item_code||row.sku],['Category',row.category_name],['Unit',row.unit_code||row.unit_name],['Branch','Branch #'+(row.branch_id||0)],['Warehouse',row.warehouse_name],['Warehouse code',row.warehouse_code],['Location',loc],['Zone',row.zone_name||'—'],['Rack',row.rack_name||'—'],['Bin',row.bin_name||'—'],['On hand',qty(row.quantity_on_hand)],['Available',qty(row.available_quantity)],['Reserved',qty(row.reserved_quantity)],['Average cost',money(row.average_cost)],['Stock value',money(row.total_value)],['Reorder level',qty(row.reorder_level)],['Minimum qty',qty(row.minimum_qty)],['Maximum qty',qty(row.maximum_qty)],['Capacity',row.location_capacity_qty>0?qty(row.location_capacity_qty):'Not set'],['Capacity used',qty(row.capacity_utilization_percent)+'%'],['Status',row.stock_status_label],['Last movement',row.last_movement_label]]; body.innerHTML='<div class="wsr-detail-grid">'+fields.map(function(f){return '<div class="wsr-detail"><span>'+esc(f[0])+'</span><strong>'+esc(f[1])+'</strong></div>';}).join('')+'</div><button class="wsr-btn wsr-btn-primary" type="button" data-open-ledger data-item-id="'+esc(row.item_id)+'"><i data-lucide="book-open-check"></i> Open stock ledger for this item</button>'; overlay.classList.add('open'); if(window.lucide&&window.lucide.createIcons) window.lucide.createIcons();}
    function exportCsv(){var lines=[['Item Code','SKU','Item Name','Category','Branch','Warehouse Code','Warehouse','Location Code','Location','Zone','Rack','Bin','On Hand','Available','Reserved','Average Cost','Stock Value','Reorder Level','Minimum Qty','Maximum Qty','Capacity','Capacity Used %','Status','Last Movement']]; state.rows.forEach(function(r){lines.push([r.item_code,r.sku,r.item_name,r.category_name,r.branch_id,r.warehouse_code,r.warehouse_name,r.location_code,r.location_name,r.zone_name,r.rack_name,r.bin_name,r.quantity_on_hand,r.available_quantity,r.reserved_quantity,r.average_cost,r.total_value,r.reorder_level,r.minimum_qty,r.maximum_qty,r.location_capacity_qty,r.capacity_utilization_percent,r.stock_status_label,r.last_movement_at]);}); var csv=lines.map(function(row){return row.map(function(c){return '"'+String(c==null?'':c).replace(/"/g,'""')+'"';}).join(',');}).join('\n'); var a=document.createElement('a'); a.href=URL.createObjectURL(new Blob([csv],{type:'text/csv'})); a.download='warehouse-stock-report.csv'; a.click(); URL.revokeObjectURL(a.href); toast('CSV exported.');}
    root.addEventListener('click',function(e){var btn=e.target.closest('button'); if(!btn) return; if(btn.matches('[data-refresh]')){load();return;} if(btn.matches('[data-export]')){exportCsv();return;} if(btn.matches('[data-print]')){window.print();return;} if(btn.matches('[data-close]')){qs('[data-overlay]').classList.remove('open');return;} if(btn.matches('[data-view]')){var rowEl=btn.closest('[data-row-index]'); var idx=Number(rowEl&&rowEl.getAttribute('data-row-index')); if(!isNaN(idx)&&state.rows[idx]) showDrawer(state.rows[idx]); return;} if(btn.matches('[data-open-ledger]')){var itemId=btn.getAttribute('data-item-id')||'0'; var p=new URLSearchParams(window.location.search||''); p.set('page','stock-ledger-report'); p.set('item_id',itemId); window.location.href=window.location.pathname+'?'+p.toString(); return;}});
    qsa('[data-branch],[data-warehouse],[data-location],[data-category],[data-status]').forEach(function(el){el.addEventListener('change',function(){if(el.matches('[data-branch]')){state.filters.warehouse_id='0';state.filters.location_id='0';} if(el.matches('[data-warehouse]')){state.filters.location_id='0';} applyFilters();});});
    if(qs('[data-search]')) qs('[data-search]').addEventListener('input',function(){clearTimeout(root._searchTimer); state.filters.search=this.value||''; root._searchTimer=setTimeout(load,240);});
    if(qs('[data-overlay]')) qs('[data-overlay]').addEventListener('click',function(e){if(e.target===this)this.classList.remove('open');});
    load();
  })();
  </script>
</section>
