(function () {
  'use strict';
  var root = document.getElementById('inventoryLogisticsPage');
  if (!root || root.getAttribute('data-page') !== 'return-detail' || root.getAttribute('data-ready') === '1') return;
  root.setAttribute('data-ready', '1');
  var api = root.getAttribute('data-api') || '';
  var id = root.getAttribute('data-challan-id') || '';
  var pendingKeys = {};
  var can = root.getAttribute('data-can-manage') === '1';
  function esc(value) { return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]; }); }
  function fail(error) { var node = root.querySelector('[data-error]'); node.hidden = false; node.textContent = error.message || 'The return could not be loaded.'; }
  function post(path, body) {
    return fetch(api + path, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body || {}) }).then(function (response) {
      return response.json().then(function (payload) { if (!response.ok || !payload.success) throw new Error((payload && payload.message) || 'Request failed.'); return payload.data || {}; });
    });
  }
  function draw(data) {
    var challan = data.challan || {};
    var lines = (data.lines || []).map(function (line) {
      var form = can && Number(data.can_record_return) === 1 && Number(line.recordable_qty) > 0 ? '<div class="ilg-line-form"><input data-good="' + esc(line.id) + '" type="number" min="0" step="0.0001" placeholder="Good qty"><button type="button" class="ilg-btn" data-record="' + esc(line.id) + '">Record</button></div>' : '';
      return '<tr><td>' + esc(line.item_name) + '</td><td>' + esc(line.handed_qty) + '</td><td>' + esc(line.returned_qty) + '</td><td>' + esc(line.outstanding_qty) + '</td><td>' + form + '</td></tr>';
    }).join('');
    var recorded = (Number(data.can_approve) === 1 ? (data.returns || []) : []).filter(function (row) { return row.status === 'recorded'; }).map(function (row) {
      return '<button type="button" class="ilg-btn" data-accept="' + esc(row.id) + '">Accept return ' + esc(row.good_qty) + '</button>';
    }).join('');
    root.querySelector('[data-body]').innerHTML = '<div class="ilg-panel-head"><div><h2>' + esc(challan.challan_no) + '</h2><p>Expected ' + esc(challan.expected_return_on || '') + '</p></div><div class="ilg-actions">' + recorded + '</div></div>'
      + '<div class="ilg-table-wrap"><table><thead><tr><th>Item</th><th>Issued</th><th>Accounted</th><th>Outstanding</th><th>This return</th></tr></thead><tbody>' + lines + '</tbody></table></div>'
      + '<p class="ilg-note">Recording a return does not increase warehouse stock. Accepting the good quantity uses the existing direct custody receipt. Inwards V2 integration and damaged/missing resolution are not available in this update.</p>';
  }
  function load() {
    fetch(api + '/returns/' + encodeURIComponent(id)).then(function (response) { return response.json().then(function (body) { if (!response.ok || !body.success) throw new Error((body && body.message) || 'Return not found.'); return body.data; }); }).then(draw).catch(fail);
  }
  root.addEventListener('click', function (event) {
    if (event.target.closest('[data-go-page]') && window.InventoryNavigate) window.InventoryNavigate('logistics-returns', 'Returns', 'Inventory & Warehouse • Logistics', {});
    var record = event.target.closest('[data-record]');
    if (record) {
      var lineId = record.getAttribute('data-record');
      record.disabled = true;
      pendingKeys[lineId] = pendingKeys[lineId] || ('return-' + lineId + '-' + Date.now() + '-' + Math.random().toString(16).slice(2));
      post('/returns', { challan_id: Number(id), movement_line_id: Number(lineId), good_qty: root.querySelector('[data-good="' + lineId + '"]').value, damaged_qty: 0, missing_qty: 0, idempotency_key: pendingKeys[lineId] }).then(function (data) { delete pendingKeys[lineId]; draw(data); }).catch(function (error) { fail(error); record.disabled = false; });
      return;
    }
    var accept = event.target.closest('[data-accept]');
    if (accept) { accept.disabled = true; post('/returns/accept', { id: Number(accept.getAttribute('data-accept')) }).then(draw).catch(function (error) { fail(error); accept.disabled = false; }); }
  });
  if (id && id !== '0') load();
})();