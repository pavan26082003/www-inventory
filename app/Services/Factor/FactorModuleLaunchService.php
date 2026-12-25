<?php

namespace App\Services\Factor;

/**
 * Trusted handoff from the E-Factor Applications page to a local module.
 * The same application session carries the authorized brand and branch.
 * PHP 7.4.33 compatible.
 */
class FactorModuleLaunchService
{
    const SESSION_KEY = 'efactor_module_launch';
    const TTL_SECONDS = 28800;

    /**
     * Catalogue card id => Factor module keys that may authorize it.
     * DMS uses the entitled key documents. The dms grant is not a second entitlement.
     *
     * @return array<string, string[]>
     */
    public function authKeys($appId)
    {
        $appId = strtolower(trim((string) $appId));
        $map = array(
            'procurement' => array('procurement'),
            'asset-management' => array('asset_management'),
            'asset_management' => array('asset_management'),
            'finance' => array('finance'),
            'hrms' => array('hrms'),
            'hr' => array('hrms'),
            'sales' => array('sales_crm'),
            'sales-crm' => array('sales_crm'),
            'sales_crm' => array('sales_crm'),
            'crm' => array('sales_crm'),
            'documents' => array('documents'),
            'dms' => array('documents'),
            'document' => array('documents'),
            'inventory' => array('inventory'),
            'api-guide' => array('api_guide'),
            'api_guide' => array('api_guide'),
            'customer-support' => array('customer_support'),
            'customersupport' => array('customer_support'),
            'customer_support' => array('customer_support'),
        );
        return isset($map[$appId]) ? $map[$appId] : array();
    }

    /**
     * @param string $appId
     * @return string
     */
    public function moduleRoute($appId)
    {
        $appId = strtolower(trim((string) $appId));
        $map = array(
            'procurement' => 'procurement/admin',
            'asset-management' => 'asset-management/admin',
            'asset_management' => 'asset-management/admin',
            'finance' => 'finance/main',
            'hrms' => 'hrms/admin',
            'hr' => 'hrms/admin',
            'sales' => 'sales/admin',
            'sales-crm' => 'sales/admin',
            'sales_crm' => 'sales/admin',
            'crm' => 'crm/admin',
            'documents' => 'dms',
            'dms' => 'dms',
            'document' => 'dms',
            'inventory' => 'inventory',
            'api-guide' => 'api-guide',
            'api_guide' => 'api-guide',
            'customer-support' => 'customer-support',
            'customersupport' => 'customer-support',
            'customer_support' => 'customer-support',
        );
        return isset($map[$appId]) ? $map[$appId] : '';
    }

    /**
     * Authorized brand/branch scopes for one card. Does not pick a scope.
     *
     * @param int $userId
     * @param string $appId
     * @param string $brandId optional Factor brand filter (BR…)
     * @return array<int, array<string, string>>
     */
    public function scopes($userId, $appId, $brandId = '')
    {
        return (new \App\Models\Factor\FactorModuleLaunchModel())->scopes((int) $userId, (string) $appId, (string) $brandId);
    }

    /**
     * Recheck one posted scope, then store it for the signed-in user.
     *
     * @param int $userId
     * @param string $appId
     * @param string $brandId
     * @param string $branchId
     * @return array
     */
    public function authorize($userId, $appId, $brandId, $branchId)
    {
        $userId = (int) $userId;
        $brandId = strtoupper(trim((string) $brandId));
        $branchId = trim((string) $branchId);
        $route = $this->moduleRoute($appId);
        if ($userId <= 0 || $route === '') {
            return array('allowed' => false, 'message' => 'This application cannot be launched.');
        }
        $decision = (new \App\Models\Factor\FactorModuleLaunchModel())->launch($userId, $appId, $brandId, $branchId);
        if (empty($decision['allowed'])) {
            return array(
                'allowed' => false,
                'message' => (string) ($decision['message'] ?? 'No active Factor module grant covers this brand and branch.'),
            );
        }
        $this->remember($userId, $appId, (string) $decision['module_key'], (string) $decision['brand_id'], (string) $decision['branch_id']);
        try {
            (new FactorLocalOwnerSync())->reconcile($userId, (string) $decision['brand_id'], (string) $decision['branch_id'], (string) $decision['module_key']);
        } catch (\Throwable $e) {
            log_message('error', 'Local owner sync failed: ' . $e->getMessage());
        }
        return array(
            'allowed' => true,
            'message' => 'Module access granted.',
            'module_key' => (string) $decision['module_key'],
            'brand_id' => (string) $decision['brand_id'],
            'branch_id' => (string) $decision['branch_id'],
            'redirect' => $route,
        );
    }

