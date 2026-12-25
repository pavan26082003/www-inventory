<?php
$products = $products ?? [];

$success = session()->getFlashdata('success');
$error   = session()->getFlashdata('error');

$authorization =
    isset($authorization)
    && is_array($authorization)
        ? $authorization
        : array();

$authorizationPermissions =
    isset($authorization['permissions'])
    && is_array($authorization['permissions'])
        ? $authorization['permissions']
        : array('__all__' => true);

$authorizationAll =
    !empty($authorization['compatibility_mode'])
    || !empty($authorizationPermissions['__all__']);

$canUiPermission =
    function ($permissionKey) use (
        $authorizationAll,
        $authorizationPermissions
    ) {
        return $authorizationAll
            || !empty(
                $authorizationPermissions[
                    $permissionKey
                ]
            );
    };

$canProductManage = $canUiPermission('product.manage');
$productTotal = count($products);
$erpSync = isset($erpSync) && is_array($erpSync) ? $erpSync : array();
$erpById = isset($erpSync['by_id']) && is_array($erpSync['by_id']) ? $erpSync['by_id'] : array();
$erpUnlinked = isset($erpSync['unlinked']) && is_array($erpSync['unlinked']) ? $erpSync['unlinked'] : array();
$erpResult = isset($erpSync['last_result']) ? (string) $erpSync['last_result'] : 'never';
$erpSuccessAt = isset($erpSync['last_success_at']) ? (string) $erpSync['last_success_at'] : '';
$erpInterval = isset($erpSync['interval_minutes']) ? (int) $erpSync['interval_minutes'] : 30;
$csProductsJson = isset($csJsonEndpoint) ? (string) $csJsonEndpoint : '';
?>

