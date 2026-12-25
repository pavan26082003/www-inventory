<?php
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
$statusTone=in_array($status,array('open'),true)?'green':($status==='draft'?'orange':($status==='paused'?'purple':'muted'));
$totalApps=rjd_n($stages['applications']??0);
$pipeline=array(
    array('key'=>'applied','label'=>'Applied','value'=>$totalApps,'tone'=>'blue'),
    array('key'=>'screening','label'=>'Under Review','value'=>rjd_n($stages['screening']??0),'tone'=>'purple'),
    array('key'=>'shortlisted','label'=>'Shortlisted','value'=>rjd_n($stages['shortlisted']??0),'tone'=>'orange'),
    array('key'=>'interview','label'=>'Interview','value'=>rjd_n($stages['interview']??0),'tone'=>'blue'),
    array('key'=>'selected','label'=>'Selected','value'=>rjd_n($stages['selected']??0),'tone'=>'green'),
    array('key'=>'offer','label'=>'Offer','value'=>rjd_n($stages['offer']??0),'tone'=>'pink'),
    array('key'=>'joining','label'=>'Joining','value'=>rjd_n($stages['joining']??0),'tone'=>'green'),
);
?>
<section class="rjd-page" data-rjd-root
 data-job-id="<?= $jobId; ?>"
 data-update="<?= rjd_e(site_url('hrms/admin/recruitment/jobs/update')); ?>"
 data-status="<?= rjd_e(site_url('hrms/admin/recruitment/jobs/status')); ?>"
 data-hiring-hash="recruitment-hiring-jobs"
 data-candidates-hash="recruitment-candidate-pipeline">
