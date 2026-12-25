<?php

namespace App\Services\Sales;

use App\Services\Factor\FactorModuleKeys;
use App\Services\Factor\FactorEfactorIdentityApiService;
use App\Services\Factor\FactorInvitationMailService;
use Config\Sales_Database;

/**
 * Sales and CRM employee directory, shaped like the Finance directory.
 * Verify the Factor account, grant sales_crm, then store the local Sales role.
 * PHP 7.4 compatible.
 */
class SalesFactorEmployeeDirectoryService
{
    /**
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    public function page(array $context)
    {
        $brand = $this->brand($context);
        $branch = $this->branch($context);
        $scope = strtolower(trim((string) ($context['branch_scope'] ?? '')));
        $locked = $scope === 'branch' && $branch !== '';
        $this->ensureProfileColumns();
        $branches = $this->assignableBranches($context, $brand, $branch);
        $names = array();
        foreach ($branches as $row) {
            $names[(string) $row['id']] = (string) $row['branch_name'];
        }
        $users = $brand === '' ? array() : $this->loadUsers($brand, $names);
        $users = $this->visibleUsers($users, $context);
        $roles = $this->roles($brand);
        $launchName = isset($names[$branch]) ? $names[$branch] : ($branch !== '' ? $branch : '');
        return array(
            'brand_id' => $brand,
            'branch_id' => $locked ? $branch : '',
            'launch_scope' => $locked ? 'branch' : 'brand',
            'launch_branch_id' => $locked ? $branch : '',
            'launch_branch_name' => $locked ? $launchName : '',
            'can_manage_access' => $this->canManageAccess($context) ? 1 : 0,
            'summary' => $this->summary($users, $roles),
            'users' => $users,
            'roles' => $roles,
            'branches' => $branches,
            'departments' => array('Sales', 'CRM', 'Field', 'Support', 'Operations', 'Administration', 'Other'),
            'access_levels' => array('viewer', 'operator', 'manager', 'admin', 'owner', 'restricted'),
            'message' => $brand === ''
                ? 'Open Sales from the app list so the brand is selected.'
                : ($branches ? '' : 'No branches are authorized for this account in this company.'),
        );
    }

    /**
     * Copy Factor GRID IDs onto existing Sales directory rows for this brand.
     *
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    public function syncGrid(array $context)
    {
        $brand = $this->brand($context);
        if ($brand === '') {
            return array('success' => false, 'message' => 'Open Sales from the app list so the brand is selected.');
        }
        return (new \App\Services\Factor\ModuleGridIdSync())->syncModule('sales_crm', $brand);
    }

    /**
     * @param array<string,mixed> $context
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    public function verify(array $context, array $payload)
    {
        $brand = $this->brand($context);
        $row = $this->findFactorUser($payload);
        if (empty($row['id'])) {
            return array(
                'found' => false,
                'usable' => false,
                'can_save' => false,
                'eligibility' => 'not_registered',
                'can_invite' => true,
                'identity_status' => 'not_registered',
                'message' => 'No eFactor account found. Send the app invitation to this email.',
                'user' => array(),
            );
        }
        $profile = $this->profile($row);
        $userId = (int) ($profile['external_user_id'] ?? 0);
        if ($userId > 0 && $brand !== '') {
            (new \App\Services\Factor\ModuleGridIdSync())->rememberLinked('sales_crm', $userId, $brand);
        }
        if (empty($profile['usable'])) {
            return array(
                'found' => true,
                'usable' => false,
                'can_save' => false,
                'eligibility' => 'inactive',
                'identity_status' => (string) $profile['identity_status'],
                'message' => 'That Factor account is not active.',
                'user' => $profile,
            );
        }
        $local = $userId > 0 ? $this->findByFactorUser($userId, $brand) : null;
        $isOwner = $userId > 0 && $brand !== '' && (new SalesFactorApiClient())->isCurrentOwner($userId, $brand);
        if ($isOwner) {
            $profile['role_key'] = 'owner';
            $profile['role_names'] = 'Owner';
            $actorId = (int) ($context['user_id'] ?? 0);
            $ownerMessage = $actorId === $userId
                ? 'You already have Owner access to this company. You cannot add yourself again as an employee.'
                : 'This person is already the Owner of this company. A second employee role cannot be created.';
            return array(
                'found' => true,
                'usable' => true,
                'can_save' => false,
                'eligibility' => 'existing_owner',
                'identity_status' => (string) $profile['identity_status'],
                'message' => $ownerMessage,
                'user' => $profile,
                'employee' => $local,
            );
        }
        if ($local) {
            return array(
                'found' => true,
                'usable' => true,
                'can_save' => false,
                'eligibility' => 'existing_employee',
                'identity_status' => (string) $profile['identity_status'],
                'message' => 'This user already exists in your company\'s Sales & CRM Employee Directory. You can manage their existing access instead of adding them again.',
                'user' => $profile,
                'employee' => $local,
            );
        }
        return array(
            'found' => true,
            'usable' => true,
            'can_save' => true,
            'eligibility' => 'eligible',
            'identity_status' => (string) $profile['identity_status'],
            'message' => 'eFactor account found. Choose a branch, then save.',
            'user' => $profile,
        );
    }

    /**
     * @return array<string,string>
     */
    private function salesScopeIds($factorUserId, $brand)
    {
        $ids = array();
        $factorUserId = (int) $factorUserId;
        $brand = strtoupper(trim((string) $brand));
        if ($factorUserId <= 0 || $brand === '') {
            return $ids;
        }
        try {
            foreach ((new SalesFactorApiClient())->listModuleAccess($factorUserId, $brand) as $scope) {
                if (!is_array($scope)) {
                    continue;
                }
                $moduleKey = (string) ($scope['module_key'] ?? '');
                if ($moduleKey !== '' && !FactorModuleKeys::same($moduleKey, FactorModuleKeys::SALES_CRM)) {
                    continue;
                }
                if (strtoupper(trim((string) ($scope['brand_id'] ?? ''))) !== $brand) {
                    continue;
                }
                $id = $this->normalizeBranch($scope['branch_id'] ?? '');
                if ($id !== '' && !isset($ids[$id])) {
                    $ids[$id] = (string) ($scope['branch_name'] ?? $id);
                }
            }
        } catch (\Throwable $e) {
            return $ids;
        }
        return $ids;
    }

