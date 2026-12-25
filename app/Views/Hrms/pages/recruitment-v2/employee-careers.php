<section class="rec2" data-rec2-page="employee-careers" data-api-base="<?= site_url('hrms/employee/recruitment-v2') ?>" data-public-base="<?= site_url('hrms/public/recruitment-v2') ?>">
  <header class="rec2-pagehead">
    <div>
      <div class="rec2-eyebrow">Employee Careers · Recruitment V2</div>
      <h1 class="rec2-title">Internal Careers & Referrals</h1>
      <p class="rec2-subtitle">Explore published roles, submit a referral directly, or share a tracked referral link with the candidate.</p>
    </div>
    <div class="rec2-actions"><a class="rec2-btn" data-r2-open-public target="_blank" rel="noopener">Open Public Careers</a></div>
  </header>

  <div class="rec2-career-banner"><div><h2 style="margin:0 0 5px">Explore opportunities or refer someone great.</h2><p class="rec2-muted" style="margin:0">Referral status stays privacy-safe. Employees never see interview notes, documents, compensation or internal evaluation details.</p></div></div>
  <div class="rec2-toolbar"><input class="rec2-input rec2-search" data-r2-career-search placeholder="Search by role, department or location…"></div>
  <div class="rec2-career-layout">
    <section><div class="rec2-section-head"><div><h2>Open Opportunities</h2><p>Roles published to Internal Careers / Employee Referrals.</p></div></div><div class="rec2-list" data-r2-career-jobs><div class="rec2-card rec2-empty">Loading opportunities…</div></div></section>
    <aside class="rec2-card rec2-section"><div class="rec2-section-head"><div><h2>My Referrals</h2><p>High-level progress only.</p></div></div><div data-r2-referrals><div class="rec2-empty">Loading referrals…</div></div></aside>
  </div>

  <div class="rec2-modal-backdrop" data-r2-referral-modal hidden aria-hidden="true">
    <section class="rec2-modal" role="dialog" aria-modal="true" aria-labelledby="r2-referral-title">
      <form data-r2-referral-form enctype="multipart/form-data">
        <input type="hidden" name="job_id">
        <header class="rec2-modal-head">
          <div><div class="rec2-eyebrow">Employee Referral</div><h2 id="r2-referral-title" style="margin:2px 0 0">Refer a candidate</h2><div class="rec2-muted" data-r2-referral-job></div></div>
          <button type="button" class="rec2-btn" data-r2-referral-close>Close</button>
        </header>
        <div class="rec2-modal-body">
          <div class="rec2-form-grid">
            <div class="rec2-field full"><label>Candidate name *</label><input class="rec2-input" name="full_name" maxlength="180" required></div>
            <div class="rec2-field"><label>Email *</label><input class="rec2-input" type="email" name="email" maxlength="255" required></div>
            <div class="rec2-field"><label>Mobile</label><input class="rec2-input" name="mobile" maxlength="50"></div>
            <div class="rec2-field"><label>Current company</label><input class="rec2-input" name="current_company" maxlength="180"></div>
            <div class="rec2-field"><label>Current designation</label><input class="rec2-input" name="current_designation" maxlength="180"></div>
            <div class="rec2-field"><label>Total experience (years)</label><input class="rec2-input" type="number" name="total_experience_years" min="0" step="0.5"></div>
            <div class="rec2-field"><label>Current location</label><input class="rec2-input" name="location_text" maxlength="180"></div>
            <div class="rec2-field"><label>Resume *</label><input class="rec2-input" type="file" name="resume" accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document" required><div class="rec2-muted" style="font-size:11px;margin-top:5px">PDF, DOC or DOCX · maximum 5 MB</div></div>
            <div class="rec2-field full"><label>Referral note</label><textarea class="rec2-textarea" name="referral_note" placeholder="How do you know the candidate, or why might they be a good fit?"></textarea></div>
            <div class="rec2-field full"><label class="rec2-check"><input type="checkbox" name="candidate_consent" value="1" required><span><strong>Candidate consent confirmed</strong><br><small class="rec2-muted">I confirm the candidate has agreed to have their profile and resume shared for this role.</small></span></label></div>
          </div>
        </div>
        <footer class="rec2-modal-foot"><button type="button" class="rec2-btn" data-r2-referral-close>Cancel</button><button type="submit" class="rec2-btn primary" data-r2-referral-save>Submit Referral</button></footer>
      </form>
    </section>
  </div>
</section>
<script>window.HRMSRecruitmentV2&&window.HRMSRecruitmentV2.init('employee-careers');</script>
