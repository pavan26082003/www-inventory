<?php

namespace App\Services\Factor;

/**
 * Single Factor module-key dictionary for every module.
 *
 * Official grant keys live in Factor. App cards and older rows use aliases.
 * Call canonicalize() before decide/check/sync. Do not duplicate these maps.
 * PHP 7.4.33 compatible.
 */
final class FactorModuleKeys
{
    const SALES_CRM = 'sales_crm';
    const FINANCE = 'finance';
    const HRMS = 'hrms';
    const PROCUREMENT = 'procurement';
    const DOCUMENTS = 'documents';
    const ASSET_MANAGEMENT = 'asset_management';
    const INVENTORY = 'inventory';
    const API_GUIDE = 'api_guide';
    const CUSTOMER_SUPPORT = 'customer_support';
    const ATTENDANCE = 'attendance';

    private function __construct()
    {
    }

    /**
     * Normalize spelling and map aliases to the official Factor grant key.
     *
     * @param mixed $key
     * @return string
     */
    public static function canonicalize($key)
    {
        $key = self::normalize($key);
        if ($key === '') {
            return '';
        }

        static $aliases = array(
            'sales' => self::SALES_CRM,
            'crm' => self::SALES_CRM,
            'salescrm' => self::SALES_CRM,
            'sales_crm' => self::SALES_CRM,
            'dms' => self::DOCUMENTS,
            'document' => self::DOCUMENTS,
            'documents' => self::DOCUMENTS,
            'hr' => self::HRMS,
            'hrms' => self::HRMS,
            'asset' => self::ASSET_MANAGEMENT,
            'assets' => self::ASSET_MANAGEMENT,
            'ams' => self::ASSET_MANAGEMENT,
            'asset_management' => self::ASSET_MANAGEMENT,
            'finance' => self::FINANCE,
            'procurement' => self::PROCUREMENT,
            'inventory' => self::INVENTORY,
            'api_guide' => self::API_GUIDE,
            'customer_support' => self::CUSTOMER_SUPPORT,
            'attendance' => self::ATTENDANCE,
        );

        return isset($aliases[$key]) ? $aliases[$key] : $key;
    }

    /**
     * Keys used when querying user_module_access.
     * Factor DB cleanup stores official keys only. canonicalize() still
     * accepts legacy spellings from callers and JSON decode.
     *
     * @param mixed $key
     * @return string[]
     */
    public static function grantLookupKeys($key)
    {
        $canonical = self::canonicalize($key);
        return $canonical === '' ? array() : array($canonical);
    }

    /**
     * Applications-page / URL id => Factor grant keys that authorize it.
     *
     * @param mixed $appId
     * @return string[]
     */
    public static function authKeysForApp($appId)
    {
        $appId = strtolower(trim((string) $appId));
        $map = array(
            'procurement' => array(self::PROCUREMENT),
            'asset-management' => array(self::ASSET_MANAGEMENT),
            'asset_management' => array(self::ASSET_MANAGEMENT),
            'finance' => array(self::FINANCE),
            'hrms' => array(self::HRMS),
            'hr' => array(self::HRMS),
            'sales' => array(self::SALES_CRM),
            'sales-crm' => array(self::SALES_CRM),
            'sales_crm' => array(self::SALES_CRM),
            'crm' => array(self::SALES_CRM),
            'documents' => array(self::DOCUMENTS),
            'dms' => array(self::DOCUMENTS),
            'document' => array(self::DOCUMENTS),
            'inventory' => array(self::INVENTORY),
            'api-guide' => array(self::API_GUIDE),
            'api_guide' => array(self::API_GUIDE),
            'customer-support' => array(self::CUSTOMER_SUPPORT),
            'customer_support' => array(self::CUSTOMER_SUPPORT),
            'attendance' => array(self::ATTENDANCE),
        );

        return isset($map[$appId]) ? $map[$appId] : array();
    }

    /**
     * Applications-page / module id => local route after Factor allows access.
     *
     * @param mixed $appId
     * @return string
     */
    public static function routeForApp($appId)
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
            'customer_support' => 'customer-support',
            'attendance' => 'hrms/admin',
        );

        return isset($map[$appId]) ? $map[$appId] : '';
    }

    /**
     * @param mixed $a
     * @param mixed $b
     * @return bool
     */
    public static function same($a, $b)
    {
        $left = self::canonicalize($a);
        $right = self::canonicalize($b);
        return $left !== '' && $left === $right;
    }

    /**
     * @param mixed $key
     * @return string
     */
    public static function normalize($key)
    {
        $key = strtolower(trim((string) $key));
        $key = str_replace(array('-', ' '), '_', $key);
        $key = preg_replace('/[^a-z0-9_]/', '', $key);
        return is_string($key) ? $key : '';
    }
}
