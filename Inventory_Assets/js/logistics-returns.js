(function () {
  'use strict';
  var root = document.getElementById('inventoryLogisticsPage');
  if (!root || root.getAttribute('data-page') !== 'returns' || root.getAttribute('data-ready') === '1') return;
  root.setAttribute('data-ready', '1');
  var api = root.getAttribute('data-api') || '';
  var timer = null;
  function esc(value) { return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]; }); }
  function go(params) { if (window.InventoryNavigate) window.InventoryNavigate('logistics-returns', 'Returns', 'Inventory & Warehouse • Logistics', params || {}); }
  function qty(value) { return value == null ? 'Mixed items' : String(value); }
  function bars(tone) { return '<span class="ilg-mini-bars ' + tone + '"><i></i><i></i><i></i><i></i><i></i></span>'; }
  function card(label, value, caption, tone, icon) { return '<article class="ilg-metric"><span class="ilg-metric-icon ' + tone + '"><i data-lucide="' + icon + '"></i></span><div><span>' + label + '</span><strong>' + esc(value || 0) + '</strong><small>' + caption + '</small></div>' + bars(tone) + '</article>'; }
  function chip(status) { var key = String(status || ''); var tone = key === 'fully_returned' ? 'good' : (['awaiting_return', 'due_today', 'partially_returned'].indexOf(key) !== -1 ? 'wait' : (key === 'overdue' ? 'bad' : 'info')); return '<span class="ilg-chip ' + tone + '">' + esc(key.replace(/_/g, ' ')) + '</span>'; }
  function load() {
    var status = root.getAttribute('data-filter') || '';
    var search = root.querySelector('[data-search]').value || '';
    fetch(api + '/returns?return_status=' + encodeURIComponent(status) + '&search=' + encodeURIComponent(search)).then(function (response) {
      return response.json().then(function (body) { if (!response.ok || !body.success) throw new Error((body && body.message) || 'Returns could not be loaded.'); return body.data || {}; });
    }).then(function (data) {
      var summary = data.summary || {};
      root.querySelector('[data-cards]').innerHTML = [
        card('Awaiting Return', summary.awaiting_return, 'Nothing received yet', 'blue', 'package'),
        card('Due Today', summary.due_today, 'Expected back today', 'amber', 'calendar'),
        card('Overdue', summary.overdue, 'Past the return date', 'amber', 'alarm-clock'),
        card('Partially Returned', summary.partially_returned, 'Some quantity still out', 'purple', 'undo-2'),
        card('Fully Returned', summary.fully_returned, 'Nothing outstanding', 'green', 'circle-check')
      ].join('');
      var rows = data.rows || [];
      var count = root.querySelector('[data-count]');
      var footer = root.querySelector('[data-footer]');
      if (count) count.textContent = rows.length + ' returns';
      if (footer) footer.textContent = 'Showing ' + rows.length + ' returns';
      root.querySelector('[data-rows]').innerHTML = rows.length ? rows.map(function (row) {
        return '<tr data-open="' + esc(row.id) + '"><td class="ilg-code">' + esc(row.challan_no) + '</td><td>' + esc(row.pass_no || '') + '</td><td>' + esc(row.receiver_name || '') + '</td><td>' + esc(String(row.business_purpose || '').replace(/_/g, ' ')) + '</td><td>' + esc(row.expected_return_on || '') + '</td><td>' + esc(qty(row.issued_qty)) + '</td><td>' + esc(qty(row.returned_qty)) + '</td><td>' + esc(qty(row.outstanding_qty)) + '</td><td>' + chip(row.return_state) + '</td><td><button type="button" class="ilg-icon-btn" title="View details"><i data-lucide="eye"></i></button></td></tr>';
      }).join('') : '<tr><td colspan="10" class="ilg-empty">No returnable challans in this filter.</td></tr>';
      if (window.lucide) window.lucide.createIcons();
    }).catch(function (error) { var node = root.querySelector('[data-error]'); node.hidden = false; node.textContent = error.message; });
  }
  root.addEventListener('click', function (event) {
    if (event.target.closest('[data-reload]')) { load(); return; }
    var filter = event.target.closest('[data-filter-key]');
    if (filter) { go({ filter: filter.getAttribute('data-filter-key') }); return; }
    var open = event.target.closest('[data-open]');
    if (open && window.InventoryNavigate) window.InventoryNavigate('logistics-return', 'Return', 'Inventory & Warehouse • Logistics', { challan_id: open.getAttribute('data-open') });
  });
  root.querySelector('[data-search]').addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(load, 250); });
  load();
})();
