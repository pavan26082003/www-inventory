<section class="pm-ui-page pm-rp-page" data-pm-page-root="roles-permissions">
    <style>
        .pm-rp-page{display:grid;gap:16px}.pm-rp-page .prp-head{display:flex;align-items:flex-start;justify-content:space-between;gap:16px}.pm-rp-page .prp-summary{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}.pm-rp-page .prp-kpi{padding:13px;border:1px solid var(--pm-border);border-radius:8px;background:var(--pm-surface)}.pm-rp-page .prp-kpi span{display:block;font-size:10px;color:var(--pm-text-muted);text-transform:uppercase;letter-spacing:.05em}.pm-rp-page .prp-kpi strong{display:block;margin-top:5px;font-size:22px}.pm-rp-page .prp-tabs{display:flex;gap:4px;padding:4px;border:1px solid var(--pm-border);border-radius:8px;background:var(--pm-surface-soft);overflow:auto}.pm-rp-page .prp-tab{border:0;background:transparent;color:var(--pm-text-muted);font:inherit;font-size:12px;font-weight:600;padding:8px 11px;border-radius:6px;white-space:nowrap;cursor:pointer}.pm-rp-page .prp-tab.is-active{background:var(--pm-surface);color:var(--pm-primary);box-shadow:var(--pm-shadow-card)}.pm-rp-page .prp-panel{display:none}.pm-rp-page .prp-panel.is-active{display:block}.pm-rp-page .prp-role-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.pm-rp-page .prp-role{border:1px solid var(--pm-border);border-radius:8px;background:var(--pm-surface);padding:12px}.pm-rp-page .prp-role-head{display:flex;justify-content:space-between;gap:12px;align-items:flex-start}.pm-rp-page .prp-role strong{font-size:13px}.pm-rp-page .prp-role p{margin:5px 0 9px;color:var(--pm-text-muted);font-size:11px;line-height:1.45}.pm-rp-page .prp-meta{display:flex;gap:6px;flex-wrap:wrap}.pm-rp-page .prp-matrix-layout{display:grid;grid-template-columns:260px minmax(0,1fr);gap:12px}.pm-rp-page .prp-role-select-list{display:grid;gap:6px}.pm-rp-page .prp-role-select{width:100%;display:flex;justify-content:space-between;gap:8px;align-items:center;text-align:left;border:1px solid var(--pm-border);border-radius:7px;background:var(--pm-surface);color:var(--pm-text);padding:9px 10px;cursor:pointer}.pm-rp-page .prp-role-select.is-active{border-color:var(--pm-primary);background:var(--pm-primary-soft)}.pm-rp-page .prp-perm-groups{display:grid;gap:10px}.pm-rp-page .prp-perm-group{border:1px solid var(--pm-border);border-radius:8px;overflow:hidden}.pm-rp-page .prp-perm-group h3{margin:0;padding:9px 11px;background:var(--pm-surface-soft);font-size:11px;text-transform:uppercase;letter-spacing:.05em}.pm-rp-page .prp-perm-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0}.pm-rp-page .prp-perm{display:flex;gap:9px;align-items:flex-start;padding:10px 11px;border-top:1px solid var(--pm-border)}.pm-rp-page .prp-perm:nth-child(even){border-left:1px solid var(--pm-border)}.pm-rp-page .prp-perm strong{display:block;font-size:12px}.pm-rp-page .prp-perm small{display:block;margin-top:2px;font-size:10px;color:var(--pm-text-muted);line-height:1.35}.pm-rp-page .prp-user-table,.pm-rp-page .prp-audit-table{width:100%;border-collapse:collapse}.pm-rp-page .prp-user-table th,.pm-rp-page .prp-user-table td,.pm-rp-page .prp-audit-table th,.pm-rp-page .prp-audit-table td{padding:10px;border-bottom:1px solid var(--pm-border);font-size:12px;text-align:left}.pm-rp-page .prp-user-table th,.pm-rp-page .prp-audit-table th{font-size:10px;text-transform:uppercase;letter-spacing:.05em;color:var(--pm-text-muted)}.pm-rp-page .prp-user-name strong{display:block}.pm-rp-page .prp-user-name small{display:block;margin-top:2px;color:var(--pm-text-muted);font-size:10px}.pm-rp-page .prp-loading{padding:34px;text-align:center;color:var(--pm-text-muted)}.pm-rp-page .prp-empty{padding:20px;border:1px dashed var(--pm-border);border-radius:8px;color:var(--pm-text-muted);text-align:center}.prp-drawer-grid{display:grid;gap:11px}.prp-override-list{display:grid;gap:8px;max-height:52vh;overflow:auto;padding-right:3px}.prp-override-row{display:grid;grid-template-columns:minmax(0,1fr) 130px;gap:10px;align-items:center;padding:9px;border:1px solid var(--pm-border);border-radius:7px}.prp-override-row strong{display:block;font-size:11px}.prp-override-row small{display:block;font-size:9px;color:var(--pm-text-muted);word-break:break-word}.pm-rp-page .prp-actions{display:flex;justify-content:flex-end;gap:8px;margin-top:12px}@media(max-width:1000px){.pm-rp-page .prp-summary{grid-template-columns:repeat(2,1fr)}.pm-rp-page .prp-role-grid{grid-template-columns:1fr}.pm-rp-page .prp-matrix-layout{grid-template-columns:1fr}.pm-rp-page .prp-role-select-list{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:700px){.pm-rp-page .prp-head{flex-direction:column}.pm-rp-page .prp-summary,.pm-rp-page .prp-perm-list,.pm-rp-page .prp-role-select-list{grid-template-columns:1fr}.pm-rp-page .prp-perm:nth-child(even){border-left:0}.pm-rp-page .prp-user-table,.pm-rp-page .prp-audit-table{min-width:760px}.pm-rp-page .pm-ui-table-wrap{overflow:auto}}
    </style>

    <div class="pm-ui-hero-main pm-page-command-header">
        <nav class="pm-page-breadcrumbs" aria-label="Breadcrumb">
            <button type="button" data-pm-page="dashboard">Dashboard</button><i data-lucide="chevron-right"></i><span>Settings</span><i data-lucide="chevron-right"></i><span>Roles & Permissions</span>
        </nav>
        <div class="prp-head pm-page-title-row">
            <div class="pm-page-command-copy"><h1 class="pm-ui-title">Roles & Permissions</h1><p class="pm-ui-subtitle">Manage PMS module roles, project roles, user overrides, permission matrices, and the access audit while preserving ERP authority.</p></div>
            <div class="pm-actions"><span class="pm-status-chip pm-status-info" data-rp-mode>Loading access…</span><button class="pm-btn" type="button" data-rp-refresh><i data-lucide="refresh-cw"></i> Refresh</button><button class="pm-btn pm-btn-primary" type="button" data-rp-new-role><i data-lucide="plus"></i> New Module Role</button></div>
        </div>
    </div>

    <div class="prp-summary"><div class="prp-kpi"><span>Module Roles</span><strong data-rp-kpi="roles">0</strong></div><div class="prp-kpi"><span>Permissions</span><strong data-rp-kpi="permissions">0</strong></div><div class="prp-kpi"><span>PMS Users</span><strong data-rp-kpi="users">0</strong></div><div class="prp-kpi"><span>Project Roles</span><strong data-rp-kpi="project_roles">0</strong></div></div>

    <div class="prp-tabs"><button class="prp-tab is-active" data-rp-tab="module-roles">Module Roles</button><button class="prp-tab" data-rp-tab="matrix">Permission Matrix</button><button class="prp-tab" data-rp-tab="users">User Access</button><button class="prp-tab" data-rp-tab="project-roles">Project Roles</button><button class="prp-tab" data-rp-tab="audit">Audit Logs</button></div>
    <div data-rp-host><div class="prp-loading"><span class="pm-spinner"></span> Loading PMS security model…</div></div>
</section>

<script>
(function () {
    'use strict';
    var root = document.querySelector('[data-pm-page-root="roles-permissions"]');
    var PM = window.ProjectManagement || {};
    if (!root || typeof PM.apiGet !== 'function') return;

    var state = { data: null, tab: 'module-roles', matrixRole: 0, projectRole: 0 };
    function esc(v) { return String(v == null ? '' : v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;'); }
    function arr(v) { return Array.isArray(v) ? v : []; }
    function toast(t, m, type) { if (typeof PM.showToast === 'function') PM.showToast(t, m, type || 'success'); }
    function canManage() { return !!(state.data && state.data.can_manage); }
    function totalPermissions() { return arr(state.data && state.data.module_permissions).reduce(function (n, g) { return n + arr(g.items).length; }, 0); }
    function roleById(id) { return arr(state.data && state.data.module_roles).find(function (r) { return Number(r.id) === Number(id); }); }
    function projectRoleById(id) { return arr(state.data && state.data.project_roles).find(function (r) { return Number(r.id) === Number(id); }); }
    function statusChip(v) { var c = String(v || '').toLowerCase() === 'active' ? 'pm-status-active' : 'pm-status-warning'; return '<span class="pm-status-chip ' + c + '">' + esc(v || 'Unknown') + '</span>'; }
    function moduleRoleLocked(role) { return !!(role && Number(role.permission_locked || 0) === 1); }
    function projectRoleLocked(role) { return !!(role && Number(role.permission_locked || 0) === 1); }

    function renderModuleRoles() {
        var roles = arr(state.data.module_roles);
        return '<div class="pm-ui-panel"><div class="pm-ui-panel-head"><div><h2 class="pm-ui-panel-title"><i data-lucide="badge-check"></i> ERP PMS module roles</h2><p class="pm-ui-panel-note">ERP module roles define the maximum PMS capabilities available to a user. Project roles can only narrow that authority inside a project.</p></div></div><div class="pm-ui-panel-body"><div class="prp-role-grid">' + roles.map(function (r) {
            var locked = moduleRoleLocked(r);
            return '<article class="prp-role"><div class="prp-role-head"><div><strong>' + esc(r.role_name) + '</strong><div class="pm-ui-row-sub">' + esc(r.role_key || '') + '</div></div>' + statusChip(r.status) + '</div><p>' + esc(r.description || 'No description.') + '</p><div class="prp-meta"><span class="pm-status-chip">' + esc(r.user_count || 0) + ' users</span><span class="pm-status-chip">' + esc(r.permission_count || 0) + ' permissions</span>' + (r.is_system ? '<span class="pm-status-chip pm-status-info">System</span>' : '<span class="pm-status-chip">Custom</span>') + (locked ? '<span class="pm-status-chip pm-status-info">Protected Matrix</span>' : '') + '</div>' + (canManage() ? '<div class="prp-actions"><button class="pm-btn pm-btn-soft" data-module-role-edit="' + r.id + '"><i data-lucide="pencil"></i> Edit</button><button class="pm-btn pm-btn-soft" data-module-role-matrix="' + r.id + '"><i data-lucide="key-round"></i> Permissions</button></div>' : '') + '</article>';
        }).join('') + '</div></div></div>';
    }

    function permissionGroups(roleId, projectMode, locked) {
        var groups = projectMode ? arr(state.data.project_permissions) : arr(state.data.module_permissions);
        var map = projectMode ? (state.data.project_role_permission_map || {}) : (state.data.module_role_permission_map || {});
        var selected = arr(map[String(roleId)]);
        var disabled = !canManage() || locked;
        return '<div class="prp-perm-groups">' + groups.map(function (g) {
            return '<section class="prp-perm-group"><h3>' + esc(g.label || g.group || g.module_name || 'Permissions') + '</h3><div class="prp-perm-list">' + arr(g.items).map(function (p) {
                var key = p.key || p.permission_key;
                var label = p.label || p.permission_name || key;
                var desc = p.description || key;
                return '<label class="prp-perm"><input type="checkbox" data-rp-permission="' + esc(key) + '"' + (selected.indexOf(key) >= 0 ? ' checked' : '') + (disabled ? ' disabled' : '') + '><span><strong>' + esc(label) + '</strong><small>' + esc(desc) + '</small></span></label>';
            }).join('') + '</div></section>';
        }).join('') + '</div>';
    }

    function renderMatrix() {
        var roles = arr(state.data.module_roles);
        if (!state.matrixRole && roles.length) state.matrixRole = roles[0].id;
        var selected = roleById(state.matrixRole);
        var locked = moduleRoleLocked(selected);
        return '<div class="prp-matrix-layout"><aside class="pm-ui-panel"><div class="pm-ui-panel-head"><div><h2 class="pm-ui-panel-title">Module roles</h2></div></div><div class="pm-ui-panel-body"><div class="prp-role-select-list">' + roles.map(function (r) {
            return '<button class="prp-role-select' + (Number(r.id) === Number(state.matrixRole) ? ' is-active' : '') + '" data-matrix-role="' + r.id + '"><span>' + esc(r.role_name) + '</span><small>' + esc(r.permission_count || 0) + '</small></button>';
        }).join('') + '</div></div></aside><div class="pm-ui-panel"><div class="pm-ui-panel-head"><div><h2 class="pm-ui-panel-title"><i data-lucide="key-round"></i> ' + esc(selected ? selected.role_name : 'Permission Matrix') + '</h2><p class="pm-ui-panel-note">Module permissions are authoritative in ERP.' + (locked ? ' This protected administrator matrix always retains every PMS module permission.' : '') + '</p></div>' + (locked ? '<span class="pm-status-chip pm-status-info">Protected</span>' : '') + '</div><div class="pm-ui-panel-body">' + permissionGroups(state.matrixRole, false, locked) + (canManage() && !locked ? '<div class="prp-actions"><button class="pm-btn pm-btn-primary" data-save-module-matrix><i data-lucide="save"></i> Save permissions</button></div>' : '') + '</div></div></div>';
    }

    function renderUsers() {
        var rows = arr(state.data.users).map(function (u) {
            var protectedUser = !!Number(u.protected_access || u.is_erp_admin || 0);
            var action = '—';
            if (canManage()) {
                action = protectedUser ? '<span class="pm-status-chip pm-status-info">ERP Authority</span>' : '<button class="pm-btn pm-btn-soft" data-user-manage="' + u.id + '"><i data-lucide="user-cog"></i> Manage</button>';
            }
            return '<tr><td><div class="prp-user-name"><strong>' + esc(u.display_name || ('User #' + u.id)) + '</strong><small>' + esc(u.email || u.external_email || '') + '</small></div></td><td>' + esc(u.role_name || (protectedUser ? 'ERP Owner / Admin' : 'Unassigned')) + '</td><td><span class="pm-status-chip">' + esc(u.access_level || '—') + '</span></td><td>' + esc(u.effective_permission_count || 0) + '</td><td>' + statusChip(u.access_status || u.status) + '</td><td>' + action + '</td></tr>';
        }).join('');
        return '<div class="pm-ui-panel"><div class="pm-ui-panel-head"><div><h2 class="pm-ui-panel-title"><i data-lucide="users-round"></i> User access</h2><p class="pm-ui-panel-note">The PMS Role controls module permissions. ERP Module Gate only controls whether the user may enter PMS; ERP Owner/Admin authority remains protected. Role changes apply on the user\'s next PMS page refresh.</p></div></div><div class="pm-ui-table-wrap"><table class="prp-user-table"><thead><tr><th>User</th><th>PMS Role</th><th>ERP Module Gate</th><th>Effective Permissions</th><th>Status</th><th></th></tr></thead><tbody>' + (rows || '<tr><td colspan="6">No users have active PMS module access.</td></tr>') + '</tbody></table></div></div>';
    }

    function renderProjectRoles() {
        var roles = arr(state.data.project_roles);
        if (!state.projectRole && roles.length) state.projectRole = roles[0].id;
        var selected = projectRoleById(state.projectRole);
        var locked = projectRoleLocked(selected);
        return '<div class="prp-matrix-layout"><aside class="pm-ui-panel"><div class="pm-ui-panel-head"><div><h2 class="pm-ui-panel-title">Project roles</h2></div>' + (canManage() ? '<button class="pm-btn pm-btn-soft" data-new-project-role title="Create project role"><i data-lucide="plus"></i></button>' : '') + '</div><div class="pm-ui-panel-body"><div class="prp-role-select-list">' + roles.map(function (r) {
            return '<button class="prp-role-select' + (Number(r.id) === Number(state.projectRole) ? ' is-active' : '') + '" data-project-role-select="' + r.id + '"><span>' + esc(r.role_name) + '</span><small>' + esc(r.member_count || 0) + ' members · ' + esc(r.permission_count || 0) + ' perms</small></button>';
        }).join('') + '</div></div></aside><div class="pm-ui-panel"><div class="pm-ui-panel-head"><div><h2 class="pm-ui-panel-title"><i data-lucide="folder-key"></i> ' + esc(selected ? selected.role_name : 'Project Role') + '</h2><p class="pm-ui-panel-note">Project roles apply only inside projects where the ERP user is an active member.' + (locked ? ' Project Owner is protected and always retains full project authority.' : '') + '</p></div>' + (selected && canManage() ? '<button class="pm-btn pm-btn-soft" data-project-role-edit="' + selected.id + '"><i data-lucide="pencil"></i> Edit role</button>' : '') + '</div><div class="pm-ui-panel-body">' + permissionGroups(state.projectRole, true, locked) + (canManage() && !locked ? '<div class="prp-actions"><button class="pm-btn pm-btn-primary" data-save-project-matrix><i data-lucide="save"></i> Save project permissions</button></div>' : '') + '</div></div></div>';
    }

    function renderAudit() {
        var rows = arr(state.data.audit_logs).map(function (a) {
            return '<tr><td>' + esc(a.created_at || '') + '</td><td>' + esc(a.action_key || '') + '</td><td>' + esc(a.entity_type || '') + '</td><td>' + esc(a.actor_user_id || '—') + '</td><td>' + esc(a.target_user_id || a.target_role_id || '—') + '</td><td>' + esc(a.note || '') + '</td></tr>';
        }).join('');
        return '<div class="pm-ui-panel"><div class="pm-ui-panel-head"><div><h2 class="pm-ui-panel-title"><i data-lucide="history"></i> Permission audit</h2><p class="pm-ui-panel-note">Recent changes made from PMS security administration.</p></div></div><div class="pm-ui-table-wrap"><table class="prp-audit-table"><thead><tr><th>When</th><th>Action</th><th>Entity</th><th>Actor</th><th>Target</th><th>Note</th></tr></thead><tbody>' + (rows || '<tr><td colspan="6">No PMS permission changes recorded yet.</td></tr>') + '</tbody></table></div></div>';
    }

    function render() {
        if (!state.data) return;
        root.querySelector('[data-rp-mode]').innerHTML = '<i data-lucide="' + (canManage() ? 'shield-check' : 'eye') + '"></i> ' + (canManage() ? 'Security administrator' : 'Read only');
        root.querySelector('[data-rp-new-role]').hidden = !canManage();
        root.querySelector('[data-rp-kpi="roles"]').textContent = arr(state.data.module_roles).length;
        root.querySelector('[data-rp-kpi="permissions"]').textContent = totalPermissions();
        root.querySelector('[data-rp-kpi="users"]').textContent = arr(state.data.users).length;
        root.querySelector('[data-rp-kpi="project_roles"]').textContent = arr(state.data.project_roles).length;
        root.querySelectorAll('[data-rp-tab]').forEach(function (n) { n.classList.toggle('is-active', n.getAttribute('data-rp-tab') === state.tab); });
        var html = state.tab === 'module-roles' ? renderModuleRoles() : state.tab === 'matrix' ? renderMatrix() : state.tab === 'users' ? renderUsers() : state.tab === 'project-roles' ? renderProjectRoles() : renderAudit();
        root.querySelector('[data-rp-host]').innerHTML = '<div class="prp-panel is-active">' + html + '</div>';
        if (typeof PM.initLucide === 'function') PM.initLucide();
    }

    function load() {
        root.querySelector('[data-rp-host]').innerHTML = '<div class="prp-loading"><span class="pm-spinner"></span> Loading PMS security model…</div>';
        PM.apiGet('roles-permissions/data').then(function (d) { state.data = d || {}; render(); }).catch(function (e) {
            root.querySelector('[data-rp-host]').innerHTML = '<div class="prp-empty">' + esc(e.message || 'Unable to load roles and permissions.') + '</div>';
            toast('Security data unavailable', e.message || 'Unable to load roles and permissions.', 'danger');
        });
    }

    function openModuleRole(id) {
        var r = id ? roleById(id) : null;
        PM.openDrawer(r ? 'Edit module role' : 'New PMS module role', '<div class="prp-drawer-grid"><div class="pm-field"><label>Role name</label><input data-rp-role-name value="' + esc(r ? r.role_name : '') + '"' + (r && r.is_system ? ' disabled' : '') + '></div><div class="pm-field"><label>Description</label><textarea data-rp-role-desc>' + esc(r ? r.description : '') + '</textarea></div><div class="pm-field"><label>Status</label><select data-rp-role-status' + (r && r.is_system ? ' disabled' : '') + '><option value="active"' + (!r || r.status === 'active' ? ' selected' : '') + '>Active</option><option value="inactive"' + (r && r.status === 'inactive' ? ' selected' : '') + '>Inactive</option></select>' + (r && r.is_system ? '<small>System roles are protected and cannot be disabled.</small>' : '') + '</div><button class="pm-btn pm-btn-primary" data-rp-role-save>Save role</button></div>');
        var d = document.querySelector('[data-pm-drawer-body]'), b = d && d.querySelector('[data-rp-role-save]');
        if (b) b.onclick = function () {
            // Creating a role posts id:0, so a double-click used to create two roles.
            if (b.disabled) { return; }
            b.disabled = true;
            PM.apiPost('roles-permissions/module-role', { id: r ? r.id : 0, role_name: (d.querySelector('[data-rp-role-name]') || {}).value || '', description: (d.querySelector('[data-rp-role-desc]') || {}).value || '', status: (d.querySelector('[data-rp-role-status]') || {}).value || 'active' }).then(function () { PM.closeDrawer(); toast('Role saved', 'PMS module role updated.'); load(); }).catch(function (e) { b.disabled = false; toast('Role not saved', e.message, 'danger'); });
        };
    }

    function openUser(id) {
        var u = arr(state.data.users).find(function (x) { return Number(x.id) === Number(id); });
        if (!u) return;
        if (Number(u.protected_access || u.is_erp_admin || 0) === 1) {
            PM.openDrawer('ERP authority', '<div class="prp-drawer-grid"><div class="prp-user-name"><strong>' + esc(u.display_name || ('User #' + u.id)) + '</strong><small>' + esc(u.email || u.external_email || '') + '</small></div><div class="pm-project-access-note"><i data-lucide="shield-check"></i><span>This user has ERP Owner/Admin authority. PMS cannot replace the role or apply user-level PMS permission overrides that would downgrade that authority.</span></div><div><strong>Effective permissions</strong><div class="pm-ui-row-sub">' + esc(u.effective_permission_count || 0) + ' PMS module permissions.</div></div></div>');
            if (PM.initLucide) PM.initLucide();
            return;
        }
        var roles = arr(state.data.module_roles).filter(function (r) { return r.status === 'active'; });
        var over = (state.data.user_overrides || {})[String(id)] || {};
        var permissions = [];
        arr(state.data.module_permissions).forEach(function (g) { arr(g.items).forEach(function (p) { if (p.permission_key !== 'project_management.access') permissions.push(p); }); });
        var html = '<div class="prp-drawer-grid">' +
            '<div class="prp-user-name"><strong>' + esc(u.display_name || ('User #' + u.id)) + '</strong><small>' + esc(u.email || u.external_email || '') + '</small></div>' +
            '<div class="pm-project-access-note"><i data-lucide="info"></i><span><strong>PMS role:</strong> controls the pages and module actions available to this user. <strong>ERP Module Gate:</strong> ' + esc(u.access_level || 'viewer') + ' only controls entry to PMS.</span></div>' +
            '<div class="pm-ui-row"><div><strong>Current effective access</strong><div class="pm-ui-row-sub">' + esc(u.effective_permission_count || 0) + ' PMS permissions · current role: ' + esc(u.role_name || 'Unassigned') + '</div></div></div>' +
            '<div class="pm-field"><label>Primary PMS role</label><select data-user-role>' + roles.map(function (r) { return '<option value="' + r.id + '"' + (Number(r.id) === Number(u.role_id) ? ' selected' : '') + '>' + esc(r.role_name) + '</option>'; }).join('') + '</select><small>The user should refresh/reopen PMS after a role change so the sidebar and page access are rebuilt.</small></div>' +
            '<button class="pm-btn pm-btn-primary" data-user-role-save><i data-lucide="save"></i> Save PMS role</button>' +
            '<div class="pm-ui-divider"></div><div><strong>Permission overrides</strong><div class="pm-ui-row-sub">Inherit uses the assigned role. Allow or Deny applies to that user only. PMS module access itself is controlled by ERP and cannot be overridden here.</div></div>' +
            '<div class="prp-override-list">' + permissions.map(function (p) { var key = p.permission_key, v = over[key] || 'inherit'; return '<div class="prp-override-row"><div><strong>' + esc(p.permission_name || key) + '</strong><small>' + esc(key) + '</small></div><select data-user-override="' + esc(key) + '"><option value="inherit"' + (v === 'inherit' ? ' selected' : '') + '>Inherit</option><option value="allow"' + (v === 'allow' ? ' selected' : '') + '>Allow</option><option value="deny"' + (v === 'deny' ? ' selected' : '') + '>Deny</option></select></div>'; }).join('') + '</div>' +
            '<button class="pm-btn pm-btn-primary" data-user-overrides-save><i data-lucide="shield-check"></i> Save overrides</button></div>';
        PM.openDrawer('Manage PMS user access', html);
        var d = document.querySelector('[data-pm-drawer-body]');
        if (PM.initLucide) PM.initLucide();
        var roleButton = d && d.querySelector('[data-user-role-save]');
        if (roleButton) roleButton.onclick = function () {
            var roleId = Number((d.querySelector('[data-user-role]') || {}).value || 0);
            if (!roleId) { toast('Choose a role', 'Select an active PMS role first.', 'warning'); return; }
            roleButton.disabled = true;
            PM.apiPost('roles-permissions/user-role', { user_id: id, role_id: roleId }).then(function (data) {
                PM.closeDrawer();
                toast('PMS role updated', (data && data.role_name ? data.role_name + ' assigned. ' : '') + 'Ask the user to refresh/reopen PMS to rebuild navigation.');
                return load();
            }).catch(function (e) {
                roleButton.disabled = false;
                toast('Role not updated', e.message || 'Unable to change the PMS role.', 'danger');
            });
        };
        var overrideButton = d && d.querySelector('[data-user-overrides-save]');
        if (overrideButton) overrideButton.onclick = function () {
            var o = {};
            d.querySelectorAll('[data-user-override]').forEach(function (n) { o[n.getAttribute('data-user-override')] = n.value; });
            overrideButton.disabled = true;
            PM.apiPost('roles-permissions/user-overrides', { user_id: id, overrides: o }).then(function () {
                PM.closeDrawer();
                toast('Overrides saved', 'User-specific PMS permissions updated. Ask the user to refresh/reopen PMS.');
                return load();
            }).catch(function (e) {
                overrideButton.disabled = false;
                toast('Overrides not saved', e.message || 'Unable to update overrides.', 'danger');
            });
        };
    }

    function openProjectRole(id) {
        var r = id ? projectRoleById(id) : null;
        var ownerLocked = projectRoleLocked(r);
        PM.openDrawer(r ? 'Edit project role' : 'New project role', '<div class="prp-drawer-grid"><div class="pm-field"><label>Role name</label><input data-pr-name value="' + esc(r ? r.role_name : '') + '"' + (r && r.is_system ? ' disabled' : '') + '></div><div class="pm-field"><label>Description</label><textarea data-pr-desc>' + esc(r ? r.description : '') + '</textarea></div><div class="pm-field"><label>Derived access level</label><select data-pr-access' + (ownerLocked ? ' disabled' : '') + '>' + ['full', 'manage_work', 'contribute', 'review_only', 'view_only'].map(function (v) { return '<option value="' + v + '"' + (r && r.default_access_level === v ? ' selected' : '') + '>' + esc(v.replace(/_/g, ' ')) + '</option>'; }).join('') + '</select><small>This is a derived access label. The permission matrix is authoritative.</small></div><div class="pm-field"><label>Status</label><select data-pr-status' + (r && r.is_system ? ' disabled' : '') + '><option value="active"' + (!r || r.status === 'active' ? ' selected' : '') + '>Active</option><option value="inactive"' + (r && r.status === 'inactive' ? ' selected' : '') + '>Inactive</option></select>' + (r && r.is_system ? '<small>System project roles are protected and cannot be disabled.</small>' : '') + '</div><button class="pm-btn pm-btn-primary" data-pr-save>Save project role</button></div>');
        var d = document.querySelector('[data-pm-drawer-body]');
        var pb = d.querySelector('[data-pr-save]');
        pb.onclick = function () { if (pb.disabled) { return; } pb.disabled = true; PM.apiPost('roles-permissions/project-role', { id: r ? r.id : 0, role_name: (d.querySelector('[data-pr-name]') || {}).value || '', description: (d.querySelector('[data-pr-desc]') || {}).value || '', default_access_level: (d.querySelector('[data-pr-access]') || {}).value || (ownerLocked ? 'full' : 'contribute'), status: (d.querySelector('[data-pr-status]') || {}).value || 'active' }).then(function () { PM.closeDrawer(); toast('Project role saved', 'Project role catalog updated.'); load(); }).catch(function (e) { pb.disabled = false; toast('Project role not saved', e.message, 'danger'); }); };
    }

    function checkedKeys() { return [].slice.call(root.querySelectorAll('[data-rp-permission]:checked')).map(function (n) { return n.getAttribute('data-rp-permission'); }); }

    root.addEventListener('click', function (e) {
        var tab = e.target.closest('[data-rp-tab]'); if (tab) { state.tab = tab.getAttribute('data-rp-tab'); render(); return; }
        if (e.target.closest('[data-rp-refresh]')) { load(); return; }
        if (e.target.closest('[data-rp-new-role]')) { openModuleRole(0); return; }
        var re = e.target.closest('[data-module-role-edit]'); if (re) { openModuleRole(re.getAttribute('data-module-role-edit')); return; }
        var rm = e.target.closest('[data-module-role-matrix]'); if (rm) { state.matrixRole = Number(rm.getAttribute('data-module-role-matrix')); state.tab = 'matrix'; render(); return; }
        var mr = e.target.closest('[data-matrix-role]'); if (mr) { state.matrixRole = Number(mr.getAttribute('data-matrix-role')); render(); return; }
        if (e.target.closest('[data-save-module-matrix]')) { var moduleRole = roleById(state.matrixRole); if (moduleRoleLocked(moduleRole)) { toast('Protected role', 'PMS Admin always retains the complete PMS module permission set.', 'warning'); return; } PM.apiPost('roles-permissions/module-role/' + state.matrixRole + '/permissions', { permission_keys: checkedKeys() }).then(function () { toast('Permissions saved', 'ERP PMS role matrix updated.'); load(); }).catch(function (er) { toast('Permissions not saved', er.message, 'danger'); }); return; }
        var um = e.target.closest('[data-user-manage]'); if (um) { openUser(um.getAttribute('data-user-manage')); return; }
        var ps = e.target.closest('[data-project-role-select]'); if (ps) { state.projectRole = Number(ps.getAttribute('data-project-role-select')); render(); return; }
        if (e.target.closest('[data-new-project-role]')) { openProjectRole(0); return; }
        var pe = e.target.closest('[data-project-role-edit]'); if (pe) { openProjectRole(pe.getAttribute('data-project-role-edit')); return; }
        if (e.target.closest('[data-save-project-matrix]')) { var projectRole = projectRoleById(state.projectRole); if (projectRoleLocked(projectRole)) { toast('Protected role', 'Project Owner always retains full project authority.', 'warning'); return; } PM.apiPost('roles-permissions/project-role/' + state.projectRole + '/permissions', { permission_keys: checkedKeys() }).then(function () { toast('Project permissions saved', 'Project role matrix updated.'); load(); }).catch(function (er) { toast('Project permissions not saved', er.message, 'danger'); }); return; }
    });

    load();
}());
</script>
