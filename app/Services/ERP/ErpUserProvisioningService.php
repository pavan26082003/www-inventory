<?php

namespace App\Services\Erp;

use App\Models\Erp\ErpUserModel;
use App\Models\Erp\ErpUserModuleAccessModel;
use App\Services\Factor\FactorIdentityVerificationService;
use App\Services\Factor\FactorMembershipVerificationService;
use Config\ERP_Database;

/**
 * Universal Factor → ERP user provisioning with Control Center policy gates.
 * Factor identity/membership alone never authorize module grants.
 * PHP 7.4.33 compatible.
 */
class ErpUserProvisioningService
{
    /** @var FactorIdentityVerificationService */
    protected $identity;
    /** @var FactorMembershipVerificationService */
    protected $membership;
    /** @var ErpControlCenterPolicyClient */
    protected $cc;
    /** @var ErpUserModel */
    protected $users;
    /** @var ErpUserModuleAccessModel */
    protected $grants;

    public function __construct(
        FactorIdentityVerificationService $identity = null,
        FactorMembershipVerificationService $membership = null,
        ErpControlCenterPolicyClient $cc = null,
        ErpUserModel $users = null,
        ErpUserModuleAccessModel $grants = null
    ) {
        $this->identity = $identity ?: new FactorIdentityVerificationService();
        $this->membership = $membership ?: new FactorMembershipVerificationService();
        $this->cc = $cc ?: new ErpControlCenterPolicyClient();
        $this->users = $users ?: new ErpUserModel();
        $this->grants = $grants ?: new ErpUserModuleAccessModel();
    }

