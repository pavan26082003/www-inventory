<?php

namespace App\Services\Factor;

use App\Services\Factor\FactorActorGrid;
use App\Services\Factor\FactorBranchScope;

/**
 * Creates a branch membership in factor_db2.access for an existing Factor user.
 * The acting user must be the brand owner, a Control Center super admin, or an
 * admin/HR person who already has that module on the same branch.
 * An API key is not an actor. This does not create a Factor login, does not
 * change brand ownership, and does not grant a module by itself.
 * PHP 7.4 compatible.
 */
class FactorMembershipOnboardingService
{
    /** @var FactorAuthorizationService */
    private $auth;

    public function __construct(FactorAuthorizationService $auth = null)
    {
        $this->auth = $auth ?: new FactorAuthorizationService();
    }

    /**
     * @param array<string,mixed> $options
     */
    public function mayOnboard($actorUserId, $brandId, $branchId = '', $moduleKey = '', array $options = array())
    {
        $actorUserId = (int) $actorUserId;
        $brandKey = CanonicalBrandId::grantBrandKey($brandId);
        $branchKey = FactorBranchId::normalize($branchId);
        $moduleKey = $this->auth->normalizeModuleKey($moduleKey);
        if ($actorUserId <= 0 || $brandKey === '') {
            return false;
        }
        if ($this->auth->isBrandOwner($actorUserId, $brandKey) || $this->auth->isControlCenterSuperAdmin($actorUserId)) {
            return true;
        }
        if ($branchKey === '' || $moduleKey === '' || !$this->localAdminRequested($options)) {
            return false;
        }
        $decision = $this->auth->authorizeModule($actorUserId, $brandKey, $branchKey, $moduleKey);
        return !empty($decision['allowed']);
    }

    /**
     * @param array<string,mixed> $options
     * @return array{ok:bool,changed:bool,reason_code:string,message:string,access_id:int}
     */
    public function ensureBranchMembership($actorUserId, $targetUserId, $brandId, $branchId, array $options = array())
    {
        $actorUserId = (int) $actorUserId;
        $targetUserId = (int) $targetUserId;
        $brandKey = CanonicalBrandId::grantBrandKey($brandId);
        $branchKey = FactorBranchId::normalize($branchId);
        $moduleKey = $this->auth->normalizeModuleKey(isset($options['module_key']) ? $options['module_key'] : '');

        $fail = function ($code, $message) {
            return array(
                'ok' => false,
                'changed' => false,
                'reason_code' => $code,
                'message' => $message,
                'access_id' => 0,
            );
        };

        if ($actorUserId <= 0 || $targetUserId <= 0 || $brandKey === '' || $branchKey === '') {
            return $fail('INVALID_INPUT', 'Actor, Factor user, brand, and branch are required.');
        }
        if ($actorUserId === $targetUserId) {
            return $fail('ACTOR_FORBIDDEN', 'An administrator cannot add their own account to the brand.');
        }
        if (!$this->identityUsable($actorUserId)) {
            return $fail('ACTOR_UNVERIFIED', 'Acting administrator Factor account is not active.');
        }
        if (!$this->identityUsable($targetUserId)) {
            return $fail('TARGET_UNVERIFIED', 'That Factor account is not registered or cannot be used.');
        }
        if (!$this->mayOnboard($actorUserId, $brandKey, $branchKey, $moduleKey, $options)) {
            return $fail('ACTOR_FORBIDDEN', 'Only the brand owner or an admin/HR member of this module can add a user.');
        }
        if (!$this->auth->branchIsActiveInBrand($brandKey, $branchKey)) {
            return $fail('BRANCH_NOT_ACTIVE', 'That branch is not an active branch of this brand.');
        }

        $existing = $this->auth->selectMembershipRow($targetUserId, $brandKey, $branchKey);
        if ($existing !== null) {
            $status = strtolower((string) ($existing['access_status'] ?? ''));
            if ($status === 'active' && $this->auth->membershipCoversBranch($existing['branch_id'] ?? '', $branchKey)) {
                return array(
                    'ok' => true,
                    'changed' => false,
                    'reason_code' => 'MEMBERSHIP_EXISTS',
                    'message' => 'This user is already a member of the brand for this branch.',
                    'access_id' => (int) ($existing['id'] ?? 0),
                );
            }
            if (in_array($status, array('inactive', 'suspended', 'disabled'), true)) {
                return $fail('MEMBERSHIP_SUSPENDED', 'This membership is suspended. Restore it in Control Center before adding the module.');
            }
            if ($status === 'removed') {
                return $fail('MEMBERSHIP_REMOVED', 'This membership was removed. Restore it in Control Center before adding the module.');
            }
        }

        $isOwner = $this->auth->isBrandOwner($actorUserId, $brandKey) || $this->auth->isControlCenterSuperAdmin($actorUserId);
        if (!$isOwner && $this->auth->hasBrandMembership($targetUserId, $brandKey)) {
            return $fail('BRANCH_SCOPE_DENIED', 'This user already belongs to another branch. Only the brand owner can add another branch.');
        }

        $db = FactorConnection::mysqli();
        $branchStore = FactorBranchScope::encodeList(array($branchKey));
        $actorGrid = FactorActorGrid::forUserId($actorUserId);
        $targetGrid = FactorActorGrid::forUserId($targetUserId);
        $stmt = $db->prepare(
            "INSERT INTO `access`
                (brand_id, branch_id, user_id, grid_id, access_status, module_access, created_by, updated_by, updated_at)
             VALUES (?, ?, ?, ?, 'active', '[]', ?, ?, NOW())"
        );
        if (!$stmt) {
            return $fail('FACTOR_UNAVAILABLE', 'Factor membership could not be prepared.');
        }
        $stmt->bind_param('ssisss', $brandKey, $branchStore, $targetUserId, $targetGrid, $actorGrid, $actorGrid);
        $ok = $stmt->execute();
        $errno = (int) $stmt->errno;
        $accessId = (int) $stmt->insert_id;
        $stmt->close();
        if (!$ok) {
            if ($errno === 1062) {
                return array(
                    'ok' => true,
                    'changed' => false,
                    'reason_code' => 'MEMBERSHIP_EXISTS',
                    'message' => 'This user is already a member of the brand for this branch.',
                    'access_id' => 0,
                );
            }
            return $fail('FACTOR_UNAVAILABLE', 'Factor membership could not be saved.');
        }

        return array(
            'ok' => true,
            'changed' => true,
            'reason_code' => 'MEMBERSHIP_CREATED',
            'message' => 'Factor brand membership was created for this branch.',
            'access_id' => $accessId,
        );
    }

    /**
     * @param array<string,mixed> $options
     */
    private function localAdminRequested(array $options)
    {
        return !empty($options['module_admin_local'])
            || !empty($options['hrms_admin_local'])
            || !empty($options['finance_admin_local'])
            || !empty($options['sales_crm_admin_local'])
            || !empty($options['inventory_admin_local']);
    }

    private function identityUsable($userId)
    {
        $row = (new FactorIdentityVerificationService())->lookup((int) $userId);
        return (new FactorIdentityVerificationService())->isVerified(is_array($row) ? $row : array());
    }
}
