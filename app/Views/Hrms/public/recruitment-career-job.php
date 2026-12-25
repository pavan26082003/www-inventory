<?php
/**
 * Public role page. Styles: HRMS_Assets/css/careers-public.css. PHP 7.4.
 * Data: $source (job + links), $sourceToken, $applyUrl, $referralContext, $company (dynamic), $moreJobs.
 */
require_once __DIR__ . '/careers/helpers.php';

$source = is_array($source ?? null) ? $source : array();
$referralContext = is_array($referralContext ?? null) ? $referralContext : array();
$isReferral = !empty($referralContext['referral_link_id']);
$moreJobs = is_array($moreJobs ?? null) ? $moreJobs : array();
$cp = cp_company($company ?? array('company_name' => (string) ($source['brand_name'] ?? ($source['company_name'] ?? ''))));
$applyUrl = (string) ($applyUrl ?? '#');

$jobTitle = cp_role_title($source['job_title'] ?? '', $source['designation_name'] ?? '');
$location = trim((string) ($source['branch_name'] ?? ''));
$department = trim((string) ($source['department_name'] ?? ''));
$designation = trim((string) ($source['designation_name'] ?? ''));
$employment = cp_label($source['employment_type'] ?? 'full_time');
$openings = max(1, (int) ($source['openings'] ?? 1));
$experience = '';
if (($source['min_experience_years'] ?? '') !== '' || ($source['max_experience_years'] ?? '') !== '') {
    $minExp = trim((string) ($source['min_experience_years'] ?? '0'));
    $maxExp = trim((string) ($source['max_experience_years'] ?? ''));
    $experience = $maxExp !== '' && (float) $maxExp > 0 ? ($minExp . ' – ' . $maxExp . ' years') : ($minExp . '+ years');
}
$salary = '';
if (!empty($source['min_salary']) || !empty($source['max_salary'])) {
    $salary = '₹' . number_format((float) ($source['min_salary'] ?? 0)) . ' – ₹' . number_format((float) ($source['max_salary'] ?? 0));
}
$description = trim((string) ($source['job_description'] ?? ''));
$requirements = trim((string) ($source['requirements'] ?? ''));
$requirementItems = cp_list_items($requirements);
$shortDescription = $description !== '' ? cp_excerpt($description, 190) : 'Explore this opportunity and submit your profile through our secure candidate application process.';
$jobCode = trim((string) ($source['job_code'] ?? ''));

$cp_title = $jobTitle . ' · ' . $cp['company_name'] . ' Careers';
$cp_description = $shortDescription;
$cp_nav = array();
if ($cp['careers_url'] !== '') { $cp_nav[] = array('label' => 'All jobs', 'href' => $cp['careers_url'], 'key' => 'jobs'); }
$cp_nav[] = array('label' => 'Overview', 'href' => '#about', 'key' => 'about');
$cp_nav[] = array('label' => 'Requirements', 'href' => '#requirements', 'key' => 'req');
$cp_nav[] = array('label' => 'Process', 'href' => '#process', 'key' => 'process');
if (!empty($moreJobs)) { $cp_nav[] = array('label' => 'More roles', 'href' => '#more-roles', 'key' => 'more'); }
$cp_active = '';
$cp_cta = array('label' => 'Apply now', 'href' => $applyUrl);
?>
<!doctype html>
<html lang="en" data-theme="light" data-ems-theme="light">
<head>
<?php include __DIR__ . '/careers/head.php'; ?>
</head>
<body class="cp-body cp-role-page has-mobile-apply" id="top">
<?php include __DIR__ . '/careers/nav.php'; ?>

