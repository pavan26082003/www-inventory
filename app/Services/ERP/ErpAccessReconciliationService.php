<?php

namespace App\Services\Erp;

use App\Models\Erp\ErpUserModuleAccessModel;
use App\Services\Factor\FactorMembershipVerificationService;
use Config\Finance_Database;

/**
 * Suspend ERP (and optionally Finance-local) access when brand/module/user is disabled.
 * Does not delete employees, roles, permissions, or grant rows.
 * PHP 7.4.33 compatible.
 */
class ErpAccessReconciliationService
{
    /** @var ErpUserModuleAccessModel */
    protected $grants;
    /** @var FactorMembershipVerificationService */
    protected $membership;
    /** @var ErpControlCenterPolicyClient */
    protected $cc;

    public function __construct(
        ErpUserModuleAccessModel $grants = null,
        FactorMembershipVerificationService $membership = null,
        ErpControlCenterPolicyClient $cc = null
    ) {
        $this->grants = $grants ?: new ErpUserModuleAccessModel();
        $this->membership = $membership ?: new FactorMembershipVerificationService();
        $this->cc = $cc ?: new ErpControlCenterPolicyClient();
    }

    /**
     * Scenario A/B/C sync.
     * $scope: brand_id required; module_key optional; user_id optional.
     * $reason: brand_disabled|module_disabled|user_disabled|manual_reconcile
     */
    public function suspendAccess(array $scope, $reason = 'manual_reconcile', $actorUserId = 0)
    {
        $brandId = strtoupper(trim((string) ($scope['brand_id'] ?? $scope['brand_code'] ?? '')));
        $moduleKey = strtolower(trim((string) ($scope['module_key'] ?? $scope['module'] ?? '')));
        $userId = (int) ($scope['user_id'] ?? $scope['factor_user_id'] ?? 0);
        $actorUserId = (int) $actorUserId;
        $reason = strtolower(trim((string) $reason));

        if ($brandId === '') {
            return array('success' => false, 'message' => 'brand_id is required.', 'denial_reason' => 'access_denied_missing_brand');
        }

        // Prefer Factor brand status for brand_disabled (Factor-owned brands table).
        if ($reason === 'brand_disabled' || $reason === 'auto') {
            $brand = $this->membership->brandStatus($brandId);
            $status = strtolower((string) ($brand['status'] ?? ''));
            if (!empty($brand['id']) && $status === 'active' && $reason === 'brand_disabled') {
                return array(
                    'success' => false,
                    'message' => 'Brand is still active in Factor; refusing brand-wide suspension.',
                    'denial_reason' => 'access_denied_brand_still_active',
                    'brand' => $brand,
                );
            }
            if ($reason === 'auto' && !empty($brand['id']) && $status !== 'active') {
                $reason = 'brand_disabled';
                $moduleKey = ''; // entire brand
            }
        }

        // Module disable confirmation via Control Center when possible.
        if ($reason === 'module_disabled' && $moduleKey !== '') {
            $ent = $this->cc->checkModuleEntitlement($brandId, $moduleKey, (string) ($scope['branch_id'] ?? ''));
            if (!empty($ent['blocked'])) {
                return array(
                    'success' => false,
                    'pending' => true,
                    'message' => (string) $ent['blocker'],
                    'denial_reason' => 'access_denied_control_center_entitlement_blocked',
                    'control_center' => $ent,
                    'note' => 'Suspension of module grants for entitlement loss requires Control Center entitlement confirmation or an authorized explicit sync with reason=module_disabled after CC session validation.',
                );
            }
            if (!empty($ent['allowed'])) {
                return array(
                    'success' => false,
                    'message' => 'Control Center still reports the brand as entitled to this module; refusing suspension.',
                    'denial_reason' => 'access_denied_module_still_entitled',
                    'control_center' => $ent,
                );
            }
        }

        $affected = $this->grants->suspendScope($brandId, $moduleKey, $userId, $actorUserId);
        $finance = $this->syncFinanceLocalInactive($brandId, $moduleKey, $userId);

        return array(
            'success' => true,
            'message' => 'Access suspended without deleting employees, roles, permissions, or grant rows.',
            'data' => array(
                'brand_id' => $brandId,
                'module_key' => $moduleKey,
                'user_id' => $userId,
                'reason' => $reason,
                'erp_grants_suspended' => $affected,
                'finance_local' => $finance,
                'deleted' => false,
            ),
        );
    }

