<?php
/**
 * Recruitment — Job Details. Styles: HRMS_Assets/css/hiring-v2.css. PHP 7.4 compatible.
 */
if (!function_exists('rjd_e')) { function rjd_e($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); } }
if (!function_exists('rjd_n')) { function rjd_n($v){ return max(0, (int)$v); } }
if (!function_exists('rjd_label')) { function rjd_label($v){ return ucwords(str_replace(array('_','-'),' ',(string)$v)); } }
if (!function_exists('rjd_date')) {
    function rjd_date($v, $fallback='Not set') { $v=trim((string)$v); if($v==='')return $fallback; $t=strtotime($v); return $t?date('M j, Y',$t):$v; }
}
if (!function_exists('rjd_datetime')) {
    function rjd_datetime($v, $fallback='—') { $v=trim((string)$v); if($v==='')return $fallback; $t=strtotime($v); return $t?date('M j, Y · g:i A',$t):$v; }
}
if (!function_exists('rjd_exp')) {
    function rjd_exp($min,$max){
        $a=$min!==null&&$min!==''?(float)$min:null; $b=$max!==null&&$max!==''?(float)$max:null;
        if($a===null&&$b===null)return 'Not set';
        if($a!==null&&$b!==null)return (rtrim(rtrim(number_format($a,1),'0'),'.')).' – '.(rtrim(rtrim(number_format($b,1),'0'),'.')).' years';
        if($a!==null)return (rtrim(rtrim(number_format($a,1),'0'),'.')).'+ years';
        return 'Up to '.(rtrim(rtrim(number_format($b,1),'0'),'.')).' years';
    }
}
$detail=is_array($job_detail??null)?$job_detail:array();
$job=is_array($detail['job']??null)?$detail['job']:array();
$stages=is_array($detail['stage_counts']??null)?$detail['stage_counts']:array();
$candidates=is_array($detail['candidates']??null)?$detail['candidates']:array();
$request=is_array($detail['request']??null)?$detail['request']:array();
$timeline=is_array($detail['timeline']??null)?$detail['timeline']:array();
$canManage=!empty($can_manage_job); $canPublish=!empty($can_manage_sourcing); $canCandidates=!empty($can_view_candidates);
$jobId=(int)($job['id']??0); $status=strtolower((string)($job['status']??'draft'));
$openings=rjd_n($job['openings']??0); $hired=max(rjd_n($job['hired_count']??0),rjd_n($stages['hired']??0));
$remaining=max(0,(int)($job['remaining_count']??($openings-$hired-rjd_n($stages['joining']??0))));
$filled=$openings>0?min($openings,$hired+rjd_n($stages['joining']??0)):0; $fillPct=$openings>0?min(100,round(($filled/$openings)*100)):0;
$approved=rjd_n($job['approved_headcount']??0); $current=rjd_n($job['current_employees']??0); $available=rjd_n($job['available_capacity']??0); $capacityJoining=rjd_n($job['capacity_joining']??0);
$origin=(string)($job['job_origin']??'approved_capacity');
$originTitle=$origin==='approved_request'?'Historical Hiring Request':($origin==='unplanned'?'Legacy Exception Job':'Direct Approved Vacancy');
$originNote=$origin==='approved_request'?'Created from a historical request before the request workflow was retired.':($origin==='unplanned'?'Created through the former exception path. New jobs must use approved Employee Master capacity.':'Opened directly against Employee Master approved vacancy.');
$statusBadge=$status==='open'?'success':(in_array($status,array('draft','paused'),true)?'warning':'neutral');
$totalApps=rjd_n($stages['applications']??0);
$pipeline=array(
    array('label'=>'Applied','value'=>$totalApps,'cls'=>''),
    array('label'=>'Under Review','value'=>rjd_n($stages['screening']??0),'cls'=>''),
    array('label'=>'Shortlisted','value'=>rjd_n($stages['shortlisted']??0),'cls'=>'is-hot'),
    array('label'=>'Interview','value'=>rjd_n($stages['interview']??0),'cls'=>'is-hot'),
    array('label'=>'Selected','value'=>rjd_n($stages['selected']??0),'cls'=>'is-good'),
    array('label'=>'Offer','value'=>rjd_n($stages['offer']??0),'cls'=>'is-good'),
    array('label'=>'Joining','value'=>rjd_n($stages['joining']??0),'cls'=>'is-good'),
);
$headPct=$approved>0?min(100,round(($current/$approved)*100)):0;
$sub=array_filter(array((string)($job['department_name']??'No department'),(string)($job['branch_name']??'Company-wide'),(string)($job['designation_name']??'')),function($v){return $v!=='';});
?>
<section class="hv-page" data-rjd-root
 data-job-id="<?= $jobId; ?>"
 data-update="<?= rjd_e(site_url('hrms/admin/recruitment/jobs/update')); ?>"
 data-status="<?= rjd_e(site_url('hrms/admin/recruitment/jobs/status')); ?>"
 data-hiring-hash="recruitment-hiring-jobs"
 data-candidates-hash="recruitment-candidate-pipeline">

