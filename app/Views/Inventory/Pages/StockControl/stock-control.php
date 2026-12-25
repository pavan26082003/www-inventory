<?php
/** Stock Control overview. PHP 7.4 compatible. */
$ctx = isset($inventory_context) && is_array($inventory_context) ? $inventory_context : array();
$apiBase = rtrim(site_url('api/v1/inventory/stock-control'), '/');
$query = http_build_query(array(
    'user_id' => (int) ($ctx['user_id'] ?? 0),
    'brand_id' => \App\Services\ERP\CanonicalBrandId::grantBrandKey($ctx['brand_id'] ?? ''),
    'branch_id' => \App\Services\ERP\FactorBranchId::normalize($ctx['branch_id'] ?? 0),
    'appuser' => (string) ($ctx['email'] ?? ''),
));
?>
<section class="iso-page" id="inventoryStockOverview" data-api-base="<?= esc($apiBase) ?>" data-query="<?= esc($query) ?>">
<style>
    .iso-page, .iso-page * { box-sizing: border-box; }
    .iso-page { display: grid; gap: 14px; min-width: 0; color: var(--inv-text); font-family: inherit; font-size: 13px; }
    .iso-page button, .iso-page select { font-family: inherit; }
    .iso-page button:focus-visible, .iso-page select:focus-visible { outline: 2px solid var(--inv-primary); outline-offset: 2px; }
    .iso-hero, .iso-metric, .iso-panel, .iso-shortcuts button, .iso-alert { background: var(--inv-surface); border: 1px solid var(--inv-border); border-radius: 8px; box-shadow: var(--inv-shadow-sm); }
    .iso-hero { min-height: 106px; padding: 20px 22px; display: flex; align-items: center; justify-content: space-between; gap: 18px; }
    .iso-hero-copy { display: flex; align-items: center; gap: 14px; min-width: 0; }
    .iso-hero-icon, .iso-metric-icon, .iso-shortcut-icon, .iso-panel-icon, .iso-alert-icon { display: inline-flex; align-items: center; justify-content: center; line-height: 0; flex: none; }
    .iso-hero-icon { width: 54px; height: 54px; border-radius: 10px; background: var(--inv-primary-soft); color: var(--inv-primary); }
    .iso-hero-icon svg, .iso-metric-icon svg, .iso-shortcut-icon svg, .iso-panel-icon svg, .iso-alert-icon svg, .iso-btn svg, .iso-shortcuts > button > svg { display: block; }
    .iso-hero-icon svg { width: 26px; height: 26px; }
    .iso-kicker { margin: 0 0 4px; color: var(--inv-muted); font-size: 11px; font-weight: 650; letter-spacing: .08em; text-transform: uppercase; }
    .iso-hero h1 { margin: 0; font-size: 24px; line-height: 1.15; font-weight: 650; }
    .iso-hero p { margin: 6px 0 0; max-width: 640px; color: var(--inv-muted); font-size: 12.5px; line-height: 1.45; }
    .iso-hero-actions { display: flex; align-items: center; gap: 8px; }
    .iso-select { height: 39px; min-width: 148px; padding: 0 11px; border: 1px solid var(--inv-border); border-radius: 8px; background: var(--inv-surface); color: var(--inv-text); font-size: 12px; }
    .iso-btn { min-height: 39px; padding: 0 13px; border: 1px solid var(--inv-border); border-radius: 8px; background: var(--inv-surface); color: var(--inv-text); font-size: 12px; font-weight: 650; display: inline-flex; align-items: center; justify-content: center; gap: 7px; cursor: pointer; }
    .iso-btn:hover { border-color: var(--inv-primary); color: var(--inv-primary); }
    .iso-btn svg { width: 15px; height: 15px; }
    .iso-metrics { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
    .iso-metric { min-height: 92px; padding: 14px 16px; display: grid; grid-template-columns: 42px minmax(0, 1fr) auto; gap: 12px; align-items: center; }
    .iso-metric-icon { width: 42px; height: 42px; border-radius: 10px; }
    .iso-metric-icon svg { width: 20px; height: 20px; }
    .iso-metric-icon.purple, .iso-shortcut-icon.purple, .iso-panel-icon.purple { background: var(--inv-primary-soft); color: var(--inv-primary); }
    .iso-metric-icon.green, .iso-shortcut-icon.green, .iso-panel-icon.green, .iso-alert-icon.green { background: var(--inv-emerald-soft); color: var(--inv-emerald); }
    .iso-metric-icon.amber, .iso-shortcut-icon.amber, .iso-panel-icon.amber, .iso-alert-icon.amber { background: var(--inv-amber-soft); color: var(--inv-amber); }
    .iso-metric-icon.red, .iso-shortcut-icon.red, .iso-alert-icon.red { background: var(--inv-red-soft); color: var(--inv-red); }
    .iso-metric-icon.blue, .iso-shortcut-icon.blue { background: var(--inv-blue-soft); color: var(--inv-blue); }
    .iso-metric > div > span { display: block; color: var(--inv-muted); font-size: 12px; font-weight: 500; }
    .iso-metric strong { display: block; margin-top: 3px; font-size: 24px; line-height: 1; font-weight: 650; }
    .iso-metric small { display: block; margin-top: 5px; color: var(--inv-muted); font-size: 11px; }
    .iso-metric small.up { color: var(--inv-emerald); }
    .iso-metric small.down { color: var(--inv-red); }
    .iso-bars { height: 38px; display: flex; align-items: flex-end; gap: 3px; }
    .iso-bars i { display: block; width: 5px; border-radius: 4px; background: currentColor; }
    .iso-bars i:nth-child(1) { height: 12px; } .iso-bars i:nth-child(2) { height: 20px; } .iso-bars i:nth-child(3) { height: 28px; } .iso-bars i:nth-child(4) { height: 36px; } .iso-bars i:nth-child(5) { height: 25px; }
    .iso-bars.purple { color: var(--inv-primary); } .iso-bars.green { color: var(--inv-emerald); } .iso-bars.amber { color: var(--inv-amber); } .iso-bars.red { color: var(--inv-red); }
    .iso-insights { display: grid; grid-template-columns: minmax(240px, .8fr) minmax(0, 1.4fr) minmax(240px, .85fr); gap: 12px; }
    .iso-panel { overflow: hidden; }
    .iso-panel-head { min-height: 68px; padding: 14px 16px; border-bottom: 1px solid var(--inv-border); display: flex; align-items: center; justify-content: space-between; gap: 12px; }
    .iso-panel-head h2 { display: flex; align-items: center; gap: 8px; margin: 0; font-size: 16px; font-weight: 650; }
    .iso-panel-icon { width: 28px; height: 28px; border-radius: 8px; }
    .iso-panel-icon svg { width: 15px; height: 15px; }
    .iso-panel-head p { margin: 4px 0 0; color: var(--inv-muted); font-size: 12px; }
    .iso-health { display: grid; grid-template-columns: 148px minmax(0, 1fr); gap: 8px; align-items: center; padding: 16px; }
    .iso-donut { width: 132px; height: 132px; margin: 0 auto; }
    .iso-legend { display: grid; gap: 8px; }
    .iso-legend div { display: flex; align-items: center; justify-content: space-between; gap: 8px; font-size: 12px; }
    .iso-legend span { display: inline-flex; align-items: center; gap: 7px; color: var(--inv-muted); }
    .iso-dot { width: 8px; height: 8px; border-radius: 99px; background: currentColor; }
    .iso-legend strong { font-size: 12px; }
    .iso-chart { height: 210px; padding: 12px 14px 8px; }
    .iso-chart svg { width: 100%; height: 180px; display: block; }
    .iso-chart-empty { height: 180px; display: grid; place-items: center; color: var(--inv-muted); font-size: 12px; }
    .iso-alerts { display: grid; gap: 10px; padding: 14px; }
    .iso-alert { display: flex; align-items: center; gap: 10px; width: 100%; padding: 12px; text-align: left; color: var(--inv-text); cursor: pointer; box-shadow: none; }
    .iso-alert:hover { border-color: var(--inv-primary); }
    .iso-alert-icon { width: 36px; height: 36px; border-radius: 8px; }
    .iso-alert-icon svg { width: 16px; height: 16px; }
    .iso-alert strong { display: block; font-size: 13px; font-weight: 650; }
    .iso-alert small { display: block; margin-top: 3px; color: var(--inv-muted); font-size: 11px; }
    .iso-alert b { margin-left: auto; font-size: 18px; }
    .iso-shortcuts { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
    .iso-shortcuts button { min-height: 72px; padding: 12px 14px; display: grid; grid-template-columns: 38px minmax(0, 1fr) 16px; align-items: center; gap: 10px; text-align: left; color: var(--inv-text); font: inherit; cursor: pointer; }
    .iso-shortcuts button:hover { border-color: var(--inv-primary); }
    .iso-shortcut-icon { width: 36px; height: 36px; border-radius: 8px; }
    .iso-shortcut-icon svg { width: 17px; height: 17px; }
    .iso-shortcuts strong { display: block; font-size: 13px; font-weight: 650; }
    .iso-shortcuts small { display: block; margin-top: 3px; color: var(--inv-muted); font-size: 11px; line-height: 1.35; }
    .iso-shortcuts > button > svg { width: 14px; height: 14px; color: var(--inv-muted); }
    .iso-table-wrap { overflow: auto; }
    .iso-table { width: 100%; min-width: 860px; border-collapse: collapse; }
    .iso-table th, .iso-table td { padding: 11px 14px; border-bottom: 1px solid var(--inv-border); text-align: left; vertical-align: middle; font-size: 12px; }
    .iso-table th { background: var(--inv-surface-soft); color: var(--inv-muted); font-size: 10.5px; font-weight: 650; letter-spacing: .04em; text-transform: uppercase; }
    .iso-table tbody tr:hover { background: var(--inv-primary-soft); }
    .iso-sub { display: block; margin-top: 3px; color: var(--inv-muted); font-size: 11px; }
    .iso-pill { display: inline-flex; align-items: center; min-height: 24px; padding: 3px 8px; border-radius: 5px; background: var(--inv-slate-soft); color: var(--inv-text); font-size: 11px; font-weight: 650; }
    .iso-pill.in { background: var(--inv-emerald-soft); color: var(--inv-emerald); }
    .iso-pill.out { background: var(--inv-red-soft); color: var(--inv-red); }
    .iso-in { color: var(--inv-emerald); font-weight: 650; }
    .iso-out { color: var(--inv-red); font-weight: 650; }
    .iso-empty { padding: 28px; text-align: center; color: var(--inv-muted); font-size: 12px; }
    .iso-empty.error { color: var(--inv-red); }
    @media (max-width: 1100px) {
        .iso-metrics, .iso-shortcuts { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .iso-insights { grid-template-columns: 1fr; }
    }
    @media (max-width: 700px) {
        .iso-hero, .iso-panel-head { align-items: stretch; flex-direction: column; }
        .iso-metrics, .iso-shortcuts, .iso-health { grid-template-columns: 1fr; }
    }
</style>

<header class="iso-hero">
    <div class="iso-hero-copy">
        <span class="iso-hero-icon"><i data-lucide="activity"></i></span>
        <div>
            <div class="iso-kicker">Inventory / Stock Control</div>
            <h1>Stock Overview</h1>
            <p>Real-time stock position, inventory health, and recent movement activity across your warehouses.</p>
        </div>
    </div>
    <div class="iso-hero-actions">
        <select class="iso-select" data-range aria-label="Trend range">
            <option value="7">Last 7 Days</option>
            <option value="30" selected>Last 30 Days</option>
            <option value="90">Last 90 Days</option>
        </select>
        <button type="button" class="iso-btn" data-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
    </div>
</header>

<div class="iso-metrics" data-metrics></div>

<div class="iso-insights">
    <article class="iso-panel">
        <div class="iso-panel-head"><div><h2><span class="iso-panel-icon purple"><i data-lucide="pie-chart"></i></span> Stock Health</h2><p>Overall inventory status based on current stock levels.</p></div></div>
        <div class="iso-health" data-health></div>
    </article>
    <article class="iso-panel">
        <div class="iso-panel-head"><div><h2><span class="iso-panel-icon green"><i data-lucide="chart-line"></i></span> Inventory Trend</h2><p data-trend-note>Total on-hand stock over time.</p></div></div>
        <div class="iso-chart" data-chart></div>
    </article>
    <article class="iso-panel">
        <div class="iso-panel-head"><div><h2><span class="iso-panel-icon amber"><i data-lucide="bell"></i></span> Inventory Alerts</h2><p>Items that need your attention.</p></div></div>
        <div class="iso-alerts" data-alerts></div>
    </article>
</div>

<div class="iso-shortcuts">
    <button type="button" data-page-target="stock-in"><span class="iso-shortcut-icon green"><i data-lucide="arrow-down-to-line"></i></span><span><strong>Stock In</strong><small>Add stock to inventory.</small></span><i data-lucide="arrow-up-right"></i></button>
    <button type="button" data-page-target="stock-out"><span class="iso-shortcut-icon purple"><i data-lucide="arrow-up-from-line"></i></span><span><strong>Stock Out</strong><small>Issue or dispatch stock.</small></span><i data-lucide="arrow-up-right"></i></button>
    <button type="button" data-page-target="warehouse-stock"><span class="iso-shortcut-icon blue"><i data-lucide="boxes"></i></span><span><strong>Current Stock</strong><small>View stock by location.</small></span><i data-lucide="arrow-up-right"></i></button>
    <button type="button" data-page-target="stock-ledger"><span class="iso-shortcut-icon amber"><i data-lucide="book-open"></i></span><span><strong>Stock Ledger</strong><small>See all stock movements.</small></span><i data-lucide="arrow-up-right"></i></button>
</div>

<section class="iso-panel">
    <div class="iso-panel-head">
        <div><h2><span class="iso-panel-icon purple"><i data-lucide="history"></i></span> Recent Stock Activity</h2><p>Latest stock in and stock out transactions across all warehouses.</p></div>
        <button type="button" class="iso-btn" data-page-target="stock-ledger">View Ledger</button>
    </div>
    <div class="iso-table-wrap">
        <table class="iso-table">
            <thead><tr><th>Date &amp; Time</th><th>Reference</th><th>Movement</th><th>Item</th><th>Warehouse / Location</th><th>Qty In</th><th>Qty Out</th><th>User</th></tr></thead>
            <tbody data-movements><tr><td colspan="8"><div class="iso-empty">Loading recent movements…</div></td></tr></tbody>
        </table>
    </div>
</section>
</section>
<script>
(function(){
    'use strict';
    var root=document.getElementById('inventoryStockOverview');
    if(!root||root.dataset.ready==='1'){return;}
    root.dataset.ready='1';
    var base=root.dataset.apiBase||'',query=root.dataset.query||'',summary={},movements=[];
    function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
    function fmt(v){return Number(v||0).toLocaleString(undefined,{maximumFractionDigits:2});}
    function icons(){if(window.lucide&&window.lucide.createIcons){window.lucide.createIcons();}}
    function url(endpoint){return base+'/'+endpoint+(query?'?'+query:'');}
    function json(endpoint){return fetch(url(endpoint),{credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}}).then(function(r){return r.json().then(function(b){if(!r.ok||b.success===false){throw new Error(b.message||'Unable to load Stock Control');}return b.data!==undefined?b.data:b;});});}
    function navigate(page){var target=document.querySelector('[data-page="'+page+'"]');if(window.InventoryNavigate){window.InventoryNavigate(page,target?(target.getAttribute('data-title')||'Inventory'):'Inventory',target?(target.getAttribute('data-subtitle')||'Inventory'):'Inventory');return;}if(target){target.click();}}
    function days(){return Number((root.querySelector('[data-range]')||{}).value||30);}
    function dayKey(date){function p(n){return (n<10?'0':'')+n;}return date.getFullYear()+'-'+p(date.getMonth()+1)+'-'+p(date.getDate());}
    function parseDay(value){var p=String(value||'').slice(0,10).split('-');return new Date(Number(p[0]),Number(p[1])-1,Number(p[2]));}
    function windowNet(list,start,end){var net=0;list.forEach(function(row){var day=parseDay(row.date);if(day>=start&&day<=end){net+=Number(row.quantity_in||0)-Number(row.quantity_out||0);}});return net;}
    function changeText(now,net){var then=now-net;if(!then&&!net){return {cls:'',text:'No change in this period'};}var pct=then===0?(net>0?100:0):(net/Math.abs(then))*100;var up=pct>=0;return {cls:up?'up':'down',text:(up?'+':'')+pct.toFixed(1)+'% vs previous period'};}
    function metric(label,value,note,cls,icon,tone){return '<article class="iso-metric"><span class="iso-metric-icon '+tone+'"><i data-lucide="'+icon+'"></i></span><div><span>'+esc(label)+'</span><strong>'+esc(value)+'</strong><small class="'+cls+'">'+esc(note)+'</small></div><span class="iso-bars '+tone+'"><i></i><i></i><i></i><i></i><i></i></span></article>';}
    function renderMetrics(){
        var range=days(),end=new Date(),start=new Date();start.setDate(end.getDate()-range+1);
        var prevStart=new Date(start);prevStart.setDate(start.getDate()-range);
        var trend=summary.trend||[];
        var net=windowNet(trend,start,end);
        var prev=windowNet(trend,prevStart,new Date(start.getTime()-86400000));
        var onHand=Number(summary.total_on_hand||0);
        var delta=changeText(onHand,net);
        var items=Number(summary.items_in_stock||0),low=Number(summary.low_item_count||0),out=Number(summary.out_of_stock_count||0);
        root.querySelector('[data-metrics]').innerHTML=metric('Total Stock (On Hand)',fmt(onHand),delta.text,delta.cls,'package','purple')+metric('Items in Stock',fmt(items),'Current position','','boxes','green')+metric('Low Stock Items',fmt(low),low?'At or below reorder':'None right now',low?'down':'','alert-triangle','amber')+metric('Out of Stock Items',fmt(out),out?'No available quantity':'None right now',out?'down':'','package-x','red');
        root.querySelector('[data-metrics]').innerHTML+=metric('Available stock',fmt(summary.total_available||0),'Pickable stock','','package-check','green')+metric('Quarantine',fmt(summary.quarantine_qty||0),'Restricted','','package-x','red')+metric('Under repair',fmt(summary.repair_qty||0),'Restricted','','wrench','purple')+metric('Awaiting QC',fmt(summary.qc_qty||0),'Restricted','','shield-check','amber');
        renderHealth(items,low,out);renderChart(onHand,trend,start,end);renderAlerts(low,out);
        var note=root.querySelector('[data-trend-note]');if(note){note.textContent='Total on-hand stock over the last '+range+' days.';}
    }
    function renderHealth(items,low,out){
        var healthy=Number(summary.healthy_count||0),total=healthy+low+out||0,circ=2*Math.PI*46;
        function arc(value,color,offset){var len=total?circ*(value/total):0;return '<circle cx="60" cy="60" r="46" fill="none" stroke="'+color+'" stroke-width="12" stroke-dasharray="'+len+' '+(circ-len)+'" stroke-dashoffset="'+offset+'" transform="rotate(-90 60 60)"></circle>';}
        var svg='<svg class="iso-donut" viewBox="0 0 120 120"><circle cx="60" cy="60" r="46" fill="none" stroke="var(--inv-border)" stroke-width="12"></circle>'+(total?arc(healthy,'var(--inv-emerald)',0)+arc(low,'var(--inv-amber)',-(total?circ*(healthy/total):0))+arc(out,'var(--inv-red)',-(total?circ*((healthy+low)/total):0)):'')+'<text x="60" y="56" text-anchor="middle" font-size="20" font-weight="650" fill="currentColor">'+total+'</text><text x="60" y="74" text-anchor="middle" font-size="9" fill="var(--inv-muted)">Total Items</text></svg>';
        function row(color,label,value){var pct=total?Math.round((value/total)*100):0;return '<div><span><i class="iso-dot" style="color:'+color+'"></i>'+esc(label)+'</span><strong>'+value+' · '+pct+'%</strong></div>';}
        root.querySelector('[data-health]').innerHTML=svg+'<div class="iso-legend">'+row('var(--inv-emerald)','Healthy Stock',healthy)+row('var(--inv-amber)','Low Stock',low)+row('var(--inv-red)','Out of Stock',out)+'</div>';
    }
    function renderChart(onHand,trend,start,end){
        var host=root.querySelector('[data-chart]'),map={},cursor=new Date(start),points=[],running=onHand-windowNet(trend,start,end);
        trend.forEach(function(row){map[String(row.date).slice(0,10)]=Number(row.quantity_in||0)-Number(row.quantity_out||0);});
        while(cursor<=end){running+=map[dayKey(cursor)]||0;points.push(running);cursor.setDate(cursor.getDate()+1);}
        if(!points.length){host.innerHTML='<div class="iso-chart-empty">No movement in this period.</div>';return;}
        var min=Math.min.apply(null,points),max=Math.max.apply(null,points),span=(max-min)||1,w=640,h=170,step=points.length>1?w/(points.length-1):w;
        var coords=points.map(function(v,i){return (i*step).toFixed(1)+','+(h-16-((v-min)/span)*(h-32)).toFixed(1);});
        host.innerHTML='<svg viewBox="0 0 '+w+' '+h+'" preserveAspectRatio="none"><polyline fill="none" stroke="var(--inv-primary)" stroke-width="3" stroke-linejoin="round" stroke-linecap="round" points="'+coords.join(' ')+'"></polyline></svg>';
    }
    function renderAlerts(low,out){
        root.querySelector('[data-alerts]').innerHTML='<button type="button" class="iso-alert" data-page-target="warehouse-stock"><span class="iso-alert-icon amber"><i data-lucide="alert-triangle"></i></span><span><strong>Low Stock Items</strong><small>Items below reorder level.</small></span><b>'+low+'</b></button><button type="button" class="iso-alert" data-page-target="warehouse-stock"><span class="iso-alert-icon red"><i data-lucide="package-x"></i></span><span><strong>Out of Stock Items</strong><small>Items with zero available stock.</small></span><b>'+out+'</b></button>';
    }
    function renderMovements(){
        var body=root.querySelector('[data-movements]'),rows=movements.slice(0,8);
        if(!rows.length){body.innerHTML='<tr><td colspan="8"><div class="iso-empty">No stock movements recorded yet.</div></td></tr>';return;}
        body.innerHTML=rows.map(function(r){
            var inn=Number(r.quantity_in||0),out=Number(r.quantity_out||0),kind=out>inn?'out':'in';
            return '<tr><td>'+esc(r.movement_date||'')+'</td><td><strong>'+esc(r.voucher_no||'—')+'</strong></td><td><span class="iso-pill '+kind+'">'+esc(r.movement_type_label||'Movement')+'</span></td><td><strong>'+esc(r.item_name||'')+'</strong><span class="iso-sub">'+esc(r.item_code||r.sku||'')+'</span></td><td>'+esc(r.warehouse_name||'—')+'<span class="iso-sub">'+esc(r.location_name||r.location_code||'')+'</span></td><td class="iso-in">'+(inn>0?'+'+fmt(inn):'—')+'</td><td class="iso-out">'+(out>0?'-'+fmt(out):'—')+'</td><td>'+esc(r.user_label||'System')+'</td></tr>';
        }).join('');
    }
    function paint(){renderMetrics();renderMovements();icons();}
    function load(){Promise.all([json('summary'),json('stock-ledger')]).then(function(all){summary=all[0]||{};movements=(all[1]&&all[1].rows)||[];paint();}).catch(function(e){root.querySelector('[data-movements]').innerHTML='<tr><td colspan="8"><div class="iso-empty error">'+esc(e.message)+'</div></td></tr>';});}
    root.addEventListener('click',function(e){var n=e.target.closest('[data-page-target]');if(n){navigate(n.getAttribute('data-page-target'));return;}if(e.target.closest('[data-refresh]')){load();}});
    root.querySelector('[data-range]').addEventListener('change',function(){if(summary.total_on_hand!==undefined){paint();}});
    load();icons();
})();
</script>
