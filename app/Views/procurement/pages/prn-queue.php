<?php include __DIR__ . '/_helpers.php'; ?>

<?php
$returns = isset($purchase_returns) && is_array($purchase_returns) ? $purchase_returns : array();

$hasFinance = !empty($has_finance);
if (isset($integration_capabilities['finance']['use_erp_bridge'])) {
    $hasFinance = !empty($integration_capabilities['finance']['use_erp_bridge']);
}
$hasInventory = !empty($has_inventory);
if (isset($integration_capabilities['inventory']['use_erp_bridge'])) {
    $hasInventory = !empty($integration_capabilities['inventory']['use_erp_bridge']);
}

if (!function_exists('pq_safe')) {
    function pq_safe($value)
    {
        return function_exists('proc_safe')
            ? proc_safe($value)
            : htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('pq_money')) {
    function pq_money($value)
    {
        return '₹' . number_format((float) $value, 2);
    }
}
if (!function_exists('pq_label')) {
    function pq_label($value)
    {
        return ucwords(str_replace('_', ' ', (string) $value));
    }
}
if (!function_exists('pq_payload')) {
    function pq_payload($row)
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

$prnCards = array();
foreach ($returns as $r) {
    $status = strtolower((string) ($r['return_status'] ?? ''));
    if (in_array($status, array('', 'under_procurement_review', 'returned_for_correction', 'rejected', 'cancelled', 'deleted'), true)) {
        continue;
    }
    $payload = pq_payload($r);
    $prnCards[] = array(
        'id' => (int) ($r['id'] ?? 0),
        'return_no' => (string) ($r['return_no'] ?? ''),
        'status' => $status,
        'vendor_status' => strtolower((string) ($r['vendor_accept_status'] ?? 'pending')),
        'return_date' => (string) ($r['return_date'] ?? ''),
        'po_no' => (string) ($r['po_no'] ?? ($payload['po_no'] ?? '')),
        'vendor_name' => (string) ($r['vendor_name'] ?? ($payload['vendor_name'] ?? '')),
        'vendor_email' => (string) ($r['vendor_email'] ?? ($payload['vendor_email'] ?? '')),
        'invoice_no' => (string) ($payload['invoice_no'] ?? ''),
        'invoice_date' => (string) ($payload['invoice_date'] ?? ''),
        'invoice_id' => (int) ($r['invoice_id'] ?? ($payload['invoice_id'] ?? 0)),
        'grn_no' => (string) ($payload['grn_no'] ?? ($payload['return_details']['grn_no'] ?? ($payload['source_reference_no'] ?? ''))),
        'reason' => (string) ($r['return_reason'] ?? ''),
        'return_type' => (string) ($r['return_type'] ?? ''),
        'resolution' => (string) ($r['expected_resolution'] ?? ''),
        'return_value' => (float) ($r['return_value'] ?? 0),
        'items' => isset($r['items']) && is_array($r['items']) ? $r['items'] : array(),
        'finance_sent' => in_array(strtolower((string) ($r['finance_send_status'] ?? '')), array('sent', 'recorded_local', 'recorded_external'), true),
        'inventory_sent' => !empty($r['inventory_update_erp_request_id'])
            || in_array(strtolower((string) ($r['inventory_status'] ?? '')), array('sent_back_to_inventory', 'dispatch_authorized_local'), true)
            || in_array($status, array('sent_back_to_inventory', 'ready_for_dispatch', 'material_dispatched'), true),
        'dispatched' => !empty($r['dispatch_date']) || $status === 'material_dispatched' || $status === 'vendor_received',
        'vendor_received' => !empty($r['vendor_received_date']) || $status === 'vendor_received',
        'credit_note_required' => !empty($r['credit_note_required']),
        'replacement_grn_no' => (string) ($r['replacement_grn_no'] ?? ''),
        'dispatch_challan_no' => (string) ($r['dispatch_challan_no'] ?? ''),
        'replacement_ack_done' => !empty($r['replacement_ack_no'])
            || in_array($status, array('awaiting_replacement', 'replacement_dispatched', 'replacement_pending', 'replacement_received', 'replacement_grn_created'), true)
            || strtolower((string) ($r['replacement_status'] ?? '')) === 'acknowledged'
            || strtolower((string) ($r['replacement_status'] ?? '')) === 'dispatched'
            || strtolower((string) ($r['replacement_status'] ?? '')) === 'received',
        'replacement_challan_done' => !empty($r['replacement_challan_no'])
            || in_array($status, array('replacement_dispatched', 'replacement_received', 'replacement_grn_created'), true),
        'cn_recorded' => in_array($status, array('awaiting_credit_note_verify', 'credit_note_verified', 'sent_to_finance', 'finance_settlement_pending', 'refund_completed', 'credit_adjusted'), true)
            || strtolower((string) ($r['financial_settlement_status'] ?? '')) === 'credit_note_received'
            || strtolower((string) ($r['financial_settlement_status'] ?? '')) === 'credit_note_verified',
        'cn_verified' => $status === 'credit_note_verified'
            || strtolower((string) ($r['financial_settlement_status'] ?? '')) === 'credit_note_verified'
            || in_array($status, array('sent_to_finance', 'refund_completed', 'credit_adjusted'), true),
        'next_action' => isset($r['next_action']) && is_array($r['next_action']) ? $r['next_action'] : array(),
    );
}

$csrfName = function_exists('csrf_token') ? csrf_token() : '';
$csrfHash = function_exists('csrf_hash') ? csrf_hash() : '';
?>

<style>
.pq-page,.pq-page *,.pq-toast,.pq-toast *,.pq-modal,.pq-modal *{box-sizing:border-box}
.pq-page{
--c:var(--card,#fff);--bg:var(--bg,#f6f8fb);--t:var(--text,#0f172a);--m:var(--muted,#64748b);
--l:var(--line,#e2e8f0);--b:var(--brand,#25346f);--g:var(--green,#16a34a);--a:var(--amber,#d97706);--r:var(--red,#dc2626);
--soft:color-mix(in srgb,var(--c) 92%,var(--bg));--r6:6px;--r8:8px
}
.pq-page{width:100%;max-width:1440px;margin:0 auto;display:grid;gap:14px;color:var(--t);overflow-x:hidden}
.pq-hero{padding:16px 18px;border:1px solid var(--l);border-radius:var(--r8);background:var(--c)}
.pq-hero h2{margin:0 0 4px;font-size:22px;font-weight:650;letter-spacing:-.02em}
.pq-hero p{margin:0;color:var(--m);font-size:13px;line-height:1.5;max-width:860px}
.pq-panel{border:1px solid var(--l);border-radius:var(--r8);background:var(--c);overflow:hidden;min-height:520px;display:flex;flex-direction:column}
.pq-head{padding:14px 16px;border-bottom:1px solid var(--l);background:var(--soft);display:flex;justify-content:space-between;gap:12px;align-items:flex-start}
.pq-head strong{display:block;font-size:15px}
.pq-head span{display:block;margin-top:3px;color:var(--m);font-size:12px}
.pq-body{display:grid;grid-template-columns:minmax(240px,.85fr) minmax(0,1.35fr);flex:1;min-height:460px}
.pq-list{border-right:1px solid var(--l);overflow:auto;max-height:640px;background:color-mix(in srgb,var(--c) 96%,var(--bg))}
.pq-item{display:block;width:100%;text-align:left;border:0;border-bottom:1px solid var(--l);background:transparent;padding:13px 14px;cursor:pointer;color:var(--t);font:inherit}
.pq-item:hover{background:var(--soft)}
.pq-item.is-active{background:color-mix(in srgb,var(--b) 10%,var(--c));box-shadow:inset 3px 0 0 var(--b)}
.pq-item b{display:block;font-size:13px}
.pq-item small{display:block;margin-top:4px;color:var(--m);font-size:12px;line-height:1.35}
.pq-detail{padding:16px;overflow:auto;max-height:640px}
.pq-empty{padding:40px 16px;text-align:center;color:var(--m)}
.pq-empty strong{display:block;color:var(--t);margin-bottom:4px}
.pq-facts{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:0 0 12px}
.pq-fact{border:1px solid var(--l);border-radius:var(--r6);padding:10px 12px;background:var(--soft)}
.pq-fact span{display:block;font-size:10px;letter-spacing:.06em;text-transform:uppercase;color:var(--m);font-weight:700}
.pq-fact strong{display:block;margin-top:4px;font-size:13px;word-break:break-word}
.pq-table{width:100%;border-collapse:collapse;font-size:13px;margin:0 0 14px}
.pq-table th,.pq-table td{padding:8px 10px;border-bottom:1px solid var(--l);text-align:left;vertical-align:top}
.pq-table th{font-size:11px;text-transform:uppercase;letter-spacing:.05em;color:var(--m);background:var(--soft)}
.pq-badge{display:inline-flex;padding:3px 8px;border-radius:5px;font-size:11px;font-weight:700;border:1px solid var(--l);background:var(--soft);color:var(--m)}
.pq-badge.ok{background:color-mix(in srgb,var(--g) 14%,var(--c));color:var(--g);border-color:color-mix(in srgb,var(--g) 28%,var(--l))}
.pq-badge.warn{background:color-mix(in srgb,var(--a) 14%,var(--c));color:var(--a);border-color:color-mix(in srgb,var(--a) 28%,var(--l))}
.pq-badge.bad{background:color-mix(in srgb,var(--r) 12%,var(--c));color:var(--r);border-color:color-mix(in srgb,var(--r) 28%,var(--l))}
.pq-btn{border:1px solid var(--l);border-radius:var(--r6);background:var(--c);color:var(--t);padding:8px 12px;font:inherit;font-size:13px;font-weight:600;cursor:pointer}
.pq-btn.primary{background:var(--b);border-color:var(--b);color:#fff}
.pq-btn:disabled{opacity:.55;cursor:not-allowed}
.pq-actions{display:flex;flex-wrap:wrap;gap:8px;justify-content:flex-end}
.pq-input,.pq-select,.pq-textarea{width:100%;border:1px solid var(--l);border-radius:var(--r6);background:var(--c);color:var(--t);padding:9px 11px;font:inherit;font-size:13px}
.pq-textarea{min-height:72px;resize:vertical}
.pq-toast{position:fixed;right:18px;bottom:18px;z-index:12000;max-width:420px;padding:12px 14px;border-radius:var(--r8);border:1px solid var(--l);background:var(--c);box-shadow:0 12px 32px rgba(15,23,42,.12);font-size:13px;font-weight:600}
.pq-toast.ok{color:var(--g)} .pq-toast.err{color:var(--r)}
.pq-modal{position:fixed;inset:0;z-index:11000;display:none;place-items:center;background:color-mix(in srgb,var(--t) 42%,transparent);padding:16px}
.pq-modal.is-open{display:grid}
.pq-modal-card{width:min(560px,100%);background:var(--c);border:1px solid var(--l);border-radius:var(--r8);overflow:hidden;max-height:90vh;display:flex;flex-direction:column}
.pq-modal-head{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:12px 14px;border-bottom:1px solid var(--l);background:var(--soft)}
.pq-modal-body{padding:14px;display:grid;gap:10px;overflow:auto}
@media(max-width:900px){.pq-body,.pq-facts{grid-template-columns:1fr}.pq-list{border-right:0;border-bottom:1px solid var(--l);max-height:220px}}
</style>

<div class="pq-page" data-has-inventory="<?= $hasInventory ? '1' : '0'; ?>" data-has-finance="<?= $hasFinance ? '1' : '0'; ?>">
    <section class="pq-hero">
        <h2>PRN Queue</h2>
        <p>
            <?php if ($hasInventory && $hasFinance): ?>
                After the vendor accepts from email, handoff is automatic: <strong>replacement</strong> stores acknowledgement and sends to Inventory; <strong>return</strong> stores credit note and sends to Inventory + Finance.
            <?php elseif ($hasInventory && !$hasFinance): ?>
                After the vendor accepts from email: acknowledgement / credit note are stored here, the PRN goes to Inventory, and settlement stays in Procurement (Finance not connected).
            <?php elseif (!$hasInventory && $hasFinance): ?>
                After the vendor accepts from email: PRN and documents are stored in Procurement (no Inventory). Credit notes that need settlement go to Finance.
            <?php else: ?>
                After the vendor accepts from email: acknowledgement / credit note and PRN status are stored in Procurement only — nothing is sent to Inventory or Finance.
            <?php endif; ?>
        </p>
    </section>

    <section class="pq-panel">
        <div class="pq-head">
            <div>
                <strong>Generated PRNs</strong>
                <span><?= count($prnCards); ?> records · vendor<?php
                    echo $hasInventory ? ' · Inventory' : ' · local store';
                    echo $hasFinance ? ' · Finance' : ($hasInventory ? '' : '');
                ?></span>
            </div>
            <button class="pq-btn" type="button" data-proc-go-page="return-requests">← Return Requests</button>
        </div>
        <div class="pq-body">
            <div class="pq-list" id="pqList">
                <?php if (empty($prnCards)): ?>
                    <div class="pq-empty"><strong>No PRNs yet</strong><span>Accept a return request first.</span></div>
                <?php else: ?>
                    <?php foreach ($prnCards as $i => $card): ?>
                        <button type="button" class="pq-item<?= $i === 0 ? ' is-active' : ''; ?>" data-pq-pick="<?= (int) $i; ?>">
                            <b><?= pq_safe($card['return_no']); ?></b>
                            <small><?= pq_safe(pq_label($card['status'])); ?> · <?= pq_safe($card['po_no'] !== '' ? $card['po_no'] : '—'); ?></small>
                        </button>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <div class="pq-detail" id="pqDetail">
                <div class="pq-empty"><strong>Select a PRN</strong><span>Management actions appear here.</span></div>
            </div>
        </div>
    </section>
</div>

<div class="pq-modal" id="pqModal">
    <div class="pq-modal-card">
        <div class="pq-modal-head">
            <strong id="pqModalTitle">Vendor acknowledgement</strong>
            <button class="pq-btn" type="button" id="pqModalClose">Close</button>
        </div>
        <div class="pq-modal-body" id="pqModalBody"></div>
    </div>
</div>

<script>
(function() {
    var PRNS = <?= json_encode($prnCards, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>;
    var HAS_INVENTORY = <?= $hasInventory ? 'true' : 'false'; ?>;
    var HAS_FINANCE = <?= $hasFinance ? 'true' : 'false'; ?>;
    var EP = {
        sendVendor: <?= json_encode(site_url('procurement/returns/send-vendor')); ?>,
        sendInventory: <?= json_encode(site_url('procurement/returns/send-inventory')); ?>,
        sendFinance: <?= json_encode(site_url('procurement/returns/send-finance')); ?>,
        vendorResponse: <?= json_encode(site_url('procurement/returns/vendor-response')); ?>,
        recordDispatch: <?= json_encode(site_url('procurement/returns/record-dispatch')); ?>,
        recordReceipt: <?= json_encode(site_url('procurement/returns/record-vendor-receipt')); ?>,
        saveCn: <?= json_encode(site_url('procurement/returns/credit-note/save')); ?>,
        verifyCn: <?= json_encode(site_url('procurement/returns/credit-note/verify')); ?>,
        externalFin: <?= json_encode(site_url('procurement/returns/external-finance')); ?>,
        replAck: <?= json_encode(site_url('procurement/returns/replacement-ack')); ?>,
        replDispatch: <?= json_encode(site_url('procurement/returns/replacement-dispatch')); ?>,
        replReceive: <?= json_encode(site_url('procurement/returns/replacement-receive')); ?>,
        timeline: <?= json_encode(site_url('procurement/returns/timeline')); ?>,
        pdf: <?= json_encode(site_url('procurement/returns/pdf')); ?>,
        close: <?= json_encode(site_url('procurement/returns/close')); ?>
    };
    var CSRF_NAME = <?= json_encode($csrfName); ?>;
    var CSRF_HASH = <?= json_encode($csrfHash); ?>;

    function qs(s,r){return (r||document).querySelector(s);}
    function qsa(s,r){return Array.prototype.slice.call((r||document).querySelectorAll(s));}
    function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'})[c];});}
    function money(v){return '₹'+Number(v||0).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});}
    function label(v){return String(v||'').replace(/_/g,' ').replace(/\b\w/g,function(c){return c.toUpperCase();});}
    function toast(ok,t){var o=qs('#pqToast');if(o)o.remove();var b=document.createElement('div');b.id='pqToast';b.className='pq-toast '+(ok?'ok':'err');b.textContent=t||'';document.body.appendChild(b);setTimeout(function(){if(b.parentNode)b.parentNode.removeChild(b);},4200);}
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
    function postForm(url,fd){
        if(!(fd instanceof FormData))fd=new FormData();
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
        return fetch(url,{method:'POST',body:fd,headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'},credentials:'same-origin'}).then(function(r){return r.text().then(function(t){try{return JSON.parse(t);}catch(e){throw new Error('Invalid server response');}});});
    }
    function reload(){if(typeof window.procurementLoadPage==='function'){window.procurementLoadPage('prn-queue');return;}window.location.reload();}
    function prnById(id){id=Number(id);for(var i=0;i<PRNS.length;i++){if(Number(PRNS[i].id)===id)return PRNS[i];}return null;}

    function render(i){
        var host=qs('#pqDetail'); var c=PRNS[i]; if(!host)return;
        qsa('[data-pq-pick]').forEach(function(b){b.classList.toggle('is-active',Number(b.getAttribute('data-pq-pick'))===Number(i));});
        if(!c){host.innerHTML='<div class="pq-empty"><strong>Select a PRN</strong></div>';return;}
        var cls=c.vendor_status==='accepted'||c.vendor_status==='partially_accepted'?'ok':(c.vendor_status==='rejected'?'bad':'warn');
        var isRepl=c.return_type==='replacement'||c.resolution==='replacement'||c.resolution==='repair';
        var needsFin=!isRepl&&(c.resolution==='credit_note'||c.resolution==='refund'||c.return_type==='return_credit'||c.credit_note_required);
        var vendorOk=c.vendor_status==='accepted'||c.vendor_status==='partially_accepted';
        var actions=[];

        // 1) Send PRN to vendor
        if(c.status==='approved'||(c.status==='sent_to_vendor'&&!vendorOk&&c.vendor_status!=='rejected')){
            actions.push('<button class="pq-btn primary" type="button" data-send-vendor="'+c.id+'">'+(c.status==='sent_to_vendor'?'Resend to vendor':'Send to vendor')+'</button>');
        }
        // 2) Awaiting vendor acknowledgement via email (Accept opens upload form)
        if((c.status==='sent_to_vendor'||c.status==='vendor_info_requested')&&(c.vendor_status==='pending'||c.vendor_status==='info_requested')){
            actions.push('<span class="pq-fact" style="margin:0;padding:10px 12px;"><span>Waiting on vendor</span><strong>Vendor must Accept from email — acknowledgement PDF for replacement, or credit note for return.</strong></span>');
        }

        if(vendorOk){
            // After vendor accept: show module handoff only when connected; otherwise local store.
            if(isRepl){
                actions.push(HAS_INVENTORY
                    ? '<span class="pq-badge ok" style="align-self:center">Sent to Inventory</span>'
                    : '<span class="pq-badge ok" style="align-self:center">Stored in Procurement</span>');
                actions.push('<span class="pq-fact" style="margin:0;padding:10px 12px;flex:1 1 100%"><span>Documentation</span><strong>Acknowledgement recorded in vendor activity.</strong></span>');
            } else {
                if(HAS_INVENTORY){
                    actions.push('<span class="pq-badge ok" style="align-self:center">Sent to Inventory</span>');
                } else {
                    actions.push('<span class="pq-badge ok" style="align-self:center">Stored in Procurement</span>');
                }
                if(HAS_FINANCE){
                    actions.push('<span class="pq-badge ok" style="align-self:center">Sent to Finance</span>');
                } else if(needsFin){
                    actions.push('<span class="pq-badge ok" style="align-self:center">Settlement stored locally</span>');
                }
                actions.push('<span class="pq-fact" style="margin:0;padding:10px 12px;flex:1 1 100%"><span>Documentation</span><strong>Acknowledgement and credit note recorded in vendor activity.</strong></span>');
            }
        }

        actions.push('<button class="pq-btn" type="button" data-view-pdf="'+c.id+'">View PRN</button>');
        actions.push('<button class="pq-btn" type="button" data-print-pdf="'+c.id+'">Print PRN</button>');
        actions.push('<button class="pq-btn" type="button" data-load-timeline="'+c.id+'">Timeline</button>');
        var rows=(c.items||[]).map(function(it){
            return '<tr><td>'+esc(it.item_name||'Item')+'<br><small style="color:var(--m)">'+esc(it.item_code||'')+'</small></td><td>'+esc(it.received_qty!=null?it.received_qty:(it.ordered_qty||'—'))+'</td><td>'+esc(it.return_qty||0)+' '+esc(it.uom||'')+'</td><td>'+money(it.line_total||0)+'</td></tr>';
        }).join('')||'<tr><td colspan="4">No items</td></tr>';

        host.innerHTML=
            '<div style="display:flex;justify-content:space-between;gap:10px;margin-bottom:12px;"><div><h3 style="margin:0;font-size:17px;">'+esc(c.return_no)+'</h3><small style="color:var(--m)">'+esc(c.return_date||'')+(c.return_date?' · ':'')+esc(label(c.status))+' · Vendor '+esc(label(c.vendor_status))+'</small></div><span class="pq-badge '+cls+'">'+esc(label(c.vendor_status))+'</span></div>'+
            (c.next_action&&c.next_action.label?'<div class="pq-fact" style="margin-bottom:10px;"><span>Next action</span><strong>'+esc(c.next_action.label)+'</strong><br><small style="color:var(--m)">'+esc(c.next_action.detail||'')+'</small></div>':'')+
            '<div class="pq-facts">'+
            '<div class="pq-fact"><span>PO</span><strong>'+esc(c.po_no||'—')+'</strong></div>'+
            '<div class="pq-fact"><span>Invoice</span><strong>'+esc(c.invoice_no||(c.invoice_id?('#'+c.invoice_id):'—'))+(c.invoice_date?('<br><small style="color:var(--m)">'+esc(c.invoice_date)+'</small>'):'')+'</strong></div>'+
            '<div class="pq-fact"><span>GRN</span><strong>'+esc(c.grn_no||'—')+'</strong></div>'+
            '<div class="pq-fact"><span>Required action</span><strong>'+esc(label(c.resolution||c.return_type||'—'))+'</strong></div>'+
            '<div class="pq-fact"><span>Vendor</span><strong>'+esc(c.vendor_name||'—')+'<br><small style="color:var(--m)">'+esc(c.vendor_email||'')+'</small></strong></div>'+
            '<div class="pq-fact"><span>Value</span><strong>'+money(c.return_value)+'</strong></div></div>'+
            '<div class="pq-fact" style="margin-bottom:12px;"><span>Reason</span><strong>'+esc(c.reason||'—')+'</strong></div>'+
            '<table class="pq-table"><thead><tr><th>Item</th><th>Received</th><th>Return qty</th><th>Value</th></tr></thead><tbody>'+rows+'</tbody></table>'+
            '<div id="pqTimeline" class="pq-fact" style="margin-bottom:12px;display:none"></div>'+
            '<div class="pq-actions">'+actions.join('')+'</div>';
    }

    if(PRNS.length) render(0);

    function openModal(title,html){qs('#pqModalTitle').textContent=title||'';qs('#pqModalBody').innerHTML=html;qs('#pqModal').classList.add('is-open');}
    function closeModal(){qs('#pqModal').classList.remove('is-open');}
    qs('#pqModalClose')&&qs('#pqModalClose').addEventListener('click',closeModal);
    qs('#pqModal')&&qs('#pqModal').addEventListener('click',function(e){if(e.target.id==='pqModal')closeModal();});

    var root=qs('.pq-page');
    if(root){
        root.addEventListener('click',function(e){
            var btn=e.target.closest('[data-pq-pick]');
            if(btn){e.preventDefault();render(btn.getAttribute('data-pq-pick'));return;}

            btn=e.target.closest('[data-send-vendor]');
            if(btn){e.preventDefault();busy(btn,true,'Sending...');post(EP.sendVendor+'/'+encodeURIComponent(btn.getAttribute('data-send-vendor')),{}).then(function(j){if(!j.success)throw new Error(j.message||'Failed');toast(true,j.message||'Sent');setTimeout(reload,700);}).catch(function(err){toast(false,err.message||'Failed');busy(btn,false);});return;}
            btn=e.target.closest('[data-send-inventory]');
            if(btn){e.preventDefault();busy(btn,true,'Sending...');post(EP.sendInventory+'/'+encodeURIComponent(btn.getAttribute('data-send-inventory')),{}).then(function(j){if(!j.success)throw new Error(j.message||'Failed');toast(true,j.message||'Sent');setTimeout(reload,700);}).catch(function(err){toast(false,err.message||'Failed');busy(btn,false);});return;}
            btn=e.target.closest('[data-send-finance]');
            if(btn){e.preventDefault();busy(btn,true,'Sending...');post(EP.sendFinance+'/'+encodeURIComponent(btn.getAttribute('data-send-finance')),{}).then(function(j){if(!j.success)throw new Error(j.message||'Failed');toast(true,j.message||'Sent');setTimeout(reload,700);}).catch(function(err){toast(false,err.message||'Failed');busy(btn,false);});return;}
            btn=e.target.closest('[data-close-prn]');
            if(btn){e.preventDefault();busy(btn,true,'Closing...');post(EP.close+'/'+encodeURIComponent(btn.getAttribute('data-close-prn')),{note:'Closed from PRN Queue'}).then(function(j){if(!j.success)throw new Error(j.message||'Failed');toast(true,j.message||'Closed');setTimeout(reload,700);}).catch(function(err){toast(false,err.message||'Failed');busy(btn,false);});return;}

            btn=e.target.closest('[data-record-dispatch]');
            if(btn){e.preventDefault();var rid=btn.getAttribute('data-record-dispatch');
                openModal('Record dispatch',
                    '<label><span style="display:block;margin-bottom:6px;font-size:12px;color:var(--m);font-weight:700;">Dispatch date</span><input class="pq-input" id="dspDate" type="date"></label>'+
                    '<label><span style="display:block;margin-bottom:6px;font-size:12px;color:var(--m);font-weight:700;">Qty dispatched</span><input class="pq-input" id="dspQty" type="number" min="0" step="any"></label>'+
                    '<label><span style="display:block;margin-bottom:6px;font-size:12px;color:var(--m);font-weight:700;">Courier</span><input class="pq-input" id="dspCourier" type="text"></label>'+
                    '<label><span style="display:block;margin-bottom:6px;font-size:12px;color:var(--m);font-weight:700;">Tracking no</span><input class="pq-input" id="dspTrack" type="text"></label>'+
                    '<label><span style="display:block;margin-bottom:6px;font-size:12px;color:var(--m);font-weight:700;">Challan no</span><input class="pq-input" id="dspChallan" type="text"></label>'+
                    '<label><span style="display:block;margin-bottom:6px;font-size:12px;color:var(--m);font-weight:700;">Remarks</span><textarea class="pq-textarea" id="dspNote"></textarea></label>'+
                    '<div class="pq-actions"><button class="pq-btn primary" type="button" data-save-dispatch="'+esc(rid)+'">Save dispatch</button></div>');
                return;
            }
            btn=e.target.closest('[data-verify-cn]');
            if(btn){e.preventDefault();var rid=btn.getAttribute('data-verify-cn');
                openModal('Verify credit note',
                    '<label><span style="display:block;margin-bottom:6px;font-size:12px;color:var(--m);font-weight:700;">Credit note ID (optional)</span><input class="pq-input" id="cnId" type="number" min="0" placeholder="Leave blank to verify latest"></label>'+
                    '<label><span style="display:block;margin-bottom:6px;font-size:12px;color:var(--m);font-weight:700;">Verification note</span><textarea class="pq-textarea" id="cnVerifyNote"></textarea></label>'+
                    '<div class="pq-actions"><button class="pq-btn primary" type="button" data-do-verify-cn="'+esc(rid)+'">Mark verified</button></div>');
                return;
            }
            btn=e.target.closest('[data-ext-finance]');
            if(btn){e.preventDefault();var rid=btn.getAttribute('data-ext-finance');
                openModal('External financial completion',
                    '<label><span style="display:block;margin-bottom:6px;font-size:12px;color:var(--m);font-weight:700;">External reference</span><input class="pq-input" id="extRef" type="text"></label>'+
                    '<label><span style="display:block;margin-bottom:6px;font-size:12px;color:var(--m);font-weight:700;">Completion date</span><input class="pq-input" id="extDate" type="date"></label>'+
                    '<label><span style="display:block;margin-bottom:6px;font-size:12px;color:var(--m);font-weight:700;">Amount</span><input class="pq-input" id="extAmt" type="number" min="0" step="0.01"></label>'+
                    '<label><span style="display:block;margin-bottom:6px;font-size:12px;color:var(--m);font-weight:700;">Notes</span><textarea class="pq-textarea" id="extNote"></textarea></label>'+
                    '<div class="pq-actions"><button class="pq-btn primary" type="button" data-save-ext-fin="'+esc(rid)+'">Record completion</button></div>');
                return;
            }
            btn=e.target.closest('[data-repl-dispatch]');
            if(btn){e.preventDefault();var rid=btn.getAttribute('data-repl-dispatch');
                openModal('Vendor replacement challan',
                    '<label><span style="display:block;margin-bottom:6px;font-size:12px;color:var(--m);font-weight:700;">Challan / DC no</span><input class="pq-input" id="replChallan" type="text"></label>'+
                    '<label><span style="display:block;margin-bottom:6px;font-size:12px;color:var(--m);font-weight:700;">Dispatch date</span><input class="pq-input" id="replDspDate" type="date"></label>'+
                    '<label><span style="display:block;margin-bottom:6px;font-size:12px;color:var(--m);font-weight:700;">Courier / tracking</span><input class="pq-input" id="replTrack" type="text"></label>'+
                    '<label><span style="display:block;margin-bottom:6px;font-size:12px;color:var(--m);font-weight:700;">Remarks</span><textarea class="pq-textarea" id="replDspNote"></textarea></label>'+
                    '<div class="pq-actions"><button class="pq-btn primary" type="button" data-save-repl-dsp="'+esc(rid)+'">Save</button></div>');
                return;
            }
            btn=e.target.closest('[data-repl-receive]');
            if(btn){e.preventDefault();var rid=btn.getAttribute('data-repl-receive');
                openModal(HAS_INVENTORY?'Receive replacement':'Replacement receipt',
                    '<label><span style="display:block;margin-bottom:6px;font-size:12px;color:var(--m);font-weight:700;">Received date</span><input class="pq-input" id="replRcvDate" type="date"></label>'+
                    '<label><span style="display:block;margin-bottom:6px;font-size:12px;color:var(--m);font-weight:700;">Qty received</span><input class="pq-input" id="replRcvQty" type="number" min="0" step="any"></label>'+
                    '<label><span style="display:block;margin-bottom:6px;font-size:12px;color:var(--m);font-weight:700;">Inspection result</span><select class="pq-select" id="replInspect"><option value="passed">Passed</option><option value="failed">Failed</option><option value="partial">Partial</option></select></label>'+
                    '<label><span style="display:block;margin-bottom:6px;font-size:12px;color:var(--m);font-weight:700;">GRN / receipt no</span><input class="pq-input" id="replGrn" type="text" placeholder="'+(HAS_INVENTORY?'Will sync from Inventory if linked':'Internal receipt no')+'"></label>'+
                    '<label><span style="display:block;margin-bottom:6px;font-size:12px;color:var(--m);font-weight:700;">Remarks</span><textarea class="pq-textarea" id="replRcvNote"></textarea></label>'+
                    '<div class="pq-actions"><button class="pq-btn primary" type="button" data-save-repl-rcv="'+esc(rid)+'">Save receipt</button></div>');
                return;
            }
            btn=e.target.closest('[data-view-pdf]');
            if(btn){e.preventDefault();window.open(EP.pdf+'/'+encodeURIComponent(btn.getAttribute('data-view-pdf')),'_blank');return;}
            btn=e.target.closest('[data-print-pdf]');
            if(btn){e.preventDefault();window.open(EP.pdf+'/'+encodeURIComponent(btn.getAttribute('data-print-pdf'))+'?print=1','_blank');return;}
            btn=e.target.closest('[data-load-timeline]');
            if(btn){e.preventDefault();var rid=btn.getAttribute('data-load-timeline');var box=qs('#pqTimeline');
                if(!box)return; box.style.display='block'; box.innerHTML='<span>Loading timeline…</span>';
                fetch(EP.timeline+'/'+encodeURIComponent(rid),{credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){
                    if(!j.success)throw new Error(j.message||'Failed');
                    var ev=(j.data&&j.data.events)||j.events||[];
                    if(!ev.length){box.innerHTML='<span>Timeline</span><strong>No events yet</strong>';return;}
                    box.innerHTML='<span>Timeline</span><strong style="font-weight:500;line-height:1.55">'+ev.map(function(x){return esc(x.created_at||x.event_at||'')+' — '+esc(x.event_title||x.event_label||x.event_key||x.event_type||x.action||'')+(x.event_note||x.note?(' · '+esc(x.event_note||x.note)):'');}).join('<br>')+'</strong>';
                }).catch(function(err){box.innerHTML='<span>Timeline</span><strong style="color:var(--r)">'+esc(err.message||'Failed')+'</strong>';});
                return;
            }
        });
    }
    var modalBody=qs('#pqModalBody');
    if(modalBody){
        modalBody.addEventListener('click',function(e){
            var btn=e.target.closest('[data-save-dispatch]');
            if(btn){e.preventDefault();busy(btn,true,'Saving...');
                post(EP.recordDispatch+'/'+encodeURIComponent(btn.getAttribute('data-save-dispatch')),{
                    dispatch_date:(qs('#dspDate')||{}).value||'',
                    dispatch_qty:(qs('#dspQty')||{}).value||'',
                    courier:(qs('#dspCourier')||{}).value||'',
                    tracking_no:(qs('#dspTrack')||{}).value||'',
                    challan_no:(qs('#dspChallan')||{}).value||'',
                    remarks:(qs('#dspNote')||{}).value||''
                }).then(function(j){if(!j.success)throw new Error(j.message||'Failed');toast(true,j.message||'Saved');closeModal();setTimeout(reload,700);}).catch(function(err){toast(false,err.message||'Failed');busy(btn,false);});return;}
            btn=e.target.closest('[data-do-verify-cn]');
            if(btn){e.preventDefault();busy(btn,true,'Verifying...');
                post(EP.verifyCn+'/'+encodeURIComponent(btn.getAttribute('data-do-verify-cn')),{
                    credit_note_id:(qs('#cnId')||{}).value||'',
                    remarks:(qs('#cnVerifyNote')||{}).value||''
                }).then(function(j){if(!j.success)throw new Error(j.message||'Failed');toast(true,j.message||'Verified');closeModal();setTimeout(reload,700);}).catch(function(err){toast(false,err.message||'Failed');busy(btn,false);});return;}
            btn=e.target.closest('[data-save-ext-fin]');
            if(btn){e.preventDefault();busy(btn,true,'Saving...');
                post(EP.externalFin+'/'+encodeURIComponent(btn.getAttribute('data-save-ext-fin')),{
                    external_reference:(qs('#extRef')||{}).value||'',
                    completion_date:(qs('#extDate')||{}).value||'',
                    amount:(qs('#extAmt')||{}).value||'',
                    remarks:(qs('#extNote')||{}).value||''
                }).then(function(j){if(!j.success)throw new Error(j.message||'Failed');toast(true,j.message||'Saved');closeModal();setTimeout(reload,700);}).catch(function(err){toast(false,err.message||'Failed');busy(btn,false);});return;}
            btn=e.target.closest('[data-save-repl-dsp]');
            if(btn){e.preventDefault();busy(btn,true,'Saving...');
                post(EP.replDispatch+'/'+encodeURIComponent(btn.getAttribute('data-save-repl-dsp')),{
                    challan_no:(qs('#replChallan')||{}).value||'',
                    dispatch_date:(qs('#replDspDate')||{}).value||'',
                    tracking_no:(qs('#replTrack')||{}).value||'',
                    remarks:(qs('#replDspNote')||{}).value||''
                }).then(function(j){if(!j.success)throw new Error(j.message||'Failed');toast(true,j.message||'Saved');closeModal();setTimeout(reload,700);}).catch(function(err){toast(false,err.message||'Failed');busy(btn,false);});return;}
            btn=e.target.closest('[data-save-repl-rcv]');
            if(btn){e.preventDefault();busy(btn,true,'Saving...');
                post(EP.replReceive+'/'+encodeURIComponent(btn.getAttribute('data-save-repl-rcv')),{
                    received_date:(qs('#replRcvDate')||{}).value||'',
                    received_qty:(qs('#replRcvQty')||{}).value||'',
                    inspection_result:(qs('#replInspect')||{}).value||'passed',
                    grn_no:(qs('#replGrn')||{}).value||'',
                    remarks:(qs('#replRcvNote')||{}).value||''
                }).then(function(j){if(!j.success)throw new Error(j.message||'Failed');toast(true,j.message||'Saved');closeModal();setTimeout(reload,700);}).catch(function(err){toast(false,err.message||'Failed');busy(btn,false);});return;}
        });
    }
})();
</script>
