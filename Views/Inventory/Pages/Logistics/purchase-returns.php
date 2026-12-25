<?php include __DIR__ . '/../_helpers.php'; ?>
<?php
$apiListUrl = site_url('api/v1/inventory/logistics/purchase-returns');
$apiDetailUrl = site_url('api/v1/inventory/logistics/purchase-returns/detail');
$apiDispatchUrl = site_url('api/v1/inventory/logistics/purchase-returns/dispatch');
?>
<style>
.iprn-page{font-family:"Outfit",var(--ems-font,system-ui,sans-serif);max-width:1440px;margin:0 auto;display:grid;gap:12px;color:var(--inv-text,var(--ems-text));min-width:0}
.iprn-hero,.iprn-card{background:var(--inv-surface,var(--ems-surface));border:1px solid var(--inv-border,var(--ems-border-card));border-radius:8px;padding:16px;box-shadow:var(--inv-shadow,var(--ems-shadow-card))}
.iprn-hero{display:flex;align-items:flex-start;justify-content:space-between;gap:12px}.iprn-hero h2{margin:0 0 4px;font-size:1.25rem;font-weight:600}.iprn-hero p{margin:0;color:var(--inv-muted,var(--ems-muted))}
.iprn-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:10px}
.iprn-kpi small{display:block;color:var(--inv-muted,var(--ems-muted))}.iprn-kpi strong{font-size:1.25rem;font-weight:600}
.iprn-card-head{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:10px}.iprn-table-wrap{max-width:100%;overflow-x:auto}
.iprn-table{width:100%;border-collapse:collapse;font-size:.92rem}
.iprn-table th,.iprn-table td{padding:9px 10px;border-bottom:1px solid var(--inv-border,var(--ems-border-light));text-align:left;vertical-align:top;white-space:nowrap}.iprn-table th{font-weight:600;color:var(--inv-muted,var(--ems-muted))}
.iprn-chip{display:inline-block;padding:2px 7px;border-radius:5px;background:var(--inv-primary-soft,var(--ems-primary-soft));font-size:.78rem}.iprn-chip.is-error{background:var(--inv-red-soft,var(--ems-red-soft));color:var(--inv-red,var(--ems-red))}
.iprn-empty{padding:24px;text-align:center;color:var(--inv-muted,var(--ems-muted))}
.iprn-btn{min-height:36px;border:1px solid var(--inv-control-border,var(--ems-border-control));border-radius:6px;padding:6px 11px;background:var(--inv-surface-soft,var(--ems-control-bg));color:inherit;cursor:pointer;font:inherit}.iprn-btn:hover{background:var(--inv-bg-soft,var(--ems-control-hover-bg))}.iprn-btn-primary{background:var(--inv-primary,var(--ems-primary));border-color:var(--inv-primary,var(--ems-primary));color:var(--inv-surface,var(--ems-surface))}.iprn-btn:disabled{opacity:.55;cursor:not-allowed}
.iprn-modal{position:fixed;inset:0;z-index:1200;display:none;align-items:center;justify-content:center;padding:16px;background:color-mix(in srgb,var(--inv-text,var(--ems-text)) 52%,transparent)}.iprn-modal.show{display:flex}.iprn-dialog{width:min(520px,100%);background:var(--inv-surface,var(--ems-surface));border:1px solid var(--inv-border,var(--ems-border-card));border-radius:8px;box-shadow:var(--inv-shadow-md,var(--ems-shadow-card));padding:16px}.iprn-dialog h3{margin:0 0 4px}.iprn-dialog p{margin:0 0 14px;color:var(--inv-muted,var(--ems-muted))}.iprn-form{display:grid;grid-template-columns:1fr 1fr;gap:10px}.iprn-field{display:grid;gap:5px}.iprn-field-full{grid-column:1/-1}.iprn-field span{font-size:.82rem;font-weight:500;color:var(--inv-muted,var(--ems-muted))}.iprn-input{width:100%;box-sizing:border-box;border:1px solid var(--inv-control-border,var(--ems-border-control));border-radius:6px;padding:8px 9px;background:var(--inv-surface-soft,var(--ems-control-bg));color:inherit;font:inherit}.iprn-actions{display:flex;justify-content:flex-end;gap:8px;margin-top:14px}.iprn-feedback{margin-top:10px;color:var(--inv-red,var(--ems-red));font-size:.85rem}
@media(max-width:700px){.iprn-hero{display:grid}.iprn-form{grid-template-columns:1fr}.iprn-field-full{grid-column:auto}.iprn-card{padding:12px}}
</style>
<div class="iprn-page">
  <section class="iprn-hero"><div><h2>Purchase Returns / PRN</h2><p>Track Procurement hand-off, quarantine stock, vendor dispatch, replacement, and settlement.</p></div><button type="button" class="iprn-btn" id="iprn-refresh">Refresh</button></section>
  <section class="iprn-card iprn-kpis" id="iprn-kpis"></section>
  <section class="iprn-card"><div class="iprn-card-head"><strong>PRN list</strong><span id="iprn-count"></span></div><div id="iprn-list"><div class="iprn-empty">Loading purchase returns…</div></div></section>
