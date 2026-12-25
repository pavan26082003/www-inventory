<?php
$careerJobs = is_array($jobs ?? null) ? $jobs : array();
$departments = array(); $locations = array();
foreach ($careerJobs as $careerJob) {
    $department = trim((string)($careerJob['department_name'] ?? ''));
    $location = trim((string)($careerJob['location_text'] ?? $careerJob['branch_name'] ?? ''));
    if ($department !== '') { $departments[$department] = true; }
    if ($location !== '') { $locations[$location] = true; }
}
$departments = array_keys($departments); sort($departments, SORT_NATURAL | SORT_FLAG_CASE);
$locations = array_keys($locations); sort($locations, SORT_NATURAL | SORT_FLAG_CASE);
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Careers</title>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box}body{margin:0;font-family:Outfit,system-ui,sans-serif;color:#182230;background:#fff}.pub{max-width:1180px;margin:auto;padding:0 24px}.nav{height:72px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid #eaecf0}.brand{font-weight:750;font-size:18px}.hero{padding:78px 0 46px}.hero h1{font-size:54px;line-height:1.04;letter-spacing:-.045em;max-width:760px;margin:0}.hero p{font-size:18px;color:#667085;max-width:650px;line-height:1.6;margin:18px 0 0}.filters{display:grid;grid-template-columns:minmax(260px,1fr) 220px 220px;gap:10px;margin-top:30px}.control{border:1px solid #d0d5dd;border-radius:8px;padding:13px 14px;font:400 14px Outfit;background:#fff;color:#182230}.section{padding:28px 0 70px}.sectionhead{display:flex;justify-content:space-between;gap:12px;align-items:end;margin-bottom:12px}.section h2{font-size:24px;margin:0}.count{color:#667085;font-size:13px}.job{display:grid;grid-template-columns:1fr auto;gap:20px;padding:22px 0;border-top:1px solid #eaecf0;color:inherit;text-decoration:none}.job:last-child{border-bottom:1px solid #eaecf0}.job h3{margin:0;font-size:18px}.meta{margin-top:7px;color:#667085;font-size:13px}.summary{margin-top:8px;color:#475467;font-size:13px;max-width:760px}.arrow{font-size:24px}.empty{padding:36px 0;color:#667085}.muted{color:#667085}@media(max-width:760px){.hero{padding-top:52px}.hero h1{font-size:38px}.filters{grid-template-columns:1fr}.job{grid-template-columns:1fr auto}}
</style>
</head>
<body>
<div class="pub">
  <div class="nav"><div class="brand">Careers</div><span class="muted">Open opportunities</span></div>
  <section class="hero">
    <h1><?= esc($settings['careers_title'] ?? 'Build your career with us') ?></h1>
    <p><?= esc($settings['careers_subtitle'] ?? '') ?></p>
    <div class="filters">
      <input class="control" id="jobSearch" placeholder="Search role, department or location…">
      <select class="control" id="departmentFilter"><option value="">All departments</option><?php foreach ($departments as $department): ?><option value="<?= esc(strtolower($department)) ?>"><?= esc($department) ?></option><?php endforeach; ?></select>
      <select class="control" id="locationFilter"><option value="">All locations</option><?php foreach ($locations as $location): ?><option value="<?= esc(strtolower($location)) ?>"><?= esc($location) ?></option><?php endforeach; ?></select>
    </div>
  </section>
  <section class="section">
    <div class="sectionhead"><h2>Open roles</h2><span class="count" id="jobCount"><?= count($careerJobs) ?> role<?= count($careerJobs) === 1 ? '' : 's' ?></span></div>
    <div id="jobs">
      <?php foreach ($careerJobs as $job):
        $department = trim((string)($job['department_name'] ?? ''));
        $location = trim((string)($job['location_text'] ?? $job['branch_name'] ?? ''));
        $search = strtolower(trim(($job['title'] ?? '') . ' ' . $department . ' ' . $location . ' ' . ($job['designation_name'] ?? '')));
      ?>
      <a class="job" data-search="<?= esc($search) ?>" data-department="<?= esc(strtolower($department)) ?>" data-location="<?= esc(strtolower($location)) ?>" href="<?= site_url('hrms/public/recruitment-v2/job/'.rawurlencode((string)$job['public_token'])) ?>">
        <div><h3><?= esc($job['title'] ?? '') ?></h3><div class="meta"><?= esc($department ?: 'Team') ?> · <?= esc($location ?: 'Location flexible') ?> · <?= esc(ucwords(str_replace('_',' ',(string)$job['employment_type']))) ?> · <?= (int)($job['openings'] ?? 0) ?> opening<?= (int)($job['openings'] ?? 0) === 1 ? '' : 's' ?></div><?php if (!empty($job['summary'])): ?><div class="summary"><?= esc(strlen((string)$job['summary']) > 170 ? substr((string)$job['summary'], 0, 167) . '...' : (string)$job['summary']) ?></div><?php endif; ?></div><div class="arrow">→</div>
      </a>
      <?php endforeach; ?>
      <?php if (empty($careerJobs)): ?><div class="empty">There are no open roles right now.</div><?php endif; ?>
    </div>
  </section>
</div>
<script>
(function(){var search=document.getElementById('jobSearch'),department=document.getElementById('departmentFilter'),location=document.getElementById('locationFilter'),count=document.getElementById('jobCount');function apply(){var q=(search.value||'').toLowerCase().trim(),d=department.value||'',l=location.value||'',visible=0;document.querySelectorAll('.job[data-search]').forEach(function(row){var show=(!q||row.dataset.search.indexOf(q)>=0)&&(!d||row.dataset.department===d)&&(!l||row.dataset.location===l);row.style.display=show?'grid':'none';if(show)visible++;});count.textContent=visible+' role'+(visible===1?'':'s');}search.addEventListener('input',apply);department.addEventListener('change',apply);location.addEventListener('change',apply);})();
</script>
</body>
</html>
