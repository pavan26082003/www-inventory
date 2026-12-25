<?php

namespace App\Models\AssetManagement;

use Config\AssetManagement_Database;
use Config\Database;

/**
 * Single connection boundary for the ERP common-request database.
 *
 * Deployments that already expose a host CodeIgniter database group can set
 * AMS_ERP_DB_GROUP. The module's documented AMS_ERP_DB_* configuration remains
 * the portable default. Business-module databases are never opened here.
 */
final class AmsErpConnection
{
    /** @var mixed|null */
    protected static $connection;

    /**
     * @return mixed CodeIgniter database connection
     */
    public static function connect()
    {
        if (self::$connection !== null) {
            return self::$connection;
        }

        $group = trim((string) getenv('AMS_ERP_DB_GROUP'));
        if ($group !== '') {
            self::$connection = Database::connect($group);
            return self::$connection;
        }

        $cfg = new AssetManagement_Database();
        self::$connection = Database::connect($cfg->erp_core, false);
        return self::$connection;
    }
}
