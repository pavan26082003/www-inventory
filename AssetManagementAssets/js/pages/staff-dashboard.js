/**
 * staff-dashboard.js
 * Page controller for the Staff Dashboard.
 * Backend: StaffDashboardController::stats  (route: dashboard/staff/stats)
 */
(function () {
  'use strict';

  function setText(id, value) {
    const el = document.getElementById(id);
    if (el) el.textContent = value == null ? '0' : String(value);
  }

  function wireJumps(api) {
    document.querySelectorAll('[data-page-jump]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const page = btn.getAttribute('data-page-jump');
        if (page && typeof api.loadPage === 'function') api.loadPage(page);
      });
    });
  }

  async function init(api) {
    const root = document.getElementById('ams-dashboard-root');
    if (!root || root.dataset.amsRole !== 'staff') return;
    wireJumps(api);

    try {
      const stats = await api.get('dashboard/staff/stats');
      setText('ams-dash-my-open', stats.my_open || stats.open_tickets || 0);
      setText('ams-dash-repairs', (stats.by_type && stats.by_type.maintenance && stats.by_type.maintenance.open) || 0);
      setText('ams-dash-transfers', (stats.by_type && stats.by_type.transfer && stats.by_type.transfer.open) || 0);
      setText('ams-dash-high', stats.high_priority || 0);
    } catch (e) {
      api.toast(e.message || 'Unable to load dashboard stats.', true);
    }

    api.icons();
  }

  window.AMSStaffDashboard = { init };
})();
