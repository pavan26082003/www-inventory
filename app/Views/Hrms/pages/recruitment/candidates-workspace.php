<?php
/**
 * Recruitment Candidates: one canonical HR workspace, three permitted queues.
 * Styles: HRMS_Assets/css/candidates-v2.css. PHP 7.4.
 */
if (!function_exists('rcw_e')) {
    function rcw_e($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
}
$visibleTabs = isset($recruitment_candidates_tabs) && is_array($recruitment_candidates_tabs)
    ? $recruitment_candidates_tabs : array('pipeline', 'inbox', 'talent-pool');
$activeTab = (string)($recruitment_candidates_tab ?? 'pipeline');
if (!in_array($activeTab, $visibleTabs, true)) { $activeTab = $visibleTabs[0]; }
$tabLabels = array('pipeline' => 'Pipeline', 'inbox' => 'Application Inbox', 'talent-pool' => 'Talent Pool');
$tabNotes  = array('pipeline' => 'Applications in progress', 'inbox' => 'New, unreviewed applications', 'talent-pool' => 'Future opportunities');
$tabIcons  = array('pipeline' => 'users-round', 'inbox' => 'inbox', 'talent-pool' => 'bookmark');
?>
<section class="rcw-page cd-page" data-recruitment-candidates-workspace data-active-tab="<?= rcw_e($activeTab) ?>">

<header class="cd-card cd-hero">
  <span class="cd-icon"><i data-lucide="users-round"></i></span>
  <div class="cd-grow">
    <span class="cd-kicker">HRMS / Recruitment</span>
    <h1>Candidates</h1>
    <p>Review applications, manage talent and move each candidate through hiring.</p>
  </div>
  <div class="cd-actions">
    <button type="button" class="cd-btn" data-rcw-refresh><i data-lucide="refresh-cw"></i>Refresh</button>
    <button type="button" class="cd-btn cd-btn-primary" data-rcw-add hidden><i data-lucide="plus"></i>Add Application</button>
  </div>
</header>

<nav class="cd-card cd-tabs" role="tablist" aria-label="Candidate lists">
<?php foreach ($tabLabels as $key => $label): if (!in_array($key, $visibleTabs, true)) { continue; } ?>
  <button class="cd-tab" type="button" role="tab" data-rcw-tab="<?= rcw_e($key) ?>" aria-selected="<?= $activeTab === $key ? 'true' : 'false' ?>">
    <span class="cd-tab-icon"><i data-lucide="<?= rcw_e($tabIcons[$key]) ?>"></i></span>
    <span class="cd-tab-copy"><strong><?= rcw_e($label) ?></strong><small><?= rcw_e($tabNotes[$key]) ?></small></span>
    <span class="cd-tab-count" data-rcw-count="<?= rcw_e($key) ?>"></span>
  </button>
<?php endforeach; ?>
</nav>

<div class="rcw-shell">
  <div class="rcw-list-pane">
    <?= view('Hrms/pages/recruitment/candidates/pipeline', get_defined_vars()) ?>
  </div>
  <div class="rcw-profile-pane">
    <?= view('Hrms/pages/recruitment/candidates/candidate-profile', get_defined_vars()) ?>
  </div>
</div>
<script>
(function(){'use strict';
var root=document.querySelector('[data-recruitment-candidates-workspace]');if(!root||root.dataset.rcwReady==='1')return;root.dataset.rcwReady='1';
root.querySelectorAll('[data-rcw-tab]').forEach(function(btn){btn.addEventListener('click',function(){var tab=btn.dataset.rcwTab;root.dispatchEvent(new CustomEvent('recruitment:change-tab',{detail:{tab:tab}}));});});
root.addEventListener('recruitment:tab-changed',function(e){var tab=(e.detail||{}).tab||'pipeline';root.dataset.activeTab=tab;root.querySelectorAll('[data-rcw-tab]').forEach(function(b){b.setAttribute('aria-selected',b.dataset.rcwTab===tab?'true':'false');});});
root.addEventListener('recruitment:tab-count',function(e){var d=e.detail||{};var el=root.querySelector('[data-rcw-count="'+d.tab+'"]');if(el&&d.count!=null)el.textContent=String(d.count);});
root.addEventListener('recruitment:workspace-opened',function(){root.classList.remove('review-open');root.classList.add('profile-open');});
root.addEventListener('recruitment:workspace-closed',function(){root.classList.remove('profile-open');});
root.addEventListener('recruitment:intake-opened',function(){root.classList.remove('profile-open');root.classList.add('review-open');});
root.addEventListener('recruitment:intake-closed',function(){root.classList.remove('review-open');});
root.addEventListener('recruitment:actions-available',function(e){var add=root.querySelector('[data-rcw-add]');if(add)add.hidden=!(e.detail&&e.detail.canAdd);});
root.querySelector('[data-rcw-refresh]').addEventListener('click',function(){var b=root.querySelector('[data-rcp-refresh]');if(b)b.click();});
root.querySelector('[data-rcw-add]').addEventListener('click',function(){var b=root.querySelector('[data-rcp-new]');if(b&&!b.hidden)b.click();});
if(window.lucide&&typeof window.lucide.createIcons==='function')window.lucide.createIcons();
})();
</script>
</section>
