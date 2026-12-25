<?php

namespace App\Services\Factor;

use App\Services\Factor\FactorActorGrid;
use App\Services\Factor\FactorBranchScope;

/**
 * Atomic, idempotent grant/revoke of a single module key in access.module_access.
 * Preserves unrelated module assignments. Audits to access_module_audit when present.
 * PHP 7.4 compatible.
 */
class FactorModuleAccessMutator
{
    /** @var FactorAuthorizationService */
    private $auth;

    public function __construct(FactorAuthorizationService $auth = null)
    {
        $this->auth = $auth ?: new FactorAuthorizationService();
    }

    /**
     * @return array{ok:bool,message:string,modules:array<int,string>,changed:bool,reason_code:string}
     */
    public function grantModule($actorUserId, $targetUserId, $brandId, $moduleKey, $branchId = '', $options = array())
    {
        return $this->mutate($actorUserId, $targetUserId, $brandId, $moduleKey, $branchId, 'grant', $options);
    }

    /**
     * @return array{ok:bool,message:string,modules:array<int,string>,changed:bool,reason_code:string}
     */
    public function revokeModule($actorUserId, $targetUserId, $brandId, $moduleKey, $branchId = '', $options = array())
    {
        return $this->mutate($actorUserId, $targetUserId, $brandId, $moduleKey, $branchId, 'revoke', $options);
    }

