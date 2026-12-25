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
    if (!root) return;
    wireJumps(api);

    try {
      const stats = await api.get('ops/dashboard');
      const role = root.dataset.amsRole || (api.cfg.isStaff ? 'staff' : 'admin');

      if (role === 'staff') {
        setText('ams-dash-my-open', stats.my_open || stats.open_tickets || 0);
        setText('ams-dash-repairs', (stats.by_type && stats.by_type.maintenance && stats.by_type.maintenance.open) || 0);
        setText('ams-dash-transfers', (stats.by_type && stats.by_type.transfer && stats.by_type.transfer.open) || 0);
        setText('ams-dash-high', stats.high_priority || 0);
        if (stats.user) {
          const grid = document.getElementById('ams-dash-profile');
          if (grid && stats.user.name) {
            // Keep server-rendered profile; optionally refresh labels.
          }
        }
      } else {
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
      }
    } catch (e) {
      api.toast(e.message || 'Unable to load dashboard stats.', true);
    }

    api.icons();
  }

  window.AMSDashboard = { init };
})();
