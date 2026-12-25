<?php

namespace App\Models\finance;

/**
 * Finance local reference cache for Inventory item identity (Option A).
 *
 * Not a stock Item Master and not used to drive voucher/ledger posting.
 * Posting uses Finance default control accounts (Purchase / Inventory / Payable / GST).
 * Ledger_* columns are reserved only — kept for schema compatibility, never read by posting.
 *
 * mapping_status values:
 *   - synced          = identity cached from Inventory MIR (normal)
 *   - reference_only  = same as synced (alias)
 *   - mapping_required = legacy; treated as synced under Option A
 *
 * PHP 7.4.33 compatible.
 */
class FinanceItemAccountingMappingModel extends FinanceBaseModel
{
    protected $table = 'finance_item_accounting_mappings';

    public const STATUS_SYNCED = 'synced';
    public const STATUS_REFERENCE_ONLY = 'reference_only';

    public function ensureTables(): void
    {
        $db = $this->financeDb();
        try {
            $db->query("CREATE TABLE IF NOT EXISTS `finance_item_accounting_mappings` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `company_id` INT UNSIGNED NOT NULL DEFAULT 1,
              `brand_id` INT UNSIGNED NOT NULL DEFAULT 1,
              `branch_id` INT UNSIGNED NULL DEFAULT NULL,
              `source_type` VARCHAR(40) NOT NULL DEFAULT 'integrated',
              `source_module` VARCHAR(40) NOT NULL DEFAULT 'inventory',
              `source_item_id` INT UNSIGNED NULL DEFAULT NULL,
              `item_code` VARCHAR(80) NOT NULL DEFAULT '',
              `item_name` VARCHAR(255) NOT NULL DEFAULT '',
              `item_type` VARCHAR(60) NULL DEFAULT NULL,
              `category_code` VARCHAR(80) NULL DEFAULT NULL,
              `category_name` VARCHAR(160) NULL DEFAULT NULL,
              `hsn_sac_code` VARCHAR(40) NULL DEFAULT NULL,
              `uom` VARCHAR(40) NULL DEFAULT NULL,
              `inventory_ledger_id` INT UNSIGNED NULL DEFAULT NULL,
              `purchase_ledger_id` INT UNSIGNED NULL DEFAULT NULL,
              `expense_ledger_id` INT UNSIGNED NULL DEFAULT NULL,
              `sales_ledger_id` INT UNSIGNED NULL DEFAULT NULL,
              `cogs_ledger_id` INT UNSIGNED NULL DEFAULT NULL,
              `writeoff_ledger_id` INT UNSIGNED NULL DEFAULT NULL,
              `input_tax_ledger_id` INT UNSIGNED NULL DEFAULT NULL,
              `output_tax_ledger_id` INT UNSIGNED NULL DEFAULT NULL,
              `tax_code_id` INT UNSIGNED NULL DEFAULT NULL,
              `cost_center_id` INT UNSIGNED NULL DEFAULT NULL,
              `mapping_status` VARCHAR(40) NOT NULL DEFAULT 'synced',
              `sync_status` VARCHAR(40) NOT NULL DEFAULT 'synced',
              `source_updated_at` DATETIME NULL DEFAULT NULL,
              `last_synced_at` DATETIME NULL DEFAULT NULL,
              `status` VARCHAR(40) NOT NULL DEFAULT 'active',
              `manual_finance_item_id` INT UNSIGNED NULL DEFAULT NULL,
              `mapped_at` DATETIME NULL DEFAULT NULL,
              `mapped_by` INT UNSIGNED NULL DEFAULT NULL,
              `mapping_reason` VARCHAR(255) NULL DEFAULT NULL,
              `created_by` INT UNSIGNED NULL DEFAULT NULL,
              `updated_by` INT UNSIGNED NULL DEFAULT NULL,
              `created_at` DATETIME NULL DEFAULT NULL,
              `updated_at` DATETIME NULL DEFAULT NULL,
              `deleted_at` DATETIME NULL DEFAULT NULL,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_fin_item_src` (`company_id`, `brand_id`, `source_module`, `source_item_id`),
              KEY `idx_fin_item_code` (`brand_id`, `item_code`),
              KEY `idx_fin_mapping_status` (`mapping_status`, `status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            // Option A: legacy rows waiting for unused ledger assignment become synced references.
            try {
                $db->query("UPDATE `finance_item_accounting_mappings`
                    SET `mapping_status` = 'synced',
                        `mapping_reason` = COALESCE(NULLIF(`mapping_reason`, ''), 'Option A: reference-only (ledger columns unused)'),
                        `updated_at` = NOW()
                    WHERE `mapping_status` = 'mapping_required'
                      AND `deleted_at` IS NULL");
            } catch (\Throwable $e) {
                // Non-blocking if table empty / column missing on first create race.
            }

            $db->query("CREATE TABLE IF NOT EXISTS `finance_integration_failures` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `company_id` INT UNSIGNED NOT NULL DEFAULT 1,
              `brand_id` INT UNSIGNED NOT NULL DEFAULT 1,
              `branch_id` INT UNSIGNED NULL DEFAULT NULL,
              `source_module` VARCHAR(40) NOT NULL DEFAULT '',
              `target_module` VARCHAR(40) NOT NULL DEFAULT 'finance',
              `request_key` VARCHAR(120) NOT NULL DEFAULT '',
              `reference_type` VARCHAR(80) NULL DEFAULT NULL,
              `reference_id` INT UNSIGNED NULL DEFAULT NULL,
              `idempotency_key` VARCHAR(190) NULL DEFAULT NULL,
              `failure_status` VARCHAR(40) NOT NULL DEFAULT 'failed',
              `error_message` TEXT NULL,
              `payload_json` LONGTEXT NULL,
              `retry_count` INT UNSIGNED NOT NULL DEFAULT 0,
              `last_retry_at` DATETIME NULL DEFAULT NULL,
              `created_at` DATETIME NULL DEFAULT NULL,
              `updated_at` DATETIME NULL DEFAULT NULL,
              PRIMARY KEY (`id`),
              KEY `idx_fin_integ_fail_status` (`failure_status`, `brand_id`),
              KEY `idx_fin_integ_fail_idem` (`idempotency_key`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        } catch (\Throwable $e) {
            log_message('error', 'Finance item mapping ensure failed: ' . $e->getMessage());
        }
    }

    public function findBySource(int $companyId, int $brandId, int $sourceItemId, string $sourceModule = 'inventory'): array
    {
        $this->ensureTables();
        $row = $this->financeDb()->table($this->table)
            ->where('company_id', $companyId)
            ->where('brand_id', $brandId)
            ->where('source_module', $sourceModule)
            ->where('source_item_id', $sourceItemId)
            ->get()
            ->getRowArray();
        return is_array($row) ? $row : array();
    }

    /**
     * Upsert Inventory identity into Finance reference cache.
     * Does not assign or require ledger accounts (Option A).
     */
    public function upsertFromInventoryPayload(array $envelope): array
    {
        $this->ensureTables();
        $db = $this->financeDb();
        $now = date('Y-m-d H:i:s');
        $payload = isset($envelope['payload']) && is_array($envelope['payload']) ? $envelope['payload'] : $envelope;
        $companyId = (int) ($envelope['company_id'] ?? $payload['company_id'] ?? 1);
        $brandId = (int) ($envelope['brand_id'] ?? $payload['brand_id'] ?? 1);
        $branchId = isset($envelope['branch_id']) ? (int) $envelope['branch_id'] : null;
        $sourceItemId = (int) ($envelope['reference_id'] ?? $payload['source_item_id'] ?? $payload['item_id'] ?? 0);
        $requestKey = strtolower(trim((string) ($envelope['request_key'] ?? '')));

        if ($sourceItemId <= 0 || $brandId <= 0) {
            throw new \RuntimeException('Invalid inventory item sync payload for finance reference.');
        }

        $status = (string) ($payload['status'] ?? 'active');
        if (strpos($requestKey, 'deactivated') !== false) {
            $status = 'inactive';
        }

        $existing = $this->findBySource($companyId > 0 ? $companyId : 1, $brandId, $sourceItemId);

        $row = array(
            'company_id' => $companyId > 0 ? $companyId : 1,
            'brand_id' => $brandId,
            'branch_id' => $branchId > 0 ? $branchId : null,
            'source_type' => 'integrated',
            'source_module' => 'inventory',
            'source_item_id' => $sourceItemId,
            'item_code' => (string) ($payload['item_code'] ?? ''),
            'item_name' => (string) ($payload['item_name'] ?? ''),
            'item_type' => (string) ($payload['item_type'] ?? ''),
            'category_code' => (string) ($payload['category_code'] ?? ''),
            'category_name' => (string) ($payload['category_name'] ?? ''),
            'hsn_sac_code' => (string) ($payload['hsn_sac_code'] ?? $payload['hsn_code'] ?? ''),
            'uom' => (string) ($payload['uom'] ?? ''),
            'mapping_status' => self::STATUS_SYNCED,
            'sync_status' => 'synced',
            'mapping_reason' => 'Option A: reference-only (HSN/UOM/identity; vouchers use default ledgers)',
            'source_updated_at' => (string) ($payload['source_updated_at'] ?? $now),
            'last_synced_at' => $now,
            'status' => $status !== '' ? $status : 'active',
            'updated_at' => $now,
        );

        if (!empty($existing['id'])) {
            $this->financeDb()->table($this->table)->where('id', (int) $existing['id'])->update($row);
            $row['id'] = (int) $existing['id'];
            return $row;
        }

        $row['created_at'] = $now;
        $db->table($this->table)->insert($row);
        $row['id'] = (int) $db->insertID();
        return $row;
    }

    public function recordFailure(array $data): void
    {
        $this->ensureTables();
        $now = date('Y-m-d H:i:s');
        $this->financeDb()->table('finance_integration_failures')->insert(array(
            'company_id' => (int) ($data['company_id'] ?? 1),
            'brand_id' => (int) ($data['brand_id'] ?? 1),
            'branch_id' => isset($data['branch_id']) ? (int) $data['branch_id'] : null,
            'source_module' => (string) ($data['source_module'] ?? ''),
            'target_module' => (string) ($data['target_module'] ?? 'finance'),
            'request_key' => (string) ($data['request_key'] ?? ''),
            'reference_type' => (string) ($data['reference_type'] ?? ''),
            'reference_id' => isset($data['reference_id']) ? (int) $data['reference_id'] : null,
            'idempotency_key' => (string) ($data['idempotency_key'] ?? ''),
            'failure_status' => (string) ($data['failure_status'] ?? 'failed'),
            'error_message' => (string) ($data['error_message'] ?? ''),
            'payload_json' => isset($data['payload']) ? json_encode($data['payload']) : (string) ($data['payload_json'] ?? ''),
            'retry_count' => (int) ($data['retry_count'] ?? 0),
            'created_at' => $now,
            'updated_at' => $now,
        ));
    }

    /**
     * @deprecated Option A — use listRecentReferences(). Kept so older callers do not break.
     */
    public function listMappingRequired(int $brandId, int $limit = 100): array
    {
        return $this->listRecentReferences($brandId, $limit);
    }

    /**
     * Recent Inventory item references synced into Finance (identity / HSN / UOM).
     */
    public function listRecentReferences(int $brandId, int $limit = 100): array
    {
        $this->ensureTables();
        return $this->financeDb()->table($this->table)
            ->where('brand_id', $brandId)
            ->where('deleted_at', null)
            ->whereIn('mapping_status', array(self::STATUS_SYNCED, self::STATUS_REFERENCE_ONLY, 'mapping_required'))
            ->orderBy('last_synced_at', 'DESC')
            ->orderBy('updated_at', 'DESC')
            ->get($limit)
            ->getResultArray();
    }
}
