<?php
/**
 * Single Manage Catalogue software card (real ag_modules row).
 * Terminology: Software = ag_modules, Module = ag_groups, API = ag_endpoints.
 */
$module = isset($module) && is_array($module) ? $module : array();

$moduleId = (int) ($module['id'] ?? 0);
$moduleName = trim((string) ($module['name'] ?? 'Software'));
$moduleSlug = trim((string) ($module['slug'] ?? ''));
$moduleStatus = strtolower(trim((string) ($module['status'] ?? 'active')));
$endpoints = isset($module['endpoints']) && is_array($module['endpoints'])
    ? $module['endpoints']
    : array();
$groups = isset($module['groups']) && is_array($module['groups'])
    ? $module['groups']
    : array();
$endpointCount = count($endpoints);
$isArchived = $moduleStatus === 'archived';
$isZeroApis = $endpointCount === 0;
$isUsersModule = strtolower($moduleSlug) === 'users' || !empty($module['is_platform']);
$showModuleStatus = $moduleStatus !== '' && $moduleStatus !== 'active';
$catalogueCounts = isset($module['catalogue_counts']) && is_array($module['catalogue_counts'])
    ? $module['catalogue_counts']
    : array();
$deleteModuleCount = (int) ($catalogueCounts['module_count'] ?? count($groups));
$deleteEndpointCount = (int) ($catalogueCounts['endpoint_count'] ?? $endpointCount);
$deleteParameterCount = (int) ($catalogueCounts['parameter_count'] ?? 0);
$deleteResponseCount = (int) ($catalogueCounts['response_count'] ?? 0);

$nestedClass = !empty($catalogModuleNested) ? ' ag-catalog-module-nested' : '';
$canAddAPIGuideModule = !empty($canAddAPIGuideModule);
$canAddAPIGuideGroup = !empty($canAddAPIGuideGroup);
$canAddAPIGuideModuleZip = !empty($canAddAPIGuideModuleZip);
$canEditAPIGuideAPI = !empty($canEditAPIGuideAPI);
$canDeleteAPIGuideAPI = !empty($canDeleteAPIGuideAPI);
$canDeleteAPIGuideSoftware = !empty($canDeleteAPIGuideSoftware);

if ($moduleId <= 0) {
    return;
}

/*
 * Group endpoints under Modules (ag_groups) for expanded display.
 */
$groupedEndpoints = array();
$endpointsByGroupId = array();
$ungroupedEndpoints = array();

foreach ($endpoints as $endpoint) {
    if (!is_array($endpoint)) {
        continue;
    }
    $groupId = (int) ($endpoint['group_id'] ?? 0);
    if ($groupId > 0) {
        if (!isset($endpointsByGroupId[$groupId])) {
            $endpointsByGroupId[$groupId] = array();
        }
        $endpointsByGroupId[$groupId][] = $endpoint;
    } else {
        $ungroupedEndpoints[] = $endpoint;
    }
}

foreach ($groups as $groupRow) {
    if (!is_array($groupRow)) {
        continue;
    }
    $groupId = (int) ($groupRow['id'] ?? 0);
    if ($groupId <= 0) {
        continue;
    }
    $groupedEndpoints[] = array(
        'group' => $groupRow,
        'endpoints' => isset($endpointsByGroupId[$groupId])
            ? $endpointsByGroupId[$groupId]
            : array(),
    );
    unset($endpointsByGroupId[$groupId]);
}

foreach ($endpointsByGroupId as $orphanEndpoints) {
    foreach ($orphanEndpoints as $endpoint) {
        $ungroupedEndpoints[] = $endpoint;
    }
}

