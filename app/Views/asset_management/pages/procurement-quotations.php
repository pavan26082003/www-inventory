<?php
require_once __DIR__ . '/_helpers.php';
ams_page_header(
    'Procurement',
    'Quotations',
    'Record quotations for an admin procurement case, select the best one, and send it to Finance.'
);
?>

<div class="ams-prc" data-ams-prc-page="quotations">
    <?php $procurementActiveTab = 'procurement-quotations'; require __DIR__ . '/_procurement-tabs.php'; ?>

    <div class="ams-prc-toolbar">
        <label class="ams-prc-field ams-prc-select-field">
            <span>Procurement case</span>
            <select id="ams-prc-case-select">
                <option value="">Select a case…</option>
            </select>
        </label>
        <div class="ams-prc-case-chip" id="ams-prc-case-chip" hidden></div>
    </div>

    <div id="ams-prc-quotes-workspace" class="ams-prc-layout" hidden>
        <section class="ams-prc-panel">
            <div class="ams-prc-panel-head">
                <div>
                    <h2>Record quotation</h2>
                    <p>Enter an amount received from a vendor.</p>
                </div>
            </div>
            <form id="ams-prc-quote-form" class="ams-prc-form" autocomplete="off">
                <label class="ams-prc-field">
                    <span>Vendor</span>
                    <select name="vendor_id" id="ams-prc-quote-vendor" required></select>
                </label>
                <div class="ams-prc-field-row">
                    <label class="ams-prc-field">
                        <span>Amount</span>
                        <input name="amount" type="number" step="0.01" min="0.01" required placeholder="0.00">
                    </label>
                    <label class="ams-prc-field">
                        <span>Valid until</span>
                        <input name="valid_until" type="date">
                    </label>
                </div>
                <label class="ams-prc-field">
                    <span>Notes <em>(optional)</em></span>
                    <input name="notes" placeholder="Warranty, delivery days, taxes…">
                </label>
                <div class="ams-prc-actions">
                    <button type="submit" class="ams-btn ams-btn-primary"><span data-icon="file-plus"></span>Add quotation</button>
                </div>
            </form>
        </section>

        <section class="ams-prc-panel">
            <div class="ams-prc-panel-head">
                <div>
                    <h2>Compare &amp; select</h2>
                    <p>Choose the best quotation, send to Finance (ERP), then refresh status after Finance decides.</p>
                </div>
            </div>
            <div id="ams-prc-quote-list" class="ams-prc-quote-list">
                <div class="ams-prc-empty">No quotations yet.</div>
            </div>
            <div class="ams-prc-actions ams-prc-actions-split">
                <button type="button" class="ams-btn ams-btn-primary" id="ams-prc-submit-finance" disabled>
                    <span data-icon="landmark"></span>Send selected to Finance
                </button>
                <div class="ams-prc-finance-actions" id="ams-prc-finance-actions" hidden>
                    <button type="button" class="ams-btn ams-btn-secondary" id="ams-prc-sync-finance"><span data-icon="refresh-cw"></span>Refresh Finance status</button>
                    <span class="ams-muted-note" style="margin:0">Finance approves in the Finance module; status syncs from ERP.</span>
                </div>
            </div>
            <div class="ams-prc-next" id="ams-prc-quotes-next" hidden>
                <p>Finance approved. Continue to purchase order &amp; delivery.</p>
                <button type="button" class="ams-btn ams-btn-primary" data-page="procurement-orders">Go to PO &amp; delivery</button>
            </div>
        </section>
    </div>

    <div id="ams-prc-quotes-empty" class="ams-prc-empty-state">
        <span data-icon="file-bar-chart"></span>
        <h3>Select a procurement case</h3>
        <p>Quotations appear here after you send the RFQ on an admin-created case.</p>
    </div>
</div>
