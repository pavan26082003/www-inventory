<?php

$team = isset($team) && is_array($team) ? $team : array();
$members = isset($members) && is_array($members) ? $members : array();
$memberRoles = isset($memberRoles) && is_array($memberRoles) ? $memberRoles : array();
$memberStatuses = isset($memberStatuses) && is_array($memberStatuses) ? $memberStatuses : array();
$availableMemberUsers = isset($availableMemberUsers) && is_array($availableMemberUsers) ? $availableMemberUsers : array();
$skillOptions = isset($skillOptions) && is_array($skillOptions) ? $skillOptions : array();

$skillTypes = isset($skillOptions['types']) && is_array($skillOptions['types'])
    ? $skillOptions['types']
    : array('product' => 'Product', 'module' => 'Module', 'category' => 'Category', 'issue_type' => 'Issue Type');
$skillLevels = isset($skillOptions['levels']) && is_array($skillOptions['levels'])
    ? $skillOptions['levels']
    : array(1 => 'Foundation', 2 => 'Working', 3 => 'Proficient', 4 => 'Advanced', 5 => 'Expert');
$skillProducts = isset($skillOptions['products']) && is_array($skillOptions['products'])
    ? $skillOptions['products']
    : array();

$authorization = isset($authorization) && is_array($authorization) ? $authorization : array();
$authorizationPermissions = isset($authorization['permissions']) && is_array($authorization['permissions'])
    ? $authorization['permissions']
    : array('__all__' => true);
$authorizationAll = !empty($authorization['compatibility_mode']) || !empty($authorizationPermissions['__all__']);
$canUiPermission = function ($permissionKey) use ($authorizationAll, $authorizationPermissions) {
    return $authorizationAll || !empty($authorizationPermissions[$permissionKey]);
};
$canTeamMemberManage = $canUiPermission('team.member_manage');
$csTmJson = isset($csJsonEndpoint) ? (string) $csJsonEndpoint : '';

$teamId = isset($team['id']) ? $team['id'] : '';
$teamName = isset($team['name']) ? $team['name'] : 'Support Team';
$product = isset($team['product']) ? $team['product'] : '';

if ($csTmJson !== '') {
    $totalMembers = '…';
    $availableMembers = '…';
    $routingReady = '…';
    $atCapacity = '…';
    $totalOpenTickets = '…';
} else {
$totalMembers = count($members);
$availableMembers = 0;
$routingReady = 0;
$atCapacity = 0;
$totalOpenTickets = 0;

foreach ($members as $member) {
    if (($member['presence_status'] ?? $member['status'] ?? '') === 'Available') {
        $availableMembers++;
    }
    if (!empty($member['routing_ready'])) {
        $routingReady++;
    }
    if (!empty($member['capacity_full'])) {
        $atCapacity++;
    }
    $totalOpenTickets += isset($member['open_tickets']) ? (int) $member['open_tickets'] : 0;
}
}

$customerSupportSuccess = session()->getFlashdata('customer_support_success');
$customerSupportError = session()->getFlashdata('customer_support_error');
?>

