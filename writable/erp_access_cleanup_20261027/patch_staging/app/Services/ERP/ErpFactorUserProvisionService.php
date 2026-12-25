<?php

namespace App\Services\ERP;

use Config\ERP_Database;

/**
 * Shared Factor → erp_db identity provisioner for all ERP modules.
 *
 * Identity safety:
 * - erp_users.id is the Factor user id.
 * - The id must be an active Factor user. An ERP row is not that proof.
 * - HRMS brands/branches require explicit ERP-to-HRMS mappings.
 *
 * PHP 7.4.33 compatible.
 */
class ErpFactorUserProvisionService
{
    private $accessDiagnostics;

    public function __construct(\App\Services\HRMS\Employees\EmployeeAccessDiagnostics $diagnostics = null)
    {
        $this->accessDiagnostics = $diagnostics;
    }

    private function checkpoint(string $stage): void
    {
        if ($this->accessDiagnostics) { $this->accessDiagnostics->begin($stage); }
    }

    private function checkpointComplete(): void
    {
        if ($this->accessDiagnostics) { $this->accessDiagnostics->complete(); }
    }

    private function observed(string $operation, $source, callable $call)
    {
        return $this->accessDiagnostics ? $this->accessDiagnostics->observe($operation, $source, $call) : $call();
    }
    /** @var string[] */
    protected $allowedModules = array(
        'finance', 'hrms', 'inventory', 'dms', 'assets', 'procurement', 'payroll',
    );

    /** @var string[] */
    protected $allowedAccessLevels = array(
        'owner', 'admin', 'manager', 'operator', 'viewer', 'restricted',
    );

