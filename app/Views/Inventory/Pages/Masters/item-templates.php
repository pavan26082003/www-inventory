<?php
/**
 * Configurable Item Templates workspace.
 * PHP 7.4.33 compatible.
 */
$apiBase = rtrim(site_url('api/v1/inventory/masters'), '/');
$ctx = isset($inventory_context) && is_array($inventory_context) ? $inventory_context : array();
$qs = http_build_query(array(
    'user_id' => (int) ($ctx['user_id'] ?? 0),
    'brand_id' => \App\Services\ERP\CanonicalBrandId::grantBrandKey($ctx['brand_id'] ?? ''),
    'branch_id' => \App\Services\ERP\FactorBranchId::normalize($ctx['branch_id'] ?? 0),
    'appuser' => (string) ($ctx['email'] ?? ''),
));
?>
<?= view('Inventory/Pages/Masters/_config-workspace-styles') ?>
<section class="inv-config-page" id="inventoryTemplatesPage" data-api-base="<?= esc($apiBase) ?>" data-api-query="<?= esc($qs) ?>">
    <header class="inv-config-hero">
        <div>
            <div class="inv-config-kicker"><i data-lucide="layout-template"></i> Setup / Masters</div>
            <h1>Item Templates</h1>
            <p>Templates decide which fields appear for a product category, which values are mandatory, and which characteristics create independent stockable variants.</p>
            <div class="inv-config-chip-row is-spaced">
                <span class="inv-config-chip blue"><i data-lucide="list-checks"></i> Required fields</span>
                <span class="inv-config-chip violet"><i data-lucide="git-branch"></i> Variant dimensions</span>
                <span class="inv-config-chip green"><i data-lucide="workflow"></i> Category defaults</span>
            </div>
        </div>
        <div class="inv-config-actions">
            <button class="inv-config-btn" type="button" data-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
            <button class="inv-config-btn" type="button" data-clone disabled><i data-lucide="copy"></i> Clone</button>
            <button class="inv-config-btn primary" type="button" data-add><i data-lucide="plus"></i> Add Template</button>
        </div>
    </header>

    <div class="inv-config-summary">
        <div class="inv-config-stat"><span>Templates</span><strong data-stat-total>0</strong></div>
        <div class="inv-config-stat"><span>Active</span><strong data-stat-active>0</strong></div>
        <div class="inv-config-stat"><span>Configured attributes</span><strong data-stat-attrs>0</strong></div>
        <div class="inv-config-stat"><span>Stock variants</span><strong data-stat-variants>0</strong></div>
    </div>

    <div class="inv-config-workbench">
        <section class="inv-config-panel">
            <div class="inv-config-panel-head">
                <div class="inv-config-panel-title"><h2>Template library</h2><p>One structure can serve many items and categories.</p></div>
                <span class="inv-config-badge active" data-count>0</span>
            </div>
            <div class="inv-config-toolbar filter-toolbar">
                <input class="inv-config-input" type="search" placeholder="Search template name or code" data-search>
                <select class="inv-config-select" data-type-filter><option value="">All item types</option></select>
                <select class="inv-config-select" data-status-filter><option value="">All status</option><option value="active">Active</option><option value="inactive">Inactive</option></select>
            </div>
            <div class="inv-config-list" data-list><div class="inv-config-empty">Loading templates…</div></div>
        </section>

        <section class="inv-config-panel">
            <div class="inv-config-panel-head">
                <div class="inv-config-panel-title"><h2 data-editor-title>Template details</h2><p>Template rules are applied by both the UI and PHP validation.</p></div>
                <div class="inv-config-actions">
                    <button class="inv-config-btn" type="button" data-toggle disabled>Toggle status</button>
                    <button class="inv-config-btn primary" type="button" data-save disabled><i data-lucide="save"></i> Save</button>
                </div>
            </div>
            <div class="inv-config-editor" data-editor><div class="inv-config-empty"><div><i data-lucide="file-search"></i><strong>No template selected</strong><span>Select a template from the library or use New template to create one.</span></div></div></div>
        </section>
    </div>
    <div class="inv-config-toast" data-toast></div>
