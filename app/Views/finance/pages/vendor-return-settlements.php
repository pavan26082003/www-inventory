<?php
$fvrsAuth = isset($finance_auth_query) ? (string) $finance_auth_query : '';
if ($fvrsAuth === '' && !empty($_GET['user_id'])) {
    $fvrsAuth = http_build_query(array(
        'user_id' => (int) ($_GET['user_id'] ?? 0),
        'appuser' => (string) ($_GET['appuser'] ?? ''),
        'company_id' => (int) ($_GET['company_id'] ?? 0),
    ));
}
$fvrsAuth = ltrim($fvrsAuth, '?');
$fvrsDeferLoad = !empty($defer_api_load);
$apiUrl = site_url('finance/vendor-return-settlements');
$contextUrl = site_url('finance/vendor-return-settlements/context');
$refundUrl = site_url('finance/vendor-return-settlements/refund-received');
$creditUrl = site_url('finance/vendor-return-settlements/credit-note-received');
$adjustUrl = site_url('finance/vendor-return-settlements/adjust-invoice');
$rejectUrl = site_url('finance/vendor-return-settlements/reject');
?>
<style>
.fvrs-page{font-family:'Outfit',sans-serif;max-width:1280px;margin:0 auto;display:grid;gap:12px;color:var(--text,#0f172a)}
.fvrs-card{background:var(--card,#fff);border:1px solid var(--line,#e2e8f0);border-radius:8px;padding:16px}
.fvrs-table{width:100%;border-collapse:collapse;font-size:.92rem}
.fvrs-table th,.fvrs-table td{padding:10px;border-bottom:1px solid var(--line,#e2e8f0);text-align:left;vertical-align:top}
.fvrs-chip{display:inline-block;padding:2px 8px;border-radius:5px;background:color-mix(in srgb,var(--brand,#5f27cd) 12%,#fff);font-size:.78rem}
.fvrs-btn{border:1px solid var(--line,#e2e8f0);background:#fff;border-radius:6px;padding:6px 10px;cursor:pointer;font-size:.82rem}
.fvrs-btn.primary{background:var(--brand,#5f27cd);color:#fff;border-color:transparent}
.fvrs-muted{color:var(--muted,#64748b);font-size:.85rem}
.fvrs-link{color:var(--brand,#5f27cd);font-weight:600}
.fvrs-modal-backdrop{position:fixed;inset:0;background:rgba(15,23,42,.45);z-index:1200;display:none;align-items:center;justify-content:center;padding:16px}
.fvrs-modal-backdrop.is-open{display:flex}
.fvrs-modal{width:min(520px,100%);background:#fff;border-radius:10px;border:1px solid var(--line,#e2e8f0);box-shadow:0 20px 50px rgba(15,23,42,.18)}
.fvrs-modal-head{padding:14px 16px;border-bottom:1px solid var(--line,#e2e8f0)}
.fvrs-modal-head h3{margin:0;font-size:1rem}
.fvrs-modal-body{padding:14px 16px;display:grid;gap:10px}
.fvrs-field label{display:block;font-size:.78rem;font-weight:600;margin-bottom:4px;color:var(--muted,#64748b)}
.fvrs-field input,.fvrs-field select,.fvrs-field textarea{width:100%;border:1px solid var(--line,#e2e8f0);border-radius:6px;padding:8px 10px;font:inherit}
.fvrs-hint{font-size:.78rem;color:var(--muted,#64748b);background:#f8fafc;border:1px solid var(--line,#e2e8f0);border-radius:6px;padding:8px 10px}
.fvrs-modal-foot{padding:12px 16px;border-top:1px solid var(--line,#e2e8f0);display:flex;justify-content:flex-end;gap:8px}
</style>
<div class="fvrs-page">
  <section class="fvrs-card">
    <h2 style="margin:0 0 6px">Vendor Return Settlements</h2>
    <p class="fvrs-muted" style="margin:0">Record vendor refunds (bank deposit linked to original PO payment) or credit notes (optionally adjust vendor invoice balance).</p>
  </section>
  <section class="fvrs-card">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:10px">
      <strong>Settlement queue</strong>
      <span style="display:flex;gap:6px">
        <button type="button" class="fvrs-btn" id="fvrs-refresh">Refresh</button>
        <button type="button" class="fvrs-btn" id="fvrs-toggle">Hide</button>
      </span>
    </div>
    <div id="fvrs-list"></div>
  </section>
</div>
<div class="fvrs-modal-backdrop" id="fvrs-modal" aria-hidden="true">
  <div class="fvrs-modal" role="dialog" aria-modal="true">
    <div class="fvrs-modal-head"><h3 id="fvrs-modal-title">Record settlement</h3></div>
    <div class="fvrs-modal-body" id="fvrs-modal-body"></div>
    <div class="fvrs-modal-foot">
      <button type="button" class="fvrs-btn" id="fvrs-modal-cancel">Cancel</button>
      <button type="button" class="fvrs-btn primary" id="fvrs-modal-save">Save</button>
    </div>
  </div>
</div>
<script>
(function(){
  var listUrl=<?= json_encode($apiUrl); ?>;
  var contextUrl=<?= json_encode($contextUrl); ?>;
  var refundUrl=<?= json_encode($refundUrl); ?>;
  var creditUrl=<?= json_encode($creditUrl); ?>;
  var adjustUrl=<?= json_encode($adjustUrl); ?>;
  var rejectUrl=<?= json_encode($rejectUrl); ?>;
  var bakedAuth=<?= json_encode($fvrsAuth); ?>;
  var deferLoad=<?= $fvrsDeferLoad ? 'true' : 'false'; ?>;
  function resolveAuth(){
    var authQ=String(bakedAuth||'').replace(/^\?/,'');
    if(!authQ && typeof window.financeAuthQuery==='string'){authQ=String(window.financeAuthQuery||'').replace(/^\?/,'');}
    if(!authQ){
      try{
        var loc=new URLSearchParams(window.location.search||'');
        var parts=[];
        ['user_id','appuser','company_id','brand_id'].forEach(function(k){if(loc.get(k))parts.push(k+'='+encodeURIComponent(loc.get(k)));});
        authQ=parts.join('&');
      }catch(e){}
    }
    return authQ;
  }
  function withAuth(url){var authQ=resolveAuth();if(!authQ)return url;return url+(url.indexOf('?')>=0?'&':'?')+authQ;}
  var modal=document.getElementById('fvrs-modal');
  var modalBody=document.getElementById('fvrs-modal-body');
  var modalTitle=document.getElementById('fvrs-modal-title');
  var modalSave=document.getElementById('fvrs-modal-save');
  var pendingAction=null;

  function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]);});}
  function toast(message, type){
    if(window.FinERP && typeof window.FinERP.showToast==='function'){
      window.FinERP.showToast(message, type||'info');
      return;
    }
    var host=document.getElementById('financeSoftToastHost');
    if(!host){
      host=document.createElement('div');
      host.id='financeSoftToastHost';
      host.className='finance-toast-host';
      document.body.appendChild(host);
    }
    var el=document.createElement('div');
    el.className='finance-toast'+((type==='error'||type==='danger')?' finance-toast-danger':(type==='success'?' finance-toast-success':''));
    el.textContent=String(message||'');
    host.appendChild(el);
    setTimeout(function(){ if(el.parentNode) el.parentNode.removeChild(el); }, 2800);
  }
  function chip(v){return '<span class="fvrs-chip">'+esc(v||'—')+'</span>';}
  function money(v){var n=parseFloat(v);return isNaN(n)?'—':('₹'+n.toFixed(2));}
  function parseJsonResponse(r){return r.text().then(function(t){try{return JSON.parse(t);}catch(e){throw new Error('Server returned non-JSON (HTTP '+r.status+'). Re-open Finance from the main launcher and try Refresh.');}});}
  function post(url,body){return fetch(withAuth(url),{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest','Accept':'application/json'},credentials:'same-origin',body:JSON.stringify(body||{})}).then(parseJsonResponse);}
  function get(url){return fetch(withAuth(url),{headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'},credentials:'same-origin'}).then(parseJsonResponse);}

  function closeModal(){modal.classList.remove('is-open');pendingAction=null;modalBody.innerHTML='';}
  function openModal(title,html,action){modalTitle.textContent=title;modalBody.innerHTML=html;pendingAction=action;modal.classList.add('is-open');}

  function renderRefundForm(ctx){
    var pay=ctx.original_bank_payment||{};
    var accounts=ctx.bank_accounts||[];
    var acctOpts=accounts.map(function(a){var sel=a===(ctx.suggested_receive_to_account||'')?' selected':'';return '<option value="'+esc(a)+'"'+sel+'>'+esc(a)+'</option>';}).join('');
    var hint='';
    if(pay.id){
      hint='<div class="fvrs-hint"><strong>Original payment:</strong> '+esc(pay.payment_request_no||('#'+pay.id))+
        ' · '+money(pay.amount)+' · paid '+esc(pay.paid_at||'—')+
        '<br>UTR out: '+esc(pay.bank_reference_no||'—')+' · Paid from: '+esc(pay.pay_from_account||'—')+
        '<br><span class="fvrs-muted">Refund is usually received back into the same bank account.</span></div>';
    } else {
      hint='<div class="fvrs-hint">No paid bank payment found for this PO. Select the account that received the vendor refund.</div>';
    }
    return hint+
      '<div class="fvrs-field"><label>Amount received (₹)</label><input type="number" step="0.01" min="0" id="fvrs-amount" value="'+esc(ctx.suggested_amount||'')+'"></div>'+
      '<div class="fvrs-field"><label>Receive into bank account</label><select id="fvrs-account">'+acctOpts+'</select></div>'+
      '<div class="fvrs-field"><label>Bank UTR / reference (incoming)</label><input type="text" id="fvrs-utr" placeholder="NEFT/RTGS UTR from vendor refund"></div>'+
      '<div class="fvrs-field"><label>Receipt date</label><input type="date" id="fvrs-date" value="'+esc(new Date().toISOString().slice(0,10))+'"></div>'+
      '<input type="hidden" id="fvrs-original-payment" value="'+esc(pay.id||'')+'">';
  }

  function renderCreditForm(ctx, adjust){
    var invoices=ctx.vendor_invoices||[];
    var invOpts='<option value="">— Select invoice —</option>';
    invoices.forEach(function(inv){
      var bal=inv.balance_amount||inv.total_amount||0;
      invOpts+='<option value="'+esc(inv.id)+'">'+esc(inv.invoice_no||('INV-'+inv.id))+' · balance '+money(bal)+'</option>';
    });
    return '<div class="fvrs-hint">'+(adjust?'Credit will reduce the selected vendor invoice balance.':'Record credit note received from vendor (no cash movement).')+'</div>'+
      '<div class="fvrs-field"><label>Credit note number</label><input type="text" id="fvrs-cn-no" placeholder="Vendor CN number"></div>'+
      '<div class="fvrs-field"><label>Credit amount (₹)</label><input type="number" step="0.01" min="0" id="fvrs-amount" value="'+esc(ctx.suggested_amount||'')+'"></div>'+
      (adjust?'<div class="fvrs-field"><label>Apply against vendor invoice</label><select id="fvrs-invoice">'+invOpts+'</select></div>':'')+
      '<div class="fvrs-field"><label>Date</label><input type="date" id="fvrs-date" value="'+esc(new Date().toISOString().slice(0,10))+'"></div>';
  }

  function startAction(kind,settlementId){
    get(contextUrl+'/'+settlementId).then(function(res){
      if(!res.success)throw new Error(res.message||'Failed to load context');
      var ctx=res.data||{};
      var title='Record settlement';
      var html='';
      var url='';
      if(kind==='refund'){title='Refund received (bank deposit)';html=renderRefundForm(ctx);url=refundUrl+'/'+settlementId;}
      if(kind==='credit'){title='Credit note received';html=renderCreditForm(ctx,false);url=creditUrl+'/'+settlementId;}
      if(kind==='adjust'){title='Adjust against vendor invoice';html=renderCreditForm(ctx,true);url=adjustUrl+'/'+settlementId;}
      openModal(title,html,function(){
        var body={settlement_date:document.getElementById('fvrs-date').value,amount:parseFloat(document.getElementById('fvrs-amount').value||0)};
        if(kind==='refund'){
          body.payment_reference_no=(document.getElementById('fvrs-utr').value||'').trim();
          body.receive_to_account=document.getElementById('fvrs-account').value;
          body.original_bank_payment_id=parseInt(document.getElementById('fvrs-original-payment').value||0,10)||0;
        } else {
          body.credit_note_no=(document.getElementById('fvrs-cn-no').value||'').trim();
          if(kind==='adjust'){body.vendor_invoice_id=parseInt(document.getElementById('fvrs-invoice').value||0,10)||0;}
        }
        return post(url,body);
      });
    }).catch(function(err){toast(err.message||'Unable to open settlement form.','error');});
  }

  function render(items){
    items=items||[];
    var pending=items.filter(function(r){var s=(r.settlement_status||'');return s==='pending'||s==='finance_review';});
    if(!items.length){document.getElementById('fvrs-list').innerHTML='<p class="fvrs-muted">No vendor return settlements found. Send a refund or credit-note PRN to Finance from Procurement after vendor acceptance.</p>';return;}
    var summary='<p class="fvrs-muted" style="margin:0 0 10px">'+pending.length+' pending · '+items.length+' total</p>';
    var html=summary+'<table class="fvrs-table"><thead><tr><th>ID</th><th>PRN</th><th>Type</th><th>Status</th><th>Amount</th><th>Bank / CN</th><th>Actions</th></tr></thead><tbody>';
    items.forEach(function(r){
      var amt=r.settlement_type==='refund'?money(r.refund_amount):money(r.credit_note_amount);
      var bankInfo=r.receive_to_account?('Into '+esc(r.receive_to_account)):(r.credit_note_no?('CN '+esc(r.credit_note_no)):'—');
      if(r.payment_reference_no)bankInfo=esc(r.payment_reference_no)+(r.receive_to_account?(' · '+esc(r.receive_to_account)):'');
      html+='<tr><td>'+esc(r.id)+'</td><td>#'+esc(r.procurement_return_id)+'</td><td>'+chip(r.settlement_type)+'</td><td>'+chip(r.settlement_status)+'</td><td>'+amt+'</td><td>'+bankInfo+'</td><td>';
      if((r.settlement_status||'')==='pending'||(r.settlement_status||'')==='finance_review'){
        if((r.settlement_type||'')==='refund')html+='<button class="fvrs-btn primary" data-refund="'+r.id+'">Refund Received</button> ';
        if((r.settlement_type||'')==='credit_note'){html+='<button class="fvrs-btn primary" data-credit="'+r.id+'">Credit Note</button> ';html+='<button class="fvrs-btn" data-adjust="'+r.id+'">Adjust Invoice</button> ';}
        html+='<button class="fvrs-btn" data-reject="'+r.id+'">Reject</button>';
      } else {
        html+='<span class="fvrs-muted">Settled</span>';
      }
      html+='</td></tr>';
    });
    html+='</tbody></table>';
    document.getElementById('fvrs-list').innerHTML=html;
  }

  function load(){
    document.getElementById('fvrs-list').innerHTML='<p class="fvrs-muted">Loading…</p>';
    get(listUrl).then(function(res){
      if(!res.success)throw new Error(res.message||'Failed to load');
      render((res.data&&res.data.items)||[]);
    }).catch(function(err){document.getElementById('fvrs-list').innerHTML='<p style="color:#b91c1c">'+esc(err.message||'Load failed')+'</p>';});
  }

  document.getElementById('fvrs-refresh').addEventListener('click',load);
  document.getElementById('fvrs-modal-cancel').addEventListener('click',closeModal);
  modal.addEventListener('click',function(e){if(e.target===modal)closeModal();});
  modalSave.addEventListener('click',function(){
    if(!pendingAction)return;
    modalSave.disabled=true;
    pendingAction().then(function(j){
      if(!j.success)throw new Error(j.message||'Failed');
      toast(j.message||'Settlement saved successfully.','success');
      closeModal();load();
    }).catch(function(err){toast(err.message||'Action failed.','error');}).finally(function(){modalSave.disabled=false;});
  });
  document.addEventListener('click',function(e){
    var b=e.target.closest('button');if(!b)return;
    if(b.hasAttribute('data-refund')){startAction('refund',b.getAttribute('data-refund'));return;}
    if(b.hasAttribute('data-credit')){startAction('credit',b.getAttribute('data-credit'));return;}
    if(b.hasAttribute('data-adjust')){startAction('adjust',b.getAttribute('data-adjust'));return;}
    if(b.hasAttribute('data-reject')){
      var id=b.getAttribute('data-reject');
      if(!confirm('Reject this settlement request?'))return;
      post(rejectUrl+'/'+id,{remarks:'Rejected by Finance'}).then(function(j){if(!j.success)throw new Error(j.message||'Failed');toast(j.message||'Settlement rejected.','success');load();}).catch(function(err){toast(err.message||'Reject failed.','error');});
    }
  });
  var listBox=document.getElementById('fvrs-list');
  var toggleBtn=document.getElementById('fvrs-toggle');
  if(toggleBtn&&listBox){
    toggleBtn.addEventListener('click',function(){
      var willHide=!listBox.hidden;
      listBox.hidden=willHide;
      toggleBtn.textContent=willHide?'Show':'Hide';
    });
  }
  document.addEventListener('finance:reload-vendor-settlements', function(){
    if(listBox&&listBox.hidden){
      listBox.hidden=false;
      if(toggleBtn)toggleBtn.textContent='Hide';
    }
    load();
  });
  if(!deferLoad){load();}
  else{document.getElementById('fvrs-list').innerHTML='<p class="fvrs-muted">Open this panel and click Refresh to load settlements.</p>';}
})();
</script>
