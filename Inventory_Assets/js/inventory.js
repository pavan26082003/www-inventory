(function () {
    'use strict';

    var app = document.getElementById('inventoryApp');
    if (!app) {
        return;
    }

    if (!window.fetch.__inventoryCsrf) {
        var nativeFetch = window.fetch.bind(window);
        function inventoryCsrfToken() {
            var match = document.cookie.match(/(?:^|; )rise_csrf_cookie=([^;]+)/);
            if (match) {
                return decodeURIComponent(match[1]);
            }
            return app.getAttribute('data-csrf-hash') || '';
        }
        function rememberInventoryCsrf(value) {
            if (value) {
                app.setAttribute('data-csrf-hash', value);
            }
        }
        function inventoryFetch(input, init) {
            var options = init ? Object.assign({}, init) : {};
            var method = String(options.method || (input && input.method) || 'GET').toUpperCase();
            var rawUrl = typeof input === 'string' ? input : ((input && input.url) || '');
            var sameOrigin = rawUrl === '' || rawUrl.charAt(0) === '/' || rawUrl.indexOf(window.location.origin) === 0;
            if (sameOrigin && method !== 'GET' && method !== 'HEAD' && method !== 'OPTIONS') {
                var headers = new Headers(options.headers || (input && input.headers) || undefined);
                var token = inventoryCsrfToken();
                var headerName = app.getAttribute('data-csrf-header') || 'X-CSRF-TOKEN';
                if (token && !headers.has(headerName) && !headers.has('X-CSRF-TOKEN')) {
                    headers.set(headerName, token);
                    headers.set('X-CSRF-TOKEN', token);
                }
                options.headers = headers;
                var tokenName = app.getAttribute('data-csrf-name') || 'rise_csrf_token';
                if (token && typeof options.body === 'string' && options.body.charAt(0) === '{') {
                    try {
                        var payload = JSON.parse(options.body);
                        if (payload && typeof payload === 'object' && !payload[tokenName]) {
                            payload[tokenName] = token;
                            options.body = JSON.stringify(payload);
                        }
                    } catch (ignore) {}
                }
            }
            return nativeFetch(input, options).then(function (response) {
                var next = response.headers.get('X-CSRF-TOKEN') || response.headers.get(app.getAttribute('data-csrf-header') || 'X-CSRF-TOKEN');
                rememberInventoryCsrf(next);
                return response;
            });
        }
        inventoryFetch.__inventoryCsrf = true;
        window.fetch = inventoryFetch;
    }

    var pageUrl = app.getAttribute('data-page-url') || '';
    var homeUrl = app.getAttribute('data-home-url') || '';
    var defaultPage = app.getAttribute('data-active-page') || 'dashboard';
    var notificationsUrl = app.getAttribute('data-notifications-url') || '';
    var notificationsReadUrl = app.getAttribute('data-notifications-read-url') || '';
    var notificationsReadAllUrl = app.getAttribute('data-notifications-read-all-url') || '';

    var pageContent = document.getElementById('inventoryPageContent');
    var inventoryMain = document.getElementById('inventoryMain');
    var pageLoader = document.getElementById('inventoryPageLoader');
    var pageLoaderTitle = document.getElementById('inventoryPageLoaderTitle');
    var pageLoaderText = document.getElementById('inventoryPageLoaderText');
    var pageTitle = document.getElementById('inventoryPageTitle');
    var pageSubtitle = document.getElementById('inventoryPageSubtitle');
    var themeToggle = document.getElementById('inventoryThemeToggle');
    var dateTimeEl = document.getElementById('inventoryDateTime');
    var mobileMenu = document.getElementById('inventoryMobileMenu');
    var backdrop = document.getElementById('inventoryBackdrop');
    var profileWrap = document.getElementById('inventoryProfileWrap');
    var profileToggle = document.getElementById('inventoryProfileToggle');
    var profileMenu = document.getElementById('inventoryProfileMenu');
    var notificationToggle = document.getElementById('inventoryNotificationToggle');
    var notificationBadge = document.getElementById('inventoryNotificationBadge');

    var notificationMenu = null;
    var notificationState = {
        loaded: false,
        loading: false,
        unreadCount: 0,
        items: []
    };

    function refreshIcons() {
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    }

    /* Custom Inventory scrollbars.
     * Windows/Chromium may keep native arrow buttons even when
     * ::-webkit-scrollbar-button is styled away.  Managed vertical scroll
     * areas therefore hide the native scrollbar entirely and use a small
     * fixed overlay rail/thumb that follows the active Inventory accent. */
    var customScrollbarSelectors = [
        '.inv-nav',
        '.inv-main',
        '.src-results',
        '.src-cart',
        '.src-catalog',
        '.si-body',
        '.inventory-items-layer .si-body',
        '.sws-body',
        '.sbom-drawer-body',
        '.inv-notification-list',
        '.wms-modal-body',
        '.isp-scroll-area',
        '.ilu-match-list',
        '.ilu-history-list'
    ];
    var customScrollbars = [];
    var customScrollbarFrame = 0;
    var customScrollbarObserver = null;
    var customScrollbarMutationObserver = null;

    function isOverlayScrollTarget(target) {
        return !!target.closest('.src-drawer, .sbom-drawer, .si-drawer, .sws-drawer, dialog, [role="dialog"], .inv-modal');
    }

    function isCompactScrollTarget(target) {
        return !(target.classList.contains('inv-nav') || target.classList.contains('inv-main'));
    }

    function findCustomScrollbar(target) {
        var i;
        for (i = 0; i < customScrollbars.length; i += 1) {
            if (customScrollbars[i].target === target) {
                return customScrollbars[i];
            }
        }
        return null;
    }

    function destroyCustomScrollbar(entry) {
        if (!entry) {
            return;
        }
        if (entry.target) {
            entry.target.classList.remove('inv-custom-scroll-managed');
        }
        if (entry.rail && entry.rail.parentNode) {
            entry.rail.parentNode.removeChild(entry.rail);
        }
        if (customScrollbarObserver && entry.target) {
            try { customScrollbarObserver.unobserve(entry.target); } catch (ignore) {}
        }
    }

    function positionCustomScrollbar(entry) {
        var target = entry.target;
        var rail = entry.rail;
        var thumb = entry.thumb;

        if (!target || !target.isConnected || !rail || !thumb) {
            return false;
        }

        var scrollHeight = target.scrollHeight;
        var clientHeight = target.clientHeight;
        var maxScroll = scrollHeight - clientHeight;
        var rect = target.getBoundingClientRect();
        var viewportTop = Math.max(0, rect.top);
        var viewportBottom = Math.min(window.innerHeight, rect.bottom);
        var visibleHeight = Math.max(0, viewportBottom - viewportTop);
        var needsScroll = maxScroll > 1 && visibleHeight > 24 && rect.width > 0;

        rail.classList.toggle('is-visible', needsScroll);
        if (!needsScroll) {
            return true;
        }

        var inset = isCompactScrollTarget(target) ? 2 : 1;
        var railTop = viewportTop + 3;
        var railHeight = Math.max(24, visibleHeight - 6);
        var railWidth = isCompactScrollTarget(target) ? 6 : 7;
        var railLeft = Math.max(0, Math.min(window.innerWidth - railWidth, rect.right - railWidth - inset));
        var thumbHeight = Math.max(28, Math.min(railHeight, railHeight * (clientHeight / scrollHeight)));
        var travel = Math.max(0, railHeight - thumbHeight);
        var thumbTop = maxScroll > 0 ? travel * (target.scrollTop / maxScroll) : 0;

        rail.style.top = Math.round(railTop) + 'px';
        rail.style.left = Math.round(railLeft) + 'px';
        rail.style.height = Math.round(railHeight) + 'px';
        rail.style.width = railWidth + 'px';
        thumb.style.height = Math.round(thumbHeight) + 'px';
        thumb.style.transform = 'translateY(' + Math.round(thumbTop) + 'px)';

        return true;
    }

    function refreshCustomScrollbars() {
        customScrollbarFrame = 0;
        var kept = [];
        var i;

        for (i = 0; i < customScrollbars.length; i += 1) {
            if (positionCustomScrollbar(customScrollbars[i])) {
                kept.push(customScrollbars[i]);
            } else {
                destroyCustomScrollbar(customScrollbars[i]);
            }
        }
        customScrollbars = kept;
    }

    function scheduleCustomScrollbarRefresh() {
        if (customScrollbarFrame) {
            return;
        }
        customScrollbarFrame = window.requestAnimationFrame(refreshCustomScrollbars);
    }

    function attachCustomScrollbar(target) {
        if (!target || findCustomScrollbar(target)) {
            return;
        }

        target.classList.add('inv-custom-scroll-managed');

        var rail = document.createElement('div');
        rail.className = 'inv-custom-scroll-rail' + (isCompactScrollTarget(target) ? ' is-compact' : '') + (isOverlayScrollTarget(target) ? ' is-overlay' : '');
        rail.setAttribute('aria-hidden', 'true');

        var thumb = document.createElement('div');
        thumb.className = 'inv-custom-scroll-thumb';
        rail.appendChild(thumb);
        document.body.appendChild(rail);

        var entry = {
            target: target,
            rail: rail,
            thumb: thumb,
            dragging: false,
            startY: 0,
            startScrollTop: 0
        };
        customScrollbars.push(entry);

        thumb.addEventListener('pointerdown', function (event) {
            event.preventDefault();
            event.stopPropagation();
            entry.dragging = true;
            entry.startY = event.clientY;
            entry.startScrollTop = target.scrollTop;
            rail.classList.add('is-dragging');
            try { thumb.setPointerCapture(event.pointerId); } catch (ignore) {}
        });

        thumb.addEventListener('pointermove', function (event) {
            if (!entry.dragging) {
                return;
            }
            event.preventDefault();
            var railHeight = rail.clientHeight;
            var thumbHeight = thumb.clientHeight;
            var travel = Math.max(1, railHeight - thumbHeight);
            var maxScroll = Math.max(0, target.scrollHeight - target.clientHeight);
            target.scrollTop = entry.startScrollTop + ((event.clientY - entry.startY) / travel) * maxScroll;
        });

        function finishDrag(event) {
            if (!entry.dragging) {
                return;
            }
            entry.dragging = false;
            rail.classList.remove('is-dragging');
            try { thumb.releasePointerCapture(event.pointerId); } catch (ignore) {}
        }

        thumb.addEventListener('pointerup', finishDrag);
        thumb.addEventListener('pointercancel', finishDrag);

        rail.addEventListener('pointerdown', function (event) {
            if (event.target === thumb) {
                return;
            }
            event.preventDefault();
            var bounds = rail.getBoundingClientRect();
            var thumbHeight = thumb.clientHeight;
            var travel = Math.max(1, rail.clientHeight - thumbHeight);
            var ratio = Math.max(0, Math.min(1, (event.clientY - bounds.top - (thumbHeight / 2)) / travel));
            target.scrollTop = ratio * Math.max(0, target.scrollHeight - target.clientHeight);
        });

        target.addEventListener('scroll', scheduleCustomScrollbarRefresh, { passive: true });
        if (customScrollbarObserver) {
            customScrollbarObserver.observe(target);
        }
        scheduleCustomScrollbarRefresh();
    }

    function scanCustomScrollbars(root) {
        var scope = root && root.querySelectorAll ? root : document;
        var seen = [];
        var i;
        var j;

        for (i = 0; i < customScrollbarSelectors.length; i += 1) {
            var selector = customScrollbarSelectors[i];
            if (scope.matches && scope.matches(selector)) {
                seen.push(scope);
            }
            var matches = scope.querySelectorAll(selector);
            for (j = 0; j < matches.length; j += 1) {
                seen.push(matches[j]);
            }
        }

        for (i = 0; i < seen.length; i += 1) {
            attachCustomScrollbar(seen[i]);
        }
        scheduleCustomScrollbarRefresh();
    }

    function initCustomScrollbars() {
        var staleRails = document.querySelectorAll('.inv-custom-scroll-rail');
        var staleIndex;
        for (staleIndex = 0; staleIndex < staleRails.length; staleIndex += 1) {
            if (staleRails[staleIndex].parentNode) {
                staleRails[staleIndex].parentNode.removeChild(staleRails[staleIndex]);
            }
        }
        return;
        if (typeof ResizeObserver !== 'undefined') {
            customScrollbarObserver = new ResizeObserver(scheduleCustomScrollbarRefresh);
        }

        scanCustomScrollbars(document);

        if (typeof MutationObserver !== 'undefined') {
            customScrollbarMutationObserver = new MutationObserver(function (mutations) {
                var i;
                var j;
                for (i = 0; i < mutations.length; i += 1) {
                    for (j = 0; j < mutations[i].addedNodes.length; j += 1) {
                        var node = mutations[i].addedNodes[j];
                        if (node.nodeType === 1) {
                            scanCustomScrollbars(node);
                        }
                    }
                }
                scheduleCustomScrollbarRefresh();
            });
            customScrollbarMutationObserver.observe(document.body, { childList: true, subtree: true });
        }

        window.addEventListener('resize', scheduleCustomScrollbarRefresh, { passive: true });
        document.addEventListener('scroll', scheduleCustomScrollbarRefresh, true);
        document.addEventListener('inventory:accent-changed', scheduleCustomScrollbarRefresh);
        document.addEventListener('inventory:theme-changed', scheduleCustomScrollbarRefresh);
    }

    function runPageScripts(container) {
        if (!container) {
            return;
        }

        var scripts = container.querySelectorAll('script');
        var i;

        for (i = 0; i < scripts.length; i += 1) {
            var oldScript = scripts[i];
            var newScript = document.createElement('script');
            var attrs = oldScript.attributes;
            var j;

            for (j = 0; j < attrs.length; j += 1) {
                newScript.setAttribute(attrs[j].name, attrs[j].value);
            }

            var releaseScriptHold = null;
            if (newScript.getAttribute('src') && window.InventoryPageLoader && typeof window.InventoryPageLoader.hold === 'function') {
                releaseScriptHold = window.InventoryPageLoader.hold();
                newScript.addEventListener('load', releaseScriptHold, { once: true });
                newScript.addEventListener('error', releaseScriptHold, { once: true });
            }

            newScript.text = oldScript.text || oldScript.textContent || '';
            oldScript.parentNode.replaceChild(newScript, oldScript);
        }
    }

    function getPageFromUrl() {
        var params = new URLSearchParams(window.location.search || '');
        var pageFromQuery = params.get('page');

        if (pageFromQuery) {
            return pageFromQuery;
        }

        if (window.location.hash && window.location.hash.length > 1) {
            return window.location.hash.substring(1);
        }

        return defaultPage || 'dashboard';
    }

    function cleanTransientParams(params) {
        params.delete('request_id');
        params.delete('notification_id');
        params.delete('open_request');
        return params;
    }

    function cleanPageStateParams(params) {
        // Item detail and master-tab parameters are owned by the Item Masters
        // child workspace. A new top-level navigation must not inherit them.
        // Initial loads and browser history restoration deliberately retain
        // them, and explicit navigation parameters are applied afterwards.
        params.delete('master_tab');
        params.delete('item_view');
        params.delete('item_id');
        params.delete('item_tab');
        params.delete('handover_id');
        params.delete('challan_id');
        params.delete('pass_id');
        params.delete('outward');
        params.delete('delivery_id');
        params.delete('damage_key');
        params.delete('damage_tab');
        params.delete('holder_id');
        params.delete('movement_id');
        params.delete('panel');
        params.delete('filter');
        params.delete('branch_scope');
        return params;
    }

    function applyExtraParams(params, extraParams) {
        var key;

        if (!extraParams) {
            return params;
        }

        for (key in extraParams) {
            if (Object.prototype.hasOwnProperty.call(extraParams, key)) {
                if (extraParams[key] === null || extraParams[key] === undefined || extraParams[key] === '') {
                    params.delete(key);
                } else {
                    params.set(key, extraParams[key]);
                }
            }
        }

        return params;
    }

    function buildQueryStringWithPage(page, extraParams, resetPageState) {
        var params = new URLSearchParams(window.location.search || '');
        cleanTransientParams(params);
        if (resetPageState) {
            cleanPageStateParams(params);
        }
        params.delete('inbound_id');
        params.delete('dispatch_id');
        params.set('page', page);
        applyExtraParams(params, extraParams);
        return params.toString();
    }

    function buildContextQueryString(page, extraParams, resetPageState) {
        var params = new URLSearchParams(window.location.search || '');
        params.delete('page');
        cleanTransientParams(params);
        if (resetPageState) {
            cleanPageStateParams(params);
        }
        params.delete('inbound_id');
        params.delete('dispatch_id');
        applyExtraParams(params, extraParams);
        return params.toString();
    }

    function buildFetchUrl(page, extraParams, resetPageState) {
        var url = pageUrl + '/' + encodeURIComponent(page);
        var query = buildContextQueryString(page, extraParams, resetPageState);

        if (query) {
            url += '?' + query;
        }

        return url;
    }

    function escapeHtml(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function inventoryFetchJson(url, options) {
        options = options || {};
        var fetchOptions = {
            method: options.method || 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin'
        };

        if (options.body) {
            fetchOptions.headers['Content-Type'] = 'application/json';
            fetchOptions.body = JSON.stringify(options.body);
        }

        return fetch(url, fetchOptions)
            .then(function (response) {
                return response.json().catch(function () {
                    return {};
                }).then(function (json) {
                    if (!response.ok || json.success === false) {
                        throw new Error(json.message || ('Request failed with status ' + response.status));
                    }
                    return json;
                });
            });
    }

    var accentThemes = {
        'default': { name: 'Graphite', hex: '#344054' },
        'lavender': { name: 'Lavender', hex: '#706FD3' },
        'red': { name: 'Signal Red', hex: '#FF5252' },
        'indigo': { name: 'Indigo', hex: '#575FCF' },
        'midnight': { name: 'Midnight', hex: '#1E272E' },
        'coral': { name: 'Coral', hex: '#FC5C65' },
        'apricot': { name: 'Apricot', hex: '#FEA47F' },
        'charcoal': { name: 'Charcoal', hex: '#2F3542' },
        'royal': { name: 'Royal Indigo', hex: '#5352ED' },
        'slate': { name: 'Slate', hex: '#747D8C' },
        'teal': { name: 'Teal', hex: '#38ADA9' },
        'violet': { name: 'Violet', hex: '#8E23CE' },
        'rose': { name: 'Rose', hex: '#DD3290' }
    };

    function getAccentTheme() {
        var saved = 'default';
        try {
            saved = localStorage.getItem('inventory_accent_theme') || 'royal';
        } catch (ignore) {}
        return Object.prototype.hasOwnProperty.call(accentThemes, saved) ? saved : 'royal';
    }

    function syncAccentChoices() {
        var current = getAccentTheme();
        var choices = document.querySelectorAll('[data-inventory-accent-choice]');
        var i;

        for (i = 0; i < choices.length; i += 1) {
            var choice = choices[i];
            var selected = choice.getAttribute('data-inventory-accent-choice') === current;
            choice.classList.toggle('is-selected', selected);
            choice.setAttribute('aria-pressed', selected ? 'true' : 'false');
        }

        var currentName = document.querySelectorAll('[data-current-accent-name]');
        for (i = 0; i < currentName.length; i += 1) {
            currentName[i].textContent = accentThemes[current].name;
        }
    }

    function setAccentTheme(key) {
        if (!Object.prototype.hasOwnProperty.call(accentThemes, key)) {
            key = 'royal';
        }

        document.documentElement.setAttribute('data-inventory-accent', key);
        try {
            localStorage.setItem('inventory_accent_theme', key);
        } catch (ignore) {}

        syncAccentChoices();
        document.dispatchEvent(new CustomEvent('inventory:accent-changed', {
            detail: {
                key: key,
                name: accentThemes[key].name,
                hex: accentThemes[key].hex
            }
        }));
        refreshIcons();
    }

    function initAccentTheme() {
        setAccentTheme(getAccentTheme());
        document.addEventListener('click', function (event) {
            var option = event.target.closest('[data-inventory-accent-choice]');
            if (!option) {
                return;
            }
            event.preventDefault();
            setAccentTheme(option.getAttribute('data-inventory-accent-choice') || 'royal');
        });
    }

    window.InventoryAccentTheme = {
        set: setAccentTheme,
        get: getAccentTheme,
        themes: accentThemes,
        sync: syncAccentChoices
    };

    function setTheme(mode) {
        if (mode !== 'dark') {
            mode = 'light';
        }

        document.documentElement.setAttribute('data-theme', mode);
        localStorage.setItem('inventory_theme_mode', mode);

        if (themeToggle) {
            themeToggle.classList.toggle('is-dark', mode === 'dark');
            themeToggle.classList.remove('is-animating');
            themeToggle.setAttribute('aria-pressed', mode === 'dark' ? 'true' : 'false');
            themeToggle.setAttribute('data-theme-state', mode);
            themeToggle.setAttribute('title', mode === 'dark' ? 'Switch to light mode' : 'Switch to dark mode');

            void themeToggle.offsetWidth;
            themeToggle.classList.add('is-animating');
            window.setTimeout(function () {
                if (themeToggle) {
                    themeToggle.classList.remove('is-animating');
                }
            }, 360);
        }

        var themeText = document.getElementById('inventoryThemeText');
        if (themeText) {
            themeText.textContent = mode === 'dark' ? 'Dark mode' : 'Light mode';
        }

        refreshIcons();
    }

    function initTheme() {
        var saved = localStorage.getItem('inventory_theme_mode') || 'light';
        setTheme(saved);

        if (themeToggle) {
            themeToggle.addEventListener('click', function () {
                var current = document.documentElement.getAttribute('data-theme') || 'light';
                setTheme(current === 'dark' ? 'light' : 'dark');
            });
        }
    }

    function updateDateTime() {
        if (!dateTimeEl) {
            return;
        }

        var now = new Date();
        var date = now.toLocaleDateString('en-GB', {
            day: '2-digit',
            month: 'short'
        });
        var time = now.toLocaleTimeString('en-US', {
            hour: 'numeric',
            minute: '2-digit'
        });

        dateTimeEl.textContent = date + ' · ' + time;
    }

    function initClock() {
        updateDateTime();
        window.setInterval(updateDateTime, 30000);
    }

    function isMobileNav() {
        return window.matchMedia('(max-width: 860px)').matches;
    }

    function openMobileSidebar() {
        if (!isMobileNav()) {
            return;
        }

        app.classList.add('is-sidebar-open');
        app.classList.add('sidebar-open');
        document.body.classList.add('inv-mobile-nav-open');

        if (mobileMenu) {
            mobileMenu.setAttribute('aria-expanded', 'true');
        }
    }

    function closeMobileSidebar() {
        app.classList.remove('is-sidebar-open');
        app.classList.remove('sidebar-open');
        document.body.classList.remove('inv-mobile-nav-open');

        if (mobileMenu) {
            mobileMenu.setAttribute('aria-expanded', 'false');
        }
    }

    function closeAllGroups() {
        var groups = document.querySelectorAll('.inv-nav-group');
        var i;

        for (i = 0; i < groups.length; i += 1) {
            groups[i].classList.remove('is-open');
        }
    }

    function openParentGroup(button) {
        var group = button.closest('.inv-nav-group');

        closeAllGroups();
        if (group) {
            group.classList.add('is-open');
        }
    }

    function collapseSinglePageGroups() {
        var groups = document.querySelectorAll('#inventoryNav .inv-nav-group');
        var i;

        for (i = 0; i < groups.length; i += 1) {
            var group = groups[i];
            var links = group.querySelectorAll('.inv-nav-sublink');
            var toggle;
            var only;
            var chevron;

            if (!links.length) {
                if (group.parentNode) {
                    group.parentNode.removeChild(group);
                }
                continue;
            }

            if (links.length !== 1) {
                continue;
            }

            only = links[0];
            toggle = group.querySelector('.inv-nav-group-toggle');
            if (!toggle || !group.parentNode) {
                continue;
            }

            toggle.setAttribute('data-page', only.getAttribute('data-page') || '');
            toggle.setAttribute('data-title', only.getAttribute('data-title') || toggle.textContent.trim());
            toggle.setAttribute('data-subtitle', only.getAttribute('data-subtitle') || 'Inventory & Warehouse');
            toggle.classList.add('inv-nav-link');
            toggle.classList.remove('inv-nav-group-toggle');
            chevron = toggle.querySelector('[data-lucide="chevron-down"]');
            if (chevron && chevron.parentNode) {
                chevron.parentNode.removeChild(chevron);
            }
            group.parentNode.insertBefore(toggle, group);
            group.parentNode.removeChild(group);
        }
    }

    function setActiveNav(page) {
        var aliases = {
            'damage-detail': 'damage-register',
            'damage-overview': 'damage-register',
            'damage-repair': 'damage-register',
            'damage-writeoffs': 'damage-register',
            logistics: 'logistics-overview',
            'logistics-challan-new': 'logistics-challans',
            'logistics-challan': 'logistics-challans',
            'logistics-pass': 'logistics-passes',
            'logistics-return': 'logistics-returns',
            'logistics-handovers': 'logistics-challans',
            'logistics-handover-new': 'logistics-challans',
            'logistics-handover': 'logistics-challans',
            'live-tracking': 'logistics-overview',
            'logistics-deliveries': 'logistics-overview',
            'logistics-custody': 'logistics-overview',
            'logistics-history': 'logistics-overview'
        };
        var navPage = aliases[page] || page;
        var activeItems = document.querySelectorAll('.inv-nav-link.is-active, .inv-nav-sublink.is-active');
        var activeGroups = document.querySelectorAll('.inv-nav-group.has-active');
        var i;

        for (i = 0; i < activeItems.length; i += 1) {
            activeItems[i].classList.remove('is-active');
        }

        for (i = 0; i < activeGroups.length; i += 1) {
            activeGroups[i].classList.remove('has-active');
        }

        var target = document.querySelector('[data-page="' + navPage + '"]');
        if (target) {
            target.classList.add('is-active');
            openParentGroup(target);

            var group = target.closest('.inv-nav-group');
            if (group) {
                group.classList.add('has-active');
            }
        }
    }

    var nativeInventoryFetch = typeof window.fetch === 'function' ? window.fetch.bind(window) : null;
    var pageLoadState = {
        active: false,
        token: 0,
        pending: 0,
        domReady: false,
        idleTimer: 0,
        minVisibleUntil: 0,
        title: 'Inventory'
    };

    function loaderRequestUrl(input) {
        if (typeof input === 'string') {
            return input;
        }
        if (input && typeof input.url === 'string') {
            return input.url;
        }
        return '';
    }

    function shouldTrackLoaderRequest(input) {
        var raw = loaderRequestUrl(input);
        if (!raw) {
            return false;
        }

        try {
            var parsed = new URL(raw, window.location.href);
            if (parsed.origin !== window.location.origin) {
                return false;
            }
            /* Notifications refresh independently of the visible page and must
               never hold the foreground page loader open. */
            if (parsed.pathname.indexOf('/api/v1/inventory/notifications') !== -1) {
                return false;
            }
            return true;
        } catch (ignore) {
            return raw.indexOf('http://') !== 0 && raw.indexOf('https://') !== 0;
        }
    }

    function setPageLoaderVisible(visible, label) {
        if (!pageLoader) {
            return;
        }

        if (label) {
            pageLoadState.title = label;
        }

        if (pageLoaderTitle) {
            pageLoaderTitle.textContent = visible ? ('Loading ' + (pageLoadState.title || 'Inventory')) : 'Loading Inventory';
        }
        if (pageLoaderText) {
            pageLoaderText.textContent = 'Preparing data and interface…';
        }

        pageLoader.classList.toggle('is-active', !!visible);
        pageLoader.classList.remove('is-error');
        pageLoader.setAttribute('aria-hidden', visible ? 'false' : 'true');

        if (inventoryMain) {
            inventoryMain.setAttribute('aria-busy', visible ? 'true' : 'false');
            if (visible) {
                inventoryMain.scrollTop = 0;
            }
        }
        if (pageContent) {
            pageContent.setAttribute('aria-hidden', visible ? 'true' : 'false');
        }
    }

    function beginPageLoading(label) {
        pageLoadState.token += 1;
        pageLoadState.active = true;
        pageLoadState.pending = 0;
        pageLoadState.domReady = false;
        pageLoadState.minVisibleUntil = Date.now() + 260;
        window.clearTimeout(pageLoadState.idleTimer);
        pageLoadState.idleTimer = 0;
        setPageLoaderVisible(true, label || 'Inventory');
        return pageLoadState.token;
    }

    function hidePageLoader(token) {
        if (!pageLoadState.active || token !== pageLoadState.token) {
            return;
        }
        pageLoadState.active = false;
        pageLoadState.pending = 0;
        pageLoadState.domReady = false;
        setPageLoaderVisible(false);
    }

    function schedulePageLoaderHide(token) {
        if (!pageLoadState.active || token !== pageLoadState.token || !pageLoadState.domReady || pageLoadState.pending > 0) {
            return;
        }

        window.clearTimeout(pageLoadState.idleTimer);
        var minimumDelay = Math.max(0, pageLoadState.minVisibleUntil - Date.now());
        var delay = Math.max(360, minimumDelay);

        pageLoadState.idleTimer = window.setTimeout(function () {
            if (!pageLoadState.active || token !== pageLoadState.token || !pageLoadState.domReady || pageLoadState.pending > 0) {
                return;
            }
            window.requestAnimationFrame(function () {
                window.requestAnimationFrame(function () {
                    hidePageLoader(token);
                });
            });
        }, delay);
    }

    function markPageDomReady(token) {
        if (!pageLoadState.active || token !== pageLoadState.token) {
            return;
        }
        pageLoadState.domReady = true;
        schedulePageLoaderHide(token);
    }

    function failPageLoading(token) {
        if (!pageLoadState.active || token !== pageLoadState.token) {
            return;
        }
        pageLoadState.domReady = true;
        pageLoadState.pending = 0;
        window.clearTimeout(pageLoadState.idleTimer);
        window.setTimeout(function () {
            hidePageLoader(token);
        }, 120);
    }

    if (nativeInventoryFetch) {
        window.fetch = function (input, init) {
            var shouldTrack = pageLoadState.active && shouldTrackLoaderRequest(input);
            var token = pageLoadState.token;

            if (shouldTrack) {
                pageLoadState.pending += 1;
                window.clearTimeout(pageLoadState.idleTimer);
            }

            var request;
            try {
                request = nativeInventoryFetch(input, init);
            } catch (error) {
                if (shouldTrack && token === pageLoadState.token) {
                    pageLoadState.pending = Math.max(0, pageLoadState.pending - 1);
                    schedulePageLoaderHide(token);
                }
                throw error;
            }

            if (!shouldTrack) {
                return request;
            }

            return request.then(function (response) {
                if (token === pageLoadState.token) {
                    pageLoadState.pending = Math.max(0, pageLoadState.pending - 1);
                    schedulePageLoaderHide(token);
                }
                return response;
            }, function (error) {
                if (token === pageLoadState.token) {
                    pageLoadState.pending = Math.max(0, pageLoadState.pending - 1);
                    schedulePageLoaderHide(token);
                }
                throw error;
            });
        };
    }

    window.InventoryPageLoader = {
        start: function (label) {
            return beginPageLoading(label || 'Inventory');
        },
        ready: function () {
            markPageDomReady(pageLoadState.token);
        },
        hold: function () {
            var token = pageLoadState.token;
            if (!pageLoadState.active) {
                return function () {};
            }
            pageLoadState.pending += 1;
            window.clearTimeout(pageLoadState.idleTimer);
            var released = false;
            return function () {
                if (released || token !== pageLoadState.token) {
                    return;
                }
                released = true;
                pageLoadState.pending = Math.max(0, pageLoadState.pending - 1);
                schedulePageLoaderHide(token);
            };
        }
    };

    function holdPageAssets(container) {
        if (!container || !window.InventoryPageLoader || typeof window.InventoryPageLoader.hold !== 'function') {
            return;
        }

        var styles = container.querySelectorAll('link[rel="stylesheet"]');
        var i;
        for (i = 0; i < styles.length; i += 1) {
            if (styles[i].sheet) {
                continue;
            }
            (function (link) {
                var release = window.InventoryPageLoader.hold();
                var done = false;
                function finish() {
                    if (done) {
                        return;
                    }
                    done = true;
                    release();
                }
                link.addEventListener('load', finish, { once: true });
                link.addEventListener('error', finish, { once: true });
                window.setTimeout(finish, 5000);
            }(styles[i]));
        }

        var images = container.querySelectorAll('img:not([loading="lazy"])');
        for (i = 0; i < images.length; i += 1) {
            if (images[i].complete) {
                continue;
            }
            (function (image) {
                var release = window.InventoryPageLoader.hold();
                var done = false;
                function finish() {
                    if (done) {
                        return;
                    }
                    done = true;
                    release();
                }
                image.addEventListener('load', finish, { once: true });
                image.addEventListener('error', finish, { once: true });
                window.setTimeout(finish, 5000);
            }(images[i]));
        }
    }

    function setTopbar(title, subtitle) {
        if (pageTitle && title) {
            pageTitle.textContent = title;
        }

        if (pageSubtitle && subtitle) {
            pageSubtitle.textContent = subtitle;
        }

        if (title) {
            document.title = title + ' | ERP Inventory';
        }
    }

    function showSkeleton() {
        /* The shell-level readiness loader intentionally keeps the existing
           content covered until the next page and its initial data are ready. */
        if (!pageContent) {
            return;
        }
    }

    function showError(message) {
        if (!pageContent) {
            return;
        }

        pageContent.innerHTML = '<div class="inv-error-card"><strong>Unable to load page</strong><p>' + escapeHtml(message) + '</p></div>';
    }

    function clearInventoryPortals() {
        var nodes = document.querySelectorAll('body > [data-inventory-subview-portal]');
        var i;
        for (i = 0; i < nodes.length; i += 1) {
            nodes[i].classList.remove('open');
            nodes[i].setAttribute('aria-hidden', 'true');
            if (nodes[i].parentNode) {
                nodes[i].parentNode.removeChild(nodes[i]);
            }
        }
        document.body.classList.remove('inventory-drawer-open');
    }

    window.InventoryConfirm = function (options) {
        options = options || {};
        return new Promise(function (resolve) {
            var previous = document.getElementById('invConfirmLayer');
            if (previous && previous.parentNode) {
                previous.parentNode.removeChild(previous);
            }
            var layer = document.createElement('div');
            var title = String(options.title || 'Please confirm');
            var message = String(options.message || '');
            var confirmLabel = String(options.confirmLabel || 'Confirm');
            layer.id = 'invConfirmLayer';
            layer.className = 'inv-confirm-layer';
            layer.innerHTML = '<div class="inv-confirm-backdrop" data-confirm-cancel></div><section class="inv-confirm-card" role="dialog" aria-modal="true"><h2></h2><p></p><div class="inv-confirm-actions"><button type="button" class="inv-confirm-btn" data-confirm-cancel>Cancel</button><button type="button" class="inv-confirm-btn primary" data-confirm-ok></button></div></section>';
            layer.querySelector('h2').textContent = title;
            layer.querySelector('p').textContent = message;
            layer.querySelector('[data-confirm-ok]').textContent = confirmLabel;
            document.body.appendChild(layer);
            function finish(accepted) {
                if (layer.parentNode) {
                    layer.parentNode.removeChild(layer);
                }
                resolve(!!accepted);
            }
            layer.addEventListener('click', function (event) {
                if (event.target.closest('[data-confirm-ok]')) {
                    finish(true);
                    return;
                }
                if (event.target.closest('[data-confirm-cancel]')) {
                    finish(false);
                }
            });
        });
    };

    function loadPage(page, title, subtitle, pushState, extraParams) {
        if (!pageContent || !pageUrl) {
            return;
        }

        var loadToken = beginPageLoading(title || 'Inventory');
        showSkeleton();
        setActiveNav(page);
        setTopbar(title, subtitle);

        fetch(buildFetchUrl(page, extraParams, pushState === true), {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin'
        })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('Page request failed with status ' + response.status);
                }

                return response.text();
            })
            .then(function (html) {
                clearInventoryPortals();
                pageContent.innerHTML = html;
                holdPageAssets(pageContent);

                if (pushState && window.history && homeUrl) {
                    var query = buildQueryStringWithPage(page, extraParams, true);
                    window.history.pushState({
                        page: page,
                        title: title,
                        subtitle: subtitle,
                        params: extraParams || {}
                    }, '', homeUrl + (query ? '?' + query : ''));
                }

                runPageScripts(pageContent);
                scanCustomScrollbars(pageContent);
                syncAccentChoices();
                refreshIcons();
                closeMobileSidebar();
                markPageDomReady(loadToken);
            })
            .catch(function (error) {
                showError(error.message || 'Unknown error.');
                refreshIcons();
                failPageLoading(loadToken);
            });
    }

    window.InventoryNavigate = function (page, title, subtitle, extraParams) {
        loadPage(page || 'dashboard', title || 'Inventory', subtitle || 'Inventory & Warehouse', true, extraParams || {});
    };

    function initNavigation() {
        collapseSinglePageGroups();
        var groupButtons = document.querySelectorAll('.inv-nav-group-toggle');
        var pageButtons = document.querySelectorAll('[data-page]');
        var i;

        for (i = 0; i < groupButtons.length; i += 1) {
            groupButtons[i].addEventListener('click', function () {
                var group = this.closest('.inv-nav-group');
                var willOpen;

                if (!group) {
                    return;
                }

                willOpen = !group.classList.contains('is-open');
                closeAllGroups();
                if (willOpen) {
                    group.classList.add('is-open');
                }
            });
        }

        for (i = 0; i < pageButtons.length; i += 1) {
            pageButtons[i].addEventListener('click', function () {
                var page = this.getAttribute('data-page') || 'dashboard';
                var title = this.getAttribute('data-title') || this.textContent.trim();
                var subtitle = this.getAttribute('data-subtitle') || 'Inventory & Warehouse';

                loadPage(page, title, subtitle, true);
            });
        }

        window.addEventListener('popstate', function (event) {
            var page = getPageFromUrl();
            var target = document.querySelector('[data-page="' + page + '"]');
            var title = target ? (target.getAttribute('data-title') || 'Inventory') : 'Inventory';
            var subtitle = target ? (target.getAttribute('data-subtitle') || 'Inventory & Warehouse') : 'Inventory & Warehouse';

            if (event.state && event.state.page) {
                page = event.state.page;
                title = event.state.title || title;
                subtitle = event.state.subtitle || subtitle;
            }

            loadPage(page, title, subtitle, false);
        });
    }

    function initMobileSidebar() {
        if (mobileMenu) {
            mobileMenu.setAttribute('aria-controls', 'inventorySidebar');
            mobileMenu.setAttribute('aria-expanded', 'false');

            mobileMenu.addEventListener('click', function () {
                if (app.classList.contains('is-sidebar-open')) {
                    closeMobileSidebar();
                } else {
                    openMobileSidebar();
                }
            });
        }

        if (backdrop) {
            backdrop.addEventListener('click', closeMobileSidebar);
        }

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeMobileSidebar();
            }
        });

        window.addEventListener('resize', function () {
            if (!isMobileNav()) {
                closeMobileSidebar();
            }
        });
    }

    function positionFloatingMenu(anchor, menu, width) {
        if (!anchor || !menu) {
            return;
        }

        menu.style.visibility = 'hidden';
        menu.style.display = 'block';
        menu.style.width = width || menu.style.width || '';

        var rect = anchor.getBoundingClientRect();
        var gap = 10;
        var viewportWidth = window.innerWidth || document.documentElement.clientWidth;
        var viewportHeight = window.innerHeight || document.documentElement.clientHeight;
        var menuWidth = menu.offsetWidth || 360;
        var menuHeight = menu.offsetHeight || 240;
        var left = Math.min(Math.max(10, rect.right - menuWidth), Math.max(10, viewportWidth - menuWidth - 10));
        var top = rect.bottom + gap;

        if (top + menuHeight > viewportHeight - 10) {
            top = Math.max(10, rect.top - menuHeight - gap);
        }

        menu.style.left = left + 'px';
        menu.style.top = top + 'px';
        menu.style.right = 'auto';
        menu.style.visibility = '';
    }

    function closeProfileMenu() {
        if (profileWrap) {
            profileWrap.classList.remove('is-open');
        }

        if (profileToggle) {
            profileToggle.setAttribute('aria-expanded', 'false');
        }

        if (profileMenu) {
            profileMenu.classList.remove('is-open');
            profileMenu.classList.remove('is-floating');
            profileMenu.removeAttribute('style');
            if (profileWrap && profileMenu.parentNode !== profileWrap) {
                profileWrap.appendChild(profileMenu);
            }
        }
    }

    function openProfileMenu() {
        if (!profileWrap || !profileToggle || !profileMenu) {
            return;
        }

        profileWrap.classList.add('is-open');
        profileToggle.setAttribute('aria-expanded', 'true');

        if (profileMenu.parentNode !== document.body) {
            document.body.appendChild(profileMenu);
        }

        profileMenu.classList.add('is-floating');
        profileMenu.classList.add('is-open');
        positionFloatingMenu(profileToggle, profileMenu, 'min(420px, calc(100vw - 24px))');
        refreshIcons();
    }

    function toggleProfileMenu() {
        if (profileWrap && profileWrap.classList.contains('is-open')) {
            closeProfileMenu();
        } else {
            closeNotificationMenu();
            openProfileMenu();
        }
    }

    function initProfileMenu() {
        var profilePageButtons;
        var i;

        if (!profileWrap || !profileToggle || !profileMenu) {
            return;
        }

        profileToggle.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();
            toggleProfileMenu();
        });

        profileMenu.addEventListener('click', function (event) {
            event.stopPropagation();
        });

        profilePageButtons = profileMenu.querySelectorAll('[data-page]');
        for (i = 0; i < profilePageButtons.length; i += 1) {
            profilePageButtons[i].addEventListener('click', function () {
                var page = this.getAttribute('data-page') || 'dashboard';
                var title = this.getAttribute('data-title') || this.textContent.trim();
                var subtitle = this.getAttribute('data-subtitle') || 'Inventory & Warehouse';

                closeProfileMenu();
                loadPage(page, title, subtitle, true);
            });
        }
    }

    function notificationIcon(severity) {
        severity = String(severity || '').toLowerCase();
        if (severity === 'critical') {
            return 'alert-triangle';
        }
        if (severity === 'warning') {
            return 'clock-3';
        }
        if (severity === 'success') {
            return 'check-circle-2';
        }
        return 'clipboard-list';
    }

    function createNotificationMenu() {
        if (notificationMenu) {
            return notificationMenu;
        }

        notificationMenu = document.createElement('div');
        notificationMenu.id = 'inventoryNotificationMenu';
        notificationMenu.className = 'inv-notification-menu';
        notificationMenu.setAttribute('role', 'dialog');
        notificationMenu.setAttribute('aria-label', 'Inventory notifications');
        notificationMenu.innerHTML = '';
        document.body.appendChild(notificationMenu);
        return notificationMenu;
    }

    function setNotificationBadge(count) {
        notificationState.unreadCount = count || 0;

        if (!notificationBadge) {
            return;
        }

        if (notificationState.unreadCount > 0) {
            notificationBadge.textContent = notificationState.unreadCount > 99 ? '99+' : String(notificationState.unreadCount);
            notificationBadge.classList.add('is-visible');
        } else {
            notificationBadge.textContent = '';
            notificationBadge.classList.remove('is-visible');
        }
    }

    function renderNotificationMenu() {
        var menu = createNotificationMenu();
        var items = notificationState.items || [];
        var html = '';

        html += '<div class="inv-notification-head">';
        html += '<div><strong>Notifications</strong><span>Request updates and stock actions</span></div>';
        html += '<button type="button" class="inv-notification-link" data-notification-action="read-all">Mark all read</button>';
        html += '</div>';

        if (notificationState.loading) {
            html += '<div class="inv-notification-state"><i data-lucide="loader-2"></i><span>Loading request updates...</span></div>';
        } else if (!items.length) {
            html += '<div class="inv-notification-state"><i data-lucide="inbox"></i><strong>No request updates</strong><span>New stock requests and approvals will appear here.</span></div>';
        } else {
            html += '<div class="inv-notification-list">';
            items.forEach(function (item, index) {
                var severity = item.severity || 'info';
                html += '<button type="button" class="inv-notification-item severity-' + escapeHtml(severity) + (item.is_read ? ' is-read' : ' is-unread') + '" data-notification-index="' + index + '">';
                html += '<span class="inv-notification-icon"><i data-lucide="' + notificationIcon(severity) + '"></i></span>';
                html += '<span class="inv-notification-copy">';
                html += '<strong>' + escapeHtml(item.title || 'Request update') + '</strong>';
                html += '<span>' + escapeHtml(item.message || item.request_no || 'Open request details') + '</span>';
                html += '<em>' + escapeHtml(item.time_label || item.created_at || '') + (item.priority ? ' · ' + escapeHtml(String(item.priority).replace(/_/g, ' ')) : '') + '</em>';
                html += '</span>';
                if (!item.is_read) {
                    html += '<span class="inv-notification-unread" aria-hidden="true"></span>';
                }
                html += '</button>';
            });
            html += '</div>';
        }

        html += '<div class="inv-notification-foot">';
        html += '<button type="button" class="inv-notification-view-all" data-notification-action="view-requests"><i data-lucide="clipboard-list"></i> View all requests</button>';
        html += '</div>';

        menu.innerHTML = html;
        refreshIcons();
    }

    function loadNotifications(silent) {
        if (!notificationsUrl || notificationState.loading) {
            return Promise.resolve();
        }

        notificationState.loading = true;
        if (!silent) {
            renderNotificationMenu();
        }

        return inventoryFetchJson(notificationsUrl + (notificationsUrl.indexOf('?') === -1 ? '?limit=12' : '&limit=12'))
            .then(function (json) {
                var data = json.data || {};
                notificationState.items = data.items || [];
                notificationState.loaded = true;
                setNotificationBadge(Number(data.unread_count || 0));
            })
            .catch(function () {
                notificationState.items = [];
                notificationState.loaded = true;
                setNotificationBadge(0);
            })
            .finally(function () {
                notificationState.loading = false;
                renderNotificationMenu();
                if (notificationToggle && notificationToggle.getAttribute('aria-expanded') === 'true') {
                    positionFloatingMenu(notificationToggle, notificationMenu, 'min(420px, calc(100vw - 24px))');
                }
            });
    }

    function openNotificationMenu() {
        if (!notificationToggle) {
            return;
        }

        closeProfileMenu();
        createNotificationMenu();
        notificationToggle.setAttribute('aria-expanded', 'true');
        notificationMenu.classList.add('is-open');
        renderNotificationMenu();
        positionFloatingMenu(notificationToggle, notificationMenu, 'min(420px, calc(100vw - 24px))');
        loadNotifications(false);
    }

    function closeNotificationMenu() {
        if (notificationToggle) {
            notificationToggle.setAttribute('aria-expanded', 'false');
        }

        if (notificationMenu) {
            notificationMenu.classList.remove('is-open');
            notificationMenu.removeAttribute('style');
        }
    }

    function parseRequestId(item) {
        if (item && item.request_id) {
            return item.request_id;
        }

        if (!item || !item.target_url) {
            return '';
        }

        try {
            var url = new URL(item.target_url, window.location.origin);
            return url.searchParams.get('request_id') || '';
        } catch (error) {
            var match = String(item.target_url).match(/[?&]request_id=([^&]+)/);
            return match ? decodeURIComponent(match[1]) : '';
        }
    }

    function markNotificationRead(item) {
        if (!item || !item.notification_id || !notificationsReadUrl) {
            return Promise.resolve();
        }

        return inventoryFetchJson(notificationsReadUrl, {
            method: 'POST',
            body: { notification_id: item.notification_id }
        }).then(function () {
            item.is_read = true;
            setNotificationBadge(Math.max(0, notificationState.unreadCount - 1));
        }).catch(function () {});
    }

    function handleNotificationClick(item) {
        var requestId = parseRequestId(item);
        var page = item && item.target_page ? item.target_page : 'requests';
        var target = document.querySelector('[data-page="' + page + '"]');
        var title = target ? (target.getAttribute('data-title') || 'Requests') : 'Requests';
        var subtitle = target ? (target.getAttribute('data-subtitle') || 'Inventory & Warehouse • Request Center') : 'Inventory & Warehouse • Request Center';
        var extraParams = {};

        if (requestId) {
            extraParams.request_id = requestId;
        }
        if (item && item.notification_id) {
            extraParams.notification_id = item.notification_id;
        }

        closeNotificationMenu();
        markNotificationRead(item).finally(function () {
            loadPage(page, title, subtitle, true, extraParams);
        });
    }

    function markAllNotificationsRead() {
        if (!notificationsReadAllUrl) {
            return;
        }

        inventoryFetchJson(notificationsReadAllUrl, { method: 'POST', body: {} })
            .then(function () {
                notificationState.items.forEach(function (item) {
                    item.is_read = true;
                });
                setNotificationBadge(0);
                renderNotificationMenu();
            })
            .catch(function () {});
    }

    function initNotifications() {
        if (!notificationToggle) {
            return;
        }

        notificationToggle.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();

            if (notificationToggle.getAttribute('aria-expanded') === 'true') {
                closeNotificationMenu();
            } else {
                openNotificationMenu();
            }
        });

        document.addEventListener('click', function (event) {
            if (notificationMenu && notificationMenu.contains(event.target)) {
                return;
            }
            if (notificationToggle && notificationToggle.contains(event.target)) {
                return;
            }
            closeNotificationMenu();
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeNotificationMenu();
            }
        });

        document.addEventListener('click', function (event) {
            var actionButton = event.target.closest('[data-notification-action]');
            var itemButton = event.target.closest('[data-notification-index]');

            if (actionButton && notificationMenu && notificationMenu.contains(actionButton)) {
                event.preventDefault();
                event.stopPropagation();
                if (actionButton.getAttribute('data-notification-action') === 'read-all') {
                    markAllNotificationsRead();
                } else if (actionButton.getAttribute('data-notification-action') === 'view-requests') {
                    closeNotificationMenu();
                    loadPage('requests', 'Requests', 'Inventory & Warehouse • Request Center', true);
                }
                return;
            }

            if (itemButton && notificationMenu && notificationMenu.contains(itemButton)) {
                event.preventDefault();
                event.stopPropagation();
                var index = Number(itemButton.getAttribute('data-notification-index'));
                var item = notificationState.items[index];
                if (item) {
                    handleNotificationClick(item);
                }
            }
        });

        window.addEventListener('resize', function () {
            if (notificationMenu && notificationMenu.classList.contains('is-open')) {
                positionFloatingMenu(notificationToggle, notificationMenu, 'min(420px, calc(100vw - 24px))');
            }
            if (profileMenu && profileMenu.classList.contains('is-open')) {
                positionFloatingMenu(profileToggle, profileMenu, 'min(420px, calc(100vw - 24px))');
            }
        });

        window.addEventListener('scroll', function () {
            if (notificationMenu && notificationMenu.classList.contains('is-open')) {
                positionFloatingMenu(notificationToggle, notificationMenu, 'min(420px, calc(100vw - 24px))');
            }
            if (profileMenu && profileMenu.classList.contains('is-open')) {
                positionFloatingMenu(profileToggle, profileMenu, 'min(420px, calc(100vw - 24px))');
            }
        }, true);

        loadNotifications(true);
    }

    document.addEventListener('click', function (event) {
        if (profileMenu && profileMenu.contains(event.target)) {
            return;
        }
        if (profileWrap && profileWrap.contains(event.target)) {
            return;
        }
        closeProfileMenu();
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeProfileMenu();
        }
    });

    function initInitialPage() {
        var initialPage = getPageFromUrl();
        var target = document.querySelector('[data-page="' + initialPage + '"]');
        var title = 'Inventory Dashboard';
        var subtitle = 'Inventory & Warehouse • Overview';

        if (target) {
            title = target.getAttribute('data-title') || title;
            subtitle = target.getAttribute('data-subtitle') || subtitle;
        } else {
            title = app.getAttribute('data-page-title') || title;
            subtitle = app.getAttribute('data-page-subtitle') || subtitle;
        }

        loadPage(initialPage, title, subtitle, false);
    }

    document.addEventListener('DOMContentLoaded', function () {
        initTheme();
        initAccentTheme();
        initClock();
        initNavigation();
        initMobileSidebar();
        initProfileMenu();
        initNotifications();
        initCustomScrollbars();
        initInitialPage();
        refreshIcons();
    });
}());
