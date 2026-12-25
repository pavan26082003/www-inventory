<?php

namespace App\Services\Erp;

/**
 * Reconcile ERP module grants for Factor brand/branch scope (suspend, never delete).
 * PHP 7.4.33 compatible.
 */
class ErpGrantReconciliationService
{
    /** @var ErpAccessReconciliationService */
    protected $access;

    /** @var ErpIdentityMappingService */
    protected $identity;

    public function __construct(
        ErpAccessReconciliationService $access = null,
        ErpIdentityMappingService $identity = null
    ) {
        $this->access = $access ?: new ErpAccessReconciliationService();
        $this->identity = $identity ?: new ErpIdentityMappingService();
    }

    public function reconcileFinanceScope($factorBrandId, $factorBranchId = '', $reason = 'manual_reconcile', $actorUserId = 0)
    {
        $scopeCheck = $this->identity->normalizeGrantScope($factorBrandId, $factorBranchId);
        if (empty($scopeCheck['ok'])) {
            return array(
                'success' => false,
                'denial_reason' => (string) ($scopeCheck['denial_reason'] ?? 'ERP_BRAND_MISMATCH'),
                'message' => (string) ($scopeCheck['message'] ?? 'Invalid grant scope.'),
            );
        }

        return $this->access->suspendAccess(array(
            'brand_id' => $scopeCheck['brand_id'],
            'branch_id' => $scopeCheck['branch_id'],
            'module_key' => 'finance',
        ), $reason, (int) $actorUserId);
    }
}
