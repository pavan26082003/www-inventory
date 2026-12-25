<?php
/**
 * Internal Careers (employee self-service): open roles, referral sharing and referral progress.
 * Styles: HRMS_Assets/css/careers-v2.css. PHP 7.4 compatible.
 */
if (!function_exists('ec_e')) {
    function ec_e($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
}
?>
<section class="cr-page"
    data-employee-careers
    data-overview-endpoint="<?= ec_e(site_url('hrms/admin/recruitment/referrals/overview')) ?>">

    <div class="cr-card cr-hero">
        <span class="cr-icon"><i data-lucide="briefcase-business"></i></span>
        <div class="cr-grow">
            <span class="cr-kicker">HRMS / Careers</span>
            <h1>Internal Careers</h1>
            <p>Explore internal opportunities or refer someone great.</p>
        </div>
        <div class="cr-actions">
            <a class="cr-btn is-disabled" data-cr-public href="#" aria-disabled="true" title="Loading public Careers page..."><i data-lucide="external-link"></i>Open Public Careers</a>
            <button class="cr-btn" type="button" data-cr-refresh><i data-lucide="refresh-cw"></i>Refresh</button>
        </div>
    </div>

    <div class="cr-kpis" data-cr-kpis aria-live="polite"></div>

    <div class="cr-callout" data-cr-program><i data-lucide="megaphone"></i><div><strong>Employee Referral Program</strong><p>Loading referral policy...</p></div></div>

    <div class="cr-card">
        <div class="cr-tabs" role="tablist" aria-label="Careers sections">
            <button type="button" class="cr-tab active" role="tab" aria-selected="true" data-cr-tab="jobs"><span class="cr-tab-icon"><i data-lucide="briefcase"></i></span><span class="cr-tab-copy"><strong>Open Opportunities</strong><small data-cr-tab-note="jobs">Roles published to employees</small></span></button>
            <button type="button" class="cr-tab" role="tab" aria-selected="false" data-cr-tab="referrals"><span class="cr-tab-icon"><i data-lucide="users-round"></i></span><span class="cr-tab-copy"><strong>My Referrals</strong><small data-cr-tab-note="referrals">Privacy-safe progress</small></span></button>
        </div>
    </div>

    <div class="cr-panel">
        <div class="cr-toolbar">
            <div class="cr-search-wrap"><i data-lucide="search"></i><input class="cr-input" type="search" data-cr-search placeholder="Search by role, department or location..." autocomplete="off" aria-label="Search"></div>
            <small class="cr-count" data-cr-count></small>
        </div>
        <div class="cr-table-wrap" data-cr-list></div>
    </div>

    <div class="cr-drawer" data-cr-drawer aria-hidden="true">
        <div class="cr-backdrop" data-cr-close></div>
        <aside class="cr-drawer-panel" role="dialog" aria-modal="true" aria-labelledby="cr-drawer-title">
            <div class="cr-drawer-head"><div class="cr-grow"><span class="cr-eyebrow" data-cr-drawer-eyebrow>Role</span><h3 id="cr-drawer-title" data-cr-drawer-title>Role</h3><p data-cr-drawer-subtitle></p></div><button class="cr-close" type="button" data-cr-close aria-label="Close"><i data-lucide="x"></i></button></div>
            <div class="cr-drawer-body" data-cr-drawer-body data-erp-scroll="compact" tabindex="0"></div>
            <div class="cr-drawer-foot" data-cr-drawer-foot></div>
        </aside>
    </div>

    <div class="cr-toast" data-cr-toast></div>

<script>
(function(){
'use strict';
var root=document.querySelector('[data-employee-careers]');if(!root)return;
var endpoint=root.getAttribute('data-overview-endpoint');
var state={data:{},tab:'jobs',query:'',shareUrl:'',shareTitle:'Career opportunity'};
function q(s){return root.querySelector(s);}function qa(s){return Array.prototype.slice.call(root.querySelectorAll(s));}
function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c];});}
function icon(n){return '<i data-lucide="'+esc(n)+'"></i>';}
function icons(){if(window.lucide&&window.lucide.createIcons)window.lucide.createIcons();}
function num(v){v=parseInt(v,10);return isFinite(v)?v:0;}
function human(v){return String(v||'').replace(/[_-]+/g,' ').replace(/\b\w/g,function(c){return c.toUpperCase();});}
function dateOnly(v){if(!v)return'—';var d=new Date(String(v).replace(' ','T'));if(isNaN(d.getTime()))return String(v).slice(0,10);return d.toLocaleDateString(undefined,{day:'2-digit',month:'short',year:'numeric'});}
function initials(name){var p=String(name||'').trim().split(/\s+/);return ((p[0]||'?').charAt(0)+(p.length>1?p[p.length-1].charAt(0):'')).toUpperCase();}
function loading(label){return (typeof window.hrmsLoadingHtml==='function')?window.hrmsLoadingHtml('inline',label):'<div class="cr-empty-inline"><strong>'+esc(label)+'...</strong></div>';}
function toast(msg,type){var t=q('[data-cr-toast]');if(!t)return;t.textContent=msg;t.className='cr-toast show '+(type||'');clearTimeout(toast.t);toast.t=setTimeout(function(){t.className='cr-toast';},2400);}
function fsec(title,desc,body){return '<section class="cr-fsec"><div class="cr-fsec-head"><b></b><div><h4>'+esc(title)+'</h4><p>'+esc(desc)+'</p></div></div><div class="cr-fsec-body">'+body+'</div></section>';}
function kvCell(label,value){return '<div class="cr-kv-cell"><span>'+esc(label)+'</span><strong>'+esc(value||'—')+'</strong></div>';}
function emptyBlock(ic,title,copy){return '<div class="cr-empty-inline"><span class="cr-mini-icon cr-tone-blue">'+icon(ic)+'</span><strong>'+esc(title)+'</strong><span>'+esc(copy)+'</span></div>';}
function canRefer(){var p=state.data.program||{};return !!(p.enabled&&p.eligible);}

