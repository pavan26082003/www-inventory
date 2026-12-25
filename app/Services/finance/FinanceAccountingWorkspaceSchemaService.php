<?php

namespace App\Services\finance;

use Config\Finance_Database;

/**
 * Additive schema for Accounting Workspace V2.
 * Does not change posting/reversal/period-lock behaviour.
 * PHP 7.4.33 compatible.
 */
class FinanceAccountingWorkspaceSchemaService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    protected $db;

    public function __construct($db = null)
    {
        $this->db = $db ?: Finance_Database::ci();
    }

    public function ensure(): void
    {
        $this->ensureSubledgersTable();
        $this->ensureBillAllocationsTable();
        $this->ensureVoucherLinePartyColumns();
        $this->ensureGlEntryPartyColumns();
        $this->ensureGroupAliasColumn();
        $this->ensureLedgerPartyColumns();
        if (method_exists($this->db, 'resetDataCache')) {
            $this->db->resetDataCache();
        }
    }

    protected function ensureSubledgersTable(): void
    {
        if ($this->db->tableExists('finance_subledgers')) {
            return;
        }
        $this->db->query("CREATE TABLE IF NOT EXISTS `finance_subledgers` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `company_id` INT UNSIGNED NOT NULL,
            `branch_id` INT UNSIGNED NULL,
            `subledger_code` VARCHAR(60) NOT NULL,
            `subledger_name` VARCHAR(190) NOT NULL,
            `alias` VARCHAR(120) NULL,
            `subledger_type` VARCHAR(30) NOT NULL DEFAULT 'other',
            `entity_id` INT UNSIGNED NULL,
            `control_account_id` INT UNSIGNED NULL,
            `opening_balance` DECIMAL(18,2) NOT NULL DEFAULT 0,
            `opening_side` VARCHAR(10) NULL,
            `bill_wise_enabled` TINYINT(1) NOT NULL DEFAULT 1,
            `credit_days` INT NOT NULL DEFAULT 30,
            `gstin` VARCHAR(20) NULL,
            `pan` VARCHAR(20) NULL,
            `address` VARCHAR(255) NULL,
            `state` VARCHAR(80) NULL,
            `status` VARCHAR(20) NOT NULL DEFAULT 'active',
            `created_by` INT NULL,
            `updated_by` INT NULL,
            `created_at` DATETIME NULL,
            `updated_at` DATETIME NULL,
            `deleted_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_fin_subledger_company_code` (`company_id`, `subledger_code`),
            KEY `idx_fin_subledger_company_name` (`company_id`, `subledger_name`),
            KEY `idx_fin_subledger_type` (`company_id`, `subledger_type`),
            KEY `idx_fin_subledger_control` (`company_id`, `control_account_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    protected function ensureBillAllocationsTable(): void
    {
        if ($this->db->tableExists('finance_bill_allocations')) {
            return;
        }
        $this->db->query("CREATE TABLE IF NOT EXISTS `finance_bill_allocations` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `company_id` INT UNSIGNED NOT NULL,
            `subledger_id` BIGINT UNSIGNED NULL,
            `voucher_id` INT UNSIGNED NOT NULL,
            `voucher_line_id` INT UNSIGNED NULL,
            `bill_reference_type` VARCHAR(40) NOT NULL DEFAULT 'purchase_invoice',
            `bill_reference_id` INT UNSIGNED NULL,
            `bill_reference_no` VARCHAR(80) NULL,
            `allocated_amount` DECIMAL(18,2) NOT NULL DEFAULT 0,
            `created_at` DATETIME NULL,
            `updated_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            KEY `idx_fin_bill_alloc_voucher` (`company_id`, `voucher_id`),
            KEY `idx_fin_bill_alloc_party` (`company_id`, `subledger_id`),
            KEY `idx_fin_bill_alloc_bill` (`bill_reference_type`, `bill_reference_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    protected function ensureVoucherLinePartyColumns(): void
    {
        if (!$this->db->tableExists('finance_voucher_lines')) {
            return;
        }
        $cols = array(
            'subledger_id' => "ALTER TABLE `finance_voucher_lines` ADD COLUMN `subledger_id` BIGINT UNSIGNED NULL DEFAULT NULL AFTER `account_id`",
            'subledger_type' => "ALTER TABLE `finance_voucher_lines` ADD COLUMN `subledger_type` VARCHAR(30) NULL DEFAULT NULL AFTER `subledger_id`",
            'bill_reference_type' => "ALTER TABLE `finance_voucher_lines` ADD COLUMN `bill_reference_type` VARCHAR(40) NULL DEFAULT NULL AFTER `project_code`",
            'bill_reference_id' => "ALTER TABLE `finance_voucher_lines` ADD COLUMN `bill_reference_id` INT UNSIGNED NULL DEFAULT NULL AFTER `bill_reference_type`",
            'bill_reference_no' => "ALTER TABLE `finance_voucher_lines` ADD COLUMN `bill_reference_no` VARCHAR(80) NULL DEFAULT NULL AFTER `bill_reference_id`",
        );
        foreach ($cols as $col => $sql) {
            try {
                if (!$this->db->fieldExists($col, 'finance_voucher_lines')) {
                    $this->db->query($sql);
                }
            } catch (\Throwable $e) {
                // Ignore race / exist.
            }
        }
    }

    protected function ensureGlEntryPartyColumns(): void
    {
        if (!$this->db->tableExists('finance_gl_ledger_entries')) {
            return;
        }
        $cols = array(
            'subledger_id' => "ALTER TABLE `finance_gl_ledger_entries` ADD COLUMN `subledger_id` BIGINT UNSIGNED NULL DEFAULT NULL AFTER `account_id`",
            'subledger_type' => "ALTER TABLE `finance_gl_ledger_entries` ADD COLUMN `subledger_type` VARCHAR(30) NULL DEFAULT NULL AFTER `subledger_id`",
        );
        foreach ($cols as $col => $sql) {
            try {
                if (!$this->db->fieldExists($col, 'finance_gl_ledger_entries')) {
                    $this->db->query($sql);
                }
            } catch (\Throwable $e) {
                // Ignore.
            }
        }
    }

    protected function ensureGroupAliasColumn(): void
    {
        if (!$this->db->tableExists('finance_gl_account_groups')) {
            return;
        }
        $cols = array(
            'alias' => "ALTER TABLE `finance_gl_account_groups` ADD COLUMN `alias` VARCHAR(120) NULL DEFAULT NULL AFTER `group_name`",
            'tally_key' => "ALTER TABLE `finance_gl_account_groups` ADD COLUMN `tally_key` VARCHAR(80) NULL DEFAULT NULL AFTER `group_code`",
        );
        foreach ($cols as $col => $sql) {
            try {
                if (!$this->db->fieldExists($col, 'finance_gl_account_groups')) {
                    $this->db->query($sql);
                }
            } catch (\Throwable $e) {
                // Ignore.
            }
        }
    }

    protected function ensureLedgerPartyColumns(): void
    {
        if (!$this->db->tableExists('finance_gl_accounts')) {
            return;
        }
        $cols = array(
            'alias' => "ALTER TABLE `finance_gl_accounts` ADD COLUMN `alias` VARCHAR(120) NULL DEFAULT NULL AFTER `account_name`",
            'gstin' => "ALTER TABLE `finance_gl_accounts` ADD COLUMN `gstin` VARCHAR(20) NULL DEFAULT NULL",
            'pan' => "ALTER TABLE `finance_gl_accounts` ADD COLUMN `pan` VARCHAR(20) NULL DEFAULT NULL",
            'party_address' => "ALTER TABLE `finance_gl_accounts` ADD COLUMN `party_address` VARCHAR(255) NULL DEFAULT NULL",
            'party_state' => "ALTER TABLE `finance_gl_accounts` ADD COLUMN `party_state` VARCHAR(80) NULL DEFAULT NULL",
            'credit_days' => "ALTER TABLE `finance_gl_accounts` ADD COLUMN `credit_days` INT NULL DEFAULT NULL",
            'bill_wise_enabled' => "ALTER TABLE `finance_gl_accounts` ADD COLUMN `bill_wise_enabled` TINYINT(1) NOT NULL DEFAULT 0",
            'tax_type' => "ALTER TABLE `finance_gl_accounts` ADD COLUMN `tax_type` VARCHAR(40) NULL DEFAULT NULL",
            'gst_component' => "ALTER TABLE `finance_gl_accounts` ADD COLUMN `gst_component` VARCHAR(40) NULL DEFAULT NULL",
            'tax_rate' => "ALTER TABLE `finance_gl_accounts` ADD COLUMN `tax_rate` DECIMAL(9,4) NULL DEFAULT NULL",
            'tax_direction' => "ALTER TABLE `finance_gl_accounts` ADD COLUMN `tax_direction` VARCHAR(20) NULL DEFAULT NULL",
            'reconciliation_enabled' => "ALTER TABLE `finance_gl_accounts` ADD COLUMN `reconciliation_enabled` TINYINT(1) NOT NULL DEFAULT 0",
        );
        foreach ($cols as $col => $sql) {
            try {
                if (!$this->db->fieldExists($col, 'finance_gl_accounts')) {
                    $this->db->query($sql);
                }
            } catch (\Throwable $e) {
                // Ignore.
            }
        }
    }
}
