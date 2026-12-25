<?php
$clients = isset($integrationClients) && is_array($integrationClients) ? $integrationClients : array();
$modules = isset($integrationModules) && is_array($integrationModules) ? $integrationModules : array();
$scopes = isset($integrationScopes) && is_array($integrationScopes) ? $integrationScopes : array();
$scopeLabels = isset($integrationScopeLabels) && is_array($integrationScopeLabels) ? $integrationScopeLabels : array();
$integrationTypes = isset($integrationTypes) && is_array($integrationTypes) ? $integrationTypes : array(
    'web_backend' => 'Web Application Backend',
    'mobile_backend' => 'Mobile Application Backend',
    'software_module' => 'Software Module',
    'external_other' => 'External System / Other Backend'
);
$apiBase = isset($integrationApiBase) ? (string) $integrationApiBase : site_url('api/v1/customer-support');
$audit = isset($integrationAudit) && is_array($integrationAudit) ? $integrationAudit : array();
$products = isset($integrationProducts) && is_array($integrationProducts) ? $integrationProducts : array();
$mappings = isset($integrationMappings) && is_array($integrationMappings) ? $integrationMappings : array();
$moduleSummary = isset($integrationModuleSummary) && is_array($integrationModuleSummary) ? $integrationModuleSummary : array();
$issuedSecret = isset($issuedSecret) ? (string) $issuedSecret : '';
$issuedClientKey = isset($issuedClientKey) ? (string) $issuedClientKey : '';
$csIgJson = isset($csJsonEndpoint) ? (string) $csJsonEndpoint : '';
$authorization = isset($authorization) && is_array($authorization) ? $authorization : array();
$authorizationPermissions = isset($authorization['permissions']) && is_array($authorization['permissions'])
    ? $authorization['permissions']
    : array('__all__' => true);
$authorizationAll = !empty($authorization['compatibility_mode']) || !empty($authorizationPermissions['__all__']);
$canManage = $csIgJson !== ''
    ? ($authorizationAll || !empty($authorizationPermissions['integration.manage']))
    : !empty($canManageIntegrations);