<style>
.cs-routing-page{width:100%;color:#334155}.cs-routing-head{display:flex;justify-content:space-between;gap:20px;align-items:flex-start;margin-bottom:18px}.cs-routing-back{display:inline-flex;margin-bottom:8px;color:var(--cs-text-muted);font-size:12.5px;font-weight:700;text-decoration:none}.cs-routing-title{margin:0;color:var(--cs-text);font-size:26px;font-weight:750}.cs-routing-subtitle{margin:6px 0 0;color:var(--cs-text-muted);font-size:13px}.cs-routing-actions{display:flex;gap:8px}.cs-btn{height:36px;padding:0 13px;border:1px solid #d3dbe8;border-radius:10px;background:var(--cs-surface);color:#475569;font:600 12.5px inherit;cursor:pointer}.cs-btn:hover{background:#f8fafc}.cs-btn-primary{border-color:var(--cs-brand);background:var(--cs-brand);color:#fff}.cs-btn-primary:hover{background:var(--cs-brand-strong)}.cs-btn-danger{border-color:#fecaca;color:#b91c1c}.cs-notice{display:flex;gap:9px;align-items:center;margin-bottom:14px;padding:11px 13px;border-radius:12px;font-size:12.5px;font-weight:700}.cs-notice.success{background:#ecfdf5;border:1px solid #bbf7d0;color:#047857}.cs-notice.error{background:#fef2f2;border:1px solid #fecaca;color:#b91c1c}.cs-routing-summary{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px;margin-bottom:16px}.cs-stat{padding:14px;border:1px solid #e4e9f2;border-radius:12px;background:var(--cs-surface)}.cs-stat-label{color:#94a3b8;font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.04em}.cs-stat-value{margin-top:7px;color:var(--cs-text);font-size:22px;font-weight:750}.cs-card{overflow:hidden;border:1px solid #e4e9f2;border-radius:14px;background:var(--cs-surface)}.cs-card-head{display:flex;justify-content:space-between;align-items:center;padding:14px 16px;border-bottom:1px solid #eef1f7}.cs-card-title{margin:0;color:#1e293b;font-size:13.5px;font-weight:750}.cs-card-note{color:#94a3b8;font-size:12px}.cs-table-wrap{overflow-x:auto}.cs-table{width:100%;min-width:1180px;border-collapse:collapse}.cs-table th{height:42px;padding:0 12px;background:#f8fafc;border-bottom:1px solid #e4e9f2;color:#94a3b8;font-size:11px;font-weight:800;letter-spacing:.04em;text-align:left;text-transform:uppercase}.cs-table td{padding:13px 12px;border-bottom:1px solid #f1f5f9;font-size:12.5px;vertical-align:middle}.cs-table tr:last-child td{border-bottom:0}.cs-person{display:flex;align-items:center;gap:10px}.cs-avatar{width:34px;height:34px;display:flex;align-items:center;justify-content:center;flex:0 0 auto;border-radius:50%;background:var(--cs-brand-soft);color:var(--cs-brand);font-size:12px;font-weight:800}.cs-person-name{color:var(--cs-text);font-weight:750}.cs-person-meta{margin-top:3px;color:#94a3b8;font-size:11px}.cs-primary{display:inline-flex;margin-top:5px;padding:3px 6px;border-radius:999px;background:var(--cs-brand-soft);color:var(--cs-brand);font-size:10.5px;font-weight:800;text-transform:uppercase}.cs-role{display:inline-flex;padding:4px 8px;border-radius:999px;background:#f1f5f9;color:#475569;font-size:11px;font-weight:750}.cs-presence{display:inline-flex;align-items:center;gap:5px;padding:4px 8px;border-radius:999px;font-size:11px;font-weight:800}.cs-presence:before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}.cs-presence.available{background:#ecfdf5;color:#047857}.cs-presence.busy{background:#fff7ed;color:#c2410c}.cs-presence.away{background:#fffbeb;color:#b45309}.cs-presence.offline{background:#f1f5f9;color:var(--cs-text-muted)}.cs-skills{display:flex;flex-wrap:wrap;gap:4px;max-width:280px}.cs-skill{display:inline-flex;gap:4px;align-items:center;padding:4px 7px;border:1px solid #dfe5ee;border-radius:999px;background:var(--cs-surface);color:#475569;font-size:11px;font-weight:700}.cs-skill strong{color:var(--cs-brand);font-size:10.5px}.cs-muted{color:#94a3b8;font-size:12px}.cs-capacity{min-width:130px}.cs-capacity-row{display:flex;justify-content:space-between;gap:8px;margin-bottom:5px;color:#475569;font-size:11px;font-weight:700}.cs-capacity-track{height:6px;overflow:hidden;border-radius:999px;background:#eef1f7}.cs-capacity-fill{height:100%;border-radius:999px;background:var(--cs-brand)}.cs-capacity-fill.full{background:#dc2626}.cs-ready{display:inline-flex;padding:4px 8px;border-radius:999px;font-size:11px;font-weight:800}.cs-ready.yes{background:#ecfdf5;color:#047857}.cs-ready.no{background:#fef2f2;color:#b91c1c}.cs-ready-reason{margin-top:4px;color:#94a3b8;font-size:11px;max-width:150px}.cs-row-actions{display:flex;gap:5px}.cs-action{height:28px;padding:0 8px;border:1px solid #d3dbe8;border-radius:8px;background:var(--cs-surface);color:var(--cs-text-muted);font:600 11px inherit;cursor:pointer}.cs-action:hover{background:#f8fafc}.cs-action-danger:hover{border-color:#fecaca;background:#fef2f2;color:#b91c1c}.cs-empty{padding:54px 20px;text-align:center}.cs-empty strong{display:block;color:#334155;font-size:14px}.cs-empty span{display:block;margin-top:5px;color:#94a3b8;font-size:12.5px}.cs-modal-bg{position:fixed;inset:0;z-index:9999;display:none;align-items:center;justify-content:center;padding:18px;background:rgba(15,23,42,.46)}.cs-modal-bg.open{display:flex}.cs-modal{width:min(720px,100%);max-height:calc(100vh - 36px);overflow:auto;border:1px solid #e4e9f2;border-radius:16px;background:var(--cs-surface);box-shadow:0 24px 70px rgba(15,23,42,.24)}.cs-modal.small{width:min(480px,100%)}.cs-modal-head{display:flex;justify-content:space-between;gap:14px;padding:17px 20px;border-bottom:1px solid #eef1f7}.cs-modal-head h3{margin:0;color:var(--cs-text);font-size:16px}.cs-modal-head p{margin:5px 0 0;color:#94a3b8;font-size:12px;line-height:1.45}.cs-close{width:30px;height:30px;border:1px solid #dfe5ee;border-radius:10px;background:var(--cs-surface);color:var(--cs-text-muted);font-size:19px;cursor:pointer}.cs-modal-body{padding:20px}.cs-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.cs-field{margin-bottom:14px}.cs-field label{display:block;margin-bottom:6px;color:#334155;font-size:12px;font-weight:800}.cs-control{width:100%;height:40px;padding:0 10px;border:1px solid #d3dbe8;border-radius:10px;background:var(--cs-surface);color:#334155;font:500 12.5px inherit;outline:0}.cs-control:focus{border-color:var(--cs-brand-soft-2);box-shadow:0 0 0 3px var(--cs-brand-ring)}.cs-field small{display:block;margin-top:5px;color:#94a3b8;font-size:11px;line-height:1.45}.cs-check{display:flex;gap:10px;align-items:flex-start;padding:11px;border:1px solid #e4e9f2;border-radius:12px;background:#f8fafc;cursor:pointer}.cs-check input{margin:2px 0 0;width:14px;height:14px;accent-color:var(--cs-brand)}.cs-check strong{display:block;color:#334155;font-size:12px}.cs-check span{display:block;margin-top:3px;color:#94a3b8;font-size:11px;line-height:1.4}.cs-section{margin-top:8px;padding-top:16px;border-top:1px solid #eef1f7}.cs-section-head{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:10px}.cs-section-title{color:#1e293b;font-size:12.5px;font-weight:800}.cs-skill-editor{display:flex;flex-direction:column;gap:8px}.cs-skill-row{display:grid;grid-template-columns:135px minmax(160px,1fr) 120px 72px 32px;gap:7px;align-items:center}.cs-skill-row .cs-control{height:36px;font-size:12px}.cs-skill-primary{display:flex;align-items:center;justify-content:center}.cs-skill-primary input{accent-color:var(--cs-brand)}.cs-icon-btn{width:32px;height:32px;border:1px solid #fecaca;border-radius:10px;background:var(--cs-surface);color:#b91c1c;cursor:pointer}.cs-modal-foot{display:flex;justify-content:flex-end;gap:8px;padding:14px 20px;border-top:1px solid #eef1f7}.cs-remove-copy{color:#475569;font-size:13px;line-height:1.65}.cs-remove-copy strong{color:var(--cs-text)}.cs-schema-note{margin-bottom:14px;padding:10px 12px;border:1px solid var(--cs-brand-soft-2);border-radius:12px;background:var(--cs-brand-soft);color:var(--cs-brand-strong);font-size:12px;line-height:1.5}@media(max-width:1000px){.cs-routing-summary{grid-template-columns:repeat(2,1fr)}}@media(max-width:680px){.cs-routing-head{flex-direction:column}.cs-routing-summary{grid-template-columns:1fr}.cs-grid{grid-template-columns:1fr}.cs-skill-row{grid-template-columns:1fr}.cs-routing-actions{width:100%}.cs-btn{flex:1}}
</style>

<div class="cs-routing-page">
    <?php if (!empty($customerSupportSuccess)): ?><div class="cs-notice success"><svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="8.6"/><path d="m8.2 12.4 2.6 2.6 5-5.5"/></svg> <span><?= esc($customerSupportSuccess) ?></span></div><?php endif; ?>
    <?php if (!empty($customerSupportError)): ?><div class="cs-notice error"><svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="8.6"/><path d="M12 8.2v4.6M12 15.9h.01"/></svg> <span><?= esc($customerSupportError) ?></span></div><?php endif; ?>

    <div class="cs-routing-head">
        <div>
            <a class="cs-routing-back" id="csTmBack" href="<?= $csTmJson !== '' ? esc(site_url('customer-support/teams')) : site_url('customer-support/teams/' . rawurlencode((string) $teamId)) ?>"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"/><path d="m11 6-6 6 6 6"/></svg> Back to Team</a>
            <h1 class="cs-routing-title" id="csTmTitle"><?= $csTmJson !== '' ? '…' : esc($teamName) . ' Routing Readiness' ?></h1>
            <p class="cs-routing-subtitle" id="csTmSubtitle"><?= $csTmJson !== '' ? '…' : esc($product) . ' · Presence, workload capacity and expertise-based routing for the central E-Factor support team.' ?></p>
        </div>
        <div class="cs-routing-actions">
            <button type="button" class="cs-btn" onclick="window.location.reload()">Refresh</button>
            <?php if ($canTeamMemberManage): ?><button type="button" class="cs-btn cs-btn-primary" onclick="openAddMember()">+ Add Member</button><?php endif; ?>
        </div>
    </div>

    <div class="cs-routing-summary">
        <div class="cs-stat"><div class="cs-stat-label">Total Members</div><div class="cs-stat-value" id="csTmTotal"><?= $totalMembers ?></div></div>
        <div class="cs-stat"><div class="cs-stat-label">Routing Ready</div><div class="cs-stat-value" id="csTmReady"><?= $routingReady ?></div></div>
        <div class="cs-stat"><div class="cs-stat-label">Available</div><div class="cs-stat-value" id="csTmAvailable"><?= $availableMembers ?></div></div>
        <div class="cs-stat"><div class="cs-stat-label">At Capacity</div><div class="cs-stat-value" id="csTmCapacity"><?= $atCapacity ?></div></div>
        <div class="cs-stat"><div class="cs-stat-label">Open Workload</div><div class="cs-stat-value" id="csTmOpen"><?= $totalOpenTickets ?></div></div>
    </div>

    <section class="cs-card">
        <div class="cs-card-head"><h2 class="cs-card-title">Team Members</h2><span class="cs-card-note">Auto routing requires Available + eligible + remaining capacity. Busy stays manual-only.</span></div>
        <div id="csTmTable">
        <?php if ($csTmJson !== ''): ?>
            <div class="cs-empty"><strong>Loading team members…</strong></div>
        <?php elseif (!empty($members)): ?>
            <div class="cs-table-wrap"><table class="cs-table">
                <thead><tr><th>Member</th><th>Team Function</th><th>Presence</th><th>Skills / Expertise</th><th>Capacity</th><th>Routing</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($members as $member):
                    $memberId = $member['id'] ?? '';
                    $memberName = $member['name'] ?? 'Unknown';
                    $presence = $member['presence_status'] ?? ($member['status'] ?? 'Offline');
                    $presenceClass = strtolower($presence);
                    $skills = isset($member['skills']) && is_array($member['skills']) ? $member['skills'] : array();
                    $open = isset($member['open_tickets']) ? (int) $member['open_tickets'] : 0;
                    $max = isset($member['max_active_tickets']) ? (int) $member['max_active_tickets'] : 10;
                    $percent = isset($member['capacity_percent']) ? (int) $member['capacity_percent'] : 0;
                    $full = !empty($member['capacity_full']);
                    $ready = !empty($member['routing_ready']);
                    $initials = '';
                    foreach (explode(' ', trim($memberName)) as $part) { if ($part !== '') { $initials .= strtoupper(substr($part, 0, 1)); } }
                    $initials = substr($initials !== '' ? $initials : 'U', 0, 2);
                ?>
                    <tr>
                        <td><div class="cs-person"><div class="cs-avatar"><?= esc($initials) ?></div><div><div class="cs-person-name"><?= esc($memberName) ?></div><div class="cs-person-meta"><?= esc($member['email'] ?? ($member['factor_user_id'] ?? '')) ?></div><?php if (!empty($member['is_primary_team'])): ?><span class="cs-primary">Primary Team</span><?php endif; ?></div></div></td>
                        <td><span class="cs-role"><?= esc($member['role'] ?? 'Support Agent') ?></span><div class="cs-person-meta"><?= esc($member['designation'] ?? ($member['department'] ?? '')) ?></div></td>
                        <td><span class="cs-presence <?= esc($presenceClass, 'attr') ?>"><?= esc($presence) ?></span></td>
                        <td>
                            <?php if (!empty($skills)): ?><div class="cs-skills"><?php foreach (array_slice($skills, 0, 3) as $skill): ?><span class="cs-skill"><?= esc($skill['label'] ?? '') ?><strong>L<?= (int) ($skill['level'] ?? 1) ?></strong></span><?php endforeach; ?><?php if (count($skills) > 3): ?><span class="cs-skill">+<?= count($skills)-3 ?></span><?php endif; ?></div><?php else: ?><span class="cs-muted"><?= esc($member['expertise'] ?? 'No structured skills') ?></span><?php endif; ?>
                        </td>
                        <td><div class="cs-capacity"><div class="cs-capacity-row"><span><?= $open ?> open</span><span><?= $max === 0 ? 'Unlimited' : $open . ' / ' . $max ?></span></div><?php if ($max > 0): ?><div class="cs-capacity-track"><div class="cs-capacity-fill <?= $full ? 'full' : '' ?>" style="width:<?= max(0,min(100,$percent)) ?>%"></div></div><?php else: ?><div class="cs-muted">No hard capacity limit</div><?php endif; ?></div></td>
                        <td><span class="cs-ready <?= $ready ? 'yes' : 'no' ?>"><?= $ready ? 'Routing Ready' : 'Blocked' ?></span><?php if (!$ready): ?><div class="cs-ready-reason"><?= esc($member['routing_block_reason'] ?? 'Not routable') ?></div><?php endif; ?><div class="cs-person-meta"><?= !empty($member['eligible_for_assignment']) ? 'Assignment enabled' : 'Assignment disabled' ?></div></td>
                        <td><?php if ($canTeamMemberManage): ?><div class="cs-row-actions"><button type="button" class="cs-action" onclick="openEditMember(<?= (int) $memberId ?>)">Edit</button><button type="button" class="cs-action cs-action-danger" onclick="openRemoveMember(<?= (int) $memberId ?>)">Remove</button></div><?php else: ?><span class="cs-muted">View only</span><?php endif; ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php else: ?><div class="cs-empty"><strong>No support members yet</strong><span>Add a real E-Factor employee to begin routing tickets to this team.</span></div><?php endif; ?>
        </div>
    </section>
</div>

<?php if ($canTeamMemberManage): ?>
<div id="addMemberModal" class="cs-modal-bg" onclick="modalBackdrop(event,'addMemberModal')"><div class="cs-modal">
    <form method="post" id="csAddMemberForm" action="<?= $csTmJson === '' ? site_url('customer-support/teams/' . rawurlencode((string) $teamId) . '/members/add') : '' ?>">
        <?= csrf_field() ?>
        <div class="cs-modal-head"><div><h3>Add Team Member</h3><p>Add an active E-Factor employee and define the initial routing profile.</p></div><button type="button" class="cs-close" onclick="closeModal('addMemberModal')">×</button></div>
        <div class="cs-modal-body">
            <div class="cs-grid">
                <div class="cs-field"><label>Employee</label><select class="cs-control" id="csAddEmployee" name="user_id" required><option value="">Select employee</option><?php if ($csTmJson === ''): foreach ($availableMemberUsers as $user): ?><option value="<?= esc($user['id'] ?? '', 'attr') ?>"><?= esc($user['name'] ?? 'Unknown') ?><?= !empty($user['designation']) ? ' · ' . esc($user['designation']) : '' ?></option><?php endforeach; endif; ?></select></div>
                <input type="hidden" id="csAddRole" name="role" value="Support Agent">
                <div class="cs-field"><label>Presence</label><select class="cs-control" id="csAddStatus" name="status"><?php if ($csTmJson === ''): foreach ($memberStatuses as $status): ?><option value="<?= esc($status, 'attr') ?>"><?= esc($status) ?></option><?php endforeach; endif; ?></select></div>
                <div class="cs-field"><label>Max Active Tickets</label><input class="cs-control" type="number" min="0" max="500" name="max_active_tickets" value="10"><small>0 means unlimited. Capacity is calculated from live open workload.</small></div>
            </div>
            <div class="cs-grid">
                <label class="cs-check"><input type="checkbox" name="eligible_for_assignment" value="1" checked><span><strong>Eligible for assignment</strong><span>Allows manual routing and, when ready, automatic routing.</span></span></label>
                <label class="cs-check"><input type="checkbox" name="is_primary_team" value="1"><span><strong>Primary team</strong><span>Marks this as the employee's primary support team. Only one primary team is retained.</span></span></label>
            </div>
        </div>
        <div class="cs-modal-foot"><button type="button" class="cs-btn" onclick="closeModal('addMemberModal')">Cancel</button><button type="submit" class="cs-btn cs-btn-primary">Add Member</button></div>
    </form>
</div></div>

<div id="editMemberModal" class="cs-modal-bg" onclick="modalBackdrop(event,'editMemberModal')"><div class="cs-modal">
    <form id="editMemberForm" method="post" action="" onsubmit="return prepareSkillSubmit()">
        <?= csrf_field() ?><input type="hidden" id="editSkillsJson" name="skills_json" value="[]">
        <div class="cs-modal-head"><div><h3 id="editMemberTitle">Edit Routing Profile</h3><p>Presence and capacity affect assignment immediately. Skills drive Expertise Based routing.</p></div><button type="button" class="cs-close" onclick="closeModal('editMemberModal')">×</button></div>
        <div class="cs-modal-body">
            <div class="cs-schema-note">Routing Ready = active employee + assignment eligible + Available + below capacity. Busy is manual-only. Away and Offline cannot receive assignments.</div>
            <div class="cs-grid">
                <div class="cs-field"><label>Team Function</label><select class="cs-control" id="editRole" name="role"><?php foreach ($memberRoles as $role): ?><option value="<?= esc($role, 'attr') ?>"><?= esc($role) ?></option><?php endforeach; ?></select></div>
                <div class="cs-field"><label>Presence</label><select class="cs-control" id="editStatus" name="status"><?php foreach ($memberStatuses as $status): ?><option value="<?= esc($status, 'attr') ?>"><?= esc($status) ?></option><?php endforeach; ?></select></div>
                <div class="cs-field"><label>Max Active Tickets</label><input class="cs-control" id="editCapacity" type="number" min="0" max="500" name="max_active_tickets"><small>Use 0 for unlimited.</small></div>
                <div class="cs-field"><label>Current Workload</label><input class="cs-control" id="editWorkload" type="text" readonly></div>
            </div>
            <div class="cs-grid">
                <label class="cs-check"><input id="editEligible" type="checkbox" name="eligible_for_assignment" value="1"><span><strong>Eligible for assignment</strong><span>Per-team routing eligibility.</span></span></label>
                <label class="cs-check"><input id="editPrimary" type="checkbox" name="is_primary_team" value="1"><span><strong>Primary team</strong><span>Setting this clears the primary flag on the employee's other support teams.</span></span></label>
            </div>

            <div class="cs-section">
                <div class="cs-section-head"><div><div class="cs-section-title">Skills & Expertise</div><div class="cs-muted">Product skills match Product. Category matches ticket category. Module matches existing ticket subcategory taxonomy.</div></div><button type="button" class="cs-btn" onclick="addSkillRow()">+ Add Skill</button></div>
                <div id="skillEditor" class="cs-skill-editor"></div>
                <div id="skillEditorEmpty" class="cs-muted">No structured skills configured. Expertise routing will fall back to Least Open.</div>
            </div>
        </div>
        <div class="cs-modal-foot"><button type="button" class="cs-btn" onclick="closeModal('editMemberModal')">Cancel</button><button type="submit" class="cs-btn cs-btn-primary">Save Routing Profile</button></div>
    </form>
</div></div>

<div id="removeMemberModal" class="cs-modal-bg" onclick="modalBackdrop(event,'removeMemberModal')"><div class="cs-modal small">
    <form id="removeMemberForm" method="post" action=""><?= csrf_field() ?><div class="cs-modal-head"><div><h3>Remove Team Member</h3><p>Members with active assigned tickets remain protected by Build 10D.</p></div><button type="button" class="cs-close" onclick="closeModal('removeMemberModal')">×</button></div><div class="cs-modal-body"><div class="cs-remove-copy">Remove <strong id="removeMemberName">this member</strong> from <?= esc($teamName) ?>? Their ticket history is retained.</div></div><div class="cs-modal-foot"><button type="button" class="cs-btn" onclick="closeModal('removeMemberModal')">Cancel</button><button type="submit" class="cs-btn cs-btn-danger">Remove Member</button></div></form>
</div></div>
<?php endif; ?>

<script>
var csMembers = <?= $csTmJson !== '' ? '[]' : json_encode($members, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT) ?>;
var csSkillProducts = <?= json_encode($skillProducts, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT) ?>;
var csSkillTypes = <?= json_encode($skillTypes, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT) ?>;
var csSkillLevels = <?= json_encode($skillLevels, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT) ?>;
var csTeamId = <?= json_encode((string) $teamId) ?>;
var csBaseUrl = <?= json_encode(rtrim(site_url('customer-support/teams/' . rawurlencode((string) $teamId) . '/members'), '/')) ?>;

function openModal(id){var el=document.getElementById(id);if(el){el.classList.add('open');}}
function closeModal(id){var el=document.getElementById(id);if(el){el.classList.remove('open');}}
function modalBackdrop(event,id){if(event.target&&event.target.id===id){closeModal(id);}}
function openAddMember(){openModal('addMemberModal');}
function findMember(id){id=String(id);for(var i=0;i<csMembers.length;i++){if(String(csMembers[i].id)===id){return csMembers[i];}}return null;}
function openEditMember(id){
    var member=findMember(id);if(!member){return;}
    document.getElementById('editMemberForm').action=csBaseUrl+'/'+encodeURIComponent(String(id))+'/update';
    document.getElementById('editMemberTitle').textContent='Edit '+(member.name||'Routing Profile');
    document.getElementById('editRole').value=member.role||'Support Agent';
    document.getElementById('editStatus').value=member.presence_status||member.status||'Offline';
    document.getElementById('editCapacity').value=member.max_active_tickets==null?10:member.max_active_tickets;
    document.getElementById('editEligible').checked=!!member.eligible_for_assignment;
    document.getElementById('editPrimary').checked=!!member.is_primary_team;
    var max=parseInt(member.max_active_tickets||0,10);var open=parseInt(member.open_tickets||0,10);
    document.getElementById('editWorkload').value=max===0?(open+' open · unlimited capacity'):(open+' / '+max+' open');
    renderSkills(Array.isArray(member.skills)?member.skills:[]);
    openModal('editMemberModal');
}
function openRemoveMember(id){var member=findMember(id);if(!member){return;}document.getElementById('removeMemberForm').action=csBaseUrl+'/'+encodeURIComponent(String(id))+'/remove';document.getElementById('removeMemberName').textContent=member.name||'this member';openModal('removeMemberModal');}

function productOptions(selected){var html='<option value="">Select product</option>';csSkillProducts.forEach(function(p){var id=String(p.id||'');var label=p.product_name||p.product_code||('Product '+id);html+='<option value="'+escapeHtml(id)+'"'+(String(selected||'')===id?' selected':'')+'>'+escapeHtml(label)+'</option>';});return html;}
function genericOptions(map,selected){var html='';Object.keys(map).forEach(function(k){html+='<option value="'+escapeHtml(k)+'"'+(String(selected||'')===String(k)?' selected':'')+'>'+escapeHtml(map[k])+'</option>';});return html;}
function levelOptions(selected){var html='';Object.keys(csSkillLevels).forEach(function(k){html+='<option value="'+escapeHtml(k)+'"'+(String(selected||3)===String(k)?' selected':'')+'>L'+escapeHtml(k)+' · '+escapeHtml(csSkillLevels[k])+'</option>';});return html;}
function renderSkills(skills){var editor=document.getElementById('skillEditor');editor.innerHTML='';(skills||[]).forEach(function(skill){addSkillRow(skill);});updateSkillEmpty();}
function addSkillRow(skill){skill=skill||{type:'product',level:3,primary:false};var editor=document.getElementById('skillEditor');var row=document.createElement('div');row.className='cs-skill-row';row.innerHTML='<select class="cs-control skill-type" onchange="updateSkillValueControl(this)">'+genericOptions(csSkillTypes,skill.type||'product')+'</select><div class="skill-value-wrap"></div><select class="cs-control skill-level">'+levelOptions(skill.level||3)+'</select><label class="cs-skill-primary" title="Primary skill"><input class="skill-primary" type="checkbox" '+(skill.primary?'checked':'')+'> Primary</label><button type="button" class="cs-icon-btn" onclick="removeSkillRow(this)">×</button>';editor.appendChild(row);updateSkillValueControl(row.querySelector('.skill-type'),skill);updateSkillEmpty();}
function updateSkillValueControl(select,skill){var row=select.closest('.cs-skill-row');var wrap=row.querySelector('.skill-value-wrap');var type=select.value;skill=skill||{};if(type==='product'){wrap.innerHTML='<select class="cs-control skill-product">'+productOptions(skill.product_id||'')+'</select>';}else{wrap.innerHTML='<input class="cs-control skill-text" type="text" maxlength="120" placeholder="'+(type==='module'?'Module name':type==='category'?'Category name':'Issue type')+'" value="'+escapeHtml(skill.label||skill.value||'')+'">';}}
function removeSkillRow(btn){var row=btn.closest('.cs-skill-row');if(row){row.remove();}updateSkillEmpty();}
function updateSkillEmpty(){var empty=document.getElementById('skillEditorEmpty');var editor=document.getElementById('skillEditor');if(empty&&editor){empty.style.display=editor.children.length?'none':'block';}}
function collectSkills(){var rows=document.querySelectorAll('#skillEditor .cs-skill-row');var skills=[];rows.forEach(function(row){var type=row.querySelector('.skill-type').value;var level=parseInt(row.querySelector('.skill-level').value||'3',10);var primary=row.querySelector('.skill-primary').checked;if(type==='product'){var productId=parseInt((row.querySelector('.skill-product')||{}).value||'0',10);if(productId>0){skills.push({type:type,product_id:productId,level:level,primary:primary});}}else{var input=row.querySelector('.skill-text');var value=input?String(input.value||'').trim():'';if(value){skills.push({type:type,value:value,level:level,primary:primary});}}});return skills;}
function prepareSkillSubmit(){document.getElementById('editSkillsJson').value=JSON.stringify(collectSkills());return true;}
function escapeHtml(value){return String(value==null?'':value).replace(/[&<>'"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[c];});}
document.addEventListener('keydown',function(e){if(e.key==='Escape'){closeModal('addMemberModal');closeModal('editMemberModal');closeModal('removeMemberModal');}});
<?php if ($csTmJson !== ''): ?>
(function () {
    var canManage = <?= $canTeamMemberManage ? 'true' : 'false' ?>;
    var teamBase = <?= json_encode(site_url('customer-support/teams')) ?>;
    function text(value) {
        var node = document.createElement('span');
        node.textContent = value == null ? '' : String(value);
        return node.innerHTML;
    }
    function initials(name) {
        var out = '';
        String(name || '').split(' ').forEach(function (part) { if (part) out += part.charAt(0).toUpperCase(); });
        return (out || 'U').slice(0, 2);
    }
    function options(select, values, labeler) {
        if (!select) return;
        var html = select.id === 'csAddEmployee' ? '<option value="">Select employee</option>' : '';
        values.forEach(function (value) { html += labeler(value); });
        select.innerHTML = html;
    }
    function fail(err) {
        var message = (err && err.message) ? String(err.message) : 'Refresh and Add Member remain available.';
        window.__csTeamMembersLastError = message;
        if (window.console && console.warn) console.warn('Customer Support team members load failed:', err);
        ['csTmTotal', 'csTmReady', 'csTmAvailable', 'csTmCapacity', 'csTmOpen'].forEach(function (id) {
            var node = document.getElementById(id);
            if (node) node.textContent = 'Unavailable';
        });
        var table = document.getElementById('csTmTable');
        if (table) table.innerHTML = '<div class="cs-empty"><strong>Team members could not be loaded.</strong><span>' + text(message) + '</span></div>';
    }
    function asArray(value) {
        if (Array.isArray(value)) return value;
        if (value && Array.isArray(value.members)) return value.members;
        if (value && typeof value === 'object') {
            var keys = Object.keys(value);
            if (keys.length && keys.every(function (key) { return /^\d+$/.test(key); })) {
                return keys.sort(function (a, b) { return parseInt(a, 10) - parseInt(b, 10); }).map(function (key) { return value[key]; });
            }
        }
        return [];
    }
    function sameOriginUrl(url) {
        if (!url) return '';
        try {
            var value = String(url);
            if (value.charAt(0) === '/' || value.indexOf('://') === -1) return value;
            var parsed = document.createElement('a');
            parsed.href = value;
            var path = parsed.pathname || '';
            var search = parsed.search || '';
            var here = window.location.pathname || '';
            if (here.indexOf('/index.php/') !== -1 && path.indexOf('/index.php/') === -1 && path.indexOf('/customer-support/') === 0) {
                path = '/index.php' + path;
            }
            return path + search;
        } catch (err) {
            return String(url || '');
        }
    }
    teamBase = sameOriginUrl(teamBase);
    fetch(sameOriginUrl(<?= json_encode($csTmJson) ?>), { credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (response) {
            return response.text().then(function (raw) {
                var payload = null;
                try { payload = raw ? JSON.parse(raw) : null; }
                catch (parseErr) { throw new Error('Team members response was not JSON (' + response.status + ').'); }
                if (!response.ok) {
                    throw new Error((payload && payload.message) ? String(payload.message) : ('Team members request failed (' + response.status + ').'));
                }
                return payload;
            });
        })
        .then(function (payload) {
            var ok = !!(payload && (payload.success === true || payload.success === 1 || payload.success === 'true'));
            if (!ok || !payload.data || !payload.data.team) {
                throw new Error((payload && payload.message) ? String(payload.message) : 'Team members payload missing data.team.');
            }
            var data = payload.data;
            var team = data.team;
            csTeamId = String(team.id || '');
            csBaseUrl = teamBase + '/' + encodeURIComponent(csTeamId) + '/members';
            csMembers = asArray(data.members);
            var skills = data.skillOptions || {};
            csSkillProducts = asArray(skills.products);
            csSkillTypes = asArray(skills.types).length ? asArray(skills.types) : csSkillTypes;
            csSkillLevels = asArray(skills.levels).length ? asArray(skills.levels) : csSkillLevels;
            var back = document.getElementById('csTmBack');
            if (back) back.setAttribute('href', teamBase + '/' + encodeURIComponent(csTeamId));
            var title = document.getElementById('csTmTitle');
            if (title) title.textContent = (team.name || 'Support Team') + ' Routing Readiness';
            var subtitle = document.getElementById('csTmSubtitle');
            if (subtitle) subtitle.textContent = (team.product || 'General') + ' / Presence, workload capacity and expertise-based routing for the central E-Factor support team.';
            var addForm = document.getElementById('csAddMemberForm');
            if (addForm) addForm.action = csBaseUrl + '/add';
            options(document.getElementById('csAddEmployee'), asArray(data.availableMemberUsers), function (user) {
                return '<option value="' + text(user.id || '') + '">' + text(user.name || 'Unknown') + (user.designation ? ' / ' + text(user.designation) : '') + '</option>';
            });
            var addRole = document.getElementById('csAddRole');
            if (addRole && addRole.tagName === 'SELECT') {
                options(addRole, asArray(data.memberRoles), function (role) {
                    return '<option value="' + text(role) + '">' + text(role) + '</option>';
                });
            } else if (addRole && (!addRole.value || String(addRole.value).trim() === '')) {
                addRole.value = 'Support Agent';
            }
            options(document.getElementById('csAddStatus'), asArray(data.memberStatuses), function (status) {
                return '<option value="' + text(status) + '">' + text(status) + '</option>';
            });
            options(document.getElementById('editRole'), asArray(data.memberRoles), function (role) {
                return '<option value="' + text(role) + '">' + text(role) + '</option>';
            });
            options(document.getElementById('editStatus'), asArray(data.memberStatuses), function (status) {
                return '<option value="' + text(status) + '">' + text(status) + '</option>';
            });
            var ready = 0, available = 0, capacity = 0, openTotal = 0;
            var rows = csMembers.map(function (member) {
                if (!member || typeof member !== 'object') return '';
                var presence = member.presence_status || member.status || 'Offline';
                if (presence === 'Available') available++;
                if (member.routing_ready) ready++;
                if (member.capacity_full) capacity++;
                var open = parseInt(member.open_tickets, 10) || 0;
                openTotal += open;
                var max = member.max_active_tickets == null ? 10 : parseInt(member.max_active_tickets, 10);
                var percent = parseInt(member.capacity_percent, 10) || 0;
                var memberSkills = Array.isArray(member.skills) ? member.skills : [];
                var skillHtml = memberSkills.length ? '<div class="cs-skills">' + memberSkills.slice(0, 3).map(function (skill) {
                    return '<span class="cs-skill">' + text(skill.label || '') + '<strong>L' + (parseInt(skill.level, 10) || 1) + '</strong></span>';
                }).join('') + (memberSkills.length > 3 ? '<span class="cs-skill">+' + (memberSkills.length - 3) + '</span>' : '') + '</div>' : '<span class="cs-muted">' + text(member.expertise || 'No structured skills') + '</span>';
                var actions = canManage ? '<div class="cs-row-actions"><button type="button" class="cs-action" onclick="openEditMember(' + (parseInt(member.id, 10) || 0) + ')">Edit</button><button type="button" class="cs-action cs-action-danger" onclick="openRemoveMember(' + (parseInt(member.id, 10) || 0) + ')">Remove</button></div>' : '<span class="cs-muted">View only</span>';
                return '<tr><td><div class="cs-person"><div class="cs-avatar">' + text(initials(member.name)) + '</div><div><div class="cs-person-name">' + text(member.name || 'Unknown') + '</div><div class="cs-person-meta">' + text(member.email || member.factor_user_id || '') + '</div>' + (member.is_primary_team ? '<span class="cs-primary">Primary Team</span>' : '') + '</div></div></td><td><span class="cs-role">' + text(member.role || 'Support Agent') + '</span><div class="cs-person-meta">' + text(member.designation || member.department || '') + '</div></td><td><span class="cs-presence ' + text(String(presence).toLowerCase()) + '">' + text(presence) + '</span></td><td>' + skillHtml + '</td><td><div class="cs-capacity"><div class="cs-capacity-row"><span>' + open + ' open</span><span>' + (max === 0 ? 'Unlimited' : open + ' / ' + max) + '</span></div>' + (max > 0 ? '<div class="cs-capacity-track"><div class="cs-capacity-fill ' + (member.capacity_full ? 'full' : '') + '" style="width:' + Math.max(0, Math.min(100, percent)) + '%"></div></div>' : '<div class="cs-muted">No hard capacity limit</div>') + '</div></td><td><span class="cs-ready ' + (member.routing_ready ? 'yes' : 'no') + '">' + (member.routing_ready ? 'Routing Ready' : 'Blocked') + '</span>' + (!member.routing_ready ? '<div class="cs-ready-reason">' + text(member.routing_block_reason || 'Not routable') + '</div>' : '') + '<div class="cs-person-meta">' + (member.eligible_for_assignment ? 'Assignment enabled' : 'Assignment disabled') + '</div></td><td>' + actions + '</td></tr>';
            }).join('');
            document.getElementById('csTmTotal').textContent = String(csMembers.length);
            document.getElementById('csTmReady').textContent = String(ready);
            document.getElementById('csTmAvailable').textContent = String(available);
            document.getElementById('csTmCapacity').textContent = String(capacity);
            document.getElementById('csTmOpen').textContent = String(openTotal);
            document.getElementById('csTmTable').innerHTML = csMembers.length
                ? '<div class="cs-table-wrap"><table class="cs-table"><thead><tr><th>Member</th><th>Team Function</th><th>Presence</th><th>Skills / Expertise</th><th>Capacity</th><th>Routing</th><th>Actions</th></tr></thead><tbody>' + rows + '</tbody></table></div>'
                : '<div class="cs-empty"><strong>No support members yet</strong><span>Add a real E-Factor employee to begin routing tickets to this team.</span></div>';
        })
        .catch(fail);
})();
<?php endif; ?>
</script>
