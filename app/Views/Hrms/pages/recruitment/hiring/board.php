<?php
/**
 * Hiring Board — one row per job opening, plus approved vacancies that are ready to open.
 * Styles: HRMS_Assets/css/hiring-v2.css. PHP 7.4 compatible.
 */
if (!function_exists('rhb_e')) { function rhb_e($v){ return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8'); } }
if (!function_exists('rhb_n')) { function rhb_n($v){ return max(0,(int)$v); } }
if (!function_exists('rhb_branch')) {
    // Factor branch ids are BH… strings — never cast through rhb_n()/(int).
    function rhb_branch($v){ return \App\Services\HRMS\Authorization\FactorBranchId::normalize($v); }
}
if (!function_exists('rhb_scope')) {
    function rhb_scope($row){ return rhb_branch($row['branch_id'] ?? '').':'.(int)($row['department_id']??0).':'.(int)($row['designation_id']??0).':'.strtolower(str_replace(array(' ','-'),'_',trim((string)($row['employment_type']??'full_time')))); }
}
if (!function_exists('rhb_label')) { function rhb_label($v){ return ucwords(str_replace('_',' ',(string)$v)); } }
if (!function_exists('rhb_date')) {
    function rhb_date($v){ $v=trim((string)$v); if($v==='')return '—'; $t=strtotime($v); return $t?date('M j, Y',$t):$v; }
}

$jobs=is_array($hiring_jobs??null)?$hiring_jobs:array();
$pipeline=is_array($role_pipeline??null)?$role_pipeline:array();
$roles=is_array($pipeline['rows']??null)?$pipeline['rows']:array();
$lookups=is_array($recruitment_lookups??null)?$recruitment_lookups:array();
$employees=is_array($lookups['employees']??null)?$lookups['employees']:array();
$workspace=is_array($recruitment_workspace??null)?$recruitment_workspace:array();
$canCreateCapacity=!empty($workspace['can_create_capacity_job']);
$canViewCandidates=!empty($workspace['can_view_candidates']);
$canPublish=!empty($workspace['can_manage_sourcing']);

$liveScopes=array();
foreach($jobs as $job){
    if(!in_array((string)($job['status']??''),array('closed','cancelled'),true)){$liveScopes[rhb_scope($job)]=true;}
}
$readyRoles=array();
foreach($roles as $role){
    if(rhb_n($role['available_vacancy']??0)<=0)continue;
    if(isset($liveScopes[rhb_scope($role)]))continue;
    $readyRoles[]=$role;
}
$departments=array();
foreach($jobs as $job){$n=trim((string)($job['department_name']??''));if($n!=='')$departments[$n]=$n;}
foreach($readyRoles as $role){$n=trim((string)($role['department_name']??''));if($n!=='')$departments[$n]=$n;}
natcasesort($departments);

$stateCounts=array('all'=>count($jobs)+count($readyRoles),'recruiting'=>0,'ready'=>count($readyRoles),'draft'=>0,'closed'=>0);
foreach($jobs as $job){$st=(string)($job['status']??'draft');if(in_array($st,array('open','paused'),true))$stateCounts['recruiting']++;elseif($st==='draft')$stateCounts['draft']++;else $stateCounts['closed']++;}
$filterLabels=array('all'=>'All','recruiting'=>'Recruiting','ready'=>'Ready to Open','draft'=>'Draft','closed'=>'Filled / Closed');
?>
<section class="hv-card hv-board-wrap" data-rhb-root
 data-create-capacity="<?= rhb_e(site_url('hrms/admin/recruitment/jobs/create-from-capacity')); ?>"
 data-candidates-hash="recruitment-candidate-pipeline">

    <div class="hv-filters" role="tablist" aria-label="Hiring Board filters">
<?php foreach($filterLabels as $key=>$label): ?>
        <button type="button" class="hv-filter<?= $key==='all'?' active':''; ?>" data-rhb-state="<?= rhb_e($key); ?>"><?= rhb_e($label); ?> <b><?= rhb_n($stateCounts[$key]); ?></b></button>
<?php endforeach; ?>
    </div>

    <div class="hv-toolbar has-select">
        <div class="hv-search-wrap"><i data-lucide="search"></i><input class="hv-input" type="search" data-rhb-search placeholder="Search job title, code, department or branch"></div>
        <select class="hv-input" data-rhb-department aria-label="Department"><option value="">All departments</option><?php foreach($departments as $department): ?><option value="<?= rhb_e(strtolower($department)); ?>"><?= rhb_e($department); ?></option><?php endforeach; ?></select>
        <span class="hv-badge hv-count" data-rhb-count></span>
    </div>

    <div class="hv-cards" data-rhb-grid>
<?php foreach($jobs as $job):
    $status=(string)($job['status']??'draft');
    $state=in_array($status,array('open','paused'),true)?'recruiting':($status==='draft'?'draft':'closed');
    $badge=$state==='recruiting'?($status==='paused'?'warning':'success'):($state==='draft'?'warning':'');
    $openings=rhb_n($job['openings']??0);$joining=rhb_n($job['joining_stage_count']??0);$hired=max(rhb_n($job['hired_count']??0),rhb_n($job['hired_applications']??0));
    $committed=min($openings,$joining+$hired);$pct=$openings>0?(int)min(100,round(($committed/$openings)*100)):0;
    $search=strtolower(implode(' ',array($job['job_title']??'',$job['job_code']??'',$job['department_name']??'',$job['branch_name']??'',$job['designation_name']??'')));
    $jobId=rhb_n($job['id']??0);
    $sub=trim((string)($job['job_code']??'')) !== '' ? (string)$job['job_code'] : 'No code';
    $sub.=' · '.(string)($job['department_name']??'No department').' · '.((string)($job['branch_name']??'')?:'Company-wide');
    $available=rhb_n($job['available_capacity']??0);
?>
        <article class="hv-jcard" tabindex="0" data-rhb-card data-rhb-job="<?= $jobId; ?>" data-state="<?= rhb_e($state); ?>" data-department="<?= rhb_e(strtolower((string)($job['department_name']??''))); ?>" data-search="<?= rhb_e($search); ?>">
            <header class="hv-jcard-head">
                <span class="hv-glyph"><i data-lucide="briefcase-business"></i></span>
                <div class="hv-copy"><strong title="<?= rhb_e($job['job_title']??'Untitled Job'); ?>"><?= rhb_e($job['job_title']??'Untitled Job'); ?></strong><small title="<?= rhb_e($sub); ?>"><?= rhb_e($sub); ?></small></div>
                <span class="hv-badge <?= rhb_e($badge); ?>"><?= rhb_e($status==='open'?'Recruiting':rhb_label($status)); ?></span>
            </header>
            <div class="hv-jcard-progress">
                <div class="hv-progress-line"><span>Hiring progress</span><strong class="hv-num"><?= $committed; ?> / <?= $openings; ?> committed</strong></div>
                <span class="hv-meter" style="--fill:<?= $pct; ?>%"><span></span></span>
            </div>
            <div class="hv-mstats">
                <div><strong><?= rhb_n($job['applications_count']??0); ?></strong><span>Applied</span></div>
                <div><strong><?= rhb_n($job['interview_count']??0); ?></strong><span>Interview</span></div>
                <div><strong><?= rhb_n($job['offer_stage_count']??0); ?></strong><span>Offer</span></div>
                <div><strong><?= $joining; ?></strong><span>Joining</span></div>
            </div>
            <div class="hv-jcard-cap">
                <span class="<?= $available>0?'is-good':''; ?>"><i data-lucide="users-round"></i><b><?= $available; ?></b> available</span>
                <small>Approved <?= rhb_n($job['approved_headcount']??0); ?> · Current <?= rhb_n($job['current_employees']??0); ?></small>
            </div>
            <footer class="hv-jcard-foot">
                <span class="hv-jcard-date"><i data-lucide="calendar-days"></i><?= rhb_e(rhb_date($job['target_hire_date']??'')); ?></span>
                <div class="hv-cell-end">
                    <?php if($canViewCandidates): ?><button type="button" class="hv-btn small" data-rhb-candidates="<?= $jobId; ?>"><i data-lucide="users"></i>Candidates</button><?php endif; ?>
                    <?php if($canCreateCapacity && $available>0): ?><button type="button" class="hv-icon-btn" data-rhb-open-job data-branch="<?= rhb_e(rhb_branch($job['branch_id']??'')); ?>" data-department="<?= rhb_n($job['department_id']??0); ?>" data-designation="<?= rhb_n($job['designation_id']??0); ?>" data-employment="<?= rhb_e($job['employment_type']??'full_time'); ?>" data-role="<?= rhb_e($job['designation_name']??($job['job_title']??'Job Opening')); ?>" data-available="<?= $available; ?>" data-approved="<?= rhb_n($job['approved_headcount']??0); ?>" data-current="<?= rhb_n($job['current_employees']??0); ?>" title="Open another job from remaining approved capacity" aria-label="Open another job"><i data-lucide="plus"></i></button><?php endif; ?>
                    <?php if($canPublish&&$status==='open'): ?><button type="button" class="hv-icon-btn" data-rhb-publish="<?= $jobId; ?>" title="Publishing" aria-label="Publishing"><i data-lucide="send"></i></button><?php endif; ?>
                </div>
            </footer>
        </article>
<?php endforeach; ?>
<?php foreach($readyRoles as $role):
    $available=rhb_n($role['available_vacancy']??0);
    $search=strtolower(implode(' ',array($role['role_name']??'',$role['department_name']??'',$role['branch_name']??'')));
    $sub=(string)($role['department_name']??'No department').' · '.((string)($role['branch_name']??'')?:'Company-wide').' · '.(string)($role['employment_type_label']??'Full Time');
?>
        <article class="hv-jcard is-ready" data-rhb-card data-state="ready" data-department="<?= rhb_e(strtolower((string)($role['department_name']??''))); ?>" data-search="<?= rhb_e($search); ?>">
            <header class="hv-jcard-head">
                <span class="hv-glyph hv-tone-blue"><i data-lucide="circle-plus"></i></span>
                <div class="hv-copy"><strong title="<?= rhb_e($role['role_name']??'Approved Vacancy'); ?>"><?= rhb_e($role['role_name']??'Approved Vacancy'); ?></strong><small title="<?= rhb_e($sub); ?>"><?= rhb_e($sub); ?></small></div>
                <span class="hv-badge info">Ready to Open</span>
            </header>
            <div class="hv-jcard-progress">
                <div class="hv-progress-line"><span>Approved vacancy</span><strong class="hv-num"><?= $available; ?> position<?= $available===1?'':'s'; ?> to fill</strong></div>
                <span class="hv-meter is-blue" style="--fill:0%"><span></span></span>
            </div>
            <div class="hv-mstats is-empty">
                <div><strong>0</strong><span>Applied</span></div><div><strong>0</strong><span>Interview</span></div><div><strong>0</strong><span>Offer</span></div><div><strong><?= rhb_n($role['capacity_joining']??0); ?></strong><span>Joining</span></div>
            </div>
            <div class="hv-jcard-cap">
                <span class="is-good"><i data-lucide="users-round"></i><b><?= $available; ?></b> available</span>
                <small>Approved <?= rhb_n($role['approved_headcount']??0); ?> · Current <?= rhb_n($role['current_employees']??0); ?></small>
            </div>
            <footer class="hv-jcard-foot">
                <span class="hv-jcard-date"><i data-lucide="badge-check"></i>Approved in Employee Master</span>
                <div class="hv-cell-end"><?php if($canCreateCapacity): ?><button type="button" class="hv-btn hv-btn-primary small" data-rhb-open-job data-branch="<?= rhb_e(rhb_branch($role['branch_id']??'')); ?>" data-department="<?= rhb_n($role['department_id']??0); ?>" data-designation="<?= rhb_n($role['designation_id']??0); ?>" data-employment="<?= rhb_e($role['employment_type']??'full_time'); ?>" data-role="<?= rhb_e($role['role_name']??'Job Opening'); ?>" data-available="<?= $available; ?>" data-approved="<?= rhb_n($role['approved_headcount']??0); ?>" data-current="<?= rhb_n($role['current_employees']??0); ?>"><i data-lucide="plus"></i>Open Job</button><?php endif; ?></div>
            </footer>
        </article>
<?php endforeach; ?>
    </div>
    <div class="hv-empty" data-rhb-empty <?= $stateCounts['all']>0?'hidden':''; ?>><i data-lucide="briefcase-business"></i><strong><?= $stateCounts['all']>0?'No jobs match these filters':'No jobs yet'; ?></strong>Try another search or status. If a role has no available vacancy, raise its approved headcount in Employee Master first.</div></section>

<?php if($canCreateCapacity): ?>
<div class="hv-drawer" data-rhb-drawer aria-hidden="true">
    <div class="hv-backdrop" data-rhb-close></div>
    <aside class="hv-drawer-panel" role="dialog" aria-modal="true" aria-labelledby="rhbModalTitle">
        <header class="hv-drawer-head">
            <div><span class="hv-eyebrow">Hiring Board</span><h3 id="rhbModalTitle">Open Job from Approved Capacity</h3><p>Uses an already-approved Employee Master vacancy. Headcount does not increase.</p></div>
            <button type="button" class="hv-close" data-rhb-close aria-label="Close"><i data-lucide="x"></i></button>
        </header>
        <form data-rhb-form novalidate>
            <div class="hv-drawer-body" data-erp-scroll="compact">
                <section class="hv-fsec">
                    <header class="hv-fsec-head"><b></b><div><h4>Approved vacancy</h4><p>The role this job is opened against.</p></div></header>
                    <div class="hv-fsec-body">
                        <div class="hv-kv-grid">
                            <div class="hv-kv-cell"><span>Role</span><strong data-rhb-role>—</strong></div>
                            <div class="hv-kv-cell"><span>Available</span><strong data-rhb-available>0</strong></div>
                            <div class="hv-kv-cell"><span>Approved</span><strong data-rhb-approved>0</strong></div>
                            <div class="hv-kv-cell"><span>Current</span><strong data-rhb-current>0</strong></div>
                        </div>
                    </div>
                </section>
                <input type="hidden" name="branch_id"><input type="hidden" name="department_id"><input type="hidden" name="designation_id"><input type="hidden" name="employment_type">
                <section class="hv-fsec">
                    <header class="hv-fsec-head"><b></b><div><h4>Job details</h4><p>Title, openings and timing.</p></div></header>
                    <div class="hv-fsec-body">
                        <div class="hv-form-grid">
                            <label class="hv-field full"><span>Job title *</span><input class="hv-input" name="job_title" required></label>
                            <label class="hv-field"><span>Openings *</span><input class="hv-input" type="number" name="openings" min="1" value="1" required></label>
                            <label class="hv-field"><span>Create as</span><select class="hv-input" name="status"><option value="draft">Draft — prepare first</option><option value="open">Open — start recruiting</option></select></label>
                            <label class="hv-field"><span>Target hire date</span><input class="hv-input" type="date" name="target_hire_date" data-rhb-hire-date min="<?= rhb_e(date('Y-m-d')); ?>"><small class="hv-field-hint" data-rhb-hire-date-error hidden>Choose today or a future date.</small></label>
                            <label class="hv-field"><span>Hiring manager</span><select class="hv-input" name="hiring_manager_user_id"><option value="">Assign later</option><?php foreach($employees as $employee): ?><option value="<?= rhb_n($employee['id']??0); ?>"><?= rhb_e($employee['display_name']??$employee['name']??'Employee'); ?><?= !empty($employee['employee_code'])?' · '.rhb_e($employee['employee_code']):''; ?></option><?php endforeach; ?></select></label>
                        </div>
                    </div>
                </section>
                <section class="hv-fsec">
                    <header class="hv-fsec-head"><b></b><div><h4>Role description</h4><p>Optional — can also be edited later.</p></div></header>
                    <div class="hv-fsec-body">
                        <label class="hv-field"><span>Job description</span><textarea class="hv-input" name="job_description" placeholder="Briefly describe the role and responsibilities"></textarea></label>
                        <label class="hv-field"><span>Requirements / skills</span><textarea class="hv-input" name="requirements" placeholder="Key skills, experience or qualifications"></textarea></label>
                    </div>
                </section>
            </div>
            <footer class="hv-drawer-foot"><button type="button" class="hv-btn" data-rhb-close>Cancel</button><button type="submit" class="hv-btn hv-btn-primary" data-rhb-submit><i data-lucide="briefcase-business"></i>Create Job Opening</button></footer>
        </form>
    </aside>
</div>
<?php endif; ?>
<div class="hv-toast" data-rhb-toast></div>

<script>
(function(){
'use strict';
var root=document.querySelector('[data-rhb-root]');if(!root||root.dataset.ready==='1')return;root.dataset.ready='1';
var cards=Array.prototype.slice.call(root.querySelectorAll('[data-rhb-card]')),search=root.querySelector('[data-rhb-search]'),department=root.querySelector('[data-rhb-department]'),empty=root.querySelector('[data-rhb-empty]'),countEl=root.querySelector('[data-rhb-count]');
var scope=document;
var drawer=scope.querySelector('[data-rhb-drawer]'),form=scope.querySelector('[data-rhb-form]'),toastEl=scope.querySelector('[data-rhb-toast]'),activeState='all',returnFocus=null,maxAvailable=0;
function q(sel){return scope.querySelector(sel);}
function icons(){if(window.lucide&&typeof window.lucide.createIcons==='function')window.lucide.createIcons();}
function toast(msg,type){if(!toastEl)return;toastEl.textContent=msg||'Done';toastEl.className='hv-toast show'+(type==='error'?' error':(type==='success'?' success':''));clearTimeout(toastEl._timer);toastEl._timer=setTimeout(function(){toastEl.className='hv-toast';},3200);}
function auth(url){try{var out=new URL(url,window.location.origin),qs=new URLSearchParams(window.location.search||'');['user_id','appuser','brand_id','hrms_brand_id'].forEach(function(k){if(qs.has(k)&&!out.searchParams.has(k))out.searchParams.set(k,qs.get(k));});return out.toString();}catch(e){return url;}}
function post(url,data){return fetch(auth(url),{method:'POST',credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json','Content-Type':'application/json'},body:JSON.stringify(data||{})}).then(function(r){return r.text().then(function(t){var j={};try{j=t?JSON.parse(t):{};}catch(e){}if(!r.ok||j.success===false)throw new Error(j.message||('Request failed '+r.status));return j.data||j;});});}
function render(){var s=String(search&&search.value||'').trim().toLowerCase(),d=String(department&&department.value||'');var shown=0;cards.forEach(function(card){var ok=(activeState==='all'||card.dataset.state===activeState)&&(!s||String(card.dataset.search||'').indexOf(s)>=0)&&(!d||card.dataset.department===d);card.hidden=!ok;if(ok)shown++;});if(empty)empty.hidden=shown>0;if(countEl)countEl.textContent=shown+' of '+cards.length;}
Array.prototype.forEach.call(root.querySelectorAll('[data-rhb-state]'),function(btn){btn.addEventListener('click',function(){activeState=btn.dataset.rhbState||'all';root.querySelectorAll('[data-rhb-state]').forEach(function(x){x.classList.toggle('active',x===btn);});render();});});
if(search)search.addEventListener('input',render);if(department)department.addEventListener('change',render);
function goHash(hash,params){var u=new URL(window.location.href);if(params){Object.keys(params).forEach(function(k){var v=params[k];if(v===null||v==='')u.searchParams.delete(k);else u.searchParams.set(k,String(v));});}u.hash=hash;history.pushState({},'',u.toString());if(window.HRMS_ADMIN&&typeof window.HRMS_ADMIN.renderCurrentRoute==='function')window.HRMS_ADMIN.renderCurrentRoute();else window.location.href=u.toString();}
function goDetail(id){id=Number(id||0);if(id<=0)return;if(window.HRMS_ADMIN&&typeof window.HRMS_ADMIN.navigate==='function'){window.HRMS_ADMIN.navigate('recruitment-job-details',{id:id,job_id:null});return;}goHash('recruitment-job-details',{id:id,job_id:null});}
function goCandidates(id){goHash(root.dataset.candidatesHash||'recruitment-candidate-pipeline',{job_id:id});}
function goPublishing(){try{sessionStorage.setItem('hrms_recruitment_pending_tab','sourcing');}catch(e){}goHash('recruitment-hiring-jobs',{job_id:null});}
function todayIso(){var d=new Date();return d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')+'-'+String(d.getDate()).padStart(2,'0');}
function isFactorBranch(id){return /^[A-Za-z][A-Za-z0-9_-]{3,59}$/.test(String(id||'').trim());}
function setHireDateError(show){if(!form)return;var input=form.elements.target_hire_date,hint=q('[data-rhb-hire-date-error]');if(input){input.classList.toggle('is-invalid',!!show);input.setAttribute('min',todayIso());}if(hint)hint.hidden=!show;}
function openDrawer(btn){if(!drawer||!form)return;returnFocus=document.activeElement;maxAvailable=Number(btn.dataset.available||0);form.reset();setHireDateError(false);form.elements.branch_id.value=String(btn.dataset.branch||'').trim();form.elements.department_id.value=btn.dataset.department||'';form.elements.designation_id.value=btn.dataset.designation||'';form.elements.employment_type.value=btn.dataset.employment||'full_time';form.elements.job_title.value=btn.dataset.role||'Job Opening';form.elements.openings.max=String(Math.max(1,maxAvailable||1));form.elements.openings.value='1';form.elements.target_hire_date.min=todayIso();q('[data-rhb-role]').textContent=btn.dataset.role||'Role';q('[data-rhb-approved]').textContent=btn.dataset.approved||'0';q('[data-rhb-current]').textContent=btn.dataset.current||'0';q('[data-rhb-available]').textContent=btn.dataset.available||'0';drawer.classList.add('open');drawer.setAttribute('aria-hidden','false');setTimeout(function(){form.elements.job_title.focus();},60);icons();}
function closeDrawer(){if(!drawer)return;var was=drawer.classList.contains('open');drawer.classList.remove('open');drawer.setAttribute('aria-hidden','true');setHireDateError(false);if(was&&returnFocus&&typeof returnFocus.focus==='function')returnFocus.focus();returnFocus=null;}
function handleAction(e){var action=e.target.closest('[data-rhb-candidates],[data-rhb-publish],[data-rhb-open-job]');if(!action||!root.contains(action))return false;e.preventDefault();e.stopPropagation();if(action.hasAttribute('data-rhb-candidates'))goCandidates(action.dataset.rhbCandidates);else if(action.hasAttribute('data-rhb-publish'))goPublishing();else openDrawer(action);return true;}
root.addEventListener('click',function(e){if(handleAction(e))return;var row=e.target.closest('[data-rhb-job]');if(row)goDetail(row.dataset.rhbJob);});
root.addEventListener('keydown',function(e){if(e.key!=='Enter'&&e.key!==' ')return;var row=e.target.closest&&e.target.closest('[data-rhb-job]');if(row&&e.target===row){e.preventDefault();goDetail(row.dataset.rhbJob);}});
if(drawer){drawer.addEventListener('click',function(e){if(e.target.closest('[data-rhb-close]')){e.preventDefault();closeDrawer();}});}
if(window.__rhbEscHandler)document.removeEventListener('keydown',window.__rhbEscHandler);
window.__rhbEscHandler=function(e){if(e.key==='Escape'&&drawer&&document.body.contains(drawer)&&drawer.classList.contains('open'))closeDrawer();};
document.addEventListener('keydown',window.__rhbEscHandler);
if(form){
if(form.elements.target_hire_date){form.elements.target_hire_date.addEventListener('change',function(){var v=String(form.elements.target_hire_date.value||'');setHireDateError(v!==''&&v<todayIso());});}
form.addEventListener('submit',function(e){e.preventDefault();var fd=new FormData(form),data={};fd.forEach(function(v,k){data[k]=typeof v==='string'?v.trim():v;});if(!data.job_title){toast('Enter a job title.','error');return;}var branchId=String(data.branch_id||'');if(branchId==='0'||/^[0-9]+$/.test(branchId)){toast('Invalid branch on this role. Refresh Hiring Board and open the job again.','error');return;}if(branchId!==''&&!isFactorBranch(branchId)){toast('Invalid Factor branch for this role.','error');return;}data.branch_id=branchId;var openings=Number(data.openings||0);if(openings<1){toast('Openings must be at least 1.','error');return;}if(maxAvailable>0&&openings>maxAvailable){toast('Only '+maxAvailable+' approved '+(maxAvailable===1?'vacancy is':'vacancies are')+' available.','error');return;}var hireDate=String(data.target_hire_date||'');if(hireDate!==''){if(hireDate<todayIso()){setHireDateError(true);toast('Target hire date must be today or a future date.','error');return;}setHireDateError(false);}var submit=q('[data-rhb-submit]');if(submit)submit.disabled=true;post(root.dataset.createCapacity,data).then(function(res){var row=res.row||res,jobId=Number(row.id||row.job_id||0);toast('Job opening created.','success');closeDrawer();if(jobId>0)setTimeout(function(){goDetail(jobId);},180);else setTimeout(function(){window.HRMS_ADMIN&&window.HRMS_ADMIN.renderCurrentRoute?window.HRMS_ADMIN.renderCurrentRoute():window.location.reload();},180);}).catch(function(err){toast(err.message||'Unable to create job.','error');}).finally(function(){if(submit)submit.disabled=false;});});
}
icons();render();
})();
</script>
