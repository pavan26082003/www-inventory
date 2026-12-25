<?php
/**
 * Publishing — tracked sourcing links per job opening.
 * Two panels at 30/70 (jobs | channels). Styles: HRMS_Assets/css/hiring-v2.css. PHP 7.4 compatible.
 */
if (!function_exists('rhs_e')) {
    function rhs_e($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
}
$workspace = is_array($recruitment_workspace ?? null) ? $recruitment_workspace : array();
$canManageSourcing = !empty($workspace['can_manage_sourcing']);
?>
<section class="hv-split"
    data-rhs-root
    data-jobs-endpoint="<?= rhs_e(site_url('hrms/admin/recruitment/jobs')); ?>"
    data-links-view-endpoint="<?= rhs_e(site_url('hrms/admin/recruitment/jobs/source-links/view')); ?>"
    data-links-generate-endpoint="<?= rhs_e(site_url('hrms/admin/recruitment/jobs/source-links')); ?>"
    data-can-manage="<?= $canManageSourcing ? '1' : '0'; ?>">

    <div class="hv-pane">
        <div class="hv-pane-head">
            <span class="hv-mini-icon"><i data-lucide="briefcase-business"></i></span>
            <div class="hv-grow"><h3>Jobs</h3><p>Select an opening</p></div>
            <span class="hv-badge" data-rhs-count hidden></span>
        </div>
        <div class="hv-pane-tools"><div class="hv-search-wrap"><i data-lucide="search"></i><input class="hv-input" type="search" data-rhs-search placeholder="Search job, code or department"></div></div>
        <div class="hv-scroll" data-rhs-jobs data-erp-scroll="compact"><?= view('Hrms/partials/route-loader', ['loader_compact' => true, 'loader_label' => 'Loading job openings']); ?></div>
    </div>

    <div class="hv-pane">
        <div class="hv-pane-head" data-rhs-context>
            <span class="hv-mini-icon hv-tone-blue"><i data-lucide="radio-tower"></i></span>
            <div class="hv-grow"><h3>Sourcing channels</h3><p>Select a job to see its tracked links</p></div>
        </div>
        <div class="hv-scroll is-padded" data-rhs-links data-erp-scroll="compact"></div>
    </div>
</section>

<div class="hv-toast" data-rhs-toast></div>
<script>
(function(){
'use strict';
var root=document.querySelector('[data-rhs-root]');if(!root||root.dataset.ready==='1')return;root.dataset.ready='1';
var ep={jobs:root.getAttribute('data-jobs-endpoint'),view:root.getAttribute('data-links-view-endpoint'),generate:root.getAttribute('data-links-generate-endpoint')};
var canManage=root.getAttribute('data-can-manage')==='1';
var state={jobs:[],selected:0,search:'',links:[]};
var jobsEl=root.querySelector('[data-rhs-jobs]'),linksEl=root.querySelector('[data-rhs-links]'),contextEl=root.querySelector('[data-rhs-context]'),countEl=root.querySelector('[data-rhs-count]');
function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c];});}
function icon(n){return '<i data-lucide="'+esc(n)+'"></i>';}
function icons(){if(window.lucide&&typeof window.lucide.createIcons==='function')window.lucide.createIcons();}
function loader(label){return typeof window.hrmsLoadingHtml==='function'?window.hrmsLoadingHtml('inline',label):'<div class="hv-empty">'+esc(label)+'…</div>';}
function auth(url){var qs=window.location.search||'';if(!qs)return url;return url+(url.indexOf('?')>=0?'&':'?')+qs.replace(/^\?/,'');}
function req(url,opt){opt=opt||{};opt.credentials='same-origin';opt.headers=Object.assign({'X-Requested-With':'XMLHttpRequest','Accept':'application/json'},opt.headers||{});return fetch(auth(url),opt).then(function(r){return r.text().then(function(t){var j={};try{j=t?JSON.parse(t):{};}catch(e){}if(!r.ok||j.success===false)throw new Error(j.message||('Request failed '+r.status));return j.data||j;});});}
function toast(msg,type){var el=document.querySelector('[data-rhs-toast]');if(!el)return;el.textContent=msg;el.className='hv-toast show'+(type==='error'?' error':(type==='success'?' success':''));clearTimeout(el.timer);el.timer=setTimeout(function(){el.className='hv-toast';},2800);}
function human(v){return String(v||'').replace(/_/g,' ').replace(/\b\w/g,function(c){return c.toUpperCase();});}
function safeClass(v){return String(v||'careers').toLowerCase().replace(/[^a-z0-9_-]/g,'-');}
function statusBadge(s){s=String(s||'draft').toLowerCase();var cls=(s==='open'||s==='active')?'success':((s==='paused'||s==='draft'||s==='inactive')?'warning':((s==='closed'||s==='cancelled'||s==='expired'||s==='revoked')?'danger':''));return '<span class="hv-badge '+cls+'">'+esc(s==='open'?'Recruiting':human(s))+'</span>';}
function filtered(){var s=state.search.toLowerCase();return state.jobs.filter(function(j){return !s||[j.job_title,j.job_code,j.department_name,j.designation_name].join(' ').toLowerCase().indexOf(s)>-1;});}
function selectedJob(){for(var i=0;i<state.jobs.length;i++){if(Number(state.jobs[i].id)===Number(state.selected))return state.jobs[i];}return null;}
function emptyBlock(iconName,title,text){return '<div class="hv-empty">'+icon(iconName)+'<strong>'+esc(title)+'</strong><span>'+esc(text)+'</span></div>';}
function renderJobs(){var rows=filtered();if(countEl){countEl.hidden=!rows.length;countEl.textContent=String(rows.length);}
 if(!rows.length){jobsEl.innerHTML=emptyBlock('briefcase-business','No jobs found','No job openings match this search.');icons();return;}
 jobsEl.innerHTML='<div class="hv-joblist">'+rows.map(function(j){var active=Number(j.id)===Number(state.selected)?' active':'';var sub=(j.job_code||'No code')+' · '+(j.department_name||'No department');return '<button type="button" class="hv-job'+active+'" data-rhs-job="'+esc(j.id)+'"><span class="hv-copy"><strong title="'+esc(j.job_title||'Untitled Job')+'">'+esc(j.job_title||'Untitled Job')+'</strong><small title="'+esc(sub)+'">'+esc(sub)+'</small></span>'+statusBadge(j.status)+'</button>';}).join('')+'</div>';icons();}
