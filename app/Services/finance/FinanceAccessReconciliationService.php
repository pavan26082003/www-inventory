<?php

namespace App\Services\finance;

use Config\Finance_Database;

/**
 * Reconcile Finance local module_access_status when brand/branch/ERP grant changes.
 * Preserves employees, roles, permissions, and historical transactions.
 * PHP 7.4.33 compatible.
 */
class FinanceAccessReconciliationService
{
    /** @var FinanceErpApiClientService */
    protected $erpApi;

    /** @var FinanceOrganizationApiClientService */
    protected $orgApi;

    public function __construct(
        FinanceErpApiClientService $erpApi = null,
        FinanceOrganizationApiClientService $orgApi = null
    ) {
        $this->erpApi = $erpApi ?: new FinanceErpApiClientService();
        $this->orgApi = $orgApi ?: new FinanceOrganizationApiClientService();
    }

    public function suspendScope($factorBrandId, $factorBranchId = '', $reason = 'brand_disabled', $actorUserId = 0)
    {
        $factorBrandId = strtoupper(trim((string) $factorBrandId));
        $factorBranchId = trim((string) $factorBranchId);
        $reason = strtolower(trim((string) $reason));
        if ($factorBrandId === '') {
            return array('success' => false, 'message' => 'factor_brand_id required.');
        }

        $cc = $this->orgApi->checkFinanceEntitlement($factorBrandId, $factorBranchId);
        $result = array(
            'success' => true,
            'factor_brand_id' => $factorBrandId,
            'factor_branch_id' => $factorBranchId,
            'reason' => $reason,
            'finance_users_updated' => 0,
            'erp_sync' => array(),
            'control_center' => $cc,
        );

        if (!empty($cc['blocked']) && in_array($reason, array('module_disabled', 'subscription_inactive'), true)) {
            $result['success'] = false;
            $result['pending'] = true;
            $result['message'] = 'BLOCKED: automatic entitlement-driven suspension requires Control Center M2M confirmation.';
            return $result;
        }

        $db = Finance_Database::ci();
        if (!$db->tableExists('finance_users')) {
            return array('success' => false, 'message' => 'finance_users missing.');
        }

        $builder = $db->table('finance_users')->where('brand_id', $factorBrandId);
        if ($factorBranchId !== '') {
            $builder->where('factor_branch_id', $factorBranchId);
        }
        $rows = $builder->get()->getResultArray();
        $now = date('Y-m-d H:i:s');
        foreach ($rows as $row) {
            $update = array(
                'can_login' => 0,
                'updated_at' => $now,
            );
            if ($db->fieldExists('module_access_status', 'finance_users')) {
                $update['module_access_status'] = 'suspended';
            }
            if ($db->fieldExists('access_block_reason', 'finance_users')) {
                $update['access_block_reason'] = strtoupper($reason);
            }
            if ($db->fieldExists('access_synced_at', 'finance_users')) {
                $update['access_synced_at'] = $now;
            }
            $db->table('finance_users')->where('id', (int) $row['id'])->update($update);
            $result['finance_users_updated']++;
        }

        // Ask ERP to suspend matching finance grants (API only). Never reactivate here.
        $result['erp_sync'] = $this->erpApi->suspendAccess(array(
            'brand_id' => $factorBrandId,
            'branch_id' => $factorBranchId,
            'module_key' => 'finance',
            'reason' => $reason,
            'actor_user_id' => (int) $actorUserId,
        ));

        return $result;
    }
}
