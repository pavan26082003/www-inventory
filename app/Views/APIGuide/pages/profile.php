<?php
$profileUser = isset($profileUser) && is_array($profileUser)
    ? $profileUser
    : array();

$name = trim((string) ($profileUser['display_name'] ?? ($profileName ?? 'E-Factor User')));
$email = trim((string) ($profileUser['email'] ?? ($profileEmail ?? '')));
$mobile = trim((string) ($profileUser['mobile'] ?? ''));
$company = trim((string) ($profileCompany ?? ''));
$realRole = trim((string) ($profileRealAccessType ?? 'Developer'));
$developerRoleKey = strtolower(trim((string) ($profileUser['developer_role_key'] ?? '')));
$developerRoleLabels = array(
    'lead_developer' => 'Lead Developer',
    'junior_developer' => 'Junior Developer',
);
if (isset($developerRoleLabels[$developerRoleKey])) {
    $realRole = $developerRoleLabels[$developerRoleKey];
}
$efactorUserId = (int) ($profileUser['efactor_user_id'] ?? ($agContext['erp_user_id'] ?? 0));
$localUserId = (int) ($profileUser['id'] ?? 0);
$status = ucfirst(strtolower(trim((string) ($profileUser['status'] ?? 'active'))));
$lastSeen = trim((string) ($profileUser['last_seen_at'] ?? ''));
$initial = strtoupper(substr($name, 0, 1));
if ($initial === '') {
    $initial = 'U';
}
?>

<style>
.ag-my-profile{max-width:900px}
.ag-profile-hero{display:flex;align-items:center;gap:18px;padding:24px;border:1px solid #e5e7eb;border-radius:16px;background:#fff;margin-bottom:16px}
.ag-profile-hero-avatar{width:64px;height:64px;border-radius:18px;display:flex;align-items:center;justify-content:center;background:var(--theme-primary);color:var(--theme-on-primary);font-size:25px;font-weight:800;flex:0 0 64px}
.ag-profile-hero h1{margin:0 0 5px;font-size:25px}.ag-profile-hero p{margin:0;color:#6b7280;font-size:12px}.ag-profile-role{display:inline-flex;margin-top:10px;padding:5px 9px;border-radius:999px;background:var(--theme-soft-bg-2);color:var(--theme-soft-text);font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.04em}
.ag-profile-details{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.ag-profile-field{padding:16px 18px;border:1px solid #e5e7eb;border-radius:13px;background:#fff}.ag-profile-field span{display:block;margin-bottom:6px;color:#8b8098;font-size:9px;font-weight:800;letter-spacing:.06em;text-transform:uppercase}.ag-profile-field strong{display:block;color:#22113d;font-size:13px;word-break:break-word}.ag-profile-note{margin-top:16px;padding:13px 15px;border:1px solid #e5e7eb;border-radius:12px;color:#6b7280;font-size:11px;line-height:1.6;background:#fafafa}
body.ag-dark .ag-profile-hero,body.ag-dark .ag-profile-field{background:#111827;border-color:#334155}body.ag-dark .ag-profile-hero h1,body.ag-dark .ag-profile-field strong{color:#f8fafc}body.ag-dark .ag-profile-note{background:#0f172a;border-color:#334155;color:#94a3b8}
@media(max-width:700px){.ag-profile-details{grid-template-columns:1fr}.ag-profile-hero{align-items:flex-start}}
</style>

<section class="ag-my-profile">
    <p class="ag-eyebrow">MY ACCOUNT</p>

    <div class="ag-profile-hero">
        <div class="ag-profile-hero-avatar"><?= esc($initial) ?></div>
        <div>
            <h1><?= esc($name) ?></h1>
            <p><?= $email !== '' ? esc($email) : 'Signed in through E-Factor' ?></p>
            <span class="ag-profile-role"><?= esc($realRole) ?></span>
        </div>
    </div>

    <div class="ag-profile-details">
        <div class="ag-profile-field">
            <span>Display Name</span>
            <strong><?= esc($name) ?></strong>
        </div>

        <div class="ag-profile-field">
            <span>Email</span>
            <strong><?= $email !== '' ? esc($email) : '—' ?></strong>
        </div>

        <div class="ag-profile-field">
            <span>API Guide Role</span>
            <strong><?= esc($realRole) ?></strong>
        </div>

        <div class="ag-profile-field">
            <span>Company</span>
            <strong><?= $company !== '' ? esc($company) : 'E-Factor' ?></strong>
        </div>

        <div class="ag-profile-field">
            <span>E-Factor User ID</span>
            <strong><?= $efactorUserId > 0 ? esc((string) $efactorUserId) : '—' ?></strong>
        </div>

        <div class="ag-profile-field">
            <span>API Guide Profile ID</span>
            <strong><?= $localUserId > 0 ? esc((string) $localUserId) : '—' ?></strong>
        </div>

        <div class="ag-profile-field">
            <span>Mobile</span>
            <strong><?= $mobile !== '' ? esc($mobile) : '—' ?></strong>
        </div>

        <div class="ag-profile-field">
            <span>Status</span>
            <strong><?= esc($status) ?></strong>
        </div>
    </div>

    <div class="ag-profile-note">
        This page displays only the currently logged-in E-Factor user. API Guide does not provide a user directory here and does not perform authentication itself.
        <?php if ($lastSeen !== ''): ?> Last synchronized: <?= esc($lastSeen) ?>.<?php endif; ?>
    </div>
</section>
