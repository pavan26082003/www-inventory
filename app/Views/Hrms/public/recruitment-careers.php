<?php
/**
 * Public Careers home (all open roles). Styles: HRMS_Assets/css/careers-public.css. PHP 7.4.
 * Data: $settings (careers page settings), $jobs, $referralContext, $company (dynamic company profile).
 */
require_once __DIR__ . '/careers/helpers.php';

$settings = is_array($settings ?? null) ? $settings : array();
$jobs = is_array($jobs ?? null) ? $jobs : array();
$referralContext = is_array($referralContext ?? null) ? $referralContext : array();
$isReferral = !empty($referralContext['referral_link_id']);
$cp = cp_company($company ?? array('company_name' => (string) ($settings['company_name'] ?? '')));

$headline = trim((string) ($settings['headline'] ?? ''));
if ($headline === '') { $headline = 'Build your career with ' . $cp['company_name']; }
$intro = trim((string) ($settings['intro'] ?? ''));
if ($intro === '') { $intro = 'Great work happens when great people come together. Explore opportunities and find your next place to grow.'; }
// Highlight the company name inside the headline when it is present.
$headlineHtml = cp_e($headline);
if ($cp['company_name'] !== '' && stripos($headline, $cp['company_name']) !== false) {
    $headlineHtml = preg_replace('/' . preg_quote(cp_e($cp['company_name']), '/') . '/i', '<em>$0</em>', $headlineHtml, 1);
}

$departments = array(); $locations = array(); $types = array(); $totalOpenings = 0;
foreach ($jobs as $job) {
    $dep = trim((string) ($job['department_name'] ?? ''));
    $loc = trim((string) ($job['branch_name'] ?? ''));
    $typ = trim((string) ($job['employment_type'] ?? ''));
    if ($dep !== '') { $departments[$dep] = ($departments[$dep] ?? 0) + 1; }
    if ($loc !== '') { $locations[$loc] = true; }
    if ($typ !== '') { $types[$typ] = true; }
    $totalOpenings += max(1, (int) ($job['openings'] ?? 1));
}
ksort($departments, SORT_NATURAL | SORT_FLAG_CASE);
$locations = array_keys($locations); sort($locations, SORT_NATURAL | SORT_FLAG_CASE);
$types = array_keys($types); sort($types, SORT_NATURAL | SORT_FLAG_CASE);

$cp_title = $cp['company_name'] . ' Careers';
$cp_description = cp_excerpt($intro, 155);
$cp_nav = array(
    array('label' => 'Open roles', 'href' => '#open-roles', 'key' => 'roles'),
);
if ($cp['contact_email'] !== '') { $cp_nav[] = array('label' => 'Contact HR', 'href' => 'mailto:' . $cp['contact_email'], 'key' => 'contact'); }
$cp_active = 'roles';
$cp_cta = null;
?>
<!doctype html>
<html lang="en" data-theme="light" data-ems-theme="light">
<head>
<?php include __DIR__ . '/careers/head.php'; ?>
</head>
<body class="cp-body" id="top">
<?php include __DIR__ . '/careers/nav.php'; ?>

