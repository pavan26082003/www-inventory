(function () {
  'use strict';
  var root = document.getElementById('inventoryLogisticsPage');
  if (!root || root.getAttribute('data-page') !== 'handover-detail' || root.getAttribute('data-ready') === '1') {
    return;
  }
  root.setAttribute('data-ready', '1');
  function esc(value) {
    return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
  }
  function icons() { if (window.lucide && window.lucide.createIcons) window.lucide.createIcons(); }
  root.addEventListener('click', function (event) {
    var button = event.target.closest('[data-go-page]');
    if (!button || !window.InventoryNavigate) return;
    window.InventoryNavigate(button.getAttribute('data-go-page'), 'Handovers', 'Inventory & Warehouse • Logistics', {});
  });
  var api = root.getAttribute('data-api') || '';
  var canManage = root.getAttribute('data-can-manage') === '1';
  var id = root.getAttribute('data-handover-id') || new URLSearchParams(window.location.search || '').get('handover_id') || '';
  var branchScope = new URLSearchParams(window.location.search || '').get('branch_scope') || '';

  function q(name) { return root.querySelector(name); }
  function fail(error) {
    var node = q('[data-error]');
    if (!node) return;
    node.hidden = false;
    node.textContent = error && error.message ? error.message : 'The handover could not be loaded.';
  }
  function chip(status) {
    var cls = status === 'acknowledged' ? 'good' : (status === 'awaiting_acknowledgement' ? 'wait' : (status === 'cancelled' ? 'muted' : 'info'));
    return '<span class="ilg-chip ' + cls + '">' + esc(String(status || '').replace(/_/g, ' ')) + '</span>';
  }
  function request(path, options) {
    options = options || {};
    if (options.body && typeof options.body === 'object') {
      if (branchScope) options.body.branch_scope = branchScope;
      options.body = JSON.stringify(options.body);
      options.headers = options.headers || {};
      options.headers['Content-Type'] = 'application/json';
    }
    var scoped = path;
    if (branchScope) scoped += (path.indexOf('?') >= 0 ? '&' : '?') + 'branch_scope=' + encodeURIComponent(branchScope);
    return fetch(api + scoped, options).then(function (response) {
      return response.json().then(function (body) {
        if (!response.ok || !body.success) throw new Error((body && body.message) || 'Request failed.');
        return body.data || {};
      });
    });
  }
  function openDetail() {
    if (!id || id === '0') {
      q('[data-detail]').innerHTML = '<div class="ilg-empty">Choose a handover from the register.</div>';
      return;
    }
    request('/show/' + encodeURIComponent(id)).then(function (data) {
      var movement = data.movement || {};
      var lines = data.lines || [];
      var events = data.events || [];
      var actions = '';
      if (canManage && movement.status === 'draft') {
        actions += '<button type="button" class="ilg-btn" data-cancel="' + esc(movement.id) + '">Cancel draft</button>';
        actions += '<button type="button" class="ilg-btn" data-recover="' + esc(movement.id) + '">Recover posting</button>';
        actions += '<button type="button" class="ilg-btn primary" data-confirm="' + esc(movement.id) + '">Confirm handover</button>';
      }
      if (movement.status === 'awaiting_acknowledgement' && (data.can_acknowledge || canManage)) {
        actions += '<button type="button" class="ilg-btn primary" data-ack="' + esc(movement.id) + '">Acknowledge</button>';
      }
      var ack = movement.acknowledgement_mode === 'operator_recorded'
        ? '<p class="ilg-note">An operator recorded this acknowledgement. It is not an authenticated acceptance by the receiver.</p>'
        : '';
      q('[data-detail]').innerHTML = '<div class="ilg-panel-head"><div><h2>' + esc(movement.movement_no) + '</h2><p>' + esc(movement.receiver_name) + ' · ' + esc(String(movement.purpose || '').replace(/_/g, ' ')) + '</p></div><div class="ilg-actions">' + actions + '</div></div>'
        + ack
        + '<div class="ilg-form"><div><span class="ilg-sub">Outward</span><strong>' + esc(movement.outward_no || '') + '</strong></div><div><span class="ilg-sub">Status</span>' + chip(movement.status) + '</div><div><span class="ilg-sub">Stock</span><strong>' + esc(String(movement.stock_treatment || '').replace(/_/g, ' ')) + '</strong></div><div><span class="ilg-sub">Voucher</span><strong>' + esc(movement.stock_voucher_id || 'Not posted') + '</strong></div></div>'
        + '<div class="ilg-table-wrap"><table><thead><tr><th>Item</th><th>Quantity</th><th>Allocation</th></tr></thead><tbody>'
        + (lines.length ? lines.map(function (line) {
          return '<tr><td>' + esc(line.item_name) + '</td><td>' + esc(line.handed_qty) + '</td><td>' + esc(line.allocation_key || '') + '</td></tr>';
        }).join('') : '<tr><td colspan="3" class="ilg-empty">No lines.</td></tr>')
        + '</tbody></table></div>'
        + '<div class="ilg-events">' + (events.length ? events.map(function (event) {
          return '<p><strong>' + esc(event.event_type) + '</strong> ' + esc(event.note || '') + '</p>';
        }).join('') : '<p class="ilg-empty">No activity yet.</p>') + '</div>';
      icons();
    }).catch(fail);
  }
  function busy(button, on) { if (button) button.disabled = !!on; }

  root.addEventListener('click', function (event) {
    var confirmButton = event.target.closest('[data-confirm]');
    if (confirmButton) {
      busy(confirmButton, true);
      request('/confirm', { method: 'POST', body: { id: Number(confirmButton.getAttribute('data-confirm')) } }).then(openDetail).catch(fail).then(function () { busy(confirmButton, false); });
      return;
    }
    var cancelButton = event.target.closest('[data-cancel]');
    if (cancelButton) {
      busy(cancelButton, true);
      request('/cancel', { method: 'POST', body: { id: Number(cancelButton.getAttribute('data-cancel')) } }).then(function () {
        if (window.InventoryNavigate) window.InventoryNavigate('logistics-handovers', 'Handovers', 'Inventory & Warehouse • Logistics', {});
      }).catch(function (error) { fail(error); busy(cancelButton, false); });
      return;
    }
    var recoverButton = event.target.closest('[data-recover]');
    if (recoverButton) {
      busy(recoverButton, true);
      request('/recover', { method: 'POST', body: { id: Number(recoverButton.getAttribute('data-recover')) } }).then(openDetail).catch(fail).then(function () { busy(recoverButton, false); });
      return;
    }
    var ackButton = event.target.closest('[data-ack]');
    if (ackButton) {
      busy(ackButton, true);
      request('/acknowledge', { method: 'POST', body: { id: Number(ackButton.getAttribute('data-ack')), note: '' } }).then(openDetail).catch(fail).then(function () { busy(ackButton, false); });
    }
  });
  openDetail();
  icons();
})();
