<?php
/**
 * Team Appraisals — Review Queue + Team Results (inlined; no parts/).
 * PHP 7.4.33 compatible.
 */
if (!function_exists('hrms_ta_e')) {
    function hrms_ta_e($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
}
$ws = isset($appraisal_workspace) && is_array($appraisal_workspace) ? $appraisal_workspace : array();
$tabs = isset($ws['tabs']) && is_array($ws['tabs']) ? $ws['tabs'] : array();
$active = (string) ($ws['active_tab'] ?? 'queue');
$allowed = array();
foreach ($tabs as $t) { if (!empty($t['id'])) { $allowed[(string) $t['id']] = true; } }
if (empty($allowed)) { $allowed = array('queue' => true, 'results' => true); }
if ($active === '' || empty($allowed[$active])) { $keys = array_keys($allowed); $active = (string) $keys[0]; }
$workspace_embed = true;
$labels = array('queue' => 'Review Queue', 'results' => 'Team Results');
$icons = array('queue' => 'list-checks', 'results' => 'award');
?>
<section class="erp-page appraisal-team-appraisals-page" data-ta-page data-ta-active="<?= hrms_ta_e($active); ?>" data-ta-route="team-appraisals">
<style>
.appraisal-team-appraisals-page{--ta-workspace-height:clamp(38rem,68vh,52rem);gap:1rem;overflow-x:clip;max-width:1440px;margin:0 auto}
.appraisal-team-appraisals-page *{min-width:0;box-sizing:border-box}
.appraisal-team-appraisals-page .ta-icon{width:2.25rem;height:2.25rem;border-radius:8px;display:grid;place-items:center;color:var(--ems-purple);background:var(--ems-purple-soft);flex:0 0 auto}
.appraisal-team-appraisals-page .erp-page-hero-copy{display:flex;align-items:flex-start;gap:.875rem}
.appraisal-team-appraisals-page .ta-tabs{display:flex;flex-wrap:wrap;gap:6px;padding:6px;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card)}
.appraisal-team-appraisals-page .ta-tab{min-height:34px;padding:0 12px;border:0;border-radius:6px;background:transparent;color:var(--ems-muted);font-size:.8125rem;font-weight:500;cursor:pointer;display:inline-flex;align-items:center;gap:.4rem}
.appraisal-team-appraisals-page .ta-tab:hover{background:var(--ems-control-hover-bg);color:var(--ems-primary)}
.appraisal-team-appraisals-page .ta-tab.is-active{background:var(--ems-primary-gradient);color:var(--ems-surface)}
.appraisal-team-appraisals-page .ta-body>.erp-page{gap:.875rem;max-width:none;margin:0;padding:0}
.appraisal-team-appraisals-page .ta-body>.erp-page>.erp-page-hero{display:none}
@media(max-width:640px){.appraisal-team-appraisals-page .ta-tabs{flex-direction:column}.appraisal-team-appraisals-page .ta-tab{width:100%}}
</style>
<header class="erp-page-hero">
    <div class="erp-page-hero-copy">
        <span class="ta-icon"><i data-lucide="users-round"></i></span>
        <div>
            <span class="erp-page-eyebrow">Manager workspace</span>
            <h2 class="erp-page-title">Team Appraisals</h2>
            <p class="erp-page-desc">Review team submissions, complete manager ratings, and view published team results.</p>
        </div>
    </div>
</header>
<?php if (count($allowed) > 1): ?>
<nav class="ta-tabs" role="tablist" aria-label="Team Appraisals sections">
<?php foreach ($allowed as $tid => $_on): ?>
<button type="button" class="ta-tab<?= $active === $tid ? ' is-active' : ''; ?>" data-ws-switch-tab="<?= hrms_ta_e($tid); ?>"><i data-lucide="<?= hrms_ta_e($icons[$tid] ?? 'circle'); ?>"></i> <?= hrms_ta_e($labels[$tid] ?? $tid); ?></button>
<?php endforeach; ?>
</nav>
<?php endif; ?><div class="ta-body">
<?php if ($active === 'results'): ?>
<?php
$ctx = isset($context) && is_array($context) ? $context : array();
?>
<section class="erp-page appraisal-results-page" data-appraisal-results-page>
  <style>
    .appraisal-results-page{gap:1rem;overflow-x:clip}.appraisal-results-page .ar-notification-panel{display:none!important}.appraisal-results-page *{min-width:0}.appraisal-results-page .ar-hero-row{display:flex;align-items:center;gap:.8rem}.appraisal-results-page .ar-icon{width:2.75rem;height:2.75rem;border-radius:8px;display:grid;place-items:center;background:var(--ems-blue-soft);color:var(--ems-blue);flex:0 0 auto}.appraisal-results-page .erp-kpi{position:relative;grid-template-columns:1fr auto;align-items:start;min-height:5.75rem}.appraisal-results-page .erp-kpi .ar-kpi-icon{width:2.25rem;height:2.25rem;border-radius:8px;display:grid;place-items:center}.appraisal-results-page .ar-kpi-icon.blue{background:var(--ems-blue-soft);color:var(--ems-blue)}.appraisal-results-page .ar-kpi-icon.green{background:var(--ems-green-soft);color:var(--ems-green)}.appraisal-results-page .ar-kpi-icon.orange{background:var(--ems-orange-soft);color:var(--ems-orange)}.appraisal-results-page .ar-kpi-icon.purple{background:var(--ems-purple-soft);color:var(--ems-purple)}.appraisal-results-page .ar-kpi-icon.red{background:var(--ems-red-soft);color:var(--ems-red)}.appraisal-results-page .ar-kpi-copy{display:grid;gap:.32rem}.appraisal-results-page .ar-kpi-copy .erp-kpi-value{font-size:1.55rem}.ar-results-grid{display:grid;grid-template-columns:minmax(18rem,20rem) minmax(0,1fr);gap:.875rem;align-items:stretch;height:var(--ta-workspace-height);min-height:38rem;max-height:52rem}.ar-results-grid>.erp-card{height:100%;min-height:0;display:flex;flex-direction:column;overflow:hidden}.ar-results-grid>.erp-card>.erp-card-head{flex:0 0 auto}.ar-list{display:grid;align-content:start;grid-auto-rows:max-content;gap:.65rem;flex:1;min-height:0;max-height:none;overflow-y:auto;overflow-x:hidden;padding:.15rem .3rem .5rem .05rem;overscroll-behavior:contain}.ar-list::-webkit-scrollbar,.ar-detail-scroll::-webkit-scrollbar{width:5px;height:5px}.ar-list::-webkit-scrollbar-thumb,.ar-detail-scroll::-webkit-scrollbar-thumb{background:color-mix(in srgb,var(--ems-muted-2) 42%,transparent);border-radius:8px}.ar-result-card{height:auto;align-self:start;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);padding:.85rem;display:grid;gap:.65rem;text-align:left;width:100%;cursor:pointer;transition:border-color .16s ease,background .16s ease}.ar-result-card:hover,.ar-result-card.active{border-color:var(--ems-blue);background:var(--ems-blue-soft)}.ar-result-top{display:flex;align-items:flex-start;justify-content:space-between;gap:.75rem}.ar-result-name{display:grid;gap:.15rem}.ar-result-name strong{font-size:.92rem;font-weight:600;color:var(--ems-text-deep)}.ar-result-name span{font-size:.75rem;font-weight:500;color:var(--ems-muted)}.ar-mini-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:.45rem}.ar-mini{border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface);padding:.55rem}.ar-mini small{display:block;font-size:.62rem;text-transform:uppercase;letter-spacing:.04em;color:var(--ems-muted);font-weight:600}.ar-mini strong{display:block;margin-top:.2rem;font-size:.85rem;font-weight:600;color:var(--ems-text-deep)}.ar-detail-scroll{flex:1;min-height:0;max-height:none;overflow-y:auto;overflow-x:hidden;padding:.05rem .35rem .75rem .05rem;overscroll-behavior:contain}.ar-profile{display:flex;gap:.8rem;align-items:flex-start;padding:.9rem;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface-soft)}.ar-avatar{width:2.75rem;height:2.75rem;border-radius:8px;background:var(--ems-primary-gradient);color:var(--ems-surface);display:grid;place-items:center;font-weight:600}.ar-profile-main{flex:1;display:grid;gap:.25rem}.ar-profile-main h3{font-size:1rem;font-weight:600;color:var(--ems-text-deep);margin:0}.ar-profile-main p{font-size:.78rem;color:var(--ems-muted);margin:0}.ar-score-grid{display:grid;grid-template-columns:repeat(4,minmax(120px,1fr));gap:.6rem;margin-top:.75rem}.ar-score{border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface);padding:.75rem}.ar-score span{font-size:.68rem;text-transform:uppercase;letter-spacing:.04em;color:var(--ems-muted);font-weight:600}.ar-score strong{display:block;margin-top:.2rem;font-size:1.15rem;color:var(--ems-text-deep);font-weight:600}.ar-notes{display:grid;gap:.7rem;margin-top:.9rem}.ar-note{border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface);padding:.85rem}.ar-note h4{font-size:.8rem;color:var(--ems-text-deep);font-weight:600;margin:0 0 .35rem}.ar-note p{font-size:.8rem;color:var(--ems-muted);line-height:1.55;margin:0;white-space:pre-wrap}.ar-answer-grid{display:grid;grid-template-columns:1fr 1fr;gap:.75rem;margin-top:.9rem}.ar-answer-card{border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface);padding:.85rem}.ar-answer-card h4{font-size:.82rem;margin:0 0 .65rem;color:var(--ems-text-deep);font-weight:600}.ar-answer-list{display:grid;gap:.55rem}.ar-answer-item{border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface-soft);padding:.65rem}.ar-answer-item strong{display:block;font-size:.78rem;color:var(--ems-text-deep);font-weight:600}.ar-answer-item span{display:block;margin-top:.25rem;font-size:.75rem;color:var(--ems-muted);line-height:1.45}.ar-breakdown{display:grid;gap:.55rem;margin-top:.9rem;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface);padding:.85rem}.ar-breakdown h4{margin:0;font-size:.82rem;color:var(--ems-text-deep);font-weight:600}.ar-breakdown-row{display:grid;grid-template-columns:minmax(0,1fr) 70px 70px;gap:.6rem;align-items:center}.ar-breakdown-row.is-excluded{opacity:.55}.ar-breakdown-row span{font-size:.76rem;color:var(--ems-muted);font-weight:600}.ar-breakbar-progress{width:100%;height:.45rem;border:0;border-radius:5px;overflow:hidden;appearance:none;accent-color:var(--ems-primary);background:var(--ems-surface-soft)}.ar-breakbar-progress::-webkit-progress-bar{background:var(--ems-surface-soft);border:1px solid var(--ems-border-light);border-radius:5px}.ar-breakbar-progress::-webkit-progress-value{background:var(--ems-primary-gradient);border-radius:5px}.ar-breakbar-progress::-moz-progress-bar{background:var(--ems-primary);border-radius:5px}.ar-detail-actions{display:flex;gap:.5rem;justify-content:flex-end;flex-wrap:wrap;margin-top:.9rem;padding-top:.8rem;border-top:1px solid var(--ems-border-light)}.ar-recommendation-list{display:grid;gap:.45rem}.ar-recommendation-item{display:flex;justify-content:space-between;gap:.75rem;align-items:flex-start;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface-soft);padding:.6rem .65rem}.ar-recommendation-item strong{display:block;font-size:.78rem;color:var(--ems-text-deep);font-weight:600}.ar-recommendation-item span,.ar-recommendation-item em{display:block;margin-top:.14rem;color:var(--ems-muted);font-size:.72rem;font-weight:500;font-style:normal;line-height:1.4}.ar-evidence-list{display:grid;gap:.35rem;margin-top:.45rem}.ar-evidence-link{display:inline-flex;align-items:center;gap:.35rem;width:fit-content;max-width:100%;padding:.32rem .45rem;border-radius:5px;background:var(--ems-blue-soft);color:var(--ems-blue);font-size:.7rem;font-weight:600;text-decoration:none;overflow-wrap:anywhere}.ar-letter-list{display:grid;gap:.45rem}.ar-letter-item{display:flex;align-items:flex-start;justify-content:space-between;gap:.75rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface-soft);padding:.6rem .65rem}.ar-letter-item strong{display:block;font-size:.78rem;color:var(--ems-text-deep);font-weight:600}.ar-letter-item span{display:block;margin-top:.15rem;font-size:.72rem;color:var(--ems-muted);font-weight:500}.ar-letter-item a{color:var(--ems-blue);font-size:.72rem;font-weight:600;text-decoration:none}.ar-letter-generate{display:inline-grid;grid-template-columns:minmax(150px,210px) auto;gap:.45rem;align-items:center}.ar-ack-form{display:grid;gap:.55rem;margin-top:.65rem}.ar-ack-form textarea{width:100%;min-height:4.5rem;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-control-bg);color:var(--ems-text-deep);padding:.65rem .75rem;font:inherit;font-size:.8rem;font-weight:500;resize:vertical}.ar-ack-form textarea:focus{outline:0;border-color:var(--ems-border-focus);box-shadow:var(--ems-shadow-focus);background:var(--ems-surface)}.ar-ack-line{display:flex;align-items:center;justify-content:space-between;gap:.65rem;flex-wrap:wrap}.ar-action-list{display:grid;gap:.45rem}.ar-action-item{display:flex;align-items:flex-start;justify-content:space-between;gap:.75rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface-soft);padding:.6rem .65rem}.ar-action-item strong{display:block;font-size:.78rem;color:var(--ems-text-deep);font-weight:600}.ar-action-item span{display:block;margin-top:.15rem;font-size:.72rem;color:var(--ems-muted);font-weight:500;line-height:1.4}.ar-action-item em{font-style:normal;font-size:.7rem;font-weight:600;border-radius:5px;padding:.18rem .45rem;background:var(--ems-blue-soft);color:var(--ems-blue);white-space:normal;overflow-wrap:anywhere}