<button type="button" class="hv-back" data-rjd-back><i data-lucide="arrow-left"></i>Back to Hiring Board</button>

<div class="hv-card hv-detail-head">
    <span class="hv-icon"><i data-lucide="briefcase-business"></i></span>
    <div class="hv-grow">
        <span class="hv-kicker">HRMS / Recruitment / Job Details</span>
        <h1><?= rjd_e($job['job_title']??'Job Opening'); ?> <span class="hv-badge <?= rjd_e($statusBadge); ?>"><?= rjd_e($status==='open'?'Recruiting':rjd_label($status)); ?></span></h1>
        <div class="hv-detail-sub"><strong><?= rjd_e($job['job_code']??('JOB'.$jobId)); ?></strong><?php foreach($sub as $part): ?><span>·</span><span><?= rjd_e($part); ?></span><?php endforeach; ?></div>
    </div>
    <div class="hv-actions">
        <?php if($canCandidates): ?><button type="button" class="hv-btn" data-rjd-candidates><i data-lucide="users"></i>Candidates</button><?php endif; ?>
        <?php if($canPublish && in_array($status,array('open','paused'),true)): ?><button type="button" class="hv-btn" data-rjd-publish><i data-lucide="send"></i>Publishing</button><?php endif; ?>
        <?php if($canManage): ?><button type="button" class="hv-btn" data-rjd-edit><i data-lucide="pencil"></i>Edit Job</button><?php endif; ?>
        <?php if($canManage && $status==='draft'): ?><button type="button" class="hv-btn hv-btn-primary" data-rjd-status="open"><i data-lucide="play"></i>Open Job</button><?php endif; ?>
        <?php if($canManage && $status==='open'): ?><button type="button" class="hv-btn" data-rjd-status="paused"><i data-lucide="pause"></i>Pause</button><button type="button" class="hv-btn hv-btn-danger" data-rjd-close-job><i data-lucide="circle-stop"></i>Close</button><?php endif; ?>
        <?php if($canManage && $status==='paused'): ?><button type="button" class="hv-btn hv-btn-primary" data-rjd-status="open"><i data-lucide="play"></i>Resume</button><button type="button" class="hv-btn hv-btn-danger" data-rjd-close-job><i data-lucide="circle-stop"></i>Close</button><?php endif; ?>
        <?php if($canManage && $status==='closed'): ?><button type="button" class="hv-btn hv-btn-primary" data-rjd-reopen><i data-lucide="rotate-ccw"></i>Reopen</button><?php endif; ?>
    </div>
</div>

<section class="hv-kpis" aria-label="Job summary">
    <div class="hv-card hv-kpi"><span class="hv-mini-icon"><i data-lucide="layers-3"></i></span><div><strong><?= $openings; ?></strong><em>Openings</em><small><?= $remaining; ?> still to fill</small></div></div>
    <div class="hv-card hv-kpi"><span class="hv-mini-icon hv-tone-blue"><i data-lucide="users-round"></i></span><div><strong><?= $totalApps; ?></strong><em>Applications</em><small><?= rjd_n($stages['interview']??0); ?> at interview</small></div></div>
    <div class="hv-card hv-kpi"><span class="hv-mini-icon hv-tone-green"><i data-lucide="badge-check"></i></span><div><strong><?= $filled; ?></strong><em>Committed</em><small>Hired or joining</small></div></div>
    <div class="hv-card hv-kpi"><span class="hv-mini-icon hv-tone-orange"><i data-lucide="calendar-clock"></i></span><div><strong class="is-text"><?= rjd_e(rjd_date($job['target_hire_date']??'')); ?></strong><em>Target hire date</em><small><?= rjd_e($job['hiring_manager_name']??'No hiring manager'); ?></small></div></div>
