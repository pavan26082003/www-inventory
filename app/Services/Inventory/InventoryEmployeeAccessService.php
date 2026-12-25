<?php

namespace App\Services\Inventory;

use App\Models\Inventory\InventoryEmployeeModel;
use App\Services\ERP\CanonicalBrandId;
use App\Services\ERP\ErpFactorIdentityVerifier;
use App\Services\ERP\FactorBranchId;

/**
 * Inventory employee directory and Factor module access.
 * Adding an employee verifies the Factor account, writes user_module_access,
 * then stores the local employee row. The Factor access table is not changed.
 * PHP 7.4 compatible.
 */
class InventoryEmployeeAccessService
{
    /** @var InventoryEmployeeModel */
    private $employees;

    public function __construct(InventoryEmployeeModel $employees = null)
    {
        $this->employees = $employees ?: new InventoryEmployeeModel();
    }

    /**
     * @return array<int,array<string,string>>
     */
    public function operationalRoles(): array
    {
        $roles = array();
        foreach ((new InventoryOperationalRoleCatalog())->assignableRoles() as $role) {
            $roles[] = array(
                'key' => $role['key'],
                'label' => $role['label'],
            );
        }
        return $roles;
    }

    public function listEmployees(string $brandId, string $branchId): array
    {
        $brandId = CanonicalBrandId::grantBrandKey($brandId);
        $branchId = FactorBranchId::normalize($branchId);
        $rows = $this->employees->listForScope($brandId, $branchId);
        $out = array();
        foreach ($rows as $row) {
            $out[] = $this->present($row);
        }
        return $out;
    }

    /**
     * @return array<string,mixed>
     */
    public function verifyEmail(string $email, string $brandId): array
    {
        return $this->verifyIdentity(array('email' => $email), $brandId);
    }

