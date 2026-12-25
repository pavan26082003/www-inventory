<?php

namespace App\Models\finance;

use Config\Finance_Database;

/**
 * FinanceModuleInboundApiModel
 * Stores inbound API requests from procurement, inventory, assets, sales, etc.
 */
class FinanceModuleInboundApiModel
{
    /** @var \CodeIgniter\Database\BaseConnection */
    protected $db;

    protected $table = 'finance_module_inbound_requests';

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
                `company_code` VARCHAR(40) DEFAULT NULL,
                `source_module` VARCHAR(40) NOT NULL,
                `brand_id` INT UNSIGNED DEFAULT NULL,
                `branch_id` INT UNSIGNED DEFAULT NULL,
                `request_no` VARCHAR(120) NOT NULL,
                `request_type` VARCHAR(80) NOT NULL,
                `document_no` VARCHAR(120) DEFAULT NULL,
                `document_date` DATE DEFAULT NULL,
                `event_type` VARCHAR(80) DEFAULT NULL,
                `amount` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `tax_amount` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `total_amount` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `currency` VARCHAR(10) NOT NULL DEFAULT 'INR',
                `status` VARCHAR(40) NOT NULL DEFAULT 'received',
                `finance_request_id` INT UNSIGNED DEFAULT NULL,
                `posting_request_id` INT UNSIGNED DEFAULT NULL,
                `callback_reference` VARCHAR(120) DEFAULT NULL,
                `payload_json` LONGTEXT NOT NULL,
                `created_at` DATETIME NOT NULL,
                `updated_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_module_inbound_request` (`company_id`, `source_module`, `request_no`),
                KEY `idx_module_inbound_callback` (`callback_reference`),
                KEY `idx_module_inbound_document` (`document_no`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    public function findByRequestNo($companyId, $sourceModule, $requestNo)
    {
        $this->ensureTables();
        return $this->db->table($this->table)
            ->where('company_id', (int) $companyId)
            ->where('source_module', (string) $sourceModule)
            ->where('request_no', (string) $requestNo)
            ->get()
            ->getRowArray();
    }

    public function findByCallbackReference($companyId, $sourceModule, $callbackReference)
    {
        $this->ensureTables();
        return $this->db->table($this->table)
            ->where('company_id', (int) $companyId)
            ->where('source_module', (string) $sourceModule)
            ->where('callback_reference', (string) $callbackReference)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();
    }

    public function saveRequest(array $row)
    {
        $this->ensureTables();
        $existing = $this->findByRequestNo(
            (int) $row['company_id'],
            (string) $row['source_module'],
            (string) $row['request_no']
        );
        $now = date('Y-m-d H:i:s');

        if ($existing) {
            $update = $row;
            $update['updated_at'] = $now;
            unset($update['created_at']);
            $this->db->table($this->table)->where('id', (int) $existing['id'])->update($update);
            $row = array_merge($existing, $update);
            $row['id'] = (int) $existing['id'];
            $row['duplicate'] = true;
            return $row;
        }

        $row['created_at'] = $now;
        $row['updated_at'] = $now;
        $this->db->table($this->table)->insert($row);
        $row['id'] = (int) $this->db->insertID();
        $row['duplicate'] = false;
        return $row;
    }
}
