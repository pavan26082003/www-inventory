<?php
$dmsUi = isset($dms_ui) && $dms_ui instanceof \App\Services\Dms\DmsUiDataService
    ? $dms_ui
    : new \App\Services\Dms\DmsUiDataService();
$demo = isset($demo) && is_array($demo) ? $demo : $dmsUi->emptyPageData();
?>
<?php   ?>
<?php
$workflowPageData = isset($workflow_page_data) && is_array($workflow_page_data) ? $workflow_page_data : array();
$workflows = isset($demo['workflows']) && is_array($demo['workflows']) && !empty($demo['workflows']) ? $demo['workflows'] : $dmsUi->normalizeWorkflowRows((array) ($workflowPageData['workflows'] ?? array()));
$workflowStepsById = isset($workflowPageData['workflow_steps_by_id']) && is_array($workflowPageData['workflow_steps_by_id']) ? $workflowPageData['workflow_steps_by_id'] : array();
$engineStats = isset($workflowPageData['engine_stats']) && is_array($workflowPageData['engine_stats']) ? $workflowPageData['engine_stats'] : array();
$selected = !empty($workflows) ? $workflows[0] : array('id'=>0,'name'=>'Default Workflow','dept'=>'DMS','steps'=>0,'status'=>'active','applies'=>'All documents');
$selectedId = (int) ($selected['id'] ?? 0);
$selectedSteps = isset($workflowStepsById[$selectedId]) ? $workflowStepsById[$selectedId] : array();
?>
<section class="dms-page" data-dms-page="workflows">
<?= $dmsUi->pageHeader('Workflows', 'Workflow Engine', 'Configure sequential document approvals and monitor active workflow tasks.', '<button type="button" class="dms-btn dms-btn-primary" data-dms-toast="Use Settings & Logs to add advanced rules.">Workflow baseline active</button>'); ?>

<div class="dms-kpi-grid" style="margin-bottom:12px;">
    <div class="dms-stat-card"><strong><?= (int) ($engineStats['active_instances'] ?? 0); ?></strong><span>Active Instances</span></div>
    <div class="dms-stat-card dms-stat-card--warning"><strong><?= (int) ($engineStats['pending_tasks'] ?? 0); ?></strong><span>Pending Tasks</span></div>
    <div class="dms-stat-card dms-stat-card--danger"><strong><?= (int) ($engineStats['overdue_tasks'] ?? 0); ?></strong><span>Overdue Tasks</span></div>
    <div class="dms-stat-card dms-stat-card--success"><strong><?= (int) ($engineStats['completed_instances'] ?? 0); ?></strong><span>Completed</span></div>
</div>

