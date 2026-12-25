<?php include __DIR__ . '/partials/access.php'; ?>
<?php include __DIR__ . '/partials/assets.php'; ?>
<?php
$ilgDrawerRoute = !empty($ilgDrawerRoute);
$filters = array('' => 'All', 'draft' => 'Draft', 'awaiting_approval' => 'Awaiting approval', 'approved' => 'Approved', 'released' => 'Goods released', 'awaiting_return' => 'Awaiting return', 'completed' => 'Completed');
?>
<section id="inventoryLogisticsPage" data-api="<?= esc(rtrim(site_url('api/v1/inventory/logistics/documents'), '/')) ?>" data-page="challans" data-filter="<?= esc($ilgFilter) ?>" data-can-manage="<?= $canManage ? '1' : '0' ?>" data-can-approve="<?= $canApprove ? '1' : '0' ?>" data-prefill-outward="<?= (int) $ilgOutward ?>" data-drawer-route="<?= $ilgDrawerRoute ? '1' : '0' ?>">
    <header class="ilg-hero">
        <div class="ilg-hero-copy">
            <span class="ilg-hero-icon"><i data-lucide="file-text"></i></span>
            <div>
                <div class="ilg-kicker">Inventory / Logistics</div>
                <h1>Challans</h1>
                <p>The challan records what is leaving, who receives it, and why. Saving or printing it does not change stock.</p>
            </div>
        </div>
        <div class="ilg-actions">
            <button type="button" class="ilg-btn" data-reload><i data-lucide="refresh-cw"></i> Reload</button>
            <?php if ($canManage): ?><button type="button" class="ilg-btn primary" data-open-challan><i data-lucide="plus"></i> New Challan</button><?php endif; ?>
        </div>
    </header>
    <div class="ilg-metrics" data-cards></div>
    <nav class="ilg-filters">
        <?php foreach ($filters as $key => $label): ?>
        <button type="button" data-filter-key="<?= esc($key) ?>" class="<?= $ilgFilter === $key ? 'is-active' : '' ?>"><?= esc($label) ?></button>
        <?php endforeach; ?>
    </nav>
    <p class="ilg-error" data-error hidden></p>
    <section class="ilg-panel is-active">
        <div class="ilg-panel-head"><div><h2>Challan register</h2><p>Each row is one movement document. Opening it does not post stock.</p></div><span class="ilg-count" data-count>0 challans</span></div>
        <div class="ilg-toolbar"><label class="ilg-search"><i data-lucide="search"></i><input type="search" data-search placeholder="Search challan, outward or receiver" aria-label="Search challans"></label></div>
        <div class="ilg-table-wrap"><table><thead><tr><th>Challan</th><th>Date</th><th>Outward</th><th>Warehouse</th><th>Issued to</th><th>Purpose</th><th>Return</th><th>Gate pass</th><th>Status</th><th></th></tr></thead><tbody data-rows><tr><td colspan="10" class="ilg-empty">Loading challans…</td></tr></tbody></table></div>
        <footer class="ilg-table-footer"><span data-footer>Showing 0 challans</span></footer>
    </section>
    <?php if ($ilgDrawerRoute && !$canManage): ?>
    <p class="ilg-note">You can view challans. Creating one needs logistics handover permission.</p>
    <?php endif; ?>
    <?php if ($canManage): ?>
    <div class="ilg-layer" data-challan-layer<?= $ilgDrawerRoute ? '' : ' hidden' ?>>
    <div class="ilg-backdrop" data-challan-backdrop></div>
    <aside class="ilg-drawer" role="dialog" aria-modal="true" aria-label="New challan" data-challan-drawer>
        <div class="ilg-drawer-head"><div><h2>New Challan</h2><p>Confirm the approved outward, then generate the challan and gate pass. Stock is not posted here.</p></div><button type="button" class="ilg-icon-btn" data-close-drawer aria-label="Close"><i data-lucide="x"></i></button></div>
        <div class="ilg-drawer-body">
            <p class="ilg-error" data-error hidden></p>
            <form class="ilg-form ilg-form-card" data-form>
                <section class="ilg-block">
                    <h2><span class="ilg-step">1</span> Outward details</h2>
                    <label class="full" data-outward-field><span>Approved external outward</span><select data-outward><option value="">Select an outward</option></select></label>
                    <div class="ilg-facts full">
                        <div class="ilg-fact"><span>Outward reference</span><strong data-fact-no>—</strong></div>
                        <div class="ilg-fact"><span>Source warehouse</span><strong data-fact-warehouse>—</strong></div>
                        <div class="ilg-fact"><span>Source branch</span><strong data-fact-branch>—</strong></div>
                        <div class="ilg-fact"><span>Challan date</span><input type="date" data-date></div>
                    </div>
                </section>
                <section class="ilg-block">
                    <h2><span class="ilg-step">2</span> Movement details</h2>
                    <label><span>Purpose of movement</span>
                        <select data-purpose>
                            <option value="customer_delivery">Customer delivery / pickup</option>
                            <option value="employee_collection">Employee collection</option>
                            <option value="field_sales">Field sales (returnable issue)</option>
                            <option value="demonstration">Product demonstration</option>
                            <option value="sales_sample">Sales sample (returnable)</option>
                            <option value="repair_service">Repair and service</option>
                            <option value="job_work">Job work</option>
                            <option value="supplier_return">Supplier return</option>
                            <option value="department_issue">Department issue</option>
                        </select>
                    </label>
                    <div class="ilg-return" data-return-state><span>Classification</span><strong data-return-label>Non-returnable</strong></div>
                    <label data-return-date hidden><span>Expected return date</span><input type="date" data-expected></label>
                    <label class="full ilg-employee" data-employee hidden>
                        <span>Employee</span>
                        <input data-receiver-search placeholder="Search name or email" autocomplete="off">
                        <div class="ilg-results" data-receiver-results hidden></div>
                        <div class="ilg-picked" data-receiver-picked hidden><div><strong data-picked-name></strong><span data-picked-meta></span></div><button type="button" class="ilg-btn" data-clear-employee>Change</button></div>
                        <input type="hidden" data-receiver-id value="">
                    </label>
                    <label class="full" data-party><span data-party-label>Customer name</span><input data-receiver-name maxlength="160"></label>
                </section>
                <section class="ilg-block">
                    <h2><span class="ilg-step">3</span> Goods carrier</h2>
                    <label><span>Transport</span>
                        <select data-transport>
                            <option value="hand_carried">Hand carried</option>
                            <option value="company_vehicle">Company vehicle</option>
                            <option value="private_vehicle">Private vehicle</option>
                            <option value="courier">Courier / external transporter</option>
                        </select>
                    </label>
                    <label class="ilg-check" data-same-wrap><input type="checkbox" data-same-carrier checked><span>Receiver is carrying the goods</span></label>
                    <label data-carrier-field hidden><span>Person carrying the goods</span><input data-carrier maxlength="160"></label>
                    <label data-phone-field hidden><span>Contact number</span><input data-phone maxlength="40"></label>
                    <label data-vehicle hidden><span>Vehicle number</span><input data-vehicle-no maxlength="40"></label>
                    <label data-courier-name hidden><span>Transporter or courier</span><input data-transporter maxlength="160"></label>
                    <label data-courier-ref hidden><span>Shipment reference</span><input data-courier maxlength="80"></label>
                    <label class="full" data-destination-field><span>Destination address</span><input data-destination maxlength="200"></label>
                </section>
                <section class="ilg-block">
                    <h2><span class="ilg-step">4</span> Items and confirmation</h2>
                    <div class="full ilg-table-wrap">
                        <table>
                            <thead><tr><th>Item</th><th>Unit</th><th>Approved</th><th>Remaining</th><th>Challan qty</th><th data-scan-head hidden>Scan</th></tr></thead>
                            <tbody data-lines><tr><td colspan="6" class="ilg-empty">Select an outward.</td></tr></tbody>
                        </table>
                    </div>
                    <label class="full"><span>Remarks</span><textarea data-remarks rows="2" maxlength="3000"></textarea></label>
                    <details class="full ilg-optional">
                        <summary>Supporting references</summary>
                        <div class="ilg-optional-grid">
                            <label><span>Invoice reference</span><input data-invoice maxlength="80"></label>
                            <label><span>Statutory challan</span><input data-statutory maxlength="80"></label>
                            <label><span>E-way bill</span><input data-eway maxlength="80"></label>
                        </div>
                    </details>
                </section>
            </form>
        </div>
        <div class="ilg-drawer-foot">
            <button type="button" class="ilg-btn" data-action="cancel">Cancel</button>
            <button type="button" class="ilg-btn" data-action="draft">Save draft</button>
            <button type="button" class="ilg-btn primary" data-action="submit">Generate Challan &amp; Gate Pass</button>
        </div>
    </aside>
    </div>
    <?php endif; ?>
</section>
<script src="<?= esc($ilgAsset . '/js/logistics-challans.js') ?>?v=20261127-drawer"></script>
<?php if ($canManage): ?><script src="<?= esc($ilgAsset . '/js/logistics-challan-form.js') ?>?v=20261127-drawer"></script><?php endif; ?>
