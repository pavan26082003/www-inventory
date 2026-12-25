(function (window) {
  'use strict';
  if (window.InventoryLogistics) {
    return;
  }

  function esc(value) {
    return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
  }

  function icons() {
    if (window.lucide && window.lucide.createIcons) {
      window.lucide.createIcons();
    }
  }

  var titles = {
    'logistics-overview': 'Logistics Overview',
    'logistics-handovers': 'Handovers',
    'logistics-handover-new': 'New Handover',
    'logistics-handover': 'Handover Details',
    'logistics-deliveries': 'Deliveries',
    'logistics-delivery-new': 'New Delivery',
    'logistics-delivery': 'Delivery Details',
    'live-tracking': 'Deliveries',
    'logistics-custody': 'Item Custody',
    'logistics-custody-detail': 'Custody Details',
    'logistics-returns': 'Returns & Exceptions',
    'logistics-history': 'Movement History',
    'logistics-history-detail': 'Movement Details'
  };

  function open(page, params) {
    if (!window.InventoryNavigate) {
      return;
    }
    window.InventoryNavigate(page, titles[page] || 'Logistics', 'Inventory & Warehouse • Logistics', params || {});
  }

  function queryValue(name) {
    return new URLSearchParams(window.location.search || '').get(name) || '';
  }

  function bind(root) {
    if (!root || root.getAttribute('data-nav-bound') === '1') {
      return;
    }
    root.setAttribute('data-nav-bound', '1');
    root.addEventListener('click', function (event) {
      var button = event.target.closest('[data-go-page]');
      if (!button) {
        return;
      }
      var params = {};
      var filter = button.getAttribute('data-go-filter');
      var panel = button.getAttribute('data-go-panel');
      if (filter) {
        params.filter = filter;
      }
      if (panel) {
        params.panel = panel;
      }
      open(button.getAttribute('data-go-page'), params);
    });
  }

  window.InventoryLogistics = {
    esc: esc,
    icons: icons,
    open: open,
    queryValue: queryValue,
    bind: bind
  };
})(window);
