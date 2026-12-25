(function () {
    var root = document.getElementById('accountingWorkspace');
    if (!root) { return; }

    var state = {
        company: {},
        types: [],
        ledgers: [],
        groups: [],
        subledgers: [],
        goto: [],
        type: 'purchase',
        view: readView(),
        registerStatus: 'all',
        registerQuery: '',
        currentVoucherId: 0,
        accounting: [],
        bills: [],
        entry: defaultEntry('purchase')
    };

    function emptyItem() {
        return { name: '', qty: 1, unit: 'NONE', rate: '', discount_pct: '', discount_amt: '', gst: 18, tax_code: 'GST@18%', amount: '' };
    }

    function defaultEntry(type) {
        return {
            voucher_type: type,
            voucher_date: isoToday(),
            account_id: 0,
            from_account_id: 0,
            to_account_id: 0,
            party_name: '',
            subledger_id: 0,
            phone: '',
            amount: '',
            taxable_amount: '',
            tax_amount: '',
            gst_rate: '18',
            intra_state: true,
            state_of_supply: '',
            reference_no: '',
            bank_reference: '',
            narration: '',
            particulars: [{ party_name: '', subledger_id: 0, amount: '' }],
            lines: [{ account_id: 0, debit: '', credit: '' }, { account_id: 0, debit: '', credit: '' }],
            items: [emptyItem()],
            invoice_mode: 'item',
            sale_mode: 'credit',
            payment_type: 'Cash',
            allocations: [],
            reason: '',
            against_invoice: '',
            status: 'draft'
        };
    }

    function isoToday() {
        var d = new Date();
        return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
    }
    function readView() {
        try {
            var v = String(new URLSearchParams(window.location.search).get('view') || 'entry').toLowerCase();
            var allowed = ['entry', 'register', 'daybook', 'approvals', 'ledger', 'bills', 'coa'];
            return allowed.indexOf(v) >= 0 ? v : 'entry';
        } catch (e) { return 'entry'; }
    }
    function setView(view, options) {
        options = options || {};
        var allowed = ['entry', 'register', 'daybook', 'approvals', 'ledger', 'bills', 'coa'];
        view = String(view || 'entry').toLowerCase();
        if (allowed.indexOf(view) < 0) { view = 'entry'; }
        state.view = view;
        try {
            var current = new URL(window.location.href);
            current.searchParams.set('module', 'vouchers');
            current.searchParams.set('view', view);
            window.history.replaceState({ module: 'vouchers', extras: { view: view, tab: '', lifecycle: '', status: '' } }, '', current.toString());
            document.querySelectorAll('[data-finance-route="vouchers"]').forEach(function (btn) {
                if (btn.classList.contains('finance-nav-child')) {
                    btn.classList.toggle('is-active', btn.getAttribute('data-finance-view') === view);
                }
            });
            var title = document.getElementById('financeCurrentModule');
            var active = document.querySelector('.finance-nav-child[data-finance-route="vouchers"].is-active');
            if (title && active) {
                title.textContent = String(active.textContent || '').replace(/\s+/g, ' ').trim();
            }
        } catch (e) {}
        if (options.render !== false) { render(); }
        return view;
    }
    function pad(n) { return String(n).padStart(2, '0'); }
    function qs(sel) { return root.querySelector(sel); }
    function money(n) { return Number(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
    function toast(msg) {
        var el = qs('[data-aw-toast]');
        el.textContent = msg;
        el.style.display = 'block';
        setTimeout(function () { el.style.display = 'none'; }, 2800);
    }
    function url(key, extra) {
        var base = root.getAttribute('data-' + key) || '';
        if (!extra) { return base; }
        return base + (base.indexOf('?') === -1 ? '?' : '&') + extra;
    }
    function authQuery() {
        try {
            var p = new URLSearchParams(window.location.search);
            var keep = [];
            ['user_id', 'company_id', 'appuser'].forEach(function (k) {
                if (p.get(k)) { keep.push(k + '=' + encodeURIComponent(p.get(k))); }
            });
            return keep.join('&');
        } catch (e) { return ''; }
    }
    function json(res) { return res.json(); }
    function post(pathKey, body) {
        return fetch(url(pathKey) + (authQuery() ? '?' + authQuery() : ''), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(body || {})
        }).then(json);
    }
    function get(pathKey, extra) {
        var q = authQuery();
        var full = url(pathKey, extra);
        if (q) { full += (full.indexOf('?') === -1 ? '?' : '&') + q; }
        return fetch(full, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }, credentials: 'same-origin' }).then(json);
    }

    function setType(type) {
        state.type = type;
        state.entry = defaultEntry(type);
        state.entry.voucher_date = qs('[data-aw-date]') ? state.company.voucher_date || isoToday() : isoToday();
        closeOverlays();
        setView('entry');
        previewSoon();
    }

    function ledgerOptions(ctx) {
        var rows = state.ledgers || [];
        if (ctx === 'cash_bank') {
            rows = rows.filter(function (r) { return Number(r.is_cash_bank) === 1; });
        }
        return '<option value="0">Select</option>' + rows.map(function (r) {
            return '<option value="' + r.id + '">' + esc(r.account_name) + '</option>';
        }).join('');
    }
    function partyOptions(kind, placeholder) {
        var rows = (state.subledgers || []).filter(function (r) {
            return !kind || r.subledger_type === kind;
        });
        var html = '<option value="0">' + esc(placeholder || 'Search by Name/Phone *') + '</option>';
        rows.forEach(function (r) {
            html += '<option value="' + r.id + '" data-name="' + esc(r.subledger_name) + '" data-state="' + esc(r.state || '') + '" data-gstin="' + esc(r.gstin || '') + '">' + esc(r.subledger_name) + '</option>';
        });
        html += '<option value="__create__">+ Create party (Alt+C)</option>';
        return html;
    }
    function esc(s) {
        return String(s || '').replace(/[&<>"']/g, function (c) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
        });
    }

    function taxCodes() {
        return ['NONE', 'EXEMPT', 'GST@0%', 'IGST@0%', 'GST@0.25%', 'IGST@0.25%', 'GST@3%', 'IGST@3%', 'GST@5%', 'IGST@5%', 'GST@12%', 'IGST@12%', 'GST@18%', 'IGST@18%', 'GST@28%', 'IGST@28%'];
    }
    function parseTax(code) {
        var c = String(code || '');
        if (!c || c === 'NONE' || c === 'EXEMPT' || c === 'Select') {
            return { rate: 0, intra: true };
        }
        var m = c.match(/(\d+(?:\.\d+)?)/);
        return { rate: m ? Number(m[1]) : 0, intra: c.indexOf('IGST') === -1 };
    }
    function taxOptions(selected) {
        var html = '<option value="">Select</option>';
        taxCodes().forEach(function (c) {
            html += '<option value="' + esc(c) + '"' + (selected === c ? ' selected' : '') + '>' + esc(c) + '</option>';
        });
        return html;
    }
    function unitOptions(selected) {
        var units = ['NONE', 'PCS', 'NOS', 'KG', 'G', 'LTR', 'ML', 'BOX', 'PKT', 'HR'];
        return units.map(function (u) {
            return '<option value="' + u + '"' + ((selected || 'NONE') === u ? ' selected' : '') + '>' + u + '</option>';
        }).join('');
    }
    function states() {
        return ['', 'Andhra Pradesh', 'Arunachal Pradesh', 'Assam', 'Bihar', 'Chhattisgarh', 'Delhi', 'Goa', 'Gujarat', 'Haryana', 'Himachal Pradesh', 'Jammu and Kashmir', 'Jharkhand', 'Karnataka', 'Kerala', 'Madhya Pradesh', 'Maharashtra', 'Manipur', 'Meghalaya', 'Mizoram', 'Nagaland', 'Odisha', 'Puducherry', 'Punjab', 'Rajasthan', 'Sikkim', 'Tamil Nadu', 'Telangana', 'Tripura', 'Uttar Pradesh', 'Uttarakhand', 'West Bengal'];
    }
    function stateOptions(selected) {
        return states().map(function (s) {
            return '<option value="' + esc(s) + '"' + (selected === s ? ' selected' : '') + '>' + (s || 'Select') + '</option>';
        }).join('');
    }
    function lineTotals(item) {
        var qty = Number(item.qty || 0);
        var rate = Number(item.rate || 0);
        var base = qty * rate;
        var disc = Number(item.discount_amt || 0);
        if (!disc && Number(item.discount_pct || 0) > 0) {
            disc = base * Number(item.discount_pct) / 100;
        }
        var taxable = Math.max(0, base - disc);
        var tax = parseTax(item.tax_code || ('GST@' + (item.gst || 0) + '%'));
        var taxAmt = taxable * tax.rate / 100;
        return { base: base, discount: disc, taxable: taxable, tax: taxAmt, amount: taxable + taxAmt, rate: tax.rate, intra: tax.intra };
    }

    function renderKeys() {
        var box = qs('[data-aw-keys]');
        if (box) { box.innerHTML = ''; box.hidden = true; }
    }

    function renderStage() {
        var stage = qs('[data-aw-stage]');
        root.querySelectorAll('[data-aw-view]').forEach(function (btn) {
            btn.classList.toggle('is-active', btn.getAttribute('data-aw-view') === state.view);
        });
        if (state.view === 'daybook') { stage.innerHTML = '<div data-aw-daybook-host></div>'; loadDayBook(); return; }
        if (state.view === 'coa') { stage.innerHTML = '<div data-aw-coa-host></div>'; loadCoa(); return; }
        if (state.view === 'ledger') { stage.innerHTML = '<div data-aw-ledger-host></div>'; loadLedgerPicker(); return; }
        if (state.view === 'bills') { stage.innerHTML = '<div data-aw-bills-host></div>'; loadBillsView(); return; }
        if (state.view === 'register') { stage.innerHTML = '<div data-aw-register-host></div>'; loadRegister(); return; }
        if (state.view === 'approvals') { stage.innerHTML = '<div data-aw-approvals-host></div>'; loadApprovals(); return; }
        stage.innerHTML = formHtml(state.type);
        bindForm();
    }

    function billBar() {
        return '<div class="aw-bill-bar">' +
            '<button class="aw-btn" type="button" data-aw-open="type">Change Voucher Type</button>' +
            '<button class="aw-btn" type="button" data-aw-preview>Accounting View</button>' +
            '<button class="aw-btn" type="button" data-aw-save="draft">Save Draft</button>' +
            '<button class="aw-btn" type="button" data-aw-save="pending_approval">Submit</button>' +
            '<span class="aw-bill-bar-sp"></span>' +
            '<button class="aw-save" type="button" data-aw-save="posted">Save / Post</button>' +
            '</div>';
    }
    function billTabs(title) {
        return '<div class="aw-bill-tabs"><span class="aw-tab">' + esc(title) + ' #1</span><button class="aw-tab-add" type="button" data-aw-new title="New voucher">+</button></div>';
    }

    function formHtml(type) {
        var e = state.entry;
        var title = (state.types.find(function (t) { return t.key === type; }) || { title: type }).title;
        var body = '';
        if (type === 'contra') {
            body = billTabs(title) + '<div class="aw-bill-top">' +
                '<div class="aw-grid" style="grid-template-columns:1fr">' +
                field('From (Cash / Bank)', '<select data-f="from_account_id">' + ledgerOptions('cash_bank') + '</select>') +
                field('To (Cash / Bank)', '<select data-f="to_account_id">' + ledgerOptions('cash_bank') + '</select>') +
                field('Amount', '<input type="number" step="0.01" data-f="amount" value="' + esc(e.amount) + '">') +
                '</div>' + billMeta() + '</div>' +
                '<div class="aw-bill-extra">' + field('Narration', '<input data-f="narration" value="' + esc(e.narration) + '">') + '</div>';
        } else if (type === 'journal') {
            body = billTabs(title) + '<div class="aw-bill-top">' + billMeta() + '</div>' +
                '<div class="aw-sheet">' + journalTable() + '</div>';
        } else if (type === 'payment' || type === 'receipt') {
            body = paymentReceipt(type, title);
        } else if (type === 'purchase' || type === 'sales') {
            body = invoiceForm(type, title);
        } else {
            body = noteForm(type, title);
        }
        return '<div class="aw-bill">' + body + '</div>' + billBar();
    }

    function billMeta() {
        var e = state.entry;
        return '<div class="aw-meta">' +
            '<label>Bill Number</label><input data-f="reference_no" value="' + esc(e.reference_no) + '">' +
            '<label>Bill Date</label><input type="date" data-f="voucher_date" value="' + esc(e.voucher_date) + '">' +
            '<label>State of supply</label><select data-f="state_of_supply">' + stateOptions(e.state_of_supply) + '</select>' +
            '</div>';
    }

    function field(label, control) {
        return '<div class="aw-field"><label>' + esc(label) + '</label>' + control + '</div>';
    }

    function selectedLedger(id) {
        id = Number(id || 0);
        var rows = state.ledgers || [];
        for (var i = 0; i < rows.length; i++) {
            if (Number(rows[i].id) === id) { return rows[i]; }
        }
        return null;
    }
    function selectedParty(id) {
        id = Number(id || 0);
        var rows = state.subledgers || [];
        for (var i = 0; i < rows.length; i++) {
            if (Number(rows[i].id) === id) { return rows[i]; }
        }
        return null;
    }
    function paymentReceipt(type, title) {
        var kind = type === 'payment' ? 'vendor' : 'customer';
        var e = state.entry;
        var acc = selectedLedger(e.account_id);
        var bal = acc ? ('Current Balance  ₹' + money(acc.current_balance || acc.opening || 0) + ' ' + (acc.current_side || acc.opening_side || 'Dr')) : 'Select a Cash / Bank account';
        var rows = (e.particulars || []).map(function (row, i) {
            return '<tr><td class="aw-row-tools">' + (i + 1) + '</td><td><select data-party="' + i + '">' + partyOptions(kind, 'Search by Name/Phone *') + '</select></td><td><input type="number" step="0.01" class="aw-num" data-amt="' + i + '" value="' + esc(row.amount) + '"></td><td><button class="aw-btn" type="button" data-bills="' + i + '">Bills</button></td></tr>';
        }).join('');
        return billTabs(title) + '<div class="aw-bill-top">' +
            '<div>' + field('Account', '<select data-f="account_id">' + ledgerOptions('cash_bank') + '</select><p class="aw-hint">' + esc(bal) + '</p>') + '</div>' +
            billMeta() + '</div>' +
            '<div class="aw-sheet"><table class="aw-table"><thead><tr><th>#</th><th>Particulars</th><th class="aw-right">Amount</th><th></th></tr></thead><tbody>' + rows + '</tbody></table></div>' +
            '<div class="aw-sheet-foot"><button class="aw-add-row" type="button" data-add-part>ADD ROW</button></div>' +
            '<div class="aw-bill-extra">' + field('Narration', '<input data-f="narration" value="' + esc(e.narration) + '">') + '</div>';
    }

    function invoiceForm(type, title) {
        var kind = type === 'purchase' ? 'vendor' : 'customer';
        var e = state.entry;
        var mode = e.invoice_mode || 'item';
        var totals = docTotals();
        var modeToggle = '<div class="aw-modes">' +
            '<button class="aw-btn' + (mode === 'item' ? ' is-active' : '') + '" type="button" data-inv-mode="item">Item Invoice</button>' +
            '<button class="aw-btn' + (mode === 'accounting' ? ' is-active' : '') + '" type="button" data-inv-mode="accounting">Accounting Invoice</button>' +
            (type === 'sales' ? ('<button class="aw-btn' + (e.sale_mode !== 'cash' ? ' is-active' : '') + '" type="button" data-sale-mode="credit">Credit</button><button class="aw-btn' + (e.sale_mode === 'cash' ? ' is-active' : '') + '" type="button" data-sale-mode="cash">Cash</button>') : '') +
            '</div>';
        var party =             '<div class="aw-party-row">' +
            '<div class="aw-party"><select data-f="subledger_id">' + partyOptions(kind) + '</select></div>' +
            '<div class="aw-phone"><input data-f="phone" value="' + esc(e.phone) + '" placeholder="Phone No."></div>' +
            '</div>';
        var sheet;
        if (mode === 'accounting') {
            sheet = '<div class="aw-bill-extra">' +
                field('Particulars', '<input data-f="narration" value="' + esc(e.narration) + '" placeholder="Professional Fees / service">') +
                field('Amount', '<input type="number" step="0.01" data-f="taxable_amount" value="' + esc(e.taxable_amount) + '">') +
                field('GST %', '<input type="number" data-f="gst_rate" value="' + esc(e.gst_rate) + '">') +
                field('Tax amount', '<input type="number" step="0.01" data-f="tax_amount" value="' + esc(e.tax_amount) + '">') +
                '</div>';
        } else {
            var itemRows = (e.items || []).map(function (item, i) {
                var tot = lineTotals(item);
                return '<tr>' +
                    '<td class="aw-row-tools"><button class="aw-del" type="button" data-del-item="' + i + '" title="Remove">&#128465;</button><span>' + (i + 1) + '</span></td>' +
                    '<td><input data-item-name="' + i + '" value="' + esc(item.name) + '" placeholder="Item"></td>' +
                    '<td style="width:72px"><input type="number" class="aw-num" data-item-qty="' + i + '" value="' + esc(item.qty) + '"></td>' +
                    '<td style="width:88px"><select data-item-unit="' + i + '">' + unitOptions(item.unit) + '</select></td>' +
                    '<td style="width:110px"><input type="number" step="0.01" class="aw-num" data-item-rate="' + i + '" value="' + esc(item.rate) + '" placeholder="Without Tax"></td>' +
                    '<td style="width:140px"><div style="display:flex;gap:4px"><input type="number" step="0.01" class="aw-num" data-item-disc-pct="' + i + '" value="' + esc(item.discount_pct) + '" placeholder="%"><input type="number" step="0.01" class="aw-num" data-item-disc-amt="' + i + '" value="' + esc(item.discount_amt) + '" placeholder="Amt"></div></td>' +
                    '<td style="width:170px"><div style="display:flex;gap:4px"><select data-item-tax="' + i + '">' + taxOptions(item.tax_code || '') + '</select><input class="aw-num" readonly data-item-tax-amt="' + i + '" value="' + money(tot.tax) + '"></div></td>' +
                    '<td class="aw-right" style="width:100px" data-item-amount="' + i + '">' + money(tot.amount) + '</td>' +
                    '</tr>';
            }).join('');
            sheet = '<div class="aw-sheet"><table class="aw-table"><thead><tr>' +
                '<th>#</th><th>ITEM</th><th>QTY</th><th>UNIT</th><th>PRICE/UNIT<br><span class="aw-muted">Without Tax</span></th><th>DISCOUNT<br><span class="aw-muted">% &nbsp; Amount</span></th><th>TAX<br><span class="aw-muted">% &nbsp; Amount</span></th><th>AMOUNT</th>' +
                '</tr></thead><tbody>' + itemRows + '</tbody></table></div>' +
                '<div class="aw-sheet-foot"><button class="aw-add-row" type="button" data-add-item>ADD ROW</button>' +
                '<div class="aw-totals" data-doc-totals><span>TOTAL <b>' + money(totals.taxable) + '</b></span><span>' + money(totals.discount) + '</span><span>' + money(totals.tax) + '</span><span><b>' + money(totals.amount) + '</b></span></div></div>';
        }
        var extra = '<div class="aw-bill-extra">' +
            '<button class="aw-ghost" type="button">ADD TERMS &amp; CONDITIONS</button>' +
            '<div class="aw-pay"><label>Payment Type</label><select data-f="payment_type">' +
            ['Cash', 'Credit', 'Bank'].map(function (p) {
                return '<option' + ((e.payment_type || 'Cash') === p ? ' selected' : '') + '>' + p + '</option>';
            }).join('') + '</select></div>' +
            (mode === 'accounting' ? '' : ('<div class="aw-desc">' + field('ADD DESCRIPTION', '<input data-f="narration" value="' + esc(e.narration) + '" placeholder="Narration">') + '</div>')) +
            '</div>';
        return billTabs(title) + '<div class="aw-bill-top">' + party + billMeta() + '</div>' + modeToggle + sheet + extra;
    }

    function docTotals() {
        var out = { taxable: 0, tax: 0, discount: 0, amount: 0 };
        (state.entry.items || []).forEach(function (item) {
            var t = lineTotals(item);
            out.taxable += t.taxable;
            out.tax += t.tax;
            out.discount += t.discount;
            out.amount += t.amount;
        });
        return out;
    }

    function noteForm(type, title) {
        var kind = type === 'credit_note' ? 'customer' : 'vendor';
        var e = state.entry;
        return billTabs(title) + '<div class="aw-bill-top">' +
            '<div class="aw-party-row"><div class="aw-party"><select data-f="subledger_id">' + partyOptions(kind) + '</select></div></div>' +
            billMeta() + '</div>' +
            '<div class="aw-bill-extra">' +
            field('Against Invoice', '<input data-f="against_invoice" value="' + esc(e.against_invoice) + '">') +
            field('Reason', '<input data-f="reason" value="' + esc(e.reason) + '">') +
            field('Taxable', '<input type="number" step="0.01" data-f="taxable_amount" value="' + esc(e.taxable_amount) + '">') +
            field('Tax amount', '<input type="number" step="0.01" data-f="tax_amount" value="' + esc(e.tax_amount) + '">') +
            field('GST %', '<input type="number" data-f="gst_rate" value="' + esc(e.gst_rate) + '">') +
            field('Narration', '<input data-f="narration" value="' + esc(e.narration) + '">') +
            '</div>';
    }

    function journalTable() {
        var rows = (state.entry.lines || []).map(function (row, i) {
            return '<tr><td><select data-j-acc="' + i + '">' + ledgerOptions('all') + '</select></td><td><input type="number" step="0.01" data-j-dr="' + i + '" value="' + esc(row.debit) + '"></td><td><input type="number" step="0.01" data-j-cr="' + i + '" value="' + esc(row.credit) + '"></td></tr>';
        }).join('');
        return '<table class="aw-table"><thead><tr><th>Particulars</th><th>Dr</th><th>Cr</th></tr></thead><tbody>' + rows + '</tbody></table>' +
            '<div class="aw-sheet-foot"><button class="aw-add-row" type="button" data-add-line>ADD ROW</button></div>' +
            '<div class="aw-bill-extra">' + field('Narration', '<input data-f="narration" value="' + esc(state.entry.narration) + '">') + '</div>';
    }

    function bindForm() {
        root.querySelectorAll('[data-f]').forEach(function (el) {
            var key = el.getAttribute('data-f');
            if (state.entry[key] && el.tagName === 'SELECT') {
                el.value = String(state.entry[key]);
            }
            el.addEventListener('change', function () {
                var k = el.getAttribute('data-f');
                state.entry[k] = el.value;
                if (k === 'subledger_id' && el.value === '__create__') { openMaster(state.type === 'receipt' || state.type === 'sales' || state.type === 'credit_note' ? 'customer' : 'vendor'); return; }
                if (k === 'subledger_id') {
                    var opt = el.options[el.selectedIndex];
                    state.entry.party_name = opt ? (opt.getAttribute('data-name') || opt.textContent) : '';
                    state.entry.subledger_id = Number(el.value) || 0;
                    var party = selectedParty(state.entry.subledger_id);
                    if (party && party.state && !state.entry.state_of_supply) {
                        state.entry.state_of_supply = party.state;
                        var st = root.querySelector('[data-f="state_of_supply"]');
                        if (st) st.value = party.state;
                    }
                    if (party && party.gstin && !state.entry.phone) {
                        var ph = root.querySelector('[data-f="phone"]');
                        if (ph && !ph.value) { ph.placeholder = party.gstin ? ('GSTIN ' + party.gstin) : 'Phone No.'; }
                    }
                }
                if (k === 'payment_type') {
                    state.entry.sale_mode = el.value === 'Cash' ? 'cash' : 'credit';
                }
                if (k === 'state_of_supply') {
                    previewSoon();
                }
            });
        });
        root.querySelectorAll('[data-party]').forEach(function (el) {
            var i = Number(el.getAttribute('data-party'));
            if (state.entry.particulars[i] && state.entry.particulars[i].subledger_id) {
                el.value = String(state.entry.particulars[i].subledger_id);
            }
            el.addEventListener('change', function () {
                if (el.value === '__create__') { openMaster(state.type === 'payment' ? 'vendor' : 'customer', i); return; }
                var opt = el.options[el.selectedIndex];
                state.entry.particulars[i].subledger_id = Number(el.value) || 0;
                state.entry.particulars[i].party_name = opt ? opt.getAttribute('data-name') : '';
                previewSoon();
            });
        });
        root.querySelectorAll('[data-amt]').forEach(function (el) {
            el.addEventListener('input', function () {
                state.entry.particulars[Number(el.getAttribute('data-amt'))].amount = el.value;
                previewSoon();
            });
        });
        root.querySelectorAll('[data-j-acc],[data-j-dr],[data-j-cr]').forEach(function (el) {
            el.addEventListener('change', syncJournal);
            el.addEventListener('input', syncJournal);
        });
        root.querySelectorAll('[data-item-name],[data-item-qty],[data-item-rate],[data-item-gst],[data-item-unit],[data-item-disc-pct],[data-item-disc-amt],[data-item-tax]').forEach(function (el) {
            el.addEventListener('input', syncItems);
            el.addEventListener('change', syncItems);
        });
        var addP = root.querySelector('[data-add-part]');
        if (addP) addP.onclick = function () { state.entry.particulars.push({ party_name: '', subledger_id: 0, amount: '' }); render(); };
        var addL = root.querySelector('[data-add-line]');
        if (addL) addL.onclick = function () { state.entry.lines.push({ account_id: 0, debit: '', credit: '' }); render(); };
        var addI = root.querySelector('[data-add-item]');
        if (addI) addI.onclick = function () { state.entry.items.push(emptyItem()); render(); };
        root.querySelectorAll('[data-del-item]').forEach(function (btn) {
            btn.onclick = function () {
                var i = Number(btn.getAttribute('data-del-item'));
                if ((state.entry.items || []).length <= 1) { state.entry.items = [emptyItem()]; }
                else { state.entry.items.splice(i, 1); }
                render();
            };
        });
        root.querySelectorAll('[data-inv-mode]').forEach(function (btn) {
            btn.onclick = function () { state.entry.invoice_mode = btn.getAttribute('data-inv-mode'); render(); };
        });
        root.querySelectorAll('[data-sale-mode]').forEach(function (btn) {
            btn.onclick = function () { state.entry.sale_mode = btn.getAttribute('data-sale-mode'); render(); };
        });
        var neu = root.querySelector('[data-aw-new]');
        if (neu) neu.onclick = function () { setType(state.type); };
        var prev = root.querySelector('[data-aw-preview]');
        if (prev) prev.onclick = previewNow;
        root.querySelectorAll('[data-aw-save]').forEach(function (btn) {
            btn.onclick = function () { saveEntry(btn.getAttribute('data-aw-save')); };
        });
        root.querySelectorAll('[data-bills]').forEach(function (btn) {
            btn.onclick = function () { loadBills(Number(btn.getAttribute('data-bills'))); };
        });
    }

    function syncJournal() {
        state.entry.lines.forEach(function (row, i) {
            var acc = root.querySelector('[data-j-acc="' + i + '"]');
            var dr = root.querySelector('[data-j-dr="' + i + '"]');
            var cr = root.querySelector('[data-j-cr="' + i + '"]');
            row.account_id = acc ? Number(acc.value) : 0;
            row.debit = dr ? dr.value : '';
            row.credit = cr ? cr.value : '';
        });
        previewSoon();
    }
    function syncItems() {
        var taxable = 0;
        var taxAmt = 0;
        var gstRate = 0;
        var intra = true;
        state.entry.items.forEach(function (item, i) {
            var name = root.querySelector('[data-item-name="' + i + '"]');
            var qty = root.querySelector('[data-item-qty="' + i + '"]');
            var rate = root.querySelector('[data-item-rate="' + i + '"]');
            var unit = root.querySelector('[data-item-unit="' + i + '"]');
            var dp = root.querySelector('[data-item-disc-pct="' + i + '"]');
            var da = root.querySelector('[data-item-disc-amt="' + i + '"]');
            var tax = root.querySelector('[data-item-tax="' + i + '"]');
            item.name = name ? name.value : '';
            item.qty = qty ? Number(qty.value) : 0;
            item.rate = rate ? Number(rate.value) : 0;
            item.unit = unit ? unit.value : 'NONE';
            item.discount_pct = dp ? dp.value : '';
            item.discount_amt = da ? da.value : '';
            item.tax_code = tax ? tax.value : '';
            var tot = lineTotals(item);
            item.gst = tot.rate;
            item.amount = tot.taxable;
            taxable += tot.taxable;
            taxAmt += tot.tax;
            if (tot.rate > 0) { gstRate = tot.rate; intra = tot.intra; }
        });
        state.entry.taxable_amount = taxable;
        state.entry.tax_amount = Math.round(taxAmt * 100) / 100;
        if (gstRate) { state.entry.gst_rate = gstRate; }
        state.entry.intra_state = intra;
        var t = root.querySelector('[data-f="taxable_amount"]');
        var x = root.querySelector('[data-f="tax_amount"]');
        if (t) t.value = state.entry.taxable_amount;
        if (x) x.value = state.entry.tax_amount;
        state.entry.items.forEach(function (item, i) {
            var tot = lineTotals(item);
            var taxBox = root.querySelector('[data-item-tax-amt="' + i + '"]');
            var amtBox = root.querySelector('[data-item-amount="' + i + '"]');
            if (taxBox) taxBox.value = money(tot.tax);
            if (amtBox) amtBox.textContent = money(tot.amount);
        });
        var foot = root.querySelector('[data-doc-totals]');
        if (foot) {
            var sums = docTotals();
            foot.innerHTML = '<span>TOTAL <b>' + money(sums.taxable) + '</b></span><span>' + money(sums.discount) + '</span><span>' + money(sums.tax) + '</span><span><b>' + money(sums.amount) + '</b></span>';
        }
    }

    function previewSoon() {}
    function payload() {
        var p = JSON.parse(JSON.stringify(state.entry));
        p.voucher_type = state.type;
        p.company_id = state.company.company_id;
        if ((state.type === 'purchase' || state.type === 'sales') && (!p.taxable_amount || Number(p.taxable_amount) <= 0)) {
            p.taxable_amount = (p.items || []).reduce(function (s, it) { return s + Number(lineTotals(it).taxable || 0); }, 0);
        }
        if ((state.type === 'purchase' || state.type === 'sales') && (!p.tax_amount || Number(p.tax_amount) <= 0)) {
            p.tax_amount = (p.items || []).reduce(function (s, it) { return s + Number(lineTotals(it).tax || 0); }, 0);
        }
        return p;
    }
    function previewNow() {
        post('preview', payload()).then(function (res) {
            var html = '<h3>Accounting View</h3>';
            if (!res.success) {
                html += '<p>' + esc(res.message || 'Cannot post yet') + '</p>';
            } else {
                var rows = ((res.data && res.data.accounting_view) || res.accounting_view || []);
                var totals = (res.data && res.data.totals) || res.totals || {};
                html += '<div class="aw-view">' + rows.map(function (r) {
                    return '<div><span>' + esc(r.side) + '  ' + esc(r.account_name) + '</span><span>₹' + money(r.amount) + '</span></div>';
                }).join('') + '<div><span>Difference</span><span>₹' + money(totals.difference || 0) + '</span></div></div>';
            }
            openOverlay('view', html);
        }).catch(function (err) { toast(err.message || 'Preview failed'); });
    }
    function saveEntry(status) {
        var body = payload();
        body.status = status;
        post('save', body).then(function (res) {
            if (!res.success) { toast(res.message || 'Save failed'); return; }
            var data = res.data || res;
            toast((data.message || res.message || 'Saved') + (data.voucher_no ? ' · ' + data.voucher_no : ''));
            if (data.voucher_id) { state.currentVoucherId = Number(data.voucher_id); }
            if (status === 'posted' || status === 'pending_approval') { setView('register'); }
            if (status === 'posted') { setType(state.type); }
        }).catch(function (err) { toast(err.message || 'Save failed'); });
    }

    function loadBills(index) {
        var row = state.entry.particulars[index] || {};
        var kind = state.type === 'receipt' ? 'receivable' : 'payable';
        get('bills', 'party=' + encodeURIComponent(row.party_name || '') + '&kind=' + kind).then(function (res) {
            var bills = (res.data && res.data.bills) || [];
            if (!bills.length) { toast('No outstanding bills for this party.'); return; }
            var html = '<h3>Bill-wise details</h3><table class="aw-table"><thead><tr><th>Bill</th><th>Outstanding</th><th>Allocate</th></tr></thead><tbody>';
            bills.forEach(function (b) {
                html += '<tr><td>' + esc(b.bill_no) + '</td><td>₹' + money(b.outstanding) + '</td><td><input type="number" step="0.01" data-alloc-id="' + b.id + '" data-alloc-type="' + esc(b.bill_reference_type) + '" data-alloc-no="' + esc(b.bill_no) + '"></td></tr>';
            });
            html += '</tbody></table><button class="aw-primary" type="button" data-apply-alloc>Apply</button>';
            openOverlay('master', html);
            qs('[data-apply-alloc]').onclick = function () {
                var allocs = [];
                root.querySelectorAll('[data-alloc-id]').forEach(function (inp) {
                    var amt = Number(inp.value || 0);
                    if (amt > 0) {
                        allocs.push({ id: Number(inp.getAttribute('data-alloc-id')), bill_reference_type: inp.getAttribute('data-alloc-type'), bill_no: inp.getAttribute('data-alloc-no'), allocated: amt });
                    }
                });
                state.entry.particulars[index].allocations = allocs;
                closeOverlays();
                toast('Bill allocation captured.');
            };
        });
    }

    function loadDayBook() {
        get('daybook', 'date=' + encodeURIComponent(state.entry.voucher_date || isoToday())).then(function (res) {
            var data = res.data || {};
            var rows = data.rows || [];
            qs('[data-aw-daybook-host]').innerHTML = '<div class="aw-head"><h2>Day Book</h2><div class="aw-actions"><button class="aw-btn" type="button" data-aw-day-export>Export CSV</button></div><input type="date" data-aw-day-date value="' + esc(data.date || isoToday()) + '"></div>' +
                '<table class="aw-table"><thead><tr><th>Voucher</th><th>Type</th><th>Particulars</th><th>Debit</th><th>Credit</th><th>Status</th></tr></thead><tbody>' +
                (rows.length ? rows.map(function (r) {
                    return '<tr data-open-voucher="' + r.id + '"><td>' + esc(r.voucher_no) + '</td><td>' + esc(r.voucher_type) + '</td><td>' + esc(r.particulars) + '</td><td>₹' + money(r.debit) + '</td><td>₹' + money(r.credit) + '</td><td>' + esc(r.status) + '</td></tr>';
                }).join('') : '<tr><td colspan="6">No vouchers on this date.</td></tr>') + '</tbody></table>';
            var d = qs('[data-aw-day-date]');
            if (d) d.onchange = function () { state.entry.voucher_date = d.value; loadDayBook(); };
            var exp = qs('[data-aw-day-export]');
            if (exp) exp.onclick = function () {
                var csv = 'Voucher,Type,Particulars,Debit,Credit,Status\n' + rows.map(function (r) {
                    return [r.voucher_no, r.voucher_type, r.particulars, r.debit, r.credit, r.status].map(function (v) { return '"' + String(v || '').replace(/"/g, '""') + '"'; }).join(',');
                }).join('\n');
                var blob = new Blob([csv], { type: 'text/csv' });
                var a = document.createElement('a');
                a.href = URL.createObjectURL(blob);
                a.download = 'day-book.csv';
                a.click();
            };
            bindVoucherRows();
        });
    }
    function statusClass(status) {
        return 'aw-status ' + String(status || 'draft').toLowerCase();
    }
    function loadRegister() {
        var extra = 'status=' + encodeURIComponent(state.registerStatus || 'all') + '&q=' + encodeURIComponent(state.registerQuery || '');
        get('register', extra).then(function (res) {
            var rows = (res.data && res.data.rows) || [];
            var host = qs('[data-aw-register-host]');
            if (!host) { return; }
            var filters = ['all', 'draft', 'pending_approval', 'approved', 'posted', 'reversed', 'rejected'];
            host.innerHTML = '<div class="aw-head"><h2>Voucher Register</h2><div class="aw-actions"><button class="aw-btn" type="button" data-aw-export="register">Export CSV</button></div></div>' +
                '<div class="aw-filters"><input type="search" data-aw-reg-q placeholder="Search ABC, PV-0021, 50000" value="' + esc(state.registerQuery || '') + '">' +
                filters.map(function (s) {
                    return '<button class="aw-btn' + (state.registerStatus === s ? ' is-active' : '') + '" type="button" data-aw-reg-status="' + s + '">' + esc(s.replace(/_/g, ' ')) + '</button>';
                }).join('') + '</div>' +
                '<table class="aw-table"><thead><tr><th>Voucher</th><th>Date</th><th>Type</th><th>Particular</th><th>Amount</th><th>Status</th><th></th></tr></thead><tbody>' +
                (rows.length ? rows.map(function (r) {
                    return '<tr data-open-voucher="' + r.id + '"><td>' + esc(r.voucher_no) + '</td><td>' + esc(r.voucher_date) + '</td><td>' + esc(r.voucher_type) + '</td><td>' + esc(r.particulars) + '</td><td>₹' + money(r.amount) + '</td><td><span class="' + statusClass(r.status) + '">' + esc(r.status) + '</span></td><td><button class="aw-btn" type="button" data-print-id="' + r.id + '">Print</button></td></tr>';
                }).join('') : '<tr><td colspan="7">No vouchers found.</td></tr>') + '</tbody></table>';
            var q = host.querySelector('[data-aw-reg-q]');
            if (q) q.onchange = function () { state.registerQuery = q.value; loadRegister(); };
            host.querySelectorAll('[data-aw-reg-status]').forEach(function (btn) {
                btn.onclick = function () { state.registerStatus = btn.getAttribute('data-aw-reg-status'); loadRegister(); };
            });
            host.querySelectorAll('[data-print-id]').forEach(function (btn) {
                btn.onclick = function (ev) { ev.stopPropagation(); openPrint(Number(btn.getAttribute('data-print-id'))); };
            });
            var exp = host.querySelector('[data-aw-export="register"]');
            if (exp) exp.onclick = function () { window.open(url('register', extra + '&format=csv' + (authQuery() ? '&' + authQuery() : '')), '_blank'); };
            bindVoucherRows();
        });
    }
    function loadApprovals() {
        get('approvals').then(function (res) {
            var rows = (res.data && res.data.rows) || [];
            var host = qs('[data-aw-approvals-host]');
            if (!host) { return; }
            if (!rows.length) {
                host.innerHTML = '<div class="aw-head"><h2>Pending Voucher Approvals</h2></div><p class="aw-hint">No vouchers waiting for approval.</p>';
                return;
            }
            host.innerHTML = '<div class="aw-head"><h2>Pending Voucher Approvals</h2></div>' + rows.map(function (r) {
                return '<article class="aw-approval-card" data-open-voucher="' + r.id + '"><h3>' + esc(r.voucher_no) + ' · ' + esc(r.voucher_type) + '</h3>' +
                    '<div>' + esc(r.particulars) + '</div><div><b>₹' + money(r.amount) + '</b> · ' + esc(r.created_at) + '</div>' +
                    '<div class="aw-muted">Source: ' + esc(r.source_module || 'Accounting') + (r.reference_no ? ' · ' + esc(r.reference_no) : '') + '</div>' +
                    '<div class="aw-approval-actions">' +
                    '<button class="aw-btn" type="button" data-view-id="' + r.id + '">View Voucher</button>' +
                    '<button class="aw-btn" type="button" data-reject-id="' + r.id + '">Reject</button>' +
                    '<button class="aw-primary" type="button" data-approve-id="' + r.id + '">Approve</button>' +
                    '</div></article>';
            }).join('');
            host.querySelectorAll('[data-view-id]').forEach(function (btn) {
                btn.onclick = function () { openVoucher(Number(btn.getAttribute('data-view-id'))); };
            });
            host.querySelectorAll('[data-approve-id]').forEach(function (btn) {
                btn.onclick = function () { approveVoucher(Number(btn.getAttribute('data-approve-id')), false); };
            });
            host.querySelectorAll('[data-reject-id]').forEach(function (btn) {
                btn.onclick = function () { rejectVoucher(Number(btn.getAttribute('data-reject-id'))); };
            });
        });
    }
    function bindVoucherRows() {
        root.querySelectorAll('[data-open-voucher]').forEach(function (tr) {
            tr.onclick = function () { openVoucher(Number(tr.getAttribute('data-open-voucher'))); };
        });
    }
    function openVoucher(id) {
        if (!id) { return; }
        state.currentVoucherId = id;
        fetch((root.getAttribute('data-voucher-show') || '') + '/' + id + (authQuery() ? '?' + authQuery() : ''), {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            credentials: 'same-origin'
        }).then(json).then(function (res) {
            var v = res.data || {};
            var printUrl = (root.getAttribute('data-print') || '') + '/' + id + (authQuery() ? '?' + authQuery() : '');
            var status = String(v.status || '');
            var html = '<div class="aw-doc">' +
                '<div class="aw-doc-toolbar"><div><h3>' + esc(v.voucher_no || 'Voucher') + ' · ' + esc(v.voucher_type || '') + '</h3>' +
                '<p class="' + statusClass(status) + '" style="margin:6px 0 0;">' + esc(status) + '</p></div>' +
                '<div class="aw-approval-actions" style="margin:0;">' +
                '<button class="aw-btn" type="button" data-do-print>Print</button>' +
                (status === 'pending_approval' || status === 'draft' ? '<button class="aw-primary" type="button" data-do-approve>Approve</button><button class="aw-btn" type="button" data-do-reject>Reject</button>' : '') +
                (status === 'approved' ? '<button class="aw-primary" type="button" data-do-post>Post</button>' : '') +
                '<button class="aw-btn" type="button" data-do-close>Close</button>' +
                '</div></div>' +
                '<iframe class="aw-doc-frame" title="Voucher print layout" src="' + printUrl + '"></iframe>' +
                '</div>';
            openOverlay('view', html);
            var ov = qs('[data-aw-overlay="view"]');
            if (ov) { ov.classList.add('is-document'); }
            var p = qs('[data-do-print]'); if (p) p.onclick = function () { openPrint(id); };
            var a = qs('[data-do-approve]'); if (a) a.onclick = function () { approveVoucher(id, true); };
            var r = qs('[data-do-reject]'); if (r) r.onclick = function () { rejectVoucher(id); };
            var po = qs('[data-do-post]'); if (po) po.onclick = function () { postVoucher(id); };
            var c = qs('[data-do-close]'); if (c) c.onclick = function () { closeOverlays(); };
        }).catch(function (err) { toast(err.message || 'Unable to open voucher'); });
    }
    function voucherAction(pathKey, id, body) {
        return fetch((root.getAttribute('data-' + pathKey) || '') + '/' + id + (authQuery() ? '?' + authQuery() : ''), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(body || {})
        }).then(json);
    }
    function approveVoucher(id, alsoPost) {
        voucherAction('approve', id, { also_post: !!alsoPost }).then(function (res) {
            toast(res.message || 'Approved');
            closeOverlays();
            render();
        }).catch(function (err) { toast(err.message || 'Approve failed'); });
    }
    function rejectVoucher(id) {
        var ask = (window.ErpDialog && typeof window.ErpDialog.prompt === 'function')
            ? window.ErpDialog.prompt('Rejection reason', '')
            : Promise.resolve(window.prompt('Rejection reason', ''));
        ask.then(function (value) {
            if (value === null || value === undefined) { return null; }
            return voucherAction('reject', id, { note: String(value || '') });
        }).then(function (res) {
            if (!res) { return; }
            toast(res.message || 'Rejected');
            closeOverlays();
            render();
        }).catch(function (err) { toast(err.message || 'Reject failed'); });
    }
    function postVoucher(id) {
        voucherAction('post', id, {}).then(function (res) {
            toast(res.message || 'Posted');
            closeOverlays();
            setView('register');
        }).catch(function (err) { toast(err.message || 'Post failed'); });
    }
    function openPrint(id) {
        state.currentVoucherId = id || state.currentVoucherId;
        get('templates', 'type=' + encodeURIComponent(state.type || 'sales')).then(function (res) {
            var data = res.data || {};
            var catalog = data.catalog || [];
            var rows = data.rows || [];
            var config = data.config || {};
            var html = '<h3>Print Voucher</h3><p class="aw-hint">Choose a print theme. Change the default anytime from Settings → Print.</p><div class="aw-print-themes">';
            catalog.forEach(function (theme) {
                var active = (config.theme || '') === theme.key ? ' is-active' : '';
                html += '<button class="aw-print-theme' + active + '" type="button" data-theme="' + esc(theme.key) + '"><div class="aw-print-thumb"></div><small>' + esc(theme.name) + '</small></button>';
            });
            html += '</div>';
            if (rows.length) {
                html += '<p class="aw-hint">Saved templates</p>';
                rows.forEach(function (t) {
                    html += '<button class="aw-key" type="button" data-tpl="' + t.id + '"><b>' + esc(t.template_name) + '</b><span>' + esc(t.voucher_type) + ' · v' + esc(t.version || 1) + '</span></button>';
                });
            }
            openOverlay('print', html);
            function printWith(tid, theme) {
                var printUrl = (root.getAttribute('data-print') || '') + '/' + state.currentVoucherId + '?template_id=' + encodeURIComponent(tid || 0);
                if (theme) { printUrl += '&theme=' + encodeURIComponent(theme); }
                if (authQuery()) { printUrl += '&' + authQuery(); }
                window.open(printUrl, '_blank');
                closeOverlays();
            }
            root.querySelectorAll('[data-theme]').forEach(function (btn) {
                btn.onclick = function () { printWith(data.saved && data.saved.id ? data.saved.id : 0, btn.getAttribute('data-theme')); };
            });
            root.querySelectorAll('[data-tpl]').forEach(function (btn) {
                btn.onclick = function () { printWith(btn.getAttribute('data-tpl'), ''); };
            });
        }).catch(function () {
            var printUrl = (root.getAttribute('data-print') || '') + '/' + state.currentVoucherId + (authQuery() ? '?' + authQuery() : '');
            window.open(printUrl, '_blank');
        });
    }
    function loadCoa() {
        get('chart').then(function (res) {
            var data = res.data || {};
            var ledgers = data.ledgers || [];
            var groups = data.groups || [];
            qs('[data-aw-coa-host]').innerHTML = '<div class="aw-head"><h2>Chart of Accounts</h2><div class="aw-actions"><button class="aw-btn" type="button" data-aw-create="group">Create Group</button><button class="aw-primary" type="button" data-aw-create="ledger">Create Ledger</button></div></div>' +
                '<p class="aw-hint">Groups ' + (data.counts && data.counts.groups || groups.length) + ' · Ledgers ' + ledgers.length + ' · Sub-ledgers ' + ((data.subledgers || []).length) + '</p>' +
                '<table class="aw-table"><thead><tr><th>Name</th><th>Under</th><th>Opening</th></tr></thead><tbody>' +
                ledgers.map(function (r) {
                    return '<tr data-open-ledger="' + r.id + '"><td>' + esc(r.account_name) + '</td><td>' + esc(r.under) + '</td><td>' + (r.opening ? ('₹' + money(r.opening) + ' ' + r.opening_side) : '-') + '</td></tr>';
                }).join('') + '</tbody></table>';
            var g = qs('[data-aw-create="group"]');
            var l = qs('[data-aw-create="ledger"]');
            if (g) g.onclick = function () { openMaster('group'); };
            if (l) l.onclick = function () { openMaster('ledger'); };
            root.querySelectorAll('[data-open-ledger]').forEach(function (tr) {
                tr.onclick = function () { openLedger(Number(tr.getAttribute('data-open-ledger'))); };
            });
        });
    }
    function loadBillsView() {
        get('bills', 'kind=' + (state.billsKind || 'payable')).then(function (res) {
            var bills = (res.data && res.data.bills) || [];
            var title = (state.billsKind === 'receivable') ? 'Bills Receivable' : 'Bills Payable';
            qs('[data-aw-bills-host]').innerHTML = '<h2>' + esc(title) + '</h2><table class="aw-table"><thead><tr><th>Party</th><th>Bill</th><th>Due</th><th>Outstanding</th></tr></thead><tbody>' +
                (bills.length ? bills.map(function (b) {
                    return '<tr><td>' + esc(b.party_name) + '</td><td>' + esc(b.bill_no) + '</td><td>' + esc(b.due_date) + '</td><td>₹' + money(b.outstanding) + '</td></tr>';
                }).join('') : '<tr><td colspan="4">No open bills.</td></tr>') + '</tbody></table>';
        });
    }
    function loadLedgerPicker() {
        var host = qs('[data-aw-ledger-host]');
        if (!host) { return; }
        var rows = state.ledgers || [];
        var parties = state.subledgers || [];
        host.innerHTML = '<div class="aw-head"><h2>Ledger Vouchers</h2></div><p class="aw-hint">Select a ledger or party. Groups are not voucher accounts.</p>' +
            '<table class="aw-table"><thead><tr><th>Name</th><th>Under</th></tr></thead><tbody>' +
            rows.map(function (r) {
                return '<tr data-open-ledger="' + r.id + '"><td>' + esc(r.account_name) + '</td><td>' + esc(r.under || r.parent_account || '') + '</td></tr>';
            }).join('') +
            parties.map(function (r) {
                return '<tr data-open-ledger="' + (r.control_account_id || r.id) + '"><td>' + esc(r.subledger_name || r.name) + '</td><td>' + esc(r.control_account_name || 'Party') + '</td></tr>';
            }).join('') + '</tbody></table>';
        host.querySelectorAll('[data-open-ledger]').forEach(function (tr) {
            tr.onclick = function () { openLedger(Number(tr.getAttribute('data-open-ledger'))); };
        });
    }
    function openLedger(id) {
        setView('ledger');
        get('ledger', 'account_id=' + id).then(function (res) {
            var data = res.data || {};
            qs('[data-aw-ledger-host]').innerHTML = '<div class="aw-head"><h2>' + esc(data.account_name || 'Ledger') + '</h2></div>' +
                '<table class="aw-table"><thead><tr><th>Date</th><th>Voucher</th><th>Debit</th><th>Credit</th><th>Balance</th></tr></thead><tbody>' +
                (data.rows || []).map(function (r) {
                    return '<tr><td>' + esc(r.date) + '</td><td>' + esc(r.voucher_no) + '</td><td>₹' + money(r.debit) + '</td><td>₹' + money(r.credit) + '</td><td>₹' + money(r.balance) + ' ' + esc(r.balance_side) + '</td></tr>';
                }).join('') + '</tbody></table><p>Closing ₹' + money(data.closing) + ' ' + esc(data.closing_side) + '</p>';
        });
    }

    function openMaster(kind, particularIndex) {
        var html = '<h3>Create ' + (kind === 'group' ? 'Group' : (kind === 'ledger' ? 'Ledger' : 'Party')) + '</h3>';
        var groupOpts = (state.groups || []).map(function (g) { return '<option value="' + esc(g.group_name) + '">' + esc(g.group_name) + (g.under ? (' — ' + esc(g.under)) : '') + '</option>'; }).join('');
        if (kind === 'group') {
            html += field('Name', '<input data-m="name">') + field('Alias', '<input data-m="alias">') + field('Under', '<select data-m="under"><option value="">Primary</option>' + groupOpts + '</select>');
        } else if (kind === 'ledger') {
            html += field('Name', '<input data-m="name">') + field('Alias', '<input data-m="alias">') + field('Under', '<select data-m="under" data-m-under>' + groupOpts + '</select>') + field('Opening', '<input type="number" step="0.01" data-m="opening_balance">') + field('Dr/Cr', '<select data-m="opening_side"><option value="debit">Dr</option><option value="credit">Cr</option></select>') + '<div data-m-extra></div>';
        } else {
            var defaultUnder = kind === 'customer' ? 'Sundry Debtors' : 'Sundry Creditors';
            html += field('Name', '<input data-m="name">') + field('Under', '<select data-m="under"><option>' + defaultUnder + '</option>' + groupOpts + '</select>') + field('GSTIN', '<input data-m="gstin">') + field('PAN', '<input data-m="pan">') + field('State', '<input data-m="state">') + field('Credit days', '<input type="number" data-m="credit_days" value="30">');
        }
        html += '<div class="aw-actions" style="margin-top:12px"><button class="aw-primary" type="button" data-m-save>Create &amp; Select</button></div>';
        openOverlay('master', html);
        var under = qs('[data-m-under]');
        if (under) {
            under.onchange = function () { renderLedgerExtras(under.value); };
            renderLedgerExtras(under.value);
        }
        qs('[data-m-save]').onclick = function () {
            var body = {};
            root.querySelectorAll('[data-m]').forEach(function (inp) { body[inp.getAttribute('data-m')] = inp.value; });
            if (kind === 'customer' || kind === 'vendor') {
                body.subledger_type = kind;
            }
            var key = kind === 'group' ? 'create-group' : (kind === 'ledger' ? 'create-ledger' : 'create-subledger');
            post(key, body).then(function (res) {
                if (!res.success) { toast(res.message || 'Create failed'); return; }
                toast(res.message || 'Created');
                closeOverlays();
                return get('bootstrap').then(function (boot) {
                    applyBoot(boot.data || boot);
                    if (kind !== 'group' && kind !== 'ledger') {
                        var row = (res.data && res.data.row) || {};
                        if (typeof particularIndex === 'number' && state.entry.particulars[particularIndex]) {
                            state.entry.particulars[particularIndex].subledger_id = row.id;
                            state.entry.particulars[particularIndex].party_name = row.subledger_name || body.name;
                        } else {
                            state.entry.subledger_id = row.id;
                            state.entry.party_name = row.subledger_name || body.name;
                        }
                    }
                    render();
                });
            });
        };
    }

    function renderLedgerExtras(under) {
        var box = qs('[data-m-extra]');
        if (!box) { return; }
        var u = String(under || '').toLowerCase();
        var html = '';
        if (u.indexOf('bank') !== -1) {
            html = field('Bank Name', '<input data-m="bank_name">') + field('Account Number', '<input data-m="account_number">') + field('IFSC', '<input data-m="ifsc">') + field('Branch', '<input data-m="bank_branch">') + field('Account Holder', '<input data-m="account_holder">');
        } else if (u.indexOf('debtor') !== -1 || u.indexOf('creditor') !== -1) {
            html = field('GSTIN', '<input data-m="gstin">') + field('PAN', '<input data-m="pan">') + field('Address', '<input data-m="address">') + field('State', '<input data-m="state">') + field('Credit days', '<input type="number" data-m="credit_days" value="30">');
        } else if (u.indexOf('duties') !== -1 || u.indexOf('tax') !== -1) {
            html = field('Tax Type', '<input data-m="tax_type" placeholder="GST">') + field('GST Component', '<select data-m="gst_component"><option>CGST</option><option>SGST</option><option>IGST</option></select>') + field('Rate', '<input type="number" step="0.01" data-m="tax_rate">') + field('Input/Output', '<select data-m="tax_direction"><option value="input">Input</option><option value="output">Output</option></select>');
        }
        box.innerHTML = html;
    }

    function openOverlay(name, html) {
        var ov = qs('[data-aw-overlay="' + name + '"]');
        if (!ov) { return; }
        var panel = ov.querySelector('.aw-drawer');
        if (html && panel) { panel.innerHTML = html; }
        root.querySelectorAll('.aw-overlay').forEach(function (el) {
            el.classList.remove('is-open');
            el.classList.remove('is-document');
        });
        ov.classList.add('is-open');
        if (name === 'view') { ov.classList.add('is-document'); }
    }
    function closeOverlays() {
        root.querySelectorAll('.aw-overlay').forEach(function (el) {
            el.classList.remove('is-open');
            el.classList.remove('is-document');
        });
    }

    function renderSearch(q) {
        get('search', 'q=' + encodeURIComponent(q)).then(function (res) {
            var data = res.data || {};
            var html = '<h3>Search</h3>';
            ['masters', 'transactions', 'reports'].forEach(function (k) {
                html += '<p class="aw-hint">' + k.toUpperCase() + '</p>';
                (data[k] || []).forEach(function (row) {
                    html += '<div class="aw-key" data-go=\'' + esc(JSON.stringify(row)) + '\'><b>' + esc(row.label) + '</b><span>' + esc(row.meta) + '</span></div>';
                });
            });
            openOverlay('search', html);
            qs('[data-aw-overlay="search"]').querySelectorAll('[data-go]').forEach(function (el) {
                el.onclick = function () { handleGo(JSON.parse(el.getAttribute('data-go'))); };
            });
        });
    }
    function renderGoto() {
        var html = '<h3>Go To</h3>';
        (state.goto || []).forEach(function (g) {
            html += '<p class="aw-hint">' + esc(g.group) + '</p>';
            (g.items || []).forEach(function (it) {
                html += '<button class="aw-key" type="button" data-goto-key="' + esc(it.key) + '" data-goto-route="' + esc(it.route || '') + '"><b>' + esc(it.label) + '</b></button>';
            });
        });
        openOverlay('goto', html);
        qs('[data-aw-overlay="goto"]').querySelectorAll('[data-goto-key]').forEach(function (btn) {
            btn.onclick = function () { handleGoto(btn.getAttribute('data-goto-key'), btn.getAttribute('data-goto-route')); };
        });
    }
    function renderTypeChooser() {
        var html = '<h3>Change Voucher Type</h3><p class="aw-hint">Accounting</p>';
        (state.types || []).forEach(function (t) {
            html += '<button class="aw-key' + (state.type === t.key ? ' is-active' : '') + '" type="button" data-aw-type="' + esc(t.key) + '"><b>' + esc(t.title) + '</b><span>' + esc(t.shortcut || 'Click') + '</span></button>';
        });
        openOverlay('type', html);
    }
    function handleGoto(key, route) {
        closeOverlays();
        if (route) {
            var reports = root.getAttribute('data-reports') || '';
            window.location.href = (route === 'financial-reports' ? reports : (window.location.pathname.replace(/vouchers.*/, route))) + (authQuery() ? '?' + authQuery() : '');
            return;
        }
        if (key === 'daybook') { setView('daybook'); }
        if (key === 'register') { setView('register'); }
        if (key === 'approvals') { setView('approvals'); }
        if (key === 'coa' || key === 'master') { setView('coa'); }
        if (key === 'voucher') { setView('entry'); }
        if (key === 'ledger') { setView('ledger'); }
        if (key === 'bills_payable' || key === 'bills_receivable') {
            state.billsKind = key === 'bills_receivable' ? 'receivable' : 'payable';
            setView('bills');
        }
    }
    function handleGo(row) {
        closeOverlays();
        if (row.kind === 'ledger') { openLedger(row.id); }
        if (row.kind === 'subledger' && row.control_account_id) { openLedger(row.control_account_id); }
        if (row.kind === 'voucher') { setView('daybook'); }
        if (row.kind === 'report') { handleGoto(row.key); }
    }

    function applyBoot(data) {
        state.company = data;
        state.types = data.voucher_types || [];
        state.groups = data.groups || [];
        state.ledgers = data.ledgers || [];
        state.subledgers = data.subledgers || [];
        state.goto = data.goto || [];
        var c = qs('[data-aw-company]');
        var d = qs('[data-aw-date]');
        if (c) c.textContent = data.company_name || c.textContent;
        if (d) d.textContent = data.voucher_date || isoToday();
        state.entry.voucher_date = data.voucher_date || isoToday();
    }

    function render() {
        renderKeys();
        renderStage();
    }

    root.addEventListener('click', function (ev) {
        var viewBtn = ev.target.closest('[data-aw-view]');
        if (viewBtn) { setView(viewBtn.getAttribute('data-aw-view')); return; }
        if (ev.target.closest('[data-aw-print]')) { openPrint(state.currentVoucherId); return; }
        if (ev.target.closest('[data-aw-export]')) { setView('register'); return; }
        var typeBtn = ev.target.closest('[data-aw-type]');
        if (typeBtn) { setType(typeBtn.getAttribute('data-aw-type')); return; }
        var open = ev.target.closest('[data-aw-open]');
        if (open) {
            var what = open.getAttribute('data-aw-open');
            if (what === 'goto') renderGoto();
            if (what === 'daybook') { setView('daybook'); }
            if (what === 'coa') { setView('coa'); }
            if (what === 'type') renderTypeChooser();
        }
        if (ev.target.classList.contains('aw-overlay')) { closeOverlays(); }
    });
    qs('[data-aw-search]').addEventListener('focus', function () { renderSearch(this.value || ''); });
    qs('[data-aw-search]').addEventListener('input', function () { renderSearch(this.value || ''); });

    document.addEventListener('keydown', function (ev) {
        if (!document.body.contains(root)) { return; }
        if (ev.key === 'Escape') { closeOverlays(); return; }
        if ((ev.ctrlKey || ev.metaKey) && ev.key.toLowerCase() === 'k') { ev.preventDefault(); qs('[data-aw-search]').focus(); renderSearch(qs('[data-aw-search]').value || ''); return; }
        if ((ev.ctrlKey || ev.metaKey) && ev.key === 'Enter') { ev.preventDefault(); saveEntry('posted'); return; }
        if (ev.altKey && ev.key.toLowerCase() === 'c') { ev.preventDefault(); openMaster(state.type === 'receipt' || state.type === 'sales' || state.type === 'credit_note' ? 'customer' : (state.type === 'journal' ? 'ledger' : 'vendor')); return; }
        var map = { F4: 'contra', F5: 'payment', F6: 'receipt', F7: 'journal', F8: 'sales', F9: 'purchase' };
        if (map[ev.key]) { ev.preventDefault(); setType(map[ev.key]); return; }
        if (ev.target && (ev.target.tagName === 'INPUT' || ev.target.tagName === 'SELECT' || ev.target.tagName === 'TEXTAREA') && !ev.altKey && !ev.ctrlKey) {
            var fields = Array.prototype.slice.call(root.querySelectorAll('input,select,textarea,button.aw-save,button.aw-primary'));
            var i = fields.indexOf(ev.target);
            if (ev.key === 'Enter' && ev.shiftKey && i > 0) { ev.preventDefault(); fields[i - 1].focus(); return; }
            if (ev.key === 'Enter' && i >= 0 && fields[i + 1]) { ev.preventDefault(); fields[i + 1].focus(); }
        }
    });

    get('bootstrap').then(function (res) {
        if (!res.success) { toast(res.message || 'Workspace failed to load'); return; }
        applyBoot(res.data || {});
        try {
            var raw = window.sessionStorage.getItem('financeOpenVoucher');
            if (raw) {
                var opened = JSON.parse(raw);
                window.sessionStorage.removeItem('financeOpenVoucher');
                if (opened && opened.voucherId) {
                    setView('register');
                    openVoucher(Number(opened.voucherId));
                    return;
                }
            }
        } catch (e) {}
        render();
    }).catch(function (err) { toast(err.message || 'Workspace failed to load'); });
})();
