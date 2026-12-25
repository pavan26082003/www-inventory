<?php
/**
 * Shared create / review dialog for ops tickets.
 * Expects $opsType and $isStaffRole from the including page.
 */
require_once __DIR__ . '/_helpers.php';
if (!isset($opsType)) {
    $opsType = 'maintenance';
}
if (!isset($isStaffRole)) {
    $isStaffRole = !empty($is_staff);
}
$typeLabel = ucwords(str_replace('_', ' ', (string) $opsType));
?>
<dialog class="ams-dialog ams-review-dialog" id="ams-ops-dialog">
    <form method="post" action="#" id="ams-ops-form" novalidate>
        <header class="ams-review-dialog-header">
            <div>
                <span class="ams-eyebrow">Ops ticket</span>
                <h2 id="ams-ops-dialog-title">New <?= ams_safe($typeLabel) ?></h2>
                <p id="ams-ops-dialog-subtitle">Submit a request for review and tracking.</p>
            </div>
            <button type="button" class="ams-icon-btn" data-ams-ops-close aria-label="Close"><span data-icon="x"></span></button>
        </header>
        <div class="ams-review-dialog-body">
            <div class="ams-form-grid" data-ams-ops-generic-asset>
                <label><span>Asset ID / Tag</span><input type="text" name="asset_id" id="ams-ops-asset-id" placeholder="Asset ID or tag"></label>
                <label><span>Asset name</span><input type="text" name="asset_name" id="ams-ops-asset-name" placeholder="Optional display name"></label>
                <label><span>Asset nature</span>
                    <select name="asset_nature" id="ams-ops-asset-nature">
                        <option value="physical">Physical</option>
                        <option value="digital">Digital</option>
                    </select>
                </label>
                <label><span>Priority</span>
                    <select name="priority" id="ams-ops-priority">
                        <option value="low">Low</option>
                        <option value="normal" selected>Normal</option>
                        <option value="high">High</option>
                        <option value="urgent">Urgent</option>
                    </select>
                </label>
            </div>

            <div data-ams-ops-fields="transfer" hidden>
                <div class="ams-ops-transfer-form">
                    <section class="ams-ops-transfer-block">
                        <h3>1. Asset to transfer</h3>
                        <p class="ams-ops-transfer-lead">Choose physical or digital, then pick an asset assigned to you (or that you requested for your team).</p>
                        <label>
                            <span>Asset type <span class="ams-req" aria-hidden="true">*</span></span>
                            <select id="ams-ops-transfer-nature" aria-label="Physical or digital">
                                <option value="">Select type…</option>
                                <option value="physical">Physical</option>
                                <option value="digital">Digital</option>
                            </select>
                        </label>
                        <label class="full">
                            <span>Select asset <span class="ams-req" aria-hidden="true">*</span></span>
                            <select id="ams-ops-my-asset" aria-label="Select asset to transfer" disabled>
                                <option value="">Select asset type first…</option>
                            </select>
                        </label>
                        <div class="ams-ops-asset-preview" id="ams-ops-asset-preview" hidden></div>
                        <label class="ams-ops-transfer-priority">
                            <span>Priority</span>
                            <select id="ams-ops-transfer-priority">
                                <option value="low">Low</option>
                                <option value="normal" selected>Normal</option>
                                <option value="high">High</option>
                                <option value="urgent">Urgent</option>
                            </select>
                        </label>
                    </section>

                    <section class="ams-ops-transfer-block">
                        <h3>2. Transfer to</h3>
                        <p class="ams-ops-transfer-lead">Enter the destination employee’s Grid ID / user ID, or search and select.</p>
                        <label class="full">
                            <span>Grid ID / user ID <span class="ams-req" aria-hidden="true">*</span></span>
                            <input type="text" id="ams-ops-to-grid" name="to_employee_grid_id" placeholder="e.g. EMP021 or Grid ID" autocomplete="off">
                        </label>
                        <label class="full">
                            <span>Or search employee</span>
                            <input type="search" id="ams-ops-emp-search" placeholder="Type name or Grid ID…" autocomplete="off">
                            <div class="ams-transfer-emp-results" id="ams-ops-emp-results" hidden></div>
                        </label>
                        <div class="ams-ops-emp-selected" id="ams-ops-emp-selected" hidden>
                            <strong id="ams-ops-emp-selected-name">—</strong>
                            <small id="ams-ops-emp-selected-grid"></small>
                            <button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" id="ams-ops-emp-clear">Change</button>
                        </div>
                        <input type="hidden" name="to_employee_name" id="ams-ops-to-employee-name" value="">
                        <input type="hidden" name="to_employee_user_id" id="ams-ops-to-user-id" value="">
                    </section>
                </div>
            </div>
            <div data-ams-ops-fields="return" hidden>
                <div class="ams-ops-transfer-form">
                    <section class="ams-ops-transfer-block">
                        <h3>Asset to return</h3>
                        <p class="ams-ops-transfer-lead" data-ams-return-lead>Select the assigned asset being returned or recovered.</p>
                        <label>
                            <span>Asset type <span class="ams-req" aria-hidden="true">*</span></span>
                            <select id="ams-ops-return-nature" aria-label="Physical or digital">
                                <option value="">Select type…</option>
                                <option value="physical">Physical</option>
                                <option value="digital">Digital</option>
                            </select>
                        </label>
                        <label class="full">
                            <span>Select asset <span class="ams-req" aria-hidden="true">*</span></span>
                            <select id="ams-ops-return-asset" aria-label="Select asset to return" disabled>
                                <option value="">Select asset type first…</option>
                            </select>
                        </label>
                        <label>
                            <span>Return condition</span>
                            <select name="return_condition" id="ams-ops-return-condition">
                                <option value="good">Good</option>
                                <option value="fair">Fair</option>
                                <option value="damaged">Damaged</option>
                                <option value="missing_parts">Missing parts</option>
                            </select>
                        </label>
                    </section>
                </div>
            </div>
            <div data-ams-ops-fields="maintenance" hidden>
                <div class="ams-ops-transfer-form">
                    <section class="ams-ops-transfer-block">
                        <h3>Asset</h3>
                        <p class="ams-ops-transfer-lead">Physical assets only. Digital subscriptions renew on the <strong>Renewals</strong> tab — not here.</p>
                        <label>
                            <span>Asset type <span class="ams-req" aria-hidden="true">*</span></span>
                            <select id="ams-ops-repair-nature" aria-label="Physical asset">
                                <option value="">Select type…</option>
                                <option value="physical" selected>Physical</option>
                            </select>
                        </label>
                        <label class="full">
                            <span>Select asset <span class="ams-req" aria-hidden="true">*</span></span>
                            <select id="ams-ops-repair-asset" aria-label="Select asset" required disabled>
                                <option value="">Select asset type first…</option>
                            </select>
                        </label>
                        <div class="ams-ops-asset-preview" id="ams-ops-repair-preview" hidden></div>
                    </section>
                    <section class="ams-ops-transfer-block">
                        <h3>Issue</h3>
                        <label><span>Problem type</span>
                            <select name="problem_type" id="ams-ops-problem-type">
                                <option value="hardware">Hardware</option>
                                <option value="software">Software</option>
                                <option value="power">Power / battery</option>
                                <option value="network">Network</option>
                                <option value="performance">Performance</option>
                                <option value="other">Other</option>
                            </select>
                        </label>
                        <label><span>Issue type</span>
                            <select name="issue_type" id="ams-ops-issue-type">
                                <option value="repair">Repair</option>
                                <option value="other">Other</option>
                            </select>
                        </label>
                        <label><span>Severity <span class="ams-req" aria-hidden="true">*</span></span>
                            <select name="severity" id="ams-ops-severity">
                                <option value="low">Low</option>
                                <option value="medium" selected>Medium</option>
                                <option value="high">High</option>
                                <option value="critical">Critical</option>
                            </select>
                        </label>
                        <label><span>Date/time issue started</span><input type="datetime-local" name="issue_started_at" id="ams-ops-issue-started"></label>
                        <label><span>Asset usability</span>
                            <select name="asset_usability" id="ams-ops-usability">
                                <option value="usable">Usable</option>
                                <option value="partially_usable" selected>Partially usable</option>
                                <option value="not_usable">Not usable</option>
                            </select>
                        </label>
                        <label class="full"><span>Symptoms</span><textarea name="symptoms" id="ams-ops-symptoms" rows="2" placeholder="What are you observing?"></textarea></label>
                        <label><span>Preferred date</span><input type="date" name="preferred_date" id="ams-ops-preferred-date"></label>
                    </section>
                </div>
            </div>
            <div data-ams-ops-fields="damage_loss" hidden>
                <div class="ams-form-grid">
                    <label><span>Incident type</span>
                        <select name="incident_type" id="ams-ops-incident-type">
                            <option value="damage">Damage</option>
                            <option value="loss">Loss</option>
                            <option value="theft">Theft</option>
                        </select>
                    </label>
                    <label><span>Incident date/time</span><input type="datetime-local" name="incident_at" id="ams-ops-incident-at"></label>
                    <label><span>Location</span><input type="text" name="incident_location" id="ams-ops-incident-location"></label>
                    <label><span>Police / security reference</span><input type="text" name="police_reference" id="ams-ops-police-reference"></label>
                    <label class="full"><span>Immediate action taken</span><textarea name="immediate_action" id="ams-ops-immediate-action" rows="2"></textarea></label>
                </div>
            </div>
            <div data-ams-ops-fields="warranty" hidden>
                <label><span>Claim type</span>
                    <select name="claim_type" id="ams-ops-claim-type">
                        <option value="repair">Repair under warranty</option>
                        <option value="replacement">Replacement</option>
                        <option value="enquiry">Enquiry</option>
                    </select>
                </label>
                <label><span>Vendor / OEM</span><input type="text" name="vendor" id="ams-ops-vendor" placeholder="Optional vendor"></label>
            </div>
            <div data-ams-ops-fields="disposal" hidden>
                <label><span>Disposal method</span>
                    <select name="disposal_method" id="ams-ops-disposal-method">
                        <option value="scrap">Scrap</option>
                        <option value="sell">Sell</option>
                        <option value="donate">Donate</option>
                        <option value="recycle">Recycle</option>
                    </select>
                </label>
                <label><span>Residual value</span><input type="number" step="0.01" name="residual_value" id="ams-ops-residual-value" placeholder="0.00"></label>
            </div>
            <div data-ams-ops-fields="audit" hidden>
                <label><span>Audit scope</span><input type="text" name="audit_scope" id="ams-ops-audit-scope" placeholder="Branch, category, or sample"></label>
                <label><span>Findings</span><textarea name="findings" id="ams-ops-findings" rows="2" placeholder="Optional notes"></textarea></label>
            </div>
            <div data-ams-ops-fields="exit_clearance" hidden>
                <label><span>Last working date <span class="ams-req" aria-hidden="true">*</span></span><input type="date" name="last_working_date" id="ams-ops-last-working-date" required></label>
                <p class="ams-form-help">Selecting the employee snapshots assigned physical and digital assets and requests that employee to submit them. After submission, Asset Admin unassigns and closes the case.</p>
            </div>

            <?php if (!$isStaffRole): ?>
            <label data-ams-ops-admin-employee class="full">
                <span>Employee</span>
                <input type="search" id="ams-ops-admin-emp-search" placeholder="Search by employee name or Grid ID" autocomplete="off">
                <div class="ams-transfer-emp-results" id="ams-ops-admin-emp-results" hidden></div>
            </label>
            <label data-ams-ops-admin-employee>
                <span>Selected employee ID</span>
                <input type="number" name="employee_user_id" id="ams-ops-employee-user-id" readonly>
            </label>
            <label data-ams-ops-admin-employee>
                <span>Selected employee</span>
                <input type="text" name="employee_name" id="ams-ops-employee-name" readonly>
            </label>
            <?php endif; ?>

            <label class="full ams-ops-reason-field">
                <span id="ams-ops-reason-label">Reason / details <span class="ams-req" aria-hidden="true">*</span></span>
                <textarea name="reason" id="ams-ops-reason" rows="3" required placeholder="Why is this transfer needed?"></textarea>
            </label>
        </div>
        <footer class="ams-review-dialog-actions">
            <button type="button" class="ams-btn ams-btn-secondary" data-ams-ops-close>Cancel</button>
            <button type="submit" class="ams-btn ams-btn-primary" id="ams-ops-submit"><span data-icon="send"></span>Submit</button>
        </footer>
    </form>
