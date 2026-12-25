<?php

namespace App\Services\finance;

use App\Models\finance\FinanceItemAccountingMappingModel;
use App\Models\finance\FinanceVoucherItemLineModel;
use Config\Finance_Database;

/**
 * Persist immutable Finance-owned item line snapshots on vouchers.
 * No Inventory/Procurement writes. Snapshots frozen when voucher posts.
 * PHP 7.4 compatible.
 */
class FinanceVoucherItemSnapshotService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    protected $db;

    /** @var FinanceVoucherItemLineModel */
    protected $itemLines;

    /** @var FinanceItemAccountingMappingModel */
    protected $mappings;

    public function __construct($db = null)
    {
        $this->db = $db ?: Finance_Database::ci();
        $this->itemLines = new FinanceVoucherItemLineModel();
        $this->mappings = new FinanceItemAccountingMappingModel();
        $this->itemLines->ensureTables();
    }

    /**
     * Additive intake columns on finance_vouchers for PO/GRN match display.
     */
    public function ensureVoucherIntakeColumns(): void
    {
        if (!$this->db->tableExists('finance_vouchers')) {
            return;
        }
        $cols = array(
            'entry_mode' => "ALTER TABLE `finance_vouchers` ADD COLUMN `entry_mode` VARCHAR(20) NULL DEFAULT 'accounting' AFTER `voucher_type`",
            'po_reference' => "ALTER TABLE `finance_vouchers` ADD COLUMN `po_reference` VARCHAR(120) NULL DEFAULT NULL AFTER `reference_no`",
            'po_id' => "ALTER TABLE `finance_vouchers` ADD COLUMN `po_id` INT UNSIGNED NULL DEFAULT NULL AFTER `po_reference`",
            'grn_reference' => "ALTER TABLE `finance_vouchers` ADD COLUMN `grn_reference` VARCHAR(120) NULL DEFAULT NULL AFTER `po_id`",
            'po_total_amount' => "ALTER TABLE `finance_vouchers` ADD COLUMN `po_total_amount` DECIMAL(15,2) NULL DEFAULT NULL AFTER `grn_reference`",
            'three_way_match_json' => "ALTER TABLE `finance_vouchers` ADD COLUMN `three_way_match_json` LONGTEXT NULL AFTER `po_total_amount`",
        );
        foreach ($cols as $col => $sql) {
            try {
                if (!$this->db->fieldExists($col, 'finance_vouchers')) {
                    $this->db->query($sql);
                }
            } catch (\Throwable $e) {
                // Non-fatal.
            }
        }
        if (method_exists($this->db, 'resetDataCache')) {
            $this->db->resetDataCache();
        }
    }

    /**
     * @return array<string,mixed>
     */
    public function intakeFieldUpdates(array $data): array
    {
        $mode = strtolower(trim((string) ($data['entry_mode'] ?? 'accounting')));
        if ($mode === '') {
            $mode = 'accounting';
        }
        $update = array(
            'entry_mode' => $mode,
            'po_reference' => trim((string) ($data['po_reference'] ?? '')) ?: null,
            'po_id' => (int) ($data['po_id'] ?? 0) > 0 ? (int) $data['po_id'] : null,
            'grn_reference' => trim((string) ($data['grn_reference'] ?? '')) ?: null,
            'po_total_amount' => isset($data['po_total_amount']) ? round((float) $data['po_total_amount'], 2) : null,
        );
        $fields = $this->db->getFieldNames('finance_vouchers');
        $filtered = array();
        foreach ($update as $k => $v) {
            if (in_array($k, $fields, true)) {
                $filtered[$k] = $v;
            }
        }
        return $filtered;
    }

    /**
     * Normalize UI/API item rows into snapshot rows (no stock fields).
     *
     * @return array<int,array<string,mixed>>
     */
    public function normalizeItems(int $companyId, array $data): array
    {
        $items = isset($data['items']) && is_array($data['items']) ? $data['items'] : array();
        if (empty($items)) {
            return array();
        }

        $brandId = (int) ($data['brand_id'] ?? $data['company_id'] ?? $companyId);
        $poRef = trim((string) ($data['po_reference'] ?? ''));
        $poId = (int) ($data['po_id'] ?? 0);
        $grnRef = trim((string) ($data['grn_reference'] ?? ''));
        $out = array();
        $lineNo = 1;

        foreach ($items as $row) {
            if (!is_array($row)) {
                continue;
            }
            $qty = round((float) ($row['quantity'] ?? $row['qty'] ?? 0), 4);
            $rate = round((float) ($row['unit_rate'] ?? $row['rate'] ?? $row['unit_price'] ?? 0), 4);
            $amount = round((float) ($row['line_amount'] ?? $row['amount'] ?? ($qty * $rate)), 2);
            if ($qty <= 0 && $amount <= 0) {
                continue;
            }
            $sourceItemId = (int) ($row['source_item_id'] ?? $row['item_id'] ?? 0);
            $itemCode = trim((string) ($row['item_code'] ?? ''));
            $itemName = trim((string) ($row['item_name'] ?? ''));
            if ($itemName === '' && $itemCode === '' && $sourceItemId <= 0) {
                continue;
            }

            $mappingStatus = 'not_required';
            $hsn = trim((string) ($row['hsn_sac_code'] ?? $row['hsn_code'] ?? ''));
            $uom = trim((string) ($row['uom'] ?? ''));
            if ($sourceItemId > 0 && $brandId > 0) {
                $map = $this->mappings->findBySource($brandId, $brandId, $sourceItemId);
                if (empty($map)) {
                    $map = $this->mappings->findBySource(1, $brandId, $sourceItemId);
                }
                if (empty($map)) {
                    $mappingStatus = 'reference_missing';
                } else {
                    $mappingStatus = 'synced';
                    if ($hsn === '' && !empty($map['hsn_sac_code'])) {
                        $hsn = (string) $map['hsn_sac_code'];
                    }
                    if ($uom === '' && !empty($map['uom'])) {
                        $uom = (string) $map['uom'];
                    }
                    if ($itemName === '' && !empty($map['item_name'])) {
                        $itemName = (string) $map['item_name'];
                    }
                    if ($itemCode === '' && !empty($map['item_code'])) {
                        $itemCode = (string) $map['item_code'];
                    }
                }
            }

            $out[] = array(
                'line_no' => $lineNo,
                'source_item_id' => $sourceItemId > 0 ? $sourceItemId : null,
                'item_code' => $itemCode,
                'item_name' => $itemName !== '' ? $itemName : ($itemCode !== '' ? $itemCode : 'Item'),
                'hsn_sac_code' => $hsn !== '' ? $hsn : null,
                'uom' => $uom !== '' ? $uom : null,
                'quantity' => $qty,
                'unit_rate' => $rate,
                'line_amount' => $amount,
                'tax_amount' => round((float) ($row['tax_amount'] ?? 0), 2),
                'po_reference' => trim((string) ($row['po_reference'] ?? $poRef)) ?: null,
                'po_id' => (int) ($row['po_id'] ?? $poId) > 0 ? (int) ($row['po_id'] ?? $poId) : ($poId > 0 ? $poId : null),
                'grn_reference' => trim((string) ($row['grn_reference'] ?? $grnRef)) ?: null,
                'po_qty' => isset($row['po_qty']) ? round((float) $row['po_qty'], 4) : null,
                'grn_qty' => isset($row['grn_qty']) ? round((float) $row['grn_qty'], 4) : null,
                'mapping_status' => $mappingStatus,
                'snapshot_json' => json_encode($row),
            );
            $lineNo++;
        }

        return $out;
    }

    /**
     * Replace draft item lines or skip when immutable (posted voucher).
     */
    public function saveItemLines(int $companyId, int $voucherId, array $data, bool $markImmutable, int $userId = 0): array
    {
        $companyId = (int) $companyId;
        $voucherId = (int) $voucherId;
        if ($voucherId <= 0) {
            return array('saved' => 0, 'lines' => array());
        }

        if ($this->itemLines->hasImmutableLines($companyId, $voucherId)) {
            return array(
                'saved' => 0,
                'lines' => $this->itemLines->listForVoucher($companyId, $voucherId),
                'immutable' => true,
                'message' => 'Item snapshots are immutable after posting.',
            );
        }

        $normalized = $this->normalizeItems($companyId, $data);
        $this->itemLines->deleteForVoucher($companyId, $voucherId, false);

        $now = date('Y-m-d H:i:s');
        foreach ($normalized as $line) {
            $this->itemLines->insertLine(array(
                'company_id' => $companyId,
                'voucher_id' => $voucherId,
                'line_no' => (int) $line['line_no'],
                'source_item_id' => $line['source_item_id'],
                'item_code' => $line['item_code'],
                'item_name' => $line['item_name'],
                'hsn_sac_code' => $line['hsn_sac_code'],
                'uom' => $line['uom'],
                'quantity' => $line['quantity'],
                'unit_rate' => $line['unit_rate'],
                'line_amount' => $line['line_amount'],
                'tax_amount' => $line['tax_amount'],
                'po_reference' => $line['po_reference'],
                'po_id' => $line['po_id'],
                'grn_reference' => $line['grn_reference'],
                'po_qty' => $line['po_qty'],
                'grn_qty' => $line['grn_qty'],
                'mapping_status' => $line['mapping_status'],
                'snapshot_json' => $line['snapshot_json'],
                'is_immutable' => $markImmutable ? 1 : 0,
                'created_by' => $userId > 0 ? $userId : null,
                'created_at' => $now,
            ));
        }

        if ($markImmutable && !empty($normalized)) {
            $this->itemLines->markImmutable($companyId, $voucherId);
        }

        return array(
            'saved' => count($normalized),
            'lines' => $this->itemLines->listForVoucher($companyId, $voucherId),
            'immutable' => $markImmutable,
        );
    }

    public function listForVoucher(int $companyId, int $voucherId): array
    {
        return $this->itemLines->listForVoucher($companyId, $voucherId);
    }
}
