<?php

/**
 * Talent Management - Onboarding
 * Candidate joining checklist workspace.
 * PHP 7.4 compatible view partial.
 */
?>
<section class="tmo-page" data-tmo-root
    data-endpoint="<?= site_url('hrms/admin/talent/onboarding') ?>"
    data-lookups-endpoint="<?= site_url('hrms/admin/talent/lookups') ?>"
    data-tasks-endpoint-base="<?= site_url('hrms/admin/talent/onboarding/tasks') ?>"
    data-task-update-endpoint="<?= site_url('hrms/admin/talent/onboarding/tasks/update') ?>"
    data-ready-endpoint="<?= site_url('hrms/admin/talent/onboarding/ready') ?>"
    data-cancel-endpoint="<?= site_url('hrms/admin/talent/onboarding/cancel') ?>"
    data-verify-efactor-endpoint="<?= site_url('hrms/admin/talent/onboarding/verify-efactor') ?>"
    data-convert-endpoint="<?= site_url('hrms/admin/talent/onboarding/convert-employee') ?>"
    data-documents-endpoint-base="<?= site_url('hrms/admin/talent/onboarding/documents') ?>"
    data-documents-upload-endpoint="<?= site_url('dms/api/documents/upload') ?>"
    data-documents-upload-version-base="<?= site_url('dms/api/documents/upload-version') ?>"
    data-dms-view-base="<?= site_url('dms/document/view') ?>"
    data-dms-download-base="<?= site_url('dms/document/download') ?>"
    data-dms-verify-base="<?= site_url('dms/api/documents/verify') ?>"
    data-dms-reject-base="<?= site_url('dms/api/documents/reject') ?>"
    data-document-types-endpoint="<?= site_url('dms/api/document-types') ?>"
    data-document-requirements-endpoint="<?= site_url('hrms/admin/talent/onboarding/document-requirements') ?>"
    data-document-requirements-save-endpoint="<?= site_url('hrms/admin/talent/onboarding/documents/requirements/save') ?>"
    data-document-requirements-delete-endpoint="<?= site_url('hrms/admin/talent/onboarding/documents/requirements/delete') ?>"
    data-task-requirements-endpoint="<?= site_url('hrms/admin/talent/onboarding/task-requirements') ?>"
    data-task-requirements-save-endpoint="<?= site_url('hrms/admin/talent/onboarding/task-requirements/save') ?>"
    data-task-requirements-delete-endpoint="<?= site_url('hrms/admin/talent/onboarding/task-requirements/delete') ?>"
    data-factor-document-types-endpoint="<?= site_url('hrms/admin/talent/onboarding/factor-assets/document-types') ?>"
    data-factor-documents-endpoint-base="<?= site_url('hrms/admin/talent/onboarding/factor-assets') ?>">

    <nav class="tmo-topnav" aria-label="Talent Management navigation">
        <a href="#talent-overview"><i data-lucide="layout-dashboard"></i> Overview</a>
        <a href="#talent-hiring-requests"><i data-lucide="send"></i> Hiring Requests</a>
        <a href="#talent-job-openings"><i data-lucide="briefcase-business"></i> Jobs</a>
        <a href="#talent-candidates"><i data-lucide="users"></i> Candidates</a>
        <a href="#talent-interviews"><i data-lucide="calendar-days"></i> Interviews</a>
        <a href="#talent-offers"><i data-lucide="file-check-2"></i> Offers</a>
        <a class="active" href="#talent-onboarding"><i data-lucide="user-plus"></i> Onboarding</a>
        <a href="#talent-public-forms"><i data-lucide="link"></i> Public Forms</a>
        <a href="#talent-exit-management"><i data-lucide="log-out"></i> Exit</a>
    </nav>

    <header class="tmo-header">
        <div class="tmo-title">
            <span class="tmo-title-icon"><i data-lucide="user-plus"></i></span>
            <div>
                <h1>Talent Onboarding</h1>
            </div>
        </div>
        <div class="tmo-header-actions">
            <button type="button" class="tmo-btn tmo-btn-soft" data-open-req-config><i data-lucide="file-cog"></i> Required Files Setup</button>
            <button type="button" class="tmo-btn tmo-btn-soft" data-open-task-config><i data-lucide="list-checks"></i> Checklist Setup</button>
            <button type="button" class="tmo-btn tmo-btn-soft" data-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
        </div>
    </header>

    <div class="tmo-summary" data-summary></div>

    <section class="tmo-toolbar">
        <div class="tmo-search">
            <span aria-hidden="true">⌕</span>
            <input type="search" placeholder="Search candidate, job, email..." data-search>
        </div>
        <select data-status-filter aria-label="Filter by onboarding status">
            <option value="">All statuses</option>
            <option value="not_started">Not started</option>
            <option value="in_progress">In progress</option>
            <option value="documents_pending">Documents pending</option>
            <option value="verification_pending">Verification pending</option>
            <option value="ready_to_join">Ready to convert</option>
            <option value="completed">Completed</option>
            <option value="cancelled">Cancelled</option>
        </select>
        <select data-type-filter aria-label="Filter by onboarding type">
            <option value="">All types</option>
            <option value="candidate_joining">Candidate joining</option>
            <option value="employee_verification">Employee verification</option>
            <option value="rehire">Rehire</option>
        </select>
    </section>

    <section class="tmo-content-card">
        <div class="tmo-section-head">
            <div>
                <h2>Joining Readiness Workspace</h2>
                <span data-count-label>Loading...</span>
            </div>
            <div class="tmo-view-note">Open a record to review tasks, documents, and joining readiness.</div>
        </div>
        <div class="tmo-list" data-list></div>
        <div class="tmo-empty" data-empty hidden>No onboarding records found for the selected filters.</div>
    </section>

    <aside class="tmo-drawer" data-drawer aria-hidden="true">
        <div class="tmo-drawer-panel">
            <div class="tmo-drawer-head">
                <div>
                    <span class="tmo-kicker">Onboarding details</span>
                    <h2 data-drawer-title>Candidate</h2>
                </div>
                <button type="button" class="tmo-icon-btn" data-close-drawer aria-label="Close drawer">×</button>
            </div>

            <div class="tmo-drawer-body">
                <div class="tmo-profile-card">
                    <div class="tmo-avatar" data-drawer-avatar>--</div>
                    <div>
                        <strong data-drawer-name>Candidate</strong>
                        <span data-drawer-meta>Job · Joining date</span>
                    </div>
                </div>

                <div class="tmo-progress-block">
                    <div class="tmo-progress-head">
                        <span>Checklist progress</span>
                        <strong data-drawer-progress-label>0%</strong>
                    </div>
                    <div class="tmo-progress-track"><span data-drawer-progress-bar></span></div>
                </div>

                <div class="tmo-info-grid">
                    <div><span>Status</span><strong data-drawer-status>--</strong></div>
                    <div><span>Type</span><strong data-drawer-type>--</strong></div>
                    <div><span>Joining date</span><strong data-drawer-joining>--</strong></div>
                    <div><span>Offer</span><strong data-drawer-offer>--</strong></div>
                    <div><span>Branch</span><strong data-drawer-branch>--</strong></div>
                    <div><span>Department</span><strong data-drawer-department>--</strong></div>
                </div>

                <div class="tmo-documents-block">
                    <div class="tmo-checklist-head">
                        <h3>Required documents</h3>
                        <span data-doc-count>Loading documents...</span>
                    </div>
                    <div class="tmo-doc-list" data-doc-list></div>
                    <input type="file" class="tmo-hidden-file" data-doc-file accept=".pdf,.jpg,.jpeg,.png" hidden>
                </div>

                <div class="tmo-factor-assets" data-factor-assets>
                    <div class="tmo-factor-head">
                        <div>
                            <span class="tmo-kicker">eFactor Personal Assets</span>
                            <h3>Personal documents mastered in eFactor</h3>
                            <p data-factor-assets-hint>Verify eFactor registration first to add Aadhaar, PAN, bank proof, and other personal documents.</p>
                        </div>
                        <span class="tmo-factor-lock" data-factor-assets-status><i data-lucide="lock-keyhole"></i> Locked</span>
                    </div>

                    <div class="tmo-factor-locked" data-factor-assets-locked>
                        <span><i data-lucide="lock-keyhole"></i></span>
                        <div>
                            <strong>Personal documents are locked</strong>
                            <p>Complete checklist readiness and verify the candidate’s eFactor account. After verification, HR can add document details and softcopy files here.</p>
                        </div>
                    </div>

                    <div class="tmo-factor-workspace" data-factor-assets-workspace hidden>
                        <form class="tmo-factor-form" data-factor-document-form enctype="multipart/form-data">
                            <div class="tmo-factor-form-grid">
                                <label>Document type
                                    <select name="document_type_code" data-factor-document-type required>
                                        <option value="">Loading document types...</option>
                                    </select>
                                </label>
                                <label>Issue country
                                    <input type="text" name="issue_country" value="IN" maxlength="3" placeholder="IN">
                                </label>
                            </div>
                            <div class="tmo-factor-dynamic" data-factor-document-fields></div>
                            <div class="tmo-factor-files" data-factor-document-files></div>
                            <div class="tmo-factor-actions">
                                <button type="submit" class="tmo-btn tmo-btn-primary" data-factor-document-save>Save Personal Document</button>
                            </div>
                        </form>
                        <div class="tmo-factor-saved">
                            <div class="tmo-checklist-head">
                                <h3>Saved personal documents</h3>
                                <span data-factor-document-count>No documents loaded</span>
                            </div>
                            <div class="tmo-factor-list" data-factor-document-list></div>
                        </div>
                    </div>
                </div>

                <div class="tmo-efactor-panel">
                    <div>
                        <span class="tmo-kicker">Final identity step</span>
                        <h3>eFactor registration & employee creation</h3>
                        <p data-efactor-hint>Complete the onboarding checklist first. Then ask the candidate to register in eFactor using the same email or mobile.</p>
                    </div>
                    <div class="tmo-efactor-grid">
                        <div><span>Candidate email</span><strong data-efactor-email>--</strong></div>
                        <div><span>Candidate mobile</span><strong data-efactor-mobile>--</strong></div>
                        <div><span>eFactor status</span><strong data-efactor-status>Pending checklist</strong></div>
                        <div><span>Employee conversion</span><strong data-conversion-status>Not created</strong></div>
                    </div>
                </div>

                <div class="tmo-checklist-head">
                    <h3>Checklist</h3>
                    <span data-task-count>Loading tasks...</span>
                </div>
                <div class="tmo-task-list" data-task-list></div>
            </div>

            <div class="tmo-drawer-actions">
                <button type="button" class="tmo-btn tmo-btn-soft" data-action="cancel">Cancel onboarding</button>
                <button type="button" class="tmo-btn tmo-btn-soft" data-action="ready">Mark checklist ready</button>
                <button type="button" class="tmo-btn tmo-btn-soft" data-action="verify-efactor">Verify eFactor</button>
                <button type="button" class="tmo-btn tmo-btn-primary" data-action="convert-employee">Create Employee</button>
            </div>
        </div>
    </aside>

    <div class="tmo-toast" data-toast hidden></div>

    <div class="tmo-modal" data-req-modal hidden>
        <div class="tmo-modal-panel" role="dialog" aria-label="Required files setup">
            <div class="tmo-modal-head">
                <div>
                    <h3>Required Files Setup</h3>
                    <p>Choose the files HR must collect for onboarding. No document is forced unless you configure it here.</p>
                </div>
                <button type="button" class="tmo-icon-btn" data-close-req-modal aria-label="Close">×</button>
            </div>
            <form class="tmo-modal-body" data-req-form>
                <label>Document type
                    <select name="document_type_id" data-req-type required></select>
                </label>
                <label>Required
                    <select name="is_required">
                        <option value="1">Required</option>
                        <option value="0">Optional</option>
                    </select>
                </label>
                <label>Employment type
                    <input type="text" name="employment_type" placeholder="full_time (optional)">
                </label>
                <label>Sort order
                    <input type="number" name="sort_order" value="0" min="0">
                </label>
                <button type="submit" class="tmo-btn tmo-btn-primary">Save requirement</button>
            </form>
            <div class="tmo-modal-list" data-req-list></div>
        </div>
    </div>

    <div class="tmo-modal" data-task-req-modal hidden>
        <div class="tmo-modal-panel" role="dialog" aria-label="Onboarding checklist setup">
            <div class="tmo-modal-head">
                <div>
                    <h3>Onboarding Checklist Setup</h3>
                    <p>Create custom HR checklist tasks. Only eFactor registration, verification, and employee creation stay locked.</p>
                </div>
                <button type="button" class="tmo-icon-btn" data-close-task-req-modal aria-label="Close">×</button>
            </div>
            <form class="tmo-modal-body" data-task-req-form>
                <label>Task title
                    <input type="text" name="task_title" required placeholder="Custom onboarding task">
                </label>
                <label>Task type
                    <select name="task_type">
                        <option value="document">Document</option>
                        <option value="verification">Verification</option>
                        <option value="salary">Salary</option>
                        <option value="shift">Shift</option>
                        <option value="asset">Asset</option>
                        <option value="training">Training</option>
                        <option value="account">Account</option>
                        <option value="general">General</option>
                    </select>
                </label>
                <label>Due days
                    <input type="number" name="default_due_days" value="0" min="0">
                </label>
                <label>Required
                    <select name="is_required">
                        <option value="1">Required</option>
                        <option value="0">Optional</option>
                    </select>
                </label>
                <label>Employment type
                    <input type="text" name="employment_type" placeholder="full_time (optional)">
                </label>
                <label>Sort order
                    <input type="number" name="sort_order" value="0" min="0">
                </label>
                <label>Help text
                    <textarea name="help_text" rows="2" placeholder="Optional instructions for HR"></textarea>
                </label>
                <button type="submit" class="tmo-btn tmo-btn-primary">Save task</button>
            </form>
            <div class="tmo-modal-list" data-task-req-list></div>
        </div>
    </div>