<style>
.cs-prod {
    width: 100%;
    min-width: 0;
    max-width: 100%;
    color: var(--cs-text);
    font-family: inherit;
}
.cs-prod-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
    margin: 0 0 16px;
}
.cs-prod-head h1 {
    margin: 0;
    color: var(--cs-text);
    font-size: 26px;
    font-weight: 700;
    letter-spacing: -.02em;
    line-height: 1.2;
}
.cs-prod-head p {
    margin: 6px 0 0;
    color: var(--cs-text-muted);
    font-size: 14px;
    line-height: 1.5;
}
.cs-prod-head-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    min-width: 0;
}
.cs-prod-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 38px;
    padding: 0 14px;
    border-radius: var(--cs-radius-xs);
    border: 1px solid transparent;
    background: var(--cs-surface);
    color: var(--cs-text);
    font-family: inherit;
    font-size: 13.5px;
    font-weight: 600;
    line-height: 1;
    white-space: nowrap;
    cursor: pointer;
}
.cs-prod-btn svg {
    width: 16px;
    height: 16px;
    flex: none;
}
.cs-prod-btn.primary {
    background: var(--cs-brand);
    border-color: var(--cs-brand);
    color: #fff;
}
.cs-prod-btn.primary:hover {
    background: var(--cs-brand-strong);
    border-color: var(--cs-brand-strong);
}
.cs-prod-btn.ghost {
    border-color: var(--cs-border-strong);
    background: var(--cs-surface);
}
.cs-prod-btn.danger {
    border-color: color-mix(in srgb, var(--cs-danger) 42%, var(--cs-border));
    color: var(--cs-danger);
    background: var(--cs-surface);
}
.cs-prod-btn:disabled {
    opacity: .55;
    cursor: not-allowed;
}
.cs-prod-notice {
    margin: 0 0 14px;
    padding: 10px 12px;
    border-radius: var(--cs-radius-xs);
    font-size: 13.5px;
}
.cs-prod-notice.success {
    background: var(--cs-success-soft);
    border: 1px solid color-mix(in srgb, var(--cs-success) 35%, var(--cs-border));
    color: var(--cs-text);
}
.cs-prod-notice.error {
    background: var(--cs-danger-soft);
    border: 1px solid color-mix(in srgb, var(--cs-danger) 35%, var(--cs-border));
    color: var(--cs-text);
}
.cs-prod-sync {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px 16px;
    margin: 0 0 14px;
    padding: 12px;
    border: 1px solid var(--cs-border);
    border-radius: var(--cs-radius-xs);
    background: var(--cs-surface);
    color: var(--cs-text);
}
.cs-prod-sync p,
.cs-prod-sync h2 {
    margin: 0;
}
.cs-prod-sync h2 {
    font-size: 15px;
    font-weight: 650;
}
.cs-prod-sync p {
    margin-top: 4px;
    color: var(--cs-text-muted);
    font-size: 13px;
}
.cs-prod-sync ul {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin: 8px 0 0;
    padding: 0;
    list-style: none;
}
.cs-prod-sync li {
    padding: 3px 8px;
    border: 1px solid var(--cs-border);
    border-radius: var(--cs-radius-xs);
    background: var(--cs-surface-muted, var(--cs-surface));
    color: var(--cs-text);
    font-size: 12px;
}
.cs-prod-panel {
    min-width: 0;
    background: var(--cs-surface);
    border: 1px solid var(--cs-border);
    border-radius: var(--cs-radius-sm);
    box-shadow: var(--cs-shadow-sm);
    overflow: hidden;
}
.cs-prod-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px 16px;
    flex-wrap: wrap;
    padding: 14px 16px;
    border-bottom: 1px solid var(--cs-border);
}
.cs-prod-toolbar h2 {
    margin: 0;
    font-size: 15px;
    font-weight: 650;
}
.cs-prod-tools {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 8px;
    flex-wrap: wrap;
    min-width: 0;
}
.cs-content .cs-prod-tools input,
.cs-content .cs-prod-tools select {
    min-height: 36px;
    height: 36px;
    padding: 0 12px;
    border: 1px solid var(--cs-border-strong);
    border-radius: var(--cs-radius-xs);
    background-color: var(--cs-surface);
    color: var(--cs-text);
    font-family: inherit;
    font-size: 13.5px;
    box-shadow: none;
}
.cs-content .cs-prod-tools input {
    width: min(240px, 100%);
}
.cs-content .cs-prod-tools select {
    padding-right: 32px;
}
.cs-prod-count {
    color: var(--cs-text-muted);
    font-size: 13px;
    white-space: nowrap;
}
.cs-prod-scroll {
    width: 100%;
    max-width: 100%;
    overflow-x: auto;
}
.cs-prod-table {
    width: 100%;
    min-width: 760px;
    border-collapse: collapse;
}
.cs-content .cs-prod-table th {
    padding: 10px 14px;
    background: var(--cs-surface-2);
    color: var(--cs-text-muted);
    font-size: 12px;
    font-weight: 650;
    letter-spacing: .02em;
    text-align: left;
    text-transform: none;
    vertical-align: middle;
    border-bottom: 1px solid var(--cs-border);
    white-space: nowrap;
}
.cs-content .cs-prod-table td {
    padding: var(--cs-row-pad-y) 14px;
    border-bottom: 1px solid var(--cs-border-soft);
    vertical-align: middle;
    font-size: 13.5px;
    color: var(--cs-text);
}
.cs-prod-table tbody tr:last-child td {
    border-bottom: 0;
}
.cs-prod-table tbody tr:hover td {
    background: var(--cs-surface-2);
}
.cs-prod-code {
    color: var(--cs-text-muted);
    font-weight: 550;
    letter-spacing: .02em;
}
.cs-prod-name {
    font-weight: 650;
    color: var(--cs-text);
}
.cs-prod-desc {
    display: block;
    max-width: 420px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    color: var(--cs-text-muted);
}
.cs-prod-status {
    display: inline-flex;
    align-items: center;
    min-height: 24px;
    padding: 0 8px;
    border-radius: var(--cs-radius-pill);
    font-size: 12px;
    font-weight: 650;
}
.cs-prod-status.is-active {
    background: var(--cs-success-soft);
    color: var(--cs-success);
}
.cs-prod-status.is-inactive,
.cs-prod-shared {
    background: var(--cs-surface-3);
    color: var(--cs-text-muted);
}
.cs-prod-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 8px;
}
.cs-prod-actions form {
    margin: 0;
}
.cs-prod-actions .cs-prod-btn {
    min-height: 32px;
    padding: 0 10px;
    font-size: 13px;
}
.cs-prod-table th.actions,
.cs-prod-table td.actions {
    text-align: right;
    width: 1%;
    white-space: nowrap;
}
.cs-prod-empty {
    padding: 36px 16px;
    text-align: center;
    color: var(--cs-text-muted);
    font-size: 13.5px;
}
.cs-prod-empty strong {
    display: block;
    margin-bottom: 4px;
    color: var(--cs-text);
}
.cs-prod-modal {
    position: fixed;
    inset: 0;
    z-index: 400;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: rgba(15, 23, 42, .42);
}
.cs-prod-modal.open {
    display: flex;
}
.cs-prod-dialog {
    width: min(560px, 100%);
    max-height: calc(100vh - 40px);
    overflow: auto;
    padding: 18px;
    background: var(--cs-surface);
    color: var(--cs-text);
    border: 1px solid var(--cs-border);
    border-radius: var(--cs-radius-md);
    box-shadow: var(--cs-shadow-lg);
}
.cs-prod-dialog-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 14px;
}
.cs-prod-dialog-head h2 {
    margin: 0;
    font-size: 18px;
}
.cs-prod-close {
    width: 32px;
    height: 32px;
    min-height: 32px;
    padding: 0;
    border: 0;
    border-radius: var(--cs-radius-xs);
    background: transparent;
    color: var(--cs-text-muted);
    font-size: 22px;
    line-height: 1;
    cursor: pointer;
}
.cs-prod-field {
    display: flex;
    flex-direction: column;
    gap: 6px;
    margin-bottom: 12px;
}
.cs-prod-field label {
    font-size: 12.5px;
    font-weight: 650;
    color: var(--cs-text-muted);
}
.cs-content .cs-prod-field input,
.cs-content .cs-prod-field textarea,
.cs-content .cs-prod-field select {
    width: 100%;
    min-height: 38px;
    padding: 8px 10px;
    border: 1px solid var(--cs-border-strong);
    border-radius: var(--cs-radius-xs);
    background-color: var(--cs-surface);
    color: var(--cs-text);
    font-family: inherit;
    font-size: 13.5px;
    box-shadow: none;
}
.cs-prod-field textarea {
    min-height: 96px;
    resize: vertical;
}
.cs-prod-dialog-actions {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    margin-top: 16px;
}
@media (max-width: 800px) {
    .cs-prod-head {
        flex-direction: column;
    }
    .cs-prod-tools {
        justify-content: flex-start;
        width: 100%;
    }
    .cs-prod-tools input {
        width: 100%;
    }
}
</style>

