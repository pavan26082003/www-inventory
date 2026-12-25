<?php
/** Small, server-rendered outline icons for shared navigation, branding and avatars.
 *  These render even when the optional client-side icon script is delayed or blocked.
 */
function attendanceUiIcon(string $name, string $class = ''): string
{
    $paths = [
        'scan-face' => '<path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M9 10h.01M15 10h.01M9 15c1.6 1.5 4.4 1.5 6 0"/>',
        'layout-dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
        'users-round' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'file-up' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M12 18v-8m-4 4 4-4 4 4"/>',
        'calendar-check-2' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18m-12 6 2 2 4-4"/>',
        'scan-search' => '<path d="M3 8V5a2 2 0 0 1 2-2h3M16 3h3a2 2 0 0 1 2 2v3M3 16v3a2 2 0 0 0 2 2h3"/><circle cx="13" cy="13" r="4"/><path d="m16.4 16.4 4.1 4.1"/>',
        'user-round' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3-6 8-6s8 2 8 6"/>',
    ];
    if (!isset($paths[$name])) return '';
    $safeClass = htmlspecialchars($class, ENT_QUOTES, 'UTF-8');
    return '<svg class="' . $safeClass . '" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[$name] . '</svg>';
}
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
<div class="sidebar-brand"><div class="brand-emblem" aria-hidden="true"><?= attendanceUiIcon('scan-face', 'brand-logo-icon') ?></div><div class="brand-wordmark"><strong>eFactor</strong><span>ATTENDANCE CLOUD</span></div><button id="sidebarClose" class="icon-button sidebar-close-button" type="button" aria-label="Close sidebar" title="Close sidebar"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg></button></div>
<div class="sidebar-section-caption">WORKSPACE</div>
<nav class="sidebar-nav" aria-label="Main menu">
<?php foreach ($sections as $section): if (!$isOwner && $section['owner']) continue; ?>
<a class="nav-item <?= $active===$section['key']?'is-active':'' ?>" href="<?= $esc($section['href']) ?>" <?= $active===$section['key']?'aria-current="page"':'' ?> title="<?= $esc($section['label']) ?>"><?= attendanceUiIcon($section['icon'], 'nav-icon') ?><span class="nav-label"><?= $esc($section['label']) ?></span></a>
<?php endforeach; ?>
</nav>
<div class="sidebar-bottom"><div class="sidebar-user"><span class="sidebar-avatar"><?= attendanceUiIcon('user-round', 'profile-icon') ?></span><span class="sidebar-user-data"><strong><?= $esc($adminName) ?></strong><small><?= $isOwner?'Workspace Owner':'Attendance Administrator' ?></small></span></div></div>
</aside>
<button id="sidebarBackdrop" class="sidebar-backdrop" type="button" aria-label="Close navigation" hidden></button>
<div class="app-content"><header class="app-header">
<div class="header-left"><button id="sidebarToggle" class="icon-button sidebar-menu-button" type="button" aria-label="Collapse sidebar" aria-controls="appSidebar" aria-expanded="true" title="Collapse sidebar"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button><span class="header-divider"></span><span class="breadcrumb-root">Workspace</span><i class="crumb-chevron" data-lucide="chevron-right"></i><span class="breadcrumb-current"><?= $esc($title) ?></span></div>
<div class="header-actions"><span class="header-live"><span class="live-indicator"></span>Secure workspace</span><button id="themeToggle" class="icon-button theme-button" type="button" aria-label="Switch theme" title="Switch between light and dark mode"><i data-lucide="moon" class="icon-moon"></i><i data-lucide="sun" class="icon-sun"></i></button><div class="header-profile"><span class="header-profile-avatar"><?= attendanceUiIcon('user-round', 'profile-icon') ?></span><span class="header-profile-name"><?= $esc($adminName) ?></span></div><button id="logoutBtn" class="btn btn-light header-logout" type="button"><i data-lucide="log-out"></i><span>Logout</span></button></div>
</header>
<div class="page-content">
<?php // Live attendance begins directly with the Face verification card. ?>
<?php if ($active !== 'kiosk'): ?>
<div class="page-heading"><div><div class="page-eyebrow"><?= $esc($eyebrow) ?></div><h1><?= $esc($title) ?></h1><p class="muted"><?= $esc($description) ?></p></div><div class="page-heading-actions" id="pageHeadingActions"></div></div>
<?php endif; ?>
<?php }
function attendanceUiClose(): void { ?>
</div></div></div>
<script src="assets/js/lucide-local.js?v=<?= (int)filemtime(__DIR__ . '/../assets/js/lucide-local.js') ?>" defer></script>
<script src="assets/js/ui-shell.js?v=<?= (int)filemtime(__DIR__ . '/../assets/js/ui-shell.js') ?>" defer></script>
</body></html>
<?php } ?>
