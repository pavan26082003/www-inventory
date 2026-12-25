<?php
$reportUrl = site_url('api/v1/inventory/reports/adjustment-report');
?>
<section class="inv-lv-page inv-report-clean-page arp-page" id="inventoryAdjustmentReportPage" data-page="arp">
  <style>
    .arp-page{gap:16px;overflow-x:hidden;min-width:0;}
    .arp-head{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;flex-wrap:wrap;}
    .arp-title-wrap{min-width:0;}
    .arp-kicker{display:inline-flex;align-items:center;gap:7px;width:max-content;padding:5px 9px;border:1px solid var(--inv-border);border-radius:999px;background:var(--inv-surface);color:var(--inv-muted);font-size:12px;font-weight:650;margin-bottom:8px;}
    .arp-title{margin:0;font-size:24px;line-height:1.12;font-weight:650;letter-spacing:-.03em;color:var(--inv-text);}
    .arp-subtitle{margin:7px 0 0;color:var(--inv-muted);font-size:13px;line-height:1.55;font-weight:500;max-width:820px;}
    .arp-actions{display:flex;align-items:center;justify-content:flex-end;flex-wrap:wrap;gap:8px;}
    .arp-btn{height:38px;border:1px solid var(--inv-border);border-radius:7px;background:var(--inv-surface);color:var(--inv-text);display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:0 12px;font-size:13px;font-weight:650;cursor:pointer;transition:all .16s ease;white-space:nowrap;text-decoration:none;}
    .arp-btn:hover{background:var(--inv-surface-soft);border-color:var(--inv-border-strong);}
    .arp-btn-primary{background:var(--inv-primary);border-color:var(--inv-primary);color:var(--inv-surface);}
    .arp-icon-btn{width:34px;height:34px;padding:0;border-radius:7px;}
    .arp-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;align-items:stretch;}
    .arp-kpi{min-width:0;min-height:118px;background:var(--inv-surface);border:1px solid var(--inv-border);border-radius:8px;box-shadow:var(--inv-shadow-sm);padding:15px;display:flex;align-items:flex-start;justify-content:space-between;gap:12px;overflow:hidden;height:100%;}
    .arp-kpi small{display:block;color:var(--inv-muted);font-size:11px;line-height:1.2;text-transform:uppercase;letter-spacing:.035em;font-weight:750;}
    .arp-kpi strong{display:block;margin-top:11px;color:var(--inv-text);font-size:25px;line-height:1;font-weight:650;letter-spacing:-.035em;}
    .arp-kpi span.note{display:block;margin-top:9px;color:var(--inv-muted);font-size:12px;font-weight:500;}
    .arp-icon{width:38px;height:38px;border-radius:8px;display:grid;place-items:center;flex:0 0 auto;background:var(--inv-slate-soft);color:var(--inv-slate);border:1px solid var(--inv-border);}
    .arp-icon.blue{background:var(--inv-blue-soft);color:var(--inv-blue);border-color:transparent;}.arp-icon.green{background:var(--inv-emerald-soft);color:var(--inv-emerald);border-color:transparent;}.arp-icon.amber{background:var(--inv-amber-soft);color:var(--inv-amber);border-color:transparent;}.arp-icon.red{background:var(--inv-red-soft);color:var(--inv-red);border-color:transparent;}.arp-icon.violet{background:var(--inv-violet-soft);color:var(--inv-violet);border-color:transparent;}.arp-icon.cyan{background:var(--inv-cyan-soft);color:var(--inv-cyan);border-color:transparent;}
    .arp-card{min-width:0;background:var(--inv-surface);border:1px solid var(--inv-border);border-radius:8px;box-shadow:var(--inv-shadow-sm);overflow:hidden;}
    .arp-toolbar{padding:12px 16px;background:var(--inv-surface-soft);display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px;align-items:center;}
    .arp-input,.arp-select{width:100%;min-height:38px;border:1px solid var(--inv-control-border);border-radius:7px;background:var(--inv-surface);color:var(--inv-text);padding:8px 10px;outline:0;font-size:13px;font-weight:550;min-width:0;}
    .arp-input:focus,.arp-select:focus{border-color:var(--inv-blue);box-shadow:0 0 0 3px var(--inv-blue-soft);}
    .arp-list-top{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:14px 16px;border-bottom:1px solid var(--inv-border);}
    .arp-card-title{margin:0;color:var(--inv-text);font-size:15px;font-weight:650;letter-spacing:-.015em;}
    .arp-card-subtitle{margin:4px 0 0;color:var(--inv-muted);font-size:12.5px;font-weight:500;line-height:1.4;}
    .arp-row-count{display:inline-flex;align-items:center;justify-content:center;min-height:26px;border-radius:7px;background:var(--inv-slate-soft);color:var(--inv-slate);font-size:12px;font-weight:700;padding:5px 9px;white-space:nowrap;}
    .arp-record-head,.arp-record{display:grid;grid-template-columns:minmax(210px,1.2fr) minmax(210px,1.1fr) minmax(250px,1.35fr) minmax(115px,.55fr) minmax(115px,.55fr) 38px;gap:12px;align-items:center;}
    .arp-record-head{padding:10px 16px;background:var(--inv-surface-soft);border-bottom:1px solid var(--inv-border);color:var(--inv-muted);font-size:11px;font-weight:750;text-transform:uppercase;letter-spacing:.045em;}
    .arp-records{display:grid;max-height:620px;overflow-y:auto;overflow-x:hidden;scrollbar-width:thin;}
    .arp-record{padding:13px 16px;border-bottom:1px solid var(--inv-border);background:var(--inv-surface);min-width:0;}
    .arp-record:hover{background:var(--inv-surface-soft);}
    .arp-record:last-child{border-bottom:0;}
    .arp-item-title{color:var(--inv-text);font-weight:700;font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;min-width:0;}
    .arp-item-sub{margin-top:4px;color:var(--inv-muted);font-size:11.5px;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;min-width:0;}
    .arp-muted{color:var(--inv-muted);font-size:12px;font-weight:550;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
    .arp-metrics{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;min-width:0;}
    .arp-metric{border:1px solid var(--inv-border);border-radius:7px;background:var(--inv-surface-soft);padding:8px;min-width:0;}
    .arp-metric span{display:block;color:var(--inv-muted);font-size:10.5px;font-weight:750;text-transform:uppercase;letter-spacing:.035em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .arp-metric strong{display:block;margin-top:4px;color:var(--inv-text);font-size:12.5px;font-weight:700;font-variant-numeric:tabular-nums;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .arp-value{text-align:right;color:var(--inv-text);font-weight:750;font-variant-numeric:tabular-nums;font-size:13px;}
    .arp-badge{display:inline-flex;align-items:center;justify-content:center;gap:5px;min-height:24px;padding:4px 8px;border-radius:7px;font-size:11.5px;font-weight:700;white-space:nowrap;width:max-content;max-width:100%;}
    .arp-badge.healthy,.arp-badge.valued,.arp-badge.received,.arp-badge.approved,.arp-badge.increase{background:var(--inv-emerald-soft);color:var(--inv-emerald);}.arp-badge.low,.arp-badge.pending,.arp-badge.pending_approval,.arp-badge.dispatched,.arp-badge.variance,.arp-badge.mixed{background:var(--inv-amber-soft);color:var(--inv-amber);}.arp-badge.critical,.arp-badge.out_of_stock,.arp-badge.zero_cost,.arp-badge.cancelled,.arp-badge.rejected,.arp-badge.decrease{background:var(--inv-red-soft);color:var(--inv-red);}.arp-badge.rule_missing,.arp-badge.no_stock,.arp-badge.draft{background:var(--inv-slate-soft);color:var(--inv-slate);}.arp-badge.loading{background:var(--inv-blue-soft);color:var(--inv-blue);}
    .arp-action-cell{display:flex;justify-content:center;align-items:center;}
    .arp-empty{padding:30px 20px;text-align:center;color:var(--inv-muted);font-size:13px;font-weight:600;}
    .arp-drawer-overlay{position:fixed;inset:0;z-index:1600;background:rgba(16,24,40,.45);display:none;}
    .arp-drawer-overlay.open{display:block;}
    .arp-drawer{position:fixed;right:0;top:0;bottom:0;width:min(560px,100vw);background:var(--inv-surface);border-left:1px solid var(--inv-border);box-shadow:var(--inv-shadow-md);display:flex;flex-direction:column;}
    .arp-drawer-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:16px;border-bottom:1px solid var(--inv-border);}
    .arp-drawer-head h3{margin:0;color:var(--inv-text);font-size:17px;font-weight:650;}.arp-drawer-head p{margin:4px 0 0;color:var(--inv-muted);font-size:12.5px;font-weight:500;}
    .arp-drawer-body{padding:16px;overflow-y:auto;display:grid;gap:14px;}
    .arp-detail-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;}
    .arp-detail{border:1px solid var(--inv-border);border-radius:8px;background:var(--inv-surface-soft);padding:11px;min-width:0;}.arp-detail span{display:block;color:var(--inv-muted);font-size:11px;font-weight:750;text-transform:uppercase;letter-spacing:.035em;}.arp-detail strong{display:block;margin-top:5px;color:var(--inv-text);font-size:13px;font-weight:650;overflow-wrap:anywhere;}
    .arp-toast{position:fixed;right:20px;bottom:20px;z-index:9999;min-width:260px;max-width:420px;opacity:0;transform:translateY(8px);pointer-events:none;transition:all .18s ease;background:var(--inv-surface);color:var(--inv-text);border:1px solid var(--inv-border);border-radius:8px;box-shadow:0 16px 42px rgba(15,23,42,.18);padding:12px 14px;font-size:13px;font-weight:650;}.arp-toast.show{opacity:1;transform:translateY(0);}.arp-toast.bad{border-color:rgba(239,68,68,.38);}
    @media (max-width:1240px){.arp-kpis{grid-template-columns:repeat(2,minmax(0,1fr));}.arp-toolbar{grid-template-columns:repeat(3,minmax(0,1fr));}.arp-record-head{display:none}.arp-record{grid-template-columns:1fr;gap:10px}.arp-value{text-align:left}.arp-action-cell{justify-content:flex-start}}
    @media (max-width:760px){.arp-head{display:grid}.arp-actions{justify-content:flex-start}.arp-kpis,.arp-toolbar{grid-template-columns:1fr}.arp-list-top{display:grid}.arp-metrics{grid-template-columns:repeat(2,minmax(0,1fr))}.arp-detail-grid{grid-template-columns:1fr}.arp-drawer{width:100vw}.arp-records{max-height:none}}
  </style>

  <header class="arp-head">
    <div class="arp-title-wrap">
      <span class="arp-kicker"><i data-lucide="sliders-horizontal" width="14" height="14"></i> Inventory Reports</span>
      <h1 class="arp-title">Adjustment Report</h1>
      <p class="arp-subtitle">Audit stock adjustments with before/after quantities, value impact, reasons, and approval status.</p>
    </div>
    <div class="arp-actions">
      <button class="arp-btn" type="button" data-refresh><i data-lucide="refresh-cw" width="14" height="14"></i> Refresh</button>
      <button class="arp-btn" type="button" data-export><i data-lucide="download" width="14" height="14"></i> Export CSV</button>
      <button class="arp-btn arp-btn-primary" type="button" data-print><i data-lucide="printer" width="14" height="14"></i> Print</button>
    </div>
  </header>

  <section class="arp-kpis">
    <article class="arp-kpi"><div><small>Total Adjustments</small><strong data-kpi-adjustments>0</strong><span class="note">Unique adjustment docs</span></div><span class="arp-icon blue"><i data-lucide="sliders-horizontal" width="19" height="19"></i></span></article>
    <article class="arp-kpi"><div><small>Positive / Negative</small><strong data-kpi-lines>0 / 0</strong><span class="note">Quantity direction</span></div><span class="arp-icon amber"><i data-lucide="plus-minus" width="19" height="19"></i></span></article>
    <article class="arp-kpi"><div><small>Pending</small><strong data-kpi-pending>0</strong><span class="note">Draft or approval pending</span></div><span class="arp-icon red"><i data-lucide="clock" width="19" height="19"></i></span></article>
    <article class="arp-kpi"><div><small>Value Impact</small><strong data-kpi-value>₹0</strong><span class="note">Net adjustment value</span></div><span class="arp-icon violet"><i data-lucide="indian-rupee" width="19" height="19"></i></span></article>
  </section>

  <article class="arp-card">
    <div class="arp-toolbar">
      <select class="arp-select" data-filter-branch><option value="0">Branch unavailable</option></select>
      <select class="arp-select" data-filter-warehouse><option value="0">All warehouses</option></select>
      <select class="arp-select" data-filter-category><option value="0">All categories</option></select>
      <select class="arp-select" data-filter-status><option value="all">All adjustment status</option><option value="draft">Draft</option><option value="pending">Pending</option><option value="approved">Approved</option><option value="rejected">Rejected</option><option value="increase">Increase</option><option value="decrease">Decrease</option><option value="mixed">Mixed</option></select>
      <input class="arp-input" type="date" data-date-from><input class="arp-input" type="date" data-date-to>
      <input class="arp-input" data-search placeholder="Search report records...">
      <button class="arp-btn" type="button" data-clear>Clear</button>
    </div>
  </article>

  <article class="arp-card">
    <div class="arp-list-top">
      <div><h2 class="arp-card-title">Report records</h2><p class="arp-card-subtitle">Full-width records with vertical scrolling and drawer-based details.</p></div>
      <span class="arp-row-count" data-row-count>0 rows</span>
    </div>
    <div class="arp-record-head"><span>Adjustment</span><span>Location</span><span>Quantity change</span><span>Status</span><span>Impact</span><span></span></div>
    <div class="arp-records" data-records><div class="arp-empty">Loading report...</div></div>
  </article>

  <div class="arp-drawer-overlay" data-overlay>
    <aside class="arp-drawer" role="dialog" aria-modal="true">
      <div class="arp-drawer-head"><div><h3 data-drawer-title>Report detail</h3><p data-drawer-subtitle>Selected record</p></div><button class="arp-btn arp-icon-btn" type="button" data-close><i data-lucide="x" width="15" height="15"></i></button></div>
      <div class="arp-drawer-body" data-drawer-body></div>
    </aside>
  </div>
  <div class="arp-toast" data-toast></div>

  <script>
  (function(){
    var root = document.getElementById('inventoryAdjustmentReportPage');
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
    function detail(labelText,value){ return '<div class="arp-detail"><span>'+esc(labelText)+'</span><strong>'+esc(value == null || value === '' ? '—' : value)+'</strong></div>'; }
    function renderKpis(s){ q('[data-kpi-adjustments]').textContent=fmtQty(s.total_adjustments); q('[data-kpi-lines]').textContent=fmtQty(s.positive_lines)+' / '+fmtQty(s.negative_lines); q('[data-kpi-pending]').textContent=fmtQty(s.pending_lines); q('[data-kpi-value]').textContent=fmtMoney(s.value_impact); }
    function renderRow(r,idx){ var status=r.approval_status||'draft'; return '<div class="arp-record"><div><div class="arp-item-title">'+esc(r.adjustment_no)+'</div><div class="arp-item-sub">'+esc(r.adjustment_date||'')+' • '+esc(r.item_code||'')+'</div></div><div><div class="arp-muted">'+esc(r.warehouse_name||'Warehouse')+'</div><div class="arp-item-sub">'+esc(r.location_code||'No location')+' • '+esc(r.reason_code||'manual')+'</div></div><div class="arp-metrics"><div class="arp-metric"><span>System</span><strong>'+fmtQty(r.system_qty)+'</strong></div><div class="arp-metric"><span>Adjusted</span><strong>'+fmtQty(r.adjusted_qty)+'</strong></div><div class="arp-metric"><span>Diff</span><strong>'+fmtQty(r.difference_qty)+'</strong></div></div><div><span class="arp-badge '+esc(status)+'">'+esc(label(status))+'</span></div><div class="arp-value">'+fmtMoney(r.value_impact)+'</div><div class="arp-action-cell"><button class="arp-btn arp-icon-btn" type="button" data-open="'+idx+'"><i data-lucide="panel-right-open" width="15" height="15"></i></button></div></div>'; }
    function openDrawer(r){ var overlay=q('[data-overlay]'); q('[data-drawer-title]').textContent=r.adjustment_no||'Adjustment detail'; q('[data-drawer-subtitle]').textContent=(r.item_code||'')+' — '+(r.item_name||'Item'); q('[data-drawer-body]').innerHTML='<div class="arp-detail-grid">'+detail('Adjustment date',r.adjustment_date)+detail('Item', (r.item_code||'')+' — '+(r.item_name||''))+detail('Warehouse',r.warehouse_name)+detail('Location',r.location_code||'—')+detail('System quantity',fmtQty(r.system_qty))+detail('Adjusted quantity',fmtQty(r.adjusted_qty))+detail('Difference',fmtQty(r.difference_qty))+detail('Value impact',fmtMoney(r.value_impact))+detail('Reason',label(r.reason_code))+detail('Approval status',label(r.approval_status))+detail('Approved at',r.approved_at||'—')+detail('Remarks',r.remarks||'—')+'</div>'; overlay.classList.add('open'); if(window.lucide) window.lucide.createIcons(); }
    function exportCsv(){ var cols=['Adjustment No','Date','Item Code','Item Name','Warehouse','Location','Reason','System Qty','Adjusted Qty','Difference','Status','Value Impact']; var lines=[cols.join(',')]; state.rows.forEach(function(r){ lines.push([r.adjustment_no,r.adjustment_date,r.item_code,r.item_name,r.warehouse_name,r.location_code,r.reason_code,r.system_qty,r.adjusted_qty,r.difference_qty,r.approval_status,r.value_impact].map(function(v){return '"'+String(v == null ? '' : v).replace(/"/g,'""')+'"';}).join(',')); }); var blob=new Blob([lines.join('\n')],{type:'text/csv'}); var a=document.createElement('a'); a.href=URL.createObjectURL(blob); a.download='adjustment-report.csv'; a.click(); URL.revokeObjectURL(a.href); toast('CSV exported.'); }
    function render(data){ state.rows = data.rows || []; populateDropdowns(data.dropdowns || {}); renderKpis(data.summary || {}, data.meta || {}); var records=q('[data-records]'); var count=q('[data-row-count]'); if(count) count.textContent = state.rows.length + ' rows'; if(!records) return; if(!state.rows.length){ records.innerHTML='<div class="arp-empty">No report records found for the selected filters.</div>'; return; } records.innerHTML = state.rows.map(renderRow).join(''); records.querySelectorAll('[data-open]').forEach(function(btn){ btn.addEventListener('click', function(){ var idx=parseInt(this.getAttribute('data-open'),10); openDrawer(state.rows[idx]); }); }); if(window.lucide) window.lucide.createIcons(); }
    function load(){ var records=q('[data-records]'); if(records) records.innerHTML='<div class="arp-empty">Loading report...</div>'; var url=REPORT_URL; var query=params(); if(query) url += '?' + query; requestJson(url).then(function(json){ render(json.data || json); }).catch(function(err){ if(records) records.innerHTML='<div class="arp-empty">'+esc(err.message || 'Unable to load report.')+'</div>'; toast(err.message || 'Unable to load report.', true); }); }
    function clearFilters(){ qa('select').forEach(function(el){ el.selectedIndex=0; }); qa('input').forEach(function(el){ el.value=''; }); load(); }
    var close=q('[data-close]'), overlay=q('[data-overlay]'); if(close) close.addEventListener('click', function(){ overlay.classList.remove('open'); }); if(overlay) overlay.addEventListener('click', function(e){ if(e.target===overlay) overlay.classList.remove('open'); });
    qa('select,input').forEach(function(el){ var t; el.addEventListener(el.tagName === 'INPUT' && el.type !== 'date' ? 'input' : 'change', function(){ window.clearTimeout(t); t=window.setTimeout(load, el.tagName === 'INPUT' && el.type !== 'date' ? 260 : 0); }); });
    var refresh=q('[data-refresh]'), clear=q('[data-clear]'), print=q('[data-print]'), exportBtn=q('[data-export]'); if(refresh) refresh.addEventListener('click', function(){ load(); toast('Report refreshed.'); }); if(clear) clear.addEventListener('click', clearFilters); if(print) print.addEventListener('click', function(){ window.print(); }); if(exportBtn) exportBtn.addEventListener('click', exportCsv);
    load(); if(window.lucide) window.lucide.createIcons();
  }());
  </script>
</section>
