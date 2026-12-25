<section class="rec2" data-rec2-page="candidates" data-api-base="<?= site_url('hrms/admin/recruitment-v2') ?>">
  <div data-r2-candidate-main>
    <header class="rec2-pagehead">
      <div>
        <div class="rec2-eyebrow">Recruitment V2 · Candidate Inbox</div>
        <h1 class="rec2-title">Candidates</h1>
        <p class="rec2-subtitle">Every source feeds one application pipeline. HR progresses candidates through real actions instead of a free-form stage selector.</p>
      </div>
      <div class="rec2-actions"><button class="rec2-btn primary" type="button" data-new-candidate>+ Add Candidate</button></div>
    </header>

    <div class="rec2-card rec2-section">
      <div class="rec2-tabs">
        <button class="rec2-tab active" type="button" data-candidate-view="pipeline">Pipeline</button>
        <button class="rec2-tab" type="button" data-candidate-view="list">List</button>
      </div>
      <div class="rec2-toolbar rec2-candidate-toolbar">
        <div class="rec2-actions rec2-flex-grow">
          <select class="rec2-select rec2-filter-wide" data-job-filter><option value="">All Job Cards</option></select>
          <select class="rec2-select rec2-filter-source" data-source-filter>
            <option value="">All Sources</option>
            <option value="public_careers">Public Careers</option>
            <option value="internal_careers">Internal Careers</option>
            <option value="employee_referral">Employee Referral</option>
            <option value="direct_link">Direct Link</option>
            <option value="linkedin">LinkedIn</option>
            <option value="naukri">Naukri</option>
            <option value="indeed">Indeed</option>
            <option value="whatsapp">WhatsApp</option>
            <option value="manual">Manual</option>
            <option value="agency">Agency</option>
            <option value="other">Other</option>
          </select>
          <input class="rec2-input rec2-search" data-candidate-search placeholder="Search candidate, email, role or source…">
        </div>
        <div class="rec2-hint">Candidate → Application → Action-driven workflow</div>
      </div>
      <div data-candidate-content class="rec2-loading">Loading candidate pipeline…</div>
    </div>
  </div>

  <section class="rec2-candidate-workspace" data-candidate-workspace hidden>
    <header class="rec2-pagehead rec2-workspace-head">
      <div>
        <button class="rec2-btn ghost" type="button" data-workspace-back>← Back to Candidates</button>
        <div class="rec2-eyebrow" style="margin-top:12px">Candidate Workspace</div>
        <h1 class="rec2-title" data-workspace-title>Candidate</h1>
        <p class="rec2-subtitle" data-workspace-sub></p>
      </div>
      <div class="rec2-actions" data-workspace-actions></div>
    </header>
    <div class="rec2-card rec2-section">
      <div class="rec2-progress" data-workspace-progress></div>
    </div>
    <div class="rec2-workspace-grid">
      <main class="rec2-card rec2-section" data-workspace-main></main>
      <aside class="rec2-card rec2-section" data-workspace-side></aside>
    </div>
  </section>

  <div class="rec2-modal-backdrop" data-candidate-modal hidden aria-hidden="true">
    <section class="rec2-modal" role="dialog" aria-modal="true" aria-labelledby="rec2-manual-candidate-title">
      <form data-candidate-form enctype="multipart/form-data">
        <header class="rec2-modal-head">
          <div><div class="rec2-eyebrow">Candidate Intake</div><h2 id="rec2-manual-candidate-title" style="margin:2px 0 0">Add Candidate</h2><div class="rec2-muted">Manual, agency and sourced candidates enter the same application pipeline.</div></div>
          <button type="button" class="rec2-btn" data-candidate-close>Close</button>
        </header>
        <div class="rec2-modal-body">
          <div class="rec2-form-grid">
            <div class="rec2-field full"><label>Job Card *</label><select class="rec2-select" name="job_id" required><option value="">Choose an open job</option></select></div>
            <div class="rec2-field"><label>Candidate name *</label><input class="rec2-input" name="full_name" required maxlength="180"></div>
            <div class="rec2-field"><label>Email *</label><input class="rec2-input" type="email" name="email" required maxlength="255"></div>
            <div class="rec2-field"><label>Mobile</label><input class="rec2-input" name="mobile" maxlength="50"></div>
            <div class="rec2-field"><label>Current location</label><input class="rec2-input" name="location_text" maxlength="180"></div>
            <div class="rec2-field"><label>Current company</label><input class="rec2-input" name="current_company" maxlength="180"></div>
            <div class="rec2-field"><label>Current designation</label><input class="rec2-input" name="current_designation" maxlength="180"></div>
            <div class="rec2-field"><label>Total experience (years)</label><input class="rec2-input" type="number" min="0" step="0.5" name="total_experience_years"></div>
            <div class="rec2-field"><label>Source *</label><select class="rec2-select" name="source_type" required><option value="manual">Manual</option><option value="linkedin">LinkedIn</option><option value="naukri">Naukri</option><option value="indeed">Indeed</option><option value="whatsapp">WhatsApp</option><option value="agency">Agency</option><option value="other">Other</option></select></div>
            <div class="rec2-field"><label>Source name / agency</label><input class="rec2-input" name="source_name" maxlength="120" placeholder="Optional"></div>
            <div class="rec2-field full"><label>Resume *</label><input class="rec2-input" type="file" name="resume" accept=".pdf,.doc,.docx" required><div class="rec2-muted" style="margin-top:5px">PDF, DOC or DOCX · max 5 MB</div></div>
            <div class="rec2-field full"><label>Recruiter note</label><textarea class="rec2-textarea" name="cover_note" placeholder="Optional context about how this candidate was sourced."></textarea></div>
          </div>
        </div>
        <footer class="rec2-modal-foot"><button type="button" class="rec2-btn" data-candidate-close>Cancel</button><button type="submit" class="rec2-btn primary" data-candidate-save>Add to Pipeline</button></footer>
      </form>
    </section>
  </div>
</section>
<script>window.HRMSRecruitmentV2&&window.HRMSRecruitmentV2.init('candidates');</script>
