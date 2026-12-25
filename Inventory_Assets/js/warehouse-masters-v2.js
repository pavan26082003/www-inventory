(function () {
  'use strict';
  var root = document.getElementById('whm2');
  if (!root || root.getAttribute('data-initialized') === '1') { return; }
  root.setAttribute('data-initialized', '1');
  var api = root.getAttribute('data-api') || '';
  var app = document.getElementById('inventoryApp');
  var permissions = [];
  var context = {};
  try { permissions = JSON.parse(app.getAttribute('data-inventory-permissions') || '[]'); } catch (ignore) {}
  try { context = JSON.parse(app.getAttribute('data-inventory-context') || '{}'); } catch (ignore2) {}
  var canManage = permissions.indexOf('inventory.*') !== -1 || permissions.indexOf('inventory.warehouse_location.manage') !== -1 || permissions.indexOf('inventory.masters.manage') !== -1;
  var state = { tab: 'warehouses', warehouses: [], locations: [], managers: [], branch: {}, currentPage: 1, pageSize: 10, busy: false, dialog: '', modalItem: null };

  function el(id) { return root.querySelector('#' + id); }
  function esc(value) { return String(value === undefined || value === null ? '' : value).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;'); }
  function icon(name) { return '<i data-lucide="' + name + '"></i>'; }
  function refreshIcons() { if (window.lucide && typeof window.lucide.createIcons === 'function') { window.lucide.createIcons(); } }
  function intVal(value) { return parseInt(value,10) || 0; }
  function txt(value) { return String(value === null || value === undefined ? '' : value); }
  function formatType(value) { return txt(value).replace(/_/g,' ').replace(/\b\w/g, function (c) { return c.toUpperCase(); }); }
  function setNotice(message, bad) {
    var notice = el('whm2Notice');
    if (!notice) { return; }
    notice.textContent = message || '';
    notice.className = 'whm2-notice' + (bad ? ' error' : '');
    notice.hidden = !message;
  }
  function csrfSafeUrl(path) {
    var params = new URLSearchParams(window.location.search || '');
    params.delete('page'); params.delete('request_id'); params.delete('inbound_id'); params.delete('dispatch_id');
    var query = params.toString();
    return api.replace(/\/$/, '') + '/' + path + (query ? '?' + query : '');
  }
  function request(path, data) {
    var options = {method:data ? 'POST' : 'GET', credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest'}};
    if (data) { options.headers['Content-Type'] = 'application/json'; options.body = JSON.stringify(data); }
    return fetch(csrfSafeUrl(path),options).then(function (response) {
      return response.json().catch(function () { return {}; }).then(function (payload) {
        if (!response.ok || !payload || payload.success === false) {
          throw new Error((payload && payload.message) || ('Request failed: ' + response.status));
        }
        return payload.data || {};
      });
    });
  }
  function setLoading() {
    el('whm2Rows').innerHTML = '<tr><td class="whm2-empty" colspan="9">Loading warehouse data…</td></tr>';
  }
  function load(done) {
    setLoading();
    return request('workspace').then(function (data) {
      state.warehouses = Array.isArray(data.warehouses) ? data.warehouses : [];
      state.locations = Array.isArray(data.locations) ? data.locations : [];
      state.managers = Array.isArray(data.managers) ? data.managers : [];
      state.branch = data.branch || {};
      var stats = data.summary || {};
      el('whm2Total').textContent = stats.warehouses || 0;
      el('whm2Active').textContent = stats.active_warehouses || 0;
      el('whm2Locations').textContent = stats.locations || 0;
      el('whm2Ready').textContent = stats.ready_warehouses || 0;
      el('whm2WhCount').textContent = '(' + state.warehouses.length + ')';
      el('whm2LocCount').textContent = '(' + state.locations.length + ')';
      var branchName = txt(state.branch.name || state.branch.id || 'Current branch');
      el('whm2Branch').innerHTML = '<option value="' + esc(state.branch.id) + '">' + esc(branchName) + '</option>';
      var previousWarehouse = el('whm2WarehouseFilter').value;
      el('whm2WarehouseFilter').innerHTML = '<option value="all">All Warehouses</option>' + state.warehouses.map(function (w) {
        return '<option value="' + intVal(w.id) + '">' + esc(w.warehouse_name) + '</option>';
      }).join('');
      if (previousWarehouse) { el('whm2WarehouseFilter').value = previousWarehouse; }
      render();
      if (typeof done === 'function') { done(); }
    }).catch(function (error) {
      el('whm2Rows').innerHTML = '<tr><td class="whm2-empty" colspan="9">Unable to load warehouse records.</td></tr>';
      setNotice(error.message, true);
    });
  }
  function searchableWarehouse(row) {
    return [row.warehouse_code, row.warehouse_name, row.manager_name, row.city, row.state, row.warehouse_type, row.branch_name].join(' ').toLowerCase();
  }
  function searchableLocation(row) {
    return [row.location_code,row.location_name,row.warehouse_code,row.warehouse_name,row.location_type,row.zone_name,row.rack_name,row.bin_name].join(' ').toLowerCase();
  }
  function visibleRows() {
    var search = el('whm2Search').value.trim().toLowerCase();
    var status = el('whm2Status').value;
    var readiness = el('whm2Readiness').value;
    var warehouseId = el('whm2WarehouseFilter').value;
    return (state.tab === 'warehouses' ? state.warehouses : state.locations).filter(function (row) {
      if (search && (state.tab === 'warehouses' ? searchableWarehouse(row) : searchableLocation(row)).indexOf(search) === -1) { return false; }
      if (status !== 'all' && txt(row.status) !== status) { return false; }
      if (state.tab === 'warehouses' && readiness !== 'all') {
        if (readiness === 'ready' && !row.ready) { return false; }
        if (readiness === 'needs-setup' && row.ready) { return false; }
      }
      if (state.tab === 'locations' && warehouseId !== 'all' && intVal(row.warehouse_id) !== intVal(warehouseId)) { return false; }
      return true;
    });
  }
  function badge(value, style) { return '<span class="whm2-pill ' + style + '">' + esc(value) + '</span>'; }
  function warehouseRow(row) {
    var address = [row.city, row.state].filter(Boolean).join(', ');
    var stageMissing = intVal(row.receiving_count) !== 1 || intVal(row.dispatch_count) !== 1;
    var actions = '<div class="whm2-row-actions">' +
      '<button class="whm2-icon-button" type="button" data-action="view-warehouse" data-id="' + intVal(row.id) + '" title="View warehouse" aria-label="View warehouse">' + icon('eye') + '</button>';
    if (canManage) {
      actions += '<button class="whm2-icon-button" type="button" data-action="edit-warehouse" data-id="' + intVal(row.id) + '" title="Edit warehouse" aria-label="Edit warehouse">' + icon('pencil') + '</button>';
      if (stageMissing && txt(row.status) === 'active') {
        actions += '<button class="whm2-icon-button" type="button" data-action="staging" data-id="' + intVal(row.id) + '" title="Set up receiving and dispatch stages" aria-label="Initialize staging">' + icon('wrench') + '</button>';
      }
      actions += '<button class="whm2-icon-button" type="button" data-action="toggle-warehouse" data-id="' + intVal(row.id) + '" title="' + (row.status === 'active' ? 'Deactivate' : 'Activate') + ' warehouse" aria-label="Change warehouse status">' + icon('ellipsis-vertical') + '</button>';
    }
    actions += '</div>';
    return '<tr><td>' + '<span class="whm2-code">' + esc(row.warehouse_code) + '</span></td>' +
      '<td><span class="whm2-name">' + esc(row.warehouse_name) + '</span>' + (address ? '<span class="whm2-detail">' + icon('map-pin') + ' ' + esc(address) + '</span>' : '') + '</td>' +
      '<td>' + esc(row.branch_name || state.branch.name) + '</td><td>' + badge(formatType(row.warehouse_type),'type') + '</td>' +
      '<td>' + esc(row.manager_name || 'Not assigned') + '</td><td>' + badge(row.location_count || 0,'count') + '</td>' +
      '<td>' + (row.ready ? badge('✓ Ready','ready') : badge('Needs setup','setup')) + '</td>' +
      '<td>' + badge(formatType(row.status),row.status === 'active' ? 'active' : 'inactive') + '</td><td>' + actions + '</td></tr>';
  }
  function locationRow(row) {
    var actions = '<div class="whm2-row-actions"><button type="button" class="whm2-icon-button" data-action="view-location" data-id="' + intVal(row.id) + '" title="View location" aria-label="View location">' + icon('eye') + '</button>';
    var system = intVal(row.is_receiving_staging) === 1 || intVal(row.is_outbound_staging) === 1 || /^SYS-(QUAR|QC|REP)-[0-9]+$/i.test(row.location_code || '');
    if (canManage && !system) {
      actions += '<button type="button" class="whm2-icon-button" data-action="edit-location" data-id="' + intVal(row.id) + '" title="Edit location" aria-label="Edit location">' + icon('pencil') + '</button>' +
        '<button type="button" class="whm2-icon-button" data-action="toggle-location" data-id="' + intVal(row.id) + '" title="Activate / deactivate location" aria-label="Change location status">' + icon('ellipsis-vertical') + '</button>';
    }
    return '<tr><td>' + '<span class="whm2-code">' + esc(row.location_code) + '</span></td>' +
      '<td><span class="whm2-name">' + esc(row.location_name) + '</span>' + (row.parent_name ? '<span class="whm2-detail">Under: ' + esc(row.parent_name) + '</span>' : '') + '</td>' +
      '<td>' + esc(row.warehouse_name) + '</td><td>' + badge(formatType(row.location_type),'type') + '</td>' +
      '<td>' + (intVal(row.is_stock_holding) ? badge('Stock holding','ready') : badge('Non-stock','count')) + '</td>' +
      '<td>' + (intVal(row.is_pickable) ? 'Yes' : 'No') + '</td><td>' + esc(txt(row.on_hand_quantity)) + '</td>' +
      '<td>' + badge(formatType(row.status),row.status === 'active' ? 'active' : 'inactive') + '</td><td>' + actions + '</div></td></tr>';
  }
  function render() {
    var locationsMode = state.tab === 'locations';
    el('whm2ReadinessWrap').hidden = locationsMode;
    el('whm2WarehouseWrap').hidden = !locationsMode;
    el('whm2Search').placeholder = locationsMode ? 'Search location code, name, or warehouse' : 'Search warehouse code, name, or manager';
    el('whm2Head').innerHTML = locationsMode ? '<tr><th>Location Code</th><th>Location Name</th><th>Warehouse</th><th>Type</th><th>Storage</th><th>Pickable</th><th>On Hand</th><th>Status</th><th>Actions</th></tr>' : '<tr><th>Warehouse Code</th><th>Warehouse Name</th><th>Branch</th><th>Type</th><th>Manager</th><th>Locations</th><th>Readiness</th><th>Status</th><th>Actions</th></tr>';
    var filtered = visibleRows();
    var totalPages = Math.max(1, Math.ceil(filtered.length / state.pageSize));
    state.currentPage = Math.min(state.currentPage,totalPages);
    var offset = (state.currentPage - 1) * state.pageSize;
    var rows = filtered.slice(offset,offset + state.pageSize);
    el('whm2Rows').innerHTML = rows.length ? rows.map(locationsMode ? locationRow : warehouseRow).join('') : '<tr><td colspan="9" class="whm2-empty">No ' + (locationsMode ? 'locations' : 'warehouses') + ' match your filters. ' + (canManage ? 'Use Add ' + (locationsMode ? 'Location' : 'Warehouse') + ' to create one.' : '') + '</td></tr>';
    el('whm2CountLabel').textContent = 'Showing ' + (rows.length ? offset + 1 : 0) + '–' + (offset + rows.length) + ' of ' + filtered.length + ' ' + (locationsMode ? 'locations' : 'warehouses');
    el('whm2PageLabel').textContent = state.currentPage + ' / ' + totalPages;
    el('whm2Prev').disabled = state.currentPage <= 1;
    el('whm2Next').disabled = state.currentPage >= totalPages;
    refreshIcons();
  }
  function switchTab(tab) {
    state.tab = tab === 'locations' ? 'locations' : 'warehouses';
    state.currentPage = 1;
    root.querySelectorAll('[data-tab]').forEach(function (button) {
      var active = button.getAttribute('data-tab') === state.tab;
      button.classList.toggle('active',active);
      button.setAttribute('aria-selected',active ? 'true' : 'false');
    });
    el('whm2Status').value = 'all';
    el('whm2Readiness').value = 'all';
    el('whm2Search').value = '';
    render();
  }
  function options(items, current, placeholder, valueKey, labelKey) {
    var html = '<option value="">' + esc(placeholder) + '</option>';
    items.forEach(function (item) { var value = txt(item[valueKey]); html += '<option value="' + esc(value) + '"' + (txt(current) === value ? ' selected' : '') + '>' + esc(item[labelKey]) + '</option>'; });
    return html;
  }
  function field(label, name, value, required, type, full, hint) {
    return '<label class="whm2-field' + (full ? ' full' : '') + '"><span>' + esc(label) + (required ? ' *' : '') + '</span>' +
      '<input name="' + esc(name) + '" type="' + esc(type || 'text') + '" value="' + esc(value) + '"' + (required ? ' required' : '') + ' maxlength="180">' + (hint ? '<small>' + esc(hint) + '</small>' : '') + '</label>';
  }
  function selectField(label, name, items, current, full, required) {
    return '<label class="whm2-field' + (full ? ' full' : '') + '"><span>' + esc(label) + (required ? ' *' : '') + '</span><select name="' + esc(name) + '"' + (required ? ' required' : '') + '>' +
      items.map(function (item) { return '<option value="' + esc(item[0]) + '"' + (txt(current) === txt(item[0]) ? ' selected' : '') + '>' + esc(item[1]) + '</option>'; }).join('') + '</select></label>';
  }
  function checkbox(label, name, checked) { return '<label class="whm2-checkbox"><input type="checkbox" name="' + esc(name) + '" value="1"' + (checked ? ' checked' : '') + '> ' + esc(label) + '</label>'; }
  function openDialog(title, subtitle, content, type, record) {
    state.dialog = type;
    state.modalItem = record || null;
    el('whm2DialogTitle').textContent = title;
    el('whm2DialogSubtitle').textContent = subtitle || '';
    el('whm2DialogContent').innerHTML = content;
    if (el('whm2Form')) {
      el('whm2Form').addEventListener('submit',function (event) { event.preventDefault(); if (type === 'warehouse' || type === 'location') { submit(event); } });
      el('whm2Form').addEventListener('keydown',function (event) { if (event.key === 'Enter' && event.target.tagName !== 'TEXTAREA') { event.preventDefault(); el('whm2Submit').click(); } });
    }
    el('whm2FormError').hidden = true;
    el('whm2Overlay').hidden = false;
    var submitButton = el('whm2Submit');
    submitButton.hidden = type === 'view';
    submitButton.disabled = false;
    submitButton.textContent = type === 'confirm' ? 'Confirm' : 'Save Changes';
    if (type === 'warehouse' && !record) { submitButton.textContent = 'Create Warehouse'; }
    if (type === 'location' && !record) { submitButton.textContent = 'Create Location'; }
    var focusable = el('whm2DialogContent').querySelector('input,select,button') || root.querySelector('[data-action="close"]');
    if (focusable) { focusable.focus(); }
    refreshIcons();
  }
  function closeDialog() { el('whm2Overlay').hidden = true; state.dialog = ''; state.modalItem = null; }
  function warehouseForm(row) {
    row = row || {};
    var managerOptions = state.managers.slice();
    if (intVal(row.manager_user_id) && !managerOptions.some(function (m) { return intVal(m.id) === intVal(row.manager_user_id); })) { managerOptions.unshift({id: intVal(row.manager_user_id), name: 'Existing manager #' + intVal(row.manager_user_id) + ' (legacy)'}); }
    var managerField = '<label class="whm2-field"><span>Warehouse Manager</span><select name="manager_user_id">' + options(managerOptions,row.manager_user_id || '','Select manager (optional)','id','name') + '</select><small>Active employees assigned to this branch only.</small></label>';
    var html = '<form id="whm2Form"><input type="hidden" name="id" value="' + esc(row.id || 0) + '"><div class="whm2-form-grid">' +
      '<div class="whm2-form-section">Warehouse Details</div>' +
      field('Warehouse Name','warehouse_name',row.warehouse_name || '',true,'text',false) +
      field('Warehouse Code','warehouse_code',row.warehouse_code || '',false,'text',false,'Leave blank to generate a code when creating.') +
      field('Branch','branch_display',state.branch.name || state.branch.id || '',false,'text',false,'Branch is controlled by your active Factor scope.') +
      selectField('Warehouse Type','warehouse_type',[
        ['main','Main'],['branch','Branch'],['production','Production'],['transit','Transit'],['returns','Returns'],['scrap','Scrap'],['third_party','Third Party']
      ],row.warehouse_type || 'main',false,true) +
      managerField +
      selectField('Status','status',[['active','Active'],['inactive','Inactive']],row.status || 'active') +
      checkbox('Set as the default warehouse for this branch','is_default',intVal(row.is_default) === 1) +
      '<div class="whm2-form-section">Address (Optional)</div>' +
      field('Address','address_line1',row.address_line1 || '',false,'text',true) +
      field('City','city',row.city || '',false) + field('State','state',row.state || '',false) +
      field('Country','country',row.country || 'India',false) + field('PIN / Postal Code','pincode',row.pincode || '',false) +
      '</div></form>';
    openDialog(row.id ? 'Edit Warehouse' : 'Add Warehouse', 'Warehouse details are scoped to your current branch.',html,'warehouse',row.id ? row : null);
    var branchField = root.querySelector('[name="branch_display"]');
    if (branchField) { branchField.readOnly = true; }
  }
  function locationForm(row) {
    row = row || {};
    var selectedWarehouse = intVal(row.warehouse_id || el('whm2WarehouseFilter').value || (state.warehouses[0] && state.warehouses[0].id));
    var warehouseOptions = state.warehouses.filter(function (w) { return w.status === 'active' || intVal(w.id) === selectedWarehouse; }).map(function (w) { return [w.id, w.warehouse_name + ' (' + w.warehouse_code + ')']; });
    if (!warehouseOptions.length) { setNotice('Create and activate a warehouse before adding locations.', true); return; }
    var parents = state.locations.filter(function (loc) { return intVal(loc.warehouse_id) === selectedWarehouse && intVal(loc.id) !== intVal(row.id) && loc.status === 'active'; }).map(function (loc) { return [loc.id, loc.location_name + ' (' + loc.location_code + ')']; });
    var html = '<form id="whm2Form"><input type="hidden" name="id" value="' + esc(row.id || 0) + '"><div class="whm2-form-grid">' +
      '<div class="whm2-form-section">Location Details</div>' +
      selectField('Warehouse','warehouse_id',warehouseOptions,selectedWarehouse,false,true) +
      selectField('Location Type','location_type',[
        ['zone','Zone'],['aisle','Aisle'],['rack','Rack'],['shelf','Shelf'],['bin','Bin'],['floor_position','Floor Position'],['bulk_zone','Bulk Zone'],['pallet_position','Pallet Position'],['yard_position','Yard Position'],['secure_cage','Secure Cage'],['cold_storage','Cold Storage'],['qc_hold','QC Hold'],['quarantine','Quarantine']
      ],row.location_type || 'bin',false,true) +
      field('Location Name','location_name',row.location_name || '',true) +
      field('Location Code','location_code',row.location_code || '',false,'text',false,'Leave blank to generate a code on creation.') +
      selectField('Parent Location','parent_id',[['','None (top-level)']].concat(parents),row.parent_id || '',false) +
      selectField('Status','status',[['active','Active'],['inactive','Inactive'],['blocked','Blocked']],row.status || 'active') +
      '<div class="whm2-form-section">Storage Settings</div>' +
      selectField('Capacity Unit','capacity_type',[['','Not specified'],['quantity','Quantity'],['weight','Weight'],['volume','Volume'],['area','Area'],['pallets','Pallets']],row.capacity_type || '') +
      field('Capacity (Quantity)','capacity_quantity',row.capacity_quantity || '',false,'number') +
      checkbox('Stock holding location','is_stock_holding',intVal(row.is_stock_holding) === 1 || (!row.id && ['bin','floor_position','shelf','bulk_zone'].indexOf(row.location_type || 'bin') !== -1)) +
      checkbox('Available for picking','is_pickable',intVal(row.is_pickable) === 1 || (!row.id && (row.location_type || 'bin') === 'bin')) +
      checkbox('Available for putaway','is_putaway_enabled',intVal(row.is_putaway_enabled) === 1 || (!row.id && (row.location_type || 'bin') === 'bin')) +
      '</div></form>';
    openDialog(row.id ? 'Edit Location' : 'Add Location','Choose a warehouse, location type and storage policy.',html,'location',row.id ? row : null);
    var warehouseSelect = root.querySelector('#whm2Form [name="warehouse_id"]');
    if (warehouseSelect) {
      warehouseSelect.addEventListener('change',function () {
        var id = intVal(this.value);
        var parent = root.querySelector('#whm2Form [name="parent_id"]');
        parent.innerHTML = '<option value="">None (top-level)</option>' + state.locations.filter(function (loc) { return intVal(loc.warehouse_id) === id && loc.status === 'active'; }).map(function (loc) { return '<option value="' + intVal(loc.id) + '">' + esc(loc.location_name) + '</option>'; }).join('');
      });
    }
    if (!row.id) {
      var typeSelect = root.querySelector('#whm2Form [name="location_type"]');
      typeSelect.addEventListener('change',function () {
        var stockable = ['bin','shelf','floor_position','pallet_position','bulk_zone','yard_position','secure_cage','cold_storage'].indexOf(this.value) !== -1;
        root.querySelector('#whm2Form [name="is_stock_holding"]').checked = stockable;
        root.querySelector('#whm2Form [name="is_pickable"]').checked = stockable && this.value !== 'yard_position';
        root.querySelector('#whm2Form [name="is_putaway_enabled"]').checked = stockable;
      });
    }
  }
  function viewRecord(record, kind) {
    var fields = kind === 'warehouse' ? [
      ['Code',record.warehouse_code],['Name',record.warehouse_name],['Branch',record.branch_name || state.branch.name],['Type',formatType(record.warehouse_type)],['Manager',record.manager_name || 'Not assigned'],['Status',formatType(record.status)],['Locations',record.location_count],['Operational Readiness',record.ready ? 'Ready' : 'Needs setup'],['Address',[record.address_line1,record.city,record.state,record.country].filter(Boolean).join(', ')]
    ] : [
      ['Code',record.location_code],['Name',record.location_name],['Warehouse',record.warehouse_name],['Type',formatType(record.location_type)],['Parent',record.parent_name || 'Root location'],['Stock Holding',intVal(record.is_stock_holding) ? 'Yes' : 'No'],['Pickable',intVal(record.is_pickable) ? 'Yes' : 'No'],['On Hand',record.on_hand_quantity],['Status',formatType(record.status)]
    ];
    var html = '<div>' + fields.map(function (pair) { return '<div class="whm2-readonly-row"><span>' + esc(pair[0]) + '</span><strong>' + esc(pair[1] || '—') + '</strong></div>'; }).join('') + '</div>';
    openDialog(kind === 'warehouse' ? 'Warehouse Details' : 'Location Details',record.warehouse_code || '',html,'view',record);
  }
  function formValues(form) {
    var data = {};
    new FormData(form).forEach(function (value,key) { data[key] = value; });
    ['id','warehouse_id','parent_id','manager_user_id'].forEach(function (key) { if (key in data) { data[key] = intVal(data[key]); } });
    ['is_default','is_stock_holding','is_pickable','is_putaway_enabled'].forEach(function (key) { data[key] = form.elements[key] && form.elements[key].checked ? 1 : 0; });
    delete data.branch_display;
    if (data.capacity_quantity === '') { delete data.capacity_quantity; }
    return data;
  }
  function submit(event) {
    if (!event.target || event.target.getAttribute('id') !== 'whm2Form') { return; }
    event.preventDefault();
    if (state.busy) { return; }
    var data = formValues(event.target);
    var path = state.dialog === 'warehouse' ? 'warehouse/save' : 'location/save';
    state.busy = true;
    var button = el('whm2Submit'); button.disabled = true; button.textContent = 'Saving…';
    el('whm2FormError').hidden = true;
    var savedKind = state.dialog;
    request(path,data).then(function () {
      closeDialog();
      load(function () { setNotice(savedKind === 'warehouse' ? 'Warehouse saved successfully.' : 'Location saved successfully.',false); });
    }).catch(function (error) {
      el('whm2FormError').textContent = error.message;
      el('whm2FormError').hidden = false;
    }).finally(function () { state.busy = false; button.disabled = false; button.textContent = 'Save Changes'; });
  }
  function confirmAction(action,id,kind) {
    var record = kind === 'warehouse' ? state.warehouses.find(function (r) { return intVal(r.id) === id; }) : state.locations.find(function (r) { return intVal(r.id) === id; });
    if (!record) { return; }
    var isStaging = action === 'staging';
    var label = isStaging ? 'Configure system staging' : ((record.status === 'active' ? 'Deactivate ' : 'Activate ') + kind);
    var info = isStaging ? 'Create missing receiving and dispatch staging areas. Existing active system locations are preserved.' : 'Changes to active stock locations may be blocked when stock or pending operations exist.';
    var html = '<form id="whm2Form"><div style="padding:8px 0;font-size:13px">' + esc(info) + '</div></form>';
    openDialog(label,esc(record.warehouse_name || record.location_name || ''),html,'confirm',record);
    el('whm2Submit').textContent = 'Confirm';
    el('whm2Form').addEventListener('submit',function (event) {
      event.preventDefault();
      if (state.busy) { return; }
      state.busy = true;
      var submitButton = el('whm2Submit'); submitButton.disabled = true; submitButton.textContent = 'Working…';
      request(isStaging ? 'warehouse/initialize-staging' : (kind + '/toggle'),{id:id}).then(function () {
        closeDialog();
        load(function () { setNotice('Warehouse configuration updated successfully.',false); });
      }).catch(function (error) { el('whm2FormError').textContent = error.message; el('whm2FormError').hidden = false; })
        .finally(function () { state.busy = false; submitButton.disabled = false; submitButton.textContent = 'Confirm'; });
    });
  }
  function exportCsv() {
    var rows = visibleRows();
    var keys = state.tab === 'warehouses' ? ['warehouse_code','warehouse_name','branch_name','warehouse_type','manager_name','location_count','status'] : ['location_code','location_name','warehouse_name','location_type','is_stock_holding','is_pickable','status'];
    var csv = [keys.join(',')].concat(rows.map(function (r) { return keys.map(function (key) { var cell = txt(r[key]); if (/^[\s]*[=+\-@]/.test(cell)) { cell = '\'' + cell; } return '"' + cell.replace(/"/g,'""') + '"'; }).join(','); })).join('\r\n');
    var url = URL.createObjectURL(new Blob(['\ufeff',csv],{type:'text/csv;charset=utf-8'}));
    var link = document.createElement('a'); link.href = url; link.download = 'inventory-' + state.tab + '.csv'; document.body.appendChild(link); link.click(); link.remove(); URL.revokeObjectURL(url);
  }
  root.addEventListener('click',function (event) {
    var tabButton = event.target.closest('[data-tab]');
    if (tabButton && root.contains(tabButton)) { switchTab(tabButton.getAttribute('data-tab')); return; }
    var button = event.target.closest('[data-action]');
    if (!button || !root.contains(button)) { return; }
    var action = button.getAttribute('data-action');
    var id = intVal(button.getAttribute('data-id'));
    var warehouse = state.warehouses.find(function (r) { return intVal(r.id) === id; });
    var location = state.locations.find(function (r) { return intVal(r.id) === id; });
    if (action === 'close') { closeDialog(); }
    else if (action === 'submit-dialog') {
      var form = el('whm2Form');
      if (!form || state.busy || (form.reportValidity && !form.reportValidity())) { return; }
      form.dispatchEvent(new Event('submit',{bubbles:true,cancelable:true}));
    }
    else if (action === 'new-warehouse' && canManage) { warehouseForm(); }
    else if (action === 'new-location' && canManage) { locationForm(); }
    else if (action === 'view-warehouse' && warehouse) { viewRecord(warehouse,'warehouse'); }
    else if (action === 'view-location' && location) { viewRecord(location,'location'); }
    else if (action === 'edit-warehouse' && warehouse && canManage) { warehouseForm(warehouse); }
    else if (action === 'edit-location' && location && canManage) { locationForm(location); }
    else if (action === 'toggle-warehouse' && canManage) { confirmAction(action,id,'warehouse'); }
    else if (action === 'toggle-location' && canManage) { confirmAction(action,id,'location'); }
    else if (action === 'staging' && canManage) { confirmAction(action,id,'warehouse'); }
    else if (action === 'refresh') { el('whm2More').hidden = true; load(function () { setNotice('Warehouse records refreshed.',false); }); }
    else if (action === 'export') { el('whm2More').hidden = true; exportCsv(); }
    else if (action === 'more') { var menu = el('whm2More'); menu.hidden = !menu.hidden; button.setAttribute('aria-expanded',menu.hidden ? 'false' : 'true'); }
  });
  root.addEventListener('keydown',function (event) { if (event.key === 'Escape' && !el('whm2Overlay').hidden) { closeDialog(); } });
  el('whm2Overlay').addEventListener('click',function (event) { if (event.target === el('whm2Overlay')) { closeDialog(); } });
  ['whm2Search','whm2Status','whm2Readiness','whm2WarehouseFilter'].forEach(function (name) {
    el(name).addEventListener(name === 'whm2Search' ? 'input' : 'change',function () { state.currentPage = 1; render(); });
  });
  el('whm2PageSize').addEventListener('change',function () { state.pageSize = intVal(this.value) || 10; state.currentPage = 1; render(); });
  el('whm2Prev').addEventListener('click',function () { state.currentPage -= 1; render(); });
  el('whm2Next').addEventListener('click',function () { state.currentPage += 1; render(); });
  if (!canManage) {
    root.querySelectorAll('[data-action="new-warehouse"],[data-action="new-location"]').forEach(function (button) { button.hidden = true; });
  }
  load();
}());