if (!empty($ungroupedEndpoints)) {
    $groupedEndpoints[] = array(
        'group' => array(
            'id' => 0,
            'name' => 'General',
            'slug' => 'general',
        ),
        'endpoints' => $ungroupedEndpoints,
    );
}
?>

            <details
                class="
        ag-catalog-module<?= esc($nestedClass) ?>
                    <?= $isZeroApis ? 'ag-zero-apis' : '' ?>
                    <?= $isUsersModule ? 'ag-protected-module' : '' ?>
                "
                data-catalog-module="<?= esc($moduleSlug) ?>"
            >
                <summary class="ag-catalog-summary">
                    <div class="ag-catalog-summary-left">
            <span class="ag-catalog-chevron" aria-hidden="true">⌄</span>
                        <div class="ag-catalog-module-info">
                <h2><?= esc($moduleName) ?></h2>
                            <div class="ag-catalog-module-meta">
                                <?php if ($moduleSlug !== ''): ?>
                        <code><?= esc($moduleSlug) ?></code>
                                <?php endif; ?>
                                <?php if ($showModuleStatus): ?>
                        <span class="ag-catalog-state <?= esc($moduleStatus) ?>">
                            <?= esc(str_replace('_', ' ', $moduleStatus)) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <?php if (!$isUsersModule): ?>
            <div class="ag-catalog-summary-actions" data-catalog-actions>


                <?php if ($canDeleteAPIGuideSoftware): ?>
                    <button
                        class="ag-button small ag-danger"
                        type="button"
                        data-ag-delete-software-open="agDeleteSoftware<?= $moduleId ?>"
                    >Delete Software</button>
                            <?php endif; ?>

                            <?php if ($canRestoreAPIGuideModule && $isArchived): ?>
                                <button
                                    class="ag-button small"
                                    type="submit"
                                    form="agRestoreModule<?= $moduleId ?>"
                    >Restore</button>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </summary>

    <?php if (!$isUsersModule && $canDeleteAPIGuideSoftware): ?>
        <form
            id="agDeleteSoftware<?= $moduleId ?>"
            method="post"
            action="<?= esc(site_url('api-guide/admin/module/' . $moduleId . '/delete')) ?>"
            data-ag-delete-software="1"
            data-software-name="<?= esc($moduleName) ?>"
            data-module-count="<?= (int) $deleteModuleCount ?>"
            data-endpoint-count="<?= (int) $deleteEndpointCount ?>"
            data-parameter-count="<?= (int) $deleteParameterCount ?>"
            data-response-count="<?= (int) $deleteResponseCount ?>"
        >
            <?= function_exists('csrf_field') ? csrf_field() : '' ?>
            <input type="hidden" name="confirm_name" value="" data-ag-delete-confirm-name>
        </form>
    <?php endif; ?>

    <?php if (!$isUsersModule && $canRestoreAPIGuideModule && $isArchived): ?>
        <form
            id="agRestoreModule<?= $moduleId ?>"
            method="post"
            action="<?= esc(site_url('api-guide/admin/module/' . $moduleId . '/activate')) ?>"
            data-confirm="<?= esc('Restore ' . $moduleName . ' to the active catalogue?') ?>"
        ><?= function_exists('csrf_field') ? csrf_field() : '' ?></form>
    <?php endif; ?>

    <div class="ag-catalog-endpoints">
        <?php if (!$isArchived && !$isUsersModule && $canImportAPIGuideAPI && $canAddAPIGuideAPI && $canAddAPIGuideGroup && $canAddAPIGuideModuleZip): ?>
            <details class="ag-zip-module-panel" data-ag-zip-module-panel>
                <summary>Add Module ZIP to <?= esc($moduleName) ?></summary>
                <div class="ag-zip-module-body">
                    <form method="post" enctype="multipart/form-data"
                          action="<?= esc(site_url('api-guide/api/import/zip')) ?>"
                          class="ag-admin-form ag-zip-form">
                        <?= function_exists('csrf_field') ? csrf_field() : '' ?>
                        <input type="hidden" name="import_mode" value="module">
                        <input type="hidden" name="software_id" value="<?= $moduleId ?>">
                        <div class="ag-zip-fields">
                            <label><span>Module name</span>
                                <input type="text" name="module_name" maxlength="100" required placeholder="Training Management">
                            </label>
                            <label><span>Module API ZIP</span>
                                <input type="file" name="api_zip" accept=".zip,application/zip" required>
                            </label>
                        </div>
                        <p class="ag-zip-required"><strong>Required in the ZIP:</strong> this module's API routes and their matching controller PHP files.</p>
                        <p class="ag-zip-note"><button type="button" class="ag-button small" data-ag-zip-setup-help>ZIP Setup Help</button></p>
                        <details class="ag-zip-help">
                            <summary>Which files should I upload?</summary>
                            <div class="ag-zip-help-content">
                                <p><strong>Required:</strong> a CodeIgniter route file containing this module's explicit API routes and each referenced API controller PHP class/method.</p>
                                <p><strong>Optional:</strong> related service/model PHP files to improve request and response detection.</p>
                                <p><strong>Do not include:</strong> <code>.env</code>, credentials, SQL/backups, views, CSS, JavaScript, or unrelated HRMS/ERP source. No CSV or OpenAPI file is required.</p>
                                <p><strong>Example HRMS module ZIP contents:</strong></p>
                                <pre class="ag-zip-help-example">app/Config/HRMSRoutes.php
