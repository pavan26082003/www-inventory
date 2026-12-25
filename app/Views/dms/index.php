<?php
$dmsUi = isset($dms_ui) && $dms_ui instanceof \App\Services\Dms\DmsUiDataService
    ? $dms_ui
    : new \App\Services\Dms\DmsUiDataService();
$demo = isset($demo) && is_array($demo) ? $demo : $dmsUi->emptyPageData();
?>
<?php

$demo = isset($demo) && is_array($demo) ? $demo : $dmsUi->emptyPageData();
$shell = isset($shell) && is_array($shell) ? $shell : array();
$dmsAssetBase = function_exists('base_url') ? base_url('dms_assets') : '/dms_assets';
$dmsPageBase  = function_exists('site_url') ? site_url('dms/page') : '/index.php/dms/page';
$dmsApiBase   = function_exists('site_url') ? site_url('dms') : '/index.php/dms';
$dmsV1ApiBase = function_exists('site_url') ? site_url('api/v1/dms') : '/index.php/api/v1/dms';
$pageTitle    = isset($page_title) && $page_title !== '' ? $page_title : 'Document Management System';

// Normalize notification rows from both legacy demo data and the database/API
// shape. Database notifications use action_url/is_read/created_at, while the old
// shell expected link/unread/time. Missing optional keys must never crash DMS.
$rawNotifications = isset($demo['notifications']) && is_array($demo['notifications'])
    ? $demo['notifications'] : array();
$normalizedNotifications = array();
foreach ($rawNotifications as $notification) {
    if (!is_array($notification)) { continue; }

    $actionUrl = trim((string) ($notification['link'] ?? $notification['action_url'] ?? ''));
    $unread = array_key_exists('unread', $notification)
        ? !empty($notification['unread'])
        : ((int) ($notification['is_read'] ?? 0) !== 1);

    $displayTime = trim((string) ($notification['time'] ?? $notification['created_at'] ?? ''));
    $normalizedNotifications[] = array_merge($notification, array(
        'link' => $actionUrl,
        'action_url' => $actionUrl,
        'title' => (string) ($notification['title'] ?? 'DMS Notification'),
        'message' => (string) ($notification['message'] ?? ''),
        'time' => $displayTime,
        'created_at' => (string) ($notification['created_at'] ?? $displayTime),
        'unread' => $unread,
        'is_read' => $unread ? 0 : 1,
    ));
}
$demo['notifications'] = $normalizedNotifications;

$shellUser = isset($shell['user']) && is_array($shell['user']) ? $shell['user'] : (isset($demo['current_user']) ? $demo['current_user'] : array());
$shellCompany = isset($shell['company']) && is_array($shell['company']) ? $shell['company'] : array();
$shellCompanies = isset($shell['companies']) && is_array($shell['companies']) ? $shell['companies'] : (isset($demo['companies']) ? $demo['companies'] : array());
$shellBranches = isset($shell['branches']) && is_array($shell['branches']) ? $shell['branches'] : array();
$activeBrandId = isset($shell['active_brand_id']) ? (int) $shell['active_brand_id'] : 1;
$activeBranchId = isset($shell['active_branch_id']) ? (int) $shell['active_branch_id'] : 0;
$allowedPages = isset($shell['allowed_pages']) && is_array($shell['allowed_pages']) ? $shell['allowed_pages'] : array();
$dmsPermissions = isset($shell['permissions']) && is_array($shell['permissions']) ? $shell['permissions'] : array();
$hasDmsPage = function ($slug) use ($allowedPages) {
    return in_array((string) $slug, $allowedPages, true);
};

// Employees without Settings should not see the notifications bell.
// Settings remains admin-gated; the employee shell stays lean.
$employeeRoleKey = strtolower((string) (
    $shellUser['role_key']
    ?? $shell['user']['role_key']
    ?? $shellUser['role']
    ?? ''
));
$isEmployeeShell = in_array($employeeRoleKey, array('employee', 'staff', 'user'), true)
    || (stripos((string) ($shellUser['role'] ?? ''), 'employee') !== false
        && empty($shellUser['is_admin'])
        && !$hasDmsPage('settings'));
$showNotificationsBell = !$isEmployeeShell || $hasDmsPage('settings');


