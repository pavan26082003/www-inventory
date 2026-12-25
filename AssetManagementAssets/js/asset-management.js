/**
 * AMS shell — navigation + shared API helpers + page hydrate hooks.
 */
(function () {
  'use strict';

  const cfg = window.AMS || {};
  const content = document.getElementById('ams-content');
  let navGeneration = 0;

  function annotateResponsiveTables(scope) {
    (scope || document).querySelectorAll('table').forEach((table) => {
      const headings = Array.from(table.querySelectorAll('thead th')).map((cell) => cell.textContent.trim());
      if (!headings.length) return;
      table.querySelectorAll('tbody tr').forEach((row) => {
        Array.from(row.children).forEach((cell, index) => {
          if (cell.tagName !== 'TD' || cell.hasAttribute('colspan')) return;
          if (!cell.hasAttribute('data-label')) cell.setAttribute('data-label', headings[index] || 'Details');
        });
      });
    });
  }
  const labels = {
    dashboard: 'Dashboard',
    'request-assets': 'Request Assets',
    'team-requests': 'Team Requests',
    'my-assets': 'My Assets',
    'transfer-request': 'Transfer Request',
    'return-request': 'Return Request',
    'renewal-and-repairs': 'Repairs & Renewals',
    repairs: 'Repairs & Renewals',
    renewals: 'Repairs & Renewals',
    'admin-repairs': 'Repairs & Renewals',
    'maintenance-repair': 'Repairs & Renewals',
    'damage-loss': cfg.isStaff ? 'Damage & Loss' : 'Incidents',
    incidents: 'Incidents',
    'exit-clearance': 'Exit Clearance',
    settings: 'Settings',
    'asset-requests': 'Asset Requests',
    'finance-requests': 'Finance Requests',
    procurement: 'Procurement',
    assignments: 'Asset Assignment',
    'asset-registration': 'Asset Registration',
    tracking: 'Asset Tracking',
    transfers: 'Transfers',
    'returns-recovery': 'Returns & Recovery',
    disposal: 'Disposal',
    audits: 'Asset Audits',
    maintenance: 'Maintenance',
  };

  /** Nav slug → active sidebar button (procurement tabs share one nav item). */
  const navSlug = (page) => {
    if (String(page || '').startsWith('procurement')) return 'procurement';
    if (page === 'damage-loss') return cfg.isStaff ? 'damage-loss' : 'incidents';
    return page;
  };

  const esc = (v) => String(v ?? '').replace(/[&<>'"]/g, (c) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;',
  }[c]));

  function withAuth(u) {
    // Always resolve against the browsing origin so site_url()/baseURL host drift
    // (localhost vs 127.0.0.1, http vs https) cannot turn same-app fetches into CORS failures.
    const x = new URL(String(u || ''), location.href);
    const origin = new URL(location.origin);
    x.protocol = origin.protocol;
    x.host = origin.host;
    const raw = (x.search || '').replace(/^\?/, '');
    const params = new URLSearchParams();
    let route = '';
    const secondQ = raw.indexOf('?');
    const looksLikeRoute = raw.includes('/') && (secondQ !== -1 || !raw.includes('=') || raw.split('&')[0].includes('/'));
    if (looksLikeRoute) {
      let routePart = secondQ === -1 ? raw : raw.slice(0, secondQ);
      let extra = secondQ === -1 ? '' : raw.slice(secondQ + 1);
      const amp = routePart.indexOf('&');
      if (amp !== -1) {
        extra = routePart.slice(amp + 1) + (extra ? '&' + extra : '');
        routePart = routePart.slice(0, amp);
      }
      route = routePart;
      new URLSearchParams(extra).forEach((v, k) => { if (k) params.set(k, v); });
    } else {
      new URLSearchParams(raw).forEach((v, k) => params.set(k, v));
    }
    if (cfg.userId) params.set('user_id', String(cfg.userId));
    if (cfg.brandId) params.set('brand_id', String(cfg.brandId));
    const extra = params.toString();
    x.search = route
      ? ('?' + route + (extra ? '&' + extra : ''))
      : (extra ? '?' + extra : '');
    return x.toString();
  }

  function rewriteAmsPageUrl(page) {
    const slug = encodeURIComponent(page);
    const loc = new URL(location.href);
    const marker = '/page/';
    const pathIdx = loc.pathname.lastIndexOf(marker);
    if (pathIdx !== -1) {
      loc.pathname = loc.pathname.slice(0, pathIdx + marker.length) + slug;
      loc.search = '';
      loc.hash = '';
      return withAuth(loc.toString());
    }
    const rawQs = (loc.search || '').replace(/^\?/, '');
    const qIdx = rawQs.indexOf(marker);
    if (qIdx !== -1) {
      const before = rawQs.slice(0, qIdx + marker.length);
      loc.search = '?' + before + slug;
      loc.hash = '';
      return withAuth(loc.origin + loc.pathname + loc.search);
    }
    return null;
  }

  function pageFetchUrl(page) {
    const rewritten = rewriteAmsPageUrl(page);
    if (rewritten) return rewritten;
    const slug = encodeURIComponent(page);
    const base = String(cfg.pageUrl || '').replace(/\/+$/, '');
    return withAuth(`${base}/${slug}`);
  }

  function canonicalPageUrl(page) {
    const rewritten = rewriteAmsPageUrl(page);
    if (rewritten) return rewritten;
    const base = String(cfg.adminUrl || '').replace(/\/+$/, '');
    return withAuth(`${base}/page/${encodeURIComponent(page)}`);
  }

  function csrfUpdate(j) {
    if (j && j.meta) {
      cfg.csrfName = j.meta.csrf_name || cfg.csrfName;
      cfg.csrfHash = j.meta.csrf_hash || cfg.csrfHash;
    }
  }

  async function request(path, options = {}) {
    const clean = String(path || '').replace(/^\//, '');
    const url = withAuth(`${cfg.api}/${clean}`);
    const o = {
      credentials: 'same-origin',
      headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      ...options,
    };
    if (o.body && typeof o.body !== 'string') {
      const body = { ...o.body };
      if (cfg.userId) body.user_id = cfg.userId;
      if (cfg.brandId) body.brand_id = cfg.brandId;
      if (cfg.csrfName) body[cfg.csrfName] = cfg.csrfHash;
      o.headers['Content-Type'] = 'application/json';
      o.body = JSON.stringify(body);
    }
    const r = await fetch(url, o);
    const text = await r.text();
    let j;
    try {
      j = JSON.parse(text);
    } catch (e) {
      j = { success: false, message: text && text.includes('<') ? 'API returned HTML instead of JSON.' : 'Invalid server response.' };
    }
    csrfUpdate(j);
    if (!r.ok || !j.success) {
      const err = new Error(j.message || `Request failed (${r.status})`);
      err.data = j.data || null;
      err.status = r.status;
      throw err;
    }
    return j.data;
  }

  const get = (p) => request(p);
  const post = (p, b = {}) => request(p, { method: 'POST', body: b });

  async function postForm(path, formData) {
    const clean = String(path || '').replace(/^\//, '');
    const url = withAuth(`${cfg.api}/${clean}`);
    if (cfg.csrfName && formData && !formData.has(cfg.csrfName)) {
      formData.append(cfg.csrfName, cfg.csrfHash);
    }
    const r = await fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body: formData,
    });
    const text = await r.text();
    let j;
    try {
      j = JSON.parse(text);
    } catch (e) {
      j = { success: false, message: 'Invalid server response.' };
    }
    csrfUpdate(j);
    if (!r.ok || !j.success) {
      throw new Error(j.message || `Upload failed (${r.status})`);
    }
    return j.data;
  }

  function prefersReducedMotion() {
    try {
      return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    } catch (e) {
      return false;
    }
  }

  function playPageEnter() {
    if (!content || prefersReducedMotion()) return;
    content.classList.remove('ams-page-enter');
    // Force reflow so the enter animation can replay on SPA navigations.
    void content.offsetWidth;
    content.classList.add('ams-page-enter');
  }

  function setButtonBusy(button, busy, label) {
    if (!button) return;
    if (busy) {
      if (!button.dataset.amsBusyHtml) button.dataset.amsBusyHtml = button.innerHTML;
      button.classList.add('is-busy');
      button.disabled = true;
      button.setAttribute('aria-busy', 'true');
      const text = label || button.textContent.trim() || 'Working…';
      button.innerHTML = '<span class="ams-btn-spinner" aria-hidden="true"></span><span>' + esc(text) + '</span>';
      return;
    }
    button.classList.remove('is-busy');
    button.disabled = false;
    button.removeAttribute('aria-busy');
    if (button.dataset.amsBusyHtml) {
      button.innerHTML = button.dataset.amsBusyHtml;
      delete button.dataset.amsBusyHtml;
      icons();
    }
  }

  function countUp(el, target, opts) {
    if (!el) return;
    const end = Number(target);
    if (!Number.isFinite(end)) {
      el.textContent = String(target == null ? '0' : target);
      return;
    }
    if (prefersReducedMotion()) {
      el.textContent = end.toLocaleString();
      return;
    }
    const duration = Math.max(400, Math.min(650, (opts && opts.duration) || 520));
    const start = performance.now();
    const from = 0;
    function frame(now) {
      const t = Math.min(1, (now - start) / duration);
      const eased = 1 - Math.pow(1 - t, 3);
      const value = Math.round(from + (end - from) * eased);
      el.textContent = value.toLocaleString();
      if (t < 1) requestAnimationFrame(frame);
      else el.textContent = end.toLocaleString();
    }
    requestAnimationFrame(frame);
  }

  function toast(message, error = false, opts = {}) {
    let msg = String(message == null ? '' : message);
    if (/Cannot set properties of null\s*\(setting ['"][^'"]+['"]\)/i.test(msg)) {
      try { console.error('[AMS] suppressed DOM null write:', msg); } catch (e) {}
      msg = 'The page changed before that action finished. Please try again.';
    }
    if (/Navigation cancelled|AMS_NAV_ABORT/i.test(msg)) {
      return;
    }
    const el = document.createElement('div');
    el.className = 'ams-toast' + (error ? ' error' : '') + (opts.long ? ' long' : '');
    if (opts.title) {
      const strong = document.createElement('strong');
      strong.textContent = opts.title;
      const span = document.createElement('span');
      span.textContent = msg;
      el.appendChild(strong);
      el.appendChild(span);
    } else {
      el.textContent = msg;
    }
    document.getElementById('ams-toasts')?.appendChild(el);
    const life = opts.duration || (error ? 8000 : 4500);
    setTimeout(() => {
      el.classList.add('is-leaving');
      setTimeout(() => el.remove(), prefersReducedMotion() ? 0 : 140);
    }, life);
  }

  function icons() {
    if (!window.lucide) return;
    try {
      // Existing AMS views intentionally use data-icon. Lucide expects data-lucide.
      // Bridge the attributes centrally so every current page gets its icons
      // without rewriting workflow templates.
      document.querySelectorAll('[data-icon]').forEach((el) => {
        const name = el.getAttribute('data-icon');
        if (name) el.setAttribute('data-lucide', name);
      });
      window.lucide.createIcons({ attrs: { 'aria-hidden': 'true' } });
    } catch (e) {
      try { console.error('[AMS] icons()', e); } catch (err) {}
    }
  }

  function pageLabel(page) {
    return labels[page] || String(page || '').replace(/-/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
  }

  function setActiveNav(page) {
    const navPage = navSlug(page);
    document.querySelectorAll('.ams-nav [data-page]').forEach((b) => {
      b.classList.toggle('active', b.dataset.page === navPage);
    });
    document.querySelectorAll('.ams-nav-section').forEach((section) => {
      const hasActive = !!section.querySelector('[data-page="' + navPage.replace(/"/g, '') + '"]');
      section.classList.toggle('has-active', hasActive);
    });
    document.querySelectorAll('.ams-nav [data-page]').forEach((b) => {
      if (b.dataset.page === navPage) b.setAttribute('aria-current', 'page');
      else b.removeAttribute('aria-current');
    });
    const title = document.getElementById('ams-current-page');
    if (title) title.textContent = pageLabel(page);
    const activeBtn = document.querySelector('.ams-nav [data-page].active');
    if (activeBtn && typeof activeBtn.scrollIntoView === 'function') {
      try {
        activeBtn.scrollIntoView({
          block: 'nearest',
          inline: 'nearest',
          behavior: prefersReducedMotion() ? 'auto' : 'smooth',
        });
      } catch (e) {
        activeBtn.scrollIntoView(false);
      }
    }
  }

  function wireNav() {
    document.querySelectorAll('.ams-nav [data-page]').forEach((btn) => {
      btn.onclick = () => loadPage(btn.dataset.page);
    });
    // Hub / tracking pages inject data-page buttons after load — use delegation.
    if (!document.documentElement.dataset.amsContentNavBound) {
      document.documentElement.dataset.amsContentNavBound = '1';
      document.addEventListener('click', (event) => {
        const btn = event.target.closest('[data-page]');
        if (!btn || btn.tagName === 'A' || btn.closest('.ams-nav')) return;
        const page = btn.dataset.page;
        if (!page) return;
        event.preventDefault();
        const dialog = document.getElementById('ams-request-status-dialog');
        if (dialog && typeof dialog.close === 'function' && dialog.open) {
          dialog.close();
        }
        document.documentElement.classList.remove('ams-modal-open');
        document.body.classList.remove('ams-modal-open');
        loadPage(page);
      });
    }
  }

  function sharedApi() {
    return {
      get,
      post,
      postForm,
      toast,
      icons,
      loadPage,
      cfg,
      authUrl: withAuth,
      prefersReducedMotion,
      setButtonBusy,
      countUp,
    };
  }

  const opsPages = [
    'exit-clearance',
  ];

  const renewalRepairPages = [
    'renewal-and-repairs', 'repairs', 'renewals', 'maintenance-repair', 'admin-repairs',
  ];

  const loadedScripts = Object.create(null);

  function loadScriptOnce(src) {
    const key = String(src || '');
    if (!key) return Promise.resolve();
    if (loadedScripts[key]) return loadedScripts[key];
    loadedScripts[key] = new Promise((resolve, reject) => {
      const s = document.createElement('script');
      s.src = key;
      s.async = true;
      s.dataset.amsLoaded = '1';
      s.onload = () => resolve();
      s.onerror = () => reject(new Error('Failed to load page module.'));
      document.head.appendChild(s);
    });
    return loadedScripts[key];
  }

  async function ensurePageModules(page) {
    const map = (window.AMS && window.AMS.pageModules) || {};
    let key = page;
    if (renewalRepairPages.includes(page)) key = 'renewal-and-repairs';
    if (page === 'incidents') key = 'damage-loss';
    const list = map[key] || map[page] || [];
    for (let i = 0; i < list.length; i += 1) {
      await loadScriptOnce(list[i]);
    }
  }

  async function hydrate(page) {
    const gen = navGeneration;
    const isStale = () => gen !== navGeneration || (content && content.dataset.activePage !== page);
    await ensurePageModules(page);
    if (isStale()) return;
    const baseApi = sharedApi();
    const api = {
      get: async (path) => {
        const data = await baseApi.get(path);
        if (isStale()) {
          const err = new Error('Navigation cancelled');
          err.amsNavAbort = true;
          throw err;
        }
        return data;
      },
      post: async (path, body) => {
        const data = await baseApi.post(path, body);
        if (isStale()) {
          const err = new Error('Navigation cancelled');
          err.amsNavAbort = true;
          throw err;
        }
        return data;
      },
      postForm: async (path, formData) => {
        const data = await baseApi.postForm(path, formData);
        if (isStale()) {
          const err = new Error('Navigation cancelled');
          err.amsNavAbort = true;
          throw err;
        }
        return data;
      },
      toast: (message, error, opts) => {
        if (isStale()) return;
        return baseApi.toast(message, error, opts);
      },
      icons: baseApi.icons,
      loadPage: baseApi.loadPage,
      cfg: baseApi.cfg,
      authUrl: baseApi.authUrl,
      prefersReducedMotion: baseApi.prefersReducedMotion,
      setButtonBusy: baseApi.setButtonBusy,
      countUp: baseApi.countUp,
    };
    if (page === 'dashboard') {
      // Per-page dashboard controllers (admin-dashboard.js / staff-dashboard.js).
      if (cfg.isStaff && window.AMSStaffDashboard) return window.AMSStaffDashboard.init(api);
      if (!cfg.isStaff && window.AMSAdminDashboard) return window.AMSAdminDashboard.init(api);
      if (window.AMSDashboard) return window.AMSDashboard.init(api); // legacy fallback
      return;
    }
    if (page === 'my-assets' && window.AMSMyAssets) {
      return window.AMSMyAssets.init(api);
    }
    if (page === 'transfer-request' && window.AMSTransfers) {
      return window.AMSTransfers.init(api);
    }
    if ((page === 'return-request' || page === 'returns-recovery') && window.AMSReturns) {
      return window.AMSReturns.init(api);
    }
    if (renewalRepairPages.includes(page)) {
      if (window.AMSOps) await window.AMSOps.init(api);
      if (isStale()) return;
      if (window.AMSLifecycle) await window.AMSLifecycle.init(api);
      if (isStale()) return;
      if (window.AMSRepairsRenewals) await window.AMSRepairsRenewals.init(api);
      if (isStale()) return;
      api.icons();
      return;
    }
    if (page === 'audits' && window.AMSAudits) {
      return window.AMSAudits.init(api);
    }
    if ((page === 'damage-loss' || page === 'incidents') && window.AMSIncidents) {
      return window.AMSIncidents.init(api);
    }
    if (page === 'disposal' && window.AMSDisposal) {
      return window.AMSDisposal.init(api);
    }
    if (opsPages.includes(page) && window.AMSOps) {
      return window.AMSOps.init(api);
    }
    if (page === 'asset-registration' && window.AMSAssetRegistration) {
      return window.AMSAssetRegistration.init(api);
    }
    if (page === 'settings' && window.AMSSettings) {
      return window.AMSSettings.init(api);
    }
    if (page === 'request-assets' && window.AMSRequestAssets) {
      return window.AMSRequestAssets.init(api);
    }
    if (page === 'team-requests' && window.AMSTeamRequests) {
      return window.AMSTeamRequests.init(api);
    }
    if (page === 'asset-requests' && window.AMSAssetRequests) {
      return window.AMSAssetRequests.init(api);
    }
    if (page === 'procurement' && window.AMSProcurement) {
      return window.AMSProcurement.init(api);
    }
    if (page === 'finance-requests' && window.AMSRequestTracking) {
      return window.AMSRequestTracking.init(api);
    }
    if (page === 'maintenance' && window.AMSMaintCycles) {
      return window.AMSMaintCycles.init(api);
    }
    if (page === 'tracking' && window.AMSAssetTracking) {
      return window.AMSAssetTracking.init(api);
    }
    if (page === 'assignments' && window.AMSAssignments) {
      return window.AMSAssignments.init(api);
    }
    if (page === 'transfers' && window.AMSTransfers) {
      return window.AMSTransfers.init(api);
    }
  }

  // Delegated safety net for SPA-loaded request buttons. The page content is
  // injected after initial DOMContentLoaded, so this ensures the primary
  // Request Asset action cannot become inert if a page-specific initializer
  // exits early because an API request failed.
  document.addEventListener('click', (event) => {
    const trigger = event.target.closest('#ams-admin-request-asset, #ams-open-request');
    if (!trigger) return;

    // A page module already bound this button; let its handler run normally.
    if (trigger.dataset.amsRequestBound === '1' || trigger.dataset.requestBound === '1') return;

    event.preventDefault();
    const api = sharedApi();

    if (window.AMSRequestAssets && typeof window.AMSRequestAssets.openCreate === 'function') {
      window.AMSRequestAssets.openCreate(api, async () => {
        const active = content?.dataset.activePage || '';
        if (active === 'asset-requests' && window.AMSAssetRequests) {
          await window.AMSAssetRequests.init(api);
        }
      }).catch((e) => toast(e.message || 'Unable to open asset request form.', true));
      return;
    }

    const dialog = document.getElementById('ams-request-dialog');
    if (dialog) {
      if (typeof dialog.showModal === 'function') dialog.showModal();
      else dialog.setAttribute('open', 'open');
    } else {
      toast('Asset request form is not available on this page.', true);
    }
  });

  const desktopSidebarQuery = window.matchMedia('(min-width: 1025px)');

  function syncBodyNavigationState(open) {
    document.documentElement.classList.toggle('ams-nav-open', !!open);
    document.body.classList.toggle('ams-nav-open', !!open);
  }

  let sidebarFocusReturn = null;

  function closeSidebar() {
    const sidebar = document.getElementById('ams-sidebar');
    const menu = document.getElementById('ams-menu');
    if (sidebar) sidebar.classList.remove('open');
    if (menu) menu.setAttribute('aria-expanded', 'false');
    syncBodyNavigationState(false);
    if (sidebarFocusReturn && typeof sidebarFocusReturn.focus === 'function') {
      try { sidebarFocusReturn.focus(); } catch (e) {}
    }
    sidebarFocusReturn = null;
  }

  function toggleSidebar() {
    if (desktopSidebarQuery.matches) {
      const app = document.querySelector('.ams-app');
      const collapsed = !!(app && app.classList.contains('ams-sidebar-collapsed'));
      setSidebarCollapsed(!collapsed);
      return;
    }
    const sidebar = document.getElementById('ams-sidebar');
    const menu = document.getElementById('ams-menu');
    if (!sidebar) return;
    const open = !sidebar.classList.contains('open');
    if (open) sidebarFocusReturn = document.activeElement;
    sidebar.classList.toggle('open', open);
    if (menu) menu.setAttribute('aria-expanded', open ? 'true' : 'false');
    syncBodyNavigationState(open);
    if (open) {
      const firstNav = sidebar.querySelector('.ams-nav [data-page], .ams-sidebar-close');
      if (firstNav && typeof firstNav.focus === 'function') {
        try { firstNav.focus(); } catch (e) {}
      }
    } else if (sidebarFocusReturn && typeof sidebarFocusReturn.focus === 'function') {
      try { sidebarFocusReturn.focus(); } catch (e) {}
      sidebarFocusReturn = null;
    }
  }

  function setSidebarCollapsed(collapsed, persist = true) {
    const app = document.querySelector('.ams-app');
    const control = document.getElementById('ams-sidebar-collapse');
    const menu = document.getElementById('ams-menu');
    if (!app) return;
    const shouldCollapse = desktopSidebarQuery.matches && !!collapsed;
    app.classList.toggle('ams-sidebar-collapsed', shouldCollapse);
    if (menu && desktopSidebarQuery.matches) {
      menu.setAttribute('aria-expanded', shouldCollapse ? 'false' : 'true');
      menu.setAttribute('aria-label', shouldCollapse ? 'Open navigation' : 'Navigation open');
      menu.setAttribute('title', shouldCollapse ? 'Open sidebar' : 'Navigation');
    }
    if (control) {
      control.setAttribute('aria-pressed', shouldCollapse ? 'true' : 'false');
      control.setAttribute('aria-label', shouldCollapse ? 'Expand navigation' : 'Collapse navigation');
      control.setAttribute('title', shouldCollapse ? 'Expand sidebar' : 'Collapse sidebar');
      const icon = control.querySelector('[data-icon], [data-lucide]');
      if (icon) {
        icon.setAttribute('data-icon', shouldCollapse ? 'panel-left-open' : 'panel-left-close');
        icon.setAttribute('data-lucide', shouldCollapse ? 'panel-left-open' : 'panel-left-close');
      }
    }
    document.querySelectorAll('.ams-nav [data-page]').forEach((btn) => {
      const text = btn.querySelector('.ams-nav-text');
      if (text) btn.setAttribute('title', shouldCollapse ? text.textContent.trim() : '');
    });
    if (persist) {
      try { localStorage.setItem('ams_sidebar_collapsed', shouldCollapse ? '1' : '0'); } catch (e) {}
    }
    icons();
  }

  function restoreSidebarPreference() {
    let collapsed = false;
    try { collapsed = localStorage.getItem('ams_sidebar_collapsed') === '1'; } catch (e) {}
    setSidebarCollapsed(collapsed, false);
  }

  async function fetchPageHtml(page) {
    const url = pageFetchUrl(page);
    const attempt = async () => {
      const r = await fetch(url, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
      });
      if (!r.ok) throw new Error('Page could not be loaded.');
      return r.text();
    };
    try {
      return await attempt();
    } catch (e) {
      // One retry absorbs transient Apache/PHP drops that surface as "Failed to fetch".
      if (String(e && e.message || '').toLowerCase().includes('failed to fetch')) {
        await new Promise((resolve) => setTimeout(resolve, 250));
        return attempt();
      }
      throw e;
    }
  }

  async function activatePage(page, push = false) {
    const gen = ++navGeneration;
    content.dataset.activePage = page;
    content.dataset.amsBootstrapped = '0';
    setActiveNav(page);
    if (push) history.pushState({ page }, '', canonicalPageUrl(page));
    playPageEnter();
    try {
      await hydrate(page);
    } catch (e) {
      if (e && e.amsNavAbort) return;
      if (gen !== navGeneration || content.dataset.activePage !== page) return;
      // Keep the rendered page visible; workflow API failures should not wipe the shell pane.
      toast(e.message || 'Unable to initialize this page.', true);
    }
    if (gen !== navGeneration) return;
    annotateResponsiveTables(content);
    icons();
    closeSidebar();
    document.dispatchEvent(new CustomEvent('ams:page-loaded', { detail: { page } }));
  }

  async function loadPage(page, push = true) {
    navGeneration += 1;
    content.classList.remove('ams-page-enter');
    content.innerHTML = '<div class="ams-loader" role="status" aria-live="polite"><span></span><strong>Loading workspace</strong><small>Preparing your asset operations view…</small></div>';
    try {
      content.innerHTML = await fetchPageHtml(page);
      await activatePage(page, push);
    } catch (e) {
      content.innerHTML = `<div class="ams-state ams-banner-error" role="alert"><h2>Unable to load page</h2><p>${esc(e.message)}</p></div>`;
    }
  }

  async function bootInitialPage() {
    const initial = content.dataset.activePage || 'dashboard';
    history.replaceState({ page: initial }, '', canonicalPageUrl(initial));
    const bootstrapped = content.dataset.amsBootstrapped === '1'
      && !content.querySelector('.ams-loader')
      && content.innerHTML.trim().length > 0;
    if (bootstrapped) {
      await activatePage(initial, false);
      return;
    }
    await loadPage(initial, false);
  }

  function syncThemeControl() {
    const control = document.getElementById('ams-theme');
    if (!control) return;
    const dark = document.documentElement.getAttribute('data-ams-theme') === 'dark';
    const icon = control.querySelector('[data-icon], [data-lucide]');
    if (icon) {
      icon.setAttribute('data-icon', dark ? 'sun' : 'moon');
      icon.setAttribute('data-lucide', dark ? 'sun' : 'moon');
    }
    control.setAttribute('aria-label', dark ? 'Switch to light theme' : 'Switch to dark theme');
    control.setAttribute('title', dark ? 'Light theme' : 'Dark theme');
    icons();
  }

  document.getElementById('ams-theme')?.addEventListener('click', () => {
    const d = document.documentElement;
    const next = d.getAttribute('data-ams-theme') === 'dark' ? 'light' : 'dark';
    d.setAttribute('data-ams-theme', next);
    localStorage.setItem('ams_theme', next);
    syncThemeControl();
    document.dispatchEvent(new CustomEvent('ams:theme-changed', { detail: { theme: next } }));
  });
  document.getElementById('ams-menu')?.addEventListener('click', toggleSidebar);
  const sidebarClose = document.getElementById('ams-sidebar-close');
  const sidebarCollapse = document.getElementById('ams-sidebar-collapse');
  const sidebarScrim = document.getElementById('ams-sidebar-scrim');
  if (sidebarClose) sidebarClose.onclick = closeSidebar;
  if (sidebarScrim) sidebarScrim.onclick = closeSidebar;
  if (sidebarCollapse) sidebarCollapse.onclick = () => {
    const app = document.querySelector('.ams-app');
    setSidebarCollapsed(!(app && app.classList.contains('ams-sidebar-collapsed')));
  };
  const onSidebarBreakpointChange = () => {
    closeSidebar();
    restoreSidebarPreference();
  };
  if (typeof desktopSidebarQuery.addEventListener === 'function') desktopSidebarQuery.addEventListener('change', onSidebarBreakpointChange);
  else if (typeof desktopSidebarQuery.addListener === 'function') desktopSidebarQuery.addListener(onSidebarBreakpointChange);
  restoreSidebarPreference();
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') closeSidebar();
  });
  window.onpopstate = (e) => loadPage((e.state && e.state.page) || 'dashboard', false);

  wireNav();
  if (content && typeof MutationObserver === 'function') {
    const tableObserver = new MutationObserver(() => annotateResponsiveTables(content));
    tableObserver.observe(content, { childList: true, subtree: true });
  }
  if (window.AMSNotifications) window.AMSNotifications.init(sharedApi());
  bootInitialPage();
  syncThemeControl();
  icons();
})();
