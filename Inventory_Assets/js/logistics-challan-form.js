(function () {
  'use strict';
  var page = document.getElementById('inventoryLogisticsPage');
  var layer = page ? page.querySelector('[data-challan-layer]') : null;
  var root = layer ? layer.querySelector('[data-challan-drawer]') : null;
  if (!page || !layer || !root || layer.getAttribute('data-bound') === '1') return;
  layer.setAttribute('data-bound', '1');
  if (!root.querySelector('[data-form]')) return;
  var api = page.getAttribute('data-api') || '';
  var key = 'challan-' + Date.now() + '-' + Math.random().toString(16).slice(2);
  var timer = null;
  var loadingLines = false;
  var lineRequest = 0;
  var readyLoaded = false;
  var applyPrefill = page.getAttribute('data-drawer-route') === '1';
  var canApprove = page.getAttribute('data-can-approve') === '1';
  var selectedName = '';
  var rules = {
    customer_delivery: { employee: false, party: 'Customer name', returnable: false, destination: true },
    employee_collection: { employee: true, party: '', returnable: true, destination: false },
    field_sales: { employee: true, party: '', returnable: true, destination: false },
    demonstration: { employee: true, party: '', returnable: true, destination: false },
    sales_sample: { employee: true, party: '', returnable: true, destination: false },
    repair_service: { employee: false, party: 'Service provider or repair company', returnable: true, destination: true },
    job_work: { employee: false, party: 'Job worker or company', returnable: true, destination: true },
    supplier_return: { employee: false, party: 'Supplier name', returnable: false, destination: true },
    department_issue: { employee: false, party: 'Department', returnable: false, destination: true }
  };
  function esc(value) { return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]; }); }
  function q(name) { return root.querySelector(name); }
  function fail(error) { var node = q('[data-error]'); if (!node) return; node.hidden = false; node.textContent = error && error.message ? error.message : 'The challan could not be saved.'; }
  function clearError() { var node = q('[data-error]'); if (!node) return; node.hidden = true; node.textContent = ''; }
  function request(path, options) {
    options = options || {};
    return fetch(api + path, options).then(function (response) { return response.json().then(function (body) { if (!response.ok || !body.success) throw new Error((body && body.message) || 'Request failed.'); return body.data || {}; }); });
  }
  function purpose() { return q('[data-purpose]').value; }
  function rule() { return rules[purpose()] || rules.customer_delivery; }
  function transport() { return q('[data-transport]').value; }
  function receiverLabel() {
    if (rule().employee) return selectedName;
    return (q('[data-receiver-name]').value || '').trim();
  }
  function show(node, visible) { if (node) node.hidden = !visible; }
  function today() { var d = new Date(); return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); }
  function unlock() { document.body.style.overflow = ''; }
  function icons() { if (window.lucide) window.lucide.createIcons(); }
  function busy() { return Array.prototype.some.call(root.querySelectorAll('[data-action]'), function (button) { return button.disabled; }); }
  function showDrawer() { layer.hidden = false; document.body.style.overflow = 'hidden'; icons(); }
  function hideDrawer() { layer.hidden = true; unlock(); }
  function clearEmployee() {
    selectedName = '';
    q('[data-receiver-id]').value = '';
    q('[data-receiver-search]').value = '';
    q('[data-picked-name]').textContent = '';
    q('[data-picked-meta]').textContent = '';
    q('[data-receiver-picked]').hidden = true;
    q('[data-receiver-search]').hidden = false;
    q('[data-receiver-results]').hidden = true;
    q('[data-receiver-results]').innerHTML = '';
  }
  function sync() {
    var current = rule();
    var mode = transport();
    var vehicle = mode === 'company_vehicle' || mode === 'private_vehicle';
    var courier = mode === 'courier';
    var same = q('[data-same-carrier]').checked;
    var externalDestination = current.destination || vehicle || courier;
    show(q('[data-employee]'), current.employee);
    show(q('[data-party]'), !current.employee);
    show(q('[data-return-date]'), current.returnable);
    show(q('[data-carrier-field]'), !same);
    show(q('[data-phone-field]'), !same);
    show(q('[data-vehicle]'), vehicle);
    show(q('[data-courier-name]'), courier);
    show(q('[data-courier-ref]'), courier);
    show(q('[data-destination-field]'), externalDestination);
    q('[data-party-label]').textContent = current.party || 'Receiving party';
    q('[data-return-label]').textContent = current.returnable ? 'Returnable' : 'Non-returnable';
    q('[data-return-state]').className = 'ilg-return' + (current.returnable ? ' is-returnable' : '');
    if (!current.employee) clearEmployee();
    if (current.employee) q('[data-receiver-name]').value = '';
    if (!current.returnable) q('[data-expected]').value = '';
    if (!vehicle) q('[data-vehicle-no]').value = '';
    if (!courier) { q('[data-transporter]').value = ''; q('[data-courier]').value = ''; }
    if (mode === 'hand_carried') { q('[data-vehicle-no]').value = ''; q('[data-transporter]').value = ''; q('[data-courier]').value = ''; }
    if (!externalDestination) q('[data-destination]').value = '';
    if (same) { q('[data-carrier]').value = ''; q('[data-phone]').value = ''; }
  }
  function lines(id) {
    var seq = ++lineRequest;
    loadingLines = true;
    q('[data-lines]').innerHTML = '<tr><td colspan="6">Loading items…</td></tr>';
    if (!id) {
      loadingLines = false;
      q('[data-fact-no]').textContent = '—';
      q('[data-fact-warehouse]').textContent = '—';
      q('[data-fact-branch]').textContent = '—';
      q('[data-lines]').innerHTML = '<tr><td colspan="6" class="ilg-empty">Select an outward.</td></tr>';
      return;
    }
    request('/outward/' + id).then(function (data) {
      if (seq !== lineRequest) return;
      loadingLines = false;
      var outward = data.outward || {};
      q('[data-fact-no]').textContent = outward.outward_no || '—';
      q('[data-fact-warehouse]').textContent = outward.warehouse_name || '—';
      q('[data-fact-branch]').textContent = outward.branch_id || '—';
      var rows = data.lines || [];
      var scan = rows.some(function (line) { return line.scan_mode && line.scan_mode !== 'none'; });
      q('[data-scan-head]').hidden = !scan;
      q('[data-lines]').innerHTML = rows.length ? rows.map(function (line) {
        var extra = '';
        if (Number(line.serial_id) > 0) extra += '<span class="ilg-sub">Serial tracked</span>';
        if (Number(line.batch_id) > 0) extra += '<span class="ilg-sub">Batch tracked</span>';
        var cell = '';
        if (scan) {
          cell = line.scan_mode && line.scan_mode !== 'none'
            ? '<td><input data-scan="' + esc(line.allocation_key) + '" data-scan-mode="' + esc(line.scan_mode) + '" placeholder="' + (line.scan_mode === 'required' ? 'Required' : 'Optional') + '"></td>'
            : '<td></td>';
        }
        return '<tr><td>' + esc(line.item_name) + '<span class="ilg-sub">' + esc(line.item_code) + '</span>' + extra + '</td><td>' + esc(line.unit || '—') + '</td><td>' + esc(line.approved_qty) + '</td><td>' + esc(line.available_qty) + '</td><td><input data-qty="' + esc(line.allocation_key) + '" data-max="' + esc(line.available_qty) + '" type="number" min="0" max="' + esc(line.available_qty) + '" step="0.0001" value="' + esc(line.available_qty) + '"></td>' + cell + '</tr>';
      }).join('') : '<tr><td colspan="6" class="ilg-empty">Nothing remains on this outward.</td></tr>';
    }).catch(function (error) { if (seq === lineRequest) { loadingLines = false; fail(error); } });
  }
  function ensureReady() {
    if (readyLoaded) return;
    readyLoaded = true;
    request('/ready').then(function (data) {
      var prefill = page.getAttribute('data-prefill-outward') || '';
      q('[data-outward]').innerHTML = '<option value="">Select an outward</option>' + (data.rows || []).map(function (row) {
        return '<option value="' + esc(row.id) + '">' + esc(row.outward_no) + '</option>';
      }).join('');
      if (!applyPrefill) return;
      if (prefill && prefill !== '0' && q('[data-outward]').querySelector('option[value="' + prefill + '"]')) {
        q('[data-outward]').value = prefill;
        q('[data-outward-field]').hidden = true;
        lines(prefill);
      } else if (prefill && prefill !== '0') {
        fail(new Error('This outward is no longer eligible for a new challan. Check that it is an approved external outward with quantity remaining.'));
      }
    }).catch(fail);
  }
  function validate() {
    var current = rule();
    if (!q('[data-outward]').value) return 'Select an approved external outward.';
    if (!q('[data-date]').value) return 'Enter the challan date.';
    if (current.employee && !q('[data-receiver-id]').value) return 'Select the employee who is receiving the goods.';
    if (!current.employee && !(q('[data-receiver-name]').value || '').trim()) return 'Enter the ' + (current.party || 'receiving party').toLowerCase() + '.';
    if (current.returnable && !q('[data-expected]').value) return 'Enter the expected return date.';
    var carrier = q('[data-same-carrier]').checked ? receiverLabel() : (q('[data-carrier]').value || '').trim();
    if (!carrier) return 'Enter the person carrying the goods, or mark that the receiver is carrying them.';
    var mode = transport();
    if ((mode === 'company_vehicle' || mode === 'private_vehicle') && !(q('[data-vehicle-no]').value || '').trim()) return 'Enter the vehicle number.';
    if (mode === 'courier' && !(q('[data-transporter]').value || '').trim()) return 'Enter the transporter or courier name.';
    var qtyInputs = root.querySelectorAll('[data-qty]');
    if (!qtyInputs.length) return 'This outward has no quantity left for a challan.';
    var any = false;
    for (var i = 0; i < qtyInputs.length; i++) {
      var qty = Number(qtyInputs[i].value);
      var max = Number(qtyInputs[i].getAttribute('data-max') || 0);
      if (qtyInputs[i].value !== '' && (isNaN(qty) || qty < 0)) return 'Enter a valid challan quantity.';
      if (qty > max + 0.00001) return 'Challan quantity cannot exceed the remaining approved quantity.';
      if (qty > 0) any = true;
      var scan = q('[data-scan="' + qtyInputs[i].getAttribute('data-qty') + '"]');
      if (qty > 0 && scan && scan.getAttribute('data-scan-mode') === 'required' && !(scan.value || '').trim()) return 'Scan the required item code before saving.';
    }
    if (!any) return 'Enter a challan quantity greater than zero.';
    return '';
  }
  function payload(action) {
    var current = rule();
    var mode = transport();
    var same = q('[data-same-carrier]').checked;
    var linesOut = [];
    Array.prototype.forEach.call(root.querySelectorAll('[data-qty]'), function (input) {
      var allocation = input.getAttribute('data-qty');
      var scan = q('[data-scan="' + allocation + '"]');
      linesOut.push({ allocation_key: allocation, handed_qty: input.value, scanned_code: scan ? scan.value : '' });
    });
    return {
      idempotency_key: key,
      action: action,
      outward_id: Number(q('[data-outward]').value || 0),
      challan_date: q('[data-date]').value,
      business_purpose: purpose(),
      returnable: current.returnable ? 1 : 0,
      expected_return_on: current.returnable ? q('[data-expected]').value : '',
      receiver_factor_user_id: current.employee ? Number(q('[data-receiver-id]').value || 0) : 0,
      receiver_name: current.employee ? '' : (q('[data-receiver-name]').value || '').trim(),
      destination: (q('[data-destination-field]').hidden ? '' : q('[data-destination]').value),
      transport_mode: mode,
      carrier_name: same ? receiverLabel() : (q('[data-carrier]').value || '').trim(),
      carrier_phone: same || q('[data-phone-field]').hidden ? '' : q('[data-phone]').value,
      vehicle_no: q('[data-vehicle]').hidden ? '' : q('[data-vehicle-no]').value,
      transporter_name: q('[data-courier-name]').hidden ? '' : q('[data-transporter]').value,
      courier_ref: q('[data-courier-ref]').hidden ? '' : q('[data-courier]').value,
      remarks: q('[data-remarks]').value,
      invoice_ref: q('[data-invoice]').value,
      statutory_challan_ref: q('[data-statutory]').value,
      eway_bill_ref: q('[data-eway]').value,
      lines: linesOut
    };
  }
  function save(action) {
    clearError();
    if (loadingLines) { fail(new Error('Wait for the outward items to finish loading.')); return; }
    var message = validate();
    if (message) { fail(new Error(message)); return; }
    var buttons = root.querySelectorAll('[data-action]');
    if (Array.prototype.some.call(buttons, function (button) { return button.disabled; })) return;
    Array.prototype.forEach.call(buttons, function (button) { button.disabled = true; });
    var path = action === 'draft' ? '/challans' : '/challans/generate';
    request(path, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload(action)) }).then(function (data) {
      var id = data.challan && data.challan.id;
      unlock();
      if (window.InventoryNavigate && id) window.InventoryNavigate('logistics-challan', 'Challan Details', 'Inventory & Warehouse • Logistics', { challan_id: id });
      else Array.prototype.forEach.call(buttons, function (button) { button.disabled = false; });
    }).catch(function (error) { fail(error); Array.prototype.forEach.call(buttons, function (button) { button.disabled = false; }); });
  }
  function leave() {
    if (busy()) return;
    unlock();
    if (page.getAttribute('data-drawer-route') === '1' && window.InventoryNavigate) {
      window.InventoryNavigate('logistics-challans', 'Challans', 'Inventory & Warehouse • Logistics', {});
      return;
    }
    hideDrawer();
  }
  function openFresh() {
    applyPrefill = false;
    key = 'challan-' + Date.now() + '-' + Math.random().toString(16).slice(2);
    var form = q('[data-form]');
    if (form) form.reset();
    clearError();
    clearEmployee();
    q('[data-date]').value = today();
    q('[data-outward-field]').hidden = false;
    q('[data-action="submit"]').textContent = canApprove ? 'Generate Challan & Gate Pass' : 'Submit for approval';
    Array.prototype.forEach.call(root.querySelectorAll('[data-action]'), function (button) { button.disabled = false; });
    sync();
    lines('');
    showDrawer();
    ensureReady();
  }
  q('[data-action="submit"]').textContent = canApprove ? 'Generate Challan & Gate Pass' : 'Submit for approval';
  q('[data-date]').value = today();
  q('[data-purpose]').addEventListener('change', function () { clearEmployee(); q('[data-receiver-name]').value = ''; q('[data-expected]').value = ''; sync(); });
  q('[data-transport]').addEventListener('change', sync);
  q('[data-same-carrier]').addEventListener('change', sync);
  q('[data-outward]').addEventListener('change', function () { clearError(); lines(this.value); });
  q('[data-receiver-search]').addEventListener('input', function () {
    var value = this.value || '';
    q('[data-receiver-id]').value = '';
    selectedName = '';
    q('[data-receiver-results]').hidden = true;
    clearTimeout(timer);
    if (value.trim().length < 2) { q('[data-receiver-results]').innerHTML = ''; return; }
    timer = setTimeout(function () {
      request('/receivers?q=' + encodeURIComponent(value.trim())).then(function (data) {
        if (q('[data-receiver-search]').value !== value) return;
        var box = q('[data-receiver-results]');
        var rows = data.results || [];
        box.hidden = false;
        box.innerHTML = rows.length ? rows.map(function (row) {
          var meta = [row.email, row.job_title, row.branch_name].filter(function (part) { return part; }).join(' · ');
          return '<button type="button" data-pick="' + esc(row.factor_user_id) + '" data-name="' + esc(row.name) + '" data-meta="' + esc(meta) + '">' + esc(row.name) + '<span>' + esc(meta) + '</span></button>';
        }).join('') : '<div class="ilg-empty">No employee matches.</div>';
      }).catch(fail);
    }, 250);
  });
  page.addEventListener('click', function (event) {
    if (event.target.closest('[data-open-challan]')) { openFresh(); }
  });
  root.addEventListener('click', function (event) {
    if (event.target.closest('[data-action="cancel"]') || event.target.closest('[data-close-drawer]')) { leave(); return; }
    if (event.target.closest('[data-clear-employee]')) { clearEmployee(); q('[data-receiver-search]').focus(); return; }
    var pick = event.target.closest('[data-pick]');
    if (!pick) return;
    selectedName = pick.getAttribute('data-name') || '';
    q('[data-receiver-id]').value = pick.getAttribute('data-pick');
    q('[data-picked-name]').textContent = selectedName;
    q('[data-picked-meta]').textContent = pick.getAttribute('data-meta') || '';
    q('[data-receiver-picked]').hidden = false;
    q('[data-receiver-search]').hidden = true;
    q('[data-receiver-search]').value = '';
    q('[data-receiver-results]').hidden = true;
    q('[data-receiver-results]').innerHTML = '';
  });
  var back = page.querySelector('[data-back-challans]');
  if (back) back.addEventListener('click', leave);
  q('[data-form]').addEventListener('submit', function (event) { event.preventDefault(); save('submit'); });
  q('[data-action="draft"]').addEventListener('click', function () { save('draft'); });
  q('[data-action="submit"]').addEventListener('click', function () { save('submit'); });
  document.addEventListener('click', function (event) {
    if (!document.body.contains(root)) return;
    var box = q('[data-employee]');
    if (box && !box.contains(event.target)) q('[data-receiver-results]').hidden = true;
  });
  document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape' || !document.body.contains(layer) || layer.hidden) return;
    leave();
  });
  document.addEventListener('click', function (event) {
    if (!document.body.contains(layer) || layer.hidden) return;
    if (event.target.closest('.inv-nav-link, .inv-nav-sublink')) unlock();
  }, true);
  sync();
  if (!layer.hidden) { document.body.style.overflow = 'hidden'; ensureReady(); }
})();
