<?php

namespace App\Services\Dms;

use App\Models\Dms\DmsTenantFactorMapModel;
use App\Services\Factor\FactorModuleKeys;
use App\Services\Sales\SalesFactorApiClient;

/**
 * Factor user + brand/branch + Factor dms grant + local dms map.
 * PHP 7.4.33 compatible.
 */
class DmsIdentityAccessService
{
    /** @var SalesFactorApiClient */
    protected $factor;
    /** @var DmsTenantFactorMapModel */
    protected $map;
    /** @var string[] */
    protected $moduleKeys;

    public function __construct(
        SalesFactorApiClient $factor = null,
        DmsTenantFactorMapModel $map = null
    ) {
        $this->factor = $factor ?: new SalesFactorApiClient();
        $this->map = $map ?: new DmsTenantFactorMapModel();
        $this->moduleKeys = array(FactorModuleKeys::DOCUMENTS);
    }

    public function resolve($factorUserId, $email, $requestedFactorBrand, $requestedFactorBranch, $requestedLocalCompany = 0, $requestedLocalBranch = 0)
    {
        // Do not create or seed organisation scopes while authorising access.

        $out = array(
            'allowed' => false,
            'denial_reason' => '',
            'deny_message' => '',
            'factor_user_id' => (int) $factorUserId,
            'erp_user_id' => (int) $factorUserId,
            'company_id' => 0,
            'brand_id' => '',
            'branch_id' => '',
            'brand_name' => '',
            'brand_code' => '',
            'access_level' => '',
            'module_key' => FactorModuleKeys::DOCUMENTS,
            'is_erp_admin' => false,
            'companies' => array(),
            'allowed_brand_ids' => array(),
        );

        $decision = (new \App\Models\Factor\FactorModuleLaunchModel())->decide(
            (int) $factorUserId,
            (string) $email,
            (string) $requestedFactorBrand,
            (string) $requestedFactorBranch,
            $this->moduleKeys
        );
        if (empty($decision['allowed'])) {
            return $this->deny($out, (string) ($decision['denial_reason'] ?? 'access_denied_module_grant_missing'), (string) ($decision['message'] ?? 'Factor DMS module grant is not active for this brand.'));
        }
        $factorUserId = (int) ($decision['user_id'] ?? $factorUserId);
        $factorBrand = (string) ($decision['brand_id'] ?? '');
        $factorBranch = (string) ($decision['branch_id'] ?? '');
        $out['factor_user_id'] = $factorUserId;
        $out['erp_user_id'] = $factorUserId;
        $grant = isset($decision['access']) && is_array($decision['access']) ? $decision['access'] : array();
        $moduleKeyUsed = (string) ($decision['module_key'] ?? 'documents');
        $membership = array('data' => array('brand_name' => (string) ($decision['brand_name'] ?? $factorBrand)));

        $local = $this->map->ensureForAuthorizedFactorBrand($factorBrand, $factorBranch);
        if (empty($local['id'])) {
            return $this->deny($out, 'access_denied_local_brand_mismatch', 'Local DMS brand mapping for this Factor brand was not found.');
        }
        $companyId = (int) ($local['company_id'] ?? 0);
        $brandId = strtoupper(trim((string) ($local['brand_id'] ?? '')));
        $branchId = trim((string) ($local['branch_id'] ?? ''));
        if ($companyId <= 0 || $brandId === '' || $brandId !== $factorBrand) {
            return $this->deny($out, 'access_denied_local_brand_mismatch', 'Local DMS company/brand mapping is invalid.');
        }
        if ($factorBranch !== '' && $branchId !== '' && $branchId !== $factorBranch) {
            return $this->deny($out, 'access_denied_local_branch_mismatch', 'Local DMS branch mapping does not match the verified Factor branch.');
        }

        $accessLevel = strtolower((string) ($grant['access_level'] ?? 'viewer'));
        try {
            (new \App\Services\Factor\FactorLocalOwnerSync())->reconcile($factorUserId, $factorBrand, $factorBranch, 'documents');
        } catch (\Throwable $e) {
            log_message('error', 'Local owner sync failed: ' . $e->getMessage());
        }
        $out['allowed'] = true;
        $out['company_id'] = $companyId;
        $out['brand_id'] = $brandId;
        $out['branch_id'] = $factorBranch !== '' ? $factorBranch : $branchId;
        $out['brand_code'] = $factorBrand;
        $out['brand_name'] = (string) ($membership['data']['brand_name'] ?? $factorBrand);
        $out['access_level'] = $accessLevel;
        $out['module_key'] = $moduleKeyUsed;
        $out['is_erp_admin'] = in_array($accessLevel, array('owner', 'admin'), true);
        $out['allowed_brand_ids'] = array($brandId);
        $out['companies'] = array(array(
            'id' => $brandId,
            'name' => $out['brand_name'],
            'brand' => $out['brand_name'],
            'code' => $factorBrand,
            'status' => 'active',
        ));
        return $out;
    }

    protected function deny(array $out, $reason, $message)
    {
        $out['allowed'] = false;
        $out['denial_reason'] = $reason;
        $out['deny_message'] = $message;
        return $out;
    }
}