$userName     = isset($user_name) && $user_name !== '' ? $user_name : ($shellUser['display_name'] ?? $shellUser['name'] ?? 'User');
$userRole     = isset($user_role) && $user_role !== '' ? $user_role : ($shellUser['role'] ?? 'Employee');
$userInitials = isset($user_initials) && $user_initials !== '' ? $user_initials : ($shellUser['initials'] ?? 'U');
$userEmail    = (string) ($shellUser['email'] ?? 'user@example.com');
$userPhone    = (string) ($shellUser['phone'] ?? '');
$userType     = (string) ($shellUser['user_type'] ?? 'Employee');
$userBranch   = (string) ($shellUser['branch_name'] ?? '');
$userIdLabel  = (string) ($shellUser['external_user_id'] ?? $shellUser['id'] ?? '');
$profilePhoto = (string) ($shellUser['profile_photo_url'] ?? '');

$dmsAvatarMarkup = function ($initials, $photoUrl = '') use ($dmsUi) {
    $photoUrl = trim((string) $photoUrl);
    if ($photoUrl !== '') {
        return '<img src="' . $dmsUi->escape($photoUrl) . '" alt="">';
    }
    return $dmsUi->escape($initials);
};

$dmsShellContext = !empty($shell)
    ? $shell
    : array(
    'user' => $shellUser,
    'company' => $shellCompany,
    'companies' => $shellCompanies,
    'branches' => $shellBranches,
    'all_branches' => isset($shell['all_branches']) ? $shell['all_branches'] : (isset($demo['branches']) ? $demo['branches'] : array()),
    'active_brand_id' => $activeBrandId,
    'active_branch_id' => $activeBranchId,
    'notifications' => isset($demo['notifications']) ? $demo['notifications'] : array(),
);

$uiAppearance = isset($dmsShellContext['ui_appearance']) && is_array($dmsShellContext['ui_appearance'])
    ? $dmsShellContext['ui_appearance']
    : array();
$uiTheme = strtolower((string) ($uiAppearance['theme'] ?? 'light')) === 'dark' ? 'dark' : 'light';
$uiAccent = trim((string) ($uiAppearance['accent'] ?? 'enterprise-blue'));
if ($uiAccent === '') {
    $uiAccent = 'enterprise-blue';
}

$navWorkspace = array(
    array('slug' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'grid'),
    array('slug' => 'document-library', 'label' => 'Document Library', 'icon' => 'folder'),
    array('slug' => 'confidential-vault', 'label' => 'Confidential Vault', 'icon' => 'lock'),
    array('slug' => 'my-documents', 'label' => 'My Documents', 'icon' => 'file'),
    array('slug' => 'upload-center', 'label' => 'Upload Center', 'icon' => 'upload'),
    array('slug' => 'folders-categories', 'label' => 'Folders & Categories', 'icon' => 'tree'),
);
$navWorkflow = array(
    array('slug' => 'approvals', 'label' => 'Approvals', 'icon' => 'check'),
    array('slug' => 'workflows', 'label' => 'Workflows', 'icon' => 'flow'),
    array('slug' => 'versions', 'label' => 'Version Control', 'icon' => 'branch'),
);
$navGovernance = array(
    array('slug' => 'shared-documents', 'label' => 'Shared Documents', 'icon' => 'share'),
    array('slug' => 'expiry-retention', 'label' => 'Expiry & Retention', 'icon' => 'clock'),
    array('slug' => 'archive', 'label' => 'Archive', 'icon' => 'archive'),
    array('slug' => 'trash', 'label' => 'Trash', 'icon' => 'trash'),
    array('slug' => 'audit-logs', 'label' => 'Audit Logs', 'icon' => 'history'),
    array('slug' => 'processing-monitor', 'label' => 'Processing Monitor', 'icon' => 'chart'),
    array('slug' => 'reports', 'label' => 'Reports', 'icon' => 'chart'),
    array('slug' => 'settings', 'label' => 'Settings', 'icon' => 'settings'),
);

$filterDmsNav = function (array $items) use ($allowedPages) {
    return array_values(array_filter($items, function ($item) use ($allowedPages) {
        return isset($item['slug']) && in_array((string) $item['slug'], $allowedPages, true);
    }));
};
$navWorkspace = $filterDmsNav($navWorkspace);
$navWorkflow = $filterDmsNav($navWorkflow);
$navGovernance = $filterDmsNav($navGovernance);

