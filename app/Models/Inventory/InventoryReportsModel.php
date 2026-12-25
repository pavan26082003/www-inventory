<?php

namespace App\Models\Inventory;

class InventoryReportsModel extends InventoryBaseModel
{
    public function getStockSummary(array $context, array $filters = array()): array
    {
        $brandId = $this->scopeBrand($context);
        $currentBranchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
        $scopeBranchId = $this->scopeBranchId($context, $filters, 'stock_branch_id');

        $rows = $this->getStockSummaryRows($context, $filters);
        $summary = $this->buildStockSummaryKpis($rows);
        $warehouseBreakdown = $this->getWarehouseBreakdown($context, $filters);
        $categoryBreakdown = $this->buildCategoryBreakdown($rows);
        $movementSummary = $this->getMovementSummary($context, $filters);
        $lowStockRows = $this->filterLowStockRows($rows);

        return array(
            'meta' => array(
                'reports_version' => 'stock_summary_v2_unit_column_fix',
                'brand_id' => $brandId,
                'branch_id' => $currentBranchId,
                'scope_branch_id' => $scopeBranchId,
                'scope_label' => (\App\Services\ERP\FactorBranchId::normalize($scopeBranchId) !== '') ? ('Branch #' . $scopeBranchId) : 'Branch unavailable',
                'generated_at' => date('Y-m-d H:i:s'),
            ),
            'summary' => $summary,
            'dropdowns' => $this->getDropdowns($context),
            'rows' => $rows,
            'warehouse_breakdown' => $warehouseBreakdown,
            'category_breakdown' => $categoryBreakdown,
            'movement_summary' => $movementSummary,
            'low_stock_preview' => array_slice($lowStockRows, 0, 8),
        );
    }

    public function getDropdowns(array $context): array
    {
        $brandId = $this->scopeBrand($context);
        $currentBranchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');

        $items = $this->tableName('items');
        $categories = $this->tableName('categories');
        $warehouses = $this->tableName('warehouses');
        $locations = $this->tableName('locations');

        return array(
            'branches' => $this->getBranchDropdown($brandId, $currentBranchId),
            'warehouses' => $this->fetchAll(
                "SELECT id, branch_id, warehouse_code, warehouse_name, warehouse_type
                 FROM `{$warehouses}`
                 WHERE brand_id = ? AND status = 'active'
                 ORDER BY branch_id ASC, is_default DESC, warehouse_name ASC",
                array($brandId)
            ),
            'locations' => $this->fetchAll(
                "SELECT id, branch_id, warehouse_id, location_code, location_name, location_type, zone_name, rack_name, bin_name, capacity_qty, status
                 FROM `{$locations}`
                 WHERE brand_id = ? AND status IN ('active', 'blocked')
                 ORDER BY branch_id ASC, warehouse_id ASC, location_type ASC, location_name ASC",
                array($brandId)
            ),
            'categories' => $this->fetchAll(
                "SELECT id, category_code, category_name
                 FROM `{$categories}`
                 WHERE brand_id = ? AND status = 'active'
                 ORDER BY sort_order ASC, category_name ASC",
                array($brandId)
            ),
            'items' => $this->fetchAll(
                "SELECT id, item_code, sku, item_name, item_type
                 FROM `{$items}`
                 WHERE brand_id = ? AND status = 'active'
                 ORDER BY item_name ASC
                 LIMIT 600",
                array($brandId)
            ),
            'statuses' => array(
                array('key' => 'all', 'label' => 'All status'),
                array('key' => 'healthy', 'label' => 'Healthy'),
                array('key' => 'low', 'label' => 'Low stock'),
                array('key' => 'critical', 'label' => 'Critical'),
                array('key' => 'out_of_stock', 'label' => 'Out of stock'),
                array('key' => 'rule_missing', 'label' => 'Rule missing'),
            ),
            'movement_types' => $this->getLedgerMovementTypes($brandId),
        );
    }

    protected function getStockSummaryRows(array $context, array $filters): array
    {
        $brandId = $this->scopeBrand($context);
        $scopeBranchId = $this->scopeBranchId($context, $filters, 'stock_branch_id');
        $warehouseId = $this->filterInt($filters, 'warehouse_id');
        $categoryId = $this->filterInt($filters, 'category_id');
        $itemId = $this->filterInt($filters, 'item_id');
        $search = trim((string) ($filters['search'] ?? ''));
        $statusFilter = trim((string) ($filters['status'] ?? 'all'));

        $items = $this->tableName('items');
        $categories = $this->tableName('categories');
        $units = $this->tableName('units');
        $balances = $this->tableName('stock_balances');
        $rules = 'inventory_reorder_rules';

        $balanceJoin = array("b.brand_id = i.brand_id", "b.item_id = i.id", "b.status = 'active'");
        $params = array();

        $this->requireBranchConstraint($balanceJoin, $params, $scopeBranchId, 'b.branch_id');

        if ($warehouseId > 0) {
            $balanceJoin[] = 'b.warehouse_id = ?';
            $params[] = $warehouseId;
        }

        $where = array('i.brand_id = ?', "i.status = 'active'");
        $whereParams = array($brandId);

        if ($categoryId > 0) {
            $where[] = 'i.category_id = ?';
            $whereParams[] = $categoryId;
        }

        if ($itemId > 0) {
            $where[] = 'i.id = ?';
            $whereParams[] = $itemId;
        }

        if ($search !== '') {
            $where[] = '(i.item_name LIKE ? OR i.item_code LIKE ? OR i.sku LIKE ? OR c.category_name LIKE ?)';
            $like = '%' . $search . '%';
            $whereParams[] = $like;
            $whereParams[] = $like;
            $whereParams[] = $like;
            $whereParams[] = $like;
        }

        $params = array_merge($params, $whereParams);
        $balanceJoinSql = implode(' AND ', $balanceJoin);
        $whereSql = implode(' AND ', $where);

        $rows = $this->fetchAll(
            "
            SELECT
                i.id AS item_id,
                i.item_code,
                i.sku,
                i.item_name,
                i.item_type,
                i.reorder_level AS item_reorder_level,
                i.minimum_order_quantity,
                i.maximum_stock_level,
                i.standard_cost,
                c.category_name,
                c.category_code,
                u.unit_name,
                u.unit_short_name AS unit_code,
                COUNT(DISTINCT b.id) AS balance_rows,
                COUNT(DISTINCT b.warehouse_id) AS warehouse_count,
                COALESCE(SUM(b.quantity_on_hand), 0) AS quantity_on_hand,
                COALESCE(SUM(b.available_quantity), 0) AS available_quantity,
                COALESCE(SUM(b.reserved_quantity), 0) AS reserved_quantity,
                COALESCE(SUM(b.total_value), 0) AS total_value,
                COALESCE(SUM(b.quantity_on_hand * b.average_cost), 0) AS calculated_value,
                MAX(b.last_movement_at) AS last_movement_at,
                COALESCE(MAX(rr.reorder_level), 0) AS rule_reorder_level,
                COALESCE(MAX(rr.minimum_qty), 0) AS rule_minimum_qty,
                COALESCE(MAX(rr.maximum_qty), 0) AS rule_maximum_qty
            FROM `{$items}` i
            LEFT JOIN `{$categories}` c ON c.id = i.category_id AND c.brand_id = i.brand_id
            LEFT JOIN `{$units}` u ON u.id = i.unit_id AND u.brand_id = i.brand_id
            LEFT JOIN `{$balances}` b ON {$balanceJoinSql}
            LEFT JOIN `{$rules}` rr ON rr.brand_id = i.brand_id
                AND rr.item_id = i.id
                AND rr.status = 'active'
                AND (rr.warehouse_id IS NULL OR rr.warehouse_id = b.warehouse_id)
                AND (rr.branch_id IS NULL OR rr.branch_id = b.branch_id)
            WHERE {$whereSql}
            GROUP BY
                i.id, i.item_code, i.sku, i.item_name, i.item_type, i.reorder_level,
                i.minimum_order_quantity, i.maximum_stock_level, i.standard_cost,
                c.category_name, c.category_code, u.unit_name, u.unit_short_name
            ORDER BY i.item_name ASC
            LIMIT 800
            ",
            $params
        );

        $mapped = array();
        foreach ($rows as $row) {
            $mappedRow = $this->mapStockSummaryRow($row);
            if ($statusFilter !== '' && $statusFilter !== 'all' && $mappedRow['stock_status'] !== $statusFilter) {
                continue;
            }
            $mapped[] = $mappedRow;
        }

        return $mapped;
    }

    protected function getWarehouseBreakdown(array $context, array $filters): array
    {
        $brandId = $this->scopeBrand($context);
        $scopeBranchId = $this->scopeBranchId($context, $filters, 'stock_branch_id');
        $warehouseId = $this->filterInt($filters, 'warehouse_id');

        $warehouses = $this->tableName('warehouses');
        $balances = $this->tableName('stock_balances');

        $join = array("b.brand_id = w.brand_id", "b.warehouse_id = w.id", "b.status = 'active'");
        $params = array();
        $this->requireBranchConstraint($join, $params, $scopeBranchId, 'b.branch_id');

        $where = array('w.brand_id = ?', "w.status = 'active'");
        $whereParams = array($brandId);
        $this->requireBranchConstraint($where, $whereParams, $scopeBranchId, 'w.branch_id');
        if ($warehouseId > 0) {
            $where[] = 'w.id = ?';
            $whereParams[] = $warehouseId;
        }

        $params = array_merge($params, $whereParams);
        $rows = $this->fetchAll(
            "
            SELECT
                w.id AS warehouse_id,
                w.branch_id,
                w.warehouse_code,
                w.warehouse_name,
                w.warehouse_type,
                COALESCE(SUM(b.quantity_on_hand), 0) AS quantity_on_hand,
                COALESCE(SUM(b.available_quantity), 0) AS available_quantity,
                COALESCE(SUM(b.reserved_quantity), 0) AS reserved_quantity,
                COALESCE(SUM(b.total_value), 0) AS total_value,
                COUNT(DISTINCT b.item_id) AS item_count
            FROM `{$warehouses}` w
            LEFT JOIN `{$balances}` b ON " . implode(' AND ', $join) . "
            WHERE " . implode(' AND ', $where) . "
            GROUP BY w.id, w.branch_id, w.warehouse_code, w.warehouse_name, w.warehouse_type
            ORDER BY total_value DESC, w.warehouse_name ASC
            LIMIT 30
            ",
            $params
        );

        $mapped = array();
        foreach ($rows as $row) {
            $mapped[] = array(
                'warehouse_id' => (int) ($row['warehouse_id'] ?? 0),
                'branch_id' => \App\Services\ERP\FactorBranchId::normalize($row['branch_id'] ?? 0),
                'warehouse_code' => (string) ($row['warehouse_code'] ?? ''),
                'warehouse_name' => (string) ($row['warehouse_name'] ?? 'Warehouse'),
                'warehouse_type' => (string) ($row['warehouse_type'] ?? 'main'),
                'quantity_on_hand' => $this->toFloat($row['quantity_on_hand'] ?? 0),
                'available_quantity' => $this->toFloat($row['available_quantity'] ?? 0),
                'reserved_quantity' => $this->toFloat($row['reserved_quantity'] ?? 0),
                'total_value' => $this->toFloat($row['total_value'] ?? 0),
                'item_count' => (int) ($row['item_count'] ?? 0),
            );
        }

        return $mapped;
    }

