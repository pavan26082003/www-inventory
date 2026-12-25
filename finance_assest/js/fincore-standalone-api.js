/**
 * FinCore standalone product API helper (Phase 1–3).
 * Additive: existing session /finance/... AJAX remains for UI.
 * External/product clients should call api/v1/finance/standalone/* only.
 * PHP 7.4.33 / ES5-compatible browser JS.
 */
(function (window) {
    'use strict';

    var BASE = (window.FINANCE_STANDALONE_API_BASE ||
        (window.location.origin + '/index.php/api/v1/finance/standalone')).replace(/\/$/, '');

    function qs(params) {
        var parts = [];
        Object.keys(params || {}).forEach(function (key) {
            var val = params[key];
            if (val === undefined || val === null || val === '') {
                return;
            }
            parts.push(encodeURIComponent(key) + '=' + encodeURIComponent(String(val)));
        });
        return parts.length ? ('?' + parts.join('&')) : '';
    }

    function request(method, path, body, query) {
        var url = BASE + '/' + String(path || '').replace(/^\//, '') + qs(query);
        var opts = {
            method: method,
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            credentials: 'same-origin'
        };
        if (window.FINANCE_API_TOKEN) {
            opts.headers['Authorization'] = 'Bearer ' + window.FINANCE_API_TOKEN;
        }
        if (window.FINANCE_COMPANY_ID) {
            opts.headers['X-Company-Id'] = String(window.FINANCE_COMPANY_ID);
        }
        if (body && method !== 'GET') {
            opts.body = JSON.stringify(body);
        }
        return fetch(url, opts).then(function (res) {
            return res.json().then(function (json) {
                if (!res.ok || (json && json.success === false)) {
                    var err = new Error((json && json.message) || ('HTTP ' + res.status));
                    err.status = res.status;
                    err.payload = json;
                    throw err;
                }
                return json;
            });
        });
    }

    /** Map of Finance UI modules → standalone resource paths (relative to BASE). */
    var PAGE_MAP = {
        'company-setup': 'parties',
        'parties': 'parties',
        'accounts-payable': 'ap/payable',
        'accounts-receivable': 'ar/receivable',
        'banking-cash': 'banking/bank',
        'tax-management': 'tax/registers/gstInput',
        'general-ledger': 'chart-of-accounts',
        'vouchers': 'vouchers',
        'assets': 'assets/register',
        'inventory': 'inventory/valuation',
        'payroll-finance': 'payroll/salary',
        'financial-reports': 'reports/trial-balance',
        'accounting-controls': 'financial-years'
    };

    window.FinCoreStandaloneApi = {
        base: BASE,
        pageMap: PAGE_MAP,
        get: function (path, query) { return request('GET', path, null, query); },
        post: function (path, body, query) { return request('POST', path, body || {}, query); },
        del: function (path, body, query) { return request('DELETE', path, body || {}, query); },
        pathForPage: function (pageKey) {
            return PAGE_MAP[String(pageKey || '')] || null;
        }
    };
})(window);
