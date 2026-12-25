<?php require_once __DIR__ . '/_helpers.php'; ?>

<div class="ams-prc-v2" id="ams-prc-app">
    <header class="ams-prc-page-head">
        <div>
            <span class="ams-prc-eyebrow">Procurement operations</span>
            <h1>Asset acquisition</h1>
            <p>Manage controlled purchasing and initial digital asset acquisition from requirement through receipt.</p>
        </div>
        <button type="button" class="ams-btn ams-btn-primary" id="ams-prc-new"><span data-icon="plus"></span><span id="ams-prc-new-label">New physical procurement</span></button>
    </header>

    <section class="ams-prc-kpis" aria-label="Procurement summary">
        <article class="is-primary"><span class="ams-prc-kpi-icon"><span data-icon="clipboard-list"></span></span><div><span id="ams-prc-kpi-total-label">Open cases</span><strong id="ams-prc-kpi-total">0</strong><small id="ams-prc-kpi-total-copy">Physical procurement</small></div></article>
        <article><span class="ams-prc-kpi-icon"><span data-icon="send"></span></span><div><span id="ams-prc-kpi-sourcing-label">Sourcing</span><strong id="ams-prc-kpi-sourcing">0</strong><small id="ams-prc-kpi-sourcing-copy">RFQ / quotation review</small></div></article>
        <article><span class="ams-prc-kpi-icon is-warning"><span data-icon="landmark"></span></span><div><span id="ams-prc-kpi-finance-label">Finance</span><strong id="ams-prc-kpi-finance">0</strong><small id="ams-prc-kpi-finance-copy">Quotation approval only</small></div></article>
        <article><span class="ams-prc-kpi-icon"><span data-icon="file-text"></span></span><div><span id="ams-prc-kpi-orders-label">Orders</span><strong id="ams-prc-kpi-orders">0</strong><small id="ams-prc-kpi-orders-copy">PO / vendor response</small></div></article>
        <article><span class="ams-prc-kpi-icon is-success"><span data-icon="package-check"></span></span><div><span id="ams-prc-kpi-receiving-label">Receiving</span><strong id="ams-prc-kpi-receiving">0</strong><small id="ams-prc-kpi-receiving-copy">GRN / replacement receipt</small></div></article>
    </section>

    <section class="ams-prc-toolbar-v2">
        <div class="ams-prc-switches">
            <div class="ams-prc-type-switch" role="group" aria-label="Asset type">
                <button type="button" class="active" data-prc-type="physical"><span data-icon="package"></span>Physical asset</button>
                <button type="button" data-prc-type="digital"><span data-icon="cloud"></span>Digital asset</button>
            </div>
            <div class="ams-prc-flow-switch" role="group" aria-label="Procurement transaction">
                <button type="button" class="active" data-prc-flow="purchase"><span data-icon="shopping-cart"></span>Purchase</button>
                <button type="button" data-prc-flow="return" id="ams-prc-secondary-flow"><span data-icon="undo-2"></span><span id="ams-prc-secondary-flow-label">Purchase Return (PRN)</span></button>
            </div>
        </div>
        <label class="ams-prc-search">
            <span data-icon="search"></span>
            <input id="ams-prc-search" type="search" placeholder="Search procurement no., product, category…" autocomplete="off">
        </label>
        <label class="ams-prc-case-picker">
            <span>Procurement case</span>
            <select id="ams-prc-case-picker" aria-label="Select procurement case">
                <option value="">Loading cases…</option>
            </select>
        </label>
        <label class="ams-prc-status-picker">
            <span>Status</span>
            <select id="ams-prc-status-filter" aria-label="Status filter">
                <option value="">All statuses</option>
                <option value="draft">Draft</option>
                <option value="rfq_open">RFQ open</option>
                <option value="quotation_review">Quotation review</option>
                <option value="finance_review">Finance review</option>
                <option value="finance_rejected">Finance rejected</option>
                <option value="po_sent">PO sent</option>
                <option value="po_accepted">Vendor accepted</option>
                <option value="delivery_pending">Awaiting delivery</option>
                <option value="partially_received">Partially received</option>
                <option value="completed">Completed</option>
                <option value="cancelled">Cancelled</option>
            </select>
        </label>
        <button type="button" class="ams-btn ams-btn-secondary" id="ams-prc-refresh"><span data-icon="refresh-cw"></span>Refresh</button>
    </section>

    <section class="ams-prc-flow-context" id="ams-prc-flow-context" aria-live="polite">
        <span class="ams-prc-flow-context-icon"><span data-icon="route"></span></span>
        <div><strong id="ams-prc-flow-context-title">Physical procurement workflow</strong><p id="ams-prc-flow-context-copy">Requirement → vendors and RFQ → quotation comparison → Finance approval → PO → delivery and GRN.</p></div>
    </section>

    <div class="ams-prc-shell-v2">
        <main class="ams-prc-workspace">
            <div id="ams-prc-detail" hidden>
                <header class="ams-prc-detail-head">
                    <div class="ams-prc-detail-title">
                        <div class="ams-prc-detail-badges" id="ams-prc-detail-badges"></div>
                        <h2 id="ams-prc-title">—</h2>
                        <p id="ams-prc-subtitle">—</p>
                    </div>
                    <div class="ams-prc-detail-actions">
                        <button type="button" class="ams-btn ams-btn-secondary" data-prc-action="edit"><span data-icon="pencil"></span>Edit</button>
                        <button type="button" class="ams-btn ams-btn-danger" data-prc-action="close"><span data-icon="x-circle"></span>Close</button>
                    </div>
                </header>

                <section id="ams-prc-purchase-workspace">
                <nav class="ams-prc-tabs" aria-label="Procurement workspace sections">
                    <button type="button" class="active" data-prc-tab="overview">Overview</button>
                    <button type="button" data-prc-tab="sourcing" data-prc-scope="physical">Sourcing</button>
                    <button type="button" data-prc-tab="finance" id="ams-prc-finance-tab">Quotation Approval</button>
                    <button type="button" data-prc-tab="order" data-prc-scope="physical">PO &amp; Payments</button>
                    <button type="button" data-prc-tab="fulfillment" id="ams-prc-fulfillment-tab">Delivery &amp; GRN</button>
                    <button type="button" data-prc-tab="returns" data-prc-scope="physical">Warranty</button>
                    <button type="button" data-prc-tab="activity">Documents &amp; Activity</button>
                </nav>

                <section class="ams-prc-tab-panel active" data-prc-panel="overview">
                    <article class="ams-prc-card">
                        <header><div><h3>Requirement</h3><p>Procurement scope and ownership.</p></div></header>
                        <dl class="ams-prc-definition" id="ams-prc-overview"></dl>
                    </article>
                    <article class="ams-prc-card">
                        <header><div><h3 id="ams-prc-commercial-title">Commercial snapshot</h3><p id="ams-prc-commercial-copy">Selected vendor, approved amount, payments and outstanding value.</p></div></header>
                        <div class="ams-prc-commercial" id="ams-prc-commercial"></div>
                    </article>
                </section>

                <section class="ams-prc-tab-panel" data-prc-panel="sourcing" data-prc-scope="physical">
                    <div class="ams-prc-section-head">
                        <div><h3>Case vendors, RFQ &amp; quotations</h3><p>Vendors are entered only for this procurement and are not reused in another case.</p></div>
                        <div class="ams-prc-inline-actions">
                            <button type="button" class="ams-btn ams-btn-secondary" data-prc-action="vendor"><span data-icon="building-2"></span>Add vendor to this case</button>
                            <button type="button" class="ams-btn ams-btn-secondary" data-prc-action="quotation"><span data-icon="file-plus-2"></span>Record quotation</button>
                            <button type="button" class="ams-btn ams-btn-primary" data-prc-action="rfq"><span data-icon="send"></span>Send RFQ</button>
                        </div>
                    </div>
                    <div class="ams-prc-grid-2">
                        <article class="ams-prc-card"><header><div><h3>Vendors for this procurement</h3><p>RFQ delivery and response status. These vendor entries belong only to this case.</p></div></header><div id="ams-prc-vendors"></div></article>
                        <article class="ams-prc-card"><header><div><h3>RFQ</h3><p>Response deadline, delivery address and sourcing terms.</p></div></header><div id="ams-prc-rfq-summary"></div></article>
                    </div>
                    <article class="ams-prc-card">
                        <header><div><h3>Quotation comparison</h3><p>Compare total cost, delivery, warranty, payment terms and return policy before selecting.</p></div></header>
                        <div id="ams-prc-quotes"></div>
                    </article>
                </section>

                <section class="ams-prc-tab-panel" data-prc-panel="finance">
                    <div class="ams-prc-section-head">
                        <div><h3 id="ams-prc-finance-title">Quotation approval</h3><p id="ams-prc-finance-copy">Only the selected quotation and its vendor attachments are sent through the shared ERP request.</p></div>
                        <button type="button" class="ams-btn ams-btn-primary" data-prc-action="finance"><span data-icon="landmark"></span><span id="ams-prc-finance-action-label">Send quotation for approval</span></button>
                    </div>
                    <div id="ams-prc-finance-list"></div>
                </section>

                <section class="ams-prc-tab-panel" data-prc-panel="order" data-prc-scope="physical">
                    <div class="ams-prc-section-head">
                        <div><h3>Purchase order &amp; payments</h3><p>PO uses the approved quotation, includes controlled payment-bank reference, and is accepted or rejected by the vendor portal.</p></div>
                        <div class="ams-prc-inline-actions">
                            <button type="button" class="ams-btn ams-btn-secondary" data-prc-action="create-po"><span data-icon="file-text"></span>Create PO</button>
                            <button type="button" class="ams-btn ams-btn-secondary" data-prc-action="edit-po"><span data-icon="pencil"></span>Edit PO</button>
                            <button type="button" class="ams-btn ams-btn-primary" data-prc-action="send-po"><span data-icon="mail"></span>Send PO</button>
                        </div>
                    </div>
                    <div class="ams-prc-grid-2">
                        <article class="ams-prc-card"><header><div><h3>Purchase order</h3><p>Commercial terms and vendor acknowledgement.</p></div></header><div id="ams-prc-po"></div></article>
                        <article class="ams-prc-card"><header><div><h3>PO payment register</h3><p>After phone coordination, record each advance, partial or final payment and attach its receipt directly to this PO.</p></div></header><div id="ams-prc-payment-plan"></div></article>
                    </div>
                </section>

                <section class="ams-prc-tab-panel" data-prc-panel="fulfillment">
                    <div class="ams-prc-section-head">
                        <div><h3 id="ams-prc-fulfillment-title">Delivery &amp; GRN</h3><p id="ams-prc-fulfillment-copy">Create GRNs and tag invoices, challans and inspection documents to the PO.</p></div>
                        <div class="ams-prc-inline-actions">
                            <button type="button" class="ams-btn ams-btn-primary" data-prc-action="grn" data-prc-scope="physical"><span data-icon="package-check"></span>Create GRN</button>
                            <button type="button" class="ams-btn ams-btn-secondary" data-prc-action="complete" data-prc-scope="physical" hidden><span data-icon="flag"></span>Mark completed</button>
                            <button type="button" class="ams-btn ams-btn-primary" data-prc-action="activate" data-prc-scope="digital" hidden><span data-icon="receipt"></span>Upload receipt &amp; activate</button>
                            <button type="button" class="ams-btn ams-btn-secondary" data-prc-action="complete-digital" data-prc-scope="digital" hidden><span data-icon="flag"></span>Mark completed</button>
                            <button type="button" class="ams-btn ams-btn-secondary" data-prc-action="document" data-prc-scope="physical"><span data-icon="upload"></span>Add document</button>
                        </div>
                    </div>
                    <div id="ams-prc-fulfillment"></div>
                </section>

                <section class="ams-prc-tab-panel" data-prc-panel="returns" data-prc-scope="physical">
                    <div class="ams-prc-section-head">
                        <div><h3>Warranty &amp; claims</h3><p>Coverage documents and warranty claims remain part of the Purchase workspace. Purchase returns are managed only under the Return (PRN) toggle.</p></div>
                        <button type="button" class="ams-btn ams-btn-primary" data-prc-action="warranty"><span data-icon="shield-check"></span>Add warranty / claim</button>
                    </div>
                    <article class="ams-prc-card"><header><div><h3>Warranty &amp; claims register</h3><p>Coverage documents and claim references stay linked to procurement.</p></div></header><div id="ams-prc-warranties"></div></article>
                </section>

                <section class="ams-prc-tab-panel" data-prc-panel="activity">
                    <div class="ams-prc-grid-2">
                        <article class="ams-prc-card"><header><div><h3>Documents</h3><p>Files linked to this procurement case, its Finance handoffs and fulfillment records.</p></div><button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" data-prc-action="document">Upload</button></header><div id="ams-prc-documents"></div></article>
                        <article class="ams-prc-card"><header><div><h3>Activity trail</h3><p>Immutable procurement lifecycle events.</p></div></header><div id="ams-prc-events"></div></article>
                    </div>
                </section>
                </section>

                <section class="ams-prc-prn-workspace" id="ams-prc-prn-workspace" hidden>
                    <div class="ams-prc-section-head">
                        <div>
                            <h3>Purchase Return Notes</h3>
                            <p>Create a PRN from an original GRN, collect the vendor decision, record the return, then finish with replacement receipt or refund settlement.</p>
                        </div>
                        <button type="button" class="ams-btn ams-btn-primary" data-prc-action="new-prn"><span data-icon="file-plus-2"></span>Create PRN</button>
                    </div>

                    <div class="ams-prc-prn-kpis" id="ams-prc-prn-case-summary"></div>

                    <article class="ams-prc-card">
                        <header><div><h3>Workflow</h3><p>Four steps. Path adapts for replacement vs refund, and for Finance vs standalone settlement.</p></div></header>
                        <div class="ams-prc-prn-flow" id="ams-prc-prn-flow">
                            <div><strong>1</strong><span>Create PRN</span><small>GRN, qty, reason</small></div>
                            <div><strong>2</strong><span>Vendor decision</span><small>Accept or reject</small></div>
                            <div><strong>3</strong><span>Goods returned</span><small>Pickup / dispatch proof</small></div>
                            <div><strong>4</strong><span>Resolve</span><small>Replacement or refund</small></div>
                        </div>
                    </article>

                    <article class="ams-prc-card">
                        <header><div><h3>Eligible GRNs</h3><p>Only original purchase GRNs with remaining returnable quantity.</p></div></header>
                        <div id="ams-prc-prn-grns"></div>
                    </article>

                    <article class="ams-prc-card">
                        <header><div><h3>PRN register</h3><p>Active and closed return notes for this purchase.</p></div></header>
                        <div id="ams-prc-prn-register"></div>
                    </article>
                </section>
            </div>
        </main>
    </div>
</div>

<dialog class="ams-prc-dialog" id="ams-prc-dialog">
    <form method="dialog" id="ams-prc-dialog-shell">
        <header>
            <div><span class="ams-eyebrow" id="ams-prc-dialog-eyebrow">Procurement</span><h2 id="ams-prc-dialog-title">Action</h2><p id="ams-prc-dialog-copy"></p></div>
            <button type="button" class="ams-icon-btn" data-prc-dialog-close aria-label="Close"><span data-icon="x"></span></button>
        </header>
        <div class="ams-prc-dialog-body" id="ams-prc-dialog-body"></div>
        <footer>
            <button type="button" class="ams-btn ams-btn-secondary" data-prc-dialog-close>Cancel</button>
            <button type="submit" class="ams-btn ams-btn-primary" id="ams-prc-dialog-submit">Save</button>
        </footer>
    </form>
</dialog>
