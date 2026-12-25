<?php
$editModule = isset($editModule) && is_array($editModule) ? $editModule : array();
$formAction = isset($formAction) ? (string) $formAction : site_url('api-guide/admin/module/create');
$isCreate = empty($editModule['id']);
$oldValue = function ($key, $fallback = '') {
    if (function_exists('old')) {
        $value = old($key);
        if ($value !== null && $value !== '') {
            return (string) $value;
        }
    }

    return (string) $fallback;
};
?>
<?php if ($isCreate): ?>
<section class="ag-add-software">
    <div class="ag-api-breadcrumb">
        <a href="<?= esc(site_url('api-guide/admin')) ?>">Manage Catalogue</a>
        <span>/</span>
        <strong>Add Software</strong>
    </div>
    <h1>Add Software</h1>
    <form class="ag-admin-form" method="post" action="<?= esc($formAction) ?>" autocomplete="off">
        <?= function_exists('csrf_field') ? csrf_field() : '' ?>
        <label class="ag-add-field">
            <span>Software Name *</span>
            <input name="software_name" required maxlength="160" value="<?= esc($oldValue('software_name')) ?>" placeholder="Warehouse Management" autocomplete="off">
        </label>
        <label class="ag-add-field">
            <span>ERP Access Module Key *</span>
            <input name="access_module_key" required maxlength="80" value="<?= esc($oldValue('access_module_key')) ?>" placeholder="warehouse_management" pattern="[a-z][a-z0-9_]*" title="Lowercase letters, numbers, and underscores" autocomplete="off">
        </label>
        <label class="ag-add-field">
            <span>Description</span>
            <textarea name="description" rows="3" placeholder="Warehouse management APIs." autocomplete="off"><?= esc($oldValue('description')) ?></textarea>
        </label>
        <div class="ag-add-actions">
            <a class="ag-button" href="<?= esc(site_url('api-guide/admin')) ?>">Cancel</a>
            <button class="ag-button primary" type="submit">Add Software</button>
        </div>
    </form>
</section>
<style>
.ag-add-software{max-width:760px}
.ag-add-software h1{margin-bottom:18px}
.ag-add-field{display:block;max-width:520px;margin:0 0 14px}
.ag-add-field span{display:block;margin-bottom:6px;font-size:12px;font-weight:800}
.ag-add-field input,.ag-add-field textarea{width:100%;border:1px solid var(--ux-border,#e5e7eb);border-radius:10px;padding:10px 12px;background:#fff}
.ag-add-field input{height:42px;padding:0 12px}
.ag-add-actions{display:flex;justify-content:flex-end;gap:8px;max-width:520px;margin-top:14px}
</style>
<?php else: ?>
<?php
$canAdministerAPIGuide = !empty($canAdministerAPIGuide);
$moduleStatusOptions = $canAdministerAPIGuide
    ? array('active', 'inactive', 'coming_soon', 'archived')
    : array('active', 'inactive', 'coming_soon');
?>
<section>
    <p class="ag-eyebrow">ADMIN / DEVELOPER</p>
    <h1>Edit Software</h1>
    <form class="ag-admin-form" method="post" action="<?= esc($formAction) ?>" autocomplete="off">
        <div class="ag-form-grid">
            <label>
                <span>Software Name</span>
                <input name="name" required value="<?= esc($editModule['name'] ?? '') ?>">
            </label>
            <label>
                <span>Slug</span>
                <input name="slug" value="<?= esc($editModule['slug'] ?? '') ?>">
            </label>
            <label>
                <span>ERP access module key</span>
                <input name="access_module_key" value="<?= esc($editModule['access_module_key'] ?? '') ?>">
            </label>
            <label>
                <span>Status</span>
                <select name="status">
                    <?php foreach ($moduleStatusOptions as $status): ?>
                        <option
                            value="<?= esc($status) ?>"
                            <?= (($editModule['status'] ?? 'active') === $status) ? 'selected' : '' ?>
                        ><?= esc($status) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <span>Sort order</span>
                <input name="sort_order" type="number" value="<?= esc((string) ($editModule['sort_order'] ?? 100)) ?>">
            </label>
        </div>
        <label class="ag-form-full">
            <span>Description</span>
            <textarea name="description" rows="4"><?= esc($editModule['description'] ?? '') ?></textarea>
        </label>
        <label class="ag-checkbox-label">
            <input type="checkbox" name="is_platform" value="1" <?= !empty($editModule['is_platform']) ? 'checked' : '' ?>>
            <span>Platform / Users module</span>
        </label>
        <div class="ag-form-actions">
            <a class="ag-button" href="<?= esc(site_url('api-guide/admin')) ?>">Cancel</a>
            <button class="ag-button primary" type="submit">Save Software</button>
        </div>
    </form>
</section>
<?php endif; ?>