</section>

<script>
(function(){
    'use strict';
    var root = document.getElementById('inventoryTemplatesPage');
    if (!root || root.dataset.ready === '1') return;
    root.dataset.ready = '1';
    var state = { rows:[], attributes:[], categories:[], dropdowns:{}, selectedId:0, draft:null };

    function url(path){ return root.dataset.apiBase+'/'+path+(root.dataset.apiQuery?'?'+root.dataset.apiQuery:''); }
    function api(path,options){
        options=options||{}; options.headers=Object.assign({'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},options.headers||{});
        return fetch(url(path),options).then(function(r){return r.json().then(function(b){if(!r.ok||b.success===false||b.status==='error')throw new Error(b.message||'Request failed');return b.data!==undefined?b.data:b;});});
    }
    function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
    function bool(v){return v===true||v===1||v==='1'||v==='true';}
    function toast(message,error){var el=root.querySelector('[data-toast]');el.textContent=message;el.className='inv-config-toast show'+(error?' error':'');clearTimeout(el._t);el._t=setTimeout(function(){el.className='inv-config-toast';},3200);}
    function option(value,label,selected){return '<option value="'+esc(value)+'"'+(String(value)===String(selected)?' selected':'')+'>'+esc(label)+'</option>';}
    function blank(){return{id:0,template_name:'',template_code:'',description:'',default_item_type:'',default_supply_policy:'',default_is_stockable:null,default_is_purchasable:null,default_is_saleable:null,default_is_manufacturable:null,default_is_returnable:null,default_is_qc_required:null,status:'active',attributes:[],category_ids:[]};}
    function triValue(v){return v===null||v===''||typeof v==='undefined'?'':String(Number(v));}
    function triOptions(selected){return option('','Inherit from item type',triValue(selected))+option('1','Default on',triValue(selected))+option('0','Default off',triValue(selected));}
    function field(label,key,type,config){
        config=config||{};var value=state.draft[key]==null?'':state.draft[key];var html='<div class="inv-config-field'+(config.full?' full':'')+'"><label>'+esc(label)+(config.required?' *':'')+'</label>';
        if(type==='textarea')html+='<textarea class="inv-config-textarea" data-field="'+key+'" placeholder="'+esc(config.placeholder||'')+'">'+esc(value)+'</textarea>';
        else if(type==='select')html+='<select class="inv-config-select" data-field="'+key+'">'+config.options+'</select>';
        else html+='<input class="inv-config-input" data-field="'+key+'" type="'+type+'" value="'+esc(value)+'" placeholder="'+esc(config.placeholder||'')+'">';
        if(config.hint)html+='<span class="hint">'+esc(config.hint)+'</span>';return html+'</div>';
    }

    function renderStats(){
        root.querySelector('[data-stat-total]').textContent=state.rows.length;
        root.querySelector('[data-stat-active]').textContent=state.rows.filter(function(r){return r.status==='active';}).length;
        root.querySelector('[data-stat-attrs]').textContent=state.rows.reduce(function(sum,r){return sum+Number(r.attribute_count||0);},0);
        root.querySelector('[data-stat-variants]').textContent=state.rows.reduce(function(sum,r){return sum+Number(r.variant_dimension_count||0);},0);
    }
    function renderList(){
        var q=(root.querySelector('[data-search]').value||'').toLowerCase();var type=root.querySelector('[data-type-filter]').value;var status=root.querySelector('[data-status-filter]').value;
        var rows=state.rows.filter(function(r){var hay=((r.template_name||'')+' '+(r.template_code||'')+' '+(r.description||'')).toLowerCase();return(!q||hay.indexOf(q)>=0)&&(!type||r.default_item_type===type)&&(!status||r.status===status);});
        root.querySelector('[data-count]').textContent=rows.length;var list=root.querySelector('[data-list]');
        if(!rows.length){list.innerHTML='<div class="inv-config-empty">No matching templates.</div>';return;}
        list.innerHTML=rows.map(function(r){return '<button type="button" class="inv-config-list-row'+(Number(r.id)===Number(state.selectedId)?' is-active':'')+'" data-id="'+r.id+'"><span class="inv-config-list-icon blue"><i data-lucide="layout-template"></i></span><span class="inv-config-list-copy"><strong>'+esc(r.template_name)+'</strong><small>'+esc(r.template_code)+' · '+esc((r.default_item_type||'Any type').replace(/_/g,' '))+'</small><span class="inv-config-chip-row is-spaced"><span class="inv-config-chip blue">'+Number(r.attribute_count||0)+' attributes</span><span class="inv-config-chip violet">'+Number(r.variant_dimension_count||0)+' variant fields</span></span></span><span class="inv-config-badge '+esc(r.status)+'">'+esc(r.status)+'</span></button>';}).join('');
        list.querySelectorAll('[data-id]').forEach(function(b){b.addEventListener('click',function(){select(Number(b.dataset.id));});});if(window.lucide&&window.lucide.createIcons)window.lucide.createIcons();
    }

    function renderCategoryChooser(){
        var wrap=root.querySelector('[data-category-chooser]');if(!wrap||!state.draft)return;
        var selected={};(state.draft.category_ids||[]).forEach(function(id){selected[String(id)]=true;});
        wrap.innerHTML='<div class="inv-config-check-grid">'+state.categories.map(function(c){return '<label class="inv-config-check"><input type="checkbox" data-category-id="'+c.id+'"'+(selected[String(c.id)]?' checked':'')+'><span>'+esc(c.category_path||c.category_name)+'<small>'+esc(c.category_code||'')+'</small></span></label>';}).join('')+'</div>';
        wrap.querySelectorAll('[data-category-id]').forEach(function(cb){cb.addEventListener('change',function(){var id=Number(cb.dataset.categoryId);var ids=(state.draft.category_ids||[]).map(Number).filter(function(x){return x!==id;});if(cb.checked)ids.push(id);state.draft.category_ids=ids;});});
    }

    function renderMappings(){
        var wrap=root.querySelector('[data-mappings]');if(!wrap||!state.draft)return;
        var rows=state.draft.attributes||[];
        if(!rows.length)rows.push({attribute_id:'',is_required:0,is_variant_dimension:0,is_visible:1,is_editable:1,inheritance_mode:'item_override',sort_order:0,default_value:''});
        wrap.innerHTML=rows.map(function(row,index){
            var attrOptions='<option value="">Select attribute</option>'+state.attributes.map(function(a){return option(a.id,a.attribute_name+' ('+a.attribute_code+')',row.attribute_id);}).join('');
            var inherit=option('item_override','Family default, item can override',row.inheritance_mode||'item_override')+option('family_locked','Family value locked',row.inheritance_mode)+option('item_only','Item value only',row.inheritance_mode);
            return '<div class="inv-config-mapping-row" data-map-index="'+index+'"><div class="inv-config-field"><label>Attribute</label><select class="inv-config-select" data-map-field="attribute_id">'+attrOptions+'</select></div><label class="inv-config-check"><input type="checkbox" data-map-field="is_required"'+(bool(row.is_required)?' checked':'')+'><span>Required</span></label><label class="inv-config-check"><input type="checkbox" data-map-field="is_variant_dimension"'+(bool(row.is_variant_dimension)?' checked':'')+'><span>Variant</span></label><label class="inv-config-check"><input type="checkbox" data-map-field="is_visible"'+(row.is_visible===0||row.is_visible==='0'?'':' checked')+'><span>Visible</span></label><label class="inv-config-check"><input type="checkbox" data-map-field="is_editable"'+(row.is_editable===0||row.is_editable==='0'?'':' checked')+'><span>Editable</span></label><div class="inv-config-field"><label>Inheritance</label><select class="inv-config-select" data-map-field="inheritance_mode">'+inherit+'</select></div><button type="button" class="inv-config-icon-btn danger" data-remove-map title="Remove"><i data-lucide="trash-2"></i></button></div><div class="inv-config-grid" style="margin:-2px 0 10px"><div class="inv-config-field"><label>Template default</label><input class="inv-config-input" data-default-index="'+index+'" value="'+esc(row.default_value||'')+'"></div><div class="inv-config-field"><label>Display order</label><input class="inv-config-input" type="number" data-order-index="'+index+'" value="'+esc(row.sort_order||index)+'"></div></div>';
        }).join('')+'<button class="inv-config-btn" type="button" data-add-map><i data-lucide="plus"></i> Add attribute</button>';
        wrap.querySelectorAll('[data-map-index]').forEach(function(rowEl){var idx=Number(rowEl.dataset.mapIndex);rowEl.querySelectorAll('[data-map-field]').forEach(function(el){var handler=function(){state.draft.attributes[idx][el.dataset.mapField]=el.type==='checkbox'?(el.checked?1:0):el.value;};el.addEventListener('change',handler);el.addEventListener('input',handler);});rowEl.querySelector('[data-remove-map]').addEventListener('click',function(){state.draft.attributes.splice(idx,1);renderMappings();});});
        wrap.querySelectorAll('[data-default-index]').forEach(function(el){el.addEventListener('input',function(){state.draft.attributes[Number(el.dataset.defaultIndex)].default_value=el.value;});});
        wrap.querySelectorAll('[data-order-index]').forEach(function(el){el.addEventListener('input',function(){state.draft.attributes[Number(el.dataset.orderIndex)].sort_order=Number(el.value||0);});});
        wrap.querySelector('[data-add-map]').addEventListener('click',function(){state.draft.attributes.push({attribute_id:'',is_required:0,is_variant_dimension:0,is_visible:1,is_editable:1,inheritance_mode:'item_override',sort_order:state.draft.attributes.length,default_value:''});renderMappings();});
        if(window.lucide&&window.lucide.createIcons)window.lucide.createIcons();
    }

    function renderEditor(){
        var editor=root.querySelector('[data-editor]'),save=root.querySelector('[data-save]'),toggle=root.querySelector('[data-toggle]'),clone=root.querySelector('[data-clone]');
        if(!state.draft){root.querySelector('[data-editor-title]').textContent='Template details';editor.innerHTML='<div class="inv-config-empty"><div><i data-lucide="file-search"></i><strong>No template selected</strong><span>Select a template from the library or use New template to create one.</span></div></div>';save.disabled=toggle.disabled=clone.disabled=true;return;}
        root.querySelector('[data-editor-title]').textContent=state.draft.id?'Edit · '+state.draft.template_name:'Add Template';save.disabled=false;toggle.disabled=!state.draft.id;clone.disabled=!state.draft.id;
        var types='<option value="">No forced type</option>'+(state.dropdowns.item_types||[]).map(function(v){return option(v,String(v).replace(/_/g,' '),state.draft.default_item_type);}).join('');
        var policies='<option value="">Inherit from type</option>'+(state.dropdowns.supply_policies||[]).map(function(v){return option(v,String(v).replace(/_/g,' '),state.draft.default_supply_policy);}).join('');
        var status=option('active','Active',state.draft.status)+option('inactive','Inactive',state.draft.status);
        editor.innerHTML=
            '<div class="inv-config-section"><div class="inv-config-section-title"><h3>Template identity</h3><p>Reusable structure and default operational behavior.</p></div><div class="inv-config-section-body"><div class="inv-config-grid">'+
                field('Template name','template_name','text',{required:true,placeholder:'Example: Jewellery Box'})+field('Template code','template_code','text',{placeholder:'Auto if blank'})+field('Default item type','default_item_type','select',{options:types})+field('Default supply policy','default_supply_policy','select',{options:policies})+field('Status','status','select',{options:status})+field('Description','description','textarea',{full:true})+
            '</div><div class="inv-config-grid cols-3" style="margin-top:10px">'+
                field('Stockable default','default_is_stockable','select',{options:triOptions(state.draft.default_is_stockable)})+field('Purchasable default','default_is_purchasable','select',{options:triOptions(state.draft.default_is_purchasable)})+field('Saleable default','default_is_saleable','select',{options:triOptions(state.draft.default_is_saleable)})+field('Manufacturable default','default_is_manufacturable','select',{options:triOptions(state.draft.default_is_manufacturable)})+field('Returnable default','default_is_returnable','select',{options:triOptions(state.draft.default_is_returnable)})+field('QC default','default_is_qc_required','select',{options:triOptions(state.draft.default_is_qc_required)})+
            '</div></div></div>'+
            '<div class="inv-config-section"><div class="inv-config-section-title"><h3>Applicable categories</h3><p>Category selection can automatically seed this template on new items.</p></div><div class="inv-config-section-body" data-category-chooser></div></div>'+
            '<div class="inv-config-section"><div class="inv-config-section-title"><h3>Configured attributes</h3><p>Only these attributes appear on items using this template.</p></div><div class="inv-config-section-body"><div class="inv-config-callout">Mark an attribute as Variant when a different value must create an independent SKU and separate stock.</div><div data-mappings></div></div></div>';
        editor.querySelectorAll('[data-field]').forEach(function(el){var handler=function(){var key=el.dataset.field;state.draft[key]=el.value===''&&key.indexOf('default_is_')===0?null:el.value;};el.addEventListener('input',handler);el.addEventListener('change',handler);});
        renderCategoryChooser();renderMappings();if(window.lucide&&window.lucide.createIcons)window.lucide.createIcons();
    }

    function select(id){state.selectedId=id;api('templates/details/'+id).then(function(row){state.draft=Object.assign(blank(),row||{});state.draft.attributes=Array.isArray(state.draft.attributes)?state.draft.attributes:[];state.draft.category_ids=Array.isArray(state.draft.category_ids)?state.draft.category_ids:[];renderList();renderEditor();}).catch(function(e){toast(e.message,true);});}
    function load(){return Promise.all([api('templates'),api('attributes'),api('categories'),api('dropdowns')]).then(function(results){state.rows=results[0]||[];state.attributes=(results[1]||[]).filter(function(a){return a.status==='active';});state.categories=results[2]||[];state.dropdowns=results[3]||{};root.querySelector('[data-type-filter]').innerHTML='<option value="">All item types</option>'+(state.dropdowns.item_types||[]).map(function(v){return option(v,String(v).replace(/_/g,' '),'');}).join('');renderStats();renderList();if(state.selectedId&&state.rows.some(function(r){return Number(r.id)===Number(state.selectedId);})){select(state.selectedId);}else if(!state.selectedId){renderEditor();}if(window.lucide&&window.lucide.createIcons)window.lucide.createIcons();});}

    root.querySelector('[data-add]').addEventListener('click',function(){state.selectedId=0;state.draft=blank();renderList();renderEditor();});
    root.querySelector('[data-refresh]').addEventListener('click',function(){load().then(function(){toast('Templates refreshed.');}).catch(function(e){toast(e.message,true);});});
    root.querySelector('[data-save]').addEventListener('click',function(){if(!state.draft||!state.draft.template_name){toast('Template name is required.',true);return;}api('templates/save',{method:'POST',body:JSON.stringify(state.draft)}).then(function(r){state.selectedId=Number(r.id||0);return load();}).then(function(){toast('Template saved.');}).catch(function(e){toast(e.message,true);});});
    root.querySelector('[data-toggle]').addEventListener('click',function(){if(!state.draft||!state.draft.id)return;api('templates/toggle',{method:'POST',body:JSON.stringify({id:state.draft.id})}).then(load).then(function(){toast('Template status updated.');}).catch(function(e){toast(e.message,true);});});
    root.querySelector('[data-clone]').addEventListener('click',function(){if(!state.draft||!state.draft.id)return;api('templates/clone',{method:'POST',body:JSON.stringify({id:state.draft.id})}).then(function(r){state.selectedId=Number(r.id||0);return load();}).then(function(){toast('Template cloned.');}).catch(function(e){toast(e.message,true);});});
    root.querySelector('[data-search]').addEventListener('input',renderList);root.querySelector('[data-type-filter]').addEventListener('change',renderList);root.querySelector('[data-status-filter]').addEventListener('change',renderList);
    load().catch(function(e){toast(e.message,true);});
})();
</script>