    public function provision(array $input)
    {
        $factorUserId = (int) ($input['factor_user_id'] ?? $input['external_user_id'] ?? $input['user_id'] ?? 0);
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        $moduleKey = strtolower(trim((string) ($input['module_key'] ?? $input['module'] ?? 'finance')));
        $accessLevel = $this->normalizeAccessLevel($input['access_level'] ?? 'viewer');
        $branchId = trim((string) ($input['branch_id'] ?? $input['branch_code'] ?? ''));
        $actorUserId = (int) ($input['actor_user_id'] ?? $input['requested_by_user_id'] ?? 0);
        $brandId = strtoupper(trim((string) ($input['brand_id'] ?? $input['brand_code'] ?? '')));
        $companyId = (int) ($input['company_id'] ?? 0);

        if ($brandId === '' && $companyId > 0) {
            $brandId = $this->resolveBrandFromTenant($moduleKey, $companyId);
        }

        $pendingBase = array(
            'factor_user_id' => $factorUserId,
            'email' => $email,
            'module_key' => $moduleKey,
            'branch_id' => $branchId,
            'company_id' => $companyId,
            'actor_user_id' => $actorUserId,
            'brand_id' => $brandId,
            'access_level' => $accessLevel,
            'idempotency_key' => (string) ($input['idempotency_key'] ?? ''),
        );

        if ($factorUserId <= 0 && $email === '') {
            return $this->deny('Factor user mismatch: factor_user_id or email is required.', 'access_denied_missing_factor_identity');
        }
        if ($actorUserId <= 0) {
            return $this->deny('Acting administrator is required. Possession of an ERP module API key alone cannot grant module access.', 'access_denied_missing_acting_administrator', 403);
        }
        if ($brandId === '') {
            return $this->deny('Brand mismatch: brand_id is required.', 'access_denied_missing_brand');
        }

        $factorUser = $this->identity->lookup($factorUserId, $email);
        if (empty($factorUser['exists'])) {
            return $this->deny('Factor user mismatch: account was not found.', 'access_denied_factor_user_not_found');
        }
        $factorUserId = (int) $factorUser['id'];
        $pendingBase['factor_user_id'] = $factorUserId;
        if (!$this->identity->isVerified($factorUser)) {
            return $this->deny('Factor user mismatch: account is not verified/active.', 'access_denied_factor_user_not_verified', 422, array('factor_user' => $factorUser));
        }

        if (!$this->membership->isBrandActive($brandId)) {
            return $this->deny('Brand mismatch: brand is not active.', 'access_denied_brand_inactive');
        }

        $member = $this->membership->check($factorUserId, $brandId, $branchId);
        if (empty($member['belongs'])) {
            $reason = ($branchId !== '' && empty($member['branch'])) ? 'access_denied_branch_mismatch' : 'access_denied_brand_mismatch';
            return $this->deny(
                $reason === 'access_denied_branch_mismatch'
                    ? 'Branch mismatch: Factor user is not in the selected branch.'
                    : 'Brand mismatch: Factor user does not belong to the selected brand.',
                $reason,
                422,
                array('membership' => $member)
            );
        }

        $actor = $this->membership->check($actorUserId, $brandId, '');
        if (empty($actor['belongs']) || strtolower((string) ($actor['relationship'] ?? '')) !== 'owner') {
            return $this->deny('Unauthorized Owner/Admin: acting user is not the brand owner.', 'access_denied_unauthorized_acting_administrator', 403, array('actor_membership' => $actor));
        }

        // Control Center authoritative entitlement — no Factor module_access fallback.
        $entitlement = $this->cc->checkModuleEntitlement($brandId, $moduleKey, $branchId);
        if (!empty($entitlement['blocked'])) {
            return $this->pending($pendingBase, (string) $entitlement['blocker'], $entitlement);
        }
        if (empty($entitlement['allowed'])) {
            return $this->pending($pendingBase, (string) ($entitlement['blocker'] ?: 'Subscription or module entitlement unavailable.'), $entitlement);
        }

        $canGrant = $this->cc->canGrantAccess($brandId, $moduleKey, $factorUserId, $branchId, 'grant');
        if (!empty($canGrant['blocked'])) {
            // Entitlement succeeded with session, but can-grant also needs session.
            // If blocked separately, still fail closed for grant authority.
            return $this->pending($pendingBase, (string) $canGrant['blocker'], array('entitlement' => $entitlement, 'can_grant' => $canGrant));
        }
        if (empty($canGrant['allowed']) && !empty($canGrant['checked'])) {
            return $this->deny((string) ($canGrant['blocker'] ?: 'Acting administrator cannot grant access.'), 'access_denied_unauthorized_acting_administrator', 403, array('can_grant' => $canGrant));
        }

        $existing = $this->grants->findGrant($factorUserId, $brandId, $moduleKey);
        $upsert = $this->users->upsertFromFactor($factorUserId, $factorUser);
        if (empty($upsert['success'])) {
            return $this->deny((string) ($upsert['message'] ?? 'ERP user upsert failed.'), 'access_denied_module_access_write_failed', 500);
        }
        $err = $this->grants->upsertGrant($factorUserId, $brandId, $branchId, $moduleKey, $accessLevel, $actorUserId, 'active');
        if ($err !== '') {
            return $this->deny('ERP user saved but module access failed: ' . $err, 'access_denied_module_access_write_failed', 500);
        }

        $already = !empty($upsert['already_existed']) || (!empty($existing['id']) && strtolower((string) ($existing['access_status'] ?? '')) === 'active');
        return array(
            'success' => true,
            'http_status' => 200,
            'message' => $already ? 'ERP module user already provisioned (idempotent).' : 'ERP module user provisioned.',
            'data' => array(
                'erp_user_id' => $factorUserId,
                'factor_user_id' => $factorUserId,
                'external_user_id' => $factorUserId,
                'already_existed' => $already,
                'duplicate_provision' => $already,
                'provisioning_status' => 'active',
                'granted' => true,
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'module_key' => $moduleKey,
                'access_level' => $accessLevel,
                'access_status' => 'active',
                'actor_user_id' => $actorUserId,
                'control_center' => array(
                    'entitlement' => $entitlement,
                    'can_grant' => $canGrant,
                ),
                'factor_user' => array(
                    'id' => $factorUserId,
                    'email' => (string) ($factorUser['email'] ?? ''),
                    'display_name' => (string) ($factorUser['display_name'] ?? ''),
                    'identity_status' => (string) ($factorUser['identity_status'] ?? ''),
                ),
            ),
        );
    }

