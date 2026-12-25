<?php
$csrfName = function_exists('csrf_token') ? (string) csrf_token() : 'rise_csrf_token';
$csrfHash = function_exists('csrf_hash') ? (string) csrf_hash() : '';
$csrfHeader = function_exists('csrf_header') ? (string) csrf_header() : 'X-CSRF-TOKEN';
?>
<section class="inv-role-policy" id="inventoryRolePolicy"
    data-api-url="<?= esc(site_url('api/v1/inventory/access/roles-permissions')) ?>"
    data-save-url="<?= esc(site_url('api/v1/inventory/access/roles-permissions/save-user-access')) ?>"
    data-csrf-name="<?= esc($csrfName) ?>" data-csrf-hash="<?= esc($csrfHash) ?>" data-csrf-header="<?= esc($csrfHeader) ?>">
<style>
    .inv-role-policy, .inv-role-policy * { box-sizing: border-box; }
    .inv-role-policy { color: var(--inv-text); min-width: 0; font-family: inherit; font-size: 13px; }
    .inv-role-policy button, .inv-role-policy select { font-family: inherit; }
    .inv-role-policy button:focus-visible, .inv-role-policy select:focus-visible { outline: 2px solid var(--inv-primary); outline-offset: 2px; }
    .inv-role-policy .rp-hero,
    .inv-role-policy .rp-stat,
    .inv-role-policy .rp-panel,
    .inv-role-policy .rp-tabs { background: var(--inv-surface); border: 1px solid var(--inv-border); border-radius: var(--inv-radius-md, 8px); box-shadow: var(--inv-shadow-sm); }
    .inv-role-policy .rp-hero { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 19px 22px; margin-bottom: 14px; }
    .inv-role-policy .rp-headline { display: flex; align-items: center; gap: 13px; min-width: 0; }
    .inv-role-policy .rp-hero-icon,
    .inv-role-policy .rp-stat-icon,
    .inv-role-policy .rp-role-icon { display: inline-flex; align-items: center; justify-content: center; line-height: 0; flex: none; }
    .inv-role-policy .rp-hero-icon { width: 48px; height: 48px; border-radius: 9px; background: var(--inv-primary-soft); color: var(--inv-primary); }
    .inv-role-policy .rp-hero-icon svg,
    .inv-role-policy .rp-stat-icon svg,
    .inv-role-policy .rp-role-icon svg,
    .inv-role-policy .rp-panel-head h3 svg,
    .inv-role-policy .rp-btn svg,
    .inv-role-policy .rp-tab svg,
    .inv-role-policy .rp-note svg,
    .inv-role-policy .rp-chip svg { display: block; }
    .inv-role-policy .rp-hero-icon svg { width: 23px; height: 23px; }
    .inv-role-policy .rp-eyebrow { display: block; margin: 0 0 3px; color: var(--inv-muted); font-size: 11px; font-weight: 600; letter-spacing: .055em; text-transform: uppercase; }
    .inv-role-policy h2 { margin: 0 0 4px; font-size: 23px; font-weight: 650; line-height: 1.3; }
    .inv-role-policy .rp-copy { margin: 0; max-width: 680px; color: var(--inv-muted); font-size: 12px; line-height: 1.5; }
    .inv-role-policy .rp-actions { display: flex; align-items: center; justify-content: flex-end; gap: 8px; flex-wrap: wrap; }
    .inv-role-policy .rp-btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; min-height: 38px; padding: 9px 13px; border: 1px solid var(--inv-control-border, var(--inv-border)); border-radius: 6px; background: var(--inv-surface); color: var(--inv-text); font-size: 12px; font-weight: 600; white-space: nowrap; cursor: pointer; }
    .inv-role-policy .rp-btn:hover:not(:disabled) { background: var(--inv-surface-soft); }
    .inv-role-policy .rp-btn:disabled { opacity: .5; cursor: not-allowed; }
    .inv-role-policy .rp-btn.primary,
    body.inv-premium-ui .inv-page-content .inv-role-policy .rp-btn.primary { background: var(--inv-primary) !important; border-color: var(--inv-primary) !important; color: #fff !important; }
    .inv-role-policy .rp-btn.primary svg,
    body.inv-premium-ui .inv-page-content .inv-role-policy .rp-btn.primary svg { color: #fff !important; stroke: #fff !important; }
    .inv-role-policy .rp-btn svg { width: 15px; height: 15px; }
    .inv-role-policy .rp-metrics { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-bottom: 14px; }
    .inv-role-policy .rp-stat { min-height: 82px; padding: 15px; display: flex; align-items: center; gap: 12px; min-width: 0; }
    .inv-role-policy .rp-stat-icon { width: 42px; height: 42px; border-radius: 8px; background: var(--inv-primary-soft); color: var(--inv-primary); }
    .inv-role-policy .rp-stat-icon.green { background: var(--inv-emerald-soft); color: var(--inv-emerald); }
    .inv-role-policy .rp-stat-icon.violet { background: var(--inv-violet-soft); color: var(--inv-violet); }
    .inv-role-policy .rp-stat-icon.amber { background: var(--inv-amber-soft); color: var(--inv-amber); }
    .inv-role-policy .rp-stat-icon svg { width: 19px; height: 19px; }
    .inv-role-policy .rp-stat > div { min-width: 0; }
    .inv-role-policy .rp-stat > div > span { display: block; color: var(--inv-muted); font-size: 12px; font-weight: 500; }
    .inv-role-policy .rp-stat strong { display: block; margin-top: 3px; font-size: 22px; font-weight: 650; line-height: 1.1; }
    .inv-role-policy .rp-tabs { display: flex; align-items: center; gap: 4px; padding: 6px; margin-bottom: 14px; overflow-x: auto; }
    .inv-role-policy .rp-tab { flex: 0 0 auto; display: inline-flex; align-items: center; justify-content: center; gap: 8px; min-height: 36px; padding: 0 14px; border: 0; border-radius: 6px; background: transparent; color: var(--inv-muted); font-size: 12.5px; font-weight: 600; white-space: nowrap; cursor: pointer; }
    .inv-role-policy .rp-tab svg { width: 16px; height: 16px; }
    .inv-role-policy .rp-tab:hover:not(.is-active) { background: var(--inv-surface-soft); color: var(--inv-text); }
    .inv-role-policy .rp-tab.is-active,
    body.inv-premium-ui .inv-page-content .inv-role-policy .rp-tab.is-active { background: var(--inv-primary) !important; color: #fff !important; box-shadow: none !important; }
    .inv-role-policy .rp-tab.is-active svg,
    body.inv-premium-ui .inv-page-content .inv-role-policy .rp-tab.is-active svg { color: #fff !important; stroke: #fff !important; }
    .inv-role-policy .rp-panel[hidden] { display: none !important; }
    .inv-role-policy .rp-panel { overflow: hidden; margin-bottom: 14px; }
    .inv-role-policy .rp-panel-head { display: flex; align-items: center; justify-content: space-between; gap: 14px; padding: 16px 18px; border-bottom: 1px solid var(--inv-border); }
    .inv-role-policy .rp-panel-head h3 { display: flex; align-items: center; gap: 8px; margin: 0; font-size: 16px; font-weight: 650; }
    .inv-role-policy .rp-panel-head h3 svg { width: 17px; height: 17px; color: var(--inv-primary); }
    .inv-role-policy .rp-panel-head p { margin: 4px 0 0; color: var(--inv-muted); font-size: 12px; line-height: 1.45; }
    .inv-role-policy .rp-search { min-height: 36px; min-width: 180px; padding: 7px 10px; border: 1px solid var(--inv-control-border, var(--inv-border)); border-radius: 6px; background: var(--inv-surface); color: var(--inv-text); font: inherit; font-size: 12px; }
    .inv-role-policy .rp-body { padding: 16px; }
    .inv-role-policy .rp-role-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
    .inv-role-policy .rp-role { display: flex; align-items: flex-start; gap: 12px; width: 100%; padding: 14px; border: 1px solid var(--inv-border); border-radius: 8px; background: var(--inv-surface); color: var(--inv-text); text-align: left; cursor: pointer; }
    .inv-role-policy .rp-role:hover { background: var(--inv-surface-soft); }
    .inv-role-policy .rp-role.is-active { border-color: var(--inv-primary); background: var(--inv-primary-soft); }
    .inv-role-policy .rp-role-icon { width: 36px; height: 36px; border-radius: 8px; background: var(--inv-primary-soft); color: var(--inv-primary); }
    .inv-role-policy .rp-role-icon svg { width: 16px; height: 16px; }
    .inv-role-policy .rp-role strong { display: block; font-size: 13px; font-weight: 650; }
    .inv-role-policy .rp-role small { display: block; margin-top: 4px; color: var(--inv-muted); font-size: 12px; line-height: 1.45; }
    .inv-role-policy .rp-role em { display: inline-flex; margin-top: 8px; min-height: 22px; padding: 2px 7px; border-radius: 5px; background: var(--inv-surface); color: var(--inv-text); font-size: 11px; font-style: normal; font-weight: 650; }
    .inv-role-policy .rp-matrix { max-height: 560px; overflow: auto; }
    .inv-role-policy .rp-section h4 { position: sticky; top: 0; z-index: 1; margin: 0; padding: 10px 14px; border-bottom: 1px solid var(--inv-border); background: var(--inv-surface-soft); font-size: 12px; font-weight: 650; }
    .inv-role-policy .rp-row { display: grid; grid-template-columns: minmax(0, 1fr) 120px; gap: 12px; align-items: center; padding: 10px 14px; border-bottom: 1px solid var(--inv-border); }
    .inv-role-policy .rp-row strong { display: block; font-size: 12.5px; font-weight: 650; }
    .inv-role-policy .rp-row small { display: block; margin-top: 3px; color: var(--inv-muted); font-size: 11px; }
    .inv-role-policy .rp-chip { display: inline-flex; align-items: center; justify-content: center; min-height: 24px; padding: 4px 8px; border-radius: 5px; background: var(--inv-emerald-soft); color: var(--inv-emerald); font-size: 11px; font-weight: 650; }
    .inv-role-policy .rp-chip.neutral { background: var(--inv-surface-soft); color: var(--inv-muted); border: 1px solid var(--inv-border); }
    .inv-role-policy .rp-table-wrap { overflow: auto; }
    .inv-role-policy table { width: 100%; border-collapse: collapse; }
    .inv-role-policy th { padding: 10px 14px; border-bottom: 1px solid var(--inv-border); color: var(--inv-muted); font-size: 11px; font-weight: 650; letter-spacing: .04em; text-align: left; text-transform: uppercase; }
    .inv-role-policy td { padding: 12px 14px; border-bottom: 1px solid var(--inv-border); vertical-align: middle; }
    .inv-role-policy td strong { display: block; font-size: 13px; font-weight: 650; }
    .inv-role-policy td small { display: block; margin-top: 3px; color: var(--inv-muted); font-size: 11px; }
    .inv-role-policy .rp-assign { display: flex; align-items: center; gap: 8px; }
    .inv-role-policy .rp-select { min-height: 36px; min-width: 180px; padding: 6px 8px; border: 1px solid var(--inv-control-border, var(--inv-border)); border-radius: 6px; background: var(--inv-surface); color: var(--inv-text); font-size: 12px; }
    .inv-role-policy .rp-empty { padding: 28px 16px; color: var(--inv-muted); font-size: 13px; text-align: center; }
    .inv-role-policy .rp-note { display: flex; align-items: flex-start; gap: 9px; padding: 12px 14px; border: 1px solid var(--inv-border); border-radius: 8px; background: var(--inv-blue-soft); font-size: 12px; line-height: 1.5; }
    .inv-role-policy .rp-note svg { width: 16px; height: 16px; margin-top: 1px; color: var(--inv-blue); flex: none; }
    .inv-role-policy .rp-toast { position: fixed; right: 18px; bottom: 18px; z-index: 10030; display: none; max-width: 360px; padding: 12px 14px; border: 1px solid var(--inv-border); border-radius: 8px; background: var(--inv-surface); box-shadow: var(--inv-shadow-md); color: var(--inv-text); font-size: 13px; }
    .inv-role-policy .rp-toast.show { display: block; }
    @media (max-width: 1000px) {
        .inv-role-policy .rp-metrics { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .inv-role-policy .rp-role-grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 700px) {
        .inv-role-policy .rp-hero, .inv-role-policy .rp-panel-head { align-items: stretch; flex-direction: column; }
        .inv-role-policy .rp-metrics, .inv-role-policy .rp-row { grid-template-columns: 1fr; }
        .inv-role-policy .rp-assign { align-items: stretch; flex-direction: column; }
    }
</style>

<header class="rp-hero">
    <div class="rp-headline">
        <span class="rp-hero-icon"><i data-lucide="shield-check"></i></span>
        <div>
            <div class="rp-eyebrow">Inventory / Users &amp; Access</div>
            <h2>Roles &amp; Permissions</h2>
            <p class="rp-copy">These roles are the ones Inventory enforces. Assigning a role stores it on the user and sets the matching access level.</p>
        </div>
    </div>
    <div class="rp-actions">
        <button class="rp-btn" type="button" data-rp-reload><i data-lucide="refresh-cw"></i> Reload</button>
        <button class="rp-btn primary" type="button" data-rp-users><i data-lucide="users"></i> User Directory</button>
    </div>
</header>
<div class="rp-metrics" data-rp-metrics></div>
<nav class="rp-tabs" role="tablist" aria-label="Roles and permissions">
    <button class="rp-tab is-active" type="button" data-rp-tab="roles"><i data-lucide="badge-check"></i> Roles</button>
    <button class="rp-tab" type="button" data-rp-tab="permissions"><i data-lucide="key-round"></i> Permissions</button>
    <button class="rp-tab" type="button" data-rp-tab="users"><i data-lucide="users"></i> Users</button>
</nav>

<section class="rp-panel" data-rp-panel="roles">
    <div class="rp-panel-head">
        <div><h3><i data-lucide="badge-check"></i> Roles</h3><p>Select a role to review the permissions Inventory will apply.</p></div>
        <input class="rp-search" data-rp-role-search placeholder="Search roles" aria-label="Search roles">
    </div>
    <div class="rp-body"><div class="rp-role-grid" data-rp-roles><div class="rp-empty">Loading roles…</div></div></div>
</section>

<section class="rp-panel" data-rp-panel="permissions" hidden>
    <div class="rp-panel-head">
        <div><h3 data-rp-title><i data-lucide="key-round"></i> Permissions</h3><p data-rp-description>Allowed means this role receives that permission when the user opens Inventory.</p></div>
    </div>
    <div class="rp-matrix" data-rp-matrix><div class="rp-empty">Select a role.</div></div>
</section>

<section class="rp-panel" data-rp-panel="users" hidden>
    <div class="rp-panel-head">
        <div><h3><i data-lucide="users"></i> Assign roles</h3><p>The assignment updates this branch. The company owner level is not changed here.</p></div>
        <input class="rp-search" data-rp-user-search placeholder="Search users" aria-label="Search users">
    </div>
    <div class="rp-table-wrap" data-rp-users-table><div class="rp-empty">Loading users…</div></div>
</section>
<div class="rp-note"><i data-lucide="shield-check"></i><div>Permission checkboxes are fixed by the Inventory policy, so this screen cannot offer a permission the module will ignore. Owner and admin can assign roles. A company owner keeps owner access.</div></div>
<div class="rp-toast" data-rp-toast role="status" aria-live="polite"></div>
<script>
(function(){
    var root=document.getElementById('inventoryRolePolicy');
    if(!root||root.dataset.ready==='1'){return;}
    root.dataset.ready='1';
    var state={roles:[],sections:[],map:{},directory:[],selected:0,tab:'roles'};
    function q(s){return root.querySelector(s);}
    function qa(s){return Array.prototype.slice.call(root.querySelectorAll(s));}
    function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c];});}
    function icons(){if(window.lucide&&window.lucide.createIcons){window.lucide.createIcons();}}
    function toast(msg){var el=q('[data-rp-toast]');el.textContent=msg;el.classList.add('show');clearTimeout(toast.t);toast.t=setTimeout(function(){el.classList.remove('show');},4200);}
    function cookie(n){var parts=document.cookie.split(';');for(var i=0;i<parts.length;i++){var c=parts[i].trim();if(c.indexOf(n+'=')===0){return decodeURIComponent(c.slice(n.length+1));}}return '';}
    function request(url,opts){opts=opts||{};var full=url+(window.location.search||'');var headers={'Accept':'application/json','X-Requested-With':'XMLHttpRequest'};if(opts.body){var token=root.getAttribute('data-csrf-hash')||cookie('rise_csrf_cookie');headers['Content-Type']='application/json';headers[root.getAttribute('data-csrf-header')||'X-CSRF-TOKEN']=token;headers['X-CSRF-TOKEN']=token;var body=JSON.parse(opts.body);body[root.getAttribute('data-csrf-name')||'rise_csrf_token']=token;opts.body=JSON.stringify(body);}return fetch(full,{method:opts.method||'GET',credentials:'same-origin',headers:headers,body:opts.body||null}).then(function(r){return r.text().then(function(t){var j=t?JSON.parse(t):{};if(!r.ok||!j.success){throw new Error(j.message||'Request failed.');}return j;});});}
    function selectedRole(){return state.roles.filter(function(r){return Number(r.id)===Number(state.selected);})[0]||null;}
    function metric(label,value,icon,tone){return '<div class="rp-stat"><span class="rp-stat-icon '+(tone||'')+'"><i data-lucide="'+icon+'"></i></span><div><span>'+esc(label)+'</span><strong>'+esc(value)+'</strong></div></div>';}
    function paint(){
        var assigned=state.directory.filter(function(u){return u.role_key;}).length;
        var perms=0;state.sections.forEach(function(s){perms+=(s.permissions||[]).length;});
        q('[data-rp-metrics]').innerHTML=metric('Roles',state.roles.length,'badge-check','')+metric('Permission keys',perms,'key-round','green')+metric('Assigned users',assigned,'users','violet')+metric('Policy','Fixed','lock-keyhole','amber');
        renderRoles();renderMatrix();renderUsers();icons();
    }
    function renderRoles(){
        var query=(q('[data-rp-role-search]').value||'').toLowerCase();
        var rows=state.roles.filter(function(r){return !query||[r.role_name,r.role_key,r.description].join(' ').toLowerCase().indexOf(query)>-1;});
        q('[data-rp-roles]').innerHTML=rows.length?rows.map(function(r){
            return '<button class="rp-role '+(Number(r.id)===Number(state.selected)?'is-active':'')+'" type="button" data-rp-role="'+esc(r.id)+'"><span class="rp-role-icon"><i data-lucide="shield"></i></span><span><strong>'+esc(r.role_name)+'</strong><small>'+esc(r.description||'')+'</small><em>'+esc(r.factor_level||'viewer')+' access</em></span></button>';
        }).join(''):'<div class="rp-empty">No roles match the search.</div>';
    }
    function renderMatrix(){
        var role=selectedRole();
        if(!role){q('[data-rp-matrix]').innerHTML='<div class="rp-empty">Select a role.</div>';return;}
        q('[data-rp-title]').innerHTML='<i data-lucide="key-round"></i> '+esc(role.role_name);
        q('[data-rp-description]').textContent=role.description||'Permissions applied for this role.';
        var allowed=(state.map[String(role.id)]||state.map[role.id]||[]).map(Number);
        q('[data-rp-matrix]').innerHTML=state.sections.map(function(s){
            var rows=s.permissions||[];
            if(!rows.length){return '';}
            var on=rows.filter(function(p){return allowed.indexOf(Number(p.id))>-1;}).length;
            return '<section class="rp-section"><h4>'+esc(s.section)+' · '+on+' of '+rows.length+'</h4>'+rows.map(function(p){
                var yes=allowed.indexOf(Number(p.id))>-1;
                return '<div class="rp-row"><div><strong>'+esc(p.permission_name||p.permission_key)+'</strong><small>'+esc(p.permission_key)+'</small></div><span class="rp-chip '+(yes?'':'neutral')+'">'+(yes?'Allowed':'Not included')+'</span></div>';
            }).join('')+'</section>';
        }).join('')||'<div class="rp-empty">This role has no permissions in the current policy.</div>';
    }
    function renderUsers(){
        var query=(q('[data-rp-user-search]').value||'').toLowerCase();
        var rows=state.directory.filter(function(u){return !query||[u.display_name,u.email,u.role_name,u.access_level].join(' ').toLowerCase().indexOf(query)>-1;});
        if(!rows.length){q('[data-rp-users-table]').innerHTML='<div class="rp-empty">No directory users match the search.</div>';return;}
        var options='<option value="">Choose a role</option>'+state.roles.map(function(r){return '<option value="'+esc(r.role_key)+'">'+esc(r.role_name)+'</option>';}).join('');
        q('[data-rp-users-table]').innerHTML='<table><thead><tr><th>User</th><th>Access</th><th>Current role</th><th>Assign</th></tr></thead><tbody>'+rows.map(function(u){
            var owner=String(u.access_level||'')==='owner';
            var linked=!!u.linked&&String(u.status||'active')==='active';
            var disabled=!linked||owner;
            var note=owner?'Owner access stays with this user.':(linked?'':'Link this user in User Directory first.');
            var access=u.access_level?u.access_level:(u.access_status==='active'?'active':'not enabled');
            return '<tr><td><strong>'+esc(u.display_name||'Inventory user')+'</strong><small>'+esc(u.email||'No email')+'</small></td><td><span class="rp-chip '+(u.access_status==='active'?'':'neutral')+'">'+esc(access)+'</span></td><td><strong>'+esc(u.role_name||'Not assigned')+'</strong><small>'+esc(note)+'</small></td><td><div class="rp-assign"><select class="rp-select" data-rp-choice="'+esc(u.employee_id)+'" '+(disabled?'disabled':'')+'>'+options+'</select><button class="rp-btn primary" type="button" data-rp-assign="'+esc(u.employee_id)+'" '+(disabled?'disabled':'')+'>Assign</button></div></td></tr>';
        }).join('')+'</tbody></table>';
        qa('[data-rp-choice]').forEach(function(sel){
            var row=state.directory.filter(function(u){return String(u.employee_id)===sel.getAttribute('data-rp-choice');})[0];
            if(row&&row.role_key){sel.value=row.role_key;}
        });
    }
    function apply(d){
        d=d||{};
        state.roles=d.roles||[];
        state.sections=d.permission_sections||[];
        state.map=d.role_permissions||{};
        state.directory=d.directory||[];
        if(!state.roles.some(function(r){return Number(r.id)===Number(state.selected);})){state.selected=state.roles.length?Number(state.roles[0].id):0;}
        paint();
    }
    function load(){request(root.getAttribute('data-api-url')).then(function(j){apply(j.data||{});}).catch(function(e){q('[data-rp-roles]').innerHTML='<div class="rp-empty">'+esc(e.message)+'</div>';toast(e.message);});}
    function showTab(tab){
        state.tab=tab;
        qa('[data-rp-tab]').forEach(function(b){var on=b.getAttribute('data-rp-tab')===tab;b.classList.toggle('is-active',on);b.setAttribute('aria-selected',on?'true':'false');});
        qa('[data-rp-panel]').forEach(function(p){p.hidden=p.getAttribute('data-rp-panel')!==tab;});
        icons();
    }
    root.addEventListener('click',function(e){
        var tab=e.target.closest('[data-rp-tab]');if(tab){showTab(tab.getAttribute('data-rp-tab'));return;}
        var role=e.target.closest('[data-rp-role]');if(role){state.selected=Number(role.getAttribute('data-rp-role'));renderRoles();renderMatrix();icons();return;}
        if(e.target.closest('[data-rp-reload]')){load();return;}
        if(e.target.closest('[data-rp-users]')&&typeof window.InventoryNavigate==='function'){window.InventoryNavigate('employees','User Directory','Inventory & Warehouse • Users & Access',{});return;}
        var assign=e.target.closest('[data-rp-assign]');
        if(!assign){return;}
        var id=assign.getAttribute('data-rp-assign');
        var sel=q('[data-rp-choice="'+id+'"]');
        if(!sel||!sel.value){toast('Choose a role first.');return;}
        assign.disabled=true;
        request(root.getAttribute('data-save-url'),{method:'POST',body:JSON.stringify({employee_id:Number(id),role_key:sel.value})}).then(function(j){toast(j.message||'Role assigned.');apply(j.data||{});}).catch(function(err){assign.disabled=false;toast(err.message);});
    });
    q('[data-rp-role-search]').addEventListener('input',function(){renderRoles();icons();});
    q('[data-rp-user-search]').addEventListener('input',renderUsers);
    load();icons();
}());
</script>
</section>