function dms_nav_icon($name) {
    $icons = array(
        'grid' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        'folder' => '<path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>',
        'file' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>',
        'lock' => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'upload' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>',
        'tree' => '<path d="M12 22v-7"/><path d="M8 12h8"/><path d="M12 2v3"/><circle cx="12" cy="12" r="3"/>',
        'check' => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
        'flow' => '<circle cx="6" cy="6" r="3"/><circle cx="18" cy="12" r="3"/><circle cx="6" cy="18" r="3"/><path d="M8.5 7.5L15.5 10.5"/><path d="M8.5 16.5L15.5 13.5"/>',
        'stack' => '<path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1"/>',
        'branch' => '<line x1="6" y1="3" x2="6" y2="15"/><circle cx="18" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><path d="M18 9a9 9 0 0 1-9 9"/>',
        'share' => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/>',
        'clock' => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'archive' => '<polyline points="21 8 21 21 3 21 3 8"/><rect x="1" y="3" width="22" height="5"/><line x1="10" y1="12" x2="14" y2="12"/>',
        'trash' => '<polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
        'history' => '<path d="M3 3v5h5"/><path d="M3.05 13A9 9 0 1 0 6 5.3L3 8"/><path d="M12 7v5l4 2"/>',
        'chart' => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
    );
    $path = isset($icons[$name]) ? $icons[$name] : $icons['file'];
    return '<svg class="dms-sidebar-link-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">' . $path . '</svg>';
}
?>
<!doctype html>
<html lang="en" class="dms-shell-page" data-theme="<?= $dmsUi->escape($uiTheme); ?>" data-accent="<?= $dmsUi->escape($uiAccent); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title><?= $dmsUi->escape($pageTitle); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Sora:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $dmsUi->escape($dmsAssetBase); ?>/css/dms-global.css?v=20260807ui5">
    <link rel="stylesheet" href="<?= $dmsUi->escape($dmsAssetBase); ?>/css/dms-navigator.css?v=20260807ui5">
    <link rel="stylesheet" href="<?= $dmsUi->escape($dmsAssetBase); ?>/css/dms-premium.css?v=20260807ui5">
    <link rel="stylesheet" href="<?= $dmsUi->escape($dmsAssetBase); ?>/css/dms-erp-attachments.css">
    <link rel="stylesheet" href="<?= $dmsUi->escape($dmsAssetBase); ?>/css/dms-secure-pdf.css?v=20260807d">
