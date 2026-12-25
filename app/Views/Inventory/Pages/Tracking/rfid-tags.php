<?php
$listUrl = site_url('api/v1/inventory/tracking/rfid-tags');
$saveUrl = site_url('api/v1/inventory/tracking/rfid-tags/save');
$toggleUrl = site_url('api/v1/inventory/tracking/rfid-tags/toggle');
?>
<section class="rf-page" id="rfidTagsPage" data-page="rfid-tags">
  <style>
    .rf-page{display:flex;flex-direction:column;gap:16px;color:var(--inv-text,#0f172a);max-width:100%;overflow:hidden}.rf-page *{box-sizing:border-box}.rf-head{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;min-width:0}.rf-title-wrap{min-width:0;display:flex;flex-direction:column;gap:6px}.rf-kicker{display:inline-flex;align-items:center;gap:7px;width:max-content;max-width:100%;padding:5px 9px;border:1px solid var(--inv-border,#d8e0ea);border-radius:7px;background:var(--inv-card,#fff);font-size:12px;font-weight:650;color:var(--inv-muted,#64748b)}.rf-title{margin:0;font-size:24px;line-height:1.1;font-weight:750;letter-spacing:-.04em;color:var(--inv-text,#0f172a)}.rf-subtitle{margin:0;font-size:13px;line-height:1.45;color:var(--inv-muted,#64748b);font-weight:500}.rf-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap;justify-content:flex-end}.rf-btn{height:36px;border:1px solid var(--inv-border,#d8e0ea);border-radius:7px;background:var(--inv-card,#fff);color:var(--inv-text,#0f172a);font-size:12px;font-weight:700;padding:0 11px;display:inline-flex;align-items:center;justify-content:center;gap:7px;cursor:pointer;white-space:nowrap;transition:all .16s ease}.rf-btn:hover{background:var(--inv-surface,#f8fafc);border-color:var(--inv-border-strong,#bfcbda)}.rf-btn-primary{background:var(--inv-primary,#334155);border-color:var(--inv-primary,#334155);color:#fff;box-shadow:0 8px 20px rgba(15,23,42,.12)}.rf-btn-primary:hover{background:var(--inv-primary-strong,#1f2937);border-color:var(--inv-primary-strong,#1f2937)}.rf-btn-icon{width:32px;height:32px;padding:0;border-radius:7px}.rf-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}.rf-kpi{border:1px solid var(--inv-border,#d8e0ea);background:var(--inv-card,#fff);border-radius:8px;padding:14px 16px;display:flex;align-items:center;justify-content:space-between;gap:12px;min-width:0;box-shadow:0 8px 22px rgba(15,23,42,.04)}.rf-kpi small{display:block;text-transform:uppercase;font-size:11px;line-height:1.2;letter-spacing:.02em;font-weight:750;color:var(--inv-muted,#64748b);margin-bottom:8px}.rf-kpi strong{display:block;font-size:24px;line-height:1;font-weight:750;letter-spacing:-.04em;color:var(--inv-text,#0f172a)}.rf-iconbox{width:42px;height:42px;border-radius:8px;display:grid;place-items:center;flex:0 0 auto;background:rgba(99,102,241,.12);color:#4f46e5;border:1px solid rgba(99,102,241,.26)}.rf-icon-green{background:rgba(16,185,129,.12);color:#047857;border-color:rgba(16,185,129,.28)}.rf-icon-amber{background:rgba(245,158,11,.12);color:#b45309;border-color:rgba(245,158,11,.28)}.rf-icon-blue{background:rgba(59,130,246,.12);color:#1d4ed8;border-color:rgba(59,130,246,.28)}.rf-shell{display:grid;grid-template-columns:minmax(0,1.35fr) minmax(300px,.65fr);gap:14px;align-items:start;min-width:0}.rf-card{border:1px solid var(--inv-border,#d8e0ea);background:var(--inv-card,#fff);border-radius:8px;overflow:hidden;box-shadow:0 8px 24px rgba(15,23,42,.04);min-width:0}.rf-card-head{padding:14px 16px;border-bottom:1px solid var(--inv-border,#d8e0ea);display:flex;align-items:flex-start;justify-content:space-between;gap:12px;min-width:0}.rf-card-title{margin:0;font-size:15px;font-weight:750;letter-spacing:-.02em;color:var(--inv-text,#0f172a)}.rf-card-subtitle{margin:4px 0 0;font-size:12px;color:var(--inv-muted,#64748b);font-weight:500;line-height:1.4}.rf-filter-row{display:grid;grid-template-columns:minmax(145px,.8fr) minmax(145px,.8fr) minmax(145px,.8fr) minmax(145px,.8fr) minmax(190px,1.3fr);gap:10px;padding:12px 16px;border-bottom:1px solid var(--inv-border,#d8e0ea);background:var(--inv-surface,#f8fafc);min-width:0}.rf-input,.rf-select,.rf-textarea{width:100%;border:1px solid var(--inv-border,#d8e0ea);background:var(--inv-card,#fff);color:var(--inv-text,#0f172a);border-radius:7px;min-height:36px;padding:8px 10px;font-size:12px;font-weight:650;outline:none;min-width:0}.rf-textarea{min-height:74px;resize:vertical}.rf-input:focus,.rf-select:focus,.rf-textarea:focus{border-color:var(--inv-primary,#334155);box-shadow:0 0 0 3px var(--inv-primary-soft,rgba(51,65,85,.12))}.rf-list{display:flex;flex-direction:column;gap:10px;padding:12px;max-height:680px;overflow:auto}.rf-row{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:12px;align-items:center;border:1px solid var(--inv-border,#d8e0ea);background:var(--inv-card,#fff);border-radius:8px;padding:12px;min-width:0;cursor:pointer;transition:all .16s ease}.rf-row:hover,.rf-row.active{border-color:var(--inv-primary,#334155);box-shadow:0 10px 24px rgba(15,23,42,.08)}.rf-row-main{min-width:0}.rf-row-top{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:7px;min-width:0}.rf-value{font-size:13px;font-weight:750;color:var(--inv-text,#0f172a);font-family:ui-monospace,SFMono-Regular,Menlo,monospace;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:100%}.rf-row-title{font-size:13px;font-weight:750;color:var(--inv-text,#0f172a);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.rf-row-sub{font-size:11px;font-weight:600;color:var(--inv-muted,#64748b);display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-top:4px}.rf-row-actions{display:flex;align-items:center;gap:7px}.rf-pill{display:inline-flex;align-items:center;gap:6px;border:1px solid var(--inv-border,#d8e0ea);border-radius:999px;padding:4px 8px;background:var(--inv-card,#fff);font-size:11px;font-weight:750;color:var(--inv-muted,#64748b);white-space:nowrap;text-transform:capitalize}.rf-pill-green{border-color:rgba(16,185,129,.32);background:rgba(16,185,129,.10);color:#047857}.rf-pill-amber{border-color:rgba(245,158,11,.32);background:rgba(245,158,11,.10);color:#b45309}.rf-pill-red{border-color:rgba(239,68,68,.32);background:rgba(239,68,68,.10);color:#b91c1c}.rf-pill-blue{border-color:rgba(59,130,246,.32);background:rgba(59,130,246,.10);color:#1d4ed8}.rf-empty{padding:32px 18px;text-align:center;color:var(--inv-muted,#64748b);font-size:13px;font-weight:600}.rf-preview{position:sticky;top:12px}.rf-preview-body{padding:16px;display:flex;flex-direction:column;gap:14px}.rf-tag-card{border:1px dashed var(--inv-border-strong,#bfcbda);background:linear-gradient(180deg,var(--inv-card,#fff),var(--inv-surface,#f8fafc));border-radius:10px;padding:16px;min-height:190px;display:flex;flex-direction:column;justify-content:space-between;gap:16px}.rf-chip-row{display:flex;align-items:center;justify-content:space-between;gap:10px}.rf-signal{width:48px;height:48px;border-radius:10px;display:grid;place-items:center;background:rgba(99,102,241,.12);border:1px solid rgba(99,102,241,.25);color:#4f46e5}.rf-code{font-size:18px;font-weight:800;letter-spacing:.01em;color:var(--inv-text,#0f172a);font-family:ui-monospace,SFMono-Regular,Menlo,monospace;word-break:break-word}.rf-label{font-size:12px;font-weight:700;color:var(--inv-muted,#64748b);text-transform:uppercase;letter-spacing:.03em}.rf-details{display:grid;grid-template-columns:1fr 1fr;gap:10px}.rf-detail{border:1px solid var(--inv-border,#d8e0ea);border-radius:8px;padding:10px;background:var(--inv-surface,#f8fafc);min-width:0}.rf-detail small{display:block;font-size:10px;text-transform:uppercase;letter-spacing:.03em;font-weight:800;color:var(--inv-muted,#64748b);margin-bottom:5px}.rf-detail strong{display:block;font-size:12px;color:var(--inv-text,#0f172a);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.rf-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.rf-field{display:flex;flex-direction:column;gap:6px;min-width:0}.rf-label-form{font-size:11px;text-transform:uppercase;letter-spacing:.03em;font-weight:750;color:var(--inv-muted,#64748b)}.rf-span-2{grid-column:1/-1}.rf-drawer{position:fixed;inset:0;display:none;z-index:9998;background:rgba(15,23,42,.35);padding:22px;align-items:center;justify-content:center}.rf-drawer.show{display:flex}.rf-modal{width:min(720px,100%);max-height:92vh;overflow:auto;background:var(--inv-card,#fff);border:1px solid var(--inv-border,#d8e0ea);border-radius:10px;box-shadow:0 22px 70px rgba(15,23,42,.25)}.rf-modal-head{padding:15px 16px;border-bottom:1px solid var(--inv-border,#d8e0ea);display:flex;align-items:center;justify-content:space-between;gap:12px}.rf-modal-body{padding:16px}.rf-modal-foot{padding:14px 16px;border-top:1px solid var(--inv-border,#d8e0ea);display:flex;align-items:center;justify-content:flex-end;gap:8px}.rf-toast{position:fixed;right:20px;bottom:20px;min-width:260px;max-width:420px;z-index:9999;border-radius:8px;padding:12px 14px;border:1px solid var(--inv-border,#d8e0ea);background:var(--inv-card,#fff);box-shadow:0 16px 40px rgba(15,23,42,.18);color:var(--inv-text,#0f172a);font-size:13px;font-weight:650;opacity:0;transform:translateY(8px);pointer-events:none;transition:all .18s ease}.rf-toast.show{opacity:1;transform:translateY(0)}.rf-toast.ok{border-color:rgba(16,185,129,.35)}.rf-toast.bad{border-color:rgba(239,68,68,.35)}@media(max-width:1100px){.rf-shell{grid-template-columns:1fr}.rf-preview{position:relative;top:auto}.rf-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.rf-filter-row{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:720px){.rf-head{flex-direction:column}.rf-actions{justify-content:flex-start;width:100%}.rf-kpis,.rf-filter-row,.rf-form-grid,.rf-details{grid-template-columns:1fr}.rf-span-2{grid-column:auto}.rf-row{grid-template-columns:1fr}.rf-row-actions{justify-content:flex-start}.rf-drawer{padding:12px}}
  </style>

  <header class="rf-head">
    <div class="rf-title-wrap">
      <span class="rf-kicker"><i data-lucide="radio-tower" width="14" height="14"></i> Tracking</span>
      <h1 class="rf-title">RFID Tags</h1>
      <p class="rf-subtitle">Manage brand-safe RFID identifiers for items, batches, serial assets, warehouses, and bin locations.</p>
    </div>
    <div class="rf-actions">
      <button class="rf-btn" type="button" data-refresh><i data-lucide="refresh-cw" width="14" height="14"></i> Refresh</button>
      <button class="rf-btn" type="button" data-export><i data-lucide="download" width="14" height="14"></i> Export</button>
      <button class="rf-btn rf-btn-primary" type="button" data-open-create><i data-lucide="plus" width="14" height="14"></i> New RFID</button>
    </div>
  </header>

  <section class="rf-kpis">
    <article class="rf-kpi"><div><small>Total Tags</small><strong data-kpi-total>0</strong></div><span class="rf-iconbox"><i data-lucide="radio-tower" width="20" height="20"></i></span></article>
    <article class="rf-kpi"><div><small>Active</small><strong data-kpi-active>0</strong></div><span class="rf-iconbox rf-icon-green"><i data-lucide="check-circle" width="20" height="20"></i></span></article>
    <article class="rf-kpi"><div><small>Serial Tags</small><strong data-kpi-serial>0</strong></div><span class="rf-iconbox rf-icon-blue"><i data-lucide="fingerprint" width="20" height="20"></i></span></article>
    <article class="rf-kpi"><div><small>Place Tags</small><strong data-kpi-place>0</strong></div><span class="rf-iconbox rf-icon-amber"><i data-lucide="map-pin" width="20" height="20"></i></span></article>
  </section>

  <section class="rf-shell">
    <article class="rf-card">
      <div class="rf-card-head">
        <div><h2 class="rf-card-title">RFID registry</h2><p class="rf-card-subtitle">Branch unavailable means all branches inside the current brand only.</p></div>
        <span class="rf-pill rf-pill-blue" data-record-count>0 records</span>
      </div>
      <div class="rf-filter-row">
        <select class="rf-select" data-filter-branch><option value="0">Branch unavailable</option></select>
        <select class="rf-select" data-filter-type><option value="all">All types</option><option value="item">Item</option><option value="batch">Batch</option><option value="serial">Serial</option><option value="warehouse">Warehouse</option><option value="location">Location</option></select>
        <select class="rf-select" data-filter-warehouse><option value="0">All warehouses</option></select>
        <select class="rf-select" data-filter-status><option value="all">All statuses</option><option value="active">Active</option><option value="inactive">Inactive</option><option value="archived">Archived</option></select>
        <input class="rf-input" data-search placeholder="Search RFID, item, serial, batch...">
      </div>
      <div class="rf-list" data-list><div class="rf-empty">Loading RFID tags...</div></div>
    </article>

    <aside class="rf-card rf-preview">
      <div class="rf-card-head">
        <div><h2 class="rf-card-title">RFID preview</h2><p class="rf-card-subtitle">Selected tag metadata and linked stock context.</p></div>
        <span class="rf-pill" data-preview-type>None</span>
      </div>
      <div class="rf-preview-body">
        <div class="rf-tag-card">
          <div class="rf-chip-row">
            <span class="rf-signal"><i data-lucide="radio" width="24" height="24"></i></span>
            <span class="rf-pill rf-pill-amber" data-preview-status>Select tag</span>
          </div>
          <div>
            <div class="rf-label">RFID EPC / UID</div>
            <div class="rf-code" data-preview-code>RFID-SELECT-TAG</div>
          </div>
          <div class="rf-row-sub" data-preview-sub>Choose a tag from the registry to preview.</div>
        </div>
        <div class="rf-details">
          <div class="rf-detail"><small>Linked to</small><strong data-preview-linked>-</strong></div>
          <div class="rf-detail"><small>Branch scope</small><strong data-preview-branch>-</strong></div>
          <div class="rf-detail"><small>Warehouse</small><strong data-preview-warehouse>-</strong></div>
          <div class="rf-detail"><small>Stock qty</small><strong data-preview-stock>0</strong></div>
        </div>
        <div class="rf-actions">
          <button class="rf-btn" type="button" data-preview-edit><i data-lucide="pencil" width="14" height="14"></i> Edit</button>
          <button class="rf-btn" type="button" data-preview-toggle><i data-lucide="archive" width="14" height="14"></i> Archive</button>
        </div>
      </div>
    </aside>
  </section>

  <div class="rf-drawer" data-modal>
    <div class="rf-modal">
      <div class="rf-modal-head">
        <div><h2 class="rf-card-title" data-modal-title>New RFID tag</h2><p class="rf-card-subtitle">Leave RFID value blank to auto-generate from selected target.</p></div>
        <button class="rf-btn rf-btn-icon" type="button" data-close-modal><i data-lucide="x" width="16" height="16"></i></button>
      </div>
      <div class="rf-modal-body">
        <input type="hidden" data-form-id>
        <div class="rf-form-grid">
          <label class="rf-field"><span class="rf-label-form">Tag Type</span><select class="rf-select" data-form-type><option value="item">Item</option><option value="batch">Batch</option><option value="serial">Serial</option><option value="warehouse">Warehouse</option><option value="location">Location</option></select></label>
          <label class="rf-field"><span class="rf-label-form">Status</span><select class="rf-select" data-form-status><option value="active">Active</option><option value="inactive">Inactive</option><option value="archived">Archived</option></select></label>
          <label class="rf-field rf-span-2"><span class="rf-label-form">RFID Value / EPC</span><input class="rf-input" data-form-value placeholder="Auto generated if empty"></label>
          <label class="rf-field" data-wrap-item><span class="rf-label-form">Item</span><select class="rf-select" data-form-item><option value="0">Select item</option></select></label>
          <label class="rf-field" data-wrap-batch><span class="rf-label-form">Batch</span><select class="rf-select" data-form-batch><option value="0">Select batch</option></select></label>
          <label class="rf-field" data-wrap-serial><span class="rf-label-form">Serial</span><select class="rf-select" data-form-serial><option value="0">Select serial</option></select></label>
          <label class="rf-field" data-wrap-warehouse><span class="rf-label-form">Warehouse</span><select class="rf-select" data-form-warehouse><option value="0">Select warehouse</option></select></label>
          <label class="rf-field" data-wrap-location><span class="rf-label-form">Location</span><select class="rf-select" data-form-location><option value="0">Select location</option></select></label>
        </div>
      </div>
      <div class="rf-modal-foot">
        <button class="rf-btn" type="button" data-close-modal>Cancel</button>
        <button class="rf-btn rf-btn-primary" type="button" data-save><i data-lucide="check" width="14" height="14"></i> Save RFID</button>
      </div>
    </div>
  </div>

  <div class="rf-toast" data-toast></div>

  <script>
    (function(){
      var root=document.getElementById('rfidTagsPage');
      if(!root||root.dataset.ready==='1') return;
      root.dataset.ready='1';
      var listUrl=<?= json_encode($listUrl); ?>, saveUrl=<?= json_encode($saveUrl); ?>, toggleUrl=<?= json_encode($toggleUrl); ?>;
      var state={dropdowns:{items:[],warehouses:[],locations:[],batches:[],serials:[],branches:[]},rows:[],selected:null,filters:{stock_branch_id:'0',type:'all',warehouse_id:'0',status:'all',search:''}};
      function qs(s){return root.querySelector(s);} function qsa(s){return Array.prototype.slice.call(root.querySelectorAll(s));}
      function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c];});}
      function num(v){return Number(v||0).toLocaleString(undefined,{maximumFractionDigits:4});}
      function ctx(url,extra){var p=new URLSearchParams(window.location.search||'');p.set('page','rfid-tags');Object.keys(extra||{}).forEach(function(k){if(extra[k]!==undefined&&extra[k]!==null&&extra[k]!=='')p.set(k,extra[k]);});return url+'?'+p.toString();}
      function api(url,opt){return fetch(url,Object.assign({headers:{'X-Requested-With':'XMLHttpRequest'}},opt||{})).then(function(r){return r.json().catch(function(){return {};}).then(function(j){if(!r.ok||j.success===false)throw new Error(j.message||'Request failed');return j;});});}
      function toast(m,t){var el=qs('[data-toast]');if(!el)return;el.textContent=m;el.className='rf-toast show '+(t||'ok');clearTimeout(toast.t);toast.t=setTimeout(function(){el.className='rf-toast';},3800);}
      function addOption(sel,val,txt,selected){if(!sel)return;var o=document.createElement('option');o.value=String(val);o.textContent=txt;if(String(selected)===String(val))o.selected=true;sel.appendChild(o);}
      function reset(sel,label,val){if(!sel)return;while(sel.firstChild)sel.removeChild(sel.firstChild);addOption(sel,val||'0',label||'Select',val||'0');}
      function itemName(id){var r=state.dropdowns.items.find(function(x){return String(x.id)===String(id);});return r?(r.item_code+' · '+r.item_name):'';}
      function whName(id){var r=state.dropdowns.warehouses.find(function(x){return String(x.id)===String(id);});return r?((r.warehouse_code?r.warehouse_code+' · ':'')+r.warehouse_name):'';}
      function batchName(id){var r=state.dropdowns.batches.find(function(x){return String(x.id)===String(id);});return r?(r.batch_no+(r.item_id?' · '+itemName(r.item_id):'')):'';}
      function serialName(id){var r=state.dropdowns.serials.find(function(x){return String(x.id)===String(id);});return r?(r.serial_no+(r.item_id?' · '+itemName(r.item_id):'')):'';}
      function locName(id){var r=state.dropdowns.locations.find(function(x){return String(x.id)===String(id);});return r?((r.location_code?r.location_code+' · ':'')+(r.location_name||'Location')):'';}
      function statusClass(s){s=String(s||'active');if(s==='active')return 'rf-pill-green';if(s==='inactive')return 'rf-pill-amber';return 'rf-pill-red';}
      function typeIcon(t){return t==='serial'?'fingerprint':(t==='batch'?'package-check':(t==='warehouse'?'warehouse':(t==='location'?'map-pin':'box')));}
      function fillDropdowns(){
        var d=state.dropdowns;
        reset(qs('[data-filter-branch]'),'Branch unavailable','0');(d.branches||[]).forEach(function(b){addOption(qs('[data-filter-branch]'),b.id,b.branch_name,state.filters.stock_branch_id);});
        reset(qs('[data-filter-warehouse]'),'All warehouses','0');(d.warehouses||[]).forEach(function(w){addOption(qs('[data-filter-warehouse]'),w.id,(w.warehouse_code?w.warehouse_code+' · ':'')+w.warehouse_name,state.filters.warehouse_id);});
        reset(qs('[data-form-item]'),'Select item','0');(d.items||[]).forEach(function(i){addOption(qs('[data-form-item]'),i.id,i.item_code+' · '+i.item_name);});
        reset(qs('[data-form-batch]'),'Select batch','0');(d.batches||[]).forEach(function(b){addOption(qs('[data-form-batch]'),b.id,batchName(b.id));});
        reset(qs('[data-form-serial]'),'Select serial','0');(d.serials||[]).forEach(function(s){addOption(qs('[data-form-serial]'),s.id,serialName(s.id));});
        reset(qs('[data-form-warehouse]'),'Select warehouse','0');(d.warehouses||[]).forEach(function(w){addOption(qs('[data-form-warehouse]'),w.id,(w.warehouse_code?w.warehouse_code+' · ':'')+w.warehouse_name);});
        fillLocations();
      }
      function fillLocations(selected){var wh=qs('[data-form-warehouse]')?qs('[data-form-warehouse]').value:'0';reset(qs('[data-form-location]'),'Select location','0');(state.dropdowns.locations||[]).filter(function(l){return wh==='0'||String(l.warehouse_id)===String(wh);}).forEach(function(l){addOption(qs('[data-form-location]'),l.id,locName(l.id),selected||'0');});}
      function updateKpis(s){s=s||{};qs('[data-kpi-total]').textContent=num(s.total_tags);qs('[data-kpi-active]').textContent=num(s.active_tags);qs('[data-kpi-serial]').textContent=num(s.serial_tags);qs('[data-kpi-place]').textContent=num(s.place_tags);}
      function renderList(){var box=qs('[data-list]');qs('[data-record-count]').textContent=state.rows.length+' records';if(!state.rows.length){box.innerHTML='<div class="rf-empty">No RFID tags found for the selected filters.</div>';selectRow(null);return;}box.innerHTML=state.rows.map(function(r){var active=state.selected&&String(state.selected.id)===String(r.id);return '<div class="rf-row '+(active?'active':'')+'" data-id="'+esc(r.id)+'"><div class="rf-row-main"><div class="rf-row-top"><span class="rf-pill rf-pill-blue"><i data-lucide="'+typeIcon(r.tag_type)+'" width="12" height="12"></i>'+esc(r.tag_type)+'</span><span class="rf-pill '+statusClass(r.status)+'">'+esc(r.status)+'</span><span class="rf-value">'+esc(r.rfid_value)+'</span></div><div class="rf-row-title">'+esc(r.display_name||'-')+'</div><div class="rf-row-sub"><span>'+esc(r.item_name||r.batch_no||r.serial_no||r.warehouse_name||r.location_name||'Unlinked')+'</span><span>•</span><span>'+esc(r.branch_scope||'Branch unavailable')+'</span><span>•</span><span>'+esc(r.warehouse_name||'-')+'</span></div></div><div class="rf-row-actions"><button class="rf-btn rf-btn-icon" type="button" data-edit="'+esc(r.id)+'" title="Edit"><i data-lucide="pencil" width="14" height="14"></i></button><button class="rf-btn rf-btn-icon" type="button" data-toggle="'+esc(r.id)+'" title="Archive"><i data-lucide="archive" width="14" height="14"></i></button></div></div>';}).join('');if(!state.selected&&state.rows[0])selectRow(state.rows[0]);if(window.lucide&&window.lucide.createIcons)window.lucide.createIcons();}
      function selectRow(row){state.selected=row;if(!row){qs('[data-preview-type]').textContent='None';qs('[data-preview-status]').textContent='Select tag';qs('[data-preview-code]').textContent='RFID-SELECT-TAG';qs('[data-preview-sub]').textContent='Choose a tag from the registry to preview.';qs('[data-preview-linked]').textContent='-';qs('[data-preview-branch]').textContent='-';qs('[data-preview-warehouse]').textContent='-';qs('[data-preview-stock]').textContent='0';return;}qs('[data-preview-type]').textContent=row.tag_type||'RFID';qs('[data-preview-status]').textContent=row.status||'active';qs('[data-preview-status]').className='rf-pill '+statusClass(row.status);qs('[data-preview-code]').textContent=row.rfid_value||'-';qs('[data-preview-sub]').textContent=row.display_name||'-';qs('[data-preview-linked]').textContent=row.item_name||row.batch_no||row.serial_no||row.warehouse_name||row.location_name||'-';qs('[data-preview-branch]').textContent=row.branch_scope||'-';qs('[data-preview-warehouse]').textContent=row.warehouse_name||'-';qs('[data-preview-stock]').textContent=num(row.linked_stock_qty);qsa('.rf-row').forEach(function(el){el.classList.toggle('active',String(el.getAttribute('data-id'))===String(row.id));});}
      function load(){return api(ctx(listUrl,state.filters)).then(function(j){var d=j.data||{};state.dropdowns=d.dropdowns||state.dropdowns;state.rows=Array.isArray(d.rows)?d.rows:[];fillDropdowns();updateKpis(d.summary||{});renderList();if(window.lucide&&window.lucide.createIcons)window.lucide.createIcons();}).catch(function(e){toast(e.message||'Unable to load RFID tags.','bad');});}
      function typeVisibility(){var t=qs('[data-form-type]').value;qsa('[data-wrap-item],[data-wrap-batch],[data-wrap-serial],[data-wrap-warehouse],[data-wrap-location]').forEach(function(w){w.style.display='none';});if(t==='item')qs('[data-wrap-item]').style.display='flex';if(t==='batch'){qs('[data-wrap-item]').style.display='flex';qs('[data-wrap-batch]').style.display='flex';}if(t==='serial'){qs('[data-wrap-item]').style.display='flex';qs('[data-wrap-batch]').style.display='flex';qs('[data-wrap-serial]').style.display='flex';qs('[data-wrap-warehouse]').style.display='flex';qs('[data-wrap-location]').style.display='flex';}if(t==='warehouse')qs('[data-wrap-warehouse]').style.display='flex';if(t==='location'){qs('[data-wrap-warehouse]').style.display='flex';qs('[data-wrap-location]').style.display='flex';}}
      function openModal(row){row=row||null;qs('[data-modal-title]').textContent=row?'Edit RFID tag':'New RFID tag';qs('[data-form-id]').value=row?row.id:'';qs('[data-form-type]').value=row?row.tag_type:'item';qs('[data-form-status]').value=row?row.status:'active';qs('[data-form-value]').value=row?row.rfid_value:'';qs('[data-form-item]').value=row&&row.item_id?row.item_id:'0';qs('[data-form-batch]').value=row&&row.batch_id?row.batch_id:'0';qs('[data-form-serial]').value=row&&row.serial_id?row.serial_id:'0';qs('[data-form-warehouse]').value=row&&row.warehouse_id?row.warehouse_id:'0';fillLocations(row&&row.location_id?row.location_id:'0');typeVisibility();qs('[data-modal]').classList.add('show');if(window.lucide&&window.lucide.createIcons)window.lucide.createIcons();}
      function closeModal(){qs('[data-modal]').classList.remove('show');}
      function payload(){return {id:qs('[data-form-id]').value||0,tag_type:qs('[data-form-type]').value,status:qs('[data-form-status]').value,rfid_value:qs('[data-form-value]').value,item_id:qs('[data-form-item]').value,batch_id:qs('[data-form-batch]').value,serial_id:qs('[data-form-serial]').value,warehouse_id:qs('[data-form-warehouse]').value,location_id:qs('[data-form-location]').value};}
      function save(){api(ctx(saveUrl),{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},body:JSON.stringify(payload())}).then(function(j){toast(j.message||'RFID tag saved.','ok');closeModal();return load();}).catch(function(e){toast(e.message||'Unable to save RFID tag.','bad');});}
      function toggle(row){if(!row)return;var next=row.status==='archived'?'active':'archived';api(ctx(toggleUrl),{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},body:JSON.stringify({id:row.id,status:next})}).then(function(j){toast(j.message||'RFID status updated.','ok');return load();}).catch(function(e){toast(e.message||'Unable to update status.','bad');});}
      function exportCsv(){var lines=[['RFID','Type','Target','Item','Batch','Serial','Warehouse','Location','Status','Branch Scope']];state.rows.forEach(function(r){lines.push([r.rfid_value,r.tag_type,r.display_name,r.item_name,r.batch_no,r.serial_no,r.warehouse_name,r.location_name,r.status,r.branch_scope]);});var csv=lines.map(function(row){return row.map(function(c){return '"'+String(c==null?'':c).replace(/"/g,'""')+'"';}).join(',');}).join('\n');var a=document.createElement('a');a.href=URL.createObjectURL(new Blob([csv],{type:'text/csv'}));a.download='rfid-tags.csv';a.click();URL.revokeObjectURL(a.href);}
      root.addEventListener('change',function(e){var t=e.target;if(t.matches('[data-filter-branch]')){state.filters.stock_branch_id=t.value||'0';load();}if(t.matches('[data-filter-type]')){state.filters.type=t.value||'all';load();}if(t.matches('[data-filter-warehouse]')){state.filters.warehouse_id=t.value||'0';load();}if(t.matches('[data-filter-status]')){state.filters.status=t.value||'all';load();}if(t.matches('[data-form-type]'))typeVisibility();if(t.matches('[data-form-warehouse]'))fillLocations();});
      root.addEventListener('input',function(e){if(e.target.matches('[data-search]')){state.filters.search=e.target.value||'';clearTimeout(root._rfSearch);root._rfSearch=setTimeout(load,250);}});
      root.addEventListener('click',function(e){var btn=e.target.closest('button'), rowEl=e.target.closest('.rf-row');if(rowEl&&!btn){var row=state.rows.find(function(r){return String(r.id)===String(rowEl.getAttribute('data-id'));});selectRow(row);return;}if(!btn)return;if(btn.matches('[data-refresh]'))load();if(btn.matches('[data-export]'))exportCsv();if(btn.matches('[data-open-create]'))openModal(null);if(btn.matches('[data-close-modal]'))closeModal();if(btn.matches('[data-save]'))save();if(btn.matches('[data-preview-edit]'))openModal(state.selected);if(btn.matches('[data-preview-toggle]'))toggle(state.selected);if(btn.hasAttribute('data-edit')){var r=state.rows.find(function(x){return String(x.id)===String(btn.getAttribute('data-edit'));});openModal(r);}if(btn.hasAttribute('data-toggle')){var tr=state.rows.find(function(x){return String(x.id)===String(btn.getAttribute('data-toggle'));});toggle(tr);}});
      load();
    })();
  </script>
</section>
