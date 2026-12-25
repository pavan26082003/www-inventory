<?php

namespace App\Models\Inventory;

use InvalidArgumentException;
use mysqli;
use RuntimeException;

class InventoryPlanningModel extends InventoryBaseModel
{
    protected ?mysqli $erpDb = null;

    public function __construct()
    {
        parent::__construct();

        $this->inventoryTables['reorder_rules'] = 'inventory_reorder_rules';
        $this->inventoryTables['purchase_suggestions'] = 'inventory_purchase_suggestions';
    }

    protected function contextBranch(array $context): string
    {
        return \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
    }

    public function getBootstrap(array $context): array
    {
        return array(
            'summary'   => $this->getReorderRulesSummary($context),
            'dropdowns' => $this->getDropdowns($context),
            'rows'      => $this->getReorderRules($context, array()),
        );
    }

    public function getDropdowns(array $context): array
    {
        $brandId = $this->scopeBrand($context);
        $items = $this->tableName('items');
        $warehouses = $this->tableName('warehouses');
        $categories = $this->tableName('categories');
        $units = $this->tableName('units');

        $itemRows = $this->fetchAll(
            "
            SELECT
                i.id,
                i.item_code,
                i.sku,
                i.item_name,
                i.category_id,
                i.unit_id,
                i.standard_cost,
                i.reorder_level,
                i.minimum_order_quantity,
                i.maximum_stock_level,
                i.lead_time_days,
                c.category_name,
                u.unit_name
            FROM `{$items}` i
            LEFT JOIN `{$categories}` c ON c.id = i.category_id AND c.brand_id = i.brand_id
            LEFT JOIN `{$units}` u ON u.id = i.unit_id AND u.brand_id = i.brand_id
            WHERE i.brand_id = ?
              AND i.status = 'active'
            ORDER BY i.item_name ASC
            LIMIT 700
            ",
            array($brandId)
        );

        $warehouseRows = $this->fetchAll(
            "
            SELECT
                id,
                warehouse_code,
                warehouse_name,
                warehouse_type,
                branch_id,
                is_default
            FROM `{$warehouses}`
            WHERE brand_id = ?
              AND status = 'active'
            ORDER BY is_default DESC, warehouse_name ASC
            LIMIT 300
            ",
            array($brandId)
        );

        return array(
            'items'      => $itemRows,
            'warehouses' => $warehouseRows,
        );
    }

    public function getReorderRulesSummary(array $context): array
    {
        $rows = $this->getReorderRules($context, array());
        $total = count($rows);
        $active = 0;
        $inactive = 0;
        $low = 0;
        $critical = 0;
        $leadTotal = 0;

        foreach ($rows as $row) {
            if (($row['status'] ?? '') === 'active') {
                $active++;
            } else {
                $inactive++;
            }

            if (($row['planning_status'] ?? '') === 'low') {
                $low++;
            }

            if (($row['planning_status'] ?? '') === 'critical') {
                $critical++;
            }

            $leadTotal += (int) ($row['lead_time_days'] ?? 0);
        }

        return array(
            'rule_count'      => $total,
            'active_count'    => $active,
            'inactive_count'  => $inactive,
            'low_count'       => $low,
            'critical_count'  => $critical,
            'avg_lead_days'   => $total > 0 ? round($leadTotal / $total, 1) : 0,
        );
    }