    protected function resolveBrandFromTenant($moduleKey, $companyId)
    {
        try {
            $db = ERP_Database::connect();
            $companyStr = (string) ((int) $companyId);
            $stmt = $db->prepare("SELECT brand_id FROM erp_module_tenant_links WHERE module_key = ? AND module_company_id = ? AND status = 'active' LIMIT 1");
            if (!$stmt) {
                return '';
            }
            $stmt->bind_param('ss', $moduleKey, $companyStr);
            $stmt->execute();
            $res = $stmt->get_result();
            $row = $res ? $res->fetch_assoc() : array();
            $stmt->close();
            $linked = trim((string) ($row['brand_id'] ?? ''));
            if ($linked !== '' && !ctype_digit($linked)) {
                return strtoupper($linked);
            }
            $guess = $db->prepare("SELECT brand_id FROM erp_user_module_access WHERE module_key = ? AND brand_id REGEXP '^[A-Z]' ORDER BY id DESC LIMIT 1");
            if ($guess) {
                $guess->bind_param('s', $moduleKey);
                $guess->execute();
                $gres = $guess->get_result();
                $grow = $gres ? $gres->fetch_assoc() : array();
                $guess->close();
                if (!empty($grow['brand_id'])) {
                    return strtoupper((string) $grow['brand_id']);
                }
            }
            return strtoupper($linked);
        } catch (\Throwable $e) {
            return '';
        }
    }

    protected function normalizeAccessLevel($level)
    {
        $level = strtolower(trim((string) $level));
        $allowed = array('owner', 'admin', 'manager', 'operator', 'viewer', 'restricted');
        return in_array($level, $allowed, true) ? $level : 'viewer';
    }

    protected function deny($message, $reason, $http = 422, array $extra = array())
    {
        return array(
            'success' => false,
            'http_status' => $http,
            'message' => $message,
            'data' => array_merge(array(
                'granted' => false,
                'provisioning_status' => 'failed',
                'denial_reason' => $reason,
            ), $extra),
        );
    }

    protected function pending(array $payload, $message, array $meta = array())
    {
        $mirId = 0;
        try {
            $db = ERP_Database::connect();
            $now = date('Y-m-d H:i:s');
            $factorUserId = (int) ($payload['factor_user_id'] ?? 0);
            $moduleKey = (string) ($payload['module_key'] ?? 'finance');
            $branchId = (string) ($payload['branch_id'] ?? '');
            $actor = (int) ($payload['actor_user_id'] ?? 0);
            $idem = trim((string) ($payload['idempotency_key'] ?? ''));
            if ($idem === '') {
                $idem = 'pending-provision-' . md5($factorUserId . '|' . ($payload['brand_id'] ?? '') . '|' . $moduleKey . '|' . $actor);
            }
            $find = $db->prepare('SELECT id FROM erp_module_integration_requests WHERE idempotency_key = ? LIMIT 1');
            if ($find) {
                $find->bind_param('s', $idem);
                $find->execute();
                $fres = $find->get_result();
                $frow = $fres ? $fres->fetch_assoc() : array();
                $find->close();
                $mirId = (int) ($frow['id'] ?? 0);
            }
            if ($mirId <= 0) {
                $requestKey = 'provision_pending_' . $factorUserId . '_' . $moduleKey;
                $payloadJson = json_encode(array_merge($payload, $meta, array('pending_reason' => $message)));
                $errorMessage = substr((string) $message, 0, 500);
                $ins = $db->prepare("INSERT INTO erp_module_integration_requests (request_id, brand_id, branch_id, source_module, target_module, request_key, request_status, payload_json, created_by_user_id, created_at, idempotency_key, request_type, updated_at, error_message) VALUES (0, 0, ?, 'finance', 'erp', ?, 'pending', ?, ?, ?, ?, 'module_user_provision_pending', ?, ?)");
                if ($ins) {
                    $ins->bind_param('sssissss', $branchId, $requestKey, $payloadJson, $actor, $now, $idem, $now, $errorMessage);
                    if ($ins->execute()) {
                        $mirId = (int) $ins->insert_id;
                    }
                    $ins->close();
                }
            }
        } catch (\Throwable $e) {
            // pending response still returned
        }

        return array(
            'success' => false,
            'http_status' => 422,
            'message' => $message,
            'data' => array_merge(array(
                'provisioning_status' => 'pending',
                'granted' => false,
                'erp_module_access_written' => false,
                'integration_request_id' => $mirId,
                'retry_allowed' => true,
                'denial_reason' => (string) ($meta['denial_reason'] ?? 'access_denied_control_center_entitlement_blocked'),
                'control_center' => $meta,
                'factor_membership_note' => 'Factor identity/membership verified brand/branch belonging only and were NOT used to authorize module access.',
            ), $payload),
        );
    }
}
