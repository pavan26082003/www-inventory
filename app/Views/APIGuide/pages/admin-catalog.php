<?php

if (!empty($adminCatalogUrl)) {
    ?>
    <div data-ag-admin-panel data-url="<?= esc((string) $adminCatalogUrl, 'attr') ?>" data-unavailable="Manage Catalogue could not be loaded.">
        <div class="ag-note" data-ag-admin-status>Loading catalogue…</div>
    </div>
    <?php
    return;
}

$adminModules = isset($adminModules) && is_array($adminModules)
    ? $adminModules
    : array();
$canAdministerAPIGuide = !empty($canAdministerAPIGuide);
$canAddAPIGuideModule = !empty($canAddAPIGuideModule);
$canEditAPIGuideModule = !empty($canEditAPIGuideModule);
$canAddAPIGuideAPI = !empty($canAddAPIGuideAPI);
$canEditAPIGuideAPI = !empty($canEditAPIGuideAPI);
$canImportAPIGuideAPI = !empty($canImportAPIGuideAPI);
$canArchiveAPIGuideModule = !empty($canArchiveAPIGuideModule);
$canRestoreAPIGuideModule = !empty($canRestoreAPIGuideModule);
$canDeleteAPIGuideModule = !empty($canDeleteAPIGuideModule);
$canDeleteAPIGuideSoftware = !empty($canDeleteAPIGuideSoftware);
$canDeleteAPIGuideAPI = !empty($canDeleteAPIGuideAPI);
$canAddAPIGuideModuleZip = !empty($canAddAPIGuideModuleZip);

/*
 * Keep modules with one or more APIs at the top.
 * Move all 0-API modules to the bottom while preserving
 * the existing order inside each group.
 */
$modulesWithApis = array();
$modulesWithoutApis = array();

foreach ($adminModules as $module) {
    $moduleEndpoints =
        isset($module['endpoints'])
        && is_array($module['endpoints'])
            ? $module['endpoints']
            : array();

    if (count($moduleEndpoints) > 0) {
        $modulesWithApis[] = $module;
    } else {
        $modulesWithoutApis[] = $module;
    }
}

$adminModules = array_merge(
    $modulesWithApis,
    $modulesWithoutApis
);

/*
 * Sales and CRM stay separate ag_modules rows and render as their own cards.
 */
foreach ($adminModules as $i => $adminModuleRow) {
    if (!is_array($adminModuleRow)) {
        continue;
    }

    $adminModules[$i]['endpoint_count'] = isset($adminModuleRow['endpoints'])
        && is_array($adminModuleRow['endpoints'])
            ? count($adminModuleRow['endpoints'])
            : 0;
}

$adminSoftwareGroups = (new \App\Services\APIGuide\APIGuideSoftwareHierarchy())
    ->groupErpModulesForDisplay($adminModules);

?>

