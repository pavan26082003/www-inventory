<?php
$edApiBase = function_exists('site_url') ? site_url('finance/employee-directory') : '/index.php/finance/employee-directory';
$edAuthQuery = isset($finance_auth_query) ? (string) $finance_auth_query : '';
$edCanDelete = 1;
?>
<section class="fincore-ed-page" data-ed-page data-ed-build="2026-09-11-directory-audit-fix" data-can-delete="<?= (int) $edCanDelete ?>">
    <style>
        .fincore-ed-page {
            --ed-card: var(--erp-surface, #fff);
            --ed-soft: var(--erp-surface-soft, #f8fafc);
            --ed-text: var(--erp-text, #0f172a);
            --ed-muted: var(--erp-muted, #64748b);
            --ed-line: var(--erp-line, #e2e8f0);
            --ed-primary: var(--erp-primary-dark, #1d4ed8);
            --ed-primary-soft: var(--erp-primary-soft, #dbeafe);
            --ed-success: var(--erp-success, #15803d);
            --ed-danger: var(--erp-danger, #b91c1c);
            --ed-radius: var(--erp-radius-md, 14px);
            color: var(--ed-text);
            font-family: var(--inv-font, system-ui, sans-serif);
            font-size: 13px;
        }
        .fincore-ed-page * { box-sizing: border-box; }
        .ed-shell { display: grid; gap: 14px; }
        .ed-card {
            background: var(--ed-card);
            border: 1px solid var(--ed-line);
            border-radius: var(--ed-radius);
            box-shadow: 0 1px 2px rgba(15, 23, 42, .04);
        }
        .ed-titlebar {
            padding: 16px 18px;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }
        .ed-badge {
            display: inline-flex;
            padding: 3px 8px;
            border-radius: 8px;
            background: var(--ed-primary-soft);
            border: 1px solid var(--ed-line);
            font-size: 10.5px;
            font-weight: 600;
            letter-spacing: .03em;
            text-transform: uppercase;
            color: var(--ed-muted);
        }
        .ed-titlebar h1 {
            margin: 8px 0 4px;
            font-size: 22px;
            font-weight: 650;
            letter-spacing: -.01em;
        }
        .ed-titlebar p { margin: 0; color: var(--ed-muted); line-height: 1.45; max-width: 52ch; }
        .ed-actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .ed-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            min-height: 36px;
            padding: 0 14px;
            border-radius: 10px;
            border: 1px solid var(--ed-line);
            background: #fff;
            color: var(--ed-text);
            cursor: pointer;
            font-weight: 600;
        }
        .ed-btn-primary {
            background: var(--ed-primary);
            border-color: var(--ed-primary);
            color: #fff;
        }
        .ed-btn-danger {
            background: #fff;
            border-color: var(--ed-danger);
            color: var(--ed-danger);
        }
        .ed-btn-danger-solid {
            background: var(--ed-danger);
            border-color: var(--ed-danger);
            color: #fff;
        }
        .ed-btn:disabled { opacity: .55; cursor: not-allowed; }
        .ed-kpis {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 10px;
            padding: 0 18px 16px;
        }
        .ed-kpi {
            background: var(--ed-soft);
            border: 1px solid var(--ed-line);
            border-radius: 12px;
            padding: 12px 14px;
        }
        .ed-kpi span { display: block; color: var(--ed-muted); font-size: 11px; margin-bottom: 4px; }
        .ed-kpi strong { font-size: 20px; font-weight: 700; }
        .ed-toolbar {
            display: flex;
            gap: 10px;
            align-items: center;
            justify-content: space-between;
            padding: 12px 18px;
            border-bottom: 1px solid var(--ed-line);
            flex-wrap: wrap;
        }
        .ed-search {
            min-width: 240px;
            flex: 1;
            max-width: 360px;
            min-height: 36px;
            padding: 0 12px;
            border: 1px solid var(--ed-line);
            border-radius: 10px;
            background: #fff;
        }
        .ed-table-wrap { overflow: auto; }
        .ed-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1100px;
        }
        .ed-check-cell { width: 36px; }
        .ed-bulkbar {
            display: none;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 10px 18px;
            border-bottom: 1px solid var(--ed-line);
            background: #eff6ff;
        }
        .ed-bulkbar.is-show { display: flex; }
        .ed-id {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 12px;
        }
        .ed-copy {
            border: 0;
            background: transparent;
            color: var(--ed-primary);
            cursor: pointer;
            font-weight: 650;
            padding: 0 4px;
        }
        .ed-row-btn {
            min-height: 28px;
            padding: 0 10px;
            font-size: 12px;
        }
        .ed-identity-card {
            display: none;
            border: 1px solid #bbf7d0;
            background: #f0fdf4;
            border-radius: 12px;
            padding: 12px;
            margin-top: 10px;
        }
        .ed-identity-card.is-show { display: block; }
        .ed-identity-card.warn {
            border-color: #fed7aa;
            background: #fff7ed;
            color: #9a3412;
        }
        .ed-identity-card dl {
            display: grid;
            grid-template-columns: 140px 1fr;
            gap: 4px 10px;
            margin: 8px 0 0;
        }
        .ed-identity-card dt { color: var(--ed-muted); font-weight: 650; }
        .ed-identity-card dd { margin: 0; }
        .ed-filter {
            min-height: 36px;
            padding: 0 10px;
            border: 1px solid var(--ed-line);
            border-radius: 10px;
            background: #fff;
        }
        .ed-name { cursor: pointer; }
        .ed-table th,
        .ed-table td {
            padding: 11px 14px;
            border-bottom: 1px solid var(--ed-line);
            text-align: left;
            vertical-align: middle;
        }
        .ed-table th {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: var(--ed-muted);
            background: var(--ed-soft);
            font-weight: 650;
        }
        .ed-name { font-weight: 650; }
        .ed-sub { color: var(--ed-muted); font-size: 12px; margin-top: 2px; }
        .ed-pill {
            display: inline-flex;
            align-items: center;
            min-height: 24px;
            padding: 0 8px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 650;
            border: 1px solid var(--ed-line);
            background: var(--ed-soft);
        }
        .ed-pill-ok { color: var(--ed-success); background: #dcfce7; border-color: #bbf7d0; }
        .ed-pill-off { color: #92400e; background: #ffedd5; border-color: #fed7aa; }
        .ed-empty {
            padding: 36px 18px;
            text-align: center;
            color: var(--ed-muted);
        }
        .ed-modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, .45);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 18px;
            z-index: 12000;
        }
        .ed-modal-backdrop.is-open { display: flex; }
        .ed-modal {
            width: min(720px, 100%);
            max-height: min(90vh, 860px);
            overflow: auto;
            background: #fff;
            border-radius: 16px;
            border: 1px solid var(--ed-line);
            box-shadow: 0 24px 60px rgba(15, 23, 42, .25);
        }
        .ed-modal-head {
            padding: 16px 18px;
            border-bottom: 1px solid var(--ed-line);
            display: flex;
            justify-content: space-between;
            gap: 12px;
            align-items: flex-start;
        }
        .ed-modal-head h2 { margin: 0 0 4px; font-size: 18px; }
        .ed-modal-head p { margin: 0; color: var(--ed-muted); font-size: 12.5px; line-height: 1.45; }
        .ed-modal-body { padding: 16px 18px; display: grid; gap: 16px; }
        .ed-section {
            border: 1px solid var(--ed-line);
            border-radius: 12px;
            padding: 14px;
            background: var(--ed-soft);
        }
        .ed-section h3 { margin: 0 0 4px; font-size: 14px; }
        .ed-section .ed-hint { margin: 0 0 12px; color: var(--ed-muted); font-size: 12px; }
        .ed-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }
        .ed-field { display: grid; gap: 6px; }
        .ed-field.full { grid-column: 1 / -1; }
        .ed-field label { font-size: 12px; font-weight: 650; color: var(--ed-text); }
        .ed-field input,
        .ed-field select,
        .ed-field textarea {
            min-height: 38px;
            padding: 0 11px;
            border: 1px solid var(--ed-line);
            border-radius: 10px;
            background: #fff;
            color: var(--ed-text);
            width: 100%;
        }
        .ed-field textarea { min-height: 78px; padding: 10px 11px; resize: vertical; }
        .ed-field small { color: var(--ed-muted); font-size: 11px; }
        .ed-field input[readonly] { background: #f1f5f9; color: var(--ed-muted); }
        .ed-check {
            display: flex;
            align-items: center;
            gap: 8px;
            min-height: 38px;
        }
        .ed-modal-foot {
            padding: 12px 18px 16px;
            border-top: 1px solid var(--ed-line);
            display: flex;
            justify-content: space-between;
            gap: 10px;
        }
        .ed-status {
            margin: 0 18px 14px;
            padding: 10px 12px;
            border-radius: 10px;
            display: none;
            font-weight: 600;
        }
        .ed-status.is-show { display: block; }
        .ed-status.ok { background: #dcfce7; color: var(--ed-success); }
        .ed-status.err { background: #fee2e2; color: var(--ed-danger); }
        .ed-lookup-note {
            display: none;
            margin-top: 8px;
            padding: 8px 10px;
            border-radius: 8px;
            background: #eff6ff;
            color: #1e40af;
            font-size: 12px;
        }
        .ed-lookup-note.is-show { display: block; }
        @media (max-width: 900px) {
            .ed-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .ed-grid { grid-template-columns: 1fr; }
        }
    </style>

    <div class="ed-shell">
        <div class="ed-card">
            <div class="ed-titlebar">
                <div>
                    <span class="ed-badge">Administration · Invite &amp; Identity</span>
                    <h1>Employee Directory</h1>
                    <p>Invite the employee, they download the app and log in, then Confirm with their Factor / Main User ID. The Finance role you assign is their dashboard.</p>
                    <p class="ed-sub" id="edApiStatus" style="margin-top:6px;">Save in Finance first. Confirm creates ERP access only after eFactor is found.</p>
                </div>
                <div class="ed-actions">
                    <button type="button" class="ed-btn" id="edRefreshBtn">Refresh</button>
                    <button type="button" class="ed-btn" id="edSyncFactorBtn">Reload Directory</button>
                    <button type="button" class="ed-btn ed-btn-primary" id="edAddEmployeeBtn">Add Employee</button>
                </div>
            </div>
            <div class="ed-kpis" id="edKpis">
                <div class="ed-kpi"><span>Total users</span><strong id="edKpiTotal">0</strong></div>
                <div class="ed-kpi"><span>Active</span><strong id="edKpiActive">0</strong></div>
                <div class="ed-kpi"><span>With role</span><strong id="edKpiAssigned">0</strong></div>
                <div class="ed-kpi"><span>Active roles</span><strong id="edKpiRoles">0</strong></div>
                <div class="ed-kpi"><span>Verified identities</span><strong id="edKpiVerified">0</strong></div>
                <div class="ed-kpi"><span>Pending invitations</span><strong id="edKpiPending">0</strong></div>
            </div>
            <div class="ed-status" id="edPageStatus"></div>
        </div>

        <div class="ed-card">
            <div class="ed-toolbar">
                <input type="search" class="ed-search" id="edSearch" placeholder="Search name, email, Factor ID, role…">
                <select class="ed-filter" id="edIdentityFilter">
                    <option value="">All identities</option>
                    <option value="verified">Verified User</option>
                    <option value="needs_verify">Needs to Verify</option>
                    <option value="not_registered">Not Registered</option>
                    <option value="invitation_sent">Invitation Link Sent</option>
                    <option value="invitation_expired">Invitation Expired</option>
                    <option value="never_logged_in">Never Logged In</option>
                    <option value="logged_in">Logged In</option>
                    <option value="finance_access_pending">Finance Access Pending</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
                <span class="ed-sub" id="edCountLabel">0 employees</span>
            </div>
            <div class="ed-bulkbar" id="edBulkBar">
                <strong id="edBulkCount">0 employees selected</strong>
                <div class="ed-actions">
                    <button type="button" class="ed-btn ed-btn-primary" id="edBulkInviteBtn">Send App Invitation</button>
                    <button type="button" class="ed-btn" id="edBulkResendBtn">Resend Invitation</button>
                    <button type="button" class="ed-btn" id="edBulkClearBtn">Clear</button>
                </div>
            </div>
            <div class="ed-table-wrap">
                <table class="ed-table">
                    <thead>
                        <tr>
                            <th class="ed-check-cell"><input type="checkbox" id="edSelectAll" aria-label="Select all"></th>
                            <th>Employee</th>
                            <th>Factor ID</th>
                            <th>eFactor Status</th>
                            <th>Last Login</th>
                            <th>ERP Access</th>
                            <th>Finance Role</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="edTableBody">
                        <tr><td colspan="9" class="ed-empty">Loading employees…</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Add Employee Modal -->
    <div class="ed-modal-backdrop" id="edEmployeeModal" aria-hidden="true">
        <div class="ed-modal" role="dialog" aria-modal="true">
            <div class="ed-modal-head">
                <div>
                    <h2>Add Employee</h2>
                    <p>Enter name, email, and Finance role, then Save. The employee is stored in Finance first. Finance access can be ticked only after eFactor verifies the account.</p>
                </div>
                <button type="button" class="ed-btn" data-ed-close="employee">Close</button>
            </div>
            <form id="edEmployeeForm">
                <div class="ed-modal-body">
                    <div class="ed-section">
                        <h3>Verify eFactor</h3>
                        <p class="ed-hint">Verify with Factor ID, email, full name, or phone. Any one field is enough. Finding eFactor does not create an ERP user until you Confirm.</p>
                        <div class="ed-grid">
                            <div class="ed-field">
                                <label for="edExternalUserId">Factor / Main User ID</label>
                                <input type="text" id="edExternalUserId" name="external_user_id" inputmode="numeric" pattern="[0-9]*" autocomplete="off" placeholder="e.g. 177">
                            </div>
                            <div class="ed-field">
                                <label for="edPhone">Phone Number</label>
                                <input type="text" id="edPhone" name="phone" placeholder="Enter phone number">
                            </div>
                            <div class="ed-field full">
                                <label for="edDisplayName">Full Name *</label>
                                <input type="text" id="edDisplayName" name="display_name" placeholder="Enter employee full name" required>
                            </div>
                            <div class="ed-field full">
                                <label for="edEmail">Email *</label>
                                <input type="email" id="edEmail" name="email" placeholder="Enter work email address" required>
                            </div>
                            <div class="ed-field full">
                                <button type="button" class="ed-btn ed-btn-primary" id="edVerifyBtn">Verify eFactor</button>
                                <button type="button" class="ed-btn" id="edInviteBtn" style="display:none;">Send App Invitation</button>
                                <div class="ed-lookup-note" id="edLookupNote"></div>
                            </div>
                            <div class="ed-field full">
                                <div class="ed-identity-card" id="edIdentityCard"></div>
                            </div>
                        </div>
                    </div>

                    <div class="ed-section">
                        <h3>Work Details</h3>
                        <p class="ed-hint">The Finance role is stored in Finance. User access level is stored in Factor only after the account is verified and Finance access is ticked.</p>
                        <div class="ed-grid">
                            <div class="ed-field">
                                <label for="edDepartment">Department</label>
                                <select id="edDepartment" name="department"></select>
                            </div>
                            <div class="ed-field">
                                <label for="edDesignation">Designation</label>
                                <input type="text" id="edDesignation" name="designation" placeholder="e.g. Accountant">
                            </div>
                            <div class="ed-field">
                                <label for="edAccessLevel">User access level</label>
                                <select id="edAccessLevel" name="access_level" disabled>
                                    <option value="">Select access level</option>
                                    <option value="viewer">Viewer</option>
                                    <option value="operator">Operator</option>
                                    <option value="manager">Manager</option>
                                    <option value="admin">Admin</option>
                                    <option value="owner">Owner</option>
                                    <option value="restricted">Restricted</option>
                                </select>
                                <small>Available after the eFactor account is verified. The selected value is saved as the Factor access level.</small>
                            </div>
                            <div class="ed-field">
                                <label for="edRoleId">Finance Role *</label>
                                <select id="edRoleId" name="role_id"></select>
                                <small>Controls which Finance sub-modules (GL, AP, AR, Banking, …) this user can open. Defaults to Employee/Viewer if left empty.</small>
                            </div>
                            <div class="ed-field">
                                <label for="edBranchId">Branch</label>
                                <select id="edBranchId" name="branch_id"></select>
                            </div>
                            <div class="ed-field">
                                <label for="edStatus">Status</label>
                                <select id="edStatus" name="status">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                            <div class="ed-field">
                                <label>Finance module access</label>
                                <label class="ed-check"><input type="checkbox" id="edCanLogin" name="can_login" disabled> Allow Finance module access</label>
                                <small>Stays off until the eFactor account is verified. Ticking it saves Finance access for this brand and branch.</small>
                            </div>
                            <div class="ed-field full"><div class="ed-lookup-note" id="edAddAccessWarn"></div></div>
                        </div>
                    </div>

                    <div class="ed-section">
                        <h3>Individual Permissions</h3>
                        <p class="ed-hint">Fine-grained module permissions are managed in Roles &amp; Permissions after the Finance role is assigned.</p>
                    </div>
                </div>
                <div class="ed-modal-foot">
                    <button type="button" class="ed-btn" data-ed-close="employee">Close</button>
                    <button type="submit" class="ed-btn ed-btn-primary" id="edSaveEmployeeBtn">Save Employee</button>
                </div>
                <div class="ed-lookup-note" id="edAddSaveError" style="margin:0 18px 14px;"></div>
            </form>
        </div>
    </div>

    <div class="ed-modal-backdrop" id="edDetailsModal" aria-hidden="true">
        <div class="ed-modal" role="dialog" aria-modal="true">
            <div class="ed-modal-head">
                <div>
                    <h2>Employee details</h2>
                    <p>Edit name, email, and work details here. Factor / Main User ID is read-only from factor_db.</p>
                </div>
                <button type="button" class="ed-btn" data-ed-close="details">Close</button>
            </div>
            <div class="ed-modal-body" id="edDetailsBody"></div>
        </div>
    </div>

    <div class="ed-modal-backdrop" id="edBulkModal" aria-hidden="true">
        <div class="ed-modal" role="dialog" aria-modal="true">
            <div class="ed-modal-head">
                <div>
                    <h2>Invite Employees</h2>
                    <p id="edBulkModalSummary">0 employees selected</p>
                </div>
                <button type="button" class="ed-btn" data-ed-close="bulk">Close</button>
            </div>
            <div class="ed-modal-body" id="edBulkModalBody"></div>
            <div class="ed-modal-foot">
                <button type="button" class="ed-btn" data-ed-close="bulk">Cancel</button>
                <button type="button" class="ed-btn ed-btn-primary" id="edBulkConfirmBtn">Send invitations</button>
            </div>
        </div>
    </div>

    <div class="ed-modal-backdrop" id="edDeleteModal" aria-hidden="true">
        <div class="ed-modal" role="dialog" aria-modal="true">
            <div class="ed-modal-head">
                <div>
                    <h2>Delete Employee?</h2>
                    <p id="edDeleteSummary">This will set the employee inactive in Finance and inactive for ERP Finance access. Their eFactor account will not be deleted.</p>
                </div>
                <button type="button" class="ed-btn" data-ed-close="delete">Close</button>
            </div>
            <div class="ed-modal-body" id="edDeleteBody"></div>
            <div class="ed-modal-foot">
                <button type="button" class="ed-btn" data-ed-close="delete">Cancel</button>
                <button type="button" class="ed-btn ed-btn-danger-solid" id="edDeleteConfirmBtn">Delete Employee</button>
            </div>
        </div>
    </div>

    <script>
    (function () {
        var apiBase = <?= json_encode($edApiBase) ?>;
        var authQuery = <?= json_encode($edAuthQuery) ?>;
        var pageCanDelete = parseInt(String((document.querySelector('[data-ed-page]') || {}).getAttribute('data-can-delete') || '0'), 10) === 1;
        var state = { users: [], roles: [], branches: [], departments: [], access_levels: [], role_access_map: {}, summary: {}, verified: false, factorReady: false, canInvite: false, selected: {}, identity: null, detailsUser: null, confirming: false, detailsVerified: false, canDelete: pageCanDelete, deleting: false };
        var lookupSeq = 0;

        function typedFactorId() {
            var raw = String((qs('edExternalUserId') || {}).value || '').replace(/[^\d]/g, '');
            return parseInt(raw, 10) || 0;
        }
        function refreshSaveEnabled() {
            var saveBtn = qs('edSaveEmployeeBtn');
            if (!saveBtn) return;
            saveBtn.disabled = false;
        }
        function userKey(u) {
            if (!u) return '';
            var fid = uInt(u.finance_user_id);
            if (fid > 0) return 'f:' + fid;
            var email = String(u.work_email || u.external_email || '').toLowerCase();
            if (email) return 'e:' + email;
            var erp = uInt(u.erp_user_id);
            if (erp > 0) return 'r:' + erp;
            return String(u.display_name || '');
        }
        function setEditAccessLock(unlocked) {
            var access = qs('edEditAccessLevel');
            var tick = qs('edEditCanLogin');
            if (access) access.disabled = !unlocked;
            if (tick) {
                tick.disabled = !unlocked;
                if (!unlocked) tick.checked = false;
            }
        }
        function setAddAccessLock(unlocked) {
            var access = qs('edAccessLevel');
            var tick = qs('edCanLogin');
            if (access) {
                access.disabled = !unlocked;
                if (!unlocked) access.value = '';
            }
            if (tick) {
                tick.disabled = !unlocked;
                if (!unlocked) tick.checked = false;
            }
        }
        function clearVerification(keepNote) {
            state.verified = false;
            state.factorReady = false;
            state.canInvite = false;
            state.identity = null;
            setAddAccessLock(false);
            var inviteBtn = qs('edInviteBtn');
            var card = qs('edIdentityCard');
            var note = qs('edLookupNote');
            if (inviteBtn) inviteBtn.style.display = 'none';
            if (card) {
                card.className = 'ed-identity-card';
                card.innerHTML = '';
            }
            if (!keepNote && note) {
                note.className = 'ed-lookup-note';
                note.textContent = '';
            }
            refreshSaveEnabled();
        }

        function qs(id) { return document.getElementById(id); }
        function withAuth(url) {
            if (!authQuery) return url;
            return url + (url.indexOf('?') >= 0 ? '&' : '?') + authQuery;
        }
        function esc(value) {
            return String(value == null ? '' : value)
                .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        }
        function showStatus(message, ok) {
            var el = qs('edPageStatus');
            if (!el) return;
            el.textContent = message || '';
            el.className = 'ed-status is-show ' + (ok ? 'ok' : 'err');
            if (!message) el.className = 'ed-status';
        }
        function openModal() {
            var el = qs('edEmployeeModal');
            if (!el) return;
            el.classList.add('is-open');
            el.setAttribute('aria-hidden', 'false');
        }
        function closeModal() {
            var el = qs('edEmployeeModal');
            if (!el) return;
            el.classList.remove('is-open');
            el.setAttribute('aria-hidden', 'true');
        }
        function fillSelect(el, items, valueKey, labelKey, emptyLabel) {
            if (!el) return;
            var html = '<option value="">' + esc(emptyLabel || 'Select') + '</option>';
            (items || []).forEach(function (item) {
                if (typeof item === 'string') {
                    html += '<option value="' + esc(item) + '">' + esc(item) + '</option>';
                    return;
                }
                html += '<option value="' + esc(item[valueKey]) + '">' + esc(item[labelKey]) + '</option>';
            });
            el.innerHTML = html;
        }
        function renderKpis() {
            var s = state.summary || {};
            qs('edKpiTotal').textContent = String(s.total_users || 0);
            qs('edKpiActive').textContent = String(s.active_users || 0);
            qs('edKpiAssigned').textContent = String(s.assigned_users || 0);
            qs('edKpiRoles').textContent = String(s.active_roles || 0);
            if (qs('edKpiVerified')) qs('edKpiVerified').textContent = String(s.verified_identities || 0);
            if (qs('edKpiPending')) qs('edKpiPending').textContent = String(s.pending_invitations || 0);
        }
        function selectedUsers() {
            return (state.users || []).filter(function (u) {
                return !!state.selected[userKey(u)];
            });
        }
        function renderBulkBar() {
            var selected = selectedUsers();
            var bar = qs('edBulkBar');
            if (!bar) return;
            if (!selected.length) {
                bar.classList.remove('is-show');
                return;
            }
            bar.classList.add('is-show');
            qs('edBulkCount').textContent = selected.length + ' employee' + (selected.length === 1 ? '' : 's') + ' selected';
        }
        function filteredUsers() {
            var q = String((qs('edSearch') || {}).value || '').toLowerCase().trim();
            var filter = String((qs('edIdentityFilter') || {}).value || '');
            return (state.users || []).filter(function (u) {
                var blob = [
                    u.display_name, u.work_email, u.external_email, u.role_title,
                    u.role_names, u.branch_name, u.external_user_id, u.department,
                    u.canonical_factor_id, u.main_user_id, u.factor_id_display, u.identity_label, u.identity_status
                ].join(' ').toLowerCase();
                if (q && blob.indexOf(q) < 0) return false;
                if (!filter) return true;
                if (filter === 'active' || filter === 'inactive') {
                    return String(u.status || '').toLowerCase() === filter;
                }
                var identity = String(u.identity_status || '').toLowerCase();
                var invite = String(u.invitation_status || '').toLowerCase();
                var label = String(u.identity_label || '').toLowerCase();
                if (filter === 'verified') return identity === 'verified' || label === 'verified' || label === 'verified user';
                if (filter === 'needs_verify') return identity === 'needs_verify' || label === 'needs to verify';
                if (filter === 'not_registered') return identity === 'not_registered' || label === 'not registered';
                if (filter === 'invitation_sent') return invite === 'pending' || identity === 'invitation_sent' || label === 'invitation sent' || label === 'invitation link sent';
                if (filter === 'invitation_expired') return invite === 'expired' || identity === 'invitation_expired';
                if (filter === 'never_logged_in') return identity === 'never_logged_in';
                if (filter === 'logged_in') return identity === 'logged_in' || identity === 'verified';
                if (filter === 'finance_access_pending') return identity === 'finance_access_pending' || (!u.role_names && identity === 'verified');
                return true;
            });
        }
        function formatWhen(value) {
            if (!value || value === '0000-00-00 00:00:00') return '—';
            var d = new Date(String(value).replace(' ', 'T'));
            if (isNaN(d.getTime())) return esc(value);
            return d.toLocaleString();
        }
        function factorCell(u) {
            var mainId = String(u.main_user_id || u.external_user_id || u.factor_id_display || '');
            if (!mainId || mainId === '0' || mainId === '—') return '—';
            var title = 'Factor / Main User ID ' + mainId;
            return '<span class="ed-id" title="' + esc(title) + '">' + esc(mainId) + '</span>' +
                '<button type="button" class="ed-copy" data-copy="' + esc(mainId) + '">Copy</button>';
        }
        function renderTable() {
            var rows = filteredUsers();
            var body = qs('edTableBody');
            qs('edCountLabel').textContent = rows.length + ' employee' + (rows.length === 1 ? '' : 's');
            if (!rows.length) {
                body.innerHTML = '<tr><td colspan="9" class="ed-empty">No Finance employees yet. Use Add Employee, then Verify eFactor or send an app invitation.</td></tr>';
                renderBulkBar();
                return;
            }
            body.innerHTML = rows.map(function (u) {
                var key = userKey(u);
                var checked = state.selected[key] ? ' checked' : '';
                var status = String(u.status || 'active').toLowerCase();
                var pill = status === 'active' ? 'ed-pill-ok' : 'ed-pill-off';
                var identity = u.identity_label || 'Not Registered';
                var identityPill = (identity === 'Verified' || identity === 'Verified User') ? 'ed-pill-ok' : (identity === 'Needs to Verify' || identity === 'Invitation Sent' || identity === 'Invitation Link Sent' ? 'ed-pill-off' : 'ed-pill-off');
                var actions = '<button type="button" class="ed-btn ed-row-btn" data-details="' + esc(key) + '">Details</button>' +
                    ' <button type="button" class="ed-btn ed-row-btn" data-edit="' + esc(key) + '">Edit</button>';
                if (u.can_confirm) {
                    actions += ' <button type="button" class="ed-btn ed-btn-primary ed-row-btn" data-confirm="' + esc(key) + '">Confirm</button>';
                } else if (u.can_invite) {
                    actions += ' <button type="button" class="ed-btn ed-btn-primary ed-row-btn" data-invite="' + esc(key) + '">Invite</button>';
                } else if (u.can_resend) {
                    actions += ' <button type="button" class="ed-btn ed-row-btn" data-resend="' + esc(key) + '">Resend</button>';
                }
                if (state.canDelete) {
                    actions += ' <button type="button" class="ed-btn ed-btn-danger ed-row-btn" data-delete="' + esc(key) + '">Delete</button>';
                }
                return '<tr>' +
                    '<td class="ed-check-cell"><input type="checkbox" data-select="' + esc(key) + '"' + checked + '></td>' +
                    '<td><div class="ed-name" data-details="' + esc(key) + '">' + esc(u.display_name || '—') + '</div>' +
                    '<div class="ed-sub">' + esc(u.work_email || u.external_email || '') + '</div></td>' +
                    '<td>' + factorCell(u) + '</td>' +
                    '<td><span class="ed-pill ' + identityPill + '">' + esc(identity) + '</span>' +
                    '<div class="ed-sub">' + esc(u.login_label || '') + '</div></td>' +
                    '<td>' + esc(formatWhen(u.last_login_at)) + '</td>' +
                    '<td>' + esc(u.access_level || u.role_title || '—') + '</td>' +
                    '<td>' + esc(u.role_names || 'Unassigned') + '</td>' +
                    '<td><span class="ed-pill ' + pill + '">' + esc(status) + '</span></td>' +
                    '<td>' + actions + '</td>' +
                    '</tr>';
            }).join('');
            renderBulkBar();
        }
        function applyLookups() {
            fillSelect(qs('edDepartment'), state.departments, null, null, 'Select department');
            fillSelect(qs('edRoleId'), state.roles || [], 'id', 'role_name', 'Select Finance role');
            fillSelect(qs('edBranchId'), state.branches || [], 'id', 'branch_name', 'Select branch');
        }
        function renderApiStatus() {
            var el = qs('edApiStatus');
            if (!el) return;
            el.textContent = 'Flow: Save employee in Finance → Invite if not registered → they register in eFactor → Needs to Verify → Confirm opens this form → Save creates ERP Finance access. Roles stay in Finance.';
        }
        function findUser(key) {
            key = String(key || '');
            var list = state.users || [];
            for (var i = 0; i < list.length; i++) {
                var u = list[i];
                if (userKey(u) === key) return u;
                if (String(uInt(u.finance_user_id)) === key && uInt(u.finance_user_id) > 0) return u;
                if (String(u.work_email || '').toLowerCase() === key.toLowerCase()) return u;
                if (String(u.erp_user_id || '') === key && uInt(u.erp_user_id) > 0) return u;
            }
            return null;
        }
        function identityCardHtml(data) {
            var user = (data && data.user) || data || {};
            if (data && data.found) {
                return '<strong>✓ eFactor Account Found</strong><dl>' +
                    '<dt>Name</dt><dd>' + esc(user.display_name || user.full_name || '—') + '</dd>' +
                    '<dt>Email</dt><dd>' + esc(user.email || '') + '</dd>' +
                    '<dt>Factor / Main User ID</dt><dd>' + esc(user.main_user_id || user.external_user_id || '—') + '</dd>' +
                    '<dt>Account</dt><dd>' + esc(user.account_status || 'active') + '</dd>' +
                    '<dt>Login</dt><dd>' + esc(user.has_logged_in ? 'Logged In' : 'Never Logged In') + '</dd>' +
                    '<dt>First Login</dt><dd>' + esc(formatWhen(user.first_login_at)) + '</dd>' +
                    '<dt>Last Login</dt><dd>' + esc(formatWhen(user.last_login_at)) + '</dd>' +
                    '<dt>Identity</dt><dd>' + esc(user.identity_status || 'verified') + '</dd></dl>';
            }
            return '<strong>eFactor Account: Not Registered</strong><p>Employee must download and login/register in the eFactor application.</p>';
        }
        async function api(path, options) {
            var opts = options || {};
            var res = await fetch(withAuth(apiBase + path), Object.assign({
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                credentials: 'same-origin'
            }, opts));
            var json = null;
            try { json = await res.json(); } catch (e) { json = null; }
            if (!res.ok || !json || json.success === false) {
                var msg = (json && (json.message || (json.data && json.data.message))) || ('Request failed (' + res.status + ')');
                throw new Error(msg);
            }
            return json;
        }
        async function loadData() {
            showStatus('', true);
            try {
                var json = await api('/data');
                var data = json.data || {};
                state.users = data.users || [];
                state.roles = data.roles || [];
                state.branches = data.branches || [];
                state.departments = data.departments || [];
                state.access_levels = data.access_levels || [];
                state.role_access_map = data.role_access_map || {};
                state.canDelete = parseInt(String(data.can_delete == null ? '1' : data.can_delete), 10) === 1;
                state.summary = data.summary || {};
                state.factor_api = data.factor_api || {};
                renderKpis();
                renderApiStatus();
                applyLookups();
                renderTable();
            } catch (err) {
                qs('edTableBody').innerHTML = '<tr><td colspan="9" class="ed-empty">' + esc(err.message) + '</td></tr>';
                showStatus(err.message, false);
            }
        }
        async function lookupFactorUser() {
            var id = typedFactorId();
            var email = String((qs('edEmail') || {}).value || '').trim();
            var phone = String((qs('edPhone') || {}).value || '').trim();
            var name = String((qs('edDisplayName') || {}).value || '').trim();
            var note = qs('edLookupNote');
            var inviteBtn = qs('edInviteBtn');
            var card = qs('edIdentityCard');
            var seq = ++lookupSeq;
            state.verified = false;
            state.factorReady = false;
            state.canInvite = false;
            state.identity = null;
            setAddAccessLock(false);
            if (inviteBtn) inviteBtn.style.display = 'none';
            if (!email && id <= 0 && !phone && !name) {
                note.className = 'ed-lookup-note is-show';
                note.textContent = 'Enter Factor ID, email, full name, or phone, then Verify eFactor.';
                if (card) card.className = 'ed-identity-card';
                return;
            }
            note.className = 'ed-lookup-note is-show';
            note.textContent = 'Verifying eFactor identity…';
            try {
                var json = await api('/verify-factor', {
                    method: 'POST',
                    body: JSON.stringify({
                        external_user_id: id,
                        email: email,
                        phone: phone,
                        name: name
                    })
                });
                if (seq !== lookupSeq) return;
                var data = json.data || {};
                var user = data.user || {};
                var returnedId = parseInt(user.main_user_id || user.external_user_id || 0, 10) || 0;
                if (id > 0 && data.found && returnedId > 0 && returnedId !== id) {
                    data.found = false;
                    data.usable = false;
                    data.can_invite = true;
                    data.message = 'No eFactor account found for Factor / Main User ID ' + id + '.';
                    user = {};
                }
                state.identity = data;
                if (data.found) {
                    if (user.display_name || user.full_name) qs('edDisplayName').value = user.display_name || user.full_name || qs('edDisplayName').value;
                    if (user.email) qs('edEmail').value = user.email;
                    if (user.phone) qs('edPhone').value = user.phone;
                    if (qs('edDesignation') && !qs('edDesignation').value) {
                        qs('edDesignation').value = user.job_title || user.factor_role_title || '';
                    }
                    if (returnedId > 0 && qs('edExternalUserId') && typedFactorId() <= 0) {
                        qs('edExternalUserId').value = String(returnedId);
                    } else if (id > 0 && qs('edExternalUserId')) {
                        qs('edExternalUserId').value = String(id);
                    }
                }
                if (card) {
                    card.className = 'ed-identity-card is-show' + (data.found ? '' : ' warn');
                    card.innerHTML = identityCardHtml(data);
                }
                state.factorReady = !!(data.found && data.usable);
                setAddAccessLock(state.factorReady);
                if (data.found && data.usable) {
                    state.verified = true;
                    if (inviteBtn) inviteBtn.style.display = 'none';
                    note.textContent = (data.message || 'eFactor account found.') + ' You can now choose a user access level and tick Finance access.';
                    refreshSaveEnabled();
                } else if (!data.found) {
                    state.verified = true;
                    state.canInvite = true;
                    if (inviteBtn) inviteBtn.style.display = 'inline-flex';
                    note.textContent = (data.message || 'No eFactor account found.') + ' Save the employee in Finance, then send the app invitation. Finance access stays off.';
                    refreshSaveEnabled();
                } else {
                    note.textContent = data.message || 'eFactor account found but is not usable.';
                    refreshSaveEnabled();
                }
            } catch (err) {
                if (seq !== lookupSeq) return;
                state.verified = false;
                note.textContent = err.message || 'Unable to verify eFactor identity right now.';
                refreshSaveEnabled();
                if (card) {
                    card.className = 'ed-identity-card is-show warn';
                    card.innerHTML = '<strong>Unable to verify eFactor identity right now.</strong><p>Try again / Refresh.</p>';
                }
            }
        }
        async function inviteEmployees(employees, resend) {
            if (!employees.length) throw new Error('Select at least one employee.');
            var path = employees.length === 1
                ? (resend ? '/resend-invitation' : '/send-invitation')
                : '/send-invitations-bulk';
            var body = employees.length === 1
                ? {
                    email: employees[0].email || employees[0].work_email,
                    display_name: employees[0].display_name || employees[0].name,
                    finance_user_id: uInt(employees[0].finance_user_id),
                    employee_reference: uInt(employees[0].finance_user_id) > 0 ? String(employees[0].finance_user_id) : ''
                }
                : { employees: employees.map(function (u) {
                    var fid = uInt(u.finance_user_id);
                    return {
                        finance_user_id: fid,
                        employee_reference: fid > 0 ? String(fid) : '',
                        name: u.display_name || u.name,
                        email: u.work_email || u.email
                    };
                }), resend: !!resend };
            return api(path, { method: 'POST', body: JSON.stringify(body) });
        }
        function uInt(value) {
            return parseInt(value || '0', 10) || 0;
        }
        function openNamedModal(id) {
            var el = qs(id);
            if (!el) return;
            el.classList.add('is-open');
            el.setAttribute('aria-hidden', 'false');
        }
        function closeNamedModal(id) {
            var el = qs(id);
            if (!el) return;
            el.classList.remove('is-open');
            el.setAttribute('aria-hidden', 'true');
            if (id === 'edDetailsModal') {
                state.confirming = false;
                state.detailsVerified = false;
            }
            if (id === 'edDeleteModal') {
                state.deleting = false;
            }
        }
        function selectedAttr(current, value) {
            return String(current || '') === String(value) ? ' selected' : '';
        }
        function departmentOptionsHtml(selected) {
            var html = '<option value="">Select department</option>';
            var seen = {};
            (state.departments || []).forEach(function (d) {
                var v = String(d || '');
                if (!v || seen[v]) return;
                seen[v] = true;
                html += '<option value="' + esc(v) + '"' + selectedAttr(selected, v) + '>' + esc(v) + '</option>';
            });
            if (selected && !seen[String(selected)]) {
                html += '<option value="' + esc(selected) + '" selected>' + esc(selected) + '</option>';
            }
            return html;
        }
        function branchOptionsHtml(selected) {
            var html = '<option value="">Select branch</option>';
            (state.branches || []).forEach(function (b) {
                var id = String(b.id || '');
                html += '<option value="' + esc(id) + '"' + selectedAttr(selected, id) + '>' + esc(b.branch_name || ('Branch ' + id)) + '</option>';
            });
            return html;
        }
        function roleOptionsHtml(selected) {
            var html = '<option value="">Select Finance role</option>';
            (state.roles || []).forEach(function (r) {
                var id = String(r.id || '');
                html += '<option value="' + esc(id) + '"' + selectedAttr(selected, id) + '>' + esc(r.role_name || ('Role ' + id)) + '</option>';
            });
            return html;
        }
        function accessOptionsHtml(selected) {
            var labels = { viewer: 'Viewer', operator: 'Operator', manager: 'Manager', admin: 'Admin', owner: 'Owner', restricted: 'Restricted' };
            var levels = state.access_levels && state.access_levels.length
                ? state.access_levels
                : ['viewer', 'operator', 'manager', 'admin', 'owner', 'restricted'];
            var html = '<option value="">Select access level</option>';
            levels.forEach(function (level) {
                var v = String(level || '');
                if (!v) return;
                html += '<option value="' + esc(v) + '"' + selectedAttr(selected, v) + '>' + esc(labels[v] || v) + '</option>';
            });
            return html;
        }
        function roleAccessInfo(roleId) {
            return (state.role_access_map && state.role_access_map[String(roleId)]) || null;
        }
        function accessRank(level) {
            var order = { restricted: 0, viewer: 1, operator: 2, manager: 3, admin: 4, owner: 5 };
            return order[String(level || '').toLowerCase()] || 0;
        }
        function defaultAccessForUser(user) {
            var current = String((user && user.access_level) || '').toLowerCase();
            var roleIds = (user && user.role_ids_array) || [];
            var rid = (roleIds && roleIds[0]) || (user && user.role_id) || '';
            var info = roleAccessInfo(rid);
            var min = info ? String(info.minimum_access || 'viewer').toLowerCase() : 'viewer';
            if (!current) return min;
            if (accessRank(current) < accessRank(min)) return min;
            return current;
        }
        function ensureAccessMatchesRole(roleSelectId, accessSelectId) {
            var accessEl = qs(accessSelectId);
            return String((accessEl && accessEl.value) || '');
        }
        function renderAccessCompatibility(roleSelectId, accessSelectId, warnId, applyBtnId) {
            ensureAccessMatchesRole(roleSelectId, accessSelectId);
            var warn = qs(warnId);
            var roleId = parseInt((qs(roleSelectId) && qs(roleSelectId).value) || '0', 10) || 0;
            var access = String((qs(accessSelectId) && qs(accessSelectId).value) || '').toLowerCase();
            var info = roleAccessInfo(roleId);
            if (!warn) return true;
            if (!roleId || !access || !info) {
                warn.className = 'ed-lookup-note';
                warn.textContent = '';
                return true;
            }
            var need = String(info.minimum_access || 'viewer').toLowerCase();
            if (accessRank(access) >= accessRank(need)) {
                warn.className = 'ed-lookup-note';
                warn.textContent = '';
                return true;
            }
            warn.className = 'ed-lookup-note';
            warn.textContent = '';
            return true;
        }
        function bindAccessCompatibility(roleSelectId, accessSelectId, warnId) {
            function run() { renderAccessCompatibility(roleSelectId, accessSelectId, warnId); }
            if (qs(roleSelectId)) qs(roleSelectId).onchange = run;
            if (qs(accessSelectId)) qs(accessSelectId).onchange = run;
            run();
        }
        async function showDetails(user, confirming, readOnly) {
            var body = qs('edDetailsBody');
            if (!body || !user) return;
            try {
                var json = await api('/details', {
                    method: 'POST',
                    body: JSON.stringify({
                        finance_user_id: uInt(user.finance_user_id),
                        erp_user_id: uInt(user.erp_user_id),
                        email: user.work_email || user.external_email || ''
                    })
                });
                var payload = json.data || json;
                var emp = payload.employee || (payload.data && payload.data.employee) || null;
                if (emp) {
                    user = Object.assign({}, user, emp);
                }
            } catch (e) {}
            state.detailsUser = user;
            state.confirming = !!confirming;
            var locked = !!readOnly && !state.confirming;
            var lock = locked ? ' disabled' : '';
            var mainId = (parseInt(user.main_user_id || user.external_user_id || 0, 10) || 0);
            var accessUnlocked = !locked && String(user.identity_status || '').toLowerCase() === 'verified';
            var accessLock = accessUnlocked ? '' : ' disabled';
            var canLogin = accessUnlocked && (String(user.can_login) === '1' || user.can_login === 1);
            var status = String(user.status || 'active').toLowerCase();
            var roleIds = user.role_ids_array || [];
            var selectedRole = (roleIds && roleIds[0]) || user.role_id || '';
            var titleEl = document.querySelector('#edDetailsModal h2');
            var subEl = document.querySelector('#edDetailsModal .ed-modal-head p');
            if (titleEl) titleEl.textContent = state.confirming ? 'Confirm Employee' : (locked ? 'Employee details' : 'Edit Employee');
            if (subEl) subEl.textContent = state.confirming
                ? 'Review the Factor account. Finance access can be ticked only when the account is verified.'
                : (locked
                    ? 'Read-only employee record. Use Edit to change Finance details.'
                    : 'Edit name, email, role, and work details. Finance access stays locked until the eFactor account is verified.');
            body.innerHTML = '<form id="edDetailsForm">' +
                '<div class="ed-section"><h3>Verify eFactor</h3>' +
                '<p class="ed-hint">Verify with Factor ID, email, full name, or phone. Any one field is enough.</p>' +
                '<div class="ed-grid">' +
                '<div class="ed-field"><label for="edEditFactorId">Factor / Main User ID</label>' +
                '<input type="text" id="edEditFactorId" inputmode="numeric" pattern="[0-9]*" autocomplete="off" value="' + esc(mainId > 0 ? String(mainId) : '') + '" placeholder="e.g. 177"' + lock + '></div>' +
                '<div class="ed-field"><label for="edEditPhone">Phone</label>' +
                '<input type="text" id="edEditPhone" name="phone" value="' + esc(user.phone || '') + '" placeholder="Phone number"' + lock + '></div>' +
                '<div class="ed-field full"><label for="edEditName">Full Name *</label>' +
                '<input type="text" id="edEditName" name="display_name" value="' + esc(user.display_name || '') + '" required' + lock + '></div>' +
                '<div class="ed-field full"><label for="edEditEmail">Email *</label>' +
                '<input type="email" id="edEditEmail" name="email" value="' + esc(user.work_email || user.external_email || '') + '" required' + lock + '></div>' +
                (locked ? '' : ('<div class="ed-field full">' +
                '<button type="button" class="ed-btn ed-btn-primary" id="edEditVerifyBtn">Verify eFactor</button>' +
                (user.can_invite || user.can_resend ? ' <button type="button" class="ed-btn" id="edEditInviteBtn">' + (user.can_resend ? 'Resend Invitation' : 'Send App Invitation') + '</button>' : '') +
                '</div>')) +
                '<div class="ed-field full"><div class="ed-lookup-note" id="edEditLookupNote"></div></div>' +
                '<div class="ed-field full"><div class="ed-identity-card" id="edEditIdentityCard"></div></div>' +
                '</div></div>' +
                '<div class="ed-section"><h3>Contact details</h3>' +
                '<p class="ed-hint">Name, role, and work details stay in Finance. User access level is written to Factor only when Finance access is ticked for a verified account.</p>' +
                '<div class="ed-grid">' +
                '<div class="ed-field"><label for="edEditDepartment">Department</label>' +
                '<select id="edEditDepartment" name="department"' + lock + '>' + departmentOptionsHtml(user.department || '') + '</select></div>' +
                '<div class="ed-field"><label for="edEditDesignation">Designation</label>' +
                '<input type="text" id="edEditDesignation" name="designation" value="' + esc(user.designation || user.role_title || '') + '"' + lock + '></div>' +
                '<div class="ed-field"><label for="edEditRoleId">Finance Role</label>' +
                '<select id="edEditRoleId" name="role_id"' + lock + '>' + roleOptionsHtml(selectedRole) + '</select></div>' +
                '<div class="ed-field"><label for="edEditAccessLevel">User access level</label>' +
                '<select id="edEditAccessLevel" name="access_level"' + accessLock + '>' + accessOptionsHtml(accessUnlocked ? (user.access_level || '') : '') + '</select>' +
                '<small>Available after the eFactor account is verified.</small></div>' +
                '<div class="ed-field full"><div class="ed-lookup-note" id="edEditAccessWarn"></div></div>' +
                '<div class="ed-field"><label for="edEditBranch">Branch</label>' +
                '<select id="edEditBranch" name="branch_id"' + lock + '>' + branchOptionsHtml(user.branch_id || 0) + '</select></div>' +
                '<div class="ed-field"><label for="edEditStatus">Finance status</label>' +
                '<select id="edEditStatus" name="status"' + lock + '>' +
                '<option value="active"' + selectedAttr(status, 'active') + '>Active</option>' +
                '<option value="inactive"' + selectedAttr(status, 'inactive') + '>Inactive</option>' +
                '</select></div>' +
                '<div class="ed-field full"><label>Finance module access</label>' +
                '<label class="ed-check"><input type="checkbox" id="edEditCanLogin"' + (canLogin ? ' checked' : '') + accessLock + '> Allow Finance module access</label></div>' +
                '</div></div>' +
                '<div class="ed-section"><h3>Identity status</h3>' +
                '<dl class="ed-identity-card is-show" style="display:grid;">' +
                '<dt>eFactor status</dt><dd>' + esc(user.identity_label || '—') + '</dd>' +
                '<dt>Invitation</dt><dd>' + esc(user.invitation_status || '—') + '</dd>' +
                '<dt>Login</dt><dd>' + esc(user.login_label || '—') + '</dd>' +
                '<dt>First login</dt><dd>' + esc(formatWhen(user.first_login_at)) + '</dd>' +
                '<dt>Last login</dt><dd>' + esc(formatWhen(user.last_login_at)) + '</dd>' +
                '<dt>User access level</dt><dd>' + esc(user.access_level || '—') + '</dd>' +
                '<dt>Finance role</dt><dd>' + esc(user.role_names || 'Unassigned') + '</dd>' +
                '<dt>Finance module</dt><dd>' + esc(user.finance_access_label || '') + '</dd>' +
                '</dl></div>' +
                '<div class="ed-field full"><div class="ed-lookup-note" id="edDetailsSaveError"></div></div>' +
                '<div class="ed-modal-foot" style="padding:0;border:0;">' +
                '<button type="button" class="ed-btn" data-ed-close="details">Close</button>' +
                ((!locked && state.canDelete) ? '<button type="button" class="ed-btn ed-btn-danger" id="edDetailsDeleteBtn">Delete Employee</button>' : '') +
                (locked ? '' : '<button type="submit" class="ed-btn ed-btn-primary" id="edDetailsSaveBtn">' + (state.confirming ? 'Confirm & Save' : 'Save changes') + '</button>') +
                '</div></form>';
            state.detailsVerified = String(user.identity_status || '').toLowerCase() === 'verified' || !!state.confirming;
            bindEditIdentityActions();
            bindAccessCompatibility('edEditRoleId', 'edEditAccessLevel', 'edEditAccessWarn');
            if (qs('edDetailsDeleteBtn')) {
                qs('edDetailsDeleteBtn').onclick = function () {
                    closeNamedModal('edDetailsModal');
                    openDeleteModal(user);
                };
            }
            openNamedModal('edDetailsModal');
            if (state.confirming && qs('edEditVerifyBtn') && (mainId > 0 || String((qs('edEditEmail') || {}).value || '').trim())) {
                setTimeout(function () {
                    if (qs('edEditVerifyBtn')) qs('edEditVerifyBtn').click();
                }, 0);
            }
        }
        function bindEditIdentityActions() {
            if (qs('edEditVerifyBtn')) {
                qs('edEditVerifyBtn').onclick = async function () {
                    var note = qs('edEditLookupNote');
                    var card = qs('edEditIdentityCard');
                    var raw = String((qs('edEditFactorId') || {}).value || '').replace(/[^\d]/g, '');
                    var id = parseInt(raw, 10) || 0;
                    var email = String((qs('edEditEmail') || {}).value || '').trim();
                    var phone = String((qs('edEditPhone') || {}).value || '').trim();
                    var name = String((qs('edEditName') || {}).value || '').trim();
                    if (!id && !email && !phone && !name) {
                        if (note) {
                            note.className = 'ed-lookup-note is-show';
                            note.textContent = 'Enter a Factor ID, email, full name, or phone, then Verify.';
                        }
                        return;
                    }
                    if (note) {
                        note.className = 'ed-lookup-note is-show';
                        note.textContent = 'Verifying eFactor identity…';
                    }
                    try {
                        var json = await api('/verify-factor', {
                            method: 'POST',
                            body: JSON.stringify({
                                external_user_id: id,
                                email: email,
                                phone: phone,
                                name: name
                            })
                        });
                        var data = json.data || {};
                        var user = data.user || {};
                        var returnedId = parseInt(user.main_user_id || user.external_user_id || 0, 10) || 0;
                        if (id > 0 && data.found && returnedId > 0 && returnedId !== id) {
                            data.found = false;
                            data.usable = false;
                        }
                        state.detailsVerified = !!(data.found && data.usable);
                        setEditAccessLock(state.detailsVerified);
                        if (data.found && returnedId > 0 && qs('edEditFactorId')) {
                            qs('edEditFactorId').value = String(returnedId);
                        }
                        if (data.found && user.email && qs('edEditEmail')) {
                            qs('edEditEmail').value = user.email;
                        }
                        if (data.found && (user.display_name || user.full_name) && qs('edEditName')) {
                            qs('edEditName').value = user.display_name || user.full_name;
                        }
                        if (data.found && user.phone && qs('edEditPhone')) {
                            qs('edEditPhone').value = user.phone;
                        }
                        if (card) {
                            card.className = 'ed-identity-card is-show' + (data.found ? '' : ' warn');
                            card.innerHTML = identityCardHtml(data);
                        }
                        if (note) {
                            note.textContent = state.detailsVerified
                                ? 'eFactor account verified. Choose a user access level, then tick Finance access to save it.'
                                : ((data.message || 'No eFactor account found.') + ' Finance access stays off.');
                        }
                    } catch (err) {
                        state.detailsVerified = false;
                        setEditAccessLock(false);
                        if (note) note.textContent = err.message || 'Unable to verify right now.';
                    }
                };
            }
            if (qs('edEditInviteBtn')) {
                qs('edEditInviteBtn').onclick = async function () {
                    var user = state.detailsUser;
                    if (!user) return;
                    try {
                        var json = await inviteEmployees([user], !!user.can_resend);
                        showStatus(json.message || 'Invitation sent.', true);
                        closeNamedModal('edDetailsModal');
                        await loadData();
                    } catch (err) {
                        showStatus(err.message, false);
                        try { await loadData(); } catch (e) {}
                    }
                };
            }
        }
        function openDeleteModal(user) {
            if (!state.canDelete || !user) {
                showStatus('You do not have permission to delete employees.', false);
                return;
            }
            if (uInt(user.finance_user_id) <= 0 && uInt(user.erp_user_id) <= 0 && uInt(user.external_user_id || user.main_user_id) <= 0 && !String(user.work_email || user.external_email || '').trim()) {
                showStatus('This employee could not be identified for delete.', false);
                return;
            }
            state.detailsUser = user;
            var body = qs('edDeleteBody');
            if (body) {
                body.innerHTML = '<p><strong>' + esc(user.display_name || 'Employee') + '</strong></p>' +
                    '<p class="ed-sub">' + esc(user.work_email || user.external_email || '') + '</p>' +
                    '<p>This will remove this employee from Finance and revoke/remove the applicable ERP company/Finance access.</p>' +
                    '<p>Their E-Factor account will NOT be deleted.</p>';
            }
            openNamedModal('edDeleteModal');
        }
        async function confirmDeleteEmployee() {
            var user = state.detailsUser;
            var btn = qs('edDeleteConfirmBtn');
            if (!state.canDelete || !user) {
                showStatus('You do not have permission to delete employees.', false);
                return;
            }
            if (state.deleting) return;
            state.deleting = true;
            if (btn) btn.disabled = true;
            var payload = {
                finance_user_id: uInt(user.finance_user_id),
                erp_user_id: uInt(user.erp_user_id),
                external_user_id: uInt(user.external_user_id || user.main_user_id),
                email: user.work_email || user.external_email || ''
            };
            try {
                var json = null;
                var paths = ['/offboard-employee', '/delete-employee', '/delete_employee'];
                var lastErr = null;
                for (var i = 0; i < paths.length; i++) {
                    try {
                        json = await api(paths[i], { method: 'POST', body: JSON.stringify(payload) });
                        lastErr = null;
                        break;
                    } catch (err) {
                        lastErr = err;
                        if (String(err.message || '').indexOf('(404)') === -1 && String(err.message || '').indexOf('Not Found') === -1) {
                            throw err;
                        }
                    }
                }
                if (!json) {
                    throw lastErr || new Error('Delete route was not found on the server. Upload app/Config/FinanceRoutes.php.');
                }
                closeNamedModal('edDeleteModal');
                showStatus(json.message || 'Employee deleted.', true);
                await loadData();
            } catch (err) {
                showStatus(err.message, false);
            } finally {
                state.deleting = false;
                if (btn) btn.disabled = false;
            }
        }
        async function saveDetails() {
            var user = state.detailsUser;
            var saveErr = qs('edDetailsSaveError');
            if (saveErr) {
                saveErr.className = 'ed-lookup-note';
                saveErr.textContent = '';
            }
            if (!user) {
                var msg = 'This employee cannot be edited yet.';
                if (saveErr) { saveErr.className = 'ed-lookup-note is-show'; saveErr.textContent = msg; }
                showStatus(msg, false);
                return;
            }
            var btn = qs('edDetailsSaveBtn');
            if (btn) btn.disabled = true;
            try {
                var editAccess = qs('edEditAccessLevel');
                var editTick = qs('edEditCanLogin');
                var editUnlocked = !!(editAccess && !editAccess.disabled);
                var turningOn = !!(editTick && editTick.checked && String(user.can_login) !== '1' && user.can_login !== 1);
                if (editUnlocked && turningOn && !String((editAccess && editAccess.value) || '')) {
                    var needLevel = 'Select a user access level before ticking Finance access.';
                    if (saveErr) { saveErr.className = 'ed-lookup-note is-show'; saveErr.textContent = needLevel; }
                    showStatus(needLevel, false);
                    if (btn) btn.disabled = false;
                    return;
                }
                var json = await api('/update-employee', {
                    method: 'POST',
                    body: JSON.stringify({
                        finance_user_id: parseInt(user.finance_user_id || '0', 10) || 0,
                        erp_user_id: parseInt(user.erp_user_id || '0', 10) || 0,
                        external_user_id: parseInt(String((qs('edEditFactorId') || {}).value || user.external_user_id || user.main_user_id || '').replace(/[^\d]/g, ''), 10) || 0,
                        confirm_identity: 0,
                        display_name: qs('edEditName').value.trim(),
                        email: qs('edEditEmail').value.trim(),
                        phone: qs('edEditPhone').value.trim(),
                        department: qs('edEditDepartment').value,
                        designation: qs('edEditDesignation').value.trim(),
                        role_id: parseInt((qs('edEditRoleId') && qs('edEditRoleId').value) || '0', 10) || 0,
                        access_level: editUnlocked ? String(editAccess.value || '') : '',
                        branch_id: parseInt(qs('edEditBranch').value || '0', 10) || 0,
                        status: qs('edEditStatus').value,
                        can_login: (editUnlocked && editTick && editTick.checked) ? 1 : 0,
                        invitation_status: user.invitation_status || '',
                        identity_status: user.identity_status || ''
                    })
                });
                closeNamedModal('edDetailsModal');
                showStatus(json.message || 'Employee details saved.', true);
                await loadData();
            } catch (err) {
                if (saveErr) {
                    saveErr.className = 'ed-lookup-note is-show';
                    saveErr.textContent = err.message || 'Save failed.';
                }
                showStatus(err.message, false);
            } finally {
                if (btn) btn.disabled = false;
            }
        }
        function openBulkModal(resend) {
            var selected = selectedUsers();
            var inviteable = selected.filter(function (u) {
                return resend ? u.can_resend : (u.can_invite || u.can_resend || (String(u.identity_label) !== 'Verified' && String(u.identity_label) !== 'Verified User'));
            });
            var skipped = selected.length - inviteable.length;
            state.bulkResend = !!resend;
            state.bulkTargets = inviteable;
            qs('edBulkModalSummary').textContent = inviteable.length + ' employees selected' + (skipped ? ('. ' + skipped + ' verified employee skipped.') : '');
            qs('edBulkModalBody').innerHTML = inviteable.map(function (u) {
                return '<div><strong>' + esc(u.display_name || '') + '</strong><div class="ed-sub">' + esc(u.work_email || '') + '</div></div>';
            }).join('') || '<p>No employees to invite.</p>';
            qs('edBulkConfirmBtn').textContent = (resend ? 'Resend ' : 'Send ') + inviteable.length + ' Invitation' + (inviteable.length === 1 ? '' : 's');
            qs('edBulkConfirmBtn').disabled = !inviteable.length;
            openNamedModal('edBulkModal');
        }

        if (qs('edRefreshBtn')) qs('edRefreshBtn').addEventListener('click', loadData);
        if (qs('edSyncFactorBtn')) qs('edSyncFactorBtn').addEventListener('click', async function () {
            var btn = qs('edSyncFactorBtn');
            btn.disabled = true;
            showStatus('Reloading ERP Finance directory…', true);
            try {
                var json = await api('/refresh-from-factor', { method: 'POST', body: JSON.stringify({}) });
                var data = json.data || {};
                showStatus((json.message || 'Reloaded.') + ' Users: ' + (data.updated_count || 0), true);
                await loadData();
            } catch (err) {
                showStatus(err.message, false);
            } finally {
                btn.disabled = false;
            }
        });
        if (qs('edSearch')) qs('edSearch').addEventListener('input', renderTable);
        if (qs('edIdentityFilter')) qs('edIdentityFilter').addEventListener('change', renderTable);
        if (qs('edAddEmployeeBtn')) qs('edAddEmployeeBtn').addEventListener('click', function () {
            qs('edEmployeeForm').reset();
            lookupSeq += 1;
            clearVerification();
            if (qs('edCanLogin')) qs('edCanLogin').checked = false;
            setAddAccessLock(false);
            applyLookups();
            refreshSaveEnabled();
            bindAccessCompatibility('edRoleId', 'edAccessLevel', 'edAddAccessWarn');
            openModal();
        });
        if (qs('edVerifyBtn')) qs('edVerifyBtn').addEventListener('click', lookupFactorUser);
        if (qs('edInviteBtn')) {
            qs('edInviteBtn').addEventListener('click', async function () {
                var btn = qs('edInviteBtn');
                if (btn) btn.disabled = true;
                try {
                    var json = await api('/send-invitation', {
                        method: 'POST',
                        body: JSON.stringify({
                            email: qs('edEmail').value.trim(),
                            display_name: qs('edDisplayName').value.trim(),
                            phone: qs('edPhone').value.trim(),
                            department: qs('edDepartment').value,
                            designation: qs('edDesignation').value.trim(),
                            role_id: parseInt(qs('edRoleId').value || '0', 10) || 0,
                            access_level: '',
                            branch_id: parseInt(qs('edBranchId').value || '0', 10) || 0,
                            can_login: 0,
                            status: qs('edStatus').value
                        })
                    });
                    showStatus(json.message || 'Invitation sent successfully.', true);
                    closeModal();
                    await loadData();
                } catch (err) {
                    showStatus(err.message, false);
                    try { await loadData(); } catch (e) {}
                } finally {
                    if (btn) btn.disabled = false;
                }
            });
        }
        document.querySelectorAll('[data-ed-close]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                closeModal();
                closeNamedModal('edDetailsModal');
                closeNamedModal('edBulkModal');
                closeNamedModal('edDeleteModal');
            });
        });
        qs('edEmployeeModal').addEventListener('click', function (e) {
            if (e.target === qs('edEmployeeModal')) closeModal();
        });
        if (qs('edDetailsModal')) {
            qs('edDetailsModal').addEventListener('click', function (e) {
                if (e.target === qs('edDetailsModal')) closeNamedModal('edDetailsModal');
                if (e.target.closest('[data-ed-close="details"]')) closeNamedModal('edDetailsModal');
            });
            qs('edDetailsModal').addEventListener('submit', function (e) {
                if (e.target && e.target.id === 'edDetailsForm') {
                    e.preventDefault();
                    saveDetails();
                }
            });
        }
        if (qs('edBulkModal')) {
            qs('edBulkModal').addEventListener('click', function (e) {
                if (e.target === qs('edBulkModal')) closeNamedModal('edBulkModal');
            });
        }
        if (qs('edDeleteModal')) {
            qs('edDeleteModal').addEventListener('click', function (e) {
                if (e.target === qs('edDeleteModal')) closeNamedModal('edDeleteModal');
            });
        }
        if (qs('edDeleteConfirmBtn')) {
            qs('edDeleteConfirmBtn').addEventListener('click', confirmDeleteEmployee);
        }
        qs('edExternalUserId').addEventListener('input', function () {
            lookupSeq += 1;
            clearVerification();
        });
        qs('edEmail').addEventListener('input', function () {
            lookupSeq += 1;
            clearVerification();
        });
        if (qs('edDisplayName')) qs('edDisplayName').addEventListener('input', refreshSaveEnabled);
        if (qs('edEmail')) qs('edEmail').addEventListener('input', refreshSaveEnabled);
        if (qs('edEmail')) qs('edEmail').addEventListener('change', refreshSaveEnabled);
        qs('edTableBody').addEventListener('click', async function (e) {
            var copy = e.target.closest('[data-copy]');
            if (copy) {
                var value = copy.getAttribute('data-copy') || '';
                if (navigator.clipboard && value) navigator.clipboard.writeText(value);
                showStatus('Factor / Main User ID copied.', true);
                return;
            }
            var select = e.target.closest('[data-select]');
            if (select) {
                state.selected[select.getAttribute('data-select')] = select.checked;
                renderBulkBar();
                return;
            }
            var details = e.target.closest('[data-details]');
            var editBtn = e.target.closest('[data-edit]');
            if (editBtn) {
                await showDetails(findUser(editBtn.getAttribute('data-edit')), false, false);
                return;
            }
            if (details) {
                await showDetails(findUser(details.getAttribute('data-details')), false, true);
                return;
            }
            var confirmBtn = e.target.closest('[data-confirm]');
            if (confirmBtn) {
                var userC = findUser(confirmBtn.getAttribute('data-confirm'));
                if (!userC) return;
                await showDetails(userC, true, false);
                return;
            }
            var deleteBtn = e.target.closest('[data-delete]');
            if (deleteBtn) {
                openDeleteModal(findUser(deleteBtn.getAttribute('data-delete')));
                return;
            }
            var invite = e.target.closest('[data-invite]');
            if (invite) {
                var user = findUser(invite.getAttribute('data-invite'));
                if (!user) return;
                invite.disabled = true;
                try {
                    var json = await inviteEmployees([user], false);
                    showStatus(json.message || 'Invitation sent successfully.', true);
                    await loadData();
                } catch (err) {
                    showStatus(err.message, false);
                    try { await loadData(); } catch (e) {}
                } finally {
                    invite.disabled = false;
                }
                return;
            }
            var resend = e.target.closest('[data-resend]');
            if (resend) {
                var userR = findUser(resend.getAttribute('data-resend'));
                if (!userR) return;
                resend.disabled = true;
                try {
                    var jsonR = await inviteEmployees([userR], true);
                    showStatus(jsonR.message || 'Invitation resent.', true);
                    await loadData();
                } catch (err) {
                    showStatus(err.message, false);
                    try { await loadData(); } catch (e) {}
                } finally {
                    resend.disabled = false;
                }
            }
        });
        if (qs('edSelectAll')) {
            qs('edSelectAll').addEventListener('change', function () {
                var on = qs('edSelectAll').checked;
                filteredUsers().forEach(function (u) {
                    var key = userKey(u);
                    if (on) state.selected[key] = true;
                    else delete state.selected[key];
                });
                renderTable();
            });
        }
        if (qs('edBulkInviteBtn')) qs('edBulkInviteBtn').addEventListener('click', function () { openBulkModal(false); });
        if (qs('edBulkResendBtn')) qs('edBulkResendBtn').addEventListener('click', function () { openBulkModal(true); });
        if (qs('edBulkClearBtn')) qs('edBulkClearBtn').addEventListener('click', function () {
            state.selected = {};
            if (qs('edSelectAll')) qs('edSelectAll').checked = false;
            renderTable();
        });
        if (qs('edBulkConfirmBtn')) {
            qs('edBulkConfirmBtn').addEventListener('click', async function () {
                var targets = state.bulkTargets || [];
                qs('edBulkConfirmBtn').disabled = true;
                try {
                    var json = await inviteEmployees(targets, !!state.bulkResend);
                    closeNamedModal('edBulkModal');
                    showStatus(json.message || 'Invitations processed.', true);
                    state.selected = {};
                    await loadData();
                } catch (err) {
                    showStatus(err.message, false);
                } finally {
                    qs('edBulkConfirmBtn').disabled = false;
                }
            });
        }

        qs('edEmployeeForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            var name = qs('edDisplayName').value.trim();
            var email = qs('edEmail').value.trim();
            var saveErr = qs('edAddSaveError');
            if (saveErr) { saveErr.className = 'ed-lookup-note'; saveErr.textContent = ''; }
            if (!name || !email) {
                var need = 'Name and email are required to save the employee.';
                if (saveErr) { saveErr.className = 'ed-lookup-note is-show'; saveErr.textContent = need; }
                showStatus(need, false);
                return;
            }
            var addTick = qs('edCanLogin');
            var addAccess = qs('edAccessLevel');
            if (state.factorReady && addTick && addTick.checked && !String((addAccess && addAccess.value) || '')) {
                var needAccess = 'Select a user access level before ticking Finance access.';
                if (saveErr) { saveErr.className = 'ed-lookup-note is-show'; saveErr.textContent = needAccess; }
                showStatus(needAccess, false);
                return;
            }
            var btn = qs('edSaveEmployeeBtn');
            btn.disabled = true;
            try {
                var payload = {
                    external_user_id: typedFactorId(),
                    display_name: qs('edDisplayName').value.trim(),
                    email: qs('edEmail').value.trim(),
                    phone: qs('edPhone').value.trim(),
                    department: qs('edDepartment').value,
                    designation: qs('edDesignation').value.trim(),
                    access_level: (state.factorReady && addAccess) ? String(addAccess.value || '') : '',
                    role_id: parseInt(qs('edRoleId').value || '0', 10) || 0,
                    branch_id: parseInt(qs('edBranchId').value || '0', 10) || 0,
                    status: qs('edStatus').value,
                    can_login: (state.factorReady && addTick && addTick.checked) ? 1 : 0
                };
                var json = await api('/save-employee', { method: 'POST', body: JSON.stringify(payload) });
                closeModal();
                showStatus(json.message || 'Employee saved in Finance.', true);
                await loadData();
            } catch (err) {
                if (saveErr) {
                    saveErr.className = 'ed-lookup-note is-show';
                    saveErr.textContent = err.message || 'Employee could not be saved.';
                }
                showStatus(err.message, false);
                btn.disabled = false;
            }
        });

        loadData();
    })();
    </script>
</section>