    /**
     * Store a launch the API has already authorized.
     *
     * @param int $userId
     * @param string $appId
     * @param string $moduleKey
     * @param string $brandId
     * @param string $branchId
     * @return void
     */
    public function remember($userId, $appId, $moduleKey, $brandId, $branchId)
    {
        $this->store((int) $userId, (string) $appId, (string) $moduleKey, (string) $brandId, (string) $branchId);
    }

    /**
     * Fill an empty request brand/branch from the trusted launch session.
     * A supplied brand is left unchanged so the module can recheck it.
     *
     * @param int $userId
     * @param string[] $moduleKeys
     * @param string $brandId
     * @param string $branchId
     * @return array
     */
    public function fill($userId, array $moduleKeys, $brandId, $branchId)
    {
        $userId = (int) $userId;
        $brandId = strtoupper(trim((string) $brandId));
        $branchId = trim((string) $branchId);
        if (strcasecmp($branchId, 'All branches') === 0
            || strcasecmp($branchId, 'all') === 0
            || strcasecmp($branchId, 'all_branches') === 0) {
            $branchId = '';
        }
        // Explicit brand from the request stays authoritative.
        if ($brandId !== '') {
            if ($branchId === '') {
                $resolved = (new \App\Models\Factor\FactorModuleLaunchModel())
                    ->resolveOpen($userId, $moduleKeys, $brandId, '');
                if (!empty($resolved['branch_id'])) {
                    $branchId = (string) $resolved['branch_id'];
                }
            }
            return array('brand_id' => $brandId, 'branch_id' => $branchId, 'from_launch' => false);
        }

        // Prefer a prior Applist launch handoff when present.
        $stored = $this->read($userId, $moduleKeys);
        if ($stored) {
            return array(
                'brand_id' => (string) $stored['brand_id'],
                'branch_id' => $branchId !== '' ? $branchId : (string) $stored['branch_id'],
                'from_launch' => true,
            );
        }

        // HRMS-style static open: discover Factor brand/branch from membership + module JSON.
        $resolved = (new \App\Models\Factor\FactorModuleLaunchModel())
            ->resolveOpen($userId, $moduleKeys, '', $branchId);
        if (!empty($resolved['brand_id'])) {
            return array(
                'brand_id' => (string) $resolved['brand_id'],
                'branch_id' => $branchId !== '' ? $branchId : (string) ($resolved['branch_id'] ?? ''),
                'from_launch' => false,
                'from_discovery' => true,
            );
        }

        return array('brand_id' => '', 'branch_id' => $branchId, 'from_launch' => false);
    }

    /**
     * @param int $userId
     * @param string[] $moduleKeys
     * @return array|null
     */
    public function read($userId, array $moduleKeys)
    {
        $userId = (int) $userId;
        if ($userId <= 0 || !function_exists('session')) {
            return null;
        }
        $bag = session()->get(self::SESSION_KEY);
        if (!is_array($bag)) {
            return null;
        }
        $wanted = array();
        foreach ($moduleKeys as $key) {
            $wanted[strtolower(trim((string) $key))] = true;
        }
        $best = null;
        foreach ($bag as $row) {
            if (!is_array($row)) {
                continue;
            }
            if ((int) ($row['user_id'] ?? 0) !== $userId) {
                continue;
            }
            if ((int) ($row['expires_at'] ?? 0) < time()) {
                continue;
            }
            $moduleKey = strtolower(trim((string) ($row['module_key'] ?? '')));
            if (empty($wanted[$moduleKey])) {
                continue;
            }
            if ($best === null || (int) ($row['issued_at'] ?? 0) >= (int) ($best['issued_at'] ?? 0)) {
                $best = $row;
            }
        }
        return $best;
    }

    /**
     * @param int $userId
     * @param string $appId
     * @param string $moduleKey
     * @param string $brandId
     * @param string $branchId
     * @return void
     */
    protected function store($userId, $appId, $moduleKey, $brandId, $branchId)
    {
        $bag = session()->get(self::SESSION_KEY);
        if (!is_array($bag)) {
            $bag = array();
        }
        $bag[strtolower(trim((string) $appId))] = array(
            'user_id' => (int) $userId,
            'app_id' => strtolower(trim((string) $appId)),
            'module_key' => strtolower(trim((string) $moduleKey)),
            'brand_id' => strtoupper(trim((string) $brandId)),
            'branch_id' => trim((string) $branchId),
            'issued_at' => time(),
            'expires_at' => time() + self::TTL_SECONDS,
        );
        session()->set(self::SESSION_KEY, $bag);
    }
}