    /**
     * @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    public function verifyIdentity(array $input, string $brandId): array
    {
        $brandId = CanonicalBrandId::grantBrandKey($brandId);
        try {
            $proof = (new ErpFactorIdentityVerifier())->resolve($input);
        } catch (\Throwable $e) {
            $safe = preg_replace('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', '[email]', $e->getMessage());
            $safe = preg_replace('/\b\d{6,}\b/', '[number]', (string) $safe);
            $safe = trim(preg_replace('/\s+/', ' ', (string) $safe));
            if (strlen($safe) > 180) {
                $safe = substr($safe, 0, 180);
            }
            log_message('error', 'Inventory identity resolver failed'
                . ' class=' . get_class($e)
                . ' message=' . ($safe === '' ? 'empty' : $safe)
                . ' file=' . basename($e->getFile())
                . ' line=' . (int) $e->getLine());
            throw new \RuntimeException('Factor identity verification is unavailable.');
        }
        if (empty($proof['verified'])) {
            $this->raiseIdentityResult($proof);
        }
        $factorUserId = (int) $proof['factor_user_id'];
        $existing = $this->employees->findByFactorUser($brandId, $factorUserId);
        if (!empty($existing['id']) && !$this->employees->fillVerifiedGrid((int) $existing['id'], $brandId, $factorUserId, (string) ($proof['grid_id'] ?? ''))) {
            throw new \InvalidArgumentException('The saved GRID ID does not match the verified Factor account.');
        }
        $email = (string) ($proof['email'] ?? ($input['email'] ?? ''));
        return array(
            'factor_user_id' => $factorUserId,
            'grid_id' => $proof['grid_id'] ?? null,
            'grid_status' => (string) ($proof['grid_status'] ?? ''),
            'email' => $email,
            'phone' => (string) ($proof['phone'] ?? ''),
            'first_name' => (string) ($proof['first_name'] ?? ''),
            'last_name' => (string) ($proof['last_name'] ?? ''),
            'status' => (string) ($proof['status'] ?? ''),
            'already_linked' => !empty($existing['id']),
            'employee_id' => (int) ($existing['id'] ?? 0),
            'pending_employee_id' => (int) (($this->employees->findByEmail($brandId, $email))['id'] ?? 0),
        );
    }

    /**
     * @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    public function createEmployee(int $actorFactorId, string $brandId, string $branchId, array $input): array
    {
        $brandId = CanonicalBrandId::grantBrandKey($brandId);
        $branchId = FactorBranchId::normalize($branchId);
        $this->assertActorMayManage($actorFactorId, $brandId, $branchId);

        $mode = strtolower(trim((string) ($input['digital_access_mode'] ?? 'link')));
        if (!in_array($mode, array('none', 'link'), true)) {
            throw new \InvalidArgumentException('Choose No login yet or Link existing eFactor account.');
        }
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('A valid work email is required.');
        }
        if ($this->employees->findByEmail($brandId, $email)) {
            throw new \InvalidArgumentException('A user with this email is already in the Inventory directory for this brand. Manage or link the existing record instead.');
        }

        $verified = array();
        $factorUserId = 0;
        if ($mode === 'link') {
            // Re-verify the selected Factor identity. The directory work email is not a second claim.
            $identity = $input;
            if ((int) ($input['factor_user_id'] ?? ($input['user_id'] ?? 0)) > 0 || trim((string) ($input['grid_id'] ?? '')) !== '' || trim((string) ($input['mobile'] ?? '')) !== '') {
                unset($identity['email'], $identity['efactor_email']);
            }
            $verified = $this->verifyIdentity($identity, $brandId);
            if (!empty($verified['already_linked'])) {
                throw new \InvalidArgumentException('This Factor account is already an Inventory user in this company.');
            }
            $factorUserId = (int) $verified['factor_user_id'];
            if ((int) ($input['factor_user_id'] ?? 0) > 0 && (int) $input['factor_user_id'] !== $factorUserId) {
                throw new \InvalidArgumentException('The verified Factor user changed. Verify again.');
            }
        }

        $firstName = trim((string) ($verified['first_name'] ?? ''));
        if ($firstName === '') {
            $firstName = trim((string) ($input['first_name'] ?? ''));
        }
        if ($firstName === '') {
            throw new \InvalidArgumentException('First name is required.');
        }
        $lastName = trim((string) ($verified['last_name'] ?? ''));
        if ($lastName === '') {
            $lastName = trim((string) ($input['last_name'] ?? ''));
        }
        $roles = $this->filterRoles(isset($input['roles']) && is_array($input['roles']) ? $input['roles'] : array());
        if (!$roles) {
            $roles = array('inventory_viewer');
        }

        // Local directory record first, as in HRMS. No login or module grant by default.
        $id = $this->employees->create(array(
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'factor_user_id' => $factorUserId ?: null,
            'employee_code' => '',
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'mobile' => trim((string) ($input['mobile'] ?? '')),
            'created_by' => $actorFactorId,
            'grid_id' => $factorUserId > 0 ? ($verified['grid_id'] ?? null) : null,
        ));
        if ($id <= 0) {
            throw new \RuntimeException('Inventory user could not be saved. Confirm the pending-identity schema update has been applied.');
        }
        $this->employees->replaceRoles($id, $brandId, $branchId, $roles);

        $warning = '';
        if ($mode === 'link' && !empty($input['enable_now'])) {
            $warning = $this->grantAccessAfterCreate($actorFactorId, $factorUserId, $brandId, $branchId, $id);
        }
        $this->employees->recordAudit($brandId, $branchId, $actorFactorId, 'inventory.user.created', $id, array(), array(
            'factor_user_id' => $factorUserId,
            'identity_status' => $factorUserId > 0 ? 'linked' : 'not_linked',
            'access_status' => $warning === '' && $mode === 'link' && !empty($input['enable_now']) ? 'active' : 'none',
            'roles' => $roles,
        ));
        $row = $this->present($this->employees->find($brandId, $id));
        $row['created'] = true;
        $row['access_warning'] = $warning;
        return $row;
    }

    /**
     * Link a provisional Inventory directory record to a verified existing Factor identity.
     * Does not create or change Factor identity. Enabling the Inventory module is explicit.
     */
    public function linkPendingEmployee(int $actorFactorId, string $brandId, string $branchId, int $employeeId, array $input): array
    {
        $brandId = CanonicalBrandId::grantBrandKey($brandId);
        $branchId = FactorBranchId::normalize($branchId);
        $this->assertActorMayManage($actorFactorId, $brandId, $branchId);
        $employee = $this->employees->find($brandId, $employeeId);
        if (!$employee || (string) ($employee['branch_id'] ?? '') !== $branchId) {
            throw new \InvalidArgumentException('Inventory directory user was not found in the selected brand and branch.');
        }
        if ((int) ($employee['factor_user_id'] ?? 0) > 0) {
            throw new \InvalidArgumentException('This directory user is already linked to a Factor identity.');
        }
        $email = strtolower(trim((string) ($employee['email'] ?? '')));
        $verified = $this->verifyIdentity($input, $brandId);
        $verifiedEmail = strtolower(trim((string) ($verified['email'] ?? '')));
        if ($email !== '' && $verifiedEmail !== '' && $verifiedEmail !== $email) {
            throw new \InvalidArgumentException('The verified Factor account does not use this employee email.');
        }
        if (!empty($verified['already_linked'])) {
            throw new \InvalidArgumentException('This Factor account is linked to another Inventory user.');
        }
        $factorUserId = (int) $verified['factor_user_id'];
        if ((int) ($input['factor_user_id'] ?? 0) > 0 && (int) $input['factor_user_id'] !== $factorUserId) {
            throw new \InvalidArgumentException('The Factor identity does not match the verified account.');
        }
        $identity = array(
            'first_name' => trim((string) ($verified['first_name'] ?? '')) ?: (string) ($employee['first_name'] ?? ''),
            'last_name' => trim((string) ($verified['last_name'] ?? '')) ?: (string) ($employee['last_name'] ?? ''),
            'email' => $verifiedEmail !== '' ? $verifiedEmail : $email,
            'grid_id' => $verified['grid_id'] ?? null,
        );
        if (!$this->employees->linkFactorIdentity($employeeId, $brandId, $factorUserId, $identity)) {
            throw new \RuntimeException('The verified Factor account could not be linked.');
        }
        if (!empty($verified['grid_id']) && !$this->employees->fillVerifiedGrid($employeeId, $brandId, $factorUserId, (string) $verified['grid_id'])) {
            throw new \InvalidArgumentException('The saved GRID ID does not match the verified Factor account.');
        }
        $roles = $this->filterRoles(isset($input['roles']) && is_array($input['roles']) ? $input['roles'] : array());
        if ($roles) {
            $this->employees->replaceRoles($employeeId, $brandId, $branchId, $roles);
        }
        $warning = '';
        if (!empty($input['enable_now'])) {
            $warning = $this->grantAccessAfterCreate($actorFactorId, $factorUserId, $brandId, $branchId, $employeeId);
        }
        $this->employees->recordAudit($brandId, $branchId, $actorFactorId, 'inventory.user.identity.linked', $employeeId,
            array('factor_user_id' => 0), array('factor_user_id' => $factorUserId, 'access_enabled' => $warning === '' && !empty($input['enable_now'])));
        $row = $this->present($this->employees->find($brandId, $employeeId));
        $row['access_warning'] = $warning;
        return $row;
    }