    protected function getMovementSummary(array $context, array $filters): array
    {
        $brandId = $this->scopeBrand($context);
        $scopeBranchId = $this->scopeBranchId($context, $filters, 'stock_branch_id');
        $ledger = $this->tableName('stock_ledger');

        $where = array('brand_id = ?', 'movement_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)');
        $params = array($brandId);
        $this->requireBranchConstraint($where, $params, $scopeBranchId, 'branch_id');

        $rows = $this->fetchAll(
            "
            SELECT
                movement_type,
                COUNT(*) AS movement_count,
                COALESCE(SUM(quantity_in), 0) AS quantity_in,
                COALESCE(SUM(quantity_out), 0) AS quantity_out
            FROM `{$ledger}`
            WHERE " . implode(' AND ', $where) . "
            GROUP BY movement_type
            ORDER BY movement_count DESC
            ",
            $params
        );

        $mapped = array();
        foreach ($rows as $row) {
            $mapped[] = array(
                'movement_type' => (string) ($row['movement_type'] ?? ''),
                'movement_label' => ucwords(str_replace('_', ' ', (string) ($row['movement_type'] ?? ''))),
                'movement_count' => (int) ($row['movement_count'] ?? 0),
                'quantity_in' => $this->toFloat($row['quantity_in'] ?? 0),
                'quantity_out' => $this->toFloat($row['quantity_out'] ?? 0),
            );
        }

        return $mapped;
    }

    protected function buildStockSummaryKpis(array $rows): array
    {
        $totalItems = count($rows);
        $activeSkus = 0;
        $stockRows = 0;
        $onHand = 0.0;
        $available = 0.0;
        $reserved = 0.0;
        $value = 0.0;
        $low = 0;
        $critical = 0;
        $out = 0;
        $ruleMissing = 0;

        foreach ($rows as $row) {
            $stockRows += (int) ($row['balance_rows'] ?? 0);
            $onHand += $this->toFloat($row['quantity_on_hand'] ?? 0);
            $available += $this->toFloat($row['available_quantity'] ?? 0);
            $reserved += $this->toFloat($row['reserved_quantity'] ?? 0);
            $value += $this->toFloat($row['total_value'] ?? 0);
            if ($this->toFloat($row['quantity_on_hand'] ?? 0) > 0) {
                $activeSkus++;
            }
            if (($row['stock_status'] ?? '') === 'low') {
                $low++;
            } elseif (($row['stock_status'] ?? '') === 'critical') {
                $critical++;
            } elseif (($row['stock_status'] ?? '') === 'out_of_stock') {
                $out++;
            } elseif (($row['stock_status'] ?? '') === 'rule_missing') {
                $ruleMissing++;
            }
        }

        return array(
            'total_items' => $totalItems,
            'active_skus' => $activeSkus,
            'stock_rows' => $stockRows,
            'quantity_on_hand' => $onHand,
            'available_quantity' => $available,
            'reserved_quantity' => $reserved,
            'total_value' => $value,
            'low_stock_count' => $low,
            'critical_count' => $critical,
            'out_of_stock_count' => $out,
            'rule_missing_count' => $ruleMissing,
        );
    }

    protected function buildCategoryBreakdown(array $rows): array
    {
        $map = array();
        foreach ($rows as $row) {
            $key = (string) ($row['category_name'] ?: 'Uncategorized');
            if (!isset($map[$key])) {
                $map[$key] = array(
                    'category_name' => $key,
                    'item_count' => 0,
                    'quantity_on_hand' => 0.0,
                    'available_quantity' => 0.0,
                    'total_value' => 0.0,
                );
            }
            $map[$key]['item_count']++;
            $map[$key]['quantity_on_hand'] += $this->toFloat($row['quantity_on_hand'] ?? 0);
            $map[$key]['available_quantity'] += $this->toFloat($row['available_quantity'] ?? 0);
            $map[$key]['total_value'] += $this->toFloat($row['total_value'] ?? 0);
        }

        $values = array_values($map);
        usort($values, function ($a, $b) {
            return $b['total_value'] <=> $a['total_value'];
        });

        return array_slice($values, 0, 10);
    }

    protected function filterLowStockRows(array $rows): array
    {
        $filtered = array();
        foreach ($rows as $row) {
            if (in_array($row['stock_status'], array('low', 'critical', 'out_of_stock', 'rule_missing'), true)) {
                $filtered[] = $row;
            }
        }

        usort($filtered, function ($a, $b) {
            return ($a['available_quantity'] <=> $b['available_quantity']);
        });

        return $filtered;
    }

    protected function mapStockSummaryRow(array $row): array
    {
        $onHand = $this->toFloat($row['quantity_on_hand'] ?? 0);
        $available = $this->toFloat($row['available_quantity'] ?? 0);
        $reserved = $this->toFloat($row['reserved_quantity'] ?? 0);
        $value = $this->toFloat($row['total_value'] ?? 0);
        if ($value <= 0 && $onHand > 0) {
            $value = $this->toFloat($row['calculated_value'] ?? 0);
        }

        $ruleReorder = $this->toFloat($row['rule_reorder_level'] ?? 0);
        $itemReorder = $this->toFloat($row['item_reorder_level'] ?? 0);
        $reorderLevel = $ruleReorder > 0 ? $ruleReorder : $itemReorder;
        $minimumQty = $this->toFloat($row['rule_minimum_qty'] ?? 0);
        $maximumQty = $this->toFloat($row['rule_maximum_qty'] ?? 0);
        if ($maximumQty <= 0) {
            $maximumQty = $this->toFloat($row['maximum_stock_level'] ?? 0);
        }

        $status = 'healthy';
        if ($reorderLevel <= 0) {
            $status = 'rule_missing';
        } elseif ($available <= 0) {
            $status = 'out_of_stock';
        } elseif (($minimumQty > 0 && $available <= $minimumQty) || $available <= ($reorderLevel / 2)) {
            $status = 'critical';
        } elseif ($available <= $reorderLevel) {
            $status = 'low';
        }

        $suggestedQty = 0.0;
        if ($maximumQty > 0 && $available < $maximumQty) {
            $suggestedQty = $maximumQty - $available;
        } elseif ($reorderLevel > 0 && $available <= $reorderLevel) {
            $suggestedQty = max($this->toFloat($row['minimum_order_quantity'] ?? 0), $reorderLevel - $available);
        }

        return array(
            'item_id' => (int) ($row['item_id'] ?? 0),
            'item_code' => (string) ($row['item_code'] ?? ''),
            'sku' => (string) ($row['sku'] ?? ''),
            'item_name' => (string) ($row['item_name'] ?? 'Item'),
            'item_type' => (string) ($row['item_type'] ?? ''),
            'category_name' => (string) ($row['category_name'] ?? 'Uncategorized'),
            'category_code' => (string) ($row['category_code'] ?? ''),
            'unit_name' => (string) ($row['unit_name'] ?? ''),
            'unit_code' => (string) ($row['unit_code'] ?? ''),
            'balance_rows' => (int) ($row['balance_rows'] ?? 0),
            'warehouse_count' => (int) ($row['warehouse_count'] ?? 0),
            'quantity_on_hand' => $onHand,
            'available_quantity' => $available,
            'reserved_quantity' => $reserved,
            'average_cost' => $onHand > 0 ? ($value / $onHand) : $this->toFloat($row['standard_cost'] ?? 0),
            'total_value' => $value,
            'reorder_level' => $reorderLevel,
            'minimum_qty' => $minimumQty,
            'maximum_qty' => $maximumQty,
            'suggested_qty' => $suggestedQty,
            'stock_status' => $status,
            'stock_status_label' => $this->stockStatusLabel($status),
            'last_movement_at' => (string) ($row['last_movement_at'] ?? ''),
        );
    }


    public function getWarehouseStockReport(array $context, array $filters = array()): array
    {
        $brandId = $this->scopeBrand($context);
        $currentBranchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
        $scopeBranchId = $this->scopeBranchId($context, $filters, 'stock_branch_id');
        $rows = $this->getWarehouseStockReportRows($context, $filters);

        return array(
            'meta' => array(
                'reports_version' => 'warehouse_stock_report_v1_location_safe',
                'brand_id' => $brandId,
                'branch_id' => $currentBranchId,
                'scope_branch_id' => $scopeBranchId,
                'scope_label' => (\App\Services\ERP\FactorBranchId::normalize($scopeBranchId) !== '') ? ('Branch #' . $scopeBranchId) : 'Branch unavailable',
                'generated_at' => date('Y-m-d H:i:s'),
            ),
            'summary' => $this->buildWarehouseStockReportSummary($rows),
            'dropdowns' => $this->getDropdowns($context),
            'rows' => $rows,
            'warehouse_breakdown' => $this->buildWarehouseStockWarehouseBreakdown($rows),
            'location_breakdown' => $this->buildWarehouseStockLocationBreakdown($rows),
            'alert_rows' => array_slice($this->filterWarehouseStockAlerts($rows), 0, 10),
        );
    }

    protected function getWarehouseStockReportRows(array $context, array $filters): array
    {
        $brandId = $this->scopeBrand($context);
        $scopeBranchId = $this->scopeBranchId($context, $filters, 'stock_branch_id');
        $warehouseId = $this->filterInt($filters, 'warehouse_id');
        $locationId = $this->filterInt($filters, 'location_id');
        $categoryId = $this->filterInt($filters, 'category_id');
        $itemId = $this->filterInt($filters, 'item_id');
        $search = trim((string) ($filters['search'] ?? ''));
        $statusFilter = trim((string) ($filters['status'] ?? 'all'));

        $balances = $this->tableName('stock_balances');
        $items = $this->tableName('items');
        $categories = $this->tableName('categories');
        $units = $this->tableName('units');
        $warehouses = $this->tableName('warehouses');
        $locations = $this->tableName('locations');
        $rules = 'inventory_reorder_rules';

        $where = array('b.brand_id = ?', "b.status = 'active'");
        $params = array($brandId);

        $this->requireBranchConstraint($where, $params, $scopeBranchId, 'b.branch_id');
        if ($warehouseId > 0) {
            $where[] = 'b.warehouse_id = ?';
            $params[] = $warehouseId;
        }
        if ($locationId > 0) {
            $where[] = 'b.location_id = ?';
            $params[] = $locationId;
        }
        if ($categoryId > 0) {
            $where[] = 'i.category_id = ?';
            $params[] = $categoryId;
        }
        if ($itemId > 0) {
            $where[] = 'b.item_id = ?';
            $params[] = $itemId;
        }
        if ($search !== '') {
            $where[] = '(i.item_name LIKE ? OR i.item_code LIKE ? OR i.sku LIKE ? OR c.category_name LIKE ? OR w.warehouse_name LIKE ? OR w.warehouse_code LIKE ? OR loc.location_name LIKE ? OR loc.location_code LIKE ? OR loc.zone_name LIKE ? OR loc.rack_name LIKE ? OR loc.bin_name LIKE ?)';
            $like = '%' . $search . '%';
            for ($i = 0; $i < 11; $i++) {
                $params[] = $like;
            }
        }

        $rows = $this->fetchAll(
            "
            SELECT
                b.id AS balance_id,
                b.branch_id,
                b.warehouse_id,
                b.location_id,
                b.item_id,
                b.batch_id,
                b.serial_id,
                b.quantity_on_hand,
                b.reserved_quantity,
                b.available_quantity,
                b.average_cost,
                b.total_value,
                b.last_movement_at,
                i.item_code,
                i.sku,
                i.item_name,
                i.item_type,
                i.standard_cost,
                i.reorder_level AS item_reorder_level,
                i.minimum_order_quantity,
                i.maximum_stock_level,
                c.category_code,
                c.category_name,
                u.unit_name,
                u.unit_short_name AS unit_code,
                w.warehouse_code,
                w.warehouse_name,
                w.warehouse_type,
                w.is_default AS warehouse_is_default,
                loc.location_code,
                loc.location_name,
                loc.location_type,
                loc.zone_name,
                loc.rack_name,
                loc.bin_name,
                loc.capacity_qty AS location_capacity_qty,
                loc.status AS location_status,
                COALESCE(MAX(rr.reorder_level), 0) AS rule_reorder_level,
                COALESCE(MAX(rr.minimum_qty), 0) AS rule_minimum_qty,
                COALESCE(MAX(rr.maximum_qty), 0) AS rule_maximum_qty,
                COALESCE(MAX(rr.minimum_order_qty), 0) AS rule_minimum_order_qty
            FROM `{$balances}` b
            INNER JOIN `{$items}` i ON i.id = b.item_id AND i.brand_id = b.brand_id AND i.status = 'active'
            LEFT JOIN `{$categories}` c ON c.id = i.category_id AND c.brand_id = i.brand_id
            LEFT JOIN `{$units}` u ON u.id = i.unit_id AND u.brand_id = i.brand_id
            LEFT JOIN `{$warehouses}` w ON w.id = b.warehouse_id AND w.brand_id = b.brand_id
            LEFT JOIN `{$locations}` loc ON loc.id = b.location_id AND loc.brand_id = b.brand_id
            LEFT JOIN `{$rules}` rr ON rr.brand_id = b.brand_id
                AND rr.item_id = b.item_id
                AND rr.status = 'active'
                AND (rr.warehouse_id IS NULL OR rr.warehouse_id = b.warehouse_id)
                AND (rr.branch_id IS NULL OR rr.branch_id = b.branch_id)
            WHERE " . implode(' AND ', $where) . "
            GROUP BY
                b.id, b.branch_id, b.warehouse_id, b.location_id, b.item_id, b.batch_id, b.serial_id,
                b.quantity_on_hand, b.reserved_quantity, b.available_quantity, b.average_cost, b.total_value,
                b.last_movement_at, i.item_code, i.sku, i.item_name, i.item_type, i.standard_cost,
                i.reorder_level, i.minimum_order_quantity, i.maximum_stock_level,
                c.category_code, c.category_name, u.unit_name, u.unit_short_name,
                w.warehouse_code, w.warehouse_name, w.warehouse_type, w.is_default,
                loc.location_code, loc.location_name, loc.location_type, loc.zone_name, loc.rack_name,
                loc.bin_name, loc.capacity_qty, loc.status
            ORDER BY w.warehouse_name ASC, loc.location_name ASC, i.item_name ASC
            LIMIT 1200
            ",
            $params
        );

        $mapped = array();
        foreach ($rows as $row) {
            $mappedRow = $this->mapWarehouseStockReportRow($row);
            if ($statusFilter !== '' && $statusFilter !== 'all' && $mappedRow['stock_status'] !== $statusFilter) {
                continue;
            }
            $mapped[] = $mappedRow;
        }

        return $mapped;
    }

