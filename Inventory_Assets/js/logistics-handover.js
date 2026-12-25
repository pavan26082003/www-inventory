(function () {
  'use strict';
  var root = document.getElementById('inventoryLogisticsPage');
  if (!root || root.getAttribute('data-ready') === '1') return;
  root.setAttribute('data-ready', '1');
  var api = root.getAttribute('data-api') || '';
  var canManage = root.getAttribute('data-can-manage') === '1';
  var rows = [];
  var idempotencyKey = '';
  var searchTimer = null;
  var pickedEmployee = null;

  function icons() { if (window.lucide && window.lucide.createIcons) window.lucide.createIcons(); }
  function esc(value) {
    return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
  }
  function q(name) { return root.querySelector(name); }
  function branchScope() {
    var node = q('[data-branch-scope]');
    return node ? node.value : '';
  }
  function withScope(path) {
    var join = path.indexOf('?') >= 0 ? '&' : '?';
    var scope = branchScope();
    return path + (scope ? join + 'branch_scope=' + encodeURIComponent(scope) : '');
  }
  function fail(error) {
    var node = q('[data-error]');
    if (!node) return;
    node.hidden = false;
    node.textContent = error && error.message ? error.message : 'The handover could not be saved.';
  }
  function clearError() {
    var node = q('[data-error]');
    if (node) { node.hidden = true; node.textContent = ''; }
  }
  function chip(status) {
    var cls = status === 'acknowledged' ? 'good' : (status === 'awaiting_acknowledgement' ? 'wait' : (status === 'cancelled' ? 'muted' : 'info'));
    return '<span class="ilg-chip ' + cls + '">' + esc(String(status || '').replace(/_/g, ' ')) + '</span>';
  }
  function request(path, options) {
    options = options || {};
    if (options.body && typeof options.body === 'object') {
      options.body.branch_scope = branchScope();
      options.body = JSON.stringify(options.body);
      options.headers = options.headers || {};
      options.headers['Content-Type'] = 'application/json';
    }
    return fetch(api + withScope(path), options).then(function (response) {
      return response.json().then(function (body) {
        if (!response.ok || !body.success) throw new Error((body && body.message) || 'Request failed.');
        return body.data || {};
      });
    });
  }
  function showPanel(name) {
    Array.prototype.forEach.call(root.querySelectorAll('[data-tab]'), function (button) {
      button.classList.toggle('is-active', button.getAttribute('data-tab') === name);
    });
    Array.prototype.forEach.call(root.querySelectorAll('[data-panel]'), function (panel) {
      panel.classList.toggle('is-active', panel.getAttribute('data-panel') === name);
    });
  }
  function paint(summary) {
    summary = summary || {};
    Array.prototype.forEach.call(root.querySelectorAll('[data-count]'), function (node) {
      node.textContent = String(summary[node.getAttribute('data-count')] || 0);
    });
    var label = q('[data-count-label]');
    if (label) label.textContent = String((rows || []).length) + ' handovers';
  }
  function render() {
    var body = q('[data-rows]');
    if (!rows.length) {
      body.innerHTML = '<tr><td colspan="6" class="ilg-empty">No handovers in this branch scope.</td></tr>';
      return;
    }
    body.innerHTML = rows.map(function (row) {
      return '<tr data-open="' + esc(row.id) + '"><td><strong>' + esc(row.movement_no) + '</strong><span class="ilg-sub">' + esc(row.movement_type) + '</span></td><td>' + esc(row.outward_no || '') + '</td><td>' + esc(row.receiver_name) + '<span class="ilg-sub">' + esc(row.receiver_kind) + '</span></td><td>' + esc(String(row.purpose || '').replace(/_/g, ' ')) + '</td><td>' + esc(String(row.stock_treatment || '').replace(/_/g, ' ')) + '</td><td>' + chip(row.status) + '</td></tr>';
    }).join('');
  }
  function load() {
    clearError();
    var search = q('[data-search]').value || '';
    var status = q('[data-status]').value || '';
    q('[data-rows]').innerHTML = '<tr><td colspan="6" class="ilg-empty">Loading handovers…</td></tr>';
    return request('?search=' + encodeURIComponent(search) + '&status=' + encodeURIComponent(status)).then(function (data) {
      rows = data.rows || [];
      paint(data.summary || {});
      render();
      icons();
    }).catch(function (error) {
      q('[data-rows]').innerHTML = '<tr><td colspan="6" class="ilg-empty">' + esc(error.message) + '</td></tr>';
      fail(error);
    });
  }
  function showRegister() {
    q('[data-register]').hidden = false;
    q('[data-editor]').hidden = true;
    q('[data-detail]').hidden = true;
    showPanel('handovers');
  }
  function movementChoice() {
    var value = q('[data-type]').value || 'internal_employee|temporary_custody';
    var parts = value.split('|');
    return { type: parts[0], purpose: parts[1] || '' };
  }
  function syncReceiverFields() {
    var choice = movementChoice();
    var employee = choice.type === 'internal_employee';
    q('[data-employee-field]').hidden = !employee;
    q('[data-name-field]').hidden = employee;
    q('[data-receiver-label]').value = employee ? 'Company employee' : (choice.type === 'department' ? 'Department' : 'Customer');
    q('[data-purpose]').value = choice.purpose;
  }
  function openEditor(prefill) {
    if (!canManage) return;
    clearError();
    if (!idempotencyKey) idempotencyKey = 'handover-' + Date.now() + '-' + Math.random().toString(16).slice(2);
    q('[data-register]').hidden = true;
    q('[data-detail]').hidden = true;
    q('[data-editor]').hidden = false;
    showPanel('handovers');
    syncReceiverFields();
    request('/ready').then(function (data) {
      var select = q('[data-outward]');
      var list = data.rows || [];
      select.innerHTML = '<option value="">Select an approved outward</option>' + list.map(function (row) {
        return '<option value="' + esc(row.id) + '">' + esc(row.outward_no) + ' · ' + esc(row.work_state || row.status) + '</option>';
      }).join('');
      if (prefill) {
        select.value = String(prefill);
        if (select.value) loadLines(select.value);
      }
      icons();
    }).catch(fail);
  }
  function loadLines(id) {
    var body = q('[data-line-rows]');
    body.innerHTML = '<tr><td colspan="4" class="ilg-empty">Loading quantities…</td></tr>';
    request('/outward/' + id).then(function (data) {
      var lines = data.lines || [];
      var needsScan = lines.some(function (line) { return line.scan_mode && line.scan_mode !== 'none'; });
      q('[data-scan-head]').hidden = !needsScan;
      if (!lines.length) {
        body.innerHTML = '<tr><td colspan="4" class="ilg-empty">Nothing remains to hand over on this outward.</td></tr>';
        return;
      }
      body.innerHTML = lines.map(function (line) {
        var scan = line.scan_mode && line.scan_mode !== 'none'
          ? '<td><input data-scan="' + esc(line.allocation_key) + '" placeholder="' + (line.scan_mode === 'required' ? 'Required' : 'Optional') + '" maxlength="120"></td>'
          : (needsScan ? '<td></td>' : '');
        return '<tr><td><strong>' + esc(line.item_name) + '</strong><span class="ilg-sub">' + esc(line.item_code) + '</span></td><td>' + esc(line.available_qty) + '</td><td><input data-qty="' + esc(line.allocation_key) + '" type="number" min="0" step="0.0001" value="' + esc(line.available_qty) + '"></td>' + scan + '</tr>';
      }).join('');
    }).catch(function (error) {
      body.innerHTML = '<tr><td colspan="4" class="ilg-empty">' + esc(error.message) + '</td></tr>';
      fail(error);
    });
  }
  function searchEmployees(queryText) {
    var box = q('[data-receiver-results]');
    if (queryText.length < 2) { box.hidden = true; box.innerHTML = ''; return; }
    request('/receiver?q=' + encodeURIComponent(queryText)).then(function (data) {
      var results = data.results || [];
      if (!results.length) { box.hidden = false; box.innerHTML = '<div class="ilg-empty">No company employee matches.</div>'; return; }
      box.hidden = false;
      box.innerHTML = results.map(function (row) {
        return '<button type="button" data-pick-user="' + esc(row.factor_user_id) + '" data-pick-name="' + esc(row.name) + '" data-pick-email="' + esc(row.email) + '" data-pick-branch="' + esc(row.branch_name || row.membership_branch || '') + '" data-pick-title="' + esc(row.job_title || '') + '"><strong>' + esc(row.name) + '</strong><span>' + esc(row.email) + (row.branch_name ? ' · ' + esc(row.branch_name) : '') + (row.job_title ? ' · ' + esc(row.job_title) : '') + '</span></button>';
      }).join('');
    }).catch(fail);
  }
  function openDetail(id) {
    clearError();
    request('/show/' + id).then(function (data) {
      var movement = data.movement || {};
      var lines = data.lines || [];
      var events = data.events || [];
      var actions = '<button type="button" class="ilg-btn" data-back>Back</button>';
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
        + lines.map(function (line) {
          return '<tr><td>' + esc(line.item_name) + '</td><td>' + esc(line.handed_qty) + '</td><td>' + esc(line.allocation_key || '') + '</td></tr>';
        }).join('')
        + '</tbody></table></div>'
        + '<div class="ilg-events">' + (events.length ? events.map(function (event) {
          return '<p><strong>' + esc(event.event_type) + '</strong> ' + esc(event.note || '') + '</p>';
        }).join('') : '<p class="ilg-empty">No activity yet.</p>') + '</div>';
      q('[data-register]').hidden = true;
      q('[data-editor]').hidden = true;
      q('[data-detail]').hidden = false;
      showPanel('handovers');
      icons();
    }).catch(fail);
  }
  function busy(button, on) {
    if (!button) return;
    button.disabled = !!on;
  }

  root.addEventListener('click', function (event) {
    var tab = event.target.closest('[data-tab]');
    if (tab) { showPanel(tab.getAttribute('data-tab')); return; }
    if (event.target.closest('[data-reload]')) { load(); return; }
    if (event.target.closest('[data-new]')) { idempotencyKey = ''; openEditor(0); return; }
    if (event.target.closest('[data-back]')) { showRegister(); load(); return; }
    if (event.target.closest('[data-clear]')) {
      q('[data-search]').value = '';
      q('[data-status]').value = '';
      q('[data-branch-scope]').value = '';
      load();
      return;
    }
    var open = event.target.closest('[data-open]');
    if (open) { openDetail(open.getAttribute('data-open')); return; }
    var pick = event.target.closest('[data-pick-user]');
    if (pick) {
      pickedEmployee = {
        id: pick.getAttribute('data-pick-user'),
        name: pick.getAttribute('data-pick-name')
      };
      q('[data-receiver-id]').value = pickedEmployee.id;
      q('[data-receiver-search]').value = pick.getAttribute('data-pick-name');
      q('[data-receiver-picked]').textContent = pick.getAttribute('data-pick-name') + ' · ' + pick.getAttribute('data-pick-email') + (pick.getAttribute('data-pick-branch') ? ' · ' + pick.getAttribute('data-pick-branch') : '');
      q('[data-receiver-results]').hidden = true;
      if (pick.getAttribute('data-pick-title')) q('[data-department]').value = pick.getAttribute('data-pick-title');
      return;
    }
    var confirmButton = event.target.closest('[data-confirm]');
    if (confirmButton) {
      busy(confirmButton, true);
      request('/confirm', { method: 'POST', body: { id: Number(confirmButton.getAttribute('data-confirm')) } }).then(function () {
        openDetail(confirmButton.getAttribute('data-confirm'));
      }).catch(fail).then(function () { busy(confirmButton, false); });
      return;
    }
    var cancelButton = event.target.closest('[data-cancel]');
    if (cancelButton) {
      busy(cancelButton, true);
      request('/cancel', { method: 'POST', body: { id: Number(cancelButton.getAttribute('data-cancel')) } }).then(function () {
        showRegister(); load();
      }).catch(fail).then(function () { busy(cancelButton, false); });
      return;
    }
    var recoverButton = event.target.closest('[data-recover]');
    if (recoverButton) {
      busy(recoverButton, true);
      request('/recover', { method: 'POST', body: { id: Number(recoverButton.getAttribute('data-recover')) } }).then(function () {
        openDetail(recoverButton.getAttribute('data-recover'));
      }).catch(fail).then(function () { busy(recoverButton, false); });
      return;
    }
    var ackButton = event.target.closest('[data-ack]');
    if (ackButton) {
      busy(ackButton, true);
      request('/acknowledge', { method: 'POST', body: { id: Number(ackButton.getAttribute('data-ack')), note: '' } }).then(function () {
        openDetail(ackButton.getAttribute('data-ack'));
      }).catch(fail).then(function () { busy(ackButton, false); });
    }
  });

  q('[data-type]').addEventListener('change', syncReceiverFields);
  q('[data-outward]').addEventListener('change', function () {
    if (this.value) loadLines(this.value);
  });
  q('[data-search]').addEventListener('input', function () {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(load, 250);
  });
  q('[data-status]').addEventListener('change', load);
  q('[data-branch-scope]').addEventListener('change', load);
  q('[data-receiver-search]').addEventListener('input', function () {
    pickedEmployee = null;
    q('[data-receiver-id]').value = '';
    clearTimeout(searchTimer);
    var value = this.value || '';
    searchTimer = setTimeout(function () { searchEmployees(value); }, 250);
  });
  q('[data-form]').addEventListener('submit', function (event) {
    event.preventDefault();
    clearError();
    var choice = movementChoice();
    var lines = [];
    Array.prototype.forEach.call(root.querySelectorAll('[data-qty]'), function (input) {
      var key = input.getAttribute('data-qty');
      var scan = q('[data-scan="' + key + '"]');
      lines.push({
        allocation_key: key,
        handed_qty: input.value,
        scanned_code: scan ? scan.value : ''
      });
    });
    var button = q('[data-save]');
    busy(button, true);
    request('', {
      method: 'POST',
      body: {
        idempotency_key: idempotencyKey,
        outward_id: Number(q('[data-outward]').value || 0),
        movement_type: choice.type,
        purpose: choice.purpose,
        receiver_kind: choice.type === 'internal_employee' ? 'employee' : (choice.type === 'department' ? 'department' : 'customer'),
        receiver_factor_user_id: Number(q('[data-receiver-id]').value || 0),
        receiver_name: q('[data-receiver-name]').value || '',
        receiver_department: q('[data-department]').value || '',
        destination: q('[data-destination]').value || '',
        notes: q('[data-notes]').value || '',
        lines: lines
      }
    }).then(function (data) {
      idempotencyKey = '';
      var movement = data.movement || {};
      if (movement.id) openDetail(movement.id);
      else showRegister();
    }).catch(fail).then(function () { busy(button, false); });
  });

  showPanel(root.getAttribute('data-initial-tab') || 'handovers');
  load().then(function () {
    var prefill = Number(root.getAttribute('data-prefill-outward') || 0);
    if (prefill && canManage) openEditor(prefill);
  });
  icons();
})();
