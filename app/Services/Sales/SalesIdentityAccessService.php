<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesTenantFactorMapModel;
use App\Services\Factor\FactorModuleKeys;

/**
 * Layered Sales/CRM access gate:
 * Factor user + Factor brand/branch + Factor module grant + local map.
 * PHP 7.4.33 compatible.
 */
class SalesIdentityAccessService
{
    /** @var SalesFactorApiClient */
    protected $factor;
    /** @var SalesTenantFactorMapModel */
    protected $map;

    /** @var string[] */
    protected $salesModuleKeys;

    public function __construct(
        SalesFactorApiClient $factor = null,
        SalesTenantFactorMapModel $map = null
    ) {
        $this->factor = $factor ?: new SalesFactorApiClient();
        $this->map = $map ?: new SalesTenantFactorMapModel();
        $this->salesModuleKeys = array(FactorModuleKeys::SALES_CRM);
    }

    /**
     * @param int $factorUserId
     * @param string $email
     * @param string $requestedFactorBrand Factor brand code or empty
     * @param string $requestedFactorBranch Factor branch id/code or empty
     * @param int $requestedLocalCompany operational company_id
     * @param int $requestedLocalBranch operational branch_id
     */
    public function resolve($factorUserId, $email, $requestedFactorBrand, $requestedFactorBranch, $requestedLocalCompany = 0, $requestedLocalBranch = 0, $fresh = false)
    {
        // Do not create or seed organisation scopes while authorising access.

        $out = array(
            'allowed' => false,
            'denial_reason' => '',
            'deny_message' => '',
            'factor_user_id' => (int) $factorUserId,
            'erp_user_id' => (int) $factorUserId,
            'factor_brand_id' => '',
            'factor_branch_id' => '',
            'company_id' => 0,
            'brand_id' => 0,
            'branch_id' => 0,
            'brand_name' => '',
            'brand_code' => '',
            'access_level' => '',
            'module_key' => '',
            'sales_enabled' => false,
            'crm_enabled' => false,
            'identity' => array(),
            'membership' => array(),
            'erp_access' => array(),
        );

        $decision = (new SalesFactorApiClient())->authorizeEntry(
            (int) $factorUserId,
            (string) $email,
            (string) $requestedFactorBrand,
            (string) $requestedFactorBranch,
            'sales_crm',
            (bool) $fresh
        );
        $coveredBranchIds = array();
        if (empty($decision['allowed'])) {
            $denied = $this->deny($out, (string) ($decision['denial_reason'] ?? 'access_denied_module_grant_missing'), (string) ($decision['message'] ?? 'Factor Sales/CRM module grant is not active for this brand.'));
            if (!empty($decision['diagnostic']) && is_array($decision['diagnostic'])) {
                $denied['diagnostic'] = $decision['diagnostic'];
            }
            return $denied;
        }
        $factorUserId = (int) ($decision['user_id'] ?? $factorUserId);
        $factorBrand = (string) ($decision['brand_id'] ?? '');
        $factorBranch = (string) ($decision['branch_scope'] ?? '') === 'all' ? '' : (string) ($decision['branch_id'] ?? '');
        $out['factor_user_id'] = $factorUserId;
        $out['erp_user_id'] = $factorUserId;
        $out['identity'] = array('user_id' => $factorUserId, 'exists' => true, 'usable' => true);
        $out['membership'] = array('belongs' => true, 'brand_name' => (string) ($decision['brand_name'] ?? ''));
        $out['factor_brand_id'] = $factorBrand;
        $out['factor_branch_id'] = $factorBranch;
        $out['factor_auth_branch_id'] = (string) ($decision['auth_branch_id'] ?? $decision['branch_id'] ?? '');
        $out['brand_name'] = (string) ($decision['brand_name'] ?? $factorBrand);
        $out['brand_code'] = $factorBrand;
        $grant = isset($decision['access']) && is_array($decision['access']) ? $decision['access'] : array();
        $moduleKeyUsed = (string) ($decision['module_key'] ?? 'sales_crm');

        if ((int) ($grant['user_id'] ?? $factorUserId) !== $factorUserId && !empty($grant['user_id'])) {
            return $this->deny($out, 'access_denied_factor_user_not_registered', 'Factor user mismatch.');
        }
        if (strtoupper((string) ($grant['brand_id'] ?? $factorBrand)) !== $factorBrand) {
            return $this->deny($out, 'access_denied_factor_brand_membership_missing', 'Factor brand mismatch.');
        }
        $grantBranch = trim((string) ($grant['branch_id'] ?? ''));
        if ($grantBranch !== '' && $factorBranch !== '' && $grantBranch !== $factorBranch) {
            return $this->deny($out, 'access_denied_module_branch_mismatch', 'Factor branch mismatch.');
        }
        if (strtolower((string) ($grant['access_status'] ?? 'active')) !== 'active') {
            return $this->deny($out, 'access_denied_module_grant_inactive', 'Factor module grant is inactive.');
        }

        // Factor already authorized this brand. Create the local Sales tenant map
        // on first open when Control Center added a brand that Sales has never seen.
        $local = $this->map->ensureForAuthorizedFactorBrand($factorBrand, $factorBranch);
        if (empty($local['id'])) {
            return $this->deny($out, 'access_denied_local_brand_mismatch', 'Local Sales brand mapping for this Factor brand was not found.');
        }
        $companyId = (int) ($local['company_id'] ?? 0);
        $storedBrand = (string) ($local['brand_id'] ?? '');
        $brandId = ctype_digit($storedBrand) ? (int) $storedBrand : $companyId;
        $storedBranch = (string) ($local['branch_id'] ?? '');
        $branchId = ctype_digit($storedBranch) ? (int) $storedBranch : 0;
        if ($companyId <= 0) {
            return $this->deny($out, 'access_denied_local_brand_mismatch', 'Local Sales company/brand mapping is invalid.');
        }
        // Local map is brand → Sales company. Factor already authorized this
        // brand/branch above. A historical BH… stamp on the map must not block
        // Applist opens for another entitled branch of the same brand (CRM/Sales
        // data is company/brand scoped; branch is a filter, not a second tenant).

        // Local Sales role rows stay in sales_db. Factor owner sync is not called from Sales.
        $out['allowed'] = true;
        $out['company_id'] = $companyId;
        $out['brand_id'] = $brandId;
        $out['branch_id'] = $branchId > 0 ? $branchId : (int) $requestedLocalBranch;
        $out['access_level'] = strtolower((string) ($grant['access_level'] ?? 'viewer'));
        $out['module_key'] = $moduleKeyUsed !== '' ? $moduleKeyUsed : 'sales';
        $out['erp_access'] = $grant;
        $out['sales_branch_ids'] = $coveredBranchIds;
        $out['sales_enabled'] = FactorModuleKeys::same($moduleKeyUsed, FactorModuleKeys::SALES_CRM) || $moduleKeyUsed === '';
        $out['crm_enabled'] = in_array($moduleKeyUsed, array('crm', 'sales_crm'), true) || $moduleKeyUsed === 'sales';
        // Product suite: sales_crm grant enables both surfaces.
        if ($moduleKeyUsed === 'sales_crm') {
            $out['sales_enabled'] = true;
            $out['crm_enabled'] = true;
        }
        return $out;
    }

    /**
     * @param mixed $branchId
     */
    protected function isBrandWideBranch($branchId)
    {
        $branchId = strtolower(trim((string) $branchId));
        return in_array($branchId, array('', '0', 'all', 'all_branches', 'all branches', 'company', 'company-wide', 'company_wide'), true);
    }

    protected function deny(array $out, $reason, $message)
    {
        $out['allowed'] = false;
        $out['denial_reason'] = $reason;
        $out['deny_message'] = $message;
        return $out;
    }
}
