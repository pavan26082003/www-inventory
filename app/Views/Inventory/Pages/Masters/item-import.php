<?php
/**
 * Inventory Item CSV Import workspace.
 * Unified Item Masters layout with internal scrolling.
 * PHP 7.4.33 compatible.
 */
$apiBase = rtrim(site_url('api/v1/inventory/masters'), '/');
$ctx = isset($inventory_context) && is_array($inventory_context) ? $inventory_context : array();
$qs = http_build_query(array(
    'user_id' => (int) ($ctx['user_id'] ?? 0),
    'brand_id' => \App\Services\ERP\CanonicalBrandId::grantBrandKey($ctx['brand_id'] ?? ''),
    'branch_id' => \App\Services\ERP\FactorBranchId::normalize($ctx['branch_id'] ?? 0),
    'appuser' => (string) ($ctx['email'] ?? ''),
));
$csrfName = function_exists('csrf_token') ? (string) csrf_token() : 'rise_csrf_token';
$csrfHash = function_exists('csrf_hash') ? (string) csrf_hash() : '';
$csrfHeader = function_exists('csrf_header') ? (string) csrf_header() : 'X-CSRF-TOKEN';
?>
<?= view('Inventory/Pages/Masters/_config-workspace-styles') ?>
<style>
#invItemImport .inv-config-workbench{display:grid;grid-template-columns:1fr;gap:12px;--inv-master-panel-height:auto}
#invItemImport .inv-config-panel{height:auto;min-height:0;max-height:none}
#invItemImport .inv-config-editor{max-height:none;overflow:visible}
#invItemImport .inv-config-section{overflow:visible}
#invItemImport .iimp-steps,#inventoryItemMastersWorkspace .sim-card-host .iimp-steps{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin-bottom:12px}
#invItemImport .iimp-step,#inventoryItemMastersWorkspace .sim-card-host .iimp-step{padding:10px 12px;border:1px solid var(--inv-border);border-radius:var(--inv-radius-md);background:var(--inv-surface);display:flex;align-items:center;gap:9px}
#invItemImport .iimp-step b,#inventoryItemMastersWorkspace .sim-card-host .iimp-step b{width:24px;height:24px;border-radius:50%;display:grid;place-items:center;background:var(--inv-primary-soft);color:var(--inv-primary);font-size:11px}
#invItemImport .iimp-step span,#inventoryItemMastersWorkspace .sim-card-host .iimp-step span{font-size:11.5px;font-weight:600;color:var(--inv-text-soft)}
#invItemImport .iimp-progress{display:grid;gap:8px;padding:11px 12px;margin:10px 0;border:1px solid var(--inv-border);border-radius:var(--inv-radius-md);background:var(--inv-surface-soft)}
#invItemImport .iimp-progress[hidden]{display:none}
#invItemImport .iimp-progress-head{display:flex;align-items:center;justify-content:space-between;gap:12px;font-size:11.5px;color:var(--inv-text-soft)}
#invItemImport .iimp-progress-head strong{color:var(--inv-text);font-weight:600}
#invItemImport .iimp-progress-meter{display:block;width:100%;height:7px;border:0;border-radius:var(--inv-radius-xs);overflow:hidden;background:var(--inv-border);accent-color:var(--inv-primary)}
#invItemImport .iimp-progress-meter::-webkit-progress-bar{background:var(--inv-border);border-radius:var(--inv-radius-xs)}
#invItemImport .iimp-progress-meter::-webkit-progress-value{background:var(--inv-primary);border-radius:var(--inv-radius-xs)}
#invItemImport .iimp-progress-meter::-moz-progress-bar{background:var(--inv-primary);border-radius:var(--inv-radius-xs)}
#invItemImport [data-stock-field][hidden]{display:none}
#invItemImport .iimp-select-bar{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin:10px 0}
#invItemImport .iimp-select-bar input[type="search"]{flex:1 1 220px;min-width:180px}
#invItemImport .iimp-select-summary{font-size:12.5px;font-weight:650;color:var(--inv-text)}
#invItemImport .iimp-pager{display:flex;align-items:center;justify-content:flex-end;gap:8px;margin-top:8px;font-size:12px;color:var(--inv-text-soft)}
#invItemImport .iimp-confirm,#invItemImport .iimp-result{display:grid;gap:8px;margin:10px 0;padding:12px;border:1px solid var(--inv-border);border-radius:var(--inv-radius-md);background:var(--inv-surface)}
#invItemImport .iimp-confirm[hidden],#invItemImport .iimp-result[hidden]{display:none}
#invItemImport .iimp-confirm ul,#invItemImport .iimp-result ul{margin:0;padding-left:18px;font-size:12.5px;color:var(--inv-text-soft)}
#invItemImport .iimp-confirm h3,#invItemImport .iimp-result h3{margin:0;font-size:14px}
#invItemImport .inv-config-table input[type="checkbox"]{width:16px;height:16px;accent-color:var(--inv-primary)}
@media(max-width:760px){#invItemImport .iimp-steps,#inventoryItemMastersWorkspace .sim-card-host .iimp-steps{grid-template-columns:1fr 1fr}}
</style>
<section class="inv-config-page" id="invItemImport" data-api-base="<?= esc($apiBase) ?>" data-qs="<?= esc($qs) ?>" data-csrf-name="<?= esc($csrfName) ?>" data-csrf-hash="<?= esc($csrfHash) ?>" data-csrf-header="<?= esc($csrfHeader) ?>">
    <header class="inv-config-hero">
        <div>
            <div class="inv-config-kicker"><i data-lucide="file-up"></i> Setup / Masters</div>
            <h1>Import Items</h1>
            <p>Import a client item list from Excel or CSV, preview it safely, and optionally load opening stock at the same time.</p>
            <div class="inv-config-chip-row is-spaced">
                <span class="inv-config-chip blue"><i data-lucide="columns-3"></i> Simple column mapping</span>
                <span class="inv-config-chip green"><i data-lucide="shield-check"></i> Preview before commit</span>
                <span class="inv-config-chip amber"><i data-lucide="file-spreadsheet"></i> CSV · Excel · TSV</span>
            </div>
        </div>
        <div class="inv-config-actions">
            <button class="inv-config-btn" type="button" data-reset><i data-lucide="rotate-ccw"></i> Reset</button>
            <button class="inv-config-btn primary" type="button" data-choose-file><i data-lucide="file-up"></i> Choose file</button>
        </div>
    </header>

    <div class="inv-config-summary">
        <div class="inv-config-stat metric-blue"><span class="ms-metric-icon"><i data-lucide="file-spreadsheet"></i></span><div><span>File Rows</span><strong data-stat-rows>0</strong></div><span class="ms-mini-bars" aria-hidden="true"><i style="height:11px"></i><i style="height:18px"></i><i style="height:25px"></i><i style="height:17px"></i><i style="height:30px"></i><i style="height:23px"></i></span></div>
        <div class="inv-config-stat metric-green"><span class="ms-metric-icon"><i data-lucide="columns-3"></i></span><div><span>Mapped Columns</span><strong data-stat-mapped>0</strong></div><span class="ms-mini-bars" aria-hidden="true"><i style="height:9px"></i><i style="height:14px"></i><i style="height:21px"></i><i style="height:27px"></i><i style="height:20px"></i><i style="height:31px"></i></span></div>
        <div class="inv-config-stat metric-orange"><span class="ms-metric-icon"><i data-lucide="check-circle-2"></i></span><div><span>Valid</span><strong data-stat-ok>0</strong></div><span class="ms-mini-bars" aria-hidden="true"><i style="height:10px"></i><i style="height:16px"></i><i style="height:23px"></i><i style="height:19px"></i><i style="height:29px"></i><i style="height:25px"></i></span></div>
        <div class="inv-config-stat metric-purple"><span class="ms-metric-icon"><i data-lucide="alert-triangle"></i></span><div><span>Errors</span><strong data-stat-err>0</strong></div><span class="ms-mini-bars" aria-hidden="true"><i style="height:8px"></i><i style="height:15px"></i><i style="height:12px"></i><i style="height:24px"></i><i style="height:30px"></i><i style="height:18px"></i></span></div>
    </div>

    <div class="iimp-steps" aria-label="Import steps"><div class="iimp-step is-active" data-import-step="upload"><b>1</b><span><strong>Upload</strong><small>Choose catalogue file</small></span></div><div class="iimp-step" data-import-step="check"><b>2</b><span><strong>Check Data</strong><small>Validate mappings</small></span></div><div class="iimp-step" data-import-step="preview"><b>3</b><span><strong>Preview</strong><small>Review valid rows</small></span></div><div class="iimp-step" data-import-step="import"><b>4</b><span><strong>Import</strong><small>Commit valid rows</small></span></div></div>

    <div class="inv-config-workbench">
        <section class="inv-config-panel">
            <div class="inv-config-panel-head">
                <div class="inv-config-panel-title">
                    <h2>1. Upload</h2>
                    <p>Load the completed template. Recognised columns map automatically.</p>
                </div>
                <div class="inv-config-actions">
                    <button class="inv-config-btn" type="button" data-sample-template="xlsx"><i data-lucide="file-spreadsheet"></i> Download Sample Template</button>
                    <button class="inv-config-btn" type="button" data-sample-template="csv"><i data-lucide="file-text"></i> Download CSV Template</button>
                    <button class="inv-config-btn" type="button" data-save-map><i data-lucide="save"></i> Save mapping</button>
                </div>
            </div>
            <div class="inv-config-editor">
                <div class="inv-config-section">
                    <div class="inv-config-section-title"><h3>Source file</h3><p>Upload CSV, Excel (.xlsx / .xls), TSV, ODS, or paste delimited text.</p></div>
                    <div class="inv-config-section-body">
                        <div class="inv-config-upload-zone" data-upload-zone>
                            <span class="inv-config-upload-icon"><i data-lucide="file-spreadsheet"></i></span>
                            <span class="inv-config-upload-copy"><strong>Choose a catalogue file</strong><span>CSV, Excel, TSV and ODS are read in the browser so you can map and preview before import.</span><span class="inv-config-upload-file" data-file-name>No file selected</span></span>
                            <label class="inv-config-btn" for="invItemImportFile" data-file-button><i data-lucide="folder-open"></i> Browse</label>
                            <input id="invItemImportFile" class="inv-config-file-input" type="file" accept=".csv,.tsv,.txt,.xlsx,.xls,.ods,.xlsb,text/csv,text/tab-separated-values,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" data-file>
                        </div>
                        <div class="inv-config-file-meta">
                            <span class="inv-config-chip blue"><i data-lucide="file-type"></i> CSV · XLSX · XLS · TSV · ODS</span>
                            <span class="inv-config-chip green"><i data-lucide="package"></i> Opening stock stays off until selected</span>
                        </div>
                        <div class="inv-config-grid" data-sheet-wrap style="display:none;margin-top:12px;">
                            <div class="inv-config-field"><label>Worksheet</label><select class="inv-config-select" data-sheet></select></div>
                        </div>
                    </div>
                </div>

                <div class="inv-config-section">
                    <div class="inv-config-section-title"><h3>Paste data instead</h3><p>Paste CSV or tab-separated rows for a quick sample.</p></div>
                    <div class="inv-config-section-body">
                        <textarea class="inv-config-textarea" data-csv rows="7" placeholder="CATEGORY,SUB GROUP,VARIENTS,SIZE,AS ON 31.07.2026&#10;DISPLAY,BOX,10×10 BANGLE BOX,10×10,43"></textarea>
                    </div>
                </div>

                <div class="inv-config-section">
                    <div class="inv-config-section-title"><h3>Import defaults</h3><p>Used when the file does not contain a unit. New category names and unit codes are created automatically when needed.</p></div>
                    <div class="inv-config-section-body">
                        <div class="inv-config-grid">
                            <div class="inv-config-field"><label>Default item type</label>
                                <select class="inv-config-select" data-default-type>
                                    <option value="finished_goods" selected>Finished Goods</option>
                                    <option value="raw_material">Raw Materials</option>
                                    <option value="packaging_material">Packaging Materials</option>
                                </select>
                            </div>
                            <div class="inv-config-field"><label>Existing items</label>
                                <select class="inv-config-select" data-duplicate-mode>
                                    <option value="skip" selected>Skip existing</option>
                                    <option value="update">Update existing</option>
                                </select>
                            </div>
                            <div class="inv-config-field"><label>Default unit</label><select class="inv-config-select" data-default-unit><option value="PCS">Piece (PCS)</option></select></div>
                            <div class="inv-config-field"><label>Post opening stock</label>
                                <select class="inv-config-select" data-post-stock>
                                    <option value="0" selected>No — items only</option>
                                    <option value="1">Yes — post opening quantity</option>
                                </select>
                            </div>
                            <div class="inv-config-field" data-stock-field hidden><label>Opening date</label><input class="inv-config-input" type="date" data-opening-date></div>
                            <div class="inv-config-field" data-stock-field hidden><label>Warehouse</label><select class="inv-config-select" data-warehouse><option value="">Select warehouse</option></select></div>
                            <div class="inv-config-field" data-stock-field hidden><label>Stock location</label><select class="inv-config-select" data-location><option value="">Select location</option></select></div>
                        </div>
                    </div>
                </div>

                <details class="inv-config-section" data-advanced-mapping>
                    <summary style="padding:12px;cursor:pointer;font-size:12px;font-weight:650">Advanced mapping</summary>
                    <div class="inv-config-section-title"><h3>Saved mapping</h3><p>Reuse a previous source-column layout.</p></div>
                    <div class="inv-config-section-body">
                        <div class="inv-config-grid">
                            <div class="inv-config-field"><label>Saved mapping</label><select class="inv-config-select" data-map-saved><option value="">Blank mapping</option></select></div>
                            <div class="inv-config-field"><label>Mapping name</label><input class="inv-config-input" type="text" data-map-name placeholder="Display catalogue map"></div>
                        </div>
                    </div>
                </details>

                <details class="inv-config-section" data-advanced-columns>
                    <summary style="padding:12px;cursor:pointer;font-size:12px;font-weight:650">Review automatic column mapping</summary>
                    <div class="inv-config-section-title"><h3>Column mapping</h3><p>The sample template maps automatically: ITEM NAME, ITEM CODE, ITEM TYPE, CATEGORY, UNIT, SUPPLY METHOD, COST, OPENING QTY, STATUS, SKU, DESCRIPTION, HSN / SAC, SELLING PRICE and REORDER LEVEL. Examples and Instructions sheets are not imported.</p></div>
                    <div class="inv-config-section-body" data-map-rows>
                        <div class="inv-config-empty"><div><i data-lucide="columns-3"></i><strong>No columns loaded</strong><span>Choose or paste a CSV to build the mapping list.</span></div></div>
                    </div>
                </details>
            </div>
        </section>

        <section class="inv-config-panel">
            <div class="inv-config-panel-head">
                <div class="inv-config-panel-title">
                    <h2>2–4. Check, preview and import</h2>
                    <p>Review totals and import valid rows only.</p>
                </div>
                <div class="inv-config-actions">
                    <button class="inv-config-btn" type="button" data-preview><i data-lucide="shield-check"></i> Check Data</button>
                    <button class="inv-config-btn" type="button" data-show-valid disabled>Preview Valid Rows</button>
                    <button class="inv-config-btn" type="button" data-show-errors disabled>View Errors</button>
                    <button class="inv-config-btn" type="button" data-error-report disabled>Download Error Report</button>
                    <button class="inv-config-btn primary" type="button" data-commit-selected disabled><i data-lucide="check"></i> Import Selected (0)</button>
                    <button class="inv-config-btn" type="button" data-commit-all disabled><i data-lucide="list-checks"></i> Import All Valid</button>
                </div>
            </div>
            <div class="inv-config-editor">
                <p class="inv-config-step-note" data-import-state><i data-lucide="info"></i><span>Choose a file, then check the data.</span></p>
                <div class="inv-config-mini-stats">
                    <div class="inv-config-mini-stat"><span>Rows</span><strong data-preview-rows>0</strong></div>
                    <div class="inv-config-mini-stat"><span>Ready</span><strong data-preview-ok>0</strong></div>
                    <div class="inv-config-mini-stat"><span>Warnings</span><strong data-preview-warn>0</strong></div>
                    <div class="inv-config-mini-stat"><span>Errors</span><strong data-preview-err>0</strong></div>
                </div>
                <div class="iimp-progress" data-import-progress hidden>
                    <div class="iimp-progress-head"><strong data-import-progress-label>Preparing import…</strong><span data-import-progress-count>0 / 0</span></div>
                    <progress class="iimp-progress-meter" data-import-progress-meter max="100" value="0" aria-label="Import progress"></progress>
                </div>
                <div class="iimp-confirm" data-import-confirm hidden>
                    <h3 data-confirm-title>Import selected items?</h3>
                    <ul>
                        <li data-confirm-selected>Selected: 0</li>
                        <li data-confirm-create>Will create: 0</li>
                        <li data-confirm-update>Will update: 0</li>
                        <li data-confirm-skip>Will skip: 0</li>
                        <li data-confirm-stock>Opening stock: No</li>
                    </ul>
                    <div class="inv-config-actions">
                        <button class="inv-config-btn primary" type="button" data-confirm-yes>Import</button>
                        <button class="inv-config-btn" type="button" data-confirm-no>Cancel</button>
                    </div>
                </div>
                <div class="iimp-result" data-import-result hidden>
                    <h3 data-result-title>Import completed</h3>
                    <ul>
                        <li data-result-created>Created: 0</li>
                        <li data-result-updated>Updated: 0</li>
                        <li data-result-skipped>Skipped: 0</li>
                        <li data-result-failed>Failed: 0</li>
                    </ul>
                    <p class="inv-config-step-note" data-result-note></p>
                    <div class="inv-config-actions"><button class="inv-config-btn" type="button" data-open-items>View in Item Masters</button></div>
                </div>
                <div class="iimp-select-bar">
                    <input class="inv-config-input" type="search" data-row-search placeholder="Search name, code, type or category" aria-label="Filter preview rows">
                    <button class="inv-config-btn" type="button" data-select-all disabled>Select All Valid</button>
                    <button class="inv-config-btn" type="button" data-select-filtered disabled>Select Filtered</button>
                    <button class="inv-config-btn" type="button" data-select-none disabled>Deselect All</button>
                    <strong class="iimp-select-summary" data-selection-summary>0 valid items | 0 selected | 0 not selected</strong>
                </div>
                <div class="inv-config-preview-area" data-preview-table>
                    <div class="inv-config-empty"><div><i data-lucide="file-check-2"></i><strong>No preview yet</strong><span>Load a CSV, review the mapping and run Preview to see row-level validation.</span></div></div>
                </div>
            </div>
        </section>
    </div>
    <div class="inv-config-toast" data-toast></div>
</section>

<script>
(function(){
    'use strict';
    var root = document.getElementById('invItemImport');
    if (!root || root.dataset.ready === '1') return;
    root.dataset.ready = '1';

    var apiBase = root.dataset.apiBase;
    var qs = root.dataset.qs;
    var csrfName = root.dataset.csrfName || 'rise_csrf_token';
    var csrfHash = root.dataset.csrfHash || '';
    var csrfHeader = root.dataset.csrfHeader || 'X-CSRF-TOKEN';
    var state = { headers: [], rows: [], mapping: {}, preview: null, maps: [], attrs: [], warehouses: [], locations: [], units: [], fileName: '', workbook: null, sheetNames: [], activeSheet: '', rawText: '', importProgress: null, selected: {}, page: 1, pageSize: 50, query: '', listMode: 'all', pendingImport: null };
    var XLSX_SRC = <?= json_encode(base_url('Inventory_Assets/js/xlsx.full.min.js') . '?v=0.18.5') ?>;

    var TARGETS = [
        { id: '', label: '— Skip —' },
        { id: 'item_name', label: 'Item name' },
        { id: 'item_code', label: 'Item code' },
        { id: 'sku', label: 'SKU' },
        { id: 'category_group', label: 'Category group (parent)' },
        { id: 'category_code', label: 'Category (leaf)' },
        { id: 'unit_code', label: 'Unit code / short name' },
        { id: 'item_type', label: 'Item type' },
        { id: 'supply_policy', label: 'Supply method' },
        { id: 'hsn_code', label: 'HSN / SAC' },
        { id: 'standard_cost', label: 'Standard cost' },
        { id: 'standard_selling_price', label: 'Selling price' },
        { id: 'reorder_level', label: 'Reorder level' },
        { id: 'description', label: 'Description' },
        { id: 'status', label: 'Status' },
        { id: 'opening_qty', label: 'Opening quantity' }
    ];

    function url(path){ return apiBase + '/' + path + (qs ? ('?' + qs) : ''); }
    function readCookie(name){
        // Use bracket access so innerHTML re-parse cannot turn "document.cookie" into ";cookie"
        var parts = String((window['document'] && window['document']['cookie']) || '').split(';');
        for (var i=0;i<parts.length;i++){
            var part = parts[i].trim();
            if (part.indexOf(name + '=') === 0) {
                return decodeURIComponent(part.substring(name.length + 1));
            }
        }
        return '';
    }
    function currentCsrfHash(){
        if (csrfHash) return csrfHash;
        // Cookie-mode CSRF: browser already has rise_csrf_cookie from the server.
        var fromCookie = readCookie('rise_csrf_cookie');
        if (fromCookie) csrfHash = fromCookie;
        return csrfHash;
    }
    function withCsrfPayload(payload){
        payload = payload || {};
        var hash = currentCsrfHash();
        if (hash && csrfName) payload[csrfName] = hash;
        return payload;
    }
    function req(path, opts){
        opts = opts || {};
        var headers = {'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'};
        var hash = currentCsrfHash();
        if (hash) {
            headers[csrfHeader] = hash;
            headers['X-CSRF-TOKEN'] = hash;
            headers['X-CSRF-HASH'] = hash;
        }
        if (opts.body && typeof opts.body === 'string') {
            try {
                var parsedBody = JSON.parse(opts.body);
                opts = Object.assign({}, opts, { body: JSON.stringify(withCsrfPayload(parsedBody)) });
            } catch (ignore) {}
        }
        return fetch(url(path), Object.assign({headers:headers, credentials:'same-origin'}, opts)).then(function(response){
            var nextHash = response.headers.get('X-CSRF-TOKEN') || response.headers.get(csrfHeader);
            if (nextHash) csrfHash = nextHash;
            return response.text().then(function(text){
                var body = null;
                if (text && String(text).trim() !== '') {
                    try {
                        body = JSON.parse(text);
                    } catch (parseError) {
                        throw new Error('Server returned HTTP ' + response.status + ' (non-JSON). ' + String(text).replace(/\s+/g,' ').slice(0,160));
                    }
                }
                if (body && (body.csrf_hash || body.csrfHash)) {
                    csrfHash = body.csrf_hash || body.csrfHash;
                }
                if (!response.ok || (body && (body.status === 'error' || body.success === false))) {
                    var msg = (body && body.message) ? body.message : ('Request failed (HTTP ' + response.status + ')');
                    if (response.status === 403 && (!body || !body.message)) {
                        msg = 'Import blocked (HTTP 403). Hard-refresh after uploading the latest item-import.php so CSRF token is sent with Preview.';
                    }
                    throw new Error(msg);
                }
                if (!body) throw new Error('Empty server response (HTTP ' + response.status + ')');
                return body.data !== undefined ? body.data : body;
            });
        });
    }
    // Avoid raw "<" / entity maps in this script so AJAX innerHTML cannot mangle source
    function esc(value){
        return String(value == null ? '' : value).replace(/[&\u003c>"']/g, function(c){
            if (c === '&') return '\u0026amp;';
            if (c === '\u003c') return '\u0026lt;';
            if (c === '>') return '\u0026gt;';
            if (c === '"') return '\u0026quot;';
            return '\u0026#39;';
        });
    }
    function setImportState(message){
        var el = root.querySelector('[data-import-state] span');
        if (el) el.textContent = message;
    }
    function toast(message, error){
        var el = root.querySelector('[data-toast]');
        el.textContent = message;
        el.className = 'inv-config-toast show' + (error ? ' error' : '');
        clearTimeout(el._timer);
        el._timer = setTimeout(function(){el.className='inv-config-toast';},4500);
    }
    function setImportProgress(result, visible, label){
        var wrap=root.querySelector('[data-import-progress]');
        if(!wrap)return;
        wrap.hidden=!visible;
        var previous=state.importProgress||{};
        var processed=Number(result&&result.processed!=null?result.processed:(previous.processed||0));
        var total=Number(result&&result.total!=null?result.total:(previous.total||(state.preview&&state.preview.total)||state.rows.length||0));
        var pct=Number(result&&result.progress_percent!=null?result.progress_percent:(previous.progress_percent||0));
        if(!pct&&total>0)pct=Math.min(100,Math.floor((processed/total)*100));
        state.importProgress={processed:processed,total:total,progress_percent:pct};refreshImportSteps();
        root.querySelector('[data-import-progress-label]').textContent=label||(result&&result.done?'Import complete':'Importing catalogue…');
        root.querySelector('[data-import-progress-count]').textContent=processed+' / '+total;
        root.querySelector('[data-import-progress-meter]').value=Math.max(0,Math.min(100,pct));
    }
    function todayYmd(){
        var d=new Date();
        var m=String(d.getMonth()+1); if(m.length<2)m='0'+m;
        var day=String(d.getDate()); if(day.length<2)day='0'+day;
        return d.getFullYear()+'-'+m+'-'+day;
    }
    function collectOptions(){
        return {
            default_unit_code: (root.querySelector('[data-default-unit]').value || 'PCS').trim(),
            default_item_type: root.querySelector('[data-default-type]').value || 'finished_goods',
            duplicate_mode: root.querySelector('[data-duplicate-mode]').value || 'skip',
            opening_date: root.querySelector('[data-opening-date]').value || todayYmd(),
            post_opening_stock: root.querySelector('[data-post-stock]').value === '1',
            auto_create_categories: true,
            auto_create_units: true,
            warehouse_id: Number(root.querySelector('[data-warehouse]').value || 0),
            location_id: Number(root.querySelector('[data-location]').value || 0)
        };
    }
    function refreshImportSteps(){
        var hasRows=state.rows.length>0, hasPreview=!!state.preview, imported=!!(state.importProgress&&Number(state.importProgress.processed||0)>0&&Number(state.importProgress.processed||0)>=Number(state.importProgress.total||0));
        root.querySelectorAll('[data-import-step]').forEach(function(step){step.classList.remove('is-active','is-done');});
        var upload=root.querySelector('[data-import-step="upload"]'),check=root.querySelector('[data-import-step="check"]'),preview=root.querySelector('[data-import-step="preview"]'),commit=root.querySelector('[data-import-step="import"]');
        if(upload)upload.classList.add(hasRows?'is-done':'is-active');
        if(check){if(hasPreview)check.classList.add('is-done');else if(hasRows)check.classList.add('is-active');}
        if(preview){if(hasPreview)preview.classList.add(imported?'is-done':'is-active');}
        if(commit){if(imported)commit.classList.add('is-done');else if(hasPreview)commit.classList.add('is-active');}
    }
    function refreshSummary(){
        var mapped = Object.keys(state.mapping).filter(function(key){ return !!state.mapping[key]; }).length;
        root.querySelector('[data-stat-rows]').textContent = state.rows.length;
        root.querySelector('[data-stat-mapped]').textContent = mapped;
        root.querySelector('[data-preview-rows]').textContent = state.rows.length;
        refreshImportSteps();
        root.querySelector('[data-file-name]').textContent = state.fileName || 'No file selected';
    }
    function detectDelimiter(text){
        var sample = String(text || '').split(/\r?\n/).slice(0, 12).join('\n');
        var candidates = [',', '\t', ';', '|'];
        var best = ',';
        var bestScore = -1;
        candidates.forEach(function(delim){
            var counts = sample.split(/\r?\n/).map(function(line){
                if (!line) return 0;
                var count = 0, quoted = false;
                for (var i = 0; i < line.length; i++) {
                    var ch = line[i];
                    if (ch === '"') { quoted = !quoted; continue; }
                    if (!quoted && ch === delim) count++;
                }
                return count;
            }).filter(function(n){ return n > 0; });
            if (!counts.length) return;
            var score = counts.reduce(function(a,b){return a+b;},0);
            // Prefer the delimiter that appears most often across sample rows.
            if (score > bestScore) {
                bestScore = score;
                best = delim;
            }
        });
        return best;
    }
    function splitDelimitedLine(line, delim){
        var out=[], current='', quoted=false;
        for (var i=0;i<line.length;i++){
            var ch=line[i];
            if (ch==='"'){ if(quoted&&line[i+1]==='"'){current+='"';i++;} else quoted=!quoted; continue; }
            if (ch===delim && !quoted){ out.push(current); current=''; continue; }
            current+=ch;
        }
        out.push(current);
        return out.map(function(value){ return String(value == null ? '' : value).trim(); });
    }
    function parseDelimited(text, delim){
        text = String(text || '').replace(/^\uFEFF/, '');
        var lines = text.split(/\r?\n/);
        delim = delim || detectDelimiter(text);
        var headerIndex = -1;
        for (var i=0;i<lines.length;i++){
            if (String(lines[i] || '').trim() !== '') { headerIndex = i; break; }
        }
        if (headerIndex < 0) return {headers:[], rows:[]};
        var headers = splitDelimitedLine(lines[headerIndex], delim).map(function(h, idx){
            return h !== '' ? h : ('Column ' + (idx + 1));
        });
        var rows = [];
        for (var rowIndex=headerIndex+1; rowIndex<lines.length; rowIndex++){
            if (String(lines[rowIndex] || '').trim() === '') continue;
            var columns = splitDelimitedLine(lines[rowIndex], delim);
            var blank = columns.every(function(value){ return String(value || '').trim() === ''; });
            if (blank) continue;
            var row = {__source_row: rowIndex + 1};
            headers.forEach(function(header, index){
                row[header] = columns[index] != null ? columns[index] : '';
            });
            rows.push(row);
        }
        return {headers:headers, rows:rows};
    }
    function parseCsv(text){ return parseDelimited(text); }
    function cellToString(value){
        if (value == null) return '';
        if (typeof value === 'number' && isFinite(value)) {
            // Avoid scientific notation surprises for stock counts.
            return String(value);
        }
        if (Object.prototype.toString.call(value) === '[object Date]' && !isNaN(value.getTime())) {
            var y = value.getFullYear();
            var m = String(value.getMonth()+1); if (m.length < 2) m = '0'+m;
            var d = String(value.getDate()); if (d.length < 2) d = '0'+d;
            return y + '-' + m + '-' + d;
        }
        return String(value).trim();
    }
    function matrixToParsed(matrix){
        var rowsRaw = Array.isArray(matrix) ? matrix : [];
        var headerIndex = -1;
        for (var i=0;i<rowsRaw.length;i++){
            var candidate = Array.isArray(rowsRaw[i]) ? rowsRaw[i] : [];
            var hasValue = candidate.some(function(cell){ return cellToString(cell) !== ''; });
            if (hasValue) { headerIndex = i; break; }
        }
        if (headerIndex < 0) return {headers:[], rows:[]};
        var headerCells = rowsRaw[headerIndex] || [];
        var headers = [];
        var seen = {};
        for (var h=0; h<headerCells.length; h++){
            var label = cellToString(headerCells[h]) || ('Column ' + (h + 1));
            var unique = label;
            var n = 2;
            while (seen[unique.toLowerCase()]) {
                unique = label + ' (' + n + ')';
                n++;
            }
            seen[unique.toLowerCase()] = true;
            headers.push(unique);
        }
        if (!headers.length) return {headers:[], rows:[]};
        var rows = [];
        for (var r=headerIndex+1; r<rowsRaw.length; r++){
            var cells = Array.isArray(rowsRaw[r]) ? rowsRaw[r] : [];
            var blank = true;
            var row = {__source_row: r + 1};
            headers.forEach(function(header, index){
                var value = cellToString(cells[index]);
                if (value !== '') blank = false;
                row[header] = value;
            });
            if (!blank) rows.push(row);
        }
        return {headers:headers, rows:rows};
    }
    function loadXlsxLibrary(){
        if (window.XLSX && window.XLSX.utils) return Promise.resolve(window.XLSX);
        return new Promise(function(resolve, reject){
            var existing = document.querySelector('script[data-inv-xlsx="1"]');
            if (existing) {
                existing.addEventListener('load', function(){ resolve(window.XLSX); });
                existing.addEventListener('error', function(){ reject(new Error('Unable to load Excel reader.')); });
                return;
            }
            var script = document.createElement('script');
            script.src = XLSX_SRC;
            script.async = true;
            script.dataset.invXlsx = '1';
            script.onload = function(){
                if (window.XLSX && window.XLSX.utils) resolve(window.XLSX);
                else reject(new Error('Excel reader loaded but is unavailable.'));
            };
            script.onerror = function(){ reject(new Error('Unable to load Excel reader from Inventory assets.')); };
            document.head.appendChild(script);
        });
    }
    function fileExtension(name){
        var parts = String(name || '').toLowerCase().split('.');
        return parts.length > 1 ? parts.pop() : '';
    }
    function isSpreadsheetFile(file){
        var ext = fileExtension(file && file.name);
        return ['xlsx','xls','xlsb','ods','xlsm'].indexOf(ext) >= 0;
    }
    function isTextTableFile(file){
        var ext = fileExtension(file && file.name);
        return ['csv','tsv','txt'].indexOf(ext) >= 0 || !(file && file.name);
    }
    function renderSheetOptions(names, active){
        var wrap = root.querySelector('[data-sheet-wrap]');
        var select = root.querySelector('[data-sheet]');
        if (!wrap || !select) return;
        if (!names || names.length < 2) {
            wrap.style.display = 'none';
            select.innerHTML = '';
            return;
        }
        wrap.style.display = '';
        select.innerHTML = names.map(function(name){
            return '<option value="'+esc(name)+'"'+(name===active?' selected':'')+'>'+esc(name)+'</option>';
        }).join('');
    }
    function setPastePreview(text){
        var box = root.querySelector('[data-csv]');
        if (!box) return;
        var raw = String(text || '');
        // Keep paste box light; full rows stay in memory for Preview/Commit.
        var lines = raw.split(/\r?\n/);
        box.value = lines.length > 40 ? (lines.slice(0, 40).join('\n') + '\n… (' + Math.max(0, lines.length - 40) + ' more lines in memory)') : raw;
    }
    function loadSelectedFile(file){
        if (!file) return;
        state.fileName = file.name || '';
        state.workbook = null;
        state.sheetNames = [];
        state.activeSheet = '';
        state.rawText = '';
        renderSheetOptions([], '');
        refreshSummary();
        toast('Reading ' + state.fileName + '…', false);

        var onText = function(text){
            state.rawText = String(text || '');
            var parsed = parseDelimited(state.rawText, fileExtension(file.name) === 'tsv' ? '\t' : null);
            if (!parsed.headers.length) {
                throw new Error('No header row found in file.');
            }
            applyParsed(parsed);
            setPastePreview(state.rawText);
            toast((fileExtension(file.name).toUpperCase() || 'File') + ' loaded · ' + parsed.rows.length + ' rows', false);
            setImportState('File loaded. Mapping is ready. Run Check Data.');
        };

        if (isSpreadsheetFile(file)) {
            readSpreadsheetFile(file).then(function(workbook){
                state.workbook = workbook;
                state.sheetNames = workbook.SheetNames || [];
                if (!state.sheetNames.length) throw new Error('The workbook has no worksheets.');
                applySheet(firstImportSheet(state.sheetNames));
                var sheetNote = state.sheetNames.length > 1 ? (' · sheet "' + state.activeSheet + '" of ' + state.sheetNames.length + '. Other sheets are not combined.') : (' · sheet "' + state.activeSheet + '"');
                toast((fileExtension(file.name).toUpperCase() || 'Sheet') + ' loaded' + sheetNote + ' · ' + state.rows.length + ' rows', false);
                setImportState('File loaded. Mapping is ready. Run Check Data.');
            }).catch(function(error){
                toast(error.message || 'Unable to read spreadsheet', true);
            });
            return;
        }

        readTextFile(file).then(onText).catch(function(error){
            toast(error.message || 'Unable to read file', true);
        });
    }
    function isGuideSheet(name){
        var text = String(name || '').trim().toLowerCase();
        return text === 'examples' || text === 'instructions' || text.indexOf('example') === 0 || text.indexOf('instruction') === 0;
    }
    function firstImportSheet(names){
        names = names || [];
        for (var i = 0; i < names.length; i++) {
            if (!isGuideSheet(names[i])) return names[i];
        }
        return names[0] || '';
    }
    function applySheet(sheetName){
        if (!state.workbook || !window.XLSX) return;
        var name = sheetName || firstImportSheet(state.workbook.SheetNames);
        if (isGuideSheet(name)) {
            toast('The ' + name + ' sheet is guidance only. Fill and import the Items - Import Data sheet.', true);
            renderSheetOptions(state.sheetNames, state.activeSheet || firstImportSheet(state.sheetNames));
            return;
        }
        var sheet = state.workbook.Sheets[name];
        if (!sheet) throw new Error('Worksheet not found: ' + name);
        state.activeSheet = name;
        var matrix = window.XLSX.utils.sheet_to_json(sheet, { header: 1, defval: '', raw: false, blankrows: true });
        var parsed = matrixToParsed(matrix);
        if (!parsed.headers.length) throw new Error('Worksheet "' + name + '" has no header row.');
        applyParsed(parsed);
        state.rawText = '';
        setPastePreview('');
        renderSheetOptions(state.sheetNames, name);
    }
    function readSpreadsheetFile(file){
        return loadXlsxLibrary().then(function(XLSX){
            return new Promise(function(resolve, reject){
                var reader = new FileReader();
                reader.onload = function(){
                    try {
                        var data = new Uint8Array(reader.result);
                        var workbook = XLSX.read(data, { type: 'array', cellDates: true });
                        resolve(workbook);
                    } catch (error) {
                        reject(error);
                    }
                };
                reader.onerror = function(){ reject(new Error('Unable to read spreadsheet file.')); };
                reader.readAsArrayBuffer(file);
            });
        });
    }
    function readTextFile(file){
        return new Promise(function(resolve, reject){
            var reader = new FileReader();
            reader.onload = function(){ resolve(String(reader.result || '')); };
            reader.onerror = function(){ reject(new Error('Unable to read text file.')); };
            // Excel-exported CSVs are often Windows/ANSI; UTF-8 is still the best default.
            try {
                reader.readAsText(file, 'UTF-8');
            } catch (error) {
                reader.readAsText(file);
            }
        });
    }
    function guessMap(header){
        var normalized=String(header||'').toLowerCase().replace(/[^a-z0-9]+/g,'_').replace(/^_+|_+$/g,'');
        var raw=String(header||'').toLowerCase().trim();
        if (normalized === 'available_qty' || normalized === 'available_quantity') return '';
        if (normalized === 'category' || normalized === 'category_group' || normalized === 'group' || normalized === 'parent_category') return 'category_group';
        if (normalized === 'sub_group' || normalized === 'subgroup' || normalized === 'subcategory' || normalized === 'sub_category' || normalized === 'category_code') return 'category_code';
        if(/\bas[\s_-]*on\b|\bclosing\b|\bon[\s_-]*hand\b|\bstock\b|\bqty\b|\bquantity\b|\bbalance\b/.test(raw) || /^\d{1,2}[.\-\/]\d{1,2}[.\-\/]\d{2,4}$/.test(raw)){
            return 'opening_qty';
        }
        var aliases={
            name:'item_name',item:'item_name',item_name:'item_name',varients:'item_name',variants:'item_name',variant:'item_name',
            code:'item_code',itemcode:'item_code',item_code:'item_code',
            type:'item_type',item_type:'item_type',
            item_use:'item_use',use:'item_use',usage:'item_use',
            item_type:'item_type',supply_method:'supply_policy',
            category:'category_group',category_group:'category_group',group:'category_group',
            category_code:'category_code',sub_group:'category_code',subgroup:'category_code',
            reorder:'reorder_level',reorder_level:'reorder_level',reorder_qty:'reorder_level',
            uom:'unit_code',unit:'unit_code',unit_code:'unit_code',
            hsn:'hsn_code',hsn_sac:'hsn_code',cost:'standard_cost',standard_cost:'standard_cost',
            price:'standard_selling_price',selling_price:'standard_selling_price',barcode:'barcode_value',
            size:'description',desc:'description',description:'description',
            opening_qty:'opening_qty',stock_qty:'opening_qty',closing_stock:'opening_qty'
        };
        if(TARGETS.some(function(target){return target.id===normalized;}))return normalized;
        if(aliases[normalized])return aliases[normalized];
        return '';
    }
    function targetOptions(selected){
        var html=TARGETS.map(function(target){return '<option value="'+esc(target.id)+'"'+(target.id===selected?' selected':'')+'>'+esc(target.label)+'</option>';}).join('');
        return html;
    }
    function renderMaps(){
        var wrap=root.querySelector('[data-map-rows]');
        if(!state.headers.length){
            wrap.innerHTML='<div class="inv-config-empty"><div><i data-lucide="columns-3"></i><strong>No columns loaded</strong><span>Choose or paste a CSV to build the mapping list.</span></div></div>';
            refreshSummary();
            if(window.lucide&&window.lucide.createIcons)window.lucide.createIcons();
            return;
        }
        wrap.innerHTML=state.headers.map(function(header){
            var selected=state.mapping[header]!=null?state.mapping[header]:guessMap(header);
            state.mapping[header]=selected;
            return '<div class="inv-config-import-map-row"><div class="inv-config-field"><label>Source column</label><input class="inv-config-input" readonly value="'+esc(header)+'"></div><div class="inv-config-field"><label>Item Master target</label><select class="inv-config-select" data-src="'+esc(header)+'">'+targetOptions(selected)+'</select></div></div>';
        }).join('');
        wrap.querySelectorAll('select[data-src]').forEach(function(select){
            select.addEventListener('change',function(){state.mapping[select.dataset.src]=select.value;refreshSummary();invalidatePreview('Mapping changed. Run Check Data again.');});
        });
        var requiredRecognized=Object.keys(state.mapping).some(function(key){return state.mapping[key]==='item_name';});
        var advanced=root.querySelector('[data-advanced-mapping]'),columns=root.querySelector('[data-advanced-columns]');
        if(advanced)advanced.open=!requiredRecognized;
        if(columns)columns.open=true;
        refreshSummary();
    }
    function applyParsed(parsed){
        state.headers=parsed.headers;
        state.rows=parsed.rows;
        state.preview=null;
        state.mapping={};
        state.selected={};
        state.page=1;
        state.query='';
        state.listMode='all';
        state.pendingImport=null;
        var search=root.querySelector('[data-row-search]');
        if(search)search.value='';
        hideConfirm();
        setImportButtons(false);
        root.querySelector('[data-stat-ok]').textContent='0';
        root.querySelector('[data-stat-err]').textContent='0';
        root.querySelector('[data-preview-ok]').textContent='0';
        root.querySelector('[data-preview-err]').textContent='0';
        root.querySelector('[data-preview-warn]').textContent='0';
        updateSelectionSummary();
        setImportProgress({},false,'');
        renderMaps();
        root.querySelector('[data-preview-table]').innerHTML='<div class="inv-config-empty"><div><i data-lucide="list-checks"></i><strong>'+state.rows.length+' rows loaded</strong><span>Review defaults and mapping, then run Check Data. Nothing is selected until you choose rows.</span></div></div>';
        if(window.lucide&&window.lucide.createIcons)window.lucide.createIcons();
    }
    function typeLabel(value){
        return {finished_goods:'Finished Goods',raw_material:'Raw Materials',packaging_material:'Packaging Materials'}[value]||value||'';
    }
    function rowErrors(row){return (row&&(row._errors||row.errors))||[];}
    function isSelectable(row){return row&&row._import_key&&rowErrors(row).length===0;}
    function previewRowsAll(){return (state.preview&&state.preview.rows)||[];}
    function hideConfirm(){var box=root.querySelector('[data-import-confirm]');if(box)box.hidden=true;}
    function setImportButtons(busy){
        var stats=selectionStats();
        var ready=!!(state.preview&&state.preview.job_id)&&!busy;
        var selectedBtn=root.querySelector('[data-commit-selected]');
        var allBtn=root.querySelector('[data-commit-all]');
        if(selectedBtn){
            selectedBtn.disabled=!ready||stats.selected===0;
            if(!busy)selectedBtn.innerHTML='<i data-lucide="check"></i> Import Selected ('+stats.selected+')';
        }
        if(allBtn)allBtn.disabled=!ready||stats.valid===0;
        ['data-select-all','data-select-filtered','data-select-none'].forEach(function(name){
            var el=root.querySelector('['+name+']');
            if(el)el.disabled=!ready;
        });
        if(window.lucide&&window.lucide.createIcons)window.lucide.createIcons();
    }
    function selectionStats(){
        var valid=0,selected=0;
        previewRowsAll().forEach(function(row){
            if(!isSelectable(row))return;
            valid++;
            if(state.selected[row._import_key])selected++;
        });
        return {valid:valid,selected:selected,rest:Math.max(0,valid-selected)};
    }
    function updateSelectionSummary(){
        var stats=selectionStats();
        var el=root.querySelector('[data-selection-summary]');
        if(el)el.textContent=stats.valid+' valid items | '+stats.selected+' selected | '+stats.rest+' not selected';
        setImportButtons(!!state.pendingImport);
    }
    function invalidatePreview(message){
        if(!state.preview)return;
        state.preview=null;
        state.selected={};
        state.page=1;
        state.pendingImport=null;
        hideConfirm();
        root.querySelector('[data-stat-ok]').textContent='0';
        root.querySelector('[data-stat-err]').textContent='0';
        root.querySelector('[data-preview-ok]').textContent='0';
        root.querySelector('[data-preview-err]').textContent='0';
        root.querySelector('[data-preview-warn]').textContent='0';
        root.querySelector('[data-show-valid]').disabled=true;
        root.querySelector('[data-show-errors]').disabled=true;
        root.querySelector('[data-error-report]').disabled=true;
        updateSelectionSummary();
        setImportState(message||'Validation is out of date. Run Check Data again.');
        root.querySelector('[data-preview-table]').innerHTML='<div class="inv-config-empty"><div><strong>Check data again</strong><span>The last validation was cleared because the mapping or defaults changed.</span></div></div>';
    }
    function syncStockFields(){
        var on=root.querySelector('[data-post-stock]').value==='1';
        root.querySelectorAll('[data-stock-field]').forEach(function(el){el.hidden=!on;});
    }
    function stockReady(){
        if(root.querySelector('[data-post-stock]').value!=='1')return true;
        if(!root.querySelector('[data-warehouse]').value||!root.querySelector('[data-location]').value||!root.querySelector('[data-opening-date]').value){
            toast('Choose an opening date, warehouse and stock location before posting opening stock.',true);
            return false;
        }
        return true;
    }
    function rowSearchText(row){
        var cat=[row.category_group,row.category_code].filter(Boolean).join(' ');
        return String((row.item_name||'')+' '+(row.item_code||'')+' '+typeLabel(row.item_type)+' '+cat).toLowerCase();
    }
    function visibleRows(){
        var q=String(state.query||'').toLowerCase().trim();
        return previewRowsAll().filter(function(row){
            var bad=rowErrors(row).length>0;
            if(state.listMode==='valid'&&(bad||row._disposition==='skip'))return false;
            if(state.listMode==='errors'&&!bad)return false;
            if(q&&rowSearchText(row).indexOf(q)===-1)return false;
            return true;
        });
    }
    function paintPreviewTable(){
        if(!state.preview)return;
        var rows=visibleRows();
        var pages=Math.max(1,Math.ceil(rows.length/state.pageSize));
        if(state.page>pages)state.page=pages;
        if(state.page<1)state.page=1;
        var start=(state.page-1)*state.pageSize;
        var pageRows=rows.slice(start,start+state.pageSize);
        var pageKeys=pageRows.filter(isSelectable).map(function(row){return row._import_key;});
        var pageSelected=pageKeys.filter(function(key){return !!state.selected[key];}).length;
        var headChecked=pageKeys.length>0&&pageSelected===pageKeys.length;
        var html='<div class="inv-config-table-wrap"><table class="inv-config-table"><thead><tr><th><input type="checkbox" data-select-page '+(headChecked?'checked ':'')+(pageKeys.length?'':'disabled ')+'aria-label="Select visible rows"></th><th>Row</th><th>Item name</th><th>Item code</th><th>Item type</th><th>Category</th><th>Unit</th><th>Opening qty</th><th>Validation</th><th>Action</th></tr></thead><tbody>';
        if(!pageRows.length){
            html+='<tr><td colspan="10">No preview rows match this filter.</td></tr>';
        }else{
            pageRows.forEach(function(row){
                var errors=rowErrors(row);
                var warnings=row._warnings||[];
                var action=row._disposition==='update'?'Update existing':(row._disposition==='skip'?'Skip existing':'Create');
                var cat=[row.category_group,row.category_code].filter(Boolean).join(' / ');
                var validation=errors.length?'<span class="inv-config-chip red">Error</span> <span>'+esc(errors.join('; '))+'</span>':(warnings.length?'<span class="inv-config-chip amber">Warning</span>':'<span class="inv-config-chip green">Ready</span>');
                var box=isSelectable(row)?'<input type="checkbox" data-row-key="'+esc(row._import_key)+'" '+(state.selected[row._import_key]?'checked ':'')+'aria-label="Select row '+esc(row._row||'')+'">':'';
                html+='<tr><td>'+box+'</td><td>'+esc(row._row||'')+'</td><td><strong>'+esc(row.item_name||'')+'</strong></td><td>'+esc(row.item_code||'')+'</td><td>'+esc(typeLabel(row.item_type))+'</td><td>'+esc(cat)+'</td><td>'+esc(row.unit_code||'')+'</td><td>'+esc(row.opening_qty!=null?row.opening_qty:'')+'</td><td>'+validation+'</td><td><span class="inv-config-chip blue">'+esc(action)+'</span></td></tr>';
            });
        }
        html+='</tbody></table></div><div class="iimp-pager"><button class="inv-config-btn" type="button" data-page-prev '+(state.page<=1?'disabled':'')+'>Previous</button><span>'+state.page+' / '+pages+' · '+rows.length+' shown</span><button class="inv-config-btn" type="button" data-page-next '+(state.page>=pages?'disabled':'')+'>Next</button></div>';
        root.querySelector('[data-preview-table]').innerHTML=html;
        var head=root.querySelector('[data-select-page]');
        if(head)head.indeterminate=pageSelected>0&&pageSelected<pageKeys.length;
    }
    function renderPreview(data){
        state.preview=data;
        state.selected={};
        state.page=1;
        state.listMode='all';
        state.pendingImport=null;
        refreshImportSteps();
        var rows=previewRowsAll();
        var ok=data&&data.valid!=null?Number(data.valid):0;
        var bad=data&&data.invalid!=null?Number(data.invalid):0;
        var warnings=data&&data.warnings!=null?Number(data.warnings):0;
        var total=data&&data.total!=null?Number(data.total):rows.length;
        root.querySelector('[data-stat-rows]').textContent=state.rows.length;
        root.querySelector('[data-stat-ok]').textContent=ok;
        root.querySelector('[data-stat-err]').textContent=bad;
        root.querySelector('[data-preview-rows]').textContent=total;
        root.querySelector('[data-preview-ok]').textContent=ok;
        root.querySelector('[data-preview-err]').textContent=bad;
        root.querySelector('[data-preview-warn]').textContent=warnings;
        root.querySelector('[data-show-valid]').disabled=!(ok>0);
        root.querySelector('[data-show-errors]').disabled=!(bad>0);
        root.querySelector('[data-error-report]').disabled=!(bad>0);
        updateSelectionSummary();
        paintPreviewTable();
    }
    function previewRows(showErrors){
        state.listMode=showErrors?'errors':'valid';
        state.page=1;
        paintPreviewTable();
    }
    function downloadErrorReport(){
        if(!state.preview)return;var rows=(state.preview.rows||[]).filter(function(row){return (row._errors||row.errors||[]).length>0;});
        var csv='Row,Item Name,Item Code,Item Type,Category,Unit,Opening Quantity,Reason\r\n'+rows.map(function(row){
            var cat=[row.category_group,row.category_code].filter(Boolean).join(' / ');
            return [row._row||'',row.item_name||'',row.item_code||'',typeLabel(row.item_type),cat,row.unit_code||'',row.opening_qty!=null?row.opening_qty:'',(row._errors||row.errors||[]).join('; ')].map(function(v){return '"'+String(v).replace(/"/g,'""')+'"';}).join(',');
        }).join('\r\n');
        var a=document.createElement('a');a.href=URL.createObjectURL(new Blob([csv],{type:'text/csv;charset=utf-8'}));a.download='Inventory_Import_Errors.csv';a.click();setTimeout(function(){URL.revokeObjectURL(a.href);},1000);
    }
    function asRows(payload){
        if(Array.isArray(payload))return payload;
        if(payload&&Array.isArray(payload.rows))return payload.rows;
        if(payload&&Array.isArray(payload.units))return payload.units;
        return [];
    }
    function fillUnits(){
        var select=root.querySelector('[data-default-unit]');
        if(!select)return;
        var current=String(select.value||'PCS').toUpperCase();
        var units=state.units.filter(function(unit){return String(unit.status||'active')==='active'&&String(unit.unit_short_name||'').trim()!=='';});
        if(!units.length){
            select.innerHTML='<option value="PCS">Piece (PCS)</option>';
            select.value='PCS';
            return;
        }
        select.innerHTML=units.map(function(unit){
            var code=String(unit.unit_short_name||'').trim();
            var name=String(unit.unit_name||code).trim();
            return '<option value="'+esc(code)+'">'+esc(name+' ('+code+')')+'</option>';
        }).join('');
        var match=units.find(function(unit){return String(unit.unit_short_name||'').toUpperCase()===current;});
        select.value=match?String(match.unit_short_name):String(units[0].unit_short_name);
    }
    function fillWarehouses(){
        var select=root.querySelector('[data-warehouse]');
        var rows=state.warehouses.filter(function(row){return String(row.status||'active')==='active';});
        select.innerHTML='<option value="">Select warehouse</option>'+(rows.length?rows.map(function(row){
            return '<option value="'+esc(row.id)+'">'+esc((row.warehouse_name||'Warehouse')+' ('+(row.warehouse_code||('#'+row.id))+')')+'</option>';
        }).join(''):'<option value="" disabled>No warehouse for this branch</option>');
        var preferred=rows.find(function(row){return Number(row.is_default||0)===1;})
            || rows.find(function(row){return String(row.warehouse_code||'').toUpperCase()==='MAIN-WH';})
            || rows.find(function(row){return String(row.warehouse_code||'').toUpperCase()==='WH-MAIN';})
            || rows[0];
        if(preferred){select.value=String(preferred.id);}
        fillLocations();
    }
    function stockLocation(row){
        return Number(row.is_stock_holding||0)===1
            && String(row.status||'active')==='active'
            && Number(row.is_quarantine||0)!==1
            && Number(row.is_qc_hold||0)!==1
            && Number(row.is_receiving_staging||0)!==1
            && Number(row.is_outbound_staging||0)!==1;
    }
    function fillLocations(){
        var warehouseId=Number(root.querySelector('[data-warehouse]').value||0);
        var select=root.querySelector('[data-location]');
        var inWarehouse=state.locations.filter(function(row){return Number(row.warehouse_id||0)===warehouseId;});
        var rows=inWarehouse.filter(stockLocation);
        if(!rows.length){
            rows=inWarehouse.filter(function(row){
                return String(row.status||'active')==='active' && Number(row.is_quarantine||0)!==1 && Number(row.is_qc_hold||0)!==1 && Number(row.is_stock_holding||0)===1;
            });
        }
        select.innerHTML='<option value="">Select location</option>'+(rows.length?rows.map(function(row){
            return '<option value="'+esc(row.id)+'">'+esc((row.location_name||row.location_code||('Location #'+row.id)))+'</option>';
        }).join(''):'<option value="" disabled>No stock location in this warehouse</option>');
        var preferred=rows.find(function(row){return /BIN|Bin/i.test(String(row.location_code||'')+' '+String(row.location_name||''));}) || rows[0];
        if(preferred)select.value=String(preferred.id);
        if(state.preview)invalidatePreview('Import defaults changed. Run Check Data again.');
    }
    function loadMaps(){
        function loadOne(path){return req(path).catch(function(){return [];});}
        return Promise.all([loadOne('import/maps'),loadOne('warehouses'),loadOne('locations'),loadOne('units')]).then(function(results){
            state.maps=asRows(results[0]);
            state.attrs=[];
            state.warehouses=asRows(results[1]);
            state.locations=asRows(results[2]);
            state.units=asRows(results[3]);
            var select=root.querySelector('[data-map-saved]');
            select.innerHTML='<option value="">Blank mapping</option>'+state.maps.map(function(map){return '<option value="'+esc(map.id)+'">'+esc(map.map_name||map.name||('Map #'+map.id))+'</option>';}).join('');
            fillUnits();
            fillWarehouses();
        });
    }

    function openFilePicker(){
        var input = root.querySelector('[data-file]');
        if (!input) {
            toast('File picker is missing on this page', true);
            return;
        }
        try {
            input.click();
        } catch (error) {
            toast('Unable to open file picker', true);
        }
    }
    root.querySelector('[data-opening-date]').value=todayYmd();
    root.querySelector('[data-warehouse]').addEventListener('change',fillLocations);
    function downloadSampleTemplate(format){
        var csv = format === 'csv';
        var q = qs ? (qs + '&') : '';
        q += 'format=' + (csv ? 'csv' : 'xlsx');
        return fetch(apiBase + '/import-template?' + q, {headers:{'X-Requested-With':'XMLHttpRequest'}, credentials:'same-origin'}).then(function(response){
            var type = response.headers.get('Content-Type') || '';
            if (!response.ok || type.indexOf('application/json') !== -1) {
                return response.json().then(function(body){ throw new Error((body && body.message) || 'Template download failed'); });
            }
            return response.blob().then(function(blob){
                var link = document.createElement('a');
                link.href = URL.createObjectURL(blob);
                link.download = csv ? 'Inventory_Items_Import_Template.csv' : 'Inventory_Items_Import_Template.xlsx';
                document.body.appendChild(link);
                link.click();
                link.remove();
                setTimeout(function(){ URL.revokeObjectURL(link.href); }, 1000);
                toast(csv ? 'Sample CSV template downloaded.' : 'Sample Excel template downloaded.', false);
            });
        }).catch(function(error){ toast(error.message || 'Template download failed', true); });
    }
    root.querySelectorAll('[data-sample-template]').forEach(function(button){
        button.addEventListener('click', function(){ downloadSampleTemplate(button.getAttribute('data-sample-template') || 'xlsx'); });
    });
    var chooseBtn = root.querySelector('[data-choose-file]');
    if (chooseBtn) chooseBtn.addEventListener('click', function(e){ e.preventDefault(); openFilePicker(); });
    var fileBtn = root.querySelector('[data-file-button]');
    if (fileBtn) fileBtn.addEventListener('click', function(e){
        // label[for] already opens the picker; keep JS as fallback for older embeds
        if (fileBtn.tagName === 'LABEL' && fileBtn.getAttribute('for')) return;
        e.preventDefault();
        openFilePicker();
    });
    var uploadZone = root.querySelector('[data-upload-zone]');
    if (uploadZone) uploadZone.addEventListener('click', function(e){
        if (e.target && (e.target.closest('label[data-file-button]') || e.target.closest('input[data-file]'))) return;
        openFilePicker();
    });
    var sheetEl = root.querySelector('[data-sheet]');
    if (sheetEl) sheetEl.addEventListener('change',function(){
        try {
            applySheet(this.value);
            if (!isGuideSheet(this.value)) toast('Sheet loaded: ' + this.value, false);
        } catch (error) {
            toast(error.message || 'Unable to switch sheet', true);
        }
    });
    var fileInput = root.querySelector('[data-file]');
    if (fileInput) {
        fileInput.addEventListener('change', function(event){
            try {
                var file = event.target.files && event.target.files[0];
                if (!file) return;
                loadSelectedFile(file);
            } catch (error) {
                toast(error.message || 'Unable to load selected file', true);
            }
        });
    }
    var csvBox = root.querySelector('[data-csv]');
    if (csvBox) {
        csvBox.addEventListener('change', function(){
            var text = String(csvBox.value || '');
            // Ignore truncated preview text generated after file load.
            if (text.indexOf('more lines in memory)') !== -1 && state.rawText) {
                applyParsed(parseDelimited(state.rawText));
                return;
            }
            state.workbook = null;
            state.sheetNames = [];
            state.activeSheet = '';
            state.rawText = text;
            state.fileName = state.fileName || 'pasted.csv';
            renderSheetOptions([], '');
            applyParsed(parseDelimited(text));
            refreshSummary();
        });
    }
    root.querySelector('[data-reset]').addEventListener('click',function(){
        state={headers:[],rows:[],mapping:{},preview:null,maps:state.maps,attrs:state.attrs,warehouses:state.warehouses,locations:state.locations,units:state.units,fileName:'',workbook:null,sheetNames:[],activeSheet:'',rawText:'',importProgress:null,selected:{},page:1,pageSize:50,query:'',listMode:'all',pendingImport:null};
        if (csvBox) csvBox.value='';
        if (fileInput) fileInput.value='';
        renderSheetOptions([], '');
        applyParsed({headers:[],rows:[]});
        toast('Reset',false);
    });
    root.querySelector('[data-map-saved]').addEventListener('change',function(){
        var id=Number(this.value||0);
        var map=state.maps.find(function(row){return Number(row.id)===id;});
        if(!map){state.mapping={};renderMaps();invalidatePreview('Mapping changed. Run Check Data again.');return;}
        var mapping=map.mapping_json||map.map_json||map.mapping||{};
        if(typeof mapping==='string'){try{mapping=JSON.parse(mapping);}catch(error){mapping={};}}
        state.mapping=mapping||{};
        root.querySelector('[data-map-name]').value=map.map_name||map.name||'';
        renderMaps();
        invalidatePreview('Mapping changed. Run Check Data again.');
    });
    root.querySelector('[data-preview]').addEventListener('click',function(){
        if(!state.rows.length)applyParsed(parseDelimited(root.querySelector('[data-csv]').value));
        if(!state.rows.length){toast('Load a file first',true);return;}
        var options=collectOptions();
        // Send only mapped columns + encode rows to reduce WAF false positives on large POSTs.
        var mappedRows=state.rows.map(function(row){
            var slim={};
            Object.keys(state.mapping||{}).forEach(function(source){
                if(!state.mapping[source])return;
                slim[source]=row[source]!=null?row[source]:'';
            });
            slim.__source_row=row.__source_row||0;
            return slim;
        });
        var used={}, clash=false, hasName=false;
        Object.keys(state.mapping||{}).forEach(function(source){
            var target=state.mapping[source];
            if(!target)return;
            if(target==='item_name')hasName=true;
            if(used[target])clash=true;
            used[target]=source;
        });
        if(!hasName){toast('Map a column to Item name before checking data.',true);setImportState('Mapping needs an Item name column.');return;}
        if(clash){toast('Two columns are mapped to the same field. Correct the mapping, then check again.',true);setImportState('Mapping needs a correction.');return;}
        if(!stockReady())return;
        var checkBtn=root.querySelector('[data-preview]');
        checkBtn.disabled=true;
        setImportState('Validation running.');
        var payload=Object.assign({
            mapping:state.mapping,
            file_name:(state.fileName||'import.csv')+(state.activeSheet?(' · '+state.activeSheet):''),
            rows_b64:(window.btoa?window.btoa(unescape(encodeURIComponent(JSON.stringify(mappedRows)))):null),
            rows: window.btoa ? undefined : mappedRows
        },options);
        if(!payload.rows_b64){payload.rows=mappedRows;delete payload.rows_b64;}
        else {delete payload.rows;}
        req('import/preview',{method:'POST',body:JSON.stringify(payload)}).then(function(data){
            var returned=data&&Array.isArray(data.rows)?data.rows.length:0;
            if(!data||returned===0){
                setImportState('Validation failed.');
                toast('Validation failed. The server did not return preview rows.',true);
                return;
            }
            renderPreview(data);
            var ready=Number(data.valid||0), bad=Number(data.invalid||0), warn=Number(data.warnings||0);
            setImportState('Validation completed. '+ready+' ready, '+warn+' warnings, '+bad+' errors.');
            toast('Validation completed: '+ready+' ready, '+warn+' warnings, '+bad+' errors.', bad>0&&ready===0);
        }).catch(function(error){
            setImportState('Validation failed.');
            toast(error.message||'Validation failed.',true);
        }).then(function(){checkBtn.disabled=false;});
    });
    function importPlan(mode){
        var rows=previewRowsAll().filter(isSelectable);
        if(mode==='selected')rows=rows.filter(function(row){return !!state.selected[row._import_key];});
        var plan={mode:mode,count:rows.length,create:0,update:0,skip:0,keys:[]};
        var seen={};
        rows.forEach(function(row){
            if(seen[row._import_key])return;
            seen[row._import_key]=true;
            plan.keys.push(row._import_key);
            if(row._disposition==='update')plan.update++;
            else if(row._disposition==='skip')plan.skip++;
            else plan.create++;
        });
        plan.count=plan.keys.length;
        return plan;
    }
    function openConfirm(mode){
        if(!state.preview||!state.preview.job_id){toast('Run Check Data first.',true);return;}
        if(!stockReady())return;
        var plan=importPlan(mode);
        if(!plan.count){toast(mode==='selected'?'Select at least one valid row.':'No valid rows are available to import.',true);return;}
        var allCount=selectionStats().valid;
        var importingAll=mode==='all_valid'||plan.count===allCount;
        root.querySelector('[data-confirm-title]').textContent=importingAll?('Import all '+plan.count+' valid items?'):('Import '+plan.count+' selected items?');
        root.querySelector('[data-confirm-selected]').textContent='Selected: '+plan.count;
        root.querySelector('[data-confirm-create]').textContent='Will create: '+plan.create;
        root.querySelector('[data-confirm-update]').textContent='Will update: '+plan.update;
        root.querySelector('[data-confirm-skip]').textContent='Will skip: '+plan.skip;
        var post=!!(state.preview.options&&state.preview.options.post_opening_stock);
        root.querySelector('[data-confirm-stock]').textContent='Opening stock: '+(post?'Yes':'No');
        state.confirmPlan=plan;
        root.querySelector('[data-import-confirm]').hidden=false;
    }
    function showImportResult(result){
        var problems=Number(result&&result.failed||0)>0||Number(result&&result.stock_failed||0)>0;
        root.querySelector('[data-result-title]').textContent=problems?'Import finished with problems':'Import completed';
        root.querySelector('[data-result-created]').textContent='Created: '+Number(result.created||0);
        root.querySelector('[data-result-updated]').textContent='Updated: '+Number(result.updated||0);
        root.querySelector('[data-result-skipped]').textContent='Skipped: '+Number(result.skipped_existing||0);
        root.querySelector('[data-result-failed]').textContent='Failed: '+Number(result.failed||0)+(Number(result.stock_failed||0)?' · Opening stock failed: '+Number(result.stock_failed):'');
        var lines=(result.failures||[]).map(function(row){return 'Row '+(row.row==null?'?':row.row)+': '+(row.error||'Failed');});
        root.querySelector('[data-result-note]').textContent=lines.join(' ');
        root.querySelector('[data-import-result]').hidden=false;
    }
    function runImportChunk(){
        var plan=state.pendingImport;
        if(!plan||!state.preview)return Promise.reject(new Error('Import session expired. Run Check Data again.'));
        var payload=Object.assign({
            job_id:state.preview.job_id,
            chunk_size:25,
            selection_mode:plan.mode,
            selected_keys:plan.keys
        },collectOptions());
        return req('import/commit',{method:'POST',body:JSON.stringify(payload)}).then(function(result){
            setImportProgress(result,true,result&&result.done?'Import complete':'Importing selected rows…');
            if(result&&!result.done){
                return new Promise(function(resolve){setTimeout(resolve,60);}).then(runImportChunk);
            }
            return result;
        });
    }
    function startImport(){
        var plan=state.confirmPlan;
        if(!plan){toast('Confirm the import first.',true);return;}
        hideConfirm();
        state.pendingImport=plan;
        setImportButtons(true);
        setImportProgress({processed:0,total:plan.count,progress_percent:0},true,'Importing selected rows…');
        runImportChunk().then(function(result){
            state.pendingImport=null;
            var failed=Number(result&&result.failed||0)+Number(result&&result.stock_failed||0);
            var msg=result&&result.message?result.message:'Import completed';
            setImportState(msg);
            toast(msg, failed>0);
            showImportResult(result||{});
            if(plan.mode==='all_valid')state.selected={};
            else plan.keys.forEach(function(key){delete state.selected[key];});
            updateSelectionSummary();
            paintPreviewTable();
        }).catch(function(error){
            state.pendingImport=null;
            setImportButtons(false);
            setImportProgress({},true,'Import did not finish');
            setImportState('Import failed. '+error.message);
            toast(error.message||'Import failed.',true);
        });
    }
    root.querySelector('[data-commit-selected]').addEventListener('click',function(){openConfirm('selected');});
    root.querySelector('[data-commit-all]').addEventListener('click',function(){openConfirm('all_valid');});
    root.querySelector('[data-confirm-no]').addEventListener('click',function(){state.confirmPlan=null;hideConfirm();});
    root.querySelector('[data-confirm-yes]').addEventListener('click',startImport);
    root.querySelector('[data-select-all]').addEventListener('click',function(){
        previewRowsAll().forEach(function(row){if(isSelectable(row))state.selected[row._import_key]=true;});
        updateSelectionSummary();paintPreviewTable();
    });
    root.querySelector('[data-select-none]').addEventListener('click',function(){
        state.selected={};updateSelectionSummary();paintPreviewTable();
    });
    root.querySelector('[data-select-filtered]').addEventListener('click',function(){
        visibleRows().forEach(function(row){if(isSelectable(row))state.selected[row._import_key]=true;});
        updateSelectionSummary();paintPreviewTable();
    });
    root.querySelector('[data-row-search]').addEventListener('input',function(){
        state.query=this.value||'';state.page=1;if(state.preview)paintPreviewTable();
    });
    root.querySelector('[data-preview-table]').addEventListener('change',function(event){
        var pageBox=event.target.closest('[data-select-page]');
        if(pageBox){
            root.querySelectorAll('[data-preview-table] [data-row-key]').forEach(function(box){
                var key=box.getAttribute('data-row-key');
                if(pageBox.checked)state.selected[key]=true;else delete state.selected[key];
            });
            updateSelectionSummary();paintPreviewTable();return;
        }
        var rowBox=event.target.closest('[data-row-key]');
        if(!rowBox)return;
        var key=rowBox.getAttribute('data-row-key');
        if(rowBox.checked)state.selected[key]=true;else delete state.selected[key];
        updateSelectionSummary();
        var head=root.querySelector('[data-select-page]');
        var boxes=root.querySelectorAll('[data-preview-table] [data-row-key]');
        var selected=0;
        boxes.forEach(function(box){if(state.selected[box.getAttribute('data-row-key')])selected++;});
        if(head){head.checked=boxes.length>0&&selected===boxes.length;head.indeterminate=selected>0&&selected<boxes.length;}
    });
    root.querySelector('[data-preview-table]').addEventListener('click',function(event){
        if(event.target.closest('[data-page-prev]')){state.page--;paintPreviewTable();}
        else if(event.target.closest('[data-page-next]')){state.page++;paintPreviewTable();}
    });
    root.querySelector('[data-open-items]').addEventListener('click',function(){
        if(window.InventoryNavigate)window.InventoryNavigate('item-masters','Item Masters','Setup / Masters');
    });
    ['data-default-type','data-default-unit','data-duplicate-mode','data-post-stock','data-location','data-opening-date'].forEach(function(name){
        var el=root.querySelector('['+name+']');
        if(!el)return;
        el.addEventListener('change',function(){
            if(name==='data-post-stock')syncStockFields();
            invalidatePreview('Import defaults changed. Run Check Data again.');
        });
    });
    syncStockFields();
    root.querySelector('[data-show-valid]').addEventListener('click',function(){previewRows(false);});
    root.querySelector('[data-show-errors]').addEventListener('click',function(){previewRows(true);});
    root.querySelector('[data-error-report]').addEventListener('click',downloadErrorReport);
    root.querySelector('[data-save-map]').addEventListener('click',function(){
        var name=root.querySelector('[data-map-name]').value||'Import map';
        req('import/maps/save',{method:'POST',body:JSON.stringify({map_name:name,mapping:state.mapping})}).then(function(){toast('Mapping saved',false);return loadMaps();}).catch(function(error){toast(error.message,true);});
    });

    loadMaps().then(function(){
        refreshSummary();
        if(window.lucide&&window.lucide.createIcons)window.lucide.createIcons();
    }).catch(function(error){
        toast(error.message,true);
    });
})();
</script>