</div>
<div class="iprn-modal" id="iprn-dispatch-modal" role="dialog" aria-modal="true" aria-labelledby="iprn-dispatch-title">
  <div class="iprn-dialog">
    <h3 id="iprn-dispatch-title">Dispatch quarantined goods</h3>
    <p id="iprn-dispatch-context">This posts stock-out from the quarantine location and records the vendor dispatch.</p>
    <div class="iprn-form">
      <label class="iprn-field"><span>Dispatch date</span><input class="iprn-input" type="date" id="iprn-dispatch-date"></label>
      <label class="iprn-field"><span>Challan no.</span><input class="iprn-input" type="text" id="iprn-dispatch-challan"></label>
      <label class="iprn-field"><span>Tracking no.</span><input class="iprn-input" type="text" id="iprn-dispatch-tracking"></label>
      <label class="iprn-field"><span>Courier / vehicle</span><input class="iprn-input" type="text" id="iprn-dispatch-courier"></label>
      <label class="iprn-field iprn-field-full"><span>Dispatch remarks (required)</span><textarea class="iprn-input" rows="3" id="iprn-dispatch-remarks"></textarea></label>
    </div>
    <div class="iprn-feedback" id="iprn-dispatch-feedback"></div>
    <div class="iprn-actions"><button type="button" class="iprn-btn" data-close-dispatch>Cancel</button><button type="button" class="iprn-btn iprn-btn-primary" id="iprn-confirm-dispatch">Post stock-out &amp; dispatch</button></div>
  </div>
