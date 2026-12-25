<?php include __DIR__ . '/../_helpers.php'; ?>
<?php
$apiListUrl = site_url('api/v1/inventory/logistics/purchase-returns');
$apiDetailUrl = site_url('api/v1/inventory/logistics/purchase-returns/detail');
?>
<style>
.iprn-page{font-family:'Outfit',sans-serif;max-width:1440px;margin:0 auto;display:grid;gap:12px;color:var(--text,#0f172a)}
.iprn-hero,.iprn-card{background:var(--card,#fff);border:1px solid var(--line,#e2e8f0);border-radius:8px;padding:16px;box-shadow:var(--shadow,0 8px 24px rgba(15,23,42,.045))}
.iprn-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:10px}
.iprn-kpi small{display:block;color:var(--muted,#64748b)}.iprn-kpi strong{font-size:1.35rem}
.iprn-table{width:100%;border-collapse:collapse;font-size:.92rem}
.iprn-table th,.iprn-table td{padding:10px;border-bottom:1px solid var(--line,#e2e8f0);text-align:left;vertical-align:top}
.iprn-chip{display:inline-block;padding:2px 8px;border-radius:5px;background:color-mix(in srgb,var(--brand,#5f27cd) 12%,#fff);font-size:.78rem}
.iprn-empty{padding:24px;text-align:center;color:var(--muted,#64748b)}
</style>
<div class="iprn-page">
  <section class="iprn-hero"><h2 style="margin:0 0 6px">Purchase Returns / PRN</h2><p style="margin:0;color:var(--muted,#64748b)">Inventory view of purchase return requests raised from inbound receiving exceptions.</p></section>
  <section class="iprn-card iprn-kpis" id="iprn-kpis"></section>
  <section class="iprn-card"><div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px"><strong>PRN list</strong><button type="button" id="iprn-refresh" style="border-radius:6px;padding:6px 12px">Refresh</button></div><div id="iprn-list"></div></section>
</div>
<script>
(function(){
  var listUrl=<?= json_encode($apiListUrl); ?>;
  function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]);});}
  function chip(v){return '<span class="iprn-chip">'+esc(v||'—')+'</span>';}
  function renderKpis(k){k=k||{};var keys=[['total','Total PRN'],['pending_procurement','Pending Procurement'],['vendor_accepted','Vendor Accepted'],['return_dispatched','Return Dispatched'],['replacement_pending','Replacement Pending'],['refund_pending','Refund Pending'],['credit_note_pending','Credit Note Pending'],['closed','Closed']];document.getElementById('iprn-kpis').innerHTML=keys.map(function(x){return '<div class="iprn-kpi"><small>'+esc(x[1])+'</small><strong>'+esc(k[x[0]]||0)+'</strong></div>';}).join('');}
  function renderList(items){items=items||[];if(!items.length){document.getElementById('iprn-list').innerHTML='<div class="iprn-empty">No PRN records found.</div>';return;}
    var html='<table class="iprn-table"><thead><tr><th>PRN No</th><th>PO No</th><th>Vendor</th><th>Reason</th><th>Resolution</th><th>PRN Status</th><th>Physical</th><th>Financial</th><th>Next action</th></tr></thead><tbody>';
    items.forEach(function(r){html+='<tr><td>'+esc(r.prn_no||r.request_no)+'</td><td>'+esc(r.po_no)+'</td><td>'+esc(r.vendor_name)+'</td><td>'+esc(r.return_reason)+'</td><td>'+esc(r.expected_resolution)+'</td><td>'+chip(r.prn_status)+'</td><td>'+chip(r.physical_return_status)+'</td><td>'+chip(r.financial_settlement_status)+'</td><td>'+esc(r.next_action)+'</td></tr>';});
    html+='</tbody></table>';document.getElementById('iprn-list').innerHTML=html;}
  function load(){fetch(listUrl,{headers:{'X-Requested-With':'XMLHttpRequest'}}).then(function(r){return r.json();}).then(function(j){var d=(j&&j.data)||{};renderKpis(d.kpis||{});renderList(d.items||[]);}).catch(function(){document.getElementById('iprn-list').innerHTML='<div class="iprn-empty">Unable to load PRN list.</div>';});}
  document.getElementById('iprn-refresh').addEventListener('click',load);load();
})();
</script>