    /**
     * A failed Factor grant leaves the saved local record linked but access-disabled.
     * An administrator may retry from Manage Access; no fake active state is shown.
     */
    private function grantAccessAfterCreate(int $actorId, int $factorUserId, string $brandId, string $branchId, int $employeeId): string
    {
        try {
            $saved = $this->grantMatchingLevel($actorId, $factorUserId, $brandId, $branchId, $this->employees->roleKeysForEmployee($employeeId, $branchId));
            if (empty($saved['ok'])) {
                return (string) ($saved['message'] ?? 'Inventory module access was not granted.');
            }
            $decision = (new InventoryModuleGrantService())->allow($factorUserId, $brandId, $branchId);
            if (empty($decision['allowed'])) {
                return 'Inventory access was not confirmed for this branch. Review the module grant and retry.';
            }
            $this->employees->setAccessState($employeeId, $brandId, 'active');
            return '';
        } catch (\Throwable $e) {
            log_message('error', 'Inventory user saved but Factor grant failed: ' . $e->getMessage());
            return 'User was saved but Inventory access could not be enabled. Retry from Manage Access.';
        }
    }

    /**
     * Enable or disable Factor Inventory module access, then store local roles.
     * Enabling access stores the Factor level that matches the selected role.
     *
     * @param array<int,string> $roleKeys
     * @return array<string,mixed>
     */
    public function setAccess(int $actorFactorId, string $brandId, string $branchId, int $employeeId, string $accessStatus, array $roleKeys): array
    {
        $brandId = CanonicalBrandId::grantBrandKey($brandId);
        $branchId = FactorBranchId::normalize($branchId);
        $this->assertActorMayManage($actorFactorId, $brandId, $branchId);
        $employee = $this->employees->find($brandId, $employeeId);
        if (empty($employee) || (string) ($employee['branch_id'] ?? '') !== $branchId) {
            throw new \InvalidArgumentException('Employee was not found in this company and branch.');
        }
        if ((string) ($employee['status'] ?? '') !== 'active') {
            throw new \InvalidArgumentException('Only an active employee can change Inventory access.');
        }
        $factorUserId = (int) ($employee['factor_user_id'] ?? 0);
        $accessStatus = strtolower(trim($accessStatus));
        if (!in_array($accessStatus, array('active', 'none'), true)) {
            throw new \InvalidArgumentException('Choose whether Inventory access is enabled or removed.');
        }
        $roleKeys = $this->filterRoles($roleKeys);
        if ($factorUserId <= 0) {
            if ($accessStatus !== 'none') {
                throw new \InvalidArgumentException('Link a verified eFactor account before enabling Inventory access.');
            }
            $this->employees->setAccessState($employeeId, $brandId, 'none');
            $this->employees->replaceRoles($employeeId, $brandId, $branchId, $roleKeys);
            $this->employees->recordAudit($brandId, $branchId, $actorFactorId, 'inventory.user.pending_roles.updated', $employeeId,
                array('roles' => $employee['roles'] ?? array()), array('roles' => $roleKeys));
            return $this->present($this->employees->find($brandId, $employeeId));
        }
        $proof = (new ErpFactorIdentityVerifier())->verify($factorUserId);
        if (empty($proof['verified'])) {
            throw new \InvalidArgumentException('The linked Factor identity could not be verified.');
        }
        $grants = new InventoryModuleGrantService();

        if ($accessStatus === 'none') {
            $result = $grants->revoke($actorFactorId, $factorUserId, $brandId, $branchId);
            if (empty($result['ok'])) {
                throw new \RuntimeException((string) ($result['message'] ?? 'Inventory access could not be removed.'));
            }
            $this->employees->setAccessState($employeeId, $brandId, 'none');
            $this->employees->replaceRoles($employeeId, $brandId, $branchId, array());
        } else {
            $result = $this->grantMatchingLevel($actorFactorId, $factorUserId, $brandId, $branchId, $roleKeys);
            if (empty($result['ok'])) {
                throw new \RuntimeException((string) ($result['message'] ?? 'Inventory module access could not be enabled.'));
            }
            $decision = $grants->allow($factorUserId, $brandId, $branchId);
            if (empty($decision['allowed'])) {
                throw new \RuntimeException('Inventory entry was not confirmed for this branch. Local access remains disabled.');
            }
            if (empty($roleKeys)) {
                $roleKeys = array('inventory_viewer');
            }
            $this->employees->setAccessState($employeeId, $brandId, 'active');
            $this->employees->replaceRoles($employeeId, $brandId, $branchId, $roleKeys);
        }

        $this->employees->recordAudit($brandId, $branchId, $actorFactorId, 'inventory.user.access.changed', $employeeId,
            array('access_status' => (string) ($employee['access_status'] ?? 'none'), 'roles' => $employee['roles'] ?? array()),
            array('access_status' => $accessStatus, 'roles' => $accessStatus === 'active' ? $roleKeys : array()));
        return $this->present($this->employees->find($brandId, $employeeId));
    }

