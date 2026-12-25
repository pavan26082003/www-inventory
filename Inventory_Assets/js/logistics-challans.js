(function () {
  'use strict';
  var root = document.getElementById('inventoryLogisticsPage');
  if (!root || root.getAttribute('data-page') !== 'challans' || root.getAttribute('data-ready') === '1') return;
  root.setAttribute('data-ready', '1');
  var api = root.getAttribute('data-api') || '';
  var timer = null;
  function esc(value) { return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]; }); }
  function go(page, params) { if (window.InventoryNavigate) window.InventoryNavigate(page, 'Challans', 'Inventory & Warehouse • Logistics', params || {}); }
  function fail(error) { var node = root.querySelector('[data-error]'); node.hidden = false; node.textContent = error.message || 'Challans could not be loaded.'; }
  function bars(tone) { return '<span class="ilg-mini-bars ' + tone + '"><i></i><i></i><i></i><i></i><i></i></span>'; }
  function card(label, value, caption, tone, icon) { return '<article class="ilg-metric"><span class="ilg-metric-icon ' + tone + '"><i data-lucide="' + icon + '"></i></span><div><span>' + label + '</span><strong>' + esc(value || 0) + '</strong><small>' + caption + '</small></div>' + bars(tone) + '</article>'; }
  function chip(status) { var key = String(status || ''); var tone = ['approved', 'released', 'completed'].indexOf(key) !== -1 ? 'good' : (['draft', 'awaiting_approval', 'awaiting_return'].indexOf(key) !== -1 ? 'wait' : (key === 'cancelled' ? 'bad' : 'info')); return '<span class="ilg-chip ' + tone + '">' + esc(key.replace(/_/g, ' ')) + '</span>'; }
  function load() {
    var status = root.getAttribute('data-filter') || '';
    var search = root.querySelector('[data-search]').value || '';
    fetch(api + '/challans?status=' + encodeURIComponent(status) + '&search=' + encodeURIComponent(search)).then(function (response) {
      return response.json().then(function (body) { if (!response.ok || !body.success) throw new Error((body && body.message) || 'Challans could not be loaded.'); return body.data || {}; });
    }).then(function (data) {
      var summary = data.summary || {};
      root.querySelector('[data-cards]').innerHTML = [
        card('Total Challans', summary.total, 'In this branch', 'purple', 'files'),
        card('Draft', summary.draft, 'Not submitted', 'blue', 'file-pen'),
        card('Approved', summary.approved, 'Ready for a gate pass', 'green', 'badge-check'),
        card('Goods Released', summary.released, 'Left the premises', 'amber', 'truck'),
        card('Awaiting Return', summary.awaiting_return, 'Still outstanding', 'purple', 'undo-2'),
        card('Completed', summary.completed, 'Movement closed', 'green', 'circle-check')
      ].join('');
      var rows = data.rows || [];
      var count = root.querySelector('[data-count]');
      var footer = root.querySelector('[data-footer]');
      if (count) count.textContent = rows.length + ' challans';
      if (footer) footer.textContent = 'Showing ' + rows.length + ' challans';
      root.querySelector('[data-rows]').innerHTML = rows.length ? rows.map(function (row) {
        return '<tr data-open="' + esc(row.id) + '"><td class="ilg-code">' + esc(row.challan_no) + '</td><td>' + esc(row.challan_date) + '</td><td>' + esc(row.outward_no || '') + '</td><td>' + esc(row.warehouse_name || '') + '</td><td>' + esc(row.receiver_name || '') + '</td><td>' + esc(String(row.business_purpose || '').replace(/_/g, ' ')) + '</td><td>' + (String(row.returnable) === '1' ? 'Returnable' : 'Non-returnable') + '</td><td>' + esc(row.pass_no || '') + '</td><td>' + chip(row.status) + '</td><td><button type="button" class="ilg-icon-btn" title="View details"><i data-lucide="eye"></i></button></td></tr>';
      }).join('') : '<tr><td colspan="10" class="ilg-empty">No challans in this filter.</td></tr>';
      if (window.lucide) window.lucide.createIcons();
    }).catch(fail);
  }
  root.addEventListener('click', function (event) {
    var filter = event.target.closest('[data-filter-key]');
    if (filter) { go('logistics-challans', { filter: filter.getAttribute('data-filter-key') }); return; }
    var open = event.target.closest('[data-open]');
    if (open) go('logistics-challan', { challan_id: open.getAttribute('data-open') });
    if (event.target.closest('[data-reload]')) load();
  });
  root.querySelector('[data-search]').addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(load, 250); });
  load();
})();