.ar-result-name,.ar-result-name strong,.ar-result-name span,.ar-letter-item,.ar-letter-item strong,.ar-letter-item span,.appraisal-results-page .erp-chip{overflow-wrap:anywhere;min-width:0;white-space:normal}
.ar-answer-item strong,.ar-answer-item span,.ar-answer-item small{overflow-wrap:anywhere;min-width:0;white-space:normal}
.ar-disclosure>summary{display:flex;align-items:center;justify-content:space-between;gap:.65rem;cursor:pointer;list-style:none}
.ar-disclosure>summary::-webkit-details-marker{display:none}.ar-notification-panel{border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);padding:.9rem;display:grid;gap:.75rem}.ar-notification-head{display:flex;align-items:center;justify-content:space-between;gap:.75rem;flex-wrap:wrap}.ar-notification-title{display:grid;gap:.12rem}.ar-notification-title strong{font-size:.9rem;color:var(--ems-text-deep);font-weight:600}.ar-notification-title span{font-size:.75rem;color:var(--ems-muted);font-weight:500}.ar-notification-list{display:grid;gap:.45rem}.ar-notification-item{border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface-soft);padding:.65rem;display:grid;gap:.3rem}.ar-notification-item.unread{border-color:var(--ems-blue);background:var(--ems-blue-soft)}.ar-notification-item strong{font-size:.78rem;color:var(--ems-text-deep);font-weight:600}.ar-notification-item span{font-size:.72rem;color:var(--ems-muted);line-height:1.4}.ar-notification-actions{display:flex;align-items:center;justify-content:space-between;gap:.5rem;flex-wrap:wrap}.ar-link-btn{border:0;background:transparent;color:var(--ems-blue);font:inherit;font-size:.72rem;font-weight:600;cursor:pointer;padding:0;text-decoration:none}@media(max-width:1050px){.ar-results-grid{grid-template-columns:1fr;height:auto;min-height:0;max-height:none}.ar-results-grid>.erp-card{height:clamp(28rem,62vh,38rem)}.ar-list,.ar-detail-scroll{max-height:none}.ar-score-grid{grid-template-columns:repeat(2,minmax(120px,1fr))}}@media(max-width:680px){.ar-mini-grid,.ar-score-grid,.ar-answer-grid{grid-template-columns:1fr}}
  </style>

  <header class="erp-page-hero">
    <div class="erp-page-hero-copy">
      <div class="ar-hero-row"><span class="ar-icon"><i data-lucide="award"></i></span><div><span class="erp-page-eyebrow">RESULTS</span><h1 class="erp-page-title">Team Results</h1><p class="erp-page-desc">Review published appraisal outcomes for employees within your permitted team scope.</p></div></div>
    </div>
    <div class="erp-page-actions"><button class="erp-btn" type="button" data-ar-export><i data-lucide="download"></i> Export CSV</button><button class="erp-btn" type="button" data-ar-reload><i data-lucide="refresh-cw"></i> Reload</button></div>
  </header>

  <section class="erp-kpi-grid" data-ar-kpis></section>

  <section class="ar-notification-panel" data-ar-notification-panel>
    <div class="ar-notification-head">
      <div class="ar-notification-title"><strong>Workflow Notifications & Audit</strong><span data-ar-notification-summary>Recent appraisal workflow updates will appear here.</span></div>
      <button class="erp-btn" type="button" data-ar-mark-notifications><i data-lucide="check-check"></i> Mark read</button>
    </div>
    <div class="ar-notification-list" data-ar-notifications><div class="erp-empty">No notifications yet.</div></div>
  </section>

  <form class="erp-toolbar" data-ar-filter>
    <div class="erp-field"><label>Search employee</label><input class="erp-input" name="q" placeholder="Search employee, code, cycle..."></div>
    <div class="erp-field"><label>Status</label><select class="erp-select" name="status"><option value="all">All status</option><option value="published">Published</option><option value="locked">Locked</option></select></div>
    <button class="erp-btn primary" type="submit"><i data-lucide="filter"></i> Apply</button>
    <button class="erp-btn" type="button" data-ar-clear><i data-lucide="x"></i> Clear</button>
  </form>

  <section class="ar-results-grid">
    <article class="erp-card">
      <div class="erp-card-head"><div><h2 class="erp-card-title"><i data-lucide="users-round"></i> Team Members</h2><p class="erp-card-note" data-ar-scope>Scoped final results.</p></div><span class="erp-chip blue" data-ar-count>0 shown</span></div>
      <div class="ar-list" data-ar-list><?= view('Hrms/partials/route-loader', ['loader_compact' => true, 'loader_label' => 'Loading final results']); ?></div>
    </article>
    <article class="erp-card">
      <div class="erp-card-head"><div><h2 class="erp-card-title"><i data-lucide="file-badge"></i> Result Preview</h2><p class="erp-card-note">Read-only published outcome, feedback, documents, and detailed review.</p></div><span class="erp-chip slate" data-ar-preview-chip>Preview</span></div>
      <div class="ar-detail-scroll" data-ar-detail><div class="erp-empty">Select a result to preview.</div></div>
    </article>
  </section>

  <div class="erp-toast" data-ar-toast></div>
  <script>
  (function(){
    var root=document.querySelector('[data-appraisal-results-page]'); if(!root||root.dataset.ready==='1') return; root.dataset.ready='1';
    var initialResultId=parseInt(new URLSearchParams(window.location.search||'').get('result_id')||'0',10)||0;
    var state={rows:[],selected:null,canPublish:false,filters:{q:'',status:'all'},notifications:{enabled:false,rows:[],unread_count:0}};
    function api(path){var base=String((window.HRMS_ADMIN&&window.HRMS_ADMIN.baseUrl)||(document.body&&document.body.dataset.baseUrl)||'').replace(/\/+$/,'');if(base.indexOf('/index.php')!==-1)return base+path;if(location.pathname.indexOf('/index.php/')!==-1)return location.pathname.split('/index.php/')[0]+'/index.php'+path;return base+path;}
    function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c];});}
    function toast(msg,type){var el=root.querySelector('[data-ar-toast]'); if(!el)return; el.textContent=msg; el.classList.toggle('error',type==='error'); el.classList.add('show'); setTimeout(function(){el.classList.remove('show')},3200);}
    function chip(status){var s=String(status||'').toLowerCase();var c=s==='published'?'emerald':(s==='finalized'?'blue':(s==='locked'?'violet':'slate'));return '<span class="erp-chip '+c+'">'+esc(s==='locked'?'Published & Locked':label(status))+'</span>';}
    function label(v){return String(v||'').replace(/_/g,' ').replace(/\b\w/g,function(m){return m.toUpperCase()});}
    function initials(name){return String(name||'U').trim().split(/\s+/).slice(0,2).map(function(x){return x.charAt(0).toUpperCase()}).join('')||'U';}
    function fetchJson(url,opts){opts=opts||{};opts.credentials='same-origin';opts.headers=Object.assign({'X-Requested-With':'XMLHttpRequest','Accept':'application/json'},opts.headers||{});return fetch(url,opts).then(function(r){return r.text().then(function(t){var j={};try{j=t?JSON.parse(t):{}}catch(e){} if(!r.ok||j.success===false)throw new Error((j&&j.message)||('Request failed '+r.status));return j;});});}
    function load(extra){extra=extra||{};var q=new URLSearchParams();Object.keys(state.filters).forEach(function(k){if(state.filters[k])q.set(k,state.filters[k]);});Object.keys(extra).forEach(function(k){if(extra[k])q.set(k,extra[k]);});return fetchJson(api('/hrms/admin/appraisals/team-results-data')+'?'+q.toString()).then(function(j){var d=j.data||{};state.rows=d.rows||[];state.selected=d.selected_result||null;state.notifications=d.notifications||{enabled:false,rows:[],unread_count:0};render(d);}).catch(function(e){root.querySelector('[data-ar-list]').innerHTML='<div class="erp-empty">Unable to load final results.</div>';toast(e.message,'error');});}
    function render(d){renderKpis(d.summary||{});renderNotifications(state.notifications||{});root.querySelector('[data-ar-count]').textContent=(state.rows.length)+' shown';root.querySelector('[data-ar-scope]').textContent=d.scope||'Scoped final results.';root.querySelector('[data-ar-preview-chip]').textContent=state.selected?(state.selected.status_label||label(state.selected.status)):'Preview';renderList();renderDetail(); if(window.lucide) window.lucide.createIcons();}
    function renderNotifications(n){var list=root.querySelector('[data-ar-notifications]');var summary=root.querySelector('[data-ar-notification-summary]');var btn=root.querySelector('[data-ar-mark-notifications]');if(!n||!n.enabled){list.innerHTML='<div class="erp-empty">Team appraisal notifications are not available yet.</div>';summary.textContent='No notification feed available.';btn.style.display='none';return;}btn.style.display='inline-flex';var rows=n.rows||[];summary.textContent=(n.unread_count||0)+' unread · '+rows.length+' recent updates';if(!rows.length){list.innerHTML='<div class="erp-empty">No team result updates yet.</div>';return;}list.innerHTML=rows.map(function(x){return '<div class="ar-notification-item '+(!x.is_read?'unread':'')+'"><div class="ar-notification-actions"><strong>'+esc(x.title||'Appraisal update')+'</strong><span>'+esc(x.created_at_label||'')+'</span></div><span>'+esc(x.message||'')+'</span><div class="ar-notification-actions"><span>'+esc(x.notification_type_label||'Workflow')+'</span>'+(!x.is_read?'<button type="button" class="ar-link-btn" data-mark-notification="'+esc(x.id)+'">Mark read</button>':'<span>Read</span>')+'</div></div>';}).join('');}
    function renderKpis(s){var published=parseInt(s.published_results||0,10)||0;var acked=parseInt(s.acknowledged_results||0,10)||0;var pending=(s.pending_ack_results!=null)?(parseInt(s.pending_ack_results,10)||0):Math.max(0,published-acked);var cards=[['PUBLISHED',published,'Published team outcomes','send','green'],['ACKNOWLEDGED',acked,'Employee confirmed','badge-check','green'],['PENDING ACK',pending,'Awaiting employee action','clock-3','orange'],['TOTAL',s.total_results||0,'Team result records','users-round','blue']];root.querySelector('[data-ar-kpis]').innerHTML=cards.map(function(c){return '<article class="erp-kpi"><div class="ar-kpi-copy"><span class="erp-kpi-label">'+esc(c[0])+'</span><strong class="erp-kpi-value">'+esc(c[1])+'</strong><span class="erp-kpi-note">'+esc(c[2])+'</span></div><span class="ar-kpi-icon '+c[4]+'"><i data-lucide="'+c[3]+'"></i></span></article>';}).join('');}
    function renderList(){var wrap=root.querySelector('[data-ar-list]');if(!state.rows.length){wrap.innerHTML='<div class="erp-empty">No published team results found for the selected filters.</div>';return;}wrap.innerHTML=state.rows.map(function(r){return '<button type="button" class="ar-result-card '+(state.selected&&state.selected.id==r.id?'active':'')+'" data-result-id="'+esc(r.id)+'"><div class="ar-result-top"><div class="ar-result-name"><strong>'+esc(r.employee_name||'Employee')+'</strong><span>'+esc((r.employee_code||'')+' · '+(r.cycle_name||''))+'</span></div>'+chip(r.status)+'</div><div class="ar-mini-grid"><div class="ar-mini"><small>Grade</small><strong>'+esc(r.final_grade||'—')+'</strong></div><div class="ar-mini"><small>Rating</small><strong>'+esc(r.final_rating||'—')+'</strong></div><div class="ar-mini"><small>Score</small><strong>'+esc(r.final_score!=null?r.final_score+'%':'—')+'</strong></div></div></button>';}).join('');}
    function attendanceHtml(e){e=e||{};if(!e.has_data){return '<div class="ar-note"><h4>Attendance evidence</h4><p>'+esc(e.message||'No attendance data found for the review period.')+'</p></div>'}return '<div class="ar-note"><h4>Attendance evidence</h4><p>Score '+esc(e.attendance_evidence_score||0)+' · Attendance '+esc(e.attendance_percentage||0)+'% · Present '+esc(e.present_days||0)+'/'+esc(e.working_days||0)+' · Late '+esc(e.late_days||0)+' · Absent '+esc(e.absent_days||0)+' · Missed punch '+esc(e.missed_punch_days||0)+'</p></div>'}
    function recommendationHtml(r){var rec=r.recommendations||[];if(!rec.length){return '<div class="ar-note"><h4>Structured Recommendations</h4><p>Promotion: '+esc(r.promotion_recommendation_label||'None')+' · PIP: '+esc(r.pip_recommendation_label||'None')+'</p></div>'}return '<div class="ar-note"><h4>Structured Recommendations</h4><div class="ar-recommendation-list">'+rec.map(function(x){var side=[x.source_label||label(x.source_key),x.recommendation_status_label||label(x.recommendation_status)].filter(Boolean).join(' · ');return '<div class="ar-recommendation-item"><span><strong>'+esc(x.recommendation_type_label||label(x.recommendation_type))+'</strong><em>'+esc(x.recommendation_detail_label||'No extra details provided')+'</em></span><span>'+esc(side)+'</span></div>';}).join('')+'</div></div>';}
    function lettersHtml(r){var letters=r.letters||[];if(!letters.length){return '<div class="ar-note"><h4>Generated Letters</h4><p>No generated letters are available for this result.</p></div>';}return '<div class="ar-note"><h4>Generated Letters</h4><div class="ar-letter-list">'+letters.map(function(x){var links=[];if(x.preview_url)links.push('<a href="'+esc(x.preview_url)+'" target="_blank" rel="noopener">Preview</a>');if(x.download_url)links.push('<a href="'+esc(x.download_url)+'" target="_blank" rel="noopener">Download</a>');return '<div class="ar-letter-item"><span><strong>'+esc(x.letter_title||x.letter_type_label||'Appraisal Letter')+'</strong><span>'+esc((x.letter_no||'')+' · v'+(x.version_no||1)+' · '+(x.status_label||x.status||'')+' · '+(x.generated_at_label||''))+'</span></span><span>'+(links.length?links.join(' · '):'')+'</span></div>';}).join('')+'</div></div>';}
    function acknowledgementHtml(r){var ack=r.acknowledgement||{};if(!ack.enabled){return '<div class="ar-note"><h4>Employee acknowledgement</h4><p>Acknowledgement is not enabled for this result.</p></div>';}if(ack.acknowledged){return '<div class="ar-note"><div class="ar-ack-line"><h4>Employee acknowledgement</h4><span class="erp-chip green">Acknowledged</span></div><p>Acknowledged on '+esc(ack.acknowledged_at_label||'')+(ack.acknowledgement_note?'\nNote: '+esc(ack.acknowledgement_note):'')+'</p></div>';}return '<div class="ar-note"><div class="ar-ack-line"><h4>Employee acknowledgement</h4><span class="erp-chip orange">Pending employee action</span></div><p>The employee has not acknowledged this published result yet.</p></div>';}
    
    function publishNote(r){var lines=[];if(r.published_at_label&&r.published_at_label!=='Not set')lines.push('Published: '+r.published_at_label);else lines.push('This result is not published yet.');if(r.locked_at_label&&r.locked_at_label!=='Not set')lines.push('Closed: '+r.locked_at_label);return lines.join('\n');}
    function countReviewQuestions(r){var selfRows=r.self_review_answers||[],managerRows=r.manager_review_answers||[],ids=Object.create(null);function track(rows){rows.forEach(function(a){var id=a.question_id!=null?String(a.question_id):(a.question_text?String(a.question_text):'');if(id)ids[id]=true;});}track(selfRows);track(managerRows);return Object.keys(ids).length;}
    function renderDetail(){var r=state.selected;var el=root.querySelector('[data-ar-detail]');if(!r){el.innerHTML='<div class="erp-empty">Select a team member to view the result.</div>';return;}el.innerHTML='<div class="ar-profile"><span class="ar-avatar">'+esc(initials(r.employee_name))+'</span><div class="ar-profile-main"><h3>'+esc(r.employee_name||'Employee')+'</h3><p>'+esc((r.employee_code||'')+' · '+(r.department_name||'No Department')+' · '+(r.designation_name||'Employee'))+'</p><p>'+esc(r.cycle_name||'')+' · '+esc(r.review_period_label||'')+'</p></div>'+chip(r.status)+'</div><div class="ar-score-grid"><div class="ar-score"><span>Final grade</span><strong>'+esc(r.final_grade||'—')+'</strong></div><div class="ar-score"><span>Final rating</span><strong>'+esc(r.final_rating!=null?r.final_rating:'—')+'</strong></div><div class="ar-score"><span>Final score</span><strong>'+esc(r.final_score!=null?r.final_score+'%':'—')+'</strong></div><div class="ar-score"><span>Evidence</span><strong>'+esc((r.evidence_count||0)+' files')+'</strong></div></div><div class="ar-notes"><div class="ar-note"><h4>Result status</h4><p>'+esc(publishNote(r))+'</p></div><div class="ar-note"><h4>Manager comments</h4><p>'+esc(r.manager_comments||'No manager comments recorded.')+'</p></div><div class="ar-note"><h4>HR summary</h4><p>'+esc(r.hr_comments||r.result_summary||'No HR summary recorded.')+'</p></div>'+recommendationHtml(r)+'</div>'+breakdownDetails(r)+answersHtml(r)+lettersDetails(r)+acknowledgementDetails(r)+attendanceDetails(r.attendance_evidence);}
    function breakdownDetails(r){return '<details class="ar-note ar-disclosure"><summary><strong>Score breakdown</strong></summary>'+breakdownInner(r)+'</details>';}
    function breakdownInner(r){var rows=r.score_breakdown||[];var note=r.attendance_exclusion_reason||'';if(!rows.length){return '<div class="erp-empty">No score breakdown stored for this result yet. Finalize again from HR Calibration to regenerate it.</div>';}return (note?'<p class="erp-card-note">'+esc(note)+'</p>':'')+'<div class="ar-breakdown">'+rows.map(function(x){var score=parseFloat(x.score||0)||0;var weight=parseFloat(x.weight||0)||0;var excluded=!!x.excluded;return '<div class="ar-breakdown-row'+(excluded?' is-excluded':'')+'"><div><span>'+esc(x.label||x.key||'Score')+(excluded?' (excluded)':'')+'</span><progress class="ar-breakbar-progress" max="100" value="'+Math.max(0,Math.min(100,score))+'"></progress></div><span>'+score.toFixed(1)+'%</span><span>'+weight.toFixed(0)+'%</span></div>'}).join('')+'</div>';}
    function breakdownHtml(r){return '<div class="ar-breakdown"><h4>Score breakdown</h4>'+breakdownInner(r)+'</div>';}
    function lettersDetails(r){var letters=r.letters||[];var body=!letters.length?'<p>No generated letters are available for this result.</p>':'<div class="ar-letter-list">'+letters.map(function(x){var links=[];if(x.preview_url)links.push('<a href="'+esc(x.preview_url)+'" target="_blank" rel="noopener">Preview</a>');if(x.download_url)links.push('<a href="'+esc(x.download_url)+'" target="_blank" rel="noopener">Download</a>');return '<div class="ar-letter-item"><span><strong>'+esc(x.letter_title||x.letter_type_label||'Appraisal Letter')+'</strong><span>'+esc((x.letter_no||'')+' · v'+(x.version_no||1)+' · '+(x.status_label||x.status||'')+' · '+(x.generated_at_label||''))+'</span></span><span>'+(links.length?links.join(' · '):'')+'</span></div>';}).join('')+'</div>';return '<details class="ar-note ar-disclosure"><summary><strong>Generated letters</strong></summary>'+body+'</details>';}
    function acknowledgementDetails(r){var ack=r.acknowledgement||{};var chip=!ack.enabled?'<span class="erp-chip slate">Not enabled</span>':(ack.acknowledged?'<span class="erp-chip green">Acknowledged</span>':'<span class="erp-chip orange">Pending employee action</span>');var body=!ack.enabled?'<p>Acknowledgement is not enabled for this result.</p>':(ack.acknowledged?'<p>Acknowledged on '+esc(ack.acknowledged_at_label||'')+(ack.acknowledgement_note?'\nNote: '+esc(ack.acknowledgement_note):'')+'</p>':'<p>The employee has not acknowledged this published result yet.</p>');return '<details class="ar-note ar-disclosure"><summary><strong>Employee acknowledgement</strong>'+chip+'</summary>'+body+'</details>';}
    function attendanceDetails(e){e=e||{};var body=!e.has_data?'<p>'+esc(e.message||'No attendance data found for the review period.')+'</p>':'<p>Score '+esc(e.attendance_evidence_score||0)+' · Attendance '+esc(e.attendance_percentage||0)+'% · Present '+esc(e.present_days||0)+'/'+esc(e.working_days||0)+' · Late '+esc(e.late_days||0)+' · Absent '+esc(e.absent_days||0)+' · Missed punch '+esc(e.missed_punch_days||0)+'</p>';return '<details class="ar-note ar-disclosure"><summary><strong>Attendance evidence</strong></summary>'+body+'</details>';}
    function answersHtml(r){
        var selfRows=r.self_review_answers||[],managerRows=r.manager_review_answers||[],sections=[],map=Object.create(null),questionCount=0;
        function ensure(name){name=String(name||'Review responses');if(!map[name]){map[name]={name:name,items:Object.create(null)};sections.push(map[name]);}return map[name];}
        function add(rows,side){rows.forEach(function(a){var sec=ensure(a.section_name||'Review responses'),id=a.question_id!=null?String(a.question_id):(a.question_text?String(a.question_text):'');if(!id)return;sec.items[id]=sec.items[id]||{question:a.question_text||'Question',self:null,manager:null};sec.items[id][side]=a;});}
        add(selfRows,'self');add(managerRows,'manager');
        function ev(files){files=files||[];if(!files.length)return '';return '<div class="ar-evidence-list">'+files.map(function(f){return '<a class="ar-evidence-link" href="'+esc(f.file_url||f.file_path||'#')+'" target="_blank" rel="noopener"><i data-lucide="paperclip"></i>'+esc(f.original_name||'Evidence file')+'</a>';}).join('')+'</div>';}
        function answer(a,side){if(!a)return side==='manager'?'<span>No manager response recorded.</span>':'<span>No employee response recorded.</span>';var txt=[];if(a.rating_value!=null)txt.push('Rating: '+a.rating_value);if(a.answer_text)txt.push(a.answer_text);return '<span>'+esc(txt.join(' · ')||'No response recorded.')+'</span>'+ev(a.evidence_files||[]);}
        sections.forEach(function(sec){questionCount+=Object.keys(sec.items).length;});
        if(!sections.length)return '<details class="ar-note ar-disclosure"><summary><strong>Review Responses · 0 questions</strong></summary><div class="erp-empty">No detailed responses stored.</div></details>';
        return '<details class="ar-note ar-disclosure"><summary><strong>Review Responses · '+esc(questionCount)+' questions</strong></summary><div class="ar-answer-list">'+sections.map(function(sec){return '<div class="ar-answer-card"><h4>'+esc(sec.name)+'</h4>'+Object.keys(sec.items).map(function(id){var x=sec.items[id];var grid='';if(x.self&&!x.manager)grid='<div class="ar-answer-grid single"><div><small>Employee</small>'+answer(x.self,'employee')+'</div></div>';else if(x.manager&&!x.self)grid='<div class="ar-answer-grid single"><div><small>Manager</small>'+answer(x.manager,'manager')+'</div></div>';else grid='<div class="ar-answer-grid"><div><small>Employee</small>'+answer(x.self,'employee')+'</div><div><small>Manager</small>'+answer(x.manager,'manager')+'</div></div>';return '<div class="ar-answer-item"><strong>'+esc(x.question)+'</strong>'+grid+'</div>';}).join('')+'</div>';}).join('')+'</div></details>';
    }
    root.addEventListener('click',function(e){var mark=e.target.closest('[data-mark-notification]');if(mark){fetchJson(api('/hrms/admin/appraisals/notifications/read'),{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({notification_id:mark.getAttribute('data-mark-notification')})}).then(function(j){state.notifications=j.data||state.notifications;renderNotifications(state.notifications);}).catch(function(err){toast(err.message,'error')});return;}var card=e.target.closest('[data-result-id]');if(card){load({result_id:card.getAttribute('data-result-id')});return;}});
    root.querySelector('[data-ar-export]').addEventListener('click',function(){var q=new URLSearchParams();Object.keys(state.filters).forEach(function(k){if(state.filters[k])q.set(k,state.filters[k]);});var url=api('/hrms/admin/appraisals/team-results/export')+(q.toString()?'?'+q.toString():'');window.open(url,'_blank','noopener');});root.querySelector('[data-ar-reload]').addEventListener('click',function(){load();});root.querySelector('[data-ar-mark-notifications]').addEventListener('click',function(){fetchJson(api('/hrms/admin/appraisals/notifications/read'),{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({mark_all:true})}).then(function(j){state.notifications=j.data||state.notifications;renderNotifications(state.notifications);toast('Notifications marked read.');}).catch(function(err){toast(err.message,'error')});});root.querySelector('[data-ar-clear]').addEventListener('click',function(){state.filters={q:'',status:'all'};root.querySelector('[data-ar-filter]').reset();load();});root.querySelector('[data-ar-filter]').addEventListener('submit',function(e){e.preventDefault();var fd=new FormData(e.currentTarget);state.filters={q:fd.get('q')||'',status:fd.get('status')||'all'};load();});
    load(initialResultId?{result_id:initialResultId}:{});
  })();
  </script>
</section>
<?php elseif ($active === 'queue'): ?>
<?php
/** HRMS Appraisals - Team Reviews page. PHP 7.4.33 compatible. */
if (!function_exists('esc')) { function esc($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); } }
$baseUrl = rtrim(site_url(), '/');
$permissions = is_array($permissions ?? null) ? $permissions : array();
$canManage = in_array('*', $permissions, true)
    || in_array('appraisals.team_reviews.manage', $permissions, true)
    || in_array('appraisals.team_reviews.save_draft', $permissions, true)
    || in_array('appraisals.team_reviews.submit_to_hr', $permissions, true)
    || in_array('appraisals.team_reviews.send_back', $permissions, true);
