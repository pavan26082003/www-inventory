<?php

namespace App\Services\finance;

use App\Models\finance\FinanceTenantFactorMapModel;
use Config\Finance_Database;

/**
 * Reconcile Finance branch mappings with canonical Factor branch IDs (via APIs / known maps).
 * Never creates Factor branches. PHP 7.4.33 compatible.
 */
class FinanceBranchMappingSyncService
{
    /** @var FinanceTenantFactorMapModel */
    protected $map;

    /** @var FinanceOrganizationApiClientService */
    protected $orgApi;

    public function __construct(
        FinanceTenantFactorMapModel $map = null,
        FinanceOrganizationApiClientService $orgApi = null
    ) {
        $this->map = $map ?: new FinanceTenantFactorMapModel();
        $this->orgApi = $orgApi ?: new FinanceOrganizationApiClientService();
    }

    public function reconcileSelectedBrand($factorBrandId, $localCompanyId = 0)
    {
        $this->map->ensureSchema();
        $factorBrandId = strtoupper(trim((string) $factorBrandId));
        $result = array(
            'success' => true,
            'factor_brand_id' => $factorBrandId,
            'maps' => array(),
            'ambiguous' => array(),
            'created' => 0,
            'control_center' => array(),
        );

        if ($factorBrandId === '') {
            $result['success'] = false;
            $result['message'] = 'factor_brand_id required.';
            return $result;
        }

        $cc = $this->orgApi->listBrandBranches($factorBrandId);
        $result['control_center'] = $cc;

        $existing = $this->map->findByFactorBrand($factorBrandId, '');
        if (!empty($existing['id'])) {
            $result['maps'][] = $existing;
            return $result;
        }

        $result['ambiguous'][] = array(
            'factor_brand_id' => $factorBrandId,
            'reason' => 'No verified Finance company mapping; refusing to create a guessed company master.',
        );
        return $result;
    }

    public function ensureBranchCanonical($localBranchId, $factorBranchId)
    {
        $localBranchId = (int) $localBranchId;
        $factorBranchId = trim((string) $factorBranchId);
        if ($localBranchId <= 0 || $factorBranchId === '') {
            return array('success' => false, 'message' => 'local branch and factor_branch_id required.');
        }
        $db = Finance_Database::ci();
        if (!$db->tableExists('finance_branches') || !$db->fieldExists('factor_branch_id', 'finance_branches')) {
            return array('success' => false, 'message' => 'finance_branches.factor_branch_id unavailable.');
        }
        $row = $db->table('finance_branches')->where('id', $localBranchId)->get()->getRowArray();
        if (!is_array($row)) {
            return array('success' => false, 'message' => 'Finance branch not found.');
        }
        $current = trim((string) ($row['factor_branch_id'] ?? ''));
        if ($current !== '' && $current !== $factorBranchId) {
            return array(
                'success' => false,
                'message' => 'Refusing to overwrite existing Factor branch mapping.',
                'existing' => $current,
            );
        }
        if ($current === '') {
            $db->table('finance_branches')->where('id', $localBranchId)->update(array(
                'factor_branch_id' => $factorBranchId,
                'updated_at' => date('Y-m-d H:i:s'),
            ));
        }
        return array('success' => true, 'factor_branch_id' => $factorBranchId, 'branch_id' => $localBranchId);
    }
}
