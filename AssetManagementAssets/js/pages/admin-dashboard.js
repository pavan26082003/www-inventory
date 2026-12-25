/**
 * admin-dashboard.js
 * Page controller for the Admin Dashboard.
 * Backend: AdminDashboardController::stats  (route: dashboard/admin/stats)
 */
(function () {
  'use strict';

  const esc = (v) => String(v == null ? '' : v).replace(/[&<>'"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;' }[c]));
  const label = (v) => String(v || '').replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());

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
    if (!root || root.dataset.amsRole !== 'admin') return;
    wireJumps(api);

    try {
      const stats = await api.get('dashboard/admin/stats');
      setText('ams-dash-open', stats.open_tickets || 0);
      setText('ams-dash-submitted', stats.submitted || 0);
      setText('ams-dash-progress', stats.in_progress || 0);
      setText('ams-dash-completed', stats.completed || 0);
      setText('ams-dash-high', stats.high_priority || 0);

      const byType = document.getElementById('ams-dash-by-type');
      if (byType && stats.by_type) {
        byType.innerHTML = Object.keys(stats.by_type).map((type) => {
          const row = stats.by_type[type] || {};
          return `<div class="ams-meta"><span>${esc(label(type))}</span><strong>${esc(row.open || 0)} open / ${esc(row.total || 0)} total</strong></div>`;
        }).join('');
      }
    } catch (e) {
      api.toast(e.message || 'Unable to load dashboard stats.', true);
    }

    api.icons();
  }

  window.AMSAdminDashboard = { init };
})();