    protected function mapWarehouseStockReportRow(array $row): array
    {
        $onHand = $this->toFloat($row['quantity_on_hand'] ?? 0);
        $available = $this->toFloat($row['available_quantity'] ?? 0);
        $reserved = $this->toFloat($row['reserved_quantity'] ?? 0);
        $averageCost = $this->toFloat($row['average_cost'] ?? 0);
        if ($averageCost <= 0) {
            $averageCost = $this->toFloat($row['standard_cost'] ?? 0);
        }

        $value = $this->toFloat($row['total_value'] ?? 0);
        if ($value <= 0 && $onHand > 0) {
            $value = $onHand * $averageCost;
        }

        $ruleReorder = $this->toFloat($row['rule_reorder_level'] ?? 0);
        $itemReorder = $this->toFloat($row['item_reorder_level'] ?? 0);
        $reorderLevel = $ruleReorder > 0 ? $ruleReorder : $itemReorder;
        $minimumQty = $this->toFloat($row['rule_minimum_qty'] ?? 0);
        $maximumQty = $this->toFloat($row['rule_maximum_qty'] ?? 0);
        if ($maximumQty <= 0) {
            $maximumQty = $this->toFloat($row['maximum_stock_level'] ?? 0);
        }
        $minimumOrderQty = $this->toFloat($row['rule_minimum_order_qty'] ?? 0);
        if ($minimumOrderQty <= 0) {
            $minimumOrderQty = $this->toFloat($row['minimum_order_quantity'] ?? 0);
        }

        $status = 'healthy';
        if ($onHand <= 0 || $available <= 0) {
            $status = 'out_of_stock';
        } elseif ($reorderLevel <= 0) {
            $status = 'rule_missing';
        } elseif (($minimumQty > 0 && $available <= $minimumQty) || $available <= ($reorderLevel / 2)) {
            $status = 'critical';
        } elseif ($available <= $reorderLevel) {
            $status = 'low';
        }

        $capacityQty = $this->toFloat($row['location_capacity_qty'] ?? 0);
        $utilization = 0.0;
        if ($capacityQty > 0) {
            $utilization = min(100.0, max(0.0, ($onHand / $capacityQty) * 100));
        }

        $lastMovement = (string) ($row['last_movement_at'] ?? '');

        return array(
            'balance_id' => (int) ($row['balance_id'] ?? 0),
            'branch_id' => \App\Services\ERP\FactorBranchId::normalize($row['branch_id'] ?? 0),
            'warehouse_id' => (int) ($row['warehouse_id'] ?? 0),
            'location_id' => (int) ($row['location_id'] ?? 0),
            'item_id' => (int) ($row['item_id'] ?? 0),
            'batch_id' => (int) ($row['batch_id'] ?? 0),
            'serial_id' => (int) ($row['serial_id'] ?? 0),
            'item_code' => (string) ($row['item_code'] ?? ''),
            'sku' => (string) ($row['sku'] ?? ''),
            'item_name' => (string) ($row['item_name'] ?? 'Item'),
            'item_type' => (string) ($row['item_type'] ?? ''),
            'category_code' => (string) ($row['category_code'] ?? ''),
            'category_name' => (string) ($row['category_name'] ?? 'Uncategorized'),
            'unit_name' => (string) ($row['unit_name'] ?? ''),
            'unit_code' => (string) ($row['unit_code'] ?? ''),
            'warehouse_code' => (string) ($row['warehouse_code'] ?? ''),
            'warehouse_name' => (string) ($row['warehouse_name'] ?? 'Warehouse'),
            'warehouse_type' => (string) ($row['warehouse_type'] ?? ''),
            'warehouse_is_default' => (int) ($row['warehouse_is_default'] ?? 0),
            'location_code' => (string) ($row['location_code'] ?? ''),
            'location_name' => (string) ($row['location_name'] ?? 'Default location'),
            'location_type' => (string) ($row['location_type'] ?? ''),
            'zone_name' => (string) ($row['zone_name'] ?? ''),
            'rack_name' => (string) ($row['rack_name'] ?? ''),
            'bin_name' => (string) ($row['bin_name'] ?? ''),
            'location_capacity_qty' => $capacityQty,
            'location_status' => (string) ($row['location_status'] ?? ''),
            'quantity_on_hand' => $onHand,
            'available_quantity' => $available,
            'reserved_quantity' => $reserved,
            'average_cost' => $averageCost,
            'total_value' => $value,
            'reorder_level' => $reorderLevel,
            'minimum_qty' => $minimumQty,
            'maximum_qty' => $maximumQty,
            'minimum_order_qty' => $minimumOrderQty,
            'capacity_utilization_percent' => $utilization,
            'stock_status' => $status,
            'stock_status_label' => $this->stockStatusLabel($status),
            'last_movement_at' => $lastMovement,
            'last_movement_label' => $lastMovement !== '' ? date('d M Y H:i', strtotime($lastMovement)) : 'No movement',
        );
    }

    protected function buildWarehouseStockReportSummary(array $rows): array
    {
        $warehouseIds = array();
        $locationIds = array();
        $itemIds = array();
        $onHand = 0.0;
        $available = 0.0;
        $reserved = 0.0;
        $value = 0.0;
        $capacityByLocation = array();
        $low = 0;
        $critical = 0;
        $out = 0;
        $ruleMissing = 0;

        foreach ($rows as $row) {
            $warehouseIds[(int) ($row['warehouse_id'] ?? 0)] = true;
            $locationIds[(int) ($row['location_id'] ?? 0)] = true;
            $itemIds[(int) ($row['item_id'] ?? 0)] = true;
            $onHand += $this->toFloat($row['quantity_on_hand'] ?? 0);
            $available += $this->toFloat($row['available_quantity'] ?? 0);
            $reserved += $this->toFloat($row['reserved_quantity'] ?? 0);
            $value += $this->toFloat($row['total_value'] ?? 0);
            $locationId = (int) ($row['location_id'] ?? 0);
            if ($locationId > 0 && !isset($capacityByLocation[$locationId])) {
                $capacityByLocation[$locationId] = $this->toFloat($row['location_capacity_qty'] ?? 0);
            }

            $status = (string) ($row['stock_status'] ?? '');
            if ($status === 'low') {
                $low++;
            } elseif ($status === 'critical') {
                $critical++;
            } elseif ($status === 'out_of_stock') {
                $out++;
            } elseif ($status === 'rule_missing') {
                $ruleMissing++;
            }
        }

        unset($warehouseIds[0], $locationIds[0], $itemIds[0]);
        $capacity = 0.0;
        foreach ($capacityByLocation as $capacityQty) {
            $capacity += $this->toFloat($capacityQty);
        }

        return array(
            'stock_rows' => count($rows),
            'warehouse_count' => count($warehouseIds),
            'location_count' => count($locationIds),
            'stocked_items' => count($itemIds),
            'quantity_on_hand' => $onHand,
            'available_quantity' => $available,
            'reserved_quantity' => $reserved,
            'total_value' => $value,
            'capacity_qty' => $capacity,
            'capacity_utilization_percent' => $capacity > 0 ? min(100.0, max(0.0, ($onHand / $capacity) * 100)) : 0.0,
            'low_stock_count' => $low,
            'critical_count' => $critical,
            'out_of_stock_count' => $out,
            'rule_missing_count' => $ruleMissing,
            'alert_count' => $low + $critical + $out + $ruleMissing,
        );
    }

    protected function buildWarehouseStockWarehouseBreakdown(array $rows): array
    {
        $map = array();
        foreach ($rows as $row) {
            $id = (int) ($row['warehouse_id'] ?? 0);
            if (!isset($map[$id])) {
                $map[$id] = array(
                    'warehouse_id' => $id,
                    'warehouse_code' => (string) ($row['warehouse_code'] ?? ''),
                    'warehouse_name' => (string) ($row['warehouse_name'] ?? 'Warehouse'),
                    'warehouse_type' => (string) ($row['warehouse_type'] ?? ''),
                    'branch_id' => \App\Services\ERP\FactorBranchId::normalize($row['branch_id'] ?? 0),
                    'stock_rows' => 0,
                    'item_count' => 0,
                    'quantity_on_hand' => 0.0,
                    'available_quantity' => 0.0,
                    'reserved_quantity' => 0.0,
                    'total_value' => 0.0,
                    '_items' => array(),
                );
            }
            $map[$id]['stock_rows']++;
            $map[$id]['_items'][(int) ($row['item_id'] ?? 0)] = true;
            $map[$id]['quantity_on_hand'] += $this->toFloat($row['quantity_on_hand'] ?? 0);
            $map[$id]['available_quantity'] += $this->toFloat($row['available_quantity'] ?? 0);
            $map[$id]['reserved_quantity'] += $this->toFloat($row['reserved_quantity'] ?? 0);
            $map[$id]['total_value'] += $this->toFloat($row['total_value'] ?? 0);
        }

        foreach ($map as $key => $value) {
            unset($map[$key]['_items'][0]);
            $map[$key]['item_count'] = count($map[$key]['_items']);
            unset($map[$key]['_items']);
        }

        $values = array_values($map);
        usort($values, function ($a, $b) {
            return $b['total_value'] <=> $a['total_value'];
        });

        return array_slice($values, 0, 12);
    }

