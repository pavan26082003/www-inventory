(function (window, document) {
    'use strict';

    var MODULES = {
        'accounts-payable': {
            ledgerTabs: ['ledger'],
            glTabs: ['invoices', 'payments', 'payable']
        },
        'accounts-receivable': {
            ledgerTabs: ['ledger'],
            glTabs: ['invoices', 'receivable', 'sales', 'receipts', 'collections']
        },
        inventory: {
            ledgerTabs: [],
            glTabs: ['movement']
        },
        'payroll-finance': {
            ledgerTabs: [],
            glTabs: ['disbursement', 'salary']
        }
    };

    function esc(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function icon(name) {
        return '<i data-lucide="' + esc(name) + '"></i>';
    }

    function postUrl(module, tab, id) {
        var base = (window.financeSubLedgerPostBase || '/finance/sub-ledger/post').replace(/\/$/, '');
        return base + '/' + encodeURIComponent(module) + '/' + encodeURIComponent(tab) + '/' + encodeURIComponent(id);
    }

    function companyId() {
        if (window.financeCompanyId && parseInt(window.financeCompanyId, 10) > 0) {
            return parseInt(window.financeCompanyId, 10);
        }
        var el = document.querySelector('[data-company-id]');
        if (el) {
            return parseInt(el.getAttribute('data-company-id') || '0', 10) || 0;
        }
        return 0;
    }

    function toast(message) {
        if (window.FinERP && typeof window.FinERP.toast === 'function') {
            window.FinERP.toast(message);
            return;
        }
        if (window.ErpDialog && typeof window.ErpDialog.alert === 'function') {
            window.ErpDialog.alert(String(message || ''));
            return;
        }
        window.alert(message);
    }

    function canPost(module, tab) {
        var cfg = MODULES[module];
        if (!cfg) {
            return false;
        }

        tab = String(tab || '').toLowerCase();
        if (cfg.ledgerTabs && cfg.ledgerTabs.indexOf(tab) !== -1) {
            return false;
        }

        if (cfg.glTabs && cfg.glTabs.length > 0) {
            return cfg.glTabs.indexOf(tab) !== -1;
        }

        return true;
    }

    function postToGl(module, tab, id, onDone) {
        if (!canPost(module, tab)) {
            toast('This tab does not support GL posting.');
            return;
        }

        var ask = (window.ErpDialog && typeof window.ErpDialog.confirm === 'function')
            ? window.ErpDialog.confirm('Post this record to the General Ledger?')
            : Promise.resolve(window.confirm('Post this record to the General Ledger?'));

        ask.then(function (ok) {
            if (!ok) {
                return;
            }

            fetch(postUrl(module, tab, id), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ company_id: companyId() })
            })
                .then(function (res) { return res.json(); })
                .then(function (json) {
                    if (!json.success) {
                        throw new Error(json.message || 'GL posting failed.');
                    }
                    var payload = json.data && typeof json.data === 'object' ? json.data : {};
                    if (payload.queued && payload.posting_request_id) {
                        var reqId = payload.posting_request_id;
                        var msg = json.message || ('GL posting request #' + reqId + ' queued for approval.');
                        var askOpen = (window.ErpDialog && typeof window.ErpDialog.confirm === 'function')
                            ? window.ErpDialog.confirm(msg + '\n\nOpen Posting Requests now to approve it?')
                            : Promise.resolve(window.confirm(msg + '\n\nOpen Posting Requests now to approve it?'));
                        askOpen.then(function (openOk) {
                            if (openOk) {
                                var nav = document.querySelector('[data-finance-route="requests"]');
                                if (nav) {
                                    nav.click();
                                } else if (window.FinERP && typeof window.FinERP.loadPage === 'function') {
                                    window.FinERP.loadPage('requests');
                                }
                            } else {
                                toast(msg);
                            }
                        });
                    } else {
                        toast(json.message || 'Posted to GL.');
                    }
                    if (typeof onDone === 'function') {
                        onDone(json);
                    }
                })
                .catch(function (err) {
                    toast(err.message || 'GL posting failed.');
                });
        });
    }

    function canPostRecord(module, tab, recordStatus) {
        if (!canPost(module, tab)) {
            return false;
        }

        var status = String(recordStatus || '').toLowerCase().trim();
        if (module === 'payroll-finance' && tab === 'salary') {
            return ['prepared', 'approved', 'posted', 'paid', 'processed'].indexOf(status) !== -1;
        }
        if (module === 'payroll-finance' && tab === 'disbursement') {
            return ['paid', 'approved', 'processed'].indexOf(status) !== -1;
        }
        if (module === 'inventory' && tab === 'movement') {
            return status === 'posted';
        }

        return true;
    }

    function renderActionButton(module, tab, rowId, glStatus, recordStatus) {
        if (!canPostRecord(module, tab, recordStatus)) {
            return '';
        }
        var posted = String(glStatus || '').toLowerCase();
        if (posted === 'posted' || posted === 'completed') {
            return '';
        }
        var btnClass = {
            'accounts-payable': 'ap-icon-btn',
            'accounts-receivable': 'ar-icon-btn',
            inventory: 'inv-icon-btn',
            'payroll-finance': 'pay-icon-btn'
        }[module] || 'ap-icon-btn';

        return '<button class="' + btnClass + '" type="button" title="Approve &amp; Post to GL (direct)" data-gl-post data-module="' + esc(module) + '" data-tab="' + esc(tab) + '" data-row-id="' + esc(rowId) + '">' + icon('book-open-check') + '</button>';
    }

    function bind(root, module, getTab, reload) {
        root = root || document;
        root.addEventListener('click', function (evt) {
            var btn = evt.target.closest('[data-gl-post]');
            if (!btn || !root.contains(btn)) {
                return;
            }
            evt.preventDefault();
            postToGl(
                btn.getAttribute('data-module') || module,
                btn.getAttribute('data-tab') || (typeof getTab === 'function' ? getTab() : ''),
                btn.getAttribute('data-row-id') || '0',
                reload
            );
        });
    }

    window.FinCoreSubLedgerGl = {
        canPost: canPost,
        canPostRecord: canPostRecord,
        postToGl: postToGl,
        renderActionButton: renderActionButton,
        bind: bind
    };
}(window, document));
