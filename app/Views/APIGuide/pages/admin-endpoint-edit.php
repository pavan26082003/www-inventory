<?php
if (!empty($adminFormUrl)) {
    ?>
    <div data-ag-admin-panel data-url="<?= esc((string) $adminFormUrl, 'attr') ?>" data-unavailable="Manage Catalogue could not be loaded.">
        <div class="ag-note" data-ag-admin-status>Loading catalogue…</div>
    </div>
    <?php
    return;
}
$editEndpoint = isset($editEndpoint) && is_array($editEndpoint) ? $editEndpoint : array();
$editSoftwareName = isset($editSoftwareName) ? trim((string) $editSoftwareName) : '';
$editModuleName = isset($editModuleName) ? trim((string) $editModuleName) : '';
$editGroupName = isset($editGroupName) ? trim((string) $editGroupName) : 'General';
$editParameters = isset($editParameters) && is_array($editParameters) ? $editParameters : array();
$editResponses = isset($editResponses) && is_array($editResponses) ? $editResponses : array();
$requestPreview = isset($requestPreview) ? (string) $requestPreview : '{}';
$formAction = isset($formAction)
    ? (string) $formAction
    : site_url('api-guide/admin');

$pasteAnalysis = isset($pasteAnalysis) && is_array($pasteAnalysis) ? $pasteAnalysis : null;
$pasteChanges = isset($pasteChanges) && is_array($pasteChanges) ? $pasteChanges : null;
$pasteSource = isset($pasteSource)
    ? (string) $pasteSource
    : (string) old('updated_api_source', '', false);
$pastePath = isset($pastePath)
    ? (string) $pastePath
    : (string) old('path', (string) ($editEndpoint['path'] ?? ''), false);
$detectedMethod = isset($detectedMethod) && trim((string) $detectedMethod) !== ''
    ? strtoupper((string) $detectedMethod)
    : strtoupper((string) ($editEndpoint['http_method'] ?? 'GET'));

$endpointId = (int) ($editEndpoint['id'] ?? 0);
$nameValue = (string) old('name', (string) ($editEndpoint['name'] ?? ''), false);
$descriptionValue = (string) old(
    'description',
    (string) ($editEndpoint['description'] ?? ''),
    false
);

$analyzed = !empty($pasteAnalysis);
$methodNeedsReview = $analyzed && !empty($pasteAnalysis['missing']['method']);
$pathConflict = $analyzed && !empty($pasteAnalysis['path_conflict']);
$hasRemovals = $analyzed && !empty($pasteChanges['has_removals']);
$methodChanged = $analyzed && !empty($pasteChanges['method_changed']);
$responseJson = '';
if ($analyzed && !empty($pasteAnalysis['response']['example_json'])) {
    $responseJson = (string) $pasteAnalysis['response']['example_json'];
} elseif (!empty($editResponses[0]['example_json'])) {
    $responseJson = (string) $editResponses[0]['example_json'];
}

$postedParameters = old('parameters', null, false);
if (!is_array($postedParameters)) {
    $postedParameters = $editParameters;
}
if (!is_array($postedParameters)) {
    $postedParameters = array();
}

$postedResponses = old('responses', null, false);
if (!is_array($postedResponses)) {
    $postedResponses = $editResponses;
}
if (!is_array($postedResponses)) {
    $postedResponses = array();
}

$editCatalogBreadcrumb = isset($editCatalogBreadcrumb) && is_array($editCatalogBreadcrumb)
    ? $editCatalogBreadcrumb
    : array();
$editCatalogReturnUrl = isset($editCatalogReturnUrl) && trim((string) $editCatalogReturnUrl) !== ''
    ? (string) $editCatalogReturnUrl
    : site_url('api-guide/admin');