    /**
     * Assign one operational role and the Factor access level that role uses.
     * The company owner grant is left unchanged.
     *
     * @return array<string,mixed>
     */
    public function assignOperationalRole(int $actorFactorId, string $brandId, string $branchId, int $employeeId, string $roleKey): array
    {
        $brandId = CanonicalBrandId::grantBrandKey($brandId);
        $branchId = FactorBranchId::normalize($branchId);
        $this->assertActorMayManage($actorFactorId, $brandId, $branchId);
        $catalog = new InventoryOperationalRoleCatalog();
        $roleKey = trim($roleKey);
        $chosen = null;
        foreach ($catalog->assignableRoles() as $role) {
            if ($role['key'] === $roleKey) {
                $chosen = $role;
                break;
            }
        }
        if ($chosen === null) {
            throw new \InvalidArgumentException('Choose an Inventory role.');
        }
        $employee = $this->employees->find($brandId, $employeeId);
        if (empty($employee) || (string) ($employee['branch_id'] ?? '') !== $branchId) {
            throw new \InvalidArgumentException('Employee was not found in this company and branch.');
        }
        if ((string) ($employee['status'] ?? '') !== 'active') {
            throw new \InvalidArgumentException('Only an active directory user can be assigned a role.');
        }
        $factorUserId = (int) ($employee['factor_user_id'] ?? 0);
        if ($factorUserId <= 0) {
            throw new \InvalidArgumentException('Link a verified eFactor account in User Directory before assigning a role.');
        }
        $proof = (new ErpFactorIdentityVerifier())->verify($factorUserId);
        if (empty($proof['verified'])) {
            throw new \InvalidArgumentException('The linked Factor identity could not be verified.');
        }
        $grants = new InventoryModuleGrantService();
        $current = $grants->allow($factorUserId, $brandId, $branchId);
        if (!empty($current['allowed']) && (string) ($current['access_level'] ?? '') === 'owner') {
            throw new \InvalidArgumentException('The company owner keeps owner access. Assign this role to another user.');
        }
        $saved = $grants->grant($actorFactorId, $factorUserId, $brandId, $branchId, $chosen['factor_level']);
        if (empty($saved['ok'])) {
            throw new \RuntimeException((string) ($saved['message'] ?? 'Inventory access could not be updated.'));
        }
        $decision = $grants->allow($factorUserId, $brandId, $branchId);
        if (empty($decision['allowed']) || (string) ($decision['access_level'] ?? '') !== $chosen['factor_level']) {
            throw new \RuntimeException('The role was not confirmed for this branch.');
        }
        $this->employees->setAccessState($employeeId, $brandId, 'active');
        $this->employees->replaceRoles($employeeId, $brandId, $branchId, array($roleKey));
        $this->employees->recordAudit($brandId, $branchId, $actorFactorId, 'inventory.user.role.assigned', $employeeId,
            array('roles' => $employee['roles'] ?? array(), 'access_level' => (string) ($current['access_level'] ?? '')),
            array('roles' => array($roleKey), 'access_level' => $chosen['factor_level']));
        $row = $this->present($this->employees->find($brandId, $employeeId));
        $row['access_level'] = $chosen['factor_level'];
        $row['role_name'] = $chosen['label'];
        return $row;
    }

