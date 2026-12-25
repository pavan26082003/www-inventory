<?php
/** Presentation-only shared shell. Never changes session or authorizes a route. */
function attendanceUiOpen(string $title, string $eyebrow, string $description, string $active, bool $isOwner, string $adminName): void
{
    $esc = static function ($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); };
    $sections = [
        ['key'=>'overview','label'=>'Dashboard','href'=>'dashboard.php','icon'=>'layout-dashboard','owner'=>true],
        ['key'=>'kiosk','label'=>'Live attendance','href'=>'live_attendance.php','icon'=>'scan-face','owner'=>false],
        ['key'=>'employees','label'=>'Employee management','href'=>'employee_management.php','icon'=>'users-round','owner'=>true],
        ['key'=>'import','label'=>'Bulk employee import','href'=>'bulk_import.php','icon'=>'file-up','owner'=>true],
        ['key'=>'attendance','label'=>'Attendance events','href'=>'attendance_events.php','icon'=>'calendar-check-2','owner'=>true],
        ['key'=>'recognition','label'=>'Recognition logs','href'=>'recognition_logs.php','icon'=>'scan-search','owner'=>true],
    ];
?>
<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $esc($title) ?> — eFactor Attendance</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css?v=<?= (int)filemtime(__DIR__ . '/../assets/css/style.css') ?>">
<script>(function(){try{var t=localStorage.getItem('efactor-attendance-theme');document.documentElement.dataset.theme=t==='dark'?'dark':'light';if(localStorage.getItem('efactor-attendance-sidebar')==='collapsed')document.documentElement.classList.add('sidebar-collapsed')}catch(e){document.documentElement.dataset.theme='light'}})();</script>
</head><body class="workspace-body" data-ui-view="<?= $esc($active) ?>">
<div class="app-shell enterprise-shell">
<aside class="app-sidebar" id="appSidebar" aria-label="Primary navigation">
<div class="sidebar-brand"><div class="brand-emblem" aria-hidden="true"><i data-lucide="scan-face"></i></div><div class="brand-wordmark"><strong>eFactor</strong><span>ATTENDANCE CLOUD</span></div></div>
<div class="sidebar-section-caption">WORKSPACE</div>
<nav class="sidebar-nav" aria-label="Main menu">
<?php foreach ($sections as $section): if (!$isOwner && $section['owner']) continue; ?>
<a class="nav-item <?= $active===$section['key']?'is-active':'' ?>" href="<?= $esc($section['href']) ?>" <?= $active===$section['key']?'aria-current="page"':'' ?> title="<?= $esc($section['label']) ?>"><i data-lucide="<?= $esc($section['icon']) ?>"></i><span class="nav-label"><?= $esc($section['label']) ?></span></a>
<?php endforeach; ?>
</nav>
<div class="sidebar-bottom"><div class="sidebar-user"><span class="sidebar-avatar"><i data-lucide="user-round"></i></span><span class="sidebar-user-data"><strong><?= $esc($adminName) ?></strong><small><?= $isOwner?'Workspace Owner':'Attendance Administrator' ?></small></span></div></div>
</aside>
<button id="sidebarBackdrop" class="sidebar-backdrop" type="button" aria-label="Close navigation" hidden></button>
<div class="app-content"><header class="app-header">
<div class="header-left"><button id="sidebarToggle" class="icon-button" type="button" aria-label="Toggle navigation" aria-controls="appSidebar" aria-expanded="true"><i data-lucide="panel-left"></i></button><span class="header-divider"></span><span class="breadcrumb-root">Workspace</span><i class="crumb-chevron" data-lucide="chevron-right"></i><span class="breadcrumb-current"><?= $esc($title) ?></span></div>
<div class="header-actions"><span class="header-live"><span class="live-indicator"></span>Secure workspace</span><button id="themeToggle" class="icon-button theme-button" type="button" aria-label="Switch theme" title="Switch between light and dark mode"><i data-lucide="moon" class="icon-moon"></i><i data-lucide="sun" class="icon-sun"></i></button><div class="header-profile"><span class="header-profile-avatar"><i data-lucide="user-round"></i></span><span class="header-profile-name"><?= $esc($adminName) ?></span></div><button id="logoutBtn" class="btn btn-light header-logout" type="button"><i data-lucide="log-out"></i><span>Logout</span></button></div>
</header>
<div class="page-content"><div class="page-heading"><div><div class="page-eyebrow"><?= $esc($eyebrow) ?></div><h1><?= $esc($title) ?></h1><p class="muted"><?= $esc($description) ?></p></div><div class="page-heading-actions" id="pageHeadingActions"></div></div>
<?php }
function attendanceUiClose(): void { ?>
</div></div></div>
<script src="assets/js/lucide-local.js?v=<?= (int)filemtime(__DIR__ . '/../assets/js/lucide-local.js') ?>" defer></script>
<script src="assets/js/ui-shell.js?v=<?= (int)filemtime(__DIR__ . '/../assets/js/ui-shell.js') ?>" defer></script>
</body></html>
<?php } ?>
