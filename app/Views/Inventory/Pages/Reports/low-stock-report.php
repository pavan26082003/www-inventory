<?php
$reportUrl = site_url('api/v1/inventory/reports/low-stock-report');
?>
<section class="inv-lv-page inv-report-clean-page lsr-page" id="inventoryLowStockReportPage" data-page="lsr">
  <style>
    .lsr-page{gap:16px;overflow-x:hidden;min-width:0;}
    .lsr-head{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;flex-wrap:wrap;}
    .lsr-title-wrap{min-width:0;}
    .lsr-kicker{display:inline-flex;align-items:center;gap:7px;width:max-content;padding:5px 9px;border:1px solid var(--inv-border);border-radius:999px;background:var(--inv-surface);color:var(--inv-muted);font-size:12px;font-weight:650;margin-bottom:8px;}
    .lsr-title{margin:0;font-size:24px;line-height:1.12;font-weight:650;letter-spacing:-.03em;color:var(--inv-text);}
    .lsr-subtitle{margin:7px 0 0;color:var(--inv-muted);font-size:13px;line-height:1.55;font-weight:500;max-width:820px;}
    .lsr-actions{display:flex;align-items:center;justify-content:flex-end;flex-wrap:wrap;gap:8px;}
    .lsr-btn{height:38px;border:1px solid var(--inv-border);border-radius:7px;background:var(--inv-surface);color:var(--inv-text);display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:0 12px;font-size:13px;font-weight:650;cursor:pointer;transition:all .16s ease;white-space:nowrap;text-decoration:none;}
    .lsr-btn:hover{background:var(--inv-surface-soft);border-color:var(--inv-border-strong);}
    .lsr-btn-primary{background:var(--inv-primary);border-color:var(--inv-primary);color:var(--inv-surface);}
    .lsr-icon-btn{width:34px;height:34px;padding:0;border-radius:7px;}
    .lsr-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;align-items:stretch;}
    .lsr-kpi{min-width:0;min-height:118px;background:var(--inv-surface);border:1px solid var(--inv-border);border-radius:8px;box-shadow:var(--inv-shadow-sm);padding:15px;display:flex;align-items:flex-start;justify-content:space-between;gap:12px;overflow:hidden;height:100%;}
    .lsr-kpi small{display:block;color:var(--inv-muted);font-size:11px;line-height:1.2;text-transform:uppercase;letter-spacing:.035em;font-weight:750;}
    .lsr-kpi strong{display:block;margin-top:11px;color:var(--inv-text);font-size:25px;line-height:1;font-weight:650;letter-spacing:-.035em;}
    .lsr-kpi span.note{display:block;margin-top:9px;color:var(--inv-muted);font-size:12px;font-weight:500;}
    .lsr-icon{width:38px;height:38px;border-radius:8px;display:grid;place-items:center;flex:0 0 auto;background:var(--inv-slate-soft);color:var(--inv-slate);border:1px solid var(--inv-border);}
    .lsr-icon.blue{background:var(--inv-blue-soft);color:var(--inv-blue);border-color:transparent;}.lsr-icon.green{background:var(--inv-emerald-soft);color:var(--inv-emerald);border-color:transparent;}.lsr-icon.amber{background:var(--inv-amber-soft);color:var(--inv-amber);border-color:transparent;}.lsr-icon.red{background:var(--inv-red-soft);color:var(--inv-red);border-color:transparent;}.lsr-icon.violet{background:var(--inv-violet-soft);color:var(--inv-violet);border-color:transparent;}.lsr-icon.cyan{background:var(--inv-cyan-soft);color:var(--inv-cyan);border-color:transparent;}
    .lsr-card{min-width:0;background:var(--inv-surface);border:1px solid var(--inv-border);border-radius:8px;box-shadow:var(--inv-shadow-sm);overflow:hidden;}
    .lsr-toolbar{padding:12px 16px;background:var(--inv-surface-soft);display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px;align-items:center;}
    .lsr-input,.lsr-select{width:100%;min-height:38px;border:1px solid var(--inv-control-border);border-radius:7px;background:var(--inv-surface);color:var(--inv-text);padding:8px 10px;outline:0;font-size:13px;font-weight:550;min-width:0;}
    .lsr-input:focus,.lsr-select:focus{border-color:var(--inv-blue);box-shadow:0 0 0 3px var(--inv-blue-soft);}
    .lsr-list-top{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:14px 16px;border-bottom:1px solid var(--inv-border);}
    .lsr-card-title{margin:0;color:var(--inv-text);font-size:15px;font-weight:650;letter-spacing:-.015em;}
    .lsr-card-subtitle{margin:4px 0 0;color:var(--inv-muted);font-size:12.5px;font-weight:500;line-height:1.4;}
    .lsr-row-count{display:inline-flex;align-items:center;justify-content:center;min-height:26px;border-radius:7px;background:var(--inv-slate-soft);color:var(--inv-slate);font-size:12px;font-weight:700;padding:5px 9px;white-space:nowrap;}
    .lsr-record-head,.lsr-record{display:grid;grid-template-columns:minmax(210px,1.25fr) minmax(140px,.75fr) minmax(250px,1.4fr) minmax(105px,.5fr) minmax(115px,.55fr) 38px;gap:12px;align-items:center;}
    .lsr-record-head{padding:10px 16px;background:var(--inv-surface-soft);border-bottom:1px solid var(--inv-border);color:var(--inv-muted);font-size:11px;font-weight:750;text-transform:uppercase;letter-spacing:.045em;}
    .lsr-records{display:grid;max-height:620px;overflow-y:auto;overflow-x:hidden;scrollbar-width:thin;}
    .lsr-record{padding:13px 16px;border-bottom:1px solid var(--inv-border);background:var(--inv-surface);min-width:0;}
    .lsr-record:hover{background:var(--inv-surface-soft);}
    .lsr-record:last-child{border-bottom:0;}
    .lsr-item-title{color:var(--inv-text);font-weight:700;font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;min-width:0;}
    .lsr-item-sub{margin-top:4px;color:var(--inv-muted);font-size:11.5px;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;min-width:0;}
    .lsr-muted{color:var(--inv-muted);font-size:12px;font-weight:550;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
    .lsr-metrics{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;min-width:0;}
    .lsr-metric{border:1px solid var(--inv-border);border-radius:7px;background:var(--inv-surface-soft);padding:8px;min-width:0;}
    .lsr-metric span{display:block;color:var(--inv-muted);font-size:10.5px;font-weight:750;text-transform:uppercase;letter-spacing:.035em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .lsr-metric strong{display:block;margin-top:4px;color:var(--inv-text);font-size:12.5px;font-weight:700;font-variant-numeric:tabular-nums;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .lsr-value{text-align:right;color:var(--inv-text);font-weight:750;font-variant-numeric:tabular-nums;font-size:13px;}
    .lsr-badge{display:inline-flex;align-items:center;justify-content:center;gap:5px;min-height:24px;padding:4px 8px;border-radius:7px;font-size:11.5px;font-weight:700;white-space:nowrap;width:max-content;max-width:100%;}
    .lsr-badge.healthy,.lsr-badge.valued,.lsr-badge.received,.lsr-badge.approved,.lsr-badge.increase{background:var(--inv-emerald-soft);color:var(--inv-emerald);}.lsr-badge.low,.lsr-badge.pending,.lsr-badge.pending_approval,.lsr-badge.dispatched,.lsr-badge.variance,.lsr-badge.mixed{background:var(--inv-amber-soft);color:var(--inv-amber);}.lsr-badge.critical,.lsr-badge.out_of_stock,.lsr-badge.zero_cost,.lsr-badge.cancelled,.lsr-badge.rejected,.lsr-badge.decrease{background:var(--inv-red-soft);color:var(--inv-red);}.lsr-badge.rule_missing,.lsr-badge.no_stock,.lsr-badge.draft{background:var(--inv-slate-soft);color:var(--inv-slate);}.lsr-badge.loading{background:var(--inv-blue-soft);color:var(--inv-blue);}
    .lsr-action-cell{display:flex;justify-content:center;align-items:center;}
    .lsr-empty{padding:30px 20px;text-align:center;color:var(--inv-muted);font-size:13px;font-weight:600;}
    .lsr-drawer-overlay{position:fixed;inset:0;z-index:1600;background:rgba(16,24,40,.45);display:none;}
    .lsr-drawer-overlay.open{display:block;}
    .lsr-drawer{position:fixed;right:0;top:0;bottom:0;width:min(560px,100vw);background:var(--inv-surface);border-left:1px solid var(--inv-border);box-shadow:var(--inv-shadow-md);display:flex;flex-direction:column;}
    .lsr-drawer-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:16px;border-bottom:1px solid var(--inv-border);}
    .lsr-drawer-head h3{margin:0;color:var(--inv-text);font-size:17px;font-weight:650;}.lsr-drawer-head p{margin:4px 0 0;color:var(--inv-muted);font-size:12.5px;font-weight:500;}
    .lsr-drawer-body{padding:16px;overflow-y:auto;display:grid;gap:14px;}
    .lsr-detail-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;}
    .lsr-detail{border:1px solid var(--inv-border);border-radius:8px;background:var(--inv-surface-soft);padding:11px;min-width:0;}.lsr-detail span{display:block;color:var(--inv-muted);font-size:11px;font-weight:750;text-transform:uppercase;letter-spacing:.035em;}.lsr-detail strong{display:block;margin-top:5px;color:var(--inv-text);font-size:13px;font-weight:650;overflow-wrap:anywhere;}
    .lsr-toast{position:fixed;right:20px;bottom:20px;z-index:9999;min-width:260px;max-width:420px;opacity:0;transform:translateY(8px);pointer-events:none;transition:all .18s ease;background:var(--inv-surface);color:var(--inv-text);border:1px solid var(--inv-border);border-radius:8px;box-shadow:0 16px 42px rgba(15,23,42,.18);padding:12px 14px;font-size:13px;font-weight:650;}.lsr-toast.show{opacity:1;transform:translateY(0);}.lsr-toast.bad{border-color:rgba(239,68,68,.38);}
    @media (max-width:1240px){.lsr-kpis{grid-template-columns:repeat(2,minmax(0,1fr));}.lsr-toolbar{grid-template-columns:repeat(3,minmax(0,1fr));}.lsr-record-head{display:none}.lsr-record{grid-template-columns:1fr;gap:10px}.lsr-value{text-align:left}.lsr-action-cell{justify-content:flex-start}}
    @media (max-width:760px){.lsr-head{display:grid}.lsr-actions{justify-content:flex-start}.lsr-kpis,.lsr-toolbar{grid-template-columns:1fr}.lsr-list-top{display:grid}.lsr-metrics{grid-template-columns:repeat(2,minmax(0,1fr))}.lsr-detail-grid{grid-template-columns:1fr}.lsr-drawer{width:100vw}.lsr-records{max-height:none}}
  </style>

  <header class="lsr-head">
    <div class="lsr-title-wrap">
      <span class="lsr-kicker"><i data-lucide="alert-triangle" width="14" height="14"></i> Inventory Reports</span>
      <h1 class="lsr-title">Low Stock Report</h1>
      <p class="lsr-subtitle">Review low, critical, out-of-stock, and missing-rule items with reorder quantities and purchase value impact.</p>
    </div>
    <div class="lsr-actions">
      <button class="lsr-btn" type="button" data-refresh><i data-lucide="refresh-cw" width="14" height="14"></i> Refresh</button>
      <button class="lsr-btn" type="button" data-export><i data-lucide="download" width="14" height="14"></i> Export CSV</button>
      <button class="lsr-btn lsr-btn-primary" type="button" data-print><i data-lucide="printer" width="14" height="14"></i> Print</button>
    </div>
  </header>

  <section class="lsr-kpis">
    <article class="lsr-kpi"><div><small>Alert Items</small><strong data-kpi-alerts>0</strong><span class="note">Low / critical / missing rules</span></div><span class="lsr-icon red"><i data-lucide="alert-triangle" width="19" height="19"></i></span></article>
    <article class="lsr-kpi"><div><small>Critical + Out</small><strong data-kpi-critical>0</strong><span class="note">Immediate attention</span></div><span class="lsr-icon amber"><i data-lucide="siren" width="19" height="19"></i></span></article>
    <article class="lsr-kpi"><div><small>Suggested Qty</small><strong data-kpi-suggested>0</strong><span class="note">Based on reorder rules</span></div><span class="lsr-icon blue"><i data-lucide="shopping-cart" width="19" height="19"></i></span></article>
    <article class="lsr-kpi"><div><small>Purchase Value</small><strong data-kpi-value>₹0</strong><span class="note">Estimated reorder cost</span></div><span class="lsr-icon green"><i data-lucide="indian-rupee" width="19" height="19"></i></span></article>
  </section>

  <article class="lsr-card">
    <div class="lsr-toolbar">
      <select class="lsr-select" data-filter-branch><option value="0">Branch unavailable</option></select>
      <select class="lsr-select" data-filter-warehouse><option value="0">All warehouses</option></select>
      <select class="lsr-select" data-filter-category><option value="0">All categories</option></select>
      <select class="lsr-select" data-filter-status><option value="all">All alert status</option><option value="low">Low</option><option value="critical">Critical</option><option value="out_of_stock">Out of stock</option><option value="rule_missing">Rule missing</option></select>
      
      <input class="lsr-input" data-search placeholder="Search report records...">
      <button class="lsr-btn" type="button" data-clear>Clear</button>
    </div>
  </article>

  <article class="lsr-card">
    <div class="lsr-list-top">
      <div><h2 class="lsr-card-title">Report records</h2><p class="lsr-card-subtitle">Full-width records with vertical scrolling and drawer-based details.</p></div>
      <span class="lsr-row-count" data-row-count>0 rows</span>
    </div>
    <div class="lsr-record-head"><span>Item</span><span>Category</span><span>Stock posture</span><span>Suggested</span><span>Status</span><span></span></div>
    <div class="lsr-records" data-records><div class="lsr-empty">Loading report...</div></div>
  </article>

  <div class="lsr-drawer-overlay" data-overlay>
    <aside class="lsr-drawer" role="dialog" aria-modal="true">
      <div class="lsr-drawer-head"><div><h3 data-drawer-title>Report detail</h3><p data-drawer-subtitle>Selected record</p></div><button class="lsr-btn lsr-icon-btn" type="button" data-close><i data-lucide="x" width="15" height="15"></i></button></div>
      <div class="lsr-drawer-body" data-drawer-body></div>
    </aside>
  </div>
  <div class="lsr-toast" data-toast></div>

  <script>
  (function(){
    var root = document.getElementById('inventoryLowStockReportPage');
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
    function detail(labelText,value){ return '<div class="lsr-detail"><span>'+esc(labelText)+'</span><strong>'+esc(value == null || value === '' ? '—' : value)+'</strong></div>'; }
    function renderKpis(s){ q('[data-kpi-alerts]').textContent=fmtQty(s.alert_items); q('[data-kpi-critical]').textContent=fmtQty(num(s.critical_items)+num(s.out_of_stock_items)); q('[data-kpi-suggested]').textContent=fmtQty(s.suggested_order_qty); q('[data-kpi-value]').textContent=fmtMoney(s.estimated_purchase_value); }
    function renderRow(r,idx){ var status=r.stock_status||'rule_missing'; return '<div class="lsr-record"><div><div class="lsr-item-title">'+esc(r.item_name)+'</div><div class="lsr-item-sub">'+esc(r.item_code||r.sku||'')+'</div></div><div><div class="lsr-muted">'+esc(r.category_name||'Uncategorized')+'</div><div class="lsr-item-sub">'+esc(r.unit_code||'')+'</div></div><div class="lsr-metrics"><div class="lsr-metric"><span>Available</span><strong>'+fmtQty(r.available_quantity)+'</strong></div><div class="lsr-metric"><span>Reorder</span><strong>'+fmtQty(r.reorder_level)+'</strong></div><div class="lsr-metric"><span>Reserved</span><strong>'+fmtQty(r.reserved_quantity)+'</strong></div></div><div class="lsr-value">'+fmtQty(r.suggested_qty)+'</div><div><span class="lsr-badge '+esc(status)+'">'+esc(r.stock_status_label||label(status))+'</span></div><div class="lsr-action-cell"><button class="lsr-btn lsr-icon-btn" type="button" data-open="'+idx+'"><i data-lucide="panel-right-open" width="15" height="15"></i></button></div></div>'; }
    function openDrawer(r){ var overlay=q('[data-overlay]'); q('[data-drawer-title]').textContent=r.item_name||'Low stock detail'; q('[data-drawer-subtitle]').textContent=(r.item_code||'')+' • '+(r.category_name||'Uncategorized'); q('[data-drawer-body]').innerHTML='<div class="lsr-detail-grid">'+detail('Available quantity',fmtQty(r.available_quantity))+detail('Reserved quantity',fmtQty(r.reserved_quantity))+detail('Reorder level',fmtQty(r.reorder_level))+detail('Minimum quantity',fmtQty(r.minimum_qty))+detail('Suggested order qty',fmtQty(r.suggested_qty))+detail('Estimated value',fmtMoney(r.estimated_purchase_value))+detail('Priority',r.priority_label||'—')+detail('Last movement',r.last_movement_at||'—')+'</div>'; overlay.classList.add('open'); if(window.lucide) window.lucide.createIcons(); }
    function exportCsv(){ var cols=['Item Code','Item Name','Category','Available','Reorder Level','Suggested Qty','Estimated Value','Status']; var lines=[cols.join(',')]; state.rows.forEach(function(r){ lines.push([r.item_code,r.item_name,r.category_name,r.available_quantity,r.reorder_level,r.suggested_qty,r.estimated_purchase_value,r.stock_status_label].map(function(v){return '"'+String(v == null ? '' : v).replace(/"/g,'""')+'"';}).join(',')); }); var blob=new Blob([lines.join('\n')],{type:'text/csv'}); var a=document.createElement('a'); a.href=URL.createObjectURL(blob); a.download='low-stock-report.csv'; a.click(); URL.revokeObjectURL(a.href); toast('CSV exported.'); }
    function render(data){ state.rows = data.rows || []; populateDropdowns(data.dropdowns || {}); renderKpis(data.summary || {}, data.meta || {}); var records=q('[data-records]'); var count=q('[data-row-count]'); if(count) count.textContent = state.rows.length + ' rows'; if(!records) return; if(!state.rows.length){ records.innerHTML='<div class="lsr-empty">No report records found for the selected filters.</div>'; return; } records.innerHTML = state.rows.map(renderRow).join(''); records.querySelectorAll('[data-open]').forEach(function(btn){ btn.addEventListener('click', function(){ var idx=parseInt(this.getAttribute('data-open'),10); openDrawer(state.rows[idx]); }); }); if(window.lucide) window.lucide.createIcons(); }
    function load(){ var records=q('[data-records]'); if(records) records.innerHTML='<div class="lsr-empty">Loading report...</div>'; var url=REPORT_URL; var query=params(); if(query) url += '?' + query; requestJson(url).then(function(json){ render(json.data || json); }).catch(function(err){ if(records) records.innerHTML='<div class="lsr-empty">'+esc(err.message || 'Unable to load report.')+'</div>'; toast(err.message || 'Unable to load report.', true); }); }
    function clearFilters(){ qa('select').forEach(function(el){ el.selectedIndex=0; }); qa('input').forEach(function(el){ el.value=''; }); load(); }
    var close=q('[data-close]'), overlay=q('[data-overlay]'); if(close) close.addEventListener('click', function(){ overlay.classList.remove('open'); }); if(overlay) overlay.addEventListener('click', function(e){ if(e.target===overlay) overlay.classList.remove('open'); });
    qa('select,input').forEach(function(el){ var t; el.addEventListener(el.tagName === 'INPUT' && el.type !== 'date' ? 'input' : 'change', function(){ window.clearTimeout(t); t=window.setTimeout(load, el.tagName === 'INPUT' && el.type !== 'date' ? 260 : 0); }); });
    var refresh=q('[data-refresh]'), clear=q('[data-clear]'), print=q('[data-print]'), exportBtn=q('[data-export]'); if(refresh) refresh.addEventListener('click', function(){ load(); toast('Report refreshed.'); }); if(clear) clear.addEventListener('click', clearFilters); if(print) print.addEventListener('click', function(){ window.print(); }); if(exportBtn) exportBtn.addEventListener('click', exportCsv);
    load(); if(window.lucide) window.lucide.createIcons();
  }());
  </script>
</section>
