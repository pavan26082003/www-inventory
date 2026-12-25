<?php

namespace App\Models\finance;

use Config\Finance_Database;

/**
 * FinanceHrmsPayrollApiModel
 * Persistence for HRMS → Finance payroll API payloads.
 * PHP 7.4.33 compatible.
 */
class FinanceHrmsPayrollApiModel
{
    /** @var \CodeIgniter\Database\BaseConnection */
    protected $db;

    protected $configTable = 'finance_hrms_payroll_config_snapshots';
    protected $paymentTable = 'finance_hrms_payroll_payment_requests';

    public function __construct()
    {
        $this->db = Finance_Database::ci();
    }

    public function ensureTables()
    {
        if (!$this->db->tableExists($this->configTable)) {
            $this->db->query("
                CREATE TABLE `{$this->configTable}` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `company_id` INT UNSIGNED NOT NULL,
                    `company_code` VARCHAR(40) DEFAULT NULL,
                    `brand_id` INT UNSIGNED DEFAULT NULL,
                    `branch_id` INT UNSIGNED DEFAULT NULL,
                    `payroll_month` CHAR(7) NOT NULL,
                    `config_snapshot_id` VARCHAR(120) NOT NULL,
                    `effective_from` DATE DEFAULT NULL,
                    `effective_to` DATE DEFAULT NULL,
                    `currency` VARCHAR(10) NOT NULL DEFAULT 'INR',
                    `payload_json` LONGTEXT NOT NULL,
                    `created_at` DATETIME NOT NULL,
                    `updated_at` DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uq_hrms_pay_cfg_snapshot` (`company_id`, `config_snapshot_id`),
                    KEY `idx_hrms_pay_cfg_month` (`company_id`, `payroll_month`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }

        if (!$this->db->tableExists($this->paymentTable)) {
            $this->db->query("
                CREATE TABLE `{$this->paymentTable}` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `company_id` INT UNSIGNED NOT NULL,
                    `company_code` VARCHAR(40) DEFAULT NULL,
                    `brand_id` INT UNSIGNED DEFAULT NULL,
                    `branch_id` INT UNSIGNED DEFAULT NULL,
                    `request_no` VARCHAR(120) NOT NULL,
                    `request_type` VARCHAR(80) NOT NULL DEFAULT 'payroll_payment_request',
                    `payroll_run_id` INT UNSIGNED DEFAULT NULL,
                    `payroll_run_no` VARCHAR(120) DEFAULT NULL,
                    `payroll_month` CHAR(7) DEFAULT NULL,
                    `config_snapshot_id` VARCHAR(120) DEFAULT NULL,
                    `employee_count` INT UNSIGNED NOT NULL DEFAULT 0,
                    `gross_total` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                    `net_payable_total` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                    `company_cost_total` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                    `currency` VARCHAR(10) NOT NULL DEFAULT 'INR',
                    `status` VARCHAR(40) NOT NULL DEFAULT 'received',
                    `finance_request_id` INT UNSIGNED DEFAULT NULL,
                    `accrual_posting_request_id` INT UNSIGNED DEFAULT NULL,
                    `payment_posting_request_id` INT UNSIGNED DEFAULT NULL,
                    `callback_reference` VARCHAR(120) DEFAULT NULL,
                    `payload_json` LONGTEXT NOT NULL,
                    `created_at` DATETIME NOT NULL,
                    `updated_at` DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uq_hrms_pay_request_no` (`company_id`, `request_no`),
                    KEY `idx_hrms_pay_run_no` (`payroll_run_no`),
                    KEY `idx_hrms_pay_callback` (`callback_reference`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }
    }

    public function findConfigBySnapshotId($companyId, $configSnapshotId)
    {
        $this->ensureTables();
        return $this->db->table($this->configTable)
            ->where('company_id', (int) $companyId)
            ->where('config_snapshot_id', (string) $configSnapshotId)
            ->get()
            ->getRowArray();
    }

    public function saveConfigSnapshot(array $row)
    {
        $this->ensureTables();
        $existing = $this->findConfigBySnapshotId((int) $row['company_id'], (string) $row['config_snapshot_id']);
        $now = date('Y-m-d H:i:s');

        if ($existing) {
            $update = $row;
            $update['updated_at'] = $now;
            unset($update['created_at']);
            $this->db->table($this->configTable)->where('id', (int) $existing['id'])->update($update);
            $row = array_merge($existing, $update);
            $row['id'] = (int) $existing['id'];
            $row['duplicate'] = true;
            return $row;
        }

        $row['created_at'] = $now;
        $row['updated_at'] = $now;
        $this->db->table($this->configTable)->insert($row);
        $row['id'] = (int) $this->db->insertID();
        $row['duplicate'] = false;
        return $row;
    }

    public function findPaymentByRequestNo($companyId, $requestNo)
    {
        $this->ensureTables();
        return $this->db->table($this->paymentTable)
            ->where('company_id', (int) $companyId)
            ->where('request_no', (string) $requestNo)
            ->get()
            ->getRowArray();
    }

    public function findPaymentByCallbackReference($companyId, $callbackReference)
    {
        $this->ensureTables();
        return $this->db->table($this->paymentTable)
            ->where('company_id', (int) $companyId)
            ->where('callback_reference', (string) $callbackReference)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();
    }

    public function savePaymentRequest(array $row)
    {
        $this->ensureTables();
        $existing = $this->findPaymentByRequestNo((int) $row['company_id'], (string) $row['request_no']);
        $now = date('Y-m-d H:i:s');

        if ($existing) {
            $update = $row;
            $update['updated_at'] = $now;
            unset($update['created_at']);
            $this->db->table($this->paymentTable)->where('id', (int) $existing['id'])->update($update);
            $row = array_merge($existing, $update);
            $row['id'] = (int) $existing['id'];
            $row['duplicate'] = true;
            return $row;
        }

        $row['created_at'] = $now;
        $row['updated_at'] = $now;
        $this->db->table($this->paymentTable)->insert($row);
        $row['id'] = (int) $this->db->insertID();
        $row['duplicate'] = false;
        return $row;
    }

    public function updatePaymentRequest($id, array $fields)
    {
        $this->ensureTables();
        $fields['updated_at'] = date('Y-m-d H:i:s');
        $this->db->table($this->paymentTable)->where('id', (int) $id)->update($fields);
    }
}
