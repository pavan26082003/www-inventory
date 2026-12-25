<?php
$listUrl = site_url('api/v1/inventory/planning/no-movement');
?>
<section class="snm-page" id="inventoryNoMovement" data-list-url="<?= esc($listUrl) ?>">
<style>
#inventoryNoMovement{display:grid;gap:14px;font-family:var(--inv-font,Outfit,sans-serif);color:var(--inv-text);min-width:0}
#inventoryNoMovement *{box-sizing:border-box}
#inventoryNoMovement .snm-hero,#inventoryNoMovement .snm-panel,#inventoryNoMovement .snm-tabs,#inventoryNoMovement .snm-metric,#inventoryNoMovement .snm-shortcuts button{background:var(--inv-surface);border:1px solid var(--inv-border);border-radius:8px}
#inventoryNoMovement .snm-hero{min-height:106px;padding:20px 22px;display:flex;align-items:center;justify-content:space-between;gap:18px}
#inventoryNoMovement .snm-hero-copy{display:flex;align-items:center;gap:14px;min-width:0}
#inventoryNoMovement .snm-hero-icon{width:54px;height:54px;flex:0 0 54px;border-radius:10px;display:inline-flex;align-items:center;justify-content:center;line-height:0;background:var(--inv-primary-soft);color:var(--inv-primary)}
#inventoryNoMovement .snm-hero-icon svg{width:26px;height:26px;display:block}
#inventoryNoMovement .snm-kicker{font-size:11px;font-weight:700;letter-spacing:.08em;color:var(--inv-muted);text-transform:uppercase;margin-bottom:4px}
#inventoryNoMovement .snm-hero h1{margin:0;font-size:24px;line-height:1.1;font-weight:650}
#inventoryNoMovement .snm-hero p{margin:6px 0 0;color:var(--inv-muted);font-size:12.5px}
#inventoryNoMovement .snm-hero-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
#inventoryNoMovement .snm-btn{min-height:39px;padding:0 13px;border:1px solid var(--inv-border);border-radius:8px;background:var(--inv-surface);color:var(--inv-text);font:inherit;font-size:12px;font-weight:650;display:inline-flex;align-items:center;justify-content:center;gap:7px;cursor:pointer}
#inventoryNoMovement .snm-btn:hover{border-color:var(--inv-primary);color:var(--inv-primary)}
#inventoryNoMovement .snm-btn.primary{background:var(--inv-primary);border-color:var(--inv-primary);color:#fff}
#inventoryNoMovement .snm-btn.primary svg{color:#fff}
#inventoryNoMovement .snm-btn svg{width:15px;height:15px;display:block}
#inventoryNoMovement .snm-metrics{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
#inventoryNoMovement .snm-metric{min-height:83px;padding:14px 16px;display:grid;grid-template-columns:42px minmax(0,1fr) auto;gap:12px;align-items:center}
#inventoryNoMovement .snm-metric-icon{width:42px;height:42px;border-radius:10px;display:inline-flex;align-items:center;justify-content:center;line-height:0}
#inventoryNoMovement .snm-metric-icon svg{width:20px;height:20px;display:block}
#inventoryNoMovement .snm-metric-icon.blue{background:var(--inv-blue-soft);color:var(--inv-blue)}
#inventoryNoMovement .snm-metric-icon.violet{background:var(--inv-violet-soft,var(--inv-primary-soft));color:var(--inv-violet,#8853db)}
#inventoryNoMovement .snm-metric-icon.amber{background:var(--inv-amber-soft);color:var(--inv-amber)}
#inventoryNoMovement .snm-metric-icon.red{background:var(--inv-red-soft);color:var(--inv-red)}
#inventoryNoMovement .snm-metric>div>span{display:block;color:var(--inv-muted);font-size:11px;font-weight:600}
#inventoryNoMovement .snm-metric strong{display:block;font-size:24px;line-height:1;margin-top:3px;font-weight:650}
#inventoryNoMovement .snm-metric small{display:block;color:var(--inv-muted);font-size:10px;margin-top:4px}
#inventoryNoMovement .snm-mini-bars{height:38px;display:flex;align-items:flex-end;gap:3px}
#inventoryNoMovement .snm-mini-bars i{display:block;width:5px;border-radius:4px;background:currentColor}
#inventoryNoMovement .snm-mini-bars i:nth-child(1){height:12px}
#inventoryNoMovement .snm-mini-bars i:nth-child(2){height:20px}
#inventoryNoMovement .snm-mini-bars i:nth-child(3){height:28px}
#inventoryNoMovement .snm-mini-bars i:nth-child(4){height:36px}
#inventoryNoMovement .snm-mini-bars i:nth-child(5){height:25px}
#inventoryNoMovement .snm-mini-bars.blue{color:var(--inv-blue)}
#inventoryNoMovement .snm-mini-bars.violet{color:var(--inv-violet,#8853db)}
#inventoryNoMovement .snm-mini-bars.amber{color:var(--inv-amber)}
#inventoryNoMovement .snm-mini-bars.red{color:var(--inv-red)}
#inventoryNoMovement .snm-shortcuts{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
#inventoryNoMovement .snm-shortcuts button{min-height:68px;padding:12px 14px;display:grid;grid-template-columns:36px minmax(0,1fr) 16px;align-items:center;gap:10px;text-align:left;color:var(--inv-text);font:inherit;cursor:pointer}
#inventoryNoMovement .snm-shortcuts button:hover,#inventoryNoMovement .snm-shortcuts button.is-active{border-color:var(--inv-primary);box-shadow:var(--inv-shadow-sm)}
#inventoryNoMovement .snm-shortcut-icon{width:36px;height:36px;border-radius:10px;display:inline-flex;align-items:center;justify-content:center;line-height:0}
#inventoryNoMovement .snm-shortcut-icon svg{width:17px;height:17px;display:block}
#inventoryNoMovement .snm-shortcut-icon.blue{background:var(--inv-blue-soft);color:var(--inv-blue)}
#inventoryNoMovement .snm-shortcut-icon.violet{background:var(--inv-violet-soft,var(--inv-primary-soft));color:var(--inv-violet,#8853db)}
#inventoryNoMovement .snm-shortcut-icon.amber{background:var(--inv-amber-soft);color:var(--inv-amber)}
#inventoryNoMovement .snm-shortcut-icon.red{background:var(--inv-red-soft);color:var(--inv-red)}
#inventoryNoMovement .snm-shortcuts strong{display:block;font-size:12px;font-weight:650}
#inventoryNoMovement .snm-shortcuts small{display:block;margin-top:3px;color:var(--inv-muted);font-size:10px;line-height:1.35}
#inventoryNoMovement .snm-shortcuts>button>svg{width:14px;height:14px;color:var(--inv-muted)}
#inventoryNoMovement .snm-tabs{min-height:49px;padding:5px 7px;display:flex;align-items:center;gap:5px;overflow:auto}
#inventoryNoMovement .snm-tabs button{height:38px;border:0;border-radius:7px;padding:0 15px;background:transparent;color:var(--inv-muted);font:inherit;font-size:12px;font-weight:650;display:inline-flex;align-items:center;gap:7px;cursor:pointer}
#inventoryNoMovement .snm-tabs button svg{width:16px;height:16px;display:block}
#inventoryNoMovement .snm-tabs button.is-active{background:var(--inv-primary,#5367ef)!important;color:#fff!important}
#inventoryNoMovement .snm-tabs button.is-active svg{color:#fff!important}
#inventoryNoMovement .snm-panel{display:none;overflow:hidden}
#inventoryNoMovement .snm-panel.is-active{display:block}
#inventoryNoMovement .snm-panel-head{min-height:76px;padding:15px 18px;border-bottom:1px solid var(--inv-border);display:flex;align-items:center;justify-content:space-between;gap:15px}
#inventoryNoMovement .snm-panel-head h2{margin:0;font-size:20px;font-weight:650}
#inventoryNoMovement .snm-panel-head p{margin:5px 0 0;color:var(--inv-muted);font-size:11.5px}
#inventoryNoMovement .snm-count{display:inline-flex;align-items:center;min-height:28px;padding:0 9px;border-radius:7px;background:var(--inv-amber-soft);color:var(--inv-amber);font-size:10.5px;font-weight:700}
#inventoryNoMovement .snm-toolbar{padding:10px 16px;display:grid;grid-template-columns:minmax(220px,1fr) 180px 150px 160px auto;gap:8px;border-bottom:1px solid var(--inv-border)}
#inventoryNoMovement .snm-search{position:relative}
#inventoryNoMovement .snm-search svg{position:absolute;left:12px;top:12px;width:15px;height:15px;color:var(--inv-muted)}
#inventoryNoMovement .snm-toolbar select,#inventoryNoMovement .snm-toolbar input{height:39px;width:100%;border:1px solid var(--inv-border);border-radius:8px;background:var(--inv-surface);color:var(--inv-text);font:inherit;font-size:12px;padding:0 11px;outline:none}
#inventoryNoMovement .snm-search input{padding-left:35px}
#inventoryNoMovement .snm-toolbar select:focus,#inventoryNoMovement .snm-toolbar input:focus{border-color:var(--inv-primary);box-shadow:0 0 0 2px var(--inv-primary-soft)}
#inventoryNoMovement .snm-table-wrap{overflow:auto}
#inventoryNoMovement .snm-table{width:100%;border-collapse:collapse;min-width:980px}
#inventoryNoMovement .snm-table th,#inventoryNoMovement .snm-table td{padding:11px 14px;border-bottom:1px solid var(--inv-border);text-align:left;vertical-align:middle;font-size:12px}
#inventoryNoMovement .snm-table th{background:var(--inv-surface-soft);color:var(--inv-muted);font-size:10px;text-transform:uppercase;letter-spacing:.04em}
#inventoryNoMovement .snm-table tbody tr:hover{background:var(--inv-primary-soft)}
#inventoryNoMovement .snm-table .num{text-align:right}
#inventoryNoMovement .snm-item strong{display:block;font-weight:650}
#inventoryNoMovement .snm-item span,#inventoryNoMovement .snm-sub{display:block;margin-top:3px;color:var(--inv-muted);font-size:10.5px}
#inventoryNoMovement .snm-chip{display:inline-flex;align-items:center;min-height:23px;padding:3px 8px;border-radius:6px;font-size:11px;font-weight:650}
#inventoryNoMovement .snm-chip.blue{background:var(--inv-blue-soft);color:var(--inv-blue)}
#inventoryNoMovement .snm-chip.violet{background:var(--inv-violet-soft,var(--inv-primary-soft));color:var(--inv-violet,#8853db)}
#inventoryNoMovement .snm-chip.amber{background:var(--inv-amber-soft);color:var(--inv-amber)}
#inventoryNoMovement .snm-chip.red{background:var(--inv-red-soft);color:var(--inv-red)}
#inventoryNoMovement .snm-chip.slate{background:var(--inv-slate-soft);color:var(--inv-slate)}
#inventoryNoMovement .snm-empty{padding:36px 20px;text-align:center;color:var(--inv-muted);font-size:12px}
#inventoryNoMovement .snm-empty strong{display:block;color:var(--inv-text);font-size:14px;margin-bottom:4px}
#inventoryNoMovement .snm-footer{min-height:48px;padding:8px 14px;display:flex;align-items:center;justify-content:space-between;color:var(--inv-muted);font-size:11px}
#inventoryNoMovement .snm-pager{display:flex;align-items:center;gap:8px}
#inventoryNoMovement .snm-pager button{width:31px;height:31px;border:1px solid var(--inv-border);border-radius:7px;background:var(--inv-surface);color:var(--inv-text);display:inline-flex;align-items:center;justify-content:center;cursor:pointer}
#inventoryNoMovement .snm-pager button:disabled{opacity:.4;cursor:not-allowed}
#inventoryNoMovement .snm-guide{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;padding:16px}
#inventoryNoMovement .snm-guide article{border:1px solid var(--inv-border);border-radius:8px;padding:14px;background:var(--inv-surface)}
#inventoryNoMovement .snm-guide h3{margin:8px 0 6px;font-size:14px}
#inventoryNoMovement .snm-guide p{margin:0;color:var(--inv-muted);font-size:12px;line-height:1.45}
#inventoryNoMovement .snm-drawer-overlay{position:fixed;inset:0;z-index:2400;background:rgba(16,24,40,.46);opacity:0;pointer-events:none}
#inventoryNoMovement .snm-drawer-overlay.open{opacity:1;pointer-events:auto}
#inventoryNoMovement .snm-drawer{position:fixed;top:0;right:0;bottom:0;z-index:2401;width:min(440px,100vw);background:var(--inv-surface);border-left:1px solid var(--inv-border);display:flex;flex-direction:column;transform:translateX(104%);transition:transform .24s ease}
#inventoryNoMovement .snm-drawer-overlay.open .snm-drawer{transform:translateX(0)}
#inventoryNoMovement .snm-drawer-head,#inventoryNoMovement .snm-drawer-foot{padding:14px 16px;border-bottom:1px solid var(--inv-border);display:flex;align-items:center;justify-content:space-between;gap:12px}
#inventoryNoMovement .snm-drawer-foot{border-bottom:0;border-top:1px solid var(--inv-border);justify-content:flex-end}
#inventoryNoMovement .snm-drawer-head h3{margin:0;font-size:16px}
#inventoryNoMovement .snm-drawer-head p{margin:4px 0 0;color:var(--inv-muted);font-size:12px}
#inventoryNoMovement .snm-drawer-body{padding:8px 16px 16px;overflow:auto}
#inventoryNoMovement .snm-kv{display:grid;grid-template-columns:140px minmax(0,1fr);gap:8px;padding:10px 0;border-bottom:1px solid var(--inv-border)}
#inventoryNoMovement .snm-kv span{color:var(--inv-muted);font-size:12px}
#inventoryNoMovement .snm-kv strong{font-size:13px;overflow-wrap:anywhere}
#inventoryNoMovement .snm-toast{position:fixed;right:24px;bottom:24px;z-index:80;max-width:340px;padding:10px 13px;border-radius:8px;background:#111827;color:#fff;font-size:12px;opacity:0;transform:translateY(8px);pointer-events:none}
#inventoryNoMovement .snm-toast.show{opacity:1;transform:none}
@media(max-width:1100px){#inventoryNoMovement .snm-metrics,#inventoryNoMovement .snm-shortcuts,#inventoryNoMovement .snm-guide{grid-template-columns:repeat(2,minmax(0,1fr))}#inventoryNoMovement .snm-toolbar{grid-template-columns:1fr 1fr}}
@media(max-width:700px){#inventoryNoMovement .snm-hero{flex-direction:column;align-items:flex-start}#inventoryNoMovement .snm-metrics,#inventoryNoMovement .snm-shortcuts,#inventoryNoMovement .snm-guide,#inventoryNoMovement .snm-toolbar{grid-template-columns:1fr}}
</style>

    <header class="snm-hero">
        <div class="snm-hero-copy">
            <span class="snm-hero-icon"><i data-lucide="hourglass"></i></span>
            <div>
                <div class="snm-kicker">Inventory / Planning</div>
                <h1>No Movement</h1>
                <p>Stock that still has quantity on hand and has not moved for a long time.</p>
            </div>
        </div>
        <div class="snm-hero-actions">
            <button type="button" class="snm-btn" data-refresh><i data-lucide="refresh-cw"></i> Reload</button>
            <button type="button" class="snm-btn primary" data-export><i data-lucide="download"></i> Export</button>
        </div>
    </header>

    <div class="snm-metrics" aria-label="Idle stock summary">
        <article class="snm-metric"><span class="snm-metric-icon blue"><i data-lucide="package"></i></span><div><span>Idle Items</span><strong data-kpi-idle>0</strong><small>Past the selected window</small></div><span class="snm-mini-bars blue" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span></article>
        <article class="snm-metric"><span class="snm-metric-icon violet"><i data-lucide="timer"></i></span><div><span>Slow</span><strong data-kpi-slow>0</strong><small>90 to 179 days</small></div><span class="snm-mini-bars violet" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span></article>
        <article class="snm-metric"><span class="snm-metric-icon amber"><i data-lucide="archive"></i></span><div><span>Dormant</span><strong data-kpi-dormant>0</strong><small>180 days or more</small></div><span class="snm-mini-bars amber" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span></article>
        <article class="snm-metric"><span class="snm-metric-icon red"><i data-lucide="indian-rupee"></i></span><div><span>Idle Value</span><strong data-kpi-value>₹0</strong><small>On-hand value sitting still</small></div><span class="snm-mini-bars red" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span></article>
    </div>

    <div class="snm-shortcuts">
        <button type="button" data-days="30"><span class="snm-shortcut-icon blue"><i data-lucide="eye"></i></span><span><strong>Watch</strong><small>No movement for 30 days.</small></span><i data-lucide="arrow-up-right"></i></button>
        <button type="button" data-days="90" class="is-active"><span class="snm-shortcut-icon violet"><i data-lucide="timer"></i></span><span><strong>Slow</strong><small>No movement for 90 days.</small></span><i data-lucide="arrow-up-right"></i></button>
        <button type="button" data-days="180"><span class="snm-shortcut-icon amber"><i data-lucide="archive"></i></span><span><strong>Dormant</strong><small>No movement for 180 days.</small></span><i data-lucide="arrow-up-right"></i></button>
        <button type="button" data-days="365"><span class="snm-shortcut-icon red"><i data-lucide="octagon-alert"></i></span><span><strong>No Movement</strong><small>No movement for a year.</small></span><i data-lucide="arrow-up-right"></i></button>
    </div>

    <nav class="snm-tabs" aria-label="No movement sections">
        <button type="button" class="is-active" data-tab="warnings"><i data-lucide="list"></i> Warnings</button>
        <button type="button" data-tab="guide"><i data-lucide="info"></i> How warnings work</button>
    </nav>

    <section class="snm-panel is-active" data-panel="warnings">
        <div class="snm-panel-head">
            <div><h2>Idle stock</h2><p>Quantity on hand with no stock in, stock out, transfer, adjustment, or issue inside the selected window.</p></div>
            <span class="snm-count" data-count>0 warnings</span>
        </div>
        <div class="snm-toolbar">
            <label class="snm-search"><i data-lucide="search"></i><input type="search" data-search placeholder="Search item, code, or warehouse"></label>
            <select data-warehouse><option value="0">All warehouses</option></select>
            <select data-window>
                <option value="30">30 days</option>
                <option value="60">60 days</option>
                <option value="90" selected>90 days</option>
                <option value="180">180 days</option>
                <option value="365">365 days</option>
            </select>
            <select data-band>
                <option value="all">All warnings</option>
                <option value="watch">Watch</option>
                <option value="slow">Slow</option>
                <option value="dormant">Dormant</option>
                <option value="dead">No movement</option>
                <option value="unknown">No recorded movement</option>
            </select>
            <button type="button" class="snm-btn" data-clear><i data-lucide="rotate-ccw"></i> Clear</button>
        </div>
        <div class="snm-table-wrap">
            <table class="snm-table">
                <thead><tr><th>Item</th><th>Warehouse</th><th class="num">On hand</th><th class="num">Value</th><th>Last movement</th><th class="num">Days idle</th><th>Warning</th><th></th></tr></thead>
                <tbody data-body><tr><td colspan="8" class="snm-empty">Loading idle stock…</td></tr></tbody>
            </table>
        </div>
        <footer class="snm-footer"><span data-page-text>Showing 0 warnings</span><div class="snm-pager"><button type="button" data-prev aria-label="Previous"><i data-lucide="chevron-left"></i></button><span data-page-label>1 / 1</span><button type="button" data-next aria-label="Next"><i data-lucide="chevron-right"></i></button></div></footer>
    </section>

    <section class="snm-panel" data-panel="guide">
        <div class="snm-panel-head"><div><h2>Warning bands</h2><p>A row appears only when the item still has quantity on hand in that warehouse.</p></div></div>
        <div class="snm-guide">
            <article><span class="snm-chip blue">Watch</span><h3>30–89 days</h3><p>Stock has gone quiet. Review it before it becomes slow-moving.</p></article>
            <article><span class="snm-chip violet">Slow</span><h3>90–179 days</h3><p>No receipt, issue, transfer, or adjustment for a quarter.</p></article>
            <article><span class="snm-chip amber">Dormant</span><h3>180–364 days</h3><p>Stock has sat for half a year. Check whether it should stay on hand.</p></article>
            <article><span class="snm-chip red">No movement</span><h3>365 days or more</h3><p>Nothing has moved this stock for a year. A blank date means no movement was ever recorded.</p></article>
        </div>
    </section>

    <div class="snm-drawer-overlay" data-drawer>
        <aside class="snm-drawer" role="dialog" aria-label="Idle stock detail">
            <div class="snm-drawer-head"><div><h3 data-drawer-title>Item</h3><p data-drawer-sub>—</p></div><button type="button" class="snm-btn" data-close>Close</button></div>
            <div class="snm-drawer-body" data-drawer-body></div>
            <div class="snm-drawer-foot"><button type="button" class="snm-btn" data-close>Close</button></div>
        </aside>
    </div>
    <div class="snm-toast" data-toast role="status"></div>
</section>
<script>
(function(){
    var root=document.getElementById('inventoryNoMovement');
    if(!root||root.dataset.ready==='1')return;
    root.dataset.ready='1';
    var state={rows:[],warehouses:[],page:1,perPage:12,days:90,band:'all',search:'',warehouse:'0',tab:'warnings'};
    function qs(s){return root.querySelector(s)}
    function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})}
    function num(v){var n=Number(v||0);return isFinite(n)?n:0}
    function qty(v){return num(v).toLocaleString(undefined,{maximumFractionDigits:2})}
    function money(v){return '₹'+num(v).toLocaleString(undefined,{maximumFractionDigits:0})}
    function icon(){if(window.lucide&&window.lucide.createIcons)window.lucide.createIcons()}
    function toast(msg){var el=qs('[data-toast]');if(!el)return;el.textContent=msg;el.classList.add('show');clearTimeout(toast.t);toast.t=setTimeout(function(){el.classList.remove('show')},2600)}
    function url(){
        var p=new URLSearchParams(window.location.search||'');
        p.set('page','no-movement');
        p.set('search',state.search);
        p.set('warehouse_id',state.warehouse);
        p.set('days',String(state.days));
        p.set('band',state.band);
        return root.dataset.listUrl+'?'+p.toString();
    }
    function showTab(name){
        state.tab=name||'warnings';
        root.querySelectorAll('[data-tab]').forEach(function(b){var on=b.getAttribute('data-tab')===state.tab;b.classList.toggle('is-active',on)});
        root.querySelectorAll('[data-panel]').forEach(function(p){p.classList.toggle('is-active',p.getAttribute('data-panel')===state.tab)});
        icon();
    }
    function markShortcut(){
        root.querySelectorAll('.snm-shortcuts [data-days]').forEach(function(b){b.classList.toggle('is-active',Number(b.getAttribute('data-days'))===Number(state.days))});
        if(qs('[data-window]'))qs('[data-window]').value=String(state.days);
    }
    function fillWarehouses(){
        var select=qs('[data-warehouse]'),current=state.warehouse||'0';
        select.innerHTML='<option value="0">All warehouses</option>'+state.warehouses.map(function(w){
            return '<option value="'+esc(w.id)+'">'+esc((w.warehouse_code?w.warehouse_code+' · ':'')+(w.warehouse_name||'Warehouse'))+'</option>';
        }).join('');
        select.value=current;
    }
    function paint(summary){
        summary=summary||{};
        qs('[data-kpi-idle]').textContent=qty(summary.idle_count||0);
        qs('[data-kpi-slow]').textContent=qty(summary.slow_count||0);
        qs('[data-kpi-dormant]').textContent=qty((summary.dormant_count||0)+(summary.dead_count||0));
        qs('[data-kpi-value]').textContent=money(summary.idle_value||0);
        qs('[data-count]').textContent=(summary.idle_count||0)+' warnings';
    }
    function render(){
        var body=qs('[data-body]');
        var pages=Math.max(1,Math.ceil(state.rows.length/state.perPage));
        if(state.page>pages)state.page=pages;
        var start=(state.page-1)*state.perPage;
        var rows=state.rows.slice(start,start+state.perPage);
        qs('[data-page-label]').textContent=state.page+' / '+pages;
        qs('[data-prev]').disabled=state.page<=1;
        qs('[data-next]').disabled=state.page>=pages;
        if(!rows.length){
            body.innerHTML='<tr><td colspan="8" class="snm-empty"><strong>No idle stock in this window</strong>Stock with a newer movement stays off this list.</td></tr>';
            qs('[data-page-text]').textContent='Showing 0 warnings';
            icon();
            return;
        }
        qs('[data-page-text]').textContent='Showing '+(start+1)+'-'+Math.min(start+state.perPage,state.rows.length)+' of '+state.rows.length+' warnings';
        body.innerHTML=rows.map(function(row,index){
            var code=row.item_code||row.sku||('#'+row.item_id);
            var warehouse=(row.warehouse_code?row.warehouse_code+' · ':'')+(row.warehouse_name||'Warehouse');
            var idle=row.days_idle==null?'—':qty(row.days_idle);
            return '<tr data-index="'+(start+index)+'"><td><div class="snm-item"><strong>'+esc(row.item_name||'Item')+'</strong><span>'+esc(code)+(row.category_name?' · '+esc(row.category_name):'')+'</span></div></td><td>'+esc(warehouse)+'</td><td class="num">'+qty(row.quantity_on_hand)+'</td><td class="num">'+money(row.stock_value)+'</td><td>'+esc(row.last_movement_at||'Not recorded')+'</td><td class="num">'+idle+'</td><td><span class="'+esc(row.movement_class||'snm-chip slate')+'">'+esc(row.movement_label||'Warning')+'</span></td><td><button type="button" class="snm-btn" data-view="'+esc(start+index)+'">View</button></td></tr>';
        }).join('');
        icon();
    }
    function load(){
        return fetch(url(),{credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest'}}).then(function(res){
            return res.json().then(function(json){if(!res.ok||json.success===false)throw new Error(json.message||'Unable to load idle stock.');return json});
        }).then(function(json){
            var data=json.data||{};
            state.rows=Array.isArray(data.rows)?data.rows:[];
            state.warehouses=data.dropdowns&&Array.isArray(data.dropdowns.warehouses)?data.dropdowns.warehouses:[];
            fillWarehouses();
            paint(data.summary||{});
            render();
        }).catch(function(err){
            toast(err.message||'Unable to load idle stock.');
            state.rows=[];
            paint({});
            render();
        });
    }
    function openDrawer(row){
        if(!row)return;
        qs('[data-drawer-title]').textContent=row.item_name||'Item';
        qs('[data-drawer-sub]').textContent=(row.item_code||row.sku||'')+' · '+(row.warehouse_name||'Warehouse');
        qs('[data-drawer-body]').innerHTML=''
            +'<div class="snm-kv"><span>Warning</span><strong>'+esc(row.movement_label||'')+'</strong></div>'
            +'<div class="snm-kv"><span>Days idle</span><strong>'+(row.days_idle==null?'No recorded movement':qty(row.days_idle))+'</strong></div>'
            +'<div class="snm-kv"><span>Last movement</span><strong>'+esc(row.last_movement_at||'Not recorded')+'</strong></div>'
            +'<div class="snm-kv"><span>On hand</span><strong>'+qty(row.quantity_on_hand)+' '+esc(row.unit_name||'')+'</strong></div>'
            +'<div class="snm-kv"><span>Available</span><strong>'+qty(row.available_quantity)+'</strong></div>'
            +'<div class="snm-kv"><span>Reserved</span><strong>'+qty(row.reserved_quantity)+'</strong></div>'
            +'<div class="snm-kv"><span>Value</span><strong>'+money(row.stock_value)+'</strong></div>'
            +'<div class="snm-kv"><span>Locations</span><strong>'+qty(row.balance_count)+'</strong></div>';
        qs('[data-drawer]').classList.add('open');
    }
    function exportCsv(){
        var lines=[['Item','Code','Warehouse','On hand','Available','Value','Last movement','Days idle','Warning']];
        state.rows.forEach(function(row){lines.push([row.item_name,row.item_code||row.sku,row.warehouse_name,row.quantity_on_hand,row.available_quantity,row.stock_value,row.last_movement_at||'',row.days_idle==null?'':row.days_idle,row.movement_label])});
        var csv=lines.map(function(r){return r.map(function(c){return '"'+String(c==null?'':c).replace(/"/g,'""')+'"'}).join(',')}).join('\n');
        var a=document.createElement('a');
        a.href=URL.createObjectURL(new Blob([csv],{type:'text/csv'}));
        a.download='no-movement-stock.csv';
        a.click();
        URL.revokeObjectURL(a.href);
    }
    root.addEventListener('click',function(e){
        var tab=e.target.closest('[data-tab]');
        if(tab){showTab(tab.getAttribute('data-tab'));return}
        var shortcut=e.target.closest('.snm-shortcuts [data-days]');
        if(shortcut){state.days=Number(shortcut.getAttribute('data-days'))||90;state.page=1;markShortcut();load();return}
        var btn=e.target.closest('button');
        if(!btn)return;
        if(btn.hasAttribute('data-refresh')){load();return}
        if(btn.hasAttribute('data-export')){exportCsv();return}
        if(btn.hasAttribute('data-clear')){state.search='';state.warehouse='0';state.days=90;state.band='all';state.page=1;qs('[data-search]').value='';qs('[data-band]').value='all';markShortcut();load();return}
        if(btn.hasAttribute('data-prev')){state.page=Math.max(1,state.page-1);render();return}
        if(btn.hasAttribute('data-next')){state.page+=1;render();return}
        if(btn.hasAttribute('data-view')){openDrawer(state.rows[Number(btn.getAttribute('data-view'))]);return}
        if(btn.hasAttribute('data-close')){qs('[data-drawer]').classList.remove('open')}
    });
    root.addEventListener('input',function(e){
        if(!e.target.matches('[data-search]'))return;
        state.search=e.target.value||'';
        state.page=1;
        clearTimeout(root._timer);
        root._timer=setTimeout(load,240);
    });
    root.addEventListener('change',function(e){
        if(e.target.matches('[data-warehouse]')){state.warehouse=e.target.value||'0';state.page=1;load()}
        else if(e.target.matches('[data-window]')){state.days=Number(e.target.value)||90;state.page=1;markShortcut();load()}
        else if(e.target.matches('[data-band]')){state.band=e.target.value||'all';state.page=1;load()}
    });
    qs('[data-drawer]').addEventListener('click',function(e){if(e.target===qs('[data-drawer]'))qs('[data-drawer]').classList.remove('open')});
    markShortcut();
    load();
    icon();
})();
</script>
