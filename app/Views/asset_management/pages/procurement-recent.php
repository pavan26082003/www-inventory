<?php
require_once __DIR__ . '/_helpers.php';
ams_page_header(
    'Procurement',
    'Recent purchases',
    'Completed admin procurements with PO, invoice, and payment receipt on file.'
);
?>

<div class="ams-prc" data-ams-prc-page="recent">
    <?php $procurementActiveTab = 'procurement-recent'; require __DIR__ . '/_procurement-tabs.php'; ?>

    <form id="ams-prc-recent-filters" class="ams-prc-toolbar ams-prc-recent-filters" autocomplete="off">
        <label class="ams-prc-field">
            <span>PO / case / asset</span>
            <input type="search" name="po_no" id="ams-prc-recent-po" placeholder="Search PO number…">
        </label>
        <label class="ams-prc-field">
            <span>From date</span>
            <input type="date" name="date_from" id="ams-prc-recent-from">
        </label>
        <label class="ams-prc-field">
            <span>To date</span>
            <input type="date" name="date_to" id="ams-prc-recent-to">
        </label>
        <div class="ams-prc-actions ams-prc-filter-actions">
            <button type="submit" class="ams-btn ams-btn-primary"><span data-icon="search"></span>Search</button>
            <button type="button" class="ams-btn ams-btn-secondary" id="ams-prc-recent-reset">Reset</button>
        </div>
    </form>

    <div id="ams-prc-recent-grid" class="ams-prc-recent-grid" aria-live="polite"></div>

    <div id="ams-prc-recent-pager" class="ams-prc-pager" hidden>
        <button type="button" class="ams-btn ams-btn-secondary" id="ams-prc-recent-prev">Previous</button>
        <span id="ams-prc-recent-page-label"></span>
        <button type="button" class="ams-btn ams-btn-secondary" id="ams-prc-recent-next">Next</button>
    </div>

    <div id="ams-prc-recent-empty" class="ams-prc-empty-state" hidden>
        <span data-icon="shopping-bag"></span>
        <h3>No completed purchases yet</h3>
        <p>When you mark a procurement complete on PO &amp; delivery, it appears here with its PO, invoice, and payment receipt.</p>
        <button type="button" class="ams-btn ams-btn-secondary" data-page="procurement-orders">Open PO &amp; delivery</button>
    </div>
</div>

<dialog id="ams-prc-recent-dialog" class="ams-prc-dialog">
    <form method="dialog" class="ams-prc-dialog-card">
        <header class="ams-prc-dialog-head">
            <div>
                <h2 id="ams-prc-recent-dialog-title">Purchase details</h2>
                <p id="ams-prc-recent-dialog-sub"></p>
            </div>
            <button type="submit" class="ams-icon-btn" aria-label="Close" value="close"><span data-icon="x"></span></button>
        </header>
        <div id="ams-prc-recent-dialog-body" class="ams-prc-dialog-body"></div>
    </form>
</dialog>
