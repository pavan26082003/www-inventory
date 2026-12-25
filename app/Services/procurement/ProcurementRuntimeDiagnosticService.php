<?php

namespace App\Services\Procurement;

use Config\Database;
use Config\Procurement_Database;
use RuntimeException;

/** Read-only Procurement database health and workflow query proof. */
class ProcurementRuntimeDiagnosticService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    private $db;

    public function __construct()
    {
        $this->db = Database::connect(Procurement_Database::GROUP, false);
    }

    public function inspect(int $brandId = 1): array
    {
        $databaseRow = $this->db->query('SELECT DATABASE() AS database_name, 1 AS query_proof')->getRowArray();
        $databaseName = (string) ($databaseRow['database_name'] ?? '');
        if ($databaseName === '') {
            throw new RuntimeException('Procurement connection did not select a database.');
        }

        $tables = array(
            'sourcing_requests' => 'proc_pm_sourcing_requests',
            'rfqs' => 'proc_pm_rfqs',
            'quotations' => 'proc_pm_quotations',
            'purchase_orders' => 'proc_pm_purchase_orders',
            'goods_receipts' => 'proc_pm_goods_receipts',
            'vendor_invoices' => 'proc_pm_vendor_invoices',
        );
        $counts = array();
        foreach ($tables as $label => $table) {
            if (!$this->db->tableExists($table)) {
                throw new RuntimeException('Required Procurement table is missing: ' . $table);
            }
            $builder = $this->db->table($table);
            $fields = $this->db->getFieldNames($table);
            if ($brandId > 0 && in_array('brand_id', $fields, true)) {
                $builder->where('brand_id', $brandId);
            }
            $counts[$label] = (int) $builder->countAllResults();
        }

        return array(
            'ok' => true,
            'group' => Procurement_Database::GROUP,
            'database' => $databaseName,
            'brand_id' => $brandId,
            'query_proof' => (int) ($databaseRow['query_proof'] ?? 0),
            'dashboard_query' => array(
                'open_work_items' => array_sum($counts),
                'counts' => $counts,
            ),
        );
    }
}
