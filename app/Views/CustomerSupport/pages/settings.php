<?php
$section = isset($settingsSection) ? (string) $settingsSection : 'profile';
$csSetJson = isset($csJsonEndpoint) ? (string) $csJsonEndpoint : '';
if ($csSetJson !== '' && preg_match('#/settings/([a-z0-9\-]+)#', $csSetJson, $csSetMatch)) {
    $section = $csSetMatch[1];
}
$csSetAuth = isset($authorization) && is_array($authorization) ? $authorization : array();
$csSetPerms = isset($csSetAuth['permissions']) && is_array($csSetAuth['permissions']) ? $csSetAuth['permissions'] : array();
$csSetAll = !empty($csSetAuth['compatibility_mode']) || !empty($csSetPerms['__all__']);
$personal = isset($settingsPersonal) && is_array($settingsPersonal) ? $settingsPersonal : array();
$workspace = isset($settingsWorkspace) && is_array($settingsWorkspace) ? $settingsWorkspace : array();
$canWorkspace = !empty($settingsCanWorkspace) || $csSetAll || !empty($csSetPerms['admin.settings.view']);
$canManage = !empty($settingsCanManageWorkspace) || $csSetAll || !empty($csSetPerms['admin.settings.manage']);
$canNotify = !empty($settingsCanNotify) || $csSetAll || !empty($csSetPerms['notification.manage_preferences']);
$person = isset($settingsPerson) && is_array($settingsPerson) ? $settingsPerson : array();
$catalog = isset($settingsNotifications) && is_array($settingsNotifications) ? $settingsNotifications : array();
$notifyPrefs = isset($settingsNotificationPrefs) && is_array($settingsNotificationPrefs) ? $settingsNotificationPrefs : array();
$savedViews = isset($settingsSavedViews) && is_array($settingsSavedViews) ? $settingsSavedViews : array();
$csSettingsSsrReady = !empty($personal) || !empty($person) || !empty($workspace) || !empty($notifyPrefs) || !empty($catalog);
$columnCatalog = array(
    'tickets' => array('ticket_id' => 'Ticket ID', 'subject' => 'Subject', 'customer' => 'Customer', 'product' => 'Product', 'priority' => 'Priority', 'status' => 'Status', 'team' => 'Team', 'agent' => 'Assigned Agent', 'sla' => 'SLA', 'source' => 'Source', 'updated' => 'Updated'),
    'customers' => array('name' => 'Customer', 'company' => 'Company', 'email' => 'Email', 'phone' => 'Phone', 'status' => 'Status'),
    'companies' => array('name' => 'Company', 'code' => 'Code', 'status' => 'Status', 'brand' => 'Factor Brand', 'customers' => 'Customer Count', 'updated' => 'Updated'),
    'teams' => array('team' => 'Team', 'description' => 'Description', 'product' => 'Product', 'agents' => 'Agents', 'open' => 'Open', 'pending' => 'Pending', 'status' => 'Status'),
    'email' => array('direction' => 'Direction', 'ticket' => 'Ticket', 'parties' => 'From / To', 'subject' => 'Subject', 'status' => 'Status', 'time' => 'Time'),
    'automation' => array('name' => 'Name', 'event' => 'Event', 'priority' => 'Priority', 'status' => 'Status'),
    'sla' => array('policy' => 'Policy', 'status' => 'Status', 'calendar' => 'Calendar', 'scopes' => 'Scopes', 'first_response' => 'First Response', 'next_response' => 'Next Response', 'resolution' => 'Resolution', 'sort_order' => 'Order'),
    'knowledge' => array('title' => 'Title', 'category' => 'Category', 'products' => 'Products', 'visibility' => 'Visibility', 'status' => 'Status', 'updated' => 'Updated', 'views' => 'Views'),
    'happiness' => array('ticket' => 'Ticket', 'customer' => 'Customer', 'rating' => 'Rating', 'comment' => 'Comment', 'submitted' => 'Submitted'),
    'my-work' => array('ticket' => 'Ticket', 'subject' => 'Subject', 'status' => 'Status', 'priority' => 'Priority'),
    'products' => array('code' => 'Code', 'product' => 'Product', 'description' => 'Description', 'type' => 'Type', 'status' => 'Status'),
    'access' => array('employee' => 'Employee', 'factor_id' => 'E-Factor ID', 'account' => 'Account', 'access' => 'CS Access', 'role' => 'Role / Team')
);
$columnLabels = array(
    'tickets' => 'Tickets',
    'customers' => 'Customers',
    'companies' => 'Customer Companies',
    'teams' => 'Teams',
    'email' => 'Email',
    'automation' => 'Automation',
    'sla' => 'SLA',
    'knowledge' => 'Knowledge Base',
    'happiness' => 'Customer Satisfaction',
    'my-work' => 'My Work',
    'products' => 'Products',
    'access' => 'Access Control'
);
$selectedColumns = isset($personal['work.columns']) && is_array($personal['work.columns']) ? $personal['work.columns'] : array();
$settingsIdentity = isset($settingsIdentity) && is_array($settingsIdentity) ? $settingsIdentity : array();
$authIdentity = isset($authorization['identity']) && is_array($authorization['identity'])
    ? $authorization['identity']
    : array();
