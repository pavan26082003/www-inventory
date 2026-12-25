<?php
$perms = isset($inventory_permissions) && is_array($inventory_permissions) ? $inventory_permissions : array();
$canPost = in_array('inventory.*', $perms, true) || in_array('inventory.stock.approve_adjustment', $perms, true);
$canCount = !$canPost && (in_array('inventory.*', $perms, true) || in_array('inventory.stock.count', $perms, true));
$api = rtrim(site_url('api/v1/inventory/stock-control/stock-audit'), '/');
?>
<section class="sau-page" id="inventoryStockAudit" data-api="<?= esc($api) ?>" data-can-post="<?= $canPost ? '1' : '0' ?>" data-can-count="<?= $canCount ? '1' : '0' ?>" data-csrf-name="<?= esc(function_exists('csrf_token') ? csrf_token() : 'rise_csrf_token') ?>" data-csrf-header="<?= esc(function_exists('csrf_header') ? csrf_header() : 'X-CSRF-TOKEN') ?>">
<style>
#inventoryStockAudit{display:grid;gap:14px;min-width:0;color:var(--inv-text);font-family:var(--inv-font,Outfit,sans-serif)}
#inventoryStockAudit *{box-sizing:border-box}
#inventoryStockAudit .sau-hero,#inventoryStockAudit .sau-panel,#inventoryStockAudit .sau-tabs,#inventoryStockAudit .sau-metric{background:var(--inv-surface);border:1px solid var(--inv-border);border-radius:8px}
#inventoryStockAudit .sau-hero{min-height:106px;padding:20px 22px;display:flex;align-items:center;justify-content:space-between;gap:18px}
#inventoryStockAudit .sau-hero-copy{display:flex;align-items:center;gap:14px;min-width:0}
#inventoryStockAudit .sau-hero-icon{width:54px;height:54px;flex:0 0 54px;border-radius:10px;display:inline-flex;align-items:center;justify-content:center;line-height:0;background:var(--inv-primary-soft);color:var(--inv-primary)}
#inventoryStockAudit .sau-hero-icon svg{width:26px;height:26px;display:block}
#inventoryStockAudit .sau-kicker{font-size:11px;font-weight:700;letter-spacing:.08em;color:var(--inv-muted);text-transform:uppercase;margin-bottom:4px}
#inventoryStockAudit .sau-hero h1{margin:0;font-size:24px;line-height:1.1;font-weight:650}
#inventoryStockAudit .sau-hero p{margin:6px 0 0;color:var(--inv-muted);font-size:12.5px}
#inventoryStockAudit .sau-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
#inventoryStockAudit .sau-btn{min-height:39px;padding:0 13px;border:1px solid var(--inv-border);border-radius:8px;background:var(--inv-surface);color:var(--inv-text);font:inherit;font-size:12px;font-weight:650;display:inline-flex;align-items:center;justify-content:center;gap:7px;cursor:pointer}
#inventoryStockAudit .sau-btn.primary{background:var(--inv-primary);border-color:var(--inv-primary);color:#fff}
#inventoryStockAudit .sau-btn.primary svg{color:#fff}
#inventoryStockAudit .sau-btn.danger{border-color:rgba(215,60,80,.35);color:#d24a5e}
#inventoryStockAudit .sau-btn svg{width:15px;height:15px;display:block}
#inventoryStockAudit .sau-btn:disabled{opacity:.5;cursor:not-allowed}
#inventoryStockAudit .sau-metrics{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
#inventoryStockAudit .sau-metric{min-height:83px;padding:14px 16px;display:grid;grid-template-columns:42px minmax(0,1fr);gap:12px;align-items:center}
#inventoryStockAudit .sau-metric-icon{width:42px;height:42px;border-radius:10px;display:inline-flex;align-items:center;justify-content:center;line-height:0}
#inventoryStockAudit .sau-metric-icon svg{width:20px;height:20px;display:block}
#inventoryStockAudit .sau-metric-icon.blue{background:var(--inv-blue-soft);color:var(--inv-blue)}
#inventoryStockAudit .sau-metric-icon.green{background:var(--inv-emerald-soft);color:var(--inv-emerald)}
#inventoryStockAudit .sau-metric-icon.amber{background:var(--inv-amber-soft);color:var(--inv-amber)}
#inventoryStockAudit .sau-metric-icon.red{background:var(--inv-red-soft);color:var(--inv-red)}
#inventoryStockAudit .sau-metric>div>span{display:block;color:var(--inv-muted);font-size:11px;font-weight:600}
#inventoryStockAudit .sau-metric strong{display:block;margin-top:3px;font-size:24px;line-height:1;font-weight:650}
#inventoryStockAudit .sau-metric small{display:block;margin-top:4px;color:var(--inv-muted);font-size:10px}
#inventoryStockAudit .sau-tabs{min-height:49px;padding:5px 7px;display:flex;gap:5px;overflow:auto}
#inventoryStockAudit .sau-tabs button{height:38px;border:0;border-radius:7px;padding:0 15px;background:transparent;color:var(--inv-muted);font:inherit;font-size:12px;font-weight:650;display:inline-flex;align-items:center;gap:7px;cursor:pointer}
#inventoryStockAudit .sau-tabs button svg{width:16px;height:16px;display:block}
#inventoryStockAudit .sau-tabs button.is-active{background:var(--inv-primary,#5367ef)!important;color:#fff!important}
#inventoryStockAudit .sau-tabs button.is-active svg{color:#fff!important}
#inventoryStockAudit .sau-panel{display:none;overflow:hidden}
#inventoryStockAudit .sau-panel.is-active{display:block}
#inventoryStockAudit .sau-panel-head{min-height:72px;padding:15px 18px;border-bottom:1px solid var(--inv-border);display:flex;align-items:center;justify-content:space-between;gap:12px}
#inventoryStockAudit .sau-panel-head h2{margin:0;font-size:18px;font-weight:650}
#inventoryStockAudit .sau-panel-head p{margin:4px 0 0;color:var(--inv-muted);font-size:12px}
#inventoryStockAudit .sau-toolbar,#inventoryStockAudit .sau-open{display:grid;gap:8px;padding:12px 16px;border-bottom:1px solid var(--inv-border)}
#inventoryStockAudit .sau-open{grid-template-columns:180px 160px minmax(180px,1fr) auto}
#inventoryStockAudit .sau-toolbar{grid-template-columns:minmax(200px,1fr) 180px auto}
#inventoryStockAudit input,#inventoryStockAudit select{height:39px;width:100%;border:1px solid var(--inv-border);border-radius:8px;background:var(--inv-surface);color:var(--inv-text);font:inherit;font-size:12px;padding:0 11px}
#inventoryStockAudit .sau-table-wrap{overflow:auto}
#inventoryStockAudit table{width:100%;border-collapse:collapse;min-width:860px}
#inventoryStockAudit th,#inventoryStockAudit td{padding:11px 14px;border-bottom:1px solid var(--inv-border);text-align:left;font-size:12px;vertical-align:middle}
#inventoryStockAudit th{background:var(--inv-surface-soft);color:var(--inv-muted);font-size:10px;letter-spacing:.04em;text-transform:uppercase}
#inventoryStockAudit .num{text-align:right}
#inventoryStockAudit .sau-item strong{display:block;font-weight:650}
#inventoryStockAudit .sau-item span{display:block;margin-top:3px;color:var(--inv-muted);font-size:10.5px}
#inventoryStockAudit .sau-chip{display:inline-flex;align-items:center;min-height:23px;padding:3px 8px;border-radius:6px;font-size:11px;font-weight:650}
#inventoryStockAudit .sau-chip.slate{background:var(--inv-slate-soft);color:var(--inv-slate)}
#inventoryStockAudit .sau-chip.blue{background:var(--inv-blue-soft);color:var(--inv-blue)}
#inventoryStockAudit .sau-chip.green{background:var(--inv-emerald-soft);color:var(--inv-emerald)}
#inventoryStockAudit .sau-chip.amber{background:var(--inv-amber-soft);color:var(--inv-amber)}
#inventoryStockAudit .sau-chip.red{background:var(--inv-red-soft);color:var(--inv-red)}
#inventoryStockAudit .sau-count{width:110px;text-align:right}
#inventoryStockAudit .sau-empty{padding:32px 16px;text-align:center;color:var(--inv-muted)}
#inventoryStockAudit .sau-note{margin:0;padding:12px 16px;color:var(--inv-muted);font-size:12px}
#inventoryStockAudit .sau-toast{position:fixed;right:24px;bottom:24px;z-index:80;max-width:380px;padding:10px 13px;border-radius:8px;background:#111827;color:#fff;font-size:12px;opacity:0;pointer-events:none}
#inventoryStockAudit .sau-toast.show{opacity:1}
@media(max-width:900px){#inventoryStockAudit .sau-hero{flex-direction:column;align-items:flex-start}#inventoryStockAudit .sau-metrics,#inventoryStockAudit .sau-open,#inventoryStockAudit .sau-toolbar{grid-template-columns:1fr}}
</style>
<header class="sau-hero">
  <div class="sau-hero-copy">
    <span class="sau-hero-icon"><i data-lucide="clipboard-check"></i></span>
    <div>
      <div class="sau-kicker">Inventory / Stock Control</div>
      <h1 id="sauTitle">Stock Audit</h1>
      <p id="sauSub">Count all physical units, including damaged units. Pause picking affected stock until the manager posts the damage transfer.</p>
    </div>
  </div>
  <div class="sau-actions">
    <button type="button" class="sau-btn" data-back hidden><i data-lucide="arrow-left"></i> All Audits</button>
    <button type="button" class="sau-btn" data-reload><i data-lucide="refresh-cw"></i> Reload</button>
    <?php if ($canCount): ?><button type="button" class="sau-btn primary" data-save hidden><i data-lucide="save"></i> Save Counts</button><button type="button" class="sau-btn primary" data-submit hidden><i data-lucide="send"></i> Submit for Review</button><?php endif; ?>
    <?php if ($canPost): ?><button type="button" class="sau-btn primary" data-post hidden><i data-lucide="check-check"></i> Post Counts & Damage</button><button type="button" class="sau-btn danger" data-cancel hidden>Cancel Audit</button><?php endif; ?>
  </div>
</header>
<div class="sau-metrics">
  <article class="sau-metric"><span class="sau-metric-icon blue"><i data-lucide="list"></i></span><div><span id="sauKpiALabel">Open Audits</span><strong id="sauKpiA">0</strong><small id="sauKpiAHint">Waiting to be counted</small></div></article>
  <article class="sau-metric"><span class="sau-metric-icon green"><i data-lucide="badge-check"></i></span><div><span>Matched</span><strong id="sauKpiB">0</strong><small>Physical equals system</small></div></article>
  <article class="sau-metric"><span class="sau-metric-icon amber"><i data-lucide="package-minus"></i></span><div><span>Short</span><strong id="sauKpiC">0</strong><small>Physical is lower</small></div></article>
  <article class="sau-metric"><span class="sau-metric-icon red"><i data-lucide="package-plus"></i></span><div><span>Excess</span><strong id="sauKpiD">0</strong><small>Physical is higher</small></div></article>
</div>
<nav class="sau-tabs">
  <button type="button" class="is-active" data-tab="audits"><i data-lucide="folders"></i> Audits</button>
  <button type="button" data-tab="count" hidden><i data-lucide="scan-barcode"></i> Count</button>
  <button type="button" data-tab="review" hidden><i data-lucide="shield-check"></i> Review</button>
</nav>
<section class="sau-panel is-active" data-panel="audits">
  <div class="sau-panel-head"><div><h2>Audit sessions</h2><p>Opening an audit freezes the on-hand quantity for every stock-holding location in that warehouse.</p></div></div>
  <form class="sau-open" data-open-form>
    <select data-warehouse required><option value="">Select warehouse</option></select>
    <input type="date" data-date required>
    <input type="text" data-notes maxlength="500" placeholder="Audit notes, team, or shelf range">
    <button class="sau-btn primary" type="submit"><i data-lucide="plus"></i> Open Audit</button>
  </form>
  <div class="sau-table-wrap"><table><thead><tr><th>Audit</th><th>Warehouse</th><th>Date</th><th>Status</th><th class="num">Lines</th><th></th></tr></thead><tbody data-audits><tr><td colspan="6" class="sau-empty">Loading audits…</td></tr></tbody></table></div>
</section>
<section class="sau-panel" data-panel="count">
  <div class="sau-panel-head"><div><h2>Physical count</h2><p>The system quantity stays at the frozen snapshot. A matching count is saved and does not change stock.</p></div></div>
  <div class="sau-toolbar"><input type="search" data-search placeholder="Search item or location"><select data-line-filter><option value="">All lines</option><option value="pending">Not counted</option><option value="matched">Matched</option><option value="short">Short</option><option value="excess">Excess</option><option value="posted">Posted</option></select><span></span></div>
  <div class="sau-table-wrap"><table><thead><tr><th>Item</th><th>Location</th><th class="num">System</th><th class="num">Now</th><th class="num">Physical total</th><th class="num">Damaged (subset)</th><th class="num">Variance</th><th>Result</th></tr></thead><tbody data-lines><tr><td colspan="8" class="sau-empty">Open an audit to start counting.</td></tr></tbody></table></div>
</section>
<section class="sau-panel" data-panel="review">
  <div class="sau-panel-head"><div><h2>Review and post</h2><p id="sauReviewCopy">Submit the count, then a manager posts only the short and excess lines.</p></div></div>
  <p class="sau-note" id="sauReviewNote">Uncounted lines stay open. Posted lines are not counted again.</p>
  <div class="sau-table-wrap"><table><thead><tr><th>Item</th><th>Location</th><th class="num">System</th><th class="num">Physical total</th><th class="num">Damaged</th><th class="num">Variance</th><th>Result</th><th>Voucher</th></tr></thead><tbody data-review><tr><td colspan="8" class="sau-empty">No audit is open.</td></tr></tbody></table></div>
</section>
<div class="sau-toast" data-toast role="status"></div>
<script>
(function(){
var root=document.getElementById('inventoryStockAudit');
if(!root||root.dataset.ready==='1')return;
root.dataset.ready='1';
var canPost=root.dataset.canPost==='1',canCount=root.dataset.canCount==='1';
var state={audits:[],audit:null,lines:[],summary:{},tab:'audits',filter:'',search:''};
function qs(s){return root.querySelector(s)}
function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})}
function num(v){var n=Number(v);return isFinite(n)?n:0}
function qty(v){return num(v).toLocaleString(undefined,{maximumFractionDigits:4})}
function icon(){if(window.lucide&&window.lucide.createIcons)window.lucide.createIcons()}
function toast(msg){var el=qs('[data-toast]');el.textContent=msg;el.classList.add('show');clearTimeout(toast.t);toast.t=setTimeout(function(){el.classList.remove('show')},3200)}
function token(){var m=document.cookie.match(/(?:^|; )rise_csrf_cookie=([^;]+)/);return m?decodeURIComponent(m[1]):''}
function api(path,data){
  var headers={'X-Requested-With':'XMLHttpRequest','Content-Type':'application/json'};
  var opts={credentials:'same-origin',headers:headers};
  var q=new URLSearchParams(window.location.search||'');
  if(data!==undefined){opts.method='POST';var t=token();if(t){headers[root.dataset.csrfHeader||'X-CSRF-TOKEN']=t;headers['X-CSRF-TOKEN']=t;data[root.dataset.csrfName]=t}opts.body=JSON.stringify(data)}
  return fetch(root.dataset.api+path+'?'+q.toString(),opts).then(function(r){return r.text().then(function(raw){var body;try{body=JSON.parse(raw)}catch(e){throw new Error('Stock audit returned an unexpected response.')}if(!r.ok||body.success===false)throw new Error(body.message||'Stock audit request failed.');return body})});
}
function chip(status){var map={pending:['slate','Not counted'],matched:['green','Match'],short:['amber','Short'],excess:['red','Excess'],posted:['blue','Posted'],counting:['blue','Counting'],review:['amber','In review'],cancelled:['slate','Cancelled']};var pair=map[status]||['slate',status||'—'];return '<span class="sau-chip '+pair[0]+'">'+esc(pair[1])+'</span>'}
function showTab(name){state.tab=name;root.querySelectorAll('[data-tab]').forEach(function(b){b.classList.toggle('is-active',b.getAttribute('data-tab')===name)});root.querySelectorAll('[data-panel]').forEach(function(p){p.classList.toggle('is-active',p.getAttribute('data-panel')===name)});icon()}
function setMode(open){
  qs('[data-back]').hidden=!open;
  var save=qs('[data-save]'),submit=qs('[data-submit]'),post=qs('[data-post]'),cancel=qs('[data-cancel]');
  var counting=open&&state.audit&&state.audit.status==='counting';
  var review=open&&state.audit&&state.audit.status==='review';
  if(save)save.hidden=!(canCount&&counting);
  if(submit)submit.hidden=!(canCount&&counting);
  if(post)post.hidden=!(canPost&&review);
  if(cancel)cancel.hidden=!(canPost&&open&&state.audit&&state.audit.status!=='posted'&&state.audit.status!=='cancelled');
  root.querySelectorAll('[data-tab="count"],[data-tab="review"]').forEach(function(b){b.hidden=!open});
}
function paintSummary(){
  var s=state.summary||{},open=!!state.audit;
  qs('#sauKpiALabel').textContent=open?'Lines':'Open Audits';
  qs('#sauKpiA').textContent=open?qty(s.line_count):qty(state.audits.filter(function(a){return a.status==='counting'||a.status==='review'}).length);
  qs('#sauKpiAHint').textContent=open?'Frozen stock rows':'Waiting to be counted';
  qs('#sauKpiB').textContent=qty(s.matched_count||0);
  qs('#sauKpiC').textContent=qty(s.short_count||0);
  qs('#sauKpiD').textContent=qty(s.excess_count||0);
  if(state.audit){qs('#sauTitle').textContent=state.audit.audit_no;qs('#sauSub').textContent=(state.audit.warehouse_name||'Warehouse')+' · '+state.audit.audit_date+' · System quantity frozen when the audit opened.';}
  else{qs('#sauTitle').textContent='Stock Audit';qs('#sauSub').textContent='Count all physical units, including damaged units. Pause picking affected stock until the manager posts the damage transfer.';}
}
function renderAudits(){
  var body=qs('[data-audits]');
  if(!state.audits.length){body.innerHTML='<tr><td colspan="6" class="sau-empty">No stock audits yet. Open one for a warehouse.</td></tr>';return}
  body.innerHTML=state.audits.map(function(a){
    var wh=(a.warehouse_code?a.warehouse_code+' · ':'')+(a.warehouse_name||'Warehouse');
    return '<tr><td><strong>'+esc(a.audit_no)+'</strong></td><td>'+esc(wh)+'</td><td>'+esc(a.audit_date)+'</td><td>'+chip(a.status)+'</td><td class="num">'+qty(a.line_count)+'</td><td><button type="button" class="sau-btn" data-open-id="'+esc(a.id)+'">Open</button></td></tr>';
  }).join('');
}
function lineRows(){
  return state.lines.filter(function(line){
    if(state.filter&&line.line_status!==state.filter)return false;
    if(!state.search)return true;
    var hay=[line.item_name,line.item_code,line.sku,line.location_code,line.location_name].join(' ').toLowerCase();
    return hay.indexOf(state.search)>=0;
  });
}
function renderLines(){
  var rows=lineRows(),body=qs('[data-lines]'),review=qs('[data-review]');
  if(!rows.length){body.innerHTML='<tr><td colspan="8" class="sau-empty">No lines match this filter.</td></tr>';review.innerHTML=body.innerHTML;return}
  body.innerHTML=rows.map(function(line){
    var locked=!canCount||!state.audit||state.audit.status!=='counting'||line.line_status==='posted';
    var value=line.counted_qty==null?'':String(Math.round(num(line.counted_qty)*10000)/10000);
    var variance=line.variance_qty==null?'—':((num(line.variance_qty)>0?'+':'')+qty(line.variance_qty));
    return '<tr><td><div class="sau-item"><strong>'+esc(line.item_name)+'</strong><span>'+esc(line.item_code||line.sku||'')+'</span></div></td><td>'+esc((line.location_code?line.location_code+' · ':'')+(line.location_name||'Location'))+'</td><td class="num">'+qty(line.system_qty)+'</td><td class="num">'+qty(line.current_qty)+'</td><td class="num">'+(locked?'<strong>'+(line.counted_qty==null?'—':qty(line.counted_qty))+'</strong>':'<input class="sau-count" data-line="'+esc(line.id)+'" type="number" min="0" step="0.0001" value="'+esc(value)+'">')+'</td><td class="num">'+(locked?qty(line.damaged_qty):'<input class="sau-count" data-damage="'+esc(line.id)+'" aria-label="Damaged quantity included in physical total" type="number" min="0" step="0.0001" value="'+esc(line.damaged_qty||0)+'">')+'</td><td class="num">'+esc(variance)+'</td><td>'+chip(line.line_status)+(line.post_error?'<span class="sau-item"><span>'+esc(line.post_error)+'</span></span>':'')+'</td></tr>';
  }).join('');
  review.innerHTML=rows.map(function(line){
    var variance=line.variance_qty==null?'—':((num(line.variance_qty)>0?'+':'')+qty(line.variance_qty));
    return '<tr><td><div class="sau-item"><strong>'+esc(line.item_name)+'</strong><span>'+esc(line.item_code||line.sku||'')+'</span></div></td><td>'+esc(line.location_name||line.location_code||'')+'</td><td class="num">'+qty(line.system_qty)+'</td><td class="num">'+(line.counted_qty==null?'—':qty(line.counted_qty))+'</td><td class="num">'+qty(line.damaged_qty)+'</td><td class="num">'+esc(variance)+'</td><td>'+chip(line.line_status)+'</td><td>'+esc(line.posted_voucher_no||'—')+'</td></tr>';
  }).join('');
}
function applyDetail(data){
  state.audit=data.audit||null;state.lines=data.lines||[];state.summary=data.summary||{};
  paintSummary();setMode(true);renderLines();
  var pending=num(state.summary.pending_count),openVar=num(state.summary.short_count)+num(state.summary.excess_count);
  qs('#sauReviewCopy').textContent=canCount?'Save the physical quantities, then submit them. A manager posts variances and damaged-stock transfers. Counted total includes damage.':'Review the operator count. Post Counts & Damage is available after the count is submitted.';
  qs('#sauReviewNote').textContent=pending?pending+' lines are still uncounted. They stay open and stock is not changed for them.':(openVar?openVar+' variance lines can be posted. Matched lines with damage still require quarantine posting.':'Matched lines may still contain damaged stock requiring quarantine posting.');
  if(data.failures&&data.failures.length)toast(data.failures[0].message||'Some variances were not posted.');
}
function loadList(){return api('',undefined).then(function(body){var data=body.data||{};state.audits=data.audits||[];var select=qs('[data-warehouse]'),current=select.value;select.innerHTML='<option value="">Select warehouse</option>'+(data.warehouses||[]).map(function(w){return '<option value="'+esc(w.id)+'">'+esc((w.warehouse_code?w.warehouse_code+' · ':'')+(w.warehouse_name||'Warehouse'))+'</option>'}).join('');select.value=current;if(!state.audit){paintSummary();renderAudits()}icon()})}
function openAudit(id){return api('/'+id).then(function(body){applyDetail(body.data||{});showTab('count')}).catch(function(e){toast(e.message)})}
qs('[data-date]').value=new Date().toISOString().slice(0,10);
qs('[data-open-form]').addEventListener('submit',function(e){e.preventDefault();var warehouse=qs('[data-warehouse]').value;if(!warehouse){toast('Select a warehouse.');return}api('/open',{warehouse_id:Number(warehouse),audit_date:qs('[data-date]').value,notes:qs('[data-notes]').value}).then(function(body){toast(body.message||'Audit opened.');applyDetail(body.data||{});showTab('count');return loadList()}).catch(function(err){toast(err.message)})});
root.addEventListener('click',function(e){
  var tab=e.target.closest('[data-tab]');if(tab&&!tab.hidden){showTab(tab.getAttribute('data-tab'));return}
  var openBtn=e.target.closest('[data-open-id]');if(openBtn){openAudit(openBtn.getAttribute('data-open-id'));return}
  var btn=e.target.closest('button');if(!btn||!state.audit&&!btn.hasAttribute('data-reload'))return;
  if(btn.hasAttribute('data-reload')){if(state.audit)openAudit(state.audit.id);else loadList();return}
  if(btn.hasAttribute('data-back')){state.audit=null;state.lines=[];state.summary={};setMode(false);showTab('audits');paintSummary();loadList();return}
  if(btn.hasAttribute('data-save')){if(!canCount)return;var lines=[];root.querySelectorAll('[data-line]').forEach(function(input){var id=Number(input.getAttribute('data-line'));var damage=qs('[data-damage="'+id+'"]');lines.push({id:id,counted_qty:input.value,damaged_qty:damage?damage.value:0})});if(lines.some(function(l){return num(l.damaged_qty)>0})&&!window.confirm('Confirm the damaged quantities are included in the physical total and have been physically segregated in quarantine.'))return;lines.forEach(function(l){l.damage_placement_confirmed=num(l.damaged_qty)>0?1:0});if(!lines.length){toast('There are no open count fields to save.');return}api('/save',{audit_id:Number(state.audit.id),lines:lines}).then(function(body){toast(body.message||'Counts saved.');applyDetail(body.data||{})}).catch(function(err){toast(err.message)});return}
  if(btn.hasAttribute('data-submit')){if(!canCount)return;api('/submit',{audit_id:Number(state.audit.id)}).then(function(body){toast(body.message||'Submitted.');applyDetail(body.data||{});showTab('review');loadList()}).catch(function(err){toast(err.message)});return}
  if(btn.hasAttribute('data-post')){if(!canPost)return;api('/post',{audit_id:Number(state.audit.id)}).then(function(body){toast(body.message||'Posted.');applyDetail(body.data||{});loadList()}).catch(function(err){toast(err.message)});return}
  if(btn.hasAttribute('data-cancel')){if(!window.confirm('Cancel this audit? Counted lines will be kept, and no stock will change.'))return;api('/cancel',{audit_id:Number(state.audit.id)}).then(function(body){toast(body.message||'Cancelled.');applyDetail(body.data||{});loadList()}).catch(function(err){toast(err.message)})}
});
qs('[data-search]').addEventListener('input',function(e){state.search=String(e.target.value||'').toLowerCase().trim();renderLines()});
qs('[data-line-filter]').addEventListener('change',function(e){state.filter=e.target.value||'';renderLines()});
loadList();icon();
})();
</script>
</section>
