<?php

$companies = isset($companies) && is_array($companies) ? $companies : array();
$companyCustomerCounts = isset($companyCustomerCounts) && is_array($companyCustomerCounts) ? $companyCustomerCounts : array();
$companyBrandLabels = isset($companyBrandLabels) && is_array($companyBrandLabels) ? $companyBrandLabels : array();

$authorization = isset($authorization) && is_array($authorization) ? $authorization : array();
$authorizationPermissions = isset($authorization['permissions']) && is_array($authorization['permissions'])
    ? $authorization['permissions']
    : array('__all__' => true);
$authorizationAll = !empty($authorization['compatibility_mode']) || !empty($authorizationPermissions['__all__']);
$canCompanyManage = $authorizationAll || !empty($authorizationPermissions['company.manage']);

$csCompanyJson = isset($csJsonEndpoint) ? (string) $csJsonEndpoint : '';
$error = session()->getFlashdata('customer_support_error');
$success = session()->getFlashdata('customer_support_success');
?>

<style>
.cs-company-page { padding: 8px 4px 24px; }
.cs-company-head { display: flex; justify-content: space-between; gap: 16px; align-items: flex-end; margin-bottom: 16px; }
.cs-company-head h1 { margin: 0; font-size: 28px; color: var(--cs-text); }
.cs-company-head p { margin: 6px 0 0; color: var(--cs-text-muted); }
.cs-company-card { background: var(--cs-surface); border: 1px solid #e4e9f2; border-radius: 16px; overflow: hidden; }
.cs-company-toolbar { display: flex; justify-content: space-between; gap: 12px; padding: 16px 18px; border-bottom: 1px solid #eef1f7; }
.cs-company-search { width: 320px; height: 39px; padding: 0 12px; border: 1px solid #dbe3ec; border-radius: 10px; background: #f8fafc; }
.cs-company-table { width: 100%; border-collapse: collapse; }
.cs-company-table th, .cs-company-table td { text-align: left; padding: 14px 16px; border-bottom: 1px solid #eef1f7; font-size: 14px; }
.cs-company-table th { color: var(--cs-text-muted); font-size: 12px; letter-spacing: .04em; text-transform: uppercase; }
.cs-company-name { font-weight: 700; color: var(--cs-text); }
.cs-muted { color: #94a3b8; }
.cs-badge { display: inline-block; padding: 4px 8px; border-radius: 999px; background: #ecfdf3; color: #166534; font-size: 12px; font-weight: 700; }
.cs-badge.inactive { background: #f1f5f9; color: #475569; }
.cs-btn, .cs-btn-secondary { height: 36px; padding: 0 12px; border-radius: 10px; border: 0; font-weight: 700; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; }
.cs-btn { background: var(--cs-brand); color: #fff; }
.cs-btn-secondary { background: #e2e8f0; color: var(--cs-text); }
.cs-company-form { display: none; padding: 16px 18px; border-bottom: 1px solid #eef1f7; background: #f8fafc; }
.cs-company-form.open { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
.cs-company-form label { display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px; }
.cs-company-form input, .cs-company-form select, .cs-company-form textarea { width: 100%; padding: 8px 10px; border: 1px solid #dbe3ec; border-radius: 8px; }
.cs-company-form .full { grid-column: 1 / -1; }
.cs-note { margin: 12px 18px; color: #b91c1c; }
.cs-ok { margin: 12px 18px; color: #166534; }
</style>

<div class="cs-company-page">
    <div class="cs-company-head">
        <div>
            <h1>Customer Companies</h1>
            <p>Companies in the current support brand.</p>
        </div>
        <?php if ($canCompanyManage): ?>
            <button class="cs-btn" type="button" id="csCompanyCreateToggle">New Company</button>
        <?php endif; ?>
    </div>

    <?php if ($error): ?><p class="cs-note"><?= esc($error) ?></p><?php endif; ?>
    <?php if ($success): ?><p class="cs-ok"><?= esc($success) ?></p><?php endif; ?>
    <p class="cs-note" id="csCompanyMessage" hidden></p>

    <div class="cs-company-card">
        <?php if ($canCompanyManage): ?>
            <form class="cs-company-form" id="csCompanyCreateForm">
                <?= csrf_field() ?>
                <div>
                    <label for="csNewCode">Code</label>
                    <input id="csNewCode" name="company_code" required>
                </div>
                <div>
                    <label for="csNewName">Name</label>
                    <input id="csNewName" name="name" required>
                </div>
                <div>
                    <label for="csNewEmail">Email</label>
                    <input id="csNewEmail" name="email" type="email">
                </div>
                <div>
                    <label for="csNewPhone">Phone</label>
                    <input id="csNewPhone" name="phone">
                </div>
                <div>
                    <label for="csNewWebsite">Website</label>
                    <input id="csNewWebsite" name="website">
                </div>
                <div>
                    <label for="csNewStatus">Status</label>
                    <select id="csNewStatus" name="status">
                        <option>Active</option>
                        <option>Inactive</option>
                    </select>
                </div>
                <div class="full">
                    <label for="csNewAddress">Address</label>
                    <textarea id="csNewAddress" name="address" rows="2"></textarea>
                </div>
                <div class="full">
                    <button class="cs-btn" type="submit">Create Company</button>
                </div>
            </form>
        <?php endif; ?>

        <div class="cs-company-toolbar" data-cs-filters="companies">
            <input class="cs-company-search" id="csCompanySearch" type="search" placeholder="Search by name or code">
            <div id="csCompanyCount"><?= $csCompanyJson !== '' ? '…' : (count($companies) . ' companies') ?></div>
        </div>

        <table class="cs-company-table" data-cs-module="companies">
            <thead>
                <tr>
                    <th data-cs-col="name">Company Name</th>
                    <th data-cs-col="code">Code</th>
                    <th data-cs-col="status">Status</th>
                    <th data-cs-col="brand">Factor Brand</th>
                    <th data-cs-col="factor-id">Factor Brand ID</th>
                    <th data-cs-col="link">Link</th>
                    <th data-cs-col="customers">Customer Count</th>
                    <th data-cs-col="tickets">Tickets</th>
                    <th data-cs-col="updated">Updated</th>
                    <th data-cs-lock="1">Actions</th>
                </tr>
            </thead>
            <tbody id="csCompanyRows">
                <?php if ($csCompanyJson !== ''): ?>
                    <tr><td colspan="10">Loading customer companies…</td></tr>
                <?php elseif (empty($companies)): ?>
                    <tr><td colspan="10" class="cs-muted">No customer companies yet.</td></tr>
                <?php else: foreach ($companies as $company): ?>
                    <?php
                    $companyId = (int) $company['id'];
                    $factorBrandId = isset($company['factor_brand_id']) ? (int) $company['factor_brand_id'] : 0;
                    $brandLabel = $factorBrandId > 0 && isset($companyBrandLabels[$factorBrandId])
                        ? $companyBrandLabels[$factorBrandId]
                        : 'Not linked';
                    $status = isset($company['status']) ? (string) $company['status'] : 'Active';
                    ?>
                    <tr data-search="<?= esc(strtolower((isset($company['name']) ? $company['name'] : '') . ' ' . (isset($company['company_code']) ? $company['company_code'] : ''))) ?>">
                        <td class="cs-company-name"><?= esc(isset($company['name']) ? $company['name'] : '') ?></td>
                        <td><?= esc(isset($company['company_code']) ? $company['company_code'] : '') ?></td>
                        <td><span class="cs-badge<?= strcasecmp($status, 'Active') === 0 ? '' : ' inactive' ?>"><?= esc($status) ?></span></td>
                        <td><?= esc($brandLabel) ?></td>
                        <td><?= $factorBrandId > 0 ? (int) $factorBrandId : '—' ?></td>
                        <td><?= $factorBrandId > 0 ? 'Linked' : 'Unlinked' ?></td>
                        <td><?= (int) (isset($companyCustomerCounts[$companyId]) ? $companyCustomerCounts[$companyId] : 0) ?></td>
                        <td><?= (int) (isset($companyTicketCounts[$companyId]) ? $companyTicketCounts[$companyId] : 0) ?></td>
                        <td><?= esc(isset($company['updated_at']) ? $company['updated_at'] : '') ?></td>
                        <td>
                            <a class="cs-btn-secondary" href="<?= esc(site_url('customer-support/customer-companies/view/' . $companyId)) ?>">View</a>
                            <?php if ($canCompanyManage): ?>
                                <a class="cs-btn-secondary" href="<?= esc(site_url('customer-support/customer-companies/view/' . $companyId)) ?>">Edit</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    var search = document.getElementById('csCompanySearch');
    var count = document.getElementById('csCompanyCount');
    if (search) {
        search.addEventListener('input', function () {
            var rows = document.querySelectorAll('#csCompanyRows tr[data-search]');
            var term = search.value.toLowerCase().trim();
            var visible = 0;
            rows.forEach(function (row) {
                var show = term === '' || row.getAttribute('data-search').indexOf(term) !== -1;
                row.style.display = show ? '' : 'none';
                if (show) visible++;
            });
            count.textContent = visible + (visible === 1 ? ' company' : ' companies');
        });
    }

    var toggle = document.getElementById('csCompanyCreateToggle');
    var form = document.getElementById('csCompanyCreateForm');
    var message = document.getElementById('csCompanyMessage');
    if (toggle && form) {
        toggle.addEventListener('click', function () {
            form.classList.toggle('open');
        });
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            fetch(<?= json_encode(site_url('customer-support/customer-companies/create')) ?>, {
                method: 'POST',
                body: new FormData(form),
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function (response) { return response.json(); }).then(function (result) {
                if (!result.success) throw new Error(result.message || 'Company could not be created.');
                window.location.reload();
            }).catch(function (error) {
                message.hidden = false;
                message.textContent = error.message;
            });
        });
    }
})();
</script>
<?php if ($csCompanyJson !== ''): ?>
<p class="cs-note" id="csCompanyLoadError" hidden>Customer companies could not be loaded. Search and New Company remain available.</p>
<script>
(function () {
    var endpoint = <?= json_encode($csCompanyJson) ?>;
    var viewBase = <?= json_encode(site_url('customer-support/customer-companies/view')) ?>;
    var canManage = <?= $canCompanyManage ? 'true' : 'false' ?>;
    function text(value) {
        var node = document.createElement('span');
        node.textContent = value == null ? '' : String(value);
        return node.innerHTML;
    }
    function fail(message) {
        var body = document.getElementById('csCompanyRows');
        if (body) body.innerHTML = '';
        var error = document.getElementById('csCompanyLoadError');
        if (error) {
            error.hidden = false;
            error.textContent = message;
        }
        var count = document.getElementById('csCompanyCount');
        if (count) count.textContent = '—';
    }
    fetch(endpoint, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
        .then(function (response) { return response.json().then(function (payload) { return payload; }); })
        .then(function (payload) {
            if (!payload || payload.success !== true || !payload.data) {
                fail((payload && payload.message) || 'Customer companies could not be loaded.');
                return;
            }
            var companies = payload.data.companies || [];
            var customers = payload.data.companyCustomerCounts || {};
            var tickets = payload.data.companyTicketCounts || {};
            var brands = payload.data.companyBrandLabels || {};
            var body = document.getElementById('csCompanyRows');
            var count = document.getElementById('csCompanyCount');
            if (!companies.length) {
                body.innerHTML = '<tr><td colspan="10" class="cs-muted">No customer companies yet.</td></tr>';
                count.textContent = '0 companies';
                return;
            }
            body.innerHTML = companies.map(function (company) {
                var id = parseInt(company.id, 10) || 0;
                var factorId = parseInt(company.factor_brand_id, 10) || 0;
                var status = company.status || 'Active';
                var active = String(status).toLowerCase() === 'active';
                var label = factorId > 0 && brands[factorId] ? brands[factorId] : 'Not linked';
                var search = ((company.name || '') + ' ' + (company.company_code || '')).toLowerCase();
                var edit = canManage ? '<a class="cs-btn-secondary" href="' + text(viewBase) + '/' + id + '">Edit</a>' : '';
                return '<tr data-search="' + text(search) + '"><td class="cs-company-name">' + text(company.name || '') + '</td><td>' + text(company.company_code || '') + '</td><td><span class="cs-badge' + (active ? '' : ' inactive') + '">' + text(status) + '</span></td><td>' + text(label) + '</td><td>' + (factorId > 0 ? factorId : '—') + '</td><td>' + (factorId > 0 ? 'Linked' : 'Unlinked') + '</td><td>' + (parseInt(customers[id], 10) || 0) + '</td><td>' + (parseInt(tickets[id], 10) || 0) + '</td><td>' + text(company.updated_at || '') + '</td><td><a class="cs-btn-secondary" href="' + text(viewBase) + '/' + id + '">View</a> ' + edit + '</td></tr>';
            }).join('');
            count.textContent = companies.length + (companies.length === 1 ? ' company' : ' companies');
        })
        .catch(function () { fail('Customer companies could not be loaded. Search and New Company remain available.'); });
})();
</script>
<?php endif; ?>