<div class="dms-split" style="grid-template-columns:320px 1fr;">
    <div class="dms-section-card">
        <div class="dms-section-card-head">
            <h3 class="dms-section-card-title">Workflows</h3>
            <span style="font-size:11px;color:var(--dms-text-muted);"><?= count($workflows); ?> total</span>
        </div>
        <div class="dms-section-card-body is-scroll" style="padding:8px;">
            <?php foreach ($workflows as $i => $wf): ?>
            <button type="button" class="dms-btn dms-btn-ghost" style="width:100%;justify-content:flex-start;flex-direction:column;align-items:flex-start;padding:10px 12px;margin-bottom:4px;<?= $i === 0 ? 'background:var(--dms-primary-soft);' : ''; ?>" data-dms-workflow-select="<?= $dmsUi->escape($wf['id']); ?>">
                <strong style="font-size:13px;"><?= $dmsUi->escape($wf['name']); ?></strong>
                <span style="font-size:11px;color:var(--dms-text-muted);"><?= $dmsUi->escape($wf['dept']); ?> · <?= (int) $wf['steps']; ?> steps · <?= $dmsUi->chip($wf['status']); ?></span>
            </button>
            <?php endforeach; ?>
        </div>
    </div>

    <div>
        <div class="dms-section-card" data-dms-workflow-editor>
            <div class="dms-section-card-head">
                <div>
                    <h3 class="dms-section-card-title" data-dms-workflow-name><?= $dmsUi->escape((string) ($selected['name'] ?? $selected['workflow_name'] ?? 'Workflow')); ?></h3>
                    <p class="dms-section-card-desc">Applies to: <?= $dmsUi->escape((string) ($selected['applies'] ?? 'All documents')); ?></p>
                </div>
                <div style="display:flex;gap:6px;">
                    <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-workflow-duplicate>Duplicate</button>
                    <button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-workflow-save>Save</button>
                </div>
            </div>
            <div class="dms-section-card-body">
                <form data-dms-workflow-form onsubmit="return false;">
                    <div class="dms-grid-2" style="gap:12px;margin-bottom:16px;">
                        <label style="font-size:12px;font-weight:600;">Workflow name
                            <input type="text" class="dms-input" style="width:100%;margin-top:4px;" value="<?= $dmsUi->escape((string) ($selected['name'] ?? $selected['workflow_name'] ?? 'Workflow')); ?>" data-dms-field="workflow-name">
                        </label>
                        <label style="font-size:12px;font-weight:600;">Department
                            <select class="dms-select" style="width:100%;margin-top:4px;" data-dms-field="workflow-dept">
                                <?php foreach ($demo['departments'] as $dept): ?>
                                <option value="<?= $dmsUi->escape($dept); ?>"<?= $dept === (string) ($selected['dept'] ?? $selected['module_name'] ?? '') ? ' selected' : ''; ?>><?= $dmsUi->escape($dept); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    </div>
                    <label style="font-size:12px;font-weight:600;display:block;margin-bottom:12px;">Applies to document types
                        <input type="text" class="dms-input" style="width:100%;margin-top:4px;" value="<?= $dmsUi->escape((string) ($selected['applies'] ?? 'All documents')); ?>" data-dms-field="workflow-applies">
                    </label>
                    <label style="font-size:12px;font-weight:600;display:block;margin-bottom:16px;">Status
                        <select class="dms-select" style="width:100%;margin-top:4px;max-width:200px;" data-dms-field="workflow-status">
                            <option value="Active"<?= strtolower((string) ($selected['status'] ?? 'active')) === 'active' ? ' selected' : ''; ?>>Active</option>
                            <option value="Draft"<?= strtolower((string) ($selected['status'] ?? '')) === 'draft' ? ' selected' : ''; ?>>Draft</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </label>
                </form>
            </div>
        </div>

        <div class="dms-section-card">
            <div class="dms-section-card-head">
                <div>
                    <h3 class="dms-section-card-title">Approval steps</h3>
                    <p class="dms-section-card-desc">Sequential reviewers — drag to reorder (demo)</p>
                </div>
                <button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-workflow-add-step data-dms-toast="Step added (demo)">+ Add step</button>
            </div>
            <div class="dms-section-card-body" data-dms-workflow-steps>
                <?php
                $demoSteps = array();
                if (!empty($selectedSteps)) {
                    foreach ($selectedSteps as $wfStep) {
                        $demoSteps[] = array(
                            'order' => (int) ($wfStep['step_no'] ?? 1),
                            'role' => (string) ($wfStep['approver_role'] ?? $wfStep['approver_name'] ?? 'Approver'),
                            'action' => ucwords(str_replace('_', ' ', (string) ($wfStep['step_type'] ?? 'approval'))),
                            'sla' => ((int) ($wfStep['sla_hours'] ?? 24)) . ' hours',
                        );
                    }
                }
                if (empty($demoSteps)) {
                    $demoSteps = array(
                        array('order' => 1, 'role' => 'Document Creator', 'action' => 'Submit', 'sla' => '—'),
                        array('order' => 2, 'role' => 'Department Head', 'action' => 'Review & Approve', 'sla' => '2 business days'),
                        array('order' => 3, 'role' => 'DMS Admin', 'action' => 'Final publish', 'sla' => '1 business day'),
                    );
                }
                foreach ($demoSteps as $step):
                ?>
                <div class="dms-section-card" style="margin-bottom:8px;border-style:dashed;" data-dms-workflow-step>
                    <div style="display:flex;align-items:center;gap:12px;padding:12px 16px;">
                        <span style="width:28px;height:28px;border-radius:50%;background:var(--dms-primary-soft);color:var(--dms-primary);display:grid;place-items:center;font-weight:700;font-size:12px;"><?= (int) $step['order']; ?></span>
                        <div style="flex:1;">
                            <select class="dms-select" style="width:100%;max-width:280px;" data-dms-field="step-role">
                                <?php foreach ($demo['permission_roles'] as $role): ?>
                                <option value="<?= $dmsUi->escape($role); ?>"<?= $role === $step['role'] ? ' selected' : ''; ?>><?= $dmsUi->escape($role); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <p style="margin:4px 0 0;font-size:11px;color:var(--dms-text-muted);">Action: <?= $dmsUi->escape($step['action']); ?> · SLA: <?= $dmsUi->escape($step['sla']); ?></p>
                        </div>
                        <select class="dms-select" style="max-width:160px;" data-dms-field="step-action">
                            <option>Review &amp; Approve</option>
                            <option>Submit</option>
                            <option>Final publish</option>
                            <option>Compliance check</option>
                        </select>
                        <button type="button" class="dms-btn dms-btn-sm dms-btn-danger" data-dms-workflow-remove-step data-dms-toast="Step removed (demo)" aria-label="Remove step">&times;</button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
</section>
<script>
window.DMS_DEMO_DATA = window.DMS_DEMO_DATA || {};
window.DMS_DEMO_DATA.workflows = <?= json_encode(array_values($workflows)); ?>;
</script>