    /**
     * @param array<int,string> $roleKeys
     * @return array<string,mixed>
     */
    private function grantMatchingLevel(int $actorId, int $factorUserId, string $brandId, string $branchId, array $roleKeys): array
    {
        $level = (new InventoryOperationalRoleCatalog())->highestFactorLevel($roleKeys);
        $grants = new InventoryModuleGrantService();
        $current = $grants->allow($factorUserId, $brandId, $branchId);
        if (!empty($current['allowed']) && (string) ($current['access_level'] ?? '') === 'owner') {
            $level = 'owner';
        }
        return $grants->grant($actorId, $factorUserId, $brandId, $branchId, $level);
    }

    private function assertActorMayManage(int $actorFactorId, string $brandId, string $branchId): void
    {
        if (!(new InventoryModuleGrantService())->mayManage($actorFactorId, $brandId, $branchId)) {
            throw new InventoryAccessDeniedException('Only an Inventory owner or administrator on this branch may manage employee access.');
        }
    }

    /**
     * Invalid identity stays a caller error. Transport and internal lookup failures do not.
     *
     * @param array<string,mixed> $proof
     */
    private function raiseIdentityResult(array $proof)
    {
        $reason = (string) ($proof['reason'] ?? '');
        $message = trim((string) ($proof['message'] ?? ''));
        if ($message === '' || $reason === 'lookup_unavailable' || $reason === 'unexpected') {
            throw new \RuntimeException($message !== '' ? $message : 'Factor identity verification is unavailable.');
        }
        throw new \InvalidArgumentException($message);
    }