$canSubmit = in_array('*', $permissions, true) || in_array('appraisals.team_reviews.manage', $permissions, true) || in_array('appraisals.team_reviews.submit_to_hr', $permissions, true);
$canSendBack = in_array('*', $permissions, true) || in_array('appraisals.team_reviews.manage', $permissions, true) || in_array('appraisals.team_reviews.send_back', $permissions, true);
$endpoints = array(
    'data' => $baseUrl . '/hrms/admin/appraisals/team-reviews-data',
    'save' => $baseUrl . '/hrms/admin/appraisals/team-reviews/save',
    'submit' => $baseUrl . '/hrms/admin/appraisals/team-reviews/submit',
    'sendBack' => $baseUrl . '/hrms/admin/appraisals/team-reviews/send-back',
);
?>
<section class="erp-page appraisal-team-reviews-page" data-tr-page data-tr-view="queue" data-tr-can-manage="<?= $canManage ? '1' : '0'; ?>" data-tr-can-submit="<?= $canSubmit ? '1' : '0'; ?>" data-tr-can-send-back="<?= $canSendBack ? '1' : '0'; ?>" data-tr-endpoints="<?= esc(json_encode($endpoints)); ?>">
<style>
.appraisal-team-reviews-page{gap:1rem;overflow-x:clip}
.appraisal-team-reviews-page *{min-width:0;box-sizing:border-box}
.appraisal-team-reviews-page .tr-icon{width:2.25rem;height:2.25rem;border-radius:8px;display:grid;place-items:center;flex:0 0 auto}
.appraisal-team-reviews-page .tr-icon.blue{color:var(--ems-blue);background:var(--ems-blue-soft)}
.appraisal-team-reviews-page .tr-icon.green{color:var(--ems-green);background:var(--ems-green-soft)}
.appraisal-team-reviews-page .tr-icon.orange{color:var(--ems-orange);background:var(--ems-orange-soft)}
.appraisal-team-reviews-page .tr-icon.purple{color:var(--ems-purple);background:var(--ems-purple-soft)}
.appraisal-team-reviews-page .tr-icon.red{color:var(--ems-red);background:var(--ems-red-soft)}
.appraisal-team-reviews-page .tr-icon.cyan{color:var(--ems-cyan);background:var(--ems-cyan-soft)}
.appraisal-team-reviews-page .tr-icon.slate{color:var(--ems-muted);background:var(--ems-surface-soft)}
.appraisal-team-reviews-page .erp-page-hero{align-items:flex-start}
.appraisal-team-reviews-page .erp-page-hero-copy{display:flex;align-items:flex-start;gap:.875rem}
.appraisal-team-reviews-page .tr-hero-text{display:grid;gap:.3rem}
.appraisal-team-reviews-page .tr-kpi-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.75rem}
.appraisal-team-reviews-page .tr-kpi-card{min-height:5.1rem;padding:.8rem .9rem;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card);display:grid;grid-template-columns:1fr auto;gap:.35rem .65rem;align-items:start}
.appraisal-team-reviews-page .tr-kpi-card>div{display:grid;gap:.28rem}
.appraisal-team-reviews-page .tr-kpi-card span{color:var(--ems-muted);font-size:.675rem;font-weight:600;text-transform:uppercase;letter-spacing:.04em}
.appraisal-team-reviews-page .tr-kpi-card strong{color:var(--ems-text-deep);font-size:1.35rem;font-weight:600;line-height:1;letter-spacing:-.03em}
.appraisal-team-reviews-page .tr-kpi-card small{grid-column:1/-1;color:var(--ems-muted);font-size:.72rem;font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.appraisal-team-reviews-page .tr-toolbar{display:flex;flex-wrap:wrap;align-items:flex-end;gap:.55rem .65rem;padding:.75rem;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface-soft)}
.appraisal-team-reviews-page .tr-toolbar .erp-field{min-width:10rem;flex:1 1 10rem}
.appraisal-team-reviews-page .tr-toolbar-meta{margin-left:auto;color:var(--ems-muted);font-size:.74rem;font-weight:600;white-space:nowrap}
.appraisal-team-reviews-page .tr-queue-list{max-height:16rem;overflow-y:auto;overflow-x:hidden;display:grid;grid-template-columns:repeat(auto-fill,minmax(270px,1fr));gap:.55rem;padding:.15rem .1rem .15rem 0;scrollbar-width:thin;scrollbar-color:var(--ems-border-control) transparent}
.appraisal-team-reviews-page .tr-queue-list::-webkit-scrollbar{width:5px;height:5px}
.appraisal-team-reviews-page .tr-queue-list::-webkit-scrollbar-thumb{border-radius:5px;background:var(--ems-border-control-hover)}
.appraisal-team-reviews-page .tr-queue-group{grid-column:1/-1;display:grid;gap:.55rem}
.appraisal-team-reviews-page .tr-queue-group-head{display:flex;align-items:center;justify-content:space-between;gap:.65rem;padding:.25rem .1rem .05rem;color:var(--ems-text-deep);font-size:.8rem;font-weight:600}
.appraisal-team-reviews-page .tr-queue-group-head span{color:var(--ems-muted);font-size:.7rem;font-weight:600}
.appraisal-team-reviews-page .tr-review-item{width:100%;text-align:left;padding:.75rem;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface-soft);color:var(--ems-text-deep);display:grid;gap:.5rem;cursor:pointer;transition:border-color .15s ease,background .15s ease,box-shadow .15s ease}
.appraisal-team-reviews-page .tr-review-item:hover,.appraisal-team-reviews-page .tr-review-item.active{border-color:var(--ems-border-focus);background:var(--ems-surface);box-shadow:var(--ems-shadow-card)}
.appraisal-team-reviews-page .tr-review-top{display:flex;align-items:flex-start;justify-content:space-between;gap:.55rem}
.appraisal-team-reviews-page .tr-review-main{display:flex;align-items:flex-start;gap:.55rem;min-width:0}
.appraisal-team-reviews-page .tr-name{color:var(--ems-text-deep);font-size:.84rem;font-weight:600;line-height:1.3}
.appraisal-team-reviews-page .tr-meta{margin-top:.1rem;color:var(--ems-muted);font-size:.72rem;font-weight:500;line-height:1.4}
.appraisal-team-reviews-page .tr-review-foot{display:flex;flex-wrap:wrap;gap:.35rem;align-items:center}
.appraisal-team-reviews-page .tr-mini-row{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.4rem}
.appraisal-team-reviews-page .tr-mini{padding:.5rem .55rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface)}
.appraisal-team-reviews-page .tr-mini span{display:block;color:var(--ems-muted);font-size:.62rem;font-weight:600;text-transform:uppercase;letter-spacing:.03em}
.appraisal-team-reviews-page .tr-mini strong{display:block;margin-top:.15rem;color:var(--ems-text-deep);font-size:.72rem;font-weight:600;line-height:1.35;overflow-wrap:anywhere}
.appraisal-team-reviews-page .tr-form-body{display:grid;gap:.875rem;align-content:start}
.appraisal-team-reviews-page .tr-context{padding:.85rem;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface-soft);display:grid;gap:.65rem}
.appraisal-team-reviews-page .tr-context-head{display:flex;align-items:flex-start;justify-content:space-between;gap:.65rem;flex-wrap:wrap}
.appraisal-team-reviews-page .tr-context-title{margin:0;color:var(--ems-text-deep);font-size:1.05rem;font-weight:600;line-height:1.3;overflow-wrap:anywhere}
.appraisal-team-reviews-page .tr-detail-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:.55rem}
.appraisal-team-reviews-page .tr-detail-card{padding:.6rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface);display:grid;gap:.18rem}
.appraisal-team-reviews-page .tr-detail-card span{color:var(--ems-muted);font-size:.62rem;font-weight:600;text-transform:uppercase;letter-spacing:.03em}
.appraisal-team-reviews-page .tr-detail-card strong{color:var(--ems-text-deep);font-size:.78rem;font-weight:600;line-height:1.35;overflow-wrap:anywhere}
.appraisal-team-reviews-page .tr-banner{padding:.75rem .85rem;border-radius:8px;border:1px solid var(--ems-border-light);display:flex;align-items:flex-start;gap:.55rem;font-size:.78rem;font-weight:500;line-height:1.45}
.appraisal-team-reviews-page .tr-banner strong{display:block;font-size:.82rem;font-weight:600;margin-bottom:.12rem}
.appraisal-team-reviews-page .tr-banner.ready{background:var(--ems-green-soft);border-color:var(--ems-green)}
.appraisal-team-reviews-page .tr-banner.waiting{background:var(--ems-orange-soft);border-color:var(--ems-orange)}
.appraisal-team-reviews-page .tr-banner.sent-back{background:var(--ems-orange-soft);border-color:var(--ems-orange)}
.appraisal-team-reviews-page .tr-banner.locked{background:var(--ems-surface-soft);border-color:var(--ems-border-card)}
.appraisal-team-reviews-page .tr-status-line{display:grid;grid-template-columns:repeat(auto-fit,minmax(120px,1fr));gap:.5rem}
.appraisal-team-reviews-page .tr-status-box{padding:.6rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface-soft)}
.appraisal-team-reviews-page .tr-status-box span{display:block;color:var(--ems-muted);font-size:.62rem;font-weight:600;text-transform:uppercase;letter-spacing:.03em}
.appraisal-team-reviews-page .tr-status-box strong{display:block;margin-top:.15rem;color:var(--ems-text-deep);font-size:.76rem;font-weight:600;line-height:1.35;overflow-wrap:anywhere}
.appraisal-team-reviews-page .tr-summary{padding:.8rem;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface-soft);display:grid;gap:.65rem}
.appraisal-team-reviews-page .tr-summary h4{margin:0;font-size:.84rem;font-weight:600;color:var(--ems-text-deep)}
.appraisal-team-reviews-page .tr-summary-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:.55rem}
.appraisal-team-reviews-page .tr-summary-note{padding:.65rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface);color:var(--ems-text-soft);font-size:.76rem;font-weight:500;line-height:1.5;overflow-wrap:anywhere}
.appraisal-team-reviews-page .tr-summary-note span{display:block;color:var(--ems-muted);font-size:.65rem;font-weight:600;text-transform:uppercase;letter-spacing:.03em;margin-bottom:.2rem}
.appraisal-team-reviews-page .tr-section{border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);overflow:visible;height:auto;box-shadow:var(--ems-shadow-card)}
.appraisal-team-reviews-page .tr-section-head{display:flex;align-items:center;justify-content:space-between;gap:.65rem;padding:.75rem .85rem;border-bottom:1px solid var(--ems-border-light);background:var(--ems-surface-soft);height:auto;overflow:visible;color:var(--ems-text-deep)}
.appraisal-team-reviews-page .tr-section-head h4{margin:0;color:var(--ems-text-deep);font-size:.875rem;font-weight:600;line-height:1.4}
.appraisal-team-reviews-page .tr-section-body{display:grid;gap:.65rem;padding:.75rem;height:auto;overflow:visible}
.appraisal-team-reviews-page .tr-question{padding:1rem;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);display:grid;gap:.75rem;box-shadow:var(--ems-shadow-card);height:auto;overflow:visible;min-height:0}
.appraisal-team-reviews-page .tr-question-top{display:flex;align-items:flex-start;justify-content:space-between;gap:.55rem}
.appraisal-team-reviews-page .tr-question-main{display:flex;align-items:flex-start;gap:.55rem;min-width:0}
.appraisal-team-reviews-page .tr-q-num{flex:0 0 auto;min-width:1.65rem;height:1.65rem;border-radius:6px;background:var(--ems-blue-soft);color:var(--ems-blue);display:grid;place-items:center;font-size:.72rem;font-weight:600}
.appraisal-team-reviews-page .tr-question-text{color:var(--ems-text-deep);font-size:.875rem;font-weight:600;line-height:1.45;overflow-wrap:anywhere;height:auto;overflow:visible;display:block;min-height:1.25rem}
.appraisal-team-reviews-page .tr-question-error{border-color:var(--ems-orange)}
.appraisal-team-reviews-page .tr-render-diagnostic{border-color:var(--ems-orange);background:color-mix(in srgb,var(--ems-orange-soft) 40%,var(--ems-surface-soft))}
.appraisal-team-reviews-page .tr-question-meta{margin-top:.22rem;color:var(--ems-muted);font-size:.8125rem;font-weight:500;line-height:1.5;overflow-wrap:anywhere}
.appraisal-team-reviews-page .tr-compare{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:.65rem}
.appraisal-team-reviews-page .tr-compare-col{display:grid;gap:.45rem;align-content:start}
.appraisal-team-reviews-page .tr-compare-label{color:var(--ems-muted);font-size:.68rem;font-weight:600;text-transform:uppercase;letter-spacing:.03em}
.appraisal-team-reviews-page .tr-readonly{padding:.7rem .75rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface-soft);color:var(--ems-text-soft);font-size:.8125rem;font-weight:500;line-height:1.5;overflow-wrap:anywhere;min-height:2.5rem}
.appraisal-team-reviews-page .tr-rating-pill{display:inline-flex;align-items:center;gap:.35rem;padding:.25rem .5rem;border-radius:5px;background:var(--ems-blue-soft);color:var(--ems-blue);font-size:.72rem;font-weight:600}
.appraisal-team-reviews-page .tr-rating-diff{font-size:.7rem;font-weight:600;color:var(--ems-muted)}
.appraisal-team-reviews-page .tr-rating-group{border:0;margin:0;padding:0;display:flex;flex-wrap:wrap;gap:.45rem;align-items:flex-start}.appraisal-team-reviews-page .tr-segment-group{border:0;margin:0;padding:0;display:flex;flex-wrap:wrap;gap:.35rem}
.appraisal-team-reviews-page .tr-rating-group legend,.appraisal-team-reviews-page .tr-segment-group legend{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
.appraisal-team-reviews-page .tr-rating-opt,.appraisal-team-reviews-page .tr-segment-opt{position:relative}
.appraisal-team-reviews-page .tr-rating-opt input,.appraisal-team-reviews-page .tr-segment-opt input{position:absolute;opacity:0;width:0;height:0}
.appraisal-team-reviews-page .tr-rating-opt span,.appraisal-team-reviews-page .tr-segment-opt span{display:inline-flex;align-items:center;justify-content:center;width:2.5rem;height:2.5rem;min-width:2.5rem;min-height:2.5rem;padding:0;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-control-bg);color:var(--ems-text-deep);font-size:.8125rem;font-weight:600;cursor:pointer;user-select:none}
.appraisal-team-reviews-page .tr-rating-selected{margin:.4rem 0 0;font-size:.8125rem;font-weight:600;color:var(--ems-text-deep);line-height:1.45;overflow-wrap:anywhere}
.appraisal-team-reviews-page .tr-scale-guide{margin-top:.35rem;font-size:.75rem;color:var(--ems-muted);line-height:1.45}
.appraisal-team-reviews-page .tr-scale-guide summary{cursor:pointer;font-weight:600;color:var(--ems-muted);list-style:none}
.appraisal-team-reviews-page .tr-scale-guide summary::-webkit-details-marker{display:none}
.appraisal-team-reviews-page .tr-scale-guide ul{margin:.35rem 0 0;padding-left:1rem;display:grid;gap:.2rem}
.appraisal-team-reviews-page .tr-rating-anchor{display:none}
.appraisal-team-reviews-page .tr-rating-opt input:focus-visible+span,.appraisal-team-reviews-page .tr-segment-opt input:focus-visible+span{outline:2px solid var(--ems-border-focus);outline-offset:1px}
.appraisal-team-reviews-page .tr-rating-opt input:checked+span,.appraisal-team-reviews-page .tr-segment-opt input:checked+span{border-color:var(--ems-blue);background:var(--ems-blue-soft);color:var(--ems-blue)}
.appraisal-team-reviews-page .tr-rating-opt input:disabled+span,.appraisal-team-reviews-page .tr-segment-opt input:disabled+span{opacity:.65;cursor:not-allowed}
.appraisal-team-reviews-page .tr-select,.appraisal-team-reviews-page .tr-textarea,.appraisal-team-reviews-page .tr-input{width:100%;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-control-bg);color:var(--ems-text-deep);font-size:.8125rem;font-weight:500;outline:0}
.appraisal-team-reviews-page .tr-select,.appraisal-team-reviews-page .tr-input{height:2.65rem;padding:0 .7rem}
.appraisal-team-reviews-page .tr-textarea{min-height:5rem;padding:.65rem .7rem;resize:vertical}
.appraisal-team-reviews-page .tr-select:focus,.appraisal-team-reviews-page .tr-input:focus,.appraisal-team-reviews-page .tr-textarea:focus{border-color:var(--ems-border-focus);box-shadow:var(--ems-shadow-focus);background:var(--ems-surface)}
.appraisal-team-reviews-page .tr-kra-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.55rem}
.appraisal-team-reviews-page .tr-file-list{display:grid;gap:.35rem}
.appraisal-team-reviews-page .tr-file-link{display:flex;align-items:center;justify-content:space-between;gap:.45rem;padding:.45rem .55rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface);color:var(--ems-text-deep);text-decoration:none;font-size:.72rem;font-weight:600}
.appraisal-team-reviews-page .tr-file-link:hover{border-color:var(--ems-border-focus)}
.appraisal-team-reviews-page .tr-file-link span{min-width:0;overflow-wrap:anywhere;white-space:normal}
.appraisal-team-reviews-page .tr-file-link small{flex:0 0 auto;color:var(--ems-muted);font-size:.66rem;font-weight:500}
.appraisal-team-reviews-page .tr-assessment{padding:.8rem;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface-soft);display:grid;gap:.75rem}
.appraisal-team-reviews-page .tr-assessment h4{margin:0;font-size:.86rem;font-weight:600;color:var(--ems-text-deep)}
.appraisal-team-reviews-page .tr-assessment-help{color:var(--ems-muted);font-size:.72rem;font-weight:500;line-height:1.45}
.appraisal-team-reviews-page .tr-rec-groups{display:grid;gap:.75rem}
.appraisal-team-reviews-page .tr-rec-group{padding:.75rem;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface);display:grid;gap:.55rem}
.appraisal-team-reviews-page .tr-rec-group h5{margin:0;font-size:.78rem;font-weight:600;color:var(--ems-text-deep)}
.appraisal-team-reviews-page .tr-actions{display:flex;align-items:center;justify-content:flex-end;flex-wrap:wrap;gap:.5rem;width:100%;overflow:visible}
.appraisal-team-reviews-page .tr-actions-summary{margin-right:auto;color:var(--ems-muted);font-size:.8125rem;font-weight:600;line-height:1.4;overflow-wrap:anywhere;min-width:0}
.appraisal-team-reviews-page .tr-actions .erp-btn[disabled],.appraisal-team-reviews-page .tr-actions .erp-btn.primary[disabled]{opacity:.55;cursor:not-allowed;pointer-events:none}
.appraisal-team-reviews-page .tr-state{padding:2rem 1rem;border:1px dashed var(--ems-border-control);border-radius:8px;background:var(--ems-surface-soft);text-align:center;display:grid;gap:.45rem;place-items:center}
.appraisal-team-reviews-page .tr-state strong{color:var(--ems-text-deep);font-size:.88rem;font-weight:600}
.appraisal-team-reviews-page .tr-state p{max-width:30rem;margin:0;color:var(--ems-muted);font-size:.76rem;font-weight:500;line-height:1.5}
.appraisal-team-reviews-page .tr-modal-overlay{position:fixed;inset:0;z-index:var(--ems-drawer-z,2600);display:grid;place-items:center;padding:1rem;background:color-mix(in srgb,var(--ems-text-deep) 35%,transparent)}
.appraisal-team-reviews-page .tr-modal-overlay[hidden]{display:none!important}
.appraisal-team-reviews-page .tr-modal{width:min(520px,100%);border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card);display:grid;overflow:hidden}
.appraisal-team-reviews-page .tr-modal-head{display:flex;align-items:flex-start;justify-content:space-between;gap:.65rem;padding:.85rem 1rem;border-bottom:1px solid var(--ems-border-light)}
.appraisal-team-reviews-page .tr-modal-head h4{margin:0;font-size:.92rem;font-weight:600;color:var(--ems-text-deep)}
.appraisal-team-reviews-page .tr-modal-head p{margin:.2rem 0 0;font-size:.74rem;font-weight:500;color:var(--ems-muted);line-height:1.45}
.appraisal-team-reviews-page .tr-modal-body{padding:.85rem 1rem;display:grid;gap:.65rem}
.appraisal-team-reviews-page .tr-modal-warn{padding:.65rem;border-radius:6px;border:1px solid var(--ems-orange);background:var(--ems-orange-soft);color:var(--ems-text-deep);font-size:.74rem;font-weight:500;line-height:1.45}
.appraisal-team-reviews-page .tr-modal-foot{display:flex;justify-content:flex-end;flex-wrap:wrap;gap:.45rem;padding:.75rem 1rem;border-top:1px solid var(--ems-border-light)}
.appraisal-team-reviews-page .tr-busy .tr-actions .erp-btn,.appraisal-team-reviews-page .tr-busy .tr-modal-foot .erp-btn{pointer-events:none;opacity:.7}
@media(max-width:1200px){.appraisal-team-reviews-page .tr-kpi-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:900px){.appraisal-team-reviews-page .tr-kpi-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.appraisal-team-reviews-page .tr-compare{grid-template-columns:1fr}.appraisal-team-reviews-page .tr-kra-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:768px){.appraisal-team-reviews-page .tr-kpi-grid,.appraisal-team-reviews-page .tr-kra-grid,.appraisal-team-reviews-page .tr-detail-grid,.appraisal-team-reviews-page .tr-status-line{grid-template-columns:1fr}.appraisal-team-reviews-page .tr-queue-list{grid-template-columns:1fr}.appraisal-team-reviews-page .tr-toolbar .erp-field{flex:1 1 100%}.appraisal-team-reviews-page .tr-toolbar-meta{flex:1 1 100%;margin-left:0}.appraisal-team-reviews-page .tr-actions .erp-btn{flex:1 1 calc(50% - .5rem);min-width:8rem}.appraisal-team-reviews-page .tr-actions-summary{flex:1 1 100%;margin-right:0}}
@media(max-width:640px){.appraisal-team-reviews-page .tr-kpi-grid{grid-template-columns:1fr}.appraisal-team-reviews-page .tr-actions .erp-btn{flex:1 1 100%}}

