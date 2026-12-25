<?php if (!function_exists('tmpf_e')) {
  function tmpf_e($v)
  {
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
  }
} ?>
<section class="tmpf-page" data-page="talent-public-forms"
  data-endpoint="<?= site_url('hrms/admin/talent/public-forms') ?>"
  data-lookups="<?= site_url('hrms/admin/talent/lookups') ?>"
  data-create="<?= site_url('hrms/admin/talent/public-forms/create-link') ?>"
  data-cancel="<?= site_url('hrms/admin/talent/public-forms/cancel') ?>"
  data-review="<?= site_url('hrms/admin/talent/public-forms/review') ?>"
  data-convert="<?= site_url('hrms/admin/talent/public-forms/convert-candidate') ?>"
  data-convert-employee="<?= site_url('hrms/admin/talent/public-forms/convert-employee') ?>"
  data-export="<?= site_url('hrms/admin/talent/public-forms/export') ?>">
  <style>
    .tmpf-page {
      --pf-surface: var(--ems-surface);
      --pf-soft: var(--ems-surface-soft);
      --pf-control: var(--ems-control-bg);
      --pf-hover: var(--ems-control-hover-bg);
      --pf-text: var(--ems-text);
      --pf-deep: var(--ems-text-deep);
      --pf-muted: var(--ems-muted);
      --pf-border: var(--ems-border-card);
      --pf-line: var(--ems-border);
      --pf-primary: var(--ems-primary);
      --pf-primary-soft: var(--ems-primary-soft);
      --pf-gradient: var(--ems-primary-gradient);
      --pf-shadow: var(--ems-shadow-card);
      --pf-shadow-hover: var(--ems-shadow-card-hover);
      display: grid;
      gap: 16px;
      color: var(--pf-text)
    }

    .tmpf-page * {
      box-sizing: border-box
    }

    .tmpf-nav {
      display: flex;
      gap: 6px;
      padding: 6px;
      border: 1px solid var(--pf-border);
      border-radius: 14px;
      background: var(--pf-soft);
      overflow: auto;
      scrollbar-width: none
    }

    .tmpf-nav::-webkit-scrollbar {
      display: none
    }

    .tmpf-nav a {
      min-height: 34px;
      display: inline-flex;
      align-items: center;
      gap: 7px;
      padding: 0 12px;
      border-radius: 10px;
      color: var(--pf-muted);
      font-size: 12px;
      font-weight: 700;
      white-space: nowrap
    }

    .tmpf-nav a.active {
      background: var(--pf-surface);
      color: var(--pf-primary);
      box-shadow: var(--pf-shadow)
    }

    .tmpf-nav svg {
      width: 15px;
      height: 15px;
      flex: 0 0 auto
    }

    .tmpf-head {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 14px;
      flex-wrap: wrap
    }

    .tmpf-title small {
      display: inline-flex;
      margin-bottom: 7px;
      color: var(--pf-primary);
      font-size: 11px;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: .05em
    }

    .tmpf-title h1 {
      margin: 0;
      color: var(--pf-deep);
      font-size: clamp(24px, 3vw, 32px);
      font-weight: 650;
      letter-spacing: -.035em
    }

    .tmpf-actions {
      display: flex;
      gap: 8px;
      flex-wrap: wrap
    }

    .tmpf-btn {
      min-height: 38px;
      border: 1px solid var(--ems-border-control);
      border-radius: 11px;
      background: var(--pf-surface);
      color: var(--pf-deep);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 7px;
      padding: 0 13px;
      font-size: 12.5px;
      font-weight: 750;
      cursor: pointer;
      text-decoration: none;
      transition: .18s ease
    }

    .tmpf-btn svg {
      width: 15px;
      height: 15px
    }

    .tmpf-btn:hover {
      background: var(--pf-hover);
      transform: translateY(-1px);
      box-shadow: var(--pf-shadow-hover)
    }

    .tmpf-btn.primary {
      border-color: transparent;
      background: var(--pf-gradient);
      color: #fff
    }

    .tmpf-btn.danger {
      color: var(--ems-red)
    }

    .tmpf-btn[disabled] {
      opacity: .55;
      cursor: not-allowed;
      transform: none
    }

    .tmpf-summary {
      display: grid;
      grid-template-columns: repeat(5, minmax(0, 1fr));
      gap: 10px
    }

    .tmpf-summary-card {
      border: 1px solid var(--pf-border);
      border-radius: 14px;
      background: linear-gradient(135deg, color-mix(in srgb, var(--tone, var(--pf-primary)) 10%, var(--pf-surface)), var(--pf-surface));
      padding: 14px;
      display: grid;
      grid-template-columns: auto 1fr;
      align-items: center;
      gap: 12px;
      cursor: pointer;
      box-shadow: var(--pf-shadow);
      transition: .18s ease
    }

    .tmpf-summary-card:hover {
      transform: translateY(-1px);
      box-shadow: var(--pf-shadow-hover)
    }

    .tmpf-summary-card.active {
      border-color: color-mix(in srgb, var(--tone, var(--pf-primary)) 44%, var(--pf-border));
      box-shadow: 0 0 0 3px color-mix(in srgb, var(--tone, var(--pf-primary)) 12%, transparent)
    }

    .tmpf-summary-card:nth-child(1) {
      --tone: var(--ems-blue)
    }

    .tmpf-summary-card:nth-child(2) {
      --tone: var(--ems-purple)
    }

    .tmpf-summary-card:nth-child(3) {
      --tone: var(--ems-orange)
    }

    .tmpf-summary-card:nth-child(4) {
      --tone: var(--ems-green)
    }

    .tmpf-summary-card:nth-child(5) {
      --tone: var(--ems-red)
    }

    .tmpf-count {
      width: 42px;
      height: 42px;
      border-radius: 13px;
      display: grid;
      place-items: center;
      background: color-mix(in srgb, var(--tone, var(--pf-primary)) 14%, var(--pf-surface));
      color: var(--tone, var(--pf-primary));
      font-size: 18px;
      font-weight: 760
    }

    .tmpf-summary-card strong {
      display: block;
      color: var(--pf-deep);
      font-size: 13px;
      font-weight: 650
    }

    .tmpf-summary-card span {
      display: block;
      margin-top: 3px;
      color: var(--pf-muted);
      font-size: 11px;
      font-weight: 650;
      line-height: 1.3;
      display:flex;
      justify-content: center;
    }

    .tmpf-tabs {
      display: flex;
      gap: 6px;
      padding: 6px;
      border: 1px solid var(--pf-border);
      border-radius: 14px;
      background: var(--pf-soft);
      width: max-content;
      max-width: 100%;
      overflow: auto
    }

    .tmpf-tab {
      min-height: 34px;
      border: 0;
      border-radius: 10px;
      background: transparent;
      color: var(--pf-muted);
      padding: 0 13px;
      font-size: 12px;
      font-weight: 750;
      white-space: nowrap
    }

    .tmpf-tab.active {
      background: var(--pf-surface);
      color: var(--pf-primary);
      box-shadow: var(--pf-shadow)
    }

    .tmpf-panel {
      border: 1px solid var(--pf-border);
      border-radius: 14px;
      background: var(--pf-surface);
      box-shadow: var(--pf-shadow);
      padding: 15px;
      min-width: 0
    }

    .tmpf-panel-head {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 12px;
      margin-bottom: 13px;
      flex-wrap: wrap
    }

    .tmpf-panel h2,
    .tmpf-panel h3 {
      margin: 0;
      color: var(--pf-deep);
      font-size: 15px;
      font-weight: 650;
      letter-spacing: -.02em
    }

    .tmpf-panel p {
      margin: 5px 0 0;
      color: var(--pf-muted);
      font-size: 12.5px;
      font-weight: 650;
      line-height: 1.5
    }

    .tmpf-filters {
      display: grid;
      grid-template-columns: 1.4fr repeat(3, minmax(140px, .5fr));
      gap: 9px;
      margin-bottom: 12px
    }

    .tmpf-input,
    .tmpf-select,
    .tmpf-textarea {
      width: 100%;
      border: 1px solid var(--ems-border-control);
      border-radius: 11px;
      background: var(--pf-control);
      color: var(--pf-deep);
      font-size: 13px;
      font-weight: 650
    }

    .tmpf-input,
    .tmpf-select {
      height: 40px;
      padding: 0 12px
    }

    .tmpf-textarea {
      min-height: 84px;
      padding: 11px 12px;
      resize: vertical
    }

    .tmpf-input:focus,
    .tmpf-select:focus,
    .tmpf-textarea:focus {
      outline: 0;
      border-color: var(--ems-border-focus);
      box-shadow: var(--ems-shadow-focus);
      background: var(--pf-surface)
    }

    .tmpf-list {
      display: grid;
      gap: 9px
    }

    .tmpf-row {
      border: 1px solid var(--pf-border);
      border-radius: 13px;
      background: var(--pf-surface);
      box-shadow: var(--pf-shadow);
      padding: 13px;
      display: grid;
      grid-template-columns: 1fr auto;
      gap: 12px;
      align-items: start
    }

    .tmpf-row:hover {
      box-shadow: var(--pf-shadow-hover)
    }

    .tmpf-row h3 {
      margin: 0;
      color: var(--pf-deep);
      font-size: 14px;
      font-weight: 650
    }

    .tmpf-row small {
      display: block;
      margin-top: 4px;
      color: var(--pf-muted);
      font-size: 11.5px;
      font-weight: 650
    }

    .tmpf-meta {
      display: flex;
      gap: 7px;
      flex-wrap: wrap;
      margin-top: 9px
    }

    .tmpf-pill {
      display: inline-flex;
      align-items: center;
      height: 25px;
      padding: 0 9px;
      border-radius: 999px;
      background: color-mix(in srgb, var(--c, var(--pf-primary)) 12%, var(--pf-surface));
      color: var(--c, var(--pf-primary));
      font-size: 10.5px;
      font-weight: 850;
      text-transform: capitalize;
      white-space: nowrap
    }

    .tmpf-pill.green {
      --c: var(--ems-green)
    }

    .tmpf-pill.orange {
      --c: var(--ems-orange)
    }

    .tmpf-pill.red {
      --c: var(--ems-red)
    }

    .tmpf-pill.blue {
      --c: var(--ems-blue)
    }

    .tmpf-pill.purple {
      --c: var(--ems-purple)
    }

    .tmpf-pill.gray {
      --c: var(--pf-muted)
    }

    .tmpf-row-actions {
      display: flex;
      gap: 7px;
      flex-wrap: wrap;
      justify-content: flex-end
    }

    .tmpf-empty {
      border: 1px dashed var(--pf-border);
      border-radius: 14px;
      background: var(--pf-surface);
      padding: 24px;
      text-align: center;
      color: var(--pf-muted);
      font-size: 13px;
      font-weight: 750
    }

    .tmpf-builder-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 14px
    }

    .tmpf-form-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 11px
    }

    .tmpf-field {
      display: grid;
      gap: 7px
    }

    .tmpf-field.full {
      grid-column: 1/-1
    }

    .tmpf-field label {
      color: var(--pf-deep);
      font-size: 12px;
      font-weight: 750
    }

    .tmpf-job-list,
    .tmpf-field-list {
      max-height: 230px;
      overflow: auto;
      display: grid;
      gap: 8px;
      padding: 3px
    }

    .tmpf-check {
      min-height: 40px;
      display: flex;
      align-items: center;
      gap: 8px;
      padding: 8px 10px;
      border: 1px solid var(--pf-line);
      border-radius: 11px;
      background: var(--pf-soft);
      font-size: 12px;
      font-weight: 700;
      color: var(--pf-deep)
    }

    .tmpf-check input {
      accent-color: var(--pf-primary)
    }

    .tmpf-custom-grid {
      display: grid;
      grid-template-columns: 1fr 140px 1fr auto;
      gap: 8px;
      align-items: end
    }

    .tmpf-note {
      padding: 11px 12px;
      border: 1px dashed color-mix(in srgb, var(--pf-primary) 38%, var(--pf-border));
      border-radius: 12px;
      background: color-mix(in srgb, var(--pf-primary) 6%, var(--pf-surface));
      color: var(--pf-deep);
      font-size: 12px;
      font-weight: 700;
      word-break: break-word
    }

    .tmpf-preview {
      border: 1px solid var(--pf-border);
      border-radius: 14px;
      background: var(--pf-soft);
      padding: 14px;
      display: grid;
      gap: 9px
    }

    .tmpf-preview-field {
      border: 1px solid var(--pf-line);
      border-radius: 12px;
      background: var(--pf-surface);
      padding: 10px
    }

    .tmpf-preview-field strong {
      display: block;
      font-size: 12px;
      font-weight: 750;
      color: var(--pf-deep)
    }

    .tmpf-preview-field span {
      display: block;
      margin-top: 4px;
      color: var(--pf-muted);
      font-size: 11px;
      font-weight: 650
    }

    .tmpf-drawer {
      position: fixed;
      inset: 0;
      z-index: 1800;
      display: none
    }

    .tmpf-drawer.open {
      display: block
    }

    .tmpf-backdrop {
      position: absolute;
      inset: 0;
      background: var(--ems-backdrop-bg);
      backdrop-filter: blur(2px)
    }

    .tmpf-drawer-panel {
      position: absolute;
      top: 0;
      right: 0;
      width: min(560px, 100%);
      height: 100%;
      background: var(--pf-surface);
      border-left: 1px solid var(--pf-border);
      box-shadow: var(--pf-shadow-hover);
      padding: 18px;
      overflow: auto;
      display: grid;
      align-content: start;
      gap: 14px
    }

    .tmpf-drawer-top {
      display: flex;
      justify-content: space-between;
      gap: 12px;
      align-items: start
    }

    .tmpf-detail-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 10px
    }

    .tmpf-detail-item {
      border: 1px solid var(--pf-line);
      border-radius: 12px;
      background: var(--pf-soft);
      padding: 11px
    }

    .tmpf-detail-item small {
      display: block;
      color: var(--pf-muted);
      font-size: 10.5px;
      font-weight: 800;
      text-transform: uppercase
    }

    .tmpf-detail-item strong {
      display: block;
      margin-top: 4px;
      color: var(--pf-deep);
      font-size: 13px;
      font-weight: 650;
      word-break: break-word
    }

    .tmpf-json {
      white-space: pre-wrap;
      word-break: break-word;
      max-height: 280px;
      overflow: auto;
      border: 1px solid var(--pf-line);
      border-radius: 12px;
      background: var(--pf-soft);
      padding: 12px;
      font-size: 12px;
      color: var(--pf-deep)
    }

    .tmpf-toast {
      position: fixed;
      right: 22px;
      bottom: 22px;
      z-index: 2000;
      max-width: 360px;
      padding: 12px 14px;
      border-radius: 12px;
      background: var(--pf-deep);
      color: var(--pf-surface);
      box-shadow: var(--pf-shadow-hover);
      font-size: 13px;
      font-weight: 750;
      display: none
    }

    .tmpf-toast.show {
      display: block
    }

    .tmpf-link {
      color: var(--pf-primary);
      font-weight: 800
    }

    .tmpf-hidden {
      display: none !important
    }

    @media(max-width:1200px) {
      .tmpf-summary {
        grid-template-columns: repeat(3, minmax(0, 1fr))
      }

      .tmpf-builder-grid {
        grid-template-columns: 1fr
      }

      .tmpf-filters {
        grid-template-columns: 1fr 1fr
      }
    }

    @media(max-width:760px) {

      .tmpf-summary,
      .tmpf-form-grid,
      .tmpf-custom-grid,
      .tmpf-filters,
      .tmpf-detail-grid {
        grid-template-columns: 1fr
      }

      .tmpf-head {
        flex-direction: column
      }

      .tmpf-actions,
      .tmpf-btn,
      .tmpf-row-actions {
        width: 100%
      }

      .tmpf-row {
        grid-template-columns: 1fr
      }

      .tmpf-row-actions .tmpf-btn {
        flex: 1 1 100%
      }

      .tmpf-panel {
        padding: 13px
      }

      .tmpf-tabs {
        width: 100%
      }

      .tmpf-drawer-panel {
        width: 100%
      }
    }
  </style>

  <nav class="tmpf-nav" aria-label="Talent Management navigation">
    <a href="#talent-overview"><i data-lucide="layout-dashboard"></i> Overview</a>
    <a href="#talent-hiring-requests"><i data-lucide="send"></i> Hiring</a>
    <a href="#talent-job-openings"><i data-lucide="briefcase-business"></i> Jobs</a>
    <a href="#talent-candidates"><i data-lucide="users"></i> Candidates</a>
    <a href="#talent-interviews"><i data-lucide="calendar-days"></i> Interviews</a>
    <a href="#talent-offers"><i data-lucide="file-check-2"></i> Offers</a>
    <a href="#talent-onboarding"><i data-lucide="user-plus"></i> Onboarding</a>
    <a class="active" href="#talent-public-forms"><i data-lucide="link"></i> Public Forms</a>
    <a href="#talent-exit-management"><i data-lucide="log-out"></i> Exit</a>
  </nav>

  <div class="tmpf-head">
    <div class="tmpf-title"><small>Talent Management</small>
      <h1>Public Forms</h1>
    </div>
    <div class="tmpf-actions"><button class="tmpf-btn primary" type="button" data-jump-builder><i data-lucide="plus"></i> Create Form</button><button class="tmpf-btn" type="button" data-export><i data-lucide="download"></i> Export CSV</button><button class="tmpf-btn" type="button" data-refresh><i data-lucide="refresh-cw"></i> Refresh</button></div>
  </div>

  <div class="tmpf-summary" data-summary></div>

  <div class="tmpf-tabs" role="tablist">
    <button class="tmpf-tab active" type="button" data-tab="submissions">Submissions</button>
    <button class="tmpf-tab" type="button" data-tab="links">Form Links</button>
    <button class="tmpf-tab" type="button" data-tab="builder">Form Builder</button>
  </div>

  <article class="tmpf-panel" data-panel="submissions">
    <div class="tmpf-panel-head">
      <div>
        <h2>Submissions</h2>
        <p>Review submitted details, approve/reject, create candidates, verify existing employees, and export data.</p>
      </div>
    </div>
    <div class="tmpf-filters">
      <input class="tmpf-input" data-sub-q placeholder="Search name, email, mobile...">
      <select class="tmpf-select" data-sub-status>
        <option value="">All Status</option>
        <option value="submitted">Submitted</option>
        <option value="under_review">Under Review</option>
        <option value="approved">Approved</option>
        <option value="rejected">Rejected</option>
        <option value="converted">Converted</option>
      </select>
      <select class="tmpf-select" data-sub-type>
        <option value="">All Types</option>
        <option value="candidate_application">Candidate Application</option>
        <option value="employee_profile_sync">Employee Verification</option>
        <option value="onboarding_details">Onboarding Details</option>
        <option value="exit_details">Exit Details</option>
      </select>
      <button class="tmpf-btn" type="button" data-apply-sub-filter><i data-lucide="filter"></i> Apply</button>
    </div>
    <div class="tmpf-list" data-submissions-list></div>
  </article>

  <article class="tmpf-panel" data-panel="links" hidden>
    <div class="tmpf-panel-head">
      <div>
        <h2>Form Links</h2>
        <p>Manage active, expired, submitted, and cancelled token links.</p>
      </div>
    </div>
    <div class="tmpf-filters">
      <input class="tmpf-input" data-link-q placeholder="Search form title...">
      <select class="tmpf-select" data-link-status>
        <option value="">All Status</option>
        <option value="active">Active</option>
        <option value="submitted">Submitted</option>
        <option value="expired">Expired</option>
        <option value="cancelled">Cancelled</option>
      </select>
      <select class="tmpf-select" data-link-type>
        <option value="">All Types</option>
        <option value="candidate_application">Candidate Application</option>
        <option value="employee_profile_sync">Employee Verification</option>
        <option value="onboarding_details">Onboarding Details</option>
        <option value="exit_details">Exit Details</option>
      </select>
      <button class="tmpf-btn" type="button" data-apply-link-filter><i data-lucide="filter"></i> Apply</button>
    </div>
    <div class="tmpf-list" data-links-list></div>
  </article>

  <article class="tmpf-panel" data-panel="builder" hidden>
    <div class="tmpf-panel-head">
      <div>
        <h2>Form Builder</h2>
        <p>Create token links with default fields and your own custom questions.</p>
      </div>
    </div>
    <form data-builder-form class="tmpf-builder-grid">
      <div class="tmpf-panel" style="box-shadow:none">
        <div class="tmpf-form-grid">
          <div class="tmpf-field"><label>Form Type</label><select class="tmpf-select" name="form_type" data-form-type>
              <option value="candidate_application">Candidate Application</option>
                    <option value="employee_profile_sync">Existing Employee Verification</option>
              <option value="onboarding_details">Onboarding Details</option>
            </select></div>
          <div class="tmpf-field"><label>Scope</label><select class="tmpf-select" name="relation_mode" data-relation-mode>
              <option value="single_job">Single Job</option>
              <option value="multi_job">Multiple Jobs</option>
              <option value="general">General Candidate Form</option>
              <option value="employee_general">General Existing Employees</option>
              <option value="employee">Specific HRMS Employee</option>
            </select></div>
          <div class="tmpf-field"><label>Title</label><input class="tmpf-input" name="form_title" placeholder="Candidate Application Form"></div>
          <div class="tmpf-field"><label>Expiry</label><input class="tmpf-input" type="datetime-local" name="expires_at"></div>
          <div class="tmpf-field"><label>Max Submissions</label><input class="tmpf-input" type="number" min="1" name="max_submissions" placeholder="No limit"></div>
          <div class="tmpf-field" data-employee-wrap hidden><label>Employee</label><select class="tmpf-select" name="employee_id" data-employee-select>
              <option value="">Select employee</option>
            </select></div>
          <div class="tmpf-field full"><label>Description</label><textarea class="tmpf-textarea" name="form_description" placeholder="Tell the person what details they should submit."></textarea></div>
        </div>
        <div class="tmpf-field" data-job-wrap><label>Job Openings</label>
          <div class="tmpf-job-list" data-job-list></div>
        </div>
        <div class="tmpf-note" data-generated-link>Generated link will appear here.</div>
        <div class="tmpf-actions" style="margin-top:12px"><button class="tmpf-btn primary" type="submit"><i data-lucide="wand-sparkles"></i> Generate Link</button><button class="tmpf-btn" type="button" data-reset-builder><i data-lucide="rotate-ccw"></i> Reset</button></div>
      </div>
      <div class="tmpf-panel" style="box-shadow:none">
        <div class="tmpf-panel-head">
          <div>
            <h3>Fields</h3>
            <p>Choose standard fields or add custom ones.</p>
          </div>
        </div>
        <div class="tmpf-field-list" data-field-list></div>
        <div class="tmpf-custom-grid" style="margin-top:10px">
          <div class="tmpf-field"><label>Custom Label</label><input class="tmpf-input" data-custom-label placeholder="Certification name"></div>
          <div class="tmpf-field"><label>Type</label><select class="tmpf-select" data-custom-type>
              <option value="text">Text</option>
              <option value="number">Number</option>
              <option value="date">Date</option>
              <option value="textarea">Textarea</option>
              <option value="select">Dropdown</option>
              <option value="file">File Upload</option>
              <option value="checkbox">Checkbox</option>
            </select></div>
          <div class="tmpf-field"><label>Options</label><input class="tmpf-input" data-custom-options placeholder="For dropdown: A, B, C"></div>
          <button class="tmpf-btn" type="button" data-add-custom><i data-lucide="plus"></i> Add</button>
        </div>
        <div class="tmpf-preview" style="margin-top:12px" data-preview></div>
      </div>
    </form>
  </article>

  <div class="tmpf-drawer" data-drawer aria-hidden="true">
    <div class="tmpf-backdrop" data-close-drawer></div>
    <aside class="tmpf-drawer-panel" role="dialog" aria-modal="true">
      <div class="tmpf-drawer-top">
        <div>
          <h2 data-drawer-title>Submission</h2>
          <p data-drawer-subtitle></p>
        </div><button class="tmpf-btn" type="button" data-close-drawer><i data-lucide="x"></i></button>
      </div>
      <div class="tmpf-detail-grid" data-drawer-meta></div>
      <div>
        <h3>Submitted Details</h3>
        <pre class="tmpf-json" data-drawer-json></pre>
      </div>
      <div class="tmpf-actions" data-drawer-actions></div>
    </aside>
  </div>

  <div class="tmpf-toast" data-toast></div>
  <script>
    (function() {
      'use strict';
      var root = document.querySelector('[data-page="talent-public-forms"]');
      if (!root) return;
      var endpoints = {
        list: root.getAttribute('data-endpoint'),
        lookups: root.getAttribute('data-lookups'),
        create: root.getAttribute('data-create'),
        cancel: root.getAttribute('data-cancel'),
        review: root.getAttribute('data-review'),
        convert: root.getAttribute('data-convert'),
        convertEmployee: root.getAttribute('data-convert-employee'),
        export: root.getAttribute('data-export')
      };
      var state = {
        links: [],
        submissions: [],
        jobs: [],
        employees: [],
        fields: [],
        tab: 'submissions',
        subStatus: '',
        subType: '',
        subQ: '',
        linkStatus: '',
        linkType: '',
        linkQ: ''
      };
      var baseFields = {
        candidate_application: [
          ['full_name', 'Full Name', 'text', 1],
          ['email', 'Email Address', 'email', 1],
          ['mobile', 'Mobile Number', 'text', 1],
          ['resume', 'Resume', 'file', 1],
          ['total_experience_years', 'Total Experience', 'number', 0],
          ['current_company', 'Current Company', 'text', 0],
          ['expected_ctc', 'Expected CTC', 'number', 0],
          ['notice_period_days', 'Notice Period Days', 'number', 0],
          ['portfolio_url', 'Portfolio / LinkedIn', 'url', 0]
        ],
        employee_profile_sync: [
          ['employee_code', 'Employee Code', 'text', 0],
          ['full_name', 'Full Name', 'text', 1],
          ['email', 'Email Address', 'email', 1],
          ['mobile', 'Mobile Number', 'text', 1],
          ['joining_date', 'Original Joining Date', 'date', 0],
          ['department_name', 'Department', 'text', 0],
          ['designation_name', 'Designation', 'text', 0],
          ['current_address', 'Current Address', 'textarea', 0],
          ['emergency_contact', 'Emergency Contact', 'text', 0],
          ['id_proof', 'ID Proof', 'file', 0]
        ],
        onboarding_details: [
          ['full_name', 'Full Name', 'text', 1],
          ['email', 'Email Address', 'email', 1],
          ['mobile', 'Mobile Number', 'text', 1],
          ['joining_date', 'Preferred Joining Date', 'date', 0],
          ['bank_details', 'Bank Details', 'textarea', 0],
          ['id_proof', 'ID Proof', 'file', 0],
          ['address_proof', 'Address Proof', 'file', 0]
        ]
      };

      function esc(v) {
        return String(v == null ? '' : v).replace(/[&<>'"]/g, function(c) {
          return {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            "'": '&#39;',
            '"': '&quot;'
          } [c];
        });
      }

      function request(url, opt) {
        return fetch(url, opt || {}).then(function(res) {
          return res.json().then(function(json) {
            if (!res.ok || json.success === false) throw new Error(json.message || 'Request failed');
            return json.data || json;
          });
        });
      }

      function toast(msg) {
        var el = root.querySelector('[data-toast]');
        el.textContent = msg;
        el.classList.add('show');
        setTimeout(function() {
          el.classList.remove('show');
        }, 2800);
      }

      function typeLabel(t) {
        return String(t || '').replace(/_/g, ' ').replace(/\b\w/g, function(m) {
          return m.toUpperCase();
        });
      }

      function statusPill(s) {
        var c = 'gray';
        if (s === 'active' || s === 'approved' || s === 'converted' || s === 'existing_found' || s === 'ready_to_convert') c = 'green';
        else if (s === 'submitted' || s === 'under_review' || s === 'not_checked' || s === 'registration_pending') c = 'orange';
        else if (s === 'registration_required') c = 'red';
        else if (s === 'failed' || s === 'rejected' || s === 'cancelled' || s === 'expired') c = 'red';
        else if (s === 'candidate_application') c = 'blue';
        
        else if (s === 'employee_profile_sync') c = 'purple';
        return '<span class="tmpf-pill ' + c + '">' + esc(typeLabel(s)) + '</span>';
      }

      function switchTab(tab) {
        state.tab = tab;
        root.querySelectorAll('[data-tab]').forEach(function(b) {
          b.classList.toggle('active', b.getAttribute('data-tab') === tab);
        });
        root.querySelectorAll('[data-panel]').forEach(function(p) {
          p.hidden = p.getAttribute('data-panel') !== tab;
        });
        if (window.lucide) window.lucide.createIcons();
      }

      function renderSummary(summary) {
        var s = summary || {};
        var cards = [
          ['active_links', 'Active Links', 'Shareable token forms', 'links', 'active'],
          ['submissions', 'Submissions', 'All received entries', 'submissions', ''],
          ['pending_review', 'Pending Review', 'Needs HR action', 'submissions', 'submitted'],
          ['converted', 'Converted', 'Moved into workflow', 'submissions', 'converted'],
          ['closed_links', 'Closed Links', 'Expired or cancelled', 'links', 'closed']
        ];
        root.querySelector('[data-summary]').innerHTML = cards.map(function(c) {
          return '<button type="button" class="tmpf-summary-card" data-summary-target="' + c[3] + '" data-summary-filter="' + c[4] + '"><span class="tmpf-count">' + (s[c[0]] || 0) + '</span><span><strong>' + c[1] + '</strong><span>' + c[2] + '</span></span></button>';
        }).join('');
      }

      function renderLinks() {
        var list = root.querySelector('[data-links-list]');
        var rows = state.links.filter(function(r) {
          var ok = true;
          if (state.linkStatus === 'closed') ok = ['expired', 'cancelled'].indexOf(r.status) >= 0;
          else if (state.linkStatus) ok = r.status === state.linkStatus;
          if (ok && state.linkType) ok = r.form_type === state.linkType;
          if (ok && state.linkQ) ok = String(r.form_title || r.job_title || '').toLowerCase().indexOf(state.linkQ.toLowerCase()) >= 0;
          return ok;
        });
        if (!rows.length) {
          list.innerHTML = '<div class="tmpf-empty">No form links found.</div>';
          return;
        }
        list.innerHTML = rows.map(function(r) {
          var url = r.public_url || '';
          var title = r.form_title || r.job_title || typeLabel(r.form_type);
          return '<div class="tmpf-row"><div><h3>' + esc(title) + '</h3><small>' + esc(typeLabel(r.form_type)) + ' · ' + esc(r.job_title || r.employee_name || typeLabel(r.reference_type || 'General')) + '</small><div class="tmpf-meta">' + statusPill(r.status) + statusPill(r.form_type) + '<span class="tmpf-pill blue">' + (r.submissions_count || 0) + ' submissions</span><span class="tmpf-pill gray">Expires: ' + esc(r.expires_at || 'No expiry') + '</span></div></div><div class="tmpf-row-actions"><button class="tmpf-btn" data-copy="' + esc(url) + '" type="button">Copy</button><a class="tmpf-btn" target="_blank" href="' + esc(url) + '">Open</a><button class="tmpf-btn" data-duplicate="' + esc(r.id) + '" type="button">Duplicate</button>' + (r.status === 'active' ? '<button class="tmpf-btn danger" data-cancel="' + esc(r.id) + '" type="button">Cancel</button>' : '') + '</div></div>';
        }).join('');
      }

      function parseJson(v) {
        try {
          return JSON.parse(v || '{}') || {};
        } catch (e) {
          return {};
        }
      }

      function renderSubmissions() {
        var list = root.querySelector('[data-submissions-list]');
        var rows = state.submissions.filter(function(r) {
          var ok = true;
          if (state.subStatus) ok = r.status === state.subStatus;
          if (ok && state.subType) ok = (r.form_type || r.link_form_type) === state.subType;
          if (ok && state.subQ) {
            var hay = [r.submitted_name, r.submitted_email, r.submitted_mobile, r.form_title, r.job_title].join(' ').toLowerCase();
            ok = hay.indexOf(state.subQ.toLowerCase()) >= 0;
          }
          return ok;
        });
        if (!rows.length) {
          list.innerHTML = '<div class="tmpf-empty">No submissions found.</div>';
          return;
        }
        list.innerHTML = rows.map(function(r) {
          var type = r.form_type || r.link_form_type;
          var name = r.submitted_name || 'Unnamed submission';
          var meta = statusPill(r.status) + statusPill(type);
          if (type === 'employee_profile_sync') {
            meta += statusPill(r.efactor_check_status || 'not_checked') + statusPill(r.conversion_status || 'submitted');
          }
          meta += '<span class="tmpf-pill blue">' + esc(r.job_title || r.employee_name || r.form_title || 'General') + '</span><span class="tmpf-pill gray">' + esc(r.created_at || '') + '</span>';
          var actions = '<button class="tmpf-btn" type="button" data-view-sub="' + esc(r.id) + '">View</button>';
          if (r.status === 'submitted' || r.status === 'under_review') actions += '<button class="tmpf-btn" type="button" data-approve-sub="' + esc(r.id) + '">Approve</button><button class="tmpf-btn danger" type="button" data-reject-sub="' + esc(r.id) + '">Reject</button>';
          if (type === 'candidate_application' && r.status !== 'converted') actions += '<button class="tmpf-btn primary" type="button" data-convert-sub="' + esc(r.id) + '">Create Candidate</button>';
          if (type === 'employee_profile_sync' && r.status !== 'converted') actions += '<button class="tmpf-btn primary" type="button" data-convert-employee-sub="' + esc(r.id) + '">Verify & Create Employee</button>';
          return '<div class="tmpf-row"><div><h3>' + esc(name) + '</h3><small>' + esc(r.submitted_email || 'No email') + ' · ' + esc(r.submitted_mobile || 'No mobile') + '</small><div class="tmpf-meta">' + meta + '</div></div><div class="tmpf-row-actions">' + actions + '</div></div>';
        }).join('');
      }

      function resetFields() {
        var type = root.querySelector('[data-form-type]').value || 'candidate_application';
        state.fields = (baseFields[type] || baseFields.candidate_application).map(function(f) {
          return {
            key: f[0],
            label: f[1],
            type: f[2],
            required: !!f[3],
            checked: true,
            custom: false,
            placeholder: ''
          };
        });
        renderFields();
      }

      function renderFields() {
        var box = root.querySelector('[data-field-list]');
        box.innerHTML = state.fields.map(function(f, i) {
          return '<label class="tmpf-check"><input type="checkbox" data-field-index="' + i + '" ' + (f.checked ? 'checked' : '') + '> <span>' + esc(f.label) + ' <small>(' + esc(f.type) + (f.required ? ', required' : '') + ')</small></span></label>';
        }).join('');
        var preview = root.querySelector('[data-preview]');
        var selected = state.fields.filter(function(f) {
          return f.checked;
        });
        preview.innerHTML = selected.length ? selected.map(function(f) {
          return '<div class="tmpf-preview-field"><strong>' + esc(f.label) + (f.required ? ' *' : '') + '</strong><span>' + esc(f.type) + ' field</span></div>';
        }).join('') : '<div class="tmpf-empty">Select fields to preview your form.</div>';
      }

      function selectedFields() {
        return state.fields.filter(function(f) {
          return f.checked;
        }).map(function(f) {
          return {
            key: f.key,
            label: f.label,
            type: f.type,
            required: !!f.required,
            placeholder: f.placeholder || '',
            options: f.options || []
          };
        });
      }

      function selectedJobs() {
        return Array.prototype.slice.call(root.querySelectorAll('[data-job-check]:checked')).map(function(i) {
          return i.value;
        });
      }

      function renderLookups() {
        var jobBox = root.querySelector('[data-job-list]');
        jobBox.innerHTML = state.jobs.length ? state.jobs.map(function(j) {
          return '<label class="tmpf-check"><input type="checkbox" value="' + esc(j.id) + '" data-job-check> ' + esc(j.name || j.job_title) + ' <small>(' + esc(j.status || '') + ')</small></label>';
        }).join('') : '<div class="tmpf-empty">No job openings found.</div>';
        var emp = root.querySelector('[data-employee-select]');
        emp.innerHTML = '<option value="">Select employee</option>' + state.employees.map(function(e) {
          return '<option value="' + esc(e.id) + '">' + esc(e.name || e.display_name) + ' ' + esc(e.employee_code ? '· ' + e.employee_code : '') + '</option>';
        }).join('');
      }

      function updateBuilderScope() {
        var type = root.querySelector('[data-form-type]').value;
        var mode = root.querySelector('[data-relation-mode]').value;
        var modeSelect = root.querySelector('[data-relation-mode]');
        if (type === 'employee_profile_sync' && ['single_job', 'multi_job', 'general'].indexOf(mode) >= 0) {
          mode = 'employee_general';
          modeSelect.value = mode;
        }
        if (false && type === 'employee_intake') {
          mode = 'general';
          modeSelect.value = mode;
        }
        if (type === 'candidate_application' && ['employee', 'employee_general'].indexOf(mode) >= 0) {
          mode = 'single_job';
          modeSelect.value = mode;
        }
        if (type === 'onboarding_details' && ['employee', 'employee_general'].indexOf(mode) >= 0) {
          mode = 'general';
          modeSelect.value = mode;
        }
        root.querySelector('[data-job-wrap]').hidden = (type !== 'candidate_application' || mode === 'general' || mode === 'employee' || mode === 'employee_general');
        root.querySelector('[data-employee-wrap]').hidden = !(type === 'employee_profile_sync' && mode === 'employee');
      }

      function loadLookups() {
        return request(endpoints.lookups).then(function(d) {
          state.jobs = d.jobs || [];
          state.employees = d.employees || [];
          renderLookups();
        });
      }

      function load() {
        return request(endpoints.list).then(function(d) {
          state.links = d.rows || [];
          state.submissions = d.submissions || [];
          renderSummary(d.summary || {});
          renderLinks();
          renderSubmissions();
          if (window.lucide) window.lucide.createIcons();
        });
      }

      function openSubmission(id) {
        var row = state.submissions.find(function(r) {
          return String(r.id) === String(id);
        });
        if (!row) return;
        var drawer = root.querySelector('[data-drawer]');
        var data = parseJson(row.submission_json);
        root.querySelector('[data-drawer-title]').textContent = row.submitted_name || 'Submission';
        root.querySelector('[data-drawer-subtitle]').textContent = (row.submitted_email || '') + ' · ' + (row.submitted_mobile || '');
        root.querySelector('[data-drawer-meta]').innerHTML = '<div class="tmpf-detail-item"><small>Status</small><strong>' + esc(typeLabel(row.status)) + '</strong></div><div class="tmpf-detail-item"><small>Form Type</small><strong>' + esc(typeLabel(row.form_type || row.link_form_type)) + '</strong></div><div class="tmpf-detail-item"><small>eFactor</small><strong>' + esc(typeLabel(row.efactor_check_status || 'not_checked')) + '</strong></div><div class="tmpf-detail-item"><small>Conversion</small><strong>' + esc(typeLabel(row.conversion_status || 'submitted')) + '</strong></div><div class="tmpf-detail-item"><small>Related</small><strong>' + esc(row.job_title || row.employee_name || row.form_title || 'General') + '</strong></div><div class="tmpf-detail-item"><small>Submitted</small><strong>' + esc(row.created_at || '') + '</strong></div>';
        root.querySelector('[data-drawer-json]').textContent = JSON.stringify(data, null, 2);
        var actions = '<button class="tmpf-btn" type="button" data-approve-sub="' + esc(row.id) + '">Approve</button><button class="tmpf-btn danger" type="button" data-reject-sub="' + esc(row.id) + '">Reject</button>';
        if ((row.form_type || row.link_form_type) === 'candidate_application') actions += '<button class="tmpf-btn primary" type="button" data-convert-sub="' + esc(row.id) + '">Create Candidate</button>';
        if ((row.form_type || row.link_form_type) === 'employee_profile_sync') actions += '<button class="tmpf-btn primary" type="button" data-convert-employee-sub="' + esc(row.id) + '">Verify & Create Employee</button>';
        root.querySelector('[data-drawer-actions]').innerHTML = actions;
        drawer.classList.add('open');
        drawer.setAttribute('aria-hidden', 'false');
        if (window.lucide) window.lucide.createIcons();
      }

      function closeDrawer() {
        var drawer = root.querySelector('[data-drawer]');
        if (document.activeElement && drawer.contains(document.activeElement)) document.activeElement.blur();
        drawer.classList.remove('open');
        drawer.setAttribute('aria-hidden', 'true');
      }

      function review(id, status) {
        request(endpoints.review, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify({
            id: id,
            submission_id: id,
            status: status
          })
        }).then(function() {
          toast(status === 'approved' ? 'Submission approved.' : 'Submission rejected.');
          closeDrawer();
          load();
        }).catch(function(e) {
          toast(e.message || 'Unable to review.');
        });
      }

      function convert(id) {
        request(endpoints.convert, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify({
            id: id,
            submission_id: id
          })
        }).then(function() {
          toast('Candidate created from submission.');
          closeDrawer();
          load();
        }).catch(function(e) {
          toast(e.message || 'Unable to convert.');
        });
      }

      function convertEmployee(id) {
        request(endpoints.convertEmployee, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify({
            id: id,
            submission_id: id
          })
        }).then(function() {
          toast('Employee created and synced to ERP after eFactor verification.');
          closeDrawer();
          load();
        }).catch(function(e) {
          toast(e.message || 'Unable to verify employee.');
        });
      }

      function cancelLink(id) {
        request(endpoints.cancel, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify({
            id: id,
            form_link_id: id
          })
        }).then(function() {
          toast('Form link cancelled.');
          load();
        }).catch(function(e) {
          toast(e.message || 'Unable to cancel link.');
        });
      }
      root.addEventListener('click', function(e) {
        var t = e.target.closest('button,a');
        if (!t) return;
        if (t.hasAttribute('data-tab')) switchTab(t.getAttribute('data-tab'));
        if (t.hasAttribute('data-refresh')) load();
        if (t.hasAttribute('data-jump-builder')) switchTab('builder');
        if (t.hasAttribute('data-close-drawer')) closeDrawer();
        if (t.hasAttribute('data-copy')) {
          navigator.clipboard && navigator.clipboard.writeText(t.getAttribute('data-copy'));
          toast('Link copied.');
        }
        if (t.hasAttribute('data-view-sub')) openSubmission(t.getAttribute('data-view-sub'));
        if (t.hasAttribute('data-approve-sub')) review(t.getAttribute('data-approve-sub'), 'approved');
        if (t.hasAttribute('data-reject-sub')) review(t.getAttribute('data-reject-sub'), 'rejected');
        if (t.hasAttribute('data-convert-sub')) convert(t.getAttribute('data-convert-sub'));
        if (t.hasAttribute('data-convert-employee-sub')) convertEmployee(t.getAttribute('data-convert-employee-sub'));
        if (t.hasAttribute('data-cancel')) cancelLink(t.getAttribute('data-cancel'));
        if (t.hasAttribute('data-export')) {
          window.location.href = endpoints.export;
        }
        if (t.hasAttribute('data-summary-target')) {
          var target = t.getAttribute('data-summary-target'),
            filter = t.getAttribute('data-summary-filter');
          switchTab(target);
          if (target === 'links') {
            state.linkStatus = filter === 'closed' ? 'closed' : filter;
            root.querySelector('[data-link-status]').value = state.linkStatus === 'closed' ? '' : state.linkStatus;
            renderLinks();
          } else {
            state.subStatus = filter;
            root.querySelector('[data-sub-status]').value = filter;
            renderSubmissions();
          }
        }
        if (t.hasAttribute('data-add-custom')) {
          var label = root.querySelector('[data-custom-label]').value.trim(),
            type = root.querySelector('[data-custom-type]').value,
            opts = root.querySelector('[data-custom-options]').value;
          if (!label) {
            toast('Enter custom field label.');
            return;
          }
          var key = label.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '');
          var options = [];
          if (type === 'select' && opts) {
            options = opts.split(',').map(function(o) {
              o = o.trim();
              return {
                value: o,
                label: o
              };
            });
          }
          state.fields.push({
            key: key,
            label: label,
            type: type,
            required: false,
            checked: true,
            custom: true,
            options: options
          });
          root.querySelector('[data-custom-label]').value = '';
          root.querySelector('[data-custom-options]').value = '';
          renderFields();
        }
        if (t.hasAttribute('data-reset-builder')) {
          t.closest('form').reset();
          resetFields();
          updateBuilderScope();
        }
      });
      root.addEventListener('change', function(e) {
        if (e.target.matches('[data-form-type]')) {
          resetFields();
          updateBuilderScope();
        }
        if (e.target.matches('[data-relation-mode]')) updateBuilderScope();
        if (e.target.matches('[data-field-index]')) {
          var i = parseInt(e.target.getAttribute('data-field-index'), 10);
          if (state.fields[i]) state.fields[i].checked = e.target.checked;
          renderFields();
        }
      });
      root.querySelector('[data-apply-sub-filter]').addEventListener('click', function() {
        state.subQ = root.querySelector('[data-sub-q]').value.trim();
        state.subStatus = root.querySelector('[data-sub-status]').value;
        state.subType = root.querySelector('[data-sub-type]').value;
        renderSubmissions();
      });
      root.querySelector('[data-apply-link-filter]').addEventListener('click', function() {
        state.linkQ = root.querySelector('[data-link-q]').value.trim();
        state.linkStatus = root.querySelector('[data-link-status]').value;
        state.linkType = root.querySelector('[data-link-type]').value;
        renderLinks();
      });
      root.querySelector('[data-builder-form]').addEventListener('submit', function(e) {
        e.preventDefault();
        var f = e.currentTarget;
        var type = f.querySelector('[name="form_type"]').value,
          mode = f.querySelector('[name="relation_mode"]').value,
          jobs = selectedJobs(),
          refId = '';
        if (type === 'employee_profile_sync' || mode === 'employee') refId = f.querySelector('[name="employee_id"]').value;
        else if (mode === 'single_job') refId = jobs[0] || '';
        var referenceType = (mode === 'employee' ? 'employee' : (mode === 'employee_general' ? 'existing_employee' : (mode === 'multi_job' ? 'job_group' : (mode === 'general' ? 'general' : 'job'))));
        var payload = {
          form_type: type,
          relation_mode: mode,
          reference_type: referenceType,
          reference_id: refId,
          job_ids: jobs,
          form_title: f.querySelector('[name="form_title"]').value,
          form_description: f.querySelector('[name="form_description"]').value,
          expires_at: f.querySelector('[name="expires_at"]').value,
          max_submissions: f.querySelector('[name="max_submissions"]').value,
          form_schema: {
            fields: selectedFields()
          }
        };
        request(endpoints.create, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify(payload)
        }).then(function(d) {
          root.querySelector('[data-generated-link]').innerHTML = 'Generated: <a class="tmpf-link" target="_blank" href="' + esc(d.public_url) + '">' + esc(d.public_url) + '</a>';
          toast('Public form link generated.');
          load();
        }).catch(function(err) {
          toast(err.message || 'Unable to generate form.');
        });
      });
      resetFields();
      updateBuilderScope();
      loadLookups().then(load);
      if (window.lucide) window.lucide.createIcons();
    })();
  </script>
</section>