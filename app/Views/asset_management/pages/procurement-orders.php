<?php
require_once __DIR__ . '/_helpers.php';
ams_page_header(
    'Procurement',
    'PO & delivery',
    'Email the PO with Accept/Reject links, track vendor response, then tag invoice & receipt to the PO for Finance.'
);
?>

<div class="ams-prc" data-ams-prc-page="orders">
    <?php $procurementActiveTab = 'procurement-orders'; require __DIR__ . '/_procurement-tabs.php'; ?>

    <div class="ams-prc-toolbar">
        <label class="ams-prc-field ams-prc-select-field">
            <span>Procurement case</span>
            <select id="ams-prc-case-select">
                <option value="">Select a case…</option>
            </select>
        </label>
        <div class="ams-prc-case-chip" id="ams-prc-case-chip" hidden></div>
    </div>

    <div id="ams-prc-orders-workspace" hidden>
        <div class="ams-prc-status-row" id="ams-prc-status-row"></div>

        <div class="ams-prc-layout ams-prc-layout-3">
            <section class="ams-prc-panel">
                <div class="ams-prc-panel-head">
                    <div>
                        <h2>Purchase order</h2>
                        <p>Email includes Accept / Reject portal and a printable PO.</p>
                    </div>
                </div>
                <div id="ams-prc-po-card" class="ams-prc-info-card">
                    <div class="ams-prc-empty">Waiting for Finance approval…</div>
                </div>
                <div class="ams-prc-actions">
                    <button type="button" class="ams-btn ams-btn-primary" id="ams-prc-send-po" disabled><span data-icon="mail"></span>Email PO to vendor</button>
                    <a class="ams-btn ams-btn-secondary" id="ams-prc-print-po" href="#" target="_blank" rel="noopener" hidden><span data-icon="printer"></span>Print PO</a>
                    <button type="button" class="ams-btn ams-btn-secondary" id="ams-prc-accept-po" disabled title="Manual fallback if vendor cannot open the portal"><span data-icon="check-circle"></span>Mark accepted</button>
                </div>
            </section>

            <section class="ams-prc-panel">
                <div class="ams-prc-panel-head">
                    <div>
                        <h2>Delivery &amp; invoice</h2>
                        <p>After vendor accepts and goods arrive, record invoice and pay via Finance.</p>
                    </div>
                </div>
                <form id="ams-prc-delivery-form" class="ams-prc-form">
                    <label class="ams-prc-field">
                        <span>Received quantity</span>
                        <input type="number" min="1" id="ams-prc-recv-qty" value="1">
                    </label>
                    <label class="ams-prc-field">
                        <span>Invoice number</span>
                        <input id="ams-prc-inv-no" placeholder="INV-…">
                    </label>
                    <label class="ams-prc-field">
                        <span>Invoice amount</span>
                        <input type="number" step="0.01" id="ams-prc-inv-amt" placeholder="0.00">
                    </label>
                </form>
                <div class="ams-prc-actions">
                    <button type="button" class="ams-btn ams-btn-secondary" id="ams-prc-recv-goods"><span data-icon="package-check"></span>Goods received</button>
                    <button type="button" class="ams-btn ams-btn-secondary" id="ams-prc-record-invoice"><span data-icon="receipt"></span>Invoice received</button>
                    <button type="button" class="ams-btn ams-btn-primary" id="ams-prc-mark-paid"><span data-icon="banknote"></span>Payment done</button>
                </div>
            </section>

            <section class="ams-prc-panel">
                <div class="ams-prc-panel-head">
                    <div>
                        <h2>Documents on PO</h2>
                        <p>Tag invoice &amp; payment receipt to this PO, then send the pack to Finance after goods received.</p>
                    </div>
                </div>
                <form id="ams-prc-doc-form" class="ams-prc-form">
                    <label class="ams-prc-field">
                        <span>Document type</span>
                        <select id="ams-prc-doc-type">
                            <option value="invoice">Invoice</option>
                            <option value="payment_receipt">Payment receipt</option>
                            <option value="other">Other</option>
                        </select>
                    </label>
                    <label class="ams-prc-field">
                        <span>File</span>
                        <input type="file" id="ams-prc-doc-file" accept=".pdf,.png,.jpg,.jpeg,.webp,.doc,.docx">
                    </label>
                </form>
                <div class="ams-prc-actions">
                    <button type="button" class="ams-btn ams-btn-secondary" id="ams-prc-upload-doc"><span data-icon="upload"></span>Upload to PO</button>
                    <button type="button" class="ams-btn ams-btn-primary" id="ams-prc-send-docs"><span data-icon="send"></span>Send docs to Finance</button>
                </div>
                <div id="ams-prc-doc-list" class="ams-prc-doc-list"></div>
                <div class="ams-prc-actions" style="margin-top:16px">
                    <button type="button" class="ams-btn ams-btn-secondary" data-page="asset-registration"><span data-icon="badge-plus"></span>Register assets</button>
                    <button type="button" class="ams-btn ams-btn-secondary" data-page="assignments"><span data-icon="badge-check"></span>Assign</button>
                    <button type="button" class="ams-btn ams-btn-primary" id="ams-prc-complete"><span data-icon="flag"></span>Complete</button>
                </div>
            </section>
        </div>
    </div>

    <div id="ams-prc-orders-empty" class="ams-prc-empty-state">
        <span data-icon="file-text"></span>
        <h3>Select a procurement case</h3>
        <p>PO, delivery, and payment documentation for cases created under Start Procurement.</p>
    </div>
</div>
