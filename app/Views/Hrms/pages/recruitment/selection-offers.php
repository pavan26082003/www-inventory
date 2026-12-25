<?php
if (!function_exists('rso_e')) { function rso_e($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); } }
$allowed = array('interviews','decisions','offers');
$activeTab = in_array((string)($recruitment_selection_tab ?? 'interviews'), $allowed, true)
    ? (string)($recruitment_selection_tab ?? 'interviews')
    : 'interviews';
?>
<section class="erp-page rso-page" data-recruitment-workspace="recruitment-selection-offers" data-active-tab="<?= rso_e($activeTab) ?>">
<style>
.rso-page{--recruitment-primary:var(--ems-primary);--recruitment-primary-soft:var(--ems-primary-soft);display:grid;gap:14px;max-width:1440px;margin:0 auto;min-width:0;overflow-x:clip}.rso-page *{box-sizing:border-box;min-width:0}
.rso-head{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;padding:18px;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card)}
.rso-title{display:flex;align-items:center;gap:12px}.rso-title-icon{width:42px;height:42px;border-radius:8px;display:grid;place-items:center;background:var(--ems-primary-soft);color:var(--ems-primary);flex:0 0 auto}.rso-title-icon svg{width:19px;height:19px}.rso-title h1{margin:0;color:var(--ems-text-deep);font-size:22px;font-weight:600;letter-spacing:-.02em}.rso-title p{margin:4px 0 0;color:var(--ems-muted);font-size:12.5px;line-height:1.5;max-width:760px}
.rso-tabs{display:flex;align-items:center;gap:24px;border-bottom:1px solid var(--ems-border-soft);overflow-x:auto;scrollbar-width:none}.rso-tabs::-webkit-scrollbar{display:none}.rso-tab{min-height:43px;padding:0 2px;border:0;border-bottom:2px solid transparent;background:transparent;color:var(--ems-muted);font:inherit;font-size:12.5px;font-weight:550;text-decoration:none;display:inline-flex;align-items:center;gap:7px;white-space:nowrap;cursor:pointer}.rso-tab svg{width:15px;height:15px}.rso-tab:hover{color:var(--ems-text-deep)}.rso-tab.active{color:var(--ems-primary);border-bottom-color:var(--ems-primary)}.rso-tab:focus-visible{outline:0;box-shadow:var(--ems-shadow-focus)}
.rso-content{min-width:0}
@media(max-width:700px){.rso-head{padding:14px}.rso-tabs{gap:16px}.rso-title h1{font-size:20px}}
@media(prefers-reduced-motion:reduce){.rso-page *{scroll-behavior:auto!important;transition-duration:.01ms!important;animation-duration:.01ms!important}}
</style>
<header class="rso-head">
  <div class="rso-title">
    <span class="rso-title-icon"><i data-lucide="users-round"></i></span>
    <div>
      <h1>Candidates</h1>
      <p>Move qualified applicants through interviews, final decisions and governed offers from one connected workspace.</p>
    </div>
  </div>
</header>
<nav class="rso-tabs" aria-label="Candidate workflow">
  <a class="rso-tab" href="#recruitment-candidate-pipeline"><i data-lucide="users-round"></i>Pipeline</a>
  <button type="button" class="rso-tab<?= $activeTab === 'interviews' ? ' active' : '' ?>" data-rec-switch-tab="interviews" data-rec-workspace="recruitment-selection-offers"><i data-lucide="calendar-days"></i>Interviews</button>
  <button type="button" class="rso-tab<?= $activeTab === 'decisions' ? ' active' : '' ?>" data-rec-switch-tab="decisions" data-rec-workspace="recruitment-selection-offers"><i data-lucide="scale"></i>Decision</button>
  <button type="button" class="rso-tab<?= $activeTab === 'offers' ? ' active' : '' ?>" data-rec-switch-tab="offers" data-rec-workspace="recruitment-selection-offers"><i data-lucide="file-check-2"></i>Offers</button>
</nav>
<div class="rso-content">
<?php
if ($activeTab === 'decisions') {
    echo view('Hrms/pages/recruitment/selection/decisions', get_defined_vars());
} elseif ($activeTab === 'offers') {
    echo view('Hrms/pages/recruitment/selection/offers', get_defined_vars());
} else {
    echo view('Hrms/pages/recruitment/selection/interviews', get_defined_vars());
}
?>
</div>
</section>