    protected function buildWarehouseStockLocationBreakdown(array $rows): array
    {
        $map = array();
        foreach ($rows as $row) {
            $id = (int) ($row['location_id'] ?? 0);
            if (!isset($map[$id])) {
                $map[$id] = array(
                    'location_id' => $id,
                    'location_code' => (string) ($row['location_code'] ?? ''),
                    'location_name' => (string) ($row['location_name'] ?? 'Default location'),
                    'location_type' => (string) ($row['location_type'] ?? ''),
                    'warehouse_name' => (string) ($row['warehouse_name'] ?? 'Warehouse'),
                    'quantity_on_hand' => 0.0,
                    'available_quantity' => 0.0,
                    'reserved_quantity' => 0.0,
                    'total_value' => 0.0,
                    'capacity_qty' => $this->toFloat($row['location_capacity_qty'] ?? 0),
                    'stock_rows' => 0,
                );
            }
            $map[$id]['stock_rows']++;
            $map[$id]['quantity_on_hand'] += $this->toFloat($row['quantity_on_hand'] ?? 0);
            $map[$id]['available_quantity'] += $this->toFloat($row['available_quantity'] ?? 0);
            $map[$id]['reserved_quantity'] += $this->toFloat($row['reserved_quantity'] ?? 0);
            $map[$id]['total_value'] += $this->toFloat($row['total_value'] ?? 0);
        }

        foreach ($map as $key => $value) {
            $capacity = $this->toFloat($map[$key]['capacity_qty'] ?? 0);
            $map[$key]['capacity_utilization_percent'] = $capacity > 0 ? min(100.0, max(0.0, ($this->toFloat($map[$key]['quantity_on_hand'] ?? 0) / $capacity) * 100)) : 0.0;
        }

        $values = array_values($map);
        usort($values, function ($a, $b) {
            return $b['total_value'] <=> $a['total_value'];
        });

        return array_slice($values, 0, 12);
    }

    protected function filterWarehouseStockAlerts(array $rows): array
    {
        $alerts = array();
        foreach ($rows as $row) {
            if (in_array((string) ($row['stock_status'] ?? ''), array('low', 'critical', 'out_of_stock', 'rule_missing'), true)) {
                $alerts[] = $row;
            }
        }

        usort($alerts, function ($a, $b) {
            $priority = array('out_of_stock' => 1, 'critical' => 2, 'low' => 3, 'rule_missing' => 4, 'healthy' => 5);
            $ap = $priority[(string) ($a['stock_status'] ?? 'healthy')] ?? 9;
            $bp = $priority[(string) ($b['stock_status'] ?? 'healthy')] ?? 9;
            if ($ap === $bp) {
                return $this->toFloat($a['available_quantity'] ?? 0) <=> $this->toFloat($b['available_quantity'] ?? 0);
            }
            return $ap <=> $bp;
        });

        return $alerts;
    }


    public function getItemMovementReport(array $context, array $filters = array()): array
    {
        $brandId = $this->scopeBrand($context);
        $currentBranchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
        $scopeBranchId = $this->scopeBranchId($context, $filters, 'stock_branch_id');
        $ledgerRows = $this->getStockLedgerRows($context, $filters);
        $rows = $this->buildItemMovementReportRows($ledgerRows);

        return array(
            'meta' => array(
                'reports_version' => 'item_movement_report_v1_ledger_aggregate',
                'brand_id' => $brandId,
                'branch_id' => $currentBranchId,
                'scope_branch_id' => $scopeBranchId,
                'scope_label' => (\App\Services\ERP\FactorBranchId::normalize($scopeBranchId) !== '') ? ('Branch #' . $scopeBranchId) : 'Branch unavailable',
                'date_from' => (string) ($filters['date_from'] ?? ''),
                'date_to' => (string) ($filters['date_to'] ?? ''),
                'generated_at' => date('Y-m-d H:i:s'),
            ),
            'summary' => $this->buildItemMovementReportSummary($rows),
            'dropdowns' => $this->getDropdowns($context),
            'rows' => $rows,
            'movement_breakdown' => $this->buildMovementBreakdown($ledgerRows),
            'top_movers' => array_slice($this->sortItemMovementRows($rows, 'turnover_quantity'), 0, 10),
            'warehouse_breakdown' => $this->buildItemMovementWarehouseBreakdown($ledgerRows),
        );
    }

    protected function buildItemMovementReportRows(array $ledgerRows): array
    {
        $map = array();

        foreach ($ledgerRows as $row) {
            $itemId = (int) ($row['item_id'] ?? 0);
            $key = $itemId > 0 ? (string) $itemId : ('code:' . (string) ($row['item_code'] ?? '') . ':' . (string) ($row['sku'] ?? ''));

            if (!isset($map[$key])) {
                $map[$key] = array(
                    'item_id' => $itemId,
                    'item_code' => (string) ($row['item_code'] ?? ''),
                    'sku' => (string) ($row['sku'] ?? ''),
                    'item_name' => (string) ($row['item_name'] ?? 'Item'),
                    'item_type' => (string) ($row['item_type'] ?? ''),
                    'unit_name' => (string) ($row['unit_name'] ?? ''),
                    'unit_code' => (string) ($row['unit_code'] ?? ''),
                    'movement_count' => 0,
                    'quantity_in' => 0.0,
                    'quantity_out' => 0.0,
                    'net_quantity' => 0.0,
                    'turnover_quantity' => 0.0,
                    'movement_value' => 0.0,
                    'average_movement_value' => 0.0,
                    'opening_balance' => 0.0,
                    'closing_balance' => 0.0,
                    'first_movement_at' => '',
                    'first_movement_label' => '',
                    'last_movement_at' => '',
                    'last_movement_label' => '',
                    'last_movement_type' => '',
                    'last_movement_type_label' => '',
                    'last_warehouse_name' => '',
                    'last_location_name' => '',
                    'last_reference_type' => '',
                    'last_reference_id' => 0,
                    'last_voucher_no' => '',
                    'in_movement_count' => 0,
                    'out_movement_count' => 0,
                    'transfer_movement_count' => 0,
                    'adjustment_movement_count' => 0,
                    'warehouse_count' => 0,
                    'location_count' => 0,
                    'movement_status' => 'balanced',
                    'movement_status_label' => 'Balanced',
                    '_warehouse_ids' => array(),
                    '_location_ids' => array(),
                    '_first_ts' => 0,
                    '_last_ts' => 0,
                );
            }

            $qtyIn = $this->toFloat($row['quantity_in'] ?? 0);
            $qtyOut = $this->toFloat($row['quantity_out'] ?? 0);
            $balanceAfter = $this->toFloat($row['balance_after'] ?? 0);
            $movementValue = abs($this->toFloat($row['total_value'] ?? 0));
            $movementType = (string) ($row['movement_type'] ?? '');
            $movementDate = (string) ($row['movement_date'] ?? '');
            $timestamp = $movementDate !== '' ? strtotime($movementDate) : 0;
            if ($timestamp === false) {
                $timestamp = 0;
            }

            $map[$key]['movement_count']++;
            $map[$key]['quantity_in'] += $qtyIn;
            $map[$key]['quantity_out'] += $qtyOut;
            $map[$key]['movement_value'] += $movementValue;

            if ($qtyIn > 0) {
                $map[$key]['in_movement_count']++;
            }
            if ($qtyOut > 0) {
                $map[$key]['out_movement_count']++;
            }
            if (strpos($movementType, 'transfer') !== false) {
                $map[$key]['transfer_movement_count']++;
            }
            if (strpos($movementType, 'adjustment') !== false || strpos($movementType, 'physical') !== false) {
                $map[$key]['adjustment_movement_count']++;
            }

            $warehouseId = (int) ($row['warehouse_id'] ?? 0);
            if ($warehouseId > 0) {
                $map[$key]['_warehouse_ids'][$warehouseId] = true;
            }
            $locationId = (int) ($row['location_id'] ?? 0);
            if ($locationId > 0) {
                $map[$key]['_location_ids'][$locationId] = true;
            }

            if ($timestamp > 0 && ($map[$key]['_first_ts'] === 0 || $timestamp < $map[$key]['_first_ts'])) {
                $map[$key]['_first_ts'] = $timestamp;
                $map[$key]['first_movement_at'] = $movementDate;
                $map[$key]['first_movement_label'] = $movementDate !== '' ? date('d M Y H:i', $timestamp) : '';
                $map[$key]['opening_balance'] = $balanceAfter - $qtyIn + $qtyOut;
            }

            if ($timestamp >= $map[$key]['_last_ts']) {
                $map[$key]['_last_ts'] = $timestamp;
                $map[$key]['last_movement_at'] = $movementDate;
                $map[$key]['last_movement_label'] = $movementDate !== '' && $timestamp > 0 ? date('d M Y H:i', $timestamp) : '';
                $map[$key]['closing_balance'] = $balanceAfter;
                $map[$key]['last_movement_type'] = $movementType;
                $map[$key]['last_movement_type_label'] = (string) ($row['movement_label'] ?? ucwords(str_replace('_', ' ', $movementType)));
                $map[$key]['last_warehouse_name'] = (string) ($row['warehouse_name'] ?? 'Warehouse');
                $map[$key]['last_location_name'] = (string) ($row['location_name'] ?? ($row['location_code'] ?? ''));
                $map[$key]['last_reference_type'] = (string) ($row['reference_type'] ?? '');
                $map[$key]['last_reference_id'] = (int) ($row['reference_id'] ?? 0);
                $map[$key]['last_voucher_no'] = (string) ($row['voucher_no'] ?? '');
            }
        }

        $rows = array();
        foreach ($map as $row) {
            $row['net_quantity'] = $this->toFloat($row['quantity_in'] ?? 0) - $this->toFloat($row['quantity_out'] ?? 0);
            $row['turnover_quantity'] = $this->toFloat($row['quantity_in'] ?? 0) + $this->toFloat($row['quantity_out'] ?? 0);
            $row['average_movement_value'] = (int) ($row['movement_count'] ?? 0) > 0 ? ($this->toFloat($row['movement_value'] ?? 0) / (int) $row['movement_count']) : 0.0;
            $row['warehouse_count'] = count($row['_warehouse_ids']);
            $row['location_count'] = count($row['_location_ids']);

            $net = $this->toFloat($row['net_quantity'] ?? 0);
            if ($net > 0) {
                $row['movement_status'] = 'net_in';
                $row['movement_status_label'] = 'Net in';
            } elseif ($net < 0) {
                $row['movement_status'] = 'net_out';
                $row['movement_status_label'] = 'Net out';
            } elseif ((int) ($row['transfer_movement_count'] ?? 0) > 0) {
                $row['movement_status'] = 'transfer_heavy';
                $row['movement_status_label'] = 'Transfer heavy';
            } else {
                $row['movement_status'] = 'balanced';
                $row['movement_status_label'] = 'Balanced';
            }

            unset($row['_warehouse_ids'], $row['_location_ids'], $row['_first_ts'], $row['_last_ts']);
            $rows[] = $row;
        }

        usort($rows, function ($a, $b) {
            $cmp = $this->toFloat($b['turnover_quantity'] ?? 0) <=> $this->toFloat($a['turnover_quantity'] ?? 0);
            if ($cmp !== 0) {
                return $cmp;
            }
            return (int) ($b['movement_count'] ?? 0) <=> (int) ($a['movement_count'] ?? 0);
        });

        return $rows;
    }

