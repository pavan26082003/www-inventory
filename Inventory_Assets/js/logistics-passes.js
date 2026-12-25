(function () {
  'use strict';
  var root = document.getElementById('inventoryLogisticsPage');
  if (!root || root.getAttribute('data-page') !== 'passes' || root.getAttribute('data-ready') === '1') return;
  root.setAttribute('data-ready', '1');
  var api = root.getAttribute('data-api') || '';
  var timer = null;
  function esc(value) { return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]; }); }
  function go(page, params) { if (window.InventoryNavigate) window.InventoryNavigate(page, 'Gate Passes', 'Inventory & Warehouse • Logistics', params || {}); }
  function bars(tone) { return '<span class="ilg-mini-bars ' + tone + '"><i></i><i></i><i></i><i></i><i></i></span>'; }
  function card(label, value, caption, tone, icon) { return '<article class="ilg-metric"><span class="ilg-metric-icon ' + tone + '"><i data-lucide="' + icon + '"></i></span><div><span>' + label + '</span><strong>' + esc(value || 0) + '</strong><small>' + caption + '</small></div>' + bars(tone) + '</article>'; }
  function chip(status) { var key = String(status || ''); var tone = ['approved', 'released'].indexOf(key) !== -1 ? 'good' : (key === 'awaiting_approval' ? 'wait' : (['cancelled', 'expired'].indexOf(key) !== -1 ? 'bad' : 'info')); return '<span class="ilg-chip ' + tone + '">' + esc(key.replace(/_/g, ' ')) + '</span>'; }
  function load() {
    var status = root.getAttribute('data-filter') || '';
    if (status === 'cancelled') status = '';
    var search = root.querySelector('[data-search]').value || '';
    fetch(api + '/passes?status=' + encodeURIComponent(status) + '&search=' + encodeURIComponent(search)).then(function (response) {
      return response.json().then(function (body) { if (!response.ok || !body.success) throw new Error((body && body.message) || 'Gate passes could not be loaded.'); return body.data || {}; });
    }).then(function (data) {
      var summary = data.summary || {};
      var gateOnly = root.getAttribute('data-gate-only') === '1';
      root.querySelector('[data-cards]').innerHTML = (gateOnly ? [card('Awaiting Exit', summary.approved, 'Approved, not released', 'blue', 'door-open'), card('Goods Released', summary.released, 'Exit already confirmed', 'green', 'badge-check')] : [
        card('Pending Approval', summary.awaiting_approval, 'Waiting to be authorized', 'amber', 'clock'),
        card('Awaiting Exit', summary.approved, 'Approved, not released', 'blue', 'door-open'),
        card('Goods Released', summary.released, 'Exit already confirmed', 'green', 'badge-check'),
        card('Returnable Passes', summary.returnable, 'Goods expected back', 'purple', 'undo-2'),
        card('Cancelled / Expired', summary.cancelled, 'Cannot release goods', 'amber', 'ban')
      ]).join('');
      var rows = data.rows || [];
      if ((root.getAttribute('data-filter') || '') === 'cancelled') rows = rows.filter(function (row) { return row.status === 'cancelled' || row.status === 'expired'; });
      var count = root.querySelector('[data-count]');
      var footer = root.querySelector('[data-footer]');
      if (count) count.textContent = rows.length + ' passes';
      if (footer) footer.textContent = 'Showing ' + rows.length + ' passes';
      root.querySelector('[data-rows]').innerHTML = rows.length ? rows.map(function (row) {
        return '<tr data-open="' + esc(row.id) + '"><td class="ilg-code">' + esc(row.pass_no) + '</td><td>' + esc(row.challan_no) + '</td><td>' + esc(row.pass_type) + '</td><td>' + esc(row.warehouse_name || '') + '</td><td>' + esc(row.carrier_name || '') + '</td><td>' + esc(row.vehicle_no || '—') + '</td><td>' + chip(row.status) + '</td><td>' + esc(row.exited_at || '—') + '</td><td><button type="button" class="ilg-icon-btn" title="View details"><i data-lucide="eye"></i></button></td></tr>';
      }).join('') : '<tr><td colspan="9" class="ilg-empty">No gate passes in this filter.</td></tr>';
      if (window.lucide) window.lucide.createIcons();
    }).catch(function (error) { var node = root.querySelector('[data-error]'); node.hidden = false; node.textContent = error.message; });
  }
  root.addEventListener('click', function (event) {
    var filter = event.target.closest('[data-filter-key]');
    if (filter) { go('logistics-passes', { filter: filter.getAttribute('data-filter-key') }); return; }
    if (event.target.closest('[data-reload]')) { load(); return; }
    var open = event.target.closest('[data-open]');
    if (open) go('logistics-pass', { pass_id: open.getAttribute('data-open') });
  });
  root.querySelector('[data-search]').addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(load, 250); });
  load();
})();
