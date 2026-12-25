<?php
/**
 * Exit Management V2 — single operational workspace.
 *
 * Workflow: Submitted -> Approved -> Offboarding -> Completed.
 * Approval is a checkpoint; the persisted case moves directly to offboarding.
 */
$permissions = is_array($permissions ?? null) ? $permissions : array();
$hasExitPermission = static function (array $keys) use ($permissions): bool {
    if (in_array('*', $permissions, true)) {
        return true;
    }
    foreach ($keys as $key) {
        if (in_array($key, $permissions, true)) {
            return true;
        }
    }
    return false;
};
$canCreate = $hasExitPermission(array('exit.manage', 'exit.cases.create'));
$canApprove = $hasExitPermission(array('exit.manage', 'exit.cases.approve'));
$canManageTasks = $hasExitPermission(array('exit.manage', 'exit.tasks.manage', 'exit.department_tasks.manage'));
$canCustomizeTasks = $hasExitPermission(array('exit.manage', 'exit.tasks.manage'));
$canTemplates = $hasExitPermission(array('exit.manage', 'exit.settings.manage'));
$canComplete = $hasExitPermission(array('exit.manage', 'exit.cases.complete'));
?>
<section
  class="exit2-page"
  data-exit2-page
  data-cases-url="<?= esc(site_url('hrms/admin/exit-v2/cases')) ?>"
  data-case-url="<?= esc(site_url('hrms/admin/exit-v2/cases')) ?>"
  data-employees-url="<?= esc(site_url('hrms/admin/exit-v2/employees')) ?>"
  data-requests-url="<?= esc(site_url('hrms/admin/exit-v2/requests')) ?>"
  data-request-url="<?= esc(site_url('hrms/admin/exit-v2/requests')) ?>"
  data-create-url="<?= esc(site_url('hrms/admin/exit-v2/cases/create')) ?>"
  data-task-url="<?= esc(site_url('hrms/admin/exit-v2/tasks')) ?>"
  data-proof-url="<?= esc(site_url('hrms/admin/exit-v2/proof')) ?>"
  data-templates-url="<?= esc(site_url('hrms/admin/exit-v2/task-templates')) ?>"
  data-can-create="<?= $canCreate ? '1' : '0' ?>"
  data-can-approve="<?= $canApprove ? '1' : '0' ?>"
  data-can-manage-tasks="<?= $canManageTasks ? '1' : '0' ?>"
  data-can-customize-tasks="<?= $canCustomizeTasks ? '1' : '0' ?>"
  data-can-manage-templates="<?= $canTemplates ? '1' : '0' ?>"
  data-can-complete="<?= $canComplete ? '1' : '0' ?>"
>
  <div class="exit2-shell" data-exit2-shell></div>

  <div class="exit2-overlay" data-exit2-overlay hidden></div>
  <aside class="exit2-drawer" data-exit2-drawer aria-hidden="true">
    <div class="exit2-drawer-head">
      <div>
        <span class="exit2-eyebrow" data-exit2-drawer-eyebrow>Exit Management</span>
        <h2 data-exit2-drawer-title>Details</h2>
        <p data-exit2-drawer-subtitle></p>
      </div>
      <button type="button" class="exit2-icon-btn" data-exit2-drawer-close aria-label="Close">
        <i data-lucide="x"></i>
      </button>
    </div>
    <div class="exit2-drawer-body" data-exit2-drawer-body></div>
    <div class="exit2-drawer-foot" data-exit2-drawer-foot></div>
  </aside>

  <div class="exit2-editor-overlay" data-exit2-editor-overlay hidden>
    <section class="exit2-editor" role="dialog" aria-modal="true" aria-labelledby="exit2EditorTitle">
      <div class="exit2-editor-header"><div><span class="exit2-eyebrow" data-exit2-editor-eyebrow>Offboarding</span><h2 id="exit2EditorTitle" data-exit2-editor-title>Task</h2><p data-exit2-editor-subtitle></p></div><button type="button" class="exit2-icon-btn" data-exit2-editor-close aria-label="Close task editor"><i data-lucide="x"></i></button></div>
      <div class="exit2-editor-content" data-exit2-editor-content></div>
      <div class="exit2-editor-footer" data-exit2-editor-footer></div>
    </section>
  </div>

  <div class="exit2-modal" data-exit2-confirm hidden>
    <div class="exit2-modal-card" role="dialog" aria-modal="true" aria-labelledby="exit2ConfirmTitle">
      <div class="exit2-modal-icon"><i data-lucide="shield-alert"></i></div>
      <h3 id="exit2ConfirmTitle" data-exit2-confirm-title>Confirm action</h3>
      <p data-exit2-confirm-copy></p>
      <label class="exit2-field" data-exit2-confirm-reason-wrap hidden>
        <span>Reason <b>*</b></span>
        <textarea class="exit2-textarea" rows="3" data-exit2-confirm-reason placeholder="Add a clear reason"></textarea>
      </label>
      <div class="exit2-modal-actions">
        <button type="button" class="exit2-btn" data-exit2-confirm-cancel>Cancel</button>
        <button type="button" class="exit2-btn primary" data-exit2-confirm-ok>Confirm</button>
      </div>
    </div>
  </div>
</section>
<script>
  window.HRMSExitV2 && window.HRMSExitV2.init();
</script>
