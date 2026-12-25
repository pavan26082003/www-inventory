<?php include __DIR__ . '/_helpers.php'; ?>

<?php
$incomingReturns = isset($incoming_return_requests) && is_array($incoming_return_requests) ? $incoming_return_requests : array();
$returns = isset($purchase_returns) && is_array($purchase_returns) ? $purchase_returns : array();
$acceptedPos = isset($purchase_orders) && is_array($purchase_orders) ? $purchase_orders : array();

$hasFinance = !empty($has_finance);
if (isset($integration_capabilities['finance']['use_erp_bridge'])) {
    $hasFinance = !empty($integration_capabilities['finance']['use_erp_bridge']);
}
$hasInventory = !empty($has_inventory);
if (isset($integration_capabilities['inventory']['use_erp_bridge'])) {
    $hasInventory = !empty($integration_capabilities['inventory']['use_erp_bridge']);
}

if (!function_exists('rr_safe')) {
    function rr_safe($value)
    {
        return function_exists('proc_safe')
            ? proc_safe($value)
            : htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('rr_money')) {
    function rr_money($value)
    {
        return '₹' . number_format((float) $value, 2);
    }
}
if (!function_exists('rr_label')) {
    function rr_label($value)
    {
        return ucwords(str_replace('_', ' ', (string) $value));
    }
}
if (!function_exists('rr_payload')) {
    function rr_payload($row)
    {
        if (!empty($row['inventory_payload_json'])) {
            $decoded = json_decode((string) $row['inventory_payload_json'], true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        return array();
    }
}

$requestCards = array();
if ($hasInventory) {
    foreach ($incomingReturns as $req) {
        $already = !empty($req['already_reviewed']);
        $localId = (int) ($req['local_return_id'] ?? 0);
        $localStatus = strtolower((string) ($req['local_return_status'] ?? ''));
        if ($already && $localId > 0 && $localStatus !== '' && $localStatus !== 'under_procurement_review') {
            continue;
        }
        $requestCards[] = array(
            'kind' => $already ? 'local' : 'incoming',
            'erp_id' => (int) ($req['id'] ?? 0),
            'return_id' => $localId,
            'request_no' => (string) ($req['prn_no'] ?? ($req['request_no'] ?? 'PR')),
            'po_no' => (string) ($req['po_no'] ?? ''),
            'vendor_name' => (string) ($req['vendor_name'] ?? ''),
            'vendor_email' => (string) ($req['vendor_email'] ?? ''),
            'invoice_no' => (string) ($req['invoice_no'] ?? ''),
            'invoice_date' => (string) ($req['invoice_date'] ?? ''),
            'grn_no' => (string) ($req['grn_no'] ?? ($req['source_reference_no'] ?? '')),
            'reason' => (string) ($req['return_reason'] ?? ''),
            'return_type' => strtolower((string) ($req['return_type'] ?? 'return_credit')),
            'resolution' => (string) ($req['expected_resolution'] ?? ''),
            'items' => isset($req['items']) && is_array($req['items']) ? $req['items'] : array(),
        );
    }
}
foreach ($returns as $r) {
    $status = strtolower((string) ($r['return_status'] ?? ''));
    if ($status !== 'under_procurement_review') {
        continue;
    }
    foreach ($requestCards as $c) {
        if ((int) ($c['return_id'] ?? 0) === (int) ($r['id'] ?? 0) && (int) ($r['id'] ?? 0) > 0) {
            continue 2;
        }
    }
    $payload = rr_payload($r);
    $requestCards[] = array(
        'kind' => 'local',
        'erp_id' => (int) ($r['erp_request_id'] ?? 0),
        'return_id' => (int) ($r['id'] ?? 0),
        'request_no' => (string) ($r['return_no'] ?? ('PR-' . (int) ($r['id'] ?? 0))),
        'po_no' => (string) ($r['po_no'] ?? ($payload['po_no'] ?? '')),
        'vendor_name' => (string) ($r['vendor_name'] ?? ($payload['vendor_name'] ?? '')),
        'vendor_email' => (string) ($r['vendor_email'] ?? ($payload['vendor_email'] ?? '')),
        'invoice_no' => (string) ($payload['invoice_no'] ?? ''),
        'invoice_date' => (string) ($payload['invoice_date'] ?? ''),
        'grn_no' => (string) ($payload['grn_no'] ?? ($payload['return_details']['grn_no'] ?? ($payload['source_reference_no'] ?? ''))),
        'reason' => (string) ($r['return_reason'] ?? ''),
        'return_type' => strtolower((string) ($r['return_type'] ?? 'return_credit')),
        'resolution' => (string) ($r['expected_resolution'] ?? ''),
        'items' => isset($r['items']) && is_array($r['items']) ? $r['items'] : array(),
    );
}

$csrfName = function_exists('csrf_token') ? csrf_token() : '';
$csrfHash = function_exists('csrf_hash') ? csrf_hash() : '';
?>

<style>
.rr-page,.rr-page *,.rr-toast,.rr-toast *{box-sizing:border-box}
.rr-page{
--c:var(--card,#fff);--bg:var(--bg,#f6f8fb);--t:var(--text,#0f172a);--m:var(--muted,#64748b);
--l:var(--line,#e2e8f0);--b:var(--brand,#25346f);--g:var(--green,#16a34a);--a:var(--amber,#d97706);
--soft:color-mix(in srgb,var(--c) 92%,var(--bg));--r6:6px;--r8:8px
}
.rr-page{width:100%;max-width:1440px;margin:0 auto;display:grid;gap:14px;color:var(--t);overflow-x:hidden}
.rr-hero{padding:16px 18px;border:1px solid var(--l);border-radius:var(--r8);background:var(--c)}
.rr-hero h2{margin:0 0 4px;font-size:22px;font-weight:650;letter-spacing:-.02em}
.rr-hero p{margin:0;color:var(--m);font-size:13px;line-height:1.5;max-width:860px}
.rr-panel{border:1px solid var(--l);border-radius:var(--r8);background:var(--c);overflow:hidden;min-height:520px;display:flex;flex-direction:column}
.rr-head{padding:14px 16px;border-bottom:1px solid var(--l);background:var(--soft);display:flex;justify-content:space-between;gap:12px;align-items:flex-start}
.rr-head strong{display:block;font-size:15px}
.rr-head span{display:block;margin-top:3px;color:var(--m);font-size:12px}
.rr-body{display:grid;grid-template-columns:minmax(240px,.85fr) minmax(0,1.35fr);flex:1;min-height:460px}
.rr-list{border-right:1px solid var(--l);overflow:auto;max-height:640px;background:color-mix(in srgb,var(--c) 96%,var(--bg))}
.rr-item{display:block;width:100%;text-align:left;border:0;border-bottom:1px solid var(--l);background:transparent;padding:13px 14px;cursor:pointer;color:var(--t);font:inherit}
.rr-item:hover{background:var(--soft)}
.rr-item.is-active{background:color-mix(in srgb,var(--b) 10%,var(--c));box-shadow:inset 3px 0 0 var(--b)}
.rr-item b{display:block;font-size:13px}
.rr-item small{display:block;margin-top:4px;color:var(--m);font-size:12px;line-height:1.35}
.rr-detail{padding:16px;overflow:auto;max-height:640px}
.rr-empty{padding:40px 16px;text-align:center;color:var(--m)}
.rr-empty strong{display:block;color:var(--t);margin-bottom:4px}
.rr-facts{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:0 0 12px}
.rr-fact{border:1px solid var(--l);border-radius:var(--r6);padding:10px 12px;background:var(--soft)}
.rr-fact span{display:block;font-size:10px;letter-spacing:.06em;text-transform:uppercase;color:var(--m);font-weight:700}
.rr-fact strong{display:block;margin-top:4px;font-size:13px;word-break:break-word}
.rr-table{width:100%;border-collapse:collapse;font-size:13px;margin:0 0 14px}
.rr-table th,.rr-table td{padding:8px 10px;border-bottom:1px solid var(--l);text-align:left;vertical-align:top}
.rr-table th{font-size:11px;text-transform:uppercase;letter-spacing:.05em;color:var(--m);background:var(--soft)}
.rr-badge{display:inline-flex;padding:3px 8px;border-radius:5px;font-size:11px;font-weight:700;background:color-mix(in srgb,var(--a) 14%,var(--c));color:var(--a);border:1px solid color-mix(in srgb,var(--a) 28%,var(--l))}
.rr-btn{border:1px solid var(--l);border-radius:var(--r6);background:var(--c);color:var(--t);padding:8px 14px;font:inherit;font-size:13px;font-weight:600;cursor:pointer}
.rr-btn.primary{background:var(--b);border-color:var(--b);color:#fff}
.rr-btn:disabled{opacity:.55;cursor:not-allowed}
.rr-actions{display:flex;justify-content:flex-end;gap:8px}
.rr-input,.rr-select,.rr-textarea{width:100%;border:1px solid var(--l);border-radius:var(--r6);background:var(--c);color:var(--t);padding:9px 11px;font:inherit;font-size:13px}
.rr-textarea{min-height:72px;resize:vertical}
.rr-toast{position:fixed;right:18px;bottom:18px;z-index:12000;max-width:420px;padding:12px 14px;border-radius:var(--r8);border:1px solid var(--l);background:var(--c);box-shadow:0 12px 32px rgba(15,23,42,.12);font-size:13px;font-weight:600}
.rr-toast.ok{color:var(--g)} .rr-toast.err{color:var(--red,#dc2626)}
.rr-local{padding:12px 16px;border-bottom:1px solid var(--l)}
.rr-local-grid{display:grid;grid-template-columns:1.1fr 1fr;gap:10px}
@media(max-width:900px){.rr-body,.rr-local-grid,.rr-facts{grid-template-columns:1fr}.rr-list{border-right:0;border-bottom:1px solid var(--l);max-height:220px}}
</style>

<div class="rr-page">
    <section class="rr-hero">
        <h2>Return Requests</h2>
        <p>
            <?= $hasInventory
                ? 'Inventory raises each return request with a PO number. Open a request, review the lines, then Accept — PO, invoice, and vendor are tagged and a PRN is created on the PRN Queue page.'
                : 'Create or open a return request, review details, then Accept to generate a PRN on the PRN Queue page.'; ?>
        </p>
    </section>

    <?php if (!$hasInventory): ?>
    <section class="rr-panel" style="min-height:0">
        <div class="rr-head"><div><strong>Create request</strong><span>Select PO lines to raise a return request.</span></div></div>
        <div class="rr-local">
            <div class="rr-local-grid">
                <div>
                    <label style="display:block;margin-bottom:8px;"><span style="display:block;margin-bottom:4px;font-size:12px;color:var(--m);font-weight:700;">Purchase order</span>
                        <select class="rr-select" id="rrPoSelect"><option value="">Select PO</option>
                            <?php foreach ($acceptedPos as $poRow): ?>
                                <option value="<?= (int) ($poRow['id'] ?? 0); ?>"><?= rr_safe(($poRow['po_no'] ?? 'PO') . ' · ' . ($poRow['vendor_name'] ?? '')); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label style="display:block;margin-bottom:8px;"><span style="display:block;margin-bottom:4px;font-size:12px;color:var(--m);font-weight:700;">Reason</span>
                        <textarea class="rr-textarea" id="rrReason"></textarea>
                    </label>
                    <div style="display:flex;gap:8px;justify-content:flex-end;">
                        <select class="rr-select" id="rrResolution" style="max-width:190px;" aria-label="Expected resolution">
                            <option value="credit_note">Return for Credit Note</option>
                            <option value="refund">Return for Refund</option>
                            <option value="replacement">Replacement</option>
                            <option value="repair">Repair</option>
                        </select>
                        <button class="rr-btn primary" type="button" id="rrSubmit">Submit request</button>
                    </div>
                </div>
                <div id="rrItemsHost"><div class="rr-empty"><strong>Select a PO</strong></div></div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <section class="rr-panel">
        <div class="rr-head">
            <div>
                <strong>Open requests</strong>
                <span><?= count($requestCards); ?> awaiting accept · only Accept is available here</span>
            </div>
            <button class="rr-btn" type="button" data-proc-go-page="prn-queue">Open PRN Queue →</button>
        </div>
        <div class="rr-body">
            <div class="rr-list" id="rrList">
                <?php if (empty($requestCards)): ?>
                    <div class="rr-empty"><strong>No open requests</strong><span><?= $hasInventory ? 'Waiting for Inventory.' : 'Create a request above.'; ?></span></div>
                <?php else: ?>
                    <?php foreach ($requestCards as $i => $card): ?>
                        <button type="button" class="rr-item<?= $i === 0 ? ' is-active' : ''; ?>" data-rr-pick="<?= (int) $i; ?>">
                            <b><?= rr_safe($card['request_no']); ?></b>
                            <small>PO <?= rr_safe($card['po_no'] !== '' ? $card['po_no'] : '—'); ?> · <?= rr_safe($card['vendor_name'] !== '' ? $card['vendor_name'] : 'Vendor TBD'); ?></small>
                        </button>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <div class="rr-detail" id="rrDetail">
                <div class="rr-empty"><strong>Select a request</strong><span>Full details appear here.</span></div>
            </div>
        </div>
    </section>
</div>

<script>
(function() {
    var REQUESTS = <?= json_encode($requestCards, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>;
    var EP = {
        review: <?= json_encode(site_url('procurement/returns/review-prn')); ?>,
        approve: <?= json_encode(site_url('procurement/returns/approve')); ?>,
        rejectLocal: <?= json_encode(site_url('procurement/returns/reject-local')); ?>,
        rejectPrn: <?= json_encode(site_url('procurement/returns/reject-prn')); ?>,
        sendBack: <?= json_encode(site_url('procurement/returns/send-back')); ?>,
        priorHistory: <?= json_encode(site_url('procurement/returns/prior-history')); ?>,
        createLocal: <?= json_encode(site_url('procurement/returns/create-local')); ?>,
        poItems: <?= json_encode(site_url('procurement/returns/po-items')); ?>
    };
    var CSRF_NAME = <?= json_encode($csrfName); ?>;
    var CSRF_HASH = <?= json_encode($csrfHash); ?>;

    function qs(s,r){return (r||document).querySelector(s);}
    function qsa(s,r){return Array.prototype.slice.call((r||document).querySelectorAll(s));}
    function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'})[c];});}
    function money(v){return '₹'+Number(v||0).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});}
    function label(v){return String(v||'').replace(/_/g,' ').replace(/\b\w/g,function(c){return c.toUpperCase();});}
    function toast(ok,t){var o=qs('#rrToast');if(o)o.remove();var b=document.createElement('div');b.id='rrToast';b.className='rr-toast '+(ok?'ok':'err');b.textContent=t||'';document.body.appendChild(b);setTimeout(function(){if(b.parentNode)b.parentNode.removeChild(b);},4200);}
    function busy(btn,on,t){if(!btn)return;if(on){btn.dataset.old=btn.innerHTML;btn.disabled=true;btn.innerHTML=t||'Working...';return;}btn.disabled=false;btn.innerHTML=btn.dataset.old||btn.innerHTML;}
    function post(url,data){
        var fd=new FormData();
        Object.keys(data||{}).forEach(function(k){fd.append(k,data[k]);});
        if(CSRF_NAME&&CSRF_HASH)fd.append(CSRF_NAME,CSRF_HASH);
        var auth=window.PROCUREMENT_AUTH_QUERY||{};
        var ctx=window.PROCUREMENT_COMPANY_CONTEXT||{};
        Object.keys(auth).forEach(function(key){
            if(auth[key]!==null&&auth[key]!==undefined&&String(auth[key])!==''&&!fd.has(key)){
                fd.append(key,String(auth[key]));
            }
        });
        if(parseInt(ctx.brand_id||0,10)>0&&!fd.has('brand_id')){
            fd.append('brand_id',String(ctx.brand_id));
        }
        if(typeof window.procAuthUrl==='function'){url=window.procAuthUrl(url);}
        else if(window.location&&window.location.search){
            var q=String(window.location.search||'').replace(/^\?/,'');
            if(q)url+=(String(url).indexOf('?')>=0?'&':'?')+q;
        }
        return fetch(url,{method:'POST',body:fd,headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'},credentials:'same-origin'}).then(function(r){return r.text().then(function(t){try{return JSON.parse(t);}catch(e){throw new Error(t?('Invalid server response: '+String(t).replace(/<[^>]+>/g,' ').replace(/\s+/g,' ').trim().substring(0,160)):'Invalid server response');}});});
    }
    function getJson(url){
        if(typeof window.procAuthUrl==='function'){url=window.procAuthUrl(url);}
        else if(window.location&&window.location.search){
            var q=String(window.location.search||'').replace(/^\?/,'');
            if(q)url+=(String(url).indexOf('?')>=0?'&':'?')+q;
        }
        return fetch(url,{headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'},credentials:'same-origin'}).then(function(r){return r.text().then(function(t){try{return JSON.parse(t);}catch(e){throw new Error('Invalid server response');}});});
    }
    function goPrnQueue(){if(typeof window.procurementLoadPage==='function'){window.procurementLoadPage('prn-queue', typeof findNav==='function'?findNav('prn-queue'):null);return;}window.location.href=<?= json_encode(site_url('procurement/admin/page/prn-queue')); ?>;}
    function reload(){if(typeof window.procurementLoadPage==='function'){window.procurementLoadPage('return-requests');return;}window.location.reload();}

    function render(i){
        var host=qs('#rrDetail'); var c=REQUESTS[i]; if(!host)return;
        qsa('[data-rr-pick]').forEach(function(b){b.classList.toggle('is-active',Number(b.getAttribute('data-rr-pick'))===Number(i));});
        if(!c){host.innerHTML='<div class="rr-empty"><strong>Select a request</strong></div>';return;}
        var type=label(c.resolution||(c.return_type==='replacement'?'replacement':'return_credit'));
        var rows=(c.items||[]).map(function(it){
            return '<tr><td>'+esc(it.item_name||'Item')+'<br><small style="color:var(--m)">'+esc(it.item_code||'')+'</small></td><td>'+esc(it.received_qty!=null?it.received_qty:(it.ordered_qty||'—'))+'</td><td>'+esc(it.return_qty||0)+' '+esc(it.uom||'')+'</td><td>'+money(it.line_total||0)+'</td></tr>';
        }).join('')||'<tr><td colspan="4">No items</td></tr>';
        host.innerHTML=
            '<div style="display:flex;justify-content:space-between;gap:10px;margin-bottom:12px;"><div><h3 style="margin:0;font-size:17px;">'+esc(c.request_no)+'</h3><small style="color:var(--m)">'+esc(type)+'</small></div><span class="rr-badge">Awaiting accept</span></div>'+
            '<div class="rr-facts">'+
            '<div class="rr-fact"><span>PO number</span><strong>'+esc(c.po_no||'Pending tag on accept')+'</strong></div>'+
            '<div class="rr-fact"><span>GRN</span><strong>'+esc(c.grn_no||'—')+'</strong></div>'+
            '<div class="rr-fact"><span>Vendor</span><strong>'+esc(c.vendor_name||'Pending tag on accept')+'</strong></div>'+
            '<div class="rr-fact"><span>Invoice</span><strong>'+esc(c.invoice_no||'Pending tag on accept')+(c.invoice_date?('<br><small style="color:var(--m)">'+esc(c.invoice_date)+'</small>'):'')+'</strong></div>'+
            '<div class="rr-fact"><span>Required action</span><strong>'+esc(label(c.resolution||c.return_type||'—'))+'</strong></div></div>'+
            '<div class="rr-fact" style="margin-bottom:12px;"><span>Reason</span><strong>'+esc(c.reason||'—')+'</strong></div>'+
            '<table class="rr-table"><thead><tr><th>Item</th><th>Received</th><th>Return qty</th><th>Value</th></tr></thead><tbody>'+rows+'</tbody></table>'+
            '<div id="rrHistory" class="rr-fact" style="margin-bottom:12px;"><span>Prior history</span><strong>Loading…</strong></div>'+
            '<div class="rr-actions">'+
            '<button class="rr-btn" type="button" data-rr-reject="'+esc(String(i))+'">Reject</button>'+
            '<button class="rr-btn" type="button" data-rr-sendback="'+esc(String(i))+'">Send back</button>'+
            '<button class="rr-btn primary" type="button" data-rr-accept="'+esc(String(i))+'">Approve &amp; create PRN</button>'+
            '</div>';
        if(c.return_id>0){
            getJson(EP.priorHistory+'/'+encodeURIComponent(c.return_id)).then(function(j){
                var box=qs('#rrHistory'); if(!box)return;
                var rets=((j.data&&j.data.returns)||[]).slice(0,5).map(function(r){return esc(r.return_no||'')+' · '+esc(label(r.return_status||''));}).join('<br>')||'No prior returns';
                var cns=((j.data&&j.data.credit_notes)||[]).slice(0,3).map(function(n){return esc(n.credit_note_no||'');}).join(', ')||'None';
                box.innerHTML='<span>Prior history</span><strong>'+rets+'<br><small style="color:var(--m)">Credit notes: '+cns+'</small></strong>';
            }).catch(function(){var box=qs('#rrHistory'); if(box)box.innerHTML='<span>Prior history</span><strong>—</strong>';});
        } else {
            var box=qs('#rrHistory'); if(box)box.innerHTML='<span>Prior history</span><strong>Available after registration</strong>';
        }
    }

    if(REQUESTS.length) render(0);

    var root=qs('.rr-page');
    if(root){
        root.addEventListener('click',function(e){
            var btn=e.target.closest('[data-rr-pick]');
            if(btn){e.preventDefault();render(btn.getAttribute('data-rr-pick'));return;}
            btn=e.target.closest('[data-rr-reject]');
            if(btn){
                e.preventDefault();
                var i=Number(btn.getAttribute('data-rr-reject')); var c=REQUESTS[i]; if(!c)return;
                var ask=(window.ErpDialog&&ErpDialog.prompt)?ErpDialog.prompt('Rejection reason (required):',''):Promise.resolve(window.prompt('Rejection reason (required):',''));
                ask.then(function(note){
                    if(note===null)return; note=String(note||'').trim(); if(!note){toast(false,'Rejection reason is required');return;}
                    busy(btn,true,'Rejecting...');
                    var p;
                    if(c.kind==='incoming'&&(!c.return_id||c.return_id<=0)&&c.erp_id>0){
                        p=post(EP.rejectPrn+'/'+encodeURIComponent(c.erp_id),{note:note});
                    } else if(c.return_id>0){
                        p=post(EP.rejectLocal+'/'+encodeURIComponent(c.return_id),{note:note});
                    } else { toast(false,'Nothing to reject'); busy(btn,false); return; }
                    p.then(function(j){if(!j.success)throw new Error(j.message||'Failed');toast(true,j.message||'Rejected');setTimeout(reload,700);}).catch(function(err){toast(false,err.message||'Failed');busy(btn,false);});
                });
                return;
            }
            btn=e.target.closest('[data-rr-sendback]');
            if(btn){
                e.preventDefault();
                var i=Number(btn.getAttribute('data-rr-sendback')); var c=REQUESTS[i]; if(!c)return;
                var ask=(window.ErpDialog&&ErpDialog.prompt)?ErpDialog.prompt('Correction remarks (required):',''):Promise.resolve(window.prompt('Correction remarks (required):',''));
                ask.then(function(note){
                    if(note===null)return; note=String(note||'').trim(); if(!note){toast(false,'Correction remarks are required');return;}
                    busy(btn,true,'Sending back...');
                    var chain=Promise.resolve({success:true,data:{return_id:c.return_id}});
                    if(c.kind==='incoming'&&(!c.return_id||c.return_id<=0)&&c.erp_id>0){
                        chain=post(EP.review+'/'+encodeURIComponent(c.erp_id),{});
                    }
                    chain.then(function(json){
                        if(!json.success) throw new Error(json.message||'Unable to register');
                        var rid=(json.data&&json.data.return_id)?json.data.return_id:c.return_id;
                        if(!rid) throw new Error('Return id missing');
                        return post(EP.sendBack+'/'+encodeURIComponent(rid),{note:note});
                    }).then(function(j){if(!j.success)throw new Error(j.message||'Failed');toast(true,j.message||'Sent back');setTimeout(reload,700);})
                    .catch(function(err){toast(false,err.message||'Failed');busy(btn,false);});
                });
                return;
            }
            btn=e.target.closest('[data-rr-accept]');
            if(!btn)return;
            e.preventDefault();
            var i=Number(btn.getAttribute('data-rr-accept')); var c=REQUESTS[i]; if(!c)return;
            busy(btn,true,'Approving...');
            var chain=Promise.resolve({success:true,data:{return_id:c.return_id}});
            if(c.kind==='incoming'&&(!c.return_id||c.return_id<=0)&&c.erp_id>0){
                chain=post(EP.review+'/'+encodeURIComponent(c.erp_id),{});
            }
            chain.then(function(json){
                if(!json.success) throw new Error(json.message||'Unable to register');
                var rid=(json.data&&json.data.return_id)?json.data.return_id:c.return_id;
                if(!rid) throw new Error('Return id missing');
                return post(EP.approve+'/'+encodeURIComponent(rid),{});
            }).then(function(json){
                if(!json.success) throw new Error(json.message||'Unable to accept');
                toast(true, json.message||'Accepted. PRN generated.');
                setTimeout(goPrnQueue, 650);
            }).catch(function(err){toast(false,err.message||'Failed');busy(btn,false);});
        });
    }

    var po=qs('#rrPoSelect');
    if(po){
        po.addEventListener('change',function(){
            var id=po.value, host=qs('#rrItemsHost');
            if(!id){host.innerHTML='<div class="rr-empty"><strong>Select a PO</strong></div>';return;}
            host.innerHTML='<div class="rr-empty"><strong>Loading...</strong></div>';
            getJson(EP.poItems+'/'+encodeURIComponent(id)).then(function(json){
                if(!json.success) throw new Error(json.message||'Load failed');
                var items=(json.data&&json.data.items)||[];
                host.innerHTML='<table class="rr-table"><thead><tr><th>Item</th><th>Eligible</th><th>Return</th></tr></thead><tbody>'+
                    items.map(function(it){var el=Number(it.eligible_qty||0);return '<tr><td><label style="display:flex;gap:8px;"><input type="checkbox" data-po-item="'+esc(it.po_item_id)+'" '+(el>0?'checked':'disabled')+'> <span>'+esc(it.item_name)+'</span></label></td><td>'+esc(el)+'</td><td><input class="rr-input" style="width:90px" type="number" min="0" max="'+esc(el)+'" value="'+(el>0?el:0)+'" data-qty-for="'+esc(it.po_item_id)+'" '+(el>0?'':'disabled')+'></td></tr>';}).join('')+
                    '</tbody></table>';
            }).catch(function(err){toast(false,err.message||'Failed');});
        });
    }
    var sub=qs('#rrSubmit');
    if(sub){
        sub.addEventListener('click',function(){
            var poId=(qs('#rrPoSelect')||{}).value||'';
            var reason=String((qs('#rrReason')||{}).value||'').trim();
            var resolution=(qs('#rrResolution')||{}).value||'credit_note';
            var type=(resolution==='replacement'||resolution==='repair')?'replacement':'return_credit';
            var items=[];
            qsa('[data-po-item]').forEach(function(cb){if(!cb.checked)return;var id=cb.getAttribute('data-po-item');var qty=Number((qs('[data-qty-for="'+id+'"]')||{}).value||0);if(qty>0)items.push({po_item_id:Number(id),return_qty:qty});});
            if(!poId||!reason||!items.length){toast(false,'PO, reason, and items are required');return;}
            busy(sub,true,'Submitting...');
            post(EP.createLocal,{po_id:poId,return_reason:reason,return_type:type,expected_resolution:resolution,items:JSON.stringify(items)})
                .then(function(json){if(!json.success)throw new Error(json.message||'Failed');toast(true,json.message||'Created');setTimeout(reload,700);})
                .catch(function(err){toast(false,err.message||'Failed');busy(sub,false);});
        });
    }
})();
</script>