</dialog>

<dialog class="ams-dialog ams-review-dialog" id="ams-ops-workflow-dialog">
    <form method="dialog" id="ams-ops-workflow-form">
        <header class="ams-review-dialog-header">
            <div>
                <span class="ams-eyebrow" id="ams-ops-workflow-eyebrow">Operational workflow</span>
                <h2 id="ams-ops-workflow-title">Case details</h2>
                <p id="ams-ops-workflow-subtitle"></p>
            </div>
            <button type="button" class="ams-icon-btn" data-ams-ops-workflow-close aria-label="Close"><span data-icon="x"></span></button>
        </header>
        <div class="ams-review-dialog-body">
            <div id="ams-ops-workflow-summary"></div>
            <div class="ams-workflow-action-list" id="ams-ops-workflow-actions"></div>
            <section class="ams-ops-transfer-block" id="ams-ops-workflow-action-panel" hidden>
                <h3 id="ams-ops-workflow-action-title">Action</h3>
                <div class="ams-form-grid" id="ams-ops-workflow-fields"></div>
            </section>
        </div>
        <footer class="ams-review-dialog-actions">
            <button type="button" class="ams-btn ams-btn-secondary" data-ams-ops-workflow-close>Close</button>
            <button type="submit" class="ams-btn ams-btn-primary" id="ams-ops-workflow-submit" hidden>Confirm action</button>
        </footer>
    </form>