function renderPublicCareers(){var page=state.data.careers_page||{},link=q('[data-cr-public]');if(!link)return;var url=String(page.url||'').trim();if(page.enabled&&url){link.setAttribute('href',url);link.setAttribute('target','_blank');link.setAttribute('rel','noopener');link.setAttribute('aria-disabled','false');link.classList.remove('is-disabled');link.removeAttribute('title');}else{link.setAttribute('href','#');link.removeAttribute('target');link.removeAttribute('rel');link.setAttribute('aria-disabled','true');link.classList.add('is-disabled');link.setAttribute('title','The public Careers page is not enabled yet.');}}

function renderProgram(){
  var p=state.data.program||{},eligible=!!(p.enabled&&p.eligible);
  var jobs=Array.isArray(state.data.jobs)?state.data.jobs.length:0,refs=Array.isArray(state.data.referrals)?state.data.referrals.length:0;
  var eligTitle=p.enabled?(eligible?'Eligible':'Unavailable'):'Disabled';
  var eligSub=p.enabled?(eligible?'You can refer candidates':(p.message||'Not eligible')):(p.message||'Referral sharing is disabled');
  var eligTone=eligible?'cr-tone-green':(p.enabled?'cr-tone-orange':'cr-tone-red');
  var reward=p.reward_enabled?(p.reward_note||'Enabled'):'As per policy';
  var cards=[
    ['briefcase','cr-tone-blue',String(jobs),'Open roles','Published to employees',false],
    ['users-round','',String(refs),'My referrals','Submitted by me',false],
    [eligible?'circle-check-big':'circle-alert',eligTone,eligTitle,'Referral eligibility',eligSub,true],
    ['gift','cr-tone-pink',reward,'Reward','Attribution window '+num(p.duplicate_window_days)+' days',true]
  ];
  q('[data-cr-kpis]').innerHTML=cards.map(function(c){return '<div class="cr-card cr-kpi"><span class="cr-mini-icon '+c[1]+'">'+icon(c[0])+'</span><div><strong'+(c[5]?' class="is-text" title="'+esc(c[2])+'"':'')+'>'+esc(c[2])+'</strong><em>'+esc(c[3])+'</em><small title="'+esc(c[4])+'">'+esc(c[4])+'</small></div></div>';}).join('');
  var tone=eligible?'success':(p.enabled?'warning':'danger');
  q('[data-cr-program]').className='cr-callout '+tone;
  q('[data-cr-program]').innerHTML=icon('megaphone')+'<div><strong>Employee Referral Program</strong><p>'+esc(p.message||'Refer talented people and help us build a stronger team.')+'</p></div>';
  var tj=q('[data-cr-tab-note="jobs"]'),tr=q('[data-cr-tab-note="referrals"]');
  if(tj)tj.textContent=jobs+' open role'+(jobs===1?'':'s');if(tr)tr.textContent=refs+' referral'+(refs===1?'':'s');
}