    /**
     * Upsert erp_users from a Factor identity payload and grant module access.
     *
     * @param mixed $brandId   Canonical Factor Brand ID (string) or legacy numeric hint
     * @param array $factorUser Must include id. external_user_id is accepted only as that same Factor id.
     * @param array $data      display_name, email, phone, branch_id, access_level, modules[]
     * @param int   $actorUserId
     * @return array{success:bool,erp_user_id:int,already_existed:bool,modules:array,message:string}
     */
    public function syncFactorUser($brandId, array $factorUser, array $data = array(), int $actorUserId = 0): array
    {
        $factorUserId = (int) ($factorUser['id'] ?? 0);
        $aliasId = (int) ($factorUser['external_user_id'] ?? ($data['external_user_id'] ?? 0));
        if ($factorUserId <= 0) {
            $factorUserId = $aliasId;
        } elseif ($aliasId > 0 && $aliasId !== $factorUserId) {
            return $this->fail('Factor identity payload does not match.');
        }
        if ($factorUserId <= 0) {
            return $this->fail('Invalid Factor user id.');
        }
        $proof = (new ErpFactorIdentityVerifier())->verify($factorUserId);
        if (empty($proof['verified']) || (int) ($proof['factor_user_id'] ?? 0) !== $factorUserId) {
            return $this->fail((string) ($proof['message'] ?? 'Factor identity was not verified.'));
        }

        $grantBrand = $this->canonicalGrantBrand($brandId);
        if ($grantBrand === '') {
            return $this->fail('A Factor company Brand ID is required.');
        }
        $accessLevel = $this->normalizeAccessLevel((string) ($data['access_level'] ?? 'viewer'));
        $modules = $this->normalizeModules($data['modules'] ?? array('finance'));
        $branchId = $this->requireFactorGrantBranch($factorUserId, $grantBrand, $data['branch_id'] ?? '');
        if ($branchId === '') {
            return $this->fail('A Factor branch that belongs to this company is required.');
        }

        $email = trim((string) (($data['email'] ?? '') ?: ($factorUser['email'] ?? '')));
        $phone = trim((string) (($data['phone'] ?? '') ?: ($factorUser['phone'] ?? '')));
        $firstName = trim((string) ($factorUser['first_name'] ?? ($data['first_name'] ?? '')));
        $lastName = trim((string) ($factorUser['last_name'] ?? ($data['last_name'] ?? '')));
        $displayName = trim((string) ($data['display_name'] ?? ''));
        if ($displayName === '') {
            $displayName = trim((string) ($factorUser['display_name'] ?? ($factorUser['full_name'] ?? '')));
        }
        if ($displayName === '') {
            $displayName = trim($firstName . ' ' . $lastName);
        }
        if ($displayName === '') {
            $displayName = 'ERP User';
        }

        try {
            $db = ERP_Database::connect();
            $now = date('Y-m-d H:i:s');
            $erpUserId = 0;
            $alreadyExisted = false;

            $stmt = $db->prepare("SELECT id,status FROM erp_users WHERE id=? LIMIT 2");
            if (!$stmt) { return $this->fail('ERP canonical identity lookup failed.'); }
            $stmt->bind_param('i', $factorUserId);
            $stmt->execute();
            $matches = $this->statementRows($stmt);
            $stmt->close();
            if (count($matches) > 1) { return $this->fail('Ambiguous ERP identity mapping.'); }
            $existing = $matches ? $matches[0] : array();
            if (!empty($existing['id']) && (int) $existing['id'] !== $factorUserId) {
                return $this->fail('Refusing to overwrite an unrelated ERP user.');
            }
            if (!empty($existing['id']) && (string) ($existing['status'] ?? '') !== 'active') {
                return $this->fail('ERP user identity is disabled.');
            }
            $collision = $db->prepare('SELECT id FROM erp_users WHERE id=? OR LOWER(email)=LOWER(?) OR LOWER(external_email)=LOWER(?)');
            if (!$collision) { return $this->fail('ERP collision check unavailable.'); }
            $collision->bind_param('iss', $factorUserId, $email, $email);
            $collision->execute();
            $collisionRows = $this->statementRows($collision);
            $collision->close();
            foreach ($collisionRows as $collisionRow) {
                if ((int) ($collisionRow['id'] ?? 0) !== (int) ($existing['id'] ?? 0)
                    || empty($existing['id'])) {
                    return $this->fail('ERP user identity collision. Resolve it through the authorized ERP account process.');
                }
            }

            if (!empty($existing['id'])) {
                $erpUserId = (int) $existing['id'];
                $alreadyExisted = true;
                $stmt = $db->prepare("UPDATE erp_users SET external_email = ?, display_name = ?, first_name = ?, last_name = ?, email = ?, phone = ?, last_synced_at = ?, updated_at = ? WHERE id = ? AND status='active'");
                if (!$stmt) {
                    return $this->fail('ERP update prepare failed: ' . $db->error);
                }
                $stmt->bind_param('ssssssssi', $email, $displayName, $firstName, $lastName, $email, $phone, $now, $now, $erpUserId);
                if (!$stmt->execute()) {
                    $err = $stmt->error;
                    $stmt->close();
                    return $this->fail('ERP update failed: ' . $err);
                }
                $stmt->close();
            } else {
                // New ERP user ids are explicit in this schema. A primary-key
                // collision fails closed; it never takes over an existing user.
                $erpUserId = $factorUserId;
                $stmt = $db->prepare("INSERT INTO erp_users (id, external_email, display_name, first_name, last_name, email, phone, user_type, status, last_synced_at, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'employee', 'active', ?, ?, ?)");
                if (!$stmt) {
                    return $this->fail('ERP insert prepare failed: ' . $db->error);
                }
                $stmt->bind_param('isssssssss', $erpUserId, $email, $displayName, $firstName, $lastName, $email, $phone, $now, $now, $now);
                if (!$stmt->execute()) {
                    $err = $stmt->error;
                    $stmt->close();
                    return $this->fail('ERP identity insert failed (collision or database error): ' . $err);
                } else {
                    $stmt->close();
                }
            }

            $moduleResults = array();
            foreach ($modules as $moduleKey) {
                $err = $this->ensureModuleAccess($db, $erpUserId, $grantBrand, $branchId, $moduleKey, $accessLevel, $actorUserId);
                $moduleResults[$moduleKey] = $err === '' ? 'ok' : $err;
                if ($err !== '') {
                    return array(
                        'success' => false,
                        'erp_user_id' => $erpUserId,
                        'already_existed' => $alreadyExisted,
                        'modules' => $moduleResults,
                        'message' => 'ERP user saved, but module access failed for ' . $moduleKey . ': ' . $err,
                    );
                }
            }

            $this->ensureBrandAccess($db, $erpUserId, $grantBrand, $branchId, $actorUserId);

            return array(
                'success' => true,
                'erp_user_id' => $erpUserId,
                'already_existed' => $alreadyExisted,
                'modules' => $moduleResults,
                'message' => $alreadyExisted
                    ? 'Existing ERP user updated (Factor id ' . $factorUserId . ').'
                    : 'ERP user created with Factor id ' . $factorUserId . '.',
            );
        } catch (\Throwable $e) {
            log_message('error', 'ErpFactorUserProvisionService failed: ' . $e->getMessage());
            return $this->fail('ERP provision failed: ' . $e->getMessage());
        }
    }

    public function normalizeAccessLevel(string $level): string
    {
        $level = strtolower(trim($level));
        $aliases = array(
            'employee' => 'viewer',
            'staff' => 'viewer',
            'user' => 'viewer',
            'accountant' => 'operator',
            'finance_manager' => 'manager',
            'accounts_payable' => 'operator',
            'accounts_receivable' => 'operator',
            'approver' => 'manager',
            'super_admin' => 'admin',
            'company_admin' => 'admin',
            'brand_admin' => 'admin',
        );
        if (isset($aliases[$level])) {
            $level = $aliases[$level];
        }
        return in_array($level, $this->allowedAccessLevels, true) ? $level : 'viewer';
    }

    /**
     * Keep an existing active grant's level when it already equals or outranks the
     * requested level. Prevents silent elevation and silent demotion on retry/upsert.
     */
    private function preserveAccessLevel(string $existingStatus, string $existingLevel, string $requestedLevel): string
    {
        $requestedLevel = $this->normalizeAccessLevel($requestedLevel);
        $existingLevel = $this->normalizeAccessLevel($existingLevel);
        if (strtolower(trim($existingStatus)) !== 'active') {
            return $requestedLevel;
        }
        $rank = array(
            'restricted' => 1,
            'viewer' => 2,
            'operator' => 3,
            'manager' => 4,
            'admin' => 5,
            'owner' => 6,
        );
        $existingRank = isset($rank[$existingLevel]) ? $rank[$existingLevel] : 0;
        $requestedRank = isset($rank[$requestedLevel]) ? $rank[$requestedLevel] : 0;
        if ($existingRank >= $requestedRank && $existingRank > 0) {
            return $existingLevel;
        }
        return $requestedLevel;
    }

