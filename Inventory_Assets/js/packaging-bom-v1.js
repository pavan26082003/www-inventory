(function () {
  'use strict';
  var root = document.getElementById('inventoryPackagingBomWorkspace');
  var parent = document.getElementById('inventoryBomMastersWorkspace');
  if (!root || !parent || root.dataset.initialized === '1') return;
  root.dataset.initialized = '1';
  var state = {boms: [], items: [], bomId: 0, version: null, versions: [], busy: false};
  var canManage = parent.dataset.canManage === '1';
  var list = root.querySelector('[data-pbom-list]');
  var detail = root.querySelector('[data-pbom-detail]');
  var output = root.querySelector('[data-pbom-product]');
  var title = root.querySelector('[data-pbom-title]');
  var lines = root.querySelector('[data-pbom-lines]');
  var feedback = root.querySelector('[data-pbom-feedback]');
  var saveBtn = root.querySelector('[data-pbom-save]');
  var publishBtn = root.querySelector('[data-pbom-publish]');
  var toggleBtn = root.querySelector('[data-pbom-toggle]');
  var picker = root.querySelector('[data-pbom-picker]');
  var pickerSelected = {};
  function escapeHTML(value) { return String(value == null ? '' : value).replace(/[&<>"']/g, function (x) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[x]; }); }
  function icon() { if (window.lucide && window.lucide.createIcons) window.lucide.createIcons(); }
  function number(value) { var v = Number(value); return isFinite(v) ? v : 0; }
  function notify(message, error) { var el = root.querySelector('[data-pbom-toast]'); el.textContent = message; el.className = 'ipb-toast show' + (error ? ' error' : ''); clearTimeout(el.timer); el.timer = setTimeout(function () { el.className = 'ipb-toast'; }, 3200); }
  function api(path, options) {
    options = options || {};
    options.credentials = 'same-origin';
    options.headers = Object.assign({'X-Requested-With':'XMLHttpRequest'}, options.headers || {});
    var url = root.dataset.api + (path ? '/' + path : '') + '?' + (root.dataset.query || '');
    return fetch(url, options).then(function (response) {
      return response.json().catch(function () { throw new Error('Invalid API response.'); }).then(function (body) {
        if (!response.ok || body.success === false || body.status === 'error') throw new Error(body.message || 'Unable to complete operation.');
        return body.data !== undefined ? body.data : body;
      });
    });
  }
  function post(path, data) { return api(path, {method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(data)}); }
  function itemOption(item, selected) {
    return '<option value="' + Number(item.id) + '"' + (Number(item.id) === Number(selected) ? ' selected' : '') + '>' + escapeHTML(item.item_name) + ' · ' + escapeHTML(item.item_code || '') + (item.unit_short_name ? ' (' + escapeHTML(item.unit_short_name) + ')' : '') + '</option>';
  }
  function setBusy(on) {
    state.busy = on;
    [saveBtn, publishBtn, toggleBtn].forEach(function (b) { if (b) b.disabled = on; });
  }
  function setListEmpty(message) {
    var table = root.querySelector('[data-pbom-table]');
    var empty = root.querySelector('[data-pbom-empty]');
    root.querySelector('[data-pbom-rows]').innerHTML = '';
    table.hidden = true;
    empty.hidden = false;
    empty.textContent = message;
    var foot = root.querySelector('[data-pbom-footer]');
    if (foot) foot.hidden = true;
  }
  function load() {
    return api('').then(function (payload) {
      state.boms = Array.isArray(payload.boms) ? payload.boms : [];
      state.items = Array.isArray(payload.items) ? payload.items : [];
      var sum = payload.summary || {};
      ['total','active','draft'].forEach(function (k) { var value=Number(sum[k] || 0); var node = root.querySelector('[data-pbom-stat="' + k + '"]'); if (node) node.textContent = value.toLocaleString(); var quick=root.querySelector('[data-pbom-shortcut-count="'+k+'"]'); if(quick)quick.textContent=value.toLocaleString(); });
      var inactiveCount=state.boms.filter(function(x){return x.status==='inactive';}).length;var inactiveNode=root.querySelector('[data-pbom-stat="inactive"]');if(inactiveNode)inactiveNode.textContent=inactiveCount.toLocaleString();var inactiveQuick=root.querySelector('[data-pbom-shortcut-count="inactive"]');if(inactiveQuick)inactiveQuick.textContent=inactiveCount.toLocaleString();var packHost=root.closest('#inventoryBomMastersWorkspace')||document;Array.prototype.forEach.call(packHost.querySelectorAll('[data-bom-tab-count="packaging"]'),function(n){n.textContent=String(Number(sum.total||state.boms.length||0));});
      render();
    }).catch(function (error) { setListEmpty(error.message || 'Unable to load packaging BOMs.'); });
  }
  function render() {
    var search = root.querySelector('[data-pbom-search]').value.trim().toLowerCase();
    var status = root.querySelector('[data-pbom-status]').value;
    var matched = state.boms.filter(function (x) {
      return (!status || x.status === status) && (!search || [x.pack_name,x.bom_code,x.product_name,x.product_code].join(' ').toLowerCase().indexOf(search) !== -1);
    });
    var tbody = root.querySelector('[data-pbom-rows]');var countNode=root.querySelector('[data-pbom-count]');if(countNode)countNode.textContent=matched.length+' BOM'+(matched.length===1?'':'s');
    if (!matched.length) { setListEmpty('No packaging BOMs match the selected filters.'); return; }
    root.querySelector('[data-pbom-table]').hidden = false;
    root.querySelector('[data-pbom-empty]').hidden = true;
    var foot = root.querySelector('[data-pbom-footer]');
    if (foot) { foot.hidden = false; foot.textContent = 'Showing 1\u2013' + matched.length + ' of ' + matched.length + ' BOMs'; }
    tbody.innerHTML = matched.map(function (b) {
      return '<tr data-pbom-row="' + Number(b.id) + '" tabindex="0"><td><div class="ipb-name-cell"><span class="ipb-row-icon"><i data-lucide="package"></i></span><div><strong>' + escapeHTML(b.pack_name) + '</strong><small>' + escapeHTML(b.bom_code) + '</small></div></div></td>' +
        '<td><div class="ipb-product"><strong>' + escapeHTML(b.product_name) + '</strong><small>' + escapeHTML(b.product_code || '') + '</small></div></td>' +
        '<td><span class="ipb-soft-pill">v' + escapeHTML(b.latest_version || '-') + '</span></td><td><span class="ipb-material-count">' + Number(b.material_count || 0) + '</span></td>' +
        '<td><span class="ipb-pill ' + (b.status === 'active' ? 'active' : b.status === 'inactive' ? 'inactive' : '') + '">' + escapeHTML(b.status) + '</span></td>' +
        '<td><button type="button" class="ibm-button ipb-open-icon" data-pbom-open="' + Number(b.id) + '" aria-label="Open packaging BOM"><i data-lucide="more-horizontal"></i></button></td></tr>';
    }).join('');
    icon();
  }
  function setVisible(editing) { list.hidden = editing; detail.hidden = !editing; closePicker(); if (editing) detail.scrollIntoView({block:'start', behavior:'auto'}); }
  function setEditorTab(name) { name=['materials','versions'].indexOf(name)>=0?name:'materials'; Array.prototype.forEach.call(root.querySelectorAll('[data-pbom-tab]'),function(btn){btn.classList.toggle('is-active',btn.dataset.pbomTab===name);}); Array.prototype.forEach.call(root.querySelectorAll('[data-pbom-panel]'),function(panel){var on=panel.dataset.pbomPanel===name;panel.hidden=!on;panel.classList.toggle('is-active',on);}); icon(); }
  function renderVersions() { var versions=Array.isArray(state.versions)?state.versions:[]; var html=!versions.length?'<div class="ipb-empty-materials">No saved versions yet.</div>':versions.map(function(v){return '<div class="ipb-o4-version-row"><strong>v'+escapeHTML(v.version_no||'—')+'</strong><span>'+escapeHTML(String(v.status||'draft').replace(/_/g,' '))+'</span><span>Output '+number(v.output_quantity||1)+'</span><span>'+escapeHTML(v.updated_at||v.created_at||'')+'</span></div>';}).join(''); Array.prototype.forEach.call(root.querySelectorAll('[data-pbom-version-list],[data-pbom-version-list-secondary]'),function(box){box.innerHTML=html;}); }
  function updateEditorSummary() { var count=lines.querySelectorAll('[data-pbom-line]').length; var c=root.querySelector('[data-pbom-tab-count]');if(c)c.textContent=String(count);var hc=root.querySelector('[data-pbom-heading-count]');if(hc)hc.textContent='('+count+')'; updateOutputUnit(); }
  function updateOutputUnit() { var field=root.querySelector('[data-pbom-unit]'); if(!field)return; var item=state.items.find(function(i){return Number(i.id)===Number(output.value);}); field.value=item?(item.unit_short_name||item.unit_name||'—'):'—'; }
  function filterMaterialRows() { var q=String((root.querySelector('[data-pbom-line-search]')||{}).value||'').toLowerCase().trim(); Array.prototype.forEach.call(lines.querySelectorAll('[data-pbom-line]'),function(row){var text=(row.textContent||'').toLowerCase(); row.hidden=!!q&&text.indexOf(q)===-1;}); }

  function getLines() {
    var result = [];
    Array.prototype.forEach.call(lines.querySelectorAll('[data-pbom-line]'), function (r) {
      result.push({component_item_id: Number(r.querySelector('select').value), quantity: Number(r.querySelector('input').value)});
    });
    return result;
  }
  function updateMaterialCount() {
    var count = lines.querySelectorAll('[data-pbom-line]').length;
    root.querySelector('[data-pbom-material-count]').textContent = count + (count === 1 ? ' material' : ' materials');
    if (!count) lines.innerHTML = '<div class="ipb-empty-materials">No packaging materials selected yet. Choose Add Materials to select items from Item Masters.</div>';
    else { var empty = lines.querySelector('.ipb-empty-materials'); if (empty) empty.remove(); }
    updateEditorSummary();
  }
  function addLine(itemId, quantity) {
    var item = state.items.find(function(i) {return Number(i.id) === Number(itemId);});
    if (!item) return;
    var empty = lines.querySelector('.ipb-empty-materials'); if (empty) empty.remove();
    var row = document.createElement('div');
    row.className = 'ipb-line'; row.dataset.pbomLine = '1';
    row.innerHTML = '<div class="ipb-material-ident"><strong>' + escapeHTML(item.item_name || 'Item') + '</strong><small>' + escapeHTML(item.item_code || '') + '</small><select hidden aria-label="Selected packaging material"><option value="' + Number(item.id) + '" selected>' + escapeHTML(item.item_name) + '</option></select></div>' +
      '<span class="ipb-material-uom">' + escapeHTML(item.unit_short_name || item.unit_name || '—') + '</span>' +
      '<label class="ipb-quantity-label"><span>Quantity</span><input aria-label="Packaging material quantity" type="number" min="0.0001" max="100000000" step="0.0001" value="' + Number(quantity || 1) + '"></label>' +
      '<button class="ipb-remove" type="button" data-pbom-remove title="Remove material" aria-label="Remove material"><i data-lucide="trash-2"></i></button>';
    lines.appendChild(row); updateMaterialCount(); filterMaterialRows(); icon();
  }
  function closePicker() { picker.hidden = true; pickerSelected = {}; }
  function renderPicker() {
    var q = String(root.querySelector('[data-pbom-picker-search]').value || '').toLowerCase().trim();
    var existing = {};
    getLines().forEach(function(x) { existing[x.component_item_id] = true; });
    var found = state.items.filter(function (i) {
      if (Number(i.id) === Number(output.value) || existing[Number(i.id)]) return false;
      return !q || [i.item_name, i.item_code, i.sku].join(' ').toLowerCase().indexOf(q) !== -1;
    });
    root.querySelector('[data-pbom-picker-list]').innerHTML = found.length ? found.slice(0,80).map(function (i) {
      return '<label class="ipb-picker-option"><input type="checkbox" data-pbom-pick="' + Number(i.id) + '"' + (pickerSelected[i.id] ? ' checked' : '') + '><span><strong>' + escapeHTML(i.item_name || 'Item') + '</strong><small>' + escapeHTML(i.item_code || '') + (i.unit_short_name ? ' · ' + escapeHTML(i.unit_short_name) : '') + '</small></span></label>';
    }).join('') : '<div class="ipb-picker-empty">No eligible material found.</div>';
    root.querySelector('[data-pbom-picker-count]').textContent = Object.keys(pickerSelected).filter(function(k){return pickerSelected[k];}).length + ' selected';
  }
  function openPicker() { if(!canManage) return; pickerSelected={}; root.querySelector('[data-pbom-picker-search]').value=''; picker.hidden = false; renderPicker(); root.querySelector('[data-pbom-picker-search]').focus(); }
  function confirmPicker() {
    var selected = Object.keys(pickerSelected).filter(function(k) { return pickerSelected[k]; });
    if (!selected.length) { feedback.textContent = 'Choose at least one packaging material.'; return; }
    selected.forEach(function(id) {if (!getLines().some(function(x){return Number(x.component_item_id) === Number(id);})) addLine(Number(id), 1);});
    feedback.textContent = ''; closePicker();
  }
  function newBom() {
    state.bomId = 0; state.version = null; state.versions = [];
    title.textContent = 'New Packaging BOM'; feedback.textContent = ''; var mode=root.querySelector('[data-pbom-mode]');if(mode)mode.textContent='New';
    output.innerHTML = '<option value="">Select finished product</option>' + state.items.map(function (i) { return itemOption(i,0); }).join('');
    output.disabled = false;
    root.querySelector('[data-pbom-name]').value = '';
    root.querySelector('[data-pbom-output]').value = '1';
    root.querySelector('[data-pbom-code]').value = '';
    root.querySelector('[data-pbom-version]').textContent = 'Draft';
    lines.innerHTML = '';
    toggleBtn.hidden = true;
    saveBtn.hidden = !canManage;
    publishBtn.hidden = !canManage;
    updateMaterialCount();
    renderVersions(); updateEditorSummary(); setEditorTab('materials'); var hp=root.querySelector('[data-pbom-history-panel]');if(hp)hp.hidden=true; setVisible(true);
  }
  function openBom(id) {
    api('details/' + Number(id)).then(function (data) {
      var b = data.bom || {};
      var version = data.version || {};
      state.bomId = Number(b.id) || 0;
      state.version = version; state.versions = Array.isArray(data.versions) ? data.versions : [];
      title.textContent = b.pack_name || 'Packaging BOM'; var mode=root.querySelector('[data-pbom-mode]');if(mode)mode.textContent='Edit';
      output.innerHTML = '<option value="">Select finished product</option>' + state.items.map(function (i) { return itemOption(i, b.product_item_id); }).join('');
      output.value = String(b.product_item_id || '');
      output.disabled = true;
      root.querySelector('[data-pbom-name]').value = b.pack_name || '';
      root.querySelector('[data-pbom-output]').value = number(version.output_quantity) || 1;
      root.querySelector('[data-pbom-code]').value = b.bom_code || '';
      root.querySelector('[data-pbom-version]').textContent = version.version_no ? 'Version ' + version.version_no + ' · ' + (version.status || '') : 'Draft';
      feedback.textContent = '';
      lines.innerHTML = '';
      (Array.isArray(data.lines) ? data.lines : []).forEach(function (x) { addLine(x.component_item_id, x.quantity); });
      updateMaterialCount();
      saveBtn.hidden = !canManage;
      publishBtn.hidden = !canManage;
      toggleBtn.hidden = !b.active_version_id || !canManage;
      toggleBtn.textContent = b.status === 'active' ? 'Deactivate' : 'Activate';
      if (version.status === 'approved' || version.status === 'superseded') {
        feedback.textContent = 'Editing and saving an approved version creates a new draft; published versions remain unchanged.';
      }
      renderVersions(); updateEditorSummary(); setEditorTab('materials'); var hp=root.querySelector('[data-pbom-history-panel]');if(hp)hp.hidden=true; setVisible(true);
    }).catch(function (error) { notify(error.message,true); });
  }
  function payload() {
    var product = Number(output.value);
    var name = root.querySelector('[data-pbom-name]').value.trim();
    var qty = Number(root.querySelector('[data-pbom-output]').value);
    var materials = getLines();
    if (!product || !name || !isFinite(qty) || qty <= 0) throw new Error('Choose a product, pack name, and valid output quantity.');
    if (!materials.length || materials.some(function (x) { return !x.component_item_id || !isFinite(x.quantity) || x.quantity <= 0 || x.component_item_id === product; })) throw new Error('Select valid packaging materials and positive quantities.');
    if (materials.some(function (x, index) { return materials.findIndex(function (y) { return x.component_item_id === y.component_item_id; }) !== index; })) throw new Error('Do not add the same packaging material twice.');
    return {bom_id:state.bomId,product_item_id:product,pack_name:name,output_quantity:qty,lines:materials};
  }
  function save(publishAfter) {
    if (!canManage) return;
    var p;
    try { p=payload(); } catch(e) { feedback.textContent=e.message; return; }
    feedback.textContent = '';
    setBusy(true);
    post('save',p).then(function (saved) {
      state.bomId = Number(saved.bom_id);
      if (publishAfter) return post('publish',{bom_id:state.bomId}).then(function () { return {message:'Packaging BOM saved and activated.',keepOpen:false}; });
      return {message:'Packaging BOM draft saved.',keepOpen:true};
    }).then(function (result) {
      notify(result.message);
      if (result.keepOpen) return load().then(function(){ return openBom(state.bomId); });
      setVisible(false); return load();
    }).catch(function (error) { feedback.textContent = error.message || 'Unable to save BOM.'; })
      .finally(function () { setBusy(false); });
  }
  function toggle() {
    if (!canManage) return;
    if (!state.bomId || state.busy) return;
    setBusy(true);
    post('toggle',{bom_id:state.bomId}).then(function (data) { notify('Packaging BOM ' + data.status + '.'); setVisible(false); return load(); })
      .catch(function (err) { feedback.textContent=err.message; }).finally(function () { setBusy(false); });
  }
  root.addEventListener('input', function (e) { if (e.target.matches('[data-pbom-search]')) render(); if (e.target.matches('[data-pbom-picker-search]')) renderPicker(); if(e.target.matches('[data-pbom-line-search]')) filterMaterialRows(); if(e.target.matches('[data-pbom-output]')) updateEditorSummary(); });
  root.addEventListener('change', function (e) {
    if (e.target.matches('[data-pbom-status]')) render();
    if (e.target.matches('[data-pbom-pick]')) { pickerSelected[e.target.dataset.pbomPick] = e.target.checked; renderPicker(); }
    if (e.target.matches('[data-pbom-product]')) {
      // Do not let a selected finished item appear in the component picker.
      var existing = getLines(); lines.innerHTML=''; existing.forEach(function (l) { if (l.component_item_id !== Number(output.value)) addLine(l.component_item_id,l.quantity); }); updateMaterialCount(); updateOutputUnit(); filterMaterialRows(); closePicker();
    }
  });
  root.addEventListener('click', function (e) {
    var shortcut=e.target.closest('[data-pbom-shortcut]');if(shortcut){var status=shortcut.getAttribute('data-pbom-shortcut')||'';root.querySelector('[data-pbom-search]').value='';root.querySelector('[data-pbom-status]').value=status==='all'?'':status;render();return;}
    var clear=e.target.closest('[data-pbom-clear]');if(clear){root.querySelector('[data-pbom-search]').value='';root.querySelector('[data-pbom-status]').value='';render();return;}
    var tab=e.target.closest('[data-pbom-tab]');if(tab){setEditorTab(tab.dataset.pbomTab);return;}
    if(e.target.closest('[data-pbom-history]')){var hp=root.querySelector('[data-pbom-history-panel]');if(hp)hp.hidden=!hp.hidden;return;}
    if(e.target.closest('[data-pbom-history-close]')){var hp2=root.querySelector('[data-pbom-history-panel]');if(hp2)hp2.hidden=true;return;}
    var open = e.target.closest('[data-pbom-open]');
    if (open) { openBom(open.dataset.pbomOpen); return; }
    var row = e.target.closest('[data-pbom-row]');
    if (row && !e.target.closest('button, a, input, select, textarea')) { openBom(row.dataset.pbomRow); return; }
    if (e.target.closest('[data-pbom-back]')) { setVisible(false); return; }
    if (e.target.closest('[data-pbom-add]')) { openPicker(); return; }
    if (e.target.closest('[data-pbom-picker-close]')) { closePicker(); return; }
    if (e.target.closest('[data-pbom-picker-confirm]')) { confirmPicker(); return; }
    var remove = e.target.closest('[data-pbom-remove]');
    if (remove) { remove.closest('[data-pbom-line]').remove(); updateMaterialCount(); return; }
    if (e.target.closest('[data-pbom-save]')) { save(false); return; }
    if (e.target.closest('[data-pbom-publish]')) { save(true); return; }
    if (e.target.closest('[data-pbom-toggle]')) { toggle(); }
  });
  root.addEventListener('keydown', function (e) {
    var row = e.target.closest('[data-pbom-row]');
    if (row && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); openBom(row.dataset.pbomRow); }
  });
  parent.addEventListener('inventory:packaging:new', newBom);
  parent.addEventListener('inventory:packaging:refresh', load);
  load();
})();
