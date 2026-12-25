/* =========================================================
   DMS GLOBAL JS — page injection & shell behavior
========================================================= */
(function (window, document) {
  'use strict';

  if (window.__DMS_INITIALIZED__) return;
  window.__DMS_INITIALIZED__ = true;

  var STORAGE_THEME = 'dms_theme_mode';
  var STORAGE_SIDEBAR = 'dms_sidebar_collapsed';
  var STORAGE_BRAND = 'dms_brand_id';
  var STORAGE_BRANCH = 'dms_branch_id';
  var STORAGE_PREFS = 'dms_user_prefs';
  var STORAGE_ACCENT = 'dms_accent_preset';
  var pendingSettingsTab = '';

  var DEFAULT_PREFS = {
    org_name: '',
    default_dept: 'Administration',
    doc_prefix: 'DOC-2026',
    timezone: 'Asia/Kolkata',
    require_approval: false,
    version_control: true,
    external_sharing: false,
    accent: 'enterprise-blue',
    compact_sidebar: false,
    high_contrast: false,
    notifications_enabled: true,
    notify_approvals: true,
    notify_uploads: true,
    notify_shares: true,
    notify_expiry: true
  };

  var PAGE_TITLES = {
    'dashboard': 'Dashboard',
    'document-library': 'Document Library',
    'document-vault': 'Document Library',
    'confidential-vault': 'Confidential Vault',
    'my-documents': 'My Documents',
    'upload-center': 'Upload Center',
    'upload-documents': 'Upload Center',
    'folders-categories': 'Folders & Categories',
    'approvals': 'Approvals',
    'approvals-esign': 'Approvals',
    'workflows': 'Workflows',
    'versions': 'Version Control',
    'shared-documents': 'Shared Documents',
    'sharing-access': 'Shared Documents',
    'expiry-retention': 'Expiry & Retention',
    'archive': 'Archive',
    'trash': 'Trash',
    'audit-logs': 'Audit Logs',
    'settings-logs': 'Settings',
    'settings': 'Settings',
    'reports': 'Reports',
    'processing-monitor': 'Processing Monitor'
  };

  var LEGACY_SLUGS = {
    'document-vault': 'document-library',
    'upload-documents': 'upload-center',
    'approvals-esign': 'approvals',
    'sharing-access': 'shared-documents',
    'settings-logs': 'settings',
    'templates': 'upload-center'
  };

  function normalizeSlug(slug) {
    slug = String(slug || '').replace(/^#/, '').trim();
    return LEGACY_SLUGS[slug] || slug;
  }

  var currentPage = null;
  var isLoading = false;
  var datetimeTimer = null;

  function byId(id) { return document.getElementById(id); }
  function qs(s, r) { return (r || document).querySelector(s); }
  function qsa(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }

  function safeStorageGet(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }
  function safeStorageSet(k, v) { try { localStorage.setItem(k, v); } catch (e) { /* ignore */ } }

  function getPageContainer() { return byId('dmsPageContent'); }
  function getShell() { return qs('.dms-shell'); }

  function getPageBaseUrl() {
    if (window.DMS_PAGE_BASE_URL) {
      return String(window.DMS_PAGE_BASE_URL).replace(/\/+$/, '');
    }
    return '/index.php/dms/page';
  }

  function getApiBaseUrl() {
    if (window.DMS_API_BASE_URL) {
      return String(window.DMS_API_BASE_URL).replace(/\/+$/, '');
    }
    return '/index.php/dms';
  }

  function getV1ApiBaseUrl() {
    if (window.DMS_V1_API_BASE_URL) {
      return String(window.DMS_V1_API_BASE_URL).replace(/\/+$/, '');
    }
    return '/index.php/api/v1/dms';
  }

  function getIdentityContextParams() {
    var ctx = getShellContextData();
    var user = ctx && ctx.user && typeof ctx.user === 'object' ? ctx.user : {};
    var params = [];

    var userId = user.external_user_id || user.factor_user_id || user.id || ctx.external_user_id || ctx.factor_user_id || ctx.user_id || '';
    var email = user.email || ctx.email || '';

    /*
     * Keep every AJAX/page request bound to the same user that the shell already
     * verified. This avoids AMPPS session-scope differences between the main DMS
     * route and subsequent /dms/page or /dms API requests.
     */
    if (userId) params.push('user_id=' + encodeURIComponent(userId));
    if (email) params.push('appuser=' + encodeURIComponent(email));

    return params;
  }

  function buildPageUrl(slug) {
    var url = getPageBaseUrl() + '/' + encodeURIComponent(String(slug || '').replace(/^#/, ''));
    var ctx = getShellContextData();
    var params = getIdentityContextParams();
    if (ctx.active_brand_id) params.push('brand_id=' + encodeURIComponent(ctx.active_brand_id));
    if (ctx.active_branch_id) params.push('branch_id=' + encodeURIComponent(ctx.active_branch_id));
    if (params.length) url += '?' + params.join('&');
    return url;
  }

  /**
   * Module data must go through API/V1/dms. Map legacy /dms paths onto V1 routes.
   * Page HTML still loads from /dms/page/*; JSON data uses V1.
   */
  function resolveApiTarget(path) {
    path = String(path || '').replace(/^\/+/, '');
    var v1 = getV1ApiBaseUrl();
    var legacy = getApiBaseUrl();

    if (path.indexOf('vault/') === 0) {
      return { base: v1, path: path };
    }
    if (path === 'ui/documents') {
      return { base: v1, path: 'ui/documents' };
    }
    if (path.indexOf('ui/document/') === 0) {
      return { base: v1, path: 'ui/documents/' + path.replace(/^ui\/document\//, '') };
    }
    if (path === 'dashboard/stats' || path === 'dashboard/bootstrap' || path === 'dashboard/recent-documents') {
      return { base: v1, path: path };
    }
    if (path.indexOf('documents/') === 0 || path === 'documents') {
      return { base: v1, path: path };
    }
    if (path === 'approvals/queue' || path.indexOf('approvals/') === 0) {
      return { base: v1, path: path };
    }
    if (path === 'sharing/data') {
      return { base: v1, path: path };
    }
    if (path.indexOf('upload/templates') === 0 || path.indexOf('upload/linked-record-preview') === 0) {
      return { base: v1, path: path };
    }
    if (path === 'health') {
      return { base: v1, path: 'health' };
    }
    return { base: legacy, path: path };
  }

  function buildContextQuery() {
    var ctx = getShellContextData();
    var params = getIdentityContextParams();
    if (ctx.active_brand_id) params.push('brand_id=' + encodeURIComponent(ctx.active_brand_id));
    if (ctx.active_branch_id) params.push('branch_id=' + encodeURIComponent(ctx.active_branch_id));
    return params.length ? '?' + params.join('&') : '';
  }

  function buildApiUrl(path) {
    var target = resolveApiTarget(path);
    var url = target.base + '/' + String(target.path || '').replace(/^\/+/, '');
    var params = getIdentityContextParams();
    if (!params.length) return url;
    return url + (url.indexOf('?') === -1 ? '?' : '&') + params.join('&');
  }

  function escapeHtml(str) {
    return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function updateTopbarTitle(slug) {
    var el = byId('dmsTopbarTitle');
    if (el) el.textContent = PAGE_TITLES[slug] || 'Document Management';
  }

  function setActiveSidebar(slug) {
    qsa('.dms-sidebar-link').forEach(function (link) {
      link.classList.toggle('is-active', link.getAttribute('data-page') === slug);
    });
  }

  function showLoadingState() {
    var c = getPageContainer();
    if (!c) return;
    c.innerHTML = '<div class="dms-page-loader" role="status"><div class="dms-page-loader-spinner"></div><span>Loading page…</span></div>';
  }

  function showErrorState(msg, slug) {
    var c = getPageContainer();
    if (!c) return;
    c.innerHTML = '<div class="dms-page-error" role="alert"><h3>Page load failed</h3><p>' + escapeHtml(msg || 'Unable to load page.') + '</p><button type="button" class="dms-btn dms-btn-primary" data-dms-retry="' + escapeHtml(slug) + '">Retry</button></div>';
  }

  function executePageScripts(container) {
    qsa('script', container).forEach(function (old) {
      var s = document.createElement('script');
      if (old.src) { s.src = old.src; s.async = false; } else { s.textContent = old.textContent; }
      old.parentNode.replaceChild(s, old);
    });
  }

  function closeDrawer(el) {
    if (!el) return;
    var bd = el.previousElementSibling;
    if (bd && bd.classList.contains('dms-drawer-backdrop')) bd.classList.remove('is-open');
    el.classList.remove('is-open');
    document.body.style.overflow = '';
  }

  function closeModal(el) {
    if (!el) return;
    el.classList.remove('is-open');
    document.body.style.overflow = '';
  }

  function cleanupOverlays() {
    qsa('.dms-drawer.is-open').forEach(closeDrawer);
    qsa('.dms-modal-backdrop.is-open').forEach(closeModal);
    document.body.style.overflow = '';
  }

  function loadPage(slug, opts) {
    opts = opts || {};
    slug = normalizeSlug(slug);
    if (!slug) slug = 'dashboard';
    if (isLoading && !opts.force) return;

    // Confidential Vault module requires PIN unlock (or first-time create).
    if (slug === 'confidential-vault' && !opts.vaultUnlocked) {
      if (window.DMSVault && typeof window.DMSVault.openVaultModule === 'function') {
        window.DMSVault.openVaultModule(opts);
        return;
      }
      // dms-vault.js may still be loading on first paint
      setTimeout(function () { loadPage(slug, opts); }, 40);
      return;
    }

    cleanupOverlays();
    isLoading = true;
    currentPage = slug;
    setActiveSidebar(slug);
    updateTopbarTitle(slug);
    showLoadingState();

    if (!opts.skipHash) {
      var hash = '#' + slug;
      if (window.location.hash !== hash) history.pushState({ dmsPage: slug }, '', hash);
    }

    fetch(buildPageUrl(slug), {
      method: 'GET',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin'
    })
      .then(function (r) { if (!r.ok) throw new Error('Server returned ' + r.status); return r.text(); })
      .then(function (html) {
        var c = getPageContainer();
        if (!c) return;
        c.innerHTML = html;
        executePageScripts(c);
        closeMobileSidebar();
        document.dispatchEvent(new CustomEvent('dms:page-loaded', { detail: { page: slug } }));
      })
      .catch(function (e) { showErrorState(e.message, slug); })
      .finally(function () { isLoading = false; });
  }

  function closeMobileSidebar() {
    var shell = getShell();
    if (shell) shell.classList.remove('is-sidebar-open');
  }

  function toggleSidebar() {
    var shell = getShell();
    if (!shell) return;
    if (window.innerWidth <= 1023) { shell.classList.toggle('is-sidebar-open'); return; }
    shell.classList.toggle('is-sidebar-collapsed');
    safeStorageSet(STORAGE_SIDEBAR, shell.classList.contains('is-sidebar-collapsed') ? '1' : '0');
    updateSidebarCollapseState();
  }

  function shellSvgIcon(name) {
    if (name === 'sun') {
      return '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>';
    }
    if (name === 'moon') {
      return '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>';
    }
    return '';
  }

  function updateSidebarCollapseState() {
    var shell = getShell();
    var btn = byId('dmsSidebarCollapse');
    if (!btn || !shell) return;
    var collapsed = shell.classList.contains('is-sidebar-collapsed');
    btn.setAttribute('aria-label', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
    btn.setAttribute('title', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
  }

  function dmsUserInitials(name) {
    name = String(name || '').trim();
    if (!name) return 'U';
    var parts = name.split(/\s+/);
    return (parts[0].charAt(0) + (parts[1] ? parts[1].charAt(0) : (parts[0].charAt(1) || ''))).toUpperCase();
  }

  function renderDmsAvatarHtml(user) {
    user = user || {};
    var photo = String(user.profile_photo_url || user.profilePhotoUrl || '').trim();
    if (photo !== '') {
      return '<img src="' + escapeHtml(photo) + '" alt="">';
    }
    return escapeHtml(user.initials || dmsUserInitials(user.display_name || user.name));
  }

  function setShellText(id, value) {
    var el = byId(id);
    if (el) el.textContent = value || '';
  }

  function getShellContextData() {
    return window.DMS_SHELL_CONTEXT && typeof window.DMS_SHELL_CONTEXT === 'object'
      ? window.DMS_SHELL_CONTEXT
      : {};
  }

  function filterBranchesForCompany(allBranches, companyId) {
    if (!Array.isArray(allBranches)) return [];
    return allBranches.filter(function (branch) {
      return String(branch.company_id != null ? branch.company_id : '') === String(companyId);
    });
  }

  function rebuildBranchSelect(branches, activeId) {
    var select = byId('dmsBranchSelect');
    if (!select || !Array.isArray(branches)) return;
    var html = '';
    branches.forEach(function (branch) {
      var id = String(branch.id != null ? branch.id : '');
      var name = String(branch.name || branch.branch_name || 'Branch');
      html += '<option value="' + escapeHtml(id) + '"' + (String(activeId) === id ? ' selected' : '') + '>' + escapeHtml(name) + '</option>';
    });
    select.innerHTML = html;
  }

  function applyDmsShellContext(payload) {
    if (!payload || typeof payload !== 'object') return;

    var user = payload.user || {};
    var avatarHtml = renderDmsAvatarHtml({
      profile_photo_url: user.profile_photo_url,
      display_name: user.display_name || user.name,
      initials: user.initials || dmsUserInitials(user.display_name || user.name)
    });

    ['dmsProfileAvatar', 'dmsMenuAvatar'].forEach(function (id) {
      var el = byId(id);
      if (el) el.innerHTML = avatarHtml;
    });

    setShellText('dmsProfileName', user.display_name || user.name);
    setShellText('dmsMenuName', user.display_name || user.name);
    var menuRole = byId('dmsMenuRole');
    if (menuRole) {
      menuRole.textContent = String(
        user.role_name || user.role || user.user_type || 'Employee'
      );
    }

    if (window.DMS_DEMO_MODE) {
      refreshNotificationPanel(payload.notifications || []);
    } else {
      setTimeout(function () { loadNotifications(); }, 0);
    }

    var companySelect = byId('dmsCompanySelect');
    var branchSelect = byId('dmsBranchSelect');
    var activeBrandId = payload.active_brand_id != null ? String(payload.active_brand_id) : '';
    var activeBranchId = payload.active_branch_id != null ? String(payload.active_branch_id) : '';
    var allBranches = payload.all_branches || payload.branches || [];
    var companyBranches = Array.isArray(payload.branches) && payload.branches.length
      ? payload.branches
      : filterBranchesForCompany(allBranches, activeBrandId);

    if (companySelect && activeBrandId !== '') {
      companySelect.value = activeBrandId;
    }

    if (branchSelect) {
      rebuildBranchSelect(companyBranches, activeBranchId);
    }

    window.DMS_SHELL_CONTEXT = Object.assign({}, getShellContextData(), payload, {
      branches: companyBranches,
      active_brand_id: activeBrandId ? parseInt(activeBrandId, 10) : payload.active_brand_id,
      active_branch_id: activeBranchId ? parseInt(activeBranchId, 10) : payload.active_branch_id
    });
  }

  function refreshNotificationPanel(notifications) {
    var list = byId('dmsNotifyList');
    var dot = qs('[data-dms-notify-count]');
    if (!list) return;

    notifications = Array.isArray(notifications) ? notifications : [];
    if (!notifications.length) {
      list.innerHTML = '<div class="dms-dropdown-hint" style="padding:14px;">No notifications for this company.</div>';
    } else {
      list.innerHTML = notifications.map(function (n) {
        var unread = !!n.unread;
        return '<button type="button" class="dms-notify-item' + (unread ? ' is-unread' : '') + '" data-dms-goto="' + escapeHtml(String(n.link || '').replace(/^\//, '')) + '">' +
          '<span class="dms-notify-item-title">' + escapeHtml(n.title || 'Notification') + '</span>' +
          '<span class="dms-notify-item-msg">' + escapeHtml(n.message || '') + '</span>' +
          '<span class="dms-notify-item-time">' + escapeHtml(n.time || '') + '</span>' +
        '</button>';
      }).join('');
    }

    var unreadCount = notifications.filter(function (n) { return !!n.unread; }).length;
    if (dot) {
      dot.textContent = unreadCount > 0 ? String(unreadCount) : '';
      dot.setAttribute('data-count', String(unreadCount));
      dot.hidden = unreadCount <= 0;
    }
  }

  function applyContextChange(brandId, branchId) {
    safeStorageSet(STORAGE_BRAND, String(brandId || ''));
    safeStorageSet(STORAGE_BRANCH, String(branchId || ''));

    return apiFetch('shell/context' + (brandId ? ('?brand_id=' + encodeURIComponent(brandId) + '&branch_id=' + encodeURIComponent(branchId || '')) : ''))
      .then(function (json) {
        if (json && json.data) {
          applyDmsShellContext(json.data);
        }
        var page = currentPage || 'dashboard';
        loadPage(page, { force: true, skipHash: true });
        if (window.DMS && window.DMS.showToast) {
          window.DMS.showToast('Context switched to selected company and branch.', 'info');
        }
        return json;
      })
      .catch(function () { return null; });
  }

  function loadDmsShellContext() {
    var ctx = getShellContextData();
    var brandId = safeStorageGet(STORAGE_BRAND) || ctx.active_brand_id;
    var branchId = safeStorageGet(STORAGE_BRANCH) || ctx.active_branch_id;
    var query = brandId ? ('?brand_id=' + encodeURIComponent(brandId) + '&branch_id=' + encodeURIComponent(branchId || '')) : buildContextQuery();

    return apiFetch('shell/context' + query)
      .then(function (json) {
        if (json && json.data) {
          var data = json.data;
          var savedBrand = safeStorageGet(STORAGE_BRAND);
          var savedBranch = safeStorageGet(STORAGE_BRANCH);
          if (savedBrand) {
            data.active_brand_id = parseInt(savedBrand, 10) || data.active_brand_id;
            data.branches = filterBranchesForCompany(data.all_branches || data.branches || [], savedBrand);
          }
          if (savedBranch) {
            data.active_branch_id = parseInt(savedBranch, 10) || data.active_branch_id;
          }
          applyDmsShellContext(data);
        }
        return json;
      })
      .catch(function () { return null; });
  }

  function bindShellContextSelectors() {
    var companySelect = byId('dmsCompanySelect');
    var branchSelect = byId('dmsBranchSelect');
    if (!companySelect || !branchSelect) return;

    companySelect.addEventListener('change', function () {
      var companyId = companySelect.value;
      var ctx = getShellContextData();
      var branches = filterBranchesForCompany(ctx.all_branches || ctx.branches || [], companyId);
      var nextBranchId = branches.length ? String(branches[0].id) : '';
      rebuildBranchSelect(branches, nextBranchId);
      applyContextChange(companyId, nextBranchId);
    });

    branchSelect.addEventListener('change', function () {
      var ctx = getShellContextData();
      applyContextChange(ctx.active_brand_id || companySelect.value, branchSelect.value);
    });
  }

  function buildProfileCardHtml(user, company) {
    user = user || {};
    company = company || {};
    var photo = String(user.profile_photo_url || '').trim();
    var avatar = photo !== ''
      ? '<img src="' + escapeHtml(photo) + '" alt="">'
      : escapeHtml(user.initials || dmsUserInitials(user.display_name || user.name));
    var userType = user.user_type || 'Administrator';

    return '' +
      '<div class="dms-profile-card-layout">' +
        '<div class="dms-profile-card-photo">' + avatar + '</div>' +
        '<div>' +
          '<div class="dms-profile-card-eyebrow"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg> Admin Profile</div>' +
          '<h2 class="dms-profile-card-title" id="dmsProfileCardTitle">' + escapeHtml(user.display_name || user.name || 'User') + '</h2>' +
          '<p class="dms-profile-card-desc">This is your DMS administrator profile. Document access, approvals, and audit visibility follow your assigned company and branch context.</p>' +
          '<div class="dms-profile-card-badges">' +
            '<span class="dms-profile-badge"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg> ' + escapeHtml(userType) + '</span>' +
            '<span class="dms-profile-badge"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg> ' + escapeHtml(user.status || 'Active') + '</span>' +
          '</div>' +
          '<div class="dms-profile-email-badge"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg> ' + escapeHtml(user.email || '') + '</div>' +
        '</div>' +
      '</div>' +
      '<div class="dms-profile-meta-grid">' +
        '<div class="dms-profile-meta-card"><span>ERP User ID</span><strong>' + escapeHtml(String(user.external_user_id || user.id || '—')) + '</strong></div>' +
        '<div class="dms-profile-meta-card"><span>DMS Profile ID</span><strong>' + escapeHtml(String(user.dms_profile_id || user.user_id || '—')) + '</strong></div>' +
        '<div class="dms-profile-meta-card"><span>Access Type</span><strong>' + escapeHtml(user.access_type || 'Brand Admin') + '</strong></div>' +
        '<div class="dms-profile-meta-card"><span>Brand</span><strong>' + escapeHtml(company.name || user.company_name || '—') + '</strong></div>' +
        '<div class="dms-profile-meta-card"><span>Branch</span><strong>' + escapeHtml(user.branch_name || '—') + '</strong></div>' +
        '<div class="dms-profile-meta-card"><span>Designation</span><strong>' + escapeHtml(user.designation || user.role || '—') + '</strong></div>' +
      '</div>' +
      '<div class="dms-profile-card-actions">' +
        '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-profile-close><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg> Back</button>' +
        '<button type="button" class="dms-btn dms-btn-sm dms-btn-dark" data-dms-goto="settings" data-dms-profile-close><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/></svg> Settings</button>' +
        '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-goto="settings" data-dms-profile-close><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg> Roles</button>' +
      '</div>';
  }

  function openProfileModal() {
    var modal = byId('dmsProfileModal');
    var body = byId('dmsProfileCardBody');
    if (!modal || !body) return;
    var ctx = getShellContextData();
    body.innerHTML = buildProfileCardHtml(ctx.user || {}, ctx.company || {});
    modal.hidden = false;
    document.body.style.overflow = 'hidden';
    document.querySelectorAll('[data-dms-dropdown-panel]').forEach(function (p) { p.hidden = true; });
  }

  function closeProfileModal() {
    var modal = byId('dmsProfileModal');
    if (!modal) return;
    modal.hidden = true;
    document.body.style.overflow = '';
  }

  function bindProfileUi() {
    document.addEventListener('click', function (e) {
      if (e.target.closest('[data-dms-open-profile]')) {
        e.preventDefault();
        openProfileModal();
        return;
      }
      if (e.target.closest('[data-dms-profile-close]')) {
        e.preventDefault();
        closeProfileModal();
      }
    });
  }

  function bindThemeSwitch() {
    var wrap = byId('dmsThemeSwitch');
    if (!wrap) return;
    wrap.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-dms-theme-mode]');
      if (!btn) return;
      toggleTheme(btn.getAttribute('data-dms-theme-mode'));
    });
  }

  function initShellContext() {
    var ctx = getShellContextData();
    var savedBrand = safeStorageGet(STORAGE_BRAND);
    var savedBranch = safeStorageGet(STORAGE_BRANCH);

    if (savedBrand && ctx.companies && ctx.companies.some(function (c) { return String(c.id) === String(savedBrand); })) {
      ctx.active_brand_id = parseInt(savedBrand, 10);
      ctx.branches = filterBranchesForCompany(ctx.all_branches || ctx.branches || [], savedBrand);
    }

    if (savedBranch && ctx.branches && ctx.branches.some(function (b) { return String(b.id) === String(savedBranch); })) {
      ctx.active_branch_id = parseInt(savedBranch, 10);
    }

    applyDmsShellContext(ctx);
    bindShellContextSelectors();
    loadDmsShellContext();
  }

  function getUserPrefs() {
    try {
      var raw = safeStorageGet(STORAGE_PREFS);
      if (!raw) return Object.assign({}, DEFAULT_PREFS);
      var parsed = JSON.parse(raw);
      return Object.assign({}, DEFAULT_PREFS, parsed && typeof parsed === 'object' ? parsed : {});
    } catch (e) {
      return Object.assign({}, DEFAULT_PREFS);
    }
  }

  function setUserPrefs(partial) {
    var next = Object.assign({}, getUserPrefs(), partial || {});
    try { safeStorageSet(STORAGE_PREFS, JSON.stringify(next)); } catch (e) { /* ignore */ }
    applyUserPrefs(next);
    if (partial && Object.prototype.hasOwnProperty.call(partial, 'accent') && canManageOrgTheme()) {
      persistOrgAppearance({ accent: next.accent });
    }
    if (partial && (Object.prototype.hasOwnProperty.call(partial, 'notifications_enabled')
      || Object.prototype.hasOwnProperty.call(partial, 'notify_approvals')
      || Object.prototype.hasOwnProperty.call(partial, 'notify_uploads')
      || Object.prototype.hasOwnProperty.call(partial, 'notify_shares')
      || Object.prototype.hasOwnProperty.call(partial, 'notify_expiry'))) {
      loadNotifications();
    }
    return next;
  }

  function applyUserPrefs(prefs) {
    prefs = prefs || getUserPrefs();
    var html = document.documentElement;
    var shell = getShell();

    var accent = prefs.accent || 'enterprise-blue';
    html.setAttribute('data-accent', accent);
    try { safeStorageSet(STORAGE_ACCENT, accent); } catch (e) { /* ignore */ }

    if (prefs.high_contrast) html.setAttribute('data-high-contrast', '1');
    else html.removeAttribute('data-high-contrast');

    if (shell) {
      if (prefs.compact_sidebar) {
        shell.classList.add('is-sidebar-collapsed');
        try { safeStorageSet(STORAGE_SIDEBAR, '1'); } catch (e) { /* ignore */ }
      } else {
        shell.classList.remove('is-sidebar-collapsed');
        try { safeStorageSet(STORAGE_SIDEBAR, '0'); } catch (e) { /* ignore */ }
      }
      updateSidebarCollapseState();
    }

    var brandStrong = qs('.dms-sidebar-brand-text strong');
    if (brandStrong && prefs.org_name) brandStrong.textContent = String(prefs.org_name);

    var notifyWrap = qs('[data-dms-dropdown="notify"]') || qs('[data-dms-open-settings-tab="notifications"]');
    if (notifyWrap) {
      var wrapEl = notifyWrap.closest('.dms-dropdown') || notifyWrap;
      wrapEl.style.display = prefs.notifications_enabled ? '' : 'none';
    }
    if (!prefs.notifications_enabled) {
      var dot = qs('[data-dms-notify-count]');
      if (dot) {
        dot.textContent = '';
        dot.setAttribute('data-count', '0');
        dot.hidden = true;
      }
    }

    document.dispatchEvent(new CustomEvent('dms:prefs-applied', { detail: prefs }));
  }

  function notifyTypeAllowed(type, prefs) {
    prefs = prefs || getUserPrefs();
    if (!prefs.notifications_enabled) return false;
    var t = String(type || '').toLowerCase();
    if (/approv|reject|sign|esign|workflow/.test(t)) return !!prefs.notify_approvals;
    if (/upload|ingest|new.?doc|created|registered/.test(t)) return !!prefs.notify_uploads;
    if (/share/.test(t)) return !!prefs.notify_shares;
    if (/expir|retention|archive/.test(t)) return !!prefs.notify_expiry;
    return true;
  }

  function filterNotificationsByPrefs(items) {
    var prefs = getUserPrefs();
    if (!prefs.notifications_enabled) return [];
    items = Array.isArray(items) ? items : [];
    return items.filter(function (item) {
      var type = item.type || item.notification_type || item.event_key || item.title || '';
      return notifyTypeAllowed(type, prefs);
    });
  }

  function openSettingsTab(tabName) {
    tabName = String(tabName || 'general');
    pendingSettingsTab = tabName;
    try {
      var all = JSON.parse(sessionStorage.getItem('dms_page_filters') || '{}');
      all.settings = Object.assign({}, all.settings || {}, { tab: tabName });
      sessionStorage.setItem('dms_page_filters', JSON.stringify(all));
    } catch (e) { /* ignore */ }
    if (currentPage === 'settings' && qs('[data-dms-page="settings"]')) {
      maybeActivateSettingsTab();
      return;
    }
    loadPage('settings');
  }

  function maybeActivateSettingsTab() {
    if (!pendingSettingsTab) return;
    var page = qs('[data-dms-page="settings"]');
    if (!page) return;
    var tab = pendingSettingsTab;
    pendingSettingsTab = '';
    var btn = page.querySelector('[data-dms-tab="' + tab + '"]');
    if (btn) btn.click();
  }

  function toggleTheme(mode, options) {
    options = options || {};
    var html = document.documentElement;
    var next = mode === 'dark' ? 'dark' : 'light';
    html.setAttribute('data-theme', next);
    html.style.colorScheme = next;
    safeStorageSet(STORAGE_THEME, next);
    updateThemeSwitch(next);
    if (options.persistOrg !== false && canManageOrgTheme()) {
      persistOrgAppearance({ theme: next });
    }
  }

  function updateThemeSwitch(mode) {
    var isDark = mode === 'dark';
    qsa('.dms-theme-switch-btn').forEach(function (btn) {
      var active = btn.getAttribute('data-dms-theme-mode') === (isDark ? 'dark' : 'light');
      btn.classList.toggle('is-active', active);
    });
  }

  function canManageOrgTheme() {
    var shell = window.DMS_SHELL_CONTEXT || {};
    var user = shell.user || {};
    var perms = shell.permissions || [];
    if (user.is_admin) return true;
    if (perms.indexOf('*') !== -1) return true;
    if (perms.indexOf('dms.settings.manage') !== -1) return true;
    return false;
  }

  function orgAppearanceFromShell() {
    var shell = window.DMS_SHELL_CONTEXT || {};
    var appearance = shell.ui_appearance || {};
    return {
      theme: appearance.theme === 'dark' ? 'dark' : 'light',
      accent: appearance.accent || 'enterprise-blue'
    };
  }

  function persistOrgAppearance(partial) {
    if (!canManageOrgTheme()) return Promise.resolve(null);
    var current = orgAppearanceFromShell();
    var next = {
      theme: (partial && partial.theme) ? partial.theme : current.theme,
      accent: (partial && partial.accent) ? partial.accent : current.accent
    };
    if (window.DMS_SHELL_CONTEXT) {
      window.DMS_SHELL_CONTEXT.ui_appearance = Object.assign({}, window.DMS_SHELL_CONTEXT.ui_appearance || {}, next);
    }
    return apiFetch('settings-logs/save-ui-appearance', {
      method: 'POST',
      body: next
    }).catch(function () { return null; });
  }

  function applyOrganizationAppearance(force) {
    var org = orgAppearanceFromShell();
    var html = document.documentElement;
    // Organization theme wins for every user so admin changes stay in sync.
    if (force || org.theme) {
      html.setAttribute('data-theme', org.theme);
      html.style.colorScheme = org.theme;
      safeStorageSet(STORAGE_THEME, org.theme);
      updateThemeSwitch(org.theme);
    }
    if (org.accent) {
      html.setAttribute('data-accent', org.accent);
      safeStorageSet(STORAGE_ACCENT, org.accent);
      var prefs = getUserPrefs();
      if (prefs.accent !== org.accent) {
        try {
          safeStorageSet(STORAGE_PREFS, JSON.stringify(Object.assign({}, prefs, { accent: org.accent })));
        } catch (e) { /* ignore */ }
      }
    }
  }

  function initTheme() {
    applyOrganizationAppearance(true);
  }

  function updateDateTime() {
    var el = byId('dmsDateTime');
    if (!el) return;
    var n = new Date();
    el.textContent = n.toLocaleDateString(undefined, { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' }) + ' · ' + n.toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' });
  }

  function ensureToastContainer() {
    var ex = byId('dmsToastContainer');
    if (ex) return ex;
    var d = document.createElement('div');
    d.id = 'dmsToastContainer';
    d.className = 'dms-toast-container';
    document.body.appendChild(d);
    return d;
  }

  function showToast(message, type) {
    var stack = byId('dmsToastStack');
    if (!stack) stack = ensureToastContainer();
    var t = document.createElement('div');
    t.className = 'dms-toast dms-toast--' + (type || 'info');
    t.textContent = message;
    stack.appendChild(t);
    setTimeout(function () { t.style.opacity = '0'; setTimeout(function () { t.remove(); }, 300); }, 3500);
  }

  function apiFetch(path, opts) {
    opts = opts || {};
    var headers = opts.headers || {};
    headers['X-Requested-With'] = 'XMLHttpRequest';
    if (opts.body && typeof opts.body === 'object' && !(opts.body instanceof FormData)) {
      headers['Content-Type'] = 'application/json';
      opts.body = JSON.stringify(opts.body);
    }
    return fetch(buildApiUrl(path), {
      method: opts.method || 'GET',
      headers: headers,
      body: opts.body || null,
      credentials: 'same-origin'
    }).then(function (r) {
      if (!r.ok) {
        return r.json().catch(function () { return {}; }).then(function (j) {
          var err = new Error((j && j.message) || ('Server returned ' + r.status));
          err.status = r.status;
          err.payload = j || {};
          if (j && (j.vault_required || (j.errors && j.errors.vault_required))) {
            err.vault_required = true;
          }
          throw err;
        });
      }
      return r.json();
    });
  }

  function bindGlobalCloseHandlers() {
    document.addEventListener('click', function (e) {
      if (e.target.classList.contains('dms-drawer-backdrop')) { closeDrawer(e.target.nextElementSibling); return; }
      if (e.target.classList.contains('dms-modal-backdrop')) { closeModal(e.target); return; }
      if (e.target.closest('[data-dms-drawer-close]')) { var d = e.target.closest('.dms-drawer'); if (d) closeDrawer(d); }
      if (e.target.closest('[data-dms-modal-close]')) { var m = e.target.closest('.dms-modal-backdrop'); if (m) closeModal(m); }
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') { cleanupOverlays(); closeMobileSidebar(); closeProfileModal(); }
    });
  }

  function initGlobalSearch() {
    var input = byId('dmsGlobalSearch');
    if (!input) return;
    var timer = null;
    input.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter') return;
      e.preventDefault();
      var q = String(input.value || '').trim();
      if (!q) return;
      sessionStorage.setItem('dms_vault_search', q);
      loadPage('document-library');
    });
    input.addEventListener('input', function () {
      clearTimeout(timer);
      timer = setTimeout(function () {
        var q = String(input.value || '').trim();
        if (q.length >= 3) sessionStorage.setItem('dms_vault_search', q);
      }, 400);
    });
  }

  function formatNotifyTime(value) {
    if (!value) return '';
    var raw = String(value).replace('T', ' ');
    if (raw.length >= 16) return raw.substring(0, 16);
    return raw;
  }

  function updateNotifyBadge(unread) {
    var dot = qs('[data-dms-notify-count]');
    if (!dot) return;
    unread = Math.max(0, parseInt(unread, 10) || 0);
    if (!getUserPrefs().notifications_enabled) unread = 0;
    dot.hidden = unread <= 0;
    dot.textContent = unread > 99 ? '99+' : (unread > 0 ? String(unread) : '');
    dot.setAttribute('data-count', String(unread));
    dot.setAttribute('title', unread > 0 ? String(unread) + ' unread notifications' : 'No unread notifications');
  }

  function renderDemoNotificationsFallback() {
    var demo = window.DMS_DEMO_DATA && window.DMS_DEMO_DATA.notifications;
    if (!demo || !demo.length) {
      renderNotifications([]);
      return;
    }
    renderNotifications(demo.map(function (item, idx) {
      return {
        id: item.id || idx + 1,
        title: item.title || 'Notification',
        message: item.message || '',
        created_at: item.time || '',
        priority: item.priority || 'normal',
        is_read: item.unread ? 0 : 1,
        action_url: item.link || 'dms#document-library',
        notification_type: item.type || 'info',
        document_id: item.document_id || 0
      };
    }));
  }

  function syncNotificationPages() {
    if (window.DMS && typeof window.DMS.loadNotifications === 'function') {
      window.DMS.loadNotifications();
    }
    document.dispatchEvent(new CustomEvent('dms:notifications-sync'));
  }

  function resolveNotifyPageSlug(actionUrl, type, docId) {
    var url = String(actionUrl || '').trim();
    var slug = '';

    if (url) {
      if (url.indexOf('#') !== -1) {
        slug = String(url.split('#').pop() || '').split('?')[0].replace(/^\/+/, '');
      } else if (/^https?:\/\//i.test(url) || url.indexOf('/') === 0) {
        // Absolute/app paths — map known DMS page fragments only.
        var m = url.match(/[#\/](dashboard|document-library|document-vault|confidential-vault|my-documents|upload-center|upload-documents|folders-categories|approvals|approvals-esign|workflows|versions|shared-documents|sharing-access|expiry-retention|archive|trash|audit-logs|settings|reports|processing-monitor)\b/i);
        slug = m ? m[1] : '';
      } else if (url !== 'dms' && url.indexOf('dms') !== 0) {
        slug = url.replace(/^#/, '');
      }
    }

    slug = normalizeSlug(slug);
    if (slug && PAGE_TITLES[slug]) {
      return slug;
    }

    type = String(type || '').toLowerCase();
    if (/approv|reject|sign|esign|workflow|changes.?request/.test(type)) {
      return 'approvals';
    }
    if (/share|access.?request/.test(type)) {
      return 'shared-documents';
    }
    if (/upload|ingest|missing.?document/.test(type)) {
      return 'upload-center';
    }
    if (docId) {
      return 'document-library';
    }
    return 'dashboard';
  }

  function handleNotificationNavigate(item) {
    if (!item) return;
    var actionUrl = String(item.getAttribute('data-action-url') || '').trim();
    var docId = item.getAttribute('data-notify-doc') || '';
    var type = item.getAttribute('data-notify-type') || '';
    var slug = resolveNotifyPageSlug(actionUrl, type, docId);

    if (docId && (slug === 'approvals' || slug === 'approvals-esign')) {
      sessionStorage.setItem('dms_open_approvals_doc', docId);
    } else if (docId && slug === 'document-library') {
      sessionStorage.setItem('dms_open_doc', docId);
    }

    loadPage(slug);
  }

  function renderNotifications(items, explicitUnreadCount) {
    var list = byId('dmsNotifyList') || qs('[data-dms-notify-list]');
    items = filterNotificationsByPrefs(Array.isArray(items) ? items : []);

    // Topbar only keeps unread/active alerts.
    items = items.filter(function (item) {
      var status = String(item.status || '').toLowerCase();
      if (status === 'dismissed' || status === 'read') return false;
      var isRead = item.is_read === 1 || item.is_read === true || item.is_read === '1';
      return !isRead;
    });

    if (!getUserPrefs().notifications_enabled) {
      updateNotifyBadge(0);
      if (list) list.innerHTML = '<div class="dms-empty-hint" style="padding:14px;">Notifications are turned off</div>';
      return;
    }

    if (!items.length) {
      if (list) list.innerHTML = '<div class="dms-empty-hint" style="padding:14px;">No new notifications</div>';
      updateNotifyBadge(typeof explicitUnreadCount === 'number' ? explicitUnreadCount : 0);
      return;
    }

    var unread = typeof explicitUnreadCount === 'number' ? explicitUnreadCount : items.length;
    updateNotifyBadge(unread);
    if (!list) return;

    list.innerHTML = items.map(function (item) {
      var type = String(item.type || item.notification_type || item.event_key || 'info');
      var time = formatNotifyTime(item.created_at || item.time || '');
      var priority = String(item.priority || 'normal');
      var actionUrl = String(item.action_url || item.link || '');
      var id = String(item.id || '');
      return '<div class="dms-notify-item is-unread" data-notify-id="' + escapeHtml(id) + '"'
        + ' data-notify-type="' + escapeHtml(type) + '" data-notify-doc="' + escapeHtml(String(item.document_id || '')) + '"'
        + ' data-action-url="' + escapeHtml(actionUrl) + '" data-notify-priority="' + escapeHtml(priority) + '">'
        + '<button type="button" class="dms-notify-item-main" data-dms-notify-open>'
        + '<span class="dms-notify-item-title">' + escapeHtml(item.title || 'Notification') + '</span>'
        + '<span class="dms-notify-item-msg">' + escapeHtml(item.message || item.module || item.module_name || '') + '</span>'
        + '<span class="dms-notify-item-time">' + escapeHtml(time) + (priority && priority !== 'normal' ? ' · ' + escapeHtml(priority) : '') + '</span>'
        + '</button>'
        + '<button type="button" class="dms-notify-dismiss" data-dms-notify-dismiss title="Dismiss" aria-label="Dismiss notification">&times;</button>'
        + '</div>';
    }).join('');
  }

  function loadNotifications() {
    if (window.DMS_DEMO_MODE) {
      renderDemoNotificationsFallback();
      return Promise.resolve();
    }

    // Topbar uses /notifications (unread-only inbox), not the full Settings center payload.
    return apiFetch('notifications')
      .then(function (res) {
        if (res && res.success && res.data && Array.isArray(res.data.items)) {
          renderNotifications(res.data.items, typeof res.data.unread_count === 'number' ? res.data.unread_count : undefined);
          return res.data;
        }
        return apiFetch('notifications/data').then(function (centerRes) {
          var center = centerRes && centerRes.success && centerRes.data ? centerRes.data : null;
          var inbox = center && center.notifications ? center.notifications : null;
          if (inbox && Array.isArray(inbox.items)) {
            renderNotifications(inbox.items, typeof inbox.unread_count === 'number' ? inbox.unread_count : undefined);
            return inbox;
          }
          renderNotifications([]);
          return null;
        });
      })
      .catch(function () {
        renderDemoNotificationsFallback();
        return null;
      });
  }

  function removeNotifyItem(el) {
    if (!el) return;
    var wrap = el.closest('.dms-notify-item') || el;
    if (wrap && wrap.parentNode) wrap.parentNode.removeChild(wrap);
    var list = byId('dmsNotifyList') || qs('[data-dms-notify-list]');
    if (list && !list.querySelector('.dms-notify-item')) {
      list.innerHTML = '<div class="dms-empty-hint" style="padding:14px;">No new notifications</div>';
    }
    var remaining = list ? list.querySelectorAll('.dms-notify-item').length : 0;
    updateNotifyBadge(remaining);
  }

  function initNotifications() {
    document.addEventListener('click', function (e) {
      var openTab = e.target.closest('[data-dms-open-settings-tab]');
      if (openTab) {
        e.preventDefault();
        e.stopPropagation();
        document.querySelectorAll('[data-dms-dropdown-panel]').forEach(function (p) { p.hidden = true; });
        openSettingsTab(openTab.getAttribute('data-dms-open-settings-tab') || 'notifications');
        return;
      }

      var dismissBtn = e.target.closest('[data-dms-notify-dismiss]');
      if (dismissBtn) {
        e.preventDefault();
        e.stopPropagation();
        var row = dismissBtn.closest('.dms-notify-item');
        var id = row ? (parseInt(row.getAttribute('data-notify-id') || '0', 10) || 0) : 0;
        removeNotifyItem(row);
        if (id > 0 && !window.DMS_DEMO_MODE) {
          apiFetch('notifications/dismiss', { method: 'POST', body: { id: id } }).catch(function () {
            apiFetch('notifications/read', { method: 'POST', body: { id: id } }).catch(function () {});
          });
        }
        return;
      }

      var markAll = e.target.closest('[data-dms-notify-mark-all]');
      if (markAll) {
        e.preventDefault();
        e.stopPropagation();
        var list = byId('dmsNotifyList') || qs('[data-dms-notify-list]');
        if (list) list.innerHTML = '<div class="dms-empty-hint" style="padding:14px;">No new notifications</div>';
        updateNotifyBadge(0);
        if (window.DMS_DEMO_MODE) {
          showToast('All notifications marked read', 'success');
          return;
        }
        apiFetch('notifications/read-all', { method: 'POST', body: {} })
          .then(function () {
            loadNotifications();
            showToast('All notifications marked read', 'success');
          })
          .catch(function (err) {
            showToast((err && err.message) || 'Unable to mark notifications read', 'error');
            loadNotifications();
          });
        return;
      }

      var openBtn = e.target.closest('[data-dms-notify-open]');
      var item = openBtn ? openBtn.closest('.dms-notify-item') : e.target.closest('.dms-notify-item');
      if (item && item.closest('[data-dms-dropdown="notify"]') && !e.target.closest('[data-dms-notify-dismiss]')) {
        e.preventDefault();
        e.stopPropagation();
        var nid = parseInt(item.getAttribute('data-notify-id') || '0', 10) || 0;
        var go = function () {
          document.querySelectorAll('[data-dms-dropdown-panel]').forEach(function (p) { p.hidden = true; });
          removeNotifyItem(item);
          handleNotificationNavigate(item);
        };
        if (nid > 0 && !window.DMS_DEMO_MODE) {
          apiFetch('notifications/read', { method: 'POST', body: { id: nid } })
            .catch(function () {})
            .then(go);
        } else {
          go();
        }
      }
    });

    document.addEventListener('click', function (e) {
      var trigger = e.target.closest('[data-dms-dropdown="notify"] [data-dms-dropdown-trigger]');
      if (!trigger) return;
      setTimeout(function () {
        var panel = trigger.closest('[data-dms-dropdown]').querySelector('[data-dms-dropdown-panel]');
        if (panel && !panel.hidden) loadNotifications();
      }, 0);
    });

    if (!getUserPrefs().notifications_enabled) {
      updateNotifyBadge(0);
      return;
    }

    if (!window.DMS_DEMO_MODE) {
      loadNotifications();
      if (!window.__DMS_NOTIFICATION_SYNC_TIMER__) {
        window.__DMS_NOTIFICATION_SYNC_TIMER__ = setInterval(function () {
          if (!document.hidden && getUserPrefs().notifications_enabled) loadNotifications();
        }, 60000);
      }
    } else {
      renderDemoNotificationsFallback();
    }
  }

  function init() {
    initTheme();
    applyUserPrefs(getUserPrefs());
    applyOrganizationAppearance(true);
    if (safeStorageGet(STORAGE_SIDEBAR) === '1' && window.innerWidth > 1023) {
      var shell = getShell();
      if (shell) shell.classList.add('is-sidebar-collapsed');
    }
    updateSidebarCollapseState();
    initShellContext();
    updateDateTime();
    datetimeTimer = setInterval(updateDateTime, 30000);
    bindGlobalCloseHandlers();

    document.addEventListener('dms:page-loaded', function (e) {
      if (e && e.detail && e.detail.page === 'settings') {
        setTimeout(maybeActivateSettingsTab, 0);
      }
    });

    var nav = qs('.dms-sidebar-nav');
    if (nav) nav.addEventListener('click', function (e) {
      var link = e.target.closest('.dms-sidebar-link');
      if (!link) return;
      e.preventDefault();
      loadPage(link.getAttribute('data-page'));
    });

    var content = getPageContainer();
    if (content) content.addEventListener('click', function (e) {
      var retry = e.target.closest('[data-dms-retry]');
      if (retry) loadPage(retry.getAttribute('data-dms-retry') || 'dashboard', { force: true });
    });

    var toggle = byId('dmsSidebarToggle');
    if (toggle) toggle.addEventListener('click', toggleSidebar);
    var collapseBtn = byId('dmsSidebarCollapse');
    if (collapseBtn) collapseBtn.addEventListener('click', toggleSidebar);
    var overlay = qs('.dms-sidebar-overlay');
    if (overlay) overlay.addEventListener('click', closeMobileSidebar);
    var themeWrap = byId('dmsThemeSwitch');
    if (themeWrap) bindThemeSwitch();
    bindProfileUi();

    window.addEventListener('popstate', function () {
      var hash = normalizeSlug(window.location.hash.replace(/^#/, ''));
      loadPage(PAGE_TITLES[hash] ? hash : 'dashboard', { skipHash: true });
    });
    window.addEventListener('resize', function () { if (window.innerWidth > 1023) closeMobileSidebar(); });

    var initial = normalizeSlug(window.location.hash.replace(/^#/, ''));
    loadPage(PAGE_TITLES[initial] ? initial : 'dashboard', { skipHash: !PAGE_TITLES[initial] });
    initGlobalSearch();
    initNotifications();
  }

  window.DMS = {
    loadPage: loadPage,
    showToast: showToast,
    openModal: function (el) {
      if (!el) return;
      el.classList.add('is-open');
      document.body.style.overflow = 'hidden';
    },
    closeDrawer: closeDrawer,
    closeModal: closeModal,
    apiFetch: apiFetch,
    buildApiUrl: buildApiUrl,
    loadNotifications: loadNotifications,
    syncNotificationPages: syncNotificationPages,
    refreshCurrentNotificationCenter: null,
    getUserPrefs: getUserPrefs,
    setUserPrefs: setUserPrefs,
    applyUserPrefs: applyUserPrefs,
    openSettingsTab: openSettingsTab,
    toggleTheme: toggleTheme,
    openDrawer: function (drawerEl, backdropEl) {
      if (backdropEl) backdropEl.classList.add('is-open');
      if (drawerEl) drawerEl.classList.add('is-open');
      document.body.style.overflow = 'hidden';
    },
    getCurrentPage: function () { return currentPage; }
  };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})(window, document);