    public function accessOptions(array $context, array $payload)
    {
        if (!$this->canManageAccess($context)) {
            return array('success' => false, 'message' => 'You cannot grant branch access.');
        }
        $brand = $this->brand($context);
        $existing = $this->findLocal((int) ($payload['id'] ?? 0), $brand);
        if (!$existing) {
            return array('success' => false, 'message' => 'That employee is not in this Sales directory.');
        }
        $factorUserId = (int) ($existing['user_id'] ?? 0);
        $access = new SalesBranchAccessService();
        $granted = array();
        if ($factorUserId > 0 && $access->hasAssignments($factorUserId, $brand)) {
            foreach ($access->grantedIds($factorUserId, $brand) as $branchId) {
                $granted[$branchId] = true;
            }
        } else {
            $primary = $this->normalizeBranch($existing['branch_id'] ?? '');
            if ($primary !== '') {
                $granted[$primary] = true;
            }
        }
        $sales = array();
        $membership = array();
        if ($factorUserId > 0) {
            try {
                $sales = $this->salesScopeIds($factorUserId, $brand);
                $listed = (new SalesFactorApiClient())->listBranches($factorUserId, $brand);
                foreach ((array) ($listed['branches'] ?? array()) as $row) {
                    $id = $this->normalizeBranch($row['id'] ?? '');
                    if ($id !== '') {
                        $membership[$id] = (string) ($row['branch_name'] ?? $id);
                    }
                }
            } catch (\Throwable $e) {
                return array('success' => false, 'message' => 'Factor branch authorization could not be checked.');
            }
        }
        $branches = array();
        foreach ($this->factorBranchRows($context) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $id = $this->normalizeBranch($row['branch_id'] ?? $row['id'] ?? '');
            if ($id === '') {
                continue;
            }
            $name = trim((string) ($row['branch_name'] ?? ''));
            if ($name === '' && isset($sales[$id])) {
                $name = $sales[$id];
            }
            if ($name === '') {
                $name = $id;
            }
            $hasSales = isset($sales[$id]);
            $hasMembership = isset($membership[$id]);
            $hasCrm = isset($granted[$id]);
            if ($hasSales && $hasCrm) {
                $status = 'granted';
                $reason = 'Sales is granted in Factor, and CRM already includes this branch.';
            } elseif ($hasCrm && !$hasSales) {
                $status = 'needs_factor';
                $reason = 'A CRM assignment is stored, but Factor has not granted Sales here. Saving requests that Factor grant. The branch stays unused until Factor confirms it.';
            } elseif ($hasSales) {
                $status = 'factor_ready';
                $reason = 'Factor has granted Sales on this branch. Checking it adds CRM access.';
            } elseif ($hasMembership) {
                $status = 'needs_factor';
                $reason = 'Factor membership exists, but Sales is not granted on this branch. Saving requests the Sales module.';
            } else {
                $status = 'needs_factor';
                $reason = 'Factor has no membership on this branch. Saving requests membership and Sales. The branch stays closed if Factor refuses.';
            }
            $branches[] = array(
                'id' => $id,
                'name' => $name,
                'factor_sales' => $hasSales ? 1 : 0,
                'factor_membership' => $hasMembership ? 1 : 0,
                'crm_granted' => $hasCrm ? 1 : 0,
                'selectable' => 1,
                'status' => $status,
                'reason' => $reason,
            );
        }
        return array(
            'success' => true,
            'employee_id' => (int) $existing['id'],
            'factor_user_id' => $factorUserId,
            'branches' => $branches,
        );
    }