<style>
    .ag-catalog-module {
        margin-bottom: 14px;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        background: #ffffff;
        overflow: hidden;
    }

    .ag-catalog-software-group {
        margin-bottom: 14px;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        background: #ffffff;
        overflow: hidden;
    }

    .ag-catalog-software-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 18px;
        padding: 18px 20px;
        border-bottom: 1px solid #eef0f3;
    }

    .ag-catalog-software-head h2 {
        margin: 0;
        font-size: 16px;
    }

    .ag-catalog-software-head .ag-catalog-count {
        color: #6b7280;
        font-size: 12px;
        font-weight: 700;
    }

    .ag-catalog-software-children {
        padding: 10px 12px 12px;
        background: #fafafa;
    }

    .ag-catalog-software-children .ag-catalog-module-nested {
        margin-bottom: 10px;
        background: #ffffff;
    }

    .ag-catalog-software-children .ag-catalog-module-nested:last-child {
        margin-bottom: 0;
    }

    .ag-catalog-summary {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 18px;
        padding: 18px 20px;
        cursor: pointer;
        list-style: none;
        user-select: none;
    }

    .ag-catalog-summary::-webkit-details-marker {
        display: none;
    }

    .ag-catalog-summary-left {
        display: flex;
        align-items: center;
        min-width: 0;
        gap: 14px;
    }

    .ag-catalog-chevron {
        width: 30px;
        height: 30px;
        flex: 0 0 30px;

        display: inline-flex;
        align-items: center;
        justify-content: center;

        border: 1px solid #e5e7eb;
        border-radius: 8px;

        font-size: 15px;
        line-height: 1;

        transition:
            transform .18s ease,
            background-color .18s ease;
    }

    .ag-catalog-module[open] .ag-catalog-chevron {
        transform: rotate(180deg);
    }

    .ag-catalog-module-info {
        min-width: 0;
    }

    .ag-catalog-module-info h2 {
        margin: 0 0 6px;

        color: #22113d;

        font-size: 17px;
        font-weight: 700;
        line-height: 1.3;
    }

    .ag-catalog-module-meta {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 7px;

        color: #6b7280;
        font-size: 12px;
    }

    .ag-catalog-module-meta code {
        padding: 0;
        color: inherit;
        background: transparent;
        font-size: inherit;
    }

    .ag-catalog-count {
        display: inline-flex;
        align-items: center;
        justify-content: center;

        min-height: 24px;
        padding: 2px 9px;

        border-radius: 999px;

        background: var(--theme-soft-bg-2);
        color: var(--theme-soft-text);

        font-size: 10px;
        font-weight: 800;
        white-space: nowrap;
    }

    /*
     * ACTIVE is intentionally not displayed.
     * Only exceptional states are shown.
     */
    .ag-catalog-state {
        display: inline-flex;
        align-items: center;
        justify-content: center;

        min-height: 24px;
        padding: 2px 8px;

        border-radius: 999px;

        background: #f3f4f6;
        color: #4b5563;

        font-size: 9px;
        font-weight: 800;
        letter-spacing: .03em;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .ag-catalog-state.archived {
        background: #fff7ed;
        color: #c2410c;
    }

    .ag-catalog-state.inactive {
        background: #f3f4f6;
        color: #6b7280;
    }

    .ag-catalog-state.coming_soon {
        background: #eff6ff;
        color: #2563eb;
    }

    .ag-catalog-summary-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        flex-wrap: wrap;

        gap: 8px;

        flex: 0 0 auto;
    }

    .ag-catalog-summary-actions form {
        margin: 0;
    }

    .ag-button.ag-danger {
        border-color: #fecaca;
        background: #ffffff;
        color: #b91c1c;
    }

    .ag-button.ag-danger:hover {
        background: #fef2f2;
    }

    .ag-button.ag-warning {
        border-color: #fed7aa;
        background: #ffffff;
        color: #c2410c;
    }

    .ag-button.ag-warning:hover {
        background: #fff7ed;
    }

    .ag-catalog-endpoints {
        border-top: 1px solid #e5e7eb;
        background: #fbfbfd;
    }

    .ag-catalog-endpoints-scroll {
        max-width: 100%;
        overflow: visible;
    }

    .ag-catalog-endpoint-item small {
        overflow-wrap: anywhere;
    }

    .ag-catalog-endpoint-item {
        display: flex;
        align-items: center;
        gap: 10px;
        border-bottom: 1px solid #e5e7eb;
        background: #fff;
        padding-right: 12px;
    }

    .ag-catalog-endpoint-item:first-child {
        border-top: 0;
    }

    .ag-catalog-endpoints .ag-endpoint-row {
        flex: 1;
        min-width: 0;
        margin: 0;
        border: 0;
        border-radius: 0;
    }

    .ag-catalog-endpoint-item .ag-button {
        flex-shrink: 0;
    }

    .ag-catalog-endpoint-item form {
        display: flex;
        margin: 0;
    }

    .ag-catalog-group-block {
        padding: 6px 0;
        border-bottom: 1px solid #eef0f3;
    }

    .ag-catalog-group-block:last-child {
        border-bottom: 0;
    }

    .ag-catalog-group-title {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 8px 12px;
        font-size: 12px;
        font-weight: 700;
        color: #4b5563;
        cursor: pointer;
        list-style: none;
        user-select: none;
    }

    .ag-catalog-group-name {
        min-width: 0;
    }

    .ag-catalog-group-actions {
        margin-left: auto;
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        justify-content: flex-end;
    }

    .ag-catalog-more {
        position: relative;
    }

    .ag-catalog-more > summary {
        list-style: none;
        width: 32px;
        height: 32px;
        border: 1px solid var(--ux-border, #e5e7eb);
        border-radius: 8px;
        background: #fff;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
    }

    .ag-catalog-more > summary::-webkit-details-marker {
        display: none;
    }

    .ag-catalog-more-menu {
        position: absolute;
        right: 0;
        top: 36px;
        z-index: 5;
        padding: 8px;
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
    }

    .ag-catalog-group-title::-webkit-details-marker {
        display: none;
    }

    .ag-catalog-group-chevron {
        display: inline-block;
        width: 1em;
        line-height: 1;
        transition: transform .18s ease;
    }

    .ag-catalog-group-block[open] > .ag-catalog-group-title .ag-catalog-group-chevron {
        transform: rotate(90deg);
    }

    .ag-catalog-empty-inline {
        padding: 8px 12px 12px;
    }

    .ag-catalog-empty {
        padding: 18px 20px;

        color: #6b7280;

        font-size: 13px;
        line-height: 1.5;
    }

    .ag-catalog-module.ag-zero-apis {
        background: #fcfcfd;
    }

    .ag-catalog-module.ag-zero-apis
    .ag-catalog-count {
        background: var(--theme-soft-bg);
        color: var(--theme-soft-text);
    }

    /*
     * Users is a protected/common platform module.
     * Keep it visible, but do not expose module management actions.
     */
    .ag-catalog-module.ag-protected-module {
        background: #ffffff;
    }

    body.ag-dark .ag-catalog-module {
        background: #111827;
        border-color: #334155;
    }

    body.ag-dark
    .ag-catalog-module.ag-zero-apis {
        background: #111827;
    }

    body.ag-dark
    .ag-catalog-module-info h2 {
        color: #f8fafc;
    }

    body.ag-dark .ag-catalog-chevron {
        border-color: #475569;
    }

    body.ag-dark .ag-catalog-module-meta {
        color: #94a3b8;
    }

    body.ag-dark .ag-catalog-count {
        background: var(--theme-soft-bg-2);
        color: var(--theme-soft-text);
    }

    body.ag-dark .ag-catalog-state {
        background: #1f2937;
        color: #cbd5e1;
    }

    body.ag-dark
    .ag-catalog-state.archived {
        background: #431407;
        color: #fdba74;
    }

    body.ag-dark
    .ag-catalog-state.coming_soon {
        background: #172554;
        color: #93c5fd;
    }

    body.ag-dark .ag-catalog-endpoints {
        border-color: #334155;
        background: #0f172a;
    }

    body.ag-dark .ag-button.ag-danger,
    body.ag-dark .ag-button.ag-warning {
        background: transparent;
    }

    @media (max-width: 1100px) {
        .ag-catalog-summary {
            align-items: flex-start;
            flex-direction: column;
        }

        .ag-catalog-summary-actions {
            width: 100%;
            justify-content: flex-start;
            padding-left: 44px;
        }
    }
    /* ZIP importer stays inside the existing Manage Catalogue card. */
    .ag-zip-new-card,
    .ag-zip-module-panel { min-width: 0; max-width: 100%; box-sizing: border-box; }
    .ag-zip-new-card > .ag-catalog-summary { align-items: center; }
    .ag-zip-summary-text { display: flex; flex-direction: column; gap: 3px; min-width: 0; }
    .ag-zip-summary-text strong { font-size: 14px; color: var(--text); }
    .ag-zip-summary-text small { font-size: 11px; color: var(--muted); font-weight: 400; }
    .ag-zip-body { padding: 16px 20px 18px; min-width: 0; box-sizing: border-box; }
    .ag-zip-form { width: 100%; max-width: 820px; margin: 0; min-width: 0; box-sizing: border-box; }
    .ag-zip-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px 16px; }
    .ag-zip-fields label { display: block; min-width: 0; max-width: 100%; }
    .ag-zip-fields label > span { display: block; margin-bottom: 5px; font-size: 11px; font-weight: 700; color: var(--muted); }
    .ag-zip-fields input { box-sizing: border-box; width: 100%; min-width: 0; max-width: 100%; }
    .ag-zip-fields input[type=file] { padding: 7px; font-size: 12px; overflow: hidden; }
    .ag-zip-fields .ag-zip-wide { grid-column: 1 / -1; }
    .ag-zip-actions { display: flex; justify-content: flex-end; margin-top: 14px; padding-top: 12px; border-top: 1px solid var(--line); }
    .ag-zip-note { margin: 10px 0 0; font-size: 11px; line-height: 1.5; color: var(--muted); }
    /* File guidance is informational only and remains inside the ZIP form. */
    .ag-zip-required { margin: 8px 0 0; font-size: 12px; line-height: 1.55; color: var(--muted); overflow-wrap: anywhere; }
    .ag-zip-required strong { color: var(--text); }
    .ag-zip-help { margin: 10px 0 0; border: 1px solid var(--line); border-radius: 6px; overflow: hidden; background: var(--soft); max-width: 100%; box-sizing: border-box; }
    .ag-zip-help > summary { cursor: pointer; padding: 9px 11px; font-size: 12px; font-weight: 600; color: var(--text); }
    .ag-zip-help-content { padding: 1px 11px 11px; font-size: 12px; line-height: 1.55; color: var(--muted); overflow-wrap: anywhere; }
    .ag-zip-help-content p { margin: 6px 0; }
    .ag-zip-help-content strong { color: var(--text); }
    .ag-zip-help-content code { font-size: 11px; overflow-wrap: anywhere; }
    .ag-zip-help-example { padding: 9px; border: 1px solid var(--line); border-radius: 6px; overflow-x: auto; max-width: 100%; font-size: 11px; line-height: 1.6; background: var(--soft); color: var(--text); white-space: pre; }
    .ag-zip-module-panel { margin: 10px 14px; border: 1px solid var(--line); border-radius: 8px; background: var(--soft); overflow: hidden; }
    .ag-zip-module-panel > summary { padding: 11px 14px; cursor: pointer; font-size: 12px; font-weight: 700; color: var(--text); list-style: none; }
    .ag-zip-module-panel > summary::-webkit-details-marker { display: none; }
    .ag-zip-module-panel > summary::before { content: '+'; display: inline-block; width: 17px; color: var(--theme-soft-text); }
    .ag-zip-module-panel[open] > summary::before { content: '\2212'; }
    .ag-zip-module-body { padding: 12px 14px 14px; border-top: 1px solid var(--line); }
    @media (max-width: 700px) {
        .ag-zip-fields { grid-template-columns: minmax(0, 1fr); }
        .ag-zip-fields .ag-zip-wide { grid-column: auto; }
        .ag-zip-body { padding: 14px; }
        .ag-zip-new-card > .ag-catalog-summary { gap: 8px; }
    }