?>
<section>
    <?php if (!empty($editCatalogBreadcrumb)): ?>
        <div class="ag-api-breadcrumb">
            <?php
            $crumbCount = count($editCatalogBreadcrumb);
            foreach ($editCatalogBreadcrumb as $crumbIndex => $crumb):
                if (!is_array($crumb)) {
                    continue;
                }
                $crumbLabel = trim((string) ($crumb['label'] ?? ''));
                $crumbUrl = trim((string) ($crumb['url'] ?? ''));
                if ($crumbLabel === '') {
                    continue;
                }
                $isLastCrumb = ((int) $crumbIndex === ($crumbCount - 1));
                ?>
                <?php if ($crumbIndex > 0): ?>
                    <span>/</span>
                <?php endif; ?>
                <?php if (!$isLastCrumb && $crumbUrl !== ''): ?>
                    <a href="<?= esc($crumbUrl) ?>"><?= esc($crumbLabel) ?></a>
                <?php else: ?>
                    <strong><?= esc($crumbLabel) ?></strong>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <p class="ag-eyebrow">ADMIN / DEVELOPER</p>
    <h1>Edit API</h1>
    <p class="ag-lead">
        Paste the updated API from the real ERP source, analyze it, review detected documentation, then save.
        This updates API Guide documentation only — it does not change or call real ERP endpoints.
    </p>

    <form
        class="ag-admin-form"
        method="post"
        action="<?= esc($formAction) ?>"
        autocomplete="off"
        data-ag-edit-api-form
    >
        <?= function_exists('csrf_field') ? csrf_field() : '' ?>

        <input type="hidden" name="module_id" value="<?= (int) ($editEndpoint['module_id'] ?? 0) ?>">
        <input type="hidden" name="slug" value="<?= esc((string) ($editEndpoint['slug'] ?? '')) ?>">
        <input type="hidden" name="permission_key" value="<?= esc((string) ($editEndpoint['permission_key'] ?? '')) ?>">
        <input type="hidden" name="version" value="<?= esc((string) ($editEndpoint['version'] ?? 'v1')) ?>">
        <input type="hidden" name="sort_order" value="<?= (int) ($editEndpoint['sort_order'] ?? 100) ?>">
        <input type="hidden" name="auth_required" value="<?= !empty($editEndpoint['auth_required']) ? '1' : '0' ?>">
        <input type="hidden" name="group_name" value="<?= esc($editGroupName) ?>">
        <input type="hidden" name="group_slug" value="<?= esc((string) ($editEndpoint['group_slug'] ?? '')) ?>">
        <input type="hidden" name="ag_analyzed" value="<?= $analyzed ? '1' : '0' ?>">
        <input type="hidden" name="ag_use_advanced" value="0" data-ag-use-advanced>

        <div class="ag-form-grid">
            <label>
                <span>SOFTWARE</span>
                <input type="text" value="<?= esc($editSoftwareName) ?>" readonly autocomplete="off">
            </label>
            <label>
                <span>MODULE</span>
                <input type="text" value="<?= esc($editModuleName !== '' ? $editModuleName : 'General') ?>" readonly autocomplete="off">
            </label>
        </div>

        <h2 class="ag-section-title">API PATH</h2>
        <label class="ag-form-full">
            <span>API Path</span>
            <input
                name="path"
                required
                value="<?= esc($pastePath) ?>"
                placeholder="/api/v1/hrms/employees/verify-efactor"
                autocomplete="off"
                data-ag-api-path
            >
        </label>

        <h2 class="ag-section-title">UPDATED API</h2>
        <label class="ag-form-full">
            <span>Paste the complete updated API / controller method</span>
            <textarea
                class="ag-code-input"
                name="updated_api_source"
                rows="16"
                placeholder="Paste the complete updated API implementation here..."
                autocomplete="off"
                data-ag-updated-api
            ><?= esc($pasteSource) ?></textarea>
        </label>

        <div class="ag-form-actions ag-edit-analyze-actions">
            <button
                class="ag-button primary"
                type="submit"
                name="ag_edit_action"
                value="analyze"
            >Analyze API</button>
        </div>

        <?php if ($analyzed): ?>
            <h2 class="ag-section-title">DETECTED API DETAILS</h2>

            <?php if (!empty($pasteAnalysis['warnings']) && is_array($pasteAnalysis['warnings'])): ?>
                <div class="ag-note">
                    <?php foreach ($pasteAnalysis['warnings'] as $warning): ?>
                        <div><?= esc((string) $warning) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($pathConflict): ?>
                <div class="ag-note ag-note-warn">
                    <strong>Path conflict</strong><br>
                    Entered path: <code><?= esc((string) ($pasteAnalysis['entered_path'] ?? '')) ?></code><br>
                    Detected path: <code><?= esc((string) ($pasteAnalysis['detected_path'] ?? '')) ?></code><br>
                    The entered API Path is used for documentation. Confirm below to continue.
                    <label class="ag-inline-confirm">
                        <input type="checkbox" name="confirm_path" value="1" required>
                        Use entered API Path
                    </label>
                </div>
            <?php endif; ?>

            <div class="ag-detected-grid">
                <div>
                    <div class="ag-detected-label">Method</div>
                    <?php if ($methodNeedsReview): ?>
                        <p class="ag-muted">Not detected reliably — confirm:</p>
                        <select name="http_method" required>
                            <?php foreach (array('GET', 'POST', 'PUT', 'PATCH', 'DELETE') as $methodOption): ?>
                                <option
                                    value="<?= esc($methodOption) ?>"
                                    <?= $detectedMethod === $methodOption ? 'selected' : '' ?>
                                ><?= esc($methodOption) ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <strong><?= esc($detectedMethod) ?></strong>
                        <input type="hidden" name="http_method" value="<?= esc($detectedMethod) ?>">
                        <?php if ($methodChanged): ?>
                            <div class="ag-muted">
                                <?= esc((string) ($pasteChanges['method_from'] ?? '')) ?>
                                →
                                <?= esc((string) ($pasteChanges['method_to'] ?? '')) ?>
                            </div>
                            <label class="ag-inline-confirm">
                                <input type="checkbox" name="confirm_method" value="1" required>
                                Confirm method change
                            </label>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                <div>
                    <div class="ag-detected-label">API Path</div>
                    <code><?= esc($pastePath) ?></code>
                </div>
            </div>

            <div class="ag-detected-block">
                <div class="ag-detected-label">Request</div>
                <pre class="ag-code-input" data-ag-request-preview><?= esc($requestPreview) ?></pre>
            </div>

            <div class="ag-detected-block">
                <div class="ag-detected-label">Response JSON</div>
                <?php if (trim($responseJson) !== ''): ?>
                    <pre class="ag-code-input"><?= esc($responseJson) ?></pre>
                <?php else: ?>
                    <p class="ag-muted">Not detected</p>
                <?php endif; ?>
            </div>

            <?php if (!empty($pasteChanges['has_changes'])): ?>
                <h2 class="ag-section-title">API CHANGES</h2>
                <div class="ag-api-changes">
                    <?php if (!empty($pasteChanges['added'])): ?>
                        <div>
                            <strong>Added</strong>
                            <ul>
                                <?php foreach ($pasteChanges['added'] as $name): ?>
                                    <li>+ <?= esc((string) $name) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($pasteChanges['changed'])): ?>
                        <div>
                            <strong>Changed</strong>
                            <ul>
                                <?php foreach ($pasteChanges['changed'] as $change): ?>
                                    <?php if (!is_array($change)) { continue; } ?>
                                    <li>
                                        <?= esc((string) ($change['name'] ?? '')) ?>
                                        <?php if (!empty($change['detail'])): ?>
                                            <span class="ag-muted">(<?= esc((string) $change['detail']) ?>)</span>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($pasteChanges['removed'])): ?>
                        <div>
                            <strong>Removed</strong>
                            <ul>
                                <?php foreach ($pasteChanges['removed'] as $name): ?>
                                    <li>- <?= esc((string) $name) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($pasteChanges['response_changed'])): ?>
                        <div class="ag-response-diff">
                            <strong>Response change</strong>
                            <div class="ag-response-diff-grid">
                                <div>
                                    <div class="ag-detected-label">OLD RESPONSE</div>
                                    <pre class="ag-code-input"><?= esc((string) ($pasteChanges['old_response'] ?? '{}')) ?></pre>
                                </div>
                                <div>
                                    <div class="ag-detected-label">NEW RESPONSE</div>
                                    <pre class="ag-code-input"><?= esc((string) ($pasteChanges['new_response'] ?? '{}')) ?></pre>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($hasRemovals): ?>
                        <label class="ag-inline-confirm">
                            <input type="checkbox" name="confirm_apply" value="1" required>
                            Apply Changes (replace parameter documentation with the detected set)
                        </label>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php
            $missingParams = array();
            if (!empty($pasteAnalysis['parameters']) && is_array($pasteAnalysis['parameters'])) {
                foreach ($pasteAnalysis['parameters'] as $parameter) {
                    if (!is_array($parameter)) {
                        continue;
                    }
                    $pname = trim((string) ($parameter['name'] ?? ''));
                    $ptype = trim((string) ($parameter['data_type'] ?? ''));
                    if ($pname !== '' && ($ptype === '' || $ptype === 'string')
                        && empty($parameter['example_value'])
                    ) {
                        // Not forcing review for ordinary string samples.
                    }
                }
            }
            ?>

            <?php if ($methodNeedsReview || (!empty($pasteAnalysis['missing']['response']))): ?>
                <h2 class="ag-section-title">Review Missing Details</h2>
                <div class="ag-note">
                    Only fields that could not be determined reliably are shown here.
                    <?php if (!empty($pasteAnalysis['missing']['response'])): ?>
                        <div>Response JSON was not detected — existing response documentation will be kept unless you set one in Advanced.</div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <details class="ag-edit-advanced" data-ag-advanced>
            <summary>Advanced / Review Details</summary>
            <div class="ag-edit-advanced-body">
                <p class="ag-muted">
                    Manual fallback only. Prefer Analyze API for normal updates.
                    Saving from Advanced uses the fields below instead of re-analyzing the paste.
                </p>

                <div class="ag-form-grid">
                    <label>
                        <span>Title</span>
                        <input name="api_name" value="<?= esc($nameValue) ?>" autocomplete="off">
                    </label>
                    <label>
                        <span>HTTP Method</span>
                        <select data-ag-advanced-method>
                            <?php foreach (array('GET', 'POST', 'PUT', 'PATCH', 'DELETE') as $methodOption): ?>
                                <option
                                    value="<?= esc($methodOption) ?>"
                                    <?= $detectedMethod === $methodOption ? 'selected' : '' ?>
                                ><?= esc($methodOption) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>
                <?php if (!$analyzed): ?>
                    <input type="hidden" name="http_method" value="<?= esc($detectedMethod) ?>" data-ag-method-mirror>
                <?php endif; ?>
                <label class="ag-form-full">
                    <span>Description</span>
                    <textarea name="description" rows="3" autocomplete="off"><?= esc($descriptionValue) ?></textarea>
                </label>

                <h3 class="ag-subsection-title">Parameters</h3>
                <div class="ag-edit-param-table-wrap">
                    <table class="ag-edit-param-table" data-ag-param-table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Location</th>
                                <th>Type</th>
                                <th>Required</th>
                                <th>Example</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($postedParameters)): ?>
                                <tr data-ag-param-row>
                                    <td><input name="parameters[0][name]" value="" autocomplete="off" data-ag-param-name></td>
                                    <td>
                                        <select name="parameters[0][location]" data-ag-param-location>
                                            <option value="path">path</option>
                                            <option value="query">query</option>
                                            <option value="header">header</option>
                                            <option value="body" selected>body</option>
                                        </select>
                                    </td>
                                    <td><input name="parameters[0][data_type]" value="string"></td>
                                    <td><input type="checkbox" name="parameters[0][is_required]" value="1"></td>
                                    <td><input name="parameters[0][example_value]" value="" data-ag-param-example></td>
                                    <td><button class="ag-button small" type="button" data-ag-remove-param>Remove</button></td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($postedParameters as $index => $parameter): ?>
                                    <?php if (!is_array($parameter)) { continue; } ?>
                                    <tr data-ag-param-row>
                                        <td>
                                            <input
                                                name="parameters[<?= (int) $index ?>][name]"
                                                value="<?= esc((string) ($parameter['name'] ?? '')) ?>"
                                                autocomplete="off" data-ag-param-name
                                            >
                                        </td>
                                        <td>
                                            <select name="parameters[<?= (int) $index ?>][location]" data-ag-param-location>
                                                <?php foreach (array('path', 'query', 'header', 'body') as $loc): ?>
                                                    <option
                                                        value="<?= esc($loc) ?>"
                                                        <?= strtolower((string) ($parameter['location'] ?? 'body')) === $loc ? 'selected' : '' ?>
                                                    ><?= esc($loc) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                        <td>
                                            <input
                                                name="parameters[<?= (int) $index ?>][data_type]"
                                                value="<?= esc((string) ($parameter['data_type'] ?? 'string')) ?>"
                                            >
                                        </td>
                                        <td>
                                            <input
                                                type="checkbox"
                                                name="parameters[<?= (int) $index ?>][is_required]"
                                                value="1"
                                                <?= !empty($parameter['is_required']) ? 'checked' : '' ?>
                                            >
                                        </td>
                                        <td>
                                            <input
                                                name="parameters[<?= (int) $index ?>][example_value]"
                                                value="<?= esc((string) ($parameter['example_value'] ?? ($parameter['default_value'] ?? ''))) ?>"
                                                data-ag-param-example
                                            >
                                            <input
                                                type="hidden"
                                                name="parameters[<?= (int) $index ?>][default_value]"
                                                value="<?= esc((string) ($parameter['default_value'] ?? ($parameter['example_value'] ?? ''))) ?>"
                                                data-ag-param-default
                                            >
                                        </td>
                                        <td>
                                            <button class="ag-button small" type="button" data-ag-remove-param>Remove</button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    <button class="ag-button small" type="button" data-ag-add-param>+ Parameter</button>
                </div>

                <h3 class="ag-subsection-title">Response JSON</h3>
                <div data-ag-response-list>
                    <?php
                    $responseOrdinal = 0;
                    foreach ($postedResponses as $index => $response):
                        if (!is_array($response)) {
                            continue;
                        }
                        $responseOrdinal++;
                        ?>
                        <div class="ag-edit-response-block" data-ag-response-row data-response-index="<?= (int) $index ?>">
                            <div class="ag-form-grid">
                                <label>
                                    <span>Status</span>
                                    <input
                                        name="responses[<?= (int) $index ?>][status_code]"
                                        value="<?= esc((string) ($response['status_code'] ?? '200')) ?>"
                                    >
                                </label>
                                <label>
                                    <span>Title</span>
                                    <input
                                        name="responses[<?= (int) $index ?>][title]"
                                        value="<?= esc((string) ($response['title'] ?? 'Success')) ?>"
                                    >
                                </label>
                                <label class="ag-form-span-2 ag-form-full">
                                    <span>Response JSON</span>
                                    <textarea
                                        class="ag-code-input"
                                        name="responses[<?= (int) $index ?>][example_json]"
                                        rows="8"
                                    ><?= esc((string) ($response['example_json'] ?? '')) ?></textarea>
                                </label>
                            </div>
                            <input
                                type="hidden"
                                name="responses[<?= (int) $index ?>][description]"
                                value="<?= esc((string) ($response['description'] ?? '')) ?>"
                            >
                        </div>
                    <?php endforeach; ?>
                    <?php if ($responseOrdinal === 0): ?>
                        <div class="ag-edit-response-block" data-ag-response-row data-response-index="0">
                            <div class="ag-form-grid">
                                <label>
                                    <span>Status</span>
                                    <input name="responses[0][status_code]" value="200">
                                </label>
                                <label>
                                    <span>Title</span>
                                    <input name="responses[0][title]" value="Success">
                                </label>
                                <label class="ag-form-span-2 ag-form-full">
                                    <span>Response JSON</span>
                                    <textarea class="ag-code-input" name="responses[0][example_json]" rows="8"></textarea>
                                </label>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <label class="ag-inline-confirm">
                    <input type="checkbox" name="ag_use_advanced_toggle" value="1" data-ag-advanced-toggle>
                    Save using Advanced fields (skip paste re-analysis)
                </label>
            </div>
        </details>

        <div class="ag-form-actions">
            <a class="ag-button" href="<?= esc($editCatalogReturnUrl) ?>">Cancel</a>
            <button
                class="ag-button primary"
                type="submit"
                name="ag_edit_action"
                value="save"
                <?= (!$analyzed) ? 'data-ag-save-requires-analyze="1"' : '' ?>
            >Save Updated API</button>
        </div>
    </form>