    /**
     * @param mixed $modules
     * @return string[]
     */
    public function normalizeModules($modules): array
    {
        if (is_string($modules) && $modules !== '') {
            $modules = preg_split('/[\s,;]+/', $modules) ?: array();
        }
        if (!is_array($modules) || empty($modules)) {
            $modules = array('finance');
        }
        $out = array();
        foreach ($modules as $key) {
            $key = strtolower(trim((string) $key));
            if ($key !== '' && in_array($key, $this->allowedModules, true) && !in_array($key, $out, true)) {
                $out[] = $key;
            }
        }
        return !empty($out) ? $out : array('finance');
    }

    /**
     * A grant is stored only when Factor confirms this user, company, and branch.
     * An empty result is a refusal. It is never stored as company-wide access.
     */
    private function requireFactorGrantBranch(int $factorUserId, $companyId, $branchId): string
    {
        $branchId = FactorBranchId::normalize($branchId);
        $companyKey = \App\Services\ERP\CanonicalBrandId::grantBrandKey($companyId);
        if ($factorUserId <= 0 || $companyKey === '' || $branchId === '') {
            return '';
        }
        $check = (new ErpOrganizationService())->branchBelongsToCompany($factorUserId, $companyKey, $branchId);
        if (empty($check['ok'])) {
            return '';
        }
        return $branchId;
    }

    /**
     * @param mixed $brandId
     */
    private function canonicalGrantBrand($brandId): string
    {
        return \App\Services\ERP\CanonicalBrandId::grantBrandKey($brandId);
    }

    protected function ensureModuleAccess(\mysqli $db, int $erpUserId, $brandId, $branchId, string $moduleKey, string $accessLevel, int $actorUserId = 0): string
    {
        $accessLevel = $this->normalizeAccessLevel($accessLevel);
        $brandKey = $this->canonicalGrantBrand($brandId);
        if ($brandKey === '') {
            return 'Canonical Brand ID was not found. Access was not saved.';
        }
        $now = date('Y-m-d H:i:s');
        $branchValue = FactorBranchId::normalize($branchId);
        if ($branchValue === '') {
            return 'A Factor branch is required. Access was not widened to the whole company.';
        }

        // Upsert by (user, brand, branch, module). Never overwrite another branch's row.
        // Never silently elevate (or demote) an existing active grant level.
        $stmt = $db->prepare('SELECT id, access_status, access_level FROM erp_user_module_access WHERE user_id = ? AND brand_id = ? AND branch_id = ? AND module_key = ? LIMIT 1');
        if (!$stmt) {
            return 'prepare failed: ' . $db->error;
        }
        $stmt->bind_param('isss', $erpUserId, $brandKey, $branchValue, $moduleKey);
        $stmt->execute();
        $existingRows = $this->statementRows($stmt);
        $existing = $existingRows ? $existingRows[0] : array();
        $stmt->close();

        if (!empty($existing['id'])) {
            $id = (int) $existing['id'];
            $writeLevel = $this->preserveAccessLevel(
                (string) ($existing['access_status'] ?? ''),
                (string) ($existing['access_level'] ?? ''),
                $accessLevel
            );
            $stmt = $db->prepare("UPDATE erp_user_module_access SET access_status = 'active', access_level = ?, updated_by_user_id = ?, updated_at = ? WHERE id = ?");
            if (!$stmt) {
                return 'update prepare failed: ' . $db->error;
            }
            $stmt->bind_param('sisi', $writeLevel, $actorUserId, $now, $id);
            if (!$stmt->execute()) {
                $err = $stmt->error;
                $stmt->close();
                return $err;
            }
            $stmt->close();
            return '';
        }

        $stmt = $db->prepare("INSERT INTO erp_user_module_access (user_id, brand_id, branch_id, module_key, access_status, access_level, created_by_user_id, created_at, updated_at) VALUES (?, ?, ?, ?, 'active', ?, ?, ?, ?)");
        if (!$stmt) {
            return 'insert prepare failed: ' . $db->error;
        }
        $stmt->bind_param('issssiss', $erpUserId, $brandKey, $branchValue, $moduleKey, $accessLevel, $actorUserId, $now, $now);
        if (!$stmt->execute()) {
            $err = $stmt->error;
            $stmt->close();
            return $err;
        }
        $stmt->close();
        return '';
    }

