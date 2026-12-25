<?php
$reportUrl = site_url('api/v1/inventory/reports/valuation-report');
?>
<section class="inv-lv-page inv-report-clean-page vrp-page" id="inventoryValuationReportPage" data-page="vrp">
  <style>
    .vrp-page{gap:16px;overflow-x:hidden;min-width:0;}
    .vrp-head{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;flex-wrap:wrap;}
    .vrp-title-wrap{min-width:0;}
    .vrp-kicker{display:inline-flex;align-items:center;gap:7px;width:max-content;padding:5px 9px;border:1px solid var(--inv-border);border-radius:999px;background:var(--inv-surface);color:var(--inv-muted);font-size:12px;font-weight:650;margin-bottom:8px;}
    .vrp-title{margin:0;font-size:24px;line-height:1.12;font-weight:650;letter-spacing:-.03em;color:var(--inv-text);}
    .vrp-subtitle{margin:7px 0 0;color:var(--inv-muted);font-size:13px;line-height:1.55;font-weight:500;max-width:820px;}
    .vrp-actions{display:flex;align-items:center;justify-content:flex-end;flex-wrap:wrap;gap:8px;}
    .vrp-btn{height:38px;border:1px solid var(--inv-border);border-radius:7px;background:var(--inv-surface);color:var(--inv-text);display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:0 12px;font-size:13px;font-weight:650;cursor:pointer;transition:all .16s ease;white-space:nowrap;text-decoration:none;}
    .vrp-btn:hover{background:var(--inv-surface-soft);border-color:var(--inv-border-strong);}
    .vrp-btn-primary{background:var(--inv-primary);border-color:var(--inv-primary);color:var(--inv-surface);}
    .vrp-icon-btn{width:34px;height:34px;padding:0;border-radius:7px;}
    .vrp-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;align-items:stretch;}
    .vrp-kpi{min-width:0;min-height:118px;background:var(--inv-surface);border:1px solid var(--inv-border);border-radius:8px;box-shadow:var(--inv-shadow-sm);padding:15px;display:flex;align-items:flex-start;justify-content:space-between;gap:12px;overflow:hidden;height:100%;}
    .vrp-kpi small{display:block;color:var(--inv-muted);font-size:11px;line-height:1.2;text-transform:uppercase;letter-spacing:.035em;font-weight:750;}
    .vrp-kpi strong{display:block;margin-top:11px;color:var(--inv-text);font-size:25px;line-height:1;font-weight:650;letter-spacing:-.035em;}
    .vrp-kpi span.note{display:block;margin-top:9px;color:var(--inv-muted);font-size:12px;font-weight:500;}
    .vrp-icon{width:38px;height:38px;border-radius:8px;display:grid;place-items:center;flex:0 0 auto;background:var(--inv-slate-soft);color:var(--inv-slate);border:1px solid var(--inv-border);}
    .vrp-icon.blue{background:var(--inv-blue-soft);color:var(--inv-blue);border-color:transparent;}.vrp-icon.green{background:var(--inv-emerald-soft);color:var(--inv-emerald);border-color:transparent;}.vrp-icon.amber{background:var(--inv-amber-soft);color:var(--inv-amber);border-color:transparent;}.vrp-icon.red{background:var(--inv-red-soft);color:var(--inv-red);border-color:transparent;}.vrp-icon.violet{background:var(--inv-violet-soft);color:var(--inv-violet);border-color:transparent;}.vrp-icon.cyan{background:var(--inv-cyan-soft);color:var(--inv-cyan);border-color:transparent;}
    .vrp-card{min-width:0;background:var(--inv-surface);border:1px solid var(--inv-border);border-radius:8px;box-shadow:var(--inv-shadow-sm);overflow:hidden;}
    .vrp-toolbar{padding:12px 16px;background:var(--inv-surface-soft);display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px;align-items:center;}
    .vrp-input,.vrp-select{width:100%;min-height:38px;border:1px solid var(--inv-control-border);border-radius:7px;background:var(--inv-surface);color:var(--inv-text);padding:8px 10px;outline:0;font-size:13px;font-weight:550;min-width:0;}
    .vrp-input:focus,.vrp-select:focus{border-color:var(--inv-blue);box-shadow:0 0 0 3px var(--inv-blue-soft);}
    .vrp-list-top{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:14px 16px;border-bottom:1px solid var(--inv-border);}
    .vrp-card-title{margin:0;color:var(--inv-text);font-size:15px;font-weight:650;letter-spacing:-.015em;}
    .vrp-card-subtitle{margin:4px 0 0;color:var(--inv-muted);font-size:12.5px;font-weight:500;line-height:1.4;}
    .vrp-row-count{display:inline-flex;align-items:center;justify-content:center;min-height:26px;border-radius:7px;background:var(--inv-slate-soft);color:var(--inv-slate);font-size:12px;font-weight:700;padding:5px 9px;white-space:nowrap;}
    .vrp-record-head,.vrp-record{display:grid;grid-template-columns:minmax(210px,1.2fr) minmax(190px,1fr) minmax(250px,1.35fr) minmax(120px,.55fr) minmax(115px,.55fr) 38px;gap:12px;align-items:center;}
    .vrp-record-head{padding:10px 16px;background:var(--inv-surface-soft);border-bottom:1px solid var(--inv-border);color:var(--inv-muted);font-size:11px;font-weight:750;text-transform:uppercase;letter-spacing:.045em;}
    .vrp-records{display:grid;max-height:620px;overflow-y:auto;overflow-x:hidden;scrollbar-width:thin;}
    .vrp-record{padding:13px 16px;border-bottom:1px solid var(--inv-border);background:var(--inv-surface);min-width:0;}
    .vrp-record:hover{background:var(--inv-surface-soft);}
    .vrp-record:last-child{border-bottom:0;}
    .vrp-item-title{color:var(--inv-text);font-weight:700;font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;min-width:0;}
    .vrp-item-sub{margin-top:4px;color:var(--inv-muted);font-size:11.5px;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;min-width:0;}
    .vrp-muted{color:var(--inv-muted);font-size:12px;font-weight:550;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
    .vrp-metrics{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;min-width:0;}
    .vrp-metric{border:1px solid var(--inv-border);border-radius:7px;background:var(--inv-surface-soft);padding:8px;min-width:0;}
    .vrp-metric span{display:block;color:var(--inv-muted);font-size:10.5px;font-weight:750;text-transform:uppercase;letter-spacing:.035em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .vrp-metric strong{display:block;margin-top:4px;color:var(--inv-text);font-size:12.5px;font-weight:700;font-variant-numeric:tabular-nums;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .vrp-value{text-align:right;color:var(--inv-text);font-weight:750;font-variant-numeric:tabular-nums;font-size:13px;}
    .vrp-badge{display:inline-flex;align-items:center;justify-content:center;gap:5px;min-height:24px;padding:4px 8px;border-radius:7px;font-size:11.5px;font-weight:700;white-space:nowrap;width:max-content;max-width:100%;}
    .vrp-badge.healthy,.vrp-badge.valued,.vrp-badge.received,.vrp-badge.approved,.vrp-badge.increase{background:var(--inv-emerald-soft);color:var(--inv-emerald);}.vrp-badge.low,.vrp-badge.pending,.vrp-badge.pending_approval,.vrp-badge.dispatched,.vrp-badge.variance,.vrp-badge.mixed{background:var(--inv-amber-soft);color:var(--inv-amber);}.vrp-badge.critical,.vrp-badge.out_of_stock,.vrp-badge.zero_cost,.vrp-badge.cancelled,.vrp-badge.rejected,.vrp-badge.decrease{background:var(--inv-red-soft);color:var(--inv-red);}.vrp-badge.rule_missing,.vrp-badge.no_stock,.vrp-badge.draft{background:var(--inv-slate-soft);color:var(--inv-slate);}.vrp-badge.loading{background:var(--inv-blue-soft);color:var(--inv-blue);}
    .vrp-action-cell{display:flex;justify-content:center;align-items:center;}
    .vrp-empty{padding:30px 20px;text-align:center;color:var(--inv-muted);font-size:13px;font-weight:600;}
    .vrp-drawer-overlay{position:fixed;inset:0;z-index:1600;background:rgba(16,24,40,.45);display:none;}
    .vrp-drawer-overlay.open{display:block;}
    .vrp-drawer{position:fixed;right:0;top:0;bottom:0;width:min(560px,100vw);background:var(--inv-surface);border-left:1px solid var(--inv-border);box-shadow:var(--inv-shadow-md);display:flex;flex-direction:column;}
    .vrp-drawer-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:16px;border-bottom:1px solid var(--inv-border);}
    .vrp-drawer-head h3{margin:0;color:var(--inv-text);font-size:17px;font-weight:650;}.vrp-drawer-head p{margin:4px 0 0;color:var(--inv-muted);font-size:12.5px;font-weight:500;}
    .vrp-drawer-body{padding:16px;overflow-y:auto;display:grid;gap:14px;}
    .vrp-detail-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;}
    .vrp-detail{border:1px solid var(--inv-border);border-radius:8px;background:var(--inv-surface-soft);padding:11px;min-width:0;}.vrp-detail span{display:block;color:var(--inv-muted);font-size:11px;font-weight:750;text-transform:uppercase;letter-spacing:.035em;}.vrp-detail strong{display:block;margin-top:5px;color:var(--inv-text);font-size:13px;font-weight:650;overflow-wrap:anywhere;}
    .vrp-toast{position:fixed;right:20px;bottom:20px;z-index:9999;min-width:260px;max-width:420px;opacity:0;transform:translateY(8px);pointer-events:none;transition:all .18s ease;background:var(--inv-surface);color:var(--inv-text);border:1px solid var(--inv-border);border-radius:8px;box-shadow:0 16px 42px rgba(15,23,42,.18);padding:12px 14px;font-size:13px;font-weight:650;}.vrp-toast.show{opacity:1;transform:translateY(0);}.vrp-toast.bad{border-color:rgba(239,68,68,.38);}
    @media (max-width:1240px){.vrp-kpis{grid-template-columns:repeat(2,minmax(0,1fr));}.vrp-toolbar{grid-template-columns:repeat(3,minmax(0,1fr));}.vrp-record-head{display:none}.vrp-record{grid-template-columns:1fr;gap:10px}.vrp-value{text-align:left}.vrp-action-cell{justify-content:flex-start}}
    @media (max-width:760px){.vrp-head{display:grid}.vrp-actions{justify-content:flex-start}.vrp-kpis,.vrp-toolbar{grid-template-columns:1fr}.vrp-list-top{display:grid}.vrp-metrics{grid-template-columns:repeat(2,minmax(0,1fr))}.vrp-detail-grid{grid-template-columns:1fr}.vrp-drawer{width:100vw}.vrp-records{max-height:none}}
  </style>

  <header class="vrp-head">
    <div class="vrp-title-wrap">
      <span class="vrp-kicker"><i data-lucide="indian-rupee" width="14" height="14"></i> Inventory Reports</span>
      <h1 class="vrp-title">Valuation Report</h1>
      <p class="vrp-subtitle">Analyze inventory value by item and warehouse with costing method, value risk, and zero-cost alerts.</p>
    </div>
    <div class="vrp-actions">
      <button class="vrp-btn" type="button" data-refresh><i data-lucide="refresh-cw" width="14" height="14"></i> Refresh</button>
      <button class="vrp-btn" type="button" data-export><i data-lucide="download" width="14" height="14"></i> Export CSV</button>
      <button class="vrp-btn vrp-btn-primary" type="button" data-print><i data-lucide="printer" width="14" height="14"></i> Print</button>
    </div>
  </header>

  <section class="vrp-kpis">
    <article class="vrp-kpi"><div><small>Total Value</small><strong data-kpi-value>₹0</strong><span class="note">Filtered inventory value</span></div><span class="vrp-icon blue"><i data-lucide="indian-rupee" width="19" height="19"></i></span></article>
    <article class="vrp-kpi"><div><small>Valued Items</small><strong data-kpi-items>0</strong><span class="note">Unique item count</span></div><span class="vrp-icon green"><i data-lucide="package-check" width="19" height="19"></i></span></article>
    <article class="vrp-kpi"><div><small>Avg Unit Cost</small><strong data-kpi-cost>₹0</strong><span class="note">Weighted view</span></div><span class="vrp-icon amber"><i data-lucide="scale" width="19" height="19"></i></span></article>
    <article class="vrp-kpi"><div><small>Cost Alerts</small><strong data-kpi-alerts>0</strong><span class="note">Zero cost / variance</span></div><span class="vrp-icon red"><i data-lucide="alert-circle" width="19" height="19"></i></span></article>
  </section>

  <article class="vrp-card">
    <div class="vrp-toolbar">
      <select class="vrp-select" data-filter-branch><option value="0">Branch unavailable</option></select>
      <select class="vrp-select" data-filter-warehouse><option value="0">All warehouses</option></select>
      <select class="vrp-select" data-filter-category><option value="0">All categories</option></select>
      <select class="vrp-select" data-filter-status><option value="all">All valuation status</option><option value="valued">Valued</option><option value="zero_cost">Zero cost</option><option value="variance">Cost variance</option><option value="no_stock">No stock</option></select>
      
      <input class="vrp-input" data-search placeholder="Search report records...">
      <button class="vrp-btn" type="button" data-clear>Clear</button>
    </div>
  </article>

  <article class="vrp-card">
    <div class="vrp-list-top">
      <div><h2 class="vrp-card-title">Report records</h2><p class="vrp-card-subtitle">Full-width records with vertical scrolling and drawer-based details.</p></div>
      <span class="vrp-row-count" data-row-count>0 rows</span>
    </div>
    <div class="vrp-record-head"><span>Item</span><span>Warehouse</span><span>Quantity & cost</span><span>Value</span><span>Status</span><span></span></div>
    <div class="vrp-records" data-records><div class="vrp-empty">Loading report...</div></div>
  </article>

  <div class="vrp-drawer-overlay" data-overlay>
    <aside class="vrp-drawer" role="dialog" aria-modal="true">
      <div class="vrp-drawer-head"><div><h3 data-drawer-title>Report detail</h3><p data-drawer-subtitle>Selected record</p></div><button class="vrp-btn vrp-icon-btn" type="button" data-close><i data-lucide="x" width="15" height="15"></i></button></div>
      <div class="vrp-drawer-body" data-drawer-body></div>
    </aside>
  </div>
  <div class="vrp-toast" data-toast></div>

  <script>
  (function(){
    var root = document.getElementById('inventoryValuationReportPage');
    if(!root || root.dataset.ready === '1'){ return; }
    root.dataset.ready = '1';
    var REPORT_URL = <?= json_encode($reportUrl) ?>;
    var state = { rows: [], dropdowns: {}, loadedDropdowns: false };
    function q(sel){ return root.querySelector(sel); }
    function qa(sel){ return Array.prototype.slice.call(root.querySelectorAll(sel)); }
    function esc(v){ return String(v == null ? '' : v).replace(/[&<>"']/g,function(m){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m];}); }
    function num(v){ var n = Number(v || 0); return Number.isFinite(n) ? n : 0; }
    function fmtQty(v){ var n=num(v); return n.toLocaleString('en-IN',{maximumFractionDigits:2}); }
    function fmtMoney(v){ return '₹' + num(v).toLocaleString('en-IN',{maximumFractionDigits:0}); }
    function label(v){ return String(v || '').replace(/_/g,' ').replace(/\b\w/g,function(c){return c.toUpperCase();}); }
    function toast(msg,bad){ var el=q('[data-toast]'); if(!el) return; el.textContent=msg; el.classList.toggle('bad',!!bad); el.classList.add('show'); window.clearTimeout(el._t); el._t=window.setTimeout(function(){el.classList.remove('show');},2400); }
    function requestJson(url){ return fetch(url,{headers:{'X-Requested-With':'XMLHttpRequest'},credentials:'same-origin'}).then(function(res){ return res.json().catch(function(){return {};}).then(function(json){ if(!res.ok || json.success === false) throw new Error(json.message || 'Request failed'); return json; }); }); }
    function option(value,text){ return '<option value="'+esc(value)+'">'+esc(text)+'</option>'; }
    function fillSelect(sel, rows, valueKey, textFn, allLabel){ var el=q(sel); if(!el || state.loadedDropdowns) return; var html=option('0',allLabel); (rows||[]).forEach(function(r){ html += option(r[valueKey], textFn(r)); }); el.innerHTML=html; }
    function populateDropdowns(dropdowns){ state.dropdowns = dropdowns || {}; fillSelect('[data-filter-branch]', state.dropdowns.branches || [], 'id', function(r){return r.branch_name || ('Branch #'+r.id);}, 'Branch unavailable'); fillSelect('[data-filter-warehouse]', state.dropdowns.warehouses || [], 'id', function(r){return (r.warehouse_code ? r.warehouse_code+' — ' : '') + (r.warehouse_name || 'Warehouse');}, 'All warehouses'); fillSelect('[data-filter-category]', state.dropdowns.categories || [], 'id', function(r){return r.category_name || 'Category';}, 'All categories'); state.loadedDropdowns = true; }
    function params(){ var p=new URLSearchParams(); var branch=q('[data-filter-branch]'), wh=q('[data-filter-warehouse]'), cat=q('[data-filter-category]'), status=q('[data-filter-status]'), item=q('[data-filter-item]'), from=q('[data-date-from]'), to=q('[data-date-to]'), search=q('[data-search]'); if(branch) p.set('stock_branch_id', branch.value||0); if(wh) p.set('warehouse_id', wh.value||0); if(cat) p.set('category_id', cat.value||0); if(status) p.set('status', status.value||'all'); if(item) p.set('item_id', item.value||0); if(from && from.value) p.set('date_from', from.value); if(to && to.value) p.set('date_to', to.value); if(search && search.value.trim()) p.set('search', search.value.trim()); return p.toString(); }
    function detail(labelText,value){ return '<div class="vrp-detail"><span>'+esc(labelText)+'</span><strong>'+esc(value == null || value === '' ? '—' : value)+'</strong></div>'; }
    function renderKpis(s){ q('[data-kpi-value]').textContent=fmtMoney(s.total_inventory_value); q('[data-kpi-items]').textContent=fmtQty(s.valued_items); q('[data-kpi-cost]').textContent=fmtMoney(s.average_unit_cost); q('[data-kpi-alerts]').textContent=fmtQty(num(s.zero_cost_alerts)+num(s.variance_alerts)); }
    function renderRow(r,idx){ var status=r.valuation_status||'valued'; return '<div class="vrp-record"><div><div class="vrp-item-title">'+esc(r.item_name)+'</div><div class="vrp-item-sub">'+esc(r.item_code||r.sku||'')+'</div></div><div><div class="vrp-muted">'+esc(r.warehouse_name||'Warehouse')+'</div><div class="vrp-item-sub">'+esc(r.category_name||'Uncategorized')+'</div></div><div class="vrp-metrics"><div class="vrp-metric"><span>Qty</span><strong>'+fmtQty(r.quantity_on_hand)+'</strong></div><div class="vrp-metric"><span>Avg cost</span><strong>'+fmtMoney(r.average_cost)+'</strong></div><div class="vrp-metric"><span>Reserved</span><strong>'+fmtQty(r.reserved_quantity)+'</strong></div></div><div class="vrp-value">'+fmtMoney(r.stock_value)+'</div><div><span class="vrp-badge '+esc(status)+'">'+esc(r.valuation_status_label||label(status))+'</span></div><div class="vrp-action-cell"><button class="vrp-btn vrp-icon-btn" type="button" data-open="'+idx+'"><i data-lucide="panel-right-open" width="15" height="15"></i></button></div></div>'; }
    function openDrawer(r){ var overlay=q('[data-overlay]'); q('[data-drawer-title]').textContent=r.item_name||'Valuation detail'; q('[data-drawer-subtitle]').textContent=(r.warehouse_name||'Warehouse')+' • '+(r.valuation_method||'weighted_average'); q('[data-drawer-body]').innerHTML='<div class="vrp-detail-grid">'+detail('Stock value',fmtMoney(r.stock_value))+detail('Quantity on hand',fmtQty(r.quantity_on_hand))+detail('Available quantity',fmtQty(r.available_quantity))+detail('Reserved quantity',fmtQty(r.reserved_quantity))+detail('Average cost',fmtMoney(r.average_cost))+detail('Standard cost',fmtMoney(r.standard_cost))+detail('Valuation method',label(r.valuation_method))+detail('Last movement',r.last_movement_at||'—')+'</div>'; overlay.classList.add('open'); if(window.lucide) window.lucide.createIcons(); }
    function exportCsv(){ var cols=['Item Code','Item Name','Warehouse','Category','Quantity','Average Cost','Stock Value','Method','Status']; var lines=[cols.join(',')]; state.rows.forEach(function(r){ lines.push([r.item_code,r.item_name,r.warehouse_name,r.category_name,r.quantity_on_hand,r.average_cost,r.stock_value,r.valuation_method,r.valuation_status_label].map(function(v){return '"'+String(v == null ? '' : v).replace(/"/g,'""')+'"';}).join(',')); }); var blob=new Blob([lines.join('\n')],{type:'text/csv'}); var a=document.createElement('a'); a.href=URL.createObjectURL(blob); a.download='valuation-report.csv'; a.click(); URL.revokeObjectURL(a.href); toast('CSV exported.'); }
    function render(data){ state.rows = data.rows || []; populateDropdowns(data.dropdowns || {}); renderKpis(data.summary || {}, data.meta || {}); var records=q('[data-records]'); var count=q('[data-row-count]'); if(count) count.textContent = state.rows.length + ' rows'; if(!records) return; if(!state.rows.length){ records.innerHTML='<div class="vrp-empty">No report records found for the selected filters.</div>'; return; } records.innerHTML = state.rows.map(renderRow).join(''); records.querySelectorAll('[data-open]').forEach(function(btn){ btn.addEventListener('click', function(){ var idx=parseInt(this.getAttribute('data-open'),10); openDrawer(state.rows[idx]); }); }); if(window.lucide) window.lucide.createIcons(); }
    function load(){ var records=q('[data-records]'); if(records) records.innerHTML='<div class="vrp-empty">Loading report...</div>'; var url=REPORT_URL; var query=params(); if(query) url += '?' + query; requestJson(url).then(function(json){ render(json.data || json); }).catch(function(err){ if(records) records.innerHTML='<div class="vrp-empty">'+esc(err.message || 'Unable to load report.')+'</div>'; toast(err.message || 'Unable to load report.', true); }); }
    function clearFilters(){ qa('select').forEach(function(el){ el.selectedIndex=0; }); qa('input').forEach(function(el){ el.value=''; }); load(); }
    var close=q('[data-close]'), overlay=q('[data-overlay]'); if(close) close.addEventListener('click', function(){ overlay.classList.remove('open'); }); if(overlay) overlay.addEventListener('click', function(e){ if(e.target===overlay) overlay.classList.remove('open'); });
    qa('select,input').forEach(function(el){ var t; el.addEventListener(el.tagName === 'INPUT' && el.type !== 'date' ? 'input' : 'change', function(){ window.clearTimeout(t); t=window.setTimeout(load, el.tagName === 'INPUT' && el.type !== 'date' ? 260 : 0); }); });
    var refresh=q('[data-refresh]'), clear=q('[data-clear]'), print=q('[data-print]'), exportBtn=q('[data-export]'); if(refresh) refresh.addEventListener('click', function(){ load(); toast('Report refreshed.'); }); if(clear) clear.addEventListener('click', clearFilters); if(print) print.addEventListener('click', function(){ window.print(); }); if(exportBtn) exportBtn.addEventListener('click', exportCsv);
    load(); if(window.lucide) window.lucide.createIcons();
  }());
  </script>
</section>