</dialog>

<dialog class="ams-dialog ams-review-dialog" id="ams-ops-status-dialog">
    <form method="dialog" id="ams-ops-status-form">
        <header class="ams-review-dialog-header">
            <div><span class="ams-eyebrow">Update ticket</span><h2 id="ams-ops-status-title">Update status</h2><p id="ams-ops-status-subtitle"></p></div>
            <button type="button" class="ams-icon-btn" data-ams-ops-status-close aria-label="Close"><span data-icon="x"></span></button>
        </header>
        <div class="ams-review-dialog-body">
            <input type="hidden" id="ams-ops-status-id" value="">
            <label><span>Status</span>
                <select id="ams-ops-status-value" required>
                    <option value="in_progress">In progress</option>
                    <option value="approved">Approve &amp; transfer</option>
                    <option value="rejected">Rejected</option>
                    <option value="completed">Completed</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </label>
            <label><span>Resolution / notes</span><textarea id="ams-ops-resolution" rows="3" placeholder="Optional resolution notes"></textarea></label>
        </div>
        <footer class="ams-review-dialog-actions">
            <button type="button" class="ams-btn ams-btn-secondary" data-ams-ops-status-close>Cancel</button>
            <button type="submit" class="ams-btn ams-btn-primary">Save status</button>
        </footer>
    </form>
</dialog>