function filteredJobs(){var list=Array.isArray(state.data.jobs)?state.data.jobs:[],n=state.query.toLowerCase().trim();if(!n)return list;return list.filter(function(j){return[j.job_title,j.job_code,j.department_name,j.branch_name,j.designation_name,j.employment_type].join(' ').toLowerCase().indexOf(n)>=0;});}
function filteredReferrals(){var list=Array.isArray(state.data.referrals)?state.data.referrals:[],n=state.query.toLowerCase().trim();if(!n)return list;return list.filter(function(r){return[r.candidate_name,r.job_title,status(r.employee_safe_status)].join(' ').toLowerCase().indexOf(n)>=0;});}

function renderJobs(){
  var list=filteredJobs(),wrap=q('[data-cr-list]'),ok=canRefer();
  q('[data-cr-count]').textContent=list.length+' role'+(list.length===1?'':'s');
  if(!list.length){wrap.innerHTML=emptyBlock('search-x','No opportunities found',state.query?'No roles match your search.':'There are no open roles right now.');icons();return;}
  wrap.innerHTML='<table class="cr-table cr-jobs-table"><colgroup><col><col class="cr-col-dept"><col class="cr-col-loc"><col class="cr-col-type"><col class="cr-col-open"><col class="cr-col-actions"></colgroup><thead><tr><th>Role</th><th>Department</th><th>Location</th><th>Type</th><th>Openings</th><th><span class="cr-sr">Actions</span></th></tr></thead><tbody>'+list.map(function(j,i){
    var title=j.job_title||j.designation_name||'Open role',dept=j.department_name||'—',desig=j.designation_name||'',branch=j.branch_name||'—',type=human(j.employment_type)||'—',openings=num(j.openings);
    var referDisabled=!ok||!j.referral_share_url;
    return '<tr class="cr-row-link" data-cr-job="'+i+'" tabindex="0" aria-label="Open '+esc(title)+'">'
      +'<td><div class="cr-person"><span class="cr-glyph">'+icon('building-2')+'</span><div class="cr-copy"><strong title="'+esc(title)+'">'+esc(title)+'</strong><small>'+esc(j.job_code||' ')+'</small></div></div></td>'
      +'<td><div class="cr-cell"><strong title="'+esc(dept)+'">'+esc(dept)+'</strong><small title="'+esc(desig)+'">'+esc(desig||' ')+'</small></div></td>'
      +'<td><div class="cr-cell"><strong title="'+esc(branch)+'">'+esc(branch)+'</strong></div></td>'
      +'<td><span class="cr-badge info">'+esc(type)+'</span></td>'
      +'<td><div class="cr-cell"><strong>'+openings+'</strong><small>opening'+(openings===1?'':'s')+'</small></div></td>'
      +'<td class="cr-actions-cell"><div class="cr-row-actions"><a class="cr-btn small" data-cr-stop target="_blank" rel="noopener" href="'+esc(j.public_detail_url||'#')+'">View Role</a><button class="cr-btn small cr-btn-primary" type="button" data-cr-refer="'+i+'" '+(referDisabled?'disabled':'')+'>Refer</button><span class="cr-icon-btn is-chevron" aria-hidden="true">'+icon('chevron-right')+'</span></div></td></tr>';
  }).join('')+'</tbody></table>';
  icons();
}