    /**
     * Reconcile active ERP grants against Factor brand status (+ CC entitlement when session present).
     */
    public function reconcileBrand($brandId, $moduleKey = '', $actorUserId = 0)
    {
        $brandId = strtoupper(trim((string) $brandId));
        $moduleKey = strtolower(trim((string) $moduleKey));
        $brand = $this->membership->brandStatus($brandId);
        if (empty($brand['id'])) {
            return array('success' => false, 'message' => 'Brand not found in Factor.', 'denial_reason' => 'access_denied_brand_not_found');
        }

        $status = strtolower((string) ($brand['status'] ?? ''));
        if ($status !== 'active') {
            return $this->suspendAccess(array('brand_id' => $brandId), 'brand_disabled', $actorUserId);
        }

        if ($moduleKey === '') {
            return array(
                'success' => true,
                'message' => 'Brand is active; no brand-wide suspension applied. Pass module_key to reconcile module entitlement.',
                'data' => array('brand_id' => $brandId, 'brand_status' => $status, 'erp_grants_suspended' => 0),
            );
        }

        $ent = $this->cc->checkModuleEntitlement($brandId, $moduleKey, '');
        if (!empty($ent['blocked'])) {
            return array(
                'success' => false,
                'pending' => true,
                'blocked' => true,
                'message' => (string) $ent['blocker'],
                'denial_reason' => 'access_denied_control_center_entitlement_blocked',
                'control_center' => $ent,
            );
        }
        if (empty($ent['allowed'])) {
            return $this->suspendAccess(array('brand_id' => $brandId, 'module_key' => $moduleKey), 'module_disabled', $actorUserId);
        }

        return array(
            'success' => true,
            'message' => 'Brand active and Control Center reports module entitled; no suspension.',
            'data' => array(
                'brand_id' => $brandId,
                'module_key' => $moduleKey,
                'erp_grants_suspended' => 0,
                'control_center' => $ent,
            ),
        );
    }

    protected function syncFinanceLocalInactive($brandId, $moduleKey, $userId)
    {
        if ($moduleKey !== '' && $moduleKey !== 'finance') {
            return array('updated' => 0, 'skipped' => true, 'reason' => 'not_finance_module');
        }
        try {
            $db = Finance_Database::connect();
            // Map brand → finance company via ERP tenant links when possible.
            $companyId = 1;
            try {
                $erp = \Config\ERP_Database::connect();
                $stmt2 = $erp->prepare("SELECT module_company_id FROM erp_module_tenant_links WHERE module_key = 'finance' AND brand_id = ? AND status = 'active' LIMIT 1");
                if ($stmt2) {
                    $brandRaw = $brandId;
                    $stmt2->bind_param('s', $brandRaw);
                    $stmt2->execute();
                    $r2 = $stmt2->get_result();
                    $row = $r2 ? $r2->fetch_assoc() : array();
                    $stmt2->close();
                    if (!empty($row['module_company_id'])) {
                        $companyId = (int) $row['module_company_id'];
                    }
                }
            } catch (\Throwable $e) {
                // keep company 1
            }

            $now = date('Y-m-d H:i:s');
            if ($userId > 0) {
                $sql = "UPDATE finance_users SET can_login = 0, updated_at = ? WHERE company_id = ? AND (external_user_id = ? OR user_id = ?)";
                $stmt = $db->prepare($sql);
                if ($stmt) {
                    $stmt->bind_param('siii', $now, $companyId, $userId, $userId);
                    $stmt->execute();
                    $affected = (int) $stmt->affected_rows;
                    $stmt->close();
                    return array('updated' => $affected, 'company_id' => $companyId, 'can_login' => 0, 'roles_preserved' => true);
                }
            } else {
                $sql = "UPDATE finance_users SET can_login = 0, updated_at = ? WHERE company_id = ? AND can_login = 1";
                $stmt = $db->prepare($sql);
                if ($stmt) {
                    $stmt->bind_param('si', $now, $companyId);
                    $stmt->execute();
                    $affected = (int) $stmt->affected_rows;
                    $stmt->close();
                    return array('updated' => $affected, 'company_id' => $companyId, 'can_login' => 0, 'roles_preserved' => true);
                }
            }
            return array('updated' => 0, 'company_id' => $companyId, 'can_login' => 0, 'roles_preserved' => true);
        } catch (\Throwable $e) {
            return array('updated' => 0, 'error' => $e->getMessage());
        }
    }
}
