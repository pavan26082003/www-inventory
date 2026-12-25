<?php
if (!empty($adminFormUrl)) {
    ?>
    <div data-ag-admin-panel data-url="<?= esc((string) $adminFormUrl, 'attr') ?>" data-unavailable="Manage Catalogue could not be loaded.">
        <div class="ag-note" data-ag-admin-status>Loading catalogue…</div>
    </div>
    <?php
    return;
}
$importModule = isset($importModule) && is_array($importModule)
    ? $importModule
    : array();
$importPreviewRows = isset($importPreviewRows) && is_array($importPreviewRows)
    ? $importPreviewRows
    : array();
$importSummary = isset($importSummary) && is_array($importSummary)
    ? $importSummary
    : array();
$importToken = isset($importToken) ? (string) $importToken : '';
$moduleId = (int) ($importModule['id'] ?? 0);
$moduleName = (string) ($importModule['name'] ?? 'Module');
$moduleSlug = (string) ($importModule['slug'] ?? '');
$editCatalogReturnUrl = isset($editCatalogReturnUrl) && trim((string) $editCatalogReturnUrl) !== ''
    ? (string) $editCatalogReturnUrl
    : site_url('api-guide/admin');
?>

<style>
    .ag-import-card {
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        background: #fff;
        padding: 20px;
        margin-bottom: 18px;
    }

    .ag-import-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
    }

    .ag-import-field {
        display: flex;
        flex-direction: column;
        gap: 7px;
    }

    .ag-import-field.full {
        grid-column: 1 / -1;
    }

    .ag-import-field span {
        font-size: 12px;
        font-weight: 700;
    }

    .ag-import-field input[type="file"] {
        width: 100%;
        padding: 10px;
        border: 1px solid #dbe1e8;
        border-radius: 9px;
        background: #fff;
    }

    .ag-import-confirm {
        display: flex;
        align-items: flex-start;
        gap: 9px;
        margin-top: 14px;
        padding: 12px;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        background: #fafafa;
        font-size: 12px;
        line-height: 1.5;
    }

    .ag-import-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 16px;
    }

    .ag-import-note {
        margin: 12px 0 0;
        padding: 12px 14px;
        border-radius: 10px;
        background: #f5f7ff;
        color: #49516a;
        font-size: 12px;
        line-height: 1.55;
    }

    .ag-import-summary {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 10px;
        margin-bottom: 16px;
    }

    .ag-import-stat {
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        padding: 12px;
        background: #fff;
    }

    .ag-import-stat strong {
        display: block;
        font-size: 21px;
        margin-bottom: 3px;
    }

    .ag-import-stat span {
        color: #6b7280;
        font-size: 11px;
    }

    .ag-import-table-wrap {
        max-height: 520px;
        overflow: auto;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
    }

    .ag-import-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 880px;
    }

    .ag-import-table th,
    .ag-import-table td {
        padding: 10px 11px;
        border-bottom: 1px solid #edf0f3;
        text-align: left;
        vertical-align: top;
        font-size: 11px;
    }

    .ag-import-table th {
        position: sticky;
        top: 0;
        z-index: 1;
        background: #f8fafc;
        font-weight: 800;
    }

    .ag-import-result {
        display: inline-flex;
        align-items: center;
        padding: 3px 7px;
        border-radius: 999px;
        font-size: 9px;
        font-weight: 800;
        text-transform: uppercase;
    }

    .ag-import-result.valid {
        background: #ecfdf5;
        color: #047857;
    }

    .ag-import-result.duplicate {
        background: #fff7ed;
        color: #c2410c;
    }

    .ag-import-result.invalid {
        background: #fef2f2;
        color: #b91c1c;
    }

    .ag-import-example {
        overflow: auto;
        padding: 12px;
        border-radius: 9px;
        background: #111827;
        color: #e5e7eb;
        font-size: 11px;
        line-height: 1.55;
    }

    body.ag-dark .ag-import-card,
    body.ag-dark .ag-import-stat {
        background: #111827;
        border-color: #334155;
    }

    body.ag-dark .ag-import-confirm {
        background: #0f172a;
        border-color: #334155;
    }

    body.ag-dark .ag-import-note {
        background: #172033;
        color: #cbd5e1;
    }

    body.ag-dark .ag-import-table-wrap,
    body.ag-dark .ag-import-table th,
    body.ag-dark .ag-import-table td {
        border-color: #334155;
    }

    body.ag-dark .ag-import-table th {
        background: #0f172a;
    }

    @media (max-width: 850px) {
        .ag-import-grid,
        .ag-import-summary {
            grid-template-columns: 1fr;
        }
    }
</style>

