<?php
$context = isset($inventory_context) && is_array($inventory_context) ? $inventory_context : array();
$permissions = isset($inventory_permissions) && is_array($inventory_permissions) ? $inventory_permissions : array();
$canManageAccess = in_array('inventory.*', $permissions, true) || in_array('inventory.access_control.manage', $permissions, true);
$profileUrl = site_url('api/v1/inventory/access/profile');
$companyUrl = site_url('api/v1/inventory/access/company-branches');
$switchUrl = site_url('api/v1/inventory/access/context/switch');
?>
<section class="inv-simple-settings" id="inventorySimpleSettings"
    data-profile-url="<?= esc($profileUrl) ?>"
    data-company-url="<?= esc($companyUrl) ?>"
    data-switch-url="<?= esc($switchUrl) ?>"
    data-can-manage-access="<?= $canManageAccess ? '1' : '0' ?>">
<style>
    .inv-simple-settings, .inv-simple-settings * { box-sizing: border-box; }
    .inv-simple-settings { color: var(--inv-text); min-width: 0; font-family: inherit; font-size: 13px; }
    .inv-simple-settings button { font-family: inherit; }
    .inv-simple-settings button:focus-visible { outline: 2px solid var(--inv-primary); outline-offset: 2px; }
    .inv-simple-settings .ss-hero,
    .inv-simple-settings .ss-stat,
    .inv-simple-settings .ss-section,
    .inv-simple-settings .ss-tabs { background: var(--inv-surface); border: 1px solid var(--inv-border); border-radius: var(--inv-radius-md, 8px); box-shadow: var(--inv-shadow-sm); }
    .inv-simple-settings .ss-hero { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 19px 22px; margin-bottom: 14px; }
    .inv-simple-settings .ss-headline { display: flex; align-items: center; gap: 13px; min-width: 0; }
    .inv-simple-settings .ss-hero-icon,
    .inv-simple-settings .ss-stat-icon,
    .inv-simple-settings .ss-context-row-icon,
    .inv-simple-settings .ss-help-icon,
    .inv-simple-settings .ss-mark { display: inline-flex; align-items: center; justify-content: center; line-height: 0; flex: none; }
    .inv-simple-settings .ss-hero-icon { width: 48px; height: 48px; border-radius: 9px; background: var(--inv-primary-soft); color: var(--inv-primary); }
    .inv-simple-settings .ss-hero-icon svg,
    .inv-simple-settings .ss-stat-icon svg,
    .inv-simple-settings .ss-context-row-icon svg,
    .inv-simple-settings .ss-help-icon svg,
    .inv-simple-settings .ss-section-head h3 svg,
    .inv-simple-settings .ss-btn svg,
    .inv-simple-settings .ss-readonly svg,
    .inv-simple-settings .ss-note svg,
    .inv-simple-settings .ss-chip svg,
    .inv-simple-settings .ss-read-field label svg { display: block; }
    .inv-simple-settings .ss-hero-icon svg { width: 23px; height: 23px; }
    .inv-simple-settings .ss-eyebrow { display: block; margin: 0 0 3px; color: var(--inv-muted); font-size: 11px; font-weight: 600; letter-spacing: .055em; text-transform: uppercase; }
    .inv-simple-settings h2 { margin: 0 0 4px; font-size: 23px; font-weight: 650; line-height: 1.3; letter-spacing: 0; }
    .inv-simple-settings .ss-copy { margin: 0; max-width: 640px; color: var(--inv-muted); font-size: 12px; line-height: 1.5; }
    .inv-simple-settings .ss-actions { display: flex; align-items: center; justify-content: flex-end; gap: 8px; flex-wrap: wrap; }
    .inv-simple-settings .ss-btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; min-height: 38px; padding: 9px 13px; border: 1px solid var(--inv-control-border, var(--inv-border)); border-radius: var(--inv-radius-sm, 6px); background: var(--inv-surface); color: var(--inv-text); font-size: 12px; font-weight: 600; text-decoration: none; white-space: nowrap; cursor: pointer; }
    .inv-simple-settings .ss-btn:hover:not(:disabled) { background: var(--inv-surface-soft); }
    .inv-simple-settings .ss-btn:disabled { opacity: .5; cursor: not-allowed; }
    .inv-simple-settings .ss-btn.primary { background: var(--inv-primary); border-color: var(--inv-primary); color: #fff; }
    .inv-simple-settings .ss-btn svg { width: 15px; height: 15px; }
    .inv-simple-settings .ss-metrics { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin-bottom: 14px; }
    .inv-simple-settings .ss-stat { min-height: 82px; padding: 15px; display: flex; align-items: center; gap: 12px; min-width: 0; }
    .inv-simple-settings .ss-stat-icon { width: 42px; height: 42px; border-radius: 8px; background: var(--inv-primary-soft); color: var(--inv-primary); }
    .inv-simple-settings .ss-stat-icon.green { background: var(--inv-emerald-soft); color: var(--inv-emerald); }
    .inv-simple-settings .ss-stat-icon.violet { background: var(--inv-violet-soft); color: var(--inv-violet); }
    .inv-simple-settings .ss-stat-icon svg { width: 19px; height: 19px; }
    .inv-simple-settings .ss-stat > div { min-width: 0; }
    .inv-simple-settings .ss-stat > div > span { display: block; color: var(--inv-muted); font-size: 12px; font-weight: 500; }
    .inv-simple-settings .ss-stat strong { display: block; margin-top: 3px; font-size: 18px; font-weight: 650; line-height: 1.3; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .inv-simple-settings .ss-tabs { display: flex; align-items: center; gap: 4px; padding: 6px; margin-bottom: 14px; overflow-x: auto; }
    .inv-simple-settings .ss-tab { flex: 0 0 auto; display: inline-flex; align-items: center; justify-content: center; gap: 8px; min-height: 36px; padding: 0 14px; border: 0; border-radius: 6px; background: transparent; color: var(--inv-muted); font-size: 12.5px; font-weight: 600; white-space: nowrap; cursor: pointer; }
    .inv-simple-settings .ss-tab svg { width: 16px; height: 16px; display: block; }
    .inv-simple-settings .ss-tab:hover:not(.is-active) { background: var(--inv-surface-soft); color: var(--inv-text); }
    .inv-simple-settings .ss-tab.is-active,
    body.inv-premium-ui .inv-page-content .inv-simple-settings .ss-tab.is-active { background: var(--inv-primary) !important; color: #fff !important; }
    .inv-simple-settings .ss-tab.is-active svg,
    body.inv-premium-ui .inv-page-content .inv-simple-settings .ss-tab.is-active svg { color: #fff !important; stroke: #fff !important; }
    .inv-simple-settings .ss-panel[hidden] { display: none !important; }
    .inv-simple-settings .ss-section { overflow: hidden; margin-bottom: 14px; }
    .inv-simple-settings .ss-section-head { display: flex; align-items: center; justify-content: space-between; gap: 14px; padding: 16px 18px; border-bottom: 1px solid var(--inv-border); }
    .inv-simple-settings .ss-section-head h3 { display: flex; align-items: center; gap: 8px; margin: 0; font-size: 16px; font-weight: 650; line-height: 1.3; }
    .inv-simple-settings .ss-section-head h3 svg { width: 17px; height: 17px; color: var(--inv-primary); }
    .inv-simple-settings .ss-section-head p { margin: 4px 0 0; color: var(--inv-muted); font-size: 12px; line-height: 1.45; }
    .inv-simple-settings .ss-head-tools { display: flex; align-items: center; justify-content: flex-end; gap: 8px; flex-wrap: wrap; }
    .inv-simple-settings .ss-readonly { display: inline-flex; align-items: center; gap: 6px; min-height: 32px; padding: 4px 9px; border: 1px solid var(--inv-border); border-radius: 6px; background: var(--inv-surface-soft); color: var(--inv-muted); font-size: 11px; font-weight: 600; white-space: nowrap; }
    .inv-simple-settings .ss-readonly svg { width: 14px; height: 14px; }
    .inv-simple-settings .ss-body { padding: 18px; }
    .inv-simple-settings .ss-details-layout { display: grid; grid-template-columns: 220px minmax(0, 1fr); gap: 18px; align-items: start; }
    .inv-simple-settings .ss-visual-panel { display: flex; flex-direction: column; align-items: center; text-align: center; min-width: 0; padding: 18px 14px; border: 1px solid var(--inv-border); border-radius: 8px; background: var(--inv-surface-soft); }
    .inv-simple-settings .ss-mark { width: 72px; height: 72px; margin-bottom: 12px; border-radius: 10px; overflow: hidden; position: relative; background: var(--inv-primary-soft); color: var(--inv-primary); }
    .inv-simple-settings .ss-mark span,
    .inv-simple-settings .ss-avatar-fallback { font-size: 24px; font-weight: 700; line-height: 1; }
    .inv-simple-settings .ss-mark img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
    .inv-simple-settings .ss-visual-panel strong { display: block; font-size: 15px; font-weight: 650; line-height: 1.35; overflow-wrap: anywhere; }
    .inv-simple-settings .ss-visual-panel small { display: block; margin-top: 4px; color: var(--inv-muted); font-size: 12px; overflow-wrap: anywhere; }
    .inv-simple-settings .ss-visual-panel p { margin: 10px 0 0; max-width: 190px; color: var(--inv-muted); font-size: 12px; line-height: 1.5; }
    .inv-simple-settings .ss-role-list,
    .inv-simple-settings .ss-inline-roles { display: flex; flex-wrap: wrap; justify-content: center; gap: 6px; margin-top: 12px; }
    .inv-simple-settings .ss-inline-roles { justify-content: flex-start; margin-top: 0; }
    .inv-simple-settings .ss-details-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px 16px; }
    .inv-simple-settings .ss-read-field { min-width: 0; }
    .inv-simple-settings .ss-read-field label { display: flex; align-items: center; gap: 6px; margin-bottom: 6px; color: var(--inv-muted); font-size: 12px; font-weight: 600; letter-spacing: 0; text-transform: none; }
    .inv-simple-settings .ss-read-field label svg { width: 14px; height: 14px; color: var(--inv-primary); }
    .inv-simple-settings .ss-read-value { display: flex; align-items: center; min-height: 39px; padding: 8px 11px; border: 1px solid var(--inv-control-border, var(--inv-border)); border-radius: 6px; background: var(--inv-surface-soft); color: var(--inv-text); font-size: 13px; font-weight: 600; overflow-wrap: anywhere; }
    .inv-simple-settings .ss-context-list { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
    .inv-simple-settings .ss-context-row { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 12px; align-items: center; min-height: 72px; padding: 12px; border: 1px solid var(--inv-border); border-radius: 8px; background: var(--inv-surface); }
    .inv-simple-settings .ss-context-row.current { border-color: var(--inv-primary); background: var(--inv-primary-soft); }
    .inv-simple-settings .ss-context-details { display: flex; align-items: center; gap: 10px; min-width: 0; }
    .inv-simple-settings .ss-context-row-icon { width: 36px; height: 36px; border-radius: 8px; background: var(--inv-primary-soft); color: var(--inv-primary); }
    .inv-simple-settings .ss-context-row-icon svg { width: 16px; height: 16px; }
    .inv-simple-settings .ss-context-row strong { display: block; font-size: 13px; font-weight: 650; overflow-wrap: anywhere; }
    .inv-simple-settings .ss-context-row small { display: block; margin-top: 3px; color: var(--inv-muted); font-size: 11px; overflow-wrap: anywhere; }
    .inv-simple-settings .ss-chip { display: inline-flex; align-items: center; justify-content: center; gap: 5px; min-height: 24px; padding: 4px 8px; border-radius: 5px; background: var(--inv-emerald-soft); color: var(--inv-emerald); font-size: 11px; font-weight: 650; white-space: nowrap; }
    .inv-simple-settings .ss-chip svg { width: 13px; height: 13px; }
    .inv-simple-settings .ss-chip.neutral { background: var(--inv-surface-soft); color: var(--inv-muted); border: 1px solid var(--inv-border); }
    .inv-simple-settings .ss-empty { padding: 28px 16px; color: var(--inv-muted); font-size: 13px; text-align: center; }
    .inv-simple-settings .ss-note { display: flex; align-items: flex-start; gap: 9px; margin-top: 0; padding: 12px 14px; border: 1px solid var(--inv-border); border-radius: 8px; background: var(--inv-blue-soft); color: var(--inv-text); font-size: 12px; line-height: 1.5; }
    .inv-simple-settings .ss-note svg { width: 16px; height: 16px; margin-top: 1px; color: var(--inv-blue); flex: none; }
    .inv-simple-settings .ss-accent-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; }
    .inv-simple-settings .ss-accent { display: flex; align-items: center; gap: 9px; min-height: 64px; padding: 10px; border: 1px solid var(--inv-border); border-radius: 8px; background: var(--inv-surface); color: var(--inv-text); font-size: 12px; text-align: left; cursor: pointer; }
    .inv-simple-settings .ss-accent:hover { background: var(--inv-surface-soft); }
    .inv-simple-settings .ss-accent.is-active { border-color: var(--inv-primary); background: var(--inv-primary-soft); box-shadow: inset 0 0 0 1px var(--inv-primary); }
    .inv-simple-settings .ss-swatch { width: 28px; height: 28px; border: 1px solid var(--inv-border); border-radius: 8px; flex: none; }
    .inv-simple-settings .ss-accent strong { display: block; font-size: 12px; font-weight: 650; }
    .inv-simple-settings .ss-accent small { display: block; margin-top: 2px; color: var(--inv-muted); font-size: 11px; }
    .inv-simple-settings .ss-pref-help { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; }
    .inv-simple-settings .ss-help-item { display: flex; align-items: flex-start; gap: 10px; min-width: 0; }
    .inv-simple-settings .ss-help-icon { width: 34px; height: 34px; border-radius: 8px; background: var(--inv-primary-soft); color: var(--inv-primary); }
    .inv-simple-settings .ss-help-icon svg { width: 16px; height: 16px; }
    .inv-simple-settings .ss-help-item strong { display: block; font-size: 12.5px; font-weight: 650; }
    .inv-simple-settings .ss-help-item p { margin: 4px 0 0; color: var(--inv-muted); font-size: 12px; line-height: 1.5; }
    .inv-simple-settings .ss-toast { position: fixed; right: 18px; bottom: 18px; z-index: 10030; display: none; max-width: 360px; padding: 12px 14px; border: 1px solid var(--inv-border); border-radius: 8px; background: var(--inv-surface); box-shadow: var(--inv-shadow-md); color: var(--inv-text); font-size: 13px; }
    .inv-simple-settings .ss-toast.show { display: block; }
    @media (max-width: 1000px) {
        .inv-simple-settings .ss-details-layout,
        .inv-simple-settings .ss-context-list,
        .inv-simple-settings .ss-pref-help { grid-template-columns: 1fr; }
    }
    @media (max-width: 700px) {
        .inv-simple-settings .ss-hero,
        .inv-simple-settings .ss-section-head { align-items: stretch; flex-direction: column; }
        .inv-simple-settings .ss-actions,
        .inv-simple-settings .ss-head-tools { justify-content: flex-start; }
        .inv-simple-settings .ss-details-fields,
        .inv-simple-settings .ss-accent-grid,
        .inv-simple-settings .ss-metrics,
        .inv-simple-settings .ss-context-row { grid-template-columns: 1fr; }
    }
</style>

<header class="ss-hero">
    <div class="ss-headline">
        <span class="ss-hero-icon"><i data-lucide="settings-2"></i></span>
        <div>
            <div class="ss-eyebrow">Inventory / Settings</div>
            <h2>Settings</h2>
            <p class="ss-copy">Choose the accent used across your Inventory workspace.</p>
        </div>
    </div>
    <?php if ($canManageAccess): ?>
    <div class="ss-actions">
        <button class="ss-btn" type="button" data-open-users><i data-lucide="users"></i> User Directory</button>
        <button class="ss-btn" type="button" data-open-roles><i data-lucide="shield-check"></i> Roles &amp; Permissions</button>
    </div>
    <?php endif; ?>
</header>
<div class="ss-metrics" data-ss-metrics>
    <div class="ss-stat"><span class="ss-stat-icon"><i data-lucide="building-2"></i></span><div><span>Company</span><strong>Loading</strong></div></div>
    <div class="ss-stat"><span class="ss-stat-icon green"><i data-lucide="git-branch"></i></span><div><span>Branch</span><strong>Loading</strong></div></div>
    <div class="ss-stat"><span class="ss-stat-icon violet"><i data-lucide="shield-check"></i></span><div><span>Access</span><strong>Loading</strong></div></div>
</div>

<div class="ss-panel" id="ssPanelPreferences" data-ss-panel="preferences">
    <div class="ss-pref-layout ss-settings-stacked">
        <article class="ss-section ss-card">
            <div class="ss-section-head"><div><h3><i data-lucide="palette"></i> Appearance</h3><p>Choose the accent used across your Inventory workspace.</p></div></div>
            <div class="ss-body">
                <div class="ss-accent-grid" data-accent-grid>
                    <?php
                    $accents = array(
                        'default' => array('Graphite', '#344054'), 'lavender' => array('Lavender', '#706FD3'),
                        'indigo' => array('Indigo', '#575FCF'), 'royal' => array('Royal', '#5352ED'),
                        'teal' => array('Teal', '#38ADA9'), 'violet' => array('Violet', '#8E23CE'),
                        'coral' => array('Coral', '#FC5C65'), 'slate' => array('Slate', '#747D8C'),
                    );
                    foreach ($accents as $key => $info): ?>
                    <button type="button" class="ss-accent" data-accent-choice="<?= esc($key) ?>" aria-pressed="false"><span class="ss-swatch" style="background:<?= esc($info[1]) ?>"></span><span><strong><?= esc($info[0]) ?></strong><small><?= esc($info[1]) ?></small></span></button>
                    <?php endforeach; ?>
                </div>
            </div>
        </article>
        <article class="ss-section ss-card">
            <div class="ss-section-head"><div><h3><i data-lucide="sliders-horizontal"></i> Display options</h3><p>Personal preferences for this browser.</p></div></div>
            <div class="ss-body ss-pref-help">
                <div class="ss-help-item"><span class="ss-help-icon"><i data-lucide="sun-moon"></i></span><div><strong>Light &amp; dark appearance</strong><p>Use the theme control in the top navigation to switch modes.</p></div></div>
                <div class="ss-help-item"><span class="ss-help-icon"><i data-lucide="monitor"></i></span><div><strong>Saved for this browser</strong><p>Changing the accent does not affect other users or company policy.</p></div></div>
                <div class="ss-help-item"><span class="ss-help-icon"><i data-lucide="shield-check"></i></span><div><strong>Operational rules stay protected</strong><p>These display choices never change stock or approval behavior.</p></div></div>
            </div>
        </article>
    </div>
</div>
<div class="ss-toast" data-ss-toast role="status" aria-live="polite"></div>

<script>
(function(){
    var root=document.getElementById('inventorySimpleSettings');
    if(!root||root.dataset.ready==='1'){return;}
    root.dataset.ready='1';
    function q(s){return root.querySelector(s);}
    function qa(s){return Array.prototype.slice.call(root.querySelectorAll(s));}
    function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c];});}
    function icons(){if(window.lucide&&typeof window.lucide.createIcons==='function'){window.lucide.createIcons();}}
    function toast(msg){var el=q('[data-ss-toast]');if(!el)return;el.textContent=msg;el.classList.add('show');clearTimeout(toast.t);toast.t=setTimeout(function(){el.classList.remove('show');},3200);}
    function request(url,options){
        options=options||{};options.credentials='same-origin';options.headers=options.headers||{};options.headers['X-Requested-With']='XMLHttpRequest';
        if(options.body){options.headers['Content-Type']='application/json';}
        var qs=window.location.search||'';
        if(!options.method||String(options.method).toUpperCase()==='GET'){if(qs&&url.indexOf('?')<0){url+=qs;}}
        return fetch(url,options).then(function(r){return r.text().then(function(t){var j={};try{j=t?JSON.parse(t):{};}catch(e){}if(!r.ok||!j.success){throw new Error(j.message||'Request failed.');}return j.data||{};});});
    }
    var summary={company:'—',branch:'—',access:'—'};
    function metric(label,value,icon,tone){
        return '<div class="ss-stat"><span class="ss-stat-icon '+(tone||'')+'"><i data-lucide="'+icon+'"></i></span><div><span>'+esc(label)+'</span><strong>'+esc(value||'—')+'</strong></div></div>';
    }
    function paintMetrics(){
        var el=q('[data-ss-metrics]');
        if(!el){return;}
        el.innerHTML=metric('Company',summary.company,'building-2','')+metric('Branch',summary.branch,'git-branch','green')+metric('Access',summary.access,'shield-check','violet');
    }
    function renderCompany(d){
        d=d||{};var brand=d.current_brand||{},contexts=Array.isArray(d.contexts)?d.contexts:[],branchId=String(d.current_branch_id||'');
        var brandName=String(brand.brand_name||brand.name||'Current company');
        var brandId=String(brand.id||brand.brand_id||'');
        var current=contexts.filter(function(c){return String(c.branch_id||'')===branchId&&String(c.brand_id||c.canonical_brand_id||'')===brandId;})[0]
            ||contexts.filter(function(c){return String(c.branch_id||'')===branchId;})[0]||{};
        summary.company=brandName;summary.branch=String(current.branch_name||branchId||'Current branch');paintMetrics();
    }
    function renderProfile(d){
        d=d||{};var ctx=d.current_context||{};
        summary.access=String(ctx.access_level||'Inventory user').replace(/_/g,' ');paintMetrics();
    }
    function loadCompany(){return request(root.getAttribute('data-company-url')).then(renderCompany).catch(function(){summary.company='—';summary.branch='—';paintMetrics();});}
    function loadProfile(){return request(root.getAttribute('data-profile-url')).then(renderProfile).catch(function(){summary.access='—';paintMetrics();});}
    root.addEventListener('click',function(e){
        if(e.target.closest('[data-open-users]')&&typeof window.InventoryNavigate==='function'){window.InventoryNavigate('employees','User Directory','Inventory & Warehouse • Users & Access',{});return;}
        if(e.target.closest('[data-open-roles]')&&typeof window.InventoryNavigate==='function'){window.InventoryNavigate('roles-permissions','Roles & Permissions','Inventory & Warehouse • Users & Access',{});return;}
        var ac=e.target.closest('[data-accent-choice]');if(ac){var key=ac.getAttribute('data-accent-choice')||'royal';try{localStorage.setItem('inventory_accent_theme',key);}catch(ignore){}document.documentElement.setAttribute('data-inventory-accent',key);if(window.InventoryAccentTheme&&typeof window.InventoryAccentTheme.sync==='function'){window.InventoryAccentTheme.sync();}syncAccent();toast('Accent preference saved.');}
    });
    function syncAccent(){var current='royal';try{current=localStorage.getItem('inventory_accent_theme')||'royal';}catch(ignore){}qa('[data-accent-choice]').forEach(function(b){var on=b.getAttribute('data-accent-choice')===current;b.classList.toggle('is-active',on);b.setAttribute('aria-pressed',on?'true':'false');});}
    syncAccent();Promise.all([loadCompany(),loadProfile()]).finally(function(){icons();});icons();
}());
</script>
</section>