    protected function buildItemMovementReportSummary(array $rows): array
    {
        $qtyIn = 0.0;
        $qtyOut = 0.0;
        $value = 0.0;
        $movementCount = 0;
        $netInItems = 0;
        $netOutItems = 0;
        $balancedItems = 0;
        $transferHeavyItems = 0;
        $fastMovingItems = 0;

        foreach ($rows as $row) {
            $qtyIn += $this->toFloat($row['quantity_in'] ?? 0);
            $qtyOut += $this->toFloat($row['quantity_out'] ?? 0);
            $value += $this->toFloat($row['movement_value'] ?? 0);
            $movementCount += (int) ($row['movement_count'] ?? 0);

            $status = (string) ($row['movement_status'] ?? 'balanced');
            if ($status === 'net_in') {
                $netInItems++;
            } elseif ($status === 'net_out') {
                $netOutItems++;
            } elseif ($status === 'transfer_heavy') {
                $transferHeavyItems++;
            } else {
                $balancedItems++;
            }

            if ((int) ($row['movement_count'] ?? 0) >= 3 || $this->toFloat($row['turnover_quantity'] ?? 0) > 0) {
                $fastMovingItems++;
            }
        }

        return array(
            'item_count' => count($rows),
            'total_movements' => $movementCount,
            'quantity_in' => $qtyIn,
            'quantity_out' => $qtyOut,
            'net_quantity' => $qtyIn - $qtyOut,
            'turnover_quantity' => $qtyIn + $qtyOut,
            'movement_value' => $value,
            'average_value_per_item' => count($rows) > 0 ? ($value / count($rows)) : 0.0,
            'net_in_items' => $netInItems,
            'net_out_items' => $netOutItems,
            'balanced_items' => $balancedItems,
            'transfer_heavy_items' => $transferHeavyItems,
            'fast_moving_items' => $fastMovingItems,
        );
    }

    protected function sortItemMovementRows(array $rows, string $field): array
    {
        usort($rows, function ($a, $b) use ($field) {
            $cmp = $this->toFloat($b[$field] ?? 0) <=> $this->toFloat($a[$field] ?? 0);
            if ($cmp !== 0) {
                return $cmp;
            }
            return (int) ($b['movement_count'] ?? 0) <=> (int) ($a['movement_count'] ?? 0);
        });

        return $rows;
    }

    protected function buildItemMovementWarehouseBreakdown(array $ledgerRows): array
    {
        $map = array();
        foreach ($ledgerRows as $row) {
            $id = (int) ($row['warehouse_id'] ?? 0);
            if (!isset($map[$id])) {
                $map[$id] = array(
                    'warehouse_id' => $id,
                    'warehouse_code' => (string) ($row['warehouse_code'] ?? ''),
                    'warehouse_name' => (string) ($row['warehouse_name'] ?? 'Warehouse'),
                    'movement_count' => 0,
                    'quantity_in' => 0.0,
                    'quantity_out' => 0.0,
                    'net_quantity' => 0.0,
                    'movement_value' => 0.0,
                    'item_count' => 0,
                    '_items' => array(),
                );
            }
            $map[$id]['movement_count']++;
            $map[$id]['quantity_in'] += $this->toFloat($row['quantity_in'] ?? 0);
            $map[$id]['quantity_out'] += $this->toFloat($row['quantity_out'] ?? 0);
            $map[$id]['movement_value'] += abs($this->toFloat($row['total_value'] ?? 0));
            $map[$id]['_items'][(int) ($row['item_id'] ?? 0)] = true;
        }

        foreach ($map as $key => $value) {
            unset($map[$key]['_items'][0]);
            $map[$key]['item_count'] = count($map[$key]['_items']);
            $map[$key]['net_quantity'] = $this->toFloat($map[$key]['quantity_in'] ?? 0) - $this->toFloat($map[$key]['quantity_out'] ?? 0);
            unset($map[$key]['_items']);
        }

        $values = array_values($map);
        usort($values, function ($a, $b) {
            return (int) ($b['movement_count'] ?? 0) <=> (int) ($a['movement_count'] ?? 0);
        });

        return array_slice($values, 0, 12);
    }


    public function getStockLedgerReport(array $context, array $filters = array()): array
    {
        $brandId = $this->scopeBrand($context);
        $currentBranchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
        $scopeBranchId = $this->scopeBranchId($context, $filters, 'stock_branch_id');
        $rows = $this->getStockLedgerRows($context, $filters);

        return array(
            'meta' => array(
                'reports_version' => 'stock_ledger_report_v1_brand_safe_branch_filter',
                'brand_id' => $brandId,
                'branch_id' => $currentBranchId,
                'scope_branch_id' => $scopeBranchId,
                'scope_label' => (\App\Services\ERP\FactorBranchId::normalize($scopeBranchId) !== '') ? ('Branch #' . $scopeBranchId) : 'Branch unavailable',
                'date_from' => (string) ($filters['date_from'] ?? ''),
                'date_to' => (string) ($filters['date_to'] ?? ''),
                'generated_at' => date('Y-m-d H:i:s'),
            ),
            'summary' => $this->buildStockLedgerSummary($rows),
            'dropdowns' => $this->getDropdowns($context),
            'rows' => $rows,
            'movement_breakdown' => $this->buildMovementBreakdown($rows),
        );
    }

    protected function getStockLedgerRows(array $context, array $filters): array
    {
        $brandId = $this->scopeBrand($context);
        $scopeBranchId = $this->scopeBranchId($context, $filters, 'stock_branch_id');
        $warehouseId = $this->filterInt($filters, 'warehouse_id');
        $itemId = $this->filterInt($filters, 'item_id');
        $movementType = trim((string) ($filters['movement_type'] ?? 'all'));
        $referenceType = trim((string) ($filters['reference_type'] ?? 'all'));
        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        $search = trim((string) ($filters['search'] ?? ''));

        $ledger = $this->tableName('stock_ledger');
        $vouchers = $this->tableName('stock_vouchers');
        $items = $this->tableName('items');
        $warehouses = $this->tableName('warehouses');
        $locations = $this->tableName('locations');
        $batches = $this->tableName('batches');
        $serials = $this->tableName('serials');
        $units = $this->tableName('units');

        $where = array('l.brand_id = ?');
        $params = array($brandId);

        $this->requireBranchConstraint($where, $params, $scopeBranchId, 'l.branch_id');
        if ($warehouseId > 0) {
            $where[] = 'l.warehouse_id = ?';
            $params[] = $warehouseId;
        }
        if ($itemId > 0) {
            $where[] = 'l.item_id = ?';
            $params[] = $itemId;
        }
        if ($movementType !== '' && $movementType !== 'all') {
            $where[] = 'l.movement_type = ?';
            $params[] = $movementType;
        }
        if ($referenceType !== '' && $referenceType !== 'all') {
            $where[] = 'l.reference_type = ?';
            $params[] = $referenceType;
        }
        if ($dateFrom !== '') {
            $where[] = 'DATE(l.movement_date) >= ?';
            $params[] = $dateFrom;
        }
        if ($dateTo !== '') {
            $where[] = 'DATE(l.movement_date) <= ?';
            $params[] = $dateTo;
        }
        if ($search !== '') {
            $where[] = '(i.item_name LIKE ? OR i.item_code LIKE ? OR i.sku LIKE ? OR v.voucher_no LIKE ? OR l.reference_type LIKE ? OR l.remarks LIKE ? OR b.batch_no LIKE ? OR sn.serial_no LIKE ?)';
            $like = '%' . $search . '%';
            for ($i = 0; $i < 8; $i++) {
                $params[] = $like;
            }
        }

        $rows = $this->fetchAll(
            "
            SELECT
                l.id,
                l.brand_id,
                l.branch_id,
                l.warehouse_id,
                l.location_id,
                l.item_id,
                l.batch_id,
                l.serial_id,
                l.voucher_id,
                l.voucher_item_id,
                l.movement_date,
                l.movement_type,
                l.source_module,
                l.reference_type,
                l.reference_id,
                l.quantity_in,
                l.quantity_out,
                l.balance_after,
                l.unit_cost,
                l.total_value,
                l.remarks,
                l.created_at,
                v.voucher_no,
                v.voucher_type,
                v.voucher_date,
                v.status AS voucher_status,
                v.approval_status,
                i.item_code,
                i.sku,
                i.item_name,
                i.item_type,
                u.unit_name,
                u.unit_short_name AS unit_code,
                w.warehouse_code,
                w.warehouse_name,
                w.warehouse_type,
                loc.location_code,
                loc.location_name,
                loc.zone_name,
                loc.rack_name,
                loc.bin_name,
                b.batch_no,
                sn.serial_no
            FROM `{$ledger}` l
            LEFT JOIN `{$vouchers}` v ON v.id = l.voucher_id AND v.brand_id = l.brand_id
            LEFT JOIN `{$items}` i ON i.id = l.item_id AND i.brand_id = l.brand_id
            LEFT JOIN `{$units}` u ON u.id = i.unit_id AND u.brand_id = i.brand_id
            LEFT JOIN `{$warehouses}` w ON w.id = l.warehouse_id AND w.brand_id = l.brand_id
            LEFT JOIN `{$locations}` loc ON loc.id = l.location_id AND loc.brand_id = l.brand_id
            LEFT JOIN `{$batches}` b ON b.id = l.batch_id AND b.brand_id = l.brand_id
            LEFT JOIN `{$serials}` sn ON sn.id = l.serial_id AND sn.brand_id = l.brand_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY l.movement_date DESC, l.id DESC
            LIMIT 1000
            ",
            $params
        );

        $mapped = array();
        foreach ($rows as $row) {
            $mapped[] = $this->mapStockLedgerRow($row);
        }

        return $mapped;
    }

