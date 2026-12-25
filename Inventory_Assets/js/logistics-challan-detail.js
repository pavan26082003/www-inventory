(function () {
  'use strict';
  var root = document.getElementById('inventoryLogisticsPage');
  if (!root || root.getAttribute('data-page') !== 'challan-detail' || root.getAttribute('data-ready') === '1') return;
  root.setAttribute('data-ready', '1');
  var api = root.getAttribute('data-api') || '';
  var id = root.getAttribute('data-challan-id') || '';
  var passKey = 'pass-' + id + '-' + Date.now() + '-' + Math.random().toString(16).slice(2);
  function esc(value) { return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]; }); }
  function fail(error) { var node = root.querySelector('[data-error]'); node.hidden = false; node.textContent = error.message || 'The challan could not be loaded.'; }
  function request(path, body) {
    return fetch(api + path, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body || {}) }).then(function (response) {
      return response.json().then(function (payload) { if (!response.ok || !payload.success) throw new Error((payload && payload.message) || 'Request failed.'); return payload.data || {}; });
    });
  }
  function draw(data) {
    var challan = data.challan || {};
    var movement = data.movement || {};
    var openPass = (data.passes || []).filter(function (pass) { return pass.status !== 'cancelled' && pass.status !== 'expired'; })[0] || null;
    var actions = '';
    if ((challan.status === 'draft' || challan.status === 'awaiting_approval') && Number(data.can_approve) === 1) actions += '<button type="button" class="ilg-btn primary" data-approve>Approve</button>';
    if (['draft','awaiting_approval','approved'].indexOf(challan.status) !== -1 && Number(data.can_cancel) === 1) actions += '<button type="button" class="ilg-btn" data-cancel>Cancel</button>';
    if (challan.status === 'approved' && Number(data.can_manage) === 1 && !openPass) actions += '<button type="button" class="ilg-btn primary" data-pass>Generate gate pass</button>';
    if (['approved','released','awaiting_return','completed'].indexOf(challan.status) !== -1) {
    actions += '<a class="ilg-btn" href="' + api + '/challans/' + encodeURIComponent(id) + '/print" target="_blank" rel="noopener">Print challan</a>';
    actions += '<a class="ilg-btn" href="' + api + '/challans/' + encodeURIComponent(id) + '/pdf">Challan PDF</a>';
    }
    if (openPass) {
      actions += '<button type="button" class="ilg-btn" data-open-pass="' + esc(openPass.id) + '">View gate pass</button>';
      if (['approved','released'].indexOf(openPass.status) !== -1) {
      actions += '<a class="ilg-btn" href="' + api + '/passes/' + encodeURIComponent(openPass.id) + '/print" target="_blank" rel="noopener">Print gate pass</a>';
      actions += '<a class="ilg-btn" href="' + api + '/passes/' + encodeURIComponent(openPass.id) + '/pdf">Gate pass PDF</a>';
      }
      if (openPass.status === 'approved' && Number(data.can_exit) === 1) actions += '<button type="button" class="ilg-btn primary" data-open-pass="' + esc(openPass.id) + '">Open gate exit</button>';
    }
    var lines = (data.lines || []).map(function (line) { return '<tr><td>' + esc(line.item_name) + '</td><td>' + esc(line.handed_qty) + '</td><td>' + esc(line.allocation_key || '') + '</td></tr>'; }).join('');
    var statusKey = String(challan.status || '');
    var tone = ['approved', 'released', 'completed'].indexOf(statusKey) !== -1 ? 'good' : (['draft', 'awaiting_approval', 'awaiting_return'].indexOf(statusKey) !== -1 ? 'wait' : (statusKey === 'cancelled' ? 'bad' : 'info'));
    root.querySelector('[data-body]').innerHTML = '<div class="ilg-panel-head"><div><h2>' + esc(challan.challan_no) + '</h2><p>' + esc(movement.receiver_name || '') + '</p></div><div class="ilg-actions"><span class="ilg-chip ' + tone + '">' + esc(statusKey.replace(/_/g, ' ')) + '</span>' + actions + '</div></div>'
      + '<div class="ilg-facts"><div class="ilg-fact"><span>Outward</span><strong>' + esc(movement.outward_no || '—') + '</strong></div><div class="ilg-fact"><span>Purpose</span><strong>' + esc(String(challan.business_purpose || '').replace(/_/g, ' ')) + '</strong></div><div class="ilg-fact"><span>Return</span><strong>' + ((String(challan.returnable) === '1') ? 'Returnable ' + esc(challan.expected_return_on || '') : 'Non-returnable') + '</strong></div><div class="ilg-fact"><span>Transport</span><strong>' + esc(challan.transport_mode || '') + ' ' + esc(challan.vehicle_no || '') + '</strong></div><div class="ilg-fact"><span>Stock voucher</span><strong>' + esc(movement.stock_voucher_id || 'Not posted') + '</strong></div></div>'
      + '<div class="ilg-table-wrap"><table><thead><tr><th>Item</th><th>Quantity</th><th>Allocation</th></tr></thead><tbody>' + (lines || '<tr><td colspan="3" class="ilg-empty">No lines.</td></tr>') + '</tbody></table></div>'
      + '<p class="ilg-note">' + (challan.status === 'awaiting_approval' ? 'Waiting for a manager to approve this challan. The gate pass is not created until then. ' : (!openPass && challan.status === 'approved' ? 'This challan has no gate pass yet. Generating one does not create another challan. ' : '')) + (openPass ? 'Gate pass ' + esc(openPass.pass_no || '') + ' is ' + esc(openPass.status || '') + '. ' : '') + 'Internal material challan. Not a tax invoice or e-way bill.</p>';
  }
  function load() {
    fetch(api + '/challans/' + encodeURIComponent(id)).then(function (response) { return response.json().then(function (body) { if (!response.ok || !body.success) throw new Error((body && body.message) || 'Challan not found.'); return body.data; }); }).then(draw).catch(fail);
  }
  root.addEventListener('click', function (event) {
    if (event.target.closest('[data-go-page]') && window.InventoryNavigate) window.InventoryNavigate('logistics-challans', 'Challans', 'Inventory & Warehouse • Logistics', {});
    if (event.target.closest('[data-approve]')) request('/challans/approve', { id: Number(id) }).then(draw).catch(fail);
    if (event.target.closest('[data-cancel]')) request('/challans/cancel', { id: Number(id) }).then(draw).catch(fail);
    var openPassButton = event.target.closest('[data-open-pass]');
    if (openPassButton && window.InventoryNavigate) window.InventoryNavigate('logistics-pass', 'Gate Pass', 'Inventory & Warehouse • Logistics', { pass_id: openPassButton.getAttribute('data-open-pass') });
    if (event.target.closest('[data-pass]')) request('/passes', { challan_id: Number(id), idempotency_key: passKey }).then(function (data) {
      var pass = data.pass || {};
      if (window.InventoryNavigate && pass.id) window.InventoryNavigate('logistics-pass', 'Gate Pass', 'Inventory & Warehouse • Logistics', { pass_id: pass.id });
    }).catch(fail);
  });
  if (id && id !== '0') load(); else root.querySelector('[data-body]').innerHTML = '<div class="ilg-empty">Open a challan from the register.</div>';
})();
