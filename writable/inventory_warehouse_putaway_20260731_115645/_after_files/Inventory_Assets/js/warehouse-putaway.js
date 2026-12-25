(function (window, document) {
  'use strict';

  var root = document.querySelector('.wms-page[data-wms-page]');
  if (!root || root.dataset.wmsBound === '1') return;
  root.dataset.wmsBound = '1';
  var page = root.dataset.wmsPage;
  var state = { workspace: null, rows: [], tasks: [], profiles: [], busy: false };

  function qs(selector, scope) { return (scope || root).querySelector(selector); }
  function qsa(selector, scope) { return Array.prototype.slice.call((scope || root).querySelectorAll(selector)); }
  function esc(value) { return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]; }); }
  function nice(value) { return String(value || '').replace(/_/g, ' ').replace(/\b\w/g, function (c) { return c.toUpperCase(); }); }
  function number(value, decimals) { return Number(value || 0).toLocaleString('en-IN', {maximumFractionDigits: decimals == null ? 4 : decimals}); }
  function bool(value) { return Number(value || 0) === 1; }
  function icons() { if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons(); }
  function queryUrl(url, params) {
    var out = new URL(url, window.location.origin);
    var current = new URLSearchParams(window.location.search || '');
    current.delete('page');
    current.forEach(function (value, key) { if (!out.searchParams.has(key)) out.searchParams.set(key, value); });
    Object.keys(params || {}).forEach(function (key) { var value = params[key]; if (value !== '' && value != null) out.searchParams.set(key, value); });
    return out.toString();
  }
  function request(url, options) {
    return fetch(queryUrl(url, {}), options || {}).then(function (response) {
      return response.json().catch(function () { return {}; }).then(function (json) {
        if (!response.ok || json.success === false) throw new Error(json.message || ('Request failed (' + response.status + ')'));
        return json.data || {};
      });
    });
  }
  function post(url, payload) {
    return request(url, {method:'POST', headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'}, body:JSON.stringify(payload)});
  }
  function toast(message, tone) {
    var node = qs('[data-wms-toast]'); if (!node) return;
    node.textContent = message; node.className = 'wms-toast show ' + (tone || '');
    clearTimeout(toast.timer); toast.timer = setTimeout(function () { node.className = 'wms-toast'; }, 4200);
  }
  function feedback(selector, message, tone) {
    var node = qs(selector); if (!node) return;
    node.hidden = !message; node.textContent = message || ''; node.className = 'wms-feedback ' + (tone || '');
  }
  function stateView(message, icon) { return '<div class="wms-state"><div><i data-lucide="' + esc(icon || 'info') + '"></i><br>' + esc(message) + '</div></div>'; }
  function chip(value) { var key = String(value || 'unknown').toLowerCase().replace(/[^a-z0-9_-]/g, '_'); return '<span class="wms-chip ' + esc(key) + '">' + esc(nice(value || 'unknown')) + '</span>'; }
  function statCard(label, value, icon) { return '<article class="wms-stat"><div><small>' + esc(label) + '</small><strong>' + esc(number(value, 0)) + '</strong></div><span class="wms-stat-icon"><i data-lucide="' + esc(icon) + '"></i></span></article>'; }
  function setBusy(flag) { state.busy = flag; qsa('button').forEach(function (button) { if (button.dataset.forceDisabled === '1' || flag) button.disabled = flag || button.dataset.forceDisabled === '1'; }); }
  function serializeForm(form) {
    var payload = {};
    Array.prototype.slice.call(form.elements).forEach(function (field) {
      if (!field.name) return;
      if (field.type === 'checkbox') payload[field.name] = field.checked ? 1 : 0;
      else if (field.multiple) payload[field.name] = Array.prototype.slice.call(field.selectedOptions).map(function (o) { return o.value; });
      else payload[field.name] = field.value;
    });
    return payload;
  }
  function setFormValue(form, name, value) {
    var field = form.elements[name]; if (!field) return;
    if (field.type === 'checkbox') field.checked = bool(value);
    else if (field.multiple) Array.prototype.slice.call(field.options).forEach(function (o) { o.selected = (value || []).indexOf(o.value) !== -1; });
    else field.value = value == null ? '' : String(value);
  }

  function loadWorkspace() {
    return request(root.dataset.workspaceUrl).then(function (data) { state.workspace = data; return data; });
  }

  function locationStats() {
    var summary = (state.workspace && state.workspace.summary) || {};
    qs('[data-wms-stats]').innerHTML = statCard('Locations', summary.total_locations, 'map') + statCard('Active', summary.active_locations, 'circle-check') + statCard('Stock holding', summary.stock_holding_locations, 'package') + statCard('Receiving staging', summary.receiving_locations, 'package-open');
  }
  function fillLocationFilters() {
    var warehouse = qs('[data-location-warehouse]');
    (state.workspace.warehouses || []).forEach(function (row) { var o=document.createElement('option');o.value=row.id;o.textContent=(row.warehouse_code?row.warehouse_code+' · ':'')+row.warehouse_name;warehouse.appendChild(o); });
    var type = qs('[data-location-type]');
    (state.workspace.location_types || []).forEach(function (value) { var o=document.createElement('option');o.value=value;o.textContent=nice(value);type.appendChild(o); });
  }
  function filteredLocations() {
    var search = String((qs('[data-location-search]') || {}).value || '').toLowerCase();
    var warehouse = String((qs('[data-location-warehouse]') || {}).value || '');
    var type = String((qs('[data-location-type]') || {}).value || '');
    var status = String((qs('[data-location-status]') || {}).value || 'all');
    return (state.workspace.locations || []).filter(function (row) {
      var hay = String([row.location_code,row.location_name,row.storage_path,row.location_barcode].join(' ')).toLowerCase();
      return (!search || hay.indexOf(search) !== -1) && (!warehouse || String(row.warehouse_id) === warehouse) && (!type || row.location_type === type) && (status === 'all' || row.status === status);
    });
  }
  function renderLocations() {
    var host = qs('[data-location-table]'); var rows = filteredLocations();
    if (!rows.length) { host.innerHTML = stateView('No warehouse locations match these filters.', 'map-pin-off'); icons(); return; }
    var canManage = root.dataset.canManage === '1';
    var body = rows.map(function (row) {
      var capabilities = [];
      if (bool(row.is_stock_holding)) capabilities.push('Stock holding');
      if (bool(row.is_receiving_staging)) capabilities.push('Receiving');
      if (bool(row.is_qc_hold)) capabilities.push('QC Hold');
      if (bool(row.is_quarantine)) capabilities.push('Quarantine');
      if (bool(row.secure_storage)) capabilities.push('Secure');
      if (bool(row.cold_storage)) capabilities.push('Cold');
      var actions = canManage ? '<div class="wms-inline-actions"><button class="wms-btn" type="button" data-location-edit="'+row.id+'">Edit</button><button class="wms-btn" type="button" data-location-barcode="'+row.id+'">Barcode</button><button class="wms-btn" type="button" data-location-toggle="'+row.id+'">'+(row.status==='active'?'Deactivate':'Activate')+'</button></div>' : '';
      return '<tr><td><strong>'+esc(row.location_code)+'</strong><span class="wms-path">'+esc(row.storage_path)+'</span></td><td>'+esc(nice(row.location_type))+'</td><td>'+esc(row.warehouse_name)+'<br><span class="wms-muted">Branch #'+esc(row.branch_id)+'</span></td><td>'+capabilities.map(function(x){return '<span class="wms-chip">'+esc(x)+'</span>';}).join(' ')+'</td><td class="wms-number">'+esc(number(row.on_hand_quantity))+'</td><td>'+esc(row.capacity_used_percent==null?'Not limited':row.capacity_used_percent+'%')+'</td><td>'+chip(row.status)+'</td><td>'+esc(row.location_barcode||'—')+'</td><td>'+actions+'</td></tr>';
    }).join('');
    host.innerHTML='<div class="wms-table-wrap"><table class="wms-table"><thead><tr><th>Location & path</th><th>Type</th><th>Warehouse</th><th>Capabilities</th><th class="wms-number">On hand</th><th>Capacity use</th><th>Status</th><th>Barcode</th><th>Actions</th></tr></thead><tbody>'+body+'</tbody></table></div>';
    icons();
  }
  function fillLocationForm(row) {
    var form = qs('[data-location-form]'); form.reset();
    var warehouses = state.workspace.warehouses || []; var locations = state.workspace.locations || [];
    var warehouseField=form.elements.warehouse_id;warehouseField.innerHTML='<option value="">Select warehouse</option>';warehouses.forEach(function(w){var o=document.createElement('option');o.value=w.id;o.textContent=(w.warehouse_code?w.warehouse_code+' · ':'')+w.warehouse_name;warehouseField.appendChild(o);});
    var typeField=form.elements.location_type;typeField.innerHTML='<option value="">Select type</option>';state.workspace.location_types.forEach(function(value){var o=document.createElement('option');o.value=value;o.textContent=nice(value);typeField.appendChild(o);});
    Object.keys(row || {}).forEach(function (key) { setFormValue(form, key, row[key]); });
    if (!row) { setFormValue(form,'status','active'); }
    fillParentLocations((row && row.warehouse_id) || '', (row && row.parent_id) || '', (row && row.id) || 0);
    qs('[data-location-modal-title]').textContent=row?'Edit storage location':'New storage location';feedback('[data-location-feedback]','');
  }
  function fillParentLocations(warehouseId, selected, excludedId) {
    var field=qs('[data-location-form]').elements.parent_id;field.innerHTML='<option value="">Root location</option>';
    (state.workspace.locations||[]).filter(function(l){return String(l.warehouse_id)===String(warehouseId)&&Number(l.id)!==Number(excludedId)&&l.status==='active';}).forEach(function(l){var o=document.createElement('option');o.value=l.id;o.textContent=l.storage_path;o.selected=String(selected)===String(l.id);field.appendChild(o);});
  }
  function locationTypeDefaults(type) {
    var form=qs('[data-location-form]');var stock=['bin','shelf','pallet_position','floor_position','bulk_zone','yard_position','secure_cage','cold_storage'].indexOf(type)!==-1;
    setFormValue(form,'is_stock_holding',stock);setFormValue(form,'is_pickable',stock&&type!=='yard_position');setFormValue(form,'is_putaway_enabled',stock);
    setFormValue(form,'is_receiving_staging',type==='receiving_staging');setFormValue(form,'is_qc_hold',type==='qc_hold');setFormValue(form,'is_quarantine',type==='quarantine');setFormValue(form,'secure_storage',type==='secure_cage');setFormValue(form,'cold_storage',type==='cold_storage');
  }
  function openLocation(row) { fillLocationForm(row);var modal=qs('[data-location-modal]');modal.classList.add('show');modal.setAttribute('aria-hidden','false');icons(); }
  function closeLocation() { var modal=qs('[data-location-modal]');modal.classList.remove('show');modal.setAttribute('aria-hidden','true'); }
  function loadLocations() {
    qs('[data-location-table]').innerHTML=stateView('Loading warehouse locations…','loader-circle');icons();
    return loadWorkspace().then(function(){locationStats();fillLocationFilters();renderLocations();icons();}).catch(function(e){qs('[data-location-table]').innerHTML=stateView(e.message,'triangle-alert');toast(e.message,'error');icons();});
  }

  function putawayStats() {
    var summary=(state.workspace&&state.workspace.summary)||{};
    qs('[data-wms-stats]').innerHTML=statCard('All tasks',summary.total_tasks,'list-checks')+statCard('Open tasks',summary.open_tasks,'route')+statCard('Completed',summary.completed_tasks,'circle-check')+statCard('Exceptions',summary.exception_tasks,'triangle-alert');
  }
  function destinationOptions(task, selected) {
    return (state.workspace.locations||[]).filter(function(l){return Number(l.warehouse_id)===Number(task.warehouse_id)&&l.status==='active'&&bool(l.is_stock_holding)&&bool(l.is_putaway_enabled)&&!bool(l.is_receiving_staging)&&!bool(l.is_qc_hold)&&!bool(l.is_quarantine);}).map(function(l){return '<option value="'+l.id+'"'+(String(selected)===String(l.id)?' selected':'')+'>'+esc(l.storage_path+' · '+nice(l.location_type))+'</option>';}).join('');
  }
  function filteredTasks() {
    var search=String((qs('[data-putaway-search]')||{}).value||'').toLowerCase();var status=String((qs('[data-putaway-status]')||{}).value||'all');
    return state.tasks.filter(function(task){var lineText=(task.lines||[]).map(function(l){return [l.item_code,l.sku,l.item_name,(l.allocations||[]).map(function(a){return a.storage_path;}).join(' ')].join(' ');}).join(' ');var hay=String([task.task_no,task.delivery_no,task.warehouse_name,lineText].join(' ')).toLowerCase();return(!search||hay.indexOf(search)!==-1)&&(status==='all'||task.status===status);});
  }
  function renderPutaway() {
    var host=qs('[data-putaway-list]');var tasks=filteredTasks();if(!tasks.length){host.innerHTML=stateView('No putaway tasks match this queue.','route-off');icons();return;}
    var canAssign=root.dataset.canAssign==='1';var canConfirm=root.dataset.canConfirm==='1';
    host.innerHTML='<div class="wms-task-list">'+tasks.map(function(task){var pct=Number(task.accepted_quantity||0)>0?Math.min(100,Math.round(Number(task.posted_quantity||0)/Number(task.accepted_quantity)*100)):0;var lines=(task.lines||[]).map(function(line){var allocations=(line.allocations||[]).map(function(a){return '<tr><td><span class="wms-path">'+esc(a.storage_path)+'</span></td><td class="wms-number">'+esc(number(a.planned_quantity))+'</td><td class="wms-number">'+esc(number(a.confirmed_quantity))+'</td><td>'+chip(a.status)+'</td><td>'+(canConfirm&&a.status!=='completed'&&a.status!=='cancelled'?'<button class="wms-btn wms-btn-primary" type="button" data-allocation-confirm="'+a.id+'">Confirm</button>':'')+'</td></tr>';}).join('');var form=canAssign&&Number(line.remaining_to_plan)>0&&task.status!=='completed'?'<div class="wms-allocation-form" data-allocation-form data-task-id="'+task.id+'" data-line-id="'+line.id+'"><select class="wms-select" data-allocation-target><option value="">Storage destination</option>'+destinationOptions(task,'')+'</select><input class="wms-control" type="number" min="0.0001" step="0.0001" max="'+esc(line.remaining_to_plan)+'" value="'+esc(line.remaining_to_plan)+'" data-allocation-quantity><button class="wms-btn wms-btn-primary" type="button" data-allocation-add>Assign</button></div>':'';return '<div><h3>'+esc(line.item_code+' · '+line.item_name)+'</h3><p class="wms-muted">Accepted '+esc(number(line.accepted_quantity))+' · planned '+esc(number(line.planned_quantity))+' · posted '+esc(number(line.posted_quantity))+' · remaining '+esc(number(line.remaining_to_post))+'</p>'+(allocations?'<div class="wms-table-wrap"><table class="wms-table"><thead><tr><th>Storage destination</th><th class="wms-number">Planned</th><th class="wms-number">Confirmed</th><th>Status</th><th>Action</th></tr></thead><tbody>'+allocations+'</tbody></table></div>':'')+form+'</div>';}).join('');return '<details class="wms-task" '+(task.status!=='completed'?'open':'')+'><summary><div><strong>'+esc(task.task_no)+'</strong><br><span class="wms-muted">'+esc(task.delivery_no+' · '+task.warehouse_name+' · '+task.source_location_name)+'</span></div><div class="wms-task-meta">'+chip(task.status)+'<span>'+esc(number(task.posted_quantity))+' / '+esc(number(task.accepted_quantity))+'</span></div></summary><div class="wms-task-body"><div class="wms-progress"><span style="width:'+pct+'%"></span></div>'+lines+'</div></details>';}).join('')+'</div>';
    icons();
  }
  function loadPutaway() {
    qs('[data-putaway-list]').innerHTML=stateView('Loading putaway tasks…','loader-circle');icons();
    return Promise.all([loadWorkspace(),request(root.dataset.listUrl)]).then(function(values){state.tasks=values[1].rows||[];putawayStats();renderPutaway();icons();}).catch(function(e){qs('[data-putaway-list]').innerHTML=stateView(e.message,'triangle-alert');toast(e.message,'error');icons();});
  }

  function locatorStats(rows) {
    var itemIds={},locations={},warehouses={},available=0;rows.forEach(function(r){itemIds[r.item_id]=1;locations[r.location_id]=1;warehouses[r.warehouse_id]=1;available+=Number(r.available_quantity||0);});
    qs('[data-wms-stats]').innerHTML=statCard('Matching items',Object.keys(itemIds).length,'package-search')+statCard('Locations',Object.keys(locations).length,'map-pin')+statCard('Warehouses',Object.keys(warehouses).length,'warehouse')+statCard('Available units',available,'package-check');
  }
  function fillLocatorFilters() {
    var wh=qs('[data-locator-warehouse]');(state.workspace.warehouses||[]).forEach(function(w){var o=document.createElement('option');o.value=w.id;o.textContent=(w.warehouse_code?w.warehouse_code+' · ':'')+w.warehouse_name;wh.appendChild(o);});
    var type=qs('[data-locator-type]');(state.workspace.location_types||[]).forEach(function(v){var o=document.createElement('option');o.value=v;o.textContent=nice(v);type.appendChild(o);});
  }
  function renderLocator(rows) {
    var host=qs('[data-locator-table]');locatorStats(rows);if(!rows.length){host.innerHTML=stateView('No stock locations match this search.','search-x');icons();return;}
    var body=rows.map(function(r){return '<tr><td><strong>'+esc(r.item_code)+'</strong><br>'+esc(r.item_name)+'<br><span class="wms-muted">'+esc(r.sku||'')+'</span></td><td>'+esc(r.warehouse_name)+'<br><span class="wms-muted">'+esc(r.branch_name||('Branch #'+r.branch_id))+'</span></td><td><span class="wms-path">'+esc(r.storage_path)+'</span>'+chip(r.location_type)+'</td><td>'+esc(r.batch_no||'—')+'</td><td>'+esc(r.serial_no||'—')+'</td><td class="wms-number">'+esc(number(r.quantity_on_hand))+'</td><td class="wms-number">'+esc(number(r.reserved_quantity))+'</td><td class="wms-number">'+esc(number(r.available_quantity))+'</td><td>'+chip(r.stock_status)+'</td><td>'+esc(r.expiry_date||'—')+'</td><td>'+esc(r.capacity_used_percent==null?'Not limited':r.capacity_used_percent+'%')+'</td><td>'+esc(r.last_movement_at||'—')+'<br><span class="wms-muted">'+esc(r.linked_reference||'')+'</span></td></tr>';}).join('');
    host.innerHTML='<div class="wms-table-wrap"><table class="wms-table"><thead><tr><th>Item</th><th>Warehouse / branch</th><th>Complete storage path</th><th>Batch</th><th>Serial</th><th class="wms-number">On hand</th><th class="wms-number">Reserved</th><th class="wms-number">Available</th><th>Status</th><th>Expiry</th><th>Capacity</th><th>Last movement / ref</th></tr></thead><tbody>'+body+'</tbody></table></div><div class="wms-scroll-note">Showing all '+rows.length+' matching storage rows. Scroll inside the table on smaller screens.</div>';icons();
  }
  function searchLocator() {
    var params={search:(qs('[data-locator-search]')||{}).value||'',warehouse_id:(qs('[data-locator-warehouse]')||{}).value||'',location_type:(qs('[data-locator-type]')||{}).value||''};qs('[data-locator-table]').innerHTML=stateView('Searching stock locations…','loader-circle');icons();
    return request(queryUrl(root.dataset.locatorUrl,params)).then(function(data){state.rows=data.rows||[];renderLocator(state.rows);}).catch(function(e){qs('[data-locator-table]').innerHTML=stateView(e.message,'triangle-alert');toast(e.message,'error');icons();});
  }
  function loadLocator() { return loadWorkspace().then(function(){fillLocatorFilters();return searchLocator();}); }

  function profileStats(rows) {
    var configured=0,gaps=0,restricted=0;rows.forEach(function(r){if(bool(r.requires_business_confirmation))gaps++;else configured++;if(r.storage_mode==='restricted')restricted++;});
    qs('[data-wms-stats]').innerHTML=statCard('Stockable items',rows.length,'boxes')+statCard('Configured',configured,'circle-check')+statCard('Needs confirmation',gaps,'circle-help')+statCard('Restricted',restricted,'shield-check');
  }
  function renderProfiles() {
    var host=qs('[data-profile-table]');var canManage=root.dataset.canManage==='1';profileStats(state.profiles);if(!state.profiles.length){host.innerHTML=stateView('No stockable items match this search.','package-x');icons();return;}
    var body=state.profiles.map(function(r){var types=(r.allowed_location_types||[]).map(function(v){return '<span class="wms-chip">'+esc(nice(v))+'</span>';}).join(' ');var rules=[];if(bool(r.requires_secure_storage))rules.push('Secure');if(bool(r.requires_cold_storage))rules.push('Cold');if(bool(r.requires_hazardous_storage))rules.push('Hazardous');if(bool(r.requires_floor_space))rules.push('Floor');if(bool(r.requires_pallet))rules.push('Pallet');if(bool(r.lot_separation_required))rules.push('Lot separation');if(bool(r.serial_separation_required))rules.push('Serial separation');return '<tr><td><strong>'+esc(r.item_code)+'</strong><br>'+esc(r.item_name)+'<br><span class="wms-muted">'+esc(r.sku||'')+'</span></td><td>'+chip(r.profile_id?r.storage_mode:'flexible')+'</td><td>'+(r.preferred_location_type?esc(nice(r.preferred_location_type)):'No preference')+'</td><td><div class="wms-profile-types">'+(types||'<span class="wms-muted">Any active stock-holding type</span>')+'</div></td><td>'+esc(rules.join(', ')||'No restrictive requirements')+'</td><td>'+(bool(r.requires_business_confirmation)?chip('pending'):'Configured')+'</td><td>'+(canManage?'<button class="wms-btn" type="button" data-profile-edit="'+r.item_id+'">'+(r.profile_id?'Edit':'Configure')+'</button>':'')+'</td></tr>';}).join('');host.innerHTML='<div class="wms-table-wrap"><table class="wms-table"><thead><tr><th>Item</th><th>Mode</th><th>Preferred</th><th>Allowed types</th><th>Requirements</th><th>Confirmation</th><th>Action</th></tr></thead><tbody>'+body+'</tbody></table></div>';icons();
  }
  function loadProfiles() {
    var search=(qs('[data-profile-search]')||{}).value||'';qs('[data-profile-table]').innerHTML=stateView('Loading item storage profiles…','loader-circle');icons();
    return Promise.all([state.workspace?Promise.resolve(state.workspace):loadWorkspace(),request(queryUrl(root.dataset.listUrl,{search:search}))]).then(function(values){state.profiles=values[1].rows||[];renderProfiles();icons();}).catch(function(e){qs('[data-profile-table]').innerHTML=stateView(e.message,'triangle-alert');toast(e.message,'error');icons();});
  }
  function openProfile(row) {
    var form=qs('[data-profile-form]');form.reset();setFormValue(form,'stackable',row.stackable==null?1:row.stackable);setFormValue(form,'item_id',row.item_id);setFormValue(form,'storage_mode',row.storage_mode||'flexible');
    var preferred=form.elements.preferred_location_type;var allowed=form.elements.allowed_location_types;preferred.innerHTML='<option value="">No preference</option>';allowed.innerHTML='';(state.workspace.location_types||[]).forEach(function(v){var a=document.createElement('option');a.value=v;a.textContent=nice(v);allowed.appendChild(a);var p=document.createElement('option');p.value=v;p.textContent=nice(v);preferred.appendChild(p);});
    ['preferred_location_type','allowed_location_types','maximum_stack_height','unit_weight','unit_volume','requires_secure_storage','requires_cold_storage','requires_hazardous_storage','requires_floor_space','requires_pallet','stackable','lot_separation_required','serial_separation_required'].forEach(function(k){setFormValue(form,k,row[k]);});
    qs('[data-profile-item]').textContent=row.item_code+' · '+row.item_name;feedback('[data-profile-feedback]','');var modal=qs('[data-profile-modal]');modal.classList.add('show');modal.setAttribute('aria-hidden','false');icons();
  }
  function closeProfile(){var modal=qs('[data-profile-modal]');modal.classList.remove('show');modal.setAttribute('aria-hidden','true');}

  root.addEventListener('click', function (event) {
    var button=event.target.closest('button'); if (!button) return;
    if (button.matches('[data-wms-refresh]')) { if(page==='locations')loadLocations();else if(page==='putaway')loadPutaway();else if(page==='locator')searchLocator();else loadProfiles(); return; }
    if (page==='locations') {
      if(button.matches('[data-location-new]')){openLocation(null);return;}
      if(button.matches('[data-location-close]')){closeLocation();return;}
      if(button.matches('[data-location-edit]')){var row=(state.workspace.locations||[]).filter(function(x){return String(x.id)===button.dataset.locationEdit;})[0];if(row)openLocation(row);return;}
      if(button.matches('[data-location-toggle]')){setBusy(true);post(root.dataset.toggleUrl,{id:Number(button.dataset.locationToggle)}).then(function(){toast('Location status updated.','ok');return loadLocations();}).catch(function(e){toast(e.message,'error');}).finally(function(){setBusy(false);});return;}
      if(button.matches('[data-location-barcode]')){setBusy(true);post(root.dataset.barcodeUrl,{location_id:Number(button.dataset.locationBarcode)}).then(function(data){toast('Barcode '+data.barcode_value+' is ready.','ok');return loadLocations();}).catch(function(e){toast(e.message,'error');}).finally(function(){setBusy(false);});return;}
    }
    if(page==='putaway'){
      if(button.matches('[data-putaway-create]')){var inboundId=Number((qs('[data-putaway-inbound]')||{}).value||0);if(!inboundId)return toast('Enter an inbound delivery id.','error');setBusy(true);post(root.dataset.createUrl,{inbound_delivery_id:inboundId,idempotency_key:'putaway:inbound:'+inboundId}).then(function(){toast('Putaway task created.','ok');return loadPutaway();}).catch(function(e){toast(e.message,'error');}).finally(function(){setBusy(false);});return;}
      if(button.matches('[data-allocation-add]')){var box=button.closest('[data-allocation-form]');var target=Number((qs('[data-allocation-target]',box)||{}).value||0);var qty=Number((qs('[data-allocation-quantity]',box)||{}).value||0);if(!target||qty<=0)return toast('Choose a storage destination and quantity.','error');var taskId=Number(box.dataset.taskId),lineId=Number(box.dataset.lineId);setBusy(true);post(root.dataset.assignUrl,{task_id:taskId,allocations:[{task_line_id:lineId,target_location_id:target,planned_quantity:qty,idempotency_key:'ui:'+taskId+':'+lineId+':'+target+':'+Date.now()}]}).then(function(){toast('Putaway allocation assigned.','ok');return loadPutaway();}).catch(function(e){toast(e.message,'error');}).finally(function(){setBusy(false);});return;}
      if(button.matches('[data-allocation-confirm]')){if(!window.confirm('Confirm this allocation and post accepted stock to the selected destination?'))return;setBusy(true);post(root.dataset.confirmUrl,{allocation_id:Number(button.dataset.allocationConfirm)}).then(function(data){toast(data.already_confirmed?'Allocation was already confirmed.':'Putaway confirmed and stock posted.','ok');return loadPutaway();}).catch(function(e){toast(e.message,'error');}).finally(function(){setBusy(false);});return;}
    }
    if(page==='locator'&&button.matches('[data-locator-submit]')){searchLocator();return;}
    if(page==='profiles'){
      if(button.matches('[data-profile-submit]')){loadProfiles();return;}
      if(button.matches('[data-profile-close]')){closeProfile();return;}
      if(button.matches('[data-profile-edit]')){var profile=state.profiles.filter(function(x){return String(x.item_id)===button.dataset.profileEdit;})[0];if(profile)openProfile(profile);return;}
    }
  });
  root.addEventListener('input', function (event) {
    if(page==='locations'&&event.target.matches('[data-location-search]'))renderLocations();
    if(page==='putaway'&&event.target.matches('[data-putaway-search]'))renderPutaway();
    if(page==='locator'&&event.target.matches('[data-locator-search]')&&event.key==='Enter')searchLocator();
  });
  root.addEventListener('change', function (event) {
    if(page==='locations'&&event.target.matches('[data-location-warehouse],[data-location-type],[data-location-status]'))renderLocations();
    if(page==='locations'&&event.target.name==='warehouse_id')fillParentLocations(event.target.value,'',Number(qs('[data-location-form]').elements.id.value||0));
    if(page==='locations'&&event.target.name==='location_type')locationTypeDefaults(event.target.value);
    if(page==='putaway'&&event.target.matches('[data-putaway-status]'))renderPutaway();
  });
  var locationForm=qs('[data-location-form]');if(locationForm)locationForm.addEventListener('submit',function(event){event.preventDefault();var payload=serializeForm(locationForm);setBusy(true);feedback('[data-location-feedback]','Saving…');post(root.dataset.saveUrl,payload).then(function(){feedback('[data-location-feedback]','Storage location saved.','ok');toast('Storage location saved.','ok');closeLocation();return loadLocations();}).catch(function(e){feedback('[data-location-feedback]',e.message,'error');}).finally(function(){setBusy(false);});});
  var profileForm=qs('[data-profile-form]');if(profileForm)profileForm.addEventListener('submit',function(event){event.preventDefault();var payload=serializeForm(profileForm);setBusy(true);feedback('[data-profile-feedback]','Saving…');post(root.dataset.saveUrl,payload).then(function(){feedback('[data-profile-feedback]','Storage profile saved.','ok');toast('Storage profile saved.','ok');closeProfile();return loadProfiles();}).catch(function(e){feedback('[data-profile-feedback]',e.message,'error');}).finally(function(){setBusy(false);});});

  if(page==='locations')loadLocations();
  else if(page==='putaway'){var inboundParam=new URLSearchParams(window.location.search||'').get('inbound_id');if(inboundParam&&qs('[data-putaway-inbound]'))qs('[data-putaway-inbound]').value=inboundParam;loadPutaway();}
  else if(page==='locator')loadLocator().catch(function(e){toast(e.message,'error');});
  else if(page==='profiles')loadProfiles();
  icons();
})(window, document);
