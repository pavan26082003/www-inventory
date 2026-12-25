<?php

namespace App\Services\APIGuide;

/**
 * Reusable subscription visibility decisions for API Guide documentation.
 *
 * Distinguishes:
 * - software-only entitlement (current Control Center mode)
 * - confirmed granular submodule entitlement (future; adapter-ready)
 * - granular enabled with zero groups (deny groups)
 * - provider unavailable / invalid (fail closed)
 *
 * Never infers granular mode from an empty group list alone.
 * Never treats HTTP failure as an active subscription.
 *
 * PHP 7.4.33 compatible.
 */
class APIGuideSubscriptionVisibilityService
{
    const LEVEL_SOFTWARE = 'software';
    const LEVEL_SUBMODULE = 'submodule';
    const LEVEL_UNKNOWN = 'unknown';

    /** @var object|null duck-typed subscription provider */
    protected $provider;

    /** @var APIGuideSoftwareHierarchy|null */
    protected $hierarchy;

    public function __construct($provider = null)
    {
        if (is_object($provider)) {
            $this->provider = $provider;
        }
    }

    /**
     * @return object
     */
    protected function provider()
    {
        if (!is_object($this->provider)) {
            $this->provider = new APIGuideControlCenterSubscriptionProvider();
        }

        return $this->provider;
    }

    /**
     * @return APIGuideSoftwareHierarchy
     */
    protected function hierarchy()
    {
        if (!$this->hierarchy instanceof APIGuideSoftwareHierarchy) {
            $this->hierarchy = new APIGuideSoftwareHierarchy();
        }

        return $this->hierarchy;
    }

    /**
     * Inject a provider (production CC client or isolated mock for tests).
     * Expected methods: checkSoftwareEntitlement, checkSubmoduleEntitlements.
     *
     * @param object $provider
     * @return void
     */
    public function setProvider($provider)
    {
        if (!is_object($provider)) {
            return;
        }
        $this->provider = $provider;
    }

    /**
     * @param string $brandId
     * @param string $branchId
     * @return array
     */
    public function listCompanySoftware($brandId, $branchId = '')
    {
        $provider = $this->provider();
        if (!method_exists($provider, 'listActiveCompanySoftware')) {
            return array(
                'provider_ok' => false,
                'discovery_complete' => false,
                'http_status' => 0,
                'endpoint' => 'GET /api/v1/control-center/subscriptions',
                'message' => 'Control Center subscription list is not available from this provider.',
                'software' => array(),
            );
        }

        return $provider->listActiveCompanySoftware($brandId, $branchId);
    }

    /**
     * Load company software subscription state for the given catalogue keys.
     *
     * @param string   $brandId
     * @param string   $branchId
     * @param string[] $softwareKeys
     * @return array
     */
    public function loadSoftwareEntitlements($brandId, $branchId, array $softwareKeys, $actorUserId = 0)
    {
        $brandId = strtoupper(trim((string) $brandId));
        $branchId = trim((string) $branchId);

        $snapshot = array(
            'provider_ok' => false,
            'subscription_level' => self::LEVEL_UNKNOWN,
            'software_state' => array(),
            'customer_subscription_keys' => array(),
            'granular_enabled' => false,
            'submodule_map' => array(),
            'message' => '',
            'brand_id' => $brandId,
            'branch_id' => $branchId,
        );

        if ($brandId === '') {
            $snapshot['message'] = 'Brand scope is required for subscription checks.';
            return $snapshot;
        }

        $unique = array();
        foreach ($softwareKeys as $key) {
            $key = strtolower(trim((string) $key));
            if ($key === '' || $key === 'users' || $key === 'api_guide') {
                continue;
            }
            foreach ($this->hierarchy()->equivalentSoftwareKeys($key) as $alias) {
                $alias = strtolower(trim((string) $alias));
                if ($alias !== '') {
                    $unique[$alias] = true;
                }
            }
            $unique[$key] = true;
        }

        if (empty($unique)) {
            // No catalogue software to probe — provider is idle but not failed.
            $snapshot['provider_ok'] = true;
            $snapshot['subscription_level'] = self::LEVEL_SOFTWARE;
            $snapshot['message'] = 'No software keys required subscription probes.';
            return $snapshot;
        }

        $state = array();
        $active = array();
        $probed = 0;

        foreach (array_keys($unique) as $moduleKey) {
            $probe = $this->provider()->checkSoftwareEntitlement(
                $brandId,
                $moduleKey,
                $branchId,
                (int) $actorUserId
            );
            if (empty($probe['provider_ok'])) {
                $snapshot['message'] = trim((string) ($probe['message'] ?? 'Subscription provider unavailable.'));
                $snapshot['provider_ok'] = false;
                $snapshot['subscription_level'] = self::LEVEL_UNKNOWN;
                $snapshot['software_state'] = array();
                $snapshot['customer_subscription_keys'] = array();
                return $snapshot;
            }

            $probed++;
            $entitled = !empty($probe['entitled']);
            $state[$moduleKey] = $entitled;
            if ($entitled) {
                $active[$moduleKey] = true;
            }
        }

        $granularEnabled = false;
        $submoduleMap = array();
        $level = self::LEVEL_SOFTWARE;

        foreach (array_keys($active) as $softwareKey) {
            $sub = $this->provider()->checkSubmoduleEntitlements(
                $brandId,
                $softwareKey,
                $branchId
            );
            if (empty($sub['supported'])) {
                continue;
            }
            if (empty($sub['provider_ok'])) {
                $snapshot['message'] = trim((string) ($sub['message'] ?? 'Submodule subscription provider unavailable.'));
                $snapshot['provider_ok'] = false;
                $snapshot['subscription_level'] = self::LEVEL_UNKNOWN;
                $snapshot['software_state'] = array();
                $snapshot['customer_subscription_keys'] = array();
                return $snapshot;
            }

            $granularEnabled = true;
            $level = self::LEVEL_SUBMODULE;
            $groups = array();
            foreach ((array) ($sub['groups'] ?? array()) as $groupSlug) {
                $groupSlug = $this->normalizeGroupSlug($groupSlug);
                if ($groupSlug !== '') {
                    $groups[$groupSlug] = true;
                }
            }
            $submoduleMap[$softwareKey] = $groups;
        }

        $snapshot['provider_ok'] = true;
        $snapshot['subscription_level'] = $level;
        $snapshot['software_state'] = $state;
        $snapshot['customer_subscription_keys'] = array_keys($active);
        $snapshot['granular_enabled'] = $granularEnabled;
        $snapshot['submodule_map'] = $submoduleMap;
        $snapshot['message'] = $probed > 0
            ? 'Software subscription entitlements loaded.'
            : 'No software keys were probed.';

        return $snapshot;
    }

