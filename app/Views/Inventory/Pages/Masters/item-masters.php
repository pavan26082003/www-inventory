<?php
/**
 * Simplified Inventory Item Masters workspace.
 * Visible masters: Items, Categories, Units and Import / Export.
 * Advanced legacy masters remain in the backend for compatibility but are
 * intentionally removed from the normal user workflow.
 * PHP 7.4.33 compatible.
 */
$ctx = isset($inventory_context) && is_array($inventory_context) ? $inventory_context : array();
$apiBase = rtrim(site_url('api/v1/inventory/masters'), '/');
$pageBase = rtrim(site_url('inventory/page'), '/');
$xlsxSrc = base_url('Inventory_Assets/js/xlsx.full.min.js') . '?v=0.18.5';
$qs = http_build_query(array(
    'user_id' => (int) ($ctx['user_id'] ?? 0),
    'brand_id' => \App\Services\ERP\CanonicalBrandId::grantBrandKey($ctx['brand_id'] ?? ''),
    'branch_id' => \App\Services\ERP\FactorBranchId::normalize($ctx['branch_id'] ?? 0),
    'appuser' => (string) ($ctx['email'] ?? ''),
));
$requestedTab = strtolower(trim((string) (service('request')->getGet('master_tab') ?? 'items')));
$validTabs = array('items', 'categories', 'units', 'import');
if (!in_array($requestedTab, $validTabs, true)) {
    $requestedTab = 'items';
}
?>
<section
    class="sim-page"
    id="inventoryItemMastersWorkspace"
    data-api-base="<?= esc($apiBase) ?>"
    data-page-base="<?= esc($pageBase) ?>"
    data-api-query="<?= esc($qs) ?>"
    data-default-tab="<?= esc($requestedTab) ?>"
    data-xlsx-src="<?= esc($xlsxSrc) ?>"
