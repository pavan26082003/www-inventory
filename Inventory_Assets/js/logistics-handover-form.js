(function () {
  'use strict';
  var root = document.getElementById('inventoryLogisticsPage');
  if (!root || root.getAttribute('data-page') !== 'handover-new' || root.getAttribute('data-ready') === '1') {
    return;
  }
  root.setAttribute('data-ready', '1');
  function esc(value) {
    return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
  }
  function icons() { if (window.lucide && window.lucide.createIcons) window.lucide.createIcons(); }
  function openPage(page, params) {
    var titles = { 'logistics-handovers': 'Handovers', 'logistics-handover': 'Handover Details' };
    if (window.InventoryNavigate) window.InventoryNavigate(page, titles[page] || 'Logistics', 'Inventory & Warehouse • Logistics', params || {});
  }
  root.addEventListener('click', function (event) {
    var button = event.target.closest('[data-go-page]');
    if (!button) return;
    openPage(button.getAttribute('data-go-page'), {});
  });
  if (root.getAttribute('data-can-manage') !== '1' || !root.querySelector('[data-form]')) {
    icons();
    return;
  }
  var api = root.getAttribute('data-api') || '';
  var searchTimer = null;
  var storageKey = 'ilg-handover-idempotency';
  var idempotencyKey = '';
  try {
    idempotencyKey = window.sessionStorage.getItem(storageKey) || '';
  } catch (e) {
    idempotencyKey = '';
  }
  if (!idempotencyKey) {
    idempotencyKey = 'handover-' + Date.now() + '-' + Math.random().toString(16).slice(2);
    try { window.sessionStorage.setItem(storageKey, idempotencyKey); } catch (e) {}
  }

  function q(name) { return root.querySelector(name); }
  function withScope(path) {
    var scope = new URLSearchParams(window.location.search || '').get('branch_scope') || '';
    if (!scope) return path;
    return path + (path.indexOf('?') >= 0 ? '&' : '?') + 'branch_scope=' + encodeURIComponent(scope);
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
  function request(path, options) {
    options = options || {};
    if (options.body && typeof options.body === 'object') {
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

  request('/ready').then(function (data) {
    var select = q('[data-outward]');
    var list = data.rows || [];
    var prefill = String(root.getAttribute('data-prefill-outward') || '');
    select.innerHTML = '<option value="">Select an approved outward</option>' + list.map(function (row) {
      return '<option value="' + esc(row.id) + '">' + esc(row.outward_no) + ' · ' + esc(row.work_state || row.status) + '</option>';
    }).join('');
    if (prefill) {
      select.value = prefill;
      if (select.value) loadLines(select.value);
    }
    icons();
  }).catch(fail);

  root.addEventListener('click', function (event) {
    var pick = event.target.closest('[data-pick-user]');
    if (!pick) return;
    q('[data-receiver-id]').value = pick.getAttribute('data-pick-user');
    q('[data-receiver-search]').value = pick.getAttribute('data-pick-name');
    q('[data-receiver-picked]').textContent = pick.getAttribute('data-pick-name') + ' · ' + pick.getAttribute('data-pick-email') + (pick.getAttribute('data-pick-branch') ? ' · ' + pick.getAttribute('data-pick-branch') : '');
    q('[data-receiver-results]').hidden = true;
    if (pick.getAttribute('data-pick-title')) q('[data-department]').value = pick.getAttribute('data-pick-title');
  });
  q('[data-type]').addEventListener('change', syncReceiverFields);
  q('[data-outward]').addEventListener('change', function () {
    if (this.value) loadLines(this.value);
  });
  q('[data-receiver-search]').addEventListener('input', function () {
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
      lines.push({ allocation_key: key, handed_qty: input.value, scanned_code: scan ? scan.value : '' });
    });
    var button = q('[data-save]');
    button.disabled = true;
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
        lines: lines,
        branch_scope: new URLSearchParams(window.location.search || '').get('branch_scope') || ''
      }
    }).then(function (data) {
      try { window.sessionStorage.removeItem(storageKey); } catch (e) {}
      var movement = data.movement || {};
      if (movement.id) openPage('logistics-handover', { handover_id: movement.id });
      else openPage('logistics-handovers');
    }).catch(function (error) {
      fail(error);
      button.disabled = false;
    });
  });
  syncReceiverFields();
  icons();
})();
