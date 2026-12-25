<?php
$edApiBase = function_exists('site_url') ? site_url('api-guide/admin/team') : '/index.php/api-guide/admin/team';
$edDirectoryUrl = $edApiBase;
$edEditBase = function_exists('site_url') ? site_url('api-guide/admin/team/employees') : '/index.php/api-guide/admin/team/employees';
$edAuthQuery = isset($finance_auth_query) ? (string) $finance_auth_query : '';
$teamDetailsMemberId = isset($teamDetailsMemberId) ? (int) $teamDetailsMemberId : 0;
?>
<section class="ed-details-page" data-ed-details data-member-id="<?= (int) $teamDetailsMemberId ?>">
    <style>
        .ed-details-page {
            --ed-text: var(--ux-text, var(--ag-text, #0f172a));
            --ed-muted: var(--ux-muted, var(--ag-muted, #64748b));
            --ed-line: var(--ux-border, var(--ag-border, #e2e8f0));
            --ed-card: var(--ux-surface, var(--ag-card, #fff));
            --ed-soft: var(--ux-surface-2, var(--ag-blue-soft, #f8fafc));
            --ed-primary: var(--theme-primary, var(--ag-blue, #7c3aed));
            --ed-success: #047857;
            --ed-danger: #b91c1c;
            max-width: 1440px;
            margin: 0 auto;
            color: var(--ed-text);
            font-family: Outfit, "Segoe UI", sans-serif;
            font-size: 13px;
        }
        .ed-details-page * { box-sizing: border-box; }
        .ed-details-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            margin: 0 0 14px;
        }
        .ed-details-crumb {
            display: flex;
            gap: 8px;
            align-items: center;
            margin: 0 0 8px;
            font-size: 13px;
        }
        .ed-details-crumb a {
            color: var(--ed-primary);
            text-decoration: none;
            font-weight: 650;
        }
        .ed-details-page h1 {
            margin: 0 0 4px;
            font-size: 22px;
            font-weight: 750;
            letter-spacing: -.02em;
        }
        .ed-details-lead {
            margin: 0;
            color: var(--ed-muted);
            max-width: 70ch;
            line-height: 1.45;
        }
        .ed-details-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            align-items: center;
        }
        .ed-details-page .ed-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 36px;
            padding: 0 14px;
            border-radius: 8px;
            border: 1px solid var(--ed-line);
            background: var(--ed-card);
            color: var(--ed-text);
            text-decoration: none;
            font: inherit;
            font-weight: 650;
            cursor: pointer;
        }
        .ed-details-page .ed-btn-primary {
            background: var(--ed-primary);
            border-color: var(--ed-primary);
            color: var(--theme-on-primary, #fff);
        }
        .ed-details-page .ed-btn:disabled { opacity: .55; cursor: not-allowed; }
        .ed-details-status {
            display: none;
            margin: 0 0 12px;
            padding: 9px 12px;
            border-radius: 8px;
            font-weight: 650;
        }
        .ed-details-status.is-show { display: block; }
        .ed-details-status.ok { background: #d1fae5; color: var(--ed-success); }
        .ed-details-status.err { background: #fee2e2; color: var(--ed-danger); }
        .ed-details-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }
        .ed-details-card {
            border: 1px solid var(--ed-line);
            border-radius: 10px;
            background: var(--ed-soft);
            padding: 14px 16px;
            min-width: 0;
        }
        .ed-details-card.full { grid-column: 1 / -1; }
        .ed-details-card h2 {
            margin: 0 0 10px;
            font-size: 14px;
            font-weight: 750;
        }
        .ed-details-dl {
            display: grid;
            grid-template-columns: minmax(120px, 38%) 1fr;
            gap: 8px 12px;
            margin: 0;
        }
        .ed-details-dl dt {
            color: var(--ed-muted);
            font-weight: 650;
            font-size: 12px;
        }
        .ed-details-dl dd {
            margin: 0;
            font-weight: 600;
            word-break: break-word;
        }
        .ed-pill {
            display: inline-flex;
            align-items: center;
            min-height: 22px;
            padding: 0 8px;
            border-radius: 999px;
            font-size: 10.5px;
            font-weight: 700;
            border: 1px solid transparent;
            white-space: nowrap;
        }
        .ed-pill-verified { color: #047857; background: #d1fae5; border-color: #a7f3d0; }
        .ed-pill-pending, .ed-pill-needs { color: #92400e; background: #ffedd5; border-color: #fed7aa; }
        .ed-pill-muted { color: #475569; background: var(--ed-card); border-color: var(--ed-line); }
        .ed-pill-sent { color: #1d4ed8; background: #dbeafe; border-color: #bfdbfe; }
        .ed-pill-danger { color: #b91c1c; background: #fee2e2; border-color: #fecaca; }
        .ed-pill-ok { color: #047857; background: #d1fae5; border-color: #a7f3d0; }
        .ed-pill-inactive { color: #64748b; background: var(--ed-card); border-color: var(--ed-line); }
        .ed-soft-list {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin: 0;
            padding: 0;
            list-style: none;
        }
        .ed-soft-list li {
            border: 1px solid var(--ed-line);
            background: var(--ed-card);
            border-radius: 8px;
            padding: 6px 10px;
            font-size: 12px;
            font-weight: 650;
        }
        .ed-empty-note { color: var(--ed-muted); margin: 0; }
        @media (max-width: 860px) {
            .ed-details-grid,
            .ed-details-dl { grid-template-columns: 1fr; }
        }
        body.ag-dark .ed-details-status.ok,
        html.ag-dark .ed-details-status.ok { background: rgba(16,185,129,.16); color: #6ee7b7; }
        body.ag-dark .ed-details-status.err,
        html.ag-dark .ed-details-status.err { background: rgba(239,68,68,.16); color: #fca5a5; }
    </style>

    <div class="ed-details-top">
        <div>
            <div class="ed-details-crumb">
                <a href="<?= esc($edDirectoryUrl) ?>">Employee Directory</a>
                <span>/</span>
                <strong>Details</strong>
            </div>
            <h1 id="edDetailsTitle">Employee Details</h1>
            <p class="ed-details-lead" id="edDetailsLead">Review identity, invitation, and software access for this employee.</p>
        </div>
        <div class="ed-details-actions">
            <a class="ed-btn" href="<?= esc($edDirectoryUrl) ?>">Back to Directory</a>
            <a class="ed-btn" id="edDetailsEditBtn" href="<?= esc($edEditBase . '/' . max(0, $teamDetailsMemberId) . '/edit') ?>">Edit</a>
            <button type="button" class="ed-btn ed-btn-primary" id="edDetailsConfirmBtn" style="display:none;">Confirm Employee</button>
        </div>
    </div>
    <div class="ed-details-status" id="edPageStatus"></div>
    <div class="ed-details-grid" id="edDetailsGrid">
        <div class="ed-details-card full"><p class="ed-empty-note">Loading employee details…</p></div>
    </div>

    <script>
    (function () {
        var apiBase = <?= json_encode($edApiBase) ?>;
        var csrfHeaderName = <?= json_encode(function_exists('csrf_header') ? csrf_header() : 'X-CSRF-TOKEN') ?>;
        var csrfHash = <?= json_encode(function_exists('csrf_hash') ? csrf_hash() : '') ?>;
        var directoryUrl = <?= json_encode($edDirectoryUrl) ?>;
        var editBase = <?= json_encode($edEditBase) ?>;
        var authQuery = <?= json_encode($edAuthQuery) ?>;
        var memberId = <?= (int) $teamDetailsMemberId ?>;
        var employee = null;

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
        function showStatus(message, ok) {
            var el = qs('edPageStatus');
            if (!el) return;
            el.textContent = message || '';
            el.className = 'ed-details-status' + (message ? (' is-show ' + (ok ? 'ok' : 'err')) : '');
        }
        function rememberCsrf(res, json) {
            var next = '';
            if (res && res.headers && csrfHeaderName) next = res.headers.get(csrfHeaderName) || '';
            if (!next && json && json.csrf_hash) next = String(json.csrf_hash);
            if (next) csrfHash = next;
        }
        async function api(path, options) {
            var opts = options || {};
            var headers = {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            };
            if (csrfHeaderName && csrfHash) headers[csrfHeaderName] = csrfHash;
            var fetchOpts = { credentials: 'same-origin', headers: headers };
            Object.keys(opts).forEach(function (key) {
                if (key !== 'headers') fetchOpts[key] = opts[key];
            });
            var res = await fetch(withAuth(apiBase + path), fetchOpts);
            var json = null;
            try { json = await res.json(); } catch (e) { json = null; }
            rememberCsrf(res, json);
            if (!res.ok || !json || json.success === false) {
                throw new Error((json && (json.message || (json.data && json.data.message))) || ('Request failed (' + res.status + ')'));
            }
            return json;
        }
        function formatWhen(value) {
            if (!value || value === '0000-00-00 00:00:00') return '—';
            var d = new Date(String(value).replace(' ', 'T'));
            if (isNaN(d.getTime())) return esc(value);
            return d.toLocaleString();
        }
        function developerRoleLabel(key) {
            var map = {
                lead_developer: 'Lead Developer',
                developer: 'Developer',
                junior_developer: 'Junior Developer'
            };
            key = String(key || '').toLowerCase();
            return map[key] || (key ? key : '—');
        }
        function factorAccessLabel(key) {
            var map = {
                operator: 'Operator',
                manager: 'Manager',
                owner: 'Owner',
                viewer: 'Viewer',
                restricted: 'Restricted'
            };
            key = String(key || '').toLowerCase();
            return map[key] || (key ? key : 'Viewer');
        }
        function pillClass(kind, label) {
            var value = String(label || '').toLowerCase();
            if (kind === 'identity') {
                if (value === 'verified' || value === 'verified user') return 'ed-pill-verified';
                if (value === 'needs to verify') return 'ed-pill-needs';
                if (value.indexOf('pending') !== -1) return 'ed-pill-pending';
                return 'ed-pill-muted';
            }
            if (kind === 'invite') {
                if (value === 'sent') return 'ed-pill-sent';
                if (value === 'accepted') return 'ed-pill-verified';
                if (value === 'pending') return 'ed-pill-pending';
                if (value === 'failed' || value === 'expired') return 'ed-pill-danger';
                return 'ed-pill-muted';
            }
            if (kind === 'status') {
                return value === 'active' ? 'ed-pill-ok' : 'ed-pill-inactive';
            }
            return 'ed-pill-muted';
        }
        function pill(kind, label) {
            return '<span class="ed-pill ' + pillClass(kind, label) + '">' + esc(label || '—') + '</span>';
        }
        function card(title, rowsHtml, full) {
            return '<section class="ed-details-card' + (full ? ' full' : '') + '"><h2>' + esc(title) + '</h2>' +
                '<dl class="ed-details-dl">' + rowsHtml + '</dl></section>';
        }
        function row(label, valueHtml) {
            return '<dt>' + esc(label) + '</dt><dd>' + valueHtml + '</dd>';
        }
        function render(employeeData) {
            employee = employeeData || null;
            if (!employee) {
                qs('edDetailsGrid').innerHTML = '<div class="ed-details-card full"><p class="ed-empty-note">Employee not found.</p></div>';
                return;
            }
            var name = employee.display_name || 'Employee';
            var email = employee.work_email || employee.external_email || '—';
            var factorId = employee.main_user_id || employee.external_user_id || employee.factor_id_display || '—';
            var identity = employee.identity_label || employee.identity_status || 'Not Registered';
            var invite = employee.invitation_label || employee.invitation_status || 'Not Sent';
            var status = String(employee.status || 'active').toLowerCase() === 'inactive' ? 'Inactive' : 'Active';
            qs('edDetailsTitle').textContent = name;
            qs('edDetailsLead').textContent = email;
            var editBtn = qs('edDetailsEditBtn');
            if (editBtn) editBtn.href = editBase + '/' + uInt(employee.member_id || employee.finance_user_id || memberId) + '/edit';
            var confirmBtn = qs('edDetailsConfirmBtn');
            if (confirmBtn) {
                var showAccess = !!(employee.can_authorize_access || employee.can_confirm);
                confirmBtn.style.display = showAccess ? 'inline-flex' : 'none';
                if (employee.can_authorize_access) confirmBtn.textContent = 'Grant API Guide Access';
            }

            var roleKey = String(employee.developer_role_key || '').toLowerCase();
            var softwareHtml = 'No software assigned';
            if (roleKey === 'lead_developer' || employee.catalogue_access === 'full') {
                softwareHtml = esc('API Guide — Full catalogue access');
            } else {
                var items = employee.software_items || [];
                if (items.length) {
                    softwareHtml = '<ul class="ed-soft-list">' + items.map(function (item) {
                        var st = String(item.access_status || '');
                        var label = (item.name || 'Software') + (st ? ' · ' + (st === 'active' ? 'Active' : 'Pending') : '');
                        return '<li>' + esc(label) + '</li>';
                    }).join('') + '</ul>';
                } else if (employee.software_names && employee.software_names !== 'No software assigned') {
                    softwareHtml = esc(employee.software_names);
                }
            }
            var accessState = employee.api_guide_access_state || '—';
            var accessReason = employee.api_guide_access_reason ? ' — ' + employee.api_guide_access_reason : '';

            qs('edDetailsGrid').innerHTML =
                card('Personal Information',
                    row('Full name', esc(name)) +
                    row('Email', esc(email)) +
                    row('Phone', esc(employee.phone || '—')) +
                    row('Status', pill('status', status))
                ) +
                card('E-Factor Verification',
                    row('Factor / Main User ID', esc(factorId === 0 ? '—' : factorId)) +
                    row('Identity status', pill('identity', identity)) +
                    row('Login', esc(employee.login_label || '—')) +
                    row('Last login', esc(formatWhen(employee.last_login_at)))
                ) +
                card('Work Details',
                    row('Department', esc(employee.department || '—')) +
                    row('Designation', esc(employee.designation || '—')) +
                    row('Developer Role', esc(developerRoleLabel(employee.developer_role_key || ''))) +
                    row('Factor Access Level', esc(factorAccessLabel(employee.factor_access_level || 'viewer')))
                ) +
                card('API Guide Access',
                    row('API Guide Access', esc(accessState + accessReason)) +
                    row('Factor Access Level', esc(factorAccessLabel(employee.factor_access_level || 'viewer')))
                ) +
                card('Software Access',
                    row('Software Access', softwareHtml),
                    true
                );
        }
        async function boot() {
            if (memberId <= 0) {
                showStatus('Missing employee id.', false);
                return;
            }
            try {
                var json = await api('/details', {
                    method: 'POST',
                    body: JSON.stringify({ member_id: memberId, finance_user_id: memberId })
                });
                var payload = json.data || json;
                render(payload.employee || null);
            } catch (err) {
                showStatus(err.message || 'Unable to load employee details.', false);
                qs('edDetailsGrid').innerHTML = '<div class="ed-details-card full"><p class="ed-empty-note">Unable to load this employee.</p></div>';
            }
        }
        if (qs('edDetailsConfirmBtn')) {
            qs('edDetailsConfirmBtn').addEventListener('click', async function () {
                if (!employee || !(employee.can_confirm || employee.can_authorize_access)) return;
                var btn = qs('edDetailsConfirmBtn');
                btn.disabled = true;
                try {
                    var factorId = uInt(employee.main_user_id || employee.external_user_id || employee.pending_factor_user_id);
                    var json = await api('/confirm-employee', {
                        method: 'POST',
                        body: JSON.stringify({
                            member_id: uInt(employee.member_id || employee.finance_user_id || memberId),
                            finance_user_id: uInt(employee.member_id || employee.finance_user_id || memberId),
                            external_user_id: factorId
                        })
                    });
                    showStatus(json.message || 'Employee confirmed.', true);
                    await boot();
                } catch (err) {
                    showStatus(err.message || 'Confirm failed.', false);
                } finally {
                    btn.disabled = false;
                }
            });
        }
        boot();
    })();
    </script>
</section>
