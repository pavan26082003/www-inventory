<?php
require_once __DIR__ . '/_helpers.php';
ams_page_header(
    'Procurement',
    'Procurement',
    'Internal AMS procurement workspace — requirements, vendors, RFQs, quotations, purchase orders, receipts, and invoices.',
);
?>

<div class="ams-prc" data-ams-prc-page="hub">
    <?php $procurementActiveTab = 'procurement-hub'; require __DIR__ . '/_procurement-tabs.php'; ?>

    <div class="ams-prc-layout">
        <section class="ams-prc-panel">
            <div class="ams-prc-panel-head">
                <div>
                    <h2>New procurement case</h2>
                    <p>Enter the asset you want to procure. This is created by Admin in Procurement — not a staff request.</p>
                </div>
            </div>
            <form id="ams-prc-start-form" class="ams-prc-form" autocomplete="off">
                <label class="ams-prc-field">
                    <span>Asset name</span>
                    <input name="asset_name" required placeholder="e.g. Dell Latitude 5540 laptop">
                </label>
                <div class="ams-prc-field-row">
                    <label class="ams-prc-field">
                        <span>Category</span>
                        <input name="asset_category" placeholder="e.g. Laptop">
                    </label>
                    <label class="ams-prc-field">
                        <span>Quantity</span>
                        <input name="quantity" type="number" min="1" value="1" required>
                    </label>
                </div>
                <label class="ams-prc-field">
                    <span>Specifications</span>
                    <textarea name="specifications" rows="5" placeholder="CPU, RAM, storage, warranty…"></textarea>
                </label>
                <label class="ams-prc-field">
                    <span>Delivery address</span>
                    <textarea name="delivery_address" rows="3" required placeholder="Building, floor, full address — included in RFQ and vendor quotation form"></textarea>
                </label>
                <div class="ams-prc-field-row">
                    <label class="ams-prc-field">
                        <span>Delivery contact</span>
                        <input name="delivery_contact" placeholder="Name / phone for delivery">
                    </label>
                    <label class="ams-prc-field">
                        <span>Quote valid until</span>
                        <input name="rfq_valid_until" type="date">
                    </label>
                </div>
                <label class="ams-prc-field">
                    <span>Notes <em>(optional)</em></span>
                    <textarea name="notes" rows="2" placeholder="Any internal notes for this acquisition"></textarea>
                </label>
                <div class="ams-prc-actions">
                    <button type="submit" class="ams-btn ams-btn-primary" id="ams-prc-start-save">
                        <span data-icon="plus"></span>Create procurement case
                    </button>
                </div>
            </form>
        </section>

        <section class="ams-prc-panel">
            <div class="ams-prc-panel-head">
                <div>
                    <h2>Your procurement cases</h2>
                    <p>Cases you created in Procurement. Open one to add vendors and continue.</p>
                </div>
                <button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" id="ams-prc-refresh"><span data-icon="refresh-cw"></span>Refresh</button>
            </div>
            <div class="ams-prc-search">
                <span data-icon="search"></span>
                <input type="search" id="ams-prc-search" placeholder="Search by asset or case number…">
            </div>
            <div id="ams-prc-case-list" class="ams-prc-case-list">
                <div class="ams-prc-empty">Loading cases…</div>
            </div>
        </section>
    </div>
</div>
