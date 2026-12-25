<?php
$reportUrl = site_url('api/v1/inventory/reports/transfer-report');
?>
<section class="inv-lv-page inv-report-clean-page trp-page" id="inventoryTransferReportPage" data-page="trp">
  <style>
    .trp-page{gap:16px;overflow-x:hidden;min-width:0;}
    .trp-head{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;flex-wrap:wrap;}
    .trp-title-wrap{min-width:0;}
    .trp-kicker{display:inline-flex;align-items:center;gap:7px;width:max-content;padding:5px 9px;border:1px solid var(--inv-border);border-radius:999px;background:var(--inv-surface);color:var(--inv-muted);font-size:12px;font-weight:650;margin-bottom:8px;}
    .trp-title{margin:0;font-size:24px;line-height:1.12;font-weight:650;letter-spacing:-.03em;color:var(--inv-text);}
    .trp-subtitle{margin:7px 0 0;color:var(--inv-muted);font-size:13px;line-height:1.55;font-weight:500;max-width:820px;}
    .trp-actions{display:flex;align-items:center;justify-content:flex-end;flex-wrap:wrap;gap:8px;}
    .trp-btn{height:38px;border:1px solid var(--inv-border);border-radius:7px;background:var(--inv-surface);color:var(--inv-text);display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:0 12px;font-size:13px;font-weight:650;cursor:pointer;transition:all .16s ease;white-space:nowrap;text-decoration:none;}
    .trp-btn:hover{background:var(--inv-surface-soft);border-color:var(--inv-border-strong);}
    .trp-btn-primary{background:var(--inv-primary);border-color:var(--inv-primary);color:var(--inv-surface);}
    .trp-icon-btn{width:34px;height:34px;padding:0;border-radius:7px;}
    .trp-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;align-items:stretch;}
    .trp-kpi{min-width:0;min-height:118px;background:var(--inv-surface);border:1px solid var(--inv-border);border-radius:8px;box-shadow:var(--inv-shadow-sm);padding:15px;display:flex;align-items:flex-start;justify-content:space-between;gap:12px;overflow:hidden;height:100%;}
    .trp-kpi small{display:block;color:var(--inv-muted);font-size:11px;line-height:1.2;text-transform:uppercase;letter-spacing:.035em;font-weight:750;}
    .trp-kpi strong{display:block;margin-top:11px;color:var(--inv-text);font-size:25px;line-height:1;font-weight:650;letter-spacing:-.035em;}
    .trp-kpi span.note{display:block;margin-top:9px;color:var(--inv-muted);font-size:12px;font-weight:500;}
    .trp-icon{width:38px;height:38px;border-radius:8px;display:grid;place-items:center;flex:0 0 auto;background:var(--inv-slate-soft);color:var(--inv-slate);border:1px solid var(--inv-border);}
    .trp-icon.blue{background:var(--inv-blue-soft);color:var(--inv-blue);border-color:transparent;}.trp-icon.green{background:var(--inv-emerald-soft);color:var(--inv-emerald);border-color:transparent;}.trp-icon.amber{background:var(--inv-amber-soft);color:var(--inv-amber);border-color:transparent;}.trp-icon.red{background:var(--inv-red-soft);color:var(--inv-red);border-color:transparent;}.trp-icon.violet{background:var(--inv-violet-soft);color:var(--inv-violet);border-color:transparent;}.trp-icon.cyan{background:var(--inv-cyan-soft);color:var(--inv-cyan);border-color:transparent;}
    .trp-card{min-width:0;background:var(--inv-surface);border:1px solid var(--inv-border);border-radius:8px;box-shadow:var(--inv-shadow-sm);overflow:hidden;}
    .trp-toolbar{padding:12px 16px;background:var(--inv-surface-soft);display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px;align-items:center;}
    .trp-input,.trp-select{width:100%;min-height:38px;border:1px solid var(--inv-control-border);border-radius:7px;background:var(--inv-surface);color:var(--inv-text);padding:8px 10px;outline:0;font-size:13px;font-weight:550;min-width:0;}
    .trp-input:focus,.trp-select:focus{border-color:var(--inv-blue);box-shadow:0 0 0 3px var(--inv-blue-soft);}
    .trp-list-top{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:14px 16px;border-bottom:1px solid var(--inv-border);}
    .trp-card-title{margin:0;color:var(--inv-text);font-size:15px;font-weight:650;letter-spacing:-.015em;}
    .trp-card-subtitle{margin:4px 0 0;color:var(--inv-muted);font-size:12.5px;font-weight:500;line-height:1.4;}
    .trp-row-count{display:inline-flex;align-items:center;justify-content:center;min-height:26px;border-radius:7px;background:var(--inv-slate-soft);color:var(--inv-slate);font-size:12px;font-weight:700;padding:5px 9px;white-space:nowrap;}
    .trp-record-head,.trp-record{display:grid;grid-template-columns:minmax(210px,1.2fr) minmax(230px,1.3fr) minmax(230px,1.2fr) minmax(115px,.55fr) minmax(115px,.55fr) 38px;gap:12px;align-items:center;}
    .trp-record-head{padding:10px 16px;background:var(--inv-surface-soft);border-bottom:1px solid var(--inv-border);color:var(--inv-muted);font-size:11px;font-weight:750;text-transform:uppercase;letter-spacing:.045em;}
    .trp-records{display:grid;max-height:620px;overflow-y:auto;overflow-x:hidden;scrollbar-width:thin;}
    .trp-record{padding:13px 16px;border-bottom:1px solid var(--inv-border);background:var(--inv-surface);min-width:0;}
    .trp-record:hover{background:var(--inv-surface-soft);}
    .trp-record:last-child{border-bottom:0;}
    .trp-item-title{color:var(--inv-text);font-weight:700;font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;min-width:0;}
    .trp-item-sub{margin-top:4px;color:var(--inv-muted);font-size:11.5px;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;min-width:0;}
    .trp-muted{color:var(--inv-muted);font-size:12px;font-weight:550;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
    .trp-metrics{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;min-width:0;}
    .trp-metric{border:1px solid var(--inv-border);border-radius:7px;background:var(--inv-surface-soft);padding:8px;min-width:0;}
    .trp-metric span{display:block;color:var(--inv-muted);font-size:10.5px;font-weight:750;text-transform:uppercase;letter-spacing:.035em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .trp-metric strong{display:block;margin-top:4px;color:var(--inv-text);font-size:12.5px;font-weight:700;font-variant-numeric:tabular-nums;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .trp-value{text-align:right;color:var(--inv-text);font-weight:750;font-variant-numeric:tabular-nums;font-size:13px;}
    .trp-badge{display:inline-flex;align-items:center;justify-content:center;gap:5px;min-height:24px;padding:4px 8px;border-radius:7px;font-size:11.5px;font-weight:700;white-space:nowrap;width:max-content;max-width:100%;}
    .trp-badge.healthy,.trp-badge.valued,.trp-badge.received,.trp-badge.approved,.trp-badge.increase{background:var(--inv-emerald-soft);color:var(--inv-emerald);}.trp-badge.low,.trp-badge.pending,.trp-badge.pending_approval,.trp-badge.dispatched,.trp-badge.variance,.trp-badge.mixed{background:var(--inv-amber-soft);color:var(--inv-amber);}.trp-badge.critical,.trp-badge.out_of_stock,.trp-badge.zero_cost,.trp-badge.cancelled,.trp-badge.rejected,.trp-badge.decrease{background:var(--inv-red-soft);color:var(--inv-red);}.trp-badge.rule_missing,.trp-badge.no_stock,.trp-badge.draft{background:var(--inv-slate-soft);color:var(--inv-slate);}.trp-badge.loading{background:var(--inv-blue-soft);color:var(--inv-blue);}
    .trp-action-cell{display:flex;justify-content:center;align-items:center;}
    .trp-empty{padding:30px 20px;text-align:center;color:var(--inv-muted);font-size:13px;font-weight:600;}
    .trp-drawer-overlay{position:fixed;inset:0;z-index:1600;background:rgba(16,24,40,.45);display:none;}
    .trp-drawer-overlay.open{display:block;}
    .trp-drawer{position:fixed;right:0;top:0;bottom:0;width:min(560px,100vw);background:var(--inv-surface);border-left:1px solid var(--inv-border);box-shadow:var(--inv-shadow-md);display:flex;flex-direction:column;}
    .trp-drawer-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:16px;border-bottom:1px solid var(--inv-border);}
    .trp-drawer-head h3{margin:0;color:var(--inv-text);font-size:17px;font-weight:650;}.trp-drawer-head p{margin:4px 0 0;color:var(--inv-muted);font-size:12.5px;font-weight:500;}
    .trp-drawer-body{padding:16px;overflow-y:auto;display:grid;gap:14px;}
    .trp-detail-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;}
    .trp-detail{border:1px solid var(--inv-border);border-radius:8px;background:var(--inv-surface-soft);padding:11px;min-width:0;}.trp-detail span{display:block;color:var(--inv-muted);font-size:11px;font-weight:750;text-transform:uppercase;letter-spacing:.035em;}.trp-detail strong{display:block;margin-top:5px;color:var(--inv-text);font-size:13px;font-weight:650;overflow-wrap:anywhere;}
    .trp-toast{position:fixed;right:20px;bottom:20px;z-index:9999;min-width:260px;max-width:420px;opacity:0;transform:translateY(8px);pointer-events:none;transition:all .18s ease;background:var(--inv-surface);color:var(--inv-text);border:1px solid var(--inv-border);border-radius:8px;box-shadow:0 16px 42px rgba(15,23,42,.18);padding:12px 14px;font-size:13px;font-weight:650;}.trp-toast.show{opacity:1;transform:translateY(0);}.trp-toast.bad{border-color:rgba(239,68,68,.38);}
    @media (max-width:1240px){.trp-kpis{grid-template-columns:repeat(2,minmax(0,1fr));}.trp-toolbar{grid-template-columns:repeat(3,minmax(0,1fr));}.trp-record-head{display:none}.trp-record{grid-template-columns:1fr;gap:10px}.trp-value{text-align:left}.trp-action-cell{justify-content:flex-start}}
    @media (max-width:760px){.trp-head{display:grid}.trp-actions{justify-content:flex-start}.trp-kpis,.trp-toolbar{grid-template-columns:1fr}.trp-list-top{display:grid}.trp-metrics{grid-template-columns:repeat(2,minmax(0,1fr))}.trp-detail-grid{grid-template-columns:1fr}.trp-drawer{width:100vw}.trp-records{max-height:none}}
  </style>

  <header class="trp-head">
    <div class="trp-title-wrap">
      <span class="trp-kicker"><i data-lucide="arrow-left-right" width="14" height="14"></i> Inventory Reports</span>
      <h1 class="trp-title">Transfer Report</h1>
      <p class="trp-subtitle">Track warehouse-to-warehouse and branch transfer activity with quantities, status, and transfer value.</p>
    </div>
    <div class="trp-actions">
      <button class="trp-btn" type="button" data-refresh><i data-lucide="refresh-cw" width="14" height="14"></i> Refresh</button>
      <button class="trp-btn" type="button" data-export><i data-lucide="download" width="14" height="14"></i> Export CSV</button>
      <button class="trp-btn trp-btn-primary" type="button" data-print><i data-lucide="printer" width="14" height="14"></i> Print</button>
    </div>
  </header>

  <section class="trp-kpis">
    <article class="trp-kpi"><div><small>Total Transfers</small><strong data-kpi-transfers>0</strong><span class="note">Unique transfer documents</span></div><span class="trp-icon blue"><i data-lucide="arrow-left-right" width="19" height="19"></i></span></article>
    <article class="trp-kpi"><div><small>In Transit</small><strong data-kpi-transit>0</strong><span class="note">Dispatched lines</span></div><span class="trp-icon amber"><i data-lucide="truck" width="19" height="19"></i></span></article>
    <article class="trp-kpi"><div><small>Completed</small><strong data-kpi-completed>0</strong><span class="note">Received lines</span></div><span class="trp-icon green"><i data-lucide="check-circle" width="19" height="19"></i></span></article>
    <article class="trp-kpi"><div><small>Transfer Value</small><strong data-kpi-value>₹0</strong><span class="note">Requested quantity value</span></div><span class="trp-icon violet"><i data-lucide="indian-rupee" width="19" height="19"></i></span></article>
  </section>

  <article class="trp-card">
    <div class="trp-toolbar">
      <select class="trp-select" data-filter-branch><option value="0">Branch unavailable</option></select>
      <select class="trp-select" data-filter-warehouse><option value="0">All warehouses</option></select>
      <select class="trp-select" data-filter-category><option value="0">All categories</option></select>
      <select class="trp-select" data-filter-status><option value="all">All transfer status</option><option value="draft">Draft</option><option value="pending_approval">Pending approval</option><option value="approved">Approved</option><option value="dispatched">Dispatched</option><option value="received">Received</option><option value="cancelled">Cancelled</option></select>
      <input class="trp-input" type="date" data-date-from><input class="trp-input" type="date" data-date-to>
      <input class="trp-input" data-search placeholder="Search report records...">
      <button class="trp-btn" type="button" data-clear>Clear</button>
    </div>
  </article>

  <article class="trp-card">
    <div class="trp-list-top">
      <div><h2 class="trp-card-title">Report records</h2><p class="trp-card-subtitle">Full-width records with vertical scrolling and drawer-based details.</p></div>
      <span class="trp-row-count" data-row-count>0 rows</span>
    </div>
    <div class="trp-record-head"><span>Transfer</span><span>Route</span><span>Item & quantity</span><span>Status</span><span>Value</span><span></span></div>
    <div class="trp-records" data-records><div class="trp-empty">Loading report...</div></div>
  </article>

  <div class="trp-drawer-overlay" data-overlay>
    <aside class="trp-drawer" role="dialog" aria-modal="true">
      <div class="trp-drawer-head"><div><h3 data-drawer-title>Report detail</h3><p data-drawer-subtitle>Selected record</p></div><button class="trp-btn trp-icon-btn" type="button" data-close><i data-lucide="x" width="15" height="15"></i></button></div>
      <div class="trp-drawer-body" data-drawer-body></div>
    </aside>
  </div>
  <div class="trp-toast" data-toast></div>

  <script>
  (function(){
    var root = document.getElementById('inventoryTransferReportPage');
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
    function detail(labelText,value){ return '<div class="trp-detail"><span>'+esc(labelText)+'</span><strong>'+esc(value == null || value === '' ? '—' : value)+'</strong></div>'; }
    function renderKpis(s){ q('[data-kpi-transfers]').textContent=fmtQty(s.total_transfers); q('[data-kpi-transit]').textContent=fmtQty(s.in_transit_lines); q('[data-kpi-completed]').textContent=fmtQty(s.completed_lines); q('[data-kpi-value]').textContent=fmtMoney(s.transfer_value); }
    function renderRow(r,idx){ var status=r.transfer_status||'draft'; return '<div class="trp-record"><div><div class="trp-item-title">'+esc(r.transfer_no)+'</div><div class="trp-item-sub">'+esc(r.transfer_date||'')+'</div></div><div><div class="trp-muted">'+esc(r.from_warehouse_name||'Source')+'</div><div class="trp-item-sub">→ '+esc(r.to_warehouse_name||'Destination')+'</div></div><div class="trp-metrics"><div class="trp-metric"><span>Item</span><strong>'+esc(r.item_code||'—')+'</strong></div><div class="trp-metric"><span>Requested</span><strong>'+fmtQty(r.requested_qty)+'</strong></div><div class="trp-metric"><span>Received</span><strong>'+fmtQty(r.received_qty)+'</strong></div></div><div><span class="trp-badge '+esc(status)+'">'+esc(r.transfer_status_label||label(status))+'</span></div><div class="trp-value">'+fmtMoney(r.transfer_value)+'</div><div class="trp-action-cell"><button class="trp-btn trp-icon-btn" type="button" data-open="'+idx+'"><i data-lucide="panel-right-open" width="15" height="15"></i></button></div></div>'; }
    function openDrawer(r){ var overlay=q('[data-overlay]'); q('[data-drawer-title]').textContent=r.transfer_no||'Transfer detail'; q('[data-drawer-subtitle]').textContent=(r.from_warehouse_name||'Source')+' → '+(r.to_warehouse_name||'Destination'); q('[data-drawer-body]').innerHTML='<div class="trp-detail-grid">'+detail('Transfer date',r.transfer_date)+detail('Item', (r.item_code||'')+' — '+(r.item_name||''))+detail('Requested qty',fmtQty(r.requested_qty))+detail('Dispatched qty',fmtQty(r.dispatched_qty))+detail('Received qty',fmtQty(r.received_qty))+detail('Transfer value',fmtMoney(r.transfer_value))+detail('Approval status',label(r.approval_status))+detail('Dispatch status',label(r.dispatch_status))+detail('Receive status',label(r.receive_status))+detail('Approved at',r.approved_at||'—')+detail('Dispatched at',r.dispatched_at||'—')+detail('Received at',r.received_at||'—')+'</div>'; overlay.classList.add('open'); if(window.lucide) window.lucide.createIcons(); }
    function exportCsv(){ var cols=['Transfer No','Date','Item Code','Item Name','From Warehouse','To Warehouse','Requested Qty','Dispatched Qty','Received Qty','Status','Value']; var lines=[cols.join(',')]; state.rows.forEach(function(r){ lines.push([r.transfer_no,r.transfer_date,r.item_code,r.item_name,r.from_warehouse_name,r.to_warehouse_name,r.requested_qty,r.dispatched_qty,r.received_qty,r.transfer_status_label,r.transfer_value].map(function(v){return '"'+String(v == null ? '' : v).replace(/"/g,'""')+'"';}).join(',')); }); var blob=new Blob([lines.join('\n')],{type:'text/csv'}); var a=document.createElement('a'); a.href=URL.createObjectURL(blob); a.download='transfer-report.csv'; a.click(); URL.revokeObjectURL(a.href); toast('CSV exported.'); }
    function render(data){ state.rows = data.rows || []; populateDropdowns(data.dropdowns || {}); renderKpis(data.summary || {}, data.meta || {}); var records=q('[data-records]'); var count=q('[data-row-count]'); if(count) count.textContent = state.rows.length + ' rows'; if(!records) return; if(!state.rows.length){ records.innerHTML='<div class="trp-empty">No report records found for the selected filters.</div>'; return; } records.innerHTML = state.rows.map(renderRow).join(''); records.querySelectorAll('[data-open]').forEach(function(btn){ btn.addEventListener('click', function(){ var idx=parseInt(this.getAttribute('data-open'),10); openDrawer(state.rows[idx]); }); }); if(window.lucide) window.lucide.createIcons(); }
    function load(){ var records=q('[data-records]'); if(records) records.innerHTML='<div class="trp-empty">Loading report...</div>'; var url=REPORT_URL; var query=params(); if(query) url += '?' + query; requestJson(url).then(function(json){ render(json.data || json); }).catch(function(err){ if(records) records.innerHTML='<div class="trp-empty">'+esc(err.message || 'Unable to load report.')+'</div>'; toast(err.message || 'Unable to load report.', true); }); }
    function clearFilters(){ qa('select').forEach(function(el){ el.selectedIndex=0; }); qa('input').forEach(function(el){ el.value=''; }); load(); }
    var close=q('[data-close]'), overlay=q('[data-overlay]'); if(close) close.addEventListener('click', function(){ overlay.classList.remove('open'); }); if(overlay) overlay.addEventListener('click', function(e){ if(e.target===overlay) overlay.classList.remove('open'); });
    qa('select,input').forEach(function(el){ var t; el.addEventListener(el.tagName === 'INPUT' && el.type !== 'date' ? 'input' : 'change', function(){ window.clearTimeout(t); t=window.setTimeout(load, el.tagName === 'INPUT' && el.type !== 'date' ? 260 : 0); }); });
    var refresh=q('[data-refresh]'), clear=q('[data-clear]'), print=q('[data-print]'), exportBtn=q('[data-export]'); if(refresh) refresh.addEventListener('click', function(){ load(); toast('Report refreshed.'); }); if(clear) clear.addEventListener('click', clearFilters); if(print) print.addEventListener('click', function(){ window.print(); }); if(exportBtn) exportBtn.addEventListener('click', exportCsv);
    load(); if(window.lucide) window.lucide.createIcons();
  }());
  </script>
</section>