<main>
  <div class="cp-wrap cp-page cp-joined-page">
    <header class="cp-hero2" aria-labelledby="roleHeading">
      <div class="cp-hero2-in is-single">
        <div>
          <?php if ($cp['careers_url'] !== ''): ?><nav class="cp-crumbs" aria-label="Breadcrumb"><a href="<?= cp_e($cp['careers_url']) ?>"><i data-lucide="arrow-left"></i>All open roles</a></nav><?php endif; ?>
          <span class="cp-eyebrow">Now hiring</span>
          <h1 id="roleHeading"><?= cp_e($jobTitle) ?></h1>
          <p class="cp-lead"><?= cp_e($shortDescription) ?></p>
          <div class="cp-chips">
            <?php if ($location !== ''): ?><span class="cp-pill"><i data-lucide="map-pin"></i><?= cp_e($location) ?></span><?php endif; ?>
            <?php if ($department !== ''): ?><span class="cp-pill"><i data-lucide="building-2"></i><?= cp_e($department) ?></span><?php endif; ?>
            <span class="cp-pill"><i data-lucide="clock-3"></i><?= cp_e($employment) ?></span>
            <span class="cp-pill is-green"><i data-lucide="users"></i><?= (int) $openings ?> opening<?= $openings === 1 ? '' : 's' ?></span>
            <?php if ($jobCode !== '' && !preg_match('/^(RP|REQ|TEST|CASE)/i', $jobCode)): ?><span class="cp-pill"><i data-lucide="hash"></i><?= cp_e($jobCode) ?></span><?php endif; ?>
          </div>
        </div>
        <div class="cp-hero2-actions">
          <button class="cp-btn is-lg" type="button" data-cp-copy="" title="Copy a link to this role"><i data-lucide="link"></i><span data-cp-copy-label>Copy link</span></button>
          <a class="cp-btn is-primary is-lg" href="<?= cp_e($applyUrl) ?>">Apply now<i data-lucide="arrow-up-right"></i></a>
        </div>
      </div>
    </header>
    <?php if ($isReferral): ?>
    <div class="cp-referral" role="status"><i data-lucide="users"></i><div><strong>Employee referral.</strong> Submit your own profile and resume to continue through the standard recruitment process.</div></div>
    <?php endif; ?>

    <div class="cp-kpis is-five" aria-label="Role at a glance">
      <div class="cp-kpi"><span class="cp-kpi-ico"><i data-lucide="building-2"></i></span><div><span>Department</span><strong class="is-text"><?= cp_e($department !== '' ? $department : 'Not specified') ?></strong></div></div>
      <div class="cp-kpi"><span class="cp-kpi-ico is-blue"><i data-lucide="badge-check"></i></span><div><span>Designation</span><strong class="is-text"><?= cp_e($designation !== '' ? $designation : $jobTitle) ?></strong></div></div>
      <div class="cp-kpi"><span class="cp-kpi-ico is-green"><i data-lucide="graduation-cap"></i></span><div><span>Experience</span><strong class="is-text"><?= cp_e($experience !== '' ? $experience : 'As per profile') ?></strong></div></div>
      <div class="cp-kpi"><span class="cp-kpi-ico is-orange"><i data-lucide="wallet"></i></span><div><span>Salary range</span><strong class="is-text"><?= cp_e($salary !== '' ? $salary : 'As per policy') ?></strong></div></div>
      <div class="cp-kpi"><span class="cp-kpi-ico"><i data-lucide="clock-3"></i></span><div><span>Employment</span><strong class="is-text"><?= cp_e($employment) ?></strong></div></div>
    </div>

    <div class="cp-role<?= !empty($moreJobs) ? ' has-more' : '' ?>">
      <div class="cp-stack">
        <article class="cp-card cp-card-pad" id="about">
          <div class="cp-card-head"><span class="cp-card-icon is-blue"><i data-lucide="file-text"></i></span><div><h2>About the role</h2><p>What this opportunity is about and where you can make an impact.</p></div></div>
          <div class="cp-prose"><?php if ($description !== ''): ?><p><?= nl2br(cp_e($description)) ?></p><?php else: ?><p>The recruitment team will share additional role details during screening. Review the summary and submit your profile if the role matches your experience.</p><?php endif; ?></div>
        </article>

        <article class="cp-card cp-card-pad" id="requirements">
          <div class="cp-card-head"><span class="cp-card-icon is-green"><i data-lucide="list-checks"></i></span><div><h2>Requirements</h2><p>The skills and experience the hiring team will look for.</p></div></div>
          <?php if (!empty($requirementItems)): ?>
            <ul class="cp-list"><?php foreach ($requirementItems as $item): ?><li><?= cp_e($item) ?></li><?php endforeach; ?></ul>
          <?php else: ?>
            <div class="cp-prose"><p>Relevant experience, practical skills and role fit will be reviewed based on the information in your application and resume.</p></div>
          <?php endif; ?>
        </article>

        <article class="cp-card cp-card-pad" id="process">
          <div class="cp-card-head"><span class="cp-card-icon"><i data-lucide="route"></i></span><div><h2>Application process</h2><p>What happens after you apply.</p></div></div>
          <div class="cp-steps">
            <div class="cp-step"><strong>Submit application</strong><span>Complete the secure form and upload your resume.</span></div>
            <div class="cp-step"><strong>HR review</strong><span>The recruitment team reviews your profile for this role.</span></div>
            <div class="cp-step"><strong>Interview</strong><span>Shortlisted candidates move into the interview process.</span></div>
            <div class="cp-step"><strong>Outcome</strong><span>We share the decision and next steps with you.</span></div>
          </div>
        </article>
      </div>

      <aside class="cp-aside" aria-label="Opening overview">
        <div class="cp-rail-inner">
        <section class="cp-card cp-card-pad">
          <div class="cp-card-head"><span class="cp-card-icon is-orange"><i data-lucide="calendar-range"></i></span><div><h3>Opening summary</h3></div></div>
          <div class="cp-overview">
            <div><span>Company</span><strong><?= cp_e($cp['company_name']) ?></strong></div>
            <div><span>Location</span><strong><?= cp_e($location !== '' ? $location : 'Not specified') ?></strong></div>
            <div><span>Department</span><strong><?= cp_e($department !== '' ? $department : 'Not specified') ?></strong></div>
            <div><span>Openings</span><strong><?= (int) $openings ?></strong></div>
          </div>
        </section>
        <section class="cp-card cp-card-pad">
          <div class="cp-card-head"><span class="cp-card-icon is-green"><i data-lucide="lock-keyhole"></i></span><div><h3>Secure application</h3><p>Your profile is linked directly to this opening.</p></div></div>
          <a class="cp-btn is-primary is-block" href="<?= cp_e($applyUrl) ?>"><i data-lucide="send"></i>Apply now</a>
          <?php if ($cp['contact_email'] !== ''): ?><a class="cp-btn is-block" href="mailto:<?= cp_e($cp['contact_email']) ?>?subject=<?= rawurlencode('Question about ' . $jobTitle) ?>"><i data-lucide="mail"></i>Ask HR a question</a><?php endif; ?>
        </section>
        </div>
      </aside>
    </div>

    <?php if (!empty($moreJobs)): ?>
    <section class="cp-card cp-worklist" id="more-roles">
      <div class="cp-wl-head"><div><h2>More open roles at <?= cp_e($cp['company_name']) ?></h2><p>Other opportunities you may be interested in.</p></div><?php if ($cp['careers_url'] !== ''): ?><a class="cp-btn" href="<?= cp_e($cp['careers_url']) ?>">View all roles<i data-lucide="arrow-right"></i></a><?php endif; ?></div>
      <div class="cp-job-scroll">
      <div class="cp-jobs">
        <?php foreach ($moreJobs as $job):
            $t = cp_role_title($job['job_title'] ?? '', $job['designation_name'] ?? '');
            $dep = trim((string) ($job['department_name'] ?? '')); $loc = trim((string) ($job['branch_name'] ?? ''));
            $n = max(1, (int) ($job['openings'] ?? 1)); ?>
        <a class="cp-job" href="<?= cp_e($job['detail_url']) ?>">
          <div class="cp-job-top"><span class="cp-job-ico"><i data-lucide="briefcase-business"></i></span><?php if ($dep !== ''): ?><span class="cp-tag"><?= cp_e($dep) ?></span><?php endif; ?></div>
          <div><h3><?= cp_e($t) ?></h3><div class="cp-meta is-tight"><?php if ($loc !== ''): ?><span><i data-lucide="map-pin"></i><?= cp_e($loc) ?></span><?php endif; ?><span><i data-lucide="clock-3"></i><?= cp_e(cp_label($job['employment_type'] ?? 'full_time')) ?></span></div></div>
          <div class="cp-job-foot"><span class="cp-open"><i data-lucide="users"></i><?= (int) $n ?> opening<?= $n === 1 ? '' : 's' ?></span><span class="cp-go">View role<i data-lucide="arrow-right"></i></span></div>
        </a>
        <?php endforeach; ?>
      </div>
      </div>
    </section>
    <?php endif; ?>
  </div>
</main>
<div class="cp-mobile-apply" aria-label="Apply to this role"><a class="cp-btn is-primary is-lg" href="<?= cp_e($applyUrl) ?>">Apply now<i data-lucide="arrow-right"></i></a></div>
<?php include __DIR__ . '/careers/footer.php'; ?>
<script>(function(){'use strict';var rows=document.querySelectorAll('[data-cp-copy=""]');[].forEach.call(rows,function(b){b.setAttribute('data-cp-copy',window.location.href.split('#')[0]);});if(window.cpIcons)cpIcons();})();</script>
</body>
</html>
