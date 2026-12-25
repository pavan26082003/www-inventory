<?php
require_once __DIR__ . '/_helpers.php';
$action = '<div class="ams-head-actions"><button type="button" class="ams-btn ams-btn-primary" id="ams-finance-request-digital"><span data-icon="cloud"></span>Request Subscription</button></div>';
ams_page_header(
    'Requests & Custody',
    'Finance Requests',
    'Ask Finance to buy digital subscriptions in advance. After purchase you register them, then assign seats manually or against a staff request.',
    $action
);
?>
<div class="ams-tracking-page" data-request-target="finance">
    <div class="ams-ent-kpis" aria-label="Finance request summary">
        <article class="ams-ent-kpi" data-tone="info"><small>Total routed</small><strong data-track-stat="total">0</strong></article>
        <article class="ams-ent-kpi" data-tone="pending"><small>Pending approval</small><strong data-track-stat="pending">0</strong></article>
        <article class="ams-ent-kpi" data-tone="success"><small>Approved</small><strong data-track-stat="approved">0</strong></article>
        <article class="ams-ent-kpi" data-tone="info"><small>In progress</small><strong data-track-stat="in_progress">0</strong></article>
        <article class="ams-ent-kpi" data-tone="danger"><small>Rejected</small><strong data-track-stat="rejected">0</strong></article>
    </div>

    <section class="ams-ent-workbench" aria-label="Finance request queue">
        <div class="ams-ent-workbench-head">
            <div>
                <h2>Finance requests for digital subscriptions</h2>
                <p>Each row is a FIN-DIG Finance request. AMS handoff is already complete when the request is created. Use Continue purchase after Finance approves.</p>
            </div>
            <span class="ams-ent-workbench-badge"><span data-icon="landmark"></span>FIN-DIG</span>
        </div>
        <?php
        $amsTrackingMode = 'finance';
        include __DIR__ . '/_request-tracking-table.php';
        ?>
    </section>
    <?php include __DIR__ . '/_request-tracking-dialog.php'; ?>

    <dialog class="ams-dialog ams-review-dialog ams-finance-digital-dialog" id="ams-finance-digital-dialog">
        <form method="dialog" id="ams-finance-digital-form">
            <header class="ams-review-dialog-header">
                <div>
                    <span class="ams-eyebrow">Buy in advance</span>
                    <h2>Request subscription from Finance</h2>
                    <p>Send plan details to Finance so the subscription can be purchased first. After that you register it, then assign seats manually or to a staff request.</p>
                </div>
                <button type="button" class="ams-icon-btn" data-finance-digital-close aria-label="Close"><span data-icon="x"></span></button>
            </header>
            <div class="ams-review-dialog-body">
                <ol class="ams-fin-flow" aria-label="Acquisition flow">
                    <li class="is-current"><strong>1. Finance</strong><span>Approve &amp; buy</span></li>
                    <li><strong>2. Register</strong><span>Create digital asset</span></li>
                    <li><strong>3. Assign</strong><span>Manual or request</span></li>
                </ol>

                <input type="hidden" name="finance_purpose" id="ams-fin-dig-purpose-type" value="new">

                <div class="ams-form-section">
                    <h3 class="ams-form-section-title">What to buy</h3>
                    <div class="ams-detail-grid ams-review-detail-grid">
                        <label><span>Product / subscription name *</span><input name="product_name" id="ams-fin-dig-product" required placeholder="e.g. Microsoft 365, ChatGPT Plus"></label>
                        <label><span>Category *</span>
                            <select name="digital_category" id="ams-fin-dig-category" required>
                                <option value="">Select category</option>
                                <option>SaaS Subscription</option>
                                <option>Software License</option>
                                <option>Cloud Subscription</option>
                                <option>Cloud Resource</option>
                                <option>User Account / Application Access</option>
                                <option>API / Developer Access</option>
                                <option>Security / VPN Access</option>
                                <option>Digital Certificate</option>
                                <option>Domain / Hosting</option>
                                <option>Other Digital Asset</option>
                            </select>
                        </label>
                        <label><span>Plan / edition *</span><input name="plan_edition" id="ams-fin-dig-plan" required placeholder="Business / Enterprise / Pro"></label>
                        <label><span>Seats / licenses to buy *</span><input type="number" min="1" name="seats" id="ams-fin-dig-seats" required value="1"></label>
                    </div>
                </div>

                <div class="ams-form-section">
                    <h3 class="ams-form-section-title">Purchase account</h3>
                    <div class="ams-detail-grid ams-review-detail-grid">
                        <label class="full">
                            <span>Account email(s) to buy / manage this subscription *</span>
                            <input name="emails" id="ams-fin-dig-emails" required placeholder="billing@company.com">
                            <small class="ams-field-hint">Org account used to purchase and own the subscription. Not for staff assignment.</small>
                        </label>
                    </div>
                </div>

                <div class="ams-form-section">
                    <h3 class="ams-form-section-title">Plan terms</h3>
                    <div class="ams-detail-grid ams-review-detail-grid">
                        <label><span>Billing</span>
                            <select name="billing_frequency" id="ams-fin-dig-billing">
                                <option>Monthly</option>
                                <option selected>Annual</option>
                                <option>One Time</option>
                                <option>Other</option>
                            </select>
                        </label>
                        <label><span>Duration</span><input name="duration" id="ams-fin-dig-duration" placeholder="12 months"></label>
                        <label><span>Needed from</span><input type="date" name="subscription_start_requirement" id="ams-fin-dig-start"></label>
                        <label><span>Expected renewal</span><input type="date" name="expected_renewal" id="ams-fin-dig-renewal"></label>
                        <label class="full"><span><input type="checkbox" name="auto_renewal" id="ams-fin-dig-auto" value="1"> Auto renewal</span></label>
                    </div>
                </div>

                <div class="ams-form-section">
                    <h3 class="ams-form-section-title">Cost for Finance</h3>
                    <div class="ams-detail-grid ams-review-detail-grid">
                        <label><span>Estimated amount</span><input type="number" step="0.01" name="estimated_amount" id="ams-fin-dig-amount" value="0"></label>
                        <label><span>Currency</span><input name="currency" id="ams-fin-dig-currency" value="INR"></label>
                        <label><span>Tax amount</span><input type="number" step="0.01" name="tax_amount" id="ams-fin-dig-tax" value="0"></label>
                        <label><span>Provider / vendor</span><input name="vendor" id="ams-fin-dig-vendor"></label>
                        <label><span>Department</span><input name="department" id="ams-fin-dig-department"></label>
                        <label><span>Cost center</span><input name="cost_center" id="ams-fin-dig-cost-center"></label>
                        <label><span>Payment method</span><input name="payment_method_requirement" id="ams-fin-dig-payment-method" placeholder="Card / Invoice / Wire"></label>
                    </div>
                </div>

                <div class="ams-form-section">
                    <h3 class="ams-form-section-title">Why Finance should approve</h3>
                    <div class="ams-detail-grid ams-review-detail-grid">
                        <label class="full"><span>Business purpose *</span><textarea name="business_purpose" id="ams-fin-dig-purpose" rows="2" required placeholder="Why we need this subscription in advance"></textarea></label>
                        <label class="full"><span>Specifications</span><textarea name="specifications" id="ams-fin-dig-specs" rows="2" placeholder="Plan features or technical requirements"></textarea></label>
                        <label class="full"><span>Notes</span><textarea name="notes" id="ams-fin-dig-notes" rows="2"></textarea></label>
                    </div>
                </div>
            </div>
            <footer class="ams-review-dialog-actions">
                <span class="ams-review-help">This only asks Finance to buy. Register and assign come next.</span>
                <button type="button" class="ams-btn ams-btn-secondary" data-finance-digital-close>Cancel</button>
                <button type="submit" class="ams-btn ams-btn-primary" id="ams-finance-digital-submit"><span data-icon="landmark"></span>Send to Finance</button>
            </footer>
        </form>
    </dialog>
</div>