</div>
<script>
(function(){
  var listUrl=<?= json_encode($apiListUrl); ?>;
  var dispatchUrl=<?= json_encode($apiDispatchUrl); ?>;
  var rows=[];
  var active=null;
  function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]);});}
  function chip(v,error){return '<span class="iprn-chip'+(error?' is-error':'')+'">'+esc(v||'—')+'</span>';}
  function nice(v){return String(v||'').replace(/_/g,' ').replace(/\b\w/g,function(c){return c.toUpperCase();});}
  function today(){return new Date().toISOString().slice(0,10);}
  function request(url,options){options=options||{};options.credentials='same-origin';options.headers=Object.assign({'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},options.headers||{});return fetch(url,options).then(function(r){return r.json().catch(function(){return {};}).then(function(j){if(!r.ok||j.success===false)throw new Error(j.message||'Request failed.');return j;});});}
  function renderKpis(k){k=k||{};var keys=[['total','Total PRN'],['pending_procurement','Pending Procurement'],['vendor_accepted','Vendor Accepted'],['return_dispatched','Return Dispatched'],['replacement_pending','Replacement Pending'],['refund_pending','Refund Pending'],['credit_note_pending','Credit Note Pending'],['closed','Closed']];document.getElementById('iprn-kpis').innerHTML=keys.map(function(x){return '<div class="iprn-kpi"><small>'+esc(x[1])+'</small><strong>'+esc(k[x[0]]||0)+'</strong></div>';}).join('');}
  function renderList(items){items=items||[];if(!items.length){document.getElementById('iprn-list').innerHTML='<div class="iprn-empty">No PRN records found.</div>';return;}
    var html='<div class="iprn-table-wrap"><table class="iprn-table"><thead><tr><th>PRN / Request</th><th>PO / Vendor</th><th>Reason</th><th>Resolution</th><th>Procurement hand-off</th><th>PRN Status</th><th>Physical</th><th>Financial / Replacement</th><th>Next action</th><th>Action</th></tr></thead><tbody>';
    items.forEach(function(r,index){var accepted=['accepted','partially_accepted'].indexOf(String(r.vendor_accept_status||'').toLowerCase())!==-1;var dispatched=['dispatched','in_transit','vendor_received'].indexOf(String(r.physical_return_status||'').toLowerCase())!==-1;var resolution=String(r.expected_resolution||'').toLowerCase();var canDispatch=Number(r.procurement_return_id||0)>0&&accepted&&!dispatched&&resolution!=='scrap';html+='<tr><td><strong>'+esc(r.prn_no||r.request_no)+'</strong><br><small>'+esc(r.request_no||'')+'</small></td><td>'+esc(r.po_no||'—')+'<br><small>'+esc(r.vendor_name||'—')+'</small></td><td>'+esc(nice(r.return_reason))+'</td><td>'+esc(nice(r.expected_resolution))+'</td><td>'+chip(nice(r.integration_status),!!r.integration_error)+(r.integration_error?'<br><small>'+esc(r.integration_error)+'</small>':'')+'</td><td>'+chip(nice(r.prn_status))+'</td><td>'+chip(nice(r.physical_return_status))+'</td><td>'+chip(nice(r.financial_settlement_status))+'<br>'+chip(nice(r.replacement_status))+'</td><td>'+esc(r.next_action)+'</td><td>'+(canDispatch?'<button type="button" class="iprn-btn iprn-btn-primary" data-dispatch-index="'+index+'">Dispatch return</button>':'—')+'</td></tr>';});
    html+='</tbody></table></div>';document.getElementById('iprn-list').innerHTML=html;}
  function load(){document.getElementById('iprn-list').innerHTML='<div class="iprn-empty">Loading purchase returns…</div>';return request(listUrl).then(function(j){var d=(j&&j.data)||{};rows=d.items||[];renderKpis(d.kpis||{});renderList(rows);document.getElementById('iprn-count').textContent=rows.length+' records';}).catch(function(e){document.getElementById('iprn-list').innerHTML='<div class="iprn-empty">'+esc(e.message||'Unable to load PRN list.')+'</div>';});}
  function openDispatch(index){active=rows[index]||null;if(!active)return;document.getElementById('iprn-dispatch-context').textContent='Dispatch quarantined goods for '+(active.prn_no||active.request_no)+'. This action posts stock-out and cannot be treated as a draft.';document.getElementById('iprn-dispatch-date').value=today();document.getElementById('iprn-dispatch-challan').value='';document.getElementById('iprn-dispatch-tracking').value='';document.getElementById('iprn-dispatch-courier').value='';document.getElementById('iprn-dispatch-remarks').value='';document.getElementById('iprn-dispatch-feedback').textContent='';document.getElementById('iprn-dispatch-modal').classList.add('show');}
  function closeDispatch(){if(document.getElementById('iprn-confirm-dispatch').disabled)return;document.getElementById('iprn-dispatch-modal').classList.remove('show');active=null;}
  function confirmDispatch(){if(!active)return;var remarks=document.getElementById('iprn-dispatch-remarks').value.trim();if(!remarks){document.getElementById('iprn-dispatch-feedback').textContent='Dispatch remarks are required.';return;}var button=document.getElementById('iprn-confirm-dispatch');button.disabled=true;button.textContent='Posting…';request(dispatchUrl,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({procurement_return_id:Number(active.procurement_return_id),dispatch_date:document.getElementById('iprn-dispatch-date').value||today(),dispatch_challan_no:document.getElementById('iprn-dispatch-challan').value,dispatch_tracking_no:document.getElementById('iprn-dispatch-tracking').value,dispatch_courier:document.getElementById('iprn-dispatch-courier').value,dispatch_remarks:remarks})}).then(function(){document.getElementById('iprn-dispatch-modal').classList.remove('show');active=null;return load();}).catch(function(e){document.getElementById('iprn-dispatch-feedback').textContent=e.message||'Unable to dispatch return.';}).finally(function(){button.disabled=false;button.textContent='Post stock-out & dispatch';});}
  document.getElementById('iprn-refresh').addEventListener('click',load);load();
  document.getElementById('iprn-list').addEventListener('click',function(e){var button=e.target.closest('[data-dispatch-index]');if(button)openDispatch(Number(button.getAttribute('data-dispatch-index')));});
  document.querySelectorAll('[data-close-dispatch]').forEach(function(button){button.addEventListener('click',closeDispatch);});
  document.getElementById('iprn-confirm-dispatch').addEventListener('click',confirmDispatch);
  document.addEventListener('keydown',function(e){if(e.key==='Escape')closeDispatch();});
})();
</script>
