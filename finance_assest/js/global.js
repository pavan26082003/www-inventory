/* =========================================================
   ERP GLOBAL JS
   Page injection, shell actions, loaders, no-data/error states
   Shared theme + notification bridge for Settings page
   PHP 7.4 safe project JS. No framework dependency.
========================================================= */
(function (window, document) {
    'use strict';

    var STORAGE_KEYS = {
        sidebar: 'erp_sidebar_collapsed',
        theme: 'erp_theme_mode',
        legacyTheme: 'fincore_theme_mode',
        notifications: 'erp_notifications_enabled',
        dismissedNotifications: 'finance_dismissed_notification_ids',
        lastModule: 'erp_last_module',
        financeSettings: 'finance_shell_settings_json'
    };

    var activeController = null;
    var notificationCountCache = '';

    function byId(id) {
        return document.getElementById(id);
    }

    function qs(selector, root) {
        return (root || document).querySelector(selector);
    }

    function qsa(selector, root) {
        return Array.prototype.slice.call((root || document).querySelectorAll(selector));
    }

    function bool(value) {
        return value === true || value === 1 || value === '1' || value === 'true' || value === 'on' || value === 'yes';
    }

    function escapeHtml(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function refreshIcons() {
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    }

    function safeSetStorage(key, value) {
        try {
            localStorage.setItem(key, value);
        } catch (error) {
            /* localStorage may be blocked; ignore safely */
        }
    }

    function safeGetStorage(key) {
        try {
            return localStorage.getItem(key);
        } catch (error) {
            return null;
        }
    }

    function dispatch(name, detail) {
        document.dispatchEvent(new CustomEvent(name, { detail: detail || {} }));
        window.dispatchEvent(new CustomEvent(name, { detail: detail || {} }));
    }

    function getBody() {
        return document.body;
    }

    function getMainContent() {
        return byId('financeMainContent');
    }

    function getEndpoint() {
        var body = getBody();
        return body ? (body.getAttribute('data-finance-page-endpoint') || '') : '';
    }

    function getInitialModule() {
        var body = getBody();
        return body ? (body.getAttribute('data-initial-module') || 'dashboard') : 'dashboard';
    }

    function getModuleFromUrl() {
        try {
            var url = new URL(window.location.href);
            var module = String(url.searchParams.get('module') || '').trim();
            return module !== '' ? module : '';
        } catch (error) {
            return '';
        }
    }

    function getNavExtrasFromUrl() {
        try {
            var url = new URL(window.location.href);
            return {
                view: String(url.searchParams.get('view') || '').trim(),
                tab: String(url.searchParams.get('tab') || '').trim(),
                lifecycle: String(url.searchParams.get('lifecycle') || '').trim(),
                status: String(url.searchParams.get('status') || '').trim()
            };
        } catch (error) {
            return { view: '', tab: '', lifecycle: '', status: '' };
        }
    }

    function extrasFromButton(btn) {
        if (!btn) {
            return { view: '', tab: '', lifecycle: '', status: '' };
        }
        return {
            view: String(btn.getAttribute('data-finance-view') || '').trim(),
            tab: String(btn.getAttribute('data-finance-tab') || '').trim(),
            lifecycle: String(btn.getAttribute('data-finance-lifecycle') || '').trim(),
            status: String(btn.getAttribute('data-finance-status') || '').trim()
        };
    }

    function applyNavExtras(url, extras) {
        extras = extras || {};
        ['view', 'tab', 'lifecycle', 'status'].forEach(function (key) {
            var value = String(extras[key] || '').trim();
            if (value) {
                url.searchParams.set(key, value);
            } else {
                url.searchParams.delete(key);
            }
        });
        return url;
    }

    function extrasMatch(btn, extras) {
        extras = extras || {};
        var fromBtn = extrasFromButton(btn);
        var keys = ['view', 'tab', 'lifecycle'];
        var hasAny = keys.some(function (key) { return fromBtn[key]; });
        if (!hasAny) {
            return !extras.view && !extras.tab && !extras.lifecycle;
        }
        return keys.every(function (key) {
            if (!fromBtn[key]) {
                return true;
            }
            return fromBtn[key] === String(extras[key] || '');
        });
    }

    function getAuthQuery() {
        var body = getBody();
        var fromBody = body ? String(body.getAttribute('data-finance-auth-query') || '').trim() : '';
        if (fromBody) {
            return fromBody.replace(/^\?/, '');
        }

        try {
            var current = new URL(window.location.href);
            var params = [];
            var keys = ['user_id', 'appuser', 'company_id', 'branch_id', 'email'];
            var i;
            for (i = 0; i < keys.length; i += 1) {
                var value = current.searchParams.get(keys[i]);
                if (value) {
                    params.push(encodeURIComponent(keys[i]) + '=' + encodeURIComponent(value));
                }
            }
            return params.join('&');
        } catch (error) {
            return '';
        }
    }

    function toSameOriginUrl(rawUrl) {
        try {
            var parsed = new URL(String(rawUrl || ''), window.location.href);
            if (parsed.protocol === 'http:' || parsed.protocol === 'https:') {
                parsed.protocol = window.location.protocol;
                parsed.host = window.location.host;
            }
            return parsed;
        } catch (error) {
            return null;
        }
    }

    function applyBridgeQuery(urlObj) {
        if (!urlObj) {
            return urlObj;
        }

        try {
            var current = new URL(window.location.href);
            var keys = ['user_id', 'appuser', 'company_id', 'branch_id', 'email'];
            var i;
            for (i = 0; i < keys.length; i += 1) {
                var value = current.searchParams.get(keys[i]);
                if (value && !urlObj.searchParams.get(keys[i])) {
                    urlObj.searchParams.set(keys[i], value);
                }
            }

            var authQuery = getAuthQuery();
            if (authQuery) {
                var extra = new URLSearchParams(authQuery);
                extra.forEach(function (value, key) {
                    if (value && !urlObj.searchParams.get(key)) {
                        urlObj.searchParams.set(key, value);
                    }
                });
            }
        } catch (error) {
            /* keep original URL if query merging fails */
        }

        return urlObj;
    }

    function buildPageUrl(slug, extras) {
        var endpoint = getEndpoint();
        endpoint = endpoint.replace(/\/+$/, '');
        slug = String(slug || '').replace(/^\/+/, '');
        var pageUrl = endpoint + '/' + encodeURIComponent(slug);
        var url = toSameOriginUrl(pageUrl);

        if (!url) {
            return pageUrl;
        }

        url.searchParams.set('_ui', getAssetVersion());
        applyBridgeQuery(url);
        applyNavExtras(url, extras);
        return url.toString();
    }

    function getFinanceBaseUrl() {
        var endpoint = getEndpoint();
        endpoint = endpoint.replace(/\/+$/, '');

        if (endpoint.slice(-5) === '/page') {
            endpoint = endpoint.slice(0, -5);
        }

        return endpoint;
    }

    function buildFinanceApiUrl(path) {
        var base = getFinanceBaseUrl();
        path = String(path || '').replace(/^\/+/, '');
        var url = toSameOriginUrl(base + '/' + path);

        if (!url) {
            return base + '/' + path;
        }

        applyBridgeQuery(url);
        return url.toString();
    }

    function notificationInitials(source) {
        source = String(source || 'FN').replace(/[^a-zA-Z]/g, '').toUpperCase();

        if (source.length >= 2) {
            return source.slice(0, 2);
        }

        return source || 'FN';
    }


    function getDismissedNotificationIds() {
        var raw = safeGetStorage(STORAGE_KEYS.dismissedNotifications);
        var parsed;

        if (!raw) {
            return {};
        }

        try {
            parsed = JSON.parse(raw);
        } catch (error) {
            return {};
        }

        if (!parsed || typeof parsed !== 'object') {
            return {};
        }

        return parsed;
    }

    function saveDismissedNotificationIds(map) {
        var clean = {};
        var keys = [];

        map = map || {};

        Object.keys(map).forEach(function (key) {
            if (map[key]) {
                keys.push(key);
            }
        });

        keys = keys.slice(-120);

        keys.forEach(function (key) {
            clean[key] = 1;
        });

        safeSetStorage(STORAGE_KEYS.dismissedNotifications, JSON.stringify(clean));
    }

    function rememberDismissedNotification(notificationId) {
        var map;

        notificationId = parseInt(notificationId, 10);

        if (!notificationId) {
            return;
        }

        map = getDismissedNotificationIds();
        map[String(notificationId)] = 1;
        saveDismissedNotificationIds(map);
    }

    function isNotificationDismissedLocally(notificationId) {
        var map;

        notificationId = parseInt(notificationId, 10);

        if (!notificationId) {
            return false;
        }

        map = getDismissedNotificationIds();
        return !!map[String(notificationId)];
    }

    function setNotificationBadge(count) {
        var dot = byId('financeNotificationDot') || qs('.finance-notification-dot');
        var total = parseInt(count, 10);

        if (isNaN(total) || total < 0) {
            total = 0;
        }

        notificationCountCache = String(total);

        if (!dot) {
            return;
        }

        dot.textContent = String(total);

        if (total <= 0) {
            dot.classList.add('is-hidden');
            dot.setAttribute('hidden', 'hidden');
        } else if (getNotificationsEnabled()) {
            dot.classList.remove('is-hidden');
            dot.removeAttribute('hidden');
        }
    }

    function renderFinanceNotifications(items) {
        var panel = byId('financeNotificationPanel');
        var list;

        if (!panel) {
            return;
        }

        list = byId('financeNotificationList');

        if (!list) {
            list = document.createElement('div');
            list.id = 'financeNotificationList';

            while (panel.children.length > 1) {
                panel.removeChild(panel.lastChild);
            }

            panel.appendChild(list);
        }

        items = Array.isArray(items) ? items : [];
        items = items.filter(function (item) {
            return !isNotificationDismissedLocally(item.id || item.notification_id || 0);
        });

        if (!items.length) {
            list.innerHTML = '<div class="finance-notification-empty">No active finance notifications.</div>';
            setNotificationBadge(0);
            refreshIcons();
            return;
        }

        list.innerHTML = items.map(function (item) {
            var notificationId = item.id || item.notification_id || '';
            var requestId = item.request_id || '';
            var title = item.title || 'Finance request';
            var message = item.message || item.description || '';
            var source = item.source_module || 'Finance';
            var createdAt = item.created_at || '';

            return '' +
                '<div class="finance-notification-row" data-finance-open-request="' + escapeHtml(requestId) + '">' +
                    '<i>' + escapeHtml(notificationInitials(source)) + '</i>' +
                    '<div>' +
                        '<div class="finance-notification-headline">' +
                            '<span>' + escapeHtml(title) + '</span>' +
                            '<button type="button" class="finance-notification-dismiss" data-finance-dismiss-notification="' + escapeHtml(notificationId) + '" aria-label="Dismiss notification" title="Dismiss">' +
                                '<i data-lucide="x"></i>' +
                            '</button>' +
                        '</div>' +
                        '<small>' + escapeHtml(message || source) + (createdAt ? ' · ' + escapeHtml(createdAt) : '') + '</small>' +
                    '</div>' +
                '</div>';
        }).join('');

        setNotificationBadge(items.length);
        refreshIcons();
    }

    function loadFinanceNotifications(options) {
        options = options || {};

        if (!getNotificationsEnabled() && !options.force) {
            return Promise.resolve([]);
        }

        return fetch(buildFinanceApiUrl('requests/notifications'), {
            method: 'GET',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status + ' while loading notifications');
                }

                return response.json();
            })
            .then(function (json) {
                var items = json && json.data ? json.data : [];
                renderFinanceNotifications(items);
                return items;
            })
            .catch(function () {
                renderFinanceNotifications([]);
                return [];
            });
    }

    function dismissFinanceNotification(notificationId) {
        var row;
        var list;
        var remaining;

        notificationId = parseInt(notificationId, 10);

        if (!notificationId) {
            return Promise.resolve(false);
        }

        /* Hide immediately in the UI, then sync with DB. This also prevents demo/fallback
           notifications from coming back after refresh while the real table is being prepared. */
        rememberDismissedNotification(notificationId);

        row = qs('[data-finance-dismiss-notification="' + notificationId + '"]');
        if (row) {
            row = row.closest('[data-finance-open-request]');
        }

        if (row && row.parentNode) {
            row.parentNode.removeChild(row);
        }

        list = byId('financeNotificationList');
        remaining = list ? qsa('[data-finance-open-request]', list).length : 0;
        setNotificationBadge(remaining);

        if (list && remaining <= 0) {
            list.innerHTML = '<div class="finance-notification-empty">No active finance notifications.</div>';
        }

        return fetch(buildFinanceApiUrl('requests/notifications/dismiss/' + encodeURIComponent(notificationId)), {
            method: 'POST',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({})
        })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status + ' while dismissing notification');
                }

                return response.json();
            })
            .then(function () {
                return loadFinanceNotifications({ force: true });
            })
            .catch(function () {
                /* Keep the notification hidden for this user even if the server update fails.
                   The request itself is still safe inside the Requests module. */
                return false;
            });
    }

    function moduleLabelFromSlug(slug, extras) {
        extras = extras || {};
        var match = null;
        qsa('[data-finance-route="' + slug + '"]').forEach(function (btn) {
            if (!match && extrasMatch(btn, extras) && btn.classList.contains('finance-nav-child')) {
                match = btn;
            }
        });
        if (!match) {
            match = qs('.finance-nav-parent[data-finance-route="' + slug + '"]') || qs('[data-finance-route="' + slug + '"]');
        }
        var label = match ? match.textContent : slug;

        label = String(label || '').replace(/\s+/g, ' ').trim();

        return label || 'Module';
    }

    function setActiveRoute(slug, extras) {
        extras = extras || {};
        qsa('[data-finance-route]').forEach(function (btn) {
            var sameSlug = btn.getAttribute('data-finance-route') === slug;
            var isChild = btn.classList.contains('finance-nav-child');
            var isParent = btn.classList.contains('finance-nav-parent') || btn.getAttribute('data-finance-nav-parent') === '1';
            if (isChild) {
                btn.classList.toggle('is-active', sameSlug && extrasMatch(btn, extras));
            } else if (isParent) {
                btn.classList.toggle('is-active', sameSlug);
            } else {
                btn.classList.toggle('is-active', sameSlug);
            }
        });

        qsa('[data-nav-group]').forEach(function (group) {
            group.classList.toggle('is-open', group.getAttribute('data-nav-group') === slug);
        });

        var title = byId('financeCurrentModule');
        if (title) {
            title.textContent = moduleLabelFromSlug(slug, extras);
        }

        safeSetStorage(STORAGE_KEYS.lastModule, slug);
    }

    function getActiveRoute() {
        var activeBtn = qs('[data-finance-route].is-active');

        if (activeBtn) {
            return activeBtn.getAttribute('data-finance-route') || 'dashboard';
        }

        return safeGetStorage(STORAGE_KEYS.lastModule) || getInitialModule();
    }

    function loaderHtml(message) {
        return '' +
            '<section class="finance-global-state finance-global-loader" aria-live="polite">' +
                '<div class="finance-loader-ring"></div>' +
                '<strong>' + escapeHtml(message || 'Loading workspace') + '</strong>' +
                '<small>Preparing your finance operations view…</small>' +
            '</section>';
    }

    function emptyHtml(options) {
        options = options || {};

        var icon = options.icon || 'database';
        var title = options.title || 'No data found';
        var message = options.message || 'There is no information available for this section yet.';

        return '' +
            '<section class="finance-global-state finance-empty-state">' +
                '<div class="finance-state-icon"><i data-lucide="' + escapeHtml(icon) + '"></i></div>' +
                '<strong>' + escapeHtml(title) + '</strong>' +
                '<span>' + escapeHtml(message) + '</span>' +
            '</section>';
    }

    function errorHtml(options) {
        options = options || {};

        var title = options.title || 'Unable to load page';
        var message = options.message || 'Please check the route/controller response and try again.';
        var slug = options.slug || '';

        return '' +
            '<section class="finance-global-state finance-error-state">' +
                '<div class="finance-state-icon"><i data-lucide="triangle-alert"></i></div>' +
                '<strong>' + escapeHtml(title) + '</strong>' +
                '<span>' + escapeHtml(message) + '</span>' +
                (slug ? '<button type="button" class="finance-state-action" data-finance-retry="' + escapeHtml(slug) + '">Retry</button>' : '') +
            '</section>';
    }

    function showLoader(message) {
        var target = getMainContent();
        if (!target) {
            return;
        }

        target.innerHTML = loaderHtml(message);
        refreshIcons();
    }

    function showEmpty(options) {
        var target = getMainContent();
        if (!target) {
            return;
        }

        target.innerHTML = emptyHtml(options || {});
        refreshIcons();
    }

    function showError(options) {
        var target = getMainContent();
        if (!target) {
            return;
        }

        target.innerHTML = errorHtml(options || {});
        refreshIcons();
    }

    function executeInjectedScripts(container) {
        var scripts = qsa('script', container);
        var i;

        for (i = 0; i < scripts.length; i += 1) {
            var oldScript = scripts[i];
            if (!oldScript || !oldScript.parentNode) {
                continue;
            }

            try {
                var src = String(oldScript.getAttribute('src') || '');
                var type = String(oldScript.getAttribute('type') || '').toLowerCase();

                if (src && /\/(global|lucide)(\.min)?\.js(\?|$)/i.test(src)) {
                    oldScript.parentNode.removeChild(oldScript);
                    continue;
                }

                if (type && type !== 'text/javascript' && type !== 'application/javascript' && type !== 'module') {
                    continue;
                }

                var newScript = document.createElement('script');
                var attrs = oldScript.attributes || [];
                var a;
                for (a = 0; a < attrs.length; a += 1) {
                    if (attrs[a].name === 'src' && !src) {
                        continue;
                    }
                    newScript.setAttribute(attrs[a].name, attrs[a].value);
                }

                if (src) {
                    newScript.async = false;
                    newScript.src = oldScript.src || src;
                } else {
                    newScript.text = oldScript.textContent || oldScript.text || '';
                }

                oldScript.parentNode.insertBefore(newScript, oldScript);
                oldScript.parentNode.removeChild(oldScript);
            } catch (err) {
                if (window.console && typeof console.warn === 'function') {
                    console.warn('Finance page script failed to start', err);
                }
            }
        }
    }

    function getAssetBase() {
        var body = document.body;
        if (body && body.getAttribute('data-finance-asset-base')) {
            return String(body.getAttribute('data-finance-asset-base') || '').replace(/\/+$/, '');
        }
        var link = document.querySelector('link[href*="fincore-modules.css"]');
        if (link && link.href) {
            return String(link.href).replace(/\/css\/fincore-modules\.css.*$/, '');
        }
        return '';
    }

    function getAssetVersion() {
        var body = document.body;
        var version = body ? String(body.getAttribute('data-finance-asset-version') || '').trim() : '';
        return version || '20260829fix';
    }

    function ensureKpiUnifiedStyles(container) {
        if (!container) {
            return;
        }
        if (document.getElementById('inline-fincore-kpi-unified') || document.getElementById('fincore-kpi-unified-css')) {
            return;
        }

        var existing = container.querySelector('#fincore-kpi-unified-css');
        if (existing) {
            existing.parentNode.removeChild(existing);
        }

        var base = getAssetBase();
        if (!base) {
            return;
        }

        var link = document.createElement('link');
        link.id = 'fincore-kpi-unified-css';
        link.rel = 'stylesheet';
        link.href = base + '/css/fincore-kpi-unified.css?v=' + encodeURIComponent(getAssetVersion());
        container.appendChild(link);
    }

    function loadPage(slug, options) {
        var target = getMainContent();

        options = options || {};
        slug = slug || getInitialModule();

        if (!target) {
            return Promise.reject(new Error('Main content container not found.'));
        }

        var extras = {
            view: options.view || '',
            tab: options.tab || '',
            lifecycle: options.lifecycle || '',
            status: options.status || ''
        };
        setActiveRoute(slug, extras);
        if (options.updateHistory !== false) {
            try {
                var current = new URL(window.location.href);
                current.searchParams.set('module', slug);
                applyNavExtras(current, extras);
                if (options.replace) {
                    window.history.replaceState({ module: slug, extras: extras }, '', current.toString());
                } else {
                    window.history.pushState({ module: slug, extras: extras }, '', current.toString());
                }
            } catch (error) {
                // Ignore history update errors in embedded contexts.
            }
        }
        showLoader('Loading workspace');

        if (activeController && typeof activeController.abort === 'function') {
            activeController.abort();
        }

        if (window.AbortController) {
            activeController = new AbortController();
        } else {
            activeController = null;
        }

        dispatch('erp:before-page-load', {
            slug: slug
        });

        return fetch(buildPageUrl(slug, extras), {
            method: 'GET',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            signal: activeController ? activeController.signal : undefined
        })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status + ' while loading ' + slug);
                }

                return response.text();
            })
            .then(function (html) {
                html = String(html || '').trim();

                if (!html) {
                    showEmpty({
                        title: 'No data found',
                        message: 'This module returned an empty response.',
                        icon: 'database'
                    });
                    return;
                }

                target.innerHTML = html;
                target.scrollTop = 0;
                ensureKpiUnifiedStyles(target);

                try {
                    executeInjectedScripts(target);
                } catch (scriptErr) {
                    if (window.console && typeof console.warn === 'function') {
                        console.warn('Finance page scripts failed', scriptErr);
                    }
                }
                refreshIcons();

                dispatch('erp:page-loaded', {
                    slug: slug,
                    target: target
                });

                applyFinanceLanguage(window.financeShellSettings || {});
                if (window.FinCoreI18n && typeof window.FinCoreI18n.applyToContainer === 'function') {
                    window.FinCoreI18n.applyToContainer(
                        (window.financeShellSettings || {}).language || 'English (India)',
                        target
                    );
                }
            })
            .catch(function (error) {
                if (error && error.name === 'AbortError') {
                    return;
                }

                showError({
                    slug: slug,
                    title: 'Page load failed',
                    message: error && error.message ? error.message : 'Unknown error while loading page.'
                });

                dispatch('erp:page-error', {
                    slug: slug,
                    error: error
                });
            });
    }

    function getTheme() {
        return document.body && document.body.classList.contains('finance-dark-mode') ? 'dark' : 'light';
    }

    function resolveThemePref(theme) {
        var pref = String(theme || 'light').toLowerCase();
        if (pref === 'system') {
            return (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
        }
        return pref === 'dark' ? 'dark' : 'light';
    }

    var PENDING_APPEARANCE_KEY = 'finance_pending_appearance_json';

    function readPendingAppearance() {
        try {
            var raw = window.sessionStorage.getItem(PENDING_APPEARANCE_KEY);
            return raw ? JSON.parse(raw) : null;
        } catch (e) {
            return null;
        }
    }

    function writePendingAppearance(settings) {
        settings = settings || {};
        try {
            window.sessionStorage.setItem(PENDING_APPEARANCE_KEY, JSON.stringify({
                appearance: settings.appearance || settings.theme || '',
                accent_color: settings.accent_color || settings.accent || '',
                ui_density: settings.ui_density || settings.density || '',
                ui_radius: settings.ui_radius || settings.radius || '',
                ui_motion: settings.ui_motion || settings.motion || '',
                ui_header: settings.ui_header || settings.header || '',
                ui_contrast: settings.ui_contrast || settings.contrast || ''
            }));
        } catch (e) {}
    }

    function clearPendingAppearance() {
        try {
            window.sessionStorage.removeItem(PENDING_APPEARANCE_KEY);
        } catch (e) {}
    }

    function mergePendingAppearance(settings) {
        var pending = readPendingAppearance();
        var merged = settings || {};
        var key;
        if (!pending || typeof pending !== 'object') {
            return merged;
        }
        merged = Object.assign({}, merged);
        for (key in pending) {
            if (pending.hasOwnProperty(key) && pending[key]) {
                merged[key] = pending[key];
            }
        }
        return merged;
    }

    function applyAppearanceChrome(settings) {
        settings = settings || {};
        var root = document.documentElement;
        var accent = String(settings.accent_color || settings.accent || 'slate').toLowerCase();
        var density = String(settings.ui_density || settings.density || 'comfortable').toLowerCase();
        var radius = String(settings.ui_radius || settings.radius || 'soft').toLowerCase();
        var motion = String(settings.ui_motion || settings.motion || 'full').toLowerCase();
        var header = String(settings.ui_header || settings.header || 'solid').toLowerCase();
        var contrast = String(settings.ui_contrast || settings.contrast || 'standard').toLowerCase();

        root.setAttribute('data-finance-accent', accent);
        root.setAttribute('data-density', density);
        root.setAttribute('data-radius', radius);
        root.setAttribute('data-motion', motion);
        root.setAttribute('data-header', header);
        root.setAttribute('data-contrast', contrast);
        root.setAttribute('data-theme-pref', String(settings.appearance || settings.theme || 'light').toLowerCase());
    }

    function applyTheme(theme, options) {
        var pref = String(theme || 'light').toLowerCase();
        var nextTheme = resolveThemePref(pref);
        var changed = getTheme() !== nextTheme;

        options = options || {};
        document.documentElement.setAttribute('data-theme-pref', pref === 'system' ? 'system' : nextTheme);

        if (nextTheme === 'dark') {
            document.body.classList.add('finance-dark-mode');
            document.documentElement.setAttribute('data-theme', 'dark');
            document.documentElement.setAttribute('data-ams-theme', 'dark');
        } else {
            document.body.classList.remove('finance-dark-mode');
            document.documentElement.setAttribute('data-theme', 'light');
            document.documentElement.setAttribute('data-ams-theme', 'light');
        }

        safeSetStorage(STORAGE_KEYS.theme, nextTheme);
        safeSetStorage(STORAGE_KEYS.legacyTheme, nextTheme);

        updateShellIcons();

        if (!options.silent) {
            dispatch('erp:theme-changed', {
                theme: nextTheme,
                appearance: nextTheme,
                changed: changed
            });

            dispatch('finance:theme-changed', {
                theme: nextTheme,
                appearance: nextTheme,
                changed: changed
            });
        }

        return nextTheme;
    }

    function toggleTheme() {
        return applyTheme(getTheme() === 'dark' ? 'light' : 'dark');
    }

    function getNotificationEnabledFromSettings(settings) {
        var hasAnyNotificationField = false;
        var enabled = true;

        settings = settings || {};

        if (settings.hasOwnProperty('notifications_enabled')) {
            hasAnyNotificationField = true;
            enabled = bool(settings.notifications_enabled);
        }

        if (settings.hasOwnProperty('all_notifications')) {
            hasAnyNotificationField = true;
            enabled = enabled && bool(settings.all_notifications);
        }

        if (settings.hasOwnProperty('system_notifications')) {
            hasAnyNotificationField = true;
            enabled = enabled && bool(settings.system_notifications);
        }

        if (!hasAnyNotificationField) {
            return null;
        }

        return enabled;
    }

    function getNotificationsEnabled() {
        if (document.body && document.body.classList.contains('finance-notifications-disabled')) {
            return false;
        }

        return safeGetStorage(STORAGE_KEYS.notifications) !== '0';
    }

    function applyNotificationState(settings, options) {
        var notificationBtn = byId('financeNotificationBtn');
        var dot = byId('financeNotificationDot') || qs('.finance-notification-dot');
        var panel = byId('financeNotificationPanel');
        var enabled;

        options = options || {};
        enabled = typeof settings === 'boolean' ? settings : getNotificationEnabledFromSettings(settings || {});

        if (enabled === null) {
            enabled = safeGetStorage(STORAGE_KEYS.notifications) !== '0';
        }

        if (dot && !notificationCountCache) {
            notificationCountCache = dot.textContent || '0';
        }

        if (enabled) {
            document.body.classList.remove('finance-notifications-disabled');

            if (notificationBtn) {
                notificationBtn.classList.remove('is-muted');
                notificationBtn.setAttribute('aria-disabled', 'false');
                notificationBtn.setAttribute('title', 'Notifications');
            }

            if (dot) {
                dot.classList.remove('is-hidden');
                dot.removeAttribute('hidden');
                if (!dot.textContent || dot.textContent === '0') {
                    dot.textContent = notificationCountCache || '1';
                }
            }

            if (panel) {
                panel.classList.remove('is-disabled');
            }

            safeSetStorage(STORAGE_KEYS.notifications, '1');
        } else {
            document.body.classList.add('finance-notifications-disabled');

            if (notificationBtn) {
                notificationBtn.classList.add('is-muted');
                notificationBtn.setAttribute('aria-disabled', 'true');
                notificationBtn.setAttribute('title', 'Notifications disabled in Settings');
            }

            if (dot) {
                dot.classList.add('is-hidden');
                dot.setAttribute('hidden', 'hidden');
            }

            if (panel) {
                panel.classList.remove('is-open');
                panel.classList.add('is-disabled');
            }

            safeSetStorage(STORAGE_KEYS.notifications, '0');
        }

        if (!options.silent) {
            dispatch('erp:notifications-changed', {
                enabled: enabled,
                settings: settings || {}
            });

            dispatch('finance:notifications-changed', {
                enabled: enabled,
                settings: settings || {}
            });
        }

        return enabled;
    }

    function getCurrencyMeta(settings) {
        settings = settings || window.financeShellSettings || {};

        var currencyText = String(settings.currency || settings.currency_label || settings.base_currency || 'INR - Indian Rupee');
        var code = String(settings.base_currency || '').toUpperCase();

        if (!/^[A-Z]{3}$/.test(code)) {
            if (/^USD|US DOLLAR/i.test(currencyText)) {
                code = 'USD';
            } else if (/^GBP|POUND/i.test(currencyText)) {
                code = 'GBP';
            } else if (/^AED|DIRHAM/i.test(currencyText)) {
                code = 'AED';
            } else {
                code = 'INR';
            }
        }

        var symbolMap = {
            INR: '₹',
            USD: '$',
            GBP: '£',
            AED: 'AED '
        };
        var localeMap = {
            INR: 'en-IN',
            USD: 'en-US',
            GBP: 'en-GB',
            AED: 'en-AE'
        };

        return {
            code: code,
            symbol: symbolMap[code] || (code + ' '),
            locale: localeMap[code] || 'en-IN'
        };
    }

    function languageToLang(language) {
        language = String(language || '').toLowerCase();

        if (language.indexOf('hindi') !== -1) {
            return 'hi';
        }
        if (language.indexOf('telugu') !== -1) {
            return 'te';
        }
        if (language.indexOf('tamil') !== -1) {
            return 'ta';
        }
        if (language.indexOf('us') !== -1) {
            return 'en-US';
        }

        return 'en-IN';
    }

    function formatMoney(value, options) {
        options = options || {};
        var meta = getCurrencyMeta(window.financeShellSettings || {});
        var num = Number(value || 0);

        if (!isFinite(num)) {
            num = 0;
        }

        if (options.compact) {
            var abs = Math.abs(num);

            if (abs >= 10000000) {
                return meta.symbol + (num / 10000000).toFixed(2) + ' Cr';
            }
            if (abs >= 100000) {
                return meta.symbol + (num / 100000).toFixed(2) + ' L';
            }
        }

        var minFrac = options.minimumFractionDigits !== undefined ? options.minimumFractionDigits : 2;
        var maxFrac = options.maximumFractionDigits !== undefined ? options.maximumFractionDigits : 2;

        return meta.symbol + num.toLocaleString(meta.locale, {
            minimumFractionDigits: minFrac,
            maximumFractionDigits: maxFrac
        });
    }

    function formatNumber(value) {
        var meta = getCurrencyMeta(window.financeShellSettings || {});
        var num = Number(value || 0);

        if (!isFinite(num)) {
            num = 0;
        }

        return num.toLocaleString(meta.locale);
    }

    function parseFinanceDate(value) {
        if (value instanceof Date) {
            return value;
        }

        var date = new Date(value || Date.now());

        if (isNaN(date.getTime())) {
            date = new Date();
        }

        return date;
    }

    function formatFinanceDate(value, options) {
        options = options || {};
        var settings = window.financeShellSettings || {};
        var date = parseFinanceDate(value);
        var tz = String(settings.timezone || 'Asia/Kolkata');
        var fmt = String(settings.date_format || '25 May 2026');
        var locale = getCurrencyMeta(settings).locale;
        var intlOptions = {
            timeZone: tz,
            year: 'numeric',
            month: fmt === '25/05/2026' || fmt === '2026-05-25' ? '2-digit' : 'long',
            day: '2-digit'
        };

        try {
            if (fmt === '2026-05-25') {
                return new Intl.DateTimeFormat('en-CA', {
                    timeZone: tz,
                    year: 'numeric',
                    month: '2-digit',
                    day: '2-digit'
                }).format(date);
            }

            if (fmt === '25/05/2026') {
                return new Intl.DateTimeFormat(locale, {
                    timeZone: tz,
                    year: 'numeric',
                    month: '2-digit',
                    day: '2-digit'
                }).format(date);
            }

            if (fmt.indexOf('May 25') === 0) {
                return new Intl.DateTimeFormat(locale, {
                    timeZone: tz,
                    month: 'long',
                    day: 'numeric',
                    year: 'numeric'
                }).format(date);
            }

            return new Intl.DateTimeFormat(locale, {
                timeZone: tz,
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            }).format(date);
        } catch (error) {
            return date.toLocaleDateString(locale);
        }
    }

    function formatFinanceDateTime(value, options) {
        options = options || {};
        var settings = window.financeShellSettings || {};
        var date = parseFinanceDate(value);
        var tz = String(settings.timezone || 'Asia/Kolkata');
        var locale = getCurrencyMeta(settings).locale;
        var datePart = formatFinanceDate(date, options);
        var timePart = new Intl.DateTimeFormat(locale, {
            timeZone: tz,
            hour: '2-digit',
            minute: '2-digit',
            hour12: true
        }).format(date);

        return datePart + ' · ' + timePart + ' (' + tz + ')';
    }

    function applyFinanceLanguage(settings) {
        settings = settings || window.financeShellSettings || {};

        if (window.FinCoreI18n && typeof window.FinCoreI18n.apply === 'function') {
            window.FinCoreI18n.apply(settings.language || 'English (India)');
        }
    }

    function applyOperationalSettings(settings, options) {
        settings = settings || {};
        options = options || {};

        var body = document.body;
        var meta = getCurrencyMeta(settings);

        if (body) {
            body.setAttribute('data-finance-currency', meta.code);
            body.setAttribute('data-finance-currency-symbol', meta.symbol.trim());
            body.setAttribute('data-finance-locale', meta.locale);
            body.setAttribute('data-finance-date-format', String(settings.date_format || '25 May 2026'));
            body.setAttribute('data-finance-timezone', String(settings.timezone || 'Asia/Kolkata'));
            body.setAttribute('data-finance-language', String(settings.language || 'English (India)'));
            body.setAttribute('data-finance-posting-mode', String(settings.posting_mode || 'Approval first'));
            body.setAttribute('data-finance-fy-start', String(settings.financial_year_start || 'April'));
            body.classList.remove('finance-lang-hi', 'finance-lang-te', 'finance-lang-ta', 'finance-lang-hindi', 'finance-lang-telugu', 'finance-lang-tamil');

            var langCode = window.FinCoreI18n && typeof window.FinCoreI18n.resolveLang === 'function'
                ? window.FinCoreI18n.resolveLang(settings.language)
                : languageToLang(settings.language);

            if (langCode === 'hi') {
                body.classList.add('finance-lang-hi');
            } else if (langCode === 'te') {
                body.classList.add('finance-lang-te');
            } else if (langCode === 'ta') {
                body.classList.add('finance-lang-ta');
            }
        }

        if (document.documentElement) {
            document.documentElement.lang = languageToLang(settings.language);
        }

        try {
            safeSetStorage(STORAGE_KEYS.financeSettings, JSON.stringify(settings));
        } catch (error) {
            /* ignore */
        }

        updateSettingsContextStrip(settings, meta);

        applyFinanceLanguage(settings);

        if (!options.silent) {
            dispatch('finance:operational-settings-changed', {
                settings: settings,
                meta: meta
            });
        }
    }

    function updateSettingsContextStrip(settings, meta) {
        var strip = byId('financeSettingsContextStrip');

        if (!strip) {
            return;
        }

        settings = settings || {};
        meta = meta || getCurrencyMeta(settings);

        var parts = [
            meta.code,
            settings.timezone || 'Asia/Kolkata',
            settings.posting_mode || 'Approval first'
        ];

        strip.textContent = parts.join(' · ');
        strip.setAttribute('title', [
            'Currency: ' + (settings.currency || meta.code),
            'Language: ' + (settings.language || 'English (India)'),
            'Date format: ' + (settings.date_format || '25 May 2026'),
            'FY starts: ' + (settings.financial_year_start || 'April')
        ].join('\n'));
    }

    function reloadActiveModuleForSettings() {
        var slug = getActiveRoute();

        if (!slug || slug === 'settings') {
            return;
        }

        loadPage(slug, {
            replace: true
        });
    }

    function applyShellSettings(settings, options) {
        settings = mergePendingAppearance(settings || {});
        options = options || {};

        window.financeShellSettings = settings;

        if (options.skipReload === true && options.silent !== true) {
            writePendingAppearance(settings);
        }

        applyAppearanceChrome(settings);

        if (settings.appearance || settings.theme) {
            applyTheme(settings.appearance || settings.theme, {
                silent: options.silent
            });
        }

        applyNotificationState(settings, {
            silent: options.silent
        });

        applyOperationalSettings(settings, {
            silent: options.silent
        });

        dispatch('finance:settings-applied', {
            settings: settings
        });

        if (options.skipReload !== true && options.silent !== true) {
            reloadActiveModuleForSettings();
        }

        return settings;
    }

    function fetchWithTimeout(url, options, timeoutMs) {
        options = options || {};
        timeoutMs = timeoutMs || 8000;

        var controller = window.AbortController ? new AbortController() : null;
        if (controller) {
            options.signal = controller.signal;
        }

        var timer = window.setTimeout(function () {
            if (controller) {
                controller.abort();
            }
        }, timeoutMs);

        return fetch(url, options).then(function (response) {
            window.clearTimeout(timer);
            return response;
        }, function (error) {
            window.clearTimeout(timer);
            throw error;
        });
    }

    function loadDbShellSettings() {
        var url = buildFinanceApiUrl('settings/shell');
        var initialSettings = window.__FINANCE_INITIAL_SETTINGS__ || null;

        if (initialSettings && typeof initialSettings === 'object') {
            applyShellSettings(initialSettings, { silent: true });
        }

        return fetchWithTimeout(url, {
            method: 'GET',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        }, 8000)
            .then(function (response) {
                return response.text().then(function (text) {
                    var json = null;

                    try {
                        json = text ? JSON.parse(text) : null;
                    } catch (error) {
                        json = null;
                    }

                    if (!response.ok || !json || json.success === false) {
                        return null;
                    }

                    return json;
                });
            })
            .then(function (json) {
                if (json && json.data && json.data.settings) {
                    applyShellSettings(mergePendingAppearance(json.data.settings), { silent: true });
                }

                return json;
            })
            .catch(function () {
                return null;
            });
    }

    function shellSvgIcon(name) {
        if (name === 'sun') {
            return '<svg class="finance-top-icon-svg" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>';
        }
        if (name === 'moon') {
            return '<svg class="finance-top-icon-svg" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>';
        }
        return '';
    }

    function updateShellIcons() {
        var collapseBtn = byId('financeSidebarCollapse');
        var themeBtn = byId('financeThemeToggle');

        if (collapseBtn) {
            collapseBtn.innerHTML = document.body.classList.contains('finance-sidebar-collapsed')
                ? '<i data-lucide="chevron-right"></i>'
                : '<i data-lucide="chevron-left"></i>';
        }

        if (themeBtn) {
            themeBtn.innerHTML = getTheme() === 'dark'
                ? shellSvgIcon('sun')
                : shellSvgIcon('moon');
        }

        refreshIcons();
    }

    function applySavedShellState() {
        var savedSidebar = safeGetStorage(STORAGE_KEYS.sidebar);
        var savedTheme = safeGetStorage(STORAGE_KEYS.theme) || safeGetStorage(STORAGE_KEYS.legacyTheme) || 'light';
        var savedNotifications = safeGetStorage(STORAGE_KEYS.notifications);

        if (savedSidebar === '1') {
            document.body.classList.add('finance-sidebar-collapsed');
        }

        applyTheme(savedTheme === 'dark' ? 'dark' : 'light', {
            silent: true
        });

        applyNotificationState(savedNotifications === '0' ? false : true, {
            silent: true
        });

        updateShellIcons();
    }

    function toggleSidebar() {
        document.body.classList.toggle('finance-sidebar-collapsed');

        safeSetStorage(
            STORAGE_KEYS.sidebar,
            document.body.classList.contains('finance-sidebar-collapsed') ? '1' : '0'
        );

        updateShellIcons();
    }

    function closeNotificationPanel() {
        var panel = byId('financeNotificationPanel');
        if (panel) {
            panel.classList.remove('is-open');
        }
    }

    function toggleNotificationPanel(event) {
        var panel = byId('financeNotificationPanel');

        if (event) {
            event.preventDefault();
            event.stopPropagation();
        }

        if (!panel) {
            return;
        }

        if (!getNotificationsEnabled()) {
            closeNotificationPanel();
            showToast('Notifications are disabled in Settings.', 'info');
            return;
        }

        panel.classList.toggle('is-open');
    }

    function closeMobileSidebar() {
        var sidebar = byId('financeSidebar');
        if (sidebar) {
            sidebar.classList.remove('is-open');
        }
    }

    function openMobileSidebar() {
        var sidebar = byId('financeSidebar');
        if (sidebar) {
            sidebar.classList.add('is-open');
        }
    }

    function openModal(options) {
        options = options || {};

        var backdrop = byId('financeModalBackdrop');
        var title = byId('financeModalTitle');
        var subtitle = byId('financeModalSubTitle');
        var body = byId('financeModalBody');

        if (!backdrop || !body) {
            return;
        }

        if (title) {
            title.textContent = options.title || 'Details';
        }

        if (subtitle) {
            subtitle.textContent = options.subtitle || '';
        }

        body.innerHTML = options.html || '';
        backdrop.hidden = false;
        backdrop.style.display = 'flex';

        refreshIcons();
    }

    function closeModal() {
        var backdrop = byId('financeModalBackdrop');
        var body = byId('financeModalBody');

        if (!backdrop) {
            return;
        }

        backdrop.hidden = true;
        backdrop.style.display = 'none';

        if (body) {
            body.innerHTML = '';
        }
    }

    function ensureToastHost() {
        var host = byId('financeToastHost');

        if (!host) {
            host = document.createElement('div');
            host.id = 'financeToastHost';
            host.className = 'finance-toast-host';
            document.body.appendChild(host);
        }

        return host;
    }

    function showToast(message, type) {
        var host = ensureToastHost();
        var toast = document.createElement('div');
        var icon = 'info';

        if (type === 'success') {
            icon = 'check-circle-2';
        } else if (type === 'danger' || type === 'error') {
            icon = 'x-circle';
        }

        toast.className = 'finance-toast finance-toast-' + (type || 'info');
        toast.innerHTML = '' +
            '<i data-lucide="' + icon + '"></i>' +
            '<span>' + escapeHtml(message || 'Done') + '</span>';

        host.appendChild(toast);
        refreshIcons();

        window.setTimeout(function () {
            toast.classList.add('is-hiding');
            window.setTimeout(function () {
                if (toast.parentNode) {
                    toast.parentNode.removeChild(toast);
                }
            }, 240);
        }, 2800);
    }

    var shellEventsBound = false;

    function bindShellEvents() {
        if (shellEventsBound) {
            return;
        }
        shellEventsBound = true;

        var collapseBtn = byId('financeSidebarCollapse');
        var themeBtn = byId('financeThemeToggle');
        var notificationBtn = byId('financeNotificationBtn');
        var mobileMenu = byId('financeMobileMenu');
        var modalClose = byId('financeModalClose');
        var modalBackdrop = byId('financeModalBackdrop');

        if (collapseBtn) {
            collapseBtn.addEventListener('click', function (event) {
                event.preventDefault();
                event.stopPropagation();
                toggleSidebar();
            });
        }

        if (themeBtn) {
            themeBtn.addEventListener('click', function (event) {
                event.preventDefault();
                event.stopPropagation();
                toggleTheme();
            });
        }

        if (notificationBtn) {
            notificationBtn.addEventListener('click', toggleNotificationPanel);
        }

        if (mobileMenu) {
            mobileMenu.addEventListener('click', function (event) {
                event.preventDefault();
                event.stopPropagation();

                var sidebar = byId('financeSidebar');
                if (sidebar && sidebar.classList.contains('is-open')) {
                    closeMobileSidebar();
                } else {
                    openMobileSidebar();
                }
            });
        }

        if (modalClose) {
            modalClose.addEventListener('click', function (event) {
                event.preventDefault();
                closeModal();
            });
        }

        if (modalBackdrop) {
            modalBackdrop.addEventListener('click', function (event) {
                if (event.target === modalBackdrop) {
                    closeModal();
                }
            });
        }

        document.addEventListener('finance:operational-settings-changed', function () {
            reloadActiveModuleForSettings();
        });

        document.addEventListener('finance:settings-saved', function (event) {
            var detail = event.detail || {};
            if (detail.settings) {
                applyShellSettings(detail.settings, {
                    silent: !!detail.silent,
                    skipReload: !!detail.skipReload
                });
            }
        });

        document.addEventListener('erp:page-loaded', function () {
            if (window.financeShellSettings) {
                applyOperationalSettings(window.financeShellSettings, { silent: true });
                applyFinanceLanguage(window.financeShellSettings);
            }
        });

        document.addEventListener('click', function (event) {
            var dismissNotificationBtn = event.target.closest('[data-finance-dismiss-notification]');
            var openRequestRow = event.target.closest('[data-finance-open-request]');
            var routeBtn = event.target.closest('[data-finance-route]');
            var retryBtn = event.target.closest('[data-finance-retry]');

            if (dismissNotificationBtn) {
                event.preventDefault();
                event.stopPropagation();
                dismissFinanceNotification(dismissNotificationBtn.getAttribute('data-finance-dismiss-notification'));
                return;
            }

            if (openRequestRow && event.target.closest('#financeNotificationPanel')) {
                event.preventDefault();
                loadPage('requests');
                closeNotificationPanel();
                return;
            }

            if (routeBtn) {
                event.preventDefault();
                var extras = extrasFromButton(routeBtn);
                loadPage(routeBtn.getAttribute('data-finance-route'), extras);
                closeMobileSidebar();
                closeNotificationPanel();
                return;
            }

            if (retryBtn) {
                event.preventDefault();
                loadPage(retryBtn.getAttribute('data-finance-retry'));
                return;
            }

            if (!event.target.closest('#financeNotificationPanel') && !event.target.closest('#financeNotificationBtn')) {
                closeNotificationPanel();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeNotificationPanel();
                closeMobileSidebar();
                closeModal();
            }
        });

        window.addEventListener('popstate', function () {
            var moduleFromUrl = getModuleFromUrl() || getActiveRoute();
            var extras = getNavExtrasFromUrl();
            extras.updateHistory = false;
            loadPage(moduleFromUrl, extras);
        });
    }

    function init() {
        var initialModule = getModuleFromUrl() || getInitialModule();
        var initialSettings = window.__FINANCE_INITIAL_SETTINGS__ || null;
        var savedSidebar = safeGetStorage(STORAGE_KEYS.sidebar);

        if (savedSidebar === '1') {
            document.body.classList.add('finance-sidebar-collapsed');
        }

        if (!initialSettings || typeof initialSettings !== 'object') {
            applySavedShellState();
        } else {
            applyShellSettings(mergePendingAppearance(initialSettings), { silent: true });
            updateShellIcons();
        }

        bindShellEvents();
        refreshIcons();
        showLoader('Loading workspace');
        var initialExtras = getNavExtrasFromUrl();
        initialExtras.replace = true;
        loadPage(initialModule, initialExtras);
        loadFinanceNotifications({ force: true });
        loadDbShellSettings();
    }


    /* Public alias for finance injected page loading. */
    function loadFinancePageAlias(slug) {
        return loadPage(slug);
    }

    window.loadFinancePage = loadFinancePageAlias;
    window.financeLoadPage = loadFinancePageAlias;

    window.financeShellGetTheme = getTheme;
    window.financeShellApplyTheme = applyTheme;
    window.financeShellGetNotificationsEnabled = getNotificationsEnabled;
    window.financeShellApplyNotifications = applyNotificationState;
    window.financeShellApplySettings = applyShellSettings;
    window.financeShellRefreshSettings = loadDbShellSettings;
    window.financeShellClearPendingAppearance = clearPendingAppearance;
    window.financeShellGetSettings = function () {
        return window.financeShellSettings || {};
    };
    window.financeFormatMoney = formatMoney;
    window.financeFormatDate = formatFinanceDate;
    window.financeFormatDateTime = formatFinanceDateTime;

    window.FinERP = {
        loadPage: loadPage,
        loadFinancePage: loadFinancePageAlias,
        showLoader: showLoader,
        showEmpty: showEmpty,
        showError: showError,
        showToast: showToast,
        openModal: openModal,
        closeModal: closeModal,
        refreshIcons: refreshIcons,
        getTheme: getTheme,
        applyTheme: applyTheme,
        applySettings: applyShellSettings,
        getSettings: function () {
            return window.financeShellSettings || {};
        },
        formatMoney: formatMoney,
        formatNumber: formatNumber,
        formatDate: formatFinanceDate,
        formatDateTime: formatFinanceDateTime,
        getCurrencyMeta: getCurrencyMeta,
        applyNotifications: applyNotificationState,
        getNotificationsEnabled: getNotificationsEnabled,
        loadNotifications: loadFinanceNotifications,
        dismissNotification: dismissFinanceNotification
    };

    window.FinCore = window.FinERP;

    document.addEventListener('DOMContentLoaded', init);

}(window, document));
