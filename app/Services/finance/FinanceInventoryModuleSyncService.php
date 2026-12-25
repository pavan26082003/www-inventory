<?php

namespace App\Services\finance;

use Config\Finance_Database;
use Config\Inventory_Database;

/**
 * Mirror live Inventory module stock into Finance Inventory registers.
 * Additive / idempotent — does not replace voucher-based sync.
 * PHP 7.4.33 compatible.
 */
class FinanceInventoryModuleSyncService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    protected $financeDb;

    /** @var \CodeIgniter\Database\BaseConnection|null */
    protected $inventoryDb;

    /** @var array<string,array> */
    protected $fieldCache = array();

    public function __construct($financeDb = null)
    {
        $this->financeDb = $financeDb ?: Finance_Database::ci();
    }

    /**
     * @param int $companyId finance company id (usually = brand_id)
     * @param int $userId
     * @param int $brandId
     * @param int $limit
     * @return array<string,mixed>
     */
    public function backfillFromInventoryModule($companyId, $userId = 0, $brandId = 0, $limit = 80)
    {
        $companyId = (int) $companyId;
        $userId = (int) $userId;
        $brandId = (int) $brandId > 0 ? (int) $brandId : $companyId;
        $limit = max(1, min(200, (int) $limit));

        if ($companyId <= 0 || $brandId <= 0) {
            return array('success' => false, 'synced' => 0, 'message' => 'Company/brand required.');
        }

        try {
            $invDb = $this->inventoryDb();
        } catch (\Throwable $e) {
            return array('success' => false, 'synced' => 0, 'message' => 'Inventory DB unavailable: ' . $e->getMessage());
        }

        if (!$invDb->tableExists('inventory_stock_ledger') || !$invDb->tableExists('inventory_stock_balances')) {
            return array('success' => false, 'synced' => 0, 'message' => 'Inventory stock tables missing.');
        }

        $movements = $this->syncLedgerMovements($invDb, $companyId, $brandId, $userId, $limit);
        $warehouse = $this->syncBalances($invDb, $companyId, $brandId, $userId, $limit);
        $valuations = $this->syncValuationsFromBalances($invDb, $companyId, $brandId, $userId, $limit);
        $adjustments = $this->syncAdjustments($invDb, $companyId, $brandId, $userId, 40);

        $synced = (int) ($movements['synced'] ?? 0)
            + (int) ($warehouse['synced'] ?? 0)
            + (int) ($valuations['synced'] ?? 0)
            + (int) ($adjustments['synced'] ?? 0);

        return array(
            'success' => true,
            'synced' => $synced,
            'movements' => $movements,
            'warehouse' => $warehouse,
            'valuations' => $valuations,
            'adjustments' => $adjustments,
            'message' => $synced > 0
                ? ('Mirrored ' . $synced . ' Inventory stock row(s) into Finance.')
                : 'Inventory stock already mirrored.',
        );
    }

    /**
     * @return \CodeIgniter\Database\BaseConnection
     */
    protected function inventoryDb()
    {
        if ($this->inventoryDb !== null) {
            return $this->inventoryDb;
        }
        $this->inventoryDb = Inventory_Database::ci();
        return $this->inventoryDb;
    }

    /**
     * @return array<string,mixed>
     */
    protected function syncLedgerMovements($invDb, $companyId, $brandId, $userId, $limit)
    {
        if (!$this->tableExists('finance_inv_inventory_movements')) {
            return array('synced' => 0, 'message' => 'finance_inv_inventory_movements missing');
        }

        $rows = $invDb->table('inventory_stock_ledger l')
            ->select('l.id, l.movement_date, l.movement_type, l.quantity_in, l.quantity_out, l.unit_cost, l.total_value,
                l.reference_type, l.reference_id, l.source_module, l.remarks,
                it.item_code, it.item_name, w.warehouse_name')
            ->join('inventory_items it', 'it.id = l.item_id', 'left')
            ->join('inventory_warehouses w', 'w.id = l.warehouse_id', 'left')
            ->where('l.brand_id', $brandId)
            ->orderBy('l.id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();

        $synced = 0;
        $now = date('Y-m-d H:i:s');
        foreach ($rows as $row) {
            $ledgerId = (int) ($row['id'] ?? 0);
            $qtyIn = (float) ($row['quantity_in'] ?? 0);
            $qtyOut = (float) ($row['quantity_out'] ?? 0);
            $qty = $qtyIn > 0 ? $qtyIn : $qtyOut;
            if ($qty <= 0) {
                $qty = 1.0;
            }
            $movementType = $this->mapMovementType((string) ($row['movement_type'] ?? ''), $qtyIn, $qtyOut);
            $warehouse = trim((string) ($row['warehouse_name'] ?? '')) ?: 'Main Warehouse';
            $itemName = trim((string) ($row['item_name'] ?? '')) ?: ('Inventory item #' . $ledgerId);
            $itemCode = trim((string) ($row['item_code'] ?? ''));
            $movementNo = 'INV-LED-' . $ledgerId;
            $date = $this->safeDate($row['movement_date'] ?? null) ?: date('Y-m-d');
            $value = (float) ($row['total_value'] ?? 0);
            if ($value <= 0) {
                $value = round($qty * (float) ($row['unit_cost'] ?? 0), 2);
            }

            $payload = array(
                'company_id' => $companyId,
                'movement_no' => $movementNo,
                'movement_date' => $date,
                'movement_type' => $movementType,
                'item_name' => $itemName,
                'category' => 'Inventory',
                'from_warehouse' => ($qtyIn > 0) ? 'Vendor / Source' : $warehouse,
                'to_warehouse' => ($qtyIn > 0) ? $warehouse : 'Customer / Destination',
                'quantity' => $qty,
                'value_amount' => $value,
                'status' => 'Posted',
                'notes' => trim(
                    'Mirrored from Inventory ledger #' . $ledgerId
                    . ($itemCode !== '' ? ' [' . $itemCode . ']' : '')
                    . ' ' . (string) ($row['reference_type'] ?? '')
                    . ' ' . (string) ($row['remarks'] ?? '')
                ),
                'updated_at' => $now,
                'updated_by' => $userId > 0 ? $userId : null,
                'created_at' => $now,
                'created_by' => $userId > 0 ? $userId : null,
            );

            $result = $this->upsert('finance_inv_inventory_movements', array(
                'company_id' => $companyId,
                'movement_no' => $movementNo,
            ), $payload);
            if (!empty($result['success'])) {
                $synced++;
            }
        }

        return array('synced' => $synced, 'scanned' => count($rows));
    }

    /**
     * @return array<string,mixed>
     */
    protected function syncBalances($invDb, $companyId, $brandId, $userId, $limit)
    {
        if (!$this->tableExists('finance_inv_warehouse_stock')) {
            return array('synced' => 0, 'message' => 'finance_inv_warehouse_stock missing');
        }

        $rows = $invDb->table('inventory_stock_balances b')
            ->select('b.id, b.available_quantity, b.reserved_quantity, b.quantity_on_hand, b.average_cost, b.total_value, b.last_movement_at, b.status,
                it.item_code, it.item_name, it.reorder_level, w.warehouse_name')
            ->join('inventory_items it', 'it.id = b.item_id', 'left')
            ->join('inventory_warehouses w', 'w.id = b.warehouse_id', 'left')
            ->where('b.brand_id', $brandId)
            ->orderBy('b.updated_at', 'DESC')
            ->orderBy('b.id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();

        $synced = 0;
        $now = date('Y-m-d H:i:s');
        foreach ($rows as $row) {
            $itemCode = trim((string) ($row['item_code'] ?? ''));
            if ($itemCode === '') {
                $itemCode = 'INV-BAL-' . (int) ($row['id'] ?? 0);
            }
            $warehouse = trim((string) ($row['warehouse_name'] ?? '')) ?: 'Main Warehouse';
            $available = (float) ($row['available_quantity'] ?? $row['quantity_on_hand'] ?? 0);
            $reserved = (float) ($row['reserved_quantity'] ?? 0);
            $value = (float) ($row['total_value'] ?? 0);
            $status = strtolower((string) ($row['status'] ?? 'active')) === 'active' ? 'Available' : 'Review';
            $reorder = (float) ($row['reorder_level'] ?? 0);
            if ($reorder > 0 && $available <= $reorder) {
                $status = 'Low Stock';
            } elseif ($reserved > 0) {
                $status = 'Reserved';
            }

            $payload = array(
                'company_id' => $companyId,
                'warehouse' => $warehouse,
                'stock_date' => $this->safeDate($row['last_movement_at'] ?? null) ?: date('Y-m-d'),
                'item_code' => $itemCode,
                'item_name' => trim((string) ($row['item_name'] ?? $itemCode)),
                'category' => 'Inventory',
                'available_qty' => $available,
                'reserved_qty' => $reserved,
                'reorder_level' => $reorder,
                'stock_value' => $value,
                'status' => $status,
                'notes' => 'Mirrored from Inventory stock balance #' . (int) ($row['id'] ?? 0),
                'updated_at' => $now,
                'updated_by' => $userId > 0 ? $userId : null,
                'created_at' => $now,
                'created_by' => $userId > 0 ? $userId : null,
            );

            $result = $this->upsert('finance_inv_warehouse_stock', array(
                'company_id' => $companyId,
                'item_code' => $itemCode,
                'warehouse' => $warehouse,
            ), $payload);
            if (!empty($result['success'])) {
                $synced++;
            }
        }

        return array('synced' => $synced, 'scanned' => count($rows));
    }

    /**
     * @return array<string,mixed>
     */
    protected function syncValuationsFromBalances($invDb, $companyId, $brandId, $userId, $limit)
    {
        if (!$this->tableExists('finance_inv_stock_valuations')) {
            return array('synced' => 0, 'message' => 'finance_inv_stock_valuations missing');
        }

        $rows = $invDb->table('inventory_stock_balances b')
            ->select('b.id, b.available_quantity, b.quantity_on_hand, b.average_cost, b.total_value, b.last_movement_at,
                it.item_code, it.item_name, w.warehouse_name')
            ->join('inventory_items it', 'it.id = b.item_id', 'left')
            ->join('inventory_warehouses w', 'w.id = b.warehouse_id', 'left')
            ->where('b.brand_id', $brandId)
            ->where('b.quantity_on_hand >', 0)
            ->orderBy('b.updated_at', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();

        $synced = 0;
        $now = date('Y-m-d H:i:s');
        foreach ($rows as $row) {
            $itemCode = trim((string) ($row['item_code'] ?? ''));
            if ($itemCode === '') {
                continue;
            }
            $warehouse = trim((string) ($row['warehouse_name'] ?? '')) ?: 'Main Warehouse';
            $qty = (float) ($row['quantity_on_hand'] ?? $row['available_quantity'] ?? 0);
            $unit = (float) ($row['average_cost'] ?? 0);
            $value = (float) ($row['total_value'] ?? ($qty * $unit));
            $date = $this->safeDate($row['last_movement_at'] ?? null) ?: date('Y-m-d');

            $payload = array(
                'company_id' => $companyId,
                'item_code' => $itemCode,
                'valuation_date' => $date,
                'item_name' => trim((string) ($row['item_name'] ?? $itemCode)),
                'category' => 'Inventory',
                'warehouse' => $warehouse,
                'quantity' => $qty,
                'unit_cost' => $unit,
                'stock_value' => $value,
                'status' => 'Available',
                'notes' => 'Mirrored from Inventory balance #' . (int) ($row['id'] ?? 0),
                'updated_at' => $now,
                'updated_by' => $userId > 0 ? $userId : null,
                'created_at' => $now,
                'created_by' => $userId > 0 ? $userId : null,
            );

            $result = $this->upsert('finance_inv_stock_valuations', array(
                'company_id' => $companyId,
                'item_code' => $itemCode,
                'warehouse' => $warehouse,
            ), $payload);
            if (!empty($result['success'])) {
                $synced++;
            }
        }

        return array('synced' => $synced, 'scanned' => count($rows));
    }

    /**
     * @return array<string,mixed>
     */
    protected function syncAdjustments($invDb, $companyId, $brandId, $userId, $limit)
    {
        if (!$this->tableExists('finance_inv_adjustments') || !$invDb->tableExists('inventory_adjustments')) {
            return array('synced' => 0);
        }

        $rows = $invDb->table('inventory_adjustments a')
            ->select('a.id, a.adjustment_no, a.adjustment_date, a.adjustment_type, a.reason_code, a.approval_status, a.remarks')
            ->where('a.brand_id', $brandId)
            ->orderBy('a.id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();

        $synced = 0;
        $now = date('Y-m-d H:i:s');
        foreach ($rows as $row) {
            $adjId = (int) ($row['id'] ?? 0);
            $adjNo = trim((string) ($row['adjustment_no'] ?? ''));
            if ($adjNo === '') {
                $adjNo = 'ADJ-INV-' . $adjId;
            }

            $itemName = 'Inventory adjustment';
            $qty = 0.0;
            $value = 0.0;
            $warehouse = 'Main Warehouse';
            if ($invDb->tableExists('inventory_adjustment_items')) {
                $items = $invDb->table('inventory_adjustment_items ai')
                    ->select('ai.difference_qty, ai.total_difference_value, it.item_name, w.warehouse_name')
                    ->join('inventory_items it', 'it.id = ai.item_id', 'left')
                    ->join('inventory_warehouses w', 'w.id = ai.warehouse_id', 'left')
                    ->where('ai.adjustment_id', $adjId)
                    ->orderBy('ai.id', 'ASC')
                    ->limit(5)
                    ->get()
                    ->getResultArray();
                $names = array();
                foreach ($items as $it) {
                    $qty += (float) ($it['difference_qty'] ?? 0);
                    $value += (float) ($it['total_difference_value'] ?? 0);
                    $n = trim((string) ($it['item_name'] ?? ''));
                    if ($n !== '') {
                        $names[] = $n;
                    }
                    if (!empty($it['warehouse_name'])) {
                        $warehouse = (string) $it['warehouse_name'];
                    }
                }
                if (!empty($names)) {
                    $itemName = implode(', ', $names);
                }
            }

            $approval = ucwords(str_replace('_', ' ', (string) ($row['approval_status'] ?? 'Pending')));
            $status = stripos($approval, 'approv') !== false ? 'Posted' : $approval;

            $payload = array(
                'company_id' => $companyId,
                'adjustment_no' => $adjNo,
                'adjustment_date' => $this->safeDate($row['adjustment_date'] ?? null) ?: date('Y-m-d'),
                'item_name' => $itemName,
                'category' => 'Inventory',
                'warehouse' => $warehouse,
                'reason' => trim((string) ($row['reason_code'] ?? ($row['remarks'] ?? 'Adjustment'))),
                'qty_change' => $qty,
                'value_change' => $value,
                'approval_status' => $approval !== '' ? $approval : 'Pending',
                'status' => $status,
                'notes' => 'Mirrored from Inventory adjustment #' . $adjId,
                'updated_at' => $now,
                'updated_by' => $userId > 0 ? $userId : null,
                'created_at' => $now,
                'created_by' => $userId > 0 ? $userId : null,
            );

            $result = $this->upsert('finance_inv_adjustments', array(
                'company_id' => $companyId,
                'adjustment_no' => $adjNo,
            ), $payload);
            if (!empty($result['success'])) {
                $synced++;
            }
        }

        return array('synced' => $synced, 'scanned' => count($rows));
    }

    /**
     * @param string $type
     * @param float $qtyIn
     * @param float $qtyOut
     * @return string
     */
    protected function mapMovementType($type, $qtyIn, $qtyOut)
    {
        $type = strtolower(trim((string) $type));
        if (strpos($type, 'adjust') !== false) {
            return 'Adjustment';
        }
        if (strpos($type, 'transfer') !== false) {
            return 'Transfer';
        }
        if (strpos($type, 'issue') !== false || strpos($type, 'out') !== false || $qtyOut > 0) {
            return 'Sales Issue';
        }
        if (strpos($type, 'return') !== false) {
            return 'Return Inward';
        }
        if (strpos($type, 'in') !== false || $qtyIn > 0) {
            return 'GRN Inward';
        }
        return 'GRN Inward';
    }

    /**
     * @param string $table
     * @param array $where
     * @param array $data
     * @return array<string,mixed>
     */
    protected function upsert($table, array $where, array $data)
    {
        if (!$this->tableExists($table)) {
            return array('success' => false);
        }
        $fields = $this->fields($table);
        $match = array();
        foreach ($where as $key => $value) {
            if (isset($fields[$key]) && $value !== '' && $value !== null) {
                $match[$key] = $value;
            }
        }
        $filtered = array();
        foreach ($data as $key => $value) {
            if (isset($fields[$key])) {
                $filtered[$key] = $value;
            }
        }
        if (empty($filtered)) {
            return array('success' => false);
        }

        $existing = null;
        if (!empty($match)) {
            $builder = $this->financeDb->table($table);
            foreach ($match as $key => $value) {
                $builder->where($key, $value);
            }
            if (isset($fields['deleted_at'])) {
                $builder->where('deleted_at', null);
            }
            $existing = $builder->orderBy('id', 'DESC')->get()->getRowArray();
        }

        if ($existing) {
            unset($filtered['created_at'], $filtered['created_by'], $filtered['deleted_at']);
            $this->financeDb->table($table)->where('id', (int) $existing['id'])->update($filtered);
            return array('success' => true, 'action' => 'updated', 'id' => (int) $existing['id']);
        }

        $this->financeDb->table($table)->insert($filtered);
        return array('success' => true, 'action' => 'inserted', 'id' => (int) $this->financeDb->insertID());
    }

    /**
     * @param string $table
     * @return bool
     */
    protected function tableExists($table)
    {
        try {
            return $this->financeDb->tableExists($table);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * @param string $table
     * @return array<string,bool>
     */
    protected function fields($table)
    {
        if (isset($this->fieldCache[$table])) {
            return $this->fieldCache[$table];
        }
        $out = array();
        try {
            foreach ($this->financeDb->getFieldNames($table) as $name) {
                $out[$name] = true;
            }
        } catch (\Throwable $e) {
            $out = array();
        }
        return $this->fieldCache[$table] = $out;
    }

    /**
     * @param mixed $value
     * @return string|null
     */
    protected function safeDate($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $ts = strtotime($value);
        if ($ts === false) {
            return null;
        }
        return date('Y-m-d', $ts);
    }
}
