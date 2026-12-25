<section class="pm-ui-page pm-people-page" data-pm-page-root="people">
    <style>
        .pm-people-page .pm-people-hero{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:16px;align-items:start;padding:24px 26px;border:1px solid var(--pm-border);border-radius:var(--pm-radius-card);background:var(--pm-surface);box-shadow:var(--pm-shadow-sm)}
        .pm-people-page .pm-people-hero-copy{max-width:720px}
        .pm-people-page .pm-people-hero-actions{display:flex;gap:10px;align-items:center;justify-content:flex-end;flex-wrap:wrap}
        .pm-people-page .pm-people-flow{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin-top:14px;max-width:920px}
        .pm-people-page .pm-people-flow-step{display:grid;grid-template-columns:auto 1fr;gap:10px;align-items:center;padding:10px 12px;border:1px solid var(--pm-border);border-radius:var(--pm-radius-control);background:var(--pm-surface-soft);min-height:58px}
        .pm-people-page .pm-people-flow-step span{width:28px;height:28px;border-radius:var(--pm-radius-control);display:inline-flex;align-items:center;justify-content:center;background:var(--pm-primary-soft);color:var(--pm-primary);font-weight:650;font-size:13px}
        .pm-people-page .pm-people-flow-step strong{display:block;color:var(--pm-text);font-size:13px;line-height:1.25}
        .pm-people-page .pm-people-flow-step small{display:block;color:var(--pm-muted);font-size:12px;line-height:1.25;margin-top:2px}
        .pm-people-page .pm-people-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-top:14px}
        .pm-people-page .pm-people-kpi{display:grid;grid-template-columns:1fr auto;gap:10px;align-items:center;padding:14px 16px;border:1px solid var(--pm-border);border-radius:var(--pm-radius-card);background:var(--pm-surface);box-shadow:var(--pm-shadow-sm);min-height:86px}
        .pm-people-page .pm-people-kpi span{display:block;color:var(--pm-muted);font-size:12px;text-transform:uppercase;letter-spacing:.04em;font-weight:650}
        .pm-people-page .pm-people-kpi strong{display:block;color:var(--pm-text);font-size:28px;line-height:1;margin-top:7px;font-weight:650}
        .pm-people-page .pm-people-kpi small{display:block;color:var(--pm-muted);font-size:12px;margin-top:6px}
        .pm-people-page .pm-people-kpi i{width:30px;height:30px;padding:7px;border-radius:var(--pm-radius-control);background:var(--pm-primary-soft);color:var(--pm-primary)}
        .pm-people-page .pm-people-layout{display:grid;grid-template-columns:minmax(0,1fr) minmax(370px,410px);gap:16px;align-items:stretch;margin-top:16px}
        .pm-people-page .pm-people-directory-panel,.pm-people-page .pm-people-side-panel{height:min(640px,calc(100vh - 315px));min-height:520px;display:flex;flex-direction:column;overflow:hidden}
        .pm-people-page .pm-people-toolbar{display:grid;grid-template-columns:minmax(220px,1fr) 145px 145px auto;gap:10px;align-items:end}
        .pm-people-page .pm-people-table-wrap{overflow:auto;border-top:1px solid var(--pm-border);background:var(--pm-surface);scrollbar-width:thin;scrollbar-color:var(--pm-border-strong) transparent;flex:1;min-height:0}
        .pm-people-page .pm-people-table-wrap::-webkit-scrollbar{width:6px;height:6px}
        .pm-people-page .pm-people-table-wrap::-webkit-scrollbar-track{background:transparent}
        .pm-people-page .pm-people-table-wrap::-webkit-scrollbar-thumb{background:var(--pm-border-strong);border-radius:var(--pm-radius-chip)}
        .pm-people-page .pm-people-table{width:100%;min-width:700px;border-collapse:separate;border-spacing:0}
        .pm-people-page .pm-people-table th,.pm-people-page .pm-people-table td{padding:12px 16px;border-bottom:1px solid var(--pm-border);text-align:left;vertical-align:middle}
        .pm-people-page .pm-people-table th{position:sticky;top:0;z-index:1;font-size:12px;text-transform:uppercase;letter-spacing:.04em;color:var(--pm-muted);background:var(--pm-surface-soft);font-weight:650}
        .pm-people-page .pm-people-table tr:last-child td{border-bottom:0}
        .pm-people-page .pm-people-table tr:hover td{background:var(--pm-surface-soft)}
        .pm-people-page .pm-person-name{display:flex;gap:10px;align-items:center;min-width:230px}
        .pm-people-page .pm-person-avatar{width:34px;height:34px;border-radius:8px;background:var(--pm-primary-soft);color:var(--pm-primary);display:inline-flex;align-items:center;justify-content:center;font-weight:650;font-size:13px;flex:0 0 auto}
        .pm-people-page .pm-person-name strong{display:block;color:var(--pm-text);font-weight:650}
        .pm-people-page .pm-person-name small,.pm-people-page .pm-people-muted{display:block;color:var(--pm-muted);font-size:12px;margin-top:2px;line-height:1.35}
        .pm-people-page .pm-person-meta strong{display:block;color:var(--pm-text);font-size:13px;font-weight:650}
        .pm-people-page .pm-people-side-tabs{display:flex;gap:8px;padding:12px 14px;border-bottom:1px solid var(--pm-border);background:var(--pm-surface)}
        .pm-people-page .pm-people-side-tabs .pm-ui-tab{flex:1;justify-content:center}
        .pm-people-page .pm-people-side-body{overflow:auto;scrollbar-width:thin;scrollbar-color:var(--pm-border-strong) transparent;flex:1;min-height:0}
        .pm-people-page .pm-people-side-body::-webkit-scrollbar{width:6px;height:6px}
        .pm-people-page .pm-people-side-body::-webkit-scrollbar-thumb{background:var(--pm-border-strong);border-radius:var(--pm-radius-chip)}
        .pm-people-page .pm-people-mode-panel{display:none;padding:14px}
        .pm-people-page .pm-people-mode-panel.pm-is-active{display:block}
        .pm-people-page .pm-person-form{display:grid;gap:10px}
        .pm-people-page .pm-form-grid-2{display:grid;grid-template-columns:1fr 1fr;gap:10px}
        .pm-people-page .pm-people-section-title{display:flex;align-items:center;gap:8px;margin:2px 0 2px;color:var(--pm-text);font-weight:650;font-size:14px}
        .pm-people-page .pm-people-section-title i{width:17px;height:17px;color:var(--pm-primary)}
        .pm-people-page .pm-identity-result{display:none;padding:10px;border:1px solid var(--pm-border);border-radius:var(--pm-radius-control);background:var(--pm-surface-soft);color:var(--pm-muted);font-size:13px;line-height:1.45}
        .pm-people-page .pm-identity-result.is-visible{display:block}
        .pm-people-page .pm-team-picker{display:grid;gap:10px;padding:12px;border:1px solid var(--pm-border);border-radius:var(--pm-radius-card);background:var(--pm-surface-soft)}
        .pm-people-page .pm-member-list{display:grid;gap:9px;margin-top:12px;max-height:260px;overflow:auto;padding-right:4px;scrollbar-width:thin;scrollbar-color:var(--pm-border-strong) transparent}
        .pm-people-page .pm-member-list::-webkit-scrollbar{width:6px}
        .pm-people-page .pm-member-list::-webkit-scrollbar-thumb{background:var(--pm-border-strong);border-radius:var(--pm-radius-chip)}
        .pm-people-page .pm-member-row{display:grid;grid-template-columns:1fr auto;gap:10px;align-items:center;padding:10px 11px;border:1px solid var(--pm-border);border-radius:var(--pm-radius-control);background:var(--pm-surface)}
        .pm-people-page .pm-member-row strong{display:block;font-size:14px;color:var(--pm-text);font-weight:650}
        .pm-people-page .pm-member-row small{display:block;color:var(--pm-muted);font-size:12px;margin-top:2px;line-height:1.35}
        .pm-people-page .pm-people-action-cell{text-align:right;white-space:nowrap}
        .pm-people-page .pm-people-empty-row{padding:28px 16px!important;text-align:center;color:var(--pm-muted)}
        .pm-people-page .pm-people-compact-actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
        @media (max-width:1200px){.pm-people-page .pm-people-layout{grid-template-columns:1fr}.pm-people-page .pm-people-directory-panel,.pm-people-page .pm-people-side-panel{height:auto;min-height:0}.pm-people-page .pm-people-table-wrap{max-height:420px}.pm-people-page .pm-people-side-body{max-height:none}.pm-people-page .pm-member-list{max-height:300px}}
        @media (max-width:900px){.pm-people-page .pm-people-hero{grid-template-columns:1fr}.pm-people-page .pm-people-hero-actions{justify-content:flex-start}.pm-people-page .pm-people-flow,.pm-people-page .pm-people-kpis{grid-template-columns:1fr 1fr}.pm-people-page .pm-people-toolbar{grid-template-columns:1fr 1fr}.pm-people-page .pm-people-toolbar .pm-people-compact-actions{grid-column:1/-1}.pm-people-page .pm-people-table{min-width:680px}}
        @media (max-width:640px){.pm-people-page .pm-people-flow,.pm-people-page .pm-people-kpis,.pm-people-page .pm-people-toolbar,.pm-people-page .pm-form-grid-2{grid-template-columns:1fr}.pm-people-page .pm-people-table{min-width:620px}}
    </style>

    <div class="pm-people-hero pm-page-command-header">
        <nav class="pm-page-breadcrumbs" aria-label="Breadcrumb">
            <button type="button" data-pm-page="dashboard">Dashboard</button><i data-lucide="chevron-right"></i><span>People</span>
        </nav>
        <div class="pm-page-title-row">
            <div class="pm-page-command-copy pm-people-hero-copy">
                <h1 class="pm-ui-title">People</h1>
                <p class="pm-ui-subtitle">Manage ERP-backed PMS users, identity verification, access state, and project membership from one directory.</p>
            </div>
            <div class="pm-actions pm-people-hero-actions">
                <button class="pm-btn" type="button" data-pm-people-sync data-pm-people-admin-action><i data-lucide="refresh-cw"></i> Sync ERP Users</button>
                <button class="pm-btn pm-btn-primary" type="button" data-pm-people-focus-form data-pm-people-admin-action><i data-lucide="user-plus"></i> Add User</button>
            </div>
        </div>
    </div>

    <div class="pm-people-kpis">
        <article class="pm-people-kpi"><div><span>Directory</span><strong data-pm-people-count>0</strong><small>PMS people/users</small></div><i data-lucide="contact"></i></article>
        <article class="pm-people-kpi"><div><span>Verified</span><strong data-pm-verified-people-count>0</strong><small>eFactor linked</small></div><i data-lucide="badge-check"></i></article>
        <article class="pm-people-kpi"><div><span>Project Team</span><strong data-pm-member-count>0</strong><small>Selected project members</small></div><i data-lucide="users"></i></article>
        <article class="pm-people-kpi"><div><span>Can Login</span><strong data-pm-login-count>0</strong><small>ERP/PMS access enabled</small></div><i data-lucide="key-round"></i></article>
    </div>

    <div class="pm-people-layout">
        <div class="pm-ui-panel pm-people-directory-panel">
            <div class="pm-ui-panel-head">
                <div>
                    <h2 class="pm-ui-panel-title">Employee / user directory</h2>
                    <p class="pm-ui-panel-note">Browse PMS users, verify login access, and assign people to the selected project from the action column.</p>
                </div>
                <span class="pm-status-chip pm-status-info" data-pm-people-visible>Loading</span>
            </div>
            <div class="pm-ui-panel-body">
                <div class="pm-people-toolbar pm-page-filter-toolbar">
                    <div class="pm-field"><label>Search</label><input type="search" placeholder="Name, code, eFactor ID, email, department" data-pm-people-filter="text"></div>
                    <div class="pm-field"><label>Source</label><select data-pm-people-filter="source"><option value="">All sources</option><option value="efactor">eFactor</option><option value="erp">ERP sync</option><option value="pms">PMS manual</option></select></div>
                    <div class="pm-field"><label>Status</label><select data-pm-people-filter="status"><option value="">All statuses</option><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
                    <div class="pm-people-compact-actions">
                        <button class="pm-btn pm-btn-soft" type="button" data-pm-people-clear><i data-lucide="rotate-ccw"></i> Clear</button>
                        <button class="pm-btn pm-btn-soft" type="button" data-pm-people-reload><i data-lucide="refresh-cw"></i> Reload</button>
                    </div>
                </div>
            </div>
            <div class="pm-people-table-wrap">
                <table class="pm-people-table">
                    <thead><tr><th>Employee / User</th><th>Department</th><th>Access</th><th>Status</th><th class="pm-people-action-cell">Action</th></tr></thead>
                    <tbody data-pm-people-rows><tr><td class="pm-people-empty-row" colspan="5">Loading people...</td></tr></tbody>
                </table>
            </div>
        </div>

        <aside class="pm-ui-panel pm-people-side-panel" id="pmPmsPersonForm">
            <div class="pm-ui-panel-head">
                <div>
                    <h2 class="pm-ui-panel-title">People workspace</h2>
                    <p class="pm-ui-panel-note">Verify a user, enable PMS access, or manage team assignment.</p>
                </div>
            </div>
            <div class="pm-people-side-tabs" role="tablist" aria-label="People workspace tabs">
                <button class="pm-ui-tab pm-is-active" type="button" data-pm-people-mode="add" data-pm-people-admin-action><i data-lucide="user-plus"></i> Add User</button>
                <button class="pm-ui-tab" type="button" data-pm-people-mode="assign"><i data-lucide="user-round-plus"></i> Assign Team</button>
            </div>
            <div class="pm-people-side-body">
                <div class="pm-people-mode-panel pm-is-active" data-pm-people-mode-panel="add">
                    <form class="pm-person-form" data-pm-create-person>
                        <div class="pm-people-section-title"><i data-lucide="fingerprint"></i> eFactor identity</div>
                        <div class="pm-form-grid-2">
                            <div class="pm-field"><label>eFactor User ID *</label><input name="factor_user_id" type="number" min="1" placeholder="177" required></div>
                            <div class="pm-field"><label>Employee Code</label><input name="employee_code" type="text" placeholder="Auto: PME-{ID}"></div>
                        </div>
                        <div class="pm-field"><label>eFactor Email *</label><input name="efactor_email" type="email" placeholder="name@company.com" required></div>
                        <div class="pm-field"><label>eFactor Mobile *</label><input name="efactor_mobile" type="tel" placeholder="Mobile linked to eFactor" required></div>
                        <div class="pm-identity-result" data-pm-identity-result></div>

                        <div class="pm-people-section-title"><i data-lucide="id-card"></i> PMS profile</div>
                        <div class="pm-field"><label>Display Name</label><input name="display_name" type="text" placeholder="Auto from eFactor if empty"></div>
                        <div class="pm-form-grid-2">
                            <div class="pm-field"><label>Department</label><input name="department_name" type="text" placeholder="Engineering"></div>
                            <div class="pm-field"><label>Designation</label><input name="designation_name" type="text" placeholder="Project Engineer"></div>
                        </div>
                        <div class="pm-ui-inline-actions">
                            <button class="pm-btn pm-btn-soft" type="button" data-pm-verify-efactor><i data-lucide="badge-check"></i> Verify eFactor</button>
                            <button class="pm-btn pm-btn-primary" type="submit"><i data-lucide="user-plus"></i> Save & Enable Access</button>
                        </div>
                    </form>
                </div>

                <div class="pm-people-mode-panel" data-pm-people-mode-panel="assign">
                    <div class="pm-team-picker">
                        <div class="pm-people-section-title"><i data-lucide="folder-kanban"></i> Project team assignment</div>
                        <div class="pm-field"><label>Project</label><select data-pm-team-project><option value="">Loading projects...</option></select></div>
                        <div class="pm-form-grid-2">
                            <div class="pm-field"><label>Project Role</label><select data-pm-team-role><option value="">Select a project first</option></select></div>
                            <div class="pm-field"><label>Allocation %</label><input type="number" min="0" max="100" value="100" data-pm-team-allocation></div>
                        </div>
                        <p class="pm-people-muted" data-pm-team-access-note>Choose a project first. Project Role is the authority for project permissions; there is no separate editable access level.</p>
                    </div>
                    <div class="pm-member-list" data-pm-project-members><div class="pm-muted-state">Select a project.</div></div>
                </div>
            </div>
        </aside>
    </div>

    <script>
        (function () {
            var root = document.querySelector('[data-pm-page-root="people"]');
    // Bail on the pre-shell pass without consuming the ready flag, so the
    // shell's bootstrap re-run is the one that actually initialises the page.
    if (!root || !window.ProjectManagement || root.dataset.pmPeopleReady === '1') { return; }
    root.dataset.pmPeopleReady = '1';
            var PM = window.ProjectManagement || {};
            var context = window.ProjectManagementContext || {};
            var people = [];
            var projects = [];
            var projectRoles = [];
            var selectedProjectId = '';
            var canManagePeople = false;
            var canManageMembers = false;
            function qs(sel){return root.querySelector(sel);} function qsa(sel){return Array.prototype.slice.call(root.querySelectorAll(sel));}
            function esc(v){return PM.escapeHtml ? PM.escapeHtml(v) : String(v == null ? '' : v).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c];});}
            function toast(t,m,type){ if(PM.toast){PM.toast(t,m,type||'success');} }
            function initials(name){return String(name||'PU').split(/\s+/).filter(Boolean).slice(0,2).map(function(x){return x.charAt(0).toUpperCase();}).join('') || 'PU';}
            function setMode(mode){
                qsa('[data-pm-people-mode]').forEach(function(btn){btn.classList.toggle('pm-is-active', btn.getAttribute('data-pm-people-mode') === mode);});
                qsa('[data-pm-people-mode-panel]').forEach(function(panel){panel.classList.toggle('pm-is-active', panel.getAttribute('data-pm-people-mode-panel') === mode);});
            }
            function applyPeoplePermissions(){
                qsa('[data-pm-people-admin-action]').forEach(function(node){node.hidden=!canManagePeople;});
                var addPanel=qs('[data-pm-people-mode-panel="add"]');
                if(addPanel){addPanel.hidden=!canManagePeople;}
                if(!canManagePeople && qs('[data-pm-people-mode="add"]') && qs('[data-pm-people-mode="add"]').classList.contains('pm-is-active')){
                    setMode('assign');
                }
            }
            function projectRoleOptions(){
                var roles=projectRoles.filter(function(role){
                    return String(role.status||'active').toLowerCase()==='active' && String(role.role_key||'').toLowerCase()!=='project_owner' && String(role.role_name||'').toLowerCase()!=='project owner';
                });
                return roles.length?roles.map(function(role){
                    return '<option value="'+esc(role.id||'')+'">'+esc(role.role_name||'Project Role')+'</option>';
                }).join(''):'<option value="">No assignable project roles</option>';
            }
            function renderProjectRoleSelect(){
                var select=qs('[data-pm-team-role]');
                if(!select){return;}
                select.innerHTML=projectRoleOptions();
                select.disabled=!canManageMembers || !projectRoles.length;
                var note=qs('[data-pm-team-access-note]');
                if(note){
                    note.textContent=canManageMembers
                        ? "Project Role controls the member\'s project permissions. Allocation is planning metadata only."
                        : 'You can view this project team, but your effective permissions do not allow member changes.';
                }
            }
            function personRow(p){
                var statusClass = p.status === 'active' ? 'pm-status-success' : 'pm-status-muted';
                var source = p.source || (p.factor_user_id ? 'efactor' : 'erp');
                var identity = p.factor_user_id ? ('eFactor #' + p.factor_user_id) : ('ERP #' + (p.erp_user_id || '—'));
                var assignable = canManageMembers && Number(p.can_login||0)===1 && String(p.status||'active').toLowerCase()==='active';
                var edit = canManagePeople && Number(p.erp_user_id||0)>0
                    ? '<button class="pm-btn pm-btn-soft" type="button" data-pm-edit-person-profile="'+esc(p.id)+'"><i data-lucide="pencil"></i> Edit Profile</button>'
                    : '';
                var assign = assignable
                    ? '<button class="pm-btn pm-btn-soft" type="button" data-pm-add-person-to-project="'+esc(p.id)+'"><i data-lucide="user-plus"></i> Assign</button>'
                    : (!edit ? '<span class="pm-status-chip">'+(Number(p.can_login||0)===1?'View only':'No PMS login')+'</span>' : '');
                var action = '<div class="pm-people-compact-actions">'+edit+assign+'</div>';
                return '<tr data-person-id="'+esc(p.id)+'" data-person-source="'+esc(source)+'" data-person-status="'+esc(p.status||'active')+'" data-person-text="'+esc(((p.display_name||'')+' '+(p.employee_code||'')+' '+(p.work_email||'')+' '+(p.factor_user_id||'')+' '+(p.department_name||'')+' '+(p.designation_name||'')).toLowerCase())+'">' +
                    '<td><div class="pm-person-name"><span class="pm-person-avatar">'+esc(initials(p.display_name))+'</span><span><strong>'+esc(p.display_name || 'Unnamed User')+'</strong><small>'+esc((p.employee_code || 'No code') + (p.work_email ? ' · ' + p.work_email : '') + ' · ' + identity)+'</small></span></div></td>' +
                    '<td><div class="pm-person-meta"><strong>'+esc(p.department_name || 'No department')+'</strong><small class="pm-people-muted">'+esc(p.designation_name || 'No designation')+'</small></div></td>' +
                    '<td><span class="pm-status-chip pm-status-info">'+(Number(p.can_login||0) ? 'Can Login' : 'Directory')+'</span><small class="pm-people-muted">'+esc(source === 'efactor' ? 'eFactor linked' : (source === 'erp' ? 'ERP sync' : 'PMS directory'))+'</small></td>' +
                    '<td><span class="pm-status-chip '+statusClass+'">'+esc(p.status || 'active')+'</span></td>' +
                    '<td class="pm-people-action-cell">'+action+'</td>' +
                '</tr>';
            }
            function renderPeople(){
                var body=qs('[data-pm-people-rows]'), count=qs('[data-pm-people-count]'), verified=qs('[data-pm-verified-people-count]'), login=qs('[data-pm-login-count]');
                if(count){count.textContent=people.length;} if(verified){verified.textContent=people.filter(function(p){return Number(p.factor_user_id||0)>0;}).length;} if(login){login.textContent=people.filter(function(p){return Number(p.can_login||0)>0;}).length;}
                if(body){body.innerHTML=people.length?people.map(personRow).join(''):'<tr><td class="pm-people-empty-row" colspan="5">No PMS people found.</td></tr>';}
                applyFilters(); if(PM.initLucide){PM.initLucide();}
            }
            function applyFilters(){
                var text=((qs('[data-pm-people-filter="text"]')||{}).value||'').trim().toLowerCase(), source=(qs('[data-pm-people-filter="source"]')||{}).value||'', status=(qs('[data-pm-people-filter="status"]')||{}).value||'', visible=0;
                qsa('[data-person-id]').forEach(function(row){var ok=(!text||(row.getAttribute('data-person-text')||'').indexOf(text)!==-1)&&(!source||row.getAttribute('data-person-source')===source)&&(!status||row.getAttribute('data-person-status')===status);row.classList.toggle('pm-ui-hidden',!ok);if(ok){visible++;}});
                var v=qs('[data-pm-people-visible]'); if(v){v.textContent=visible+' visible';}
            }
            function renderProjects(){
                var select=qs('[data-pm-team-project]');
                if(!select){return;}
                select.innerHTML=projects.length?projects.map(function(p){return '<option value="'+esc(p.id)+'">'+esc((p.code||'')+' · '+(p.title||'Project'))+'</option>';}).join(''):'<option value="">No accessible projects</option>';
                selectedProjectId=select.value||(projects[0]?projects[0].id:'');
                loadMembers();
            }
            function renderMembers(members){
                var box=qs('[data-pm-project-members]'), count=qs('[data-pm-member-count]');
                if(count){count.textContent=members.length;}
                if(!box){return;}
                if(!members.length){box.innerHTML='<div class="pm-muted-state">No active members are assigned to this project.</div>';return;}
                box.innerHTML=members.map(function(m){
                    var isOwner=String(m.role_key||'').toLowerCase()==='project_owner'||String(m.role_name||'').toLowerCase()==='project owner';
                    var isSelf=String(m.user_id||'')===String(context.userId||'');
                    var remove=canManageMembers&&!isOwner&&!isSelf
                        ? '<button class="pm-btn pm-btn-soft" type="button" data-pm-remove-member="'+esc(m.id)+'" title="Remove project member"><i data-lucide="x"></i></button>'
                        : (isOwner?'<span class="pm-status-chip pm-status-info">Owner</span>':'');
                    var teamNames=Array.isArray(m.team_names)?m.team_names.filter(Boolean):[];
                    var teamText=teamNames.length?' · Teams: '+teamNames.join(', '):'';
                    return '<div class="pm-member-row"><div><strong>'+esc(m.display_name)+'</strong><small>'+esc((m.role_name||'Project Role')+' · '+(m.department_name||'No department')+' · '+(m.allocation_percent||100)+'% allocation'+teamText)+'</small></div>'+remove+'</div>';
                }).join('');
                if(PM.initLucide){PM.initLucide();}
            }
            function loadPeople(){
                if(!PM.apiGet){return Promise.resolve();}
                return PM.apiGet('people/data').then(function(data){
                    people=data.people||[];
                    canManagePeople=!!Number(data.can_manage||0);
                    applyPeoplePermissions();
                    renderPeople();
                }).catch(function(err){toast('People load failed',err.message||'Unable to load people.','danger');});
            }
            function loadProjects(){
                if(!PM.apiGet){return Promise.resolve();}
                return PM.apiGet('projects/data').then(function(data){
                    projects=(data.projects||[]).map(function(p){return{id:p.id,title:p.title||p.project_title,code:p.code||p.project_code};});
                    renderProjects();
                }).catch(function(){projects=[];renderProjects();});
            }
            function loadMembers(){
                selectedProjectId=(qs('[data-pm-team-project]')||{}).value||selectedProjectId;
                projectRoles=[];
                canManageMembers=false;
                renderProjectRoleSelect();
                if(!selectedProjectId||!PM.apiGet){renderMembers([]);renderPeople();return;}
                PM.apiGet('projects/'+encodeURIComponent(selectedProjectId)+'/members/data').then(function(data){
                    projectRoles=data.project_roles||[];
                    canManageMembers=!!Number(data.can_manage||0);
                    renderProjectRoleSelect();
                    renderMembers(data.members||[]);
                    renderPeople();
                }).catch(function(err){
                    renderMembers([]);
                    renderPeople();
                    toast('Members load failed',err.message||'Unable to load members.','danger');
                });
            }
            function openProfileEditor(personId){
                if(!canManagePeople){toast('Read only','People management permission is required.','warning');return;}
                if(!PM.apiGet||!PM.apiPost||!PM.openDrawer){toast('Profile unavailable','The profile editor could not be opened.','danger');return;}
                PM.apiGet('people/'+encodeURIComponent(personId)+'/profile').then(function(data){
                    var u=data.user||{}, p=data.person||{};
                    var html='<div class="pm-person-form">'+
                        '<div class="pm-project-access-note"><i data-lucide="database"></i><span>This edits the <strong>shared ERP user profile</strong>. PMS directory, project member, and team member display data will be synchronized automatically. eFactor identity linkage is not changed.</span></div>'+
                        '<div class="pm-form-grid-2"><div class="pm-field"><label>First name</label><input data-profile-field="first_name" value="'+esc(u.first_name||'')+'"></div><div class="pm-field"><label>Last name</label><input data-profile-field="last_name" value="'+esc(u.last_name||'')+'"></div></div>'+
                        '<div class="pm-field"><label>Display name</label><input data-profile-field="display_name" value="'+esc(u.display_name||p.display_name||'')+'"></div>'+
                        '<div class="pm-form-grid-2"><div class="pm-field"><label>Email</label><input type="email" data-profile-field="email" value="'+esc(u.email||p.work_email||'')+'"></div><div class="pm-field"><label>Phone</label><input type="tel" data-profile-field="phone" value="'+esc(u.phone||p.mobile||'')+'"></div></div>'+
                        '<div class="pm-form-grid-2"><div class="pm-field"><label>Department</label><input data-profile-field="department_name" value="'+esc(p.department_name||'')+'" placeholder="Optional"></div><div class="pm-field"><label>Designation</label><input data-profile-field="designation_name" value="'+esc(p.designation_name||'')+'" placeholder="Optional"></div></div>'+
                        '<div class="pm-ui-row-sub">Profile photo remains user-owned and can be changed by that user from Settings → My Profile.</div>'+
                        '<button class="pm-btn pm-btn-primary" type="button" data-save-person-profile><i data-lucide="save"></i> Save shared profile</button></div>';
                    PM.openDrawer('Edit user profile',html);
                    if(PM.initLucide){PM.initLucide();}
                    var d=document.querySelector('[data-pm-drawer-body]'), save=d&&d.querySelector('[data-save-person-profile]');
                    if(!save){return;}
                    save.onclick=function(){
                        var payload={};
                        d.querySelectorAll('[data-profile-field]').forEach(function(n){payload[n.getAttribute('data-profile-field')]=n.value;});
                        if(!String(payload.display_name||'').trim()){toast('Display name required','Enter the user display name.','warning');return;}
                        save.disabled=true;
                        PM.apiPost('people/'+encodeURIComponent(personId)+'/profile',payload).then(function(){
                            if(PM.closeDrawer){PM.closeDrawer();}
                            toast('Profile updated','Shared ERP profile and PMS identity labels were synchronized.');
                            return loadPeople().then(function(){if(selectedProjectId){loadMembers();}});
                        }).catch(function(err){save.disabled=false;toast('Profile not updated',err.message||'Unable to update the shared ERP profile.','danger');});
                    };
                }).catch(function(err){toast('Profile unavailable',err.message||'Unable to load the shared ERP profile.','danger');});
            }
            function collectForm(){var form=qs('[data-pm-create-person]'), payload={source:'efactor',status:'active',can_login:1}; if(!form){return payload;} Array.prototype.slice.call(form.elements).forEach(function(el){if(el.name){payload[el.name]=el.value;}}); return payload;}
            function setIdentityResult(html, type){var box=qs('[data-pm-identity-result]'); if(!box){return;} box.classList.add('is-visible'); box.innerHTML=html; box.classList.toggle('pm-status-danger', type==='danger');}
            root.addEventListener('input',function(e){if(e.target.matches('[data-pm-people-filter]')){applyFilters();}});
            root.addEventListener('change',function(e){if(e.target.matches('[data-pm-people-filter]')){applyFilters();} if(e.target.matches('[data-pm-team-project]')){loadMembers();}});
            root.addEventListener('click',function(e){
                var mode=e.target.closest('[data-pm-people-mode]'); if(mode){setMode(mode.getAttribute('data-pm-people-mode')); return;}
                var editProfile=e.target.closest('[data-pm-edit-person-profile]'); if(editProfile){openProfileEditor(editProfile.getAttribute('data-pm-edit-person-profile'));return;}
                var add=e.target.closest('[data-pm-add-person-to-project]'); if(add){selectedProjectId=(qs('[data-pm-team-project]')||{}).value||''; if(!selectedProjectId){setMode('assign');toast('Select project','Choose a project before assigning a member.','warning');return;} if(!canManageMembers){toast('Read only','Your project role does not allow member changes.','warning');return;} var roleId=(qs('[data-pm-team-role]')||{}).value||''; if(!roleId){toast('Select role','Choose an active project role before assigning this user.','warning');return;} var payload={people_id:add.getAttribute('data-pm-add-person-to-project'),project_role_id:Number(roleId||0),allocation_percent:(qs('[data-pm-team-allocation]')||{}).value||100}; PM.apiPost('projects/'+encodeURIComponent(selectedProjectId)+'/members/store',payload).then(function(data){loadMembers();setMode('assign');toast('Member assigned','ERP/eFactor user added to the selected project team.');}).catch(function(err){toast('Assign failed',err.message||'Unable to add member.','danger');});}
                var remove=e.target.closest('[data-pm-remove-member]'); if(remove){if(!canManageMembers){toast('Read only','Your project role does not allow member changes.','warning');return;} if(!window.confirm('Remove this member from the selected project? Active responsibilities must be reassigned first.')){return;} PM.apiPost('projects/members/remove/'+encodeURIComponent(remove.getAttribute('data-pm-remove-member')),{}).then(function(){loadMembers();toast('Member removed','Project member removed.');}).catch(function(err){toast('Remove failed',err.message||'Unable to remove member.','danger');});}
                if(e.target.closest('[data-pm-verify-efactor]')){if(!canManagePeople){toast('Read only','People management permission is required.','warning');return;}PM.apiPost('people/verify-efactor',collectForm()).then(function(data){var u=data.factor_user||{}, erp=data.erp_user_id||''; setIdentityResult('<strong>Verified:</strong> '+esc(u.display_name||('User #'+(u.id||'')))+' · eFactor #'+esc(u.id||'')+' · ERP #'+esc(erp||'will be enabled on save'),'success'); toast('eFactor verified','This user can be added to PMS.');}).catch(function(err){setIdentityResult('<strong>Verification failed:</strong> '+esc(err.message||'Check eFactor ID, email and mobile.'),'danger'); toast('Verify failed',err.message||'Check eFactor details.','danger');});}
                if(e.target.closest('[data-pm-people-sync]')){if(!canManagePeople){toast('Read only','People management permission is required.','warning');return;}PM.apiPost('people/sync',{}).then(function(data){people=data.people||[];renderPeople();toast('ERP users synced','Existing ERP PMS users copied into PMS people directory.');}).catch(function(err){toast('Sync failed',err.message||'Import SQL first or check logs.','danger');});}
                if(e.target.closest('[data-pm-people-reload]')){loadPeople();}
                if(e.target.closest('[data-pm-people-clear]')){qsa('[data-pm-people-filter]').forEach(function(n){n.value='';});applyFilters();}
                if(e.target.closest('[data-pm-people-focus-form]')){if(!canManagePeople){toast('Read only','People management permission is required.','warning');return;}setMode('add');var panel=document.getElementById('pmPmsPersonForm'); if(panel){panel.scrollIntoView({behavior:'smooth',block:'center'}); var input=panel.querySelector('input[name="factor_user_id"]'); if(input){input.focus();}}}
            });
            var form=qs('[data-pm-create-person]'); if(form){form.addEventListener('submit',function(e){e.preventDefault(); if(!canManagePeople){toast('Read only','People management permission is required.','warning');return;} PM.apiPost('people/store',collectForm()).then(function(data){people=data.people||people;renderPeople();form.reset();setIdentityResult('', 'success'); var box=qs('[data-pm-identity-result]'); if(box){box.classList.remove('is-visible');} toast('Employee/user saved','PMS access enabled and person added to directory.');}).catch(function(err){toast('Save failed',err.message||'Unable to save employee/user.','danger');});});}
            Promise.all([loadPeople(),loadProjects()]).then(function(){if(PM.initLucide){PM.initLucide();}});
        }());
    </script>
</section>
