<?php
/**
 * Recruitment — Hiring workspace shell.
 * Hiring Board (Employee Master capacity + Job Openings) and Publishing (tracked sourcing links).
 * Styles: HRMS_Assets/css/hiring-v2.css. PHP 7.4 compatible.
 */
if (!function_exists('rhj_e')) {
    function rhj_e($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('rhj_n')) {
    function rhj_n($value) { return max(0, (int) $value); }
}

$workspace = is_array($recruitment_workspace ?? null) ? $recruitment_workspace : array();
$tabs = is_array($workspace['tabs'] ?? null) ? $workspace['tabs'] : array();
$activeTab = (string) ($workspace['active_tab'] ?? 'board');

$tabLabels = array('board' => 'Hiring Board', 'sourcing' => 'Publishing');
$tabNotes = array('board' => 'Openings, capacity and progress', 'sourcing' => 'Tracked sourcing links');
$tabIcons = array('board' => 'layout-grid', 'sourcing' => 'radio-tower');

$rolePipeline = is_array($role_pipeline ?? null) ? $role_pipeline : array();
$roleSummary = is_array($rolePipeline['summary'] ?? null) ? $rolePipeline['summary'] : array();
$jobs = is_array($hiring_jobs ?? null) ? $hiring_jobs : array();
$activeJobs = 0;
$inPipeline = 0;
foreach ($jobs as $job) {
    if (in_array((string) ($job['status'] ?? ''), array('open', 'paused'), true)) { $activeJobs++; }
    $inPipeline += (int) ($job['active_applications_count'] ?? 0);
}
$offers = rhj_n($roleSummary['offers'] ?? 0);
$joiningSoon = rhj_n($roleSummary['joining_soon'] ?? 0);
$totalOpenings = rhj_n($roleSummary['total_openings'] ?? 0);

$kpis = array(
    array('Active Jobs', $activeJobs, 'Open or paused openings', 'briefcase-business', 'hv-tone-green'),
    array('Total Openings', $totalOpenings, 'Approved positions being hired', 'layers-3', 'hv-tone-blue'),
    array('In Pipeline', $inPipeline, 'Candidates currently in process', 'users-round', ''),
    array('Offers', $offers, $joiningSoon . ' joining soon', 'file-check-2', 'hv-tone-orange'),
);
?>
<section class="hv-page" data-rhj-route="recruitment-hiring-jobs" data-rhj-active="<?= rhj_e($activeTab); ?>">

<div class="hv-card hv-hero">
    <span class="hv-icon"><i data-lucide="briefcase-business"></i></span>
    <div class="hv-grow">
        <span class="hv-kicker">HRMS / Recruitment</span>
        <h1>Hiring</h1>
        <p><?= $activeTab === 'sourcing' ? 'Pick a job, then copy or open its tracked sourcing links.' : 'Track approved vacancies, job openings and candidate progress.'; ?></p>
    </div>
    <?php if ($activeTab === 'board'): ?>
    <div class="hv-actions">
        <a class="hv-btn" href="#designations"><i data-lucide="users-round"></i>Manage Headcount</a>
    </div>
    <?php endif; ?>
</div>

<?php if ($activeTab === 'board'): ?>
<section class="hv-kpis" aria-label="Hiring Board summary">
<?php foreach ($kpis as $kpi): ?>
    <div class="hv-card hv-kpi">
        <span class="hv-mini-icon <?= rhj_e($kpi[4]); ?>"><i data-lucide="<?= rhj_e($kpi[3]); ?>"></i></span>
        <div><strong><?= rhj_n($kpi[1]); ?></strong><em><?= rhj_e($kpi[0]); ?></em><small><?= rhj_e($kpi[2]); ?></small></div>
    </div>
<?php endforeach; ?>
</section>
<?php endif; ?>

<nav class="hv-card hv-tabs" aria-label="Hiring workspace tabs">
<?php foreach ($tabs as $tab): $tabId = (string) ($tab['id'] ?? ''); if ($tabId === '' || !isset($tabLabels[$tabId])) { continue; } ?>
    <button type="button" class="hv-tab<?= $tabId === $activeTab ? ' active' : ''; ?>" data-rhj-switch-tab="<?= rhj_e($tabId); ?>" aria-current="<?= $tabId === $activeTab ? 'page' : 'false'; ?>">
        <span class="hv-tab-icon"><i data-lucide="<?= rhj_e($tabIcons[$tabId] ?? 'circle'); ?>"></i></span>
        <span class="hv-tab-copy"><strong><?= rhj_e($tabLabels[$tabId]); ?></strong><small><?= rhj_e($tabNotes[$tabId] ?? ''); ?></small></span>
    </button>
<?php endforeach; ?>
</nav>

<div class="hv-content">
<?php if ($activeTab === 'board'): ?>
    <?= view('Hrms/pages/recruitment/hiring/board', get_defined_vars()); ?>
<?php elseif ($activeTab === 'sourcing'): ?>
    <?= view('Hrms/pages/recruitment/hiring/sourcing', get_defined_vars()); ?>
<?php else: ?>
    <div class="hv-card"><div class="hv-empty"><strong>Not available</strong>This Hiring workspace is not available for your current permissions.</div></div>
<?php endif; ?>
</div>

<script>
(function(){
'use strict';
var root=document.querySelector('[data-rhj-route="recruitment-hiring-jobs"]');if(!root||root.dataset.boardShellReady==='1')return;root.dataset.boardShellReady='1';
if(window.lucide&&typeof window.lucide.createIcons==='function')window.lucide.createIcons();
})();
</script>
</section>
