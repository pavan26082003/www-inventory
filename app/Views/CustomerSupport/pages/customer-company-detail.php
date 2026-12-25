<?php

$company = isset($company) && is_array($company) ? $company : array();
$companyCustomers = isset($companyCustomers) && is_array($companyCustomers) ? $companyCustomers : array();
$companyPortalSummary = isset($companyPortalSummary) && is_array($companyPortalSummary) ? $companyPortalSummary : array('active' => 0, 'inactive' => 0);
$companyBranches = isset($companyBranches) && is_array($companyBranches) ? $companyBranches : array();
$companyBrandLabels = isset($companyBrandLabels) && is_array($companyBrandLabels) ? $companyBrandLabels : array();

$authorization = isset($authorization) && is_array($authorization) ? $authorization : array();
$authorizationPermissions = isset($authorization['permissions']) && is_array($authorization['permissions'])
    ? $authorization['permissions']
    : array('__all__' => true);
$authorizationAll = !empty($authorization['compatibility_mode']) || !empty($authorizationPermissions['__all__']);
$canCompanyManage = $authorizationAll || !empty($authorizationPermissions['company.manage']);
$canCustomerView = $authorizationAll || !empty($authorizationPermissions['customer.view']);

$companyId = isset($company['id']) ? (int) $company['id'] : 0;
$factorBrandId = isset($company['factor_brand_id']) ? (int) $company['factor_brand_id'] : 0;
$brandLabel = $factorBrandId > 0 && isset($companyBrandLabels[$factorBrandId])
    ? $companyBrandLabels[$factorBrandId]
    : 'Not linked';
$status = isset($company['status']) ? (string) $company['status'] : 'Active';
$csCompanyJson = isset($csJsonEndpoint) ? (string) $csJsonEndpoint : '';
$error = session()->getFlashdata('customer_support_error');
$success = session()->getFlashdata('customer_support_success');
?>

