/**
 * Top-bar notification centre and account/workspace popovers.
 */
(function () {
  'use strict';

  let api = null;
  let timer = null;
  let latest = null;
  let initialized = false;

  const esc = (v) => String(v ?? '').replace(/[&<>'"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;' }[c]));
  const humanize = (v) => String(v || '').replace(/[_-]+/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
  const timeAgo = (value) => {
    const date = new Date(String(value || '').replace(' ', 'T'));
    if (Number.isNaN(date.getTime())) return String(value || '');
    const seconds = Math.max(0, Math.floor((Date.now() - date.getTime()) / 1000));
    if (seconds < 60) return 'Just now';
    if (seconds < 3600) return `${Math.floor(seconds / 60)}m ago`;
    if (seconds < 86400) return `${Math.floor(seconds / 3600)}h ago`;
    if (seconds < 604800) return `${Math.floor(seconds / 86400)}d ago`;
    return date.toLocaleDateString();
  };

  const iconFor = (category) => ({
    requests: 'clipboard-list',
    custody: 'arrow-left-right',
    service: 'wrench',
    incidents: 'triangle-alert',
    disposal: 'archive',
    finance: 'landmark',
    audits: 'clipboard-check',
    system: 'settings-2',
  }[category] || 'bell');

  function setOpen(panelId, triggerId, open) {
    const panel = document.getElementById(panelId);
    const trigger = document.getElementById(triggerId);
    if (!panel || !trigger) return;
    panel.hidden = !open;
    trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
  }

  function closeAll(except = '') {
    if (except !== 'notifications') setOpen('ams-notification-panel', 'ams-notification-trigger', false);
    if (except !== 'account') setOpen('ams-account-panel', 'ams-account-trigger', false);
  }

  let lastUnread = null;

  function render(data) {
    latest = data || {};
    const rows = Array.isArray(latest.rows) ? latest.rows : [];
    const unread = Number(latest.unread_count || 0);
    const preferences = latest.preferences || {};
    const badge = document.getElementById('ams-notification-badge');
    const summary = document.getElementById('ams-notification-summary');
    const list = document.getElementById('ams-notification-list');

    if (badge) {
      badge.textContent = unread > 99 ? '99+' : String(unread);
      badge.hidden = !preferences.show_badge || unread <= 0;
      const reduce = !!(api && typeof api.prefersReducedMotion === 'function' && api.prefersReducedMotion());
      if (!reduce && lastUnread !== null && unread !== lastUnread && unread > 0 && !badge.hidden) {
        badge.classList.remove('ams-badge-pop');
        void badge.offsetWidth;
        badge.classList.add('ams-badge-pop');
      }
      lastUnread = unread;
    } else {
      lastUnread = unread;
    }
    if (summary) {
      if (latest.disabled) summary.textContent = 'In-app notifications are disabled';
      else if (latest.quiet_mode) summary.textContent = `${unread} unread · quiet hours active`;
      else summary.textContent = unread ? `${unread} unread operational update${unread === 1 ? '' : 's'}` : 'You are up to date';
    }
    if (!list) return;

    if (latest.disabled) {
      list.innerHTML = '<div class="ams-notification-empty"><span data-icon="bell-off"></span><p>In-app notifications are disabled. Open Settings to turn them on.</p></div>';
      api?.icons();
      return;
    }
    if (!rows.length) {
      list.innerHTML = '<div class="ams-notification-empty"><span data-icon="circle-check-big"></span><p>No notifications match your current preferences.</p></div>';
      api?.icons();
      return;
    }

    list.innerHTML = rows.map((row) => `<button type="button" class="ams-notification-item ${row.read ? 'read' : 'unread'}" data-notification-key="${esc(row.key)}" data-target-page="${esc(row.target_page || 'dashboard')}" data-priority="${esc(row.priority || 'normal')}">
      <span class="ams-notification-icon"><span data-icon="${esc(iconFor(row.category))}"></span></span>
      <span class="ams-notification-copy"><strong>${esc(row.title || humanize(row.category))}</strong><span>${esc(row.message || '')}</span><small>${esc(timeAgo(row.created_at))}${row.actor ? ` · ${esc(row.actor)}` : ''}</small></span>
      <span class="ams-notification-dot" aria-label="${row.read ? 'Read' : 'Unread'}"></span>
    </button>`).join('');

    list.querySelectorAll('[data-notification-key]').forEach((button) => {
      button.addEventListener('click', async () => {
        const key = button.dataset.notificationKey || '';
        const page = button.dataset.targetPage || 'dashboard';
        try {
          if (key && !button.classList.contains('read')) {
            await api.post('notifications/read', { key });
            button.classList.remove('unread');
            button.classList.add('read');
          }
        } catch (e) {
          api.toast(e.message || 'Unable to mark notification as read.', true);
        }
        closeAll();
        if (page && api.loadPage) await api.loadPage(page);
        refresh(false);
      });
    });
    api?.icons();
    maybeDesktopNotify(rows, latest);
  }

  function maybeDesktopNotify(rows, data) {
    const preferences = data?.preferences || {};
    if (!preferences.desktop_enabled || data?.quiet_mode || !('Notification' in window) || Notification.permission !== 'granted') return;
    const unread = rows.filter((row) => !row.read);
    if (!unread.length) return;
    const storageKey = `ams_notification_seen_${window.AMS?.brandId || 0}_${window.AMS?.userId || 0}`;
    let seen = [];
    try { seen = JSON.parse(localStorage.getItem(storageKey) || '[]'); } catch (e) { seen = []; }
    const fresh = unread.find((row) => !seen.includes(row.key));
    if (!fresh) return;
    const notice = new Notification(fresh.title || 'Asset Management', {
      body: fresh.message || 'A new Asset Management update is available.',
      tag: fresh.key,
      renotify: false,
    });
    notice.onclick = () => {
      window.focus();
      if (fresh.target_page && api?.loadPage) api.loadPage(fresh.target_page);
      notice.close();
    };
    seen.unshift(fresh.key);
    localStorage.setItem(storageKey, JSON.stringify(seen.slice(0, 80)));
  }

  function schedule(seconds) {
    if (timer) clearInterval(timer);
    const interval = Math.max(60, Number(seconds || 60)) * 1000;
    timer = setInterval(() => refresh(false), interval);
  }

  async function refresh(showError = true) {
    if (!api) return;
    try {
      const data = await api.get('notifications?limit=20');
      render(data);
      schedule(data?.preferences?.refresh_interval_seconds || 60);
    } catch (e) {
      if (showError) api.toast(e.message || 'Unable to load notifications.', true);
      const list = document.getElementById('ams-notification-list');
      if (list) list.innerHTML = '<div class="ams-notification-empty"><span data-icon="cloud-off"></span><p>Notifications could not be loaded.</p></div>';
      api.icons();
    }
  }

  function bind() {
    const notificationTrigger = document.getElementById('ams-notification-trigger');
    const accountTrigger = document.getElementById('ams-account-trigger');
    if (notificationTrigger) {
      notificationTrigger.addEventListener('click', (event) => {
        event.stopPropagation();
        const panel = document.getElementById('ams-notification-panel');
        const open = !!panel?.hidden;
        closeAll(open ? 'notifications' : '');
        setOpen('ams-notification-panel', 'ams-notification-trigger', open);
        if (open) refresh(false);
      });
    }
    if (accountTrigger) {
      accountTrigger.addEventListener('click', (event) => {
        event.stopPropagation();
        const panel = document.getElementById('ams-account-panel');
        const open = !!panel?.hidden;
        closeAll(open ? 'account' : '');
        setOpen('ams-account-panel', 'ams-account-trigger', open);
      });
    }
    document.getElementById('ams-notification-read-all')?.addEventListener('click', async () => {
      try {
        await api.post('notifications/read-all', {});
        await refresh(false);
      } catch (e) {
        api.toast(e.message || 'Unable to mark all notifications as read.', true);
      }
    });
    document.addEventListener('click', (event) => {
      if (!event.target.closest('.ams-topbar-popover-wrap')) closeAll();
    });
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') closeAll();
    });
    document.addEventListener('ams:notification-settings-updated', () => refresh(false));
    document.addEventListener('ams:page-loaded', () => refresh(false));
  }

  function init(sharedApi) {
    api = sharedApi;
    if (!initialized) {
      initialized = true;
      bind();
    }
    refresh(false);
  }

  window.AMSNotifications = { init, refresh, closeAll };
})();