/* Queue ↔ focused review: full-width modes (no permanent split). Root cause encoded in JS. */
.appraisal-team-reviews-page .tr-workbench{display:grid;grid-template-columns:1fr;gap:.875rem;align-items:stretch;height:auto;min-height:0;max-height:none}
.appraisal-team-reviews-page .tr-workbench>.erp-card{width:100%;min-height:0;height:auto;display:flex;flex-direction:column;overflow:visible}
.appraisal-team-reviews-page .tr-workbench>.erp-card>.erp-card-head{flex:0 0 auto}
.appraisal-team-reviews-page[data-tr-view="queue"] [data-tr-detail-panel]{display:none!important}
.appraisal-team-reviews-page[data-tr-view="review"] [data-tr-queue-panel]{display:none!important}
.appraisal-team-reviews-page .tr-queue-card .tr-queue-list{max-height:none;flex:1;display:flex;flex-direction:column;gap:.35rem;overflow:visible;padding:.25rem .35rem .5rem .15rem}
.appraisal-team-reviews-page .tr-queue-group{display:grid;grid-template-columns:1fr;gap:.35rem;margin-bottom:.55rem}
.appraisal-team-reviews-page .tr-queue-group:last-child{margin-bottom:0}
.appraisal-team-reviews-page .tr-queue-group-head{position:sticky;top:0;z-index:2;margin:0 -.1rem;padding:.45rem .2rem .35rem;background:var(--ems-surface);border-bottom:1px solid var(--ems-border-light)}
.appraisal-team-reviews-page .tr-review-item{padding:.55rem .65rem;gap:.45rem;display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);cursor:default}
.appraisal-team-reviews-page .tr-review-item-main{display:grid;gap:.35rem;min-width:0;text-align:left;padding:0;border:0;background:transparent;color:inherit;font:inherit;cursor:pointer}
.appraisal-team-reviews-page .tr-review-item-main:hover .tr-name{color:var(--ems-purple)}
.appraisal-team-reviews-page .tr-queue-action{flex:0 0 auto;white-space:nowrap;min-height:2rem;padding:0 .75rem;font-size:.75rem}
.appraisal-team-reviews-page .tr-review-item.active{border-color:var(--ems-border-focus);background:var(--ems-blue-soft);box-shadow:none}
.appraisal-team-reviews-page .tr-review-main .tr-icon{width:1.85rem;height:1.85rem}
.appraisal-team-reviews-page .tr-meta{display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.appraisal-team-reviews-page .tr-detail-card-shell{display:flex;flex-direction:column;min-height:0;overflow:visible}
.appraisal-team-reviews-page .tr-detail-card-shell .tr-form-body{flex:1;max-height:none;overflow:visible;padding:.1rem .35rem .75rem .05rem}
.appraisal-team-reviews-page .tr-actions-dock{flex:0 0 auto;position:sticky;bottom:0;z-index:4;padding:.72rem .8rem;border-top:1px solid var(--ems-border-light);background:var(--ems-surface);overflow:visible;box-shadow:0 -4px 16px color-mix(in srgb,var(--ems-text-deep) 6%,transparent)}
.appraisal-team-reviews-page .tr-actions-dock[hidden]{display:none!important}
.appraisal-team-reviews-page .tr-actions-dock .tr-actions,.appraisal-team-reviews-page .tr-actions-dock .tr-primary-actions{position:static;margin:0;padding:0;border:0;box-shadow:none;background:transparent}
.appraisal-team-reviews-page .tr-detail-card-shell .tr-form-body::-webkit-scrollbar{width:5px}
.appraisal-team-reviews-page .tr-detail-card-shell .tr-form-body::-webkit-scrollbar-thumb{border-radius:5px;background:var(--ems-border-control-hover)}
.appraisal-team-reviews-page .tr-primary-actions{align-items:center}
.appraisal-team-reviews-page .tr-primary-actions .tr-actions-summary{max-width:none}
.appraisal-team-reviews-page .tr-disclosure{border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);overflow:hidden}
.appraisal-team-reviews-page .tr-disclosure>summary{min-height:2.8rem;padding:.7rem .8rem;display:flex;align-items:center;justify-content:space-between;gap:.75rem;cursor:pointer;list-style:none;background:var(--ems-surface-soft);color:var(--ems-text-deep);font-size:.8rem;font-weight:600}
.appraisal-team-reviews-page .tr-disclosure>summary::-webkit-details-marker{display:none}
.appraisal-team-reviews-page .tr-disclosure>summary::after{content:'+';width:1.45rem;height:1.45rem;border:1px solid var(--ems-border-control);border-radius:6px;display:grid;place-items:center;color:var(--ems-muted);background:var(--ems-control-bg);font-size:.9rem;font-weight:600}
.appraisal-team-reviews-page .tr-disclosure[open]>summary::after{content:'−'}
.appraisal-team-reviews-page .tr-disclosure-copy{display:flex;align-items:center;gap:.5rem;min-width:0}
.appraisal-team-reviews-page .tr-disclosure-copy small{color:var(--ems-muted);font-size:.7rem;font-weight:500}
.appraisal-team-reviews-page .tr-disclosure-body{display:grid;gap:.75rem;padding:.75rem}
.appraisal-team-reviews-page .tr-disclosure-body>.tr-summary,.appraisal-team-reviews-page .tr-disclosure-body>.tr-section{box-shadow:none}
.appraisal-team-reviews-page .tr-workspace-note{display:flex;align-items:flex-start;gap:.5rem;padding:.65rem .7rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface-soft);color:var(--ems-muted);font-size:.76rem;font-weight:500;line-height:1.5}

.appraisal-team-reviews-page .tr-filter-grid{display:grid;grid-template-columns:minmax(14rem,1.45fr) repeat(5,minmax(8.5rem,1fr)) auto auto;align-items:end;gap:.55rem;padding:.75rem;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card)}
.appraisal-team-reviews-page .tr-filter-grid .erp-field{min-width:0}
.appraisal-team-reviews-page .tr-search-field{min-width:14rem}
.appraisal-team-reviews-page .tr-detail-back{display:inline-flex;align-items:center;gap:.35rem;margin-right:.5rem}
.appraisal-team-reviews-page .tr-mobile-back{display:none;width:2.125rem;height:2.125rem;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-surface);color:var(--ems-muted);align-items:center;justify-content:center;cursor:pointer}
.appraisal-team-reviews-page[data-tr-view="review"] .tr-mobile-back{display:inline-flex}
.appraisal-team-reviews-page[data-tr-view="review"] .tr-detail-back{display:inline-flex}
.appraisal-team-reviews-page .tr-context-person{display:flex;align-items:flex-start;gap:.65rem;min-width:0}
.appraisal-team-reviews-page .tr-context-person>div{min-width:0}
.appraisal-team-reviews-page .tr-context-sub{margin:.2rem 0 0;color:var(--ems-muted);font-size:.78rem;font-weight:500;line-height:1.45}
.appraisal-team-reviews-page .tr-dirty{display:inline-flex;align-items:center;gap:.3rem;color:var(--ems-orange);font-size:.7rem;font-weight:600}
.appraisal-team-reviews-page .tr-dirty[hidden]{display:none}
.appraisal-team-reviews-page .tr-attendance-policy{padding:.65rem .7rem;border:1px solid var(--ems-blue);border-radius:6px;background:var(--ems-blue-soft);color:var(--ems-text-deep);font-size:.76rem;font-weight:500;line-height:1.5}
.appraisal-team-reviews-page .tr-attendance-policy strong{font-weight:600}
.appraisal-team-reviews-page .tr-textarea-sm{min-height:4.25rem}
.appraisal-team-reviews-page .tr-unsaved-chip{color:var(--ems-orange);background:var(--ems-orange-soft)}
.appraisal-team-reviews-page .tr-review-item{position:relative}
.appraisal-team-reviews-page .tr-review-item .tr-queue-urgency{margin-left:auto}
@media(max-width:1320px){.appraisal-team-reviews-page .tr-filter-grid{grid-template-columns:repeat(4,minmax(9rem,1fr))}.appraisal-team-reviews-page .tr-search-field{grid-column:span 2}}

.appraisal-team-reviews-page .tr-mode-bar{display:flex;flex-wrap:wrap;gap:6px;padding:6px;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface)}
.appraisal-team-reviews-page .tr-mode-btn{border:0;border-radius:6px;background:transparent;color:var(--ems-muted);padding:.48rem .72rem;font:inherit;font-size:.76rem;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:.35rem}
.appraisal-team-reviews-page .tr-mode-btn:hover{background:var(--ems-control-hover-bg);color:var(--ems-text-deep)}
.appraisal-team-reviews-page .tr-mode-btn.is-active{background:var(--ems-purple-soft);color:var(--ems-purple)}
.appraisal-team-reviews-page .tr-filter-disclosure{border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);overflow:hidden}
.appraisal-team-reviews-page .tr-filter-disclosure>summary{list-style:none;cursor:pointer;padding:.72rem .8rem;display:flex;align-items:center;gap:.45rem;font-size:.78rem;font-weight:600;color:var(--ems-text-deep)}
.appraisal-team-reviews-page .tr-filter-disclosure>summary::-webkit-details-marker{display:none}.appraisal-team-reviews-page .tr-filter-disclosure .tr-toolbar{border:0;border-top:1px solid var(--ems-border-light);border-radius:0;box-shadow:none;margin:0}
.appraisal-team-reviews-page .tr-workflow-rail{display:flex;align-items:center;gap:.3rem;overflow-x:auto;padding:.65rem;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface-soft)}
.appraisal-team-reviews-page .tr-workflow-step{display:flex;align-items:center;gap:.32rem;white-space:nowrap;font-size:.68rem;font-weight:600;color:var(--ems-muted)}
.appraisal-team-reviews-page .tr-workflow-step:after{content:'›';margin-left:.15rem;color:var(--ems-muted-2)}.appraisal-team-reviews-page .tr-workflow-step:last-child:after{display:none}.appraisal-team-reviews-page .tr-workflow-step.done{color:var(--ems-green)}.appraisal-team-reviews-page .tr-workflow-step.current{color:var(--ems-purple)}
.appraisal-team-reviews-page .tr-compare.single{grid-template-columns:1fr}
.appraisal-team-reviews-page .tr-question.audience-employee{border-left:3px solid var(--ems-blue)}.appraisal-team-reviews-page .tr-question.audience-manager{border-left:3px solid var(--ems-purple)}.appraisal-team-reviews-page .tr-question.audience-shared{border-left:3px solid var(--ems-green)}
.appraisal-team-reviews-page .tr-audience-chip{font-size:.62rem;font-weight:600;text-transform:uppercase;letter-spacing:.03em;overflow-wrap:anywhere}
.appraisal-team-reviews-page .tr-rating-value{display:inline-flex;align-items:center;gap:.35rem;padding:.35rem .5rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface-soft);font-size:.74rem;font-weight:600;color:var(--ems-text-deep)}
.appraisal-team-reviews-page .tr-context-meta{display:flex;flex-wrap:wrap;gap:.45rem;margin-top:.55rem;color:var(--ems-muted);font-size:.72rem}.appraisal-team-reviews-page .tr-context-meta span{padding:.35rem .5rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface-soft)}
.appraisal-team-reviews-page .tr-submit-readiness{margin-top:.75rem;padding:.75rem;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface-soft);display:grid;gap:.45rem}.appraisal-team-reviews-page .tr-submit-readiness-row{display:flex;justify-content:space-between;gap:.75rem;font-size:.74rem;color:var(--ems-muted)}
.appraisal-team-reviews-page .tr-rec-disclosure{margin-top:.75rem;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface)}.appraisal-team-reviews-page .tr-rec-disclosure>summary{cursor:pointer;list-style:none;padding:.75rem .8rem;font-size:.78rem;font-weight:600;color:var(--ems-text-deep)}.appraisal-team-reviews-page .tr-rec-disclosure>summary::-webkit-details-marker{display:none}.appraisal-team-reviews-page .tr-rec-disclosure .tr-assessment{border:0;border-top:1px solid var(--ems-border-light);border-radius:0;margin:0}
.appraisal-team-reviews-page .tr-question.required-missing{border-color:var(--ems-orange);background:color-mix(in srgb,var(--ems-orange-soft) 56%,var(--ems-surface))}
.appraisal-team-reviews-page .tr-question-required{display:inline-flex;align-items:center;gap:.3rem;margin-left:auto}
.appraisal-team-reviews-page .tr-section-body{gap:.75rem}
.appraisal-team-reviews-page .tr-assessment .tr-summary-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
.appraisal-team-reviews-page .tr-assessment .tr-summary-grid>.erp-field:last-child{grid-column:1/-1}
.appraisal-team-reviews-page .tr-detail-card-shell .erp-card-head{padding-bottom:.7rem}
.appraisal-team-reviews-page .tr-detail-card-shell .tr-form-body{padding:.15rem .45rem .8rem .05rem}
.appraisal-team-reviews-page .tr-queue-card .erp-card-head{padding-bottom:.7rem}
.appraisal-team-reviews-page .tr-review-item{background:var(--ems-surface)}
.appraisal-team-reviews-page .tr-review-item.active{box-shadow:inset 3px 0 0 var(--ems-purple)}
@media(max-width:1100px){.appraisal-team-reviews-page .tr-assessment .tr-summary-grid{grid-template-columns:1fr}.appraisal-team-reviews-page .tr-assessment .tr-summary-grid>.erp-field:last-child{grid-column:auto}}
@media(max-width:700px){.appraisal-team-reviews-page .tr-rating-opt span,.appraisal-team-reviews-page .tr-segment-opt span{width:2.35rem;height:2.35rem;min-width:2.35rem;min-height:2.35rem}}

@media(max-width:960px){.appraisal-team-reviews-page .tr-filter-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.appraisal-team-reviews-page .tr-search-field{grid-column:1/-1}.appraisal-team-reviews-page .tr-review-top{flex-wrap:wrap}.appraisal-team-reviews-page .tr-mini-row{display:none}.appraisal-team-reviews-page .tr-review-item{grid-template-columns:1fr}.appraisal-team-reviews-page .tr-queue-action{width:100%;justify-content:center}}
@media(max-width:768px){.appraisal-team-reviews-page .tr-filter-grid{grid-template-columns:1fr}.appraisal-team-reviews-page .tr-search-field{grid-column:auto}.appraisal-team-reviews-page .tr-filter-grid>.erp-btn{width:100%}.appraisal-team-reviews-page .tr-primary-actions{align-items:stretch}.appraisal-team-reviews-page .tr-primary-actions .tr-actions-summary{max-width:none}.appraisal-team-reviews-page .tr-disclosure>summary{align-items:flex-start}.appraisal-team-reviews-page .tr-context-head{align-items:flex-start}.appraisal-team-reviews-page .tr-context-person{width:100%}.appraisal-team-reviews-page[data-tr-view="review"] .tr-detail-back{display:none}}
</style>

<header class="erp-page-hero">
    <div class="erp-page-hero-copy">
        <span class="tr-icon purple"><i data-lucide="users-round"></i></span>
        <div class="tr-hero-text">
            <span class="erp-page-eyebrow">Manager review</span>
            <h2 class="erp-page-title">Team Reviews</h2>
            <p class="erp-page-desc">Find employees awaiting manager review, compare self-review answers, save drafts, send back for revision, or submit to the next approval stage.</p>
        </div>
    </div>
    <div class="erp-page-actions">
        <span class="erp-chip slate" data-tr-scope>Manager queue</span>
        <button type="button" class="erp-btn" data-tr-reload aria-label="Reload team reviews"><i data-lucide="refresh-cw"></i> Reload</button>
    </div>
</header>

<section class="tr-kpi-grid" data-tr-kpis aria-live="polite">
    <article class="tr-kpi-card"><div><span>Loading</span><strong>—</strong></div><span class="tr-icon blue"><i data-lucide="loader-circle"></i></span><small>Fetching review workload…</small></article>
</section>

<nav class="tr-mode-bar" aria-label="Manager review queue views">
    <button type="button" class="tr-mode-btn is-active" data-tr-mode="action"><i data-lucide="circle-alert"></i> Needs Action <span data-tr-mode-count="action">0</span></button>
    <button type="button" class="tr-mode-btn" data-tr-mode="waiting"><i data-lucide="hourglass"></i> Waiting <span data-tr-mode-count="waiting">0</span></button>
    <button type="button" class="tr-mode-btn" data-tr-mode="completed"><i data-lucide="circle-check"></i> Completed <span data-tr-mode-count="completed">0</span></button>
    <button type="button" class="tr-mode-btn" data-tr-mode="all"><i data-lucide="list-filter"></i> All <span data-tr-mode-count="all">0</span></button>
</nav>