<main>
  <div class="cp-wrap cp-page">
    <header class="cp-hero2" aria-labelledby="careersHeading">
      <div class="cp-hero2-in">
        <div>
          <div class="cp-hero2-brand"><?= cp_brandmark($cp) ?><span><strong><?= cp_e($cp['company_name']) ?></strong><small>Careers</small></span></div>
          <span class="cp-eyebrow"><?= !empty($jobs) ? 'We are hiring' : 'Careers' ?></span>
          <h1 id="careersHeading"><?= $headlineHtml ?></h1>
          <p class="cp-lead"><?= cp_e($intro) ?></p>
          <div class="cp-hero2-actions">
            <?php if (!empty($jobs)): ?><a class="cp-btn is-primary is-lg" href="#open-roles">View open roles<i data-lucide="arrow-down"></i></a><?php endif; ?>
            <?php if ($cp['contact_email'] !== ''): ?><a class="cp-btn is-lg" href="mailto:<?= cp_e($cp['contact_email']) ?>"><i data-lucide="mail"></i>Contact HR</a><?php endif; ?>
          </div>
        </div>
        <?php if (!empty($jobs)): ?>
        <div class="cp-statgrid" aria-label="Hiring summary">
          <div class="cp-stat is-accent"><span><i data-lucide="briefcase-business"></i>Open roles</span><strong><?= count($jobs) ?></strong></div>
          <div class="cp-stat"><span><i data-lucide="users-round"></i>Total openings</span><strong><?= (int) $totalOpenings ?></strong></div>
          <div class="cp-stat"><span><i data-lucide="building-2"></i>Teams hiring</span><strong><?= count($departments) ?></strong></div>
          <div class="cp-stat"><span><i data-lucide="map-pin"></i>Locations</span><strong><?= count($locations) ?></strong></div>
        </div>
        <?php endif; ?>
      </div>
    </header>
    <?php if ($isReferral): ?>
    <div class="cp-referral" role="status"><i data-lucide="users"></i><div><strong>Employee referral link.</strong> Your application can be attributed to the referring employee while still following the same recruitment process.</div></div>
    <?php endif; ?>

    <section class="cp-card cp-worklist" id="open-roles" aria-labelledby="rolesHeading">
      <div class="cp-wl-head">
        <div><h2 id="rolesHeading">Open positions</h2><p>Explore current opportunities across our teams.</p></div>
        <div class="cp-wl-tools"><span class="cp-count" data-result-count><?= count($jobs) ?> role<?= count($jobs) === 1 ? '' : 's' ?></span><?php if (!empty($jobs)): ?><div class="cp-viewtoggle" role="group" aria-label="Layout"><button type="button" data-view="list" aria-pressed="false" title="List view" aria-label="List view"><i data-lucide="rows-3"></i></button><button type="button" data-view="grid" class="is-active" aria-pressed="true" title="Grid view" aria-label="Grid view"><i data-lucide="layout-grid"></i></button></div><?php endif; ?></div>
      </div>

      <?php if (empty($jobs)): ?>
      <div class="cp-empty"><span class="cp-card-icon"><i data-lucide="briefcase"></i></span><h2>No public openings right now</h2><p>Please check back soon<?= $cp['contact_email'] !== '' ? ' or write to ' . cp_e($cp['contact_email']) : '' ?>.</p></div>
      <?php else: ?>
      <?php if (count($departments) > 1): ?>
      <div class="cp-tabs" role="tablist" aria-label="Filter by team">
        <button class="cp-tab is-active" type="button" role="tab" aria-selected="true" data-dept-tab="">All teams <b><?= count($jobs) ?></b></button>
        <?php foreach ($departments as $name => $count): ?>
        <button class="cp-tab" type="button" role="tab" aria-selected="false" data-dept-tab="<?= cp_e(strtolower($name)) ?>"><?= cp_e($name) ?> <b><?= (int) $count ?></b></button>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
      <form class="cp-toolbar" data-search-form role="search">
        <div class="cp-search"><label><i data-lucide="search"></i><span class="cp-sr">Search roles</span><input type="search" data-search placeholder="Search by role, department or location" autocomplete="off"></label></div>
        <?php if (count($locations) > 1): ?><select class="cp-select" data-location-filter aria-label="Filter by location"><option value="">All locations</option><?php foreach ($locations as $v): ?><option value="<?= cp_e(strtolower($v)) ?>"><?= cp_e($v) ?></option><?php endforeach; ?></select><?php endif; ?>
        <?php if (count($types) > 1): ?><select class="cp-select" data-type-filter aria-label="Filter by job type"><option value="">All job types</option><?php foreach ($types as $v): ?><option value="<?= cp_e(strtolower($v)) ?>"><?= cp_e(cp_label($v)) ?></option><?php endforeach; ?></select><?php endif; ?>
        <button class="cp-btn" type="button" data-clear-filters><i data-lucide="rotate-ccw"></i>Reset</button>
      </form>

      <div class="cp-job-scroll">
        <div class="cp-jobs" data-job-list>
        <?php foreach ($jobs as $job):
            $title = cp_role_title($job['job_title'] ?? '', $job['designation_name'] ?? '');
            $dep = trim((string) ($job['department_name'] ?? ''));
            $loc = trim((string) ($job['branch_name'] ?? ''));
            $typ = trim((string) ($job['employment_type'] ?? 'full_time'));
            $openings = max(1, (int) ($job['openings'] ?? 1));
            $href = !empty($job['detail_url']) ? $job['detail_url'] : (!empty($job['apply_url']) ? $job['apply_url'] : '');
            $excerpt = cp_excerpt($job['job_description'] ?? '', 140);
            $search = strtolower(implode(' ', array($title, $job['job_title'] ?? '', $job['designation_name'] ?? '', $dep, $loc, $typ, $job['requirements'] ?? '', $job['job_description'] ?? '')));
            $tag = $href !== '' ? 'a' : 'div';
        ?>
        <<?= $tag ?> class="cp-job" <?= $href !== '' ? 'href="' . cp_e($href) . '"' : '' ?> data-job-card data-search="<?= cp_e($search) ?>" data-department="<?= cp_e(strtolower($dep)) ?>" data-location="<?= cp_e(strtolower($loc)) ?>" data-type="<?= cp_e(strtolower($typ)) ?>">
          <div class="cp-job-top">
            <span class="cp-job-ico"><i data-lucide="briefcase-business"></i></span>
            <?php if (!empty($settings['show_department']) && $dep !== ''): ?><span class="cp-tag"><?= cp_e($dep) ?></span><?php endif; ?>
          </div>
          <div>
            <h3><?= cp_e($title) ?></h3>
            <div class="cp-meta is-tight">
              <?php if (!empty($settings['show_location']) && $loc !== ''): ?><span><i data-lucide="map-pin"></i><?= cp_e($loc) ?></span><?php endif; ?>
              <span><i data-lucide="clock-3"></i><?= cp_e(cp_label($typ)) ?></span>
            </div>
          </div>
          <?php if ($excerpt !== ''): ?><p><?= cp_e($excerpt) ?></p><?php endif; ?>
          <div class="cp-job-foot">
            <span class="cp-open"><i data-lucide="users"></i><?= (int) $openings ?> opening<?= $openings === 1 ? '' : 's' ?></span>
            <?php if ($href !== ''): ?><span class="cp-go">View role<i data-lucide="arrow-right"></i></span><?php endif; ?>
          </div>
        </<?= $tag ?>>
        <?php endforeach; ?>
        </div>
        <div class="cp-empty" data-no-results hidden><span class="cp-card-icon"><i data-lucide="search-x"></i></span><h3>No matching roles</h3><p>Try a broader search or clear the filters.</p></div>
      </div>
      <div class="cp-worklist-foot"><span>Showing <b data-result-count-foot><?= count($jobs) ?></b> of <?= count($jobs) ?></span><span><?= (int) $totalOpenings ?> current opening<?= $totalOpenings === 1 ? '' : 's' ?></span></div>
      <?php endif; ?>
    </section>

    <?php if (!empty($jobs) && $cp['contact_email'] !== ''): ?>
    <aside class="cp-closer" aria-label="General enquiries">
      <div><h2>Don't see the right role?</h2><p>We are always glad to hear from talented people. Write to our HR team and tell us how you could help <?= cp_e($cp['company_name']) ?>.</p></div>
      <a class="cp-btn is-lg" href="mailto:<?= cp_e($cp['contact_email']) ?>"><i data-lucide="mail"></i>Contact HR</a>
    </aside>
    <?php endif; ?>  </div>