</section>

<div class="hv-dgrid">
    <div class="hv-drow is-full">
        <section class="hv-fsec">
            <header class="hv-fsec-head"><b></b><div class="hv-grow"><h4>Job summary</h4><p>Role definition and hiring information.</p></div></header>
            <div class="hv-fsec-body">
                <?php if(trim((string)($job['job_description']??''))!==''): ?><div class="hv-text-block"><?= rjd_e($job['job_description']); ?></div><?php else: ?><div class="hv-text-block is-muted">No job description has been added yet.</div><?php endif; ?>
                <div class="hv-kv-grid is-3">
                    <div class="hv-kv-cell"><span>Employment type</span><strong><?= rjd_e(rjd_label($job['employment_type']??'full_time')); ?></strong></div>
                    <div class="hv-kv-cell"><span>Experience</span><strong><?= rjd_e(rjd_exp($job['min_experience_years']??null,$job['max_experience_years']??null)); ?></strong></div>
                    <div class="hv-kv-cell"><span>Hiring manager</span><strong><?= rjd_e($job['hiring_manager_name']??'Not assigned'); ?></strong></div>
                    <div class="hv-kv-cell"><span>Recruiter</span><strong><?= rjd_e($job['recruiter_name']??'Not assigned'); ?></strong></div>
                    <div class="hv-kv-cell"><span>Designation</span><strong><?= rjd_e($job['designation_name']??'Not assigned'); ?></strong></div>
                    <div class="hv-kv-cell"><span>Created</span><strong><?= rjd_e(rjd_date($job['created_at']??'')); ?></strong></div>
                </div>
                <div>
                    <span class="hv-subhead">Requirements / skills</span>
                    <?php if(trim((string)($job['requirements']??''))!==''): ?><div class="hv-text-block"><?= rjd_e($job['requirements']); ?></div><?php else: ?><div class="hv-text-block is-muted">No requirements have been added yet.</div><?php endif; ?>
                </div>
            </div>
        </section>
    </div>
    <div class="hv-drow is-half<?= empty($timeline)?' is-solo':''; ?>">
