<?php
$reportUrl = site_url('api/v1/inventory/reports/stock-summary');
?>
<section class="inv-lv-page inv-report-page stock-summary-report-page" id="inventoryStockSummaryReportPage" data-page="stock-summary">
  <style>
    .stock-summary-report-page{gap:16px;overflow-x:hidden;}
    .ssr-head{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;flex-wrap:wrap;}
    .ssr-title-wrap{min-width:0;}
    .ssr-kicker{display:inline-flex;align-items:center;gap:7px;width:max-content;padding:5px 9px;border:1px solid var(--inv-border);border-radius:999px;background:var(--inv-surface);color:var(--inv-muted);font-size:12px;font-weight:650;margin-bottom:8px;}
    .ssr-title{margin:0;font-size:24px;line-height:1.12;font-weight:650;letter-spacing:-.03em;color:var(--inv-text);}
    .ssr-subtitle{margin:7px 0 0;color:var(--inv-muted);font-size:13px;line-height:1.55;font-weight:500;max-width:780px;}
    .ssr-actions{display:flex;align-items:center;justify-content:flex-end;flex-wrap:wrap;gap:8px;}
    .ssr-btn{height:38px;border:1px solid var(--inv-border);border-radius:7px;background:var(--inv-surface);color:var(--inv-text);display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:0 12px;font-size:13px;font-weight:650;cursor:pointer;transition:all .16s ease;white-space:nowrap;text-decoration:none;}
    .ssr-btn:hover{background:var(--inv-surface-soft);border-color:var(--inv-border-strong);}
    .ssr-btn-primary{background:var(--inv-primary);border-color:var(--inv-primary);color:var(--inv-surface);}
    .ssr-icon-btn{width:34px;height:34px;padding:0;border-radius:7px;}
    .ssr-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;align-items:stretch;}
    .ssr-kpi{min-width:0;min-height:122px;background:var(--inv-surface);border:1px solid var(--inv-border);border-radius:8px;box-shadow:var(--inv-shadow-sm);padding:15px;display:flex;align-items:flex-start;justify-content:space-between;gap:12px;overflow:hidden;height:100%;}
    .ssr-kpi small{display:block;color:var(--inv-muted);font-size:11px;line-height:1.2;text-transform:uppercase;letter-spacing:.035em;font-weight:750;}
    .ssr-kpi strong{display:block;margin-top:11px;color:var(--inv-text);font-size:25px;line-height:1;font-weight:650;letter-spacing:-.035em;}
    .ssr-kpi span.note{display:block;margin-top:9px;color:var(--inv-muted);font-size:12px;font-weight:500;}
    .ssr-icon{width:38px;height:38px;border-radius:8px;display:grid;place-items:center;flex:0 0 auto;background:var(--inv-slate-soft);color:var(--inv-slate);border:1px solid var(--inv-border);}
    .ssr-icon.blue{background:var(--inv-blue-soft);color:var(--inv-blue);border-color:transparent;}.ssr-icon.green{background:var(--inv-emerald-soft);color:var(--inv-emerald);border-color:transparent;}.ssr-icon.amber{background:var(--inv-amber-soft);color:var(--inv-amber);border-color:transparent;}.ssr-icon.red{background:var(--inv-red-soft);color:var(--inv-red);border-color:transparent;}.ssr-icon.violet{background:var(--inv-violet-soft);color:var(--inv-violet);border-color:transparent;}.ssr-icon.cyan{background:var(--inv-cyan-soft);color:var(--inv-cyan);border-color:transparent;}
    .ssr-card{min-width:0;background:var(--inv-surface);border:1px solid var(--inv-border);border-radius:8px;box-shadow:var(--inv-shadow-sm);overflow:hidden;}
    .ssr-card-head{padding:14px 16px;border-bottom:1px solid var(--inv-border);display:flex;align-items:flex-start;justify-content:space-between;gap:12px;}
    .ssr-card-title{margin:0;color:var(--inv-text);font-size:15px;font-weight:650;letter-spacing:-.015em;}
    .ssr-card-subtitle{margin:4px 0 0;color:var(--inv-muted);font-size:12.5px;font-weight:500;line-height:1.4;}
    .ssr-toolbar{padding:12px 16px;background:var(--inv-surface-soft);display:grid;grid-template-columns:minmax(150px,.72fr) minmax(150px,.85fr) minmax(150px,.72fr) minmax(130px,.62fr) minmax(220px,1.15fr) auto;gap:10px;align-items:center;}
    .ssr-input,.ssr-select{width:100%;min-height:38px;border:1px solid var(--inv-control-border);border-radius:7px;background:var(--inv-surface);color:var(--inv-text);padding:8px 10px;outline:0;font-size:13px;font-weight:550;min-width:0;}
    .ssr-input:focus,.ssr-select:focus{border-color:var(--inv-blue);box-shadow:0 0 0 3px var(--inv-blue-soft);}
    .ssr-insights{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;align-items:stretch;}
    .ssr-insight{display:flex;flex-direction:column;min-height:250px;height:100%;}
    .ssr-insight-body{padding:14px 16px;display:grid;gap:10px;max-height:190px;overflow-y:auto;scrollbar-width:thin;}
    .ssr-mini-row{border:1px solid var(--inv-border);border-radius:8px;background:var(--inv-surface-soft);padding:11px;display:grid;gap:8px;min-width:0;}
    .ssr-mini-main{display:flex;align-items:center;justify-content:space-between;gap:10px;min-width:0;}
    .ssr-mini-main strong{color:var(--inv-text);font-size:13px;font-weight:700;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;min-width:0;}
    .ssr-mini-main span{color:var(--inv-muted);font-size:12px;font-weight:650;white-space:nowrap;}
    .ssr-bar{height:8px;border-radius:999px;background:var(--inv-border);overflow:hidden;}
    .ssr-bar>i{display:block;height:100%;width:var(--pct,0%);background:var(--inv-primary);border-radius:inherit;}
    .ssr-badge{display:inline-flex;align-items:center;justify-content:center;gap:5px;min-height:24px;padding:4px 8px;border-radius:7px;font-size:11.5px;font-weight:700;white-space:nowrap;}
    .ssr-badge.healthy{background:var(--inv-emerald-soft);color:var(--inv-emerald);}.ssr-badge.low{background:var(--inv-amber-soft);color:var(--inv-amber);}.ssr-badge.critical,.ssr-badge.out_of_stock{background:var(--inv-red-soft);color:var(--inv-red);}.ssr-badge.rule_missing{background:var(--inv-slate-soft);color:var(--inv-slate);}.ssr-badge.loading{background:var(--inv-blue-soft);color:var(--inv-blue);}
    .ssr-list-card{width:100%;}
    .ssr-list-top{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:14px 16px;border-bottom:1px solid var(--inv-border);}
    .ssr-row-count{display:inline-flex;align-items:center;justify-content:center;min-height:26px;border-radius:7px;background:var(--inv-slate-soft);color:var(--inv-slate);font-size:12px;font-weight:700;padding:5px 9px;white-space:nowrap;}
    .ssr-record-head,.ssr-record{display:grid;grid-template-columns:minmax(210px,1.35fr) minmax(135px,.75fr) minmax(270px,1.55fr) minmax(115px,.62fr) minmax(108px,.55fr) 38px;gap:12px;align-items:center;}
    .ssr-record-head{padding:10px 16px;background:var(--inv-surface-soft);border-bottom:1px solid var(--inv-border);color:var(--inv-muted);font-size:11px;font-weight:750;text-transform:uppercase;letter-spacing:.045em;}
    .ssr-records{display:grid;max-height:560px;overflow-y:auto;scrollbar-width:thin;}
    .ssr-record{padding:13px 16px;border-bottom:1px solid var(--inv-border);background:var(--inv-surface);min-width:0;}
    .ssr-record:hover{background:var(--inv-surface-soft);}
    .ssr-record:last-child{border-bottom:0;}
    .ssr-item-title{color:var(--inv-text);font-weight:700;font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;min-width:0;}
    .ssr-item-sub{margin-top:4px;color:var(--inv-muted);font-size:11.5px;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;min-width:0;}
    .ssr-muted{color:var(--inv-muted);font-size:12px;font-weight:550;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
    .ssr-metrics{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;min-width:0;}
    .ssr-metric{border:1px solid var(--inv-border);border-radius:7px;background:var(--inv-surface-soft);padding:8px;min-width:0;}
    .ssr-metric span{display:block;color:var(--inv-muted);font-size:10.5px;font-weight:750;text-transform:uppercase;letter-spacing:.035em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .ssr-metric strong{display:block;margin-top:4px;color:var(--inv-text);font-size:12.5px;font-weight:700;font-variant-numeric:tabular-nums;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .ssr-value{text-align:right;color:var(--inv-text);font-weight:750;font-variant-numeric:tabular-nums;font-size:13px;}
    .ssr-action-cell{display:flex;justify-content:center;align-items:center;}
    .ssr-empty{padding:28px 20px;text-align:center;color:var(--inv-muted);font-size:13px;font-weight:600;}
    .ssr-drawer-overlay{position:fixed;inset:0;z-index:1600;background:rgba(16,24,40,.45);display:none;}
    .ssr-drawer-overlay.open{display:block;}
    .ssr-drawer{position:fixed;right:0;top:0;bottom:0;width:min(560px,100vw);background:var(--inv-surface);border-left:1px solid var(--inv-border);box-shadow:var(--inv-shadow-md);display:flex;flex-direction:column;}
    .ssr-drawer-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:16px;border-bottom:1px solid var(--inv-border);}
    .ssr-drawer-head h3{margin:0;color:var(--inv-text);font-size:17px;font-weight:650;}.ssr-drawer-head p{margin:4px 0 0;color:var(--inv-muted);font-size:12.5px;font-weight:500;}
    .ssr-drawer-body{padding:16px;overflow-y:auto;display:grid;gap:14px;}
    .ssr-detail-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;}
    .ssr-detail{border:1px solid var(--inv-border);border-radius:8px;background:var(--inv-surface-soft);padding:11px;min-width:0;}.ssr-detail span{display:block;color:var(--inv-muted);font-size:11px;font-weight:750;text-transform:uppercase;letter-spacing:.035em;}.ssr-detail strong{display:block;margin-top:5px;color:var(--inv-text);font-size:13px;font-weight:650;overflow-wrap:anywhere;}
    .ssr-toast{position:fixed;right:20px;bottom:20px;z-index:9999;min-width:260px;max-width:420px;opacity:0;transform:translateY(8px);pointer-events:none;transition:all .18s ease;background:var(--inv-surface);color:var(--inv-text);border:1px solid var(--inv-border);border-radius:8px;box-shadow:0 16px 42px rgba(15,23,42,.18);padding:12px 14px;font-size:13px;font-weight:650;}.ssr-toast.show{opacity:1;transform:translateY(0);}.ssr-toast.bad{border-color:rgba(239,68,68,.38);}
    @media (max-width:1240px){.ssr-kpis{grid-template-columns:repeat(2,minmax(0,1fr));}.ssr-toolbar{grid-template-columns:repeat(3,minmax(0,1fr));}.ssr-insights{grid-template-columns:1fr;}.ssr-insight{min-height:220px}.ssr-record-head{display:none}.ssr-record{grid-template-columns:minmax(220px,1.1fr) minmax(130px,.7fr) minmax(260px,1.2fr) minmax(110px,.55fr) 38px}.ssr-record .ssr-status-col{display:none}}
    @media (max-width:760px){.ssr-head{display:grid}.ssr-actions{justify-content:flex-start}.ssr-kpis,.ssr-toolbar{grid-template-columns:1fr}.ssr-list-top{display:grid}.ssr-record{grid-template-columns:1fr;gap:10px}.ssr-metrics{grid-template-columns:repeat(2,minmax(0,1fr))}.ssr-value{text-align:left}.ssr-action-cell{justify-content:flex-start}.ssr-detail-grid{grid-template-columns:1fr}.ssr-drawer{width:100vw}.ssr-insight-body,.ssr-records{max-height:none}}
  </style>

  <header class="ssr-head">
    <div class="ssr-title-wrap">
      <span class="ssr-kicker"><i data-lucide="bar-chart-3" width="14" height="14"></i> Reports</span>
      <h1 class="ssr-title">Stock Summary Report</h1>
      <p class="ssr-subtitle">A full-width inventory health view with item availability, valuation, reorder risk, and branch-safe stock visibility.</p>
    </div>
    <div class="ssr-actions">
      <button class="ssr-btn" type="button" data-refresh><i data-lucide="refresh-cw" width="14" height="14"></i> Refresh</button>
      <button class="ssr-btn" type="button" data-export><i data-lucide="download" width="14" height="14"></i> Export CSV</button>
      <button class="ssr-btn ssr-btn-primary" type="button" data-print><i data-lucide="printer" width="14" height="14"></i> Print</button>
    </div>
  </header>

  <section class="ssr-kpis">
    <article class="ssr-kpi"><div><small>Total Stock Value</small><strong data-kpi-value>₹0</strong><span class="note" data-kpi-scope>Branch unavailable</span></div><span class="ssr-icon blue"><i data-lucide="indian-rupee" width="19" height="19"></i></span></article>
    <article class="ssr-kpi"><div><small>Active SKUs</small><strong data-kpi-skus>0</strong><span class="note" data-kpi-stock-rows>0 stock rows</span></div><span class="ssr-icon green"><i data-lucide="package-check" width="19" height="19"></i></span></article>
    <article class="ssr-kpi"><div><small>Available Qty</small><strong data-kpi-available>0</strong><span class="note" data-kpi-reserved>0 reserved</span></div><span class="ssr-icon amber"><i data-lucide="warehouse" width="19" height="19"></i></span></article>
    <article class="ssr-kpi"><div><small>Attention</small><strong data-kpi-alerts>0</strong><span class="note" data-kpi-alert-note>Low / critical / rule missing</span></div><span class="ssr-icon red"><i data-lucide="alert-triangle" width="19" height="19"></i></span></article>
  </section>

  <article class="ssr-card">
    <div class="ssr-toolbar">
      <select class="ssr-select" data-filter-branch><option value="0">Branch unavailable</option></select>
      <select class="ssr-select" data-filter-warehouse><option value="0">All warehouses</option></select>
      <select class="ssr-select" data-filter-category><option value="0">All categories</option></select>
      <select class="ssr-select" data-filter-status><option value="all">All status</option></select>
      <input class="ssr-input" data-search placeholder="Search item, SKU, category...">
      <button class="ssr-btn" type="button" data-clear>Clear</button>
    </div>
  </article>

  <article class="ssr-card ssr-list-card">
    <div class="ssr-list-top">
      <div><h2 class="ssr-card-title">Item stock health</h2><p class="ssr-card-subtitle">Full-width stock health records with compact quantity metrics and clean vertical scrolling.</p></div>
      <span class="ssr-row-count" data-row-count>0 rows</span>
    </div>
    <div class="ssr-record-head"><span>Item</span><span>Category</span><span>Quantity posture</span><span>Value</span><span>Status</span><span></span></div>
    <div class="ssr-records" data-records><div class="ssr-empty">Loading stock summary...</div></div>
  </article>

  <div class="ssr-drawer-overlay" data-overlay>
    <aside class="ssr-drawer" role="dialog" aria-modal="true">
      <div class="ssr-drawer-head"><div><h3 data-drawer-title>Stock detail</h3><p data-drawer-subtitle>Item stock posture</p></div><button class="ssr-btn ssr-icon-btn" type="button" data-close><i data-lucide="x" width="15" height="15"></i></button></div>
      <div class="ssr-drawer-body" data-drawer-body></div>
    </aside>
  </div>

  <div class="ssr-toast" data-toast></div>

  <script>
    (function(){
      var root = document.getElementById('inventoryStockSummaryReportPage');
      if (!root || root.dataset.ready === '1') return;
      root.dataset.ready = '1';
      var reportUrl = <?= json_encode($reportUrl); ?>;
      var state = { rows: [], warehouseBreakdown: [], categoryBreakdown: [], lowRows: [], dropdowns: {}, summary: {}, meta: {}, filters: { stock_branch_id:'0', warehouse_id:'0', category_id:'0', status:'all', search:'' } };
      function qs(sel){ return root.querySelector(sel); }
      function qsa(sel){ return Array.prototype.slice.call(root.querySelectorAll(sel)); }
      function esc(v){ return String(v == null ? '' : v).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c];}); }
      function qty(v){ return Number(v || 0).toLocaleString(undefined,{maximumFractionDigits:2}); }
      function money(v){ return '₹' + Number(v || 0).toLocaleString('en-IN',{maximumFractionDigits:2}); }
      function pct(v,total){ if(!total || total <= 0) return 0; return Math.max(0, Math.min(100, (Number(v||0)/Number(total))*100)); }
      function toast(msg,tone){ var el=qs('[data-toast]'); if(!el) return; el.textContent=msg; el.className='ssr-toast show '+(tone||''); clearTimeout(toast.t); toast.t=setTimeout(function(){el.className='ssr-toast';},3200); }
      function withContext(url){ var p=new URLSearchParams(window.location.search || ''); p.set('page','stock-summary'); Object.keys(state.filters).forEach(function(k){ if(state.filters[k] !== undefined && state.filters[k] !== null && state.filters[k] !== '') p.set(k,state.filters[k]); }); return url+'?'+p.toString(); }
      function requestJson(url){ return fetch(url,{headers:{'X-Requested-With':'XMLHttpRequest'},credentials:'same-origin'}).then(function(res){ return res.json().catch(function(){return {};}).then(function(json){ if(!res.ok || json.success === false) throw new Error(json.message || 'Request failed'); return json; }); }); }
      function setOptions(sel, rows, valueKey, labelFn, allLabel, current){ var el=qs(sel); if(!el) return; while(el.firstChild) el.removeChild(el.firstChild); var o=document.createElement('option'); o.value=sel.indexOf('status')>-1?'all':'0'; o.textContent=allLabel; el.appendChild(o); (rows||[]).forEach(function(r){ var opt=document.createElement('option'); opt.value=String(r[valueKey]); opt.textContent=labelFn(r); if(String(current)===String(opt.value)) opt.selected=true; el.appendChild(opt); }); }
      function badge(status,label){ return '<span class="ssr-badge '+esc(status||'loading')+'">'+esc(label || status || 'Status')+'</span>'; }
      function fillDropdowns(){ var d = state.dropdowns || {}; setOptions('[data-filter-branch]', d.branches || [], 'id', function(r){ return r.branch_name || ('Branch #'+r.id); }, 'Branch unavailable', state.filters.stock_branch_id); setOptions('[data-filter-warehouse]', d.warehouses || [], 'id', function(r){ return (r.warehouse_code ? r.warehouse_code+' · ' : '') + (r.warehouse_name || 'Warehouse') + (r.branch_id ? ' · B#'+r.branch_id : ''); }, 'All warehouses', state.filters.warehouse_id); setOptions('[data-filter-category]', d.categories || [], 'id', function(r){ return (r.category_code ? r.category_code+' · ' : '') + (r.category_name || 'Category'); }, 'All categories', state.filters.category_id); setOptions('[data-filter-status]', d.statuses || [], 'key', function(r){ return r.label || r.key; }, 'All status', state.filters.status); if(qs('[data-search]')) qs('[data-search]').value = state.filters.search || ''; }
      function renderKpis(){ var s = state.summary || {}, m = state.meta || {}; qs('[data-kpi-value]').textContent = money(s.total_value || 0); qs('[data-kpi-scope]').textContent = m.scope_label || 'Branch unavailable'; qs('[data-kpi-skus]').textContent = qty(s.active_skus || 0); qs('[data-kpi-stock-rows]').textContent = qty(s.stock_rows || 0) + ' stock rows'; qs('[data-kpi-available]').textContent = qty(s.available_quantity || 0); qs('[data-kpi-reserved]').textContent = qty(s.reserved_quantity || 0) + ' reserved'; var alerts = Number(s.low_stock_count||0)+Number(s.critical_count||0)+Number(s.out_of_stock_count||0)+Number(s.rule_missing_count||0); qs('[data-kpi-alerts]').textContent = qty(alerts); qs('[data-kpi-alert-note]').textContent = qty(s.low_stock_count||0)+' low · '+qty(s.critical_count||0)+' critical'; }
      function renderMiniList(sel, rows, titleKey, valueKey, totalValue, emptyText){ var el=qs(sel); if(!el) return; if(!rows || !rows.length){ el.innerHTML='<div class="ssr-empty">'+esc(emptyText || 'No data found.')+'</div>'; return; } el.innerHTML = rows.slice(0,8).map(function(r){ var title = r[titleKey] || r.item_name || r.category_name || r.warehouse_name || 'Record'; var val = Number(r[valueKey] || 0); var width = pct(val, totalValue || val); return '<div class="ssr-mini-row"><div class="ssr-mini-main"><strong>'+esc(title)+'</strong><span>'+money(val)+'</span></div><div class="ssr-bar" style="--pct:'+width+'%"><i></i></div></div>'; }).join(''); }
      function renderInsights(){ var totalValue = Number((state.summary||{}).total_value || 0); renderMiniList('[data-warehouse-list]', state.warehouseBreakdown, 'warehouse_name', 'total_value', totalValue, 'No warehouse value found.'); renderMiniList('[data-category-list]', state.categoryBreakdown, 'category_name', 'total_value', totalValue, 'No category value found.'); var low = qs('[data-low-list]'); if(low){ if(!state.lowRows.length){ low.innerHTML='<div class="ssr-empty">No low-stock alerts for current filters.</div>'; } else { low.innerHTML = state.lowRows.slice(0,8).map(function(r){ return '<div class="ssr-mini-row"><div class="ssr-mini-main"><strong>'+esc(r.item_name)+'</strong>'+badge(r.stock_status,r.stock_status_label)+'</div><div class="ssr-mini-main"><span>Available '+qty(r.available_quantity)+'</span><span>Reorder '+qty(r.reorder_level)+'</span></div></div>'; }).join(''); } } }
      function metric(label,value){ return '<div class="ssr-metric"><span>'+esc(label)+'</span><strong>'+esc(value)+'</strong></div>'; }
      function renderRows(){ var list=qs('[data-records]'); if(!list) return; qs('[data-row-count]').textContent = state.rows.length + ' rows'; if(!state.rows.length){ list.innerHTML='<div class="ssr-empty">No stock summary rows found for current filters.</div>'; return; } list.innerHTML = state.rows.map(function(r,i){ return '<div class="ssr-record" data-row-index="'+i+'">' + '<div><div class="ssr-item-title">'+esc(r.item_name)+'</div><div class="ssr-item-sub">'+esc(r.item_code || r.sku || ('#'+r.item_id))+'</div></div>' + '<div><div class="ssr-item-title">'+esc(r.category_name || 'Uncategorized')+'</div><div class="ssr-muted">'+esc(r.unit_code || r.unit_name || 'Unit')+'</div></div>' + '<div class="ssr-metrics">'+metric('On hand',qty(r.quantity_on_hand))+metric('Available',qty(r.available_quantity))+metric('Reserved',qty(r.reserved_quantity))+metric('WH',qty(r.warehouse_count))+'</div>' + '<div class="ssr-value">'+money(r.total_value)+'</div>' + '<div class="ssr-status-col">'+badge(r.stock_status,r.stock_status_label)+'</div>' + '<div class="ssr-action-cell"><button class="ssr-btn ssr-icon-btn" type="button" data-view title="View details"><i data-lucide="eye" width="14" height="14"></i></button></div>' + '</div>'; }).join(''); }
      function showDrawer(row){ var overlay=qs('[data-overlay]'), body=qs('[data-drawer-body]'); if(!overlay||!body) return; qs('[data-drawer-title]').textContent=row.item_name||'Stock detail'; qs('[data-drawer-subtitle]').textContent=(row.item_code||row.sku||'Item')+' · '+(row.stock_status_label||'Status'); var fields=[['Item code',row.item_code||row.sku||'—'],['Category',row.category_name||'Uncategorized'],['Unit',row.unit_code||row.unit_name||'—'],['Warehouses',qty(row.warehouse_count)],['Balance rows',qty(row.balance_rows)],['On hand',qty(row.quantity_on_hand)],['Available',qty(row.available_quantity)],['Reserved',qty(row.reserved_quantity)],['Average cost',money(row.average_cost)],['Stock value',money(row.total_value)],['Reorder level',qty(row.reorder_level)],['Suggested order',qty(row.suggested_qty)],['Minimum qty',qty(row.minimum_qty)],['Maximum qty',qty(row.maximum_qty)],['Last movement',row.last_movement_at||'—'],['Status',row.stock_status_label||row.stock_status||'—']]; body.innerHTML='<div class="ssr-detail-grid">'+fields.map(function(f){return '<div class="ssr-detail"><span>'+esc(f[0])+'</span><strong>'+esc(f[1])+'</strong></div>';}).join('')+'</div>'; overlay.classList.add('open'); if(window.lucide&&window.lucide.createIcons) window.lucide.createIcons(); }
      function renderAll(){ renderKpis(); renderRows(); if(window.lucide&&window.lucide.createIcons) window.lucide.createIcons(); }
      function loadReport(){ return requestJson(withContext(reportUrl)).then(function(json){ var data=json.data||{}; state.meta=data.meta||{}; state.summary=data.summary||{}; state.dropdowns=data.dropdowns||{}; state.rows=Array.isArray(data.rows)?data.rows:[]; state.warehouseBreakdown=Array.isArray(data.warehouse_breakdown)?data.warehouse_breakdown:[]; state.categoryBreakdown=Array.isArray(data.category_breakdown)?data.category_breakdown:[]; state.lowRows=Array.isArray(data.low_stock_preview)?data.low_stock_preview:[]; fillDropdowns(); renderAll(); }).catch(function(err){ console.error('Stock summary report failed:',err); toast(err.message || 'Unable to load report.','bad'); var list=qs('[data-records]'); if(list) list.innerHTML='<div class="ssr-empty">Unable to load stock summary.</div>'; }); }
      function exportCsv(){ var lines=[['Item Code','SKU','Item','Category','Unit','Warehouses','On Hand','Available','Reserved','Average Cost','Stock Value','Status','Reorder Level','Suggested Qty','Last Movement']]; state.rows.forEach(function(r){ lines.push([r.item_code,r.sku,r.item_name,r.category_name,r.unit_code||r.unit_name,r.warehouse_count,r.quantity_on_hand,r.available_quantity,r.reserved_quantity,r.average_cost,r.total_value,r.stock_status_label,r.reorder_level,r.suggested_qty,r.last_movement_at]); }); var csv=lines.map(function(row){ return row.map(function(c){ return '"'+String(c==null?'':c).replace(/"/g,'""')+'"'; }).join(','); }).join('\n'); var a=document.createElement('a'); a.href=URL.createObjectURL(new Blob([csv],{type:'text/csv;charset=utf-8;'})); a.download='stock-summary-report.csv'; a.click(); URL.revokeObjectURL(a.href); }
      function resetFilters(){ state.filters={stock_branch_id:'0',warehouse_id:'0',category_id:'0',status:'all',search:''}; loadReport(); }
      root.addEventListener('change', function(e){ var t=e.target; if(t.matches('[data-filter-branch]')){ state.filters.stock_branch_id=t.value||'0'; state.filters.warehouse_id='0'; loadReport(); return; } if(t.matches('[data-filter-warehouse]')){ state.filters.warehouse_id=t.value||'0'; loadReport(); return; } if(t.matches('[data-filter-category]')){ state.filters.category_id=t.value||'0'; loadReport(); return; } if(t.matches('[data-filter-status]')){ state.filters.status=t.value||'all'; loadReport(); return; } });
      root.addEventListener('input', function(e){ if(e.target.matches('[data-search]')){ state.filters.search=e.target.value||''; clearTimeout(root._ssrSearch); root._ssrSearch=setTimeout(loadReport,260); } });
      root.addEventListener('click', function(e){ var b=e.target.closest('button'); if(!b) return; if(b.matches('[data-refresh]')){loadReport();toast('Stock summary refreshed.');return;} if(b.matches('[data-export]')){exportCsv();return;} if(b.matches('[data-print]')){window.print();return;} if(b.matches('[data-clear]')){resetFilters();return;} if(b.matches('[data-close]')){qs('[data-overlay]').classList.remove('open');return;} if(b.matches('[data-view]')){var rowEl=b.closest('[data-row-index]'); var idx=Number(rowEl&&rowEl.getAttribute('data-row-index')); if(!isNaN(idx)&&state.rows[idx]) showDrawer(state.rows[idx]);return;} });
      if(qs('[data-overlay]')) qs('[data-overlay]').addEventListener('click',function(e){ if(e.target===this) this.classList.remove('open'); });
      loadReport();
    })();
  </script>
</section>