$companyProducts = array();
foreach ($products as $product) {
    if (!isset($product['brand_id']) || (int) $product['brand_id'] <= 0) {
        continue;
    }
    $companyProducts[] = $product;
}
$typeLabels = $integrationTypes;
?>
<style>
.cs-ig-card{background:var(--cs-surface);border:1px solid #dfe5ee;border-radius:16px;padding:16px;margin-bottom:16px}
.cs-ig-table{width:100%;border-collapse:collapse}
.cs-ig-table th,.cs-ig-table td{padding:9px 8px;border-bottom:1px solid #edf0f4;text-align:left;font-size:.88rem;vertical-align:top}
.cs-ig-secret{background:#111827;color:#f8fafc;padding:10px 12px;border-radius:10px;font-family:Consolas,monospace;word-break:break-all}
.cs-ig-form{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;align-items:start}
.cs-ig-form label{display:block;font-size:.8rem;color:var(--cs-text-muted);margin-bottom:4px;font-weight:600}
.cs-ig-form input,.cs-ig-form select,.cs-ig-form textarea{width:100%;padding:8px 10px;border:1px solid #dfe5ee;border-radius:8px;background:var(--cs-surface);color:var(--cs-text);font-family:inherit}
.cs-ig-form .cs-ig-span-2{grid-column:1 / -1}
.cs-ig-check{display:flex;flex-direction:column;gap:6px;margin-top:4px}
.cs-ig-check label{color:var(--cs-text);font-weight:500;display:flex;gap:8px;align-items:center}
.cs-ig-actions{display:flex;flex-wrap:wrap;gap:6px}
.cs-ig-actions form{display:inline-block;margin:0}
.cs-ig-actions button,.cs-ig-actions a.cs-ig-mini{
    display:inline-flex;align-items:center;justify-content:center;
    padding:7px 11px;border-radius:8px;border:1px solid var(--cs-brand-soft-2);
    background:var(--cs-brand-soft);color:var(--cs-brand-deep);font-size:.78rem;font-weight:600;cursor:pointer;
    text-decoration:none;font-family:inherit
}
.cs-ig-actions button:hover,.cs-ig-actions a.cs-ig-mini:hover{background:#e0e7ff;border-color:var(--cs-brand-soft-2);color:#312e81}
.cs-ig-page .cs-an-btn,
.cs-ig-page a.cs-an-btn,
.cs-ig-page button.cs-an-btn{
    display:inline-flex;align-items:center;justify-content:center;
    padding:9px 14px;border-radius:10px;border:1px solid transparent;
    background:var(--cs-brand);color:#fff;text-decoration:none;font-size:.86rem;font-weight:600;
    line-height:1.2;cursor:pointer;box-shadow:0 1px 2px rgba(15,23,42,.08);font-family:inherit
}
.cs-ig-page .cs-an-btn:hover{background:var(--cs-brand-strong);color:#fff}
.cs-ig-page .cs-an-btn.ghost{background:var(--cs-brand-soft);color:var(--cs-brand-deep);border-color:var(--cs-brand-soft-2);box-shadow:none}
.cs-ig-badge{display:inline-flex;padding:2px 8px;border-radius:999px;font-size:.72rem;font-weight:700}
.cs-ig-badge.active{background:#dcfce7;color:#166534}
.cs-ig-badge.disabled{background:#fee2e2;color:#991b1b}
.cs-ig-modal{position:fixed;inset:0;background:rgba(15,23,42,.45);display:none;align-items:center;justify-content:center;z-index:80;padding:18px}
.cs-ig-modal.open{display:flex}
.cs-ig-modal-card{width:min(760px,100%);max-height:90vh;overflow:auto;background:var(--cs-surface);border-radius:16px;padding:18px;border:1px solid #dfe5ee}
.cs-ig-modal-card h2{margin:0 0 8px;font-size:1.15rem}
.cs-ig-modal-card pre{white-space:pre-wrap;word-break:break-word;background:#0f172a;color:#e2e8f0;padding:12px;border-radius:10px;font-size:.78rem}
.cs-ig-head{display:flex;justify-content:space-between;gap:12px;align-items:flex-start;margin-bottom:12px;flex-wrap:wrap}
.cs-ig-muted{color:var(--cs-text-muted);font-size:.86rem;line-height:1.45}
html.cs-theme-dark .cs-ig-card,body.cs-theme-dark .cs-ig-card{border-color:rgba(148,163,184,.22)}
html.cs-theme-dark .cs-ig-table th,html.cs-theme-dark .cs-ig-table td,body.cs-theme-dark .cs-ig-table th,body.cs-theme-dark .cs-ig-table td{border-bottom-color:rgba(148,163,184,.16)}
</style>
<div class="cs-ig-page">
    <div class="cs-ig-head">
        <div>
            <h1>Legacy / Compatibility</h1>
            <p class="cs-ig-muted">E-Factor module product mappings and historical Recent API Requests. Modern integration management lives on the main Integrations page.</p>
            <p class="cs-ig-muted" style="margin-top:8px"><a href="<?= esc(site_url('customer-support/integrations')) ?>">← Back to Integrations</a></p>
        </div>
    </div>

    <?php if ($issuedSecret !== ''): ?>
        <div class="cs-ig-card">
            <strong>Copy these credentials now</strong>
            <?php if ($issuedClientKey !== ''): ?>
                <p class="cs-ig-muted" style="margin:8px 0 4px">Client key</p>
                <p class="cs-ig-secret"><?= esc($issuedClientKey) ?></p>
            <?php endif; ?>
            <p class="cs-ig-muted" style="margin:8px 0 4px">API secret (shown once)</p>
            <p class="cs-ig-secret"><?= esc($issuedSecret) ?></p>
            <p class="cs-ig-muted" style="margin:8px 0 0">Use <code>Authorization: Bearer …</code> or <code>X-CS-Integration-Key</code> from a trusted application backend only. Never embed this secret in public apps or firmware.</p>
        </div>
    <?php endif; ?>

    <div class="cs-ig-card">
        <h2>Integrations</h2>
        <table class="cs-ig-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Source</th>
                    <th>Type</th>
                    <th>Products</th>
                    <th>Status</th>
                    <th>Last used</th>
                    <th></th>
                </tr>
            </thead>
            <tbody id="csIgClients">
            <?php if ($csIgJson !== ''): ?>
                <tr><td colspan="7">Loading integrations…</td></tr>
            <?php elseif (empty($clients)): ?>
                <tr><td colspan="7">No integrations yet. Add an integration to generate API credentials.</td></tr>
            <?php else: foreach ($clients as $client): ?>
                <?php
                $status = isset($client['status']) ? (string) $client['status'] : '';
                $typeKey = isset($client['integration_type']) ? (string) $client['integration_type'] : 'software_module';
                $typeLabel = isset($typeLabels[$typeKey]) ? $typeLabels[$typeKey] : $typeKey;
                $allowed = isset($client['allowed_products']) && is_array($client['allowed_products'])
                    ? $client['allowed_products']
                    : array();
                $productNames = array();
                foreach ($allowed as $ap) {
                    if (!empty($ap['product_name'])) {
                        $productNames[] = (string) $ap['product_name'];
                    }
                }
                ?>
                <tr data-client-id="<?= (int) $client['id'] ?>">
                    <td>
                        <strong><?= esc(isset($client['name']) ? $client['name'] : '') ?></strong>
                        <div class="cs-ig-muted"><?= esc(isset($client['client_key']) ? $client['client_key'] : '') ?></div>
                    </td>
                    <td><?= esc(isset($client['module_code']) ? $client['module_code'] : '') ?></td>
                    <td><?= esc($typeLabel) ?></td>
                    <td><?= esc(!empty($productNames) ? implode(', ', $productNames) : 'Legacy module mapping') ?></td>
                    <td><span class="cs-ig-badge <?= $status === 'active' ? 'active' : 'disabled' ?>"><?= esc($status === 'active' ? 'Active' : 'Disabled') ?></span></td>
                    <td><?= esc(isset($client['last_used_at']) ? $client['last_used_at'] : '—') ?></td>
                    <td class="cs-ig-actions">
                        <button type="button" class="cs-ig-view" data-id="<?= (int) $client['id'] ?>">View</button>
                        <?php if ($canManage): ?>
                            <button type="button" class="cs-ig-edit" data-id="<?= (int) $client['id'] ?>">Edit</button>
                            <?php if ($status === 'active'): ?>
                                <form method="post" action="<?= esc(site_url('customer-support/integrations/' . (int) $client['id'] . '/disable')) ?>">
                                    <?= csrf_field() ?>
                                    <button type="submit">Disable</button>
                                </form>
                            <?php else: ?>
                                <form method="post" action="<?= esc(site_url('customer-support/integrations/' . (int) $client['id'] . '/enable')) ?>">
                                    <?= csrf_field() ?>
                                    <button type="submit">Enable</button>
                                </form>
                            <?php endif; ?>
                            <form method="post" action="<?= esc(site_url('customer-support/integrations/' . (int) $client['id'] . '/rotate')) ?>" onsubmit="return confirm('Rotate this secret? The previous secret stops working immediately.');">
                                <?= csrf_field() ?>
                                <button type="submit">Rotate API Secret</button>
                            </form>
                        <?php endif; ?>
                        <button type="button" class="cs-ig-test" data-id="<?= (int) $client['id'] ?>">Test Connection</button>
                        <button type="button" class="cs-ig-docs" data-id="<?= (int) $client['id'] ?>">API Instructions</button>
                        <button type="button" class="cs-ig-logs" data-id="<?= (int) $client['id'] ?>">Request Logs</button>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <div class="cs-ig-card">
        <h2>E-Factor module mapping (compatibility)</h2>
        <p class="cs-ig-muted">Existing catalog modules (HRMS, Finance, CRM, …) still use module-level product mappings. Registered company applications bind products directly on the integration.</p>
        <table class="cs-ig-table">
            <thead>
                <tr>
                    <th>Module</th>
                    <th>Credential</th>
                    <th>Product mapping</th>
                </tr>
            </thead>
            <tbody id="csIgSummary">
            <?php if ($csIgJson !== ''): ?>
                <tr><td colspan="3">Loading integrations…</td></tr>
            <?php elseif (empty($moduleSummary)): ?>
                <tr><td colspan="3">No catalog modules are registered.</td></tr>
            <?php else: foreach ($moduleSummary as $row): ?>
                <tr>
                    <td><?= esc($row['module_code']) ?></td>
                    <td><?= esc($row['credential']) ?></td>
                    <td><?= esc($row['mapping']) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>

        <?php if ($canManage): ?>
        <form class="cs-ig-form" method="post" action="<?= esc(site_url('customer-support/integrations/product-mappings')) ?>" style="margin-top:14px">
            <?= csrf_field() ?>
            <div>
                <label for="csMapModule">Module</label>
                <select id="csMapModule" name="module_code" required>
                    <?php foreach ($modules as $code => $meta): ?>
                        <option value="<?= esc($code) ?>"><?= esc($code) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="csMapRecord">Record type</label>
                <input id="csMapRecord" name="record_type" placeholder="Blank for module default">
            </div>
            <div>
                <label for="csMapProduct">Product</label>
                <select id="csMapProduct" name="product_id" required>
                    <option value="">Choose a product</option>
                    <?php foreach ($products as $product): ?>
                        <option value="<?= (int) $product['id'] ?>"><?= esc($product['product_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <button type="submit" class="cs-an-btn">Save mapping</button>
            </div>
        </form>
        <?php endif; ?>

        <table class="cs-ig-table" style="margin-top:14px">
            <thead>
                <tr>
                    <th>Module</th>
                    <th>Record type</th>
                    <th>Mapped product</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody id="csIgMappings">
            <?php if ($csIgJson !== ''): ?>
                <tr><td colspan="5">Loading integrations…</td></tr>
            <?php elseif (empty($mappings)): ?>
                <tr><td colspan="5">No product mappings yet.</td></tr>
            <?php else: foreach ($mappings as $mapping): ?>
                <?php
                $recordLabel = isset($mapping['record_type']) && $mapping['record_type'] !== ''
                    ? $mapping['record_type']
                    : 'Module default';
                $active = isset($mapping['status']) && $mapping['status'] === 'Active' && empty($mapping['deleted_at']);
                ?>
                <tr>
                    <td><?= esc(isset($mapping['module_code']) ? $mapping['module_code'] : '') ?></td>
                    <td><?= esc($recordLabel) ?></td>
                    <td><?= esc(isset($mapping['product_name']) && $mapping['product_name'] !== '' ? $mapping['product_name'] : 'Unavailable') ?></td>
                    <td><?= esc($active ? 'Active' : 'Disabled') ?></td>
                    <td>
                        <?php if ($canManage && $active): ?>
                            <form method="post" action="<?= esc(site_url('customer-support/integrations/product-mappings/' . (int) $mapping['id'] . '/disable')) ?>">
                                <?= csrf_field() ?>
                                <button type="submit">Disable</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <div class="cs-ig-card" id="csIgAuditCard"<?= ($csIgJson === '' && empty($audit)) ? ' hidden' : '' ?>>
        <h2>Recent API requests</h2>
        <table class="cs-ig-table">
            <thead>
                <tr>
                    <th>When</th>
                    <th>Module</th>
                    <th>Actor</th>
                    <th>Action</th>
                    <th>Status</th>
                    <th>Ticket</th>
                </tr>
            </thead>
            <tbody id="csIgAudit">
            <?php if ($csIgJson !== ''): ?>
                <tr><td colspan="6">Loading integrations…</td></tr>
            <?php else: foreach ($audit as $row): ?>
                <tr>
                    <td><?= esc(isset($row['created_at']) ? $row['created_at'] : '') ?></td>
                    <td><?= esc(isset($row['module_code']) ? $row['module_code'] : '') ?></td>
                    <td><?= esc(isset($row['actor_type']) ? $row['actor_type'] : '') ?> <?= esc(isset($row['actor_factor_user_id']) ? $row['actor_factor_user_id'] : '') ?></td>
                    <td><?= esc(isset($row['action']) ? $row['action'] : '') ?></td>
                    <td><?= esc(isset($row['http_status']) ? $row['http_status'] : '') ?></td>
                    <td><?= esc(isset($row['ticket_number']) ? $row['ticket_number'] : '') ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($canManage): ?>
<div class="cs-ig-modal" id="csIgCreateModal" aria-hidden="true">
    <div class="cs-ig-modal-card">
        <div class="cs-ig-head">
            <div>
                <h2 id="csIgFormTitle">Add Integration</h2>
                <p class="cs-ig-muted">Connect a company application to this workspace’s products and issue API credentials.</p>
            </div>
            <button type="button" class="cs-an-btn ghost" id="csIgCloseCreate">Close</button>
        </div>
        <form class="cs-ig-form" method="post" id="csIgCreateForm" action="<?= esc(site_url('customer-support/integrations/create')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="edit_id" id="csIgEditId" value="">
            <div class="cs-ig-span-2">
                <label for="csIntegName">Integration Name</label>
                <input id="csIntegName" name="name" required placeholder="Smart Device Mobile App Backend">
            </div>
            <div>
                <label for="csIntegType">Integration Type</label>
                <select id="csIntegType" name="integration_type" required>
                    <?php foreach ($integrationTypes as $typeKey => $typeName): ?>
                        <option value="<?= esc($typeKey) ?>"><?= esc($typeName) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="csIntegModule">Optional E-Factor catalog module</label>
                <select id="csIntegModule" name="module_code">
                    <option value="">Registered application (recommended)</option>
                    <?php foreach ($modules as $code => $meta): ?>
                        <option value="<?= esc($code) ?>"><?= esc(isset($meta['name']) ? $meta['name'] : $code) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="cs-ig-span-2">
                <label>Connected Products</label>
                <div class="cs-ig-check" id="csIgProductChecks">
                    <?php if (empty($companyProducts)): ?>
                        <span class="cs-ig-muted">No company-owned products yet. Create products on the Products page first.</span>
                    <?php else: foreach ($companyProducts as $product): ?>
                        <label>
                            <input type="checkbox" name="product_ids[]" value="<?= (int) $product['id'] ?>">
                            <?= esc($product['product_name']) ?> <span class="cs-ig-muted">(<?= esc($product['product_code']) ?>)</span>
                        </label>
                    <?php endforeach; endif; ?>
                </div>
            </div>
            <div class="cs-ig-span-2">
                <label>Permissions</label>
                <div class="cs-ig-check">
                    <?php
                    $defaultScopes = array('tickets:create', 'tickets:read', 'tickets:reply', 'tickets:attachments');
                    foreach ($defaultScopes as $scope):
                        $label = isset($scopeLabels[$scope]) ? $scopeLabels[$scope] : $scope;
                    ?>
                        <label>
                            <input type="checkbox" name="scopes[]" value="<?= esc($scope) ?>" checked>
                            <?= esc($label) ?> <span class="cs-ig-muted">(<?= esc($scope) ?>)</span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <p class="cs-ig-muted" style="margin-top:8px">Sensitive scopes (internal notes, help-link issue/revoke) stay restricted and are not offered here.</p>
            </div>
            <div>
                <label for="csIntegStatus">Status</label>
                <select id="csIntegStatus" name="status">
                    <option value="active">Active</option>
                    <option value="disabled">Disabled</option>
                </select>
            </div>
            <div>
                <button type="submit" class="cs-an-btn" id="csIgSubmitBtn">Create Integration</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="cs-ig-modal" id="csIgDetailModal" aria-hidden="true">
    <div class="cs-ig-modal-card">
        <div class="cs-ig-head">
            <h2 id="csIgDetailTitle">Integration</h2>
            <button type="button" class="cs-an-btn ghost" id="csIgCloseDetail">Close</button>
        </div>
        <div id="csIgDetailBody" class="cs-ig-muted">Loading…</div>
    </div>
</div>

<script>
(function () {
    var base = <?= json_encode(site_url('customer-support/integrations')) ?>;
    var apiBase = <?= json_encode(rtrim($apiBase, '/')) ?>;
    var csrf = <?= json_encode(csrf_field()) ?>;
    var canManage = <?= $canManage ? 'true' : 'false' ?>;
    var typeLabels = <?= json_encode($typeLabels) ?>;
    var clientsCache = <?= json_encode(array_values($clients)) ?>;
    var csIgJson = <?= json_encode($csIgJson) ?>;

    function text(value) {
        var node = document.createElement('span');
        node.textContent = value == null ? '' : String(value);
        return node.innerHTML;
    }
    function productNames(client) {
        var list = (client && client.allowed_products) || [];
        return list.map(function (row) { return row.product_name || ''; }).filter(Boolean).join(', ') || 'Legacy module mapping';
    }
    function findClient(id) {
        id = parseInt(id, 10) || 0;
        for (var i = 0; i < clientsCache.length; i++) {
            if ((parseInt(clientsCache[i].id, 10) || 0) === id) return clientsCache[i];
        }
        return null;
    }
    function openModal(id) {
        var modal = document.getElementById(id);
        if (modal) {
            modal.classList.add('open');
            modal.setAttribute('aria-hidden', 'false');
        }
    }
    function closeModal(id) {
        var modal = document.getElementById(id);
        if (modal) {
            modal.classList.remove('open');
            modal.setAttribute('aria-hidden', 'true');
        }
    }
    function renderClients(clients) {
        clientsCache = clients || [];
        var host = document.getElementById('csIgClients');
        if (!host) return;
        if (!clientsCache.length) {
            host.innerHTML = '<tr><td colspan="7">No integrations yet. Add an integration to generate API credentials.</td></tr>';
            return;
        }
        host.innerHTML = clientsCache.map(function (client) {
            var id = parseInt(client.id, 10) || 0;
            var active = client.status === 'active';
            var typeLabel = typeLabels[client.integration_type] || client.integration_type || 'Software Module';
            var actions = '<button type="button" class="cs-ig-view" data-id="' + id + '">View</button>';
            if (canManage) {
                actions += '<button type="button" class="cs-ig-edit" data-id="' + id + '">Edit</button>';
                actions += '<form method="post" action="' + text(base) + '/' + id + '/' + (active ? 'disable' : 'enable') + '">' + csrf + '<button type="submit">' + (active ? 'Disable' : 'Enable') + '</button></form>';
                actions += '<form method="post" action="' + text(base) + '/' + id + '/rotate" onsubmit="return confirm(\'Rotate this secret? The previous secret stops working immediately.\');">' + csrf + '<button type="submit">Rotate API Secret</button></form>';
            }
            actions += '<button type="button" class="cs-ig-test" data-id="' + id + '">Test Connection</button>';
            actions += '<button type="button" class="cs-ig-docs" data-id="' + id + '">API Instructions</button>';
            actions += '<button type="button" class="cs-ig-logs" data-id="' + id + '">Request Logs</button>';
            return '<tr data-client-id="' + id + '">'
                + '<td><strong>' + text(client.name || '') + '</strong><div class="cs-ig-muted">' + text(client.client_key || '') + '</div></td>'
                + '<td>' + text(client.module_code || '') + '</td>'
                + '<td>' + text(typeLabel) + '</td>'
                + '<td>' + text(productNames(client)) + '</td>'
                + '<td><span class="cs-ig-badge ' + (active ? 'active' : 'disabled') + '">' + text(active ? 'Active' : 'Disabled') + '</span></td>'
                + '<td>' + text(client.last_used_at || '—') + '</td>'
                + '<td class="cs-ig-actions">' + actions + '</td></tr>';
        }).join('');
    }
    function showDetail(title, html) {
        var t = document.getElementById('csIgDetailTitle');
        var b = document.getElementById('csIgDetailBody');
        if (t) t.textContent = title;
        if (b) b.innerHTML = html;
        openModal('csIgDetailModal');
    }
    document.addEventListener('click', function (event) {
        var view = event.target.closest('.cs-ig-view');
        var edit = event.target.closest('.cs-ig-edit');
        var test = event.target.closest('.cs-ig-test');
        var docs = event.target.closest('.cs-ig-docs');
        var logs = event.target.closest('.cs-ig-logs');
        if (view) {
            var client = findClient(view.getAttribute('data-id'));
            if (!client) return;
            showDetail('View Integration', [
                '<p><strong>Name:</strong> ' + text(client.name) + '</p>',
                '<p><strong>Source / application code:</strong> ' + text(client.module_code) + '</p>',
                '<p><strong>Type:</strong> ' + text(typeLabels[client.integration_type] || client.integration_type || '') + '</p>',
                '<p><strong>Client key:</strong> ' + text(client.client_key) + '</p>',
                '<p><strong>Status:</strong> ' + text(client.status) + ' (credential status, not a live connection flag)</p>',
                '<p><strong>Scopes:</strong> ' + text((client.scopes || []).join(', ')) + '</p>',
                '<p><strong>Products:</strong> ' + text(productNames(client)) + '</p>',
                '<p><strong>Last used:</strong> ' + text(client.last_used_at || '—') + '</p>',
                '<p class="cs-ig-muted">API base: ' + text(apiBase) + '</p>'
            ].join(''));
        }
        if (edit && canManage) {
            var c = findClient(edit.getAttribute('data-id'));
            if (!c) return;
            document.getElementById('csIgFormTitle').textContent = 'Edit Integration';
            document.getElementById('csIgSubmitBtn').textContent = 'Save Changes';
            document.getElementById('csIgEditId').value = String(c.id || '');
            document.getElementById('csIgCreateForm').action = base + '/' + (parseInt(c.id, 10) || 0) + '/update';
            document.getElementById('csIntegName').value = c.name || '';
            document.getElementById('csIntegType').value = c.integration_type || 'software_module';
            document.getElementById('csIntegModule').value = '';
            document.getElementById('csIntegModule').disabled = true;
            document.getElementById('csIntegStatus').value = c.status === 'active' ? 'active' : 'disabled';
            var allowed = {};
            (c.allowed_products || []).forEach(function (row) { allowed[String(row.product_id)] = true; });
            document.querySelectorAll('#csIgProductChecks input[type="checkbox"]').forEach(function (box) {
                box.checked = !!allowed[String(box.value)];
            });
            var scopeSet = {};
            (c.scopes || []).forEach(function (s) { scopeSet[s] = true; });
            document.querySelectorAll('#csIgCreateForm input[name="scopes[]"]').forEach(function (box) {
                box.checked = !!scopeSet[box.value];
            });
            openModal('csIgCreateModal');
        }
        if (test) {
            var tid = test.getAttribute('data-id');
            showDetail('Test Connection', 'Running connection check…');
            fetch(base + '/' + tid + '/test-connection', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (payload) {
                    var d = (payload && payload.data) || {};
                    var products = (d.allowed_products || []).map(function (p) {
                        return text((p.product_name || '') + ' #' + (p.product_id || ''));
                    }).join('<br>') || 'None';
                    showDetail('Test Connection', [
                        '<p><strong>Result:</strong> ' + text(d.message || payload.message || '') + '</p>',
                        '<p><strong>Credential:</strong> ' + text(d.credential_status || '') + '</p>',
                        '<p><strong>Last successful request:</strong> ' + text(d.last_successful_request || '—') + '</p>',
                        '<p><strong>Last failed request:</strong> ' + text(d.last_failed_request || '—') + '</p>',
                        '<p><strong>Latest error summary:</strong> ' + text(d.latest_error_summary || '—') + '</p>',
                        '<p><strong>Authorized products:</strong><br>' + products + '</p>',
                        '<p><strong>Permissions:</strong> ' + text((d.scopes || []).join(', ')) + '</p>'
                    ].join(''));
                })
                .catch(function () { showDetail('Test Connection', 'Connection test failed to run.'); });
        }
        if (docs) {
            var did = docs.getAttribute('data-id');
            showDetail('API Instructions', 'Loading…');
            fetch(base + '/' + did + '/instructions', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (payload) {
                    if (!payload || !payload.success) {
                        showDetail('API Instructions', text((payload && payload.message) || 'Unable to load instructions.'));
                        return;
                    }
                    var d = payload.data || {};
                    showDetail('API Instructions', [
                        '<p><strong>Base URL:</strong> ' + text(d.api_base_url || apiBase) + '</p>',
                        '<p><strong>Create ticket:</strong> POST ' + text(d.create_ticket_endpoint || '') + '</p>',
                        '<p><strong>Auth headers</strong></p><pre>' + text((d.auth_headers || []).join('\\n')) + '</pre>',
                        '<p><strong>Supported scopes:</strong> ' + text((d.supported_scopes || []).join(', ')) + '</p>',
                        '<p><strong>Allowed products:</strong> ' + text(JSON.stringify(d.allowed_products || [])) + '</p>',
                        '<p><strong>Example request</strong></p><pre>' + text(JSON.stringify(d.example_request || {}, null, 2)) + '</pre>',
                        '<p><strong>Example response</strong></p><pre>' + text(JSON.stringify(d.example_response || {}, null, 2)) + '</pre>',
                        '<p><strong>Idempotency:</strong> ' + text(d.idempotency || '') + '</p>',
                        '<p><strong>Credential safety:</strong> ' + text(d.credential_safety || '') + '</p>',
                        '<p class="cs-ig-muted">' + text(d.demo_secret_notice || '') + '</p>'
                    ].join(''));
                })
                .catch(function () { showDetail('API Instructions', 'Unable to load instructions.'); });
        }
        if (logs) {
            var lid = logs.getAttribute('data-id');
            showDetail('Request Logs', 'Loading…');
            fetch(base + '/' + lid + '/request-logs', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (payload) {
                    if (!payload || !payload.success) {
                        showDetail('Request Logs', text((payload && payload.message) || 'Unable to load logs.'));
                        return;
                    }
                    var rows = ((payload.data || {}).requests) || [];
                    if (!rows.length) {
                        showDetail('Request Logs', 'No stored API requests for this integration yet.');
                        return;
                    }
                    var table = '<table class="cs-ig-table"><thead><tr><th>When</th><th>Action</th><th>Status</th><th>Ticket</th></tr></thead><tbody>'
                        + rows.map(function (row) {
                            return '<tr><td>' + text(row.created_at || '') + '</td><td>' + text(row.action || '') + '</td><td>' + text(row.http_status || '') + '</td><td>' + text(row.ticket_number || '') + '</td></tr>';
                        }).join('')
                        + '</tbody></table>';
                    showDetail('Request Logs', table);
                })
                .catch(function () { showDetail('Request Logs', 'Unable to load logs.'); });
        }
    });

    var openCreate = document.getElementById('csIgOpenCreate');
    if (openCreate) {
        openCreate.addEventListener('click', function () {
            document.getElementById('csIgFormTitle').textContent = 'Add Integration';
            document.getElementById('csIgSubmitBtn').textContent = 'Create Integration';
            document.getElementById('csIgEditId').value = '';
            document.getElementById('csIgCreateForm').action = base + '/create';
            document.getElementById('csIgCreateForm').reset();
            document.getElementById('csIntegModule').disabled = false;
            openModal('csIgCreateModal');
        });
    }
    var closeCreate = document.getElementById('csIgCloseCreate');
    if (closeCreate) closeCreate.addEventListener('click', function () { closeModal('csIgCreateModal'); });
    var closeDetail = document.getElementById('csIgCloseDetail');
    if (closeDetail) closeDetail.addEventListener('click', function () { closeModal('csIgDetailModal'); });

    if (csIgJson) {
        fetch(csIgJson, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(function (response) { return response.json(); })
            .then(function (payload) {
                if (!payload || payload.success !== true || !payload.data) return;
                var data = payload.data;
                renderClients(data.clients || []);
                var summary = data.module_summary || [];
                var summaryHost = document.getElementById('csIgSummary');
                if (summaryHost) {
                    summaryHost.innerHTML = summary.length ? summary.map(function (row) {
                        return '<tr><td>' + text(row.module_code || '') + '</td><td>' + text(row.credential || '') + '</td><td>' + text(row.mapping || '') + '</td></tr>';
                    }).join('') : '<tr><td colspan="3">No catalog modules are registered.</td></tr>';
                }
                var moduleSelect = document.getElementById('csMapModule');
                if (moduleSelect) {
                    moduleSelect.innerHTML = Object.keys(data.modules || {}).map(function (code) {
                        return '<option value="' + text(code) + '">' + text(code) + '</option>';
                    }).join('');
                }
                var productSelect = document.getElementById('csMapProduct');
                if (productSelect) {
                    productSelect.innerHTML = '<option value="">Choose a product</option>' + (data.products || []).map(function (product) {
                        return '<option value="' + (parseInt(product.id, 10) || 0) + '">' + text(product.product_name || '') + '</option>';
                    }).join('');
                }
                var mappings = data.mappings || [];
                var mapHost = document.getElementById('csIgMappings');
                if (mapHost) {
                    mapHost.innerHTML = mappings.length ? mappings.map(function (mapping) {
                        var id = parseInt(mapping.id, 10) || 0;
                        var active = mapping.status === 'Active' && !mapping.deleted_at;
                        var disable = canManage && active ? '<form method="post" action="' + text(base) + '/product-mappings/' + id + '/disable">' + csrf + '<button type="submit">Disable</button></form>' : '';
                        return '<tr><td>' + text(mapping.module_code || '') + '</td><td>' + text(mapping.record_type || 'Module default') + '</td><td>' + text(mapping.product_name || 'Unavailable') + '</td><td>' + text(active ? 'Active' : 'Disabled') + '</td><td>' + disable + '</td></tr>';
                    }).join('') : '<tr><td colspan="5">No product mappings yet.</td></tr>';
                }
                var audit = data.audit || [];
                var card = document.getElementById('csIgAuditCard');
                if (!audit.length) {
                    if (card) card.hidden = true;
                } else if (card) {
                    card.hidden = false;
                    document.getElementById('csIgAudit').innerHTML = audit.map(function (row) {
                        return '<tr><td>' + text(row.created_at || '') + '</td><td>' + text(row.module_code || '') + '</td><td>' + text((row.actor_type || '') + ' ' + (row.actor_factor_user_id || '')) + '</td><td>' + text(row.action || '') + '</td><td>' + text(row.http_status || '') + '</td><td>' + text(row.ticket_number || '') + '</td></tr>';
                    }).join('');
                }
            })
            .catch(function () {});
    }
})();
</script>
