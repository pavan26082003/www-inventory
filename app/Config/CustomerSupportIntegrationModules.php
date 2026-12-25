<?php

namespace Config;

/**
 * Customer Support integration module registry.
 *
 * Generic module identifiers only. This is not a copy of HRMS/Finance
 * master data. PHP 7.4.33 compatible.
 */
class CustomerSupportIntegrationModules
{
    /**
     * @return array
     */
    public static function catalog()
    {
        return array(
            'HRMS' => array('name' => 'HRMS', 'enabled' => true),
            'FINANCE' => array('name' => 'Finance / ERP', 'enabled' => true),
            'INVENTORY' => array('name' => 'Inventory', 'enabled' => true),
            'PROCUREMENT' => array('name' => 'Procurement', 'enabled' => true),
            'CRM' => array('name' => 'CRM / Sales', 'enabled' => true),
            'SALES' => array('name' => 'Sales', 'enabled' => true),
            'PMS' => array('name' => 'PMS', 'enabled' => true),
            'DMS' => array('name' => 'DMS', 'enabled' => true),
            'MANUFACTURING' => array('name' => 'Manufacturing', 'enabled' => true),
            'ASSET' => array('name' => 'Asset Management', 'enabled' => true),
            'GRID' => array('name' => 'Grid', 'enabled' => true),
            'VISITOR' => array('name' => 'Visitor Management', 'enabled' => true)
        );
    }

    /**
     * @return string[]
     */
    public static function codes()
    {
        return array_keys(self::catalog());
    }

    /**
     * @param string $code
     * @return bool
     */
    public static function isKnown($code)
    {
        $code = strtoupper(trim((string) $code));
        $catalog = self::catalog();
        return $code !== '' && isset($catalog[$code]) && !empty($catalog[$code]['enabled']);
    }

    /**
     * @param string $code
     * @return string
     */
    public static function normalize($code)
    {
        return strtoupper(trim((string) $code));
    }

    /**
     * Explicit Customer Support source code to an ERP module_key.
     * Overlapping codes reuse ErpAuthorization::moduleBinding().
     * ASSET, DMS, MANUFACTURING and PMS are not authorization source codes.
     * GRID and VISITOR stay unbound because they have no ERP module.
     *
     * @param string $code
     * @return string
     */
    public static function erpModuleKey($code)
    {
        $code = self::normalize($code);
        $supportOnly = array(
            'ASSET' => 'asset_management',
            'DMS' => 'documents',
            'MANUFACTURING' => 'production',
            'PMS' => 'project_management'
        );
        if (isset($supportOnly[$code])) {
            return $supportOnly[$code];
        }
        if (!self::isKnown($code)) {
            return '';
        }

        $binding = ErpAuthorization::moduleBinding($code);
        if (!is_array($binding) || empty($binding['module_key'])) {
            return '';
        }

        return (string) $binding['module_key'];
    }
}