function renderContext(){var j=selectedJob();
 if(!j){contextEl.innerHTML='<span class="hv-mini-icon hv-tone-blue">'+icon('radio-tower')+'</span><div class="hv-grow"><h3>Sourcing channels</h3><p>Select a job to see its tracked links</p></div>';icons();return;}
 var sub=(j.job_code||'No code')+' · '+(j.department_name||'No department')+' · '+(j.openings||1)+' opening'+(Number(j.openings||1)===1?'':'s');
 contextEl.innerHTML='<span class="hv-mini-icon hv-tone-blue">'+icon('radio-tower')+'</span><div class="hv-grow"><h3 title="'+esc(j.job_title||'Untitled Job')+'">'+esc(j.job_title||'Untitled Job')+'</h3><p title="'+esc(sub)+'">'+esc(sub)+'</p></div>'+(canManage?'<button type="button" class="hv-btn hv-btn-primary small" data-rhs-generate>'+icon('link-2')+'Generate Links</button>':'');icons();}
function channelIcon(v){v=String(v||'careers').toLowerCase();if(v==='linkedin')return'share-2';if(v==='whatsapp')return'message-circle';if(v==='indeed')return'search-check';if(v==='naukri')return'newspaper';return'building-2';}
function channelTone(v){v=String(v||'').toLowerCase();if(v==='linkedin'||v==='indeed')return'hv-tone-blue';if(v==='whatsapp')return'hv-tone-green';if(v==='naukri')return'';return'hv-tone-orange';}
function renderLinks(){
 if(!selectedJob()){linksEl.innerHTML=emptyBlock('mouse-pointer-click','Select a job','Its tracked sourcing links will appear here.');icons();return;}
 if(!state.links.length){linksEl.innerHTML=emptyBlock('link-2','No sourcing links yet',canManage?'Use Generate Links when this job is ready to publish.':'Links have not been generated for this job.');icons();return;}
 linksEl.innerHTML=state.links.map(function(l){var url=l.share_url||l.career_url||l.apply_url||'',channel=safeClass(l.source_channel);var label=l.source_label||human(l.source_channel)||'Source';return '<div class="hv-channel"><span class="hv-mini-icon '+channelTone(channel)+'">'+icon(channelIcon(channel))+'</span><div class="hv-copy"><strong>'+esc(label)+' '+statusBadge(l.status||'active')+'</strong><small title="'+esc(url)+'">'+esc(url||'No public URL')+'</small></div><div class="hv-channel-actions">'+(url?'<button type="button" class="hv-btn small" data-rhs-copy="'+esc(url)+'">'+icon('copy')+'Copy</button><a class="hv-btn small" href="'+esc(url)+'" target="_blank" rel="noopener">'+icon('external-link')+'Open</a>':'')+'</div></div>';}).join('');icons();}
function loadLinks(){var id=Number(state.selected||0);renderContext();if(!id){renderLinks();return;}linksEl.innerHTML=loader('Loading sourcing channels');req(ep.view+'?job_id='+encodeURIComponent(id)).then(function(d){state.links=d.links||[];renderLinks();}).catch(function(e){linksEl.innerHTML=emptyBlock('circle-alert','Unable to load links',e.message||'Please try again.');icons();});}
function loadJobs(){jobsEl.innerHTML=loader('Loading job openings');req(ep.jobs+'?limit=200').then(function(d){state.jobs=d.rows||[];if(!state.selected&&state.jobs.length)state.selected=Number(state.jobs[0].id||0);renderJobs();loadLinks();}).catch(function(e){jobsEl.innerHTML=emptyBlock('circle-alert','Unable to load jobs',e.message||'Please try again.');icons();});}
root.addEventListener('click',function(e){
 var job=e.target.closest('[data-rhs-job]');if(job){state.selected=Number(job.getAttribute('data-rhs-job')||0);renderJobs();loadLinks();return;}
 var gen=e.target.closest('[data-rhs-generate]');if(gen&&canManage){gen.disabled=true;req(ep.generate,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({job_id:state.selected})}).then(function(d){state.links=d.links||[];renderLinks();toast('Standard sourcing links are ready.','success');}).catch(function(err){toast(err.message||'Unable to generate links.','error');}).finally(function(){gen.disabled=false;});return;}
 var copy=e.target.closest('[data-rhs-copy]');if(copy){var text=copy.getAttribute('data-rhs-copy')||'';if(navigator.clipboard&&navigator.clipboard.writeText){navigator.clipboard.writeText(text).then(function(){toast('Link copied.','success');},function(){toast('Copy failed — select the link manually.','error');});}else{toast('Copy is not available in this browser.','error');}return;}
});
var searchEl=root.querySelector('[data-rhs-search]');if(searchEl)searchEl.addEventListener('input',function(){state.search=this.value||'';renderJobs();});
loadJobs();
})();
</script>
