<?php

namespace App\Models\finance;

use Config\Finance_Database;

/**
 * FinanceBankPaymentModel
 * Bank payment queue persistence for Banking & Cash.
 */
class FinanceBankPaymentModel
{
    /** @var \CodeIgniter\Database\BaseConnection */
    protected $db;

    protected $table = 'finance_bank_payment_requests';

    public function __construct()
    {
        $this->db = Finance_Database::ci();
    }

    public function ensureTable()
    {
        if (!$this->db->tableExists($this->table)) {
            $this->db->query("
            CREATE TABLE `{$this->table}` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `company_id` INT UNSIGNED NOT NULL,
                `branch_id` INT UNSIGNED DEFAULT NULL,
                `posting_request_id` INT UNSIGNED DEFAULT NULL,
                `finance_request_id` INT UNSIGNED DEFAULT NULL,
                `payment_request_no` VARCHAR(60) NOT NULL,
                `source_module` VARCHAR(50) DEFAULT NULL,
                `source_ref_no` VARCHAR(120) DEFAULT NULL,
                `event_type` VARCHAR(80) DEFAULT NULL,
                `payee_type` VARCHAR(50) DEFAULT NULL,
                `payee_id` INT UNSIGNED DEFAULT NULL,
                `payee_name` VARCHAR(180) DEFAULT NULL,
                `amount` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `payment_mode` VARCHAR(40) DEFAULT 'NEFT',
                `pay_from_account` VARCHAR(120) DEFAULT NULL,
                `beneficiary_account_no` VARCHAR(80) DEFAULT NULL,
                `beneficiary_ifsc` VARCHAR(20) DEFAULT NULL,
                `beneficiary_upi` VARCHAR(80) DEFAULT NULL,
                `payment_date` DATE DEFAULT NULL,
                `due_date` DATE DEFAULT NULL,
                `status` VARCHAR(30) NOT NULL DEFAULT 'ready',
                `bank_status` VARCHAR(40) DEFAULT NULL,
                `bank_reference_no` VARCHAR(120) DEFAULT NULL,
                `utr_no` VARCHAR(120) DEFAULT NULL,
                `callback_reference` VARCHAR(120) DEFAULT NULL,
                `callback_url` VARCHAR(255) DEFAULT NULL,
                `callback_status` VARCHAR(30) DEFAULT NULL,
                `callback_sent_at` DATETIME DEFAULT NULL,
                `callback_response_json` LONGTEXT DEFAULT NULL,
                `api_endpoint` VARCHAR(255) DEFAULT NULL,
                `api_request_json` LONGTEXT DEFAULT NULL,
                `api_response_json` LONGTEXT DEFAULT NULL,
                `api_http_status` INT DEFAULT NULL,
                `api_error` TEXT DEFAULT NULL,
                `status_checked_at` DATETIME DEFAULT NULL,
                `status_response_json` LONGTEXT DEFAULT NULL,
                `idempotency_key` VARCHAR(191) DEFAULT NULL,
                `remarks` TEXT DEFAULT NULL,
                `payload_json` LONGTEXT DEFAULT NULL,
                `source_voucher_id` INT UNSIGNED DEFAULT NULL,
                `source_voucher_no` VARCHAR(80) DEFAULT NULL,
                `payment_voucher_id` INT UNSIGNED DEFAULT NULL,
                `payment_voucher_no` VARCHAR(80) DEFAULT NULL,
                `voucher_id` INT UNSIGNED DEFAULT NULL,
                `voucher_no` VARCHAR(80) DEFAULT NULL,
                `failure_reason` TEXT DEFAULT NULL,
                `sent_to_bank_at` DATETIME DEFAULT NULL,
                `processing_at` DATETIME DEFAULT NULL,
                `paid_at` DATETIME DEFAULT NULL,
                `completed_at` DATETIME DEFAULT NULL,
                `rejected_at` DATETIME DEFAULT NULL,
                `failed_at` DATETIME DEFAULT NULL,
                `receipt_no` VARCHAR(80) DEFAULT NULL,
                `receipt_json` LONGTEXT DEFAULT NULL,
                `created_by` INT UNSIGNED DEFAULT NULL,
                `created_at` DATETIME NOT NULL,
                `updated_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_bank_pay_company_status` (`company_id`, `status`),
                KEY `idx_bank_pay_posting` (`posting_request_id`),
                KEY `idx_bank_pay_fin_request` (`finance_request_id`),
                KEY `idx_bank_pay_reference` (`payment_request_no`, `bank_reference_no`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        } else {
            $this->ensureColumns();
        }

        $this->ensureSupportingTables();
    }

    protected function ensureColumns()
    {
        $columns = array(
            'branch_id' => "INT UNSIGNED DEFAULT NULL",
            'posting_request_id' => "INT UNSIGNED DEFAULT NULL",
            'finance_request_id' => "INT UNSIGNED DEFAULT NULL",
            'source_module' => "VARCHAR(50) DEFAULT NULL",
            'source_ref_no' => "VARCHAR(120) DEFAULT NULL",
            'event_type' => "VARCHAR(80) DEFAULT NULL",
            'payee_type' => "VARCHAR(50) DEFAULT NULL",
            'payee_id' => "INT UNSIGNED DEFAULT NULL",
            'payee_name' => "VARCHAR(180) DEFAULT NULL",
            'payment_mode' => "VARCHAR(40) DEFAULT 'NEFT'",
            'pay_from_account' => "VARCHAR(120) DEFAULT NULL",
            'beneficiary_account_no' => "VARCHAR(80) DEFAULT NULL",
            'beneficiary_ifsc' => "VARCHAR(20) DEFAULT NULL",
            'beneficiary_upi' => "VARCHAR(80) DEFAULT NULL",
            'payment_date' => "DATE DEFAULT NULL",
            'due_date' => "DATE DEFAULT NULL",
            'status' => "VARCHAR(30) NOT NULL DEFAULT 'ready'",
            'bank_status' => "VARCHAR(40) DEFAULT NULL",
            'bank_reference_no' => "VARCHAR(120) DEFAULT NULL",
            'utr_no' => "VARCHAR(120) DEFAULT NULL",
            'callback_reference' => "VARCHAR(120) DEFAULT NULL",
            'callback_url' => "VARCHAR(255) DEFAULT NULL",
            'callback_status' => "VARCHAR(30) DEFAULT NULL",
            'callback_sent_at' => "DATETIME DEFAULT NULL",
            'callback_response_json' => "LONGTEXT DEFAULT NULL",
            'api_endpoint' => "VARCHAR(255) DEFAULT NULL",
            'api_request_json' => "LONGTEXT DEFAULT NULL",
            'api_response_json' => "LONGTEXT DEFAULT NULL",
            'api_http_status' => "INT DEFAULT NULL",
            'api_error' => "TEXT DEFAULT NULL",
            'status_checked_at' => "DATETIME DEFAULT NULL",
            'status_response_json' => "LONGTEXT DEFAULT NULL",
            'idempotency_key' => "VARCHAR(191) DEFAULT NULL",
            'remarks' => "TEXT DEFAULT NULL",
            'payload_json' => "LONGTEXT DEFAULT NULL",
            'source_voucher_id' => "INT UNSIGNED DEFAULT NULL",
            'source_voucher_no' => "VARCHAR(80) DEFAULT NULL",
            'payment_voucher_id' => "INT UNSIGNED DEFAULT NULL",
            'payment_voucher_no' => "VARCHAR(80) DEFAULT NULL",
            'voucher_id' => "INT UNSIGNED DEFAULT NULL",
            'voucher_no' => "VARCHAR(80) DEFAULT NULL",
            'failure_reason' => "TEXT DEFAULT NULL",
            'sent_to_bank_at' => "DATETIME DEFAULT NULL",
            'processing_at' => "DATETIME DEFAULT NULL",
            'paid_at' => "DATETIME DEFAULT NULL",
            'completed_at' => "DATETIME DEFAULT NULL",
            'rejected_at' => "DATETIME DEFAULT NULL",
            'failed_at' => "DATETIME DEFAULT NULL",
            'receipt_no' => "VARCHAR(80) DEFAULT NULL",
            'receipt_json' => "LONGTEXT DEFAULT NULL",
            'created_by' => "INT UNSIGNED DEFAULT NULL",
            'updated_at' => "DATETIME DEFAULT NULL",
        );

        foreach ($columns as $name => $definition) {
            if (!$this->db->fieldExists($name, $this->table)) {
                $this->db->query("ALTER TABLE `{$this->table}` ADD COLUMN `{$name}` {$definition}");
            }
        }
    }

    protected function ensureSupportingTables()
    {
        if (!$this->db->tableExists('finance_bank_api_logs')) {
            $this->db->query("
                CREATE TABLE `finance_bank_api_logs` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `company_id` INT UNSIGNED NOT NULL DEFAULT 0,
                    `payment_request_id` INT UNSIGNED DEFAULT NULL,
                    `payment_request_no` VARCHAR(80) DEFAULT NULL,
                    `action` VARCHAR(40) NOT NULL,
                    `endpoint_url` VARCHAR(255) DEFAULT NULL,
                    `http_status` INT DEFAULT NULL,
                    `normalized_status` VARCHAR(40) DEFAULT NULL,
                    `request_json` LONGTEXT DEFAULT NULL,
                    `response_json` LONGTEXT DEFAULT NULL,
                    `error_message` TEXT DEFAULT NULL,
                    `created_at` DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    KEY `idx_bank_api_payment` (`company_id`, `payment_request_id`),
                    KEY `idx_bank_api_created` (`created_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }

        if (!$this->db->tableExists('finance_payment_receipts')) {
            $this->db->query("
                CREATE TABLE `finance_payment_receipts` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `company_id` INT UNSIGNED NOT NULL,
                    `payment_request_id` INT UNSIGNED NOT NULL,
                    `payment_request_no` VARCHAR(80) DEFAULT NULL,
                    `receipt_no` VARCHAR(80) NOT NULL,
                    `voucher_id` INT UNSIGNED DEFAULT NULL,
                    `voucher_no` VARCHAR(80) DEFAULT NULL,
                    `payee_name` VARCHAR(180) DEFAULT NULL,
                    `amount` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                    `paid_amount` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                    `payment_mode` VARCHAR(40) DEFAULT NULL,
                    `bank_reference_no` VARCHAR(120) DEFAULT NULL,
                    `utr_no` VARCHAR(120) DEFAULT NULL,
                    `paid_at` DATETIME DEFAULT NULL,
                    `source_module` VARCHAR(80) DEFAULT NULL,
                    `source_ref_no` VARCHAR(120) DEFAULT NULL,
                    `receipt_status` VARCHAR(30) NOT NULL DEFAULT 'paid',
                    `receipt_json` LONGTEXT DEFAULT NULL,
                    `share_target` VARCHAR(120) DEFAULT NULL,
                    `share_notes` TEXT DEFAULT NULL,
                    `shared_at` DATETIME DEFAULT NULL,
                    `shared_by` INT UNSIGNED DEFAULT NULL,
                    `created_at` DATETIME NOT NULL,
                    `updated_at` DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uq_payment_receipt_request` (`payment_request_id`),
                    KEY `idx_payment_receipt_company` (`company_id`, `receipt_status`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }

        $receiptColumns = array(
            'payment_request_no' => "VARCHAR(80) DEFAULT NULL",
            'voucher_no' => "VARCHAR(80) DEFAULT NULL",
            'payee_name' => "VARCHAR(180) DEFAULT NULL",
            'amount' => "DECIMAL(18,2) NOT NULL DEFAULT 0.00",
            'paid_amount' => "DECIMAL(18,2) NOT NULL DEFAULT 0.00",
            'payment_mode' => "VARCHAR(40) DEFAULT NULL",
            'bank_reference_no' => "VARCHAR(120) DEFAULT NULL",
            'utr_no' => "VARCHAR(120) DEFAULT NULL",
            'paid_at' => "DATETIME DEFAULT NULL",
            'source_module' => "VARCHAR(80) DEFAULT NULL",
            'source_ref_no' => "VARCHAR(120) DEFAULT NULL",
            'receipt_status' => "VARCHAR(30) NOT NULL DEFAULT 'paid'",
            'receipt_json' => "LONGTEXT DEFAULT NULL",
            'share_target' => "VARCHAR(120) DEFAULT NULL",
            'share_notes' => "TEXT DEFAULT NULL",
            'shared_at' => "DATETIME DEFAULT NULL",
            'shared_by' => "INT UNSIGNED DEFAULT NULL",
        );
        foreach ($receiptColumns as $name => $definition) {
            if (!$this->db->fieldExists($name, 'finance_payment_receipts')) {
                $this->db->query("ALTER TABLE `finance_payment_receipts` ADD COLUMN `{$name}` {$definition}");
            }
        }
    }

}