</section>

<template id="ag-edit-param-row-template">
    <tr data-ag-param-row>
        <td><input name="parameters[__INDEX__][name]" value="" autocomplete="off" data-ag-param-name></td>
        <td>
            <select name="parameters[__INDEX__][location]" data-ag-param-location>
                <option value="path">path</option>
                <option value="query">query</option>
                <option value="header">header</option>
                <option value="body" selected>body</option>
            </select>
        </td>
        <td><input name="parameters[__INDEX__][data_type]" value="string"></td>
        <td><input type="checkbox" name="parameters[__INDEX__][is_required]" value="1"></td>
        <td>
            <input name="parameters[__INDEX__][example_value]" value="" data-ag-param-example>
            <input type="hidden" name="parameters[__INDEX__][default_value]" value="" data-ag-param-default>
        </td>
        <td><button class="ag-button small" type="button" data-ag-remove-param>Remove</button></td>
    </tr>
</template>

<style>
    .ag-section-title {
        margin: 22px 0 10px;
        font-size: 13px;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: #6b7280;
    }
    .ag-subsection-title {
        margin: 16px 0 8px;
        font-size: 13px;
        color: #4b5563;
    }
    .ag-edit-analyze-actions {
        justify-content: flex-start;
        margin-top: 8px;
    }
    .ag-detected-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
        margin-bottom: 14px;
    }
    .ag-detected-label {
        font-size: 11px;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: #6b7280;
        margin-bottom: 4px;
    }
    .ag-detected-block {
        margin-bottom: 14px;
    }
    .ag-detected-block pre,
    [data-ag-request-preview] {
        min-height: 80px;
        white-space: pre-wrap;
        margin: 0;
    }
    .ag-api-changes {
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        padding: 12px 14px;
        background: #fafafa;
        margin-bottom: 12px;
    }
    .ag-api-changes ul {
        margin: 6px 0 12px 18px;
        padding: 0;
    }
    .ag-response-diff-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
        margin-top: 8px;
    }
    .ag-inline-confirm {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-top: 10px;
        font-size: 13px;
    }
    .ag-note-warn {
        border-left: 3px solid #d97706;
    }
    .ag-edit-param-table-wrap {
        overflow-x: auto;
        margin-bottom: 10px;
    }
    .ag-edit-param-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12px;
        margin-bottom: 10px;
    }
    .ag-edit-param-table th,
    .ag-edit-param-table td {
        border: 1px solid #e5e7eb;
        padding: 6px;
        vertical-align: middle;
    }
    .ag-edit-param-table input,
    .ag-edit-param-table select {
        width: 100%;
        min-width: 70px;
    }
    .ag-edit-response-block {
        margin-bottom: 14px;
        padding-bottom: 12px;
        border-bottom: 1px solid #eef0f3;
    }
    .ag-edit-advanced {
        margin: 16px 0 8px;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        background: #fafafa;
        padding: 10px 14px;
    }
    .ag-edit-advanced > summary {
        cursor: pointer;
        font-size: 13px;
        font-weight: 600;
        color: #4b5563;
        list-style: none;
    }
    .ag-edit-advanced > summary::-webkit-details-marker {
        display: none;
    }
    .ag-edit-advanced > summary::before {
        content: '▸ ';
        display: inline-block;
    }
    .ag-edit-advanced[open] > summary::before {
        content: '▾ ';
    }
    .ag-edit-advanced-body {
        margin-top: 12px;
    }
    .ag-muted {
        color: #6b7280;
        font-size: 13px;
    }
    @media (max-width: 720px) {
        .ag-detected-grid,
        .ag-response-diff-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<script>
(function () {
    var form = document.querySelector('[data-ag-edit-api-form]');
    if (!form) {
        return;
    }

    var paramTable = form.querySelector('[data-ag-param-table] tbody');
    var paramTemplate = document.getElementById('ag-edit-param-row-template');
    var nextParamIndex = paramTable ? paramTable.querySelectorAll('[data-ag-param-row]').length : 0;
    var advancedFlag = form.querySelector('[data-ag-use-advanced]');
    var advancedToggle = form.querySelector('[data-ag-advanced-toggle]');
    var advancedMethod = form.querySelector('[data-ag-advanced-method]');
    var methodMirror = form.querySelector('[data-ag-method-mirror]');

    function syncAdvancedFlag() {
        if (!advancedFlag) {
            return;
        }
        advancedFlag.value = (advancedToggle && advancedToggle.checked) ? '1' : '0';
        if (advancedMethod && methodMirror) {
            methodMirror.value = advancedMethod.value;
        }
        if (advancedMethod && advancedToggle && advancedToggle.checked) {
            // Ensure a named http_method exists for advanced save.
            var existing = form.querySelector('input[name="http_method"], select[name="http_method"]');
            if (!existing) {
                var hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = 'http_method';
                hidden.value = advancedMethod.value;
                hidden.setAttribute('data-ag-method-mirror', '1');
                form.appendChild(hidden);
                methodMirror = hidden;
            } else if (existing.tagName === 'INPUT') {
                existing.value = advancedMethod.value;
            }
        }
    }

    if (advancedToggle) {
        advancedToggle.addEventListener('change', syncAdvancedFlag);
    }
    if (advancedMethod) {
        advancedMethod.addEventListener('change', function () {
            if (methodMirror) {
                methodMirror.value = advancedMethod.value;
            }
        });
    }

    form.addEventListener('click', function (event) {
        var target = event.target;
        if (!target) {
            return;
        }

        if (target.matches('[data-ag-add-param]') && paramTable && paramTemplate) {
            event.preventDefault();
            var html = paramTemplate.innerHTML.replace(/__INDEX__/g, String(nextParamIndex++));
            var wrap = document.createElement('tbody');
            wrap.innerHTML = html.trim();
            var row = wrap.firstElementChild;
            if (row) {
                paramTable.appendChild(row);
            }
            return;
        }

        if (target.matches('[data-ag-remove-param]')) {
            event.preventDefault();
            var removeRow = target.closest('[data-ag-param-row]');
            if (removeRow && paramTable && paramTable.querySelectorAll('[data-ag-param-row]').length > 1) {
                removeRow.parentNode.removeChild(removeRow);
            }
        }
    });

    form.addEventListener('submit', function (event) {
        syncAdvancedFlag();
        var submitter = event.submitter || document.activeElement;
        var action = submitter && submitter.getAttribute
            ? String(submitter.value || '')
            : '';

        if (action === 'save' && advancedFlag && advancedFlag.value !== '1') {
            var analyzed = form.querySelector('input[name="ag_analyzed"]');
            if (analyzed && analyzed.value !== '1') {
                event.preventDefault();
                window.alert('Click Analyze API and review the detected details before saving, or enable Advanced / Review Details.');
            }
        }

        // Mirror example → default for advanced rows
        Array.prototype.forEach.call(
            form.querySelectorAll('[data-ag-param-row]'),
            function (row) {
                var example = row.querySelector('[data-ag-param-example]');
                var def = row.querySelector('[data-ag-param-default]');
                if (example && def && !String(def.value || '').trim()) {
                    def.value = example.value;
                }
            }
        );
    });
})();
</script>