    /**
     * @param array<string,mixed> $options
     * @return array{ok:bool,message:string,modules:array<int,string>,changed:bool,reason_code:string}
     */
    private function mutate($actorUserId, $targetUserId, $brandId, $moduleKey, $branchId, $action, array $options)
    {
        $actorUserId = (int) $actorUserId;
        $targetUserId = (int) $targetUserId;
        $brandKey = CanonicalBrandId::grantBrandKey($brandId);
        $branchKey = FactorBranchId::normalize($branchId);
        $moduleKey = $this->auth->normalizeModuleKey($moduleKey);
        $delegatedModule = isset($options['delegated_module'])
            ? $this->auth->normalizeModuleKey($options['delegated_module'])
            : '';

        $fail = function ($code, $message, $modules = array()) {
            return array(
                'ok' => false,
                'message' => $message,
                'modules' => $modules,
                'changed' => false,
                'reason_code' => $code,
            );
        };

        if ($actorUserId <= 0 || $targetUserId <= 0 || $brandKey === '' || $moduleKey === '') {
            return $fail('INVALID_INPUT', 'Actor, target, brand, and module are required.');
        }

        $actorProof = (new FactorIdentityProof())->verify($actorUserId);
        $targetProof = (new FactorIdentityProof())->verify($targetUserId);
        if (empty($actorProof['verified'])) {
            return $fail('ACTOR_UNVERIFIED', 'Acting Factor identity is not verified.');
        }
        if (empty($targetProof['verified'])) {
            return $fail('TARGET_UNVERIFIED', 'Target Factor identity is not verified.');
        }

        $isCcAdmin = $this->auth->isControlCenterSuperAdmin($actorUserId);
        $isOwner = $this->auth->isBrandOwner($actorUserId, $brandKey);
        $hrmsAdminLocal = !empty($options['hrms_admin_local']);
        $inventoryAdminLocal = !empty($options['inventory_admin_local']);
        $financeAdminLocal = !empty($options['finance_admin_local']) || !empty($options['module_admin_local']);
        $salesCrmAdminLocal = !empty($options['sales_crm_admin_local']) || !empty($options['module_admin_local']);
        $onboardingAdmin = !empty($options['onboarding_admin']);
        $delegatedModules = array('hrms', 'inventory', 'finance', 'sales_crm');
        if (!$isCcAdmin && !$isOwner) {
            $hrmsDelegated = $delegatedModule !== '' && $delegatedModule === $moduleKey && $moduleKey === 'hrms' && $hrmsAdminLocal;
            $inventoryDelegated = $delegatedModule !== '' && $delegatedModule === $moduleKey && $moduleKey === 'inventory' && $inventoryAdminLocal;
            $financeDelegated = $delegatedModule !== '' && $delegatedModule === $moduleKey && $moduleKey === 'finance' && $financeAdminLocal;
            $salesCrmDelegated = $delegatedModule !== '' && $delegatedModule === $moduleKey && $moduleKey === 'sales_crm' && $salesCrmAdminLocal;
            $delegatedOk = false;
            if ($hrmsDelegated) {
                $delegatedOk = $this->auth->actorMayManageHrmsAccess($actorUserId, $brandKey, $branchKey, array(
                    'hrms_admin_local' => true,
                ));
            } elseif ($inventoryDelegated) {
                $delegatedOk = $this->auth->actorMayManageInventoryAccess($actorUserId, $brandKey, $branchKey, array(
                    'inventory_admin_local' => true,
                ));
            } elseif ($financeDelegated) {
                $delegatedOk = $this->auth->actorMayManageFinanceAccess($actorUserId, $brandKey, $branchKey, array(
                    'finance_admin_local' => true,
                ));
            } elseif ($salesCrmDelegated) {
                $delegatedOk = $this->auth->actorMayManageSalesCrmAccess($actorUserId, $brandKey, $branchKey, array(
                    'sales_crm_admin_local' => true,
                ));
            }
            if (!$delegatedOk) {
                $decision = ($onboardingAdmin && $branchKey !== '')
                    ? $this->auth->authorizeModule($actorUserId, $brandKey, $branchKey, $moduleKey)
                    : array('allowed' => false);
                if (empty($decision['allowed'])) {
                    return $fail('ACTOR_FORBIDDEN', 'Only the brand owner or an admin/HR member of this module can add a user.');
                }
            }
        }

        if (!$isCcAdmin && !$isOwner && !in_array($moduleKey, $delegatedModules, true) && !$onboardingAdmin) {
            return $fail('SCOPE_VIOLATION', 'Delegated administrators may only change their own module assignment.');
        }

        if ($branchKey === '' && in_array($moduleKey, $delegatedModules, true) && !$isCcAdmin) {
            return $fail('BRANCH_REQUIRED', 'A concrete Factor branch is required for this module access change.');
        }

        $db = $this->defaultMysqli();
        $db->begin_transaction();
        try {
            $selected = $this->auth->selectMembershipRow($targetUserId, $brandKey, $branchKey);
            if ($selected === null && $this->auth->hasBrandMembership($targetUserId, $brandKey)) {
                $db->rollback();
                return $fail('BRANCH_ACCESS_DENIED', 'Target membership does not cover this branch.', array());
            }
            $row = null;
            if ($selected !== null) {
                $selectedId = (int) ($selected['id'] ?? 0);
                $stmt = $db->prepare(
                    "SELECT id, access_status, branch_id, module_access FROM `access`
                     WHERE id = ? LIMIT 1 FOR UPDATE"
                );
                if (!$stmt) {
                    throw new \RuntimeException('Unable to lock Factor access row.');
                }
                $stmt->bind_param('i', $selectedId);
                $stmt->execute();
                $result = $stmt->get_result();
                $row = $result ? $result->fetch_assoc() : null;
                $stmt->close();
            }

            $modules = $row ? $this->auth->decodeModules($row['module_access'] ?? '') : array();
            $before = $modules;
            $changed = false;
            if ($row !== null && !$isCcAdmin && !$isOwner) {
                // Branch administrators may update only membership that already covers this branch.
                if ($branchKey === '' || !FactorBranchScope::containsBranch($row['branch_id'] ?? '', $branchKey)) {
                    $db->rollback();
                    return $fail(
                        'BRANCH_SCOPE_DENIED',
                        'A branch administrator cannot change another branch membership.',
                        $modules
                    );
                }
            }

            if ($action === 'grant') {
                // Module grants must NEVER create brand membership or expand branch scope.
                if ($row === null) {
                    $db->rollback();
                    return $fail(
                        'MEMBERSHIP_REQUIRED',
                        'Target must already have an authorized Factor company membership before a module can be granted.',
                        array()
                    );
                }

                $status = strtolower((string) ($row['access_status'] ?? ''));
                if (in_array($status, array('inactive', 'suspended'), true)) {
                    $db->rollback();
                    return $fail('MEMBERSHIP_SUSPENDED', 'Target Factor membership is suspended or inactive.', $modules);
                }
                if ($status === 'removed') {
                    $db->rollback();
                    return $fail(
                        'MEMBERSHIP_REMOVED',
                        'Target membership was removed; restore membership through the organization workflow first.',
                        $modules
                    );
                }

                if ($branchKey !== '' && !FactorBranchScope::containsBranch($row['branch_id'] ?? '', $branchKey)) {
                    $db->rollback();
                    return $fail('BRANCH_SCOPE_DENIED', 'Target membership is limited to a different branch.', $modules);
                }
                if ($branchKey === '' && FactorBranchScope::decodeList($row['branch_id'] ?? '') !== array()) {
                    $db->rollback();
                    return $fail('BRANCH_REQUIRED', 'A concrete Factor branch is required for this membership.', $modules);
                }

                if (!in_array($moduleKey, $modules, true)) {
                    $modules[] = $moduleKey;
                    sort($modules);
                    $changed = true;
                }
                if ($changed) {
                    $encoded = json_encode(array_values($modules));
                    $upd = $db->prepare(
                        "UPDATE `access`
                         SET module_access = ?, updated_by = ?, updated_at = NOW()
                         WHERE id = ?"
                    );
                    if (!$upd) {
                        throw new \RuntimeException('Unable to update Factor module access.');
                    }
                    $id = (int) $row['id'];
                    $actorGrid = FactorActorGrid::forUserId($actorUserId);
                    $upd->bind_param('ssi', $encoded, $actorGrid, $id);
                    if (!$upd->execute()) {
                        $err = $upd->error;
                        $upd->close();
                        throw new \RuntimeException($err);
                    }
                    $upd->close();
                }

                // Keep a Control Center row so User access can suspend this module.
                // access.module_access stays the grant; a non-active overlay blocks entry.
                $overlayBranch = FactorBranchScope::encodeList(FactorBranchScope::decodeList($row['branch_id'] ?? ''));
                if ($overlayBranch === '[]' && $branchKey !== '') {
                    $overlayBranch = FactorBranchScope::encodeList(array($branchKey));
                }
                $this->upsertOverlayActive($db, $targetUserId, $brandKey, $overlayBranch, $moduleKey, $actorUserId);
            } else {
                // revoke
                if ($row === null) {
                    $this->writeAudit($db, $actorUserId, $targetUserId, $brandKey, $branchKey, $moduleKey, $action, $before, $modules, false);
                    $db->commit();
                    return array(
                        'ok' => true,
                        'message' => 'Module already absent.',
                        'modules' => array(),
                        'changed' => false,
                        'reason_code' => 'ALREADY_ABSENT',
                    );
                }
                if (in_array($moduleKey, $modules, true)) {
                    $modules = array_values(array_filter($modules, function ($mk) use ($moduleKey) {
                        return $mk !== $moduleKey;
                    }));
                    $changed = true;
                    $encoded = json_encode($modules);
                    $id = (int) $row['id'];
                    $upd = $db->prepare(
                        "UPDATE `access`
                         SET module_access = ?, updated_by = ?, updated_at = NOW()
                         WHERE id = ?"
                    );
                    if (!$upd) {
                        throw new \RuntimeException('Unable to revoke Factor module access.');
                    }
                    $actorGrid = FactorActorGrid::forUserId($actorUserId);
                    $upd->bind_param('ssi', $encoded, $actorGrid, $id);
                    if (!$upd->execute()) {
                        $err = $upd->error;
                        $upd->close();
                        throw new \RuntimeException($err);
                    }
                    $upd->close();
                }
                $this->markOverlayRemoved($db, $targetUserId, $brandKey, $moduleKey, $actorUserId);
            }

            $this->writeAudit($db, $actorUserId, $targetUserId, $brandKey, $branchKey, $moduleKey, $action, $before, $modules, $changed);
            $db->commit();

            return array(
                'ok' => true,
                'message' => $changed ? ('Module ' . $action . ' applied.') : ('No change; module already ' . ($action === 'grant' ? 'assigned' : 'absent') . '.'),
                'modules' => $modules,
                'changed' => $changed,
                'reason_code' => $changed ? 'UPDATED' : 'NOOP',
            );
        } catch (\Throwable $e) {
            $db->rollback();
            log_message('error', 'FactorModuleAccessMutator failed: ' . $e->getMessage());
            return $fail('MUTATION_FAILED', 'Factor module assignment could not be updated.');
        }
    }

