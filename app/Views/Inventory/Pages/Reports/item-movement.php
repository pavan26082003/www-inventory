<?php
$listUrl = site_url('api/v1/inventory/reports/item-movement-report');
?>
<section class="inv-lv-page inv-item-movement-report" id="inventoryItemMovementReport" data-page="item-movement-report">
  <style>
    .inv-item-movement-report,
    .inv-item-movement-report *{box-sizing:border-box;}
    .inv-item-movement-report{width:100%;max-width:100%;overflow-x:hidden;display:flex;flex-direction:column;gap:14px;color:var(--inv-text);}
    .imr-head{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;flex-wrap:wrap;min-width:0;}
    .imr-title-wrap{min-width:0;flex:1 1 540px;}
    .imr-eyebrow{display:inline-flex;align-items:center;gap:7px;width:max-content;max-width:100%;min-height:26px;padding:4px 9px;border:1px solid var(--inv-border);border-radius:7px;background:var(--inv-surface);color:var(--inv-muted);font-size:11px;font-weight:750;text-transform:uppercase;letter-spacing:.035em;margin-bottom:8px;}
    .imr-eyebrow svg{width:14px;height:14px;}
    .imr-title{margin:0;color:var(--inv-text);font-size:24px;line-height:1.12;font-weight:650;letter-spacing:-.035em;}
    .imr-subtitle{margin:7px 0 0;max-width:850px;color:var(--inv-muted);font-size:13px;font-weight:500;line-height:1.55;}
    .imr-actions{display:flex;align-items:center;justify-content:flex-end;gap:8px;flex-wrap:wrap;}
    .imr-btn{height:36px;min-width:0;border:1px solid var(--inv-control-border);border-radius:7px;background:var(--inv-surface);color:var(--inv-text-soft);font-size:12px;font-weight:700;padding:0 11px;display:inline-flex;align-items:center;justify-content:center;gap:7px;cursor:pointer;text-decoration:none;white-space:nowrap;}
    .imr-btn:hover{background:var(--inv-surface-soft);border-color:var(--inv-border-strong);}
    .imr-btn-primary{background:var(--inv-primary);border-color:var(--inv-primary);color:var(--inv-surface);}
    .imr-btn svg{width:14px;height:14px;}
    .imr-kpis{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px;align-items:stretch;}
    .imr-kpi{min-width:0;min-height:108px;height:100%;border:1px solid var(--inv-border);background:var(--inv-surface);border-radius:8px;box-shadow:var(--inv-shadow-sm);padding:14px;display:flex;align-items:flex-start;justify-content:space-between;gap:12px;overflow:hidden;}
    .imr-kpi-copy{min-width:0;display:flex;flex-direction:column;height:100%;}
    .imr-kpi span{display:block;color:var(--inv-muted);font-size:11px;font-weight:750;text-transform:uppercase;letter-spacing:.035em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .imr-kpi strong{display:block;margin-top:10px;color:var(--inv-text);font-size:24px;line-height:1;font-weight:750;letter-spacing:-.035em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .imr-kpi small{display:block;margin-top:auto;padding-top:10px;color:var(--inv-muted-2);font-size:11.5px;font-weight:550;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .imr-icon{width:38px;height:38px;border-radius:8px;display:grid;place-items:center;flex:0 0 auto;background:var(--inv-slate-soft);color:var(--inv-slate);}
    .imr-icon svg{width:18px;height:18px;}
    .imr-icon.blue{background:var(--inv-blue-soft);color:var(--inv-blue)}.imr-icon.emerald{background:var(--inv-emerald-soft);color:var(--inv-emerald)}.imr-icon.red{background:var(--inv-red-soft);color:var(--inv-red)}.imr-icon.amber{background:var(--inv-amber-soft);color:var(--inv-amber)}.imr-icon.violet{background:var(--inv-violet-soft);color:var(--inv-violet)}
    .imr-toolbar{display:grid;grid-template-columns:minmax(0,1.6fr) repeat(6,minmax(0,1fr));gap:9px;align-items:center;border:1px solid var(--inv-border);background:var(--inv-surface);border-radius:8px;box-shadow:var(--inv-shadow-sm);padding:12px;min-width:0;}
    .imr-search{height:38px;min-width:0;border:1px solid var(--inv-control-border);background:var(--inv-surface);border-radius:7px;display:flex;align-items:center;gap:8px;padding:0 10px;color:var(--inv-muted);}
    .imr-search input{border:0;outline:0;background:transparent;color:var(--inv-text);width:100%;font-size:13px;font-weight:550;min-width:0;}
    .imr-select,.imr-date{height:38px;min-width:0;width:100%;border:1px solid var(--inv-control-border);background:var(--inv-surface);color:var(--inv-text-soft);border-radius:7px;padding:0 9px;font-size:12px;font-weight:650;outline:0;}
    .imr-select:focus,.imr-date:focus,.imr-search:focus-within{border-color:var(--inv-blue);box-shadow:0 0 0 3px var(--inv-blue-soft);}
    .imr-card{width:100%;max-width:100%;min-width:0;border:1px solid var(--inv-border);background:var(--inv-surface);border-radius:8px;box-shadow:var(--inv-shadow-sm);overflow:hidden;}
    .imr-card-head{min-height:62px;padding:13px 15px;border-bottom:1px solid var(--inv-border);display:flex;align-items:flex-start;justify-content:space-between;gap:12px;}
    .imr-card-head strong{display:block;color:var(--inv-text);font-size:15px;font-weight:700;letter-spacing:-.015em;}
    .imr-card-head span{display:block;margin-top:4px;color:var(--inv-muted);font-size:12px;font-weight:500;line-height:1.4;}
    .imr-movement-card{height:620px;display:flex;flex-direction:column;min-height:0;}
    .imr-movement-headrow{display:grid;grid-template-columns:minmax(0,1.7fr) minmax(0,.72fr) minmax(0,.66fr) minmax(0,.66fr) minmax(0,.66fr) minmax(0,.66fr) minmax(0,.78fr) minmax(0,1fr) 78px;gap:10px;align-items:center;padding:10px 12px;border-bottom:1px solid var(--inv-border);background:var(--inv-surface-soft);color:var(--inv-muted);font-size:10.5px;font-weight:800;letter-spacing:.045em;text-transform:uppercase;}
    .imr-movement-list{flex:1;min-height:0;overflow-y:auto;overflow-x:hidden;padding:10px;display:flex;flex-direction:column;gap:8px;}
    .imr-movement-row{width:100%;min-width:0;border:1px solid var(--inv-border);background:var(--inv-surface);border-radius:8px;padding:11px 12px;display:grid;grid-template-columns:minmax(0,1.7fr) minmax(0,.72fr) minmax(0,.66fr) minmax(0,.66fr) minmax(0,.66fr) minmax(0,.66fr) minmax(0,.78fr) minmax(0,1fr) 78px;gap:10px;align-items:center;transition:background .16s ease,border-color .16s ease;}
    .imr-movement-row:hover{background:var(--inv-surface-soft);border-color:var(--inv-border-strong);}
    .imr-cell{min-width:0;}
    .imr-label{display:none;color:var(--inv-muted);font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.04em;margin-bottom:4px;}
    .imr-item{min-width:0;display:flex;flex-direction:column;gap:3px;}
    .imr-item strong{min-width:0;color:var(--inv-text);font-size:13px;font-weight:700;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
    .imr-item span{min-width:0;color:var(--inv-muted);font-size:11.5px;font-weight:550;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
    .imr-number{color:var(--inv-text);font-size:13px;font-weight:750;text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .imr-number.muted{color:var(--inv-muted);font-weight:650;}
    .imr-badge{display:inline-flex;align-items:center;justify-content:center;max-width:100%;min-height:24px;padding:3px 8px;border-radius:7px;font-size:11px;font-weight:750;white-space:nowrap;}
    .imr-badge.net_in{background:var(--inv-emerald-soft);color:var(--inv-emerald)}.imr-badge.net_out{background:var(--inv-red-soft);color:var(--inv-red)}.imr-badge.transfer_heavy{background:var(--inv-blue-soft);color:var(--inv-blue)}.imr-badge.balanced{background:var(--inv-slate-soft);color:var(--inv-slate)}
    .imr-badge.in{background:var(--inv-emerald-soft);color:var(--inv-emerald)}.imr-badge.out{background:var(--inv-red-soft);color:var(--inv-red)}.imr-badge.transfer{background:var(--inv-blue-soft);color:var(--inv-blue)}.imr-badge.adjust{background:var(--inv-amber-soft);color:var(--inv-amber)}.imr-badge.neutral{background:var(--inv-slate-soft);color:var(--inv-slate)}
    .imr-empty{padding:32px;text-align:center;color:var(--inv-muted);font-weight:650;border:1px dashed var(--inv-border);border-radius:8px;background:var(--inv-surface-soft);}
    .imr-footer{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;padding:12px 14px;border-top:1px solid var(--inv-border);background:var(--inv-surface);}
    .imr-count{font-size:12px;font-weight:650;color:var(--inv-muted);}
    .imr-insights-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;align-items:stretch;}
    .imr-insight-card{height:360px;display:flex;flex-direction:column;min-height:0;}
    .imr-panel{flex:1;min-height:0;overflow-y:auto;overflow-x:hidden;padding:12px;display:flex;flex-direction:column;gap:10px;}
    .imr-insight-row{width:100%;min-width:0;display:grid;grid-template-columns:minmax(0,1fr) auto;gap:10px;align-items:center;padding:10px;border:1px solid var(--inv-border);border-radius:8px;background:var(--inv-surface-soft);}
    .imr-insight-row strong{display:block;color:var(--inv-text);font-size:12.5px;font-weight:700;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}.imr-insight-row span{display:block;margin-top:3px;color:var(--inv-muted);font-size:11px;font-weight:500;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}.imr-insight-row b{color:var(--inv-text);font-size:12px;font-weight:750;font-variant-numeric:tabular-nums;white-space:nowrap;}
    .imr-mini-bars{display:flex;flex-direction:column;gap:9px;}.imr-mini-bar{display:grid;gap:6px;}.imr-mini-bar-top{display:flex;align-items:center;justify-content:space-between;gap:10px;font-size:12px;font-weight:650;color:var(--inv-text-soft);}.imr-track{height:7px;border-radius:999px;background:var(--inv-border);overflow:hidden;}.imr-track span{display:block;height:100%;width:var(--pct,0%);background:var(--inv-primary);border-radius:inherit;}
    .imr-drawer-overlay{position:fixed;inset:0;background:rgba(16,24,40,.42);z-index:1600;opacity:0;pointer-events:none;transition:opacity .2s ease;}.imr-drawer-overlay.open{opacity:1;pointer-events:auto;}
    .imr-drawer{position:fixed;top:0;right:0;bottom:0;width:min(560px,100vw);background:var(--inv-surface);border-left:1px solid var(--inv-border);box-shadow:var(--inv-shadow-md);z-index:1601;display:flex;flex-direction:column;transform:translateX(102%);transition:transform .22s ease;overflow:hidden;}.imr-drawer-overlay.open .imr-drawer{transform:translateX(0);}
    .imr-drawer-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:16px;border-bottom:1px solid var(--inv-border);}.imr-drawer-head h3{margin:0;font-size:17px;font-weight:700;color:var(--inv-text);}.imr-drawer-head p{margin:4px 0 0;font-size:12px;color:var(--inv-muted);font-weight:500;}
    .imr-drawer-body{padding:16px;overflow-y:auto;overflow-x:hidden;display:grid;gap:12px;}.imr-detail-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;}.imr-detail{border:1px solid var(--inv-border);border-radius:8px;background:var(--inv-surface-soft);padding:11px;min-width:0;}.imr-detail span{display:block;color:var(--inv-muted);font-size:11px;font-weight:750;text-transform:uppercase;letter-spacing:.03em}.imr-detail strong{display:block;margin-top:5px;color:var(--inv-text);font-size:13px;font-weight:650;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
    @media(max-width:1280px){.imr-kpis{grid-template-columns:repeat(3,minmax(0,1fr));}.imr-toolbar{grid-template-columns:repeat(3,minmax(0,1fr));}.imr-search{grid-column:span 3}.imr-insights-grid{grid-template-columns:1fr;}.imr-insight-card{height:320px;}}
    @media(max-width:1080px){.imr-kpis{grid-template-columns:repeat(2,minmax(0,1fr));}.imr-movement-card{height:680px;}.imr-movement-headrow{display:none;}.imr-movement-row{grid-template-columns:repeat(3,minmax(0,1fr));align-items:start;}.imr-label{display:block}.imr-number{text-align:left}.imr-cell.item,.imr-cell.last{grid-column:span 3}.imr-cell.action{grid-column:span 3}.imr-cell.action .imr-btn{width:100%;}}
    @media(max-width:760px){.imr-head{align-items:stretch}.imr-actions{width:100%;justify-content:flex-start}.imr-kpis,.imr-toolbar{grid-template-columns:1fr}.imr-search{grid-column:auto}.imr-movement-card{height:640px}.imr-movement-row{grid-template-columns:repeat(2,minmax(0,1fr));}.imr-cell.item,.imr-cell.last,.imr-cell.action{grid-column:span 2}.imr-detail-grid{grid-template-columns:1fr}.imr-title{font-size:21px}.imr-btn{flex:1 1 auto}}
  </style>

  <header class="imr-head">
    <div class="imr-title-wrap">
      <span class="imr-eyebrow"><i data-lucide="route"></i> Reports</span>
      <h1 class="imr-title">Item Movement Report</h1>
      <p class="imr-subtitle">Review item-level movement performance across stock in, stock out, transfers, adjustments, warehouses, and selected reporting periods.</p>
    </div>
    <div class="imr-actions">
      <button class="imr-btn" type="button" data-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
      <button class="imr-btn" type="button" data-export><i data-lucide="download"></i> Export CSV</button>
      <button class="imr-btn imr-btn-primary" type="button" data-print><i data-lucide="printer"></i> Print</button>
    </div>
  </header>

  <section class="imr-kpis">
    <article class="imr-kpi"><div class="imr-kpi-copy"><span>Items moved</span><strong data-kpi-items>0</strong><small data-kpi-scope>Branch unavailable</small></div><span class="imr-icon blue"><i data-lucide="package-search"></i></span></article>
    <article class="imr-kpi"><div class="imr-kpi-copy"><span>Movements</span><strong data-kpi-movements>0</strong><small>Ledger entries grouped by item</small></div><span class="imr-icon violet"><i data-lucide="activity"></i></span></article>
    <article class="imr-kpi"><div class="imr-kpi-copy"><span>Quantity in</span><strong data-kpi-in>0</strong><small>Incoming quantity</small></div><span class="imr-icon emerald"><i data-lucide="arrow-down-left"></i></span></article>
    <article class="imr-kpi"><div class="imr-kpi-copy"><span>Quantity out</span><strong data-kpi-out>0</strong><small>Outgoing quantity</small></div><span class="imr-icon red"><i data-lucide="arrow-up-right"></i></span></article>
    <article class="imr-kpi"><div class="imr-kpi-copy"><span>Movement value</span><strong data-kpi-value>₹0</strong><small data-kpi-period>Selected period</small></div><span class="imr-icon amber"><i data-lucide="indian-rupee"></i></span></article>
  </section>

  <section class="imr-toolbar">
    <label class="imr-search"><i data-lucide="search" width="16" height="16"></i><input type="search" placeholder="Search item, SKU, voucher, reference..." data-search></label>
    <select class="imr-select" data-branch><option value="0">Branch unavailable</option></select>
    <select class="imr-select" data-warehouse><option value="0">All warehouses</option></select>
    <select class="imr-select" data-item><option value="0">All items</option></select>
    <select class="imr-select" data-movement><option value="all">All movements</option></select>
    <input class="imr-date" type="date" data-date-from aria-label="From date">
    <input class="imr-date" type="date" data-date-to aria-label="To date">
  </section>

  <article class="imr-card imr-movement-card">
    <div class="imr-card-head"><div><strong>Item movement summary</strong><span>Full-width movement records with compact metrics, detail drawer, and clean vertical scrolling.</span></div><span class="imr-count" data-row-count>Loading...</span></div>
    <div class="imr-movement-headrow" aria-hidden="true"><span>Item</span><span>Status</span><span>Moves</span><span>Qty in</span><span>Qty out</span><span>Net</span><span>Value</span><span>Last movement</span><span>Action</span></div>
    <div class="imr-movement-list" data-movement-list><div class="imr-empty">Loading item movements...</div></div>
    <div class="imr-footer"><span class="imr-count" data-movement-footer>Loading...</span><span class="imr-count" data-generated>Generated now</span></div>
  </article>

  <div class="imr-drawer-overlay" data-overlay>
    <aside class="imr-drawer" role="dialog" aria-modal="true" aria-label="Item movement details">
      <div class="imr-drawer-head"><div><h3>Movement details</h3><p data-drawer-subtitle>Selected item</p></div><button class="imr-btn" type="button" data-close><i data-lucide="x"></i></button></div>
      <div class="imr-drawer-body" data-drawer-body></div>
    </aside>
  </div>

  <script>
  (function(){
    var root=document.getElementById('inventoryItemMovementReport'); if(!root || root.dataset.ready==='1') return; root.dataset.ready='1';
    var apiUrl=<?= json_encode($listUrl) ?>;
    var state={rows:[],topMovers:[],movementBreakdown:[],warehouseBreakdown:[],dropdowns:{},filters:{stock_branch_id:'0',warehouse_id:'0',item_id:'0',movement_type:'all',date_from:'',date_to:'',search:''}};
    function qs(s){return root.querySelector(s);} function qsa(s){return Array.prototype.slice.call(root.querySelectorAll(s));}
    function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c];});}
    function qty(v){return Number(v||0).toLocaleString('en-IN',{maximumFractionDigits:2});}
    function money(v){return '₹'+Number(v||0).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});}
    function pct(v,total){var n=Number(v||0),t=Number(total||0);return t>0?Math.max(2,Math.min(100,(n/t)*100)):0;}
    function buildQuery(){var p=new URLSearchParams(window.location.search||''); Object.keys(state.filters).forEach(function(k){if(state.filters[k]!==''&&state.filters[k]!=null)p.set(k,state.filters[k]);}); return p.toString();}
    function requestJson(){return fetch(apiUrl+'?'+buildQuery(),{headers:{'X-Requested-With':'XMLHttpRequest'},credentials:'same-origin'}).then(function(r){return r.json().then(function(j){if(!r.ok||!j.success) throw new Error(j.message||('Request failed '+r.status)); return j;});});}
    function badgeClass(status){return status||'balanced';}
    function movementBadge(type){if(type==='in'||type==='stock_in'||type==='opening') return 'in'; if(type==='out'||type==='stock_out'||type==='dispatch') return 'out'; if(type==='transfer') return 'transfer'; if(type==='adjustment') return 'adjust'; return 'neutral';}
    function setOptions(sel,rows,first,valueKey,labelFn,selected){var el=qs(sel); if(!el) return; el.innerHTML='<option value="'+esc(first.value)+'">'+esc(first.label)+'</option>'; (rows||[]).forEach(function(r){var v=String(r[valueKey]); var o=document.createElement('option'); o.value=v; o.textContent=labelFn(r); if(String(selected)===v)o.selected=true; el.appendChild(o);});}
    function fillFilters(){var d=state.dropdowns||{}; setOptions('[data-branch]',d.branches||[],{value:'0',label:'Branch unavailable'},'id',function(r){return r.branch_name||('Branch #'+r.id);},state.filters.stock_branch_id); setOptions('[data-warehouse]',d.warehouses||[],{value:'0',label:'All warehouses'},'id',function(r){return (r.warehouse_code?r.warehouse_code+' · ':'')+(r.warehouse_name||'Warehouse');},state.filters.warehouse_id); setOptions('[data-item]',d.items||[],{value:'0',label:'All items'},'id',function(r){return (r.item_code||r.sku||('#'+r.id))+' · '+(r.item_name||'Item');},state.filters.item_id); var mv=qs('[data-movement]'); if(mv){mv.innerHTML='<option value="all">All movements</option>'; (d.movement_types||[]).forEach(function(r){var o=document.createElement('option');o.value=r.key;o.textContent=r.label;if(state.filters.movement_type===r.key)o.selected=true;mv.appendChild(o);});} if(qs('[data-date-from]')) qs('[data-date-from]').value=state.filters.date_from||''; if(qs('[data-date-to]')) qs('[data-date-to]').value=state.filters.date_to||''; if(qs('[data-search]')) qs('[data-search]').value=state.filters.search||'';}
    function renderKpis(summary,meta){summary=summary||{};meta=meta||{}; qs('[data-kpi-items]').textContent=qty(summary.item_count||0); qs('[data-kpi-movements]').textContent=qty(summary.total_movements||0); qs('[data-kpi-in]').textContent=qty(summary.quantity_in||0); qs('[data-kpi-out]').textContent=qty(summary.quantity_out||0); qs('[data-kpi-value]').textContent=money(summary.movement_value||0); qs('[data-kpi-scope]').textContent=meta.scope_label||'Branch unavailable'; qs('[data-kpi-period]').textContent=(meta.date_from||'All time')+' → '+(meta.date_to||'Today'); qs('[data-generated]').textContent='Generated '+(meta.generated_at||'now');}
    function renderRows(){var box=qs('[data-movement-list]'); if(!box) return; qs('[data-row-count]').textContent=state.rows.length+' items'; qs('[data-movement-footer]').textContent=state.rows.length+' moved items'; if(!state.rows.length){box.innerHTML='<div class="imr-empty">No item movements found for the selected filters.</div>';return;} box.innerHTML=state.rows.map(function(r,i){return '<div class="imr-movement-row" data-row-index="'+i+'">'
      + '<div class="imr-cell item"><span class="imr-label">Item</span><div class="imr-item"><strong>'+esc(r.item_name||'Item')+'</strong><span>'+esc(r.item_code||r.sku||('#'+r.item_id))+'</span></div></div>'
      + '<div class="imr-cell"><span class="imr-label">Status</span><span class="imr-badge '+badgeClass(r.movement_status)+'">'+esc(r.movement_status_label||'Balanced')+'</span></div>'
      + '<div class="imr-cell"><span class="imr-label">Moves</span><div class="imr-number">'+qty(r.movement_count)+'</div></div>'
      + '<div class="imr-cell"><span class="imr-label">Qty in</span><div class="imr-number">'+qty(r.quantity_in)+'</div></div>'
      + '<div class="imr-cell"><span class="imr-label">Qty out</span><div class="imr-number">'+qty(r.quantity_out)+'</div></div>'
      + '<div class="imr-cell"><span class="imr-label">Net</span><div class="imr-number muted">'+qty(r.net_quantity)+'</div></div>'
      + '<div class="imr-cell"><span class="imr-label">Value</span><div class="imr-number">'+money(r.movement_value)+'</div></div>'
      + '<div class="imr-cell last"><span class="imr-label">Last movement</span><div class="imr-item"><strong>'+esc(r.last_movement_label||'—')+'</strong><span>'+qty(r.warehouse_count)+' warehouse(s) · '+esc(r.last_movement_type_label||'No movement')+'</span></div></div>'
      + '<div class="imr-cell action"><button class="imr-btn" type="button" data-view><i data-lucide="eye"></i> View</button></div>'
      + '</div>';}).join(''); if(window.lucide&&window.lucide.createIcons) window.lucide.createIcons();}
    function renderTopMovers(){var box=qs('[data-top-movers]'); if(!box) return; if(!state.topMovers.length){box.innerHTML='<div class="imr-empty">No movement records found.</div>';return;} box.innerHTML=state.topMovers.slice(0,12).map(function(r){return '<div class="imr-insight-row"><div><strong>'+esc(r.item_name||'Item')+'</strong><span>'+esc(r.item_code||r.sku||'')+' · '+qty(r.movement_count)+' movements</span></div><b>'+qty(r.turnover_quantity)+'</b></div>';}).join('');}
    function renderMovementMix(){var box=qs('[data-movement-mix]'); if(!box) return; if(!state.movementBreakdown.length){box.innerHTML='<div class="imr-empty">No movement mix available.</div>';return;} var max=0; state.movementBreakdown.forEach(function(r){max=Math.max(max,Number(r.movement_count||0));}); box.innerHTML=state.movementBreakdown.slice(0,12).map(function(r){return '<div class="imr-mini-bar"><div class="imr-mini-bar-top"><span><span class="imr-badge '+movementBadge(r.movement_type)+'">'+esc(r.movement_label||r.movement_type)+'</span></span><b>'+qty(r.movement_count)+'</b></div><div class="imr-track"><span style="--pct:'+pct(r.movement_count,max)+'%"></span></div></div>';}).join('');}
    function renderWarehouseActivity(){var box=qs('[data-warehouse-activity]'); if(!box) return; if(!state.warehouseBreakdown.length){box.innerHTML='<div class="imr-empty">No warehouse activity found.</div>';return;} box.innerHTML=state.warehouseBreakdown.slice(0,12).map(function(r){return '<div class="imr-insight-row"><div><strong>'+esc(r.warehouse_name||'Warehouse')+'</strong><span>'+qty(r.item_count)+' item(s) · Net '+qty(r.net_quantity)+'</span></div><b>'+qty(r.movement_count)+'</b></div>';}).join('');}
    function renderInsights(){renderTopMovers();renderMovementMix();renderWarehouseActivity(); if(window.lucide&&window.lucide.createIcons) window.lucide.createIcons();}
    function load(){requestJson().then(function(json){var d=json.data||{}; state.dropdowns=d.dropdowns||{}; state.rows=Array.isArray(d.rows)?d.rows:[]; state.topMovers=Array.isArray(d.top_movers)?d.top_movers:[]; state.movementBreakdown=Array.isArray(d.movement_breakdown)?d.movement_breakdown:[]; state.warehouseBreakdown=Array.isArray(d.warehouse_breakdown)?d.warehouse_breakdown:[]; fillFilters(); renderKpis(d.summary||{},d.meta||{}); renderRows();}).catch(function(err){var box=qs('[data-movement-list]'); if(box) box.innerHTML='<div class="imr-empty">'+esc(err.message||'Unable to load report')+'</div>'; qs('[data-row-count]').textContent='Error';});}
    function applyFilters(){state.filters.stock_branch_id=qs('[data-branch]').value||'0';state.filters.warehouse_id=qs('[data-warehouse]').value||'0';state.filters.item_id=qs('[data-item]').value||'0';state.filters.movement_type=qs('[data-movement]').value||'all';state.filters.date_from=qs('[data-date-from]').value||'';state.filters.date_to=qs('[data-date-to]').value||'';load();}
    function showDrawer(row){var overlay=qs('[data-overlay]'), body=qs('[data-drawer-body]'); if(!overlay||!body) return; qs('[data-drawer-subtitle]').textContent=(row.item_code||row.sku||'Item')+' · '+(row.movement_status_label||'Movement'); var fields=[['Item',row.item_name],['Code / SKU',(row.item_code||'')+(row.sku?' / '+row.sku:'')],['Unit',row.unit_code||row.unit_name||'—'],['Movement status',row.movement_status_label],['Opening balance',qty(row.opening_balance)],['Closing balance',qty(row.closing_balance)],['Quantity in',qty(row.quantity_in)],['Quantity out',qty(row.quantity_out)],['Net quantity',qty(row.net_quantity)],['Turnover quantity',qty(row.turnover_quantity)],['Movement count',qty(row.movement_count)],['Movement value',money(row.movement_value)],['Warehouses affected',qty(row.warehouse_count)],['Locations affected',qty(row.location_count)],['Last movement',row.last_movement_label||'—'],['Last movement type',row.last_movement_type_label||'—'],['Last warehouse',row.last_warehouse_name||'—'],['Last location',row.last_location_name||'—'],['Last voucher',row.last_voucher_no||'—'],['Last reference',(row.last_reference_type||'')+(row.last_reference_id?' #'+row.last_reference_id:'')]]; body.innerHTML='<div class="imr-detail-grid">'+fields.map(function(f){return '<div class="imr-detail"><span>'+esc(f[0])+'</span><strong>'+esc(f[1])+'</strong></div>';}).join('')+'</div>'; overlay.classList.add('open');}
    function exportCsv(){var lines=[['Item Code','SKU','Item','Status','Movements','Qty In','Qty Out','Net Qty','Turnover Qty','Movement Value','Opening Balance','Closing Balance','Warehouses','Locations','Last Movement','Last Movement Type','Last Warehouse','Last Location','Last Voucher']]; state.rows.forEach(function(r){lines.push([r.item_code,r.sku,r.item_name,r.movement_status_label,r.movement_count,r.quantity_in,r.quantity_out,r.net_quantity,r.turnover_quantity,r.movement_value,r.opening_balance,r.closing_balance,r.warehouse_count,r.location_count,r.last_movement_at,r.last_movement_type_label,r.last_warehouse_name,r.last_location_name,r.last_voucher_no]);}); var csv=lines.map(function(row){return row.map(function(c){return '"'+String(c==null?'':c).replace(/"/g,'""')+'"';}).join(',');}).join('\n'); var a=document.createElement('a'); a.href=URL.createObjectURL(new Blob([csv],{type:'text/csv'})); a.download='item-movement-report.csv'; a.click(); URL.revokeObjectURL(a.href);}
    root.addEventListener('click',function(e){var btn=e.target.closest('button'); if(!btn) return; if(btn.matches('[data-refresh]')){load();return;} if(btn.matches('[data-export]')){exportCsv();return;} if(btn.matches('[data-print]')){window.print();return;} if(btn.matches('[data-close]')){qs('[data-overlay]').classList.remove('open');return;} if(btn.matches('[data-view]')){var rowEl=btn.closest('[data-row-index]'); var idx=Number(rowEl&&rowEl.getAttribute('data-row-index')); if(!isNaN(idx)&&state.rows[idx]) showDrawer(state.rows[idx]); return;}});
    qsa('[data-branch],[data-warehouse],[data-item],[data-movement],[data-date-from],[data-date-to]').forEach(function(el){el.addEventListener('change',applyFilters);});
    if(qs('[data-search]')) qs('[data-search]').addEventListener('input',function(){clearTimeout(root._timer); state.filters.search=this.value||''; root._timer=setTimeout(load,250);});
    if(qs('[data-overlay]')) qs('[data-overlay]').addEventListener('click',function(e){if(e.target===this)this.classList.remove('open');});
    load();
  })();
  </script>
</section>
