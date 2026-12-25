/* =========================================================
   ERP GLOBAL JS
   Page injection, shell actions, loaders, no-data/error states
   PHP 7.4 safe project JS. No framework dependency.
========================================================= */
(function (window, document) {
    'use strict';

    var STORAGE_KEYS = {
        sidebar: 'erp_sidebar_collapsed',
        theme: 'erp_theme_mode',
        lastModule: 'erp_last_module'
    };

    var activeController = null;

    function byId(id) {
        return document.getElementById(id);
    }

    function qs(selector, root) {
        return (root || document).querySelector(selector);
    }

    function qsa(selector, root) {
        return Array.prototype.slice.call((root || document).querySelectorAll(selector));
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

    function buildPageUrl(slug) {
        var endpoint = getEndpoint();
        endpoint = endpoint.replace(/\/+$/, '');
        slug = String(slug || '').replace(/^\/+/, '');

        return endpoint + '/' + encodeURIComponent(slug);
    }

    function moduleLabelFromSlug(slug) {
        var activeBtn = qs('[data-finance-route="' + slug + '"]');
        var label = activeBtn ? activeBtn.textContent : slug;

        label = String(label || '').replace(/\s+/g, ' ').trim();

        return label || 'Module';
    }

    function setActiveRoute(slug) {
        qsa('[data-finance-route]').forEach(function (btn) {
            if (btn.getAttribute('data-finance-route') === slug) {
                btn.classList.add('is-active');
            } else {
                btn.classList.remove('is-active');
            }
        });

        var title = byId('financeCurrentModule');
        if (title) {
            title.textContent = moduleLabelFromSlug(slug);
        }

        localStorage.setItem(STORAGE_KEYS.lastModule, slug);
    }

    function loaderHtml(message) {
        return '' +
            '<section class="finance-global-state finance-global-loader" aria-live="polite">' +
                '<div class="finance-loader-ring"></div>' +
                '<strong>' + escapeHtml(message || 'Loading page') + '</strong>' +
                '<span>Please wait while the module loads.</span>' +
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

        scripts.forEach(function (oldScript) {
            var newScript = document.createElement('script');
            var attrs = oldScript.attributes;
            var i;

            for (i = 0; i < attrs.length; i += 1) {
                newScript.setAttribute(attrs[i].name, attrs[i].value);
            }

            if (oldScript.src) {
                newScript.src = oldScript.src;
            } else {
                newScript.text = oldScript.text || oldScript.textContent || oldScript.innerHTML || '';
            }

            oldScript.parentNode.replaceChild(newScript, oldScript);
        });
    }

    function loadPage(slug, options) {
        var target = getMainContent();

        options = options || {};
        slug = slug || getInitialModule();

        if (!target) {
            return Promise.reject(new Error('Main content container not found.'));
        }

        setActiveRoute(slug);
        showLoader('Loading ' + moduleLabelFromSlug(slug));

        if (activeController && typeof activeController.abort === 'function') {
            activeController.abort();
        }

        if (window.AbortController) {
            activeController = new AbortController();
        } else {
            activeController = null;
        }

        document.dispatchEvent(new CustomEvent('erp:before-page-load', {
            detail: {
                slug: slug
            }
        }));

        return fetch(buildPageUrl(slug), {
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

                executeInjectedScripts(target);
                refreshIcons();

                document.dispatchEvent(new CustomEvent('erp:page-loaded', {
                    detail: {
                        slug: slug,
                        target: target
                    }
                }));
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

                document.dispatchEvent(new CustomEvent('erp:page-error', {
                    detail: {
                        slug: slug,
                        error: error
                    }
                }));
            });
    }

    function updateShellIcons() {
        var collapseBtn = byId('financeSidebarCollapse');
        var themeBtn = byId('financeThemeToggle');

        if (collapseBtn) {
            collapseBtn.innerHTML = document.body.classList.contains('finance-sidebar-collapsed')
                ? '<i data-lucide="panel-left-open"></i>'
                : '<i data-lucide="panel-left-close"></i>';
        }

        if (themeBtn) {
            themeBtn.innerHTML = document.body.classList.contains('finance-dark-mode')
                ? '<i data-lucide="sun"></i>'
                : '<i data-lucide="moon"></i>';
        }

        refreshIcons();
    }

    function applySavedShellState() {
        var savedSidebar = localStorage.getItem(STORAGE_KEYS.sidebar);
        var savedTheme = localStorage.getItem(STORAGE_KEYS.theme);

        if (savedSidebar === '1') {
            document.body.classList.add('finance-sidebar-collapsed');
        }

        if (savedTheme === 'dark') {
            document.body.classList.add('finance-dark-mode');
        }

        updateShellIcons();
    }

    function toggleSidebar() {
        document.body.classList.toggle('finance-sidebar-collapsed');

        localStorage.setItem(
            STORAGE_KEYS.sidebar,
            document.body.classList.contains('finance-sidebar-collapsed') ? '1' : '0'
        );

        updateShellIcons();
    }

    function toggleTheme() {
        document.body.classList.toggle('finance-dark-mode');

        localStorage.setItem(
            STORAGE_KEYS.theme,
            document.body.classList.contains('finance-dark-mode') ? 'dark' : 'light'
        );

        updateShellIcons();

        document.dispatchEvent(new CustomEvent('erp:theme-changed', {
            detail: {
                theme: document.body.classList.contains('finance-dark-mode') ? 'dark' : 'light'
            }
        }));
    }

    function closeNotificationPanel() {
        var panel = byId('financeNotificationPanel');
        if (panel) {
            panel.classList.remove('is-open');
        }
    }

    function toggleNotificationPanel(event) {
        var panel = byId('financeNotificationPanel');

        if (!panel) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();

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
        backdrop.style.display = 'grid';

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

        toast.className = 'finance-toast finance-toast-' + (type || 'info');
        toast.innerHTML = '' +
            '<i data-lucide="' + (type === 'success' ? 'check-circle-2' : type === 'danger' ? 'x-circle' : 'info') + '"></i>' +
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

    function bindShellEvents() {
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

        document.addEventListener('click', function (event) {
            var routeBtn = event.target.closest('[data-finance-route]');
            var retryBtn = event.target.closest('[data-finance-retry]');

            if (routeBtn) {
                event.preventDefault();
                loadPage(routeBtn.getAttribute('data-finance-route'));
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
    }

    function init() {
        var initialModule = getInitialModule();

        applySavedShellState();
        bindShellEvents();
        refreshIcons();

        loadPage(initialModule, {
            replace: true
        });
    }

    window.FinERP = {
        loadPage: loadPage,
        showLoader: showLoader,
        showEmpty: showEmpty,
        showError: showError,
        showToast: showToast,
        openModal: openModal,
        closeModal: closeModal,
        refreshIcons: refreshIcons
    };

    window.FinCore = window.FinERP;

    document.addEventListener('DOMContentLoaded', init);

}(window, document));