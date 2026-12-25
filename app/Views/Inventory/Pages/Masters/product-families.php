<?php
/**
 * Product Families and independent SKU variants workspace.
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
<section class="inv-config-page" id="inventoryFamiliesPage" data-api-base="<?= esc($apiBase) ?>" data-api-query="<?= esc($qs) ?>" data-inventory-url="<?= esc(site_url('inventory')) ?>">
    <header class="inv-config-hero">
        <div>
            <div class="inv-config-kicker"><i data-lucide="git-fork"></i> Setup / Masters</div>
            <h1>Product Families & Variants</h1>
            <p>Group related models, sizes, colours and versions without sharing stock. Family values hold common characteristics; every independently stocked combination remains its own SKU.</p>
            <div class="inv-config-chip-row is-spaced">
                <span class="inv-config-chip green"><i data-lucide="layers-3"></i> Shared family values</span>
                <span class="inv-config-chip violet"><i data-lucide="boxes"></i> Independent SKU stock</span>
                <span class="inv-config-chip blue"><i data-lucide="shield-check"></i> Duplicate combination guard</span>
            </div>
        </div>
        <div class="inv-config-actions">
            <button class="inv-config-btn" type="button" data-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
            <button class="inv-config-btn primary" type="button" data-add><i data-lucide="plus"></i> Add Family</button>
        </div>
    </header>

    <div class="inv-config-summary">
        <div class="inv-config-stat"><span>Families</span><strong data-stat-total>0</strong></div>
        <div class="inv-config-stat"><span>Active</span><strong data-stat-active>0</strong></div>
        <div class="inv-config-stat"><span>Variant SKUs</span><strong data-stat-skus>0</strong></div>
        <div class="inv-config-stat"><span>Shared values</span><strong data-stat-shared>0</strong></div>
    </div>

    <div class="inv-config-workbench">
        <section class="inv-config-panel">
            <div class="inv-config-panel-head">
                <div class="inv-config-panel-title"><h2>Product families</h2><p>Common identity across independently stocked SKUs.</p></div>
                <span class="inv-config-badge active" data-count>0</span>
            </div>
            <div class="inv-config-toolbar filter-toolbar">
                <input class="inv-config-input" type="search" placeholder="Search family name or code" data-search>
                <select class="inv-config-select" data-template-filter><option value="">All templates</option></select>
                <select class="inv-config-select" data-status-filter><option value="">All status</option><option value="active">Active</option><option value="inactive">Inactive</option></select>
            </div>
            <div class="inv-config-list" data-list><div class="inv-config-empty">Loading product families…</div></div>
        </section>

        <section class="inv-config-panel">
            <div class="inv-config-panel-head">
                <div class="inv-config-panel-title"><h2 data-editor-title>Family details</h2><p>Shared values are inherited by variants unless the template allows an override.</p></div>
                <div class="inv-config-actions">
                    <button class="inv-config-btn" type="button" data-toggle disabled>Toggle status</button>
                    <button class="inv-config-btn primary" type="button" data-save disabled><i data-lucide="save"></i> Save</button>
                </div>
            </div>
            <div class="inv-config-editor" data-editor><div class="inv-config-empty"><div><i data-lucide="git-branch"></i><strong>No family selected</strong><span>Select a family or use New family to group independently stocked variants.</span></div></div></div>
        </section>
    </div>
    <div class="inv-config-toast" data-toast></div>
</section>

<script>
(function(){
    'use strict';
    var root=document.getElementById('inventoryFamiliesPage');if(!root||root.dataset.ready==='1')return;root.dataset.ready='1';
    var state={rows:[],templates:[],selectedId:0,draft:null};
    function url(path,params){var q=root.dataset.apiQuery||'';if(params){Object.keys(params).forEach(function(k){if(params[k]!==null&&params[k]!==undefined&&params[k]!=='')q+=(q?'&':'')+encodeURIComponent(k)+'='+encodeURIComponent(params[k]);});}return root.dataset.apiBase+'/'+path+(q?'?'+q:'');}
    function api(path,opts,params){opts=opts||{};opts.headers=Object.assign({'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},opts.headers||{});return fetch(url(path,params),opts).then(function(r){return r.json().then(function(b){if(!r.ok||b.success===false||b.status==='error')throw new Error(b.message||'Request failed');return b.data!==undefined?b.data:b;});});}
    function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
    function bool(v){return v===true||v===1||v==='1'||v==='true';}
    function toast(m,e){var el=root.querySelector('[data-toast]');el.textContent=m;el.className='inv-config-toast show'+(e?' error':'');clearTimeout(el._t);el._t=setTimeout(function(){el.className='inv-config-toast';},3300);}
    function option(v,l,s){return '<option value="'+esc(v)+'"'+(String(v)===String(s)?' selected':'')+'>'+esc(l)+'</option>';}
    function blank(){return{id:0,family_name:'',family_code:'',description:'',default_template_id:'',status:'active',shared_values:[],attribute_schema:[],variants:[]};}
    function field(label,key,type,config){config=config||{};var value=state.draft[key]==null?'':state.draft[key];var html='<div class="inv-config-field'+(config.full?' full':'')+'"><label>'+esc(label)+(config.required?' *':'')+'</label>';if(type==='textarea')html+='<textarea class="inv-config-textarea" data-field="'+key+'">'+esc(value)+'</textarea>';else if(type==='select')html+='<select class="inv-config-select" data-field="'+key+'">'+config.options+'</select>';else html+='<input class="inv-config-input" data-field="'+key+'" type="'+type+'" value="'+esc(value)+'" placeholder="'+esc(config.placeholder||'')+'">';if(config.hint)html+='<span class="hint">'+esc(config.hint)+'</span>';return html+'</div>';}

    function renderStats(){root.querySelector('[data-stat-total]').textContent=state.rows.length;root.querySelector('[data-stat-active]').textContent=state.rows.filter(function(r){return r.status==='active';}).length;root.querySelector('[data-stat-skus]').textContent=state.rows.reduce(function(s,r){return s+Number(r.item_count||0);},0);root.querySelector('[data-stat-shared]').textContent=state.rows.reduce(function(s,r){return s+Number(r.shared_attribute_count||0);},0);}
    function renderList(){var q=(root.querySelector('[data-search]').value||'').toLowerCase();var template=root.querySelector('[data-template-filter]').value;var status=root.querySelector('[data-status-filter]').value;var rows=state.rows.filter(function(r){var hay=((r.family_name||'')+' '+(r.family_code||'')+' '+(r.description||'')).toLowerCase();return(!q||hay.indexOf(q)>=0)&&(!template||String(r.default_template_id||'')===String(template))&&(!status||r.status===status);});root.querySelector('[data-count]').textContent=rows.length;var list=root.querySelector('[data-list]');if(!rows.length){list.innerHTML='<div class="inv-config-empty">No matching product families.</div>';return;}list.innerHTML=rows.map(function(r){return '<button type="button" class="inv-config-list-row'+(Number(r.id)===Number(state.selectedId)?' is-active':'')+'" data-id="'+r.id+'"><span class="inv-config-list-icon green"><i data-lucide="git-fork"></i></span><span class="inv-config-list-copy"><strong>'+esc(r.family_name)+'</strong><small>'+esc(r.family_code)+' · '+esc(r.default_template_name||'No template')+'</small><span class="inv-config-chip-row is-spaced"><span class="inv-config-chip violet">'+Number(r.item_count||0)+' SKUs</span><span class="inv-config-chip green">'+Number(r.shared_attribute_count||0)+' shared</span></span></span><span class="inv-config-badge '+esc(r.status)+'">'+esc(r.status)+'</span></button>';}).join('');list.querySelectorAll('[data-id]').forEach(function(b){b.addEventListener('click',function(){select(Number(b.dataset.id));});});if(window.lucide&&window.lucide.createIcons)window.lucide.createIcons();}

    function normalizeValueForInput(attr,value){if(attr.input_type==='multi_select'){try{var arr=JSON.parse(value||'[]');return Array.isArray(arr)?arr:[];}catch(e){return[];}}return value==null?'':value;}
    function renderAttributeInput(attr,index,mode){
        var value=mode==='family'?normalizeValueForInput(attr,attr.family_value):normalizeValueForInput(attr,attr.item_value);var disabled=mode==='family'&&bool(attr.is_variant_dimension);var input='';
        if(attr.input_type==='single_select'){input='<select class="inv-config-select" data-shared-index="'+index+'"'+(disabled?' disabled':'')+'><option value="">Select</option>'+(attr.options||[]).map(function(o){return option(o.option_value,o.option_label,value);}).join('')+'</select>';}
        else if(attr.input_type==='multi_select'){input='<select class="inv-config-select" data-shared-index="'+index+'" multiple size="3"'+(disabled?' disabled':'')+'>'+(attr.options||[]).map(function(o){return '<option value="'+esc(o.option_value)+'"'+(value.indexOf(o.option_value)>=0?' selected':'')+'>'+esc(o.option_label)+'</option>';}).join('')+'</select>';}
        else if(attr.input_type==='checkbox'){input='<label class="inv-config-check"><input type="checkbox" data-shared-index="'+index+'"'+(String(value)==='1'?' checked':'')+(disabled?' disabled':'')+'><span>Enabled</span></label>';}
        else if(attr.input_type==='textarea'){input='<textarea class="inv-config-textarea" data-shared-index="'+index+'"'+(disabled?' disabled':'')+'>'+esc(value)+'</textarea>';}
        else{var type=(attr.input_type==='date'?'date':attr.input_type==='datetime'?'datetime-local':attr.input_type==='number'||attr.input_type==='unit_value'?'number':attr.input_type==='colour'?'color':'text');input='<input class="inv-config-input" type="'+type+'" data-shared-index="'+index+'" value="'+esc(value)+'"'+(disabled?' disabled':'')+'>';}return '<div class="inv-config-field"><label>'+esc(attr.attribute_name)+(bool(attr.is_variant_dimension)?' <span class="inv-config-chip violet">Variant field</span>':'')+'</label>'+input+'<span class="hint">'+(disabled?'Variant dimensions are entered on each SKU.':esc(attr.description||attr.attribute_code))+'</span></div>';
    }

    function renderSharedValues(){var wrap=root.querySelector('[data-shared-values]');if(!wrap||!state.draft)return;var schema=state.draft.attribute_schema||[];if(!state.draft.default_template_id){wrap.innerHTML='<div class="inv-config-callout">Select a default template to configure common family characteristics.</div>';return;}if(!schema.length){wrap.innerHTML='<div class="inv-config-empty">This template has no configured attributes.</div>';return;}wrap.innerHTML='<div class="inv-config-grid">'+schema.map(function(a,i){return renderAttributeInput(a,i,'family');}).join('')+'</div>';wrap.querySelectorAll('[data-shared-index]').forEach(function(el){var handler=function(){var idx=Number(el.dataset.sharedIndex),attr=schema[idx],value;if(el.multiple)value=Array.prototype.slice.call(el.selectedOptions).map(function(o){return o.value;});else if(el.type==='checkbox')value=el.checked?'1':'0';else value=el.value;attr.family_value=value;var rows=(state.draft.shared_values||[]).filter(function(r){return Number(r.attribute_id)!==Number(attr.attribute_id);});if(value!==''&&!(Array.isArray(value)&&!value.length))rows.push({attribute_id:attr.attribute_id,attribute_value:value});state.draft.shared_values=rows;};el.addEventListener('input',handler);el.addEventListener('change',handler);});}

    function renderVariants(){var wrap=root.querySelector('[data-variants]');if(!wrap||!state.draft)return;var variants=state.draft.variants||[];var dims=(state.draft.attribute_schema||[]).filter(function(a){return bool(a.is_variant_dimension);});if(!state.draft.id){wrap.innerHTML='<div class="inv-config-callout">Save the family first, then create independent SKU variants from the Items page.</div>';return;}var actions='<div class="inv-config-actions" style="justify-content:flex-start;margin-bottom:10px"><button class="inv-config-btn primary" type="button" data-open-items><i data-lucide="plus"></i> Create SKU in Items</button>'+(variants.length?'<select class="inv-config-select" style="width:auto;min-width:210px" data-clone-source><option value="">Choose SKU to clone</option>'+variants.map(function(v){return option(v.id,v.item_code+' · '+v.item_name,'');}).join('')+'</select><button class="inv-config-btn" type="button" data-clone-variant><i data-lucide="copy"></i> Clone as draft</button>':'')+'</div>';
        if(!variants.length){wrap.innerHTML=actions+'<div class="inv-config-empty">No SKU variants are assigned to this family yet.</div>';bindVariantActions();return;}
        var headers='<th>SKU</th><th>Name</th>'+dims.map(function(d){return'<th>'+esc(d.attribute_name)+'</th>';}).join('')+'<th>Available</th><th>Status</th>';
        var rows=variants.map(function(v){return'<tr><td><strong>'+esc(v.item_code)+'</strong><br><span style="color:var(--inv-muted)">'+esc(v.sku||'')+'</span></td><td>'+esc(v.item_name)+'</td>'+dims.map(function(d){return'<td>'+esc((v.attributes||{})[d.attribute_code]||'—')+'</td>';}).join('')+'<td>'+Number(v.available_quantity||0).toLocaleString()+' '+esc(v.unit_short_name||'')+'</td><td><span class="inv-config-badge '+esc(v.status)+'">'+esc(v.status)+'</span></td></tr>';}).join('');
        wrap.innerHTML=actions+'<div class="inv-config-table-wrap"><table class="inv-config-table"><thead><tr>'+headers+'</tr></thead><tbody>'+rows+'</tbody></table></div>';bindVariantActions();}
    function bindVariantActions(){var open=root.querySelector('[data-open-items]');if(open)open.addEventListener('click',function(){var target=root.dataset.inventoryUrl+'?page=items&family_id='+encodeURIComponent(state.draft.id)+'&template_id='+encodeURIComponent(state.draft.default_template_id||'');window.location.href=target;});var clone=root.querySelector('[data-clone-variant]');if(clone)clone.addEventListener('click',function(){var source=root.querySelector('[data-clone-source]').value;if(!source){toast('Choose a source SKU to clone.',true);return;}api('items/clone',{method:'POST',body:JSON.stringify({id:Number(source),overrides:{product_family_id:state.draft.id,template_id:state.draft.default_template_id,status:'draft'}})}).then(function(){return select(state.draft.id);}).then(function(){toast('Draft variant created. Open Items to complete its variant values.');}).catch(function(e){toast(e.message,true);});});if(window.lucide&&window.lucide.createIcons)window.lucide.createIcons();}

    function renderEditor(){var editor=root.querySelector('[data-editor]'),save=root.querySelector('[data-save]'),toggle=root.querySelector('[data-toggle]');if(!state.draft){root.querySelector('[data-editor-title]').textContent='Family details';editor.innerHTML='<div class="inv-config-empty"><div><i data-lucide="git-branch"></i><strong>No family selected</strong><span>Select a family or use New family to group independently stocked variants.</span></div></div>';save.disabled=toggle.disabled=true;return;}root.querySelector('[data-editor-title]').textContent=state.draft.id?'Edit · '+state.draft.family_name:'Add Product Family';save.disabled=false;toggle.disabled=!state.draft.id;var templates='<option value="">Select template</option>'+state.templates.map(function(t){return option(t.id,t.template_name+' ('+t.template_code+')',state.draft.default_template_id);}).join('');var status=option('active','Active',state.draft.status)+option('inactive','Inactive',state.draft.status);editor.innerHTML='<div class="inv-config-section"><div class="inv-config-section-title"><h3>Family identity</h3><p>Common product identity; stock remains on individual SKUs.</p></div><div class="inv-config-section-body"><div class="inv-config-grid">'+field('Family name','family_name','text',{required:true,placeholder:'Example: Motor X Series'})+field('Family code','family_code','text',{placeholder:'Auto if blank'})+field('Default template','default_template_id','select',{options:templates})+field('Status','status','select',{options:status})+field('Description','description','textarea',{full:true})+'</div></div></div><div class="inv-config-section"><div class="inv-config-section-title"><h3>Shared characteristics</h3><p>Common values inherited by all family SKUs. Variant dimensions remain item-specific.</p></div><div class="inv-config-section-body" data-shared-values></div></div><div class="inv-config-section"><div class="inv-config-section-title"><h3>Variant SKU comparison</h3><p>Every row has independent stock, price, cost, barcode and future BOM.</p></div><div class="inv-config-section-body" data-variants></div></div>';editor.querySelectorAll('[data-field]').forEach(function(el){var handler=function(){state.draft[el.dataset.field]=el.value;if(el.dataset.field==='default_template_id'){loadTemplateSchema(Number(el.value||0));}};el.addEventListener('input',handler);el.addEventListener('change',handler);});renderSharedValues();renderVariants();if(window.lucide&&window.lucide.createIcons)window.lucide.createIcons();}

    function loadTemplateSchema(templateId){if(!state.draft)return;if(!templateId){state.draft.attribute_schema=[];state.draft.shared_values=[];renderSharedValues();renderVariants();return;}api('templates/schema/'+templateId,{}, {family_id:state.draft.id||0}).then(function(schema){state.draft.attribute_schema=schema||[];renderSharedValues();renderVariants();}).catch(function(e){toast(e.message,true);});}
    function select(id){state.selectedId=id;return api('families/details/'+id).then(function(row){state.draft=Object.assign(blank(),row||{});state.draft.shared_values=Array.isArray(state.draft.shared_values)?state.draft.shared_values:[];state.draft.attribute_schema=Array.isArray(state.draft.attribute_schema)?state.draft.attribute_schema:[];state.draft.variants=Array.isArray(state.draft.variants)?state.draft.variants:[];renderList();renderEditor();});}
    function load(){return Promise.all([api('families'),api('templates')]).then(function(r){state.rows=r[0]||[];state.templates=(r[1]||[]).filter(function(t){return t.status==='active';});root.querySelector('[data-template-filter]').innerHTML='<option value="">All templates</option>'+state.templates.map(function(t){return option(t.id,t.template_name,'');}).join('');renderStats();renderList();if(state.selectedId&&state.rows.some(function(x){return Number(x.id)===Number(state.selectedId);})){return select(state.selectedId);}renderEditor();if(window.lucide&&window.lucide.createIcons)window.lucide.createIcons();});}

    root.querySelector('[data-add]').addEventListener('click',function(){state.selectedId=0;state.draft=blank();renderList();renderEditor();});root.querySelector('[data-refresh]').addEventListener('click',function(){load().then(function(){toast('Families refreshed.');}).catch(function(e){toast(e.message,true);});});root.querySelector('[data-save]').addEventListener('click',function(){if(!state.draft||!state.draft.family_name){toast('Family name is required.',true);return;}api('families/save',{method:'POST',body:JSON.stringify(state.draft)}).then(function(r){state.selectedId=Number(r.id||0);return load();}).then(function(){toast('Product family saved.');}).catch(function(e){toast(e.message,true);});});root.querySelector('[data-toggle]').addEventListener('click',function(){if(!state.draft||!state.draft.id)return;api('families/toggle',{method:'POST',body:JSON.stringify({id:state.draft.id})}).then(load).then(function(){toast('Family status updated.');}).catch(function(e){toast(e.message,true);});});root.querySelector('[data-search]').addEventListener('input',renderList);root.querySelector('[data-template-filter]').addEventListener('change',renderList);root.querySelector('[data-status-filter]').addEventListener('change',renderList);load().catch(function(e){toast(e.message,true);});
})();
</script>
