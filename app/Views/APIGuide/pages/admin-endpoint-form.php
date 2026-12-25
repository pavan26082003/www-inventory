<?php
if (!empty($adminFormUrl)) {
    ?>
    <div data-ag-admin-panel data-url="<?= esc((string) $adminFormUrl, 'attr') ?>" data-unavailable="Manage Catalogue could not be loaded.">
        <div class="ag-note" data-ag-admin-status>Loading catalogue…</div>
    </div>
    <?php
    return;
}
$parentSoftware = isset($parentSoftware) && is_array($parentSoftware) ? $parentSoftware : array();
$parentGroup = isset($parentGroup) && is_array($parentGroup) ? $parentGroup : array();
$formAction = isset($formAction) ? (string) $formAction : '';
$editCatalogReturnUrl = isset($editCatalogReturnUrl) && trim((string) $editCatalogReturnUrl) !== ''
    ? (string) $editCatalogReturnUrl
    : site_url('api-guide/admin');
$softwareName = trim((string) ($parentSoftware['name'] ?? ''));
$groupName = trim((string) ($parentGroup['name'] ?? ''));
$softwareUrl = !empty($parentSoftware['slug'])
    ? site_url('api-guide/admin?module=' . rawurlencode((string) $parentSoftware['slug']))
    : site_url('api-guide/admin');
$addApiPath = isset($addApiPath) ? (string) $addApiPath : '';
$addApiMethod = strtoupper(trim((string) ($addApiMethod ?? 'GET')));
$message = trim((string) ($addApiError ?? ''));
$methods = array('GET', 'POST', 'PUT', 'PATCH', 'DELETE');
$softwareSlug = strtolower(trim((string) ($parentSoftware['slug'] ?? '')));
$zipHelpLabel = $softwareName !== '' ? $softwareName : 'this software';
$zipHelpZip = 'api-source.zip';
$zipHelpExample = '';
$zipHelpEndpoint = '';
$zipHelpKnown = false;