</main>
<?php $cp_footer_note = $totalOpenings . ' current opening' . ($totalOpenings === 1 ? '' : 's'); include __DIR__ . '/careers/footer.php'; ?>
<script>
(function(){'use strict';
var cards=[].slice.call(document.querySelectorAll('[data-job-card]'));if(!cards.length){if(window.cpIcons)cpIcons();return;}
var q=document.querySelector('[data-search]'),loc=document.querySelector('[data-location-filter]'),typ=document.querySelector('[data-type-filter]'),count=document.querySelector('[data-result-count]'),none=document.querySelector('[data-no-results]'),tabs=[].slice.call(document.querySelectorAll('[data-dept-tab]')),dept='';
function v(el){return el?String(el.value||'').trim().toLowerCase():'';}
function apply(){var s=v(q),l=v(loc),t=v(typ),n=0;cards.forEach(function(c){var ok=(!s||String(c.dataset.search||'').indexOf(s)>-1)&&(!dept||c.dataset.department===dept)&&(!l||c.dataset.location===l)&&(!t||c.dataset.type===t);c.hidden=!ok;if(ok)n++;});if(count)count.textContent=n+' role'+(n===1?'':'s');var cf=document.querySelector('[data-result-count-foot]');if(cf)cf.textContent=n;if(none)none.hidden=n!==0;}
tabs.forEach(function(b){b.addEventListener('click',function(){dept=b.getAttribute('data-dept-tab')||'';tabs.forEach(function(x){var on=x===b;x.classList.toggle('is-active',on);x.setAttribute('aria-selected',on?'true':'false');});apply();});});
if(q)q.addEventListener('input',apply);[loc,typ].forEach(function(el){if(el)el.addEventListener('change',apply);});
var form=document.querySelector('[data-search-form]');if(form)form.addEventListener('submit',function(e){e.preventDefault();apply();});
var clear=document.querySelector('[data-clear-filters]');if(clear)clear.addEventListener('click',function(){if(q)q.value='';if(loc)loc.value='';if(typ)typ.value='';dept='';tabs.forEach(function(x,i){x.classList.toggle('is-active',i===0);x.setAttribute('aria-selected',i===0?'true':'false');});apply();});
var vt=[].slice.call(document.querySelectorAll('[data-view]')),list=document.querySelector('[data-job-list]');function setView(v){if(!list)return;list.classList.toggle('is-list',v==='list');vt.forEach(function(b){var on=b.getAttribute('data-view')===v;b.classList.toggle('is-active',on);b.setAttribute('aria-pressed',on?'true':'false');});try{localStorage.setItem('cp_jobs_view',v);}catch(e){}}vt.forEach(function(b){b.addEventListener('click',function(){setView(b.getAttribute('data-view'));});});try{var sv=localStorage.getItem('cp_jobs_view');if(sv==='grid'||sv==='list')setView(sv);}catch(e){}
if(window.cpIcons)cpIcons();
})();
</script>
</body>
</html>
