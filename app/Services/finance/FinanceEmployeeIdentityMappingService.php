<?php

namespace App\Services\finance;

use Config\Finance_Database;

/**
 * Map Finance employees ↔ Factor user IDs; keep unverified as PENDING_VERIFICATION.
 * PHP 7.4.33 compatible.
 */
class FinanceEmployeeIdentityMappingService
{
    /** @var FinanceEfactorIdentityApiService */
    protected $identityApi;

    /** @var FinanceErpUserProvisionService */
    protected $erpProvision;

    public function __construct(
        FinanceEfactorIdentityApiService $identityApi = null,
        FinanceErpUserProvisionService $erpProvision = null
    ) {
        $this->identityApi = $identityApi ?: new FinanceEfactorIdentityApiService();
        $this->erpProvision = $erpProvision ?: new FinanceErpUserProvisionService();
    }

    public function markPendingVerification($financeUserId, $companyId, $reason = 'PENDING_VERIFICATION')
    {
        $financeUserId = (int) $financeUserId;
        $companyId = (int) $companyId;
        if ($financeUserId <= 0) {
            return array('success' => false, 'message' => 'finance_user_id required.');
        }
        $db = Finance_Database::ci();
        $update = array(
            'identity_status' => 'PENDING_VERIFICATION',
            'can_login' => 0,
            'updated_at' => date('Y-m-d H:i:s'),
        );
        if ($db->fieldExists('module_access_status', 'finance_users')) {
            $update['module_access_status'] = 'pending';
        }
        if ($db->fieldExists('access_block_reason', 'finance_users')) {
            $update['access_block_reason'] = (string) $reason;
        }
        $builder = $db->table('finance_users')->where('id', $financeUserId);
        if ($companyId > 0) {
            $builder->where('company_id', $companyId);
        }
        $builder->update($update);
        return array('success' => true, 'finance_user_id' => $financeUserId, 'identity_status' => 'PENDING_VERIFICATION');
    }

    public function linkVerifiedFactorUser($financeUserId, $companyId, $factorUserId, $factorBrandId, $factorBranchId = '')
    {
        $financeUserId = (int) $financeUserId;
        $companyId = (int) $companyId;
        $factorUserId = (int) $factorUserId;
        $factorBrandId = strtoupper(trim((string) $factorBrandId));
        $factorBranchId = trim((string) $factorBranchId);
        if ($financeUserId <= 0 || $factorUserId <= 0) {
            return array('success' => false, 'message' => 'finance_user_id and factor_user_id required.');
        }

        $db = Finance_Database::ci();
        // Prevent linking same Factor identity to conflicting employees in same company.
        $conflict = $db->table('finance_users')
            ->where('company_id', $companyId > 0 ? $companyId : 0)
            ->where('external_user_id', $factorUserId)
            ->where('id !=', $financeUserId)
            ->where('status', 'active')
            ->get()
            ->getRowArray();
        if (is_array($conflict) && !empty($conflict['id'])) {
            return array(
                'success' => false,
                'message' => 'Factor user already linked to another Finance employee in this company.',
                'conflict_finance_user_id' => (int) $conflict['id'],
            );
        }

        $update = array(
            'external_user_id' => $factorUserId,
            'user_id' => $factorUserId,
            'identity_status' => 'verified',
            'updated_at' => date('Y-m-d H:i:s'),
        );
        if ($db->fieldExists('canonical_factor_id', 'finance_users')) {
            $update['canonical_factor_id'] = (string) $factorUserId;
        }
        if ($db->fieldExists('brand_id', 'finance_users') && $factorBrandId !== '') {
            $update['factor_brand_id'] = $factorBrandId;
        }
        if ($db->fieldExists('branch_id', 'finance_users') && $factorBranchId !== '') {
            $update['factor_branch_id'] = $factorBranchId;
        }
        if ($db->fieldExists('module_access_status', 'finance_users')) {
            $update['module_access_status'] = 'active';
        }
        if ($db->fieldExists('access_block_reason', 'finance_users')) {
            $update['access_block_reason'] = null;
        }
        if ($db->fieldExists('access_synced_at', 'finance_users')) {
            $update['access_synced_at'] = date('Y-m-d H:i:s');
        }

        $builder = $db->table('finance_users')->where('id', $financeUserId);
        if ($companyId > 0) {
            $builder->where('company_id', $companyId);
        }
        $builder->update($update);

        return array(
            'success' => true,
            'finance_user_id' => $financeUserId,
            'factor_user_id' => $factorUserId,
            'factor_brand_id' => $factorBrandId,
            'factor_branch_id' => $factorBranchId,
            'identity_status' => 'verified',
        );
    }

    /**
     * After Factor verification succeeds, provision ERP only when authorized.
     */
    public function activateAfterVerification(array $employee, $factorBrandId, $factorBranchId = '', $actorUserId = 0)
    {
        $financeUserId = (int) ($employee['id'] ?? $employee['finance_user_id'] ?? 0);
        $companyId = (int) ($employee['company_id'] ?? 0);
        $factorUserId = (int) ($employee['external_user_id'] ?? $employee['user_id'] ?? 0);
        if ($financeUserId <= 0 || $factorUserId <= 0) {
            return array('success' => false, 'message' => 'Verified Factor linkage required before ERP provisioning.');
        }

        $linked = $this->linkVerifiedFactorUser($financeUserId, $companyId, $factorUserId, $factorBrandId, $factorBranchId);
        if (empty($linked['success'])) {
            return $linked;
        }

        // ERP provision via HTTP API only — never open erp_db.
        try {
            $provision = $this->erpProvision->provisionVerifiedEmployee(array(
                'factor_user_id' => $factorUserId,
                'brand_id' => strtoupper(trim((string) $factorBrandId)),
                'branch_id' => trim((string) $factorBranchId),
                'module_key' => 'finance',
                'actor_user_id' => (int) $actorUserId,
                'email' => (string) ($employee['work_email'] ?? $employee['external_email'] ?? ''),
                'display_name' => (string) ($employee['display_name'] ?? ''),
            ));
        } catch (\Throwable $e) {
            return array(
                'success' => true,
                'linked' => $linked,
                'erp_provisioned' => false,
                'message' => 'Identity linked; ERP provisioning deferred: ' . $e->getMessage(),
            );
        }

        return array(
            'success' => true,
            'linked' => $linked,
            'erp_provision' => $provision,
            'erp_provisioned' => !empty($provision['success']),
        );
    }
}