if ($softwareSlug === 'sales') {
    // Verified project files for GET /api/v1/sales/health (SalesApiController::health).
    // SalesHealthApiController.php does not exist in this codebase.
    $zipHelpKnown = true;
    $zipHelpZip = 'sales-api.zip';
    $zipHelpEndpoint = 'GET /api/v1/sales/health';
    $zipHelpExample = "sales-api.zip\n"
        . "├── app/\n"
        . "│   ├── Config/\n"
        . "│   │   └── Sales_Routes.php                 — Route definitions\n"
        . "│   └── Controllers/\n"
        . "│       └── Sales/\n"
        . "│           ├── SalesApiController.php       — Selected API controller\n"
        . "│           └── SalesBaseController.php      — Parent controller";
} elseif ($softwareSlug === 'crm') {
    $zipHelpKnown = true;
    $zipHelpZip = 'crm-api.zip';
    $zipHelpEndpoint = 'GET /api/v1/crm/health';
    $zipHelpExample = "crm-api.zip\n"
        . "├── app/\n"
        . "│   ├── Config/\n"
        . "│   │   └── Crm_Routes.php\n"
        . "│   └── Controllers/\n"
        . "│       └── Crm/\n"
        . "│           ├── CrmController.php            — Selected API controller\n"
        . "│           └── CrmBaseController.php         — Parent controller";
} elseif ($softwareSlug === 'inventory') {
    $zipHelpKnown = true;
    $zipHelpZip = 'inventory-api.zip';
    $zipHelpEndpoint = 'GET /api/v1/inventory/health';
    $zipHelpExample = "inventory-api.zip\n"
        . "├── app/\n"
        . "│   ├── Config/\n"
        . "│   │   └── Inventory_Routes.php\n"
        . "│   └── Controllers/\n"
        . "│       └── Inventory/\n"
        . "│           └── InventoryBaseController.php   — Parent controller\n"
        . "└── API/\n"
        . "    └── V1/\n"
        . "        └── Inventory/\n"
        . "            └── InventoryApiController.php    — Selected API controller";
} elseif ($softwareSlug === 'dms') {
    $zipHelpKnown = true;
    $zipHelpZip = 'dms-api.zip';
    $zipHelpEndpoint = 'GET /api/v1/dms/health';
    $zipHelpExample = "dms-api.zip\n"
        . "├── app/\n"
        . "│   └── Config/\n"
        . "│       └── DmsApiRoutes.php\n"
        . "└── API/\n"
        . "    └── V1/\n"
        . "        └── dms/\n"
        . "            ├── DmsHealthApiController.php    — Selected API controller\n"
        . "            └── DmsBaseApiController.php      — Parent controller";
} else {
    $token = preg_replace('/[^a-z0-9]+/', '-', $softwareSlug);
    $token = trim((string) $token, '-');
    if ($token === '') {
        $token = 'software';
    }
    $classToken = str_replace(' ', '', ucwords(str_replace('-', ' ', $token)));
    $zipHelpZip = $token . '-api.zip';
    $zipHelpEndpoint = 'GET /api/v1/' . $token . '/{endpoint}';
    $zipHelpExample = $zipHelpZip . "\n"
        . "├── app/\n"
        . "│   ├── Config/\n"
        . "│   │   └── {RouteFile}.php                  — Route definitions\n"
        . "│   ├── Controllers/\n"
        . "│   │   └── " . $classToken . "/\n"
        . "│   │       ├── {SelectedApiController}.php  — Selected API controller\n"
        . "│   │       └── {BaseController}.php         — Parent controller if required\n"
        . "│   └── Services/\n"
        . "│       └── " . $classToken . "/\n"
        . "│           └── {ReferencedService}.php      — Only when referenced";
}
?>
<section class="ag-add-api">
    <div class="ag-api-breadcrumb">
        <a href="<?= esc(site_url('api-guide/admin')) ?>">Manage Catalogue</a>
        <?php if ($softwareName !== ''): ?>
            <span>/</span>
            <a href="<?= esc($softwareUrl) ?>"><?= esc($softwareName) ?></a>
        <?php endif; ?>
        <?php if ($groupName !== ''): ?>
            <span>/</span>
            <a href="<?= esc($editCatalogReturnUrl) ?>"><?= esc($groupName) ?></a>
        <?php endif; ?>
        <span>/</span>
        <strong>Add API</strong>
    </div>

    <h1>Add API</h1>

    <?php if ($message !== ''): ?>
        <p class="ag-add-note"><?= esc($message) ?></p>
    <?php endif; ?>

    <form class="ag-admin-form" method="post" enctype="multipart/form-data" action="<?= esc($formAction) ?>" autocomplete="off">
        <?= function_exists('csrf_field') ? csrf_field() : '' ?>

        <label class="ag-add-field">
            <span>API Path</span>
            <input name="api_path" value="<?= esc($addApiPath) ?>" placeholder="/api/v1/sales/health" autocomplete="off">
        </label>

        <label class="ag-add-field">
            <span>HTTP Method</span>
            <select name="http_method" required autocomplete="off">
                <?php foreach ($methods as $methodOption): ?>
                    <option value="<?= esc($methodOption) ?>"<?= $addApiMethod === $methodOption ? ' selected' : '' ?>><?= esc($methodOption) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <label class="ag-add-field">
            <span>API Source ZIP <small>(optional)</small></span>
            <input name="api_zip" type="file" accept=".zip,application/zip">
        </label>
        <div class="ag-add-help">
            <details class="ag-add-files">
                <summary>Which files should I upload?</summary>
                <div class="ag-add-files-body">
                    <p><strong>Example ZIP for <?= esc($zipHelpLabel) ?>:</strong> <?= esc($zipHelpZip) ?></p>
                    <?php if ($zipHelpEndpoint !== ''): ?>
                        <p>Example endpoint: <code><?= esc($zipHelpEndpoint) ?></code></p>
                    <?php endif; ?>
                    <?php if ($zipHelpKnown): ?>
                        <p>Verified project paths for that one endpoint. Replace these files with the route file and controller that match the API you are adding.</p>
                    <?php else: ?>
                        <p>Illustrative folder template for <?= esc($zipHelpLabel) ?>. Use the real route file and controller for the endpoint you are adding.</p>
                    <?php endif; ?>
                    <pre><?= esc($zipHelpExample) ?></pre>
                    <ul>
                        <li>Include the route file defining the selected API.</li>
                        <li>Include the API controller containing the selected endpoint.</li>
                        <li>Include the parent controller only if required.</li>
                        <li>Include referenced services, validators and helpers when needed.</li>
                        <li>Unrelated API controllers are unnecessary.</li>
                        <li>Preserve original folder paths.</li>
                        <li>Do not upload <code>.env</code>, credentials, secrets, database dumps or vendor directories.</li>
                        <li>API Guide imports only the selected API identified by path and HTTP method.</li>
                    </ul>
                </div>
            </details>
            <button type="button" class="ag-button" data-ag-zip-setup-help>ZIP Setup Help</button>
        </div>

        <div class="ag-add-actions">
            <a class="ag-button" href="<?= esc($editCatalogReturnUrl) ?>">Cancel</a>
            <button class="ag-button primary" type="submit">Add API</button>
        </div>
    </form>
</section>
<style>
.ag-add-api{max-width:760px}
.ag-add-api h1{margin-bottom:18px}
.ag-add-field{display:block;max-width:520px;margin:0 0 14px}
.ag-add-field span{display:block;margin-bottom:6px;font-size:12px;font-weight:800}
.ag-add-field input,.ag-add-field select{width:100%;height:42px;border:1px solid var(--ux-border,#e5e7eb);border-radius:10px;padding:0 12px;background:#fff}
.ag-add-field input[type=file]{height:auto;padding:8px 12px}
.ag-add-actions{display:flex;justify-content:flex-end;gap:8px;max-width:520px;margin-top:14px}
.ag-add-note{margin:0 0 12px;color:#c83945;font-size:13px;font-weight:700}
.ag-add-help{display:flex;align-items:flex-start;justify-content:space-between;gap:8px;max-width:520px;margin:-4px 0 14px}
.ag-add-files{flex:1;min-width:0;border:1px solid var(--line,#e0e5e1);border-radius:10px;background:var(--soft,#f8faf8);color:var(--muted,#68746d);font-size:12px;line-height:1.45}
.ag-add-files summary{cursor:pointer;padding:8px 10px;font-weight:700;color:var(--text,#17211b)}
.ag-add-files-body{padding:0 10px 10px}
.ag-add-files-body p{margin:0 0 6px}
.ag-add-files-body pre{margin:0 0 8px;padding:8px;overflow:auto;border:1px solid var(--line,#e0e5e1);border-radius:10px;background:#fff;color:var(--text,#17211b);font-size:11px;line-height:1.45;white-space:pre-wrap}
.ag-add-files-body ul{margin:0;padding-left:16px}
.ag-add-files-body li{margin:2px 0}
.ag-add-files-body code{font-size:11px;color:var(--text,#17211b)}
.ag-add-help .ag-button{flex:0 0 auto}
</style>
