<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * DMS ↔ ERP module integration settings.
 * PHP 7.4.33 compatible.
 */
class DmsErp extends BaseConfig
{
    /** @var bool Enable live ERP lookups before catalog fallback */
    public $enableErpIntegration = true;

    /** @var bool Use hardcoded catalog when live sources return nothing */
    public $fallbackCatalog = true;

    /** @var string Optional shared token for api/v1/erp/* */
    public $apiToken = '';

    /**
     * Per-module adapter configuration.
     * adapter: erp_registry | ems_db | finance_db | erp_bridge | http_api
     */
    public $modules = array(
        'HRMS' => array(
            'slug' => 'hrms',
            'adapter' => 'ems_db',
            'record_table' => 'ems_employees',
            'record_no_column' => 'employee_code',
            'api_url' => '',
        ),
        'Finance' => array(
            'slug' => 'finance',
            'adapter' => 'unavailable',
            'api_url' => '',
        ),
        'Procurement' => array(
            'slug' => 'procurement',
            'adapter' => 'procurement',
            'api_url' => '',
        ),
        'Inventory' => array(
            'slug' => 'inventory',
            'adapter' => 'erp_bridge',
            'api_url' => '',
        ),
        'Sales' => array(
            'slug' => 'sales',
            'adapter' => 'sales',
            'api_url' => '',
        ),
        'Assets' => array(
            'slug' => 'assets',
            'adapter' => 'assets',
            'api_url' => '',
        ),
    );

    public function __construct()
    {
        parent::__construct();

        $token = getenv('DMS_ERP_API_TOKEN');
        if ($token !== false && trim((string) $token) !== '') {
            $this->apiToken = trim((string) $token);
        }

        $enabled = getenv('DMS_ERP_INTEGRATION_ENABLED');
        if ($enabled !== false) {
            $this->enableErpIntegration = in_array(strtolower(trim((string) $enabled)), array('1', 'true', 'yes', 'on'), true);
        }
    }
}
