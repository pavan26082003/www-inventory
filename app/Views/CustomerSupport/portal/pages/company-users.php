<?php
$csPortalJson = isset($portalJsonEndpoint) ? (string) $portalJsonEndpoint : '';
$pageData = isset($companyUsersPage) && is_array($companyUsersPage) ? $companyUsersPage : array();
$users = isset($pageData['users']) && is_array($pageData['users']) ? $pageData['users'] : array();
$actorRole = isset($pageData['actor_role']) ? strtoupper((string) $pageData['actor_role']) : '';
$branches = isset($companyUserBranches) && is_array($companyUserBranches) ? $companyUserBranches : array();
$roleService = new \App\Services\CustomerSupport\CustomerPortalRoleService();
$scopeOptions = array('OWN' => 'Own tickets', 'BRANCH' => 'Branch access', 'COMPANY' => 'Company-wide access');
?>
<style>
.cu-table{width:100%;border-collapse:collapse}
.cu-table th,.cu-table td{padding:12px 10px;border-bottom:1px solid #e8ebf1;text-align:left;vertical-align:top}
.cu-table th{font-size:11px;text-transform:uppercase;letter-spacing:.08em;color:#8a94a6}
.cu-card{padding:18px}
.cu-actions{display:flex;flex-wrap:wrap;gap:8px;margin-top:10px}
.cu-actions form{display:inline-flex;flex-wrap:wrap;gap:8px;align-items:center}
.cu-actions select,.cu-actions input{padding:7px 9px;border:1px solid #dfe4ec;border-radius:8px;background:#fff}
.cu-muted{color:#6d778a;font-size:12px}
.cu-owner{padding:8px 10px;border-radius:8px;background:#f8fafc;color:#475569;font-size:12px}
.cu-status{display:inline-flex;padding:4px 8px;border-radius:999px;background:#eef2ff;color:#3157d5;font-weight:700;font-size:12px}
</style>
<div class="page-head">
    <div>
        <h1>Company Users</h1>
        <p>Manage portal access for users in your customer company. Ticket visibility scope is separate from administrative role.</p>
        <p class="cu-muted" style="margin-top:8px">Only users linked to this customer company appear here.</p>
    </div>
</div>
<div class="card cu-card">
    <div id="csPortalCompanyUsers">
    <?php if ($csPortalJson !== ''): ?>
        <p class="cu-muted">Loading company users...</p>
    <?php elseif (empty($users)): ?>
        <p class="cu-muted">No portal users are linked to this company yet.</p>
        <p class="cu-muted">Only users linked to this customer company appear here.</p>
    <?php else: ?>
        <table class="cu-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email / login</th>
                    <th>Effective role</th>
                    <th>Ticket access scope</th>
                    <th>Branch access</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $user): ?>
                <?php
                $effective = isset($user['effective_role']) ? strtoupper((string) $user['effective_role']) : 'CUSTOMER';
                $assigned = isset($user['assigned_role']) ? strtoupper((string) $user['assigned_role']) : 'CUSTOMER';
                $scope = isset($user['access_scope']) ? strtoupper((string) $user['access_scope']) : 'OWN';
                $isOwner = $effective === 'COMPANY_OWNER';
                $canManage = !$isOwner && (
                    ($actorRole === 'COMPANY_OWNER' && in_array($effective, array('CUSTOMER', 'COMPANY_ADMIN'), true))
                    || ($actorRole === 'COMPANY_ADMIN' && $effective === 'CUSTOMER')
                );
                $mappedIds = array();
                if (!empty($user['branch_access'])) {
                    foreach (explode(',', (string) $user['branch_access']) as $bid) {
                        $bid = (int) trim($bid);
                        if ($bid > 0) {
                            $mappedIds[$bid] = $bid;
                        }
                    }
                }
                ?>
                <tr>
                    <td><strong><?= esc($user['name']) ?></strong></td>
                    <td><?= esc($user['email'] !== '' ? $user['email'] : '—') ?></td>
                    <td><?= esc($roleService->roleLabel($effective)) ?></td>
                    <td><?= esc($roleService->scopeLabel($isOwner ? 'COMPANY' : $scope)) ?></td>
                    <td><?= esc(!empty($user['branch_access']) ? $user['branch_access'] : '—') ?></td>
                    <td><span class="cu-status"><?= esc($user['status']) ?></span></td>
                    <td>
                        <?php if ($isOwner): ?>
                            <div class="cu-owner">Company Owner is managed in E-Factor. Role and status cannot be changed here.</div>
                        <?php elseif ($canManage): ?>
                            <div class="cu-actions">
                                <form method="post" action="<?= esc(site_url('customer-support/portal/company-users/' . (int) $user['id'])) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="set_scope">
                                    <select name="access_scope" required>
                                        <?php foreach ($scopeOptions as $value => $label): ?>
                                            <option value="<?= esc($value, 'attr') ?>" <?= $scope === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button class="btn btn-light" type="submit">Save scope</button>
                                </form>
                                <form method="post" action="<?= esc(site_url('customer-support/portal/company-users/' . (int) $user['id'])) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="set_branches">
                                    <?php foreach ($branches as $branch): ?>
                                        <label style="display:inline-flex;align-items:center;gap:4px;font-size:12px;">
                                            <input type="checkbox" name="branches[]" value="<?= (int) $branch['id'] ?>" <?= isset($mappedIds[(int) $branch['id']]) ? 'checked' : '' ?>>
                                            <?= esc($branch['label']) ?>
                                        </label>
                                    <?php endforeach; ?>
                                    <button class="btn btn-light" type="submit">Save branches</button>
                                </form>
                                <?php if (strcasecmp((string) $user['status'], 'Active') === 0): ?>
                                    <form method="post" action="<?= esc(site_url('customer-support/portal/company-users/' . (int) $user['id'])) ?>" onsubmit="return window.confirm('Deactivate this portal user?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="deactivate">
                                        <button class="btn btn-danger" type="submit">Deactivate</button>
                                    </form>
                                <?php else: ?>
                                    <form method="post" action="<?= esc(site_url('customer-support/portal/company-users/' . (int) $user['id'])) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="activate">
                                        <button class="btn btn-light" type="submit">Activate</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($actorRole === 'COMPANY_OWNER' && $assigned === 'CUSTOMER'): ?>
                                    <form method="post" action="<?= esc(site_url('customer-support/portal/company-users/' . (int) $user['id'])) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="promote_admin">
                                        <button class="btn btn-primary" type="submit">Promote to Company Admin</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($actorRole === 'COMPANY_OWNER' && $effective === 'COMPANY_ADMIN'): ?>
                                    <form method="post" action="<?= esc(site_url('customer-support/portal/company-users/' . (int) $user['id'])) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="demote_admin">
                                        <button class="btn btn-light" type="submit">Demote to Customer</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <span class="cu-muted">No actions available</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    </div>
</div>