</style>


<section>

    <div class="ag-admin-heading">

        <div>

            <p class="ag-eyebrow">
                ADMIN / DEVELOPER
            </p>

            <h1>
                Manage API Catalogue
            </h1>

            <p class="ag-lead">
                Upload source ZIPs to discover and register API documentation automatically.
            </p>

        </div>


        <div class="ag-admin-actions">



        </div>

    </div>


    <?php if (!empty($canAddAPIGuideModule) && $canImportAPIGuideAPI && $canAddAPIGuideAPI && $canAddAPIGuideGroup): ?>
        <details class="ag-catalog-module ag-zip-new-card">
            <summary class="ag-catalog-summary">
                <span class="ag-zip-summary-text"><strong>Add New Software</strong><small>Import documented endpoints from a software API source ZIP.</small></span>
                <span class="ag-button primary">+ Add Software ZIP</span>
            </summary>
            <div class="ag-catalog-endpoints ag-zip-body">
                <form method="post" enctype="multipart/form-data"
                      action="<?= esc(site_url('api-guide/api/import/zip')) ?>"
                      class="ag-admin-form ag-zip-form">
                    <?= function_exists('csrf_field') ? csrf_field() : '' ?>
                    <input type="hidden" name="import_mode" value="software">
                    <div class="ag-zip-fields">
                        <label><span>Software name</span>
                            <input name="software_name" type="text" maxlength="100" required placeholder="Fleet Management">
                        </label>
                        <label><span>ERP Access Module Key</span>
                            <input name="access_module_key" type="text" maxlength="80" required placeholder="fleet_management">
                        </label>
                        <label class="ag-zip-wide"><span>Software API ZIP</span>
                            <input name="api_zip" type="file" accept=".zip,application/zip" required>
                        </label>
                    </div>
                    <p class="ag-zip-required"><strong>Required in the ZIP:</strong> software API route definitions and the matching API controller PHP files.</p>
                    <p class="ag-zip-note"><button type="button" class="ag-button" data-ag-zip-setup-help>ZIP Setup Help</button></p>
                    <details class="ag-zip-help">
                        <summary>Which files should I upload?</summary>
                        <div class="ag-zip-help-content">
                            <p><strong>Required:</strong> CodeIgniter route file(s) containing explicit <code>$routes-&gt;get/post/put/patch/delete(...)</code> definitions, plus the corresponding controller PHP classes and methods for the software you are importing.</p>
                            <p><strong>Optional:</strong> relevant service and model PHP files used by those controllers. These may help infer request/response metadata.</p>
                            <p><strong>Do not include:</strong> <code>.env</code>, API keys, passwords, database SQL/backups, views, CSS, JavaScript, or unrelated project files. No CSV or <code>openapi.json</code> is needed.</p>
                            <p><strong>Example software ZIP contents:</strong></p>
                            <pre class="ag-zip-help-example">app/Config/FleetRoutes.php