<section>
    <div class="ag-api-breadcrumb">
        <a href="<?= esc(site_url('api-guide/admin')) ?>">Manage Catalogue</a>
        <?php if (trim($moduleName) !== ''): ?>
            <span>/</span>
            <a href="<?= esc($editCatalogReturnUrl) ?>"><?= esc($moduleName) ?></a>
        <?php endif; ?>
        <span>/</span>
        <strong>Import APIs</strong>
    </div>

    <p class="ag-eyebrow">ADMIN / DEVELOPER</p>
    <h1>Import APIs</h1>
    <p class="ag-lead">
        Bulk import real API documentation into
        <strong><?= esc($moduleName) ?></strong>
        <?php if ($moduleSlug !== ''): ?>
            (<code><?= esc($moduleSlug) ?></code>)
        <?php endif; ?>.
    </p>

    <div class="ag-import-card">
        <div class="ag-import-grid">
            <div class="ag-import-field">
                <span>Module</span>
                <input value="<?= esc($moduleName) ?>" disabled>
            </div>

            <div class="ag-import-field">
                <span>Template</span>
                <a
                    class="ag-button"
                    href="<?= esc(
                        site_url(
                            'api-guide/admin/module/' .
                            $moduleId .
                            '/import-template'
                        )
                    ) ?>"
                >Download CSV Template</a>
            </div>
        </div>

        <div class="ag-import-note">
            Prepare the file in Excel or another spreadsheet tool, then use
            <strong>Save As → CSV UTF-8</strong>. Imported APIs are documentation
            catalogue entries only. They do not create ERP routes or change any
            business database.
        </div>

        <form
            method="post"
            enctype="multipart/form-data"
            autocomplete="off"
            action="<?= esc(
                site_url(
                    'api-guide/admin/module/' .
                    $moduleId .
                    '/import/preview'
                )
            ) ?>"
        >
            <?= function_exists('csrf_field') ? csrf_field() : '' ?>
            <div class="ag-import-grid" style="margin-top:16px;">
                <label class="ag-import-field full">
                    <span>CSV file</span>
                    <input
                        type="file"
                        name="csv_file"
                        accept=".csv,text/csv"
                        required
                        autocomplete="off"
                    >
                </label>
            </div>

            <label class="ag-import-confirm">
                <input
                    type="checkbox"
                    name="confirm_real_routes"
                    value="1"
                    required
                >
                <span>
                    I confirm that the rows in this CSV were taken from real
                    routes/controllers. Importing them only documents those APIs;
                    it does not verify or create the underlying API implementation.
                </span>
            </label>

            <div class="ag-import-actions">
                <a
                    class="ag-button"
                    href="<?= esc($editCatalogReturnUrl) ?>"
                >Cancel</a>

                <button class="ag-button primary" type="submit">
                    Preview Import
                </button>
            </div>
        </form>
    </div>

    <div class="ag-import-card">
        <h2>CSV columns</h2>
        <p class="ag-lead" style="font-size:13px;">
            Required: <code>name</code>, <code>http_method</code>,
            <code>path</code>. Other columns are optional.
        </p>
        <pre class="ag-import-example">group_name,name,slug,http_method,path,description,auth_required,permission_key,version,sort_order,parameters_text,responses_text
Items,List Items,list-items,GET,/api/v1/manufacturing/items,List items,1,,v1,100,,
Items,Create Item,create-item,POST,/api/v1/manufacturing/items,Create item,1,,v1,110,,</pre>
    </div>

    <?php if (!empty($importPreviewRows) || !empty($importSummary)): ?>
        <div class="ag-import-card">
            <h2>Import Preview</h2>

            <div class="ag-import-summary">
                <div class="ag-import-stat">
                    <strong><?= esc((string) ($importSummary['total'] ?? 0)) ?></strong>
                    <span>Total CSV rows</span>
                </div>
                <div class="ag-import-stat">
                    <strong><?= esc((string) ($importSummary['valid'] ?? 0)) ?></strong>
                    <span>Ready to import</span>
                </div>
                <div class="ag-import-stat">
                    <strong><?= esc((string) ($importSummary['duplicates'] ?? 0)) ?></strong>
                    <span>Duplicates skipped</span>
                </div>
                <div class="ag-import-stat">
                    <strong><?= esc((string) ($importSummary['invalid'] ?? 0)) ?></strong>
                    <span>Invalid rows</span>
                </div>
            </div>

            <div class="ag-import-table-wrap">
                <table class="ag-import-table">
                    <thead>
                        <tr>
                            <th>Row</th>
                            <th>Result</th>
                            <th>Method</th>
                            <th>API Name</th>
                            <th>Path</th>
                            <th>Group</th>
                            <th>Message</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($importPreviewRows as $row): ?>
                            <?php $result = (string) ($row['result'] ?? 'invalid'); ?>
                            <tr>
                                <td><?= esc((string) ($row['row_number'] ?? '')) ?></td>
                                <td>
                                    <span class="ag-import-result <?= esc($result) ?>">
                                        <?= esc($result) ?>
                                    </span>
                                </td>
                                <td>
                                    <strong><?= esc($row['http_method'] ?? '') ?></strong>
                                </td>
                                <td><?= esc($row['name'] ?? '') ?></td>
                                <td><code><?= esc($row['path'] ?? '') ?></code></td>
                                <td><?= esc($row['group_name'] ?? '') ?></td>
                                <td><?= esc($row['message'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ((int) ($importSummary['valid'] ?? 0) > 0 && $importToken !== ''): ?>
                <form
                    method="post"
                    autocomplete="off"
                    action="<?= esc(
                        site_url(
                            'api-guide/admin/module/' .
                            $moduleId .
                            '/import/commit'
                        )
                    ) ?>"
                    data-confirm="Import <?= esc((string) ($importSummary['valid'] ?? 0)) ?> API(s) into <?= esc($moduleName) ?>?"
                >
                    <?= function_exists('csrf_field') ? csrf_field() : '' ?>
                    <input
                        type="hidden"
                        name="import_token"
                        value="<?= esc($importToken) ?>"
                    >

                    <div class="ag-import-actions">
                        <button class="ag-button primary" type="submit">
                            Import <?= esc((string) ($importSummary['valid'] ?? 0)) ?> APIs
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>
