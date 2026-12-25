<?php

namespace App\Models\Inventory;

use InvalidArgumentException;

class InventoryTrackingModel extends InventoryBaseModel
{
    /** @var bool|null */
    protected $canonicalIdentifierSchemaAvailable = null;

    public function __construct(?\mysqli $connection = null)
    {
        parent::__construct($connection);
        $this->inventoryTables['barcodes'] = 'inventory_barcode_tags';
        $this->inventoryTables['rfid_tags'] = 'inventory_rfid_tags';
    }

    protected function ctxInt(array $context, string $key, int $fallback = 0): int
    {
        return isset($context[$key]) && is_numeric($context[$key]) ? (int) $context[$key] : $fallback;
    }

    protected function stockBranchId(array $context, array $filters = array()): int
    {
        $branchId = isset($filters['stock_branch_id']) && is_numeric($filters['stock_branch_id']) ? \App\Services\ERP\FactorBranchId::normalize($filters['stock_branch_id']) : 0;
        return (\App\Services\ERP\FactorBranchId::normalize($branchId) !== '') ? $branchId : 0;
    }

    protected function branchLabel($branchId, $currentBranchId = ''): string
    {
        if ((\App\Services\ERP\FactorBranchId::normalize($branchId) === '')) {
            return 'Branch unavailable';
        }

        return $branchId === $currentBranchId ? 'Current Branch #' . $branchId : 'Branch #' . $branchId;
    }

    protected function branchScopeLabel($branchIds): string
    {
        $ids = array_filter(array_map('trim', explode(',', (string) $branchIds)), function ($id) {
            return $id !== '';
        });

        if (empty($ids)) {
            return 'No branch stock';
        }

        if (count($ids) === 1) {
            return 'Branch #' . reset($ids);
        }

        return 'Branches #' . implode(', #', $ids);
    }

    public function getBootstrap(array $context): array
    {
        return array(
            'summary' => $this->getBatchSummary($context, array()),
            'dropdowns' => $this->getDropdowns($context),
            'rows' => $this->getBatches($context, array()),
        );
    }

