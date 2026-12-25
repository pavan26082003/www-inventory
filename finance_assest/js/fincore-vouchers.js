/* FinCore vouchers - external module (avoids shell innerHTML script breakage) */
(function () {
    'use strict';

    function startVouchersPage() {
        var root = document.querySelector('#financeMainContent [data-voucher-page]')
            || document.querySelector('[data-voucher-page]');
        if (!root) {
            return;
        }
        if (root.getAttribute('data-voucher-ready') === '1') {
            return;
        }
        root.setAttribute('data-voucher-ready', '1');

        var boot = window.__FINCORE_VOUCHERS_BOOT__ || {};
        var urls = boot.urls || {};
        var glPageUrl = boot.glPageUrl || root.getAttribute('data-gl-page-url') || '';
        var bootSubtitle = root.querySelector('[data-vc-active-subtitle]');
        if (bootSubtitle) {
            bootSubtitle.textContent = 'Connecting to finance database...';
        }

        function canPerm(moduleKey, actionKey) {
            if (window.FinCorePermissions && typeof window.FinCorePermissions.can === 'function') {
                return window.FinCorePermissions.can(moduleKey, actionKey);
            }
            return true;
        }

        function canPostVoucher() { return canPerm('vouchers', 'post'); }
        function canApproveVoucher() { return canPerm('vouchers', 'approve'); }
        function canEditVoucher() { return canPerm('vouchers', 'edit'); }
        function canCreateVoucher() { return canPerm('vouchers', 'create'); }
        function canDeleteVoucher() { return canPerm('vouchers', 'delete'); }

        function postingRequiresApproval() {
            var controls = lastSchema && lastSchema.posting_controls ? lastSchema.posting_controls : {};
            return Number(controls.requires_approval || 0) === 1;
        }

        function applyVoucherPermissionUi() {
            var postBtn = el('[data-vc-action="save-post"]');
            var approveBtn = el('[data-vc-action="approve"]');
            if (postBtn) {
                postBtn.hidden = !canPostVoucher();
            }
            if (approveBtn) {
                var showApprove = postingRequiresApproval() && canApproveVoucher();
                approveBtn.hidden = !showApprove;
                if (showApprove && canPostVoucher()) {
                    approveBtn.innerHTML = icon('check-circle-2') + ' Approve & Post';
                    approveBtn.title = 'Approve and post to General Ledger';
                } else if (showApprove) {
                    approveBtn.innerHTML = icon('check-circle-2') + ' Approve';
                    approveBtn.title = 'Approve voucher';
                }
            }
            var createBtn = el('[data-vc-action="create"]');
            if (createBtn) {
                createBtn.hidden = !canCreateVoucher();
            }
        }

        var meta = {
            all: { title:'All Vouchers', modal:'All Vouchers', icon:'files', subtitle:'Every draft and posted voucher created from requests, imports and manual entries.', debit:'Based on selected voucher type', credit:'Based on selected voucher type', mode:'Bank Transfer', flow:'Use this tab first after request approval. Open the specific voucher type tab only when needed.' },
            payment: { title:'Payment Vouchers', modal:'Payment Voucher', icon:'wallet-cards', subtitle:'Money paid to vendors, employees, expenses or other parties.', debit:'Paid To / Expense / Vendor Account', credit:'Cash / Bank Account', mode:'Bank Transfer', flow:'Debit expense/vendor and credit cash or bank.' },
            receipt: { title:'Receipt Vouchers', modal:'Receipt Voucher', icon:'receipt', subtitle:'Money received from customers, income, advances or other parties.', debit:'Cash / Bank Account', credit:'Received From / Customer / Income Account', mode:'UPI', flow:'Debit cash or bank and credit customer/income account.' },
            journal: { title:'Journal Vouchers', modal:'Journal Voucher', icon:'book-open-check', subtitle:'Manual debit and credit adjustments without direct cash movement.', debit:'Debit Account', credit:'Credit Account', mode:'Journal', flow:'Total debit must always equal total credit.' },
            contra: { title:'Contra Vouchers', modal:'Contra Voucher', icon:'repeat-2', subtitle:'Internal cash-to-bank, bank-to-cash or bank-to-bank transfers.', debit:'Transfer To Account', credit:'Transfer From Account', mode:'Internal Transfer', flow:'Debit receiving cash/bank account and credit sending cash/bank account.' },
            purchase: { title:'Purchase Vouchers', modal:'Purchase Voucher', icon:'shopping-cart', subtitle:'Vendor purchase entries that create AP payable records after posting.', debit:'Purchase / Inventory / Expense Account', credit:'Vendor Payables Account', mode:'Credit / Payable', flow:'Debit purchase/expense and credit vendor payable. AP register updates after posting.' },
            sales: { title:'Sales Vouchers', modal:'Sales Voucher', icon:'badge-indian-rupee', subtitle:'Customer sales entries that create AR receivable records after posting.', debit:'Customer Receivables Account', credit:'Sales Revenue Account', mode:'Credit / Receivable', flow:'Debit customer receivable and credit revenue. AR register updates after posting.' },
            debit_note: { title:'Debit Notes', modal:'Debit Note', icon:'file-minus-2', subtitle:'Vendor/customer debit adjustment entries linked to sub-ledgers.', debit:'Debit Adjustment Account', credit:'Linked Party / Control Account', mode:'Adjustment', flow:'Debit adjustment and credit the linked party/control account.' },
            credit_note: { title:'Credit Notes', modal:'Credit Note', icon:'file-plus-2', subtitle:'Vendor/customer credit adjustment entries linked to sub-ledgers.', debit:'Linked Party / Control Account', credit:'Credit Adjustment Account', mode:'Adjustment', flow:'Debit the linked party/control account and credit adjustment.' },
            opening: { title:'Opening Vouchers', modal:'Opening Voucher', icon:'book-marked', subtitle:'Opening balance entries for migration or first-year setup.', debit:'Opening Debit Account', credit:'Opening Credit Account', mode:'Opening Balance', flow:'Opening debit and credit totals must be equal.' },
            adjustment: { title:'Adjustment Vouchers', modal:'Adjustment Voucher', icon:'sliders-horizontal', subtitle:'Period-end and correcting entries with multiple debit/credit lines.', debit:'Adjustment Debit Account', credit:'Adjustment Credit Account', mode:'Journal', flow:'Total debit must always equal total credit.' }
        };

        var voucherTypes = ['all','payment','receipt','journal','contra','purchase','sales','debit_note','credit_note','opening','adjustment'];
        var state = { type:'all', rows:[], accounts:[], editRow:null, selectedRowId:0, counts:{ all:0, payment:0, receipt:0, journal:0, contra:0, purchase:0, sales:0, debit_note:0, credit_note:0, opening:0, adjustment:0 } };
        var multiLineTypes = { journal:1, opening:1, adjustment:1 };
        var schemaCache = {};
        var lastSchema = null;
        function usesMultiLine(type) {
            if (lastSchema && String(lastSchema.voucher_type || '').toLowerCase() === String(type || '').toLowerCase()) {
                return String(lastSchema.layout || '') === 'multi_line';
            }
            return !!multiLineTypes[String(type || '').toLowerCase()];
        }
        var form = root.querySelector('[data-vc-form]');
        var modal = root.querySelector('[data-vc-modal]');
        var importModal = root.querySelector('[data-vc-import-modal]');
        var importForm = root.querySelector('[data-vc-import-form]');
        var journalLines = root.querySelector('[data-vc-journal-lines]');
        var debounceTimer = null;

        function el(selector) { return root.querySelector(selector); }
        function els(selector) { return Array.prototype.slice.call(root.querySelectorAll(selector)); }
        function esc(value) { return String(value === null || value === undefined ? '' : value).replace(/[&<>'"]/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[c]; }); }
        function icon(name) {
            var paths = {
                'check-circle-2': '<path d="M12 22c5.523 0 10-4.477 10-10S17.523 2 12 2 2 6.477 2 12s4.477 10 10 10z"/><path d="m9 12 2 2 4-4"/>',
                'send': '<path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/>',
                'undo-2': '<path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 5.5 5.5v0a5.5 5.5 0 0 1-5.5 5.5H11"/>',
                'pencil': '<path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/>',
                'trash-2': '<path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/>',
                'eye': '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
                'save': '<path d="M15.2 3a2 2 0 0 1 1.4.6l3.8 3.8a2 2 0 0 1 .6 1.4V19a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"/><path d="M17 21v-7a1 1 0 0 0-1-1H8a1 1 0 0 0-1 1v7"/><path d="M7 3v4a1 1 0 0 0 1 1h7"/>',
                'x': '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
                'plus': '<path d="M5 12h14"/><path d="M12 5v14"/>',
                'download': '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/>',
                'upload': '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/>',
                'upload-cloud': '<path d="M4 14.899A7 7 0 1 1 15.71 8h1.79a4.5 4.5 0 0 1 2.5 8.242"/><path d="M12 12v9"/><path d="m16 16-4-4-4 4"/>',
                'loader-circle': '<path d="M21 12a9 9 0 1 1-6.219-8.56"/>',
                'triangle-alert': '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
                'database': '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5V19A9 3 0 0 0 21 19V5"/><path d="M3 12A9 3 0 0 0 21 12"/>',
                'filter-x': '<path d="M13.013 3H2l8 9.06V21l4-2v-8.94z"/><path d="m22 3-5 5"/><path d="m17 3 5 5"/>',
                'book-open-check': '<path d="M12 21V7"/><path d="m16 12 2 2 4-4"/><path d="M22 6V4a1 1 0 0 0-1-1h-5a4 4 0 0 0-4 4 4 4 0 0 0-4-4H4a1 1 0 0 0-1 1v13a1 1 0 0 0 1 1h6a3 3 0 0 1 3 3 3 3 0 0 1 3-3h6a1 1 0 0 0 1-1v-1.3"/>',
                'files': '<path d="M20 7h-3a2 2 0 0 1-2-2V2"/><path d="M9 18a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h7l4 4v10a2 2 0 0 1-2 2Z"/><path d="M3 7.6v12.8A2 2 0 0 0 5 22h11"/>',
                'wallet-cards': '<rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2"/><path d="M3 11h3c.8 0 1.6.3 2.1.9l1.1.9c1.6 1.6 4.1 1.6 5.7 0l1.1-.9c.5-.5 1.3-.9 2.1-.9H21"/>',
                'receipt': '<path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"/><path d="M12 17.5v-11"/>',
                'repeat-2': '<path d="m2 9 3-3 3 3"/><path d="M13 18H7a2 2 0 0 1-2-2V6"/><path d="m22 15-3 3-3-3"/><path d="M11 6h6a2 2 0 0 1 2 2v10"/>',
                'shopping-cart': '<circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>',
                'badge-indian-rupee': '<path d="M3.85 8.62a4 4 0 0 1 4.78-4.77 4 4 0 0 1 6.74 0 4 4 0 0 1 4.78 4.78 4 4 0 0 1 0 6.74 4 4 0 0 1-4.77 4.78 4 4 0 0 1-6.75 0 4 4 0 0 1-4.78-4.77 4 4 0 0 1 0-6.76Z"/><path d="M8 8h8"/><path d="M8 12h8"/><path d="m13 7-5 10"/>',
                'file-minus-2': '<path d="M4 22h14a2 2 0 0 0 2-2V7l-5-5H6a2 2 0 0 0-2 2v4"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M3 15h6"/>',
                'file-plus-2': '<path d="M4 22h14a2 2 0 0 0 2-2V7l-5-5H6a2 2 0 0 0-2 2v4"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M3 15h6"/><path d="M6 12v6"/>',
                'book-marked': '<path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H19a1 1 0 0 1 1 1v18a1 1 0 0 1-1 1H6.5a1 1 0 0 1 0-5H20"/><polyline points="10 2 10 10 13 7 16 10 16 2"/>',
                'sliders-horizontal': '<line x1="21" x2="14" y1="4" y2="4"/><line x1="10" x2="3" y1="4" y2="4"/><line x1="21" x2="12" y1="12" y2="12"/><line x1="8" x2="3" y1="12" y2="12"/><line x1="21" x2="16" y1="20" y2="20"/><line x1="12" x2="3" y1="20" y2="20"/><line x1="14" x2="14" y1="2" y2="6"/><line x1="8" x2="8" y1="10" y2="14"/><line x1="16" x2="16" y1="18" y2="22"/>',
                'check-circle-2': '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
                'clock-3': '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16.5 12"/>',
                'ban': '<circle cx="12" cy="12" r="10"/><path d="m4.9 4.9 14.2 14.2"/>',
                'external-link': '<path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
                'unlink': '<path d="m18.84 12.25 1.72-1.71h-.02a5.004 5.004 0 0 0-.12-7.07 5.006 5.006 0 0 0-6.95 0l-1.72 1.71"/><path d="m5.17 11.75-1.71 1.71a5.004 5.004 0 0 0 .12 7.07 5.006 5.006 0 0 0 6.95 0l1.71-1.71"/><line x1="8" x2="8" y1="2" y2="5"/><line x1="2" x2="5" y1="8" y2="8"/><line x1="16" x2="16" y1="19" y2="22"/><line x1="19" x2="22" y1="16" y2="16"/>'
            };
            var body = paths[name] || '<circle cx="12" cy="12" r="9"/><path d="M12 8v4"/><path d="M12 16h.01"/>';
            return '<svg class="vc-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + body + '</svg>';
        }
        function refreshIcons() {
            /* Prefer inline SVG so action buttons never render as empty boxes when Lucide is late/missing. */
            els('i[data-lucide]').forEach(function (mark) {
                var name = mark.getAttribute('data-lucide') || '';
                if (!name) return;
                var wrap = document.createElement('span');
                wrap.innerHTML = icon(name);
                var svg = wrap.firstChild;
                if (svg) {
                    mark.parentNode.replaceChild(svg, mark);
                }
            });
            if (window.lucide && typeof window.lucide.createIcons === 'function') {
                try { window.lucide.createIcons({ root: root }); } catch (e) {
                    try { window.lucide.createIcons(); } catch (e2) {}
                }
            }
        }
        function today() { var d = new Date(); return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); }
        function money(value) {
            if (window.FinERP && typeof FinERP.formatMoney === 'function') {
                return FinERP.formatMoney(value, { minimumFractionDigits: 0, maximumFractionDigits: 2 });
            }
            var num = Number(value || 0);
            return '₹' + num.toLocaleString('en-IN', { maximumFractionDigits: 2, minimumFractionDigits: 0 });
        }
        function toast(message) { var box = el('[data-vc-toast]'); if (!box) return; box.textContent = message; box.classList.add('is-visible'); window.setTimeout(function(){ box.classList.remove('is-visible'); }, 2600); }
        function activeEntryType() { return state.type === 'all' ? 'payment' : state.type; }
        function voucherTypeLabel(type) {
            type = String(type || '').toLowerCase();
            return meta[type] ? meta[type].modal : String(type || 'Voucher').replace(/_/g, ' ').replace(/\b\w/g, function (m) { return m.toUpperCase(); });
        }

        function apiUrl(base, params) {
            var url = new URL(base, window.location.origin);
            var auth = root.getAttribute('data-finance-auth-query') || '';
            if (auth) {
                var authParams = new URLSearchParams(auth.charAt(0) === '?' ? auth.slice(1) : auth);
                authParams.forEach(function (value, key) { url.searchParams.set(key, value); });
            }
            Object.keys(params || {}).forEach(function (key) {
                if (params[key] !== null && params[key] !== undefined && params[key] !== '') {
                    url.searchParams.set(key, params[key]);
                }
            });
            return url.toString();
        }

        function canonicalFiscalYearParam(raw) {
            raw = String(raw || '').trim();
            if (!raw) return '';
            var cleaned = raw.replace(/[–—]/g, '-').replace(/^FY\s+/i, '').replace(/\s+/g, '');
            var shortMatch = cleaned.match(/^(\d{4})-(\d{2})$/);
            if (shortMatch) {
                var startYear = parseInt(shortMatch[1], 10);
                return startYear + '-' + (startYear + 1);
            }
            var fullMatch = cleaned.match(/^(\d{4})-(\d{4})$/);
            if (fullMatch) {
                return fullMatch[1] + '-' + fullMatch[2];
            }
            return cleaned.indexOf(' ') === -1 ? cleaned : '';
        }

        function buildModulePageUrl(base, params) {
            var url = new URL(base, window.location.origin);
            var auth = root.getAttribute('data-finance-auth-query') || '';
            if (auth) {
                var authParams = new URLSearchParams(auth.charAt(0) === '?' ? auth.slice(1) : auth);
                authParams.forEach(function (value, key) { url.searchParams.set(key, value); });
            }
            ['company_id', 'branch_id', 'fiscal_year'].forEach(function (key) {
                var value = new URLSearchParams(window.location.search).get(key);
                if (key === 'fiscal_year') {
                    value = canonicalFiscalYearParam(value);
                }
                if (value) { url.searchParams.set(key, value); }
            });
            Object.keys(params || {}).forEach(function (key) {
                if (params[key] !== null && params[key] !== undefined && params[key] !== '') {
                    url.searchParams.set(key, params[key]);
                }
            });
            return url.toString();
        }

        function readVoucherDeepLink() {
            var stored = null;
            try {
                stored = JSON.parse(window.sessionStorage.getItem('financeOpenVoucher') || 'null');
                if (stored && stored.voucherId) {
                    window.sessionStorage.removeItem('financeOpenVoucher');
                    return {
                        voucherId: Number(stored.voucherId || 0),
                        voucherType: String(stored.voucherType || '').toLowerCase()
                    };
                }
            } catch (e) {}

            var params = new URLSearchParams(window.location.search);
            return {
                voucherId: Number(params.get('voucher_id') || 0),
                voucherType: String(params.get('voucher_type') || '').toLowerCase()
            };
        }

        function applyVoucherDeepLink() {
            var link = readVoucherDeepLink();
            if (!link.voucherId) { return Promise.resolve(); }

            function openLinkedVoucher() {
                renderTabs();
                return loadRows().then(function () {
                    loadVoucherDetail(link.voucherId);
                });
            }

            if (voucherTypes.indexOf(link.voucherType) >= 0) {
                state.type = link.voucherType;
                return openLinkedVoucher();
            }

            return fetchJson(urls.show + '/' + encodeURIComponent(link.voucherId)).then(function (json) {
                var row = json.data || {};
                if (row.voucher_type) { state.type = row.voucher_type; }
                return openLinkedVoucher();
            }).catch(function () {
                return openLinkedVoucher();
            });
        }

        function fetchJson(url, options, queryParams) {
            options = options || {};
            options.headers = options.headers || {};
            options.headers['X-Requested-With'] = 'XMLHttpRequest';
            options.headers['Accept'] = 'application/json';
            options.credentials = options.credentials || 'same-origin';
            options.cache = options.cache || 'no-store';

            return fetch(apiUrl(url, queryParams || {}), options).then(function (response) {
                return response.text().then(function (text) {
                    var raw = String(text || '').trim();
                    var json = null;
                    if (!raw) {
                        throw new Error(response.ok
                            ? 'Server returned an empty response.'
                            : ('Request failed (' + response.status + ').'));
                    }
                    try { json = JSON.parse(raw); } catch (error) { throw new Error('Server returned invalid JSON. Check controller route or PHP error.'); }
                    var ok = json && (json.success === true || json.status === true);
                    if (!response.ok || !ok) throw new Error(json.message || ('Request failed (' + response.status + ').'));
                    return json;
                });
            });
        }

        function selected(name) { var node = el('[data-vc-filter="' + name + '"]'); return node ? node.value : ''; }
        function searchText() { var node = el('[data-vc-search]'); return node ? node.value.toLowerCase().trim() : ''; }

        function renderTabs() {
            var html = voucherTypes.map(function (type) {
                var m = meta[type];
                return '<button class="vc-tab ' + (state.type === type ? 'is-active' : '') + '" type="button" data-vc-tab="' + type + '">' + icon(m.icon) + '<span>' + esc(m.modal) + '</span><small>' + Number(state.counts[type] || 0) + '</small></button>';
            }).join('');
            el('[data-vc-tabs]').innerHTML = html;
            refreshIcons();
        }

        function renderDetail() {
            var m = meta[state.type];
            el('[data-vc-detail]').innerHTML = '' +
                '<div class="vc-detail-title"><strong>' + esc(m.modal) + '</strong><span>' + esc(m.subtitle) + '</span></div>' +
                '<div class="vc-flow-chip"><span>Debit Side</span><strong>' + esc(m.debit) + '</strong></div>' +
                '<div class="vc-flow-chip"><span>Credit Side</span><strong>' + esc(m.credit) + '</strong></div>' +
                '<div class="vc-flow-chip"><span>Accounting Flow</span><strong>' + esc(m.flow) + '</strong></div>';
        }

        function rowsWithoutStatusFilter() {
            var rows = state.rows.slice();
            var q = searchText();
            var period = selected('period');
            var mode = selected('mode');
            var sort = selected('sort');
            var now = new Date();

            rows = rows.filter(function (row) {
                var hay = [row.voucher_no, row.voucher_date, row.party_name, row.reference_no, row.payment_mode, row.amount, row.status, row.narration].join(' ').toLowerCase();
                if (q && hay.indexOf(q) === -1) return false;
                if (mode !== 'all' && row.payment_mode !== mode) return false;
                if (period !== 'all') {
                    var d = row.voucher_date ? new Date(row.voucher_date + 'T00:00:00') : null;
                    if (!d || isNaN(d.getTime())) return false;
                    if (period === 'today' && d.toDateString() !== now.toDateString()) return false;
                    if (period === 'week') {
                        var weekAgo = new Date(now.getFullYear(), now.getMonth(), now.getDate() - 7);
                        if (d < weekAgo || d > now) return false;
                    }
                    if (period === 'month' && (d.getMonth() !== now.getMonth() || d.getFullYear() !== now.getFullYear())) return false;
                    if (period === 'year' && d.getFullYear() !== now.getFullYear()) return false;
                }
                return true;
            });

            rows.sort(function (a, b) {
                if (sort === 'oldest') return String(a.voucher_date || '').localeCompare(String(b.voucher_date || ''));
                if (sort === 'amount_high') return Number(b.amount || 0) - Number(a.amount || 0);
                if (sort === 'amount_low') return Number(a.amount || 0) - Number(b.amount || 0);
                return String(b.voucher_date || '').localeCompare(String(a.voucher_date || '')) || Number(b.id || 0) - Number(a.id || 0);
            });

            return rows;
        }

        function filteredRows() {
            var rows = state.rows.slice();
            var q = searchText();
            var status = selected('status');
            var period = selected('period');
            var mode = selected('mode');
            var sort = selected('sort');
            var now = new Date();

            rows = rows.filter(function (row) {
                var hay = [row.voucher_no, row.voucher_date, row.party_name, row.reference_no, row.payment_mode, row.amount, row.status, row.narration].join(' ').toLowerCase();
                if (q && hay.indexOf(q) === -1) return false;
                if (status !== 'all' && row.status !== status) return false;
                if (mode !== 'all' && row.payment_mode !== mode) return false;
                if (period !== 'all') {
                    var d = row.voucher_date ? new Date(row.voucher_date + 'T00:00:00') : null;
                    if (!d || isNaN(d.getTime())) return false;
                    if (period === 'today' && d.toDateString() !== now.toDateString()) return false;
                    if (period === 'week') {
                        var weekAgo = new Date(now.getFullYear(), now.getMonth(), now.getDate() - 7);
                        if (d < weekAgo || d > now) return false;
                    }
                    if (period === 'month' && (d.getMonth() !== now.getMonth() || d.getFullYear() !== now.getFullYear())) return false;
                    if (period === 'year' && d.getFullYear() !== now.getFullYear()) return false;
                }
                return true;
            });

            rows.sort(function (a, b) {
                if (sort === 'oldest') return String(a.voucher_date || '').localeCompare(String(b.voucher_date || ''));
                if (sort === 'amount_high') return Number(b.amount || 0) - Number(a.amount || 0);
                if (sort === 'amount_low') return Number(a.amount || 0) - Number(b.amount || 0);
                return String(b.voucher_date || '').localeCompare(String(a.voucher_date || '')) || Number(b.id || 0) - Number(a.id || 0);
            });

            return rows;
        }

        function renderKpis() {
            var statusFilter = selected('status') || 'all';
            var baseRows = rowsWithoutStatusFilter();
            var posted = 0, draft = 0, cancelled = 0, amount = 0;
            baseRows.forEach(function (row) {
                if (row.status === 'posted') posted += 1;
                if (row.status === 'draft') draft += 1;
                if (row.status === 'cancelled') cancelled += 1;
                amount += Number(row.amount || 0);
            });
            var kpis = [
                { key: 'all', label: 'Total Vouchers', value: baseRows.length, note: meta[state.type].modal + ' records', icon: 'files', color: 'purple' },
                { key: 'posted', label: 'Posted', value: posted, note: 'Synced to GL', icon: 'check-circle-2', color: 'green' },
                { key: 'draft', label: 'Draft', value: draft, note: 'Pending posting', icon: 'clock-3', color: 'orange' },
                { key: 'cancelled', label: 'Cancelled', value: cancelled, note: money(amount) + ' total', icon: 'ban', color: 'red' }
            ];
            var host = el('[data-vc-kpis]');
            if (window.FinCoreKpi && host) {
                FinCoreKpi.renderRow(host, kpis, {
                    cardClass: 'vc-kpi fc-kpi-card',
                    isActive: function (k) { return statusFilter === k.key; },
                    attrs: function (k) { return 'data-vc-action="kpi-filter" data-vc-status="' + esc(k.key) + '"'; },
                    emptyHtml: '<div class="fc-kpi-empty">No KPI data found.</div>',
                    afterRender: refreshIcons
                });
                return;
            }
            host.innerHTML = kpis.map(function (k) {
                return '<button type="button" class="vc-kpi fc-kpi-card' + (statusFilter === k.key ? ' is-active' : '') + '" data-vc-action="kpi-filter" data-vc-status="' + esc(k.key) + '">' +
                    '<span class="vc-kpi-icon fc-kpi-icon ' + esc(k.color) + '">' + icon(k.icon) + '</span>' +
                    '<span class="fc-kpi-copy"><small>' + esc(k.label) + '</small><strong>' + esc(k.value) + '</strong><em>' + esc(k.note) + '</em></span></button>';
            }).join('');
            refreshIcons();
        }

        function glStatusLabel(row) {
            if (row.status === 'posted') return 'In General Ledger';
            if (row.status === 'draft') return 'Not posted';
            if (row.status === 'cancelled') return 'Cancelled';
            return row.status || 'Unknown';
        }

        function vcTableHtml(columns, tableRows) {
            if (!tableRows || !tableRows.length) {
                return '<div class="vc-empty">No records found.</div>';
            }
            var html = '<table class="vc-table"><thead><tr>';
            columns.forEach(function (col) { html += '<th>' + esc(col) + '</th>'; });
            html += '</tr></thead><tbody>';
            tableRows.forEach(function (row) {
                html += '<tr>';
                columns.forEach(function (col) {
                    var val = row[col];
                    if (/debit|credit|amount/i.test(col) && val !== '' && val !== null && val !== undefined) {
                        html += '<td><span class="vc-amount">' + money(val) + '</span></td>';
                    } else if (/status|match/i.test(col)) {
                        html += '<td><span class="vc-badge ' + esc(String(val || '').toLowerCase()) + '">' + esc(val) + '</span></td>';
                    } else {
                        html += '<td>' + esc(val) + '</td>';
                    }
                });
                html += '</tr>';
            });
            html += '</tbody></table>';
            return html;
        }

        function clearVoucherDetail() {
            state.selectedRowId = 0;
            var panel = el('[data-vc-record-detail]');
            if (panel) panel.classList.remove('is-visible');
            var body = el('[data-vc-record-body]');
            if (body) body.innerHTML = '';
            els('.vc-row-selectable.is-selected').forEach(function (row) { row.classList.remove('is-selected'); });
        }

        function loadVoucherDetail(id) {
            id = Number(id || 0);
            if (!id) { clearVoucherDetail(); return; }
            state.selectedRowId = id;
            renderTable();
            var panel = el('[data-vc-record-detail]');
            var body = el('[data-vc-record-body]');
            if (panel) panel.classList.add('is-visible');
            if (body) body.innerHTML = '<div class="vc-empty">' + icon('loader-circle') + 'Loading voucher detail...</div>';
            refreshIcons();
            fetchJson(urls.detail + '/' + encodeURIComponent(id)).then(function (json) {
                renderVoucherDetail(json.data || {});
                window.setTimeout(function () {
                    var row = root.querySelector('[data-vc-row-id="' + state.selectedRowId + '"]');
                    if (row) { row.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }
                }, 120);
            }).catch(function (error) {
                if (body) body.innerHTML = '<div class="vc-empty">' + icon('triangle-alert') + esc(error.message) + '</div>';
                refreshIcons();
            });
        }

        function renderVoucherDetail(detail) {
            var panel = el('[data-vc-record-detail]');
            var body = el('[data-vc-record-body]');
            if (!panel || !body || !detail || !detail.title) {
                clearVoucherDetail();
                return;
            }
            el('[data-vc-record-title]').textContent = detail.title || 'Voucher Detail';
            el('[data-vc-record-subtitle]').textContent = detail.subtitle || '';

            var html = '';
            if (detail.counts && detail.counts.length) {
                html += '<div class="vc-record-counts">' + detail.counts.map(function (item) {
                    return '<div class="vc-record-count"><small>' + esc(item.label) + '</small><strong>' + esc(item.value) + '</strong></div>';
                }).join('') + '</div>';
            }
            if (detail.creation_flow && detail.creation_flow.length) {
                html += '<div class="vc-record-section-title">Voucher to General Ledger flow</div><div class="vc-record-flow">' + detail.creation_flow.map(function (step) {
                    var statusClass = 'is-' + (step.status || 'pending');
                    return '<div class="vc-flow-step ' + statusClass + '"><span class="vc-flow-step-num">' + esc(step.step) + '</span><div><strong>' + esc(step.label) + '</strong><p>' + esc(step.detail) + '</p></div><time>' + esc(step.at || '') + '</time></div>';
                }).join('') + '</div>';
            }
            if (detail.meta && detail.meta.length) {
                html += '<div class="vc-record-section-title">Voucher summary</div><div class="vc-record-meta">' + detail.meta.map(function (item) {
                    return '<div class="vc-record-meta-item"><small>' + esc(item.label) + '</small><span>' + esc(item.value) + '</span></div>';
                }).join('') + '</div>';
            }
            if (detail.voucher_lines && detail.voucher_lines.length) {
                html += '<div class="vc-record-section-title">Voucher lines (' + detail.voucher_lines.length + ')</div>';
                html += vcTableHtml(detail.voucher_line_columns || Object.keys(detail.voucher_lines[0] || {}), detail.voucher_lines);
            }
            if (detail.ledger_entries && detail.ledger_entries.length) {
                html += '<div class="vc-record-section-title">General Ledger rows (' + detail.ledger_entries.length + ')</div>';
                html += vcTableHtml(detail.ledger_columns || Object.keys(detail.ledger_entries[0] || {}), detail.ledger_entries);
            }
            if (detail.item_lines && detail.item_lines.length) {
                html += '<div class="vc-record-section-title">Item snapshots (' + detail.item_lines.length + ')</div>';
                html += vcTableHtml(detail.item_line_columns || Object.keys(detail.item_lines[0] || {}), detail.item_lines);
            }
            if (detail.match_rows && detail.match_rows.length) {
                html += '<div class="vc-record-section-title">PO / GRN / Invoice match</div>';
                html += vcTableHtml(detail.match_columns || Object.keys(detail.match_rows[0] || {}), detail.match_rows);
            }
            if (glPageUrl && detail.voucher_id) {
                var glParams = { tab: 'ledger', voucher_id: detail.voucher_id };
                if (detail.ledger_entry_id) { glParams.record_id = detail.ledger_entry_id; }
                html += '<a class="vc-gl-link" href="' + esc(buildModulePageUrl(glPageUrl, glParams)) + '">' + icon('book-open-check') + ' View in General Ledger</a>';
            }
            body.innerHTML = html;
            panel.classList.add('is-visible');
            refreshIcons();
        }

        function renderTable() {
            var rows = filteredRows();
            el('[data-vc-active-title]').textContent = meta[state.type].title;
            el('[data-vc-active-subtitle]').textContent = rows.length + ' records shown from finance database.';

            if (!rows.length) {
                el('[data-vc-table]').innerHTML = '<div class="vc-empty">' + icon('database') + 'No vouchers found for the selected filters.</div>';
                refreshIcons();
                return;
            }

            el('[data-vc-table]').innerHTML = '' +
                '<table class="vc-table"><thead><tr>' +
                '<th>Voucher</th><th>Date</th><th>Party / Particulars</th><th>Reference</th><th>Mode</th><th>Amount</th><th>Status</th><th>GL</th><th style="text-align:right;">Actions</th>' +
                '</tr></thead><tbody>' + rows.map(function (row) {
                    var rowId = Number(row.id || 0);
                    var glLabel = glStatusLabel(row);
                    var glClass = row.status === 'posted' ? 'posted' : (row.status === 'draft' ? 'draft' : String(row.status || 'draft'));
                    return '<tr class="vc-row-selectable' + (state.selectedRowId === rowId ? ' is-selected' : '') + '" data-vc-row-id="' + rowId + '" tabindex="0" role="button">' +
                        '<td><div class="vc-voucher-no"><strong>' + esc(row.voucher_no || '-') + '</strong><span>' + esc(voucherTypeLabel(row.voucher_type || state.type)) + '</span></div></td>' +
                        '<td>' + esc(row.voucher_date || '-') + '</td>' +
                        '<td>' + esc(row.party_name || '-') + '</td>' +
                        '<td>' + esc(row.reference_no || '-') + '</td>' +
                        '<td>' + esc(row.payment_mode || '-') + '</td>' +
                        '<td><span class="vc-amount">' + money(row.amount) + '</span></td>' +
                        '<td><span class="vc-badge ' + esc(row.status || 'draft') + '">' + esc(row.status || 'draft') + '</span></td>' +
                        '<td><span class="vc-badge ' + esc(glClass) + '">' + esc(glLabel) + '</span></td>' +
                        '<td><div class="vc-row-actions">' +
                            (row.status === 'draft' && postingRequiresApproval() && canApproveVoucher() ? '<button class="vc-icon-btn" type="button" title="' + (canPostVoucher() ? 'Approve & Post to General Ledger' : 'Approve voucher') + '" aria-label="' + (canPostVoucher() ? 'Approve and post voucher' : 'Approve voucher') + '" data-vc-approve="' + rowId + '">' + icon('check-circle-2') + '</button>' : '') +
                            (row.status === 'approved' && canPostVoucher() ? '<button class="vc-icon-btn" type="button" title="Post to General Ledger" aria-label="Post to General Ledger" data-vc-post="' + rowId + '">' + icon('send') + '</button>' : '') +
                            (row.status === 'draft' && !postingRequiresApproval() && canPostVoucher() ? '<button class="vc-icon-btn" type="button" title="Post to General Ledger" aria-label="Post to General Ledger" data-vc-post="' + rowId + '">' + icon('send') + '</button>' : '') +
                            (row.status === 'posted' && canEditVoucher() ? '<button class="vc-icon-btn" type="button" title="Reverse voucher" aria-label="Reverse voucher" data-vc-reverse="' + rowId + '">' + icon('undo-2') + '</button>' : '') +
                            (row.status !== 'posted' && canEditVoucher() ? '<button class="vc-icon-btn" type="button" title="Edit" aria-label="Edit voucher" data-vc-edit="' + rowId + '">' + icon('pencil') + '</button>' : '') +
                            (row.status !== 'posted' && canDeleteVoucher() ? '<button class="vc-icon-btn vc-danger-btn" type="button" title="Delete" aria-label="Delete voucher" data-vc-delete="' + rowId + '">' + icon('trash-2') + '</button>' : '') +
                        '</div></td>' +
                    '</tr>';
                }).join('') + '</tbody></table>';
            refreshIcons();
        }

        function renderAll() { renderTabs(); renderDetail(); renderKpis(); renderTable(); }

        function clearImportContext() {
            var box = el('[data-vc-import-context]');
            if (!box) return;
            box.classList.add('vc-hidden');
            var name = root.querySelector('[data-vc-import-name]');
            var warning = root.querySelector('[data-vc-import-warning]');
            var open = root.querySelector('[data-vc-import-open]');
            if (name) name.textContent = '-';
            if (warning) warning.textContent = '';
            if (open) open.setAttribute('href', '#');
            form.elements.import_id.value = '';
        }

        function setImportContext(importRow, fileUrl, warningText) {
            var box = el('[data-vc-import-context]');
            if (!box || !importRow) return;
            var name = root.querySelector('[data-vc-import-name]');
            var warning = root.querySelector('[data-vc-import-warning]');
            var open = root.querySelector('[data-vc-import-open]');
            var label = (importRow.import_code || 'Import') + ' • ' + (importRow.original_filename || importRow.stored_filename || 'Uploaded file');
            if (name) name.textContent = label;
            if (warning) warning.textContent = warningText || '';
            if (open) open.setAttribute('href', fileUrl || (urls.importFile + '/' + encodeURIComponent(importRow.id || '')));
            box.classList.remove('vc-hidden');
            refreshIcons();
        }

        function applyImportPrefill(prefill) {
            prefill = prefill || {};
            var entryType = form.elements.voucher_type.value || activeEntryType();
            if (prefill.voucher_date) form.elements.voucher_date.value = prefill.voucher_date;
            if (prefill.party_name) form.elements.party_name.value = prefill.party_name;
            if (prefill.reference_no) form.elements.reference_no.value = prefill.reference_no;
            if (prefill.payment_mode) form.elements.payment_mode.value = prefill.payment_mode;
            if (prefill.narration) form.elements.narration.value = prefill.narration;

            if (usesMultiLine(entryType)) {
                journalLines.innerHTML = '';
                if (prefill.lines && prefill.lines.length) {
                    prefill.lines.forEach(function (line) { addJournalLine(line); });
                }
                if (!prefill.lines || prefill.lines.length < 2) resetJournalLines();
            } else {
                if (prefill.debit_account_name) form.elements.debit_account_name.value = prefill.debit_account_name;
                if (prefill.credit_account_name) form.elements.credit_account_name.value = prefill.credit_account_name;
                if (prefill.amount) form.elements.amount.value = prefill.amount;
            }
        }

        function openVoucherFormFromImport(result) {
            result = result || {};
            var importRow = result.import || {};
            var prefill = result.prefill || {};
            var suggestedType = prefill.voucher_type && meta[prefill.voucher_type] ? prefill.voucher_type : state.type;

            if (suggestedType !== state.type) {
                state.type = suggestedType;
                resetFilters(false);
                renderTabs();
                renderDetail();
                loadRows();
            }

            state.editRow = null;
            loadSchema(suggestedType).then(function () {
                resetForm();
                form.elements.import_id.value = importRow.id || '';
                form.elements.status.value = 'draft';
                el('[data-vc-modal-title]').textContent = 'Review Imported ' + meta[state.type].modal;
                el('[data-vc-modal-subtitle]').textContent = 'Check the attached file, correct the fields, then save draft or post voucher.';
                applyImportPrefill(prefill);
                if (!form.elements.reference_no.value && importRow.import_code) form.elements.reference_no.value = importRow.import_code;
                if (!form.elements.narration.value) form.elements.narration.value = 'Imported voucher file: ' + (importRow.original_filename || importRow.import_code || 'Uploaded file');
                setImportContext(importRow, result.file_url || '', prefill.warning || '');
                modal.hidden = false;
                modal.style.display = 'grid';
                refreshIcons();
                toast(prefill.warning || 'Imported file is attached. Review the form before saving or posting.');
            }).catch(function () {
                resetForm();
                applyImportPrefill(prefill);
                setImportContext(importRow, result.file_url || '', prefill.warning || '');
                modal.hidden = false;
                modal.style.display = 'grid';
                refreshIcons();
                toast(prefill.warning || 'Imported file is attached. Review the form before saving or posting.');
            });
        }

        function loadCounts() {
            // Sequential, skip active type (already counted by loadRows). Avoids AMPPS request stampede.
            var queue = voucherTypes.filter(function (type) { return type !== state.type; });
            var idx = 0;
            function next() {
                if (idx >= queue.length) return;
                var type = queue[idx++];
                fetchJson(urls.rows + '/' + encodeURIComponent(type)).then(function (json) {
                    state.counts[type] = (json.data || []).length;
                    renderTabs();
                }).catch(function () {}).then(function () {
                    window.setTimeout(next, 120);
                });
            }
            window.setTimeout(next, 300);
        }

        function loadRows() {
            var table = el('[data-vc-table]');
            if (table) {
                table.innerHTML = '<div class="vc-empty">' + icon('loader-circle') + 'Loading vouchers...</div>';
            }
            refreshIcons();
            return fetchJson(urls.rows + '/' + encodeURIComponent(state.type)).then(function (json) {
                state.rows = json.data || [];
                state.counts[state.type] = state.rows.length;
                renderAll();
            }).catch(function (error) {
                if (table) {
                    table.innerHTML = '<div class="vc-empty">' + icon('triangle-alert') + esc(error.message) + '</div>';
                }
                var subtitle = el('[data-vc-active-subtitle]');
                if (subtitle) {
                    subtitle.textContent = error.message || 'Could not load vouchers.';
                }
                refreshIcons();
            });
        }

        function loadAccounts() {
            return fetchJson(urls.accounts).then(function (json) {
                state.accounts = json.data || [];
                var list = el('[data-vc-account-list]');
                list.innerHTML = state.accounts.map(function (account) {
                    var details = [];
                    if (account.account_code) details.push(account.account_code);
                    if (account.account_type) details.push(account.account_type);
                    if (account.parent_account) details.push(account.parent_account);
                    var label = details.join(' • ');
                    return '<option value="' + esc(account.account_name) + '" data-account-id="' + esc(account.id || '') + '" data-account-source="' + esc(account.source || '') + '">' + esc(label) + '</option>';
                }).join('');
            }).catch(function (error) { toast(error.message); });
        }

        function findAccountByName(name) {
            name = String(name || '').trim().toLowerCase();
            if (!name) return null;
            for (var i = 0; i < state.accounts.length; i++) {
                var accountName = String(state.accounts[i].account_name || '').trim().toLowerCase();
                var accountCode = String(state.accounts[i].account_code || '').trim().toLowerCase();
                if (accountName === name || accountCode === name) {
                    return state.accounts[i];
                }
            }
            return null;
        }

        function setType(type) {
            if (!meta[type]) type = 'payment';
            state.type = type;
            clearVoucherDetail();
            resetFilters(false);
            renderTabs();
            renderDetail();
            loadRows();
        }

        function openModal(row) {
            state.editRow = row || null;
            var type = (row && row.voucher_type) ? row.voucher_type : activeEntryType();
            loadSchema(type).then(function () {
                resetForm();
                if (row) fillForm(row);
                modal.hidden = false;
                modal.style.display = 'grid';
                refreshIcons();
            }).catch(function () {
                resetForm();
                if (row) fillForm(row);
                modal.hidden = false;
                modal.style.display = 'grid';
                refreshIcons();
            });
        }

        function closeModal() {
            modal.hidden = true;
            modal.style.display = 'none';
            state.editRow = null;
        }

        function openImportModal() {
            if (!importModal || !importForm) return;
            importForm.reset();
            importModal.hidden = false;
            importModal.style.display = 'grid';
            refreshIcons();
        }

        function closeImportModal() {
            if (!importModal) return;
            importModal.hidden = true;
            importModal.style.display = 'none';
        }

        function uploadImport() {
            if (!importForm) return;
            var formData = new FormData(importForm);
            fetchJson(urls.importUpload, {
                method:'POST',
                body:formData
            }).then(function (json) {
                closeImportModal();
                openVoucherFormFromImport(json.data || {});
            }).catch(function (error) { toast(error.message); });
        }

        function resetForm() {
            form.reset();
            var entryType = activeEntryType();
            form.elements.id.value = '';
            form.elements.voucher_type.value = entryType;
            form.elements.import_id.value = '';
            form.elements.source_module.value = '';
            form.elements.source_type.value = '';
            form.elements.source_id.value = '';
            clearImportContext();
            form.elements.voucher_date.value = today();
            form.elements.status.value = 'draft';
            form.elements.payment_mode.value = meta[entryType].mode;
            el('[data-vc-modal-title]').textContent = 'Add ' + meta[entryType].modal;
            el('[data-vc-modal-subtitle]').textContent = meta[entryType].subtitle;
            el('[data-vc-debit-label]').textContent = meta[entryType].debit;
            el('[data-vc-credit-label]').textContent = meta[entryType].credit;
            applySchemaToForm(lastSchema);
            if (usesMultiLine(entryType)) {
                el('[data-vc-normal-fields]').classList.add('vc-hidden');
                el('[data-vc-journal-fields]').classList.remove('vc-hidden');
                resetJournalLines();
            } else {
                el('[data-vc-normal-fields]').classList.remove('vc-hidden');
                el('[data-vc-journal-fields]').classList.add('vc-hidden');
            }
            clearItemLines();
            syncItemModePanels(entryType);
            clearPreviewPanel();
        }

        function loadSchema(type) {
            type = String(type || activeEntryType()).toLowerCase();
            if (schemaCache[type]) {
                lastSchema = schemaCache[type];
                applySchemaToForm(lastSchema);
                applyVoucherPermissionUi();
                return Promise.resolve(lastSchema);
            }
            return fetchJson(urls.schema + '/' + encodeURIComponent(type)).then(function (json) {
                lastSchema = json.data || null;
                if (lastSchema) schemaCache[type] = lastSchema;
                applySchemaToForm(lastSchema);
                applyVoucherPermissionUi();
                return lastSchema;
            });
        }

        function applySchemaToForm(schema) {
            if (!schema) return;
            var ui = schema.ui || {};
            var flow = el('[data-vc-schema-flow]');
            if (flow) flow.textContent = ui.flow || meta[schema.voucher_type] && meta[schema.voucher_type].flow || '';
            if (ui.debit_label) el('[data-vc-debit-label]').textContent = ui.debit_label;
            if (ui.credit_label) el('[data-vc-credit-label]').textContent = ui.credit_label;
            if (ui.default_payment_mode && form.elements.payment_mode && !form.elements.id.value) {
                form.elements.payment_mode.value = ui.default_payment_mode;
            }
            var modeWrap = el('[data-vc-mode-wrap]');
            var modeSel = el('[data-vc-entry-mode]');
            if (modeWrap && modeSel) {
                if (schema.modes && schema.modes.length) {
                    modeWrap.classList.remove('vc-hidden');
                    modeSel.innerHTML = schema.modes.map(function (m) {
                        var label = m === 'item' ? 'Item (Finance snapshot)' : (m.charAt(0).toUpperCase() + m.slice(1));
                        return '<option value="' + esc(m) + '">' + esc(label) + '</option>';
                    }).join('');
                    modeSel.value = schema.default_mode || schema.modes[0];
                } else {
                    modeWrap.classList.add('vc-hidden');
                    modeSel.value = 'accounting';
                }
            }
            var accountsTitle = el('[data-vc-accounts-title]');
            if (accountsTitle) {
                accountsTitle.textContent = String(schema.layout || '') === 'multi_line' ? 'Journal Lines' : 'Accounts';
            }
            syncItemModePanels(schema.voucher_type || state.type);
        }

        function syncItemModePanels(type) {
            var intakeWrap = el('[data-vc-intake-wrap]');
            var itemWrap = el('[data-vc-item-wrap]');
            var modeSel = el('[data-vc-entry-mode]');
            var isPartyType = type === 'purchase' || type === 'sales';
            if (intakeWrap) intakeWrap.classList.toggle('vc-hidden', !isPartyType);
            var itemMode = modeSel && modeSel.value === 'item';
            if (itemWrap) itemWrap.classList.toggle('vc-hidden', !(isPartyType && itemMode));
        }

        function itemLineHtml(data) {
            data = data || {};
            return '<div class="vc-item-row" data-vc-item-row>' +
                '<input class="vc-input" type="text" data-item-code placeholder="Item code" value="' + esc(data.item_code || '') + '">' +
                '<input class="vc-input" type="text" data-item-name placeholder="Item name" value="' + esc(data.item_name || '') + '">' +
                '<input class="vc-input" type="number" step="0.0001" data-item-qty placeholder="Qty" value="' + esc(data.quantity != null ? data.quantity : (data.qty || '')) + '">' +
                '<input class="vc-input" type="number" step="0.01" data-item-rate placeholder="Rate" value="' + esc(data.unit_rate != null ? data.unit_rate : (data.rate || '')) + '">' +
                '<input class="vc-input" type="number" step="0.01" data-item-po-qty placeholder="PO qty" value="' + esc(data.po_qty || '') + '">' +
                '<input class="vc-input" type="number" step="0.0001" data-item-grn-qty placeholder="GRN qty" value="' + esc(data.grn_qty || '') + '">' +
                '<input class="vc-input" type="number" step="0.01" data-item-amount placeholder="Amount" value="' + esc(data.line_amount != null ? data.line_amount : (data.amount || '')) + '">' +
                '<button class="vc-icon-btn vc-danger-btn" type="button" data-vc-action="remove-item-line" title="Remove">' + icon('x') + '</button>' +
                '</div>';
        }

        function clearItemLines() {
            var box = el('[data-vc-item-lines]');
            if (box) box.innerHTML = '';
        }

        function addItemLine(data) {
            var box = el('[data-vc-item-lines]');
            if (!box) return;
            box.insertAdjacentHTML('beforeend', itemLineHtml(data || {}));
            refreshIcons();
        }

        function collectItemLines() {
            var items = [];
            els('[data-vc-item-row]').forEach(function (row) {
                var qty = parseFloat((row.querySelector('[data-item-qty]') || {}).value || '0');
                var rate = parseFloat((row.querySelector('[data-item-rate]') || {}).value || '0');
                var amount = parseFloat((row.querySelector('[data-item-amount]') || {}).value || '0');
                if (!amount && qty && rate) amount = qty * rate;
                items.push({
                    item_code: (row.querySelector('[data-item-code]') || {}).value || '',
                    item_name: (row.querySelector('[data-item-name]') || {}).value || '',
                    quantity: qty,
                    unit_rate: rate,
                    line_amount: amount,
                    po_qty: (row.querySelector('[data-item-po-qty]') || {}).value || '',
                    grn_qty: (row.querySelector('[data-item-grn-qty]') || {}).value || ''
                });
            });
            return items;
        }

        function loadItemLinesFromRow(row) {
            clearItemLines();
            var lines = (row && row.item_lines) ? row.item_lines : [];
            if (!lines.length) { addItemLine({}); return; }
            lines.forEach(function (line) { addItemLine(line); });
        }

        function clearPreviewPanel() {
            var box = el('[data-vc-accounting-preview]');
            if (!box) return;
            box.classList.remove('is-valid', 'is-invalid');
            el('[data-vc-preview-msg]').textContent = 'Fill accounts and amount, then click Preview. The same posting draft is used when you save or post.';
            el('[data-vc-preview-debit]').textContent = money(0);
            el('[data-vc-preview-credit]').textContent = money(0);
            el('[data-vc-preview-balance]').textContent = '—';
            el('[data-vc-preview-table-wrap]').innerHTML = '';
        }

        function renderPreview(data) {
            var box = el('[data-vc-accounting-preview]');
            if (!box) return;
            var draft = (data && data.draft) || {};
            var preview = (data && data.preview) || {};
            var valid = !!(data && data.valid);
            box.classList.toggle('is-valid', valid);
            box.classList.toggle('is-invalid', !valid);
            var totals = draft.totals || {};
            el('[data-vc-preview-debit]').textContent = money(totals.debit || 0);
            el('[data-vc-preview-credit]').textContent = money(totals.credit || 0);
            el('[data-vc-preview-balance]').textContent = totals.balanced ? 'Balanced' : 'Out of balance';
            var msg = preview.message || '';
            if (draft.errors && draft.errors.length) msg = draft.errors.join(' ');
            else if (draft.warnings && draft.warnings.length) msg = (msg ? msg + ' ' : '') + draft.warnings.join(' ');
            el('[data-vc-preview-msg]').textContent = msg || (valid ? 'Ready to post.' : 'Fix validation issues.');
            var rows = preview.gl_rows || [];
            if (!rows.length) {
                el('[data-vc-preview-table-wrap]').innerHTML = '';
                return;
            }
            var html = '<table class="vc-preview-table"><thead><tr><th>Account</th><th class="num">Debit</th><th class="num">Credit</th></tr></thead><tbody>';
            rows.forEach(function (r) {
                html += '<tr><td>' + esc(r.account_name || r.account_code || '') + '</td><td class="num">' + esc(money(r.debit)) + '</td><td class="num">' + esc(money(r.credit)) + '</td></tr>';
            });
            html += '</tbody></table>';
            el('[data-vc-preview-table-wrap]').innerHTML = html;
        }

        function runAccountingPreview() {
            return fetchJson(urls.preview, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(gatherPayload())
            }).then(function (json) {
                renderPreview(json.data || {});
                if (json.data && json.data.valid === false) {
                    toast(json.message || 'Preview has validation issues.');
                } else {
                    toast(json.message || 'Accounting preview ready.');
                }
                return json;
            }).catch(function (error) {
                clearPreviewPanel();
                toast(error.message);
            });
        }

        function addJournalLine(line) {
            line = line || {};
            var row = document.createElement('div');
            row.className = 'vc-journal-row';
            row.innerHTML = '' +
                '<input class="vc-input" type="text" data-line-account list="vcAccountList" placeholder="Account" value="' + esc(line.account_name || '') + '">' +
                '<input class="vc-input" type="text" data-line-description placeholder="Description" value="' + esc(line.description || '') + '">' +
                '<input class="vc-input" type="number" min="0" step="0.01" data-line-debit placeholder="Debit" value="' + esc(line.debit || '') + '">' +
                '<input class="vc-input" type="number" min="0" step="0.01" data-line-credit placeholder="Credit" value="' + esc(line.credit || '') + '">' +
                '<button class="vc-icon-btn vc-danger-btn" type="button" data-vc-action="remove-line">' + icon('x') + '</button>';
            journalLines.appendChild(row);
            refreshIcons();
        }

        function resetJournalLines() { journalLines.innerHTML = ''; addJournalLine(); addJournalLine(); }

        function fillForm(row) {
            var entryType = (row && row.voucher_type && meta[row.voucher_type]) ? row.voucher_type : activeEntryType();
            el('[data-vc-modal-title]').textContent = 'Edit ' + meta[entryType].modal;
            form.elements.id.value = row.id || '';
            form.elements.voucher_type.value = entryType;
            form.elements.import_id.value = row.import_id || '';
            form.elements.source_module.value = row.source_module || '';
            form.elements.source_type.value = row.source_type || '';
            form.elements.source_id.value = row.source_id || '';
            form.elements.voucher_date.value = row.voucher_date || today();
            form.elements.party_name.value = row.party_name || '';
            form.elements.reference_no.value = row.reference_no || '';
            if (form.elements.bank_reference) form.elements.bank_reference.value = row.bank_reference || '';
            form.elements.payment_mode.value = row.payment_mode || meta[entryType].mode;
            form.elements.status.value = row.status || 'draft';
            form.elements.narration.value = row.narration || '';
            if (form.elements.entry_mode) form.elements.entry_mode.value = row.entry_mode || 'accounting';
            if (el('[data-vc-po-reference]')) el('[data-vc-po-reference]').value = row.po_reference || '';
            if (el('[data-vc-po-id]')) el('[data-vc-po-id]').value = row.po_id || '';
            if (el('[data-vc-grn-reference]')) el('[data-vc-grn-reference]').value = row.grn_reference || '';
            if (el('[data-vc-po-total]')) el('[data-vc-po-total]').value = row.po_total_amount || '';
            loadItemLinesFromRow(row);
            syncItemModePanels(entryType);

            if (usesMultiLine(entryType)) {
                el('[data-vc-normal-fields]').classList.add('vc-hidden');
                el('[data-vc-journal-fields]').classList.remove('vc-hidden');
                journalLines.innerHTML = '';
                (row.lines || []).forEach(function (line) { addJournalLine(line); });
                if (!row.lines || row.lines.length < 2) resetJournalLines();
            } else {
                el('[data-vc-normal-fields]').classList.remove('vc-hidden');
                el('[data-vc-journal-fields]').classList.add('vc-hidden');
                var debitLine = null, creditLine = null;
                (row.lines || []).forEach(function (line) {
                    if (Number(line.debit || 0) > 0) debitLine = line;
                    if (Number(line.credit || 0) > 0) creditLine = line;
                });
                form.elements.debit_account_name.value = debitLine ? debitLine.account_name : '';
                form.elements.credit_account_name.value = creditLine ? creditLine.account_name : '';
                form.elements.amount.value = row.amount || '';
            }
        }

        function gatherPayload() {
            var entryType = form.elements.voucher_type.value || activeEntryType();
            var payload = {
                id: form.elements.id.value,
                voucher_type: entryType,
                voucher_date: form.elements.voucher_date.value,
                party_name: form.elements.party_name.value,
                reference_no: form.elements.reference_no.value,
                bank_reference: form.elements.bank_reference ? form.elements.bank_reference.value : '',
                payment_mode: form.elements.payment_mode.value,
                status: form.elements.status.value,
                narration: form.elements.narration.value,
                import_id: form.elements.import_id.value,
                source_module: form.elements.source_module.value,
                source_type: form.elements.source_type.value,
                source_id: form.elements.source_id.value,
                entry_mode: (form.elements.entry_mode && form.elements.entry_mode.value) ? form.elements.entry_mode.value : 'accounting',
                po_reference: (el('[data-vc-po-reference]') || {}).value || '',
                po_id: (el('[data-vc-po-id]') || {}).value || '',
                grn_reference: (el('[data-vc-grn-reference]') || {}).value || '',
                po_total_amount: (el('[data-vc-po-total]') || {}).value || '',
                items: collectItemLines()
            };
            if (usesMultiLine(entryType)) {
                payload.lines = [];
                els('.vc-journal-row').forEach(function (row) {
                    var accountName = row.querySelector('[data-line-account]').value;
                    var account = findAccountByName(accountName);
                    payload.lines.push({
                        account_id: account ? account.id : '',
                        account_name: accountName,
                        description: row.querySelector('[data-line-description]').value,
                        debit: row.querySelector('[data-line-debit]').value,
                        credit: row.querySelector('[data-line-credit]').value
                    });
                });
            } else {
                var debitAccount = findAccountByName(form.elements.debit_account_name.value);
                var creditAccount = findAccountByName(form.elements.credit_account_name.value);
                payload.debit_account_id = debitAccount ? debitAccount.id : '';
                payload.credit_account_id = creditAccount ? creditAccount.id : '';
                payload.debit_account_name = form.elements.debit_account_name.value;
                payload.credit_account_name = form.elements.credit_account_name.value;
                payload.amount = form.elements.amount.value;
            }
            return payload;
        }

        function saveVoucher(status) {
            status = status || 'draft';
            if (status === 'posted' && !canPostVoucher()) {
                toast('You do not have permission to post vouchers.');
                return;
            }
            if (status === 'draft' && !canCreateVoucher() && !canEditVoucher()) {
                toast('You do not have permission to save vouchers.');
                return;
            }
            form.elements.status.value = status;
            return fetchJson(urls.save, {
                method:'POST',
                headers:{ 'Content-Type':'application/json' },
                body:JSON.stringify(gatherPayload())
            }).then(function (json) {
                toast(json.message || (status === 'posted' ? 'Voucher posted to General Ledger.' : 'Voucher saved as draft.'));
                closeModal();
                var savedId = json.data && (json.data.id || json.data.voucher_id) ? Number(json.data.id || json.data.voucher_id) : 0;
                loadRows().then(function () {
                    loadCounts();
                    if (savedId > 0) loadVoucherDetail(savedId);
                });
            }).catch(function (error) { toast(error.message); });
        }

        function editVoucher(id) {
            fetchJson(urls.show + '/' + encodeURIComponent(id)).then(function (json) {
                var row = json.data;
                if (row.voucher_type && row.voucher_type !== state.type) state.type = row.voucher_type;
                openModal(row);
            }).catch(function (error) { toast(error.message); });
        }

        function reverseVoucher(id) {
            var ask = (window.ErpDialog && ErpDialog.prompt)
                ? ErpDialog.prompt('Reason for reversal (optional):', '')
                : Promise.resolve(prompt('Reason for reversal (optional):', ''));
            ask.then(function (reason) {
                if (reason === null) return;
                fetchJson(urls.reverse + '/' + encodeURIComponent(id), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ reason: reason })
                }).then(function (json) {
                    toast(json.message || 'Voucher reversed.');
                    loadRows().then(function () {
                        loadCounts();
                        if (json.data && json.data.reversal_id) loadVoucherDetail(json.data.reversal_id);
                    });
                }).catch(function (error) { toast(error.message); });
            });
        }

        function approveVoucher(id) {
            if (!canApproveVoucher()) {
                toast('You do not have permission to approve vouchers.');
                return;
            }
            var alsoPost = canPostVoucher();
            var confirmMsg = alsoPost
                ? 'Approve this voucher and post it to the General Ledger?'
                : 'Approve this voucher? (Posting to GL requires Post permission.)';
            var ask = (window.ErpDialog && ErpDialog.confirm)
                ? ErpDialog.confirm(confirmMsg)
                : Promise.resolve(confirm(confirmMsg));
            ask.then(function (ok) {
                if (!ok) return;
                fetchJson(urls.approve + '/' + encodeURIComponent(id), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ also_post: alsoPost ? 1 : 0 })
                }).then(function (json) {
                    toast(json.message || (alsoPost ? 'Voucher approved and posted to General Ledger.' : 'Voucher approved.'));
                    loadRows().then(function () {
                        loadCounts();
                        loadVoucherDetail(id);
                    });
                }).catch(function (error) { toast(error.message); });
            });
        }

        function postVoucher(id) {
            if (!canPostVoucher()) {
                toast('You do not have permission to post vouchers.');
                return;
            }
            var ask = (window.ErpDialog && ErpDialog.confirm)
                ? ErpDialog.confirm('Post this voucher to the General Ledger?')
                : Promise.resolve(confirm('Post this voucher to the General Ledger?'));
            ask.then(function (ok) {
                if (!ok) return;
                fetchJson(urls.post + '/' + encodeURIComponent(id), { method:'POST' }).then(function (json) {
                    toast(json.message || 'Voucher posted to General Ledger.');
                    loadRows().then(function () {
                        loadCounts();
                        loadVoucherDetail(id);
                    });
                }).catch(function (error) { toast(error.message); });
            });
        }

        function deleteVoucher(id) {
            if (!confirm('Delete this voucher?')) return;
            fetchJson(urls.del + '/' + encodeURIComponent(id), { method:'POST' }).then(function (json) {
                toast(json.message || 'Voucher deleted successfully.');
                if (state.selectedRowId === Number(id)) clearVoucherDetail();
                loadRows();
                loadCounts();
            }).catch(function (error) { toast(error.message); });
        }

        function resetFilters(render) {
            var search = el('[data-vc-search]');
            if (search) search.value = '';
            ['status','period','mode'].forEach(function (name) { var node = el('[data-vc-filter="' + name + '"]'); if (node) node.value = 'all'; });
            var sort = el('[data-vc-filter="sort"]'); if (sort) sort.value = 'newest';
            if (render !== false) renderAll();
        }

        function exportCsv() {
            var rows = filteredRows();
            if (!rows.length) { toast('No rows available to export.'); return; }
            var headers = ['voucher_no','voucher_date','party_name','reference_no','payment_mode','amount','status','narration'];
            var csv = headers.join(',') + '\n' + rows.map(function (row) {
                return headers.map(function (key) { return '"' + String(row[key] === null || row[key] === undefined ? '' : row[key]).replace(/"/g, '""') + '"'; }).join(',');
            }).join('\n');
            var blob = new Blob([csv], { type:'text/csv;charset=utf-8;' });
            var link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = state.type + '-vouchers.csv';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            window.setTimeout(function () { URL.revokeObjectURL(link.href); }, 500);
        }

        root.addEventListener('click', function (event) {
            var tab = event.target.closest('[data-vc-tab]');
            var action = event.target.closest('[data-vc-action]');
            var edit = event.target.closest('[data-vc-edit]');
            var del = event.target.closest('[data-vc-delete]');
            var post = event.target.closest('[data-vc-post]');
            var approveBtn = event.target.closest('[data-vc-approve]');
            var reverseBtn = event.target.closest('[data-vc-reverse]');
            var row = event.target.closest('[data-vc-row-id]');
            if (tab) { setType(tab.getAttribute('data-vc-tab')); return; }
            if (edit) { event.stopPropagation(); editVoucher(edit.getAttribute('data-vc-edit')); return; }
            if (del) { event.stopPropagation(); deleteVoucher(del.getAttribute('data-vc-delete')); return; }
            if (post) { event.stopPropagation(); postVoucher(post.getAttribute('data-vc-post')); return; }
            if (approveBtn) { event.stopPropagation(); approveVoucher(approveBtn.getAttribute('data-vc-approve')); return; }
            if (reverseBtn) { event.stopPropagation(); reverseVoucher(reverseBtn.getAttribute('data-vc-reverse')); return; }
            if (row && !event.target.closest('.vc-row-actions')) {
                loadVoucherDetail(row.getAttribute('data-vc-row-id'));
                return;
            }
            if (!action) return;

            var name = action.getAttribute('data-vc-action');
            if (name === 'kpi-filter') {
                var statusSel = el('[data-vc-filter="status"]');
                if (statusSel) statusSel.value = action.getAttribute('data-vc-status') || 'all';
                renderAll();
                return;
            }
            if (name === 'create') {
                if (!canCreateVoucher()) { toast('You do not have permission to create vouchers.'); return; }
                openModal();
            }
            if (name === 'open-import') openImportModal();
            if (name === 'close-import') closeImportModal();
            if (name === 'close-modal') closeModal();
            if (name === 'refresh') { loadRows(); loadCounts(); }
            if (name === 'clear-filters') resetFilters(true);
            if (name === 'clear-record') clearVoucherDetail();
            if (name === 'reset-form') resetForm();
            if (name === 'preview') runAccountingPreview();
            if (name === 'clear-import') clearImportContext();
            if (name === 'add-line') addJournalLine();
            if (name === 'add-item-line') addItemLine({});
            if (name === 'save-draft') saveVoucher('draft');
            if (name === 'approve') {
                var editId = Number((form.elements.id && form.elements.id.value) || 0);
                if (editId > 0) { approveVoucher(editId); }
                else { saveVoucher('draft'); }
            }
            if (name === 'save-post') {
                if (!canPostVoucher()) { toast('You do not have permission to post vouchers.'); return; }
                if (postingRequiresApproval()) {
                    var approvedId = Number((form.elements.id && form.elements.id.value) || 0);
                    var currentStatus = String((form.elements.status && form.elements.status.value) || 'draft').toLowerCase();
                    if (approvedId > 0 && currentStatus === 'approved') {
                        postVoucher(approvedId);
                        return;
                    }
                    saveVoucher('draft');
                    return;
                }
                saveVoucher('posted');
            }
            if (name === 'remove-line') {
                var journalRow = action.closest('.vc-journal-row');
                if (journalRow && journalLines.querySelectorAll('.vc-journal-row').length > 2) journalRow.parentNode.removeChild(journalRow);
            }
            if (name === 'remove-item-line') {
                var itemRow = action.closest('[data-vc-item-row]');
                if (itemRow) itemRow.parentNode.removeChild(itemRow);
            }
            if (name === 'export') exportCsv();
        });

        root.addEventListener('change', function (event) {
            if (event.target.matches('[data-vc-entry-mode]')) {
                syncItemModePanels(form.elements.voucher_type.value || activeEntryType());
            }
        });

        root.addEventListener('keydown', function (event) {
            if (event.key !== 'Enter' && event.key !== ' ') return;
            var row = event.target.closest('[data-vc-row-id]');
            if (!row) return;
            event.preventDefault();
            loadVoucherDetail(row.getAttribute('data-vc-row-id'));
        });

        if (modal) {
            modal.addEventListener('click', function (event) { if (event.target === modal) closeModal(); });
        }
        if (importModal) importModal.addEventListener('click', function (event) { if (event.target === importModal) closeImportModal(); });
        if (form) form.addEventListener('submit', function (event) { event.preventDefault(); saveVoucher('draft'); });
        if (importForm) importForm.addEventListener('submit', function (event) { event.preventDefault(); uploadImport(); });

        els('[data-vc-filter]').forEach(function (node) { node.addEventListener('change', renderAll); });
        var searchInput = el('[data-vc-search]');
        if (searchInput) {
            searchInput.addEventListener('input', function () {
                window.clearTimeout(debounceTimer);
                debounceTimer = window.setTimeout(renderAll, 180);
            });
        }

        try {
            renderTabs();
            renderDetail();
            applyVoucherPermissionUi();
            refreshIcons();
        } catch (bootUiError) {
            if (window.console && typeof console.error === 'function') {
                console.error('FinCore vouchers UI boot failed', bootUiError);
            }
        }

        // Load voucher rows immediately. Do not wait on accounts/schema — those only serve the form.
        loadRows()
            .then(function () {
                loadCounts();
                return applyVoucherDeepLink();
            })
            .catch(function (error) {
                if (bootSubtitle) {
                    bootSubtitle.textContent = (error && error.message) ? error.message : 'Could not load vouchers.';
                }
            });

        loadAccounts().catch(function (error) {
            if (window.console && typeof console.warn === 'function') {
                console.warn('FinCore vouchers accounts load failed', error);
            }
        });
        loadSchema('journal').catch(function (error) {
            if (window.console && typeof console.warn === 'function') {
                console.warn('FinCore vouchers schema load failed', error);
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', startVouchersPage);
    } else {
        startVouchersPage();
    }
})();