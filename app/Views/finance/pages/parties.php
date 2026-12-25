<?php
$listUrl = site_url('finance/parties/list');
$showUrl = site_url('finance/parties/show');
$saveUrl = site_url('finance/parties/save');
$voucherUrl = site_url('finance/page/vouchers');
$authQuery = isset($finance_auth_query) ? (string) $finance_auth_query : '';
?>
<section class="finance-page parties-page" id="partiesWorkspace"
    data-list="<?= esc($listUrl); ?>"
    data-show="<?= esc($showUrl); ?>"
    data-save="<?= esc($saveUrl); ?>"
    data-vouchers="<?= esc($voucherUrl); ?>"
    data-auth="<?= esc($authQuery); ?>">
<style>
.parties-page{display:grid;grid-template-columns:280px minmax(0,1fr);min-height:calc(100vh - 120px);background:#fff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;color:#111827;}
.parties-page *{box-sizing:border-box;}
.pt-left{border-right:1px solid #e5e7eb;display:flex;flex-direction:column;min-height:100%;background:#fff;}
.pt-search{padding:12px;border-bottom:1px solid #eef2f7;}
.pt-search input{width:100%;min-height:36px;border:1px solid #e5e7eb;border-radius:8px;padding:8px 10px;font:inherit;}
.pt-list{overflow:auto;flex:1;}
.pt-row{display:flex;justify-content:space-between;gap:8px;padding:12px 14px;border-bottom:1px solid #f3f4f6;cursor:pointer;width:100%;background:#fff;border-left:0;border-right:0;border-top:0;text-align:left;font:inherit;}
.pt-row.is-active{background:#eff6ff;}
.pt-row b{display:block;font-size:14px;}
.pt-row span{color:#2563eb;font-weight:700;font-size:13px;white-space:nowrap;}
.pt-right{padding:16px 20px;min-width:0;background:#fff;}
.pt-head{display:flex;justify-content:space-between;gap:12px;align-items:flex-start;margin-bottom:16px;}
.pt-head h2{margin:0;font-size:22px;}
.pt-meta{color:#64748b;font-size:13px;line-height:1.5;margin-top:4px;}
.pt-actions{display:flex;gap:8px;}
.pt-btn,.pt-primary{min-height:36px;border-radius:8px;border:1px solid #e5e7eb;background:#fff;padding:0 12px;cursor:pointer;font:inherit;}
.pt-primary{background:#e11d48;color:#fff;border-color:#e11d48;font-weight:700;}
.pt-table{width:100%;border-collapse:collapse;font-size:13px;}
.pt-table th,.pt-table td{border-bottom:1px solid #eef2f7;padding:10px 8px;text-align:left;}
.pt-table th{color:#64748b;font-weight:700;}
.pt-table .num{text-align:right;}
.pt-empty{padding:24px;color:#64748b;}
.pt-hint{margin-top:16px;background:#ecfdf5;border-radius:10px;padding:12px 14px;color:#047857;font-size:13px;}
.pt-modal{position:fixed;inset:0;background:rgba(15,23,42,.45);display:none;align-items:flex-start;justify-content:center;padding:10vh 16px;z-index:40;}
.pt-modal.is-open{display:flex;}
.pt-drawer{background:#fff;width:min(460px,100%);border-radius:16px;padding:18px;}
.pt-drawer h3{margin:0 0 12px;}
.pt-field{display:block;margin:0 0 10px;font-size:12px;font-weight:700;color:#64748b;}
.pt-field input,.pt-field select,.pt-field textarea{width:100%;margin-top:4px;min-height:36px;border:1px solid #e5e7eb;border-radius:8px;padding:8px 10px;font:inherit;font-weight:500;color:#111;}
.pt-toast{position:fixed;right:18px;bottom:18px;background:#111827;color:#fff;padding:10px 14px;border-radius:10px;display:none;z-index:50;}
@media (max-width: 860px){ .parties-page{grid-template-columns:1fr;} .pt-left{max-height:280px;} }
</style>
<div class="pt-left">
    <div class="pt-search"><input type="search" data-pt-search placeholder="Search Party Name"></div>
    <div class="pt-list" data-pt-list><div class="pt-empty">Loading parties…</div></div>
</div>
<div class="pt-right">
    <div class="pt-head">
        <div>
            <h2 data-pt-name>Parties</h2>
            <div class="pt-meta" data-pt-meta>Select a party to see contact details and transactions.</div>
        </div>
        <div class="pt-actions">
            <button class="pt-primary" type="button" data-pt-add>+ Add Party</button>
        </div>
    </div>
    <h3 style="margin:0 0 8px;font-size:15px;">Transactions</h3>
    <table class="pt-table">
        <thead><tr><th>Type</th><th>Number</th><th>Date</th><th class="num">Total</th><th class="num">Balance</th></tr></thead>
        <tbody data-pt-txns><tr><td colspan="5" class="pt-empty">No transactions yet.</td></tr></tbody>
    </table>
    <div class="pt-hint">Search existing customers and vendors, or add a party to start billing.</div>
</div>
<div class="pt-modal" data-pt-modal>
    <div class="pt-drawer">
        <h3>Add Party</h3>
        <label class="pt-field">Party Name <input type="text" data-pt-field="party_name" required></label>
        <label class="pt-field">Type
            <select data-pt-field="party_type">
                <option value="customer">Customer</option>
                <option value="vendor">Vendor</option>
                <option value="both">Customer &amp; Vendor</option>
            </select>
        </label>
        <label class="pt-field">Phone <input type="text" data-pt-field="phone"></label>
        <label class="pt-field">Email <input type="email" data-pt-field="email"></label>
        <label class="pt-field">Billing Address <textarea data-pt-field="billing_address"></textarea></label>
        <label class="pt-field">Shipping Address <textarea data-pt-field="shipping_address"></textarea></label>
        <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:12px;">
            <button class="pt-btn" type="button" data-pt-cancel>Cancel</button>
            <button class="pt-primary" type="button" data-pt-save>Save</button>
        </div>
    </div>
</div>
<div class="pt-toast" data-pt-toast></div>
<script>
(function () {
    var root = document.getElementById('partiesWorkspace');
    if (!root || root.getAttribute('data-ready') === '1') { return; }
    root.setAttribute('data-ready', '1');
    var auth = root.getAttribute('data-auth') || '';
    var state = { rows: [], selected: 0 };
    function withAuth(url) { return auth ? (url + (url.indexOf('?') === -1 ? '?' : '&') + auth) : url; }
    function esc(v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function (s) { return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]); }); }
    function money(n) { return Number(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
    function toast(msg) {
        var el = root.querySelector('[data-pt-toast]');
        el.textContent = msg; el.style.display = 'block';
        setTimeout(function () { el.style.display = 'none'; }, 2800);
    }
    function req(url, options) {
        options = options || {};
        options.credentials = 'same-origin';
        options.headers = options.headers || {};
        options.headers['X-Requested-With'] = 'XMLHttpRequest';
        options.headers['Accept'] = 'application/json';
        if (options.body && !options.headers['Content-Type']) { options.headers['Content-Type'] = 'application/json'; }
        return fetch(withAuth(url), options).then(function (r) { return r.json(); });
    }
    function loadList(search) {
        var url = root.getAttribute('data-list') + (search ? ('?search=' + encodeURIComponent(search)) : '');
        return req(url).then(function (json) {
            state.rows = (json.data && json.data.rows) || [];
            renderList();
            if (state.rows.length && !state.selected) { selectParty(state.rows[0].id); }
            else if (state.selected) { selectParty(state.selected); }
        }).catch(function (err) {
            root.querySelector('[data-pt-list]').innerHTML = '<div class="pt-empty">' + esc(err.message || 'Unable to load parties.') + '</div>';
        });
    }
    function renderList() {
        var box = root.querySelector('[data-pt-list]');
        if (!state.rows.length) {
            box.innerHTML = '<div class="pt-empty">No parties yet. Add one to get started.</div>';
            return;
        }
        box.innerHTML = state.rows.map(function (row) {
            var active = Number(row.id) === Number(state.selected) ? ' is-active' : '';
            return '<button type="button" class="pt-row' + active + '" data-id="' + row.id + '"><b>' + esc(row.party_name) + '</b><span>₹ ' + money(row.current_balance) + '</span></button>';
        }).join('');
        box.querySelectorAll('[data-id]').forEach(function (btn) {
            btn.onclick = function () { selectParty(Number(btn.getAttribute('data-id'))); };
        });
    }
    function selectParty(id) {
        state.selected = id;
        renderList();
        req(root.getAttribute('data-show') + '/' + id).then(function (json) {
            var party = (json.data && json.data.party) || {};
            root.querySelector('[data-pt-name]').textContent = party.party_name || 'Party';
            var bits = [];
            if (party.phone) { bits.push('Phone Number ' + party.phone); }
            if (party.billing_address) { bits.push('Billing Address ' + party.billing_address); }
            if (party.email) { bits.push(party.email); }
            root.querySelector('[data-pt-meta]').textContent = bits.join(' · ') || (party.party_type || '');
            var txns = party.transactions || [];
            var body = root.querySelector('[data-pt-txns]');
            if (!txns.length) {
                body.innerHTML = '<tr><td colspan="5" class="pt-empty">No transactions yet.</td></tr>';
            } else {
                body.innerHTML = txns.map(function (t) {
                    return '<tr><td>' + esc(t.type) + '</td><td>' + esc(t.number) + '</td><td>' + esc(t.date) + '</td><td class="num">₹ ' + money(t.total) + '</td><td class="num">₹ ' + money(t.balance) + '</td></tr>';
                }).join('');
            }
        }).catch(function (err) { toast(err.message || 'Unable to load party'); });
    }
    function openModal(open) {
        root.querySelector('[data-pt-modal]').classList.toggle('is-open', !!open);
    }
    root.querySelector('[data-pt-add]').onclick = function () { openModal(true); };
    root.querySelector('[data-pt-cancel]').onclick = function () { openModal(false); };
    root.querySelector('[data-pt-save]').onclick = function () {
        var payload = {};
        root.querySelectorAll('[data-pt-field]').forEach(function (field) {
            payload[field.getAttribute('data-pt-field')] = field.value;
        });
        if (!payload.party_name) { toast('Party name is required.'); return; }
        req(root.getAttribute('data-save'), { method: 'POST', body: JSON.stringify(payload) }).then(function (json) {
            if (!json.success) { throw new Error(json.message || 'Save failed'); }
            openModal(false);
            toast(json.message || 'Party saved.');
            var id = json.data && (json.data.id || (json.data.party && json.data.party.id));
            loadList().then(function () { if (id) { selectParty(Number(id)); } });
        }).catch(function (err) { toast(err.message || 'Save failed'); });
    };
    var searchTimer = null;
    root.querySelector('[data-pt-search]').addEventListener('input', function (ev) {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () { loadList(ev.target.value); }, 220);
    });
    loadList();
}());
</script>
</section>