>
<style>
.sim-page,.sim-page *{box-sizing:border-box}.sim-page{width:100%;min-width:0;color:var(--inv-text);font-family:var(--inv-font);--sim-panel-height:clamp(620px,calc(100dvh - 190px),900px)}
.sim-head{display:flex;align-items:flex-start;justify-content:space-between;gap:18px;padding:16px 18px;border:1px solid var(--inv-border);border-radius:var(--inv-radius-md);background:var(--inv-surface);box-shadow:var(--inv-shadow-sm)}
.sim-kicker{display:inline-flex;align-items:center;gap:7px;color:var(--inv-text-soft);font-size:12px;font-weight:600}.sim-kicker svg{width:15px;height:15px}.sim-head h1{margin:7px 0 0;font-size:23px;line-height:1.2;font-weight:650;letter-spacing:-.02em}.sim-head p{max-width:780px;margin:6px 0 0;color:var(--inv-muted);font-size:13px;line-height:1.5}
.sim-actions{display:flex;align-items:center;justify-content:flex-end;gap:8px;flex-wrap:wrap}.sim-btn{min-height:38px;padding:9px 12px;border:1px solid var(--inv-border);border-radius:var(--inv-radius-sm);background:var(--inv-surface);color:var(--inv-text);display:inline-flex;align-items:center;justify-content:center;gap:7px;font:inherit;font-size:12.5px;font-weight:600;cursor:pointer}.sim-btn:hover{background:var(--inv-surface-soft);border-color:var(--inv-border-strong)}.sim-btn.primary{background:var(--inv-primary);border-color:var(--inv-primary);color:#fff}.sim-btn svg{width:15px;height:15px}
.sim-tabs{display:flex;align-items:center;gap:5px;overflow-x:auto;margin:12px 0;padding:4px;border:1px solid var(--inv-border);border-radius:var(--inv-radius-md);background:var(--inv-surface);box-shadow:var(--inv-shadow-sm);scrollbar-width:thin}.sim-tab{min-height:37px;padding:8px 12px;border:0;border-radius:var(--inv-radius-sm);background:transparent;color:var(--inv-muted);display:inline-flex;align-items:center;gap:7px;white-space:nowrap;font:inherit;font-size:12.5px;font-weight:600;cursor:pointer}.sim-tab:hover{background:var(--inv-surface-soft);color:var(--inv-text)}.sim-tab.is-active{background:var(--inv-primary);color:#fff}.sim-tab svg{width:15px;height:15px}.sim-count{min-width:20px;height:20px;padding:0 5px;border-radius:5px;display:inline-flex;align-items:center;justify-content:center;background:var(--inv-slate-soft);color:var(--inv-slate);font-size:10px}.sim-tab.is-active .sim-count{background:rgba(255,255,255,.18);color:#fff}
.sim-view{min-width:0}.sim-loader{min-height:280px;border:1px solid var(--inv-border);border-radius:var(--inv-radius-md);background:var(--inv-surface);display:grid;place-items:center;color:var(--inv-muted);font-size:13px}.sim-error{padding:15px;border:1px solid var(--inv-red);border-radius:var(--inv-radius-md);background:var(--inv-red-soft);color:var(--inv-red);font-size:13px}.sim-toast{position:fixed;right:22px;bottom:22px;z-index:2300;max-width:360px;padding:11px 13px;border-radius:var(--inv-radius-sm);background:var(--inv-text);color:var(--inv-surface);font-size:12px;box-shadow:var(--inv-shadow-lg);opacity:0;pointer-events:none;transform:translateY(8px);transition:.18s ease}.sim-toast.show{opacity:1;transform:none}.sim-toast.error{background:var(--inv-red);color:#fff}
/* Embedded child masters keep one shared header and one scroll surface. */
.sim-subview{min-width:0}.sim-subview .inv-config-hero,.sim-subview .icat-head,.sim-subview .imv-hero,.sim-subview .iimp-head,.sim-subview .inv-im-workspace-nav,.sim-subview .inv-bom-hero{display:none!important}.sim-subview .inv-config-page,.sim-subview .icat-page,.sim-subview .inv-master-view,.sim-subview .iimp-page,#inventoryBomPage.is-embedded{margin:0;min-width:0}.sim-subview .inv-config-workbench,.sim-subview .icat-layout,.sim-subview .iimp-grid{--inv-master-panel-height:var(--sim-panel-height)}
.sim-card-host,.sim-card-pane{display:flex;flex-direction:column;gap:12px;min-width:0}
.sim-page.is-item-detail .sim-head,.sim-page.is-item-detail .sim-card-host,.sim-page.is-item-detail .ms-metrics,.sim-page.is-item-detail .im-shortcuts,.sim-page.is-item-detail>.sim-tabs{display:none!important}.sim-page.is-item-detail .sim-view{margin-top:0}
@media(max-width:900px){.sim-head{flex-direction:column}.sim-actions{justify-content:flex-start}.sim-head .sim-actions{width:100%}}
@media(max-width:620px){.sim-actions{display:grid;grid-template-columns:1fr 1fr;width:100%}.sim-actions .sim-btn{width:100%}.sim-actions [data-context-action]{grid-column:1/-1}.sim-head{padding:14px}.sim-head h1{font-size:21px}}
</style>
<link rel="stylesheet" href="<?= esc(base_url('Inventory_Assets/css/masters-selected-operations.css') . '?v=20261102-metric-cards') ?>">
<link rel="stylesheet" href="<?= esc(base_url('Inventory_Assets/css/item-masters-premium.css') . '?v=20261125-im-fit') ?>">
<link rel="stylesheet" href="<?= esc(base_url('Inventory_Assets/css/item-details-premium.css') . '?v=20261125-item-contrast') ?>">

<header class="sim-head" id="itemMastersHero">
    <div class="sim-heading">
        <span class="sim-heading-icon" aria-hidden="true"><i data-lucide="package"></i></span>
        <div class="sim-heading-copy">
            <div class="sim-kicker">INVENTORY / ITEMS</div>
            <h1>Item Masters</h1>
            <p>Manage your item catalogue, categories, units and import settings.</p>
        </div>
    </div>
    <div class="sim-actions">
        <button type="button" class="sim-btn" data-download-template="xlsx"><i data-lucide="file-spreadsheet"></i> Sample Template</button>
        <button type="button" class="sim-btn" data-export-masters><i data-lucide="download"></i> Export</button>
        <button type="button" class="sim-btn" data-open-import><i data-lucide="upload"></i> Import</button>
        <button type="button" class="sim-btn" data-reload-masters><i data-lucide="refresh-cw"></i> Reload</button>
        <button type="button" class="sim-btn primary" data-context-action><i data-context-action-icon data-lucide="plus"></i><span data-context-action-label>Add Item</span></button>
    </div>
</header>

<div id="itemMastersCardHost" class="sim-card-host">
<div class="sim-card-pane" data-master-cards="items">
<div class="ms-metrics" id="itemMastersKpis" data-items-kpis aria-label="Item Masters summary">
    <article class="ms-metric ms-metric-blue"><span class="ms-metric-icon"><i data-lucide="package"></i></span><div><span>Total Items</span><strong data-items-stat="total">—</strong></div><span class="ms-mini-bars" aria-hidden="true"><i style="height:12px"></i><i style="height:19px"></i><i style="height:25px"></i><i style="height:18px"></i><i style="height:31px"></i><i style="height:24px"></i></span></article>
    <article class="ms-metric ms-metric-green"><span class="ms-metric-icon"><i data-lucide="check-circle-2"></i></span><div><span>Active Items</span><strong data-items-stat="active">—</strong></div><span class="ms-mini-bars" aria-hidden="true"><i style="height:10px"></i><i style="height:16px"></i><i style="height:22px"></i><i style="height:29px"></i><i style="height:20px"></i><i style="height:32px"></i></span></article>
    <article class="ms-metric ms-metric-orange"><span class="ms-metric-icon"><i data-lucide="factory"></i></span><div><span>Manufactured</span><strong data-items-stat="manufactured">—</strong></div><span class="ms-mini-bars" aria-hidden="true"><i style="height:9px"></i><i style="height:13px"></i><i style="height:21px"></i><i style="height:17px"></i><i style="height:28px"></i><i style="height:23px"></i></span></article>
    <article class="ms-metric ms-metric-purple"><span class="ms-metric-icon"><i data-lucide="layers-3"></i></span><div><span>Available Quantity</span><strong data-items-stat="available">—</strong></div><span class="ms-mini-bars" aria-hidden="true"><i style="height:8px"></i><i style="height:15px"></i><i style="height:12px"></i><i style="height:24px"></i><i style="height:30px"></i><i style="height:18px"></i></span></article>
</div>

<div class="im-shortcuts" id="itemMastersShortcuts" data-items-shortcuts aria-label="Item workflow shortcuts">
    <button type="button" class="im-shortcut blue" data-item-shortcut="draft">
        <span class="im-shortcut-icon"><i data-lucide="file-text"></i></span>
        <span class="im-shortcut-copy"><strong>Draft Items</strong><span><b data-quick-stat="draft">0</b> items not yet activated</span></span>
        <span class="im-shortcut-arrow"><i data-lucide="arrow-up-right"></i></span>
    </button>
    <button type="button" class="im-shortcut warn" data-item-shortcut="low_stock">
        <span class="im-shortcut-icon"><i data-lucide="triangle-alert"></i></span>
        <span class="im-shortcut-copy"><strong>Low Stock</strong><span><b data-quick-stat="low_stock">0</b> items below reorder level</span></span>
        <span class="im-shortcut-arrow"><i data-lucide="arrow-up-right"></i></span>
    </button>
    <button type="button" class="im-shortcut orange" data-item-shortcut="missing_category">
        <span class="im-shortcut-icon"><i data-lucide="layers-3"></i></span>
        <span class="im-shortcut-copy"><strong>Missing Category Mapping</strong><span><b data-quick-stat="missing_category">0</b> items without category</span></span>
        <span class="im-shortcut-arrow"><i data-lucide="arrow-up-right"></i></span>
    </button>
    <button type="button" class="im-shortcut" data-item-shortcut="recent">
        <span class="im-shortcut-icon"><i data-lucide="clock-3"></i></span>
        <span class="im-shortcut-copy"><strong>Recently Updated</strong><span><b data-quick-stat="recent">0</b> items updated in last 7 days</span></span>
        <span class="im-shortcut-arrow"><i data-lucide="arrow-up-right"></i></span>
    </button>
</div>
</div>
</div>

<nav class="sim-tabs" id="itemMastersTabs" aria-label="Item Masters">
    <button type="button" class="sim-tab" data-tab="items"><i data-lucide="package"></i> Items <span class="sim-count" data-tab-count="items">0</span></button>
    <button type="button" class="sim-tab" data-tab="categories"><i data-lucide="folder-tree"></i> Categories <span class="sim-count" data-tab-count="categories">0</span></button>
    <button type="button" class="sim-tab" data-tab="units"><i data-lucide="ruler"></i> Units <span class="sim-count" data-tab-count="units">0</span></button>
    <button type="button" class="sim-tab" data-tab="import"><i data-lucide="arrow-left-right"></i> Import / Export</button>
</nav>

<div class="sim-view" id="itemMastersTabContent" data-workspace-view><div class="sim-loader">Loading Item Masters…</div></div>
<div class="sim-toast" data-toast></div>
</section>

<script>
(function(){
    'use strict';
    var root=document.getElementById('inventoryItemMastersWorkspace');
    if(!root||root.dataset.ready==='1')return;
    root.dataset.ready='1';
    var state={tab:root.dataset.defaultTab||'items',bootstrap:null,loading:null,pendingFilter:'',subviewRequest:0};
    var map={items:'items',categories:'categories',units:'units',import:'item-import'};
    var actions={
        items:{label:'Add Item',icon:'plus',selector:'[data-add]'},
        categories:{label:'Add Category',icon:'folder-plus',selector:'[data-add]'},
        units:{label:'Add Unit',icon:'ruler',selector:'[data-imv-add]'},
        import:{label:'Choose File',icon:'file-up',selector:'#invItemImportFile, [data-file]'}
    };
    function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
    function apiUrl(path){var q=root.dataset.apiQuery||'';return root.dataset.apiBase+'/'+path+(q?'?'+q:'');}
    function pageUrl(key){var q=root.dataset.apiQuery||'';if(q)q+='&';q+='embedded=1&item_masters_embed=1';return root.dataset.pageBase+'/'+key+'?'+q;}
    function json(path){return fetch(apiUrl(path),{headers:{'X-Requested-With':'XMLHttpRequest'},credentials:'same-origin'}).then(function(r){return r.json().then(function(b){if(!r.ok||b.success===false||b.status==='error')throw new Error(b.message||'Request failed');return b.data!==undefined?b.data:b;});});}
    function rows(v){return Array.isArray(v)?v:[];}
    function runScripts(container){Array.prototype.slice.call(container.querySelectorAll('script')).forEach(function(old){var s=document.createElement('script');Array.prototype.slice.call(old.attributes||[]).forEach(function(a){s.setAttribute(a.name,a.value);});s.text=old.textContent||'';old.parentNode.replaceChild(s,old);});}
    function icons(){if(window.lucide&&window.lucide.createIcons)window.lucide.createIcons();}
    function toast(message,error){var el=root.querySelector('[data-toast]');if(!el)return;el.textContent=message;el.className='sim-toast show'+(error?' error':'');clearTimeout(el._timer);el._timer=setTimeout(function(){el.className='sim-toast';},3200);}
    function count(name,value){var el=root.querySelector('[data-tab-count="'+name+'"]');if(el)el.textContent=String(value||0);}
    function setQuickStat(name,value){var el=root.querySelector('[data-quick-stat="'+name+'"]');if(el)el.textContent=String(value||0);}
    function refreshQuickStats(){var items=rows(state.bootstrap&&state.bootstrap.items),now=Date.now(),week=7*24*60*60*1000;setQuickStat('draft',items.filter(function(x){return String(x.status||'').toLowerCase()==='draft';}).length);setQuickStat('low_stock',items.filter(function(x){var level=Number(x.reorder_level||0),available=Number(x.available_quantity||0);return String(x.status||'').toLowerCase()==='active'&&level>0&&available<=level;}).length);setQuickStat('missing_category',items.filter(function(x){return !Number(x.category_id||0);}).length);setQuickStat('recent',items.filter(function(x){var raw=x.updated_at||x.modified_at||x.created_at||'',ts=raw?Date.parse(String(raw).replace(' ','T')):NaN;return isFinite(ts)&&now-ts>=0&&now-ts<=week;}).length);}
    function loadBootstrap(force){if(state.loading&&!force)return state.loading;state.loading=json('bootstrap').then(function(data){state.bootstrap=data||{};count('items',rows(state.bootstrap.items).length);count('categories',rows(state.bootstrap.categories).length);count('units',rows(state.bootstrap.units).length);refreshQuickStats();state.loading=null;return state.bootstrap;}).catch(function(e){state.loading=null;throw e;});return state.loading;}
    function applyItemStats(detail){
        if(!detail)return;
        ['total','active','manufactured','available'].forEach(function(key){
            var target=root.querySelector('[data-items-stat="'+key+'"]');
            if(target&&detail[key]!=null)target.textContent=String(detail[key]);
        });
    }
    function isItemDetailMode(){
        var params=new URLSearchParams(window.location.search);
        return params.get('item_view')==='detail'&&Number(params.get('item_id'))>0;
    }
    function syncItemDetailMode(){
        var active=state.tab==='items'&&isItemDetailMode();
        root.classList.toggle('is-item-detail',active);
        return active;
    }
    function clearDetailParams(){
        try{
            var u=new URL(window.location.href);
            if(!u.searchParams.has('item_view')&&!u.searchParams.has('item_id')&&!u.searchParams.has('item_tab'))return;
            u.searchParams.delete('item_view');
            u.searchParams.delete('item_id');
            u.searchParams.delete('item_tab');
            window.history.replaceState(window.history.state||{},'',u.toString());
        }catch(e){}
    }
    function setUrl(tab){try{var u=new URL(window.location.href);u.searchParams.set('page','item-masters');u.searchParams.set('master_tab',tab);window.history.replaceState(window.history.state||{},'',u.toString());}catch(e){}}
    function activateTabs(){root.querySelectorAll('[data-tab]').forEach(function(button){var selected=button.dataset.tab===state.tab;button.classList.toggle('is-active',selected);button.setAttribute('aria-current',selected?'page':'false');});}
    function updateAction(){var cfg=actions[state.tab]||actions.items;var btn=root.querySelector('[data-context-action]');if(!btn)return;btn.querySelector('[data-context-action-label]').textContent=cfg.label;btn.querySelector('[data-context-action-icon]').setAttribute('data-lucide',cfg.icon);icons();}
    function triggerAction(){var cfg=actions[state.tab]||actions.items;var view=root.querySelector('[data-workspace-view]');var target=cfg.selector?view.querySelector(cfg.selector):null;if(target){target.click();return;}openTab(state.tab,'new');}
    function tabContent(){return root.querySelector('#itemMastersTabContent');}
    var keptViews={};
    function cardHost(){return root.querySelector('#itemMastersCardHost');}
    function cardBucket(tab,create){var host=cardHost();if(!host)return null;var bucket=host.querySelector('[data-master-cards="'+tab+'"]');if(!bucket&&create&&tab!=='items'){bucket=document.createElement('div');bucket.className='sim-card-pane';bucket.setAttribute('data-master-cards',tab);host.appendChild(bucket);}return bucket;}
    function showCards(tab){var host=cardHost();if(!host)return;var visible=false;Array.prototype.forEach.call(host.querySelectorAll('[data-master-cards]'),function(el){var on=el.getAttribute('data-master-cards')===tab;el.hidden=!on;if(on&&el.childElementCount)visible=true;});host.hidden=!visible;}
    function liftCards(tab,subview){if(!subview||tab==='items')return;var bucket=cardBucket(tab,true);if(!bucket)return;var summary=subview.querySelector('.icat-summary, #inventoryUnitsPage > .inv-config-summary, #invItemImport > .inv-config-summary');var extra=subview.querySelector('.category-shortcuts, .unit-shortcuts, #invItemImport > .iimp-steps');if(summary)bucket.appendChild(summary);if(extra)bucket.appendChild(extra);}
    function widenRoot(node,tab){if(!node||node._cardWiden)return;node._cardWiden=true;var nativeQs=node.querySelector.bind(node),nativeQsa=node.querySelectorAll.bind(node);node.querySelector=function(sel){var found=nativeQs(sel);if(found)return found;var bucket=cardBucket(tab,false);return bucket?bucket.querySelector(sel):null;};node.querySelectorAll=function(sel){var found=nativeQsa(sel);if(found&&found.length)return found;var bucket=cardBucket(tab,false);return bucket?bucket.querySelectorAll(sel):found;};}
    function currentSubview(view){var current=null;Array.prototype.forEach.call(view.children,function(child){if(child.classList&&child.classList.contains('sim-subview'))current=child;});return current;}
    function parkPortals(subview){if(!subview)return;Array.prototype.slice.call(document.querySelectorAll('[data-inventory-subview-portal]')).forEach(function(portal){if(!subview.contains(portal))subview.appendChild(portal);});}
    function releasePortals(subview){if(!subview)return;Array.prototype.slice.call(subview.querySelectorAll('[data-inventory-subview-portal]')).forEach(function(portal){document.body.appendChild(portal);});}
    function detachSubview(nextTab){var view=tabContent();if(!view)return;var current=currentSubview(view);if(!current)return;var tab=current.getAttribute('data-kept-tab')||'';if(tab==='items'&&nextTab!=='items'){var itemsRoot=current.querySelector('#inventoryItemsPage');if(itemsRoot)itemsRoot.dispatchEvent(new CustomEvent('inventory:leave-items'));}parkPortals(current);if(tab)keptViews[tab]=current;if(current.parentNode)current.parentNode.removeChild(current);}
    function afterSubview(view,tab,action){icons();updateAction();if(state.pendingFilter&&tab==='items'){var kind=state.pendingFilter;state.pendingFilter='';var itemsRoot=view.querySelector('#inventoryItemsPage');if(itemsRoot)itemsRoot.dispatchEvent(new CustomEvent('inventory:item-filter',{detail:{kind:kind}}));}if(action==='new'){var cfg=actions[tab]||{};var target=cfg.selector?view.querySelector(cfg.selector):null;if(target)target.click();}}
    function dropKept(tab){var node=keptViews[tab];Array.prototype.slice.call(document.querySelectorAll('[data-inventory-subview-portal]')).forEach(function(portal){var owner=portal.getAttribute('data-inventory-subview-portal')||'';if(owner===tab||(node&&node.contains(portal))){if(portal.parentNode)portal.parentNode.removeChild(portal);}});if(node&&node.parentNode)node.parentNode.removeChild(node);delete keptViews[tab];if(tab!=='items'){var bucket=cardBucket(tab,false);if(bucket)bucket.innerHTML='';}}
    function loadSubview(tab,action){var view=tabContent(),requestId=++state.subviewRequest;if(!view||view.parentNode!==root)return;detachSubview(tab);document.body.classList.remove('inventory-drawer-open');document.body.style.overflow='';showCards(tab);if(keptViews[tab]){var cached=keptViews[tab];view.appendChild(cached);releasePortals(cached);showCards(tab);afterSubview(cached,tab,action);return;}view.innerHTML='<div class="sim-loader">Loading '+esc(tab)+'…</div>';fetch(pageUrl(map[tab]),{headers:{'X-Requested-With':'XMLHttpRequest'},credentials:'same-origin'}).then(function(r){return r.text().then(function(html){if(!r.ok)throw new Error('Page request failed with status '+r.status);return html;});}).then(function(html){if(requestId!==state.subviewRequest||tabContent()!==view||view.parentNode!==root)return;var wrap=document.createElement('div');wrap.className='sim-subview';wrap.setAttribute('data-kept-tab',tab);wrap.innerHTML=html;widenRoot(wrap.querySelector('#invCategoriesTree'),'categories');widenRoot(wrap.querySelector('#inventoryUnitsPage'),'units');widenRoot(wrap.querySelector('#invItemImport'),'import');view.innerHTML='';view.appendChild(wrap);runScripts(wrap);liftCards(tab,wrap);showCards(tab);keptViews[tab]=wrap;afterSubview(wrap,tab,action);}).catch(function(e){if(requestId===state.subviewRequest&&tabContent()===view)view.innerHTML='<div class="sim-error"><strong>Unable to load this master.</strong><br>'+esc(e.message||'Unknown error')+'</div>';});}
    function openTab(tab,action,options){if(!map[tab])tab='items';options=options||{};state.tab=tab;var preserveExplicitDetail=tab==='items'&&options.keepDetail===true&&isItemDetailMode();if(!preserveExplicitDetail)clearDetailParams();syncItemDetailMode();activateTabs();updateAction();setUrl(tab);loadSubview(tab,action);}
    function loadXlsx(){if(window.XLSX&&window.XLSX.utils)return Promise.resolve(window.XLSX);return new Promise(function(resolve,reject){var existing=document.querySelector('script[data-inventory-xlsx]');if(existing){existing.addEventListener('load',function(){resolve(window.XLSX);});existing.addEventListener('error',function(){reject(new Error('Unable to load Excel library.'));});return;}var s=document.createElement('script');s.src=root.dataset.xlsxSrc;s.async=true;s.dataset.inventoryXlsx='1';s.onload=function(){window.XLSX?resolve(window.XLSX):reject(new Error('Excel library did not initialise.'));};s.onerror=function(){reject(new Error('Unable to load Excel library.'));};document.head.appendChild(s);});}
    function safeFilePart(value){var text=String(value||'inventory').replace(/[^A-Za-z0-9_-]+/g,'-').replace(/^-+|-+$/g,'');return text||'inventory';}
    function addSheet(XLSX,book,name,data){var sheet=XLSX.utils.json_to_sheet(data);XLSX.utils.book_append_sheet(book,sheet,name);return sheet;}
    function itemTypeLabel(x){return {raw_material:'Raw Material',packaging_material:'Packaging Material',finished_goods:'Finished Goods'}[String(x.item_type||'raw_material')]||'Raw Material';}
    function supplyLabel(x){return {buy:'Purchased',make:'Manufactured',make_or_buy:'Purchased or Manufactured'}[String(x.supply_policy||'buy')]||'Purchased';}
    function templateUrl(format){var q=root.dataset.apiQuery||'';if(q)q+='&';q+='format='+(format==='csv'?'csv':'xlsx');return root.dataset.apiBase+'/import-template?'+q;}
    function downloadSample(format){var csv=format==='csv';return fetch(templateUrl(csv?'csv':'xlsx'),{headers:{'X-Requested-With':'XMLHttpRequest'},credentials:'same-origin'}).then(function(r){var type=r.headers.get('Content-Type')||'';if(!r.ok||type.indexOf('application/json')!==-1){return r.json().then(function(b){throw new Error((b&&b.message)||'Template download failed');});}return r.blob().then(function(blob){var a=document.createElement('a');a.href=URL.createObjectURL(blob);a.download=csv?'Inventory_Items_Import_Template.csv':'Inventory_Items_Import_Template.xlsx';document.body.appendChild(a);a.click();a.remove();setTimeout(function(){URL.revokeObjectURL(a.href);},1000);toast(csv?'Sample CSV template downloaded.':'Sample Excel template downloaded.');});});}
    function exportMasters(){loadBootstrap(true).then(function(){if(!rows(state.bootstrap.items).length){toast('No items for this brand. Downloading the sample import template.');return downloadSample('xlsx');}return loadXlsx();}).then(function(XLSX){if(!XLSX)return;var book=XLSX.utils.book_new();var items=rows(state.bootstrap.items).map(function(x){return {
            'ITEM NAME':x.item_name||'',
            'ITEM CODE':x.item_code||'',
            'SKU':x.sku||'',
            'CATEGORY':x.category_name||'',
            'UNIT':x.unit_short_name||'',
            'ITEM TYPE':itemTypeLabel(x),
            'SUPPLY METHOD':supplyLabel(x),
            'DESCRIPTION':x.description||'',
            'STATUS':x.status||'',
            'STANDARD COST':Number(x.standard_cost||0),
            'SELLING PRICE':Number(x.standard_selling_price||0),
            'HSN / SAC':x.hsn_code||'',
            'AVAILABLE QTY':Number(x.available_quantity||0)
        };});addSheet(XLSX,book,'Items',items);addSheet(XLSX,book,'Categories',rows(state.bootstrap.categories).map(function(x){return {'CATEGORY':x.category_name||'', 'CODE':x.category_code||'', 'PARENT':x.parent_name||'', 'STATUS':x.status||''};}));addSheet(XLSX,book,'Units',rows(state.bootstrap.units).map(function(x){return {'UNIT':x.unit_short_name||'', 'UNIT NAME':x.unit_name||'', 'STATUS':x.status||''};}));var brand='inventory';try{brand=safeFilePart(document.getElementById('inventorySidebarBrandName').textContent);}catch(e){}XLSX.writeFile(book,brand+'_Inventory_Masters.xlsx');toast('Inventory master export downloaded.');}).catch(function(e){toast(e.message,true);});}
    function exportSelected(){var kind=state.tab==='boms'?'bom':(state.tab==='categories'?'categories':(state.tab==='units'?'units':(state.tab==='import'?'all':'items')));if(kind==='all'){exportMasters();return;}if(kind==='bom'){Promise.all([loadXlsx(),fetch((root.dataset.apiBase.replace(/\/masters$/,'/production/boms'))+(root.dataset.apiQuery?'?'+root.dataset.apiQuery:''),{headers:{'X-Requested-With':'XMLHttpRequest'},credentials:'same-origin'}).then(function(r){return r.json()})]).then(function(result){var XLSX=result[0],body=result[1],data=body.data!==undefined?body.data:body,book=XLSX.utils.book_new(),boms=rows(data.boms).map(function(x){return {'BOM CODE':x.bom_code||'','FINISHED ITEM':x.item_name||'','ITEM CODE':x.item_code||'','OUTPUT QTY':Number(x.output_quantity||1),'UNIT':x.output_unit||'','COMPONENTS':Number(x.component_count||0),'STATUS':x.latest_version_status||x.status||''}});addSheet(XLSX,book,'BOM',boms);XLSX.writeFile(book,'Inventory_BOM.xlsx');toast('BOM export downloaded.');}).catch(function(e){toast(e.message,true)});return}loadBootstrap(true).then(function(){if(kind==='items'&&!rows(state.bootstrap.items).length){toast('No items for this brand. Downloading the sample import template.');return downloadSample('xlsx');}return loadXlsx()}).then(function(XLSX){if(!XLSX)return;var book=XLSX.utils.book_new();if(kind==='categories')addSheet(XLSX,book,'Categories',rows(state.bootstrap.categories).map(function(x){return {'CATEGORY':x.category_name||'','CODE':x.category_code||'','PARENT':x.parent_name||'','STATUS':x.status||''}}));else if(kind==='units')addSheet(XLSX,book,'Units',rows(state.bootstrap.units).map(function(x){return {'UNIT':x.unit_short_name||'','UNIT NAME':x.unit_name||'','STATUS':x.status||''}}));else addSheet(XLSX,book,'Items',rows(state.bootstrap.items).map(function(x){return {'ITEM NAME':x.item_name||'','ITEM CODE':x.item_code||'','SKU':x.sku||'','CATEGORY':x.category_name||'','UNIT':x.unit_short_name||'','ITEM TYPE':itemTypeLabel(x),'SUPPLY METHOD':supplyLabel(x),'DESCRIPTION':x.description||'','STATUS':x.status||'','STANDARD COST':Number(x.standard_cost||0),'SELLING PRICE':Number(x.standard_selling_price||0),'HSN / SAC':x.hsn_code||'','AVAILABLE QTY':Number(x.available_quantity||0)}}));XLSX.writeFile(book,'Inventory_'+kind.charAt(0).toUpperCase()+kind.slice(1)+'.xlsx');toast(kind.charAt(0).toUpperCase()+kind.slice(1)+' export downloaded.');}).catch(function(e){toast(e.message,true)})}
    function dispatchItemFilter(kind){var itemsRoot=root.querySelector('#inventoryItemsPage');if(itemsRoot)itemsRoot.dispatchEvent(new CustomEvent('inventory:item-filter',{detail:{kind:kind}}));}
    root.querySelectorAll('[data-item-shortcut]').forEach(function(button){button.addEventListener('click',function(){var kind=button.getAttribute('data-item-shortcut')||'';if(state.tab!=='items'){state.pendingFilter=kind;openTab('items');}else dispatchItemFilter(kind);});});
    root.addEventListener('inventory:item-stats',function(e){applyItemStats(e&&e.detail);});
    root.addEventListener('inventory:item-detail-mode',function(){if(!syncItemDetailMode())activateTabs();});
    var reloadButton=root.querySelector('[data-reload-masters]');if(reloadButton)reloadButton.addEventListener('click',function(){reloadButton.disabled=true;dropKept(state.tab);loadBootstrap(true).then(function(){openTab(state.tab);toast('Item Masters reloaded.');}).catch(function(e){toast(e.message,true);}).then(function(){reloadButton.disabled=false;});});
    root.querySelectorAll('[data-tab]').forEach(function(button){button.addEventListener('click',function(){openTab(button.dataset.tab);});});
    root.querySelector('[data-context-action]').addEventListener('click',triggerAction);
    var templateButton=root.querySelector('[data-download-template]');if(templateButton)templateButton.addEventListener('click',function(){downloadSample(templateButton.getAttribute('data-download-template')==='csv'?'csv':'xlsx').catch(function(e){toast(e.message,true);});});
    root.querySelector('[data-export-masters]').addEventListener('click',exportSelected);
    root.querySelector('[data-open-import]').addEventListener('click',function(){openTab('import');});
    loadBootstrap(false).then(function(){openTab(state.tab,null,{keepDetail:state.tab==='items'&&isItemDetailMode()});}).catch(function(e){var view=tabContent();if(view)view.innerHTML='<div class="sim-error">'+esc(e.message)+'</div>';});
    icons();
})();
</script>