    /**
     * @param array<int,mixed> $roleKeys
     * @return array<int,string>
     */
    private function filterRoles(array $roleKeys): array
    {
        $allowed = array();
        foreach ($this->operationalRoles() as $role) {
            $allowed[$role['key']] = true;
        }
        $out = array();
        foreach ($roleKeys as $roleKey) {
            $roleKey = trim((string) $roleKey);
            if ($roleKey !== '' && isset($allowed[$roleKey]) && !in_array($roleKey, $out, true)) {
                $out[] = $roleKey;
            }
        }
        return $out;
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private function present(array $row): array
    {
        if (empty($row)) {
            return array();
        }
        $name = trim((string) ($row['first_name'] ?? '') . ' ' . (string) ($row['last_name'] ?? ''));
        return array(
            'identity_status' => (int) ($row['factor_user_id'] ?? 0) > 0 ? 'linked' : 'not_linked',
            'id' => (int) ($row['id'] ?? 0),
            'employee_code' => (string) ($row['employee_code'] ?? ''),
            'factor_user_id' => (int) ($row['factor_user_id'] ?? 0),
            'grid_id' => trim((string) ($row['grid_id'] ?? '')),
            'grid_status' => (int) ($row['factor_user_id'] ?? 0) <= 0
                ? 'not_linked'
                : (trim((string) ($row['grid_id'] ?? '')) !== '' ? 'saved' : 'pending'),
            'display_name' => $name !== '' ? $name : (string) ($row['email'] ?? ''),
            'first_name' => (string) ($row['first_name'] ?? ''),
            'last_name' => (string) ($row['last_name'] ?? ''),
            'email' => (string) ($row['email'] ?? ''),
            'mobile' => (string) ($row['mobile'] ?? ''),
            'status' => (string) ($row['status'] ?? ''),
            'access_status' => (string) ($row['access_status'] ?? 'none'),
            'branch_id' => (string) ($row['branch_id'] ?? ''),
            'brand_id' => (string) ($row['brand_id'] ?? ''),
            'roles' => isset($row['roles']) && is_array($row['roles']) ? array_values($row['roles']) : array(),
        );
    }
}
