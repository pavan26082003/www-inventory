<section class="rec2" data-rec2-page="onboarding" data-api-base="<?= site_url('hrms/admin/recruitment-v2') ?>">
  <header class="rec2-pagehead">
    <div><div class="rec2-eyebrow">Recruitment / Joining</div><h1 class="rec2-title">Onboarding</h1><p class="rec2-subtitle">Turn an accepted offer into a verified, ready-to-create Employee Master record without mixing configuration into daily work.</p></div>
  </header>



  <div class="rec2-panel rec2-pad">
    <div class="rec2-tabs"><button class="rec2-tab active" data-onboarding-filter="all">All</button><button class="rec2-tab" data-onboarding-filter="attention">Needs Attention</button><button class="rec2-tab" data-onboarding-filter="ready">Ready</button><button class="rec2-tab" data-onboarding-filter="completed">Completed</button></div>
    <div class="rec2-toolbar"><input class="rec2-input rec2-search" data-onboarding-search placeholder="Search joiner or role…"><div class="rec2-hint">Tasks + Joining date + Identity → Employee Master</div></div>
    <div class="rec2-list" data-onboarding-list><div class="rec2-loading">Loading joiners…</div></div>
  </div>

  <div class="rec2-drawer-backdrop" data-rec2-backdrop></div>
  <aside class="rec2-drawer rec2-drawer-wide" data-rec2-drawer><div class="rec2-drawer-head"><div><div class="rec2-drawer-title" data-drawer-title></div><div class="rec2-drawer-sub" data-drawer-sub></div></div><button class="rec2-btn ghost" data-drawer-close>✕</button></div><div class="rec2-drawer-body" data-drawer-body></div><div class="rec2-drawer-foot" data-drawer-foot></div></aside>
</section>
<script>window.HRMSRecruitmentV2&&window.HRMSRecruitmentV2.init('onboarding');</script>