    /**
     * Apply a subscription snapshot onto an API Guide access context.
     *
     * @param array $context
     * @param array $snapshot
     * @return array
     */
    public function applySnapshotToContext(array $context, array $snapshot)
    {
        $context['subscription_provider_ok'] = !empty($snapshot['provider_ok']);
        $context['subscription_level'] = (string) ($snapshot['subscription_level'] ?? self::LEVEL_UNKNOWN);
        $context['subscription_state'] = is_array($snapshot['software_state'] ?? null)
            ? $snapshot['software_state']
            : array();
        $context['customer_subscription_keys'] = is_array($snapshot['customer_subscription_keys'] ?? null)
            ? array_values($snapshot['customer_subscription_keys'])
            : array();
        $context['subscription_granular_enabled'] = !empty($snapshot['granular_enabled']);
        $context['subscription_submodule_map'] = is_array($snapshot['submodule_map'] ?? null)
            ? $snapshot['submodule_map']
            : array();
        $context['subscription_message'] = (string) ($snapshot['message'] ?? '');

        return $context;
    }

    /**
     * Build context fields for an unavailable provider (fail closed).
     *
     * @param array  $context
     * @param string $message
     * @return array
     */
    public function applyProviderFailure(array $context, $message = '')
    {
        $context['subscription_provider_ok'] = false;
        $context['subscription_level'] = self::LEVEL_UNKNOWN;
        $context['subscription_state'] = array();
        $context['customer_subscription_keys'] = array();
        $context['subscription_granular_enabled'] = false;
        $context['subscription_submodule_map'] = array();
        $context['subscription_message'] = trim((string) $message) !== ''
            ? trim((string) $message)
            : 'Subscription provider unavailable.';

        return $context;
    }

    /**
     * True when the company has an active software subscription for the key.
     *
     * @param array  $context
     * @param string $softwareKey
     * @return bool
     */
    public function softwareIsSubscribed(array $context, $softwareKey)
    {
        if (empty($context['subscription_provider_ok'])) {
            return false;
        }

        $softwareKey = strtolower(trim((string) $softwareKey));
        if ($softwareKey === '') {
            return false;
        }

        $wanted = array();
        foreach ($this->hierarchy()->equivalentSoftwareKeys($softwareKey) as $alias) {
            $alias = strtolower(trim((string) $alias));
            if ($alias !== '') {
                $wanted[$alias] = true;
            }
        }
        $wanted[$softwareKey] = true;

        foreach ((array) ($context['customer_subscription_keys'] ?? array()) as $key) {
            $key = strtolower(trim((string) $key));
            if ($key !== '' && isset($wanted[$key])) {
                return true;
            }
        }

        // Also honour explicit false/true map when keys list is empty but state was loaded.
        $state = is_array($context['subscription_state'] ?? null)
            ? $context['subscription_state']
            : array();
        foreach (array_keys($wanted) as $key) {
            if (array_key_exists($key, $state)) {
                return !empty($state[$key]);
            }
        }

        return false;
    }

