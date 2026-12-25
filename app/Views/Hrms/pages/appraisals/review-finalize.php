<?php
/**
 * HRMS Appraisals — Unified Review & Finalize workspace.
 * Combines Approval Desk, HR Calibration, and Final Results into one assignment queue.
 * PHP 7.4.33 compatible. Existing write endpoints and permission checks are preserved.
 */
if (!function_exists('hrms_rf_e')) {
    function hrms_rf_e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

$baseUrl = rtrim(site_url(), '/');
$permissions = is_array($permissions ?? null) ? $permissions : array();
$roleKeys = is_array($role_keys ?? null) ? $role_keys : array();
if (!empty($role_key)) {
    $roleKeys[] = (string) $role_key;
}
$roleKeys = array_values(array_unique(array_filter(array_map(function ($key) {
    return strtolower(trim((string) $key));
}, $roleKeys))));

$isWorkflowAdmin = count(array_intersect($roleKeys, array('admin', 'brand_admin', 'owner', 'hr', 'hr_admin', 'human_resources', 'super_admin', 'hrms_admin'))) > 0
    || in_array('*', $permissions, true)
    || in_array('appraisals.manage', $permissions, true);

// Align with AppraisalBaseModel::canManage*FromContext — workflow admins keep stage authority
// even when their role also carries granular appraisals.* keys.
$canDepartment = $isWorkflowAdmin
    || in_array('*', $permissions, true)
    || in_array('appraisals.manage', $permissions, true)
    || in_array('appraisals.approvals.manage', $permissions, true)
    || in_array('appraisals.approvals.department.manage', $permissions, true);
$canManagement = $isWorkflowAdmin
    || in_array('*', $permissions, true)
    || in_array('appraisals.manage', $permissions, true)
    || in_array('appraisals.approvals.manage', $permissions, true)
    || in_array('appraisals.approvals.management.manage', $permissions, true);
$canCalibration = $isWorkflowAdmin
    || in_array('*', $permissions, true)
    || in_array('appraisals.manage', $permissions, true)
    || in_array('appraisals.calibration.manage', $permissions, true)
    || in_array('appraisals.calibration.adjust_rating', $permissions, true);
$canResults = $isWorkflowAdmin
    || in_array('*', $permissions, true)
    || in_array('appraisals.manage', $permissions, true)
    || in_array('appraisals.results.manage', $permissions, true)
    || in_array('appraisals.results.publish', $permissions, true);
$canOutcomes = $isWorkflowAdmin
    || in_array('*', $permissions, true)
    || in_array('appraisals.manage', $permissions, true)
    || in_array('appraisals.results.manage', $permissions, true)
    || in_array('appraisals.calibration.manage', $permissions, true)
    || in_array('appraisals.outcomes.manage', $permissions, true)
    || in_array('appraisals.outcomes.apply_salary', $permissions, true)
    || in_array('appraisals.outcomes.apply_job', $permissions, true);
$canBuildQueue = $canDepartment || $canManagement || $canCalibration;

$initialTab = strtolower(trim((string) ($_GET['tab'] ?? 'queue')));
// Legacy standalone-tab aliases → current Review & Finalize vocabulary.
if (in_array($initialTab, array('approval', 'appraisal-approval', 'appraisal-approval-desk'), true)) {
    $initialTab = 'queue';
    if (!isset($_GET['workflow_stage']) || trim((string) $_GET['workflow_stage']) === '') {
        $_GET['workflow_stage'] = 'department';
    }
} elseif (in_array($initialTab, array('calibration', 'appraisal-calibration'), true)) {
    $initialTab = 'queue';
    if (!isset($_GET['workflow_stage']) || trim((string) $_GET['workflow_stage']) === '') {
        $_GET['workflow_stage'] = 'calibration';
    }
} elseif (in_array($initialTab, array('final-results', 'appraisal-final-results'), true)) {
    $initialTab = 'results';
    if (!isset($_GET['workflow_stage']) || trim((string) $_GET['workflow_stage']) === '') {
        $_GET['workflow_stage'] = 'publish';
    }
}
if (in_array($initialTab, array('outcome-actions','appraisal-outcomes','actions'), true)) { $initialTab = 'outcomes'; }
if (!in_array($initialTab, array('queue', 'results', 'outcomes', 'letters'), true)) {
    $initialTab = 'queue';
}
if ((!$canResults && in_array($initialTab, array('results', 'letters'), true)) || (!$canOutcomes && $initialTab === 'outcomes')) {
    $initialTab = 'queue';
}
$initialCycleId = max(0, (int) ($_GET['cycle_id'] ?? 0));
$initialAssignmentId = max(0, (int) ($_GET['assignment_id'] ?? 0));
$initialCalibrationId = max(0, (int) ($_GET['calibration_id'] ?? 0));
$initialResultId = max(0, (int) ($_GET['result_id'] ?? 0));

// Normalize Dashboard / hash workflow_stage into RF queue filter keys.
$rawStage = strtolower(trim((string) ($_GET['workflow_stage'] ?? '')));
$stageAliasMap = array(
    'department' => 'department',
    'department_approval' => 'department',
    'dept' => 'department',
    'approval' => 'department',
    'calibration' => 'calibration',
    'hr_calibration' => 'calibration',
    'management' => 'management',
    'management_approval' => 'management',
    'publish' => 'publish',
    'ready_publish' => 'publish',
    'ready_to_publish' => 'publish',
    'final-results' => 'publish',
    'published' => 'published',
    'locked' => 'locked',
    'attention' => 'attention',
);
$initialStage = isset($stageAliasMap[$rawStage]) ? $stageAliasMap[$rawStage] : '';
if ($initialStage === '' && $initialResultId > 0 && $initialTab === 'results') {
    $initialStage = 'publish';
}
if ($initialStage !== '' && in_array($initialStage, array('publish', 'published'), true) && $initialResultId > 0 && $initialTab === 'queue') {
    // Prefer Results surface when deep-linking a result id at publish stages.
    $initialTab = 'results';
}

$endpoints = array(
    'approvalData' => $baseUrl . '/hrms/admin/appraisals/approval-desk-data',
    'approvalAction' => $baseUrl . '/hrms/admin/appraisals/approval-desk/action',
    'approvalBackfill' => $baseUrl . '/hrms/admin/appraisals/approval-desk/backfill',
    'calibrationData' => $baseUrl . '/hrms/admin/appraisals/calibration-data',
    'calibrationSave' => $baseUrl . '/hrms/admin/appraisals/calibration/save',
    'calibrationFinalize' => $baseUrl . '/hrms/admin/appraisals/calibration/finalize',
    // Phase 5A/5B calibration adjustment and bulk-result contracts.
    'calibrationAdjust' => $baseUrl . '/hrms/admin/appraisals/calibration/adjustments/propose',
    'calibrationAdjustmentHistory' => $baseUrl . '/hrms/admin/appraisals/calibration/adjustments/history',
    'resultsData' => $baseUrl . '/hrms/admin/appraisals/final-results-data',
    'resultsExport' => $baseUrl . '/hrms/admin/appraisals/final-results/export',
    'resultPublish' => $baseUrl . '/hrms/admin/appraisals/final-results/publish',
    'resultsBulkPublish' => $baseUrl . '/hrms/admin/appraisals/final-results/publish-bulk',
    'resultLock' => $baseUrl . '/hrms/admin/appraisals/final-results/lock',
    'letterGenerate' => $baseUrl . '/hrms/admin/appraisals/final-results/letters/generate',
    'lettersBulk' => $baseUrl . '/hrms/admin/appraisals/final-results/letters/generate-bulk',
    'outcomeData' => $baseUrl . '/hrms/admin/appraisals/outcome-actions-data',
    'outcomeSync' => $baseUrl . '/hrms/admin/appraisals/outcome-actions/sync',
    'outcomePrepare' => $baseUrl . '/hrms/admin/appraisals/outcome-actions/prepare',
    'outcomeApply' => $baseUrl . '/hrms/admin/appraisals/outcome-actions/apply',
    'outcomeRecord' => $baseUrl . '/hrms/admin/appraisals/outcome-actions/record',
    'notificationRead' => $baseUrl . '/hrms/admin/appraisals/notifications/read',
);
?>
<section
    class="erp-page appraisal-review-finalize-page"
    data-rf-page
    data-rf-route="review-finalize"
    data-rf-endpoints="<?= hrms_rf_e(json_encode($endpoints)); ?>"
    data-rf-can-department="<?= $canDepartment ? '1' : '0'; ?>"
    data-rf-can-management="<?= $canManagement ? '1' : '0'; ?>"
    data-rf-can-calibration="<?= $canCalibration ? '1' : '0'; ?>"
    data-rf-can-results="<?= $canResults ? '1' : '0'; ?>"
    data-rf-can-outcomes="<?= $canOutcomes ? '1' : '0'; ?>"
    data-rf-can-build="<?= $canBuildQueue ? '1' : '0'; ?>"
    data-rf-initial-tab="<?= hrms_rf_e($initialTab); ?>"
    data-rf-initial-cycle-id="<?= (int) $initialCycleId; ?>"
    data-rf-initial-assignment-id="<?= (int) $initialAssignmentId; ?>"
    data-rf-initial-calibration-id="<?= (int) $initialCalibrationId; ?>"
    data-rf-initial-result-id="<?= (int) $initialResultId; ?>"
    data-rf-initial-stage="<?= hrms_rf_e($initialStage); ?>"
>
<style>
.appraisal-review-finalize-page{--rf-workspace-h:49rem;gap:1rem;max-width:1440px;margin:0 auto;overflow-x:clip;font-family:"Outfit",var(--ems-font,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif)}
.appraisal-review-finalize-page *{min-width:0;box-sizing:border-box}
.appraisal-review-finalize-page button,.appraisal-review-finalize-page input,.appraisal-review-finalize-page select,.appraisal-review-finalize-page textarea{font:inherit}
.appraisal-review-finalize-page .rf-hero-copy{display:flex;align-items:flex-start;gap:.875rem}
.appraisal-review-finalize-page .rf-hero-icon,.appraisal-review-finalize-page .rf-kpi-icon,.appraisal-review-finalize-page .rf-person-icon,.appraisal-review-finalize-page .rf-event-icon{display:grid;place-items:center;flex:0 0 auto;border-radius:8px}
.appraisal-review-finalize-page .rf-hero-icon{width:2.5rem;height:2.5rem;color:var(--ems-purple);background:var(--ems-purple-soft)}
.appraisal-review-finalize-page .rf-tabs{display:flex;gap:.25rem;flex-wrap:wrap;padding:.25rem;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface-soft)}
.appraisal-review-finalize-page .rf-tab{min-height:2.15rem;padding:0 .8rem;border-radius:6px;background:transparent;color:var(--ems-muted);display:inline-flex;align-items:center;gap:.4rem;font-size:.78rem;font-weight:600}
.appraisal-review-finalize-page .rf-tab.is-active{background:var(--ems-surface);color:var(--ems-text-deep);box-shadow:var(--ems-shadow-card)}
.appraisal-review-finalize-page .erp-btn.warning{color:var(--ems-orange);border-color:var(--ems-orange);background:var(--ems-orange-soft)}
.appraisal-review-finalize-page .erp-btn.danger{color:var(--ems-red);border-color:var(--ems-red);background:var(--ems-red-soft)}
.appraisal-review-finalize-page .rf-view[hidden]{display:none!important}
.appraisal-review-finalize-page .rf-view{display:grid;gap:.875rem}
.appraisal-review-finalize-page .rf-kpi-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:.75rem}
.appraisal-review-finalize-page .rf-kpi{min-height:5rem;padding:.8rem .9rem;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card);display:grid;grid-template-columns:minmax(0,1fr) auto;gap:.35rem .65rem;align-items:start}
.appraisal-review-finalize-page .rf-kpi span{display:block;color:var(--ems-muted);font-size:.675rem;font-weight:600;text-transform:uppercase;letter-spacing:.04em}
.appraisal-review-finalize-page .rf-kpi strong{display:block;margin-top:.2rem;color:var(--ems-text-deep);font-size:1.35rem;font-weight:600;line-height:1}
.appraisal-review-finalize-page .rf-kpi small{grid-column:1/-1;color:var(--ems-muted);font-size:.72rem;font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.appraisal-review-finalize-page .rf-kpi-icon{width:2.25rem;height:2.25rem}
.appraisal-review-finalize-page .rf-tone-blue{color:var(--ems-blue);background:var(--ems-blue-soft)}
.appraisal-review-finalize-page .rf-tone-orange{color:var(--ems-orange);background:var(--ems-orange-soft)}
.appraisal-review-finalize-page .rf-tone-purple{color:var(--ems-purple);background:var(--ems-purple-soft)}
.appraisal-review-finalize-page .rf-tone-green{color:var(--ems-green);background:var(--ems-green-soft)}
.appraisal-review-finalize-page .rf-tone-red{color:var(--ems-red);background:var(--ems-red-soft)}
.appraisal-review-finalize-page .rf-toolbar{display:grid;grid-template-columns:minmax(210px,1.35fr) repeat(4,minmax(145px,.72fr)) auto auto;gap:.65rem;align-items:end;padding:.75rem;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface)}
.appraisal-review-finalize-page .rf-toolbar-meta{align-self:end;padding-bottom:.42rem;color:var(--ems-muted);font-size:.74rem;font-weight:600;white-space:nowrap}
.appraisal-review-finalize-page .rf-workspace{height:var(--rf-workspace-h);display:grid;grid-template-columns:minmax(330px,.75fr) minmax(0,1.55fr);gap:.875rem;align-items:stretch;overflow:hidden}
.appraisal-review-finalize-page .rf-panel{min-height:0;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card);overflow:hidden;display:flex;flex-direction:column}
.appraisal-review-finalize-page .rf-panel-head{flex:0 0 auto;padding:.75rem .85rem;border-bottom:1px solid var(--ems-border-light);background:var(--ems-surface-soft);display:flex;align-items:flex-start;justify-content:space-between;gap:.65rem}
.appraisal-review-finalize-page .rf-panel-head h2{margin:0;color:var(--ems-text-deep);font-size:.9rem;font-weight:600;display:flex;align-items:center;gap:.45rem}
.appraisal-review-finalize-page .rf-panel-head p{margin:.18rem 0 0;color:var(--ems-muted);font-size:.72rem;font-weight:500;line-height:1.4}
.appraisal-review-finalize-page .rf-panel-head-actions{display:flex;align-items:center;gap:.4rem}
.appraisal-review-finalize-page .rf-mobile-back{display:none}
.appraisal-review-finalize-page .rf-panel-body{min-height:0;flex:1;overflow-y:auto;overflow-x:hidden;padding:.75rem;scrollbar-width:thin;scrollbar-color:var(--ems-border-control) transparent;overscroll-behavior:contain}
.appraisal-review-finalize-page .rf-panel-body::-webkit-scrollbar{width:6px;height:6px}
.appraisal-review-finalize-page .rf-panel-body::-webkit-scrollbar-thumb{border-radius:5px;background:var(--ems-border-control-hover)}
.appraisal-review-finalize-page .rf-queue{display:grid;gap:.65rem;align-content:start}
.appraisal-review-finalize-page .rf-group{display:grid;gap:.45rem}
.appraisal-review-finalize-page .rf-group-head{display:flex;align-items:center;justify-content:space-between;gap:.55rem;padding:.15rem .1rem;color:var(--ems-text-deep);font-size:.77rem;font-weight:600}
.appraisal-review-finalize-page .rf-group-head span{color:var(--ems-muted);font-size:.68rem;font-weight:600}
.appraisal-review-finalize-page .rf-queue-card{width:100%;padding:.7rem;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface-soft);color:var(--ems-text-deep);display:grid;gap:.5rem;text-align:left;cursor:pointer;transition:border-color .15s ease,background .15s ease,box-shadow .15s ease}
.appraisal-review-finalize-page .rf-queue-card:hover,.appraisal-review-finalize-page .rf-queue-card.is-active{border-color:var(--ems-border-focus);background:var(--ems-surface);box-shadow:var(--ems-shadow-card)}
.appraisal-review-finalize-page .rf-queue-card.is-attention{border-color:var(--ems-orange)}
.appraisal-review-finalize-page .rf-card-top{display:flex;align-items:flex-start;justify-content:space-between;gap:.55rem}
.appraisal-review-finalize-page .rf-person{display:flex;align-items:flex-start;gap:.55rem}
.appraisal-review-finalize-page .rf-person-icon{width:2.15rem;height:2.15rem;color:var(--ems-blue);background:var(--ems-blue-soft)}
.appraisal-review-finalize-page .rf-person strong{display:block;color:var(--ems-text-deep);font-size:.82rem;font-weight:600;line-height:1.3}
.appraisal-review-finalize-page .rf-person span{display:block;margin-top:.1rem;color:var(--ems-muted);font-size:.69rem;font-weight:500;line-height:1.4}
.appraisal-review-finalize-page .rf-mini-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.35rem}
.appraisal-review-finalize-page .rf-card-due{display:flex;align-items:center;gap:.32rem;margin-top:.18rem;color:var(--ems-muted);font-size:.66rem;font-weight:500}
.appraisal-review-finalize-page .rf-card-due.is-overdue{color:var(--ems-red)}
.appraisal-review-finalize-page .rf-card-due.is-soon{color:var(--ems-orange)}
.appraisal-review-finalize-page .rf-mini{padding:.45rem .5rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface)}
.appraisal-review-finalize-page .rf-mini span{display:block;color:var(--ems-muted);font-size:.59rem;font-weight:600;text-transform:uppercase;letter-spacing:.03em}
.appraisal-review-finalize-page .rf-mini strong{display:block;margin-top:.12rem;color:var(--ems-text-deep);font-size:.69rem;font-weight:600;line-height:1.35;overflow-wrap:anywhere}
.appraisal-review-finalize-page .rf-chip{min-height:23px;padding:0 .48rem;border-radius:5px;display:inline-flex;align-items:center;gap:.3rem;font-size:.67rem;font-weight:600;white-space:nowrap}
.appraisal-review-finalize-page .rf-chip.blue{color:var(--ems-blue);background:var(--ems-blue-soft)}
.appraisal-review-finalize-page .rf-chip.green{color:var(--ems-green);background:var(--ems-green-soft)}
.appraisal-review-finalize-page .rf-chip.orange{color:var(--ems-orange);background:var(--ems-orange-soft)}
.appraisal-review-finalize-page .rf-chip.red{color:var(--ems-red);background:var(--ems-red-soft)}
.appraisal-review-finalize-page .rf-chip.purple{color:var(--ems-purple);background:var(--ems-purple-soft)}
.appraisal-review-finalize-page .rf-chip.slate{color:var(--ems-muted);background:var(--ems-surface-soft);border:1px solid var(--ems-border-light)}
.appraisal-review-finalize-page .rf-detail{display:grid;gap:.75rem;align-content:start;padding-bottom:1rem}
.appraisal-review-finalize-page .rf-context,.appraisal-review-finalize-page .rf-section,.appraisal-review-finalize-page .rf-decision{padding:.8rem;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface-soft);display:grid;gap:.65rem}
.appraisal-review-finalize-page .rf-context-head,.appraisal-review-finalize-page .rf-section-head{display:flex;align-items:flex-start;justify-content:space-between;gap:.65rem;flex-wrap:wrap}
.appraisal-review-finalize-page .rf-context h3,.appraisal-review-finalize-page .rf-section h3,.appraisal-review-finalize-page .rf-decision h3{margin:0;color:var(--ems-text-deep);font-size:.88rem;font-weight:600}
.appraisal-review-finalize-page .rf-help{margin:.15rem 0 0;color:var(--ems-muted);font-size:.71rem;font-weight:500;line-height:1.45}
.appraisal-review-finalize-page .rf-stat-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(125px,1fr));gap:.45rem}
.appraisal-review-finalize-page .rf-stat{padding:.55rem .6rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface)}
.appraisal-review-finalize-page .rf-stat span{display:block;color:var(--ems-muted);font-size:.6rem;font-weight:600;text-transform:uppercase;letter-spacing:.03em}
.appraisal-review-finalize-page .rf-stat strong{display:block;margin-top:.15rem;color:var(--ems-text-deep);font-size:.74rem;font-weight:600;line-height:1.35;overflow-wrap:anywhere}
.appraisal-review-finalize-page .rf-stage-rail{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:.35rem}
.appraisal-review-finalize-page .rf-stage{position:relative;padding:.48rem .35rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface);display:grid;gap:.18rem;text-align:center}
.appraisal-review-finalize-page .rf-stage span{color:var(--ems-muted);font-size:.57rem;font-weight:600;line-height:1.25}
.appraisal-review-finalize-page .rf-stage strong{color:var(--ems-text-deep);font-size:.62rem;font-weight:600}
.appraisal-review-finalize-page .rf-stage.done{border-color:var(--ems-green);background:var(--ems-green-soft)}
.appraisal-review-finalize-page .rf-stage.current{border-color:var(--ems-blue);background:var(--ems-blue-soft)}
.appraisal-review-finalize-page .rf-stage.problem,.appraisal-review-finalize-page .rf-stage.sent-back{border-color:var(--ems-orange);background:var(--ems-orange-soft)}
.appraisal-review-finalize-page .rf-stage.failed{border-color:var(--ems-red);background:var(--ems-red-soft)}
.appraisal-review-finalize-page .rf-stage.skipped{border-style:dashed;color:var(--ems-muted);background:var(--ems-surface-soft)}
.appraisal-review-finalize-page .rf-score-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:.45rem}
.appraisal-review-finalize-page .rf-score{padding:.6rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface)}
.appraisal-review-finalize-page .rf-score:last-child{border-color:var(--ems-border-focus);background:var(--ems-primary-soft)}
.appraisal-review-finalize-page .rf-score span{display:block;color:var(--ems-muted);font-size:.59rem;font-weight:600;text-transform:uppercase;letter-spacing:.03em}
.appraisal-review-finalize-page .rf-score strong{display:block;margin-top:.15rem;color:var(--ems-text-deep);font-size:.88rem;font-weight:600}
.appraisal-review-finalize-page .rf-two{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.55rem}
.appraisal-review-finalize-page .rf-list{display:grid;gap:.45rem}
.appraisal-review-finalize-page .rf-note,.appraisal-review-finalize-page .rf-answer,.appraisal-review-finalize-page .rf-reco,.appraisal-review-finalize-page .rf-event,.appraisal-review-finalize-page .rf-letter,.appraisal-review-finalize-page .rf-action-request{padding:.65rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface);display:grid;gap:.28rem}
.appraisal-review-finalize-page .rf-note h4,.appraisal-review-finalize-page .rf-answer strong,.appraisal-review-finalize-page .rf-reco strong,.appraisal-review-finalize-page .rf-letter strong,.appraisal-review-finalize-page .rf-action-request strong{margin:0;color:var(--ems-text-deep);font-size:.76rem;font-weight:600}
.appraisal-review-finalize-page .rf-note p,.appraisal-review-finalize-page .rf-answer p,.appraisal-review-finalize-page .rf-reco p,.appraisal-review-finalize-page .rf-event p,.appraisal-review-finalize-page .rf-letter span,.appraisal-review-finalize-page .rf-action-request span{margin:0;color:var(--ems-muted);font-size:.7rem;font-weight:500;line-height:1.48;white-space:pre-wrap;overflow-wrap:anywhere}
.appraisal-review-finalize-page .rf-event{grid-template-columns:auto minmax(0,1fr);align-items:start}
.appraisal-review-finalize-page .rf-event-icon{width:1.8rem;height:1.8rem;color:var(--ems-purple);background:var(--ems-purple-soft)}
.appraisal-review-finalize-page .rf-event strong,.appraisal-review-finalize-page .rf-event span{display:block;color:var(--ems-text-deep);font-size:.72rem;font-weight:600}
.appraisal-review-finalize-page .rf-event span{margin-top:.1rem;color:var(--ems-muted);font-size:.66rem;font-weight:500}
.appraisal-review-finalize-page .rf-section-head h4{margin:0}
.appraisal-review-finalize-page .rf-file-list{display:flex;flex-wrap:wrap;gap:.35rem}
.appraisal-review-finalize-page .rf-file{display:inline-flex;align-items:center;gap:.3rem;min-height:1.9rem;padding:0 .55rem;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-surface);color:var(--ems-blue);font-size:.68rem;font-weight:600}
.appraisal-review-finalize-page .rf-breakdown{display:grid;gap:.2rem}
.appraisal-review-finalize-page .rf-break-row{display:grid;grid-template-columns:minmax(0,1fr) 5rem 5rem;gap:.6rem;align-items:center;padding:.45rem 0;border-bottom:1px solid var(--ems-border-light)}
.appraisal-review-finalize-page .rf-break-row:last-child{border-bottom:0}
.appraisal-review-finalize-page .rf-break-row span{color:var(--ems-muted);font-size:.68rem;font-weight:600}
.appraisal-review-finalize-page .rf-break-row progress{width:100%;height:.42rem;accent-color:var(--ems-blue)}
.appraisal-review-finalize-page .rf-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.55rem}
.appraisal-review-finalize-page .rf-decision-groups{display:grid;gap:.6rem}
.appraisal-review-finalize-page .rf-decision-group{padding:.65rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface);display:grid;gap:.55rem}
.appraisal-review-finalize-page .rf-decision-group h4{margin:0;color:var(--ems-text-deep);font-size:.76rem;font-weight:600}
.appraisal-review-finalize-page .rf-actions{display:flex;align-items:center;justify-content:flex-end;gap:.45rem;flex-wrap:wrap}
.appraisal-review-finalize-page .rf-action-summary{margin-right:auto;color:var(--ems-muted);font-size:.69rem;font-weight:500}
.appraisal-review-finalize-page .rf-decision{border-color:var(--ems-border-card);background:var(--ems-surface);box-shadow:var(--ems-shadow-card)}
.appraisal-review-finalize-page .rf-disclosure{border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface);overflow:hidden}
.appraisal-review-finalize-page .rf-disclosure summary{list-style:none;padding:.72rem .8rem;display:flex;align-items:center;justify-content:space-between;gap:.7rem;cursor:pointer;background:var(--ems-surface-soft)}
.appraisal-review-finalize-page .rf-disclosure summary::-webkit-details-marker{display:none}
.appraisal-review-finalize-page .rf-disclosure-title{display:flex;align-items:flex-start;gap:.5rem}
.appraisal-review-finalize-page .rf-disclosure-title strong{display:block;color:var(--ems-text-deep);font-size:.78rem;font-weight:600}
.appraisal-review-finalize-page .rf-disclosure-title span{display:block;margin-top:.1rem;color:var(--ems-muted);font-size:.68rem;font-weight:500}
.appraisal-review-finalize-page .rf-disclosure-chevron{color:var(--ems-muted);transition:transform .15s ease}
.appraisal-review-finalize-page .rf-disclosure[open] .rf-disclosure-chevron{transform:rotate(180deg)}
.appraisal-review-finalize-page .rf-disclosure-body{padding:.75rem;display:grid;gap:.6rem;border-top:1px solid var(--ems-border-light)}
.appraisal-review-finalize-page .rf-state{min-height:11rem;padding:1.5rem 1rem;border:1px dashed var(--ems-border-control);border-radius:8px;background:var(--ems-surface-soft);display:grid;gap:.4rem;place-items:center;text-align:center}
.appraisal-review-finalize-page .rf-state strong{color:var(--ems-text-deep);font-size:.86rem;font-weight:600}
.appraisal-review-finalize-page .rf-state p{max-width:29rem;margin:0;color:var(--ems-muted);font-size:.75rem;font-weight:500;line-height:1.5}
.appraisal-review-finalize-page .rf-bulk-bar{display:flex;align-items:center;gap:.55rem;flex-wrap:wrap;padding:.75rem;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface)}
.appraisal-review-finalize-page .rf-bulk-copy{margin-right:auto;color:var(--ems-muted);font-size:.75rem;font-weight:500}
.appraisal-review-finalize-page .rf-bulk-copy strong{color:var(--ems-text-deep)}
.appraisal-review-finalize-page .rf-table-card{border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card);overflow:hidden}
.appraisal-review-finalize-page .rf-table-wrap{overflow:auto}
.appraisal-review-finalize-page .rf-table{width:100%;min-width:760px;border-collapse:collapse}
.appraisal-review-finalize-page .rf-table th,.appraisal-review-finalize-page .rf-table td{padding:.72rem .75rem;border-bottom:1px solid var(--ems-border-light);text-align:left;font-size:.75rem;font-weight:500;vertical-align:middle}
.appraisal-review-finalize-page .rf-table th{background:var(--ems-surface-soft);color:var(--ems-muted);font-size:.65rem;font-weight:600;text-transform:uppercase;letter-spacing:.04em}
.appraisal-review-finalize-page .rf-table tr:last-child td{border-bottom:0}
.appraisal-review-finalize-page .rf-table tr.is-selected td{background:var(--ems-primary-soft)}
.appraisal-review-finalize-page .rf-check{width:1rem;height:1rem;accent-color:var(--ems-blue)}
.appraisal-review-finalize-page .rf-letter-toolbar{display:grid;grid-template-columns:minmax(220px,1fr) minmax(150px,.55fr) minmax(150px,.55fr) auto;gap:.65rem;align-items:end;padding:.75rem;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface)}
.appraisal-review-finalize-page .rf-letter-grid{display:grid;grid-template-columns:minmax(0,1.35fr) minmax(280px,.65fr);gap:.875rem}
.appraisal-review-finalize-page .rf-batch-summary{padding:.85rem;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card);display:grid;gap:.65rem}
.appraisal-review-finalize-page .rf-batch-summary[hidden]{display:none!important}
.appraisal-review-finalize-page .rf-batch-head{display:flex;align-items:flex-start;justify-content:space-between;gap:.75rem;flex-wrap:wrap}
.appraisal-review-finalize-page .rf-batch-head h3{margin:0;color:var(--ems-text-deep);font-size:.86rem;font-weight:600}
.appraisal-review-finalize-page .rf-batch-outcomes{display:grid;gap:.4rem;max-height:16rem;overflow:auto}
.appraisal-review-finalize-page .rf-batch-row{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:.6rem;padding:.55rem .6rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface-soft)}
.appraisal-review-finalize-page .rf-batch-row strong{display:block;color:var(--ems-text-deep);font-size:.73rem;font-weight:600}
.appraisal-review-finalize-page .rf-batch-row span{display:block;margin-top:.12rem;color:var(--ems-muted);font-size:.67rem;font-weight:500;line-height:1.4}
.appraisal-review-finalize-page .rf-adjust-preview{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.45rem}
.appraisal-review-finalize-page .rf-letter-summary{display:grid;gap:.65rem;padding:1rem;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card)}
.appraisal-review-finalize-page .rf-letter-summary h2{margin:0;color:var(--ems-text-deep);font-size:.95rem;font-weight:600}
.appraisal-review-finalize-page .rf-policy-list{display:grid;gap:.45rem}
.appraisal-review-finalize-page .rf-policy{padding:.6rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface-soft);display:flex;align-items:flex-start;gap:.5rem}
.appraisal-review-finalize-page .rf-policy strong{display:block;color:var(--ems-text-deep);font-size:.74rem;font-weight:600}
.appraisal-review-finalize-page .rf-policy span{display:block;margin-top:.1rem;color:var(--ems-muted);font-size:.68rem;font-weight:500;line-height:1.45}
.appraisal-review-finalize-page.rf-busy{opacity:.65;pointer-events:none}
.appraisal-review-finalize-page .rf-modal-overlay{position:fixed;inset:0;z-index:var(--ems-drawer-z,2600);padding:1rem;background:var(--ems-backdrop-bg);display:grid;place-items:center}
.appraisal-review-finalize-page .rf-modal-overlay[hidden]{display:none!important}
.appraisal-review-finalize-page .rf-modal{width:min(580px,100%);max-height:min(88vh,760px);overflow:hidden;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card-hover);display:flex;flex-direction:column}
.appraisal-review-finalize-page .rf-modal-head,.appraisal-review-finalize-page .rf-modal-foot{padding:.8rem .9rem;background:var(--ems-surface-soft);display:flex;align-items:center;justify-content:space-between;gap:.65rem}
.appraisal-review-finalize-page .rf-modal-head{border-bottom:1px solid var(--ems-border-light)}
.appraisal-review-finalize-page .rf-modal-foot{border-bottom:0;border-top:1px solid var(--ems-border-light);justify-content:flex-end}
.appraisal-review-finalize-page .rf-modal-head h3{margin:0;color:var(--ems-text-deep);font-size:.9rem;font-weight:600}
.appraisal-review-finalize-page .rf-modal-head p{margin:.15rem 0 0;color:var(--ems-muted);font-size:.7rem;font-weight:500}
.appraisal-review-finalize-page .rf-modal-body{padding:.9rem;overflow-y:auto;display:grid;gap:.65rem}
.appraisal-review-finalize-page .rf-toast{position:fixed;right:1rem;bottom:1rem;z-index:var(--ems-toast-z,2800);max-width:min(360px,calc(100vw - 2rem));padding:.7rem .85rem;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);color:var(--ems-text-deep);box-shadow:var(--ems-shadow-card);font-size:.75rem;font-weight:600;transform:translateY(1rem);opacity:0;pointer-events:none;transition:opacity .18s ease,transform .18s ease}
.appraisal-review-finalize-page .rf-toast.is-visible{opacity:1;transform:translateY(0)}
.appraisal-review-finalize-page .rf-toast.is-error{border-color:var(--ems-red);color:var(--ems-red)}

