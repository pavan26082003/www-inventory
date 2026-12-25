<section class="pm-ui-page pm-planning-overview" data-pm-page-root="planning">
    <style>
        .pm-planning-overview{display:grid;gap:16px;min-width:0}
        .pm-planning-overview .pm-plan-hero{display:grid;grid-template-columns:minmax(0,1fr) 350px;border:1px solid var(--pm-border);border-top:2px solid var(--pm-primary);border-radius:var(--pm-radius-card);overflow:hidden;background:var(--pm-surface);min-height:320px}
        .pm-planning-overview .pm-plan-hero-main{padding:46px 54px;display:flex;flex-direction:column;justify-content:center;min-width:0}
        .pm-planning-overview .pm-plan-kicker{display:flex;align-items:center;gap:8px;color:var(--pm-primary);font-size:12px;font-weight:800;letter-spacing:.11em;text-transform:uppercase;margin-bottom:22px}
        .pm-planning-overview .pm-plan-kicker svg{width:16px;height:16px}
        .pm-planning-overview .pm-plan-hero h1{font-size:clamp(34px,4vw,54px);line-height:1.06;letter-spacing:-.035em;margin:0;max-width:900px;color:var(--pm-text)}
        .pm-planning-overview .pm-plan-hero-copy{max-width:880px;margin:18px 0 0;color:var(--pm-text-muted);font-size:15px;line-height:1.7}
        .pm-planning-overview .pm-plan-context{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-top:20px}
        .pm-planning-overview .pm-plan-context .pm-status-chip{min-height:34px;padding:0 11px;background:var(--pm-surface-soft)}
        .pm-planning-overview .pm-plan-context .pm-status-chip:first-child{border-color:var(--pm-info);color:var(--pm-info);background:var(--pm-info-soft)}
        .pm-planning-overview .pm-plan-actions{display:flex;justify-content:flex-end;gap:8px;flex-wrap:wrap;margin-top:18px}
        .pm-planning-overview .pm-plan-attention{background:var(--pm-primary);color:#fff;padding:44px 34px;display:grid;align-content:center;gap:20px}
        .pm-planning-overview .pm-plan-attention-label{display:flex;align-items:center;gap:8px;text-transform:uppercase;letter-spacing:.08em;font-size:12px;font-weight:800}
        .pm-planning-overview .pm-plan-attention-dot{width:10px;height:10px;border-radius:50%;background:var(--pm-warning);box-shadow:0 0 0 6px rgba(255,255,255,.08)}
        .pm-planning-overview .pm-plan-attention strong{font-size:78px;line-height:.9;font-weight:750;letter-spacing:-.04em}
        .pm-planning-overview .pm-plan-attention p{margin:0;line-height:1.6;color:rgba(255,255,255,.82);font-size:13px}
        .pm-planning-overview .pm-plan-attention-grid{display:grid;grid-template-columns:1fr 1fr;border:1px solid rgba(255,255,255,.12)}
        .pm-planning-overview .pm-plan-attention-grid div{padding:14px;border-right:1px solid rgba(255,255,255,.12);background:rgba(255,255,255,.06)}
        .pm-planning-overview .pm-plan-attention-grid div:last-child{border-right:0}
        .pm-planning-overview .pm-plan-attention-grid b{display:block;font-size:18px}
        .pm-planning-overview .pm-plan-attention-grid span{font-size:11px;color:rgba(255,255,255,.8)}
        .pm-planning-overview .pm-plan-signal-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));border:1px solid var(--pm-border);border-radius:var(--pm-radius-card);overflow:hidden;background:var(--pm-surface)}
        .pm-planning-overview .pm-plan-signal{min-height:112px;padding:20px 22px;border-right:1px solid var(--pm-border);display:flex;align-items:center;gap:14px;cursor:pointer;background:transparent;color:inherit;text-align:left}
        .pm-planning-overview .pm-plan-signal:last-child{border-right:0}.pm-planning-overview .pm-plan-signal:hover{background:var(--pm-surface-soft)}
        .pm-planning-overview .pm-plan-signal-icon{width:42px;height:42px;border-radius:8px;display:grid;place-items:center;flex:0 0 auto;background:var(--pm-primary-soft);color:var(--pm-primary)}
        .pm-planning-overview .pm-plan-signal-icon svg{width:20px;height:20px}.pm-planning-overview .pm-plan-signal.is-danger .pm-plan-signal-icon{background:var(--pm-danger-soft);color:var(--pm-danger)}.pm-planning-overview .pm-plan-signal.is-warning .pm-plan-signal-icon{background:var(--pm-warning-soft);color:var(--pm-warning)}
        .pm-planning-overview .pm-plan-signal-copy{display:grid;gap:3px}.pm-planning-overview .pm-plan-signal-copy span{font-size:11px;color:var(--pm-text-muted);font-weight:750;text-transform:uppercase;letter-spacing:.04em}.pm-planning-overview .pm-plan-signal-copy strong{font-size:28px;line-height:1}.pm-planning-overview .pm-plan-signal-copy small{font-size:11px;color:var(--pm-text-muted);font-weight:500}
        .pm-planning-overview .pm-plan-content-grid{display:grid;grid-template-columns:minmax(0,1.25fr) minmax(320px,.75fr);gap:16px;align-items:start}
        .pm-planning-overview .pm-plan-panel{border:1px solid var(--pm-border);border-radius:var(--pm-radius-card);background:var(--pm-surface);overflow:hidden}
        .pm-planning-overview .pm-plan-panel-head{display:flex;align-items:center;justify-content:space-between;gap:14px;padding:16px 18px;border-bottom:1px solid var(--pm-border)}
        .pm-planning-overview .pm-plan-panel-title{display:flex;align-items:center;gap:10px}.pm-planning-overview .pm-plan-panel-title>span{width:34px;height:34px;border-radius:8px;display:grid;place-items:center;background:var(--pm-primary-soft);color:var(--pm-primary)}.pm-planning-overview .pm-plan-panel-title svg{width:18px;height:18px}.pm-planning-overview .pm-plan-panel-title h2{font-size:15px;margin:0}.pm-planning-overview .pm-plan-panel-title p{font-size:11px;color:var(--pm-text-muted);margin:2px 0 0}
        .pm-planning-overview .pm-plan-list{display:grid}.pm-planning-overview .pm-plan-row{display:grid;grid-template-columns:minmax(0,1fr) 170px 110px 100px;gap:12px;align-items:center;padding:13px 18px;border-bottom:1px solid var(--pm-border-soft);min-width:0}.pm-planning-overview .pm-plan-row:last-child{border-bottom:0}.pm-planning-overview .pm-plan-row:hover{background:var(--pm-surface-soft)}.pm-planning-overview .pm-plan-row-main{min-width:0}.pm-planning-overview .pm-plan-row-main strong{display:block;font-size:12px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.pm-planning-overview .pm-plan-row-main span,.pm-planning-overview .pm-plan-row-meta{font-size:11px;color:var(--pm-text-muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.pm-planning-overview .pm-plan-due{font-size:11px;font-weight:700}.pm-planning-overview .pm-plan-due.is-overdue{color:var(--pm-danger)}
        .pm-planning-overview .pm-plan-milestones{display:grid}.pm-planning-overview .pm-plan-milestone{display:grid;grid-template-columns:48px minmax(0,1fr) auto;gap:12px;align-items:center;padding:13px 16px;border-bottom:1px solid var(--pm-border-soft);cursor:pointer}.pm-planning-overview .pm-plan-milestone:last-child{border-bottom:0}.pm-planning-overview .pm-plan-milestone:hover{background:var(--pm-surface-soft)}.pm-planning-overview .pm-plan-date{width:44px;height:44px;border:1px solid var(--pm-border);border-radius:8px;display:grid;place-items:center;align-content:center;background:var(--pm-surface-soft);line-height:1}.pm-planning-overview .pm-plan-date b{font-size:15px}.pm-planning-overview .pm-plan-date span{font-size:9px;color:var(--pm-text-muted);text-transform:uppercase;margin-top:3px}.pm-planning-overview .pm-plan-milestone-main{min-width:0}.pm-planning-overview .pm-plan-milestone-main strong{display:block;font-size:12px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.pm-planning-overview .pm-plan-milestone-main span{display:block;font-size:11px;color:var(--pm-text-muted);margin-top:2px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .pm-planning-overview .pm-plan-empty{padding:28px 18px;text-align:center;color:var(--pm-text-muted);display:grid;gap:6px}.pm-planning-overview .pm-plan-empty strong{color:var(--pm-text)}
        @media(max-width:1240px){.pm-planning-overview .pm-plan-hero{grid-template-columns:1fr 300px}.pm-planning-overview .pm-plan-hero-main{padding:38px 36px}.pm-planning-overview .pm-plan-signal-grid{grid-template-columns:repeat(2,1fr)}.pm-planning-overview .pm-plan-signal:nth-child(2){border-right:0}.pm-planning-overview .pm-plan-signal:nth-child(-n+2){border-bottom:1px solid var(--pm-border)}}
        @media(max-width:900px){.pm-planning-overview .pm-plan-hero{grid-template-columns:1fr}.pm-planning-overview .pm-plan-attention{grid-template-columns:auto 1fr;align-items:center;padding:24px}.pm-planning-overview .pm-plan-attention strong{font-size:54px}.pm-planning-overview .pm-plan-attention-grid{grid-column:1/-1}.pm-planning-overview .pm-plan-content-grid{grid-template-columns:1fr}}
        @media(max-width:680px){.pm-planning-overview{gap:12px}.pm-planning-overview .pm-plan-hero-main{padding:28px 22px}.pm-planning-overview .pm-plan-hero h1{font-size:34px}.pm-planning-overview .pm-plan-actions{justify-content:flex-start}.pm-planning-overview .pm-plan-signal-grid{grid-template-columns:1fr}.pm-planning-overview .pm-plan-signal{border-right:0;border-bottom:1px solid var(--pm-border)}.pm-planning-overview .pm-plan-signal:last-child{border-bottom:0}.pm-planning-overview .pm-plan-row{grid-template-columns:1fr auto}.pm-planning-overview .pm-plan-row-meta{display:none}.pm-planning-overview .pm-plan-row .pm-status-chip{grid-column:1/2;width:max-content}.pm-planning-overview .pm-plan-panel-head{align-items:flex-start}.pm-planning-overview .pm-plan-panel-head .pm-btn{font-size:0;width:36px;padding:0}.pm-planning-overview .pm-plan-panel-head .pm-btn svg{margin:0}}
    </style>

    <section class="pm-plan-hero" aria-labelledby="pmPlanningDecisionTitle">
        <div class="pm-plan-hero-main">
            <div class="pm-plan-kicker"><i data-lucide="target"></i> Planning Control</div>
            <h1 id="pmPlanningDecisionTitle">What needs a decision this week?</h1>
            <p class="pm-plan-hero-copy">Exceptions are ranked before routine activity, using the projects, work, milestones, and ownership already in PMS.</p>
            <div class="pm-plan-context">
                <span class="pm-status-chip"><i data-lucide="shield-check"></i> Portfolio view</span>
                <span class="pm-status-chip"><i data-lucide="calendar-days"></i> <span data-plan-window>Next 7 days</span></span>
                <span class="pm-status-chip"><span data-plan-project-count>0</span>&nbsp;accessible projects</span>
            </div>
            <div class="pm-plan-actions">
                <button class="pm-btn pm-btn-primary" type="button" data-pm-page="timeline"><i data-lucide="panel-top-open"></i> Open timeline</button>
                <button class="pm-btn" type="button" data-pm-page="calendar"><i data-lucide="calendar-days"></i> Calendar</button>
                <button class="pm-btn" type="button" data-pm-action="open-new-project"><i data-lucide="plus"></i> New project</button>
                <button class="pm-btn pm-btn-soft" type="button" data-plan-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
            </div>
        </div>
        <aside class="pm-plan-attention">
            <div class="pm-plan-attention-label"><span class="pm-plan-attention-dot"></span> Requires attention</div>
            <strong data-plan-attention-total>0</strong>
            <p>Planning exceptions across project health, blocked work, reviews, and milestones.</p>
            <div class="pm-plan-attention-grid">
                <div><b data-plan-due-week>0</b><span>due in 7 days</span></div>
                <div><b data-plan-active-projects>0</b><span>active projects</span></div>
            </div>
        </aside>
    </section>

    <div class="pm-plan-signal-grid" aria-label="Planning exception summary">
        <button class="pm-plan-signal is-danger" type="button" data-pm-page="projects"><span class="pm-plan-signal-icon"><i data-lucide="triangle-alert"></i></span><span class="pm-plan-signal-copy"><span>At-risk projects</span><strong data-plan-kpi="risk-projects">0</strong><small>Open the project watchlist</small></span></button>
        <button class="pm-plan-signal is-danger" type="button" data-pm-page="work-items"><span class="pm-plan-signal-icon"><i data-lucide="ban"></i></span><span class="pm-plan-signal-copy"><span>Blocked work</span><strong data-plan-kpi="blocked">0</strong><small><span data-plan-overdue>0</span> other items overdue</small></span></button>
        <button class="pm-plan-signal is-warning" type="button" data-pm-page="work-items"><span class="pm-plan-signal-icon"><i data-lucide="clock-3"></i></span><span class="pm-plan-signal-copy"><span>Pending reviews</span><strong data-plan-kpi="reviews">0</strong><small>Waiting for a decision</small></span></button>
        <button class="pm-plan-signal is-warning" type="button" data-pm-page="milestones"><span class="pm-plan-signal-icon"><i data-lucide="flag"></i></span><span class="pm-plan-signal-copy"><span>Milestones at risk</span><strong data-plan-kpi="milestones">0</strong><small>Delayed, blocked, or overdue</small></span></button>
    </div>

    <div class="pm-plan-content-grid">
        <section class="pm-plan-panel">
            <div class="pm-plan-panel-head">
                <div class="pm-plan-panel-title"><span><i data-lucide="list-todo"></i></span><div><h2>Decision queue</h2><p>Top-ranked exceptions only — use View all for the complete list.</p></div></div>
                <button class="pm-btn pm-btn-soft" type="button" data-pm-page="work-items">View all <i data-lucide="arrow-right"></i></button>
            </div>
            <div class="pm-plan-list" data-plan-decision-list><div class="pm-plan-empty"><strong>Loading decisions</strong><span>Reading current project exceptions…</span></div></div>
        </section>

        <section class="pm-plan-panel">
            <div class="pm-plan-panel-head">
                <div class="pm-plan-panel-title"><span><i data-lucide="flag"></i></span><div><h2>Upcoming milestones</h2><p>Next few checkpoints only — use View all for the complete list.</p></div></div>
                <button class="pm-btn pm-btn-soft" type="button" data-pm-page="milestones">View all <i data-lucide="arrow-right"></i></button>
            </div>
            <div class="pm-plan-milestones" data-plan-milestone-list><div class="pm-plan-empty"><strong>Loading milestones</strong><span>Reading delivery dates…</span></div></div>
        </section>
    </div>

    <script>
    (function(){
        'use strict';
        // The shell re-executes page scripts after replacing innerHTML, where
        // document.currentScript is null. Resolve the root by selector instead.
        var root=document.querySelector('[data-pm-page-root="planning"]');
        var PM=window.ProjectManagement||{};
        if(!root||!PM.apiGet)return;
        var loading=false;
        function esc(v){return String(v==null?'':v).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;')}
        function n(v){v=Number(v||0);return Number.isFinite(v)?v:0}
        function statusKey(v){return String(v||'').toLowerCase().replace(/_/g,' ').trim()}
        function statusClass(v){var k=statusKey(v);if(k.indexOf('block')!==-1||k.indexOf('delay')!==-1||k.indexOf('overdue')!==-1)return'pm-status-blocked';if(k.indexOf('risk')!==-1||k.indexOf('review')!==-1)return'pm-status-warning';if(k.indexOf('progress')!==-1)return'pm-status-info';if(k.indexOf('complete')!==-1||k.indexOf('healthy')!==-1)return'pm-status-active';return''}
        function dateObj(v){if(!v)return null;var d=new Date(String(v).slice(0,10)+'T00:00:00');return isNaN(d.getTime())?null:d}
        function dateLabel(v){var d=dateObj(v);return d?d.toLocaleDateString('en-IN',{day:'2-digit',month:'short'}):'No due date'}
        function monthLabel(v){var d=dateObj(v);return d?d.toLocaleDateString('en-IN',{month:'short'}).toUpperCase():'—'}
        function dayLabel(v){var d=dateObj(v);return d?String(d.getDate()).padStart(2,'0'):'—'}
        function set(sel,val){var el=root.querySelector(sel);if(el)el.textContent=String(val)}
        function render(data){
            data=data||{};var s=data.summary||{},projects=Array.isArray(data.projects)?data.projects:[],work=Array.isArray(data.priority_work)?data.priority_work:[],milestones=Array.isArray(data.milestones)?data.milestones:[];
            // decisions_required is the server's own de-duplicated exception
            // count. Re-adding the four tiles here double-counted an item that
            // was, for example, both blocked and awaiting review.
            var attention=s.decisions_required==null?(n(s.at_risk_projects)+n(s.blocked_work)+n(s.pending_reviews)+n(s.at_risk_milestones)):n(s.decisions_required);
            set('[data-plan-attention-total]',attention);set('[data-plan-due-week]',n(s.due_this_week));set('[data-plan-active-projects]',n(s.active_projects));set('[data-plan-project-count]',n(s.total_projects));
            set('[data-plan-kpi="risk-projects"]',n(s.at_risk_projects));set('[data-plan-kpi="blocked"]',n(s.blocked_work));set('[data-plan-kpi="reviews"]',n(s.pending_reviews));set('[data-plan-kpi="milestones"]',n(s.at_risk_milestones));set('[data-plan-overdue]',n(s.overdue_work));
            // Use the window the server actually counted against. Recomputing it
            // in browser-local time produced a third, different "next 7 days".
            var win=data.planning_window||{},endDate=dateObj(win.end_date);
            set('[data-plan-window]',(win.label||'Next 7 days')+(endDate?' · through '+endDate.toLocaleDateString('en-IN',{day:'2-digit',month:'short',year:'numeric'}):''));
            var decision=root.querySelector('[data-plan-decision-list]');
            // The server already returns a short ranked list. Slicing it again
            // client-side threw away rows that had been fetched for display.
            if(decision){if(!work.length)decision.innerHTML='<div class="pm-plan-empty"><strong>No urgent decisions</strong><span>There are no high-priority, blocked, or near-due work items in your accessible projects.</span></div>';else decision.innerHTML=work.map(function(item){var due=item.due_date||item.due||'',over=Number(item.is_overdue||0)===1,blocked=Number(item.is_blocked||0)===1;return '<button type="button" class="pm-plan-row" data-pm-action="open-work-item-detail" data-work-id="'+esc(item.id||'')+'" data-work-title="'+esc(item.title||'')+'" data-work-code="'+esc(item.code||'')+'" data-work-project="'+esc(item.project_title||'')+'" data-work-project-id="'+esc(item.project_id||'')+'" data-work-type="'+esc(item.type||item.work_type||'Task')+'" data-work-status="'+esc(item.status||'')+'" data-work-priority="'+esc(item.priority||'')+'" data-work-owner="'+esc(item.owner_name||item.owner||'')+'"><span class="pm-plan-row-main"><strong>'+esc(item.title||'Work item')+'</strong><span>'+esc(item.code||'')+'</span></span><span class="pm-plan-row-meta">'+esc(item.project_title||'Project')+'</span><span class="pm-plan-due'+(over?' is-overdue':'')+'">'+esc(over?'Overdue':dateLabel(due))+'</span><span class="pm-status-chip '+statusClass(blocked?'blocked':(item.status||item.priority))+'">'+esc(blocked?'Blocked':(item.status||item.priority||'Open'))+'</span></button>'}).join('')}
            var mlist=root.querySelector('[data-plan-milestone-list]');
            if(mlist){if(!milestones.length)mlist.innerHTML='<div class="pm-plan-empty"><strong>No upcoming milestones</strong><span>Milestones will appear here as projects define delivery checkpoints.</span></div>';else mlist.innerHTML=milestones.map(function(m){return '<button type="button" class="pm-plan-milestone" data-pm-action="open-milestone-detail" data-milestone-id="'+esc(m.id||'')+'"><span class="pm-plan-date"><b>'+esc(dayLabel(m.due_date))+'</b><span>'+esc(monthLabel(m.due_date))+'</span></span><span class="pm-plan-milestone-main"><strong>'+esc(m.title||'Milestone')+'</strong><span>'+esc(m.project_title||'Project')+'</span></span><span class="pm-status-chip '+statusClass(m.health||m.status)+'">'+esc(m.health||m.status||'Planned')+'</span></button>'}).join('')}
            if(PM.initLucide)PM.initLucide();
        }
        function load(){if(loading)return;loading=true;PM.apiGet('dashboard/data').then(render).catch(function(err){var a=root.querySelector('[data-plan-decision-list]'),b=root.querySelector('[data-plan-milestone-list]');var msg=esc(err.message||'Unable to load planning data.');if(a)a.innerHTML='<div class="pm-plan-empty"><strong>Planning data unavailable</strong><span>'+msg+'</span></div>';if(b)b.innerHTML='<div class="pm-plan-empty"><strong>Milestones unavailable</strong><span>'+msg+'</span></div>';if(PM.showToast)PM.showToast('Planning unavailable',err.message||'Unable to load planning data.','danger')}).finally(function(){loading=false})}
        root.addEventListener('click',function(e){if(e.target.closest('[data-plan-refresh]'))load()});
        load();if(PM.initLucide)PM.initLucide();
    }());
    </script>
</section>