    /**
     * Group/submodule visibility under the current subscription snapshot.
     *
     * @param array  $context
     * @param string $softwareKey
     * @param string $groupSlug
     * @return bool
     */
    public function groupIsAllowed(array $context, $softwareKey, $groupSlug)
    {
        if (!$this->softwareIsSubscribed($context, $softwareKey)) {
            return false;
        }

        // Current Control Center mode: software subscription covers all groups.
        if (empty($context['subscription_granular_enabled'])) {
            return true;
        }

        $softwareKey = strtolower(trim((string) $softwareKey));
        $groupSlug = $this->normalizeGroupSlug($groupSlug);
        $map = is_array($context['subscription_submodule_map'] ?? null)
            ? $context['subscription_submodule_map']
            : array();

        $softwareMap = null;
        foreach ($this->hierarchy()->equivalentSoftwareKeys($softwareKey) as $alias) {
            $alias = strtolower(trim((string) $alias));
            if ($alias !== '' && array_key_exists($alias, $map)) {
                $softwareMap = $map[$alias];
                break;
            }
        }
        if ($softwareMap === null && array_key_exists($softwareKey, $map)) {
            $softwareMap = $map[$softwareKey];
        }

        // Granular enabled but this software has no map entry → deny (fail closed).
        if (!is_array($softwareMap)) {
            return false;
        }

        // Granular enabled with zero groups → deny all groups (do not fall open).
        if ($groupSlug === '') {
            return false;
        }

        return !empty($softwareMap['*']) || !empty($softwareMap[$groupSlug]);
    }

    /**
     * @param string $value
     * @return string
     */
    public function normalizeGroupSlug($value)
    {
        $value = strtolower(trim((string) $value));
        if ($value === '*' || $value === '') {
            return $value;
        }

        $value = str_replace(array('_', ' '), '-', $value);
        $value = preg_replace('/[^a-z0-9-]+/', '-', $value);
        $value = preg_replace('/-+/', '-', (string) $value);

        return trim((string) $value, '-');
    }

    /**
     * Isolated mock snapshot builder for future-mode tests (not production data).
     *
     * @param array $softwareState module_key => bool
     * @param array|null $submoduleMap software_key => list/map of group slugs; null = software-only
     * @param bool $providerOk
     * @return array
     */
    public static function mockSnapshot(array $softwareState, $submoduleMap = null, $providerOk = true)
    {
        if (!$providerOk) {
            return array(
                'provider_ok' => false,
                'subscription_level' => self::LEVEL_UNKNOWN,
                'software_state' => array(),
                'customer_subscription_keys' => array(),
                'granular_enabled' => false,
                'submodule_map' => array(),
                'message' => 'Mock subscription provider unavailable.',
                'brand_id' => '',
                'branch_id' => '',
            );
        }

        $active = array();
        $state = array();
        foreach ($softwareState as $key => $isActive) {
            $key = strtolower(trim((string) $key));
            if ($key === '') {
                continue;
            }
            $state[$key] = !empty($isActive);
            if (!empty($isActive)) {
                $active[] = $key;
            }
        }

        $granular = is_array($submoduleMap);
        $normalizedMap = array();
        if ($granular) {
            foreach ($submoduleMap as $softwareKey => $groups) {
                $softwareKey = strtolower(trim((string) $softwareKey));
                if ($softwareKey === '') {
                    continue;
                }
                $groupMap = array();
                if (is_array($groups)) {
                    $isList = array_keys($groups) === range(0, count($groups) - 1);
                    foreach ($groups as $gk => $gv) {
                        if ($isList) {
                            $slug = strtolower(trim((string) $gv));
                            if ($slug !== '') {
                                $groupMap[$slug] = true;
                            }
                        } elseif (!empty($gv)) {
                            $slug = strtolower(trim((string) $gk));
                            if ($slug !== '') {
                                $groupMap[$slug] = true;
                            }
                        }
                    }
                }
                $normalizedMap[$softwareKey] = $groupMap;
            }
        }

        return array(
            'provider_ok' => true,
            'subscription_level' => $granular ? self::LEVEL_SUBMODULE : self::LEVEL_SOFTWARE,
            'software_state' => $state,
            'customer_subscription_keys' => $active,
            'granular_enabled' => $granular,
            'submodule_map' => $normalizedMap,
            'message' => 'Mock subscription snapshot.',
            'brand_id' => 'BR_MOCK',
            'branch_id' => 'BH_MOCK',
        );
    }
}
