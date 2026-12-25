<?php

namespace App\Services\APIGuide;

/**
 * Display helpers for API Guide software.
 *
 * A catalogue row is identified by its own slug and access_module_key.
 * Live Control Center module_key values are matched to those fields.
 * No software name is treated as a special parent.
 *
 * PHP 7.4.33 compatible. No database writes.
 */
class APIGuideSoftwareHierarchy
{
    /**
     * ERP / subscription key for a catalogue module.
     * access_module_key is the stored mapping when it differs from the slug.
     */
    public function softwareAccessKeyForModule(array $module)
    {
        $slug = strtolower(trim((string) ($module['slug'] ?? '')));
        $accessKey = strtolower(trim((string) ($module['access_module_key'] ?? '')));

        return $this->softwareAccessKeyForSlug($slug, $accessKey);
    }

    public function softwareAccessKeyForSlug($slug, $accessModuleKey = '')
    {
        $slug = $this->canonicalSoftwareKey($slug);
        $accessModuleKey = $this->canonicalSoftwareKey($accessModuleKey);

        if ($accessModuleKey !== '') {
            return $this->entitlementKey($accessModuleKey);
        }

        return $this->entitlementKey($slug);
    }

    /**
     * Factor launch contract: several catalogue ids share one entitlement key.
     * sales and crm are sales_crm. dms is documents. This does not merge pages.
     *
     * @param string $key
     * @return string
     */
    public function entitlementKey($key)
    {
        $key = $this->canonicalSoftwareKey($key);
        $map = array(
            'sales' => 'sales_crm',
            'crm' => 'sales_crm',
            'sales_crm' => 'sales_crm',
            'dms' => 'documents',
            'document' => 'documents',
            'documents' => 'documents',
            'hr' => 'hrms',
            'hrms' => 'hrms',
            'api_guide' => 'api_guide',
            'apiguide' => 'api_guide',
        );

        return isset($map[$key]) ? $map[$key] : $key;
    }

    /**
     * Identifier normalization only. Aliases come from catalogue
     * access_module_key values, not from a fixed software list.
     *
     * @param string $key
     * @return string
     */
    public function canonicalSoftwareKey($key)
    {
        $key = strtolower(trim((string) $key));
        $key = str_replace(array('-', ' '), '_', $key);

        return $key;
    }

    /**
     * Every catalogue / Control Center key that shares one Factor entitlement.
     * Must be bidirectional: sales_crm also matches sales and crm (and hr↔hrms).
     *
     * @param string $key
     * @return string[]
     */
    public function equivalentSoftwareKeys($key)
    {
        $canonical = $this->canonicalSoftwareKey($key);
        if ($canonical === '') {
            return array();
        }

        $entitlement = $this->entitlementKey($canonical);
        $groups = array(
            'sales_crm' => array('sales', 'crm', 'sales_crm'),
            'documents' => array('dms', 'document', 'documents'),
            'hrms' => array('hr', 'hrms'),
            'api_guide' => array('api_guide', 'apiguide'),
        );

        if ($entitlement !== '' && isset($groups[$entitlement])) {
            return $groups[$entitlement];
        }

        return array($canonical);
    }

    /**
     * @param array $module
     * @return string
     */
    public function childAccessKeyForModule(array $module)
    {
        return '';
    }

    public function childAccessKeyForSlug($slug)
    {
        return '';
    }

    public function softwareDisplayNameForModule(array $module)
    {
        $name = trim((string) ($module['name'] ?? ''));
        if ($name !== '') {
            return $name;
        }

        $key = $this->softwareAccessKeyForModule($module);

        return $key !== '' ? $key : 'Module';
    }

    public function softwareDisplayNameForKey($softwareKey)
    {
        return $this->canonicalSoftwareKey($softwareKey);
    }

    public function decorateModule(array $module)
    {
        $softwareKey = $this->softwareAccessKeyForModule($module);
        $module['software_key'] = $softwareKey;
        $module['software_name'] = $this->softwareDisplayNameForModule($module);
        $module['child_access_key'] = '';
        $module['is_sales_crm_child'] = false;
        $module['href'] = $this->moduleHref($module);

        return $module;
    }

    public function decorateModules(array $modules)
    {
        foreach ($modules as $i => $module) {
            if (!is_array($module)) {
                continue;
            }
            $modules[$i] = $this->decorateModule($module);
        }

        return $modules;
    }

    /**
     * One navigation group per catalogue module. No synthetic parents.
     *
     * @param array $modules
     * @return array<int,array<string,mixed>>
     */
    public function groupErpModulesForDisplay(array $modules)
    {
        $groups = array();
        foreach ($modules as $module) {
            if (!is_array($module)) {
                continue;
            }
            $decorated = $this->decorateModule($module);
            $slug = strtolower(trim((string) ($decorated['slug'] ?? '')));
            $softwareKey = strtolower(trim((string) ($decorated['software_key'] ?? '')));
            if ($slug === '' && $softwareKey === '') {
                continue;
            }
            $groups[] = array(
                'key' => (string) ($decorated['software_key'] ?? $slug),
                'name' => (string) ($decorated['name'] ?? 'Module'),
                'is_group' => false,
                'children' => array($decorated),
                'module' => $decorated,
                'endpoint_count' => (int) ($decorated['endpoint_count'] ?? 0),
            );
        }

        return $groups;
    }

    /**
     * Dashboard cards keep each catalogue module addressable by its slug.
     *
     * @param array $erpModules
     * @return array<int,array<string,mixed>>
     */
    public function dashboardSoftwareCards(array $erpModules)
    {
        $cards = array();
        foreach ($erpModules as $module) {
            if (!is_array($module)) {
                continue;
            }
            $decorated = $this->decorateModule($module);
            $decorated['is_software_group'] = false;
            $cards[] = $decorated;
        }

        return $cards;
    }

    /**
     * @param array $module
     * @return string
     */
    public function moduleHref(array $module)
    {
        if (($module['documentation_state'] ?? '') === 'empty') {
            return '';
        }
        $slug = strtolower(trim((string) ($module['slug'] ?? '')));
        if ($slug === '') {
            return '';
        }

        return 'api-guide/module/' . rawurlencode($slug);
    }
}
