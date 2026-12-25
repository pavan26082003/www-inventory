<section class="finance-page fincore-exp-page" data-exp-page>
    <style>
        .fincore-exp-page{--exp-bg:var(--erp-bg,var(--finance-bg,#f6f8fb));--exp-surface:var(--erp-surface,#fff);--exp-soft:var(--erp-surface-soft,#f8fafc);--exp-text:var(--erp-text,#162033);--exp-muted:var(--erp-muted,#6b7280);--exp-line:var(--erp-line,#e5eaf2);--exp-primary:var(--erp-primary,#2563eb);--exp-primary-soft:var(--erp-primary-soft,#eff6ff);--exp-success:var(--erp-success,#059669);--exp-warning:var(--erp-warning,#d97706);--exp-danger:var(--erp-danger,#dc2626);width:100%;min-width:0;color:var(--exp-text);display:flex;flex-direction:column;gap:12px;font-family:"Outfit",ui-sans-serif,system-ui,sans-serif}
        .fincore-exp-page *{box-sizing:border-box}.fincore-exp-page button,.fincore-exp-page input,.fincore-exp-page select,.fincore-exp-page textarea{font:inherit}.fincore-exp-page button{cursor:pointer}
        .exp-card{background:var(--exp-surface);border:1px solid var(--exp-line);border-radius:var(--erp-radius-md,8px);box-shadow:var(--erp-shadow-sm,0 1px 2px rgba(15,23,42,.05))}
        .exp-head{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;padding:20px 18px;background:var(--exp-surface);border:1px solid var(--exp-line);border-radius:var(--erp-radius-md,8px);box-shadow:var(--erp-shadow-sm)}
        .exp-head h1{margin:0;font-size:20px;line-height:1.15;font-weight:600;letter-spacing:-.02em;color:var(--exp-text)}
        .exp-head p{margin:4px 0 0;font-size:11.5px;line-height:1.35;font-weight:550;color:var(--exp-muted)}
        .exp-toolbar{display:flex;justify-content:flex-end;gap:8px;flex-wrap:wrap}
        .exp-btn,.exp-primary-btn,.exp-icon-btn{border:1px solid var(--erp-control-border,var(--exp-line));background:var(--exp-surface);color:var(--exp-text);border-radius:var(--erp-radius-sm,6px);min-height:34px;padding:0 11px;font-size:11.5px;font-weight:600;display:inline-flex;align-items:center;justify-content:center;gap:6px;white-space:nowrap;transition:.18s ease}
        .exp-btn:hover{background:var(--erp-surface-hover,var(--exp-primary-soft));border-color:var(--erp-line-strong,var(--exp-line));color:var(--exp-primary)}
        .exp-primary-btn{background:var(--erp-primary);border-color:var(--erp-primary);color:var(--erp-primary-foreground,var(--erp-white,#fff))}
        .exp-primary-btn:hover{background:var(--erp-primary-hover,var(--erp-primary))}
        .exp-icon-btn{width:34px;height:34px;padding:0}.exp-btn svg,.exp-primary-btn svg,.exp-icon-btn svg{width:15px;height:15px}
        .exp-kpi{min-height:88px;background:var(--exp-surface);border:1px solid var(--exp-line);border-radius:var(--erp-radius-md,8px);box-shadow:var(--erp-shadow-sm);padding:12px;display:grid;grid-template-columns:32px minmax(0,1fr);gap:10px;align-items:start;text-align:left;width:100%;cursor:pointer}
        .exp-kpi.is-active{border-color:var(--exp-primary);background:var(--exp-primary-soft)}
        .exp-kpi-row{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px}
        .exp-detail{padding:12px;margin:0 0 10px;display:none}.exp-detail.is-visible{display:block}
        .exp-detail-top{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:8px}
        .exp-detail-title{font-size:13px;font-weight:650}
        .exp-custom-dates{display:flex;gap:8px;margin:0 0 10px}.exp-custom-dates[hidden]{display:none!important}
        .exp-integ{margin:0 0 8px;font-size:11px;font-weight:550;color:var(--exp-muted)}
        .exp-kpi-icon{width:32px;height:32px;border-radius:var(--erp-radius-md,8px);display:inline-flex;align-items:center;justify-content:center;background:var(--exp-primary-soft);color:var(--exp-primary)}
        .exp-kpi-icon svg{width:16px;height:16px}
        .exp-kpi-title{display:block;font-size:10px;font-weight:600;color:var(--exp-muted);text-transform:uppercase;letter-spacing:.03em}
        .exp-kpi-value{display:block;margin-top:4px;font-size:19px;line-height:1.1;font-weight:600;color:var(--exp-text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .exp-kpi-note{display:block;margin-top:2px;font-size:11px;font-weight:550;color:var(--exp-muted)}
        .exp-filters{display:flex;align-items:center;gap:8px;flex-wrap:nowrap;padding:10px;margin:0}
        .exp-search-wrap{position:relative;flex:1 1 340px;min-width:250px}
        .exp-search-wrap i{position:absolute;left:10px;top:50%;width:15px;height:15px;transform:translateY(-50%);color:var(--exp-muted)}
        .exp-search-wrap .exp-search{padding-left:32px}
        .exp-filters .exp-select{flex:0 0 150px}
        .exp-search,.exp-select,.exp-input,.exp-textarea{width:100%;min-height:34px;border:1px solid var(--erp-control-border,var(--exp-line));border-radius:var(--erp-radius-sm,6px);background:var(--exp-surface);color:var(--exp-text);outline:none;padding:7px 10px;font-size:11.5px;font-weight:550}
        .exp-textarea{min-height:72px;resize:vertical;padding-top:9px}
        .exp-main-card{padding:10px;margin:0}
        .exp-section-head{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:8px;padding:4px 2px 0}
        .exp-section-head strong{display:block;font-size:14px;font-weight:600;color:var(--exp-text)}
        .exp-section-head span{display:block;margin-top:2px;font-size:11px;font-weight:550;color:var(--exp-muted)}
        .exp-tabs{display:flex;flex-wrap:wrap;gap:7px;margin:8px 0 10px;padding:8px 12px;border-top:1px solid var(--exp-line);border-bottom:1px solid var(--exp-line)}
        .exp-tab{border:1px solid var(--exp-line);background:var(--exp-surface);color:var(--erp-text-soft,var(--exp-text));border-radius:var(--erp-radius-sm,6px);padding:7px 10px;font-size:11px;font-weight:600}
        .exp-tab.is-active{background:var(--exp-primary-soft);border-color:var(--erp-primary-border,var(--exp-primary));color:var(--exp-primary)}
        .exp-table-wrap{width:100%;overflow:auto;border:1px solid var(--exp-line);border-radius:var(--erp-radius-md,8px)}
        .exp-table{width:100%;border-collapse:collapse;min-width:880px;background:var(--exp-surface)}
        .exp-table th,.exp-table td{padding:10px 12px;border-bottom:1px solid var(--exp-line);font-size:11.5px;text-align:left;vertical-align:middle;white-space:nowrap}
        .exp-table th{background:var(--exp-soft);color:var(--exp-muted);font-size:10.5px;font-weight:600;text-transform:uppercase;letter-spacing:.03em}
        .exp-table td{font-weight:550;color:var(--erp-text-soft,var(--exp-text))}
        .exp-table tr:last-child td{border-bottom:0}
        .exp-table tr:hover td{background:var(--erp-surface-hover,var(--exp-soft))}
        .exp-table-actions{display:flex;gap:6px;flex-wrap:wrap}
        .exp-empty{padding:30px;text-align:center;color:var(--exp-muted);font-size:12px;font-weight:650}
        .exp-pager{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:9px 2px 0;color:var(--exp-muted);font-size:10px;font-weight:650}
        .exp-pill{display:inline-flex;align-items:center;border-radius:999px;padding:2px 8px;font-size:10px;font-weight:600;background:var(--exp-soft);color:var(--exp-text)}
        .exp-pill.draft,.exp-pill.returned,.exp-pill.submitted,.exp-pill.manager_review,.exp-pill.finance_review{background:var(--erp-warning-soft,rgba(217,119,6,.1));color:var(--exp-warning)}
        .exp-pill.approved,.exp-pill.posted,.exp-pill.reimbursed,.exp-pill.active{background:var(--erp-success-soft,rgba(5,150,105,.1));color:var(--exp-success)}
        .exp-pill.rejected,.exp-pill.cancelled,.exp-pill.paused,.exp-pill.ended{background:var(--erp-danger-soft,rgba(220,38,38,.1));color:var(--exp-danger)}
        .exp-charts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
        .exp-chart{padding:12px}.exp-chart-title{font-size:14px;font-weight:600;margin-bottom:10px;color:var(--exp-text)}
        .exp-bars{display:grid;gap:8px}
        .exp-bar-row{display:grid;grid-template-columns:130px minmax(0,1fr) 88px;gap:8px;align-items:center;font-size:10px;font-weight:600;color:var(--exp-text)}
        .exp-bar-track{height:8px;background:var(--exp-soft);border-radius:999px;overflow:hidden}
        .exp-bar-fill{height:100%;background:var(--exp-primary);border-radius:999px;opacity:.85}
        .exp-modal-backdrop{position:fixed;inset:0;background:var(--erp-overlay,rgba(15,23,42,.45));z-index:1000;display:flex;align-items:center;justify-content:center;padding:20px}
        .exp-modal-backdrop[hidden]{display:none}
        .exp-modal{width:min(900px,100%);max-height:88vh;overflow:auto;background:var(--exp-surface);border-radius:var(--erp-radius-md,8px);box-shadow:var(--erp-shadow-lg,0 24px 70px rgba(15,23,42,.24));border:1px solid var(--exp-line)}
        .exp-modal-head{display:flex;justify-content:space-between;gap:12px;padding:16px 18px;border-bottom:1px solid var(--exp-line)}
        .exp-modal-head strong{font-size:15px;font-weight:650;color:var(--exp-text)}
        .exp-modal-head span{display:block;margin-top:2px;font-size:11px;font-weight:600;color:var(--exp-muted)}
        .exp-modal-body{padding:16px 18px}
        .exp-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
        .exp-field label{display:block;margin-bottom:5px;font-size:10px;font-weight:650;color:var(--exp-muted)}
        .exp-field-full{grid-column:1/-1}
        .exp-items-head{font-size:11px;font-weight:650;color:var(--exp-text);margin:4px 0 6px}
        .exp-item-row{display:grid;grid-template-columns:1fr 1.4fr .8fr .7fr;gap:8px;margin-bottom:8px}
        .exp-form-actions{display:flex;justify-content:flex-end;gap:8px;margin-top:14px}
        .exp-toast{position:fixed;right:22px;bottom:22px;background:var(--erp-toast-bg,var(--erp-text,#0f172a));color:var(--erp-toast-text,var(--erp-white,#fff));border-radius:var(--erp-radius-md,8px);padding:10px 12px;font-size:12px;font-weight:650;box-shadow:var(--erp-shadow-lg);opacity:0;transform:translateY(10px);pointer-events:none;transition:.2s;z-index:1100}
        .exp-toast.show{opacity:1;transform:translateY(0)}
        .exp-act-btn{border:1px solid var(--exp-line);background:var(--exp-surface);color:var(--exp-text);border-radius:var(--erp-radius-sm,6px);min-height:28px;padding:0 8px;font-size:10px;font-weight:650;display:inline-flex;align-items:center;gap:4px}
        .exp-act-btn:hover{background:var(--exp-primary-soft);color:var(--exp-primary)}
        .exp-act-btn.danger{color:var(--exp-danger)}.exp-act-btn.success{color:var(--exp-success)}
        @media(max-width:1180px){.exp-kpi-row{grid-template-columns:repeat(3,minmax(0,1fr))}.exp-charts{grid-template-columns:1fr}}
        @media(max-width:760px){.exp-head{flex-direction:column}.exp-toolbar{justify-content:flex-start}.exp-kpi-row,.exp-form-grid,.exp-item-row{grid-template-columns:1fr}.exp-filters{flex-wrap:wrap}.exp-search-wrap,.exp-filters .exp-select{flex:1 1 100%;min-width:0}.exp-bar-row{grid-template-columns:1fr}.exp-modal-backdrop{align-items:flex-start}}
    </style>

    <div class="exp-toast" data-exp-toast></div>

    <div class="exp-head">
        <div class="exp-title">
            <h1>Expenses</h1>
            <p>Employee claims, direct costs, travel &amp; mileage, recurring schedules and reimbursement queue.</p>
        </div>
        <div class="exp-toolbar">
            <button class="exp-btn" type="button" data-exp-action="refresh"><i data-lucide="refresh-cw"></i> Refresh</button>
            <button class="exp-primary-btn" type="button" data-exp-action="create" data-exp-add-btn><i data-lucide="plus"></i> Add</button>
        </div>
    </div>

            <div class="exp-kpi-row" data-exp-kpis></div>
    <div class="exp-detail exp-card" data-exp-detail hidden></div>

    <div class="exp-card exp-filters">
        <div class="exp-search-wrap"><i data-lucide="search"></i><input class="exp-search" type="search" placeholder="Search claim no, employee, purpose, request..." data-exp-search></div>
        <select class="exp-select" data-exp-filter="period">
            <option value="all">All Periods</option>
            <option value="today">Today</option>
            <option value="week">This Week</option>
            <option value="month">This Month</option>
            <option value="year">This Year</option>
            <option value="custom">Custom</option>
        </select>
        <select class="exp-select" data-exp-filter="status"><option value="all">All Status</option></select>
        <select class="exp-select" data-exp-filter="category"><option value="all">All Categories</option></select>
        <select class="exp-select" data-exp-filter="company_id" hidden aria-hidden="true"></select>
    </div>
    <div class="exp-custom-dates" data-exp-custom-dates hidden>
        <input class="exp-input" type="date" data-exp-filter="from_date" aria-label="From date">
        <input class="exp-input" type="date" data-exp-filter="to_date" aria-label="To date">
    </div>

    <div class="exp-integ" data-exp-integ></div>
    <article class="exp-card exp-main-card">
        <div class="exp-section-head">
            <div><strong data-exp-active-title>Overview</strong><span data-exp-active-subtitle>Expense pipeline snapshot</span></div>
        </div>
        <div class="exp-tabs" data-exp-tabs></div>
        <div data-exp-table></div>
    </article>

    <section class="exp-charts">
        <article class="exp-card exp-chart"><div class="exp-chart-title">Status Mix</div><div data-exp-chart="status_mix"></div></article>
        <article class="exp-card exp-chart"><div class="exp-chart-title">Category Value</div><div data-exp-chart="category_value"></div></article>
    </section>

    <div class="exp-modal-backdrop" hidden data-exp-modal>
        <div class="exp-modal" role="dialog" aria-modal="true">
            <div class="exp-modal-head">
                <div><strong data-exp-modal-title>Add Expense</strong><span data-exp-modal-subtitle>Save as draft — workflow does not auto-post.</span></div>
                <button class="exp-icon-btn" type="button" data-exp-action="close-modal" aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="exp-modal-body">
                <form data-exp-form>
                    <div class="exp-form-grid" data-exp-form-grid></div>
                    <div class="exp-form-actions">
                        <button class="exp-btn" type="button" data-exp-action="close-modal">Cancel</button>
                        <button class="exp-primary-btn" type="submit">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        (function(){
            'use strict';
            var root=document.currentScript?document.currentScript.closest('[data-exp-page]'):document.querySelector('[data-exp-page]');
            if(!root||root.getAttribute('data-exp-ready')==='1'){return;} root.setAttribute('data-exp-ready','1');
            var API='<?php echo site_url('finance/expenses/data'); ?>';
            var SAVE='<?php echo site_url('finance/expenses/save'); ?>';
            var DEL='<?php echo site_url('finance/expenses/delete'); ?>';
            var STATUS='<?php echo site_url('finance/expenses/status'); ?>';
            var SHOW='<?php echo site_url('finance/expenses/show'); ?>';
            var UPLOAD='<?php echo site_url('finance/expenses/upload-receipt'); ?>';
            var GENERATE='<?php echo site_url('finance/expenses/generate-recurring'); ?>';
            var REIMBURSE='<?php echo site_url('finance/expenses/reimburse'); ?>';
            var state={tab:'overview',search:'',status:'all',category:'all',period:'month',from_date:'',to_date:'',page:1,per_page:10,company_id:1,detail_key:''};
            var data={};
            try{
                var deep=JSON.parse(sessionStorage.getItem('finance_deep_link')||'null');
                if(deep&&deep.module==='expenses'){
                    if(deep.tab){state.tab=deep.tab;}
                    if(deep.detail_key){state.detail_key=deep.detail_key;}
                    if(deep.period){state.period=deep.period;}
                    if(deep.from_date){state.from_date=deep.from_date;}
                    if(deep.to_date){state.to_date=deep.to_date;}
                    if(deep.company_id){state.company_id=deep.company_id;}
                    sessionStorage.removeItem('finance_deep_link');
                }
            }catch(e){}
            if(window.FinERP&&FinERP.company&&FinERP.company.id){state.company_id=FinERP.company.id;}
            else{var shellCid=document.body&&document.body.getAttribute('data-finance-company-id');if(shellCid){state.company_id=shellCid;}}
            var COLS={
                overview:['Metric','Value','Note'],
                claims:['Claim No','Employee','Date','Amount','Status','Payment'],
                direct:['Claim No','Payee','Date','Amount','Status','Purpose'],
                mileage:['Claim No','Employee','Date','Amount','Status','Purpose'],
                recurring:['Recurring No','Name','Category','Payee','Amount','Frequency','Next Due','Status'],
                reimbursements:['Claim No','Employee','Amount','Status','Payment','Request No','Bank Ref']
            };
            function qs(s){return root.querySelector(s);} function qsa(s){return Array.prototype.slice.call(root.querySelectorAll(s));}
            function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(s){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s];});}
            function money(v){if(window.FinERP&&typeof FinERP.formatMoney==='function'){return FinERP.formatMoney(v,{maximumFractionDigits:0,minimumFractionDigits:0});}return '\u20B9'+(Number(v||0)).toLocaleString('en-IN',{maximumFractionDigits:0});}
            function fmtStatus(v){return String(v||'').replace(/_/g,' ').replace(/\b\w/g,function(c){return c.toUpperCase();});}
            function iconRefresh(){if(window.lucide&&window.lucide.createIcons){window.lucide.createIcons();}}
            function json(r){return r.text().then(function(t){try{return JSON.parse(t);}catch(e){throw new Error('Invalid JSON response. Check route/controller.');}});}
            function params(){var p=new URLSearchParams();Object.keys(state).forEach(function(k){if(state[k]!==undefined&&state[k]!==null){p.append(k,state[k]);}});return p.toString();}
            function postOpts(payload){return {method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify(payload||{})};}
            function toast(msg){var el=qs('[data-exp-toast]');el.textContent=msg;el.classList.add('show');clearTimeout(toast.t);toast.t=setTimeout(function(){el.classList.remove('show');},2600);}
            function load(){fetch(API+'?'+params(),{headers:{'Accept':'application/json'}}).then(json).then(function(res){if(!res.success){throw new Error(res.message||'Request failed');}data=res.data||{};syncFilters();render();}).catch(function(e){toast(e.message);qs('[data-exp-table]').innerHTML='<div class="exp-empty">'+esc(e.message)+'</div>';});}
            function syncFilters(){fillSimple('[data-exp-filter="status"]','All Status',data.statuses||[],state.status);fillSimple('[data-exp-filter="category"]','All Categories',data.categories||[],state.category);var periodEl=qs('[data-exp-filter="period"]');if(periodEl){periodEl.value=state.period||'all';}var fromEl=qs('[data-exp-filter="from_date"]');if(fromEl){fromEl.value=state.from_date||'';}var toEl=qs('[data-exp-filter="to_date"]');if(toEl){toEl.value=state.to_date||'';}var custom=qs('[data-exp-custom-dates]');if(custom){custom.hidden=state.period!=='custom';}var companies=data.companies||[];if(companies.length){fillSelect('[data-exp-filter="company_id"]',companies.map(function(c){return {value:c.id,label:(c.company_name||'Company')+(c.company_code?' ('+c.company_code+')':'')};}),null,state.company_id);}var addBtn=qs('[data-exp-add-btn]');if(addBtn){addBtn.hidden=(state.tab==='overview'||state.tab==='reimbursements');}}
            function fillSelect(sel,items,emptyLabel,val){var el=qs(sel);if(!el){return;}var html='';if(emptyLabel){html+='<option value="">'+esc(emptyLabel)+'</option>';}items.forEach(function(i){html+='<option value="'+esc(i.value)+'" '+(String(i.value)===String(val)?'selected':'')+'>'+esc(i.label)+'</option>';});el.innerHTML=html;if(el.value===''){el.value=String(val||'');}}
            function fillSimple(sel,label,items,val){var el=qs(sel);if(!el){return;}var html='<option value="all">'+esc(label)+'</option>';items.forEach(function(v){html+='<option value="'+esc(v)+'" '+(String(v)===String(val)?'selected':'')+'>'+esc(fmtStatus(v))+'</option>';});el.innerHTML=html;el.value=val||'all';}
            function activeTabCfg(){var tabs=data.tabs||[];for(var i=0;i<tabs.length;i++){if(tabs[i].key===state.tab){return tabs[i];}}return {key:state.tab,title:'Expenses',subtitle:''};}
            function renderTitle(){var cfg=activeTabCfg();qs('[data-exp-active-title]').textContent=cfg.title||'Expenses';qs('[data-exp-active-subtitle]').textContent=cfg.subtitle||'';}
            function renderTabs(){var tabs=data.tabs||[];var html='';tabs.forEach(function(t){html+='<button class="exp-tab '+(state.tab===t.key?'is-active':'')+'" type="button" data-exp-tab="'+esc(t.key)+'">'+esc(t.title)+'</button>';});qs('[data-exp-tabs]').innerHTML=html;}
            function render(){renderTitle();renderTabs();renderKpis();renderDetail();renderTable();renderCharts();renderInteg();iconRefresh();}
            function renderInteg(){var box=qs('[data-exp-integ]');if(!box){return;}var i=data.integrations||{};box.textContent=(i.note||'')+' · Linked requests: '+(i.claims_with_request||0)+' · vouchers: '+(i.claims_with_voucher||0)+' · bank: '+(i.claims_with_bank||0);}
            function renderKpis(){var box=qs('[data-exp-kpis]');var rows=(data.kpis||[]).slice(0,5);var html='';rows.forEach(function(k){var val=k.money?money(k.value):esc(k.value);html+='<button class="exp-kpi '+(state.detail_key===k.key?'is-active':'')+'" type="button" data-exp-action="kpi" data-key="'+esc(k.key)+'"><span class="exp-kpi-icon"><i data-lucide="'+esc(k.icon||'circle')+'"></i></span><span><span class="exp-kpi-title">'+esc(k.label)+'</span><strong class="exp-kpi-value">'+val+'</strong><span class="exp-kpi-note">'+esc(k.note||'Click for related data')+'</span></span></button>';});box.innerHTML=html||'<div class="exp-empty">No KPI data.</div>';}
            function renderDetail(){var box=qs('[data-exp-detail]');if(!box){return;}var detail=data.detail||{};if(!state.detail_key||!detail.visible){box.hidden=true;box.classList.remove('is-visible');box.innerHTML='';return;}var cols=detail.columns||{};var keys=Object.keys(cols);var rows=detail.rows||[];var html='<div class="exp-detail-top"><div class="exp-detail-title">'+esc(detail.title||'Related data')+'</div><button class="exp-btn" type="button" data-exp-action="clear-detail">Close</button></div>';if(!rows.length){html+='<div class="exp-empty">No related rows for this KPI.</div>';}else{html+='<div class="exp-table-wrap"><table class="exp-table"><thead><tr>';keys.forEach(function(k){html+='<th>'+esc(cols[k])+'</th>';});html+='</tr></thead><tbody>';rows.forEach(function(r){html+='<tr>';keys.forEach(function(k){var v=r[k];if(k.indexOf('amount')>=0||k==='total_claimed'||k==='expected_amount'){v=money(v);}html+='<td>'+esc(v==null?'':v)+'</td>';});html+='</tr>';});html+='</tbody></table></div>';}box.innerHTML=html;box.hidden=false;box.classList.add('is-visible');}
            function pill(st){var cls=String(st||'').toLowerCase().replace(/\s+/g,'_');return '<span class="exp-pill '+esc(cls)+'">'+esc(fmtStatus(st))+'</span>';}
            function rowCells(r){var tab=state.tab;if(tab==='overview'){var isMoney=/expense|amount|paid|claimed/i.test(String(r.key||r.metric||''));return [esc(r.metric),isMoney?money(r.value):esc(r.value),esc(r.note)];}
                if(tab==='recurring'){return [esc(r.recurring_no),esc(r.expense_name),esc(r.category),esc(r.vendor_payee),money(r.expected_amount),esc(fmtStatus(r.frequency)),esc(r.next_due_date||''),pill(r.status)];}
                if(tab==='reimbursements'){return [esc(r.claim_no),esc(r.employee_name),money(r.total_approved||r.total_claimed),pill(r.status),pill(r.payment_status),esc(r.request_no||'-'),esc(r.bank_payment_ref||'-')];}
                return [esc(r.claim_no),esc(r.employee_name),esc(r.claim_date||''),money(r.total_claimed),pill(r.status),esc(tab==='direct'?(r.business_purpose||'-'):(r.payment_status||r.business_purpose||'-'))];}
            function actBtn(action,label,cls,id){return '<button class="exp-act-btn '+(cls||'')+'" type="button" data-exp-action="'+esc(action)+'" data-id="'+esc(id)+'">'+esc(label)+'</button>';}
            function rowActions(r){var tab=state.tab,id=r.id,st=String(r.status||'').toLowerCase(),html='';
                if(tab==='overview'){return '';}
                if(tab==='recurring'){return actBtn('generate-recurring','Generate Draft','success',id)+actBtn('edit','Edit','',id)+actBtn('delete','Delete','danger',id);}
                if(st==='draft'||st==='returned'){html+=actBtn('edit','Edit','',id)+actBtn('submit','Submit','success',id)+actBtn('delete','Delete','danger',id);}
                else if(st==='submitted'){html+=actBtn('manager_approve','Manager Approve','success',id)+actBtn('manager_reject','Reject','danger',id)+actBtn('withdraw','Withdraw','',id);}
                else if(st==='finance_review'){html+=actBtn('finance_approve','Finance Approve','success',id)+actBtn('finance_return','Return','',id)+actBtn('finance_reject','Reject','danger',id);}
                if(tab==='reimbursements'&&(st==='approved'||st==='posted')){html+=actBtn('reimburse','Reimburse','success',id);}
                if((tab==='claims'||tab==='direct'||tab==='mileage')&&st!=='reimbursed'){html+=actBtn('upload-receipt','Receipt','',id);}
                return html;}
            function renderTable(){var cols=COLS[state.tab]||COLS.claims;var rows=data.rows||[];var html='<div class="exp-table-wrap"><table class="exp-table"><thead><tr>';cols.forEach(function(c){html+='<th>'+esc(c)+'</th>';});if(state.tab!=='overview'){html+='<th>Actions</th>';}html+='</tr></thead><tbody>';
                if(!rows.length){html+='<tr><td colspan="'+(cols.length+(state.tab==='overview'?0:1))+'"><div class="exp-empty">No expense records for selected filters.</div></td></tr>';}
                else{rows.forEach(function(r){html+='<tr>';rowCells(r).forEach(function(c){html+='<td>'+c+'</td>';});if(state.tab!=='overview'){html+='<td><span class="exp-table-actions">'+rowActions(r)+'</span></td>';}html+='</tr>';});}
                html+='</tbody></table></div>';var p=data.pagination||{page:1,total_pages:1,total:0};html+='<div class="exp-pager"><span>Showing '+rows.length+' of '+(p.total||0)+' • Page '+(p.page||1)+' / '+(p.total_pages||1)+'</span><span><button class="exp-btn" type="button" data-exp-action="prev">Previous</button> <button class="exp-btn" type="button" data-exp-action="next">Next</button></span></div>';qs('[data-exp-table]').innerHTML=html;}
            function renderCharts(){['status_mix','category_value'].forEach(function(key){var el=qs('[data-exp-chart="'+key+'"]');var rows=(data.charts&&data.charts[key])?data.charts[key]:[];if(el){el.innerHTML=bars(rows,key==='status_mix'?'number':'money');}});}
            function bars(rows,fmt){if(!rows.length){return '<div class="exp-empty">No chart data.</div>';}var max=1;rows.forEach(function(r){max=Math.max(max,Number(r.value||0));});var html='<div class="exp-bars">';rows.forEach(function(r){var w=Math.max(4,Math.round((Number(r.value||0)/max)*100));html+='<div class="exp-bar-row"><span>'+esc(fmtStatus(r.label||'Other'))+'</span><span class="exp-bar-track"><span class="exp-bar-fill" style="width:'+w+'%"></span></span><strong>'+(fmt==='number'?esc(r.value||0):money(r.value||0))+'</strong></div>';});return html+'</div>';}
            function catOptions(sel){var cats=data.categories||[];var html='';cats.forEach(function(c){html+='<option value="'+esc(c)+'" '+(sel===c?'selected':'')+'>'+esc(c)+'</option>';});return html;}
            function freqOptions(sel){var freqs=['weekly','monthly','quarterly','yearly'],html='',cur=sel||'monthly';freqs.forEach(function(f){html+='<option value="'+f+'" '+(cur===f?'selected':'')+'>'+esc(fmtStatus(f))+'</option>';});return html;}
            function renderForm(row){var tab=state.tab,html='<input type="hidden" name="id" value="'+esc(row?row.id:0)+'">';
                if(tab==='recurring'){html+=field('expense_name','Expense Name',row?row.expense_name:'')+fieldSelect('category','Category',catOptions(row?row.category:''))+field('vendor_payee','Vendor / Payee',row?row.vendor_payee:'')+field('expected_amount','Expected Amount',row?row.expected_amount:'','number')+fieldSelect('frequency','Frequency',freqOptions(row?row.frequency:''))+field('next_due_date','Next Due Date',row?row.next_due_date:'','date')+field('cost_center','Cost Center',row?row.cost_center:'');}
                else if(tab==='mileage'){var m=(row&&row.mileage)||{};html+=field('employee_name','Employee Name',row?row.employee_name:'')+field('employee_tag_id','Employee Tag ID',row?row.employee_tag_id:'')+field('department','Department',row?row.department:'')+field('claim_date','Claim Date',row?row.claim_date:'','date')+field('business_purpose','Business Purpose',row?row.business_purpose:'')+field('cost_center','Cost Center',row?row.cost_center:'')+field('mileage[from_location]','From',m.from_location||'')+field('mileage[to_location]','To',m.to_location||'')+field('mileage[distance_km]','Distance (km)',m.distance_km||'','number')+field('mileage[rate_per_km]','Rate / km',m.rate_per_km||'','number')+'<div class="exp-field exp-field-full"><label><input type="checkbox" name="mileage[fuel_included_in_rate]" value="1" '+(m.fuel_included_in_rate!==0?'checked':'')+'> Fuel included in rate</label></div>'+field('mileage[toll_amount]','Toll',m.toll_amount||'','number')+field('mileage[parking_amount]','Parking',m.parking_amount||'','number')+field('mileage[other_amount]','Other',m.other_amount||'','number')+field('mileage[purpose]','Purpose',m.purpose||'');}
                else{html+=field('employee_name','Employee Name',row?row.employee_name:'')+field('employee_tag_id','Employee Tag ID',row?row.employee_tag_id:'')+field('department','Department',row?row.department:'')+field('claim_date','Claim Date',row?row.claim_date:'','date')+field('business_purpose','Business Purpose',row?row.business_purpose:'')+field('cost_center','Cost Center',row?row.cost_center:'')+'<div class="exp-field exp-field-full"><div class="exp-items-head">Line Items</div>';var items=(row&&row.items&&row.items.length)?row.items:[{},{},{}];while(items.length<3){items.push({});}items.slice(0,3).forEach(function(it,i){html+='<div class="exp-item-row"><select class="exp-select" name="items['+i+'][category]">'+catOptions(it.category||'')+'</select><input class="exp-input" name="items['+i+'][description]" placeholder="Description" value="'+esc(it.description||'')+'"><input class="exp-input" name="items['+i+'][amount]" type="number" step="0.01" placeholder="Amount" value="'+esc(it.amount||'')+'"><input class="exp-input" name="items['+i+'][tax_amount]" type="number" step="0.01" placeholder="Tax" value="'+esc(it.tax_amount||'')+'"></div>';});html+='</div>';}
                qs('[data-exp-form-grid]').innerHTML=html;}
            function field(name,label,val,type){return '<div class="exp-field"><label>'+esc(label)+'</label><input class="exp-input" name="'+esc(name)+'" type="'+(type||'text')+'" value="'+esc(val)+'"></div>';}
            function fieldSelect(name,label,opts){return '<div class="exp-field"><label>'+esc(label)+'</label><select class="exp-select" name="'+esc(name)+'">'+opts+'</select></div>';}
            function openModal(id){var row=null;if(id){(data.rows||[]).forEach(function(r){if(String(r.id)===String(id)){row=r;}});}var cfg=activeTabCfg();qs('[data-exp-modal-title]').textContent=(row?'Edit ':'Add ')+cfg.title;qs('[data-exp-modal-subtitle]').textContent='Saved records remain draft until submitted through workflow.';if(id&&state.tab!=='recurring'){fetch(SHOW+'/'+encodeURIComponent(id),{headers:{'Accept':'application/json'}}).then(json).then(function(res){if(res.success&&res.data&&res.data.claim){renderForm(res.data.claim);qs('[data-exp-modal]').hidden=false;iconRefresh();}}).catch(function(e){toast(e.message);});return;}renderForm(row);qs('[data-exp-modal]').hidden=false;iconRefresh();}
            function closeModal(){qs('[data-exp-modal]').hidden=true;}
            function parseForm(form){var fd=new FormData(form),payload={company_id:state.company_id,id:Number(fd.get('id')||0)},items=[],mileage={};fd.forEach(function(v,k){var im=k.match(/^items\[(\d+)\]\[(.+)\]$/);var mm=k.match(/^mileage\[(.+)\]$/);if(im){var idx=Number(im[1]);if(!items[idx]){items[idx]={};}items[idx][im[2]]=v;}else if(mm){mileage[mm[1]]=v;}else if(k!=='id'){payload[k]=v;}});items=items.filter(function(it){return it&&(it.amount||it.description||it.category);});if(items.length){payload.items=items;}if(Object.keys(mileage).length){payload.mileage=mileage;if(fd.get('mileage[fuel_included_in_rate]')){payload.mileage.fuel_included_in_rate=1;}}return payload;}
            function submitForm(ev){ev.preventDefault();var payload=parseForm(ev.target);fetch(SAVE+'/'+encodeURIComponent(state.tab),postOpts(payload)).then(json).then(function(res){if(!res.success){throw new Error(res.message||'Save failed');}toast(res.message||'Saved');closeModal();load();}).catch(function(e){toast(e.message);});}
            function doDelete(id){if(!confirm('Delete this record?')){return;}fetch(DEL+'/'+encodeURIComponent(state.tab)+'/'+encodeURIComponent(id),postOpts({company_id:state.company_id})).then(json).then(function(res){if(!res.success){throw new Error(res.message||'Delete failed');}toast('Deleted');load();}).catch(function(e){toast(e.message);});}
            function doStatus(id,action){
                var needsNote = action.indexOf('reject')>=0||action.indexOf('return')>=0;
                var ask = needsNote
                    ? ((window.ErpDialog && ErpDialog.prompt) ? ErpDialog.prompt('Optional note:', '') : Promise.resolve(prompt('Optional note:')))
                    : Promise.resolve('');
                ask.then(function(note){
                    if(needsNote && note === null){return;}
                    fetch(STATUS+'/'+encodeURIComponent(id),postOpts({action:action,note:note||''})).then(json).then(function(res){if(!res.success){throw new Error(res.message||'Status update failed');}toast(res.message||'Updated');load();}).catch(function(e){toast(e.message);});
                });
            }
            function doGenerate(id){fetch(GENERATE+'/'+encodeURIComponent(id),postOpts({company_id:state.company_id})).then(json).then(function(res){if(!res.success){throw new Error(res.message||'Generate failed');}toast(res.message||'Draft generated');load();}).catch(function(e){toast(e.message);});}
            function doReimburse(id){fetch(REIMBURSE+'/'+encodeURIComponent(id),postOpts({company_id:state.company_id})).then(json).then(function(res){if(!res.success){throw new Error(res.message||'Reimburse failed');}toast(res.message||'Queued for banking');load();}).catch(function(e){toast(e.message);});}
            function doUpload(id){var input=document.createElement('input');input.type='file';input.accept='.pdf,.jpg,.jpeg,.png';input.onchange=function(){if(!input.files||!input.files[0]){return;}var fd=new FormData();fd.append('receipt',input.files[0]);fd.append('company_id',state.company_id);fetch(UPLOAD+'/'+encodeURIComponent(id),{method:'POST',headers:{'Accept':'application/json'},body:fd}).then(json).then(function(res){if(!res.success){throw new Error(res.message||'Upload failed');}toast('Receipt uploaded');load();}).catch(function(e){toast(e.message);});};input.click();}
            root.addEventListener('click',function(ev){var b=ev.target.closest('[data-exp-action],[data-exp-tab]');if(!b){return;}var tab=b.getAttribute('data-exp-tab');if(tab){state.tab=tab;state.page=1;state.detail_key='';load();return;}var a=b.getAttribute('data-exp-action'),id=b.getAttribute('data-id');if(a==='kpi'){var key=b.getAttribute('data-key')||'';state.detail_key=state.detail_key===key?'':key;state.page=1;load();return;}if(a==='clear-detail'){state.detail_key='';load();return;}if(a==='create'){openModal();}if(a==='edit'){openModal(id);}if(a==='delete'){doDelete(id);}if(a==='refresh'){load();}if(a==='close-modal'){closeModal();}if(a==='prev'){state.page=Math.max(1,state.page-1);load();}if(a==='next'){var tp=(data.pagination&&data.pagination.total_pages)||1;state.page=Math.min(tp,state.page+1);load();}if(a==='submit'){doStatus(id,'submit');}if(a==='manager_approve'){doStatus(id,'manager_approve');}if(a==='manager_reject'){doStatus(id,'manager_reject');}if(a==='withdraw'){doStatus(id,'withdraw');}if(a==='finance_approve'){doStatus(id,'finance_approve');}if(a==='finance_return'){doStatus(id,'finance_return');}if(a==='finance_reject'){doStatus(id,'finance_reject');}if(a==='generate-recurring'){doGenerate(id);}if(a==='reimburse'){doReimburse(id);}if(a==='upload-receipt'){doUpload(id);}});
            root.addEventListener('change',function(ev){var k=ev.target.getAttribute('data-exp-filter');if(!k){return;}state[k]=ev.target.value;state.page=1;state.detail_key='';var custom=qs('[data-exp-custom-dates]');if(custom){custom.hidden=state.period!=='custom';}load();});
            var timer=null;qs('[data-exp-search]').addEventListener('input',function(ev){clearTimeout(timer);timer=setTimeout(function(){state.search=ev.target.value||'';state.page=1;load();},250);});
            qs('[data-exp-form]').addEventListener('submit',submitForm);
            load();
        })();
    </script>
</section>