<section class="hv-fsec">
            <header class="hv-fsec-head"><b></b><div class="hv-grow"><h4>Capacity &amp; origin</h4><p>Employee Master is the source of truth.</p></div></header>
            <div class="hv-fsec-body">
                <div class="hv-kv-grid is-4">
                    <div class="hv-kv-cell"><span>Approved</span><strong><?= $approved; ?></strong></div>
                    <div class="hv-kv-cell"><span>Current</span><strong><?= $current; ?></strong></div>
                    <div class="hv-kv-cell"><span>Available</span><strong><?= $available; ?></strong></div>
                    <div class="hv-kv-cell"><span>Joining</span><strong><?= $capacityJoining; ?></strong></div>
                </div>
                <div><span class="hv-meter is-blue" style="--fill:<?= $headPct; ?>%;margin-top:0"><span></span></span><small style="display:block;margin-top:5px"><?= $headPct; ?>% of approved headcount staffed</small></div>
                <div class="hv-callout"><i data-lucide="<?= $origin==='unplanned'?'triangle-alert':'circle-check-big'; ?>"></i><div><strong><?= rjd_e($originTitle); ?></strong><p><?= rjd_e($originNote); ?></p></div></div>
                <?php if(!empty($request)): ?>
                <div class="hv-kv-grid">
                    <div class="hv-kv-cell"><span>Request</span><strong><?= rjd_e($request['request_no']??($request['request_code']??('#'.(int)($request['id']??0)))); ?></strong></div>
                    <div class="hv-kv-cell"><span>Requested by</span><strong><?= rjd_e($request['requested_by_name']??'—'); ?></strong></div>
                    <div class="hv-kv-cell"><span>Vacancies</span><strong><?= rjd_n($request['vacancies']??0); ?></strong></div>
                    <div class="hv-kv-cell"><span>Approved</span><strong><?= rjd_e(rjd_date($request['approved_at']??'','—')); ?></strong></div>
                </div>
                <?php endif; ?>
            </div>
        </section>

        <?php if(!empty($timeline)): ?>
        <section class="hv-fsec">
            <header class="hv-fsec-head"><b></b><div class="hv-grow"><h4>Recent activity</h4><p>Latest changes on this job.</p></div></header>
            <div class="hv-fsec-body"><div class="hv-timeline">
                <?php foreach(array_slice($timeline,0,6) as $event): ?>
                <div class="hv-event"><i></i><div><strong><?= rjd_e($event['title']??rjd_label($event['event_type']??($event['action_key']??'Activity'))); ?></strong><?php if(!empty($event['description'])): ?><p><?= rjd_e($event['description']); ?></p><?php endif; ?><time><?= rjd_e(rjd_datetime($event['created_at']??'')); ?><?= !empty($event['created_by_name'])?' · '.rjd_e($event['created_by_name']):''; ?></time></div></div>
                <?php endforeach; ?>
            </div></div>
        </section>
        <?php endif; ?>

    </div>
        <section class="hv-fsec">
            <header class="hv-fsec-head"><b></b><div class="hv-grow"><h4>Hiring progress</h4><p>Where this job's candidates are right now.</p></div><?php if($canCandidates): ?><button type="button" class="hv-btn small" data-rjd-candidates>Open pipeline<i data-lucide="arrow-up-right"></i></button><?php endif; ?></header>
            <div class="hv-fsec-body">
                <div class="hv-progress-line"><span>Committed positions</span><strong><?= $filled; ?> of <?= $openings; ?> · <?= $remaining; ?> remaining</strong></div>
                <span class="hv-meter" style="--fill:<?= $fillPct; ?>%;margin-top:0"><span></span></span>
                <div class="hv-stages">
                    <?php foreach($pipeline as $p): $pct=$totalApps>0?round((rjd_n($p['value'])/$totalApps)*100):0; ?>
                        <div class="hv-stage <?= rjd_e($p['cls']); ?>"><strong><?= rjd_n($p['value']); ?></strong><span><?= rjd_e($p['label']); ?></span><small><?= $pct; ?>%</small></div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <section class="hv-card hv-panel">
            <header class="hv-fsec-head" style="border-bottom:1px solid var(--ems-border)">
                <span class="hv-mini-icon hv-tone-blue" style="flex-basis:34px;width:34px;height:34px"><i data-lucide="users-round"></i></span>
                <div class="hv-grow"><h4>Latest candidates</h4><p>Most recent applicants and their stage.</p></div>
                <?php if($canCandidates): ?><button type="button" class="hv-btn small" data-rjd-candidates>All candidates<i data-lucide="arrow-up-right"></i></button><?php endif; ?>
            </header>
            <div class="hv-table-wrap" data-erp-scroll="compact">
                <table class="hv-table hv-cand-table">
                    <colgroup><col><col style="width:150px"><col style="width:120px"><col style="width:100px"><col style="width:140px"></colgroup>
                    <thead><tr><th>Candidate</th><th>Stage</th><th>Applied</th><th>Experience</th><th>Location</th></tr></thead>
                    <tbody>
                    <?php if(empty($candidates)): ?><tr><td colspan="5" style="height:auto"><div class="hv-empty"><i data-lucide="users"></i><strong>No candidates yet</strong>Nobody has applied to this job.</div></td></tr><?php else: foreach($candidates as $candidate):
                        $name=(string)($candidate['candidate_name']??'Candidate'); $parts=preg_split('/\s+/',trim($name)); $initials=''; foreach(array_slice($parts,0,2) as $part){$initials.=strtoupper(substr($part,0,1));}
                        $exp=isset($candidate['total_experience_years'])&&$candidate['total_experience_years']!==null&&$candidate['total_experience_years']!==''?(rtrim(rtrim(number_format((float)$candidate['total_experience_years'],1),'0'),'.').' yrs'):'—';
                        $cSub=(string)($candidate['current_designation']??($candidate['email']??''));
                    ?>
                        <tr>
                            <td><div class="hv-person"><span class="hv-avatar"><?= rjd_e($initials?:'C'); ?></span><div class="hv-copy"><strong title="<?= rjd_e($name); ?>"><?= rjd_e($name); ?></strong><small title="<?= rjd_e($cSub); ?>"><?= rjd_e($cSub); ?></small></div></div></td>
                            <td><span class="hv-badge purple"><?= rjd_e(rjd_label($candidate['application_status']??'applied')); ?></span></td>
                            <td><div class="hv-cell"><strong><?= rjd_e(rjd_date($candidate['applied_at']??'','—')); ?></strong></div></td>
                            <td><div class="hv-cell"><strong><?= rjd_e($exp); ?></strong></div></td>
                            <td><div class="hv-cell"><strong><?= rjd_e($candidate['city']??'—'); ?></strong></div></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
