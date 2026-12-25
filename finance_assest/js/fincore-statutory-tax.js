(function (window, document) {
    'use strict';

    var applyUrl = (window.financeStatutoryTaxApplyUrl || '/finance/tax-rules/apply').replace(/\/$/, '');

    function qs(root, selector) {
        return (root || document).querySelector(selector);
    }

    function qsa(root, selector) {
        return Array.prototype.slice.call((root || document).querySelectorAll(selector));
    }

    function fieldValue(form, keys) {
        keys = keys || [];
        for (var i = 0; i < keys.length; i++) {
            var el = form.querySelector('[name="' + keys[i] + '"]');
            if (el && String(el.value || '').trim() !== '') {
                return el.value;
            }
        }
        return '';
    }

    function setField(form, keys, value) {
        keys = keys || [];
        for (var i = 0; i < keys.length; i++) {
            var el = form.querySelector('[name="' + keys[i] + '"]');
            if (el) {
                el.value = value;
                el.dispatchEvent(new Event('input', { bubbles: true }));
                el.dispatchEvent(new Event('change', { bubbles: true }));
                return true;
            }
        }
        return false;
    }

    function num(value) {
        if (value == null || value === '') {
            return 0;
        }
        return parseFloat(String(value).replace(/[^0-9.\-]/g, '')) || 0;
    }

    function money(value) {
        return (Math.round(num(value) * 100) / 100).toFixed(2);
    }

    function companyId() {
        if (window.financeCompanyId && parseInt(window.financeCompanyId, 10) > 0) {
            return parseInt(window.financeCompanyId, 10);
        }
        var el = document.querySelector('[data-company-id]');
        return el ? parseInt(el.getAttribute('data-company-id') || '0', 10) || 0 : 0;
    }

    function payloadFromForm(form, module, tab) {
        var payload = { company_id: companyId(), module: module, tab: tab };
        qsa(form, 'input[name], select[name], textarea[name]').forEach(function (el) {
            if (!el.name) {
                return;
            }
            payload[el.name] = el.value;
        });
        return payload;
    }

    function applyMappedFields(form, data) {
        var map = {
            subtotal_amount: ['subtotal_amount', 'Subtotal'],
            tax_amount: ['tax_amount', 'Tax'],
            total_amount: ['total_amount', 'Total', 'Total Amount'],
            stock_value: ['stock_value', 'Stock Value'],
            value_amount: ['value_amount', 'Value'],
            landed_cost: ['landed_cost', 'Landed Cost'],
            basic_salary: ['basic_salary', 'Basic Salary'],
            allowances: ['allowances', 'Allowances'],
            overtime_amount: ['overtime_amount', 'Overtime'],
            bonus_amount: ['bonus_amount', 'Bonus'],
            pf_amount: ['pf_amount', 'PF'],
            esi_amount: ['esi_amount', 'ESI'],
            tds_amount: ['tds_amount', 'TDS'],
            other_deductions: ['other_deductions', 'Other Deductions'],
            total_deductions: ['total_deductions', 'Total Deductions'],
            net_payable: ['net_payable', 'Net Payable'],
            pf_payable: ['pf_payable'],
            esi_payable: ['esi_payable'],
            tds_payable: ['tds_payable'],
            professional_tax: ['professional_tax'],
            total_payable: ['total_payable']
        };

        Object.keys(map).forEach(function (key) {
            if (data[key] == null) {
                return;
            }
            setField(form, map[key], money(data[key]));
        });
    }

    function calculate(form, module, tab) {
        if (!form || !module) {
            return Promise.resolve(null);
        }

        return fetch(applyUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(payloadFromForm(form, module, tab))
        })
            .then(function (res) { return res.json(); })
            .then(function (json) {
                if (!json.success || !json.data || !json.data.data) {
                    throw new Error((json && json.message) || 'Tax calculation failed.');
                }
                applyMappedFields(form, json.data.data);
                return json.data;
            });
    }

    function watchForm(form, module, tab, triggerNames) {
        if (!form || form.getAttribute('data-statutory-tax-bound') === '1') {
            return;
        }
        form.setAttribute('data-statutory-tax-bound', '1');

        var timer = null;
        function schedule() {
            if (timer) {
                clearTimeout(timer);
            }
            timer = setTimeout(function () {
                calculate(form, module, tab).catch(function () { /* silent live calc */ });
            }, 350);
        }

        triggerNames.forEach(function (name) {
            var el = form.querySelector('[name="' + name + '"]');
            if (el) {
                el.addEventListener('input', schedule);
                el.addEventListener('change', schedule);
            }
        });
    }

    function bindModule(root, module, tabResolver, triggers) {
        root = root || document;
        root.addEventListener('input', function (evt) {
            var form = evt.target.closest('form');
            if (!form || !root.contains(form)) {
                return;
            }
            var tab = typeof tabResolver === 'function' ? tabResolver() : tabResolver;
            watchForm(form, module, tab, triggers);
        }, true);
    }

    window.FinCoreStatutoryTax = {
        calculate: calculate,
        watchForm: watchForm,
        bindModule: bindModule
    };

    bindModule(document, 'accounts-payable', function () { return window.financeApTab || 'invoices'; }, [
        'subtotal_amount', 'quantity_total', 'unit_cost'
    ]);
    bindModule(document, 'accounts-receivable', function () { return window.financeArTab || 'invoices'; }, [
        'subtotal_amount', 'quantity_total', 'unit_cost'
    ]);
    bindModule(document, 'inventory', function () { return window.financeInvTab || 'valuation'; }, [
        'quantity', 'unit_cost', 'value_amount', 'stock_value', 'material_cost'
    ]);
    bindModule(document, 'payroll-finance', function () { return window.financePayTab || 'salary'; }, [
        'basic_salary', 'allowances', 'overtime_amount', 'bonus_amount'
    ]);
}(window, document));