API/V1/Fleet/VehicleApiController.php
API/V1/Fleet/TripApiController.php
app/Services/Fleet/VehicleService.php (optional)</pre>
                            <p>The importer reads the route/controller code without running it. Only supported, confidently matched new APIs are imported; other findings are reported.</p>
                        </div>
                    </details>
                    <div class="ag-zip-actions"><button class="ag-button primary" type="submit">Import Software ZIP</button></div>
                    <p class="ag-zip-note">API paths are detected from routes in the ZIP. New supported contracts are imported as Beta; existing software and ERP subscriptions are unchanged.</p>
                </form>
            </div>
        </details>
    <?php endif; ?>

    <?php $agZipReport = session()->get('ag_zip_report'); session()->remove('ag_zip_report'); ?>
    <?php if (is_array($agZipReport)): ?>
        <div class="ag-note" role="status">
            <strong><?= esc((string) ($agZipReport['message'] ?? 'ZIP import finished.')) ?></strong>
            <?php $agZipSummary = isset($agZipReport['summary']) && is_array($agZipReport['summary']) ? $agZipReport['summary'] : array(); ?>
            <?php if ($agZipSummary): ?>
                <p>Discovered <?= (int) ($agZipSummary['discovered'] ?? 0) ?>,
                   imported <?= (int) ($agZipSummary['imported'] ?? 0) ?>,
                   duplicates skipped <?= (int) ($agZipSummary['duplicates'] ?? 0) ?>,
                   incomplete documentation filled <?= (int) ($agZipSummary['documentation_filled'] ?? 0) ?>,
                   partial contracts <?= count((array) ($agZipSummary['partial_contracts'] ?? array())) ?>,
                   missing success contracts <?= count((array) ($agZipSummary['missing_success'] ?? array())) ?>,
                   missing dependencies <?= count((array) ($agZipSummary['missing_dependencies'] ?? array())) ?>,
                   excluded page routes <?= (int) ($agZipSummary['excluded_pages'] ?? 0) ?>,
                   unresolved <?= (int) ($agZipSummary['unresolved'] ?? 0) ?>,
                   ownership mismatches <?= (int) ($agZipSummary['ownership_mismatch'] ?? 0) ?>,
                   unsupported <?= (int) ($agZipSummary['unsupported'] ?? 0) ?>,
                   need attention <?= (int) ($agZipSummary['needs_attention'] ?? 0) ?>.</p>
            <?php endif; ?>
            <?php foreach (array_slice((array) ($agZipSummary['errors'] ?? array()), 0, 12) as $zipError): ?>
                <p><?= esc((string) $zipError) ?></p>
            <?php endforeach; ?>
            <?php foreach (array_slice((array) ($agZipSummary['warnings'] ?? array()), 0, 5) as $zipWarning): ?>
                <p><?= esc((string) $zipWarning) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (empty($adminModules)): ?>
        <?php
        $catalogueEmptyMessage = isset($catalogueEmptyMessage) && trim((string) $catalogueEmptyMessage) !== ''
            ? trim((string) $catalogueEmptyMessage)
            : 'No API catalogue modules have been created yet.';
        if (
            isset($catalogueEmptyReason)
            && (string) $catalogueEmptyReason === 'no_software_assigned'
        ) {
            $catalogueEmptyMessage = 'No software assigned';
        }
        ?>
        <div class="ag-note">
            <?= esc($catalogueEmptyMessage) ?>
        </div>

    <?php else: ?>


        <?php foreach ($adminSoftwareGroups as $group): ?>
            <?php if (!is_array($group)) { continue; } ?>

            <?php if (!empty($group['is_group'])): ?>
                <?php
                $groupChildren = isset($group['children']) && is_array($group['children'])
                    ? $group['children']
                    : array();
                ?>
                <?php foreach ($groupChildren as $childModule): ?>
                    <?= view(
                        'APIGuide/partials/admin-catalog-module',
                        array(
                            'module' => $childModule,
                            'catalogModuleNested' => false,
                            'canAddAPIGuideModule' => $canAddAPIGuideModule,
                            'canAddAPIGuideGroup' => !empty($canAddAPIGuideGroup),
                            'canAddAPIGuideModuleZip' => $canAddAPIGuideModuleZip,
                            'canAddAPIGuideAPI' => $canAddAPIGuideAPI,
                            'canEditAPIGuideAPI' => $canEditAPIGuideAPI,
                            'canImportAPIGuideAPI' => $canImportAPIGuideAPI,
                            'canArchiveAPIGuideModule' => $canArchiveAPIGuideModule,
                            'canRestoreAPIGuideModule' => $canRestoreAPIGuideModule,
                            'canDeleteAPIGuideModule' => $canDeleteAPIGuideModule,
                            'canDeleteAPIGuideAPI' => $canDeleteAPIGuideAPI,
                            'canDeleteAPIGuideSoftware' => $canDeleteAPIGuideSoftware,
                        )
                    ) ?>
                <?php endforeach; ?>
            <?php else: ?>
                <?php
                $module = isset($group['module']) && is_array($group['module'])
                    ? $group['module']
                    : (
                        isset($group['children'][0]) && is_array($group['children'][0])
                            ? $group['children'][0]
                            : array()
                    );
                ?>
                <?= view(
                    'APIGuide/partials/admin-catalog-module',
                    array(
                        'module' => $module,
                        'catalogModuleNested' => false,
                        'canAddAPIGuideModule' => $canAddAPIGuideModule,
                        'canAddAPIGuideGroup' => !empty($canAddAPIGuideGroup),
                        'canAddAPIGuideModuleZip' => $canAddAPIGuideModuleZip,
                        'canAddAPIGuideAPI' => $canAddAPIGuideAPI,
                        'canEditAPIGuideAPI' => $canEditAPIGuideAPI,
                        'canImportAPIGuideAPI' => $canImportAPIGuideAPI,
                        'canArchiveAPIGuideModule' => $canArchiveAPIGuideModule,
                        'canRestoreAPIGuideModule' => $canRestoreAPIGuideModule,
                        'canDeleteAPIGuideModule' => $canDeleteAPIGuideModule,
                        'canDeleteAPIGuideAPI' => $canDeleteAPIGuideAPI,
                        'canDeleteAPIGuideSoftware' => $canDeleteAPIGuideSoftware,
                    )
                ) ?>
            <?php endif; ?>
        <?php endforeach; ?>


    <?php endif; ?>