    protected function ensureBrandAccess(\mysqli $db, int $erpUserId, $brandId, $branchId, int $actorUserId = 0): void
    {
        $check = $db->query("SHOW TABLES LIKE 'erp_user_brand_access'");
        if (!$check || $check->num_rows === 0) {
            return;
        }

        $brandKey = $this->canonicalGrantBrand($brandId);
        if ($brandKey === '') {
            return;
        }
        $now = date('Y-m-d H:i:s');
        $branchValue = FactorBranchId::normalize($branchId);
        if ($branchValue === '') {
            return;
        }

        // Upsert by (user, brand, branch). Leave other branch memberships intact.
        $stmt = $db->prepare('SELECT id FROM erp_user_brand_access WHERE user_id = ? AND brand_id = ? AND branch_id = ? LIMIT 1');
        if (!$stmt) {
            return;
        }
        $stmt->bind_param('iss', $erpUserId, $brandKey, $branchValue);
        $stmt->execute();
        $existingRows = $this->statementRows($stmt);
        $existing = $existingRows ? $existingRows[0] : array();
        $stmt->close();

        if (!empty($existing['id'])) {
            $id = (int) $existing['id'];
            $stmt = $db->prepare("UPDATE erp_user_brand_access SET access_status = 'active', updated_by_user_id = ?, updated_at = ? WHERE id = ?");
            if ($stmt) {
                $stmt->bind_param('isi', $actorUserId, $now, $id);
                $stmt->execute();
                $stmt->close();
            }
            return;
        }

        $hasDefault = false;
        $defaultStmt = $db->prepare("SELECT id FROM erp_user_brand_access WHERE user_id = ? AND brand_id = ? AND is_default = 1 AND access_status = 'active' LIMIT 1");
        if ($defaultStmt) {
            $defaultStmt->bind_param('is', $erpUserId, $brandKey);
            $defaultStmt->execute();
            $defaultRows = $this->statementRows($defaultStmt);
            $hasDefault = !empty($defaultRows);
            $defaultStmt->close();
        }
        $isDefault = $hasDefault ? 0 : 1;

        $stmt = $db->prepare("INSERT INTO erp_user_brand_access (user_id, brand_id, branch_id, access_status, is_default, created_by_user_id, created_at, updated_at) VALUES (?, ?, ?, 'active', ?, ?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param('issiiss', $erpUserId, $brandKey, $branchValue, $isDefault, $actorUserId, $now, $now);
            $stmt->execute();
            $stmt->close();
        }
    }

    /**
     * Company-scoped employee membership and HRMS grant.
     * A missing row may be created. A revoked row is left revoked unless
     * $reinstate is explicit. Owner and Admin grants are never written here.
     *
     * @return array{ok:bool,stage:string,message:string}
     */
    public function provisionEmployeeHrmsAccess(
        \mysqli $db, int $erpUserId, int $factorUserId, $erpBrandId,
        string $level, int $actorUserId, $branchId, bool $reinstate
    ): array {
        $this->checkpoint('erp_provisioner_method_entry');
        $this->checkpointComplete();
        try {
            $result = $this->provisionEmployeeHrmsAccessOperations($db, $erpUserId, $factorUserId,
                $erpBrandId, $level, $actorUserId, $branchId, $reinstate);
            if ($this->accessDiagnostics && empty($result['ok'])) {
                $this->accessDiagnostics->capture();
                $result['diagnostics'] = $this->accessDiagnostics->payload();
            }
            return $result;
        } catch (\Throwable $error) {
            if ($this->accessDiagnostics) { $this->accessDiagnostics->capture($error, $db); }
            throw $error;
        }
    }