</head>
<body class="dms-shell-page">
<div class="dms-shell" id="dmsShell">
    <div class="dms-sidebar-overlay" data-dms-sidebar-overlay aria-hidden="true"></div>

    <aside class="dms-sidebar" id="dmsSidebar" aria-label="DMS navigation">
        <div class="dms-sidebar-brand">
            <div class="dms-sidebar-brand-main">
                <div class="dms-sidebar-brand-mark">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                </div>
                <div class="dms-sidebar-brand-text">
                    <strong>DMS</strong>
                    <small>Document Management</small>
                </div>
            </div>
            <button type="button" class="dms-sidebar-collapse" id="dmsSidebarCollapse" aria-label="Collapse sidebar" title="Collapse sidebar">
                <svg class="dms-sidebar-collapse-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M9 3v18"/><path d="m14 9-3 3 3 3"/></svg>
            </button>
        </div>
        <nav class="dms-sidebar-nav">
            <div class="dms-sidebar-group">
                <div class="dms-sidebar-group-label">Workspace</div>
                <?php foreach ($navWorkspace as $item): ?>
                <button type="button" class="dms-sidebar-link" data-page="<?= $dmsUi->escape($item['slug']); ?>" title="<?= $dmsUi->escape($item['label']); ?>">
                    <?= dms_nav_icon($item['icon']); ?>
                    <span class="dms-sidebar-link-text"><?= $dmsUi->escape($item['label']); ?></span>
                </button>
                <?php endforeach; ?>
            </div>
            <div class="dms-sidebar-group">
                <div class="dms-sidebar-group-label">Workflows</div>
                <?php foreach ($navWorkflow as $item): ?>
                <button type="button" class="dms-sidebar-link" data-page="<?= $dmsUi->escape($item['slug']); ?>" title="<?= $dmsUi->escape($item['label']); ?>">
                    <?= dms_nav_icon($item['icon']); ?>
                    <span class="dms-sidebar-link-text"><?= $dmsUi->escape($item['label']); ?></span>
                </button>
                <?php endforeach; ?>
            </div>
            <div class="dms-sidebar-group">
                <div class="dms-sidebar-group-label">Governance</div>
                <?php foreach ($navGovernance as $item): ?>
                <button type="button" class="dms-sidebar-link" data-page="<?= $dmsUi->escape($item['slug']); ?>" title="<?= $dmsUi->escape($item['label']); ?>">
                    <?= dms_nav_icon($item['icon']); ?>
                    <span class="dms-sidebar-link-text"><?= $dmsUi->escape($item['label']); ?></span>
                </button>
                <?php endforeach; ?>
            </div>
        </nav>
    </aside>

    <div class="dms-main">
        <header class="dms-topbar">
            <button type="button" class="dms-topbar-toggle" id="dmsSidebarToggle" aria-label="Open navigation menu">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
            </button>
            <div class="dms-topbar-spacer"></div>
            <div class="dms-shell-context dms-hide-mobile" id="dmsShellContext">
                <select class="dms-shell-select" id="dmsCompanySelect" aria-label="Company">
                    <?php foreach ($shellCompanies as $company): ?>
                    <?php if (!is_array($company)) { continue; } ?>
                    <option value="<?= (int) ($company['id'] ?? 0); ?>"<?= (int) ($company['id'] ?? 0) === $activeBrandId ? ' selected' : ''; ?>><?= $dmsUi->escape($company['name'] ?? 'Company'); ?></option>
                    <?php endforeach; ?>
                </select>
                <select class="dms-shell-select" id="dmsBranchSelect" aria-label="Branch">
                    <?php foreach ($shellBranches as $branch): ?>
                    <?php if (!is_array($branch)) { continue; } ?>
                    <option value="<?= (int) ($branch['id'] ?? 0); ?>"<?= (int) ($branch['id'] ?? 0) === $activeBranchId ? ' selected' : ''; ?>><?= $dmsUi->escape($branch['name'] ?? 'Branch'); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <?php if (!empty($showNotificationsBell)): ?>
            <div class="dms-dropdown" data-dms-dropdown="notify">
                <button type="button" class="dms-topbar-action dms-topbar-action--notify" data-dms-open-settings-tab="notifications" aria-label="Notification settings" title="Notification settings">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2-3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                    <span class="dms-topbar-notify-dot" data-dms-notify-count data-count="<?= (int) count(array_filter($demo['notifications'], function ($n) { return !empty($n['unread']); })); ?>"><?= count(array_filter($demo['notifications'], function ($n) { return !empty($n['unread']); })) ?: ''; ?></span>
                </button>
            </div>
            <?php endif; ?>

            <div class="dms-theme-switch" id="dmsThemeSwitch" role="group" aria-label="Theme mode">
                <button type="button" class="dms-theme-switch-btn is-active" data-dms-theme-mode="light" aria-label="Light mode" title="Light mode">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>
                </button>
                <button type="button" class="dms-theme-switch-btn" data-dms-theme-mode="dark" aria-label="Dark mode" title="Dark mode">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                </button>
            </div>

            <div class="dms-dropdown" data-dms-dropdown="profile">
                <button type="button" class="dms-topbar-profile" data-dms-dropdown-trigger aria-expanded="false" id="dmsProfileBtn">
                    <span class="dms-topbar-avatar" id="dmsProfileAvatar"><?= $dmsAvatarMarkup($userInitials, $profilePhoto); ?></span>
                    <span class="dms-topbar-profile-info dms-hide-mobile">
                        <strong id="dmsProfileName"><?= $dmsUi->escape($userName); ?></strong>
                    </span>
                    <svg class="dms-topbar-chevron" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
                </button>
                <div class="dms-dropdown-panel dms-profile-menu" data-dms-dropdown-panel hidden>
                    <div class="dms-profile-menu-head">
                        <span class="dms-topbar-avatar dms-topbar-avatar-lg" id="dmsMenuAvatar"><?= $dmsAvatarMarkup($userInitials, $profilePhoto); ?></span>
                        <div>
                            <strong id="dmsMenuName"><?= $dmsUi->escape($userName); ?></strong>
                            <small id="dmsMenuRole"><?= $dmsUi->escape($userRole); ?></small>
                        </div>
                    </div>
                    <div class="dms-profile-menu-grid">
                        <button type="button" class="dms-profile-menu-item" data-dms-open-profile>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            <span>My Profile</span>
                        </button>
                        <?php if ($hasDmsPage('settings')): ?>
                        <button type="button" class="dms-profile-menu-item" data-dms-goto="settings">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                            <span>Settings</span>
                        </button>
                        <?php endif; ?>
                        <?php if ($hasDmsPage('audit-logs')): ?>
                        <button type="button" class="dms-profile-menu-item" data-dms-goto="audit-logs">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                            <span>Audit Logs</span>
                        </button>
                        <?php endif; ?>
                        <?php if ($hasDmsPage('reports')): ?>
                        <button type="button" class="dms-profile-menu-item" data-dms-goto="reports">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                            <span>Reports</span>
                        </button>
                        <?php endif; ?>
                        <?php if ($hasDmsPage('shared-documents')): ?>
                        <button type="button" class="dms-profile-menu-item" data-dms-goto="shared-documents">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/></svg>
                            <span>Shared Docs</span>
                        </button>
                        <?php endif; ?>
                        <?php if ($hasDmsPage('settings')): ?>
                        <button type="button" class="dms-profile-menu-item" data-dms-goto="settings">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                            <span>Roles</span>
                        </button>
                        <?php endif; ?>
                    </div>
                    <div class="dms-dropdown-sep"></div>
                    <button type="button" class="dms-dropdown-item dms-dropdown-item--danger" data-dms-toast="Use the main ERP website to sign out">Logout</button>
                </div>
            </div>
        </header>

        <main class="dms-content">
            <div class="dms-content-inner" id="dmsPageContent" aria-live="polite">
                <div class="dms-page-loading">Loading…</div>
            </div>
        </main>
    </div>
