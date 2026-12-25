<?php
$lookupUrl = site_url('api/v1/inventory/tracking/scan-lookup');
?>
<link rel="stylesheet" href="<?= base_url('Inventory_Assets/css/item-lookup.css') ?>?v=20260731-v1">

<section
    class="ilu-page"
    id="inventoryItemLookup"
    data-lookup-url="<?= esc($lookupUrl, 'attr') ?>"
>
    <header class="ilu-hero">
        <div class="ilu-hero-copy">
            <span class="ilu-kicker"><i data-lucide="scan-line"></i> Inventory traceability</span>
            <h1>Item Lookup</h1>
            <p>Scan a barcode or RFID value for an exact match, or manually search by SKU, item code, item name, serial number, or batch number.</p>
        </div>
        <div class="ilu-hero-actions">
            <button class="ilu-btn" type="button" data-action="focus"><i data-lucide="crosshair"></i> Focus input</button>
            <button class="ilu-btn" type="button" data-action="refresh"><i data-lucide="refresh-cw"></i> Reload</button>
            <button class="ilu-btn" type="button" data-action="export"><i data-lucide="download"></i> Export matches</button>
        </div>
    </header>

    <div class="ilu-alert" data-alert hidden></div>
    <section class="ilu-kpis" data-kpis aria-label="Lookup summary"></section>

    <section class="ilu-card ilu-lookup-card">
        <div class="ilu-card-head">
            <div>
                <h2>Scan or search</h2>
                <p>Exact lookup runs when you press Enter or select Lookup. Suggestions update while you type.</p>
            </div>
            <span class="ilu-status is-ready" data-device-status><i data-lucide="keyboard"></i> Keyboard scanner ready</span>
        </div>
        <div class="ilu-lookup-body">
            <label class="ilu-main-search">
                <i data-lucide="search"></i>
                <input type="search" data-lookup-input autocomplete="off" placeholder="Scan barcode/RFID or type SKU, item, serial, batch…">
            </label>
            <div class="ilu-filter-grid">
                <label class="ilu-field"><span>Branch scope</span><select class="ilu-control" data-branch-filter><option value="0">All accessible branches</option></select></label>
                <label class="ilu-field"><span>Record type</span><select class="ilu-control" data-type-filter>
                    <option value="all">All record types</option>
                    <option value="barcode">Barcode</option>
                    <option value="rfid">RFID</option>
                    <option value="serial">Serial</option>
                    <option value="batch">Batch</option>
                    <option value="item">Item / SKU</option>
                </select></label>
                <button class="ilu-btn ilu-btn-primary" type="button" data-action="lookup"><i data-lucide="scan-search"></i> Lookup exact value</button>
                <button class="ilu-btn" type="button" data-action="clear"><i data-lucide="x"></i> Clear</button>
            </div>
            <div class="ilu-scanner-note"><i data-lucide="info"></i><span>USB barcode scanners generally act like a keyboard. Keep the lookup input focused; hardware integration can later use the same lookup endpoint.</span></div>
        </div>
    </section>

    <section class="ilu-main-grid">
        <article class="ilu-card ilu-result-card">
            <div class="ilu-card-head">
                <div><h2>Resolved details</h2><p>Exact identity, stock position, warehouse location, and recent movement.</p></div>
                <span class="ilu-status is-info" data-result-state>Awaiting lookup</span>
            </div>
            <div class="ilu-result-body" data-result-body>
                <div class="ilu-empty"><i data-lucide="scan-search"></i><strong>No value resolved yet</strong><span>Scan an identifier or enter an exact SKU, item code, serial, or batch number.</span></div>
            </div>
        </article>

        <aside class="ilu-side">
            <article class="ilu-card ilu-match-card">
                <div class="ilu-card-head">
                    <div><h2>Matching records</h2><p>Manual-search suggestions from the selected branch and record type.</p></div>
                    <span class="ilu-count" data-match-count>0</span>
                </div>
                <div class="ilu-match-list" data-match-list></div>
            </article>

            <article class="ilu-card ilu-history-card">
                <div class="ilu-card-head">
                    <div><h2>Session history</h2><p>Exact lookups made in this browser tab.</p></div>
                    <button class="ilu-icon-btn" type="button" data-action="clear-history" aria-label="Clear lookup history" title="Clear history"><i data-lucide="trash-2"></i></button>
                </div>
                <div class="ilu-history-list" data-history-list></div>
            </article>
        </aside>
    </section>

    <div class="ilu-toast" data-toast role="status" aria-live="polite"></div>
</section>

<script src="<?= base_url('Inventory_Assets/js/item-lookup.js') ?>?v=20260731-v1"></script>
