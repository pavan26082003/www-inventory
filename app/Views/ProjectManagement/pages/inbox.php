<section class="pm-ui-page pm-inbox-page" data-pm-page-root="inbox">
    <style>
        .pm-inbox-page{display:flex;flex-direction:column;gap:12px;min-width:0}
        .pm-inbox-page .pm-inbox-head{display:flex;align-items:flex-start;justify-content:space-between;gap:16px}
        .pm-inbox-page .pm-inbox-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
        .pm-inbox-page .pm-inbox-toolbar{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:8px;border:1px solid var(--pm-border);border-radius:var(--pm-radius-card);background:var(--pm-surface)}
        .pm-inbox-page .pm-inbox-tabs{display:flex;gap:4px;align-items:center;min-width:0;overflow-x:auto}
        .pm-inbox-page .pm-inbox-tab{border:1px solid transparent;border-radius:var(--pm-radius-control);background:transparent;color:var(--pm-text-muted);font:inherit;font-size:12px;font-weight:600;padding:7px 10px;white-space:nowrap;cursor:pointer}
        .pm-inbox-page .pm-inbox-tab:hover{background:var(--pm-surface-soft);color:var(--pm-text)}
        .pm-inbox-page .pm-inbox-tab.is-active{border-color:var(--pm-border-strong);background:var(--pm-surface-soft);color:var(--pm-text)}
        .pm-inbox-page .pm-inbox-unread-toggle{display:inline-flex;align-items:center;gap:7px;font-size:12px;color:var(--pm-text-muted);white-space:nowrap}
        .pm-inbox-page .pm-inbox-list{border:1px solid var(--pm-border);border-radius:var(--pm-radius-card);background:var(--pm-surface);overflow:hidden}
        .pm-inbox-page .pm-inbox-item{display:grid;grid-template-columns:36px minmax(0,1fr) auto;gap:10px;align-items:start;width:100%;padding:11px 12px;border:0;border-bottom:1px solid var(--pm-border);background:var(--pm-surface);color:var(--pm-text);text-align:left;font:inherit;cursor:pointer}
        .pm-inbox-page .pm-inbox-item:last-child{border-bottom:0}
        .pm-inbox-page .pm-inbox-item:hover{background:var(--pm-surface-soft)}
        .pm-inbox-page .pm-inbox-item.is-unread{background:var(--pm-primary-soft)}
        .pm-inbox-page .pm-inbox-icon{width:34px;height:34px;display:grid;place-items:center;border:1px solid var(--pm-border);border-radius:var(--pm-radius-control);background:var(--pm-surface-soft);color:var(--pm-primary)}
        .pm-inbox-page .pm-inbox-icon svg{width:16px;height:16px}
        .pm-inbox-page .pm-inbox-copy{min-width:0}
        .pm-inbox-page .pm-inbox-copy strong{display:block;font-size:13px;font-weight:650;line-height:1.35}
        .pm-inbox-page .pm-inbox-copy p{margin:3px 0 0;color:var(--pm-text-muted);font-size:12px;line-height:1.4;overflow-wrap:anywhere}
        .pm-inbox-page .pm-inbox-meta{display:grid;justify-items:end;gap:5px;color:var(--pm-text-muted);font-size:10px;white-space:nowrap}
        .pm-inbox-page .pm-inbox-dot{width:7px;height:7px;border-radius:50%;background:var(--pm-primary)}
        .pm-inbox-page .pm-inbox-empty,.pm-inbox-page .pm-inbox-loading{padding:34px 16px;text-align:center;color:var(--pm-text-muted);font-size:13px}
        .pm-inbox-page .pm-inbox-empty strong{display:block;color:var(--pm-text);font-size:15px;margin-bottom:4px}
        .pm-inbox-page .pm-inbox-footer{display:flex;justify-content:center}
        @media(max-width:760px){.pm-inbox-page .pm-inbox-head{display:block}.pm-inbox-page .pm-inbox-actions{margin-top:10px}.pm-inbox-page .pm-inbox-toolbar{align-items:stretch;flex-direction:column}.pm-inbox-page .pm-inbox-item{grid-template-columns:32px minmax(0,1fr)}.pm-inbox-page .pm-inbox-meta{grid-column:2;display:flex;justify-content:flex-start;align-items:center}.pm-inbox-page .pm-inbox-icon{width:30px;height:30px}}
    </style>

    <header class="pm-ui-page-head pm-inbox-head">
        <div>
            <span class="pm-page-eyebrow">Collaboration</span>
            <h1 class="pm-page-heading">Inbox</h1>
            <p class="pm-page-subtitle">Mentions, assignments, messages and review decisions that need your attention.</p>
        </div>
        <div class="pm-inbox-actions">
            <span class="pm-status-chip pm-status-active"><span data-inbox-unread-count>0</span>&nbsp;unread</span>
            <button class="pm-btn" type="button" data-inbox-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
            <button class="pm-btn pm-btn-primary" type="button" data-inbox-read-all><i data-lucide="check-check"></i> Mark all read</button>
        </div>
    </header>

    <div class="pm-inbox-toolbar">
        <div class="pm-inbox-tabs" role="tablist" aria-label="Inbox categories">
            <button class="pm-inbox-tab is-active" type="button" data-inbox-category="all">All</button>
            <button class="pm-inbox-tab" type="button" data-inbox-category="mentions">Mentions</button>
            <button class="pm-inbox-tab" type="button" data-inbox-category="assignments">Assignments</button>
            <button class="pm-inbox-tab" type="button" data-inbox-category="messages">Messages</button>
            <button class="pm-inbox-tab" type="button" data-inbox-category="reviews">Reviews</button>
            <button class="pm-inbox-tab" type="button" data-inbox-category="updates">Updates</button>
        </div>
        <label class="pm-inbox-unread-toggle"><input type="checkbox" data-inbox-unread-only> Unread only</label>
    </div>

    <div class="pm-inbox-list" data-inbox-list><div class="pm-inbox-loading">Loading Inbox…</div></div>
    <div class="pm-inbox-footer"><button class="pm-btn" type="button" data-inbox-more hidden>Load more</button></div>

    <script>
    (function(){
        'use strict';
        var root=document.querySelector('.pm-inbox-page');if(!root||!window.ProjectManagement)return;
        var PM=window.ProjectManagement,state={category:'all',unreadOnly:false,page:1,items:[],hasMore:false};
        function q(s){return root.querySelector(s)}
        function esc(v){return String(v==null?'':v).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;')}
        function icon(category,type){if(category==='mentions')return'at-sign';if(category==='messages')return'messages-square';if(category==='assignments')return'clipboard-check';if(category==='reviews')return'badge-check';if(type==='comment_reply')return'message-circle-reply';return'bell'}
        function relative(value){if(!value)return'';var d=new Date(String(value).replace(' ','T'));if(isNaN(d.getTime()))return String(value);var s=Math.max(0,Math.floor((Date.now()-d.getTime())/1000));if(s<60)return'now';if(s<3600)return Math.floor(s/60)+'m';if(s<86400)return Math.floor(s/3600)+'h';if(s<604800)return Math.floor(s/86400)+'d';return d.toLocaleDateString()}
        function render(){var box=q('[data-inbox-list]');q('[data-inbox-unread-count]').textContent=Number(((state.summary||{}).unread)||0);if(!state.items.length){box.innerHTML='<div class="pm-inbox-empty"><i data-lucide="inbox"></i><strong>Nothing here right now</strong><span>'+ (state.unreadOnly?'No unread notifications match this filter.':'PMS notifications will appear here when work needs your attention.') +'</span></div>'}else{box.innerHTML=state.items.map(function(n){return '<button class="pm-inbox-item '+(!n.is_read?'is-unread':'')+'" type="button" data-inbox-open="'+esc(n.id)+'" data-notification="'+encodeURIComponent(JSON.stringify(n))+'"><span class="pm-inbox-icon"><i data-lucide="'+icon(n.category,n.type)+'"></i></span><span class="pm-inbox-copy"><strong>'+esc(n.title||'PMS update')+'</strong>'+(n.body?'<p>'+esc(n.body)+'</p>':'')+'</span><span class="pm-inbox-meta">'+(!n.is_read?'<span class="pm-inbox-dot" title="Unread"></span>':'')+'<span>'+esc(relative(n.created_at))+'</span></span></button>'}).join('')};q('[data-inbox-more]').hidden=!state.hasMore;if(PM.initLucide)PM.initLucide()}
        function load(reset){if(reset){state.page=1;state.items=[];q('[data-inbox-list]').innerHTML='<div class="pm-inbox-loading">Loading Inbox…</div>'}var url='notifications/inbox?category='+encodeURIComponent(state.category)+'&unread_only='+(state.unreadOnly?1:0)+'&page='+state.page+'&limit=40';return PM.apiGet(url).then(function(data){var rows=Array.isArray(data.notifications)?data.notifications:[];state.items=reset?rows:state.items.concat(rows);state.hasMore=Number(((data.pagination||{}).has_more)||0)===1;state.summary=data.summary||{};render();if(typeof PM.refreshNotifications==='function')PM.refreshNotifications(false)}).catch(function(err){q('[data-inbox-list]').innerHTML='<div class="pm-inbox-empty"><strong>Inbox unavailable</strong><span>'+esc(err.message||'Unable to load PMS notifications.')+'</span></div>'})}
        root.addEventListener('click',function(e){var tab=e.target.closest('[data-inbox-category]');if(tab){state.category=tab.getAttribute('data-inbox-category')||'all';root.querySelectorAll('[data-inbox-category]').forEach(function(x){x.classList.toggle('is-active',x===tab)});load(true);return}if(e.target.closest('[data-inbox-refresh]')){load(true);return}if(e.target.closest('[data-inbox-read-all]')){PM.apiPost('notifications/read-all',{category:state.category}).then(function(){load(true)});return}if(e.target.closest('[data-inbox-more]')){state.page+=1;load(false);return}var open=e.target.closest('[data-inbox-open]');if(open){var n={};try{n=JSON.parse(decodeURIComponent(open.getAttribute('data-notification')||''))}catch(ignore){};if(typeof PM.openNotification==='function')PM.openNotification(n);return}});
        q('[data-inbox-unread-only]').addEventListener('change',function(e){state.unreadOnly=!!e.target.checked;load(true)});
        load(true);
    }());
    </script>
</section>
