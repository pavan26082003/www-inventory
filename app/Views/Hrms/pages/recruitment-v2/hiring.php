<section class="rec2" data-rec2-page="hiring" data-api-base="<?= site_url('hrms/admin/recruitment-v2') ?>" data-public-base="<?= site_url('hrms/public/recruitment-v2') ?>">
  <header class="rec2-pagehead">
    <div>
      <div class="rec2-eyebrow">Recruitment V2 · Preview</div>
      <h1 class="rec2-title">Hiring Board</h1>
      <p class="rec2-subtitle">Employee Master owns approved headcount. Recruitment V2 turns available vacancies into publishable job cards.</p>
    </div>
    <div class="rec2-actions"><a class="rec2-btn" href="#recruitment-v2-overview">Hiring Home</a><a class="rec2-btn" href="#recruitment-v2-candidates">Candidates</a></div>
  </header>

  <div class="rec2-note">Approved headcount is read from Employee Master. Recruitment V2 cannot increase headcount or create unplanned positions.</div>

  <div class="rec2-tabs">
    <button class="rec2-tab active" type="button" data-r2-tab="vacancies">Available Vacancies</button>
    <button class="rec2-tab" type="button" data-r2-tab="jobs">Job Cards</button>
  </div>
  <div class="rec2-toolbar">
    <input class="rec2-input rec2-search" data-r2-search placeholder="Search designation, department, branch or job code…">
    <div class="rec2-muted">Create jobs only from available Employee Master capacity.</div>
  </div>
  <div data-r2-content class="rec2-loading">Loading vacancies and job cards…</div>

  <div class="rec2-modal-backdrop" data-r2-modal hidden aria-hidden="true">
    <section class="rec2-modal" role="dialog" aria-modal="true" aria-labelledby="rec2-job-modal-title">
      <form data-r2-form>
        <input type="hidden" name="job_id">
        <input type="hidden" name="plan_id">
        <header class="rec2-modal-head">
          <div><div class="rec2-eyebrow">Job Card</div><h2 id="rec2-job-modal-title" data-r2-modal-title style="margin:2px 0 0">Create Job Card</h2><div class="rec2-muted" data-r2-modal-sub></div></div>
          <button type="button" class="rec2-btn" data-r2-close aria-label="Close">Close</button>
        </header>
        <div class="rec2-modal-body">
          <div class="rec2-form-grid">
            <div class="rec2-field full"><label>Job title *</label><input class="rec2-input" name="title" required maxlength="180"></div>
            <div class="rec2-field"><label>Openings *</label><input class="rec2-input" type="number" name="openings" min="1" required></div>
            <div class="rec2-field"><label>Work mode</label><select class="rec2-select" name="work_mode"><option value="onsite">On-site</option><option value="hybrid">Hybrid</option><option value="remote">Remote</option></select></div>
            <div class="rec2-field"><label>Minimum experience (years)</label><input class="rec2-input" type="number" name="experience_min_years" min="0" step="0.5"></div>
            <div class="rec2-field"><label>Maximum experience (years)</label><input class="rec2-input" type="number" name="experience_max_years" min="0" step="0.5"></div>
            <div class="rec2-field"><label>Target hire date</label><input class="rec2-input" type="date" name="target_hire_date"></div>
            <div class="rec2-field"><label>Work location *</label><input class="rec2-input" name="location_text" maxlength="180" required></div>
            <div class="rec2-field"><label>Hiring manager</label><select class="rec2-select" name="hiring_manager_user_id"><option value="">Not assigned</option></select></div>
            <div class="rec2-field"><label>Recruiter</label><select class="rec2-select" name="recruiter_user_id"><option value="">Not assigned</option></select></div>
            <div class="rec2-field full"><label>Job summary *</label><textarea class="rec2-textarea" name="summary" required placeholder="A concise description of the role and why it exists."></textarea></div>
            <div class="rec2-field full"><label>Responsibilities *</label><textarea class="rec2-textarea" name="responsibilities" required placeholder="Key responsibilities, one per line if preferred."></textarea></div>
            <div class="rec2-field full"><label>Requirements *</label><textarea class="rec2-textarea" name="requirements" required placeholder="Required skills, experience and qualifications."></textarea></div>
            <div class="rec2-field full">
              <label>Publish & sources</label>
              <div class="rec2-check-grid">
                <label class="rec2-check"><input type="checkbox" name="publish_internal" value="1"><span><strong>Internal Careers</strong><br><small class="rec2-muted">Employees can view the role.</small></span></label>
                <label class="rec2-check"><input type="checkbox" name="publish_referrals" value="1"><span><strong>Employee Referrals</strong><br><small class="rec2-muted">Employees can generate tracked referral links.</small></span></label>
                <label class="rec2-check"><input type="checkbox" name="publish_public" value="1"><span><strong>Public Careers</strong><br><small class="rec2-muted">External candidates can view and apply.</small></span></label>
              </div>
              <p class="rec2-muted" style="margin:8px 0 0">LinkedIn, Naukri, Indeed and other source connectors will plug into this same job/application model in a later phase.</p>
            </div>
          </div>
        </div>
        <footer class="rec2-modal-foot"><button type="button" class="rec2-btn" data-r2-close>Cancel</button><button type="submit" class="rec2-btn primary" data-r2-save>Save Job Card</button></footer>
      </form>
    </section>
  </div>
</section>
<script>window.HRMSRecruitmentV2&&window.HRMSRecruitmentV2.init('hiring');</script>
