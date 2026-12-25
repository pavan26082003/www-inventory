<?php
/**
 * Configurable Item Attributes workspace.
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
<section class="inv-config-page" id="inventoryAttributesPage" data-api-base="<?= esc($apiBase) ?>" data-api-query="<?= esc($qs) ?>">
    <header class="inv-config-hero">
        <div>
            <div class="inv-config-kicker"><i data-lucide="sliders-horizontal"></i> Setup / Masters</div>
            <h1>Item Attributes</h1>
            <p>Define brand-specific product characteristics once, then assign them to the templates where they belong. Attributes can describe products, create stock variants, drive filters or prepare quality specifications.</p>
            <div class="inv-config-chip-row is-spaced">
                <span class="inv-config-chip violet"><i data-lucide="building-2"></i> Brand configurable</span>
                <span class="inv-config-chip blue"><i data-lucide="layout-template"></i> Template controlled</span>
                <span class="inv-config-chip green"><i data-lucide="git-branch"></i> Variant capable</span>
            </div>
        </div>
        <div class="inv-config-actions">
            <button class="inv-config-btn" type="button" data-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
            <button class="inv-config-btn primary" type="button" data-add><i data-lucide="plus"></i> Add Attribute</button>
        </div>
    </header>

    <div class="inv-config-summary">
        <div class="inv-config-stat"><span>Attributes</span><strong data-stat-total>0</strong></div>
        <div class="inv-config-stat"><span>Active</span><strong data-stat-active>0</strong></div>
        <div class="inv-config-stat"><span>Variant capable</span><strong data-stat-variant>0</strong></div>
        <div class="inv-config-stat"><span>Used by templates</span><strong data-stat-used>0</strong></div>
    </div>

    <div class="inv-config-workbench">
        <section class="inv-config-panel">
            <div class="inv-config-panel-head">
                <div class="inv-config-panel-title"><h2>Attribute library</h2><p>Reusable definitions available to this brand.</p></div>
                <span class="inv-config-badge active" data-count>0</span>
            </div>
            <div class="inv-config-toolbar filter-toolbar">
                <input class="inv-config-input" type="search" placeholder="Search name or code" data-search>
                <select class="inv-config-select" data-type-filter><option value="">All data types</option></select>
                <select class="inv-config-select" data-status-filter><option value="">All status</option><option value="active">Active</option><option value="inactive">Inactive</option></select>
            </div>
            <div class="inv-config-list" data-list><div class="inv-config-empty">Loading attributes…</div></div>
        </section>

        <section class="inv-config-panel">
            <div class="inv-config-panel-head">
                <div class="inv-config-panel-title"><h2 data-editor-title>Attribute details</h2><p>Storage type and input control remain separate.</p></div>
                <div class="inv-config-actions">
                    <button class="inv-config-btn" type="button" data-toggle disabled>Toggle status</button>
                    <button class="inv-config-btn primary" type="button" data-save disabled><i data-lucide="save"></i> Save</button>
                </div>
            </div>
            <div class="inv-config-editor" data-editor><div class="inv-config-empty"><div><i data-lucide="list-filter"></i><strong>No attribute selected</strong><span>Select an attribute from the library or use New attribute to define one.</span></div></div></div>
        </section>
    </div>
    <div class="inv-config-toast" data-toast></div>
</section>

<script>
(function(){
    'use strict';
    var root = document.getElementById('inventoryAttributesPage');
    if (!root || root.dataset.ready === '1') return;
    root.dataset.ready = '1';

    var state = { rows: [], units: [], selectedId: 0, draft: null };
    var dataTypes = ['text','integer','decimal','boolean','date','datetime','json','reference'];
    var inputTypes = ['text','textarea','number','single_select','multi_select','checkbox','colour','date','datetime','unit_value','file_reference'];

    function url(path){ return root.dataset.apiBase + '/' + path + (root.dataset.apiQuery ? '?' + root.dataset.apiQuery : ''); }
    function api(path, options){
        options = options || {};
        options.headers = Object.assign({'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'}, options.headers || {});
        return fetch(url(path), options).then(function(response){
            return response.json().then(function(body){
                if (!response.ok || body.success === false || body.status === 'error') throw new Error(body.message || 'Request failed');
                return body.data !== undefined ? body.data : body;
            });
        });
    }
    function esc(value){ return String(value == null ? '' : value).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];}); }
    function bool(value){ return value === true || value === 1 || value === '1' || value === 'true'; }
    function toast(message, isError){
        var el = root.querySelector('[data-toast]');
        el.textContent = message;
        el.className = 'inv-config-toast show' + (isError ? ' error' : '');
        clearTimeout(el._timer);
        el._timer = setTimeout(function(){ el.className = 'inv-config-toast'; }, 3200);
    }
    function blank(){
        return { id:0, attribute_name:'', attribute_code:'', description:'', data_type:'text', input_type:'text', unit_id:'', unit_label:'', min_value:'', max_value:'', decimal_precision:2, validation_regex:'', reference_source:'', default_value:'', sort_order:0, is_required:0, is_searchable:1, is_filterable:1, is_variant_dimension:0, is_quality_spec:0, is_unique_per_item:0, status:'active', options:[] };
    }
    function option(value,label,selected){ return '<option value="'+esc(value)+'"'+(String(value)===String(selected)?' selected':'')+'>'+esc(label)+'</option>'; }
    function unitOptions(selected){
        var html = '<option value="">No unit</option>';
        state.units.forEach(function(unit){ html += option(unit.id, unit.unit_name + ' (' + unit.unit_short_name + ')', selected); });
        return html;
    }
    function field(label,key,type,extra){
        extra = extra || {};
        var value = state.draft[key] == null ? '' : state.draft[key];
        var html = '<div class="inv-config-field'+(extra.full?' full':'')+'"><label>'+esc(label)+(extra.required?' *':'')+'</label>';
        if (type === 'textarea') html += '<textarea class="inv-config-textarea" data-field="'+key+'" placeholder="'+esc(extra.placeholder||'')+'">'+esc(value)+'</textarea>';
        else if (type === 'select') html += '<select class="inv-config-select" data-field="'+key+'">'+extra.options+'</select>';
        else html += '<input class="inv-config-input" data-field="'+key+'" type="'+type+'" value="'+esc(value)+'"'+(extra.min!=null?' min="'+esc(extra.min)+'"':'')+(extra.step?' step="'+esc(extra.step)+'"':'')+' placeholder="'+esc(extra.placeholder||'')+'">';
        if (extra.hint) html += '<span class="hint">'+esc(extra.hint)+'</span>';
        return html + '</div>';
    }
    function check(label,key,help){
        return '<label class="inv-config-check"><input type="checkbox" data-field="'+key+'"'+(bool(state.draft[key])?' checked':'')+'><span>'+esc(label)+(help?'<small>'+esc(help)+'</small>':'')+'</span></label>';
    }
    function isSelectInput(){ return state.draft && (state.draft.input_type === 'single_select' || state.draft.input_type === 'multi_select'); }

    function renderList(){
        var query = (root.querySelector('[data-search]').value || '').toLowerCase();
        var type = root.querySelector('[data-type-filter]').value;
        var status = root.querySelector('[data-status-filter]').value;
        var rows = state.rows.filter(function(row){
            var hay = ((row.attribute_name||'')+' '+(row.attribute_code||'')+' '+(row.description||'')).toLowerCase();
            return (!query || hay.indexOf(query) >= 0) && (!type || row.data_type === type) && (!status || row.status === status);
        });
        root.querySelector('[data-count]').textContent = rows.length;
        var list = root.querySelector('[data-list]');
        if (!rows.length) { list.innerHTML = '<div class="inv-config-empty">No matching attributes.</div>'; return; }
        list.innerHTML = rows.map(function(row){
            var flags = [];
            if (bool(row.is_variant_dimension)) flags.push('<span class="inv-config-chip violet">Variant</span>');
            if (bool(row.is_filterable)) flags.push('<span class="inv-config-chip blue">Filter</span>');
            return '<button type="button" class="inv-config-list-row'+(Number(row.id)===Number(state.selectedId)?' is-active':'')+'" data-id="'+row.id+'">'+
                '<span class="inv-config-list-icon"><i data-lucide="sliders-horizontal"></i></span><span class="inv-config-list-copy"><strong>'+esc(row.attribute_name)+'</strong><small>'+esc(row.attribute_code)+' · '+esc(row.data_type||row.attribute_type)+' / '+esc(row.input_type||'text')+'</small><span class="inv-config-chip-row is-spaced">'+flags.join('')+'</span></span><span class="inv-config-badge '+esc(row.status)+'">'+esc(row.status)+'</span></button>';
        }).join('');
        list.querySelectorAll('[data-id]').forEach(function(button){ button.addEventListener('click',function(){ select(Number(button.dataset.id)); }); });
        if (window.lucide && window.lucide.createIcons) window.lucide.createIcons();
    }

    function renderStats(){
        root.querySelector('[data-stat-total]').textContent = state.rows.length;
        root.querySelector('[data-stat-active]').textContent = state.rows.filter(function(r){return r.status==='active';}).length;
        root.querySelector('[data-stat-variant]').textContent = state.rows.filter(function(r){return bool(r.is_variant_dimension);}).length;
        root.querySelector('[data-stat-used]').textContent = state.rows.filter(function(r){return Number(r.template_count||0)>0;}).length;
    }

    function renderOptions(){
        var wrap = root.querySelector('[data-options]');
        if (!wrap || !state.draft) return;
        if (!isSelectInput()) {
            wrap.innerHTML = '<div class="inv-config-callout">Options are available only for single-select and multi-select controls.</div>';
            return;
        }
        if (!state.draft.options.length) state.draft.options.push({option_code:'',option_label:'',option_value:'',sort_order:0,status:'active'});
        wrap.innerHTML = state.draft.options.map(function(row,index){
            return '<div class="inv-config-option-row" data-option-index="'+index+'">'+
                '<div class="inv-config-field"><label>Code</label><input class="inv-config-input" data-option-field="option_code" value="'+esc(row.option_code||'')+'"></div>'+
                '<div class="inv-config-field"><label>Label</label><input class="inv-config-input" data-option-field="option_label" value="'+esc(row.option_label||'')+'"></div>'+
                '<div class="inv-config-field"><label>Stored value</label><input class="inv-config-input" data-option-field="option_value" value="'+esc(row.option_value||'')+'"></div>'+
                '<div class="inv-config-field"><label>Order</label><input class="inv-config-input" type="number" data-option-field="sort_order" value="'+esc(row.sort_order||0)+'"></div>'+
                '<button type="button" class="inv-config-icon-btn danger" title="Remove option" data-remove-option><i data-lucide="trash-2"></i></button></div>';
        }).join('') + '<button class="inv-config-btn" type="button" data-add-option><i data-lucide="plus"></i> Add option</button>';
        wrap.querySelectorAll('[data-option-index]').forEach(function(rowEl){
            var index = Number(rowEl.dataset.optionIndex);
            rowEl.querySelectorAll('[data-option-field]').forEach(function(input){ input.addEventListener('input',function(){ state.draft.options[index][input.dataset.optionField] = input.value; }); });
            rowEl.querySelector('[data-remove-option]').addEventListener('click',function(){ state.draft.options.splice(index,1); renderOptions(); });
        });
        wrap.querySelector('[data-add-option]').addEventListener('click',function(){ state.draft.options.push({option_code:'',option_label:'',option_value:'',sort_order:state.draft.options.length,status:'active'}); renderOptions(); });
        if (window.lucide && window.lucide.createIcons) window.lucide.createIcons();
    }

    function renderEditor(){
        var editor = root.querySelector('[data-editor]');
        var save = root.querySelector('[data-save]');
        var toggle = root.querySelector('[data-toggle]');
        if (!state.draft) {
            root.querySelector('[data-editor-title]').textContent = 'Attribute details';
            editor.innerHTML = '<div class="inv-config-empty"><div><i data-lucide="list-filter"></i><strong>No attribute selected</strong><span>Select an attribute from the library or use New attribute to define one.</span></div></div>';
            save.disabled = true; toggle.disabled = true; return;
        }
        root.querySelector('[data-editor-title]').textContent = state.draft.id ? 'Edit · '+state.draft.attribute_name : 'Add Attribute';
        save.disabled = false; toggle.disabled = !state.draft.id;
        var dataOptions = dataTypes.map(function(v){return option(v,v.replace('_',' '),state.draft.data_type);}).join('');
        var inputOptions = inputTypes.map(function(v){return option(v,v.replace('_',' '),state.draft.input_type);}).join('');
        var statusOptions = option('active','Active',state.draft.status)+option('inactive','Inactive',state.draft.status);
        editor.innerHTML =
            '<div class="inv-config-section"><div class="inv-config-section-title"><h3>Definition</h3><p>Reusable name, code and storage behavior.</p></div><div class="inv-config-section-body"><div class="inv-config-grid">'+
                field('Attribute name','attribute_name','text',{required:true,placeholder:'Example: Voltage'})+
                field('Attribute code','attribute_code','text',{placeholder:'Auto generated when blank'})+
                field('Data type','data_type','select',{options:dataOptions})+
                field('Input control','input_type','select',{options:inputOptions})+
                field('Status','status','select',{options:statusOptions})+
                field('Display order','sort_order','number',{min:0})+
                field('Description','description','textarea',{full:true,placeholder:'Explain how this characteristic should be used.'})+
            '</div></div></div>'+
            '<div class="inv-config-section"><div class="inv-config-section-title"><h3>Usage</h3><p>Choose where the attribute participates in the ERP.</p></div><div class="inv-config-section-body"><div class="inv-config-check-grid">'+
                check('Required by default','is_required','Templates can override this')+
                check('Searchable','is_searchable','Available in item search')+
                check('Filterable','is_filterable','Available in list filters')+
                check('Variant capable','is_variant_dimension','May define independent SKUs')+
                check('Quality specification','is_quality_spec','Prepared for inspection rules')+
                check('Unique per item','is_unique_per_item','Duplicate values can be restricted')+
            '</div></div></div>'+
            '<div class="inv-config-section"><div class="inv-config-section-title"><h3>Validation and unit</h3><p>Applied by the backend whenever an item is saved.</p></div><div class="inv-config-section-body"><div class="inv-config-grid cols-3">'+
                field('Unit','unit_id','select',{options:unitOptions(state.draft.unit_id)})+
                field('Fallback unit label','unit_label','text',{placeholder:'mm, V, GSM'})+
                field('Decimal precision','decimal_precision','number',{min:0})+
                field('Minimum','min_value','number',{step:'any'})+
                field('Maximum','max_value','number',{step:'any'})+
                field('Default value','default_value','text',{})+
                field('Validation regex','validation_regex','text',{full:true,placeholder:'Optional regular expression'})+
                field('Reference source','reference_source','text',{full:true,placeholder:'Optional future reference provider'})+
            '</div></div></div>'+
            '<div class="inv-config-section"><div class="inv-config-section-title"><h3>Select options</h3><p>Relational options are validated by brand and attribute.</p></div><div class="inv-config-section-body" data-options></div></div>';

        editor.querySelectorAll('[data-field]').forEach(function(input){
            var handler = function(){ state.draft[input.dataset.field] = input.type === 'checkbox' ? (input.checked?1:0) : input.value; if (input.dataset.field === 'input_type') renderOptions(); };
            input.addEventListener('input',handler); input.addEventListener('change',handler);
        });
        renderOptions();
        if (window.lucide && window.lucide.createIcons) window.lucide.createIcons();
    }

    function select(id){
        state.selectedId = id;
        var row = state.rows.find(function(item){return Number(item.id)===Number(id);});
        state.draft = Object.assign(blank(), JSON.parse(JSON.stringify(row || {})));
        state.draft.options = Array.isArray(state.draft.options) ? state.draft.options : [];
        renderList(); renderEditor();
    }

    function load(){
        return Promise.all([api('attributes'),api('dropdowns')]).then(function(results){
            state.rows = results[0] || [];
            state.units = (results[1] && results[1].units) || [];
            var typeFilter = root.querySelector('[data-type-filter]');
            typeFilter.innerHTML = '<option value="">All data types</option>'+dataTypes.map(function(v){return option(v,v.replace('_',' '),'');}).join('');
            renderStats(); renderList();
            if (state.selectedId) {
                var exists = state.rows.some(function(r){return Number(r.id)===Number(state.selectedId);});
                if (exists) select(state.selectedId); else { state.selectedId=0; state.draft=null; renderEditor(); }
            }
            if (window.lucide && window.lucide.createIcons) window.lucide.createIcons();
        });
    }

    root.querySelector('[data-add]').addEventListener('click',function(){ state.selectedId=0; state.draft=blank(); renderList(); renderEditor(); });
    root.querySelector('[data-refresh]').addEventListener('click',function(){ load().then(function(){toast('Attributes refreshed.');}).catch(function(e){toast(e.message,true);}); });
    root.querySelector('[data-save]').addEventListener('click',function(){
        if (!state.draft || !state.draft.attribute_name) { toast('Attribute name is required.',true); return; }
        api('attributes/save',{method:'POST',body:JSON.stringify(state.draft)}).then(function(result){ state.selectedId=Number(result.id||0); return load(); }).then(function(){ toast('Attribute saved.'); }).catch(function(e){ toast(e.message,true); });
    });
    root.querySelector('[data-toggle]').addEventListener('click',function(){
        if (!state.draft || !state.draft.id) return;
        api('attributes/toggle',{method:'POST',body:JSON.stringify({id:state.draft.id})}).then(load).then(function(){toast('Attribute status updated.');}).catch(function(e){toast(e.message,true);});
    });
    root.querySelector('[data-search]').addEventListener('input',renderList);
    root.querySelector('[data-type-filter]').addEventListener('change',renderList);
    root.querySelector('[data-status-filter]').addEventListener('change',renderList);
    load().catch(function(e){toast(e.message,true);});
})();
</script>
