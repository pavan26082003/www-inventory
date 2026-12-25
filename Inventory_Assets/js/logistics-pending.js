(function () {
  'use strict';
  var root = document.getElementById('inventoryLogisticsPage');
  if (!root || root.getAttribute('data-ready') === '1') return;
  root.setAttribute('data-ready', '1');
  var titles = {
    'logistics-deliveries': 'Deliveries',
    'logistics-delivery-new': 'New Delivery',
    'logistics-delivery': 'Delivery Details',
    'logistics-custody': 'Item Custody',
    'logistics-custody-detail': 'Custody Details',
    'logistics-returns': 'Returns & Exceptions',
    'logistics-history': 'Movement History',
    'logistics-history-detail': 'Movement Details'
  };
  root.addEventListener('click', function (event) {
    var button = event.target.closest('[data-go-page]');
    if (!button || !window.InventoryNavigate) return;
    var params = {};
    var panel = button.getAttribute('data-go-panel');
    if (panel) params.panel = panel;
    var page = button.getAttribute('data-go-page');
    window.InventoryNavigate(page, titles[page] || 'Logistics', 'Inventory & Warehouse • Logistics', params);
  });
  if (window.lucide && window.lucide.createIcons) window.lucide.createIcons();
})();
