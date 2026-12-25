<?php
/** Shared Incidents / Damage & Loss workspace (admin + staff). */
require_once __DIR__ . '/_helpers.php';

$isStaffRole = !empty($is_staff);
$eyebrow = $isStaffRole ? 'Asset services' : 'Operations';
$title = $isStaffRole ? 'Damage & Loss' : 'Incidents';
$description = $isStaffRole
    ? 'Report damage or loss of a physical asset assigned to you. Asset Admin investigates and records the outcome.'
    : 'Review damage, loss, and absconding cases, investigate custody, and complete the linked repair, unregister, penalty, or FIR actions.';

ams_page_header(
    $eyebrow,
    $title,
    $description,
    '<div class="ams-head-actions">'
    . '<button type="button" class="ams-btn ams-btn-secondary" id="ams-inc-create-absconding" hidden><span data-icon="user-x"></span>Absconding / non-return</button>'
    . '<button type="button" class="ams-btn ams-btn-primary" id="ams-inc-create"><span data-icon="triangle-alert"></span>Report incident</button>'
    . '</div>'
);
?>
<section class="ams-incidents" id="ams-inc-root" data-admin="<?= $isStaffRole ? '0' : '1' ?>">
    <div class="ams-inc-flow" aria-label="Incident workflow">
        <span><b>1</b><em>Report</em></span>
        <span><b>2</b><em>Review</em></span>
        <span><b>3</b><em>Investigate</em></span>
        <span><b>4</b><em>Decision</em></span>
        <span><b>5</b><em>Action</em></span>
        <span><b>6</b><em>Resolve</em></span>
    </div>

    <div class="ams-inc-kpis" aria-label="Incident summary">
        <article><span>Open</span><strong data-inc-kpi="open">0</strong><small>Active cases</small></article>
        <article><span>Damage</span><strong data-inc-kpi="damage">0</strong><small>Physical damage</small></article>
        <article><span>Loss</span><strong data-inc-kpi="loss_theft">0</strong><small>Lost assets</small></article>
        <article><span>Investigation</span><strong data-inc-kpi="investigation">0</strong><small>Under review</small></article>
        <article><span>Penalty pending</span><strong data-inc-kpi="penalty_pending">0</strong><small>Collect or waive</small></article>
        <article><span>Overdue</span><strong data-inc-kpi="overdue">0</strong><small>Response window</small></article>
    </div>

    <section class="ams-inc-register">
        <header class="ams-inc-register-head">
            <div>
                <h2>Incident register</h2>
                <p>Damage, loss, and absconding cases remain in history after they are resolved or closed.</p>
            </div>
        </header>

        <div class="ams-filter-bar ams-inc-filters" id="ams-inc-filters">
            <label class="ams-inc-search ams-filter-search"><span data-icon="search"></span><input type="search" id="ams-inc-search" placeholder="Search incident, asset or employee"></label>
            <select id="ams-inc-status" class="ams-filter-primary" aria-label="Filter by status"><option value="">All statuses</option></select>
            <select id="ams-inc-type" class="ams-filter-primary" aria-label="Filter by type"><option value="">All types</option></select>
            <select id="ams-inc-severity" class="ams-filter-primary" aria-label="Filter by severity">
                <option value="">All severities</option>
                <option value="low">Low</option>
                <option value="medium">Medium</option>
                <option value="high">High</option>
                <option value="critical">Critical</option>
            </select>
            <label class="ams-inc-overdue"><input type="checkbox" id="ams-inc-overdue"> Overdue only</label>
            <button type="button" class="ams-btn ams-btn-ghost ams-btn-sm" id="ams-inc-reset">Reset</button>
            <button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" id="ams-inc-refresh"><span data-icon="refresh-cw"></span>Refresh</button>
        </div>

        <div class="ams-table-wrap ams-inc-table-wrap">
            <table class="ams-inc-table">
                <colgroup>
                    <col class="ams-inc-col-reference">
                    <col class="ams-inc-col-asset">
                    <col class="ams-inc-col-severity">
                    <col class="ams-inc-col-status">
                    <col class="ams-inc-col-penalty">
                    <col class="ams-inc-col-updated">
                </colgroup>
                <thead>
                    <tr>
                        <th>Incident / Type</th>
                        <th>Asset / Employee</th>
                        <th>Severity</th>
                        <th>Status</th>
                        <th>Penalty / FIR</th>
                        <th>Updated</th>
                    </tr>
                </thead>
                <tbody id="ams-inc-rows"><tr><td colspan="6" class="ams-empty">Loading incidents…</td></tr></tbody>
            </table>
        </div>
        <footer class="ams-inc-register-foot"><span id="ams-inc-count">0 incidents</span><span>Incident records and evidence are retained for audit.</span></footer>
    </section>
