/**
 * Enterprise Asset Management settings.
 * Personal appearance and notification preferences are user-scoped; SMTP is
 * restricted by the controller to Asset Management administrators.
 */
(function () {
  'use strict';

  const bool = (el) => !!el?.checked;
  const value = (id, fallback = '') => document.getElementById(id)?.value ?? fallback;
  const setValue = (id, val) => {
    const el = document.getElementById(id);
    if (el) el.value = val == null ? '' : String(val);
  };
  const setChecked = (id, val) => {
    const el = document.getElementById(id);
    if (el) el.checked = !!val;
  };

  function setState(id, text, mode = '') {
    const el = document.getElementById(id);
    if (!el) return;
    el.textContent = text;
    el.classList.remove('saving', 'saved', 'error');
    if (mode) el.classList.add(mode);
  }

  function wireTabs(api) {
    const root = document.getElementById('ams-settings-root');
    if (!root || root.dataset.tabsBound === '1') return;
    root.dataset.tabsBound = '1';
    root.querySelectorAll('[data-settings-tab]').forEach((button) => {
      button.addEventListener('click', () => {
        const tab = button.dataset.settingsTab;
        root.querySelectorAll('[data-settings-tab]').forEach((item) => item.classList.toggle('active', item === button));
        root.querySelectorAll('[data-settings-panel]').forEach((panel) => {
          const active = panel.dataset.settingsPanel === tab;
          panel.hidden = !active;
          panel.classList.toggle('active', active);
        });
        api.icons();
      });
    });
  }

  function syncThemeControls() {
    const theme = document.documentElement.getAttribute('data-ams-theme') === 'dark' ? 'dark' : 'light';
    const label = document.getElementById('ams-settings-theme-label');
    if (label) label.textContent = theme === 'dark' ? 'Dark' : 'Light';
    document.querySelectorAll('[data-theme-choice]').forEach((button) => {
      const active = button.dataset.themeChoice === theme;
      button.setAttribute('aria-checked', active ? 'true' : 'false');
    });
  }

  function setTheme(theme, api) {
    const next = theme === 'dark' ? 'dark' : 'light';
    document.documentElement.setAttribute('data-ams-theme', next);
    localStorage.setItem('ams_theme', next);
    syncThemeControls();
    api.icons();
    document.dispatchEvent(new CustomEvent('ams:theme-changed', { detail: { theme: next } }));
  }

  function wireTheme(api) {
    syncThemeControls();
    document.querySelectorAll('[data-theme-choice]').forEach((button) => {
      if (button.dataset.bound === '1') return;
      button.dataset.bound = '1';
      button.addEventListener('click', () => setTheme(button.dataset.themeChoice, api));
    });
  }

  function notificationPayload() {
    const categories = {};
    document.querySelectorAll('[data-notification-category]').forEach((el) => {
      categories[el.dataset.notificationCategory] = !!el.checked;
    });
    return {
      in_app_enabled: bool(document.getElementById('ams-notify-in-app')),
      show_badge: bool(document.getElementById('ams-notify-badge')),
      desktop_enabled: bool(document.getElementById('ams-notify-desktop')),
      priority_only: bool(document.getElementById('ams-notify-priority')),
      notify_own_actions: bool(document.getElementById('ams-notify-own-actions')),
      refresh_interval_seconds: Number(value('ams-notify-refresh', 60)),
      quiet_hours_enabled: bool(document.getElementById('ams-notify-quiet-enabled')),
      quiet_from: value('ams-notify-quiet-from', '20:00'),
      quiet_to: value('ams-notify-quiet-to', '08:00'),
      timezone: value('ams-notify-timezone', 'Asia/Kolkata'),
      categories,
    };
  }

  function fillNotifications(data) {
    if (!data) return;
    setChecked('ams-notify-in-app', data.in_app_enabled);
    setChecked('ams-notify-badge', data.show_badge);
    setChecked('ams-notify-desktop', data.desktop_enabled);
    setChecked('ams-notify-priority', data.priority_only);
    setChecked('ams-notify-own-actions', data.notify_own_actions);
    setChecked('ams-notify-quiet-enabled', data.quiet_hours_enabled);
    setValue('ams-notify-refresh', data.refresh_interval_seconds || 60);
    setValue('ams-notify-quiet-from', data.quiet_from || '20:00');
    setValue('ams-notify-quiet-to', data.quiet_to || '08:00');
    setValue('ams-notify-timezone', data.timezone || 'Asia/Kolkata');
    const categories = data.categories || {};
    document.querySelectorAll('[data-notification-category]').forEach((el) => {
      const key = el.dataset.notificationCategory;
      el.checked = categories[key] !== false;
    });
    syncQuietFields();
    setState('ams-notification-save-state', data.updated_at ? 'Saved' : 'Default', 'saved');
  }

  function syncQuietFields() {
    const enabled = bool(document.getElementById('ams-notify-quiet-enabled'));
    const fields = document.getElementById('ams-quiet-hours-fields');
    if (!fields) return;
    fields.querySelectorAll('input,select').forEach((el) => { el.disabled = !enabled; });
    fields.classList.toggle('disabled', !enabled);
  }

  async function requestDesktopPermission(api) {
    if (!bool(document.getElementById('ams-notify-desktop'))) return true;
    if (!('Notification' in window)) {
      setChecked('ams-notify-desktop', false);
      api.toast('Desktop notifications are not supported by this browser.', true);
      return false;
    }
    if (Notification.permission === 'granted') return true;
    const result = await Notification.requestPermission();
    if (result !== 'granted') {
      setChecked('ams-notify-desktop', false);
      api.toast('Desktop notification permission was not granted.', true);
      return false;
    }
    return true;
  }

  async function initNotifications(api) {
    const form = document.getElementById('ams-notification-settings-form');
    if (!form) return;
    setState('ams-notification-save-state', 'Loading', 'saving');
    try {
      fillNotifications(await api.get('admin/settings/notifications'));
    } catch (e) {
      setState('ams-notification-save-state', 'Load failed', 'error');
      api.toast(e.message || 'Unable to load notification settings.', true);
    }

    if (form.dataset.bound !== '1') {
      form.dataset.bound = '1';
      document.getElementById('ams-notify-quiet-enabled')?.addEventListener('change', syncQuietFields);
      form.addEventListener('change', () => setState('ams-notification-save-state', 'Unsaved'));
      form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = document.getElementById('ams-notification-save');
        setState('ams-notification-save-state', 'Saving', 'saving');
        if (button) button.disabled = true;
        try {
          await requestDesktopPermission(api);
          const data = await api.post('admin/settings/notifications', notificationPayload());
          fillNotifications(data);
          api.toast('Notification preferences saved.');
          document.dispatchEvent(new CustomEvent('ams:notification-settings-updated', { detail: data }));
        } catch (e) {
          setState('ams-notification-save-state', 'Save failed', 'error');
          api.toast(e.message || 'Unable to save notification settings.', true);
        } finally {
          if (button) button.disabled = false;
        }
      });
    }
  }

  function emailPayload() {
    return {
      from_name: value('ams-email-from-name'),
      from_email: value('ams-email-from-email'),
      smtp_host: value('ams-email-smtp-host'),
      smtp_port: Number(value('ams-email-smtp-port', 587)),
      smtp_crypto: value('ams-email-smtp-crypto', 'tls'),
      smtp_user: value('ams-email-smtp-user'),
      smtp_pass: value('ams-email-smtp-pass'),
      public_base_url: value('ams-email-public-base-url'),
    };
  }

  function fillEmailForm(data) {
    if (!data) return;
    setValue('ams-email-from-name', data.from_name || '');
    setValue('ams-email-from-email', data.from_email || '');
    setValue('ams-email-smtp-host', data.smtp_host || '');
    setValue('ams-email-smtp-port', data.smtp_port || 587);
    setValue('ams-email-smtp-crypto', data.smtp_crypto == null ? 'tls' : data.smtp_crypto);
    setValue('ams-email-smtp-user', data.smtp_user || '');
    setValue('ams-email-public-base-url', data.public_base_url || '');
    setValue('ams-email-smtp-pass', '');
    const hint = document.getElementById('ams-email-pass-hint');
    if (hint) {
      const copy = hint.querySelector('span:last-child');
      if (copy) copy.textContent = data.smtp_pass_set
        ? 'A password is stored. Leave the field blank to keep it, or enter a replacement.'
        : 'Use an application-specific password where supported.';
    }
    const testTo = document.getElementById('ams-email-test-to');
    if (testTo && !testTo.value) testTo.value = data.from_email || data.smtp_user || '';
    setState('ams-email-save-state', data.has_saved_row ? 'Configured' : 'Using defaults', 'saved');
  }

  function syncSenderUser() {
    const from = document.getElementById('ams-email-from-email');
    const user = document.getElementById('ams-email-smtp-user');
    if (!from || !user || from.dataset.syncBound === '1') return;
    from.dataset.syncBound = '1';
    from.addEventListener('blur', () => { if (from.value.trim() && !user.value.trim()) user.value = from.value.trim(); });
    user.addEventListener('blur', () => { if (user.value.trim() && !from.value.trim()) from.value = user.value.trim(); });
  }

  async function initEmail(api) {
    const root = document.getElementById('ams-settings-root');
    const form = document.getElementById('ams-email-settings-form');
    if (!root || root.dataset.amsCanEmail !== '1' || !form) return;
    setState('ams-email-save-state', 'Checking', 'saving');
    try {
      fillEmailForm(await api.get('admin/settings/email'));
    } catch (e) {
      setState('ams-email-save-state', 'Load failed', 'error');
      api.toast(e.message || 'Unable to load email settings.', true);
    }
    syncSenderUser();

    if (form.dataset.bound !== '1') {
      form.dataset.bound = '1';
      form.addEventListener('change', () => setState('ams-email-save-state', 'Unsaved'));
      form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = document.getElementById('ams-email-save-btn');
        if (button) button.disabled = true;
        setState('ams-email-save-state', 'Saving', 'saving');
        try {
          fillEmailForm(await api.post('admin/settings/email', emailPayload()));
          api.toast('Email delivery settings saved.');
        } catch (e) {
          setState('ams-email-save-state', 'Save failed', 'error');
          api.toast(e.message || 'Unable to save email settings.', true);
        } finally {
          if (button) button.disabled = false;
        }
      });

      document.getElementById('ams-email-test-btn')?.addEventListener('click', async () => {
        const button = document.getElementById('ams-email-test-btn');
        if (button) button.disabled = true;
        setState('ams-email-save-state', 'Testing', 'saving');
        try {
          await api.post('admin/settings/email/test', { ...emailPayload(), test_email_to: value('ams-email-test-to') });
          fillEmailForm(await api.get('admin/settings/email'));
          api.toast('Test email sent successfully.');
        } catch (e) {
          setState('ams-email-save-state', 'Test failed', 'error');
          api.toast(e.message || 'Test email failed.', true);
        } finally {
          if (button) button.disabled = false;
        }
      });
    }
  }

  function applyShellBranding(data) {
    if (!data) return;
    const company = String(data.company_name || '').trim();
    const logoUrl = String(data.logo_url || '').trim();
    const product = String(data.product_title || 'Asset Management System').trim() || 'Asset Management System';
    if (window.AMS) {
      window.AMS.companyName = company;
      window.AMS.logoUrl = logoUrl;
      window.AMS.productTitle = product;
    }
    const companyEl = document.getElementById('ams-sidebar-company');
    if (companyEl && company) companyEl.textContent = company;
    const productEl = document.getElementById('ams-sidebar-product');
    if (productEl) productEl.textContent = product;
    const accountCompany = document.getElementById('ams-account-company');
    if (accountCompany && company) accountCompany.textContent = company;
    const brand = document.querySelector('.ams-brand');
    if (brand && company) brand.setAttribute('aria-label', company);
    document.title = product;

    const logoWrap = document.querySelector('.ams-logo');
    if (!logoWrap) return;
    if (logoUrl) {
      logoWrap.classList.add('has-image');
      let img = document.getElementById('ams-sidebar-logo-img');
      const icon = document.getElementById('ams-sidebar-logo-icon');
      if (icon) icon.remove();
      if (!img) {
        img = document.createElement('img');
        img.id = 'ams-sidebar-logo-img';
        img.alt = '';
        logoWrap.appendChild(img);
      }
      img.src = logoUrl + (logoUrl.indexOf('?') >= 0 ? '&' : '?') + 't=' + Date.now();
    } else {
      logoWrap.classList.remove('has-image');
      const img = document.getElementById('ams-sidebar-logo-img');
      if (img) img.remove();
      if (!document.getElementById('ams-sidebar-logo-icon')) {
        const icon = document.createElement('span');
        icon.id = 'ams-sidebar-logo-icon';
        icon.setAttribute('data-icon', 'boxes');
        logoWrap.appendChild(icon);
      }
    }
  }

  function fillBrandingForm(data) {
    setValue('ams-branding-company-name', data.company_name || '');
    setChecked('ams-branding-remove-logo', false);
    const file = document.getElementById('ams-branding-logo-file');
    if (file) file.value = '';
    const img = document.getElementById('ams-branding-logo-img');
    const fallback = document.getElementById('ams-branding-logo-fallback');
    const logoUrl = String(data.logo_url || '').trim();
    if (img) {
      if (logoUrl) {
        img.src = logoUrl;
        img.hidden = false;
        if (fallback) fallback.hidden = true;
      } else {
        img.removeAttribute('src');
        img.hidden = true;
        if (fallback) fallback.hidden = false;
      }
    }
    setState('ams-branding-save-state', data.has_saved_row ? 'Configured' : 'Using defaults', 'saved');
  }

  async function initBranding(api) {
    const root = document.getElementById('ams-settings-root');
    const form = document.getElementById('ams-branding-settings-form');
    if (!root || root.dataset.amsCanBranding !== '1' || !form) return;
    setState('ams-branding-save-state', 'Checking', 'saving');
    try {
      fillBrandingForm(await api.get('admin/settings/branding'));
    } catch (e) {
      setState('ams-branding-save-state', 'Load failed', 'error');
      api.toast(e.message || 'Unable to load branding settings.', true);
    }

    if (form.dataset.bound !== '1') {
      form.dataset.bound = '1';
      form.addEventListener('change', () => setState('ams-branding-save-state', 'Unsaved'));
      form.addEventListener('input', () => setState('ams-branding-save-state', 'Unsaved'));
      document.getElementById('ams-branding-logo-file')?.addEventListener('change', (event) => {
        const picked = event.target.files && event.target.files[0];
        const img = document.getElementById('ams-branding-logo-img');
        const fallback = document.getElementById('ams-branding-logo-fallback');
        if (!picked || !img) return;
        img.src = URL.createObjectURL(picked);
        img.hidden = false;
        if (fallback) fallback.hidden = true;
        setChecked('ams-branding-remove-logo', false);
        setState('ams-branding-save-state', 'Unsaved');
      });
      form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = document.getElementById('ams-branding-save-btn');
        if (button) button.disabled = true;
        setState('ams-branding-save-state', 'Saving', 'saving');
        try {
          const fd = new FormData();
          fd.append('company_name', value('ams-branding-company-name'));
          fd.append('remove_logo', bool(document.getElementById('ams-branding-remove-logo')) ? '1' : '0');
          const fileInput = document.getElementById('ams-branding-logo-file');
          if (fileInput && fileInput.files && fileInput.files[0] && !bool(document.getElementById('ams-branding-remove-logo'))) {
            fd.append('logo', fileInput.files[0]);
          }
          const data = await api.postForm('admin/settings/branding', fd);
          fillBrandingForm(data);
          applyShellBranding(data);
          api.icons();
          api.toast('Branding settings saved.');
        } catch (e) {
          setState('ams-branding-save-state', 'Save failed', 'error');
          api.toast(e.message || 'Unable to save branding settings.', true);
        } finally {
          if (button) button.disabled = false;
        }
      });
    }
  }

  async function initIntegrationHealth(api) {
    const root = document.getElementById('ams-integration-health');
    if (!root) return;

    const escHtml = (v) => String(v == null ? '' : v).replace(/[&<>'"]/g, (c) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;',
    }[c]));

    const rowsFrom = (payload) => ([
      { key: 'finance', icon: 'landmark', row: payload && payload.finance },
      { key: 'hrms', icon: 'users', row: payload && payload.hrms },
      { key: 'asset_master', icon: 'tag', row: payload && payload.asset_master },
    ].filter((item) => item.row));

    const render = (payload) => {
      const items = rowsFrom(payload);
      if (!items.length) {
        root.innerHTML = '<div class="ams-integration-row is-error"><span class="ams-integration-icon" data-icon="circle-alert"></span><div><strong>Unable to load</strong><small>Integration health is unavailable.</small></div></div>';
        setState('ams-integration-health-state', 'Unavailable', 'error');
        api.icons();
        return;
      }
      root.innerHTML = items.map(({ icon, row }) => {
        const state = String(row.state || '').toLowerCase();
        const tone = state === 'available' ? 'available' : (state === 'unavailable' ? 'unavailable' : 'error');
        const chip = tone === 'available' ? 'success' : (tone === 'unavailable' ? 'warning' : 'danger');
        return `<div class="ams-integration-row is-${tone}">
          <span class="ams-integration-icon" data-icon="${icon}"></span>
          <div><strong>${escHtml(row.label || 'Module')}</strong><small>${escHtml(row.message || '')}</small></div>
          <span class="ams-integration-state ams-chip ${chip}">${escHtml(row.status_label || state || 'Unknown')}</span>
        </div>`;
      }).join('');
      setState('ams-integration-health-state', 'Up to date', 'saved');
      api.icons();
    };

    const load = async () => {
      setState('ams-integration-health-state', 'Checking', 'saving');
      try {
        render(await api.get('admin/settings/integration-health'));
      } catch (e) {
        root.innerHTML = `<div class="ams-integration-row is-error"><span class="ams-integration-icon" data-icon="circle-alert"></span><div><strong>Load failed</strong><small>${escHtml(e.message || 'Unable to read integration health.')}</small></div></div>`;
        setState('ams-integration-health-state', 'Load failed', 'error');
        api.icons();
      }
    };

    const refresh = document.getElementById('ams-integration-refresh');
    if (refresh && refresh.dataset.bound !== '1') {
      refresh.dataset.bound = '1';
      refresh.addEventListener('click', () => { load().catch(() => {}); });
    }
    await load();
  }

  async function init(api) {
    if (!document.getElementById('ams-settings-root')) return;
    wireTabs(api);
    wireTheme(api);
    await Promise.all([initNotifications(api), initBranding(api), initEmail(api), initIntegrationHealth(api)]);
    api.icons();
  }

  document.addEventListener('ams:theme-changed', syncThemeControls);
  window.AMSSettings = { init, syncThemeControls, applyShellBranding };
})();
