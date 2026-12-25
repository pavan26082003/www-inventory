<?php
if (!empty($adminFormUrl)) {
    ?>
    <div data-ag-admin-panel data-url="<?= esc((string) $adminFormUrl, 'attr') ?>" data-unavailable="Manage Catalogue could not be loaded.">
        <div class="ag-note" data-ag-admin-status>Loading catalogue…</div>
    </div>
    <?php
    return;
}
$parentSoftware = isset($parentSoftware) && is_array($parentSoftware)
    ? $parentSoftware
    : array();
$editGroup = isset($editGroup) && is_array($editGroup) ? $editGroup : array();
$formAction = isset($formAction)
    ? (string) $formAction
    : site_url('api-guide/admin');
$editCatalogReturnUrl = isset($editCatalogReturnUrl) && trim((string) $editCatalogReturnUrl) !== ''
    ? (string) $editCatalogReturnUrl
    : site_url('api-guide/admin');

$softwareName = trim((string) ($parentSoftware['name'] ?? 'Software'));
$softwareId = (int) ($parentSoftware['id'] ?? ($editGroup['module_id'] ?? 0));

$nameValue = (string) old('module_name', (string) ($editGroup['name'] ?? ''), false);
$descriptionValue = (string) old(
    'description',
    (string) ($editGroup['description'] ?? ''),
    false
);
$sortOrderValue = (string) old(
    'sort_order',
    (string) ($editGroup['sort_order'] ?? 100),
    false
);
?>
<section>
    <div class="ag-api-breadcrumb">
        <a href="<?= esc(site_url('api-guide/admin')) ?>">Manage Catalogue</a>
        <span>/</span>
        <a href="<?= esc($editCatalogReturnUrl) ?>"><?= esc($softwareName) ?></a>
        <span>/</span>
        <strong>Add Module</strong>
    </div>

    <p class="ag-eyebrow">ADMIN / DEVELOPER</p>
    <h1>Add Module</h1>
    <p class="ag-lead">
        Create a module under <?= esc($softwareName) ?>. This creates an API Guide group only.
    </p>

    <form class="ag-admin-form" method="post" action="<?= esc($formAction) ?>" autocomplete="off">
        <?= function_exists('csrf_field') ? csrf_field() : '' ?>
        <input type="hidden" name="module_id" value="<?= (int) $softwareId ?>">

        <div class="ag-form-grid">
            <label>
                <span>Software</span>
                <input type="text" value="<?= esc($softwareName) ?>" readonly autocomplete="off">
            </label>
            <label>
                <span>Module Name</span>
                <input name="module_name" required value="<?= esc($nameValue) ?>" autocomplete="off">
            </label>
            <label>
                <span>Sort Order</span>
                <input name="sort_order" type="number" value="<?= esc($sortOrderValue) ?>" autocomplete="off">
            </label>
        </div>

        <label class="ag-form-full">
            <span>Description</span>
            <textarea name="description" rows="4" autocomplete="off"><?= esc($descriptionValue) ?></textarea>
        </label>

        <div class="ag-form-actions">
            <a class="ag-button" href="<?= esc($editCatalogReturnUrl) ?>">Cancel</a>
            <button class="ag-button primary" type="submit">Add Module</button>
        </div>
    </form>
</section>