</section>

<dialog class="ams-dialog ams-dialog-wide ams-inc-dialog" id="ams-inc-request-dialog">
    <form id="ams-inc-request-form">
        <header>
            <div><span class="ams-eyebrow">Physical incident</span><h2 id="ams-inc-request-title">Report damage / loss</h2><p>Select the physical asset and describe what happened. Asset Admin investigates after submission.</p></div>
            <button type="button" class="ams-inc-icon-btn" data-inc-close aria-label="Close"><span data-icon="x"></span></button>
        </header>
        <div class="ams-dialog-body">
            <input type="hidden" name="id" id="ams-inc-request-id">
            <div class="ams-form-grid">
                <label class="full"><span>Physical asset *</span><select name="asset_id" id="ams-inc-asset" required><option value="">Select a physical asset</option></select></label>
                <div class="ams-inc-asset-context full" id="ams-inc-asset-context"><span>Select a physical asset to view its current custody.</span></div>
                <label><span>Incident type *</span>
                    <select name="incident_type" id="ams-inc-incident-type" required>
                        <option value="damage">Damage</option>
                        <option value="loss">Loss</option>
                    </select>
                </label>
                <label><span>Severity *</span>
                    <select name="severity" required>
                        <option value="low">Low</option>
                        <option value="medium" selected>Medium</option>
                        <option value="high">High</option>
                        <option value="critical">Critical</option>
                    </select>
                </label>
                <label><span>Date and time *</span><input type="datetime-local" name="incident_at" required></label>
                <label><span>Location</span><input type="text" name="incident_location" maxlength="180" placeholder="Where it happened"></label>
                <label><span>Asset usability</span>
                    <select name="asset_usability">
                        <option value="usable">Still usable</option>
                        <option value="partially_usable" selected>Partially usable</option>
                        <option value="not_usable">Not usable</option>
                        <option value="not_applicable">Not applicable</option>
                    </select>
                </label>
                <label class="ams-check"><input type="checkbox" name="asset_available" value="1" checked><span>Asset is physically available</span></label>
                <label class="full"><span>What happened *</span><textarea name="description" required maxlength="2000" rows="4" placeholder="Describe the damage or loss"></textarea></label>
                <label class="full"><span>Immediate action taken</span><textarea name="immediate_action" maxlength="1500" rows="2" placeholder="What was done immediately"></textarea></label>
                <label class="full"><span>Witnesses</span><input type="text" name="witnesses" maxlength="240" placeholder="Optional names"></label>
                <div class="full" id="ams-inc-loss-fields" hidden>
                    <div class="ams-form-grid">
                        <label><span>Last seen at</span><input type="datetime-local" name="last_seen_at"></label>
                        <label><span>Last known location</span><input type="text" name="last_known_location" maxlength="180"></label>
                    </div>
                </div>
                <label class="full"><span>Supporting evidence</span><input type="file" id="ams-inc-request-files" multiple accept=".pdf,.png,.jpg,.jpeg,.webp,.doc,.docx"></label>
            </div>
            <p class="ams-inc-note">Allowed: PDF, PNG, JPG, WEBP, DOC, DOCX. Maximum 10 MB per file.</p>
        </div>
        <footer>
            <button type="button" class="ams-btn ams-btn-secondary" data-inc-close>Cancel</button>
            <button type="submit" class="ams-btn ams-btn-primary"><span data-icon="send"></span>Send to Admin</button>
        </footer>
    </form>
</dialog>

