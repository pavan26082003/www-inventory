<?php
if (!function_exists('pm_public_media_url')) {
    function pm_public_media_url($path)
    {
        $path = trim((string) $path);
        if ($path === '') {
            return '';
        }
        if (preg_match('/^(https?:)?\/\//i', $path) || strpos($path, 'data:') === 0 || strpos($path, 'blob:') === 0) {
            return $path;
        }
        $path = ltrim(str_replace('\\', '/', $path), '/');
        if (strpos($path, 'users/') === 0) {
            return base_url('files/' . $path);
        }
        return base_url($path);
    }
}
$moduleTitle     = $moduleTitle ?? 'Project Management';
$pageTitle       = $pageTitle ?? 'Dashboard';
$activePage      = $activePage ?? 'dashboard';
$menuItems       = $menuItems ?? [];
$allowedPages    = $allowedPages ?? [];
$navigationGroups = $navigationGroups ?? $menuItems;
$userDisplayName = $userDisplayName ?? 'ERP User';
$userEmail       = $userEmail ?? '';
$userInitial     = strtoupper(substr(trim($userDisplayName) !== '' ? trim($userDisplayName) : 'ERP', 0, 1));
$companyDisplayName = trim((string) ($companyDisplayName ?? ($pm_context['brand_name'] ?? '')));
$companyDisplayCode = trim((string) ($companyDisplayCode ?? ($pm_context['brand_code'] ?? '')));
$userPhotoStoredPath = trim((string) ($userPhotoPath ?? ($pm_context['profile_photo_path'] ?? '')));
$companyLogoStoredPath = trim((string) ($companyLogoPath ?? ($pm_context['brand_logo_path'] ?? '')));
$identityMediaQuery = trim((string) ($pm_auth_query ?? ''));
$userPhotoUrl    = $userPhotoStoredPath !== '' ? site_url('project-management/settings/profile/photo/view') . ($identityMediaQuery !== '' ? '?' . $identityMediaQuery : '') : '';
$companyLogoUrl  = $companyLogoStoredPath !== '' ? site_url('project-management/settings/company/logo/view') . ($identityMediaQuery !== '' ? '?' . $identityMediaQuery : '') : '';
$assetVersion    = time();
?>
<!doctype html>
<html lang="en" data-pm-shell="project-management">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($pageTitle) ?> | <?= esc($moduleTitle) ?></title>
    <script>
        (function () {
            var savedTheme = localStorage.getItem('erp_pm_theme') || 'light';
            document.documentElement.setAttribute('data-theme', savedTheme === 'dark' ? 'dark' : 'light');
        }());
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@500;600&family=IBM+Plex+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= site_url('project-management/assets/css') . '?v=' . $assetVersion ?>">
</head>
<body class="pm-body">
    <div class="pm-shell" id="pmShell" data-pm-active-page="<?= esc($activePage) ?>">
        <aside class="pm-sidebar" id="pmSidebar" aria-label="Project Management navigation">
            <div class="pm-sidebar-head">
                <a class="pm-brand" href="<?= site_url('project-management') ?>" aria-label="Project Management home">
                    <span class="pm-brand-mark" id="pmSidebarCompanyLogo" data-company-logo-fallback="folder-kanban">
                        <?php if ($companyLogoUrl !== ''): ?>
                            <img src="<?= esc($companyLogoUrl . (strpos($companyLogoUrl, '?') === false ? '?v=' . $assetVersion : '&v=' . $assetVersion)) ?>" alt="<?= esc($companyDisplayName !== '' ? $companyDisplayName : 'Company') ?> logo">
                        <?php else: ?>
                            <i data-lucide="folder-kanban"></i>
                        <?php endif; ?>
                    </span>
                    <span class="pm-brand-copy">
                        <span class="pm-brand-title" id="pmSidebarCompanyName"><?= esc($companyDisplayName !== '' ? $companyDisplayName : 'Project Management') ?></span>
                        <span class="pm-brand-subtitle" id="pmSidebarCompanyCode"><?= esc($companyDisplayCode !== '' ? $companyDisplayCode : 'Project Management') ?></span>
                    </span>
                </a>
                <button class="pm-sidebar-close" type="button" data-pm-sidebar-close aria-label="Close sidebar">
                    <i data-lucide="x"></i>
                </button>
            </div>

            <div class="pm-sidebar-body">
                <nav class="pm-nav-list" aria-label="Project Management pages">
                    <?php foreach ((array) $menuItems as $item): ?>
                        <?php
                        $navPages = is_array($item['pages'] ?? null) ? array_values($item['pages']) : array((string) ($item['slug'] ?? 'dashboard'));
                        $isActive = in_array((string) $activePage, $navPages, true);
                        ?>
                        <a
                            class="pm-nav-link <?= $isActive ? 'pm-is-active' : '' ?>"
                            href="<?= site_url('project-management/page/' . ($item['slug'] ?? 'dashboard')) ?>"
                            data-pm-page="<?= esc($item['slug'] ?? 'dashboard') ?>"
                            data-pm-nav-pages="<?= esc(implode(',', $navPages)) ?>"
                            <?= $isActive ? 'aria-current="page"' : '' ?>
                        >
                            <i data-lucide="<?= esc($item['icon'] ?? 'circle') ?>"></i>
                            <span><?= esc($item['label'] ?? 'Page') ?></span>
                        </a>
                    <?php endforeach; ?>
                </nav>
            </div>

        </aside>

        <div class="pm-sidebar-scrim" data-pm-sidebar-close aria-hidden="true"></div>

        <section class="pm-app">
            <header class="pm-topbar pm-topbar-command">
                <button class="pm-mobile-menu" type="button" data-pm-sidebar-open aria-label="Open sidebar">
                    <i data-lucide="menu"></i>
                </button>

                <label class="pm-search-wrap pm-command-search" for="pmGlobalSearch">
                    <i data-lucide="search"></i>
                    <input
                        class="pm-global-search"
                        id="pmGlobalSearch"
                        type="search"
                        placeholder="Search projects, work items, people..."
                        autocomplete="off"
                    >
                    <span class="pm-search-key" aria-hidden="true">Ctrl K</span>
                </label>

                <div class="pm-topbar-spacer"></div>

                <div class="pm-time-card" aria-label="Current India time">
                    <span class="pm-time-card-icon" aria-hidden="true"><i data-lucide="clock-3"></i></span>
                    <span class="pm-time-card-copy">
                        <strong id="pmTimePill">--:--</strong>
                        <small id="pmDatePill">India Standard Time</small>
                    </span>
                </div>

                <button class="pm-theme-switch pm-theme-switch-orbit" type="button" data-pm-theme-toggle aria-label="Toggle theme">
                    <span class="pm-theme-track" aria-hidden="true">
                        <span class="pm-theme-thumb"></span>
                        <span class="pm-theme-option pm-theme-sun"><i data-lucide="sun"></i></span>
                        <span class="pm-theme-option pm-theme-moon"><i data-lucide="moon"></i></span>
                    </span>
                </button>

                <div class="pm-dropdown">
                    <button class="pm-topbar-btn pm-notification-btn" type="button" data-pm-dropdown-toggle="notifications" aria-label="Open notifications">
                        <i data-lucide="bell"></i>
                        <span class="pm-notification-badge" data-pm-notification-count hidden>0</span>
                    </button>
                    <div class="pm-dropdown-menu" role="menu" aria-label="Project notifications">
                        <div class="pm-dropdown-head">
                            <span class="pm-dropdown-title">Notifications</span>
                            <button class="pm-dropdown-close" type="button" data-pm-dropdown-toggle="notifications" aria-label="Close notifications">
                                <i data-lucide="x"></i>
                            </button>
                        </div>
                        <div class="pm-dropdown-list" data-pm-notification-list>
                            <div class="pm-notification-item pm-notification-empty" role="status">
                                <span class="pm-notification-icon"><i data-lucide="loader-circle"></i></span>
                                <span class="pm-notification-body"><strong>Loading notifications</strong><span>Checking your PMS Inbox.</span></span>
                            </div>
                        </div>
                        <div class="pm-dropdown-foot">
                            <button class="pm-btn pm-btn-soft pm-btn-sm" type="button" data-pm-page="inbox"><i data-lucide="inbox"></i> Open Inbox</button>
                            <button class="pm-link-btn" type="button" data-pm-notifications-read-all>Mark all read</button>
                        </div>
                    </div>
                </div>

                <div class="pm-dropdown">
                    <button class="pm-profile-button" type="button" data-pm-dropdown-toggle="profile" aria-label="Open profile menu">
                        <span class="pm-profile-avatar" id="pmTopbarUserAvatar" data-initial="<?= esc($userInitial) ?>">
                            <?php if ($userPhotoUrl !== ''): ?>
                                <img src="<?= esc($userPhotoUrl . (strpos($userPhotoUrl, '?') === false ? '?v=' . $assetVersion : '&v=' . $assetVersion)) ?>" alt="<?= esc($userDisplayName) ?> profile photo">
                            <?php else: ?>
                                <span class="pm-profile-avatar-initial"><?= esc($userInitial) ?></span>
                            <?php endif; ?>
                        </span>
                        <span class="pm-profile-copy">
                            <span class="pm-profile-name" id="pmTopbarUserName"><?= esc($userDisplayName) ?></span>
                            <span class="pm-profile-role"><?= esc((string) (($pm_context['role_name'] ?? '') ?: 'PMS User')) ?></span>
                        </span>
                        <i data-lucide="chevron-down"></i>
                    </button>
                    <div class="pm-dropdown-menu" role="menu" aria-label="Profile menu">
                        <div class="pm-dropdown-head">
                            <span class="pm-dropdown-title">Profile</span>
                            <button class="pm-dropdown-close" type="button" data-pm-dropdown-toggle="profile" aria-label="Close profile menu">
                                <i data-lucide="x"></i>
                            </button>
                        </div>
                        <div class="pm-dropdown-list">
                            <button class="pm-profile-action" type="button" data-pm-action="profile-settings">
                                <span class="pm-profile-icon"><i data-lucide="settings"></i></span>
                                <span class="pm-profile-action-body">
                                    <strong>My profile</strong>
                                    <span>View or update your shared ERP profile and PMS preferences.</span>
                                </span>
                            </button>
                            <button class="pm-profile-action" type="button" data-pm-action="profile-help">
                                <span class="pm-profile-icon"><i data-lucide="circle-help"></i></span>
                                <span class="pm-profile-action-body">
                                    <strong>Help</strong>
                                    <span>View PMS workflow and access guidance.</span>
                                </span>
                            </button>
                        </div>
                    </div>
                </div>
            </header>

            <main class="pm-main" id="pmMain" tabindex="-1">
                <div class="pm-page-host" id="pmPageHost" data-pm-page-host>
                    <?= $initialContent ?? '' ?>
                </div>
            </main>
        </section>
    </div>

    <div class="pm-drawer-backdrop" id="pmDrawerBackdrop" data-pm-drawer-close aria-hidden="true"></div>
    <aside class="pm-drawer" id="pmDrawer" aria-hidden="true" aria-label="Project Management drawer">
        <div class="pm-drawer-head">
            <h2 class="pm-drawer-title" data-pm-drawer-title>Project Management</h2>
            <button class="pm-drawer-close" type="button" data-pm-drawer-close aria-label="Close drawer">
                <i data-lucide="x"></i>
            </button>
        </div>
        <div class="pm-drawer-body" data-pm-drawer-body></div>
    </aside>

    <div class="pm-modal-backdrop" id="pmModalBackdrop" data-pm-modal-close aria-hidden="true"></div>
    <section class="pm-modal-card" id="pmModal" aria-hidden="true" aria-label="Project Management dialog">
        <div class="pm-modal-head">
            <h2 class="pm-modal-title" data-pm-modal-title>Project Management</h2>
            <button class="pm-modal-close" type="button" data-pm-modal-close aria-label="Close dialog">
                <i data-lucide="x"></i>
            </button>
        </div>
        <div class="pm-modal-body" data-pm-modal-body></div>
        <div class="pm-modal-foot">
            <button class="pm-btn pm-btn-primary" type="button" data-pm-modal-close>Okay</button>
        </div>
    </section>

    <div class="pm-toast-host" id="pmToastHost" aria-live="polite" aria-atomic="true"></div>

    <script>
        window.ProjectManagementContext = {
            baseUrl: <?= json_encode(site_url('project-management')) ?>,
            siteBaseUrl: <?= json_encode($pmSiteBaseUrl ?? rtrim((string) base_url(), '/')) ?>,
            filesBaseUrl: <?= json_encode($pmFilesBaseUrl ?? rtrim((string) base_url('files'), '/')) ?>,
            pageUrl: <?= json_encode(site_url('project-management/page')) ?>,
            apiBaseUrl: <?= json_encode(site_url('project-management')) ?>,
            canonicalApiBaseUrl: <?= json_encode(site_url('api/v1/project-management')) ?>,
            authQuery: <?= json_encode($pm_auth_query ?? '') ?>,
            defaultPage: <?= json_encode($activePage) ?>,
            userId: <?= json_encode($userId ?? '') ?>,
            appUser: <?= json_encode($userEmail ?? '') ?>,
            userDisplayName: <?= json_encode($userDisplayName) ?>,
            userPhotoUrl: <?= json_encode($userPhotoUrl) ?>,
            companyName: <?= json_encode($companyDisplayName) ?>,
            companyCode: <?= json_encode($companyDisplayCode) ?>,
            companyLogoUrl: <?= json_encode($companyLogoUrl) ?>,
            brandId: <?= json_encode($brandId ?? '') ?>,
            viewMode: <?= json_encode($viewMode ?? '') ?>,
            permissions: <?= json_encode(array_values(is_array($pm_context['permissions'] ?? null) ? $pm_context['permissions'] : array())) ?>,
            allowedPages: <?= json_encode(array_values(is_array($allowedPages) ? $allowedPages : array())) ?>,
            navigationGroups: <?= json_encode(array_values(is_array($navigationGroups) ? $navigationGroups : array())) ?>,
            demoFallback: <?= json_encode($demoFallback ?? false) ?>,
            csrf: <?= json_encode(is_array($pm_csrf ?? null) ? $pm_csrf : array()) ?>
        };
    </script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="<?= site_url('project-management/assets/js') . '?v=' . $assetVersion ?>"></script>
</body>
</html>