<style>
.cs-company-page { padding: 8px 4px 24px; }
.cs-company-head { display: flex; justify-content: space-between; gap: 16px; align-items: flex-end; margin-bottom: 16px; }
.cs-company-head h1 { margin: 0; font-size: 28px; color: var(--cs-text); }
.cs-company-head p { margin: 6px 0 0; color: var(--cs-text-muted); }
.cs-company-card { background: var(--cs-surface); border: 1px solid #e4e9f2; border-radius: 16px; padding: 18px; margin-bottom: 16px; }
.cs-company-card h2 { margin: 0 0 12px; font-size: 18px; }
.cs-company-meta { color: #475569; margin: 4px 0; }
.cs-btn, .cs-btn-secondary { height: 36px; padding: 0 12px; border-radius: 10px; border: 0; font-weight: 700; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; }
.cs-btn { background: var(--cs-brand); color: #fff; }
.cs-btn-secondary { background: #e2e8f0; color: var(--cs-text); }
.cs-company-form { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
.cs-company-form label { display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px; }
.cs-company-form input, .cs-company-form select, .cs-company-form textarea { width: 100%; padding: 8px 10px; border: 1px solid #dbe3ec; border-radius: 8px; }
.cs-company-form .full { grid-column: 1 / -1; }
.cs-note { color: #b91c1c; }
.cs-ok { color: #166534; }
.cs-muted { color: #94a3b8; }
</style>

<div class="cs-company-page">
    <div class="cs-company-head">
        <div>
            <h1 id="csCompanyTitle"><?= $csCompanyJson !== '' ? '…' : esc(isset($company['name']) ? $company['name'] : 'Customer Company') ?></h1>
            <p id="csCompanySubtitle"><?= $csCompanyJson !== '' ? '…' : esc((isset($company['company_code']) ? $company['company_code'] : '') . ' · ' . $status) ?></p>
        </div>
        <a class="cs-btn-secondary" href="<?= esc(site_url('customer-support/customer-companies/page')) ?>">All companies</a>
    </div>

    <?php if ($error): ?><p class="cs-note"><?= esc($error) ?></p><?php endif; ?>
    <?php if ($success): ?><p class="cs-ok"><?= esc($success) ?></p><?php endif; ?>
    <p class="cs-note" id="csCompanyMessage" hidden></p>

    <div class="cs-company-card">
        <h2>Company Information</h2>
        <?php if ($canCompanyManage): ?>
            <form class="cs-company-form" id="csCompanyEditForm" data-update-url="<?= $csCompanyJson === '' ? esc(site_url('customer-support/customer-companies/' . $companyId . '/update'), 'attr') : '' ?>">
                <?= csrf_field() ?>
                <div>
                    <label for="csEditCode">Code</label>
                    <input id="csEditCode" name="company_code" required value="<?= $csCompanyJson !== '' ? '' : esc(isset($company['company_code']) ? $company['company_code'] : '') ?>">
                </div>
                <div>
                    <label for="csEditName">Name</label>
                    <input id="csEditName" name="name" required value="<?= $csCompanyJson !== '' ? '' : esc(isset($company['name']) ? $company['name'] : '') ?>">
                </div>
                <div>
                    <label for="csEditEmail">Email</label>
                    <input id="csEditEmail" name="email" value="<?= $csCompanyJson !== '' ? '' : esc(isset($company['email']) ? $company['email'] : '') ?>">
                </div>
                <div>
                    <label for="csEditPhone">Phone</label>
                    <input id="csEditPhone" name="phone" value="<?= $csCompanyJson !== '' ? '' : esc(isset($company['phone']) ? $company['phone'] : '') ?>">
                </div>
                <div>
                    <label for="csEditWebsite">Website</label>
                    <input id="csEditWebsite" name="website" value="<?= $csCompanyJson !== '' ? '' : esc(isset($company['website']) ? $company['website'] : '') ?>">
                </div>
                <div>
                    <label for="csEditStatus">Status</label>
                    <select id="csEditStatus" name="status">
                        <option <?= strcasecmp($status, 'Active') === 0 ? 'selected' : '' ?>>Active</option>
                        <option <?= strcasecmp($status, 'Inactive') === 0 ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
                <div class="full">
                    <label for="csEditAddress">Address</label>
                    <textarea id="csEditAddress" name="address" rows="3"><?= $csCompanyJson !== '' ? '' : esc(isset($company['address']) ? $company['address'] : '') ?></textarea>
                </div>
                <div class="full">
                    <button class="cs-btn" type="submit">Save Company</button>
                </div>
            </form>
        <?php else: ?>
            <p class="cs-company-meta">Email: <?= esc(isset($company['email']) && $company['email'] !== '' ? $company['email'] : '—') ?></p>
            <p class="cs-company-meta">Phone: <?= esc(isset($company['phone']) && $company['phone'] !== '' ? $company['phone'] : '—') ?></p>
            <p class="cs-company-meta">Website: <?= esc(isset($company['website']) && $company['website'] !== '' ? $company['website'] : '—') ?></p>
            <p class="cs-company-meta">Address: <?= esc(isset($company['address']) && $company['address'] !== '' ? $company['address'] : '—') ?></p>
        <?php endif; ?>
    </div>

    <div class="cs-company-card">
        <h2>E-Factor Link</h2>
        <div id="csCompanyFactor">
        <?php if ($csCompanyJson !== ''): ?>
            <p>Loading company…</p>
        <?php elseif ($factorBrandId > 0): ?>
            <p class="cs-company-meta">Factor brand: <?= esc($brandLabel) ?></p>
        <?php else: ?>
            <p class="cs-muted">This customer company is not linked to an E-Factor brand.</p>
        <?php endif; ?>
        </div>
    </div>

    <div class="cs-company-card">
        <h2>Customers</h2>
        <div id="csCompanyCustomers">
        <?php if ($csCompanyJson !== ''): ?>
            <p>Loading company…</p>
        <?php elseif (empty($companyCustomers)): ?>
            <p class="cs-muted">No customers are linked to this company.</p>
        <?php else: ?>
            <?php foreach ($companyCustomers as $customer): ?>
                <p class="cs-company-meta">
                    <?php if ($canCustomerView): ?>
                        <a href="<?= esc(site_url('customer-support/customers/view/' . (int) $customer['id'])) ?>"><?= esc($customer['name']) ?></a>
                    <?php else: ?>
                        <?= esc($customer['name']) ?>
                    <?php endif; ?>
                    · <?= esc(isset($customer['customer_code']) ? $customer['customer_code'] : '') ?>
                </p>
            <?php endforeach; ?>
        <?php endif; ?>
        </div>
    </div>

    <div class="cs-company-card">
        <h2>Portal Summary</h2>
        <p class="cs-company-meta" id="csCompanyPortalActive">Active portal identities: <?= $csCompanyJson !== '' ? '…' : (int) $companyPortalSummary['active'] ?></p>
        <p class="cs-company-meta" id="csCompanyPortalInactive">Inactive portal identities: <?= $csCompanyJson !== '' ? '…' : (int) $companyPortalSummary['inactive'] ?></p>
        <p class="cs-muted">Portal access is managed from the customer page.</p>
    </div>

    <div class="cs-company-card">
        <h2>Branches / Sites</h2>
        <div id="csCompanyBranches">
        <?php if ($csCompanyJson !== ''): ?>
            <p>Loading company…</p>
        <?php elseif ($factorBrandId <= 0): ?>
            <p class="cs-muted">Branch sites are available after an E-Factor brand is linked.</p>
        <?php elseif (empty($companyBranches)): ?>
            <p class="cs-muted">No active customer branches were found for this factor brand.</p>
        <?php else: ?>
            <?php foreach ($companyBranches as $branch): ?>
                <p class="cs-company-meta"><?= esc($branch['label']) ?></p>
            <?php endforeach; ?>
        <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($canCompanyManage): ?>
<script>
(function () {
    var form = document.getElementById('csCompanyEditForm');
    var message = document.getElementById('csCompanyMessage');
    if (!form) return;
    form.addEventListener('submit', function (event) {
        event.preventDefault();
        var updateUrl = form.getAttribute('data-update-url') || '';
        if (!updateUrl) {
            event.preventDefault();
            message.hidden = false;
            message.textContent = 'Company details are still loading.';
            return;
        }
        fetch(updateUrl, {
            method: 'POST',
            body: new FormData(form),
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (response) { return response.json(); }).then(function (result) {
            if (!result.success) throw new Error(result.message || 'Company could not be saved.');
            window.location.reload();
        }).catch(function (error) {
            message.hidden = false;
            message.textContent = error.message;
        });
    });
})();
</script>
<?php endif; ?>
<?php if ($csCompanyJson !== ''): ?>
<script>
(function () {
    var endpoint = <?= json_encode($csCompanyJson) ?>;
    var updateBase = <?= json_encode(site_url('customer-support/customer-companies')) ?>;
    var customerBase = <?= json_encode(site_url('customer-support/customers/view')) ?>;
    var canView = <?= $canCustomerView ? 'true' : 'false' ?>;
    function text(value) {
        var node = document.createElement('span');
        node.textContent = value == null ? '' : String(value);
        return node.innerHTML;
    }
    function fail(message) {
        var title = document.getElementById('csCompanyTitle');
        if (title) title.textContent = 'Customer Company';
        var subtitle = document.getElementById('csCompanySubtitle');
        if (subtitle) subtitle.textContent = '—';
        ['csCompanyFactor', 'csCompanyCustomers', 'csCompanyBranches'].forEach(function (id) {
            var node = document.getElementById(id);
            if (node) node.innerHTML = '<p class="cs-note">' + text(message) + '</p>';
        });
        var active = document.getElementById('csCompanyPortalActive');
        var inactive = document.getElementById('csCompanyPortalInactive');
        if (active) active.textContent = 'Active portal identities: —';
        if (inactive) inactive.textContent = 'Inactive portal identities: —';
    }
    fetch(endpoint, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
        .then(function (response) { return response.json(); })
        .then(function (payload) {
            if (!payload || payload.success !== true || !payload.data || !payload.data.company) {
                fail((payload && payload.message) || 'This company could not be loaded.');
                return;
            }
            var company = payload.data.company;
            var id = parseInt(company.id, 10) || 0;
            var status = company.status || 'Active';
            document.getElementById('csCompanyTitle').textContent = company.name || 'Customer Company';
            document.getElementById('csCompanySubtitle').textContent = (company.company_code || '') + ' · ' + status;
            var form = document.getElementById('csCompanyEditForm');
            if (form) {
                form.setAttribute('data-update-url', updateBase + '/' + id + '/update');
                document.getElementById('csEditCode').value = company.company_code || '';
                document.getElementById('csEditName').value = company.name || '';
                document.getElementById('csEditEmail').value = company.email || '';
                document.getElementById('csEditPhone').value = company.phone || '';
                document.getElementById('csEditWebsite').value = company.website || '';
                document.getElementById('csEditAddress').value = company.address || '';
                document.getElementById('csEditStatus').value = status;
            }
            var factorId = parseInt(company.factor_brand_id, 10) || 0;
            var labels = payload.data.companyBrandLabels || {};
            var factor = document.getElementById('csCompanyFactor');
            factor.innerHTML = factorId > 0
                ? '<p class="cs-company-meta">Factor brand: ' + text(labels[factorId] || 'Not linked') + '</p>'
                : '<p class="cs-muted">This customer company is not linked to an E-Factor brand.</p>';
            var customers = payload.data.companyCustomers || [];
            var customerNode = document.getElementById('csCompanyCustomers');
            customerNode.innerHTML = customers.length ? customers.map(function (customer) {
                var name = text(customer.name || '');
                var code = text(customer.customer_code || '');
                var label = canView ? '<a href="' + text(customerBase) + '/' + (parseInt(customer.id, 10) || 0) + '">' + name + '</a>' : name;
                return '<p class="cs-company-meta">' + label + ' · ' + code + '</p>';
            }).join('') : '<p class="cs-muted">No customers are linked to this company.</p>';
            var portal = payload.data.companyPortalSummary || {};
            document.getElementById('csCompanyPortalActive').textContent = 'Active portal identities: ' + (parseInt(portal.active, 10) || 0);
            document.getElementById('csCompanyPortalInactive').textContent = 'Inactive portal identities: ' + (parseInt(portal.inactive, 10) || 0);
            var branches = payload.data.companyBranches || [];
            var branchNode = document.getElementById('csCompanyBranches');
            if (factorId <= 0) {
                branchNode.innerHTML = '<p class="cs-muted">Branch sites are available after an E-Factor brand is linked.</p>';
            } else if (!branches.length) {
                branchNode.innerHTML = '<p class="cs-muted">No active customer branches were found for this factor brand.</p>';
            } else {
                branchNode.innerHTML = branches.map(function (branch) {
                    return '<p class="cs-company-meta">' + text(branch.label || '') + '</p>';
                }).join('');
            }
        })
        .catch(function () { fail('This company could not be loaded. Navigation remains available.'); });
})();
</script>
<?php endif; ?>