</div>

<?php if($canManage): ?>
<div class="hv-drawer" data-rjd-edit-drawer aria-hidden="true">
    <div class="hv-backdrop" data-rjd-drawer-close></div>
    <aside class="hv-drawer-panel" role="dialog" aria-modal="true" aria-labelledby="rjdEditTitle">
        <header class="hv-drawer-head"><div><span class="hv-eyebrow">Job Details</span><h3 id="rjdEditTitle">Edit Job Opening</h3><p>Title, timing and role description.</p></div><button type="button" class="hv-close" data-rjd-drawer-close aria-label="Close"><i data-lucide="x"></i></button></header>
        <form data-rjd-form>
            <div class="hv-drawer-body" data-erp-scroll="compact">
                <section class="hv-fsec"><header class="hv-fsec-head"><b></b><div><h4>Basics</h4><p>What the job is called and when it should be filled.</p></div></header><div class="hv-fsec-body"><div class="hv-form-grid">
                    <label class="hv-field full"><span>Job title *</span><input class="hv-input" name="job_title" value="<?= rjd_e($job['job_title']??''); ?>" required></label>
                    <label class="hv-field"><span>Target hire date</span><input class="hv-input" type="date" name="target_hire_date" value="<?= rjd_e(substr((string)($job['target_hire_date']??''),0,10)); ?>"></label>
                </div></div></section>
                <section class="hv-fsec"><header class="hv-fsec-head"><b></b><div><h4>Role description</h4><p>Shown to hiring teams and on published listings.</p></div></header><div class="hv-fsec-body">
                    <label class="hv-field"><span>Job description</span><textarea class="hv-input" name="job_description"><?= rjd_e($job['job_description']??''); ?></textarea></label>
                    <label class="hv-field"><span>Requirements / skills</span><textarea class="hv-input" name="requirements"><?= rjd_e($job['requirements']??''); ?></textarea></label>
                </div></section>
            </div>
            <footer class="hv-drawer-foot"><button type="button" class="hv-btn" data-rjd-drawer-close>Cancel</button><button type="submit" class="hv-btn hv-btn-primary" data-rjd-save><i data-lucide="save"></i>Save Changes</button></footer>
        </form>
    </aside>
</div>

<div class="hv-drawer" data-rjd-reason-drawer aria-hidden="true">
    <div class="hv-backdrop" data-rjd-drawer-close></div>
    <aside class="hv-drawer-panel" role="dialog" aria-modal="true" aria-labelledby="rjdReasonTitle">
        <header class="hv-drawer-head"><div><span class="hv-eyebrow">Job Details</span><h3 id="rjdReasonTitle" data-rjd-reason-title>Close job</h3><p data-rjd-reason-desc>A reason is kept in the job's activity history.</p></div><button type="button" class="hv-close" data-rjd-drawer-close aria-label="Close"><i data-lucide="x"></i></button></header>
        <form data-rjd-reason-form>
            <div class="hv-drawer-body" data-erp-scroll="compact">
                <section class="hv-fsec"><header class="hv-fsec-head"><b></b><div><h4>Reason</h4><p>Required.</p></div></header><div class="hv-fsec-body">
                    <label class="hv-field"><span>Reason *</span><textarea class="hv-input" name="reason" data-rjd-reason-input required></textarea><small class="hv-field-hint" data-rjd-reason-error hidden>Enter a reason to continue.</small></label>
                </div></section>
            </div>
            <footer class="hv-drawer-foot"><button type="button" class="hv-btn" data-rjd-drawer-close>Cancel</button><button type="submit" class="hv-btn hv-btn-primary" data-rjd-reason-submit>Confirm</button></footer>
        </form>
    </aside>