<details class="tr-filter-disclosure">
<summary><i data-lucide="sliders-horizontal"></i> Search & advanced filters</summary>
<section class="tr-toolbar tr-filter-grid" aria-label="Review filters">
    <label class="erp-field tr-search-field"><span>Employee, code or cycle</span><input class="erp-input" type="search" data-tr-filter="q" placeholder="Search employee, code, department or cycle…"></label>
    <label class="erp-field"><span>Cycle</span><select class="erp-select" data-tr-local-filter="cycle"><option value="all">All cycles</option></select></label>
    <label class="erp-field"><span>Department</span><select class="erp-select" data-tr-local-filter="department"><option value="all">All departments</option></select></label>
    <label class="erp-field"><span>Review status</span><select class="erp-select" data-tr-filter="status"><option value="all">All statuses</option><option value="ready">Ready for manager review</option><option value="waiting_self">Waiting for self review</option><option value="manager_draft">Manager draft</option><option value="manager_submitted">Submitted to approval</option><option value="sent_back_to_employee">Sent back to employee</option></select></label>
    <label class="erp-field"><span>Due state</span><select class="erp-select" data-tr-local-filter="due"><option value="all">All due states</option><option value="overdue">Overdue</option><option value="today">Due today</option><option value="soon">Due soon</option><option value="on_track">On track</option><option value="not_set">No due date</option></select></label>
    <label class="erp-field"><span>Sort queue</span><select class="erp-select" data-tr-local-filter="sort"><option value="due">Due date — urgent first</option><option value="name">Employee name</option><option value="department">Department</option><option value="status">Status</option></select></label>
    <button type="button" class="erp-btn primary" data-tr-apply><i data-lucide="filter"></i> Apply</button>
    <button type="button" class="erp-btn" data-tr-clear><i data-lucide="rotate-ccw"></i> Reset</button>
</section>
</details>

<section class="tr-workbench" data-tr-workbench aria-label="Team appraisal review workspace">
    <article class="erp-card tr-queue-card" data-tr-queue-panel>
        <div class="erp-card-head">
            <div>
                <h3 class="erp-card-title"><i data-lucide="list-checks"></i> Review queue</h3>
                <p class="erp-card-note">Open a review in focused mode. KPIs, filters, and mode tabs stay visible above.</p>
            </div>
            <span class="erp-chip blue"><span data-tr-count>0</span>&nbsp;shown</span>
        </div>
        <div class="tr-queue-list" data-tr-list>
            <?= view('Hrms/partials/route-loader', ['loader_compact' => true, 'loader_label' => 'Loading team reviews']); ?>
        </div>
    </article>

    <article class="erp-card tr-detail-card-shell" data-tr-detail-panel>
        <div class="erp-card-head">
            <div>
                <button type="button" class="erp-btn tr-detail-back" data-tr-back-queue aria-label="Back to review queue"><i data-lucide="arrow-left"></i> Back to Review Queue</button>
                <h3 class="erp-card-title"><i data-lucide="clipboard-check"></i> Manager review</h3>
                <p class="erp-card-note">Rate the selected employee, record the assessment, and complete the next workflow action.</p>
            </div>
            <span class="erp-chip slate">Selected record</span>
        </div>
        <div class="tr-form-body" data-tr-detail>
            <div class="tr-state"><strong>No employee selected</strong><p>Select an employee from the review queue and choose Review to open the manager review.</p></div>
        </div>
        <div class="tr-actions-dock" data-tr-actions-dock hidden></div>
    </article>
</section>

<div class="tr-modal-overlay" data-tr-sendback-modal hidden>
    <div class="tr-modal" role="dialog" aria-modal="true" aria-labelledby="trSendBackTitle">
        <div class="tr-modal-head">
            <div>
                <h4 id="trSendBackTitle">Return Self Review to Employee</h4>
                <p data-tr-sendback-subtitle>Ask the employee to revise and resubmit before manager review continues.</p>
            </div>
            <button type="button" class="erp-icon-btn" data-tr-sendback-close aria-label="Close"><i data-lucide="x"></i></button>
        </div>
        <div class="tr-modal-body">
            <div class="tr-modal-warn" data-tr-sendback-warning>The employee must revise and resubmit their self-review before manager review can continue.</div>
            <label class="erp-field"><span>Reason required (minimum 10 characters)</span><textarea class="tr-textarea" data-tr-sendback-reason minlength="10" placeholder="Explain exactly what must be corrected…"></textarea></label>
            <label class="erp-field"><span>Supporting note (optional)</span><textarea class="tr-textarea tr-textarea-sm" data-tr-sendback-note placeholder="Add internal context, evidence reference, or follow-up guidance…"></textarea></label>
        </div>
        <div class="tr-modal-foot">
            <button type="button" class="erp-btn" data-tr-sendback-close>Cancel</button>
            <button type="button" class="erp-btn primary" data-tr-sendback-submit><i data-lucide="rotate-ccw"></i> Return to Employee</button>
        </div>
    </div>
</div>

<div class="tr-modal-overlay" data-tr-submit-modal hidden>
    <div class="tr-modal" role="dialog" aria-modal="true" aria-labelledby="trSubmitTitle">
        <div class="tr-modal-head">
            <div>
                <h4 id="trSubmitTitle">Submit Manager Review</h4>
                <p data-tr-submit-subtitle>Confirm before sending to the next approval stage.</p>
            </div>
            <button type="button" class="erp-icon-btn" data-tr-submit-close aria-label="Close"><i data-lucide="x"></i></button>
        </div>
        <div class="tr-modal-body" data-tr-submit-body></div>
        <div class="tr-modal-foot">
            <button type="button" class="erp-btn" data-tr-submit-close>Cancel</button>
            <button type="button" class="erp-btn primary" data-tr-submit-confirm><i data-lucide="send"></i> Submit Manager Review</button>
        </div>
    </div>
</div>

<div class="tr-modal-overlay" data-tr-unsaved-modal hidden>
    <div class="tr-modal" role="dialog" aria-modal="true" aria-labelledby="trUnsavedTitle">
        <div class="tr-modal-head">
            <div>
                <h4 id="trUnsavedTitle">Unsaved manager review changes</h4>
                <p>You have unsaved edits on this review. Return to the queue or keep reviewing?</p>
            </div>
            <button type="button" class="erp-icon-btn" data-tr-unsaved-close aria-label="Close"><i data-lucide="x"></i></button>
        </div>
        <div class="tr-modal-body">
            <div class="tr-modal-warn">Discarding clears your unsaved local edits for this employee and returns you to the queue. Saved drafts on the server are not deleted.</div>
        </div>
        <div class="tr-modal-foot">
            <button type="button" class="erp-btn" data-tr-unsaved-discard>Discard &amp; Return</button>
            <button type="button" class="erp-btn primary" data-tr-unsaved-stay>Continue Reviewing</button>
        </div>
    </div>
</div>

<div class="erp-toast" data-tr-toast></div>

