(function () {
    'use strict';

    var content = document.getElementById('procurementPageContent');
    var sidebar = document.getElementById('procSidebar');
    var overlay = document.getElementById('procMobileOverlay');
    var pageTitle = document.getElementById('procPageTitle');
    var pageSubtitle = document.getElementById('procPageSubtitle');

    function erpAlert(message) {
        if (window.ErpDialog && typeof window.ErpDialog.alert === 'function') {
            return window.ErpDialog.alert(String(message == null ? '' : message));
        }
        window.alert(String(message == null ? '' : message));
        return Promise.resolve();
    }

    function erpConfirm(message, options) {
        if (window.ErpDialog && typeof window.ErpDialog.confirm === 'function') {
            return window.ErpDialog.confirm(String(message == null ? '' : message), options || {});
        }
        return Promise.resolve(window.confirm(String(message == null ? '' : message)));
    }

    function erpPrompt(message, defaultValue, options) {
        if (window.ErpDialog && typeof window.ErpDialog.prompt === 'function') {
            return window.ErpDialog.prompt(
                String(message == null ? '' : message),
                defaultValue == null ? '' : String(defaultValue),
                options || {}
            );
        }
        return Promise.resolve(window.prompt(
            String(message == null ? '' : message),
            defaultValue == null ? '' : String(defaultValue)
        ));
    }

    function currentQueryString() {
        var params = new URLSearchParams(window.location.search || '');
        var auth = window.PROCUREMENT_AUTH_QUERY || {};
        var ctx = window.PROCUREMENT_COMPANY_CONTEXT || {};
        var key;
        var dropKeys = [];

        // Remove mangled keys from double-encoded URLs (look like "user_id=9104&appuser=...").
        params.forEach(function (value, paramKey) {
            if (!paramKey || String(paramKey).indexOf('=') >= 0 || String(paramKey).indexOf('&') >= 0) {
                dropKeys.push(paramKey);
            }
        });
        dropKeys.forEach(function (paramKey) {
            params.delete(paramKey);
        });

        for (key in auth) {
            if (!Object.prototype.hasOwnProperty.call(auth, key)) {
                continue;
            }

            if (auth[key] !== null && auth[key] !== undefined && String(auth[key]) !== '') {
                params.set(key, String(auth[key]));
            }
        }

        if (parseInt(ctx.brand_id || 0, 10) > 0) {
            params.set('brand_id', String(ctx.brand_id));
        }

        var serialized = params.toString();
        return serialized ? '?' + serialized : '';
    }

    function syncBrowserUrl(page) {
        if (!window.history || typeof window.history.replaceState !== 'function') {
            return;
        }

        page = page || 'dashboard';
        var adminUrl = window.PROCUREMENT_ADMIN_URL || '/index.php/procurement/admin';
        var pageUrl = window.PROCUREMENT_PAGE_URL || adminUrl + '/page';
        var target = page === 'dashboard'
            ? adminUrl
            : pageUrl + '/' + encodeURIComponent(page);

        target += currentQueryString();

        if (window.location.href !== target) {
            window.history.replaceState({ procPage: page }, '', target);
        }
    }

    function closest(el, selector) {
        if (!el) {
            return null;
        }

        if (el.closest) {
            return el.closest(selector);
        }

        while (el) {
            if (el.matches && el.matches(selector)) {
                return el;
            }

            el = el.parentElement;
        }

        return null;
    }

    function escapeHtml(value) {
        return String(value || '').replace(/[&<>"']/g, function (c) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[c];
        });
    }

    function money(value) {
        var amount = Number(value || 0);

        if (isNaN(amount) || amount < 0) {
            amount = 0;
        }

        return '₹' + amount.toLocaleString('en-IN', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function setButtonBusy(button, busy, busyText) {
        if (!button) {
            return;
        }

        if (busy) {
            button.setAttribute('data-original-text', button.innerHTML);
            button.disabled = true;

            if (busyText) {
                button.innerHTML = busyText;
            }

            return;
        }

        button.disabled = false;

        if (button.hasAttribute('data-original-text')) {
            button.innerHTML = button.getAttribute('data-original-text');
            button.removeAttribute('data-original-text');
        }
    }

    function showMessage(box, type, text) {
        if (!box) {
            return;
        }

        box.className = 'proc-message ' + type + ' show';
        box.innerHTML = escapeHtml(text || '');
    }

    function showPageError(title, message) {
        if (!content) {
            return;
        }

        content.innerHTML =
            '<div class="proc-card">' +
                '<span class="proc-pill red">Error</span>' +
                '<h3>' + escapeHtml(title || 'Unable to load page') + '</h3>' +
                '<p>' + escapeHtml(message || 'Please check server logs.') + '</p>' +
            '</div>';
    }

    function parseJsonResponse(response) {
        return response.text().then(function (text) {
            var data;

            if (!response.ok) {
                throw new Error('Request failed. HTTP ' + response.status + (text ? ' - ' + text.substring(0, 240) : ''));
            }

            if (!text) {
                throw new Error('Empty server response.');
            }

            try {
                data = JSON.parse(text);
            } catch (err) {
                throw new Error('Server did not return valid JSON. PHP output: ' + text.substring(0, 240));
            }

            return data;
        });
    }

    function procAuthUrl(baseUrl) {
        var url = String(baseUrl || '');
        var auth = '';
        try {
            auth = String(currentQueryString() || '').replace(/^\?/, '');
        } catch (e) {
            auth = '';
        }
        if (!auth) {
            return url;
        }
        return url + (url.indexOf('?') >= 0 ? '&' : '?') + auth;
    }

    function post(url, formData) {
        if (!url) {
            return Promise.reject(new Error('Missing endpoint URL.'));
        }

        url = procAuthUrl(url);

        // Ensure brand/user auth is present in multipart bodies for POST controllers.
        if (formData && typeof formData.append === 'function') {
            var auth = window.PROCUREMENT_AUTH_QUERY || {};
            var ctx = window.PROCUREMENT_COMPANY_CONTEXT || {};
            Object.keys(auth).forEach(function (key) {
                if (auth[key] !== null && auth[key] !== undefined && String(auth[key]) !== '' && !formData.has(key)) {
                    formData.append(key, String(auth[key]));
                }
            });
            if (parseInt(ctx.brand_id || 0, 10) > 0 && !formData.has('brand_id')) {
                formData.append('brand_id', String(ctx.brand_id));
            }
        }

        return fetch(url, {
            method: 'POST',
            body: formData || new FormData(),
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin'
        }).then(parseJsonResponse);
    }

    function get(url) {
        if (!url) {
            return Promise.reject(new Error('Missing endpoint URL.'));
        }

        return fetch(procAuthUrl(url), {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin'
        }).then(parseJsonResponse);
    }

    var procNotificationState = {
        enabled: window.PROC_NOTIFICATION_APP_ENABLED !== false,
        soundEnabled: false,
        unreadCount: 0,
        pollTimer: null
    };

    var procNotificationAudioContext = null;
    var procNotificationAudioUnlockBound = false;

    function bindNotificationAudioUnlock() {
        if (procNotificationAudioUnlockBound) {
            return;
        }

        procNotificationAudioUnlockBound = true;

        var unlock = function () {
            ensureNotificationAudioContext();
        };

        document.addEventListener('pointerdown', unlock, true);
        document.addEventListener('keydown', unlock, true);
    }

    function ensureNotificationAudioContext() {
        try {
            var AudioCtx = window.AudioContext || window.webkitAudioContext;

            if (!AudioCtx) {
                return Promise.resolve(null);
            }

            if (!procNotificationAudioContext) {
                procNotificationAudioContext = new AudioCtx();
            }

            if (procNotificationAudioContext.state === 'suspended') {
                return procNotificationAudioContext.resume().then(function () {
                    return procNotificationAudioContext;
                }).catch(function () {
                    return procNotificationAudioContext;
                });
            }

            return Promise.resolve(procNotificationAudioContext);
        } catch (err) {
            return Promise.resolve(null);
        }
    }

    function procNotificationSoundEnabled(value) {
        return value === true || value === 1 || value === '1';
    }

    var PROC_NOTIFICATION_PAGE_MAP = {
        inventory_incoming: 'incoming-requests',
        quotation_received: 'quotations',
        rfq_sent: 'rfq',
        finance_handoff: 'finance-handoff',
        finance_approval: 'finance-handoff',
        purchase_order_created: 'purchase-orders',
        prn_received: 'return-requests',
        prn_created: 'return-requests',
        prn_approved: 'prn-queue',
        prn_rejected: 'return-requests',
        vendor_response: 'purchase-orders'
    };

    function procNotificationUrl(base, suffix) {
        var url = String(base || '');

        if (suffix) {
            url = url.replace(/\/$/, '') + '/' + suffix;
        }

        return url + currentQueryString();
    }

    function closeNotificationDropdown() {
        var dropdown = document.getElementById('procNotificationDropdown');
        var button = document.getElementById('procNotificationBtn');

        if (dropdown) {
            dropdown.classList.remove('open');
        }

        if (button) {
            button.setAttribute('aria-expanded', 'false');
        }
    }

    function toggleNotificationDropdown() {
        var dropdown = document.getElementById('procNotificationDropdown');
        var button = document.getElementById('procNotificationBtn');

        if (!dropdown || !button) {
            return;
        }

        var willOpen = !dropdown.classList.contains('open');
        dropdown.classList.toggle('open', willOpen);
        button.setAttribute('aria-expanded', willOpen ? 'true' : 'false');

        if (willOpen) {
            ensureNotificationAudioContext();
            refreshNotifications(false);
        }
    }

    function updateNotificationBadge(count) {
        var badge = document.getElementById('procNotificationBadge');
        var value = Math.max(0, parseInt(count || 0, 10));

        if (!badge) {
            return;
        }

        if (!procNotificationState.enabled || value <= 0) {
            badge.classList.remove('show');
            badge.textContent = '0';
            return;
        }

        badge.classList.add('show');
        badge.textContent = value > 99 ? '99+' : String(value);
    }

    function playNotificationSound() {
        if (!procNotificationState.soundEnabled) {
            return;
        }

        ensureNotificationAudioContext().then(function (ctx) {
            if (!ctx || ctx.state !== 'running') {
                return;
            }

            try {
                var oscillator = ctx.createOscillator();
                var gain = ctx.createGain();
                oscillator.type = 'sine';
                oscillator.frequency.value = 880;
                gain.gain.value = 0.04;
                oscillator.connect(gain);
                gain.connect(ctx.destination);
                oscillator.start();
                oscillator.stop(ctx.currentTime + 0.12);
            } catch (err) {
            }
        });
    }

    function renderNotificationFeed(payload) {
        var list = document.getElementById('procNotificationList');
        var items = payload && payload.items ? payload.items : [];
        var html = '';
        var i;
        var item;
        var unreadClass;

        if (!list) {
            return;
        }

        if (!procNotificationState.enabled) {
            list.innerHTML = '<div class="proc-notification-empty">In-app notifications are turned off in settings.</div>';
            return;
        }

        if (!items.length) {
            list.innerHTML = '<div class="proc-notification-empty">No recent updates yet.</div>';
            return;
        }

        for (i = 0; i < items.length; i++) {
            item = items[i];
            unreadClass = parseInt(item.is_read || 0, 10) === 0 ? ' unread' : '';
            html +=
                '<button type="button" class="proc-notification-item' + unreadClass + '" data-proc-notification-item="' + escapeHtml(item.id || '') + '" data-proc-notification-page="' + escapeHtml(item.link_page || '') + '" data-proc-notification-event="' + escapeHtml(item.event_key || '') + '">' +
                    '<strong>' + escapeHtml(item.title || 'Update') + '</strong>' +
                    '<span>' + escapeHtml(item.message || '') + '</span>' +
                    '<small>' + escapeHtml(item.time_ago || '') + '</small>' +
                '</button>';
        }

        list.innerHTML = html;
    }

    function refreshNotifications(playSoundOnIncrease) {
        var feedUrl = window.PROC_NOTIFICATION_FEED_URL;

        if (!feedUrl || !procNotificationState.enabled) {
            updateNotificationBadge(0);
            renderNotificationFeed({ items: [] });
            return Promise.resolve();
        }

        return get(procNotificationUrl(feedUrl)).then(function (json) {
            var data = json && json.data ? json.data : {};
            var nextCount = parseInt(data.unread_count || 0, 10);

            procNotificationState.soundEnabled = procNotificationSoundEnabled(data.sound_enabled);
            procNotificationState.enabled = data.enabled !== false;

            if (playSoundOnIncrease && nextCount > procNotificationState.unreadCount) {
                playNotificationSound();
            }

            procNotificationState.unreadCount = nextCount;
            updateNotificationBadge(nextCount);
            renderNotificationFeed(data);
        }).catch(function () {
        });
    }

    function initNotifications() {
        if (!document.getElementById('procNotificationBtn')) {
            return;
        }

        bindNotificationAudioUnlock();
        refreshNotifications(false);

        if (procNotificationState.pollTimer) {
            window.clearInterval(procNotificationState.pollTimer);
        }

        procNotificationState.pollTimer = window.setInterval(function () {
            refreshNotifications(true);
        }, 60000);
    }

    window.procRefreshNotifications = function () {
        return refreshNotifications(true);
    };

    function closeSidebar() {
        if (sidebar) {
            sidebar.classList.remove('open');
        }

        if (overlay) {
            overlay.classList.remove('open');
        }
    }

    function openSidebar() {
        if (sidebar) {
            sidebar.classList.add('open');
        }

        if (overlay) {
            overlay.classList.add('open');
        }
    }

    function findNav(page) {
        return document.querySelector('.proc-nav-item[data-page="' + page + '"]');
    }

    function setActive(page, link) {
        var items = document.querySelectorAll('.proc-nav-item');
        var i;

        for (i = 0; i < items.length; i++) {
            items[i].classList.toggle('active', items[i].getAttribute('data-page') === page);
        }

        link = link || findNav(page);

        if (link) {
            if (pageTitle) {
                pageTitle.textContent = link.getAttribute('data-title') || 'Procurement';
            }

            if (pageSubtitle) {
                pageSubtitle.textContent = link.getAttribute('data-subtitle') || '';
            }
        }
    }

    function executeInlineScripts(container) {
        var scripts;
        var i;
        var oldScript;
        var newScript;
        var attrs;
        var j;

        if (!container) {
            return;
        }

        scripts = container.querySelectorAll('script');

        for (i = 0; i < scripts.length; i++) {
            oldScript = scripts[i];
            newScript = document.createElement('script');
            attrs = oldScript.attributes;

            for (j = 0; j < attrs.length; j++) {
                newScript.setAttribute(attrs[j].name, attrs[j].value);
            }

            newScript.text = oldScript.text || oldScript.textContent || oldScript.innerHTML || '';
            oldScript.parentNode.replaceChild(newScript, oldScript);
        }
    }

    function initialiseLoadedPage() {
        recalculateBudgets(document);
        applyIncomingSearch();
        initialiseVendorPage();
    }

    function loadPage(page, clickedLink) {
        var baseUrl;
        var url;

        if (!content) {
            return;
        }

        page = page || 'dashboard';
        baseUrl = window.PROCUREMENT_PAGE_URL || '/index.php/procurement/admin/page';
        url = baseUrl + '/' + encodeURIComponent(page) + currentQueryString();

        content.innerHTML =
            '<div class="proc-loader-card">' +
                '<div class="proc-loader-dot"></div>' +
                '<strong>Loading</strong>' +
                '<span>Preparing workspace</span>' +
            '</div>';

        fetch(url, {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin'
        })
            .then(function (response) {
                return response.text().then(function (html) {
                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status + (html ? ' - ' + html.substring(0, 240) : ''));
                    }

                    return html;
                });
            })
            .then(function (html) {
                content.innerHTML = html;
                executeInlineScripts(content);
                setActive(page, clickedLink || findNav(page));
                closeSidebar();
                initialiseLoadedPage();
                syncBrowserUrl(page);
                if (typeof window.procRefreshNotifications === 'function') {
                    window.procRefreshNotifications();
                }
            })
            .catch(function (error) {
                showPageError('Unable to load ' + page, error.message || 'AJAX page request failed.');
            });
    }

    window.procurementLoadPage = loadPage;

    function applyIncomingSearch() {
        var search = document.getElementById('procIncomingSearch');
        var rows = document.querySelectorAll('[data-proc-incoming-row]');
        var value;
        var i;
        var rowText;

        if (!search || !rows.length) {
            return;
        }

        value = String(search.value || '').toLowerCase().trim();

        for (i = 0; i < rows.length; i++) {
            rowText = rows[i].getAttribute('data-search') || '';
            rows[i].style.display = value === '' || rowText.indexOf(value) !== -1 ? '' : 'none';
        }
    }

    function recalculateBudgets(scope) {
        var root = scope || document;
        var forms = root.querySelectorAll('[data-proc-budget-form]');
        var i;
        var j;
        var rows;
        var qty;
        var rate;
        var total;
        var grand;
        var rowTotal;
        var grandBox;

        for (i = 0; i < forms.length; i++) {
            rows = forms[i].querySelectorAll('[data-budget-row]');
            grand = 0;

            for (j = 0; j < rows.length; j++) {
                qty = rows[j].querySelector('.proc-budget-qty');
                rate = rows[j].querySelector('.proc-budget-rate');
                rowTotal = rows[j].querySelector('[data-budget-total]');

                total = Number(qty && qty.value ? qty.value : 0) * Number(rate && rate.value ? rate.value : 0);

                if (isNaN(total) || total < 0) {
                    total = 0;
                }

                grand += total;

                if (rowTotal) {
                    rowTotal.innerHTML = money(total);
                }
            }

            grandBox = forms[i].querySelector('[data-budget-grand]');

            if (grandBox) {
                grandBox.innerHTML = money(grand);
            }
        }
    }

    window.procAcceptIncoming = function (button, id) {
        if (!id) {
            erpAlert('Invalid incoming request.');
            return;
        }

        erpConfirm('Accept this Inventory request and start sourcing?').then(function (ok) {
            if (!ok) {
                return;
            }

            setButtonBusy(button, true, 'Accepting...');

            post((window.PROC_INCOMING_ACCEPT_URL || '') + '/' + encodeURIComponent(id))
                .then(function (json) {
                    erpAlert(json.message || 'Request accepted.');

                    if (json.success) {
                        loadPage('sourcing', findNav('sourcing'));
                    } else {
                        setButtonBusy(button, false);
                    }
                })
                .catch(function (error) {
                    erpAlert(error.message || 'Accept failed.');
                    setButtonBusy(button, false);
                });
        });
    };

    window.procRejectIncoming = function (button, id) {
        if (!id) {
            erpAlert('Invalid incoming request.');
            return;
        }

        erpPrompt('Reject reason for Inventory:', '').then(function (reason) {
            var formData;

            if (reason === null) {
                return;
            }

            formData = new FormData();
            formData.append('reason', reason);

            setButtonBusy(button, true, 'Rejecting...');

            post((window.PROC_INCOMING_REJECT_URL || '') + '/' + encodeURIComponent(id), formData)
                .then(function (json) {
                    erpAlert(json.message || 'Request rejected.');

                    if (json.success) {
                        loadPage('incoming-requests', findNav('incoming-requests'));
                    } else {
                        setButtonBusy(button, false);
                    }
                })
                .catch(function (error) {
                    erpAlert(error.message || 'Reject failed.');
                    setButtonBusy(button, false);
                });
        });
    };

    window.procChooseQuotation = function (button, quotationId) {
        if (!quotationId) {
            erpAlert('Invalid quotation.');
            return;
        }

        erpPrompt('Selection note:', 'Best value quotation selected.').then(function (note) {
            var formData;

            if (note === null) {
                return;
            }

            formData = new FormData();
            formData.append('quotation_id', quotationId);
            formData.append('selection_note', note);

            setButtonBusy(button, true, 'Choosing...');

            post(window.PROC_QUOTE_CHOOSE_URL, formData)
                .then(function (json) {
                    if (json.success) {
                        if (typeof window.procShowToast === 'function') {
                            window.procShowToast(json.message || 'Quotation selected.');
                        } else {
                            erpAlert(json.message || 'Quotation selected.');
                        }
                    } else {
                        erpAlert(json.message || 'Quotation selection failed.');
                        setButtonBusy(button, false);
                    }
                })
                .catch(function (error) {
                    erpAlert(error.message || 'Quotation selection failed.');
                    setButtonBusy(button, false);
                });
        });
    };

    window.procSendQuotationToFinance = function (button, quotationId) {
        if (!quotationId) {
            erpAlert('Invalid quotation.');
            return;
        }

        erpConfirm('Send this selected quotation to Finance?').then(function (ok) {
            var formData;

            if (!ok) {
                return;
            }

            formData = new FormData();
            formData.append('quotation_id', quotationId);

            setButtonBusy(button, true, 'Sending...');

            post(window.PROC_QUOTE_SEND_FINANCE_URL, formData)
                .then(function (json) {
                    if (json.success) {
                        if (typeof window.procShowToast === 'function') {
                            window.procShowToast(json.message || 'Sent to Finance.');
                        } else {
                            erpAlert(json.message || 'Sent to Finance.');
                        }
                    } else {
                        erpAlert(json.message || 'Finance handoff failed.');
                        setButtonBusy(button, false);
                    }
                })
                .catch(function (error) {
                    erpAlert(error.message || 'Finance handoff failed.');
                    setButtonBusy(button, false);
                });
        });
    };

    window.procGeneratePo = function (button, handoffId) {
        var endpoint = window.PROC_PO_CREATE_URL || '';

        if (!handoffId) {
            erpAlert('Invalid finance handoff.');
            return;
        }

        if (!endpoint) {
            erpAlert('PO create endpoint is missing. Check PROC_PO_CREATE_URL in procurement index view.');
            return;
        }

        erpConfirm('Generate PO and email it to the vendor?').then(function (ok) {
            if (!ok) {
                return;
            }

            setButtonBusy(button, true, 'Generating...');

            post(endpoint + '/' + encodeURIComponent(handoffId))
                .then(function (json) {
                    erpAlert(json.message || 'PO process completed.');

                    if (json.success) {
                        loadPage('purchase-orders', findNav('purchase-orders'));
                    } else {
                        setButtonBusy(button, false);
                    }
                })
                .catch(function (error) {
                    erpAlert(error.message || 'PO generation failed.');
                    setButtonBusy(button, false);
                });
        });
    };

    window.procEmailPo = function (button, poId) {
        var endpoint = window.PROC_PO_EMAIL_URL || '';

        if (!poId) {
            erpAlert('Invalid purchase order.');
            return;
        }

        if (!endpoint) {
            erpAlert('PO email endpoint is missing. Check PROC_PO_EMAIL_URL in procurement index view.');
            return;
        }

        erpConfirm('Email this purchase order to the vendor?').then(function (ok) {
            if (!ok) {
                return;
            }

            setButtonBusy(button, true, 'Emailing...');

            post(endpoint + '/' + encodeURIComponent(poId))
                .then(function (json) {
                    erpAlert(json.message || 'PO email request completed.');

                    if (json.success) {
                        loadPage('purchase-orders', findNav('purchase-orders'));
                    } else {
                        setButtonBusy(button, false);
                    }
                })
                .catch(function (error) {
                    erpAlert(error.message || 'PO email failed.');
                    setButtonBusy(button, false);
                });
        });
    };



    window.procSelectPoFromCard = function (card, openForm) {
        if (!card) {
            return;
        }
        window.procSelectPoForInvoice(
            card.getAttribute('data-po-id'),
            card.getAttribute('data-po-no'),
            card.getAttribute('data-vendor-name'),
            card.getAttribute('data-total'),
            !!openForm
        );
    };

    window.procFilterInvoicesByPo = function (poId) {
        var selectedId = String(poId || '');
        var cards = document.querySelectorAll('.vi-register-card[data-po-id]');
        var visible = 0;
        cards.forEach(function (card) {
            var match = selectedId !== '' && String(card.getAttribute('data-po-id') || '') === selectedId;
            card.classList.toggle('is-visible', match);
            if (match) {
                visible += 1;
            }
        });

        var prompt = document.getElementById('viInvoiceEmptyPrompt');
        var emptyForPo = document.getElementById('viInvoiceEmptyForPo');
        var countEl = document.getElementById('viInvoiceVisibleCount');
        var subEl = document.getElementById('viInvoicePanelSub');
        var banner = document.getElementById('viSelectedPoBanner');
        var label = document.getElementById('viSelectedPoLabel');
        var selectedCard = document.querySelector('.vi-po-card.is-selected');

        if (prompt) {
            prompt.style.display = selectedId ? 'none' : '';
        }
        if (emptyForPo) {
            emptyForPo.style.display = selectedId && visible === 0 ? '' : 'none';
        }
        if (countEl) {
            countEl.textContent = selectedId ? (visible + ' shown') : '0 shown';
        }
        if (subEl) {
            subEl.textContent = selectedId
                ? 'Invoices tagged to the selected PO'
                : 'Select a PO on the left to view its invoices';
        }
        if (banner) {
            banner.classList.toggle('is-visible', !!selectedId);
        }
        if (label && selectedCard) {
            var poNo = selectedCard.getAttribute('data-po-no') || '';
            var vendor = selectedCard.getAttribute('data-vendor-name') || '';
            label.textContent = (poNo || ('PO #' + selectedId)) + (vendor ? (' · ' + vendor) : '');
        } else if (label && !selectedId) {
            label.textContent = '—';
        }
    };

    window.procClearPoInvoiceFilter = function () {
        document.querySelectorAll('.vi-po-card.is-selected').forEach(function (card) {
            card.classList.remove('is-selected');
        });
        var select = document.getElementById('procInvoicePoSelect');
        if (select) {
            select.value = '';
        }
        window.procFilterInvoicesByPo('');
    };

    window.procSelectPoForInvoice = function (poId, poNo, vendorName, totalAmount, openForm) {
        var select = document.getElementById('procInvoicePoSelect');
        var total = document.getElementById('procInvoiceTotal');
        var subtotal = document.getElementById('procInvoiceSubtotal');
        var card = document.querySelector('.vi-po-card[data-po-id="' + String(poId || '') + '"]');

        document.querySelectorAll('.vi-po-card.is-selected').forEach(function (node) {
            node.classList.remove('is-selected');
        });
        if (card) {
            card.classList.add('is-selected');
            if (!poNo) {
                poNo = card.getAttribute('data-po-no') || poNo;
            }
            if (!vendorName) {
                vendorName = card.getAttribute('data-vendor-name') || vendorName;
            }
            if (!totalAmount) {
                totalAmount = card.getAttribute('data-total') || totalAmount;
            }
        }

        if (select) {
            select.value = String(poId || '');
        }
        if (total && totalAmount) {
            total.value = String(totalAmount || '');
        }
        if (subtotal && totalAmount) {
            subtotal.value = String(totalAmount || '');
        }

        window.procFilterInvoicesByPo(poId);

        if (openForm) {
            var details = document.querySelector('.vi-form-details');
            if (details && !details.open) {
                details.open = true;
            }
            if (select) {
                select.focus();
            }
        }

        if (typeof window.procShowToast === 'function') {
            window.procShowToast('Showing invoices for PO ' + (poNo || '') + (vendorName ? (' · ' + vendorName) : ''));
        }
    };

    window.procRequestAdvanceInvoice = function (button, poId) {
        if (!poId) {
            erpAlert('Invalid purchase order.');
            return;
        }
        erpConfirm('Send advance/proforma invoice upload link to the vendor?').then(function (ok) {
            if (!ok) { return; }
            setButtonBusy(button, true, 'Sending...');
            post((window.PROC_INVOICE_REQUEST_ADVANCE_URL || '') + '/' + encodeURIComponent(poId))
                .then(function (json) {
                    erpAlert(json.message || 'Advance invoice request completed.');
                    loadPage('vendor-invoices', findNav('vendor-invoices'));
                })
                .catch(function (error) {
                    erpAlert(error.message || 'Advance invoice request failed.');
                    setButtonBusy(button, false);
                });
        });
    };

    window.procRequestFinalInvoice = function (button, poId) {
        if (!poId) {
            erpAlert('Invalid purchase order.');
            return;
        }
        erpConfirm('Send final invoice upload link to the vendor?').then(function (ok) {
            if (!ok) { return; }
            setButtonBusy(button, true, 'Sending...');
            post((window.PROC_INVOICE_REQUEST_FINAL_URL || '') + '/' + encodeURIComponent(poId))
                .then(function (json) {
                    erpAlert(json.message || 'Final invoice request completed.');
                    loadPage('vendor-invoices', findNav('vendor-invoices'));
                })
                .catch(function (error) {
                    erpAlert(error.message || 'Final invoice request failed.');
                    setButtonBusy(button, false);
                });
        });
    };

    window.procVerifyInvoice = function (button, invoiceId) {
        if (!invoiceId) {
            erpAlert('Invalid invoice.');
            return;
        }
        erpConfirm('Mark this vendor invoice as verified?').then(function (ok) {
            if (!ok) { return; }
            setButtonBusy(button, true, 'Verifying...');
            post((window.PROC_INVOICE_VERIFY_URL || '') + '/' + encodeURIComponent(invoiceId))
                .then(function (json) {
                    erpAlert(json.message || 'Invoice verification completed.');
                    if (json.success) {
                        loadPage('vendor-invoices', findNav('vendor-invoices'));
                    } else {
                        setButtonBusy(button, false);
                    }
                })
                .catch(function (error) {
                    erpAlert(error.message || 'Invoice verification failed.');
                    setButtonBusy(button, false);
                });
        });
    };

    window.procSendInvoiceToFinance = function (button, invoiceId) {
        if (!invoiceId) {
            erpAlert('Invalid invoice.');
            return;
        }
        erpConfirm('Send this verified invoice and attachment to Finance for payment? Inventory will be notified.').then(function (ok) {
            if (!ok) { return; }
            setButtonBusy(button, true, 'Sending...');
            post((window.PROC_INVOICE_SEND_FINANCE_URL || '') + '/' + encodeURIComponent(invoiceId))
                .then(function (json) {
                    erpAlert(json.message || 'Invoice Finance handoff completed.');
                    if (json.success) {
                        loadPage('vendor-invoices', findNav('vendor-invoices'));
                    } else {
                        setButtonBusy(button, false);
                    }
                })
                .catch(function (error) {
                    erpAlert(error.message || 'Invoice Finance handoff failed.');
                    setButtonBusy(button, false);
                });
        });
    };

    window.procSyncInvoiceFinancePayments = function (button) {
        if (button) {
            setButtonBusy(button, true, 'Syncing...');
        }
        post(window.PROC_INVOICE_SYNC_FINANCE_URL || '')
            .then(function (json) {
                erpAlert(json.message || 'Finance payment statuses synced.');
                if (json.success) {
                    loadPage('vendor-invoices', findNav('vendor-invoices'));
                } else if (button) {
                    setButtonBusy(button, false);
                }
            })
            .catch(function (error) {
                erpAlert(error.message || 'Finance payment sync failed.');
                if (button) {
                    setButtonBusy(button, false);
                }
            });
    };

    var viPaymentPreviewInvoiceId = 0;

    function procPaymentModalEl() {
        var modals = document.querySelectorAll('#viPaymentEmailModal');
        var modal = modals.length ? modals[modals.length - 1] : null;
        var i;
        for (i = 0; i < modals.length - 1; i++) {
            if (modals[i].parentNode) {
                modals[i].parentNode.removeChild(modals[i]);
            }
        }
        if (modal && modal.parentNode !== document.body) {
            document.body.appendChild(modal);
        }
        return modal;
    }

    window.procClosePaymentEmailModal = function () {
        var modal = procPaymentModalEl();
        if (modal) {
            modal.classList.remove('is-open');
            modal.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('vi-modal-open');
            var sendBtn = modal.querySelector('#viPaymentEmailSendBtn');
            if (sendBtn) {
                sendBtn.disabled = false;
                sendBtn.textContent = 'Send Email to Vendor';
                setButtonBusy(sendBtn, false);
            }
        }
        viPaymentPreviewInvoiceId = 0;
    };

    window.procPreviewPaymentReceipt = function (invoiceId) {
        if (!invoiceId) {
            erpAlert('Invalid invoice.');
            return;
        }
        fetch((window.PROC_PAYMENT_EMAIL_PREVIEW_URL || '') + '/' + encodeURIComponent(invoiceId), {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(function (res) { return res.json(); })
            .then(function (json) {
                if (!json || !json.success || !json.preview) {
                    erpAlert((json && json.message) || 'Preview failed.');
                    return;
                }
                var p = json.preview;
                viPaymentPreviewInvoiceId = invoiceId;
                var modal = procPaymentModalEl();
                var meta = modal ? modal.querySelector('#viPaymentEmailMeta') : document.getElementById('viPaymentEmailMeta');
                var body = modal ? modal.querySelector('#viPaymentEmailBody') : document.getElementById('viPaymentEmailBody');
                var warn = modal ? modal.querySelector('#viPaymentEmailWarnings') : document.getElementById('viPaymentEmailWarnings');
                var sendBtn = modal ? modal.querySelector('#viPaymentEmailSendBtn') : document.getElementById('viPaymentEmailSendBtn');
                if (meta) {
                    meta.innerHTML = [
                        ['To', p.to_email || '—'],
                        ['CC', p.cc_email || '—'],
                        ['Subject', p.subject || '—'],
                        ['Reference', (p.payment_details && p.payment_details.payment_reference_no) || '—'],
                        ['Paid Amount', (p.payment_details && p.payment_details.paid_amount) != null ? p.payment_details.paid_amount : '—']
                    ].map(function (row) {
                        return '<div class="vi-pay-comm-item"><small>' + row[0] + '</small><strong>' + String(row[1]).replace(/</g, '&lt;') + '</strong></div>';
                    }).join('');
                }
                if (body) {
                    body.innerHTML = p.body_html || '';
                }
                if (warn) {
                    if (p.warnings && p.warnings.length) {
                        warn.style.display = 'block';
                        warn.textContent = p.warnings.join(' ');
                    } else {
                        warn.style.display = 'none';
                        warn.textContent = '';
                    }
                }
                if (sendBtn) {
                    sendBtn.disabled = !p.can_send;
                    sendBtn.style.display = '';
                    sendBtn.textContent = p.can_send ? 'Send Email to Vendor' : 'Send Unavailable';
                }
                if (modal) {
                    document.body.classList.add('vi-modal-open');
                    modal.classList.add('is-open');
                    modal.setAttribute('aria-hidden', 'false');
                }
            })
            .catch(function (error) {
                erpAlert(error.message || 'Preview failed.');
            });
    };

    window.procConfirmSendPaymentReceipt = function () {
        if (!viPaymentPreviewInvoiceId) {
            return;
        }
        var modal = procPaymentModalEl();
        var btn = modal ? modal.querySelector('#viPaymentEmailSendBtn') : document.getElementById('viPaymentEmailSendBtn');
        if (btn) {
            setButtonBusy(btn, true, 'Sending...');
        }
        post((window.PROC_PAYMENT_SEND_RECEIPT_URL || '') + '/' + encodeURIComponent(viPaymentPreviewInvoiceId))
            .then(function (json) {
                erpAlert(json.message || 'Payment receipt email processed.');
                procClosePaymentEmailModal();
                if (json.success) {
                    loadPage('vendor-invoices', findNav('vendor-invoices'));
                } else if (btn) {
                    setButtonBusy(btn, false);
                }
            })
            .catch(function (error) {
                erpAlert(error.message || 'Send failed.');
                if (btn) {
                    setButtonBusy(btn, false);
                }
            });
    };

    window.procSendPaymentReceipt = function (button, invoiceId) {
        if (!invoiceId) {
            erpAlert('Invalid invoice.');
            return;
        }
        procPreviewPaymentReceipt(invoiceId);
    };

    window.procResendPaymentReceipt = function (button, invoiceId) {
        if (!invoiceId) {
            erpAlert('Invalid invoice.');
            return;
        }
        erpConfirm('Resend payment receipt email to vendor?').then(function (ok) {
            if (!ok) { return; }
            setButtonBusy(button, true, 'Resending...');
            post((window.PROC_PAYMENT_RESEND_RECEIPT_URL || '') + '/' + encodeURIComponent(invoiceId))
            .then(function (json) {
                erpAlert(json.message || 'Resend completed.');
                if (json.success) {
                    loadPage('vendor-invoices', findNav('vendor-invoices'));
                } else {
                    setButtonBusy(button, false);
                }
            })
            .catch(function (error) {
                erpAlert(error.message || 'Resend failed.');
                setButtonBusy(button, false);
            });
        });
    };

    window.procViewPaymentMailLog = function (invoiceId) {
        if (!invoiceId) {
            erpAlert('Invalid invoice.');
            return;
        }
        fetch((window.PROC_PAYMENT_MAIL_LOG_URL || '') + '/' + encodeURIComponent(invoiceId), {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(function (res) { return res.json(); })
            .then(function (json) {
                if (!json || !json.success) {
                    erpAlert((json && json.message) || 'Mail log unavailable.');
                    return;
                }
                var rows = json.data || [];
                if (!rows.length) {
                    erpAlert('No payment advice mail logs for this invoice yet.');
                    return;
                }
                var lines = rows.map(function (row) {
                    return [
                        '#' + row.id,
                        row.send_mode || 'manual',
                        row.mail_status || '',
                        row.to_email || '',
                        row.sent_at || row.created_at || '',
                        row.error_message || ''
                    ].filter(Boolean).join(' · ');
                });
                erpAlert('Payment mail log:\n\n' + lines.join('\n'));
            })
            .catch(function (error) {
                erpAlert(error.message || 'Mail log failed.');
            });
    };

    window.procToggleAutoPaymentAdvice = function (checkbox, invoiceId) {
        if (!invoiceId || !checkbox) {
            return;
        }
        var formData = new FormData();
        formData.append('enabled', checkbox.checked ? '1' : '0');
        post((window.PROC_PAYMENT_TOGGLE_AUTO_URL || '') + '/' + encodeURIComponent(invoiceId), formData)
            .then(function (json) {
                if (!json.success) {
                    checkbox.checked = !checkbox.checked;
                }
                erpAlert(json.message || 'Auto-send setting updated.');
            })
            .catch(function (error) {
                checkbox.checked = !checkbox.checked;
                erpAlert(error.message || 'Auto-send update failed.');
            });
    };

        window.procRequestInvoiceCorrection = function (button, invoiceId) {
        if (!invoiceId) {
            erpAlert('Invalid invoice.');
            return;
        }
        erpPrompt('Reason for requesting a better/corrected invoice copy:', 'Invoice copy is unclear or details need correction.').then(function (reason) {
            var formData;
            if (reason === null) {
                return;
            }
            formData = new FormData();
            formData.append('reason', reason);
            setButtonBusy(button, true, 'Sending...');
            post((window.PROC_INVOICE_CORRECTION_URL || '') + '/' + encodeURIComponent(invoiceId), formData)
                .then(function (json) {
                    erpAlert(json.message || 'Invoice correction request completed.');
                    if (json.success) {
                        loadPage('vendor-invoices', findNav('vendor-invoices'));
                    } else {
                        setButtonBusy(button, false);
                    }
                })
                .catch(function (error) {
                    erpAlert(error.message || 'Invoice correction request failed.');
                    setButtonBusy(button, false);
                });
        });
    };

    function handleInvoiceReceiveSubmit(form) {
        var button = form.querySelector('button[type="submit"]');
        var box = form.querySelector('[data-form-msg]');
        if (!window.PROC_INVOICE_RECEIVE_URL) {
            showMessage(box, 'error', 'Invoice receive endpoint is missing.');
            return;
        }
        setButtonBusy(button, true, 'Saving...');
        post(window.PROC_INVOICE_RECEIVE_URL, new FormData(form))
            .then(function (json) {
                showMessage(box, json.success ? 'success' : 'error', json.message || 'Invoice saved.');
                if (json.success) {
                    setTimeout(function () {
                        loadPage('vendor-invoices', findNav('vendor-invoices'));
                    }, 850);
                }
            })
            .catch(function (error) {
                showMessage(box, 'error', error.message || 'Invoice save failed.');
            })
            .finally(function () {
                setButtonBusy(button, false);
            });
    }

    window.procSyncPurchaseReturns = function (button) {
        setButtonBusy(button, true, 'Syncing...');

        post(window.PROC_RETURN_SYNC_URL || '')
            .then(function (json) {
                erpAlert(json.message || 'Return statuses synced.');

                if (json.success) {
                    loadPage('return-requests', findNav('return-requests'));
                } else {
                    setButtonBusy(button, false);
                }
            })
            .catch(function (error) {
                erpAlert(error.message || 'Return sync failed.');
                setButtonBusy(button, false);
            });
    };

    window.procCreateReturnWorkflow = function (button, integrationId) {
        if (!integrationId) { erpAlert('Invalid return request.'); return; }
        erpConfirm('Create return / replacement workflow from this Inventory DB request?').then(function (ok) {
            if (!ok) { return; }
            setButtonBusy(button, true, 'Creating...');
            post((window.PROC_RETURN_CREATE_FROM_INVENTORY_URL || '') + '/' + encodeURIComponent(integrationId))
                .then(function (json) {
                    erpAlert(json.message || 'Return workflow created.');
                    if (json.success) { loadPage('return-requests', findNav('return-requests')); } else { setButtonBusy(button, false); }
                })
                .catch(function (error) { erpAlert(error.message || 'Return workflow failed.'); setButtonBusy(button, false); });
        });
    };

    window.procGenerateReturnNote = function (button, returnId) {
        if (!returnId) { erpAlert('Invalid purchase return.'); return; }
        erpConfirm('Push accepted return / replacement to the next module?').then(function (ok) {
            if (!ok) { return; }
            setButtonBusy(button, true, 'Generating...');
            post((window.PROC_RETURN_NOTE_URL || '') + '/' + encodeURIComponent(returnId))
                .then(function (json) {
                    erpAlert(json.message || 'Return / replacement handoff updated.');
                    if (json.success) { loadPage('prn-queue', findNav('prn-queue')); } else { setButtonBusy(button, false); }
                })
                .catch(function (error) { erpAlert(error.message || 'Return / replacement handoff failed.'); setButtonBusy(button, false); });
        });
    };

    window.procCloseReturn = function (button, returnId) {
        if (!returnId) { erpAlert('Invalid purchase return.'); return; }
        erpPrompt('Closure note:', '').then(function (note) {
            var formData;
            if (note === null) { return; }
            formData = new FormData();
            formData.append('note', note);
            setButtonBusy(button, true, 'Closing...');
            post((window.PROC_RETURN_CLOSE_URL || '') + '/' + encodeURIComponent(returnId), formData)
                .then(function (json) {
                    erpAlert(json.message || 'Return closed.');
                    if (json.success) { loadPage('prn-queue', findNav('prn-queue')); } else { setButtonBusy(button, false); }
                })
                .catch(function (error) { erpAlert(error.message || 'Return close failed.'); setButtonBusy(button, false); });
        });
    };

    function handleBudgetSubmit(form) {
        var button = form.querySelector('button[type="submit"]');
        var box = form.querySelector('[data-form-msg]');

        setButtonBusy(button, true, 'Saving...');

        post(window.PROC_BUDGET_SAVE_URL, new FormData(form))
            .then(function (json) {
                showMessage(box, json.success ? 'success' : 'error', json.message || 'Saved.');

                if (json.success) {
                    setTimeout(function () {
                        loadPage('rfq', findNav('rfq'));
                    }, 700);
                }
            })
            .catch(function (error) {
                showMessage(box, 'error', error.message || 'Budget save failed.');
            })
            .finally(function () {
                setButtonBusy(button, false);
            });
    }

    function handleVendorSubmit(form) {
        var button = form.querySelector('button[type="submit"]');
        var box = form.querySelector('[data-form-msg]');

        setButtonBusy(button, true, 'Saving...');

        post(window.PROC_VENDOR_SAVE_URL, new FormData(form))
            .then(function (json) {
                showMessage(box, json.success ? 'success' : 'error', json.message || 'Saved.');

                if (json.success) {
                    setTimeout(function () {
                        loadPage('vendors', findNav('vendors'));
                    }, 650);
                }
            })
            .catch(function (error) {
                showMessage(box, 'error', error.message || 'Vendor save failed.');
            })
            .finally(function () {
                setButtonBusy(button, false);
            });
    }

    function handleRfqSubmit(form) {
        var button = form.querySelector('button[type="submit"]');
        var box = form.querySelector('[data-form-msg]');

        setButtonBusy(button, true, 'Sending...');

        post(window.PROC_RFQ_CREATE_URL, new FormData(form))
            .then(function (json) {
                var sentCount = json && json.data && parseInt(json.data.sent_count, 10);
                var failedCount = json && json.data && parseInt(json.data.failed_count, 10);
                var emailSent = json && (json.email_sent === true || (sentCount > 0 && !isNaN(sentCount)));
                var allFailed = json && json.success && (failedCount > 0 || json.email_sent === false) && !emailSent;

                if (allFailed) {
                    showMessage(box, 'error', json.message || 'RFQ created but email was not delivered.');
                } else if (json.success && failedCount > 0) {
                    showMessage(box, 'error', json.message || 'RFQ created with some email failures.');
                } else {
                    showMessage(box, json.success ? 'success' : 'error', json.message || 'RFQ saved.');
                }

                if (json.success) {
                    setTimeout(function () {
                        loadPage('rfq', findNav('rfq'));
                    }, allFailed ? 1800 : 850);
                }
            })
            .catch(function (error) {
                showMessage(box, 'error', error.message || 'RFQ creation failed.');
            })
            .finally(function () {
                setButtonBusy(button, false);
            });
    }

    function handleRecommendSubmit(form) {
        var button = form.querySelector('button[type="submit"]');

        setButtonBusy(button, true, 'Checking...');

        post(window.PROC_QUOTE_RECOMMEND_URL, new FormData(form))
            .then(function (json) {
                erpAlert(json.message || 'Recommendation updated.');

                if (json.success) {
                    loadPage('quotations', findNav('quotations'));
                }
            })
            .catch(function (error) {
                erpAlert(error.message || 'Recommendation failed.');
            })
            .finally(function () {
                setButtonBusy(button, false);
            });
    }

    function removeOldRefreshButton() {
        var refreshButtons = document.querySelectorAll('[data-proc-refresh-page]');
        var i;

        for (i = 0; i < refreshButtons.length; i++) {
            if (refreshButtons[i].parentNode) {
                refreshButtons[i].parentNode.removeChild(refreshButtons[i]);
            }
        }
    }

    function renderThemeIcon(theme) {
        var themeIcon = document.querySelector('.proc-theme-icon');

        if (!themeIcon) {
            return;
        }

        if (theme === 'dark') {
            themeIcon.innerHTML =
                '<svg viewBox="0 0 24 24" aria-hidden="true">' +
                    '<circle cx="12" cy="12" r="4"></circle>' +
                    '<path d="M12 2v2"></path>' +
                    '<path d="M12 20v2"></path>' +
                    '<path d="m4.93 4.93 1.41 1.41"></path>' +
                    '<path d="m17.66 17.66 1.41 1.41"></path>' +
                    '<path d="M2 12h2"></path>' +
                    '<path d="M20 12h2"></path>' +
                    '<path d="m6.34 17.66-1.41 1.41"></path>' +
                    '<path d="m19.07 4.93-1.41 1.41"></path>' +
                '</svg>';
        } else {
            themeIcon.innerHTML =
                '<svg viewBox="0 0 24 24" aria-hidden="true">' +
                    '<path d="M21 12.79A9 9 0 1 1 11.21 3"></path>' +
                '</svg>';
        }
    }

    document.addEventListener('click', function (event) {
        var nav = closest(event.target, '.proc-nav-item');
        var goPage = closest(event.target, '[data-proc-go-page]');
        var refresh = closest(event.target, '[data-proc-refresh-page]');
        var menuBtn = closest(event.target, '#procMenuBtn');
        var notificationBtn = closest(event.target, '#procNotificationBtn');
        var notificationItem = closest(event.target, '[data-proc-notification-item]');
        var markAllBtn = closest(event.target, '[data-proc-mark-all-notifications]');
        var notificationSettingsBtn = closest(event.target, '[data-proc-open-notification-settings]');
        var notificationWrap = document.getElementById('procNotificationWrap');
        var active;
        var page;
        var notificationId;
        var targetPage;
        var markAllUrl;

        if (notificationItem) {
            event.preventDefault();
            notificationId = notificationItem.getAttribute('data-proc-notification-item');
            targetPage = notificationItem.getAttribute('data-proc-notification-page') || '';
            if (!targetPage) {
                targetPage = PROC_NOTIFICATION_PAGE_MAP[notificationItem.getAttribute('data-proc-notification-event') || ''] || 'dashboard';
            }

            if (notificationId && window.PROC_NOTIFICATION_MARK_READ_URL) {
                post(procNotificationUrl(window.PROC_NOTIFICATION_MARK_READ_URL, notificationId), new FormData()).then(function () {
                    refreshNotifications(false);
                }).catch(function () {
                });
            }

            closeNotificationDropdown();
            loadPage(targetPage, findNav(targetPage));
            return;
        }

        if (markAllBtn) {
            event.preventDefault();
            markAllUrl = window.PROC_NOTIFICATION_MARK_ALL_READ_URL;
            if (markAllUrl) {
                post(procNotificationUrl(markAllUrl), new FormData()).then(function () {
                    refreshNotifications(false);
                }).catch(function () {
                });
            }
            return;
        }

        if (notificationSettingsBtn) {
            event.preventDefault();
            closeNotificationDropdown();
            window.__procSettingsTargetTab = 'notifications';
            loadPage('settings', findNav('settings'));
            return;
        }

        if (notificationBtn) {
            event.preventDefault();
            toggleNotificationDropdown();
            return;
        }

        if (notificationWrap && !closest(event.target, '#procNotificationWrap')) {
            closeNotificationDropdown();
        }

        if (nav) {
            event.preventDefault();
            loadPage(nav.getAttribute('data-page'), nav);
            return;
        }

        if (goPage) {
            event.preventDefault();
            page = goPage.getAttribute('data-proc-go-page') || 'dashboard';
            loadPage(page, findNav(page));
            return;
        }

        if (refresh) {
            event.preventDefault();
            active = document.querySelector('.proc-nav-item.active');
            page = active ? active.getAttribute('data-page') : 'dashboard';
            loadPage(page, active);
            return;
        }

        if (menuBtn) {
            event.preventDefault();
            openSidebar();
            return;
        }
    }, true);

    document.addEventListener('input', function (event) {
        if (closest(event.target, '[data-proc-budget-form]')) {
            recalculateBudgets(closest(event.target, '[data-proc-budget-form]'));
        }

        if (event.target && event.target.id === 'procIncomingSearch') {
            applyIncomingSearch();
        }
    }, true);

    document.addEventListener('submit', function (event) {
        var form = closest(event.target, '[data-proc-budget-form]');

        if (form) {
            event.preventDefault();
            handleBudgetSubmit(form);
            return;
        }

        form = closest(event.target, '[data-proc-vendor-form]');

        if (form) {
            event.preventDefault();
            handleVendorSubmit(form);
            return;
        }

        form = closest(event.target, '[data-proc-rfq-form]');

        if (form) {
            event.preventDefault();
            handleRfqSubmit(form);
            return;
        }

        form = closest(event.target, '[data-proc-recommend-form]');

        if (form) {
            event.preventDefault();
            handleRecommendSubmit(form);
            return;
        }

        form = closest(event.target, '[data-proc-invoice-receive-form]');

        if (form) {
            event.preventDefault();
            handleInvoiceReceiveSubmit(form);
        }
    }, true);

    if (overlay) {
        overlay.addEventListener('click', closeSidebar);
    }

    (function initialiseThemeAndProfile() {
        var themeButton = document.getElementById('procThemeToggleBtn');
        var profileButton = document.getElementById('procProfileBtn');
        var profilePopover = document.getElementById('procProfilePopover');

        function setTheme(theme) {
            theme = theme === 'dark' ? 'dark' : 'light';

            document.documentElement.setAttribute('data-proc-theme', theme);
            localStorage.setItem('procurement_theme', theme);
            renderThemeIcon(theme);

            if (themeButton) {
                themeButton.classList.add('proc-theme-btn');
                themeButton.setAttribute('aria-label', theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode');
                themeButton.setAttribute('title', theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode');
            }
        }

        setTheme(localStorage.getItem('procurement_theme') || 'light');

        if (themeButton) {
            themeButton.addEventListener('click', function () {
                var currentTheme = document.documentElement.getAttribute('data-proc-theme') || 'light';
                setTheme(currentTheme === 'dark' ? 'light' : 'dark');
            });
        }

        if (profileButton && profilePopover) {
            profileButton.addEventListener('click', function (event) {
                event.stopPropagation();
                profilePopover.classList.toggle('open');
            });

            document.addEventListener('click', function (event) {
                if (!profilePopover.contains(event.target) && event.target !== profileButton) {
                    profilePopover.classList.remove('open');
                }
            });
        }
    }());


    function vendorRoot() {
        return document.querySelector('[data-vnd-root]');
    }

    function vendorAuthUrl(baseUrl) {
        return procAuthUrl(baseUrl);
    }

    function vendorUrl(type) {
        var root = vendorRoot();
        var attr = root ? root.getAttribute('data-vnd-' + type + '-url') : '';
        var map = {
            save: window.VND_VENDOR_SAVE_URL || window.PROC_VENDOR_SAVE_URL || '',
            update: window.VND_VENDOR_UPDATE_URL || window.PROC_VENDOR_UPDATE_URL || '',
            delete: window.VND_VENDOR_DELETE_URL || window.PROC_VENDOR_DELETE_URL || '',
            batch: window.VND_VENDOR_BATCH_URL || ''
        };
        return procAuthUrl(attr || map[type] || '');
    }

    function vendorStop(event) {
        if (event) {
            event.preventDefault();
            event.stopPropagation();
            if (event.stopImmediatePropagation) {
                event.stopImmediatePropagation();
            }
        }
    }

    function vendorRows() {
        return Array.prototype.slice.call(document.querySelectorAll('[data-vnd-row]'));
    }

    function vendorGet(row) {
        if (!row) {
            return {};
        }
        try {
            return JSON.parse(row.getAttribute('data-vnd-json') || '{}');
        } catch (e) {
            return {};
        }
    }

    function vendorNormalize(value) {
        return String(value == null ? '' : value).toLowerCase().trim();
    }

    function vendorLabel(value) {
        value = String(value || '-').replace(/_/g, ' ');
        return value.replace(/\b\w/g, function (c) { return c.toUpperCase(); });
    }

    function vendorEsc(value) {
        return escapeHtml(value == null ? '' : value);
    }

    function vendorModal(id) {
        return document.getElementById(id);
    }

    function vendorOpenModal(modal) {
        if (modal) {
            modal.hidden = false;
            document.documentElement.classList.add('vnd-modal-open');
        }
    }

    function vendorCloseModal(modal) {
        if (modal) {
            modal.hidden = true;
            document.documentElement.classList.remove('vnd-modal-open');
        }
    }

    function vendorMessage(form, type, text) {
        var box = form ? form.querySelector('[data-vnd-form-msg]') : null;
        if (!box) {
            return;
        }
        box.className = 'vnd-message ' + String(type || '') + (text ? ' show' : '');
        box.textContent = text || '';
    }

    function vendorDefaultRecord() {
        return {
            vendor_tier: 'preferred',
            status: 'active',
            payment_terms: 'Net 30',
            compliance_status: 'pending_review',
            contract_status: 'active',
            bank_verification_status: 'pending',
            integration_key_status: 'not_configured',
            country: 'India'
        };
    }

    function vendorFillForm(vendor) {
        var form = document.querySelector('[data-vnd-vendor-form]');
        var title = document.getElementById('vndFormTitle');
        var kicker = document.getElementById('vndFormKicker');
        var submit = document.getElementById('vndSubmitBtn');
        var key;

        if (!form) {
            return;
        }

        vendor = vendor || {};
        form.reset();

        for (key in vendor) {
            if (Object.prototype.hasOwnProperty.call(vendor, key) && form.elements[key]) {
                form.elements[key].value = vendor[key] == null ? '' : vendor[key];
            }
        }

        if (form.elements.vendor_id) {
            form.elements.vendor_id.value = vendor.id || vendor.vendor_id || '';
        }
        if (form.elements.id) {
            form.elements.id.value = vendor.id || vendor.vendor_id || '';
        }
        if (title) {
            title.textContent = (vendor.id || vendor.vendor_id) ? 'Edit Vendor' : 'Add Vendor';
        }
        if (kicker) {
            kicker.textContent = (vendor.id || vendor.vendor_id) ? 'Update Vendor' : 'Create Vendor';
        }
        if (submit) {
            submit.disabled = false;
            submit.textContent = (vendor.id || vendor.vendor_id) ? 'Update Vendor' : 'Save Vendor';
        }
        vendorMessage(form, '', '');
        vendorOpenModal(vendorModal('vndVendorModal'));
    }

    function vendorProfileField(label, value) {
        return '<div class="vnd-profile-box"><span>' + vendorEsc(label) + '</span><strong>' + vendorEsc(value || '-') + '</strong></div>';
    }

    function vendorPercent(value) {
        var n = Number(value || 0);
        if (isNaN(n)) { n = 0; }
        n = Math.max(0, Math.min(100, n));
        return n.toFixed(1) + '%';
    }

    function vendorSetText(id, value) {
        var el = document.getElementById(id);
        if (el) {
            el.textContent = value || '-';
        }
    }

    function vendorSetPill(id, value) {
        var el = document.getElementById(id);
        if (el) {
            el.className = 'vnd-pill ' + vendorNormalize(value || 'preferred');
            el.textContent = vendorLabel(value || 'preferred');
        }
    }

    window.__procActiveVendorProfile = null;
    window.__procPurchasePeriod = 'month';

    function vendorMoney(value) {
        var num = Number(value || 0);
        if (isNaN(num)) {
            num = 0;
        }
        try {
            return '₹' + num.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        } catch (e) {
            return '₹' + num.toFixed(2);
        }
    }

    function vendorRenderPurchaseHistory(payload) {
        var summary = document.getElementById('vndPurchaseSummary');
        var lists = document.getElementById('vndPurchaseLists');
        var data;
        var s;
        var items;
        var pos;
        var invs;
        var itemRows;
        var poRows;
        var invRows;

        if (!summary || !lists) {
            return;
        }

        data = payload && payload.data ? payload.data : {};
        s = data.summary || {};
        summary.innerHTML =
            vendorProfileField('POs', s.po_count || 0) +
            vendorProfileField('Invoices', s.invoice_count || 0) +
            vendorProfileField('Items', s.item_count || 0) +
            vendorProfileField('Invoice Spend', vendorMoney(s.invoice_spend || 0));

        items = data.purchase_items || [];
        pos = data.purchase_orders || [];
        invs = data.invoices || [];

        itemRows = items.length ? items.map(function (it) {
            return '<tr>' +
                '<td><strong>' + escapeHtml(it.item_name || '—') + '</strong><small>' + escapeHtml(it.item_code || '') + '</small></td>' +
                '<td>' + escapeHtml(it.qty || 0) + ' ' + escapeHtml(it.uom || '') + '</td>' +
                '<td>' + vendorMoney(it.line_total || 0) + '</td>' +
                '<td>' + escapeHtml(it.po_no || '—') + '</td>' +
                '<td>' + escapeHtml(it.po_date || '—') + '</td>' +
                '<td>' + (it.invoiced ? '<span class="vnd-pill active">Invoiced</span>' : '<span class="vnd-pill">Open</span>') + '</td>' +
                '<td>' + escapeHtml((it.invoice_nos || []).join(', ') || '—') + '</td>' +
                '</tr>';
        }).join('') : '<tr><td colspan="7">No purchase items in this period.</td></tr>';

        poRows = pos.length ? pos.map(function (po) {
            return '<tr><td>' + escapeHtml(po.po_no || ('#' + po.id)) + '</td><td>' + escapeHtml(po.po_date || '—') + '</td><td>' + vendorMoney(po.total_amount) + '</td><td>' + escapeHtml(vendorLabel(po.vendor_accept_status || po.po_status || '—')) + '</td></tr>';
        }).join('') : '<tr><td colspan="4">No purchase orders in this period.</td></tr>';
        invRows = invs.length ? invs.map(function (inv) {
            return '<tr><td>' + escapeHtml(inv.invoice_no || ('#' + inv.id)) + '</td><td>' + escapeHtml(inv.invoice_date || '—') + '</td><td>' + vendorMoney(inv.total_amount) + '</td><td>' + escapeHtml(vendorLabel(inv.finance_payment_status || inv.invoice_status || '—')) + '</td><td>' + escapeHtml(inv.po_no || '—') + '</td></tr>';
        }).join('') : '<tr><td colspan="5">No invoices in this period.</td></tr>';

        lists.innerHTML =
            '<div class="vnd-profile-box vnd-profile-box-wide"><span>Purchase Items</span>' +
            '<table class="vnd-purchase-table"><thead><tr><th>Item</th><th>Qty</th><th>Amount</th><th>PO</th><th>Date</th><th>Invoice</th><th>Invoice No</th></tr></thead><tbody>' + itemRows + '</tbody></table></div>' +
            '<div class="vnd-profile-box vnd-profile-box-wide"><span>Purchase Orders</span>' +
            '<table class="vnd-purchase-table"><thead><tr><th>PO</th><th>Date</th><th>Amount</th><th>Status</th></tr></thead><tbody>' + poRows + '</tbody></table></div>' +
            '<div class="vnd-profile-box vnd-profile-box-wide"><span>Invoices</span>' +
            '<table class="vnd-purchase-table"><thead><tr><th>Invoice</th><th>Date</th><th>Amount</th><th>Payment</th><th>PO</th></tr></thead><tbody>' + invRows + '</tbody></table></div>';
    }

    function vendorLoadPurchaseHistory(period) {
        var vendor = window.__procActiveVendorProfile || {};
        var id = vendor.id || vendor.vendor_id;
        var summary = document.getElementById('vndPurchaseSummary');
        var lists = document.getElementById('vndPurchaseLists');
        var base = window.PROC_VENDOR_HISTORY_URL || window.VND_VENDOR_HISTORY_URL || '';
        var url;

        if (!id || !base) {
            if (summary) {
                summary.innerHTML = '<div class="vnd-profile-box vnd-profile-box-wide"><span>Error</span><strong>Open a vendor profile first.</strong></div>';
            }
            return;
        }

        window.__procPurchasePeriod = period || window.__procPurchasePeriod || 'month';
        Array.prototype.forEach.call(document.querySelectorAll('[data-vnd-period]'), function (btn) {
            btn.classList.toggle('is-period-active', btn.getAttribute('data-vnd-period') === window.__procPurchasePeriod);
        });

        if (summary) {
            summary.innerHTML = '<div class="vnd-profile-box"><span>Loading</span><strong>…</strong></div>';
        }
        if (lists) {
            lists.innerHTML = '';
        }

        url = vendorAuthUrl(String(base).replace(/\/$/, '') + '/' + encodeURIComponent(id) + '?period=' + encodeURIComponent(window.__procPurchasePeriod));
        get(url).then(function (json) {
            if (!json || !json.success) {
                throw new Error((json && json.message) || 'Unable to load history');
            }
            vendorRenderPurchaseHistory(json);
        }).catch(function (err) {
            if (summary) {
                summary.innerHTML = '<div class="vnd-profile-box vnd-profile-box-wide"><span>Error</span><strong>' + escapeHtml(err.message || 'Failed') + '</strong></div>';
            }
        });
    }

    function vendorOpenProfile(vendor) {
        var locationText;
        var quick;
        var profile;
        var contact;
        var financials;
        var operations;

        if (!vendor || !(vendor.id || vendor.vendor_id)) {
            return;
        }

        window.__procActiveVendorProfile = vendor;
        window.__procPurchasePeriod = window.__procPurchasePeriod || 'year';
        locationText = [vendor.city, vendor.state, vendor.country].filter(Boolean).join(', ') || '-';
        vendorSetText('vndProfileName', vendor.vendor_name || 'Vendor');
        vendorSetText('vndProfileTitle', vendor.vendor_name || 'Vendor');
        vendorSetText('vndProfileSub', (vendor.email || vendor.phone || '—'));
        vendorSetText('vndProfileMeta', (vendor.vendor_code || ('#' + (vendor.id || vendor.vendor_id))) + ' · ' + vendorLabel(vendor.tier || vendor.vendor_tier) + ' · ' + locationText);
        vendorSetPill('vndProfileTierPill', vendor.vendor_tier || 'preferred');

        quick = document.getElementById('vndProfileQuick');
        if (quick) {
            quick.innerHTML =
                vendorProfileField('Status', vendorLabel(vendor.status)) +
                vendorProfileField('Compliance', vendorLabel(vendor.compliance_status)) +
                vendorProfileField('Ecosystem ID', vendor.vendor_tag_uid || '—') +
                vendorProfileField('Open POs', vendor.open_po_count || 0);
        }

        profile = document.getElementById('vndProfilePanelProfile');
        if (profile) {
            profile.innerHTML =
                vendorProfileField('Vendor Code', vendor.vendor_code || ('#' + (vendor.id || vendor.vendor_id))) +
                vendorProfileField('Vendor Name', vendor.vendor_name) +
                vendorProfileField('Legal Entity', vendor.legal_entity_name) +
                vendorProfileField('Ecosystem ID', vendor.vendor_tag_uid || '—') +
                vendorProfileField('Tier', vendorLabel(vendor.vendor_tier)) +
                vendorProfileField('Status', vendorLabel(vendor.status)) +
                vendorProfileField('Tax ID', vendor.tax_id || vendor.gstin) +
                vendorProfileField('GSTIN', vendor.gstin) +
                vendorProfileField('PAN', vendor.pan_no) +
                vendorProfileField('Certifications', vendor.certifications) +
                vendorProfileField('Compliance', vendorLabel(vendor.compliance_status)) +
                vendorProfileField('Contract', vendorLabel(vendor.contract_status)) +
                vendorProfileField('Renewal Date', vendor.contract_renewal_date);
        }

        contact = document.getElementById('vndProfilePanelContact');
        if (contact) {
            contact.innerHTML =
                vendorProfileField('Contact Person', vendor.contact_person) +
                vendorProfileField('Primary Contact', vendor.primary_contact_name) +
                vendorProfileField('Primary Email', vendor.primary_contact_email || vendor.email) +
                vendorProfileField('Primary Phone', vendor.primary_contact_phone || vendor.phone) +
                vendorProfileField('Vendor Email', vendor.email) +
                vendorProfileField('Vendor Phone', vendor.phone) +
                vendorProfileField('Website', vendor.official_website_url) +
                vendorProfileField('City', vendor.city) +
                vendorProfileField('State', vendor.state) +
                vendorProfileField('Country', vendor.country) +
                vendorProfileField('Address', vendor.address);
        }

        financials = document.getElementById('vndProfilePanelFinancials');
        if (financials) {
            financials.innerHTML =
                vendorProfileField('Open POs', vendor.open_po_count) +
                vendorProfileField('Payment Terms', vendor.payment_terms) +
                vendorProfileField('Bank Verification', vendorLabel(vendor.bank_verification_status)) +
                vendorProfileField('Contract Status', vendorLabel(vendor.contract_status)) +
                vendorProfileField('Contract Renewal', vendor.contract_renewal_date);
        }

        operations = document.getElementById('vndProfilePanelOperations');
        if (operations) {
            operations.innerHTML =
                vendorProfileField('Overall Rating', vendor.overall_rating ? Number(vendor.overall_rating).toFixed(1) + ' / 5' : '-') +
                vendorProfileField('Quality Rating', vendor.quality_rating ? Number(vendor.quality_rating).toFixed(1) + ' / 5' : '-') +
                vendorProfileField('Delivery Rating', vendor.delivery_rating ? Number(vendor.delivery_rating).toFixed(1) + ' / 5' : '-') +
                vendorProfileField('Price Rating', vendor.price_rating ? Number(vendor.price_rating).toFixed(1) + ' / 5' : '-') +
                vendorProfileField('Delivery Reliability', vendorPercent(vendor.delivery_reliability)) +
                vendorProfileField('Quality Score', vendorPercent(vendor.quality_score)) +
                vendorProfileField('SLA Uptime', vendorPercent(vendor.sla_uptime)) +
                vendorProfileField('Incident Count', vendor.incident_count) +
                vendorProfileField('Risk Label', vendorLabel(vendor.risk_label)) +
                vendorProfileField('Security Risk Score', (vendor.security_risk_score || 0) + ' / 100') +
                vendorProfileField('Integration Key', vendorLabel(vendor.integration_key_status)) +
                vendorProfileField('Supply Keywords', vendor.supply_keywords) +
                vendorProfileField('Communication Log', vendor.communication_log);
        }

        Array.prototype.forEach.call(document.querySelectorAll('[data-vnd-profile-tab]'), function (btn) {
            btn.classList.toggle('active', btn.getAttribute('data-vnd-profile-tab') === 'profile');
        });
        Array.prototype.forEach.call(document.querySelectorAll('[data-vnd-profile-panel]'), function (panel) {
            panel.classList.toggle('active', panel.getAttribute('data-vnd-profile-panel') === 'profile');
        });
        Array.prototype.forEach.call(document.querySelectorAll('[data-vnd-period]'), function (btn) {
            btn.classList.toggle('is-period-active', btn.getAttribute('data-vnd-period') === (window.__procPurchasePeriod || 'year'));
        });
        vendorOpenModal(vendorModal('vndProfileModal'));
        vendorLoadPurchaseHistory(window.__procPurchasePeriod || 'year');
    }

    function vendorApplyFilters() {
        var root = vendorRoot();
        var q;
        var status;
        var tier;
        var compliance;
        var bank;
        var count = 0;
        var empty;

        if (!root) {
            return;
        }

        q = vendorNormalize(document.getElementById('vndSearchInput') && document.getElementById('vndSearchInput').value);
        status = vendorNormalize(document.getElementById('vndStatusFilter') && document.getElementById('vndStatusFilter').value);
        tier = vendorNormalize(document.getElementById('vndTierFilter') && document.getElementById('vndTierFilter').value);
        compliance = vendorNormalize(document.getElementById('vndComplianceFilter') && document.getElementById('vndComplianceFilter').value);
        bank = vendorNormalize(document.getElementById('vndBankFilter') && document.getElementById('vndBankFilter').value);

        vendorRows().forEach(function (row) {
            var ok = true;
            if (q && String(row.getAttribute('data-search') || '').indexOf(q) === -1) { ok = false; }
            if (status && vendorNormalize(row.getAttribute('data-status')) !== status) { ok = false; }
            if (tier && vendorNormalize(row.getAttribute('data-tier')) !== tier) { ok = false; }
            if (compliance && vendorNormalize(row.getAttribute('data-compliance')) !== compliance) { ok = false; }
            if (bank && vendorNormalize(row.getAttribute('data-bank')) !== bank) { ok = false; }
            row.style.display = ok ? '' : 'none';
            if (ok) { count++; }
        });

        empty = document.getElementById('vndEmptyState');
        if (empty) {
            empty.style.display = count ? 'none' : '';
        }
    }

    function vendorSort(key) {
        var tbody = document.getElementById('vndVendorTbody');
        var state;
        var sorted;

        if (!tbody || !key) {
            return;
        }

        state = window.__procVendorSortState || { key: '', direction: 'asc' };
        if (state.key === key) {
            state.direction = state.direction === 'asc' ? 'desc' : 'asc';
        } else {
            state.key = key;
            state.direction = 'asc';
        }
        window.__procVendorSortState = state;

        sorted = vendorRows().sort(function (a, b) {
            var av = vendorGet(a);
            var bv = vendorGet(b);
            var va = av[key];
            var vb = bv[key];
            var na = Number(va);
            var nb = Number(vb);
            var cmp;
            if (!isNaN(na) && !isNaN(nb) && String(va) !== '' && String(vb) !== '') {
                cmp = na - nb;
            } else {
                cmp = vendorNormalize(va).localeCompare(vendorNormalize(vb));
            }
            return state.direction === 'asc' ? cmp : -cmp;
        });
        sorted.forEach(function (row) { tbody.appendChild(row); });
        vendorApplyFilters();
    }

    function vendorExportCsv() {
        var selected = vendorRows().filter(function (row) { return row.style.display !== 'none'; });
        var cols = ['vendor_code', 'vendor_name', 'legal_entity_name', 'vendor_tier', 'status', 'email', 'phone', 'city', 'state', 'gstin', 'pan_no', 'tax_id', 'certifications', 'compliance_status', 'contract_status', 'contract_renewal_date', 'payment_terms', 'total_spend_to_date', 'open_po_count', 'bank_verification_status', 'primary_contact_name', 'primary_contact_email', 'primary_contact_phone'];
        var csv;
        var blob;
        var url;
        var a;

        if (!selected.length) {
            erpAlert('No vendor rows to export.');
            return;
        }

        csv = [cols.join(',')];
        selected.forEach(function (row) {
            var vendor = vendorGet(row);
            csv.push(cols.map(function (col) {
                return '"' + String(vendor[col] == null ? '' : vendor[col]).replace(/"/g, '""') + '"';
            }).join(','));
        });

        blob = new Blob([csv.join('\n')], { type: 'text/csv;charset=utf-8;' });
        url = URL.createObjectURL(blob);
        a = document.createElement('a');
        a.href = url;
        a.download = 'procurement_vendors_' + new Date().toISOString().slice(0, 10) + '.csv';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    }

    function initialiseVendorPage() {
        var invoiceInput = document.querySelector('#vndVendorModal input[name="active_invoice_count"]');
        var invoiceField;
        if (invoiceInput) {
            invoiceField = closest(invoiceInput, '.vnd-field');
            if (invoiceField && invoiceField.parentNode) {
                invoiceField.parentNode.removeChild(invoiceField);
            }
        }
        vendorApplyFilters();
    }

    document.addEventListener('click', function (event) {
        var add = closest(event.target, '#vndAddVendorBtn');
        var closeForm = closest(event.target, '[data-vnd-close-form]');
        var closeProfile = closest(event.target, '[data-vnd-close-profile]');
        var toggle = closest(event.target, '[data-vnd-actions-toggle]');
        var view = closest(event.target, '[data-vnd-view]');
        var edit = closest(event.target, '[data-vnd-edit]');
        var del = closest(event.target, '[data-vnd-delete]');
        var row = closest(event.target, '[data-vnd-row]');
        var clear = closest(event.target, '#vndClearFiltersBtn');
        var exportAll = closest(event.target, '#vndExportAllBtn');
        var sort = closest(event.target, '[data-vnd-sort]');
        var profileTab = closest(event.target, '[data-vnd-profile-tab]');
        var periodBtn = closest(event.target, '[data-vnd-period]');
        var profileEdit = closest(event.target, '#vndProfileEditBtn');
        var menu = closest(event.target, '.vnd-action-menu');
        var rootExists = !!vendorRoot();
        var vendorModalOpen = closest(event.target, '#vndVendorModal') || closest(event.target, '#vndProfileModal');
        var actionMenu;
        var wrap;
        var fd;
        var vendor;

        if (!rootExists && !vendorModalOpen) {
            return;
        }

        if (!menu && !toggle) {
            Array.prototype.forEach.call(document.querySelectorAll('.vnd-action-menu.open'), function (m) {
                m.classList.remove('open');
            });
        }

        if (add) {
            vendorStop(event);
            vendorFillForm(vendorDefaultRecord());
            return;
        }

        if (closeForm) {
            vendorStop(event);
            vendorCloseModal(vendorModal('vndVendorModal'));
            return;
        }

        if (closeProfile) {
            vendorStop(event);
            vendorCloseModal(vendorModal('vndProfileModal'));
            return;
        }

        if (profileEdit) {
            vendorStop(event);
            vendorCloseModal(vendorModal('vndProfileModal'));
            vendorFillForm(window.__procActiveVendorProfile || {});
            return;
        }

        if (toggle) {
            vendorStop(event);
            wrap = closest(toggle, '.vnd-actions');
            actionMenu = wrap ? wrap.querySelector('.vnd-action-menu') : null;
            if (actionMenu) {
                actionMenu.classList.toggle('open');
            }
            return;
        }

        if (view) {
            vendorStop(event);
            vendorOpenProfile(vendorGet(closest(view, '[data-vnd-row]')));
            return;
        }

        if (edit) {
            vendorStop(event);
            vendorFillForm(vendorGet(closest(edit, '[data-vnd-row]')));
            return;
        }

        if (del) {
            vendorStop(event);
            vendor = vendorGet(closest(del, '[data-vnd-row]'));
            if (!(vendor.id || vendor.vendor_id)) {
                erpAlert('Vendor ID missing.');
                return;
            }
            erpConfirm('Delete this vendor?', { danger: true, okLabel: 'Delete' }).then(function (ok) {
                if (!ok) { return; }
                fd = new FormData();
                fd.append('vendor_id', vendor.id || vendor.vendor_id);
                fd.append('id', vendor.id || vendor.vendor_id);
                post(vendorUrl('delete'), fd).then(function (json) {
                    erpAlert(json.message || (json.success ? 'Vendor deleted.' : 'Delete failed.'));
                    if (json.success) {
                        loadPage('vendors', findNav('vendors'));
                    }
                }).catch(function (error) {
                    erpAlert(error.message || 'Delete failed.');
                });
            });
            return;
        }

        if (row && !closest(event.target, 'button, a, input, select, textarea, label, .vnd-actions')) {
            vendorStop(event);
            vendorOpenProfile(vendorGet(row));
            return;
        }

        if (clear) {
            vendorStop(event);
            ['vndSearchInput', 'vndStatusFilter', 'vndTierFilter', 'vndComplianceFilter', 'vndBankFilter'].forEach(function (id) {
                var el = document.getElementById(id);
                if (el) { el.value = ''; }
            });
            vendorApplyFilters();
            return;
        }

        if (exportAll) {
            vendorStop(event);
            vendorExportCsv();
            return;
        }

        if (sort) {
            vendorStop(event);
            vendorSort(sort.getAttribute('data-vnd-sort'));
            return;
        }

        if (profileTab) {
            vendorStop(event);
            var tab = profileTab.getAttribute('data-vnd-profile-tab');
            Array.prototype.forEach.call(document.querySelectorAll('[data-vnd-profile-tab]'), function (btn) {
                btn.classList.toggle('active', btn === profileTab);
            });
            Array.prototype.forEach.call(document.querySelectorAll('[data-vnd-profile-panel]'), function (panel) {
                panel.classList.toggle('active', panel.getAttribute('data-vnd-profile-panel') === tab);
            });
                if (tab === 'purchases') {
                vendorLoadPurchaseHistory(window.__procPurchasePeriod || 'year');
            }
            return;
        }

        if (periodBtn) {
            vendorStop(event);
            vendorLoadPurchaseHistory(periodBtn.getAttribute('data-vnd-period') || 'month');
            return;
        }
    }, true);

    document.addEventListener('input', function (event) {
        if (event.target && event.target.id === 'vndSearchInput') {
            vendorApplyFilters();
        }
    }, true);

    document.addEventListener('change', function (event) {
        if (event.target && ['vndStatusFilter', 'vndTierFilter', 'vndComplianceFilter', 'vndBankFilter'].indexOf(event.target.id) !== -1) {
            vendorApplyFilters();
        }
    }, true);

    document.addEventListener('submit', function (event) {
        var form = closest(event.target, '[data-vnd-vendor-form]');
        var vendorId;
        var button;
        var url;

        if (!form) {
            return;
        }

        vendorStop(event);
        vendorId = form.elements.vendor_id ? form.elements.vendor_id.value : '';
        button = document.getElementById('vndSubmitBtn') || form.querySelector('button[type="submit"]');
        url = vendorId ? vendorUrl('update') : vendorUrl('save');

        if (!url) {
            vendorMessage(form, 'error', 'Vendor endpoint route is missing. Check procurement vendor routes.');
            return;
        }

        setButtonBusy(button, true, vendorId ? 'Updating...' : 'Saving...');
        vendorMessage(form, 'info', vendorId ? 'Updating vendor...' : 'Saving vendor...');

        post(url, new FormData(form)).then(function (json) {
            if (!json.success) {
                vendorMessage(form, 'error', json.message || 'Save failed.');
                setButtonBusy(button, false);
                return;
            }

            vendorMessage(form, 'success', json.message || 'Saved.');
            window.setTimeout(function () {
                vendorCloseModal(vendorModal('vndVendorModal'));
                loadPage('vendors', findNav('vendors'));
            }, 350);
        }).catch(function (error) {
            vendorMessage(form, 'error', error.message || 'Save failed.');
            setButtonBusy(button, false);
        });
    }, true);


    removeOldRefreshButton();
    initNotifications();
    initialiseLoadedPage();
    syncBrowserUrl(window.PROCUREMENT_ACTIVE_PAGE || 'dashboard');
    if (window.PROCUREMENT_ACTIVE_PAGE && window.PROCUREMENT_ACTIVE_PAGE !== 'dashboard') {
        setActive(window.PROCUREMENT_ACTIVE_PAGE, findNav(window.PROCUREMENT_ACTIVE_PAGE));
    }

    // Shared helpers for page-inline scripts (vendors, sourcing, quotations, etc).
    window.procAuthUrl = procAuthUrl;
    window.procCurrentQueryString = currentQueryString;
}());