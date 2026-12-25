<?php
if (!function_exists('tm_offer_safe')) {
    function tm_offer_safe($value) {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
?>
<section class="tmo-page" data-tmo-root
    data-endpoint="<?= site_url('hrms/admin/talent/offers') ?>"
    data-create-endpoint="<?= site_url('hrms/admin/talent/offers/create') ?>"
    data-update-endpoint="<?= site_url('hrms/admin/talent/offers/update') ?>"
    data-status-endpoint="<?= site_url('hrms/admin/talent/offers/status') ?>"
    data-letter-endpoint="<?= site_url('hrms/admin/talent/offers/generate-letter') ?>"
    data-onboarding-endpoint="<?= site_url('hrms/admin/talent/offers/start-onboarding') ?>"
    data-template-endpoint="<?= site_url('hrms/admin/talent/offers/templates/create') ?>">

<style>
.tmo-page{
    --tmo-bg:var(--ems-surface);
    --tmo-soft:var(--ems-surface-soft);
    --tmo-control:var(--ems-control-bg);
    --tmo-hover:var(--ems-control-hover-bg);
    --tmo-text:var(--ems-text);
    --tmo-deep:var(--ems-text-deep);
    --tmo-muted:var(--ems-muted);
    --tmo-border:var(--ems-border-card);
    --tmo-border-soft:var(--ems-border-soft);
    --tmo-primary:var(--ems-primary);
    --tmo-primary-soft:var(--ems-primary-soft);
    --tmo-shadow:var(--ems-shadow-card);
    --tmo-focus:var(--ems-shadow-focus);
    --tmo-radius:14px;
    --tmo-radius-lg:16px;
    --tmo-blue:var(--ems-blue);
    --tmo-green:var(--ems-green);
    --tmo-orange:var(--ems-orange);
    --tmo-red:var(--ems-red);
    --tmo-purple:var(--ems-purple);
    display:grid;
    gap:16px;
    color:var(--tmo-text);
}
.tmo-page *{box-sizing:border-box}
.tmo-page svg{display:block}
.tmo-topnav{
    display:flex;
    align-items:center;
    gap:6px;
    padding:6px;
    border:1px solid var(--tmo-border);
    border-radius:var(--tmo-radius-lg);
    background:var(--tmo-soft);
    overflow:auto;
    scrollbar-width:none;
}
.tmo-topnav::-webkit-scrollbar{display:none}
.tmo-topnav a{
    height:35px;
    display:inline-flex;
    align-items:center;
    gap:7px;
    padding:0 12px;
    border-radius:11px;
    color:var(--tmo-muted);
    font-size:12px;
    font-weight:600;
    white-space:nowrap;
    text-decoration:none;
    flex:0 0 auto;
}
.tmo-topnav a:hover{background:var(--tmo-hover);color:var(--tmo-deep)}
.tmo-topnav a.active{background:var(--tmo-bg);color:var(--tmo-primary);box-shadow:var(--tmo-shadow)}
.tmo-topnav svg{width:15px;height:15px}
.tmo-head{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:12px;
    flex-wrap:wrap;
}
.tmo-title{display:flex;align-items:center;gap:10px;min-width:0}
.tmo-title-icon{
    width:38px;
    height:38px;
    display:grid;
    place-items:center;
    border-radius:12px;
    background:var(--tmo-primary-soft);
    color:var(--tmo-primary);
    flex:0 0 auto;
}
.tmo-title-icon svg{width:18px;height:18px}
.tmo-title h1{
    margin:0;
    color:var(--tmo-deep);
    font-size:clamp(22px,2.4vw,30px);
    line-height:1.08;
    font-weight:600;
    letter-spacing:-.035em;
}
.tmo-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.tmo-btn{
    min-height:38px;
    border:1px solid var(--ems-border-control);
    border-radius:12px;
    background:var(--tmo-bg);
    color:var(--tmo-deep);
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:7px;
    padding:0 13px;
    font-size:12.5px;
    font-weight:600;
    cursor:pointer;
    text-decoration:none;
    transition:background .18s ease,border-color .18s ease,transform .18s ease,opacity .18s ease,box-shadow .18s ease;
}
.tmo-btn:hover{background:var(--tmo-hover);border-color:var(--ems-border-control-hover);transform:translateY(-1px)}
.tmo-btn.primary{border-color:transparent;background:var(--ems-primary-gradient);color:#fff;box-shadow:var(--ems-shadow-pro)}
.tmo-btn.danger{color:var(--tmo-red);border-color:color-mix(in srgb,var(--tmo-red) 24%,var(--tmo-border));background:color-mix(in srgb,var(--tmo-red) 7%,var(--tmo-bg))}
.tmo-btn.soft{background:var(--tmo-soft)}
.tmo-btn:disabled{opacity:.6;cursor:not-allowed;transform:none;box-shadow:none}
.tmo-btn svg,.tmo-chip svg{width:15px;height:15px}
.tmo-summary{
    display:grid;
    grid-template-columns:repeat(5,minmax(150px,1fr));
    gap:14px;
}
.tmo-summary-card{
    --accent:var(--tmo-primary);
    --accent-bg:var(--tmo-primary-soft);
    display:grid;
    grid-template-columns:auto 1fr;
    gap:12px;
    align-items:center;
    min-height:86px;
    padding:16px;
    border:1px solid color-mix(in srgb,var(--accent) 18%,var(--tmo-border));
    border-radius:var(--tmo-radius-lg);
    background:linear-gradient(145deg,color-mix(in srgb,var(--accent) 8%,var(--tmo-bg)),var(--tmo-bg));
    box-shadow:var(--tmo-shadow);
    cursor:pointer;
    transition:transform .18s ease,border-color .18s ease,background .18s ease,box-shadow .18s ease;
    text-align:left;
}
.tmo-summary-card:hover{transform:translateY(-1px);box-shadow:var(--ems-shadow-card-hover)}
.tmo-summary-card.active{border-color:color-mix(in srgb,var(--accent) 45%,var(--tmo-border));box-shadow:0 0 0 3px color-mix(in srgb,var(--accent) 14%,transparent),var(--tmo-shadow)}
.tmo-summary-card[data-filter="draft"]{--accent:var(--tmo-orange)}
.tmo-summary-card[data-filter="sent"]{--accent:var(--tmo-blue)}
.tmo-summary-card[data-filter="accepted"]{--accent:var(--tmo-green)}
.tmo-summary-card[data-filter="rejected"]{--accent:var(--tmo-red)}
.tmo-summary-card[data-filter=""]{--accent:var(--tmo-purple)}
.tmo-num{
    width:42px;
    height:42px;
    border-radius:13px;
    display:grid;
    place-items:center;
    background:color-mix(in srgb,var(--accent) 14%,var(--tmo-bg));
    color:var(--accent);
    border:1px solid color-mix(in srgb,var(--accent) 18%,var(--tmo-border));
    font-size:17px;
    font-weight:700;
    letter-spacing:-.03em;
}
.tmo-summary-text strong{display:block;color:var(--tmo-deep);font-size:13px;font-weight:650;line-height:1.2}
.tmo-summary-text span{display:block;margin-top:4px;color:var(--tmo-muted);font-size:11.5px;font-weight:500;line-height:1.35}
.tmo-toolbar{
    display:grid;
    grid-template-columns:minmax(220px,1fr) 180px 200px auto;
    gap:10px;
    align-items:center;
    padding:12px;
    border:1px solid var(--tmo-border);
    border-radius:var(--tmo-radius-lg);
    background:var(--tmo-bg);
    box-shadow:var(--tmo-shadow);
}
.tmo-control{
    min-height:40px;
    border:1px solid var(--ems-border-control);
    border-radius:12px;
    background:var(--tmo-control);
    color:var(--tmo-deep);
    display:flex;
    align-items:center;
    gap:8px;
    padding:0 12px;
    min-width:0;
}
.tmo-control:focus-within{background:var(--tmo-bg);border-color:var(--ems-border-focus);box-shadow:var(--tmo-focus)}
.tmo-control input,.tmo-control select,.tmo-control textarea{
    width:100%;
    border:0;
    outline:0;
    background:transparent;
    color:var(--tmo-deep);
    font-size:13px;
    font-weight:500;
    min-width:0;
}
.tmo-control textarea{padding:10px 0;min-height:120px;resize:vertical;line-height:1.55}
.tmo-control svg{width:16px;height:16px;color:var(--tmo-muted);flex:0 0 auto}
.tmo-grid{
    display:grid;
    grid-template-columns:minmax(0,1.2fr) minmax(340px,.8fr);
    gap:16px;
    align-items:start;
}
.tmo-panel{
    background:var(--tmo-bg);
    border:1px solid var(--tmo-border);
    border-radius:var(--tmo-radius-lg);
    box-shadow:var(--tmo-shadow);
    padding:16px;
    min-width:0;
    overflow:hidden;
}
.tmo-panel-head{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:12px}
.tmo-panel-head h2{margin:0;color:var(--tmo-deep);font-size:15px;font-weight:600;letter-spacing:-.02em}
.tmo-list{display:grid;gap:10px}
.tmo-offer-card{
    padding:15px;
    border:1px solid var(--tmo-border);
    border-radius:var(--tmo-radius);
    background:linear-gradient(145deg, var(--tmo-bg), color-mix(in srgb,var(--tmo-primary) 3%, var(--tmo-bg)));
    display:grid;
    gap:11px;
    cursor:pointer;
    transition:background .18s ease,border-color .18s ease,transform .18s ease,box-shadow .18s ease;
}
.tmo-offer-card:hover{background:var(--tmo-soft);border-color:var(--ems-border-control-hover);transform:translateY(-1px)}
.tmo-offer-card.active{border-color:var(--tmo-primary);box-shadow:0 0 0 3px color-mix(in srgb,var(--tmo-primary) 12%,transparent)}
.tmo-card-top{display:flex;align-items:flex-start;justify-content:space-between;gap:12px}
.tmo-avatar{width:40px;height:40px;border-radius:13px;display:grid;place-items:center;background:var(--tmo-primary-soft);color:var(--tmo-primary);font-size:13px;font-weight:700;flex:0 0 auto;text-transform:uppercase}
.tmo-main{display:flex;gap:12px;min-width:0}.tmo-main strong{display:block;color:var(--tmo-deep);font-size:13.5px;font-weight:650;line-height:1.25;word-break:break-word}.tmo-main small{display:block;margin-top:4px;color:var(--tmo-muted);font-size:12px;font-weight:500;line-height:1.35;word-break:break-word}
.tmo-meta{display:flex;flex-wrap:wrap;gap:7px}
.tmo-chip{min-height:24px;padding:4px 8px;border-radius:999px;background:color-mix(in srgb,var(--c,var(--tmo-primary)) 11%,var(--tmo-bg));color:var(--c,var(--tmo-primary));display:inline-flex;align-items:center;gap:5px;font-size:11px;font-weight:600;text-transform:capitalize;line-height:1}
.tmo-chip.green{--c:var(--tmo-green)}.tmo-chip.orange{--c:var(--tmo-orange)}.tmo-chip.red{--c:var(--tmo-red)}.tmo-chip.blue{--c:var(--tmo-blue)}.tmo-chip.purple{--c:var(--tmo-purple)}.tmo-chip.muted{--c:var(--tmo-muted)}
.tmo-money{color:var(--tmo-deep);font-size:18px;font-weight:700;letter-spacing:-.035em;white-space:nowrap}
.tmo-detail{display:grid;gap:12px}
.tmo-empty{min-height:180px;display:grid;place-items:center;text-align:center;border:1px dashed var(--tmo-border);border-radius:var(--tmo-radius-lg);background:var(--tmo-soft);padding:24px;color:var(--tmo-muted);font-size:13px;font-weight:500}
.tmo-facts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}.tmo-fact{padding:11px;border:1px solid var(--tmo-border);border-radius:12px;background:var(--tmo-soft)}.tmo-fact span{display:block;color:var(--tmo-muted);font-size:11px;font-weight:600}.tmo-fact strong{display:block;margin-top:4px;color:var(--tmo-deep);font-size:13px;font-weight:650;word-break:break-word}
.tmo-letter-wrap{display:grid;gap:9px}.tmo-letter-actions{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap}.tmo-letter-actions strong{font-size:13px;font-weight:650;color:var(--tmo-deep)}
.tmo-letter-box{border:1px solid var(--tmo-border);border-radius:var(--tmo-radius);background:var(--tmo-soft);padding:14px;max-height:380px;overflow:auto;color:var(--tmo-text)}
.tmo-letter-box h1,.tmo-letter-box h2,.tmo-letter-box h3{font-weight:650;color:var(--tmo-deep);margin:0 0 10px}.tmo-letter-box p{margin:0 0 9px;line-height:1.6;font-size:13px}
.tmo-letter-status{display:grid;gap:10px;padding:14px;border:1px dashed var(--tmo-border);border-radius:var(--tmo-radius);background:linear-gradient(145deg,var(--tmo-soft),color-mix(in srgb,var(--tmo-blue) 4%,var(--tmo-bg)))}
.tmo-letter-status strong{color:var(--tmo-deep);font-size:13px;font-weight:650}.tmo-letter-status span{color:var(--tmo-muted);font-size:12px;font-weight:500;line-height:1.5}
.tmo-preview-card{width:min(980px,100%);max-height:min(94vh,900px);overflow:hidden;display:flex;flex-direction:column;border:1px solid var(--tmo-border);border-radius:18px;background:var(--tmo-soft);box-shadow:var(--ems-shadow-card-hover)}
.tmo-preview-shell{padding:18px;overflow:auto}.tmo-preview-paper{width:min(760px,100%);min-height:760px;margin:0 auto;padding:42px 44px;border:1px solid var(--tmo-border);border-radius:14px;background:var(--tmo-bg);color:var(--tmo-text);box-shadow:var(--tmo-shadow)}
.tmo-preview-paper h1,.tmo-preview-paper h2,.tmo-preview-paper h3{font-weight:650;color:var(--tmo-deep);margin:0 0 12px}.tmo-preview-paper p{margin:0 0 12px;line-height:1.7;font-size:14px}
.tmo-modal{position:fixed;inset:0;z-index:2500;display:none;align-items:center;justify-content:center;padding:18px;background:var(--ems-backdrop-bg);backdrop-filter:blur(4px)}
.tmo-modal.open{display:flex}.tmo-modal-card{width:min(980px,100%);max-height:min(92vh,860px);overflow:auto;border:1px solid var(--tmo-border);border-radius:18px;background:var(--tmo-bg);box-shadow:var(--ems-shadow-card-hover)}
.tmo-modal-card.wide{width:min(1120px,100%)}
.tmo-modal-head{position:sticky;top:0;z-index:1;display:flex;align-items:center;justify-content:space-between;gap:12px;padding:18px 18px 14px;border-bottom:1px solid var(--tmo-border);background:var(--tmo-bg)}
.tmo-modal-head h3{margin:0;color:var(--tmo-deep);font-size:18px;font-weight:650;letter-spacing:-.025em}
.tmo-form{display:grid;gap:16px;padding:18px}.tmo-section{display:grid;gap:10px}.tmo-section-title{display:flex;align-items:center;gap:8px;color:var(--tmo-deep);font-size:13px;font-weight:650}.tmo-section-title:before{content:"";width:8px;height:8px;border-radius:999px;background:var(--tmo-primary)}
.tmo-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.tmo-field{display:grid;gap:6px}.tmo-field label{color:var(--tmo-muted);font-size:12px;font-weight:600}.tmo-field.full{grid-column:1/-1}
.tmo-editor-grid{display:grid;grid-template-columns:minmax(0,1.1fr) minmax(300px,.9fr);gap:14px;align-items:start}
.tmo-template-help{display:grid;gap:12px}.tmo-help-card{padding:13px;border:1px solid var(--tmo-border);border-radius:14px;background:var(--tmo-soft)}.tmo-help-card strong{display:block;color:var(--tmo-deep);font-size:13px;font-weight:650;margin-bottom:8px}.tmo-help-card p{margin:0;color:var(--tmo-muted);font-size:12px;line-height:1.55}
.tmo-token-grid{display:flex;flex-wrap:wrap;gap:7px}.tmo-token{border:1px solid var(--ems-border-control);background:var(--tmo-bg);color:var(--tmo-deep);border-radius:999px;min-height:28px;padding:0 9px;font-size:11.5px;font-weight:600;cursor:pointer}.tmo-token:hover{background:var(--tmo-hover);color:var(--tmo-primary)}
.tmo-template-preview{min-height:260px;max-height:420px;overflow:auto;padding:14px;border:1px solid var(--tmo-border);border-radius:14px;background:var(--tmo-bg);color:var(--tmo-text)}.tmo-template-preview p{font-size:13px;line-height:1.6;margin:0 0 9px}.tmo-template-preview h1,.tmo-template-preview h2,.tmo-template-preview h3{font-weight:650;margin:0 0 10px;color:var(--tmo-deep)}
.tmo-modal-foot{position:sticky;bottom:0;display:flex;align-items:center;justify-content:flex-end;gap:8px;padding:14px 18px;border-top:1px solid var(--tmo-border);background:var(--tmo-bg)}
.tmo-toast{position:fixed;right:22px;bottom:22px;z-index:3200;display:none;max-width:360px;padding:12px 14px;border-radius:12px;background:var(--tmo-deep);color:var(--tmo-bg);font-size:12px;font-weight:600;box-shadow:var(--ems-shadow-card-hover)}.tmo-toast.open{display:block}
.tmo-awaiting{border-color:color-mix(in srgb,var(--tmo-orange) 22%,var(--tmo-border));background:linear-gradient(135deg,color-mix(in srgb,var(--tmo-orange) 6%,var(--tmo-bg)),var(--tmo-bg))}
.tmo-await-item{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 14px;border:1px dashed color-mix(in srgb,var(--tmo-orange) 28%,var(--tmo-border));border-radius:var(--tmo-radius);background:var(--tmo-soft)}
.tmo-await-copy{min-width:0}.tmo-await-copy strong{display:block;color:var(--tmo-deep);font-size:13.5px;font-weight:600}.tmo-await-copy small{display:block;margin-top:4px;color:var(--tmo-muted);font-size:12px}
.tmo-hidden{display:none!important}
@media(max-width:1180px){.tmo-summary{grid-template-columns:repeat(3,minmax(0,1fr))}.tmo-grid{grid-template-columns:1fr}.tmo-toolbar{grid-template-columns:1fr 1fr}.tmo-editor-grid{grid-template-columns:1fr}}
@media(max-width:720px){.tmo-summary{grid-template-columns:1fr}.tmo-toolbar{grid-template-columns:1fr}.tmo-form-grid,.tmo-facts{grid-template-columns:1fr}.tmo-card-top,.tmo-head,.tmo-modal-foot{align-items:stretch;flex-direction:column}.tmo-actions,.tmo-letter-actions{width:100%}.tmo-actions .tmo-btn,.tmo-letter-actions .tmo-btn,.tmo-modal-foot .tmo-btn{width:100%}.tmo-money{white-space:normal}.tmo-modal{padding:10px}.tmo-modal-card{border-radius:16px}}
@media print{body *{visibility:hidden!important}.tmo-print-root,.tmo-print-root *{visibility:visible!important}.tmo-print-root{position:absolute!important;left:0!important;top:0!important;width:100%!important;padding:30px!important;background:#fff!important;color:#111!important}}
</style>

<nav class="tmo-topnav" aria-label="Talent Management sections">
    <a href="#talent-overview"><i data-lucide="layout-dashboard"></i> Overview</a>
    <a href="#talent-hiring-requests"><i data-lucide="clipboard-list"></i> Hiring</a>
    <a href="#talent-job-openings"><i data-lucide="briefcase-business"></i> Jobs</a>
    <a href="#talent-candidates"><i data-lucide="users"></i> Candidates</a>
    <a href="#talent-interviews"><i data-lucide="calendar-days"></i> Interviews</a>
    <a href="#talent-offers" class="active"><i data-lucide="file-signature"></i> Offers</a>
    <a href="#talent-onboarding"><i data-lucide="list-checks"></i> Onboarding</a>
    <a href="#talent-public-forms"><i data-lucide="file-input"></i> Public Forms</a>
    <a href="#talent-exit-management"><i data-lucide="door-open"></i> Exit</a>
</nav>

<header class="tmo-head">
    <div class="tmo-title">
        <span class="tmo-title-icon"><i data-lucide="file-signature"></i></span>
        <h1>Talent Offers</h1>
    </div>
    <div class="tmo-actions">
        <button class="tmo-btn soft" type="button" data-template-open><i data-lucide="scroll-text"></i> Letter Templates</button>
        <button class="tmo-btn primary" type="button" data-create-open><i data-lucide="plus"></i> Create Offer</button>
        <button class="tmo-btn" type="button" data-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
    </div>
</header>

<div class="tmo-summary" data-summary></div>

<div class="tmo-toolbar">
    <label class="tmo-control"><i data-lucide="search"></i><input type="search" data-search placeholder="Search candidate, job or email"></label>
    <label class="tmo-control"><select data-status-filter><option value="">All statuses</option><option value="draft">Draft</option><option value="sent">Sent</option><option value="accepted">Accepted</option><option value="rejected">Rejected</option><option value="expired">Expired</option><option value="cancelled">Cancelled</option></select></label>
    <label class="tmo-control"><select data-template-filter><option value="">All templates</option></select></label>
    <button class="tmo-btn" type="button" data-clear-filters><i data-lucide="x"></i> Clear</button>
</div>

<section class="tmo-panel tmo-awaiting tmo-hidden" data-awaiting-panel>
    <div class="tmo-panel-head"><h2>Awaiting offer creation</h2><span class="tmo-chip orange" data-awaiting-count>0 candidates</span></div>
    <p style="margin:0 0 12px;color:var(--tmo-muted);font-size:12.5px;font-weight:500;">These candidates are marked selected/offered but do not have an offer record yet. Use Create Offer to add them to the workspace below.</p>
    <div class="tmo-list" data-awaiting-list></div>
</section>

<div class="tmo-grid">
    <section class="tmo-panel">
        <div class="tmo-panel-head"><h2>Offer Workspace</h2><span class="tmo-chip muted" data-count>0 records</span></div>
        <div class="tmo-list" data-list></div>
    </section>
    <aside class="tmo-panel tmo-detail" data-detail></aside>
</div>

<div class="tmo-toast" data-toast></div>

<div class="tmo-modal" data-offer-modal aria-hidden="true">
    <div class="tmo-modal-card">
        <div class="tmo-modal-head"><h3 data-offer-title>Create Offer</h3><button class="tmo-btn" type="button" data-offer-close><i data-lucide="x"></i></button></div>
        <div class="tmo-form" data-offer-form>
            <input type="hidden" name="id">
            <section class="tmo-section">
                <div class="tmo-section-title">Candidate and role</div>
                <div class="tmo-form-grid">
                    <div class="tmo-field"><label>Candidate</label><label class="tmo-control"><select name="candidate_id" data-candidate-select></select></label></div>
                    <div class="tmo-field"><label>Job Opening</label><label class="tmo-control"><select name="job_id" data-job-select></select></label></div>
                    <div class="tmo-field"><label>Branch</label><label class="tmo-control"><select name="offered_branch_id" data-branch-select></select></label></div>
                    <div class="tmo-field"><label>Department</label><label class="tmo-control"><select name="offered_department_id" data-department-select></select></label></div>
                    <div class="tmo-field"><label>Designation</label><label class="tmo-control"><select name="offered_designation_id" data-designation-select></select></label></div>
                    <div class="tmo-field"><label>Letter Template</label><label class="tmo-control"><select name="offer_template_id" data-template-select></select></label></div>
                </div>
            </section>
            <section class="tmo-section">
                <div class="tmo-section-title">Offer details</div>
                <div class="tmo-form-grid">
                    <div class="tmo-field"><label>Offered CTC</label><label class="tmo-control"><input type="number" name="offered_ctc" min="0" step="0.01" placeholder="600000"></label></div>
                    <div class="tmo-field"><label>Joining Date</label><label class="tmo-control"><input type="date" name="joining_date"></label></div>
                    <div class="tmo-field"><label>Employment Type</label><label class="tmo-control"><select name="employment_type"><option value="full_time">Full Time</option><option value="part_time">Part Time</option><option value="contract">Contract</option><option value="intern">Intern</option><option value="consultant">Consultant</option></select></label></div>
                    <div class="tmo-field"><label>Initial Stage</label><label class="tmo-control"><select name="initial_employment_stage"><option value="probation">Probation</option><option value="intern">Intern</option><option value="trainee">Trainee</option><option value="confirmed">Confirmed</option><option value="contract_active">Contract Active</option></select></label></div>
                    <div class="tmo-field"><label>Probation Months</label><label class="tmo-control"><input type="number" name="probation_months" min="0" step="1"></label></div>
                    <div class="tmo-field"><label>Contract Months</label><label class="tmo-control"><input type="number" name="contract_months" min="0" step="1"></label></div>
                    <div class="tmo-field full"><label>Notes</label><label class="tmo-control"><textarea name="notes" placeholder="Internal notes for this offer"></textarea></label></div>
                </div>
            </section>
        </div>
        <div class="tmo-modal-foot"><button class="tmo-btn" type="button" data-offer-close>Cancel</button><button class="tmo-btn primary" type="button" data-offer-save>Save Offer</button></div>
    </div>
</div>

<div class="tmo-modal" data-template-modal aria-hidden="true">
    <div class="tmo-modal-card wide">
        <div class="tmo-modal-head"><h3>Offer Letter Template</h3><button class="tmo-btn" type="button" data-template-close><i data-lucide="x"></i></button></div>
        <div class="tmo-form" data-template-form>
            <section class="tmo-section">
                <div class="tmo-section-title">Template basics</div>
                <div class="tmo-form-grid">
                    <div class="tmo-field"><label>Template Name</label><label class="tmo-control"><input name="template_name" placeholder="Full-Time Offer Letter"></label></div>
                    <div class="tmo-field"><label>Template Type</label><label class="tmo-control"><select name="template_type"><option value="general">General</option><option value="full_time">Full Time</option><option value="intern">Intern</option><option value="contract">Contract</option><option value="probation">Probation</option><option value="consultant">Consultant</option></select></label></div>
                </div>
            </section>
            <section class="tmo-editor-grid">
                <div class="tmo-section">
                    <div class="tmo-section-title">Letter editor</div>
                    <div class="tmo-field full"><label>Template HTML / letter content</label><label class="tmo-control"><textarea name="template_html" data-template-html></textarea></label></div>
                    <div class="tmo-actions"><button class="tmo-btn" type="button" data-load-default-template><i data-lucide="wand-sparkles"></i> Use Starter Template</button><button class="tmo-btn" type="button" data-template-preview-btn><i data-lucide="eye"></i> Preview</button></div>
                </div>
                <aside class="tmo-template-help">
                    <div class="tmo-help-card">
                        <strong>Insert placeholders</strong>
                        <div class="tmo-token-grid" data-token-grid></div>
                    </div>
                    <div class="tmo-help-card"><strong>Writing tip</strong><p>Write the letter normally and click placeholders where dynamic values should appear. The system replaces them when you generate an offer letter.</p></div>
                    <div class="tmo-template-preview" data-template-preview></div>
                </aside>
            </section>
        </div>
        <div class="tmo-modal-foot"><button class="tmo-btn" type="button" data-template-close>Cancel</button><button class="tmo-btn primary" type="button" data-template-save>Save Template</button></div>
    </div>
</div>
<div class="tmo-modal" data-preview-modal aria-hidden="true">
    <div class="tmo-preview-card">
        <div class="tmo-modal-head">
            <h3>Offer Letter Preview</h3>
            <div class="tmo-actions">
                <button class="tmo-btn" type="button" data-preview-export><i data-lucide="download"></i> Export .doc</button>
                <button class="tmo-btn" type="button" data-preview-print><i data-lucide="printer"></i> Print / PDF</button>
                <button class="tmo-btn" type="button" data-preview-close><i data-lucide="x"></i></button>
            </div>
        </div>
        <div class="tmo-preview-shell"><article class="tmo-preview-paper" data-preview-paper></article></div>
    </div>
</div>

<script>
(function(){
    'use strict';
    var root=document.querySelector('[data-tmo-root]'); if(!root)return;
    var endpoints={list:root.dataset.endpoint,create:root.dataset.createEndpoint,update:root.dataset.updateEndpoint,status:root.dataset.statusEndpoint,letter:root.dataset.letterEndpoint,onboarding:root.dataset.onboardingEndpoint,template:root.dataset.templateEndpoint};
    var state={rows:[],awaiting:[],templates:[],jobs:[],candidates:[],lookups:{},filter:'',q:'',template:'',selectedId:0};
    var els={summary:root.querySelector('[data-summary]'),list:root.querySelector('[data-list]'),detail:root.querySelector('[data-detail]'),count:root.querySelector('[data-count]'),search:root.querySelector('[data-search]'),status:root.querySelector('[data-status-filter]'),templateFilter:root.querySelector('[data-template-filter]'),awaitingPanel:root.querySelector('[data-awaiting-panel]'),awaitingList:root.querySelector('[data-awaiting-list]'),awaitingCount:root.querySelector('[data-awaiting-count]'),offerModal:root.querySelector('[data-offer-modal]'),offerForm:root.querySelector('[data-offer-form]'),offerTitle:root.querySelector('[data-offer-title]'),templateModal:root.querySelector('[data-template-modal]'),templateForm:root.querySelector('[data-template-form]'),templatePreview:root.querySelector('[data-template-preview]'),templateHtml:root.querySelector('[data-template-html]'),tokenGrid:root.querySelector('[data-token-grid]'),previewModal:root.querySelector('[data-preview-modal]'),previewPaper:root.querySelector('[data-preview-paper]'),toast:root.querySelector('[data-toast]')};
    var tokens=['candidate_name','job_title','department_name','designation_name','joining_date','offered_ctc','employment_type','probation_months','company_name','company_address','hr_name','today'];
    var sampleValues={candidate_name:'Ravi Kumar',job_title:'Software Developer',department_name:'Engineering',designation_name:'Developer',joining_date:'15 Jun 2026',offered_ctc:'₹6,00,000',employment_type:'Full Time',probation_months:'3',company_name:'Your Company',company_address:'Company Address',hr_name:'HR Manager',today:new Date().toLocaleDateString()};
    function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]})}
    function n(v){var x=parseInt(v,10);return isNaN(x)?0:x}
    function money(v){var x=parseFloat(v||0);if(!x)return '₹0';return '₹'+x.toLocaleString('en-IN',{maximumFractionDigits:0})}
    function label(v){return String(v||'').replace(/_/g,' ').replace(/\b\w/g,function(m){return m.toUpperCase()})}
    function initials(name){return String(name||'?').split(/\s+/).filter(Boolean).slice(0,2).map(function(p){return p.charAt(0)}).join('')||'?'}
    function toast(msg,type){els.toast.textContent=msg;els.toast.classList.add('open');els.toast.style.background=type==='error'?'var(--ems-red)':'var(--ems-text-deep)';clearTimeout(root._toast);root._toast=setTimeout(function(){els.toast.classList.remove('open')},2600)}
    function request(url,data){return fetch(url,{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},body:JSON.stringify(data||{})}).then(function(res){return res.json().catch(function(){return {success:false,message:'Invalid server response'}}).then(function(json){if(!res.ok||json.success===false)throw new Error(json.message||'Request failed');return json})})}
    function fetchJson(url){return fetch(url,{headers:{'X-Requested-With':'XMLHttpRequest'}}).then(function(res){return res.json().then(function(j){if(!res.ok||j.success===false)throw new Error(j.message||'Load failed');return j})})}
    function readBox(box,names){var data={};names.forEach(function(name){var el=box.querySelector('[name="'+name+'"]');data[name]=el?el.value.trim():''});return data}
    function optionRows(rows,empty,labelText){var html='<option value="'+esc(empty)+'">'+esc(labelText)+'</option>';(rows||[]).forEach(function(r){html+='<option value="'+esc(r.id)+'">'+esc(r.name||r.display_name||r.job_title||r.template_name||r.department_name||r.designation_name||r.branch_name||('Item #'+r.id))+'</option>'});return html}
    function chip(status){var cls='muted';if(status==='accepted')cls='green';else if(status==='sent')cls='blue';else if(status==='draft')cls='orange';else if(['rejected','expired','cancelled'].indexOf(status)>=0)cls='red';return '<span class="tmo-chip '+cls+'">'+esc(label(status||'draft'))+'</span>'}
    function starterTemplate(){return '<h2>Offer Letter</h2>\n<p>Date: {{today}}</p>\n<p>Dear {{candidate_name}},</p>\n<p>We are pleased to offer you the position of <strong>{{job_title}}</strong> at <strong>{{company_name}}</strong>.</p>\n<p>Your joining date will be <strong>{{joining_date}}</strong> and your annual CTC will be <strong>{{offered_ctc}}</strong>.</p>\n<p>You will be under a probation period of <strong>{{probation_months}}</strong> months.</p>\n<p>Regards,<br>{{hr_name}}<br>{{company_name}}</p>'}
    function renderTokens(){els.tokenGrid.innerHTML=tokens.map(function(t){return '<button type="button" class="tmo-token" data-token="{{'+t+'}}">{{'+t+'}}</button>'}).join('')}
    function insertAtCursor(textarea,text){textarea.focus();var start=textarea.selectionStart||0,end=textarea.selectionEnd||0;var value=textarea.value;textarea.value=value.slice(0,start)+text+value.slice(end);textarea.selectionStart=textarea.selectionEnd=start+text.length;renderTemplatePreview()}
    function renderTemplatePreview(){var html=els.templateHtml.value||'';tokens.forEach(function(t){html=html.split('{{'+t+'}}').join(esc(sampleValues[t]||''))});els.templatePreview.innerHTML=html||'<p>Preview will appear here.</p>'}
    function load(){var url=endpoints.list+'?status='+encodeURIComponent(state.filter)+'&q='+encodeURIComponent(state.q);return fetchJson(url).then(function(payload){var data=payload.data||{};state.rows=data.rows||[];state.awaiting=data.awaiting_offer||[];state.templates=data.templates||[];state.jobs=data.jobs||[];state.candidates=data.candidates||[];state.lookups=data.lookups||{};fillSelects();if(!state.selectedId&&state.rows.length)state.selectedId=n(state.rows[0].id);render();consumePendingCreateOffer();}).catch(function(e){toast(e.message,'error')})}
    function awaitingCandidate(id){id=n(id);if(!id)return null;var rows=state.awaiting||[];for(var i=0;i<rows.length;i++){if(n(rows[i].id)===id)return rows[i];}return null}
    function candidateJobId(candidateId){var row=awaitingCandidate(candidateId);if(row&&row.job_id)return String(row.job_id);var pool=(state.lookups.offer_candidates&&state.lookups.offer_candidates.length)?state.lookups.offer_candidates:state.candidates;for(var i=0;i<(pool||[]).length;i++){if(n(pool[i].id)===n(candidateId))return String(pool[i].job_id||'');}return ''}
    function openOfferForCandidate(candidateId){var row=awaitingCandidate(candidateId);openOffer(null);var f=els.offerForm;if(!f)return;f.candidate_id.value=String(candidateId||'');f.job_id.value=row?(row.job_id||candidateJobId(candidateId)):candidateJobId(candidateId);if(row&&row.expected_ctc&&!f.offered_ctc.value)f.offered_ctc.value=row.expected_ctc}
    function consumePendingCreateOffer(){var pending='';try{pending=sessionStorage.getItem('hrms_talent_create_offer_candidate')||'';}catch(e){pending='';}if(!pending)return;try{sessionStorage.removeItem('hrms_talent_create_offer_candidate');}catch(e2){}openOfferForCandidate(pending)}
    function renderAwaiting(){var rows=state.awaiting||[];if(!rows.length){if(els.awaitingPanel)els.awaitingPanel.classList.add('tmo-hidden');return;}if(els.awaitingPanel)els.awaitingPanel.classList.remove('tmo-hidden');if(els.awaitingCount)els.awaitingCount.textContent=rows.length+(rows.length===1?' candidate':' candidates');if(!els.awaitingList)return;els.awaitingList.innerHTML=rows.map(function(r){var note=r.candidate_status==='offered'?'Marked offered, but no offer record yet':'Selected and ready for offer creation';return '<article class="tmo-await-item"><div class="tmo-await-copy"><strong>'+esc(r.candidate_name||r.display_name||'Candidate')+'</strong><small>'+esc(r.job_title||'No job linked')+(r.email?' · '+esc(r.email):'')+' · '+esc(note)+'</small></div><button type="button" class="tmo-btn primary" data-awaiting-create="'+esc(r.id)+'">Create Offer</button></article>';}).join('')}
    function fillSelects(){
        if(els.templateFilter)els.templateFilter.innerHTML=optionRows(state.templates,'','All templates');
        var tpl=optionRows(state.templates,'','Use default template'); root.querySelector('[data-template-select]').innerHTML=tpl;
        root.querySelector('[data-candidate-select]').innerHTML=optionRows((state.lookups.offer_candidates && state.lookups.offer_candidates.length) ? state.lookups.offer_candidates : state.candidates,'','Select candidate');
        root.querySelector('[data-job-select]').innerHTML=optionRows(state.jobs,'','Select job opening');
        root.querySelector('[data-branch-select]').innerHTML=optionRows((state.lookups.branches||[]),'','Select branch');
        root.querySelector('[data-department-select]').innerHTML=optionRows((state.lookups.departments||[]),'','Select department');
        root.querySelector('[data-designation-select]').innerHTML=optionRows((state.lookups.designations||[]),'','Select designation');
    }
    function filtered(){return state.rows.filter(function(r){if(state.template&&String(r.offer_template_id||'')!==String(state.template))return false;return true})}
    function renderSummary(){var rows=state.rows;var data=[['',rows.length,'All Offers','Complete offer register'],['draft',rows.filter(function(r){return r.offer_status==='draft'}).length,'Draft','Preparation pending'],['sent',rows.filter(function(r){return r.offer_status==='sent'}).length,'Sent','Waiting for response'],['accepted',rows.filter(function(r){return r.offer_status==='accepted'}).length,'Accepted','Ready for onboarding'],['rejected',rows.filter(function(r){return ['rejected','expired','cancelled'].indexOf(r.offer_status)>=0}).length,'Closed','Rejected or cancelled']];els.summary.innerHTML=data.map(function(c){return '<button class="tmo-summary-card '+(state.filter===c[0]?'active':'')+'" type="button" data-summary-filter="'+esc(c[0])+'"><span class="tmo-num">'+c[1]+'</span><span class="tmo-summary-text"><strong>'+esc(c[2])+'</strong><span>'+esc(c[3])+'</span></span></button>'}).join('')}
    function renderList(){var rows=filtered();els.count.textContent=rows.length+' records';if(!rows.length){els.list.innerHTML='<div class="tmo-empty">No offers found for the selected filter.</div>';return}els.list.innerHTML=rows.map(function(r){return '<article class="tmo-offer-card '+(state.selectedId===n(r.id)?'active':'')+'" data-offer-id="'+n(r.id)+'"><div class="tmo-card-top"><div class="tmo-main"><span class="tmo-avatar">'+esc(initials(r.candidate_name))+'</span><span><strong>'+esc(r.candidate_name||'Candidate')+'</strong><small>'+esc(r.job_title||'Job opening')+' · '+esc(r.candidate_email||'No email')+'</small></span></div><div class="tmo-money">'+esc(money(r.offered_ctc))+'</div></div><div class="tmo-meta">'+chip(r.offer_status)+'<span class="tmo-chip muted">Joining '+esc(r.joining_date||'not set')+'</span><span class="tmo-chip muted">'+esc(label(r.employment_type||''))+'</span>'+(r.template_name?'<span class="tmo-chip purple">'+esc(r.template_name)+'</span>':'')+'</div></article>'}).join('')}
    function renderDetail(){var r=state.rows.find(function(x){return n(x.id)===state.selectedId}); if(!r){els.detail.innerHTML='<div class="tmo-empty">Select an offer to view details, preview letter, and export documents.</div>';return}var actions=[];actions.push('<button class="tmo-btn" data-edit-offer="'+n(r.id)+'"><i data-lucide="pencil"></i> Edit</button>');actions.push('<button class="tmo-btn" data-generate-letter="'+n(r.id)+'"><i data-lucide="file-text"></i> Generate Letter</button>');actions.push('<button class="tmo-btn" data-preview-letter="'+n(r.id)+'"><i data-lucide="eye"></i> Preview Letter</button>');if(r.offer_status==='draft')actions.push('<button class="tmo-btn primary" data-status="sent" data-id="'+n(r.id)+'">Mark Sent</button>');if(r.offer_status==='sent'||r.offer_status==='draft')actions.push('<button class="tmo-btn primary" data-status="accepted" data-id="'+n(r.id)+'">Accepted</button><button class="tmo-btn danger" data-status="rejected" data-id="'+n(r.id)+'">Rejected</button>');if(r.offer_status==='accepted')actions.push('<button class="tmo-btn primary" data-start-onboarding="'+n(r.id)+'"><i data-lucide="list-checks"></i> Start Onboarding</button>');if(['draft','sent'].indexOf(r.offer_status)>=0)actions.push('<button class="tmo-btn" data-status="cancelled" data-id="'+n(r.id)+'">Cancel</button>');var letterState=r.offer_letter_html?'Letter generated '+esc(r.offer_letter_generated_at||''):'No generated letter yet. Generate once, then preview/export from the popup.';els.detail.innerHTML='<div class="tmo-card-top"><div class="tmo-main"><span class="tmo-avatar">'+esc(initials(r.candidate_name))+'</span><span><strong>'+esc(r.candidate_name||'Candidate')+'</strong><small>'+esc(r.job_title||'Job opening')+'</small></span></div>'+chip(r.offer_status)+'</div><div class="tmo-facts"><div class="tmo-fact"><span>CTC</span><strong>'+esc(money(r.offered_ctc))+'</strong></div><div class="tmo-fact"><span>Joining Date</span><strong>'+esc(r.joining_date||'—')+'</strong></div><div class="tmo-fact"><span>Department</span><strong>'+esc(r.department_name||'—')+'</strong></div><div class="tmo-fact"><span>Template</span><strong>'+esc(r.template_name||'Default')+'</strong></div></div><div class="tmo-letter-status"><strong>Offer letter</strong><span>'+letterState+'</span><div class="tmo-actions"><button class="tmo-btn" data-preview-letter="'+n(r.id)+'"><i data-lucide="eye"></i> Preview Letter</button><button class="tmo-btn" data-export-doc="'+n(r.id)+'"><i data-lucide="download"></i> Export .doc</button><button class="tmo-btn" data-print-letter="'+n(r.id)+'"><i data-lucide="printer"></i> Print / PDF</button></div></div><div class="tmo-meta">'+actions.join('')+'</div>'; if(window.lucide)window.lucide.createIcons()}
    function render(){renderSummary();renderAwaiting();renderList();renderDetail();if(window.lucide)window.lucide.createIcons()}
    function openOffer(row){var f=els.offerForm;f.dataset.id=row?n(row.id):'';els.offerTitle.textContent=row?'Edit Offer':'Create Offer';['id','candidate_id','job_id','offered_branch_id','offered_department_id','offered_designation_id','offer_template_id','offered_ctc','joining_date','employment_type','initial_employment_stage','probation_months','contract_months','notes'].forEach(function(name){var el=f.querySelector('[name="'+name+'"]');if(el)el.value=row?(row[name]||''):''});els.offerModal.classList.add('open');els.offerModal.setAttribute('aria-hidden','false')}
    function closeOffer(){if(document.activeElement&&els.offerModal.contains(document.activeElement))document.activeElement.blur();els.offerModal.classList.remove('open');els.offerModal.setAttribute('aria-hidden','true')}
    function openTemplate(){els.templateForm.querySelector('[name="template_html"]').value=starterTemplate();renderTemplatePreview();els.templateModal.classList.add('open');els.templateModal.setAttribute('aria-hidden','false')}
    function closeTemplate(){if(document.activeElement&&els.templateModal.contains(document.activeElement))document.activeElement.blur();els.templateModal.classList.remove('open');els.templateModal.setAttribute('aria-hidden','true')}
    function saveOffer(){var names=['id','candidate_id','job_id','offered_branch_id','offered_department_id','offered_designation_id','offer_template_id','offered_ctc','joining_date','employment_type','initial_employment_stage','probation_months','contract_months','notes'];var data=readBox(els.offerForm,names);var url=data.id?endpoints.update:endpoints.create;request(url,data).then(function(){closeOffer();toast('Offer saved.');load()}).catch(function(e){toast(e.message,'error')})}
    function saveTemplate(){var data=readBox(els.templateForm,['template_name','template_type','template_html']);request(endpoints.template,data).then(function(){closeTemplate();toast('Template saved.');load()}).catch(function(e){toast(e.message,'error')})}
    function status(id,offerStatus){request(endpoints.status,{id:id,offer_id:id,status:offerStatus}).then(function(){toast('Offer updated.');load()}).catch(function(e){toast(e.message,'error')})}
    function generate(id,openAfter){request(endpoints.letter,{id:id,offer_id:id}).then(function(){toast('Letter generated.');return load().then(function(){state.selectedId=id;render();if(openAfter)openPreview(id)})}).catch(function(e){toast(e.message,'error')})}
    function onboarding(id){request(endpoints.onboarding,{id:id,offer_id:id}).then(function(){toast('Onboarding started.');location.hash='talent-onboarding'}).catch(function(e){toast(e.message,'error')})}
    function dmsDocId(r){return n(r&&r.offer_letter_document_id)}
    function dmsPreviewUrl(r){var id=dmsDocId(r);if(!id)return '';return (window.DMS_V1_API_BASE_URL||(window.location.origin+'/index.php/api/v1/dms')).replace(/\/$/,'')+'/documents/'+id+'/preview'}
    function dmsDownloadUrl(r){var id=dmsDocId(r);if(!id)return '';return (window.DMS_V1_API_BASE_URL||(window.location.origin+'/index.php/api/v1/dms')).replace(/\/$/,'')+'/documents/'+id+'/download'}
    function openPreview(id){var r=state.rows.find(function(x){return n(x.id)===n(id)});if(!r){toast('Offer not found.','error');return}var dmsUrl=dmsPreviewUrl(r);if(dmsUrl){els.previewModal.dataset.offerId=String(id);els.previewPaper.innerHTML='<iframe title="Offer Letter" src="'+dmsUrl+'" style="width:100%;min-height:720px;border:0;background:#fff"></iframe>';els.previewModal.classList.add('open');els.previewModal.setAttribute('aria-hidden','false');if(window.lucide)window.lucide.createIcons();return}if(!r.offer_letter_html){generate(id,true);return}els.previewModal.dataset.offerId=String(id);els.previewPaper.innerHTML=r.offer_letter_html;els.previewModal.classList.add('open');els.previewModal.setAttribute('aria-hidden','false');if(window.lucide)window.lucide.createIcons()}
    function closePreview(){if(document.activeElement&&els.previewModal.contains(document.activeElement))document.activeElement.blur();els.previewModal.classList.remove('open');els.previewModal.setAttribute('aria-hidden','true');els.previewModal.dataset.offerId=''}
    function exportDoc(id){var r=state.rows.find(function(x){return n(x.id)===n(id)});if(!r){toast('Offer not found.','error');return}var dl=dmsDownloadUrl(r);if(dl){window.open(dl,'_blank');return}if(!r.offer_letter_html){toast('Generate the offer letter before export.','error');return}var html='<!doctype html><html><head><meta charset="utf-8"><title>Offer Letter</title></head><body>'+r.offer_letter_html+'</body></html>';var blob=new Blob([html],{type:'application/msword'});var a=document.createElement('a');a.href=URL.createObjectURL(blob);a.download='offer-letter-'+(r.candidate_name||'candidate').replace(/[^a-z0-9]+/gi,'-').toLowerCase()+'.doc';document.body.appendChild(a);a.click();setTimeout(function(){URL.revokeObjectURL(a.href);a.remove()},0)}
    function printLetter(id){var r=state.rows.find(function(x){return n(x.id)===n(id)});if(!r||!r.offer_letter_html){toast('Generate the offer letter before printing.','error');return}var old=document.querySelector('.tmo-print-root');if(old)old.remove();var div=document.createElement('div');div.className='tmo-print-root';div.innerHTML=r.offer_letter_html;document.body.appendChild(div);setTimeout(function(){window.print();setTimeout(function(){div.remove()},500)},50)}
    root.addEventListener('click',function(e){var t=e.target.closest('[data-summary-filter],[data-offer-id],[data-create-open],[data-awaiting-create],[data-refresh],[data-offer-close],[data-offer-save],[data-edit-offer],[data-status],[data-generate-letter],[data-start-onboarding],[data-template-open],[data-template-close],[data-template-save],[data-clear-filters],[data-token],[data-load-default-template],[data-template-preview-btn],[data-export-doc],[data-print-letter],[data-preview-letter],[data-preview-close],[data-preview-export],[data-preview-print]');if(!t)return;if(t.dataset.summaryFilter!==undefined){state.filter=t.dataset.summaryFilter;els.status.value=state.filter;load();return}if(t.dataset.offerId){state.selectedId=n(t.dataset.offerId);render();return}if(t.dataset.awaitingCreate){openOfferForCandidate(t.dataset.awaitingCreate);return}if(t.dataset.createOpen!==undefined){openOffer(null);return}if(t.dataset.refresh!==undefined){load();return}if(t.dataset.offerClose!==undefined){closeOffer();return}if(t.dataset.offerSave!==undefined){saveOffer();return}if(t.dataset.editOffer){var row=state.rows.find(function(r){return n(r.id)===n(t.dataset.editOffer)});openOffer(row);return}if(t.dataset.status){status(n(t.dataset.id),t.dataset.status);return}if(t.dataset.generateLetter){generate(n(t.dataset.generateLetter));return}if(t.dataset.startOnboarding){onboarding(n(t.dataset.startOnboarding));return}if(t.dataset.templateOpen!==undefined){openTemplate();return}if(t.dataset.templateClose!==undefined){closeTemplate();return}if(t.dataset.templateSave!==undefined){saveTemplate();return}if(t.dataset.clearFilters!==undefined){state.filter='';state.q='';state.template='';els.search.value='';els.status.value='';els.templateFilter.value='';load();return}if(t.dataset.token){insertAtCursor(els.templateHtml,t.dataset.token);return}if(t.dataset.loadDefaultTemplate!==undefined){els.templateHtml.value=starterTemplate();renderTemplatePreview();return}if(t.dataset.templatePreviewBtn!==undefined){renderTemplatePreview();return}if(t.dataset.previewLetter){openPreview(n(t.dataset.previewLetter));return}if(t.dataset.previewClose!==undefined){closePreview();return}if(t.dataset.previewExport!==undefined){exportDoc(n(els.previewModal.dataset.offerId));return}if(t.dataset.previewPrint!==undefined){printLetter(n(els.previewModal.dataset.offerId));return}if(t.dataset.exportDoc){exportDoc(n(t.dataset.exportDoc));return}if(t.dataset.printLetter){printLetter(n(t.dataset.printLetter));return}});
    els.search.addEventListener('input',function(){state.q=this.value.trim();clearTimeout(root._timer);root._timer=setTimeout(load,250)});els.status.addEventListener('change',function(){state.filter=this.value;load()});els.templateFilter.addEventListener('change',function(){state.template=this.value;render()});els.templateHtml.addEventListener('input',function(){clearTimeout(root._previewTimer);root._previewTimer=setTimeout(renderTemplatePreview,180)});
    renderTokens();load();
})();
</script>
</section>