    private function provisionEmployeeHrmsAccessOperations(
        \mysqli $db,
        int $erpUserId,
        int $factorUserId,
        $erpBrandId,
        string $level,
        int $actorUserId,
        $branchId,
        bool $reinstate
    ): array {
        $this->checkpoint('erp_provisioner_operations_entry');
        $this->checkpointComplete();
        $level = $level === 'manager' ? 'manager' : 'employee';
        $accessLevel = $level === 'manager' ? 'manager' : 'viewer';
        if ($erpUserId <= 0 || $factorUserId <= 0 || $erpUserId !== $factorUserId
            || \App\Services\HRMS\FactorOrganizationKey::id($erpBrandId) === '') {
            return array('ok' => false, 'stage' => 'identity', 'message' => 'A verified ERP user and company are required.');
        }
        $grantBrand = $this->canonicalGrantBrand($erpBrandId);
        if ($grantBrand === '') {
            return array('ok' => false, 'stage' => 'brand', 'message' => 'Canonical Brand ID was not found. Access was not saved.');
        }
        $proof = (new ErpFactorIdentityVerifier())->verify($factorUserId);
        if (empty($proof['verified'])) {
            return array('ok' => false, 'stage' => 'identity', 'message' => (string) ($proof['message'] ?? 'Factor identity was not verified.'));
        }
        $this->checkpoint('erp_identity_checkpoint_entered');
        $this->checkpointComplete();
        $this->checkpoint('erp_identity_confirmation');
        $identity = $this->observed('prepare', $db, function () use ($db) {
            return $db->prepare("SELECT id FROM erp_users WHERE id=? AND status='active' LIMIT 1");
        });
        if (!$identity) {
            return array('ok' => false, 'stage' => 'identity', 'message' => 'ERP identity could not be confirmed.');
        }
        $this->bind($identity, 'i', array($erpUserId));
        if (!$this->observed('execute', $identity, function () use ($identity) { return $identity->execute(); })) {
            $code = (int) $identity->errno;
            $identity->close();
            throw new \RuntimeException('ERP identity lookup failed, MySQL errno ' . $code . '.');
        }
        $identityRows = $this->observed('lookup', $identity, function () use ($identity) { return $this->statementRows($identity); });
        $matched = $identityRows ? $identityRows[0] : array();
        $identity->close();
        if (empty($matched['id'])) {
            return array('ok' => false, 'stage' => 'identity', 'message' => 'The ERP identity does not match the linked eFactor user.');
        }

        $this->checkpointComplete();
        $this->checkpoint('erp_employee_role_lookup');
        $roleKeys = $level === 'manager' ? "('hrms_manager','department_manager','manager')" : "('hrms_employee','employee')";
        $approvedRole = $this->oneRow(
            $db,
            "SELECT id FROM erp_roles WHERE module_key='hrms' AND role_key IN {$roleKeys} AND status='active' AND brand_id IS NULL ORDER BY id DESC LIMIT 1",
            '',
            array()
        );
        if (empty($approvedRole['id'])) {
            return array('ok' => false, 'stage' => 'role', 'message' => 'No approved ERP HRMS role is configured for this access level.');
        }
        $this->checkpointComplete();
        if ($branchId === '' || $branchId === null) {
            return array('ok' => false, 'stage' => 'branch', 'message' => 'Employee access requires a Factor branch for this company.');
        }
        $branchId = $this->requireFactorGrantBranch($factorUserId, $erpBrandId, $branchId);
        if ($branchId === '') {
            return array('ok' => false, 'stage' => 'branch', 'message' => 'Employee access requires a Factor branch that belongs to this company.');
        }

        $this->checkpoint('erp_privileged_role_inspection');
        $roleStmt = $this->observed('prepare', $db, function () use ($db) { return $db->prepare(
            "SELECT r.role_key FROM erp_user_roles ur JOIN erp_roles r ON r.id=ur.role_id
             WHERE ur.user_id=? AND ur.brand_id=? AND ur.module_key='hrms' AND ur.status='active'"
        ); });
        if (!$roleStmt) {
            return array('ok' => false, 'stage' => 'authorization', 'message' => 'Existing HRMS roles could not be checked.');
        }
        $this->bind($roleStmt, 'is', array($erpUserId, $grantBrand));
        if (!$this->observed('execute', $roleStmt, function () use ($roleStmt) { return $roleStmt->execute(); })) {
            $code = (int) $roleStmt->errno;
            $roleStmt->close();
            throw new \RuntimeException('ERP privileged-role lookup failed, MySQL errno ' . $code . '.');
        }
        $roleRows = $this->observed('lookup', $roleStmt, function () use ($roleStmt) { return $this->statementRows($roleStmt); });
        $roleStmt->close();
        foreach ($roleRows as $roleRow) {
            $roleKey = strtolower((string) ($roleRow['role_key'] ?? ''));
            if (!in_array($roleKey, array('employee', 'hrms_employee', 'manager', 'hrms_manager', 'department_manager'), true)) {
                return array('ok' => false, 'stage' => 'authorization', 'message' => 'This account has Owner, Admin, or another privileged HRMS role. Employee access was not changed.');
            }
        }

        $this->checkpointComplete();
        $this->checkpoint('erp_brand_access_lookup');
        $scopeBranch = $branchId;
        // Reconcile company records without moving another branch's membership.
        // An active row on a different branch stays there for review.
        $membershipRows = $this->allRows($db,
            'SELECT id, access_status, branch_id FROM erp_user_brand_access WHERE user_id=? AND brand_id=? ORDER BY id ASC FOR UPDATE',
            'is', array($erpUserId, $grantBrand));
        $membership = array();
        $revokedMembership = array();
        $foreignMembership = false;
        foreach ($membershipRows as $row) {
            $rowBranch = FactorBranchId::normalize($row['branch_id'] ?? '');
            $compatible = $rowBranch !== '' && $rowBranch === $scopeBranch;
            if (!$compatible) {
                if ((string) ($row['access_status'] ?? '') === 'active') { $foreignMembership = true; }
                continue;
            }
            if ((string) ($row['access_status'] ?? '') === 'active') {
                if (!$membership || $rowBranch === $scopeBranch) { $membership = $row; }
            } elseif (!$revokedMembership || $rowBranch === $scopeBranch) {
                $revokedMembership = $row;
            }
        }
        // Other-branch memberships may coexist. Only reuse a revoked row for this branch.
        if (!$membership && $revokedMembership) { $membership = $revokedMembership; }
        unset($foreignMembership);
        $this->checkpointComplete();
        // erp_brand_members.brand_id is a legacy BIGINT key. Never coerce a
        // canonical Factor brand into it; erp_user_brand_access is the scoped
        // membership used by the current ERP HRMS authorization path.
        $membershipRevoked = !empty($membership['id']) && (string) ($membership['access_status'] ?? '') !== 'active';
        if ($membershipRevoked && !$reinstate) {
            return array('ok' => false, 'stage' => 'membership',
                'message' => 'Company membership was revoked. Use Reinstate Access. A normal save will not restore it.');
        }

        $this->checkpointComplete();
        $this->checkpoint('erp_module_grant_lookup');
        $grants = $this->allRows($db,
            "SELECT id, branch_id, access_status, access_level FROM erp_user_module_access WHERE user_id=? AND brand_id=? AND module_key='hrms' ORDER BY id ASC FOR UPDATE",
            'is', array($erpUserId, $grantBrand));
        $activeGrant = array();
        $revokedGrant = array();
        $foreignGrant = false;
        foreach ($grants as $grant) {
            $grantStatus = (string) ($grant['access_status'] ?? '');
            $grantLevel = strtolower((string) ($grant['access_level'] ?? ''));
            if ($grantStatus === 'active' && in_array($grantLevel, array('owner', 'admin'), true)) {
                return array('ok' => false, 'stage' => 'grant',
                    'message' => 'This account already has Owner or Admin HRMS access. Employee Self-Service was not added.');
            }
            $grantBranch = FactorBranchId::normalize($grant['branch_id'] ?? '');
            $compatible = $grantBranch !== '' && $grantBranch === $scopeBranch;
            if (!$compatible) {
                if ($grantStatus === 'active') { $foreignGrant = true; }
                continue;
            }
            if ($grantStatus === 'active') {
                if (!$activeGrant || $grantBranch === $scopeBranch) { $activeGrant = $grant; }
            } elseif (!$revokedGrant || $grantBranch === $scopeBranch) {
                $revokedGrant = $grant;
            }
        }
        // Other-branch HRMS grants may coexist. Only reinstate a revoked row for this branch.
        if (!$activeGrant && $revokedGrant && !$reinstate) {
            return array('ok' => false, 'stage' => 'grant',
                'message' => 'HRMS module access was revoked. Use Reinstate Access. A normal save will not restore it.');
        }
        unset($foreignGrant);

        $this->checkpointComplete();
        $this->checkpoint('erp_brand_access_insert_or_update');
        $now = date('Y-m-d H:i:s');
        if (empty($membership['id'])) {
            $inserted = $this->run($db, "INSERT INTO erp_user_brand_access (user_id, brand_id, branch_id, access_status, is_default, created_by_user_id, created_at, updated_at) VALUES (?, ?, ?, 'active', 0, ?, ?, ?)", 'ississ', array($erpUserId, $grantBrand, $scopeBranch, $actorUserId, $now, $now));
            if ($inserted !== '') {
                return array('ok' => false, 'stage' => 'membership', 'message' => 'Company membership could not be created. ' . $inserted);
            }
        } elseif ($reinstate && $membershipRevoked) {
            $membershipId = (int) $membership['id'];
            $updated = $this->run($db, "UPDATE erp_user_brand_access SET access_status='active', updated_by_user_id=?, updated_at=? WHERE id=?", 'isi', array($actorUserId, $now, $membershipId));
            if ($updated !== '') {
                return array('ok' => false, 'stage' => 'membership', 'message' => 'Company membership could not be reinstated. ' . $updated);
            }
        }
        $this->checkpointComplete();
        $this->checkpointComplete();
        $this->checkpoint('erp_module_grant_insert_or_update');
        $grantId = (int) ($activeGrant['id'] ?? ($reinstate ? ($revokedGrant['id'] ?? 0) : 0));
        if ($grantId > 0) {
            $sourceGrant = !empty($activeGrant['id']) ? $activeGrant : $revokedGrant;
            $writeLevel = $this->preserveAccessLevel(
                (string) ($sourceGrant['access_status'] ?? ''),
                (string) ($sourceGrant['access_level'] ?? ''),
                $accessLevel
            );
            $grantWrite = $this->run($db,
                "UPDATE erp_user_module_access SET access_status='active', access_level=?, updated_by_user_id=?, updated_at=? WHERE id=?",
                'sisi', array($writeLevel, $actorUserId, $now, $grantId));
            if ($grantWrite !== '') {
                return array('ok' => false, 'stage' => 'grant', 'message' => 'HRMS module access could not be saved. ' . $grantWrite);
            }
        } else {
            $grantWrite = $this->run($db, "INSERT INTO erp_user_module_access (user_id, brand_id, branch_id, module_key, access_status, access_level, created_by_user_id, created_at, updated_at) VALUES (?, ?, ?, 'hrms', 'active', ?, ?, ?, ?)", 'isssiss', array($erpUserId, $grantBrand, $scopeBranch, $accessLevel, $actorUserId, $now, $now));
            if ($grantWrite !== '') {
                return array('ok' => false, 'stage' => 'grant', 'message' => 'HRMS module access could not be created. ' . $grantWrite);
            }
        }

        $this->checkpointComplete();
        $this->checkpoint('erp_employee_role_assignment');
        $roleId = (int) $approvedRole['id'];
        $oldRoleWrite = $this->run(
            $db,
            "UPDATE erp_user_roles ur JOIN erp_roles r ON r.id=ur.role_id
             SET ur.status='inactive', ur.is_primary=0, ur.updated_at=?
             WHERE ur.user_id=? AND ur.brand_id=? AND ur.module_key='hrms'
               AND ur.branch_id=?
               AND r.role_key IN ('employee','hrms_employee','manager','hrms_manager','department_manager')",
            'siss',
            array($now, $erpUserId, $grantBrand, $scopeBranch)
        );
        if ($oldRoleWrite !== '') {
            return array('ok' => false, 'stage' => 'role', 'message' => 'Previous employee/manager roles could not be updated. ' . $oldRoleWrite);
        }
        $existingRole = $this->oneRow($db,
            "SELECT id, branch_id FROM erp_user_roles WHERE user_id=? AND brand_id=? AND module_key='hrms' AND role_id=? AND branch_id=? LIMIT 1 FOR UPDATE",
            'isis', array($erpUserId, $grantBrand, $roleId, $scopeBranch));
        if (!empty($existingRole['id'])) {
            $existingRoleId = (int) $existingRole['id'];
            $roleWrite = $this->run($db,
                "UPDATE erp_user_roles SET status='active', is_primary=1, assigned_by_user_id=?, updated_at=? WHERE id=?",
                'isi', array($actorUserId, $now, $existingRoleId));
        } else {
            $roleWrite = $this->run($db, "INSERT INTO erp_user_roles (user_id, brand_id, branch_id, module_key, role_id, is_primary, status, assigned_by_user_id, assigned_at, created_at, updated_at) VALUES (?, ?, ?, 'hrms', ?, 1, 'active', ?, ?, ?, ?)", 'issiisss', array($erpUserId, $grantBrand, $scopeBranch, $roleId, $actorUserId, $now, $now, $now));
        }
        if ($roleWrite !== '') {
            return array('ok' => false, 'stage' => 'role', 'message' => 'HRMS role could not be saved. ' . $roleWrite);
        }

        $this->checkpointComplete();
        return array('ok' => true, 'stage' => 'ready', 'message' => 'ERP company membership and HRMS access are active.');
    }