<script>
(function () {
    'use strict';
    var page = document.querySelector('[data-tr-page]');
    if (!page || page.getAttribute('data-tr-ready') === '1') return;
    page.setAttribute('data-tr-ready', '1');

    var endpoints = {};
    try { endpoints = JSON.parse(page.getAttribute('data-tr-endpoints') || '{}'); } catch (e) { endpoints = {}; }
    var canManage = page.getAttribute('data-tr-can-manage') === '1';
    var canSubmit = page.getAttribute('data-tr-can-submit') === '1';
    var canSendBack = page.getAttribute('data-tr-can-send-back') === '1';
    var initialAssignmentId = parseInt(new URLSearchParams(window.location.search || '').get('assignment_id') || '0', 10) || 0;
    // Root cause: fixed split height + overflow:hidden clipped the review body; answer_json as [] broke reads and empty render output looked like blank section borders.
    var state = { data: null, selectedId: initialAssignmentId, loading: false, busy: false, kpiError: false, lastFocus: null, mode: 'action', viewMode: initialAssignmentId > 0 ? 'review' : 'queue', queueScrollTop: 0, drafts: Object.create(null), dirty: Object.create(null) };
    var els = {
        kpis: page.querySelector('[data-tr-kpis]'),
        list: page.querySelector('[data-tr-list]'),
        detail: page.querySelector('[data-tr-detail]'),
        actionsDock: page.querySelector('[data-tr-actions-dock]'),
        count: page.querySelector('[data-tr-count]'),
        toast: page.querySelector('[data-tr-toast]'),
        scope: page.querySelector('[data-tr-scope]'),
        sendBackModal: page.querySelector('[data-tr-sendback-modal]'),
        sendBackSub: page.querySelector('[data-tr-sendback-subtitle]'),
        sendBackReason: page.querySelector('[data-tr-sendback-reason]'),
        sendBackWarning: page.querySelector('[data-tr-sendback-warning]'),
        sendBackNote: page.querySelector('[data-tr-sendback-note]'),
        localCycle: page.querySelector('[data-tr-local-filter="cycle"]'),
        localDepartment: page.querySelector('[data-tr-local-filter="department"]'),
        localDue: page.querySelector('[data-tr-local-filter="due"]'),
        localSort: page.querySelector('[data-tr-local-filter="sort"]'),
        submitModal: page.querySelector('[data-tr-submit-modal]'),
        submitSub: page.querySelector('[data-tr-submit-subtitle]'),
        submitBody: page.querySelector('[data-tr-submit-body]'),
        submitConfirm: page.querySelector('[data-tr-submit-confirm]'),
        unsavedModal: page.querySelector('[data-tr-unsaved-modal]'),
    };

    function asObj(v) { return (v && typeof v === 'object' && !Array.isArray(v)) ? v : {}; }
    function applyViewMode() {
        page.setAttribute('data-tr-view', state.viewMode === 'review' ? 'review' : 'queue');
        if (state.viewMode === 'queue' && els.actionsDock) {
            els.actionsDock.innerHTML = '';
            els.actionsDock.hidden = true;
        }
    }
    function openUnsavedModal() {
        if (!els.unsavedModal) { backToQueue(); return; }
        state.lastFocus = document.activeElement;
        els.unsavedModal.hidden = false;
        icons();
    }
    function closeUnsavedModal() {
        if (!els.unsavedModal) return;
        els.unsavedModal.hidden = true;
        if (state.lastFocus && state.lastFocus.focus) state.lastFocus.focus();
    }
    function requestBackToQueue() {
        if (state.selectedId && state.dirty[state.selectedId]) {
            openUnsavedModal();
            return;
        }
        backToQueue();
    }
    function backToQueue() {
        saveLocalDraft();
        state.viewMode = 'queue';
        page.classList.remove('tr-mobile-detail');
        applyViewMode();
        renderQueueOnly();
        if (els.list) {
            requestAnimationFrame(function () {
                els.list.scrollTop = state.queueScrollTop || 0;
            });
        }
        window.scrollTo({ top: 0, behavior: 'auto' });
    }
    applyViewMode();

    page.querySelector('[data-tr-reload]')?.addEventListener('click', function () { saveLocalDraft(); loadData(true); });
    page.querySelector('[data-tr-apply]')?.addEventListener('click', function () { saveLocalDraft(); state.selectedId = 0; state.viewMode = 'queue'; applyViewMode(); loadData(true); });
    page.querySelector('[data-tr-clear]')?.addEventListener('click', function () {
        saveLocalDraft();
        page.querySelectorAll('[data-tr-filter],[data-tr-local-filter]').forEach(function (field) { field.value = field.tagName === 'SELECT' ? 'all' : ''; });
        if (els.localSort) els.localSort.value = 'due';
        state.selectedId = 0;
        state.viewMode = 'queue';
        applyViewMode();
        loadData(true);
    });
    page.querySelectorAll('[data-tr-local-filter]').forEach(function (field) {
        field.addEventListener('change', function () { renderQueueOnly(); });
    });
    if (els.detail) {
        els.detail.addEventListener('input', handleDraftChange);
        els.detail.addEventListener('change', handleDraftChange);
    }
    page.addEventListener('click', function (event) {
        var modeButton = event.target.closest('[data-tr-mode]');
        if (modeButton) { event.preventDefault(); state.mode = modeButton.getAttribute('data-tr-mode') || 'action'; page.querySelectorAll('[data-tr-mode]').forEach(function (btn) { btn.classList.toggle('is-active', btn === modeButton); }); renderQueueOnly(); return; }
        var item = event.target.closest('[data-tr-assignment]');
        if (item) {
            event.preventDefault();
            saveLocalDraft();
            if (els.list) state.queueScrollTop = els.list.scrollTop;
            state.selectedId = parseInt(item.getAttribute('data-tr-assignment') || '0', 10) || 0;
            state.viewMode = 'review';
            applyViewMode();
            loadData(true);
            return;
        }
        if (event.target.closest('[data-tr-back-queue]') || event.target.closest('[data-tr-mobile-back]')) { event.preventDefault(); requestBackToQueue(); return; }
        if (event.target.closest('[data-tr-unsaved-close]') || event.target.closest('[data-tr-unsaved-stay]')) { event.preventDefault(); closeUnsavedModal(); return; }
        if (event.target.closest('[data-tr-unsaved-discard]')) {
            event.preventDefault();
            closeUnsavedModal();
            if (state.selectedId) {
                delete state.dirty[state.selectedId];
                delete state.drafts[state.selectedId];
            }
            state.viewMode = 'queue';
            page.classList.remove('tr-mobile-detail');
            applyViewMode();
            renderQueueOnly();
            if (els.list) {
                requestAnimationFrame(function () { els.list.scrollTop = state.queueScrollTop || 0; });
            }
            window.scrollTo({ top: 0, behavior: 'auto' });
            return;
        }
        if (event.target.closest('[data-tr-sendback-close]')) { event.preventDefault(); closeSendBackModal(); return; }
        if (event.target.closest('[data-tr-sendback-submit]')) { event.preventDefault(); submitSendBackModal(); return; }
        if (event.target.closest('[data-tr-submit-close]')) { event.preventDefault(); closeSubmitModal(); return; }
        if (event.target.closest('[data-tr-submit-confirm]')) { event.preventDefault(); confirmSubmitModal(); return; }
        if (event.target === els.sendBackModal) { closeSendBackModal(); return; }
        if (event.target === els.submitModal) { closeSubmitModal(); return; }
        if (event.target === els.unsavedModal) { closeUnsavedModal(); return; }
        var action = event.target.closest('[data-tr-action]');
        if (action) { event.preventDefault(); submitAction(action.getAttribute('data-tr-action')); }
    });
    if (window.__HRMS_TEAM_REVIEWS_ESCAPE__) {
        document.removeEventListener('keydown', window.__HRMS_TEAM_REVIEWS_ESCAPE__);
    }
    window.__HRMS_TEAM_REVIEWS_ESCAPE__ = function (event) {
        if (event.key !== 'Escape') return;
        if (els.unsavedModal && !els.unsavedModal.hidden) closeUnsavedModal();
        if (els.sendBackModal && !els.sendBackModal.hidden) closeSendBackModal();
        if (els.submitModal && !els.submitModal.hidden) closeSubmitModal();
    };
    document.addEventListener('keydown', window.__HRMS_TEAM_REVIEWS_ESCAPE__);

    loadData(false);

    function authUrl(url) {
        var out = new URL(url || '', window.location.origin);
        var current = new URLSearchParams(window.location.search || '');
        current.forEach(function (value, key) {
            if ((key === 'user_id' || key === 'appuser') && !out.searchParams.has(key)) out.searchParams.set(key, value);
        });
        return out.toString();
    }
    function parseJson(res) {
        return res.text().then(function (text) {
            var json = {};
            try { json = text ? JSON.parse(text) : {}; } catch (e) { json = {}; }
            if (!res.ok || json.success === false) throw new Error(json.message || ('Request failed with status ' + res.status));
            return json;
        });
    }
    function filterParams() {
        var params = new URLSearchParams();
        page.querySelectorAll('[data-tr-filter]').forEach(function (field) {
            var key = field.getAttribute('data-tr-filter');
            var value = String(field.value || '').trim();
            if (value && value !== 'all') params.set(key, value);
        });
        if (state.selectedId > 0) params.set('assignment_id', String(state.selectedId));
        return params;
    }
    function loadData(preserveScroll) {
        if (!endpoints.data || state.loading) return;
        var scrollY = preserveScroll ? window.scrollY : 0;
        state.loading = true;
        if (!state.data) setListLoading();
        if (!state.data || state.kpiError) renderKpisLoading();
        var params = filterParams();
        fetch(authUrl(endpoints.data + (params.toString() ? '?' + params.toString() : '')), {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        })
            .then(parseJson)
            .then(function (json) {
                state.data = json.data || {};
                state.kpiError = false;
                if (state.data.selected_assignment && state.data.selected_assignment.id) {
                    state.selectedId = parseInt(state.data.selected_assignment.id, 10) || 0;
                }
                renderAll();
                if (preserveScroll) window.scrollTo(0, scrollY);
            })
            .catch(function (error) {
                state.kpiError = true;
                showToast(error.message || 'Unable to load team reviews.', true);
                renderKpisError();
                if (els.list) els.list.innerHTML = '<div class="tr-state"><strong>Unable to load reviews</strong><p>' + esc(error.message || 'Please reload and try again.') + '</p></div>';
                if (els.detail) els.detail.innerHTML = '<div class="tr-state"><strong>Review workspace unavailable</strong><p>Data could not be loaded. Use Reload to try again.</p></div>';
                if (els.actionsDock) { els.actionsDock.innerHTML = ''; els.actionsDock.hidden = true; }
            })
            .finally(function () { state.loading = false; icons(); });
    }
    function setBusy(on) {
        state.busy = !!on;
        page.classList.toggle('tr-busy', state.busy);
        syncActionButtons();
    }
    function syncActionButtons() {
        var detail = (state.data && state.data.selected_assignment) || {};
        var progress = managerProgress(detail.manager_sections || []);
        var blockSubmit = progress.requiredMissing > 0;
        page.querySelectorAll('[data-tr-action]').forEach(function (btn) {
            var action = btn.getAttribute('data-tr-action');
            if (action === 'submit') btn.disabled = state.busy || blockSubmit;
            else if (action === 'goto-missing') btn.disabled = state.busy || blockSubmit <= 0;
            else btn.disabled = state.busy;
        });
        if (els.submitConfirm) els.submitConfirm.disabled = state.busy;
    }
    function renderAll() {
        var data = state.data || {};
        renderKpis(data.summary || {});
        if (els.scope) els.scope.textContent = data.can_manage_all ? 'HR/Admin queue' : 'Manager queue';
        populateLocalFilters(data.assignments || []);
        updateModeCounts(data.assignments || []);
        renderList(applyClientView(data.assignments || []));
        renderDetail(data.selected_assignment || null);
        restoreLocalDraft();
        icons();
    }
    function updateModeCounts(rows) {
        var counts = { action: 0, waiting: 0, completed: 0, all: rows.length };
        rows.forEach(function (row) {
            var status = String(row.status || '');
            if (['self_submitted','manager_draft'].indexOf(status) !== -1) counts.action++;
            if (['not_started','self_draft','sent_back_to_employee'].indexOf(status) !== -1) counts.waiting++;
            if (['manager_submitted','hr_calibration','finalized','published','locked'].indexOf(status) !== -1) counts.completed++;
        });
        Object.keys(counts).forEach(function (key) { var el = page.querySelector('[data-tr-mode-count="' + key + '"]'); if (el) el.textContent = counts[key]; });
    }
    function renderQueueOnly() {
        if (!state.data) return;
        renderList(applyClientView(state.data.assignments || []));
        icons();
    }
    function populateLocalFilters(rows) {
        populateSelect(els.localCycle, rows, function (row) { return String(row.cycle_id || row.cycle_name || ''); }, function (row) { return row.cycle_name || 'Cycle'; });
        populateSelect(els.localDepartment, rows, function (row) { return String(row.department_id || row.department_name || ''); }, function (row) { return row.department_name || 'Department'; });
    }
    function populateSelect(select, rows, valueFn, labelFn) {
        if (!select || select.getAttribute('data-tr-populated') === '1') return;
        var current = select.value || 'all';
        var map = Object.create(null);
        rows.forEach(function (row) {
            var value = String(valueFn(row) || '').trim();
            if (!value || map[value]) return;
            map[value] = String(labelFn(row) || value);
        });
        Object.keys(map).sort(function (a, b) { return map[a].localeCompare(map[b]); }).forEach(function (value) {
            var option = document.createElement('option');
            option.value = value;
            option.textContent = map[value];
            select.appendChild(option);
        });
        select.value = current;
        select.setAttribute('data-tr-populated', '1');
    }
    function applyClientView(rows) {
        var cycle = els.localCycle ? els.localCycle.value : 'all';
        var department = els.localDepartment ? els.localDepartment.value : 'all';
        var due = els.localDue ? els.localDue.value : 'all';
        var sort = els.localSort ? els.localSort.value : 'due';
        var out = rows.filter(function (row) {
            if (cycle !== 'all' && String(row.cycle_id || row.cycle_name || '') !== cycle) return false;
            if (department !== 'all' && String(row.department_id || row.department_name || '') !== department) return false;
            if (due !== 'all' && dueState(row) !== due) return false;
            var status = String(row.status || '');
            if (state.mode === 'action' && ['self_submitted','manager_draft'].indexOf(status) === -1) return false;
            if (state.mode === 'waiting' && ['not_started','self_draft','sent_back_to_employee'].indexOf(status) === -1) return false;
            if (state.mode === 'completed' && ['manager_submitted','hr_calibration','finalized','published','locked'].indexOf(status) === -1) return false;
            return true;
        });
        out.sort(queueSorter(sort));
        return out;
    }
    function queueSorter(sort) {
        return function (a, b) {
            if (sort === 'name') return String(a.employee_name || '').localeCompare(String(b.employee_name || ''));
            if (sort === 'department') {
                var dep = String(a.department_name || '').localeCompare(String(b.department_name || ''));
                return dep || String(a.employee_name || '').localeCompare(String(b.employee_name || ''));
            }
            if (sort === 'status') {
                var st = String(a.status_label || a.status || '').localeCompare(String(b.status_label || b.status || ''));
                return st || dueTimestamp(a) - dueTimestamp(b);
            }
            var urgency = dueRank(a) - dueRank(b);
            return urgency || dueTimestamp(a) - dueTimestamp(b) || String(a.employee_name || '').localeCompare(String(b.employee_name || ''));
        };
    }
    function dueState(row) {
        if (row.is_overdue) return 'overdue';
        var raw = row.due_state || row.manager_due_state || '';
        raw = String(raw).toLowerCase();
        if (raw === 'today' || raw === 'due_today') return 'today';
        if (raw === 'soon' || raw === 'due_soon') return 'soon';
        var ts = dueTimestamp(row);
        if (!isFinite(ts) || ts === Number.MAX_SAFE_INTEGER) return 'not_set';
        var now = new Date();
        var today = new Date(now.getFullYear(), now.getMonth(), now.getDate()).getTime();
        var days = Math.ceil((ts - today) / 86400000);
        if (days < 0) return 'overdue';
        if (days === 0) return 'today';
        if (days <= 3) return 'soon';
        return 'on_track';
    }
    function dueRank(row) {
        var ranks = { overdue: 0, today: 1, soon: 2, on_track: 3, not_set: 4 };
        var key = dueState(row);
        return Object.prototype.hasOwnProperty.call(ranks, key) ? ranks[key] : 4;
    }
    function dueTimestamp(row) {
        var value = row.manager_review_due || row.manager_review_due_at || row.manager_review_due_date || '';
        var ts = value ? new Date(value).getTime() : NaN;
        return isFinite(ts) ? ts : Number.MAX_SAFE_INTEGER;
    }
    function renderKpisLoading() {
        if (!els.kpis) return;
        els.kpis.innerHTML = '<article class="tr-kpi-card"><div><span>Loading</span><strong>—</strong></div><span class="tr-icon blue"><i data-lucide="loader-circle"></i></span><small>Fetching review workload…</small></article>';
    }
    function renderKpisError() {
        if (!els.kpis) return;
        els.kpis.innerHTML = '<article class="tr-kpi-card"><div><span>Summary unavailable</span><strong>—</strong></div><span class="tr-icon red"><i data-lucide="alert-circle"></i></span><small>Could not load KPI summary</small></article>';
    }
    function renderKpis(summary) {
        if (!els.kpis) return;
        var needsAction = parseInt(summary.ready_for_review || 0, 10) || 0;
        var items = [
            { value: needsAction, label: 'Needs Action', note: 'Ready reviews and active drafts', icon: 'circle-alert', tone: 'purple' },
            { value: summary.overdue_reviews || 0, label: 'Overdue', note: 'Manager reviews past due', icon: 'clock-alert', tone: 'red' },
            { value: summary.waiting_self_review || 0, label: 'Waiting', note: 'Waiting for employee action', icon: 'hourglass', tone: 'orange' },
            { value: summary.submitted_to_hr || 0, label: 'Completed', note: 'Submitted to downstream workflow', icon: 'circle-check', tone: 'green' }
        ];
        els.kpis.innerHTML = items.map(function (item) {
            return '<article class="tr-kpi-card"><div><span>' + esc(item.label) + '</span><strong>' + esc(String(item.value || 0)) + '</strong></div><span class="tr-icon ' + esc(item.tone) + '"><i data-lucide="' + esc(item.icon) + '"></i></span><small>' + esc(item.note) + '</small></article>';
        }).join('');
    }
    function setListLoading() {
        if (els.list) els.list.innerHTML = hrmsLoadingHtml('panel','Loading team reviews');
    }
    function renderList(rows) {
        if (els.count) els.count.textContent = String(rows.length || 0);
        if (!els.list) return;
        if (!rows.length) {
            var msg = 'No team reviews match the selected search, cycle, department, status, or due-state filters.';
            els.list.innerHTML = '<div class="tr-state"><strong>No reviews to show</strong><p>' + esc(msg) + '</p></div>';
            return;
        }
        var groups = groupRows(rows);
        els.list.innerHTML = groups.map(function (group) {
            return '<div class="tr-queue-group"><div class="tr-queue-group-head"><strong>' + esc(group.label) + '</strong><span>' + esc(group.rows.length) + ' employee(s)</span></div>' + group.rows.map(renderQueueCard).join('') + '</div>';
        }).join('');
    }
    function groupRows(rows) {
        var order = ['overdue', 'today', 'soon', 'on_track', 'draft', 'waiting', 'sent_back', 'submitted', 'other'];
        var labels = {
            overdue: 'Overdue — action required',
            today: 'Due today',
            soon: 'Due soon',
            on_track: 'On track',
            draft: 'Manager drafts',
            waiting: 'Waiting for employee self-review',
            sent_back: 'Sent back for rework',
            submitted: 'Submitted / read-only',
            other: 'Other'
        };
        var buckets = {};
        order.forEach(function (key) { buckets[key] = []; });
        rows.forEach(function (row) { buckets[queueGroupKey(row)].push(row); });
        return order.filter(function (key) { return buckets[key].length; }).map(function (key) {
            return { key: key, label: labels[key], rows: buckets[key] };
        });
    }
    function queueGroupKey(row) {
        var status = String(row.status || '');
        if (status === 'manager_draft') return 'draft';
        if (status === 'not_started' || status === 'self_draft') return 'waiting';
        if (status.indexOf('sent_back') === 0) return 'sent_back';
        if (status === 'manager_submitted' || status === 'hr_calibration' || status === 'finalized' || status === 'published') return 'submitted';
        if (status === 'self_submitted') {
            var due = dueState(row);
            if (due === 'not_set') return 'on_track';
            return due;
        }
        return 'other';
    }
    function renderQueueCard(row) {
        var id = parseInt(row.id || 0, 10) || 0;
        var active = id === state.selectedId ? ' active' : '';
        var due = dueState(row);
        var urgency = urgencyChip(due);
        var status = String(row.status || '');
        var actionLabel = state.dirty[id] || status === 'manager_draft' ? 'Continue' : 'Review';
        var unsaved = state.dirty[id] ? '<span class="erp-chip tr-unsaved-chip">Unsaved draft</span>' : '';
        return '<div class="tr-review-item' + active + '">' +
            '<button type="button" class="tr-review-item-main" data-tr-assignment="' + esc(row.id) + '">' +
            '<div class="tr-review-top"><div class="tr-review-main"><span class="tr-icon ' + statusTone(row.status) + '"><i data-lucide="user-round-check"></i></span><div><div class="tr-name">' + esc(row.employee_name || 'Employee') + '</div><div class="tr-meta">' + esc(row.employee_code || '') + ' · ' + esc(row.department_name || '') + ' · ' + esc(row.cycle_name || '') + '</div></div></div><span class="erp-chip ' + chipTone(row.status) + '">' + esc(row.status_label || row.status || '') + '</span></div>' +
            '<div class="tr-review-foot"><span class="erp-chip slate">Due: ' + esc(row.manager_review_due_label || 'Not set') + '</span>' + unsaved + '<span class="tr-queue-urgency">' + urgency + '</span></div>' +
            '</button>' +
            '<button type="button" class="erp-btn primary tr-queue-action" data-tr-assignment="' + esc(row.id) + '">' + esc(actionLabel) + '</button>' +
            '</div>';
    }
    function urgencyChip(due) {
        if (due === 'overdue') return '<span class="erp-chip red">Overdue</span>';
        if (due === 'today') return '<span class="erp-chip orange">Due today</span>';
        if (due === 'soon') return '<span class="erp-chip amber">Due soon</span>';
        if (due === 'not_set') return '<span class="erp-chip slate">No due date</span>';
        return '<span class="erp-chip emerald">On track</span>';
    }
    function renderDetail(detail) {
        if (!els.detail) return;
        if (!detail) {
            els.detail.innerHTML = '<div class="tr-state"><strong>No employee selected</strong><p>Select an employee from the review queue and choose Review to open the manager review.</p></div>';
            if (els.actionsDock) { els.actionsDock.innerHTML = ''; els.actionsDock.hidden = true; }
            return;
        }
        if (state.viewMode === 'review') applyViewMode();
        var canEdit = !!detail.can_review && canManage;
        var status = String(detail.status || '');
        var waitingSelf = status === 'not_started' || status === 'self_draft' || status === 'sent_back_to_employee';
        var selfReview = detail.self_review || {};
        var manager = detail.manager_review || {};
        var rec = manager.recommendation_json || {};
        var progress = managerProgress(detail.manager_sections || []);
        var questionAvg = rec.question_average_rating != null ? rec.question_average_rating : '—';
        var lastSaved = manager.updated_at_label || manager.updated_at || '';
        var mergedSections = mergeReviewSections(detail.self_sections || [], detail.manager_sections || []);
        var html = renderEmployeeContext(detail) + workflowRail(detail) + readinessBanner(detail);
        var actionHtml = '';
        if (canEdit && !waitingSelf) {
            var summaryText = progress.requiredMissing > 0
                ? esc(progress.requiredMissing) + ' required response(s) remaining'
                : 'Ready to submit.';
            var submitDisabled = progress.requiredMissing > 0 ? ' disabled' : '';
            actionHtml = '<div class="tr-actions tr-primary-actions" aria-label="Manager review actions"><span class="tr-actions-summary">' + summaryText + (lastSaved ? ' · Last saved ' + esc(lastSaved) : '') + ' <span class="tr-dirty" data-tr-dirty-indicator ' + (state.dirty[state.selectedId] ? '' : 'hidden') + '><i data-lucide="circle-dot"></i> Unsaved changes</span></span>' +
                (progress.requiredMissing > 0 ? '<button type="button" class="erp-btn" data-tr-action="goto-missing"><i data-lucide="arrow-down"></i> Go to missing question</button>' : '') +
                (canSendBack ? '<button type="button" class="erp-btn" data-tr-action="send-back"><i data-lucide="rotate-ccw"></i> Return to Employee</button>' : '') +
                '<button type="button" class="erp-btn" data-tr-action="save"><i data-lucide="save"></i> Save Draft</button>' +
                (canSubmit ? '<button type="button" class="erp-btn primary" data-tr-action="submit"' + submitDisabled + '><i data-lucide="send"></i> Submit Manager Review</button>' : '') + '</div>';
        }
        if (waitingSelf) {
            html += '<div class="tr-state"><strong>Manager review is waiting</strong><p>The employee must submit or resubmit the self-review before manager inputs are available.</p></div>';
        } else {
            if ((detail.attendance_weight_pct || 0) > 0) html += attendanceSignal(detail.attendance_evidence, detail.attendance_weight_pct);
            html += '<div class="tr-workspace-note"><i data-lucide="layout-list"></i><span>The review follows the template HR configured. Required manager questions are highlighted. Employee-only questions stay read-only, shared questions compare both sides, and manager-only questions show only your response area.</span></div>';
            if (!ratingScaleUsable(detail.rating_scale || {})) {
                html += ratingScaleBlockNote(detail.rating_scale || {});
            }
            html += renderMergedSections(mergedSections, canEdit && ratingScaleUsable(detail.rating_scale || {}), detail.rating_scale || {});
            html += renderOverallAssessment(detail, manager, rec, questionAvg, canEdit);
            html += '<details class="tr-rec-disclosure" ' + (hasRecommendation(rec) ? 'open' : '') + '><summary>Manager Recommendations · Optional workflow guidance</summary>' + renderRecommendations(manager, rec, canEdit) + '</details>';
            html += '<details class="tr-disclosure"><summary><span class="tr-disclosure-copy"><i data-lucide="folder-search"></i><span>Employee evidence & attendance</span><small>Overall self-review context and supporting records</small></span></summary><div class="tr-disclosure-body">' + selfReviewSummary(detail, selfReview) + attendancePanel(detail.attendance_evidence, detail.attendance_weight_pct) + '</div></details>';
            html += submitReadiness(detail, progress, manager);
        }
        els.detail.innerHTML = html;
        if (!waitingSelf && mergedSections.length > 0 && !els.detail.querySelector('.tr-question-text')) {
            els.detail.insertAdjacentHTML('afterbegin', '<div class="tr-state tr-render-diagnostic"><strong>Question content did not render</strong><p>Expected ' + esc(String(mergedSections.length)) + ' section(s) but no question text nodes were found. Data may be present; check the browser console or reload. Section borders without text usually indicate a render failure rather than missing API data.</p></div>');
        }
        if (els.actionsDock) {
            if (state.viewMode === 'review' && canEdit && !waitingSelf && actionHtml) {
                els.actionsDock.innerHTML = actionHtml;
                els.actionsDock.hidden = false;
            } else {
                els.actionsDock.innerHTML = '';
                els.actionsDock.hidden = true;
            }
        }
        syncActionButtons();
    }

    function renderEmployeeContext(detail) {
        var period = (detail.review_period_start_label || detail.review_period_start || '—') + ' – ' + (detail.review_period_end_label || detail.review_period_end || '—');
        return '<section class="tr-context" aria-label="Employee and appraisal context"><div class="tr-context-head"><div class="tr-context-person"><button type="button" class="tr-mobile-back" data-tr-back-queue aria-label="Back to review queue"><i data-lucide="arrow-left"></i></button><div><h3 class="tr-context-title">' + esc(detail.employee_name || 'Employee') + '</h3><p class="tr-context-sub">' + esc((detail.designation_name || 'Employee') + ' · ' + (detail.department_name || 'No department')) + '</p></div></div><span class="erp-chip ' + chipTone(detail.status) + '">' + esc(detail.status_label || detail.status || '') + '</span></div><div class="tr-context-meta"><span>' + esc(detail.cycle_name || 'Cycle') + '</span><span>' + esc(period) + '</span><span>Template: ' + esc(detail.template_name || '—') + '</span><span>Due: ' + esc(detail.manager_review_due_label || 'Not set') + '</span></div></section>';
    }
    function detailCard(label, value) { return '<div class="tr-detail-card"><span>' + esc(label) + '</span><strong>' + esc(value || '—') + '</strong></div>'; }
    function workflowRail(detail) {
        var status = String(detail.status || '');
        var stages = [['assigned','Assigned'],['self','Self Review'],['manager','Manager Review'],['approval','Approval'],['calibration','Calibration'],['management','Management'],['published','Published']];
        var rank = 0;
        if (['self_submitted','manager_draft'].indexOf(status) !== -1) rank = 2;
        else if (status === 'manager_submitted') rank = 3;
        else if (status === 'hr_calibration') rank = 4;
        else if (status === 'finalized') rank = 5;
        else if (status === 'published' || status === 'locked') rank = 6;
        else rank = status === 'not_started' || status === 'self_draft' || status === 'sent_back_to_employee' ? 1 : 0;
        return '<div class="tr-workflow-rail" aria-label="Appraisal workflow">' + stages.map(function (st, i) { var cls = i < rank ? ' done' : (i === rank ? ' current' : ''); var icon = i < rank ? 'circle-check' : (i === rank ? 'circle-dot' : 'circle'); return '<span class="tr-workflow-step' + cls + '"><i data-lucide="' + icon + '"></i>' + esc(st[1]) + '</span>'; }).join('') + '</div>';
    }
    function readinessBanner(detail) {
        var reason = detail.lock_reason || {}, code = String(reason.code || ''), tone = code === 'editable' ? 'ready' : (code === 'waiting_self_review' ? 'waiting' : (code === 'sent_back_to_employee' ? 'sent-back' : 'locked'));
        var extra = '';
        if (code === 'sent_back_to_employee') { var mgr = detail.manager_review || {}, rec = mgr.recommendation_json || {}, sentReason = rec.sent_back_reason || mgr.comments || ''; if (sentReason) extra = '<p><strong>Return reason:</strong> ' + esc(sentReason) + '</p>'; }
        if (code === 'submitted_or_locked') { var submitted = detail.manager_review_submitted_at_label || detail.manager_submitted_at_label || ''; if (submitted) extra = '<p>Submitted ' + esc(submitted) + ' · Current owner: ' + esc(nextStageLabel(detail.status)) + '</p>'; }
        return '<div class="tr-banner ' + esc(tone) + '"><i data-lucide="' + (tone === 'ready' ? 'clipboard-check' : 'info') + '"></i><div><strong>' + esc(reason.title || 'Review status') + '</strong><p>' + esc(reason.message || '') + '</p>' + extra + '</div></div>';
    }
    function attendanceSignal(e, weight) { e=e||{}; return '<div class="tr-status-line">' + statusBox('Attendance', e.has_data ? ((e.attendance_percentage || 0) + '%') : 'No data') + statusBox('Cycle weight', weight + '%') + statusBox('Late', e.late_days || 0) + statusBox('Absent', e.absent_days || 0) + '</div>'; }
    function statusBox(label, value) { return '<div class="tr-status-box"><span>' + esc(label) + '</span><strong>' + esc(String(value)) + '</strong></div>'; }
    function hasRecommendation(rec) { return !!(rec && ((rec.promotion && rec.promotion !== 'none') || (rec.pip && rec.pip !== 'none') || String(rec.hike_band || '').trim())); }
    function submitReadiness(detail, progress, manager) { return '<div class="tr-submit-readiness"><strong>Submission readiness</strong><div class="tr-submit-readiness-row"><span>Manager questions</span><strong>' + esc(progress.answered + ' / ' + progress.total) + '</strong></div><div class="tr-submit-readiness-row"><span>Required responses remaining</span><strong>' + esc(progress.requiredMissing) + '</strong></div><div class="tr-submit-readiness-row"><span>Overall manager rating</span><strong>' + esc(manager.overall_rating != null ? ratingDisplay(detail.rating_scale || {}, manager.overall_rating) : 'Required') + '</strong></div></div>'; }
    function selfReviewSummary(detail, selfReview) {
        var evidenceCount = countEvidence(detail.self_sections || []);
        var attendance = detail.attendance_evidence || {};
        var attendanceScore = attendance.has_data ? (attendance.attendance_evidence_score || attendance.attendance_percentage || '—') : '—';
        var submitted = selfReview.submitted_at_label || detail.self_review_submitted_at_label || 'Not submitted';
        var completion = (detail.self_answered_count || 0) + ' / ' + (detail.self_question_count || 0);
        return '<section class="tr-summary" aria-label="Employee self-review summary">' +
            '<h4>Employee self-review summary</h4>' +
            '<div class="tr-summary-grid">' +
            detailCard('Overall self-rating', selfReview.overall_rating != null ? selfReview.overall_rating : 'Not rated') +
            detailCard('Completion', completion) +
            detailCard('Submitted', submitted) +
            detailCard('Evidence files', evidenceCount) +
            detailCard('Attendance score', attendanceScore) +
            '</div>' +
            (selfReview.strengths ? '<div class="tr-summary-note"><span>Strengths</span>' + esc(selfReview.strengths) + '</div>' : '') +
            (selfReview.improvement_areas ? '<div class="tr-summary-note"><span>Improvement areas</span>' + esc(selfReview.improvement_areas) + '</div>' : '') +
            (selfReview.comments ? '<div class="tr-summary-note"><span>Employee comments</span>' + esc(selfReview.comments) + '</div>' : '') +
            '</section>';
    }
    function attendancePanel(e, cycleWeight) {
        e = e || {};
        var weight = cycleWeight != null ? parseFloat(cycleWeight) : parseFloat(e.weight_pct || e.attendance_weight_pct || 0);
        if (!isFinite(weight)) weight = 0;
        var policy = weight > 0
            ? 'Attendance contributes <strong>' + esc(weight) + '%</strong> to this cycle\'s final score.'
            : 'Attendance is advisory for this cycle and does not affect the final score.';
        var tone = e.risk_level === 'healthy' ? 'green' : (e.risk_level === 'watch' ? 'orange' : (e.risk_level === 'risk' ? 'red' : 'slate'));
        if (!e.has_data) {
            return '<div class="tr-section"><div class="tr-section-head"><h4>Attendance evidence</h4><span class="erp-chip slate">No data</span></div><div class="tr-section-body"><div class="tr-attendance-policy"><i data-lucide="info"></i> ' + policy + '</div><div class="tr-state"><strong>No attendance evidence</strong><p>' + esc(e.message || 'No attendance records found for this appraisal period.') + '</p></div></div></div>';
        }
        return '<div class="tr-section"><div class="tr-section-head"><h4>Attendance evidence</h4><span class="erp-chip ' + tone + '">Score ' + esc(e.attendance_evidence_score || 0) + '</span></div><div class="tr-section-body">' +
            '<div class="tr-attendance-policy"><i data-lucide="info"></i> ' + policy + '</div>' +
            '<p class="tr-assessment-help">Read-only attendance summary for this review period. Corrections belong in the Attendance workflow.</p>' +
            '<div class="tr-status-line">' +
            statusBox('Attendance %', (e.attendance_percentage || 0) + '%') +
            statusBox('Cycle weight', weight + '%') +
            statusBox('Present / working', (e.present_days || 0) + ' / ' + (e.working_days || 0)) +
            statusBox('Late / absent', (e.late_days || 0) + ' / ' + (e.absent_days || 0)) +
            statusBox('Missed / manual', (e.missed_punch_days || 0) + ' / ' + (e.manual_days || 0)) +
            statusBox('Risk status', e.risk_level || '—') +
            '</div></div></div>';
    }
    function buildSelfQuestionMap(sections) { var map={}; sections.forEach(function(sec){(sec.questions||[]).forEach(function(q){map[String(q.question_id)]=q;});}); return map; }
    function mergeReviewSections(selfSections, managerSections) {
        var orderKeys = [], sections = Object.create(null);
        function sectionKey(sec) { return sec.section_id != null ? ('id:' + sec.section_id) : (sec.section_key || ('name:' + String(sec.section_name || 'General').trim().toLowerCase())); }
        function orderOf(sec) { var n = parseInt(sec.section_order, 10); return isFinite(n) ? n : 999; }
        function ensure(sec) {
            var key = sectionKey(sec);
            if (!sections[key]) {
                sections[key] = {
                    section_id: sec.section_id,
                    section_name: sec.section_name || 'General',
                    section_order: orderOf(sec),
                    items: [],
                    map: Object.create(null)
                };
                orderKeys.push(key);
            } else {
                sections[key].section_order = Math.min(sections[key].section_order, orderOf(sec));
            }
            return sections[key];
        }
        function questionOrderOf(q) { var n = parseInt(q.sort_order, 10); return isFinite(n) ? n : 999; }
        function add(list, side) {
            (list || []).forEach(function (sec) {
                var target = ensure(sec);
                (sec.questions || []).forEach(function (q) {
                    var id = q.question_id != null ? String(q.question_id) : '';
                    if (!id) return;
                    if (!target.map[id]) {
                        target.map[id] = {
                            question_id: q.question_id,
                            employee: null,
                            manager: null,
                            base: q,
                            sort_order: questionOrderOf(q)
                        };
                        target.items.push(target.map[id]);
                    } else {
                        target.map[id].sort_order = Math.min(target.map[id].sort_order, questionOrderOf(q));
                    }
                    target.map[id][side] = q;
                    if (side === 'manager') target.map[id].base = q;
                });
            });
        }
        add(selfSections, 'employee');
        add(managerSections, 'manager');
        return orderKeys.map(function (key) { return sections[key]; })
            .filter(function (sec) { return sec.items.length > 0; })
            .map(function (sec) {
                sec.items.sort(function (a, b) {
                    if (a.sort_order !== b.sort_order) return a.sort_order - b.sort_order;
                    return String(a.question_id).localeCompare(String(b.question_id));
                });
                sec._firstQuestionOrder = sec.items.length ? sec.items[0].sort_order : 999;
                return sec;
            })
            .sort(function (a, b) {
                if (a.section_order !== b.section_order) return a.section_order - b.section_order;
                if (a._firstQuestionOrder !== b._firstQuestionOrder) return a._firstQuestionOrder - b._firstQuestionOrder;
                return String(a.section_name).localeCompare(String(b.section_name));
            });
    }
    function countEvidence(sections) { var count=0; sections.forEach(function(sec){(sec.questions||[]).forEach(function(q){var files=q.evidence_files||asObj((q.answer||{}).answer_json).evidence_files||[];count+=files.length;});});return count; }
    function sectionStats(section) { var total=0,answered=0,requiredMissing=0,weight=section.total_weight||0;(section.questions||[]).forEach(function(q){total++;if(q.is_answered)answered++;if(q.is_required&&!q.is_answered)requiredMissing++;});return {total:total,answered:answered,requiredMissing:requiredMissing,weight:weight}; }
    function managerProgress(sections) { var total=0,answered=0,requiredMissing=0;sections.forEach(function(sec){var x=sectionStats(sec);total+=x.total;answered+=x.answered;requiredMissing+=x.requiredMissing;});return {total:total,answered:answered,requiredMissing:requiredMissing}; }
    function renderMergedSections(sections, canEdit, scale) {
        if (!sections.length) return '<div class="tr-state"><strong>No template questions configured</strong><p>This template has no review questions. You can still provide an overall manager assessment if permitted.</p></div>';
        var sequence = 0;
        return sections.filter(function (section) { return section.items && section.items.length > 0; }).map(function (section) {
            var managerQuestions = section.items.filter(function (item) { return !!item.manager; });
            var stats = {
                total: managerQuestions.length,
                answered: managerQuestions.filter(function (i) { return i.manager && i.manager.is_answered; }).length,
                requiredMissing: managerQuestions.filter(function (i) { return i.manager && i.manager.is_required && !i.manager.is_answered; }).length
            };
            var chipText = stats.total
                ? esc(stats.answered + ' / ' + stats.total + ' complete')
                : esc(section.items.length + ' question' + (section.items.length === 1 ? '' : 's'));
            var itemsHtml = section.items.map(function (item) {
                sequence++;
                try {
                    return renderQuestionComparison(item, sequence, canEdit, scale);
                } catch (err) {
                    var q = item.base || item.manager || item.employee || {};
                    return '<div class="tr-question tr-question-error"><div class="tr-section-head"><h4>' + esc(section.section_name || 'General') + '</h4></div><div class="tr-question-text">' + esc(q.question_text || 'Question') + '</div><div class="tr-banner waiting"><strong>Could not render this question</strong><p>' + esc(err && err.message ? err.message : 'Unexpected render error.') + '</p></div></div>';
                }
            }).join('');
            return '<div class="tr-section"><div class="tr-section-head"><h4>' + esc(section.section_name || 'General') + '</h4><span class="erp-chip purple">' + chipText + '</span></div><div class="tr-section-body">' + itemsHtml + '</div></div>';
        }).join('');
    }
    function renderQuestionComparison(item, num, canEdit, scale) {
        var q = item.base || item.manager || item.employee || {}, selfQ = item.employee, managerQ = item.manager;
        var mode = managerQ && selfQ ? 'shared' : (managerQ ? 'manager' : 'employee');
        var meta = q.meta || {}, help = meta.help_text || meta.rating_guidance || '';
        var required = managerQ && parseInt(managerQ.is_required || 0, 10) ? 'Required manager response' : (selfQ && parseInt(selfQ.is_required || 0, 10) ? 'Required employee response' : 'Optional');
        var missingRequired = !!(managerQ && parseInt(managerQ.is_required || 0, 10) && !managerQ.is_answered);
        var cols = '';
        if (mode === 'employee') cols = '<div class="tr-compare-col"><span class="tr-compare-label">Employee response</span>' + renderEmployeeAnswer(selfQ, scale, true) + '</div>';
        else if (mode === 'manager') cols = '<div class="tr-compare-col"><span class="tr-compare-label">Manager response required</span>' + renderManagerAnswer(managerQ, null, canEdit, scale) + '</div>';
        else cols = '<div class="tr-compare-col"><span class="tr-compare-label">Employee</span>' + renderEmployeeAnswer(selfQ, scale, false) + '</div><div class="tr-compare-col"><span class="tr-compare-label">Manager</span>' + renderManagerAnswer(managerQ, selfQ, canEdit, scale) + '</div>';
        return '<div class="tr-question audience-' + mode + (missingRequired ? ' required-missing' : '') + '"><div class="tr-question-top"><div class="tr-question-main"><span class="tr-q-num">' + esc(num) + '</span><div><div class="tr-question-text">' + esc(q.question_text || '') + '</div><div class="tr-question-meta"><span class="tr-audience-chip">' + esc(mode === 'shared' ? 'Employee + Manager' : (mode === 'manager' ? 'Manager only' : 'Employee only')) + '</span> · ' + esc(q.question_type_label || '') + ' · ' + esc(q.weight_pct || 0) + '% weight · ' + esc(required) + (help ? ' · ' + esc(help) : '') + '</div></div></div>' + (missingRequired ? '<span class="tr-question-required"><span class="erp-chip orange">Response required</span></span>' : '') + '</div><div class="tr-compare ' + (mode === 'shared' ? '' : 'single') + '">' + cols + '</div></div>';
    }

    function managerQuestionGroup(q) {
        var type = String(q && q.question_type || 'text').toLowerCase();
        if (['rating_5','rating_10','competency','behavior','leadership','manager_only','hr_only'].indexOf(type) !== -1) return 'rating';
        if (type === 'yes_no') return 'yes_no';
        if (type === 'dropdown') return 'dropdown';
        if (type === 'kra' || type === 'goal') return 'goal';
        if (type === 'numeric') return 'numeric';
        if (type === 'evidence') return 'evidence';
        if (type === 'attendance') return 'attendance';
        return 'text';
    }
    function renderEmployeeAnswer(q, scale, employeeOnly) {
        if (!q) return employeeOnly ? '<div class="tr-readonly">No employee response recorded.</div>' : '<div class="tr-readonly">No employee response.</div>';
        var a = q.answer || {}, aj = asObj(a.answer_json), meta = q.meta || {}, group = managerQuestionGroup(q), html = '';
        if (group === 'rating' || group === 'goal') {
            if (a.rating_value != null) html += '<div class="tr-rating-value">' + esc(ratingDisplay(scale || {}, a.rating_value)) + '</div>';
        }
        if (group === 'yes_no' || group === 'dropdown') {
            if (a.answer_text) html += '<div class="tr-readonly">' + esc(a.answer_text) + '</div>';
            if (aj.note) html += '<div class="tr-readonly">Note: ' + esc(aj.note) + '</div>';
        } else if (group === 'goal' || group === 'numeric') {
            html += '<div class="tr-kra-grid">' +
                detailCard(meta.target_label || 'Target', aj.target_value || meta.target_value || '—') +
                detailCard('Actual' + (meta.measurement_unit ? ' (' + meta.measurement_unit + ')' : ''), aj.actual_value || '—') +
                detailCard('Outcome note', aj.variance_note || a.answer_text || '—') +
                '</div>';
            if (a.answer_text && aj.variance_note) html += '<div class="tr-readonly">' + esc(a.answer_text) + '</div>';
        } else if (group === 'attendance') {
            html += '<div class="tr-readonly">' + esc(a.answer_text || 'No attendance explanation provided.') + '</div>';
        } else if (a.answer_text) {
            html += '<div class="tr-readonly">' + esc(a.answer_text) + '</div>';
        }
        if (!html.trim()) html = '<div class="tr-readonly">No answer provided.</div>';
        html += evidenceList(q);
        return html;
    }
    function evidenceList(q) {
        var a = q.answer || {};
        var aj = asObj(a.answer_json);
        var files = q.evidence_files || aj.evidence_files || [];
        if (!files.length) return '';
        return '<div class="tr-file-list">' + files.map(function (f) {
            var url = fileUrl(f.file_url || f.download_url || '');
            if (!url) return '';
            var fname = f.original_name || f.stored_name || 'Evidence file';
            return '<div class="tr-file-link"><span title="' + esc(fname) + '"><i data-lucide="paperclip"></i> ' + esc(fname) + '<small>' + esc(f.size_label || f.mime_type || '') + '</small></span><span><a href="' + esc(url) + '" target="_blank" rel="noopener noreferrer">View</a> · <a href="' + esc(url) + '" download>Download</a></span></div>';
        }).join('') + '</div>';
    }
    function renderManagerAnswer(q, selfQ, canEdit, scale) {
        if (!canEdit) return renderManagerReadonly(q);
        var a = q.answer || {}, meta = q.meta || {}, group = managerQuestionGroup(q);
        if (group === 'rating' || group === 'goal') {
            if (!ratingScaleUsable(scale)) {
                var prefixBlocked = '';
                if (group === 'goal') {
                    prefixBlocked = '<div class="tr-kra-grid">' +
                        detailCard(meta.target_label || 'Target', asObj(a.answer_json).target_value || meta.target_value || '—') +
                        detailCard('Employee actual', asObj(((selfQ || {}).answer || {}).answer_json).actual_value || '—') +
                        detailCard('Measurement', meta.measurement_unit || 'Not set') +
                        '</div>';
                }
                return prefixBlocked + ratingScaleBlockNote(scale);
            }
            var max = parseInt(scale.max, 10);
            var prefix = '';
            if (group === 'goal') {
                prefix = '<div class="tr-kra-grid">' +
                    detailCard(meta.target_label || 'Target', asObj(a.answer_json).target_value || meta.target_value || '—') +
                    detailCard('Employee actual', asObj(((selfQ || {}).answer || {}).answer_json).actual_value || '—') +
                    detailCard('Measurement', meta.measurement_unit || 'Not set') +
                    '</div>';
            }
            return prefix + ratingSegments('tr-rating-' + q.question_id, max, a.rating_value, 'data-tr-answer-rating', q.question_id, false, scale) +
                '<label class="erp-field"><span>Manager comment</span><textarea class="tr-textarea" data-tr-answer-text="' + esc(q.question_id) + '" placeholder="Manager evidence or comments…">' + esc(a.answer_text || '') + '</textarea></label>';
        }
        if (group === 'yes_no') {
            return yesNoSegments('tr-yn-' + q.question_id, a.answer_text, q.question_id, false, meta.yes_label || 'Yes', meta.no_label || 'No') +
                '<label class="erp-field"><span>Optional note</span><textarea class="tr-textarea" data-tr-answer-json-key="note" data-tr-answer-json-id="' + esc(q.question_id) + '" placeholder="Optional note…">' + esc(asObj(a.answer_json).note || '') + '</textarea></label>';
        }
        if (group === 'dropdown') {
            var opts = '<option value="">' + esc(meta.dropdown_placeholder || 'Select option') + '</option>';
            (q.options || []).forEach(function (opt) { opts += '<option value="' + esc(opt) + '" ' + selected(a.answer_text, opt) + '>' + esc(opt) + '</option>'; });
            return '<label class="erp-field"><span>Manager selection</span><select class="tr-select" data-tr-answer-text="' + esc(q.question_id) + '">' + opts + '</select></label>' +
                '<label class="erp-field"><span>Optional note</span><textarea class="tr-textarea" data-tr-answer-json-key="note" data-tr-answer-json-id="' + esc(q.question_id) + '" placeholder="Optional note…">' + esc(asObj(a.answer_json).note || '') + '</textarea></label>';
        }
        if (group === 'numeric') {
            var ajNum = asObj(a.answer_json);
            return '<div class="tr-kra-grid">' +
                detailCard(meta.target_label || 'Target', meta.target_value || ajNum.target_value || '—') +
                detailCard('Employee actual', (asObj(((selfQ || {}).answer || {}).answer_json).actual_value || '—') + (meta.measurement_unit ? ' ' + meta.measurement_unit : '')) +
                detailCard('Comparison', label(meta.numeric_comparison || 'higher_better')) +
                '</div>' +
                '<label class="erp-field"><span>Manager verified actual</span><input class="tr-input" inputmode="decimal" data-tr-answer-json-key="actual_value" data-tr-answer-json-id="' + esc(q.question_id) + '" value="' + esc(ajNum.actual_value || '') + '" placeholder="Enter verified actual"></label>' +
                '<label class="erp-field"><span>Manager comment</span><textarea class="tr-textarea" data-tr-answer-text="' + esc(q.question_id) + '" placeholder="Explain variance, quality, or verification context…">' + esc(a.answer_text || '') + '</textarea></label>';
        }
        if (group === 'evidence') {
            return '<label class="erp-field"><span>Manager evidence assessment</span><textarea class="tr-textarea" data-tr-answer-text="' + esc(q.question_id) + '" placeholder="Comment on the evidence provided…">' + esc(a.answer_text || '') + '</textarea></label>';
        }
        if (group === 'attendance') {
            return '<label class="erp-field"><span>Manager attendance context</span><textarea class="tr-textarea" data-tr-answer-text="' + esc(q.question_id) + '" placeholder="Add attendance context or verified exception notes…">' + esc(a.answer_text || '') + '</textarea></label>';
        }
        var maxLength = parseInt(meta.max_length || 2000, 10) || 2000;
        if (meta.response_mode === 'short') {
            return '<label class="erp-field"><span>Manager response</span><input class="tr-input" maxlength="' + esc(maxLength) + '" data-tr-answer-text="' + esc(q.question_id) + '" value="' + esc(a.answer_text || '') + '" placeholder="Short response"></label>';
        }
        return '<label class="erp-field"><span>Manager response</span><textarea class="tr-textarea" maxlength="' + esc(maxLength) + '" data-tr-answer-text="' + esc(q.question_id) + '" placeholder="Manager response…">' + esc(a.answer_text || '') + '</textarea></label>';
    }
    function renderManagerReadonly(q) {
        var a = q.answer || {}, aj = asObj(a.answer_json), meta = q.meta || {}, group = managerQuestionGroup(q), parts = [];
        if (a.rating_value != null) parts.push('Rating: ' + a.rating_value);
        if (group === 'numeric' && aj.actual_value) parts.push('Actual: ' + aj.actual_value + (meta.measurement_unit ? ' ' + meta.measurement_unit : ''));
        if (a.answer_text) parts.push(a.answer_text);
        if (aj.note) parts.push('Note: ' + aj.note);
        return '<div class="tr-readonly">' + esc(parts.length ? parts.join(' · ') : 'No manager answer yet.') + '</div>';
    }
    function scaleAnchor(scale, value){var list=(scale&&scale.anchors)||[];for(var i=0;i<list.length;i++){if(String(list[i].value)===String(value))return list[i];}var labels=(scale&&scale.labels)||{};return {value:value,label:labels[String(value)]||('Rating '+value),description:''};}
    function ratingDisplay(scale,value){if(value==null||value==='')return 'Not rated';var a=scaleAnchor(scale,value);return String(value)+' — '+String(a.label||('Rating '+value));}
    function ratingScaleUsable(scale){scale=scale||{};if(scale.valid===false||scale.error)return false;var min=parseInt(scale.min,10),max=parseInt(scale.max,10);return isFinite(min)&&isFinite(max)&&max>min&&max<=10;}
    function ratingScaleBlockNote(scale){return '<div class="tr-state"><strong>Rating scale unavailable</strong><p>'+esc((scale&&scale.error)||'This published cycle has no usable frozen rating scale. Manager rating input is blocked until HR repairs the cycle scale.')+'</p></div>';}
    function scaleGuideHtml(scale) {
        if (!ratingScaleUsable(scale)) return '';
        var min = parseInt(scale.min, 10), max = parseInt(scale.max, 10), ranges = [], i;
        function isGeneric(label, value) {
            return !label || /^rating\s*\d+$/i.test(String(label)) || String(label) === String(value);
        }
        // Prefer meaningful anchors (skip filler "Rating N"); expand description ranges when present.
        for (i = min; i <= max; i++) {
            var a = scaleAnchor(scale, i), label = String(a.label || ''), desc = String(a.description || '').trim();
            if (isGeneric(label, i) && !desc) continue;
            var from = i, to = i;
            var m = desc.match(/^(\d+)\s*[-–]\s*(\d+)$/);
            if (m) {
                from = parseInt(m[1], 10);
                to = parseInt(m[2], 10);
                i = Math.max(i, to);
            } else {
                // Merge consecutive identical non-generic labels.
                while (i + 1 <= max) {
                    var next = scaleAnchor(scale, i + 1);
                    if (String(next.label || '') !== label || isGeneric(next.label, i + 1)) break;
                    i++;
                    to = i;
                }
            }
            if (!isGeneric(label, from)) ranges.push({ from: from, to: to, label: label });
        }
        if (!ranges.length) {
            var start = min, currentLabel = scaleAnchor(scale, min).label || '';
            for (i = min + 1; i <= max + 1; i++) {
                var lab = i <= max ? (scaleAnchor(scale, i).label || '') : null;
                if (i > max || lab !== currentLabel) {
                    ranges.push({ from: start, to: i - 1, label: currentLabel || ('Rating ' + start) });
                    start = i;
                    currentLabel = lab || '';
                }
            }
        }
        if (!ranges.length) return '';
        return '<details class="tr-scale-guide"><summary>Scale guide</summary><ul>' + ranges.map(function (r) {
            var rangeText = r.from === r.to ? String(r.from) : (r.from + '–' + r.to);
            return '<li>' + esc(rangeText + '   ' + r.label) + '</li>';
        }).join('') + '</ul></details>';
    }
    function ratingSelectedHtml(scale, value) {
        return '<p class="tr-rating-selected">Selected: ' + esc(value != null && value !== '' ? ratingDisplay(scale, value) : 'Not rated') + '</p>';
    }
    function ratingSegments(name, max, value, attr, qid, locked, scale) {
        if (!ratingScaleUsable(scale) && !(isFinite(max) && max > 0)) return ratingScaleBlockNote(scale);
        var html = '<fieldset class="tr-rating-group"><legend>Rating</legend>';
        for (var i = parseInt((scale || {}).min || 1, 10); i <= max; i++) {
            var checked = selected(value, String(i)) === 'selected' ? ' checked' : '';
            html += '<label class="tr-rating-opt"><input type="radio" name="' + esc(name) + '" value="' + i + '" ' + attr + '="' + esc(qid) + '"' + checked + (locked ? ' disabled' : '') + '><span>' + i + '</span></label>';
        }
        return html + '</fieldset>' + ratingSelectedHtml(scale || {}, value) + scaleGuideHtml(scale || {});
    }
    function overallRatingSegments(scale, value) {
        if (!ratingScaleUsable(scale)) return ratingScaleBlockNote(scale);
        var max = parseInt(scale.max, 10), min = parseInt(scale.min, 10), html = '<fieldset class="tr-rating-group"><legend>Manager overall rating</legend>';
        for (var i = min; i <= max; i++) {
            var checked = selected(value, String(i)) === 'selected' ? ' checked' : '';
            html += '<label class="tr-rating-opt"><input type="radio" name="tr-overall-rating" value="' + i + '" data-tr-field="overall_rating"' + checked + '><span>' + i + '</span></label>';
        }
        return html + '</fieldset>' + ratingSelectedHtml(scale, value) + scaleGuideHtml(scale);
    }
    function yesNoSegments(name, value, qid, locked, yesLabel, noLabel) {
        yesLabel = yesLabel || 'Yes'; noLabel = noLabel || 'No';
        var html = '<fieldset class="tr-segment-group"><legend>Choose one</legend>';
        [yesLabel, noLabel].forEach(function (option) {
            var checked = String(value || '') === String(option) ? ' checked' : '';
            html += '<label class="tr-segment-opt"><input type="radio" name="' + esc(name) + '" value="' + esc(option) + '" data-tr-answer-text="' + esc(qid) + '"' + checked + (locked ? ' disabled' : '') + '><span>' + esc(option) + '</span></label>';
        });
        return html + '</fieldset>';
    }
    function renderOverallAssessment(detail, manager, rec, questionAvg, canEdit) {
        var scale = detail.rating_scale || {};
        var scaleOk = ratingScaleUsable(scale);
        var locked = !canEdit || !scaleOk;
        var ratingControl = (canEdit && scaleOk)
            ? overallRatingSegments(scale, manager.overall_rating)
            : (!scaleOk
                ? ratingScaleBlockNote(scale)
                : '<div class="tr-readonly">' + esc(manager.overall_rating != null ? ratingDisplay(scale, manager.overall_rating) : 'Not rated') + '</div>');
        return '<section class="tr-assessment" aria-label="Manager overall assessment">' +
            '<h4>Manager overall assessment</h4>' +
            '<p class="tr-assessment-help">Official manager score for approval and calibration. Per-question ratings are supporting evidence. Question average reference: <strong>' + esc(questionAvg) + '</strong></p>' +
            '<div><span class="tr-compare-label">Manager overall rating</span>' + ratingControl + '</div>' +
            '<div class="tr-summary-grid">' +
            fieldTextarea('Key strengths', 'strengths', manager.strengths, locked) +
            fieldTextarea('Improvement concerns', 'improvement_areas', manager.improvement_areas, locked) +
            fieldTextarea('Overall manager comments', 'comments', manager.comments, locked) +
            '</div></section>';
    }
    function fieldTextarea(label, field, value, locked) {
        return '<label class="erp-field"><span>' + esc(label) + '</span><textarea class="tr-textarea" data-tr-field="' + esc(field) + '" ' + (locked ? 'disabled' : '') + ' placeholder="' + esc(label) + '…">' + esc(value || '') + '</textarea></label>';
    }
    function renderRecommendations(manager, rec, canEdit) {
        var locked = !canEdit;
        var dis = locked ? 'disabled' : '';
        return '<section class="tr-assessment" aria-label="Recommendations">' +
            '<h4>Recommendations</h4>' +
            '<div class="tr-rec-groups">' +
            '<div class="tr-rec-group"><h5>Career action</h5><label class="erp-field"><span>Promotion recommendation</span><select class="tr-select" data-tr-recommendation="promotion" ' + dis + '><option value="none">No recommendation</option><option value="recommended" ' + selected(rec.promotion, 'recommended') + '>Recommended</option><option value="defer" ' + selected(rec.promotion, 'defer') + '>Defer</option></select></label></div>' +
            '<div class="tr-rec-group"><h5>Compensation action</h5><label class="erp-field"><span>Increment / hike band</span><input class="tr-input" data-tr-recommendation="hike_band" value="' + esc(rec.hike_band || '') + '" placeholder="Example: 8–10%" ' + dis + '></label></div>' +
            '<div class="tr-rec-group"><h5>Corrective action</h5><label class="erp-field"><span>PIP recommendation</span><select class="tr-select" data-tr-recommendation="pip" ' + dis + '><option value="none">No PIP</option><option value="recommended" ' + selected(rec.pip, 'recommended') + '>Recommend PIP</option></select></label></div>' +
            '</div></section>';
    }
    function handleDraftChange(event) {
        if (!state.selectedId || !event.target.closest('[data-tr-answer-rating],[data-tr-answer-text],[data-tr-answer-note],[data-tr-answer-json-key],[data-tr-field],[data-tr-recommendation]')) return;
        var firstChange = !state.dirty[state.selectedId];
        state.dirty[state.selectedId] = true;
        state.drafts[state.selectedId] = collectPayload();
        updateDirtyIndicator();
        if (firstChange) renderQueueOnly();
    }
    function saveLocalDraft() {
        if (!state.selectedId || !els.detail || !els.detail.querySelector('[data-tr-field],[data-tr-answer-rating],[data-tr-answer-text],[data-tr-answer-json-key],[data-tr-recommendation]')) return;
        state.drafts[state.selectedId] = collectPayload();
    }
    function restoreLocalDraft() {
        var draft = state.drafts[state.selectedId];
        if (!draft || !els.detail) { updateDirtyIndicator(); return; }
        Object.keys(draft.answers || {}).forEach(function (id) {
            var answer = draft.answers[id] || {};
            if (answer.rating_value != null) {
                var rating = els.detail.querySelector('[data-tr-answer-rating="' + cssAttr(id) + '"][value="' + cssAttr(answer.rating_value) + '"]');
                if (rating) rating.checked = true;
            }
            var textEl = els.detail.querySelector('[data-tr-answer-text="' + cssAttr(id) + '"]');
            if (textEl) {
                if (textEl.type === 'radio') {
                    var selectedText = els.detail.querySelector('[data-tr-answer-text="' + cssAttr(id) + '"][value="' + cssAttr(answer.answer_text || '') + '"]');
                    if (selectedText) selectedText.checked = true;
                } else {
                    textEl.value = answer.answer_text || '';
                }
            }
            var noteEl = els.detail.querySelector('[data-tr-answer-note="' + cssAttr(id) + '"]');
            if (noteEl) noteEl.value = (asObj(answer.answer_json).note || '');
            els.detail.querySelectorAll('[data-tr-answer-json-id="' + cssAttr(id) + '"]').forEach(function (jsonEl) {
                var key = jsonEl.getAttribute('data-tr-answer-json-key');
                if (key) jsonEl.value = (asObj(answer.answer_json)[key] || '');
            });
        });
        Object.keys(draft).forEach(function (key) {
            if (key === 'answers' || key === 'recommendation' || key === 'assignment_id') return;
            var field = els.detail.querySelector('[data-tr-field="' + cssAttr(key) + '"]');
            if (!field) return;
            if (field.type === 'radio') {
                var radio = els.detail.querySelector('[data-tr-field="' + cssAttr(key) + '"][value="' + cssAttr(draft[key]) + '"]');
                if (radio) radio.checked = true;
            } else {
                field.value = draft[key] == null ? '' : draft[key];
            }
        });
        Object.keys(draft.recommendation || {}).forEach(function (key) {
            var field = els.detail.querySelector('[data-tr-recommendation="' + cssAttr(key) + '"]');
            if (field) field.value = draft.recommendation[key] == null ? '' : draft.recommendation[key];
        });
        updateDirtyIndicator();
    }
    function updateDirtyIndicator() {
        var indicator = page.querySelector('[data-tr-dirty-indicator]');
        if (indicator) indicator.hidden = !state.dirty[state.selectedId];
    }
    function cssAttr(value) {
        return String(value == null ? '' : value).replace(/\\/g, '\\\\').replace(/"/g, '\\"');
    }
    function collectPayload() {
        var payload = { assignment_id: state.selectedId, answers: {}, recommendation: {} };
        page.querySelectorAll('[data-tr-answer-rating]').forEach(function (el) {
            if (!el.checked) return;
            var id = el.getAttribute('data-tr-answer-rating');
            payload.answers[id] = payload.answers[id] || {};
            payload.answers[id].rating_value = el.value;
        });
        page.querySelectorAll('[data-tr-answer-text]').forEach(function (el) {
            if (el.type === 'radio' && !el.checked) return;
            var id = el.getAttribute('data-tr-answer-text');
            payload.answers[id] = payload.answers[id] || {};
            payload.answers[id].answer_text = el.value;
        });
        page.querySelectorAll('[data-tr-answer-note]').forEach(function (el) {
            var id = el.getAttribute('data-tr-answer-note');
            payload.answers[id] = payload.answers[id] || {};
            payload.answers[id].answer_json = asObj(payload.answers[id].answer_json);
            payload.answers[id].answer_json.note = el.value;
        });
        page.querySelectorAll('[data-tr-answer-json-key]').forEach(function (el) {
            var id = el.getAttribute('data-tr-answer-json-id');
            var key = el.getAttribute('data-tr-answer-json-key');
            if (!id || !key) return;
            payload.answers[id] = payload.answers[id] || {};
            payload.answers[id].answer_json = asObj(payload.answers[id].answer_json);
            payload.answers[id].answer_json[key] = el.value;
        });
        page.querySelectorAll('[data-tr-field]').forEach(function (el) {
            if (el.type === 'radio' && !el.checked) return;
            payload[el.getAttribute('data-tr-field')] = el.value;
        });
        page.querySelectorAll('[data-tr-recommendation]').forEach(function (el) {
            payload.recommendation[el.getAttribute('data-tr-recommendation')] = el.value;
        });
        return payload;
    }
    function submitAction(action) {
        if (!state.selectedId) { showToast('Select a team review first.', true); return; }
        if (state.busy) return;
        if (action === 'goto-missing') { gotoMissingQuestion(); return; }
        if (action === 'send-back') { openSendBackModal(); return; }
        if (action === 'submit') { openSubmitModal(); return; }
        postAction('save', collectPayload());
    }
    function gotoMissingQuestion() {
        if (!els.detail) return;
        var target = els.detail.querySelector('.tr-question.required-missing');
        if (!target) return;
        target.scrollIntoView({ behavior: 'smooth', block: 'center' });
        var input = target.querySelector('input:not([type="hidden"]), textarea, select');
        if (input) setTimeout(function () { input.focus({ preventScroll: true }); }, 350);
    }
    function openSendBackModal() {
        if (!els.sendBackModal) return;
        var detail = (state.data && state.data.selected_assignment) || {};
        if (els.sendBackSub) els.sendBackSub.textContent = (detail.employee_name || 'Employee') + ' · ' + (detail.cycle_name || 'Cycle');
        if (els.sendBackReason) els.sendBackReason.value = '';
        if (els.sendBackNote) els.sendBackNote.value = '';
        state.lastFocus = document.activeElement;
        els.sendBackModal.hidden = false;
        setTimeout(function () { if (els.sendBackReason) els.sendBackReason.focus(); }, 50);
        icons();
    }
    function closeSendBackModal() {
        if (!els.sendBackModal) return;
        els.sendBackModal.hidden = true;
        if (state.lastFocus && state.lastFocus.focus) state.lastFocus.focus();
    }
    function submitSendBackModal() {
        var reason = String((els.sendBackReason && els.sendBackReason.value) || '').trim();
        if (reason.length < 10) { showToast('Enter a clear send-back reason with at least 10 characters.', true); return; }
        var payload = collectPayload();
        payload.reason = reason;
        payload.send_back_to = 'employee';
        payload.supporting_note = String((els.sendBackNote && els.sendBackNote.value) || '').trim();
        closeSendBackModal();
        postAction('send-back', payload);
    }
    function openSubmitModal() {
        if (!els.submitModal) return;
        var detail = (state.data && state.data.selected_assignment) || {};
        var payload = collectPayload();
        var progress = managerProgress(detail.manager_sections || []);
        if (els.submitSub) els.submitSub.textContent = (detail.employee_name || 'Employee') + ' · ' + (detail.cycle_name || 'Cycle');
        var warn = progress.requiredMissing > 0 ? '<div class="tr-modal-warn">' + esc(progress.requiredMissing) + ' required manager answer(s) are still missing. Submission may be rejected by the server.</div>' : '';
        var rec = payload.recommendation || {};
        if (els.submitBody) {
            els.submitBody.innerHTML = warn +
                '<div class="tr-detail-grid">' +
                detailCard('Employee', detail.employee_name) +
                detailCard('Cycle', detail.cycle_name) +
                detailCard('Manager completion', progress.answered + ' / ' + progress.total) +
                detailCard('Required remaining', progress.requiredMissing) +
                detailCard('Overall rating', payload.overall_rating || 'Not set') +
                detailCard('Promotion', rec.promotion || 'none') +
                detailCard('PIP', rec.pip || 'none') +
                detailCard('Hike band', rec.hike_band || '—') +
                '</div>' +
                '<p class="tr-assessment-help">After submission, this manager review moves to the configured approval or calibration stage. You will not be able to edit manager answers unless sent back through workflow.</p>';
        }
        state.lastFocus = document.activeElement;
        els.submitModal.hidden = false;
        icons();
    }
    function closeSubmitModal() {
        if (!els.submitModal) return;
        els.submitModal.hidden = true;
        if (state.lastFocus && state.lastFocus.focus) state.lastFocus.focus();
    }
    function confirmSubmitModal() {
        var payload = collectPayload();
        if (!String(payload.overall_rating || '').trim()) {
            showToast('Manager overall rating is required before submitting.', true);
            return;
        }
        closeSubmitModal();
        postAction('submit', payload);
    }
    function postAction(action, payload) {
        var url = action === 'submit' ? endpoints.submit : (action === 'send-back' ? endpoints.sendBack : endpoints.save);
        if (!url || state.busy) return;
        setBusy(true);
        fetch(authUrl(url), {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        })
            .then(parseJson)
            .then(function (json) {
                showToast(json.message || (action === 'save' ? 'Draft saved.' : 'Saved.'));
                delete state.drafts[state.selectedId];
                delete state.dirty[state.selectedId];
                if (json.data && json.data.selected_assignment) state.data.selected_assignment = json.data.selected_assignment;
                loadData(true);
            })
            .catch(function (error) { showToast(error.message || 'Unable to complete team review action.', true); })
            .finally(function () { setBusy(false); });
    }
    function nextStageLabel(status) {
        status = String(status || '');
        if (status === 'manager_submitted') return 'HR calibration / approval';
        if (status === 'hr_calibration') return 'HR calibration';
        if (status === 'finalized') return 'final results';
        if (status === 'published') return 'published results';
        if (status === 'sent_back_to_employee') return 'employee revision';
        return 'next workflow stage';
    }
    function fileUrl(path) {
        path = String(path || '');
        if (!path || path.indexOf('http://') === 0 || path.indexOf('https://') === 0 || path.indexOf('data:') === 0) return path;
        if (path.indexOf('/') === 0 || path.indexOf('hrms/') === 0) return '/' + path.replace(/^\/+/, '');
        return '';
    }
    function statusTone(status) {
        status = String(status || '');
        if (status.indexOf('submitted') !== -1) return 'green';
        if (status.indexOf('draft') !== -1) return 'purple';
        if (status.indexOf('sent_back') !== -1 || status.indexOf('not_started') !== -1) return 'orange';
        if (status.indexOf('final') !== -1 || status.indexOf('publish') !== -1) return 'cyan';
        return 'blue';
    }
    function chipTone(status) {
        status = String(status || '');
        if (status.indexOf('submitted') !== -1 || status === 'published') return 'emerald';
        if (status.indexOf('draft') !== -1) return 'violet';
        if (status.indexOf('sent_back') !== -1 || status.indexOf('not_started') !== -1) return 'amber';
        if (status.indexOf('cancel') !== -1) return 'red';
        return 'blue';
    }
    function selected(value, expected) { return String(value == null ? '' : parseFloat(value) || value) === String(expected) ? 'selected' : ''; }
    function showToast(message, error) {
        if (!els.toast) return;
        els.toast.textContent = message || '';
        els.toast.classList.toggle('error', !!error);
        els.toast.classList.add('show');
        setTimeout(function () { els.toast.classList.remove('show'); }, 3200);
    }
    function icons() { if (window.lucide && window.lucide.createIcons) window.lucide.createIcons(); }
    function esc(v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function (ch) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[ch]); }); }
})();
</script>
</section>
<?php endif; ?>
</div>
</section>