.appraisal-review-finalize-page .rf-mode-grid{grid-template-columns:repeat(4,minmax(0,1fr))}
.appraisal-review-finalize-page button.rf-kpi{appearance:none;text-align:left;cursor:pointer;width:100%}
.appraisal-review-finalize-page button.rf-kpi.is-active{border-color:var(--ems-purple);box-shadow:var(--ems-shadow-card-hover)}
.appraisal-review-finalize-page .rf-filter-disclosure{border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);overflow:hidden}
.appraisal-review-finalize-page .rf-filter-disclosure>summary{list-style:none;cursor:pointer;display:flex;align-items:center;justify-content:space-between;gap:.75rem;padding:.72rem .85rem;color:var(--ems-text-deep);font-size:.76rem;font-weight:600}
.appraisal-review-finalize-page .rf-filter-disclosure>summary::-webkit-details-marker{display:none}
.appraisal-review-finalize-page .rf-filter-disclosure>summary>span:first-child{display:flex;align-items:center;gap:.45rem}
.appraisal-review-finalize-page .rf-filter-disclosure .rf-toolbar{border:0;border-top:1px solid var(--ems-border-light);border-radius:0;box-shadow:none}
.appraisal-review-finalize-page .rf-more-menu{position:relative}
.appraisal-review-finalize-page .rf-more-menu>summary{list-style:none;cursor:pointer}
.appraisal-review-finalize-page .rf-more-menu>summary::-webkit-details-marker{display:none}
.appraisal-review-finalize-page .rf-more-menu-panel{position:absolute;right:0;top:calc(100% + .35rem);z-index:40;min-width:220px;padding:.4rem;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card-hover);display:grid;gap:.3rem}
.appraisal-review-finalize-page .rf-more-menu-panel .erp-btn{justify-content:flex-start;width:100%}
.appraisal-review-finalize-page .rf-stage-banner{padding:.8rem .9rem;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface-soft);display:flex;justify-content:space-between;gap:.75rem;align-items:flex-start}
.appraisal-review-finalize-page .rf-stage-banner h3{margin:0;color:var(--ems-text-deep);font-size:.95rem;font-weight:650}
.appraisal-review-finalize-page .rf-stage-banner p{margin:.2rem 0 0;color:var(--ems-muted);font-size:.74rem;line-height:1.45}
.appraisal-review-finalize-page .rf-outcome-hero{display:grid;grid-template-columns:minmax(0,1.2fr) repeat(3,minmax(120px,.55fr));gap:.6rem;align-items:stretch}
.appraisal-review-finalize-page .rf-outcome-primary,.appraisal-review-finalize-page .rf-outcome-metric{padding:.8rem;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface)}
.appraisal-review-finalize-page .rf-outcome-primary strong{font-size:1.55rem;color:var(--ems-text-deep)}
.appraisal-review-finalize-page .rf-outcome-primary span,.appraisal-review-finalize-page .rf-outcome-metric span{display:block;color:var(--ems-muted);font-size:.68rem;text-transform:uppercase;letter-spacing:.04em;font-weight:600}
.appraisal-review-finalize-page .rf-outcome-metric strong{display:block;margin-top:.2rem;color:var(--ems-text-deep);font-size:.95rem}
.appraisal-review-finalize-page .rf-review-section{display:grid;gap:.55rem}
.appraisal-review-finalize-page .rf-review-section+.rf-review-section{margin-top:.8rem;padding-top:.8rem;border-top:1px solid var(--ems-border-light)}
.appraisal-review-finalize-page .rf-review-question{padding:.7rem;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface-soft)}
.appraisal-review-finalize-page .rf-review-question>strong{display:block;color:var(--ems-text-deep);font-size:.76rem}
.appraisal-review-finalize-page .rf-review-compare{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.55rem;margin-top:.5rem}
.appraisal-review-finalize-page .rf-review-answer{padding:.6rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface)}
.appraisal-review-finalize-page .rf-review-answer span{display:block;color:var(--ems-muted);font-size:.66rem;font-weight:600;text-transform:uppercase}
.appraisal-review-finalize-page .rf-review-answer p{margin:.25rem 0 0;color:var(--ems-text);font-size:.74rem;line-height:1.45}
.appraisal-review-finalize-page .rf-timeline{display:grid;gap:.55rem}
.appraisal-review-finalize-page .rf-timeline-item{display:grid;grid-template-columns:auto minmax(0,1fr);gap:.55rem;align-items:start}
.appraisal-review-finalize-page .rf-timeline-dot{width:.55rem;height:.55rem;margin-top:.35rem;border-radius:50%;background:var(--ems-purple)}
.appraisal-review-finalize-page .rf-timeline-item strong{display:block;color:var(--ems-text-deep);font-size:.75rem}
.appraisal-review-finalize-page .rf-timeline-item span,.appraisal-review-finalize-page .rf-timeline-item p{display:block;margin:.15rem 0 0;color:var(--ems-muted);font-size:.7rem;line-height:1.4}
@media(max-width:980px){.appraisal-review-finalize-page .rf-outcome-hero{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:680px){.appraisal-review-finalize-page .rf-mode-grid,.appraisal-review-finalize-page .rf-outcome-hero,.appraisal-review-finalize-page .rf-review-compare{grid-template-columns:1fr}}
@media(max-width:1240px){.appraisal-review-finalize-page .rf-kpi-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.appraisal-review-finalize-page .rf-score-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.appraisal-review-finalize-page .rf-toolbar,.appraisal-review-finalize-page .rf-letter-toolbar{grid-template-columns:repeat(3,minmax(0,1fr))}.appraisal-review-finalize-page .rf-stage-rail{grid-template-columns:repeat(4,minmax(0,1fr))}}
@media(max-width:980px){.appraisal-review-finalize-page{--rf-workspace-h:auto}.appraisal-review-finalize-page .rf-workspace{height:auto;grid-template-columns:1fr;overflow:visible}.appraisal-review-finalize-page .rf-panel{min-height:30rem}.appraisal-review-finalize-page .rf-panel-body{max-height:38rem}.appraisal-review-finalize-page .rf-two,.appraisal-review-finalize-page .rf-letter-grid{grid-template-columns:1fr}.appraisal-review-finalize-page .rf-workspace.is-detail-mode .rf-panel:first-child{display:none}.appraisal-review-finalize-page .rf-workspace:not(.is-detail-mode) .rf-panel:last-child{display:none}.appraisal-review-finalize-page .rf-mobile-back{display:inline-flex}}
@media(max-width:680px){.appraisal-review-finalize-page .rf-kpi-grid,.appraisal-review-finalize-page .rf-toolbar,.appraisal-review-finalize-page .rf-letter-toolbar,.appraisal-review-finalize-page .rf-score-grid,.appraisal-review-finalize-page .rf-form-grid,.appraisal-review-finalize-page .rf-stage-rail,.appraisal-review-finalize-page .rf-adjust-preview{grid-template-columns:1fr}.appraisal-review-finalize-page .rf-mini-grid{grid-template-columns:1fr}.appraisal-review-finalize-page .rf-break-row{grid-template-columns:1fr}.appraisal-review-finalize-page .rf-toolbar-meta{padding:0}.appraisal-review-finalize-page .rf-actions{justify-content:stretch}.appraisal-review-finalize-page .rf-actions .erp-btn,.appraisal-review-finalize-page .rf-actions .erp-select{width:100%}.appraisal-review-finalize-page .rf-bulk-bar .erp-btn,.appraisal-review-finalize-page .rf-bulk-bar .erp-select{width:100%}.appraisal-review-finalize-page .rf-tab{flex:1;justify-content:center}}
.appraisal-review-finalize-page .rf-outcome-toolbar{display:grid;grid-template-columns:minmax(220px,1.25fr) minmax(160px,.8fr) minmax(160px,.8fr) minmax(160px,.8fr) auto auto;gap:.65rem;align-items:end;padding:.8rem;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card)}
.appraisal-review-finalize-page .rf-outcome-table{width:100%;border-collapse:collapse;min-width:860px}
.appraisal-review-finalize-page .rf-outcome-table th,.appraisal-review-finalize-page .rf-outcome-table td{padding:.72rem .75rem;border-bottom:1px solid var(--ems-border-light);text-align:left;vertical-align:middle;font-size:.78rem}
.appraisal-review-finalize-page .rf-outcome-table th{color:var(--ems-muted);background:var(--ems-surface-soft);font-size:.67rem;font-weight:600;text-transform:uppercase;letter-spacing:.04em}
.appraisal-review-finalize-page .rf-outcome-table tr:last-child td{border-bottom:0}
.appraisal-review-finalize-page .rf-outcome-employee{display:grid;gap:.14rem}.appraisal-review-finalize-page .rf-outcome-employee strong{color:var(--ems-text-deep);font-weight:600}.appraisal-review-finalize-page .rf-outcome-employee span{color:var(--ems-muted);font-size:.7rem}
.appraisal-review-finalize-page .rf-outcome-drawer-overlay{position:fixed;inset:0;z-index:90;background:var(--ems-overlay-bg);display:flex;justify-content:flex-end}.appraisal-review-finalize-page .rf-outcome-drawer-overlay[hidden]{display:none!important}
.appraisal-review-finalize-page .rf-outcome-drawer{width:min(820px,100vw);height:100%;background:var(--ems-surface);border-left:1px solid var(--ems-border-card);box-shadow:var(--ems-shadow-float,var(--ems-shadow-card));display:flex;flex-direction:column}
.appraisal-review-finalize-page .rf-outcome-drawer-head{padding:1rem 1.1rem;border-bottom:1px solid var(--ems-border-light);display:flex;justify-content:space-between;gap:1rem;align-items:flex-start}.appraisal-review-finalize-page .rf-outcome-drawer-head h3{margin:0;color:var(--ems-text-deep);font-size:1.05rem;font-weight:600}.appraisal-review-finalize-page .rf-outcome-drawer-head p{margin:.2rem 0 0;color:var(--ems-muted);font-size:.75rem}
.appraisal-review-finalize-page .rf-outcome-drawer-body{flex:1;min-height:0;overflow-y:auto;padding:1rem;display:grid;gap:.8rem;align-content:start}
.appraisal-review-finalize-page .rf-outcome-package-head{padding:.85rem;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface-soft);display:grid;grid-template-columns:minmax(0,1fr) auto;gap:.75rem;align-items:start}.appraisal-review-finalize-page .rf-outcome-package-head h4{margin:0;color:var(--ems-text-deep);font-size:.95rem;font-weight:600}.appraisal-review-finalize-page .rf-outcome-package-head p{margin:.2rem 0 0;color:var(--ems-muted);font-size:.72rem;line-height:1.45}
.appraisal-review-finalize-page .rf-outcome-item{border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);overflow:hidden}.appraisal-review-finalize-page .rf-outcome-item-head{padding:.75rem .85rem;border-bottom:1px solid var(--ems-border-light);background:var(--ems-surface-soft);display:flex;justify-content:space-between;gap:.75rem;align-items:flex-start}.appraisal-review-finalize-page .rf-outcome-item-head strong{display:block;color:var(--ems-text-deep);font-size:.84rem;font-weight:600}.appraisal-review-finalize-page .rf-outcome-item-head small{display:block;margin-top:.12rem;color:var(--ems-muted);font-size:.69rem}.appraisal-review-finalize-page .rf-outcome-item-body{padding:.85rem;display:grid;gap:.7rem}
.appraisal-review-finalize-page .rf-outcome-before-after{display:grid;grid-template-columns:1fr 1fr;gap:.55rem}.appraisal-review-finalize-page .rf-outcome-snapshot{padding:.65rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface-soft);display:grid;gap:.25rem}.appraisal-review-finalize-page .rf-outcome-snapshot span{color:var(--ems-muted);font-size:.65rem;font-weight:600;text-transform:uppercase}.appraisal-review-finalize-page .rf-outcome-snapshot strong{color:var(--ems-text-deep);font-size:.85rem;font-weight:600}
.appraisal-review-finalize-page .rf-outcome-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.6rem}.appraisal-review-finalize-page .rf-outcome-form .rf-full{grid-column:1/-1}
.appraisal-review-finalize-page .rf-outcome-actions{display:flex;gap:.45rem;justify-content:flex-end;flex-wrap:wrap;padding-top:.15rem}.appraisal-review-finalize-page .rf-outcome-event-list{display:grid;gap:.45rem}.appraisal-review-finalize-page .rf-outcome-event{padding:.6rem .7rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface-soft);display:grid;grid-template-columns:minmax(0,1fr) auto;gap:.6rem}.appraisal-review-finalize-page .rf-outcome-event strong{color:var(--ems-text-deep);font-size:.75rem;font-weight:600}.appraisal-review-finalize-page .rf-outcome-event span{color:var(--ems-muted);font-size:.68rem}
@media(max-width:1050px){.appraisal-review-finalize-page .rf-outcome-toolbar{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:720px){.appraisal-review-finalize-page .rf-outcome-toolbar,.appraisal-review-finalize-page .rf-outcome-form,.appraisal-review-finalize-page .rf-outcome-before-after{grid-template-columns:1fr}.appraisal-review-finalize-page .rf-outcome-form .rf-full{grid-column:auto}.appraisal-review-finalize-page .rf-outcome-drawer{width:100vw}}

</style>

<header class="erp-page-hero">
    <div class="erp-page-hero-copy rf-hero-copy">
        <span class="rf-hero-icon"><i data-lucide="shield-check"></i></span>
        <div>
            <span class="erp-page-eyebrow">APPRAISALS</span>
            <h1 class="erp-page-title">Review &amp; Finalize</h1>
            <p class="erp-page-desc">Approve, calibrate, finalize, publish, and close each employee appraisal from one continuous workspace.</p>
        </div>
    </div>
    <div class="erp-page-actions">
        <details class="rf-more-menu">
            <summary class="erp-btn"><i data-lucide="ellipsis"></i> More</summary>
            <div class="rf-more-menu-panel">
                <?php if ($canResults): ?><button type="button" class="erp-btn ghost" data-rf-export><i data-lucide="download"></i> Export Results</button><?php endif; ?>
                <?php if ($canOutcomes): ?><button type="button" class="erp-btn ghost" data-rf-outcome-sync><i data-lucide="refresh-ccw"></i> Sync Approved Outcomes</button><?php endif; ?>
                <?php if ($canBuildQueue): ?><button type="button" class="erp-btn ghost" data-rf-build><i data-lucide="list-restart"></i> Workflow Recovery</button><?php endif; ?>
            </div>
        </details>
        <button type="button" class="erp-btn primary" data-rf-reload><i data-lucide="refresh-cw"></i> Refresh</button>
    </div>

</header>

<nav class="rf-tabs" aria-label="Review and finalize workspace">
    <button type="button" class="rf-tab is-active" data-rf-tab="queue"><i data-lucide="list-checks"></i> Workflow Queue</button>
    <?php if ($canResults): ?><button type="button" class="rf-tab" data-rf-tab="results"><i data-lucide="badge-check"></i> Final Results</button><?php endif; ?>
    <?php if ($canOutcomes): ?><button type="button" class="rf-tab" data-rf-tab="outcomes"><i data-lucide="briefcase-business"></i> Outcome Actions</button><?php endif; ?>
    <?php if ($canResults): ?><button type="button" class="rf-tab" data-rf-tab="letters"><i data-lucide="files"></i> Letter Center</button><?php endif; ?>
</nav>

<section class="rf-view" data-rf-view="queue">
    <section class="rf-kpi-grid rf-mode-grid" data-rf-kpis aria-live="polite">
        <button type="button" class="rf-kpi is-active" data-rf-mode="needs"><div><span>Loading</span><strong>—</strong></div><span class="rf-kpi-icon rf-tone-blue"><i data-lucide="loader-circle"></i></span><small>Preparing your actionable workflow.</small></button>
    </section>

    <details class="rf-filter-disclosure">
        <summary><span><i data-lucide="sliders-horizontal"></i> Search &amp; Advanced Filters</span><span class="rf-toolbar-meta"><span data-rf-count>0</span> employees shown</span></summary>
        <form class="rf-toolbar" data-rf-filter>
            <label class="erp-field"><span>Search employee</span><input class="erp-input" type="search" name="q" placeholder="Employee, code, department, cycle…" autocomplete="off"></label>
            <label class="erp-field"><span>Cycle</span><select class="erp-select" name="cycle_id" data-rf-cycle><option value="">All cycles</option></select></label>
            <label class="erp-field"><span>Workflow stage</span><select class="erp-select" name="stage"><option value="all">All stages</option><option value="department">Department Approval</option><option value="calibration">HR Calibration</option><option value="management">Management Approval</option><option value="publish">Ready to Publish</option><option value="published">Published</option><option value="locked">Locked</option><option value="attention">Needs Attention</option></select></label>
            <label class="erp-field"><span>Status</span><select class="erp-select" name="status"><option value="all">All statuses</option><option value="pending">Pending</option><option value="sent_back">Sent Back</option><option value="rejected">Rejected</option><option value="finalized">Finalized</option><option value="published">Published</option><option value="locked">Locked</option></select></label>
            <label class="erp-field"><span>Sort by</span><select class="erp-select" name="sort"><option value="priority">Stage priority</option><option value="due">Due date</option><option value="employee">Employee name</option><option value="department">Department</option></select></label>
            <button type="submit" class="erp-btn primary"><i data-lucide="filter"></i> Apply</button>
            <button type="button" class="erp-btn" data-rf-clear><i data-lucide="x"></i> Clear</button>
        </form>
    </details>

    <section class="rf-workspace" data-rf-workspace>
        <article class="rf-panel">
            <div class="rf-panel-head">
                <div><h2><i data-lucide="users-round"></i> Unified Workflow Queue</h2><p>Every employee appears once at the next required stage.</p></div>
                <span class="rf-chip slate" data-rf-scope>Scoped queue</span>
            </div>
            <div class="rf-panel-body"><div class="rf-queue" data-rf-queue><?= view('Hrms/partials/route-loader', ['loader_compact' => true, 'loader_label' => 'Loading queue']); ?></div></div>
        </article>

        <article class="rf-panel">
            <div class="rf-panel-head">
                <div class="rf-panel-head-actions"><button type="button" class="erp-icon-btn rf-mobile-back" data-rf-mobile-back aria-label="Back to workflow queue"><i data-lucide="arrow-left"></i></button><div><h2><i data-lucide="clipboard-check"></i> Employee Workspace</h2><p>The current decision appears before supporting evidence.</p></div></div>
                <span class="rf-chip slate" data-rf-preview>Nothing selected</span>
            </div>
            <div class="rf-panel-body" data-rf-detail-scroll><div class="rf-detail" data-rf-detail><div class="rf-state"><strong>No appraisal selected</strong><p>Select an employee from the unified queue to review the current stage and complete the next action.</p></div></div></div>
        </article>
    </section>
</section>

<section class="rf-view" data-rf-view="results" hidden>
    <div class="rf-bulk-bar">
        <div class="rf-bulk-copy"><strong data-rf-selected-count>0</strong> selected of <span data-rf-result-count>0</span> visible results</div>
        <?php if ($canResults): ?>
        <button type="button" class="erp-btn ghost" data-rf-select-action="publish">Select publishable</button>
        <button type="button" class="erp-btn ghost" data-rf-select-action="letters">Select letter-eligible</button>
        <button type="button" class="erp-btn ghost" data-rf-clear-selection>Clear selection</button>
        <button type="button" class="erp-btn" data-rf-bulk-action="letters" disabled><i data-lucide="file-text"></i> Generate Letters</button>
        <button type="button" class="erp-btn primary" data-rf-bulk-action="publish" disabled><i data-lucide="send"></i> Publish Selected</button>
        <?php else: ?>
        <span class="rf-chip slate"><i data-lucide="eye"></i> Read-only results</span>
        <?php endif; ?>
    </div>
    <section class="rf-batch-summary" data-rf-batch-summary hidden></section>
    <article class="rf-table-card"><div class="rf-table-wrap" data-rf-results-table><?= view('Hrms/partials/route-loader', ['loader_compact' => true, 'loader_label' => 'Loading final results']); ?></div></article>
</section>

<section class="rf-view" data-rf-view="outcomes" hidden>
    <section class="rf-kpi-grid" data-rf-outcome-kpis aria-live="polite"></section>
    <form class="rf-outcome-toolbar" data-rf-outcome-filter>
        <label class="erp-field"><span>Search employee</span><input class="erp-input" type="search" name="q" placeholder="Employee, code, cycle…"></label>
        <label class="erp-field"><span>Cycle</span><select class="erp-select" name="cycle_id" data-rf-outcome-cycle><option value="">All cycles</option></select></label>
        <label class="erp-field"><span>Outcome</span><select class="erp-select" name="action_type"><option value="all">All outcomes</option><option value="salary_increment">Salary Increment</option><option value="promotion">Promotion</option><option value="confirmation">Confirmation</option><option value="transfer">Transfer</option><option value="pip">PIP</option><option value="training">Training</option></select></label>
        <label class="erp-field"><span>Status</span><select class="erp-select" name="status"><option value="all">All statuses</option><option value="pending_hr">Pending HR Action</option><option value="in_preparation">HR Preparation</option><option value="ready">Ready to Apply</option><option value="scheduled">Scheduled</option><option value="partially_applied">Partially Applied</option><option value="applied">Applied</option><option value="blocked">Exceptions</option></select></label>
        <button type="submit" class="erp-btn primary"><i data-lucide="filter"></i> Apply</button>
        <button type="button" class="erp-btn" data-rf-outcome-clear><i data-lucide="x"></i> Clear</button>
    </form>
    <article class="rf-table-card"><div class="rf-table-wrap" data-rf-outcome-table><?= view('Hrms/partials/route-loader', ['loader_compact' => true, 'loader_label' => 'Loading Outcome Actions']); ?></div></article>
    <div class="rf-outcome-drawer-overlay" data-rf-outcome-drawer hidden>
        <aside class="rf-outcome-drawer">
            <div class="rf-outcome-drawer-head"><div><h3 data-rf-outcome-title>Outcome Actions</h3><p data-rf-outcome-subtitle>Prepare and apply approved employment changes.</p></div><button type="button" class="erp-icon-btn" data-rf-outcome-close aria-label="Close Outcome Actions"><i data-lucide="x"></i></button></div>
            <div class="rf-outcome-drawer-body" data-rf-outcome-body></div>
        </aside>
    </div>
</section>

<section class="rf-view" data-rf-view="letters" hidden>
    <form class="rf-letter-toolbar" data-rf-letter-filter>
        <label class="erp-field"><span>Search letters</span><input class="erp-input" type="search" name="q" placeholder="Employee, code, cycle, letter type…"></label>
        <label class="erp-field"><span>Letter type</span><select class="erp-select" name="type"><option value="all">All types</option><option value="appraisal">Appraisal</option><option value="increment">Increment</option><option value="promotion">Promotion</option><option value="confirmation">Confirmation</option><option value="transfer">Transfer</option><option value="pip">PIP</option><option value="training">Training</option></select></label>
        <label class="erp-field"><span>Status</span><select class="erp-select" name="status"><option value="all">All statuses</option><option value="generated">Generated</option><option value="issued">Issued</option><option value="superseded">Superseded</option><option value="failed">Failed</option></select></label>
        <button type="submit" class="erp-btn primary"><i data-lucide="filter"></i> Apply</button>
        <span class="rf-toolbar-meta"><span data-rf-letter-count>0</span> letters shown</span>
    </form>
    <div class="rf-letter-grid">
        <article class="rf-table-card"><div class="rf-table-wrap" data-rf-letters-table><?= view('Hrms/partials/route-loader', ['loader_compact' => true, 'loader_label' => 'Loading letters']); ?></div></article>
        <aside class="rf-letter-summary">
            <div><span class="erp-page-eyebrow">LETTER GOVERNANCE</span><h2>Generation policy</h2><p class="rf-help">Letters are generated only for eligible published or locked results. Existing documents remain versioned.</p></div>
            <div class="rf-policy-list">
                <div class="rf-policy"><i data-lucide="check-circle-2"></i><div><strong>Eligible results only</strong><span>Draft and unpublished outcomes cannot produce employee letters.</span></div></div>
                <div class="rf-policy"><i data-lucide="history"></i><div><strong>Version history</strong><span>Regeneration creates a new document version without silently replacing prior files.</span></div></div>
                <div class="rf-policy"><i data-lucide="shield-check"></i><div><strong>Permission scoped</strong><span>Only authorized HR or result managers can generate and open letters.</span></div></div>
            </div>
            <button type="button" class="erp-btn primary" data-rf-go-results><i data-lucide="list-checks"></i> Select Results</button>
        </aside>
    </div>
</section>

<div class="rf-modal-overlay" data-rf-modal hidden>
    <div class="rf-modal" role="dialog" aria-modal="true" aria-labelledby="rfModalTitle">
        <div class="rf-modal-head"><div><h3 id="rfModalTitle" data-rf-modal-title>Confirm action</h3><p data-rf-modal-subtitle></p></div><button type="button" class="erp-icon-btn" data-rf-modal-close aria-label="Close dialog"><i data-lucide="x"></i></button></div>
        <div class="rf-modal-body" data-rf-modal-body></div>
        <div class="rf-modal-foot"><button type="button" class="erp-btn" data-rf-modal-close>Cancel</button><button type="button" class="erp-btn primary" data-rf-modal-confirm>Confirm</button></div>
    </div>
</div>
<div class="rf-toast" data-rf-toast role="status" aria-live="polite"></div>

<script>
(function () {
    'use strict';
    var page = document.querySelector('[data-rf-page]');
    if (!page || page.dataset.ready === '1') return;
    page.dataset.ready = '1';

    var endpoints = {};
    try { endpoints = JSON.parse(page.getAttribute('data-rf-endpoints') || '{}'); } catch (ignore) { endpoints = {}; }
    var permissions = {
        department: page.getAttribute('data-rf-can-department') === '1',
        management: page.getAttribute('data-rf-can-management') === '1',
        calibration: page.getAttribute('data-rf-can-calibration') === '1',
        results: page.getAttribute('data-rf-can-results') === '1',
        outcomes: page.getAttribute('data-rf-can-outcomes') === '1',
        build: page.getAttribute('data-rf-can-build') === '1'
    };
    var state = {
        busy: false,
        datasets: { approval: {}, calibration: {}, results: {}, outcomes: {} },
        items: [],
        visibleItems: [],
        selectedKey: '',
        selected: null,
        mode: 'needs',
        filters: {
            q: '',
            cycle_id: (parseInt(page.getAttribute('data-rf-initial-cycle-id') || '0', 10) > 0 ? String(parseInt(page.getAttribute('data-rf-initial-cycle-id'), 10)) : ''),
            stage: (function () {
                var stage = String(page.getAttribute('data-rf-initial-stage') || '').toLowerCase();
                var allowed = ['department', 'calibration', 'management', 'publish', 'published', 'locked', 'attention'];
                return allowed.indexOf(stage) >= 0 ? stage : 'all';
            })(),
            status: 'all',
            sort: 'priority'
        },
        letterFilters: { q: '', type: 'all', status: 'all' },
        batchSummary: null,
        deepLink: {
            assignmentId: parseInt(page.getAttribute('data-rf-initial-assignment-id') || '0', 10) || 0,
            calibrationId: parseInt(page.getAttribute('data-rf-initial-calibration-id') || '0', 10) || 0,
            resultId: parseInt(page.getAttribute('data-rf-initial-result-id') || '0', 10) || 0,
            stage: String(page.getAttribute('data-rf-initial-stage') || '').toLowerCase(),
            consumed: false
        },
        modal: null,
        lastFocus: null,
        activeView: String(page.getAttribute('data-rf-initial-tab') || 'queue'),
        selectedResults: {},
        designations: [],
        outcomeFilters: {q:'',cycle_id:'',action_type:'all',status:'all'},
        selectedOutcomePackage: null
    };
    var els = {
        kpis: page.querySelector('[data-rf-kpis]'),
        filter: page.querySelector('[data-rf-filter]'),
        cycle: page.querySelector('[data-rf-cycle]'),
        count: page.querySelector('[data-rf-count]'),
        queue: page.querySelector('[data-rf-queue]'),
        detail: page.querySelector('[data-rf-detail]'),
        detailScroll: page.querySelector('[data-rf-detail-scroll]'),
        preview: page.querySelector('[data-rf-preview]'),
        scope: page.querySelector('[data-rf-scope]'),
        modal: page.querySelector('[data-rf-modal]'),
        modalTitle: page.querySelector('[data-rf-modal-title]'),
        modalSubtitle: page.querySelector('[data-rf-modal-subtitle]'),
        modalBody: page.querySelector('[data-rf-modal-body]'),
        modalConfirm: page.querySelector('[data-rf-modal-confirm]'),
        toast: page.querySelector('[data-rf-toast]'),
        tabs: page.querySelectorAll('[data-rf-tab]'),
        views: page.querySelectorAll('[data-rf-view]'),
        workspace: page.querySelector('[data-rf-workspace]'),
        resultsTable: page.querySelector('[data-rf-results-table]'),
        lettersTable: page.querySelector('[data-rf-letters-table]'),
        selectedCount: page.querySelector('[data-rf-selected-count]'),
        resultCount: page.querySelector('[data-rf-result-count]'),
        batchSummary: page.querySelector('[data-rf-batch-summary]'),
        letterFilter: page.querySelector('[data-rf-letter-filter]'),
        letterCount: page.querySelector('[data-rf-letter-count]'),
        outcomeKpis: page.querySelector('[data-rf-outcome-kpis]'),
        outcomeFilter: page.querySelector('[data-rf-outcome-filter]'),
        outcomeCycle: page.querySelector('[data-rf-outcome-cycle]'),
        outcomeTable: page.querySelector('[data-rf-outcome-table]'),
        outcomeDrawer: page.querySelector('[data-rf-outcome-drawer]'),
        outcomeTitle: page.querySelector('[data-rf-outcome-title]'),
        outcomeSubtitle: page.querySelector('[data-rf-outcome-subtitle]'),
        outcomeBody: page.querySelector('[data-rf-outcome-body]')
    };

    function icons() { if (window.lucide && window.lucide.createIcons) window.lucide.createIcons(); }
    function esc(value) { return String(value == null ? '' : value).replace(/[&<>"']/g, function (char) { return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'})[char]; }); }
    function label(value) { return String(value == null ? '' : value).replace(/[_-]+/g, ' ').replace(/\b\w/g, function (c) { return c.toUpperCase(); }); }
    function valueFirst() { for (var i = 0; i < arguments.length; i++) if (arguments[i] !== null && arguments[i] !== undefined && arguments[i] !== '') return arguments[i]; return null; }
    function numberOrNull(value) { if (value === null || value === undefined || value === '') return null; var n = parseFloat(value); return isNaN(n) ? null : n; }
    function formatNumber(value) { var n = numberOrNull(value); return n === null ? '—' : String(Math.round(n * 100) / 100); }
    function formatPercent(value) { var n = numberOrNull(value); return n === null ? '—' : (Math.round(n * 10) / 10) + '%'; }
    function safeUrl(value) { value = String(value || '').trim(); return /^(https?:\/\/|\/)/i.test(value) ? value : ''; }
    function dateValue(value) { if (!value) return null; var date = new Date(value); return isNaN(date.getTime()) ? null : date; }
    function ratingDisplay(value, maximum) { var n = numberOrNull(value); var max = numberOrNull(maximum); if (n === null) return '—'; return max !== null ? formatNumber(n) + '/' + formatNumber(max) : formatNumber(n); }
    function effectiveRatingScale(detail) {
        detail = detail || {};
        return valueFirst(
            detail.calibration && detail.calibration.rating_scale,
            detail.approval && detail.approval.rating_scale,
            detail.result && detail.result.rating_scale,
            detail.calibrationSettings && detail.calibrationSettings.rating_scale,
            {}
        ) || {};
    }
    function ratingScaleUsable(scale) {
        scale = scale || {};
        if (scale.valid === false) return false;
        var min = parseInt(scale.min, 10);
        var max = parseInt(scale.max, 10);
        return isFinite(min) && isFinite(max) && max > min && max <= 10;
    }
    function ratingScaleBlockHtml(scale, actionLabel) {
        var message = String((scale && scale.error) || ('A usable frozen rating scale is required before ' + (actionLabel || 'this action') + '.'));
        return '<div class="rf-note"><h4>Rating scale unavailable</h4><p>' + esc(message) + ' Scoring and calibration actions are blocked until the cycle scale is repaired.</p></div>';
    }
    function ratingLabel(value, detail) {
        var n = numberOrNull(value);
        if (n === null) return '—';
        var scale = effectiveRatingScale(detail);
        if (!ratingScaleUsable(scale)) return formatNumber(n) + ' (scale unavailable)';
        var anchors = scale.anchors || [];
        var anchor = anchors.find(function (row) { return numberOrNull(row.value) === n; });
        return formatNumber(n) + (anchor && anchor.label ? ' — ' + anchor.label : '');
    }
    function ratingOptions(detail, selected) {
        var scale = effectiveRatingScale(detail), anchors = scale.anchors || [], html='';
        if (!ratingScaleUsable(scale)) {
            return '<option value="" disabled selected>Scale unavailable</option>';
        }
        var min = parseInt(scale.min, 10), max = parseInt(scale.max, 10);
        for (var value=min; value<=max; value++) {
            var anchor=anchors.find(function(row){return parseInt(row.value,10)===value;})||{};
            var text=value + (anchor.label ? ' — ' + anchor.label : '');
            html += '<option value="' + value + '"' + (String(value)===String(selected)?' selected':'') + '>' + esc(text) + '</option>';
        }
        return html;
    }
    function percentDisplay(value) { var n = numberOrNull(value); return n === null ? '—' : formatPercent(n); }
    function initials(name) { var parts = String(name || 'E').trim().split(/\s+/).filter(Boolean).slice(0, 2); return parts.map(function (x) { return x.charAt(0).toUpperCase(); }).join('') || 'E'; }
    function toast(message, error) { if (window.HrmsToast) { window.HrmsToast(message, error ? 'error' : 'success'); return; } els.toast.textContent = message || (error ? 'Action failed.' : 'Action completed.'); els.toast.classList.toggle('is-error', !!error); els.toast.classList.add('is-visible'); window.clearTimeout(toast.timer); toast.timer = window.setTimeout(function () { els.toast.classList.remove('is-visible'); }, 3200); }
    function setBusy(value) { state.busy = !!value; page.classList.toggle('rf-busy', state.busy); }
    function fetchJson(url, options) {
        if (!url) return Promise.reject(new Error('Required endpoint is not configured.'));
        options = options || {};
        options.credentials = 'same-origin';
        options.headers = Object.assign({'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}, options.headers || {});
        return fetch(url, options).then(function (response) { return response.json().catch(function () { return {}; }).then(function (json) { if (!response.ok || !json || json.success === false) throw new Error((json && json.message) || ('Request failed (' + response.status + ')')); return json; }); });
    }
    function queryUrl(base, params) { var url = new URL(base, window.location.origin); Object.keys(params || {}).forEach(function (key) { var value = params[key]; if (value !== '' && value !== null && value !== undefined && value !== 'all' && value !== 0) url.searchParams.set(key, value); }); return url.toString(); }
    function toneForStatus(status) { status = String(status || '').toLowerCase(); if (['blue','green','orange','red','purple','slate'].indexOf(status) >= 0) return status; if (status.indexOf('reject') >= 0 || status.indexOf('fail') >= 0) return 'red'; if (status.indexOf('send') >= 0 || status.indexOf('pending') >= 0 || status.indexOf('block') >= 0 || status.indexOf('attention') >= 0) return 'orange'; if (status.indexOf('publish') >= 0 || status.indexOf('approve') >= 0 || status.indexOf('complete') >= 0 || status.indexOf('final') >= 0 || status.indexOf('acknowledge') >= 0) return 'green'; if (status.indexOf('management') >= 0 || status.indexOf('calibration') >= 0) return 'purple'; return 'blue'; }
    function chip(text, status) { return '<span class="rf-chip ' + toneForStatus(status || text) + '">' + esc(text || 'Pending') + '</span>'; }
    function stat(name, value) { return '<div class="rf-stat"><span>' + esc(name) + '</span><strong>' + esc(value == null || value === '' ? '—' : value) + '</strong></div>'; }
    function score(name, value) { return '<div class="rf-score"><span>' + esc(name) + '</span><strong>' + esc(value == null || value === '' ? '—' : value) + '</strong></div>'; }

    function itemKey(row, source) {
        var assignmentId = parseInt(row.assignment_id || 0, 10);
        if (assignmentId > 0) return 'assignment:' + assignmentId;
        var userId = parseInt(row.employee_user_id || row.user_id || 0, 10);
        var cycleId = parseInt(row.cycle_id || 0, 10);
        if (userId > 0 && cycleId > 0) return 'user:' + userId + ':cycle:' + cycleId;
        return source + ':' + String(row.id || Math.random());
    }
    function mergeDatasets() {
        var map = {};
        function absorb(rows, source) {
            (rows || []).forEach(function (row) {
                var key = itemKey(row, source);
                if (!map[key]) map[key] = { key: key, approval: null, calibration: null, result: null };
                map[key][source] = row;
            });
        }
        absorb(state.datasets.approval.rows, 'approval');
        absorb(state.datasets.calibration.rows, 'calibration');
        absorb(state.datasets.results.rows, 'result');
        state.items = Object.keys(map).map(function (key) {
            var item = map[key];
            var base = item.approval || item.calibration || item.result || {};
            item.assignmentId = parseInt(valueFirst(item.approval && item.approval.assignment_id, item.calibration && item.calibration.assignment_id, item.result && item.result.assignment_id, 0), 10) || 0;
            item.calibrationId = parseInt(item.calibration && item.calibration.id || 0, 10) || 0;
            item.resultId = parseInt(item.result && item.result.id || 0, 10) || 0;
            item.employeeName = valueFirst(base.employee_name, item.approval && item.approval.employee_name, item.calibration && item.calibration.employee_name, item.result && item.result.employee_name, 'Employee');
            item.employeeCode = valueFirst(base.employee_code, item.approval && item.approval.employee_code, item.calibration && item.calibration.employee_code, item.result && item.result.employee_code, '');
            item.departmentName = valueFirst(base.department_name, item.approval && item.approval.department_name, item.calibration && item.calibration.department_name, item.result && item.result.department_name, 'No department');
            item.designationName = valueFirst(base.designation_name, item.approval && item.approval.designation_name, item.calibration && item.calibration.designation_name, item.result && item.result.designation_name, 'Employee');
            item.cycleName = valueFirst(base.cycle_name, item.approval && item.approval.cycle_name, item.calibration && item.calibration.cycle_name, item.result && item.result.cycle_name, 'Cycle');
            item.cycleId = parseInt(valueFirst(base.cycle_id, item.approval && item.approval.cycle_id, item.calibration && item.calibration.cycle_id, item.result && item.result.cycle_id, 0), 10) || 0;
            item.stage = deriveStage(item);
            item.status = deriveStatus(item);
            item.stageLabel = stageLabel(item.stage);
            var mergedFinalScore = valueFirst(item.result && valueFirst(item.result.final_score_pct,item.result.final_score), item.approval && item.approval.final_score, item.calibration && item.calibration.weighted_score, null);
            item.score = mergedFinalScore === null ? '—' : percentDisplay(mergedFinalScore);
            item.grade = valueFirst(item.result && item.result.final_grade, item.approval && (item.approval.result_final_grade || item.approval.final_grade), item.calibration && item.calibration.final_grade, '—');
            item.recommendation = valueFirst(item.approval && item.approval.recommendation_summary && item.approval.recommendation_summary.primary_label, item.result && item.result.recommendation_summary && item.result.recommendation_summary.primary_label, 'Not set');
            item.dueRaw = valueFirst(base.due_at, base.due_date, base.review_due_date, base.approval_due_date, base.calibration_due_date, base.publish_due_date, item.approval && valueFirst(item.approval.due_at,item.approval.due_date,item.approval.approval_due_date), item.calibration && valueFirst(item.calibration.due_at,item.calibration.due_date,item.calibration.calibration_due_date), item.result && valueFirst(item.result.due_at,item.result.due_date,item.result.publish_due_date), '');
            item.dueDate = dateValue(item.dueRaw);
            item.dueLabel = valueFirst(base.due_date_label, base.due_at_label, base.review_due_date_label, item.approval && valueFirst(item.approval.due_date_label,item.approval.approval_due_date_label), item.calibration && valueFirst(item.calibration.due_date_label,item.calibration.calibration_due_date_label), item.result && valueFirst(item.result.due_date_label,item.result.publish_due_date_label), item.dueDate ? item.dueDate.toLocaleDateString([], {month:'short',day:'numeric',year:'numeric'}) : 'Not scheduled');
            var today = new Date(); today.setHours(0,0,0,0);
            var dueDay = item.dueDate ? new Date(item.dueDate.getTime()) : null; if (dueDay) dueDay.setHours(0,0,0,0);
            item.daysToDue = dueDay ? Math.round((dueDay.getTime() - today.getTime()) / 86400000) : null;
            item.dueTone = item.daysToDue !== null && item.daysToDue < 0 ? 'overdue' : (item.daysToDue !== null && item.daysToDue <= 3 ? 'soon' : 'normal');
            return item;
        });
        var order = {department:1,calibration:2,management:3,publish:4,attention:5,published:6,locked:7,completed:8};
        state.items.sort(function (a, b) { var diff = (order[a.stage] || 99) - (order[b.stage] || 99); return diff || String(a.employeeName).localeCompare(String(b.employeeName)); });
    }
    function deriveStage(item) {
        var approval = item.approval || {};
        var calibration = item.calibration || {};
        var result = item.result || {};
        var nextStatus = String(approval.next_status || '').toLowerCase();
        var nextStep = String(approval.next_step_key || '').toLowerCase();
        var resultStatus = String(result.status || approval.final_result_status || '').toLowerCase();
        var calibrationStatus = String(calibration.status || approval.calibration_status || '').toLowerCase();
        var assignmentStatus = String(approval.assignment_status || calibration.assignment_status || '').toLowerCase();
        var managementStatus = String(approval.management_approval_status || '').toLowerCase();
        var departmentStatus = String(approval.department_approval_status || '').toLowerCase();
        // A Management return is an intentional handoff back to HR Calibration,
        // not a generic error/attention state.
        if (managementStatus === 'sent_back' && assignmentStatus === 'hr_calibration') return 'calibration';
        if (nextStatus === 'rejected' || (nextStatus === 'sent_back' && assignmentStatus !== 'hr_calibration') || departmentStatus === 'rejected' || managementStatus === 'rejected') return 'attention';
        if (resultStatus === 'locked') return 'locked';
        if (resultStatus === 'published') return 'published';
        // Management is current only while the step is still open.
        if (result.management_approval_pending && managementStatus !== 'approved' && managementStatus !== 'skipped') return 'management';
        if (nextStep === 'department_head' || (departmentStatus === 'pending' && assignmentStatus === 'manager_submitted')) return 'department';
        if ((calibration.id || nextStep === 'hr_calibration') && calibrationStatus !== 'finalized' && !result.id) return 'calibration';
        if ((nextStep === 'management' || (calibrationStatus === 'finalized' && !!result.id)) && (managementStatus === 'pending' || managementStatus === 'not_ready' || managementStatus === '')) return 'management';
        if (nextStep === 'publish' || (result.id && (resultStatus === 'finalized' || resultStatus === 'draft' || result.can_publish || managementStatus === 'approved' || managementStatus === 'skipped'))) return 'publish';
        if (calibrationStatus === 'finalized' && managementStatus === 'pending') return 'management';
        return 'completed';
    }
    function deriveStatus(item) { var row = item.approval || item.calibration || item.result || {}; return valueFirst(row.next_status, row.status, item.result && item.result.status, 'pending'); }
    function stageLabel(stage) { return ({department:'Department Approval',calibration:'HR Calibration',management:'Management Approval',publish:'Ready to Publish',published:'Published',locked:'Locked',attention:'Needs Attention',completed:'Completed'})[stage] || 'Workflow'; }
    function canActOnStage(stage) {
        if (stage === 'department') return permissions.department;
        if (stage === 'calibration') return permissions.calibration;
        if (stage === 'management') return permissions.management;
        if (stage === 'publish') return permissions.results;
        if (stage === 'attention') return permissions.department || permissions.management || permissions.calibration || permissions.results;
        return false;
    }
    function itemMode(item) {
        if (item.stage === 'publish') return permissions.results ? 'publish' : 'waiting';
        if (['published','locked','completed'].indexOf(item.stage) >= 0) return 'completed';
        if (canActOnStage(item.stage)) return 'needs';
        return 'waiting';
    }

    function buildCycleOptions() {
        var options = {};
        (state.datasets.approval.cycles || []).forEach(function (cycle) { options[String(cycle.id)] = cycle.label || cycle.cycle_name || ('Cycle #' + cycle.id); });
        state.items.forEach(function (item) { if (item.cycleId) options[String(item.cycleId)] = item.cycleName; });
        var selected = state.filters.cycle_id || '';
        els.cycle.innerHTML = '<option value="">All cycles</option>' + Object.keys(options).sort(function (a, b) { return String(options[a]).localeCompare(String(options[b])); }).map(function (id) { return '<option value="' + esc(id) + '">' + esc(options[id]) + '</option>'; }).join('');
        els.cycle.value = String(selected);
    }
    function applyFilters() {
        var query = String(state.filters.q || '').toLowerCase();
        state.visibleItems = state.items.filter(function (item) {
            if (state.mode && state.mode !== 'all' && itemMode(item) !== state.mode) return false;
            if (state.filters.cycle_id && String(item.cycleId) !== String(state.filters.cycle_id)) return false;
            if (state.filters.stage !== 'all' && item.stage !== state.filters.stage) return false;
            if (state.filters.status !== 'all') {
                var hay = [item.status, item.approval && item.approval.next_status, item.calibration && item.calibration.status, item.result && item.result.status].join(' ').toLowerCase();
                if (hay.indexOf(state.filters.status) < 0) return false;
            }
            if (query) {
                var text = [item.employeeName,item.employeeCode,item.departmentName,item.designationName,item.cycleName,item.stageLabel,item.recommendation].join(' ').toLowerCase();
                if (text.indexOf(query) < 0) return false;
            }
            return true;
        });
        var stageOrder = {department:1,calibration:2,management:3,publish:4,attention:5,published:6,locked:7,completed:8};
        state.visibleItems.sort(function (a, b) {
            if (state.filters.sort === 'employee') return String(a.employeeName).localeCompare(String(b.employeeName));
            if (state.filters.sort === 'department') return String(a.departmentName).localeCompare(String(b.departmentName)) || String(a.employeeName).localeCompare(String(b.employeeName));
            if (state.filters.sort === 'due') {
                var ad = a.dueDate ? a.dueDate.getTime() : Number.MAX_SAFE_INTEGER;
                var bd = b.dueDate ? b.dueDate.getTime() : Number.MAX_SAFE_INTEGER;
                return ad - bd || (stageOrder[a.stage] || 99) - (stageOrder[b.stage] || 99) || String(a.employeeName).localeCompare(String(b.employeeName));
            }
            return (stageOrder[a.stage] || 99) - (stageOrder[b.stage] || 99) || ((a.dueDate ? a.dueDate.getTime() : Number.MAX_SAFE_INTEGER) - (b.dueDate ? b.dueDate.getTime() : Number.MAX_SAFE_INTEGER)) || String(a.employeeName).localeCompare(String(b.employeeName));
        });
        els.count.textContent = String(state.visibleItems.length);
        renderKpis();
        renderQueue();
        renderFinalResults();
        renderLetterCenter();
        if (state.selectedKey && !state.visibleItems.some(function (item) { return item.key === state.selectedKey; })) {
            state.selectedKey = '';
            state.selected = null;
            renderEmptyDetail();
        }
    }
    function renderKpis() {
        var counts = {needs:0,waiting:0,publish:0,completed:0};
        state.items.forEach(function (item) { var mode = itemMode(item); if (counts.hasOwnProperty(mode)) counts[mode]++; });
        var cards = [
            ['needs','Needs My Action',counts.needs,'Approvals or calibration you can act on','circle-alert','rf-tone-orange'],
            ['waiting','Waiting',counts.waiting,'Workflow owned by another role','clock-3','rf-tone-blue'],
            ['publish','Ready to Publish',counts.publish,'Final result awaiting publication','send','rf-tone-purple'],
            ['completed','Completed',counts.completed,'Published, locked, or closed records','badge-check','rf-tone-green']
        ];
        els.kpis.innerHTML = cards.map(function (card) { return '<button type="button" class="rf-kpi' + (state.mode === card[0] ? ' is-active' : '') + '" data-rf-mode="' + esc(card[0]) + '"><div><span>' + esc(card[1]) + '</span><strong>' + esc(card[2]) + '</strong></div><span class="rf-kpi-icon ' + card[5] + '"><i data-lucide="' + card[4] + '"></i></span><small>' + esc(card[3]) + '</small></button>'; }).join('');
        icons();
    }
    function renderQueueCard(item) {
        var active = item.key === state.selectedKey ? ' is-active' : '';
        var attention = item.stage === 'attention' ? ' is-attention' : '';
        var dueClass = item.dueTone === 'overdue' ? ' is-overdue' : (item.dueTone === 'soon' ? ' is-soon' : '');
        var duePrefix = item.daysToDue === null ? '' : (item.daysToDue < 0 ? Math.abs(item.daysToDue) + 'd overdue · ' : (item.daysToDue === 0 ? 'Due today · ' : item.daysToDue + 'd left · '));
        return '<button type="button" class="rf-queue-card' + active + attention + '" data-rf-key="' + esc(item.key) + '">' +
            '<div class="rf-card-top"><div class="rf-person"><span class="rf-person-icon"><i data-lucide="user-round-check"></i></span><div><strong>' + esc(item.employeeName) + '</strong><span>' + esc(item.employeeCode) + ' · ' + esc(item.departmentName) + '<br>' + esc(item.cycleName) + '</span><span class="rf-card-due' + dueClass + '"><i data-lucide="clock-3"></i>' + esc(duePrefix + item.dueLabel) + '</span></div></div>' + chip(item.stageLabel, item.stage) + '</div>' +
            '<div class="rf-mini-grid"><div class="rf-mini"><span>Score / grade</span><strong>' + esc(item.score) + ' · ' + esc(item.grade) + '</strong></div><div class="rf-mini"><span>Recommendation</span><strong>' + esc(item.recommendation) + '</strong></div><div class="rf-mini"><span>Next action</span><strong>' + esc(nextActionLabel(item)) + '</strong></div></div></button>';
    }
    function nextActionLabel(item) { return ({department:'Approve / return / reject',calibration:'Calibrate and finalize',management:'Approve / return to HR',publish:'Publish employee result',published:'Documents / acknowledgement',locked:'Closed governance',attention:'Resolve workflow issue',completed:'Review record'})[item.stage] || 'Review'; }
    function renderQueue() {
        if (!state.visibleItems.length) { els.queue.innerHTML = '<div class="rf-state"><strong>No workflow records found</strong><p>Change the filters or wait for manager-submitted appraisals to enter the approval workflow.</p></div>'; return; }
        var order = ['department','calibration','management','publish','attention','published','locked','completed'];
        var grouped = {};
        order.forEach(function (key) { grouped[key] = []; });
        state.visibleItems.forEach(function (item) { (grouped[item.stage] || grouped.completed).push(item); });
        els.queue.innerHTML = order.filter(function (key) { return grouped[key].length; }).map(function (key) { return '<section class="rf-group"><div class="rf-group-head"><strong>' + esc(stageLabel(key)) + '</strong><span>' + grouped[key].length + ' item(s)</span></div>' + grouped[key].map(renderQueueCard).join('') + '</section>'; }).join('');
        icons();
    }

    function syncFilterForm() {
        if (!els.filter) return;
        var cycleField = els.filter.querySelector('[name="cycle_id"]');
        var stageField = els.filter.querySelector('[name="stage"]');
        var statusField = els.filter.querySelector('[name="status"]');
        var sortField = els.filter.querySelector('[name="sort"]');
        var qField = els.filter.querySelector('[name="q"]');
        if (cycleField) cycleField.value = state.filters.cycle_id || '';
        if (stageField) stageField.value = state.filters.stage || 'all';
        if (statusField) statusField.value = state.filters.status || 'all';
        if (sortField) sortField.value = state.filters.sort || 'priority';
        if (qField) qField.value = state.filters.q || '';
    }

    function loadAll(keepSelection) {
        if (state.busy) return Promise.resolve();
        setBusy(true);
        els.queue.innerHTML = hrmsLoadingHtml('panel', 'Loading workflow queue');
        var common = { cycle_id: state.filters.cycle_id, q: state.filters.q };
        return Promise.all([
            fetchJson(queryUrl(endpoints.approvalData, common)).catch(function (e) { return {success:false,error:e}; }),
            fetchJson(queryUrl(endpoints.calibrationData, common)).catch(function (e) { return {success:false,error:e}; }),
            fetchJson(queryUrl(endpoints.resultsData, common)).catch(function (e) { return {success:false,error:e}; }),
            permissions.outcomes ? fetchJson(queryUrl(endpoints.outcomeData, state.outcomeFilters)).catch(function (e) { return {success:false,error:e}; }) : Promise.resolve({success:true,data:{}})
        ]).then(function (responses) {
            state.datasets.approval = responses[0].success === false ? {} : (responses[0].data || {});
            state.datasets.calibration = responses[1].success === false ? {} : (responses[1].data || {});
            state.datasets.results = responses[2].success === false ? {} : (responses[2].data || {});
            state.datasets.outcomes = responses[3].success === false ? {} : (responses[3].data || {});
            if (state.datasets.calibration && Array.isArray(state.datasets.calibration.designations)) {
                state.designations = state.datasets.calibration.designations;
            }
            var errors = responses.slice(0,3).filter(function (r) { return r.success === false && r.error; });
            if (errors.length === 3) throw errors[0].error;
            mergeDatasets();
            buildCycleOptions();
            applyFilters();
            renderFinalResults();
            renderOutcomeActions();
            renderLetterCenter();
            els.scope.textContent = state.datasets.approval.scope || state.datasets.results.scope || 'Permission-scoped queue';
            if (!state.deepLink.consumed && (state.deepLink.assignmentId || state.deepLink.calibrationId || state.deepLink.resultId || state.deepLink.stage)) {
                state.deepLink.consumed = true;
                syncFilterForm();
                var target = state.items.find(function (item) {
                    return (state.deepLink.assignmentId && item.assignmentId === state.deepLink.assignmentId)
                        || (state.deepLink.calibrationId && item.calibrationId === state.deepLink.calibrationId)
                        || (state.deepLink.resultId && item.resultId === state.deepLink.resultId);
                });
                if (!target && state.deepLink.stage) {
                    target = state.items.find(function (item) { return item.stage === state.deepLink.stage; }) || null;
                }
                if (target) {
                    var preferResults = state.activeView === 'results'
                        || state.deepLink.stage === 'publish'
                        || state.deepLink.stage === 'published'
                        || (!!state.deepLink.resultId && !state.deepLink.assignmentId && !state.deepLink.calibrationId);
                    if (preferResults && (target.resultId || ['publish','published','locked'].indexOf(target.stage) >= 0)) {
                        state.selectedResults = {};
                        state.selectedResults[target.key] = true;
                        setView('results');
                        // Also open queue detail so the exact record is visible if user switches back.
                        return selectItem(target.key, false).then(function () { setView('results'); });
                    }
                    setView('queue');
                    return selectItem(target.key, false);
                }
                if (state.deepLink.stage === 'publish' || state.deepLink.stage === 'published') {
                    setView('results');
                }
            }
            if (keepSelection && state.selectedKey && state.items.some(function (item) { return item.key === state.selectedKey; })) return selectItem(state.selectedKey, true);
            if (state.visibleItems.length) return selectItem(state.visibleItems[0].key, true);
            renderEmptyDetail();
            return null;
        }).catch(function (error) {
            els.queue.innerHTML = '<div class="rf-state"><strong>Unable to load appraisal workflow</strong><p>' + esc(error.message || 'The appraisal APIs did not return a usable response.') + '</p></div>';
            toast(error.message || 'Unable to load appraisal workflow.', true);
        }).finally(function () { setBusy(false); icons(); });
    }
    function selectItem(key, preserveScroll) {
        var item = state.items.filter(function (row) { return row.key === key; })[0];
        if (!item) return Promise.resolve();
        state.selectedKey = key;
        renderQueue();
        if (els.workspace) els.workspace.classList.add('is-detail-mode');
        els.preview.textContent = item.stageLabel;
        els.detail.innerHTML = hrmsLoadingHtml('panel', 'Loading employee workspace');
        var scrollTop = preserveScroll && els.detailScroll ? els.detailScroll.scrollTop : 0;
        var calls = [];
        calls.push(item.assignmentId ? fetchJson(queryUrl(endpoints.approvalData, {assignment_id:item.assignmentId})).catch(function () { return null; }) : Promise.resolve(null));
        calls.push(item.calibrationId ? fetchJson(queryUrl(endpoints.calibrationData, {calibration_id:item.calibrationId})).catch(function () { return null; }) : Promise.resolve(null));
        calls.push(item.resultId ? fetchJson(queryUrl(endpoints.resultsData, {result_id:item.resultId})).catch(function () { return null; }) : Promise.resolve(null));
        calls.push(item.calibrationId && endpoints.calibrationAdjustmentHistory ? fetchJson(queryUrl(endpoints.calibrationAdjustmentHistory, {calibration_id:item.calibrationId})).catch(function () { return null; }) : Promise.resolve(null));
        return Promise.all(calls).then(function (responses) {
            state.selected = {
                item: item,
                approval: responses[0] && responses[0].data ? responses[0].data.selected_assignment : null,
                calibration: responses[1] && responses[1].data ? responses[1].data.selected_calibration : null,
                calibrationSettings: responses[1] && responses[1].data ? responses[1].data.settings : {},
                result: responses[2] && responses[2].data ? responses[2].data.selected_result : null,
                canPublish: !!(responses[2] && responses[2].data && responses[2].data.can_publish),
                notifications: responses[2] && responses[2].data ? responses[2].data.notifications : null
            };
            var historyPayload = responses[3] && responses[3].data ? responses[3].data : null;
            if (state.selected.calibration && historyPayload) {
                state.selected.calibration.adjustment_history = historyPayload.rows || historyPayload.adjustments || historyPayload.history || [];
            }
            renderDetail();
            if (preserveScroll && els.detailScroll) els.detailScroll.scrollTop = scrollTop;
        }).catch(function (error) { els.detail.innerHTML = '<div class="rf-state"><strong>Unable to load employee details</strong><p>' + esc(error.message || 'Select another employee or reload the page.') + '</p></div>'; });
    }
    function renderEmptyDetail() { els.preview.textContent = 'Nothing selected'; els.detail.innerHTML = '<div class="rf-state"><strong>No appraisal selected</strong><p>Select an employee from the unified queue to review the current stage and complete the next action.</p></div>'; }

    function renderStages(detail) {
        var item = detail.item;
        var approval = detail.approval || {};
        var calibration = detail.calibration || {};
        var result = detail.result || {};
        var supplied = detail.workflowStages || approval.workflow_stages || calibration.workflow_stages || result.workflow_stages || [];
        var defaults = [
            {key:'self',label:'Self review'},
            {key:'manager',label:'Manager review'},
            {key:'department',label:'Department'},
            {key:'calibration',label:'Calibration'},
            {key:'management',label:'Management'},
            {key:'publish',label:'Published'},
            {key:'locked',label:'Locked'}
        ];
        var normalizedStage = item.stage === 'published' ? 'publish' : item.stage;
        var order = defaults.map(function (stage) { return stage.key; });
        var currentIndex = order.indexOf(normalizedStage);
        function normalizeStatus(value) {
            value = String(value || '').toLowerCase();
            if (['complete','completed','submitted','approved','finalized','published','locked'].indexOf(value) >= 0) return 'done';
            if (['current','active','in_progress','pending_action'].indexOf(value) >= 0) return 'current';
            if (['sent_back','returned'].indexOf(value) >= 0) return 'sent-back';
            if (['rejected','failed','blocked'].indexOf(value) >= 0) return 'failed';
            if (value === 'skipped' || value === 'not_required') return 'skipped';
            return '';
        }
        var suppliedMap = {};
        (supplied || []).forEach(function (stage) {
            suppliedMap[String(stage.key || stage.stage_key || stage.code || '').toLowerCase()] = stage;
        });
        return '<div class="rf-stage-rail">' + defaults.map(function (stage, index) {
            var source = suppliedMap[stage.key] || {};
            var cls = normalizeStatus(source.status || source.condition || source.state);
            if (!cls) {
                if (item.stage === 'attention' && index >= 2 && index <= 4) cls = 'problem';
                else if (currentIndex >= 0 && index < currentIndex) cls = 'done';
                else if (index === currentIndex) cls = 'current';
                if (stage.key === 'self' && (approval.self_submitted_at || String(approval.self_review_status || '').toLowerCase() === 'submitted')) cls = 'done';
                if (stage.key === 'manager' && (approval.manager_submitted_at || String(approval.manager_review_status || '').toLowerCase() === 'submitted')) cls = 'done';
                if (stage.key === 'publish' && String(result.status || '').toLowerCase() === 'published') cls = 'done';
                if (stage.key === 'locked' && String(result.status || '').toLowerCase() === 'locked') cls = 'done';
            }
            var text = source.status_label || source.condition_label || ({done:'Complete',current:'Current',problem:'Attention','sent-back':'Sent back',failed:'Failed',skipped:'Skipped'})[cls] || 'Upcoming';
            return '<div class="rf-stage ' + esc(cls) + '"><span>' + esc(source.label || source.stage_label || stage.label) + '</span><strong>' + esc(text) + '</strong></div>';
        }).join('') + '</div>';
    }
    function evidenceFiles(files) {
        if (!files || !files.length) return '';
        return '<div class="rf-file-list">' + files.map(function (file) { var url = safeUrl(file.file_url || file.download_url || file.file_path || ''); var name = file.original_name || file.stored_name || 'Evidence file'; return url ? '<a class="rf-file" href="' + esc(url) + '" target="_blank" rel="noopener noreferrer"><i data-lucide="paperclip"></i>' + esc(name) + '</a>' : '<span class="rf-chip slate"><i data-lucide="paperclip"></i>' + esc(name) + '</span>'; }).join('') + '</div>';
    }
    function answerText(answer) {
        if (answer.answer_text) return answer.answer_text;
        try { var parsed = typeof answer.answer_json === 'string' ? JSON.parse(answer.answer_json) : answer.answer_json; if (parsed && parsed.selected_option) return parsed.selected_option; if (parsed && parsed.value) return parsed.value; } catch (ignore) {}
        return 'No written answer';
    }
    function answerList(title, answers) {
        answers = answers || [];
        return '<div><h3>' + esc(title) + '</h3><div class="rf-list">' + (answers.length ? answers.map(function (answer) { return '<article class="rf-answer"><strong>' + esc(answer.question_text || 'Question') + '</strong><p>' + esc((answer.rating_value != null && answer.rating_value !== '' ? 'Rating ' + answer.rating_value + ' · ' : '') + answerText(answer)) + '</p>' + evidenceFiles(answer.evidence_files || []) + '</article>'; }).join('') : '<div class="rf-note"><p>No answers recorded.</p></div>') + '</div></div>';
    }
    function answerKey(answer, index) { return String(valueFirst(answer.question_id,answer.template_question_id,answer.question_key,index)); }
    function renderReviewAnswer(labelText, answer, detail) {
        if (!answer) return '<div class="rf-review-answer"><span>' + esc(labelText) + '</span><p>Not applicable / no response required.</p></div>';
        var text = answerText(answer);
        var rating = numberOrNull(answer.rating_value);
        var prefix = rating !== null ? '<strong>' + esc(ratingLabel(rating,detail)) + '</strong>' : '';
        return '<div class="rf-review-answer"><span>' + esc(labelText) + '</span>' + prefix + '<p>' + esc(text) + '</p>' + evidenceFiles(answer.evidence_files || []) + '</div>';
    }
    function groupedReview(detail) {
        var selfRows = valueFirst(detail.calibration && detail.calibration.self_review_answers,detail.approval && detail.approval.self_review_answers,detail.result && detail.result.self_review_answers,[]) || [];
        var managerRows = valueFirst(detail.calibration && detail.calibration.manager_review_answers,detail.approval && detail.approval.manager_review_answers,detail.result && detail.result.manager_review_answers,[]) || [];
        var map={}, order=[];
        function absorb(rows,kind){ (rows||[]).forEach(function(row,index){ var key=answerKey(row,index), section=String(row.section_name||'General'); if(!map[section]){map[section]={};order.push(section);} if(!map[section][key])map[section][key]={question:row}; map[section][key][kind]=row; }); }
        absorb(selfRows,'self'); absorb(managerRows,'manager');
        if (!order.length) return '<div class="rf-note"><p>No detailed review responses are available for this record.</p></div>';
        return order.map(function(section){ var rows=Object.keys(map[section]).map(function(key){return map[section][key];}); return '<section class="rf-review-section"><div class="rf-section-head"><div><h3>' + esc(section) + '</h3><p class="rf-help">Employee and manager responses shown in the original template structure.</p></div></div>' + rows.map(function(pair){ var question=pair.question||pair.self||pair.manager||{}; return '<article class="rf-review-question"><strong>' + esc(question.question_text||'Question') + '</strong><div class="rf-review-compare">' + renderReviewAnswer('Employee',pair.self,detail) + renderReviewAnswer('Manager',pair.manager,detail) + '</div></article>'; }).join('') + '</section>'; }).join('');
    }
    function workflowTimeline(detail) {
        var events=[];
        ((detail.approval&&detail.approval.approval_history)||[]).forEach(function(row){events.push({date:valueFirst(row.acted_at,row.created_at,''),label:(row.step_label||label(row.step_key))+' · '+(row.status_label||label(row.status)),actor:row.acted_by_name||'System',note:row.remarks||''});});
        ((detail.calibration&&detail.calibration.adjustment_history)||[]).forEach(function(row){events.push({date:valueFirst(row.created_at,row.proposed_at,''),label:'Calibration adjustment '+label(row.status||'proposed'),actor:valueFirst(row.proposed_by_name,row.created_by_name,'HR'),note:valueFirst(row.reason,row.adjustment_reason,'')});});
        var result=detail.result||{}, ack=result.acknowledgement||{};
        if(result.published_at) events.push({date:result.published_at,label:'Final result published',actor:valueFirst(result.published_by_name,'HR'),note:''});
        if(result.locked_at) events.push({date:result.locked_at,label:'Final result locked',actor:valueFirst(result.locked_by_name,'HR'),note:''});
        if(ack.acknowledged_at) events.push({date:ack.acknowledged_at,label:'Employee acknowledged result',actor:'Employee',note:ack.acknowledgement_note||''});
        events.sort(function(a,b){var ad=dateValue(a.date),bd=dateValue(b.date);return (bd?bd.getTime():0)-(ad?ad.getTime():0);});
        if(!events.length)return '<div class="rf-note"><p>No workflow history has been recorded yet.</p></div>';
        return '<div class="rf-timeline">'+events.map(function(row){var d=dateValue(row.date);return '<div class="rf-timeline-item"><span class="rf-timeline-dot"></span><div><strong>'+esc(row.label)+'</strong><span>'+esc(row.actor)+(d?' · '+esc(d.toLocaleString()):'')+'</span>'+(row.note?'<p>'+esc(row.note)+'</p>':'')+'</div></div>';}).join('')+'</div>';
    }
    function recommendationList(detail) {
        var recs = (detail.approval && detail.approval.recommendations) || (detail.result && detail.result.recommendations) || [];
        if (!recs.length) return '<div class="rf-note"><h4>No structured recommendations</h4><p>Recommendations will appear after manager review or HR calibration.</p></div>';
        return '<div class="rf-list">' + recs.map(function (rec) { return '<article class="rf-reco"><div class="rf-section-head"><strong>' + esc(rec.recommendation_type_label || label(rec.recommendation_type)) + '</strong>' + chip(rec.recommendation_status_label || label(rec.recommendation_status || 'recommended'), rec.recommendation_status) + '</div><p>' + esc(rec.recommendation_detail_label || rec.recommendation_note || 'No additional details.') + '</p></article>'; }).join('') + '</div>';
    }
    function approvalHistory(detail) {
        var rows = detail.approval && detail.approval.approval_history || [];
        if (!rows.length) return '<div class="rf-note"><p>No approval history has been recorded.</p></div>';
        return '<div class="rf-list">' + rows.map(function (row) { return '<article class="rf-event"><span class="rf-event-icon"><i data-lucide="history"></i></span><div><strong>' + esc(row.step_label || label(row.step_key)) + ' · ' + esc(row.status_label || label(row.status)) + '</strong><span>' + esc(row.acted_by_name || 'System') + ' · ' + esc(row.acted_at_label || row.created_at_label || '') + '</span>' + (row.remarks ? '<p>' + esc(row.remarks) + '</p>' : '') + '</div></article>'; }).join('') + '</div>';
    }
    function attendanceSection(detail) {
        var attendance = valueFirst(detail.calibration && detail.calibration.attendance_evidence, detail.approval && detail.approval.attendance_evidence, detail.result && detail.result.attendance_evidence, {}) || {};
        if (!attendance.has_data) return '<div class="rf-note"><h4>Attendance evidence</h4><p>' + esc(attendance.message || 'No attendance data is available for this review period.') + '</p></div>';
        return '<div class="rf-stat-grid">' + stat('Attendance score', valueFirst(attendance.attendance_evidence_score, attendance.attendance_percentage)) + stat('Attendance %', (attendance.attendance_percentage || 0) + '%') + stat('Present / working', (attendance.present_days || 0) + ' / ' + (attendance.working_days || 0)) + stat('Late / absent', (attendance.late_days || 0) + ' / ' + (attendance.absent_days || 0)) + stat('Missed punches', attendance.missed_punch_days || 0) + stat('Risk', label(attendance.risk_level || 'none')) + '</div>';
    }
    function breakdownSection(detail) {
        var source = detail.result || detail.calibration || {};
        var preview = source.score_preview || {};
        var rows = source.score_breakdown || preview.breakdown || preview.score_breakdown || [];
        if (!rows.length) return '<div class="rf-note"><h4>Score breakdown</h4><p>The backend has not returned a stored component breakdown for this record.</p></div>';
        return '<div class="rf-breakdown">' + rows.map(function (row) { var n = numberOrNull(row.score); return '<div class="rf-break-row"><div><span>' + esc(row.label || row.key || 'Score') + (row.excluded ? ' · Excluded' : '') + '</span><progress max="100" value="' + esc(n === null ? 0 : Math.max(0, Math.min(100, n))) + '"></progress></div><span>' + esc(n === null ? '—' : n.toFixed(1) + '%') + '</span><span>' + esc(formatPercent(valueFirst(row.effective_weight,row.weight,row.configured_weight))) + '</span></div>'; }).join('') + '</div>';
    }
    function lettersSection(result) {
        var rows = result && result.letters || [];
        if (!rows.length) return '<div class="rf-note"><p>No appraisal letters generated.</p></div>';
        return '<div class="rf-list">' + rows.map(function (row) { var url = safeUrl(row.url || row.preview_url || row.download_url || ''); return '<article class="rf-letter"><div class="rf-section-head"><strong>' + esc(row.letter_type_label || label(row.letter_type || 'appraisal')) + '</strong>' + chip(row.status_label || label(row.status), row.status) + '</div><span>' + esc(row.generated_at_label || row.created_at_label || '') + '</span>' + (url ? '<a class="rf-file" href="' + esc(url) + '" target="_blank" rel="noopener"><i data-lucide="file-text"></i> Open letter</a>' : '') + '</article>'; }).join('') + '</div>';
    }
    function outcomeActionsSection() {
        if (!permissions.outcomes) return '<div class="rf-note"><h4>Outcome execution</h4><p>Approved employment outcomes are handled by authorized HR users in the dedicated Outcome Actions workspace.</p></div>';
        return '<div class="rf-note"><h4>Approved employment outcomes</h4><p>Salary, promotion, and other management-approved outcomes are prepared and executed separately from result publication. No second generic request approval is required for routine appraisal outcomes.</p><div class="rf-actions"><button type="button" class="erp-btn" data-rf-go-outcomes><i data-lucide="briefcase-business"></i> Open Outcome Actions</button></div></div>';
    }
    function resultGovernanceSection(result) {
        result = result || {};
        var ack = result.acknowledgement || {};
        var ackLabel = ack.acknowledged ? 'Acknowledged' : (ack.disputed ? 'Disputed' : 'Pending');
        var ackTone = ack.acknowledged ? 'green' : (ack.disputed ? 'red' : 'orange');
        var publishText = result.published_at_label && result.published_at_label !== 'Not set' ? result.published_at_label : 'Not published';
        var lockText = result.locked_at_label && result.locked_at_label !== 'Not set' ? result.locked_at_label : 'Not locked';
        return '<div class="rf-stat-grid">' + stat('Published', publishText) + stat('Locked', lockText) + stat('Acknowledgement', ackLabel) + stat('Acknowledged at', ack.acknowledged_at_label || 'Not set') + '</div><div class="rf-two"><div class="rf-note"><div class="rf-section-head"><h4>Employee acknowledgement</h4>' + chip(ackLabel, ackTone) + '</div><p>' + esc(ack.acknowledgement_note || (ack.acknowledged ? 'The employee confirmed the published appraisal result.' : 'Waiting for the employee to view and acknowledge the result.')) + '</p></div><div class="rf-note"><h4>Publish readiness</h4><p>' + esc(result.publish_block_reason || (result.can_publish ? 'All required gates are complete and the result can be published.' : 'No additional publish message was returned.')) + '</p></div></div>';
    }
    function disclosure(title, subtitle, body, open) {
        return '<details class="rf-disclosure"' + (open ? ' open' : '') + '><summary><span class="rf-disclosure-title"><i data-lucide="folder-open"></i><span><strong>' + esc(title) + '</strong><span>' + esc(subtitle || '') + '</span></span></span><i class="rf-disclosure-chevron" data-lucide="chevron-down"></i></summary><div class="rf-disclosure-body">' + body + '</div></details>';
    }
    function adjustmentHistory(detail) {
        var row = detail.calibration || {};
        var rows = row.adjustment_history || row.adjustments || [];
        if (!rows.length) return '<div class="rf-note"><p>No score adjustments have been proposed for this appraisal.</p></div>';
        return '<div class="rf-list">' + rows.map(function (item) {
            var previous = valueFirst(item.previous_score,item.current_score,'—');
            var proposed = valueFirst(item.proposed_score,item.new_score,'—');
            var difference = numberOrNull(item.difference);
            if (difference === null && numberOrNull(previous) !== null && numberOrNull(proposed) !== null) difference = numberOrNull(proposed) - numberOrNull(previous);
            var status = valueFirst(item.status,item.adjustment_status,'proposed');
            return '<article class="rf-event"><span class="rf-event-icon"><i data-lucide="sparkles"></i></span><div><div class="rf-section-head"><strong>' + esc(formatNumber(previous)) + ' → ' + esc(formatNumber(proposed)) + (difference === null ? '' : ' (' + (difference > 0 ? '+' : '') + esc(formatNumber(difference)) + ')') + '</strong>' + chip(label(status),status) + '</div><span>' + esc(valueFirst(item.proposed_by_name,item.created_by_name,'HR')) + ' · ' + esc(valueFirst(item.created_at_label,item.proposed_at_label,'')) + '</span><p>' + esc(valueFirst(item.reason,item.adjustment_reason,'No reason recorded.')) + '</p></div></article>';
        }).join('') + '</div>';
    }


    function renderDetail() {
        var detail = state.selected;
        if (!detail) { renderEmptyDetail(); return; }
        var item = detail.item;
        var approval = detail.approval || {};
        var calibration = detail.calibration || {};
        var result = detail.result || {};
        var period = valueFirst(result.review_period_label, calibration.review_period_label, (approval.review_period_start_label || '') + (approval.review_period_end_label ? ' → ' + approval.review_period_end_label : ''), 'Not set');
        var currentOwner = item.stage === 'department' ? 'Department / Functional Approver' : (item.stage === 'calibration' ? 'HR' : (item.stage === 'management' ? 'Management Approver' : (item.stage === 'publish' ? 'HR Publishing' : 'Completed Workflow')));
        var html = '';
        html += '<section class="rf-context"><div class="rf-context-head"><div><h3>' + esc(item.employeeName) + '</h3><p class="rf-help">' + esc(item.designationName) + ' · ' + esc(item.departmentName) + '<br>' + esc(item.cycleName) + ' · ' + esc(period) + '</p></div>' + chip(item.stageLabel,item.stage) + '</div></section>';
        var assignmentChipLabel = approval.assignment_status_label || label(approval.assignment_status || item.status);
        var assignmentChipTone = item.status;
        if (String(approval.assignment_status || '').toLowerCase() === 'finalized' && (item.stage === 'management' || item.stage === 'publish')) {
            assignmentChipLabel = 'HR Calibration Finalized';
            assignmentChipTone = 'calibration';
        }
        html += '<section class="rf-stage-banner"><div><h3>' + esc(item.stageLabel) + '</h3><p>Current owner: ' + esc(currentOwner) + (item.dueLabel && item.dueLabel !== 'Not scheduled' ? ' · Due ' + esc(item.dueLabel) : '') + '</p></div><div>' + chip(assignmentChipLabel, assignmentChipTone) + '</div></section>';
        html += '<section class="rf-section"><div class="rf-section-head"><div><h3>Workflow</h3><p class="rf-help">One continuous appraisal path. Only the current responsible role can act.</p></div></div>' + renderStages(detail) + '</section>';
        html += renderDecision(detail);

        // Supporting evidence is intentionally secondary to the current decision.
        html += disclosure('Detailed Review Responses','Employee and manager answers grouped by the original template sections',groupedReview(detail),false);
        html += disclosure('Attendance & Score Breakdown','Read-only calculation and attendance evidence',attendanceSection(detail) + breakdownSection(detail),item.stage === 'calibration');
        html += disclosure('Recommendations','Manager and HR career, compensation, development, and performance-support recommendations',recommendationList(detail),false);
        html += disclosure('Calibration Adjustment History','Original and proposed scores, reasons, actors, and immutable status history',adjustmentHistory(detail),item.stage === 'calibration' && !!(calibration.adjustment_history || []).length);
        if (result.id || item.stage === 'publish' || item.stage === 'published' || item.stage === 'locked') {
            html += disclosure('Publication & Employee Acknowledgement','Visibility, publication, lock, and employee acknowledgement state',resultGovernanceSection(result),item.stage === 'published');
            html += disclosure('Documents & Outcome Actions','Versioned letters plus the approved employment-outcome execution workspace','<div class="rf-two"><div><h3>Documents</h3>' + lettersSection(result) + '</div><div><h3>Outcome execution</h3>' + outcomeActionsSection() + '</div></div>',item.stage === 'locked');
        }
        html += disclosure('Workflow Timeline','Approvals, calibration changes, publication, lock, and acknowledgement in one chronology',workflowTimeline(detail),false);
        els.detail.innerHTML = html;
        icons();
    }

    function renderDecision(detail) {
        var item = detail.item;
        if (item.stage === 'department' || item.stage === 'management') return approvalDecision(detail);
        if (item.stage === 'calibration') return calibrationDecision(detail);
        if (item.stage === 'publish' || item.stage === 'published' || item.stage === 'locked') return resultDecision(detail);
        return '<section class="rf-decision rf-sticky-decision"><div class="rf-state"><strong>No action is required from you</strong><p>This record is waiting on another workflow owner or is already complete. Review the timeline for context.</p></div></section>';
    }

    function outcomeMetrics(detail, stage) {
        var approval=detail.approval||{}, calibration=detail.calibration||{}, result=detail.result||{};
        var manager=valueFirst(calibration.manager_rating,calibration.manager_overall_rating,approval.manager_overall_rating,result.manager_rating,null);
        var weighted=valueFirst(calibration.weighted_score,calibration.calculated_score,approval.weighted_score,result.weighted_score,null);
        var hr=valueFirst(calibration.hr_final_rating,approval.hr_final_rating,result.final_rating,null);
        var finalScore=valueFirst(result.final_score,approval.final_score,calibration.final_score,weighted,null);
        var grade=valueFirst(result.final_grade,approval.result_final_grade,approval.final_grade,calibration.final_grade,'—');
        if(stage==='department') return '<div class="rf-outcome-hero"><div class="rf-outcome-primary"><span>Manager Proposed Outcome</span><strong>'+esc(ratingLabel(manager,detail))+'</strong></div><div class="rf-outcome-metric"><span>Weighted Score</span><strong>'+esc(percentDisplay(weighted))+'</strong></div><div class="rf-outcome-metric"><span>Recommendation</span><strong>'+esc(detail.item.recommendation||'Not set')+'</strong></div><div class="rf-outcome-metric"><span>Evidence</span><strong>'+esc(valueFirst(approval.evidence_count,calibration.evidence_count,0))+' files</strong></div></div>';
        return '<div class="rf-outcome-hero"><div class="rf-outcome-primary"><span>Final Proposed Outcome</span><strong>'+esc(percentDisplay(finalScore))+'</strong></div><div class="rf-outcome-metric"><span>Grade</span><strong>'+esc(grade)+'</strong></div><div class="rf-outcome-metric"><span>Manager Rating</span><strong>'+esc(ratingLabel(manager,detail))+'</strong></div><div class="rf-outcome-metric"><span>HR Rating</span><strong>'+esc(ratingLabel(hr,detail))+'</strong></div></div>';
    }

    function authoritativeManagementRecommendations(detail) {
        var rows = (detail.approval && detail.approval.recommendations) || [];
        var priority = {hr:1,manager:2,management:3,system:4};
        var picked = {};
        rows.forEach(function (row) {
            var type=String(row.recommendation_type||''); if(!type) return;
            var rank=priority[String(row.source_key||'system')]||99;
            if(!picked[type] || rank<picked[type]._rank) { var copy=Object.assign({},row); copy._rank=rank; picked[type]=copy; }
        });
        return Object.keys(picked).map(function(key){delete picked[key]._rank;return picked[key];});
    }
    function managementRecommendationDecisionHtml(detail) {
        var rows=authoritativeManagementRecommendations(detail);
        if(!rows.length) return '<div class="rf-note"><h4>No separate employment outcomes proposed</h4><p>Management is approving the appraisal result only. No salary, promotion, PIP, training, transfer, or confirmation action will be created.</p></div>';
        return '<div class="rf-note"><h4>Employment outcome decisions</h4><p>Decide each HR/manager recommendation separately. Approved items become HR Outcome Actions; rejected or deferred items do not create executable actions.</p></div><div class="rf-form-grid">'+rows.map(function(row){var status=String(row.recommendation_status||'recommended');if(['approved','rejected','deferred'].indexOf(status)<0)status='approved';return '<label class="erp-field"><span>'+esc(row.recommendation_type_label||label(row.recommendation_type))+' · '+esc(row.source_label||label(row.source_key))+'</span><select class="erp-select" data-rf-mgmt-rec data-recommendation-id="'+esc(row.id)+'" data-recommendation-type="'+esc(row.recommendation_type)+'"><option value="approved"'+(status==='approved'?' selected':'')+'>Approve</option><option value="deferred"'+(status==='deferred'?' selected':'')+'>Defer</option><option value="rejected"'+(status==='rejected'?' selected':'')+'>Reject</option></select><small class="rf-help">'+esc(row.recommendation_detail_label||'Recommendation')+'</small></label>';}).join('')+'</div>';
    }
    function collectManagementRecommendationDecisions() {
        if(!state.selected || state.selected.item.stage!=='management') return [];
        return Array.prototype.map.call(els.detail.querySelectorAll('[data-rf-mgmt-rec]'),function(select){return {recommendation_id:parseInt(select.getAttribute('data-recommendation-id')||'0',10)||0,recommendation_type:select.getAttribute('data-recommendation-type')||'',status:select.value||'approved'};});
    }

    function approvalDecision(detail) {
        var approval = detail.approval || {};
        var stage = detail.item.stage;
        var deptPending = String(approval.department_approval_status || '') === 'pending';
        var mgmtPending = String(approval.management_approval_status || '') === 'pending';
        var allowed = (stage === 'department' && permissions.department && deptPending) || (stage === 'management' && permissions.management && mgmtPending);
        var title = stage === 'department' ? 'Department / Functional Approval' : 'Management Final Approval';
        var helper = stage === 'department' ? 'Validate the manager outcome and decide whether the appraisal can move to HR Calibration.' : 'Review the final calibrated proposal. Normal cases should be decidable without reopening every evidence panel.';
        var html = '<section class="rf-decision rf-sticky-decision"><div class="rf-section-head"><div><h3>' + esc(title) + '</h3><p class="rf-help">' + esc(helper) + '</p></div>' + chip(detail.item.stageLabel,detail.item.stage) + '</div>' + outcomeMetrics(detail,stage);
        if (stage === 'management') html += managementRecommendationDecisionHtml(detail);
        if (!allowed) {
            var reason = 'Read-only for your permission scope';
            if (stage === 'management' && !mgmtPending) {
                reason = String(approval.management_approval_status || '') === 'approved'
                    ? 'Management approval is already complete. Continue in Ready to Publish.'
                    : ('Management approval is ' + label(approval.management_approval_status || 'not ready') + '.');
            } else if (stage === 'department' && !deptPending) {
                reason = String(approval.department_approval_status || '') === 'approved'
                    ? 'Department approval is already complete.'
                    : ('Department approval is ' + label(approval.department_approval_status || 'not ready') + '.');
            } else if ((stage === 'management' && !permissions.management) || (stage === 'department' && !permissions.department)) {
                reason = 'Read-only for your permission scope';
            }
            return html + '<div class="rf-actions"><span class="rf-chip slate">' + esc(reason) + '</span></div></section>';
        }
        html += '<div class="rf-actions"><span class="rf-action-summary">' + esc(stage === 'department' ? 'Approve, return for correction, or reject this department decision.' : 'Approve the final result, return it to HR Calibration, or reject it.') + '</span>';
        html += '<button type="button" class="erp-btn primary" data-rf-approval="approve"><i data-lucide="check"></i> ' + esc(stage === 'management' ? 'Approve Final Decisions' : 'Approve') + '</button>';
        html += '<button type="button" class="erp-btn warning" data-rf-approval="send_back"><i data-lucide="undo-2"></i> ' + esc(stage === 'management' ? 'Return to HR Calibration' : 'Return for Correction') + '</button>';
        html += '<button type="button" class="erp-btn danger" data-rf-approval="reject"><i data-lucide="x-circle"></i> Reject</button></div></section>';
        return html;
    }

    function selectOptions(values, selected) { return values.map(function (value) { return '<option value="' + esc(value) + '"' + (String(value) === String(selected) ? ' selected' : '') + '>' + esc(label(value)) + '</option>'; }).join(''); }
    function designationOptions(selected) {
        var html = '<option value="">Select designation</option>';
        (state.designations || []).forEach(function (row) {
            html += '<option value="' + esc(row.id) + '"' + (String(row.id) === String(selected) ? ' selected' : '') + '>' + esc(row.label || ('#' + row.id)) + '</option>';
        });
        return html;
    }

    function calibrationDecision(detail) {
        var row = detail.calibration || {};
        if (!row.id) return '<section class="rf-decision"><div class="rf-state"><strong>Calibration record is not ready</strong><p>Department approval must complete before HR Calibration can begin.</p></div></section>';
        var blocked = !!row.department_approval_blocked;
        var finalized = !!row.is_finalized || String(row.status || '') === 'finalized';
        var editable = permissions.calibration && !blocked && !finalized;
        var disabled = editable ? '' : ' disabled';
        var rec = row.recommendation_payload || row.recommendation_json || {};
        var selfRating=valueFirst(row.self_rating,null), managerRating=valueFirst(row.manager_rating,row.manager_overall_rating,null), weighted=valueFirst(row.weighted_score,row.calculated_score,null), hrRating=valueFirst(row.hr_final_rating,managerRating,'');
        var active=row.active_adjustment||{};
        var proposed=valueFirst(active.proposed_score,row.proposed_score,null);
        var html = '<section class="rf-decision"><div class="rf-section-head"><div><h3>HR Calibration</h3><p class="rf-help">Compare ratings, review fairness evidence, propose any audited score adjustment, and finalize the HR outcome.</p></div>' + chip(row.status_label || label(row.status),row.status) + '</div>';
        if (blocked) html += '<div class="rf-note"><h4>Calibration blocked</h4><p>' + esc(row.department_approval_block_reason || 'Department approval is pending.') + '</p></div>';
        html += '<div class="rf-outcome-hero"><div class="rf-outcome-primary"><span>Weighted Score</span><strong>'+esc(percentDisplay(weighted))+'</strong></div><div class="rf-outcome-metric"><span>Employee</span><strong>'+esc(ratingLabel(selfRating,detail))+'</strong></div><div class="rf-outcome-metric"><span>Manager</span><strong>'+esc(ratingLabel(managerRating,detail))+'</strong></div><div class="rf-outcome-metric"><span>Active Adjustment</span><strong>'+esc(proposed!==null?percentDisplay(proposed):'None')+'</strong></div></div>';
        var scale = effectiveRatingScale(detail);
        var scaleOk = ratingScaleUsable(scale);
        if (!scaleOk) {
            html += ratingScaleBlockHtml(scale, 'HR calibration');
            editable = false;
            disabled = ' disabled';
        }
        html += '<div class="rf-form-grid"><label class="erp-field"><span>HR calibrated rating</span><select class="erp-select" data-rf-cal-field="hr_final_rating"'+disabled+'><option value="">Select rating</option>'+ratingOptions(detail,hrRating)+'</select></label><label class="erp-field"><span>Final grade</span><input class="erp-input" data-rf-cal-field="final_grade" value="'+esc(row.final_grade||'')+'" placeholder="Derived or confirmed grade"'+disabled+'></label></div>';
        html += '<label class="erp-field"><span>Calibration note <strong aria-hidden="true">*</strong></span><textarea class="erp-textarea" data-rf-cal-field="calibration_note" placeholder="Explain fairness checks, changes, and the final HR rationale…"'+disabled+'>'+esc(row.calibration_note||'')+'</textarea></label>';
        html += '<details class="rf-disclosure"><summary><span class="rf-disclosure-title"><i data-lucide="briefcase-business"></i><span><strong>Outcome Recommendations</strong><span>Career, compensation, development, and performance support proposals</span></span></span><i class="rf-disclosure-chevron" data-lucide="chevron-down"></i></summary><div class="rf-disclosure-body"><div class="rf-note"><h4>Recommendation only</h4><p>HR is proposing outcomes here. Management makes the final business decision. Exact salary, designation, and effective-date changes are prepared later in Outcome Actions after approval.</p></div><div class="rf-form-grid"><label class="erp-field"><span>Salary increment</span><select class="erp-select" data-rf-cal-field="salary_increment_recommendation"'+disabled+'>'+selectOptions(['none','recommended','defer'],valueFirst(row.salary_increment_recommendation,rec.salary_increment_recommendation,'none'))+'</select></label><label class="erp-field"><span>Increment %</span><input class="erp-input" type="number" min="0" step="0.01" data-rf-cal-field="salary_increment_percent" value="'+esc(valueFirst(row.salary_increment_percent,rec.salary_increment_percent,''))+'"'+disabled+'></label><label class="erp-field"><span>Promotion</span><select class="erp-select" data-rf-cal-field="promotion_recommendation"'+disabled+'>'+selectOptions(['none','recommended','defer'],valueFirst(row.promotion_recommendation,rec.promotion_recommendation,'none'))+'</select></label><label class="erp-field"><span>Proposed designation</span><select class="erp-select" data-rf-cal-field="new_designation_id"'+disabled+'>'+designationOptions(valueFirst(row.new_designation_id,rec.new_designation_id,''))+'</select></label><label class="erp-field"><span>PIP</span><select class="erp-select" data-rf-cal-field="pip_recommendation"'+disabled+'>'+selectOptions(['none','recommended'],valueFirst(row.pip_recommendation,rec.pip_recommendation,'none'))+'</select></label><label class="erp-field"><span>Training</span><select class="erp-select" data-rf-cal-field="training_recommendation"'+disabled+'>'+selectOptions(['none','recommended','defer'],valueFirst(row.training_recommendation,rec.training_recommendation,'none'))+'</select></label><label class="erp-field"><span>Training area</span><input class="erp-input" data-rf-cal-field="training_area" value="'+esc(valueFirst(row.training_area,rec.training_area,''))+'"'+disabled+'></label><label class="erp-field"><span>Effective date</span><input class="erp-input" type="date" data-rf-cal-field="recommendation_effective_date" value="'+esc(String(valueFirst(row.recommendation_effective_date,rec.recommendation_effective_date,'')).slice(0,10))+'"'+disabled+'></label></div><label class="erp-field"><span>Recommendation note</span><textarea class="erp-textarea" data-rf-cal-field="recommendation_note"'+disabled+'>'+esc(valueFirst(row.recommendation_note,rec.recommendation_note,''))+'</textarea></label></div></details>';
        html += editable ? '<div class="rf-actions"><span class="rf-action-summary">The weighted formula stays immutable. Any score adjustment is proposed separately with a required reason and audit history.</span><button type="button" class="erp-btn" data-rf-cal-action="save"><i data-lucide="save"></i> Save Draft</button><button type="button" class="erp-btn" data-rf-cal-action="adjust"><i data-lucide="sparkles"></i> Propose Adjustment</button><button type="button" class="erp-btn primary" data-rf-cal-action="finalize"><i data-lucide="check-circle-2"></i> Finalize Calibration</button></div>' : '<div class="rf-actions"><span class="rf-chip slate">Read-only calibration</span></div>';
        return html + '</section>';
    }

    function resultDecision(detail) {
        var result = detail.result || {};
        var stage = detail.item.stage;
        if (!result.id) return '<section class="rf-decision rf-sticky-decision"><div class="rf-state"><strong>Final result is not ready</strong><p>Finalize HR Calibration and complete Management Approval first.</p></div></section>';
        var canPublish = permissions.results && detail.canPublish && !!result.can_publish;
        var canLock = permissions.results && detail.canPublish && !!result.can_lock;
        var canLetter = permissions.results && (String(result.status) === 'published' || String(result.status) === 'locked');
        var canOutcomeWorkspace = permissions.outcomes;
        var html = '<section class="rf-decision rf-sticky-decision"><div class="rf-section-head"><div><h3>' + esc(stage === 'publish' ? 'Ready to Publish' : (stage === 'locked' ? 'Locked Result Governance' : 'Published Result Follow-up')) + '</h3><p class="rf-help">' + esc(stage === 'publish' ? 'Verify the final gates, then make the official result visible to the employee.' : 'Publication is complete. Documents, acknowledgement, and approved employment outcomes remain separate governed processes.') + '</p></div>' + chip(result.status_label || label(result.status),result.status) + '</div>' + outcomeMetrics(detail,'result');
        if (stage === 'publish') {
            html += '<div class="rf-note"><h4>Publication checklist</h4><p>' + esc(result.publish_block_reason || (canPublish ? 'All required workflow gates are complete. Publishing makes the result immediately visible to the employee. Approved employment outcomes are executed separately in Outcome Actions.' : 'The result is not yet eligible for publication.')) + '</p></div><div class="rf-actions">';
            if (canPublish) html += '<button type="button" class="erp-btn primary" data-rf-result-action="publish"><i data-lucide="send"></i> Publish Result</button>';
            if (canOutcomeWorkspace) html += '<button type="button" class="erp-btn" data-rf-go-outcomes><i data-lucide="briefcase-business"></i> Open Outcome Actions</button>';
            if (!canPublish) html += '<span class="rf-chip orange">Publication blocked</span>';
            return html + '</div></section>';
        }
        html += '<div class="rf-actions"><span class="rf-action-summary">The published score is immutable here. Employment outcomes are prepared and applied separately so salary and job changes remain auditable.</span>';
        if (canLetter) html += '<select class="erp-select" data-rf-letter-type><option value="appraisal">Appraisal Letter</option><option value="increment">Increment Letter</option><option value="promotion">Promotion Letter</option><option value="confirmation">Confirmation Letter</option><option value="transfer">Transfer Letter</option><option value="pip">PIP Letter</option><option value="training">Training Letter</option></select><button type="button" class="erp-btn" data-rf-result-action="letter"><i data-lucide="file-text"></i> Generate Document</button>';
        if (canOutcomeWorkspace) html += '<button type="button" class="erp-btn" data-rf-go-outcomes><i data-lucide="briefcase-business"></i> Open Outcome Actions</button>';
        if (canLock) html += '<button type="button" class="erp-btn" data-rf-result-action="lock"><i data-lucide="lock-keyhole"></i> Lock Result</button>';
        if (!canLock && !canLetter && !canOutcomeWorkspace) html += '<span class="rf-chip slate">No additional result action available</span>';
        return html + '</div></section>';
    }

    function collectCalibrationPayload() {
        var row = state.selected && state.selected.calibration || {};
        var payload = {
            calibration_id: row.id || 0,
            hr_final_rating: valueFirst(row.hr_final_rating,row.proposed_score,row.weighted_score,row.calculated_score,row.manager_rating,row.manager_overall_rating,'')
        };
        page.querySelectorAll('[data-rf-cal-field]').forEach(function (field) { payload[field.getAttribute('data-rf-cal-field')] = field.value; });
        return payload;
    }
    function openModal(config) {
        state.modal = config;
        state.lastFocus = document.activeElement;
        els.modalTitle.textContent = config.title || 'Confirm action';
        els.modalSubtitle.textContent = config.subtitle || '';
        els.modalBody.innerHTML = config.body || '';
        els.modalConfirm.textContent = config.confirmLabel || 'Confirm';
        els.modalConfirm.className = 'erp-btn ' + (config.danger ? 'danger' : 'primary');
        els.modal.hidden = false;
        window.setTimeout(function () { var target = els.modalBody.querySelector('textarea,input,select') || els.modalConfirm; if (target) target.focus(); }, 30);
        icons();
    }
    function closeModal() { if (state.busy) return; els.modal.hidden = true; state.modal = null; if (state.lastFocus && state.lastFocus.focus) state.lastFocus.focus(); }
    function confirmApproval(action) {
        var step = state.selected.item.stage === 'management' ? 'management' : 'department_head';
        var required = action !== 'approve';
        var isManagement = step === 'management';
        var title = action === 'approve'
            ? (isManagement ? 'Approve Final Result' : 'Approve Department Review')
            : (action === 'send_back'
                ? (isManagement ? 'Return to HR Calibration' : 'Return for Correction')
                : 'Reject Appraisal');
        var note = action === 'approve'
            ? (isManagement ? 'The calibrated result will pass the final management gate and become ready for HR publication.' : 'The appraisal will move to HR Calibration.')
            : (action === 'send_back'
                ? (isManagement ? 'The current management step will close, HR Calibration will reopen with its previous values preserved, and HR must re-finalize before a new management approval is created.' : 'Choose whether the correction belongs to the employee self-review or the manager review.')
                : 'Rejection is recorded as a final workflow decision for this approval step and requires a clear reason.');
        var destination = '';
        if (action === 'send_back' && !isManagement) {
            destination = '<label class="erp-field"><span>Return to</span><select class="erp-select" data-rf-modal-destination><option value="employee">Employee self-review</option><option value="manager">Manager review</option></select></label>';
        }
        var recommendationDecisions = isManagement ? collectManagementRecommendationDecisions() : [];
        openModal({
            type:'approval', action:action, step:step, recommendationDecisions:recommendationDecisions,
            title:title,
            subtitle:state.selected.item.employeeName + ' · ' + state.selected.item.cycleName,
            body:'<div class="rf-note"><h4>' + esc(title) + '</h4><p>' + esc(note) + '</p></div>' + destination + '<label class="erp-field"><span>' + (required ? 'Reason' : 'Decision note') + '</span><textarea class="erp-textarea" data-rf-modal-remarks placeholder="' + (required ? 'Explain what must be corrected and why…' : 'Optional approval comment…') + '"></textarea></label>',
            confirmLabel: action === 'approve' ? (isManagement ? 'Approve Final Decisions' : 'Approve') : (action === 'send_back' ? (isManagement ? 'Return to HR Calibration' : 'Return for Correction') : 'Reject'),
            danger:action === 'reject'
        });
    }
    function confirmCalibrationFinalize() {
        var payload = collectCalibrationPayload();
        if (!payload.calibration_id) { toast('Select a calibration record first.', true); return; }
        if (!String(payload.hr_final_rating || '').trim()) { toast('Enter the HR calibrated rating.', true); return; }
        if (String(payload.calibration_note || '').trim().length < 10) { toast('Enter a meaningful calibration note with at least 10 characters.', true); return; }
        openModal({type:'calibration-finalize',payload:payload,title:'Finalize HR Calibration',subtitle:state.selected.item.employeeName + ' · ' + state.selected.item.cycleName,body:'<div class="rf-stat-grid">' + stat('HR rating',payload.hr_final_rating) + stat('Final grade',payload.final_grade || 'Backend derived') + stat('Promotion',label(payload.promotion_recommendation || 'none')) + stat('Increment',label(payload.salary_increment_recommendation || 'none')) + '</div><div class="rf-note"><h4>Calibration note</h4><p>' + esc(payload.calibration_note) + '</p></div><div class="rf-note"><p>Finalizing creates or updates Final Results and prepares the Management Approval step.</p></div>',confirmLabel:'Finalize Calibration'});
    }
    function confirmAdjustment() {
        var detail = state.selected || {};
        var row = detail.calibration || {};
        var result = detail.result || {};
        var settings = detail.calibrationSettings || {};
        var preview = row.score_preview || result.score_preview || {};
        var current = numberOrNull(valueFirst(preview.weighted_score,row.weighted_score,row.calculated_score,result.weighted_score,result.final_score));
        var active = row.active_adjustment || {};
        var initialProposed = numberOrNull(valueFirst(active.proposed_score,current));
        var maximum = 100;
        var minimum = 0;
        var maxAdjustment = numberOrNull(valueFirst(row.max_adjustment_pct,settings.max_adjustment_pct,settings.visibility_rules && settings.visibility_rules.final_score_rules && settings.visibility_rules.final_score_rules.max_hr_adjustment_pct,15));
        openModal({
            type:'adjustment', currentScore:current, minimum:minimum, maximum:maximum, maxAdjustment:maxAdjustment,
            title:'Propose Score Adjustment',
            subtitle:detail.item.employeeName + ' · ' + detail.item.cycleName,
            body:'<div class="rf-adjust-preview"><div class="rf-stat"><span>Weighted score</span><strong>' + esc(percentDisplay(current)) + '</strong></div><div class="rf-stat"><span>Proposed score</span><strong data-rf-adjust-preview-score>' + esc(percentDisplay(initialProposed)) + '</strong></div><div class="rf-stat"><span>Difference</span><strong data-rf-adjust-difference>' + esc(initialProposed !== null && current !== null ? ((initialProposed-current)>0?'+':'') + formatNumber(initialProposed-current) + ' pts' : '—') + '</strong></div><div class="rf-stat"><span>Allowed change</span><strong>±' + esc(formatNumber(maxAdjustment)) + ' points</strong></div></div><label class="erp-field"><span>Proposed final score</span><input class="erp-input" type="number" min="0" max="100" step="0.01" value="' + esc(initialProposed === null ? '' : initialProposed) + '" data-rf-adjust-score></label><div class="rf-note"><h4>Why a separate proposal?</h4><p>The weighted formula remains unchanged. Every HR adjustment requires a reason, must stay inside the configured point limit, and remains visible in the audit history.</p></div><label class="erp-field"><span>Reason <strong aria-hidden="true">*</strong></span><textarea class="erp-textarea" data-rf-adjust-reason placeholder="Explain the fairness, consistency, policy, or evidence basis for this adjustment…">' + esc(active.reason || '') + '</textarea></label>',
            confirmLabel:'Save Proposal'
        });
        updateAdjustmentPreview();
    }

    function updateAdjustmentPreview() {
        if (!state.modal || state.modal.type !== 'adjustment') return;
        var input = els.modalBody.querySelector('[data-rf-adjust-score]');
        var preview = els.modalBody.querySelector('[data-rf-adjust-preview-score]');
        var differenceEl = els.modalBody.querySelector('[data-rf-adjust-difference]');
        var proposed = input ? numberOrNull(input.value) : null;
        var current = numberOrNull(state.modal.currentScore);
        if (preview) preview.textContent = percentDisplay(proposed);
        if (differenceEl) {
            var difference = proposed !== null && current !== null ? proposed - current : null;
            differenceEl.textContent = difference === null ? '—' : (difference > 0 ? '+' : '') + formatNumber(difference) + ' pts';
        }
    }


    function confirmResult(action) {
        var result = state.selected && state.selected.result || {};
        var copy = {
            publish:['Publish Final Result','Publishing makes the official score, grade, feedback, and employee-visible documents available to the employee. Acknowledgement remains separate, and approved salary/promotion outcomes continue independently in Outcome Actions.','Publish Result'],
            lock:['Lock Final Result','The published result will become a closed, read-only appraisal record. Outcome execution history remains governed separately.','Lock Result'],
            letter:['Generate Appraisal Letter','A new versioned document will be generated for this result.','Generate Letter']
        }[action];
        if (!copy) return;
        openModal({type:'result',action:action,resultId:result.id,title:copy[0],subtitle:state.selected.item.employeeName + ' · ' + state.selected.item.cycleName,body:'<div class="rf-note"><h4>' + esc(copy[0]) + '</h4><p>' + esc(copy[1]) + '</p></div>',confirmLabel:copy[2],danger:action === 'lock'});
    }

    function performModalAction() {
        if (!state.modal || state.busy) return;
        var modal = state.modal;
        if (modal.type === 'approval') {
            var remarksField = els.modalBody.querySelector('[data-rf-modal-remarks]');
            var remarks = remarksField ? String(remarksField.value || '').trim() : '';
            var destinationField = els.modalBody.querySelector('[data-rf-modal-destination]');
            var destination = destinationField ? String(destinationField.value || '') : '';
            if (modal.action !== 'approve' && remarks.length < 5) { toast('Enter a clear reason with at least 5 characters before continuing.', true); return; }
            return performRequest(endpoints.approvalAction,{assignment_id:state.selected.item.assignmentId,step_key:modal.step,action:modal.action,remarks:remarks,send_back_to:destination,recommendation_decisions:modal.recommendationDecisions||[]},'Approval action saved.');
        }
        if (modal.type === 'calibration-finalize') return performRequest(endpoints.calibrationFinalize,modal.payload,'Calibration finalized.');
        if (modal.type === 'adjustment') {
            var scoreField = els.modalBody.querySelector('[data-rf-adjust-score]');
            var reasonField = els.modalBody.querySelector('[data-rf-adjust-reason]');
            var proposed = scoreField ? numberOrNull(scoreField.value) : null;
            var reason = reasonField ? String(reasonField.value || '').trim() : '';
            if (proposed === null) { toast('Enter a valid proposed score.', true); return; }
            if (proposed < state.modal.minimum || proposed > state.modal.maximum) { toast('The proposed score must stay within the configured rating scale.', true); return; }
            var current = numberOrNull(state.modal.currentScore);
            if (current !== null && Math.abs(proposed - current) < 0.0001) { toast('Enter a score that differs from the current score.', true); return; }
            if (state.modal.maxAdjustment !== null && current !== null && Math.abs(proposed - current) > state.modal.maxAdjustment) { toast('The proposed adjustment exceeds the configured policy limit.', true); return; }
            if (reason.length < 8) { toast('Enter a meaningful adjustment reason with at least 8 characters.', true); return; }
            if (!endpoints.calibrationAdjust) { toast('The calibration adjustment endpoint is unavailable.', true); return; }
            return performRequest(endpoints.calibrationAdjust,{calibration_id:state.selected.item.calibrationId,proposed_score:proposed,reason:reason},'Score adjustment proposed.');
        }
        if (modal.type === 'bulk-letters') return performBulkLetters();
        if (modal.type === 'bulk-publish') return performBulkPublish();
        if (modal.type === 'outcome-apply') {
            var packageId = state.selectedOutcomePackage && state.selectedOutcomePackage.id;
            setBusy(true);
            return fetchJson(endpoints.outcomeApply,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({item_id:modal.itemId})}).then(function(json){closeModalForce();toast(json.message||'Outcome applied.');return loadOutcomeActions(packageId);}).catch(function(error){toast(error.message||'Unable to apply outcome.',true);}).finally(function(){setBusy(false);});
        }
        if (modal.type === 'outcome-record') {
            var recordDate = els.modalBody.querySelector('[data-rf-record-date]');
            var recordNote = els.modalBody.querySelector('[data-rf-record-note]');
            var completionNote = recordNote ? String(recordNote.value||'').trim() : '';
            if (completionNote.length < 5) { toast('Enter a clear completion note before recording this outcome.', true); return; }
            var recordPackageId = state.selectedOutcomePackage && state.selectedOutcomePackage.id;
            setBusy(true);
            return fetchJson(endpoints.outcomeRecord,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({item_id:modal.itemId,effective_date:recordDate?recordDate.value:'',completion_note:completionNote})}).then(function(json){closeModalForce();toast(json.message||'Outcome completion recorded.');return loadOutcomeActions(recordPackageId);}).catch(function(error){toast(error.message||'Unable to record outcome completion.',true);}).finally(function(){setBusy(false);});
        }
        if (modal.type === 'result') {
            var resultId = modal.resultId;
            if (modal.action === 'publish') return performRequest(endpoints.resultPublish,{result_id:resultId},'Final result published.');
            if (modal.action === 'lock') return performRequest(endpoints.resultLock,{result_id:resultId},'Final result locked.');
            if (modal.action === 'letter') { var select = page.querySelector('[data-rf-letter-type]'); return performRequest(endpoints.letterGenerate,{result_id:resultId,letter_type:select ? select.value : 'appraisal'},'Appraisal letter generated.'); }
        }
    }
    function performRequest(url, payload, successMessage) {
        setBusy(true);
        return fetchJson(url,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)}).then(function (json) { closeModalForce(); toast(json.message || successMessage); setBusy(false); return loadAll(true); }).catch(function (error) { toast(error.message || 'Action failed.', true); }).finally(function () { setBusy(false); });
    }
    function closeModalForce() { els.modal.hidden = true; state.modal = null; }
    function saveCalibrationDraft() {
        var payload = collectCalibrationPayload();
        if (!payload.calibration_id) { toast('Select a calibration record first.', true); return; }
        setBusy(true);
        fetchJson(endpoints.calibrationSave,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)}).then(function (json) { toast(json.message || 'Calibration draft saved.'); setBusy(false); return loadAll(true); }).catch(function (error) { toast(error.message || 'Unable to save calibration.', true); }).finally(function () { setBusy(false); });
    }
    function buildMissingQueue() {
        if (!permissions.build) return;
        openModal({type:'build',title:'Workflow Recovery',subtitle:'Backfill missing workflow steps for eligible legacy records',body:'<div class="rf-note"><h4>Recovery tool</h4><p>This is not part of the normal appraisal workflow. Existing approval steps are not duplicated. Use it only when older eligible records are missing approval queue entries.</p></div>',confirmLabel:'Run Recovery'});
    }
    function performBuild() {
        setBusy(true);
        fetchJson(endpoints.approvalBackfill,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({cycle_id:state.filters.cycle_id || 0})}).then(function (json) { toast(json.message || 'Approval queue built.'); closeModalForce(); setBusy(false); return loadAll(false); }).catch(function (error) { toast(error.message || 'Unable to build approval queue.', true); }).finally(function () { setBusy(false); });
    }

    function setView(view) {
        view = view || 'queue';
        state.activeView = view;
        try { sessionStorage.setItem('hrms_appraisal_ws_tab_review-finalize', view); } catch (ignore) {}
        Array.prototype.forEach.call(els.tabs || [], function (tab) { tab.classList.toggle('is-active', tab.getAttribute('data-rf-tab') === view); });
        Array.prototype.forEach.call(els.views || [], function (panel) { panel.hidden = panel.getAttribute('data-rf-view') !== view; });
        if (view === 'results') { renderFinalResults(); renderBatchSummary(); }
        if (view === 'outcomes') renderOutcomeActions();
        if (view === 'letters') renderLetterCenter();
        icons();
    }
    function resultItems() {
        return state.items.filter(function (item) { return item.resultId || ['publish','published','locked'].indexOf(item.stage) >= 0; });
    }
    function resultEligible(item, action) {
        if (!permissions.results) return false;
        if (action === 'publish') return item.stage === 'publish' && item.resultId > 0;
        if (action === 'letters') return (item.stage === 'published' || item.stage === 'locked') && item.resultId > 0;
        return false;
    }
    function selectedResultItems(action) {
        return resultItems().filter(function (item) { return !!state.selectedResults[item.key] && resultEligible(item, action); });
    }
    function syncBulkButtons() {
        var count = Object.keys(state.selectedResults).filter(function (key) { return state.selectedResults[key]; }).length;
        if (els.selectedCount) els.selectedCount.textContent = String(count);
        page.querySelectorAll('[data-rf-bulk-action]').forEach(function (button) {
            var action = button.getAttribute('data-rf-bulk-action');
            button.disabled = selectedResultItems(action).length === 0;
        });
    }
    function setBatchSummary(title, outcomes) {
        outcomes = outcomes || [];
        state.batchSummary = {title:title || 'Batch outcome', outcomes:outcomes, createdAt:new Date()};
        renderBatchSummary();
    }
    function renderBatchSummary() {
        if (!els.batchSummary) return;
        var summary = state.batchSummary;
        if (!summary || !summary.outcomes || !summary.outcomes.length) { els.batchSummary.hidden = true; els.batchSummary.innerHTML = ''; return; }
        var successful = summary.outcomes.filter(function (row) { return row.success; }).length;
        var failed = summary.outcomes.length - successful;
        els.batchSummary.hidden = false;
        els.batchSummary.innerHTML = '<div class="rf-batch-head"><div><h3>' + esc(summary.title) + '</h3><p class="rf-help">' + esc(successful + ' successful · ' + failed + ' failed · ' + summary.createdAt.toLocaleTimeString([], {hour:'numeric',minute:'2-digit'})) + '</p></div><button type="button" class="erp-icon-btn" data-rf-dismiss-batch aria-label="Dismiss batch summary"><i data-lucide="x"></i></button></div><div class="rf-stat-grid">' + stat('Processed',summary.outcomes.length) + stat('Successful',successful) + stat('Failed',failed) + '</div><div class="rf-batch-outcomes">' + summary.outcomes.map(function (row) { return '<article class="rf-batch-row"><div><strong>' + esc(row.employeeName || ('Result #' + row.resultId)) + '</strong><span>' + esc(row.message || (row.success ? 'Completed successfully.' : 'Action failed.')) + '</span></div>' + chip(row.success ? 'Success' : 'Failed',row.success ? 'green' : 'red') + '</article>'; }).join('') + '</div>';
        icons();
    }
    function normalizeBulkOutcomes(json, rows, successMessage) {
        var data = json && json.data ? json.data : (json || {});
        var raw = data.outcomes || data.results || data.items || [];
        if ((!Array.isArray(raw) || !raw.length) && (Array.isArray(data.published) || Array.isArray(data.generated) || Array.isArray(data.failed))) {
            raw = [];
            (data.published || []).forEach(function (entry) { raw.push(Object.assign({success:true,status:'published'},entry)); });
            (data.generated || []).forEach(function (entry) { raw.push(Object.assign({success:true,status:'generated'},entry)); });
            (data.failed || []).forEach(function (entry) { raw.push(Object.assign({success:false,status:'failed'},entry)); });
        }
        if (!Array.isArray(raw) || !raw.length) return rows.map(function (item) { return {resultId:item.resultId,employeeName:item.employeeName,success:true,message:json && json.message ? json.message : successMessage}; });
        return raw.map(function (entry) {
            var resultId = parseInt(valueFirst(entry.result_id,entry.id,0),10) || 0;
            var item = rows.find(function (candidate) { return candidate.resultId === resultId; }) || {};
            var status = String(valueFirst(entry.status,entry.outcome,'')).toLowerCase();
            var success = entry.success === true || ['success','published','generated','completed','already_published'].indexOf(status) >= 0;
            return {resultId:resultId,employeeName:valueFirst(entry.employee_name,item.employeeName,'Result #' + resultId),success:success,message:valueFirst(entry.message,entry.error_message,success ? successMessage : 'Action failed.')};
        });
    }
    function renderFinalResults() {
        if (!els.resultsTable) return;
        var rows = resultItems();
        if (els.resultCount) els.resultCount.textContent = String(rows.length);
        if (!rows.length) {
            els.resultsTable.innerHTML = '<div class="rf-state"><strong>No final results yet</strong><p>Results appear after calibration and any required management approval are complete.</p></div>';
            syncBulkButtons();
            return;
        }
        var html = '<table class="rf-table"><thead><tr><th><input class="rf-check" type="checkbox" data-rf-check-all aria-label="Select all visible eligible results"' + (permissions.results ? '' : ' disabled') + '></th><th>Employee</th><th>Final</th><th>Grade</th><th>Status</th><th>Acknowledgement</th><th>Letters</th><th>Action</th></tr></thead><tbody>';
        html += rows.map(function (item) {
            var result = item.result || {};
            var ack = result.acknowledgement || {};
            var selected = !!state.selectedResults[item.key];
            var selectable = resultEligible(item,'publish') || resultEligible(item,'letters');
            var letterCount = (result.letters || []).length;
            var actionBtn = '';
            if (item.stage === 'management') actionBtn = '<button type="button" class="erp-btn primary" data-rf-open-stage="' + esc(item.key) + '"><i data-lucide="shield-check"></i> Review &amp; Approve</button>';
            else if (item.stage === 'calibration') actionBtn = '<button type="button" class="erp-btn" data-rf-open-stage="' + esc(item.key) + '"><i data-lucide="sliders-horizontal"></i> Open Calibration</button>';
            else if (item.stage === 'publish' && permissions.results) actionBtn = '<button type="button" class="erp-btn primary" data-rf-open-stage="' + esc(item.key) + '"><i data-lucide="send"></i> Publish eligible</button>';
            else if (item.stage === 'published' || item.stage === 'locked') actionBtn = '<button type="button" class="erp-btn" data-rf-open-stage="' + esc(item.key) + '"><i data-lucide="eye"></i> View</button>';
            else actionBtn = '<button type="button" class="erp-btn" data-rf-open-stage="' + esc(item.key) + '"><i data-lucide="arrow-up-right"></i> Open</button>';
            return '<tr class="' + (selected ? 'is-selected' : '') + '"><td><input class="rf-check" type="checkbox" data-rf-result-check="' + esc(item.key) + '"' + (selected ? ' checked' : '') + (selectable ? '' : ' disabled') + '></td><td><strong>' + esc(item.employeeName) + '</strong><br><span class="rf-help">' + esc(item.employeeCode) + ' · ' + esc(item.departmentName) + '</span></td><td>' + esc(item.score) + '</td><td>' + esc(item.grade) + '</td><td>' + chip(item.stageLabel,item.stage) + '</td><td>' + chip(ack.acknowledged ? 'Acknowledged' : (ack.disputed ? 'Disputed' : 'Pending'),ack.acknowledged ? 'green' : (ack.disputed ? 'red' : 'orange')) + '</td><td>' + esc(letterCount) + '</td><td>' + actionBtn + '</td></tr>';
        }).join('');
        html += '</tbody></table>';
        els.resultsTable.innerHTML = html;
        syncBulkButtons();
        renderBatchSummary();
        icons();
    }
    function renderLetterCenter() {
        if (!els.lettersTable) return;
        var rows = [];
        resultItems().forEach(function (item) {
            ((item.result && item.result.letters) || []).forEach(function (letter) { rows.push({item:item,letter:letter}); });
        });
        var q = String(state.letterFilters.q || '').toLowerCase();
        rows = rows.filter(function (row) {
            var type = String(row.letter.letter_type || 'appraisal').toLowerCase();
            var status = String(row.letter.status || 'generated').toLowerCase();
            if (state.letterFilters.type !== 'all' && type !== state.letterFilters.type) return false;
            if (state.letterFilters.status !== 'all' && status !== state.letterFilters.status) return false;
            if (q) {
                var text = [row.item.employeeName,row.item.employeeCode,row.item.cycleName,row.item.departmentName,row.letter.letter_type_label,type,status].join(' ').toLowerCase();
                if (text.indexOf(q) < 0) return false;
            }
            return true;
        });
        if (els.letterCount) els.letterCount.textContent = String(rows.length);
        if (!rows.length) {
            els.lettersTable.innerHTML = '<div class="rf-state"><strong>No matching letters</strong><p>Generate letters from eligible results or change the Letter Center filters.</p></div>';
            return;
        }
        var html = '<table class="rf-table"><thead><tr><th>Employee</th><th>Cycle</th><th>Letter type</th><th>Version</th><th>Status</th><th>Generated</th><th>File</th></tr></thead><tbody>';
        html += rows.map(function (row) {
            var url = safeUrl(row.letter.url || row.letter.preview_url || row.letter.download_url || '');
            return '<tr><td><strong>' + esc(row.item.employeeName) + '</strong><br><span class="rf-help">' + esc(row.item.employeeCode) + '</span></td><td>' + esc(row.item.cycleName) + '</td><td>' + esc(row.letter.letter_type_label || label(row.letter.letter_type || 'appraisal')) + '</td><td>' + esc(valueFirst(row.letter.version_no,row.letter.version,'—')) + '</td><td>' + chip(row.letter.status_label || label(row.letter.status || 'generated'),row.letter.status) + '</td><td>' + esc(valueFirst(row.letter.generated_at_label,row.letter.created_at_label,'—')) + '</td><td>' + (url ? '<a class="rf-file" href="' + esc(url) + '" target="_blank" rel="noopener"><i data-lucide="download"></i> Open</a>' : '—') + '</td></tr>';
        }).join('');
        html += '</tbody></table>';
        els.lettersTable.innerHTML = html;
        icons();
    }
    function openBulkLetters() {
        var rows = selectedResultItems('letters');
        if (!rows.length) { toast('Select at least one published or locked result.', true); return; }
        openModal({type:'bulk-letters',title:'Generate Appraisal Letters',subtitle:rows.length + ' eligible result(s) selected',body:'<div class="rf-stat-grid">' + stat('Selected',rows.length) + stat('Eligible',rows.length) + stat('Ineligible',Math.max(0,Object.keys(state.selectedResults).filter(function (key) { return state.selectedResults[key]; }).length - rows.length)) + '</div><label class="erp-field"><span>Letter type</span><select class="erp-select" data-rf-bulk-letter-type><option value="appraisal">Appraisal Letter</option><option value="increment">Increment Letter</option><option value="promotion">Promotion Letter</option><option value="confirmation">Confirmation Letter</option><option value="transfer">Transfer Letter</option><option value="pip">PIP Letter</option><option value="training">Training Letter</option></select></label><label class="erp-field"><span>Effective date</span><input class="erp-input" type="date" data-rf-bulk-effective-date></label><label class="erp-field"><span>Optional note</span><textarea class="erp-textarea" data-rf-bulk-note placeholder="Internal batch note…"></textarea></label>',confirmLabel:'Generate Letters'});
    }
    function openBulkPublish() {
        var rows = selectedResultItems('publish');
        if (!rows.length) { toast('Select at least one result that is ready to publish.', true); return; }
        openModal({type:'bulk-publish',title:'Publish Selected Results',subtitle:rows.length + ' result(s) will become visible to employees',body:'<div class="rf-note"><h4>Immediate employee visibility</h4><p>Publishing reveals the final result immediately. Acknowledgement remains a separate optional action.</p></div><div class="rf-stat-grid">' + stat('Ready to publish',rows.length) + stat('Other selected',Math.max(0,Object.keys(state.selectedResults).filter(function (key) { return state.selectedResults[key]; }).length - rows.length)) + '</div>',confirmLabel:'Publish Results'});
    }
    function performBulkLetters() {
        var rows = selectedResultItems('letters');
        var typeField = els.modalBody.querySelector('[data-rf-bulk-letter-type]');
        var dateField = els.modalBody.querySelector('[data-rf-bulk-effective-date]');
        var noteField = els.modalBody.querySelector('[data-rf-bulk-note]');
        var payload = {result_ids:rows.map(function (item) { return item.resultId; }),letter_type:typeField ? typeField.value : 'appraisal',effective_date:dateField ? dateField.value : '',note:noteField ? String(noteField.value || '').trim() : ''};
        if (!rows.length) { toast('No eligible results remain selected.', true); return; }
        setBusy(true);
        return fetchJson(endpoints.lettersBulk,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)}).then(function (json) {
            closeModalForce();
            var outcomes = normalizeBulkOutcomes(json,rows,'Letter generated.');
            state.selectedResults = {};
            setBatchSummary('Letter generation batch',outcomes);
            toast(outcomes.filter(function (row) { return row.success; }).length + ' letter(s) generated.');
            setBusy(false);
            return loadAll(true);
        }).catch(function (error) {
            closeModalForce();
            setBatchSummary('Letter generation batch',rows.map(function (item) { return {resultId:item.resultId,employeeName:item.employeeName,success:false,message:error.message || 'Letter generation failed.'}; }));
            toast(error.message || 'Bulk letter generation failed.', true);
        }).finally(function () { setBusy(false); });
    }
    function performBulkPublish() {
        var rows = selectedResultItems('publish');
        if (!rows.length) return;
        setBusy(true);
        var endpoint = endpoints.resultsBulkPublish || endpoints.resultPublish;
        var request = endpoints.resultsBulkPublish
            ? fetchJson(endpoint,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({result_ids:rows.map(function(item){return item.resultId;})})})
            : Promise.allSettled(rows.map(function (item) { return fetchJson(endpoint,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({result_id:item.resultId})}); })).then(function(results){return {data:{outcomes:results.map(function(result,index){return {result_id:rows[index].resultId,success:result.status==='fulfilled',message:result.status==='fulfilled'?valueFirst(result.value&&result.value.message,'Published successfully.'):valueFirst(result.reason&&result.reason.message,'Publication failed.')};})}};});
        return request.then(function (json) {
            closeModalForce();
            var outcomes = normalizeBulkOutcomes(json,rows,'Published successfully.');
            state.selectedResults = {};
            setBatchSummary('Publication batch',outcomes);
            var successful = outcomes.filter(function (row) { return row.success; }).length;
            toast(successful + ' of ' + outcomes.length + ' result(s) published.', successful === 0);
            setBusy(false);
            return loadAll(true);
        }).catch(function(error){
            closeModalForce();
            setBatchSummary('Publication batch',rows.map(function(item){return {resultId:item.resultId,employeeName:item.employeeName,success:false,message:error.message||'Publication failed.'};}));
            toast(error.message||'Bulk publication failed.',true);
        }).finally(function () { setBusy(false); });
    }


    function formatAmount(value) {
        var n = numberOrNull(value);
        if (n === null) return '—';
        try { return new Intl.NumberFormat(undefined,{maximumFractionDigits:2}).format(n); } catch (e) { return formatNumber(n); }
    }
    function renderOutcomeActions() {
        if (!permissions.outcomes || !els.outcomeTable) return;
        var data = state.datasets.outcomes || {};
        if (data.schema_ready === false) {
            els.outcomeTable.innerHTML = '<div class="rf-state"><strong>Outcome Actions schema required</strong><p>Apply the additive appraisal outcomes migration before using this workspace. Missing: ' + esc((data.missing_tables || []).join(', ')) + '</p></div>';
            if (els.outcomeKpis) els.outcomeKpis.innerHTML = '';
            return;
        }
        var summary = data.summary || {};
        if (els.outcomeKpis) {
            var metrics = [
                ['Pending HR Action',summary.pending_hr||0,'briefcase-business','purple'],
                ['Ready to Apply',summary.ready||0,'check-circle-2','blue'],
                ['Scheduled',summary.scheduled||0,'calendar-clock','orange'],
                ['Applied',summary.applied||0,'badge-check','green'],
                ['Exceptions',summary.exceptions||0,'triangle-alert','red']
            ];
            els.outcomeKpis.innerHTML = metrics.map(function (m) { return '<div class="rf-kpi"><div><span>'+esc(m[0])+'</span><strong>'+esc(m[1])+'</strong></div><span class="rf-kpi-icon rf-tone-'+esc(m[3])+'"><i data-lucide="'+esc(m[2])+'"></i></span><small>Approved appraisal outcomes</small></div>'; }).join('');
        }
        if (els.outcomeCycle) {
            var current = els.outcomeCycle.value;
            els.outcomeCycle.innerHTML = '<option value="">All cycles</option>' + (data.cycle_options || []).map(function (row) { return '<option value="'+esc(row.id)+'">'+esc(row.label||row.cycle_name||('Cycle #'+row.id))+'</option>'; }).join('');
            els.outcomeCycle.value = current || state.outcomeFilters.cycle_id || '';
        }
        var rows = data.rows || [];
        if (!rows.length) {
            els.outcomeTable.innerHTML = '<div class="rf-state"><strong>No Outcome Actions found</strong><p>Management-approved increment, promotion, development, or employment outcomes will appear here automatically.</p></div>';
            icons(); return;
        }
        var html = '<table class="rf-outcome-table"><thead><tr><th>Employee</th><th>Cycle</th><th>Approved outcomes</th><th>Status</th><th>Progress</th><th>Action</th></tr></thead><tbody>';
        html += rows.map(function (row) {
            return '<tr><td><div class="rf-outcome-employee"><strong>'+esc(row.employee_name||'Employee')+'</strong><span>'+esc(row.employee_code||'')+(row.department_name?' · '+esc(row.department_name):'')+'</span></div></td><td><div class="rf-outcome-employee"><strong>'+esc(row.cycle_name||'Cycle')+'</strong><span>'+esc(row.cycle_code||'')+'</span></div></td><td>'+esc(row.outcome_label||'Approved outcome')+'</td><td>'+chip(row.package_status_label||label(row.package_status),row.package_status)+'</td><td>'+esc((row.applied_count||0)+' / '+(row.item_count||0)+' applied')+'</td><td><button type="button" class="erp-btn" data-rf-outcome-open="'+esc(row.id)+'"><i data-lucide="arrow-right"></i> Open</button></td></tr>';
        }).join('');
        html += '</tbody></table>';
        els.outcomeTable.innerHTML = html;
        icons();
    }
    function loadOutcomeActions(selectPackageId) {
        if (!permissions.outcomes || !endpoints.outcomeData) return Promise.resolve();
        var params = Object.assign({},state.outcomeFilters);
        if (selectPackageId) params.package_id = selectPackageId;
        return fetchJson(queryUrl(endpoints.outcomeData,params)).then(function (json) {
            state.datasets.outcomes = json.data || {};
            renderOutcomeActions();
            if (selectPackageId && state.datasets.outcomes.selected_package) {
                state.selectedOutcomePackage = state.datasets.outcomes.selected_package;
                renderOutcomeDrawer();
            }
            return json;
        }).catch(function (error) { toast(error.message||'Unable to load Outcome Actions.',true); });
    }
    function openOutcomePackage(packageId) {
        packageId = parseInt(packageId||0,10)||0;
        if (!packageId) return;
        if (els.outcomeDrawer) els.outcomeDrawer.hidden = false;
        if (els.outcomeBody) els.outcomeBody.innerHTML = hrmsLoadingHtml('panel', 'Loading outcome package');
        return loadOutcomeActions(packageId);
    }
    function closeOutcomeDrawer() {
        if (els.outcomeDrawer) els.outcomeDrawer.hidden = true;
        state.selectedOutcomePackage = null;
    }
    function outcomeDesignationOptions(selected) {
        var rows = (state.datasets.outcomes && state.datasets.outcomes.designations) || [];
        return '<option value="">Select designation</option>' + rows.map(function (row) { return '<option value="'+esc(row.id)+'"'+(String(row.id)===String(selected||'')?' selected':'')+'>'+esc(row.designation_name||row.label||('#'+row.id))+'</option>'; }).join('');
    }
    function outcomeDepartmentOptions(selected) {
        var rows = (state.datasets.outcomes && state.datasets.outcomes.departments) || [];
        return '<option value="">Keep / designation default</option>' + rows.map(function (row) { return '<option value="'+esc(row.id)+'"'+(String(row.id)===String(selected||'')?' selected':'')+'>'+esc(row.department_name||row.label||('#'+row.id))+'</option>'; }).join('');
    }
    function outcomePeopleOptions(selected, employeeId) {
        var rows = (state.datasets.outcomes && state.datasets.outcomes.people) || [];
        return '<option value="">Keep current / not assigned</option>' + rows.filter(function(row){return String(row.id)!==String(employeeId||'');}).map(function (row) { var text=(row.display_name||'Employee')+(row.employee_code?' · '+row.employee_code:''); return '<option value="'+esc(row.id)+'"'+(String(row.id)===String(selected||'')?' selected':'')+'>'+esc(text)+'</option>'; }).join('');
    }
    function outcomeDesignationName(id) {
        var rows=(state.datasets.outcomes&&state.datasets.outcomes.designations)||[];
        var match=rows.find(function(row){return String(row.id)===String(id||'');});
        return match ? (match.designation_name||match.label||('Designation #'+id)) : (id ? 'Designation #'+id : 'Promotion approved');
    }
    function renderOutcomeDrawer() {
        var pkg = state.selectedOutcomePackage || {};
        if (!pkg.id || !els.outcomeBody) return;
        if (els.outcomeTitle) els.outcomeTitle.textContent = pkg.employee_name || 'Outcome Actions';
        if (els.outcomeSubtitle) els.outcomeSubtitle.textContent = (pkg.employee_code||'') + (pkg.cycle_name ? ' · '+pkg.cycle_name : '');
        var html = '<section class="rf-outcome-package-head"><div><h4>'+esc(pkg.employee_name||'Employee')+'</h4><p>'+esc(pkg.employee_code||'')+(pkg.current_department_name?' · '+esc(pkg.current_department_name):'')+(pkg.current_designation_name?' · '+esc(pkg.current_designation_name):'')+'<br>'+esc(pkg.cycle_name||'')+(pkg.final_score!==null&&pkg.final_score!==undefined?' · Final score '+esc(percentDisplay(pkg.final_score)):'')+(pkg.final_grade?' · Grade '+esc(pkg.final_grade):'')+'</p></div>'+chip(pkg.package_status_label||label(pkg.package_status),pkg.package_status)+'</section>';
        (pkg.items || []).forEach(function (item) {
            var approved=item.approved_payload||{}, exec=item.execution_payload||{};
            var helper=item.action_type==='salary_increment' ? 'Management-approved compensation decision' : (item.action_type==='promotion' ? 'Management-approved career decision' : 'Approved HR follow-up outcome');
            html += '<section class="rf-outcome-item" data-rf-outcome-item="'+esc(item.id)+'"><div class="rf-outcome-item-head"><div><strong>'+esc(item.action_type_label||label(item.action_type))+'</strong><small>'+esc(helper)+'</small></div>'+chip(item.execution_status_label||label(item.execution_status),item.execution_status)+'</div><div class="rf-outcome-item-body">';
            if (item.action_type === 'salary_increment') {
                var currentGross=numberOrNull(pkg.current_salary&&pkg.current_salary.monthly_gross), approvedPct=numberOrNull(approved.salary_increment_percent), suggested=(currentGross!==null&&approvedPct!==null)?Math.round(currentGross*(1+approvedPct/100)*100)/100:null;
                var finalGross=valueFirst(exec.final_monthly_gross,suggested,'');
                html += '<div class="rf-outcome-before-after"><div class="rf-outcome-snapshot"><span>Current monthly gross</span><strong>'+esc(formatAmount(currentGross))+'</strong></div><div class="rf-outcome-snapshot"><span>Management approved</span><strong>'+esc(approvedPct!==null?formatPercent(approvedPct):'Increment approved')+'</strong></div></div>';
                html += '<div class="rf-outcome-form"><label class="erp-field"><span>Final new monthly gross</span><input class="erp-input" type="number" min="0" step="0.01" data-rf-outcome-field="final_monthly_gross" value="'+esc(finalGross)+'"'+(item.can_prepare?'':' disabled')+'></label><label class="erp-field"><span>Effective date</span><input class="erp-input" type="date" data-rf-outcome-field="effective_date" value="'+esc(item.effective_date||'')+'"'+(item.can_prepare?'':' disabled')+'></label><label class="erp-field rf-full"><span>HR execution note</span><textarea class="erp-textarea" data-rf-outcome-field="execution_note"'+(item.can_prepare?'':' disabled')+'>'+esc(exec.execution_note||'')+'</textarea></label><label class="erp-field rf-full"><span>Override reason</span><textarea class="erp-textarea" data-rf-outcome-field="override_reason" placeholder="Required only when changing beyond the approved decision"'+(item.can_override?'':' disabled')+'>'+esc(item.override_reason||'')+'</textarea></label></div>';
            } else if (item.action_type === 'promotion') {
                var approvedDesignation=valueFirst(approved.new_designation_id,approved.proposed_designation_id,'');
                html += '<div class="rf-outcome-before-after"><div class="rf-outcome-snapshot"><span>Current designation</span><strong>'+esc((pkg.current_job&&pkg.current_job.designation_name)||pkg.current_designation_name||'—')+'</strong></div><div class="rf-outcome-snapshot"><span>Management approved</span><strong>'+esc(outcomeDesignationName(approvedDesignation))+'</strong></div></div>';
                html += '<div class="rf-outcome-form"><label class="erp-field"><span>Final designation</span><select class="erp-select" data-rf-outcome-field="new_designation_id"'+(item.can_prepare?'':' disabled')+'>'+outcomeDesignationOptions(valueFirst(exec.new_designation_id,approvedDesignation,''))+'</select></label><label class="erp-field"><span>Department</span><select class="erp-select" data-rf-outcome-field="department_id"'+(item.can_prepare?'':' disabled')+'>'+outcomeDepartmentOptions(valueFirst(exec.department_id,pkg.current_department_id,''))+'</select></label><label class="erp-field"><span>Reporting manager</span><select class="erp-select" data-rf-outcome-field="reports_to_user_id"'+(item.can_prepare?'':' disabled')+'>'+outcomePeopleOptions(valueFirst(exec.reports_to_user_id,pkg.current_job&&pkg.current_job.reports_to_user_id,''),pkg.employee_user_id)+'</select></label><label class="erp-field"><span>Effective date</span><input class="erp-input" type="date" data-rf-outcome-field="effective_date" value="'+esc(item.effective_date||'')+'"'+(item.can_prepare?'':' disabled')+'></label><label class="erp-field rf-full"><span>HR execution note</span><textarea class="erp-textarea" data-rf-outcome-field="execution_note"'+(item.can_prepare?'':' disabled')+'>'+esc(exec.execution_note||'')+'</textarea></label><label class="erp-field rf-full"><span>Override reason</span><textarea class="erp-textarea" data-rf-outcome-field="override_reason" placeholder="Required only when changing the approved designation"'+(item.can_override?'':' disabled')+'>'+esc(item.override_reason||'')+'</textarea></label></div>';
            } else {
                html += '<div class="rf-note"><h4>No direct system mutation</h4><p>This approved outcome belongs to a dedicated HR process. Prepare an execution note, complete it in the owning process, then record completion here for appraisal audit continuity.</p></div><div class="rf-outcome-form"><label class="erp-field"><span>Effective date</span><input class="erp-input" type="date" data-rf-outcome-field="effective_date" value="'+esc(item.effective_date||'')+'"'+(item.can_prepare?'':' disabled')+'></label><label class="erp-field rf-full"><span>HR execution note</span><textarea class="erp-textarea" data-rf-outcome-field="execution_note"'+(item.can_prepare?'':' disabled')+'>'+esc(exec.execution_note||'')+'</textarea></label></div>';
            }
            html += '<div class="rf-outcome-actions">';
            if (item.can_prepare && item.execution_status !== 'applied') html += '<button type="button" class="erp-btn" data-rf-outcome-save="'+esc(item.id)+'"><i data-lucide="save"></i> Save Preparation</button>';
            if (item.handler_mode === 'system_apply' && item.can_apply_now) html += '<button type="button" class="erp-btn primary" data-rf-outcome-apply="'+esc(item.id)+'"><i data-lucide="check-circle-2"></i> Apply Change</button>';
            else if (item.handler_mode === 'system_apply' && item.can_apply && String(item.execution_status)==='scheduled' && !item.is_due) html += '<span class="rf-chip orange"><i data-lucide="calendar-clock"></i> Scheduled for '+esc(item.effective_date_label||item.effective_date||'future date')+'</span>';
            if (item.handler_mode === 'record_only' && item.can_record && item.execution_status !== 'applied') html += '<button type="button" class="erp-btn primary" data-rf-outcome-record="'+esc(item.id)+'"><i data-lucide="clipboard-check"></i> Record Completed</button>';
            html += '</div></div></section>';
        });
        html += '<section class="rf-outcome-item"><div class="rf-outcome-item-head"><div><strong>Outcome history</strong><small>Business and execution audit timeline</small></div></div><div class="rf-outcome-item-body"><div class="rf-outcome-event-list">'+((pkg.events||[]).length?(pkg.events||[]).map(function(e){return '<div class="rf-outcome-event"><div><strong>'+esc(e.event_label||label(e.event_key))+'</strong><span>'+esc(e.actor_name||'System')+'</span></div><span>'+esc(e.created_at_label||'')+'</span></div>';}).join(''):'<div class="rf-state"><strong>No outcome events yet</strong><p>Preparation and execution events will appear here.</p></div>')+'</div></div></section>';
        els.outcomeBody.innerHTML=html; icons();
    }
    function collectOutcomePreparation(itemId) {
        var card=els.outcomeBody&&els.outcomeBody.querySelector('[data-rf-outcome-item="'+itemId+'"]');
        if(!card) return null;
        var payload={item_id:parseInt(itemId,10)||0};
        card.querySelectorAll('[data-rf-outcome-field]').forEach(function(field){payload[field.getAttribute('data-rf-outcome-field')]=field.value;});
        return payload;
    }
    function saveOutcomePreparation(itemId) {
        var payload=collectOutcomePreparation(itemId); if(!payload) return;
        setBusy(true);
        fetchJson(endpoints.outcomePrepare,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)}).then(function(json){toast(json.message||'Outcome preparation saved.');var pkg=json.data&&json.data.selected_package;var id=pkg&&pkg.id?pkg.id:(state.selectedOutcomePackage&&state.selectedOutcomePackage.id);return loadOutcomeActions(id);}).catch(function(error){toast(error.message||'Unable to save outcome preparation.',true);}).finally(function(){setBusy(false);});
    }
    function confirmOutcomeApply(itemId) {
        var pkg=state.selectedOutcomePackage||{}, item=(pkg.items||[]).find(function(row){return parseInt(row.id,10)===parseInt(itemId,10);}); if(!item)return;
        openModal({type:'outcome-apply',itemId:item.id,title:'Apply '+(item.action_type_label||label(item.action_type)),subtitle:(pkg.employee_name||'Employee')+' · '+(pkg.cycle_name||''),body:'<div class="rf-note"><h4>Apply approved change</h4><p>This writes the prepared change to the authoritative '+esc(item.action_type==='salary_increment'?'Payroll salary history':'Employee job history')+'. The action is idempotency-guarded and cannot be applied before its effective date.</p></div>',confirmLabel:'Apply Change'});
    }
    function confirmOutcomeRecord(itemId) {
        var pkg=state.selectedOutcomePackage||{}, item=(pkg.items||[]).find(function(row){return parseInt(row.id,10)===parseInt(itemId,10);}); if(!item)return;
        var prepared=item.execution_payload||{};
        openModal({type:'outcome-record',itemId:item.id,title:'Record '+(item.action_type_label||label(item.action_type))+' Completed',subtitle:(pkg.employee_name||'Employee')+' · '+(pkg.cycle_name||''),body:'<div class="rf-note"><h4>Record external HR completion</h4><p>This does not simulate a system mutation. Use it only after the approved outcome was actually completed in its owning HR process.</p></div><label class="erp-field"><span>Effective date</span><input class="erp-input" type="date" data-rf-record-date value="'+esc(item.effective_date||'')+'"></label><label class="erp-field"><span>Completion note</span><textarea class="erp-textarea" data-rf-record-note>'+esc(prepared.execution_note||'')+'</textarea></label>',confirmLabel:'Record Completed'});
    }


    page.addEventListener('click', function (event) {
        var tab = event.target.closest('[data-rf-tab]');
        if (tab) { setView(tab.getAttribute('data-rf-tab')); return; }
        if (event.target.closest('[data-rf-mobile-back]')) { if (els.workspace) els.workspace.classList.remove('is-detail-mode'); return; }
        if (event.target.closest('[data-rf-go-results]')) { setView('results'); return; }
        if (event.target.closest('[data-rf-go-outcomes]')) { setView('outcomes'); return; }
        var outcomeOpen = event.target.closest('[data-rf-outcome-open]');
        if (outcomeOpen) { openOutcomePackage(outcomeOpen.getAttribute('data-rf-outcome-open')); return; }
        if (event.target.closest('[data-rf-outcome-close]')) { closeOutcomeDrawer(); return; }
        if (els.outcomeDrawer && event.target === els.outcomeDrawer) { closeOutcomeDrawer(); return; }
        var outcomeSave = event.target.closest('[data-rf-outcome-save]');
        if (outcomeSave) { saveOutcomePreparation(outcomeSave.getAttribute('data-rf-outcome-save')); return; }
        var outcomeApply = event.target.closest('[data-rf-outcome-apply]');
        if (outcomeApply) { confirmOutcomeApply(outcomeApply.getAttribute('data-rf-outcome-apply')); return; }
        var outcomeRecord = event.target.closest('[data-rf-outcome-record]');
        if (outcomeRecord) { confirmOutcomeRecord(outcomeRecord.getAttribute('data-rf-outcome-record')); return; }
        if (event.target.closest('[data-rf-outcome-clear]')) { state.outcomeFilters={q:'',cycle_id:'',action_type:'all',status:'all'}; if(els.outcomeFilter)els.outcomeFilter.reset(); loadOutcomeActions(); return; }
        if (event.target.closest('[data-rf-outcome-sync]')) {
            if (!endpoints.outcomeSync) { toast('Outcome synchronization endpoint is unavailable.',true); return; }
            setBusy(true);
            fetchJson(endpoints.outcomeSync,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({})}).then(function(json){toast(json.message||'Approved outcomes synchronized.');return loadOutcomeActions();}).catch(function(error){toast(error.message||'Unable to synchronize approved outcomes.',true);}).finally(function(){setBusy(false);});
            return;
        }
        var selectAction = event.target.closest('[data-rf-select-action]');
        if (selectAction) { var mode = selectAction.getAttribute('data-rf-select-action'); state.selectedResults={}; resultItems().forEach(function (item) { if (resultEligible(item,mode)) state.selectedResults[item.key]=true; }); renderFinalResults(); return; }
        if (event.target.closest('[data-rf-clear-selection]')) { state.selectedResults={}; renderFinalResults(); return; }
        if (event.target.closest('[data-rf-dismiss-batch]')) { state.batchSummary=null; renderBatchSummary(); return; }
        var bulkAction = event.target.closest('[data-rf-bulk-action]');
        if (bulkAction) { if (bulkAction.getAttribute('data-rf-bulk-action') === 'letters') openBulkLetters(); else openBulkPublish(); return; }
        var modeCard = event.target.closest('[data-rf-mode]');
        if (modeCard) { state.mode = String(modeCard.getAttribute('data-rf-mode') || 'needs'); applyFilters(); return; }
        var openStage = event.target.closest('[data-rf-open-stage]');
        if (openStage) {
            event.preventDefault();
            var openKey = openStage.getAttribute('data-rf-open-stage') || '';
            var openItem = state.items.find(function (candidate) { return candidate.key === openKey; });
            if (openItem && openItem.stage) {
                state.filters.stage = openItem.stage === 'published' || openItem.stage === 'locked' ? 'all' : openItem.stage;
                if (els.filter && els.filter.stage) els.filter.stage.value = state.filters.stage;
                state.mode = 'all';
                applyFilters();
            }
            setView('queue');
            selectItem(openKey, false);
            return;
        }
        var queueCard = event.target.closest('[data-rf-key]');
        if (queueCard) { selectItem(queueCard.getAttribute('data-rf-key'), false); return; }
        var approval = event.target.closest('[data-rf-approval]');
        if (approval) { confirmApproval(approval.getAttribute('data-rf-approval')); return; }
        var calAction = event.target.closest('[data-rf-cal-action]');
        if (calAction) { var calMode = calAction.getAttribute('data-rf-cal-action'); if (calMode === 'save') saveCalibrationDraft(); else if (calMode === 'adjust') confirmAdjustment(); else confirmCalibrationFinalize(); return; }
        var resultAction = event.target.closest('[data-rf-result-action]');
        if (resultAction) { confirmResult(resultAction.getAttribute('data-rf-result-action')); return; }
        if (event.target.closest('[data-rf-reload]')) { loadAll(true); return; }
        if (event.target.closest('[data-rf-clear]')) { state.filters = {q:'',cycle_id:'',stage:'all',status:'all',sort:'priority'}; els.filter.reset(); buildCycleOptions(); applyFilters(); return; }
        if (event.target.closest('[data-rf-build]')) { buildMissingQueue(); return; }
        if (event.target.closest('[data-rf-export]')) { window.open(queryUrl(endpoints.resultsExport,{cycle_id:state.filters.cycle_id,q:state.filters.q,status:state.filters.status}),'_blank','noopener'); return; }
        if (event.target.closest('[data-rf-modal-close]')) { closeModal(); return; }
        if (event.target.closest('[data-rf-modal-confirm]')) { if (state.modal && state.modal.type === 'build') performBuild(); else performModalAction(); }
    });
    page.addEventListener('input', function (event) { if (event.target.matches('[data-rf-adjust-score]')) updateAdjustmentPreview(); });
    page.addEventListener('change', function (event) {
        var check = event.target.closest('[data-rf-result-check]');
        if (check) { state.selectedResults[check.getAttribute('data-rf-result-check')] = !!check.checked; renderFinalResults(); return; }
        if (event.target.matches('[data-rf-check-all]')) { resultItems().forEach(function (item) { if (resultEligible(item,'publish') || resultEligible(item,'letters')) state.selectedResults[item.key]=!!event.target.checked; }); renderFinalResults(); }
    });
    els.filter.addEventListener('submit', function (event) {
        event.preventDefault();
        var form = new FormData(els.filter);
        state.filters = {q:String(form.get('q') || '').trim(),cycle_id:String(form.get('cycle_id') || ''),stage:String(form.get('stage') || 'all'),status:String(form.get('status') || 'all'),sort:String(form.get('sort') || 'priority')};
        loadAll(false);
    });
    if (els.outcomeFilter) els.outcomeFilter.addEventListener('submit', function (event) {
        event.preventDefault();
        var form = new FormData(els.outcomeFilter);
        state.outcomeFilters = {q:String(form.get('q')||'').trim(),cycle_id:String(form.get('cycle_id')||''),action_type:String(form.get('action_type')||'all'),status:String(form.get('status')||'all')};
        loadOutcomeActions();
    });
    if (els.letterFilter) els.letterFilter.addEventListener('submit', function (event) {
        event.preventDefault();
        var form = new FormData(els.letterFilter);
        state.letterFilters = {q:String(form.get('q') || '').trim(),type:String(form.get('type') || 'all'),status:String(form.get('status') || 'all')};
        renderLetterCenter();
    });
    page.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') return;
        if (!els.modal.hidden) { closeModal(); return; }
        if (els.outcomeDrawer && !els.outcomeDrawer.hidden) closeOutcomeDrawer();
    });

    setView(['queue','results','outcomes','letters'].indexOf(state.activeView) >= 0 ? state.activeView : 'queue');
    syncFilterForm();
    loadAll(false);
})();
</script>
</section>