</div>

<!-- Modern document viewer (Google Drive style) -->
<div class="dms-file-viewer" id="dmsFileViewer" aria-label="Document preview" hidden>
    <div class="dms-file-viewer__shell">
        <aside class="dms-file-viewer__sidebar" data-dms-viewer-sidebar>
            <div class="dms-file-viewer__sidebar-head">
                <h3 class="dms-file-viewer__sidebar-title">Documents</h3>
                <span class="dms-file-viewer__sidebar-count" data-dms-viewer-count></span>
            </div>
            <div class="dms-file-viewer__list" data-dms-viewer-list role="list"></div>
        </aside>
        <div class="dms-file-viewer__main">
            <header class="dms-file-viewer__toolbar" data-dms-viewer-toolbar>
                <div class="dms-file-viewer__toolbar-start">
                    <div class="dms-file-viewer__doc-icon" data-dms-viewer-type-icon aria-hidden="true">DOC</div>
                    <div class="dms-file-viewer__title-block">
                        <h2 class="dms-file-viewer__title" data-dms-viewer-title>Document</h2>
                        <p class="dms-file-viewer__subtitle" data-dms-viewer-subtitle></p>
                    </div>
                </div>
                <div class="dms-file-viewer__toolbar-actions">
                    <button type="button" class="dms-file-viewer__action" data-dms-viewer-download title="Download">
                        <span class="dms-file-viewer__action-icon" aria-hidden="true">↓</span>
                        <span>Download</span>
                    </button>
                    <button type="button" class="dms-file-viewer__action" data-dms-viewer-open-tab title="Open in new tab">
                        <span class="dms-file-viewer__action-icon" aria-hidden="true">↗</span>
                        <span>Open in new tab</span>
                    </button>
                    <button type="button" class="dms-file-viewer__action" data-dms-viewer-refresh title="Refresh preview status">
                        <span class="dms-file-viewer__action-icon" aria-hidden="true">↻</span>
                        <span>Refresh</span>
                    </button>
                    <button type="button" class="dms-file-viewer__icon-btn" data-dms-viewer-close aria-label="Close">&times;</button>
                </div>
            </header>
            <div class="dms-file-viewer__stage" data-dms-viewer-stage>
                <div class="dms-viewer-loading"><span class="dms-viewer-spinner"></span><span>Loading preview…</span></div>
            </div>
        </div>
    </div>
</div>

<!-- Global modal -->
<div class="dms-modal-backdrop" data-dms-modal-backdrop hidden></div>
<div class="dms-modal" id="dmsModal" role="dialog" aria-modal="true" hidden>
    <div class="dms-modal-header">
        <h3 class="dms-modal-title" data-dms-modal-title>Modal</h3>
        <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-modal-close aria-label="Close">&times;</button>
    </div>
    <div class="dms-modal-body" data-dms-modal-body></div>
    <div class="dms-modal-footer" data-dms-modal-footer></div>
</div>

