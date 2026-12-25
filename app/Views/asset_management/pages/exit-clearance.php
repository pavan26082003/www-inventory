<?php
require_once __DIR__ . '/_helpers.php';
$isStaffRole = !empty($is_staff);
$role = $isStaffRole ? 'staff' : 'admin';
$headAction = $isStaffRole
    ? ''
    : '<div class="ams-head-actions"><button type="button" class="ams-btn ams-btn-primary" id="ams-exit-start"><span data-icon="user-round-plus"></span>Start Clearance</button></div>';

ams_page_header(
    'Asset custody',
    'Exit Clearance',
    $isStaffRole
        ? 'Submit each assigned asset individually and track when Asset Admin receives and clears it.'
        : 'Request employee handover, receive and unassign each asset, then close the completed clearance.',
    $headAction
);
?>
<div id="ams-ops-root" class="ams-exit-workspace" data-ams-ops-type="exit_clearance" data-ams-ops-role="<?= ams_safe($role) ?>">
    <?php if (!$isStaffRole): ?>
    <section class="ams-exit-kpis" aria-label="Exit clearance summary">
        <article class="ams-exit-kpi">
            <span class="ams-exit-kpi-icon"><span data-icon="users-round"></span></span>
            <div><small>Active clearances</small><strong id="ams-exit-kpi-active">0</strong></div>
        </article>
        <article class="ams-exit-kpi">
            <span class="ams-exit-kpi-icon warning"><span data-icon="package-open"></span></span>
            <div><small>Awaiting employee</small><strong id="ams-exit-kpi-submitted">0</strong></div>
        </article>
        <article class="ams-exit-kpi">
            <span class="ams-exit-kpi-icon info"><span data-icon="badge-check"></span></span>
            <div><small>Handover in progress</small><strong id="ams-exit-kpi-verification">0</strong></div>
        </article>
        <article class="ams-exit-kpi">
            <span class="ams-exit-kpi-icon success"><span data-icon="circle-check-big"></span></span>
            <div><small>Ready to close</small><strong id="ams-exit-kpi-completed">0</strong></div>
        </article>
    </section>
    <?php endif; ?>

    <nav class="ams-exit-tabs" role="tablist" aria-label="Exit Clearance views">
        <button type="button" class="ams-exit-tab active" role="tab" aria-selected="true" data-exit-queue="active"><span data-icon="inbox"></span>Active</button>
        <button type="button" class="ams-exit-tab" role="tab" aria-selected="false" data-exit-queue="history"><span data-icon="history"></span>History</button>
    </nav>

    <section class="ams-exit-panel">
        <div class="ams-exit-toolbar<?= $isStaffRole ? ' ams-exit-toolbar-staff' : '' ?>">
            <?php if (!$isStaffRole): ?>
            <label class="ams-search ams-exit-search">
                <span data-icon="search"></span>
                <input type="search" id="ams-exit-search" placeholder="Search employee or clearance reference" autocomplete="off">
            </label>
            <?php endif; ?>
            <select id="ams-exit-status" aria-label="Clearance status">
                <option value="">All active statuses</option>
                <option value="submitted">Awaiting Employee Submission</option>
                <option value="in_progress">Handover In Progress</option>
            </select>
            <button type="button" class="ams-btn ams-btn-secondary" id="ams-exit-refresh"><span data-icon="refresh-cw"></span>Refresh</button>
        </div>

        <div class="ams-exit-list-head" aria-hidden="true">
            <span><?= $isStaffRole ? 'Your clearance' : 'Employee' ?></span><span>Asset handover</span><span>Clearance status</span><span>Updated</span><span></span>
        </div>
        <div id="ams-exit-list" class="ams-exit-list" aria-live="polite"></div>
    </section>
</div>

<?php if (!$isStaffRole): ?>
<dialog class="ams-dialog ams-exit-dialog" id="ams-exit-start-dialog">
    <form method="dialog" id="ams-exit-start-form" novalidate>
        <header class="ams-exit-dialog-head">
            <div>
                <span class="ams-eyebrow">New clearance</span>
                <h2>Request Asset Submission</h2>
                <p>Select an employee. AMS will capture the employee’s current physical and digital assignments.</p>
            </div>
            <button type="button" class="ams-icon-btn" data-ams-exit-close="start" aria-label="Close"><span data-icon="x"></span></button>
        </header>
        <div class="ams-exit-dialog-body">
            <section class="ams-exit-form-section">
                <div class="ams-exit-section-title"><span>1</span><div><strong>Select employee</strong><small>Search the common ERP user directory.</small></div></div>
                <label class="ams-exit-field">
                    <span>Employee <b>*</b></span>
                    <div class="ams-exit-searchbox">
                        <span data-icon="search"></span>
                        <input type="search" id="ams-exit-employee-search" placeholder="Search by employee name or Grid ID" autocomplete="off">
                    </div>
                </label>
                <div id="ams-exit-employee-results" class="ams-exit-employee-results" hidden></div>
                <input type="hidden" id="ams-exit-employee-id">
                <input type="hidden" id="ams-exit-employee-name">
                <input type="hidden" id="ams-exit-employee-code">
                <div id="ams-exit-selected-employee" class="ams-exit-selected" hidden></div>
            </section>

            <section class="ams-exit-form-section">
                <div class="ams-exit-section-title"><span>2</span><div><strong>Review assigned assets</strong><small>Current assignments are refreshed again when Admin completes clearance.</small></div></div>
                <div id="ams-exit-asset-preview" class="ams-exit-asset-preview">
                    <div class="ams-exit-placeholder"><span data-icon="package-search"></span><p>Select an employee to load assigned assets.</p></div>
                </div>
            </section>

            <section class="ams-exit-form-section">
                <div class="ams-exit-section-title"><span>3</span><div><strong>Request details</strong><small>The employee will be asked to submit all company assets.</small></div></div>
                <div class="ams-exit-form-grid">
                    <label class="ams-exit-field"><span>Last working date</span><input type="date" id="ams-exit-last-working-date"></label>
                    <label class="ams-exit-field full"><span>Notes</span><textarea id="ams-exit-reason" rows="3" placeholder="Optional handover instructions or remarks"></textarea></label>
                </div>
            </section>
        </div>
        <footer class="ams-exit-dialog-foot">
            <button type="button" class="ams-btn ams-btn-secondary" data-ams-exit-close="start">Cancel</button>
            <button type="submit" class="ams-btn ams-btn-primary" id="ams-exit-start-submit"><span data-icon="send"></span>Request Asset Submission</button>
        </footer>
    </form>
</dialog>
<?php endif; ?>

<dialog class="ams-dialog ams-exit-dialog ams-exit-detail-dialog" id="ams-exit-detail-dialog">
    <div class="ams-exit-dialog-head">
        <div>
            <span class="ams-eyebrow">Asset Exit Clearance</span>
            <h2 id="ams-exit-detail-title">Clearance details</h2>
            <p id="ams-exit-detail-subtitle"></p>
        </div>
        <button type="button" class="ams-icon-btn" data-ams-exit-close="detail" aria-label="Close"><span data-icon="x"></span></button>
    </div>
    <div class="ams-exit-dialog-body" id="ams-exit-detail-body"></div>
    <footer class="ams-exit-dialog-foot" id="ams-exit-detail-foot">
        <button type="button" class="ams-btn ams-btn-secondary" data-ams-exit-close="detail">Close</button>
    </footer>
</dialog>