    /**
     * Detach only this employee's HRMS grant. Company membership and
     * Owner/Admin grants stay with the previous account.
     */
    public function suspendEmployeeScopedHrmsGrant(\mysqli $db, int $factorUserId, $erpBrandId, int $actorUserId): array
    {
        if ($factorUserId <= 0 || \App\Services\HRMS\FactorOrganizationKey::id($erpBrandId) === '') {
            return array('ok' => true, 'stage' => 'skipped', 'message' => 'No previous employee grant to detach.');
        }
        $proof = (new ErpFactorIdentityVerifier())->verify($factorUserId);
        if (empty($proof['verified'])) {
            return array('ok' => true, 'stage' => 'skipped', 'message' => 'Previous identity is not a verified Factor user.');
        }
        $user = $this->oneRow($db, "SELECT id FROM erp_users WHERE id=? AND status='active' LIMIT 1", 'i', array($factorUserId));
        $erpUserId = (int) ($user['id'] ?? 0);
        if ($erpUserId <= 0) {
            return array('ok' => true, 'stage' => 'skipped', 'message' => 'Previous identity has no ERP user.');
        }
        $grantBrand = \App\Services\ERP\CanonicalBrandId::grantBrandKey($erpBrandId);
        if ($grantBrand === '') {
            return array('ok' => false, 'stage' => 'brand', 'message' => 'Canonical Brand ID was not found. Previous access was not changed.');
        }
        $privilegedGrant = $this->oneRow($db,
            "SELECT id FROM erp_user_module_access WHERE user_id=? AND brand_id=? AND module_key='hrms' AND access_status='active' AND access_level IN ('owner','admin') LIMIT 1",
            'is', array($erpUserId, $grantBrand));
        $privilegedRole = $this->oneRow($db,
            "SELECT ur.id FROM erp_user_roles ur JOIN erp_roles r ON r.id=ur.role_id WHERE ur.user_id=? AND ur.brand_id=? AND ur.module_key='hrms' AND ur.status='active' AND r.role_key NOT IN ('employee','hrms_employee','manager','hrms_manager','department_manager') LIMIT 1",
            'is', array($erpUserId, $grantBrand));
        if ($privilegedGrant || $privilegedRole) {
            return array('ok'=>false, 'stage'=>'privileged', 'message'=>'This identity has independent privileged HRMS access. Review it in ERP Roles & Permissions before relinking.');
        }
        $now = date('Y-m-d H:i:s');
        $grant = $this->run(
            $db,
            "UPDATE erp_user_module_access SET access_status='suspended', updated_by_user_id=?, updated_at=?
             WHERE user_id=? AND brand_id=? AND module_key='hrms' AND access_level IN ('viewer','restricted','operator','manager')",
            'isis',
            array($actorUserId, $now, $erpUserId, $grantBrand)
        );
        $roles = $this->run(
            $db,
            "UPDATE erp_user_roles ur JOIN erp_roles r ON r.id=ur.role_id
             SET ur.status='inactive', ur.is_primary=0, ur.updated_at=?
             WHERE ur.user_id=? AND ur.brand_id=? AND ur.module_key='hrms'
               AND r.role_key IN ('employee','hrms_employee','manager','hrms_manager','department_manager')",
            'sis',
            array($now, $erpUserId, $grantBrand)
        );
        if ($grant !== '' || $roles !== '') {
            return array('ok' => false, 'stage' => 'detach', 'message' => 'Previous employee HRMS access could not be detached.');
        }
        return array('ok' => true, 'stage' => 'detached', 'message' => 'Previous employee HRMS access was detached.');
    }

