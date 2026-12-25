(function () {
  'use strict';
  var root = document.getElementById('inventoryLogisticsPage');
  if (!root || root.getAttribute('data-page') !== 'pass-detail' || root.getAttribute('data-ready') === '1') return;
  root.setAttribute('data-ready', '1');
  var api = root.getAttribute('data-api') || '';
  var id = root.getAttribute('data-pass-id') || '';
  function esc(value) { return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]; }); }
  function fail(error) { var node = root.querySelector('[data-error]'); node.hidden = false; node.textContent = error.message || 'The gate pass could not be loaded.'; }
  function post(path, body) {
    return fetch(api + path, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body || {}) }).then(function (response) {
      return response.json().then(function (payload) { if (!response.ok || !payload.success) throw new Error((payload && payload.message) || 'Request failed.'); return payload.data || {}; });
    });
  }
  function draw(data) {
    var pass = data.pass || {};
    var challan = data.challan || {};
    var movement = data.movement || {};
    var gateOnly = Number(data.gate_only) === 1;
    var expiry = pass.valid_until ? new Date(String(pass.valid_until).replace(' ', 'T')).getTime() : 0;
    var verify = pass.status === 'approved' && Number(data.can_exit) === 1 && (!expiry || expiry >= Date.now());
    var lines = (data.lines || []).map(function (line) { return '<tr><td>' + esc(line.item_name) + (line.serial_id ? '<span class="ilg-sub">Serial: ' + esc(line.serial_no || 'Unavailable') + '</span>' : '') + (line.batch_id ? '<span class="ilg-sub">Batch: ' + esc(line.batch_no || 'Unavailable') + '</span>' : '') + (line.scanned_code ? '<span class="ilg-sub">Verified item code: ' + esc(line.scanned_code) + '</span>' : '') + '</td><td>' + esc(line.handed_qty) + ' ' + esc(line.unit_short_name || '') + '</td>' + (verify ? '<td><input type="number" step="0.0001" min="0" data-actual="' + esc(line.id) + '" value="' + esc(line.handed_qty) + '" placeholder="Must match authorized quantity"></td>' : '') + '</tr>'; }).join('');
    var actions = (pass.status === 'released' || (pass.status === 'approved' && (!expiry || expiry >= Date.now()))) ? '<a class="ilg-btn" href="' + api + '/passes/' + encodeURIComponent(id) + '/print" target="_blank" rel="noopener">Print</a><a class="ilg-btn" href="' + api + '/passes/' + encodeURIComponent(id) + '/pdf">PDF</a>' : '';
    if (pass.status === 'awaiting_approval' && Number(data.can_approve) === 1) actions += '<button type="button" class="ilg-btn primary" data-approve>Approve</button>';
    if (verify) actions += '<button type="button" class="ilg-btn primary" data-exit>Confirm gate exit</button>';
    var statusKey = String(pass.status || '');
    var tone = ['approved', 'released'].indexOf(statusKey) !== -1 ? 'good' : (statusKey === 'awaiting_approval' ? 'wait' : (['cancelled', 'expired'].indexOf(statusKey) !== -1 ? 'bad' : 'info'));
    root.querySelector('[data-body]').innerHTML = '<div class="ilg-panel-head"><div><h2>' + esc(pass.pass_no) + '</h2><p>' + esc(pass.pass_type) + ' · Challan ' + esc(challan.challan_no || '') + '</p></div><div class="ilg-actions"><span class="ilg-chip ' + tone + '">' + esc(statusKey.replace(/_/g, ' ')) + '</span>' + actions + '</div></div>'
      + '<div class="ilg-facts"><div class="ilg-fact"><span>Carrier</span><strong>' + esc(pass.carrier_name || '—') + '</strong></div><div class="ilg-fact"><span>Vehicle</span><strong>' + esc(pass.vehicle_no || 'Not required') + '</strong></div><div class="ilg-fact"><span>Exit</span><strong>' + esc(pass.exited_at || 'Not released') + '</strong></div><div class="ilg-fact"><span>Receiver</span><strong>' + esc(movement.receiver_name || '—') + '</strong></div><div class="ilg-fact"><span>Purpose</span><strong>' + esc(String(challan.business_purpose || '').replace(/_/g, ' ')) + '</strong></div><div class="ilg-fact"><span>Destination</span><strong>' + esc(movement.destination || '—') + '</strong></div><div class="ilg-fact"><span>Valid until</span><strong>' + esc(pass.valid_until || 'No expiry specified') + '</strong></div>' + (gateOnly ? '' : '<div class="ilg-fact"><span>Voucher</span><strong>' + esc(pass.stock_voucher_id || 'Not posted') + '</strong></div>') + '</div>'
      + (verify ? '<div class="ilg-form"><label><span>Exit remarks</span><input data-note maxlength="1000"></label><label><input type="checkbox" data-carrier-verified> Carrier identity verified</label><label><input type="checkbox" data-identifiers-verified> All goods and applicable item identifiers verified</label></div><p class="ilg-note">Enter actual counts. Only full authorized release is supported; split the challan before exit if quantities differ.</p>' : '')
      + '<div class="ilg-table-wrap"><table><thead><tr><th>Item</th><th>Authorized qty</th>' + (verify ? '<th>Actual counted qty</th>' : '') + '</tr></thead><tbody>' + lines + '</tbody></table></div>';
  }
  function load() {
    fetch(api + '/passes/' + encodeURIComponent(id)).then(function (response) { return response.json().then(function (body) { if (!response.ok || !body.success) throw new Error((body && body.message) || 'Gate pass not found.'); return body.data; }); }).then(draw).catch(fail);
  }
  root.addEventListener('click', function (event) {
    if (event.target.closest('[data-go-page]') && window.InventoryNavigate) window.InventoryNavigate('logistics-passes', 'Gate Passes', 'Inventory & Warehouse • Logistics', {});
    var button = event.target.closest('[data-approve], [data-exit]');
    if (!button) return;
    button.disabled = true;
    var path = button.hasAttribute('data-approve') ? '/passes/approve' : '/passes/exit';
    var note = root.querySelector('[data-note]');
    var verification = {};
    if (button.hasAttribute('data-exit')) {
      var counted = Array.prototype.slice.call(root.querySelectorAll('[data-actual]'));
      if (!counted.length || counted.some(function (input) { return input.value === '' || !input.checkValidity(); }) || !root.querySelector('[data-carrier-verified]').checked || !root.querySelector('[data-identifiers-verified]').checked) { fail(new Error('Count all goods and confirm both checks before release.')); button.disabled = false; return; }
      verification = { carrier_verified: true, identifiers_verified: true, lines: counted.map(function (input) { return { id: Number(input.getAttribute('data-actual')), quantity: input.value }; }) };
    }
    post(path, { id: Number(id), note: note ? note.value : '', verification: verification }).then(draw).catch(function (error) { fail(error); button.disabled = false; });
  });
  if (id && id !== '0') load();
})();