</section>

<style>
    .tmo-page {
        --tmo-gap: 14px;
        color: var(--ems-text);
    }

    .tmo-topnav {
        display: flex;
        align-items: center;
        gap: 7px;
        padding: 8px;
        margin-bottom: 18px;
        overflow-x: auto;
        border: 1px solid var(--ems-border-card);
        border-radius: var(--ems-radius-lg);
        background:
            radial-gradient(circle at 0 0, color-mix(in srgb, var(--ems-primary) 7%, transparent), transparent 32%),
            color-mix(in srgb, var(--ems-surface) 82%, var(--ems-surface-soft));
        box-shadow: var(--ems-shadow-card);
        scrollbar-width: thin;
    }

    .tmo-topnav::-webkit-scrollbar { height: 4px; }
    .tmo-topnav::-webkit-scrollbar-thumb { border-radius: 999px; background: var(--ems-border-card); }

    .tmo-topnav a {
        min-height: 36px;
        flex: 0 0 auto;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 0 12px;
        border-radius: var(--ems-radius-md);
        color: var(--ems-muted);
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
        transition: background .18s ease, color .18s ease, transform .18s ease;
    }

    .tmo-topnav a svg { width: 15px; height: 15px; stroke-width: 2.1; }

    .tmo-topnav a:hover {
        color: var(--ems-primary);
        background: var(--ems-primary-soft);
        transform: translateY(-1px);
    }

    .tmo-topnav a.active {
        color: var(--ems-primary);
        background: var(--ems-surface);
        box-shadow: var(--ems-shadow-card);
    }

    .tmo-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 20px;
        flex-wrap: wrap;
    }

    .tmo-title {
        min-width: 0;
        display: flex;
        align-items: center;
        gap: 13px;
    }

    .tmo-title-icon {
        width: 46px;
        height: 46px;
        flex: 0 0 46px;
        border-radius: var(--ems-radius-lg);
        display: grid;
        place-items: center;
        color: var(--ems-primary);
        background: color-mix(in srgb, var(--ems-primary) 12%, var(--ems-surface));
        border: 1px solid color-mix(in srgb, var(--ems-primary) 18%, var(--ems-border-card));
        box-shadow: var(--ems-shadow-card);
    }

    .tmo-title-icon svg { width: 21px; height: 21px; stroke-width: 2.1; }

    .tmo-kicker {
        display: inline-flex;
        color: var(--ems-primary);
        font-size: 11px;
        font-weight: 650;
        letter-spacing: .04em;
        text-transform: uppercase;
    }

    .tmo-header h1,
    .tmo-drawer-head h2 {
        margin: 0;
        color: var(--ems-text-deep);
        font-size: clamp(24px, 3vw, 32px);
        font-weight: 650;
        letter-spacing: -0.04em;
        line-height: 1;
    }

    .tmo-header-actions {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .tmo-btn {
        height: 40px;
        padding: 0 14px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        border-radius: var(--ems-radius-md);
        border: 1px solid var(--ems-border-control);
        font-size: 12.5px;
        font-weight: 650;
        transition: transform .16s ease, box-shadow .16s ease, background .16s ease;
    }

    .tmo-btn:hover {
        transform: translateY(-1px);
    }

    .tmo-btn:disabled {
        opacity: .55;
        cursor: not-allowed;
        transform: none;
    }

    .tmo-btn-soft {
        color: var(--ems-text);
        background: var(--ems-surface);
    }

    .tmo-btn-primary {
        color: var(--ems-surface);
        background: var(--ems-primary-gradient);
        border-color: transparent;
    }

    .tmo-btn-danger {
        color: var(--ems-red);
        background: rgba(239, 68, 68, .08);
        border-color: rgba(239, 68, 68, .18);
    }

    .tmo-summary {
        display: grid;
        grid-template-columns: repeat(5, minmax(150px, 1fr));
        gap: 14px;
        margin-bottom: 18px;
    }

    .tmo-summary-card {
        min-height: 104px;
        padding: 17px;
        display: flex;
        align-items: center;
        gap: 14px;
        border: 1px solid var(--tone-border, var(--ems-border-card));
        border-radius: var(--ems-radius-lg);
        background:
            radial-gradient(circle at 95% 12%, var(--tone-glow, transparent), transparent 34%),
            var(--tone-bg, var(--ems-surface));
        box-shadow: var(--ems-shadow-card);
        cursor: pointer;
        text-align: left;
        transition: transform .16s ease, box-shadow .16s ease, border-color .16s ease;
    }

    .tmo-summary-card:hover {
        box-shadow: var(--ems-shadow-card-hover);
        transform: translateY(-1px);
    }

    .tmo-summary-card.active {
        outline: 3px solid var(--tone-ring, var(--ems-primary-soft));
    }

    .tmo-summary-card .num {
        width: 48px;
        height: 48px;
        display: grid;
        place-items: center;
        border-radius: var(--ems-radius-lg);
        background: var(--tone-chip, var(--ems-primary-soft));
        color: var(--tone-color, var(--ems-primary));
        font-size: 20px;
        font-weight: 650;
    }

    .tmo-summary-card strong {
        display: block;
        color: var(--ems-text);
        font-size: 14px;
        font-weight: 650;
    }

    .tmo-summary-card span:last-child {
        display: block;
        margin-top: 4px;
        color: var(--ems-muted);
        font-size: 12px;
        font-weight: 550;
    }

    .tone-all {
        --tone-bg: rgba(14, 165, 216, .075);
        --tone-border: rgba(14, 165, 216, .18);
        --tone-chip: rgba(14, 165, 216, .13);
        --tone-color: var(--ems-blue);
        --tone-ring: rgba(14, 165, 216, .14);
        --tone-glow: rgba(14, 165, 216, .10);
    }

    .tone-progress {
        --tone-bg: rgba(0, 150, 108, .075);
        --tone-border: rgba(0, 150, 108, .18);
        --tone-chip: rgba(0, 150, 108, .13);
        --tone-color: var(--ems-primary);
        --tone-ring: rgba(0, 150, 108, .14);
        --tone-glow: rgba(0, 150, 108, .10);
    }

    .tone-docs {
        --tone-bg: rgba(245, 158, 11, .085);
        --tone-border: rgba(245, 158, 11, .2);
        --tone-chip: rgba(245, 158, 11, .14);
        --tone-color: var(--ems-orange);
        --tone-ring: rgba(245, 158, 11, .14);
        --tone-glow: rgba(245, 158, 11, .12);
    }

    .tone-ready {
        --tone-bg: rgba(124, 111, 246, .085);
        --tone-border: rgba(124, 111, 246, .2);
        --tone-chip: rgba(124, 111, 246, .15);
        --tone-color: var(--ems-purple);
        --tone-ring: rgba(124, 111, 246, .14);
        --tone-glow: rgba(124, 111, 246, .12);
    }

    .tone-done {
        --tone-bg: rgba(16, 185, 129, .085);
        --tone-border: rgba(16, 185, 129, .2);
        --tone-chip: rgba(16, 185, 129, .15);
        --tone-color: var(--ems-emerald);
        --tone-ring: rgba(16, 185, 129, .14);
        --tone-glow: rgba(16, 185, 129, .12);
    }

    .tmo-toolbar,
    .tmo-content-card {
        background: var(--ems-surface);
        border: 1px solid var(--ems-border-card);
        border-radius: var(--ems-radius-lg);
        box-shadow: var(--ems-shadow-card);
    }

    .tmo-toolbar {
        display: grid;
        grid-template-columns: 1fr 210px 210px;
        gap: 12px;
        padding: 14px;
        margin-bottom: 18px;
    }

    .tmo-search,
    .tmo-toolbar select {
        height: 42px;
        border: 1px solid var(--ems-border-control);
        border-radius: var(--ems-radius-md);
        background: var(--ems-control-bg);
        color: var(--ems-text);
    }

    .tmo-search {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 0 12px;
    }

    .tmo-search span {
        color: var(--ems-muted);
        font-weight: 650;
    }

    .tmo-search input {
        width: 100%;
        border: 0;
        outline: 0;
        background: transparent;
        color: var(--ems-text);
    }

    .tmo-toolbar select {
        padding: 0 12px;
    }

    .tmo-content-card {
        padding: 20px;
    }

    .tmo-section-head {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        align-items: flex-start;
        margin-bottom: 14px;
    }

    .tmo-section-head h2 {
        color: var(--ems-text);
        font-size: 17px;
        font-weight: 650;
        letter-spacing: -0.02em;
    }

    .tmo-section-head span,
    .tmo-view-note {
        color: var(--ems-muted);
        font-size: 12.5px;
        font-weight: 550;
    }

    .tmo-list {
        display: grid;
        gap: 12px;
    }

    .tmo-record {
        display: grid;
        grid-template-columns: minmax(240px, 1.5fr) minmax(170px, .9fr) minmax(170px, .9fr) 140px;
        gap: 16px;
        align-items: center;
        padding: 15px;
        border-radius: var(--ems-radius-md);
        border: 1px solid var(--ems-border-card);
        background:
            linear-gradient(180deg, var(--ems-surface), var(--ems-surface-soft));
        cursor: pointer;
        transition: border-color .16s ease, box-shadow .16s ease, transform .16s ease;
    }

    .tmo-record:hover {
        border-color: var(--ems-border-control-hover);
        box-shadow: var(--ems-shadow-card-hover);
        transform: translateY(-1px);
    }

    .tmo-main {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .tmo-avatar {
        width: 42px;
        height: 42px;
        display: grid;
        place-items: center;
        flex: 0 0 auto;
        border-radius: var(--ems-radius-lg);
        color: var(--ems-surface);
        background: var(--ems-primary-gradient);
        font-size: 13px;
        font-weight: 650;
    }

    .tmo-main strong {
        display: block;
        color: var(--ems-text);
        font-size: 14px;
        font-weight: 650;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .tmo-main span,
    .tmo-cell span {
        display: block;
        color: white;
        font-size: 12px;
        font-weight: 550;
        display: flex;
        justify-content: center;
    }

    .tmo-cell strong {
        display: block;
        margin-top: 3px;
        color: var(--ems-text);
        font-size: 13px;
        font-weight: 650;
    }

    .tmo-progress-inline {
        display: grid;
        gap: 5px;
    }

    .tmo-progress-track {
        height: 8px;
        overflow: hidden;
        border-radius: 999px;
        background: var(--ems-border-light);
    }

    .tmo-progress-track span {
        display: block;
        height: 100%;
        width: 0;
        border-radius: inherit;
        background: var(--ems-primary-gradient);
    }

    .tmo-status {
        justify-self: end;
        padding: 7px 10px;
        border-radius: 999px;
        background: var(--ems-primary-soft);
        color: var(--ems-primary);
        font-size: 11px;
        font-weight: 650;
        text-transform: capitalize;
    }

    .tmo-status.cancelled {
        background: rgba(239, 68, 68, .10);
        color: var(--ems-red);
    }

    .tmo-status.completed {
        background: rgba(16, 185, 129, .12);
        color: var(--ems-emerald);
    }

    .tmo-status.ready_to_join {
        background: rgba(124, 111, 246, .13);
        color: var(--ems-purple);
    }

    .tmo-status.documents_pending,
    .tmo-status.verification_pending {
        background: rgba(245, 158, 11, .13);
        color: var(--ems-orange);
    }

    .tmo-empty {
        padding: 34px;
        text-align: center;
        color: var(--ems-muted);
        font-weight: 650;
    }

    .tmo-drawer {
        position: fixed;
        inset: 0;
        z-index: 1400;
        display: none;
        background: var(--ems-backdrop-bg);
    }

    .tmo-drawer.open {
        display: block;
    }

    .tmo-drawer-panel {
        margin-left: auto;
        width: min(560px, 100%);
        height: 100%;
        display: flex;
        flex-direction: column;
        background: var(--ems-surface);
        border-left: 1px solid var(--ems-border-card);
        box-shadow: var(--ems-shadow-sidebar-mobile);
    }

    .tmo-drawer-head,
    .tmo-drawer-actions {
        padding: 20px;
        border-bottom: 1px solid var(--ems-border-light);
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        background: linear-gradient(180deg, var(--ems-surface), var(--ems-surface-soft));
    }

    .tmo-drawer-actions {
        border-top: 1px solid var(--ems-border-light);
        border-bottom: 0;
        justify-content: flex-end;
    }

    .tmo-drawer-body {
        flex: 1;
        overflow: auto;
        padding: 20px;
        display: grid;
        gap: 16px;
    }

    .tmo-icon-btn {
        width: 38px;
        height: 38px;
        display: grid;
        place-items: center;
        border-radius: var(--ems-radius-md);
        background: var(--ems-control-bg);
        color: var(--ems-text);
        border: 1px solid var(--ems-border-control);
        font-size: 24px;
        line-height: 1;
    }

    .tmo-profile-card,
    .tmo-progress-block,
    .tmo-info-grid>div,
    .tmo-task {
        border: 1px solid var(--ems-border-card);
        border-radius: var(--ems-radius-md);
        background: var(--ems-surface-soft);
    }

    .tmo-profile-card {
        padding: 14px;
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .tmo-profile-card strong {
        display: block;
        color: var(--ems-text);
        font-size: 15px;
        font-weight: 650;
    }

    .tmo-profile-card span {
        color: var(--ems-muted);
        font-size: 12px;
        font-weight: 550;
    }

    .tmo-progress-block {
        padding: 14px;
    }

    .tmo-progress-head {
        display: flex;
        justify-content: space-between;
        color: var(--ems-muted);
        font-size: 12px;
        font-weight: 650;
        margin-bottom: 8px;
    }

    .tmo-progress-head strong {
        color: var(--ems-text);
    }

    .tmo-info-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }

    .tmo-info-grid>div {
        padding: 12px;
    }

    .tmo-info-grid span {
        display: block;
        color: var(--ems-muted);
        font-size: 11px;
        font-weight: 650;
    }

    .tmo-info-grid strong {
        display: block;
        margin-top: 3px;
        color: var(--ems-text);
        font-size: 13px;
        font-weight: 650;
        text-transform: capitalize;
    }




    .tmo-factor-assets {
        display: grid;
        gap: 12px;
        padding: 14px;
        margin-top: 14px;
        border: 1px solid var(--ems-border-card);
        border-radius: var(--ems-radius-lg);
        background: var(--ems-surface);
        box-shadow: var(--ems-shadow-card);
    }

    .tmo-factor-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
    }

    .tmo-factor-head h3 {
        margin: 3px 0 4px;
        color: var(--ems-text);
        font-size: 14px;
        font-weight: 650;
    }

    .tmo-factor-head p,
    .tmo-factor-locked p {
        margin: 0;
        color: var(--ems-muted);
        font-size: 12px;
        line-height: 1.45;
    }

    .tmo-factor-lock {
        min-height: 26px;
        padding: 0 8px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border: 1px solid var(--ems-border-card);
        border-radius: 5px;
        background: var(--ems-surface-soft);
        color: var(--ems-muted);
        font-size: 11px;
        font-weight: 600;
        white-space: nowrap;
    }

    .tmo-factor-lock.unlocked {
        color: var(--ems-green);
        background: var(--ems-green-soft);
        border-color: transparent;
    }

    .tmo-factor-lock svg,
    .tmo-factor-locked svg {
        width: 14px;
        height: 14px;
    }

    .tmo-factor-locked {
        display: flex;
        gap: 12px;
        align-items: flex-start;
        padding: 12px;
        border: 1px dashed var(--ems-border-control);
        border-radius: var(--ems-radius-md);
        background: var(--ems-surface-soft);
    }

    .tmo-factor-locked>span {
        width: 34px;
        height: 34px;
        display: grid;
        place-items: center;
        border: 1px solid var(--ems-border-card);
        border-radius: var(--ems-radius-sm);
        background: var(--ems-surface);
        color: var(--ems-muted);
        flex: 0 0 auto;
    }

    .tmo-factor-locked strong {
        display: block;
        margin-bottom: 3px;
        color: var(--ems-text);
        font-size: 13px;
        font-weight: 650;
    }

    .tmo-factor-workspace {
        display: grid;
        gap: 12px;
    }

    .tmo-factor-form {
        display: grid;
        gap: 12px;
        padding: 12px;
        border: 1px solid var(--ems-border-card);
        border-radius: var(--ems-radius-md);
        background: var(--ems-surface-soft);
    }

    .tmo-factor-form-grid,
    .tmo-factor-dynamic {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }

    .tmo-factor-form label,
    .tmo-factor-file-slot {
        display: grid;
        gap: 6px;
        color: var(--ems-muted);
        font-size: 12px;
        font-weight: 600;
    }

    .tmo-factor-form input,
    .tmo-factor-form select,
    .tmo-factor-form textarea {
        width: 100%;
        min-height: 38px;
        border: 1px solid var(--ems-border-control);
        border-radius: var(--ems-radius-sm);
        background: var(--ems-control-bg);
        color: var(--ems-text);
        padding: 0 10px;
        font-size: 13px;
        font-weight: 500;
        outline: 0;
    }

    .tmo-factor-form textarea {
        min-height: 76px;
        padding: 9px 10px;
        resize: vertical;
    }

    .tmo-factor-form input:focus,
    .tmo-factor-form select:focus,
    .tmo-factor-form textarea:focus {
        border-color: var(--ems-border-focus);
        box-shadow: var(--ems-shadow-focus);
        background: var(--ems-surface);
    }

    .tmo-factor-field-wide,
    .tmo-factor-files,
    .tmo-factor-actions {
        grid-column: 1 / -1;
    }

    .tmo-factor-files {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }

    .tmo-factor-file-slot {
        padding: 10px;
        border: 1px dashed var(--ems-border-control);
        border-radius: var(--ems-radius-md);
        background: var(--ems-surface);
    }

    .tmo-factor-file-slot small {
        color: var(--ems-muted);
        font-size: 11px;
        font-weight: 500;
    }

    .tmo-factor-actions {
        display: flex;
        justify-content: flex-end;
    }

    .tmo-factor-saved {
        display: grid;
        gap: 10px;
    }

    .tmo-factor-list {
        display: grid;
        gap: 8px;
        max-height: 260px;
        overflow-y: auto;
        padding-right: 3px;
    }

    .tmo-factor-doc-row {
        display: grid;
        gap: 6px;
        padding: 10px;
        border: 1px solid var(--ems-border-card);
        border-radius: var(--ems-radius-md);
        background: var(--ems-surface);
    }

    .tmo-factor-doc-row strong {
        color: var(--ems-text);
        font-size: 13px;
        font-weight: 650;
    }

    .tmo-factor-doc-row small {
        color: var(--ems-muted);
        font-size: 11px;
        font-weight: 500;
        line-height: 1.45;
    }

    .tmo-factor-file-tags {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
    }

    .tmo-factor-file-tags span,
    .tmo-factor-doc-chip {
        display: inline-flex;
        align-items: center;
        min-height: 22px;
        padding: 0 7px;
        border-radius: 5px;
        background: var(--ems-primary-soft);
        color: var(--ems-primary);
        font-size: 11px;
        font-weight: 600;
    }

    @media (max-width: 720px) {
        .tmo-factor-form-grid,
        .tmo-factor-dynamic,
        .tmo-factor-files {
            grid-template-columns: 1fr;
        }
    }

    .tmo-efactor-panel {
        display: grid;
        gap: 12px;
        padding: 14px;
        margin-top: 14px;
        border: 1px solid var(--ems-border-card);
        border-radius: var(--ems-radius-lg);
        background: var(--ems-surface-soft);
    }

    .tmo-efactor-panel h3 {
        margin: 3px 0 4px;
        color: var(--ems-text);
        font-size: 14px;
        font-weight: 650;
    }

    .tmo-efactor-panel p {
        margin: 0;
        color: var(--ems-muted);
        font-size: 12px;
        line-height: 1.45;
    }

    .tmo-efactor-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }

    .tmo-efactor-grid div {
        min-width: 0;
        padding: 10px;
        border: 1px solid var(--ems-border-card);
        border-radius: var(--ems-radius-md);
        background: var(--ems-surface);
    }

    .tmo-efactor-grid span {
        display: block;
        margin-bottom: 4px;
        color: var(--ems-muted);
        font-size: 11px;
        font-weight: 600;
    }

    .tmo-efactor-grid strong {
        display: block;
        overflow: hidden;
        color: var(--ems-text);
        font-size: 12px;
        font-weight: 650;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .tmo-btn:disabled {
        cursor: not-allowed;
        opacity: .55;
        transform: none;
    }
    .tmo-checklist-head {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        align-items: baseline;
    }

    .tmo-checklist-head h3 {
        color: var(--ems-text);
        font-size: 16px;
        font-weight: 650;
    }

    .tmo-checklist-head span {
        color: var(--ems-muted);
        font-size: 12px;
        font-weight: 550;
    }

    .tmo-task-list {
        display: grid;
        gap: 9px;
    }

    .tmo-task {
        padding: 12px;
        display: grid;
        grid-template-columns: 1fr auto;
        gap: 12px;
        align-items: center;
    }

    .tmo-task strong {
        display: block;
        color: var(--ems-text);
        font-size: 13px;
        font-weight: 650;
    }

    .tmo-task span {
        display: block;
        color: var(--ems-muted);
        font-size: 11.5px;
        font-weight: 550;
        margin-top: 3px;
        text-transform: capitalize;
    }

    .tmo-task.completed {
        border-color: rgba(16, 185, 129, .22);
        background: rgba(16, 185, 129, .07);
    }

    .tmo-task .tmo-btn {
        height: 34px;
    }

    .tmo-toast {
        position: fixed;
        right: 24px;
        bottom: 24px;
        z-index: 2000;
        max-width: 360px;
        padding: 12px 14px;
        border-radius: var(--ems-radius-lg);
        background: var(--ems-text);
        color: var(--ems-surface);
        box-shadow: var(--ems-shadow-card-hover);
        font-size: 13px;
        font-weight: 650;
    }

    @media (max-width: 1180px) {
        .tmo-summary {
            grid-template-columns: repeat(3, minmax(150px, 1fr));
        }

        .tmo-record {
            grid-template-columns: 1fr 1fr;
        }

        .tmo-status {
            justify-self: start;
        }
    }

    @media (max-width: 820px) {
        .tmo-header {
            flex-direction: column;
        }

        .tmo-summary {
            grid-template-columns: 1fr 1fr;
        }

        .tmo-toolbar {
            grid-template-columns: 1fr;
        }

        .tmo-record {
            grid-template-columns: 1fr;
        }

        .tmo-section-head {
            flex-direction: column;
        }
    }

    @media (max-width: 560px) {
        .tmo-summary {
            grid-template-columns: 1fr;
        }

        .tmo-drawer-panel {
            width: 100%;
        }

        .tmo-info-grid {
            grid-template-columns: 1fr;
        }

        .tmo-drawer-actions {
            flex-direction: column-reverse;
        }

        .tmo-drawer-actions .tmo-btn {
            width: 100%;
        }
    }

    .tmo-documents-block {
        margin: 14px 0;
        padding: 12px;
        border: 1px solid var(--ems-border-card);
        border-radius: var(--ems-radius-md);
        background: color-mix(in srgb, var(--ems-surface) 90%, var(--ems-surface-soft));
    }

    .tmo-doc-list {
        display: grid;
        gap: 8px;
        margin-top: 8px;
    }

    .tmo-doc-row {
        display: grid;
        gap: 8px;
        padding: 10px;
        border: 1px solid var(--ems-border-card);
        border-radius: var(--ems-radius-sm);
        background: var(--ems-surface);
    }

    .tmo-doc-row strong {
        font-size: 13px;
    }

    .tmo-doc-meta {
        font-size: 11px;
        color: var(--ems-muted);
    }

    .tmo-doc-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }

    .tmo-hidden-file {
        display: none;
    }

    .tmo-modal {
        position: fixed;
        inset: 0;
        z-index: 1200;
        display: grid;
        place-items: center;
        background: color-mix(in srgb, var(--ems-text) 28%, transparent);
        padding: 16px;
    }

    .tmo-modal[hidden] {
        display: none;
    }

    .tmo-modal-panel {
        width: min(520px, 100%);
        max-height: 90vh;
        overflow: auto;
        border: 1px solid var(--ems-border-card);
        border-radius: var(--ems-radius-lg);
        background: var(--ems-surface);
        box-shadow: var(--ems-shadow-card);
        padding: 14px;
    }

    .tmo-modal-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 10px;
    }

    .tmo-modal-body {
        display: grid;
        gap: 8px;
        margin-bottom: 12px;
    }

    .tmo-modal-body label {
        display: grid;
        gap: 4px;
        font-size: 12px;
        color: var(--ems-muted);
    }

    .tmo-modal-body input,
    .tmo-modal-body select {
        min-height: 34px;
        border: 1px solid var(--ems-border-card);
        border-radius: var(--ems-radius-sm);
        background: var(--ems-control-bg, var(--ems-surface));
        color: var(--ems-text);
        padding: 0 8px;
    }

    .tmo-modal-list {
        display: grid;
        gap: 6px;
        font-size: 12px;
    }


    .tmo-modal-head h3 {
        margin: 0;
        color: var(--ems-text-deep);
        font-size: 15px;
        font-weight: 600;
        letter-spacing: -0.02em;
    }

    .tmo-modal-head p {
        margin: 4px 0 0;
        color: var(--ems-muted);
        font-size: 12px;
        font-weight: 500;
        line-height: 1.45;
    }

    .tmo-modal-body textarea {
        min-height: 62px;
        border: 1px solid var(--ems-border-card);
        border-radius: var(--ems-radius-sm);
        background: var(--ems-control-bg, var(--ems-surface));
        color: var(--ems-text);
        padding: 8px;
        resize: vertical;
    }

    .tmo-config-row {
        min-width: 0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 10px;
        border: 1px solid var(--ems-border-card);
        border-radius: var(--ems-radius-md);
        background: var(--ems-surface-soft);
    }

    .tmo-config-row.is-locked {
        background: color-mix(in srgb, var(--ems-primary) 7%, var(--ems-surface));
        border-color: color-mix(in srgb, var(--ems-primary) 18%, var(--ems-border-card));
    }

    .tmo-config-main {
        min-width: 0;
        display: grid;
        gap: 5px;
    }

    .tmo-config-main strong {
        color: var(--ems-text-deep);
        font-size: 13px;
        font-weight: 600;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .tmo-config-main small {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
        color: var(--ems-muted);
        font-size: 11px;
        font-weight: 500;
    }

    .tmo-mini-chip,
    .tmo-lock-note {
        min-height: 22px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 0 7px;
        border-radius: 5px;
        background: var(--ems-primary-soft);
        color: var(--ems-primary);
        font-size: 11px;
        font-weight: 600;
        white-space: nowrap;
    }

    .tmo-lock-note svg {
        width: 13px;
        height: 13px;
    }

    .tmo-config-actions {
        flex: 0 0 auto;
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 6px;
    }
</style>

<script>
    (function() {
        'use strict';

        var root = document.querySelector('[data-tmo-root]');
        if (!root) return;

        var state = {
            rows: [],
            tasks: [],
            documents: [],
            documentTypes: [],
            factorDocumentTypes: [],
            factorDocuments: [],
            activeStatus: '',
            search: '',
            type: '',
            current: null,
            pendingUpload: null
        };

        var endpoints = {
            list: root.getAttribute('data-endpoint'),
            tasksBase: root.getAttribute('data-tasks-endpoint-base'),
            taskUpdate: root.getAttribute('data-task-update-endpoint'),
            ready: root.getAttribute('data-ready-endpoint'),
            cancel: root.getAttribute('data-cancel-endpoint'),
            verifyEfactor: root.getAttribute('data-verify-efactor-endpoint'),
            convert: root.getAttribute('data-convert-endpoint'),
            documentsBase: root.getAttribute('data-documents-endpoint-base'),
            upload: root.getAttribute('data-documents-upload-endpoint'),
            uploadVersionBase: root.getAttribute('data-documents-upload-version-base'),
            dmsViewBase: root.getAttribute('data-dms-view-base'),
            dmsDownloadBase: root.getAttribute('data-dms-download-base'),
            dmsVerifyBase: root.getAttribute('data-dms-verify-base'),
            dmsRejectBase: root.getAttribute('data-dms-reject-base'),
            documentTypes: root.getAttribute('data-document-types-endpoint'),
            requirements: root.getAttribute('data-document-requirements-endpoint'),
            requirementsSave: root.getAttribute('data-document-requirements-save-endpoint'),
            requirementsDelete: root.getAttribute('data-document-requirements-delete-endpoint'),
            taskRequirements: root.getAttribute('data-task-requirements-endpoint'),
            taskRequirementsSave: root.getAttribute('data-task-requirements-save-endpoint'),
            taskRequirementsDelete: root.getAttribute('data-task-requirements-delete-endpoint'),
            factorDocumentTypes: root.getAttribute('data-factor-document-types-endpoint'),
            factorDocumentsBase: root.getAttribute('data-factor-documents-endpoint-base')
        };

        var els = {
            summary: root.querySelector('[data-summary]'),
            list: root.querySelector('[data-list]'),
            empty: root.querySelector('[data-empty]'),
            countLabel: root.querySelector('[data-count-label]'),
            search: root.querySelector('[data-search]'),
            statusFilter: root.querySelector('[data-status-filter]'),
            typeFilter: root.querySelector('[data-type-filter]'),
            drawer: root.querySelector('[data-drawer]'),
            closeDrawer: root.querySelector('[data-close-drawer]'),
            toast: root.querySelector('[data-toast]'),
            docList: root.querySelector('[data-doc-list]'),
            docCount: root.querySelector('[data-doc-count]'),
            docFile: root.querySelector('[data-doc-file]'),
            reqModal: root.querySelector('[data-req-modal]'),
            reqForm: root.querySelector('[data-req-form]'),
            reqList: root.querySelector('[data-req-list]'),
            reqType: root.querySelector('[data-req-type]'),
            taskReqModal: root.querySelector('[data-task-req-modal]'),
            taskReqForm: root.querySelector('[data-task-req-form]'),
            taskReqList: root.querySelector('[data-task-req-list]'),
            factorAssets: root.querySelector('[data-factor-assets]'),
            factorAssetsStatus: root.querySelector('[data-factor-assets-status]'),
            factorAssetsHint: root.querySelector('[data-factor-assets-hint]'),
            factorAssetsLocked: root.querySelector('[data-factor-assets-locked]'),
            factorAssetsWorkspace: root.querySelector('[data-factor-assets-workspace]'),
            factorDocumentForm: root.querySelector('[data-factor-document-form]'),
            factorDocumentType: root.querySelector('[data-factor-document-type]'),
            factorDocumentFields: root.querySelector('[data-factor-document-fields]'),
            factorDocumentFiles: root.querySelector('[data-factor-document-files]'),
            factorDocumentList: root.querySelector('[data-factor-document-list]'),
            factorDocumentCount: root.querySelector('[data-factor-document-count]')
        };

        function esc(value) {
            return String(value == null ? '' : value).replace(/[&<>"]/g, function(ch) {
                return {
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;'
                } [ch];
            });
        }

        function num(value) {
            var n = parseInt(value, 10);
            return isNaN(n) ? 0 : n;
        }

        function statusLabel(value) {
            var map = {
                not_started: 'Not started',
                in_progress: 'In progress',
                documents_pending: 'Documents pending',
                verification_pending: 'eFactor verification pending',
                ready_to_join: 'Checklist ready',
                completed: 'Completed',
                cancelled: 'Cancelled',
                candidate_joining: 'Candidate joining',
                employee_verification: 'Employee verification',
                rehire: 'Rehire',
                document: 'Document',
                verification: 'Verification',
                asset: 'Asset',
                account: 'Account',
                training: 'Training',
                salary: 'Salary',
                shift: 'Shift',
                other: 'Other',
                pending: 'Pending',
                verified: 'Verified',
                rejected: 'Rejected',
                missing: 'Missing',
                active: 'Active',
                skipped: 'Skipped'
            };
            return map[String(value || 'not_started')] || String(value || 'not_started').replace(/_/g, ' ');
        }

        function initials(name) {
            var parts = String(name || 'NA').trim().split(/\s+/).filter(Boolean);
            return ((parts[0] || 'N').charAt(0) + (parts[1] || parts[0] || 'A').charAt(0)).toUpperCase();
        }

        function progress(row) {
            var total = num(row.total_tasks);
            var completed = num(row.completed_tasks);
            if (!total) return 0;
            return Math.round((completed / total) * 100);
        }

        function nonAccountChecklistReady() {
            if (!state.tasks.length) return false;
            return state.tasks.filter(function(task) {
                return String(task.task_type || '') !== 'account' && ['completed', 'skipped'].indexOf(String(task.status || '')) < 0;
            }).length === 0;
        }

        function isConverted(row) {
            return num(row && (row.converted_user_id || row.user_id)) > 0 || String(row && row.onboarding_status) === 'completed';
        }

        function isEfactorVerified(row) {
            return num(row && row.main_user_id) > 0;
        }

        function factorUserId(row) {
            return num(row && (row.main_user_id || row.factor_user_id || row.external_user_id));
        }

        function refreshIcons(scope) {
            if (window.lucide && typeof window.lucide.createIcons === 'function') {
                window.lucide.createIcons({
                    attrs: {
                        'stroke-width': 2
                    }
                });
            }
        }

        function toast(message) {
            if (!els.toast) return;
            els.toast.textContent = message;
            els.toast.hidden = false;
            clearTimeout(els.toastTimer);
            els.toastTimer = setTimeout(function() {
                els.toast.hidden = true;
            }, 2600);
        }

        function fetchJson(url) {
            return fetch(url, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin'
                })
                .then(parseJson);
        }

        function postJson(url, data) {
            return fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(data || {})
            }).then(parseJson);
        }

        function postForm(url, formData) {
            return fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            }).then(parseJson);
        }

        function parseJson(res) {
            return res.text().then(function(text) {
                var json = {};
                try {
                    json = text ? JSON.parse(text) : {};
                } catch (e) {}
                if (!res.ok || json.success === false) {
                    throw new Error(json.message || 'Request failed.');
                }
                return json;
            });
        }

        function loadAll() {
            return fetchJson(endpoints.list)
                .then(function(payload) {
                    state.rows = (payload.data && payload.data.rows) || [];
                    render();
                    return state.rows;
                })
                .catch(function(err) {
                    toast(err.message || 'Unable to load onboarding.');
                    return [];
                });
        }

        function summaryCounts() {
            var rows = state.rows;
            return {
                all: rows.length,
                in_progress: rows.filter(function(r) {
                    return ['not_started', 'in_progress'].indexOf(String(r.onboarding_status)) >= 0;
                }).length,
                docs: rows.filter(function(r) {
                    return ['documents_pending', 'verification_pending'].indexOf(String(r.onboarding_status)) >= 0;
                }).length,
                ready: rows.filter(function(r) {
                    return String(r.onboarding_status) === 'ready_to_join';
                }).length,
                completed: rows.filter(function(r) {
                    return String(r.onboarding_status) === 'completed';
                }).length
            };
        }

        function renderSummary() {
            var c = summaryCounts();
            var cards = [{
                    key: '',
                    count: c.all,
                    title: 'All records',
                    sub: 'Complete joining queue',
                    tone: 'tone-all'
                },
                {
                    key: 'in_progress',
                    count: c.in_progress,
                    title: 'In progress',
                    sub: 'Checklist in motion',
                    tone: 'tone-progress'
                },
                {
                    key: 'documents_pending',
                    count: c.docs,
                    title: 'Documents due',
                    sub: 'Forms or proofs pending',
                    tone: 'tone-docs'
                },
                {
                    key: 'ready_to_join',
                    count: c.ready,
                    title: 'Ready to convert',
                    sub: 'Final HR review needed',
                    tone: 'tone-ready'
                },
                {
                    key: 'completed',
                    count: c.completed,
                    title: 'Completed',
                    sub: 'Onboarding closed',
                    tone: 'tone-done'
                }
            ];
            els.summary.innerHTML = cards.map(function(card) {
                var active = state.activeStatus === card.key || (card.key === '' && state.activeStatus === '');
                return '<button type="button" class="tmo-summary-card ' + card.tone + (active ? ' active' : '') + '" data-summary-filter="' + esc(card.key) + '">' +
                    '<span class="num">' + num(card.count) + '</span>' +
                    '<span><strong>' + esc(card.title) + '</strong><span>' + esc(card.sub) + '</span></span>' +
                    '</button>';
            }).join('');
        }

        function filteredRows() {
            var q = state.search.toLowerCase();
            return state.rows.filter(function(row) {
                var status = String(row.onboarding_status || '');
                var type = String(row.onboarding_type || '');
                var text = [row.candidate_name, row.candidate_email, row.employee_name, row.job_title, row.designation_name].join(' ').toLowerCase();
                if (state.activeStatus === 'in_progress') {
                    if (['not_started', 'in_progress'].indexOf(status) < 0) return false;
                } else if (state.activeStatus === 'documents_pending') {
                    if (['documents_pending', 'verification_pending'].indexOf(status) < 0) return false;
                } else if (state.activeStatus && status !== state.activeStatus) {
                    return false;
                }
                if (state.type && type !== state.type) return false;
                if (q && text.indexOf(q) === -1) return false;
                return true;
            });
        }

        function renderList() {
            var rows = filteredRows();
            els.countLabel.textContent = rows.length + ' record' + (rows.length === 1 ? '' : 's');
            els.empty.hidden = rows.length > 0;
            els.list.innerHTML = rows.map(function(row) {
                var name = row.candidate_name || row.employee_name || 'Onboarding record';
                var pct = progress(row);
                return '<button type="button" class="tmo-record" data-open="' + num(row.id) + '">' +
                    '<span class="tmo-main"><span class="tmo-avatar">' + esc(initials(name)) + '</span><span><strong>' + esc(name) + '</strong><span>' + esc(row.candidate_email || row.job_title || 'Candidate joining') + '</span></span></span>' +
                    '<span class="tmo-cell"><span>Role / Position</span><strong>' + esc(row.job_title || row.designation_name || 'Not assigned') + '</strong></span>' +
                    '<span class="tmo-cell tmo-progress-inline"><span>Progress · ' + pct + '%</span><span class="tmo-progress-track"><span style="width:' + pct + '%"></span></span></span>' +
                    '<span class="tmo-status ' + esc(row.onboarding_status || '') + '">' + esc(statusLabel(row.onboarding_status)) + '</span>' +
                    '</button>';
            }).join('');
        }

        function render() {
            renderSummary();
            renderList();
        }

        function openDrawer(id) {
            var row = state.rows.find(function(item) {
                return num(item.id) === id;
            });
            if (!row) return;
            state.current = row;
            state.tasks = [];

            var name = row.candidate_name || row.employee_name || 'Onboarding record';
            root.querySelector('[data-drawer-title]').textContent = name;
            root.querySelector('[data-drawer-avatar]').textContent = initials(name);
            root.querySelector('[data-drawer-name]').textContent = name;
            root.querySelector('[data-drawer-meta]').textContent = (row.job_title || row.designation_name || 'Joining process') + ' · ' + (row.candidate_email || '');
            root.querySelector('[data-drawer-status]').textContent = statusLabel(row.onboarding_status);
            root.querySelector('[data-drawer-type]').textContent = statusLabel(row.onboarding_type);
            root.querySelector('[data-drawer-joining]').textContent = row.joining_date || 'Not set';
            root.querySelector('[data-drawer-offer]').textContent = row.offer_id ? ('Offer #' + row.offer_id) : 'Not linked';
            root.querySelector('[data-drawer-branch]').textContent = row.branch_name || 'Not assigned';
            root.querySelector('[data-drawer-department]').textContent = row.department_name || 'Not assigned';
            renderEfactorPanel(row);
            renderDrawerProgress(row);
            renderTasksLoading();
            renderDocumentsLoading();
            renderFactorAssetsPanel(row);

            els.drawer.classList.add('open');
            els.drawer.setAttribute('aria-hidden', 'false');

            fetchJson(endpoints.tasksBase.replace(/\/+$/, '') + '/' + num(row.id))
                .then(function(payload) {
                    state.tasks = (payload.data && payload.data.rows) || [];
                    renderTasks();
                })
                .catch(function(err) {
                    toast(err.message || 'Unable to load tasks.');
                });

            loadDocuments(num(row.id));
        }

        function closeDrawer() {
            if (document.activeElement && els.drawer.contains(document.activeElement)) {
                document.activeElement.blur();
            }
            els.drawer.classList.remove('open');
            els.drawer.setAttribute('aria-hidden', 'true');
            state.current = null;
            state.tasks = [];
            state.documents = [];
            state.factorDocuments = [];
        }

        function renderDocumentsLoading() {
            if (!els.docCount || !els.docList) return;
            els.docCount.textContent = 'Loading documents...';
            els.docList.innerHTML = '<div class="tmo-empty">Loading required documents...</div>';
        }

        function loadDocuments(onboardingId) {
            if (!endpoints.documentsBase) return Promise.resolve();
            return fetchJson(endpoints.documentsBase.replace(/\/+$/, '') + '/' + onboardingId)
                .then(function(payload) {
                    state.documents = (payload.data && payload.data.rows) || [];
                    renderDocuments();
                })
                .catch(function(err) {
                    if (els.docList) els.docList.innerHTML = '<div class="tmo-empty">' + esc(err.message || 'Unable to load documents.') + '</div>';
                });
        }

        function renderDocuments() {
            if (!els.docCount || !els.docList) return;
            var rows = state.documents || [];
            var submitted = rows.filter(function(row) {
                return String(row.requirement_status) === 'submitted' || num(row.dms_document_id) > 0;
            }).length;
            els.docCount.textContent = submitted + ' of ' + rows.length + ' submitted';
            els.docList.innerHTML = rows.map(function(row) {
                var doc = row.document || {};
                var version = row.version || {};
                var docId = num(row.dms_document_id || doc.id);
                var required = num(row.is_required) ? 'Required' : 'Optional';
                var fileName = version.file_original_name || doc.title || 'No file uploaded';
                var actions = '';
                if (docId > 0) {
                    actions += '<a class="tmo-btn tmo-btn-soft" href="' + esc(endpoints.dmsViewBase + '/' + docId) + '" target="_blank" rel="noopener">View</a>';
                    actions += '<a class="tmo-btn tmo-btn-soft" href="' + esc(endpoints.dmsDownloadBase + '/' + docId) + '">Download</a>';
                    actions += '<button type="button" class="tmo-btn tmo-btn-soft" data-doc-reupload="' + num(row.id) + '" data-doc-id="' + docId + '">Re-upload</button>';
                    actions += '<button type="button" class="tmo-btn tmo-btn-soft" data-doc-verify="' + num(row.id) + '" data-doc-id="' + docId + '">Verify</button>';
                    actions += '<button type="button" class="tmo-btn tmo-btn-soft" data-doc-reject="' + num(row.id) + '" data-doc-id="' + docId + '">Reject</button>';
                } else {
                    actions += '<button type="button" class="tmo-btn tmo-btn-primary" data-doc-upload="' + num(row.id) + '" data-type-id="' + num(row.document_type_id) + '">Upload</button>';
                }
                return '<div class="tmo-doc-row">' +
                    '<div><strong>' + esc(row.document_name || 'Document') + '</strong> · ' + esc(required) + '</div>' +
                    '<div class="tmo-doc-meta">Submission: ' + esc(statusLabel(row.requirement_status || 'missing')) + ' · Verification: ' + esc(statusLabel(row.verification_status || 'pending')) + '</div>' +
                    '<div class="tmo-doc-meta">File: ' + esc(fileName) + '</div>' +
                    '<div class="tmo-doc-actions">' + actions + '</div>' +
                    '</div>';
            }).join('') || '<div class="tmo-empty">No document checklist configured.</div>';
        }

        function triggerDocumentUpload(checklistId, documentTypeId, existingDocId) {
            state.pendingUpload = {
                checklist_id: checklistId,
                document_type_id: documentTypeId,
                document_id: existingDocId || 0
            };
            if (els.docFile) els.docFile.click();
        }

        function uploadSelectedDocument(file) {
            var pending = state.pendingUpload;
            if (!pending || !file || !state.current) return;
            var form = new FormData();
            form.append('file', file);
            form.append('source_module', 'hrms');
            form.append('linked_module', 'hrms');
            form.append('reference_type', 'onboarding');
            form.append('reference_id', num(state.current.id));
            form.append('relation_type', 'onboarding_required_document');
            form.append('document_type_id', pending.document_type_id);
            form.append('checklist_id', pending.checklist_id);
            form.append('onboarding_id', num(state.current.id));
            form.append('candidate_id', num(state.current.candidate_id));
            form.append('title', 'Onboarding document');

            var url = endpoints.upload;
            if (pending.document_id > 0) {
                url = endpoints.uploadVersionBase.replace(/\/+$/, '') + '/' + pending.document_id;
                form.append('checklist_id', pending.checklist_id);
            }

            postForm(url, form)
                .then(function() {
                    toast('Document uploaded.');
                    state.pendingUpload = null;
                    if (els.docFile) els.docFile.value = '';
                    loadDocuments(num(state.current.id));
                })
                .catch(function(err) {
                    toast(err.message || 'Unable to upload document.');
                });
        }

        function verifyDocument(checklistId, documentId) {
            var form = new FormData();
            form.append('checklist_id', checklistId);
            postForm(endpoints.dmsVerifyBase.replace(/\/+$/, '') + '/' + documentId, form)
                .then(function() {
                    toast('Document verified.');
                    if (state.current) loadDocuments(num(state.current.id));
                })
                .catch(function(err) {
                    toast(err.message || 'Unable to verify document.');
                });
        }

        function rejectDocument(checklistId, documentId) {
            var reason = prompt('Rejection reason');
            if (!reason) return;
            var form = new FormData();
            form.append('checklist_id', checklistId);
            form.append('rejected_reason', reason);
            postForm(endpoints.dmsRejectBase.replace(/\/+$/, '') + '/' + documentId, form)
                .then(function() {
                    toast('Document rejected.');
                    if (state.current) loadDocuments(num(state.current.id));
                })
                .catch(function(err) {
                    toast(err.message || 'Unable to reject document.');
                });
        }

        function loadDocumentTypes() {
            if (!endpoints.documentTypes) return Promise.resolve([]);
            return fetchJson(endpoints.documentTypes + '?module_key=hrms')
                .then(function(payload) {
                    state.documentTypes = (payload.data && payload.data.rows) || [];
                    return state.documentTypes;
                });
        }

        function openRequirementsModal() {
            if (!els.reqModal) return;
            els.reqModal.hidden = false;
            loadDocumentTypes().then(function() {
                if (els.reqType) {
                    els.reqType.innerHTML = state.documentTypes.map(function(type) {
                        return '<option value="' + num(type.id) + '">' + esc(type.document_name || type.document_code) + '</option>';
                    }).join('');
                }
                return fetchJson(endpoints.requirements + '?is_active=1');
            }).then(function(payload) {
                var rows = (payload.data && payload.data.rows) || [];
                if (els.reqList) {
                    els.reqList.innerHTML = rows.map(function(row) {
                        var deleteBtn = num(row.id) > 0
                            ? '<button type="button" class="tmo-btn tmo-btn-soft" data-delete-doc-req="' + num(row.id) + '">Delete</button>'
                            : '';
                        return '<article class="tmo-config-row">'
                            + '<div class="tmo-config-main"><strong>' + esc(row.document_name || ('Type #' + row.document_type_id)) + '</strong>'
                            + '<small><span class="tmo-mini-chip">' + (num(row.is_required) ? 'Required' : 'Optional') + '</span><span>Sort ' + num(row.sort_order) + '</span></small></div>'
                            + '<div class="tmo-config-actions">' + deleteBtn + '</div>'
                            + '</article>';
                    }).join('') || '<div class="tmo-empty">No required files configured yet. Add the files HR should collect for this brand.</div>';
                }
            }).catch(function(err) {
                toast(err.message || 'Unable to load requirements.');
            });
        }

        function closeRequirementsModal() {
            if (els.reqModal) els.reqModal.hidden = true;
        }

        function saveRequirement(event) {
            event.preventDefault();
            if (!els.reqForm) return;
            var fd = new FormData(els.reqForm);
            var payload = {};
            fd.forEach(function(value, key) {
                payload[key] = value;
            });
            postJson(endpoints.requirementsSave, payload)
                .then(function() {
                    toast('Required file saved.');
                    els.reqForm.reset();
                    openRequirementsModal();
                })
                .catch(function(err) {
                    toast(err.message || 'Unable to save required file.');
                });
        }

        function deleteDocumentRequirement(id) {
            if (!id || !confirm('Delete this required file from the onboarding setup?')) return;
            postJson(endpoints.requirementsDelete, { id: id })
                .then(function() {
                    toast('Required file deleted.');
                    openRequirementsModal();
                })
                .catch(function(err) {
                    toast(err.message || 'Unable to delete required file.');
                });
        }

        function openTaskRequirementsModal() {
            if (!els.taskReqModal) return;
            els.taskReqModal.hidden = false;
            fetchJson(endpoints.taskRequirements + '?is_active=1')
                .then(function(payload) {
                    var rows = (payload.data && payload.data.rows) || [];
                    if (els.taskReqList) {
                        els.taskReqList.innerHTML = rows.map(function(row) {
                            var locked = ['efactor_register', 'efactor_verify', 'create_employee'].indexOf(String(row.task_key || '')) >= 0;
                            var badge = locked ? 'Locked workflow' : 'Custom';
                            var deleteBtn = (!locked && num(row.id) > 0)
                                ? '<button type="button" class="tmo-btn tmo-btn-soft" data-delete-task-req="' + num(row.id) + '">Delete</button>'
                                : '';
                            return '<article class="tmo-config-row ' + (locked ? 'is-locked' : '') + '">'
                                + '<div class="tmo-config-main"><strong>' + esc(row.task_title) + '</strong>'
                                + '<small><span class="tmo-mini-chip">' + esc(badge) + '</span><span>' + esc(row.task_type) + '</span><span>' + (num(row.is_required) ? 'Required' : 'Optional') + '</span><span>Due +' + num(row.default_due_days) + 'd</span><span>Sort ' + num(row.sort_order) + '</span></small></div>'
                                + '<div class="tmo-config-actions">' + (locked ? '<span class="tmo-lock-note"><i data-lucide="lock-keyhole"></i> Locked</span>' : deleteBtn) + '</div>'
                                + '</article>';
                        }).join('') || '<div class="tmo-empty">No custom checklist tasks configured yet. The locked eFactor workflow will still be created automatically.</div>';
                    }
                })
                .catch(function(err) {
                    toast(err.message || 'Unable to load checklist template.');
                });
        }

        function closeTaskRequirementsModal() {
            if (els.taskReqModal) els.taskReqModal.hidden = true;
        }

        function saveTaskRequirement(event) {
            event.preventDefault();
            if (!els.taskReqForm) return;
            var fd = new FormData(els.taskReqForm);
            var payload = {};
            fd.forEach(function(value, key) {
                payload[key] = value;
            });
            postJson(endpoints.taskRequirementsSave, payload)
                .then(function() {
                    toast('Checklist task saved.');
                    els.taskReqForm.reset();
                    openTaskRequirementsModal();
                })
                .catch(function(err) {
                    toast(err.message || 'Unable to save checklist task.');
                });
        }

        function deleteTaskRequirement(id) {
            if (!id || !confirm('Delete this custom checklist task?')) return;
            postJson(endpoints.taskRequirementsDelete, { id: id })
                .then(function() {
                    toast('Checklist task deleted.');
                    openTaskRequirementsModal();
                })
                .catch(function(err) {
                    toast(err.message || 'Unable to delete checklist task.');
                });
        }

        function renderDrawerProgress(row) {
            var pct = progress(row);
            root.querySelector('[data-drawer-progress-label]').textContent = pct + '%';
            root.querySelector('[data-drawer-progress-bar]').style.width = pct + '%';
        }

        function renderTasksLoading() {
            root.querySelector('[data-task-count]').textContent = 'Loading tasks...';
            root.querySelector('[data-task-list]').innerHTML = '<div class="tmo-empty">Loading checklist...</div>';
        }

        function renderTasks() {
            var completed = state.tasks.filter(function(task) {
                return String(task.status) === 'completed';
            }).length;
            root.querySelector('[data-task-count]').textContent = completed + ' of ' + state.tasks.length + ' completed';
            root.querySelector('[data-task-list]').innerHTML = state.tasks.map(function(task) {
                var done = String(task.status) === 'completed';
                return '<div class="tmo-task ' + (done ? 'completed' : '') + '">' +
                    '<span><strong>' + esc(task.task_title) + '</strong><span>' + esc(statusLabel(task.task_type)) + ' · ' + esc(statusLabel(task.status)) + (task.due_date ? ' · Due ' + esc(task.due_date) : '') + '</span></span>' +
                    '<button type="button" class="tmo-btn ' + (done ? 'tmo-btn-soft' : 'tmo-btn-primary') + '" data-task-toggle="' + num(task.id) + '" data-next-status="' + (done ? 'pending' : 'completed') + '">' + (done ? 'Mark pending' : 'Complete') + '</button>' +
                    '</div>';
            }).join('') || '<div class="tmo-empty">No checklist tasks found.</div>';
            renderEfactorPanel(state.current);
        }

        function renderEfactorPanel(row) {
            row = row || {};
            var ready = nonAccountChecklistReady();
            var verified = isEfactorVerified(row);
            var converted = isConverted(row);
            root.querySelector('[data-efactor-email]').textContent = row.candidate_email || '--';
            root.querySelector('[data-efactor-mobile]').textContent = row.candidate_mobile || '--';
            root.querySelector('[data-efactor-status]').textContent = verified ? ('Verified #' + num(row.main_user_id)) : (ready ? 'Ready to verify' : 'Pending checklist');
            root.querySelector('[data-conversion-status]').textContent = converted ? ('Employee #' + num(row.converted_user_id || row.user_id)) : (verified ? 'Ready to create employee' : 'Not created');
            var hint = 'Complete onboarding documents, payroll, shift, asset and orientation tasks first.';
            if (ready && !verified) hint = 'Ask the candidate to register in eFactor using this same email/mobile, then verify registration.';
            if (verified && !converted) hint = 'eFactor is verified. Create the employee to sync HRMS and ERP access.';
            if (converted) hint = 'Employee creation is complete. This onboarding record is closed.';
            root.querySelector('[data-efactor-hint]').textContent = hint;
            var verifyBtn = root.querySelector('[data-action="verify-efactor"]');
            var convertBtn = root.querySelector('[data-action="convert-employee"]');
            if (verifyBtn) verifyBtn.disabled = !ready || converted;
            if (convertBtn) convertBtn.disabled = !ready || !verified || converted;
        }

        function factorSchemaFor(type, kind) {
            if (!type) return [];
            var value = kind === 'files' ? type.file_schema : type.field_schema;
            if (Array.isArray(value)) return value;
            if (value && Array.isArray(value[kind])) return value[kind];
            return [];
        }

        function fallbackFactorFields(code) {
            code = String(code || '').toLowerCase();
            var common = [{ key: 'notes', label: 'Notes', type: 'textarea', required: false }];
            var schemas = {
                aadhaar: [
                    { key: 'aadhaar_number', label: 'Aadhaar Number', type: 'text', required: true },
                    { key: 'name_on_aadhaar', label: 'Name on Aadhaar', type: 'text', required: true },
                    { key: 'dob', label: 'Date of Birth', type: 'date', required: false },
                    { key: 'gender', label: 'Gender', type: 'select', required: false, options: ['Male', 'Female', 'Other'] },
                    { key: 'address', label: 'Address on Aadhaar', type: 'textarea', required: true },
                    { key: 'pincode', label: 'PIN Code', type: 'text', required: false }
                ],
                pan: [
                    { key: 'pan_number', label: 'PAN Number', type: 'text', required: true },
                    { key: 'name_on_pan', label: 'Name on PAN', type: 'text', required: true },
                    { key: 'father_name', label: "Father's Name", type: 'text', required: false },
                    { key: 'dob', label: 'Date of Birth', type: 'date', required: false }
                ],
                passport: [
                    { key: 'passport_number', label: 'Passport Number', type: 'text', required: true },
                    { key: 'name_on_passport', label: 'Name on Passport', type: 'text', required: true },
                    { key: 'nationality', label: 'Nationality', type: 'text', required: false },
                    { key: 'place_of_issue', label: 'Place of Issue', type: 'text', required: false },
                    { key: 'issue_date', label: 'Issue Date', type: 'date', required: false },
                    { key: 'expiry_date', label: 'Expiry Date', type: 'date', required: true }
                ],
                voter_id: [
                    { key: 'voter_id_number', label: 'Voter ID Number', type: 'text', required: true },
                    { key: 'name_on_voter_id', label: 'Name on Voter ID', type: 'text', required: true },
                    { key: 'state', label: 'State', type: 'text', required: false }
                ],
                cancelled_cheque: [
                    { key: 'account_holder_name', label: 'Account Holder Name', type: 'text', required: true },
                    { key: 'bank_name', label: 'Bank Name', type: 'text', required: true },
                    { key: 'branch_name', label: 'Branch Name', type: 'text', required: false },
                    { key: 'ifsc_code', label: 'IFSC Code', type: 'text', required: true },
                    { key: 'account_number', label: 'Account Number', type: 'text', required: true },
                    { key: 'account_type', label: 'Account Type', type: 'select', required: false, options: ['Savings', 'Current', 'Salary', 'Other'] }
                ],
                custom: [
                    { key: 'custom_document_name', label: 'Document Name', type: 'text', required: true },
                    { key: 'document_number', label: 'Document Number / Reference ID', type: 'text', required: false },
                    { key: 'issued_by', label: 'Issued By', type: 'text', required: false },
                    { key: 'issue_date', label: 'Issue Date', type: 'date', required: false },
                    { key: 'expiry_date', label: 'Expiry Date', type: 'date', required: false },
                    { key: 'notes', label: 'Notes', type: 'textarea', required: false }
                ]
            };
            return schemas[code] || common;
        }

        function fallbackFactorFiles(code) {
            code = String(code || '').toLowerCase();
            var schemas = {
                aadhaar: [
                    { key: 'front', label: 'Aadhaar Front', required: true },
                    { key: 'back', label: 'Aadhaar Back', required: true }
                ],
                pan: [{ key: 'pan_card', label: 'PAN Card Softcopy', required: true }],
                passport: [
                    { key: 'passport_front', label: 'Passport Front Page', required: true },
                    { key: 'passport_back', label: 'Passport Back Page', required: false }
                ],
                cancelled_cheque: [{ key: 'cancelled_cheque', label: 'Cancelled Cheque / Passbook', required: true }],
                custom: [
                    { key: 'document_file', label: 'Document Softcopy', required: false },
                    { key: 'supporting_file', label: 'Supporting File', required: false }
                ]
            };
            return schemas[code] || [{ key: 'document_file', label: 'Document Softcopy', required: false }];
        }

        function selectedFactorDocumentType() {
            if (!els.factorDocumentType) return null;
            var code = els.factorDocumentType.value || '';
            return (state.factorDocumentTypes || []).filter(function(type) {
                return String(type.document_type_code || '') === code;
            })[0] || null;
        }

        function renderFactorDocumentTypeOptions() {
            if (!els.factorDocumentType) return;
            var options = (state.factorDocumentTypes || []).map(function(type) {
                return '<option value="' + esc(type.document_type_code || '') + '">' + esc(type.document_type_name || type.document_type_code || 'Document') + '</option>';
            }).join('');
            els.factorDocumentType.innerHTML = options || '<option value="custom">Custom Document</option>';
            renderFactorDocumentForm();
        }

        function renderFactorDocumentForm() {
            var type = selectedFactorDocumentType();
            var code = type ? String(type.document_type_code || '') : String(els.factorDocumentType && els.factorDocumentType.value || 'custom');
            var fields = factorSchemaFor(type, 'fields');
            var files = factorSchemaFor(type, 'files');
            if (!fields.length) fields = fallbackFactorFields(code);
            if (!files.length) files = fallbackFactorFiles(code);

            if (els.factorDocumentFields) {
                els.factorDocumentFields.innerHTML = fields.map(function(field) {
                    var key = String(field.key || '').trim();
                    if (!key) return '';
                    var label = field.label || key.replace(/_/g, ' ');
                    var required = field.required ? ' required' : '';
                    var wide = String(field.type || '') === 'textarea' ? ' tmo-factor-field-wide' : '';
                    if (String(field.type || '') === 'select') {
                        var opts = (field.options || []).map(function(opt) {
                            return '<option value="' + esc(opt) + '">' + esc(opt) + '</option>';
                        }).join('');
                        return '<label class="' + wide + '">' + esc(label) + (field.required ? ' *' : '') + '<select data-factor-field-key="' + esc(key) + '" name="document_fields[' + esc(key) + ']"' + required + '><option value="">Select</option>' + opts + '</select></label>';
                    }
                    if (String(field.type || '') === 'textarea') {
                        return '<label class="' + wide + '">' + esc(label) + (field.required ? ' *' : '') + '<textarea data-factor-field-key="' + esc(key) + '" name="document_fields[' + esc(key) + ']"' + required + '></textarea></label>';
                    }
                    var inputType = ['date', 'email', 'number'].indexOf(String(field.type || '')) >= 0 ? String(field.type) : 'text';
                    return '<label class="' + wide + '">' + esc(label) + (field.required ? ' *' : '') + '<input type="' + inputType + '" data-factor-field-key="' + esc(key) + '" name="document_fields[' + esc(key) + ']"' + required + '></label>';
                }).join('');
            }

            if (els.factorDocumentFiles) {
                els.factorDocumentFiles.innerHTML = files.map(function(file) {
                    var key = String(file.key || 'document_file').trim();
                    var label = file.label || key.replace(/_/g, ' ');
                    return '<label class="tmo-factor-file-slot">' + esc(label) + (file.required ? ' *' : '') + '<input type="file" data-factor-file-key="' + esc(key) + '" accept=".pdf,.jpg,.jpeg,.png,.webp">' + '<small>PDF, JPG, PNG or WEBP · Max 10 MB</small></label>';
                }).join('');
            }
        }

        function loadFactorDocumentTypes() {
            if (!endpoints.factorDocumentTypes) return Promise.resolve([]);
            if (state.factorDocumentTypes && state.factorDocumentTypes.length) return Promise.resolve(state.factorDocumentTypes);
            return fetchJson(endpoints.factorDocumentTypes)
                .then(function(payload) {
                    state.factorDocumentTypes = (payload.data && (payload.data.document_types || payload.data.rows)) || [];
                    renderFactorDocumentTypeOptions();
                    return state.factorDocumentTypes;
                });
        }

        function loadFactorDocuments(fid) {
            fid = num(fid);
            if (!fid || !endpoints.factorDocumentsBase) return Promise.resolve([]);
            return fetchJson(endpoints.factorDocumentsBase.replace(/\/+$/, '') + '/' + fid + '/documents')
                .then(function(payload) {
                    state.factorDocuments = (payload.data && (payload.data.documents || payload.data.rows)) || [];
                    renderFactorDocumentsList();
                    return state.factorDocuments;
                })
                .catch(function(err) {
                    state.factorDocuments = [];
                    if (els.factorDocumentList) {
                        els.factorDocumentList.innerHTML = '<div class="tmo-empty">' + esc(err.message || 'Unable to load eFactor personal documents.') + '</div>';
                    }
                    if (els.factorDocumentCount) els.factorDocumentCount.textContent = 'Unable to load';
                    return [];
                });
        }

        function renderFactorDocumentsList() {
            var rows = state.factorDocuments || [];
            if (els.factorDocumentCount) {
                els.factorDocumentCount.textContent = rows.length + ' saved';
            }
            if (!els.factorDocumentList) return;
            els.factorDocumentList.innerHTML = rows.map(function(row) {
                var files = row.files || [];
                var fileTags = files.map(function(file) {
                    return '<span>' + esc(file.file_label || 'file') + '</span>';
                }).join('');
                var details = row.text_details || {};
                var name = details.name_on_aadhaar || details.name_on_pan || details.name_on_passport || details.name_on_document || details.custom_document_name || '';
                return '<article class="tmo-factor-doc-row">'
                    + '<div><strong>' + esc(row.document_type_name || row.document_type_code || 'Document') + '</strong> <span class="tmo-factor-doc-chip">' + esc(statusLabel(row.verification_status || 'pending')) + '</span></div>'
                    + '<small>' + esc(name || 'Document details captured') + (row.document_number_last4 ? ' · Last 4: ' + esc(row.document_number_last4) : '') + '</small>'
                    + '<div class="tmo-factor-file-tags">' + (fileTags || '<span>No files</span>') + '</div>'
                    + '</article>';
            }).join('') || '<div class="tmo-empty">No eFactor personal documents saved yet.</div>';
        }

        function renderFactorAssetsPanel(row) {
            row = row || state.current || {};
            var fid = factorUserId(row);
            var verified = fid > 0;
            if (els.factorAssetsStatus) {
                els.factorAssetsStatus.classList.toggle('unlocked', verified);
                els.factorAssetsStatus.innerHTML = verified ? '<i data-lucide="unlock-keyhole"></i> Unlocked' : '<i data-lucide="lock-keyhole"></i> Locked';
            }
            if (els.factorAssetsHint) {
                els.factorAssetsHint.textContent = verified ? ('eFactor user #' + fid + ' verified. Add Aadhaar, PAN, bank proof, and other personal documents here.') : 'Verify eFactor registration first to add Aadhaar, PAN, bank proof, and other personal documents.';
            }
            if (els.factorAssetsLocked) els.factorAssetsLocked.hidden = verified;
            if (els.factorAssetsWorkspace) els.factorAssetsWorkspace.hidden = !verified;
            if (!verified) {
                state.factorDocuments = [];
                if (els.factorDocumentCount) els.factorDocumentCount.textContent = 'Locked';
                if (els.factorDocumentList) els.factorDocumentList.innerHTML = '<div class="tmo-empty">Verify eFactor registration to unlock personal document capture.</div>';
                refreshIcons(root);
                return;
            }
            loadFactorDocumentTypes().then(function() {
                renderFactorDocumentTypeOptions();
            });
            loadFactorDocuments(fid);
            refreshIcons(root);
        }

        function saveFactorDocument(event) {
            event.preventDefault();
            if (!state.current) return;
            var fid = factorUserId(state.current);
            if (!fid) {
                toast('Verify eFactor registration before saving personal documents.');
                return;
            }
            if (!els.factorDocumentForm || !els.factorDocumentType) return;
            var form = new FormData();
            var fields = {};
            form.append('factor_user_id', fid);
            form.append('onboarding_id', num(state.current.id));
            form.append('source_module', 'hrms');
            form.append('source_reference_type', 'talent_onboarding');
            form.append('source_reference_id', num(state.current.id));
            form.append('document_type_code', els.factorDocumentType.value || 'custom');

            var country = els.factorDocumentForm.querySelector('[name="issue_country"]');
            if (country) form.append('issue_country', country.value || 'IN');

            els.factorDocumentForm.querySelectorAll('[data-factor-field-key]').forEach(function(input) {
                var key = input.getAttribute('data-factor-field-key');
                if (!key) return;
                fields[key] = input.value || '';
                form.append('document_fields[' + key + ']', input.value || '');
                form.append(key, input.value || '');
            });
            form.append('document_fields_json', JSON.stringify(fields));

            els.factorDocumentForm.querySelectorAll('[data-factor-file-key]').forEach(function(input) {
                var key = input.getAttribute('data-factor-file-key') || 'document_file';
                if (input.files && input.files[0]) {
                    form.append('document_files[' + key + ']', input.files[0]);
                }
            });

            var saveBtn = root.querySelector('[data-factor-document-save]');
            if (saveBtn) saveBtn.disabled = true;
            postForm(endpoints.factorDocumentsBase.replace(/\/+$/, '') + '/' + fid + '/documents/save', form)
                .then(function() {
                    toast('eFactor personal document saved.');
                    els.factorDocumentForm.reset();
                    renderFactorDocumentForm();
                    loadFactorDocuments(fid);
                })
                .catch(function(err) {
                    toast(err.message || 'Unable to save eFactor personal document.');
                })
                .finally(function() {
                    if (saveBtn) saveBtn.disabled = false;
                });
        }

        function updateTask(taskId, status) {
            postJson(endpoints.taskUpdate, {
                    task_id: taskId,
                    id: taskId,
                    status: status
                })
                .then(function() {
                    toast('Checklist updated.');
                    if (state.current) openDrawer(num(state.current.id));
                    loadAll();
                })
                .catch(function(err) {
                    toast(err.message || 'Unable to update task.');
                });
        }

        function markReady() {
            if (!state.current) return;
            postJson(endpoints.ready, {
                    onboarding_id: num(state.current.id),
                    id: num(state.current.id)
                })
                .then(function() {
                    toast('Onboarding marked ready.');
                    closeDrawer();
                    loadAll();
                })
                .catch(function(err) {
                    toast(err.message || 'Unable to mark ready.');
                });
        }

        function cancelOnboarding() {
            if (!state.current) return;
            if (!confirm('Cancel this onboarding record?')) return;
            postJson(endpoints.cancel, {
                    onboarding_id: num(state.current.id),
                    id: num(state.current.id)
                })
                .then(function() {
                    toast('Onboarding cancelled.');
                    closeDrawer();
                    loadAll();
                })
                .catch(function(err) {
                    toast(err.message || 'Unable to cancel onboarding.');
                });
        }

        function refreshCurrentDrawer() {
            var currentId = state.current ? num(state.current.id) : 0;
            loadAll().then(function() {
                if (currentId > 0) openDrawer(currentId);
            });
        }

        function verifyEfactor() {
            if (!state.current) return;
            postJson(endpoints.verifyEfactor, {
                    onboarding_id: num(state.current.id),
                    id: num(state.current.id)
                })
                .then(function() {
                    toast('eFactor registration verified.');
                    refreshCurrentDrawer();
                })
                .catch(function(err) {
                    toast(err.message || 'Unable to verify eFactor registration.');
                });
        }

        function convertEmployee() {
            if (!state.current) return;
            if (!confirm('Create HRMS employee and ERP user from this onboarding record?')) return;
            postJson(endpoints.convert, {
                    onboarding_id: num(state.current.id),
                    id: num(state.current.id)
                })
                .then(function() {
                    toast('Employee created from onboarding.');
                    closeDrawer();
                    loadAll();
                })
                .catch(function(err) {
                    toast(err.message || 'Unable to create employee from onboarding.');
                });
        }

        root.addEventListener('click', function(event) {
            var summary = event.target.closest('[data-summary-filter]');
            if (summary) {
                state.activeStatus = summary.getAttribute('data-summary-filter') || '';
                els.statusFilter.value = state.activeStatus;
                render();
                return;
            }

            var record = event.target.closest('[data-open]');
            if (record) {
                openDrawer(num(record.getAttribute('data-open')));
                return;
            }

            var toggle = event.target.closest('[data-task-toggle]');
            if (toggle) {
                updateTask(num(toggle.getAttribute('data-task-toggle')), toggle.getAttribute('data-next-status'));
                return;
            }

            var uploadBtn = event.target.closest('[data-doc-upload]');
            if (uploadBtn) {
                triggerDocumentUpload(num(uploadBtn.getAttribute('data-doc-upload')), num(uploadBtn.getAttribute('data-type-id')), 0);
                return;
            }

            var reuploadBtn = event.target.closest('[data-doc-reupload]');
            if (reuploadBtn) {
                triggerDocumentUpload(num(reuploadBtn.getAttribute('data-doc-reupload')), 0, num(reuploadBtn.getAttribute('data-doc-id')));
                return;
            }

            var verifyBtn = event.target.closest('[data-doc-verify]');
            if (verifyBtn) {
                verifyDocument(num(verifyBtn.getAttribute('data-doc-verify')), num(verifyBtn.getAttribute('data-doc-id')));
                return;
            }

            var rejectBtn = event.target.closest('[data-doc-reject]');
            if (rejectBtn) {
                rejectDocument(num(rejectBtn.getAttribute('data-doc-reject')), num(rejectBtn.getAttribute('data-doc-id')));
                return;
            }

            if (event.target.closest('[data-open-req-config]')) {
                openRequirementsModal();
                return;
            }

            if (event.target.closest('[data-open-task-config]')) {
                openTaskRequirementsModal();
                return;
            }

            if (event.target.closest('[data-close-req-modal]') || (event.target === els.reqModal)) {
                closeRequirementsModal();
                return;
            }

            if (event.target.closest('[data-close-task-req-modal]') || (event.target === els.taskReqModal)) {
                closeTaskRequirementsModal();
                return;
            }

            var deleteDocReq = event.target.closest('[data-delete-doc-req]');
            if (deleteDocReq) {
                deleteDocumentRequirement(num(deleteDocReq.getAttribute('data-delete-doc-req')));
                return;
            }

            var deleteTaskReq = event.target.closest('[data-delete-task-req]');
            if (deleteTaskReq) {
                deleteTaskRequirement(num(deleteTaskReq.getAttribute('data-delete-task-req')));
                return;
            }

            var action = event.target.closest('[data-action]');
            if (action) {
                if (action.getAttribute('data-action') === 'ready') markReady();
                if (action.getAttribute('data-action') === 'cancel') cancelOnboarding();
                if (action.getAttribute('data-action') === 'verify-efactor') verifyEfactor();
                if (action.getAttribute('data-action') === 'convert-employee') convertEmployee();
                return;
            }

            if (event.target.closest('[data-refresh]')) {
                loadAll();
            }
        });

        els.closeDrawer.addEventListener('click', closeDrawer);
        els.drawer.addEventListener('click', function(event) {
            if (event.target === els.drawer) closeDrawer();
        });
        els.search.addEventListener('input', function() {
            state.search = this.value || '';
            renderList();
        });
        els.statusFilter.addEventListener('change', function() {
            state.activeStatus = this.value || '';
            render();
        });
        els.typeFilter.addEventListener('change', function() {
            state.type = this.value || '';
            renderList();
        });

        if (els.docFile) {
            els.docFile.addEventListener('change', function() {
                if (this.files && this.files[0]) uploadSelectedDocument(this.files[0]);
            });
        }

        if (els.reqForm) {
            els.reqForm.addEventListener('submit', saveRequirement);
        }

        if (els.taskReqForm) {
            els.taskReqForm.addEventListener('submit', saveTaskRequirement);
        }

        if (els.factorDocumentType) {
            els.factorDocumentType.addEventListener('change', renderFactorDocumentForm);
        }

        if (els.factorDocumentForm) {
            els.factorDocumentForm.addEventListener('submit', saveFactorDocument);
        }

        loadAll();
    })();
</script>