<!-- Confidential vault unlock -->
<div class="dms-modal-backdrop" id="dmsVaultBackdrop" hidden>
    <div class="dms-modal" id="dmsVaultModal" role="dialog" aria-modal="true" aria-labelledby="dmsVaultTitle">
        <div class="dms-modal-header">
            <h3 class="dms-modal-title" id="dmsVaultTitle">Confidential vault</h3>
            <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-vault-close aria-label="Close">&times;</button>
        </div>
        <div class="dms-modal-body">
            <p class="dms-text-muted-sm" id="dmsVaultHint" style="margin:0 0 12px;">Enter your 6-digit vault password to open confidential documents.</p>
            <div id="dmsVaultPinSection">
                <label style="font-size:12px;font-weight:600;display:block;">Vault password
                    <input type="password" class="dms-input" id="dmsVaultPinInput" inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="off" style="width:100%;margin-top:6px;letter-spacing:0.35em;font-size:18px;" placeholder="••••••">
                </label>
            </div>
            <div id="dmsVaultDocList" hidden style="margin-top:16px;"></div>
        </div>
        <div class="dms-modal-footer">
            <button type="button" class="dms-btn dms-btn-ghost" data-dms-vault-close>Cancel</button>
            <button type="button" class="dms-btn dms-btn-primary" id="dmsVaultUnlockBtn">Unlock</button>
            <button type="button" class="dms-btn dms-btn-primary" id="dmsVaultDoneBtn" hidden data-dms-vault-close>Done</button>
        </div>
    </div>
</div>

<div class="dms-toast-stack" id="dmsToastStack" aria-live="polite"></div>

<div class="dms-profile-modal" id="dmsProfileModal" hidden>
    <div class="dms-profile-modal-backdrop" data-dms-profile-close></div>
    <section class="dms-profile-card" role="dialog" aria-modal="true" aria-labelledby="dmsProfileCardTitle">
        <div class="dms-profile-card-body" id="dmsProfileCardBody"></div>
    </section>
</div>

<script>
    window.DMS_SHELL_CONTEXT = <?= json_encode($dmsShellContext, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    window.DMS_DEMO_MODE = <?= json_encode(($demo['data_source'] ?? 'demo') === 'demo'); ?>;
    window.DMS_DATA_SOURCE = <?= json_encode($demo['data_source'] ?? 'demo'); ?>;
    window.DMS_PAGE_BASE_URL = <?= json_encode($dmsPageBase); ?>;
    window.DMS_API_BASE_URL = <?= json_encode($dmsApiBase); ?>;
    window.DMS_V1_API_BASE_URL = <?= json_encode($dmsV1ApiBase); ?>;
    window.DMS_DEMO_DOCS = <?= json_encode(isset($demo['documents']) && is_array($demo['documents']) ? $demo['documents'] : array()); ?>;
    window.DMS_DEMO_DATA = <?= json_encode(array(
        'notifications' => $demo['notifications'],
        'folders' => $demo['folders'],
        'categories' => $demo['categories'],
        'workflows' => $demo['workflows'],
        'audit_logs' => $demo['audit_logs'],
        'reports' => $demo['reports'],
        'shares' => $demo['shares'],
        'versions' => $demo['versions'],
        'accent_presets' => $demo['accent_presets'],
    )); ?>;
</script>
<script src="<?= $dmsUi->escape($dmsAssetBase); ?>/js/dms-global.js?v=20260807ui5"></script>
<script src="<?= $dmsUi->escape($dmsAssetBase); ?>/js/dms-secure-pdf.js?v=20260807e"></script>
<script src="<?= $dmsUi->escape($dmsAssetBase); ?>/js/dms-vault.js?v=20260807c"></script>
<script src="<?= $dmsUi->escape($dmsAssetBase); ?>/js/dms-demo.js?v=20260807ui5"></script>
<script src="<?= $dmsUi->escape($dmsAssetBase); ?>/js/dms-esign.js?v=20260724a"></script>
<script src="<?= $dmsUi->escape($dmsAssetBase); ?>/js/dms-pages.js?v=20260807ui5"></script>
<script src="<?= $dmsUi->escape($dmsAssetBase); ?>/js/dms-upload-approvals.js?v=20260724a"></script>
<script src="<?= $dmsUi->escape($dmsAssetBase); ?>/js/dms-erp-attachments.js?v=20260724a"></script>
<script src="<?= $dmsUi->escape($dmsAssetBase); ?>/js/dms-ingestion.js?v=20260724a"></script>
</body>
</html>
