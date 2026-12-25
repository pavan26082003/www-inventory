<?php

namespace App\Models\finance;

use Config\Finance_Database;

/**
 * Stores ERP module bridge handoffs (procurement finance approval, etc.).
 */
class FinanceModuleBridgeModel
{
    /** @var \CodeIgniter\Database\BaseConnection */
    protected $db;

    protected $table = 'finance_module_bridge_requests';

    public function __construct()
    {
        $this->db = Finance_Database::ci();
    }

    public function ensureTables()
    {
        if ($this->db->tableExists($this->table)) {
            return;
        }

        $this->db->query("
            CREATE TABLE `{$this->table}` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `company_id` INT UNSIGNED NOT NULL,
                `brand_id` INT UNSIGNED DEFAULT NULL,
                `branch_id` INT UNSIGNED DEFAULT NULL,
                `erp_request_id` INT UNSIGNED DEFAULT NULL,
                `source_module` VARCHAR(40) NOT NULL,
                `target_module` VARCHAR(40) NOT NULL DEFAULT 'finance',
                `request_key` VARCHAR(120) NOT NULL,
                `reference_type` VARCHAR(80) DEFAULT NULL,
                `reference_id` INT UNSIGNED DEFAULT NULL,
                `request_no` VARCHAR(120) NOT NULL,
                `handoff_id` INT UNSIGNED DEFAULT NULL,
                `handoff_no` VARCHAR(120) DEFAULT NULL,
                `request_type` VARCHAR(80) NOT NULL,
                `finance_request_id` INT UNSIGNED DEFAULT NULL,
                `status` VARCHAR(40) NOT NULL DEFAULT 'pending',
                `callback_url` VARCHAR(500) DEFAULT NULL,
                `bridge_json` LONGTEXT NOT NULL,
                `payload_json` LONGTEXT NOT NULL,
                `callback_status` VARCHAR(40) DEFAULT NULL,
                `callback_response_json` LONGTEXT DEFAULT NULL,
                `callback_sent_at` DATETIME DEFAULT NULL,
                `created_at` DATETIME NOT NULL,
                `updated_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_bridge_handoff` (`company_id`, `source_module`, `reference_type`, `reference_id`),
                KEY `idx_bridge_request_no` (`request_no`),
                KEY `idx_bridge_finance_request` (`finance_request_id`),
                KEY `idx_bridge_erp_request` (`erp_request_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    public function findByHandoff($companyId, $sourceModule, $referenceType, $referenceId)
    {
        $this->ensureTables();

        return $this->db->table($this->table)
            ->where('company_id', (int) $companyId)
            ->where('source_module', (string) $sourceModule)
            ->where('reference_type', (string) $referenceType)
            ->where('reference_id', (int) $referenceId)
            ->get()
            ->getRowArray();
    }

    public function findByFinanceRequestId($companyId, $financeRequestId)
    {
        $this->ensureTables();

        return $this->db->table($this->table)
            ->where('company_id', (int) $companyId)
            ->where('finance_request_id', (int) $financeRequestId)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();
    }

    public function findByRequestNo($companyId, $sourceModule, $requestNo)
    {
        $this->ensureTables();

        return $this->db->table($this->table)
            ->where('company_id', (int) $companyId)
            ->where('source_module', (string) $sourceModule)
            ->where('request_no', (string) $requestNo)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();
    }

    public function findByErpRequestId($companyId, $erpRequestId)
    {
        $this->ensureTables();

        return $this->db->table($this->table)
            ->where('company_id', (int) $companyId)
            ->where('erp_request_id', (int) $erpRequestId)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();
    }

    public function saveRow(array $row)
    {
        $this->ensureTables();
        $now = date('Y-m-d H:i:s');

        $existing = null;
        if (!empty($row['company_id']) && !empty($row['source_module']) && !empty($row['reference_type']) && !empty($row['reference_id'])) {
            $existing = $this->findByHandoff(
                (int) $row['company_id'],
                (string) $row['source_module'],
                (string) $row['reference_type'],
                (int) $row['reference_id']
            );
        }

        if ($existing) {
            $update = $row;
            $update['updated_at'] = $now;
            unset($update['created_at']);
            $this->db->table($this->table)->where('id', (int) $existing['id'])->update($update);
            return array_merge($existing, $update, array('id' => (int) $existing['id'], 'duplicate' => true));
        }

        $row['created_at'] = $now;
        $row['updated_at'] = $now;
        $this->db->table($this->table)->insert($row);
        $row['id'] = (int) $this->db->insertID();
        $row['duplicate'] = false;

        return $row;
    }

    public function updateRow($id, array $fields)
    {
        $this->ensureTables();
        $fields['updated_at'] = date('Y-m-d H:i:s');
        $this->db->table($this->table)->where('id', (int) $id)->update($fields);
    }
}
