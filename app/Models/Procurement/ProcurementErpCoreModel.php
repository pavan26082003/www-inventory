<?php

namespace App\Models\Procurement;

use CodeIgniter\Model;
use Config\Database;
use Config\ERP_Database;
use Config\Procurement_Database;

/**
 * Base model for ERP core DB reads/writes.
 * Prefers shared ERP_Database::ci() so hostname/auth match other modules (MySQL 5 safe).
 */
class ProcurementErpCoreModel extends Model
{
    public function __construct()
    {
        $db = null;

        try {
            $db = ERP_Database::ci();
        } catch (\Throwable $e) {
            $db = null;
        }

        if ($db === null) {
            $cfg = new Procurement_Database();
            $db = Database::connect($cfg->erp_core, false);
        }

        if (empty($db) || empty($db->connID)) {
            try {
                if ($db) {
                    $db->initialize();
                }
            } catch (\Throwable $e) {
            }
        }

        if (empty($db) || empty($db->connID)) {
            throw new \RuntimeException('Unable to connect to ERP database (erp_db). Check ERP_DB_* settings for MySQL.');
        }

        parent::__construct($db);
    }
}