</section>

<div
    class="ag-modal-backdrop"
    id="agDeleteSoftwareModal"
    hidden
    data-ag-delete-software-modal
>
    <div
        class="ag-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="agDeleteSoftwareTitle"
        style="width:min(520px,100%)"
    >
        <div class="ag-modal-head">
            <h2 id="agDeleteSoftwareTitle">Delete Software</h2>
            <button
                type="button"
                class="ag-modal-close"
                data-ag-delete-software-cancel
                aria-label="Close"
            >×</button>
        </div>
        <div class="ag-modal-body">
            <p class="ag-modal-msg error" style="margin-top:0">
                This permanently deletes API Guide documentation for this software.
                ERP subscriptions, Control Center grants, and business databases are not changed.
            </p>
            <div class="ag-modal-field">
                <span>Software</span>
                <strong id="agDeleteSoftwareName">—</strong>
            </div>
            <div class="ag-modal-field">
                <span>Modules</span>
                <strong id="agDeleteSoftwareModules">0</strong>
            </div>
            <div class="ag-modal-field">
                <span>Endpoints</span>
                <strong id="agDeleteSoftwareEndpoints">0</strong>
            </div>
            <div class="ag-modal-field">
                <span>Request parameters</span>
                <strong id="agDeleteSoftwareParams">0</strong>
            </div>
            <div class="ag-modal-field">
                <span>Response records</span>
                <strong id="agDeleteSoftwareResponses">0</strong>
            </div>
            <label class="ag-modal-label" for="agDeleteSoftwareTypedName" style="margin-top:14px">
                Type the exact software name to confirm
            </label>
            <input
                type="text"
                id="agDeleteSoftwareTypedName"
                class="ag-modal-input"
                autocomplete="off"
                spellcheck="false"
            >
            <p class="ag-modal-lead" id="agDeleteSoftwareHint" style="margin-top:8px">
                Final deletion stays disabled until the name matches exactly.
            </p>
        </div>
        <div class="ag-modal-foot">
            <button
                type="button"
                class="ag-button"
                data-ag-delete-software-cancel
            >Cancel</button>
            <button
                type="button"
                class="ag-button ag-danger"
                id="agDeleteSoftwareConfirm"
                disabled
            >Delete permanently</button>
        </div>
    </div>
