<?php
$edApiBase = function_exists('site_url') ? site_url('api-guide/admin/team') : '/index.php/api-guide/admin/team';
$edDirectoryUrl = $edApiBase;
$edAuthQuery = isset($finance_auth_query) ? (string) $finance_auth_query : '';
$teamFormMemberId = isset($teamFormMemberId) ? (int) $teamFormMemberId : 0;
$isEdit = $teamFormMemberId > 0;
$pageHeading = $isEdit ? 'Edit Employee' : 'Add Employee';
?>
<section class="ed-form-page" data-ed-form data-member-id="<?= (int) $teamFormMemberId ?>">
    <style>
        .ed-form-page {
            --ed-text: var(--ux-text, var(--ag-text, #2b1745));
            --ed-muted: var(--ux-muted, var(--ag-muted, #7a6b91));
            --ed-line: var(--ux-border, var(--ag-border, #e6ddf3));
            --ed-card: var(--ux-surface, #fff);
            --ed-soft: var(--ux-surface-2, var(--ag-blue-soft, #f8fafc));
            --ed-primary: var(--theme-primary, var(--ag-blue, #7c3aed));
            max-width: 1440px;
            margin: 0 auto;
            color: var(--ed-text);
            font-family: Outfit, "Segoe UI", sans-serif;
        }
        .ed-form-page * { box-sizing: border-box; }
        .ed-form-crumb { display: flex; gap: 8px; align-items: center; margin: 0 0 10px; font-size: 13px; }
        .ed-form-crumb a { color: var(--ed-primary); text-decoration: none; font-weight: 650; }
        .ed-form-page h1 { margin: 0 0 6px; font-size: 22px; font-weight: 750; letter-spacing: -.02em; }
        .ed-form-lead { margin: 0 0 14px; max-width: 70ch; color: var(--ed-muted); line-height: 1.45; font-size: 13px; }
        .ed-form-card {
            border: 1px solid var(--ed-line);
            border-radius: 10px;
            background: var(--ed-soft);
            padding: 16px;
            margin: 0 0 12px;
        }
        .ed-form-card h2 { margin: 0 0 6px; font-size: 16px; font-weight: 700; }
        .ed-form-card .ed-hint { margin: 0 0 14px; color: var(--ed-muted); font-size: 13px; line-height: 1.45; }
        .ed-form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }
        .ed-form-field { display: grid; gap: 6px; min-width: 0; }
        .ed-form-field.full { grid-column: 1 / -1; }
        .ed-form-field label { font-size: 12px; font-weight: 700; }
        .ed-form-field input:not([type="checkbox"]),
        .ed-form-field select {
            width: 100%;
            min-height: 40px;
            padding: 0 12px;
            border: 1px solid var(--ed-line);
            border-radius: 8px;
            background: var(--ed-card);
            color: var(--ed-text);
        }
        .ed-form-field input[readonly] {
            background: var(--ux-surface-3, var(--ed-soft));
            color: var(--ed-muted);
        }
        .ed-form-actions {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin-top: 8px;
            padding-top: 14px;
        }
        .ed-form-page .ed-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 40px;
            padding: 0 16px;
            border-radius: 8px;
            border: 1px solid var(--ed-line);
            background: var(--ed-card);
            color: var(--ed-text);
            text-decoration: none;
            font-weight: 650;
            cursor: pointer;
        }
        .ed-form-page .ed-btn-primary {
            background: var(--theme-primary, var(--ed-primary));
            border-color: var(--theme-primary, var(--ed-primary));
            color: var(--theme-on-primary, #fff);
        }
        .ed-verify-actions { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
        .ed-form-page .ed-btn:disabled { opacity: .55; cursor: not-allowed; }
        #edSoftwareList {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px 14px;
        }
        .ed-form-page .ed-check {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
            margin: 0;
            padding: 10px 12px;
            border: 1px solid var(--ed-line);
            border-radius: 6px;
            background: var(--ed-card);
            font-weight: 600;
            cursor: pointer;
        }
        .ed-form-page .ed-check input {
            width: 18px;
            height: 18px;
            flex: 0 0 auto;
            margin: 0;
            accent-color: var(--theme-primary, var(--ed-primary));
        }
        .ed-form-page .ed-check:has(input:checked) {
            border-color: var(--theme-primary, var(--ed-primary));
            background: var(--theme-soft-bg, var(--ed-primary-soft, #f3e8ff));
        }
        .ed-lookup-note, .ed-identity-card { display: none; margin-top: 10px; }
        .ed-lookup-note.is-show, .ed-identity-card.is-show { display: block; }
        .ed-lookup-note {
            padding: 10px 12px;
            border-radius: 8px;
            background: var(--theme-soft-bg, var(--ed-soft));
            color: var(--ed-text);
        }
        .ed-identity-card {
            border: 1px solid var(--ed-line);
            border-radius: 8px;
            padding: 12px;
            background: var(--ed-card);
        }
        .ed-identity-card.warn { border-color: var(--ed-line); }
        .ed-identity-card dl {
            display: grid;
            grid-template-columns: 160px 1fr;
            gap: 6px 10px;
            margin: 8px 0 0;
        }
        .ed-identity-card dt { color: var(--ed-muted); }
        .ed-identity-card dd { margin: 0; }
        .ed-form-status {
            display: none;
            margin: 0 0 14px;
            padding: 10px 12px;
            border-radius: 8px;
            font-weight: 650;
        }
        .ed-form-status.is-show { display: block; }
        .ed-form-status.ok { background: var(--theme-soft-bg, var(--ed-soft)); }
        .ed-form-status.err { background: var(--ux-surface-3, var(--ed-soft)); }
        @media (max-width: 800px) {
            .ed-form-grid, #edSoftwareList, .ed-identity-card dl { grid-template-columns: 1fr; }
        }
    </style>

    <div class="ed-form-crumb">
        <a href="<?= esc($edDirectoryUrl) ?>">Employee Directory</a>
        <span>/</span>
        <strong><?= esc($pageHeading) ?></strong>
    </div>
    <h1><?= esc($pageHeading) ?></h1>
    <p class="ed-form-lead">Save the employee locally first, then Verify eFactor, Confirm Employee, and complete access as separate steps.</p>
    <div class="ed-form-status" id="edPageStatus"></div>

    <form id="edEmployeeForm" autocomplete="off">
        <section class="ed-form-card">
            <h2>Verify eFactor</h2>
            <p class="ed-hint">Verify with Factor ID, email, full name, or phone. Any one field is enough. Finding eFactor does not grant API Guide access until you confirm.</p>
            <div class="ed-form-grid">
                <div class="ed-form-field">
                    <label for="edExternalUserId">Factor / Main User ID</label>
                    <input type="text" id="edExternalUserId" name="external_user_id" inputmode="numeric" pattern="[0-9]*" autocomplete="off" placeholder="e.g. 177">
                </div>
                <div class="ed-form-field">
                    <label for="edPhone">Phone Number</label>
                    <input type="text" id="edPhone" name="phone" placeholder="Enter phone number">
                </div>
                <div class="ed-form-field full">
                    <label for="edDisplayName">Full Name *</label>
                    <input type="text" id="edDisplayName" name="display_name" placeholder="Enter employee full name" required>
                </div>
                <div class="ed-form-field full">
                    <label for="edEmail">Email *</label>
                    <input type="email" id="edEmail" name="email" placeholder="Enter work email address" required>
                </div>
                <div class="ed-form-field full">
                    <div class="ed-verify-actions">
                        <button type="button" class="ed-btn ed-btn-primary" id="edVerifyBtn">Verify eFactor</button>
                        <button type="button" class="ed-btn" id="edInviteBtn" style="display:none;">Invite</button>
                    </div>
                    <div class="ed-lookup-note" id="edLookupNote"></div>
                    <div class="ed-identity-card" id="edIdentityCard"></div>
                </div>
            </div>
        </section>

        <section class="ed-form-card">
            <h2>Work Details</h2>
            <p class="ed-hint">Department, Developer Role, and Factor Access Level describe the Admin team employee.</p>
            <div class="ed-form-grid">
                <div class="ed-form-field">
                    <label for="edDepartment">Department</label>
                    <select id="edDepartment" name="department"></select>
                </div>
                <div class="ed-form-field">
                    <label for="edDesignation">Designation</label>
                    <input type="text" id="edDesignation" name="designation" placeholder="e.g. Analyst">
                </div>
                <div class="ed-form-field">
                    <label for="edStatus">Status</label>
                    <select id="edStatus" name="status">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <div class="ed-form-field">
                    <label for="edDeveloperRole">Developer Role *</label>
                    <select id="edDeveloperRole" name="developer_role_key" required>
                        <option value="">Select developer role</option>
                    </select>
                </div>
                <div class="ed-form-field">
                    <label for="edFactorAccessLevel">Factor Access Level *</label>
                    <select id="edFactorAccessLevel" name="factor_access_level" required>
                        <option value="">Select Factor access level</option>
                    </select>
                </div>
                <div class="ed-form-field full">
                    <label>Software Access</label>
                    <div id="edSoftwareList"></div>
                </div>
            </div>
        </section>

        <div class="ed-lookup-note" id="edAddSaveError"></div>
        <div class="ed-form-actions">
            <a class="ed-btn" id="edFormBack" href="<?= esc($edDirectoryUrl) ?>">Cancel</a>
            <button type="submit" class="ed-btn ed-btn-primary" id="edSaveEmployeeBtn"><?= $isEdit ? 'Save changes' : 'Save Employee' ?></button>
        </div>
    </form>

    <script>
    (function () {
        var apiBase = <?= json_encode($edApiBase) ?>;
        var csrfHeaderName = <?= json_encode(function_exists('csrf_header') ? csrf_header() : 'X-CSRF-TOKEN') ?>;
        var csrfHash = <?= json_encode(function_exists('csrf_hash') ? csrf_hash() : '') ?>;
        var directoryUrl = <?= json_encode($edDirectoryUrl) ?>;
        var authQuery = <?= json_encode($edAuthQuery) ?>;
        var memberId = <?= (int) $teamFormMemberId ?>;
        var initialMemberId = memberId;
        var savedMemberId = memberId > 0 ? memberId : 0;
        var state = { software: [], departments: [], developerRoles: [], factorAccessLevels: [], verified: false, canInvite: false, identity: null };
        var lookupSeq = 0;
        var editingUser = null;

        function qs(id) { return document.getElementById(id); }
        function uInt(value) { return parseInt(value || '0', 10) || 0; }
        function esc(value) {
            return String(value == null ? '' : value)
                .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        }
        function withAuth(url) {
            if (!authQuery) return url;
            return url + (url.indexOf('?') >= 0 ? '&' : '?') + authQuery;
        }
        function typedFactorId() {
            var raw = String((qs('edExternalUserId') || {}).value || '').replace(/[^\d]/g, '');
            return parseInt(raw, 10) || 0;
        }
        function showStatus(message, ok) {
            var el = qs('edPageStatus');
            if (!el) return;
            el.textContent = message || '';
            el.className = 'ed-form-status' + (message ? (' is-show ' + (ok ? 'ok' : 'err')) : '');
        }
        function formatWhen(value) {
            if (!value || value === '0000-00-00 00:00:00') return '—';
            var d = new Date(String(value).replace(' ', 'T'));
            if (isNaN(d.getTime())) return esc(value);
            return d.toLocaleString();
        }
        function fillSelect(el, items, emptyLabel) {
            if (!el) return;
            var html = '<option value="">' + esc(emptyLabel || 'Select') + '</option>';
            (items || []).forEach(function (item) {
                html += '<option value="' + esc(item) + '">' + esc(item) + '</option>';
            });
            el.innerHTML = html;
        }
        function fillRoleSelect(el, items, emptyLabel) {
            if (!el) return;
            var html = '<option value="">' + esc(emptyLabel || 'Select') + '</option>';
            (items || []).forEach(function (item) {
                var value = typeof item === 'string' ? item : String(item.role_key || item.value || '');
                var label = typeof item === 'string' ? item : String(item.name || item.label || value);
                if (!value) return;
                html += '<option value="' + esc(value) + '">' + esc(label) + '</option>';
            });
            el.innerHTML = html;
        }
        function fillAccessSelect(el, items, emptyLabel) {
            if (!el) return;
            var html = '<option value="">' + esc(emptyLabel || 'Select') + '</option>';
            (items || []).forEach(function (item) {
                var value = typeof item === 'string' ? item : String(item.value || '');
                var label = typeof item === 'string' ? item : String(item.label || value);
                if (!value) return;
                html += '<option value="' + esc(value) + '">' + esc(label) + '</option>';
            });
            el.innerHTML = html;
        }
        function softwareChecksHtml(selected) {
            var items = state.software || [];
            if (!items.length) {
                return '<p class="ed-hint">No catalogue software is available to assign.</p>';
            }
            var chosen = {};
            (selected || []).forEach(function (id) { chosen[String(id)] = true; });
            return items.map(function (item) {
                var id = String(item.id || '');
                return '<label class="ed-check"><input type="checkbox" value="' + esc(id) + '"' +
                    (chosen[id] ? ' checked' : '') +
                    '><span>' + esc(item.name || 'Software') + '</span></label>';
            }).join('');
        }
        function renderSoftware(selected) {
            var el = qs('edSoftwareList');
            if (!el) return;
            var role = qs('edDeveloperRole') ? qs('edDeveloperRole').value : '';
            if (role === 'lead_developer') {
                el.innerHTML = '<p class="ed-hint"><strong>API Guide</strong><br>Full catalogue access</p>';
                return;
            }
            el.innerHTML = softwareChecksHtml(selected || []);
        }
        function selectedSoftwareIds() {
            var el = qs('edSoftwareList');
            if (!el) return [];
            var ids = [];
            el.querySelectorAll('input[type="checkbox"]:checked').forEach(function (box) {
                var id = parseInt(box.value || '0', 10) || 0;
                if (id > 0) ids.push(id);
            });
            return ids;
        }
        function identityCardHtml(data) {
            var user = (data && data.user) || data || {};
            if (data && data.found && data.usable) {
                return '<strong>Verified User</strong><dl>' +
                    '<dt>Name</dt><dd>' + esc(user.display_name || user.full_name || '—') + '</dd>' +
                    '<dt>Email</dt><dd>' + esc(user.email || '') + '</dd>' +
                    '<dt>Factor / Main User ID</dt><dd>' + esc(user.main_user_id || user.external_user_id || '—') + '</dd>' +
                    '<dt>Account</dt><dd>' + esc(user.account_status || 'active') + '</dd>' +
                    '<dt>Login</dt><dd>' + esc(user.has_logged_in ? 'Logged In' : 'Never Logged In') + '</dd>' +
                    '<dt>Last Login</dt><dd>' + esc(formatWhen(user.last_login_at)) + '</dd>' +
                    '<dt>Identity</dt><dd>Verified User</dd>' +
                    '<dt>API Guide Access</dt><dd>' + esc((data.api_guide_access_state || '—') + (data.api_guide_access_reason ? ' — ' + data.api_guide_access_reason : '')) + '</dd></dl>';
            }
            if (data && data.found) {
                return '<strong>' + esc(data.identity_label || 'Account Disabled') + '</strong><dl>' +
                    '<dt>Name</dt><dd>' + esc(user.display_name || user.full_name || '—') + '</dd>' +
                    '<dt>Email</dt><dd>' + esc(user.email || '') + '</dd>' +
                    '<dt>Factor / Main User ID</dt><dd>' + esc(user.main_user_id || user.external_user_id || '—') + '</dd>' +
                    '<dt>Account</dt><dd>' + esc(user.account_status || 'inactive') + '</dd></dl>';
            }
            return '<strong>eFactor Account: Not Registered</strong><p>Employee must download and login/register in the eFactor application.</p>';
        }
        function clearVerification(keepNote) {
            state.verified = false;
            state.canInvite = false;
            state.identity = null;
            var inviteBtn = qs('edInviteBtn');
            var card = qs('edIdentityCard');
            var note = qs('edLookupNote');
            if (inviteBtn) inviteBtn.style.display = 'none';
            if (card) { card.className = 'ed-identity-card'; card.innerHTML = ''; }
            if (!keepNote && note) { note.className = 'ed-lookup-note'; note.textContent = ''; }
        }
        function rememberCsrf(res, json) {
            var next = '';
            if (res && res.headers && csrfHeaderName) {
                next = res.headers.get(csrfHeaderName) || '';
            }
            if (!next && json && json.csrf_hash) {
                next = String(json.csrf_hash);
            }
            if (next) {
                csrfHash = next;
                if (typeof window.agCsrfRemember === 'function') {
                    window.agCsrfRemember(next);
                }
            }
        }
        async function api(path, options) {
            var opts = options || {};
            var headers = {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            };
            if (csrfHeaderName && csrfHash) {
                headers[csrfHeaderName] = csrfHash;
            }
            if (opts.headers) {
                Object.keys(opts.headers).forEach(function (key) {
                    headers[key] = opts.headers[key];
                });
            }
            var fetchOpts = { credentials: 'same-origin', headers: headers };
            Object.keys(opts).forEach(function (key) {
                if (key !== 'headers') {
                    fetchOpts[key] = opts[key];
                }
            });
            var res = await fetch(withAuth(apiBase + path), fetchOpts);
            var json = null;
            try { json = await res.json(); } catch (e) { json = null; }
            rememberCsrf(res, json);
            if (!res.ok || !json || json.success === false) {
                var msg = (json && (json.message || (json.data && json.data.message))) || ('Request failed (' + res.status + ')');
                throw new Error(msg);
            }
            return json;
        }
        function returnToDirectory(message) {
            try { sessionStorage.setItem('ag_team_notice', message || 'Employee saved.'); } catch (e) {}
            window.location.href = directoryUrl;
        }
        function showInviteAfterSave(message) {
            showStatus(message || 'Employee saved successfully.', true);
            var inviteBtn = qs('edInviteBtn');
            if (inviteBtn) {
                inviteBtn.style.display = 'inline-flex';
                inviteBtn.textContent = 'Invite';
                inviteBtn.disabled = false;
            }
            var back = qs('edFormBack');
            if (back) back.textContent = 'Back to Directory';
            var saveBtn = qs('edSaveEmployeeBtn');
            if (saveBtn) {
                saveBtn.textContent = 'Save changes';
                saveBtn.disabled = false;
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
            state.canInvite = false;
            state.identity = null;
            if (inviteBtn) inviteBtn.style.display = 'none';
            if (!email && id <= 0 && !phone && !name) {
                note.className = 'ed-lookup-note is-show';
                note.textContent = 'Enter Factor ID, email, full name, or phone, then Verify eFactor.';
                return;
            }
            note.className = 'ed-lookup-note is-show';
            note.textContent = 'Verifying eFactor identity…';
            try {
                var json = await api('/verify-factor', {
                    method: 'POST',
                    body: JSON.stringify({
                        member_id: memberId > 0 ? memberId : 0,
                        finance_user_id: memberId > 0 ? memberId : 0,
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
                    if (qs('edDesignation') && !qs('edDesignation').value) qs('edDesignation').value = user.job_title || user.factor_role_title || '';
                    if (returnedId > 0 && typedFactorId() <= 0) qs('edExternalUserId').value = String(returnedId);
                    else if (id > 0) qs('edExternalUserId').value = String(id);
                }
                if (card) {
                    card.className = 'ed-identity-card is-show' + (data.found ? '' : ' warn');
                    card.innerHTML = identityCardHtml(data);
                }
                if (data.found && data.usable) {
                    state.verified = true;
                    note.textContent = data.message || 'eFactor account found.';
                } else if (!data.found) {
                    state.verified = true;
                    state.canInvite = (memberId > 0 || savedMemberId > 0);
                    if (inviteBtn && state.canInvite) {
                        inviteBtn.style.display = 'inline-flex';
                        inviteBtn.textContent = 'Invite';
                    }
                    note.textContent = (data.message || 'No eFactor account found.') +
                        (state.canInvite ? ' You can send an invitation now.' : ' Save the employee, then send the invitation.');
                } else {
                    note.textContent = data.message || 'eFactor account found but is not usable.';
                }
            } catch (err) {
                if (seq !== lookupSeq) return;
                note.textContent = err.message || 'Unable to verify eFactor identity right now.';
                if (card) {
                    card.className = 'ed-identity-card is-show warn';
                    card.innerHTML = '<strong>Unable to verify eFactor identity right now.</strong><p>Try again.</p>';
                }
            }
        }
        function formPayload() {
            return {
                external_user_id: typedFactorId(),
                display_name: qs('edDisplayName').value.trim(),
                email: qs('edEmail').value.trim(),
                phone: qs('edPhone').value.trim(),
                department: qs('edDepartment').value,
                designation: qs('edDesignation').value.trim(),
                developer_role_key: qs('edDeveloperRole') ? qs('edDeveloperRole').value : '',
                factor_access_level: qs('edFactorAccessLevel') ? qs('edFactorAccessLevel').value : 'viewer',
                access_level: 'viewer',
                status: qs('edStatus').value,
                software_ids: (qs('edDeveloperRole') && qs('edDeveloperRole').value === 'lead_developer') ? [] : selectedSoftwareIds()
            };
        }
        function ensureDepartment(value) {
            var select = qs('edDepartment');
            if (!select || !value) return;
            var exists = false;
            for (var i = 0; i < select.options.length; i++) {
                if (select.options[i].value === value) exists = true;
            }
            if (!exists) {
                var option = document.createElement('option');
                option.value = value;
                option.textContent = value;
                select.appendChild(option);
            }
            select.value = value;
        }
        async function boot() {
            var json = await api('/data');
            var data = json.data || {};
            state.software = data.software || [];
            state.departments = data.departments || [];
            state.developerRoles = data.developer_roles || [];
            state.factorAccessLevels = data.factor_access_levels || [];
            fillSelect(qs('edDepartment'), state.departments, 'Select department');
            fillRoleSelect(qs('edDeveloperRole'), state.developerRoles, 'Select developer role');
            fillAccessSelect(qs('edFactorAccessLevel'), state.factorAccessLevels, 'Select Factor access level');
            if (qs('edDeveloperRole') && state.developerRoles && state.developerRoles.length === 1) {
                var onlyRole = state.developerRoles[0] || {};
                qs('edDeveloperRole').value = String(onlyRole.role_key || onlyRole.value || 'junior_developer');
            }
            if (qs('edFactorAccessLevel')) {
                var hasViewer = false;
                (state.factorAccessLevels || []).forEach(function (item) {
                    if (String(item.value || item) === 'viewer') hasViewer = true;
                });
                if (!qs('edFactorAccessLevel').value) {
                    qs('edFactorAccessLevel').value = hasViewer ? 'viewer' : String(((state.factorAccessLevels || [])[0] || {}).value || 'viewer');
                }
            }
            if (data.actor_is_lead && qs('edDeveloperRole')) {
                qs('edDeveloperRole').disabled = true;
            }
            state.juniorSoftware = [];
            if (qs('edDeveloperRole')) {
                qs('edDeveloperRole').dataset.previousRole = qs('edDeveloperRole').value || '';
                qs('edDeveloperRole').addEventListener('change', function () {
                    var previous = this.dataset.previousRole || '';
                    if (previous === 'junior_developer') {
                        state.juniorSoftware = selectedSoftwareIds();
                    }
                    this.dataset.previousRole = this.value;
                    renderSoftware(this.value === 'junior_developer' ? (state.juniorSoftware || []) : []);
                });
            }
            renderSoftware([]);
            if (memberId <= 0) return;
            var details = await api('/details', {
                method: 'POST',
                body: JSON.stringify({ finance_user_id: memberId, member_id: memberId })
            });
            var payload = details.data || details;
            var employee = payload.employee || null;
            if (!employee) throw new Error('This employee could not be opened.');
            editingUser = employee;
            qs('edDisplayName').value = employee.display_name || '';
            qs('edEmail').value = employee.work_email || employee.external_email || '';
            qs('edPhone').value = employee.phone || '';
            qs('edDesignation').value = employee.designation || '';
            var factorId = uInt(employee.main_user_id || employee.external_user_id);
            if (factorId > 0) qs('edExternalUserId').value = String(factorId);
            ensureDepartment(employee.department || '');
            if (qs('edStatus')) qs('edStatus').value = String(employee.status || 'active').toLowerCase() === 'inactive' ? 'inactive' : 'active';
            if (qs('edDeveloperRole')) {
                var storedRole = String(employee.developer_role_key || '');
                if (storedRole === 'developer' && !qs('edDeveloperRole').querySelector('option[value="developer"]')) {
                    var kept = document.createElement('option');
                    kept.value = 'developer';
                    kept.textContent = 'Developer';
                    qs('edDeveloperRole').appendChild(kept);
                }
                qs('edDeveloperRole').value = storedRole;
            }
            if (qs('edFactorAccessLevel')) qs('edFactorAccessLevel').value = employee.factor_access_level || 'viewer';
            state.juniorSoftware = (String(employee.developer_role_key || '') === 'lead_developer') ? [] : (employee.software_ids || []);
            if (qs('edDeveloperRole')) qs('edDeveloperRole').dataset.previousRole = qs('edDeveloperRole').value || '';
            renderSoftware(state.juniorSoftware);
            if (employee.can_invite || employee.can_resend) {
                var inviteBtn = qs('edInviteBtn');
                if (inviteBtn) {
                    inviteBtn.style.display = 'inline-flex';
                    inviteBtn.textContent = employee.can_resend ? 'Resend Invite' : 'Invite';
                }
            }
        }
        if (qs('edVerifyBtn')) qs('edVerifyBtn').addEventListener('click', lookupFactorUser);
        if (qs('edExternalUserId')) qs('edExternalUserId').addEventListener('input', function () { lookupSeq += 1; clearVerification(); });
        if (qs('edEmail')) qs('edEmail').addEventListener('input', function () { lookupSeq += 1; clearVerification(); });
        if (qs('edInviteBtn')) {
            qs('edInviteBtn').addEventListener('click', async function () {
                var targetId = memberId > 0 ? memberId : savedMemberId;
                if (targetId <= 0) {
                    showStatus('Save the employee before sending an invitation.', false);
                    return;
                }
                var btn = qs('edInviteBtn');
                if (btn) btn.disabled = true;
                try {
                    var path = '/send-invitation';
                    if (editingUser && editingUser.can_resend) path = '/resend-invitation';
                    var json = await api(path, {
                        method: 'POST',
                        body: JSON.stringify({
                            member_id: targetId,
                            finance_user_id: targetId,
                            employee_reference: String(targetId)
                        })
                    });
                    var sent = json.data || {};
                    if (!sent.email_sent) {
                        showStatus(sent.message || json.message || 'Invitation email could not be delivered.', false);
                        if (editingUser) editingUser.can_resend = true;
                        if (btn) {
                            btn.textContent = 'Resend Invite';
                            btn.disabled = false;
                        }
                        return;
                    }
                    returnToDirectory(json.message || sent.message || 'Invitation sent successfully.');
                } catch (err) {
                    showStatus(err.message, false);
                    if (editingUser) editingUser.can_resend = true;
                    if (btn) {
                        btn.textContent = 'Resend Invite';
                        btn.disabled = false;
                    }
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
            if (!qs('edDeveloperRole') || !qs('edDeveloperRole').value) {
                var needRole = 'Select a Developer Role.';
                if (saveErr) { saveErr.className = 'ed-lookup-note is-show'; saveErr.textContent = needRole; }
                showStatus(needRole, false);
                return;
            }
            if (!qs('edFactorAccessLevel') || !qs('edFactorAccessLevel').value) {
                var needAccess = 'Select a Factor Access Level.';
                if (saveErr) { saveErr.className = 'ed-lookup-note is-show'; saveErr.textContent = needAccess; }
                showStatus(needAccess, false);
                return;
            }
            if (qs('edDeveloperRole').value === 'junior_developer' && !selectedSoftwareIds().length) {
                var needSoftware = 'Select at least one software module for this Junior Developer.';
                if (saveErr) { saveErr.className = 'ed-lookup-note is-show'; saveErr.textContent = needSoftware; }
                showStatus(needSoftware, false);
                return;
            }
            var btn = qs('edSaveEmployeeBtn');
            if (btn) btn.disabled = true;
            try {
                var payload = formPayload();
                var path = '/save-employee';
                var currentId = memberId > 0 ? memberId : savedMemberId;
                if (currentId > 0) {
                    path = '/update-employee';
                    payload.finance_user_id = currentId;
                    payload.member_id = currentId;
                }
                var json = await api(path, { method: 'POST', body: JSON.stringify(payload) });
                var saved = json.data || {};
                var savedId = uInt(saved.member_id || saved.finance_user_id);
                if (savedId <= 0) {
                    showStatus('Employee was saved, but the record could not be opened.', false);
                    if (btn) btn.disabled = false;
                    return;
                }
                memberId = savedId;
                savedMemberId = savedId;
                if (initialMemberId <= 0) {
                    // Stay on form: show Send Invitation under Verify eFactor.
                    showInviteAfterSave(json.message || 'Employee saved successfully.');
                    try {
                        var details = await api('/details', {
                            method: 'POST',
                            body: JSON.stringify({ finance_user_id: savedId, member_id: savedId })
                        });
                        editingUser = (details.data || details).employee || editingUser;
                        renderSoftware(selectedSoftwareIds().length ? selectedSoftwareIds() : (saved.software_ids || []));
                    } catch (ignore) {}
                    return;
                }
                returnToDirectory(json.message || 'Employee saved.');
            } catch (err) {
                if (saveErr) {
                    saveErr.className = 'ed-lookup-note is-show';
                    saveErr.textContent = err.message || 'Employee could not be saved.';
                }
                showStatus(err.message, false);
                if (btn) btn.disabled = false;
            }
        });
        boot().catch(function (err) { showStatus(err.message || 'The employee form could not be loaded.', false); });
    })();
    </script>
</section>