    /**
     * @param array<string,mixed> $context
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    public function saveAccess(array $context, array $payload)
    {
        if (!$this->canManageAccess($context)) {
            return array('success' => false, 'message' => 'You cannot grant branch access.');
        }
        $brand = $this->brand($context);
        $existing = $this->findLocal((int) ($payload['id'] ?? 0), $brand);
        if (!$existing) {
            return array('success' => false, 'message' => 'That employee is not in this Sales directory.');
        }
        $factorUserId = (int) ($existing['user_id'] ?? 0);
        if ($factorUserId <= 0) {
            return array('success' => false, 'message' => 'Verify the Factor account before granting branch access.');
        }
        if ((new SalesFactorApiClient())->isCurrentOwner($factorUserId, $brand)) {
            return array('success' => false, 'message' => 'The company owner\'s access is not changed from this form.');
        }
        $roleKey = $this->roleKey($brand, (string) ($payload['role_key'] ?? $existing['role_key'] ?? ''));
        if ($roleKey === 'owner') {
            return array('success' => false, 'message' => 'Owner access comes from Factor. Assign a Sales role instead.');
        }
        $preview = $this->accessOptions($context, array('id' => (int) $existing['id']));
        if (empty($preview['success'])) {
            return $preview;
        }
        $selectable = array();
        foreach ((array) ($preview['branches'] ?? array()) as $row) {
            if (!empty($row['selectable'])) {
                $selectable[(string) $row['id']] = $row;
            }
        }
        $requested = array();
        $posted = isset($payload['branch_ids']) && is_array($payload['branch_ids']) ? $payload['branch_ids'] : array();
        foreach ($posted as $branchId) {
            $branchId = $this->normalizeBranch($branchId);
            if ($branchId !== '' && isset($selectable[$branchId])) {
                $requested[$branchId] = $branchId;
            }
        }
        $actorId = (int) ($context['user_id'] ?? 0);
        $failures = array();
        $beforeSales = $this->salesScopeIds($factorUserId, $brand);
        foreach ($requested as $branchId) {
            if (isset($beforeSales[$branchId])) {
                continue;
            }
            $granted = $this->grantSalesModule($actorId, $factorUserId, $brand, $branchId, $roleKey, $payload);
            $name = (string) ($selectable[$branchId]['name'] ?? $branchId);
            if (empty($granted['ok'])) {
                $failures[] = array(
                    'id' => $branchId,
                    'name' => $name,
                    'message' => (string) ($granted['message'] ?? 'Factor did not grant Sales on this branch.'),
                );
            }
        }
        $confirmedSales = $this->salesScopeIds($factorUserId, $brand);
        $finalIds = array();
        foreach ($requested as $branchId) {
            $name = (string) ($selectable[$branchId]['name'] ?? $branchId);
            if (isset($confirmedSales[$branchId])) {
                $finalIds[] = $branchId;
                continue;
            }
            $already = false;
            foreach ($failures as $failure) {
                if ((string) ($failure['id'] ?? '') === $branchId) {
                    $already = true;
                }
            }
            if (!$already) {
                $failures[] = array(
                    'id' => $branchId,
                    'name' => $name,
                    'message' => 'Factor has not confirmed Sales on this branch. The stored CRM assignment stays inactive until Factor grants it.',
                );
            }
        }
        $revokeIds = array();
        $access = new SalesBranchAccessService();
        foreach ($access->grantedIds($factorUserId, $brand) as $existingId) {
            if (!isset($requested[$existingId]) && isset($selectable[$existingId])) {
                $revokeIds[] = $existingId;
            }
        }
        $saved = $access->syncConfirmed($context, $factorUserId, $finalIds, $revokeIds);
        if (empty($saved['success'])) {
            return $saved;
        }
        $db = Sales_Database::connect();
        $stmt = $db->prepare("UPDATE sales_user_roles SET role_key=? WHERE id=? AND brand_id=?");
        if ($stmt) {
            $id = (int) $existing['id'];
            $stmt->bind_param('sis', $roleKey, $id, $brand);
            $stmt->execute();
            $stmt->close();
        }
        if ($failures) {
            $parts = array();
            foreach ($failures as $failure) {
                $parts[] = $failure['name'] . ' (' . $failure['id'] . '): ' . $failure['message'];
            }
            return array(
                'success' => false,
                'message' => 'Factor did not authorize every selected branch. CRM saved only the branches Factor accepted. ' . implode(' ', $parts),
                'role_key' => $roleKey,
                'branch_ids' => $saved['branch_ids'] ?? array(),
                'failures' => $failures,
            );
        }
        return array(
            'success' => true,
            'message' => 'Access saved for this company. Other companies were not changed.',
            'role_key' => $roleKey,
            'branch_ids' => $saved['branch_ids'] ?? array(),
        );
    }

    /**
     * @param array<string,mixed> $context
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    public function save(array $context, array $payload)
    {
        $verified = $this->verify($context, $payload);
        $userId = 0;
        if (!empty($verified['found']) && !empty($verified['usable'])) {
            $user = is_array($verified['user'] ?? null) ? $verified['user'] : array();
            $userId = (int) ($user['external_user_id'] ?? 0);
        }
        return $this->persist($context, $payload, $userId, 0);
    }

    /**
     * @param array<string,mixed> $context
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    public function update(array $context, array $payload)
    {
        $id = (int) ($payload['id'] ?? $payload['directory_id'] ?? 0);
        $existing = $this->findLocal($id, $this->brand($context));
        if (!$existing) {
            return array('success' => false, 'message' => 'That employee is not in this Sales directory.');
        }
        $storedUserId = (int) ($existing['user_id'] ?? 0);
        if ($storedUserId > 0) {
            $payload['factor_user_id'] = $storedUserId;
        }
        $verified = $this->verify($context, $payload);
        $userId = $storedUserId;
        if (!empty($verified['found']) && !empty($verified['usable'])) {
            $user = is_array($verified['user'] ?? null) ? $verified['user'] : array();
            $userId = (int) ($user['external_user_id'] ?? $storedUserId);
        } elseif ($storedUserId > 0) {
            return array('success' => false, 'message' => (string) ($verified['message'] ?? 'Factor account could not be verified.'));
        }
        return $this->persist($context, $payload, $userId, $id);
    }

    /**
     * @param array<string,mixed> $context
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    public function remove(array $context, array $payload)
    {
        $brand = $this->brand($context);
        $actorId = (int) ($context['user_id'] ?? 0);
        $existing = $this->findLocal((int) ($payload['id'] ?? 0), $brand);
        if (!$existing) {
            return array('success' => false, 'message' => 'That employee is not in this Sales directory.');
        }
        $db = Sales_Database::connect();
        $id = (int) $existing['id'];
        $status = 'inactive';
        $stmt = $db->prepare("UPDATE sales_user_roles SET status=? WHERE id=? AND brand_id=?");
        if (!$stmt) {
            return array('success' => false, 'message' => 'The Sales role could not be turned off.');
        }
        $stmt->bind_param('sis', $status, $id, $brand);
        $ok = $stmt->execute();
        $stmt->close();
        if (!$ok) {
            return array('success' => false, 'message' => 'The Sales role could not be turned off.');
        }
        $branch = $this->normalizeBranch($existing['branch_id'] ?? '');
        if ($actorId > 0 && $branch !== '') {
            $this->revokeSalesModule($actorId, (int) $existing['user_id'], $brand, $branch);
        }
        return array(
            'success' => true,
            'message' => 'Employee removed from Sales. The Factor account was not deleted.',
        );
    }

    /**
     * Email the eFactor app link when the person is not registered yet.
     *
     * @param array<string,mixed> $context
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    public function sendInvitation(array $context, array $payload)
    {
        $email = strtolower(trim((string) ($payload['email'] ?? $payload['work_email'] ?? '')));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return array('success' => false, 'message' => 'Enter a valid email before sending the invitation.');
        }
        $existing = $this->findFactorUser($payload);
        if (!empty($existing['id'])) {
            $profile = $this->profile($existing);
            if (!empty($profile['usable'])) {
                return array('success' => false, 'message' => 'That Factor account is already registered. Verify it instead of sending an invitation.');
            }
        }
        $name = trim((string) ($payload['display_name'] ?? $payload['name'] ?? ''));
        if ($name === '') {
            $local = strstr($email, '@', true);
            $name = is_string($local) && $local !== '' ? $local : 'Employee';
        }
        $company = trim((string) ($context['brand_name'] ?? ''));
        if ($company === '') {
            $company = 'your company';
        }
        $mail = $this->invitationMail($name, $email, $company);
        $sent = (new FactorInvitationMailService())->send(
            0,
            $email,
            (string) $mail['subject'],
            (string) $mail['html'],
            (string) $mail['text']
        );
        if (empty($sent['success'])) {
            return array(
                'success' => false,
                'email_sent' => false,
                'message' => (string) ($sent['message'] ?? 'Invitation email could not be delivered.'),
            );
        }
        $this->markInvitationSent($this->brand($context), $email);
        return array(
            'success' => true,
            'email_sent' => true,
            'email_to' => $email,
            'message' => 'Invitation sent to ' . $email . '. Check inbox and spam.',
        );
    }

    /**
     * @param array<string,mixed> $context
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    private function persist(array $context, array $payload, $userId, $existingId)
    {
        $brand = $this->brand($context);
        $actorId = (int) ($context['user_id'] ?? 0);
        $launchBranch = $this->branch($context);
        $locked = strtolower(trim((string) ($context['branch_scope'] ?? ''))) === 'branch' && $launchBranch !== '';
        if ($locked) {
            $branch = $launchBranch;
        } else {
            $branch = $this->normalizeBranch($payload['branch_id'] ?? '');
        }
        $email = strtolower(trim((string) ($payload['email'] ?? $payload['work_email'] ?? '')));
        if ($brand === '' || $actorId <= 0) {
            return array('success' => false, 'message' => 'Open Sales from the app list so the brand is selected.');
        }
        if ($branch === '') {
            return array('success' => false, 'message' => 'Select a branch before saving this employee.');
        }
        $assignable = array();
        foreach ($this->assignableBranches($context, $brand, $launchBranch) as $row) {
            $assignable[(string) $row['id']] = true;
        }
        if (!isset($assignable[$branch])) {
            return array('success' => false, 'message' => 'That branch is not one you can assign in this company.');
        }
        if ($userId <= 0 && ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
            return array('success' => false, 'message' => 'Enter the employee email before saving.');
        }
        $roleKey = $this->roleKey($brand, (string) ($payload['role_key'] ?? $payload['role_id'] ?? 'sales_executive'));
        if ($userId > 0 && (new SalesFactorApiClient())->isCurrentOwner($userId, $brand)) {
            $ownerMessage = $actorId === $userId
                ? 'You already have Owner access to this company. You cannot add yourself again as an employee.'
                : 'This person is already the Owner of this company. A second employee role cannot be created.';
            return array('success' => false, 'message' => $ownerMessage);
        }
        if ($existingId <= 0 && $userId > 0 && $this->findByFactorUser($userId, $brand)) {
            return array('success' => false, 'message' => 'This user already exists in your company\'s Sales & CRM Employee Directory. You can manage their existing access instead of adding them again.');
        }
        if ($roleKey === 'owner') {
            return array('success' => false, 'message' => 'Owner access comes from Factor and cannot be created here.');
        }
        $status = strtolower(trim((string) ($payload['status'] ?? 'active')));
        if (!in_array($status, array('active', 'inactive'), true)) {
            $status = 'active';
        }
        $grant = $userId > 0 && (!empty($payload['can_login']) || !empty($payload['grant_sales']));
        if ($grant && $status === 'active') {
            $granted = $this->grantSalesModule($actorId, $userId, $brand, $branch, $roleKey, $payload);
            if (empty($granted['ok'])) {
                return array('success' => false, 'message' => (string) ($granted['message'] ?? 'Factor did not grant Sales/CRM.'));
            }
        }
        $saved = $this->writeRole($existingId, $userId, $brand, $branch, $roleKey, $status, $payload);
        if (empty($saved['success'])) {
            return $saved;
        }
        if ($userId > 0 && $this->canManageAccess($context) && isset($payload['branch_ids']) && is_array($payload['branch_ids'])) {
            $local = $this->findByFactorUser($userId, $brand);
            $ids = array($branch);
            foreach ($payload['branch_ids'] as $extra) {
                $ids[] = $extra;
            }
            if ($local) {
                $this->saveAccess($context, array(
                    'id' => (int) $local['id'],
                    'role_key' => $roleKey,
                    'branch_ids' => $ids,
                ));
            }
        }
        if ($userId <= 0) {
            $message = 'Employee saved. Send the app invitation so they can register in Factor. Sales/CRM access is granted after the account is verified.';
        } elseif ($grant) {
            $message = 'Employee saved with Sales/CRM access for this brand and branch.';
        } else {
            $message = 'Employee saved. Sales/CRM access was not granted.';
        }
        return array(
            'success' => true,
            'factor_user_id' => $userId,
            'role_key' => $roleKey,
            'message' => $message,
        );
    }

    /**
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    private function writeRole($existingId, $userId, $brand, $branch, $roleKey, $status, array $payload)
    {
        $this->ensureProfileColumns();
        $db = Sales_Database::connect();
        $department = trim((string) ($payload['department'] ?? ''));
        $designation = trim((string) ($payload['designation'] ?? ''));
        $accessLevel = strtolower(trim((string) ($payload['access_level'] ?? '')));
        $email = strtolower(trim((string) ($payload['email'] ?? $payload['work_email'] ?? '')));
        $name = trim((string) ($payload['display_name'] ?? $payload['name'] ?? ''));
        $phone = trim((string) ($payload['phone'] ?? ''));
        if ($existingId <= 0 && $userId > 0) {
            $found = $db->prepare("SELECT id FROM sales_user_roles WHERE user_id=? AND brand_id=? LIMIT 1");
            if ($found) {
                $found->bind_param('is', $userId, $brand);
                $found->execute();
                $result = $found->get_result();
                $row = $result ? $result->fetch_assoc() : null;
                $found->close();
                if (!empty($row['id'])) {
                    return array('success' => false, 'message' => 'This user already exists in your company\'s Sales & CRM Employee Directory. You can manage their existing access instead of adding them again.');
                }
            }
        }
        if ($existingId <= 0 && $email !== '') {
            $found = $db->prepare("SELECT id, user_id FROM sales_user_roles WHERE brand_id=? AND LOWER(work_email)=? ORDER BY id DESC LIMIT 1");
            if ($found) {
                $found->bind_param('ss', $brand, $email);
                $found->execute();
                $result = $found->get_result();
                $row = $result ? $result->fetch_assoc() : null;
                $found->close();
                $emailUser = (int) ($row['user_id'] ?? 0);
                if ($emailUser > 0) {
                    return array('success' => false, 'message' => 'This user already exists in your company\'s Sales & CRM Employee Directory. You can manage their existing access instead of adding them again.');
                }
                $existingId = (int) ($row['id'] ?? 0);
            }
        }
        if ($existingId > 0) {
            $sql = "UPDATE sales_user_roles SET user_id=?, role_key=?, branch_id=?, status=?, department=?, designation=?, access_level=?, work_email=?, display_name=?, phone=? WHERE id=? AND brand_id=?";
            $stmt = $db->prepare($sql);
            if (!$stmt) {
                return array('success' => false, 'message' => 'The Sales role could not be updated.');
            }
            $stmt->bind_param('isssssssssis', $userId, $roleKey, $branch, $status, $department, $designation, $accessLevel, $email, $name, $phone, $existingId, $brand);
            $ok = $stmt->execute();
            $stmt->close();
            if ($ok && $userId > 0) {
                (new \App\Services\Factor\ModuleGridIdSync())->rememberLinked('sales_crm', $userId, $brand);
            }
            return array('success' => $ok, 'message' => $ok ? '' : 'That role is already saved for this person on this branch.');
        }
        if ($userId > 0) {
            $db->begin_transaction();
            $lock = $db->prepare("SELECT id FROM sales_user_roles WHERE user_id=? AND brand_id=? LIMIT 1 FOR UPDATE");
            if ($lock) {
                $lock->bind_param('is', $userId, $brand);
                $lock->execute();
                $locked = $lock->get_result();
                $lockedRow = $locked ? $locked->fetch_assoc() : null;
                $lock->close();
                if (!empty($lockedRow['id'])) {
                    $db->rollback();
                    return array('success' => false, 'message' => 'This user already exists in your company\'s Sales & CRM Employee Directory. You can manage their existing access instead of adding them again.');
                }
            }
        }
        $sql = "INSERT INTO sales_user_roles (user_id, role_key, brand_id, branch_id, status, department, designation, access_level, work_email, display_name, phone) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            if ($userId > 0) {
                $db->rollback();
            }
            return array('success' => false, 'message' => 'The Sales role could not be created.');
        }
        $stmt->bind_param('issssssssss', $userId, $roleKey, $brand, $branch, $status, $department, $designation, $accessLevel, $email, $name, $phone);
        $ok = $stmt->execute();
        $stmt->close();
        if ($userId > 0) {
            if ($ok) {
                $db->commit();
                (new \App\Services\Factor\ModuleGridIdSync())->rememberLinked('sales_crm', $userId, $brand);
            } else {
                $db->rollback();
            }
        }
        return array('success' => $ok, 'message' => $ok ? '' : 'The Sales role could not be created.');
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function loadUsers($brand, array $branchNames = array())
    {
        $db = Sales_Database::connect();
        $access = new SalesBranchAccessService();
        $stmt = $db->prepare(
            "SELECT id, user_id, role_key, branch_id, status, department, designation, access_level, work_email, display_name, phone, invitation_status, grid_id
             FROM sales_user_roles WHERE brand_id=? ORDER BY id DESC LIMIT 300"
        );
        $users = array();
        if (!$stmt) {
            return $users;
        }
        $stmt->bind_param('s', $brand);
        $stmt->execute();
        $result = $stmt->get_result();
        $factor = new SalesFactorApiClient();
        $roles = $this->roleNames($brand);
        while ($result && ($row = $result->fetch_assoc())) {
            $factorId = (int) ($row['user_id'] ?? 0);
            $factorRow = $factorId > 0 ? $factor->lookupUser($factorId) : array();
            $profile = $this->profile(is_array($factorRow) ? $factorRow : array());
            $roleKey = (string) ($row['role_key'] ?? '');
            $displayName = trim((string) ($profile['display_name'] ?? ''));
            if ($displayName === '') {
                $displayName = trim((string) ($row['display_name'] ?? ''));
            }
            if ($displayName === '') {
                $displayName = $factorId > 0 ? ('User #' . $factorId) : 'New employee';
            }
            $workEmail = trim((string) ($profile['email'] ?? ''));
            if ($workEmail === '') {
                $workEmail = trim((string) ($row['work_email'] ?? ''));
            }
            $phone = trim((string) ($profile['phone'] ?? ''));
            if ($phone === '') {
                $phone = trim((string) ($row['phone'] ?? ''));
            }
            $identityLabel = (string) ($profile['identity_label'] ?? 'Not Registered');
            if ($factorId <= 0) {
                $identityLabel = 'Not Registered';
            }
            $users[] = array(
                'id' => (int) ($row['id'] ?? 0),
                'directory_id' => (int) ($row['id'] ?? 0),
                'external_user_id' => (int) ($profile['external_user_id'] ?? 0),
                'main_user_id' => (int) ($profile['main_user_id'] ?? 0),
                'grid_id' => (string) ($profile['grid_id'] ?? '') !== ''
                    ? (string) $profile['grid_id']
                    : \App\Services\Factor\FactorGridIdentity::clean($row['grid_id'] ?? ''),
                'display_name' => $displayName,
                'work_email' => $workEmail,
                'phone' => $phone,
                'identity_status' => $factorId > 0 ? (string) ($profile['identity_status'] ?? 'not_registered') : 'not_registered',
                'identity_label' => $identityLabel,
                'invitation_status' => (string) ($row['invitation_status'] ?? ''),
                'login_label' => (string) ($profile['login_label'] ?? ''),
                'last_login_at' => (string) ($profile['last_login_at'] ?? ''),
                'role_key' => $roleKey,
                'role_names' => isset($roles[$roleKey]) ? $roles[$roleKey] : $roleKey,
                'access_level' => (string) ($row['access_level'] ?? ''),
                'branch_id' => (string) ($row['branch_id'] ?? ''),
                'branch_name' => isset($branchNames[(string) ($row['branch_id'] ?? '')]) ? $branchNames[(string) ($row['branch_id'] ?? '')] : (string) ($row['branch_id'] ?? ''),
                'branch_access' => $this->accessLabels($access, $factorId, $brand, (string) ($row['branch_id'] ?? ''), $branchNames),
                'branch_access_label' => '',
                'department' => (string) ($row['department'] ?? ''),
                'designation' => (string) ($row['designation'] ?? ''),
                'status' => (string) ($row['status'] ?? 'active'),
                'can_login' => strtolower((string) ($row['status'] ?? '')) === 'active' ? 1 : 0,
            );
            $users[count($users) - 1]['branch_access_label'] = $this->compactBranches($users[count($users) - 1]['branch_access']);
        }
        $stmt->close();
        return $users;
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private function profile(array $row)
    {
        if (empty($row['id'])) {
            return array(
                'external_user_id' => 0,
                'main_user_id' => 0,
                'display_name' => '',
                'email' => '',
                'phone' => '',
                'usable' => false,
                'identity_status' => 'not_registered',
                'identity_label' => 'Not Registered',
                'login_label' => '',
                'last_login_at' => '',
                'grid_id' => '',
            );
        }
        $normalized = !empty($row['identity_status']) ? $row : (new SalesFactorApiClient())->lookupUser((int) ($row['id'] ?? $row['user_id'] ?? 0));
        $usable = !empty($normalized['exists']) && !empty($normalized['usable'])
            && !in_array(strtolower((string) ($normalized['identity_status'] ?? '')), array('inactive', 'not_registered'), true);
        $status = strtolower((string) ($normalized['identity_status'] ?? 'registered'));
        $label = 'Registered';
        $login = '';
        if (!$usable || $status === 'inactive') {
            $label = 'Inactive';
            $status = 'inactive';
        } elseif ($status === 'verified') {
            $label = 'Verified User';
            $login = 'Logged in';
        } elseif ($status === 'registered_not_logged_in') {
            $label = 'Needs to Verify';
            $login = 'Never logged in';
        }
        return array(
            'external_user_id' => (int) $row['id'],
            'main_user_id' => (int) $row['id'],
            'display_name' => (string) ($normalized['display_name'] ?? ''),
            'full_name' => (string) ($normalized['display_name'] ?? ''),
            'email' => (string) ($row['email'] ?? ''),
            'phone' => (string) ($row['phone'] ?? ''),
            'usable' => $usable,
            'identity_status' => $status,
            'identity_label' => $label,
            'login_label' => $login,
            'last_login_at' => (string) ($row['last_online'] ?? ''),
            'grid_id' => \App\Services\Factor\FactorGridIdentity::clean($normalized['grid_id'] ?? ($row['grid_id'] ?? '')),
        );
    }

    /**
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    private function findFactorUser(array $payload)
    {
        $users = new SalesFactorApiClient();
        $id = (int) ($payload['factor_user_id'] ?? $payload['external_user_id'] ?? $payload['main_user_id'] ?? 0);
        if ($id > 0) {
            $row = $users->lookupUser($id);
            if (!empty($row['id'])) {
                return $row;
            }
        }
        $email = trim((string) ($payload['email'] ?? ''));
        if ($email !== '') {
            $row = $users->lookupByEmail($email);
            if (!empty($row['id'])) {
                return $row;
            }
        }
        $phone = preg_replace('/\D+/', '', (string) ($payload['phone'] ?? $payload['mobile'] ?? ''));
        if (strlen($phone) >= 6) {
            $row = $this->findByPhone($phone);
            if (!empty($row['id'])) {
                return $row;
            }
        }
        $name = trim((string) ($payload['name'] ?? $payload['display_name'] ?? $payload['full_name'] ?? ''));
        if ($name !== '' && strpos($name, ' ') !== false) {
            return $this->findByName($name);
        }
        return array();
    }

    /**
     * @return array<string,mixed>
     */
    private function findByPhone($digits)
    {
        $needle = substr($digits, -10);
        $matches = array();
        foreach ((new SalesFactorApiClient())->searchUsers($needle) as $row) {
            if (!is_array($row) || empty($row['id'])) {
                continue;
            }
            $stored = preg_replace('/\D+/', '', (string) ($row['phone'] ?? $row['mobile'] ?? ''));
            if ($stored !== '' && substr($stored, -10) === $needle) {
                $matches[] = $row;
            }
        }
        return count($matches) === 1 ? $matches[0] : array();
    }