</div>

<script>
(function () {
    'use strict';

    /*
     * Action buttons live inside <summary>.
     * Prevent them from toggling the module accordion.
     */
    Array.prototype.forEach.call(
        document.querySelectorAll(
            '[data-catalog-actions]'
        ),
        function (actions) {

            actions.addEventListener(
                'click',
                function (event) {
                    event.stopPropagation();
                }
            );

            actions.addEventListener(
                'keydown',
                function (event) {
                    event.stopPropagation();
                }
            );

        }
    );

    (function bindDeleteSoftwareDialog() {
        var modal = document.getElementById('agDeleteSoftwareModal');
        var nameEl = document.getElementById('agDeleteSoftwareName');
        var modulesEl = document.getElementById('agDeleteSoftwareModules');
        var endpointsEl = document.getElementById('agDeleteSoftwareEndpoints');
        var paramsEl = document.getElementById('agDeleteSoftwareParams');
        var responsesEl = document.getElementById('agDeleteSoftwareResponses');
        var typedInput = document.getElementById('agDeleteSoftwareTypedName');
        var confirmBtn = document.getElementById('agDeleteSoftwareConfirm');
        var activeForm = null;
        var expectedName = '';

        if (!modal || !typedInput || !confirmBtn) {
            return;
        }

        function closeModal() {
            modal.hidden = true;
            activeForm = null;
            expectedName = '';
            typedInput.value = '';
            confirmBtn.disabled = true;
        }

        function syncConfirmEnabled() {
            confirmBtn.disabled = String(typedInput.value) !== expectedName;
        }

        Array.prototype.forEach.call(
            document.querySelectorAll('[data-ag-delete-software-open]'),
            function (button) {
                button.addEventListener('click', function (event) {
                    event.preventDefault();
                    event.stopPropagation();
                    var formId = button.getAttribute('data-ag-delete-software-open') || '';
                    var form = formId ? document.getElementById(formId) : null;
                    if (!form) {
                        return;
                    }
                    activeForm = form;
                    expectedName = String(form.getAttribute('data-software-name') || '');
                    nameEl.textContent = expectedName || '—';
                    modulesEl.textContent = String(form.getAttribute('data-module-count') || '0');
                    endpointsEl.textContent = String(form.getAttribute('data-endpoint-count') || '0');
                    paramsEl.textContent = String(form.getAttribute('data-parameter-count') || '0');
                    responsesEl.textContent = String(form.getAttribute('data-response-count') || '0');
                    typedInput.value = '';
                    confirmBtn.disabled = true;
                    modal.hidden = false;
                    window.setTimeout(function () {
                        typedInput.focus();
                    }, 30);
                });
            }
        );

        typedInput.addEventListener('input', syncConfirmEnabled);
        typedInput.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                if (!confirmBtn.disabled) {
                    confirmBtn.click();
                }
            }
            if (event.key === 'Escape') {
                closeModal();
            }
        });

        Array.prototype.forEach.call(
            document.querySelectorAll('[data-ag-delete-software-cancel]'),
            function (cancelBtn) {
                cancelBtn.addEventListener('click', function (event) {
                    event.preventDefault();
                    closeModal();
                });
            }
        );

        modal.addEventListener('click', function (event) {
            if (event.target === modal) {
                closeModal();
            }
        });

        confirmBtn.addEventListener('click', function (event) {
            event.preventDefault();
            var form = activeForm;
            var name = expectedName;
            if (!form || String(typedInput.value) !== name) {
                return;
            }
            var hidden = form.querySelector('[data-ag-delete-confirm-name]');
            if (hidden) {
                hidden.value = name;
            }
            closeModal();
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                form.submit();
            }
        });
    }());

    /*
     * Edit API is a sibling of the documentation row link.
     * Keep the two actions independent.
     */
    Array.prototype.forEach.call(
        document.querySelectorAll('[data-catalog-edit-api]'),
        function (editLink) {
            editLink.addEventListener('click', function (event) {
                event.stopPropagation();
            });
        }
    );

    /*
     * One Software open at a time. Sales and CRM are independent cards.
     * Opening one closes the others and their modules. Clicking the open
     * card again collapses it.
     */
    function agCloseDetails(item) {
        if (!item || !item.open) {
            return;
        }
        try {
            item.open = false;
        } catch (eClose) {
            item.removeAttribute('open');
        }
    }

    function agCloseSoftwareGroups(software) {
        if (!software) {
            return;
        }
        Array.prototype.forEach.call(
            software.querySelectorAll('details[data-catalog-group]'),
            agCloseDetails
        );
    }

    var softwareCards = document.querySelectorAll('details[data-catalog-module]');
    Array.prototype.forEach.call(softwareCards, function (card) {
        card.addEventListener('toggle', function () {
            if (!card.open) {
                agCloseSoftwareGroups(card);
                return;
            }
            Array.prototype.forEach.call(softwareCards, function (other) {
                if (other === card) {
                    return;
                }
                agCloseSoftwareGroups(other);
                agCloseDetails(other);
            });
        });
    });

    Array.prototype.forEach.call(
        document.querySelectorAll('details[data-catalog-group]'),
        function (group) {
            group.addEventListener('toggle', function () {
                if (!group.open) {
                    return;
                }
                var software = group.parentNode;
                while (software && software.getAttribute && software.getAttribute('data-catalog-module') === null) {
                    software = software.parentNode;
                }
                if (!software || !software.getAttribute) {
                    return;
                }
                Array.prototype.forEach.call(
                    software.querySelectorAll('details[data-catalog-group]'),
                    function (other) {
                        if (other !== group) {
                            agCloseDetails(other);
                        }
                    }
                );
            });
        }
    );

    /*
     * Deep-link from Edit API breadcrumb / Cancel / Save:
     * /api-guide/admin?software=sales_crm
     * /api-guide/admin?module=hrms
     * /api-guide/admin?module=hrms&group=employees
     */
    (function focusCatalogContext() {
        var params;
        try {
            params = new URLSearchParams(window.location.search || '');
        } catch (e) {
            return;
        }

        var software = String(params.get('software') || '').toLowerCase().trim();
        var moduleSlug = String(params.get('module') || '').toLowerCase().trim();
        var groupSlug = String(params.get('group') || '').toLowerCase().trim();

        if (!software && !moduleSlug && !groupSlug) {
            return;
        }

        var scrollTarget = null;

        if (software) {
            scrollTarget = document.querySelector(
                '[data-catalog-software="' + software.replace(/"/g, '') + '"]'
            );
        }

        if (moduleSlug) {
            var moduleDetails = document.querySelector(
                'details[data-catalog-module="' + moduleSlug.replace(/"/g, '') + '"]'
            );
            if (moduleDetails) {
                try {
                    moduleDetails.open = true;
                } catch (eOpen) {
                    moduleDetails.setAttribute('open', 'open');
                }
                scrollTarget = moduleDetails;

                if (groupSlug) {
                    var groupItem = moduleDetails.querySelector(
                        '[data-catalog-group="' + groupSlug.replace(/"/g, '') + '"]'
                    );
                    if (groupItem) {
                        try {
                            groupItem.open = true;
                        } catch (eGroupOpen) {
                            groupItem.setAttribute('open', 'open');
                        }
                        scrollTarget = groupItem;
                    }
                }
            }
        }

        if (scrollTarget && typeof scrollTarget.scrollIntoView === 'function') {
            window.setTimeout(function () {
                scrollTarget.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }, 50);
        }
    }());

}());
</script>
