<?php
$initialSection = isset($performance_initial_section) ? (string) $performance_initial_section : 'overview';
$initialEmployeeId = isset($performance_employee_id) ? (int) $performance_employee_id : 0;
$initialDetailId = isset($performance_detail_id) ? (int) $performance_detail_id : 0;
$initialDetailKind = isset($performance_detail_kind) ? (string) $performance_detail_kind : '';
$settingsPage = isset($performance_settings_page) ? (string) $performance_settings_page : '';
$apiBase = isset($performance_api_base) ? (string) $performance_api_base : site_url('hrms/admin/performance');
$csrfName = function_exists('csrf_token') ? (string) csrf_token() : '';
$csrfHash = function_exists('csrf_hash') ? (string) csrf_hash() : '';
$pageStyles = array(
    'objectives' => array('kras-kpis.css', 'kras-kpis-v3.css'),
    'team' => array('team-performance.css', 'manager-workflow.css'),
    'employee' => array('team-performance.css', 'detail-pages.css', 'manager-workflow.css'),
    'reviews' => array('appraisals.css', 'appraisal-refinement.css'),
    'appraisal-detail' => array('appraisals.css', 'detail-pages.css', 'appraisal-refinement.css'),
    'reviewer-task' => array('appraisals.css', 'appraisal-refinement.css', 'reviewer-task.css'),
    'workbench' => array('team-performance.css', 'workbench.css', 'manager-workflow.css'),
    'workbench-detail' => array('team-performance.css', 'workbench.css', 'detail-pages.css', 'manager-workflow.css'),
    'settings' => array('settings.css'),
);
$cssFiles = array_merge(
    array('performance-common.css', 'workflow-components.css', 'pms-v2-reference.css', 'performance-feedback.css'),
    isset($pageStyles[$initialSection]) ? $pageStyles[$initialSection] : array(),
    in_array($initialSection, array('overview', 'objectives'), true) ? array() : array('performance-v2-unify.css'),
    array('mobile.css')
);
$isolatedScripts = array(
    'overview' => 'overview.js',
    'team' => 'team-performance.js',
    'workbench' => 'workbench-queue.js',
    'workbench-detail' => 'workbench-detail.js',
    'appraisal-detail' => 'appraisal-detail.js',
    'reviewer-task' => 'reviewer-task.js',
);
$pageScripts = isset($isolatedScripts[$initialSection])
    ? array('performance-common.js', $isolatedScripts[$initialSection])
    : array('performance-legacy-runtime.js');
?>
<?php foreach ($cssFiles as $cssFile): ?>
    <?php $cssPath = FCPATH . 'HRMS_Assets/css/performance/' . $cssFile; ?>
    <link rel="stylesheet" href="<?= esc(base_url('HRMS_Assets/css/performance/' . $cssFile)); ?>?v=<?= is_file($cssPath) ? (int) filemtime($cssPath) : 1; ?>">
<?php endforeach; ?>
<section class="performance-v1" data-performance-v1
    data-initial-section="<?= esc($initialSection); ?>"
    data-initial-employee-id="<?= (int) $initialEmployeeId; ?>"
    data-initial-detail-id="<?= (int) $initialDetailId; ?>"
    data-initial-detail-kind="<?= esc($initialDetailKind); ?>"
    data-settings-page="<?= esc($settingsPage); ?>"
    data-api-base="<?= esc($apiBase); ?>"
    data-csrf-name="<?= esc($csrfName); ?>"
    data-csrf-hash="<?= esc($csrfHash); ?>">
<?php if ($initialSection === 'settings'): ?>
    <div class="pv-shell">
        <main class="pv-settings-workspace pv-settings-workspace-full" data-pv-content><?= view('Hrms/partials/route-loader', ['loader_label' => 'Loading PMS settings']); ?></main>
    </div>
<?php else: ?>
    <div class="pv-shell">
        <main data-pv-content><?= view('Hrms/partials/route-loader', ['loader_label' => 'Loading Performance workspace']); ?></main>
    </div>
<?php endif; ?>
    <?= view('Hrms/pages/performance/partials/action_modal'); ?>
</section>
<?php foreach ($pageScripts as $pageScript): ?>
    <?php $jsPath = FCPATH . 'HRMS_Assets/js/performance/' . $pageScript; ?>
    <script src="<?= esc(base_url('HRMS_Assets/js/performance/' . $pageScript)); ?>?v=<?= is_file($jsPath) ? (int) filemtime($jsPath) : 1; ?>"></script>
<?php endforeach; ?>
