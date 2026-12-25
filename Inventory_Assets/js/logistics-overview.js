(function () {
  'use strict';
  var root = document.getElementById('inventoryLogisticsPage');
  if (!root || root.getAttribute('data-page') !== 'overview' || root.getAttribute('data-ready') === '1') return;
  root.setAttribute('data-ready', '1');
  var api = root.getAttribute('data-api') || '';
  function esc(value) { return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]; }); }
  function go(page, params) { if (window.InventoryNavigate) window.InventoryNavigate(page, 'Logistics', 'Inventory & Warehouse • Logistics', params || {}); }
  function fail(error) { var node = root.querySelector('[data-error]'); if (!node) return; node.hidden = false; node.textContent = error.message || 'Overview could not be loaded.'; }
  function load() {
    fetch(api + '/overview').then(function (response) { return response.json().then(function (body) { if (!response.ok || !body.success) throw new Error((body && body.message) || 'Overview could not be loaded.'); return body.data || {}; }); }).then(function (data) {
      var cards = data.cards || {};
      var defs = [
        ['pending_challans', 'Pending challans', 'logistics-challans', 'draft'],
        ['passes_awaiting_approval', 'Passes awaiting approval', 'logistics-passes', 'awaiting_approval'],
        ['passes_awaiting_exit', 'Approved, awaiting exit', 'logistics-passes', 'approved'],
        ['released_today', 'Released today', 'logistics-passes', 'released'],
        ['outstanding_returns', 'Outstanding returns', 'logistics-returns', ''],
        ['overdue_returns', 'Overdue returns', 'logistics-returns', 'overdue']
      ];
      var tones = ['purple', 'amber', 'blue', 'green', 'purple', 'amber'];
      var icons = ['file-clock', 'clock', 'door-open', 'truck', 'package', 'alarm-clock'];
      var captions = ['Draft or waiting', 'Needs authorization', 'Approved, not released', 'Confirmed today', 'Still outside', 'Past the return date'];
      root.querySelector('[data-cards]').innerHTML = defs.map(function (item, index) {
        return '<button type="button" class="ilg-metric" data-card="' + item[2] + '" data-card-filter="' + item[3] + '"><span class="ilg-metric-icon ' + tones[index] + '"><i data-lucide="' + icons[index] + '"></i></span><div><span>' + item[1] + '</span><strong>' + esc(cards[item[0]] || 0) + '</strong><small>' + captions[index] + '</small></div><span class="ilg-mini-bars ' + tones[index] + '"><i></i><i></i><i></i><i></i><i></i></span></button>';
      }).join('');
      function list(title, note, rows, page, idKey) {
        var body = (rows || []).map(function (row) {
          var label = row.challan_no || row.pass_no || '';
          return '<tr data-open-page="' + page + '" data-open-id="' + esc(row[idKey] || row.id) + '"><td class="ilg-code">' + esc(label) + '</td><td>' + esc(row.receiver_name || row.status || '') + '</td></tr>';
        }).join('');
        return '<section class="ilg-panel"><div class="ilg-panel-head"><div><h2>' + title + '</h2><p>' + note + '</p></div></div><div class="ilg-table-wrap"><table><tbody>' + (body || '<tr><td class="ilg-empty">None right now.</td></tr>') + '</tbody></table></div></section>';
      }
      root.querySelector('[data-lists]').innerHTML = list('Recent challans', 'Latest documents in this branch', data.recent_challans, 'logistics-challan', 'id')
        + list('Pending gate pass approvals', 'Passes that still need authorization', data.pending_passes, 'logistics-pass', 'pass_id')
        + list('Awaiting exit', 'Approved passes not yet released', data.awaiting_exit, 'logistics-pass', 'pass_id')
        + list('Overdue returns', 'Returnable goods past the expected date', data.overdue_returns, 'logistics-return', 'id');
      if (window.lucide) window.lucide.createIcons();
    }).catch(fail);
  }
  root.addEventListener('click', function (event) {
    var card = event.target.closest('[data-card]');
    if (card) { var params = {}; if (card.getAttribute('data-card-filter')) params.filter = card.getAttribute('data-card-filter'); go(card.getAttribute('data-card'), params); return; }
    var open = event.target.closest('[data-open-page]');
    if (open) { var page = open.getAttribute('data-open-page'); var params = {}; if (page === 'logistics-pass') params.pass_id = open.getAttribute('data-open-id'); else params.challan_id = open.getAttribute('data-open-id'); go(page, params); return; }
    if (event.target.closest('[data-go-page]')) go(event.target.closest('[data-go-page]').getAttribute('data-go-page'), {});
    if (event.target.closest('[data-reload]')) load();
  });
  load();
})();
