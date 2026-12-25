<?php
require_once __DIR__ . '/_helpers.php';
ams_page_header(
    'Procurement',
    'Vendors & RFQ',
    'Add vendors, confirm delivery details, and send the RFQ with a secure quotation link.'
);
?>

<div class="ams-prc" data-ams-prc-page="vendors">
    <?php $procurementActiveTab = 'procurement-vendors'; require __DIR__ . '/_procurement-tabs.php'; ?>

    <div class="ams-prc-toolbar">
        <label class="ams-prc-field ams-prc-select-field">
            <span>Procurement case</span>
            <select id="ams-prc-case-select">
                <option value="">Select a case…</option>
            </select>
        </label>
        <div class="ams-prc-case-chip" id="ams-prc-case-chip" hidden></div>
    </div>

    <div id="ams-prc-vendors-workspace" class="ams-prc-workspace" hidden>
        <div id="ams-prc-vendors-alert" class="ams-prc-alert" hidden role="alert"></div>

        <section class="ams-prc-panel ams-prc-panel-compact">
            <div class="ams-prc-panel-head ams-prc-panel-head-tight">
                <div>
                    <h2>Delivery &amp; RFQ details</h2>
                    <p>Included in the RFQ email and on the vendor quotation form.</p>
                </div>
            </div>
            <form id="ams-prc-delivery-form" class="ams-prc-delivery-grid" autocomplete="off">
                <label class="ams-prc-field ams-prc-field-span-2">
                    <span>Delivery address</span>
                    <textarea name="delivery_address" rows="2" required placeholder="Building, floor, full address — included in RFQ email"></textarea>
                </label>
                <label class="ams-prc-field">
                    <span>Delivery contact</span>
                    <input name="delivery_contact" placeholder="Name / phone">
                </label>
                <label class="ams-prc-field">
                    <span>Quote valid until</span>
                    <input name="rfq_valid_until" type="date">
                </label>
                <div class="ams-prc-delivery-actions">
                    <button type="submit" class="ams-btn ams-btn-secondary ams-btn-sm"><span data-icon="save"></span>Save</button>
                </div>
            </form>
        </section>

        <div class="ams-prc-layout">
            <section class="ams-prc-panel">
                <div class="ams-prc-panel-head">
                    <div>
                        <h2>Add vendor</h2>
                        <p>Register a vendor for this procurement case.</p>
                    </div>
                </div>
                <form id="ams-prc-vendor-form" class="ams-prc-form" autocomplete="off">
                    <label class="ams-prc-field">
                        <span>Vendor name</span>
                        <input name="name" required placeholder="e.g. Dell Technologies">
                    </label>
                    <label class="ams-prc-field">
                        <span>Email</span>
                        <input name="email" type="email" required placeholder="quotes@vendor.com">
                    </label>
                    <div class="ams-prc-field-row">
                        <label class="ams-prc-field">
                            <span>Phone</span>
                            <input name="phone" placeholder="Optional">
                        </label>
                        <label class="ams-prc-field">
                            <span>Contact person</span>
                            <input name="contact_person" placeholder="Optional">
                        </label>
                    </div>
                    <label class="ams-prc-field">
                        <span>Address <em>(optional)</em></span>
                        <textarea name="address" rows="2"></textarea>
                    </label>
                    <div class="ams-prc-actions">
                        <button type="submit" class="ams-btn ams-btn-primary"><span data-icon="user-plus"></span>Add vendor</button>
                    </div>
                </form>
            </section>

            <section class="ams-prc-panel">
                <div class="ams-prc-panel-head">
                    <div>
                        <h2>Vendors on this case</h2>
                        <p>Send RFQ to email a secure quotation link to each vendor.</p>
                    </div>
                    <button type="button" class="ams-btn ams-btn-primary" id="ams-prc-send-rfq" disabled>
                        <span data-icon="mail"></span>Send RFQ
                    </button>
                </div>
                <div id="ams-prc-vendor-list" class="ams-prc-vendor-list">
                    <div class="ams-prc-empty">No vendors yet. Add the first vendor on the left.</div>
                </div>
                <div class="ams-prc-next" id="ams-prc-vendors-next" hidden>
                    <p>RFQ sent. Vendors can submit quotations online.</p>
                    <button type="button" class="ams-btn ams-btn-primary" data-page="procurement-quotations">Go to quotations</button>
                </div>
            </section>
        </div>
    </div>

    <div id="ams-prc-vendors-empty" class="ams-prc-empty-state">
        <span data-icon="inbox"></span>
        <h3>Select a procurement case</h3>
        <p>Choose a case above (created under Start Procurement) to add vendors and send the RFQ.</p>
        <button type="button" class="ams-btn ams-btn-secondary" data-page="procurement-hub">Create a case</button>
    </div>
</div>
