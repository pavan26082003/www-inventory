<?php
/** Dedicated barcode / QR identifier workspace. PHP 7.4.33 compatible. */
$ctx = isset($inventory_context) && is_array($inventory_context) ? $inventory_context : array();
$qs = http_build_query(array(
    'user_id' => (int) ($ctx['user_id'] ?? 0),
    'brand_id' => \App\Services\ERP\CanonicalBrandId::grantBrandKey($ctx['brand_id'] ?? ''),
    'branch_id' => \App\Services\ERP\FactorBranchId::normalize($ctx['branch_id'] ?? ''),
    'appuser' => (string) ($ctx['email'] ?? ''),
));
$request = service('request');
$initialItemId = max(0, (int) ($request->getGet('item_id') ?: 0));
$csrfName = function_exists('csrf_token') ? csrf_token() : 'rise_csrf_token';
$csrfHash = function_exists('csrf_hash') ? csrf_hash() : '';
$csrfHeader = function_exists('csrf_header') ? csrf_header() : 'X-CSRF-TOKEN';
?>
<link rel="stylesheet" href="<?= base_url('Inventory_Assets/css/codes-labels.css') ?>?v=20261217-codes">
<section class="icl-page" id="inventoryCodesLabels"
    data-api-base="<?= esc(rtrim(site_url('api/v1/inventory/identifiers'), '/')) ?>"
    data-api-query="<?= esc($qs) ?>"
    data-inventory-url="<?= esc(site_url('inventory')) ?>"
    data-initial-item-id="<?= (int) $initialItemId ?>"
    data-csrf-name="<?= esc($csrfName) ?>"
    data-csrf-hash="<?= esc($csrfHash) ?>"
    data-csrf-header="<?= esc($csrfHeader) ?>">

    <header class="icl-hero">
        <div class="icl-hero-copy">
            <span class="icl-hero-icon"><i data-lucide="barcode"></i></span>
            <div>
                <div class="icl-kicker">INVENTORY / IDENTIFICATION</div>
                <h1>Codes &amp; Labels</h1>
                <p>Assign, verify, print and scan Barcode or QR identifiers without creating a separate stock system.</p>
            </div>
        </div>
        <div class="icl-hero-actions">
            <button type="button" class="icl-btn" data-refresh><i data-lucide="refresh-cw"></i> Reload</button>
            <button type="button" class="icl-btn primary" data-open-assign><i data-lucide="plus"></i> Assign Code</button>
        </div>
    </header>

    <div class="icl-metrics" aria-label="Identifier summary">
        <article class="icl-metric"><span class="icl-metric-icon purple"><i data-lucide="barcode"></i></span><div><span>Total Codes</span><strong data-kpi-total>0</strong><small>Selected code type</small></div><span class="icl-mini-bars purple"><i></i><i></i><i></i><i></i><i></i></span></article>
        <article class="icl-metric"><span class="icl-metric-icon green"><i data-lucide="badge-check"></i></span><div><span>Operational</span><strong data-kpi-operational>0</strong><small>Active and verified</small></div><span class="icl-mini-bars green"><i></i><i></i><i></i><i></i><i></i></span></article>
        <article class="icl-metric"><span class="icl-metric-icon amber"><i data-lucide="shield-alert"></i></span><div><span>Needs Verification</span><strong data-kpi-unverified>0</strong><small>Not ready for scanning</small></div><span class="icl-mini-bars amber"><i></i><i></i><i></i><i></i><i></i></span></article>
        <article class="icl-metric"><span class="icl-metric-icon blue"><i data-lucide="printer"></i></span><div><span>Print Events</span><strong data-kpi-prints>0</strong><small>Recorded label copies</small></div><span class="icl-mini-bars blue"><i></i><i></i><i></i><i></i><i></i></span></article>
    </div>

    <div class="icl-shortcuts">
        <button type="button" data-shortcut="shared"><span class="icl-shortcut-icon blue"><i data-lucide="boxes"></i></span><span><strong>Shared Item Codes</strong><small>One code, scan once and enter quantity.</small></span><i data-lucide="arrow-up-right"></i></button>
        <button type="button" data-shortcut="unique"><span class="icl-shortcut-icon green"><i data-lucide="scan-line"></i></span><span><strong>Unique Unit Codes</strong><small>Individual codes linked to serial-controlled units.</small></span><i data-lucide="arrow-up-right"></i></button>
        <button type="button" data-shortcut="labels"><span class="icl-shortcut-icon amber"><i data-lucide="tags"></i></span><span><strong>Labels</strong><small>Review print state and record reprints.</small></span><i data-lucide="arrow-up-right"></i></button>
        <button type="button" data-shortcut="scan"><span class="icl-shortcut-icon purple"><i data-lucide="scan-barcode"></i></span><span><strong>Scan &amp; Lookup</strong><small>Scan a Barcode/QR to resolve the exact stock entity.</small></span><i data-lucide="arrow-up-right"></i></button>
    </div>

    <nav class="icl-tabs" aria-label="Codes and labels sections">
        <button type="button" class="is-active" data-tab="registry"><i data-lucide="list-tree"></i> Code Registry</button>
        <button type="button" data-tab="assign"><i data-lucide="badge-plus"></i> Assign / Generate</button>
        <button type="button" data-tab="labels"><i data-lucide="printer"></i> Labels</button>
        <button type="button" data-tab="scan"><i data-lucide="scan-line"></i> Scan &amp; Lookup</button>
    </nav>

    <section class="icl-panel is-active" data-panel="registry">
        <div class="icl-panel-head"><div><h2>Code Registry</h2><p>Canonical Barcode and QR assignments linked to items, batches, serial units and storage.</p></div><span class="icl-count" data-registry-count>0 codes</span></div>
        <div class="icl-toolbar">
            <label class="icl-search"><i data-lucide="search"></i><input type="search" data-registry-search placeholder="Search code, item, SKU, serial or batch..."></label>
            <select data-kind-filter><option value="barcode">Barcode</option><option value="qr">QR Code</option></select>
            <select data-entity-filter><option value="">All targets</option><option value="item">Items / shared</option><option value="serial">Serial units / unique</option><option value="batch">Batches / lots</option><option value="warehouse">Warehouses</option><option value="location">Locations</option></select>
            <select data-status-filter><option value="">All statuses</option><option value="active">Active</option><option value="inactive">Inactive</option><option value="retired">Retired</option><option value="lost">Lost</option><option value="damaged">Damaged</option></select>
            <select data-verification-filter><option value="">All verification</option><option value="verified">Verified</option><option value="unverified">Unverified</option></select>
            <button type="button" class="icl-btn" data-clear-registry><i data-lucide="rotate-ccw"></i> Clear</button>
        </div>
        <div class="icl-table-wrap"><table class="icl-table"><thead><tr><th>Code</th><th>Mode / Target</th><th>Linked Record</th><th>Verification</th><th>Prints</th><th>Scans</th><th>Status</th><th>Actions</th></tr></thead><tbody data-registry-body><tr><td colspan="8" class="icl-empty">Loading identifier registry…</td></tr></tbody></table></div>
        <footer class="icl-table-footer"><span data-pagination-text>Showing 0 codes</span><div class="icl-pager"><button type="button" data-prev><i data-lucide="chevron-left"></i></button><span data-page-label>1 / 1</span><button type="button" data-next><i data-lucide="chevron-right"></i></button></div></footer>
    </section>

    <section class="icl-panel" data-panel="assign">
        <div class="icl-panel-head"><div><h2>Assign or Generate a Code</h2><p>Link the identifier to the item for shared quantity scanning, or to a serial unit for unique scanning.</p></div><span class="icl-chip info">Uses canonical inventory_identifiers</span></div>
        <div class="icl-assign-grid">
            <div class="icl-form-card">
                <div class="icl-form-grid">
                    <label><span>Code type *</span><select data-assign-kind><option value="barcode">Barcode</option><option value="qr">QR Code</option></select></label>
                    <label><span>Target type *</span><select data-assign-entity><option value="item">Item — shared quantity code</option><option value="serial">Serial unit — unique code</option><option value="batch">Batch / lot</option><option value="warehouse">Warehouse</option><option value="location">Location</option></select></label>
                    <label class="full"><span>Find target</span><div class="icl-inline"><input type="search" data-target-search placeholder="Search item name, code, SKU, serial or batch"><button type="button" class="icl-btn" data-search-target><i data-lucide="search"></i> Search</button></div></label>
                    <div class="full icl-target-results" data-target-results><div class="icl-empty compact">Search and select the record that this code belongs to.</div></div>
                    <div class="full icl-selected-target" data-selected-target hidden></div>
                    <label class="full"><span>Barcode / QR value</span><div class="icl-inline"><input type="text" data-code-value placeholder="Leave blank to auto-generate"><button type="button" class="icl-btn" data-generate><i data-lucide="wand-sparkles"></i> Generate</button></div></label>
                    <label><span>Label template</span><select data-label-template><option value="item_standard">Item Standard</option><option value="batch_standard">Batch Standard</option><option value="serial_compact">Serial Compact</option><option value="warehouse_standard">Warehouse Standard</option><option value="location_compact">Location Compact</option></select></label>
                    <label><span>Verification</span><select data-assign-verification><option value="verified">Verified / ready to scan</option><option value="unverified">Unverified</option></select></label>
                    <label class="icl-check"><input type="checkbox" data-primary checked><span>Primary code for this target</span></label>
                </div>
                <div class="icl-form-actions"><button type="button" class="icl-btn" data-reset-assign>Reset</button><button type="button" class="icl-btn primary" data-save-assign><i data-lucide="save"></i> Save Assignment</button></div>
            </div>
            <aside class="icl-guide-card">
                <h3><i data-lucide="workflow"></i> Which target should I use?</h3>
                <div><strong>Shared Code — Enter Quantity</strong><p>Assign the Barcode/QR to the <b>Item</b>. One scan identifies the SKU, then the operator enters quantity.</p></div>
                <div><strong>Unique Code — Scan Every Unit</strong><p>Enable serial tracking in Item Masters. Each received physical unit gets a serial record and the code is assigned to that <b>Serial unit</b>.</p></div>
                <div><strong>Batch / Lot</strong><p>Assign a code to the <b>Batch</b> when multiple units share one lot identity.</p></div>
            </aside>
        </div>
    </section>

    <section class="icl-panel" data-panel="labels">
        <div class="icl-panel-head"><div><h2>Label Management</h2><p>Review printable Barcode/QR assignments and record label print or reprint events.</p></div><div class="icl-panel-actions"><select data-label-kind><option value="barcode">Barcode</option><option value="qr">QR Code</option></select><button type="button" class="icl-btn" data-reload-labels><i data-lucide="refresh-cw"></i> Reload</button></div></div>
        <div class="icl-label-grid" data-label-list><div class="icl-empty">Loading labels…</div></div>
    </section>

    <section class="icl-panel" data-panel="scan">
        <div class="icl-panel-head"><div><h2>Scan &amp; Lookup</h2><p>USB/Bluetooth scanners work here as keyboard input. Scan the exact value and press Enter.</p></div><span class="icl-chip good">Exact-match lookup</span></div>
        <div class="icl-scan-box"><span class="icl-scan-icon"><i data-lucide="scan-barcode"></i></span><input type="search" data-scan-input autocomplete="off" placeholder="Scan Barcode / QR or type a value..."><button type="button" class="icl-btn primary" data-scan-submit>Lookup</button></div>
        <div class="icl-scan-result" data-scan-result><div class="icl-empty">No scan yet. Scan a code to see its item, stock and identifier status.</div></div>
    </section>

    <div class="icl-toast" data-toast role="status" aria-live="polite"></div>
</section>
<script src="<?= base_url('Inventory_Assets/js/codes-labels.js') ?>?v=20261217-codes"></script>
