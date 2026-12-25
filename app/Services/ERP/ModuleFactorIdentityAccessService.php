<?php

namespace App\Services\Erp;

use App\Services\Factor\FactorModuleKeys;
use App\Services\Sales\SalesFactorApiClient;

/**
 * Reusable Factor brand/branch + Factor module grant gate.
 *
 * Authorization is FactorModuleLaunchModel::decide only. No ERP client.
 * PHP 7.4.33 compatible.
 */
class ModuleFactorIdentityAccessService
{
    /** @var SalesFactorApiClient */
    protected $factor;
    /** @var object|null */
    protected $map;
    /** @var string[] */
    protected $moduleKeys;
    /** @var string */
    protected $moduleLabel;

    /**
     * @param object|null $map Kept for constructor compatibility; unused for auth.
     * @param string[] $moduleKeys
     * @param string $moduleLabel
     * @param SalesFactorApiClient|null $factor
     * @param mixed $unusedErp Ignored. Old callers passed SalesErpApiClient here.
     */
    public function __construct($map, array $moduleKeys, $moduleLabel = 'module', SalesFactorApiClient $factor = null, $unusedErp = null)
    {
        $this->map = $map;
        $keys = array();
        foreach ($moduleKeys as $key) {
            $canonical = FactorModuleKeys::canonicalize($key);
            if ($canonical !== '' && !in_array($canonical, $keys, true)) {
                $keys[] = $canonical;
            }
        }
        $this->moduleKeys = $keys;
        $this->moduleLabel = (string) $moduleLabel;
        $this->factor = $factor ?: new SalesFactorApiClient();
    }

    public function resolve($factorUserId, $email, $requestedBrand, $requestedBranch, $requestedLocalCompany = 0, $requestedLocalBranch = 0)
    {
        $out = array(
            'allowed' => false,
            'denial_reason' => '',
            'deny_message' => '',
            'user_id' => (int) $factorUserId,
            'brand_id' => '',
            'branch_id' => '',
            'brand_name' => '',
            'brand_code' => '',
            'access_level' => '',
            'module_key' => (string) ($this->moduleKeys[0] ?? ''),
            'is_erp_admin' => false,
        );

        $decision = (new \App\Models\Factor\FactorModuleLaunchModel())->decide(
            (int) $factorUserId,
            (string) $email,
            (string) $requestedBrand,
            (string) $requestedBranch,
            $this->moduleKeys
        );
        if (empty($decision['allowed'])) {
            return $this->deny($out, (string) ($decision['denial_reason'] ?? 'MODULE_GRANT_MISSING'), (string) ($decision['message'] ?? 'Factor module access was denied.'));
        }
        $factorUserId = (int) ($decision['user_id'] ?? $factorUserId);
        $factorBrand = (string) ($decision['brand_id'] ?? '');
        $factorBranch = (string) ($decision['branch_id'] ?? '');
        $moduleKeyUsed = FactorModuleKeys::canonicalize((string) ($decision['module_key'] ?? ($this->moduleKeys[0] ?? '')));
        $accessLevel = strtolower((string) ($decision['access_level'] ?? 'viewer'));
        $out['user_id'] = $factorUserId;
        $out['allowed'] = true;
        $out['brand_id'] = $factorBrand;
        $out['branch_id'] = $factorBranch;
        $out['brand_code'] = $factorBrand;
        $out['factor_brand_id'] = $factorBrand;
        $out['factor_branch_id'] = $factorBranch;
        $out['brand_name'] = (string) ($decision['brand_name'] ?? $factorBrand);
        $out['access_level'] = $accessLevel;
        $out['module_key'] = $moduleKeyUsed;
        $out['is_erp_admin'] = in_array($accessLevel, array('owner', 'admin'), true);
        try {
            (new \App\Services\Factor\FactorLocalOwnerSync())->reconcile($factorUserId, $factorBrand, $factorBranch, $moduleKeyUsed);
        } catch (\Throwable $e) {
            log_message('error', 'Local owner sync failed: ' . $e->getMessage());
        }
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