    /**
     * @return array<string,mixed>
     */
    private function findByName($name)
    {
        $wanted = strtolower(trim($name));
        $matches = array();
        foreach ((new SalesFactorApiClient())->searchUsers($name) as $row) {
            if (!is_array($row) || empty($row['id'])) {
                continue;
            }
            $display = strtolower(trim((string) ($row['display_name'] ?? $row['full_name'] ?? '')));
            if ($display === $wanted) {
                $matches[] = $row;
            }
        }
        return count($matches) === 1 ? $matches[0] : array();
    }

    /**
     * @param array<int,array<string,mixed>> $users
     * @param array<int,array<string,mixed>> $roles
     * @return array<string,int>
     */
    private function summary(array $users, array $roles)
    {
        $active = 0;
        $assigned = 0;
        $verified = 0;
        $roleKeys = array();
        $pending = 0;
        foreach ($users as $user) {
            if (strtolower((string) ($user['status'] ?? '')) === 'active') {
                $active++;
            }
            if (trim((string) ($user['role_key'] ?? '')) !== '') {
                $assigned++;
                $roleKeys[(string) $user['role_key']] = true;
            }
            if ((string) ($user['identity_label'] ?? '') === 'Verified User') {
                $verified++;
            }
            if (strtolower((string) ($user['invitation_status'] ?? '')) === 'pending') {
                $pending++;
            }
        }
        return array(
            'total_users' => count($users),
            'active_users' => $active,
            'assigned_users' => $assigned,
            'active_roles' => count($roleKeys) > 0 ? count($roleKeys) : count($roles),
            'verified_identities' => $verified,
            'pending_invitations' => $pending,
        );
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function roles($brand)
    {
        $db = Sales_Database::connect();
        $stmt = $db->prepare(
            "SELECT code, name FROM sales_roles
             WHERE status='active' AND (factor_brand_id IS NULL OR factor_brand_id='' OR factor_brand_id=?)
             ORDER BY name ASC"
        );
        $roles = array();
        if ($stmt) {
            $stmt->bind_param('s', $brand);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($result && ($row = $result->fetch_assoc())) {
                $roles[] = array(
                    'id' => (string) ($row['code'] ?? ''),
                    'role_name' => (string) ($row['name'] ?? $row['code'] ?? ''),
                );
            }
            $stmt->close();
        }
        if (!$roles) {
            $roles[] = array('id' => 'sales_executive', 'role_name' => 'Sales Executive');
        }
        return $roles;
    }

    /**
     * @return array<string,string>
     */
    private function roleNames($brand)
    {
        $names = array();
        foreach ($this->roles($brand) as $role) {
            $names[(string) $role['id']] = (string) $role['role_name'];
        }
        return $names;
    }

    /**
     * @param array<string,mixed> $context
     * @return array<int,array<string,mixed>>
     */
    private function branches(array $context, $brand, $current)
    {
        $out = array();
        $actorId = (int) ($context['user_id'] ?? 0);
        if ($brand !== '' && $actorId > 0) {
            try {
                $listed = (new SalesFactorApiClient())->listBranches($actorId, $brand);
                foreach ((array) ($listed['branches'] ?? array()) as $row) {
                    $id = $this->normalizeBranch($row['id'] ?? '');
                    if ($id === '') {
                        continue;
                    }
                    $name = trim((string) ($row['branch_name'] ?? ''));
                    $out[] = array('id' => $id, 'branch_name' => $name !== '' ? ($name . ' · ' . $id) : $id);
                }
            } catch (\Throwable $e) {
                $out = array();
            }
        }
        if (!$out && $current !== '') {
            $out[] = array('id' => $current, 'branch_name' => $current);
        }
        return $out;
    }

    /**
     * Grant Sales/CRM on user_module_access only. The Factor access table is not written.
     *
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    private function grantSalesModule($actorId, $userId, $brand, $branch, $roleKey, array $payload)
    {
        $options = array(
            'module_admin_local' => true,
            'sales_crm_admin_local' => true,
            'access_level' => $this->factorAccessLevel($roleKey, $payload['access_level'] ?? ''),
            'module_key' => 'sales_crm',
        );
        try {
            return (new SalesFactorApiClient())->grantModule(
                (int) $actorId,
                (int) $userId,
                (string) $brand,
                (string) $branch,
                'sales_crm',
                $options
            );
        } catch (\Throwable $e) {
            log_message('error', 'Sales Factor module grant failed: ' . $e->getMessage());
            return array('ok' => false, 'message' => 'Factor did not grant Sales/CRM.');
        }
    }

    private function revokeSalesModule($actorId, $userId, $brand, $branch)
    {
        try {
            (new SalesFactorApiClient())->revokeModule((int) $actorId, (int) $userId, (string) $brand, (string) $branch, 'sales_crm');
        } catch (\Throwable $e) {
            log_message('error', 'Sales Factor module revoke failed: ' . $e->getMessage());
        }
    }

    /**
     * @param mixed $roleKey
     * @param mixed $posted
     */
    private function factorAccessLevel($roleKey, $posted)
    {
        $posted = strtolower(trim((string) $posted));
        if (in_array($posted, array('admin', 'manager', 'operator', 'viewer', 'restricted', 'employee'), true)) {
            return $posted;
        }
        $roleKey = strtolower(trim((string) $roleKey));
        if (in_array($roleKey, array('admin', 'sales_admin', 'sales_administrator'), true)) {
            return 'admin';
        }
        if (in_array($roleKey, array('manager', 'sales_manager'), true)) {
            return 'manager';
        }
        return 'viewer';
    }

    private function roleKey($brand, $roleKey)
    {
        $roleKey = strtolower(trim((string) $roleKey));
        foreach ($this->roles($brand) as $role) {
            if (strtolower((string) $role['id']) === $roleKey) {
                return (string) $role['id'];
            }
        }
        return 'sales_executive';
    }

    /**
     * @return array<string,mixed>|null
     */
    private function findLocal($id, $brand)
    {
        $id = (int) $id;
        if ($id <= 0 || $brand === '') {
            return null;
        }
        $db = Sales_Database::connect();
        $stmt = $db->prepare("SELECT id, user_id, role_key, branch_id, status FROM sales_user_roles WHERE id=? AND brand_id=? LIMIT 1");
        if (!$stmt) {
            return null;
        }
        $stmt->bind_param('is', $id, $brand);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string,mixed>|null
     */
    private function findByFactorUser($userId, $brand)
    {
        $userId = (int) $userId;
        $brand = strtoupper(trim((string) $brand));
        if ($userId <= 0 || !preg_match('/^BR[A-Z0-9]+$/', $brand)) {
            return null;
        }
        $db = Sales_Database::connect();
        $stmt = $db->prepare(
            "SELECT id, user_id, role_key, branch_id, status, display_name, work_email
             FROM sales_user_roles WHERE user_id=? AND brand_id=? ORDER BY id DESC LIMIT 1"
        );
        if (!$stmt) {
            return null;
        }
        $stmt->bind_param('is', $userId, $brand);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close();
        if (!is_array($row)) {
            return null;
        }
        $access = new SalesBranchAccessService();
        $branches = $this->accessLabels($access, $userId, $brand, (string) ($row['branch_id'] ?? ''), array());
        return array(
            'id' => (int) $row['id'],
            'external_user_id' => $userId,
            'display_name' => (string) ($row['display_name'] ?? ''),
            'work_email' => (string) ($row['work_email'] ?? ''),
            'role_key' => (string) ($row['role_key'] ?? ''),
            'role_names' => (string) ($row['role_key'] ?? ''),
            'branch_id' => (string) ($row['branch_id'] ?? ''),
            'status' => (string) ($row['status'] ?? ''),
            'branch_access' => $branches,
            'branch_access_label' => $this->compactBranches($branches),
        );
    }

    /**
     * @param array<string,string> $names
     * @return array<int,array<string,string>>
     */
    private function accessLabels(SalesBranchAccessService $access, $factorUserId, $brand, $primary, array $names)
    {
        $ids = array();
        $primary = $this->normalizeBranch($primary);
        $factorUserId = (int) $factorUserId;
        if ($factorUserId > 0 && $access->hasAssignments($factorUserId, $brand)) {
            foreach ($access->grantedIds($factorUserId, $brand) as $branchId) {
                $ids[$branchId] = $branchId;
            }
        } elseif ($primary !== '') {
            $ids[$primary] = $primary;
        }
        $out = array();
        foreach ($ids as $branchId) {
            $label = isset($names[$branchId]) ? $names[$branchId] : $branchId;
            $out[] = array('id' => $branchId, 'name' => $label);
        }
        return $out;
    }

    /**
     * @param array<int,array<string,string>> $branches
     */
    private function compactBranches(array $branches)
    {
        $labels = array();
        foreach ($branches as $branch) {
            $name = trim((string) ($branch['name'] ?? ''));
            if ($name !== '') {
                $labels[] = $name;
            }
        }
        if (!$labels) {
            return '—';
        }
        if (count($labels) <= 2) {
            return implode(', ', $labels);
        }
        return $labels[0] . ', ' . $labels[1] . ' +' . (count($labels) - 2);
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function assignableBranches(array $context, $brand, $current)
    {
        $rows = array();
        foreach ((array) ($context['factor_branches'] ?? array()) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $id = $this->normalizeBranch($row['branch_id'] ?? $row['id'] ?? '');
            if ($id === '') {
                continue;
            }
            $name = trim((string) ($row['branch_name'] ?? ''));
            $rows[] = array('id' => $id, 'branch_name' => $name !== '' ? $name : $id);
        }
        if (!$rows) {
            $rows = $this->branches($context, $brand, $current);
        }
        return $rows;
    }

    /**
     * @param array<int,array<string,mixed>> $users
     * @return array<int,array<string,mixed>>
     */
    private function visibleUsers(array $users, array $context)
    {
        if (!isset($context['allowed_branch_ids']) || !is_array($context['allowed_branch_ids'])) {
            return $users;
        }
        $allowed = array();
        foreach ($context['allowed_branch_ids'] as $branchId) {
            $branchId = $this->normalizeBranch($branchId);
            if ($branchId !== '') {
                $allowed[$branchId] = true;
            }
        }
        if (!$allowed) {
            return array();
        }
        $out = array();
        foreach ($users as $user) {
            $ids = array($this->normalizeBranch($user['branch_id'] ?? ''));
            foreach ((array) ($user['branch_access'] ?? array()) as $branch) {
                $ids[] = $this->normalizeBranch($branch['id'] ?? '');
            }
            $visible = false;
            foreach ($ids as $branchId) {
                if ($branchId !== '' && isset($allowed[$branchId])) {
                    $visible = true;
                }
            }
            if ($visible || ($this->canManageAccess($context) && trim((string) ($user['branch_id'] ?? '')) === '')) {
                $out[] = $user;
            }
        }
        return $out;
    }

    private function canManageAccess(array $context)
    {
        $role = strtolower((string) ($context['role_key'] ?? ''));
        if (in_array($role, array('owner', 'admin', 'sales_admin', 'sales_administrator'), true)) {
            return true;
        }
        $perms = isset($context['permissions']) && is_array($context['permissions']) ? $context['permissions'] : array();
        foreach (array('sales.*', 'settings.manage', 'roles.manage') as $key) {
            if (in_array($key, $perms, true)) {
                return true;
            }
        }
        return false;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function factorBranchRows(array $context)
    {
        return (array) ($context['factor_branches'] ?? array());
    }

    private function ensureProfileColumns()
    {
        $db = Sales_Database::connect();
        $have = array();
        $described = $db->query('SHOW COLUMNS FROM sales_user_roles');
        if ($described) {
            while ($column = $described->fetch_assoc()) {
                $have[strtolower((string) ($column['Field'] ?? ''))] = true;
            }
            $described->free();
        }
        $add = array();
        if (empty($have['department'])) {
            $add[] = 'ADD COLUMN department VARCHAR(80) NULL';
        }
        if (empty($have['designation'])) {
            $add[] = 'ADD COLUMN designation VARCHAR(120) NULL';
        }
        if (empty($have['access_level'])) {
            $add[] = 'ADD COLUMN access_level VARCHAR(40) NULL';
        }
        if (empty($have['work_email'])) {
            $add[] = 'ADD COLUMN work_email VARCHAR(190) NULL';
        }
        if (empty($have['display_name'])) {
            $add[] = 'ADD COLUMN display_name VARCHAR(150) NULL';
        }
        if (empty($have['phone'])) {
            $add[] = 'ADD COLUMN phone VARCHAR(40) NULL';
        }
        if (empty($have['invitation_status'])) {
            $add[] = 'ADD COLUMN invitation_status VARCHAR(40) NULL';
        }
        if (empty($have['grid_id'])) {
            $add[] = "ADD COLUMN grid_id VARCHAR(64) NOT NULL DEFAULT ''";
        }
        if ($add) {
            $db->query('ALTER TABLE sales_user_roles ' . implode(', ', $add));
        }
    }

    private function markInvitationSent($brand, $email)
    {
        if ($brand === '' || $email === '') {
            return;
        }
        $this->ensureProfileColumns();
        $db = Sales_Database::connect();
        $status = 'pending';
        $stmt = $db->prepare("UPDATE sales_user_roles SET invitation_status=? WHERE brand_id=? AND LOWER(work_email)=?");
        if (!$stmt) {
            return;
        }
        $stmt->bind_param('sss', $status, $brand, $email);
        $stmt->execute();
        $stmt->close();
    }

    /**
     * @param array<string,mixed> $context
     */
    private function brand(array $context)
    {
        $brand = strtoupper(trim((string) ($context['factor_brand_id'] ?? '')));
        return preg_match('/^BR[A-Z0-9]+$/', $brand) ? $brand : '';
    }

    /**
     * @param array<string,mixed> $context
     */
    private function branch(array $context)
    {
        return $this->normalizeBranch($context['factor_branch_id'] ?? '');
    }

    /**
     * @return array<string,string>
     */
    private function invitationMail($name, $email, $companyName)
    {
        $apk = (new FactorEfactorIdentityApiService())->apkUrl();
        $safeName = htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8');
        $safeCompany = htmlspecialchars((string) $companyName, ENT_QUOTES, 'UTF-8');
        $safeEmail = htmlspecialchars((string) $email, ENT_QUOTES, 'UTF-8');
        $safeApk = htmlspecialchars((string) $apk, ENT_QUOTES, 'UTF-8');
        $html = '<div style="background-color:#eeeeef;padding:50px 0;">'
            . '<div style="max-width:640px;margin:0 auto;">'
            . '<div style="color:#fff;text-align:center;background-color:#0f766e;padding:30px;border-top-left-radius:3px;border-top-right-radius:3px;margin:0;">'
            . '<h1 style="margin:0;font-size:24px;">You\'re invited to eFactor</h1></div>'
            . '<div style="padding:28px 24px;background-color:#fff;">'
            . '<p style="margin:0 0 12px;font-size:15px;">Hello ' . $safeName . ',</p>'
            . '<p style="margin:0 0 12px;font-size:14px;line-height:1.6;">' . $safeCompany . ' has invited you to access eFactor for Sales and CRM.</p>'
            . '<p style="margin:0 0 12px;font-size:14px;line-height:1.6;">Download the eFactor application and sign in or create your account using this email address:</p>'
            . '<p style="margin:0 0 18px;font-size:16px;"><strong>' . $safeEmail . '</strong></p>'
            . '<p style="text-align:center;margin:24px 0;">'
            . '<a href="' . $safeApk . '" style="display:inline-block;background:#0f766e;color:#fff;text-decoration:none;padding:12px 22px;border-radius:8px;font-weight:700;">Download eFactor App</a>'
            . '</p>'
            . '<p style="margin:0 0 12px;color:#64748b;font-size:12px;line-height:1.6;">If the button does not work, copy and open this link:<br>'
            . '<span style="word-break:break-all;">' . $safeApk . '</span></p>'
            . '<p style="margin:18px 0 0;">Regards,<br>eFactor Team</p>'
            . '</div></div></div>';
        $text = "Hello {$name},\n\n{$companyName} has invited you to access eFactor for Sales and CRM.\n\nDownload the eFactor application and sign in using {$email}\n\n{$apk}\n";
        return array(
            'subject' => "You're invited to eFactor",
            'html' => $html,
            'text' => $text,
        );
    }

    private function normalizeBranch($value)
    {
        $value = strtoupper(trim((string) $value));
        return preg_match('/^BH[A-Z0-9]+$/', $value) ? $value : '';
    }
}