API/V1/HRMS/TrainingApiController.php
app/Services/HRMS/TrainingService.php (optional)</pre>
                                <p>Selected software: <strong><?= esc($moduleName) ?></strong>. Only eligible new routes for this software are imported; existing API definitions are preserved.</p>
                            </div>
                        </details>
                        <div class="ag-zip-actions"><button class="ag-button small" type="submit">Import Module ZIP</button></div>
                        <p class="ag-zip-note">Uses the API routes inside your ZIP and adds only new endpoints to this software. Existing endpoints are preserved.</p>
                    </form>
                </div>
            </details>
        <?php endif; ?>
        <?php if (empty($groupedEndpoints)): ?>
            <div class="ag-catalog-empty">
                No modules in this software yet.
                <?php if (!$isArchived && !$isUsersModule && $canAddAPIGuideGroup): ?>
                    Use <strong>Import Module ZIP</strong> to add its APIs.
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="ag-catalog-endpoints-scroll">
                <?php foreach ($groupedEndpoints as $bucket): ?>
                    <?php
                    $groupRow = isset($bucket['group']) && is_array($bucket['group'])
                        ? $bucket['group']
                        : array();
                    $groupEndpoints = isset($bucket['endpoints']) && is_array($bucket['endpoints'])
                        ? $bucket['endpoints']
                        : array();
                    $groupName = trim((string) ($groupRow['name'] ?? 'General'));
                    $groupSlug = strtolower(trim((string) ($groupRow['slug'] ?? '')));
                    $groupId = (int) ($groupRow['id'] ?? 0);
                    $groupStatus = strtolower(trim((string) ($groupRow['status'] ?? 'active')));
                    $groupArchived = $groupStatus === 'archived';
                    $groupEndpointCount = count($groupEndpoints);
                    $groupIsReal = $groupId > 0 && !$isUsersModule && !$isArchived;
                    ?>
                    <details
                        class="ag-catalog-group-block"
                        <?php if ($groupSlug !== ''): ?>
                            data-catalog-group="<?= esc($groupSlug) ?>"
                        <?php endif; ?>
                    >
                        <summary class="ag-catalog-group-title">
                            <span class="ag-catalog-group-chevron" aria-hidden="true">▸</span>
                            <span class="ag-catalog-group-name"><?= esc($groupName) ?></span>
                            <?php if ($groupIsReal): ?>
                                <span class="ag-catalog-group-actions" data-catalog-actions>
                                    <?php if (!$groupArchived && $canAddAPIGuideAPI): ?>
                                        <a
                                            class="ag-button small"
                                            href="<?= esc(site_url('api-guide/admin/module/' . $moduleId . '/group/' . $groupId . '/endpoint/new')) ?>"
                                        >+ Add API</a>
                                    <?php endif; ?>

                                    <?php if (!$groupArchived && $canArchiveAPIGuideModule): ?>
                                <button
                                    class="ag-button small ag-warning"
                                    type="submit"
                                            form="agArchiveGroup<?= $groupId ?>"
                                        >Archive Module</button>
                                    <?php elseif ($groupArchived && $canRestoreAPIGuideModule): ?>
                                        <button
                                            class="ag-button small"
                                            type="submit"
                                            form="agRestoreGroup<?= $groupId ?>"
                                        >Restore Module</button>
                            <?php endif; ?>
                                    <?php if ($canDeleteAPIGuideModule): ?>
                                <button
                                    class="ag-button small ag-danger"
                                    type="submit"
                                            form="agDeleteGroup<?= $groupId ?>"
                                        >Delete Module</button>
                                    <?php endif; ?>
                                </span>
                            <?php endif; ?>
                </summary>
                        <?php if ($groupIsReal && !$groupArchived && $canArchiveAPIGuideModule): ?>
                        <form
                                id="agArchiveGroup<?= $groupId ?>"
                            method="post"
                                action="<?= esc(site_url('api-guide/admin/module/' . $moduleId . '/group/' . $groupId . '/archive')) ?>"
                                data-confirm="<?= esc('Archive ' . $groupName . '? This does not archive ' . $moduleName . '.') ?>"
                            ><?= function_exists('csrf_field') ? csrf_field() : '' ?></form>
                        <?php endif; ?>
                        <?php if ($groupIsReal && $groupArchived && $canRestoreAPIGuideModule): ?>
                        <form
                                id="agRestoreGroup<?= $groupId ?>"
                            method="post"
                                action="<?= esc(site_url('api-guide/admin/module/' . $moduleId . '/group/' . $groupId . '/activate')) ?>"
                                data-confirm="<?= esc('Restore ' . $groupName . '?') ?>"
                            ><?= function_exists('csrf_field') ? csrf_field() : '' ?></form>
                        <?php endif; ?>
                        <?php if ($groupIsReal && $canDeleteAPIGuideModule): ?>
                            <?php
                            if ($groupEndpointCount === 0) {
                                $deleteModuleConfirm = "Delete Module?\n\nModule: "
                                    . $groupName
                                    . "\nSoftware: "
                                    . $moduleName
                                    . "\n\nThis will permanently remove this module from the API Guide.";
                            } else {
                                $deleteModuleConfirm = "Delete Module?\n\nModule: "
                                    . $groupName
                                    . "\nSoftware: "
                                . $moduleName
                                    . "\nAPIs in this module: "
                                    . $groupEndpointCount
                                    . "\n\nDeleting this module will permanently remove:\n\n- this module\n- all "
                                    . $groupEndpointCount
                                    . " API Guide endpoints\n- request parameters\n- response documentation\n- other API Guide endpoint metadata\n\nThis does NOT delete the real ERP APIs.";
                            }
                            ?>
                        <form
                                id="agDeleteGroup<?= $groupId ?>"
                            method="post"
                                action="<?= esc(site_url('api-guide/admin/module/' . $moduleId . '/group/' . $groupId . '/delete')) ?>"
                                data-confirm="<?= esc($deleteModuleConfirm) ?>"
                            ><?= function_exists('csrf_field') ? csrf_field() : '' ?></form>
                    <?php endif; ?>

                        <?php if (empty($groupEndpoints)): ?>
                            <div class="ag-catalog-empty ag-catalog-empty-inline">
                                No APIs in this module yet.
                        </div>
                    <?php else: ?>
                            <?php foreach ($groupEndpoints as $endpoint): ?>
                                <?php
                                if (!is_array($endpoint)) {
                                    continue;
                                }
                                $endpointId = (int) ($endpoint['id'] ?? 0);
                                $endpointSlug = trim((string) ($endpoint['slug'] ?? ''));
                                $method = strtoupper(trim((string) ($endpoint['http_method'] ?? 'GET')));
                                $endpointName = trim((string) ($endpoint['name'] ?? 'Endpoint'));
                                $endpointPath = trim((string) ($endpoint['path'] ?? ''));
                                $endpointStatus = strtolower(trim((string) ($endpoint['status'] ?? 'active')));
                                $endpointArchived = $endpointStatus === 'archived';
                                if ($endpointId <= 0) {
                                    continue;
                                }
                                $endpointEditUrl = site_url(
                                    'api-guide/admin/endpoint/' . $endpointId . '/edit'
                                );
                                ?>
                                <div class="ag-catalog-endpoint-item">
                                <a
                                    class="ag-endpoint-row"
                                        href="<?= esc($endpointEditUrl) ?>"
                                        title="Edit API documentation"
                                    >
                                        <span class="ag-method-badge <?= esc(strtolower($method)) ?>">
                                        <?= esc($method) ?>
                                    </span>
                                    <span>
                                            <strong><?= esc($endpointName) ?></strong>
                                            <small><?= esc($endpointPath) ?></small>
                                            <?php if ($endpointArchived): ?>
                                                <small>Archived</small>
                                            <?php endif; ?>
                                    </span>
                                    </a>
                                    <?php if (($canEditAPIGuideAPI || $canDeleteAPIGuideAPI) && !$isUsersModule): ?>
                                        <?php if ($canEditAPIGuideAPI): ?>
                                        <a
                                            class="ag-button small"
                                            href="<?= esc($endpointEditUrl) ?>"
                                            data-catalog-edit-api
                                        >Edit API</a>
                                        <?php if (!$endpointArchived): ?>
                                            <form
                                                method="post"
                                                action="<?= esc(site_url('api-guide/admin/endpoint/' . $endpointId . '/archive')) ?>"
                                                data-confirm="<?= esc("Archive this API?\n\nThis removes the API from normal API Reference views without deleting its documentation.") ?>"
                                            >
                                                <?= function_exists('csrf_field') ? csrf_field() : '' ?>
                                                <button class="ag-button small ag-warning" type="submit">Archive API</button>
                                            </form>
                                        <?php else: ?>
                                            <form
                                                method="post"
                                                action="<?= esc(site_url('api-guide/admin/endpoint/' . $endpointId . '/restore')) ?>"
                                                data-confirm="<?= esc('Restore this API?') ?>"
                                            >
                                                <?= function_exists('csrf_field') ? csrf_field() : '' ?>
                                                <button class="ag-button small" type="submit">Restore API</button>
                                            </form>
                                        <?php endif; ?>
                                        <?php endif; ?>
                                        <?php if ($canDeleteAPIGuideAPI): ?>
                                        <form
                                            method="post"
                                            action="<?= esc(site_url('api-guide/admin/endpoint/' . $endpointId . '/delete')) ?>"
                                            data-confirm="<?= esc(
                                                "Delete API?\n\n"
                                                . $method . ' ' . $endpointPath
                                                . "\n"
                                                . $endpointName
                                                . "\n\nThis permanently removes this API from the API Guide catalogue.\n\nThis does NOT delete the real ERP API."
                                            ) ?>"
                                        >
                                            <?= function_exists('csrf_field') ? csrf_field() : '' ?>
                                            <button class="ag-button small ag-danger" type="submit">Delete API</button>
                                        </form>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </details>
                <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </details>
