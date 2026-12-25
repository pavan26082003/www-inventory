<?php

namespace App\Models\finance;

/**
 * Immutable financial item snapshots on purchase/sales vouchers (Finance-owned only).
 * No live stock balances — qty/rate/tax/source refs frozen at save/post time.
 * PHP 7.4 compatible.
 */
class FinanceVoucherItemLineModel extends FinanceBaseModel
{
    protected $table = 'finance_voucher_item_lines';

    public function ensureTables(): void
    {
        $db = $this->financeDb();
        try {
            $db->query("CREATE TABLE IF NOT EXISTS `finance_voucher_item_lines` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `company_id` INT UNSIGNED NOT NULL DEFAULT 1,
              `voucher_id` INT UNSIGNED NOT NULL,
              `line_no` INT UNSIGNED NOT NULL DEFAULT 1,
              `source_item_id` INT UNSIGNED NULL DEFAULT NULL,
              `item_code` VARCHAR(80) NOT NULL DEFAULT '',
              `item_name` VARCHAR(255) NOT NULL DEFAULT '',
              `hsn_sac_code` VARCHAR(40) NULL DEFAULT NULL,
              `uom` VARCHAR(40) NULL DEFAULT NULL,
              `quantity` DECIMAL(15,4) NOT NULL DEFAULT 0,
              `unit_rate` DECIMAL(15,4) NOT NULL DEFAULT 0,
              `line_amount` DECIMAL(15,2) NOT NULL DEFAULT 0,
              `tax_amount` DECIMAL(15,2) NOT NULL DEFAULT 0,
              `po_reference` VARCHAR(120) NULL DEFAULT NULL,
              `po_id` INT UNSIGNED NULL DEFAULT NULL,
              `grn_reference` VARCHAR(120) NULL DEFAULT NULL,
              `po_qty` DECIMAL(15,4) NULL DEFAULT NULL,
              `grn_qty` DECIMAL(15,4) NULL DEFAULT NULL,
              `mapping_status` VARCHAR(40) NOT NULL DEFAULT 'not_required',
              `snapshot_json` LONGTEXT NULL,
              `is_immutable` TINYINT(1) NOT NULL DEFAULT 0,
              `created_by` INT UNSIGNED NULL DEFAULT NULL,
              `created_at` DATETIME NULL DEFAULT NULL,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_fin_voucher_item_line` (`voucher_id`, `line_no`),
              KEY `idx_fin_vil_voucher` (`company_id`, `voucher_id`),
              KEY `idx_fin_vil_item` (`source_item_id`, `item_code`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        } catch (\Throwable $e) {
            log_message('error', 'finance_voucher_item_lines ensure failed: ' . $e->getMessage());
        }
    }

    public function listForVoucher(int $companyId, int $voucherId): array
    {
        $this->ensureTables();
        if (!$this->tableExists($this->table)) {
            return array();
        }
        $rows = $this->financeDb()->table($this->table)
            ->where('company_id', $companyId)
            ->where('voucher_id', $voucherId)
            ->orderBy('line_no', 'ASC')
            ->get()
            ->getResultArray();
        return is_array($rows) ? $rows : array();
    }

    public function deleteForVoucher(int $companyId, int $voucherId, bool $allowImmutable = false): void
    {
        $this->ensureTables();
        if (!$this->tableExists($this->table)) {
            return;
        }
        $builder = $this->financeDb()->table($this->table)
            ->where('company_id', $companyId)
            ->where('voucher_id', $voucherId);
        if (!$allowImmutable) {
            $builder->where('is_immutable', 0);
        }
        $builder->delete();
    }

    public function markImmutable(int $companyId, int $voucherId): void
    {
        $this->ensureTables();
        if (!$this->tableExists($this->table)) {
            return;
        }
        $this->financeDb()->table($this->table)
            ->where('company_id', $companyId)
            ->where('voucher_id', $voucherId)
            ->update(array('is_immutable' => 1));
    }

    public function hasImmutableLines(int $companyId, int $voucherId): bool
    {
        $this->ensureTables();
        if (!$this->tableExists($this->table)) {
            return false;
        }
        $row = $this->financeDb()->table($this->table)
            ->select('id')
            ->where('company_id', $companyId)
            ->where('voucher_id', $voucherId)
            ->where('is_immutable', 1)
            ->get(1)
            ->getRowArray();
        return !empty($row['id']);
    }

    public function insertLine(array $row): int
    {
        $this->ensureTables();
        $db = $this->financeDb();
        $db->table($this->table)->insert($row);
        return (int) $db->insertID();
    }
}