$roleName = isset($settingsIdentity['role_name']) ? trim((string) $settingsIdentity['role_name']) : '';
if ($roleName === '' && isset($authorization['roles']) && is_array($authorization['roles'])) {
    foreach ($authorization['roles'] as $roleRow) {
        if (is_array($roleRow) && !empty($roleRow['role_name'])) {
            $roleName = (string) $roleRow['role_name'];
            break;
        }
    }
}
// Canonical Factor / session identity for read-only account fields.
// cs_people stores work_email; do not treat empty person.email as missing identity.
$fullName = '';
foreach (array($settingsIdentity, $authIdentity, $person) as $nameSource) {
    if (!is_array($nameSource)) {
        continue;
    }
    foreach (array('display_name', 'name') as $nameKey) {
        if ($fullName === '' && !empty($nameSource[$nameKey])) {
            $fullName = trim((string) $nameSource[$nameKey]);
        }
    }
}
$email = '';
if (!empty($settingsIdentity['email'])) {
    $email = trim((string) $settingsIdentity['email']);
} elseif (!empty($authIdentity['email'])) {
    $email = trim((string) $authIdentity['email']);
} elseif (!empty($person['email'])) {
    $email = trim((string) $person['email']);
} elseif (!empty($person['work_email'])) {
    $email = trim((string) $person['work_email']);
}
$avatar = '';
$avatarMode = isset($personal['profile.avatar_mode']) ? (string) $personal['profile.avatar_mode'] : '';
$factorImageForAvatar = '';
if (isset($login_user) && is_object($login_user) && isset($login_user->image)) {
    $factorImageForAvatar = (string) $login_user->image;
}
try {
    $avatarDisplay = (new \App\Services\CustomerSupport\PersonalSettingsService())->resolveAvatarDisplay(
        !empty($person['id']) ? (int) $person['id'] : 0,
        !empty($person['factor_user_id']) ? (string) $person['factor_user_id'] : '',
        $factorImageForAvatar
    );
    $avatarMode = isset($avatarDisplay['mode']) ? (string) $avatarDisplay['mode'] : $avatarMode;
    $avatar = isset($avatarDisplay['url']) ? (string) $avatarDisplay['url'] : '';
} catch (\Throwable $e) {
    if ($avatarMode !== 'default' && !empty($personal['profile.avatar'])) {
        $avatar = site_url('customer-support/settings/avatar');
    }
}
$showCsRemovePhoto = ($avatarMode === 'custom' && $avatar !== '');
$initial = $fullName !== '' ? strtoupper(substr($fullName, 0, 1)) : 'U';
$svg = function ($body) {
    return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $body . '</svg>';
};
$nav = array(
    'Personal' => array(
        'profile' => array('My Profile', $svg('<circle cx="12" cy="8" r="3.2"/><path d="M5 19.2v-1.1A4.2 4.2 0 0 1 9.2 14h5.6A4.2 4.2 0 0 1 19 18.1v1.1"/>')),
        'appearance' => array('Appearance', $svg('<circle cx="12" cy="12" r="3"/><path d="M12 3.5v2M12 18.5v2M3.5 12h2M18.5 12h2M5.8 5.8l1.4 1.4M16.8 16.8l1.4 1.4M18.2 5.8l-1.4 1.4M7.2 16.8l-1.4 1.4"/>')),
        'notifications' => array('Notifications', $svg('<path d="M6 16.2h12l-1.2-1.8V11a4.8 4.8 0 0 0-9.6 0v3.4z"/><path d="M10 18.4a2 2 0 0 0 4 0"/>')),
        'work' => array('Work Preferences', $svg('<path d="M4 7h16M4 12h16M4 17h10"/>'))
    )
);
if ($canWorkspace) {
    $nav['Workspace'] = array(
        'tickets' => array('Tickets', $svg('<path d="M7 4.5h7l3.5 3.5V19a1.5 1.5 0 0 1-1.5 1.5H7A1.5 1.5 0 0 1 5.5 19V6A1.5 1.5 0 0 1 7 4.5z"/>')),
        'features' => array('Features', $svg('<rect x="4" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="4" y="13.5" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.5"/>')),
        'workers' => array('Background Processing', $svg('<ellipse cx="12" cy="6" rx="6" ry="2.4"/><path d="M6 6v6c0 1.3 2.7 2.4 6 2.4s6-1.1 6-2.4V6"/><path d="M6 12v6c0 1.3 2.7 2.4 6 2.4s6-1.1 6-2.4v-6"/>'))
    );
}
$theme = isset($personal['appearance.theme']) ? (string) $personal['appearance.theme'] : 'system';
$accent = isset($personal['appearance.accent']) ? (string) $personal['appearance.accent'] : 'violet';
if ($accent === '' || $accent === 'blue') {
    $accent = 'violet';
}
$style = isset($personal['appearance.style']) ? (string) $personal['appearance.style'] : 'modern';
$edge = isset($personal['appearance.edge']) ? (string) $personal['appearance.edge'] : 'softened';
$widget = isset($personal['appearance.widget']) ? (string) $personal['appearance.widget'] : 'elevated';
$shadow = isset($personal['appearance.shadow']) ? (string) $personal['appearance.shadow'] : 'soft';
$icons = isset($personal['appearance.icons']) ? (string) $personal['appearance.icons'] : 'outline';
$density = isset($personal['appearance.density']) ? (string) $personal['appearance.density'] : '';
$sidebar = isset($personal['appearance.sidebar']) ? (string) $personal['appearance.sidebar'] : '';
if (!empty($person['id']) && ($density === '' || $sidebar === '')) {
    try {
        $effectiveAppearance = (new \App\Services\CustomerSupport\PersonalSettingsService())->effective((int) $person['id']);
        if ($density === '') {
            $density = isset($effectiveAppearance['appearance.density']) ? (string) $effectiveAppearance['appearance.density'] : 'comfortable';
        }
        if ($sidebar === '') {
            $sidebar = isset($effectiveAppearance['appearance.sidebar']) ? (string) $effectiveAppearance['appearance.sidebar'] : 'expanded';
        }
    } catch (\Throwable $e) {
        if ($density === '') {
            $density = 'comfortable';
        }
        if ($sidebar === '') {
            $sidebar = 'expanded';
        }
    }
}
$accents = array('violet' => '#5b5ce6', 'purple' => '#7c3aed', 'indigo' => '#4f46e5', 'pink' => '#ec4899', 'red' => '#ef4444', 'orange' => '#f97316', 'green' => '#22c55e', 'teal' => '#14b8a6', 'slate' => '#64748b');
$reducedMotion = isset($personal['locale.reduced_motion']) ? (string) $personal['locale.reduced_motion'] : '';
?>
<style>
.cs-set-page{color:var(--cs-text);min-width:0;max-width:100%}
.cs-set-wrap{display:grid;grid-template-columns:250px minmax(0,1fr);gap:16px;align-items:start}
.cs-set-nav{position:sticky;top:0;max-height:calc(100vh - var(--cs-header-h) - 48px);overflow:auto;scrollbar-width:thin;background:var(--cs-surface);border:1px solid var(--cs-border);border-radius:var(--cs-radius-sm);padding:10px}
.cs-set-nav h2{margin:14px 8px 6px;font-size:11px;letter-spacing:.04em;text-transform:uppercase;color:var(--cs-text-subtle)}
.cs-set-nav h2:first-child{margin-top:4px}
.cs-set-nav a{display:flex;align-items:center;gap:8px;min-height:36px;padding:8px 10px;border-radius:var(--cs-radius-xs);color:var(--cs-text-muted);text-decoration:none}
.cs-set-nav a:hover{background:var(--cs-surface-2);color:var(--cs-text)}
.cs-set-nav a.active{background:var(--cs-brand-soft);color:var(--cs-brand-strong);font-weight:600}
.cs-set-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.cs-set-card{background:var(--cs-surface);border:1px solid var(--cs-border);border-radius:var(--cs-radius-sm);padding:16px;margin-bottom:16px;min-width:0}
.cs-set-card h3{margin:0 0 6px;font-size:15px}
.cs-set-card > label{display:flex;flex-direction:column;align-items:stretch;gap:6px;margin:0 0 12px}
.cs-set-muted{color:var(--cs-text-muted);font-size:13px;margin:0 0 12px}
.cs-choice{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.cs-choice button{border:1px solid var(--cs-border);background:var(--cs-surface);color:var(--cs-text);border-radius:var(--cs-radius-xs);padding:8px 12px;min-height:36px;cursor:pointer;display:inline-flex;align-items:center;gap:8px}
.cs-swatch{border:1px solid var(--cs-border);background:var(--cs-surface);color:var(--cs-text);cursor:pointer}
.cs-choice button.is-on{border-color:var(--cs-brand);background:var(--cs-brand);color:#fff}
.cs-set-top{display:flex;justify-content:space-between;gap:24px;align-items:flex-start;margin-bottom:16px}
.cs-set-promo{display:flex;align-items:center;gap:16px;min-width:280px;max-width:460px}
.cs-set-promo h2{margin:0 0 4px;font-size:22px;color:var(--cs-brand-strong)}
.cs-set-art{position:relative;width:168px;height:96px;flex:none}
.cs-set-art span{position:absolute;border-radius:12px;background:linear-gradient(145deg,var(--cs-brand-soft),#fff);border:1px solid color-mix(in srgb,var(--cs-brand) 25%,#fff);box-shadow:0 10px 24px -16px var(--cs-brand)}
.cs-set-art .a{width:92px;height:68px;right:8px;top:8px}
.cs-set-art .b{width:78px;height:58px;right:46px;top:22px;background:linear-gradient(160deg,#fff,var(--cs-brand-soft-2))}
.cs-set-art .c{width:28px;height:28px;right:18px;bottom:6px;border-radius:50%;background:var(--cs-brand)}
.cs-appear{display:flex;flex-direction:column;gap:14px}
.cs-appear-row{display:grid;gap:14px}
.cs-appear-row.two{grid-template-columns:repeat(2,minmax(0,1fr))}
.cs-appear-row.three{grid-template-columns:repeat(3,minmax(0,1fr))}
.cs-appear .cs-set-card{margin:0}
.cs-appear .cs-set-card h3{display:flex;align-items:center;gap:8px;font-size:14px}
.cs-appear .cs-set-card h3 svg{color:var(--cs-brand)}
.cs-styles{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px}
.cs-style{border:1px solid var(--cs-border);background:var(--cs-surface);border-radius:12px;padding:6px;cursor:pointer;text-align:center;color:var(--cs-text-muted);font:inherit;font-size:12px}
.cs-style.is-on{border-color:var(--cs-brand);background:var(--cs-brand-soft);color:var(--cs-brand-strong);box-shadow:0 0 0 1px var(--cs-brand)}
.cs-style-preview{display:block;height:52px;border-radius:8px;margin-bottom:6px;padding:6px;position:relative;overflow:hidden}
.cs-style-preview i{display:block;height:6px;border-radius:3px;margin-bottom:4px;background:var(--cs-brand-soft-2)}
.cs-style-preview i.wide{width:70%}
.cs-style-preview b{display:inline-block;width:42%;height:14px;margin-right:4%;border-radius:4px;background:#fff;border:1px solid var(--cs-border)}
.cs-style-preview.modern{background:linear-gradient(180deg,#f4f6ff,#fff)}
.cs-style-preview.classic{background:#eef1f6}
.cs-style-preview.classic b{border-radius:2px;background:#f8fafc}
.cs-style-preview.glass{background:linear-gradient(180deg,rgba(91,92,230,.16),rgba(255,255,255,.7));backdrop-filter:blur(4px)}
.cs-style-preview.contrast{background:#0f172a}
.cs-style-preview.contrast i{background:#e2e8f0}
.cs-style-preview.contrast b{background:#1e293b;border-color:#e2e8f0}
.cs-icon-row{display:flex;gap:8px;flex-wrap:wrap}
@media (max-width:1100px){.cs-appear-row.three{grid-template-columns:1fr 1fr}.cs-set-promo{display:none}}
@media (max-width:720px){.cs-appear-row.two,.cs-appear-row.three,.cs-styles{grid-template-columns:1fr}}
.cs-swatches{display:flex;gap:8px;flex-wrap:wrap}
.cs-swatch{width:28px;height:28px;border-radius:50%;padding:0;border:2px solid transparent}
.cs-swatch.is-on{outline:2px solid var(--cs-brand);outline-offset:2px}
.cs-set-btn{display:inline-flex;align-items:center;justify-content:center;min-height:36px;padding:8px 14px;border-radius:var(--cs-radius-xs);border:0;background:var(--cs-brand);color:#fff;font-weight:500;cursor:pointer;text-decoration:none}
.cs-set-btn.ghost{background:var(--cs-surface-2);color:var(--cs-text)}
.cs-set-photo{width:112px;height:112px;border-radius:var(--cs-radius-sm);display:grid;place-items:center;overflow:hidden;background:var(--cs-brand-soft);color:var(--cs-brand-strong);font-size:32px;font-weight:600}
.cs-set-photo img{width:100%;height:100%;object-fit:cover}
.cs-set-hero{display:flex;gap:16px;align-items:center}
.cs-col-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px 12px}
.cs-col-grid label{display:flex;align-items:center;gap:8px;min-height:28px}
.cs-switch{display:flex;justify-content:space-between;gap:12px;align-items:center;padding:10px 0;border-bottom:1px solid var(--cs-border-soft)}
.cs-set-card input[type="text"],.cs-set-card input[type="number"],.cs-set-card input[type="search"],.cs-set-card select,.cs-set-card textarea{width:100%;min-height:36px;margin-top:0;padding:8px 10px;border:1px solid var(--cs-border);border-radius:var(--cs-radius-xs);background:var(--cs-surface);color:var(--cs-text)}
.cs-saved{color:var(--cs-success);font-size:13px}
@media (max-width:900px){.cs-set-wrap,.cs-set-grid,.cs-col-grid{grid-template-columns:1fr}.cs-set-nav{position:static;max-height:none}}
</style>
<div class="cs-set-page">
    <div class="cs-set-top">
        <div>
            <h1>Settings</h1>
            <p class="cs-set-muted" style="margin-bottom:0">Personalize your workspace and manage Customer Support preferences.</p>
        </div>
        <div class="cs-set-promo">
            <div>
                <h2>Make it yours</h2>
                <p class="cs-set-muted">Tailor the look and feel of your Customer Support workspace for a more productive experience.</p>
            </div>
            <div class="cs-set-art" aria-hidden="true"><span class="a"></span><span class="b"></span><span class="c"></span></div>
        </div>
    </div>
    <div class="cs-set-wrap">
        <nav class="cs-set-nav" aria-label="Settings sections">
            <?php foreach ($nav as $group => $items): ?>
                <h2><?= esc($group) ?></h2>
                <?php foreach ($items as $key => $item): ?>
                    <a class="<?= $section === $key ? 'active' : '' ?>" href="<?= esc(site_url('customer-support/settings/' . $key)) ?>"><?= $item[1] ?> <?= esc($item[0]) ?></a>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </nav>
        <div>
            <?php if ($section === 'profile'): ?>
                <div class="cs-set-card cs-set-hero">
                    <div class="cs-set-photo" id="csProfilePreview"><?php if ($avatar !== ''): ?><img src="<?= esc($avatar) ?>" alt=""><?php else: ?><?= esc($initial) ?><?php endif; ?></div>
                    <div>
                        <h2 style="margin:0" id="csProfileHeroName"><?= esc($fullName !== '' ? $fullName : 'Profile') ?></h2>
                        <div id="csProfileHeroRole"><?= esc($roleName) ?></div>
                        <div class="cs-set-muted" id="csProfileHeroEmail"><?= esc($email) ?></div>
                    </div>
                </div>
                <div class="cs-set-card" id="csAvatarCard" data-avatar-mode="<?= esc($avatarMode !== '' ? $avatarMode : 'factor') ?>">
                    <h3>Profile picture</h3>
                    <p class="cs-set-muted">JPG, PNG, or WEBP. Maximum 2 MB. Removing your Customer Support photo shows your initials here and does not change your E-Factor account photo.</p>
                    <p class="cs-saved" id="csAvatarSaved" hidden>Saved</p>
                    <p class="cs-set-muted" id="csAvatarError" hidden style="color:#b91c1c"></p>
                    <form id="csAvatarUploadForm" method="post" action="<?= esc(site_url('customer-support/settings/profile-picture')) ?>" enctype="multipart/form-data" data-cs-avatar="upload">
                        <?= csrf_field() ?>
                        <input id="csAvatarFile" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" required>
                        <div style="display:flex;gap:8px;margin-top:12px"><button class="cs-set-btn" type="submit">Upload new photo</button></div>
                    </form>
                    <form id="csAvatarRemoveForm" method="post" action="<?= esc(site_url('customer-support/settings/profile-picture/remove')) ?>" data-cs-avatar="remove" <?= $showCsRemovePhoto ? '' : 'hidden' ?>><?= csrf_field() ?><button class="cs-set-btn ghost" type="submit">Remove photo</button></form>
                </div>
                <div class="cs-set-card">
                    <h3>Account information</h3>
                    <div class="cs-switch"><span>Full name</span><strong id="csProfileFullName"><?= esc($fullName) ?></strong></div>
                    <div class="cs-switch"><span>Email</span><strong id="csProfileEmail"><?= esc($email) ?></strong></div>
                    <div class="cs-switch"><span>Application role</span><strong id="csProfileRole"><?= esc($roleName) ?></strong></div>
                    <p class="cs-set-muted">Full name and email come from your E-Factor account. Role, team, and support function are managed in Access Control and Teams.</p>
                </div>
                <form class="cs-set-card" method="post" action="<?= esc(site_url('customer-support/settings/profile')) ?>">
                    <?= csrf_field() ?>
                    <h3>Support identity</h3>
                    <label>Customer-facing display name<input type="text" name="display_name" value="<?= esc(isset($personal['profile.display_name']) ? $personal['profile.display_name'] : '') ?>"></label>
                    <label>Support signature<textarea name="signature" rows="5"><?= esc(isset($personal['profile.signature']) ? $personal['profile.signature'] : '') ?></textarea></label>
                    <button class="cs-set-btn" type="submit">Save changes</button>
                </form>
            <?php elseif ($section === 'appearance'): ?>
                <h2>Appearance</h2>
                <p class="cs-set-muted">Customize the look and feel of your Customer Support workspace. Changes save immediately.</p>
                <p class="cs-saved" id="csAppearanceSaved" hidden>Saved</p>
                <p class="cs-set-muted" id="csAppearanceError" hidden style="color:#b91c1c"></p>
                <div class="cs-appear">
                    <div class="cs-appear-row two">
                        <div class="cs-set-card" id="cs-set-theme">
                            <h3><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="4"/><path d="M12 3v2M12 19v2M3 12h2M19 12h2"/></svg> Theme Mode</h3>
                            <p class="cs-set-muted">System follows this device. Light and Dark apply only to you.</p>
                            <div class="cs-choice">
                                <?php foreach (array('system' => 'System', 'light' => 'Light', 'dark' => 'Dark') as $key => $label): ?>
                                    <button type="button" class="<?= $theme === $key ? 'is-on' : '' ?>" data-appearance="appearance.theme" data-value="<?= esc($key) ?>"><?= esc($label) ?></button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="cs-set-card" id="cs-set-style">
                            <h3><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="5" width="16" height="14" rx="2"/><path d="M4 9h16"/></svg> Theme Style</h3>
                            <p class="cs-set-muted">Choose an overall visual style for the interface.</p>
                            <div class="cs-styles">
                                <?php
                                $styleLabels = array('modern' => 'Modern', 'classic' => 'Classic', 'glass' => 'Soft Glass', 'contrast' => 'High Contrast');
                                $styleClass = array('modern' => 'modern', 'classic' => 'classic', 'glass' => 'glass', 'contrast' => 'contrast');
                                foreach ($styleLabels as $key => $label): ?>
                                    <button type="button" class="cs-style <?= $style === $key ? 'is-on' : '' ?>" data-appearance="appearance.style" data-value="<?= esc($key) ?>">
                                        <span class="cs-style-preview <?= esc($styleClass[$key]) ?>"><i class="wide"></i><i></i><b></b><b></b></span>
                                        <?= esc($label) ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="cs-appear-row three">
                        <div class="cs-set-card" id="cs-set-accent">
                            <h3><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3.5c2 3 2 5.2 0 7.2-2.2 2.2-2.2 4.2 0 6.3"/><path d="M8 8.2a6 6 0 1 0 8 8.6"/></svg> Accent Theme</h3>
                            <p class="cs-set-muted">Highlights, links, and selected controls.</p>
                            <div class="cs-swatches">
                                <?php foreach ($accents as $name => $color): ?>
                                    <button type="button" class="cs-swatch <?= $accent === $name ? 'is-on' : '' ?>" data-appearance="appearance.accent" data-value="<?= esc($name) ?>" title="<?= esc(ucwords($name)) ?>" aria-label="<?= esc(ucwords($name)) ?>" style="background:<?= esc($color) ?>"></button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="cs-set-card">
                            <h3><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="5" y="5" width="14" height="14" rx="3"/></svg> Edge Style</h3>
                            <p class="cs-set-muted">Controls the roundness of UI elements.</p>
                            <div class="cs-choice">
                                <?php foreach (array('sharp' => 'Sharp', 'softened' => 'Softened', 'rounded' => 'Rounded') as $key => $label): ?>
                                    <button type="button" class="<?= $edge === $key ? 'is-on' : '' ?>" data-appearance="appearance.edge" data-value="<?= esc($key) ?>"><?= esc($label) ?></button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="cs-set-card">
                            <h3><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="7" width="16" height="11" rx="2"/><path d="M8 7V5h8v2"/></svg> Widget Style</h3>
                            <p class="cs-set-muted">Choose how cards and components look.</p>
                            <div class="cs-choice">
                                <?php foreach (array('flat' => 'Flat', 'elevated' => 'Elevated', 'glass' => 'Glass') as $key => $label): ?>
                                    <button type="button" class="<?= $widget === $key ? 'is-on' : '' ?>" data-appearance="appearance.widget" data-value="<?= esc($key) ?>"><?= esc($label) ?></button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="cs-appear-row three">
                        <div class="cs-set-card">
                            <h3><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M5 7h14M5 12h14M5 17h10"/></svg> Interface Density</h3>
                            <p class="cs-set-muted">Compact fits more rows. Comfortable is normal.</p>
                            <div class="cs-choice">
                                <button type="button" class="<?= $density === 'compact' ? 'is-on' : '' ?>" data-appearance="appearance.density" data-value="compact">Compact</button>
                                <button type="button" class="<?= $density === '' || $density === 'comfortable' ? 'is-on' : '' ?>" data-appearance="appearance.density" data-value="comfortable">Comfortable</button>
                                <button type="button" class="<?= $density === 'spacious' ? 'is-on' : '' ?>" data-appearance="appearance.density" data-value="spacious">Spacious</button>
                            </div>
                        </div>
                        <div class="cs-set-card">
                            <h3><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="5" width="16" height="14" rx="2"/><path d="M9 5v14"/></svg> Sidebar Display</h3>
                            <p class="cs-set-muted">How the left sidebar behaves.</p>
                            <div class="cs-choice">
                                <button type="button" class="<?= $sidebar === '' || $sidebar === 'expanded' ? 'is-on' : '' ?>" data-appearance="appearance.sidebar" data-value="expanded">Expanded</button>
                                <button type="button" class="<?= $sidebar === 'compact' ? 'is-on' : '' ?>" data-appearance="appearance.sidebar" data-value="compact">Compact</button>
                                <button type="button" class="<?= $sidebar === 'auto' ? 'is-on' : '' ?>" data-appearance="appearance.sidebar" data-value="auto">Auto-collapse</button>
                            </div>
                        </div>
                        <div class="cs-set-card">
                            <h3><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 16c2 3 10 3 12 0"/><path d="M5 13h14"/></svg> Card Shadow</h3>
                            <p class="cs-set-muted">Adjust shadow depth for cards and panels.</p>
                            <div class="cs-choice">
                                <?php foreach (array('none' => 'None', 'soft' => 'Soft', 'medium' => 'Medium') as $key => $label): ?>
                                    <button type="button" class="<?= $shadow === $key ? 'is-on' : '' ?>" data-appearance="appearance.shadow" data-value="<?= esc($key) ?>"><?= esc($label) ?></button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="cs-set-card">
                        <h3><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="8" cy="8" r="2"/><circle cx="16" cy="8" r="2"/><circle cx="12" cy="16" r="2"/></svg> Icon Style</h3>
                        <p class="cs-set-muted">Choose how icons are displayed across the interface.</p>
                        <div class="cs-choice cs-icon-row">
                            <button type="button" class="<?= $icons === 'outline' ? 'is-on' : '' ?>" data-appearance="appearance.icons" data-value="outline"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="7"/></svg> Outline</button>
                            <button type="button" class="<?= $icons === 'duotone' ? 'is-on' : '' ?>" data-appearance="appearance.icons" data-value="duotone"><svg viewBox="0 0 24 24" width="16" height="16"><circle cx="12" cy="12" r="7" fill="currentColor" opacity=".25" stroke="currentColor" stroke-width="1.8"/></svg> Duotone</button>
                            <button type="button" class="<?= $icons === 'filled' ? 'is-on' : '' ?>" data-appearance="appearance.icons" data-value="filled"><svg viewBox="0 0 24 24" width="16" height="16"><circle cx="12" cy="12" r="7" fill="currentColor"/></svg> Filled</button>
                        </div>
                    </div>
                    <div class="cs-set-card" id="cs-set-motion">
                        <h3><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 12h4l2-5 4 10 2-5h4"/></svg> Accessibility</h3>
                        <label class="cs-switch"><span>Reduce animations<div class="cs-set-muted">Minimize unnecessary animations and movement throughout Customer Support.</div></span><input type="checkbox" id="csReduceMotion" value="1" <?= $reducedMotion === '1' ? 'checked' : '' ?>></label>
                    </div>
                </div>
            <?php elseif ($section === 'notifications'): ?>
                <form method="post" action="<?= esc(site_url('customer-support/settings/notifications')) ?>" data-cs-autosave="notifications" id="csNotifyForm">
                    <?= csrf_field() ?>
                    <h2>Notifications</h2>
                    <p class="cs-set-muted">These choices use the existing notification preferences. Delivery audit stays in Administration. Changes save automatically.</p>
                    <p class="cs-saved" id="csSectionSaved" hidden>Saved</p>
                    <p class="cs-set-muted" id="csSectionError" hidden style="color:#b91c1c"></p>
                    <?php
                    $groups = array('TICKET' => 'Tickets', 'ASSIGNMENT' => 'Tickets', 'MESSAGE' => 'Tickets', 'MENTION' => 'Collaboration', 'SLA' => 'SLA and escalation', 'KNOWLEDGE' => 'Knowledge', 'CSAT' => 'Customer experience', 'AUTOMATION' => 'Automation');
                    $bucket = array();
                    foreach ($catalog as $key => $meta) {
                        $cat = isset($meta['category']) ? (string) $meta['category'] : 'OTHER';
                        $title = isset($groups[$cat]) ? $groups[$cat] : 'Other';
                        $bucket[$title][$key] = $meta;
                    }
                    foreach ($bucket as $title => $events): ?>
                        <div class="cs-set-card">
                            <h3><?= esc($title) ?></h3>
                            <?php foreach ($events as $key => $meta): $pref = isset($notifyPrefs[$key]) ? $notifyPrefs[$key] : array('in_app_enabled' => 1, 'email_enabled' => 0); ?>
                                <div class="cs-switch">
                                    <span><?= esc(isset($meta['label']) ? $meta['label'] : $key) ?></span>
                                    <span>
                                        <label><input type="checkbox" name="in_app[<?= esc($key) ?>]" value="1" <?= !empty($pref['in_app_enabled']) ? 'checked' : '' ?> <?= $canNotify ? '' : 'disabled' ?>> In-app</label>
                                        <label><input type="checkbox" name="email[<?= esc($key) ?>]" value="1" <?= !empty($pref['email_enabled']) ? 'checked' : '' ?> <?= $canNotify ? '' : 'disabled' ?>> Email</label>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                    <?php if ($canNotify): ?><button class="cs-set-btn" type="submit">Save changes</button><?php endif; ?>
                </form>
            <?php elseif ($section === 'work'): ?>
                <form method="post" action="<?= esc(site_url('customer-support/settings/work')) ?>" data-cs-autosave="work" id="csWorkForm">
                    <?= csrf_field() ?>
                    <h2>Work preferences</h2>
                    <p class="cs-set-muted">Changes save automatically and apply across Customer Support lists and tickets.</p>
                    <p class="cs-saved" id="csSectionSaved" hidden>Saved</p>
                    <p class="cs-set-muted" id="csSectionError" hidden style="color:#b91c1c"></p>
                    <div class="cs-set-grid">
                        <div class="cs-set-card">
                            <h3>Startup</h3>
                            <label>Default landing page
                                <select name="landing">
                                    <option value="">Workspace default</option>
                                    <option value="dashboard" <?= (isset($personal['work.landing']) && $personal['work.landing'] === 'dashboard') ? 'selected' : '' ?>>Dashboard</option>
                                    <option value="my-work" <?= (isset($personal['work.landing']) && $personal['work.landing'] === 'my-work') ? 'selected' : '' ?>>My Work</option>
                                    <option value="tickets" <?= (isset($personal['work.landing']) && $personal['work.landing'] === 'tickets') ? 'selected' : '' ?>>Tickets</option>
                                </select>
                            </label>
                            <label>Default ticket view
                                <select name="ticket_view">
                                    <option value="all">All accessible tickets</option>
                                    <?php foreach ($savedViews as $view): ?>
                                        <option value="view:<?= (int) $view['id'] ?>" <?= (isset($personal['work.ticket_view']) && $personal['work.ticket_view'] === 'view:' . (int) $view['id']) ? 'selected' : '' ?>><?= esc(isset($view['view_name']) ? $view['view_name'] : ('View ' . $view['id'])) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                        </div>
                        <div class="cs-set-card">
                            <h3>Ticket experience</h3>
                            <p class="cs-set-muted">Conversation order changes the ticket thread. The section choice scrolls to that part of the ticket.</p>
                            <div class="cs-choice">
                                <label><input type="radio" name="conversation_order" value="oldest" <?= empty($personal['work.conversation_order']) || $personal['work.conversation_order'] === 'oldest' ? 'checked' : '' ?>> Oldest first</label>
                                <label><input type="radio" name="conversation_order" value="newest" <?= isset($personal['work.conversation_order']) && $personal['work.conversation_order'] === 'newest' ? 'checked' : '' ?>> Newest first</label>
                            </div>
                            <label>Open ticket at
                                <select name="ticket_tab">
                                    <option value="">Conversation</option>
                                    <option value="sla" <?= isset($personal['work.ticket_tab']) && $personal['work.ticket_tab'] === 'sla' ? 'selected' : '' ?>>SLA</option>
                                    <option value="assignment" <?= isset($personal['work.ticket_tab']) && $personal['work.ticket_tab'] === 'assignment' ? 'selected' : '' ?>>Assignment</option>
                                </select>
                            </label>
                        </div>
                    </div>
                    <div class="cs-set-card" id="cs-set-columns">
                        <h3>Table defaults</h3>
                        <p class="cs-set-muted">Rows per page limits Customer Support lists that load their rows in the page. Server-paged lists keep their own pager. Filters and sorting are stored separately for each module.</p>
                        <label>Rows per page
                            <select name="rows">
                                <option value="">Show all loaded rows</option>
                                <?php foreach (array('10', '25', '50', '100') as $rows): ?>
                                    <option value="<?= esc($rows) ?>" <?= isset($personal['work.rows']) && (string) $personal['work.rows'] === $rows ? 'selected' : '' ?>><?= esc($rows) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label class="cs-switch"><span>Remember my filters<div class="cs-set-muted">Keep ticket search and filters in this browser.</div></span><input type="checkbox" name="remember_filters" value="1" <?= !empty($personal['work.remember_filters']) ? 'checked' : '' ?>></label>
                        <label class="cs-switch"><span>Remember sorting<div class="cs-set-muted">Saved for ticket lists when a sort is chosen.</div></span><input type="checkbox" name="remember_sort" value="1" <?= !empty($personal['work.remember_sort']) ? 'checked' : '' ?>></label>
                    </div>
                    <div class="cs-set-card">
                        <h3>Module table columns</h3>
                        <p class="cs-set-muted">Unchecked columns are hidden on that module’s main table. Identity and action columns stay visible.</p>
                        <button class="cs-set-btn ghost" type="button" id="csRestoreColumns">Restore default columns</button>
                        <?php foreach ($columnCatalog as $moduleKey => $moduleColumns): ?>
                            <input type="hidden" name="columns[<?= esc($moduleKey) ?>][]" value="">
                            <h4><?= esc(isset($columnLabels[$moduleKey]) ? $columnLabels[$moduleKey] : ucwords(str_replace('-', ' ', $moduleKey))) ?></h4>
                            <div class="cs-col-grid">
                                <?php foreach ($moduleColumns as $key => $label): $picked = !isset($selectedColumns[$moduleKey]) || in_array($key, $selectedColumns[$moduleKey], true); ?>
                                    <label><input type="checkbox" name="columns[<?= esc($moduleKey) ?>][]" value="<?= esc($key) ?>" <?= $picked ? 'checked' : '' ?>> <?= esc($label) ?></label>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button class="cs-set-btn" type="submit">Save changes</button>
                </form>
            <?php elseif ($section === 'features'): ?>
                <form method="post" action="<?= esc(site_url('customer-support/settings/features')) ?>">
                    <?= csrf_field() ?>
                    <div class="cs-set-grid">
                        <?php foreach ((isset($workspace['features']) ? $workspace['features'] : array()) as $key => $value): ?>
                            <div class="cs-set-card">
                                <h3><?= esc(ucwords(str_replace('_', ' ', $key))) ?></h3>
                                <p class="cs-set-muted">Turning this off hides the feature. It does not delete data.</p>
                                <label class="cs-switch"><span><?= !empty($value) ? 'On' : 'Off' ?></span><input type="checkbox" name="<?= esc($key) ?>" value="1" <?= !empty($value) ? 'checked' : '' ?> <?= $canManage ? '' : 'disabled' ?>></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($canManage): ?>
                        <label class="cs-switch"><span>I confirm feature disable changes. Data will not be deleted.<div class="cs-set-muted">Required when turning off API, Email, CSAT, or Knowledge Base.</div></span><input type="checkbox" name="confirm_dangerous" value="1"></label>
                        <button class="cs-set-btn" type="submit">Save workspace settings</button>
                    <?php endif; ?>
                </form>
            <?php elseif ($section === 'workers'): ?>
                <form method="post" action="<?= esc(site_url('customer-support/settings/workers')) ?>">
                    <?= csrf_field() ?>
                    <p class="cs-set-muted">These values define expected processing intervals. Runtime worker health is managed in Administration.</p>
                    <div class="cs-set-grid">
                        <?php foreach ((isset($workspace['workers']) ? $workspace['workers'] : array()) as $key => $value): ?>
                            <div class="cs-set-card">
                                <h3><?= esc(ucwords(str_replace('_', ' ', $key))) ?></h3>
                                <label>Minutes<input type="number" name="<?= esc($key) ?>" value="<?= esc($value) ?>" <?= $canManage ? '' : 'disabled' ?>></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <a href="<?= esc(site_url('customer-support/administration?section=workers')) ?>">View worker health</a>
                    <?php if ($canManage): ?><button class="cs-set-btn" type="submit">Save workspace settings</button><?php endif; ?>
                </form>
            <?php elseif ($section === 'tickets'): ?>
                <?php
                $ticketSettings = isset($workspace['tickets']) ? $workspace['tickets'] : array();
                $ticketPriority = isset($ticketSettings['default_priority']) ? (string) $ticketSettings['default_priority'] : 'Medium';
                $ticketMaxMb = isset($ticketSettings['attachment_max_mb']) ? (int) $ticketSettings['attachment_max_mb'] : 10;
                $ticketMaxCount = isset($ticketSettings['attachment_max_count']) ? (int) $ticketSettings['attachment_max_count'] : 5;
                $ticketPolicy = isset($settingsAttachmentPolicy) && is_array($settingsAttachmentPolicy) ? $settingsAttachmentPolicy : array();
                $ticketTotalMb = isset($ticketPolicy['total_mb']) ? (int) $ticketPolicy['total_mb'] : 25;
                $ticketHttpMb = isset($ticketPolicy['http_mb']) ? (int) $ticketPolicy['http_mb'] : $ticketMaxMb;
                ?>
                <form class="cs-set-card" method="post" action="<?= esc(site_url('customer-support/settings/tickets')) ?>">
                    <?= csrf_field() ?>
                    <h3>Tickets</h3>
                    <p class="cs-set-muted">Configure default ticket priority and attachment limits.</p>
                    <h3>Ticket Defaults</h3>
                    <label>Default Priority
                        <select name="default_priority" <?= $canManage ? '' : 'disabled' ?>>
                            <?php foreach (array('Critical', 'High', 'Medium', 'Low') as $priorityOption): ?>
                                <option value="<?= esc($priorityOption) ?>" <?= $ticketPriority === $priorityOption ? 'selected' : '' ?>><?= esc($priorityOption) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="cs-set-muted">Used when a new ticket is created without an explicitly selected priority.</span>
                    </label>
                    <h3>Attachment Policy</h3>
                    <label>Maximum File Size
                        <input type="number" name="attachment_max_mb" min="1" max="50" value="<?= (int) $ticketMaxMb ?>" <?= $canManage ? '' : 'disabled' ?>>
                        <span class="cs-set-muted">Maximum size of one ticket attachment, in MB.</span>
                    </label>
                    <label>Maximum Attachments
                        <input type="number" name="attachment_max_count" min="1" max="20" value="<?= (int) $ticketMaxCount ?>" <?= $canManage ? '' : 'disabled' ?>>
                        <span class="cs-set-muted">Maximum attachments per upload or message. These limits apply to supported ticket uploads. Files already stored on a ticket are kept. Combined attachments on one message cannot exceed <?= (int) $ticketTotalMb ?> MB.</span>
                    </label>
                    <?php if ($ticketHttpMb > 0 && $ticketHttpMb < $ticketMaxMb): ?>
                        <p class="cs-set-muted">This server accepts requests up to <?= (int) $ticketHttpMb ?> MB, so ticket uploads use that lower limit until the PHP request limit is raised.</p>
                    <?php endif; ?>
                    <?php if ($canManage): ?><button class="cs-set-btn" type="submit">Save workspace settings</button><?php endif; ?>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>
window.csSettingsSsrReady = <?= !empty($csSettingsSsrReady) ? 'true' : 'false' ?>;
window.csSettingsDirty = false;
window.csSettingsSaveSeq = 0;

(function () {
    function showNote(ok, message, savedId, errorId) {
        var note = document.getElementById(savedId || 'csAppearanceSaved');
        var err = document.getElementById(errorId || 'csAppearanceError');
        if (note) {
            note.hidden = !ok;
            if (ok) note.textContent = 'Saved';
        }
        if (err) {
            if (ok || !message) {
                err.hidden = true;
                err.textContent = '';
            } else {
                err.hidden = false;
                err.textContent = message;
            }
        }
    }

    function applyAppearanceLocal(key, value) {
        if (!window.CustomerSupportPreferences) return;
        if (key === 'appearance.theme') window.CustomerSupportPreferences.applyTheme(value);
        if (key === 'appearance.accent') window.CustomerSupportPreferences.applyAccent(value);
        if (key === 'appearance.density') window.CustomerSupportPreferences.applyDensity(value);
        if (key === 'appearance.sidebar') window.CustomerSupportPreferences.applySidebar(value);
        if (key === 'appearance.style') window.CustomerSupportPreferences.applyAttribute('data-cs-style', value);
        if (key === 'appearance.edge') window.CustomerSupportPreferences.applyAttribute('data-cs-edge', value);
        if (key === 'appearance.widget') window.CustomerSupportPreferences.applyAttribute('data-cs-widget', value);
        if (key === 'appearance.shadow') window.CustomerSupportPreferences.applyAttribute('data-cs-shadow', value);
        if (key === 'appearance.icons') window.CustomerSupportPreferences.applyAttribute('data-cs-icons', value);
    }

    function syncWorkRuntimeFromForm(form) {
        if (!window.csPersonal || !form) return;
        var landing = form.querySelector('[name="landing"]');
        var rows = form.querySelector('[name="rows"]');
        var ticketView = form.querySelector('[name="ticket_view"]');
        var ticketTab = form.querySelector('[name="ticket_tab"]');
        var rememberFilters = form.querySelector('[name="remember_filters"]');
        var rememberSort = form.querySelector('[name="remember_sort"]');
        if (rows) window.csPersonal.rows = rows.value || '';
        if (ticketView) window.csPersonal.ticketView = ticketView.value || '';
        if (ticketTab) window.csPersonal.ticketTab = ticketTab.value || '';
        if (rememberFilters) window.csPersonal.rememberFilters = !!rememberFilters.checked;
        if (rememberSort) window.csPersonal.rememberSort = !!rememberSort.checked;
        var columns = {};
        form.querySelectorAll('input[type="checkbox"][name^="columns["]').forEach(function (box) {
            var match = String(box.name).match(/^columns\[([^\]]+)\]/);
            if (!match) return;
            var module = match[1];
            if (!columns[module]) columns[module] = [];
            if (box.checked && box.value) columns[module].push(box.value);
        });
        window.csPersonal.columns = columns;
        if (typeof csApplyPersonalTables === 'function') csApplyPersonalTables();
    }

    function saveSettingsForm(form) {
        if (!form || !form.action) {
            return Promise.resolve({ ok: false, message: 'Save target is missing.' });
        }
        var seq = ++window.csSettingsSaveSeq;
        var body = new FormData(form);
        if (window.csPersonal && window.csPersonal.csrfName && window.csPersonal.csrfHash) {
            body.set(window.csPersonal.csrfName, window.csPersonal.csrfHash);
        }
        return fetch(form.action, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: body
        }).then(function (response) {
            return response.json().catch(function () {
                return { ok: false, message: 'Unexpected save response.' };
            }).then(function (data) {
                if (data && data.csrfHash && window.csPersonal) {
                    window.csPersonal.csrfHash = data.csrfHash;
                }
                if (seq !== window.csSettingsSaveSeq) {
                    return { ok: true, stale: true };
                }
                if (!response.ok || !data || data.ok !== true) {
                    return {
                        ok: false,
                        message: (data && data.message) ? data.message : 'Settings could not be saved.'
                    };
                }
                return { ok: true, data: data };
            });
        }).catch(function () {
            return { ok: false, message: 'Settings could not be saved. Check your connection and try again.' };
        });
    }

    window.csSaveSettingsForm = saveSettingsForm;

    document.querySelectorAll('[data-appearance]').forEach(function (button) {
        button.addEventListener('click', function () {
            var key = button.getAttribute('data-appearance');
            var value = button.getAttribute('data-value');
            var previous = '';
            document.querySelectorAll('[data-appearance="' + key + '"]').forEach(function (peer) {
                if (peer.classList.contains('is-on')) previous = peer.getAttribute('data-value') || '';
                peer.classList.toggle('is-on', peer === button);
            });
            applyAppearanceLocal(key, value);
            window.csSettingsDirty = true;
            showNote(false, '');
            if (typeof csSaveAppearance !== 'function') {
                showNote(false, 'Preferences cannot be saved in this browser session.');
                return;
            }
            window.csAppearanceSaving = true;
            csSaveAppearance(key, value).then(function (result) {
                window.csAppearanceSaving = false;
                if (result && result.ok) {
                    showNote(true, '');
                    return;
                }
                document.querySelectorAll('[data-appearance="' + key + '"]').forEach(function (peer) {
                    peer.classList.toggle('is-on', peer.getAttribute('data-value') === previous);
                });
                applyAppearanceLocal(key, previous);
                showNote(false, (result && result.message) || 'That preference could not be saved.');
            });
        });
    });

    var restoreColumns = document.getElementById('csRestoreColumns');
    if (restoreColumns) {
        restoreColumns.addEventListener('click', function () {
            var form = restoreColumns.closest('form') || restoreColumns.parentNode;
            if (!form) return;
            form.querySelectorAll('input[type="checkbox"][name^="columns["]').forEach(function (box) {
                if (box.value) box.checked = true;
            });
            window.csSettingsDirty = true;
            if (form.getAttribute('data-cs-autosave')) {
                form.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });
    }

    var motion = document.getElementById('csReduceMotion');
    if (motion) {
        motion.addEventListener('change', function () {
            var value = motion.checked ? '1' : '0';
            var previous = value === '1' ? '0' : '1';
            if (value === '1') document.documentElement.setAttribute('data-cs-motion', 'reduce');
            else document.documentElement.removeAttribute('data-cs-motion');
            window.csSettingsDirty = true;
            showNote(false, '');
            if (typeof csSaveAppearance !== 'function') return;
            window.csAppearanceSaving = true;
            csSaveAppearance('locale.reduced_motion', value).then(function (result) {
                window.csAppearanceSaving = false;
                if (result && result.ok) {
                    showNote(true, '');
                    return;
                }
                motion.checked = previous === '1';
                if (previous === '1') document.documentElement.setAttribute('data-cs-motion', 'reduce');
                else document.documentElement.removeAttribute('data-cs-motion');
                showNote(false, (result && result.message) || 'That preference could not be saved.');
            });
        });
    }

    var avatarInitial = <?= json_encode($initial) ?>;

    function applyAvatarUi(avatar) {
        var mode = avatar && avatar.mode ? String(avatar.mode) : 'default';
        var url = avatar && avatar.url ? String(avatar.url) : '';
        var preview = document.getElementById('csProfilePreview');
        if (preview) {
            if (url) {
                preview.innerHTML = '<img alt="" src="' + url.replace(/"/g, '&quot;') + '">';
            } else {
                preview.textContent = avatarInitial || 'U';
            }
        }
        document.querySelectorAll('.cs-user .cs-avatar, .cs-user-panel-head .cs-avatar').forEach(function (node) {
            if (url) {
                node.innerHTML = '<img src="' + url.replace(/"/g, '&quot;') + '" alt="" width="32" height="32">';
            } else {
                node.textContent = avatarInitial || 'U';
            }
        });
        var removeForm = document.getElementById('csAvatarRemoveForm');
        if (removeForm) {
            if (mode === 'custom' && url) removeForm.removeAttribute('hidden');
            else removeForm.setAttribute('hidden', 'hidden');
        }
        var card = document.getElementById('csAvatarCard');
        if (card) card.setAttribute('data-avatar-mode', mode);
        if (window.csPersonal) {
            window.csPersonal.avatarMode = mode;
            window.csPersonal.avatarUrl = url;
        }
    }

    function saveAvatarForm(form) {
        if (!form || !form.action) {
            return Promise.resolve({ ok: false, message: 'Save target is missing.' });
        }
        var body = new FormData(form);
        if (window.csPersonal && window.csPersonal.csrfName && window.csPersonal.csrfHash) {
            body.set(window.csPersonal.csrfName, window.csPersonal.csrfHash);
        }
        return fetch(form.action, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: body
        }).then(function (response) {
            return response.json().catch(function () {
                return { ok: false, message: 'Unexpected save response.' };
            }).then(function (data) {
                if (data && data.csrfHash && window.csPersonal) {
                    window.csPersonal.csrfHash = data.csrfHash;
                }
                if (!response.ok || !data || data.ok !== true) {
                    return {
                        ok: false,
                        message: (data && data.message) ? data.message : 'The profile photo could not be saved.'
                    };
                }
                return { ok: true, data: data };
            });
        }).catch(function () {
            return { ok: false, message: 'The profile photo could not be saved. Check your connection and try again.' };
        });
    }

    var file = document.getElementById('csAvatarFile');
    if (file) {
        file.addEventListener('change', function () {
            var preview = document.getElementById('csProfilePreview');
            if (!preview || !file.files || !file.files[0]) return;
            if (file.files[0].size > 2 * 1024 * 1024) {
                showNote(false, 'Profile photos must be 2 MB or smaller.', 'csAvatarSaved', 'csAvatarError');
                file.value = '';
                return;
            }
            var reader = new FileReader();
            reader.onload = function () {
                preview.innerHTML = '<img alt="" src="' + reader.result + '">';
            };
            reader.readAsDataURL(file.files[0]);
        });
    }

    document.querySelectorAll('form[data-cs-avatar]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            var action = form.getAttribute('data-cs-avatar');
            if (action === 'upload') {
                var input = document.getElementById('csAvatarFile');
                if (!input || !input.files || !input.files[0]) {
                    showNote(false, 'Choose an image to upload.', 'csAvatarSaved', 'csAvatarError');
                    return;
                }
                if (input.files[0].size > 2 * 1024 * 1024) {
                    showNote(false, 'Profile photos must be 2 MB or smaller.', 'csAvatarSaved', 'csAvatarError');
                    return;
                }
            }
            var submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;
            window.csSettingsDirty = true;
            showNote(false, '', 'csAvatarSaved', 'csAvatarError');
            saveAvatarForm(form).then(function (result) {
                if (submitBtn) submitBtn.disabled = false;
                if (result && result.ok) {
                    var avatar = (result.data && result.data.avatar) ? result.data.avatar : null;
                    if (action === 'remove') {
                        applyAvatarUi({ mode: 'default', url: '', source: 'initials' });
                    } else if (avatar) {
                        applyAvatarUi(avatar);
                    }
                    if (action === 'upload' && file) file.value = '';
                    showNote(true, '', 'csAvatarSaved', 'csAvatarError');
                    return;
                }
                showNote(false, (result && result.message) || 'The profile photo could not be saved.', 'csAvatarSaved', 'csAvatarError');
            });
        });
    });

    // Auto-save notifications + work preferences on interaction.
    document.querySelectorAll('form[data-cs-autosave]').forEach(function (form) {
        var timer = null;
        var pending = null;
        function queueSave() {
            window.csSettingsDirty = true;
            if (timer) clearTimeout(timer);
            timer = setTimeout(function () {
                pending = saveSettingsForm(form).then(function (result) {
                    if (result && result.stale) return;
                    if (form.getAttribute('data-cs-autosave') === 'work') {
                        syncWorkRuntimeFromForm(form);
                    }
                    showNote(!!(result && result.ok), (result && result.message) || '', 'csSectionSaved', 'csSectionError');
                });
            }, 280);
        }
        form.addEventListener('change', queueSave);
        form.addEventListener('submit', function (event) {
            // Keep a working Save Changes button as a synchronous-feeling AJAX save.
            event.preventDefault();
            window.csSettingsDirty = true;
            saveSettingsForm(form).then(function (result) {
                if (form.getAttribute('data-cs-autosave') === 'work') {
                    syncWorkRuntimeFromForm(form);
                }
                showNote(!!(result && result.ok), (result && result.message) || '', 'csSectionSaved', 'csSectionError');
            });
        });
    });

    // Profile + workspace forms: intercept Save Changes for JSON feedback without leaving the page.
    document.querySelectorAll('.cs-set-page form:not([data-cs-autosave]):not([data-cs-avatar])').forEach(function (form) {
        if (!form.querySelector('button[type="submit"]')) return;
        if (form.querySelector('input[type="file"]')) return;
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            window.csSettingsDirty = true;
            var submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;
            saveSettingsForm(form).then(function (result) {
                if (submitBtn) submitBtn.disabled = false;
                var host = form;
                var existing = host.querySelector('.cs-set-save-msg');
                if (existing) existing.parentNode.removeChild(existing);
                var el = document.createElement('p');
                el.className = 'cs-set-save-msg ' + ((result && result.ok) ? 'cs-saved' : 'cs-set-muted');
                el.style.color = (result && result.ok) ? '' : '#b91c1c';
                el.textContent = (result && result.ok)
                    ? 'Saved'
                    : ((result && result.message) || 'Settings could not be saved.');
                host.insertBefore(el, host.firstChild.nextSibling);
            });
        });
    });
})();
</script>
<?php if ($csSetJson !== ''): ?>
<script>
(function () {
    var ssrReady = !!window.csSettingsSsrReady;
    var buttons = [];
    if (!ssrReady) {
        document.querySelectorAll('.cs-set-page button[type="submit"]').forEach(function (button) {
            button.disabled = true;
            buttons.push(button);
        });
    }
    function setNamed(name, value) {
        document.querySelectorAll('[name="' + name + '"]').forEach(function (node) {
            if (node.type === 'checkbox' || node.type === 'radio') {
                if (node.type === 'radio') node.checked = String(node.value) === String(value);
                else node.checked = value === true || value === 1 || value === '1';
            } else if (value != null && node.type !== 'file') {
                node.value = value;
            }
        });
    }
    function setText(id, value) {
        var el = document.getElementById(id);
        if (el) el.textContent = value || '';
    }
    function note(message) {
        var host = document.querySelector('.cs-set-page') || document.body;
        var el = document.createElement('div');
        el.className = 'cs-kb-alert err';
        el.textContent = message;
        host.insertBefore(el, host.firstChild);
    }
    fetch(<?= json_encode($csSetJson) ?>, {headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}, credentials: 'same-origin'})
        .then(function (response) { return response.json().then(function (body) { return {ok: response.ok, body: body}; }); })
        .then(function (result) {
            if (!result.ok || !result.body || !result.body.success || !result.body.data) {
                if (!ssrReady) note((result.body && result.body.message) || 'Unable to load settings.');
                buttons.forEach(function (button) { button.disabled = false; });
                return;
            }
            // Never overwrite a newer user edit with a slower hydrate response.
            if (window.csSettingsDirty || window.csAppearanceSaving) {
                buttons.forEach(function (button) { button.disabled = false; });
                return;
            }
            var data = result.body.data;
            var personal = data.settingsPersonal || {};
            var identity = data.settingsIdentity || {};
            var person = data.settingsPerson || {};
            var fullName = identity.display_name || person.display_name || person.name || '';
            var email = identity.email || person.email || person.work_email || '';
            var role = identity.role_name || '';
            setText('csProfileFullName', fullName);
            setText('csProfileEmail', email);
            setText('csProfileRole', role);
            setText('csProfileHeroName', fullName || 'Profile');
            setText('csProfileHeroEmail', email);
            setText('csProfileHeroRole', role);
            setNamed('display_name', personal['profile.display_name'] || '');
            setNamed('signature', personal['profile.signature'] || '');
            setNamed('theme', personal['appearance.theme'] || personal.theme || 'system');
            ['theme', 'accent', 'style', 'edge', 'widget', 'density', 'sidebar', 'shadow', 'icons'].forEach(function (key) {
                var stored = personal['appearance.' + key];
                if (stored == null) return;
                setNamed(key, stored);
                document.querySelectorAll('[data-appearance="appearance.' + key + '"]').forEach(function (button) {
                    button.classList.toggle('is-on', button.getAttribute('data-value') === String(stored) || (stored === '' && button.getAttribute('data-value') === 'comfortable') || (stored === '' && key === 'sidebar' && button.getAttribute('data-value') === 'expanded'));
                });
            });
            var motion = document.getElementById('csReduceMotion');
            if (motion) motion.checked = String(personal['locale.reduced_motion'] || '') === '1';
            setNamed('landing', personal['work.landing'] || '');
            setNamed('ticket_view', personal['work.ticket_view'] || '');
            setNamed('conversation_order', personal['work.conversation_order'] || 'oldest');
            setNamed('ticket_tab', personal['work.ticket_tab'] || '');
            setNamed('rows', personal['work.rows'] || '');
            setNamed('remember_filters', personal['work.remember_filters']);
            setNamed('remember_sort', personal['work.remember_sort']);
            var columns = personal['work.columns'] || {};
            Object.keys(columns).forEach(function (module) {
                var picked = columns[module] || [];
                document.querySelectorAll('[name="columns[' + module + '][]"]').forEach(function (node) {
                    if (node.type === 'checkbox') node.checked = picked.indexOf(node.value) >= 0;
                });
            });
            var prefs = data.settingsNotificationPrefs || {};
            Object.keys(prefs).forEach(function (key) {
                var pref = prefs[key] || {};
                var inApp = document.querySelector('[name="in_app[' + key + ']"]');
                var emailBox = document.querySelector('[name="email[' + key + ']"]');
                if (inApp) inApp.checked = !!pref.in_app_enabled;
                if (emailBox) emailBox.checked = !!pref.email_enabled;
            });
            var workspace = data.settingsWorkspace || {};
            ['tickets', 'features', 'workers'].forEach(function (group) {
                var values = workspace[group] || {};
                Object.keys(values).forEach(function (key) { setNamed(key, values[key]); });
            });
            if (window.csPersonal) {
                window.csPersonal.columns = columns;
                window.csPersonal.rows = personal['work.rows'] || '';
                window.csPersonal.rememberFilters = String(personal['work.remember_filters'] || '') === '1';
                window.csPersonal.rememberSort = String(personal['work.remember_sort'] || '') === '1';
                window.csPersonal.ticketView = personal['work.ticket_view'] || '';
                window.csPersonal.ticketTab = personal['work.ticket_tab'] || '';
                window.csPersonal.displayName = personal['profile.display_name'] || '';
                window.csPersonal.signature = personal['profile.signature'] || '';
            }
            buttons.forEach(function (button) { button.disabled = false; });
            if (typeof csApplyPersonalTables === 'function') csApplyPersonalTables();
        })
        .catch(function () {
            if (!ssrReady) note('Unable to load settings.');
            buttons.forEach(function (button) { button.disabled = false; });
        });
})();
</script>
<?php endif; ?>