function status(v){var map={application_received:'Submitted',in_process:'In review / interview',offer_stage:'Offer stage',hired:'Hired',closed:'Closed'};return map[v]||human(v||'Submitted');}
function progress(v){return v==='hired'?100:v==='offer_stage'?76:v==='in_process'?48:v==='closed'?100:18;}
function rewardText(r,p){if(!p.reward_enabled)return'As per policy';var rs=String(r.reward_status||'');if(rs==='paid')return'Paid';if(rs==='eligible')return'Eligible';if(rs==='cancelled')return'Not eligible';if(r.employee_safe_status==='hired')return'Qualification pending';return'Pending';}
function eligInfo(r){var e=r.eligibility_status||'review_required';return {text:e==='eligible'?'Eligible':e==='ineligible'?'Not eligible':'Under review',cls:e==='eligible'?'success':e==='ineligible'?'danger':'warning'};}

function renderReferrals(){
  var list=filteredReferrals(),wrap=q('[data-cr-list]'),p=state.data.program||{};
  q('[data-cr-count]').textContent=list.length+' referral'+(list.length===1?'':'s');
  if(!list.length){wrap.innerHTML=emptyBlock('users',state.query?'No referrals found':'No referrals yet',state.query?'No referrals match your search.':'Choose an open opportunity and refer someone.');icons();return;}
  wrap.innerHTML='<table class="cr-table cr-ref-table"><colgroup><col><col class="cr-col-stage"><col class="cr-col-status"><col class="cr-col-reward"><col class="cr-col-date"><col class="cr-col-go"></colgroup><thead><tr><th>Candidate</th><th>Stage</th><th>Referral status</th><th>Reward</th><th>Submitted</th><th><span class="cr-sr">Open</span></th></tr></thead><tbody>'+list.map(function(r,i){
    var el=eligInfo(r),name=r.candidate_name||'Candidate',job=r.job_title||'Open role',stage=status(r.employee_safe_status),rew=rewardText(r,p);
    return '<tr class="cr-row-link" data-cr-ref="'+i+'" tabindex="0" aria-label="Open referral '+esc(name)+'">'
      +'<td><div class="cr-person"><span class="cr-avatar">'+esc(initials(name))+'</span><div class="cr-copy"><strong title="'+esc(name)+'">'+esc(name)+'</strong><small title="'+esc(job)+'">'+esc(job)+'</small></div></div></td>'
      +'<td><div class="cr-cell"><strong>'+esc(stage)+'</strong><div class="cr-progress"><span style="width:'+progress(r.employee_safe_status)+'%"></span></div></div></td>'
      +'<td><span class="cr-badge '+el.cls+'">'+esc(el.text)+'</span></td>'
      +'<td><div class="cr-cell"><strong title="'+esc(rew)+'">'+esc(rew)+'</strong></div></td>'
      +'<td><div class="cr-cell"><strong>'+esc(dateOnly(r.application_submitted_at||r.referred_at))+'</strong></div></td>'
      +'<td class="cr-actions-cell"><span class="cr-icon-btn is-chevron" aria-hidden="true">'+icon('chevron-right')+'</span></td></tr>';
  }).join('')+'</tbody></table>';
  icons();
}

function renderList(){var s=q('[data-cr-search]');if(s)s.placeholder=state.tab==='jobs'?'Search by role, department or location...':'Search by candidate or role...';if(state.tab==='jobs')renderJobs();else renderReferrals();}
function render(){renderPublicCareers();renderProgram();renderList();icons();}
function setTab(key){state.tab=key;qa('[data-cr-tab]').forEach(function(b){var on=b.getAttribute('data-cr-tab')===key;b.classList.toggle('active',on);b.setAttribute('aria-selected',on?'true':'false');});renderList();}

