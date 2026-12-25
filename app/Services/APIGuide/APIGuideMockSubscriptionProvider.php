<?php

namespace App\Services\APIGuide;

/**
 * Isolated mock subscription provider for API Guide tests only.
 * Does not write production subscription records and is never the
 * live Control Center client.
 *
 * PHP 7.4.33 compatible.
 */
class APIGuideMockSubscriptionProvider
{
    /** @var array software_key => bool */
    protected $software;

    /**
     * null = software-only (submodule API unsupported)
     * array software_key => list of group slugs (granular confirmed)
     *
     * @var array|null
     */
    protected $submodules;

    /** @var bool */
    protected $available;

    /**
     * @param array      $software
     * @param array|null $submodules
     * @param bool       $available
     */
    public function __construct(array $software = array(), $submodules = null, $available = true)
    {
        $this->software = array();
        foreach ($software as $key => $entitled) {
            $key = strtolower(trim((string) $key));
            if ($key !== '') {
                $this->software[$key] = !empty($entitled);
            }
        }
        $this->submodules = is_array($submodules) ? $submodules : null;
        $this->available = (bool) $available;
    }

    /**
     * @param string $brandId
     * @param string $moduleKey
     * @param string $branchId
     * @return array
     */
    public function checkSoftwareEntitlement($brandId, $moduleKey, $branchId = '', $actorUserId = 0)
    {
        $moduleKey = strtolower(trim((string) $moduleKey));
        if (!$this->available) {
            return array(
                'ok' => false,
                'provider_ok' => false,
                'entitled' => false,
                'blocked' => true,
                'message' => 'Mock subscription provider unavailable.',
                'brand_id' => strtoupper(trim((string) $brandId)),
                'branch_id' => trim((string) $branchId),
                'module_key' => $moduleKey,
                'subscription' => array(),
                'raw' => array(),
            );
        }

        $entitled = !empty($this->software[$moduleKey]);

        return array(
            'ok' => true,
            'provider_ok' => true,
            'entitled' => $entitled,
            'blocked' => false,
            'message' => $entitled ? 'Mock entitled.' : 'Mock not entitled.',
            'brand_id' => strtoupper(trim((string) $brandId)),
            'branch_id' => trim((string) $branchId),
            'module_key' => $moduleKey,
            'subscription' => $entitled ? array('id' => 1, 'module_key' => $moduleKey) : array(),
            'raw' => array(),
        );
    }

    /**
     * @param string $brandId
     * @param string $softwareKey
     * @param string $branchId
     * @return array
     */
    public function checkSubmoduleEntitlements($brandId, $softwareKey, $branchId = '')
    {
        $softwareKey = strtolower(trim((string) $softwareKey));
        if (!$this->available) {
            return array(
                'supported' => true,
                'provider_ok' => false,
                'groups' => array(),
                'message' => 'Mock submodule provider unavailable.',
                'brand_id' => strtoupper(trim((string) $brandId)),
                'branch_id' => trim((string) $branchId),
                'software_key' => $softwareKey,
            );
        }

        if (!is_array($this->submodules)) {
            return array(
                'supported' => false,
                'provider_ok' => true,
                'groups' => array(),
                'message' => 'Mock software-only mode.',
                'brand_id' => strtoupper(trim((string) $brandId)),
                'branch_id' => trim((string) $branchId),
                'software_key' => $softwareKey,
            );
        }

        $groups = array();
        if (isset($this->submodules[$softwareKey]) && is_array($this->submodules[$softwareKey])) {
            foreach ($this->submodules[$softwareKey] as $slug) {
                $slug = strtolower(trim((string) $slug));
                if ($slug !== '') {
                    $groups[] = $slug;
                }
            }
        }

        return array(
            'supported' => true,
            'provider_ok' => true,
            'groups' => $groups,
            'message' => 'Mock granular submodule entitlements.',
            'brand_id' => strtoupper(trim((string) $brandId)),
            'branch_id' => trim((string) $branchId),
            'software_key' => $softwareKey,
        );
    }
}
