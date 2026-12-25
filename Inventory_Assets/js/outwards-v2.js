(function(){'use strict';
var root=document.getElementById('invOutwardsV2');if(!root||root.dataset.initialized==='1')return;root.dataset.initialized='1';
var manager=root.dataset.manager==='1',canExecute=!manager&&root.dataset.canExecute==='1',canHandover=manager&&root.dataset.canHandover==='1';
var tab=manager?'overview':'available',detailTab='overview',detailIssue=0,detail=null,overview={rows:[],counts:{},employees:[]},ready=[],dropdowns={warehouses:[],items:[]},options={};
var $=function(id){return root.querySelector('#'+id)};
var html=function(s){return String(s===undefined||s===null?'':s).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})};
var num=function(n){var v=Number(n||0);return isFinite(v)?v:0};
var fmt=function(n){return num(n).toLocaleString(undefined,{maximumFractionDigits:4})};
var icon=function(){if(window.lucide&&window.lucide.createIcons)window.lucide.createIcons({attrs:{'stroke-width':1.9}})};
function askConfirm(title,message,okLabel){if(window.InventoryConfirm)return window.InventoryConfirm({title:title,message:message,confirmLabel:okLabel||'Confirm'});return Promise.resolve(window.confirm(message))}
function manualItem(id){return (dropdowns.items||[]).filter(function(i){return String(i.id)===String(id)})[0]||null}
function manualOptions(){return '<option value="">Select item</option>'+(dropdowns.items||[]).map(function(i){return '<option value="'+html(i.id)+'">'+html((i.item_code||'')+' · '+(i.item_name||''))+'</option>'}).join('')}
function manualLine(){return '<div class="outv2-create-line"><label><span>Item</span><select class="outv2-manual-item" required>'+manualOptions()+'</select></label><label><span>Unit</span><b class="outv2-line-unit" data-unit>—</b></label><label><span>Requested qty</span><input class="outv2-manual-qty" type="number" min="0.0001" step="0.0001" required placeholder="0" aria-label="Requested quantity"></label><button class="outv2-icon-btn" type="button" data-action="manual-remove" aria-label="Remove item"><i data-lucide="x"></i></button></div>'}
function syncManualUnit(line){var select=line.querySelector('.outv2-manual-item'),unit=line.querySelector('[data-unit]'),item=select?manualItem(select.value):null;if(unit)unit.textContent=item?(item.unit_short_name||item.unit_name||'—'):'—'}
var alertBox=function(message,good){var el=$('outv2Alert');if(!el)return;el.hidden=false;el.className='outv2-alert'+(good?' good':'');el.textContent=message;};
var warn=function(e){alertBox(e&&e.message?e.message:String(e||'Unable to complete operation.'),false)};
var endpoint=function(path,params){var u=root.dataset.api+'/'+path;var q=new URLSearchParams(root.dataset.query||'');if(params)Object.keys(params).forEach(function(k){if(params[k]!==null&&params[k]!==undefined&&params[k]!=='')q.set(k,params[k])});return u+'?'+q.toString()};
var token=function(){var s=root.dataset.csrfHash||'';var m=document.cookie.match(/(?:^|; )rise_csrf_cookie=([^;]+)/);return m?decodeURIComponent(m[1]):s};
var api=function(path,data,params){var headers={'X-Requested-With':'XMLHttpRequest','Content-Type':'application/json'};var opts={credentials:'same-origin',headers:headers};if(data!==undefined){opts.method='POST';var t=token();if(t){headers[root.dataset.csrfHeader||'X-CSRF-TOKEN']=t;headers['X-CSRF-TOKEN']=t;data[root.dataset.csrfName]=t}opts.body=JSON.stringify(data)}return fetch(endpoint(path,params),opts).then(function(r){return r.text().then(function(raw){var body;try{body=JSON.parse(raw)}catch(e){throw new Error('Outwards API did not return JSON (HTTP '+r.status+').')}if(!r.ok||!body.success)throw new Error(body.message||'Outwards API error');return body.data||{}})})};
var stockDrop=function(){var u=root.dataset.stockApi+'?'+(root.dataset.query||'');return fetch(u,{credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest'}}).then(function(r){return r.json()}).then(function(j){if(!j.success)throw new Error(j.message||'Unable to load warehouses');return j.data||{}})};
var save=function(path,obj,after){return api(path,obj).then(function(data){alertBox('Saved successfully.',true);if(typeof after==='function')after(data);return data}).catch(warn)};
var employees=function(selected){return (overview.employees||[]).map(function(e){var label=[e.first_name,e.last_name].filter(Boolean).join(' ')||e.employee_code||('User #'+e.user_id);return '<option value="'+html(e.user_id)+'" '+(String(e.user_id)===String(selected)?'selected':'')+'>'+html(label)+'</option>'}).join('')};
function renderCounts(){var c=overview.counts||{};var ids={outv2CountPicking:num(c.in_progress)+num(c.needs_correction),outv2CountPosted:num(c.posted),outv2CountExceptions:num(c.exceptions),outv2CountReady:manager?ready.length:num(c.available),outv2CountPartial:manager?num(c.submitted):num(c.needs_correction)};Object.keys(ids).forEach(function(k){if($(k))$(k).textContent=fmt(ids[k])})}
function updateWarehouseOptions(){var arr=dropdowns.warehouses||[];var opts='<option value="">All Warehouses</option>'+arr.map(function(w){return '<option value="'+html(w.id)+'">'+html(w.warehouse_name)+'</option>'}).join('');if($('outv2Warehouse'))$('outv2Warehouse').innerHTML=opts;if($('outv2ManualWarehouse'))$('outv2ManualWarehouse').innerHTML=arr.map(function(w){return '<option value="'+html(w.id)+'">'+html(w.warehouse_name)+'</option>'}).join('');if($('outv2ManualItem'))$('outv2ManualItem').innerHTML=(dropdowns.items||[]).map(function(i){return '<option value="'+html(i.id)+'">'+html(i.item_code+' · '+i.item_name)+'</option>'}).join('')}
function getRows(){var rows=[];var base=tab==='ready'?ready:(overview.rows||[]);
if(tab==='ready')rows=base.map(function(r){return {kind:'request',id:r.id,ref:r.request_no||('REQ-'+r.id),source:r.source_module||'Internal Request',department:r.department_name||r.department_label||r.request_title||'Department',items:r.item_count||'—',quantity:r.total_pending_qty||r.total_requested_qty||0,available:r.total_available_qty,warehouse_id:r.warehouse_id||0,status:num(r.total_pending_qty||r.total_requested_qty)>num(r.total_available_qty)?'partial':'ready',assigned:''}});
else rows=base.filter(function(o){
if(tab==='available')return o.work_state==='available' && !o.assigned_user_id;
if(tab==='progress')return o.status!=='posted'&&o.status!=='cancelled'&&o.work_state!=='available';
if(tab==='review')return o.work_state==='submitted'||o.work_state==='ready_to_post';
if(tab==='history')return o.status==='posted'||o.status==='cancelled';
if(tab==='exceptions')return o.source_sync_status==='failed'||o.work_state==='needs_correction';
return true}).map(function(o){return {kind:'outward',id:o.id,ref:o.outward_no,source:o.source_reference||o.source_type,department:o.warehouse_name||o.destination||'Warehouse',items:o.line_count,quantity:o.picked_qty,available:'',warehouse_id:o.warehouse_id,status:o.work_state||o.status,assigned:o.assigned_user_id||'',raw:o}});
var q=($('outv2Search')&&$('outv2Search').value||'').toLowerCase().trim(),warehouse=$('outv2Warehouse')?$('outv2Warehouse').value:'',status=$('outv2Status')?$('outv2Status').value:'';
return rows.filter(function(r){return (!q||[r.ref,r.source,r.department,r.status].join(' ').toLowerCase().indexOf(q)>=0)&&(!warehouse||String(r.warehouse_id)===warehouse)&&(!status||r.status===status)})}
function pill(v){var a={ready:'Ready',partial:'Partial',draft:'Draft',picking:'Picking',posted:'Issued',cancelled:'Cancelled',failed:'Sync failed',available:'Available',in_progress:'In Progress',submitted:'Pending Review',ready_to_post:'Approved to Issue',needs_correction:'Correction Required'};return '<span class="outv2-pill '+html(v)+'">'+html(a[v]||v)+'</span>'}
function renderTable(){var rows=getRows(),el=$('outv2TableArea');if(!el)return;
if(!rows.length){el.innerHTML='<div class="outv2-empty">'+(tab==='ready'?'No approved requests are ready to issue.':tab==='available'?'No unassigned picking tasks are available.':'No matching outwards in this workspace.')+'</div>';}
else el.innerHTML='<table class="outv2-table"><thead><tr><th>Reference</th><th>Source / Department</th><th>Items</th><th>Qty</th><th>Status</th><th>Assigned</th><th>Actions</th></tr></thead><tbody>'+rows.map(function(r){var action=r.kind==='request'?(manager?'<button class="outv2-btn primary" data-action="prepare" data-id="'+html(r.id)+'">Prepare</button>':'—'):'<button class="outv2-btn" data-action="open" data-id="'+html(r.id)+'">'+(r.status==='posted'?'View':'Open')+'</button>';return '<tr><td data-label="Ref"><strong>'+html(r.ref)+'</strong><small>'+html(r.kind==='request'?'Approved request':'Outward document')+'</small></td><td data-label="Source">'+html(r.source)+'<small>'+html(r.department)+'</small></td><td data-label="Items">'+html(r.items)+'</td><td data-label="Quantity">'+fmt(r.quantity)+'</td><td data-label="Status">'+pill(r.status)+'</td><td data-label="Assigned">'+html(r.assigned?'User #'+r.assigned:'Unassigned')+'</td><td data-label="Action"><div class="outv2-actions">'+action+'</div></td></tr>'}).join('')+'</tbody></table>';
$('outv2TableCount').textContent='Showing '+rows.length+' of '+(tab==='ready'?ready.length:overview.rows.length)+' records';icon()}
function tabs(){root.querySelectorAll('[data-tab]').forEach(function(b){b.classList.toggle('active',b.dataset.tab===tab)})}
function showList(){detail=null;detailIssue=0;root.classList.remove('is-issue-open');$('outv2ListArea').hidden=false;$('outv2DetailArea').hidden=true;renderTable()}
function warehouseName(id){var row=(dropdowns.warehouses||[]).find(function(w){return String(w.id)===String(id)});return row?(row.warehouse_name||row.warehouse_code||('Warehouse #'+id)):('Warehouse #'+(id||''))}
function personName(id){if(!id)return 'Unassigned';var row=(overview.employees||[]).find(function(e){return String(e.user_id)===String(id)});if(!row)return 'User #'+id;return [row.first_name,row.last_name].filter(Boolean).join(' ')||row.employee_code||('User #'+id)}
function showDetailTab(name){detailTab=(!manager&&name==='review')?'overview':(name||'overview');root.querySelectorAll('[data-detail-tab]').forEach(function(b){var on=b.getAttribute('data-detail-tab')===detailTab;b.classList.toggle('is-active',on);if(b.getAttribute('role')==='tab')b.setAttribute('aria-selected',on?'true':'false')});root.querySelectorAll('[data-detail-panel]').forEach(function(p){p.hidden=p.getAttribute('data-detail-panel')!==detailTab});icon()}
function paintStage(state,status){var order=['prepare','pick','review','issue'];var current='prepare';if(status==='posted'||status==='cancelled')current='';else if(state==='ready_to_post')current='issue';else if(state==='submitted')current='review';else if(state==='in_progress'||state==='needs_correction')current='pick';var idx=order.indexOf(current);root.querySelectorAll('#outv2Stage [data-step]').forEach(function(el){var step=el.getAttribute('data-step'),i=order.indexOf(step);el.classList.toggle('is-current',step===current);el.classList.toggle('is-done',status==='posted'||(idx>i&&i>=0))})}
function load(){return Promise.allSettled([api('overview'),api('ready'),stockDrop()]).then(function(all){if(!root.isConnected)return;var errors=[];
if(all[0].status==='fulfilled')overview=all[0].value;else errors.push(all[0].reason.message);
if(all[1].status==='fulfilled')ready=all[1].value||[];else errors.push('Approved requests: '+all[1].reason.message);
if(all[2].status==='fulfilled')dropdowns=all[2].value;else errors.push('Warehouses: '+all[2].reason.message);
updateWarehouseOptions();renderCounts();renderTable();if(errors.length)alertBox(errors.join(' · '),false);})}
function openDoc(id){return api('show/'+id).then(function(d){detail=d;$('outv2ListArea').hidden=true;$('outv2DetailArea').hidden=false;renderDoc();return d}).catch(warn)}
function getField(id){return $(id)?$(id).value.trim():''}
function fact(label,value){return '<div class="outv2-fact"><label>'+html(label)+'</label><strong>'+html(value||'—')+'</strong></div>'}
function renderDoc(){
if(!detail)return;
var d=detail,issue=d.issue,posted=issue.status==='posted',closed=posted||issue.status==='cancelled',state=String(issue.work_state||''),mine=Number(issue.assigned_user_id||0)===Number(overview.actor_id||0);
var editable=!closed && (state==='in_progress'||state==='needs_correction') && mine && canExecute;
var reviewable=manager&&!closed&&state==='submitted',approved=!closed&&state==='ready_to_post',releaseType=String(issue.release_type||''),internal=releaseType==='internal',external=releaseType==='external';
var picksByLine={},totalPicked=0,totalPlanned=0;
(d.picks||[]).filter(function(p){return p.pick_status!=='released'}).forEach(function(p){var id=String(p.outward_line_id);if(!picksByLine[id])picksByLine[id]=[];picksByLine[id].push(p)});
var shortPick=false;
(d.lines||[]).forEach(function(line){var linePicked=0;totalPlanned+=num(line.planned_qty);(picksByLine[String(line.id)]||[]).forEach(function(p){linePicked+=num(p.picked_qty);totalPicked+=num(p.picked_qty)});if(linePicked+0.00001<num(line.planned_qty))shortPick=true});
$('outv2DocTitle').textContent=issue.outward_no;
$('outv2DocRef').textContent=(issue.source_reference||issue.source_type)+' · '+(posted?'Stock issued':'Stock on hand is unchanged until handover');
$('outv2DocStatus').className='outv2-pill '+(posted?'posted':state);
$('outv2DocStatus').textContent=posted?'Issued':({available:'Available',in_progress:'Picking',submitted:'Pending Manager Review',needs_correction:'Correction Required',ready_to_post:'Approved to Issue',cancelled:'Cancelled'}[state]||issue.status);
if($('outv2KpiPlanned'))$('outv2KpiPlanned').textContent=fmt(totalPlanned);
if($('outv2KpiPicked'))$('outv2KpiPicked').textContent=fmt(totalPicked);
if($('outv2KpiRemain'))$('outv2KpiRemain').textContent=fmt(Math.max(0,totalPlanned-totalPicked));
if($('outv2KpiLines'))$('outv2KpiLines').textContent=fmt((d.lines||[]).length);
if($('outv2KpiPickedHint'))$('outv2KpiPickedHint').textContent=posted?'Deducted on handover':'Reserved, not deducted';
$('outv2SourceDetails').innerHTML=fact('Source',issue.source_type==='manual'?'Manual issue':'Approved Request')+fact('Reference',issue.source_reference)+fact('Warehouse',warehouseName(issue.warehouse_id))+fact('Assigned',personName(issue.assigned_user_id))+fact('Created',issue.created_at)+fact('Stage',posted?'Issued':state)+fact('Picked',fmt(totalPicked)+' / '+fmt(totalPlanned))+fact('Stock Voucher',issue.stock_voucher_no||'Not posted');
$('outv2TaskStatus').textContent=state==='available'?(manager?'Available for an operator to claim. Managers assign and review; they do not pick.':'Available to claim. Start picking before saving stock quantities.'):
state==='in_progress'?(manager?'Picking is in progress. Quantities stay with the assigned operator until they submit.':'Picking in progress. Only the assigned operator may change quantities and submit for review.'):
state==='needs_correction'?(manager?'Returned for correction. The assigned operator updates the picks and resubmits.':'Returned for correction: '+(issue.review_note||'Review manager instructions, correct picks and resubmit.')):
state==='submitted'?'Picking submitted. Quantities are frozen until the manager approves or returns the task.':
state==='ready_to_post'?(external?'Approved external movement. Release only through Logistics Gate Pass.':internal?'Approved internal issue. Confirm handover within premises.':'Manager must classify this approved outward before release.') :
posted?'Issue posted. Stock was deducted once and a stock voucher was created.':'Task is closed.';
$('outv2Claim').hidden=!(state==='available'&&!issue.assigned_user_id&&canExecute);
$('outv2Submit').hidden=!(editable&&totalPicked>0.00001);
$('outv2PickNoteWrap').hidden=!editable;
if($('outv2ReviewControls'))$('outv2ReviewControls').hidden=!reviewable;
if($('outv2ReviewReleaseType'))$('outv2ReviewReleaseType').value=releaseType;
if($('outv2ClassifyReleaseType'))$('outv2ClassifyReleaseType').value='';
if($('outv2PartialHint'))$('outv2PartialHint').hidden=!shortPick;
if($('outv2Release'))$('outv2Release').hidden=!(manager&&!closed&&(state==='in_progress'||state==='needs_correction')&&totalPicked<=0.00001);
if($('outv2ReleaseManager'))$('outv2ReleaseManager').hidden=!(manager&&!closed&&(state==='in_progress'||state==='needs_correction')&&totalPicked<=0.00001);
if($('outv2Assign'))$('outv2Assign').hidden=!(manager&&!closed&&['available','in_progress','needs_correction'].indexOf(state)>=0);
$('outv2PickLines').innerHTML=(d.lines||[]).map(function(line){
var picks=picksByLine[String(line.id)]||[],picked=picks.reduce(function(a,p){return a+num(p.picked_qty)},0);
var summary='<div class="outv2-pick-head"><div><strong>'+html(line.item_name)+'</strong><small>'+html(line.item_code)+' · Planned '+fmt(line.planned_qty)+' · Picked '+fmt(picked)+' · Damaged '+fmt(line.damaged_qty)+' · Original approved '+fmt(line.approved_qty)+'</small></div>'+pill(closed?'posted':picked>0?'picking':'draft')+'</div>';
var list='<div class="outv2-pick-options" id="outv2Options'+line.id+'">'+picks.map(function(p){return '<div class="outv2-pick-option"><div><strong>'+html(p.location_code||p.location_name||'Stock location')+'</strong><small>Balance #'+p.stock_balance_id+'</small></div><span>'+fmt(p.picked_qty)+' picked</span></div>'}).join('')+'</div>';
var actions=editable?'<button class="outv2-btn" data-action="stock" data-line="'+line.id+'" data-item="'+line.item_id+'">Select / Edit Picking Location</button>':'';
return '<article class="outv2-pick-row">'+summary+list+actions+'</article>'
}).join('')||'<div class="outv2-empty">No stockable items on this outward.</div>';
$('outv2TaskHistory').innerHTML=(d.events||[]).map(function(e){return '<div><b>'+html(e.action)+'</b><span>'+html(e.reason||'Recorded')+'</span><small>'+html(personName(e.actor_user_id))+' · '+html(e.created_at)+'</small></div>'}).join('')||'<div><span>No task events recorded yet.</span></div>';
var cancelAction=root.querySelector('[data-action="cancel"]');if(cancelAction)cancelAction.hidden=!!issue.logistics_challan_id||['custody_transferred','transferred'].includes(state);
if($('outv2ManagerActions'))$('outv2ManagerActions').hidden=!manager||closed||!['available','in_progress','needs_correction','submitted','ready_to_post'].includes(state);
if(manager&&!closed){$('outv2Assignee').innerHTML='<option value="">Select employee</option>'+employees(issue.assigned_user_id)};
var confirm=$('outv2Confirm');
if(confirm){
$('outv2Receiver').value=issue.receiver_name||$('outv2Receiver').value||'';
$('outv2Destination').value=issue.destination||$('outv2Destination').value||'';
$('outv2Remarks').value=issue.remarks||'';
if($('outv2Classify'))$('outv2Classify').hidden=!(approved&&manager&&!releaseType);
if($('outv2InternalFields'))$('outv2InternalFields').hidden=!(approved&&manager&&canHandover&&internal);
if($('outv2ReleaseTypeInfo'))$('outv2ReleaseTypeInfo').textContent=external?'External movement — use Challan and Gate Pass.':internal?'Internal issue — no Gate Pass required.':'Choose a release type before confirming goods release.';
['outv2Receiver','outv2Destination','outv2Remarks'].forEach(function(k){$(k).disabled=!(approved&&manager&&canHandover&&internal)});
confirm.hidden=!approved||!manager||!canHandover||!internal;
confirm.disabled=confirm.hidden;
var openLogistics=$('outv2OpenLogistics');
if(openLogistics){openLogistics.hidden=!(approved&&manager&&external);openLogistics.textContent=issue.logistics_challan_id?'Open Linked Challan':'Prepare Challan & Gate Pass';openLogistics.onclick=function(){if(window.InventoryNavigate){if(issue.logistics_challan_id){window.InventoryNavigate('logistics-challan','Challan','Inventory & Warehouse • Logistics',{challan_id:String(issue.logistics_challan_id)});}else{window.InventoryNavigate('logistics-challan-new','New Challan','Inventory & Warehouse • Logistics',{outward:String(issue.id)});}}}}
$('outv2RetrySync').hidden=!(manager&&posted&&issue.source_type==='request'&&issue.source_sync_status!=='synced');
}
if($('outv2PostedInfo'))$('outv2PostedInfo').textContent=posted?'Stock voucher '+(issue.stock_voucher_no||'')+' · Issued by '+personName(issue.issued_by_user_id)+' at '+(issue.posted_at||'')+(issue.source_sync_status==='failed'?' · Request sync pending':''):approved?(external?'Continue in Logistics to issue documents and verify exit.':internal?'Approved for internal stock issue. Receiver and destination are required.':'Choose release type before issuing goods.'):'Manager approval is required before final handover.';
paintStage(state,issue.status);
root.classList.add('is-issue-open');
if(detailIssue!==Number(issue.id)){detailIssue=Number(issue.id);detailTab='overview'}
showDetailTab(detailTab);
icon();
}
function stockFor(lineId,itemId){if(!detail||!canExecute)return;var issue=detail.issue;api('stock',undefined,{outward_id:issue.id,item_id:itemId,warehouse_id:issue.warehouse_id}).then(function(balances){options[lineId]=balances;var lines=detail.picks||[];var el=$('outv2Options'+lineId);if(!el)return;
if(!balances.length){el.innerHTML='<div class="outv2-empty">No eligible stock-holding locations with quantity on hand.</div>';return;}
var assignedCode=String(balances[0].assigned_code||'');
var scanBox=assignedCode?'<div class="outv2-code-check"><div><strong>Assigned '+html((balances[0].code_kind||'item code').toUpperCase())+'</strong><small>'+html(assignedCode)+' · Optional scan to verify the item</small></div><input id="outv2Scan'+lineId+'" aria-label="Scan assigned item code" placeholder="Scan assigned code (optional)" autocomplete="off"></div>':'';
el.innerHTML=scanBox+balances.map(function(b){var pick=lines.find(function(p){return String(p.outward_line_id)===String(lineId)&&String(p.stock_balance_id)===String(b.balance_id)&&p.pick_status==='held'});var qty=pick?num(pick.picked_qty):0;return '<div class="outv2-pick-option"><div><strong>'+html(b.location_code||b.location_name||'Location')+'</strong><small>Available '+fmt(num(b.available_quantity)+qty)+' · On-hand '+fmt(b.quantity_on_hand)+'</small></div><input aria-label="Quantity to pick" id="outv2Qty'+b.balance_id+'" type="number" step="0.0001" min="0" value="'+qty+'"><button class="outv2-btn primary" data-action="save-pick" data-line="'+lineId+'" data-balance="'+b.balance_id+'">Save Pick</button><button class="outv2-btn" data-action="report-damage" data-line="'+lineId+'" data-balance="'+b.balance_id+'">Report damage</button></div>'}).join('');icon()}).catch(warn)}
function postPick(lineId,balanceId){if(!canExecute||!detail)return;var input=$('outv2Qty'+balanceId);if(!input)return;save('pick',{outward_id:detail.issue.id,line_id:lineId,balance_id:balanceId,quantity:input.value,scanned_code:getField('outv2Scan'+lineId)},function(data){detail=data;renderDoc()})}
var damageBusy=false;
function reportDamage(lineId,balanceId){
 if(!detail||!canExecute||damageBusy)return;
 var storeKey='inv-damage-'+detail.issue.brand_id+'-'+detail.issue.id+'-'+lineId+'-'+balanceId;
 var pending=null;try{pending=JSON.parse(sessionStorage.getItem(storeKey)||'null')}catch(e){}
 if(pending){askConfirm('Retry damage report','Retry the previous damage report? No duplicate stock transfer will be created.','Retry').then(function(ok){if(ok)sendDamage(pending,storeKey)});return}
 if(!pending){var quantity=window.prompt('Damaged quantity physically moved to quarantine:','');if(quantity===null)return;var q=Number(quantity);if(!isFinite(q)||q<=0){warn(new Error('Enter a positive damaged quantity.'));return}
 var held=(detail.picks||[]).find(function(p){return Number(p.outward_line_id)===lineId&&Number(p.stock_balance_id)===balanceId&&p.pick_status==='held'});
 var release=held?window.prompt('How many of these damaged units were already picked for this outward? (Max '+held.picked_qty+')','0'):'0';if(release===null)return;
 var reason=window.prompt('Damage reason:','');if(reason===null||!reason.trim())return;
 askConfirm('Confirm placement','Confirm physical placement in '+(detail.issue.quarantine_label||'the default quarantine area')+'.','Confirm placement').then(function(ok){if(!ok)return;pending={outward_id:detail.issue.id,line_id:lineId,balance_id:balanceId,quantity:q,damaged_picked_qty:Number(release),reason:reason.trim(),placement_confirmed:1,capture_key:'dmg-'+Date.now()+'-'+Math.random().toString(36).slice(2)};try{sessionStorage.setItem(storeKey,JSON.stringify(pending))}catch(e){}sendDamage(pending,storeKey)});
 }
}
function sendDamage(pending,storeKey){damageBusy=true;api('damage',pending).then(function(d){try{sessionStorage.removeItem(storeKey)}catch(e){}detail=d;renderDoc();alertBox('Damage recorded and transferred to quarantine.',true)}).catch(function(e){warn(e);askConfirm('Keep retry','Report did not complete. Keep this exact request for a safe retry? Cancel only after checking the register.','Keep retry').then(function(ok){if(ok)return;try{sessionStorage.removeItem(storeKey)}catch(x){}})}).finally(function(){damageBusy=false})}
function newOutward(requestId){var request=(ready||[]).filter(function(r){return String(r.id)===String(requestId)})[0];var warehouse=(request&&Number(request.warehouse_id)>0)?request.warehouse_id:($('outv2Warehouse')?$('outv2Warehouse').value:'');if(!warehouse&&dropdowns.warehouses&&dropdowns.warehouses.length===1)warehouse=dropdowns.warehouses[0].id;if(!warehouse){warn(new Error('Select the issue warehouse before preparing this request.'));return}save('prepare',{request_id:Number(requestId),warehouse_id:Number(warehouse)},function(data){load();openDoc(data.issue.id)})}
root.addEventListener('click',function(e){var target=e.target.closest('[data-action],[data-tab],[data-detail-tab]');if(!target||!root.contains(target))return;var a=target.dataset.action,id=Number(target.dataset.id);
if(target.hasAttribute('data-detail-tab')){showDetailTab(target.getAttribute('data-detail-tab'));return}
if(target.dataset.tab){tab=target.dataset.tab;tabs();renderTable();return}
if(a==='refresh'){load();return}if(a==='clear'){$('outv2Search').value='';$('outv2Warehouse').value='';$('outv2Status').value='';renderTable();return}
if(a==='open'){openDoc(id);return}if(a==='prepare'){newOutward(id);return}if(a==='back'){showList();load();return}
if(a==='claim'){if(!detail||!canExecute)return;save('claim',{outward_id:detail.issue.id},function(d){detail=d;detailTab='pick';renderDoc();load()});return}
if(a==='submit'){if(!detail||!canExecute)return;var note=getField('outv2PickNote');save('submit',{outward_id:detail.issue.id,note:note},function(d){detail=d;renderDoc();load()});return}
if(a==='review-approve'||a==='review-return'){
if(!detail||!manager)return;var note=getField('outv2ReviewNote'),decision=a==='review-approve'?'approve':'return';
if(decision==='return'&&!note){warn(new Error('Enter a reason for correction.'));return}
var partial=$('outv2AllowPartial')&&$('outv2AllowPartial').checked;
if(decision==='approve'&&$('outv2PartialHint')&&!$('outv2PartialHint').hidden&&(!partial||!note)){warn(new Error('This is a partial outward. Confirm partial approval and enter a reason before approving.'));return}
var releaseType=getField('outv2ReviewReleaseType');if(decision==='approve'&&!releaseType){warn(new Error('Choose the release type before approval.'));return}
save('review',{outward_id:detail.issue.id,decision:decision,note:note,allow_partial:partial?1:0,release_type:releaseType},function(d){detail=d;renderDoc();load()});return}
if(a==='classify-release'){if(!detail||!manager)return;var rt=getField('outv2ClassifyReleaseType');if(!rt){warn(new Error('Choose a release type.'));return}save('review',{outward_id:detail.issue.id,decision:'classify',release_type:rt},function(d){detail=d;renderDoc();load()});return}
if(a==='release'){if(!detail||!manager)return;var reason=window.prompt('Reason for releasing this task to the operator queue:','');if(reason===null)return;save('release',{outward_id:detail.issue.id,reason:reason},function(d){detail=d;renderDoc();load()});return}
if(a==='stock'){stockFor(Number(target.dataset.line),Number(target.dataset.item));return}
if(a==='report-damage'){reportDamage(Number(target.dataset.line),Number(target.dataset.balance));return}
if(a==='save-pick'){postPick(Number(target.dataset.line),Number(target.dataset.balance));return}
if(a==='manual'){$('outv2ManualLayer').hidden=false;document.body.style.overflow='hidden';if($('outv2ManualLines')&&!$('outv2ManualLines').children.length)$('outv2ManualLines').insertAdjacentHTML('beforeend',manualLine());icon();return}
if(a==='manual-close'){$('outv2ManualLayer').hidden=true;document.body.style.overflow='';return}
if(a==='manual-add'){if($('outv2ManualLines'))$('outv2ManualLines').insertAdjacentHTML('beforeend',manualLine());icon();return}
if(a==='manual-remove'){var manualRow=target.closest('.outv2-create-line');if(manualRow&&$('outv2ManualLines').children.length>1)manualRow.remove();return}
if(a==='assign'){if(!detail)return;var uid=Number($('outv2Assignee').value);if(!uid){warn(new Error('Select an active employee in this branch.'));return}save('assign',{outward_id:detail.issue.id,employee_id:uid},function(d){detail=d;renderDoc();load()});return}
if(a==='cancel'){if(!detail)return;askConfirm('Cancel outward','Cancel this unposted outward and release its stock reservations?','Cancel outward').then(function(ok){if(!ok)return;save('cancel',{outward_id:detail.issue.id},function(d){detail=d;renderDoc();load()})});return}
if(a==='retry-sync'){if(!manager||!detail)return;api('retry-sync',{outward_id:detail.issue.id}).then(function(d){detail=d;renderDoc();load();if(d.issue.source_sync_status==='synced')alertBox('Request fulfillment synchronized successfully.',true);else alertBox('Request sync is still pending. Check the server log and retry after resolving the source issue.',false)}).catch(warn);return}
});
$('outv2ManualLines')&&$('outv2ManualLines').addEventListener('change',function(e){var line=e.target.closest('.outv2-create-line');if(line)syncManualUnit(line)});
$('outv2ManualForm')&&$('outv2ManualForm').addEventListener('submit',function(e){e.preventDefault();var items=Array.prototype.map.call(document.querySelectorAll('#outv2ManualLines .outv2-create-line'),function(el){return {item_id:Number(el.querySelector('.outv2-manual-item').value),quantity:Number(el.querySelector('.outv2-manual-qty').value)}}).filter(function(line){return line.item_id>0&&line.quantity>0});if(!items.length){warn(new Error('Add at least one item and quantity.'));return}save('prepare',{warehouse_id:Number($('outv2ManualWarehouse').value),reference:String($('outv2ManualReference').value||''),items:items},function(d){$('outv2ManualLayer').hidden=true;document.body.style.overflow='';$('outv2ManualLines').innerHTML='';load();openDoc(d.issue.id)})});
$('outv2HandoverForm')&&$('outv2HandoverForm').addEventListener('submit',function(e){e.preventDefault();if(!detail||!manager||!canHandover||detail.issue.work_state!=='ready_to_post'||detail.issue.release_type!=='internal')return;var receiver=getField('outv2Receiver'),destination=getField('outv2Destination');if(!receiver||!destination){warn(new Error('Receiver and destination are required.'));return}var btn=$('outv2Confirm');btn.disabled=true;api('handover',{outward_id:detail.issue.id,receiver_name:receiver,destination:destination,remarks:getField('outv2Remarks')}).then(function(d){detail=d;alertBox(d.issue.source_sync_status==='failed'?'Stock issued and voucher posted, but Request synchronization failed. A manager must retry it.':'Stock issue confirmed. Stock voucher '+(d.issue.stock_voucher_no||'')+' posted.',d.issue.source_sync_status!=='failed');renderDoc();load()}).catch(warn).finally(function(){btn.disabled=false})});
$('outv2Search')&&$('outv2Search').addEventListener('input',renderTable);
$('outv2Warehouse')&&$('outv2Warehouse').addEventListener('change',renderTable);
$('outv2Status')&&$('outv2Status').addEventListener('change',renderTable);
load();icon();
})();