    /** Portable result reader for PHP 7.4 installations without mysqlnd/get_result(). */
    private function statementRows(\mysqli_stmt $stmt): array
    {
        $rows = array();
        if (function_exists('mysqli_stmt_get_result')) {
            $result = $stmt->get_result();
            if ($result instanceof \mysqli_result) {
                $rows = $result->fetch_all(MYSQLI_ASSOC);
                $result->free();
                return $rows;
            }
        }
        if (!$stmt->store_result()) {
            throw new \RuntimeException('ERP access result buffering failed.');
        }
        $meta = $stmt->result_metadata();
        if (!$meta) { return $rows; }
        $fields = array();
        $row = array();
        $bind = array();
        while ($field = $meta->fetch_field()) {
            $fields[] = $field->name;
            $row[$field->name] = null;
            $bind[] = &$row[$field->name];
        }
        $meta->free();
        if ($bind) {
            call_user_func_array(array($stmt, 'bind_result'), $bind);
            while ($stmt->fetch()) {
                $copy = array();
                foreach ($fields as $field) { $copy[$field] = $row[$field]; }
                $rows[] = $copy;
            }
        }
        return $rows;
    }

    /** Fetch a complete branch-scoped set; executed inside the caller's transaction. */
    private function allRows(\mysqli $db, string $sql, string $types, array $params): array
    {
        $stmt = $this->observed('prepare', $db, function () use ($db, $sql) { return $db->prepare($sql); });
        if (!$stmt) { throw new \RuntimeException('ERP access scope query could not be prepared.'); }
        $this->bind($stmt, $types, $params);
        if (!$this->observed('execute', $stmt, function () use ($stmt) { return $stmt->execute(); })) {
            $message = (string) $stmt->error;
            $stmt->close();
            throw new \RuntimeException('ERP access scope query failed: ' . $message);
        }
        $rows = $this->observed('lookup', $stmt, function () use ($stmt) { return $this->statementRows($stmt); });
        $stmt->close();
        return $rows;
    }