/* ---------- Drawer ---------- */
function openDrawer(eyebrow,title,subtitle,bodyHtml,footHtml){
  q('[data-cr-drawer-eyebrow]').textContent=eyebrow;q('[data-cr-drawer-title]').textContent=title;q('[data-cr-drawer-subtitle]').textContent=subtitle||'';
  q('[data-cr-drawer-body]').innerHTML=bodyHtml;q('[data-cr-drawer-foot]').innerHTML=footHtml||'';
  var d=q('[data-cr-drawer]');d.classList.add('open');d.setAttribute('aria-hidden','false');icons();
}
function closeDrawer(){var d=q('[data-cr-drawer]');if(document.activeElement&&d.contains(document.activeElement))document.activeElement.blur();d.classList.remove('open');d.setAttribute('aria-hidden','true');}
function openJob(index){
  var j=filteredJobs()[index];if(!j)return;
  var title=j.job_title||j.designation_name||'Open role',ok=canRefer()&&!!j.referral_share_url,openings=num(j.openings),p=state.data.program||{};
  state.shareUrl=j.referral_share_url||'';state.shareTitle=title;
  var hero='<div class="cr-hero-mini"><span class="cr-mini-icon">'+icon('building-2')+'</span><div class="cr-grow"><h3>'+esc(title)+'</h3><div class="cr-chips"><span class="cr-badge info">'+esc(human(j.employment_type)||'Role')+'</span><span class="cr-badge">'+openings+' opening'+(openings===1?'':'s')+'</span></div></div></div>';
  var details=fsec('Role details','About this opening.','<div class="cr-kv-grid">'+kvCell('Department',j.department_name)+kvCell('Designation',j.designation_name)+kvCell('Location',j.branch_name)+kvCell('Employment type',human(j.employment_type))+kvCell('Openings',String(openings))+kvCell('Job code',j.job_code)+'</div>');
  var refer;
  if(ok){refer=fsec('Your referral link','Anyone who applies through this link is attributed to you.','<div class="cr-url"><input class="cr-input" type="text" readonly data-cr-url value="'+esc(state.shareUrl)+'" aria-label="Referral link"><button class="cr-btn" type="button" data-cr-copy>'+icon('copy')+'Copy</button></div><div class="cr-callout">'+icon('info')+'<div><p>Confirm the candidate has agreed to share their details before you send the link.</p></div></div>')
      +fsec('Share','Send the link using your usual channel.','<div class="cr-share-grid"><button class="cr-btn" type="button" data-cr-channel="native">'+icon('share-2')+'Share</button><button class="cr-btn" type="button" data-cr-channel="whatsapp">'+icon('message-circle')+'WhatsApp</button><button class="cr-btn" type="button" data-cr-channel="email">'+icon('mail')+'Email</button><button class="cr-btn" type="button" data-cr-channel="linkedin">'+icon('linkedin')+'LinkedIn</button></div>');}
  else{refer=fsec('Employee referral','Whether you can refer for this role.','<div class="cr-callout warning">'+icon('circle-alert')+'<div><strong>Referral unavailable</strong><p>'+esc(p.enabled?(p.message||'You are not eligible to refer for this role.'):(p.message||'Referral sharing is disabled.'))+'</p></div></div>');}
  var foot='<a class="cr-btn" target="_blank" rel="noopener" href="'+esc(j.public_detail_url||'#')+'">'+icon('external-link')+'View Role</a>'+(ok?'<button class="cr-btn cr-btn-primary" type="button" data-cr-copy>'+icon('copy')+'Copy Link</button>':'');
  openDrawer('Open role',title,[j.department_name,j.branch_name].filter(Boolean).join(' · '),hero+details+refer,foot);
}
function openReferral(index){
  var r=filteredReferrals()[index];if(!r)return;
  var p=state.data.program||{},el=eligInfo(r),name=r.candidate_name||'Candidate',job=r.job_title||'Open role',stage=status(r.employee_safe_status);
  var hero='<div class="cr-hero-mini"><span class="cr-avatar">'+esc(initials(name))+'</span><div class="cr-grow"><h3>'+esc(name)+'</h3><div class="cr-chips"><span class="cr-badge '+el.cls+'">'+esc(el.text)+'</span><span class="cr-badge">'+esc(stage)+'</span></div></div></div>';
  var cand=fsec('Referral','Who you referred and for which role.','<div class="cr-kv-grid">'+kvCell('Candidate',name)+kvCell('Role',job)+kvCell('Submitted',dateOnly(r.application_submitted_at||r.referred_at))+kvCell('Referral status',el.text)+'</div>');
  var prog=fsec('Progress','High-level stage only.','<div class="cr-cell"><strong>'+esc(stage)+'</strong><div class="cr-progress"><span style="width:'+progress(r.employee_safe_status)+'%"></span></div></div><div class="cr-kv-grid">'+kvCell('Stage',stage)+kvCell('Reward',rewardText(r,p))+'</div><div class="cr-callout">'+icon('info')+'<div><p>For privacy you only see the stage of a referral, never interview notes, documents or evaluation details.</p></div></div>');
  openDrawer('Referral',name,job,hero+cand+prog,'');
}

