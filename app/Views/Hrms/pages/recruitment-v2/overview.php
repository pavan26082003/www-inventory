<section class="rec2" data-rec2-page="overview" data-api-base="<?= site_url('hrms/admin/recruitment-v2') ?>" data-public-base="<?= site_url('hrms/public/recruitment-v2') ?>">
  <header class="rec2-pagehead">
    <div>
      <div class="rec2-eyebrow">Recruitment V2 · Preview</div>
      <h1 class="rec2-title">Hiring Home</h1>
      <p class="rec2-subtitle">Start with Employee Master vacancies, open job cards and track the hiring flow from one clean workspace.</p>
    </div>
    <div class="rec2-actions">
      <a class="rec2-btn" href="#recruitment-v2-employee-careers">Internal Careers</a>
      <a class="rec2-btn" data-r2-public-careers target="_blank" rel="noopener">Public Careers</a>
      <a class="rec2-btn" href="#recruitment-v2-candidates">Candidates</a>
      <a class="rec2-btn primary" href="#recruitment-v2-hiring">Open Hiring Board</a>
    </div>
  </header>

  <div data-r2-overview>
    <div class="rec2-grid rec2-kpis" data-r2-kpis>
      <div class="rec2-card rec2-empty">Loading hiring summary…</div>
    </div>

    <section class="rec2-card rec2-section" style="margin-bottom:14px">
      <div class="rec2-section-head">
        <div><h2>Candidate pipeline</h2><p>One application pipeline regardless of source.</p></div>
        <span class="rec2-muted">New → Review → Interview → Pre-Offer → Offer → Joining → Hired</span>
      </div>
      <div class="rec2-pipeline" data-r2-pipeline></div>
    </section>

    <div class="rec2-grid rec2-home-grid">
      <section class="rec2-card rec2-section">
        <div class="rec2-section-head"><div><h2>Active job cards</h2><p>Roles currently being recruited.</p></div><a class="rec2-btn" href="#recruitment-v2-hiring">View jobs</a></div>
        <div class="rec2-list" data-r2-jobs></div>
      </section>
      <section class="rec2-card rec2-section">
        <div class="rec2-section-head"><div><h2>Recent activity</h2><p>Latest actions in Recruitment V2.</p></div></div>
        <div class="rec2-list" data-r2-activity></div>
      </section>
    </div>
  </div>
</section>
<script>window.HRMSRecruitmentV2&&window.HRMSRecruitmentV2.init('overview');</script>