<dialog class="ams-dialog ams-dialog-wide ams-inc-dialog" id="ams-inc-absconding-dialog">
    <form id="ams-inc-absconding-form">
        <header>
            <div><span class="ams-eyebrow">Absconding case</span><h2>Absconding / assets not returned</h2><p>Create a case for an employee who has not returned assigned physical assets.</p></div>
            <button type="button" class="ams-inc-icon-btn" data-inc-close aria-label="Close"><span data-icon="x"></span></button>
        </header>
        <div class="ams-dialog-body">
            <input type="hidden" name="incident_type" value="absconding">
            <div class="ams-form-grid">
                <label class="full"><span>Employee *</span><select name="employee_user_id" id="ams-inc-absconding-employee" required><option value="">Select employee</option></select></label>
                <div class="ams-inc-asset-context full" id="ams-inc-absconding-context"><span>Select an employee to see the physical asset count.</span></div>
                <label><span>Employee email</span><input type="email" name="employee_email" maxlength="180"></label>
                <label><span>Employee phone</span><input type="text" name="employee_phone" maxlength="80"></label>
                <label><span>Response window (days) *</span>
                    <select name="response_duration_days" required>
                        <option value="3">3 days</option>
                        <option value="7" selected>7 days</option>
                        <option value="14">14 days</option>
                        <option value="21">21 days</option>
                        <option value="30">30 days</option>
                    </select>
                </label>
                <label class="full"><span>Details *</span><textarea name="description" required maxlength="2000" rows="4" placeholder="Why this absconding / non-return case is being raised"></textarea></label>
                <label class="full"><span>Supporting evidence</span><input type="file" id="ams-inc-absconding-files" multiple accept=".pdf,.png,.jpg,.jpeg,.webp,.doc,.docx"></label>
            </div>
        </div>
        <footer>
            <button type="button" class="ams-btn ams-btn-secondary" data-inc-close>Cancel</button>
            <button type="submit" class="ams-btn ams-btn-primary"><span data-icon="send"></span>Create case</button>
        </footer>
    </form>
</dialog>

<dialog class="ams-inc-drawer" id="ams-inc-detail-dialog">
    <div class="ams-inc-drawer-shell">
        <header>
            <div><span class="ams-eyebrow">Incident</span><h2 id="ams-inc-detail-title">Incident details</h2><p id="ams-inc-detail-subtitle"></p></div>
            <button type="button" class="ams-inc-icon-btn" data-inc-close aria-label="Close"><span data-icon="x"></span></button>
        </header>
        <div class="ams-inc-drawer-body" id="ams-inc-detail-body"></div>
        <footer class="ams-inc-drawer-actions" id="ams-inc-detail-actions"></footer>
    </div>
</dialog>

<dialog class="ams-dialog ams-inc-dialog" id="ams-inc-action-dialog">
    <form id="ams-inc-action-form">
        <header>
            <div><span class="ams-eyebrow">Workflow action</span><h2 id="ams-inc-action-title">Confirm action</h2><p id="ams-inc-action-description"></p></div>
            <button type="button" class="ams-inc-icon-btn" data-inc-close aria-label="Close"><span data-icon="x"></span></button>
        </header>
        <div class="ams-dialog-body">
            <input type="hidden" id="ams-inc-action-code">
            <input type="hidden" id="ams-inc-action-id">
            <div class="ams-form-grid" id="ams-inc-action-fields"></div>
        </div>
        <footer>
            <button type="button" class="ams-btn ams-btn-secondary" data-inc-close>Cancel</button>
            <button type="submit" class="ams-btn ams-btn-primary">Confirm</button>
        </footer>
    </form>
</dialog>

<dialog class="ams-inc-preview" id="ams-inc-preview-dialog">
    <div class="ams-inc-preview-shell">
        <header>
            <div><span class="ams-eyebrow">Document preview</span><h2 id="ams-inc-preview-title">Document</h2></div>
            <button type="button" class="ams-inc-icon-btn" data-inc-close aria-label="Close"><span data-icon="x"></span></button>
        </header>
        <div id="ams-inc-preview-body"></div>
    </div>
</dialog>
