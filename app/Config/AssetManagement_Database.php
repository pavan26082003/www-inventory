<?php

namespace Config;

use CodeIgniter\Database\Config;

/** Database groups used by Asset Management. Override credentials with environment configuration. */
class AssetManagement_Database extends Config
{
    public $defaultGroup = 'asset_management';

    public $asset_management = array(
        'DSN' => '', 'hostname' => 'localhost', 'username' => 'root', 'password' => 'mysql',
        'database' => 'amserp_db', 'DBDriver' => 'MySQLi', 'DBPrefix' => '', 'pConnect' => false,
        'DBDebug' => (ENVIRONMENT !== 'production'), 'charset' => 'utf8mb4',
        'DBCollat' => 'utf8mb4_unicode_ci', 'swapPre' => '', 'encrypt' => false,
        'compress' => false, 'strictOn' => false, 'failover' => array(), 'port' => 3306,
    );

    public $erp_core = array(
        'DSN' => '', 'hostname' => 'localhost', 'username' => 'root', 'password' => 'mysql',
        'database' => 'erp_db', 'DBDriver' => 'MySQLi', 'DBPrefix' => '', 'pConnect' => false,
        'DBDebug' => (ENVIRONMENT !== 'production'), 'charset' => 'utf8mb4',
        'DBCollat' => 'utf8mb4_unicode_ci', 'swapPre' => '', 'encrypt' => false,
        'compress' => false, 'strictOn' => false, 'failover' => array(), 'port' => 3306,
    );

    public function __construct()
    {
        parent::__construct();
        $this->asset_management = $this->applyEnv($this->asset_management, 'AMS_DB');
        $this->erp_core = $this->applyEnv($this->erp_core, 'AMS_ERP_DB');
        // Do not auto-create an Asset Management database. Shared request data lives in erp_db.
    }

    protected function applyEnv(array $group, $prefix)
    {
        $map = array(
            'hostname' => $prefix . '_HOST',
            'username' => $prefix . '_USER',
            'password' => $prefix . '_PASS',
            'database' => $prefix . '_NAME',
            'port' => $prefix . '_PORT',
        );
        foreach ($map as $key => $env) {
            $value = getenv($env);
            if ($value === false || $value === null || $value === '') {
                continue;
            }
            $group[$key] = $key === 'port' ? (int) $value : $value;
        }
        return $group;
    }


}