    /**
     * @param array<int,mixed> $params
     */
    private function oneRow(\mysqli $db, string $sql, string $types, array $params): array
    {
        $stmt = $this->observed('prepare', $db, function () use ($db, $sql) { return $db->prepare($sql); });
        if (!$stmt) {
            throw new \RuntimeException('ERP authorization lookup could not be prepared, MySQL errno ' . (int) $db->errno . '.');
        }
        $this->bind($stmt, $types, $params);
        if (!$this->observed('execute', $stmt, function () use ($stmt) { return $stmt->execute(); })) {
            $stmt->close();
            throw new \RuntimeException('ERP authorization lookup failed.');
        }
        $rows = $this->observed('lookup', $stmt, function () use ($stmt) { return $this->statementRows($stmt); });
        $stmt->close();
        return $rows ? $rows[0] : array();
    }

    /**
     * @param array<int,mixed> $params
     */
    private function run(\mysqli $db, string $sql, string $types, array $params): string
    {
        $stmt = $this->observed('prepare', $db, function () use ($db, $sql) { return $db->prepare($sql); });
        if (!$stmt) {
            return 'prepare failed, MySQL errno ' . (int) $db->errno . ', SQLSTATE ' . (string) $db->sqlstate;
        }
        $this->bind($stmt, $types, $params);
        $ok = $this->observed('execute', $stmt, function () use ($stmt) { return $stmt->execute(); });
        $error = $ok ? '' : ('MySQL errno ' . (int) $stmt->errno . ', SQLSTATE ' . (string) $stmt->sqlstate . ': ' . (string) $stmt->error);
        $stmt->close();
        return $error;
    }

    /**
     * @param array<int,mixed> $params
     */
    private function bind(\mysqli_stmt $stmt, string $types, array $params): void
    {
        if ($types === '' || $params === array()) {
            return;
        }
        $values = array_values($params);
        $count = count($values);
        if ($count !== strlen($types)) {
            throw new \RuntimeException('ERP query parameter binding failed.');
        }
        // PHP 7.4 bind_param requires real variables in this function. Binding
        // through a closure makes it warn, and CodeIgniter's strict mysqli
        // reporting turns that warning into an HTTP 500.
        $ok = false;
        switch ($count) {
            case 1: $ok = $stmt->bind_param($types, $values[0]); break;
            case 2: $ok = $stmt->bind_param($types, $values[0], $values[1]); break;
            case 3: $ok = $stmt->bind_param($types, $values[0], $values[1], $values[2]); break;
            case 4: $ok = $stmt->bind_param($types, $values[0], $values[1], $values[2], $values[3]); break;
            case 5: $ok = $stmt->bind_param($types, $values[0], $values[1], $values[2], $values[3], $values[4]); break;
            case 6: $ok = $stmt->bind_param($types, $values[0], $values[1], $values[2], $values[3], $values[4], $values[5]); break;
            case 7: $ok = $stmt->bind_param($types, $values[0], $values[1], $values[2], $values[3], $values[4], $values[5], $values[6]); break;
            case 8: $ok = $stmt->bind_param($types, $values[0], $values[1], $values[2], $values[3], $values[4], $values[5], $values[6], $values[7]); break;
        }
        if (!$ok) {
            throw new \RuntimeException('ERP query parameter binding failed.');
        }
    }

    /**
     * @return array{success:bool,erp_user_id:int,already_existed:bool,modules:array,message:string}
     */
    protected function fail(string $message): array
    {
        return array(
            'success' => false,
            'erp_user_id' => 0,
            'already_existed' => false,
            'modules' => array(),
            'message' => $message,
        );
    }
}
