(function () {
  'use strict';
  var root = document.getElementById('inventoryLogisticsPage');
  if (!root || root.getAttribute('data-page') !== 'handovers' || root.getAttribute('data-ready') === '1') {
    return;
  }
  root.setAttribute('data-ready', '1');
  function esc(value) {
    return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
  }
  function openPage(page, params) {
    var titles = { 'logistics-handovers': 'Handovers', 'logistics-handover': 'Handover Details', 'logistics-handover-new': 'New Handover' };
    if (window.InventoryNavigate) window.InventoryNavigate(page, titles[page] || 'Logistics', 'Inventory & Warehouse • Logistics', params || {});
  }
  root.addEventListener('click', function (event) {
    var button = event.target.closest('[data-go-page]');
    if (!button) return;
    var params = {};
    var filter = button.getAttribute('data-go-filter');
    var scope = root.querySelector('[data-branch-scope]');
    if (filter) params.filter = filter;
    if (scope && scope.value) params.branch_scope = scope.value;
    openPage(button.getAttribute('data-go-page'), params);
  });
  var api = root.getAttribute('data-api') || '';
  var rows = [];
  var searchTimer = null;
  var statusByFilter = {
    all: '',
    ready: 'draft',
    awaiting: 'awaiting_acknowledgement',
    completed: 'acknowledged',
    cancelled: 'cancelled'
  };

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
    node.textContent = error && error.message ? error.message : 'Handovers could not be loaded.';
  }
  function clearError() {
    var node = q('[data-error]');
    if (node) { node.hidden = true; node.textContent = ''; }
  }
  function chip(status) {
    var cls = status === 'acknowledged' ? 'good' : (status === 'awaiting_acknowledgement' ? 'wait' : (status === 'cancelled' ? 'muted' : 'info'));
    return '<span class="ilg-chip ' + cls + '">' + esc(String(status || '').replace(/_/g, ' ')) + '</span>';
  }
  function request(path) {
    return fetch(api + withScope(path)).then(function (response) {
      return response.json().then(function (body) {
        if (!response.ok || !body.success) throw new Error((body && body.message) || 'Request failed.');
        return body.data || {};
      });
    });
  }
  function paint(summary) {
    summary = summary || {};
    Array.prototype.forEach.call(root.querySelectorAll('[data-count]'), function (node) {
      node.textContent = String(summary[node.getAttribute('data-count')] || 0);
    });
    var label = q('[data-count-label]');
    if (label) label.textContent = String(rows.length) + ' handovers';
  }
  function render() {
    var body = q('[data-rows]');
    if (!rows.length) {
      body.innerHTML = '<tr><td colspan="6" class="ilg-empty">No handovers in this filter.</td></tr>';
      return;
    }
    body.innerHTML = rows.map(function (row) {
      return '<tr data-open="' + esc(row.id) + '"><td><strong>' + esc(row.movement_no) + '</strong><span class="ilg-sub">' + esc(row.movement_type) + '</span></td><td>' + esc(row.outward_no || '') + '</td><td>' + esc(row.receiver_name) + '<span class="ilg-sub">' + esc(row.receiver_kind) + '</span></td><td>' + esc(String(row.purpose || '').replace(/_/g, ' ')) + '</td><td>' + esc(String(row.stock_treatment || '').replace(/_/g, ' ')) + '</td><td>' + chip(row.status) + '</td></tr>';
    }).join('');
  }
  function load() {
    clearError();
    var search = q('[data-search]').value || '';
    var status = statusByFilter[root.getAttribute('data-filter') || 'all'] || '';
    q('[data-rows]').innerHTML = '<tr><td colspan="6" class="ilg-empty">Loading handovers…</td></tr>';
    return request('?search=' + encodeURIComponent(search) + '&status=' + encodeURIComponent(status)).then(function (data) {
      rows = data.rows || [];
      paint(data.summary || {});
      render();
      if (window.lucide && window.lucide.createIcons) window.lucide.createIcons();
    }).catch(function (error) {
      q('[data-rows]').innerHTML = '<tr><td colspan="6" class="ilg-empty">' + esc(error.message) + '</td></tr>';
      fail(error);
    });
  }

  root.addEventListener('click', function (event) {
    if (event.target.closest('[data-reload]')) { load(); return; }
    if (event.target.closest('[data-clear]')) {
      openPage('logistics-handovers', {
        filter: root.getAttribute('data-filter') || 'all',
        branch_scope: ''
      });
      return;
    }
    var open = event.target.closest('[data-open]');
    if (open) {
      var params = { handover_id: open.getAttribute('data-open') };
      if (branchScope()) params.branch_scope = branchScope();
      openPage('logistics-handover', params);
    }
  });
  var scopeFromUrl = new URLSearchParams(window.location.search || '').get('branch_scope') || '';
  if (scopeFromUrl && q('[data-branch-scope]')) q('[data-branch-scope]').value = scopeFromUrl;
  q('[data-search]').addEventListener('input', function () {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(load, 250);
  });
  q('[data-branch-scope]').addEventListener('change', function () {
    openPage('logistics-handovers', {
      filter: root.getAttribute('data-filter') || 'all',
      branch_scope: this.value
    });
  });
  load();
  if (window.lucide && window.lucide.createIcons) window.lucide.createIcons();
})();