    protected function mapStockLedgerRow(array $row): array
    {
        $movementDate = (string) ($row['movement_date'] ?? '');
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'branch_id' => \App\Services\ERP\FactorBranchId::normalize($row['branch_id'] ?? 0),
            'warehouse_id' => (int) ($row['warehouse_id'] ?? 0),
            'location_id' => (int) ($row['location_id'] ?? 0),
            'item_id' => (int) ($row['item_id'] ?? 0),
            'batch_id' => (int) ($row['batch_id'] ?? 0),
            'serial_id' => (int) ($row['serial_id'] ?? 0),
            'voucher_id' => (int) ($row['voucher_id'] ?? 0),
            'voucher_item_id' => (int) ($row['voucher_item_id'] ?? 0),
            'movement_date' => $movementDate,
            'movement_date_label' => $movementDate !== '' ? date('d M Y H:i', strtotime($movementDate)) : '',
            'movement_type' => (string) ($row['movement_type'] ?? ''),
            'movement_label' => ucwords(str_replace('_', ' ', (string) ($row['movement_type'] ?? ''))),
            'source_module' => (string) ($row['source_module'] ?? ''),
            'reference_type' => (string) ($row['reference_type'] ?? ''),
            'reference_id' => (int) ($row['reference_id'] ?? 0),
            'quantity_in' => $this->toFloat($row['quantity_in'] ?? 0),
            'quantity_out' => $this->toFloat($row['quantity_out'] ?? 0),
            'balance_after' => $this->toFloat($row['balance_after'] ?? 0),
            'unit_cost' => $this->toFloat($row['unit_cost'] ?? 0),
            'total_value' => $this->toFloat($row['total_value'] ?? 0),
            'remarks' => (string) ($row['remarks'] ?? ''),
            'voucher_no' => (string) ($row['voucher_no'] ?? ''),
            'voucher_type' => (string) ($row['voucher_type'] ?? ''),
            'voucher_date' => (string) ($row['voucher_date'] ?? ''),
            'voucher_status' => (string) ($row['voucher_status'] ?? ''),
            'approval_status' => (string) ($row['approval_status'] ?? ''),
            'item_code' => (string) ($row['item_code'] ?? ''),
            'sku' => (string) ($row['sku'] ?? ''),
            'item_name' => (string) ($row['item_name'] ?? 'Item'),
            'item_type' => (string) ($row['item_type'] ?? ''),
            'unit_name' => (string) ($row['unit_name'] ?? ''),
            'unit_code' => (string) ($row['unit_code'] ?? ''),
            'warehouse_code' => (string) ($row['warehouse_code'] ?? ''),
            'warehouse_name' => (string) ($row['warehouse_name'] ?? 'Warehouse'),
            'warehouse_type' => (string) ($row['warehouse_type'] ?? ''),
            'location_code' => (string) ($row['location_code'] ?? ''),
            'location_name' => (string) ($row['location_name'] ?? ''),
            'zone_name' => (string) ($row['zone_name'] ?? ''),
            'rack_name' => (string) ($row['rack_name'] ?? ''),
            'bin_name' => (string) ($row['bin_name'] ?? ''),
            'batch_no' => (string) ($row['batch_no'] ?? ''),
            'serial_no' => (string) ($row['serial_no'] ?? ''),
        );
    }

    protected function buildStockLedgerSummary(array $rows): array
    {
        $qtyIn = 0.0;
        $qtyOut = 0.0;
        $value = 0.0;
        $inCount = 0;
        $outCount = 0;
        $transferCount = 0;
        $adjustmentCount = 0;

        foreach ($rows as $row) {
            $in = $this->toFloat($row['quantity_in'] ?? 0);
            $out = $this->toFloat($row['quantity_out'] ?? 0);
            $qtyIn += $in;
            $qtyOut += $out;
            $value += abs($this->toFloat($row['total_value'] ?? 0));
            if ($in > 0) {
                $inCount++;
            }
            if ($out > 0) {
                $outCount++;
            }
            $type = (string) ($row['movement_type'] ?? '');
            if (strpos($type, 'transfer') !== false) {
                $transferCount++;
            }
            if (strpos($type, 'adjustment') !== false || strpos($type, 'physical_count') !== false) {
                $adjustmentCount++;
            }
        }

        return array(
            'total_movements' => count($rows),
            'quantity_in' => $qtyIn,
            'quantity_out' => $qtyOut,
            'net_quantity' => $qtyIn - $qtyOut,
            'total_value' => $value,
            'in_count' => $inCount,
            'out_count' => $outCount,
            'transfer_count' => $transferCount,
            'adjustment_count' => $adjustmentCount,
        );
    }

    protected function buildMovementBreakdown(array $rows): array
    {
        $map = array();
        foreach ($rows as $row) {
            $type = (string) ($row['movement_type'] ?? 'unknown');
            if (!isset($map[$type])) {
                $map[$type] = array(
                    'movement_type' => $type,
                    'movement_label' => ucwords(str_replace('_', ' ', $type)),
                    'movement_count' => 0,
                    'quantity_in' => 0.0,
                    'quantity_out' => 0.0,
                    'total_value' => 0.0,
                );
            }
            $map[$type]['movement_count']++;
            $map[$type]['quantity_in'] += $this->toFloat($row['quantity_in'] ?? 0);
            $map[$type]['quantity_out'] += $this->toFloat($row['quantity_out'] ?? 0);
            $map[$type]['total_value'] += abs($this->toFloat($row['total_value'] ?? 0));
        }

        usort($map, function ($a, $b) {
            return $b['movement_count'] <=> $a['movement_count'];
        });

        return array_values($map);
    }



    public function getLowStockReport(array $context, array $filters = array()): array
    {
        $brandId = $this->scopeBrand($context);
        $currentBranchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
        $scopeBranchId = $this->scopeBranchId($context, $filters, 'stock_branch_id');

        $allRows = $this->getStockSummaryRows($context, $filters);
        $rows = array();
        foreach ($allRows as $row) {
            $status = (string) ($row['stock_status'] ?? '');
            if (in_array($status, array('low', 'critical', 'out_of_stock', 'rule_missing'), true)) {
                $priority = 'medium';
                if ($status === 'out_of_stock' || $status === 'critical') {
                    $priority = 'high';
                } elseif ($status === 'rule_missing') {
                    $priority = 'setup';
                }
                $row['priority'] = $priority;
                $row['priority_label'] = ucwords($priority);
                $row['estimated_purchase_value'] = $this->toFloat($row['suggested_qty'] ?? 0) * $this->toFloat($row['average_cost'] ?? 0);
                $rows[] = $row;
            }
        }

        usort($rows, function ($a, $b) {
            $rank = array('out_of_stock' => 1, 'critical' => 2, 'low' => 3, 'rule_missing' => 4, 'healthy' => 9);
            $aRank = $rank[$a['stock_status'] ?? 'healthy'] ?? 9;
            $bRank = $rank[$b['stock_status'] ?? 'healthy'] ?? 9;
            if ($aRank === $bRank) {
                return $this->toFloat($a['available_quantity'] ?? 0) <=> $this->toFloat($b['available_quantity'] ?? 0);
            }
            return $aRank <=> $bRank;
        });

        return array(
            'meta' => array(
                'reports_version' => 'low_stock_report_v1_real_balances',
                'brand_id' => $brandId,
                'branch_id' => $currentBranchId,
                'scope_branch_id' => $scopeBranchId,
                'scope_label' => (\App\Services\ERP\FactorBranchId::normalize($scopeBranchId) !== '') ? ('Branch #' . $scopeBranchId) : 'Branch unavailable',
                'generated_at' => date('Y-m-d H:i:s'),
            ),
            'summary' => $this->buildLowStockReportSummary($rows),
            'dropdowns' => $this->getDropdowns($context),
            'rows' => $rows,
        );
    }

    protected function buildLowStockReportSummary(array $rows): array
    {
        $low = 0;
        $critical = 0;
        $out = 0;
        $ruleMissing = 0;
        $suggestedQty = 0.0;
        $estimatedValue = 0.0;

        foreach ($rows as $row) {
            $status = (string) ($row['stock_status'] ?? '');
            if ($status === 'low') {
                $low++;
            } elseif ($status === 'critical') {
                $critical++;
            } elseif ($status === 'out_of_stock') {
                $out++;
            } elseif ($status === 'rule_missing') {
                $ruleMissing++;
            }
            $suggestedQty += $this->toFloat($row['suggested_qty'] ?? 0);
            $estimatedValue += $this->toFloat($row['estimated_purchase_value'] ?? 0);
        }

        return array(
            'alert_items' => count($rows),
            'low_stock_items' => $low,
            'critical_items' => $critical,
            'out_of_stock_items' => $out,
            'rule_missing_items' => $ruleMissing,
            'suggested_order_qty' => $suggestedQty,
            'estimated_purchase_value' => $estimatedValue,
        );
    }

    public function getValuationReport(array $context, array $filters = array()): array
    {
        $brandId = $this->scopeBrand($context);
        $currentBranchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
        $scopeBranchId = $this->scopeBranchId($context, $filters, 'stock_branch_id');
        $rows = $this->getValuationReportRows($context, $filters);

        return array(
            'meta' => array(
                'reports_version' => 'valuation_report_v1_weighted_average',
                'brand_id' => $brandId,
                'branch_id' => $currentBranchId,
                'scope_branch_id' => $scopeBranchId,
                'scope_label' => (\App\Services\ERP\FactorBranchId::normalize($scopeBranchId) !== '') ? ('Branch #' . $scopeBranchId) : 'Branch unavailable',
                'generated_at' => date('Y-m-d H:i:s'),
            ),
            'summary' => $this->buildValuationReportSummary($rows),
            'dropdowns' => $this->getDropdowns($context),
            'rows' => $rows,
        );
    }

    protected function getValuationReportRows(array $context, array $filters): array
    {
        $brandId = $this->scopeBrand($context);
        $scopeBranchId = $this->scopeBranchId($context, $filters, 'stock_branch_id');
        $warehouseId = $this->filterInt($filters, 'warehouse_id');
        $categoryId = $this->filterInt($filters, 'category_id');
        $itemId = $this->filterInt($filters, 'item_id');
        $search = trim((string) ($filters['search'] ?? ''));
        $statusFilter = trim((string) ($filters['status'] ?? 'all'));

        $balances = $this->tableName('stock_balances');
        $items = $this->tableName('items');
        $categories = $this->tableName('categories');
        $units = $this->tableName('units');
        $warehouses = $this->tableName('warehouses');

        $where = array('b.brand_id = ?', "b.status = 'active'", "i.status = 'active'");
        $params = array($brandId);
        $this->requireBranchConstraint($where, $params, $scopeBranchId, 'b.branch_id');
        if ($warehouseId > 0) {
            $where[] = 'b.warehouse_id = ?';
            $params[] = $warehouseId;
        }
        if ($categoryId > 0) {
            $where[] = 'i.category_id = ?';
            $params[] = $categoryId;
        }
        if ($itemId > 0) {
            $where[] = 'i.id = ?';
            $params[] = $itemId;
        }
        if ($search !== '') {
            $where[] = '(i.item_name LIKE ? OR i.item_code LIKE ? OR i.sku LIKE ? OR c.category_name LIKE ? OR w.warehouse_name LIKE ? OR w.warehouse_code LIKE ?)';
            $like = '%' . $search . '%';
            for ($i = 0; $i < 6; $i++) {
                $params[] = $like;
            }
        }

        $whereSql = implode(' AND ', $where);
        $rows = $this->fetchAll(
            "
            SELECT
                b.branch_id,
                b.warehouse_id,
                w.warehouse_code,
                w.warehouse_name,
                i.id AS item_id,
                i.item_code,
                i.sku,
                i.item_name,
                i.valuation_method,
                i.standard_cost,
                c.category_name,
                c.category_code,
                u.unit_short_name AS unit_code,
                SUM(b.quantity_on_hand) AS quantity_on_hand,
                SUM(b.available_quantity) AS available_quantity,
                SUM(b.reserved_quantity) AS reserved_quantity,
                AVG(NULLIF(b.average_cost, 0)) AS average_cost,
                SUM(b.total_value) AS stock_value,
                SUM(b.quantity_on_hand * b.average_cost) AS calculated_value,
                MAX(b.last_movement_at) AS last_movement_at
            FROM `{$balances}` b
            INNER JOIN `{$items}` i ON i.id = b.item_id AND i.brand_id = b.brand_id
            LEFT JOIN `{$categories}` c ON c.id = i.category_id AND c.brand_id = i.brand_id
            LEFT JOIN `{$units}` u ON u.id = i.unit_id AND u.brand_id = i.brand_id
            LEFT JOIN `{$warehouses}` w ON w.id = b.warehouse_id AND w.brand_id = b.brand_id
            WHERE {$whereSql}
            GROUP BY b.branch_id, b.warehouse_id, w.warehouse_code, w.warehouse_name, i.id, i.item_code, i.sku, i.item_name, i.valuation_method, i.standard_cost, c.category_name, c.category_code, u.unit_short_name
            ORDER BY stock_value DESC, i.item_name ASC
            LIMIT 900
            ",
            $params
        );

        $mapped = array();
        foreach ($rows as $row) {
            $qty = $this->toFloat($row['quantity_on_hand'] ?? 0);
            $value = $this->toFloat($row['stock_value'] ?? 0);
            if ($value <= 0 && $qty > 0) {
                $value = $this->toFloat($row['calculated_value'] ?? 0);
            }
            $avgCost = $qty > 0 ? ($value / $qty) : $this->toFloat($row['average_cost'] ?? 0);
            if ($avgCost <= 0) {
                $avgCost = $this->toFloat($row['standard_cost'] ?? 0);
            }

            $valuationStatus = 'valued';
            if ($qty > 0 && $avgCost <= 0) {
                $valuationStatus = 'zero_cost';
            } elseif ($qty <= 0) {
                $valuationStatus = 'no_stock';
            } elseif ($this->toFloat($row['standard_cost'] ?? 0) > 0 && abs($avgCost - $this->toFloat($row['standard_cost'] ?? 0)) > ($this->toFloat($row['standard_cost'] ?? 0) * 0.25)) {
                $valuationStatus = 'variance';
            }

            if ($statusFilter !== '' && $statusFilter !== 'all' && $statusFilter !== $valuationStatus) {
                continue;
            }

            $mapped[] = array(
                'branch_id' => \App\Services\ERP\FactorBranchId::normalize($row['branch_id'] ?? 0),
                'warehouse_id' => (int) ($row['warehouse_id'] ?? 0),
                'warehouse_code' => (string) ($row['warehouse_code'] ?? ''),
                'warehouse_name' => (string) ($row['warehouse_name'] ?? 'Warehouse'),
                'item_id' => (int) ($row['item_id'] ?? 0),
                'item_code' => (string) ($row['item_code'] ?? ''),
                'sku' => (string) ($row['sku'] ?? ''),
                'item_name' => (string) ($row['item_name'] ?? 'Item'),
                'category_name' => (string) ($row['category_name'] ?? 'Uncategorized'),
                'unit_code' => (string) ($row['unit_code'] ?? ''),
                'valuation_method' => (string) ($row['valuation_method'] ?? 'weighted_average'),
                'quantity_on_hand' => $qty,
                'available_quantity' => $this->toFloat($row['available_quantity'] ?? 0),
                'reserved_quantity' => $this->toFloat($row['reserved_quantity'] ?? 0),
                'average_cost' => $avgCost,
                'standard_cost' => $this->toFloat($row['standard_cost'] ?? 0),
                'stock_value' => $value,
                'valuation_status' => $valuationStatus,
                'valuation_status_label' => ucwords(str_replace('_', ' ', $valuationStatus)),
                'last_movement_at' => (string) ($row['last_movement_at'] ?? ''),
            );
        }

        return $mapped;
    }

    protected function buildValuationReportSummary(array $rows): array
    {
        $totalValue = 0.0;
        $qty = 0.0;
        $zeroCost = 0;
        $variance = 0;
        $warehouses = array();
        $items = array();
        $topValue = 0.0;
        $topItem = '';

        foreach ($rows as $row) {
            $value = $this->toFloat($row['stock_value'] ?? 0);
            $totalValue += $value;
            $qty += $this->toFloat($row['quantity_on_hand'] ?? 0);
            $items[(int) ($row['item_id'] ?? 0)] = true;
            $warehouses[(int) ($row['warehouse_id'] ?? 0)] = true;
            if (($row['valuation_status'] ?? '') === 'zero_cost') {
                $zeroCost++;
            }
            if (($row['valuation_status'] ?? '') === 'variance') {
                $variance++;
            }
            if ($value > $topValue) {
                $topValue = $value;
                $topItem = (string) ($row['item_name'] ?? '');
            }
        }

        return array(
            'total_inventory_value' => $totalValue,
            'quantity_on_hand' => $qty,
            'valued_items' => count($items),
            'warehouse_count' => count($warehouses),
            'average_unit_cost' => $qty > 0 ? ($totalValue / $qty) : 0,
            'zero_cost_alerts' => $zeroCost,
            'variance_alerts' => $variance,
            'top_item_name' => $topItem,
            'top_item_value' => $topValue,
        );
    }

    public function getTransferReport(array $context, array $filters = array()): array
    {
        $brandId = $this->scopeBrand($context);
        $currentBranchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
        $scopeBranchId = $this->scopeBranchId($context, $filters, 'stock_branch_id');
        $rows = $this->getTransferReportRows($context, $filters);

        return array(
            'meta' => array(
                'reports_version' => 'transfer_report_v1_line_level',
                'brand_id' => $brandId,
                'branch_id' => $currentBranchId,
                'scope_branch_id' => $scopeBranchId,
                'scope_label' => (\App\Services\ERP\FactorBranchId::normalize($scopeBranchId) !== '') ? ('Branch #' . $scopeBranchId) : 'Branch unavailable',
                'generated_at' => date('Y-m-d H:i:s'),
            ),
            'summary' => $this->buildTransferReportSummary($rows),
            'dropdowns' => $this->getDropdowns($context),
            'rows' => $rows,
        );
    }

    protected function getTransferReportRows(array $context, array $filters): array
    {
        $brandId = $this->scopeBrand($context);
        $scopeBranchId = $this->scopeBranchId($context, $filters, 'stock_branch_id');
        $warehouseId = $this->filterInt($filters, 'warehouse_id');
        $categoryId = $this->filterInt($filters, 'category_id');
        $itemId = $this->filterInt($filters, 'item_id');
        $search = trim((string) ($filters['search'] ?? ''));
        $statusFilter = trim((string) ($filters['status'] ?? 'all'));
        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        $dateTo = trim((string) ($filters['date_to'] ?? ''));

        $transfers = 'inventory_transfers';
        $transferItems = 'inventory_transfer_items';
        $items = $this->tableName('items');
        $categories = $this->tableName('categories');
        $warehouses = $this->tableName('warehouses');
        $locations = $this->tableName('locations');

        $where = array('t.brand_id = ?');
        $params = array($brandId);
        $this->requireBranchConstraint($where, $params, $scopeBranchId, 't.branch_id');
        if ($warehouseId > 0) {
            $where[] = '(t.from_warehouse_id = ? OR t.to_warehouse_id = ?)';
            $params[] = $warehouseId;
            $params[] = $warehouseId;
        }
        if ($categoryId > 0) {
            $where[] = 'i.category_id = ?';
            $params[] = $categoryId;
        }
        if ($itemId > 0) {
            $where[] = 'ti.item_id = ?';
            $params[] = $itemId;
        }
        if ($statusFilter !== '' && $statusFilter !== 'all') {
            $where[] = '(t.transfer_status = ? OR t.approval_status = ? OR t.dispatch_status = ? OR t.receive_status = ?)';
            $params[] = $statusFilter;
            $params[] = $statusFilter;
            $params[] = $statusFilter;
            $params[] = $statusFilter;
        }
        if ($dateFrom !== '') {
            $where[] = 't.transfer_date >= ?';
            $params[] = $dateFrom;
        }
        if ($dateTo !== '') {
            $where[] = 't.transfer_date <= ?';
            $params[] = $dateTo;
        }
        if ($search !== '') {
            $where[] = '(t.transfer_no LIKE ? OR i.item_name LIKE ? OR i.item_code LIKE ? OR fw.warehouse_name LIKE ? OR tw.warehouse_name LIKE ? OR c.category_name LIKE ?)';
            $like = '%' . $search . '%';
            for ($i = 0; $i < 6; $i++) {
                $params[] = $like;
            }
        }

        $whereSql = implode(' AND ', $where);
        $rows = $this->fetchAll(
            "
            SELECT
                t.id AS transfer_id,
                t.branch_id,
                t.transfer_no,
                t.transfer_date,
                t.transfer_status,
                t.approval_status,
                t.dispatch_status,
                t.receive_status,
                t.approved_at,
                t.dispatched_at,
                t.received_at,
                t.created_at,
                t.remarks AS transfer_remarks,
                ti.id AS transfer_item_id,
                ti.item_id,
                ti.requested_qty,
                ti.dispatched_qty,
                ti.received_qty,
                ti.unit_cost,
                ti.remarks AS item_remarks,
                i.item_code,
                i.sku,
                i.item_name,
                c.category_name,
                fw.id AS from_warehouse_id,
                fw.warehouse_code AS from_warehouse_code,
                fw.warehouse_name AS from_warehouse_name,
                tw.id AS to_warehouse_id,
                tw.warehouse_code AS to_warehouse_code,
                tw.warehouse_name AS to_warehouse_name,
                fl.location_code AS from_location_code,
                fl.location_name AS from_location_name,
                tl.location_code AS to_location_code,
                tl.location_name AS to_location_name
            FROM `{$transferItems}` ti
            INNER JOIN `{$transfers}` t ON t.id = ti.transfer_id AND t.brand_id = ti.brand_id
            INNER JOIN `{$items}` i ON i.id = ti.item_id AND i.brand_id = ti.brand_id
            LEFT JOIN `{$categories}` c ON c.id = i.category_id AND c.brand_id = i.brand_id
            LEFT JOIN `{$warehouses}` fw ON fw.id = t.from_warehouse_id AND fw.brand_id = t.brand_id
            LEFT JOIN `{$warehouses}` tw ON tw.id = t.to_warehouse_id AND tw.brand_id = t.brand_id
            LEFT JOIN `{$locations}` fl ON fl.id = ti.from_location_id AND fl.brand_id = ti.brand_id
            LEFT JOIN `{$locations}` tl ON tl.id = ti.to_location_id AND tl.brand_id = ti.brand_id
            WHERE {$whereSql}
            ORDER BY t.transfer_date DESC, t.id DESC, ti.id ASC
            LIMIT 800
            ",
            $params
        );

        $mapped = array();
        foreach ($rows as $row) {
            $requested = $this->toFloat($row['requested_qty'] ?? 0);
            $unitCost = $this->toFloat($row['unit_cost'] ?? 0);
            $status = (string) ($row['transfer_status'] ?? 'draft');
            $risk = 'normal';
            if ($status === 'dispatched' && empty($row['received_at'])) {
                $risk = 'in_transit';
            }
            if ($status === 'cancelled') {
                $risk = 'cancelled';
            }
            $mapped[] = array(
                'transfer_id' => (int) ($row['transfer_id'] ?? 0),
                'transfer_item_id' => (int) ($row['transfer_item_id'] ?? 0),
                'branch_id' => \App\Services\ERP\FactorBranchId::normalize($row['branch_id'] ?? 0),
                'transfer_no' => (string) ($row['transfer_no'] ?? ''),
                'transfer_date' => (string) ($row['transfer_date'] ?? ''),
                'item_id' => (int) ($row['item_id'] ?? 0),
                'item_code' => (string) ($row['item_code'] ?? ''),
                'sku' => (string) ($row['sku'] ?? ''),
                'item_name' => (string) ($row['item_name'] ?? 'Item'),
                'category_name' => (string) ($row['category_name'] ?? 'Uncategorized'),
                'from_warehouse_id' => (int) ($row['from_warehouse_id'] ?? 0),
                'from_warehouse_code' => (string) ($row['from_warehouse_code'] ?? ''),
                'from_warehouse_name' => (string) ($row['from_warehouse_name'] ?? 'Source'),
                'to_warehouse_id' => (int) ($row['to_warehouse_id'] ?? 0),
                'to_warehouse_code' => (string) ($row['to_warehouse_code'] ?? ''),
                'to_warehouse_name' => (string) ($row['to_warehouse_name'] ?? 'Destination'),
                'from_location_code' => (string) ($row['from_location_code'] ?? ''),
                'from_location_name' => (string) ($row['from_location_name'] ?? ''),
                'to_location_code' => (string) ($row['to_location_code'] ?? ''),
                'to_location_name' => (string) ($row['to_location_name'] ?? ''),
                'requested_qty' => $requested,
                'dispatched_qty' => $this->toFloat($row['dispatched_qty'] ?? 0),
                'received_qty' => $this->toFloat($row['received_qty'] ?? 0),
                'unit_cost' => $unitCost,
                'transfer_value' => $requested * $unitCost,
                'transfer_status' => $status,
                'transfer_status_label' => ucwords(str_replace('_', ' ', $status)),
                'approval_status' => (string) ($row['approval_status'] ?? ''),
                'dispatch_status' => (string) ($row['dispatch_status'] ?? ''),
                'receive_status' => (string) ($row['receive_status'] ?? ''),
                'approved_at' => (string) ($row['approved_at'] ?? ''),
                'dispatched_at' => (string) ($row['dispatched_at'] ?? ''),
                'received_at' => (string) ($row['received_at'] ?? ''),
                'risk_status' => $risk,
                'remarks' => (string) ($row['transfer_remarks'] ?? $row['item_remarks'] ?? ''),
            );
        }

        return $mapped;
    }

    protected function buildTransferReportSummary(array $rows): array
    {
        $transfers = array();
        $pending = 0;
        $inTransit = 0;
        $completed = 0;
        $cancelled = 0;
        $qty = 0.0;
        $value = 0.0;

        foreach ($rows as $row) {
            $transfers[(int) ($row['transfer_id'] ?? 0)] = true;
            $status = (string) ($row['transfer_status'] ?? '');
            if (in_array($status, array('draft', 'pending_approval', 'approved'), true)) {
                $pending++;
            } elseif ($status === 'dispatched') {
                $inTransit++;
            } elseif ($status === 'received') {
                $completed++;
            } elseif ($status === 'cancelled') {
                $cancelled++;
            }
            $qty += $this->toFloat($row['requested_qty'] ?? 0);
            $value += $this->toFloat($row['transfer_value'] ?? 0);
        }

        return array(
            'total_transfers' => count($transfers),
            'transfer_lines' => count($rows),
            'pending_lines' => $pending,
            'in_transit_lines' => $inTransit,
            'completed_lines' => $completed,
            'cancelled_lines' => $cancelled,
            'transfer_quantity' => $qty,
            'transfer_value' => $value,
        );
    }

    public function getAdjustmentReport(array $context, array $filters = array()): array
    {
        $brandId = $this->scopeBrand($context);
        $currentBranchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
        $scopeBranchId = $this->scopeBranchId($context, $filters, 'stock_branch_id');
        $rows = $this->getAdjustmentReportRows($context, $filters);

        return array(
            'meta' => array(
                'reports_version' => 'adjustment_report_v1_audit_lines',
                'brand_id' => $brandId,
                'branch_id' => $currentBranchId,
                'scope_branch_id' => $scopeBranchId,
                'scope_label' => (\App\Services\ERP\FactorBranchId::normalize($scopeBranchId) !== '') ? ('Branch #' . $scopeBranchId) : 'Branch unavailable',
                'generated_at' => date('Y-m-d H:i:s'),
            ),
            'summary' => $this->buildAdjustmentReportSummary($rows),
            'dropdowns' => $this->getDropdowns($context),
            'rows' => $rows,
        );
    }

    protected function getAdjustmentReportRows(array $context, array $filters): array
    {
        $brandId = $this->scopeBrand($context);
        $scopeBranchId = $this->scopeBranchId($context, $filters, 'stock_branch_id');
        $warehouseId = $this->filterInt($filters, 'warehouse_id');
        $categoryId = $this->filterInt($filters, 'category_id');
        $itemId = $this->filterInt($filters, 'item_id');
        $search = trim((string) ($filters['search'] ?? ''));
        $statusFilter = trim((string) ($filters['status'] ?? 'all'));
        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        $dateTo = trim((string) ($filters['date_to'] ?? ''));

        $adjustments = 'inventory_adjustments';
        $adjustmentItems = 'inventory_adjustment_items';
        $items = $this->tableName('items');
        $categories = $this->tableName('categories');
        $warehouses = $this->tableName('warehouses');
        $locations = $this->tableName('locations');

        $where = array('a.brand_id = ?');
        $params = array($brandId);
        $this->requireBranchConstraint($where, $params, $scopeBranchId, 'a.branch_id');
        if ($warehouseId > 0) {
            $where[] = 'ai.warehouse_id = ?';
            $params[] = $warehouseId;
        }
        if ($categoryId > 0) {
            $where[] = 'i.category_id = ?';
            $params[] = $categoryId;
        }
        if ($itemId > 0) {
            $where[] = 'ai.item_id = ?';
            $params[] = $itemId;
        }
        if ($statusFilter !== '' && $statusFilter !== 'all') {
            $where[] = '(a.approval_status = ? OR a.adjustment_type = ? OR a.reason_code = ?)';
            $params[] = $statusFilter;
            $params[] = $statusFilter;
            $params[] = $statusFilter;
        }
        if ($dateFrom !== '') {
            $where[] = 'a.adjustment_date >= ?';
            $params[] = $dateFrom;
        }
        if ($dateTo !== '') {
            $where[] = 'a.adjustment_date <= ?';
            $params[] = $dateTo;
        }
        if ($search !== '') {
            $where[] = '(a.adjustment_no LIKE ? OR a.reason_code LIKE ? OR i.item_name LIKE ? OR i.item_code LIKE ? OR w.warehouse_name LIKE ? OR l.location_code LIKE ?)';
            $like = '%' . $search . '%';
            for ($i = 0; $i < 6; $i++) {
                $params[] = $like;
            }
        }

        $whereSql = implode(' AND ', $where);
        $rows = $this->fetchAll(
            "
            SELECT
                a.id AS adjustment_id,
                a.branch_id,
                a.adjustment_no,
                a.adjustment_date,
                a.adjustment_type,
                a.reason_code,
                a.approval_status,
                a.approved_at,
                a.remarks AS adjustment_remarks,
                ai.id AS adjustment_item_id,
                ai.warehouse_id,
                ai.location_id,
                ai.item_id,
                ai.system_qty,
                ai.adjusted_qty,
                ai.difference_qty,
                ai.unit_cost,
                ai.total_difference_value,
                ai.remarks AS item_remarks,
                i.item_code,
                i.sku,
                i.item_name,
                c.category_name,
                w.warehouse_code,
                w.warehouse_name,
                l.location_code,
                l.location_name
            FROM `{$adjustmentItems}` ai
            INNER JOIN `{$adjustments}` a ON a.id = ai.adjustment_id AND a.brand_id = ai.brand_id
            INNER JOIN `{$items}` i ON i.id = ai.item_id AND i.brand_id = ai.brand_id
            LEFT JOIN `{$categories}` c ON c.id = i.category_id AND c.brand_id = i.brand_id
            LEFT JOIN `{$warehouses}` w ON w.id = ai.warehouse_id AND w.brand_id = ai.brand_id
            LEFT JOIN `{$locations}` l ON l.id = ai.location_id AND l.brand_id = ai.brand_id
            WHERE {$whereSql}
            ORDER BY a.adjustment_date DESC, a.id DESC, ai.id ASC
            LIMIT 800
            ",
            $params
        );

        $mapped = array();
        foreach ($rows as $row) {
            $diff = $this->toFloat($row['difference_qty'] ?? 0);
            $mapped[] = array(
                'adjustment_id' => (int) ($row['adjustment_id'] ?? 0),
                'adjustment_item_id' => (int) ($row['adjustment_item_id'] ?? 0),
                'branch_id' => \App\Services\ERP\FactorBranchId::normalize($row['branch_id'] ?? 0),
                'adjustment_no' => (string) ($row['adjustment_no'] ?? ''),
                'adjustment_date' => (string) ($row['adjustment_date'] ?? ''),
                'adjustment_type' => (string) ($row['adjustment_type'] ?? 'mixed'),
                'reason_code' => (string) ($row['reason_code'] ?? 'manual_correction'),
                'approval_status' => (string) ($row['approval_status'] ?? 'draft'),
                'approved_at' => (string) ($row['approved_at'] ?? ''),
                'warehouse_id' => (int) ($row['warehouse_id'] ?? 0),
                'warehouse_code' => (string) ($row['warehouse_code'] ?? ''),
                'warehouse_name' => (string) ($row['warehouse_name'] ?? 'Warehouse'),
                'location_id' => (int) ($row['location_id'] ?? 0),
                'location_code' => (string) ($row['location_code'] ?? ''),
                'location_name' => (string) ($row['location_name'] ?? ''),
                'item_id' => (int) ($row['item_id'] ?? 0),
                'item_code' => (string) ($row['item_code'] ?? ''),
                'sku' => (string) ($row['sku'] ?? ''),
                'item_name' => (string) ($row['item_name'] ?? 'Item'),
                'category_name' => (string) ($row['category_name'] ?? 'Uncategorized'),
                'system_qty' => $this->toFloat($row['system_qty'] ?? 0),
                'adjusted_qty' => $this->toFloat($row['adjusted_qty'] ?? 0),
                'difference_qty' => $diff,
                'unit_cost' => $this->toFloat($row['unit_cost'] ?? 0),
                'value_impact' => $this->toFloat($row['total_difference_value'] ?? 0),
                'movement_direction' => $diff > 0 ? 'increase' : ($diff < 0 ? 'decrease' : 'no_change'),
                'remarks' => (string) ($row['adjustment_remarks'] ?? $row['item_remarks'] ?? ''),
            );
        }

        return $mapped;
    }

    protected function buildAdjustmentReportSummary(array $rows): array
    {
        $adjustments = array();
        $positive = 0;
        $negative = 0;
        $pending = 0;
        $approved = 0;
        $rejected = 0;
        $valueImpact = 0.0;

        foreach ($rows as $row) {
            $adjustments[(int) ($row['adjustment_id'] ?? 0)] = true;
            $diff = $this->toFloat($row['difference_qty'] ?? 0);
            if ($diff > 0) {
                $positive++;
            } elseif ($diff < 0) {
                $negative++;
            }
            $status = (string) ($row['approval_status'] ?? '');
            if ($status === 'pending' || $status === 'draft') {
                $pending++;
            } elseif ($status === 'approved') {
                $approved++;
            } elseif ($status === 'rejected') {
                $rejected++;
            }
            $valueImpact += $this->toFloat($row['value_impact'] ?? 0);
        }

        return array(
            'total_adjustments' => count($adjustments),
            'adjustment_lines' => count($rows),
            'positive_lines' => $positive,
            'negative_lines' => $negative,
            'pending_lines' => $pending,
            'approved_lines' => $approved,
            'rejected_lines' => $rejected,
            'value_impact' => $valueImpact,
        );
    }

    protected function getLedgerMovementTypes(string $brandId): array
    {
        $ledger = $this->tableName('stock_ledger');
        $rows = $this->fetchAll(
            "SELECT DISTINCT movement_type FROM `{$ledger}` WHERE brand_id = ? ORDER BY movement_type ASC",
            array($brandId)
        );

        $types = array();
        foreach ($rows as $row) {
            $key = (string) ($row['movement_type'] ?? '');
            if ($key === '') {
                continue;
            }
            $types[] = array(
                'key' => $key,
                'label' => ucwords(str_replace('_', ' ', $key)),
            );
        }

        if (empty($types)) {
            $defaults = array('opening', 'stock_in', 'stock_out', 'transfer_in', 'transfer_out', 'adjustment_in', 'adjustment_out', 'reservation', 'reservation_release', 'physical_count_adjustment');
            foreach ($defaults as $key) {
                $types[] = array('key' => $key, 'label' => ucwords(str_replace('_', ' ', $key)));
            }
        }

        return $types;
    }

    protected function getBranchDropdown(string $brandId, $currentBranchId): array
    {
        $warehouses = $this->tableName('warehouses');
        $balances = $this->tableName('stock_balances');

        $rows = $this->fetchAll(
            "
            SELECT DISTINCT branch_id FROM `{$warehouses}` WHERE brand_id = ? AND branch_id IS NOT NULL
            UNION
            SELECT DISTINCT branch_id FROM `{$balances}` WHERE brand_id = ? AND branch_id IS NOT NULL
            ORDER BY branch_id ASC
            ",
            array($brandId, $brandId)
        );

        $branches = array(array('id' => 0, 'branch_name' => 'Branch unavailable', 'is_current' => 0));
        foreach ($rows as $row) {
            $id = \App\Services\ERP\FactorBranchId::normalize($row['branch_id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $branches[] = array(
                'id' => $id,
                'branch_name' => $id === $currentBranchId ? ('Current Branch #' . $id) : ('Branch #' . $id),
                'is_current' => $id === $currentBranchId ? 1 : 0,
            );
        }

        return $branches;
    }

    protected function stockStatusLabel(string $status): string
    {
        $map = array(
            'healthy' => 'Healthy',
            'low' => 'Low',
            'critical' => 'Critical',
            'out_of_stock' => 'Out of stock',
            'rule_missing' => 'Rule missing',
        );

        return $map[$status] ?? ucwords(str_replace('_', ' ', $status));
    }

    protected function filterInt(array $filters, string $key): int
    {
        return isset($filters[$key]) ? (int) $filters[$key] : 0;
    }

    protected function contextInt(array $context, string $key): int
    {
        return isset($context[$key]) ? (int) $context[$key] : 0;
    }

    protected function toFloat($value): float
    {
        return is_numeric($value) ? (float) $value : 0.0;
    }
}