    private function upsertOverlayActive($db, $userId, $brandKey, $branchStoreJson, $moduleKey, $actorUserId)
    {
        if (!$this->hasTable($db, 'user_module_access')) {
            return;
        }
        $result = (new FactorModuleAccessService())->applyStoredGrant(
            $actorUserId,
            $userId,
            $brandKey,
            $moduleKey,
            $branchStoreJson,
            'viewer'
        );
        if (empty($result['ok'])) {
            throw new \RuntimeException('Factor module overlay save failed.');
        }
    }

    private function markOverlayRemoved($db, $userId, $brandKey, $moduleKey, $actorUserId)
    {
        if (!$this->hasTable($db, 'user_module_access')) {
            return;
        }
        if (!(new FactorModuleAccessService())->markModuleGrantRemoved($actorUserId, $userId, $brandKey, $moduleKey)) {
            throw new \RuntimeException('Factor module overlay update failed.');
        }
    }

    private function writeAudit($db, $actorId, $targetId, $brandKey, $branchKey, $moduleKey, $action, array $before, array $after, $changed)
    {
        if (!$this->hasTable($db, 'access_module_audit')) {
            return;
        }
        $beforeJson = json_encode(array_values($before));
        $afterJson = json_encode(array_values($after));
        $stmt = $db->prepare(
            "INSERT INTO `access_module_audit`
             (actor_user_id, target_user_id, brand_id, branch_id, module_key, action, modules_before, modules_after, changed, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())"
        );
        if (!$stmt) {
            throw new \RuntimeException('Factor authorization audit could not be prepared: ' . $db->error);
        }
        $changedInt = $changed ? 1 : 0;
        $stmt->bind_param(
            'iissssssi',
            $actorId,
            $targetId,
            $brandKey,
            $branchKey,
            $moduleKey,
            $action,
            $beforeJson,
            $afterJson,
            $changedInt
        );
        if (!$stmt->execute()) {
            $err = $stmt->error;
            $stmt->close();
            throw new \RuntimeException('Factor authorization audit write failed: ' . $err);
        }
        $stmt->close();
    }

    private function hasTable($db, $table)
    {
        $stmt = $db->prepare(
            'SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1'
        );
        if (!$stmt) {
            throw new \RuntimeException('Factor table check could not be prepared.');
        }
        $stmt->bind_param('s', $table);
        if (!$stmt->execute()) {
            $err = $stmt->error;
            $stmt->close();
            throw new \RuntimeException('Factor table check failed: ' . $err);
        }
        $res = $stmt->get_result();
        $ok = $res && $res->fetch_assoc();
        $stmt->close();
        return (bool) $ok;
    }

    private function defaultMysqli()
    {
        $db = \Config\Database::connect();
        if (method_exists($db, 'initialize')) {
            $db->initialize();
        }
        $conn = $db->connID;
        if (!$conn instanceof \mysqli) {
            throw new \RuntimeException('The default database connection is unavailable.');
        }
        return $conn;
    }
}