    public function getDropdowns(array $context): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 1);
        $currentBranchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');

        $items = $this->fetchAll(
            "SELECT id, item_code, sku, item_name, unit_id, batch_tracking_enabled, expiry_tracking_enabled, warranty_tracking_enabled, status
             FROM " . $this->tableName('items') . "
             WHERE brand_id = ? AND status <> 'archived'
             ORDER BY item_name ASC",
            array($brandId)
        );

        $warehouses = $this->fetchAll(
            "SELECT id, warehouse_code, warehouse_name, warehouse_type, status
             FROM " . $this->tableName('warehouses') . "
             WHERE brand_id = ? AND status <> 'archived'
             ORDER BY warehouse_name ASC",
            array($brandId)
        );

        $locations = $this->fetchAll(
            "SELECT id, warehouse_id, location_code, location_name, zone_name, rack_name, bin_name, status
             FROM " . $this->tableName('locations') . "
             WHERE brand_id = ? AND status <> 'archived'
             ORDER BY warehouse_id ASC, location_name ASC",
            array($brandId)
        );

        $branchRows = $this->fetchAll(
            "SELECT DISTINCT branch_id AS id
             FROM " . $this->tableName('stock_balances') . "
             WHERE brand_id = ? AND branch_id IS NOT NULL AND status <> 'archived'
             ORDER BY branch_id ASC",
            array($brandId)
        );

        $seenBranches = array();
        $branches = array();
        foreach ($branchRows as $branchRow) {
            $branchId = (int) ($branchRow['id'] ?? 0);
            if ((\App\Services\ERP\FactorBranchId::normalize($branchId) === '') || isset($seenBranches[$branchId])) {
                continue;
            }
            $seenBranches[$branchId] = true;
            $branches[] = array(
                'id' => $branchId,
                'branch_name' => $this->branchLabel($branchId, $currentBranchId),
                'is_current' => $branchId === $currentBranchId ? 1 : 0,
            );
        }

        if ((\App\Services\ERP\FactorBranchId::normalize($currentBranchId) !== '') && !isset($seenBranches[$currentBranchId])) {
            array_unshift($branches, array(
                'id' => $currentBranchId,
                'branch_name' => $this->branchLabel($currentBranchId, $currentBranchId),
                'is_current' => 1,
            ));
        }

        $batches = $this->fetchAll(
            "SELECT id, item_id, batch_no, expiry_date, status
             FROM " . $this->tableName('batches') . "
             WHERE brand_id = ? AND status <> 'archived'
             ORDER BY batch_no ASC",
            array($brandId)
        );

        $serials = $this->fetchAll(
            "SELECT id, item_id, batch_id, serial_no, warehouse_id, location_id, current_status
             FROM " . $this->tableName('serials') . "
             WHERE brand_id = ? AND current_status <> 'archived'
             ORDER BY serial_no ASC",
            array($brandId)
        );

        return array(
            'items' => $items,
            'warehouses' => $warehouses,
            'locations' => $locations,
            'batches' => $batches,
            'serials' => $serials,
            'branches' => $branches,
            'statuses' => array('active', 'expired', 'blocked', 'consumed', 'archived'),
            'serial_statuses' => $this->serialStatuses(),
            'serial_editable_statuses' => $this->serialEditableStatuses(),
            'barcode_statuses' => array('active', 'inactive', 'archived'),
            'barcode_tag_types' => array('item', 'batch', 'serial', 'location', 'warehouse'),
            'barcode_templates' => array('default_item_label', 'batch_label', 'serial_label', 'location_label', 'warehouse_label'),
        );
    }

    public function getBatchSummary(array $context, array $filters = array()): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 1);
        $branchId = $this->stockBranchId($context, $filters);
        $today = $this->today();
        $soon = date('Y-m-d', strtotime('+30 days'));

        $where = array('b.brand_id = ?', "b.status <> 'archived'");
        $params = array($brandId);

        if ((\App\Services\ERP\FactorBranchId::normalize($branchId) !== '')) {
            $where[] = 'EXISTS (SELECT 1 FROM ' . $this->tableName('stock_balances') . ' sbx WHERE sbx.brand_id = b.brand_id AND sbx.batch_id = b.id AND sbx.branch_id = ? AND sbx.status = \'active\')';
            $params[] = $branchId;
        }

        $rowParams = array($today, $today, $soon);
        $rowParams = array_merge($rowParams, $params);
        $row = $this->fetchOne(
            "SELECT
                COUNT(*) AS total_batches,
                SUM(CASE WHEN b.status = 'active' THEN 1 ELSE 0 END) AS active_batches,
                SUM(CASE WHEN b.status = 'blocked' THEN 1 ELSE 0 END) AS blocked_batches,
                SUM(CASE WHEN b.status = 'expired' OR (b.expiry_date IS NOT NULL AND b.expiry_date < ?) THEN 1 ELSE 0 END) AS expired_batches,
                SUM(CASE WHEN b.expiry_date IS NOT NULL AND b.expiry_date >= ? AND b.expiry_date <= ? THEN 1 ELSE 0 END) AS expiring_soon
             FROM " . $this->tableName('batches') . " b
             WHERE " . implode(' AND ', $where),
            $rowParams
        );

        $qtyWhere = array('sb.brand_id = ?', "sb.status = 'active'", "b.status <> 'archived'", 'sb.batch_id IS NOT NULL');
        $qtyParams = array($brandId);
        $this->requireBranchConstraint($qtyWhere, $qtyParams, $branchId, 'sb.branch_id');

        $qty = $this->fetchOne(
            "SELECT
                COALESCE(SUM(sb.quantity_on_hand), 0) AS stock_qty,
                COALESCE(SUM(sb.available_quantity), 0) AS available_qty,
                COALESCE(SUM(sb.reserved_quantity), 0) AS reserved_qty
             FROM " . $this->tableName('stock_balances') . " sb
             INNER JOIN " . $this->tableName('batches') . " b ON b.id = sb.batch_id AND b.brand_id = sb.brand_id
             WHERE " . implode(' AND ', $qtyWhere),
            $qtyParams
        );

        return array(
            'total_batches' => (int) ($row['total_batches'] ?? 0),
            'active_batches' => (int) ($row['active_batches'] ?? 0),
            'blocked_batches' => (int) ($row['blocked_batches'] ?? 0),
            'expired_batches' => (int) ($row['expired_batches'] ?? 0),
            'expiring_soon' => (int) ($row['expiring_soon'] ?? 0),
            'stock_qty' => (float) ($qty['stock_qty'] ?? 0),
            'available_qty' => (float) ($qty['available_qty'] ?? 0),
            'reserved_qty' => (float) ($qty['reserved_qty'] ?? 0),
            'fresh_batches' => 0,
            'normal_batches' => 0,
            'slow_batches' => 0,
            'dormant_batches' => 0,
            'dead_batches' => 0,
            'no_movement_batches' => 0,
            'scope_branch_id' => $branchId,
            'scope_label' => $this->branchLabel($branchId, \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '')),
        );
    }

    public function getBatches(array $context, array $filters = array()): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 1);
        $branchId = $this->stockBranchId($context, $filters);

        $where = array('b.brand_id = ?');
        $params = array($brandId);

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '' && $status !== 'all') {
            if ($status === 'expiring') {
                $where[] = "b.expiry_date IS NOT NULL AND b.expiry_date >= CURDATE() AND b.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
            } elseif ($status === 'expired') {
                $where[] = "(b.status = 'expired' OR (b.expiry_date IS NOT NULL AND b.expiry_date < CURDATE()))";
            } else {
                $where[] = 'b.status = ?';
                $params[] = $status;
            }
        } else {
            $where[] = "b.status <> 'archived'";
        }

        $itemId = (int) ($filters['item_id'] ?? 0);
        if ($itemId > 0) {
            $where[] = 'b.item_id = ?';
            $params[] = $itemId;
        }

        if ((\App\Services\ERP\FactorBranchId::normalize($branchId) !== '')) {
            $where[] = 'EXISTS (SELECT 1 FROM ' . $this->tableName('stock_balances') . ' sbr WHERE sbr.brand_id = b.brand_id AND sbr.batch_id = b.id AND sbr.branch_id = ? AND sbr.status = \'active\')';
            $params[] = $branchId;
        }

        $warehouseId = (int) ($filters['warehouse_id'] ?? 0);
        if ($warehouseId > 0) {
            $warehouseSql = 'EXISTS (SELECT 1 FROM ' . $this->tableName('stock_balances') . ' sbw WHERE sbw.brand_id = b.brand_id AND sbw.batch_id = b.id AND sbw.warehouse_id = ? AND sbw.status = \'active\'';
            $params[] = $warehouseId;
            if ((\App\Services\ERP\FactorBranchId::normalize($branchId) !== '')) {
                $warehouseSql .= ' AND sbw.branch_id = ?';
                $params[] = $branchId;
            }
            $warehouseSql .= ')';
            $where[] = $warehouseSql;
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(b.batch_no LIKE ? OR COALESCE(i.item_name, CONCAT("Item #", b.item_id)) LIKE ? OR COALESCE(i.item_code, "") LIKE ? OR COALESCE(i.sku, "") LIKE ? OR b.supplier_reference LIKE ? OR b.production_reference LIKE ?)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $safeBranch = \App\Services\ERP\FactorBranchId::normalize($branchId);
        $branchLiteral = $safeBranch === '' ? ' AND 1 = 0' : " AND branch_id = '" . $safeBranch . "'";
        $branchFilterSql = $branchLiteral;
        $sbbBranchFilterSql = $safeBranch === '' ? ' AND 1 = 0' : " AND sbb.branch_id = '" . $safeBranch . "'";

        $sql = "SELECT
                b.id, b.brand_id, b.item_id, b.batch_no, b.manufacturing_date, b.expiry_date, b.warranty_months,
                b.supplier_reference, b.production_reference, b.status, b.created_by_user_id, b.created_at, b.updated_at,
                COALESCE(i.item_code, CONCAT('ITEM-', b.item_id)) AS item_code,
                COALESCE(i.sku, CONCAT('ITEM-', b.item_id)) AS sku,
                COALESCE(i.item_name, CONCAT('Missing / archived item #', b.item_id)) AS item_name,
                COALESCE(i.batch_tracking_enabled, 1) AS batch_tracking_enabled,
                COALESCE(i.expiry_tracking_enabled, 0) AS expiry_tracking_enabled,
                COALESCE(i.warranty_tracking_enabled, 0) AS warranty_tracking_enabled,
                COALESCE(u.unit_short_name, u.unit_name, '') AS unit_code,
                COALESCE(u.unit_name, '') AS unit_name,
                COALESCE(sb.quantity_on_hand, 0) AS quantity_on_hand,
                COALESCE(sb.available_quantity, 0) AS available_quantity,
                COALESCE(sb.reserved_quantity, 0) AS reserved_quantity,
                COALESCE(sb.total_value, 0) AS total_value,
                COALESCE(sb.branch_ids, '') AS branch_ids,
                COALESCE(wh.warehouse_count, 0) AS warehouse_count,
                COALESCE(wh.location_count, 0) AS location_count,
                COALESCE(wh.warehouse_names, 'No stock linked') AS warehouse_names,
                COALESCE(sn.serial_count, 0) AS serial_count,
                wh.last_movement_at
             FROM " . $this->tableName('batches') . " b
             LEFT JOIN " . $this->tableName('items') . " i ON i.id = b.item_id AND i.brand_id = b.brand_id
             LEFT JOIN " . $this->tableName('units') . " u ON u.id = i.unit_id AND u.brand_id = i.brand_id
             LEFT JOIN (
                SELECT brand_id, batch_id,
                       SUM(quantity_on_hand) AS quantity_on_hand,
                       SUM(available_quantity) AS available_quantity,
                       SUM(reserved_quantity) AS reserved_quantity,
                       SUM(total_value) AS total_value,
                       GROUP_CONCAT(DISTINCT branch_id ORDER BY branch_id SEPARATOR ',') AS branch_ids
                FROM " . $this->tableName('stock_balances') . "
                WHERE status = 'active' AND batch_id IS NOT NULL" . $branchFilterSql . "
                GROUP BY brand_id, batch_id
             ) sb ON sb.brand_id = b.brand_id AND sb.batch_id = b.id
             LEFT JOIN (
                SELECT sbb.brand_id, sbb.batch_id,
                       COUNT(DISTINCT sbb.warehouse_id) AS warehouse_count,
                       COUNT(DISTINCT sbb.location_id) AS location_count,
                       GROUP_CONCAT(DISTINCT CONCAT(COALESCE(w.warehouse_code, ''), CASE WHEN w.warehouse_code IS NULL OR w.warehouse_code = '' THEN '' ELSE ' · ' END, COALESCE(w.warehouse_name, 'Warehouse')) ORDER BY w.warehouse_name SEPARATOR ', ') AS warehouse_names,
                       MAX(sbb.last_movement_at) AS last_movement_at
                FROM " . $this->tableName('stock_balances') . " sbb
                LEFT JOIN " . $this->tableName('warehouses') . " w ON w.id = sbb.warehouse_id AND w.brand_id = sbb.brand_id
                WHERE sbb.status = 'active' AND sbb.batch_id IS NOT NULL" . $sbbBranchFilterSql . "
                GROUP BY sbb.brand_id, sbb.batch_id
             ) wh ON wh.brand_id = b.brand_id AND wh.batch_id = b.id
             LEFT JOIN (
                SELECT brand_id, batch_id, COUNT(DISTINCT id) AS serial_count
                FROM " . $this->tableName('serials') . "
                WHERE batch_id IS NOT NULL AND current_status <> 'archived'
                GROUP BY brand_id, batch_id
             ) sn ON sn.brand_id = b.brand_id AND sn.batch_id = b.id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY b.id DESC
             LIMIT 250";

        $rows = $this->fetchAll($sql, $params);
        $ageingFilter = strtolower(trim((string) ($filters['ageing'] ?? '')));
        $out = array();

        foreach ($rows as $row) {
            $row['display_status'] = $this->deriveBatchDisplayStatus($row);
            $row['days_to_expiry'] = $this->daysToDate($row['expiry_date'] ?? null);
            $row['branch_scope_label'] = $this->branchScopeLabel($row['branch_ids'] ?? '');
            $row['movement'] = $this->getBatchMovementPreview($brandId, (int) $row['id'], $branchId);
            $row['ageing'] = $this->deriveBatchAgeing($row);

            if ($ageingFilter !== '' && $ageingFilter !== 'all') {
                $bucket = strtolower((string) ($row['ageing']['bucket'] ?? ''));
                $movementBucket = strtolower((string) ($row['ageing']['movement_bucket'] ?? ''));
                if ($ageingFilter === 'no_movement') {
                    if ($movementBucket !== 'no_movement') {
                        continue;
                    }
                } elseif ($bucket !== $ageingFilter) {
                    continue;
                }
            }

            $out[] = $row;
        }

        return $out;
    }

    protected function deriveBatchAgeing(array $row): array
    {
        $displayStatus = strtolower((string) ($row['display_status'] ?? $row['status'] ?? 'active'));
        $onHand = (float) ($row['quantity_on_hand'] ?? 0);
        $available = (float) ($row['available_quantity'] ?? 0);

        $sourceDate = $row['manufacturing_date'] ?? null;
        if (!$sourceDate) {
            $sourceDate = $row['created_at'] ?? null;
        }

        $lastMovement = $row['last_movement_at'] ?? null;
        $stockAgeDays = $this->daysSinceDate($sourceDate);
        $movementAgeDays = $this->daysSinceDate($lastMovement);

        $bucket = 'fresh';
        $label = 'Fresh';
        $chip = 'chip-emerald';
        $risk = 'low';
        $riskLabel = 'Low risk';
        $movementBucket = 'active';
        $stage = 'New / usable stock';
        $action = 'Use normally through FIFO picking or planned production issue.';

        if ($onHand <= 0 || $available <= 0) {
            $bucket = 'consumed';
            $label = 'Consumed';
            $chip = 'chip-slate';
            $risk = 'closed';
            $riskLabel = 'No available stock';
            $stage = 'Closed layer';
            $action = 'No ageing action required because this batch has no available stock.';
        } elseif ($displayStatus === 'expired') {
            $bucket = 'dead';
            $label = 'Expired / blocked';
            $chip = 'chip-red';
            $risk = 'critical';
            $riskLabel = 'Quality hold';
            $movementBucket = 'no_movement';
            $stage = 'Do not issue';
            $action = 'Block issue, run QA review, then return, scrap, or write off as per policy.';
        } elseif ($displayStatus === 'blocked' || $displayStatus === 'archived') {
            $bucket = 'dormant';
            $label = 'Blocked';
            $chip = 'chip-red';
            $risk = 'high';
            $riskLabel = 'Blocked stock';
            $stage = 'Manual hold';
            $action = 'Review blocking reason before allowing dispatch, transfer, or production issue.';
        } else {
            $age = $stockAgeDays === null ? 0 : max(0, $stockAgeDays);
            if ($age <= 30) {
                $bucket = 'fresh';
                $label = 'Fresh';
                $chip = 'chip-emerald';
                $risk = 'low';
                $riskLabel = 'Fresh stock';
                $stage = 'Fresh receipt / production';
                $action = 'Prioritise normal sales, production issue, or warehouse allocation.';
            } elseif ($age <= 90) {
                $bucket = 'normal';
                $label = 'Normal';
                $chip = 'chip-blue';
                $risk = 'low';
                $riskLabel = 'Normal movement';
                $stage = 'Normal lifecycle';
                $action = 'Continue normal FIFO picking and monitor regular consumption.';
            } elseif ($age <= 180) {
                $bucket = 'slow';
                $label = 'Slow moving';
                $chip = 'chip-amber';
                $risk = 'medium';
                $riskLabel = 'Ageing warning';
                $stage = 'Review movement';
                $action = 'Review demand, move to production plan, transfer to a consuming branch, or push sales.';
            } elseif ($age <= 365) {
                $bucket = 'dormant';
                $label = 'Dormant';
                $chip = 'chip-red';
                $risk = 'high';
                $riskLabel = 'Dormant stock';
                $stage = 'Management review';
                $action = 'Plan clearance, transfer, substitution in production, vendor return, or write-down review.';
            } else {
                $bucket = 'dead';
                $label = 'Dead stock';
                $chip = 'chip-red';
                $risk = 'critical';
                $riskLabel = 'Dead stock';
                $stage = 'Dead stock action';
                $action = 'Escalate for disposal, write-off, vendor return, special sale, or controlled consumption.';
            }
        }

        if ($onHand > 0 && $movementAgeDays !== null) {
            if ($movementAgeDays >= 180 && ($bucket === 'fresh' || $bucket === 'normal' || $bucket === 'slow')) {
                $movementBucket = 'no_movement';
                if ($bucket !== 'dead') {
                    $risk = $risk === 'critical' ? 'critical' : 'high';
                    $riskLabel = 'No movement';
                    $action = 'No recent issue/dispatch found. Review sales demand, production usage, branch transfer, or write-off route.';
                }
            } elseif ($movementAgeDays >= 90) {
                $movementBucket = 'slow_movement';
            } else {
                $movementBucket = 'active';
            }
        } elseif ($onHand > 0 && $movementAgeDays === null) {
            $movementBucket = 'no_movement';
        }

        return array(
            'bucket' => $bucket,
            'label' => $label,
            'chip_class' => $chip,
            'risk_level' => $risk,
            'risk_label' => $riskLabel,
            'stock_age_days' => $stockAgeDays,
            'days_since_last_movement' => $movementAgeDays,
            'source_date' => $sourceDate,
            'last_movement_at' => $lastMovement,
            'movement_bucket' => $movementBucket,
            'lifecycle_stage' => $stage,
            'recommended_action' => $action,
            'rule_label' => 'Default: fresh 30d / normal 90d / slow 180d / dormant 365d / dead 365d+',
        );
    }

    protected function daysSinceDate($date): ?int
    {
        if (!$date) {
            return null;
        }

        $source = strtotime((string) $date);
        if ($source === false) {
            return null;
        }

        $today = strtotime($this->today() . ' 00:00:00');
        return (int) floor(($today - $source) / 86400);
    }

    protected function deriveBatchDisplayStatus(array $row): string
    {
        $status = strtolower((string) ($row['status'] ?? 'active'));
        $expiry = $row['expiry_date'] ?? null;

        if ($expiry) {
            $today = strtotime($this->today());
            $exp = strtotime((string) $expiry);
            if ($exp !== false && $exp < $today) {
                return 'expired';
            }
            if ($exp !== false && $exp <= strtotime('+30 days')) {
                return 'expiring';
            }
        }

        return $status !== '' ? $status : 'active';
    }

    protected function daysToDate($date): ?int
    {
        if (!$date) {
            return null;
        }

        $target = strtotime((string) $date);
        if ($target === false) {
            return null;
        }

        $today = strtotime($this->today());
        return (int) floor(($target - $today) / 86400);
    }

    protected function getBatchMovementPreview(string $brandId, int $batchId, $branchId = ''): array
    {
        $where = array('brand_id = ?', 'batch_id = ?');
        $params = array($brandId, $batchId);
        $this->requireBranchConstraint($where, $params, $branchId, 'branch_id');

        return $this->fetchAll(
            "SELECT movement_date, movement_type, quantity_in, quantity_out, balance_after, remarks
             FROM " . $this->tableName('stock_ledger') . "
             WHERE " . implode(' AND ', $where) . "
             ORDER BY movement_date DESC, id DESC
             LIMIT 5",
            $params
        );
    }


    protected function serialStatuses(): array
    {
        return array(
            'receiving_pending_putaway', 'receiving_pending_quarantine',
            'in_stock', 'reserved', 'issued', 'sold', 'quarantined',
            'damaged', 'returned', 'scrapped', 'archived'
        );
    }

    protected function serialEditableStatuses(): array
    {
        return array('in_stock', 'reserved', 'issued', 'sold', 'quarantined', 'damaged', 'returned', 'scrapped', 'archived');
    }

    protected function serialBranchExistsSql(string $alias = 's'): string
    {
        return 'EXISTS (SELECT 1 FROM ' . $this->tableName('stock_balances') . ' sbx '
            . 'WHERE sbx.brand_id = ' . $alias . '.brand_id AND sbx.status = \'active\' '
            . 'AND (sbx.serial_id = ' . $alias . '.id '
            . 'OR (sbx.serial_id IS NULL AND ' . $alias . '.batch_id IS NOT NULL AND sbx.batch_id = ' . $alias . '.batch_id AND sbx.item_id = ' . $alias . '.item_id '
            . 'AND (' . $alias . '.warehouse_id IS NULL OR sbx.warehouse_id = ' . $alias . '.warehouse_id) '
            . 'AND (' . $alias . '.location_id IS NULL OR sbx.location_id = ' . $alias . '.location_id))))';
    }

    protected function serialBranchIdsSql(string $alias = 's'): string
    {
        return '(SELECT GROUP_CONCAT(DISTINCT sb.branch_id ORDER BY sb.branch_id SEPARATOR \',\') '
            . 'FROM ' . $this->tableName('stock_balances') . ' sb '
            . 'WHERE sb.brand_id = ' . $alias . '.brand_id AND sb.status = \'active\' '
            . 'AND (sb.serial_id = ' . $alias . '.id '
            . 'OR (sb.serial_id IS NULL AND ' . $alias . '.batch_id IS NOT NULL AND sb.batch_id = ' . $alias . '.batch_id AND sb.item_id = ' . $alias . '.item_id '
            . 'AND (' . $alias . '.warehouse_id IS NULL OR sb.warehouse_id = ' . $alias . '.warehouse_id) '
            . 'AND (' . $alias . '.location_id IS NULL OR sb.location_id = ' . $alias . '.location_id))))';
    }

    public function getSerialSummary(array $context, array $filters = array()): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 1);
        $branchId = $this->stockBranchId($context, $filters);
        $today = $this->today();
        $soon = date('Y-m-d', strtotime('+30 days'));

        $where = array('s.brand_id = ?', "s.current_status <> 'archived'");
        $params = array($brandId);
        if ((\App\Services\ERP\FactorBranchId::normalize($branchId) !== '')) {
            $where[] = $this->serialBranchExistsSql('s') . ' AND EXISTS (SELECT 1 FROM ' . $this->tableName('stock_balances') . ' sbf WHERE sbf.brand_id = s.brand_id AND sbf.status = \'active\' AND sbf.branch_id = ? AND (sbf.serial_id = s.id OR (sbf.serial_id IS NULL AND s.batch_id IS NOT NULL AND sbf.batch_id = s.batch_id AND sbf.item_id = s.item_id AND (s.warehouse_id IS NULL OR sbf.warehouse_id = s.warehouse_id) AND (s.location_id IS NULL OR sbf.location_id = s.location_id))))';
            $params[] = $branchId;
        }

        $row = $this->fetchOne(
            "SELECT
                COUNT(*) AS total_serials,
                SUM(CASE WHEN s.current_status = 'in_stock' THEN 1 ELSE 0 END) AS in_stock,
                SUM(CASE WHEN s.current_status = 'reserved' THEN 1 ELSE 0 END) AS reserved,
                SUM(CASE WHEN s.current_status IN ('issued','sold') THEN 1 ELSE 0 END) AS issued,
                SUM(CASE WHEN s.current_status IN ('damaged','scrapped') THEN 1 ELSE 0 END) AS exceptions,
                SUM(CASE WHEN s.warranty_end_date IS NOT NULL AND s.warranty_end_date >= ? THEN 1 ELSE 0 END) AS under_warranty,
                SUM(CASE WHEN s.warranty_end_date IS NOT NULL AND s.warranty_end_date >= ? AND s.warranty_end_date <= ? THEN 1 ELSE 0 END) AS warranty_expiring
             FROM " . $this->tableName('serials') . " s
             WHERE " . implode(' AND ', $where),
            array_merge(array($today, $today, $soon), $params)
        );

        return array(
            'total_serials' => (int) ($row['total_serials'] ?? 0),
            'in_stock' => (int) ($row['in_stock'] ?? 0),
            'reserved' => (int) ($row['reserved'] ?? 0),
            'issued' => (int) ($row['issued'] ?? 0),
            'exceptions' => (int) ($row['exceptions'] ?? 0),
            'under_warranty' => (int) ($row['under_warranty'] ?? 0),
            'warranty_expiring' => (int) ($row['warranty_expiring'] ?? 0),
            'scope_branch_id' => $branchId,
            'scope_label' => $this->branchLabel($branchId, \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '')),
        );
    }

    public function getSerials(array $context, array $filters = array()): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 1);
        $branchId = $this->stockBranchId($context, $filters);
        $where = array('s.brand_id = ?');
        $params = array($brandId);

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '' && $status !== 'all') {
            $where[] = 's.current_status = ?';
            $params[] = $status;
        } else {
            $where[] = "s.current_status <> 'archived'";
        }

        $itemId = (int) ($filters['item_id'] ?? 0);
        if ($itemId > 0) {
            $where[] = 's.item_id = ?';
            $params[] = $itemId;
        }

        $batchId = (int) ($filters['batch_id'] ?? 0);
        if ($batchId > 0) {
            $where[] = 's.batch_id = ?';
            $params[] = $batchId;
        }

        $warehouseId = (int) ($filters['warehouse_id'] ?? 0);
        if ($warehouseId > 0) {
            $where[] = 's.warehouse_id = ?';
            $params[] = $warehouseId;
        }

        if ((\App\Services\ERP\FactorBranchId::normalize($branchId) !== '')) {
            $where[] = 'EXISTS (SELECT 1 FROM ' . $this->tableName('stock_balances') . ' sbf WHERE sbf.brand_id = s.brand_id AND sbf.status = \'active\' AND sbf.branch_id = ? AND (sbf.serial_id = s.id OR (sbf.serial_id IS NULL AND s.batch_id IS NOT NULL AND sbf.batch_id = s.batch_id AND sbf.item_id = s.item_id AND (s.warehouse_id IS NULL OR sbf.warehouse_id = s.warehouse_id) AND (s.location_id IS NULL OR sbf.location_id = s.location_id))))';
            $params[] = $branchId;
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(s.serial_no LIKE ? OR COALESCE(i.item_name, CONCAT("Item #", s.item_id)) LIKE ? OR COALESCE(i.item_code, "") LIKE ? OR COALESCE(i.sku, "") LIKE ? OR COALESCE(b.batch_no, "") LIKE ? OR COALESCE(w.warehouse_name, "") LIKE ? OR COALESCE(s.reference_type, "") LIKE ?)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $branchIdsSql = $this->serialBranchIdsSql('s');
        $sql = "SELECT
                s.id, s.brand_id, s.item_id, s.batch_id, s.serial_no, s.warehouse_id, s.location_id, s.current_status,
                s.warranty_start_date, s.warranty_end_date, s.source_module, s.reference_type, s.reference_id,
                s.created_by_user_id, s.created_at, s.updated_at,
                COALESCE(i.item_code, CONCAT('ITEM-', s.item_id)) AS item_code,
                COALESCE(i.sku, CONCAT('ITEM-', s.item_id)) AS sku,
                COALESCE(i.item_name, CONCAT('Missing / archived item #', s.item_id)) AS item_name,
                COALESCE(i.serial_tracking_enabled, 0) AS serial_tracking_enabled,
                COALESCE(i.warranty_tracking_enabled, 0) AS warranty_tracking_enabled,
                COALESCE(u.unit_short_name, u.unit_name, '') AS unit_code,
                COALESCE(b.batch_no, 'No batch') AS batch_no,
                b.manufacturing_date AS batch_manufacturing_date,
                b.created_at AS batch_created_at,
                b.expiry_date AS batch_expiry_date,
                COALESCE(w.warehouse_code, '') AS warehouse_code,
                COALESCE(w.warehouse_name, 'No warehouse') AS warehouse_name,
                COALESCE(l.location_code, '') AS location_code,
                COALESCE(l.location_name, 'Default') AS location_name,
                COALESCE($branchIdsSql, '') AS branch_ids,
                (SELECT COUNT(*) FROM " . $this->tableName('stock_ledger') . " sl WHERE sl.brand_id = s.brand_id AND (sl.serial_id = s.id OR (sl.serial_id IS NULL AND s.batch_id IS NOT NULL AND sl.batch_id = s.batch_id AND sl.item_id = s.item_id))) AS movement_count
             FROM " . $this->tableName('serials') . " s
             LEFT JOIN " . $this->tableName('items') . " i ON i.id = s.item_id AND i.brand_id = s.brand_id
             LEFT JOIN " . $this->tableName('units') . " u ON u.id = i.unit_id AND u.brand_id = i.brand_id
             LEFT JOIN " . $this->tableName('batches') . " b ON b.id = s.batch_id AND b.brand_id = s.brand_id
             LEFT JOIN " . $this->tableName('warehouses') . " w ON w.id = s.warehouse_id AND w.brand_id = s.brand_id
             LEFT JOIN " . $this->tableName('locations') . " l ON l.id = s.location_id AND l.brand_id = s.brand_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY s.id DESC
             LIMIT 300";

        $rows = $this->fetchAll($sql, $params);
        foreach ($rows as &$row) {
            $row['display_status'] = $row['current_status'] ?? 'in_stock';
            $row['branch_scope_label'] = $this->branchScopeLabel($row['branch_ids'] ?? '');
            $row['warranty_days_left'] = $this->daysToDate($row['warranty_end_date'] ?? null);
            $row['movement'] = $this->getSerialMovementPreview($brandId, (int) ($row['id'] ?? 0), (int) ($row['batch_id'] ?? 0), (int) ($row['item_id'] ?? 0), $branchId);
        }
        unset($row);

        return $rows;
    }

    protected function getSerialMovementPreview(string $brandId, int $serialId, int $batchId = 0, int $itemId = 0, $branchId = ''): array
    {
        $where = array('brand_id = ?');
        $params = array($brandId);

        if ($serialId > 0) {
            $where[] = '(serial_id = ?' . ($batchId > 0 ? ' OR (serial_id IS NULL AND batch_id = ? AND item_id = ?)' : '') . ')';
            $params[] = $serialId;
            if ($batchId > 0) {
                $params[] = $batchId;
                $params[] = $itemId;
            }
        } elseif ($batchId > 0) {
            $where[] = 'batch_id = ?';
            $params[] = $batchId;
        }

        $this->requireBranchConstraint($where, $params, $branchId, 'branch_id');

        return $this->fetchAll(
            "SELECT movement_date, movement_type, quantity_in, quantity_out, balance_after, remarks, reference_type, reference_id
             FROM " . $this->tableName('stock_ledger') . "
             WHERE " . implode(' AND ', $where) . "
             ORDER BY movement_date DESC, id DESC
             LIMIT 5",
            $params
        );
    }


    public function getExpiryWarrantySummary(array $context, array $filters = array()): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 1);
        $branchId = $this->stockBranchId($context, $filters);
        $today = $this->today();
        $soon30 = date('Y-m-d', strtotime('+30 days'));
        $soon60 = date('Y-m-d', strtotime('+60 days'));

        $batchWhere = array('b.brand_id = ?', "b.status <> 'archived'", 'b.expiry_date IS NOT NULL');
        $batchParams = array($brandId);
        if ((\App\Services\ERP\FactorBranchId::normalize($branchId) !== '')) {
            $batchWhere[] = 'EXISTS (SELECT 1 FROM ' . $this->tableName('stock_balances') . ' sbx WHERE sbx.brand_id = b.brand_id AND sbx.batch_id = b.id AND sbx.branch_id = ? AND sbx.status = \'active\')';
            $batchParams[] = $branchId;
        }

        $batch = $this->fetchOne(
            "SELECT
                COUNT(*) AS tracked_batches,
                SUM(CASE WHEN b.expiry_date < ? OR b.status = 'expired' THEN 1 ELSE 0 END) AS expired_batches,
                SUM(CASE WHEN b.expiry_date >= ? AND b.expiry_date <= ? AND b.status <> 'expired' THEN 1 ELSE 0 END) AS expiring_30,
                SUM(CASE WHEN b.expiry_date >= ? AND b.expiry_date <= ? AND b.status <> 'expired' THEN 1 ELSE 0 END) AS expiring_60
             FROM " . $this->tableName('batches') . " b
             WHERE " . implode(' AND ', $batchWhere),
            array_merge(array($today, $today, $soon30, $today, $soon60), $batchParams)
        );

        $serialWhere = array('s.brand_id = ?', "s.current_status <> 'archived'", 's.warranty_end_date IS NOT NULL');
        $serialParams = array($brandId);
        if ((\App\Services\ERP\FactorBranchId::normalize($branchId) !== '')) {
            $serialWhere[] = 'EXISTS (SELECT 1 FROM ' . $this->tableName('stock_balances') . ' sbf WHERE sbf.brand_id = s.brand_id AND sbf.status = \'active\' AND sbf.branch_id = ? AND (sbf.serial_id = s.id OR (sbf.serial_id IS NULL AND s.batch_id IS NOT NULL AND sbf.batch_id = s.batch_id AND sbf.item_id = s.item_id AND (s.warehouse_id IS NULL OR sbf.warehouse_id = s.warehouse_id) AND (s.location_id IS NULL OR sbf.location_id = s.location_id))))';
            $serialParams[] = $branchId;
        }

        $serial = $this->fetchOne(
            "SELECT
                COUNT(*) AS tracked_serials,
                SUM(CASE WHEN s.warranty_end_date >= ? THEN 1 ELSE 0 END) AS under_warranty,
                SUM(CASE WHEN s.warranty_end_date >= ? AND s.warranty_end_date <= ? THEN 1 ELSE 0 END) AS warranty_expiring_30,
                SUM(CASE WHEN s.warranty_end_date < ? THEN 1 ELSE 0 END) AS warranty_expired,
                SUM(CASE WHEN s.current_status IN ('damaged','scrapped') THEN 1 ELSE 0 END) AS warranty_exceptions
             FROM " . $this->tableName('serials') . " s
             WHERE " . implode(' AND ', $serialWhere),
            array_merge(array($today, $today, $soon30, $today), $serialParams)
        );

        $trackedBatches = (int) ($batch['tracked_batches'] ?? 0);
        $trackedSerials = (int) ($serial['tracked_serials'] ?? 0);

        return array(
            'total_records' => $trackedBatches + $trackedSerials,
            'tracked_batches' => $trackedBatches,
            'tracked_serials' => $trackedSerials,
            'expired_batches' => (int) ($batch['expired_batches'] ?? 0),
            'expiring_30' => (int) ($batch['expiring_30'] ?? 0),
            'expiring_60' => (int) ($batch['expiring_60'] ?? 0),
            'under_warranty' => (int) ($serial['under_warranty'] ?? 0),
            'warranty_expiring_30' => (int) ($serial['warranty_expiring_30'] ?? 0),
            'warranty_expired' => (int) ($serial['warranty_expired'] ?? 0),
            'warranty_exceptions' => (int) ($serial['warranty_exceptions'] ?? 0),
            'scope_branch_id' => $branchId,
            'scope_label' => $this->branchLabel($branchId, \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '')),
        );
    }

    public function getExpiryWarrantyRows(array $context, array $filters = array()): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 1);
        $branchId = $this->stockBranchId($context, $filters);
        $type = strtolower(trim((string) ($filters['type'] ?? '')));
        $status = strtolower(trim((string) ($filters['status'] ?? '')));
        $search = trim((string) ($filters['search'] ?? ''));
        $itemId = (int) ($filters['item_id'] ?? 0);
        $batchId = (int) ($filters['batch_id'] ?? 0);
        $warehouseId = (int) ($filters['warehouse_id'] ?? 0);

        $rows = array();
        if ($type === '' || $type === 'all' || $type === 'expiry') {
            $rows = array_merge($rows, $this->getExpiryRows($brandId, $branchId, $filters));
        }
        if ($type === '' || $type === 'all' || $type === 'warranty') {
            $rows = array_merge($rows, $this->getWarrantyRows($brandId, $branchId, $filters));
        }

        $rows = array_filter($rows, function ($row) use ($status, $search, $itemId, $batchId, $warehouseId) {
            if ($status !== '' && $status !== 'all' && strtolower((string) ($row['status_key'] ?? '')) !== $status) {
                return false;
            }
            if ($itemId > 0 && (int) ($row['item_id'] ?? 0) !== $itemId) {
                return false;
            }
            if ($batchId > 0 && (int) ($row['batch_id'] ?? 0) !== $batchId) {
                return false;
            }
            if ($warehouseId > 0 && (int) ($row['warehouse_id'] ?? 0) !== $warehouseId) {
                return false;
            }
            if ($search !== '') {
                $hay = strtolower(implode(' ', array(
                    $row['reference_no'] ?? '', $row['item_name'] ?? '', $row['item_code'] ?? '', $row['sku'] ?? '',
                    $row['batch_no'] ?? '', $row['serial_no'] ?? '', $row['warehouse_name'] ?? '', $row['location_name'] ?? '', $row['status_label'] ?? '',
                )));
                if (strpos($hay, strtolower($search)) === false) {
                    return false;
                }
            }
            return true;
        });

        usort($rows, function ($a, $b) {
            $da = $a['target_date'] ?? '9999-12-31';
            $db = $b['target_date'] ?? '9999-12-31';
            if ($da === $db) {
                return strcmp((string) ($a['reference_no'] ?? ''), (string) ($b['reference_no'] ?? ''));
            }
            return strcmp((string) $da, (string) $db);
        });

        return array_slice(array_values($rows), 0, 300);
    }

    protected function getExpiryRows(string $brandId, $branchId, array $filters = array()): array
    {
        $where = array('b.brand_id = ?', "b.status <> 'archived'", 'b.expiry_date IS NOT NULL');
        $params = array($brandId);

        if ((\App\Services\ERP\FactorBranchId::normalize($branchId) !== '')) {
            $where[] = 'EXISTS (SELECT 1 FROM ' . $this->tableName('stock_balances') . ' sbf WHERE sbf.brand_id = b.brand_id AND sbf.status = \'active\' AND sbf.batch_id = b.id AND sbf.branch_id = ?)';
            $params[] = $branchId;
        }

        $safeBranch = \App\Services\ERP\FactorBranchId::normalize($branchId);
        $branchFilterSql = $safeBranch === '' ? ' AND 1 = 0' : " AND sb.branch_id = '" . $safeBranch . "'";
        $sql = "SELECT
                b.id AS batch_id, b.item_id, b.batch_no, b.manufacturing_date, b.created_at, b.expiry_date AS target_date, b.status AS batch_status,
                COALESCE(i.item_code, CONCAT('ITEM-', b.item_id)) AS item_code,
                COALESCE(i.sku, CONCAT('ITEM-', b.item_id)) AS sku,
                COALESCE(i.item_name, CONCAT('Missing / archived item #', b.item_id)) AS item_name,
                COALESCE(i.expiry_tracking_enabled, 0) AS expiry_tracking_enabled,
                COALESCE(u.unit_short_name, u.unit_name, '') AS unit_code,
                COALESCE(stock.quantity_on_hand, 0) AS quantity_on_hand,
                COALESCE(stock.available_quantity, 0) AS available_quantity,
                COALESCE(stock.reserved_quantity, 0) AS reserved_quantity,
                COALESCE(stock.branch_ids, '') AS branch_ids,
                COALESCE(stock.warehouse_id, 0) AS warehouse_id,
                COALESCE(stock.location_id, 0) AS location_id,
                COALESCE(stock.warehouse_names, 'No stock linked') AS warehouse_name,
                COALESCE(stock.location_names, 'Default') AS location_name,
                stock.last_movement_at
             FROM " . $this->tableName('batches') . " b
             LEFT JOIN " . $this->tableName('items') . " i ON i.id = b.item_id AND i.brand_id = b.brand_id
             LEFT JOIN " . $this->tableName('units') . " u ON u.id = i.unit_id AND u.brand_id = i.brand_id
             LEFT JOIN (
                SELECT sb.brand_id, sb.batch_id,
                       MIN(sb.warehouse_id) AS warehouse_id,
                       MIN(sb.location_id) AS location_id,
                       SUM(sb.quantity_on_hand) AS quantity_on_hand,
                       SUM(sb.available_quantity) AS available_quantity,
                       SUM(sb.reserved_quantity) AS reserved_quantity,
                       MAX(sb.last_movement_at) AS last_movement_at,
                       GROUP_CONCAT(DISTINCT sb.branch_id ORDER BY sb.branch_id SEPARATOR ',') AS branch_ids,
                       GROUP_CONCAT(DISTINCT COALESCE(w.warehouse_name, 'Warehouse') ORDER BY w.warehouse_name SEPARATOR ', ') AS warehouse_names,
                       GROUP_CONCAT(DISTINCT COALESCE(l.location_name, l.location_code, 'Default') ORDER BY l.location_name SEPARATOR ', ') AS location_names
                FROM " . $this->tableName('stock_balances') . " sb
                LEFT JOIN " . $this->tableName('warehouses') . " w ON w.id = sb.warehouse_id AND w.brand_id = sb.brand_id
                LEFT JOIN " . $this->tableName('locations') . " l ON l.id = sb.location_id AND l.brand_id = sb.brand_id
                WHERE sb.status = 'active' AND sb.batch_id IS NOT NULL" . $branchFilterSql . "
                GROUP BY sb.brand_id, sb.batch_id
             ) stock ON stock.brand_id = b.brand_id AND stock.batch_id = b.id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY b.expiry_date ASC, b.id DESC
             LIMIT 300";

        $raw = $this->fetchAll($sql, $params);
        $rows = array();
        foreach ($raw as $row) {
            $days = $this->daysToDate($row['target_date'] ?? null);
            $status = $this->expiryStatusKey($days, (string) ($row['batch_status'] ?? 'active'));
            $movement = $this->getBatchMovementPreview($brandId, (int) ($row['batch_id'] ?? 0), $branchId);
            $lastMovementAt = $row['last_movement_at'] ?? null;
            if (!$lastMovementAt && !empty($movement[0]['movement_date'])) {
                $lastMovementAt = $movement[0]['movement_date'];
            }
            $ageing = $this->deriveBatchAgeing(array(
                'display_status' => $status === 'expired' ? 'expired' : ($row['batch_status'] ?? 'active'),
                'status' => $row['batch_status'] ?? 'active',
                'quantity_on_hand' => (float) ($row['quantity_on_hand'] ?? 0),
                'available_quantity' => (float) ($row['available_quantity'] ?? 0),
                'manufacturing_date' => $row['manufacturing_date'] ?? null,
                'created_at' => $row['created_at'] ?? null,
                'last_movement_at' => $lastMovementAt,
            ));
            if (($status === 'expiring_30' || $status === 'expiring_60') && in_array((string) ($ageing['bucket'] ?? ''), array('slow', 'dormant', 'dead'), true)) {
                $ageing['risk_label'] = 'Expiry + ageing risk';
                $ageing['recommended_action'] = 'Prioritise consumption, dispatch, transfer, clearance, vendor return, or QA decision before expiry closes the stock.';
            }
            $rows[] = array(
                'record_type' => 'expiry',
                'record_label' => 'Batch expiry',
                'reference_no' => $row['batch_no'] ?? '',
                'item_id' => (int) ($row['item_id'] ?? 0),
                'batch_id' => (int) ($row['batch_id'] ?? 0),
                'serial_id' => 0,
                'item_code' => $row['item_code'] ?? '',
                'sku' => $row['sku'] ?? '',
                'item_name' => $row['item_name'] ?? '',
                'batch_no' => $row['batch_no'] ?? '',
                'serial_no' => '',
                'warehouse_id' => (int) ($row['warehouse_id'] ?? 0),
                'location_id' => (int) ($row['location_id'] ?? 0),
                'warehouse_name' => $row['warehouse_name'] ?? 'No stock linked',
                'location_name' => $row['location_name'] ?? 'Default',
                'target_date' => $row['target_date'] ?? null,
                'source_date' => $row['manufacturing_date'] ?? ($row['created_at'] ?? null),
                'last_movement_at' => $lastMovementAt,
                'days_left' => $days,
                'quantity_on_hand' => (float) ($row['quantity_on_hand'] ?? 0),
                'available_quantity' => (float) ($row['available_quantity'] ?? 0),
                'reserved_quantity' => (float) ($row['reserved_quantity'] ?? 0),
                'unit_code' => $row['unit_code'] ?? '',
                'status_key' => $status,
                'status_label' => $this->expiryStatusLabel($status),
                'branch_ids' => $row['branch_ids'] ?? '',
                'branch_scope_label' => $this->branchScopeLabel($row['branch_ids'] ?? ''),
                'ageing' => $ageing,
                'movement' => $movement,
            );
        }

        return $rows;
    }

    protected function getWarrantyRows(string $brandId, $branchId, array $filters = array()): array
    {
        $where = array('s.brand_id = ?', "s.current_status <> 'archived'", 's.warranty_end_date IS NOT NULL');
        $params = array($brandId);

        if ((\App\Services\ERP\FactorBranchId::normalize($branchId) !== '')) {
            $where[] = 'EXISTS (SELECT 1 FROM ' . $this->tableName('stock_balances') . ' sbf WHERE sbf.brand_id = s.brand_id AND sbf.status = \'active\' AND sbf.branch_id = ? AND (sbf.serial_id = s.id OR (sbf.serial_id IS NULL AND s.batch_id IS NOT NULL AND sbf.batch_id = s.batch_id AND sbf.item_id = s.item_id AND (s.warehouse_id IS NULL OR sbf.warehouse_id = s.warehouse_id) AND (s.location_id IS NULL OR sbf.location_id = s.location_id))))';
            $params[] = $branchId;
        }

        $branchIdsSql = $this->serialBranchIdsSql('s');
        $sql = "SELECT
                s.id AS serial_id, s.item_id, s.batch_id, s.serial_no, s.warehouse_id, s.location_id, s.current_status,
                s.warranty_start_date, s.warranty_end_date AS target_date, s.created_at AS serial_created_at,
                COALESCE(i.item_code, CONCAT('ITEM-', s.item_id)) AS item_code,
                COALESCE(i.sku, CONCAT('ITEM-', s.item_id)) AS sku,
                COALESCE(i.item_name, CONCAT('Missing / archived item #', s.item_id)) AS item_name,
                COALESCE(i.warranty_tracking_enabled, 0) AS warranty_tracking_enabled,
                COALESCE(u.unit_short_name, u.unit_name, '') AS unit_code,
                COALESCE(b.batch_no, 'No batch') AS batch_no,
                b.manufacturing_date AS batch_manufacturing_date,
                b.created_at AS batch_created_at,
                COALESCE(w.warehouse_name, 'No warehouse') AS warehouse_name,
                COALESCE(l.location_name, l.location_code, 'Default') AS location_name,
                COALESCE($branchIdsSql, '') AS branch_ids
             FROM " . $this->tableName('serials') . " s
             LEFT JOIN " . $this->tableName('items') . " i ON i.id = s.item_id AND i.brand_id = s.brand_id
             LEFT JOIN " . $this->tableName('units') . " u ON u.id = i.unit_id AND u.brand_id = i.brand_id
             LEFT JOIN " . $this->tableName('batches') . " b ON b.id = s.batch_id AND b.brand_id = s.brand_id
             LEFT JOIN " . $this->tableName('warehouses') . " w ON w.id = s.warehouse_id AND w.brand_id = s.brand_id
             LEFT JOIN " . $this->tableName('locations') . " l ON l.id = s.location_id AND l.brand_id = s.brand_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY s.warranty_end_date ASC, s.id DESC
             LIMIT 300";

        $raw = $this->fetchAll($sql, $params);
        $rows = array();
        foreach ($raw as $row) {
            $days = $this->daysToDate($row['target_date'] ?? null);
            $status = $this->warrantyStatusKey($days, (string) ($row['current_status'] ?? 'in_stock'));
            $movement = $this->getSerialMovementPreview($brandId, (int) ($row['serial_id'] ?? 0), (int) ($row['batch_id'] ?? 0), (int) ($row['item_id'] ?? 0), $branchId);
            $lastMovementAt = !empty($movement[0]['movement_date']) ? $movement[0]['movement_date'] : null;
            $sourceDate = $row['warranty_start_date'] ?? null;
            if (!$sourceDate) {
                $sourceDate = $row['batch_manufacturing_date'] ?? null;
            }
            if (!$sourceDate) {
                $sourceDate = $row['serial_created_at'] ?? ($row['batch_created_at'] ?? null);
            }
            $availableQty = in_array((string) ($row['current_status'] ?? 'in_stock'), array('sold', 'scrapped', 'archived'), true) ? 0.0 : 1.0;
            $ageing = $this->deriveBatchAgeing(array(
                'display_status' => $status === 'warranty_expired' ? 'expired' : ($row['current_status'] ?? 'in_stock'),
                'status' => $row['current_status'] ?? 'in_stock',
                'quantity_on_hand' => 1.0,
                'available_quantity' => $availableQty,
                'manufacturing_date' => $sourceDate,
                'created_at' => $sourceDate,
                'last_movement_at' => $lastMovementAt,
            ));
            if (($status === 'warranty_expiring' || $status === 'warranty_expired') && in_array((string) ($ageing['bucket'] ?? ''), array('slow', 'dormant', 'dead'), true)) {
                $ageing['risk_label'] = 'Warranty + ageing risk';
                $ageing['recommended_action'] = 'Prioritise quality check, customer allocation, transfer, service stock decision, or clearance before warranty value is lost.';
            }
            $rows[] = array(
                'record_type' => 'warranty',
                'record_label' => 'Serial warranty',
                'reference_no' => $row['serial_no'] ?? '',
                'item_id' => (int) ($row['item_id'] ?? 0),
                'batch_id' => (int) ($row['batch_id'] ?? 0),
                'serial_id' => (int) ($row['serial_id'] ?? 0),
                'item_code' => $row['item_code'] ?? '',
                'sku' => $row['sku'] ?? '',
                'item_name' => $row['item_name'] ?? '',
                'batch_no' => $row['batch_no'] ?? '',
                'serial_no' => $row['serial_no'] ?? '',
                'warehouse_id' => (int) ($row['warehouse_id'] ?? 0),
                'location_id' => (int) ($row['location_id'] ?? 0),
                'warehouse_name' => $row['warehouse_name'] ?? 'No warehouse',
                'location_name' => $row['location_name'] ?? 'Default',
                'target_date' => $row['target_date'] ?? null,
                'warranty_start_date' => $row['warranty_start_date'] ?? null,
                'source_date' => $sourceDate,
                'last_movement_at' => $lastMovementAt,
                'days_left' => $days,
                'quantity_on_hand' => 1.0,
                'available_quantity' => $availableQty,
                'reserved_quantity' => 0.0,
                'unit_code' => $row['unit_code'] ?? '',
                'status_key' => $status,
                'status_label' => $this->warrantyStatusLabel($status),
                'current_status' => $row['current_status'] ?? 'in_stock',
                'branch_ids' => $row['branch_ids'] ?? '',
                'branch_scope_label' => $this->branchScopeLabel($row['branch_ids'] ?? ''),
                'ageing' => $ageing,
                'movement' => $movement,
            );
        }

        return $rows;
    }

    protected function expiryStatusKey(?int $days, string $batchStatus = 'active'): string
    {
        $batchStatus = strtolower($batchStatus);
        if ($batchStatus === 'blocked') {
            return 'blocked';
        }
        if ($days !== null && $days < 0) {
            return 'expired';
        }
        if ($days !== null && $days <= 30) {
            return 'expiring_30';
        }
        if ($days !== null && $days <= 60) {
            return 'expiring_60';
        }
        return 'expiry_active';
    }

    protected function expiryStatusLabel(string $status): string
    {
        $map = array(
            'blocked' => 'Blocked',
            'expired' => 'Expired',
            'expiring_30' => 'Expiring 30d',
            'expiring_60' => 'Expiring 60d',
            'expiry_active' => 'Expiry Active',
        );
        return $map[$status] ?? 'Expiry Active';
    }

    protected function warrantyStatusKey(?int $days, string $serialStatus = 'in_stock'): string
    {
        $serialStatus = strtolower($serialStatus);
        if (in_array($serialStatus, array('damaged', 'scrapped'), true)) {
            return 'warranty_exception';
        }
        if ($days !== null && $days < 0) {
            return 'warranty_expired';
        }
        if ($days !== null && $days <= 30) {
            return 'warranty_expiring';
        }
        return 'warranty_active';
    }

    protected function warrantyStatusLabel(string $status): string
    {
        $map = array(
            'warranty_exception' => 'Warranty Exception',
            'warranty_expired' => 'Warranty Expired',
            'warranty_expiring' => 'Warranty Expiring',
            'warranty_active' => 'Warranty Active',
        );
        return $map[$status] ?? 'Warranty Active';
    }

    public function saveSerial(array $context, array $payload): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 1);
        $userId = $this->ctxInt($context, 'user_id', 0);
        $id = (int) ($payload['id'] ?? 0);
        $itemId = (int) ($payload['item_id'] ?? 0);
        $batchId = (int) ($payload['batch_id'] ?? 0);
        $warehouseId = (int) ($payload['warehouse_id'] ?? 0);
        $locationId = (int) ($payload['location_id'] ?? 0);
        $serialNo = strtoupper(trim((string) ($payload['serial_no'] ?? '')));

        if ($itemId <= 0) {
            throw new InvalidArgumentException('Please select an item.');
        }
        if ($serialNo === '') {
            throw new InvalidArgumentException('Please enter serial number.');
        }

        $item = $this->fetchOne(
            "SELECT id FROM " . $this->tableName('items') . " WHERE brand_id = ? AND id = ? AND status <> 'archived' LIMIT 1",
            array($brandId, $itemId)
        );
        if (empty($item)) {
            throw new InvalidArgumentException('Selected item was not found.');
        }

        if ($batchId > 0) {
            $batch = $this->fetchOne(
                "SELECT id FROM " . $this->tableName('batches') . " WHERE brand_id = ? AND id = ? AND item_id = ? AND status <> 'archived' LIMIT 1",
                array($brandId, $batchId, $itemId)
            );
            if (empty($batch)) {
                throw new InvalidArgumentException('Selected batch does not belong to this item.');
            }
        }

        if ($warehouseId > 0) {
            $warehouse = $this->fetchOne(
                "SELECT id FROM " . $this->tableName('warehouses') . " WHERE brand_id = ? AND id = ? AND status <> 'archived' LIMIT 1",
                array($brandId, $warehouseId)
            );
            if (empty($warehouse)) {
                throw new InvalidArgumentException('Selected warehouse was not found.');
            }
        }

        if ($locationId > 0) {
            $location = $this->fetchOne(
                "SELECT id FROM " . $this->tableName('locations') . " WHERE brand_id = ? AND id = ? AND status <> 'archived' LIMIT 1",
                array($brandId, $locationId)
            );
            if (empty($location)) {
                throw new InvalidArgumentException('Selected location was not found.');
            }
        }

        $duplicate = $this->fetchOne(
            "SELECT id FROM " . $this->tableName('serials') . " WHERE brand_id = ? AND serial_no = ? AND id <> ? LIMIT 1",
            array($brandId, $serialNo, $id)
        );
        if (!empty($duplicate)) {
            throw new InvalidArgumentException('Serial number already exists for this brand.');
        }

        $status = strtolower(trim((string) ($payload['current_status'] ?? 'in_stock')));
        if (!in_array($status, $this->serialEditableStatuses(), true)) {
            $status = 'archived';
        }
        // Manual Tracking create cannot invent active warehouse custody without a stock posting.
        if ($id <= 0) {
            if (in_array($status, array('in_stock', 'reserved', 'quarantined'), true)) {
                throw new InvalidArgumentException('Active serials must be created through inbound receiving, putaway or an official stock-opening posting. Manual create may only register archived reference identities.');
            }
            if ($warehouseId > 0 || $locationId > 0) {
                throw new InvalidArgumentException('Manual serial registration cannot assign warehouse or location custody without a stock voucher.');
            }
            $status = 'archived';
        }

        $refId = null;
        if (isset($payload['reference_id']) && $payload['reference_id'] !== '' && is_numeric($payload['reference_id'])) {
            $refId = (int) $payload['reference_id'];
        }

        $data = array(
            'brand_id' => $brandId,
            'item_id' => $itemId,
            'batch_id' => $batchId > 0 ? $batchId : null,
            'serial_no' => $serialNo,
            'warehouse_id' => $warehouseId > 0 ? $warehouseId : null,
            'location_id' => $locationId > 0 ? $locationId : null,
            'current_status' => $status,
            'warranty_start_date' => $this->nullIfEmpty($payload['warranty_start_date'] ?? null),
            'warranty_end_date' => $this->nullIfEmpty($payload['warranty_end_date'] ?? null),
            'source_module' => $this->nullIfEmpty($payload['source_module'] ?? 'inventory'),
            'reference_type' => $this->nullIfEmpty($payload['reference_type'] ?? null),
            'reference_id' => $refId,
            'updated_at' => $this->now(),
        );

        if ($id > 0) {
            $exists = $this->fetchOne(
                "SELECT * FROM " . $this->tableName('serials') . " WHERE brand_id = ? AND id = ? LIMIT 1",
                array($brandId, $id)
            );
            if (empty($exists)) {
                throw new InvalidArgumentException('Serial number was not found.');
            }
            if (strpos((string) ($exists['current_status'] ?? ''), 'receiving_pending_') === 0) {
                throw new InvalidArgumentException('This serial is controlled by an open inbound receiving workflow and cannot be edited manually.');
            }
            $this->updateRows($this->tableName('serials'), $data, array('id' => $id, 'brand_id' => $brandId));
            $savedId = $id;
            $action = 'inventory.tracking.serial.update';
        } else {
            $data['created_by_user_id'] = $userId > 0 ? $userId : null;
            $data['created_at'] = $this->now();
            $savedId = $this->insertRow($this->tableName('serials'), $data);
            $action = 'inventory.tracking.serial.create';
        }

        $this->addInventoryAuditLog(array(
            'brand_id' => $brandId,
            'branch_id' => \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? ''),
            'user_id' => $userId,
            'action_key' => $action,
            'record_table' => $this->tableName('serials'),
            'record_id' => $savedId,
            'new_data' => $data,
        ));

        return array('id' => $savedId, 'serial_no' => $serialNo);
    }

    public function toggleSerial(array $context, array $payload): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 1);
        $userId = $this->ctxInt($context, 'user_id', 0);
        $id = (int) ($payload['id'] ?? 0);
        $status = strtolower(trim((string) ($payload['current_status'] ?? $payload['status'] ?? '')));

        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid serial id.');
        }
        if (!in_array($status, $this->serialEditableStatuses(), true)) {
            throw new InvalidArgumentException('Invalid serial status.');
        }

        $exists = $this->fetchOne(
            "SELECT id, current_status FROM " . $this->tableName('serials') . " WHERE brand_id = ? AND id = ? LIMIT 1",
            array($brandId, $id)
        );
        if (empty($exists)) {
            throw new InvalidArgumentException('Serial number was not found.');
        }
        if (strpos((string) ($exists['current_status'] ?? ''), 'receiving_pending_') === 0) {
            throw new InvalidArgumentException('This serial is controlled by an open inbound receiving workflow and cannot be changed manually.');
        }

        $this->updateRows($this->tableName('serials'), array('current_status' => $status, 'updated_at' => $this->now()), array('id' => $id, 'brand_id' => $brandId));

        $this->addInventoryAuditLog(array(
            'brand_id' => $brandId,
            'branch_id' => \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? ''),
            'user_id' => $userId,
            'action_key' => 'inventory.tracking.serial.status',
            'record_table' => $this->tableName('serials'),
            'record_id' => $id,
            'new_data' => array('current_status' => $status),
        ));

        return array('id' => $id, 'current_status' => $status);
    }

    public function saveBatch(array $context, array $payload): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 1);
        $userId = $this->ctxInt($context, 'user_id', 0);
        $id = (int) ($payload['id'] ?? 0);
        $itemId = (int) ($payload['item_id'] ?? 0);
        $batchNo = strtoupper(trim((string) ($payload['batch_no'] ?? '')));

        if ($itemId <= 0) {
            throw new InvalidArgumentException('Please select an item.');
        }

        if ($batchNo === '') {
            throw new InvalidArgumentException('Please enter batch number.');
        }

        $item = $this->fetchOne(
            "SELECT id FROM " . $this->tableName('items') . " WHERE brand_id = ? AND id = ? AND status <> 'archived'",
            array($brandId, $itemId)
        );
        if (empty($item)) {
            throw new InvalidArgumentException('Selected item was not found.');
        }

        $duplicate = $this->fetchOne(
            "SELECT id FROM " . $this->tableName('batches') . " WHERE brand_id = ? AND item_id = ? AND batch_no = ? AND id <> ? LIMIT 1",
            array($brandId, $itemId, $batchNo, $id)
        );
        if (!empty($duplicate)) {
            throw new InvalidArgumentException('Batch number already exists for this item.');
        }

        $status = strtolower(trim((string) ($payload['status'] ?? 'active')));
        $allowed = array('active', 'expired', 'blocked', 'consumed', 'archived');
        if (!in_array($status, $allowed, true)) {
            $status = 'active';
        }

        $data = array(
            'brand_id' => $brandId,
            'item_id' => $itemId,
            'batch_no' => $batchNo,
            'manufacturing_date' => $this->nullIfEmpty($payload['manufacturing_date'] ?? null),
            'expiry_date' => $this->nullIfEmpty($payload['expiry_date'] ?? null),
            'warranty_months' => isset($payload['warranty_months']) && $payload['warranty_months'] !== '' ? (int) $payload['warranty_months'] : null,
            'supplier_reference' => $this->nullIfEmpty($payload['supplier_reference'] ?? null),
            'production_reference' => $this->nullIfEmpty($payload['production_reference'] ?? null),
            'status' => $status,
            'updated_at' => $this->now(),
        );

        if ($id > 0) {
            $exists = $this->fetchOne(
                "SELECT * FROM " . $this->tableName('batches') . " WHERE brand_id = ? AND id = ? LIMIT 1",
                array($brandId, $id)
            );
            if (empty($exists)) {
                throw new InvalidArgumentException('Batch was not found.');
            }

            $this->updateRows($this->tableName('batches'), $data, array('id' => $id, 'brand_id' => $brandId));
            $savedId = $id;
            $action = 'inventory.tracking.batch.update';
        } else {
            $data['created_by_user_id'] = $userId > 0 ? $userId : null;
            $data['created_at'] = $this->now();
            $savedId = $this->insertRow($this->tableName('batches'), $data);
            $action = 'inventory.tracking.batch.create';
        }

        $this->addInventoryAuditLog(array(
            'brand_id' => $brandId,
            'branch_id' => \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? ''),
            'user_id' => $userId,
            'action_key' => $action,
            'record_table' => $this->tableName('batches'),
            'record_id' => $savedId,
            'new_data' => $data,
        ));

        return array(
            'id' => $savedId,
            'batch_no' => $batchNo,
        );
    }

    public function toggleBatch(array $context, array $payload): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 1);
        $userId = $this->ctxInt($context, 'user_id', 0);
        $id = (int) ($payload['id'] ?? 0);
        $status = strtolower(trim((string) ($payload['status'] ?? '')));
        $allowed = array('active', 'expired', 'blocked', 'consumed', 'archived');

        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid batch id.');
        }
        if (!in_array($status, $allowed, true)) {
            throw new InvalidArgumentException('Invalid batch status.');
        }

        $exists = $this->fetchOne(
            "SELECT id FROM " . $this->tableName('batches') . " WHERE brand_id = ? AND id = ? LIMIT 1",
            array($brandId, $id)
        );
        if (empty($exists)) {
            throw new InvalidArgumentException('Batch was not found.');
        }

        $this->updateRows($this->tableName('batches'), array('status' => $status, 'updated_at' => $this->now()), array('id' => $id, 'brand_id' => $brandId));

        $this->addInventoryAuditLog(array(
            'brand_id' => $brandId,
            'branch_id' => \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? ''),
            'user_id' => $userId,
            'action_key' => 'inventory.tracking.batch.status',
            'record_table' => $this->tableName('batches'),
            'record_id' => $id,
            'new_data' => array('status' => $status),
        ));

        return array('id' => $id, 'status' => $status);
    }

    protected function barcodeBranchFilterSql(string $alias, $branchId): string
    {
        if ((\App\Services\ERP\FactorBranchId::normalize($branchId) === '')) {
            return '';
        }

        return "(" . $alias . ".tag_type IN ('item','warehouse','location') OR EXISTS (SELECT 1 FROM " . $this->tableName('stock_balances') . " sbx WHERE sbx.brand_id = " . $alias . ".brand_id AND sbx.status = 'active' AND sbx.branch_id = ? AND ((" . $alias . ".batch_id IS NOT NULL AND sbx.batch_id = " . $alias . ".batch_id) OR (" . $alias . ".serial_id IS NOT NULL AND sbx.serial_id = " . $alias . ".serial_id) OR (" . $alias . ".warehouse_id IS NOT NULL AND sbx.warehouse_id = " . $alias . ".warehouse_id) OR (" . $alias . ".location_id IS NOT NULL AND sbx.location_id = " . $alias . ".location_id))))";
    }

    protected function barcodeTagTypes(): array
    {
        return array('item', 'batch', 'serial', 'location', 'warehouse');
    }

    protected function barcodeStatuses(): array
    {
        return array('active', 'inactive', 'archived');
    }

    protected function defaultBarcodeTemplate(string $tagType): string
    {
        $map = array(
            'item' => 'default_item_label',
            'batch' => 'batch_label',
            'serial' => 'serial_label',
            'location' => 'location_label',
            'warehouse' => 'warehouse_label',
        );

        return $map[$tagType] ?? 'default_item_label';
    }

    public function getBarcodeSummary(array $context, array $filters = array()): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 1);
        $branchId = $this->stockBranchId($context, $filters);

        $where = array('bt.brand_id = ?', "bt.status <> 'archived'");
        $params = array($brandId);

        $branchSql = $this->barcodeBranchFilterSql('bt', $branchId);
        if ($branchSql !== '') {
            $where[] = $branchSql;
            $params[] = $branchId;
        }

        $row = $this->fetchOne(
            "SELECT
                COUNT(*) AS total_labels,
                SUM(CASE WHEN bt.status = 'active' THEN 1 ELSE 0 END) AS active_labels,
                SUM(CASE WHEN bt.status = 'inactive' THEN 1 ELSE 0 END) AS inactive_labels,
                SUM(CASE WHEN bt.tag_type = 'item' THEN 1 ELSE 0 END) AS item_labels,
                SUM(CASE WHEN bt.tag_type = 'batch' THEN 1 ELSE 0 END) AS batch_labels,
                SUM(CASE WHEN bt.tag_type = 'serial' THEN 1 ELSE 0 END) AS serial_labels,
                SUM(CASE WHEN bt.tag_type IN ('location','warehouse') THEN 1 ELSE 0 END) AS place_labels,
                COALESCE(SUM(bt.print_count), 0) AS total_prints,
                SUM(CASE WHEN bt.print_count > 0 THEN 1 ELSE 0 END) AS printed_labels
             FROM " . $this->tableName('barcodes') . " bt
             WHERE " . implode(' AND ', $where),
            $params
        );

        $total = (int) ($row['total_labels'] ?? 0);
        $printed = (int) ($row['printed_labels'] ?? 0);

        return array(
            'total_labels' => $total,
            'active_labels' => (int) ($row['active_labels'] ?? 0),
            'inactive_labels' => (int) ($row['inactive_labels'] ?? 0),
            'item_labels' => (int) ($row['item_labels'] ?? 0),
            'batch_labels' => (int) ($row['batch_labels'] ?? 0),
            'serial_labels' => (int) ($row['serial_labels'] ?? 0),
            'place_labels' => (int) ($row['place_labels'] ?? 0),
            'total_prints' => (int) ($row['total_prints'] ?? 0),
            'printed_labels' => $printed,
            'pending_print' => max(0, $total - $printed),
            'scope_branch_id' => $branchId,
            'scope_label' => $this->branchLabel($branchId, \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '')),
        );
    }

    public function getBarcodeLabels(array $context, array $filters = array()): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 1);
        $branchId = $this->stockBranchId($context, $filters);
        $where = array('bt.brand_id = ?');
        $params = array($brandId);

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '' && $status !== 'all') {
            $where[] = 'bt.status = ?';
            $params[] = $status;
        } else {
            $where[] = "bt.status <> 'archived'";
        }

        $type = trim((string) ($filters['type'] ?? ''));
        if ($type !== '' && $type !== 'all' && in_array($type, $this->barcodeTagTypes(), true)) {
            $where[] = 'bt.tag_type = ?';
            $params[] = $type;
        }

        $itemId = (int) ($filters['item_id'] ?? 0);
        if ($itemId > 0) {
            $where[] = 'bt.item_id = ?';
            $params[] = $itemId;
        }

        $batchId = (int) ($filters['batch_id'] ?? 0);
        if ($batchId > 0) {
            $where[] = 'bt.batch_id = ?';
            $params[] = $batchId;
        }

        $warehouseId = (int) ($filters['warehouse_id'] ?? 0);
        if ($warehouseId > 0) {
            $where[] = 'bt.warehouse_id = ?';
            $params[] = $warehouseId;
        }

        $branchSql = $this->barcodeBranchFilterSql('bt', $branchId);
        if ($branchSql !== '') {
            $where[] = $branchSql;
            $params[] = $branchId;
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(bt.barcode_value LIKE ? OR bt.label_template LIKE ? OR COALESCE(i.item_name, "") LIKE ? OR COALESCE(i.item_code, "") LIKE ? OR COALESCE(i.sku, "") LIKE ? OR COALESCE(b.batch_no, "") LIKE ? OR COALESCE(s.serial_no, "") LIKE ? OR COALESCE(w.warehouse_name, "") LIKE ? OR COALESCE(l.location_name, "") LIKE ?)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $branchIdsSql = "(SELECT GROUP_CONCAT(DISTINCT sbb.branch_id ORDER BY sbb.branch_id SEPARATOR ',') FROM " . $this->tableName('stock_balances') . " sbb WHERE sbb.brand_id = bt.brand_id AND sbb.status = 'active' AND ((bt.batch_id IS NOT NULL AND sbb.batch_id = bt.batch_id) OR (bt.serial_id IS NOT NULL AND sbb.serial_id = bt.serial_id) OR (bt.warehouse_id IS NOT NULL AND sbb.warehouse_id = bt.warehouse_id) OR (bt.location_id IS NOT NULL AND sbb.location_id = bt.location_id)))";

        $sql = "SELECT
                bt.id, bt.brand_id, bt.barcode_value, bt.tag_type, bt.item_id, bt.batch_id, bt.serial_id, bt.warehouse_id, bt.location_id,
                bt.label_template, bt.print_count, bt.status, bt.created_by_user_id, bt.created_at, bt.updated_at,
                COALESCE(i.item_code, '') AS item_code,
                COALESCE(i.sku, '') AS sku,
                COALESCE(i.item_name, '') AS item_name,
                COALESCE(b.batch_no, '') AS batch_no,
                COALESCE(s.serial_no, '') AS serial_no,
                COALESCE(s.current_status, '') AS serial_status,
                COALESCE(w.warehouse_code, '') AS warehouse_code,
                COALESCE(w.warehouse_name, '') AS warehouse_name,
                COALESCE(l.location_code, '') AS location_code,
                COALESCE(l.location_name, '') AS location_name,
                COALESCE($branchIdsSql, '') AS branch_ids
             FROM " . $this->tableName('barcodes') . " bt
             LEFT JOIN " . $this->tableName('items') . " i ON i.id = bt.item_id AND i.brand_id = bt.brand_id
             LEFT JOIN " . $this->tableName('batches') . " b ON b.id = bt.batch_id AND b.brand_id = bt.brand_id
             LEFT JOIN " . $this->tableName('serials') . " s ON s.id = bt.serial_id AND s.brand_id = bt.brand_id
             LEFT JOIN " . $this->tableName('warehouses') . " w ON w.id = bt.warehouse_id AND w.brand_id = bt.brand_id
             LEFT JOIN " . $this->tableName('locations') . " l ON l.id = bt.location_id AND l.brand_id = bt.brand_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY bt.id DESC
             LIMIT 300";

        $rows = $this->fetchAll($sql, $params);
        foreach ($rows as &$row) {
            $row['target_label'] = $this->barcodeTargetLabel($row);
            $row['target_code'] = $this->barcodeTargetCode($row);
            $row['branch_scope_label'] = $this->branchScopeLabel($row['branch_ids'] ?? '');
        }
        unset($row);

        return $rows;
    }

    protected function barcodeTargetLabel(array $row): string
    {
        $type = (string) ($row['tag_type'] ?? 'item');
        if ($type === 'batch') {
            return (string) ($row['batch_no'] ?: ('Batch #' . ($row['batch_id'] ?? '')));
        }
        if ($type === 'serial') {
            return (string) ($row['serial_no'] ?: ('Serial #' . ($row['serial_id'] ?? '')));
        }
        if ($type === 'warehouse') {
            return (string) ($row['warehouse_name'] ?: ('Warehouse #' . ($row['warehouse_id'] ?? '')));
        }
        if ($type === 'location') {
            return (string) ($row['location_name'] ?: ('Location #' . ($row['location_id'] ?? '')));
        }
        return (string) ($row['item_name'] ?: ('Item #' . ($row['item_id'] ?? '')));
    }

    protected function barcodeTargetCode(array $row): string
    {
        $type = (string) ($row['tag_type'] ?? 'item');
        if ($type === 'batch') {
            return (string) ($row['batch_no'] ?? '');
        }
        if ($type === 'serial') {
            return (string) ($row['serial_no'] ?? '');
        }
        if ($type === 'warehouse') {
            return (string) ($row['warehouse_code'] ?? '');
        }
        if ($type === 'location') {
            return (string) ($row['location_code'] ?? '');
        }
        return (string) (($row['item_code'] ?? '') ?: ($row['sku'] ?? ''));
    }

    public function saveBarcodeLabel(array $context, array $payload): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 1);
        $userId = $this->ctxInt($context, 'user_id', 0);
        $id = (int) ($payload['id'] ?? 0);
        $tagType = strtolower(trim((string) ($payload['tag_type'] ?? 'item')));
        $status = strtolower(trim((string) ($payload['status'] ?? 'active')));

        if (!in_array($tagType, $this->barcodeTagTypes(), true)) {
            throw new InvalidArgumentException('Invalid barcode tag type.');
        }
        if (!in_array($status, $this->barcodeStatuses(), true)) {
            throw new InvalidArgumentException('Invalid barcode status.');
        }

        $itemId = (int) ($payload['item_id'] ?? 0);
        $batchId = (int) ($payload['batch_id'] ?? 0);
        $serialId = (int) ($payload['serial_id'] ?? 0);
        $warehouseId = (int) ($payload['warehouse_id'] ?? 0);
        $locationId = (int) ($payload['location_id'] ?? 0);

        if ($tagType === 'item' && $itemId <= 0) {
            throw new InvalidArgumentException('Please select an item for item barcode.');
        }
        if ($tagType === 'batch' && $batchId <= 0) {
            throw new InvalidArgumentException('Please select a batch for batch barcode.');
        }
        if ($tagType === 'serial' && $serialId <= 0) {
            throw new InvalidArgumentException('Please select a serial for serial barcode.');
        }
        if ($tagType === 'warehouse' && $warehouseId <= 0) {
            throw new InvalidArgumentException('Please select a warehouse for warehouse barcode.');
        }
        if ($tagType === 'location' && $locationId <= 0) {
            throw new InvalidArgumentException('Please select a location for location barcode.');
        }

        if ($itemId > 0 && empty($this->fetchOne("SELECT id FROM " . $this->tableName('items') . " WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $itemId)))) {
            throw new InvalidArgumentException('Selected item was not found.');
        }
        if ($batchId > 0) {
            $batch = $this->fetchOne("SELECT id, item_id FROM " . $this->tableName('batches') . " WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $batchId));
            if (empty($batch)) {
                throw new InvalidArgumentException('Selected batch was not found.');
            }
            if ($itemId <= 0) {
                $itemId = (int) ($batch['item_id'] ?? 0);
            }
        }
        if ($serialId > 0) {
            $serial = $this->fetchOne("SELECT id, item_id, batch_id, warehouse_id, location_id FROM " . $this->tableName('serials') . " WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $serialId));
            if (empty($serial)) {
                throw new InvalidArgumentException('Selected serial was not found.');
            }
            if ($itemId <= 0) {
                $itemId = (int) ($serial['item_id'] ?? 0);
            }
            if ($batchId <= 0) {
                $batchId = (int) ($serial['batch_id'] ?? 0);
            }
            if ($warehouseId <= 0) {
                $warehouseId = (int) ($serial['warehouse_id'] ?? 0);
            }
            if ($locationId <= 0) {
                $locationId = (int) ($serial['location_id'] ?? 0);
            }
        }
        if ($warehouseId > 0 && empty($this->fetchOne("SELECT id FROM " . $this->tableName('warehouses') . " WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $warehouseId)))) {
            throw new InvalidArgumentException('Selected warehouse was not found.');
        }
        if ($locationId > 0 && empty($this->fetchOne("SELECT id FROM " . $this->tableName('locations') . " WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $locationId)))) {
            throw new InvalidArgumentException('Selected location was not found.');
        }

        if ($tagType === 'item') {
            $batchId = 0; $serialId = 0; $warehouseId = 0; $locationId = 0;
        } elseif ($tagType === 'batch') {
            $serialId = 0;
        } elseif ($tagType === 'warehouse') {
            $itemId = 0; $batchId = 0; $serialId = 0; $locationId = 0;
        } elseif ($tagType === 'location') {
            $itemId = 0; $batchId = 0; $serialId = 0;
        }

        $barcodeValue = trim((string) ($payload['barcode_value'] ?? ''));
        if ($barcodeValue === '') {
            $barcodeValue = $this->generateBarcodeValue($brandId, $tagType, $itemId, $batchId, $serialId, $warehouseId, $locationId);
        }

        $exists = $this->fetchOne(
            "SELECT id FROM " . $this->tableName('barcodes') . " WHERE brand_id = ? AND barcode_value = ? AND id <> ? LIMIT 1",
            array($brandId, $barcodeValue, $id)
        );
        if (!empty($exists)) {
            throw new InvalidArgumentException('Barcode value already exists for this brand.');
        }

        $template = trim((string) ($payload['label_template'] ?? ''));
        if ($template === '') {
            $template = $this->defaultBarcodeTemplate($tagType);
        }

        $data = array(
            'brand_id' => $brandId,
            'barcode_value' => $barcodeValue,
            'tag_type' => $tagType,
            'item_id' => $itemId > 0 ? $itemId : null,
            'batch_id' => $batchId > 0 ? $batchId : null,
            'serial_id' => $serialId > 0 ? $serialId : null,
            'warehouse_id' => $warehouseId > 0 ? $warehouseId : null,
            'location_id' => $locationId > 0 ? $locationId : null,
            'label_template' => $template,
            'status' => $status,
            'updated_at' => $this->now(),
        );

        if ($id > 0) {
            $old = $this->fetchOne("SELECT id, print_count FROM " . $this->tableName('barcodes') . " WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $id));
            if (empty($old)) {
                throw new InvalidArgumentException('Barcode label was not found.');
            }
            $this->updateRows($this->tableName('barcodes'), $data, array('id' => $id, 'brand_id' => $brandId));
            $savedId = $id;
            $action = 'inventory.tracking.barcode.update';
        } else {
            $data['print_count'] = isset($payload['print_count']) && is_numeric($payload['print_count']) ? max(0, (int) $payload['print_count']) : 0;
            $data['created_by_user_id'] = $userId > 0 ? $userId : null;
            $data['created_at'] = $this->now();
            $savedId = $this->insertRow($this->tableName('barcodes'), $data);
            $action = 'inventory.tracking.barcode.create';
        }

        $this->addInventoryAuditLog(array(
            'brand_id' => $brandId,
            'branch_id' => \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? ''),
            'user_id' => $userId,
            'action_key' => $action,
            'record_table' => $this->tableName('barcodes'),
            'record_id' => $savedId,
            'new_data' => $data,
        ));

        $this->syncCanonicalIdentifier(
            $brandId,
            'barcode',
            $barcodeValue,
            $tagType,
            $itemId,
            $batchId,
            $serialId,
            $warehouseId,
            $locationId,
            'inventory_barcode_tags',
            $savedId,
            $status,
            $userId,
            $template
        );

        return array('id' => $savedId, 'barcode_value' => $barcodeValue);
    }

    protected function generateBarcodeValue(string $brandId, string $tagType, int $itemId = 0, int $batchId = 0, int $serialId = 0, int $warehouseId = 0, int $locationId = 0): string
    {
        if ($tagType === 'batch' && $batchId > 0) {
            $row = $this->fetchOne("SELECT batch_no FROM " . $this->tableName('batches') . " WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $batchId));
            $base = 'BAT-' . preg_replace('/[^A-Z0-9]+/i', '-', (string) ($row['batch_no'] ?? $batchId));
        } elseif ($tagType === 'serial' && $serialId > 0) {
            $row = $this->fetchOne("SELECT serial_no FROM " . $this->tableName('serials') . " WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $serialId));
            $base = 'SER-' . preg_replace('/[^A-Z0-9]+/i', '-', (string) ($row['serial_no'] ?? $serialId));
        } elseif ($tagType === 'warehouse' && $warehouseId > 0) {
            $row = $this->fetchOne("SELECT warehouse_code FROM " . $this->tableName('warehouses') . " WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $warehouseId));
            $base = 'WH-' . preg_replace('/[^A-Z0-9]+/i', '-', (string) ($row['warehouse_code'] ?? $warehouseId));
        } elseif ($tagType === 'location' && $locationId > 0) {
            $row = $this->fetchOne("SELECT location_code FROM " . $this->tableName('locations') . " WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $locationId));
            $base = 'LOC-' . preg_replace('/[^A-Z0-9]+/i', '-', (string) ($row['location_code'] ?? $locationId));
        } else {
            $row = $this->fetchOne("SELECT item_code, sku FROM " . $this->tableName('items') . " WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $itemId));
            $base = 'ITEM-' . preg_replace('/[^A-Z0-9]+/i', '-', (string) (($row['item_code'] ?? '') ?: ($row['sku'] ?? $itemId)));
        }

        $base = strtoupper(trim($base, '-'));
        if ($base === '') {
            $base = strtoupper($tagType) . '-' . date('ymdHis');
        }

        $candidate = $base;
        $i = 1;
        while (!empty($this->fetchOne("SELECT id FROM " . $this->tableName('barcodes') . " WHERE brand_id = ? AND barcode_value = ? LIMIT 1", array($brandId, $candidate)))) {
            $i++;
            $candidate = $base . '-' . $i;
            if ($i > 99) {
                $candidate = $base . '-' . date('His') . '-' . $i;
                break;
            }
        }

        return $candidate;
    }

    public function toggleBarcodeLabel(array $context, array $payload): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 1);
        $userId = $this->ctxInt($context, 'user_id', 0);
        $id = (int) ($payload['id'] ?? 0);
        $status = strtolower(trim((string) ($payload['status'] ?? '')));

        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid barcode id.');
        }
        if (!in_array($status, $this->barcodeStatuses(), true)) {
            throw new InvalidArgumentException('Invalid barcode status.');
        }

        $exists = $this->fetchOne("SELECT * FROM " . $this->tableName('barcodes') . " WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $id));
        if (empty($exists)) {
            throw new InvalidArgumentException('Barcode label was not found.');
        }

        $this->updateRows($this->tableName('barcodes'), array('status' => $status, 'updated_at' => $this->now()), array('id' => $id, 'brand_id' => $brandId));
        $this->addInventoryAuditLog(array(
            'brand_id' => $brandId,
            'branch_id' => \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? ''),
            'user_id' => $userId,
            'action_key' => 'inventory.tracking.barcode.status',
            'record_table' => $this->tableName('barcodes'),
            'record_id' => $id,
            'new_data' => array('status' => $status),
        ));

        $this->syncCanonicalIdentifier(
            $brandId,
            'barcode',
            (string) ($exists['barcode_value'] ?? ''),
            (string) ($exists['tag_type'] ?? 'item'),
            (int) ($exists['item_id'] ?? 0),
            (int) ($exists['batch_id'] ?? 0),
            (int) ($exists['serial_id'] ?? 0),
            (int) ($exists['warehouse_id'] ?? 0),
            (int) ($exists['location_id'] ?? 0),
            'inventory_barcode_tags',
            $id,
            $status,
            $userId,
            (string) ($exists['label_template'] ?? 'legacy_barcode_tag')
        );

        return array('id' => $id, 'status' => $status);
    }

    public function markBarcodePrinted(array $context, array $payload): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 1);
        $userId = $this->ctxInt($context, 'user_id', 0);
        $id = (int) ($payload['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid barcode id.');
        }

        $exists = $this->fetchOne("SELECT id, print_count FROM " . $this->tableName('barcodes') . " WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $id));
        if (empty($exists)) {
            throw new InvalidArgumentException('Barcode label was not found.');
        }

        $newCount = ((int) ($exists['print_count'] ?? 0)) + 1;
        $this->updateRows($this->tableName('barcodes'), array('print_count' => $newCount, 'updated_at' => $this->now()), array('id' => $id, 'brand_id' => $brandId));
        $this->addInventoryAuditLog(array(
            'brand_id' => $brandId,
            'branch_id' => \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? ''),
            'user_id' => $userId,
            'action_key' => 'inventory.tracking.barcode.print',
            'record_table' => $this->tableName('barcodes'),
            'record_id' => $id,
            'new_data' => array('print_count' => $newCount),
        ));

        return array('id' => $id, 'print_count' => $newCount);
    }

    protected function rfidTagTypes(): array
    {
        return array('item', 'batch', 'serial', 'location', 'warehouse');
    }

    protected function rfidStatuses(): array
    {
        return array('active', 'inactive', 'archived');
    }

    protected function rfidBranchFilterSql(string $alias, $branchId): string
    {
        if ((\App\Services\ERP\FactorBranchId::normalize($branchId) === '')) {
            return '';
        }

        $balances = $this->tableName('stock_balances');
        $a = $alias;

        return "EXISTS (SELECT 1 FROM {$balances} sbf
                 WHERE sbf.brand_id = {$a}.brand_id
                   AND sbf.branch_id = ?
                   AND sbf.status <> 'archived'
                   AND (
                        ({$a}.serial_id IS NOT NULL AND sbf.serial_id = {$a}.serial_id)
                        OR ({$a}.batch_id IS NOT NULL AND sbf.batch_id = {$a}.batch_id)
                        OR ({$a}.item_id IS NOT NULL AND sbf.item_id = {$a}.item_id)
                        OR ({$a}.warehouse_id IS NOT NULL AND sbf.warehouse_id = {$a}.warehouse_id)
                        OR ({$a}.location_id IS NOT NULL AND sbf.location_id = {$a}.location_id)
                   ))";
    }

    public function getRfidSummary(array $context, array $filters = array()): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 1);
        $branchId = $this->stockBranchId($context, $filters);

        $where = array('rt.brand_id = ?', "rt.status <> 'archived'");
        $params = array($brandId);

        $branchSql = $this->rfidBranchFilterSql('rt', $branchId);
        if ($branchSql !== '') {
            $where[] = $branchSql;
            $params[] = $branchId;
        }

        $row = $this->fetchOne(
            "SELECT
                COUNT(*) AS total_tags,
                SUM(CASE WHEN rt.status = 'active' THEN 1 ELSE 0 END) AS active_tags,
                SUM(CASE WHEN rt.status = 'inactive' THEN 1 ELSE 0 END) AS inactive_tags,
                SUM(CASE WHEN rt.tag_type = 'item' THEN 1 ELSE 0 END) AS item_tags,
                SUM(CASE WHEN rt.tag_type = 'batch' THEN 1 ELSE 0 END) AS batch_tags,
                SUM(CASE WHEN rt.tag_type = 'serial' THEN 1 ELSE 0 END) AS serial_tags,
                SUM(CASE WHEN rt.tag_type IN ('location','warehouse') THEN 1 ELSE 0 END) AS place_tags
             FROM " . $this->tableName('rfid_tags') . " rt
             WHERE " . implode(' AND ', $where),
            $params
        );

        return array(
            'total_tags' => (int) ($row['total_tags'] ?? 0),
            'active_tags' => (int) ($row['active_tags'] ?? 0),
            'inactive_tags' => (int) ($row['inactive_tags'] ?? 0),
            'item_tags' => (int) ($row['item_tags'] ?? 0),
            'batch_tags' => (int) ($row['batch_tags'] ?? 0),
            'serial_tags' => (int) ($row['serial_tags'] ?? 0),
            'place_tags' => (int) ($row['place_tags'] ?? 0),
            'scope_branch_id' => $branchId,
            'scope_label' => $this->branchLabel($branchId, \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '')),
        );
    }

    public function getRfidTags(array $context, array $filters = array()): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 1);
        $branchId = $this->stockBranchId($context, $filters);

        $where = array('rt.brand_id = ?');
        $params = array($brandId);

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '' && $status !== 'all') {
            $where[] = 'rt.status = ?';
            $params[] = $status;
        } else {
            $where[] = "rt.status <> 'archived'";
        }

        $type = trim((string) ($filters['type'] ?? ''));
        if ($type !== '' && $type !== 'all' && in_array($type, $this->rfidTagTypes(), true)) {
            $where[] = 'rt.tag_type = ?';
            $params[] = $type;
        }

        $itemId = (int) ($filters['item_id'] ?? 0);
        if ($itemId > 0) {
            $where[] = 'rt.item_id = ?';
            $params[] = $itemId;
        }

        $batchId = (int) ($filters['batch_id'] ?? 0);
        if ($batchId > 0) {
            $where[] = 'rt.batch_id = ?';
            $params[] = $batchId;
        }

        $warehouseId = (int) ($filters['warehouse_id'] ?? 0);
        if ($warehouseId > 0) {
            $where[] = 'rt.warehouse_id = ?';
            $params[] = $warehouseId;
        }

        $branchSql = $this->rfidBranchFilterSql('rt', $branchId);
        if ($branchSql !== '') {
            $where[] = $branchSql;
            $params[] = $branchId;
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(rt.rfid_value LIKE ? OR COALESCE(i.item_name, "") LIKE ? OR COALESCE(i.item_code, "") LIKE ? OR COALESCE(i.sku, "") LIKE ? OR COALESCE(b.batch_no, "") LIKE ? OR COALESCE(s.serial_no, "") LIKE ? OR COALESCE(w.warehouse_name, "") LIKE ? OR COALESCE(l.location_name, "") LIKE ?)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $branchIdsSql = "(SELECT GROUP_CONCAT(DISTINCT sbb.branch_id ORDER BY sbb.branch_id SEPARATOR ',') FROM " . $this->tableName('stock_balances') . " sbb WHERE sbb.brand_id = rt.brand_id AND sbb.status <> 'archived' AND ((rt.serial_id IS NOT NULL AND sbb.serial_id = rt.serial_id) OR (rt.batch_id IS NOT NULL AND sbb.batch_id = rt.batch_id) OR (rt.item_id IS NOT NULL AND sbb.item_id = rt.item_id) OR (rt.warehouse_id IS NOT NULL AND sbb.warehouse_id = rt.warehouse_id) OR (rt.location_id IS NOT NULL AND sbb.location_id = rt.location_id)))";

        $rows = $this->fetchAll(
            "SELECT
                rt.*,
                i.item_code,
                i.sku,
                i.item_name,
                b.batch_no,
                s.serial_no,
                s.current_status AS serial_status,
                w.warehouse_code,
                w.warehouse_name,
                l.location_code,
                l.location_name,
                {$branchIdsSql} AS branch_ids,
                (SELECT COALESCE(SUM(sb.quantity_on_hand), 0) FROM " . $this->tableName('stock_balances') . " sb WHERE sb.brand_id = rt.brand_id AND sb.status <> 'archived' AND ((rt.serial_id IS NOT NULL AND sb.serial_id = rt.serial_id) OR (rt.batch_id IS NOT NULL AND sb.batch_id = rt.batch_id) OR (rt.item_id IS NOT NULL AND sb.item_id = rt.item_id) OR (rt.warehouse_id IS NOT NULL AND sb.warehouse_id = rt.warehouse_id) OR (rt.location_id IS NOT NULL AND sb.location_id = rt.location_id))) AS linked_stock_qty
             FROM " . $this->tableName('rfid_tags') . " rt
             LEFT JOIN " . $this->tableName('items') . " i ON i.id = rt.item_id AND i.brand_id = rt.brand_id
             LEFT JOIN " . $this->tableName('batches') . " b ON b.id = rt.batch_id AND b.brand_id = rt.brand_id
             LEFT JOIN " . $this->tableName('serials') . " s ON s.id = rt.serial_id AND s.brand_id = rt.brand_id
             LEFT JOIN " . $this->tableName('warehouses') . " w ON w.id = rt.warehouse_id AND w.brand_id = rt.brand_id
             LEFT JOIN " . $this->tableName('locations') . " l ON l.id = rt.location_id AND l.brand_id = rt.brand_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY rt.updated_at DESC, rt.id DESC
             LIMIT 250",
            $params
        );

        foreach ($rows as &$row) {
            $row['branch_scope'] = $this->branchScopeLabel($row['branch_ids'] ?? '');
            $row['display_name'] = $this->rfidDisplayName($row);
        }
        unset($row);

        return $rows;
    }

    protected function rfidDisplayName(array $row): string
    {
        $type = (string) ($row['tag_type'] ?? 'item');
        if ($type === 'serial') {
            return (string) (($row['serial_no'] ?? '') ?: ($row['item_name'] ?? 'Serial asset'));
        }
        if ($type === 'batch') {
            return (string) (($row['batch_no'] ?? '') ?: ($row['item_name'] ?? 'Batch'));
        }
        if ($type === 'warehouse') {
            return (string) (($row['warehouse_name'] ?? '') ?: ($row['warehouse_code'] ?? 'Warehouse'));
        }
        if ($type === 'location') {
            return (string) (($row['location_name'] ?? '') ?: ($row['location_code'] ?? 'Location'));
        }
        return (string) (($row['item_name'] ?? '') ?: ($row['item_code'] ?? 'Item'));
    }

    public function saveRfidTag(array $context, array $payload): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 1);
        $userId = $this->ctxInt($context, 'user_id', 0);
        $id = (int) ($payload['id'] ?? 0);
        $tagType = strtolower(trim((string) ($payload['tag_type'] ?? 'item')));
        $status = strtolower(trim((string) ($payload['status'] ?? 'active')));
        $itemId = (int) ($payload['item_id'] ?? 0);
        $batchId = (int) ($payload['batch_id'] ?? 0);
        $serialId = (int) ($payload['serial_id'] ?? 0);
        $warehouseId = (int) ($payload['warehouse_id'] ?? 0);
        $locationId = (int) ($payload['location_id'] ?? 0);

        if (!in_array($tagType, $this->rfidTagTypes(), true)) {
            throw new InvalidArgumentException('Invalid RFID tag type.');
        }
        if (!in_array($status, $this->rfidStatuses(), true)) {
            throw new InvalidArgumentException('Invalid RFID status.');
        }

        if ($tagType === 'item' && $itemId <= 0) {
            throw new InvalidArgumentException('Please select an item for item RFID tags.');
        }
        if ($tagType === 'batch' && $batchId <= 0) {
            throw new InvalidArgumentException('Please select a batch for batch RFID tags.');
        }
        if ($tagType === 'serial' && $serialId <= 0) {
            throw new InvalidArgumentException('Please select a serial number for serial RFID tags.');
        }
        if ($tagType === 'warehouse' && $warehouseId <= 0) {
            throw new InvalidArgumentException('Please select a warehouse for warehouse RFID tags.');
        }
        if ($tagType === 'location' && $locationId <= 0) {
            throw new InvalidArgumentException('Please select a location for location RFID tags.');
        }

        if ($itemId > 0 && empty($this->fetchOne("SELECT id FROM " . $this->tableName('items') . " WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $itemId)))) {
            throw new InvalidArgumentException('Selected item was not found.');
        }
        if ($batchId > 0) {
            $batch = $this->fetchOne("SELECT id, item_id FROM " . $this->tableName('batches') . " WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $batchId));
            if (empty($batch)) {
                throw new InvalidArgumentException('Selected batch was not found.');
            }
            if ($itemId <= 0) {
                $itemId = (int) ($batch['item_id'] ?? 0);
            }
        }
        if ($serialId > 0) {
            $serial = $this->fetchOne("SELECT id, item_id, batch_id, warehouse_id, location_id FROM " . $this->tableName('serials') . " WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $serialId));
            if (empty($serial)) {
                throw new InvalidArgumentException('Selected serial was not found.');
            }
            if ($itemId <= 0) {
                $itemId = (int) ($serial['item_id'] ?? 0);
            }
            if ($batchId <= 0) {
                $batchId = (int) ($serial['batch_id'] ?? 0);
            }
            if ($warehouseId <= 0) {
                $warehouseId = (int) ($serial['warehouse_id'] ?? 0);
            }
            if ($locationId <= 0) {
                $locationId = (int) ($serial['location_id'] ?? 0);
            }
        }
        if ($warehouseId > 0 && empty($this->fetchOne("SELECT id FROM " . $this->tableName('warehouses') . " WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $warehouseId)))) {
            throw new InvalidArgumentException('Selected warehouse was not found.');
        }
        if ($locationId > 0 && empty($this->fetchOne("SELECT id FROM " . $this->tableName('locations') . " WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $locationId)))) {
            throw new InvalidArgumentException('Selected location was not found.');
        }

        if ($tagType === 'item') {
            $batchId = 0;
            $serialId = 0;
            $warehouseId = 0;
            $locationId = 0;
        } elseif ($tagType === 'batch') {
            $serialId = 0;
        } elseif ($tagType === 'warehouse') {
            $itemId = 0;
            $batchId = 0;
            $serialId = 0;
            $locationId = 0;
        } elseif ($tagType === 'location') {
            $itemId = 0;
            $batchId = 0;
            $serialId = 0;
        }

        $rfidValue = trim((string) ($payload['rfid_value'] ?? ''));
        if ($rfidValue === '') {
            $rfidValue = $this->generateRfidValue($brandId, $tagType, $itemId, $batchId, $serialId, $warehouseId, $locationId);
        }

        $exists = $this->fetchOne(
            "SELECT id FROM " . $this->tableName('rfid_tags') . " WHERE brand_id = ? AND rfid_value = ? AND id <> ? LIMIT 1",
            array($brandId, $rfidValue, $id)
        );
        if (!empty($exists)) {
            throw new InvalidArgumentException('RFID value already exists for this brand.');
        }

        $data = array(
            'brand_id' => $brandId,
            'rfid_value' => $rfidValue,
            'tag_type' => $tagType,
            'item_id' => $itemId > 0 ? $itemId : null,
            'batch_id' => $batchId > 0 ? $batchId : null,
            'serial_id' => $serialId > 0 ? $serialId : null,
            'warehouse_id' => $warehouseId > 0 ? $warehouseId : null,
            'location_id' => $locationId > 0 ? $locationId : null,
            'status' => $status,
            'updated_at' => $this->now(),
        );

        if ($id > 0) {
            $old = $this->fetchOne("SELECT id FROM " . $this->tableName('rfid_tags') . " WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $id));
            if (empty($old)) {
                throw new InvalidArgumentException('RFID tag was not found.');
            }
            $this->updateRows($this->tableName('rfid_tags'), $data, array('id' => $id, 'brand_id' => $brandId));
            $savedId = $id;
            $action = 'inventory.tracking.rfid.update';
        } else {
            $data['created_by_user_id'] = $userId > 0 ? $userId : null;
            $data['created_at'] = $this->now();
            $savedId = $this->insertRow($this->tableName('rfid_tags'), $data);
            $action = 'inventory.tracking.rfid.create';
        }

        $this->addInventoryAuditLog(array(
            'brand_id' => $brandId,
            'branch_id' => \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? ''),
            'user_id' => $userId,
            'action_key' => $action,
            'record_table' => $this->tableName('rfid_tags'),
            'record_id' => $savedId,
            'new_data' => $data,
        ));

        $this->syncCanonicalIdentifier(
            $brandId,
            'rfid_epc',
            $rfidValue,
            $tagType,
            $itemId,
            $batchId,
            $serialId,
            $warehouseId,
            $locationId,
            'inventory_rfid_tags',
            $savedId,
            $status,
            $userId,
            'legacy_rfid_tag'
        );

        return array('id' => $savedId, 'rfid_value' => $rfidValue);
    }

    protected function generateRfidValue(string $brandId, string $tagType, int $itemId = 0, int $batchId = 0, int $serialId = 0, int $warehouseId = 0, int $locationId = 0): string
    {
        if ($tagType === 'batch' && $batchId > 0) {
            $row = $this->fetchOne("SELECT batch_no FROM " . $this->tableName('batches') . " WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $batchId));
            $base = 'RFID-BAT-' . preg_replace('/[^A-Z0-9]+/i', '-', (string) ($row['batch_no'] ?? $batchId));
        } elseif ($tagType === 'serial' && $serialId > 0) {
            $row = $this->fetchOne("SELECT serial_no FROM " . $this->tableName('serials') . " WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $serialId));
            $base = 'RFID-SER-' . preg_replace('/[^A-Z0-9]+/i', '-', (string) ($row['serial_no'] ?? $serialId));
        } elseif ($tagType === 'warehouse' && $warehouseId > 0) {
            $row = $this->fetchOne("SELECT warehouse_code FROM " . $this->tableName('warehouses') . " WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $warehouseId));
            $base = 'RFID-WH-' . preg_replace('/[^A-Z0-9]+/i', '-', (string) ($row['warehouse_code'] ?? $warehouseId));
        } elseif ($tagType === 'location' && $locationId > 0) {
            $row = $this->fetchOne("SELECT location_code FROM " . $this->tableName('locations') . " WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $locationId));
            $base = 'RFID-LOC-' . preg_replace('/[^A-Z0-9]+/i', '-', (string) ($row['location_code'] ?? $locationId));
        } else {
            $row = $this->fetchOne("SELECT item_code, sku FROM " . $this->tableName('items') . " WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $itemId));
            $base = 'RFID-ITEM-' . preg_replace('/[^A-Z0-9]+/i', '-', (string) (($row['item_code'] ?? '') ?: ($row['sku'] ?? $itemId)));
        }

        $base = strtoupper(trim($base, '-'));
        if ($base === '') {
            $base = 'RFID-' . strtoupper($tagType) . '-' . date('ymdHis');
        }

        $candidate = $base;
        $i = 1;
        while (!empty($this->fetchOne("SELECT id FROM " . $this->tableName('rfid_tags') . " WHERE brand_id = ? AND rfid_value = ? LIMIT 1", array($brandId, $candidate)))) {
            $i++;
            $candidate = $base . '-' . $i;
            if ($i > 99) {
                $candidate = $base . '-' . date('His') . '-' . $i;
                break;
            }
        }

        return $candidate;
    }

    public function toggleRfidTag(array $context, array $payload): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 1);
        $userId = $this->ctxInt($context, 'user_id', 0);
        $id = (int) ($payload['id'] ?? 0);
        $status = strtolower(trim((string) ($payload['status'] ?? '')));

        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid RFID id.');
        }
        if (!in_array($status, $this->rfidStatuses(), true)) {
            throw new InvalidArgumentException('Invalid RFID status.');
        }

        $exists = $this->fetchOne("SELECT * FROM " . $this->tableName('rfid_tags') . " WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $id));
        if (empty($exists)) {
            throw new InvalidArgumentException('RFID tag was not found.');
        }

        $this->updateRows($this->tableName('rfid_tags'), array('status' => $status, 'updated_at' => $this->now()), array('id' => $id, 'brand_id' => $brandId));
        $this->addInventoryAuditLog(array(
            'brand_id' => $brandId,
            'branch_id' => \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? ''),
            'user_id' => $userId,
            'action_key' => 'inventory.tracking.rfid.status',
            'record_table' => $this->tableName('rfid_tags'),
            'record_id' => $id,
            'new_data' => array('status' => $status),
        ));

        $this->syncCanonicalIdentifier(
            $brandId,
            'rfid_epc',
            (string) ($exists['rfid_value'] ?? ''),
            (string) ($exists['tag_type'] ?? 'item'),
            (int) ($exists['item_id'] ?? 0),
            (int) ($exists['batch_id'] ?? 0),
            (int) ($exists['serial_id'] ?? 0),
            (int) ($exists['warehouse_id'] ?? 0),
            (int) ($exists['location_id'] ?? 0),
            'inventory_rfid_tags',
            $id,
            $status,
            $userId,
            'legacy_rfid_tag'
        );

        return array('id' => $id, 'status' => $status);
    }



    /**
     * Keep the canonical identifier registry synchronized while the legacy
     * Barcode Labels and RFID Tags pages remain available.
     */
    protected function syncCanonicalIdentifier(
        string $brandId,
        string $kind,
        string $value,
        string $entityType,
        int $itemId,
        int $batchId,
        int $serialId,
        int $warehouseId,
        int $locationId,
        string $sourceTable,
        int $sourceId,
        string $legacyStatus,
        int $userId,
        string $encodingFormat = ''
    ): void {
        if (!$this->canonicalIdentifierSchemaAvailable() || trim($value) === '' || $sourceId <= 0) {
            return;
        }

        $entityIds = array(
            'item' => $itemId,
            'batch' => $batchId,
            'serial' => $serialId,
            'warehouse' => $warehouseId,
            'location' => $locationId,
        );
        $entityId = (int) ($entityIds[$entityType] ?? 0);
        if ($entityId <= 0) {
            return;
        }

        $normalized = strtoupper((string) preg_replace('/\s+/', '', trim($value)));
        $statusMap = array('active' => 'active', 'inactive' => 'inactive', 'archived' => 'retired');
        $status = $statusMap[$legacyStatus] ?? 'inactive';
        $references = array(
            'item_id' => $itemId > 0 ? $itemId : null,
            'batch_id' => $batchId > 0 ? $batchId : null,
            'serial_id' => $serialId > 0 ? $serialId : null,
            'warehouse_id' => $warehouseId > 0 ? $warehouseId : null,
            'location_id' => $locationId > 0 ? $locationId : null,
            'handling_unit_id' => null,
        );

        try {
            $existing = $this->fetchOne(
                'SELECT * FROM inventory_identifiers WHERE brand_id = ? AND identifier_kind = ? AND normalized_value = ? LIMIT 1',
                array($brandId, $kind, $normalized)
            );
            if (!empty($existing)
                && ((string) ($existing['entity_type'] ?? '') !== $entityType || (int) ($existing['entity_id'] ?? 0) !== $entityId)) {
                log_message('error', 'Canonical inventory identifier conflict for ' . $kind . ':' . $normalized);
                return;
            }

            $data = array_merge(array(
                'brand_id' => $brandId,
                'identifier_kind' => $kind,
                'identifier_value' => trim($value),
                'normalized_value' => $normalized,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'is_primary' => !empty($existing['is_primary']) ? 1 : 0,
                'encoding_format' => trim($encodingFormat) !== '' ? trim($encodingFormat) : null,
                'assignment_source' => 'legacy_sync',
                'source_reference_table' => $sourceTable,
                'source_reference_id' => $sourceId,
                'status' => $status,
                'updated_by_user_id' => $userId > 0 ? $userId : null,
                'updated_at' => $this->now(),
            ), $references);

            if (!empty($existing)) {
                $identifierId = (int) $existing['id'];
                $this->updateRows('inventory_identifiers', $data, array('brand_id' => $brandId, 'id' => $identifierId));
            } else {
                $data['assigned_by_user_id'] = $userId > 0 ? $userId : null;
                $data['assigned_at'] = $this->now();
                $identifierId = $this->insertRow('inventory_identifiers', $data);
            }

            if ($identifierId > 0) {
                $this->insertRow('inventory_identifier_events', array(
                    'brand_id' => $brandId,
                    'identifier_id' => $identifierId,
                    'event_type' => 'legacy_synced',
                    'new_entity_type' => $entityType,
                    'new_entity_id' => $entityId,
                    'reference_type' => $sourceTable,
                    'reference_id' => $sourceId,
                    'metadata_json' => json_encode(array('status' => $status)),
                    'performed_by_user_id' => $userId > 0 ? $userId : null,
                    'performed_at' => $this->now(),
                ));
            }
        } catch (\Throwable $e) {
            log_message('error', 'Unable to sync canonical inventory identifier: ' . $e->getMessage());
        }
    }

    protected function canonicalIdentifierSchemaAvailable(): bool
    {
        if ($this->canonicalIdentifierSchemaAvailable !== null) {
            return (bool) $this->canonicalIdentifierSchemaAvailable;
        }
        $rows = $this->fetchAll(
            "SELECT table_name FROM information_schema.tables
             WHERE table_schema = DATABASE()
               AND table_name IN ('inventory_identifiers','inventory_identifier_events')"
        );
        $this->canonicalIdentifierSchemaAvailable = count($rows) === 2;
        return (bool) $this->canonicalIdentifierSchemaAvailable;
    }

    public function getScanLookupSummary(array $context, array $filters = array()): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 1);
        $branchId = $this->stockBranchId($context, $filters);

        $barcodeWhere = array('bt.brand_id = ?', "bt.status <> 'archived'");
        $barcodeParams = array($brandId);
        $barcodeBranch = $this->barcodeBranchFilterSql('bt', $branchId);
        if ($barcodeBranch !== '') {
            $barcodeWhere[] = $barcodeBranch;
            $barcodeParams[] = $branchId;
        }
        $barcode = $this->fetchOne("SELECT COUNT(*) AS c FROM " . $this->tableName('barcodes') . " bt WHERE " . implode(' AND ', $barcodeWhere), $barcodeParams);

        $rfidWhere = array('rt.brand_id = ?', "rt.status <> 'archived'");
        $rfidParams = array($brandId);
        $rfidBranch = $this->rfidBranchFilterSql('rt', $branchId);
        if ($rfidBranch !== '') {
            $rfidWhere[] = $rfidBranch;
            $rfidParams[] = $branchId;
        }
        $rfid = $this->fetchOne("SELECT COUNT(*) AS c FROM " . $this->tableName('rfid_tags') . " rt WHERE " . implode(' AND ', $rfidWhere), $rfidParams);

        $serialWhere = array('s.brand_id = ?', "s.current_status <> 'archived'");
        $serialParams = array($brandId);
        if ((\App\Services\ERP\FactorBranchId::normalize($branchId) !== '')) {
            $serialWhere[] = "EXISTS (SELECT 1 FROM " . $this->tableName('stock_balances') . " sb WHERE sb.brand_id = s.brand_id AND sb.status <> 'archived' AND sb.branch_id = ? AND sb.serial_id = s.id)";
            $serialParams[] = $branchId;
        }
        $serial = $this->fetchOne("SELECT COUNT(*) AS c FROM " . $this->tableName('serials') . " s WHERE " . implode(' AND ', $serialWhere), $serialParams);

        $batchWhere = array('b.brand_id = ?', "b.status <> 'archived'");
        $batchParams = array($brandId);
        if ((\App\Services\ERP\FactorBranchId::normalize($branchId) !== '')) {
            $batchWhere[] = "EXISTS (SELECT 1 FROM " . $this->tableName('stock_balances') . " sb WHERE sb.brand_id = b.brand_id AND sb.status <> 'archived' AND sb.branch_id = ? AND sb.batch_id = b.id)";
            $batchParams[] = $branchId;
        }
        $batch = $this->fetchOne("SELECT COUNT(*) AS c FROM " . $this->tableName('batches') . " b WHERE " . implode(' AND ', $batchWhere), $batchParams);

        $item = $this->fetchOne("SELECT COUNT(*) AS c FROM " . $this->tableName('items') . " WHERE brand_id = ? AND status <> 'archived'", array($brandId));

        $total = (int) ($barcode['c'] ?? 0) + (int) ($rfid['c'] ?? 0) + (int) ($serial['c'] ?? 0) + (int) ($batch['c'] ?? 0) + (int) ($item['c'] ?? 0);

        return array(
            'total_searchable' => $total,
            'barcode_count' => (int) ($barcode['c'] ?? 0),
            'rfid_count' => (int) ($rfid['c'] ?? 0),
            'serial_count' => (int) ($serial['c'] ?? 0),
            'batch_count' => (int) ($batch['c'] ?? 0),
            'item_count' => (int) ($item['c'] ?? 0),
            'scope_branch_id' => $branchId,
            'scope_label' => $this->branchLabel($branchId, \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '')),
        );
    }

    public function getScanLookupRecent(array $context, array $filters = array()): array
    {
        $brandId = $this->ctxInt($context, 'brand_id', 1);
        $branchId = $this->stockBranchId($context, $filters);
        $search = trim((string) ($filters['search'] ?? ''));
        $type = strtolower(trim((string) ($filters['type'] ?? 'all')));
        $rows = array();

        if ($type === '' || $type === 'all' || $type === 'barcode') {
            $where = array('bt.brand_id = ?', "bt.status <> 'archived'");
            $params = array($brandId);
            $branchSql = $this->barcodeBranchFilterSql('bt', $branchId);
            if ($branchSql !== '') {
                $where[] = $branchSql;
                $params[] = $branchId;
            }
            if ($search !== '') {
                $like = '%' . $search . '%';
                $where[] = '(bt.barcode_value LIKE ? OR COALESCE(i.item_name, "") LIKE ? OR COALESCE(i.item_code, "") LIKE ? OR COALESCE(b.batch_no, "") LIKE ? OR COALESCE(s.serial_no, "") LIKE ?)';
                array_push($params, $like, $like, $like, $like, $like);
            }
            $found = $this->fetchAll("SELECT bt.id, bt.barcode_value AS code, bt.tag_type, bt.status, bt.updated_at, bt.created_at, i.item_name, i.item_code, i.sku, b.batch_no, s.serial_no, w.warehouse_name, l.location_name FROM " . $this->tableName('barcodes') . " bt LEFT JOIN " . $this->tableName('items') . " i ON i.id = bt.item_id AND i.brand_id = bt.brand_id LEFT JOIN " . $this->tableName('batches') . " b ON b.id = bt.batch_id AND b.brand_id = bt.brand_id LEFT JOIN " . $this->tableName('serials') . " s ON s.id = bt.serial_id AND s.brand_id = bt.brand_id LEFT JOIN " . $this->tableName('warehouses') . " w ON w.id = bt.warehouse_id AND w.brand_id = bt.brand_id LEFT JOIN " . $this->tableName('locations') . " l ON l.id = bt.location_id AND l.brand_id = bt.brand_id WHERE " . implode(' AND ', $where) . " ORDER BY COALESCE(bt.updated_at, bt.created_at) DESC, bt.id DESC LIMIT 10", $params);
            foreach ($found as $row) {
                $rows[] = $this->scanRecentRow('barcode', $row);
            }
        }

        if ($type === '' || $type === 'all' || $type === 'rfid') {
            $where = array('rt.brand_id = ?', "rt.status <> 'archived'");
            $params = array($brandId);
            $branchSql = $this->rfidBranchFilterSql('rt', $branchId);
            if ($branchSql !== '') {
                $where[] = $branchSql;
                $params[] = $branchId;
            }
            if ($search !== '') {
                $like = '%' . $search . '%';
                $where[] = '(rt.rfid_value LIKE ? OR COALESCE(i.item_name, "") LIKE ? OR COALESCE(i.item_code, "") LIKE ? OR COALESCE(b.batch_no, "") LIKE ? OR COALESCE(s.serial_no, "") LIKE ?)';
                array_push($params, $like, $like, $like, $like, $like);
            }
            $found = $this->fetchAll("SELECT rt.id, rt.rfid_value AS code, rt.tag_type, rt.status, rt.updated_at, rt.created_at, i.item_name, i.item_code, i.sku, b.batch_no, s.serial_no, w.warehouse_name, l.location_name FROM " . $this->tableName('rfid_tags') . " rt LEFT JOIN " . $this->tableName('items') . " i ON i.id = rt.item_id AND i.brand_id = rt.brand_id LEFT JOIN " . $this->tableName('batches') . " b ON b.id = rt.batch_id AND b.brand_id = rt.brand_id LEFT JOIN " . $this->tableName('serials') . " s ON s.id = rt.serial_id AND s.brand_id = rt.brand_id LEFT JOIN " . $this->tableName('warehouses') . " w ON w.id = rt.warehouse_id AND w.brand_id = rt.brand_id LEFT JOIN " . $this->tableName('locations') . " l ON l.id = rt.location_id AND l.brand_id = rt.brand_id WHERE " . implode(' AND ', $where) . " ORDER BY COALESCE(rt.updated_at, rt.created_at) DESC, rt.id DESC LIMIT 10", $params);
            foreach ($found as $row) {
                $rows[] = $this->scanRecentRow('rfid', $row);
            }
        }

        if ($type === '' || $type === 'all' || $type === 'serial') {
            $where = array('s.brand_id = ?', "s.current_status <> 'archived'");
            $params = array($brandId);
            if ((\App\Services\ERP\FactorBranchId::normalize($branchId) !== '')) {
                $where[] = "EXISTS (SELECT 1 FROM " . $this->tableName('stock_balances') . " sb WHERE sb.brand_id = s.brand_id AND sb.status <> 'archived' AND sb.branch_id = ? AND sb.serial_id = s.id)";
                $params[] = $branchId;
            }
            if ($search !== '') {
                $like = '%' . $search . '%';
                $where[] = '(s.serial_no LIKE ? OR COALESCE(i.item_name, "") LIKE ? OR COALESCE(i.item_code, "") LIKE ? OR COALESCE(b.batch_no, "") LIKE ?)';
                array_push($params, $like, $like, $like, $like);
            }
            $found = $this->fetchAll("SELECT s.id, s.serial_no AS code, 'serial' AS tag_type, s.current_status AS status, s.updated_at, s.created_at, i.item_name, i.item_code, i.sku, b.batch_no, s.serial_no, w.warehouse_name, l.location_name FROM " . $this->tableName('serials') . " s LEFT JOIN " . $this->tableName('items') . " i ON i.id = s.item_id AND i.brand_id = s.brand_id LEFT JOIN " . $this->tableName('batches') . " b ON b.id = s.batch_id AND b.brand_id = s.brand_id LEFT JOIN " . $this->tableName('warehouses') . " w ON w.id = s.warehouse_id AND w.brand_id = s.brand_id LEFT JOIN " . $this->tableName('locations') . " l ON l.id = s.location_id AND l.brand_id = s.brand_id WHERE " . implode(' AND ', $where) . " ORDER BY COALESCE(s.updated_at, s.created_at) DESC, s.id DESC LIMIT 10", $params);
            foreach ($found as $row) {
                $rows[] = $this->scanRecentRow('serial', $row);
            }
        }

        if ($type === '' || $type === 'all' || $type === 'item') {
            $where = array('i.brand_id = ?', "i.status <> 'archived'");
            $params = array($brandId);
            if ($search !== '') {
                $like = '%' . $search . '%';
                $where[] = '(i.item_code LIKE ? OR i.sku LIKE ? OR i.item_name LIKE ?)';
                array_push($params, $like, $like, $like);
            }
            if ((\App\Services\ERP\FactorBranchId::normalize($branchId) !== '')) {
                $where[] = "EXISTS (SELECT 1 FROM " . $this->tableName('stock_balances') . " sb WHERE sb.brand_id = i.brand_id AND sb.status <> 'archived' AND sb.branch_id = ? AND sb.item_id = i.id)";
                $params[] = $branchId;
            }
            $found = $this->fetchAll("SELECT i.id, COALESCE(NULLIF(i.item_code, ''), i.sku) AS code, 'item' AS tag_type, i.status, i.updated_at, i.created_at, i.item_name, i.item_code, i.sku, NULL AS batch_no, NULL AS serial_no, NULL AS warehouse_name, NULL AS location_name FROM " . $this->tableName('items') . " i WHERE " . implode(' AND ', $where) . " ORDER BY COALESCE(i.updated_at, i.created_at) DESC, i.id DESC LIMIT 10", $params);
            foreach ($found as $row) {
                $rows[] = $this->scanRecentRow('item', $row);
            }
        }

        if ($type === '' || $type === 'all' || $type === 'batch') {
            $where = array('b.brand_id = ?', "b.status <> 'archived'");
            $params = array($brandId);
            if ((\App\Services\ERP\FactorBranchId::normalize($branchId) !== '')) {
                $where[] = "EXISTS (SELECT 1 FROM " . $this->tableName('stock_balances') . " sb WHERE sb.brand_id = b.brand_id AND sb.status <> 'archived' AND sb.branch_id = ? AND sb.batch_id = b.id)";
                $params[] = $branchId;
            }
            if ($search !== '') {
                $like = '%' . $search . '%';
                $where[] = '(b.batch_no LIKE ? OR COALESCE(i.item_name, "") LIKE ? OR COALESCE(i.item_code, "") LIKE ?)';
                array_push($params, $like, $like, $like);
            }
            $found = $this->fetchAll("SELECT b.id, b.batch_no AS code, 'batch' AS tag_type, b.status, b.updated_at, b.created_at, i.item_name, i.item_code, i.sku, b.batch_no, NULL AS serial_no, NULL AS warehouse_name, NULL AS location_name FROM " . $this->tableName('batches') . " b LEFT JOIN " . $this->tableName('items') . " i ON i.id = b.item_id AND i.brand_id = b.brand_id WHERE " . implode(' AND ', $where) . " ORDER BY COALESCE(b.updated_at, b.created_at) DESC, b.id DESC LIMIT 10", $params);
            foreach ($found as $row) {
                $rows[] = $this->scanRecentRow('batch', $row);
            }
        }

        usort($rows, function ($a, $b) {
            return strcmp((string) ($b['sort_at'] ?? ''), (string) ($a['sort_at'] ?? ''));
        });

        return array_slice($rows, 0, 16);
    }

    protected function scanRecentRow(string $source, array $row): array
    {
        $title = (string) (($row['item_name'] ?? '') ?: (($row['batch_no'] ?? '') ?: (($row['serial_no'] ?? '') ?: ($row['code'] ?? ''))));
        $subtitle = trim((string) (($row['item_code'] ?? '') ?: ($row['sku'] ?? '')));
        if (!empty($row['batch_no'])) {
            $subtitle .= ($subtitle !== '' ? ' · ' : '') . $row['batch_no'];
        }
        if (!empty($row['warehouse_name'])) {
            $subtitle .= ($subtitle !== '' ? ' · ' : '') . $row['warehouse_name'];
        }

        return array(
            'id' => (int) ($row['id'] ?? 0),
            'source' => $source,
            'code' => (string) ($row['code'] ?? ''),
            'tag_type' => (string) ($row['tag_type'] ?? $source),
            'title' => $title,
            'subtitle' => $subtitle,
            'status' => (string) ($row['status'] ?? 'active'),
            'sort_at' => (string) (($row['updated_at'] ?? '') ?: ($row['created_at'] ?? '')),
        );
    }

    public function lookupScanCode(array $context, array $filters = array()): ?array
    {
        $code = trim((string) ($filters['code'] ?? ''));
        if ($code === '') {
            return null;
        }

        $brandId = $this->ctxInt($context, 'brand_id', 1);
        $branchId = $this->stockBranchId($context, $filters);

        $row = $this->fetchOne("SELECT bt.* FROM " . $this->tableName('barcodes') . " bt WHERE bt.brand_id = ? AND bt.status <> 'archived' AND bt.barcode_value = ? LIMIT 1", array($brandId, $code));
        if (!empty($row)) {
            return $this->buildScanResult('barcode', $code, $row, $brandId, $branchId);
        }

        $row = $this->fetchOne("SELECT rt.* FROM " . $this->tableName('rfid_tags') . " rt WHERE rt.brand_id = ? AND rt.status <> 'archived' AND rt.rfid_value = ? LIMIT 1", array($brandId, $code));
        if (!empty($row)) {
            return $this->buildScanResult('rfid', $code, $row, $brandId, $branchId);
        }

        $row = $this->fetchOne("SELECT s.* FROM " . $this->tableName('serials') . " s WHERE s.brand_id = ? AND s.current_status <> 'archived' AND s.serial_no = ? LIMIT 1", array($brandId, $code));
        if (!empty($row)) {
            return $this->buildScanResult('serial', $code, $row, $brandId, $branchId);
        }

        $row = $this->fetchOne("SELECT b.* FROM " . $this->tableName('batches') . " b WHERE b.brand_id = ? AND b.status <> 'archived' AND b.batch_no = ? LIMIT 1", array($brandId, $code));
        if (!empty($row)) {
            return $this->buildScanResult('batch', $code, $row, $brandId, $branchId);
        }

        $row = $this->fetchOne("SELECT i.* FROM " . $this->tableName('items') . " i WHERE i.brand_id = ? AND i.status <> 'archived' AND (i.item_code = ? OR i.sku = ?) LIMIT 1", array($brandId, $code, $code));
        if (!empty($row)) {
            return $this->buildScanResult('item', $code, $row, $brandId, $branchId);
        }

        return array(
            'found' => false,
            'code' => $code,
            'match_type' => 'unknown',
            'display_title' => 'Code not found',
            'display_subtitle' => 'No barcode, RFID, serial, batch, or item matched this value inside the selected brand.',
            'status' => 'not_found',
            'status_label' => 'Not found',
            'stock' => array(
                'quantity_on_hand' => 0,
                'available_quantity' => 0,
                'reserved_quantity' => 0,
                'total_value' => 0,
                'branch_scope' => $this->branchLabel($branchId, 0),
            ),
            'movement' => array(),
        );
    }

    protected function buildScanResult(string $source, string $code, array $row, string $brandId, $branchId = ''): array
    {
        $itemId = (int) ($row['item_id'] ?? ($source === 'item' ? ($row['id'] ?? 0) : 0));
        $batchId = (int) ($row['batch_id'] ?? ($source === 'batch' ? ($row['id'] ?? 0) : 0));
        $serialId = (int) ($row['serial_id'] ?? ($source === 'serial' ? ($row['id'] ?? 0) : 0));
        $warehouseId = (int) ($row['warehouse_id'] ?? 0);
        $locationId = (int) ($row['location_id'] ?? 0);

        $serial = array();
        if ($serialId > 0) {
            $serial = $this->fetchOne("SELECT * FROM " . $this->tableName('serials') . " WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $serialId));
            if (!empty($serial)) {
                $itemId = $itemId > 0 ? $itemId : (int) ($serial['item_id'] ?? 0);
                $batchId = $batchId > 0 ? $batchId : (int) ($serial['batch_id'] ?? 0);
                $warehouseId = $warehouseId > 0 ? $warehouseId : (int) ($serial['warehouse_id'] ?? 0);
                $locationId = $locationId > 0 ? $locationId : (int) ($serial['location_id'] ?? 0);
            }
        }

        $batch = array();
        if ($batchId > 0) {
            $batch = $this->fetchOne("SELECT * FROM " . $this->tableName('batches') . " WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $batchId));
            if (!empty($batch) && $itemId <= 0) {
                $itemId = (int) ($batch['item_id'] ?? 0);
            }
        }

        $item = array();
        if ($itemId > 0) {
            $item = $this->fetchOne("SELECT * FROM " . $this->tableName('items') . " WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $itemId));
        }

        $warehouse = array();
        if ($warehouseId > 0) {
            $warehouse = $this->fetchOne("SELECT * FROM " . $this->tableName('warehouses') . " WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $warehouseId));
        }
        $location = array();
        if ($locationId > 0) {
            $location = $this->fetchOne("SELECT * FROM " . $this->tableName('locations') . " WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $locationId));
        }

        $stock = $this->getScanStockSnapshot($brandId, $branchId, $itemId, $batchId, $serialId, $warehouseId, $locationId);
        if (empty($warehouse) && !empty($stock['primary_warehouse_id'])) {
            $warehouse = $this->fetchOne("SELECT * FROM " . $this->tableName('warehouses') . " WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, (int) $stock['primary_warehouse_id']));
        }
        if (empty($location) && !empty($stock['primary_location_id'])) {
            $location = $this->fetchOne("SELECT * FROM " . $this->tableName('locations') . " WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, (int) $stock['primary_location_id']));
        }

        $status = (string) (($row['status'] ?? '') ?: ($row['current_status'] ?? '') ?: ($item['status'] ?? 'active'));
        if ($source === 'serial' && !empty($serial)) {
            $status = (string) ($serial['current_status'] ?? $status);
        } elseif ($source === 'batch' && !empty($batch)) {
            $status = (string) ($batch['status'] ?? $status);
        }

        $title = (string) (($item['item_name'] ?? '') ?: (($batch['batch_no'] ?? '') ?: (($serial['serial_no'] ?? '') ?: $code)));
        $subtitleParts = array();
        if (!empty($item['item_code'])) {
            $subtitleParts[] = $item['item_code'];
        }
        if (!empty($item['sku'])) {
            $subtitleParts[] = $item['sku'];
        }
        if (!empty($batch['batch_no'])) {
            $subtitleParts[] = $batch['batch_no'];
        }
        if (!empty($serial['serial_no'])) {
            $subtitleParts[] = $serial['serial_no'];
        }

        return array(
            'found' => true,
            'code' => $code,
            'match_type' => $source,
            'tag_type' => (string) ($row['tag_type'] ?? $source),
            'display_title' => $title,
            'display_subtitle' => implode(' · ', $subtitleParts),
            'status' => $status,
            'status_label' => ucwords(str_replace('_', ' ', $status)),
            'item_id' => $itemId,
            'item_code' => (string) ($item['item_code'] ?? ''),
            'sku' => (string) ($item['sku'] ?? ''),
            'item_name' => (string) ($item['item_name'] ?? ''),
            'batch_id' => $batchId,
            'batch_no' => (string) ($batch['batch_no'] ?? ''),
            'serial_id' => $serialId,
            'serial_no' => (string) ($serial['serial_no'] ?? ''),
            'warehouse_id' => (int) (($warehouse['id'] ?? 0) ?: 0),
            'warehouse_name' => (string) ($warehouse['warehouse_name'] ?? ''),
            'warehouse_code' => (string) ($warehouse['warehouse_code'] ?? ''),
            'location_id' => (int) (($location['id'] ?? 0) ?: 0),
            'location_name' => (string) ($location['location_name'] ?? ''),
            'location_code' => (string) ($location['location_code'] ?? ''),
            'expiry_date' => (string) ($batch['expiry_date'] ?? ''),
            'warranty_end_date' => (string) ($serial['warranty_end_date'] ?? ''),
            'stock' => $stock,
            'movement' => $this->getScanMovementPreview($brandId, $branchId, $itemId, $batchId, $serialId, $warehouseId, $locationId),
        );
    }

    protected function getScanStockSnapshot(string $brandId, $branchId, int $itemId = 0, int $batchId = 0, int $serialId = 0, int $warehouseId = 0, int $locationId = 0): array
    {
        $where = array('sb.brand_id = ?', "sb.status <> 'archived'");
        $params = array($brandId);
        $this->requireBranchConstraint($where, $params, $branchId, 'sb.branch_id');
        if ($serialId > 0) {
            $where[] = 'sb.serial_id = ?';
            $params[] = $serialId;
        } elseif ($batchId > 0) {
            $where[] = 'sb.batch_id = ?';
            $params[] = $batchId;
        } elseif ($itemId > 0) {
            $where[] = 'sb.item_id = ?';
            $params[] = $itemId;
        } elseif ($locationId > 0) {
            $where[] = 'sb.location_id = ?';
            $params[] = $locationId;
        } elseif ($warehouseId > 0) {
            $where[] = 'sb.warehouse_id = ?';
            $params[] = $warehouseId;
        } else {
            return array('quantity_on_hand' => 0, 'available_quantity' => 0, 'reserved_quantity' => 0, 'total_value' => 0, 'average_cost' => 0, 'branch_scope' => 'No stock link', 'primary_warehouse_id' => 0, 'primary_location_id' => 0);
        }

        $rows = $this->fetchAll("SELECT sb.* FROM " . $this->tableName('stock_balances') . " sb WHERE " . implode(' AND ', $where) . " ORDER BY sb.quantity_on_hand DESC, sb.id ASC LIMIT 25", $params);
        $qty = 0.0;
        $available = 0.0;
        $reserved = 0.0;
        $value = 0.0;
        $branches = array();
        $primaryWarehouse = 0;
        $primaryLocation = 0;
        foreach ($rows as $idx => $row) {
            $qty += (float) ($row['quantity_on_hand'] ?? 0);
            $available += (float) ($row['available_quantity'] ?? 0);
            $reserved += (float) ($row['reserved_quantity'] ?? 0);
            $value += (float) ($row['total_value'] ?? 0);
            $b = \App\Services\ERP\FactorBranchId::normalize($row['branch_id'] ?? 0);
            if ($b > 0) {
                $branches[$b] = true;
            }
            if ($idx === 0) {
                $primaryWarehouse = (int) ($row['warehouse_id'] ?? 0);
                $primaryLocation = (int) ($row['location_id'] ?? 0);
            }
        }

        $branchIds = implode(',', array_keys($branches));
        return array(
            'quantity_on_hand' => $qty,
            'available_quantity' => $available,
            'reserved_quantity' => $reserved,
            'total_value' => $value,
            'average_cost' => $qty > 0 ? ($value / $qty) : 0,
            'branch_scope' => $this->branchScopeLabel($branchIds),
            'primary_warehouse_id' => $primaryWarehouse,
            'primary_location_id' => $primaryLocation,
        );
    }

    protected function getScanMovementPreview(string $brandId, $branchId, int $itemId = 0, int $batchId = 0, int $serialId = 0, int $warehouseId = 0, int $locationId = 0): array
    {
        $where = array('sl.brand_id = ?');
        $params = array($brandId);
        $this->requireBranchConstraint($where, $params, $branchId, 'sl.branch_id');
        if ($serialId > 0) {
            $where[] = 'sl.serial_id = ?';
            $params[] = $serialId;
        } elseif ($batchId > 0) {
            $where[] = 'sl.batch_id = ?';
            $params[] = $batchId;
        } elseif ($itemId > 0) {
            $where[] = 'sl.item_id = ?';
            $params[] = $itemId;
        } elseif ($locationId > 0) {
            $where[] = 'sl.location_id = ?';
            $params[] = $locationId;
        } elseif ($warehouseId > 0) {
            $where[] = 'sl.warehouse_id = ?';
            $params[] = $warehouseId;
        } else {
            return array();
        }

        return $this->fetchAll("SELECT sl.id, sl.movement_date, sl.movement_type, sl.quantity_in, sl.quantity_out, sl.balance_after, sl.remarks, w.warehouse_name, l.location_name FROM " . $this->tableName('stock_ledger') . " sl LEFT JOIN " . $this->tableName('warehouses') . " w ON w.id = sl.warehouse_id AND w.brand_id = sl.brand_id LEFT JOIN " . $this->tableName('locations') . " l ON l.id = sl.location_id AND l.brand_id = sl.brand_id WHERE " . implode(' AND ', $where) . " ORDER BY sl.movement_date DESC, sl.id DESC LIMIT 8", $params);
    }


}