</div>
<?php endif; ?>
<div class="hv-toast" data-rjd-toast></div>

<script>
(function(){
'use strict';
var root=document.querySelector('[data-rjd-root]');if(!root||root.dataset.ready==='1')return;root.dataset.ready='1';
var jobId=Number(root.dataset.jobId||0),toastEl=root.querySelector('[data-rjd-toast]');
var editDrawer=root.querySelector('[data-rjd-edit-drawer]'),reasonDrawer=root.querySelector('[data-rjd-reason-drawer]'),form=root.querySelector('[data-rjd-form]'),reasonForm=root.querySelector('[data-rjd-reason-form]');
var pendingStatus=null,returnFocus=null;
function icons(){if(window.lucide&&typeof window.lucide.createIcons==='function')window.lucide.createIcons();}
function auth(url){try{var out=new URL(url,window.location.origin),qs=new URLSearchParams(window.location.search||'');['user_id','appuser','brand_id','hrms_brand_id'].forEach(function(k){if(qs.has(k)&&!out.searchParams.has(k))out.searchParams.set(k,qs.get(k));});return out.toString();}catch(e){return url;}}
function post(url,data){return fetch(auth(url),{method:'POST',credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json','Content-Type':'application/json'},body:JSON.stringify(data||{})}).then(function(r){return r.text().then(function(t){var j={};try{j=t?JSON.parse(t):{};}catch(e){}if(!r.ok||j.success===false)throw new Error(j.message||('Request failed '+r.status));return j.data||j;});});}
function toast(msg,type){if(!toastEl)return;toastEl.textContent=msg||'Done';toastEl.className='hv-toast show'+(type==='error'?' error':(type==='success'?' success':''));clearTimeout(toastEl._t);toastEl._t=setTimeout(function(){toastEl.className='hv-toast';},3200);}
function goHash(hash,params){var u=new URL(window.location.href);if(params){Object.keys(params).forEach(function(k){var v=params[k];if(v===null||v==='')u.searchParams.delete(k);else u.searchParams.set(k,String(v));});}u.hash=hash;history.pushState({},'',u.toString());if(window.HRMS_ADMIN&&typeof window.HRMS_ADMIN.renderCurrentRoute==='function')window.HRMS_ADMIN.renderCurrentRoute();else window.location.href=u.toString();}
function back(){goHash(root.dataset.hiringHash||'recruitment-hiring-jobs',{job_id:null});}
function candidates(){goHash(root.dataset.candidatesHash||'recruitment-candidate-pipeline',{job_id:jobId});}
function publishing(){try{sessionStorage.setItem('hrms_recruitment_pending_tab','sourcing');}catch(e){}goHash(root.dataset.hiringHash||'recruitment-hiring-jobs',{job_id:jobId});}
function refresh(){if(window.HRMS_ADMIN&&typeof window.HRMS_ADMIN.renderCurrentRoute==='function')window.HRMS_ADMIN.renderCurrentRoute();else window.location.reload();}
function openD(d,focusSel){if(!d)return;returnFocus=document.activeElement;d.classList.add('open');d.setAttribute('aria-hidden','false');var f=focusSel?d.querySelector(focusSel):null;if(f)setTimeout(function(){f.focus();},60);icons();}
function closeAll(){[editDrawer,reasonDrawer].forEach(function(d){if(d){d.classList.remove('open');d.setAttribute('aria-hidden','true');}});pendingStatus=null;if(returnFocus&&typeof returnFocus.focus==='function'&&document.body.contains(returnFocus))returnFocus.focus();returnFocus=null;}
function anyOpen(){return (editDrawer&&editDrawer.classList.contains('open'))||(reasonDrawer&&reasonDrawer.classList.contains('open'));}
function setStatus(target,reason){var payload={id:jobId,status:target};if(reason)payload.reason=reason;return post(root.dataset.status,payload).then(function(){toast('Job status updated.','success');closeAll();setTimeout(refresh,180);});}
function askReason(target){if(!reasonDrawer)return;pendingStatus=target;var closing=target==='closed';var t=root.querySelector('[data-rjd-reason-title]'),d=root.querySelector('[data-rjd-reason-desc]'),i=root.querySelector('[data-rjd-reason-input]'),s=root.querySelector('[data-rjd-reason-submit]'),er=root.querySelector('[data-rjd-reason-error]');
 if(t)t.textContent=closing?'Close job':'Reopen job';if(d)d.textContent=closing?'Closing stops new applications. The reason is kept in the activity history.':'Reopening resumes recruiting. The reason is kept in the activity history.';
 if(i){i.value=closing?'Positions filled / recruitment completed':'Hiring requirement reopened';i.classList.remove('is-invalid');}if(er)er.hidden=true;
 if(s){s.textContent=closing?'Close Job':'Reopen Job';s.className='hv-btn '+(closing?'hv-btn-danger':'hv-btn-primary');}
 openD(reasonDrawer,'[data-rjd-reason-input]');}
root.addEventListener('click',function(e){var btn=e.target.closest('[data-rjd-back],[data-rjd-candidates],[data-rjd-publish],[data-rjd-edit],[data-rjd-drawer-close],[data-rjd-status],[data-rjd-close-job],[data-rjd-reopen]');if(!btn)return;e.preventDefault();
 if(btn.hasAttribute('data-rjd-back'))back();else if(btn.hasAttribute('data-rjd-candidates'))candidates();else if(btn.hasAttribute('data-rjd-publish'))publishing();else if(btn.hasAttribute('data-rjd-edit'))openD(editDrawer,'[name="job_title"]');else if(btn.hasAttribute('data-rjd-drawer-close'))closeAll();
 else if(btn.hasAttribute('data-rjd-status')){btn.disabled=true;setStatus(btn.dataset.rjdStatus||'open','').catch(function(err){btn.disabled=false;toast(err.message||'Unable to update job status.','error');});}
 else if(btn.hasAttribute('data-rjd-close-job'))askReason('closed');else if(btn.hasAttribute('data-rjd-reopen'))askReason('open');});
if(reasonForm)reasonForm.addEventListener('submit',function(e){e.preventDefault();var i=root.querySelector('[data-rjd-reason-input]'),er=root.querySelector('[data-rjd-reason-error]'),s=root.querySelector('[data-rjd-reason-submit]');var v=String(i&&i.value||'').trim();if(!v){if(i)i.classList.add('is-invalid');if(er)er.hidden=false;return;}if(s)s.disabled=true;setStatus(pendingStatus||'closed',v).catch(function(err){toast(err.message||'Unable to update job status.','error');}).finally(function(){if(s)s.disabled=false;});});
if(form)form.addEventListener('submit',function(e){e.preventDefault();var fd=new FormData(form),data={id:jobId};fd.forEach(function(v,k){data[k]=v;});if(!String(data.job_title||'').trim()){toast('Enter a job title.','error');return;}var save=root.querySelector('[data-rjd-save]');if(save)save.disabled=true;post(root.dataset.update,data).then(function(){toast('Job details updated.','success');closeAll();setTimeout(refresh,180);}).catch(function(err){toast(err.message||'Unable to update job.','error');}).finally(function(){if(save)save.disabled=false;});});
if(window.__rjdEscHandler)document.removeEventListener('keydown',window.__rjdEscHandler);
window.__rjdEscHandler=function(e){if(e.key==='Escape'&&document.body.contains(root)&&anyOpen())closeAll();};
document.addEventListener('keydown',window.__rjdEscHandler);
icons();
})();
</script>
</section>
