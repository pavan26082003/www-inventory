<?php
$endpoint = isset($csJsonEndpoint) ? (string) $csJsonEndpoint : '';
$inviteUrl = function_exists('site_url') ? site_url('customer-support/api/access-control/employee-directory/invite') : '';
$verifyUrl = function_exists('site_url') ? site_url('customer-support/api/access-control/employee-directory/verify') : '';
$resendUrl = function_exists('site_url') ? site_url('customer-support/api/access-control/employee-directory/resend') : '';
$refreshUrl = function_exists('site_url') ? site_url('customer-support/api/access-control/employee-directory/refresh') : '';
$addUrl = function_exists('site_url') ? site_url('customer-support/api/access-control/employee-directory/add') : '';
$updateUrl = function_exists('site_url') ? site_url('customer-support/api/access-control/employee-directory/update') : '';
$deleteUrl = function_exists('site_url') ? site_url('customer-support/api/access-control/employee-directory/delete') : '';
$cancelUrl = function_exists('site_url') ? site_url('customer-support/api/access-control/employee-directory/cancel') : '';
?>
<section class="cs-ed-page" id="csEmployeeDirectory">
    <style>
        .cs-ed-page {
            --ed-card: var(--cs-surface, var(--erp-surface, #fff));
            --ed-soft: var(--cs-surface-2, var(--erp-surface-soft, #f8fafc));
            --ed-text: var(--cs-text, var(--erp-text, #0f172a));
            --ed-muted: var(--cs-text-muted, var(--erp-muted, #64748b));
            --ed-line: var(--cs-border, var(--erp-line, #e2e8f0));
            --ed-primary: var(--cs-brand, var(--erp-primary-dark, #1d4ed8));
            --ed-primary-soft: color-mix(in srgb, var(--ed-primary) 14%, var(--ed-card));
            --ed-success: #15803d;
            --ed-danger: #b91c1c;
            --ed-radius: 14px;
            color: var(--ed-text);
            font-family: Outfit, var(--cs-font, var(--inv-font, system-ui, sans-serif));
            font-size: 13px;
        }
        .cs-ed-page * { box-sizing: border-box; }
        .ed-shell { display: grid; gap: 14px; }
        .ed-card { background: var(--ed-card); border: 1px solid var(--ed-line); border-radius: var(--ed-radius); box-shadow: 0 1px 2px rgba(15, 23, 42, .04); }
        .ed-titlebar { padding: 16px 18px; display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; flex-wrap: wrap; }
        .ed-badge { display: inline-flex; padding: 3px 8px; border-radius: 8px; background: var(--ed-primary-soft); border: 1px solid var(--ed-line); font-size: 10.5px; font-weight: 650; letter-spacing: .04em; text-transform: uppercase; color: var(--ed-muted); }
        .ed-titlebar h1 { margin: 8px 0 4px; font-size: 22px; font-weight: 650; letter-spacing: -.01em; }
        .ed-titlebar p, .ed-sub { margin: 0; color: var(--ed-muted); line-height: 1.45; max-width: 68ch; }
        .ed-actions { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
        .ed-btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; min-height: 36px; padding: 0 14px; border-radius: 10px; border: 1px solid var(--ed-line); background: var(--ed-card); color: var(--ed-text); cursor: pointer; font: inherit; font-weight: 650; }
        .ed-btn-primary { background: var(--ed-primary); border-color: var(--ed-primary); color: #fff; }
        .ed-btn-danger { background: transparent; border-color: #fecaca; color: var(--ed-danger); }
        .ed-btn:disabled { opacity: .55; cursor: not-allowed; }
        .ed-kpis { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 10px; padding: 0 18px 16px; }
        .ed-kpi { background: var(--ed-soft); border: 1px solid var(--ed-line); border-radius: 12px; padding: 12px 14px; }
        .ed-kpi span { display: block; color: var(--ed-muted); font-size: 11px; margin-bottom: 4px; }
        .ed-kpi strong { font-size: 20px; font-weight: 700; }
        .ed-status { display: none; margin: 0 18px 14px; padding: 10px 12px; border-radius: 10px; }
        .ed-status.is-show { display: block; }
        .ed-status.ok { background: #dcfce7; color: var(--ed-success); }
        .ed-status.err { background: #fee2e2; color: var(--ed-danger); }
        .ed-toolbar { display: flex; gap: 10px; align-items: center; padding: 12px 18px; border-bottom: 1px solid var(--ed-line); flex-wrap: wrap; }
        .ed-search { min-width: 240px; flex: 1; max-width: 420px; min-height: 36px; padding: 0 12px; border: 1px solid var(--ed-line); border-radius: 10px; background: var(--ed-card); color: var(--ed-text); font: inherit; }
        .ed-filter { min-height: 36px; padding: 0 10px; border: 1px solid var(--ed-line); border-radius: 10px; background: var(--ed-card); color: var(--ed-text); font: inherit; }
        .ed-table-wrap { overflow: auto; }
        .ed-table { width: 100%; border-collapse: collapse; min-width: 1180px; }
        .ed-table th, .ed-table td { padding: 11px 14px; border-bottom: 1px solid var(--ed-line); text-align: left; vertical-align: middle; }
        .ed-table th { font-size: 11px; text-transform: uppercase; letter-spacing: .04em; color: var(--ed-muted); background: var(--ed-soft); font-weight: 650; }
        .ed-name { font-weight: 650; }
        .ed-subline { color: var(--ed-muted); font-size: 12px; margin-top: 2px; }
        .ed-check-cell { width: 36px; }
        .ed-pill { display: inline-flex; align-items: center; min-height: 24px; padding: 0 8px; border-radius: 999px; font-size: 11px; font-weight: 650; border: 1px solid var(--ed-line); background: var(--ed-soft); }
        .ed-pill-ok { color: var(--ed-success); background: #dcfce7; border-color: #bbf7d0; }
        .ed-pill-warn { color: #92400e; background: #ffedd5; border-color: #fed7aa; }
        .ed-pill-bad { color: #991b1b; background: #fee2e2; border-color: #fecaca; }
        .ed-pill-muted { color: var(--ed-muted); }
        .ed-copy { border: 0; background: transparent; color: var(--ed-primary); cursor: pointer; font: inherit; font-weight: 650; padding: 0 4px; }
        .ed-row-btn { min-height: 28px; padding: 0 10px; font-size: 12px; }
        .ed-empty { padding: 36px 18px; text-align: center; color: var(--ed-muted); }
        .ed-modal-backdrop { position: fixed; inset: 0; background: rgba(15, 23, 42, .45); display: none; align-items: flex-start; justify-content: center; padding: 28px 18px; z-index: 12000; overflow: auto; }
        .ed-modal-backdrop.is-open { display: flex; }
        .ed-modal { width: min(760px, 100%); background: var(--ed-card); color: var(--ed-text); border-radius: 16px; border: 1px solid var(--ed-line); box-shadow: 0 24px 60px rgba(15, 23, 42, .25); }
        .ed-modal-head, .ed-modal-foot { padding: 16px 18px; display: flex; justify-content: space-between; gap: 12px; align-items: flex-start; }
        .ed-modal-head { border-bottom: 1px solid var(--ed-line); }
        .ed-modal-foot { border-top: 1px solid var(--ed-line); justify-content: flex-end; }
        .ed-modal-head h2 { margin: 0 0 4px; font-size: 18px; }
        .ed-modal-head p { margin: 0; color: var(--ed-muted); font-size: 12.5px; line-height: 1.45; }
        .ed-modal-body { padding: 16px 18px; display: grid; gap: 16px; }
        .ed-choice { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .ed-choice button { text-align: left; background: var(--ed-soft); }
        .ed-choice button.is-on { border-color: var(--ed-primary); background: var(--ed-primary-soft); }
        .ed-section { border: 1px solid var(--ed-line); border-radius: 12px; padding: 14px; background: var(--ed-soft); }
        .ed-section h3 { margin: 0 0 4px; font-size: 14px; }
        .ed-hint { margin: 0 0 12px; color: var(--ed-muted); font-size: 12px; }
        .ed-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .ed-field { display: grid; gap: 6px; }
        .ed-field.full { grid-column: 1 / -1; }
        .ed-field label { font-size: 12px; font-weight: 650; }
        .ed-field input, .ed-field select { min-height: 38px; padding: 0 11px; border: 1px solid var(--ed-line); border-radius: 10px; background: var(--ed-card); color: var(--ed-text); width: 100%; font: inherit; }
        .ed-field small { color: var(--ed-muted); font-size: 11px; }
        .ed-note { display: none; margin-top: 8px; padding: 8px 10px; border-radius: 8px; background: var(--ed-primary-soft); color: var(--ed-text); font-size: 12px; }
        .ed-note.is-show { display: block; }
        .ed-identity { display: none; border: 1px solid #bbf7d0; background: #f0fdf4; color: #14532d; border-radius: 12px; padding: 12px; }
        .ed-identity.is-show { display: block; }
        .ed-identity.warn { border-color: #fed7aa; background: #fff7ed; color: #9a3412; }
        .ed-identity dl { display: grid; grid-template-columns: 140px 1fr; gap: 4px 10px; margin: 8px 0 0; }
        .ed-identity dt { font-weight: 650; }
        .ed-identity dd { margin: 0; }
        @media (max-width: 1100px) { .ed-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
        @media (max-width: 720px) {
            .ed-kpis, .ed-grid, .ed-choice { grid-template-columns: 1fr; }
            .ed-search { max-width: none; }
        }
    </style>

    <div class="ed-shell">
        <div class="ed-card">
            <div class="ed-titlebar">
                <div>
                    <span class="ed-badge">Administration · Invite &amp; Identity</span>
                    <h1>Employee Directory</h1>
                    <p>Invite a new user, or look up an existing Factor user. A role is saved here. Factor module access is written only after identity, branch, and grant are confirmed.</p>
                    <p class="ed-sub" id="csEdWorkspace" style="margin-top:6px;">Loading the current Customer Support workspace.</p>
                </div>
                <div class="ed-actions">
                    <button type="button" class="ed-btn" id="csEdRefresh">Refresh</button>
                    <button type="button" class="ed-btn" id="csEdReload">Reload Directory</button>
                    <button type="button" class="ed-btn ed-btn-primary" id="csEdAdd">Add Employee</button>
                </div>
            </div>
            <div class="ed-kpis" aria-label="Employee counts">
                <div class="ed-kpi"><span>Total users</span><strong id="csEdStatTotal">0</strong></div>
                <div class="ed-kpi"><span>Active</span><strong id="csEdStatActive">0</strong></div>
                <div class="ed-kpi"><span>With role</span><strong id="csEdStatWithRole">0</strong></div>
                <div class="ed-kpi"><span>Active roles</span><strong id="csEdStatRoles">0</strong></div>
                <div class="ed-kpi"><span>Verified identities</span><strong id="csEdStatVerified">0</strong></div>
                <div class="ed-kpi"><span>Pending invitations</span><strong id="csEdStatPending">0</strong></div>
            </div>
            <div class="ed-status" id="csEdMessage"></div>
        </div>

        <div class="ed-card">
            <form class="ed-toolbar" id="csEdScopeForm">
                <select class="ed-filter" id="csEdScopeBrand" aria-label="Brand"></select>
                <select class="ed-filter" id="csEdScopeBranch" aria-label="Branch"></select>
                <button type="submit" class="ed-btn ed-btn-primary">Enter</button>
                <span class="ed-sub" id="csEdScopeLabel">Choose the brand and branch, then Enter. Employees are listed only for that branch.</span>
            </form>
        </div>

        <div class="ed-card">
            <div class="ed-toolbar">
                <input type="search" class="ed-search" id="csEdSearch" placeholder="Search name, email, Factor ID, role…">
                <select class="ed-filter" id="csEdIdentity" aria-label="Identity status">
                    <option value="">All identities</option>
                    <option value="verified">Verified</option>
                    <option value="needs_verify">Needs Verification</option>
                    <option value="not_registered">Not Registered</option>
                    <option value="invitation_sent">Invitation Sent</option>
                    <option value="inactive">Inactive</option>
                </select>
                <select class="ed-filter" id="csEdRole" aria-label="Role"></select>
                <select class="ed-filter" id="csEdStatus" aria-label="Status">
                    <option value="">All statuses</option>
                    <option value="active">Active</option>
                    <option value="pending">Pending</option>
                    <option value="inactive">Inactive</option>
                    <option value="suspended">Suspended</option>
                </select>
                <span class="ed-sub" id="csEdCount">0 employees</span>
            </div>
            <div class="ed-toolbar" id="csEdBulk" hidden>
                <strong id="csEdBulkCount">0 selected</strong>
                <button type="button" class="ed-btn" id="csEdBulkResend">Resend invitation</button>
                <button type="button" class="ed-btn" id="csEdBulkClear">Clear</button>
            </div>
            <div class="ed-table-wrap">
                <table class="ed-table">
                    <thead>
                        <tr>
                            <th class="ed-check-cell"><input type="checkbox" id="csEdSelectAll" aria-label="Select all"></th>
                            <th>Employee</th>
                            <th>Factor ID</th>
                            <th>E-Factor Status</th>
                            <th>Last Login</th>
                            <th>Factor Access</th>
                            <th>Customer Support Role</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="csEdRows"><tr><td class="ed-empty" colspan="9">Loading employees…</td></tr></tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="ed-modal-backdrop" id="csEdAddModal" aria-hidden="true">
        <div class="ed-modal" role="dialog" aria-modal="true" aria-labelledby="csEdAddTitle">
            <div class="ed-modal-head">
                <div>
                    <h2 id="csEdAddTitle">Add Employee</h2>
                    <p>Existing Factor users can be verified and granted. New users stay as invitations until they register and a grant is confirmed.</p>
                </div>
                <button type="button" class="ed-btn" data-ed-close="add">Close</button>
            </div>
            <div class="ed-modal-body">
                <div class="ed-choice">
                    <button type="button" class="ed-btn is-on" id="csEdChooseExisting"><strong>Existing Factor user</strong><span class="ed-subline">Look up identity, then grant access and a local role.</span></button>
                    <button type="button" class="ed-btn" id="csEdChooseNew"><strong>New user / invitation</strong><span class="ed-subline">Save a pending invitation. No Factor grant yet.</span></button>
                </div>
                <form id="csEdExistingForm">
                    <div class="ed-section">
                        <h3>Verify Factor</h3>
                        <p class="ed-hint">Lookup is read-only. It does not create membership or module access.</p>
                        <div class="ed-grid">
                            <div class="ed-field"><label for="csEdFactorId">Factor / Main User ID</label><input id="csEdFactorId" inputmode="numeric" placeholder="e.g. 177"></div>
                            <div class="ed-field"><label for="csEdFactorEmail">Work email</label><input id="csEdFactorEmail" type="email"></div>
                            <div class="ed-field full">
                                <button type="button" class="ed-btn ed-btn-primary" id="csEdLookup">Verify Factor</button>
                                <div class="ed-note" id="csEdLookupNote"></div>
                                <div class="ed-identity" id="csEdIdentityCard"></div>
                            </div>
                        </div>
                    </div>
                    <div class="ed-section">
                        <h3>Access and role</h3>
                        <p class="ed-hint">The Factor level is the module grant. The Customer Support role is stored only in this workspace.</p>
                        <div class="ed-grid">
                            <div class="ed-field">
                                <label for="csEdFactorLevel">Factor access level</label>
                                <select id="csEdFactorLevel">
                                    <option value="viewer" selected>Viewer</option>
                                    <option value="operator">Operator</option>
                                    <option value="manager">Manager</option>
                                    <option value="admin">Admin</option>
                                    <option value="owner">Owner</option>
                                    <option value="restricted">Restricted</option>
                                </select>
                            </div>
                            <div class="ed-field"><label for="csEdAddRole">Customer Support role</label><select id="csEdAddRole"></select></div>
                            <div class="ed-field"><label for="csEdAddBranch">Branch</label><select id="csEdAddBranch"></select></div>
                            <div class="ed-field full">
                                <label style="display:flex;gap:8px;align-items:center;font-weight:500;"><input type="checkbox" id="csEdConfirmGrant"> I confirm the Factor Customer Support grant for this employee</label>
                            </div>
                        </div>
                    </div>
                </form>
                <form id="csEdInviteForm" hidden>
                    <div class="ed-section">
                        <h3>Invitation</h3>
                        <p class="ed-hint">This does not create a Factor account and does not grant module access.</p>
                        <div class="ed-grid">
                            <div class="ed-field"><label for="csEdName">Full name</label><input id="csEdName" required></div>
                            <div class="ed-field"><label for="csEdEmail">Email</label><input id="csEdEmail" type="email" required></div>
                            <div class="ed-field"><label for="csEdPhone">Phone</label><input id="csEdPhone"></div>
                            <div class="ed-field"><label for="csEdDesignation">Designation</label><input id="csEdDesignation"></div>
                            <div class="ed-field"><label for="csEdInviteRole">Intended role</label><select id="csEdInviteRole"></select></div>
                            <div class="ed-field"><label for="csEdInviteBranch">Branch</label><select id="csEdInviteBranch"></select></div>
                            <div class="ed-field full"><label style="display:flex;gap:8px;align-items:center;font-weight:500;"><input type="checkbox" id="csEdSendNow"> Send invitation email now</label></div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="ed-modal-foot">
                <button type="button" class="ed-btn" data-ed-close="add">Close</button>
                <button type="button" class="ed-btn ed-btn-primary" id="csEdSaveAdd">Grant access</button>
            </div>
        </div>
    </div>

    <div class="ed-modal-backdrop" id="csEdDetailsModal" aria-hidden="true">
        <div class="ed-modal" role="dialog" aria-modal="true">
            <div class="ed-modal-head">
                <div>
                    <h2 id="csEdDetailsTitle">Employee details</h2>
                    <p>Factor identity is shown as returned. Editing changes Customer Support contact details only.</p>
                </div>
                <button type="button" class="ed-btn" data-ed-close="details">Close</button>
            </div>
            <div class="ed-modal-body" id="csEdDetailsBody"></div>
        </div>
    </div>

    <div class="ed-modal-backdrop" id="csEdEditModal" aria-hidden="true">
        <div class="ed-modal" role="dialog" aria-modal="true">
            <form id="csEdEditForm">
                <div class="ed-modal-head">
                    <div>
                        <h2>Edit employee</h2>
                        <p>Name, email, phone, and designation only. The role and Factor grant are not changed here.</p>
                    </div>
                    <button type="button" class="ed-btn" data-ed-close="edit">Close</button>
                </div>
                <div class="ed-modal-body">
                    <input type="hidden" id="csEdEditId">
                    <div class="ed-grid">
                        <div class="ed-field"><label for="csEdEditName">Full name</label><input id="csEdEditName" required></div>
                        <div class="ed-field"><label for="csEdEditEmail">Email</label><input id="csEdEditEmail" type="email"></div>
                        <div class="ed-field"><label for="csEdEditPhone">Phone</label><input id="csEdEditPhone"></div>
                        <div class="ed-field"><label for="csEdEditDesignation">Designation</label><input id="csEdEditDesignation"></div>
                        <div class="ed-field"><label for="csEdEditDepartment">Department</label><input id="csEdEditDepartment"></div>
                    </div>
                </div>
                <div class="ed-modal-foot">
                    <button type="button" class="ed-btn" data-ed-close="edit">Close</button>
                    <button type="submit" class="ed-btn ed-btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>
</section>
<script>
(function () {
    var endpoint = <?= json_encode($endpoint) ?>;
    var inviteUrl = <?= json_encode($inviteUrl) ?>;
    var verifyUrl = <?= json_encode($verifyUrl) ?>;
    var resendUrl = <?= json_encode($resendUrl) ?>;
    var refreshUrl = <?= json_encode($refreshUrl) ?>;
    var addUrl = <?= json_encode($addUrl) ?>;
    var updateUrl = <?= json_encode($updateUrl) ?>;
    var deleteUrl = <?= json_encode($deleteUrl) ?>;
    var cancelUrl = <?= json_encode($cancelUrl) ?>;
    var token = document.querySelector('input[name="rise_csrf_token"]');
    var state = { people: [], roles: [], branches: [], caps: {}, mode: 'existing', scope: { entered: false, brand: '', branch: '' } };

    function text(id, value) { var node = document.getElementById(id); if (node) node.textContent = value; }
    function show(message, ok) {
        var node = document.getElementById('csEdMessage');
        if (!node) return;
        node.className = 'ed-status' + (message ? ' is-show ' + (ok ? 'ok' : 'err') : '');
        node.textContent = message || '';
    }
    function csrf() {
        if (token && token.value) return token.value;
        if (window.csPersonal && window.csPersonal.csrfHash) return window.csPersonal.csrfHash;
        return '';
    }
    function post(url, fields) {
        var body = new FormData();
        Object.keys(fields).forEach(function (key) { body.append(key, fields[key] == null ? '' : fields[key]); });
        var hash = csrf();
        if (hash) body.append('rise_csrf_token', hash);
        return fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Accept': 'application/json' }, body: body }).then(function (res) { return res.json(); });
    }
    function openModal(id) { var node = document.getElementById(id); if (node) { node.classList.add('is-open'); node.setAttribute('aria-hidden', 'false'); } }
    function closeModal(id) { var node = document.getElementById(id); if (node) { node.classList.remove('is-open'); node.setAttribute('aria-hidden', 'true'); } }
    function pill(label) {
        var span = document.createElement('span');
        var value = (label || '').toLowerCase();
        span.className = 'ed-pill';
        if (value === 'verified user' || value === 'active' || value === 'granted') span.className += ' ed-pill-ok';
        else if (value === 'needs to verify' || value === 'not registered' || value === 'invitation link sent' || value === 'pending' || value === 'not granted' || value === 'not confirmed') span.className += ' ed-pill-warn';
        else if (value === 'inactive' || value === 'suspended' || value === 'removed') span.className += ' ed-pill-bad';
        else span.className += ' ed-pill-muted';
        span.textContent = label || '—';
        return span;
    }
    function fillSelect(select, items, selected, blank, valueKey, labelKey) {
        if (!select) return;
        select.innerHTML = '';
        if (blank !== null) {
            var empty = document.createElement('option');
            empty.value = '';
            empty.textContent = blank;
            select.appendChild(empty);
        }
        (items || []).forEach(function (item) {
            var option = document.createElement('option');
            option.value = item[valueKey];
            option.textContent = item[labelKey] || item[valueKey];
            if (String(selected || '') === String(option.value)) option.selected = true;
            select.appendChild(option);
        });
    }
    function roleOptions(select) {
        var roles = (state.roles || []).filter(function (role) {
            var key = (role.role_key || '').toLowerCase();
            return key !== 'owner' && key !== 'customer';
        });
        fillSelect(select, roles, '', 'Select role', 'id', 'role_name');
    }
    function setMode(mode) {
        state.mode = mode;
        var existing = document.getElementById('csEdExistingForm');
        var invite = document.getElementById('csEdInviteForm');
        var save = document.getElementById('csEdSaveAdd');
        if (existing) existing.hidden = mode !== 'existing';
        if (invite) invite.hidden = mode !== 'new';
        if (save) save.textContent = mode === 'existing' ? 'Grant access' : 'Save invitation';
        var left = document.getElementById('csEdChooseExisting');
        var right = document.getElementById('csEdChooseNew');
        if (left) left.classList.toggle('is-on', mode === 'existing');
        if (right) right.classList.toggle('is-on', mode === 'new');
    }
    function filtered() {
        var q = (document.getElementById('csEdSearch').value || '').toLowerCase();
        var identity = document.getElementById('csEdIdentity').value;
        var role = (document.getElementById('csEdRole').value || '').toLowerCase();
        var status = (document.getElementById('csEdStatus').value || '').toLowerCase();
        return state.people.filter(function (person) {
            var blob = ((person.display_name || '') + ' ' + (person.work_email || '') + ' ' + (person.factor_user_id || '') + ' ' + (person.role_name || '')).toLowerCase();
            if (q && blob.indexOf(q) === -1) return false;
            if (identity && person.identity_key !== identity) return false;
                if (role && (person.role_name || '').toLowerCase().indexOf(role) === -1) return false;
            if (status && (person.local_status || '').toLowerCase() !== status) return false;
            return true;
        });
    }
    function button(label, className, handler) {
        var node = document.createElement('button');
        node.type = 'button';
        node.className = 'ed-btn ed-row-btn ' + (className || '');
        node.textContent = label;
        node.addEventListener('click', function (event) { event.stopPropagation(); handler(); });
        return node;
    }
    function draw() {
        var rows = filtered();
        text('csEdCount', rows.length + ' employee' + (rows.length === 1 ? '' : 's'));
        var body = document.getElementById('csEdRows');
        body.innerHTML = '';
        if (!state.scope.entered) {
            body.innerHTML = '<tr><td class="ed-empty" colspan="9">Choose the brand and branch, then Enter. The list shows only that branch.</td></tr>';
            text('csEdCount', 'Branch not opened');
            return;
        }
        if (!rows.length) {
            body.innerHTML = '<tr><td class="ed-empty" colspan="9">No employees are saved for this branch.</td></tr>';
            return;
        }
        rows.forEach(function (person) {
            var tr = document.createElement('tr');
            var check = document.createElement('td');
            check.className = 'ed-check-cell';
            var box = document.createElement('input');
            box.type = 'checkbox';
            box.setAttribute('data-invite', person.invitation_id || '');
            box.setAttribute('aria-label', 'Select ' + (person.display_name || 'employee'));
            box.addEventListener('change', updateBulk);
            check.appendChild(box);
            tr.appendChild(check);

            var who = document.createElement('td');
            var name = document.createElement('div');
            name.className = 'ed-name';
            name.textContent = person.display_name || '—';
            var email = document.createElement('div');
            email.className = 'ed-subline';
            email.textContent = person.work_email || '';
            who.appendChild(name);
            who.appendChild(email);
            tr.appendChild(who);

            var factor = document.createElement('td');
            factor.textContent = person.factor_user_id || '—';
            if (person.factor_user_id) {
                factor.appendChild(document.createTextNode(' '));
                var copy = document.createElement('button');
                copy.type = 'button';
                copy.className = 'ed-copy';
                copy.textContent = 'Copy';
                copy.addEventListener('click', function (event) {
                    event.stopPropagation();
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(String(person.factor_user_id));
                        show('Factor ID copied.', true);
                    }
                });
                factor.appendChild(copy);
            }
            tr.appendChild(factor);

            var identity = document.createElement('td');
            identity.appendChild(pill(person.efactor_status || 'Not confirmed'));
            if (person.login_label) {
                var sub = document.createElement('div');
                sub.className = 'ed-subline';
                sub.textContent = person.login_label;
                identity.appendChild(sub);
            }
            tr.appendChild(identity);

            var login = document.createElement('td');
            login.textContent = person.last_login_at || '—';
            tr.appendChild(login);
            var access = document.createElement('td');
            access.appendChild(pill(person.factor_access || 'Not confirmed'));
            tr.appendChild(access);
            var role = document.createElement('td');
            role.textContent = person.role_name || 'Unassigned';
            tr.appendChild(role);
            var status = document.createElement('td');
            status.appendChild(pill(person.local_status || 'inactive'));
            tr.appendChild(status);

            var actions = document.createElement('td');
            var wrap = document.createElement('div');
            wrap.className = 'ed-actions';
            wrap.appendChild(button('Details', '', function () { openDetails(person); }));
            if (person.id) {
                wrap.appendChild(button('Edit', '', function () { openEdit(person); }));
                if ((person.role_key || '').toLowerCase() !== 'owner') {
                    wrap.appendChild(button('Delete', 'ed-btn-danger', function () { removePerson(person); }));
                }
            }
            if (person.invitation_id) {
                wrap.appendChild(button('Resend', '', function () { invitation(resendUrl, person.invitation_id, 'Invitation was not sent.'); }));
                wrap.appendChild(button('Refresh', '', function () { invitation(refreshUrl, person.invitation_id, 'Refresh did not complete.'); }));
                wrap.appendChild(button('Cancel', 'ed-btn-danger', function () { invitation(cancelUrl, person.invitation_id, 'Invitation was not cancelled.', true); }));
            } else if (!person.factor_user_id && person.work_email) {
                wrap.appendChild(button('Invite', '', function () { openAdd('new', person); }));
            }
            if (person.factor_user_id && person.identity_key !== 'verified') {
                wrap.appendChild(button('Confirm', '', function () { openAdd('existing', person); }));
            }
            actions.appendChild(wrap);
            tr.appendChild(actions);
            body.appendChild(tr);
        });
    }
    function openDetails(person) {
        var body = document.getElementById('csEdDetailsBody');
        var rows = [
            ['Name', person.display_name || '—'],
            ['Email', person.work_email || '—'],
            ['Factor ID', person.factor_user_id || '—'],
            ['E-Factor status', person.efactor_status || '—'],
            ['Last login', person.last_login_at || '—'],
            ['Factor access', person.factor_access || '—'],
            ['Customer Support role', person.role_name || 'Unassigned'],
            ['Status', person.local_status || '—'],
            ['Branches', (person.branch_ids && person.branch_ids.length) ? person.branch_ids.join(', ') : '—']
        ];
        body.innerHTML = '';
        var card = document.createElement('div');
        card.className = 'ed-identity is-show';
        var list = document.createElement('dl');
        rows.forEach(function (pair) {
            var dt = document.createElement('dt');
            dt.textContent = pair[0];
            var dd = document.createElement('dd');
            dd.textContent = pair[1];
            list.appendChild(dt);
            list.appendChild(dd);
        });
        card.appendChild(list);
        body.appendChild(card);
        openModal('csEdDetailsModal');
    }
    function openEdit(person) {
        if (!state.caps.can_manage && !state.caps.can_invite) { show('Edit permission is required.', false); return; }
        document.getElementById('csEdEditId').value = person.id || '';
        document.getElementById('csEdEditName').value = person.display_name || '';
        document.getElementById('csEdEditEmail').value = person.work_email || '';
        document.getElementById('csEdEditPhone').value = person.phone || '';
        document.getElementById('csEdEditDesignation').value = person.designation_name || '';
        document.getElementById('csEdEditDepartment').value = person.department_name || '';
        openModal('csEdEditModal');
    }
    function openAdd(mode, person) {
        if (!state.scope.entered || !state.scope.branch) {
            show('Choose the brand and branch, then Enter, before adding an employee.', false);
            return;
        }
        setMode(mode || 'existing');
        if (person) {
            document.getElementById('csEdFactorId').value = person.factor_user_id || '';
            document.getElementById('csEdFactorEmail').value = person.work_email || '';
            document.getElementById('csEdName').value = person.display_name || '';
            document.getElementById('csEdEmail').value = person.work_email || '';
        }
        openModal('csEdAddModal');
    }
    function removePerson(person) {
        if (!state.caps.can_revoke && !state.caps.can_manage) { show('Delete permission is required.', false); return; }
        var ok = window.confirm('Turn off Customer Support access for ' + (person.display_name || 'this employee') + '? The Factor account and module grant are not deleted. The Owner cannot be removed.');
        if (!ok) return;
        post(deleteUrl, { person_id: person.id }).then(function (body) {
            show((body && body.message) || 'The employee was not removed.', !!(body && body.success));
            if (body && body.success) load();
        }).catch(function () { show('The employee was not removed.', false); });
    }
    function invitation(url, id, fail, confirmFirst) {
        if (confirmFirst && !window.confirm('Cancel this invitation? It cannot be reused.')) return;
        post(url, { invitation_id: id }).then(function (body) {
            var data = body && body.data ? body.data : {};
            show((body && (body.message || data.message)) || fail, !!(body && body.success));
            if (body && body.success) load();
        }).catch(function () { show(fail, false); });
    }
    function load(enterNow) {
        if (!endpoint) return;
        var brand = document.getElementById('csEdScopeBrand').value || state.scope.brand || '';
        var branch = document.getElementById('csEdScopeBranch').value || state.scope.branch || '';
        var params = [];
        if (enterNow) {
            state.scope.entered = true;
            state.scope.brand = brand;
            state.scope.branch = branch;
            params.push('entered=1');
            if (brand) params.push('brand_id=' + encodeURIComponent(brand));
            if (branch) params.push('branch_id=' + encodeURIComponent(branch));
        }
        var url = endpoint + (params.length ? ((endpoint.indexOf('?') === -1 ? '?' : '&') + params.join('&')) : '');
        fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(function (res) { return res.json(); })
            .then(function (body) {
                if (!body || !body.success) { show((body && body.message) || 'Unable to load the employee directory.', false); return; }
                var data = body.data || {};
                var workspace = data.workspace || {};
                var counts = data.counts || {};
                var scope = data.directory_scope || {};
                state.people = enterNow ? (data.employees || []) : [];
                state.roles = data.roles || [];
                state.branches = data.branches || [];
                state.caps = data.capabilities || {};
                if (!enterNow) {
                    state.scope.brand = scope.login_brand_id || scope.brand_id || '';
                    state.scope.branch = scope.login_branch_id || scope.branch_id || '';
                    state.scope.entered = false;
                }
                text('csEdWorkspace', (workspace.name || 'Customer Support') + (workspace.factor_brand_code ? (' · ' + workspace.factor_brand_code) : '') + ' · map ' + (workspace.company_ownership || 'unmapped'));
                text('csEdStatTotal', String(enterNow && counts.total != null ? counts.total : 0));
                text('csEdStatActive', String(enterNow ? (counts.active || 0) : 0));
                text('csEdStatWithRole', String(enterNow ? (counts.with_role || 0) : 0));
                text('csEdStatRoles', String(enterNow ? (counts.active_roles || 0) : 0));
                text('csEdStatVerified', String(enterNow ? (counts.verified || 0) : 0));
                text('csEdStatPending', String(enterNow ? (counts.pending || 0) : 0));
                fillSelect(document.getElementById('csEdScopeBrand'), scope.brands || [], state.scope.brand, null, 'id', 'name');
                fillSelect(document.getElementById('csEdScopeBranch'), state.branches, state.scope.branch, 'Select branch', 'id', 'name');
                if (!document.getElementById('csEdScopeBranch').value && state.scope.branch) {
                    document.getElementById('csEdScopeBranch').value = state.scope.branch;
                }
                var roleValue = document.getElementById('csEdRole').value;
                var roleItems = state.roles.map(function (role) { return { id: role.role_name || role.role_key || '', name: role.role_name || role.role_key || '' }; });
                fillSelect(document.getElementById('csEdRole'), roleItems, roleValue, 'All roles', 'id', 'name');
                roleOptions(document.getElementById('csEdAddRole'));
                roleOptions(document.getElementById('csEdInviteRole'));
                fillSelect(document.getElementById('csEdAddBranch'), state.branches, state.scope.branch, null, 'id', 'name');
                fillSelect(document.getElementById('csEdInviteBranch'), state.branches, state.scope.branch, null, 'id', 'name');
                document.getElementById('csEdAddBranch').disabled = true;
                document.getElementById('csEdInviteBranch').disabled = true;
                var add = document.getElementById('csEdAdd');
                if (add) add.disabled = !state.scope.entered || !(state.caps.can_grant || state.caps.can_invite || state.caps.can_manage);
                text('csEdScopeLabel', state.scope.entered
                    ? ('Showing ' + (state.scope.brand || 'this brand') + ' · ' + (state.scope.branch || 'this branch') + '. New employees are saved only here.')
                    : 'Choose the brand and branch, then Enter. Employees are listed only for that branch.');
                draw();
            })
            .catch(function () { show('Unable to load the employee directory.', false); });
    }

    document.getElementById('csEdScopeForm').addEventListener('submit', function (event) {
        event.preventDefault();
        if (!document.getElementById('csEdScopeBranch').value) {
            show('Select a branch, then Enter.', false);
            return;
        }
        load(true);
    });
    document.getElementById('csEdRefresh').addEventListener('click', function () { load(state.scope.entered); });
    document.getElementById('csEdReload').addEventListener('click', function () { load(state.scope.entered); });
    document.getElementById('csEdAdd').addEventListener('click', function () { openAdd('existing'); });
    document.getElementById('csEdChooseExisting').addEventListener('click', function () { setMode('existing'); });
    document.getElementById('csEdChooseNew').addEventListener('click', function () { setMode('new'); });
    document.getElementById('csEdSearch').addEventListener('input', draw);
    ['csEdIdentity', 'csEdRole', 'csEdStatus'].forEach(function (id) {
        document.getElementById(id).addEventListener('change', draw);
    });
    document.querySelectorAll('[data-ed-close]').forEach(function (button) {
        button.addEventListener('click', function () { closeModal(button.getAttribute('data-ed-close') === 'add' ? 'csEdAddModal' : (button.getAttribute('data-ed-close') === 'edit' ? 'csEdEditModal' : 'csEdDetailsModal')); });
    });
    document.getElementById('csEdLookup').addEventListener('click', function () {
        var note = document.getElementById('csEdLookupNote');
        var card = document.getElementById('csEdIdentityCard');
        post(verifyUrl, {
            factor_user_id: document.getElementById('csEdFactorId').value || '',
            email: document.getElementById('csEdFactorEmail').value || '',
            lookup_only: '1'
        }).then(function (body) {
            var data = body && body.data ? body.data : {};
            var employee = data.employee || {};
            note.className = 'ed-note is-show';
            note.textContent = (body && (body.message || data.message)) || 'Lookup did not complete.';
            card.className = 'ed-identity' + ((body && body.success) ? ' is-show' : ' is-show warn');
            card.textContent = '';
            var title = document.createElement('strong');
            title.textContent = (body && body.success) ? 'Identity found. Nothing was saved.' : 'Identity was not confirmed.';
            card.appendChild(title);
            if (employee.display_name || employee.work_email) {
                var line = document.createElement('div');
                line.textContent = (employee.display_name || '') + (employee.work_email ? (' · ' + employee.work_email) : '');
                card.appendChild(line);
            }
        }).catch(function () { note.className = 'ed-note is-show'; note.textContent = 'Lookup could not be completed.'; });
    });
    document.getElementById('csEdSaveAdd').addEventListener('click', function () {
        if (state.mode === 'new') {
            post(inviteUrl, {
                display_name: document.getElementById('csEdName').value || '',
                email: document.getElementById('csEdEmail').value || '',
                phone: document.getElementById('csEdPhone').value || '',
                designation_name: document.getElementById('csEdDesignation').value || '',
                brand_id: state.scope.brand || '',
                role_id: document.getElementById('csEdInviteRole').value || '',
                branch_id: state.scope.branch || '',
                send_invitation: document.getElementById('csEdSendNow').checked ? '1' : '0'
            }).then(function (body) {
                var data = body && body.data ? body.data : {};
                show((body && (body.message || data.message)) || 'Invitation was not saved.', !!(body && body.success));
                if (body && body.success) { closeModal('csEdAddModal'); load(); }
            }).catch(function () { show('Invitation could not be saved.', false); });
            return;
        }
        if (!document.getElementById('csEdConfirmGrant').checked) { show('Confirm the Factor grant before continuing.', false); return; }
        post(addUrl, {
            factor_user_id: document.getElementById('csEdFactorId').value || '',
            email: document.getElementById('csEdFactorEmail').value || '',
            brand_id: state.scope.brand || '',
            role_id: document.getElementById('csEdAddRole').value || '',
            branch_id: state.scope.branch || '',
            access_level: document.getElementById('csEdFactorLevel').value || '',
            confirm_remote_grant: '1'
        }).then(function (body) {
            var data = body && body.data ? body.data : {};
            show((body && (body.message || data.message)) || 'Grant did not complete.', !!(body && body.success && data.activated));
            if (body && body.success && data.activated) { closeModal('csEdAddModal'); load(true); }
        }).catch(function () { show('Grant could not be completed.', false); });
    });
    document.getElementById('csEdEditForm').addEventListener('submit', function (event) {
        event.preventDefault();
        post(updateUrl, {
            person_id: document.getElementById('csEdEditId').value || '',
            display_name: document.getElementById('csEdEditName').value || '',
            email: document.getElementById('csEdEditEmail').value || '',
            phone: document.getElementById('csEdEditPhone').value || '',
            designation_name: document.getElementById('csEdEditDesignation').value || '',
            department_name: document.getElementById('csEdEditDepartment').value || ''
        }).then(function (body) {
            show((body && body.message) || 'The employee was not updated.', !!(body && body.success));
            if (body && body.success) { closeModal('csEdEditModal'); load(); }
        }).catch(function () { show('The employee was not updated.', false); });
    });
    function updateBulk() {
        var selected = document.querySelectorAll('#csEdRows input[type="checkbox"]:checked');
        var bar = document.getElementById('csEdBulk');
        if (bar) bar.hidden = selected.length === 0;
        text('csEdBulkCount', selected.length + ' selected');
    }
    document.getElementById('csEdSelectAll').addEventListener('change', function (event) {
        document.querySelectorAll('#csEdRows input[type="checkbox"]').forEach(function (box) { box.checked = event.target.checked; });
        updateBulk();
    });
    document.getElementById('csEdBulkClear').addEventListener('click', function () {
        document.querySelectorAll('#csEdRows input[type="checkbox"]').forEach(function (box) { box.checked = false; });
        document.getElementById('csEdSelectAll').checked = false;
        updateBulk();
    });
    document.getElementById('csEdBulkResend').addEventListener('click', function () {
        var ids = [];
        document.querySelectorAll('#csEdRows input[type="checkbox"]:checked').forEach(function (box) {
            if (box.getAttribute('data-invite')) ids.push(box.getAttribute('data-invite'));
        });
        if (!ids.length) { show('Select a pending invitation to resend. Employees who already have a Factor account are not invited again.', false); return; }
        var pending = ids.length;
        var failed = 0;
        ids.forEach(function (id) {
            post(resendUrl, { invitation_id: id }).then(function (body) {
                if (!body || !body.success) failed++;
            }).catch(function () { failed++; }).then(function () {
                pending--;
                if (pending === 0) {
                    show(failed ? 'Some invitations were not sent.' : 'Selected invitations were sent.', failed === 0);
                    load();
                }
            });
        });
    });
    load();
})();
</script>
