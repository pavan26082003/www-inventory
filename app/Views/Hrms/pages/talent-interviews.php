<?php if (!function_exists('tm_i_e')) { function tm_i_e($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); } } ?>
<section class="tmi-page" data-tmi-root
    data-endpoint="<?= site_url('hrms/admin/talent/interviews') ?>"
    data-lookups-endpoint="<?= site_url('hrms/admin/talent/lookups') ?>"
    data-schedule-endpoint="<?= site_url('hrms/admin/talent/interviews/schedule') ?>"
    data-update-endpoint="<?= site_url('hrms/admin/talent/interviews/update') ?>"
    data-feedback-endpoint="<?= site_url('hrms/admin/talent/interviews/feedback') ?>"
    data-cancel-endpoint="<?= site_url('hrms/admin/talent/interviews/cancel') ?>">

<style>
.tmi-page{
    --tmi-bg:var(--ems-surface);
    --tmi-soft:var(--ems-surface-soft);
    --tmi-control:var(--ems-control-bg);
    --tmi-hover:var(--ems-control-hover-bg);
    --tmi-text:var(--ems-text);
    --tmi-deep:var(--ems-text-deep);
    --tmi-muted:var(--ems-muted);
    --tmi-border:var(--ems-border-card);
    --tmi-border-soft:var(--ems-border-soft);
    --tmi-primary:var(--ems-primary);
    --tmi-primary-soft:var(--ems-primary-soft);
    --tmi-shadow:var(--ems-shadow-card);
    --tmi-focus:var(--ems-shadow-focus);
    --tmi-radius:14px;
    --tmi-radius-lg:16px;
    display:grid;
    gap:18px;
    color:var(--tmi-text);
}
.tmi-page *{box-sizing:border-box}
.tmi-nav{display:flex;align-items:center;gap:6px;padding:6px;border:1px solid var(--tmi-border);border-radius:var(--tmi-radius-lg);background:var(--tmi-soft);overflow:auto;scrollbar-width:none}
.tmi-nav::-webkit-scrollbar{display:none}
.tmi-nav a{height:34px;display:inline-flex;align-items:center;gap:6px;padding:0 11px;border-radius:11px;color:var(--tmi-muted);font-size:12px;font-weight:600;white-space:nowrap;text-decoration:none;flex:0 0 auto}
.tmi-nav a.active{background:var(--tmi-bg);color:var(--tmi-primary);box-shadow:var(--tmi-shadow)}
.tmi-nav svg{width:15px;height:15px}
.tmi-head{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;padding:4px 2px}
.tmi-title{display:flex;align-items:center;gap:10px;min-width:0}
.tmi-title-icon{width:38px;height:38px;display:grid;place-items:center;border-radius:12px;background:var(--tmi-primary-soft);color:var(--tmi-primary);flex:0 0 auto}
.tmi-title-icon svg{width:18px;height:18px}
.tmi-title h1{margin:0;color:var(--tmi-deep);font-size:clamp(22px,2.4vw,30px);line-height:1.08;font-weight:600;letter-spacing:-.035em}
.tmi-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.tmi-btn{min-height:38px;border:1px solid var(--ems-border-control);border-radius:12px;background:var(--tmi-bg);color:var(--tmi-deep);display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:0 13px;font-size:12.5px;font-weight:600;cursor:pointer;text-decoration:none;transition:background .18s ease,border-color .18s ease,transform .18s ease,opacity .18s ease;white-space:nowrap}
.tmi-btn:hover{background:var(--tmi-hover);border-color:var(--ems-border-control-hover);transform:translateY(-1px)}
.tmi-btn.primary{border-color:transparent;background:var(--ems-primary-gradient);color:#fff}
.tmi-btn.danger{color:var(--ems-red);background:color-mix(in srgb,var(--ems-red) 8%,var(--tmi-bg));border-color:color-mix(in srgb,var(--ems-red) 18%,var(--tmi-border))}
.tmi-btn[disabled]{opacity:.62;cursor:not-allowed;transform:none}
.tmi-btn svg{width:15px;height:15px}
.tmi-summary{display:grid;grid-template-columns:repeat(6,minmax(150px,1fr));gap:12px}
.tmi-summary-card{--tone:var(--tmi-primary);border:1px solid color-mix(in srgb,var(--tone) 16%,var(--tmi-border));border-radius:var(--tmi-radius-lg);background:linear-gradient(135deg,color-mix(in srgb,var(--tone) 8%,var(--tmi-bg)),var(--tmi-bg) 68%);box-shadow:var(--tmi-shadow);padding:15px;display:grid;grid-template-columns:auto 1fr;align-items:center;gap:12px;cursor:pointer;transition:transform .18s ease,border-color .18s ease,box-shadow .18s ease,background .18s ease;min-height:86px;text-align:left;color:inherit}
.tmi-summary-card:hover{transform:translateY(-1px);box-shadow:var(--ems-shadow-card-hover)}
.tmi-summary-card.active{border-color:color-mix(in srgb,var(--tone) 38%,var(--ems-border-focus));box-shadow:var(--tmi-focus);background:linear-gradient(135deg,color-mix(in srgb,var(--tone) 13%,var(--tmi-bg)),var(--tmi-bg) 66%)}
.tmi-summary-card.theme-all{--tone:var(--ems-primary)}.tmi-summary-card.theme-today{--tone:var(--ems-blue)}.tmi-summary-card.theme-upcoming{--tone:var(--ems-purple)}.tmi-summary-card.theme-feedback_due{--tone:var(--ems-orange)}.tmi-summary-card.theme-completed{--tone:var(--ems-green)}.tmi-summary-card.theme-cancelled{--tone:var(--ems-red)}
.tmi-num{width:42px;height:42px;border-radius:13px;display:grid;place-items:center;background:color-mix(in srgb,var(--tone) 14%,var(--tmi-bg));border:1px solid color-mix(in srgb,var(--tone) 18%,var(--tmi-border));color:var(--tone);font-size:17px;font-weight:650;letter-spacing:-.03em}
.tmi-summary-card strong{display:block;color:var(--tmi-deep);font-size:13.5px;font-weight:600;line-height:1.2}
.tmi-summary-card small{display:block;margin-top:4px;color:var(--tmi-muted);font-size:11.5px;font-weight:500;line-height:1.35}
.tmi-tools{display:grid;grid-template-columns:minmax(240px,1fr) repeat(4,minmax(150px,210px)) auto;gap:12px;align-items:end;background:linear-gradient(135deg,color-mix(in srgb,var(--ems-primary) 4%,var(--tmi-bg)),var(--tmi-bg));border:1px solid var(--tmi-border);border-radius:var(--tmi-radius-lg);box-shadow:var(--tmi-shadow);padding:14px}
.tmi-field{display:grid;gap:5px;color:var(--tmi-muted);font-size:11.5px;font-weight:600;min-width:0}
.tmi-input,.tmi-select,.tmi-textarea{width:100%;min-height:39px;border:1px solid var(--ems-border-control);border-radius:12px;background:var(--tmi-control);color:var(--tmi-deep);padding:0 11px;font-size:12.5px;font-weight:500;outline:none;min-width:0}
.tmi-textarea{min-height:86px;padding:10px 11px;resize:vertical;line-height:1.45}
.tmi-input:focus,.tmi-select:focus,.tmi-textarea:focus{border-color:var(--ems-border-focus);box-shadow:var(--tmi-focus);background:var(--tmi-bg)}
.tmi-view-toggle{display:inline-flex;gap:4px;padding:4px;border:1px solid var(--tmi-border);border-radius:12px;background:var(--tmi-soft)}
.tmi-view-toggle button{height:31px;border:0;border-radius:9px;background:transparent;color:var(--tmi-muted);font-size:12px;font-weight:600;padding:0 10px;cursor:pointer}
.tmi-view-toggle button.active{background:var(--tmi-bg);color:var(--tmi-primary);box-shadow:var(--tmi-shadow)}
.tmi-panel{background:var(--tmi-bg);border:1px solid var(--tmi-border);border-radius:var(--tmi-radius-lg);box-shadow:var(--tmi-shadow);padding:17px;min-width:0;overflow:hidden}
.tmi-panel-head{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:12px}
.tmi-panel-head h2{margin:0;color:var(--tmi-deep);font-size:15px;font-weight:600;letter-spacing:-.02em}
.tmi-list{display:grid;gap:10px}
.tmi-item{display:grid;grid-template-columns:140px minmax(0,1fr) auto;gap:15px;align-items:center;padding:14px;border:1px solid var(--tmi-border);border-radius:var(--tmi-radius);background:linear-gradient(135deg,color-mix(in srgb,var(--ems-blue) 3%,var(--tmi-bg)),var(--tmi-bg));transition:background .18s ease,border-color .18s ease,transform .18s ease;cursor:pointer}
.tmi-item:hover{background:var(--tmi-soft);border-color:var(--ems-border-control-hover);transform:translateY(-1px)}
.tmi-time{display:grid;gap:4px;align-content:center;color:var(--tmi-deep)}
.tmi-time strong{font-size:13px;font-weight:600;line-height:1.2}
.tmi-time small{font-size:11.5px;font-weight:500;color:var(--tmi-muted)}
.tmi-person{min-width:0}.tmi-person strong{display:block;color:var(--tmi-deep);font-size:13.5px;font-weight:600;line-height:1.25;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.tmi-person small{display:block;margin-top:4px;color:var(--tmi-muted);font-size:12px;font-weight:500;line-height:1.35;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.tmi-meta{display:flex;flex-wrap:wrap;gap:7px;margin-top:9px}
.tmi-chip{min-height:24px;padding:4px 8px;border-radius:999px;background:color-mix(in srgb,var(--c,var(--tmi-primary)) 11%,var(--tmi-bg));color:var(--c,var(--tmi-primary));display:inline-flex;align-items:center;gap:5px;font-size:11px;font-weight:600;text-transform:capitalize;line-height:1}
.tmi-chip.green{--c:var(--ems-green)}.tmi-chip.orange{--c:var(--ems-orange)}.tmi-chip.red{--c:var(--ems-red)}.tmi-chip.blue{--c:var(--ems-blue)}.tmi-chip.purple{--c:var(--ems-purple)}.tmi-chip.muted{--c:var(--tmi-muted)}
.tmi-row-actions{display:flex;align-items:center;gap:7px;justify-content:flex-end;flex-wrap:wrap}.tmi-mini{height:31px;border:1px solid var(--ems-border-control);border-radius:10px;background:var(--tmi-control);color:var(--tmi-deep);display:inline-flex;align-items:center;justify-content:center;padding:0 10px;font-size:11.5px;font-weight:600;cursor:pointer}.tmi-mini:hover{background:var(--tmi-hover)}
.tmi-calendar-head{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:12px}.tmi-calendar-title{color:var(--tmi-deep);font-size:15px;font-weight:600}.tmi-calendar-nav{display:flex;gap:7px;align-items:center}
.tmi-calendar{display:grid;grid-template-columns:repeat(7,minmax(105px,1fr));gap:8px}.tmi-day-name{color:var(--tmi-muted);font-size:11px;font-weight:600;text-align:center;padding:4px}.tmi-day{min-height:128px;border:1px solid var(--tmi-border);border-radius:var(--tmi-radius);background:var(--tmi-bg);padding:9px;display:flex;flex-direction:column;gap:7px;min-width:0}.tmi-day.muted{opacity:.52;background:var(--tmi-soft)}.tmi-day.today{border-color:var(--ems-border-focus);box-shadow:var(--tmi-focus)}.tmi-day-num{font-size:12px;font-weight:600;color:var(--tmi-deep)}.tmi-events{display:grid;gap:6px}.tmi-event{border:1px solid color-mix(in srgb,var(--c,var(--tmi-primary)) 18%,var(--tmi-border));background:color-mix(in srgb,var(--c,var(--tmi-primary)) 9%,var(--tmi-bg));border-radius:10px;padding:7px;display:grid;gap:2px;cursor:pointer;text-align:left;color:var(--tmi-deep)}.tmi-event:hover{background:color-mix(in srgb,var(--c,var(--tmi-primary)) 14%,var(--tmi-bg))}.tmi-event.completed{--c:var(--ems-green)}.tmi-event.cancelled{--c:var(--ems-red)}.tmi-event.rescheduled{--c:var(--ems-purple)}.tmi-event.pending{--c:var(--ems-orange)}.tmi-event strong{font-size:11.5px;font-weight:650;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.tmi-event small{font-size:10.5px;color:var(--tmi-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.tmi-drawer,.tmi-modal{position:fixed;inset:0;z-index:1300;display:none}.tmi-drawer.open,.tmi-modal.open{display:block}.tmi-backdrop{position:absolute;inset:0;background:var(--ems-backdrop-bg);backdrop-filter:blur(3px)}.tmi-drawer-panel{position:absolute;top:0;right:0;width:min(520px,100%);height:100%;background:var(--tmi-bg);border-left:1px solid var(--tmi-border);box-shadow:var(--ems-shadow-sidebar-mobile);padding:18px;overflow:auto;display:grid;align-content:start;gap:14px}.tmi-modal-panel{position:absolute;left:50%;top:50%;width:min(720px,calc(100% - 28px));max-height:calc(100vh - 28px);overflow:auto;transform:translate(-50%,-50%);background:var(--tmi-bg);border:1px solid var(--tmi-border);border-radius:18px;box-shadow:var(--ems-shadow-sidebar-mobile);padding:18px;display:grid;gap:14px}.tmi-drawer-head,.tmi-modal-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px}.tmi-drawer-head h2,.tmi-modal-head h2{margin:0;color:var(--tmi-deep);font-size:18px;font-weight:600;letter-spacing:-.025em}.tmi-close{width:36px;height:36px;border:1px solid var(--ems-border-control);border-radius:12px;background:var(--tmi-control);color:var(--tmi-deep);display:grid;place-items:center;cursor:pointer}.tmi-close svg{width:16px;height:16px}.tmi-form{display:grid;gap:13px}.tmi-form-section{display:grid;gap:12px;padding:14px;border:1px solid var(--tmi-border);border-radius:14px;background:linear-gradient(135deg,var(--tmi-soft),var(--tmi-bg))}.tmi-form-section-head{display:flex;align-items:center;gap:9px;color:var(--tmi-deep);font-size:13px;font-weight:650}.tmi-form-section-head span{width:28px;height:28px;border-radius:10px;display:grid;place-items:center;background:var(--tmi-primary-soft);color:var(--tmi-primary)}.tmi-form-section-head svg{width:14px;height:14px}.tmi-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:11px}.tmi-form-actions{display:flex;justify-content:flex-end;gap:8px;flex-wrap:wrap;margin-top:4px}.tmi-detail-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.tmi-detail{padding:11px;border:1px solid var(--tmi-border);border-radius:12px;background:var(--tmi-soft)}.tmi-detail span{display:block;color:var(--tmi-muted);font-size:11px;font-weight:600}.tmi-detail strong{display:block;margin-top:5px;color:var(--tmi-deep);font-size:13px;font-weight:600;word-break:break-word}.tmi-empty{padding:18px;border:1px dashed var(--tmi-border);border-radius:var(--tmi-radius);color:var(--tmi-muted);background:var(--tmi-soft);font-size:13px;font-weight:500;text-align:center}.tmi-hidden{display:none!important}
.tmi-awaiting{border-color:color-mix(in srgb,var(--ems-orange) 22%,var(--tmi-border));background:linear-gradient(135deg,color-mix(in srgb,var(--ems-orange) 6%,var(--tmi-bg)),var(--tmi-bg))}
.tmi-await-item{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 14px;border:1px dashed color-mix(in srgb,var(--ems-orange) 28%,var(--tmi-border));border-radius:var(--tmi-radius);background:var(--tmi-soft)}
.tmi-await-copy{min-width:0}.tmi-await-copy strong{display:block;color:var(--tmi-deep);font-size:13.5px;font-weight:600}.tmi-await-copy small{display:block;margin-top:4px;color:var(--tmi-muted);font-size:12px}
@media(max-width:1180px){.tmi-summary{grid-template-columns:repeat(3,minmax(150px,1fr))}.tmi-tools{grid-template-columns:1fr 1fr 1fr}.tmi-calendar{grid-template-columns:repeat(7,minmax(86px,1fr))}.tmi-day{min-height:112px}}
@media(max-width:900px){.tmi-summary{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:760px){.tmi-head{align-items:flex-start;flex-direction:column}.tmi-actions,.tmi-btn{width:100%}.tmi-summary{grid-template-columns:1fr}.tmi-tools{grid-template-columns:1fr}.tmi-item{grid-template-columns:1fr}.tmi-row-actions{justify-content:flex-start}.tmi-calendar{grid-template-columns:1fr}.tmi-day-name{display:none}.tmi-day{min-height:auto}.tmi-day.muted{display:none}.tmi-form-grid,.tmi-detail-grid{grid-template-columns:1fr}.tmi-modal-panel{width:calc(100% - 22px)}}
</style>

<nav class="tmi-nav" aria-label="Talent Management navigation">
  <a data-route="talent-overview" href="#talent-overview"><i data-lucide="layout-dashboard"></i><span>Overview</span></a>
  <a data-route="talent-hiring-requests" href="#talent-hiring-requests"><i data-lucide="send"></i><span>Hiring</span></a>
  <a data-route="talent-job-openings" href="#talent-job-openings"><i data-lucide="briefcase-business"></i><span>Jobs</span></a>
  <a data-route="talent-candidates" href="#talent-candidates"><i data-lucide="users"></i><span>Candidates</span></a>
  <a data-route="talent-interviews" href="#talent-interviews" class="active"><i data-lucide="calendar-days"></i><span>Interviews</span></a>
  <a data-route="talent-offers" href="#talent-offers"><i data-lucide="file-check-2"></i><span>Offers</span></a>
  <a data-route="talent-onboarding" href="#talent-onboarding"><i data-lucide="user-plus"></i><span>Onboarding</span></a>
  <a data-route="talent-public-forms" href="#talent-public-forms"><i data-lucide="link"></i><span>Public Forms</span></a>
  <a data-route="talent-exit-management" href="#talent-exit-management"><i data-lucide="log-out"></i><span>Exit</span></a>
</nav>

<header class="tmi-head">
  <div class="tmi-title">
    <span class="tmi-title-icon"><i data-lucide="calendar-days"></i></span>
    <h1>Talent Interviews</h1>
  </div>
  <div class="tmi-actions">
    <button type="button" class="tmi-btn primary" data-open-schedule><i data-lucide="plus"></i> Schedule Interview</button>
    <button type="button" class="tmi-btn" data-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
  </div>
</header>

<div class="tmi-summary" data-summary></div>

<section class="tmi-tools">
  <label class="tmi-field">Search
    <input class="tmi-input" type="search" data-search placeholder="Candidate, job, interviewer">
  </label>
  <label class="tmi-field">Job
    <select class="tmi-select" data-filter-job><option value="">All jobs</option></select>
  </label>
  <label class="tmi-field">Interviewer
    <select class="tmi-select" data-filter-interviewer><option value="">All interviewers</option></select>
  </label>
  <label class="tmi-field">Mode
    <select class="tmi-select" data-filter-mode>
      <option value="">All modes</option><option value="phone">Phone</option><option value="online">Online</option><option value="offline">Offline</option>
    </select>
  </label>
  <label class="tmi-field">Status
    <select class="tmi-select" data-filter-status>
      <option value="all">All</option><option value="today">Today</option><option value="upcoming">Upcoming</option><option value="feedback_due">Feedback due</option><option value="completed">Completed</option><option value="cancelled">Cancelled</option>
    </select>
  </label>
  <div class="tmi-view-toggle" aria-label="View toggle">
    <button type="button" data-view="list" class="active">List</button>
    <button type="button" data-view="calendar">Calendar</button>
  </div>
</section>

<section class="tmi-panel tmi-awaiting tmi-hidden" data-awaiting-panel>
  <div class="tmi-panel-head"><h2>Awaiting interview schedule</h2><span class="tmi-chip orange" data-awaiting-count>0 candidates</span></div>
  <p style="margin:0 0 12px;color:var(--tmi-muted);font-size:12.5px;font-weight:500;">These candidates are in the interview stage but do not have a scheduled round yet.</p>
  <div class="tmi-list" data-awaiting-list></div>
</section>

<section class="tmi-panel" data-list-panel>
  <div class="tmi-panel-head"><h2>Interview schedule</h2><span class="tmi-chip muted" data-result-count>0 records</span></div>
  <div class="tmi-list" data-list></div>
</section>

<section class="tmi-panel tmi-hidden" data-calendar-panel>
  <div class="tmi-calendar-head">
    <div class="tmi-calendar-title" data-calendar-title>Calendar</div>
    <div class="tmi-calendar-nav">
      <button type="button" class="tmi-mini" data-prev-month>Prev</button>
      <button type="button" class="tmi-mini" data-today-month>Today</button>
      <button type="button" class="tmi-mini" data-next-month>Next</button>
    </div>
  </div>
  <div class="tmi-calendar" data-calendar></div>
</section>

<aside class="tmi-drawer" data-drawer aria-hidden="true">
  <div class="tmi-backdrop" data-close-drawer></div>
  <div class="tmi-drawer-panel">
    <div class="tmi-drawer-head">
      <h2 data-drawer-title>Interview details</h2>
      <button type="button" class="tmi-close" data-close-drawer><i data-lucide="x"></i></button>
    </div>
    <div class="tmi-detail-grid" data-drawer-details></div>
    <div class="tmi-panel" style="box-shadow:none"><div class="tmi-panel-head"><h2>Feedback</h2></div><div data-feedback-copy class="tmi-empty">No feedback yet.</div></div>
    <div class="tmi-form-actions">
      <button type="button" class="tmi-btn" data-drawer-reschedule><i data-lucide="calendar-clock"></i> Reschedule</button>
      <button type="button" class="tmi-btn" data-drawer-feedback><i data-lucide="message-square-text"></i> Add Feedback</button>
      <button type="button" class="tmi-btn danger" data-drawer-cancel><i data-lucide="ban"></i> Cancel</button>
    </div>
  </div>
</aside>

<div class="tmi-modal" data-schedule-modal aria-hidden="true">
  <div class="tmi-backdrop" data-close-schedule></div>
  <div class="tmi-modal-panel">
    <div class="tmi-modal-head"><h2 data-schedule-title>Schedule Interview</h2><button type="button" class="tmi-close" data-close-schedule><i data-lucide="x"></i></button></div>
    <form class="tmi-form" data-schedule-form>
      <input type="hidden" name="id" data-interview-id>
      <div class="tmi-form-section">
        <div class="tmi-form-section-head"><span><i data-lucide="user-check"></i></span>Interview basics</div>
        <div class="tmi-form-grid">
          <label class="tmi-field">Candidate<select class="tmi-select" name="candidate_id" data-candidate-select required><option value="">Select candidate</option></select></label>
          <label class="tmi-field">Job opening<select class="tmi-select" name="job_id" data-job-select required><option value="">Select job</option></select></label>
          <label class="tmi-field">Round<input class="tmi-input" name="round_name" placeholder="Technical Round" required></label>
          <label class="tmi-field">Date & time<input class="tmi-input" type="datetime-local" name="interview_at" required></label>
        </div>
      </div>
      <div class="tmi-form-section">
        <div class="tmi-form-section-head"><span><i data-lucide="map-pin"></i></span>Meeting setup</div>
        <div class="tmi-form-grid">
          <label class="tmi-field">Interviewer<select class="tmi-select" name="interviewer_user_id" data-interviewer-select><option value="">Select interviewer</option></select></label>
          <label class="tmi-field">Mode<select class="tmi-select" name="mode"><option value="online">Online</option><option value="phone">Phone</option><option value="offline">Offline</option></select></label>
          <label class="tmi-field">Meeting link<input class="tmi-input" name="meeting_link" placeholder="https://..."></label>
          <label class="tmi-field">Location<input class="tmi-input" name="location" placeholder="Conference room / branch"></label>
        </div>
      </div>
      <div class="tmi-form-actions"><button type="button" class="tmi-btn" data-close-schedule>Cancel</button><button type="submit" class="tmi-btn primary" data-schedule-submit>Save Interview</button></div>
    </form>
  </div>
</div>

<div class="tmi-modal" data-feedback-modal aria-hidden="true">
  <div class="tmi-backdrop" data-close-feedback></div>
  <div class="tmi-modal-panel">
    <div class="tmi-modal-head"><h2>Interview Feedback</h2><button type="button" class="tmi-close" data-close-feedback><i data-lucide="x"></i></button></div>
    <form class="tmi-form" data-feedback-form>
      <input type="hidden" name="id" data-feedback-id>
      <div class="tmi-form-section">
        <div class="tmi-form-section-head"><span><i data-lucide="clipboard-check"></i></span>Evaluation result</div>
        <div class="tmi-form-grid">
          <label class="tmi-field">Rating<select class="tmi-select" name="rating"><option value="">No rating</option><option value="5">5 - Excellent</option><option value="4">4 - Good</option><option value="3">3 - Average</option><option value="2">2 - Weak</option><option value="1">1 - Poor</option></select></label>
          <label class="tmi-field">Result<select class="tmi-select" name="result" required><option value="pending">Pending</option><option value="selected">Selected</option><option value="rejected">Rejected</option><option value="hold">Hold</option><option value="next_round">Next Round</option></select></label>
        </div>
      </div>
      <div class="tmi-form-section">
        <div class="tmi-form-section-head"><span><i data-lucide="message-square-text"></i></span>Feedback notes</div>
        <label class="tmi-field">Feedback<textarea class="tmi-textarea" name="feedback" placeholder="Interview notes, strengths, gaps, next action..."></textarea></label>
      </div>
      <div class="tmi-form-actions"><button type="button" class="tmi-btn" data-close-feedback>Cancel</button><button type="submit" class="tmi-btn primary" data-feedback-submit>Save Feedback</button></div>
    </form>
  </div>
</div>

<script>
(function(){
  'use strict';
  var root = document.currentScript.closest('[data-tmi-root]');
  if (!root || root.__tmiBound) return; root.__tmiBound = true;
  var endpoints = {
    list: root.getAttribute('data-endpoint'), lookups: root.getAttribute('data-lookups-endpoint'),
    schedule: root.getAttribute('data-schedule-endpoint'), update: root.getAttribute('data-update-endpoint'),
    feedback: root.getAttribute('data-feedback-endpoint'), cancel: root.getAttribute('data-cancel-endpoint')
  };
  var state = { rows:[], awaiting:[], lookups:{jobs:[], employees:[], candidates:[]}, filter:'all', view:'list', month:new Date(), active:null };
  var $ = function(sel){ return root.querySelector(sel); };
  var els = {
    summary:$('[data-summary]'), list:$('[data-list]'), resultCount:$('[data-result-count]'), calendar:$('[data-calendar]'), calendarTitle:$('[data-calendar-title]'),
    search:$('[data-search]'), job:$('[data-filter-job]'), interviewer:$('[data-filter-interviewer]'), mode:$('[data-filter-mode]'), status:$('[data-filter-status]'),
    listPanel:$('[data-list-panel]'), calendarPanel:$('[data-calendar-panel]'), awaitingPanel:$('[data-awaiting-panel]'), awaitingList:$('[data-awaiting-list]'), awaitingCount:$('[data-awaiting-count]'),
    drawer:$('[data-drawer]'), drawerTitle:$('[data-drawer-title]'), drawerDetails:$('[data-drawer-details]'), feedbackCopy:$('[data-feedback-copy]'),
    scheduleModal:$('[data-schedule-modal]'), scheduleForm:$('[data-schedule-form]'), scheduleTitle:$('[data-schedule-title]'),
    feedbackModal:$('[data-feedback-modal]'), feedbackForm:$('[data-feedback-form]')
  };
  function toast(msg,type){
    if(window.HRMS && typeof window.HRMS.toast==='function'){window.HRMS.toast(msg,type||'info');return;}
    if(window.HRMS_ADMIN && typeof window.HRMS_ADMIN.showToast==='function'){window.HRMS_ADMIN.showToast(msg,type||'info');return;}
    var host=document.getElementById('hrmsSoftToastHost');
    if(!host){host=document.createElement('div');host.id='hrmsSoftToastHost';host.style.cssText='position:fixed;top:18px;right:18px;z-index:99999;display:grid;gap:8px;width:min(360px,calc(100vw - 28px));pointer-events:none;';document.body.appendChild(host);}
    var el=document.createElement('div');
    var bg=(type==='error'||type==='danger')?'#b91c1c':(type==='success'?'#047857':'#0f172a');
    el.style.cssText='background:'+bg+';color:#fff;border-radius:10px;padding:10px 12px;font:600 12.5px/1.4 Outfit,system-ui,sans-serif;box-shadow:0 10px 30px rgba(15,23,42,.18);';
    el.textContent=String(msg||'');host.appendChild(el);setTimeout(function(){if(el.parentNode)el.parentNode.removeChild(el);},3200);
  }
  function esc(v){ return String(v == null ? '' : v).replace(/[&<>"']/g,function(s){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[s];}); }
  function n(v){ var x=parseInt(v,10); return isNaN(x)?0:x; }
  function todayKey(){ return dateKey(new Date()); }
  function dateKey(d){ return d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')+'-'+String(d.getDate()).padStart(2,'0'); }
  function parseDate(v){ var d = new Date(String(v || '').replace(' ', 'T')); return isNaN(d.getTime()) ? null : d; }
  function fmtDate(v){ var d=parseDate(v); return d?d.toLocaleDateString(undefined,{day:'2-digit',month:'short',year:'numeric'}):'Not set'; }
  function fmtTime(v){ var d=parseDate(v); return d?d.toLocaleTimeString(undefined,{hour:'2-digit',minute:'2-digit'}):''; }
  function dateTimeLocal(v){ var d=parseDate(v); if(!d) return ''; var pad=function(x){return String(x).padStart(2,'0')}; return d.getFullYear()+'-'+pad(d.getMonth()+1)+'-'+pad(d.getDate())+'T'+pad(d.getHours())+':'+pad(d.getMinutes()); }
  function fetchJson(url){ return fetch(url,{headers:{'X-Requested-With':'XMLHttpRequest'},credentials:'same-origin'}).then(parseJson); }
  function postJson(url,data){ return fetch(url,{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},credentials:'same-origin',body:JSON.stringify(data||{})}).then(parseJson); }
  function parseJson(res){ return res.json().catch(function(){return {success:false,message:'Invalid server response'};}).then(function(json){ if(!res.ok || json.success===false){ throw new Error(json.message || 'Request failed'); } return json; }); }
  function readField(form, name){ var el=form ? form.querySelector('[name="'+name+'"]') : null; return el ? String(el.value || '').trim() : ''; }
  function schedulePayload(){ var f=els.scheduleForm; return {
    id: readField(f,'id'), interview_id: readField(f,'id'), candidate_id: readField(f,'candidate_id'), job_id: readField(f,'job_id'),
    round_name: readField(f,'round_name'), interview_at: readField(f,'interview_at'), interviewer_user_id: readField(f,'interviewer_user_id'),
    mode: readField(f,'mode') || 'online', meeting_link: readField(f,'meeting_link'), location: readField(f,'location')
  }; }
  function feedbackPayload(){ var f=els.feedbackForm; return {
    id: readField(f,'id'), interview_id: readField(f,'id'), rating: readField(f,'rating'), result: readField(f,'result') || 'pending', feedback: readField(f,'feedback')
  }; }
  function candidateJobId(candidateId) {
    var id = n(candidateId);
    if (!id) return '';
    var rows = (state.lookups.candidates || []);
    for (var i = 0; i < rows.length; i++) {
      if (n(rows[i].id) === id) return String(rows[i].job_id || '');
    }
    return '';
  }
  function bindScheduleSelects() {
    var candidateSelect = $('[data-candidate-select]');
    if (!candidateSelect || candidateSelect.dataset.bound === '1') return;
    candidateSelect.dataset.bound = '1';
    candidateSelect.addEventListener('change', function () {
      var jobSelect = $('[data-job-select]');
      if (!jobSelect) return;
      var jobId = candidateJobId(this.value);
      if (jobId) jobSelect.value = jobId;
    });
  }
  function chip(value,type){ var cls='muted'; if(type==='status'){ cls={scheduled:'blue',completed:'green',cancelled:'red',rescheduled:'purple',no_show:'red'}[value]||'muted'; } if(type==='result'){ cls={selected:'green',rejected:'red',hold:'orange',next_round:'purple',pending:'orange'}[value]||'muted'; } return '<span class="tmi-chip '+cls+'">'+esc(String(value||'pending').replace(/_/g,' '))+'</span>'; }
  function setBtn(btn,loading,text){ if(!btn)return; btn.disabled=!!loading; if(text)btn.textContent=text; }
  function closeModal(modal){ if(document.activeElement && modal.contains(document.activeElement)) document.activeElement.blur(); modal.classList.remove('open'); modal.setAttribute('aria-hidden','true'); }
  function openModal(modal){ modal.classList.add('open'); modal.setAttribute('aria-hidden','false'); }
  function fillSelect(el, rows, label){ if(!el)return; el.innerHTML = '<option value="">'+label+'</option>' + (rows||[]).map(function(r){return '<option value="'+esc(r.id)+'">'+esc(r.name || r.display_name || r.job_title)+'</option>';}).join(''); }
  function rowMatchesTab(row, tab){ var d=parseDate(row.interview_at), key=d?dateKey(d):''; if(tab==='today')return key===todayKey() && row.status==='scheduled'; if(tab==='upcoming')return d && d>=new Date(new Date().setHours(0,0,0,0)) && row.status==='scheduled'; if(tab==='feedback_due')return row.status==='completed' && (!row.result || row.result==='pending'); if(tab==='completed')return row.status==='completed'; if(tab==='cancelled')return row.status==='cancelled'; return true; }
  function filtered(){ var q=String(els.search.value||'').toLowerCase(); var job=els.job.value, interviewer=els.interviewer.value, mode=els.mode.value, tab=state.filter; return state.rows.filter(function(r){ if(!rowMatchesTab(r,tab))return false; if(job && String(r.job_id)!==job)return false; if(interviewer && String(r.interviewer_user_id)!==interviewer)return false; if(mode && String(r.mode)!==mode)return false; if(q){ var hay=[r.candidate_name,r.job_title,r.interviewer_name,r.round_name,r.mode,r.status,r.result].join(' ').toLowerCase(); if(hay.indexOf(q)===-1)return false; } return true; }).sort(function(a,b){ return (parseDate(a.interview_at)||0) - (parseDate(b.interview_at)||0); }); }
  function counts(){ var c={all:state.rows.length,today:0,upcoming:0,feedback_due:0,completed:0,cancelled:0}; state.rows.forEach(function(r){ if(rowMatchesTab(r,'today'))c.today++; if(rowMatchesTab(r,'upcoming'))c.upcoming++; if(rowMatchesTab(r,'feedback_due'))c.feedback_due++; if(rowMatchesTab(r,'completed'))c.completed++; if(rowMatchesTab(r,'cancelled'))c.cancelled++; }); return c; }
  function renderSummary(){ var c=counts(); var cards=[['all','All',c.all,'Complete interview list'],['today','Today',c.today,'Scheduled for today'],['upcoming','Upcoming',c.upcoming,'Upcoming rounds'],['feedback_due','Feedback Due',c.feedback_due,'Completed without result'],['completed','Completed',c.completed,'Finished interviews'],['cancelled','Cancelled',c.cancelled,'Cancelled rounds']]; els.summary.innerHTML=cards.map(function(card){return '<button type="button" class="tmi-summary-card theme-'+card[0]+' '+(state.filter===card[0]?'active':'')+'" data-filter-card="'+card[0]+'"><span class="tmi-num">'+card[2]+'</span><span><strong>'+card[1]+'</strong><small>'+card[3]+'</small></span></button>';}).join(''); }
  function renderAwaiting(){
    var rows = state.awaiting || [];
    if (!rows.length) {
      if (els.awaitingPanel) els.awaitingPanel.classList.add('tmi-hidden');
      return;
    }
    if (els.awaitingPanel) els.awaitingPanel.classList.remove('tmi-hidden');
    if (els.awaitingCount) els.awaitingCount.textContent = rows.length + (rows.length === 1 ? ' candidate' : ' candidates');
    if (!els.awaitingList) return;
    els.awaitingList.innerHTML = rows.map(function(r){
      return '<article class="tmi-await-item"><div class="tmi-await-copy"><strong>'+esc(r.candidate_name || r.display_name || 'Candidate')+'</strong><small>'+esc(r.job_title || 'No job linked')+(r.email ? ' · '+esc(r.email) : '')+'</small></div><button type="button" class="tmi-btn primary" data-awaiting-schedule="'+esc(r.id)+'">Schedule</button></article>';
    }).join('');
  }
  function renderList(){ var rows=filtered(); els.resultCount.textContent=rows.length+' records'; if(!rows.length){ els.list.innerHTML='<div class="tmi-empty">No interviews found for the selected filter.</div>'; return; } els.list.innerHTML=rows.map(function(r){ return '<article class="tmi-item" data-id="'+esc(r.id)+'"><div class="tmi-time"><strong>'+esc(fmtDate(r.interview_at))+'</strong><small>'+esc(fmtTime(r.interview_at))+'</small></div><div class="tmi-person"><strong>'+esc(r.candidate_name||'Candidate')+'</strong><small>'+esc(r.job_title||'No job linked')+' · '+esc(r.round_name||'Interview')+'</small><div class="tmi-meta">'+chip(r.status,'status')+chip(r.result,'result')+'<span class="tmi-chip muted">'+esc(r.mode||'online')+'</span><span class="tmi-chip muted">'+esc(r.interviewer_name||'No interviewer')+'</span></div></div><div class="tmi-row-actions"><button class="tmi-mini" data-row-open="'+esc(r.id)+'">View</button><button class="tmi-mini" data-row-feedback="'+esc(r.id)+'">Feedback</button></div></article>'; }).join(''); }
  function renderCalendar(){ var d=new Date(state.month.getFullYear(),state.month.getMonth(),1); var firstDay=d.getDay(); var start=new Date(d); start.setDate(d.getDate()-firstDay); var end=new Date(start); end.setDate(start.getDate()+41); var monthName=d.toLocaleDateString(undefined,{month:'long',year:'numeric'}); els.calendarTitle.textContent=monthName; var rows=filtered(); var byDate={}; rows.forEach(function(r){ var dd=parseDate(r.interview_at); if(!dd)return; var k=dateKey(dd); if(!byDate[k])byDate[k]=[]; byDate[k].push(r); }); var html=['Sun','Mon','Tue','Wed','Thu','Fri','Sat'].map(function(x){return '<div class="tmi-day-name">'+x+'</div>';}).join(''); for(var cur=new Date(start); cur<=end; cur.setDate(cur.getDate()+1)){ var k=dateKey(cur), arr=byDate[k]||[]; var cls='tmi-day'+(cur.getMonth()!==d.getMonth()?' muted':'')+(k===todayKey()?' today':''); html+='<div class="'+cls+'"><div class="tmi-day-num">'+cur.getDate()+'</div><div class="tmi-events">'+arr.slice(0,4).map(function(r){var ev='tmi-event '+(r.status==='completed'&&(!r.result||r.result==='pending')?'pending':r.status);return '<button type="button" class="'+ev+'" data-cal-event="'+esc(r.id)+'"><strong>'+esc(fmtTime(r.interview_at))+' · '+esc(r.candidate_name||'Candidate')+'</strong><small>'+esc(r.round_name||'Interview')+'</small></button>';}).join('')+(arr.length>4?'<small class="tmi-chip muted">+'+(arr.length-4)+' more</small>':'')+'</div></div>'; } els.calendar.innerHTML=html; }
  function render(){ renderSummary(); renderAwaiting(); renderList(); renderCalendar(); if(state.view==='list'){els.listPanel.classList.remove('tmi-hidden');els.calendarPanel.classList.add('tmi-hidden');}else{els.listPanel.classList.add('tmi-hidden');els.calendarPanel.classList.remove('tmi-hidden');} if(window.lucide) window.lucide.createIcons(); }
  function awaitingCandidate(id){
    id = n(id);
    if (!id) return null;
    var rows = state.awaiting || [];
    for (var i = 0; i < rows.length; i++) {
      if (n(rows[i].id) === id) return rows[i];
    }
    return null;
  }
  function openScheduleForCandidate(candidateId){
    var row = awaitingCandidate(candidateId);
    if (!row) return;
    openSchedule(null);
    var form = els.scheduleForm;
    if (!form) return;
    form.candidate_id.value = row.id || '';
    form.job_id.value = row.job_id || candidateJobId(row.id) || '';
    if (!form.round_name.value) form.round_name.value = 'Round 1 - HR Discussion';
  }
  function consumePendingScheduleCandidate(){
    var pending = '';
    try { pending = sessionStorage.getItem('hrms_talent_schedule_candidate') || ''; } catch (e) { pending = ''; }
    var urlPending = '';
    try { urlPending = new URL(window.location.href).searchParams.get('schedule_candidate') || ''; } catch (e2) { urlPending = ''; }
    var candidateId = pending || urlPending;
    if (!candidateId) return;
    try { sessionStorage.removeItem('hrms_talent_schedule_candidate'); } catch (e3) {}
    openScheduleForCandidate(candidateId);
  }
  function load(){ return Promise.all([fetchJson(endpoints.lookups),fetchJson(endpoints.list)]).then(function(res){ state.lookups=res[0].data||{}; state.rows=(res[1].data&&res[1].data.rows)||[]; state.awaiting=(res[1].data&&res[1].data.awaiting_schedule)||[]; fillSelect(els.job,state.lookups.jobs||[],'All jobs'); fillSelect(els.interviewer,state.lookups.employees||[],'All interviewers'); fillSelect($('[data-candidate-select]'),state.lookups.candidates||[],'Select candidate'); fillSelect($('[data-job-select]'),state.lookups.jobs||[],'Select job'); fillSelect($('[data-interviewer-select]'),state.lookups.employees||[],'Select interviewer'); bindScheduleSelects(); render(); consumePendingScheduleCandidate(); }).catch(function(e){ toast(e.message||'Unable to load interviews','error'); }); }
  function openDrawer(id){ var row=state.rows.find(function(r){return n(r.id)===n(id);}); if(!row)return; state.active=row; els.drawerTitle.textContent=row.candidate_name||'Interview details'; els.drawerDetails.innerHTML='<div class="tmi-detail"><span>Candidate</span><strong>'+esc(row.candidate_name||'Candidate')+'</strong></div><div class="tmi-detail"><span>Job</span><strong>'+esc(row.job_title||'No job linked')+'</strong></div><div class="tmi-detail"><span>Round</span><strong>'+esc(row.round_name||'Interview')+'</strong></div><div class="tmi-detail"><span>Date & Time</span><strong>'+esc(fmtDate(row.interview_at))+' · '+esc(fmtTime(row.interview_at))+'</strong></div><div class="tmi-detail"><span>Interviewer</span><strong>'+esc(row.interviewer_name||'Not assigned')+'</strong></div><div class="tmi-detail"><span>Mode</span><strong>'+esc(row.mode||'online')+'</strong></div><div class="tmi-detail"><span>Status</span><strong>'+esc(row.status||'scheduled')+'</strong></div><div class="tmi-detail"><span>Result</span><strong>'+esc(row.result||'pending')+'</strong></div>'; els.feedbackCopy.className = row.feedback ? '' : 'tmi-empty'; els.feedbackCopy.textContent=row.feedback || 'No feedback yet.'; openModal(els.drawer); }
  function openSchedule(row){ els.scheduleForm.reset(); $('[data-interview-id]').value=''; els.scheduleTitle.textContent='Schedule Interview'; if(row){ els.scheduleTitle.textContent='Reschedule Interview'; $('[data-interview-id]').value=row.id||''; els.scheduleForm.candidate_id.value=row.candidate_id||''; els.scheduleForm.job_id.value=row.job_id||''; els.scheduleForm.round_name.value=row.round_name||''; els.scheduleForm.interview_at.value=dateTimeLocal(row.interview_at); els.scheduleForm.interviewer_user_id.value=row.interviewer_user_id||''; els.scheduleForm.mode.value=row.mode||'online'; els.scheduleForm.meeting_link.value=row.meeting_link||''; els.scheduleForm.location.value=row.location||''; } openModal(els.scheduleModal); }
  function openFeedback(row){ if(!row)return; els.feedbackForm.reset(); $('[data-feedback-id]').value=row.id||''; els.feedbackForm.rating.value=row.rating||''; els.feedbackForm.result.value=row.result||'pending'; els.feedbackForm.feedback.value=row.feedback||''; openModal(els.feedbackModal); }
  root.addEventListener('click',function(e){ var t=e.target.closest('button,a'); if(!t)return; if(t.matches('[data-refresh]')) load(); if(t.matches('[data-open-schedule]')) openSchedule(null); if(t.matches('[data-awaiting-schedule]')) openScheduleForCandidate(t.getAttribute('data-awaiting-schedule')); if(t.matches('[data-filter-card]')){state.filter=t.getAttribute('data-filter-card');els.status.value=state.filter;render();} if(t.matches('[data-view]')){state.view=t.getAttribute('data-view');root.querySelectorAll('[data-view]').forEach(function(b){b.classList.toggle('active',b===t);});render();} if(t.matches('[data-row-open],[data-cal-event]')) openDrawer(t.getAttribute('data-row-open')||t.getAttribute('data-cal-event')); if(t.matches('[data-row-feedback]')) openFeedback(state.rows.find(function(r){return n(r.id)===n(t.getAttribute('data-row-feedback'));})); if(t.matches('[data-close-drawer]')) closeModal(els.drawer); if(t.matches('[data-close-schedule]')) closeModal(els.scheduleModal); if(t.matches('[data-close-feedback]')) closeModal(els.feedbackModal); if(t.matches('[data-drawer-reschedule]')){closeModal(els.drawer);openSchedule(state.active);} if(t.matches('[data-drawer-feedback]')){closeModal(els.drawer);openFeedback(state.active);} if(t.matches('[data-drawer-cancel]')){ if(!state.active || !confirm('Cancel this interview?'))return; postJson(endpoints.cancel,{id:state.active.id,interview_id:state.active.id}).then(function(){toast('Interview cancelled','success');closeModal(els.drawer);load();}).catch(function(err){toast(err.message,'error');}); } if(t.matches('[data-prev-month]')){state.month=new Date(state.month.getFullYear(),state.month.getMonth()-1,1);renderCalendar();} if(t.matches('[data-next-month]')){state.month=new Date(state.month.getFullYear(),state.month.getMonth()+1,1);renderCalendar();} if(t.matches('[data-today-month]')){state.month=new Date();renderCalendar();} });
  [els.search,els.job,els.interviewer,els.mode].forEach(function(el){el.addEventListener('input',render);el.addEventListener('change',render);}); els.status.addEventListener('change',function(){state.filter=els.status.value;render();});
  els.scheduleForm.addEventListener('submit',function(e){ e.preventDefault(); var btn=$('[data-schedule-submit]'); var data=schedulePayload(); var url=data.id?endpoints.update:endpoints.schedule; setBtn(btn,true,'Saving...'); postJson(url,data).then(function(){toast('Interview saved','success');closeModal(els.scheduleModal);load();}).catch(function(err){toast(err.message,'error');}).finally(function(){setBtn(btn,false,'Save Interview');}); });
  els.feedbackForm.addEventListener('submit',function(e){ e.preventDefault(); var btn=$('[data-feedback-submit]'); var data=feedbackPayload(); setBtn(btn,true,'Saving...'); postJson(endpoints.feedback,data).then(function(){toast('Feedback saved','success');closeModal(els.feedbackModal);load();}).catch(function(err){toast(err.message,'error');}).finally(function(){setBtn(btn,false,'Save Feedback');}); });
  load();
})();
</script>
</section>