/* ---------- Sharing ---------- */
function copy(text){if(navigator.clipboard&&navigator.clipboard.writeText){navigator.clipboard.writeText(text).then(function(){toast('Referral link copied.','success');}).catch(function(){toast('Unable to copy the link.','error');});}else{var ta=document.createElement('textarea');ta.value=text;document.body.appendChild(ta);ta.select();try{document.execCommand('copy');toast('Referral link copied.','success');}catch(e){toast('Unable to copy the link.','error');}document.body.removeChild(ta);}}
function share(channel){var url=state.shareUrl,title=state.shareTitle,text='Explore '+title+' and apply securely: '+url;if(!url)return;if(channel==='native'&&navigator.share){navigator.share({title:title,text:'Explore this opportunity',url:url}).catch(function(){});return;}if(channel==='whatsapp'){window.open('https://wa.me/?text='+encodeURIComponent(text),'_blank','noopener');return;}if(channel==='email'){window.location.href='mailto:?subject='+encodeURIComponent(title)+'&body='+encodeURIComponent(text);return;}if(channel==='linkedin'){window.open('https://www.linkedin.com/sharing/share-offsite/?url='+encodeURIComponent(url),'_blank','noopener');return;}copy(url);}

function load(){
  q('[data-cr-list]').innerHTML=loading('Loading Careers');
  fetch(endpoint,{credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}}).then(function(r){return r.json().then(function(j){if(!r.ok||j.success===false)throw new Error(j.message||'Unable to load Careers.');return j;});}).then(function(j){state.data=j.data||{};render();}).catch(function(e){q('[data-cr-list]').innerHTML=emptyBlock('circle-alert','Unable to load Careers',e.message||'Please try again.');icons();});
}

root.addEventListener('click',function(e){
  var publicLink=e.target.closest('[data-cr-public]');if(publicLink&&publicLink.getAttribute('aria-disabled')==='true'){e.preventDefault();return;}
  var tab=e.target.closest('[data-cr-tab]');if(tab){setTab(tab.getAttribute('data-cr-tab'));return;}
  if(e.target.closest('[data-cr-refresh]')){load();return;}
  if(e.target.closest('[data-cr-close]')){closeDrawer();return;}
  if(e.target.closest('[data-cr-copy]')){copy(state.shareUrl);return;}
  var ch=e.target.closest('[data-cr-channel]');if(ch){share(ch.getAttribute('data-cr-channel'));return;}
  if(e.target.closest('[data-cr-stop]')){return;}
  var refer=e.target.closest('[data-cr-refer]');if(refer){if(!refer.disabled)openJob(num(refer.getAttribute('data-cr-refer')));return;}
  var job=e.target.closest('[data-cr-job]');if(job){openJob(num(job.getAttribute('data-cr-job')));return;}
  var ref=e.target.closest('[data-cr-ref]');if(ref){openReferral(num(ref.getAttribute('data-cr-ref')));}
});
root.addEventListener('keydown',function(e){if(e.key!=='Enter'&&e.key!==' ')return;var row=e.target.closest?e.target.closest('tr[data-cr-job], tr[data-cr-ref]'):null;if(!row||e.target!==row)return;e.preventDefault();if(row.hasAttribute('data-cr-job'))openJob(num(row.getAttribute('data-cr-job')));else openReferral(num(row.getAttribute('data-cr-ref')));});
q('[data-cr-search]').addEventListener('input',function(){state.query=this.value||'';renderList();});
if(window.__crEscHandler)document.removeEventListener('keydown',window.__crEscHandler);
window.__crEscHandler=function(e){if(e.key==='Escape'&&document.body.contains(root))closeDrawer();};
document.addEventListener('keydown',window.__crEscHandler);
load();icons();
})();
</script>
</section>
