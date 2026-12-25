<?php

namespace App\Services\Erp;

/**
 * ERP identity alignment helpers: Factor user id === erp_users.id.
 * Brand/branch on grants must be canonical Factor codes.
 * PHP 7.4.33 compatible.
 */
class ErpIdentityMappingService
{
    /** @var ErpUserModuleAccessModel */
    protected $grants;

    public function __construct(ErpUserModuleAccessModel $grants = null)
    {
        $this->grants = $grants ?: new ErpUserModuleAccessModel();
    }

    public function assertUserIdIsFactorId($erpUserId, $factorUserId)
    {
        $erpUserId = (int) $erpUserId;
        $factorUserId = (int) $factorUserId;
        if ($erpUserId <= 0 || $factorUserId <= 0) {
            return array('ok' => false, 'denial_reason' => 'ERP_USER_IDENTITY_MISMATCH', 'message' => 'Missing user ids.');
        }
        if ($erpUserId !== $factorUserId) {
            return array(
                'ok' => false,
                'denial_reason' => 'ERP_USER_IDENTITY_MISMATCH',
                'message' => 'erp_users.id must equal Factor user id.',
            );
        }
        return array('ok' => true, 'erp_user_id' => $erpUserId, 'factor_user_id' => $factorUserId);
    }

    public function normalizeGrantScope($brandId, $branchId = '')
    {
        $brandId = strtoupper(trim((string) $brandId));
        $branchId = trim((string) $branchId);
        if ($brandId === '' || preg_match('/^[0-9]+$/', $brandId)) {
            return array(
                'ok' => false,
                'denial_reason' => 'ERP_BRAND_MISMATCH',
                'message' => 'ERP grant brand_id must be a canonical Factor brand code, not a numeric legacy id.',
                'brand_id' => $brandId,
                'branch_id' => $branchId,
            );
        }
        // NULL/empty branch is company-wide only when explicitly authorized by caller — never invent wildcard.
        return array(
            'ok' => true,
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'company_wide' => ($branchId === ''),
        );
    }
}
