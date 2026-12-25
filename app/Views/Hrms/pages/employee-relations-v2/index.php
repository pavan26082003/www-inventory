<?php
/**
 * Employee Relations V2 — one operational workspace.
 * Lifecycle: Open -> Resolved -> Closed.
 */
$permissions = is_array($permissions ?? null) ? $permissions : array();
$can = static function (array $keys) use ($permissions): bool {
    if (in_array('*', $permissions, true)) { return true; }
    foreach ($keys as $key) {
        if (in_array($key, $permissions, true)) { return true; }
    }
    return false;
};
$canIntake = $can(array('hr_cases.manage','hr_cases.triage'));
$canInvestigate = $can(array('hr_cases.manage','hr_cases.triage','hr_cases.investigate','hr_cases.evidence.manage','hr_cases.findings.manage'));
$canDecide = $can(array('hr_cases.manage','hr_cases.decide'));
$canConfidential = $can(array('hr_cases.manage','hr_cases.confidential.view'));
?>
<section
  class="er2-page"
  data-er2-page
  data-cases-url="<?= esc(site_url('hrms/admin/employee-relations-v2/cases')) ?>"
  data-case-url="<?= esc(site_url('hrms/admin/employee-relations-v2/cases')) ?>"
  data-people-url="<?= esc(site_url('hrms/admin/employee-relations-v2/people')) ?>"
  data-requests-url="<?= esc(site_url('hrms/admin/employee-relations-v2/requests')) ?>"
  data-request-url="<?= esc(site_url('hrms/admin/employee-relations-v2/requests')) ?>"
  data-create-url="<?= esc(site_url('hrms/admin/employee-relations-v2/cases/create')) ?>"
  data-action-url="<?= esc(site_url('hrms/admin/employee-relations-v2/actions')) ?>"
  data-exit-page-hash="exit-management-v2"
  data-can-intake="<?= $canIntake ? '1' : '0' ?>"
  data-can-investigate="<?= $canInvestigate ? '1' : '0' ?>"
  data-can-decide="<?= $canDecide ? '1' : '0' ?>"
  data-can-confidential="<?= $canConfidential ? '1' : '0' ?>"
>
  <div class="er2-shell" data-er2-shell></div>

  <div class="er2-overlay" data-er2-overlay hidden></div>
  <aside class="er2-drawer" data-er2-drawer aria-hidden="true" aria-label="Employee Relations form">
    <div class="er2-drawer-head">
      <div><span class="er2-eyebrow" data-er2-drawer-eyebrow>Employee Relations</span><h2 data-er2-drawer-title>Details</h2><p data-er2-drawer-subtitle></p></div>
      <button type="button" class="er2-icon-btn" data-er2-drawer-close aria-label="Close"><i data-lucide="x"></i></button>
    </div>
    <div class="er2-drawer-body" data-er2-drawer-body></div>
    <div class="er2-drawer-foot" data-er2-drawer-foot></div>
  </aside>

  <div class="er2-modal" data-er2-confirm hidden>
    <div class="er2-modal-card" role="dialog" aria-modal="true">
      <div class="er2-modal-icon"><i data-lucide="shield-alert"></i></div>
      <h3 data-er2-confirm-title>Confirm action</h3>
      <p data-er2-confirm-copy></p>
      <label class="er2-field" data-er2-confirm-reason-wrap hidden>
        <span>Reason <b>*</b></span>
        <textarea class="er2-textarea" rows="3" data-er2-confirm-reason placeholder="Add a clear reason"></textarea>
      </label>
      <div class="er2-modal-actions">
        <button type="button" class="er2-btn" data-er2-confirm-cancel>Cancel</button>
        <button type="button" class="er2-btn primary" data-er2-confirm-ok>Confirm</button>
      </div>
    </div>
  </div>
</section>
<script>window.HRMSEmployeeRelationsV2 && window.HRMSEmployeeRelationsV2.init();</script>