<div class="cs-prod">
    <div class="cs-prod-head">
        <div>
            <h1>Products</h1>
            <p>Register support products for this company workspace. Company-owned products stay isolated from other companies. Shared/global catalog rows remain read-only. ERP-linked products stay available when already synchronized.</p>
        </div>
        <?php if ($canProductManage): ?>
        <div class="cs-prod-head-actions">
            <form method="post" action="<?= site_url('customer-support/products/sync') ?>">
                <?= csrf_field() ?>
                <button type="submit" class="cs-prod-btn ghost">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 0 1-15.5 6.3L3 16"/><path d="M3 21v-5h5"/><path d="M3 12a9 9 0 0 1 15.5-6.3L21 8"/><path d="M21 3v5h-5"/></svg>
                    Sync Now
                </button>
            </form>
            <button type="button" class="cs-prod-btn primary" onclick="openCreateModal()">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                Add Product
            </button>
        </div>
        <?php endif; ?>
    </div>

    <?php if ($success): ?>
        <div class="cs-prod-notice success"><?= esc($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="cs-prod-notice error"><?= esc($error) ?></div>
    <?php endif; ?>

    <section class="cs-prod-sync" aria-label="ERP module synchronization">
        <div>
            <h2>ERP registry synchronization</h2>
            <p id="csErpStatus">
                <?php if ($csProductsJson !== ''): ?>
                    Loading registry status…
                <?php else: ?>
                Status: <?= esc($erpResult) ?>.
                Last success: <?= $erpSuccessAt !== '' ? esc($erpSuccessAt) : 'not yet' ?>.
                <?php if ($erpResult === 'failed' && !empty($erpSync['last_error_code'])): ?>
                    Failure: <?= esc((string) $erpSync['last_error_code']) ?>.
                <?php endif; ?>
                Recommended schedule: every <?= (int) $erpInterval ?> minutes. No scheduler was installed.
                <?php endif; ?>
            </p>
            <ul id="csErpUnlinked" <?= ($csProductsJson !== '' || !$erpUnlinked) ? 'hidden' : '' ?>>
                <?php if ($csProductsJson === ''): ?>
                    <?php foreach ($erpUnlinked as $module): ?>
                        <li><?= esc((string) $module['module_name']) ?> · <?= esc((string) $module['module_key']) ?> · <?= esc((string) $module['erp_status']) ?> · not activated</li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>
        </div>
    </section>

    <section class="cs-prod-panel">
        <div class="cs-prod-toolbar" data-cs-filters="products">
            <h2>Supported Products</h2>
            <div class="cs-prod-tools">
                <input id="csProdSearch" type="search" placeholder="Search products..." autocomplete="off" aria-label="Search products">
                <select id="csProdStatus" aria-label="Status">
                    <option value="">All Status</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
                <span class="cs-prod-count" id="csProdCount" data-total="<?= $csProductsJson !== '' ? 0 : (int) $productTotal ?>"><?= $csProductsJson !== '' ? 'Loading…' : ((int) $productTotal . ' product' . ($productTotal === 1 ? '' : 's')) ?></span>
            </div>
        </div>

        <div class="cs-prod-empty" id="csProdLoadError" hidden>
            <strong>Products could not be loaded.</strong>
            <p id="csProdLoadErrorText">The product list is unavailable. Sync and Add Product stay available when your role allows them.</p>
            <button type="button" class="cs-prod-btn ghost" id="csProdRetry">Retry</button>
        </div>
        <?php if ($csProductsJson !== ''): ?>
            <div class="cs-prod-scroll" id="csProdScroll">
                <table class="cs-prod-table" data-cs-module="products">
                    <thead>
                        <tr>
                            <th data-cs-col="code">Code</th>
                            <th data-cs-col="product">Product</th>
                            <th data-cs-col="description">Description</th>
                            <th data-cs-col="type">Type</th>
                            <th data-cs-col="erp">ERP Module ID</th>
                            <th data-cs-col="registry">ERP Registry</th>
                            <th data-cs-col="status">Support Status</th>
                            <th class="actions" data-cs-lock="1">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="csProdBody">
                        <tr data-placeholder="1"><td colspan="8">Loading products…</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="cs-prod-empty" id="csProdNoMatch" hidden>
                <strong>No matching products</strong>
                Try a different name, code, description, or status.
            </div>
            <div class="cs-prod-empty" id="csProdEmpty" hidden>
                <strong>No products found</strong>
                Add your first Customer Support product or module.
            </div>
        <?php elseif ($productTotal === 0): ?>
            <div class="cs-prod-empty">
                <strong>No products found</strong>
                Add your first Customer Support product or module.
            </div>
        <?php else: ?>
            <div class="cs-prod-scroll">
                <table class="cs-prod-table" data-cs-module="products">
                    <thead>
                        <tr>
                            <th data-cs-col="code">Code</th>
                            <th data-cs-col="product">Product</th>
                            <th data-cs-col="description">Description</th>
                            <th data-cs-col="type">Type</th>
                            <th data-cs-col="erp">ERP Module ID</th>
                            <th data-cs-col="registry">ERP Registry</th>
                            <th data-cs-col="status">Support Status</th>
                            <th class="actions" data-cs-lock="1">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="csProdBody">
                    <?php foreach ($products as $product): ?>
                        <?php
                        $statusText = trim((string) (isset($product['status']) ? $product['status'] : ''));
                        $isActive = strtolower($statusText) === 'active';
                        $description = trim((string) (isset($product['description']) ? $product['description'] : ''));
                        $typeText = trim((string) (isset($product['product_type']) ? $product['product_type'] : ''));
                        $searchBlob = strtolower(trim(
                            (isset($product['product_code']) ? $product['product_code'] : '')
                            . ' '
                            . (isset($product['product_name']) ? $product['product_name'] : '')
                            . ' '
                            . $description
                        ));
                        ?>
                        <tr data-search="<?= esc($searchBlob, 'attr') ?>" data-status="<?= $isActive ? 'active' : 'inactive' ?>">
                            <td><span class="cs-prod-code"><?= esc(isset($product['product_code']) ? $product['product_code'] : '') ?></span></td>
                            <td><span class="cs-prod-name"><?= esc(isset($product['product_name']) ? $product['product_name'] : '') ?></span></td>
                            <td>
                                <span class="cs-prod-desc" title="<?= esc($description) ?>"><?= $description !== '' ? esc($description) : '—' ?></span>
                            </td>
                            <td><?= $typeText !== '' ? esc($typeText) : '—' ?></td>
                            <td><?= !empty($product['erp_module_id']) ? (int) $product['erp_module_id'] : '—' ?></td>
                            <td>
                                <?php
                                $registryId = !empty($product['erp_module_id']) ? (int) $product['erp_module_id'] : 0;
                                $registry = $registryId > 0 && isset($erpById[$registryId]) ? $erpById[$registryId] : null;
                                ?>
                                <?= $registry ? esc((string) $registry['erp_status']) : 'Not synchronized' ?>
                            </td>
                            <td>
                                <span class="cs-prod-status <?= $isActive ? 'is-active' : 'is-inactive' ?>"><?= $isActive ? 'Enabled for support' : 'Registered, support disabled' ?></span>
                            </td>
                            <td class="actions">
                                <?php
                                $isGlobalProduct = !isset($product['brand_id']) || $product['brand_id'] === null || $product['brand_id'] === '';
                                ?>
                                <?php if ($isGlobalProduct): ?>
                                    <span class="cs-prod-status cs-prod-shared">Shared Product</span>
                                <?php elseif ($canProductManage): ?>
                                    <div class="cs-prod-actions">
                                        <?php
                                        $sourceCode = strtoupper(trim((string) (isset($product['product_code']) ? $product['product_code'] : '')));
                                        $erpKey = \Config\CustomerSupportIntegrationModules::erpModuleKey($sourceCode);
                                        $linked = !empty($product['erp_module_id']);
                                        ?>
                                        <?php if ($erpKey !== '' && (int) $product['brand_id'] > 0): ?>
                                            <form method="post" action="<?= site_url('customer-support/products/enroll') ?>">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="source_module" value="<?= esc($sourceCode) ?>">
                                                <input type="hidden" name="action" value="<?= $linked ? 'refresh' : 'link' ?>">
                                                <button type="submit" class="cs-prod-btn ghost">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.07 0l2.12-2.12a5 5 0 0 0-7.07-7.07L10.5 5.43"/><path d="M14 11a5 5 0 0 0-7.07 0L4.81 13.12a5 5 0 0 0 7.07 7.07L13.5 18.57"/></svg>
                                                    <?= $linked ? 'Refresh ERP' : 'Link ERP module' ?>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        <button type="button" class="cs-prod-btn ghost" onclick='openEditModal(<?= json_encode($product, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4 11.5-11.5Z"/></svg>
                                            Edit
                                        </button>
                                        <form method="post" action="<?= site_url('customer-support/products/delete/' . $product['id']) ?>" onsubmit="return confirm('Remove this product?');">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="cs-prod-btn danger">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16"/><path d="M9 7V5h6v2"/><path d="M8 7l1 13h6l1-13"/></svg>
                                                Remove
                                            </button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="cs-prod-empty" id="csProdNoMatch" hidden>
                <strong>No matching products</strong>
                Try a different name, code, description, or status.
            </div>
        <?php endif; ?>
    </section>
</div>

<?php if ($canProductManage): ?>
<div id="createModal" class="cs-prod-modal">
    <div class="cs-prod-dialog">
        <div class="cs-prod-dialog-head">
            <h2>Add Product</h2>
            <button type="button" class="cs-prod-close" onclick="closeModal('createModal')" aria-label="Close">×</button>
        </div>
        <form method="post" action="<?= site_url('customer-support/products/create') ?>">
            <?= csrf_field() ?>
            <div class="cs-prod-field">
                <label>Product Code</label>
                <input type="text" name="product_code" required placeholder="e.g. FINANCE">
            </div>
            <div class="cs-prod-field">
                <label>Product Name</label>
                <input type="text" name="product_name" required placeholder="e.g. Finance">
            </div>
            <div class="cs-prod-field">
                <label>Description</label>
                <textarea name="description" placeholder="Describe what this product handles..."></textarea>
            </div>
            <div class="cs-prod-field">
                <label>Product Type</label>
                <select name="product_type">
                    <option value="Module">Module</option>
                    <option value="Product">Product</option>
                    <option value="Service">Service</option>
                </select>
            </div>
            <div class="cs-prod-field">
                <label>Status</label>
                <select name="status">
                    <option value="Active">Active</option>
                    <option value="Inactive">Inactive</option>
                </select>
            </div>
            <div class="cs-prod-dialog-actions">
                <button type="button" class="cs-prod-btn ghost" onclick="closeModal('createModal')">Cancel</button>
                <button type="submit" class="cs-prod-btn primary">Create Product</button>
            </div>
        </form>
    </div>
</div>

<div id="editModal" class="cs-prod-modal">
    <div class="cs-prod-dialog">
        <div class="cs-prod-dialog-head">
            <h2>Edit Product</h2>
            <button type="button" class="cs-prod-close" onclick="closeModal('editModal')" aria-label="Close">×</button>
        </div>
        <form id="editForm" method="post">
            <?= csrf_field() ?>
            <div class="cs-prod-field">
                <label>Product Code</label>
                <input id="edit_product_code" type="text" name="product_code" required>
            </div>
            <div class="cs-prod-field">
                <label>Product Name</label>
                <input id="edit_product_name" type="text" name="product_name" required>
            </div>
            <div class="cs-prod-field">
                <label>Description</label>
                <textarea id="edit_description" name="description"></textarea>
            </div>
            <div class="cs-prod-field">
                <label>Product Type</label>
                <select id="edit_product_type" name="product_type">
                    <option value="Module">Module</option>
                    <option value="Product">Product</option>
                    <option value="Service">Service</option>
                </select>
            </div>
            <div class="cs-prod-field">
                <label>Status</label>
                <select id="edit_status" name="status">
                    <option value="Active">Active</option>
                    <option value="Inactive">Inactive</option>
                </select>
            </div>
            <div class="cs-prod-dialog-actions">
                <button type="button" class="cs-prod-btn ghost" onclick="closeModal('editModal')">Cancel</button>
                <button type="submit" class="cs-prod-btn primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
function openCreateModal() {
    var modal = document.getElementById('createModal');
    if (modal) {
        modal.classList.add('open');
    }
}

function openEditModal(product) {
    document.getElementById('edit_product_code').value = product.product_code || '';
    document.getElementById('edit_product_name').value = product.product_name || '';
    document.getElementById('edit_description').value = product.description || '';
    document.getElementById('edit_product_type').value = product.product_type || 'Module';
    document.getElementById('edit_status').value = product.status || 'Active';
    document.getElementById('editForm').action = '<?= site_url('customer-support/products/update') ?>/' + product.id;
    document.getElementById('editModal').classList.add('open');
}

function closeModal(id) {
    var modal = document.getElementById(id);
    if (modal) {
        modal.classList.remove('open');
    }
}

document.querySelectorAll('.cs-prod-modal').forEach(function (modal) {
    modal.addEventListener('click', function (event) {
        if (event.target === modal) {
            modal.classList.remove('open');
        }
    });
});

(function () {
    var search = document.getElementById('csProdSearch');
    var status = document.getElementById('csProdStatus');
    var body = document.getElementById('csProdBody');
    var count = document.getElementById('csProdCount');
    var empty = document.getElementById('csProdNoMatch');
    if (!search || !status || !body || !count) {
        return;
    }
    var total = parseInt(count.getAttribute('data-total'), 10) || 0;

    function label(shown) {
        var text = shown + ' product' + (shown === 1 ? '' : 's');
        if (shown !== total) {
            text += ' of ' + total;
        }
        count.textContent = text;
    }

    function applyFilter() {
        var query = search.value.toLowerCase().trim();
        var wanted = status.value;
        var shown = 0;
        var placeholders = 0;
        Array.prototype.forEach.call(body.rows, function (row) {
            if (row.getAttribute('data-placeholder') === '1') {
                placeholders += 1;
                row.style.display = '';
                return;
            }
            var haystack = row.getAttribute('data-search') || '';
            var rowStatus = row.getAttribute('data-status') || '';
            var match = (query === '' || haystack.indexOf(query) !== -1) && (wanted === '' || rowStatus === wanted);
            row.style.display = match ? '' : 'none';
            if (match) {
                shown += 1;
            }
        });
        if (shown === 0 && placeholders > 0) {
            return;
        }
        label(shown);
        if (empty) {
            empty.hidden = shown !== 0;
        }
    }

    search.addEventListener('input', applyFilter);
    status.addEventListener('change', applyFilter);
    window.csApplyProductFilter = applyFilter;
    applyFilter();
})();
<?php if ($csProductsJson !== ''): ?>
(function () {
    var endpoint = <?= json_encode($csProductsJson) ?>;
    var canManage = <?= $canProductManage ? 'true' : 'false' ?>;
    var updateBase = <?= json_encode(site_url('customer-support/products/update')) ?>;
    var deleteBase = <?= json_encode(site_url('customer-support/products/delete')) ?>;
    var enrollUrl = <?= json_encode(site_url('customer-support/products/enroll')) ?>;
    var body = document.getElementById('csProdBody');
    var scroll = document.getElementById('csProdScroll');
    var empty = document.getElementById('csProdEmpty');
    var errorBox = document.getElementById('csProdLoadError');
    var errorText = document.getElementById('csProdLoadErrorText');
    var count = document.getElementById('csProdCount');
    var statusLine = document.getElementById('csErpStatus');
    var unlinked = document.getElementById('csErpUnlinked');

    function text(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (ch) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch];
        });
    }

    function csrf() {
        var field = document.querySelector('input[name="rise_csrf_token"]');
        return field ? field.value : '';
    }

    function showError(message, denied) {
        if (scroll) {
            scroll.hidden = true;
        }
        if (empty) {
            empty.hidden = true;
        }
        if (body) {
            body.innerHTML = '';
        }
        if (errorText) {
            errorText.textContent = message;
        }
        if (errorBox) {
            errorBox.hidden = false;
            var retry = document.getElementById('csProdRetry');
            if (retry) {
                retry.hidden = !!denied;
            }
        }
        if (count) {
            count.textContent = 'Unavailable';
            count.setAttribute('data-total', '0');
        }
    }

    function render(data) {
        var products = data.products || [];
        var erp = data.erp || {};
        if (errorBox) {
            errorBox.hidden = true;
        }
        if (statusLine) {
            var result = erp.last_result || 'never';
            var successAt = erp.last_success_at || '';
            statusLine.textContent = 'Status: ' + result + '. Last success: ' + (successAt !== '' ? successAt : 'not yet') + '.'
                + (result === 'failed' && erp.last_error_code ? ' Failure: ' + erp.last_error_code + '.' : '')
                + ' Recommended schedule: every ' + (parseInt(erp.interval_minutes, 10) || 30) + ' minutes. No scheduler was installed.';
        }
        if (unlinked) {
            var modules = erp.unlinked || [];
            unlinked.innerHTML = '';
            modules.forEach(function (module) {
                var item = document.createElement('li');
                item.textContent = (module.module_name || '') + ' · ' + (module.module_key || '') + ' · ' + (module.erp_status || '') + ' · not activated';
                unlinked.appendChild(item);
            });
            unlinked.hidden = modules.length === 0;
        }
        if (!body) {
            return;
        }
        if (!products.length) {
            body.innerHTML = '';
            if (scroll) {
                scroll.hidden = true;
            }
            if (empty) {
                empty.hidden = false;
            }
            if (count) {
                count.textContent = '0 products';
                count.setAttribute('data-total', '0');
            }
            return;
        }
        if (scroll) {
            scroll.hidden = false;
        }
        if (empty) {
            empty.hidden = true;
        }
        var token = text(csrf());
        var html = products.map(function (product) {
            var active = String(product.status || '').toLowerCase() === 'active';
            var description = product.description || '';
            var search = ((product.product_code || '') + ' ' + (product.product_name || '') + ' ' + description).toLowerCase();
            var actions = '';
            if (product.is_global) {
                actions = '<span class="cs-prod-status cs-prod-shared">Shared Product</span>';
            } else if (canManage) {
                var enroll = '';
                if (product.erp_key) {
                    enroll = '<form method="post" action="' + text(enrollUrl) + '">'
                        + '<input type="hidden" name="rise_csrf_token" value="' + token + '">'
                        + '<input type="hidden" name="source_module" value="' + text(product.product_code || '') + '">'
                        + '<input type="hidden" name="action" value="' + (product.linked ? 'refresh' : 'link') + '">'
                        + '<button type="submit" class="cs-prod-btn ghost">' + (product.linked ? 'Refresh ERP' : 'Link ERP module') + '</button></form>';
                }
                actions = '<div class="cs-prod-actions">' + enroll
                    + '<button type="button" class="cs-prod-btn ghost" data-edit="1">Edit</button>'
                    + '<form method="post" action="' + text(deleteBase + '/' + product.id) + '" onsubmit="return confirm(\'Remove this product?\');">'
                    + '<input type="hidden" name="rise_csrf_token" value="' + token + '">'
                    + '<button type="submit" class="cs-prod-btn danger">Remove</button></form></div>';
            }
            return '<tr data-search="' + text(search) + '" data-status="' + (active ? 'active' : 'inactive') + '">'
                + '<td><span class="cs-prod-code">' + text(product.product_code || '') + '</span></td>'
                + '<td><span class="cs-prod-name">' + text(product.product_name || '') + '</span></td>'
                + '<td><span class="cs-prod-desc" title="' + text(description) + '">' + (description !== '' ? text(description) : '—') + '</span></td>'
                + '<td>' + (product.product_type ? text(product.product_type) : '—') + '</td>'
                + '<td>' + (product.erp_module_id ? text(product.erp_module_id) : '—') + '</td>'
                + '<td>' + text(product.erp_status || 'Not synchronized') + '</td>'
                + '<td><span class="cs-prod-status ' + (active ? 'is-active' : 'is-inactive') + '">' + (active ? 'Enabled for support' : 'Registered, support disabled') + '</span></td>'
                + '<td class="actions">' + actions + '</td></tr>';
        }).join('');
        body.innerHTML = html;
        Array.prototype.forEach.call(body.rows, function (row, index) {
            var button = row.querySelector('[data-edit]');
            if (!button) {
                return;
            }
            button.addEventListener('click', function () {
                if (typeof openEditModal === 'function') {
                    openEditModal(products[index]);
                }
            });
        });
        if (count) {
            count.setAttribute('data-total', String(products.length));
        }
        if (window.csApplyProductFilter) {
            window.csApplyProductFilter();
        }
    }

    function load() {
        if (errorBox) {
            errorBox.hidden = true;
        }
        if (scroll) {
            scroll.hidden = false;
        }
        if (body) {
            body.innerHTML = '<tr data-placeholder="1"><td colspan="8">Loading products…</td></tr>';
        }
        fetch(endpoint, {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        }).then(function (response) {
            var type = response.headers.get('Content-Type') || '';
            if (response.status === 401 || type.indexOf('application/json') === -1) {
                showError(response.status === 401 ? 'Sign in again to load products.' : 'The product service did not return data.', response.status === 401 || response.status === 403);
                return null;
            }
            return response.json().then(function (payload) {
                return { status: response.status, payload: payload };
            });
        }).then(function (result) {
            if (!result) {
                return;
            }
            if (!result.payload || result.payload.success !== true || !result.payload.data) {
                var denied = result.status === 403;
                showError((result.payload && result.payload.message) || (denied ? 'You do not have permission to view products.' : 'The product list is unavailable.'), denied);
                return;
            }
            render(result.payload.data);
        }).catch(function () {
            showError('The product list is unavailable. Navigation and permitted actions remain available.', false);
        });
    }

    var retry = document.getElementById('csProdRetry');
    if (retry) {
        retry.addEventListener('click', load);
    }
    load();
})();
<?php endif; ?>
</script>