<style>
.rjd-page{--jd-bg:var(--ems-surface);--jd-soft:var(--ems-surface-soft);--jd-control:var(--ems-control-bg);--jd-border:var(--ems-border-card);--jd-border-soft:var(--ems-border-soft);--jd-border-control:var(--ems-border-control);--jd-deep:var(--ems-text-deep);--jd-text:var(--ems-text);--jd-muted:var(--ems-muted);--jd-purple:var(--ems-purple);--jd-purple-soft:var(--ems-purple-soft);--jd-blue:var(--ems-blue);--jd-green:var(--ems-green);--jd-orange:var(--ems-orange);--jd-red:var(--ems-red);display:grid;gap:12px;min-width:0;color:var(--jd-text);font-family:var(--ems-font-family,Outfit,system-ui,-apple-system,"Segoe UI",sans-serif)}
.rjd-page *{box-sizing:border-box}.rjd-page button,.rjd-page input,.rjd-page textarea{font-family:inherit}.rjd-page svg{width:15px;height:15px;stroke-width:2}.rjd-topbar{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}.rjd-back{border:0;background:transparent;color:var(--jd-muted);display:inline-flex;align-items:center;gap:7px;padding:0;cursor:pointer;font-size:11.5px;font-weight:580}.rjd-back:hover{color:var(--jd-purple)}.rjd-actions{display:flex;align-items:center;gap:7px;flex-wrap:wrap}.rjd-btn{min-height:34px;border:1px solid var(--jd-border-control);border-radius:6px;background:var(--jd-bg);color:var(--jd-deep);padding:0 11px;display:inline-flex;align-items:center;justify-content:center;gap:6px;font-size:11px;font-weight:600;cursor:pointer;text-decoration:none}.rjd-btn:hover{background:var(--jd-soft)}.rjd-btn.primary{border-color:transparent;background:var(--jd-purple);color:var(--ems-on-primary,var(--ems-surface));box-shadow:0 8px 18px color-mix(in srgb,var(--jd-purple) 20%,transparent)}.rjd-btn.danger{color:var(--jd-red);border-color:color-mix(in srgb,var(--jd-red) 25%,var(--jd-border));background:color-mix(in srgb,var(--jd-red) 5%,var(--jd-bg))}.rjd-btn[disabled]{opacity:.55;cursor:not-allowed}
.rjd-hero,.rjd-card{border:1px solid var(--jd-border);border-radius:8px;background:var(--jd-bg);box-shadow:var(--ems-shadow-card);min-width:0}.rjd-hero{padding:15px;display:grid;gap:13px}.rjd-hero-main{display:flex;align-items:flex-start;justify-content:space-between;gap:12px}.rjd-title-wrap{display:flex;align-items:flex-start;gap:11px;min-width:0}.rjd-job-icon{width:42px;height:42px;border-radius:8px;background:var(--jd-purple-soft);color:var(--jd-purple);display:grid;place-items:center;flex:0 0 auto}.rjd-job-icon svg{width:19px;height:19px}.rjd-title{min-width:0}.rjd-title-line{display:flex;align-items:center;gap:7px;flex-wrap:wrap}.rjd-title h1{margin:0;color:var(--jd-deep);font-size:clamp(20px,2.2vw,28px);line-height:1.05;font-weight:680;letter-spacing:-.035em}.rjd-status{--tone:var(--jd-muted);display:inline-flex;align-items:center;gap:5px;min-height:22px;padding:0 8px;border-radius:5px;color:var(--tone);background:color-mix(in srgb,var(--tone) 10%,var(--jd-bg));font-size:9.5px;font-weight:650}.rjd-status:before{content:"";width:5px;height:5px;border-radius:50%;background:currentColor}.rjd-status.green{--tone:var(--jd-green)}.rjd-status.orange{--tone:var(--jd-orange)}.rjd-status.purple{--tone:var(--jd-purple)}.rjd-subline{margin-top:5px;display:flex;align-items:center;gap:6px;flex-wrap:wrap;color:var(--jd-muted);font-size:11px}.rjd-subline strong{color:var(--jd-deep);font-weight:550}.rjd-hero-meta{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));border:1px solid var(--jd-border-soft);border-radius:7px;overflow:hidden;background:var(--jd-soft)}.rjd-hero-meta>div{padding:9px 11px;display:grid;gap:3px;border-right:1px solid var(--jd-border-soft);min-width:0}.rjd-hero-meta>div:last-child{border-right:0}.rjd-hero-meta span{font-size:9px;color:var(--jd-muted);font-weight:600;text-transform:uppercase;letter-spacing:.035em}.rjd-hero-meta strong{font-size:11.5px;color:var(--jd-deep);font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.rjd-stage-strip{display:grid;grid-template-columns:repeat(8,minmax(0,1fr));gap:7px}.rjd-stage{--tone:var(--jd-blue);padding:9px;border:1px solid var(--jd-border-soft);border-radius:7px;background:color-mix(in srgb,var(--tone) 4%,var(--jd-bg));display:grid;gap:3px;min-width:0}.rjd-stage.openings{--tone:var(--jd-purple)}.rjd-stage.blue{--tone:var(--jd-blue)}.rjd-stage.purple{--tone:var(--jd-purple)}.rjd-stage.orange{--tone:var(--jd-orange)}.rjd-stage.green{--tone:var(--jd-green)}.rjd-stage.pink{--tone:#d9468f}.rjd-stage span{font-size:8.5px;color:var(--jd-muted);font-weight:600;text-transform:uppercase;letter-spacing:.03em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.rjd-stage strong{font-size:17px;line-height:1;color:var(--tone);font-weight:680}
.rjd-layout{display:grid;grid-template-columns:minmax(0,1.75fr) minmax(260px,.75fr);gap:12px;align-items:start}.rjd-main,.rjd-side{display:grid;gap:12px;min-width:0}.rjd-card-head{padding:12px 13px;border-bottom:1px solid var(--jd-border-soft);display:flex;align-items:center;justify-content:space-between;gap:9px}.rjd-card-head h2{margin:0;color:var(--jd-deep);font-size:13px;font-weight:650;display:flex;align-items:center;gap:7px}.rjd-card-head p{margin:3px 0 0;color:var(--jd-muted);font-size:10.5px}.rjd-card-body{padding:13px}.rjd-summary-text{margin:0 0 12px;color:var(--jd-text);font-size:11.5px;line-height:1.6;white-space:pre-line}.rjd-summary-text.muted{color:var(--jd-muted);font-style:italic}.rjd-info-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0;border:1px solid var(--jd-border-soft);border-radius:7px;overflow:hidden}.rjd-info{padding:9px 10px;display:grid;grid-template-columns:minmax(90px,.8fr) minmax(0,1.2fr);gap:8px;border-bottom:1px solid var(--jd-border-soft);font-size:10.5px}.rjd-info:nth-child(odd){border-right:1px solid var(--jd-border-soft)}.rjd-info:nth-last-child(-n+2){border-bottom:0}.rjd-info span{color:var(--jd-muted)}.rjd-info strong{color:var(--jd-deep);font-weight:590;min-width:0;overflow-wrap:anywhere}.rjd-requirements{margin-top:12px;padding:10px;border:1px solid var(--jd-border-soft);border-radius:7px;background:var(--jd-soft)}.rjd-requirements h3{margin:0 0 5px;color:var(--jd-deep);font-size:10.5px;font-weight:650}.rjd-requirements p{margin:0;color:var(--jd-text);font-size:10.5px;line-height:1.55;white-space:pre-line}
.rjd-progress-wrap{display:grid;gap:11px}.rjd-progress-head{display:flex;align-items:center;justify-content:space-between;gap:9px;font-size:10.5px;color:var(--jd-muted)}.rjd-progress-head strong{color:var(--jd-deep);font-size:12px}.rjd-progress{height:7px;border-radius:999px;background:var(--jd-soft);overflow:hidden}.rjd-progress span{height:100%;display:block;border-radius:inherit;background:linear-gradient(90deg,var(--jd-purple),var(--jd-green));width:var(--fill,0%)}.rjd-pipeline{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:5px}.rjd-pipe{--tone:var(--jd-blue);position:relative;display:grid;gap:4px;padding:8px 5px;border:1px solid var(--jd-border-soft);border-radius:6px;text-align:center;background:color-mix(in srgb,var(--tone) 4%,var(--jd-bg));min-width:0}.rjd-pipe.blue{--tone:var(--jd-blue)}.rjd-pipe.purple{--tone:var(--jd-purple)}.rjd-pipe.orange{--tone:var(--jd-orange)}.rjd-pipe.green{--tone:var(--jd-green)}.rjd-pipe.pink{--tone:#d9468f}.rjd-pipe strong{color:var(--tone);font-size:14px}.rjd-pipe span{color:var(--jd-muted);font-size:8.5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.rjd-pipe small{color:var(--jd-muted);font-size:7.5px}.rjd-pipe:not(:last-child):after{content:"›";position:absolute;right:-6px;top:50%;transform:translateY(-50%);z-index:2;color:var(--jd-muted);font-weight:700}
.rjd-candidates{width:100%;border-collapse:collapse}.rjd-candidates th{padding:8px 9px;background:var(--jd-soft);color:var(--jd-muted);font-size:8.5px;text-transform:uppercase;letter-spacing:.035em;text-align:left;font-weight:650;white-space:nowrap}.rjd-candidates td{padding:9px;border-bottom:1px solid var(--jd-border-soft);font-size:10.5px;color:var(--jd-text);vertical-align:middle}.rjd-candidates tr:last-child td{border-bottom:0}.rjd-candidate{display:flex;align-items:center;gap:8px;min-width:155px}.rjd-avatar{width:27px;height:27px;border-radius:50%;display:grid;place-items:center;background:var(--jd-purple-soft);color:var(--jd-purple);font-size:9px;font-weight:700;flex:0 0 auto}.rjd-candidate strong{display:block;color:var(--jd-deep);font-size:10.5px;font-weight:620}.rjd-candidate small{display:block;color:var(--jd-muted);font-size:8.5px;margin-top:1px}.rjd-chip{display:inline-flex;align-items:center;min-height:21px;padding:0 7px;border-radius:5px;background:var(--jd-purple-soft);color:var(--jd-purple);font-size:8.5px;font-weight:650;white-space:nowrap}.rjd-table-empty{padding:26px!important;text-align:center;color:var(--jd-muted)!important}
.rjd-cap-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:6px}.rjd-cap{padding:9px;border:1px solid var(--jd-border-soft);border-radius:6px;background:var(--jd-soft);display:grid;gap:2px}.rjd-cap span{font-size:8px;color:var(--jd-muted);text-transform:uppercase;letter-spacing:.03em}.rjd-cap strong{font-size:16px;color:var(--jd-deep);font-weight:680}.rjd-cap.available strong{color:var(--jd-green)}.rjd-mini-bar{margin-top:10px;height:6px;border-radius:999px;background:var(--jd-soft);overflow:hidden}.rjd-mini-bar span{display:block;height:100%;border-radius:inherit;background:var(--jd-blue);width:var(--fill,0%)}.rjd-side-note{margin-top:6px;display:flex;justify-content:space-between;color:var(--jd-muted);font-size:8.5px}.rjd-origin{display:grid;gap:8px}.rjd-origin-badge{display:flex;align-items:flex-start;gap:8px;padding:9px;border-radius:7px;background:var(--jd-purple-soft);color:var(--jd-purple)}.rjd-origin-badge svg{margin-top:1px}.rjd-origin-badge strong{display:block;color:var(--jd-deep);font-size:10.5px}.rjd-origin-badge span{display:block;color:var(--jd-muted);font-size:9px;margin-top:2px;line-height:1.35}.rjd-origin-info{display:grid;gap:6px}.rjd-origin-info>div{display:flex;justify-content:space-between;gap:8px;padding-bottom:6px;border-bottom:1px solid var(--jd-border-soft);font-size:9.5px}.rjd-origin-info>div:last-child{border-bottom:0;padding-bottom:0}.rjd-origin-info span{color:var(--jd-muted)}.rjd-origin-info strong{color:var(--jd-deep);text-align:right;font-weight:580}.rjd-activity{display:grid;gap:8px}.rjd-event{display:grid;grid-template-columns:8px 1fr;gap:8px;position:relative}.rjd-dot{width:7px;height:7px;border-radius:50%;background:var(--jd-purple);margin-top:4px}.rjd-event strong{display:block;color:var(--jd-deep);font-size:9.5px;font-weight:620}.rjd-event p{margin:2px 0 0;color:var(--jd-muted);font-size:8.5px;line-height:1.4}.rjd-event time{display:block;margin-top:2px;color:var(--jd-muted);font-size:8px}
.rjd-backdrop{position:fixed;inset:0;background:rgba(15,23,42,.28);z-index:4100;display:none}.rjd-backdrop.open{display:block}.rjd-modal{position:fixed;left:50%;top:50%;transform:translate(-50%,-48%);z-index:4110;width:min(620px,calc(100vw - 28px));max-height:calc(100vh - 44px);overflow:auto;border:1px solid var(--jd-border);border-radius:8px;background:var(--jd-bg);box-shadow:0 24px 70px rgba(15,23,42,.2);display:none}.rjd-modal.open{display:block}.rjd-modal-head,.rjd-modal-foot{padding:12px 14px;display:flex;align-items:center;justify-content:space-between;gap:9px;border-bottom:1px solid var(--jd-border-soft)}.rjd-modal-foot{border-bottom:0;border-top:1px solid var(--jd-border-soft);justify-content:flex-end}.rjd-modal-head h3{margin:0;color:var(--jd-deep);font-size:14px}.rjd-modal-body{padding:14px;display:grid;gap:10px}.rjd-field{display:grid;gap:5px}.rjd-field span{font-size:9.5px;color:var(--jd-muted);font-weight:600}.rjd-input,.rjd-textarea{width:100%;border:1px solid var(--jd-border-control);border-radius:6px;background:var(--jd-control);color:var(--jd-deep);padding:0 10px;min-height:36px;outline:0;font-size:11px}.rjd-textarea{min-height:96px;padding:9px 10px;resize:vertical;line-height:1.45}.rjd-input:focus,.rjd-textarea:focus{border-color:var(--ems-border-focus);box-shadow:var(--ems-shadow-focus);background:var(--jd-bg)}.rjd-toast{position:fixed;right:20px;bottom:20px;z-index:4200;max-width:360px;padding:10px 12px;border-radius:7px;background:var(--jd-deep);color:var(--jd-bg);font-size:11px;box-shadow:0 12px 28px rgba(15,23,42,.2);opacity:0;pointer-events:none;transform:translateY(7px);transition:.18s ease}.rjd-toast.show{opacity:1;transform:none}.rjd-toast.error{background:var(--jd-red);color:#fff}
@media(max-width:1100px){.rjd-layout{grid-template-columns:1fr}.rjd-side{grid-template-columns:repeat(2,minmax(0,1fr))}.rjd-stage-strip{grid-template-columns:repeat(4,1fr)}}
@media(max-width:720px){.rjd-hero-main{display:grid}.rjd-hero-meta{grid-template-columns:repeat(2,1fr)}.rjd-hero-meta>div:nth-child(2){border-right:0}.rjd-hero-meta>div:nth-child(-n+2){border-bottom:1px solid var(--jd-border-soft)}.rjd-stage-strip{grid-template-columns:repeat(2,1fr)}.rjd-info-grid{grid-template-columns:1fr}.rjd-info,.rjd-info:nth-child(odd){border-right:0;border-bottom:1px solid var(--jd-border-soft)}.rjd-info:last-child{border-bottom:0}.rjd-pipeline{grid-template-columns:repeat(2,1fr)}.rjd-pipe:after{display:none}.rjd-side{grid-template-columns:1fr}.rjd-candidates{min-width:620px}.rjd-card-body.table{overflow:auto}.rjd-title h1{font-size:21px}}
</style>

<div class="rjd-topbar">
    <button type="button" class="rjd-back" data-rjd-back><i data-lucide="arrow-left"></i> Hiring Board / Job Details</button>
    <div class="rjd-actions">
        <?php if($canCandidates): ?><button type="button" class="rjd-btn" data-rjd-candidates><i data-lucide="users"></i>Candidates</button><?php endif; ?>
        <?php if($canPublish && in_array($status,array('open','paused'),true)): ?><button type="button" class="rjd-btn primary" data-rjd-publish><i data-lucide="send"></i>Publishing</button><?php endif; ?>
        <?php if($canManage): ?><button type="button" class="rjd-btn" data-rjd-edit><i data-lucide="pencil"></i>Edit Job</button><?php endif; ?>
        <?php if($canManage && $status==='draft'): ?><button type="button" class="rjd-btn primary" data-rjd-status="open"><i data-lucide="play"></i>Open Job</button><?php endif; ?>
        <?php if($canManage && $status==='open'): ?><button type="button" class="rjd-btn" data-rjd-status="paused"><i data-lucide="pause"></i>Pause</button><button type="button" class="rjd-btn danger" data-rjd-close-job><i data-lucide="circle-stop"></i>Close</button><?php endif; ?>
        <?php if($canManage && $status==='paused'): ?><button type="button" class="rjd-btn primary" data-rjd-status="open"><i data-lucide="play"></i>Resume</button><button type="button" class="rjd-btn danger" data-rjd-close-job><i data-lucide="circle-stop"></i>Close</button><?php endif; ?>
        <?php if($canManage && $status==='closed'): ?><button type="button" class="rjd-btn primary" data-rjd-reopen><i data-lucide="rotate-ccw"></i>Reopen</button><?php endif; ?>
    </div>
</div>

<header class="rjd-hero">
    <div class="rjd-hero-main">
        <div class="rjd-title-wrap">
            <div class="rjd-job-icon"><i data-lucide="briefcase-business"></i></div>
            <div class="rjd-title">
                <div class="rjd-title-line"><h1><?= rjd_e($job['job_title']??'Job Opening'); ?></h1><span class="rjd-status <?= rjd_e($statusTone); ?>"><?= rjd_e(rjd_label($status)); ?></span></div>
                <div class="rjd-subline"><strong><?= rjd_e($job['job_code']??('JOB'.$jobId)); ?></strong><span>·</span><span><?= rjd_e($job['department_name']??'No department'); ?></span><span>·</span><span><?= rjd_e($job['branch_name']??'Company-wide'); ?></span><?php if(!empty($job['designation_name'])): ?><span>·</span><span><?= rjd_e($job['designation_name']); ?></span><?php endif; ?></div>
            </div>
        </div>
    </div>
    <div class="rjd-hero-meta">
        <div><span>Employment Type</span><strong><?= rjd_e(rjd_label($job['employment_type']??'full_time')); ?></strong></div>
        <div><span>Hiring Manager</span><strong><?= rjd_e($job['hiring_manager_name']??'Not assigned'); ?></strong></div>
        <div><span>Target Hire Date</span><strong><?= rjd_e(rjd_date($job['target_hire_date']??'')); ?></strong></div>
        <div><span>Created</span><strong><?= rjd_e(rjd_date($job['created_at']??'')); ?></strong></div>
    </div>
</header>

<section class="rjd-stage-strip" aria-label="Job hiring pipeline summary">
    <div class="rjd-stage openings"><span>Openings</span><strong><?= $openings; ?></strong></div>
    <?php foreach($pipeline as $p): ?><div class="rjd-stage <?= rjd_e($p['tone']); ?>"><span><?= rjd_e($p['label']); ?></span><strong><?= rjd_n($p['value']); ?></strong></div><?php endforeach; ?>
</section>

<div class="rjd-layout">
    <main class="rjd-main">
        <section class="rjd-card">
            <header class="rjd-card-head"><div><h2><i data-lucide="file-text"></i>Job Summary</h2><p>Role definition and core hiring information.</p></div><?php if($canManage): ?><button type="button" class="rjd-btn" data-rjd-edit><i data-lucide="pencil"></i>Edit</button><?php endif; ?></header>
            <div class="rjd-card-body">
                <?php if(trim((string)($job['job_description']??''))!==''): ?><p class="rjd-summary-text"><?= rjd_e($job['job_description']); ?></p><?php else: ?><p class="rjd-summary-text muted">No job description has been added yet.</p><?php endif; ?>
                <div class="rjd-info-grid">
                    <div class="rjd-info"><span>Department</span><strong><?= rjd_e($job['department_name']??'Not assigned'); ?></strong></div>
                    <div class="rjd-info"><span>Job Code</span><strong><?= rjd_e($job['job_code']??'—'); ?></strong></div>
                    <div class="rjd-info"><span>Branch / Location</span><strong><?= rjd_e($job['branch_name']??'Company-wide'); ?></strong></div>
                    <div class="rjd-info"><span>Designation</span><strong><?= rjd_e($job['designation_name']??'Not assigned'); ?></strong></div>
                    <div class="rjd-info"><span>Experience</span><strong><?= rjd_e(rjd_exp($job['min_experience_years']??null,$job['max_experience_years']??null)); ?></strong></div>
                    <div class="rjd-info"><span>Openings</span><strong><?= $openings; ?></strong></div>
                    <div class="rjd-info"><span>Target Hire Date</span><strong><?= rjd_e(rjd_date($job['target_hire_date']??'')); ?></strong></div>
                    <div class="rjd-info"><span>Recruiter</span><strong><?= rjd_e($job['recruiter_name']??'Not assigned'); ?></strong></div>
                </div>
                <div class="rjd-requirements"><h3>Requirements / Skills</h3><p><?= trim((string)($job['requirements']??''))!==''?rjd_e($job['requirements']):'No requirements have been added yet.'; ?></p></div>
            </div>
        </section>

        <section class="rjd-card">
            <header class="rjd-card-head"><div><h2><i data-lucide="git-branch"></i>Candidate Pipeline</h2><p>Current candidate distribution for this job.</p></div><?php if($canCandidates): ?><button type="button" class="rjd-btn" data-rjd-candidates>View all candidates <i data-lucide="arrow-up-right"></i></button><?php endif; ?></header>
            <div class="rjd-card-body rjd-progress-wrap">
                <div class="rjd-progress-head"><span>Hiring progress</span><strong><?= $filled; ?> of <?= $openings; ?> committed · <?= $remaining; ?> remaining</strong></div>
                <div class="rjd-progress" style="--fill:<?= $fillPct; ?>%"><span></span></div>
                <div class="rjd-pipeline">
                    <?php foreach($pipeline as $p): $pct=$totalApps>0?round((rjd_n($p['value'])/$totalApps)*100):0; ?>
                        <div class="rjd-pipe <?= rjd_e($p['tone']); ?>"><strong><?= rjd_n($p['value']); ?></strong><span><?= rjd_e($p['label']); ?></span><small><?= $pct; ?>% of applicants</small></div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <section class="rjd-card">
            <header class="rjd-card-head"><div><h2><i data-lucide="users-round"></i>Candidate Snapshot</h2><p>Latest candidates and their current recruitment stage.</p></div><?php if($canCandidates): ?><button type="button" class="rjd-btn" data-rjd-candidates>Candidate workspace <i data-lucide="arrow-up-right"></i></button><?php endif; ?></header>
            <div class="rjd-card-body table">
                <table class="rjd-candidates"><thead><tr><th>Candidate</th><th>Current Stage</th><th>Applied</th><th>Experience</th><th>Location</th></tr></thead><tbody>
                <?php if(empty($candidates)): ?><tr><td colspan="5" class="rjd-table-empty">No candidates have applied to this job yet.</td></tr><?php else: foreach($candidates as $candidate):
                    $name=(string)($candidate['candidate_name']??'Candidate'); $parts=preg_split('/\s+/',trim($name)); $initials=''; foreach(array_slice($parts,0,2) as $part){$initials.=strtoupper(substr($part,0,1));}
                ?>
                    <tr><td><div class="rjd-candidate"><div class="rjd-avatar"><?= rjd_e($initials?:'C'); ?></div><div><strong><?= rjd_e($name); ?></strong><small><?= rjd_e($candidate['current_designation']??($candidate['email']??'')); ?></small></div></div></td><td><span class="rjd-chip"><?= rjd_e(rjd_label($candidate['application_status']??'applied')); ?></span></td><td><?= rjd_e(rjd_date($candidate['applied_at']??'')); ?></td><td><?= rjd_e(isset($candidate['total_experience_years'])&&$candidate['total_experience_years']!==null&&$candidate['total_experience_years']!==''?(rtrim(rtrim(number_format((float)$candidate['total_experience_years'],1),'0'),'.').' yrs'):'—'); ?></td><td><?= rjd_e($candidate['city']??'—'); ?></td></tr>
                <?php endforeach; endif; ?>
                </tbody></table>
            </div>
        </section>
    </main>

    <aside class="rjd-side">
        <section class="rjd-card"><header class="rjd-card-head"><div><h2><i data-lucide="users"></i>Headcount & Capacity</h2><p>Employee Master remains the source of truth.</p></div></header><div class="rjd-card-body"><div class="rjd-cap-grid"><div class="rjd-cap"><span>Approved</span><strong><?= $approved; ?></strong></div><div class="rjd-cap"><span>Current</span><strong><?= $current; ?></strong></div><div class="rjd-cap available"><span>Available</span><strong><?= $available; ?></strong></div></div><?php $headPct=$approved>0?min(100,round(($current/$approved)*100)):0; ?><div class="rjd-mini-bar" style="--fill:<?= $headPct; ?>%"><span></span></div><div class="rjd-side-note"><span><?= $headPct; ?>% staffed</span><span><?= $capacityJoining; ?> joining · <?= $available; ?> unallocated</span></div></div></section>

        <section class="rjd-card"><header class="rjd-card-head"><div><h2><i data-lucide="clipboard-check"></i>Requisition Origin</h2><p>Why this job was allowed to open.</p></div></header><div class="rjd-card-body rjd-origin"><div class="rjd-origin-badge"><i data-lucide="<?= $origin==='approved_request'?'badge-check':($origin==='unplanned'?'triangle-alert':'circle-check-big'); ?>"></i><div><strong><?= rjd_e($originTitle); ?></strong><span><?= rjd_e($originNote); ?></span></div></div><div class="rjd-origin-info">
            <?php if(!empty($request)): ?>
                <div><span>Request</span><strong><?= rjd_e($request['request_no']??($request['request_code']??('#'.(int)($request['id']??0)))); ?></strong></div>
                <div><span>Requested by</span><strong><?= rjd_e($request['requested_by_name']??'—'); ?></strong></div>
                <div><span>Requested vacancies</span><strong><?= rjd_n($request['vacancies']??0); ?></strong></div>
                <div><span>Approved</span><strong><?= rjd_e(rjd_date($request['approved_at']??'')); ?></strong></div>
            <?php else: ?>
                <div><span>Approved headcount</span><strong><?= $approved; ?></strong></div>
                <div><span>Available after commitments</span><strong><?= $available; ?></strong></div>
                <div><span>Job openings</span><strong><?= $openings; ?></strong></div>
                <div><span>Created by HR</span><strong><?= rjd_e(rjd_date($job['created_at']??'')); ?></strong></div>
            <?php endif; ?>
        </div></div></section>

        <section class="rjd-card"><header class="rjd-card-head"><div><h2><i data-lucide="info"></i>Key Information</h2></div></header><div class="rjd-card-body rjd-origin-info"><div><span>Job Code</span><strong><?= rjd_e($job['job_code']??'—'); ?></strong></div><div><span>Department</span><strong><?= rjd_e($job['department_name']??'—'); ?></strong></div><div><span>Branch</span><strong><?= rjd_e($job['branch_name']??'Company-wide'); ?></strong></div><div><span>Employment</span><strong><?= rjd_e(rjd_label($job['employment_type']??'full_time')); ?></strong></div><div><span>Target Date</span><strong><?= rjd_e(rjd_date($job['target_hire_date']??'')); ?></strong></div><div><span>Status</span><strong><?= rjd_e(rjd_label($status)); ?></strong></div></div></section>

        <?php if(!empty($timeline)): ?><section class="rjd-card"><header class="rjd-card-head"><div><h2><i data-lucide="history"></i>Recent Activity</h2></div></header><div class="rjd-card-body rjd-activity"><?php foreach(array_slice($timeline,0,6) as $event): ?><div class="rjd-event"><span class="rjd-dot"></span><div><strong><?= rjd_e($event['title']??rjd_label($event['event_type']??($event['action_key']??'Activity'))); ?></strong><?php if(!empty($event['description'])): ?><p><?= rjd_e($event['description']); ?></p><?php endif; ?><time><?= rjd_e(rjd_datetime($event['created_at']??'')); ?><?= !empty($event['created_by_name'])?' · '.rjd_e($event['created_by_name']):''; ?></time></div></div><?php endforeach; ?></div></section><?php endif; ?>
    </aside>
</div>

<?php if($canManage): ?>
<div class="rjd-backdrop" data-rjd-backdrop></div>
<section class="rjd-modal" data-rjd-modal role="dialog" aria-modal="true" aria-labelledby="rjdEditTitle"><header class="rjd-modal-head"><h3 id="rjdEditTitle">Edit Job Opening</h3><button type="button" class="rjd-btn" data-rjd-modal-close><i data-lucide="x"></i></button></header><form data-rjd-form><div class="rjd-modal-body"><label class="rjd-field"><span>Job Title</span><input class="rjd-input" name="job_title" value="<?= rjd_e($job['job_title']??''); ?>" required></label><label class="rjd-field"><span>Target Hire Date</span><input class="rjd-input" type="date" name="target_hire_date" value="<?= rjd_e(substr((string)($job['target_hire_date']??''),0,10)); ?>"></label><label class="rjd-field"><span>Job Description</span><textarea class="rjd-textarea" name="job_description"><?= rjd_e($job['job_description']??''); ?></textarea></label><label class="rjd-field"><span>Requirements / Skills</span><textarea class="rjd-textarea" name="requirements"><?= rjd_e($job['requirements']??''); ?></textarea></label></div><footer class="rjd-modal-foot"><button type="button" class="rjd-btn" data-rjd-modal-close>Cancel</button><button type="submit" class="rjd-btn primary" data-rjd-save><i data-lucide="save"></i>Save Changes</button></footer></form></section>
<?php endif; ?>
<div class="rjd-toast" data-rjd-toast></div>

<script>
(function(){
'use strict';
var root=document.querySelector('[data-rjd-root]');if(!root||root.dataset.ready==='1')return;root.dataset.ready='1';
var jobId=Number(root.dataset.jobId||0),toastEl=root.querySelector('[data-rjd-toast]'),modal=root.querySelector('[data-rjd-modal]'),backdrop=root.querySelector('[data-rjd-backdrop]'),form=root.querySelector('[data-rjd-form]');
function icons(){if(window.lucide&&typeof window.lucide.createIcons==='function')window.lucide.createIcons();}
function auth(url){try{var out=new URL(url,window.location.origin),q=new URLSearchParams(window.location.search||'');['user_id','appuser','brand_id','hrms_brand_id'].forEach(function(k){if(q.has(k)&&!out.searchParams.has(k))out.searchParams.set(k,q.get(k));});return out.toString();}catch(e){return url;}}
function post(url,data){return fetch(auth(url),{method:'POST',credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json','Content-Type':'application/json'},body:JSON.stringify(data||{})}).then(function(r){return r.text().then(function(t){var j={};try{j=t?JSON.parse(t):{};}catch(e){}if(!r.ok||j.success===false)throw new Error(j.message||('Request failed '+r.status));return j.data||j;});});}
function toast(msg,type){if(!toastEl)return;toastEl.textContent=msg||'Done';toastEl.className='rjd-toast show'+(type==='error'?' error':'');clearTimeout(toastEl._t);toastEl._t=setTimeout(function(){toastEl.className='rjd-toast';},3000);}
function goHash(hash,params){var u=new URL(window.location.href);if(params){Object.keys(params).forEach(function(k){var v=params[k];if(v===null||v==='')u.searchParams.delete(k);else u.searchParams.set(k,String(v));});}u.hash=hash;history.pushState({},'',u.toString());if(window.HRMS_ADMIN&&typeof window.HRMS_ADMIN.renderCurrentRoute==='function')window.HRMS_ADMIN.renderCurrentRoute();else window.location.href=u.toString();}
function back(){goHash(root.dataset.hiringHash||'recruitment-hiring-jobs',{job_id:null});}
function candidates(){goHash(root.dataset.candidatesHash||'recruitment-candidate-pipeline',{job_id:jobId});}
function publishing(){try{sessionStorage.setItem('hrms_recruitment_pending_tab','sourcing');}catch(e){}goHash(root.dataset.hiringHash||'recruitment-hiring-jobs',{job_id:jobId});}
function refresh(){if(window.HRMS_ADMIN&&typeof window.HRMS_ADMIN.renderCurrentRoute==='function')window.HRMS_ADMIN.renderCurrentRoute();else window.location.reload();}
function setStatus(target,reason){var payload={id:jobId,status:target};if(reason)payload.reason=reason;post(root.dataset.status,payload).then(function(){toast('Job status updated.');setTimeout(refresh,180);}).catch(function(e){toast(e.message||'Unable to update job status.','error');});}
root.addEventListener('click',function(e){var btn=e.target.closest('[data-rjd-back],[data-rjd-candidates],[data-rjd-publish],[data-rjd-edit],[data-rjd-modal-close],[data-rjd-status],[data-rjd-close-job],[data-rjd-reopen]');if(!btn)return;e.preventDefault();if(btn.hasAttribute('data-rjd-back'))back();else if(btn.hasAttribute('data-rjd-candidates'))candidates();else if(btn.hasAttribute('data-rjd-publish'))publishing();else if(btn.hasAttribute('data-rjd-edit')){if(modal&&backdrop){modal.classList.add('open');backdrop.classList.add('open');}}else if(btn.hasAttribute('data-rjd-modal-close')){if(modal&&backdrop){modal.classList.remove('open');backdrop.classList.remove('open');}}else if(btn.hasAttribute('data-rjd-status'))setStatus(btn.dataset.rjdStatus||'open','');else if(btn.hasAttribute('data-rjd-close-job')){var r=window.prompt('Reason for closing this job:','Positions filled / recruitment completed');if(r&&r.trim())setStatus('closed',r.trim());}else if(btn.hasAttribute('data-rjd-reopen')){var rr=window.prompt('Reason for reopening this job:','Hiring requirement reopened');if(rr&&rr.trim())setStatus('open',rr.trim());}});
if(backdrop)backdrop.addEventListener('click',function(){modal.classList.remove('open');backdrop.classList.remove('open');});
if(form)form.addEventListener('submit',function(e){e.preventDefault();var fd=new FormData(form),data={id:jobId};fd.forEach(function(v,k){data[k]=v;});var save=root.querySelector('[data-rjd-save]');if(save)save.disabled=true;post(root.dataset.update,data).then(function(){toast('Job details updated.');if(modal)modal.classList.remove('open');if(backdrop)backdrop.classList.remove('open');setTimeout(refresh,180);}).catch(function(err){toast(err.message||'Unable to update job.','error');}).finally(function(){if(save)save.disabled=false;});});
document.addEventListener('keydown',function(e){if(e.key==='Escape'&&modal&&modal.classList.contains('open')){modal.classList.remove('open');if(backdrop)backdrop.classList.remove('open');}});
icons();
})();
</script>
</section>