    public function getReorderRules(array $context, array $filters = array()): array
    {
        $brandId = $this->scopeBrand($context);
        $rules = $this->tableName('reorder_rules');
        $items = $this->tableName('items');
        $warehouses = $this->tableName('warehouses');
        $categories = $this->tableName('categories');
        $units = $this->tableName('units');

        $where = array("r.brand_id = ?", "r.status <> 'archived'");
        $params = array($brandId);
        $branchId = $this->contextBranch($context);
        if ($branchId !== '') {
            $where[] = "(r.branch_id = ? OR r.branch_id IS NULL OR r.branch_id = '')";
            $params[] = $branchId;
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $where[] = "(i.item_name LIKE ? OR i.item_code LIKE ? OR i.sku LIKE ? OR w.warehouse_name LIKE ? OR w.warehouse_code LIKE ?)";
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $warehouseId = (int) ($filters['warehouse_id'] ?? 0);
        if ($warehouseId > 0) {
            $where[] = 'r.warehouse_id = ?';
            $params[] = $warehouseId;
        }

        $itemId = (int) ($filters['item_id'] ?? 0);
        if ($itemId > 0) {
            $where[] = 'r.item_id = ?';
            $params[] = $itemId;
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if (in_array($status, array('active', 'inactive'), true)) {
            $where[] = 'r.status = ?';
            $params[] = $status;
        }

        $sql = "
            SELECT
                r.id,
                r.brand_id,
                r.branch_id,
                r.warehouse_id,
                r.item_id,
                r.minimum_qty,
                r.reorder_level,
                r.maximum_qty,
                r.minimum_order_qty,
                r.preferred_vendor_id,
                r.lead_time_days,
                r.status,
                r.created_by_user_id,
                r.updated_by_user_id,
                r.created_at,
                r.updated_at,
                i.item_code,
                i.sku,
                i.item_name,
                i.standard_cost,
                i.reorder_level AS item_reorder_level,
                i.minimum_order_quantity AS item_minimum_order_quantity,
                i.maximum_stock_level AS item_maximum_stock_level,
                i.lead_time_days AS item_lead_time_days,
                c.category_name,
                u.unit_name,
                w.warehouse_code,
                w.warehouse_name,
                w.warehouse_type
            FROM `{$rules}` r
            INNER JOIN `{$items}` i ON i.id = r.item_id AND i.brand_id = r.brand_id
            LEFT JOIN `{$warehouses}` w ON w.id = r.warehouse_id AND w.brand_id = r.brand_id
            LEFT JOIN `{$categories}` c ON c.id = i.category_id AND c.brand_id = i.brand_id
            LEFT JOIN `{$units}` u ON u.id = i.unit_id AND u.brand_id = i.brand_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY r.status ASC, i.item_name ASC, w.warehouse_name ASC, r.id DESC
            LIMIT 500
        ";

        $rows = $this->fetchAll($sql, $params);

        return $this->attachStockToRules($context, $rows);
    }

    protected function attachStockToRules(array $context, array $rows): array
    {
        if (empty($rows)) {
            return $rows;
        }

        $brandId = $this->scopeBrand($context);
        $balances = $this->tableName('stock_balances');

        $stockRows = $this->fetchAll(
            "
            SELECT
                item_id,
                warehouse_id,
                SUM(quantity_on_hand) AS quantity_on_hand,
                SUM(reserved_quantity) AS reserved_quantity,
                SUM(available_quantity) AS available_quantity,
                SUM(total_value) AS total_value
            FROM `{$balances}`
            WHERE brand_id = ?
              AND status = 'active'
            GROUP BY item_id, warehouse_id
            ",
            array($brandId)
        );

        $stockMap = array();
        foreach ($stockRows as $stock) {
            $key = (int) $stock['item_id'] . ':' . (int) $stock['warehouse_id'];
            $stockMap[$key] = $stock;
        }

        foreach ($rows as &$row) {
            $key = (int) $row['item_id'] . ':' . (int) ($row['warehouse_id'] ?? 0);
            $stock = $stockMap[$key] ?? array();

            $onHand = (float) ($stock['quantity_on_hand'] ?? 0);
            $reserved = (float) ($stock['reserved_quantity'] ?? 0);
            $available = (float) ($stock['available_quantity'] ?? 0);
            $minimum = (float) ($row['minimum_qty'] ?? 0);
            $reorder = (float) ($row['reorder_level'] ?? 0);
            $maximum = (float) ($row['maximum_qty'] ?? 0);
            $minimumOrder = (float) ($row['minimum_order_qty'] ?? 0);

            $shortageQty = max(0, $reorder - $available);
            $suggestedQty = 0;

            if ($available <= $reorder) {
                if ($maximum > 0 && $maximum > $available) {
                    $suggestedQty = $maximum - $available;
                } elseif ($minimumOrder > 0) {
                    $suggestedQty = max($minimumOrder, $shortageQty);
                } else {
                    $suggestedQty = $shortageQty;
                }
            }

            $planningStatus = 'healthy';
            if ($available <= 0 || ($minimum > 0 && $available <= $minimum)) {
                $planningStatus = 'critical';
            } elseif ($reorder > 0 && $available <= $reorder) {
                $planningStatus = 'low';
            }

            $row['quantity_on_hand'] = $onHand;
            $row['reserved_quantity'] = $reserved;
            $row['available_quantity'] = $available;
            $row['shortage_qty'] = $shortageQty;
            $row['suggested_qty'] = $suggestedQty;
            $row['stock_value'] = (float) ($stock['total_value'] ?? 0);
            $row['planning_status'] = $planningStatus;
            $row['reorder_method'] = $minimumOrder > 0 ? 'Fixed Qty' : 'Max Stock';
        }
        unset($row);

        return $rows;
    }

    public function saveReorderRule(array $context, array $payload): array
    {
        $rules = $this->tableName('reorder_rules');
        $brandId = $this->scopeBrand($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? 1);
        $userId = (int) ($context['user_id'] ?? 0);

        $id = (int) ($payload['id'] ?? 0);
        $itemId = (int) ($payload['item_id'] ?? 0);
        $warehouseId = (int) ($payload['warehouse_id'] ?? 0);
        $minimumQty = $this->numeric($payload['minimum_qty'] ?? 0);
        $reorderLevel = $this->numeric($payload['reorder_level'] ?? 0);
        $maximumQty = $this->numeric($payload['maximum_qty'] ?? 0);
        $minimumOrderQty = $this->numeric($payload['minimum_order_qty'] ?? 0);
        $leadTimeDays = (int) ($payload['lead_time_days'] ?? 0);
        $status = (string) ($payload['status'] ?? 'active');

        if ($itemId <= 0) {
            throw new InvalidArgumentException('Please select an item.');
        }

        if ($warehouseId <= 0) {
            throw new InvalidArgumentException('Please select a warehouse.');
        }

        if ($reorderLevel < $minimumQty) {
            throw new InvalidArgumentException('Reorder level must be greater than or equal to minimum quantity.');
        }

        if ($maximumQty > 0 && $maximumQty < $reorderLevel) {
            throw new InvalidArgumentException('Maximum quantity must be greater than or equal to reorder level.');
        }

        if (!in_array($status, array('active', 'inactive'), true)) {
            $status = 'active';
        }

        $data = array(
            'brand_id'            => $brandId,
            'branch_id'           => $branchId,
            'warehouse_id'        => $warehouseId,
            'item_id'             => $itemId,
            'minimum_qty'         => $minimumQty,
            'reorder_level'       => $reorderLevel,
            'maximum_qty'         => $maximumQty,
            'minimum_order_qty'   => $minimumOrderQty,
            'preferred_vendor_id' => null,
            'lead_time_days'      => max(0, $leadTimeDays),
            'status'              => $status,
            'updated_by_user_id'  => $userId > 0 ? $userId : null,
            'updated_at'          => $this->now(),
        );

        if ($id <= 0) {
            $existing = $this->fetchOne(
                "
                SELECT id
                FROM `{$rules}`
                WHERE brand_id = ?
                  AND branch_id = ?
                  AND warehouse_id = ?
                  AND item_id = ?
                  AND status <> 'archived'
                LIMIT 1
                ",
                array($brandId, $branchId, $warehouseId, $itemId)
            );

            if (!empty($existing['id'])) {
                $id = (int) $existing['id'];
            }
        }

        if ($id > 0) {
            $this->updateRows($rules, $data, array('id' => $id, 'brand_id' => $brandId));
        } else {
            $data['created_by_user_id'] = $userId > 0 ? $userId : null;
            $data['created_at'] = $this->now();
            $id = $this->insertRow($rules, $data);
        }

        return array(
            'id' => $id,
            'row' => $this->getReorderRuleById($context, $id),
        );
    }

    public function toggleReorderRule(array $context, array $payload): array
    {
        $rules = $this->tableName('reorder_rules');
        $brandId = $this->scopeBrand($context);
        $userId = (int) ($context['user_id'] ?? 0);
        $id = (int) ($payload['id'] ?? 0);
        $status = (string) ($payload['status'] ?? 'inactive');

        if ($id <= 0) {
            throw new InvalidArgumentException('Rule id is required.');
        }

        if (!in_array($status, array('active', 'inactive', 'archived'), true)) {
            $status = 'inactive';
        }

        $this->updateRows($rules, array(
            'status'             => $status,
            'updated_by_user_id' => $userId > 0 ? $userId : null,
            'updated_at'         => $this->now(),
        ), array('id' => $id, 'brand_id' => $brandId));

        return array(
            'id' => $id,
            'status' => $status,
        );
    }

    public function getReorderRuleById(array $context, int $id): array
    {
        if ($id <= 0) {
            return array();
        }

        $rows = $this->getReorderRules($context, array());
        foreach ($rows as $row) {
            if ((int) $row['id'] === $id) {
                return $row;
            }
        }

        return array();
    }

    public function getLowStockSummary(array $context, array $filters = array()): array
    {
        $rows = $this->getLowStock($context, $filters);

        $total = count($rows);
        $low = 0;
        $critical = 0;
        $out = 0;
        $ruleMissing = 0;
        $shortageQty = 0.0;
        $suggestedQty = 0.0;
        $estimatedValue = 0.0;

        foreach ($rows as $row) {
            $status = (string) ($row['planning_status'] ?? '');

            if ($status === 'low') {
                $low++;
            } elseif ($status === 'critical') {
                $critical++;
            } elseif ($status === 'out_of_stock') {
                $out++;
            } elseif ($status === 'rule_missing') {
                $ruleMissing++;
            }

            $shortageQty += (float) ($row['shortage_qty'] ?? 0);
            $suggestedQty += (float) ($row['suggested_qty'] ?? 0);
            $estimatedValue += (float) ($row['estimated_value'] ?? 0);
        }

        return array(
            'alert_count'       => $total,
            'low_count'         => $low,
            'critical_count'    => $critical,
            'out_count'         => $out,
            'rule_missing_count'=> $ruleMissing,
            'shortage_qty'      => $shortageQty,
            'suggested_qty'     => $suggestedQty,
            'estimated_value'   => $estimatedValue,
        );
    }

    public function getLowStock(array $context, array $filters = array()): array
    {
        $brandId = $this->scopeBrand($context);
        $balances = $this->tableName('stock_balances');
        $items = $this->tableName('items');
        $warehouses = $this->tableName('warehouses');
        $categories = $this->tableName('categories');
        $units = $this->tableName('units');

        $ruleMap = $this->getActiveReorderRuleMap($context);
        $seen = array();

        $stockRows = $this->fetchAll(
            "
            SELECT
                b.item_id,
                b.warehouse_id,
                SUM(b.quantity_on_hand) AS quantity_on_hand,
                SUM(b.reserved_quantity) AS reserved_quantity,
                SUM(b.available_quantity) AS available_quantity,
                SUM(b.total_value) AS total_value,
                MAX(b.average_cost) AS average_cost,
                MAX(b.last_movement_at) AS last_movement_at,
                i.item_code,
                i.sku,
                i.item_name,
                i.category_id,
                i.unit_id,
                i.standard_cost,
                i.reorder_level AS item_reorder_level,
                i.minimum_order_quantity AS item_minimum_order_quantity,
                i.maximum_stock_level AS item_maximum_stock_level,
                i.lead_time_days AS item_lead_time_days,
                c.category_name,
                u.unit_name,
                w.warehouse_code,
                w.warehouse_name,
                w.warehouse_type
            FROM `{$balances}` b
            INNER JOIN `{$items}` i ON i.id = b.item_id AND i.brand_id = b.brand_id
            LEFT JOIN `{$warehouses}` w ON w.id = b.warehouse_id AND w.brand_id = b.brand_id
            LEFT JOIN `{$categories}` c ON c.id = i.category_id AND c.brand_id = i.brand_id
            LEFT JOIN `{$units}` u ON u.id = i.unit_id AND u.brand_id = i.brand_id
            WHERE b.brand_id = ?
              AND b.status = 'active'
              AND i.status = 'active'
              AND (? = '' OR b.branch_id = ?)
            GROUP BY b.item_id, b.warehouse_id
            ORDER BY i.item_name ASC, w.warehouse_name ASC
            ",
            array($brandId, $this->contextBranch($context), $this->contextBranch($context))
        );

        $rows = array();

        foreach ($stockRows as $stock) {
            $key = (int) $stock['item_id'] . ':' . (int) $stock['warehouse_id'];
            $seen[$key] = true;
            $rule = $ruleMap[$key] ?? array();
            $row = $this->buildLowStockRow($stock, $rule);

            if ($this->lowStockRowPasses($row, $filters)) {
                $rows[] = $row;
            }
        }

        /* Include active reorder rules that have no balance yet as out-of-stock planning rows. */
        $scopeBranch = $this->contextBranch($context);
        foreach ($ruleMap as $key => $rule) {
            if (isset($seen[$key])) {
                continue;
            }
            $ruleBranch = \App\Services\ERP\FactorBranchId::normalize($rule['branch_id'] ?? '');
            if ($scopeBranch !== '' && $ruleBranch !== '' && $ruleBranch !== $scopeBranch) {
                continue;
            }
            $warehouseStatus = (string) ($rule['warehouse_status'] ?? '');
            if ($warehouseStatus !== '' && $warehouseStatus !== 'active') {
                continue;
            }
            $warehouseBranch = \App\Services\ERP\FactorBranchId::normalize($rule['warehouse_branch_id'] ?? '');
            if ($scopeBranch !== '' && $warehouseBranch !== '' && $warehouseBranch !== $scopeBranch) {
                continue;
            }

            $base = array(
                'item_id' => (int) ($rule['item_id'] ?? 0),
                'warehouse_id' => (int) ($rule['warehouse_id'] ?? 0),
                'quantity_on_hand' => 0,
                'reserved_quantity' => 0,
                'available_quantity' => 0,
                'total_value' => 0,
                'average_cost' => (float) ($rule['standard_cost'] ?? 0),
                'last_movement_at' => null,
                'item_code' => $rule['item_code'] ?? '',
                'sku' => $rule['sku'] ?? '',
                'item_name' => $rule['item_name'] ?? '',
                'category_id' => $rule['category_id'] ?? null,
                'unit_id' => $rule['unit_id'] ?? null,
                'standard_cost' => (float) ($rule['standard_cost'] ?? 0),
                'item_reorder_level' => (float) ($rule['item_reorder_level'] ?? 0),
                'item_minimum_order_quantity' => (float) ($rule['item_minimum_order_quantity'] ?? 0),
                'item_maximum_stock_level' => (float) ($rule['item_maximum_stock_level'] ?? 0),
                'item_lead_time_days' => (int) ($rule['item_lead_time_days'] ?? 0),
                'category_name' => $rule['category_name'] ?? '',
                'unit_name' => $rule['unit_name'] ?? '',
                'warehouse_code' => $rule['warehouse_code'] ?? '',
                'warehouse_name' => $rule['warehouse_name'] ?? '',
                'warehouse_type' => $rule['warehouse_type'] ?? '',
            );

            $row = $this->buildLowStockRow($base, $rule);

            if ($this->lowStockRowPasses($row, $filters)) {
                $rows[] = $row;
            }
        }

        usort($rows, function ($a, $b) {
            $rank = array('out_of_stock' => 1, 'critical' => 2, 'low' => 3, 'rule_missing' => 4, 'healthy' => 9);
            $ra = $rank[$a['planning_status'] ?? 'healthy'] ?? 9;
            $rb = $rank[$b['planning_status'] ?? 'healthy'] ?? 9;

            if ($ra === $rb) {
                return ((float) ($b['shortage_qty'] ?? 0)) <=> ((float) ($a['shortage_qty'] ?? 0));
            }

            return $ra <=> $rb;
        });

        return array_slice($rows, 0, 700);
    }

    public function getNoMovement(array $context, array $filters = array()): array
    {
        $brandId = $this->scopeBrand($context);
        $days = (int) ($filters['days'] ?? 90);
        if (!in_array($days, array(30, 60, 90, 180, 365), true)) {
            $days = 90;
        }

        $balances = $this->tableName('stock_balances');
        $items = $this->tableName('items');
        $warehouses = $this->tableName('warehouses');
        $categories = $this->tableName('categories');
        $units = $this->tableName('units');

        $stockRows = $this->fetchAll(
            "
            SELECT
                b.item_id,
                b.warehouse_id,
                SUM(b.quantity_on_hand) AS quantity_on_hand,
                SUM(b.reserved_quantity) AS reserved_quantity,
                SUM(b.available_quantity) AS available_quantity,
                SUM(b.total_value) AS total_value,
                MAX(b.average_cost) AS average_cost,
                MAX(b.last_movement_at) AS last_movement_at,
                COUNT(b.id) AS balance_count,
                i.item_code,
                i.sku,
                i.item_name,
                i.standard_cost,
                c.category_name,
                u.unit_name,
                w.warehouse_code,
                w.warehouse_name
            FROM `{$balances}` b
            INNER JOIN `{$items}` i ON i.id = b.item_id AND i.brand_id = b.brand_id
            LEFT JOIN `{$warehouses}` w ON w.id = b.warehouse_id AND w.brand_id = b.brand_id
            LEFT JOIN `{$categories}` c ON c.id = i.category_id AND c.brand_id = i.brand_id
            LEFT JOIN `{$units}` u ON u.id = i.unit_id AND u.brand_id = i.brand_id
            WHERE b.brand_id = ?
              AND b.status = 'active'
              AND i.status = 'active'
              AND (? = '' OR b.branch_id = ?)
            GROUP BY b.item_id, b.warehouse_id
            HAVING SUM(b.quantity_on_hand) > 0.00001
               AND (
                    MAX(b.last_movement_at) IS NULL
                    OR MAX(b.last_movement_at) < DATE_SUB(NOW(), INTERVAL {$days} DAY)
               )
            ORDER BY MAX(b.last_movement_at) ASC, i.item_name ASC
            LIMIT 700
            ",
            array($brandId, $this->contextBranch($context), $this->contextBranch($context))
        );

        $rows = array();
        foreach ($stockRows as $stock) {
            $row = $this->buildNoMovementRow($stock, $days);
            if ($this->noMovementRowPasses($row, $filters)) {
                $rows[] = $row;
            }
        }

        usort($rows, function ($a, $b) {
            $da = $a['days_idle'] === null ? 999999 : (int) $a['days_idle'];
            $db = $b['days_idle'] === null ? 999999 : (int) $b['days_idle'];
            if ($da === $db) {
                return strcmp((string) ($a['item_name'] ?? ''), (string) ($b['item_name'] ?? ''));
            }
            return $db <=> $da;
        });

        return $rows;
    }

    public function getNoMovementSummary(array $rows): array
    {
        $summary = array(
            'idle_count' => count($rows),
            'watch_count' => 0,
            'slow_count' => 0,
            'dormant_count' => 0,
            'dead_count' => 0,
            'unknown_count' => 0,
            'idle_qty' => 0.0,
            'idle_value' => 0.0,
        );

        foreach ($rows as $row) {
            $band = (string) ($row['movement_band'] ?? '');
            if (isset($summary[$band . '_count'])) {
                $summary[$band . '_count']++;
            }
            $summary['idle_qty'] += (float) ($row['quantity_on_hand'] ?? 0);
            $summary['idle_value'] += (float) ($row['stock_value'] ?? 0);
        }

        return $summary;
    }

    protected function buildNoMovementRow(array $base, int $thresholdDays): array
    {
        $last = trim((string) ($base['last_movement_at'] ?? ''));
        $daysIdle = null;
        $band = 'unknown';
        $label = 'No recorded movement';
        $class = 'snm-chip slate';

        if ($last !== '' && $last !== '0000-00-00 00:00:00') {
            $stamp = strtotime($last);
            if ($stamp) {
                $daysIdle = (int) floor((time() - $stamp) / 86400);
                if ($daysIdle < 0) {
                    $daysIdle = 0;
                }
                if ($daysIdle >= 365) {
                    $band = 'dead';
                    $label = 'No movement';
                    $class = 'snm-chip red';
                } elseif ($daysIdle >= 180) {
                    $band = 'dormant';
                    $label = 'Dormant';
                    $class = 'snm-chip amber';
                } elseif ($daysIdle >= 90) {
                    $band = 'slow';
                    $label = 'Slow';
                    $class = 'snm-chip violet';
                } else {
                    $band = 'watch';
                    $label = 'Watch';
                    $class = 'snm-chip blue';
                }
            }
        }

        $onHand = (float) ($base['quantity_on_hand'] ?? 0);
        $value = (float) ($base['total_value'] ?? 0);
        if ($value <= 0) {
            $cost = (float) ($base['average_cost'] ?? 0);
            if ($cost <= 0) {
                $cost = (float) ($base['standard_cost'] ?? 0);
            }
            $value = $onHand * $cost;
        }

        return array(
            'item_id' => (int) ($base['item_id'] ?? 0),
            'warehouse_id' => (int) ($base['warehouse_id'] ?? 0),
            'item_code' => (string) ($base['item_code'] ?? ''),
            'sku' => (string) ($base['sku'] ?? ''),
            'item_name' => (string) ($base['item_name'] ?? ''),
            'category_name' => (string) ($base['category_name'] ?? ''),
            'unit_name' => (string) ($base['unit_name'] ?? ''),
            'warehouse_code' => (string) ($base['warehouse_code'] ?? ''),
            'warehouse_name' => (string) ($base['warehouse_name'] ?? ''),
            'quantity_on_hand' => $onHand,
            'reserved_quantity' => (float) ($base['reserved_quantity'] ?? 0),
            'available_quantity' => (float) ($base['available_quantity'] ?? 0),
            'balance_count' => (int) ($base['balance_count'] ?? 0),
            'stock_value' => $value,
            'last_movement_at' => $last !== '' ? $last : null,
            'days_idle' => $daysIdle,
            'threshold_days' => $thresholdDays,
            'movement_band' => $band,
            'movement_label' => $label,
            'movement_class' => $class,
        );
    }

    protected function noMovementRowPasses(array $row, array $filters): bool
    {
        $search = strtolower(trim((string) ($filters['search'] ?? '')));
        if ($search !== '') {
            $haystack = strtolower(
                (string) ($row['item_code'] ?? '') . ' ' .
                (string) ($row['sku'] ?? '') . ' ' .
                (string) ($row['item_name'] ?? '') . ' ' .
                (string) ($row['category_name'] ?? '') . ' ' .
                (string) ($row['warehouse_code'] ?? '') . ' ' .
                (string) ($row['warehouse_name'] ?? '')
            );
            if (strpos($haystack, $search) === false) {
                return false;
            }
        }

        $warehouseId = (int) ($filters['warehouse_id'] ?? 0);
        if ($warehouseId > 0 && (int) ($row['warehouse_id'] ?? 0) !== $warehouseId) {
            return false;
        }

        $band = trim((string) ($filters['band'] ?? ''));
        if ($band !== '' && $band !== 'all' && (string) ($row['movement_band'] ?? '') !== $band) {
            return false;
        }

        return true;
    }

    protected function getActiveReorderRuleMap(array $context): array
    {
        $brandId = $this->scopeBrand($context);
        $rules = $this->tableName('reorder_rules');
        $items = $this->tableName('items');
        $warehouses = $this->tableName('warehouses');
        $categories = $this->tableName('categories');
        $units = $this->tableName('units');

        $rows = $this->fetchAll(
            "
            SELECT
                r.id AS rule_id,
                r.brand_id,
                r.branch_id,
                r.warehouse_id,
                r.item_id,
                r.minimum_qty,
                r.reorder_level,
                r.maximum_qty,
                r.minimum_order_qty,
                r.preferred_vendor_id,
                r.lead_time_days,
                r.status AS rule_status,
                i.item_code,
                i.sku,
                i.item_name,
                i.category_id,
                i.unit_id,
                i.standard_cost,
                i.reorder_level AS item_reorder_level,
                i.minimum_order_quantity AS item_minimum_order_quantity,
                i.maximum_stock_level AS item_maximum_stock_level,
                i.lead_time_days AS item_lead_time_days,
                c.category_name,
                u.unit_name,
                w.warehouse_code,
                w.warehouse_name,
                w.warehouse_type,
                w.branch_id AS warehouse_branch_id,
                w.status AS warehouse_status
            FROM `{$rules}` r
            INNER JOIN `{$items}` i ON i.id = r.item_id AND i.brand_id = r.brand_id
            LEFT JOIN `{$warehouses}` w ON w.id = r.warehouse_id AND w.brand_id = r.brand_id
            LEFT JOIN `{$categories}` c ON c.id = i.category_id AND c.brand_id = i.brand_id
            LEFT JOIN `{$units}` u ON u.id = i.unit_id AND u.brand_id = i.brand_id
            WHERE r.brand_id = ?
              AND r.status = 'active'
              AND i.status = 'active'
            ORDER BY r.id DESC
            ",
            array($brandId)
        );

        $map = array();
        foreach ($rows as $row) {
            $key = (int) $row['item_id'] . ':' . (int) $row['warehouse_id'];
            $map[$key] = $row;
        }

        return $map;
    }

    protected function buildLowStockRow(array $base, array $rule = array()): array
    {
        $available = (float) ($base['available_quantity'] ?? 0);
        $onHand = (float) ($base['quantity_on_hand'] ?? 0);
        $reserved = (float) ($base['reserved_quantity'] ?? 0);
        $averageCost = (float) ($base['average_cost'] ?? 0);
        $standardCost = (float) ($base['standard_cost'] ?? 0);
        $unitCost = $averageCost > 0 ? $averageCost : $standardCost;

        $hasRule = !empty($rule['rule_id']) || !empty($rule['id']);
        $minimum = $hasRule ? (float) ($rule['minimum_qty'] ?? 0) : 0.0;
        $reorder = $hasRule ? (float) ($rule['reorder_level'] ?? 0) : (float) ($base['item_reorder_level'] ?? 0);
        $maximum = $hasRule ? (float) ($rule['maximum_qty'] ?? 0) : (float) ($base['item_maximum_stock_level'] ?? 0);
        $minimumOrder = $hasRule ? (float) ($rule['minimum_order_qty'] ?? 0) : (float) ($base['item_minimum_order_quantity'] ?? 0);
        $leadTime = $hasRule ? (int) ($rule['lead_time_days'] ?? 0) : (int) ($base['item_lead_time_days'] ?? 0);

        $shortage = $reorder > 0 ? max(0, $reorder - $available) : 0.0;
        $suggested = 0.0;

        if ($available <= $reorder && $reorder > 0) {
            if ($maximum > 0 && $maximum > $available) {
                $suggested = $maximum - $available;
            } elseif ($minimumOrder > 0) {
                $suggested = max($minimumOrder, $shortage);
            } else {
                $suggested = $shortage;
            }
        }

        $status = 'healthy';
        $label = 'Healthy';
        $class = 'inv-chip-emerald';

        if (!$hasRule && $reorder <= 0) {
            $status = 'rule_missing';
            $label = 'Rule Missing';
            $class = 'inv-chip-slate';
        } elseif ($available <= 0 && $reorder > 0) {
            $status = 'out_of_stock';
            $label = 'Out of Stock';
            $class = 'inv-chip-red';
        } elseif ($minimum > 0 && $available <= $minimum) {
            $status = 'critical';
            $label = 'Critical';
            $class = 'inv-chip-red';
        } elseif ($reorder > 0 && $available <= $reorder) {
            $status = 'low';
            $label = 'Low';
            $class = 'inv-chip-amber';
        }

        return array(
            'item_id' => (int) ($base['item_id'] ?? 0),
            'warehouse_id' => (int) ($base['warehouse_id'] ?? 0),
            'rule_id' => $hasRule ? (int) ($rule['rule_id'] ?? $rule['id'] ?? 0) : 0,
            'rule_source' => $hasRule ? 'warehouse_rule' : ($reorder > 0 ? 'item_fallback' : 'missing'),
            'item_code' => (string) ($base['item_code'] ?? ''),
            'sku' => (string) ($base['sku'] ?? ''),
            'item_name' => (string) ($base['item_name'] ?? ''),
            'category_name' => (string) ($base['category_name'] ?? ''),
            'unit_name' => (string) ($base['unit_name'] ?? ''),
            'warehouse_code' => (string) ($base['warehouse_code'] ?? ''),
            'warehouse_name' => (string) ($base['warehouse_name'] ?? ''),
            'warehouse_type' => (string) ($base['warehouse_type'] ?? ''),
            'quantity_on_hand' => $onHand,
            'reserved_quantity' => $reserved,
            'available_quantity' => $available,
            'reorder_level' => $reorder,
            'minimum_qty' => $minimum,
            'maximum_qty' => $maximum,
            'minimum_order_qty' => $minimumOrder,
            'shortage_qty' => $shortage,
            'suggested_qty' => $suggested,
            'lead_time_days' => $leadTime,
            'unit_cost' => $unitCost,
            'estimated_value' => $suggested * $unitCost,
            'stock_value' => (float) ($base['total_value'] ?? 0),
            'last_movement_at' => $base['last_movement_at'] ?? null,
            'planning_status' => $status,
            'planning_status_label' => $label,
            'planning_status_class' => $class,
        );
    }

    protected function lowStockRowPasses(array $row, array $filters): bool
    {
        $search = strtolower(trim((string) ($filters['search'] ?? '')));
        if ($search !== '') {
            $haystack = strtolower(
                (string) ($row['item_code'] ?? '') . ' ' .
                (string) ($row['sku'] ?? '') . ' ' .
                (string) ($row['item_name'] ?? '') . ' ' .
                (string) ($row['category_name'] ?? '') . ' ' .
                (string) ($row['warehouse_code'] ?? '') . ' ' .
                (string) ($row['warehouse_name'] ?? '')
            );

            if (strpos($haystack, $search) === false) {
                return false;
            }
        }

        $warehouseId = (int) ($filters['warehouse_id'] ?? 0);
        if ($warehouseId > 0 && (int) ($row['warehouse_id'] ?? 0) !== $warehouseId) {
            return false;
        }

        $status = trim((string) ($filters['status'] ?? 'alerts'));
        if ($status === '' || $status === 'alerts' || $status === 'all_alerts') {
            return in_array((string) ($row['planning_status'] ?? ''), array('low', 'critical', 'out_of_stock', 'rule_missing'), true);
        }

        if ($status !== 'all' && (string) ($row['planning_status'] ?? '') !== $status) {
            return false;
        }

        return true;
    }

    public function createSuggestionsFromLowStock(array $context, array $payload): array
    {
        $brandId = $this->scopeBrand($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? 1);
        $suggestions = $this->tableName('purchase_suggestions');

        $requestedRows = $payload['rows'] ?? array();
        $filters = is_array($payload['filters'] ?? null) ? $payload['filters'] : array();
        $lowRows = $this->getLowStock($context, $filters);

        $wanted = array();
        if (is_array($requestedRows) && !empty($requestedRows)) {
            foreach ($requestedRows as $row) {
                $key = (int) ($row['item_id'] ?? 0) . ':' . (int) ($row['warehouse_id'] ?? 0);
                $wanted[$key] = true;
            }
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $rows = array();

        foreach ($lowRows as $row) {
            $key = (int) ($row['item_id'] ?? 0) . ':' . (int) ($row['warehouse_id'] ?? 0);
            if (!empty($wanted) && !isset($wanted[$key])) {
                continue;
            }

            if ((float) ($row['suggested_qty'] ?? 0) <= 0 || (string) ($row['planning_status'] ?? '') === 'rule_missing') {
                $skipped++;
                continue;
            }

            $existing = $this->fetchOne(
                "
                SELECT id, suggestion_no
                FROM `{$suggestions}`
                WHERE brand_id = ?
                  AND item_id = ?
                  AND warehouse_id = ?
                  AND suggestion_status IN ('draft', 'open')
                ORDER BY id DESC
                LIMIT 1
                ",
                array($brandId, (int) $row['item_id'], (int) $row['warehouse_id'])
            );

            $data = array(
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'warehouse_id' => (int) $row['warehouse_id'],
                'item_id' => (int) $row['item_id'],
                'current_qty' => (float) $row['quantity_on_hand'],
                'available_qty' => (float) $row['available_quantity'],
                'reorder_level' => (float) $row['reorder_level'],
                'suggested_qty' => (float) $row['suggested_qty'],
                'preferred_vendor_id' => null,
                'source_type' => 'auto_reorder',
                'suggestion_status' => 'open',
                'sent_to_procurement' => 0,
                'procurement_reference_id' => null,
                'updated_at' => $this->now(),
            );

            if (!empty($existing['id'])) {
                $this->updateRows($suggestions, $data, array('id' => (int) $existing['id'], 'brand_id' => $brandId));
                $updated++;
                $rows[] = array('id' => (int) $existing['id'], 'suggestion_no' => $existing['suggestion_no'], 'item_id' => (int) $row['item_id'], 'warehouse_id' => (int) $row['warehouse_id']);
            } else {
                $data['suggestion_no'] = $this->nextSuggestionNo();
                $data['created_at'] = $this->now();
                $id = $this->insertRow($suggestions, $data);
                if ($id > 0) {
                    $created++;
                    $rows[] = array('id' => $id, 'suggestion_no' => $data['suggestion_no'], 'item_id' => (int) $row['item_id'], 'warehouse_id' => (int) $row['warehouse_id']);
                }
            }
        }

        return array(
            'created_count' => $created,
            'updated_count' => $updated,
            'skipped_count' => $skipped,
            'rows' => $rows,
        );
    }

    protected function nextSuggestionNo(): string
    {
        return 'PS-' . date('Ymd-His') . '-' . mt_rand(100, 999);
    }

    public function getPurchaseSuggestionsBootstrap(array $context, array $filters = array()): array
    {
        return array(
            'summary'   => $this->getPurchaseSuggestionsSummary($context, $filters),
            'dropdowns' => $this->getDropdowns($context),
            'rows'      => $this->getPurchaseSuggestions($context, $filters),
        );
    }

    public function getPurchaseSuggestionsSummary(array $context, array $filters = array()): array
    {
        $rows = $this->getPurchaseSuggestions($context, $filters);
        $summary = array(
            'total_count' => count($rows),
            'draft_count' => 0,
            'open_count' => 0,
            'sent_count' => 0,
            'closed_count' => 0,
            'cancelled_count' => 0,
            'total_suggested_qty' => 0.0,
            'estimated_value' => 0.0,
        );

        foreach ($rows as $row) {
            $status = (string) ($row['suggestion_status'] ?? 'open');
            if ($status === 'draft') {
                $summary['draft_count']++;
            } elseif ($status === 'open') {
                $summary['open_count']++;
            } elseif ($status === 'sent_to_procurement') {
                $summary['sent_count']++;
            } elseif ($status === 'closed') {
                $summary['closed_count']++;
            } elseif ($status === 'cancelled') {
                $summary['cancelled_count']++;
            }

            $summary['total_suggested_qty'] += (float) ($row['suggested_qty'] ?? 0);
            $summary['estimated_value'] += (float) ($row['estimated_total'] ?? 0);
        }

        return $summary;
    }

    public function getPurchaseSuggestions(array $context, array $filters = array()): array
    {
        $brandId = $this->scopeBrand($context);
        $suggestions = $this->tableName('purchase_suggestions');
        $items = $this->tableName('items');
        $warehouses = $this->tableName('warehouses');
        $categories = $this->tableName('categories');
        $units = $this->tableName('units');

        $where = array("s.brand_id = ?");
        $params = array($brandId);
        $branchId = $this->contextBranch($context);
        if ($branchId !== '') {
            $where[] = "(s.branch_id = ? OR s.branch_id IS NULL OR s.branch_id = '')";
            $params[] = $branchId;
        }

        $search = strtolower(trim((string) ($filters['search'] ?? '')));
        if ($search !== '') {
            $where[] = "(s.suggestion_no LIKE ? OR i.item_name LIKE ? OR i.item_code LIKE ? OR i.sku LIKE ? OR w.warehouse_name LIKE ? OR w.warehouse_code LIKE ?)";
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $warehouseId = (int) ($filters['warehouse_id'] ?? 0);
        if ($warehouseId > 0) {
            $where[] = 's.warehouse_id = ?';
            $params[] = $warehouseId;
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '' && $status !== 'all') {
            if ($status === 'ready') {
                $where[] = "s.suggestion_status IN ('draft', 'open')";
            } elseif (in_array($status, array('draft', 'open', 'sent_to_procurement', 'closed', 'cancelled'), true)) {
                $where[] = 's.suggestion_status = ?';
                $params[] = $status;
            }
        }

        $sql = "
            SELECT
                s.id,
                s.brand_id,
                s.branch_id,
                s.warehouse_id,
                s.item_id,
                s.suggestion_no,
                s.current_qty,
                s.available_qty,
                s.reorder_level,
                s.suggested_qty,
                s.preferred_vendor_id,
                s.source_type,
                s.suggestion_status,
                s.sent_to_procurement,
                s.procurement_reference_id,
                s.created_at,
                s.updated_at,
                i.item_code,
                i.sku,
                i.item_name,
                i.category_id,
                i.unit_id,
                i.standard_cost,
                i.minimum_order_quantity,
                i.maximum_stock_level,
                i.lead_time_days,
                c.category_name,
                u.unit_name,
                w.warehouse_code,
                w.warehouse_name,
                w.warehouse_type
            FROM `{$suggestions}` s
            INNER JOIN `{$items}` i ON i.id = s.item_id AND i.brand_id = s.brand_id
            LEFT JOIN `{$warehouses}` w ON w.id = s.warehouse_id AND w.brand_id = s.brand_id
            LEFT JOIN `{$categories}` c ON c.id = i.category_id AND c.brand_id = i.brand_id
            LEFT JOIN `{$units}` u ON u.id = i.unit_id AND u.brand_id = i.brand_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY
                CASE s.suggestion_status
                    WHEN 'draft' THEN 1
                    WHEN 'open' THEN 2
                    WHEN 'sent_to_procurement' THEN 3
                    WHEN 'closed' THEN 4
                    ELSE 5
                END,
                s.id DESC
            LIMIT 700
        ";

        $rows = $this->fetchAll($sql, $params);
        $rows = $this->enrichPurchaseSuggestions($rows);
        return $this->attachProcurementRequestMeta($rows);
    }

    protected function enrichPurchaseSuggestions(array $rows): array
    {
        foreach ($rows as &$row) {
            $unitCost = (float) ($row['standard_cost'] ?? 0);
            $suggestedQty = (float) ($row['suggested_qty'] ?? 0);
            $availableQty = (float) ($row['available_qty'] ?? 0);
            $reorderLevel = (float) ($row['reorder_level'] ?? 0);
            $currentQty = (float) ($row['current_qty'] ?? 0);
            $shortageQty = $reorderLevel > 0 ? max(0, $reorderLevel - $availableQty) : 0;

            $priority = 'normal';
            if ($availableQty <= 0 && $reorderLevel > 0) {
                $priority = 'urgent';
            } elseif ($reorderLevel > 0 && $availableQty <= ($reorderLevel * 0.5)) {
                $priority = 'high';
            }

            $row['estimated_unit_cost'] = $unitCost;
            $row['estimated_total'] = $suggestedQty * $unitCost;
            $row['shortage_qty'] = $shortageQty;
            $row['priority'] = $priority;
            $row['priority_label'] = ucfirst($priority);
            $row['status_label'] = $this->purchaseSuggestionStatusLabel((string) ($row['suggestion_status'] ?? 'open'));
            $row['status_class'] = $this->purchaseSuggestionStatusClass((string) ($row['suggestion_status'] ?? 'open'));
            $row['priority_class'] = $this->purchaseSuggestionPriorityClass($priority);
            $row['is_sent'] = (int) ($row['sent_to_procurement'] ?? 0) === 1 || (string) ($row['suggestion_status'] ?? '') === 'sent_to_procurement';
            $row['reason'] = $availableQty <= 0 ? 'Out of stock planning alert' : ($currentQty <= $reorderLevel ? 'Below reorder point' : 'Planner created suggestion');
        }
        unset($row);

        return $rows;
    }

    protected function purchaseSuggestionStatusLabel(string $status): string
    {
        $map = array(
            'draft' => 'Draft',
            'open' => 'Approved',
            'sent_to_procurement' => 'Sent to Procurement',
            'closed' => 'Closed',
            'cancelled' => 'Cancelled',
        );

        return $map[$status] ?? ucfirst(str_replace('_', ' ', $status));
    }

    protected function purchaseSuggestionStatusClass(string $status): string
    {
        $map = array(
            'draft' => 'inv-chip-slate',
            'open' => 'inv-chip-emerald',
            'sent_to_procurement' => 'inv-chip-cyan',
            'closed' => 'inv-chip-blue',
            'cancelled' => 'inv-chip-red',
        );

        return $map[$status] ?? 'inv-chip-slate';
    }

    protected function purchaseSuggestionPriorityClass(string $priority): string
    {
        $map = array(
            'urgent' => 'inv-chip-red',
            'high' => 'inv-chip-amber',
            'normal' => 'inv-chip-blue',
            'low' => 'inv-chip-slate',
        );

        return $map[$priority] ?? 'inv-chip-blue';
    }

    public function updatePurchaseSuggestion(array $context, array $payload): array
    {
        $brandId = $this->scopeBrand($context);
        $id = (int) ($payload['id'] ?? 0);
        $suggestions = $this->tableName('purchase_suggestions');

        if ($id <= 0) {
            throw new InvalidArgumentException('Suggestion id is required.');
        }

        $existing = $this->fetchOne(
            "SELECT id, suggestion_status, sent_to_procurement FROM `{$suggestions}` WHERE id = ? AND brand_id = ? LIMIT 1",
            array($id, $brandId)
        );

        if (empty($existing['id'])) {
            throw new InvalidArgumentException('Suggestion not found.');
        }

        if ((int) ($existing['sent_to_procurement'] ?? 0) === 1 || (string) ($existing['suggestion_status'] ?? '') === 'sent_to_procurement') {
            throw new InvalidArgumentException('Sent suggestions cannot be edited.');
        }

        $data = array('updated_at' => $this->now());

        if (array_key_exists('suggested_qty', $payload)) {
            $qty = $this->numeric($payload['suggested_qty']);
            if ($qty <= 0) {
                throw new InvalidArgumentException('Suggested quantity must be greater than zero.');
            }
            $data['suggested_qty'] = $qty;
        }

        if (array_key_exists('suggestion_status', $payload)) {
            $status = (string) $payload['suggestion_status'];
            if (!in_array($status, array('draft', 'open', 'closed', 'cancelled'), true)) {
                throw new InvalidArgumentException('Invalid suggestion status.');
            }
            $data['suggestion_status'] = $status;
        }

        $this->updateRows($suggestions, $data, array('id' => $id, 'brand_id' => $brandId));

        return array(
            'id' => $id,
            'row' => $this->getPurchaseSuggestionById($context, $id),
        );
    }

    public function getPurchaseSuggestionById(array $context, int $id): array
    {
        if ($id <= 0) {
            return array();
        }

        $rows = $this->getPurchaseSuggestions($context, array('status' => 'all'));
        foreach ($rows as $row) {
            if ((int) ($row['id'] ?? 0) === $id) {
                return $row;
            }
        }

        return array();
    }

    public function sendPurchaseSuggestionsToProcurement(array $context, array $payload): array
    {
        $ids = array();
        if (isset($payload['ids']) && is_array($payload['ids'])) {
            foreach ($payload['ids'] as $id) {
                $id = (int) $id;
                if ($id > 0) {
                    $ids[$id] = $id;
                }
            }
        } elseif (isset($payload['id'])) {
            $id = (int) $payload['id'];
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }

        $ids = array_values($ids);
        if (empty($ids)) {
            throw new InvalidArgumentException('Select at least one purchase suggestion to send.');
        }

        $rows = $this->getPurchaseSuggestionsByIds($context, $ids);
        $sendable = array();
        foreach ($rows as $row) {
            if (!empty($row['is_sent'])) {
                continue;
            }
            if (in_array((string) ($row['suggestion_status'] ?? ''), array('closed', 'cancelled'), true)) {
                continue;
            }
            if ((float) ($row['suggested_qty'] ?? 0) <= 0) {
                continue;
            }
            $sendable[] = $row;
        }

        if (empty($sendable)) {
            throw new InvalidArgumentException('No sendable suggestions found.');
        }

        $brandId = $this->scopeBrand($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? 1);
        $userId = (int) ($context['user_id'] ?? 0);
        $suggestions = $this->tableName('purchase_suggestions');
        $erp = $this->erpDb();

        $this->beginTransaction();
        $erp->begin_transaction();

        try {
            $requestNo = $this->nextProcurementRequestNo();
            $total = 0.0;
            $maxLeadDays = 0;
            $priority = 'normal';
            $sourceNos = array();

            foreach ($sendable as $row) {
                $total += (float) ($row['estimated_total'] ?? 0);
                $maxLeadDays = max($maxLeadDays, (int) ($row['lead_time_days'] ?? 0));
                $sourceNos[] = (string) ($row['suggestion_no'] ?? '');
                if ((string) ($row['priority'] ?? '') === 'urgent') {
                    $priority = 'urgent';
                } elseif ($priority !== 'urgent' && (string) ($row['priority'] ?? '') === 'high') {
                    $priority = 'high';
                }
            }

            $requiredDate = date('Y-m-d', strtotime('+' . max(1, $maxLeadDays) . ' days'));
            $title = count($sendable) === 1
                ? 'Reorder request - ' . (string) ($sendable[0]['item_name'] ?? 'Inventory item')
                : 'Inventory reorder request - ' . count($sendable) . ' items';

            $requestPayload = array(
                'source' => 'inventory_planning_purchase_suggestions',
                'suggestion_ids' => array_map('intval', $ids),
                'suggestion_nos' => $sourceNos,
                'items' => $sendable,
            );

            $requestId = $this->erpInsertRow('erp_requests', array(
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'department_id' => null,
                'request_no' => $requestNo,
                'request_title' => $title,
                'request_description' => 'Created from Inventory Planning / Reorder purchase suggestions.',
                'request_type' => 'reorder_purchase_request',
                'request_category' => 'planning_reorder',
                'source_module' => 'inventory',
                'source_reference_type' => count($sendable) === 1 ? 'inventory_purchase_suggestion' : 'inventory_purchase_suggestions',
                'source_reference_id' => count($sendable) === 1 ? (int) ($sendable[0]['id'] ?? 0) : null,
                'source_reference_no' => count($sendable) === 1 ? (string) ($sendable[0]['suggestion_no'] ?? '') : implode(', ', array_filter($sourceNos)),
                'target_module' => 'procurement',
                'target_reference_type' => 'procurement_incoming_request',
                'requested_by_user_id' => $userId > 0 ? $userId : null,
                'priority' => $priority,
                'request_status' => 'sent_to_procurement',
                'approval_status' => 'approved',
                'fulfillment_status' => 'procurement_pending',
                'required_date' => $requiredDate,
                'submitted_at' => $this->now(),
                'approved_at' => $this->now(),
                'total_estimated_amount' => $total,
                'currency_code' => 'INR',
                'request_payload_json' => json_encode($requestPayload, JSON_UNESCAPED_UNICODE),
                'status' => 'active',
                'created_by_user_id' => $userId > 0 ? $userId : null,
                'created_at' => $this->now(),
            ));

            if ($requestId <= 0) {
                throw new RuntimeException('Unable to create ERP request.');
            }

            $lineNo = 1;
            foreach ($sendable as $row) {
                $qty = (float) ($row['suggested_qty'] ?? 0);
                $unitCost = (float) ($row['estimated_unit_cost'] ?? 0);
                $estimatedTotal = $qty * $unitCost;
                $warehouseDelivery = $this->warehouseDeliverySnapshot($brandId, (int) ($row['warehouse_id'] ?? 0));

                $this->erpInsertRow('erp_request_items', array(
                    'request_id' => $requestId,
                    'brand_id' => $brandId,
                    'line_no' => $lineNo,
                    'item_source_module' => 'inventory',
                    'item_reference_type' => 'inventory_item',
                    'item_reference_id' => (int) ($row['item_id'] ?? 0),
                    'item_code' => (string) ($row['item_code'] ?? ''),
                    'item_name' => (string) ($row['item_name'] ?? 'Inventory item'),
                    'item_description' => 'Reorder suggestion ' . (string) ($row['suggestion_no'] ?? ''),
                    'category_id' => !empty($row['category_id']) ? (int) $row['category_id'] : null,
                    'unit_id' => !empty($row['unit_id']) ? (int) $row['unit_id'] : null,
                    'unit_name' => (string) ($row['unit_name'] ?? ''),
                    'requested_qty' => $qty,
                    'approved_qty' => 0,
                    'available_qty' => (float) ($row['available_qty'] ?? 0),
                    'reserved_qty' => 0,
                    'issued_qty' => 0,
                    'shortage_qty' => (float) ($row['shortage_qty'] ?? 0),
                    'estimated_unit_price' => $unitCost,
                    'estimated_total' => $estimatedTotal,
                    'currency_code' => 'INR',
                    'item_status' => 'pending_procurement',
                    'item_snapshot_json' => json_encode(array_merge(array(
                        'suggestion_id' => (int) ($row['id'] ?? 0),
                        'suggestion_no' => (string) ($row['suggestion_no'] ?? ''),
                        'warehouse_id' => (int) ($row['warehouse_id'] ?? 0),
                        'warehouse_code' => (string) ($row['warehouse_code'] ?? ''),
                        'warehouse_name' => (string) ($row['warehouse_name'] ?? ''),
                        'available_qty' => (float) ($row['available_qty'] ?? 0),
                        'reorder_level' => (float) ($row['reorder_level'] ?? 0),
                        'suggested_qty' => $qty,
                    ), $warehouseDelivery), JSON_UNESCAPED_UNICODE),
                    'status' => 'active',
                    'created_at' => $this->now(),
                ));

                $lineNo++;
            }

            $this->erpInsertRow('erp_request_events', array(
                'request_id' => $requestId,
                'brand_id' => $brandId,
                'event_key' => 'inventory.reorder_request_created',
                'event_title' => 'Reorder request created',
                'event_note' => 'Inventory Planning sent purchase suggestions to Procurement.',
                'old_request_status' => null,
                'new_request_status' => 'submitted',
                'old_approval_status' => null,
                'new_approval_status' => 'pending',
                'event_payload_json' => json_encode(array('suggestion_ids' => $ids, 'request_no' => $requestNo), JSON_UNESCAPED_UNICODE),
                'created_by_module' => 'inventory',
                'created_by_user_id' => $userId > 0 ? $userId : null,
                'status' => 'active',
                'created_at' => $this->now(),
            ));

            foreach ($sendable as $row) {
                $this->updateRows($suggestions, array(
                    'suggestion_status' => 'sent_to_procurement',
                    'sent_to_procurement' => 1,
                    'procurement_reference_id' => $requestId,
                    'updated_at' => $this->now(),
                ), array('id' => (int) ($row['id'] ?? 0), 'brand_id' => $brandId));
            }

            try {
                $integration = new \App\Models\ERP\ERPModuleIntegrationModel();
                $integration->queueRequest(array(
                    'request_id' => $requestId,
                    'brand_id' => $brandId,
                    'branch_id' => (\App\Services\ERP\FactorBranchId::normalize($branchId) !== '') ? $branchId : null,
                    'source_module' => 'inventory',
                    'target_module' => 'procurement',
                    'request_key' => 'inventory.purchase_request.procurement_requested',
                    'reference_type' => 'erp_request',
                    'reference_id' => $requestId,
                    'request_status' => 'pending',
                    'payload' => array(
                        'request_no' => $requestNo,
                        'suggestion_ids' => array_map(function ($row) { return (int) ($row['id'] ?? 0); }, $sendable),
                        'sent_count' => count($sendable),
                    ),
                    'created_by_user_id' => $userId > 0 ? $userId : null,
                ));
            } catch (\Throwable $e) {
                // Integration queue is optional when ERP table is unavailable.
            }

            $erp->commit();
            $this->commit();

            return array(
                'request_id' => $requestId,
                'request_no' => $requestNo,
                'sent_count' => count($sendable),
                'rows' => $this->getPurchaseSuggestionsByIds($context, array_map(function ($row) { return (int) ($row['id'] ?? 0); }, $sendable)),
            );
        } catch (\Throwable $e) {
            $erp->rollback();
            $this->rollback();
            throw $e;
        }
    }

    protected function getPurchaseSuggestionsByIds(array $context, array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (empty($ids)) {
            return array();
        }

        $brandId = $this->scopeBrand($context);
        $suggestions = $this->tableName('purchase_suggestions');
        $items = $this->tableName('items');
        $warehouses = $this->tableName('warehouses');
        $categories = $this->tableName('categories');
        $units = $this->tableName('units');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $params = array_merge(array($brandId), $ids);

        $rows = $this->fetchAll(
            "
            SELECT
                s.id,
                s.brand_id,
                s.branch_id,
                s.warehouse_id,
                s.item_id,
                s.suggestion_no,
                s.current_qty,
                s.available_qty,
                s.reorder_level,
                s.suggested_qty,
                s.preferred_vendor_id,
                s.source_type,
                s.suggestion_status,
                s.sent_to_procurement,
                s.procurement_reference_id,
                s.created_at,
                s.updated_at,
                i.item_code,
                i.sku,
                i.item_name,
                i.category_id,
                i.unit_id,
                i.standard_cost,
                i.minimum_order_quantity,
                i.maximum_stock_level,
                i.lead_time_days,
                c.category_name,
                u.unit_name,
                w.warehouse_code,
                w.warehouse_name,
                w.warehouse_type
            FROM `{$suggestions}` s
            INNER JOIN `{$items}` i ON i.id = s.item_id AND i.brand_id = s.brand_id
            LEFT JOIN `{$warehouses}` w ON w.id = s.warehouse_id AND w.brand_id = s.brand_id
            LEFT JOIN `{$categories}` c ON c.id = i.category_id AND c.brand_id = i.brand_id
            LEFT JOIN `{$units}` u ON u.id = i.unit_id AND u.brand_id = i.brand_id
            WHERE s.brand_id = ?
              AND s.id IN ({$placeholders})
            ORDER BY s.id ASC
            ",
            $params
        );

        $rows = $this->enrichPurchaseSuggestions($rows);
        return $this->attachProcurementRequestMeta($rows);
    }

    protected function attachProcurementRequestMeta(array $rows): array
    {
        $ids = array();
        foreach ($rows as $row) {
            $requestId = (int) ($row['procurement_reference_id'] ?? 0);
            if ($requestId > 0) {
                $ids[$requestId] = $requestId;
            }
        }

        if (empty($ids)) {
            return $rows;
        }

        try {
            $erp = $this->erpDb();
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $requestRows = $this->erpFetchAll(
                "SELECT id, request_no, request_status, approval_status, fulfillment_status FROM erp_requests WHERE id IN ({$placeholders})",
                array_values($ids)
            );
            $map = array();
            foreach ($requestRows as $request) {
                $map[(int) $request['id']] = $request;
            }

            foreach ($rows as &$row) {
                $requestId = (int) ($row['procurement_reference_id'] ?? 0);
                if ($requestId > 0 && isset($map[$requestId])) {
                    $row['erp_request_id'] = $requestId;
                    $row['erp_request_no'] = (string) ($map[$requestId]['request_no'] ?? '');
                    $row['erp_request_status'] = (string) ($map[$requestId]['request_status'] ?? '');
                    $row['erp_approval_status'] = (string) ($map[$requestId]['approval_status'] ?? '');
                    $row['erp_fulfillment_status'] = (string) ($map[$requestId]['fulfillment_status'] ?? '');
                }
            }
            unset($row);
        } catch (\Throwable $e) {
            // Keep Inventory page usable even if ERP metadata cannot be read.
        }

        return $rows;
    }

    protected function nextProcurementRequestNo(): string
    {
        return 'REQ-INV-REORD-' . date('Ymd-His') . '-' . mt_rand(100, 999);
    }

    protected function erpDb(): mysqli
    {
        if ($this->erpDb instanceof mysqli) {
            return $this->erpDb;
        }

        $candidates = array(
            'Config\\ERP_Database',
            'Config\\Erp_Database',
            'Config\\ERPDatabase',
            'Config\\ErpDatabase',
        );

        foreach ($candidates as $className) {
            if (class_exists($className) && method_exists($className, 'connect')) {
                $conn = $className::connect();
                if ($conn instanceof mysqli) {
                    $this->erpDb = $conn;
                    return $this->erpDb;
                }
            }
        }

        throw new RuntimeException('ERP database connection class not found. Create Config\\ERP_Database::connect() for erp_db.');
    }

    protected function erpFetchAll(string $sql, array $params = array()): array
    {
        $stmt = $this->erpPrepareAndExecute($sql, $params);
        if (!$stmt) {
            return array();
        }

        $result = $stmt->get_result();
        if (!$result) {
            $stmt->close();
            return array();
        }

        $rows = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    protected function erpInsertRow(string $table, array $data): int
    {
        if (empty($data)) {
            return 0;
        }

        $columns = array_keys($data);
        $placeholders = array_fill(0, count($columns), '?');
        $sql = "INSERT INTO {$table} (`" . implode('`, `', $columns) . "`) VALUES (" . implode(', ', $placeholders) . ")";
        $stmt = $this->erpPrepareAndExecute($sql, array_values($data));

        if (!$stmt) {
            return 0;
        }

        $id = (int) $this->erpDb()->insert_id;
        $stmt->close();
        return $id;
    }

    protected function erpPrepareAndExecute(string $sql, array $params = array())
    {
        $erp = $this->erpDb();
        $stmt = $erp->prepare($sql);

        if (!$stmt) {
            log_message('error', 'ERP SQL prepare failed: ' . $erp->error . ' SQL: ' . $sql);
            return null;
        }

        if (!empty($params)) {
            $types = $this->getParamTypes($params);
            $bindParams = array($types);
            foreach ($params as $key => $value) {
                $bindParams[] = &$params[$key];
            }
            call_user_func_array(array($stmt, 'bind_param'), $bindParams);
        }

        if (!$stmt->execute()) {
            log_message('error', 'ERP SQL execute failed: ' . $stmt->error . ' SQL: ' . $sql);
            $stmt->close();
            return null;
        }

        return $stmt;
    }

    private function warehouseDeliverySnapshot($brandId, $warehouseId)
    {
        $brandId = \App\Services\ERP\CanonicalBrandId::grantBrandKey($brandId);
        $warehouseId = (int) $warehouseId;

        if ($this->brandMissing($brandId) || $warehouseId <= 0) {
            return array();
        }

        static $cache = array();
        $cacheKey = $brandId . ':' . $warehouseId;

        if (isset($cache[$cacheKey])) {
            return $cache[$cacheKey];
        }

        $warehouses = $this->tableName('warehouses');
        $row = $this->fetchOne(
            "
            SELECT id, warehouse_code, warehouse_name, warehouse_type,
                   address_line1, address_line2, city, state, country, pincode
            FROM {$warehouses}
            WHERE brand_id = ?
              AND id = ?
              AND status = 'active'
            LIMIT 1
            ",
            array($brandId, $warehouseId)
        );

        if (empty($row)) {
            $cache[$cacheKey] = array();
            return array();
        }

        $parts = array();
        foreach (array('address_line1', 'address_line2', 'city', 'state', 'pincode', 'country') as $key) {
            $value = trim((string) ($row[$key] ?? ''));
            if ($value !== '') {
                $parts[] = $value;
            }
        }

        $address = implode(', ', $parts);
        $name = trim((string) ($row['warehouse_name'] ?? ''));

        $cache[$cacheKey] = array(
            'delivery_warehouse_id' => (int) $row['id'],
            'preferred_warehouse_id' => (int) $row['id'],
            'delivery_warehouse_name' => $name,
            'warehouse_name' => $name,
            'delivery_address' => $address,
            'warehouse_address' => $address,
        );

        return $cache[$cacheKey];
    }

}
